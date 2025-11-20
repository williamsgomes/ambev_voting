<?php

namespace Drupal\ambev_voting\Controller;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\ambev_voting\Service\AmbevVotingManager;
use Drupal\ambev_voting\Service\AmbevVotingResultCalculator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Drupal\user\Entity\User;

/**
 * Controller da API externa de votação.
 */
class AmbevVotingApiController extends ControllerBase {

  /**
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * @var \Drupal\ambev_voting\Service\AmbevVotingManager
   */
  protected $votingManager;

  /**
   * @var \Drupal\ambev_voting\Service\AmbevVotingResultCalculator
   */
  protected $resultCalculator;

  public function __construct(
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
    AmbevVotingManager $voting_manager,
    AmbevVotingResultCalculator $result_calculator
  ) {
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->votingManager = $voting_manager;
    $this->resultCalculator = $result_calculator;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('entity_type.manager'),
      $container->get('ambev_voting.manager'),
      $container->get('ambev_voting.result_calculator')
    );
  }

  /**
   * Carrega o usuário ativo pelo email.
   */
  protected function loadUserByEmail(?string $email) {
    if (empty($email)) {
      return NULL;
    }

    $storage = $this->entityTypeManager->getStorage('user');
    $uids = $storage->getQuery()
      ->condition('mail', $email)
      ->condition('status', 1)
      ->accessCheck(FALSE)
      ->range(0, 1)
      ->execute();

    if (empty($uids)) {
      return NULL;
    }

    return $storage->load(reset($uids));
  }
  /**
   * Verifica a API key enviada no request.
   */
  protected function validaApiKey(Request $request): void {
    $provided = $request->headers->get('X-Api-Key');
    if ($provided === NULL) {
      $provided = $request->query->get('api_key');
    }

    $config = $this->configFactory->get('ambev_voting.settings');
    $expected = (string) $config->get('api_key');

    if (empty($expected) || empty($provided) || !hash_equals($expected, (string) $provided)) {
      throw new AccessDeniedHttpException('Chave de API inválida.');
    }
  }

  /**
   * Retorna TRUE se a votação está habilitada globalmente.
   */
  protected function isGlobalVotingEnabled(): bool {
    $config = $this->configFactory->get('ambev_voting.settings');
    return (bool) $config->get('global_voting_enabled');
  }

  /**
   * Carrega a pergunta pelo question_id público.
   */
  protected function loadQuestionByPublicId(string $question_public_id) {

    
    $storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $query = $storage->getQuery()
      ->condition('question_id', $question_public_id)
      ->condition('status', 1)
      ->accessCheck(FALSE)
      ->range(0, 1);
    $ids = $query->execute();

    if (empty($ids)) {
      return NULL;
    }
    return $storage->load(reset($ids));
  }

  /**
   * Transforma entidade pergunta em array
   */
  protected function serializeQuestion($question, bool $include_options = FALSE): array {
    $data = [
      'id' => $question->get('question_id')->value ?? (string) $question->id(),
      'title' => $question->get('title')->value ?? '',
      'description' => $question->get('description')->value ?? '',
      'show_results' => (bool) ($question->get('show_results')->value ?? FALSE),
      'voting_enabled' => (bool) ($question->get('voting_enabled')->value ?? TRUE),
    ];

    if ($include_options) {
      $option_storage = $this->entityTypeManager->getStorage('ambev_voting_option');
      $options = $option_storage->loadByProperties([
        'question' => $question->id(),
        'status' => 1,
      ]);

      $serialized_options = [];
      foreach ($options as $option) {
        $serialized_options[] = [
          'id' => $option->get('option_id')->value ?? (string) $option->id(),
          'title' => $option->get('title')->value ?? $option->label(),
          'description' => $option->hasField('description') && !$option->get('description')->isEmpty()
            ? $option->get('description')->value
            : '',
        ];
      }

      $data['options'] = $serialized_options;
    }

    return $data;
  }

  /**
   * LISTAGEM - GET /api/ambev/v1/voting/questions
   */
  public function listQuestions(Request $request): JsonResponse {
    try {
      $this->validaApiKey($request);
    }
    catch (AccessDeniedHttpException $e) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'invalid_api_key',
        'message' => $e->getMessage(),
      ], 401);
    }

    if (!$this->isGlobalVotingEnabled()) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'voting_disabled_globally',
        'message' => $this->t('A votação está desativada globalmente neste momento.'),
      ], 403);
    }

    $user_email = $request->query->get('user_email');
    $user = $this->loadUserByEmail($user_email);

    $storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $query = $storage->getQuery()
      ->condition('status', 1)
      ->accessCheck(FALSE);

    $ids = $query->execute();

    if (empty($ids)) {
      return new JsonResponse([
        'success' => TRUE,
        'data' => [],
      ]);
    }

    $questions = $storage->loadMultiple($ids);
    $data = [];

    foreach ($questions as $question) {
      $row = $this->serializeQuestion($question, TRUE);
      if ($user) {
        $row['has_voted'] = $this->votingManager->hasUserVoted($question->id(), $user->id());
      }
      $data[] = $row;
    }

    return new JsonResponse([
      'success' => TRUE,
      'data' => $data,
    ]);
  }

  /**
   * DETALHE - GET /api/ambev/v1/voting/questions/{question_id}
   */
  public function getQuestion(string $question_id, Request $request): JsonResponse {
    try {
      $this->validaApiKey($request);
    }
    catch (AccessDeniedHttpException $e) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'invalid_api_key',
        'message' => $e->getMessage(),
      ], 401);
    }

    if (!$this->isGlobalVotingEnabled()) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'voting_disabled_globally',
        'message' => $this->t('A votação está desativada globalmente neste momento.'),
      ], 403);
    }

    $question = $this->loadQuestionByPublicId($question_id);
    if (!$question) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'question_not_found',
        'message' => $this->t('Pergunta não encontrada.'),
      ], 404);
    }

    $data = [];    
    $data = $this->serializeQuestion($question, TRUE);

    // Verifica se o usuário já votou e informa no retorno.
    $user_email = $request->query->get('user_email');
    $user = $this->loadUserByEmail($user_email);
    if ($user) {
      $data['has_voted'] = $this->votingManager->hasUserVoted($question->id(), $user->id());
    }

    

    return new JsonResponse([
      'success' => TRUE,
      'data' => $data,
    ]);
  }

  /**
   * VOTO - POST /api/ambev/v1/voting/vote 
   */
  public function vote(Request $request): JsonResponse {
    try {
      $this->validaApiKey($request);
    }
    catch (AccessDeniedHttpException $e) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'invalid_api_key',
        'message' => $e->getMessage(),
      ], 401);
    }

    if (!$this->isGlobalVotingEnabled()) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'voting_disabled_globally',
        'message' => $this->t('A votação está desativada globalmente neste momento.'),
      ], 403);
    }

    $payload = json_decode($request->getContent(), TRUE);
    if (!is_array($payload)) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'invalid_json',
        'message' => $this->t('O corpo da requisição deve ser um objeto JSON válido.'),
      ], 400);
    }
    $question_public_id = $payload['question_id'] ?? NULL;
    $option_public_id = $payload['option_id'] ?? NULL;
    $user_email         = $payload['user_email'] ?? NULL;

    if (empty($question_public_id) || empty($option_public_id) || empty($user_email)) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'missing_parameters',
        'message' => $this->t('Os campos question_id, option_id e user_email são obrigatórios.'),
      ], 400);
    }
   
    // Carrega pergunta.
    $question = $this->loadQuestionByPublicId($question_public_id);
    if (!$question) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'question_not_found',
        'message' => $this->t('Pergunta não encontrada.'),
      ], 404);
    }

    if (!(bool) ($question->get('voting_enabled')->value ?? TRUE)) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'question_voting_disabled',
        'message' => $this->t('A votação está desativada para esta pergunta.'),
      ], 403);
    }

    // Carrega option pela option_id pública e garante que pertence à pergunta.
    $option_storage = $this->entityTypeManager->getStorage('ambev_voting_option');
    $query = $option_storage->getQuery()
      ->condition('option_id', (string) $option_public_id)
      ->condition('question', $question->id())
      ->condition('status', 1)
      ->accessCheck(FALSE)
      ->range(0, 1);

    $opt_ids = $query->execute();
    if (empty($opt_ids)) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'option_not_found',
        'message' => $this->t('Resposta não encontrada para esta pergunta.'),
      ], 404);
    }

    $option = $option_storage->load(reset($opt_ids));

    try {
      // serviço de votação existente
      $this->votingManager->registerVote($question->id(), $option->id(), $user_email);

      $response = [
        'success' => TRUE,
        'message' => $this->t('Voto registrado com sucesso.'),
      ];

      // Se a pergunta permite, já retorna os resultados atualizados.
      $show_results = (bool) ($question->get('show_results')->value ?? FALSE);
      if ($show_results) {
        $results = $this->resultCalculator->getResults($question_public_id);
        $response['results'] = $results;
      }

      return new JsonResponse($response, 201);
    }
    catch (\RuntimeException $e) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'business_error',
        'message' => $e->getMessage(),
      ], 400);
    }
    catch (\Throwable $e) {
      \Drupal::logger('ambev_voting')->error('Erro na API de voto: @m', ['@m' => $e->getMessage()]);
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'internal_error',
        'message' => $this->t('Erro interno durante o registro do voto.'),
      ], 500);
    }
  }

  /**
   * RESULTADOS - GET /api/ambev/v1/voting/questions/{question_id}/results
   */
  public function results(string $question_id, Request $request): JsonResponse {
    try {
      $this->validaApiKey($request);
    }
    catch (AccessDeniedHttpException $e) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'invalid_api_key',
        'message' => $e->getMessage(),
      ], 401);
    }

    if (!$this->isGlobalVotingEnabled()) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'voting_disabled_globally',
        'message' => $this->t('A votação está desativada globalmente neste momento.'),
      ], 403);
    }

    $question = $this->loadQuestionByPublicId($question_id);
    if (!$question) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'question_not_found',
        'message' => $this->t('Pergunta não encontrada.'),
      ], 404);
    }

    $show_results = (bool) ($question->get('show_results')->value ?? FALSE);
    if (!$show_results) {
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'results_not_available',
        'message' => $this->t('Os resultados não estão habilitados para esta pergunta.'),
      ], 403);
    }

    try {
      $results = $this->resultCalculator->getResults($question_id);

      return new JsonResponse([
        'success' => TRUE,
        'data' => $results,
      ]);
    }
    catch (\Throwable $e) {
      \Drupal::logger('ambev_voting')->error('Erro ao obter resultados via API: @m', ['@m' => $e->getMessage()]);
      return new JsonResponse([
        'success' => FALSE,
        'error' => 'internal_error',
        'message' => $this->t('Erro interno ao recuperar resultados.'),
      ], 500);
    }
  }

}

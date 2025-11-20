<?php

namespace Drupal\ambev_voting\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Database\UniqueConstraintViolationException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Psr\Log\LoggerInterface;

/**
 * Serviço responsável pela lógica de votação do teste Ambev.
 */
class AmbevVotingManager {

  /**
   * Gerenciador de tipos de entidade.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Usuário atual.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * Logger do módulo.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Fábrica de configuração.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Construtor.
   */
  public function __construct(
    EntityTypeManagerInterface $entityTypeManager,
    AccountProxyInterface $currentUser,
    LoggerInterface $logger,
    ConfigFactoryInterface $configFactory
  ) {
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
    $this->logger = $logger;
    $this->configFactory = $configFactory;
  }

  /**
   * Verifica se o usuário atual já votou em uma pergunta.
   */
  public function hasUserVoted(int $question_entity_id, ?int $uid = NULL): bool {
    if ($uid === NULL) {
      // fluxo normal: usa usuário logado
      $uid = (int) $this->currentUser->id();
    }

    if (!$uid) {
      // anônimo ou inválido
      return FALSE;
    }

    $vote_storage = $this->entityTypeManager->getStorage('ambev_voting_vote');
    $existing = $vote_storage->loadByProperties([
      'question' => $question_entity_id,
      'user' => $uid,
    ]);

    return !empty($existing);
  }


  /**
   * Registra um voto para a pergunta e opção informadas.
   */
  public function registerVote(int $question_entity_id, int $option_entity_id, ?string $user_email = NULL) {
    // Valida existência das entidades.
    $question_storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $option_storage = $this->entityTypeManager->getStorage('ambev_voting_option');
    $user_storage     = $this->entityTypeManager->getStorage('user');

    $question_entity = $question_storage->load($question_entity_id);
    if (!$question_entity) {
      throw new \RuntimeException('Pergunta não encontrada.');
    }

    $option_entity = $option_storage->load($option_entity_id);
    if (!$option_entity) {
      throw new \RuntimeException('Opção não encontrada.');
    }

  
    // VErifica se é voto via API externa (email informado) ou site (usuário logado).
    if ($user_email !== NULL) {
      // Voto vindo da API externa.
      $users = $user_storage->loadByProperties([
        'mail' => $user_email,
        'status' => 1,
      ]);
      $account = $users ? reset($users) : FALSE;

      if (!$account) {
        throw new \RuntimeException('Usuário não encontrado para o e-mail informado.');
      }

      $uid = (int) $account->id();
    }
    else {
    
      if ($this->currentUser->isAnonymous()) {
        throw new \RuntimeException('Usuários anônimos não podem votar.');
      }
      $uid = (int) $this->currentUser->id();
    }

    // Verifica voto duplicado
    if ($this->hasUserVoted($question_entity_id, $uid)) {
      throw new \RuntimeException('Você já votou nesta pergunta.');
    }

    // Verifica configuração global de votação
    $config = $this->configFactory->get('ambev_voting.settings');
    if ($config && $config->get('global_voting_enabled') === FALSE) {
      throw new \RuntimeException('A votação está desativada globalmente no momento.');
    }

    // Verifica se a votação está habilitada para a pergunta
    if ($question_entity->hasField('voting_enabled')) {
      $enabled = (bool) $question_entity->get('voting_enabled')->value;
      if (!$enabled) {
        throw new \RuntimeException('A votação está desabilitada para esta pergunta.');
      }
    }

    // Snapshots
    $question_public_id = $question_entity->hasField('question_id') ? ($question_entity->get('question_id')->value ?? NULL) : NULL;
    $question_title     = $question_entity->hasField('title') ? ($question_entity->get('title')->value ?? NULL) : NULL;
    $option_public_id   = $option_entity->hasField('option_id') ? ($option_entity->get('option_id')->value ?? NULL) : NULL;
    $option_title       = $option_entity->hasField('title') ? ($option_entity->get('title')->value ?? NULL) : NULL;

    // Prepara e salva a entidade de voto
    $vote_storage = $this->entityTypeManager->getStorage('ambev_voting_vote');    
    $vote_values = [
      'question' => $question_entity->id(),
      'option' => $option_entity->id(),
      'user' => $uid,
      'question_id_snapshot' => $question_public_id,
      'question_title_snapshot' => $question_title,
      'option_id_snapshot' => $option_public_id,
      'option_title_snapshot' => $option_title,
    ];

    // Log de sucesso
    $context = [
      '@q' => $question_entity_id,
      '@o' => $option_entity_id,
      '@u' => $uid,
    ];
    
    try {
      $vote_entity = $vote_storage->create($vote_values);
      $vote_entity->save();


      $question_public_id = $vote_values['question_id_snapshot'] ?? NULL;
      $question_title     = $vote_values['question_title_snapshot'] ?? NULL;
      $option_public_id   = $vote_values['option_id_snapshot'] ?? NULL;
      $option_title       = $vote_values['option_title_snapshot'] ?? NULL;

      // chama o upsert passando public ids e titles na ordem correta
      $this->upsertResult($question_public_id, $option_public_id, $question_title, $option_title);

      return $vote_entity;
    }
    catch (UniqueConstraintViolationException $e) {
      // Voto duplicado detectado.
      $this->logger->warning('Voto duplicado detectado ao criar voto. question=@q option=@o user=@u. Message: @m', [
        '@q' => $question_entity_id,
        '@o' => $option_entity_id,
        '@u' => $uid,
        '@m' => $e->getMessage(),
      ]);
      throw new \RuntimeException('Você já votou nesta pergunta.');
    }
    catch (IntegrityConstraintViolationException $e) {
      // Erro de integridade que não foi identificado como Unique
      $this->logger->error('Erro de integridade ao gravar voto. question=@q option=@o user=@u. Message: @m', [
        '@q' => $question_entity_id,
        '@o' => $option_entity_id,
        '@u' => $uid,
        '@m' => $e->getMessage(),
      ]);
      throw new \RuntimeException('Erro ao registrar o voto. Por favor tente novamente.');
    }
    catch (\Throwable $e) {
      // Erro genérico inesperado
      $this->logger->error('Erro ao gravar voto inesperado. question=@q option=@o user=@u. Exception: @m', [
        '@q' => $question_entity_id,
        '@o' => $option_entity_id,
        '@u' => $uid,
        '@m' => $e->getMessage(),
      ]);
      throw new \RuntimeException('Erro interno ao registrar o voto.');
    }
  }

  /**
   * Resolve uma pergunta a partir de diferentes formatos
   */
  public function resolveQuestion($question) {
    $storage = $this->entityTypeManager->getStorage('ambev_voting_question');

    // Se for entidade, retorna direto.
    if (is_object($question) && method_exists($question, 'getEntityTypeId') && $question->getEntityTypeId() === 'ambev_voting_question') {
      return $question;
    }

    // Se for numérico assume internal id.
    if (is_numeric($question)) {
      return $storage->load((int) $question);
    }

    // Se for string tenta buscar por question_id.
    if (is_string($question) && !empty($question)) {
      $ids = $storage->getQuery()->condition('question_id', $question)->execute();
      if (!empty($ids)) {
        return $storage->load(reset($ids));
      }
    }

    return NULL;
  }

  /**
   * Upsert para a tabela ambev_voting_results
   */
  protected function upsertResult($question_public_id, $option_public_id, $question_title = null, $option_title = null): void {
    $connection = \Drupal::database();

    // Normaliza
    $q_public = $question_public_id !== NULL ? (string) $question_public_id : NULL;
    $o_public = $option_public_id !== NULL ? (string) $option_public_id : NULL;
    $q_title  = $question_title   !== NULL ? (string) $question_title   : NULL;
    $o_title  = $option_title     !== NULL ? (string) $option_title     : NULL;

    if (empty($q_public) || empty($o_public)) {
      $this->logger->warning('upsertResult: identificadores vazios. q=@q o=@o', ['@q' => $q_public, '@o' => $o_public]);
      return;
    }

    $now = time();

    try {
      //  Tenta atualizar primeiro
      $update = $connection->update('ambev_voting_results')
        ->expression('votes', 'votes + 1')
        ->fields(['updated_at' => $now])
        ->condition('question_id', $q_public)
        ->condition('option_id', $o_public);

      $affected = $update->execute();

      if ($affected > 0) {
        // Atualizou — terminou
        return;
      }

      // Não atualizou — tenta inserir
      $insert_fields = [
        'question_id'   => $q_public,
        'question_title'=> $q_title,
        'option_id'     => $o_public,
        'option_title'  => $o_title,
        'votes'         => 1,
        'updated_at'    => $now,
      ];

      $connection->insert('ambev_voting_results')
        ->fields($insert_fields)
        ->execute();
    }
    catch (\Throwable $e) {
      $this->logger->error('upsertResult FAILED: @m q=@q o=@o fields=@f', [
        '@m' => $e->getMessage(),
        '@q' => $q_public,
        '@o' => $o_public,
        '@f' => json_encode($insert_fields ?? []),
      ]);

      throw new \RuntimeException('Erro ao atualizar tabela de resultados agregados.');
    }
  }




}
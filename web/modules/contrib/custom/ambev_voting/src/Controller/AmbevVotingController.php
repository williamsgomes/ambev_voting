<?php

namespace Drupal\ambev_voting\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\ambev_voting\Service\AmbevVotingManager;
use Drupal\ambev_voting\Service\AmbevVotingResultCalculator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller para a listagem de votações e página de detalhe.
 */
class AmbevVotingController extends ControllerBase {

  protected $entityTypeManager;
  protected $formBuilder;
  protected $votingManager;
  protected $resultCalculator;

  public function __construct(EntityTypeManagerInterface $entity_type_manager, FormBuilderInterface $form_builder, AmbevVotingManager $voting_manager, AmbevVotingResultCalculator $result_calculator) {
    $this->entityTypeManager = $entity_type_manager;
    $this->formBuilder = $form_builder;
    $this->votingManager = $voting_manager;
    $this->resultCalculator = $result_calculator;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('form_builder'),
      $container->get('ambev_voting.manager'),
      $container->get('ambev_voting.result_calculator')
    );
  }

  protected function getFieldValue($entity, string $field_name): string {
    if (!$entity || !$entity->hasField($field_name)) {
      return '';
    }
    $field = $entity->get($field_name);
    if (is_array($field->getValue())) {
      $v = $field->getValue();
      $first = reset($v);
      if (is_array($first) && isset($first['value'])) {
        return (string) $first['value'];
      }
      if (is_scalar($first)) {
        return (string) $first;
      }
      return '';
    }
    try {
      $val = $entity->get($field_name)->value ?? '';
      return is_null($val) ? '' : (string) $val;
    }
    catch (\Throwable $e) {
      return '';
    }
  }

  /**
   * Página /vote - lista todas as perguntas.
   */
  public function list() {
    $question_storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    // Carrega todas as perguntas ativas.
    $questions = $question_storage->loadByProperties(['status' => 1]);

    $uid = $this->currentUser()->id();
    $vote_storage = $this->entityTypeManager->getStorage('ambev_voting_vote');

    $items = [];
    foreach ($questions as $question) {
     
      $voting_enabled = (bool) $this->getFieldValue($question, 'voting_enabled');
      // if (!$enabled) {
      //   continue;
      // }

      $question_id_public = $this->getFieldValue($question, 'question_id');
      $question_title = $this->getFieldValue($question, 'title');
      $question_description = $this->getFieldValue($question, 'description');

      // Checa se o usuário já votou (usa campo 'user' na entidade vote).
      $has_voted = (bool) $vote_storage->loadByProperties([
        'question' => $question->id(),
        'user' => $uid,
      ]);

      $result_visibility = (bool) $this->getFieldValue($question, 'show_results');

      $items[] = [
        'question_entity' => $question,
        'question_id' => $question_id_public,
        'title' => $question_title,
        'description' => $question_description,
        'has_voted' => $has_voted,        
        'voting_enabled' => $voting_enabled,
        'voted_option' => $this->getUserVoteOption($vote_storage, $question->id(), $uid),
        'show_results' => $result_visibility,
      ];
    }

    $build = [
      '#theme' => 'ambev_voting_list',
      '#items' => $items,
      '#attached' => [
        'library' => ['ambev_voting/ambev_voting_styles'],
      ],
    ];

    return $build;
  }

  /**
   * Página de detalhe /vote/{question_id}
   */
  public function detail($question_id) {

    // verificação se pergunta existe
    $question = $this->loadQuestionByIdentifier($question_id);
    if (!$question) {
      return new RedirectResponse('/vote');
    }

    $uid = $this->currentUser()->id();
    $vote_storage = $this->entityTypeManager->getStorage('ambev_voting_vote');

    // já existente: checa se o usuário já votou
    $has_voted = (bool) $vote_storage->loadByProperties([
      'question' => $question->id(),
      'user' => $uid,
    ]);
    $voted_option = $this->getUserVoteOption($vote_storage, $question->id(), $uid);

   

    // FLAG: pergunta habilitada (se o campo não existir assumimos true)
    $question_enabled = true;
    if ($question->hasField('voting_enabled')) {
      $question_enabled = (bool) $question->get('voting_enabled')->value;
    }

    //  var_dump($question_enabled);die;
    // FLAG: configuração global 
    $global_config = \Drupal::config('ambev_voting.settings');
    $global_voting_enabled = $global_config ? ($global_config->get('global_voting_enabled') !== FALSE) : true;

    // usuário anônimo?
    $user_is_anonymous = $this->currentUser()->isAnonymous();

    // pode votar?
    $can_vote = $global_voting_enabled && $question_enabled && !$has_voted && !$user_is_anonymous;

   
    // Decidir se mostramos o formulário: somente se pode votar
    $form = NULL;
    if ($can_vote) {
      $form = $this->formBuilder->getForm('Drupal\ambev_voting\Form\AmbevVotingForm', $question->id());
    }

    // carregar resultados (como você já fazia)
    $show_results_config = (bool) $this->getFieldValue($question, 'show_results');
    $results = ['total' => 0, 'items' => []];

    if ($show_results_config) {
      try {
        $question_public_id = $this->getFieldValue($question, 'question_id');
        $raw = $this->resultCalculator->getResults($question_public_id);

        if (is_array($raw) && isset($raw['total']) && isset($raw['items'])) {
          $results = [
            'total' => (int) $raw['total'],
            'items' => $raw['items'],
          ];
        }
        else {
          $results = ['total' => 0, 'items' => []];
        }
      }
      catch (\Throwable $e) {
        \Drupal::logger('ambev_voting')->warning('Erro ao obter resultados para question @q: @m', [
          '@q' => $this->getFieldValue($question, 'question_id') ?: $question->id(),
          '@m' => $e->getMessage(),
        ]);
        $results = ['total' => 0, 'items' => []];
      }
    }

    $build = [
      '#theme' => 'ambev_voting_detail',
      '#question' => $question,
      '#has_voted' => $has_voted,
      '#question_enabled' => $question_enabled,
      '#global_voting_enabled' => $global_voting_enabled,
      '#user_is_anonymous' => $user_is_anonymous,
      '#voted_option' => $voted_option,
      '#show_results' => $show_results_config,
      '#results' => $results,
      '#form' => $form,
      '#attached' => [
        'library' => ['ambev_voting/ambev_voting_styles'],
      ],
      // desativa cache - comentaria se o sistema fosse para produção
      '#cache' => ['max-age' => 0],
    ];

    return $build;

  }

  /**
   * Título da página de detalhe.
   */
  public function title($question_id) {
    $question = $this->loadQuestionByIdentifier($question_id);
    return $question ? $this->getFieldValue($question, 'title') : $this->t('Votação');
  }

  /**
   * Carrega pergunta pelo question_id público.
   */
  protected function loadQuestionByIdentifier($identifier) {
    $storage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $questions = $storage->loadByProperties(['question_id' => $identifier, 'status' => 1]);
    return $questions ? reset($questions) : NULL;
  }

  /**
   * Recupera o option_id e o título que o usuário votou.
   */
  protected function getUserVoteOption($vote_storage, $question_entity_id, $uid) {
    $votes = $vote_storage->loadByProperties([
      'question' => $question_entity_id,
      'user' => $uid,
    ]);

    if (empty($votes)) {
      return NULL;
    }

    $vote = reset($votes);

    $option_snapshot_title = $this->getFieldValue($vote, 'option_title_snapshot');
    $option_snapshot_id = $this->getFieldValue($vote, 'option_id_snapshot');

    return [
      'option_id' => $option_snapshot_id,
      'title' => $option_snapshot_title,
    ];
  }

}

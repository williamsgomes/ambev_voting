<?php

namespace Drupal\ambev_voting\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\ambev_voting\Service\AmbevVotingManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Formulário para registrar voto em uma pergunta.
 */
class AmbevVotingForm extends FormBase {

  /**
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * @var \Drupal\ambev_voting\Service\AmbevVotingManager
   */
  protected $votingManager;

  /**
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $questionStorage;

  /**
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $optionStorage;

  /**
   * @var \Drupal\Core\File\FileUrlGeneratorInterface
   */
  protected $fileUrlGenerator;

  /**
   * ID interno da pergunta (entity ID).
   *
   * @var int|null
   */
  protected $questionId;

  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    AmbevVotingManager $voting_manager,
    FileUrlGeneratorInterface $file_url_generator
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->votingManager = $voting_manager;
    $this->fileUrlGenerator = $file_url_generator;

    $this->questionStorage = $this->entityTypeManager->getStorage('ambev_voting_question');
    $this->optionStorage = $this->entityTypeManager->getStorage('ambev_voting_option');
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('ambev_voting.manager'),
      $container->get('file_url_generator')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ambev_voting_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $question_id = NULL) {
   
    $this->questionId = (int) $question_id;
    $question = $this->questionStorage->load($this->questionId);

    if (!$question) {
      $this->messenger()->addError($this->t('Pergunta não encontrada.'));
      return $form;
    }

    // Carrega opções ativas da pergunta.
    $options = $this->optionStorage->loadByProperties([
      'question' => $question->id(),
      'status' => 1,
    ]);

    if (empty($options)) {
      $this->messenger()->addWarning($this->t('Nenhuma opção disponível para votação.'));
      return $form;
    }

    $radio_options = [];
    $radio_meta = [];

    foreach ($options as $option) {
      $id = $option->id();
      $radio_options[$id] = $option->label();

      $image_url = NULL;
      if ($option->hasField('image') && !$option->get('image')->isEmpty()) {
        $file = $option->get('image')->entity;
        if ($file) {
          $image_url = $this->fileUrlGenerator->generateAbsoluteString($file->getFileUri());
        }
      }

      $radio_meta[$id] = [
        'description' => $option->hasField('description') && !$option->get('description')->isEmpty()
          ? $option->get('description')->value
          : '',
        'image_url' => $image_url,
      ];
    }

    $form['option'] = [
      '#type' => 'radios',
      '#options' => $radio_options,
      '#options_meta' => $radio_meta,
      '#theme' => 'ambev_voting_vote_radios',
      '#required' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Votar'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    
    $selected_option_entity_id = $form_state->getValue('option');
    $option = $this->optionStorage->load($selected_option_entity_id);

    if (!$option) {
      $this->messenger()->addError($this->t('Opção inválida.'));
      return;
    }

    if (empty($this->questionId)) {
      $this->messenger()->addError($this->t('Pergunta inválida para registro do voto.'));
      return;
    }

    try {
      $this->votingManager->registerVote($this->questionId, $option->id());
      $this->messenger()->addStatus($this->t('Voto registrado com sucesso.'));
    }
    catch (\RuntimeException $e) {
      $this->messenger()->addError($this->t('Não foi possível registrar o voto: @m', ['@m' => $e->getMessage()]));
      return;
    }
    catch (\Throwable $e) {
      \Drupal::logger('ambev_voting')->error('Erro ao gravar voto: @m', ['@m' => $e->getMessage()]);
      $this->messenger()->addError($this->t('Erro interno ao registrar voto.'));
      return;
    }

    // Redireciona para a tela de detalhe usando o question_id público.
    $question = $this->questionStorage->load($this->questionId);
    $public_id = $question && $question->hasField('question_id') && !$question->get('question_id')->isEmpty()
      ? $question->get('question_id')->value
      : $this->questionId;

    $form_state->setRedirect('ambev_voting.vote_detail', [
      'question_id' => $public_id,
    ]);
  }

}

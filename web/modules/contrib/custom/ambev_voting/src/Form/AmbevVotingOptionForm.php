<?php

namespace Drupal\ambev_voting\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form handler para criar/editar opções de votação.
 */
class AmbevVotingOptionForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ambev_voting_option_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $form = parent::buildForm($form, $form_state);

    $form['option_id']['#access'] = FALSE;
    $form['question']['#access']  = FALSE;

    $form['help'] = [
      '#type' => 'item',
      '#markup' => $this->t(
        '<p>Cada opção de resposta pertence a uma pergunta. ' .
        'Selecione a pergunta no campo <strong>Pergunta</strong> e ' .
        'preencha título, descrição e (opcionalmente) uma imagem.</p>'
      ),
      '#weight' => -100,
    ];

    // tenta pré-definir o campo question via query param 'question'
    $question_q = \Drupal::request()->query->get('question');
    if ($question_q && $this->entity->isNew()) {
      // tenta carregar por internal id; se encontrado, seta o campo question.
      if (is_numeric($question_q)) {
        $q_entity = \Drupal::entityTypeManager()->getStorage('ambev_voting_question')->load((int) $question_q);
        if ($q_entity) {
          $this->entity->set('question', $q_entity->id());
          // define também valor default no widget (se houver):
          if (isset($form['question']['widget'][0]['target_id'])) {
            $form['question']['widget'][0]['target_id']['#default_value'] = $q_entity;
          }
        }
      }
    }


    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    // Validação para evitar títulos duplicados.    
    $title = trim($form_state->getValue('title')[0]['value'] ?? '');
    if ($title === '') {
      return;
    }

    $option = $this->entity;

    // A pergunta associada (campo entity reference 'question').
    $question_target = $form_state->getValue('question')[0]['target_id'] ?? NULL;
    if (empty($question_target)) {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('ambev_voting_option');

    $query = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('question', $question_target)
      ->condition('title', $title);

    if (!$option->isNew()) {
      $query->condition('id', $option->id(), '<>');
    }

    $ids = $query->range(0, 1)->execute();

    if (!empty($ids)) {
      $form_state->setErrorByName('title', $this->t(
        'Já existe uma opção com este título para esta pergunta. Use outro título.'
      ));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $entity = $this->getEntity();
    $status = parent::save($form, $form_state);

    switch ($status) {
      case SAVED_NEW:
        $this->messenger()->addStatus($this->t(
          'Opção "@label" criada com sucesso.',
          ['@label' => $entity->label()]
        ));
        break;

      default:
        $this->messenger()->addStatus($this->t(
          'Opção "@label" atualizada com sucesso.',
          ['@label' => $entity->label()]
        ));
        break;
    }

    // Redireciona para a edição da pergunta relacionada.
    $question_q = \Drupal::request()->query->get('question');
    if($question_q){
      $form_state->setRedirect('entity.ambev_voting_question.edit_form', ['ambev_voting_question' => $question_q]);
    }
    
  }

}

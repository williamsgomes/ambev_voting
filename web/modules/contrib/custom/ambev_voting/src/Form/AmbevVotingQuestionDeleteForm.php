<?php

namespace Drupal\ambev_voting\Form;

use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Formulário de exclusão para perguntas de votação da Ambev.
 */
class AmbevVotingQuestionDeleteForm extends ContentEntityDeleteForm {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ambev_voting_question_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    $entity = $this->getEntity();
    return $this->t(
      'Tem certeza de que deseja excluir a pergunta "@label"?',
      ['@label' => $entity->label()]
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('Essa ação não poderá ser desfeita. Todos os votos e opções associados podem ser afetados.');
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText() {
    return $this->t('Excluir');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelText() {
    return $this->t('Cancelar');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    // Volta para a listagem de perguntas.
    return $this->getEntity()->toUrl('collection');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $entity = $this->getEntity();
    $label = $entity->label();

    parent::submitForm($form, $form_state);

    $this->messenger()->addStatus($this->t(
      'A pergunta "@label" foi excluída.',
      ['@label' => $label]
    ));

    $form_state->setRedirectUrl($entity->toUrl('collection'));
  }

}

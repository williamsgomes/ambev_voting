<?php

namespace Drupal\ambev_voting;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Link;

/**
 * Listagem administrativa de perguntas de votação.
 */
class AmbevVotingQuestionListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['id'] = $this->t('ID');
    //$header['question_id'] = $this->t('Identificador');
    $header['title'] = $this->t('Título');
    $header['status'] = $this->t('Status');
    $header['show_results'] = $this->t('Exibir resultados');
    $header['voting_enabled'] = $this->t('Votação habilitada');
    $header['created'] = $this->t('Criado em');

    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    $row['id'] = $entity->id();
    //$row['question_id'] = $entity->get('question_id')->value;
    $row['title'] = Link::fromTextAndUrl(
      $entity->label(),
      $entity->toUrl('edit-form')
    );

    $row['status'] = $entity->get('status')->value ? $this->t('Publicado') : $this->t('Despublicado');
    $row['show_results'] = $entity->get('show_results')->value ? $this->t('Sim') : $this->t('Não');
    $row['voting_enabled'] = $entity->get('voting_enabled')->value ? $this->t('Sim') : $this->t('Não');
    $row['created'] = \Drupal::service('date.formatter')->format($entity->get('created')->value);

    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function render() {
    // Usa o render padrão.
    $build = parent::render();

    // Título da página.
    $build['#title'] = $this->t('Perguntas de votação');

    // Texto de ajuda acima da tabela, explicando o que fazer.
    $build['description'] = [
      '#markup' => $this->t(
    '<p>Nesta tela você gerencia todas as perguntas de votação. 
    Use o botão "Adicionar pergunta" para cadastrar uma nova questão.</p>'
    ) . '<br>',
      '#weight' => -10,
    ];

    return $build;
  }

}

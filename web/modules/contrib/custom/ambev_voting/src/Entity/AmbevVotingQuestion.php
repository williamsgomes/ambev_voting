<?php

namespace Drupal\ambev_voting\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Entidade de Pergunta de Votação da Ambev.
 *
 * @ContentEntityType(
 *   id = "ambev_voting_question",
 *   label = @Translation("Ambev Voting Question"),
 *   label_collection = @Translation("Ambev Voting Questions"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "list_builder" = "Drupal\ambev_voting\AmbevVotingQuestionListBuilder",
 *     "form" = {
 *       "default" = "Drupal\ambev_voting\Form\AmbevVotingQuestionForm",
 *       "add" = "Drupal\ambev_voting\Form\AmbevVotingQuestionForm",
 *       "edit" = "Drupal\ambev_voting\Form\AmbevVotingQuestionForm",
 *       "delete" = "Drupal\ambev_voting\Form\AmbevVotingQuestionDeleteForm"
 *     },
 *     "access" = "Drupal\Core\Entity\EntityAccessControlHandler",
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider"
 *     }
 *   },
 *   base_table = "ambev_voting_question",
 *   admin_permission = "administer ambev voting",
 *   translatable = FALSE,
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *     "label" = "title",
 *     "langcode" = "langcode"
 *   },
 *   links = {
 *     "canonical" = "/admin/content/ambev-voting/questions/{ambev_voting_question}",
 *     "add-form" = "/admin/content/ambev-voting/questions/add",
 *     "edit-form" = "/admin/content/ambev-voting/questions/{ambev_voting_question}/edit",
 *     "delete-form" = "/admin/content/ambev-voting/questions/{ambev_voting_question}/delete",
 *     "collection" = "/admin/content/ambev-voting/questions"
 *   }
 * )
 */

class AmbevVotingQuestion extends ContentEntityBase {

  use EntityChangedTrait;

  /**
   * Define os campos base da entidade de Pergunta de Votação.
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    
    $fields = parent::baseFieldDefinitions($entity_type);

    // Identificador único para API.
    $fields['question_id'] = BaseFieldDefinition::create('string')
    ->setLabel(t('Question ID'))
    ->setDescription(t('Identificador único público da pergunta.'))
    ->setRequired(TRUE)
    ->setReadOnly(TRUE)
    ->setSetting('max_length', 64)
    ->setSetting('is_ascii', TRUE)
    ->setDisplayOptions('form', [
      'type' => 'string_textfield',
      'weight' => -20,
    ])
    ->setDisplayConfigurable('form', TRUE)
    ->setDefaultValueCallback(static::class . '::generateQuestionId');


    // Título exibido da pergunta.
    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Título'))
      ->setDescription(t('Título da pergunta de votação.'))
      ->setRequired(TRUE)
      ->setTranslatable(FALSE)
      ->setSettings([
        'max_length' => 255,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayOptions('view', [
        'type' => 'string',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Descrição opcional da pergunta.
    $fields['description'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Descrição'))
      ->setDescription(t('Descrição opcional para detalhar a pergunta.'))
      ->setRequired(FALSE)
      ->setTranslatable(FALSE)
      ->setDisplayOptions('form', [
        'type' => 'text_textarea',
        'weight' => 0,
      ])
      ->setDisplayOptions('view', [
        'type' => 'text_default',
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Status da pergunta (ativa ou não).
    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Ativa'))
      ->setDescription(t('Indica se a pergunta está visível.'))
      ->setDefaultValue(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 5,
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Flag para exibir resultados após o voto.
    $fields['show_results'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Exibir resultados'))
      ->setDescription(t('Define se o resultado será exibido após o usuário votar.'))
      ->setDefaultValue(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 10,
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Controle individual de habilitação da votação.
    $fields['voting_enabled'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Votação habilitada'))
      ->setDescription(t('Define se a votação está habilitada para esta pergunta.'))
      ->setDefaultValue(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 15,
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Langcode (idioma)
    $fields['langcode'] = BaseFieldDefinition::create('language')
    ->setLabel(t('Language'))
    ->setDescription(t('The language code for this entity.'))
    ->setRevisionable(TRUE)
    ->setTranslatable(FALSE)
    ->setDisplayOptions('form', [
      'type' => 'language_select',
      'weight' => 5,
    ])
    ->setDisplayConfigurable('form', TRUE);

    // Data de criação.
    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Criado em'))
      ->setDescription(t('Data e hora em que a pergunta foi criada.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => 90,
      ])
      ->setDisplayConfigurable('view', TRUE);

    // Data da última alteração.
    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Atualizado em'))
      ->setDescription(t('Data e hora da última alteração da pergunta.'));

    return $fields;
  }

  /**
 * Callback para gerar question_id automaticamente.
 */
  public static function generateQuestionId() {
    return ['Q-' . substr(\Drupal::service('uuid')->generate(), 0, 12)];
  }


}

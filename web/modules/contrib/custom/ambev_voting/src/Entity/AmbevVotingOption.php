<?php

namespace Drupal\ambev_voting\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Entidade de Opção de Votação da Ambev.
 *
 * @ContentEntityType(
 *   id = "ambev_voting_option",
 *   label = @Translation("Ambev Voting Option"),
 *   label_collection = @Translation("Ambev Voting Options"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "form" = {
 *       "default" = "Drupal\ambev_voting\Form\AmbevVotingOptionForm",
 *       "add" = "Drupal\ambev_voting\Form\AmbevVotingOptionForm",
 *       "edit" = "Drupal\ambev_voting\Form\AmbevVotingOptionForm",
 *       "delete" = "Drupal\ambev_voting\Form\AmbevVotingOptionDeleteForm"
 *     },
 *     "access" = "Drupal\Core\Entity\EntityAccessControlHandler",
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider"
 *     }
 *   },
 *   base_table = "ambev_voting_option",
 *   admin_permission = "administer ambev voting",
 *   translatable = FALSE,
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *     "label" = "title",
 *     "langcode" = "langcode"
 *   },
 *   links = {
 *     "canonical" = "/admin/content/ambev-voting/options/{ambev_voting_option}",
 *     "add-form" = "/admin/content/ambev-voting/options/add",
 *     "edit-form" = "/admin/content/ambev-voting/options/{ambev_voting_option}/edit",
 *     "delete-form" = "/admin/content/ambev-voting/options/{ambev_voting_option}/delete",
 *     "collection" = "/admin/content/ambev-voting/options"
 *   }
 * )
 */

class AmbevVotingOption extends ContentEntityBase {

  use EntityChangedTrait;

  /**
   * Define os campos base da entidade de Opção de Votação.
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    // Identificador único da opção (público).
    $fields['option_id'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Option ID'))
      ->setDescription(t('Identificador único público da opção.'))
      ->setRequired(TRUE)
      ->setReadOnly(TRUE)
      ->setSetting('max_length', 64)
      ->setSetting('is_ascii', TRUE)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -20,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDefaultValueCallback(static::class . '::generateOptionId');

    // Referência para a pergunta.
    $fields['question'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Pergunta'))
      ->setDescription(t('Pergunta à qual esta opção pertence.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'ambev_voting_question')
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -10,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'autocomplete_type' => 'tags',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Título exibido da opção.
    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Título'))
      ->setDescription(t('Título exibido para esta opção.'))
      ->setRequired(TRUE)
      ->setTranslatable(FALSE)
      ->setSettings([
        'max_length' => 255,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => 0,
      ])
      ->setDisplayOptions('view', [
        'type' => 'string',
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Descrição opcional da opção.
    $fields['description'] = BaseFieldDefinition::create('text_long')
      ->setLabel(t('Descrição'))
      ->setDescription(t('Descrição opcional para detalhar esta opção.'))
      ->setRequired(FALSE)
      ->setTranslatable(FALSE)
      ->setDisplayOptions('form', [
        'type' => 'text_textarea',
        'weight' => 5,
      ])
      ->setDisplayOptions('view', [
        'type' => 'text_default',
        'weight' => 5,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Imagem associada à opção.
    $fields['image'] = BaseFieldDefinition::create('image')
      ->setLabel(t('Imagem'))
      ->setDescription(t('Imagem opcional associada à opção.'))
      ->setRequired(FALSE)
      ->setTranslatable(TRUE)
      ->setSettings([
        'file_extensions' => 'png jpg jpeg gif',
        'alt_field' => TRUE,
        'title_field' => FALSE,
      ])
      ->setDisplayOptions('form', [
        'type' => 'image_image',
        'weight' => 10,
      ])
      ->setDisplayOptions('view', [
        'type' => 'image',
        'weight' => 10,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Peso para ordenação das opções.
    $fields['weight'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('Peso'))
      ->setDescription(t('Define a ordem de exibição das opções.'))
      ->setDefaultValue(0)
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => 15,
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Status da opção (ativa ou não).
    $fields['status'] = BaseFieldDefinition::create('boolean')
      ->setLabel(t('Ativa'))
      ->setDescription(t('Indica se a opção está ativa para votação.'))
      ->setDefaultValue(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'boolean_checkbox',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('form', TRUE);

    // Langcode (idioma)
    $fields['langcode'] = BaseFieldDefinition::create('language')
    ->setLabel(t('Language'))
    ->setDescription(t('The language code for this entity.'))
    ->setRevisionable(TRUE)
    ->setTranslatable(TRUE)
    ->setDisplayOptions('form', [
      'type' => 'language_select',
      'weight' => 5,
    ])
    ->setDisplayConfigurable('form', TRUE);

    // Data de criação.
    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Criado em'))
      ->setDescription(t('Data e hora em que a opção foi criada.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => 90,
      ])
      ->setDisplayConfigurable('view', TRUE);

    // Data da última alteração.
    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Atualizado em'))
      ->setDescription(t('Data e hora da última alteração da opção.'));

    return $fields;
  }

  public static function generateOptionId() {
    return ['O-' . substr(\Drupal::service('uuid')->generate(), 0, 12)];
  }


}

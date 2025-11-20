<?php

namespace Drupal\ambev_voting\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Entidade de Voto da Ambev.
 *
 * @ContentEntityType(
 *   id = "ambev_voting_vote",
 *   label = @Translation("Ambev Voting Vote"),
 *   label_collection = @Translation("Ambev Voting Votes"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "access" = "Drupal\ambev_voting\Entity\VoteAccessControlHandler",
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider"
 *     }
 *   },
 *   base_table = "ambev_voting_vote",
 *   admin_permission = "administer ambev voting",
 *   translatable = FALSE,
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid"
 *   },
 *   links = {
 *     "canonical" = "/admin/reports/ambev-voting/votes/{ambev_voting_vote}",
 *     "collection" = "/admin/reports/ambev-voting/votes"
 *   }
 * )
 */

class AmbevVotingVote extends ContentEntityBase {


  use EntityChangedTrait;

  /**
   * Define os campos base da entidade de Voto.
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    // Snapshot: question_id da pergunta no momento do voto (campo público usado pela API)
    $fields['question_id_snapshot'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Question ID (snapshot)'))
      ->setDescription(t('Identificador público (question_id) da pergunta no momento do voto. Mantido para histórico mesmo se a pergunta for excluída.'))
      ->setSettings(['max_length' => 64, 'text_processing' => 0])
      ->setDisplayOptions('view', ['label' => 'hidden', 'type' => 'string'])
      ->setDisplayConfigurable('view', TRUE);

    // Snapshot: título da pergunta
    $fields['question_title_snapshot'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Question title (snapshot)'))
      ->setDescription(t('Título da pergunta no momento do voto.'))
      ->setSettings(['max_length' => 255, 'text_processing' => 0])
      ->setDisplayOptions('view', ['label' => 'hidden'])
      ->setDisplayConfigurable('view', TRUE);

    // Snapshot: id e título da opção no momento do voto
    $fields['option_id_snapshot'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Option ID (snapshot)'))
      ->setDescription(t('ID da opção no momento do voto (mantido para referência mesmo que a opção seja excluída).'))
      ->setSettings(['max_length' => 64, 'text_processing' => 0])
      ->setDisplayOptions('view', ['label' => 'hidden', 'type' => 'string'])
      ->setDisplayConfigurable('view', TRUE);

    $fields['option_title_snapshot'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Option title (snapshot)'))
      ->setDescription(t('Título da opção no momento do voto.'))
      ->setSettings(['max_length' => 255, 'text_processing' => 0])
      ->setDisplayOptions('view', ['label' => 'hidden'])
      ->setDisplayConfigurable('view', TRUE);
  
    // Pergunta relacionada.
    $fields['question'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Pergunta'))
      ->setDescription(t('Pergunta de votação relacionada a este voto.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'ambev_voting_question');

    // Opção escolhida.
    $fields['option'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Opção'))
      ->setDescription(t('Opção selecionada pelo usuário.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'ambev_voting_option');

    // Usuário autenticado que realizou o voto.
    $fields['user'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Usuário'))
      ->setDescription(t('Usuário autenticado que registrou o voto.'))
      ->setRequired(TRUE)
      ->setSetting('target_type', 'user');

    // Data de criação do voto.
    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Criado em'))
      ->setDescription(t('Data e hora em que o voto foi registrado.'))
      ->setDisplayOptions('view', [
        'type' => 'timestamp',
        'weight' => 90,
      ])
      ->setDisplayConfigurable('view', TRUE);

    // Data da última alteração 
    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Atualizado em'))
      ->setDescription(t('Data e hora da última alteração do voto.'));

    return $fields;
  }

}

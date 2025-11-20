<?php

namespace Drupal\ambev_voting\Entity;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Controla permissões da entidade de voto.
 *
 * Bloqueia totalmente a exclusão (delete) para garantir integridade.
 */
class VoteAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account) {

    // Bloqueia DELETE para todos os usuários.
    if ($operation === 'delete') {
      return AccessResult::forbidden()->cachePerPermissions();
    }

    // Bloqueia a operação de UPDATE também (votos não devem ser editados).
    if ($operation === 'update') {
      return AccessResult::forbidden()->cachePerPermissions();
    }

    // Permite apenas leitura:
    if ($operation === 'view') {
      return AccessResult::allowed();
    }

    // Para qualquer outra operação, manter regra padrão.
    return parent::checkAccess($entity, $operation, $account);
  }
}

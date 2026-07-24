<?php

declare(strict_types=1);

namespace Drupal\support_tickets;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;

/**
 * Access controller for support tickets.
 */
final class SupportTicketAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  public function access(EntityInterface $entity, $operation, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
    if ($operation === 'delete' && $entity instanceof SupportTicketInterface) {
      $account = $this->prepareUser($account);
      if ($account->hasPermission('administer support tickets')
        || $account->hasPermission('delete support tickets')) {
        return parent::access($entity, $operation, $account, $return_as_object);
      }

      $delete_result = $this->checkDeleteAccess($entity, $account);
      if ($delete_result->isForbidden()) {
        return $return_as_object ? $delete_result : FALSE;
      }
    }

    return parent::access($entity, $operation, $account, $return_as_object);
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The ticket entity being accessed.
   * @param string $operation
   *   The entity operation being performed.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
    assert($entity instanceof SupportTicketInterface);

    if ($account->hasPermission('administer support tickets')) {
      return AccessResult::allowed()->cachePerPermissions();
    }

    return match ($operation) {
      'view' => AccessResult::allowedIf(
        $account->hasPermission('view all support tickets') ||
        ($account->hasPermission('view own support tickets') && (int) $entity->getOwnerId() === (int) $account->id())
      )->cachePerPermissions()->addCacheableDependency($entity),

      'update' => AccessResult::allowedIf(
        $account->hasPermission('edit support tickets')
      )->cachePerPermissions()->addCacheableDependency($entity),

      'delete' => $this->checkDeleteAccess($entity, $account),

      default => AccessResult::neutral(),
    };
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account attempting to create a ticket.
   * @param array $context
   *   Additional context for the create operation.
   * @param string|null $entity_bundle
   *   The entity bundle, if applicable.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResult {
    return AccessResult::allowedIfHasPermission($account, 'create support tickets');
  }

  /**
   * Checks delete access for a support ticket.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $entity
   *   The ticket entity.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  private function checkDeleteAccess(SupportTicketInterface $entity, AccountInterface $account): AccessResult {
    if ($account->hasPermission('delete support tickets')) {
      return AccessResult::allowed()
        ->cachePerPermissions()
        ->addCacheableDependency($entity);
    }

    if ($account->hasPermission('delete own support tickets')
      && (int) $entity->getOwnerId() === (int) $account->id()
      && $entity->getStatus() === SupportTicketInterface::STATUS_OPEN
      && $entity->getAssignedToId() === NULL) {
      return AccessResult::allowed()
        ->cachePerPermissions()
        ->cachePerUser()
        ->addCacheableDependency($entity);
    }

    return AccessResult::forbidden()
      ->cachePerPermissions()
      ->cachePerUser()
      ->addCacheableDependency($entity);
  }

}

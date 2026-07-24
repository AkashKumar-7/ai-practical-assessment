<?php

declare(strict_types=1);

namespace Drupal\support_tickets;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Entity\SupportTicketCommentInterface;

/**
 * Access controller for ticket comments.
 */
final class SupportTicketCommentAccessControlHandler extends EntityAccessControlHandler {

  public function __construct(
    \Drupal\Core\Entity\EntityTypeInterface $entity_type,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($entity_type);
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(\Drupal\Core\Entity\EntityTypeInterface $entity_type, \Symfony\Component\DependencyInjection\ContainerInterface $container): static {
    return new static(
      $entity_type,
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The comment entity being accessed.
   * @param string $operation
   *   The entity operation being performed.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
    assert($entity instanceof SupportTicketCommentInterface);

    if ($account->hasPermission('administer support tickets')) {
      return AccessResult::allowed()->cachePerPermissions();
    }

    if ($operation === 'create' || $operation === 'view') {
      if ($account->hasPermission('add ticket comments')) {
        $ticket = $this->entityTypeManager->getStorage('support_ticket')->load($entity->getTicketId());
        if ($ticket) {
          return $this->entityTypeManager->getAccessControlHandler('support_ticket')
            ->access($ticket, 'view', $account, TRUE);
        }
      }
    }

    return AccessResult::neutral();
  }

  /**
   * {@inheritdoc}
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account attempting to create a comment.
   * @param array $context
   *   Additional context for the create operation.
   * @param string|null $entity_bundle
   *   The entity bundle, if applicable.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResult {
    return AccessResult::allowedIfHasPermission($account, 'add ticket comments');
  }

}

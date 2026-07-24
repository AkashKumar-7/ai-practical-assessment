<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Exception\InvalidStatusTransitionException;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\TicketAccessService;

/**
 * Entity lifecycle hooks for support tickets.
 */
final class SupportTicketHooks {

  public function __construct(
    private readonly SupportTicketStateMachine $stateMachine,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly TicketAccessService $ticketAccess,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * Validates status transitions before save.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity being saved.
   */
  #[Hook('entity_presave')]
  public function entityPresave(EntityInterface $entity): void {
    if (!$entity instanceof SupportTicketInterface) {
      return;
    }

    if ($entity->isForceTransition()) {
      return;
    }

    if ($entity->isNew()) {
      if (!$entity->getStatus()) {
        $entity->setStatus(SupportTicketInterface::STATUS_OPEN);
      }
      return;
    }

    $original = $entity->getOriginal();
    if (!$original instanceof SupportTicketInterface) {
      return;
    }

    $from = $original->getStatus();
    $to = $entity->getStatus();
    if ($from !== $to) {
      if (!$this->stateMachine->canChangeStatus($entity)) {
        throw new InvalidStatusTransitionException($this->stateMachine->getUnassignedStatusWarning());
      }
      if (!$this->stateMachine->isValidTransition($from, $to)) {
        throw new InvalidStatusTransitionException(sprintf(
          'Invalid status transition from "%s" to "%s".',
          $from,
          $to,
        ));
      }
    }

    $assignee_id = $entity->getAssignedToId();
    if ($assignee_id && !$this->ticketAccess->userIdIsSupportAgent($assignee_id)) {
      throw new \InvalidArgumentException('Tickets can only be assigned to Support Agent users.');
    }

    if ($original->getAssignedToId() !== $entity->getAssignedToId()) {
      if (!$this->ticketAccess->canAssignTicket($this->currentUser->getAccount(), $entity)) {
        throw new \InvalidArgumentException('You are not allowed to change ticket assignment.');
      }
    }

    if ($original->getStoryPoints() !== $entity->getStoryPoints()) {
      if (!$this->ticketAccess->canEditStoryPoints($this->currentUser->getAccount(), $entity)) {
        throw new \InvalidArgumentException('You are not allowed to change story points on this ticket.');
      }
    }
  }

  /**
   * Deletes comments when a ticket is deleted.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity being deleted.
   */
  #[Hook('entity_delete')]
  public function entityDelete(EntityInterface $entity): void {
    if (!$entity instanceof SupportTicketInterface) {
      return;
    }

    $storage = $this->entityTypeManager->getStorage('support_ticket_comment');
    $comment_ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('ticket_id', $entity->id())
      ->execute();

    if ($comment_ids) {
      $comments = $storage->loadMultiple($comment_ids);
      $storage->delete($comments);
    }
  }

}

<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Exception\InvalidStatusTransitionException;

/**
 * Enforces support ticket status transition rules.
 */
final class SupportTicketStateMachine {

  public function __construct(
    private readonly WorkflowConfigService $workflowConfig,
  ) {}

  /**
   * Checks whether the ticket has an assignee.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket to check.
   *
   * @return bool
   *   TRUE when the ticket has an assigned user.
   */
  public function isAssigned(SupportTicketInterface $ticket): bool {
    return $ticket->getAssignedToId() !== NULL;
  }

  /**
   * Checks whether the ticket status can be changed.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket to check.
   *
   * @return bool
   *   TRUE when the ticket is assigned and status changes are allowed.
   */
  public function canChangeStatus(SupportTicketInterface $ticket): bool {
    return $this->isAssigned($ticket);
  }

  /**
   * Gets the warning message when status change is blocked.
   *
   * @return string
   *   The unassigned status warning message.
   */
  public function getUnassignedStatusWarning(): string {
    return 'This ticket must be assigned to an agent before its status can be changed.';
  }

  /**
   * Gets allowed transitions from the current status.
   *
   * @param string $currentStatus
   *   The current ticket status machine name.
   *
   * @return list<string>
   *   Allowed target status machine names.
   */
  public function getAllowedTransitions(string $currentStatus): array {
    return $this->workflowConfig->getAllowedTargets($currentStatus);
  }

  /**
   * Checks whether a transition is valid.
   *
   * @param string $from
   *   The current status machine name.
   * @param string $to
   *   The target status machine name.
   *
   * @return bool
   *   TRUE when the transition is allowed.
   */
  public function isValidTransition(string $from, string $to): bool {
    if ($from === $to) {
      return TRUE;
    }
    return in_array($to, $this->getAllowedTransitions($from), TRUE);
  }

  /**
   * Transitions a ticket to a new status.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket being transitioned.
   * @param string $newStatus
   *   The target status machine name.
   *
   * @throws \Drupal\support_tickets\Exception\InvalidStatusTransitionException
   *   When the ticket is unassigned or the transition is invalid.
   */
  public function transitionTicket(SupportTicketInterface $ticket, string $newStatus): void {
    $current = $ticket->getStatus();
    if ($current === $newStatus) {
      return;
    }
    if (!$this->canChangeStatus($ticket)) {
      throw new InvalidStatusTransitionException($this->getUnassignedStatusWarning());
    }
    if (!$this->isValidTransition($current, $newStatus)) {
      throw new InvalidStatusTransitionException(sprintf(
        'Invalid status transition from "%s" to "%s".',
        $current,
        $newStatus,
      ));
    }
    $ticket->setStatus($newStatus);
  }

  /**
   * Gets human-readable status labels.
   *
   * @return array<string, string>
   */
  public function getStatusLabels(): array {
    return [
      SupportTicketInterface::STATUS_OPEN => 'Open',
      SupportTicketInterface::STATUS_IN_PROGRESS => 'In Progress',
      SupportTicketInterface::STATUS_RESOLVED => 'Resolved',
      SupportTicketInterface::STATUS_CLOSED => 'Closed',
      SupportTicketInterface::STATUS_CANCELLED => 'Cancelled',
    ];
  }

  /**
   * Gets a CSS class suffix for a ticket status.
   *
   * @param string $status
   *   The status machine name.
   *
   * @return string
   *   A CSS class suffix for the status.
   */
  public function getStatusCssClass(string $status): string {
    return 'support-ticket-status--' . str_replace('-', '_', $status);
  }

  /**
   * Gets option attributes for a colored status select element.
   *
   * @param array<string, string> $options
   *
   * @return array<string, array<string, mixed>>
   */
  public function getStatusOptionAttributes(array $options): array {
    $attributes = [];
    foreach (array_keys($options) as $status) {
      $attributes[$status] = [
        'class' => [
          'support-ticket-status-option',
          $this->getStatusCssClass($status),
        ],
      ];
    }
    return $attributes;
  }

  /**
   * Gets human-readable priority labels.
   *
   * @return array<string, string>
   */
  public function getPriorityLabels(): array {
    return [
      SupportTicketInterface::PRIORITY_LOW => 'Low',
      SupportTicketInterface::PRIORITY_MEDIUM => 'Medium',
      SupportTicketInterface::PRIORITY_HIGH => 'High',
    ];
  }

}

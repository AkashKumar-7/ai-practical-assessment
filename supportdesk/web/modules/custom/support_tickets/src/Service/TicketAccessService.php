<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\UserInterface;

/**
 * Centralizes ticket field-level access checks.
 */
final class TicketAccessService {

  /** @var string Machine name for the support agent role. */
  public const SUPPORT_AGENT_ROLE = 'support_agent';

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Checks whether the account can assign tickets from the detail view.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the action.
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket being accessed.
   *
   * @return bool
   *   TRUE when the account may assign the ticket.
   */
  public function canAssignTicket(AccountInterface $account, SupportTicketInterface $ticket): bool {
    if (!$ticket->access('view', $account)) {
      return FALSE;
    }

    return $account->hasPermission('administer support tickets')
      || $account->hasPermission('assign support tickets');
  }

  /**
   * Checks whether the account can edit story points from the detail view.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the action.
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $ticket
   *   The ticket being accessed.
   *
   * @return bool
   *   TRUE when the account may edit story points.
   */
  public function canEditStoryPoints(AccountInterface $account, SupportTicketInterface $ticket): bool {
    if (!$ticket->access('view', $account)) {
      return FALSE;
    }

    if ($account->hasPermission('administer support tickets')
      || $account->hasPermission('assign support tickets')) {
      return TRUE;
    }

    return $account->hasPermission('edit assigned support tickets')
      && (int) $ticket->getAssignedToId() === (int) $account->id();
  }

  /**
   * Checks whether a user account has the support agent role.
   *
   * @param \Drupal\user\UserInterface|null $user
   *   The user account to check.
   *
   * @return bool
   *   TRUE when the user has the support agent role.
   */
  public function isSupportAgentUser(?UserInterface $user): bool {
    if (!$user) {
      return FALSE;
    }

    return in_array(self::SUPPORT_AGENT_ROLE, $user->getRoles(), TRUE);
  }

  /**
   * Checks whether a user ID belongs to a support agent.
   *
   * @param int|null $uid
   *   The user ID to check.
   *
   * @return bool
   *   TRUE when the user has the support agent role.
   */
  public function userIdIsSupportAgent(?int $uid): bool {
    if (!$uid) {
      return FALSE;
    }

    $user = $this->entityTypeManager->getStorage('user')->load($uid);
    return $user instanceof UserInterface && $this->isSupportAgentUser($user);
  }

  /**
   * Checks whether the account can bypass workflow rules for status changes.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the action.
   *
   * @return bool
   *   TRUE when workflow validation may be bypassed.
   */
  public function canBypassStatusWorkflow(AccountInterface $account): bool {
    return $account->hasPermission('administer support tickets');
  }

  /**
   * Entity reference selection settings for support agent users.
   *
   * @return array<string, mixed>
   *   Entity reference selection handler settings.
   */
  public function getSupportAgentSelectionSettings(): array {
    return [
      'include_anonymous' => FALSE,
      'filter' => [
        'type' => 'role',
        'role' => [
          self::SUPPORT_AGENT_ROLE => self::SUPPORT_AGENT_ROLE,
        ],
      ],
    ];
  }

}

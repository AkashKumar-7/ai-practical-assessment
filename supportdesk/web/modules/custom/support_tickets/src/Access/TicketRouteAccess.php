<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;

/**
 * Checks ticket entity access for routes.
 */
final class TicketRouteAccess implements AccessInterface {

  /**
   * Checks view access for a ticket route.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket being accessed.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  public function view(SupportTicketInterface $support_ticket, AccountInterface $account): AccessResult {
    return $support_ticket->access('view', $account, TRUE);
  }

  /**
   * Checks update access for a ticket route.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket being accessed.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  public function update(SupportTicketInterface $support_ticket, AccountInterface $account): AccessResult {
    return $support_ticket->access('update', $account, TRUE);
  }

  /**
   * Checks delete access for a ticket route.
   *
   * @param \Drupal\support_tickets\Entity\SupportTicketInterface $support_ticket
   *   The ticket being accessed.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account performing the operation.
   *
   * @return \Drupal\Core\Access\AccessResult
   *   The access result.
   */
  public function delete(SupportTicketInterface $support_ticket, AccountInterface $account): AccessResult {
    return $support_ticket->access('delete', $account, TRUE);
  }

}

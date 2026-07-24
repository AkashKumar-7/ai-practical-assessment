<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Help hook implementations for the Support Tickets module.
 */
final class SupportTicketHelpHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   *
   * @param string $route_name
   *   The route name for the help page being requested.
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   *
   * @return string|null
   *   The help text, or NULL when no help is available.
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    switch ($route_name) {
      case 'help.page.support_tickets':
        $output = '<h2>' . $this->t('About') . '</h2>';
        $output .= '<p>' . $this->t('The Support Tickets module provides ticket creation, assignment, comments, keyword search, status filtering, and an enforced status workflow for internal support requests.') . '</p>';

        $output .= '<h2>' . $this->t('Uses') . '</h2>';
        $output .= '<dl>';
        $output .= '<dt>' . $this->t('Managing tickets') . '</dt>';
        $output .= '<dd>' . $this->t('Authenticated users with the appropriate permissions can <a href=":list">view tickets</a>, <a href=":create">create tickets</a>, update ticket details, add comments, and transition tickets through valid workflow states.', [
          ':list' => Url::fromRoute('support_tickets.ticket_list')->toString(),
          ':create' => Url::fromRoute('support_tickets.ticket_create')->toString(),
        ]) . '</dd>';

        $output .= '<dt>' . $this->t('Status workflow') . '</dt>';
        $output .= '<dd>' . $this->t('Ticket status changes are restricted to valid transitions: Open → In Progress → Resolved → Closed, with cancellation allowed from Open or In Progress. Invalid transitions are rejected by the backend.') . '</dd>';

        $output .= '<dt>' . $this->t('Roles') . '</dt>';
        $output .= '<dd>' . $this->t('Three roles are provided: Support Customer (create and view own tickets), Support Agent (view all tickets, work assigned tickets, transition status), and Support Administrator (full access including workflow configuration and force status override).') . '</dd>';

        $output .= '<dt>' . $this->t('Configuration') . '</dt>';
        $output .= '<dd>' . $this->t('Administrators can configure the <a href=":config">workflow transitions</a> and date display format on the module settings page.', [
          ':config' => Url::fromRoute('support_tickets.workflow_config')->toString(),
        ]) . '</dd>';
        $output .= '</dl>';

        $output .= '<h2>' . $this->t('Additional views') . '</h2>';
        $output .= '<ul>';
        $output .= '<li><a href=":board">' . $this->t('Agent Kanban board') . '</a></li>';
        $output .= '<li><a href=":requests">' . $this->t('Customer request board') . '</a></li>';
        $output .= '<li><a href=":dashboard">' . $this->t('Admin dashboard') . '</a></li>';
        $output .= '</ul>';

        return $output;

      case 'support_tickets.workflow_config':
        return '<p>' . $this->t('Configure allowed status transitions and the date format used on ticket detail pages. Transition rules are stored as YAML mapping from-status keys to lists of allowed to-status values.') . '</p>';
    }

    return NULL;
  }

}

<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;

/**
 * Page attachment hooks.
 */
final class SupportTicketPageHooks {

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly AccountProxyInterface $currentUser,
    private readonly SupportProjectFlowService $projectFlow,
  ) {}

  /**
   * Attaches support tickets CSS on ticket routes.
   *
   * @param array $attachments
   *   The page attachments render array.
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    $route = $this->routeMatch->getRouteName();
    if ($route && (str_starts_with((string) $route, 'support_tickets.')
      || ($route === 'entity.user.canonical' && $this->projectFlow->isSupportPortalUser($this->currentUser)))) {
      $attachments['#attached']['library'][] = 'support_tickets/support_tickets';
    }
  }

  /**
   * Moves status messages from the page header into the ticket detail content.
   *
   * @param array $variables
   *   The page preprocess variables.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $route = $this->routeMatch->getRouteName();

    if ($route === 'support_tickets.ticket_view' && !empty($variables['page']['highlighted'])) {
      $variables['page']['highlighted'] = [];
    }

    if ($route === 'entity.user.canonical' && $this->projectFlow->isSupportPortalUser($this->currentUser)) {
      $variables['title'] = '';
    }

    if (in_array($route, ['support_tickets.ticket_list', 'support_tickets.admin_dashboard', 'support_tickets.board', 'support_tickets.my_requests', 'support_tickets.user_list', 'support_tickets.workflow_config'], TRUE)
      && $this->projectFlow->isSupportPortalUser($this->currentUser)) {
      $variables['title'] = '';
    }
  }

}

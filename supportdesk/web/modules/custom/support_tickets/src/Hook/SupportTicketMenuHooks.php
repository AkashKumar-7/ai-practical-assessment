<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;

/**
 * Menu discovery hooks for the support portal navigation.
 */
final class SupportTicketMenuHooks {

  /**
   * Menu items visible for each support role.
   *
   * @var array<string, list<string>>
   */
  private const ROLE_MENU_IDS = [
    SupportProjectFlowService::ROLE_ADMIN => [
      'support_tickets.admin_dashboard_menu',
      'support_tickets.ticket_list_menu',
      'support_tickets.admin_users_menu',
      'support_tickets.workflow_menu',
    ],
    SupportProjectFlowService::ROLE_AGENT => [
      'support_tickets.agent_board_menu',
      'support_tickets.ticket_list_menu',
    ],
    SupportProjectFlowService::ROLE_CUSTOMER => [
      'support_tickets.customer_my_requests_menu',
    ],
  ];

  public function __construct(
    private readonly AccountProxyInterface $currentUser,
    private readonly SupportProjectFlowService $projectFlow,
  ) {}

  /**
   * Removes the default Home link from the main navigation.
   *
   * @param array $links
   *   The discovered menu link definitions.
   */
  #[Hook('menu_links_discovered_alter')]
  public function menuLinksDiscoveredAlter(array &$links): void {
    unset($links['standard.front_page']);
  }

  /**
   * Limits main navigation items to the current support role.
   *
   * @param array $variables
   *   The menu preprocess variables.
   */
  #[Hook('preprocess_menu')]
  public function preprocessMenu(array &$variables): void {
    if (($variables['menu_name'] ?? '') !== 'main' || $this->currentUser->isAnonymous()) {
      return;
    }

    if (!$this->projectFlow->isSupportPortalUser($this->currentUser)) {
      return;
    }

    $role = $this->projectFlow->getPrimarySupportRole($this->currentUser);
    if ($role === NULL) {
      return;
    }

    $allowed_ids = self::ROLE_MENU_IDS[$role] ?? [];
    $variables['items'] = array_filter(
      $variables['items'],
      static fn (array $item): bool => in_array($item['original_link']->getPluginId(), $allowed_ids, TRUE),
      ARRAY_FILTER_USE_BOTH,
    );
  }

}

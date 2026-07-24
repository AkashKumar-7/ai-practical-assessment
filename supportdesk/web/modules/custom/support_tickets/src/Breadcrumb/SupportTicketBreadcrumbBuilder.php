<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Breadcrumb;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;
use Drupal\user\UserInterface;

/**
 * Builds project breadcrumbs without the default Drupal Home link.
 */
final class SupportTicketBreadcrumbBuilder implements BreadcrumbBuilderInterface {

  use StringTranslationTrait;

  /**
   * Routes that render a single top-level breadcrumb item.
   *
   * @var array<string, array{title: string, route: string}>
   */
  private const TOP_LEVEL_ROUTES = [
    'support_tickets.admin_dashboard' => [
      'title' => 'Dashboard',
      'route' => 'support_tickets.admin_dashboard',
    ],
    'support_tickets.ticket_list' => [
      'title' => 'Support Tickets',
      'route' => 'support_tickets.ticket_list',
    ],
    'support_tickets.board' => [
      'title' => 'My Board',
      'route' => 'support_tickets.board',
    ],
    'support_tickets.my_requests' => [
      'title' => 'My Requests',
      'route' => 'support_tickets.my_requests',
    ],
    'support_tickets.user_list' => [
      'title' => 'All Users',
      'route' => 'support_tickets.user_list',
    ],
    'support_tickets.workflow_config' => [
      'title' => 'Workflow',
      'route' => 'support_tickets.workflow_config',
    ],
  ];

  public function __construct(
    private readonly SupportProjectFlowService $projectFlow,
    private readonly AccountProxyInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL): bool {
    $route_name = $route_match->getRouteName();
    if (!$route_name || !$this->isProjectRoute($route_name)) {
      return FALSE;
    }

    $cacheable_metadata?->addCacheContexts(['route', 'user.roles']);
    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match): Breadcrumb {
    $breadcrumb = new Breadcrumb();
    $breadcrumb->addCacheContexts(['route', 'user.roles']);

    $route_name = (string) $route_match->getRouteName();
    $links = [];

    if (isset(self::TOP_LEVEL_ROUTES[$route_name])) {
      $definition = self::TOP_LEVEL_ROUTES[$route_name];
      $links[] = Link::createFromRoute($this->t($definition['title']), $definition['route']);
      return $breadcrumb->setLinks($links);
    }

    if (in_array($route_name, ['entity.user.canonical', 'entity.user.edit_form'], TRUE)) {
      $user = $route_match->getParameter('user');
      if ($user instanceof UserInterface) {
        $is_own_account = (int) $user->id() === (int) $this->currentUser->id();
        $is_admin = $this->projectFlow->getPrimarySupportRole($this->currentUser) === SupportProjectFlowService::ROLE_ADMIN;

        if (!$is_own_account && $is_admin) {
          $links[] = Link::createFromRoute($this->t('All Users'), 'support_tickets.user_list');
          $links[] = Link::fromTextAndUrl($user->getDisplayName(), $user->toUrl());

          if ($route_name === 'entity.user.edit_form') {
            $links[] = Link::fromTextAndUrl($this->t('Edit'), $user->toUrl('edit-form'));
          }
        }
        else {
          $links[] = Link::createFromRoute($this->t('My account'), 'user.page');

          if ($route_name === 'entity.user.edit_form') {
            $links[] = Link::fromTextAndUrl($this->t('Edit'), $user->toUrl('edit-form'));
          }
          else {
            $links[] = Link::fromTextAndUrl($user->getDisplayName(), $user->toUrl());
          }
        }

        $breadcrumb->addCacheableDependency($user);
      }
      return $breadcrumb->setLinks($links);
    }

    $ticket = $this->getTicketFromRouteMatch($route_match);
    if ($ticket instanceof SupportTicketInterface) {
      $breadcrumb->addCacheableDependency($ticket);
      $links[] = $this->buildTicketCollectionLink();

      $ticket_link = Link::createFromRoute(
        $this->formatTicketLabel($ticket),
        'support_tickets.ticket_view',
        ['support_ticket' => $ticket->id()],
      );
      $links[] = $ticket_link;

      $suffix = match ($route_name) {
        'support_tickets.ticket_edit' => $this->t('Edit'),
        'support_tickets.ticket_delete' => $this->t('Delete'),
        default => NULL,
      };

      if ($suffix) {
        $links[] = Link::createFromRoute($suffix, $route_name, [
          'support_ticket' => $ticket->id(),
        ]);
      }

      return $breadcrumb->setLinks($links);
    }

    if ($route_name === 'support_tickets.ticket_create') {
      $links[] = $this->buildTicketCollectionLink();
      $links[] = Link::createFromRoute($this->t('Create ticket'), 'support_tickets.ticket_create');
      return $breadcrumb->setLinks($links);
    }

    return $breadcrumb;
  }

  /**
   * Checks whether the route belongs to the support portal.
   */
  private function isProjectRoute(string $route_name): bool {
    if (str_starts_with($route_name, 'support_tickets.')) {
      return TRUE;
    }

    if ($route_name === 'support_tickets.user_list') {
      return TRUE;
    }

    if (in_array($route_name, ['entity.user.canonical', 'entity.user.edit_form'], TRUE)) {
      return $this->projectFlow->isSupportPortalUser($this->currentUser);
    }

    return FALSE;
  }

  /**
   * Resolves the ticket entity from the current route match.
   */
  private function getTicketFromRouteMatch(RouteMatchInterface $route_match): ?SupportTicketInterface {
    $ticket = $route_match->getParameter('support_ticket');
    return $ticket instanceof SupportTicketInterface ? $ticket : NULL;
  }

  /**
   * Builds the role-appropriate ticket listing breadcrumb link.
   */
  private function buildTicketCollectionLink(): Link {
    if ($this->projectFlow->getPrimarySupportRole($this->currentUser) === SupportProjectFlowService::ROLE_CUSTOMER) {
      return Link::createFromRoute($this->t('My Requests'), 'support_tickets.my_requests');
    }

    return Link::createFromRoute($this->t('Support Tickets'), 'support_tickets.ticket_list');
  }

  /**
   * Formats a ticket label for breadcrumb display.
   */
  private function formatTicketLabel(SupportTicketInterface $ticket): string {
    return (string) $this->t('Ticket #@id: @title', [
      '@id' => $ticket->id(),
      '@title' => $ticket->getTitle(),
    ]);
  }

}

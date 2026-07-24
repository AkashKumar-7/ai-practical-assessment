<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Url;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Centralizes support portal route allowlists and login destinations.
 */
final class SupportProjectFlowService {

  /** @var string Machine name for the support customer role. */
  public const ROLE_CUSTOMER = 'support_customer';

  /** @var string Machine name for the support agent role. */
  public const ROLE_AGENT = 'support_agent';

  /** @var string Machine name for the support administrator role. */
  public const ROLE_ADMIN = 'support_admin';

  /**
   * Support roles managed by the portal access policy.
   *
   * @var list<string>
   */
  public const SUPPORT_ROLES = [
    self::ROLE_CUSTOMER,
    self::ROLE_AGENT,
    self::ROLE_ADMIN,
  ];

  /**
   * Routes always available to anonymous visitors.
   *
   * @var list<string>
   */
  private const ANONYMOUS_ROUTES = [
    'user.login',
    'user.pass',
    'user.reset',
    'user.reset.login',
  ];

  /**
   * Routes always available to authenticated support portal users.
   *
   * @var list<string>
   */
  private const SHARED_AUTHENTICATED_ROUTES = [
    'user.page',
    'user.edit',
    'user.logout',
    'user.logout.confirm',
    'entity.user.canonical',
    'entity.user.edit_form',
    'system.csrftoken',
    'system.401',
    'system.403',
    'system.404',
    'system.timezone',
    'filter.tips',
    'filter.tips_all',
    'filter.format_settings',
    'entity.filter_format.canonical',
    'big_pipe.nojs',
    'views.ajax',
    'system.entity_autocomplete',
    'file.ajax_upload',
    'editor.link_dialog',
    'editor.image_dialog',
    'ckeditor5.media_entity_metadata',
    'ckeditor5.upload_image',
    'image.style_public',
  ];

  /**
   * Route prefixes available to authenticated support portal users.
   *
   * @var list<string>
   */
  private const SHARED_AUTHENTICATED_PREFIXES = [
    'entity.support_ticket.',
    'entity.support_ticket_comment.',
    'system.ajax',
    'editor.',
    'filter.',
    'ckeditor5.',
    'file.',
    'image.',
  ];

  /**
   * Routes available per support role.
   *
   * @var array<string, list<string>>
   */
  private const ROLE_ROUTES = [
    self::ROLE_CUSTOMER => [
      'support_tickets.my_requests',
      'support_tickets.ticket_create',
      'support_tickets.ticket_view',
      'support_tickets.ticket_comments_load_more',
      'support_tickets.ticket_delete',
    ],
    self::ROLE_AGENT => [
      'support_tickets.board',
      'support_tickets.ticket_list',
      'support_tickets.ticket_view',
      'support_tickets.ticket_comments_load_more',
      'support_tickets.ticket_edit',
    ],
    self::ROLE_ADMIN => [
      'support_tickets.admin_dashboard',
      'support_tickets.ticket_list',
      'support_tickets.ticket_create',
      'support_tickets.ticket_view',
      'support_tickets.ticket_comments_load_more',
      'support_tickets.ticket_edit',
      'support_tickets.ticket_delete',
      'support_tickets.board',
      'support_tickets.workflow_config',
      'support_tickets.user_list',
      'entity.user.cancel_form',
    ],
  ];

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Checks whether the account is managed by the support portal policy.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account to check.
   *
   * @return bool
   *   TRUE when the account has a support portal role.
   */
  public function isSupportPortalUser(AccountInterface $account): bool {
    if ($account->isAnonymous()) {
      return FALSE;
    }

    return (bool) array_intersect(self::SUPPORT_ROLES, $account->getRoles());
  }

  /**
   * Gets the primary support role for redirects and menus.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account whose support role is resolved.
   *
   * @return string|null
   *   The highest-priority support role, or NULL when none apply.
   */
  public function getPrimarySupportRole(AccountInterface $account): ?string {
    foreach ([self::ROLE_ADMIN, self::ROLE_AGENT, self::ROLE_CUSTOMER] as $role) {
      if (in_array($role, $account->getRoles(), TRUE)) {
        return $role;
      }
    }

    return NULL;
  }

  /**
   * Gets the post-login destination for a support portal user.
   *
   * @param \Drupal\user\UserInterface $account
   *   The authenticated support portal user.
   *
   * @return \Drupal\Core\Url|null
   *   The role-specific home URL, or NULL for non-support users.
   */
  public function getLoginRedirectUrl(UserInterface $account): ?Url {
    return match ($this->getPrimarySupportRole($account)) {
      self::ROLE_ADMIN => Url::fromRoute('support_tickets.admin_dashboard'),
      self::ROLE_AGENT => Url::fromRoute('support_tickets.board'),
      self::ROLE_CUSTOMER => Url::fromRoute('support_tickets.my_requests'),
      default => NULL,
    };
  }

  /**
   * Gets the home URL for a support portal user.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account whose home URL is resolved.
   *
   * @return \Drupal\Core\Url
   *   The role-specific home URL, or the login URL for anonymous users.
   */
  public function getHomeUrl(AccountInterface $account): Url {
    if ($account->isAnonymous()) {
      return Url::fromRoute('user.login');
    }

    $user = $this->entityTypeManager->getStorage('user')->load($account->id());
    if ($user instanceof UserInterface) {
      return $this->getLoginRedirectUrl($user) ?? Url::fromRoute('user.login');
    }

    return Url::fromRoute('user.login');
  }

  /**
   * Determines whether an anonymous request may access the current route.
   *
   * @param string|null $route_name
   *   The matched route name, if available.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return bool
   *   TRUE when anonymous users may access the route.
   */
  public function isAnonymousRouteAllowed(?string $route_name, Request $request): bool {
    if ($route_name === NULL) {
      return FALSE;
    }

    if (in_array($route_name, self::ANONYMOUS_ROUTES, TRUE)) {
      return TRUE;
    }

    if ($this->routeMatchesPrefixes($route_name, ['system.', 'image.', 'file.', 'ckeditor5.', 'big_pipe.'])) {
      return TRUE;
    }

    return $route_name === '<front>' || $this->isStaticAssetRequest($request);
  }

  /**
   * Determines whether a logged-in support user may access the current route.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The authenticated account.
   * @param string|null $route_name
   *   The matched route name, if available.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return bool
   *   TRUE when the support portal user may access the route.
   */
  public function isAuthenticatedRouteAllowed(AccountInterface $account, ?string $route_name, Request $request): bool {
    if ($route_name === NULL) {
      return FALSE;
    }

    if ($this->isStaticAssetRequest($request)) {
      return TRUE;
    }

    if (in_array($route_name, self::SHARED_AUTHENTICATED_ROUTES, TRUE)) {
      return TRUE;
    }

    if ($this->routeMatchesPrefixes($route_name, self::SHARED_AUTHENTICATED_PREFIXES)) {
      return TRUE;
    }

    $role = $this->getPrimarySupportRole($account);
    if ($role === NULL) {
      return FALSE;
    }

    foreach (self::ROLE_ROUTES[$role] as $allowed_route) {
      if (str_ends_with($allowed_route, '.')) {
        if (str_starts_with($route_name, $allowed_route)) {
          return TRUE;
        }
        continue;
      }

      if ($route_name === $allowed_route) {
        return TRUE;
      }
    }

    return FALSE;
  }

  /**
   * Checks whether the request should redirect to login.
   *
   * @param string|null $route_name
   *   The matched route name, if available.
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   *
   * @return bool
   *   TRUE when anonymous users should be redirected to login.
   */
  public function shouldRedirectAnonymousToLogin(?string $route_name, Request $request): bool {
    if ($route_name === 'user.login') {
      return FALSE;
    }

    if ($route_name === '<front>') {
      return TRUE;
    }

    return !$this->isAnonymousRouteAllowed($route_name, $request);
  }

  /**
   * Checks whether a logged-in support user should be sent to their home route.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The authenticated support portal user.
   * @param string|null $route_name
   *   The matched route name, if available.
   *
   * @return bool
   *   TRUE when the user should be redirected to their home route.
   */
  public function shouldRedirectAuthenticatedToHome(AccountInterface $account, ?string $route_name): bool {
    return in_array($route_name, ['user.login', '<front>'], TRUE);
  }

  /**
   * @param list<string> $prefixes
   */
  private function routeMatchesPrefixes(string $route_name, array $prefixes): bool {
    foreach ($prefixes as $prefix) {
      if (str_starts_with($route_name, $prefix)) {
        return TRUE;
      }
    }

    return FALSE;
  }

  private function isStaticAssetRequest(Request $request): bool {
    $path = $request->getPathInfo();
    return (bool) preg_match('#^/(core|modules|profiles|sites|libraries)/#', $path);
  }

}

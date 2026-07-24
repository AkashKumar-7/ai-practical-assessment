<?php

declare(strict_types=1);

namespace Drupal\support_tickets\EventSubscriber;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Restricts anonymous and support portal users to approved routes.
 */
final class SupportRouteAccessSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly AccountProxyInterface $currentUser,
    private readonly RouteMatchInterface $routeMatch,
    private readonly SupportProjectFlowService $projectFlow,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      KernelEvents::REQUEST => ['onKernelRequest', 30],
    ];
  }

  /**
   * Enforces support portal route access rules.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The kernel request event.
   *
   * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
   *   When a support portal user accesses a disallowed route.
   */
  public function onKernelRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }

    $request = $event->getRequest();
    $route_name = $this->routeMatch->getRouteName();

    if ($this->currentUser->isAnonymous()) {
      if ($this->projectFlow->shouldRedirectAnonymousToLogin($route_name, $request)) {
        $event->setResponse(new RedirectResponse('/user/login'));
      }
      return;
    }

    if (!$this->projectFlow->isSupportPortalUser($this->currentUser)) {
      return;
    }

    if ($this->projectFlow->shouldRedirectAuthenticatedToHome($this->currentUser, $route_name)) {
      $event->setResponse(new RedirectResponse($this->projectFlow->getHomeUrl($this->currentUser)->toString()));
      return;
    }

    if ($this->projectFlow->isAuthenticatedRouteAllowed($this->currentUser, $route_name, $request)) {
      return;
    }

    throw new AccessDeniedHttpException();
  }

}

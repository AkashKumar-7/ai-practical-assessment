<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Hook;

use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\support_tickets\Service\SupportProjectFlowService;
use Drupal\support_tickets\Service\SupportUserProfileBuilder;
use Drupal\user\UserInterface;

/**
 * User profile display hooks.
 */
final class SupportTicketUserHooks {

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly AccountProxyInterface $currentUser,
    private readonly SupportProjectFlowService $projectFlow,
    private readonly SupportUserProfileBuilder $profileBuilder,
  ) {}

  /**
   * Replaces the default user profile with the support portal layout.
   *
   * @param array $build
   *   The entity view render array.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity being viewed.
   * @param \Drupal\Core\Entity\Display\EntityViewDisplayInterface $display
   *   The entity view display.
   */
  #[Hook('entity_view_alter')]
  public function entityViewAlter(array &$build, EntityInterface $entity, EntityViewDisplayInterface $display): void {
    if (!$entity instanceof UserInterface) {
      return;
    }

    if ($this->routeMatch->getRouteName() !== 'entity.user.canonical') {
      return;
    }

    if (!$this->projectFlow->isSupportPortalUser($this->currentUser)) {
      return;
    }

    $view_mode = $build['#view_mode'] ?? 'full';
    $build = $this->profileBuilder->build($entity, $this->currentUser);
    $build['#entity_type'] = $entity->getEntityTypeId();
    $build['#user'] = $entity;
    $build['#view_mode'] = $view_mode;
    $build['#title'] = '';
  }

}

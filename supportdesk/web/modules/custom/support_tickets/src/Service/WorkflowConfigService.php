<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Provides configurable workflow transition rules.
 */
class WorkflowConfigService {

  /**
   * Default transitions when config is unavailable.
   */
  private const DEFAULT_TRANSITIONS = [
    'open' => ['in_progress', 'cancelled'],
    'in_progress' => ['resolved', 'cancelled'],
    'resolved' => ['closed'],
    'closed' => [],
    'cancelled' => [],
  ];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Gets all configured transitions.
   *
   * @return array<string, list<string>>
   *   Map of from-status to allowed to-statuses.
   */
  public function getTransitions(): array {
    $config = $this->configFactory->get('support_tickets.workflow');
    $transitions = $config->get('transitions') ?? [];
    if (empty($transitions)) {
      return self::DEFAULT_TRANSITIONS;
    }
    $normalized = [];
    foreach ($transitions as $from => $targets) {
      $normalized[$from] = is_array($targets) ? array_values($targets) : [];
    }
    return $normalized;
  }

  /**
   * Gets allowed target statuses for a given current status.
   *
   * @param string $currentStatus
   *   The current status machine name.
   *
   * @return list<string>
   *   Allowed target status machine names.
   */
  public function getAllowedTargets(string $currentStatus): array {
    $transitions = $this->getTransitions();
    return $transitions[$currentStatus] ?? [];
  }

}

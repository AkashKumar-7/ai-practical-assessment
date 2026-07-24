<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\user\UserInterface;

/**
 * Loads and counts support portal users for the admin listing page.
 */
final class SupportUserManager {

  /** @var int Number of users shown per page on the All Users listing. */
  public const PER_PAGE = 50;

  /**
   * Support roles shown on the All Users page.
   *
   * @var list<string>
   */
  public const SUPPORT_ROLES = [
    'support_customer',
    'support_agent',
    'support_admin',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $database,
  ) {}

  /**
   * Counts users matching the given filters.
   *
   * @param array<string, string> $filters
   *   Filter values from the user listing query string.
   *
   * @return int
   *   The number of matching support portal users.
   */
  public function countUsers(array $filters): int {
    $query = $this->buildQuery($filters);
    $query->accessCheck(TRUE);
    return (int) $query->count()->execute();
  }

  /**
   * Loads users matching the given filters.
   *
   * @param array<string, string> $filters
   * @param int|null $page
   *   Zero-based page number.
   *
   * @return list<\Drupal\user\UserInterface>
   */
  public function loadUsers(array $filters, ?int $page = NULL): array {
    $query = $this->buildQuery($filters);
    $query->accessCheck(TRUE);
    $query->sort($this->resolveSortField($filters), $this->resolveSortDirection($filters));

    if ($page !== NULL) {
      $query->range($page * self::PER_PAGE, self::PER_PAGE);
    }

    $uids = $query->execute();
    if (!$uids) {
      return [];
    }

    $users = $this->entityTypeManager->getStorage('user')->loadMultiple($uids);
    $ordered = [];
    foreach ($uids as $uid) {
      if (isset($users[$uid]) && $users[$uid] instanceof UserInterface) {
        $ordered[] = $users[$uid];
      }
    }

    return $ordered;
  }

  /**
   * Builds the entity query for support portal users.
   *
   * @param array<string, string> $filters
   */
  private function buildQuery(array $filters): \Drupal\Core\Entity\Query\QueryInterface {
    $query = $this->entityTypeManager->getStorage('user')->getQuery();
    $query->condition('uid', 0, '<>');
    $query->condition('default_langcode', 1);

    $role_group = $query->orConditionGroup();
    foreach (self::SUPPORT_ROLES as $role_id) {
      $role_group->condition('roles', $role_id);
    }
    $query->condition($role_group);

    $keyword = trim((string) ($filters['user'] ?? ''));
    if ($keyword !== '') {
      $like = '%' . $this->database->escapeLike($keyword) . '%';
      $keyword_group = $query->orConditionGroup()
        ->condition('name', $like, 'LIKE')
        ->condition('mail', $like, 'LIKE');
      $query->condition($keyword_group);
    }

    $status = (string) ($filters['status'] ?? '');
    if ($status === '1' || $status === '0') {
      $query->condition('status', (int) $status);
    }

    $role = (string) ($filters['role'] ?? '');
    if ($role !== '' && in_array($role, self::SUPPORT_ROLES, TRUE)) {
      $query->condition('roles', $role);
    }

    return $query;
  }

  /**
   * Resolves the sort field from filter query parameters.
   */
  private function resolveSortField(array $filters): string {
    return match ((string) ($filters['sort'] ?? '')) {
      'name', 'status', 'created', 'access' => (string) $filters['sort'],
      default => 'created',
    };
  }

  /**
   * Resolves the sort direction from filter query parameters.
   */
  private function resolveSortDirection(array $filters): string {
    $order = strtolower((string) ($filters['order'] ?? ''));
    return $order === 'asc' ? 'ASC' : 'DESC';
  }

}

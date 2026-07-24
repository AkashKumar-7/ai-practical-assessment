<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\support_tickets\Entity\SupportTicketInterface;

/**
 * Provides ticket query and listing operations.
 */
final class TicketManager {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly SupportTicketDateFormatter $dateFormatter,
  ) {}

  /**
   * Counts tickets matching filters.
   *
   * @param array<string, mixed> $filters
   *   Optional filters: keyword, status, priority, assigned_to, uid, from, to.
   *
   * @return int
   *   The number of matching tickets.
   */
  public function countTickets(array $filters = []): int {
    $query = $this->buildTicketQuery($filters);
    return (int) $query->count()->execute();
  }

  /**
   * Loads tickets matching filters.
   *
   * @param array<string, mixed> $filters
   *   Optional filters: keyword, status, priority, assigned_to, uid, from, to.
   * @param \Drupal\Core\Session\AccountInterface|null $account
   *   Account for access filtering.
   * @param int|null $page
   *   Zero-based page number. When omitted with $limit, all matches are loaded.
   * @param int|null $limit
   *   Maximum number of tickets to return.
   *
   * @return \Drupal\support_tickets\Entity\SupportTicketInterface[]
   */
  public function loadTickets(array $filters = [], ?AccountInterface $account = NULL, ?int $page = NULL, ?int $limit = NULL): array {
    $query = $this->buildTicketQuery($filters);
    $query->sort('changed', 'DESC');

    if ($page !== NULL && $limit !== NULL) {
      $query->range($page * $limit, $limit);
    }

    $ids = $query->execute();
    if (empty($ids)) {
      return [];
    }

    /** @var \Drupal\support_tickets\Entity\SupportTicketInterface[] $tickets */
    $tickets = $this->entityTypeManager->getStorage('support_ticket')->loadMultiple($ids);
    return $tickets;
  }

  /**
   * Builds a filtered ticket entity query.
   *
   * @param array<string, mixed> $filters
   *   Optional filters: keyword, status, priority, assigned_to, uid, from, to.
   */
  private function buildTicketQuery(array $filters): QueryInterface {
    $query = $this->entityTypeManager->getStorage('support_ticket')->getQuery();
    $query->accessCheck(TRUE);
    $this->applyTicketFilters($query, $filters);

    return $query;
  }

  /**
   * Applies list filters to a ticket entity query.
   *
   * @param array<string, mixed> $filters
   *   Optional filters: keyword, status, priority, assigned_to, uid, from, to.
   */
  private function applyTicketFilters(QueryInterface $query, array $filters): void {
    if (!empty($filters['status'])) {
      $query->condition('status', $filters['status']);
    }

    if (!empty($filters['priority'])) {
      $query->condition('priority', $filters['priority']);
    }

    if (!empty($filters['assigned_to'])) {
      if ($filters['assigned_to'] === 'unassigned') {
        $query->notExists('assigned_to.target_id');
      }
      else {
        $query->condition('assigned_to.target_id', (int) $filters['assigned_to']);
      }
    }

    if (!empty($filters['uid'])) {
      $query->condition('uid', (int) $filters['uid']);
    }

    if (!empty($filters['keyword'])) {
      $keyword = $filters['keyword'];
      $or = $query->orConditionGroup()
        ->condition('title', '%' . $keyword . '%', 'LIKE')
        ->condition('description', '%' . $keyword . '%', 'LIKE');
      $query->condition($or);
    }

    if (!empty($filters['from'])) {
      $from = $this->dateFormatter->dateFilterStartTimestamp((string) $filters['from']);
      if ($from !== NULL) {
        $query->condition('changed', $from, '>=');
      }
    }

    if (!empty($filters['to'])) {
      $to = $this->dateFormatter->dateFilterEndTimestamp((string) $filters['to']);
      if ($to !== NULL) {
        $query->condition('changed', $to, '<=');
      }
    }
  }

  /**
   * Counts comments for a ticket.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   *
   * @return int
   *   The number of comments attached to the ticket.
   */
  public function countComments(int $ticket_id): int {
    return (int) $this->entityTypeManager->getStorage('support_ticket_comment')->getQuery()
      ->accessCheck(TRUE)
      ->condition('ticket_id', $ticket_id)
      ->count()
      ->execute();
  }

  /**
   * Loads comments for a ticket.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   * @param 'ASC'|'DESC' $sort_direction
   *   Sort direction for the created timestamp.
   * @param int|null $offset
   *   Zero-based offset. When omitted with $limit, all matches are loaded.
   * @param int|null $limit
   *   Maximum number of comments to return.
   *
   * @return \Drupal\support_tickets\Entity\SupportTicketCommentInterface[]
   *   Loaded comment entities, keyed by comment ID.
   */
  public function loadComments(int $ticket_id, string $sort_direction = 'ASC', ?int $offset = NULL, ?int $limit = NULL): array {
    $sort_direction = strtoupper($sort_direction) === 'DESC' ? 'DESC' : 'ASC';

    $query = $this->entityTypeManager->getStorage('support_ticket_comment')->getQuery()
      ->accessCheck(TRUE)
      ->condition('ticket_id', $ticket_id)
      ->sort('created', $sort_direction);

    if ($offset !== NULL && $limit !== NULL) {
      $query->range($offset, $limit);
    }

    $ids = $query->execute();

    if (empty($ids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('support_ticket_comment')->loadMultiple($ids);
  }

  /**
   * Gets dashboard KPI counts.
   *
   * @return array<string, int|float>
   */
  public function getDashboardStats(): array {
    $storage = $this->entityTypeManager->getStorage('support_ticket');

    $open_count = (int) $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', SupportTicketInterface::STATUS_OPEN)
      ->count()
      ->execute();

    $unassigned = (int) $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', SupportTicketInterface::STATUS_OPEN)
      ->notExists('assigned_to.target_id')
      ->count()
      ->execute();

    $in_progress = (int) $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', SupportTicketInterface::STATUS_IN_PROGRESS)
      ->count()
      ->execute();

    $resolved_ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', SupportTicketInterface::STATUS_RESOLVED)
      ->execute();

    return [
      'total_open' => $open_count,
      'unassigned_backlog' => $unassigned,
      'in_progress' => $in_progress,
      'resolved_pending_close' => count($resolved_ids),
    ];
  }

  /**
   * Gets tickets stale in in_progress for more than N days.
   *
   * @return \Drupal\support_tickets\Entity\SupportTicketInterface[]
   */
  public function getStaleTickets(int $days = 5): array {
    $threshold = $this->dateFormatter->getDaysAgoTimestamp($days);
    $ids = $this->entityTypeManager->getStorage('support_ticket')->getQuery()
      ->accessCheck(FALSE)
      ->condition('status', SupportTicketInterface::STATUS_IN_PROGRESS)
      ->condition('changed', $threshold, '<')
      ->sort('changed', 'ASC')
      ->execute();

    if (empty($ids)) {
      return [];
    }

    return $this->entityTypeManager->getStorage('support_ticket')->loadMultiple($ids);
  }

}

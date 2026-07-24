<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Interface for Support Ticket entities.
 */
interface SupportTicketInterface extends ContentEntityInterface, EntityOwnerInterface {

  /** @var string Machine name for the open status. */
  public const STATUS_OPEN = 'open';

  /** @var string Machine name for the in progress status. */
  public const STATUS_IN_PROGRESS = 'in_progress';

  /** @var string Machine name for the resolved status. */
  public const STATUS_RESOLVED = 'resolved';

  /** @var string Machine name for the closed status. */
  public const STATUS_CLOSED = 'closed';

  /** @var string Machine name for the cancelled status. */
  public const STATUS_CANCELLED = 'cancelled';

  /** @var string Machine name for the low priority. */
  public const PRIORITY_LOW = 'low';

  /** @var string Machine name for the medium priority. */
  public const PRIORITY_MEDIUM = 'medium';

  /** @var string Machine name for the high priority. */
  public const PRIORITY_HIGH = 'high';

  /**
   * Gets the ticket title.
   *
   * @return string
   *   The ticket title.
   */
  public function getTitle(): string;

  /**
   * Sets the ticket title.
   *
   * @param string $title
   *   The ticket title.
   *
   * @return $this
   */
  public function setTitle(string $title): static;

  /**
   * Gets the ticket description.
   *
   * @return string
   *   The ticket description.
   */
  public function getDescription(): string;

  /**
   * Sets the ticket description.
   *
   * @param string $description
   *   The ticket description.
   *
   * @return $this
   */
  public function setDescription(string $description): static;

  /**
   * Gets the ticket priority.
   *
   * @return string
   *   A priority machine name.
   */
  public function getPriority(): string;

  /**
   * Sets the ticket priority.
   *
   * @param string $priority
   *   A priority machine name.
   *
   * @return $this
   */
  public function setPriority(string $priority): static;

  /**
   * Gets the ticket status.
   *
   * @return string
   *   A status machine name.
   */
  public function getStatus(): string;

  /**
   * Sets the ticket status.
   *
   * @param string $status
   *   A status machine name.
   *
   * @return $this
   */
  public function setStatus(string $status): static;

  /**
   * Gets the assigned user ID.
   *
   * @return int|null
   *   The assigned user ID, or NULL when unassigned.
   */
  public function getAssignedToId(): ?int;

  /**
   * Sets the assigned user ID.
   *
   * @param int|null $uid
   *   The assigned user ID, or NULL to unassign.
   *
   * @return $this
   */
  public function setAssignedToId(?int $uid): static;

  /**
   * Gets the story points value.
   *
   * @return int
   *   The story points value.
   */
  public function getStoryPoints(): int;

  /**
   * Sets the story points value.
   *
   * @param int $points
   *   The story points value.
   *
   * @return $this
   */
  public function setStoryPoints(int $points): static;

  /**
   * Whether a forced status transition is allowed.
   *
   * @return bool
   *   TRUE when workflow validation should be bypassed for this save.
   */
  public function isForceTransition(): bool;

  /**
   * Sets whether force transition is allowed for this save.
   *
   * @param bool $force
   *   TRUE to bypass workflow validation for the next save.
   *
   * @return $this
   */
  public function setForceTransition(bool $force): static;

}

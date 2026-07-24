<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Interface for support ticket comment entities.
 */
interface SupportTicketCommentInterface extends ContentEntityInterface, EntityOwnerInterface {

  /**
   * Gets the parent ticket ID.
   *
   * @return int
   *   The support ticket entity ID.
   */
  public function getTicketId(): int;

  /**
   * Sets the parent ticket ID.
   *
   * @param int $ticket_id
   *   The support ticket entity ID.
   *
   * @return $this
   */
  public function setTicketId(int $ticket_id): static;

  /**
   * Gets the comment message.
   *
   * @return string
   *   The comment body text.
   */
  public function getMessage(): string;

  /**
   * Sets the comment message.
   *
   * @param string $message
   *   The comment body text.
   *
   * @return $this
   */
  public function setMessage(string $message): static;

}

<?php

declare(strict_types=1);

namespace Drupal\support_tickets;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Link;

/**
 * Admin list builder for support tickets.
 */
final class SupportTicketListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    return [
      'id' => $this->t('ID'),
      'title' => $this->t('Title'),
      'status' => $this->t('Status'),
      'priority' => $this->t('Priority'),
      'operations' => $this->t('Operations'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\support_tickets\Entity\SupportTicketInterface $entity */
    return [
      'id' => $entity->id(),
      'title' => Link::createFromRoute($entity->getTitle(), 'support_tickets.ticket_view', [
        'support_ticket' => $entity->id(),
      ]),
      'status' => $entity->getStatus(),
      'priority' => $entity->getPriority(),
    ] + parent::buildRow($entity);
  }

}

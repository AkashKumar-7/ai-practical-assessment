<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\support_tickets\Form\SupportTicketDeleteForm;
use Drupal\support_tickets\Form\TicketForm;
use Drupal\support_tickets\SupportTicketAccessControlHandler;
use Drupal\support_tickets\SupportTicketListBuilder;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the Support Ticket entity.
 */
#[ContentEntityType(
  id: 'support_ticket',
  label: new TranslatableMarkup('Support ticket'),
  label_collection: new TranslatableMarkup('Support tickets'),
  label_singular: new TranslatableMarkup('support ticket'),
  label_plural: new TranslatableMarkup('support tickets'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'label' => 'title',
    'owner' => 'uid',
  ],
  handlers: [
    'access' => SupportTicketAccessControlHandler::class,
    'list_builder' => SupportTicketListBuilder::class,
    'form' => [
      'default' => TicketForm::class,
      'add' => TicketForm::class,
      'edit' => TicketForm::class,
      'delete' => SupportTicketDeleteForm::class,
    ],
  ],
  links: [],
  admin_permission: 'administer support tickets',
  base_table: 'support_ticket',
  label_count: [
    'singular' => '@count support ticket',
    'plural' => '@count support tickets',
  ],
)]
final class SupportTicket extends ContentEntityBase implements SupportTicketInterface {

  use EntityOwnerTrait;

  /**
   * Whether to bypass state machine validation on save.
   */
  protected bool $forceTransition = FALSE;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['title'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Title'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => 0,
      ]);

    $fields['description'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Description'))
      ->setRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'text_textarea',
        'weight' => 1,
      ]);

    $fields['priority'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Priority'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', [
        self::PRIORITY_LOW => 'Low',
        self::PRIORITY_MEDIUM => 'Medium',
        self::PRIORITY_HIGH => 'High',
      ])
      ->setDefaultValue(self::PRIORITY_MEDIUM)
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => 2,
      ]);

    $fields['status'] = BaseFieldDefinition::create('list_string')
      ->setLabel(new TranslatableMarkup('Status'))
      ->setRequired(TRUE)
      ->setSetting('allowed_values', [
        self::STATUS_OPEN => 'Open',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_RESOLVED => 'Resolved',
        self::STATUS_CLOSED => 'Closed',
        self::STATUS_CANCELLED => 'Cancelled',
      ])
      ->setDefaultValue(self::STATUS_OPEN)
      ->setDisplayOptions('form', [
        'type' => 'options_select',
        'weight' => 3,
      ]);

    $fields['assigned_to'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Assigned to'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setSetting('handler_settings', [
        'include_anonymous' => FALSE,
        'filter' => [
          'type' => 'role',
          'role' => [
            'support_agent' => 'support_agent',
          ],
        ],
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 4,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
        ],
      ]);

    $fields['story_points'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Story points'))
      ->setSetting('min', 0)
      ->setSetting('max', 10)
      ->setDefaultValue(0)
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => 5,
      ]);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Created by'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 6,
      ]);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'))
      ->setDescription(new TranslatableMarkup('When the ticket was created.'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(new TranslatableMarkup('Updated'))
      ->setDescription(new TranslatableMarkup('When the ticket was last updated.'));

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function getTitle(): string {
    return (string) $this->get('title')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setTitle(string $title): static {
    $this->set('title', $title);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription(): string {
    return (string) $this->get('description')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setDescription(string $description): static {
    $this->set('description', $description);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getPriority(): string {
    return (string) $this->get('priority')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setPriority(string $priority): static {
    $this->set('priority', $priority);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getStatus(): string {
    return (string) ($this->get('status')->value ?: self::STATUS_OPEN);
  }

  /**
   * {@inheritdoc}
   */
  public function setStatus(string $status): static {
    $this->set('status', $status);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getAssignedToId(): ?int {
    $value = $this->get('assigned_to')->target_id;
    return $value ? (int) $value : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setAssignedToId(?int $uid): static {
    $this->set('assigned_to', $uid);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getStoryPoints(): int {
    return (int) ($this->get('story_points')->value ?? 0);
  }

  /**
   * {@inheritdoc}
   */
  public function setStoryPoints(int $points): static {
    $this->set('story_points', $points);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function isForceTransition(): bool {
    return $this->forceTransition;
  }

  /**
   * {@inheritdoc}
   */
  public function setForceTransition(bool $force): static {
    $this->forceTransition = $force;
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string|TranslatableMarkup|null {
    return $this->getTitle();
  }

}

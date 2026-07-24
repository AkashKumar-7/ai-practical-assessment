<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\support_tickets\SupportTicketCommentAccessControlHandler;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the Support Ticket Comment entity.
 */
#[ContentEntityType(
  id: 'support_ticket_comment',
  label: new TranslatableMarkup('Ticket comment'),
  label_collection: new TranslatableMarkup('Ticket comments'),
  entity_keys: [
    'id' => 'id',
    'uuid' => 'uuid',
    'owner' => 'uid',
  ],
  handlers: [
    'access' => SupportTicketCommentAccessControlHandler::class,
  ],
  links: [],
  admin_permission: 'administer support tickets',
  base_table: 'support_ticket_comment',
)]
final class SupportTicketComment extends ContentEntityBase implements SupportTicketCommentInterface {

  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['ticket_id'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Ticket'))
      ->setSetting('target_type', 'support_ticket')
      ->setSetting('handler', 'default')
      ->setRequired(TRUE);

    $fields['message'] = BaseFieldDefinition::create('text_long')
      ->setLabel(new TranslatableMarkup('Message'))
      ->setRequired(TRUE)
      ->setSetting('allowed_formats', ['basic_html']);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Author'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setRequired(TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(new TranslatableMarkup('Created'));

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function getTicketId(): int {
    return (int) $this->get('ticket_id')->target_id;
  }

  /**
   * {@inheritdoc}
   */
  public function setTicketId(int $ticket_id): static {
    $this->set('ticket_id', $ticket_id);
    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getMessage(): string {
    return (string) $this->get('message')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function setMessage(string $message): static {
    $this->set('message', $message);
    return $this;
  }

}

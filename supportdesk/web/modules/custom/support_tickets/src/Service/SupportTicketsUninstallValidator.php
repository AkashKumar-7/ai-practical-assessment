<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleUninstallValidatorInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Purges support ticket content so the module can be uninstalled cleanly.
 */
final class SupportTicketsUninstallValidator implements ModuleUninstallValidatorInterface {

  use StringTranslationTrait;

  /**
   * Entity types to purge before uninstall, in delete order.
   *
   * @var list<string>
   */
  private const ENTITY_TYPES = [
    'support_ticket_comment',
    'support_ticket',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function validate($module): array {
    if ($module !== 'support_tickets') {
      return [];
    }

    foreach (self::ENTITY_TYPES as $entity_type_id) {
      $this->deleteAllEntities($entity_type_id);
    }

    return [];
  }

  /**
   * Deletes all entities for the given entity type.
   */
  private function deleteAllEntities(string $entity_type_id): void {
    $storage = $this->entityTypeManager->getStorage($entity_type_id);
    if (!$storage->hasData()) {
      return;
    }

    $ids = $storage->getQuery()->accessCheck(FALSE)->execute();
    if ($ids) {
      $storage->delete($storage->loadMultiple($ids));
    }
  }

}

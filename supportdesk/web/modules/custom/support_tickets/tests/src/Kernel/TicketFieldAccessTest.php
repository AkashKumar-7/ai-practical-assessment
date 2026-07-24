<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ticket assignment and story point field rules.
 */
#[Group('support_tickets')]
#[RunTestsInSeparateProcesses]
final class TicketFieldAccessTest extends EntityKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'options',
    'support_tickets',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('support_ticket');
    $this->installEntitySchema('support_ticket_comment');
    $this->installConfig(['support_tickets']);

    $agent_role = Role::create(['id' => 'support_agent', 'label' => 'Agent']);
    $agent_role->save();
  }

  /**
   * Tests tickets cannot be assigned to non-agent users.
   */
  public function testPresaveRejectsNonAgentAssignment(): void {
    $customer = User::create([
      'name' => 'customer',
      'mail' => 'customer@example.com',
      'status' => 1,
    ]);
    $customer->save();

    $ticket = SupportTicket::create([
      'title' => 'Assignment test',
      'description' => 'Description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
    ]);
    $ticket->save();

    $ticket->setAssignedToId((int) $customer->id());
    $this->expectException(EntityStorageException::class);
    $this->expectExceptionMessage('Tickets can only be assigned to Support Agent users.');
    $ticket->save();
  }

}

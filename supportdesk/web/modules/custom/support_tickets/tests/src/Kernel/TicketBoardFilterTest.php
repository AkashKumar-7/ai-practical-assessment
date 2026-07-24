<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketManager;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests agent board ticket filtering.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class TicketBoardFilterTest extends EntityKernelTestBase {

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

  private TicketManager $ticketManager;

  private User $agent;

  private User $otherAgent;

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
    $agent_role->grantPermission('view all support tickets');
    $agent_role->save();

    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->grantPermission('create support tickets');
    $customer_role->save();

    $this->agent = User::create([
      'name' => 'agent1',
      'mail' => 'agent1@example.com',
      'status' => 1,
      'roles' => ['support_agent'],
    ]);
    $this->agent->save();

    $this->otherAgent = User::create([
      'name' => 'agent2',
      'mail' => 'agent2@example.com',
      'status' => 1,
      'roles' => ['support_agent'],
    ]);
    $this->otherAgent->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer1@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    $recent_assigned = SupportTicket::create([
      'title' => 'Recent assigned',
      'description' => 'Recent',
      'priority' => SupportTicketInterface::PRIORITY_HIGH,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
      'assigned_to' => $this->agent->id(),
      'changed' => strtotime('2026-07-10 12:00:00'),
    ]);
    $recent_assigned->save();

    $old_assigned = SupportTicket::create([
      'title' => 'Old assigned',
      'description' => 'Old',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
      'assigned_to' => $this->agent->id(),
      'changed' => strtotime('2026-01-01 12:00:00'),
    ]);
    $old_assigned->save();

    $other_agent_ticket = SupportTicket::create([
      'title' => 'Other agent ticket',
      'description' => 'Other',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
      'assigned_to' => $this->otherAgent->id(),
      'changed' => strtotime('2026-07-11 12:00:00'),
    ]);
    $other_agent_ticket->save();

    $this->container->get('current_user')->setAccount($this->agent);
    $this->ticketManager = $this->container->get('support_tickets.ticket_manager');
  }

  /**
   * Tests board filters limit results to assigned tickets in a date range.
   */
  public function testAssignedTicketsWithinDateRange(): void {
    $results = $this->ticketManager->loadTickets([
      'assigned_to' => (int) $this->agent->id(),
      'from' => '2026-07-01',
      'to' => '2026-07-13',
    ]);

    $titles = array_map(static fn (SupportTicketInterface $ticket): string => $ticket->getTitle(), $results);
    $this->assertSame(['Recent assigned'], array_values($titles));
  }

}

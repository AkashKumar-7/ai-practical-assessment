<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketManager;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ticket list filtering.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class TicketListFilterTest extends EntityKernelTestBase {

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

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('support_ticket');
    $this->installEntitySchema('support_ticket_comment');
    $this->installConfig(['support_tickets']);

    $this->ticketManager = $this->container->get('support_tickets.ticket_manager');
  }

  /**
   * Tests filtering tickets by last updated date range.
   */
  public function testLoadTicketsByChangedDateRange(): void {
    $owner = User::create([
      'name' => 'customer',
      'mail' => 'customer@example.com',
      'status' => 1,
    ]);
    $owner->save();

    $old_ticket = SupportTicket::create([
      'title' => 'Old ticket',
      'description' => 'Old',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $owner->id(),
      'changed' => strtotime('2026-01-10 12:00:00'),
    ]);
    $old_ticket->save();

    $recent_ticket = SupportTicket::create([
      'title' => 'Recent ticket',
      'description' => 'Recent',
      'priority' => SupportTicketInterface::PRIORITY_HIGH,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $owner->id(),
      'changed' => strtotime('2026-01-20 12:00:00'),
    ]);
    $recent_ticket->save();

    $results = $this->ticketManager->loadTickets([
      'from' => '2026-01-15',
      'to' => '2026-01-31',
    ]);

    $ids = array_map(static fn (SupportTicketInterface $ticket): int => (int) $ticket->id(), $results);
    $this->assertSame([(int) $recent_ticket->id()], array_values($ids));
  }

  /**
   * Tests paginated ticket loading with 10 results per page.
   */
  public function testLoadTicketsPagination(): void {
    $owner = User::create([
      'name' => 'customer',
      'mail' => 'customer@example.com',
      'status' => 1,
    ]);
    $owner->save();

    for ($i = 1; $i <= 12; $i++) {
      $ticket = SupportTicket::create([
        'title' => 'Ticket ' . $i,
        'description' => 'Description ' . $i,
        'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
        'status' => SupportTicketInterface::STATUS_OPEN,
        'uid' => $owner->id(),
        'changed' => strtotime('2026-01-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) . ' 12:00:00'),
      ]);
      $ticket->save();
    }

    $this->assertSame(12, $this->ticketManager->countTickets([]));
    $this->assertCount(10, $this->ticketManager->loadTickets([], NULL, 0, 10));
    $this->assertCount(2, $this->ticketManager->loadTickets([], NULL, 1, 10));
  }

}

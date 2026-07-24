<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketComment;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\TicketManager;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ticket comment loading and sorting.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class TicketCommentTest extends EntityKernelTestBase {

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

    $role = Role::create([
      'id' => 'comment_viewer',
      'label' => 'Comment viewer',
    ]);
    $role->grantPermission('add ticket comments');
    $role->grantPermission('view own support tickets');
    $role->save();

    $this->ticketManager = $this->container->get('support_tickets.ticket_manager');
  }

  /**
   * Tests comment sort order.
   */
  public function testCommentSortOrder(): void {
    $author = User::create([
      'name' => 'commenter',
      'mail' => 'commenter@example.com',
      'status' => 1,
      'roles' => ['comment_viewer'],
    ]);
    $author->save();

    $ticket = SupportTicket::create([
      'title' => 'Comment sort ticket',
      'description' => 'Description',
      'status' => SupportTicketInterface::STATUS_OPEN,
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'uid' => $author->id(),
    ]);
    $ticket->save();

    $first = SupportTicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => ['value' => 'First comment', 'format' => 'plain_text'],
      'uid' => $author->id(),
      'created' => 100,
    ]);
    $first->save();

    $second = SupportTicketComment::create([
      'ticket_id' => $ticket->id(),
      'message' => ['value' => 'Second comment', 'format' => 'plain_text'],
      'uid' => $author->id(),
      'created' => 200,
    ]);
    $second->save();

    $this->container->get('current_user')->setAccount($author);

    $asc = array_values($this->ticketManager->loadComments((int) $ticket->id(), 'ASC'));
    $this->assertSame('First comment', $asc[0]->getMessage());
    $this->assertSame('Second comment', $asc[1]->getMessage());

    $desc = array_values($this->ticketManager->loadComments((int) $ticket->id(), 'DESC'));
    $this->assertSame('Second comment', $desc[0]->getMessage());
    $this->assertSame('First comment', $desc[1]->getMessage());
  }

  /**
   * Tests paginated comment loading.
   */
  public function testCommentPagination(): void {
    $author = User::create([
      'name' => 'commenter',
      'mail' => 'commenter@example.com',
      'status' => 1,
      'roles' => ['comment_viewer'],
    ]);
    $author->save();

    $ticket = SupportTicket::create([
      'title' => 'Comment pagination ticket',
      'description' => 'Description',
      'status' => SupportTicketInterface::STATUS_OPEN,
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'uid' => $author->id(),
    ]);
    $ticket->save();

    for ($i = 1; $i <= 12; $i++) {
      SupportTicketComment::create([
        'ticket_id' => $ticket->id(),
        'message' => ['value' => 'Comment ' . $i, 'format' => 'plain_text'],
        'uid' => $author->id(),
        'created' => $i * 100,
      ])->save();
    }

    $this->container->get('current_user')->setAccount($author);

    $this->assertSame(12, $this->ticketManager->countComments((int) $ticket->id()));
    $this->assertCount(5, $this->ticketManager->loadComments((int) $ticket->id(), 'ASC', 0, 5));
    $this->assertCount(5, $this->ticketManager->loadComments((int) $ticket->id(), 'ASC', 5, 5));
    $this->assertCount(2, $this->ticketManager->loadComments((int) $ticket->id(), 'ASC', 10, 5));
  }

}

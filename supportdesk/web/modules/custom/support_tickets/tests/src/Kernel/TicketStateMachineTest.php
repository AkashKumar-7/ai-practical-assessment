<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Exception\InvalidStatusTransitionException;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the support ticket status state machine.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class TicketStateMachineTest extends EntityKernelTestBase {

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

  private SupportTicketStateMachine $stateMachine;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('support_ticket');
    $this->installEntitySchema('support_ticket_comment');
    $this->installConfig(['support_tickets']);
    $this->stateMachine = $this->container->get('support_tickets.state_machine');

    if (!Role::load('support_agent')) {
      Role::create(['id' => 'support_agent', 'label' => 'Support Agent'])->save();
    }
  }

  /**
   * Creates a user that can be assigned to tickets.
   */
  private function createAgentUser(string $name, string $mail): User {
    $user = User::create([
      'name' => $name,
      'mail' => $mail,
      'status' => 1,
      'roles' => ['support_agent'],
    ]);
    $user->save();
    return $user;
  }

  /**
   * Tests valid sequential transitions.
   */
  public function testValidTransitions(): void {
    $user = $this->createAgentUser('testuser', 'test@example.com');

    $ticket = SupportTicket::create([
      'title' => 'Test ticket',
      'description' => 'Test description',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $user->id(),
      'assigned_to' => $user->id(),
    ]);
    $ticket->save();

    $this->stateMachine->transitionTicket($ticket, SupportTicketInterface::STATUS_IN_PROGRESS);
    $ticket->save();
    $this->assertEquals(SupportTicketInterface::STATUS_IN_PROGRESS, $ticket->getStatus());

    $this->stateMachine->transitionTicket($ticket, SupportTicketInterface::STATUS_RESOLVED);
    $ticket->save();
    $this->assertEquals(SupportTicketInterface::STATUS_RESOLVED, $ticket->getStatus());

    $this->stateMachine->transitionTicket($ticket, SupportTicketInterface::STATUS_CLOSED);
    $ticket->save();
    $this->assertEquals(SupportTicketInterface::STATUS_CLOSED, $ticket->getStatus());
  }

  /**
   * Tests invalid transitions are rejected.
   */
  public function testInvalidTransitionsReject(): void {
    $user = $this->createAgentUser('testuser2', 'test2@example.com');

    $ticket = SupportTicket::create([
      'title' => 'Invalid transition ticket',
      'description' => 'Test description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $user->id(),
      'assigned_to' => $user->id(),
    ]);
    $ticket->save();

    $this->expectException(InvalidStatusTransitionException::class);
    $this->stateMachine->transitionTicket($ticket, SupportTicketInterface::STATUS_CLOSED);
  }

  /**
   * Tests entity presave rejects invalid direct status changes.
   */
  public function testEntityPresaveRejectsInvalidTransition(): void {
    $user = $this->createAgentUser('testuser3', 'test3@example.com');

    $ticket = SupportTicket::create([
      'title' => 'Presave test',
      'description' => 'Test description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $user->id(),
      'assigned_to' => $user->id(),
    ]);
    $ticket->save();

    $ticket->setStatus(SupportTicketInterface::STATUS_CLOSED);
    $this->expectException(EntityStorageException::class);
    $this->expectExceptionMessage('Invalid status transition from "open" to "closed".');
    $ticket->save();
  }

  /**
   * Tests unassigned tickets cannot change status.
   */
  public function testUnassignedTicketCannotTransition(): void {
    $user = User::create([
      'name' => 'testuser4',
      'mail' => 'test4@example.com',
      'status' => 1,
    ]);
    $user->save();

    $ticket = SupportTicket::create([
      'title' => 'Unassigned ticket',
      'description' => 'Test description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $user->id(),
    ]);
    $ticket->save();

    $this->assertFalse($this->stateMachine->canChangeStatus($ticket));

    $this->expectException(InvalidStatusTransitionException::class);
    $this->expectExceptionMessage($this->stateMachine->getUnassignedStatusWarning());
    $this->stateMachine->transitionTicket($ticket, SupportTicketInterface::STATUS_IN_PROGRESS);
  }

  /**
   * Tests entity presave rejects status changes on unassigned tickets.
   */
  public function testEntityPresaveRejectsUnassignedStatusChange(): void {
    $user = User::create([
      'name' => 'testuser5',
      'mail' => 'test5@example.com',
      'status' => 1,
    ]);
    $user->save();

    $ticket = SupportTicket::create([
      'title' => 'Unassigned presave test',
      'description' => 'Test description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $user->id(),
    ]);
    $ticket->save();

    $ticket->setStatus(SupportTicketInterface::STATUS_IN_PROGRESS);
    $this->expectException(EntityStorageException::class);
    $this->expectExceptionMessage($this->stateMachine->getUnassignedStatusWarning());
    $ticket->save();
  }

  /**
   * Tests terminal states have no allowed transitions.
   */
  public function testTerminalStatesHaveNoTransitions(): void {
    $this->assertEmpty($this->stateMachine->getAllowedTransitions(SupportTicketInterface::STATUS_CLOSED));
    $this->assertEmpty($this->stateMachine->getAllowedTransitions(SupportTicketInterface::STATUS_CANCELLED));
  }

}

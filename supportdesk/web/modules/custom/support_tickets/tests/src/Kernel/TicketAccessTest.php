<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests support ticket access control.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class TicketAccessTest extends EntityKernelTestBase {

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

  private User $customer;

  private User $otherCustomer;

  private User $agent;

  private User $admin;

  private SupportTicket $ticket;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('support_ticket');
    $this->installEntitySchema('support_ticket_comment');
    $this->installConfig(['support_tickets']);

    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->grantPermission('view own support tickets');
    $customer_role->grantPermission('create support tickets');
    $customer_role->grantPermission('delete own support tickets');
    $customer_role->save();

    $agent_role = Role::create(['id' => 'support_agent', 'label' => 'Agent']);
    $agent_role->grantPermission('view all support tickets');
    $agent_role->grantPermission('assign support tickets');
    $agent_role->grantPermission('edit assigned support tickets');
    $agent_role->save();

    $admin_role = Role::create(['id' => 'support_admin', 'label' => 'Admin']);
    $admin_role->grantPermission('administer support tickets');
    $admin_role->grantPermission('transition support tickets');
    $admin_role->grantPermission('delete support tickets');
    $admin_role->save();

    // User ID 1 bypasses permission checks in Drupal; create admin first.
    $this->admin = User::create([
      'name' => 'support_admin',
      'mail' => 'admin@example.com',
      'status' => 1,
      'roles' => ['support_admin'],
    ]);
    $this->admin->save();

    $this->customer = User::create([
      'name' => 'customer1',
      'mail' => 'c1@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $this->customer->save();

    $this->otherCustomer = User::create([
      'name' => 'customer2',
      'mail' => 'c2@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $this->otherCustomer->save();

    $this->agent = User::create([
      'name' => 'agent1',
      'mail' => 'a1@example.com',
      'status' => 1,
      'roles' => ['support_agent'],
    ]);
    $this->agent->save();

    $this->ticket = SupportTicket::create([
      'title' => 'Access test ticket',
      'description' => 'Description',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $this->customer->id(),
      'assigned_to' => $this->agent->id(),
    ]);
    $this->ticket->save();
  }

  /**
   * Tests customer can view own ticket.
   */
  public function testCustomerCanViewOwnTicket(): void {
    $this->assertTrue($this->ticket->access('view', $this->customer));
  }

  /**
   * Tests customer cannot view another customer's ticket.
   */
  public function testCustomerCannotViewOthersTicket(): void {
    $this->assertFalse($this->ticket->access('view', $this->otherCustomer));
  }

  /**
   * Tests agent can view all tickets.
   */
  public function testAgentCanViewAllTickets(): void {
    $this->assertTrue($this->ticket->access('view', $this->agent));
  }

  /**
   * Tests agents cannot use the full ticket edit form.
   */
  public function testAgentCannotEditTicketViaEditForm(): void {
    $this->assertFalse($this->ticket->access('update', $this->agent));
  }

  /**
   * Tests agents can assign tickets from the detail view.
   */
  public function testAgentCanAssignTickets(): void {
    $access = $this->container->get('support_tickets.ticket_access');
    $this->assertTrue($access->canAssignTicket($this->agent, $this->ticket));
  }

  /**
   * Tests assigned agents can edit story points from the detail view.
   */
  public function testAssignedAgentCanEditStoryPoints(): void {
    $access = $this->container->get('support_tickets.ticket_access');
    $this->assertTrue($access->canEditStoryPoints($this->agent, $this->ticket));
  }

  /**
   * Tests agents can edit story points on any ticket they can assign.
   */
  public function testAgentCanEditStoryPointsOnUnassignedTicket(): void {
    $ticket = SupportTicket::create([
      'title' => 'Unassigned ticket',
      'description' => 'Description',
      'priority' => SupportTicketInterface::PRIORITY_LOW,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $this->customer->id(),
    ]);
    $ticket->save();

    $access = $this->container->get('support_tickets.ticket_access');
    $this->assertTrue($access->canEditStoryPoints($this->agent, $ticket));
  }

  /**
   * Tests support administrators can bypass workflow status rules.
   */
  public function testAdminCanBypassStatusWorkflow(): void {
    $access = $this->container->get('support_tickets.ticket_access');
    $this->assertTrue($access->canBypassStatusWorkflow($this->admin));
    $this->assertFalse($access->canBypassStatusWorkflow($this->agent));
  }

  /**
   * Tests admin can delete tickets in any status.
   */
  public function testAdminCanDeleteTicketInAnyStatus(): void {
    $this->ticket->setForceTransition(TRUE);
    $this->ticket->setStatus(SupportTicketInterface::STATUS_CLOSED);
    $this->ticket->save();

    $this->assertTrue($this->ticket->access('delete', $this->admin));
  }

  /**
   * Tests customer can delete own open unassigned ticket.
   */
  public function testCustomerCanDeleteOwnOpenUnassignedTicket(): void {
    $ticket = SupportTicket::create([
      'title' => 'Open unassigned customer ticket',
      'description' => 'Description',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $this->customer->id(),
    ]);
    $ticket->save();

    $this->assertTrue($ticket->access('delete', $this->customer));
  }

  /**
   * Tests customer cannot delete own open assigned ticket.
   */
  public function testCustomerCannotDeleteAssignedOpenTicket(): void {
    $this->assertFalse($this->ticket->access('delete', $this->customer));
  }

  /**
   * Tests customer cannot delete own ticket when not open.
   */
  public function testCustomerCannotDeleteOwnClosedTicket(): void {
    $ticket = SupportTicket::create([
      'title' => 'In progress customer ticket',
      'description' => 'Description',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $this->customer->id(),
      'assigned_to' => $this->agent->id(),
    ]);
    $ticket->save();
    $ticket->setForceTransition(TRUE);
    $ticket->setStatus(SupportTicketInterface::STATUS_IN_PROGRESS);
    $ticket->save();

    $this->assertFalse($ticket->access('delete', $this->customer));
  }

  /**
   * Tests customer cannot delete another customer's ticket.
   */
  public function testCustomerCannotDeleteOthersTicket(): void {
    $this->assertFalse($this->ticket->access('delete', $this->otherCustomer));
  }

  /**
   * Tests agents cannot delete tickets.
   */
  public function testAgentCannotDeleteTicket(): void {
    $this->assertFalse($this->ticket->access('delete', $this->agent));
  }

}

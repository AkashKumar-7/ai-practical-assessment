<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests support portal breadcrumbs.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class SupportTicketBreadcrumbTest extends KernelTestBase {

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
    $this->installConfig(['support_tickets']);
  }

  /**
   * Tests breadcrumbs exclude Home and include meaningful trail items.
   */
  public function testTicketEditBreadcrumbTrail(): void {
    $admin_role = Role::create(['id' => 'support_admin', 'label' => 'Admin']);
    $admin_role->grantPermission('view all support tickets');
    $admin_role->save();

    $admin = User::create([
      'name' => 'support_admin',
      'mail' => 'admin@example.com',
      'status' => 1,
      'roles' => ['support_admin'],
    ]);
    $admin->save();

    $ticket = SupportTicket::create([
      'title' => 'Broken login link',
      'description' => 'Footer login link fails.',
      'priority' => SupportTicketInterface::PRIORITY_HIGH,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $admin->id(),
    ]);
    $ticket->save();

    $this->container->get('account_switcher')->switchTo($admin);

    $route = $this->container->get('router.route_provider')->getRouteByName('support_tickets.ticket_edit');
    $route_match = new RouteMatch('support_tickets.ticket_edit', $route, [
      'support_ticket' => $ticket,
    ], [
      'support_ticket' => $ticket->id(),
    ]);

    $breadcrumb = $this->container->get('support_tickets.breadcrumb')->build($route_match);
    $texts = array_map(static fn ($link) => (string) $link->getText(), $breadcrumb->getLinks());

    $this->assertSame([
      'Support Tickets',
      'Ticket #1: Broken login link',
      'Edit',
    ], $texts);
    $this->assertNotContains('Home', $texts);
  }

  /**
   * Tests customer ticket breadcrumbs use My Requests as the parent list.
   */
  public function testCustomerTicketViewBreadcrumbTrail(): void {
    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->grantPermission('view own support tickets');
    $customer_role->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    $ticket = SupportTicket::create([
      'title' => 'Upload issue',
      'description' => 'Cannot upload files.',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
    ]);
    $ticket->save();

    $this->container->get('account_switcher')->switchTo($customer);

    $route = $this->container->get('router.route_provider')->getRouteByName('support_tickets.ticket_view');
    $route_match = new RouteMatch('support_tickets.ticket_view', $route, [
      'support_ticket' => $ticket,
    ], [
      'support_ticket' => $ticket->id(),
    ]);

    $breadcrumb = $this->container->get('support_tickets.breadcrumb')->build($route_match);
    $texts = array_map(static fn ($link) => (string) $link->getText(), $breadcrumb->getLinks());

    $this->assertSame([
      'My Requests',
      'Ticket #1: Upload issue',
    ], $texts);
  }

  /**
   * Tests own account breadcrumbs for non-admin support users.
   */
  public function testOwnAccountBreadcrumbTrail(): void {
    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    $this->container->get('account_switcher')->switchTo($customer);

    $route = $this->container->get('router.route_provider')->getRouteByName('entity.user.edit_form');
    $route_match = new RouteMatch('entity.user.edit_form', $route, [
      'user' => $customer,
    ], [
      'user' => $customer->id(),
    ]);

    $breadcrumb = $this->container->get('support_tickets.breadcrumb')->build($route_match);
    $texts = array_map(static fn ($link) => (string) $link->getText(), $breadcrumb->getLinks());

    $this->assertSame([
      'My account',
      'Edit',
    ], $texts);
  }

}

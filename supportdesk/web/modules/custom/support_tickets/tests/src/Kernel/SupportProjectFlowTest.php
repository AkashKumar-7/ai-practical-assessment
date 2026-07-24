<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\support_tickets\Service\SupportProjectFlowService;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests support portal route flow rules.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class SupportProjectFlowTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'support_tickets',
  ];

  private SupportProjectFlowService $flow;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->flow = $this->container->get('support_tickets.project_flow');
  }

  /**
   * Tests support role detection and login destinations.
   */
  public function testLoginDestinations(): void {
    $admin_role = Role::create(['id' => 'support_admin', 'label' => 'Admin']);
    $admin_role->save();
    $agent_role = Role::create(['id' => 'support_agent', 'label' => 'Agent']);
    $agent_role->save();
    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->save();

    $admin = User::create([
      'name' => 'support_admin',
      'mail' => 'admin@example.com',
      'status' => 1,
      'roles' => ['support_admin'],
    ]);
    $admin->save();

    $agent = User::create([
      'name' => 'agent1',
      'mail' => 'agent@example.com',
      'status' => 1,
      'roles' => ['support_agent'],
    ]);
    $agent->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    $this->assertTrue($this->flow->isSupportPortalUser($admin));
    $this->assertSame('support_tickets.admin_dashboard', $this->flow->getLoginRedirectUrl($admin)?->getRouteName());
    $this->assertSame('support_tickets.board', $this->flow->getLoginRedirectUrl($agent)?->getRouteName());
    $this->assertSame('support_tickets.my_requests', $this->flow->getLoginRedirectUrl($customer)?->getRouteName());
  }

  /**
   * Tests route allowlists per support role.
   */
  public function testRouteAllowlists(): void {
    $admin_role = Role::create(['id' => 'support_admin', 'label' => 'Admin']);
    $admin_role->save();
    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->save();

    $admin = User::create([
      'name' => 'support_admin',
      'mail' => 'admin@example.com',
      'status' => 1,
      'roles' => ['support_admin'],
    ]);
    $admin->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    $request = \Symfony\Component\HttpFoundation\Request::create('/ticket-listing');

    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($admin, 'support_tickets.ticket_list', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($admin, 'support_tickets.user_list', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($admin, 'entity.user.canonical', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($admin, 'system.entity_autocomplete', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($customer, 'user.page', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($customer, 'entity.user.canonical', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($customer, 'entity.user.edit_form', $request));
    $this->assertFalse($this->flow->isAuthenticatedRouteAllowed($customer, 'support_tickets.ticket_list', $request));
    $this->assertFalse($this->flow->isAuthenticatedRouteAllowed($customer, 'entity.node.canonical', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($customer, 'support_tickets.my_requests', $request));
    $this->assertTrue($this->flow->isAuthenticatedRouteAllowed($customer, 'support_tickets.ticket_delete', $request));
    $this->assertFalse($this->flow->isAuthenticatedRouteAllowed($customer, 'support_tickets.ticket_edit', $request));
  }

  /**
   * Tests anonymous visitors are redirected away from protected routes.
   */
  public function testAnonymousRedirects(): void {
    $request = \Symfony\Component\HttpFoundation\Request::create('/node');
    $this->assertTrue($this->flow->shouldRedirectAnonymousToLogin('<front>', $request));
    $this->assertFalse($this->flow->shouldRedirectAnonymousToLogin('user.login', $request));
    $this->assertTrue($this->flow->isAnonymousRouteAllowed('user.login', $request));
  }

}

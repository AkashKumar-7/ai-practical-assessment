<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\support_tickets\Entity\SupportTicket;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests support portal user profile rendering.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class SupportUserProfileTest extends KernelTestBase {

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
   * Tests customer profile data includes submitted ticket stats.
   */
  public function testCustomerProfileBuild(): void {
    $customer_role = Role::create(['id' => 'support_customer', 'label' => 'Customer']);
    $customer_role->save();

    $customer = User::create([
      'name' => 'customer1',
      'mail' => 'customer@example.com',
      'status' => 1,
      'roles' => ['support_customer'],
    ]);
    $customer->save();

    SupportTicket::create([
      'title' => 'Upload issue',
      'description' => 'Cannot upload files.',
      'priority' => SupportTicketInterface::PRIORITY_MEDIUM,
      'status' => SupportTicketInterface::STATUS_OPEN,
      'uid' => $customer->id(),
    ])->save();

    $builder = $this->container->get('support_tickets.user_profile');
    $build = $builder->build($customer, $customer);

    $this->assertSame('support_user_profile', $build['#theme']);
    $this->assertSame('My account', $build['#profile']['page_title']);
    $this->assertSame('customer@example.com', $build['#profile']['email']);
    $this->assertSame(1, $build['#profile']['stats'][0]['value']);
    $this->assertSame('Tickets submitted', $build['#profile']['stats'][0]['label']);
  }

  /**
   * Tests profile build retains entity metadata for EntityViewController.
   */
  public function testProfileBuildRetainsEntityMetadata(): void {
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

    $request = \Symfony\Component\HttpFoundation\Request::create('/user/' . $customer->id());
    $response = $this->container->get('http_kernel')->handle($request);

    $this->assertSame(200, $response->getStatusCode());
    $this->assertStringContainsString('support-user-profile', (string) $response->getContent());
  }

}

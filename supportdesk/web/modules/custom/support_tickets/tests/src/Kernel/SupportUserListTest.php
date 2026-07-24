<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\support_tickets\Service\SupportUserManager;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the custom support users listing query.
 *
 * @group support_tickets
 */
#[RunTestsInSeparateProcesses]
final class SupportUserListTest extends KernelTestBase {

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

  private SupportUserManager $userManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['support_tickets']);
    $this->userManager = $this->container->get('support_tickets.user_manager');
  }

  /**
   * Tests only support portal users are listed and filters work.
   */
  public function testSupportUserListingQuery(): void {
    $this->createRole('support_customer', 'Customer');
    $this->createRole('support_agent', 'Agent');
    $this->createRole('support_admin', 'Admin');

    $this->createUser('customer1', 'customer1@example.com', ['support_customer']);
    $this->createUser('agent1', 'agent1@example.com', ['support_agent']);
    $this->createUser('support_admin', 'admin@example.com', ['support_admin']);
    $this->createUser('outsider', 'outsider@example.com', []);

    $this->assertSame(3, $this->userManager->countUsers([]));

    $agent_results = $this->userManager->loadUsers(['role' => 'support_agent']);
    $this->assertCount(1, $agent_results);
    $this->assertSame('agent1', $agent_results[0]->getAccountName());

    $keyword_results = $this->userManager->loadUsers(['user' => 'customer1']);
    $this->assertCount(1, $keyword_results);
    $this->assertSame('customer1', $keyword_results[0]->getAccountName());
  }

  /**
   * Creates a role for tests.
   */
  private function createRole(string $id, string $label): void {
    Role::create(['id' => $id, 'label' => $label])->save();
  }

  /**
   * Creates a user for tests.
   *
   * @param list<string> $roles
   */
  private function createUser(string $name, string $mail, array $roles): void {
    $user = User::create([
      'name' => $name,
      'mail' => $mail,
      'status' => 1,
    ]);
    $user->save();
    foreach ($roles as $role_id) {
      $user->addRole($role_id);
    }
    $user->save();
  }

}

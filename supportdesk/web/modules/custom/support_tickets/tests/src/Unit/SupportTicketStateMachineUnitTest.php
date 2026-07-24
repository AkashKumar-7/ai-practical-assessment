<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Unit;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\support_tickets\Entity\SupportTicketInterface;
use Drupal\support_tickets\Service\SupportTicketStateMachine;
use Drupal\support_tickets\Service\WorkflowConfigService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Unit tests for state machine transition matrix.
 */
#[Group('support_tickets')]
final class SupportTicketStateMachineUnitTest extends UnitTestCase {

  private SupportTicketStateMachine $stateMachine;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->with('transitions')->willReturn([
      'open' => ['in_progress', 'cancelled'],
      'in_progress' => ['resolved', 'cancelled'],
      'resolved' => ['closed'],
      'closed' => [],
      'cancelled' => [],
    ]);
    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')->with('support_tickets.workflow')->willReturn($config);

    $workflow = new WorkflowConfigService($config_factory);
    $this->stateMachine = new SupportTicketStateMachine($workflow);
  }

  /**
   * Tests transition matrix logic.
   */
  #[DataProvider('transitionProvider')]
  public function testIsValidTransition(string $from, string $to, bool $expected): void {
    $this->assertSame($expected, $this->stateMachine->isValidTransition($from, $to));
  }

  /**
   * Data provider for transition tests.
   *
   * @return array<string, array{string, string, bool}>
   */
  public static function transitionProvider(): array {
    return [
      'open to in_progress' => ['open', 'in_progress', TRUE],
      'open to closed invalid' => ['open', 'closed', FALSE],
      'in_progress to resolved' => ['in_progress', 'resolved', TRUE],
      'resolved to closed' => ['resolved', 'closed', TRUE],
      'closed to open invalid' => ['closed', 'open', FALSE],
      'same status' => ['open', 'open', TRUE],
    ];
  }

}

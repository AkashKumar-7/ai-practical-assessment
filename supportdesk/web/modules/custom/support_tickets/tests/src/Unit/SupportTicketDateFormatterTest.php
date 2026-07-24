<?php

declare(strict_types=1);

namespace Drupal\Tests\support_tickets\Unit;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\support_tickets\Service\SupportTicketDateFormatter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests configurable ticket and comment date formatting.
 */
#[Group('support_tickets')]
final class SupportTicketDateFormatterTest extends UnitTestCase {

  /**
   * Tests ticket formatting omits time when the time format is empty.
   */
  public function testTicketFormatWithoutTime(): void {
    $formatter = $this->createFormatter([
      'date_format' => 'Y-m-d',
      'date_time_format' => '',
    ]);

    $this->assertSame('2026-07-13', $formatter->formatTicket(1783881600));
  }

  /**
   * Tests ticket formatting combines date and time when both are configured.
   */
  public function testTicketFormatWithTime(): void {
    $formatter = $this->createFormatter([
      'date_format' => 'Y-m-d',
      'date_time_format' => 'H:i',
    ]);

    $this->assertSame('2026-07-13 00:00', $formatter->formatTicket(1783881600));
  }

  /**
   * Tests HTML datetime formatting uses Drupal's html_datetime type.
   */
  public function testFormatHtmlDatetime(): void {
    $formatter = $this->createFormatter([]);

    $this->assertSame('2026-07-13T00:00:00+00:00', $formatter->formatHtmlDatetime(1783881600));
  }

  /**
   * Builds a formatter with mocked config values.
   *
   * @param array<string, string> $values
   */
  private function createFormatter(array $values): SupportTicketDateFormatter {
    $config = $this->createMock(ImmutableConfig::class);
    $config->method('get')->willReturnCallback(static fn(string $key) => $values[$key] ?? NULL);

    $config_factory = $this->createMock(ConfigFactoryInterface::class);
    $config_factory->method('get')->with('support_tickets.settings')->willReturn($config);

    $date_formatter = $this->createMock(DateFormatterInterface::class);
    $date_formatter->method('format')->willReturnCallback(
      static function ($timestamp, $type = 'medium', $format = '', $timezone = NULL, $langcode = NULL): string {
        if ($type === 'html_datetime') {
          return '2026-07-13T00:00:00+00:00';
        }

        return match ($format) {
          'Y-m-d' => '2026-07-13',
          'Y-m-d H:i' => '2026-07-13 00:00',
          default => (string) $format,
        };
      },
    );

    return new SupportTicketDateFormatter($config_factory, $date_formatter);
  }

}

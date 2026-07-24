<?php

declare(strict_types=1);

namespace Drupal\support_tickets\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Formats and normalizes ticket and comment timestamps.
 */
final class SupportTicketDateFormatter {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * Formats a ticket timestamp using ticket date and time settings.
   *
   * @param int $timestamp
   *   A Unix timestamp.
   *
   * @return string
   *   The formatted ticket date and time string.
   */
  public function formatTicket(int $timestamp): string {
    return $this->formatTimestamp(
      $timestamp,
      'date_format',
      'date_time_format',
      'j F, Y',
    );
  }

  /**
   * Formats a comment timestamp using comment date and time settings.
   *
   * @param int $timestamp
   *   The comment created timestamp.
   *
   * @return string
   *   The formatted comment date and time string.
   */
  public function formatComment(int $timestamp): string {
    return $this->formatTimestamp(
      $timestamp,
      'comment_date_format',
      'comment_time_format',
      'j F Y, g:i a',
    );
  }

  /**
   * Formats a timestamp for HTML datetime attributes.
   *
   * @param int $timestamp
   *   A Unix timestamp.
   *
   * @return string
   *   An ISO 8601 datetime string in UTC.
   */
  public function formatHtmlDatetime(int $timestamp): string {
    return $this->dateFormatter->format($timestamp, 'html_datetime', '', 'UTC');
  }

  /**
   * Builds a preview string for the given date and time format values.
   *
   * @param string $date_format
   *   A PHP date format string for the date portion.
   * @param string $time_format
   *   A PHP date format string for the time portion.
   * @param int $timestamp
   *   A Unix timestamp used for the preview.
   *
   * @return string
   *   The formatted preview string.
   */
  public function preview(string $date_format, string $time_format, int $timestamp): string {
    $date_format = trim($date_format) ?: 'j F, Y';
    $time_format = trim($time_format);

    if ($time_format === '') {
      return $this->dateFormatter->format($timestamp, 'custom', $date_format);
    }

    return $this->dateFormatter->format($timestamp, 'custom', $date_format . ' ' . $time_format);
  }

  /**
   * Returns today's date as YYYY-MM-DD in the site timezone.
   *
   * @return string
   *   Today's date in YYYY-MM-DD format.
   */
  public function getTodayDateString(): string {
    return (new DrupalDateTime('today'))->format('Y-m-d');
  }

  /**
   * Returns a past date as YYYY-MM-DD in the site timezone.
   *
   * @param int $days
   *   Number of days before today.
   *
   * @return string
   *   The past date in YYYY-MM-DD format.
   */
  public function getDateDaysAgoString(int $days): string {
    $date = new DrupalDateTime('today');
    $date->modify('-' . $days . ' days');
    return $date->format('Y-m-d');
  }

  /**
   * Validates and normalizes a YYYY-MM-DD date filter value.
   *
   * @param string $value
   *   A date filter value from user input.
   *
   * @return string
   *   A normalized YYYY-MM-DD value, or an empty string when invalid.
   */
  public function normalizeDateFilter(string $value): string {
    $date = $this->createDateFromFilter($value);
    return $date ? $date->format('Y-m-d') : '';
  }

  /**
   * Converts a YYYY-MM-DD filter value to a start-of-day timestamp.
   *
   * @param string $value
   *   A date filter value from user input.
   *
   * @return int|null
   *   The start-of-day Unix timestamp, or NULL when invalid.
   */
  public function dateFilterStartTimestamp(string $value): ?int {
    $date = $this->createDateFromFilter($value);
    if ($date === NULL) {
      return NULL;
    }

    $date->setTime(0, 0, 0);
    return (int) $date->getTimestamp();
  }

  /**
   * Converts a YYYY-MM-DD filter value to an end-of-day timestamp.
   *
   * @param string $value
   *   A date filter value from user input.
   *
   * @return int|null
   *   The end-of-day Unix timestamp, or NULL when invalid.
   */
  public function dateFilterEndTimestamp(string $value): ?int {
    $date = $this->createDateFromFilter($value);
    if ($date === NULL) {
      return NULL;
    }

    $date->setTime(23, 59, 59);
    return (int) $date->getTimestamp();
  }

  /**
   * Returns the timestamp for the start of the day N days ago.
   *
   * @param int $days
   *   Number of days before the current moment.
   *
   * @return int
   *   A Unix timestamp.
   */
  public function getDaysAgoTimestamp(int $days): int {
    $date = new DrupalDateTime('now');
    $date->modify('-' . $days . ' days');
    return (int) $date->getTimestamp();
  }

  /**
   * Parses a YYYY-MM-DD filter value into a DrupalDateTime object.
   */
  private function createDateFromFilter(string $value): ?DrupalDateTime {
    if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return NULL;
    }

    try {
      $date = new DrupalDateTime($value);
      return $date->format('Y-m-d') === $value ? $date : NULL;
    }
    catch (\Exception) {
      return NULL;
    }
  }

  /**
   * Resolves and applies configured date and time format keys.
   */
  private function formatTimestamp(
    int $timestamp,
    string $date_key,
    string $time_key,
    string $default_date,
  ): string {
    $config = $this->configFactory->get('support_tickets.settings');
    $date_format = trim((string) ($config->get($date_key) ?: ''));
    $time_format = trim((string) ($config->get($time_key) ?: ''));

    if ($date_format === '') {
      $date_format = $default_date;
    }

    if ($time_format === '') {
      return $this->dateFormatter->format($timestamp, 'custom', $date_format);
    }

    return $this->dateFormatter->format($timestamp, 'custom', $date_format . ' ' . $time_format);
  }

}

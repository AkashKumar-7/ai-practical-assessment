# Test Results

**Date:** July 13, 2026  
**Environment:** DDEV (supportdesk), PHP 8.3.23, Drupal 11.4, PHPUnit 11.5

## Command (unit + kernel + functional)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel,support_tickets-functional"
```

## Results

```
OK (41 tests, 329 assertions)
```

## Test Breakdown

| Suite | Class | Methods | Status |
|-------|-------|---------|--------|
| Unit | `SupportTicketStateMachineUnitTest` | 1 (data-driven) | PASS |
| Unit | `SupportTicketDateFormatterTest` | 4 | PASS |
| Kernel | `TicketStateMachineTest` | 6 | PASS |
| Kernel | `TicketAccessTest` | 8 | PASS |
| Kernel | `TicketFieldAccessTest` | 1 | PASS |
| Kernel | `TicketListFilterTest` | 2 | PASS |
| Kernel | `TicketBoardFilterTest` | 1 | PASS |
| Kernel | `TicketCommentTest` | 2 | PASS |
| Kernel | `SupportProjectFlowTest` | 3 | PASS |
| Kernel | `SupportTicketBreadcrumbTest` | 3 | PASS |
| Kernel | `SupportUserProfileTest` | 2 | PASS |
| Kernel | `SupportUserListTest` | 2 | PASS |
| Functional | `TicketCommentLoadMoreAjaxTest` | 2 | PASS |

## FunctionalJavascript Tests (separate run)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional-javascript --group javascript"
```

| Class | Methods | Status | Notes |
|-------|---------|--------|-------|
| `TicketDetailAjaxJavascriptTest` | 2 | Requires ChromeDriver | Click load-more and status picker AJAX |

ChromeDriver must listen on `http://localhost:4444` inside the web container.

## Key Assertions (browser AJAX)

- Load-more route returns Drupal AJAX `insert` commands for `#support-ticket-detail-comments-list`
- Ticket detail shows 5 initial comments and "Load more comments" link for tickets with 12 comments
- AJAX response includes comments 6–10 but not comment 2 (batch of 10)

## Notes

- Requires `drupal/core-dev` for PHPUnit (dev dependency)
- PHPUnit config: [`supportdesk/phpunit.xml`](supportdesk/phpunit.xml)
- Functional tests use `BrowserTestBase`; JavaScript tests use `WebDriverTestBase` with ChromeDriver
- Kernel suite may report non-blocking core Twig sandbox deprecations in profile render tests

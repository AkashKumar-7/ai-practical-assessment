# Test Results

**Date:** July 24, 2026
**Environment:** DDEV (supportdesk), PHP 8.3.23, Drupal 11.4.4, PHPUnit 11.5
**Verified on:** Fresh clone from GitHub (`git clone` → `ddev start` → `composer install` → `site:install` → `drush en support_tickets`)

## Command (unit + kernel)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel"
```

## Results

```
OK (44 tests, 365 assertions)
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

## Unit-only run

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit"
```

```
OK (9 tests, 21 assertions)
```

## Notes

- Requires `drupal/core-dev` for PHPUnit (dev dependency)
- PHPUnit config: [`supportdesk/phpunit.xml`](supportdesk/phpunit.xml)
- Run commands from the **repository root**; DDEV `working_dir` is `/var/www/html/supportdesk`
- If PHPUnit warns about `web/sites/simpletest/browser_output`, create the directory once:

```bash
ddev exec "mkdir -p web/sites/simpletest/browser_output && chmod -R 777 web/sites/simpletest"
```

- Kernel suite may report non-blocking core Twig sandbox deprecations in profile render tests
- Functional and FunctionalJavascript browser tests are **not included** in this repository; AJAX behaviour is covered manually and via kernel route/flow tests

# Test Strategy

## Framework

All tests use **PHPUnit 11** via `drupal/core-dev`. Drupal's legacy SimpleTest framework was removed from core; kernel, functional, and JavaScript tests extend PHPUnit-based Drupal test base classes.

## Test Scope

- State machine transition rules (mandatory)
- Entity presave validation
- Role-based access control and field access
- Ticket listing filters, date range, pagination
- Agent board filters (assigned tickets, date range)
- Comment sort and pagination
- Role-based project flow (login redirects, route allowlists)
- Breadcrumb trails per role
- User profile rendering
- Unit tests for pure transition logic
- **Browser/functional AJAX tests** for comment load-more and ticket detail UI

## Unit Tests

| Test | File | Coverage |
|------|------|----------|
| Transition matrix | `SupportTicketStateMachineUnitTest` | `isValidTransition` for all valid/invalid paths via data provider |
| Date formatting | `SupportTicketDateFormatterTest` | Ticket/comment format, HTML datetime, legacy fallback |

## Kernel Tests

| Class | Methods | Coverage |
|-------|---------|----------|
| `TicketStateMachineTest` | 6 | Valid/invalid transitions, presave hook, unassigned guard, terminal states |
| `TicketAccessTest` | 8 | Customer view own/others, agent view/edit/assign/story points, admin bypass |
| `TicketFieldAccessTest` | 1 | Non-agent cannot assign via presave |
| `TicketListFilterTest` | 2 | Changed date range filter, pagination (10/page) |
| `TicketBoardFilterTest` | 1 | Assigned tickets within default date range |
| `TicketCommentTest` | 2 | Comment sort order, pagination offset |
| `SupportProjectFlowTest` | 3 | Login destinations, route allowlists, anonymous redirects |
| `SupportTicketBreadcrumbTest` | 3 | Edit, customer view, account breadcrumbs |
| `SupportUserProfileTest` | 2 | Customer profile build, entity metadata retention |
| `SupportUserListTest` | 2 | User listing filters and pagination |

## Functional (Browser) Tests

| Class | Methods | Coverage |
|-------|---------|----------|
| `TicketCommentLoadMoreAjaxTest` | 2 | AJAX load-more JSON commands; load-more link on ticket detail page |

Requires the site base URL configured in `phpunit.xml` (`SIMPLETEST_BASE_URL`). Uses Drupal's internal HTTP client via `BrowserTestBase` (no ChromeDriver).

## FunctionalJavascript Tests

| Class | Methods | Coverage |
|-------|---------|----------|
| `TicketDetailAjaxJavascriptTest` | 2 | Click "Load more comments" via AJAX; status picker AJAX update |

Requires ChromeDriver at `http://localhost:4444`. Run separately with `--group javascript`.

## Edge Case Tests

- Invalid transition via service and entity presave
- Unassigned ticket status change blocked
- Terminal state empty transitions
- Cross-customer access denial
- Entity autocomplete route allowed for agents
- Date range boundary on listing and board
- AJAX load-more reveals next comment batch without full page reload

## Tests Not Covered (and why)

- **Concurrent edit conflicts** — Out of scope; Drupal last-save-wins applies
- **Performance/load tests** — Not required for assessment scope
- **Assignment autocomplete UI** — Covered by kernel flow test for route allowlist; browser interaction not yet automated

## Running Tests

PHPUnit configuration lives in [`supportdesk/phpunit.xml`](supportdesk/phpunit.xml). Run tests from the **repository root** (`ai-practical-assessment/`); DDEV `working_dir` is set to `supportdesk/`. Kernel and browser test bases read `SIMPLETEST_DB` and `SIMPLETEST_BASE_URL` from that file — legacy environment variable names retained by Drupal core, not the removed SimpleTest framework.

### All kernel and unit tests (default CI)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel"
```

### Functional browser tests (AJAX HTTP + page assertions)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional"
```

### FunctionalJavascript tests (requires ChromeDriver on port 4444)

```bash
# Start ChromeDriver in DDEV or host, then:
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional-javascript --group javascript"
```

### Full module suite

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml"
```

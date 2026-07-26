# Test Strategy

## Framework

All tests use **PHPUnit 11** via `drupal/core-dev`. Drupal's legacy SimpleTest framework was removed from core; kernel tests extend PHPUnit-based Drupal test base classes.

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

## Edge Case Tests

- Invalid transition via service and entity presave
- Unassigned ticket status change blocked
- Terminal state empty transitions
- Cross-customer access denial
- Entity autocomplete route allowed for agents
- Date range boundary on listing and board

## Tests Not Covered (and why)

- **Browser/functional AJAX tests** — Comment load-more and inline status forms are tested manually; automated `BrowserTestBase` suite not committed in this submission
- **FunctionalJavascript tests** — Would require ChromeDriver; out of scope for default test run
- **Concurrent edit conflicts** — Out of scope; Drupal last-save-wins applies
- **Performance/load tests** — Not required for assessment scope
- **Assignment autocomplete UI** — Covered by kernel flow test for route allowlist; browser interaction not automated

## Running Tests

PHPUnit configuration lives in [`supportdesk/phpunit.xml`](supportdesk/phpunit.xml). Run tests from the **repository root** (`ai-practical-assessment/`); DDEV `working_dir` is set to `supportdesk/`. Kernel test bases read `SIMPLETEST_DB` and `SIMPLETEST_BASE_URL` from that file — legacy environment variable names retained by Drupal core.

### Unit tests only

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit"
```

### All kernel and unit tests (default)

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel"
```

### Full module suite

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml"
```

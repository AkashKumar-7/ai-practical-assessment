# Acceptance Criteria

## Core

- [x] A user can create a ticket via the UI (`/ticket/create`)
- [x] A user can view all tickets from the database (`/ticket-listing` for admin/agent; `/ticket/my-requests` for customer)
- [x] A user can open a ticket detail view (`/ticket/{id}`)
- [x] A user can update ticket fields and reassign (`/ticket/{id}/edit`, inline assignment form)
- [x] A user can add comments (`/ticket/{id}`)
- [x] Status changes only through valid transitions; invalid ones rejected
- [x] Keyword search and status filter work on list page
- [x] Data remains available after `ddev restart`
- [x] Backend validation prevents invalid records (empty title, etc.)
- [x] No secrets committed to the repo
- [x] State-machine integration tests pass

## Validation

- [x] Required fields (title, description) enforced on server
- [x] Invalid status transitions throw `InvalidStatusTransitionException` / `EntityStorageException`
- [x] Form errors displayed for validation failures
- [x] Unassigned tickets cannot change status

## Error Handling

- [x] 403 for unauthorized ticket access
- [x] Messenger warnings/errors for failed transitions
- [x] Empty list shows friendly message

## Stretch

- [x] Role-based login redirects and route firewall
- [x] Priority and date range filters on listing and board
- [x] Pagination (10 tickets per page) on listing
- [x] Agent My Board (`/ticket/board`) — assigned tickets only
- [x] Customer board with search filters (`/ticket/my-requests`)
- [x] Admin KPI dashboard (`/ticket/admin-dashboard`)
- [x] Comments load-more via AJAX with count label
- [x] Processed HTML description on ticket detail
- [x] Configurable workflow at `/support/workflow` (YAML transitions)
- [x] Configurable date/time formats and delete warning message
- [x] Story points field with role-based access
- [x] Custom All Users listing at `/support/users`
- [x] Drupal 11 PHPDoc standards applied across module (`drupal-code-comment-rules`)

## Testing

- [x] `TicketStateMachineTest` — 6 methods pass
- [x] `TicketAccessTest` — 8 methods pass
- [x] `SupportTicketStateMachineUnitTest` passes
- [x] `SupportTicketDateFormatterTest` — 4 unit methods pass
- [x] Filter, board, comment, flow, breadcrumb, profile, user list kernel tests pass (41 total with functional)
- [x] Functional browser tests for AJAX comment load-more pass (`TicketCommentLoadMoreAjaxTest`)
- [x] FunctionalJavascript tests for AJAX UI (`TicketDetailAjaxJavascriptTest` — requires ChromeDriver)
- [x] PHPUnit project config at `phpunit.xml`

## Documentation

- [x] README setup instructions work from scratch
- [x] Database seed documented in `database/setup-notes.md`
- [x] Schema location documented in `database/schema-or-migrations/README.md`
- [x] AI prompt history in `ai-prompts/` (planning, design, implementation, testing, debugging, code-review, documentation)
- [x] Reflection and PR description complete
- [x] README documents structure mapping to submission template

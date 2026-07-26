# PR Description

## Summary

Implements Support Ticket Management as a custom Drupal 11 module inside the `supportdesk/` application directory. The submission includes enforced status workflow, role-based portal UI, comments with AJAX load-more, search/filter/pagination, workflow and display settings, custom user listing, and **44 automated PHPUnit tests** (unit + kernel).

Repository layout follows the assessment template: DDEV and submission docs at repo root; Drupal app under `supportdesk/`.

## Commit History

| # | Commit | Description |
|---|--------|-------------|
| 1 | `23d27be` | Project scaffold with DDEV and Drupal 11 `supportdesk/` application layout |
| 2 | `71497e6` | Requirements, design, and planning submission artifacts |
| 3 | `9c61857` | `support_tickets` core entities, state machine, workflow config, and install seed data |
| 4 | `4e9e67c` | Role-based portal flow, route firewall, and ticket access rules |
| 5 | `25dfd80` | Ticket listing, detail view, comments, and inline AJAX portal UI |
| 6 | `7dc1775` | Agent board, customer requests, admin dashboard, and support admin tools |
| 7 | `de4f11d` | PHPUnit test suites and test strategy/results documentation |
| 8 | `2c57ab4` | AI prompt history, tool workflow, and final submission documentation |

## Features Implemented

### Core

- Create, list, view, edit tickets
- Status state machine (open → in_progress → resolved → closed, with cancellation)
- Comments on ticket detail with load-more AJAX
- Keyword search, status/priority/date filters, pagination (10/page)
- Backend validation and error handling
- Seeded roles, users, and **10 sample tickets**

### Stretch

- Role-based login redirects and route firewall (`SupportProjectFlowService`)
- Agent My Board (`/ticket/board`) — assigned tickets, card UI, date filters
- Customer board (`/ticket/my-requests`) — search filters, card UI
- Admin KPI dashboard (`/ticket/admin-dashboard`)
- Workflow and display settings at `/support/workflow` (YAML workflow, date formats, delete warning)
- Custom All Users listing at `/support/users`
- Story points field (0–10) with inline AJAX form
- Customer delete on open unassigned tickets (view page only)
- Custom user profile UI and breadcrumb navigation
- Processed HTML description rendering on ticket detail

## Technical Changes

- **Application root:** `supportdesk/` (Composer root + `web/` docroot)
- **Module:** `supportdesk/web/modules/custom/support_tickets`
- **Entities:** `support_ticket`, `support_ticket_comment`
- **Services:** `SupportTicketStateMachine`, `TicketManager`, `WorkflowConfigService`, `SupportProjectFlowService`, `TicketDetailPartialBuilder`, `TicketCommentAjaxHandler`, `TicketInlineAjaxHandler`, `SupportUserProfileBuilder`, `SupportUserManager`, `SupportTicketDateFormatter`
- **Event subscriber:** `SupportRouteAccessSubscriber` (role route firewall)
- **SDC components:** `ticket-badge`, `ticket-card`
- **OOP hooks:** `SupportTicketHooks`, `SupportTicketAuthHooks`, `SupportTicketPageHooks`, `SupportTicketUserHooks`, `SupportTicketMenuHooks`, `SupportTicketHelpHooks`
- **PHPUnit config:** `supportdesk/phpunit.xml`
- **PHPDoc:** Drupal 11 commenting standards per `.cursor/rules/drupal-code-comment-rules.mdc`
- **Tests:** 12 classes (2 unit, 10 kernel), 44 tests, 365 assertions

## Database Changes

- Tables created via Entity API on module install
- Seed data in `support_tickets.install` (roles, 5 demo users, 10 tickets with comments on in-progress samples)
- Post-update hooks for config and permission migrations
- Install hook refactored to install/uninstall + post_update only

## Testing Done

Verified on a **fresh clone** from GitHub (July 22, 2026):

```bash
git clone <repository-url> ai-practical-assessment
cd ai-practical-assessment
ddev start
ddev composer install
ddev drush site:install standard --site-name="Supportdesk" --account-name=admin --account-pass=admin -y
ddev drush en support_tickets -y
ddev drush cr
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel"
```

**Result:** `OK (44 tests, 365 assertions)`

- `SupportTicketStateMachineUnitTest`, `SupportTicketDateFormatterTest`
- `TicketStateMachineTest`, `TicketAccessTest`, `TicketFieldAccessTest`
- `TicketListFilterTest`, `TicketBoardFilterTest`, `TicketCommentTest`
- `SupportProjectFlowTest`, `SupportTicketBreadcrumbTest`, `SupportUserProfileTest`, `SupportUserListTest`

See [test-results.md](test-results.md) and [test-strategy.md](test-strategy.md).

## AI Usage Summary

Cursor with persistent `.cursor/rules/developer-guidlines.mdc` and `drupal-code-comment-rules.mdc`. Full prompt history in `ai-prompts/`. AI scaffolding corrected for OOP hooks (rejected non-core EventSubscriber), DI compliance, `processed_text` instead of `|raw`, Drupal 11 date formatting service, entity autocomplete route allowlisting, and PHPDoc standards.

## Screenshots / Demo Notes

1. Login as `customer1` / `demo1234` → `/ticket/my-requests`
2. Login as `agent1` / `demo1234` → `/ticket/board`
3. Login as `support_admin` / `demo1234` → `/ticket/admin-dashboard`
4. Admin: `/support/users` for user listing; `/support/workflow` for settings
5. Agent: `/ticket-listing` for full list with filters and pagination
6. Any role with access: `/ticket/{id}` for detail with inline forms

## Known Limitations

- No email notifications on status change
- No concurrent edit locking
- Comment @mentions not implemented
- Browser/functional PHPUnit tests not included; AJAX flows verified manually

## Future Improvements

- Activity log entity
- Email notifications via Queue API
- REST API export for integrations
- Functional and FunctionalJavascript PHPUnit suites with ChromeDriver in CI

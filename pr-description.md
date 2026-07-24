# PR Description

## Summary

Implements Support Ticket Management as a custom Drupal 11 module with enforced status workflow, role-based portal UI, comments with AJAX load-more, search/filter/pagination, workflow and display settings, custom user listing, and 41 automated PHPUnit tests.

## Features Implemented

### Core

- Create, list, view, edit tickets
- Status state machine (open → in_progress → resolved → closed, with cancellation)
- Comments on ticket detail with load-more AJAX
- Keyword search, status/priority/date filters, pagination (10/page)
- Backend validation and error handling
- Seeded roles, users, and 7 sample tickets

### Stretch

- Role-based login redirects and route firewall (`SupportProjectFlowService`)
- Agent My Board (`/ticket/board`) — assigned tickets, card UI, date filters
- Customer board (`/ticket/my-requests`) — search filters, card UI
- Admin KPI dashboard (`/ticket/admin-dashboard`)
- Workflow and display settings at `/support/workflow` (YAML workflow, date formats, delete warning)
- Custom All Users listing at `/support/users`
- Story points field (0–10) with inline AJAX form
- Custom user profile UI and breadcrumb navigation
- Processed HTML description rendering on ticket detail

## Technical Changes

- New module: `web/modules/custom/support_tickets`
- Content entities: `support_ticket`, `support_ticket_comment`
- Services: `SupportTicketStateMachine`, `TicketManager`, `WorkflowConfigService`, `SupportProjectFlowService`, `TicketDetailPartialBuilder`, `TicketCommentAjaxHandler`, `TicketInlineAjaxHandler`, `SupportUserProfileBuilder`, `SupportUserManager`, `SupportTicketDateFormatter`
- Event subscriber: `SupportRouteAccessSubscriber` (role route firewall)
- SDC components: `ticket-badge`, `ticket-card`
- OOP hooks: `SupportTicketHooks`, `SupportTicketAuthHooks`, `SupportTicketPageHooks`, `SupportTicketUserHooks`, `SupportTicketMenuHooks`
- PHPUnit config: `phpunit.xml` at project root
- PHPDoc: Drupal 11 commenting standards per `.cursor/rules/drupal-code-comment-rules.mdc`
- Tests: 14 classes (2 unit, 11 kernel, 1 functional), 41 methods, 329 assertions (functional suite)

## Database Changes

- Tables created via Entity API on module install
- Seed data in `support_tickets.install` (roles, 5 users, 7 tickets)
- Post-update hooks for config and permission migrations
- Install hook refactored to install/uninstall + post_update only

## Testing Done

```bash
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel,support_tickets-functional"
```

- `SupportTicketStateMachineUnitTest`, `SupportTicketDateFormatterTest`
- `TicketStateMachineTest`, `TicketAccessTest`, `TicketFieldAccessTest`
- `TicketListFilterTest`, `TicketBoardFilterTest`, `TicketCommentTest`
- `SupportProjectFlowTest`, `SupportTicketBreadcrumbTest`, `SupportUserProfileTest`, `SupportUserListTest`
- `TicketCommentLoadMoreAjaxTest` (functional)

## AI Usage Summary

Cursor with persistent `.cursor/rules/developer-guidlines.mdc` and `drupal-code-comment-rules.mdc`. Full prompt history in `ai-prompts/`. AI scaffolding corrected for OOP hooks, DI compliance, Drupal 11 date formatting service, entity autocomplete route allowlisting, and PHPDoc standards.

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
- FunctionalJavascript tests require ChromeDriver (not run in default CI command)

## Future Improvements

- Activity log entity
- Email notifications via Queue API
- REST API export for integrations
- FunctionalJavascript tests in CI with ChromeDriver

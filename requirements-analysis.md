# Requirement Analysis

## Selected Project Option

Support Ticket Management System — custom Drupal 11 module on DDEV (`supportdesk`).

## My Understanding (in your own words)

Internal users need a small application to create support tickets, assign them, discuss via comments, and progress them through a strict lifecycle (open → in progress → resolved → closed, with cancellation paths). Data must persist in a database, invalid input must be rejected server-side, and invalid status transitions must be blocked by the backend — not just hidden in the UI.

Users are pre-seeded; no user-management UI is required for core scope. Stretch features add role-based portal pages, filters, pagination, and admin/agent/customer-specific views.

## Functional Requirements

### Core (Mandatory) — Implemented

1. Create tickets (title, description, priority) — `/ticket/create`
2. List tickets from database — `/ticket-listing` (admin/agent), `/ticket/my-requests` (customer)
3. View ticket detail — `/ticket/{id}`
4. Update ticket fields and reassign — `/ticket/{id}/edit`, inline assignment form
5. Change status only through valid state machine transitions — inline status form + presave hook
6. Add comments to tickets — comment form on detail; load-more AJAX
7. Keyword search and filter by status — listing, board, and customer board filters
8. Data persists across restarts — MariaDB via DDEV
9. Backend validation for required fields — forms + entity presave
10. Meaningful error states in UI — messenger, 403, form errors

### State Machine

| From | Allowed To |
|------|------------|
| open | in_progress, cancelled |
| in_progress | resolved, cancelled |
| resolved | closed |
| closed | terminal |
| cancelled | terminal |

Unassigned tickets cannot transition status until assigned to an agent.

### Stretch — Implemented

- Role-based authentication, login redirects, route firewall (`SupportProjectFlowService`)
- Agent My Board (`/ticket/board`) — assigned tickets, card UI, date filters
- Customer board (`/ticket/my-requests`) — search filters, card UI
- Admin KPI dashboard (`/ticket/admin-dashboard`)
- Filter by priority and date range; pagination (10/page) on listing
- Configurable workflow at `/support/workflow` (YAML transitions, date formats, delete warning)
- Custom All Users listing at `/support/users` for support admins
- Story points field (0–10) with role-based access
- Admin force-status bypass via workflow service
- User profile UI, breadcrumb navigation
- Unit + kernel + functional tests (41 total with PHPUnit)

## Non-Functional Requirements

- Drupal 11 coding standards and OOP hooks
- Constructor injection (no `\Drupal::` in classes)
- Entity API only (no raw SQL)
- Kernel and unit tests for state machine rules
- PHPUnit 11 as sole test framework (SimpleTest removed from Drupal core)
- No secrets in repository
- Incremental git history with documentation artifacts

## Assumptions

1. Drupal core user system satisfies the "User" entity requirement
2. Demo passwords (`demo1234`) are acceptable for local development only
3. "Keyword search" covers title and description fields
4. Agents can edit tickets assigned to them; admins can edit all
5. Customers can only view and comment on tickets they created
6. Application code lives in `web/modules/custom/support_tickets/` per Drupal conventions

## Clarifications (questions for a product owner)

1. Should customers see tickets in `resolved` status before an agent closes them? — *Implemented: yes, customers see all statuses on their tickets*
2. Can any agent claim an unassigned ticket, or only specific roles? — *Implemented: agents with assign permission can assign*
3. Is markdown rendering required for descriptions, or plain text is sufficient? — *Implemented: filtered HTML via `processed_text` formatter*

## Edge Cases

1. **Invalid status transition** — open → closed rejected with clear error message
2. **Cross-user access** — customer cannot view another customer's ticket (403)
3. **Empty search results** — show empty state, not error
4. **Unassigned ticket** — display "Unassigned"; status change blocked until assigned
5. **Ticket with no comments** — detail view still renders correctly
6. **Concurrent status change** — last save wins; invalid transition still blocked on save
7. **Deleting ticket** — comments cascade delete
8. **Terminal states** — no further transitions from closed or cancelled
9. **Entity autocomplete blocked** — `system.entity_autocomplete` allowlisted for assignment field
10. **Filter form URLs** — clean GET params without form tokens

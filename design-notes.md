# Design Notes

## Architecture Overview

| Layer | Responsibility |
|-------|----------------|
| Controllers | Thin — build render arrays, delegate to services |
| Forms | Input validation, delegate saves to Entity API |
| Services | Business logic (state machine, ticket queries, date formatting) |
| Entities | Data model and field definitions |
| Hooks | Entity presave validation, cascade delete, page attachments |

## Frontend Design

- Twig templates in `templates/` for list, detail, board, dashboard, customer board, user profile, workflow settings
- SDC components: `ticket-badge`, `ticket-card`
- CSS split into feature libraries: `portal-base`, `ticket-listing`, `ticket-detail`, `ticket-boards`, `admin-pages`, `responsive`
- Role-aware portal UI: customers → `/ticket/my-requests`; agents → `/ticket/board`; admin → `/ticket/admin-dashboard`
- Inline AJAX forms on ticket detail (`js/ticket-inline-forms.js`)
- Comments load-more and sort via AJAX (`TicketCommentAjaxHandler`)

## Backend Design

- `SupportTicketStateMachine` — transition validation
- `WorkflowConfigService` — reads configurable transition matrix
- `TicketManager` — EntityQuery-based search/filter/pagination/comments
- `SupportProjectFlowService` — role-based login redirects and route allowlists
- `SupportRouteAccessSubscriber` — blocks unauthorized routes per role
- `TicketDetailPartialBuilder` — assembles detail page partials (description, comments, inline forms)
- `SupportTicketDateFormatter` — configurable ticket/comment date display and filter normalization
- `SupportUserManager` — support portal user listing queries
- `SupportTicketHooks` — presave validation + comment cascade delete

## Database Design

Content entities with base fields (no config fields). See [data-model.md](data-model.md).

## Validation Strategy

1. **Forms** — required field checks (title, description, comment message)
2. **Entity presave** — status transition validation via state machine
3. **Status form** — only shows allowed transitions; server-side re-validation
4. **Force status** — admin-only bypass with `setForceTransition(TRUE)`

## Error Handling Strategy

- `InvalidStatusTransitionException` on invalid transitions
- Drupal messenger for user-facing success/warning/error messages
- Form API `#required` and `setErrorByName()` for field validation
- Access handlers return 403 for unauthorized access

## Testing Strategy Link

See [test-strategy.md](test-strategy.md).

## Code Documentation

PHPDoc follows `.cursor/rules/drupal-code-comment-rules.mdc`: public methods document `@param`/`@return`; `{@inheritdoc}` on overrides; minimal high-value inline comments only.

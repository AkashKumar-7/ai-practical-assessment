# Data Model

## Entities

### support_ticket (Ticket)

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| id | integer | auto | Primary key |
| uuid | uuid | auto | Drupal UUID |
| title | string(255) | yes | Ticket title |
| description | text_long | yes | Problem description |
| priority | list_string | yes | low, medium, high |
| status | list_string | yes | State machine driven |
| assigned_to | entity_reference(user) | no | Nullable = unassigned |
| story_points | integer | no | 0–10 range |
| uid | entity_reference(user) | yes | Created by |
| created | timestamp | auto | Created at |
| changed | timestamp | auto | Last updated |

### support_ticket_comment (Comment)

| Field | Type | Required | Notes |
|-------|------|----------|-------|
| id | integer | auto | Primary key |
| uuid | uuid | auto | Drupal UUID |
| ticket_id | entity_reference(support_ticket) | yes | Cascade delete on ticket removal |
| message | text_long | yes | Comment body |
| uid | entity_reference(user) | yes | Author |
| created | timestamp | auto | Created at |

### user (Drupal Core)

Seeded only — custom listing at `/support/users` for support admins. Roles: `support_customer`, `support_agent`, `support_admin`.

## Relationships

```mermaid
erDiagram
  USER ||--o{ SUPPORT_TICKET : creates
  USER ||--o{ SUPPORT_TICKET : assigned_to
  SUPPORT_TICKET ||--o{ SUPPORT_TICKET_COMMENT : has
  USER ||--o{ SUPPORT_TICKET_COMMENT : authors
```

## State Machine

See `SupportTicketStateMachine` service and `support_tickets.workflow` config.

## Configuration

| Config | Purpose |
|--------|---------|
| `support_tickets.settings` | Ticket/comment date formats, delete warning message |
| `support_tickets.workflow` | Configurable transition matrix (YAML) |

## Schema Location

Entity tables are created by the Entity API on module install. See [database/schema-or-migrations/README.md](database/schema-or-migrations/README.md).

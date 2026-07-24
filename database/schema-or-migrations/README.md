# Schema and Migrations

This Drupal project does not use standalone SQL migration files. Schema is managed by the Entity API.

## Where schema is defined

| Artifact | Location | Purpose |
|----------|----------|---------|
| Entity definitions | `supportdesk/web/modules/custom/support_tickets/src/Entity/` | Base fields and entity keys |
| Install hook | `supportdesk/web/modules/custom/support_tickets/support_tickets.install` | Roles, permissions, seed data |
| Post-update hooks | `supportdesk/web/modules/custom/support_tickets/support_tickets.post_update.php` | Config and schema migrations |
| Default config | `supportdesk/web/modules/custom/support_tickets/config/install/` | Workflow and settings defaults |

## Tables created on install

- `support_ticket`
- `support_ticket_comment`

See [../setup-notes.md](../setup-notes.md) for setup and seed data details.

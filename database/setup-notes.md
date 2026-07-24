# Database Setup Notes

## Overview

The Support Ticket Management module uses Drupal content entities. Database tables are created automatically when the module is enabled.

The Drupal application lives in [`supportdesk/`](../supportdesk/). Run all DDEV and Drush commands from the **repository root** (`ai-practical-assessment/`).

## Schema and Migrations

Entity schema is defined via the Entity API — not standalone SQL files. See [schema-or-migrations/README.md](schema-or-migrations/README.md).

## Tables

| Table | Entity |
|-------|--------|
| `support_ticket` | Ticket records |
| `support_ticket_comment` | Comment records |

## Setup Steps

```bash
# From repository root (ai-practical-assessment/)
cd ai-practical-assessment
ddev start
ddev composer install

# First-time Drupal install only (skip if site already exists)
ddev drush site:install standard --site-name="Supportdesk" -y

ddev drush en support_tickets -y
ddev drush cr
```

## Seed Data

On module install (`support_tickets_install()`):

### Roles

- `support_customer` — create/view own tickets, add comments
- `support_agent` — view all, edit assigned, transition status, board access
- `support_admin` — full permissions including force status and admin dashboard

### Users

All passwords: `demo1234`

| Username | Email | Role |
|----------|-------|------|
| customer1 | customer1@example.com | support_customer |
| customer2 | customer2@example.com | support_customer |
| agent1 | agent1@example.com | support_agent |
| agent2 | agent2@example.com | support_agent |
| support_admin | admin@example.com | support_admin |

### Sample Tickets

10 tickets seeded across all statuses (open, in_progress, resolved, closed, cancelled). In-progress tickets include sample comments (up to 10 comments on high-priority agent2 tickets).

## Uninstall

```bash
ddev drush pmu support_tickets -y
```

On uninstall the module:

- Purges all ticket and comment entities automatically (via uninstall validator)
- Removes demo users (`customer1`, `customer2`, `agent1`, `agent2`, `support_admin`)
- Removes support roles (`support_customer`, `support_agent`, `support_admin`)
- Restores the previous site front page
- Deletes module config and restores site front page

See [schema-or-migrations/README.md](schema-or-migrations/README.md) for where schema and post-update hooks are defined.

Reinstall with `ddev drush en support_tickets -y` to seed fresh demo data again.

## Persistence

Data is stored in MariaDB via DDEV and survives container restarts (`ddev restart`).

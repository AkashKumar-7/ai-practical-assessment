# Support Tickets

Provides a role-based support ticket portal with enforced status workflow,
comments, search and filtering, and AJAX inline forms on ticket detail pages.

## Table of contents

- [Introduction](#introduction)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Maintainers](#maintainers)

## Introduction

The Support Tickets module adds two content entities:

- **Support ticket** — title, description, priority, status, assignee, story
  points, and audit timestamps.
- **Support ticket comment** — message attached to a ticket.

Business rules are enforced in services and entity hooks:

- Status changes follow a configurable workflow matrix.
- Unassigned tickets cannot change status until assigned to an agent.
- Customers may view and comment on their own tickets only.
- Customers may delete their own tickets when the ticket is open and unassigned.
- Agents and administrators have broader list, board, and assignment access.

Portal features include:

- Role-based login redirects and a route firewall for support users.
- Ticket listing with keyword search, filters, date range, and pagination.
- Agent **My Board** and customer **My Requests** card views.
- Admin KPI dashboard, custom **All Users** listing, and **Workflow**
  settings page.
- Ticket detail with processed HTML description, sortable comments, load-more
  AJAX, and inline status, assignment, and story points forms.

## Requirements

This module requires the following Drupal core extensions (declared in
`support_tickets.info.yml`):

- User (`drupal:user`)
- Filter (`drupal:filter`)
- Editor (`drupal:editor`)
- CKEditor 5 (`drupal:ckeditor5`)
- Text (`drupal:text`)
- File (`drupal:file`)

Drupal **11** or later is required (`core_version_requirement: ^11`).

For automated tests, install development dependencies from the repository root:

```bash
# From ai-practical-assessment/ (repository root)
ddev composer require --dev drupal/core-dev
```

No contributed modules are required.

## Installation

Install the module using the [standard Drupal module installation
process](https://www.drupal.org/docs/extending-drupal/installing-modules).

### Enable with Drush

From the repository root (`ai-practical-assessment/`):

```bash
ddev drush en support_tickets -y
ddev drush cr
```

### Enable in the UI

1. Go to **Extend** (`/admin/modules`).
2. Enable **Support Tickets**.
3. Clear caches if prompted.

### What happens on install

The install hook (`support_tickets.install`) automatically:

1. Creates entity database tables via the Entity API.
2. Creates support roles: `support_customer`, `support_agent`,
   `support_admin`.
3. Grants permissions to each role.
4. Seeds five demo users and ten sample tickets with comments.
5. Imports default workflow and display settings config.

See the project [database/setup-notes.md](../../../../../database/setup-notes.md)
for seed data details.

### Uninstall

```bash
ddev drush pmu support_tickets -y
```

The uninstall validator purges ticket and comment entities, removes demo users
and support roles, and restores the previous front page setting.

## Configuration

### Permissions

Assign permissions at **People » Permissions**
(`/admin/people/permissions/module/support_tickets`).

| Permission | Typical role |
|------------|--------------|
| Create support tickets | Customer, Agent, Admin |
| View own support tickets | Customer |
| Delete own open unassigned support tickets | Customer |
| View all support tickets | Agent, Admin |
| Edit / assign / transition tickets | Agent, Admin |
| Add ticket comments | Customer, Agent, Admin |
| Access support ticket board | Agent |
| Access support ticket admin dashboard | Admin |
| Access support users list | Admin |
| Administer support tickets | Admin |
| Delete support tickets | Admin |

The module also configures a **route firewall** for users with support roles.
They are limited to portal routes plus a shared allowlist of core routes (login,
profile, autocomplete, AJAX, and text format endpoints).

### Workflow settings

Administrators configure the module at **Workflow** (`/support/workflow`).

This page includes:

- **Workflow transitions** — YAML editor for the status transition matrix
  (`support_tickets.workflow` config).
- **Ticket date/time formats** — PHP date format strings for list and detail
  views.
- **Comment date/time formats** — separate date and time format fields.
- **Delete warning message** — text shown on the ticket delete confirmation
  form.

Default transitions:

| From | Allowed to |
|------|------------|
| open | in_progress, cancelled |
| in_progress | resolved, cancelled |
| resolved | closed |
| closed | *(terminal)* |
| cancelled | *(terminal)* |

### Display settings config

Default values ship in `config/install/support_tickets.settings.yml` and can
be changed on the Workflow settings page. Config keys:

- `date_format`, `date_time_format`
- `comment_date_format`, `comment_time_format`
- `delete_warning_message`

## Usage

### Demo accounts

After install, log in with these seeded accounts (local development only):

| Username | Role | Password | Landing page |
|----------|------|----------|--------------|
| customer1 | Customer | demo1234 | `/ticket/my-requests` |
| agent1 | Agent | demo1234 | `/ticket/board` |
| support_admin | Admin | demo1234 | `/ticket/admin-dashboard` |

### Routes by role

| Path | Description | Access |
|------|-------------|--------|
| `/ticket/my-requests` | Customer ticket board | `view own support tickets` |
| `/ticket/board` | Agent assigned-ticket board | `access support ticket board` |
| `/ticket-listing` | Full ticket table with filters | `view all support tickets` |
| `/ticket/create` | Create ticket form | `create support tickets` |
| `/ticket/{id}` | Ticket detail and comments | Entity view access |
| `/ticket/{id}/edit` | Edit ticket | Entity update access |
| `/ticket/{id}/delete` | Delete ticket | Entity delete access |
| `/ticket/admin-dashboard` | Admin KPI dashboard | `access support ticket admin dashboard` |
| `/support/users` | Support user listing | `access support users list` |
| `/support/workflow` | Workflow and display settings | `administer support tickets` |

### Ticket detail

On `/ticket/{id}`, users with permission see:

- Processed HTML description (filtered text, not raw markup).
- Comment form, sort control, and load-more AJAX (5 comments per batch).
- Inline AJAX forms for status, assignment, and story points (role-dependent).

### Navigation menus

Role-specific items are added to the **Main navigation** menu:

- **Admin** — Dashboard, Support Tickets, All Users, Workflow
- **Agent** — My Board, Support Tickets
- **Customer** — My Requests

## Testing

Tests live in `tests/` and use **PHPUnit 11** (not the removed SimpleTest
framework).

From the **application root** (`supportdesk/`, where `phpunit.xml` is located):

```bash
# Unit tests
./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit

# Kernel + unit
./vendor/bin/phpunit -c phpunit.xml \
  --testsuite support_tickets-unit,support_tickets-kernel

# Functional browser tests (AJAX load-more)
./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional
```

FunctionalJavascript tests (`TicketDetailAjaxJavascriptTest`) require
ChromeDriver on port 4444 and are run separately with the
`support_tickets-functional-javascript` test suite.

See the project [test-strategy.md](../../../../../test-strategy.md) and
[test-results.md](../../../../../test-results.md) for coverage details.

## Troubleshooting

### Stale component paths (`title.twig` not found)

After moving the Drupal app into `supportdesk/`, cached SDC component paths may still point at `/var/www/html/web/`. Clear caches from the repository root:

```bash
ddev drush cr
ddev exec "rm -rf web/sites/default/files/php/twig/*"
```

### "Too few arguments" service errors

If you see `ArgumentCountError` for `SupportProjectFlowService` or similar
services after upgrading the module, rebuild the container:

```bash
ddev drush cr
```

Ensure `support_tickets.services.yml` lists all constructor dependencies for
each service.

### Assignment autocomplete returns 403

The route `system.entity_autocomplete` must be allowlisted for support agents.
This is configured in `SupportProjectFlowService::SHARED_AUTHENTICATED_ROUTES`.
If assignment search fails, clear caches and confirm the module is up to date.

### Status change blocked

Tickets must be **assigned to an agent** before status can change, unless the
user has the **Administer support tickets** permission (admin bypass).

### Empty comment list after sort

Comment sort uses AJAX to refresh the list in place. Ensure JavaScript is
enabled and the `support_tickets/ticket-inline-forms` library loads on the
detail page.

## Maintainers

- Akash Kumar — Senior Drupal developer (assessment submission, July 2026)

For project-level setup (DDEV, Composer, submission artifacts), see the
repository [README.md](../../../../../README.md).

# AI Practical Assessment — Support Ticket Management System

Submission repository for a Drupal 11 **Support Ticket Management** project. Assessment artifacts (requirements, design, tests, AI prompts) live at this repository root. The runnable Drupal application is in the [`supportdesk/`](supportdesk/) subdirectory.

## Requirements

- [DDEV](https://ddev.readthedocs.io/) v1.22+
- Docker

## Quick Start

Run all commands from the **repository root** (`ai-practical-assessment/`), not from `supportdesk/`.

```bash
# 1. Clone and enter the repository
git clone <repository-url> ai-practical-assessment
cd ai-practical-assessment

# 2. Start DDEV (project name: supportdesk)
ddev start

# 3. Install PHP dependencies (Composer root: supportdesk/)
ddev composer install

# 4. Install Drupal site (first-time setup only — skip if already installed)
ddev drush site:install standard \
  --site-name="Supportdesk" \
  --account-name=admin \
  --account-pass=admin \
  -y

# 5. Enable the support tickets module (seeds roles, users, and sample tickets)
ddev drush en support_tickets -y

# 6. Clear caches
ddev drush cr
```

Open **https://supportdesk.ddev.site** and log in with a demo account (see below). Each role is redirected to its portal landing page.

### Already have a running site?

If Drupal is already installed in this environment, steps 4 is not needed:

```bash
cd ai-practical-assessment
ddev start
ddev composer install
ddev drush en support_tickets -y
ddev drush cr
```

## Demo Accounts

Password for all demo accounts: `demo1234`

| Username | Role | Landing page |
|----------|------|--------------|
| `customer1` | Customer | `/ticket/my-requests` |
| `customer2` | Customer | `/ticket/my-requests` |
| `agent1` | Support Agent | `/ticket/board` |
| `agent2` | Support Agent | `/ticket/board` |
| `support_admin` | Administrator | `/ticket/admin-dashboard` |

## Running Tests

PHPUnit configuration lives in [`supportdesk/phpunit.xml`](supportdesk/phpunit.xml). DDEV is configured with `composer_root: supportdesk` and `working_dir: /var/www/html/supportdesk`, so test commands run from the repository root:

```bash
# Unit tests only
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit"

# Kernel + unit tests
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit,support_tickets-kernel"

# Functional browser tests (AJAX load-more)
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional"

# FunctionalJavascript tests (requires ChromeDriver on port 4444)
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-functional-javascript --group javascript"
```

See [test-results.md](test-results.md) and [test-strategy.md](test-strategy.md) for suite details.

## Key Routes

| Path | Description |
|------|-------------|
| `/ticket-listing` | Admin/agent ticket list with search, filters, pagination |
| `/ticket/create` | Create a new ticket |
| `/ticket/{id}` | Ticket detail, comments, inline status/assignment forms |
| `/ticket/{id}/edit` | Edit ticket fields |
| `/ticket/{id}/comments/load-more` | AJAX load more comments |
| `/ticket/board` | Agent My Board (assigned tickets) |
| `/ticket/my-requests` | Customer ticket board with search filters |
| `/ticket/admin-dashboard` | Admin KPI dashboard |
| `/support/users` | Support admin user listing with filters and bulk actions |
| `/support/workflow` | Workflow and portal display settings (support admin) |

## Database

Entity tables are created automatically when the module is enabled. Seed data is loaded via `support_tickets.install`. See [database/setup-notes.md](database/setup-notes.md).

## Repository Structure

This submission follows [tool-specific/cursor-workflow/business-requirement/repository-structure.md](tool-specific/cursor-workflow/business-requirement/repository-structure.md):

```
ai-practical-assessment/          # Repository root (run DDEV from here)
├── README.md
├── candidate-info.md
├── tool-workflow.md
├── requirements-analysis.md
├── acceptance-criteria.md
├── implementation-plan.md
├── design-notes.md
├── data-model.md
├── ui-flow.md
├── test-strategy.md
├── test-results.md
├── debugging-notes.md
├── code-review-notes.md
├── review-fixes.md
├── pr-description.md
├── reflection.md
├── final-ai-usage-summary.md
├── .ddev/                        # DDEV config (docroot: supportdesk/web)
├── supportdesk/                  # Drupal 11 application
│   ├── composer.json
│   ├── phpunit.xml
│   └── web/modules/custom/support_tickets/
├── database/
│   ├── schema-or-migrations/
│   ├── seed-data/
│   └── setup-notes.md
├── ai-prompts/
└── tool-specific/
    └── cursor-workflow/
```

| Template path | Actual location |
|---------------|-----------------|
| `supportdesk/` | [supportdesk/](supportdesk/) — Drupal app and custom module |
| `src/` | `supportdesk/web/modules/custom/support_tickets/src/` |
| `tests/` | `supportdesk/web/modules/custom/support_tickets/tests/` |
| `database/schema-or-migrations` | [database/schema-or-migrations/README.md](database/schema-or-migrations/README.md) |

## Troubleshooting

### DDEV project root conflict

If `ddev start` reports that project `supportdesk` is registered to a different directory:

```bash
ddev stop --unlist supportdesk
cd /path/to/ai-practical-assessment
ddev start
```

### Service or container errors after moving folders

Rebuild the Drupal container cache:

```bash
ddev drush cr
```

### `title.twig` / component path warnings after folder restructure

If you see a warning like:

```
file_get_contents(/var/www/html/web/core/modules/navigation/components/title/title.twig): Failed to open stream
```

the Drupal **component discovery cache** still references the old docroot (`web/` at repository root). The application now lives in `supportdesk/web/`. Clear all caches:

```bash
ddev drush cr
ddev exec "rm -rf web/sites/default/files/php/twig/*"
```

Then reload the page. The warning should not return.

### Module reinstall (reset demo data)

```bash
ddev drush pmu support_tickets -y
ddev drush en support_tickets -y
ddev drush cr
```

## Project Documentation

- [requirements-analysis.md](requirements-analysis.md)
- [acceptance-criteria.md](acceptance-criteria.md)
- [implementation-plan.md](implementation-plan.md)
- [design-notes.md](design-notes.md)
- [data-model.md](data-model.md)
- [ui-flow.md](ui-flow.md)
- [api-contract.md](api-contract.md)
- [test-strategy.md](test-strategy.md)
- [reflection.md](reflection.md)
- [pr-description.md](pr-description.md)
- [tool-workflow.md](tool-workflow.md)
- [debugging-notes.md](debugging-notes.md)
- [code-review-notes.md](code-review-notes.md)
- [supportdesk/README.md](supportdesk/README.md) — Drupal application quick reference

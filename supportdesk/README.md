# Supportdesk Application

Drupal 11 application for the Support Ticket Management System. This directory is the **Composer root** and **web docroot parent** for the submission repository.

## Location in repository

```
ai-practical-assessment/     ← repository root (run DDEV here)
└── supportdesk/             ← this directory
    ├── composer.json
    ├── phpunit.xml
    ├── vendor/
    └── web/
        └── modules/custom/support_tickets/
```

## Quick commands

Run from the **repository root** (`ai-practical-assessment/`) using DDEV:

```bash
ddev start
ddev composer install
ddev drush en support_tickets -y
ddev drush cr
ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-kernel"
```

DDEV is configured with `composer_root: supportdesk`, `docroot: supportdesk/web`, and `working_dir: /var/www/html/supportdesk` inside the container.

## Layout

| Path | Purpose |
|------|---------|
| `web/modules/custom/support_tickets/` | Custom support tickets module |
| `web/core/` | Drupal core (Composer dependency) |
| `vendor/` | PHP dependencies |
| `phpunit.xml` | PHPUnit configuration for module tests |

See the [repository README](../README.md) for full setup, demo accounts, and submission documentation.

# Tool Workflow

## Primary AI Tool

Cursor IDE with Composer agent

## Persistent Context

- [`.cursor/rules/developer-guidlines.mdc`](.cursor/rules/developer-guidlines.mdc) — always applied
- [`.cursor/rules/drupal-code-comment-rules.mdc`](.cursor/rules/drupal-code-comment-rules.mdc) — PHPDoc and commenting standards
- [tool-specific/cursor-workflow/business-requirement/](tool-specific/cursor-workflow/business-requirement/) — assessment rules, structure, and guidelines (read-only reference)
- [development-plan/](development-plan/) — early planning notes (reference only)

## Workflow

1. **Plan** — Analyze `tool-specific/cursor-workflow/business-requirement/`, create phased plan (`ai-prompts/planning.md`)
2. **Design** — Portal UI, workflow settings, user listing (`ai-prompts/design.md`, `design-notes.md`)
3. **Scaffold** — Submission artifacts at repo root + module skeleton in `supportdesk/web/modules/custom/support_tickets/`
4. **Implement** — Feature-by-feature with cursor rules enforcement
5. **Test** — PHPUnit unit/kernel/functional tests (`supportdesk/phpunit.xml`, `supportdesk/web/modules/custom/support_tickets/tests/`)
6. **Review** — AI-assisted code review (`code-review-notes.md`)
7. **Document** — Update submission artifacts per `tool-specific/cursor-workflow/business-requirement/repository-structure.md` and `submission-rules.md`

## Environment

- DDEV project: `supportdesk`
- Drupal 11.4, PHP 8.3, MariaDB 10.11
- Application module: `supportdesk/web/modules/custom/support_tickets`
- PHPUnit config: `supportdesk/phpunit.xml`

## Submission Artifact Locations

All files listed in `tool-specific/cursor-workflow/business-requirement/repository-structure.md` are at the repository root (or subfolders `supportdesk/`, `ai-prompts/`, `database/`, `tool-specific/`). Application `src/` and `tests/` map to the Drupal module path — see [README.md](README.md#repository-structure).

| Required path | Location in this repo |
|---------------|----------------------|
| `src/` | `supportdesk/web/modules/custom/support_tickets/src/` |
| `tests/` | `supportdesk/web/modules/custom/support_tickets/tests/` |
| `database/schema-or-migrations` | [database/schema-or-migrations/README.md](database/schema-or-migrations/README.md) |
| `database/seed-data` | [database/seed-data/README.md](database/seed-data/README.md) |
| `ai-prompts/design.md` | [ai-prompts/design.md](ai-prompts/design.md) |
| `tool-specific/cursor-workflow/` | [tool-specific/cursor-workflow/README.md](tool-specific/cursor-workflow/README.md) |

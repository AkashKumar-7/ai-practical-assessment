# Final AI Usage Summary

## Overview

AI (Cursor) was used across the full development lifecycle for a Drupal 11 Support Ticket Management module, from initial planning through portal UI iteration, testing, debugging, and documentation.

## Context Provided

1. Business requirements (`business-requirement/`)
2. Development plan blueprint (`development-plan/`)
3. Persistent cursor rules (`.cursor/rules/developer-guidlines.mdc`)
4. Persistent cursor rules (`.cursor/rules/drupal-code-comment-rules.mdc`)

## AI Contributions by Phase

| Phase | AI Contribution | Human Oversight |
|-------|----------------|-----------------|
| Planning | Phased architecture, rubric-aligned strategy | Chose core-first scope |
| Entities | Entity class scaffolding, base fields | Verified against data model |
| State machine | Service design, exception class | Validated transition matrix |
| UI (core) | Controllers, forms, Twig templates | Reviewed access control |
| UI (portal) | Listing filters, board cards, customer board, breadcrumbs | Iterated on layout and filter UX |
| AJAX | Inline forms, comment load-more | Validated security (no raw HTML) |
| Tests | Kernel test boilerplate, browser AJAX tests | Ran and fixed failing tests |
| Review | Found DI violations, wrong hook pattern, route firewall gaps | Applied all fixes |
| Docs | Generated and updated all submission artifacts | Edited for accuracy vs implementation |

## Corrections Made

- Replaced EventSubscriber with OOP `#[Hook]` attributes
- Fixed `\Drupal::` static calls → constructor injection
- Fixed ControllerBase property redeclaration and `dateFormatter()` usage
- Added entity autocomplete to route allowlist
- Used `processed_text` instead of raw HTML in Twig
- Clean GET URLs for filter forms (no form tokens)
- Deferred stretch features per user choice, then implemented in later phases
- Added `drupal-code-comment-rules.mdc` and applied PHPDoc across module
- Created root `phpunit.xml`; corrected SimpleTest → PHPUnit documentation
- Added workflow portal (`/support/workflow`) and All Users listing (`/support/users`)

## Responsible AI

### Principles followed

1. **No secrets in prompts or code** — Demo passwords documented in README only; never pasted API keys, database passwords, or production URLs into AI chats.
2. **Critical review before acceptance** — AI scaffolding was validated against Drupal core patterns and cursor rules before merging.
3. **Reject insecure shortcuts** — Declined `|raw` Twig filter for ticket descriptions; used core `processed_text` formatter instead.
4. **Scope control** — Deferred stretch features when core was not yet validated; avoided over-scoping on AI's first plan.

### Context deliberately withheld from prompts

| Category | What was withheld | Why |
|----------|-----------------|-----|
| **Credentials** | Production/staging passwords, API keys, OAuth client secrets, private keys | Security — AI sessions are not a secrets store; demo password is local-only and documented in README |
| **Production infrastructure** | Real server hostnames, VPN endpoints, firewall rules, internal IP ranges | Irrelevant to local DDEV assessment; reduces accidental leakage if artifacts are shared |
| **Customer data** | Real user emails, support ticket content from live systems | Privacy — assessment uses seeded fictional data only |
| **Unrelated codebases** | Other client projects, proprietary modules, unrelated repositories | Focus — prevents AI from mixing patterns from unrelated stacks |
| **Full Drupal core tree** | Entire `web/core/` contents in every prompt | Efficiency — pointed AI at specific core examples (e.g. `ImageHooks.php`) instead of dumping core |

### Context deliberately included

| Category | What was shared | Why |
|----------|-----------------|-----|
| **Business requirements** | `business-requirement/` folder | Grounds AI in actual scope |
| **Cursor rules** | `.cursor/rules/developer-guidlines.mdc` | Enforces DI, OOP hooks, Entity API |
| **Data model** | Entity fields, state machine matrix | Prevents schema drift |
| **Error messages** | PHPUnit failures, Drush fatal errors, browser 403 traces | Enables targeted debugging |

### Security decisions influenced by AI (and overridden)

| AI suggestion | Decision | Reason |
|---------------|----------|--------|
| Render description with `\|raw` in Twig | **Rejected** | XSS risk — use `processed_text` |
| Add contrib REST module | **Rejected** | Out of scope; Drupal routes sufficient |
| Use `core_event_dispatcher` EventSubscriber | **Rejected** | Module not in core — use `#[Hook]` attributes |
| Merge TicketManager into StateMachine | **Rejected** | Single responsibility violation |

### Demo data handling

- All users seeded with password `demo1234` in `support_tickets.install`
- Password appears only in `README.md` and `database/setup-notes.md`
- No `.env` files or `settings.local.php` secrets committed

## Reusable Assets

- `.cursor/rules/developer-guidlines.mdc`
- `.cursor/rules/drupal-code-comment-rules.mdc`
- `tool-specific/cursor-workflow/README.md`
- `ai-prompts/` organized by lifecycle phase (planning, design, implementation, testing, debugging, code-review, documentation)
- `supportdesk/phpunit.xml` — PHPUnit config for module tests
- Phased implementation plan template
- README structure mapping (`src/`/`tests/` → Drupal module path)

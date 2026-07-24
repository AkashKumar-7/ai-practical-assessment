# Implementation Plan

## Overview

Build `support_tickets` custom Drupal 11 module in phases: entities → state machine → CRUD → list/search → comments → access control → polish → tests → documentation → stretch features.

## Task Breakdown

| Phase | Tasks | Status |
|-------|-------|--------|
| 0 | Git, README, submission docs, AI prompts | Done |
| 1 | Entities, permissions, install/seed | Done |
| 2 | State machine service + kernel tests | Done |
| 3 | Routes, forms, controllers | Done |
| 4 | List, search, filter, date range, pagination, SDC badges | Done |
| 5 | Comments on detail view | Done |
| 6 | Role-based access control | Done |
| 7 | UI polish, cache metadata, portal redesign | Done |
| 8 | Listing filters, pagination, board/customer UI | Done |
| 9 | Comments load-more, inline AJAX forms | Done |
| 10 | Additional tests, code review notes | Done |
| 11 | Reflection, PR description, documentation sync | Done |
| 12 | Stretch: role flow, Kanban, admin dashboard, workflow config | Done |
| 13 | Workflow portal UI, date formatter, All Users listing | Done |
| 14 | PHPUnit config, PHPDoc standards, submission doc sync | Done |

## Milestones

1. Module installs with seed data
2. State machine tests green
3. Full CRUD + comments working in browser
4. All kernel tests pass
5. Submission artifacts complete

## AI Usage Plan

- **Planning:** Cursor with business requirements + development-plan + cursor-rules
- **Implementation:** Cursor rules (`.cursor/rules/developer-guidlines.mdc`) as persistent context
- **Testing:** AI-assisted test case design; validation via PHPUnit 11 (`phpunit.xml`)
- **Review:** AI code review documented in `code-review-notes.md`; PHPDoc per `drupal-code-comment-rules.mdc`
- **Documentation:** AI drafts; human edits for accuracy

## Risks

| Risk | Mitigation |
|------|------------|
| State machine bypassed via direct entity save | Enforce in `entity_presave` hook |
| Shallow AI prompt history | Log prompts incrementally per phase |
| Bulk commits hurt rubric score | Commit per logical feature |
| DDEV not running during CI | Document test commands in README |

## Mitigation

Incremental development with tests after each core feature. Prompt history committed alongside code changes.

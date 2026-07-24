# Cursor Workflow

## Persistent Project Context

Primary rules files:

- [`.cursor/rules/developer-guidlines.mdc`](../../.cursor/rules/developer-guidlines.mdc) — Drupal 11 implementation standards
- [`.cursor/rules/drupal-code-comment-rules.mdc`](../../.cursor/rules/drupal-code-comment-rules.mdc) — PHPDoc and commenting standards

These files are set to `alwaysApply: true` and provide:

- Drupal 11 / PHP 8.3 standards
- Dependency injection requirements
- Entity API over raw SQL
- OOP hooks via PHP attributes
- SDC component guidelines
- Cacheability and security rules
- Testing expectations (PHPUnit 11)
- PHPDoc conventions for public APIs

## How Context Is Reused

1. **Planning** — [business-requirement/](business-requirement/) (rules and guidelines) + [development-plan/](development-plan/) referenced in chat
2. **Design** — Portal UI, workflow settings, user listing documented in `ai-prompts/design.md`
3. **Implementation** — Cursor rules auto-applied to every code generation session; code written to `supportdesk/web/modules/custom/support_tickets/`
4. **Review** — AI asked to review against same rules; findings in `code-review-notes.md`
5. **Testing** — `supportdesk/phpunit.xml`; prompts reference mandatory state machine test tier from [business-requirement/project-requirement.md](business-requirement/project-requirement.md)

## Workflow Phases

| Phase | AI Role | Artifact |
|-------|---------|----------|
| Planning | Architecture and phased breakdown | `ai-prompts/planning.md` |
| Design | Portal UI and settings UX | `ai-prompts/design.md` |
| Implementation | Module code generation | `ai-prompts/implementation.md` |
| Testing | Test case design | `ai-prompts/testing.md` |
| Debugging | Issue investigation | `ai-prompts/debugging.md` |
| Code review | Quality pass | `ai-prompts/code-review.md` |
| Documentation | README and reflection drafts | `ai-prompts/documentation.md` |

## Responsible AI

- Demo passwords documented in README only (not production secrets)
- No API keys or credentials in prompts or code
- AI suggestions reviewed against Drupal core patterns before acceptance
- PHPDoc and security rules enforced via dedicated cursor rule file

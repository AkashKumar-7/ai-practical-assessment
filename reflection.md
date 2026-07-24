# Reflection

## What I Built

A custom Drupal 11 Support Ticket Management module with:

- Two content entities (ticket, comment)
- Enforced status state machine with configurable workflow
- Role-based access with portal UI (customer, agent, admin landing pages)
- CRUD UI with search, filter, date range, pagination
- Agent My Board, customer board, admin dashboard
- Workflow and display settings at `/support/workflow`
- Custom All Users listing at `/support/users`
- Inline AJAX forms (status, assignment, story points)
- Comments with load-more AJAX, sort, and count label
- PHPUnit tests (41 tests, 329 assertions across unit, kernel, functional)
- Full submission documentation and AI prompt history

## How I Used AI (across the lifecycle)

| Phase | AI Role |
|-------|---------|
| Planning | Architecture, phased breakdown, rubric alignment |
| Design | Portal UI, workflow settings page, user listing |
| Implementation | Entity scaffolding, services, forms, controllers, portal UI |
| Testing | Test case design, kernel test structure, PHPUnit config |
| Debugging | Identified wrong hook pattern, DI violations, Drupal 11 API changes |
| Review | DI violations, cache metadata gaps, security (raw HTML), PHPDoc gaps |
| Documentation | Artifact templates, README, reflection, repository structure updates |

## What AI Helped With Most

- Rapid scaffolding of Drupal 11 `#[ContentEntityType]` entities and base fields
- Generating kernel test boilerplate with correct `EntityKernelTestBase` setup
- Portal UI iteration (listing filters, board cards, workflow settings, user listing)
- Creating comprehensive documentation artifacts aligned to rubric
- Applying Drupal 11 PHPDoc standards across the module

## What AI Got Wrong

1. **EventSubscriber pattern** — Suggested `core_event_dispatcher` which isn't in core; corrected to `#[Hook]` attributes
2. **Form constructors** — Generated `\Drupal::` static calls; fixed with proper DI
3. **ControllerBase helpers** — Used `dateFormatter()` which doesn't exist on ControllerBase in Drupal 11
4. **Route firewall** — Blocked core autocomplete route; needed explicit allowlist entry
5. **Over-scoping** — Initial plan included all stretch features in phase 1; user chose core-first
6. **SimpleTest references** — Documentation initially referenced legacy SimpleTest; corrected to PHPUnit-only

## How I Validated AI Output

- Ran PHPUnit after each core feature (41 tests total)
- Cross-checked hook patterns against `web/core/modules/image/src/Hook/ImageHooks.php`
- Reviewed all services/forms against `.cursor/rules/developer-guidlines.mdc` and `drupal-code-comment-rules.mdc`
- Manual verification checklist in `acceptance-criteria.md`
- Browser testing of filter URLs, autocomplete, and AJAX forms
- Functional browser tests for comment load-more AJAX (`TicketCommentLoadMoreAjaxTest`)

## Responsible AI Judgment

I deliberately **did not** paste production credentials, real customer data, or unrelated project code into AI prompts. The assessment uses seeded fictional users only; the demo password is documented in README for local setup.

I **did** provide business requirements, cursor rules, data model, PHPUnit error output, and specific core file references so AI could scaffold idiomatic Drupal 11 code.

I **rejected** AI suggestions that were insecure (`|raw` for HTML), out of scope (contrib REST module), or non-idiomatic (EventSubscriber using non-core package). See `final-ai-usage-summary.md` for the full withheld/included context table.

## What I Would Improve Next

1. Run FunctionalJavascript tests in CI with ChromeDriver
2. Implement comment @mention tagging
3. Add activity log entity for admin dashboard stream
4. Queue-based notifications on status change

## Reusable Workflow

- `.cursor/rules/developer-guidlines.mdc` and `drupal-code-comment-rules.mdc` as persistent context
- Phased implementation with tests after each core feature
- `ai-prompts/` directory organized by lifecycle phase
- `phpunit.xml` at project root for consistent test runs
- Incremental commits per logical feature

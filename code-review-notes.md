# Code Review Notes

## AI-Assisted Review Summary

Reviewed `support_tickets` module against `.cursor/rules/developer-guidlines.mdc` and Drupal 11 best practices across multiple review passes during core implementation and UI iteration.

## My Review Observations

1. **Hook registration** — EventSubscriber referenced non-existent module; replaced with OOP hooks
2. **Dependency injection** — Multiple classes used `\Drupal::` static calls; all fixed
3. **Cache metadata** — List, detail, and board controllers include cache tags/contexts
4. **Access control** — Entity access handler + route-level custom access checks + route firewall
5. **Business logic separation** — State machine in dedicated service, not in forms
6. **Controller patterns** — No property redeclaration on ControllerBase; DateFormatter injected
7. **Security** — Description rendered via `processed_text`, not raw Twig output
8. **Filter forms** — Clean GET URLs without form tokens
9. **PHPDoc** — Public methods missing `@param`/`@return` per Drupal 11 standards
10. **Date handling** — Direct `gmdate`/`strtotime` replaced with `SupportTicketDateFormatter` service

## Changes Made After Review

| Finding | File | Change |
|---------|------|--------|
| Invalid event subscriber | `EventSubscriber/SupportTicketPresaveSubscriber.php` | Deleted; replaced with `Hook/SupportTicketHooks.php` |
| Static service call | `Form/WorkflowConfigForm.php` | Injected `serialization.yaml` |
| Static route match | `Hook/SupportTicketPageHooks.php` | Injected `RouteMatchInterface` |
| Form DI | `Form/TicketForm.php` | Proper ContentEntityForm create() |
| Property redeclaration | `Controller/TicketListController.php` | Removed duplicate properties |
| dateFormatter() missing | `Controller/TicketListController.php` | Injected `DateFormatterInterface` → later `SupportTicketDateFormatter` |
| Autocomplete 403 | `Service/SupportProjectFlowService.php` | Added `system.entity_autocomplete` to allowlist |
| Raw HTML in description | `Service/TicketDetailPartialBuilder.php` | `processed_text` render array |
| Form tokens in URL | `Form/TicketFilterForm.php` | Clean GET URL pattern |
| Missing PHPDoc | `src/` module-wide | Applied `drupal-code-comment-rules.mdc` |
| Install bloat | `support_tickets.install` | Refactored to install/uninstall + post_update |

## Suggestions Rejected (and why)

1. **Add REST API module** — Business requirements satisfied by Drupal routes/forms; adding contrib REST would violate "custom code" approach
2. **Merge TicketManager into StateMachine** — Violates single responsibility; kept separate services
3. **Use procedural hooks in .module for presave** — Cursor rules prefer OOP `#[Hook]` attributes
4. **Use |raw for description** — XSS risk; use core text formatter instead
5. **Add EntityChangedTrait for getChangedTime()** — Unnecessary; direct field access is sufficient

# Review Fixes

## Fix 1: OOP entity hooks

- **Before:** `SupportTicketPresaveSubscriber` using `core_event_dispatcher`
- **After:** `SupportTicketHooks` with `#[Hook('entity_presave')]` and `#[Hook('entity_delete')]`
- **Files:** `src/Hook/SupportTicketHooks.php`, `support_tickets.services.yml`

## Fix 2: Constructor injection in forms

- **Before:** `\Drupal::entityTypeManager()` in `TicketForm`
- **After:** Standard `ContentEntityForm::create()` pattern
- **Files:** `src/Form/TicketForm.php`

## Fix 3: Yaml service injection

- **Before:** `\Drupal::service('serialization.yaml')` in workflow config form
- **After:** Constructor injection of `Yaml` service
- **Files:** `src/Form/WorkflowConfigForm.php`

## Fix 4: Route match injection

- **Before:** `\Drupal::routeMatch()` in page attachments hook
- **After:** Injected `RouteMatchInterface`
- **Files:** `src/Hook/SupportTicketPageHooks.php`

## Fix 5: ControllerBase property redeclaration

- **Before:** `TicketListController` declared `private readonly $currentUser`
- **After:** Removed duplicate properties; use inherited `ControllerBase` methods
- **Files:** `src/Controller/TicketListController.php`, `src/Controller/TicketViewController.php`

## Fix 6: DateFormatter injection (Drupal 11)

- **Before:** `$this->dateFormatter()->format(...)` — method not on ControllerBase
- **After:** Injected `DateFormatterInterface`
- **Files:** `src/Controller/TicketListController.php`, `src/Controller/AdminDashboardController.php`

## Fix 7: Changed timestamp access

- **Before:** `$ticket->getChangedTime()` — method unavailable without EntityChangedTrait
- **After:** `(int) $ticket->get('changed')->value`
- **Files:** `src/Controller/TicketListController.php`

## Fix 8: Entity autocomplete route allowlist

- **Before:** `system.entity_autocomplete` blocked by route firewall — 403 on assign field
- **After:** Added to `SHARED_AUTHENTICATED_ROUTES`
- **Files:** `src/Service/SupportProjectFlowService.php`

## Fix 9: Description HTML rendering

- **Before:** `{{ ticket.description|e }}` showed literal HTML tags
- **After:** `processed_text` render array in `TicketDetailPartialBuilder`
- **Files:** `src/Service/TicketDetailPartialBuilder.php`, `templates/support-ticket-detail.html.twig`

## Fix 10: Filter form clean GET URLs

- **Before:** `form_id` and `form_build_id` in query string
- **After:** `#tree => FALSE`, afterBuild token removal, `#name => ''` on submit
- **Files:** `src/Form/TicketFilterForm.php`, `src/Form/BoardFilterForm.php`, `src/Form/CustomerRequestsFilterForm.php`

## Fix 11: Drupal 11 PHPDoc standards

- **Before:** Public methods lacked `@param`/`@return`; redundant `@group` docblocks in unit tests
- **After:** Full PHPDoc per `.cursor/rules/drupal-code-comment-rules.mdc` across `src/`
- **Files:** Module-wide under `web/modules/custom/support_tickets/src/`

## Fix 12: PHPUnit project configuration

- **Before:** Test commands required inline `SIMPLETEST_*` env vars; docs referenced SimpleTest framework
- **After:** Root `phpunit.xml`; documentation states PHPUnit 11 as sole framework
- **Files:** `phpunit.xml`, `README.md`, `test-strategy.md`, `test-results.md`

## Fix 13: Centralized date formatting

- **Before:** Direct `gmdate`, `strtotime`, `\Drupal::time()` in controllers/services
- **After:** `SupportTicketDateFormatter` service with config-driven formats
- **Files:** `src/Service/SupportTicketDateFormatter.php`, consumers across module

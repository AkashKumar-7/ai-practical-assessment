# Debugging Notes

## Issue 1: Entity presave hook not firing

### Problem

Initial `SupportTicketPresaveSubscriber` used `Drupal\core_event_dispatcher\EntityHookEvents` which is not part of Drupal core. State machine validation was not enforced on direct entity save.

### How I Investigated

1. Kernel test `testEntityPresaveRejectsInvalidTransition` would fail
2. Searched core for `#[Hook('entity_presave')]` pattern
3. Found examples in `web/core/modules/image/src/Hook/ImageHooks.php`

### How AI Helped

AI initially suggested EventSubscriber pattern. When pointed at cursor rules and core patterns, AI generated `SupportTicketHooks` with `#[Hook('entity_presave')]` attribute.

### What I Validated

- Registered `SupportTicketHooks` as service with autoconfigure
- Ran `TicketStateMachineTest` — presave test passes
- Attempted invalid direct `$ticket->setStatus('closed'); $ticket->save()` — exception thrown

### Final Fix

File: `web/modules/custom/support_tickets/src/Hook/SupportTicketHooks.php`

Replaced EventSubscriber with OOP hook class using core `#[Hook('entity_presave')]` attribute.

## Issue 2: WorkflowConfigForm DI violation

### Problem

Form used `\Drupal::service('serialization.yaml')` in buildForm/submitForm.

### Fix

Injected `Drupal\Core\Serialization\Yaml` via constructor and `create()` method.

### Validation

Code review against cursor rules — no `\Drupal::` calls in class methods.

## Issue 3: ControllerBase property redeclaration fatal error

### Problem

`TicketListController` and `TicketViewController` declared `private readonly $currentUser` and `$configFactory`, but `ControllerBase` already defines these as protected properties. PHP fatal error on cache rebuild.

### How I Investigated

`ddev drush cr` failed with: `Cannot redeclare non-readonly property Drupal\Core\Controller\ControllerBase::$currentUser`.

### Fix

Removed duplicate property declarations; used inherited `$this->currentUser()` and `$this->configFactory()` methods from `ControllerBase`.

### Validation

`ddev drush cr` succeeds; routes load without fatal errors.

## Issue 4: dateFormatter() not available on ControllerBase (Drupal 11)

### Problem

`TicketListController` and `AdminDashboardController` called `$this->dateFormatter()->format(...)`, but `ControllerBase` in Drupal 11 does not provide a `dateFormatter()` helper. Page returned a fatal error when rendering the Changed column.

### How I Investigated

1. Error on `/ticket-listing`: `Call to undefined method dateFormatter()`
2. Checked `ControllerBase` — no `dateFormatter()` method
3. Found `DateFormatterInterface` used via injection in core controllers

### Fix

Injected `DateFormatterInterface` via constructor in `TicketListController` and `AdminDashboardController`.

### Validation

Ticket listing and admin dashboard render Changed/updated dates correctly.

## Issue 5: getChangedTime() missing on SupportTicket entity

### Problem

Listing template expected a changed timestamp, but `SupportTicket` entity has a `changed` base field without `EntityChangedTrait`, so `getChangedTime()` was not available.

### Fix

Read changed value directly: `(int) $ticket->get('changed')->value` in `TicketListController`.

### Validation

Changed column displays on `/ticket-listing`; `TicketListFilterTest` passes.

## Issue 6: Entity reference autocomplete returns 403

### Problem

Assign-to autocomplete on ticket detail (`GET /entity_reference_autocomplete/user/...`) returned HTTP 403 for agents. `SupportRouteAccessSubscriber` blocked all routes not on the role allowlist.

### How I Investigated

1. Browser network tab showed 403 on autocomplete XHR
2. Traced to `SupportProjectFlowService::SHARED_AUTHENTICATED_ROUTES`
3. Confirmed `system.entity_autocomplete` route exists in core

### Fix

Added `system.entity_autocomplete` to `SHARED_AUTHENTICATED_ROUTES` in `SupportProjectFlowService.php`.

### Validation

Agent can search and assign users on ticket detail; `SupportProjectFlowTest::testRouteAllowlists` covers the route.

## Issue 7: Ticket description showing raw HTML tags

### Problem

Twig template used `{{ ticket.description|e }}`, escaping HTML so `<p>` tags appeared as literal text.

### Fix

Built `description_display` render array using `processed_text` formatter in `TicketDetailPartialBuilder::buildTicketSummary()`.

### Validation

Ticket detail page renders formatted description HTML correctly.

## Issue 8: PHPUnit doc-comment metadata deprecations

### Problem

Unit tests used `@group` docblocks alongside PHPUnit 11 `#[Group]` attributes, causing deprecation warnings.

### Fix

Removed redundant docblock metadata; kept attribute-based annotations. Updated mock signatures to match `DateFormatterInterface::format()` fully.

### Validation

`ddev exec "./vendor/bin/phpunit -c phpunit.xml --testsuite support_tickets-unit"` — OK, no deprecations.

## Issue 9: Submission docs out of sync with implementation

### Problem

Repository artifacts referenced outdated routes (`/admin/config/...`), test counts (34), and missing `ai-prompts/design.md`.

### Fix

Updated all files in `business-requirement/repository-structure.md` to reflect current routes, 41 tests, PHPUnit config, workflow portal, and user listing.

### Validation

Cross-checked against `support_tickets.routing.yml` and latest PHPUnit run.

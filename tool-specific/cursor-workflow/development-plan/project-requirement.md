```markdown
This is a comprehensive, production-grade blueprint for building the Support Ticket Management System as a completely custom Drupal 11 module using ddev. This technical design relies 100% on custom code, utilizing custom content entities, service containers, and Drupal 11 OOP hooks, adhering completely to your strict .cursorrules.
------------------------------
## 📖 1. Architecture & Data Model (Custom Entities)
To satisfy the "no contrib modules, no standard content types" rule, we will implement two custom Content Entities utilizing Drupal's Entity API.
## Entity 1: Ticket (support_ticket)

* ID: id (Integer, Auto-increment)
* UUID: uuid (Standard Drupal UUID)
* Title: title (String, Required, max 255)
* Description: description (TextLong, Required)
* Priority: priority (String/Enum: low + with low arrow symbol, medium + with = symbol, high + with up arrow symbol)
* Status: status (String/Enum, Default: open) -> Driven by State Machine.
* Assigned To: assigned_to (EntityReference to user, Null should be shown as unassigned)
* Created By: uid (EntityReference to user, Required)
* Created/Updated: created, changed (Timestamp) (For User the date format should be like 17 July, 2026). Date format should be customisable easily.
* Story point (Number to calulate the efforts to solve the ticket). Range should be (0 - 10)

## Entity 2: Comment (support_ticket_comment)

* ID: id
* Ticket ID: ticket_id (EntityReference to support_ticket, Required, Cascades on delete). Delete with a customisable warning message.
* Message: message (TextLong, Required). On comment should be able to tag User by their username.
* Created By: uid (EntityReference to user, Required)
* Created: created (Timestamp)

------------------------------
## ⚙️ 2. Core Logic: The State Machine Service
The state machine logic must live entirely in a stateless, testable service (SupportTicketStateMachine) to prevent leaking business logic into forms or controllers.
## Enforced State Machine Matrix

| From State | Allowed To States |
|---|---|
| Open | in_progress, cancelled |
| in_progress | resolved, cancelled |
| resolved | closed |
| closed | None (Terminal state) |
| cancelled | None (Terminal state) |

There should be a configurable option to add extra state and update "From State | Allowed To States" easilty by Admin role.
The overall worflow of ticket state management should be easily customisable and scalable.
There should be (success or warning) message on header when user updates the ticket state.

## Technical Service Design
Registered in support_tickets.services.yml with autowire: true.

* public function getAllowedTransitions(string $currentStatus): array
* public function isValidTransition(string $from, string $to): bool
* public function transitionTicket(TicketInterface $ticket, string $newStatus): void
* Throws a custom InvalidStatusTransitionException if validation fails.

------------------------------
## 🗺️ 3. Routing & URL Structure
Defined in support_tickets.routing.yml:

| Path | Controller / Form Class | Purpose | Access Requirement |
|---|---|---|---|
| /tickets | TicketListController::listView | Dashboard, Search, Filter, Pagination | access content |
| /tickets/create | TicketForm::class (Add mode) | Creation Form | create support tickets |
| /tickets/{support_ticket} | TicketViewController::view | Detail view + Comment form loop | view support tickets |
| /tickets/{support_ticket}/edit | TicketForm::class (Edit mode) | Field updating (Title, Assignee, etc) | edit support tickets |
| /tickets/{support_ticket}/status | TicketStatusForm::class | Dedicated workflow transition screen | transition support tickets |

------------------------------
## 🎨 4. Frontend & UI Design (Pure Drupal 11 Theme Layer)
The UI will be designed entirely within Drupal’s system layout, avoiding complex external assets and prioritizing accessibility, clear validation messages, and Single Directory Components (SDC).

/modules/custom/support_tickets/components/
  ├── ticket-badge/
  │   ├── ticket-badge.component.yml  (Defines priority/status variables via JSON schema)
  │   └── ticket-badge.twig           (Renders clean semantic HTML spans with state classes)
  └── ticket-card/
      ├── ticket-card.component.yml
      └── ticket-card.twig            (Renders dashboard rows cleanly)

## Screen 1: Dashboard (/tickets)
A functional table with an exposed search block generated cleanly by a custom Drupal Block or Form wrapper.

* Top Bar: A keyword search text field, a Status dropdown list, and a prominent call-to-action button: [+ Create Ticket].
* The Main Table:
* Columns: ID, Title (linked), Priority (rendered via ticket-badge), Status (rendered via ticket-badge), Assigned To, and Action links (Edit, Change Status).
* Bottom Section: Explicit pagination links utilizing Drupal's pager service element.

## Screen 2: Detail View & Comment Loop (/tickets/{id})

* Left Column (Main Panel):
* Large Title header, author details badge, and the full markdown description.
   * Comments Section: A chronological list of comments wrapped in simple clean structural wrapper tags.
   * Add Comment Box: A clean inline text area form mapping safely to support_ticket_comment creation.
* Right Column (Sidebar Panel):
* Metadata Box: Current Status and Assigned Developer details.
   * State Machine Component: A context-aware block containing only the allowed transition buttons generated dynamically via the service (e.g., if status is open, it renders distinct clickable paths for [Start Progress] and [Cancel Ticket]).

------------------------------
## 🧪 5. Testing Tier Architecture
Per the mandatory rules, we bypass UI interactions for state integrity and build specialized Integration/Kernel Tests that hook directly into the database environment.

* Test Class: \Drupal\Tests\support_tickets\Kernel\TicketStateMachineTest
* Setup: Seeds dummy system users (Developer A, User B) using the entity API container handlers.
* Test Cases:
1. testValidTransitions(): Creates an open ticket, transitions sequentially through in_progress -> resolved -> closed, and asserts that the entity status matches saved results at each step.
   2. testInvalidTransitionsReject(): Creates an open ticket, attempts to immediately save the status as closed. Asserts that our backend validation handler safely blocks the execution and throws the expected InvalidStatusTransitionException.

------------------------------
## 📦 6. Verification Checklist Against .cursorrules
To ensure full compliance before generating the codebase, verify against your defined behaviors:

* Strict OOP Hooks: No support_tickets.module file with old layout hooks. Element processing will use #[Hook('form_alter')] attributes inside src/Hook/ if alteration is needed.
* No static state wrappers: Every class will utilize constructor promotion or container autowiring to resolve dependency wrappers like entity_type.manager, datetime.time, and database.
* No Raw SQL queries: Filtering and keyword searches will use explicit structured EntityQuery conditionals.
* Cache Enforced: Render loops for both individual entities and ticket blocks will explicitly bubble $cache_metadata containing matching entity list tags to optimize application memory performance.

------------------------------
## Project Development Standards

### Project Naming

- The project name must be configurable and easy to change with minimal effort.
- Avoid hardcoding the project or module name throughout the codebase.
- Centralize project-specific identifiers in appropriate configuration or constants where practical.
- Ensure changing the project name does not require modifying business logic or multiple unrelated files.

### Module Installation & Uninstallation

- The Support Ticket Management module must install cleanly on a fresh Drupal 11 installation without manual intervention.
- Module installation should create all required entities, configuration, permissions, and default data without errors.
- Module uninstallation must complete successfully without leaving orphaned configuration, database tables, routes, or services.
- Follow Drupal best practices for `hook_install()`, `hook_uninstall()`, schema management, configuration cleanup, and update hooks.
- Verify installation and uninstallation using Drush commands before considering the feature complete.

### Git Workflow

- Create a fresh gihub repo for Support Ticket Management project.
- Follow a feature-based Git workflow.
- Each Git commit should represent a single logical feature, enhancement, bug fix, or refactoring.
- Avoid mixing unrelated changes in a single commit.
- Commit only after:
  - Code review
  - Successful validation (`drush cr`, automated tests, etc.)
  - Documentation updates (if applicable)
- Use clear, descriptive commit messages.
- Repo should have a clean readme file including setup instruction steps.

```


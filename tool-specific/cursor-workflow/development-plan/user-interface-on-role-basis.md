```markdown
Here is the comprehensive, role-specific UI blueprint for your custom Drupal 11 Ticket Management System. This layout relies entirely on your strict .cursorrules (utilizing Single Directory Components (SDC), explicit Twig rendering patterns, and native Drupal Render API arrays).
------------------------------
## 👑 Role 1: Support Administrator / Manager (support_admin)
Focus: Global visibility, bottleneck tracking, and administrative overrides.
## 📊 1. Admin Global Dashboard (/tickets/admin-dashboard)

* KPI Statistics Ribbon: Four distinct full-width summary blocks rendering global metrics: Total Open Tickets, Average Resolution Time (Days), SLA Breaches, and Unassigned Backlog.
* The Global Activity Stream: A clean, chronological timeline component summarizing actions across the whole site (e.g., "Agent X moved Ticket #102 to Resolved" or "Customer Y added a comment").
* System Bottleneck Alert Panel: A specialized table listing tickets that have been sitting in the in_progress state for more than 5 business days without an update.

## 📋 2. Comprehensive Administration Board (/tickets/admin/manage)

* Advanced Filter Header:
* Dropdown filters for: Creator Customer, Assigned Agent, Ticket Priority, and Ticket Status.
   * A date-range picker (From / To) targeting ticket creation timestamps.
* The Master Data Table:
* Standard grid detailing ID, Title, Priority, Status, Creator, Assignee, and Creation Date.
   * Operations Column: Explicit links to Edit Details, Delete Ticket, and a special Force Status Override routing path allowing administrators to bypass the standard state machine restrictions if an operational emergency arises.

------------------------------
## 🛠️ Role 2: Support Agent / Developer (support_agent)
Focus: Task execution, quick status progression, and clean workload organization.
## 🖥️ 1. Agent Central Dashboard (/tickets/dashboard)

* "My Work Today" Split Panel Layout:
* Left Column (Urgent Workspace): Displays a targeted list of assigned tickets marked with urgent or high priority status flags.
   * Right Column (Recent Comments Feed): Lists the last 10 comments posted by customers on tickets assigned specifically to the viewing agent, allowing fast interaction loops.

## 🏃‍♂️ 2. Kanban Sprint Board / Jira-Style Board (/tickets/board)
A structural matrix wrapping four separate dynamic columns aligned with your state machine statuses. Each card is an SDC component (ticket-card.twig).

* The Active Columns Layout:
* Column 1 (open): Contains unassigned or newly opened tickets. Includes an instant [Claim Ticket] action button on each card.
   * Column 2 (in_progress): Tickets actively being worked on. Shows quick-action links to advance to Resolved or Cancelled.
   * Column 3 (resolved): Finished work awaiting customer verification or closure.
   * Column 4 (closed / cancelled): Terminal archives. Cards in this column are visually greyed out to emphasize completion.
* Inline Filtering Bar: Quick-toggle buttons at the top of the columns to view All Team Tickets vs. Only My Tickets, plus a text-input keyword filter that live-refreshes the columns via clean system mechanics.

------------------------------
## 🧑‍💼 Role 3: Customer / Requester (support_customer)
Focus: Frictionless submission, clear status readability, and conversational replies.
## 🏠 1. Customer Main Dashboard (/tickets/my-home)

* Help Desk Welcome Hero Block: A clean greeting block displaying a prominent, primary action button: [➕ Submit a New Support Request].
* Active Ticket Summary Row: A visual counter showing how many requests the customer currently has active vs. resolved.

## 🗂️ 2. Personal Ticket Board (/tickets/my-requests)
To keep the customer's interface dead-simple compared to the complex developer Kanban board, this page maps the five core backend states into three user-friendly buckets via an explicit Twig mapping wrapper:

* The Simple Customer Columns:
* To Do Bucket (Maps backend state: open): Displays a clean vertical list of requests that are awaiting agent assignment or review.
   * In Progress Bucket (Maps backend state: in_progress): Displays items the team is actively investigating.
   * Done Bucket (Maps backend states: resolved, closed, cancelled): Shows completely finished or closed requests for historical reference.
* Search Box: A single keyword text box enabling the customer to quickly find past issues by parsing titles and descriptions.

------------------------------
## 👤 Shared Core Screens (All Roles)
These screens display modified variations depending entirely on the role permissions of the logged-in account.
## 🔑 1. The Ticket Detail View (/tickets/{support_ticket})

* Header Section: Displays the Ticket Title and ID along with a dual badge design showing Priority and Current Status via SDC components (ticket-badge).
* The Main Body Panel: Renders the complete initial problem description cleanly via the safe Render API (#plain_text processing to avoid XSS vectors).
* Chronological Comment Timeline: Lists all sequential message responses with alternating layouts to clearly differentiate between the [Customer] and the [Support Team Agent].
* Context-Aware Action Workspace (Sidebar):
* For Customers: Renders only a standard text area form block to type and submit a new comment.
   * For Agents: Renders the comment text area PLUS an inline workflow dropdown or button matrix displaying only the next valid transitions allowed by the state machine service (e.g., if the status is currently in_progress, it renders exactly two options: [Resolve Ticket] and [Cancel Ticket]).

## 🧑‍roof_profile 2. User Account Profile Screen (/user/{user_id})

* Account Details Card: Renders the core user information cleanly (Name, Email Address, and systemic assigned Role).
* User individualy should be able to edit/update address details.
* Activity History Summary Tab:
* If an Agent: Displays their lifetime performance stats, such as Total Tickets Resolved and Currently Assigned Workload Count.
   * If a Customer: Displays a list of their three most recently updated support tickets for immediate shortcut tracking.

------------------------------


```


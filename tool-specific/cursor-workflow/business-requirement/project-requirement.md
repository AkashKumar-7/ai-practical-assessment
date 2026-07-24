## **Support Ticket Management System**

### **Business Context**

A small application for managing support tickets. Internal users create, update, comment on, seaapirch, and progress tickets through a defined lifecycle.

### **Core (Mandatory)**

**Entities**

User        (seeded only — no user-management UI required)

- id, name, email, role

 

Ticket

- id, title, description, priority, status,

  assignedTo, createdBy, createdAt, updatedAt

 

Comment

- id, ticketId, message, createdBy, createdAt

**Features**

1. Create a ticket.
2. List tickets.
3. View ticket detail.
4. Update ticket fields (title, description, priority, assignee).
5. Change ticket status through the enforced state machine.
6. Add comments to a ticket.
7. Keyword search and filter by status.
8. Persist all data; data survives restart.
9. Validate required fields; reject invalid input at the backend.
10. Show meaningful error states in the UI.

**Status state machine** *(the signature judgment piece — kept in Core)*

Open         -> In Progress

In Progress  -> Resolved

Resolved     -> Closed

Open         -> Cancelled

In Progress  -> Cancelled

Invalid transitions must be rejected by the backend and handled clearly in the frontend. This is deliberately the hardest part of Core because it is where engineering judgment shows.

**Mandatory test tier:** integration tests that prove the state-machine rules — valid transitions succeed, invalid transitions are rejected.

**Stretch (Optional — evidence toward C1.1)**

- Third entity or richer data model
- Full user CRUD and role management
- Authentication, protected routes
- Filter by priority and assignee; sorting; pagination
- Additional test tiers: unit tests and edge-case/failure tests
- DDev setup
- Reusable prompt templates, rules, or specs (persistent project context)

**Core Acceptance Criteria**

1. A user can create a ticket via the UI.
2. A user can view all tickets from the database.
3. A user can open a ticket detail view.
4. A user can update ticket fields and reassign.
5. A user can add comments.
6. Status changes only through valid transitions; invalid ones are rejected.
7. Keyword search and status filter work.
8. Data remains available after restart.
9. Backend validation prevents invalid records.
10. No secrets committed to the repo.
11. State-machine integration tests pass.


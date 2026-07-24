# API Contract

Drupal routes, forms, and AJAX endpoints serve as the application API (no separate REST layer).

## Routes

### GET /ticket-listing

**Purpose:** List tickets with search, filters, and pagination  
**Access:** `view all support tickets` (admin, agent)  
**Query params:** `keyword`, `status`, `priority`, `from`, `to`, `page`  
**Response:** HTML page with ticket table (10 per page), Changed column

### GET/POST /ticket/create

**Purpose:** Create a new ticket  
**Access:** `create support tickets`  
**Fields:** title (required), description (required), priority (agents only)  
**Validation:** Empty title/description rejected  
**Success:** Redirect to ticket detail

### GET /ticket/{id}

**Purpose:** View ticket detail with comments, inline forms  
**Access:** Entity view access (`TicketRouteAccess::view`)  
**Response:** HTML with metadata, processed description, comments (5 initial), status/assignment/story-points inline forms

### GET/POST /ticket/{id}/edit

**Purpose:** Update ticket fields  
**Access:** Entity update access (`TicketRouteAccess::update`)  
**Fields:** title, description, priority, assigned_to, story_points (role-dependent)

### GET /ticket/{id}/comments/load-more

**Purpose:** AJAX load more comments (+5 per request)  
**Access:** Entity view access  
**Query params:** `sort`, `limit`  
**Response:** AJAX commands replacing comments heading and list

### GET /ticket/board

**Purpose:** Agent My Board — assigned tickets only  
**Access:** `access support ticket board`  
**Query params:** `keyword`, `status`, `priority`, `from`, `to` (default last 15 days)  
**Response:** HTML portal with ticket cards

### GET /ticket/my-requests

**Purpose:** Customer ticket board  
**Access:** `view own support tickets`  
**Query params:** `keyword`, `status`, `priority`  
**Response:** HTML portal with customer's tickets

### GET /ticket/admin-dashboard

**Purpose:** Admin KPI dashboard  
**Access:** `access support ticket admin dashboard`  
**Response:** HTML with ticket counts by status/priority

### GET /support/workflow

**Purpose:** Workflow and portal display settings  
**Access:** `administer support tickets`  
**Fields:** YAML workflow, ticket/comment date formats, delete warning message

### GET /support/users

**Purpose:** Support portal user listing with filters and bulk actions  
**Access:** `administer support tickets`  
**Query params:** `user`, `status`, `role`, `sort`, `order`, `page`  
**Response:** HTML user table (50 per page)

### GET /ticket/{id}/delete

**Purpose:** Delete ticket  
**Access:** `delete support tickets`

## Inline Forms (on ticket detail)

| Form | Purpose | Access |
|------|---------|--------|
| `TicketStatusForm` | Change status (valid transitions) | `transition support tickets` |
| `TicketAssignmentForm` | Assign to agent | `assign support tickets` |
| `TicketStoryPointsForm` | Set story points (0–10) | Role-based field access |
| `TicketCommentForm` | Add comment | `add ticket comments` |
| `TicketCommentSortForm` | Sort comments (AJAX) | View access on ticket |

All inline update forms submit via AJAX (`TicketInlineAjaxHandler`).

## Core System Routes (allowlisted)

| Route | Purpose |
|-------|---------|
| `system.entity_autocomplete` | User autocomplete for assignment field |

## Error Responses

| Scenario | Behavior |
|----------|----------|
| Invalid transition | Exception caught; error messenger message |
| Unauthorized access | HTTP 403 |
| Validation failure | Form errors inline |
| Ticket not found | HTTP 404 |
| Blocked route (role firewall) | HTTP 403 or redirect to role landing page |

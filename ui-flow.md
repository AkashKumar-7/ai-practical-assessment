# UI Flow

## Role-Based Landing Pages

After login, users are redirected by role:

| Role | Landing page |
|------|--------------|
| Customer | `/ticket/my-requests` |
| Agent | `/ticket/board` |
| Admin | `/ticket/admin-dashboard` |

## Customer Flow

```mermaid
flowchart TD
  Login[Login as customer] --> MyRequests[/ticket/my-requests]
  MyRequests --> Create[/ticket/create]
  MyRequests --> Detail[/ticket/id]
  Create --> Detail
  Detail --> Comment[Post comment]
  Detail --> LoadMore[Load more comments AJAX]
  Detail --> MyRequests
```

## Agent Flow

```mermaid
flowchart TD
  Login[Login as agent] --> Board[/ticket/board]
  Board --> Detail[/ticket/id]
  Board --> List[/ticket-listing]
  List --> Detail
  Detail --> Status[Inline status form]
  Detail --> Assign[Inline assignment form]
  Detail --> StoryPoints[Inline story points form]
  Status --> Detail
  Assign --> Detail
```

## Admin Flow

```mermaid
flowchart TD
  Login[Login as admin] --> Dashboard[/ticket/admin-dashboard]
  Dashboard --> List[/ticket-listing]
  List --> Detail[/ticket/id]
  List --> Delete[/ticket/id/delete]
  Dashboard --> Users[/support/users]
  Dashboard --> Workflow[/support/workflow]
```

## Shared Screens

| Screen | Customer | Agent | Admin |
|--------|----------|-------|-------|
| Ticket listing | No (uses my-requests) | All tickets | All tickets |
| Ticket detail | View + comment | View + comment + status + assign | Full access |
| Edit ticket | No | Assigned tickets | All tickets |
| Status change | No | Inline form (valid transitions) | Inline form + admin bypass |
| My Board | No | Assigned tickets only | No |
| All Users | No | No | `/support/users` |
| Workflow settings | No | No | `/support/workflow` |

## Portal UI Features

- **Ticket listing** — Two-row filter bar (keyword, status, priority, date range), Changed column, pagination
- **My Board** — Card layout, default 15-day date filter, assigned tickets only
- **My Requests** — Card layout, compact search filter bar (keyword, status, priority)
- **Ticket detail** — Processed HTML description, comment count heading, sortable comments, load-more AJAX, inline sidebar forms
- **Admin dashboard** — KPI counts by status and priority
- **All Users** — Filterable user table with bulk role/status actions
- **Workflow settings** — YAML workflow editor, date/time format settings, delete warning message

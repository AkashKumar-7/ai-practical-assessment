```markdown
Here is the concrete UI structural layout wireframe for the core components of your Support Ticket System, styled purely via Drupal 11's default theme markup paradigms (like the administration style layouts or clean custom Twig overrides).
## 🛠️ 1. Support Agent Jira-Style Kanban Board (/tickets/board)
This view maps backend states directly into vertical columns using Single Directory Components (SDC).

+----------------------------------------------------------------------------------------------------+

| [ Filter Options: [ All Tickets v ] [ Priority: All v ] ]                 [ Keyword Search...    ] |
+------------------------------------+----------------------------------+----------------------------+

| OPEN                               | IN PROGRESS                      | RESOLVED                   |
+------------------------------------+----------------------------------+----------------------------+

| #102: Auth API Failing             | #94: Memory Leak on Cron Run     | #81: Fix Profile Typo      |
| [Priority: Urgent]                 | [Priority: High]                 | [Priority: Low]            |
| Assignee: Unassigned               | Assignee: Dev Dave               | Assignee: Dev Dave         |
| [ Claim Ticket ]                   | Actions: [ Resolve ] [ Cancel ]  | Actions: [ Close Ticket ]  |
|                                    |                                  |                            |
| #105: UI Form Overflow             |                                  |                            |
| [Priority: Medium]                 |                                  |                            |
| Assignee: Unassigned               |                                  |                            |
+------------------------------------+----------------------------------+----------------------------+

------------------------------
## 🧑‍💼 2. Customer Personal Ticket Board (/tickets/my-requests)
To match the requirements, the 5 strict backend states are translated into 3 simple consumer columns inside the Twig template layout.

+----------------------------------------------------------------------------------------------------+

| [ ➕ Create a New Ticket ]                                                [ Search Requests...   ] |
+------------------------------------+----------------------------------+----------------------------+

| Open (Backend: open)              | IN PROGRESS (Backend: in_progress)   | DONE (resolved/closed/cancle)|
+------------------------------------+----------------------------------+----------------------------+

| Cannot upload profile photo        | Invoice showing incorrect total  | Broken login link on home  |
| Ticket: #109                       | Ticket: #104                     | Ticket: #72                |
| Status: Open                       | Status: In Progress              | Status: Closed             |
| Updated: 2 hours ago               | Updated: 1 day ago               | Updated: 3 days ago        |
+------------------------------------+----------------------------------+----------------------------+

------------------------------
## 💬 3. Unified Ticket Detail & Conversation View (/tickets/{id})
This layout acts as the critical workflow and state-machine judgment screen.

+----------------------------------------------------------------------------------------------------+

| Ticket #94: Memory Leak on Cron Run                                                                |
| [Priority: High] [Status: In Progress]                                                             |
+----------------------------------------------------------------------+-----------------------------+

| DESCRIPTION (Main Panel)                                             | SIDEBAR WORKSPACE           |
| When the core automated cron execution triggers overnight, server    |                             |
| memory consumption spikes and forces a process restart.              | Assigned To:                |
|                                                                      | [ Dev Dave                ] |
| -------------------------------------------------------------------- |                             |
| TIMELINE & COMMENTS                                                  | WORKFLOW ACTION             |
| [Customer Account] - 2 days ago                                      | (State Machine Controller)  |
| I noticed the system crashed exactly at midnight twice this week.     | Current: In Progress        |
|                                                                      |                             |
| [Dev Dave (Support Team)] - 1 day ago                                | Available Next Steps:       |
| Thanks for the detail. Investigating core hook executions now.       | [ ✅ Resolve Ticket ]       |
|                                                                      | [ ❌ Cancel Ticket  ]       |
| -------------------------------------------------------------------- |                             |
| ADD A COMMENT                                                        |                             |
| +------------------------------------------------------------------+ |                             |
| | Type your message here...                                        | |                             |
| +------------------------------------------------------------------+ |                             |
| [ Post Comment ]                                                     |                             |
+----------------------------------------------------------------------+-----------------------------+

------------------------------
## 👑 4. Admin Global Dashboard Analytics Panel
Managers can track system trends and identify stale blocks.

```


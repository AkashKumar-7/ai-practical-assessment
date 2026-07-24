```markdown
To align this system with standard enterprise support workflows, we will define three distinct user roles. Because we are adhering to a 100% custom codebase, these roles will map directly to discrete permission sets defined in a custom support_tickets.permissions.yml file, which will control access within our route definitions and entity access handlers.
------------------------------
## 👥 1. The Defined User Roles## 🧑‍💼 Customer / Requester (support_customer)
The end-user experiencing an issue. They can submit tickets and view or comment on their own issues. [1, 2, 3] 

* Permissions:
* create support tickets
   * view own support tickets
   * add comments to own tickets
* System Boundaries: They are blocked from changing fields like "Assigned To" or "Priority", and they cannot view other customers' tickets.

## 🛠️ Support Agent / Developer (support_agent)
The internal team member responsible for working on and triaging tickets.

* Permissions:
* view all support tickets
   * edit assigned support tickets
   * transition support tickets
   * add comments to any ticket
* System Boundaries: They can reassign tickets to other agents and push tickets through the state machine workflow (open ➔ in_progress ➔ resolved). [4] 

## 👑 Support Administrator / Manager (support_admin)
The supervisor overseeing the entire support operation.

* Permissions:
* administer support tickets (Bypasses normal restrictions)
   * delete support tickets
   * force status transition (Can force-override a locked state if necessary)
* System Boundaries: Has full CRUD control over all tickets, comments, and configuration.

------------------------------
## 🛡️ 2. Architectural Implementation (Permissions & Access Control)
To enforce this natively via your strict .cursorrules, the definitions will look like this:
## Step A: Declare Permissions (support_tickets.permissions.yml)

create support tickets:
  title: 'Create new support tickets'
view all support tickets:
  title: 'View any support ticket in the system'
edit assigned support tickets:
  title: 'Edit details of tickets assigned to themselves'
transition support tickets:
  title: 'Move tickets through the state machine lifecycle'

## Step B: Enforce in Routing (support_tickets.routing.yml)
Instead of loose logic, routing uses explicit custom access checks or requirement arrays:

support_tickets.ticket_list:
  path: '/tickets'
  defaults:
    _controller: '\Drupal\support_tickets\Controller\TicketListController::listView'
  requirements:
    _permission: 'view all support tickets'

## Step C: The Entity Access Handler (src/SupportTicketAccessControlHandler.php)
For more dynamic checks (like a Customer viewing only their own tickets), we extend Drupal's core EntityAccessControlHandler and inject the current user service:

protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
  if ($account->hasPermission('administer support tickets')) {
    return AccessResult::allowed();
  }

  return match ($operation) {
    'view' => AccessResult::allowedIf(
      $account->hasPermission('view all support tickets') ||
      ($account->hasPermission('view own support tickets') && $entity->getOwnerId() === $account->id())
    )->cachePerUser()->addCacheableDependency($entity),
    
    'update' => AccessResult::allowedIf(
      $account->hasPermission('edit assigned support tickets') && $entity->getAssignedToId() === $account->id()
    )->cachePerUser()->addCacheableDependency($entity),
    
    default => AccessResult::neutral(),
  };
}

------------------------------

[1] [https://www.devsamurai.com](https://www.devsamurai.com/en/project-roles-in-jira-service-management/)
[2] [https://www.redmine.org](https://www.redmine.org/projects/redmine/wiki/RedmineRoles)
[3] [https://nulab.com](https://nulab.com/backlog/enterprise/help-guide/administrators-guide/user-setting/)
[4] [https://forum.tufin.com](https://forum.tufin.com/support/kc/latest/Content/Suite/10096.htm)

```


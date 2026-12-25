# Exit Management v2 Permissions Matrix

## Permission intents

| Intent | Capability |
|---|---|
| `exit.self.view` | View own employee-safe case payload |
| `exit.self.create` | Capture employee Exit case inputs after a case exists (does **not** create Exit cases) |
| `exit.intake.convert` | Take Exit / Resignation Requests into Exit Management (creates Exit case) |
| `exit.self.withdraw` | Request withdrawal of own eligible resignation |
| `exit.manager.view` | View cases for authoritative reporting scope |
| `exit.manager.review` | Submit reporting-manager reviews and scoped handover decisions |
| `exit.department_tasks.view` | View assigned/permitted department tasks with minimal identity data |
| `exit.department_tasks.manage` | Update only assigned/permitted department tasks |
| `exit.cases.view` | HR case inbox and full non-confidential cases |
| `exit.cases.create` | Create authorized employee/management cases |
| `exit.cases.approve` | HR approval, rejection, notice, hold/resume, and controlled decisions |
| `exit.clearance.manage` | Start and coordinate clearance workstreams |
| `exit.tasks.manage` | Manage scoped offboarding/KT tasks |
| `exit.waivers.approve` | Decide another user's eligible waiver request |
| `exit.settlement.manage` | Invoke/view settlement integration state, not calculate or mark paid |
| `exit.documents.view` | View Exit document metadata subject to case scope |
| `exit.workbench.view` | Cross-case offboarding operations |
| `exit.insights.view` | Brand-scoped Exit insights |
| `exit.settings.view` | View checklist configuration |
| `exit.settings.manage` | Manage unlocked brand checklist definitions |
| `exit.audit.view` | View brand-scoped audit ledger |
| `exit.confidential.view` | View confidential/restricted case details |
| `exit.cases.complete` | Attempt closure; all server gates still apply |
| `exit.cases.reverse` | Request reversal; currently returns 409 until compensation is approved |

`exit.manage` remains the administrative umbrella. View-only intents never authorize mutation by themselves.

## Role and data scope

| Persona | Visible pages | Case scope | Sensitive restrictions |
|---|---|---|---|
| Employee | My Exit and employee-safe case stages | Own employee ID only | No HR/legal notes, restricted evidence, approval internals, or other departments' remarks |
| Reporting manager | Manager Queue and relevant stages | Authoritative direct-report/reporting scope | Confidential cases require explicit permission; restricted legal/HR details are removed |
| Department task owner | Department Clearances | Assigned user/department tasks and KT recipient items | Minimal employee/case dates only; unrelated tasks, settlement, reviews, documents, closure, and timeline are removed |
| HR case user | Inbox and authorized stages | Current brand | Confidential cases require `exit.confidential.view` |
| HR administrator | Full Exit navigation | Current brand | Still subject to state machine, readiness, and separate waiver authority |
| Audit user | Audit Log | Current brand and permitted confidentiality | Read-only |

## Enforced controls

- Brand is derived from authenticated HRMS context, never URL/query hints.
- Manager scope is checked server-side against the authoritative organization reporting relation.
- Department task access is checked against normalized owners/departments and KT recipients.
- Employees cannot select another employee during self-service creation.
- Waiver requester and approver cannot be the same user.
- System cutoff/closure tasks cannot be manually completed or waived.
- Completed/terminal cases cannot be freely mutated.
- Access cutoff requires exactly one authoritative ERP brand-to-HRMS entitlement match.


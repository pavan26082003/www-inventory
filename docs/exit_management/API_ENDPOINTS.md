# Exit Management v2 API Endpoints

All endpoints require the existing authenticated HRMS context, current brand entitlement, and the listed server-side Exit permission. Case reads and mutations additionally enforce brand and role scope. Successful response envelopes remain compatible with the existing HRMS JSON helpers.

| Method | Path | Primary intent | Purpose |
|---|---|---|---|
| GET | `/hrms/admin/exit/cases` | `exit.view` | Scoped case list, KPIs, filters, self/manager/task views |
| GET | `/hrms/admin/exit/cases/{id}` | `exit.view` | Redacted or full case workspace |
| GET | `/hrms/admin/exit/cases/{id}/readiness` | `exit.view` | Server-side closure gates and blockers |
| GET | `/hrms/admin/exit/audit` | `exit.audit.view` | Brand-scoped immutable event ledger |
| GET | `/hrms/admin/exit/lookups` | `exit.view` | Scoped employees, permissions, and UI lookups |
| POST | `/hrms/admin/exit/cases/create` | `exit.self.create` / `exit.cases.create` | Self resignation or authorized HR case creation |
| POST | `/hrms/admin/exit/cases/reviews/save` | role-specific review intent | Employee, manager, or HR review submission |
| POST | `/hrms/admin/exit/cases/notice/save` | `exit.cases.approve` | Notice dates, exceptions, and policy fields |
| POST | `/hrms/admin/exit/cases/handover/save` | scoped task/manager/self intent | KT plan/item operations and verification |
| POST | `/hrms/admin/exit/cases/approve` | `exit.cases.approve` | Governed case approval |
| POST | `/hrms/admin/exit/cases/reject` | `exit.cases.approve` | Governed rejection with reason |
| POST | `/hrms/admin/exit/cases/start-clearance` | `exit.clearance.manage` | Activate offboarding workstreams |
| POST | `/hrms/admin/exit/tasks/update` | `exit.tasks.manage` | Scoped task status/remarks update |
| POST | `/hrms/admin/exit/tasks/waiver/request` | `exit.tasks.manage` | Request a non-system task waiver |
| POST | `/hrms/admin/exit/tasks/waiver/decide` | `exit.waivers.approve` | Separate-authority approve/reject decision |
| GET | `/hrms/admin/exit/settings/checklist` | `exit.settings.view` | Brand checklist definitions |
| POST | `/hrms/admin/exit/settings/checklist/save` | `exit.settings.manage` | Create/update custom definitions |
| POST | `/hrms/admin/exit/settings/checklist/delete` | `exit.settings.manage` | Delete unlocked custom definitions |
| POST | `/hrms/admin/exit/cases/final-settlement` | `exit.settlement.manage` | Record/request settlement adapter state; never fake paid |
| POST | `/hrms/admin/exit/cases/complete` | `exit.cases.complete` | Execute readiness, HRMS cutoff, handoff, and closure |
| POST | `/hrms/admin/exit/cases/transition` | target-specific intent | Controlled exceptional/normal transition |

## Security and error behavior

- Missing permission: HTTP 403.
- Out-of-brand or inaccessible case: non-enumerating HTTP 404.
- Duplicate/invalid state transition or disabled reversal: HTTP 409.
- Invalid input/readiness failure: HTTP 422 or a conflict response appropriate to the operation.
- Exceptions are logged internally and returned as generic messages.
- `expected_version` prevents stale and duplicate transition mutations.
- Controllers do not directly update case status.
- Employee self-creation ignores forged administrative fields and forces the current employee, resignation classification, standard confidentiality, and safe defaults.


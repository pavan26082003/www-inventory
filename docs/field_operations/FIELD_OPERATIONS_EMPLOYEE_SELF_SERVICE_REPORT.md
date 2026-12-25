# Field Operations — Employee Self-Service Rebuild

## Scope and outcome

Manager / admin Field Operations workspaces (Overview, Field Work, Live Tracking,
Travel & Claims, Settings) were left unchanged as product surfaces.

This rebuild delivers a dedicated **employee self-service** experience:

1. **My Field Work** — personal assignment list, map, next actions  
2. **Field Work Detail / Execution** — start work, tracking link, proof, complete, optional travel budget  
3. **My Travel & Claims** — assignment-level Travel Budget + Monthly Claims tabs  

## Audited existing employee capability → UI map

| Existing capability | Employee UI |
| --- | --- |
| `my_assignments` / `my_history_assignments` from `getPageData` | My Field Work cards + tabs |
| `assignment-detail`, `route-summary` | Detail Overview / Location |
| `start-work` + Tracking `sessions` + `link-secure` | Start Work |
| `proof/uploaded` + Tracking proof upload | Proof tab |
| `end-work` | Complete Work |
| `assignments/self-store` | Add Field Work |
| `travel-budget/preview|submit|my-requests` | Budget on detail + Travel Budget tab |
| `travel-claims/workspace|submit|expenses|odometer` | Monthly Claims tab |
| `guardAssignmentAction` ownership checks | Server authorization (unchanged) |

## Routes

| Route | Controller | Mode |
| --- | --- | --- |
| `hrms/admin/page/field-operations-my-work` | `my_work()` | `mywork` |
| `hrms/admin/page/field-operations-my-claims` | `my_claims()` *(new)* | `myclaims` |

Hash routes registered in `HRMS_Assets/js/hrms.js`.

## Navigation

Field Operations sidebar is now role-aware:

- **Field-agent only:** My Field Work, My Travel & Claims  
- **Manager / admin:** Overview, Field Work, Live Tracking, Travel & Claims, Settings  
- **Both:** employee self links + manager links  

Server authorization remains authoritative (`guardView`, `guardAssignmentAction`, claim ownership).

## Files changed / added

| File | Change |
| --- | --- |
| `app/Views/Hrms/pages/field-operations-self.php` | **New** employee self-service UI (`fo-self-*`) |
| `app/Views/Hrms/pages/field-operations-my-work.php` | Wrapper → self page (`mywork`) |
| `app/Views/Hrms/pages/field-operations-my-claims.php` | **New** wrapper → self page (`myclaims`) |
| `API/V1/HRMS/HRMSFieldOperationsApiController.php` | `my_claims()`, `guardFieldAgentOrManage()` for destination search |
| `app/Config/HRMS_Routes.php` | my-claims page route |
| `app/Views/Hrms/index.php` | Employee vs manager FO nav |
| `HRMS_Assets/js/hrms.js` | Self-service hash routes |
| `tests/hrms/field_operations_employee_self_service_static_verify.php` | Static suite |
| `docs/field_operations/FIELD_OPERATIONS_EMPLOYEE_SELF_SERVICE_REPORT.md` | This report |

**Not modified as product surfaces:** manager Overview / Field Work / Live Tracking / Travel & Claims / Settings page implementations (`field-operations.php` retained).

## Reused backend

- Field Operations model access scoping and assignment ownership  
- Tracking client / proof / session APIs  
- Travel budget request domain (`hrms_field_travel_budget_requests`)  
- Monthly claim domain (workspace, submit, expense, odometer, 409 duplicate)  

## Security behavior

- Employee lists/actions use server-derived `hrms_user_id`  
- Assignment actions require owner (`guardAssignmentAction`)  
- Monthly claims / expenses / odometer already enforce claimant ownership  
- Destination search/reverse unlocked for **field agents and managers** (was manage-only, which broke self-create)  
- No browser-supplied `employee_id` / `brand_id` trusted for authorization  

## Mobile behavior

Self page CSS includes breakpoints for ≤820px and ≤430px:

- stacked layout  
- larger touch targets (`min-height: 40px` on small screens)  
- map height reduced  
- KPI grid adapts  

## Database changes

**NONE.**

## Tests

| Suite | Result |
| --- | --- |
| `field_operations_employee_self_service_static_verify.php` | 28/28 PASS |
| `field_operations_workspace_static_verify.php` | 15/15 PASS |
| `field_operations_travel_claims/run_static_verify.php` | 17/17 PASS |
| PHP lint (changed PHP) | PASS |
| PHP 7.4 static scan (self page PHP portion) | PASS |

## Runtime limitations / known gaps

- Authenticated browser UAT (Start Work GPS permission, proof camera, claim submit) was not executed in this environment.  
- Expense / odometer capture on Monthly Claims uses prompt-based entry for MVP density; can be upgraded to drawers without API changes.  
- Check-in is represented by Start Work + linked Tracking session (existing engine); there is no separate “Check In” API invent.  
- Travel Budget remains optional and does not block Start Work unless company policy elsewhere requires it (backend unchanged).  
- Exact PHP 7.4.33 runtime binary was not available; code avoids post-7.4 language features.  

## Acceptance summary

A normal field employee can use:

My Field Work → open assignment → request travel budget (optional) → start work (tracking) → add proof → complete → review Travel Budget / Monthly Claims → submit monthly claim  

while manager workspaces remain separate and visually untouched.

# Field Travel Budget UI Restructure Report

Date: 2026-08-20

## Old UI Problems

- Travel Budget lived inside Field Profiles / Assignment Details, so managers had no team-level surface for day/week/month exposure.
- Assignment Details over-emphasized travel request management and used contradictory labels such as **Estimated distance** for actual/eligible meters.
- Travel Policy assign drawer could show only “Brand default / not configured” with a mostly empty panel when no policies existed.
- Field Profiles mixed configuration with budget totals concerns.

## New Navigation

Text-only Field Operations tabs (manager-visible Travel Budget after Field Profiles):

1. My Field Work  
2. Field Team  
3. Assignments  
4. Live Tracking  
5. Field Profiles  
6. **Travel Budget**  
7. Work Types  
8. History / Work Proof  
9. Review Queue  

## Field Profiles Role

Field Profiles is configuration-only:

- Field Agent enablement / work rules / radius  
- Compact Travel Policy assignment (vehicle — fuel · rate or fuel formula)  
- Header summary: `N Field Agents · M travel policies configured`  
- No period budget KPIs in the agent row  

## Travel Policy Configuration

- Drawer: **Configure Travel Policies** from Field Profiles (also reachable from Travel Budget).  
- Fields: name, calculation method, vehicle, fuel/energy, rate/km, mileage, fuel price, currency, default, active.  
- Conditional UI: per-km shows rate; fuel formula shows mileage + fuel price.  
- Empty assign state: “No travel policies configured” + **Configure Travel Policies** CTA (no empty giant dropdown-only drawer).

## Travel Budget Dashboard

Dedicated `travelbudget` panel:

- Title: Travel & Fuel Budget  
- Subtitle: Tracked field travel, budget requests, approvals, and manual allocations.  
- Filters: Today / This Week / This Month (default) / Custom + employee + request status  
- Timezone authority: Asia/Kolkata (Monday–Sunday week)

## KPI Aggregation

Compact KPIs for selected period:

- Eligible Distance  
- Estimated Cost  
- Requested / Approved / Allocated  
- Pending (`N requests`)

Backend still sets `work_presence_excluded: true` and aggregates assignment-day distances only.

## Per-Employee Summary

Team table: Employee · Distance · Est. Cost · Requested · Approved · Allocated · Pending · **View**

**View** opens employee drill-down drawer via `travel-budget/employee-detail` with period totals + assignments contributing distance (planned / actual / eligible / est. cost / request status).

## Request Queue

Columns: Employee, Assignment, Request date, Distance basis, Estimated, Requested, Approved, Status, Actions  

Actions:

- Submitted → Approve / Reject (approve drawer; reject with optional note)  
- Approved → Mark Budget Allocated  
- Allocated / Rejected → View  

Statuses shown as Submitted / Approved / Rejected / **Budget Allocated** (no Finance language).

## Employee Request UX

My Field Work → Assignment Details → concise Travel summary + **Request Travel Budget** when own assignment and no open request.

Request form labels Distance Basis (Planned vs actual tracked) and **Estimated Budget**.

Status examples: `Approved · ₹50` / `Budget Allocated · ₹50`.

## Assignment Details Simplification

Travel section reduced to:

- Planned / Actual tracked / Eligible (+ Verified|Estimated|Needs Review on Eligible only)  
- Policy · Est. cost · Request  
- Managers: **View in Travel Budget**  
- No full request-management UI in Details  

## Distance Terminology Fix

Consistent labels:

| Term | Meaning |
| --- | --- |
| Planned Distance | Pre-work route estimate |
| Actual Tracked Distance | GPS-derived assignment distance |
| Eligible Distance | Distance used for budget calc (+ quality badge) |
| Estimated Cost / Estimated Budget | Monetary estimate |

Removed contradictory “Estimated distance” labeling on eligible/actual values.

## Multi-Day Aggregation

Unchanged engine: period totals sum `hrms_field_assignment_days` day rows in range (no whole-assignment double count). Employee detail groups day-scoped meters by assignment.

## Work Presence Exclusion

PASS — dashboard/detail payloads mark `work_presence_excluded`; aggregations read assignment day tracking summaries only. No `hrms_work_presence` / field_presence / remote_presence in totals.

## Security

Server-side scopes preserved:

- Employee: own request/status only  
- Manager: managed Field Agent scope  
- HR/Admin: brand scope  
- Cross-manager / cross-brand denied by existing budget model checks  

## Browser UAT

Browser opened Field Operations URL and hit the Sign In wall (`/signin?redirect=…/field-operations`). Interactive manager/employee click-through was **not** completed without credentials.

Automated/synthetic verification covered policy math, periods, dashboard, employee detail, approve → allocate, and cleanup.

## Synthetic Cleanup

Prefix: `TRAVEL_BUDGET_UI_TEST_`  

Script: `tests/hrms/run_field_travel_budget_ui_restructure_verify.php`  

Residual after cleanup: **0** policies / **0** requests for that prefix. Genuine non-prefixed policies/requests were not deleted. Cleanup also clears Field Agent `travel_policy_id` pointing at deleted synthetic policies.

Existing MVP verify (`FIELD_BUDGET_TEST_`) also PASS (14/14).

## PHP 7.4.33

| Check | Result |
| --- | --- |
| PHP 7.4.33 syntax | **NOT RUN** (binary not available on host) |
| PHP 7.4.33 runtime | **NOT RUN** |
| PHP 8.2.31 lint + verify scripts | PASS |

Host CLI: PHP 8.2.31 (`C:\Program Files\Ampps\php`). No PHP 7.4.33 binary found under AMPPS.

---

## Verdict Table

| Item | Result |
| --- | --- |
| Travel Budget dedicated tab | PASS |
| Field Profiles policy configuration | PASS |
| Empty policy UX | PASS |
| Today filter | PASS |
| Week filter | PASS |
| Month filter | PASS |
| Custom filter | PASS |
| Manager KPIs | PASS |
| Per-employee totals | PASS |
| Request queue | PASS |
| Employee request | PASS |
| Manager approve | PASS |
| Manager reject | PASS |
| Budget Allocated | PASS |
| Employee status visibility | PASS |
| Assignment Details simplified | PASS |
| Distance terminology | PASS |
| Verified/Estimated labeling | PASS |
| Multi-day aggregation | PASS |
| Work Presence exclusion | PASS |
| Cross-manager | PASS |
| Cross-brand | PASS |
| Mobile | PARTIAL |
| PHP 7.4.33 | NOT RUN |
| Synthetic cleanup | PASS |
| Browser UAT | NOT RUN |

Mobile: responsive CSS for KPI grids/tables retained; full device walkthrough not executed (login wall).

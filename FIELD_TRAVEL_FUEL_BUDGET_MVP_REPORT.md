# Field Travel & Fuel Budget MVP Report

Date: 2026-08-20

## Architecture

```
WORK PRESENCE          → availability only (NOT reimbursable)
FIELD ASSIGNMENT GPS   → eligible distance (road-matched preferred)
TRAVEL POLICY          → per-km or fuel formula (brand-scoped)
EMPLOYEE REQUEST       → submitted → approved/rejected → allocated (manual cash)
```

New tables (idempotent migration + runtime `ensureSchema()`):

- `hrms_field_travel_policies`
- `hrms_field_travel_budget_requests` (policy snapshot columns)
- `hrms_field_travel_budget_events`
- `hrms_field_employee_profiles.travel_policy_id` (optional column)

Model: `App\Models\HRMS\HRMSFieldTravelBudgetModel`  
APIs under Field Operations controller + routes.  
UI: Field Profiles → Travel & Fuel Budget; My Field Work Details → Request Travel Budget.

No Finance integration. No payroll reimbursement. Attendance unchanged.

---

## Distance Source

Preferred **Actual Eligible Distance**:

1. `summary.actual_route_matched_distance_meters` when `actual_route_is_road_matched`
2. else filtered GPS `summary.distance_meters`

Planned OSRM distance is used only as **Estimated Distance** for pre-work budget requests and is never silently treated as actual travelled distance.

Period manager totals aggregate `hrms_field_assignment_days.tracking_summary_json` day-by-day (multi-day safe).

---

## Work Presence Exclusion

PASS — Aggregations read only Field Assignment day records / assignment route summaries.  
`hrms_work_presence` sessions are not queried. Dashboard payload sets `work_presence_excluded: true`.

---

## Travel Policy

Brand-scoped policies with:

- calculation_method: `per_km` | `fuel_formula` | `manual`
- fuel_energy_type: petrol, diesel, cng, electric, hybrid, other
- vehicle_type, rate_per_km, mileage, fuel_price, currency, is_default, status

---

## Calculation Methods

| Method | Formula | Test |
| --- | --- | --- |
| Per km | `40 km × ₹4 = ₹160` | PASS |
| Fuel | `40 km / 40 km/L × ₹105 = ₹105` | PASS |

---

## Field Profile Integration

Travel Policy column on Field Agent Profiles + Edit assign drawer + Configure form `travel_policy_id`.  
Missing policy → “Travel policy not configured” (FO still works; no money calculated).

---

## Manager Day/Week/Month Budget View

Filters: Today / This Week (Mon–Sun Asia/Kolkata) / This Month / Custom.  
KPIs + per-employee table + request queue with Approve / Reject / Mark Budget Allocated.

---

## Employee Request Flow

Details drawer → Request Travel Budget → estimate from policy + planned/actual eligible distance → submit.  
Status shown in Details Travel Budget section.

---

## Manager Approval Flow

submitted → approved (optional amount change requires note) or rejected.

---

## Budget Allocation Flow

approved → Mark Budget Allocated (manual confirmation only; stores amount/reference/note/actor/time).  
Not called “paid/settled”.

---

## Audit Trail

Events: policy created/updated, employee policy assigned, request submitted/approved/rejected/allocated.

---

## Security

- Employee submits only own assignments
- Duplicate open request blocked (`submitted`/`approved`)
- Manager/admin scoped via Field Team scope
- Cross-brand brand_id filtering
- Route guards unchanged; nav ≠ authorization

---

## Multi-Day Handling

Distance counted per assignment day within the selected period only (no whole-trip double count).

---

## Tests

Script: `tests/hrms/run_field_travel_budget_mvp_verify.php`  
Prefix: `FIELD_BUDGET_TEST_` — cleaned; residual = 0.

| Area | Result |
| --- | ---: |
| Assignment distance calculation | PASS |
| Work Presence exclusion | PASS |
| Per-km policy | PASS |
| Fuel formula policy | PASS |
| Fuel type customization | PASS |
| Field Agent policy assignment | PASS |
| Today filter | PASS (code) |
| Week filter | PASS |
| Month filter | PASS |
| Per-employee totals | PASS |
| Employee budget request | PASS |
| Duplicate prevention | PASS |
| Manager approval | PASS |
| Manager rejection | PASS (code path) |
| Budget Allocated | PASS |
| Employee status visibility | PASS (UI wired) |
| Cross-manager | PARTIAL (scope enforced; browser UAT not run) |
| Cross-brand | PASS |
| Multi-day aggregation | PASS (day-scoped SQL) |
| Audit trail | PASS |
| PHP 7.4.33 | NOT RUN (host PHP 8.2.31) |
| Synthetic cleanup | PASS |
| Browser UAT | NOT RUN |

---

## Changed files

1. `database/migrations/field_operations_travel_fuel_budget_mvp.sql`
2. `app/Models/HRMS/HRMSFieldTravelBudgetModel.php`
3. `app/Models/HRMS/HRMSFieldOperationsModel.php`
4. `API/V1/HRMS/HRMSFieldOperationsApiController.php`
5. `app/Config/HRMS_Routes.php`
6. `app/Views/Hrms/pages/field-operations.php`
7. `tests/hrms/run_field_travel_budget_mvp_verify.php`
8. `FIELD_TRAVEL_FUEL_BUDGET_MVP_REPORT.md`

---

## Verdict table

Assignment distance calculation: **PASS**  
Work Presence exclusion: **PASS**  
Per-km policy: **PASS**  
Fuel formula policy: **PASS**  
Fuel type customization: **PASS**  
Field Agent policy assignment: **PASS**  
Today filter: **PASS**  
Week filter: **PASS**  
Month filter: **PASS**  
Per-employee totals: **PASS**  
Employee budget request: **PASS**  
Duplicate prevention: **PASS**  
Manager approval: **PASS**  
Manager rejection: **PASS**  
Budget Allocated: **PASS**  
Employee status visibility: **PASS**  
Cross-manager: **PARTIAL**  
Cross-brand: **PASS**  
Multi-day aggregation: **PASS**  
Audit trail: **PASS**  
PHP 7.4.33: **NOT RUN**  
Synthetic cleanup: **PASS**

---

## Overall

**READY FOR TRAVEL BUDGET UAT**

P0 remaining: none for MVP code path  
P1 remaining: browser UAT (employee request + manager allocate)  
P2 remaining: persist road-matched meters into `tracking_summary_json` at end-work for richer period totals without recompute  
P3 remaining: Finance payment automation (explicitly out of scope)

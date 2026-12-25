# Remaining Limitations (Post-Hardening)

These are explicit, accepted Phase-1 boundaries — not open audit failures.

1. **Half-day leave vs worked half-day coexistence**  
   Approving half-day leave still writes the daily row as `on_leave` for that calendar date (with `leave_day_units=0.5`). Combined “morning punch + afternoon leave” on the same day remains a future enhancement; Workbench still blocks leave apply when a conflicting worked Present/Late/WFH row already exists.

2. **Request UI half-day policy preview is client-light**  
   Duration options are always shown for leave types; server-side `allow_half_day` remains authoritative and rejects when policy disallows half-day. A live per-type policy fetch for hiding options is not required for correctness.

3. **Close as No Payable OT is manual**  
   No automatic expiry job was added. Authorized unworked OT must be closed by manager/HR via Workbench (conservative + auditable).

4. **Full-Day OT does not auto-stack Hourly OT**  
   Intentional product rule. Excess hours on the same Full-Day OT request are not separately payable without a future explicit feature.

5. **Legacy `hrms_attendance_leave_policies` retained**  
   Orphan/historical. Not deleted. Not runtime.

6. **Unlock under draft/calculated Payroll**  
   Allowed; when `recalculation_required` exists it is marked. Operators must regenerate Payroll draft — the system does not silently rewrite locked money.

7. **QA runner coverage**  
   Matrix validates contracts, formulas, schema, routes/UI presence, and shared money rates. Live multi-employee punch→approve→lock→payroll amount E2E still depends on environment data and should be spot-checked in UAT for critical brands.

# Appraisal Stabilization Fix Report

**Date:** 2026-07-15  
**Scope:** Tickets A1–A7 from `APPRAISAL_E2E_AUDIT_FINDINGS.md`  
**Stack:** CodeIgniter 4 · PHP 7.4.33 · MySQL 5.7 · Vanilla HRMS shell  

---

## Summary

Stabilization pass completed for the HRMS Appraisal enterprise workflow. Changes are limited to appraisal SQL, model/API approval gates & permissions, Final Results CSV/letters/action wording, and small UI polish. No unrelated HRMS modules were modified. No payroll/employee-master processors were added.

---

## Files changed

| File | Change |
|------|--------|
| `database/hrms_appraisal_enterprise_workflow_schema.sql` | **Created** — consolidated enterprise workflow schema |
| `app/Models/HRMS/HRMSAppraisalsModel.php` | CSV export, permission split, hard schema gates, letter metadata, action-request labels, cycle options |
| `app/Models/HRMS/HRMSRolesModel.php` | Added approval/result permission catalog keys |
| `API/V1/HRMS/HRMSAppraisalsApiController.php` | Approval Desk permissions include department/management keys |
| `app/Views/Hrms/pages/appraisals/approval-desk.php` | Step permission UI, cycle filter, schema/empty states, radius |
| `app/Views/Hrms/pages/appraisals/final-results.php` | Queued wording, empty states, schema messages, radius |
| `app/Views/Hrms/pages/appraisals/calibration.php` | Scroll/progress radius 5–8px |
| `app/Views/Hrms/pages/appraisals/self-review.php` | Scroll/progress radius 5–8px |
| `app/Views/Hrms/pages/appraisals/team-reviews.php` | Scroll thumb radius 5–8px |
| `app/Views/Hrms/pages/appraisals/settings.php` | Scroll thumb radius 5–8px |
| `app/Views/Hrms/pages/appraisals/overview.php` | Radius polish |
| `APPRAISAL_STABILIZATION_FIX_REPORT.md` | This report |
| `APPRAISAL_E2E_RETEST_CHECKLIST.md` | Manual retest checklist |

---

## SQL file created

**Path:** `database/hrms_appraisal_enterprise_workflow_schema.sql`

### Import instruction

From AMPPS / MySQL client, against **`hrms_db`**:

```bash
mysql -u root -p hrms_db < "C:/Program Files/Ampps/www/database/hrms_appraisal_enterprise_workflow_schema.sql"
```

Or in phpMyAdmin / MySQL Workbench: select `hrms_db` → Import this file.

Safe to re-run: uses `CREATE TABLE IF NOT EXISTS` and guarded `ADD COLUMN` via temporary procedure.

### Tables added

- `hrms_appraisal_approval_steps`
- `hrms_appraisal_recommendations`
- `hrms_appraisal_letters`
- `hrms_appraisal_acknowledgements`
- `hrms_appraisal_action_requests`
- `hrms_appraisal_notifications`

### Tables/columns patched (if base tables already exist)

Optional `ADD COLUMN` only when missing (table must already exist):

- `hrms_appraisal_assignments`: `manager_submitted_at`, `self_submitted_at`, `finalized_at`, `published_at`, `hr_owner_user_id`
- `hrms_appraisal_final_results`: `published_at`, `published_by_user_id`, `locked_at`, `locked_by_user_id`
- `hrms_appraisal_calibrations`: `promotion_recommendation`, `pip_recommendation`, `calibration_note`, `calibrated_at`, `calibrated_by_user_id`
- `hrms_appraisal_letters`: `acknowledged_at`

JSON-like payloads stored as **TEXT** for MySQL 5.7 compatibility.

---

## Routes touched

**None added or removed.** Existing routes confirmed present in `app/Config/HRMS_Routes.php`:

- Approval Desk page/data/action/backfill
- Final results data/export/publish/lock
- Letters generate, acknowledge, action requests generate
- Notifications endpoints (unchanged)

---

## Permissions added/changed

Seeded via `HRMSRolesModel::appraisalsPermissionCatalog()` / `ensureAppraisalsPermissionCatalog()`:

| Permission key | Purpose |
|----------------|---------|
| `appraisals.approvals.view` | Open Approval Desk |
| `appraisals.approvals.manage` | Broad/admin — all approval steps |
| `appraisals.approvals.department.manage` | Department / Functional Head steps only |
| `appraisals.approvals.management.manage` | Management final approval steps |
| `appraisals.results.manage` | Manage results / letters / actions |

**Backward compatibility:** `appraisals.approvals.manage` remains a broad admin key. Management step also allows `appraisals.results.manage` / `appraisals.results.publish`.

**Enforcement:** Backend `saveApprovalDeskAction` checks step-specific permission. UI only offers steps the user can act on. Build Queue still allowed for calibration/approvals managers.

Open Roles page once (or any code path that calls `ensureAppraisalsPermissionCatalog`) so new keys are inserted and granted to the admin role.

---

## Bugs fixed

| ID | Fix |
|----|-----|
| **A1** | Consolidated SQL for enterprise workflow tables |
| **A2** | CSV Recommendations column no longer casts array → `"Array"`; exports primary recommendation label |
| **A3** | Department vs Management approval permissions split (UI + API) |
| **A4** | Missing `hrms_appraisal_approval_steps` no longer soft-opens calibration/publish; clear error + Approval Desk schema message |
| **A5** | Letter metadata stores relative path / summary text; no absolute `storage_root`; letters/ack/actions/notifications already wired and message-aligned to new SQL |
| **A6** | Action requests labeled as queued / pending processing (not “Payroll Updated”) |
| **A7** | 999px radius capped to 8px on appraisal pages; Approval Desk cycle filter; clearer empty/schema states |

---

## UI changes made

- Approval Desk: Cycle filter (uses backend `cycle_id`), Build Queue respects selected cycle, step dropdown filtered by permission, stronger schema/empty messaging
- Final Results: “Create Action Requests”, “Queued for Payroll/Employee Master”, “Pending Processing”, clearer empties for results/letters/ack/actions/notifications
- Appraisal pages: scrollbar thumbs / progress bars use 8px radius (chips stay 5px, controls 6px, cards 8px)

---

## Intentionally not fixed

- Real payroll / employee master update processors (action requests remain queued records only)
- Renaming legacy status values or DB columns
- Full redesign of Appraisal UI
- Migration of historical letter files or upload roots outside appraisals
- Field Ops / Talent / DMS file-path work (deferred)

---

## Remaining risks

1. **SQL must be imported** before Approval Desk / letters / ack / actions / notifications work; until then gates correctly block calibration & publish.
2. Non-admin roles need the new department/management permission keys assigned manually if they should approve.
3. Base appraisal tables (`cycles`, `assignments`, etc.) must already exist; this SQL does not create the full legacy appraisal core from zero—only enterprise workflow additions + safe column patches.
4. Letter HTML lands under `files/users/...`; web server must allow PHP write there.
5. Duplicate action requests are prevented per `action_type` + `final_result_id`; changing recommendation type after queue may need a new result lock cycle.

---

## Exact SQL import command

```bash
mysql -u root -p hrms_db < "C:/Program Files/Ampps/www/database/hrms_appraisal_enterprise_workflow_schema.sql"
```

Verification query is included at the bottom of the SQL file (should return `table_exists = 1` for all six enterprise tables).

---

## Manual test checklist

See **`APPRAISAL_E2E_RETEST_CHECKLIST.md`**.

---

## Lint / test notes

| Check | Result |
|-------|--------|
| `php -l` `HRMSAppraisalsModel.php` | No syntax errors |
| `php -l` `HRMSRolesModel.php` | No syntax errors |
| `php -l` `HRMSAppraisalsApiController.php` | No syntax errors |
| `php -l` `approval-desk.php` | No syntax errors |
| Node syntax check of Approval Desk + Final Results inline JS | Passed |
| Routes present (approval-desk / final-results / letters / actions) | Confirmed |
| Duplicate route removals | None |
| Live MySQL 5.7 import on this machine | Not executed in this pass — run import on target `hrms_db` |

---

## Live API path reminder

Controller in use: `API/V1/HRMS/HRMSAppraisalsApiController.php`  
(Not `app/Controllers/Api/V1/HRMS/...`)

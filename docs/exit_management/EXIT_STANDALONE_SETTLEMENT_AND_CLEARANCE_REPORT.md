# Exit Standalone Settlement and Clearance Report

**Date:** 2026-08-11  
**Principle:** Standalone first · Integrations optional  
**Real case (read-only):** `EXIT-2026-000650` — not mutated

---

## 1. Before architecture

Closure readiness treated missing Finance / Assets / Attendance adapter rows as terminal blockers via `hrms_exit_integration_links` defaulting to `integration_unavailable`.

Settlement UI listed three owner integrations and stated missing adapters block closure. There was **no** Exit-owned settlement worksheet. `markExitSettlementPending()` threw when Finance returned unavailable.

---

## 2. After architecture

Readiness asks whether **business obligations** are satisfied:

| Domain | Satisfied when |
|---|---|
| Settlement | Standalone worksheet `settled` / `no_payment_due` **OR** Finance link `approved` / `payment_scheduled` / `paid` / `not_applicable` |
| Assets | Manual clearance `cleared` / `waived` / `not_applicable` **OR** Asset link `completed` / `recovery_authorized` / `not_applicable` |
| Attendance/Leave | Manual confirmation `cleared` / `waived` / `not_applicable` **OR** Attendance link `completed` / `not_applicable` |

Finance probe remains honest (`integration_unavailable`, no fake paid). Absence of adapters alone no longer blocks Exit.

---

## 3. Data model

New tables (migration `exit_standalone_settlement_20260811`):

- `hrms_exit_settlements` — worksheet header (source_mode, status, totals, payment confirmation)
- `hrms_exit_settlement_lines` — earning/deduction lines with source/audit fields
- `hrms_exit_clearance_confirmations` — domain confirmations (`assets`, `attendance_leave`)
- `hrms_exit_clearance_assets` — manual asset offboarding records

Existing `hrms_exit_integration_links` retained for optional integrated status.

---

## 4. Standalone settlement workflow

```text
Open worksheet (draft)
→ Add earning / deduction lines (manual amounts)
→ Submit / Approve
→ Mark settled (paid / adjusted) OR No payment due (reason required)
→ Readiness settlement gate passes
```

Arithmetic only: gross − deductions = net. No tax/payroll/gratuity engines.

UI disclosure: *Recorded in Exit Management. This does not create an accounting entry.*

---

## 5. Integrated settlement workflow

Optional Finance probe via `ExitSettlementIntegrationService::request()`:

- Still returns `success=false` / `integration_unavailable` when no contract exists
- When a future adapter returns success, worksheet source_mode can be `integrated`
- Owner statuses on integration links continue to satisfy readiness without inventing success

---

## 6. Asset standalone fallback

Under **Clearance**:

- Add assets manually / mark no company assets assigned
- Confirm clearance (`cleared` / `waived` / `not_applicable` with reason)
- Optional push of recovery amount into settlement deduction
- Asset Management module remains optional

---

## 7. Attendance/Leave standalone fallback

Under **Clearance**:

- Manual confirmation: last attendance date, unpaid days, leave balance, encashable leave, remarks
- Sync path reserved for future Attendance integration via link status
- Not a leave engine

---

## 8. Readiness changes

`ExitReadinessService` now delegates settlement/assets/attendance to:

- `ExitSettlementService::isRequirementSatisfied()`
- `ExitClearanceDomainService::isAssetsRequirementSatisfied()`
- `ExitClearanceDomainService::isAttendanceRequirementSatisfied()`

Blocker messages are business-oriented (no “Finance integration unavailable” as a permanent closure sentence when standalone exists).

---

## 9. Permission changes

Reused existing intents (server-enforced):

| Action | Intent |
|---|---|
| Settlement lines / approve / settle | `exit.settlement.manage` |
| Start settlement stage | `exit.settlement.manage` |
| Asset / attendance confirmations | `exit.clearance.manage` |
| Case access | `ExitPermissionService::canAccessCase` (brand + scope) |

---

## 10. Audit behavior

All material actions write `hrms_exit_case_events` via `ExitAuditService` (actor, timestamps, before/after, reason where required):

- settlement created / line add-update-delete / submit / approve / settle / no payment / source switch
- asset add-update-delete / domain confirmations

Settled worksheets reject silent edits.

---

## 11. UI changes

- **Settlement tab:** financial worksheet only (earnings, deductions, summary, payment & approval). Finance shown as optional.
- **Clearance tab:** department checklist + Asset clearance card + Attendance & Leave card with manual paths.
- Compact ERP styling (Outfit tokens, chips/buttons radii unchanged).

---

## 12. Files changed

- `app/Services/HRMS/Exit/ExitSettlementService.php` *(new)*
- `app/Services/HRMS/Exit/ExitClearanceDomainService.php` *(new)*
- `app/Services/HRMS/Exit/ExitReadinessService.php`
- `app/Models/HRMS/Exit/ExitManagementModel.php` (`markExitSettlementPending` standalone path)
- `app/Models/HRMS/Exit/ExitCaseWorkspaceModel.php` (workspace embeds settlement + clearance_domains)
- `API/V1/HRMS/Exit/ExitManagementApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/exit/dashboard.php`
- `tests/exit_management/run_exit_standalone_settlement_verification.php` *(new)*
- UAT cleanup / honesty expectation updates in audit, full, final E2E, authenticated UI harnesses

---

## 13. Migrations

| Path | Purpose |
|---|---|
| `database/exit_standalone_settlement/02-apply.sql` | Create tables (idempotent) |
| `database/exit_standalone_settlement/03-verify.sql` | Verify tables |
| `database/exit_standalone_settlement/04-rollback.sql` | Drop new tables only |

Applied to local `hrms_db` during this work.

---

## 14. Test results

| Suite | Result |
|---|---|
| Focused standalone settlement | **19 PASS / 0 FAIL** |
| Exit audit UAT | **26 PASS / 0 FAIL** (PHP 7.4.33 NOT_RUN) |
| Exit full UAT | **47 PASS / 0 FAIL** |
| Exit request intake UAT | **24 PASS / 0 FAIL** |
| Exit final E2E UAT (includes HR Case → Exit) | **24 PASS / 0 FAIL** |
| Exit authenticated UI UAT | **39 PASS / 0 FAIL** |

Negative coverage: draft/approved-not-settled, settled edit, asset pending, N/A without reason, attendance pending, wrong brand, wrong line, adapter absence not sole blocker, integrated owner statuses respected.

---

## 15. Current real case safety

`EXIT-2026-000650` was used read-only for diagnosis only.

- No settlement lines / clearance confirmations / asset rows created for it
- Snapshot hash checks in focused suite: **UNCHANGED**

---

## 16. Remaining external enhancements

- Real Finance final-settlement adapter contract (when approved)
- Real Asset return sync adapter
- Real Attendance/Leave closure sync adapter
- Optional brand settings UI for default source modes (auto-standalone is default today)
- Document generation / DMS remains an independent readiness gate

---

## Operator note for EXIT-2026-000650

After continuing the existing approval/notice path manually:

1. Clearance → confirm Assets (manual or no assets) + Attendance/Leave  
2. Settlement → open worksheet → lines → approve → mark settled  
3. Closure readiness will evaluate business completion, not adapter presence

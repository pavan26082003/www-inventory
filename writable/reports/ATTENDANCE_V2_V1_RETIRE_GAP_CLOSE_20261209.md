# Attendance V2 — V1 retirement gap close (2026-12-09)

## Verdict

**V2 is now the primary Attendance Settings surface.** Legacy V1 remains available for compatibility, but the previous operational blockers (employee sync, attendance DB health, external punch tools, shift-assignment disable) are ported into V2.

Do **not** delete V1 routes/views yet until a short production soak confirms Operations covers your punch/sync workflows. Custom monetary deductions/bonuses and a configurable multi-stage approval engine remain intentionally deferred.

## What changed

| Gap | Change |
|---|---|
| Employee & Face sync | Live under **Leave & Requests → Operations** (`attendanceEmployeeSyncAll`) |
| Attendance DB health | Same Operations card (`attendanceDbHealth`) |
| External punch health/preview/sync | Same Operations workspace (existing external endpoints) |
| Shift assignment disable | **Disable** on active dated assignments in Shifts (`shiftAssignmentStatusBase`) |
| Weekly-off richness | Simple `weekly_offs[]` patterns that map to primary + Saturday are editable; arbitrary rotations stay read-only with a summary |
| Approval rules | Governance note kept inside Operations (no fake engine) |
| Deductions & Bonuses | Overtime remains live; monetary custom rules stay explicitly disconnected |
| Nav | Sidebar: **Attendance Settings** = V2; **Attendance Settings (Legacy)** = V1 |

## Files touched

- `app/Views/Hrms/pages/attendance/settings-v2/leave-requests/operations.php` (new)
- `HRMS_Assets/js/attendance-settings-v2/operations.js` (new)
- `HRMS_Assets/js/attendance-settings-v2/index.js` (operations + assignment disable)
- `HRMS_Assets/css/attendance-settings-v2/workspace.css` (ops layout)
- `app/Views/Hrms/pages/attendance/settings-v2/index.php`
- `app/Views/Hrms/pages/attendance/settings-v2/work-schedule/weekly-off.php`
- `app/Views/Hrms/pages/attendance/settings-v2/deductions-bonuses/rule-register.php`
- `app/Views/Hrms/pages/attendance/settings-v2/partials/page-header.php`
- `app/Views/Hrms/pages/attendance/settings.php` (legacy pointer)
- `app/Views/Hrms/index.php` (nav labels / order)
- `API/V1/HRMS/HRMSOrganizationApiController.php` (endpoint map keys)

## Smoke checklist (manual)

1. Open `#attendance-settings-v2` → Leave & Requests → Operations.
2. Sync all employees; confirm status text / toast.
3. Check attendance database health.
4. External punch: health → preview → sync for a known date/branch.
5. Shifts → open a shift with active assignment → Disable.
6. Weekly Off: confirm simplified policies edit; richer unmatched patterns show read-only note.
7. Confirm sidebar labels: Attendance Settings (V2) first, Legacy second.

## Still deferred (not V1 blockers for day-to-day schedule/policy work)

- Configurable multi-stage approval routing
- Custom payroll-connected deduction/bonus rule engine
- Full arbitrary weekly_offs pattern editor

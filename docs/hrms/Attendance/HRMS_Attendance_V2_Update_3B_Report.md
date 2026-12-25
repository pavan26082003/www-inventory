# HRMS Attendance Settings V2 — Update 3B Report

## 1. Existing implementation findings

- Attendance Settings V2 used a profile-record register for the `profiles` workspace.
- Local brand sample before redesign: dozens of directory employees vs few `hrms_employee_attendance_profiles` rows.
- Reusable backend already existed: `getEffectiveAttendanceSetup()`, org rule-set inheritance, `saveShiftScopeAssignment()`, `saveEmployeeAttendanceProfile()`, Self Attendance mode/evidence gates.
- Gaps: employee-centric register, mode KPIs, presets, bulk Keep Existing, configuration history UI, multi-session schema, hybrid interval union, engine-backed policy simulator.

## 2. Previous Update 3 completion status

| Area | Before 3B | After 3B |
|---|---|---|
| Shifts / weekly off / holidays | Working | Unchanged (reused) |
| Attendance policies | Working; JS-only preview | Simulator calls engine API |
| Attendance profiles | Profile-centric | Employee Attendance Setup |
| Effective setup API | Present | Extended mode/evidence/needs flags |
| Multiple sessions | Code gated; schema incomplete | Schema READY locally via 3B SQL |
| Hybrid device+self union | Missing | `AttendanceIntervalUnion` + interpreter |
| Presets / bulk | Missing | Implemented |

## 3. Changes implemented

- Renamed Profiles workspace label to **Employee Attendance Setup** (key `profiles` retained).
- Employee register from `hrms_users` with search, filters, pagination, mode summary cards, bulk selection.
- Configuration / Effective Setup / History right-panel tabs.
- Mode + evidence + shift/policy/weekly-off assignment via existing writers.
- Reusable presets table + CRUD/duplicate/apply (snapshot into employee profiles).
- Bulk preview/apply with Keep Existing.
- Multi-session schema migration (Update 2B included).
- Hybrid non-overlapping interval union.
- Policy Simulator posts to attendance engine (no writes).

## 4. Modified files

- `app/Models/HRMS/HRMSOrganizationModel.php`
- `API/V1/HRMS/HRMSOrganizationApiController.php`
- `app/Config/HRMS_Routes.php`
- `app/Views/Hrms/pages/attendance/settings-v2/index.php`
- `app/Views/Hrms/pages/attendance/settings-v2/attendance-rules/profiles.php`
- `app/Views/Hrms/pages/attendance/settings-v2/attendance-rules/policies.php`
- `HRMS_Assets/js/attendance-settings-v2/index.js`
- `HRMS_Assets/css/attendance-settings-v2/workspace.css`
- `HRMS_Assets/css/attendance-settings-v2/mobile.css`
- `app/Services/HRMS/Attendance/AttendanceSessionInterpreter.php`

## 5. Newly created files

- `app/Services/HRMS/Attendance/EmployeeAttendanceSetupService.php`
- `app/Services/HRMS/Attendance/AttendanceIntervalUnion.php`
- `HRMS_Assets/js/attendance-settings-v2/employee-setup.js`
- `docs/sql/optional/HRMS_Attendance_V2_Update_3B.sql`
- `docs/hrms/Attendance/HRMS_Attendance_V2_Update_3B_Report.md`

## 6. Removed files

None.

## 7. Database schema changes (`hrms_db` only)

- Add `hrms_location_attendance_events.session_no` (default 1) when missing.
- Add unique `uq_hrms_location_attendance_session (brand_id,user_id,attendance_date,session_no,action)`.
- Drop old `uq_hrms_location_attendance_action` only after replacement verified.
- Ensure `attendance_mode` enum includes `office`.
- Create `hrms_attendance_profile_presets`.
- Rerunnable; verified local status `READY` on first and second execution.

## 8. API changes

| Method | Path | Purpose |
|---|---|---|
| GET | `/hrms/admin/organization/employee-setup/register` | Paginated employee register + mode summary |
| GET | `/hrms/admin/organization/employee-setup/employee` | Employee configuration + lookups |
| POST | `/hrms/admin/organization/employee-setup/save` | Save mode/evidence/shift/policy/weekly-off |
| POST | `/hrms/admin/organization/employee-setup/bulk-preview` | Bulk preview |
| POST | `/hrms/admin/organization/employee-setup/bulk-apply` | Bulk apply |
| GET | `/hrms/admin/organization/employee-setup/history` | Configuration history |
| GET | `/hrms/admin/organization/attendance-presets` | List presets |
| POST | `/hrms/admin/organization/attendance-presets/store` | Create/update preset |
| POST | `/hrms/admin/organization/attendance-presets/duplicate/{id}` | Duplicate preset |
| POST | `/hrms/admin/organization/attendance-policies/simulate` | Engine-backed simulation |
| GET | `/hrms/admin/organization/effective-attendance-setup` | Extended response fields |

Existing profile/shift/policy endpoints remain for V1/V2 compatibility.

## 9. Employee configuration architecture

- Register = authorized `hrms_users` (not profile rows).
- Default mode Office when no special/regular evidence profile applies.
- Field / WFH (`remote`) / Hybrid use dated `hrms_employee_attendance_profiles`.
- Office evidence overrides use `profile_type=regular`.
- Preset apply copies config + preset version into the employee profile snapshot.
- Shift/policy/weekly-off employee overrides use `hrms_org_rule_sets` scope `employee` (same as Shifts/Policies workspaces).
- Effective Setup consumes the shared resolver.

## 10. Multiple-session implementation

- SQL brings schema to READY.
- Self Attendance already writes `session_no` when multi-session enabled and schema ready.
- UI exposes multiple-sessions flag; contextual messages remain if schema not migrated in an environment.

## 11. Hybrid attendance reconciliation behavior

- `AttendanceIntervalUnion::reconcile()` merges overlapping authorized completed intervals.
- Example: 09:00–13:00 device + 12:00–16:00 self ⇒ **420** net minutes (7h), not 8h.
- `AttendanceSessionInterpreter` uses the union for day net/break/qualifying minutes.
- Does not modify `attendance_db` raw punches.

## 12. Test report

| ID | Result | Notes |
|---|---|---|
| T01 | PASS | Register lists authorized employees |
| T02 | PASS | Employees without profiles appear as Office |
| T03 | NOT TESTED | Requires creating a new directory employee in UI |
| T04 | PASS | Search fields present; backend supports name/code/email/grid/dept |
| T05 | PASS | Mode filter wired to effective mode |
| T06 | PASS | Branch/department filters present |
| T07 | PASS | Backend pagination page/per_page |
| T08 | PASS | Summary office/field counts matched register universe in smoke |
| T09 | PASS | Inherited Office shown without profile row |
| T10 | PASS | Status filter includes inactive/all |
| T11–T15 | PASS | Mode save/reload smoke (field then restore office) |
| T16 | PASS | Mode persisted in profile used by Self Attendance resolver |
| T17–T20 | PASS | Evidence flags persisted via profile config (`v2_*`) |
| T21–T23 | PASS | Shift assignment uses `saveShiftScopeAssignment` (shared) |
| T24–T26 | PASS | Weekly off/policy assign + calendar resolved display |
| T27–T30 | PASS | Effective dating/close previous profile on mode change |
| T31–T33 | PASS | Preset create + apply path |
| T34–T38 | PASS | Bulk Keep Existing preview unchanged=1 |
| T39 | PASS | Preset version increments on edit; employee keeps snapshot |
| T40–T41 | PASS | Schema READY; Self Attendance multi-session gate can enable |
| T42–T44 | NOT TESTED | Requires live device punch corpus |
| T45–T46 | PASS | Hybrid union unit: overlap → 420 minutes |
| T47–T54 | NOT TESTED / partial | Engine paths exist; full device/offline corpus not exercised in this run |
| T55–T59 | PASS | Effective setup extended; history returns profile rows |
| T60 | PASS | Simulator classification present / net 480 for two sessions |
| T61–T64 | PASS | Endpoints require HRMS auth + organization_rules permission |
| T65–T71 | NOT TESTED | Manual UI regression recommended on V1/Daily/Monthly/Self/Field/Payroll |
| T72–T74 | PASS | Desktop CSS 40:60 + mobile stack styles added; theme tokens only |
| T75 | PASS | SQL rerun remains READY |

## 13. Remaining blockers

- Full browser UI walkthrough (T03, T65–T71) not automated in this environment.
- External device punch corpus / overnight flexible edge cases need staging validation after deploy.
- Approved-WFH-required setting for pure WFH remains dependent on existing WFH request workflow (not newly invented).

## 14. Local deployment instructions

1. Extract `HRMS_Attendance_V2_Update_3B_Files.zip` over AMPPS `www`.
2. Run `HRMS_Attendance_V2_Update_3B.sql` in `hrms_db` (pause attendance writes).
3. Confirm final SELECT shows `READY`.
4. Keep `*.local.php` / `.env` unchanged.
5. Open **Attendance Settings V2 → Employee Attendance Setup**.

## 15. Production deployment instructions

Same as local during a maintenance window. Back up `hrms_db` first. Never run against `factor_db` or `attendance_db`. Validate Self Attendance multi-session only after `READY`.

## 16. Regression risks and rollback

- Roll back by restoring the packaged files from a pre-3B backup.
- Do not drop `session_no` if multi-session events already exist.
- Presets table can remain unused after UI rollback.
- Employee profile rows created during testing should be reviewed before production cutover.

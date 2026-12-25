# Recruitment workspace continuity fix

## Outcome

Recruitment now has one canonical browser and partial-page experience. Legacy
`recruitment-v2-*` URLs, including Settings, resolve to the active governed V1
workspaces instead of loading a competing V2 page.

## Confirmed defect

The browser shell rewrote old Recruitment V2 hashes to V1, but the server still
accepted the corresponding `hrms/admin/page/recruitment-v2-*` partial endpoints
and rendered separate V2 views. A cached partial request or direct bookmarked
endpoint could therefore show a different Recruitment workflow and Settings
page than the sidebar. This made the Settings experience appear inconsistent or
missing depending on entry path.

## Remediation

- `HRMSController::page()` now converts each paused V2 workspace key to its V1
  equivalent immediately after normalising the requested page key.
- The shell route registry uses the same V1 partial as a defensive fallback.
- No Recruitment API, database table, schema, permission contract, Employee
  Master workflow, or V1 successful response shape was changed.

| Old key | Canonical workspace |
| --- | --- |
| `recruitment-v2-overview` | `recruitment-dashboard` |
| `recruitment-v2-hiring` | `recruitment-hiring-jobs` |
| `recruitment-v2-candidates` | `recruitment-candidate-pipeline` |
| `recruitment-v2-onboarding` | `recruitment-onboarding` |
| `recruitment-v2-settings` | `recruitment-setup` |

## Verification

- PHP lint passed for `app/Controllers/HRMS/HRMSController.php`.
- JavaScript syntax check passed for `HRMS_Assets/js/hrms.js`.
- `php spark routes` confirms both `recruitment-setup` and the legacy
  `recruitment-v2-settings` endpoint resolve through the page controller.
- Alias mapping assertion: 5/5 passed in both server and browser registries.
- `php tests/recruitment/setup_overview/run_setup_overview_validation.php`:
  13 PASS, 0 FAIL. It covered authenticated Settings loading, V1 response
  contract, read-only access, brand isolation, and fixture cleanup.
- Recruitment inline JavaScript validation: 19 scripts, 0 failures.
- `php tests/recruitment/final_v1_read_only.php`: 6 PASS, 0 FAIL, 1
  data-dependent skip.

Exact PHP 7.4.33 execution remains not run because the local CLI is PHP 8.2.31.
The edited code uses PHP 7.4-compatible syntax.

## Changed files

| File | Change | SHA-256 after change |
| --- | --- | --- |
| `app/Controllers/HRMS/HRMSController.php` | Server-side V2-to-V1 workspace alias resolution. | `CE5F4F0A98415CE4A55E803DFCD7A925B0D8A341ED77127690C9F75190C89159` |
| `HRMS_Assets/js/hrms.js` | Defensive V2 route fallback to canonical V1 partials. | `78DF71F54B81160658FF6033D2F0590703D2E8B543232AD2A4845424256D527E` |
| `docs/recruitment/RECRUITMENT_WORKSPACE_CONTINUITY_FIX.md` | This remediation record. | Generated with this change. |

No database changes were made.

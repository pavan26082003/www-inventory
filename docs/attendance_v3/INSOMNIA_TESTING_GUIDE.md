# Insomnia Testing Guide — Attendance V3

## Import

1. Open Insomnia → **Import** → `docs/attendance_v3/Insomnia_Attendance_V3_Complete.json`
2. Select environment **Local Ampps**
3. Set `ci_session` to your live HRMS cookie value from the browser (DevTools → Application → Cookies → `ci_session`)
4. Leave biometric / descriptor bodies empty until you intentionally run face tests

## Environment variables

| Variable | Default | Notes |
|---|---|---|
| `base_url` | `http://localhost` | Host only |
| `index` | `/index.php` | Front controller |
| `brand_id` | `BR26W3Z5V8AD` | Session still supplies brand for most APIs |
| `branch_id` | `BH26NDX76FG5` | Face-test requires this branch selected in HRMS UI session |
| `employee_id` | `3222` | HRMS employee id |
| `attendance_user_id` | `1` | Attendance mapping id |
| `ci_session` | *(empty)* | **Do not commit real cookies** |

Effective URL pattern:

```text
{{ _.base_url }}{{ _.index }}/hrms/admin/attendance/...
```

## Required headers (JSON APIs)

```http
Accept: application/json
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{ _.ci_session }}
```

For JSON POST/DELETE also set `Content-Type: application/json`.

## Safe order (GET first)

1. **Database health** — `GET …/db-health` (expect 200 when logged in as admin)
2. **Wrong directory URL** — `GET …/employee-directory` (expect **404** — documents the missing name)
3. **Working directory** — `GET …/employees/3222/directory` (expect 200)
4. **Status / face metadata** — GET status, face
5. **Protected images** — GET face-image/1, photo (binary)
6. **Direct public image** — optional separate request to `/files/attendance/Face_Recognition/...` (expect **403**)
7. **Daily data** — GET daily-data (read-only)
8. **Encrypted template sync** — GET face-templates/sync (admin; returns encrypted blobs only)
9. **Face-test health** — GET face-test/health (local/staging + branch selected)

## Write / biometric operations (marked in collection)

| Request | Risk |
|---|---|
| Register employee | Creates/updates attendance mapping |
| Upload / delete photo | Mutates files + DB paths |
| Enroll / revoke face | Biometric write |
| Face-test verify | Recognition only (prefer before punch) |
| Face-test punch | **Creates Check In/Out + Daily Attendance** — avoid unless intentionally testing |
| external-sync / device-db-sync / face-sync/run | Sync side effects |
| Manual save / corrections / locks | Payroll-impacting admin writes |

## Critical URL correction

| Do not use | Use instead |
|---|---|
| `/hrms/admin/attendance/employee-directory` | `/hrms/admin/attendance/employees/{{employee_id}}/directory` |

## Face-test prerequisites

- `writable/hrms-face-test.scope` contains `local` (or staging opt-in)
- Logged-in user has face enroll / attendance settings permission
- HRMS session branch is exactly `BH26NDX76FG5` (not “All branches”)
- Employee 3222 registered + enrolled
- Device row `hrms-face-attendance` active for brand/branch

## Expected unauthenticated responses

Most JSON APIs return:

```json
{"success":false,"message":"Session expired. Please sign in again."}
```

with HTTP **401**.

Missing routes return HTTP **404** (empty or framework 404 page).

## Security notes for testers

- Never paste real `ci_session` values into shared docs or git
- Never put live face descriptors or encrypted templates into committed fixtures
- Directory / status / face metadata APIs must not show plaintext biometrics
- Template sync returns encrypted payloads only for privileged sessions

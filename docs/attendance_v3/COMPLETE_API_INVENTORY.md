# Complete Attendance V3 API Inventory

Base URL pattern: `http://localhost/index.php{path}`  
Unless noted, APIs require HRMS browser session auth.

**Missing proposed URL:** `GET /hrms/admin/attendance/employee-directory` → **not implemented** (HTTP 404).

---

## Common conventions

| | |
|---|---|
| Auth | `Cookie: ci_session=…` + `X-Requested-With: XMLHttpRequest` |
| Success envelope | `{ "success": true, "message": "…", "data": {…} }` |
| Error envelope | `{ "success": false, "message": "…" }` (+ optional `data`) |
| Brand/branch | From HRMS session (Factor `BR…` / `BH…`) |
| Audience default | HRMS browser users (admin/HR), not external devices |

---

## 1. Database health

### Attendance DB health
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/db-health` |
| Controller | `AttendanceEmployeeApiController::health` |
| Auth | Session + admin-ish permissions (`users.manage` / `attendance.manage` / `attendance.settings.manage` / `*`) |
| Body | none |
| Read/Write | Read |
| Audience | HRMS browser admin |
| Status | **Implemented** |
| Verify | **HTTP** 401 unauth; team: **HTTP** 200 with session |

Example success `data`:

```json
{
  "configured": true,
  "connected": true,
  "schema_ready": true,
  "tables": {
    "users": true,
    "face_enrollments": true,
    "face_templates": true,
    "face_images": true,
    "face_data": true,
    "attendance_events": true,
    "attendance_devices": true,
    "hrms_face_enrollment_audit": true
  },
  "missing_columns": []
}
```

Expected codes: `200`, `401`, `403`, `503`

### External Attendance API health (outbound client)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/external-health` |
| Alias | `GET /api/v1/hrms/attendance/external-health` |
| Controller | `HRMSAttendanceApiController::attendance_api_health` |
| Status | **Implemented** (outbound/config health; not attendance_db schema) |
| Verify | **ROUTE** |

---

## 2. Employee directory and employee details

### Per-employee Attendance directory (consolidated) — **working URL**
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employees/{hrmsEmployeeId}/directory` |
| Example | `GET /hrms/admin/attendance/employees/3222/directory` |
| Controller | `AttendanceEmployeeApiController::directory` |
| Auth | Session + directory view (or self) |
| Returns | Employee identity, Factor brand/branch, attendance mapping, photo info, face enrollment metadata + protected image URLs |
| Templates? | **No** descriptors / no encryption keys |
| Read/Write | Read |
| Audience | HRMS browser |
| Status | **Implemented** |
| Verify | **HTTP** 401 unauth; **ROUTE** |

Example success shape for 3222:

```json
{
  "hrms_employee_id": 3222,
  "employee_code": "PMS-DEMO-SALES-EX2",
  "display_name": "Ananya Kapoor",
  "brand_id": "BR26W3Z5V8AD",
  "branch_id": "BH26NDX76FG5",
  "attendance": {
    "registered": true,
    "attendance_user_id": 1,
    "attendance_status": "active",
    "mapping_source": "attendance_system"
  },
  "photo": {
    "has_photo": true,
    "relative_path": "BR26W3Z5V8AD/BH26NDX76FG5/3222/profile/photo_….jpg",
    "protected_url": "…/hrms/admin/attendance/employees/3222/photo"
  },
  "face_enrollment": {
    "enrolled": true,
    "status": "enrolled",
    "enrollment_id": 2,
    "sample_count": 3,
    "enrolled_at": "2026-11-10 23:28:25",
    "images": [
      {
        "sample_index": 1,
        "relative_path": "BR26W3Z5V8AD/BH26NDX76FG5/3222/enroll/2/s1.jpg",
        "protected_url": "…/employees/3222/face-image/1"
      }
    ]
  }
}
```

### Proposed list URL (missing)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employee-directory` |
| Status | **Missing** |
| Verify | **HTTP** 404 |

### Registration / face status (lighter)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employees/{id}/status` |
| Controller | `AttendanceEmployeeApiController::status` |
| Status | **Implemented** |
| Verify | **HTTP** 401 |

### Face metadata only
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employees/{id}/face` |
| Controller | `AttendanceEmployeeApiController::faceMetadata` |
| Status | **Implemented** |
| Verify | **HTTP** 401 |

---

## 3. Employee Attendance registration

### Register / sync employee into attendance_db
| | |
|---|---|
| Method / URL | `POST /hrms/admin/attendance/employees/{id}/register` |
| Controller | `AttendanceEmployeeApiController::register` |
| Auth | Session + directory create/update (not self) |
| Body | none required |
| Read/Write | **Write** (creates/updates `attendance_db.users` + HRMS mapping) |
| Audience | HRMS browser |
| Status | **Implemented** |
| Verify | **ROUTE** / **SVC** |

Example success `data`: `{ "registered": true, "attendance_user_id": 1, "brand_id": "BR26…", "branch_id": "BH26…", "face_enrolled": true, "has_photo": true, … }`

Codes: `200`, `401`, `403`, `404`, `409`, `503`

---

## 4. JPEG face images and image retrieval

Storage root: `C:\Program Files\Ampps\www\files\attendance\Face_Recognition\`  
DB stores relative paths under that root.

### Get profile photo (binary)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employees/{id}/photo` |
| Response | `image/jpeg` (or png/webp) |
| Status | **Implemented** |
| Verify | **ROUTE** |

### Upload profile photo
| | |
|---|---|
| Method / URL | `POST /hrms/admin/attendance/employees/{id}/photo` |
| Body | `multipart/form-data` field `photo` |
| Read/Write | **Write** |
| Status | **Implemented** |
| Verify | **ROUTE** |

### Remove profile photo
| | |
|---|---|
| Method / URL | `DELETE /hrms/admin/attendance/employees/{id}/photo` |
| Read/Write | **Write** |
| Status | **Implemented** |
| Verify | **ROUTE** |

### Get enrollment sample JPEG (binary)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/employees/{id}/face-image/{sampleIndex}` |
| sampleIndex | `1` \| `2` \| `3` |
| Response | `image/jpeg` |
| Status | **Implemented** |
| Verify | **ROUTE**; path resolution **SVC**; public deny **HTTP** 403 |

### Direct public file URL
| | |
|---|---|
| Method / URL | `GET /files/attendance/Face_Recognition/{brand}/{branch}/{emp}/…` |
| Status | **Denied by design** |
| Verify | **HTTP** 403 |

---

## 5. Face enrollment and biometric templates

### Enroll / replace face (3 samples + JPEGs)
| | |
|---|---|
| Method / URL | `POST /hrms/admin/attendance/employees/{id}/face` |
| Controller | `AttendanceEmployeeApiController::enrollFace` |
| Auth | Session + face enroll / directory update + branch scope |
| Read/Write | **Write** (biometric) |
| Audience | HRMS browser staff |
| Status | **Implemented** |
| Verify | **ROUTE** / **SVC** |

Request JSON:

```json
{
  "consent_confirmed": true,
  "replace": false,
  "samples": [
    { "descriptor": ["/* 128 numbers */"], "image": "data:image/jpeg;base64,…" },
    { "descriptor": ["/* 128 numbers */"], "image": "data:image/jpeg;base64,…" },
    { "descriptor": ["/* 128 numbers */"], "image": "data:image/jpeg;base64,…" }
  ]
}
```

Response: face metadata + image path metadata (no descriptors).  
Codes: `200`, `401`, `403`, `413`, `422`, `503`

### Revoke face
| | |
|---|---|
| Method / URL | `DELETE /hrms/admin/attendance/employees/{id}/face` |
| Body | `{ "confirm": true, "reason": "at least 8 characters" }` |
| Read/Write | **Write** |
| Status | **Implemented** |
| Verify | **ROUTE** |

### Encrypted template sync (trusted clients)
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/face-templates/sync` |
| Controller | `AttendanceEmployeeApiController::syncFaceTemplates` |
| Auth | Session + `attendance.face.template_sync` / face enroll / settings / `*` |
| Returns | `descriptor_encrypted` (`HRMSFACE1:`…) only — **never plaintext** |
| Audience | Trusted recognition clients via HRMS admin session |
| Status | **Implemented** |
| Verify | **ROUTE** / **SVC** |

---

## 6. Face recognition

### Face Attendance Test — verify
| | |
|---|---|
| Method / URL | `POST /hrms/admin/attendance/face-test/verify` |
| Controller | `HRMSFaceAttendanceTestController::verify` |
| Auth | Session + face admin perms; Face Test enabled; single branch selected |
| Body | `{ "consent_for_test": true, "descriptor": [128 floats] }` |
| Read/Write | Read (match only; may rate-limit session attempts) |
| Audience | **Local/staging test terminal** |
| Status | **Implemented** |
| Verify | **ROUTE** / **SVC**; **HTTP** 401 unauth on health sibling |

Success match example:

```json
{
  "matched": true,
  "status": "matched",
  "attendance_user_id": 1,
  "hrms_employee_id": 3222,
  "employee_name": "Ananya Kapoor",
  "branch_id": "BH26NDX76FG5",
  "face_distance": 0.02,
  "candidates_compared": 1
}
```

No template bytes returned.

### Face test health / page
| Method / URL | Controller | Status | Verify |
|---|---|---|---|
| `GET /hrms/admin/attendance/face-test/health` | `::health` | Implemented | **HTTP** 401 |
| `GET /hrms/admin/page/face-attendance-test` | `::page` | Implemented (HTML) | **ROUTE** |

---

## 7. Face Check In

### Face Attendance Test punch — check_in
| | |
|---|---|
| Method / URL | `POST /hrms/admin/attendance/face-test/punch` |
| Body | `{ "consent_for_test": true, "punch_type": "check_in", "descriptor": [128 floats] }` |
| Behavior | Re-runs recognition server-side, then records Check In + Daily Attendance sync |
| Read/Write | **Write** |
| Audience | Local/staging test |
| Status | **Implemented** |
| Verify | **ROUTE** / **SVC** — **not punched in this audit** |

Duplicate same-day Check In → `duplicate: true`, `created: false`.

---

## 8. Face Check Out

Same endpoint as Check In with `"punch_type": "check_out"`.  
Requires prior Check In. **Not exercised in this audit.**

---

## 9. Attendance punch history

| Capability | Status |
|---|---|
| Dedicated `attendance_events` history JSON API | **Missing** as a first-class V3 employee/device endpoint |
| Closest reads | Daily attendance data, face-sync imports data, logs monitoring (separate) |
| Evidence | Events live in `attendance_db.attendance_events`; import status columns exist |

### Face sync imports listing
| | |
|---|---|
| Method / URL | `GET /hrms/admin/attendance/face-sync/imports-data` |
| Alias | `GET /api/v1/hrms/attendance/face-sync/imports-data` |
| Controller | `HRMSAttendanceApiController::face_imports_data` |
| Status | **Implemented** (import/history-ish UI data) |
| Verify | **ROUTE** |

---

## 10. Daily and monthly Attendance

| Method / URL | Controller | R/W | Status | Verify |
|---|---|---|---|---|
| `GET /hrms/admin/attendance/filters-data` | `filters_data` | R | Implemented | **HTTP** 401 on daily sibling |
| `GET /hrms/admin/attendance/daily-data` | `daily_data` | R | Implemented | **HTTP** 401 |
| `GET /hrms/admin/attendance/monthly-data` | `monthly_data` | R | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/manual-data` | `manual_data` | R | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/monthly/lock` | `monthly_lock` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/monthly/unlock` | `monthly_unlock` | W | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/daily/export` | `export_daily_attendance` | R | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/monthly/export` | `export_monthly_attendance` | R | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/monthly/report` | `monthly_report` | R | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/manual/save` | `save_manual_attendance` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/manual/bulk-save` | `bulk_save_manual_attendance` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/manual/import` | `import_manual_attendance` | W | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/manual/sample-template` | `download_manual_sample_template` | R | Implemented | **ROUTE** |

API v1 aliases (same controllers):

- `GET /api/v1/hrms/attendance/daily`
- `GET /api/v1/hrms/attendance/monthly`
- `GET /api/v1/hrms/attendance/manual`
- `GET /api/v1/hrms/attendance/filters`
- `GET /api/v1/hrms/attendance/corrections`

HTML pages (not JSON APIs): `…/page/daily-attendance`, `monthly-attendance`, `manual-attendance`, `attendance-workbench`, `attendance-corrections`.

### Self-service punch (GPS/camera; not face-db V3 engine)
| Method / URL | Notes | Status | Verify |
|---|---|---|---|
| `GET /hrms/admin/attendance/self/context` | Employee self context | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/self/punch` | Self punch | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/self/evidence/{id}` | Evidence photo | Implemented | **ROUTE** |

---

## 11. Device registration and authentication

| Capability | Status |
|---|---|
| HTTP API to register/list attendance devices | **Missing** |
| Device authorization for face punches | **Implemented in service** against `attendance_devices` table |
| Seeded local device | `device_uid=hrms-face-attendance`, brand `BR26W3Z5V8AD`, branch `BH26NDX76FG5`, status `active` |
| External device API keys / inbound integration routes | **Removed / not registered** |

Face punches authenticate the **HRMS admin session** and validate the configured device row; they are not open device credential endpoints.

---

## 12. Attendance synchronization

| Method / URL | Controller | R/W | Notes | Status | Verify |
|---|---|---|---|---|---|
| `POST /hrms/admin/attendance/external-sync` | `sync_external_attendance` | W | Outbound HTTP punch pull into HRMS | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/external-preview` | `attendance_api_preview` | R | Preview outbound feed | Implemented | **ROUTE** |
| `GET\|POST /hrms/admin/attendance/device-db-sync` | `sync_device_db_attendance` | W | Transitional direct-DB sync | Implemented | **ROUTE** |
| `GET\|POST /hrms/admin/attendance/face-sync/run` | same | W | Alias of device-db sync | Implemented | **ROUTE** |
| `GET\|POST /hrms/admin/attendance/demo-device-sync` | same | W | Demo alias | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/face-templates/sync` | `syncFaceTemplates` | R | Encrypted templates only | Implemented | **ROUTE** |
| Face punch Daily Attendance import | via `AttendanceFacePunchService` | W | On successful face-test punch | Implemented | **SVC** |

Aliases under `/api/v1/hrms/attendance/…` mirror external-sync / device-db-sync / face-sync.

---

## Corrections / workbench (related Attendance admin)

| Method / URL | R/W | Status | Verify |
|---|---|---|---|
| `GET /hrms/admin/attendance/corrections-data` | R | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/corrections/detail[/{id}]` | R | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/corrections/store` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/corrections/approve[/{id}]` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/corrections/reject[/{id}]` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/corrections/note[/{id}]` | W | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/corrections/export` | R | Implemented | **ROUTE** |
| `GET /hrms/admin/attendance/workbench/data` | R | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/workbench/leave/decision` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/workbench/overtime/decision` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/workbench/overtime/finalize` | W | Implemented | **ROUTE** |
| `POST /hrms/admin/attendance/workbench/overtime/close-no-payable` | W | Implemented | **ROUTE** |

---

## Deprecated / disabled / missing

| Item | Status |
|---|---|
| `GET …/attendance/employee-directory` | **Missing** (404) |
| `GET …/attendance/debug-db|debug-daily|debug-monthly` | Commented out / disabled |
| `POST …/attendance/recalculate-day` | Commented out (method not implemented) |
| Inbound `/attendance/integration/*` device APIs | Removed earlier; not present |
| Bulk directory list without employee id | Missing |
| Device CRUD HTTP APIs | Missing |
| Raw attendance_events history API | Missing |

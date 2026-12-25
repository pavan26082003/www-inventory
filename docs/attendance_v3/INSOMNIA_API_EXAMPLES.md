# HRMS Attendance V3 — Insomnia / HTTP examples

Base URL (local Ampps): `http://localhost/index.php`

All endpoints require an authenticated HRMS browser session cookie (`ci_session`) and CSRF header where the HRMS shell expects it.

Brand / Branch / Employee used in verification:
- Brand: `BR26W3Z5V8AD`
- Branch: `BH26NDX76FG5`
- HRMS Employee ID: `3222`

## 1. Attendance DB health

```
GET {{base}}/hrms/admin/attendance/db-health
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}
```

Expected: `schema_ready: true` with V3 tables including `face_enrollments`, `face_templates`, `face_images`.

## 2. Register employee in Attendance

```
POST {{base}}/hrms/admin/attendance/employees/3222/register
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}
```

Example success body:

```json
{
  "success": true,
  "message": "Employee registered or synchronized in the Attendance database.",
  "data": {
    "status": "registered",
    "registered": true,
    "attendance_user_id": 1,
    "hrms_employee_id": 3222,
    "brand_id": "BR26W3Z5V8AD",
    "branch_id": "BH26NDX76FG5",
    "face_enrolled": false,
    "has_photo": false
  }
}
```

## 3. Employee directory (consolidated; no templates)

```
GET {{base}}/hrms/admin/attendance/employees/3222/directory
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}
```

Returns employee details, Attendance mapping, photo metadata, and face-enrollment status. Never includes plaintext or encrypted descriptors.

## 4. Three-sample face enrollment

```
POST {{base}}/hrms/admin/attendance/employees/3222/face
Content-Type: application/json
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}

{
  "consent_confirmed": true,
  "replace": false,
  "samples": [
    { "descriptor": [/* 128 floats */], "image": "data:image/jpeg;base64,..." },
    { "descriptor": [/* 128 floats */], "image": "data:image/jpeg;base64,..." },
    { "descriptor": [/* 128 floats */], "image": "data:image/jpeg;base64,..." }
  ]
}
```

Example success:

```json
{
  "success": true,
  "data": {
    "face_enrolled": true,
    "enrollment_id": 1,
    "sample_count": 3,
    "enrollment_status": "enrolled",
    "images": [
      {
        "sample_index": 1,
        "relative_path": "BR26W3Z5V8AD/BH26NDX76FG5/3222/enroll/1/s1.jpg",
        "protected_url": "http://localhost/index.php/hrms/admin/attendance/employees/3222/face-image/1"
      }
    ]
  }
}
```

## 5. Protected enrollment JPEG

```
GET {{base}}/hrms/admin/attendance/employees/3222/face-image/1
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}
```

Returns `image/jpeg`. Direct `/files/attendance/Face_Recognition/...` URLs are denied by `.htaccess`.

## 6. Encrypted template sync (trusted clients only)

```
GET {{base}}/hrms/admin/attendance/face-templates/sync
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}
```

Returns `descriptor_encrypted` (`HRMSFACE1:` AES-GCM blobs) only. Never plaintext descriptors.

## 7. Face recognition (Face Attendance Test)

Requires Face Attendance Test enabled (`writable/hrms-face-test.scope` = `local`) and a single selected branch in session.

```
POST {{base}}/hrms/admin/attendance/face-test/verify
Content-Type: application/json
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}

{
  "consent_for_test": true,
  "descriptor": [/* 128 floats */]
}
```

## 8. Check In / Check Out

```
POST {{base}}/hrms/admin/attendance/face-test/punch
Content-Type: application/json
X-Requested-With: XMLHttpRequest
Cookie: ci_session={{session}}

{
  "consent_for_test": true,
  "punch_type": "check_in",
  "descriptor": [/* 128 floats */]
}
```

Use `"punch_type": "check_out"` for Check Out. Duplicate same-day actions return idempotent `duplicate: true`. Wrong brand/branch identities are rejected.

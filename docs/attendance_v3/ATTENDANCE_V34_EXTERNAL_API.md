# HRMS Attendance V3.4 — Dynamic company and branch

The external application authenticates with the same permanent Bearer token. The token does not carry a fixed brand or branch. Every request names the Factor company and branch, and HRMS reads or writes only that scope. No integration-grant row is required.

## Authorization flow

1. The Bearer token is hashed and compared with `app/Config/AttendanceExternalApi.php`. This identifies `face-app-primary` or `face-app-read-only` and checks the endpoint permission, HTTPS, and rate limit.
2. `brand_id` and `branch_id` are read from the query string on GET, or from the JSON body on POST and DELETE. Both are required. A missing value is **422** `SCOPE_REQUIRED`. A non-canonical id is **422** `SCOPE_INVALID`. Query and body values that disagree are **422** `SCOPE_CONFLICT`.
3. Employee, face, punch, and image operations then use only that brand and branch. An employee who is not in the selected pair is **404** `EMPLOYEE_NOT_IN_SCOPE`.

The existing Factor HTTP contracts require a signed-in person. There is no machine-token contract for brand, branch, or module checks, so the external API does not call Factor and does not read Factor tables. `hrms_attendance_integration_grants` is not used.

## Local requests

Base: `http://localhost/index.php/api/v1/hrms/attendance`

Headers for JSON:

```http
Authorization: Bearer YOUR_FIXED_TOKEN
Accept: application/json
Content-Type: application/json
```

POST and DELETE send `Content-Type: application/json`. JPEG download calls use `Accept: image/jpeg` and the same Authorization header. Do not put the token in the URL.

## Face verify and punch (descriptor only)

`POST /face/verify` and `POST /punch` accept a **128-float face-api descriptor** only. The external device (or browser terminal) extracts the descriptor with the same TinyFaceDetector + FaceRecognitionNet pipeline used for enrollment. HRMS matches with `AttendanceFaceTestService` (threshold **0.48**) and does not extract descriptors from photos.

| Accepted | Rejected |
|---|---|
| JSON `descriptor`: array of 128 finite numbers | Base64 image fields (`image`, `image_base64`, `face_image`, `photo`) |
| | `multipart/form-data` image uploads |
| | Missing or non-128 descriptor |

Image-only or multipart verify/punch requests return **422** `DESCRIPTOR_REQUIRED`.

### Verify (cURL)

```bash
curl -s -X POST "http://localhost/index.php/api/v1/hrms/attendance/face/verify" \
  -H "Authorization: Bearer YOUR_FIXED_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"brand_id\":\"BR26W3Z5V8AD\",\"branch_id\":\"BH26NDX76FG5\",\"consent_confirmed\":true,\"descriptor\":[/* 128 floats */]}"
```

### Punch (cURL)

```bash
curl -s -X POST "http://localhost/index.php/api/v1/hrms/attendance/punch" \
  -H "Authorization: Bearer YOUR_FIXED_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"brand_id\":\"BR26W3Z5V8AD\",\"branch_id\":\"BH26NDX76FG5\",\"consent_confirmed\":true,\"punch_type\":\"check_in\",\"client_event_id\":\"device-event-00000001\",\"descriptor\":[/* 128 floats */]}"
```

### Typical responses

- Match (verify): HTTP 200, `matched` true, employee fields, `punch_recorded` false.
- No match (verify): HTTP 200, `matched` false.
- No match (punch): HTTP 422 `FACE_NOT_MATCHED` — attendance not saved.
- Missing/invalid descriptor or image payload: HTTP 422 `DESCRIPTOR_REQUIRED` or `VALIDATION_FAILED`.
- Bad token: HTTP 401.
- Cross brand/branch: HTTP 403 `OUT_OF_SCOPE` or 422 scope errors.

Descriptor matching does not prove liveness.

| Method | URL and scope |
|---|---|
| GET | `/employees?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5&page=1&limit=50` |
| GET | `/employees/3302?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5` |
| POST | `/employees/3302/register` with body `{"brand_id":"BR26W3Z5V8AD","branch_id":"BH26NDX76FG5"}` |
| GET | `/employees/3302/photo?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5` |
| GET | `/employees/3302/face?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5` |
| POST | `/employees/3302/face` with `brand_id`, `branch_id`, `consent_confirmed`, `replace`, and `samples` |
| DELETE | `/employees/3302/face` with `brand_id`, `branch_id`, `confirm: true`, and `reason` |
| GET | `/employees/3302/face-images?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5` |
| GET | `/employees/3302/face-images/1?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5` |
| POST | `/face/verify` with `brand_id`, `branch_id`, `consent_confirmed`, and `descriptor` |
| POST | `/punch` with `brand_id`, `branch_id`, `consent_confirmed`, `punch_type`, `client_event_id`, and `descriptor` |
| GET | `/records?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5&from=2026-11-11&to=2026-11-11&employee_id=3302` |
| GET | `/punches?brand_id=BR26W3Z5V8AD&branch_id=BH26NDX76FG5&from=2026-11-11&to=2026-11-11&employee_id=3302` |

Prefix every path with `http://localhost/index.php/api/v1/hrms/attendance`. Production uses `https://efactor.tech/api/v1/hrms/attendance` and the same parameters.

Optional list filters remain `employee_id`, `employee_code`, `search`, `status`, `face_enrolled`, `page`, and `limit`. Records and punches still limit the date range to 31 days.

The external routes do not use a CodeIgniter filter alias. `AttendanceExternalAuthGuard` runs at the start of each controller action. Do not add `attendanceexternal` to the shared `app/Config/Filters.php`.

## Deployment

Do not apply `writable/sql/attendance_v3/04_attendance_v34_integration_grants.sql`. The external API does not read that table.

Upload (descriptor-only restore):

- `API/V1/HRMS/AttendanceExternalApiController.php`
- `app/Services/HRMS/Attendance/AttendanceExternalScopeResolver.php`
- `docs/attendance_v3/ATTENDANCE_V34_EXTERNAL_API.md`

Keep browser enrollment assets (`HRMS_Assets/js/attendance-face-api.min.js` and `HRMS_Assets/models/attendance-face/`). No Node.js, npm, embedding service, or `.env` is required for verify/punch.

### Delete on the server if previously uploaded

- `app/Services/HRMS/Attendance/AttendanceFaceDescriptorExtractor.php`
- `app/Config/HRMSFaceEmbed.php`
- `app/Config/HRMSFaceEmbed.local.php`
- `app/Config/HRMSFaceEmbed.local.php.example`
- `tools/attendance-face-embed/` (entire folder, including `node_modules` if present)

Do not replace `hrms_db` or `attendance_db`, and do not upload the token file.

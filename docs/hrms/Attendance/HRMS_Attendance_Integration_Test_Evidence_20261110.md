# Attendance Integration API — Test Evidence (2026-11-10)

Command:

```bash
php tests/hrms/attendance_integration_api_verify.php
```

Scope brand/branch used by discovery: `BR26W3Z5V8AD` / `BH26NDX76FG5` (local staging DB).

| Case | Result | Evidence |
|------|--------|----------|
| Unauthorized token rejection | PASS | HTTP 401 |
| Integration health | PASS | HTTP 200 schema_ready=true |
| Employee list | PASS | HTTP 200 total=48 |
| Employee detail | PASS | HTTP 200 id=3225 |
| Registration status | PASS | HTTP 200 |
| Face status | PASS | HTTP 200 |
| Invalid enrollment payload | PASS | HTTP 422 three samples required |
| Invalid verify descriptor | PASS | HTTP 422 128 values required |
| recognized=true alone | PASS | HTTP 422 descriptor required |
| Cross-brand rejection | PASS | HTTP 403 |
| Daily attendance | PASS | HTTP 200 |
| Monthly attendance | PASS | HTTP 200 |
| Punch retrieval | PASS | HTTP 200 |
| Face verify (real descriptor) | BLOCKED | Needs consented capture |
| Valid punch ingest | BLOCKED | Needs consented capture |
| Duplicate punch | BLOCKED | Needs consented capture |

Summary: **passed=13 failed=0 blocked=3**

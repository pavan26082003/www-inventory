All Tracking success bodies use this wrapper:

```json
{
  "success": true,
  "message": "...",
  "build": "20261113b",
  "data": { }
}
```

HRMS bridge success bodies use:

```json
{
  "success": true,
  "message": "...",
  "data": { }
}
```

Auth for Tracking: Cookie `ci_session=...`  
Auth for HRMS bridge: same cookie + CSRF (`rise_csrf_cookie` / `X-CSRF-TOKEN`)

---

## 1. Health

**GET** `http://localhost/API/V1/Tracking/health.php`

**Expected 200**
```json
{
  "success": true,
  "message": "Tracking and HRMS employee databases are reachable.",
  "build": "20261113b",
  "data": {
    "api": "tracking_health",
    "tracking_database": "connected",
    "tracking_sessions": "available",
    "hrms_employee_store": "available",
    "time": "2026-12-05 10:50:00"
  }
}
```

**Expected 503** if HRMS DB probe fails
```json
{
  "success": false,
  "message": "Tracking database is reachable but HRMS employee verification is unavailable.",
  "build": "20261113b",
  "data": {
    "api": "tracking_health",
    "tracking_database": "connected",
    "tracking_sessions": "available",
    "hrms_employee_store": "unavailable",
    "time": "2026-12-05 10:50:00"
  }
}
```

---

## 2. Start session

**POST** `http://localhost/API/V1/Tracking/sessions.php?action=start`

**Headers**
```http
Content-Type: application/json
Accept: application/json
Cookie: ci_session=YOUR_SESSION
```

**Body**
```json
{
  "source_module": "hrms",
  "purpose": "field_work",
  "reference_type": "hrms_field_assignment",
  "reference_id": "123",
  "latitude": 19.0760,
  "longitude": 72.8777,
  "accuracy_meters": 20
}
```

**Expected 200 (new session)**
```json
{
  "success": true,
  "message": "Tracking session started.",
  "build": "20261113b",
  "data": {
    "session_id": 4551,
    "session_no": "TRK-20261205-105000-A1B2C3",
    "status": "active",
    "started_at": "2026-12-05 10:50:00"
  }
}
```

**Expected 200 (reused open session)**
```json
{
  "success": true,
  "message": "Tracking session started.",
  "build": "20261113b",
  "data": {
    "session_id": 4551,
    "session_no": "TRK-20261205-104500-AABBCC",
    "status": "active",
    "started_at": "2026-12-05 10:45:00",
    "reused": true,
    "session": {
      "id": 4551,
      "session_no": "TRK-20261205-104500-AABBCC",
      "status": "active",
      "source_module": "hrms",
      "purpose": "field_work",
      "reference_type": "hrms_field_assignment",
      "reference_id": "123",
      "factor_user_id": 177,
      "hrms_user_id": 41,
      "started_at": "2026-12-05 10:45:00"
    }
  }
}
```

**Expected 401 (no cookie)**
```json
{
  "success": false,
  "message": "Tracking authentication required. Please log in to the ERP portal first.",
  "build": "20261113b",
  "data": {
    "reason": "no_session_cookie"
  }
}
```

---

## 3. Show session

**GET** `http://localhost/API/V1/Tracking/sessions.php?action=show&session_id=4551`

**Expected 200**
```json
{
  "success": true,
  "message": "Tracking session loaded.",
  "build": "20261113b",
  "data": {
    "session": {
      "id": 4551,
      "session_no": "TRK-20261205-105000-A1B2C3",
      "brand_id": "BR26W3Z5V8AD",
      "branch_id": "BH26NDX76FG5",
      "source_module": "hrms",
      "purpose": "field_work",
      "reference_type": "hrms_field_assignment",
      "reference_id": "123",
      "factor_user_id": 177,
      "hrms_user_id": 41,
      "status": "active",
      "started_at": "2026-12-05 10:50:00",
      "ended_at": null,
      "last_lat": 19.0760,
      "last_lng": 72.8777,
      "last_seen_at": "2026-12-05 10:50:00"
    }
  }
}
```

**Expected 400**
```json
{
  "success": false,
  "message": "Missing session_id.",
  "build": "20261113b",
  "data": {}
}
```

---

## 4. Send location

**POST** `http://localhost/API/V1/Tracking/location.php`

**Body**
```json
{
  "session_id": 4551,
  "latitude": 19.0765,
  "longitude": 72.8780,
  "accuracy_meters": 15,
  "speed_mps": 1.2,
  "heading": 90,
  "captured_at_device": "2026-12-05 10:50:30",
  "app_state": "foreground",
  "provider": "browser_gps"
}
```

**Expected 200**
```json
{
  "success": true,
  "message": "Location point saved.",
  "build": "20261113b",
  "data": {
    "success": true,
    "message": "Location point saved.",
    "point_id": 98201,
    "validation": {
      "ok": true,
      "status": "valid",
      "errors": [],
      "warnings": []
    },
    "geofence": null
  }
}
```

If destination geofence is set on the session, `geofence` can look like:
```json
"geofence": {
  "inside": true,
  "distance_meters": 42.15,
  "radius_meters": 100
}
```

**Expected 400 (inactive session)**
```json
{
  "success": false,
  "message": "Tracking session is not active.",
  "build": "20261113b",
  "data": {
    "success": false,
    "message": "Tracking session is not active.",
    "reason": "session_inactive"
  }
}
```

---

## 5. Batch locations

**POST** `http://localhost/API/V1/Tracking/location.php?action=batch`

**Body**
```json
{
  "session_id": 4551,
  "batch_id": "WEB-TEST-1",
  "points": [
    {
      "latitude": 19.0766,
      "longitude": 72.8781,
      "accuracy_meters": 12,
      "captured_at_device": "2026-12-05 10:50:40",
      "sequence_no": 1,
      "provider": "browser_gps"
    },
    {
      "latitude": 19.0767,
      "longitude": 72.8782,
      "accuracy_meters": 12,
      "captured_at_device": "2026-12-05 10:50:50",
      "sequence_no": 2,
      "provider": "browser_gps"
    }
  ]
}
```

**Expected 200**
```json
{
  "success": true,
  "message": "Location batch processed.",
  "build": "20261113b",
  "data": {
    "saved": 2,
    "failed": 0
  }
}
```

Partial save example:
```json
{
  "success": true,
  "message": "Location batch processed.",
  "build": "20261113b",
  "data": {
    "saved": 1,
    "failed": 1
  }
}
```

---

## 6. Heartbeat

**POST** `http://localhost/API/V1/Tracking/heartbeat.php`

**Body**
```json
{
  "session_id": 4551,
  "app_state": "foreground",
  "network_state": "online",
  "battery_level": 80,
  "is_charging": 0,
  "gps_permission_state": "granted",
  "location_permission_state": "granted",
  "sent_at_device": "2026-12-05 10:51:00"
}
```

**Expected 200**
```json
{
  "success": true,
  "message": "Heartbeat saved.",
  "build": "20261113b",
  "data": {
    "heartbeat_id": 12044
  }
}
```

**Expected 409**
```json
{
  "success": false,
  "message": "Tracking session is not active.",
  "build": "20261113b",
  "data": {
    "reason": "session_inactive",
    "session_status": "completed"
  }
}
```

**Expected 405** if you use GET
```json
{
  "success": false,
  "message": "Heartbeat endpoint requires POST.",
  "build": "20261113b",
  "data": {}
}
```

---

## 7. Live sessions

**GET**  
`http://localhost/API/V1/Tracking/map.php?action=live&source_module=hrms&reference_type=hrms_field_assignment&reference_id=123`

**Expected 200**
```json
{
  "success": true,
  "message": "Live sessions loaded.",
  "build": "20261113b",
  "data": {
    "sessions": [
      {
        "id": 4551,
        "session_no": "TRK-20261205-105000-A1B2C3",
        "status": "active",
        "source_module": "hrms",
        "reference_type": "hrms_field_assignment",
        "reference_id": "123",
        "factor_user_id": 177,
        "hrms_user_id": 41,
        "last_lat": 19.0767,
        "last_lng": 72.8782,
        "last_seen_at": "2026-12-05 10:50:50",
        "last_heartbeat_at": "2026-12-05 10:51:00",
        "live_status": "live"
      }
    ]
  }
}
```

Empty scope:
```json
{
  "success": true,
  "message": "Live sessions loaded.",
  "build": "20261113b",
  "data": {
    "sessions": []
  }
}
```

---

## 8. Route

**GET**  
`http://localhost/API/V1/Tracking/map.php?action=route&session_id=4551&limit=1000`

**Expected 200**
```json
{
  "success": true,
  "message": "Route loaded.",
  "build": "20261113b",
  "data": {
    "session": {
      "id": 4551,
      "status": "active",
      "source_module": "hrms",
      "reference_type": "hrms_field_assignment",
      "reference_id": "123"
    },
    "points": [
      {
        "id": 98201,
        "session_id": 4551,
        "latitude": 19.0765,
        "longitude": 72.8780,
        "accuracy_meters": 15,
        "captured_at_device": "2026-12-05 10:50:30",
        "validation_status": "valid",
        "provider": "browser_gps"
      }
    ],
    "proofs": [],
    "events": [
      {
        "id": 1,
        "session_id": 4551,
        "event_type": "session_started",
        "title": "Tracking session started"
      }
    ],
    "exceptions": []
  }
}
```

---

## 9. Stop session

**POST** `http://localhost/API/V1/Tracking/sessions.php?action=stop`

**Body**
```json
{
  "session_id": 4551
}
```

**Expected 200**
```json
{
  "success": true,
  "message": "Tracking session stopped.",
  "build": "20261113b",
  "data": {
    "id": 4551,
    "session_no": "TRK-20261205-105000-A1B2C3",
    "status": "completed",
    "started_at": "2026-12-05 10:50:00",
    "ended_at": "2026-12-05 11:05:00",
    "source_module": "hrms",
    "reference_type": "hrms_field_assignment",
    "reference_id": "123"
  }
}
```

Stopping an already completed session is idempotent and still returns that session row.

---

## 10. HRMS link-secure

**POST** `http://localhost/index.php/hrms/admin/field-operations/tracking/link-secure`

**Headers**
```http
Content-Type: application/json
Accept: application/json
X-Requested-With: XMLHttpRequest
X-CSRF-TOKEN: SAME_AS_COOKIE
Cookie: ci_session=YOUR_SESSION; rise_csrf_cookie=SAME_AS_TOKEN
```

**Body**
```json
{
  "assignment_id": 123,
  "tracking_session_id": 4551,
  "tracking_session_no": "TRK-20261205-105000-A1B2C3",
  "tracking_started_at": "2026-12-05 10:50:00",
  "work_date": "2026-12-05",
  "rise_csrf_token": "SAME_AS_TOKEN"
}
```

**Expected 200**
```json
{
  "success": true,
  "message": "Tracking session linked to assignment.",
  "data": []
}
```

**Expected 422**
```json
{
  "success": false,
  "message": "Unable to link tracking session. Validation failed — check that the session belongs to your account and references this assignment.",
  "data": []
}
```

---

## 11. HRMS active-work

**GET** `http://localhost/index.php/hrms/admin/field-operations/active-work`

**Expected 200 (active)**
```json
{
  "success": true,
  "message": "Active field work recovered.",
  "data": {
    "has_active_session": true,
    "assignment_id": 123,
    "session_id": 4551,
    "session_no": "TRK-20261205-105000-A1B2C3",
    "work_started_at": "2026-12-05 10:50:00",
    "tracking_live_status": "live",
    "lifecycle": {},
    "assignment": {
      "id": 123,
      "status": "tracking_active",
      "tracking_session_id": 4551
    }
  }
}
```

**Expected 200 (none)**
```json
{
  "success": true,
  "message": "No active field work.",
  "data": {
    "has_active_session": false
  }
}
```

---

## 12. HRMS route-summary

**GET** `http://localhost/index.php/hrms/admin/field-operations/route-summary?assignment_id=123`

**Expected 200**
```json
{
  "success": true,
  "message": "Route summary loaded.",
  "data": {
    "assignment_id": 123,
    "tracking_session_id": 4551,
    "points": [],
    "distance_meters": 0,
    "proof_count": 0
  }
}
```

The exact keys inside `data` depend on the assignment’s linked session evidence. Treat this as HRMS-assembled Tracking evidence, not the raw Tracking route payload.

---

## Quick pass/fail checklist

| Call | Pass if |
|---|---|
| health | `success=true`, `tracking_sessions=available` |
| start | `data.session_id` is a positive integer |
| show | `data.session.reference_type = hrms_field_assignment` |
| location | `data.point_id` present |
| batch | `data.saved >= 1` |
| heartbeat | `data.heartbeat_id` present |
| live | `data.sessions` is an array |
| stop | `data.status = completed` |
| link-secure | `message` says linked |
| active-work | if linked, `has_active_session=true` |

If you want, I can next give you one Insomnia/Postman collection JSON with these 12 requests prefilled.
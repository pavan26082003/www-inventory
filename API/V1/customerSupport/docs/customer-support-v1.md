# Customer Support API v1

Canonical files: `API/V1/customerSupport`  
Canonical URL: `/api/v1/customer-support`  
Filesystem-style alias: `/API/V1/customerSupport`  
Deprecated alias: `/api/v1/customer-service` (previous consolidation path; same handlers)

These endpoints call existing Customer Support services. They do not replace the internal UI or Customer Portal. They never write `cs_tickets` directly.

Internal workspace is always tenant `1` / brand `27` via `SupportWorkspaceService`. Request bodies cannot override tenant or brand.

## Authentication

Reuse of Build 18 `IntegrationAuthService` (E-Factor V1 has no shared token platform; Finance/DMS use module-specific clients):

- Module/service: `Authorization: Bearer {secret}` or `X-CS-Integration-Key: {secret}`
- Optional known actor: `X-CS-Actor-User: {factor_user_id}` (digits only)
- Authenticated E-Factor session users may call the same endpoints. Session identity is preserved.
- Token APIs are CSRF-excluded (`api/v1/customer-support.*+`, `API/V1/customerSupport.*+`, and the deprecated `api/v1/customer-service.*+`). Browser session CSRF still follows `Config\App::$csrf_protection`.

Invalid/missing credentials: `401 UNAUTHORIZED`.

Rate limit: 120 requests/minute per integration client (`429 RATE_LIMITED`). This reuses Build 18 `IntegrationAuthService`; there is no second limiter in this folder.

## Scopes

Scopes are separate from Customer Support RBAC. Both must pass for session users.

| Scope | Default on new module clients | Use |
|---|---|---|
| `tickets:create` | yes | Create ticket |
| `tickets:read` | yes | List, get, summary, conversation, metadata, record lookup |
| `tickets:reply` | yes | Public reply |
| `tickets:attachments` | yes | Public attachments |
| `tickets:internal_note` | **no** | Compatibility only; not a standard module API |

Wrong scope: `403 FORBIDDEN`.

Module credentials are locked to their configured `module_code`. An HRMS client cannot set `source_module=FINANCE` or query Finance records.

`customer_id`, `customer_company_id`, and `factor_user_id` from the payload are not trusted blindly. Customer resolution uses existing Customer Support identity logic.

## Envelope

Success:

```json
{"success": true, "data": {}, "meta": {}}
```

Error:

```json
{"success": false, "error": {"code": "VALIDATION_ERROR", "message": "Validation failed.", "fields": {}}}
```

HTTP: `200`, `201`, `401`, `403`, `404`, `409`, `422`, `429` (120 requests/minute per client), `500` sanitized.

Responses never include SQL, filesystem paths, stack traces, SMTP passwords, or API secrets.

## Idempotency

`POST /tickets` accepts `Idempotency-Key`.

- Same key + same payload → original result (`meta.replayed: true`), no second ticket.
- Same key + different payload → `409 IDEMPOTENCY_CONFLICT`.

Stored as a SHA-256 request hash in `cs_api_idempotency` (Build 18).

## Privacy

Default responses omit:

- Internal notes and internal attachments
- Assigned-team / routing internals
- Automation/SLA/admin configuration
- Notification preferences
- CSAT private comments
- API credentials

Conversation and activity drop internal events.

---

## GET /metadata

Auth: `tickets:read`

Priorities, customer-facing statuses, products, registered module codes.

Slices (same auth):

- `GET /metadata/priorities`
- `GET /metadata/products`
- `GET /metadata/categories` (distinct `product_type` values from products; not a second catalog)
- `GET /metadata/statuses`

---

## POST /tickets

Auth: `tickets:create`

```json
{
  "subject": "Attendance not updating",
  "description": "Attendance is missing for this employee.",
  "priority": "High",
  "product_id": 4,
  "source_module": "HRMS",
  "customer_id": 12,
  "context": {
    "record_type": "Attendance",
    "record_id": "458",
    "record_reference": "ATT-458",
    "deep_link": "/hrms/attendance/458"
  }
}
```

`customer_id` must already exist in Customer Support. `product_id` may be omitted when an active product matches `source_module`. Channel is `API`. Module is stored as integration context.

Side effects use existing TicketService: numbering, routing, SLA, automation, notifications, activity.

`javascript:` and `data:` deep links are rejected. `context_json` is capped and cannot store secrets.

Created:

```json
{
  "success": true,
  "data": {
    "ticket_number": "TKT-2026-00000008",
    "subject": "Attendance not updating",
    "status": "New",
    "priority": "High",
    "source": "API",
    "source_module": "HRMS"
  }
}
```

---

## GET /tickets

Auth: `tickets:read`

Paginated integration-linked tickets (primary context only).

Query whitelist: `status`, `priority`, `source_module`, `record_type`, `product_id`, `page`, `per_page`.

`per_page` maximum is `100`. Larger values are clamped.

Module clients are forced to their own `source_module`.

---

## GET /tickets/{ticketNumber}

Auth: `tickets:read`

Safe ticket + primary integration context. Module clients may only read tickets linked to their module. Session users use existing ticket data scope.

---

## GET /tickets/{ticketNumber}/summary

Auth: `tickets:read`

Lightweight status for embedding: ticket_number, subject, status, priority, product, source_module, created_at, updated_at, resolved_at.

Safe SLA status is included only when a session user has `sla.view`.

---

## GET /tickets/{ticketNumber}/conversation

Auth: `tickets:read`

Public messages and public attachments only.

---

## POST /tickets/{ticketNumber}/replies

Auth: `tickets:reply`

JSON `{ "message": "..." }` or multipart `message` + `attachments[]`.

Uses `TicketService::addReply()`. Next-response SLA, automation, notifications, and email follow existing ticket logic.

---

## POST /tickets/{ticketNumber}/attachments

Auth: `tickets:attachments`

Same public reply/attachment path. Existing size, MIME, extension, and count rules apply. Filesystem paths are not accepted. Storage paths are not returned.

---

## GET /integrations/{module}/{recordType}/{recordId}/tickets

Auth: `tickets:read`

Example: `/api/v1/customer-support/integrations/HRMS/Attendance/458/tickets?page=1&per_page=25`

Returns only tickets linked to that source record. `per_page` max 100. Sort whitelist: `created_at`, `updated_at`, `priority`.

An HRMS credential cannot query Finance records.

---

## Compatibility

| Old | Status |
|---|---|
| `/api/v1/customer-service/...` | URL alias only. Same `Api\V1\customerSupport` controllers. Deprecated for new callers. |
| `app/Controllers/CustomerSupport/Api/V1/*` | Compatibility stubs. Do not add logic there. |
| `POST .../internal-notes` | Retained for Build 18 clients with `tickets:internal_note`. Not a standard module API. |
| `GET .../activity` | Retained public activity summary. |

Deprecated: do not add new callers to `/api/v1/customer-service`. Use `/api/v1/customer-support`.

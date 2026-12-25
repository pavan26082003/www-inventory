# Recruitment communications scheduler (HTTP)

Do **not** use `php spark recruitment:communications` (quarantined).

## Endpoint

`POST /hrms/admin/recruitment/communications/process-due`

Also mirrored under the nested API group:
`POST .../recruitment/communications/process-due`

## Auth options

1. **Logged-in HR session** with `communications.manage` (brand from session).
2. **Scheduler token** (preferred for overnight cron):
   - Environment: `HRMS_RECRUITMENT_SCHEDULER_TOKEN` (no hardcoded default)
   - Header: `X-HRMS-Recruitment-Scheduler-Token: <token>`
   - Body/query: `brand_id` (required), `limit` optional (1–200, default 100)

## Example (Windows Task Scheduler / curl)

```bash
curl -X POST "https://YOUR_HOST/hrms/admin/recruitment/communications/process-due" ^
  -H "X-HRMS-Recruitment-Scheduler-Token: %HRMS_RECRUITMENT_SCHEDULER_TOKEN%" ^
  -H "Content-Type: application/json" ^
  -d "{\"brand_id\":1,\"limit\":100}"
```

## Backup path

Guarded Recruitment API requests still opportunistically tick up to 5 due rows via `tickDueRecruitmentCommunications()`.

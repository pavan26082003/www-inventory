# Control Center file storage

Uploads for brands and branches are stored here (not in `files/`).

- `brands/logos/` — brand logos (1:1 @ 512×512 when possible)
- `brands/docs/` — brand documents
- `branches/photos/` — branch photos
- `tmp/` — temporary uploads

## Databases

**factor_db2** (org for Control Center):
- `brands`, `branches`, `access`, `subscriptions` (+ `users` for owners)
- `brands.logo_path` stores a **relative** path only, e.g. `ControlCenter/brands/logos/brand-logo-….png`

**karat_db** (monitoring / requests / info):
- `modules`, `settings`, `audit_logs`, `activity_logs`
- `requests` + `request_*`
- `notifications`, `module_events`, integration tables

Legacy ERP code still uses `erp_db.erp_*` names via compatibility views that point at `karat_db`.

PHP execution is denied via `.htaccess`. Do not put application code in this folder.

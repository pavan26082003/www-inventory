# After State

Run ID: `20260731_102927`

## Runtime foundation

- Procurement now uses the single CodeIgniter group `procurement` from `Config\Database`.
- That group selects `procurement_db` and accepts `PROCUREMENT_DB_*` environment overrides.
- Native Procurement users obtain the same authoritative group configuration; credentials and database names are no longer duplicated.
- Procurement ERP reads use `Config\ERP_Database::ci()` and no longer fall back to the website/default or Procurement connection.
- `/index.php/procurement/health?brand_id=1` returned HTTP 200 and proved real reads from all required workflow tables.
- All Finance API controllers and routes use `Api\V1\finance` under the existing singular `Api` mapping.
- `/index.php/api/v1/finance/health` returned HTTP 200.
- `Config\ErpIntegration` exists with safe, validated defaults.
- A Spark CLI and `integrations:consume` / `integrations:diagnose` commands are installed.
- Runtime state, retry history, locks, target references, correlation IDs, idempotency keys, retry scheduling, and dead-letter storage are installed as ERP sidecar tables.

## Subscription state

Finance subscriptions were inserted for every branch scope that already had active/trial Procurement and for which the global Finance module is active. Existing Finance rows would not be overwritten.

| Brand | Inventory | Procurement | Finance |
|---:|---|---|---|
| 1 | active/internal_erp | active/internal_erp | active/internal_erp |
| 2 | active/internal_erp | active/internal_erp | active/internal_erp |
| 3 | active/internal_erp | active/internal_erp | active/internal_erp |

The read-only brand-1 diagnostic reports all three modules active, subscribed, and integration-enabled. Procurement and Finance have registered runtime consumers; Inventory still needs Phase 2 consumer adaptation.

## No-replay proof

After schema installation, HTTP probes, model reads, service instantiation, diagnostic execution, and consumer dry-run:

- `erp_integration_runtime_states`: 0 rows
- `erp_integration_attempt_history`: 0 rows
- `proc_item_references`: 0 rows
- MIR status counts remain pending 12, approved 16, processing 30, completed 61.
- Inventory, Procurement, and Finance business row counts remain equal to the captured baseline.

The consumer defaults to no-write. Write mode is blocked because:

- `ERP_INTEGRATION_CONSUMERS` is not enabled.
- Neither `ERP_INTEGRATION_MIN_MESSAGE_ID` nor `ERP_INTEGRATION_NOT_BEFORE` is configured.
- Historical replay additionally requires `ERP_INTEGRATION_ALLOW_HISTORICAL_REPLAY=1` and an explicit CLI flag.

## Runtime validation snapshot

| Check | Result |
|---|---|
| Procurement authoritative DB group | PASS (`procurement_db`) |
| Procurement workflow model reads | PASS |
| Procurement HTTP health/read proof | PASS, HTTP 200 |
| Finance concrete API controller autoload | PASS, 29/29 |
| Finance API route targets | PASS, 126/126 |
| Finance HTTP health | PASS, HTTP 200 |
| Finance protected route resolution | Resolved; HTTP 502 from its upstream user dependency, not 404 |
| Finance integration service instantiation | PASS, 5/5 |
| Brand-1 subscription diagnostic | PASS |
| Consumer no-write run | PASS, 50 inspected, 0 writes |
| Historical message replay | Not performed |

Raw reconciliations are in the five CSV gap reports. The contract matrix contains 13 event families.

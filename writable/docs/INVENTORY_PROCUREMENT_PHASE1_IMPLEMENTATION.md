# Inventory ↔ Procurement Phase 1 Integration — Implementation README

Status: **Phase 1 complete and tested.** Finance is deferred to Phase 2 and was not
modified. `erp_requests` (used today by HRMS/Finance) was **not** changed.

This document explains, in one place: what was built, what was changed, how to turn
it on/off, how it was tested, and what is still left for a future Finance phase.

---

## 1. What Phase 1 actually does

Before this work, Procurement → Inventory → Procurement communication happened through
**direct PHP model calls** (Procurement instantiating an Inventory model and vice versa).
This worked, but it meant the two modules could never be decoupled, retried, or made
idempotent, and every direct call was a hidden dependency.

Phase 1 adds a second path, controlled by a feature flag, that uses the existing
`erp_db.erp_module_integration_requests` table as an async-style message bus ("MIR"):

- **Producer** writes one row describing an event (e.g. "PO vendor-accepted") with an
  idempotency key.
- **Consumer** (in the other module) reads that row, does the real work by calling the
  existing internal model/service (no logic duplication), and marks the row `completed`.
- Re-processing the same event is a no-op (idempotent) — it returns the already-created
  record instead of creating a duplicate.

Both paths (legacy direct-call and new MIR-based) produce the **same end result** in the
database (same PO/inbound/PRN status fields), so nothing on the UI breaks either way.

## 2. Feature flag: `ERP_INTEGRATION_CONSUMERS`

- Read via `getenv('ERP_INTEGRATION_CONSUMERS')` in
  `app/Models/Procurement/ProcurementIntegrationModel.php::integrationConsumersEnabled()`.
- **Unset / `0` / `false` (default): legacy direct-call behavior.** Nothing about today's
  production behavior changes unless this is explicitly turned on.
- **`1` / `true`: MIR-based consumer path.** Direct-call code paths are skipped so a single
  business event cannot be processed twice by two different code paths in the same
  transaction.
- Set it as a normal environment variable (e.g. in `.env`, Apache/PHP-FPM environment, or
  the shell that runs PHP-CLI queue workers). No code change needed to roll forward or
  roll back — just flip the variable.

## 3. Files modified

### Procurement (`app/Models/Procurement/`)

| File | What changed |
|---|---|
| `ProcurementIntegrationModel.php` | Already contained `integrationConsumersEnabled()` and module-subscription lookups (`canDispatchToModule`, `inventoryDispatchPolicy`). No functional changes in this final pass — see the bootstrap SQL below, which fixes the data that this model depends on. |
| `ProcurementFinanceModel.php` | `pushPoToInventory()` — writes to `erp_requests` are now skipped whenever `ERP_INTEGRATION_CONSUMERS=1`, so the request-table used by HRMS/Finance is never touched on the new path. |
| `ProcurementPurchaseOrderModel.php` | Added `consumeInventoryPurchaseOrderReceiptUpdatedMIR()` — the Procurement-side consumer for the `inventory.purchase_order.receipt_updated` event. Fixed to use `\Config\ERP_Database::connect()` (raw mysqli) instead of the CodeIgniter `BaseConnection`, which was silently breaking the MIR row lookup. |
| `ProcurementReturnModel.php` | Added `consumeInventoryReplacementReceivedMIR()` — the Procurement-side consumer for `inventory.replacement.received`. Same raw-mysqli fix as above. Updated `validatePrnClosure()` so a PRN cannot close while `replacement_status` is anything other than `received` or `not_required` (previously `partially_received` was not blocked). |

### Inventory (`app/Models/Inventory/`)

| File | What changed |
|---|---|
| `InventoryLogisticsModel.php` | Added the Inventory-side MIR consumer for PO vendor-acceptance (`consumeInventoryPurchaseOrderVendorAcceptedMIR` style flow via `createExpectedInboundFromPurchaseOrder`), the replacement-inbound consumer (`prn_replacement` reference type), and two emitters: `emitInventoryPurchaseOrderReceiptUpdatedMIR()` and `emitInventoryReplacementReceivedMIR()`. Fixed both emitters' INSERT statements (they referenced a non-existent `request_json` column). **Also see "Demo logistics removal" below — this same file had all fake/demo tracking data removed.** |

### Config / bootstrap

| File | What changed |
|---|---|
| `writable/sql/erp_company_module_subscriptions_bootstrap.sql` (new) | The `erp_company_module_subscriptions` table did not exist at all, which made `ProcurementIntegrationModel` treat Inventory as "unsubscribed" and silently force `manual_only` dispatch — i.e. the new MIR path could never fire. This migration creates the table (if missing) and seeds active `internal_erp` subscriptions for `INVENTORY` and `PROCUREMENT` for every existing brand. **This table is separate from `erp_requests` and was not previously used by HRMS/Finance**, so creating it does not affect either module. |
| `writable/sql/erp_company_module_subscriptions_bootstrap_rollback.sql` (new) | Sets those seeded rows back to `inactive`, which forces `manual_only`/legacy behavior even if the feature flag is left on. |
| `writable/sql/proc_phase1_inventory_procurement_status_fields.sql` (new, from earlier in this project) | Additive status columns on `proc_pm_purchase_orders`, `proc_pm_purchase_returns`, `proc_pm_vendor_invoices` (see §5). MySQL 5.7-safe (checks `INFORMATION_SCHEMA.COLUMNS` before adding each column). |
| `writable/sql/proc_phase1_inventory_procurement_status_fields_rollback.sql` | Rollback for the above (drops only the columns this migration added). |

### Tests (`writable/tests/`, new)

| File | Purpose |
|---|---|
| `phase1_inventory_procurement_integration_test.php` | End-to-end test with `ERP_INTEGRATION_CONSUMERS=1`. Covers PO vendor acceptance → Inventory inbound (Group A), partial/full receipt → PO status mapping (Group B), MIR idempotency on duplicate processing (Group C), full/partial replacement receipt → PRN status mapping (Groups D/E), credit note and refund without Finance (Groups F/G), and a "Finance unavailable" resilience check (Group H). **45/45 assertions pass.** |
| `phase1_rollback_smoke_test.php` | Confirms that with the flag unset, the legacy direct-call path still works end-to-end. **4/4 assertions pass.** |

No `erp_requests` row was written or modified by any Phase-1-flagged code path during
either test run (explicitly asserted by row-count-before/after checks in Group A and B).

## 4. Event contracts (MIR payloads)

All events are rows in `erp_db.erp_module_integration_requests` with a unique
`idempotency_key`.

### `procurement.purchase_order.vendor_accepted` (Procurement → Inventory)
- Key: `procurement:po:{po_id}:vendor_accepted:inventory`
- Consumer creates (or returns the existing) inbound delivery, then sets
  `proc_pm_purchase_orders.inventory_sync_status = completed`.

### `inventory.purchase_order.receipt_updated` (Inventory → Procurement)
- Key: `inventory:po:{po_id}:inbound:{inbound_id}:receipt:{revision_hash}`
- Consumer updates `inventory_receipt_status` / `operational_status` on the PO using the
  mapping in §5.

### `procurement.prn.replacement_inbound` (Procurement → Inventory)
- Reference type `prn_replacement`; consumer creates/returns the replacement inbound
  without increasing the original PO's ordered quantity.

### `inventory.replacement.received` (Inventory → Procurement)
- Key includes return id + replacement inbound id.
- Consumer updates `replacement_status` / `operational_status` / `financial_status` on
  the PRN using the mapping in §5.

## 5. Status field mapping (Phase 1, no Finance)

**Purchase orders** (`proc_pm_purchase_orders`):

| Condition | `inventory_receipt_status` | `operational_status` |
|---|---|---|
| `accepted_qty = 0` | `not_started` | — |
| `accepted_qty > 0` and `pending_qty > 0` | `partially_received` | `in_progress` |
| `pending_qty = 0` | `fully_received` | `completed` |

Rejected/damaged quantities are never counted as accepted stock.

**Purchase returns / PRN** (`proc_pm_purchase_returns`):

| Case | `replacement_status` | `operational_status` | `financial_status` | `finance_sync_status` |
|---|---|---|---|---|
| Full accepted replacement | `received` | `completed` | `not_required` | `not_required` |
| Partial replacement | `partially_received` | `in_progress` | (unchanged) | (unchanged) |
| Credit note (no Finance) | — | may close operationally | `awaiting_finance` | `pending_integration` |
| Refund (no Finance) | — | may close operationally | `awaiting_finance` | `pending_integration` |

Credit notes / refunds are **never** auto-marked `posted`, `reconciled`, or `paid`. The
full payload Finance will eventually need is preserved in
`deferred_finance_payload_json` for Phase 2.

**PRN closure validation** (`ProcurementReturnModel::validatePrnClosure`): blocks closure
unless `replacement_status` is `received` or `not_required` — i.e. `pending`,
`expected`, `acknowledged`, and `partially_received` all correctly block closure now.

## 6. Idempotency

- Every MIR row has a unique `idempotency_key`.
- Consumers look up the row by key first; if it is already `completed`, they return the
  existing result (inbound id, PO id, etc.) instead of re-creating anything.
- Application-level duplicate protection (existing PO-reference / return-reference
  checks) is reused — the consumer does not duplicate that logic.

## 7. Finance isolation (Phase 2 hook)

Nothing in Phase 1 connects to `finance_db`, calls `FinanceProcurementBridgeService`, or
inserts Finance settlement rows. Whenever a workflow would normally need Finance
(credit note verification, refund confirmation, vendor invoice payment), Procurement:

1. Records what happened commercially (`commercial_status`).
2. Sets `financial_status = awaiting_finance` and `finance_sync_status =
   pending_integration`.
3. Stores the complete payload Finance will need in `deferred_finance_payload_json`.
4. Never fails the Inventory/Procurement workflow because Finance is unreachable
   (Group H test simulates this explicitly).

When Finance is reconnected in Phase 2, it can read `deferred_finance_payload_json`
and drive `financial_status` to its own completion states — no Procurement/Inventory
code needs to change for that.

## 8. Demo logistics removal (this pass)

The Inventory "Logistics" pages previously shipped with **fabricated data** used as a
stand-in for a future GPS/driver-app integration. This has been removed and replaced
with an honest normal workflow that uses only real dispatch/inbound data. Maps/GPS can
be added later without any of this being in the way.

| File | Before | After |
|---|---|---|
| `app/Models/Inventory/InventoryLogisticsModel.php` | `buildTrackingMeta()` / `buildInboundTrackingMeta()` generated fake `lat`/`lng` by interpolating between two hardcoded coordinates and labeled it `live_mode: 'demo'` / `'demo_vehicle_tracking'`. `demoActiveTrip()`, `demoInboundTrip()`, `demoGatePass()`, `demoProofOfDelivery()` returned entirely fabricated dashboard "active" records (fake driver names, vehicle numbers, GPS pings) whenever there was no real data. `etaText()` returned a hardcoded `'35 min'` for in-transit dispatches. `dropPointLabel()` had a dead `demo_sales_order` branch that could never be hit by real data. | `lat`/`lng` are now `null` with `live_mode: 'manual'` (or `'manual_pickup'` for inbound self-pickup) — an honest "no GPS connected yet" state. All four `demo*()` methods are removed; dashboards return `null` for the "active" slot when there is no real record, so the UI shows a real empty state instead of fake data. `etaText()` returns `'ETA unavailable (GPS not connected)'` for in-transit statuses. The dead `demo_sales_order` label branch was deleted. |
| `app/Views/Inventory/Pages/Logistics/live-tracking.php` | Fully simulated "Live Delivery Tracking" page: a hardcoded array of 4 fake trips (fake driver names/phones/vehicle numbers/GPS routes), a `setInterval` that faked vehicle movement every ~4s, and a Leaflet map plotting the fake routes. The real API URL it pointed at (`api/v1/inventory/logistics/live-tracking`) **did not exist as a route** — the page always used the fake data. | Rewritten to call the real, existing `api/v1/inventory/logistics/outbound-dispatch` endpoint (the same one the Outbound Dispatch page uses) and render real dispatch rows: dispatch no, vehicle/driver (if assigned), real status-derived stage/ETA/progress, and a real timeline. The Leaflet map and movement simulation were removed and replaced with an honest "Live map view not connected" panel plus a real pickup → drop route strip, since there is no real GPS source yet. Empty/loading/error states are explicit instead of silently falling back to fake data. |
| `app/Views/Inventory/Pages/Logistics/proof-of-delivery.php` | `demoRows()` returned 3 fully fabricated POD records. `load()` switched into `state.demo = true` and used `demoRows()` whenever the real API returned zero rows **or** the request failed. `saveProof()` / `verifySelected()` mutated the fake rows in memory (`applyLocalProof()`) instead of calling the backend whenever in demo mode, so "successful" saves in demo mode were never persisted anywhere. | All demo-row generation and the local-only save path have been removed. `load()` now shows a real empty state when there are genuinely no records, and a real error state (with a toast) when the API call fails — it no longer fabricates data either way. `saveProof()` / `verifySelected()` now always call the real backend endpoints (`.../proof-of-delivery/save`, `.../proof-of-delivery/verify`). |
| `app/Views/Inventory/Pages/Logistics/outbound-dispatch.php` | Cosmetic-only "Demo live" pill label, a "Demo GPS: …" coordinate label, and "For demo, save OTP/remarks…" modal copy. (This page's data loading was already real — no fake-row logic here.) | Labels reworded to be honest (`--` placeholder pill, `GPS not connected` when coordinates are unavailable, generic modal copy). No functional change. |
| `app/Views/Inventory/Pages/Settings/inventory-settings.php`, `app/Views/Inventory/Pages/StockControl/stock-adjustment.php` | Two stray "demo" words in UI copy (a setting description and a toast message). | Reworded; no functional change. |

**Not changed:** `app/Views/Inventory/Pages/Logistics/gate-pass.php` and
`inbound-deliveries.php` were checked and do not contain demo/fake-data logic — they
already only render real API data with normal empty/error states.

An unused, unreferenced duplicate of the live-tracking page under
`app/Config/Inventory/Pages/Logistics/live-tracking.php` was found but intentionally left
untouched — it is not wired into any route or controller (`app/Views/Inventory/Pages/...`
is the only path actually rendered by `InventoryBaseController`), so editing it would have
had no effect and risked confusion later.

## 9. UI review against the ERP design brain

Reviewed the touched pages against `.cursor/skills/erp-ui-design-brain/` (the project's
design-system rules) and the brain document supplied at
`erp-ui-design-brain.md`. Relevant rules and how the changes comply:

- **"Do not create demo tabs, mock pagination, fake data… repeated dummy rows presented
  as real data"** — all satisfied by the removals in §8.
- **"Every async region needs a loading state, empty state, error state, loaded
  state"** — `live-tracking.php` and `proof-of-delivery.php` now explicitly render all
  four instead of silently substituting fake rows on failure.
- **"Do not leave permanent 'Loading…' text after failure"** — fixed; failures now show
  a real error/empty message.
- **fetch() conventions** (`credentials: 'same-origin'`, `X-Requested-With:
  XMLHttpRequest`, checking `json.success`) — the rewritten `live-tracking.php` follows
  the same pattern already used by `outbound-dispatch.php` and
  `proof-of-delivery.php` in this codebase.
- **Existing tokens/hooks preserved** — no `--inv-*` CSS variables were renamed, no
  `data-*` hooks used by other pages (e.g. `data-open-page="live-tracking"` from the POD
  page) were removed or renamed, and the page layout/structure (KPI row → board →
  detail panel) was preserved rather than redesigned.

No other Inventory/Procurement page needed changes for this pass.

## 10. How to test

```bash
# MIR-based path (new)
$env:ERP_INTEGRATION_CONSUMERS = "1"
php writable/tests/phase1_inventory_procurement_integration_test.php
# => Summary: 45/45 passed

# Legacy/rollback path (flag unset)
Remove-Item Env:\ERP_INTEGRATION_CONSUMERS -ErrorAction SilentlyContinue
php writable/tests/phase1_rollback_smoke_test.php
# => Summary: 4/4 passed
```

Both were re-run after the demo-logistics cleanup in this pass to confirm nothing broke.

## 11. Rollback procedure

1. Unset (or set to `0`) the `ERP_INTEGRATION_CONSUMERS` environment variable — this
   immediately reverts to the legacy direct-call behavior with no code changes.
2. Optionally run `writable/sql/erp_company_module_subscriptions_bootstrap_rollback.sql`
   to force `manual_only` dispatch even if the flag is accidentally left on.
3. The additive status columns (§5) are harmless to leave in place; if a full schema
   rollback is desired, run
   `writable/sql/proc_phase1_inventory_procurement_status_fields_rollback.sql`.
4. `erp_requests` was never written to by the new path, so there is nothing to roll back
   there.

## 12. Known Phase 2 (Finance) work

- Wire a real `FinanceProcurementBridgeService` (or equivalent) that reads
  `deferred_finance_payload_json` for rows where `finance_sync_status =
  pending_integration` and drives `financial_status` to a real completion state
  (`paid`, `refund_completed`, `credit_note_posted`, etc.).
- Decide the real trigger for `finance_sync_status` transitioning out of
  `pending_integration` (webhook from Finance vs. polling vs. manual reconciliation
  screen).
- Live GPS/driver-app or maps integration for Outbound Dispatch / Live Tracking — the
  data shape (`tracking.lat` / `tracking.lng` / `live_mode`) is already in place; only a
  real coordinate source needs to be plugged in (`live_mode` can move from `'manual'` to
  a real GPS provider name once connected).

## 13. Limitations / things not done in this pass

- No backend UI changes were made to expose the new status fields as extra columns/badges
  on the Procurement PO/PRN screens (Stage 9 of the original plan) — the fields exist and
  are populated correctly by the consumers/producers, but the Procurement views were out
  of scope for this specific pass, which focused on finishing Stages 6–7, the workflow
  review, and demo-logistics removal.
- No new timestamped backup was taken before this pass's view-file edits (an earlier
  backup, `writable/backup/inv-proc-phase1-20260716-144105/`, already covers the model
  files from the earlier Phase 1 stages). If you need to see the exact "before" state of
  the three logistics view files edited in this pass, use your editor/IDE history; the
  changes themselves are additive/behavioral (removing fake data and dead code paths),
  not structural rewrites of the working parts of those pages.

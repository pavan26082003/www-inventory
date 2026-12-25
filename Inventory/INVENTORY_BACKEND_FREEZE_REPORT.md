# Inventory Backend Freeze Report

**Module:** Inventory / Warehouse  
**Freeze date:** 2026-08-06  
**Run ID:** INV-CORE-E2E-20260806-020413-… (see `INVENTORY_CORE_WORKFLOW_RUNTIME_RESULTS.json`)  
**Verdict:** Ready for controlled real-data workflow testing

---

## Backend components considered stable

* Inbound receiving → disposition → putaway / exception quarantine → inbound closure gates  
* Demand → atomic release (reservation + execution allocations) → pick/pack → transport → stock-out → gate/POD when purpose requires  
* Outbound returns with exact batch/serial identity and accepted/damaged posting  
* Unified logistics outbound stock-out via execution allocations  
* Authorized execution reallocation (location/batch/serial)  
* Shared FEFO / eligibility trait  
* Stock Control manual stock-out (expiry fail-closed, idempotency, serial status)  
* Quick Counter issue (fail-closed for tracked/expiry items; locks; idempotent voucher)  
* PRN quarantine dispatch (idempotency key + posted-check)  
* `InventoryStockPostingService` connection-aware posting (uses caller DB)

---

## Complete runtime E2E results

| Bucket | Count |
| --- | --- |
| `runtime_e2e_passed` | 25 |
| `runtime_e2e_failed` | 0 |
| `structural_passed` | 2 |
| `not_executed` | 0 |

Schema/source-path checks are **not** counted as runtime E2E passes.

### Inbound (runtime E2E)

IN-01…IN-13: untracked putaway, two-wave receipt, batch/expiry, multi-serial, mixed damaged serial, duplicate serial reject, receipt retry, putaway retry, interrupt before/after posting, damaged+quarantine posting, closure blocked on pending exception, final closure. Custody chain proven: receipt = disposition = putaway+exception = voucher = ledger.

### Demand (runtime E2E)

DEM-01: create → partial release → pick/pack (incl. partial) → transport → stock-out retry → second release → full issue reconcile. Gate/POD invoked only when purpose requires.  
DEM-02: no recent demand dispatch without execution allocations.

### Returns (runtime E2E)

RET-01…RET-07: untracked accepted, exact batch, exact serial restore, foreign serial reject, over-return reject, mixed accepted/damaged quarantine serial, concurrent/idempotent return receive.

### Reconciliation (runtime E2E)

RECON-01: zero exceptions for negative stock, duplicate physical posting, voucher/line/ledger mismatches, invalid available, reservation/exec over-consumption, expired batch issue (recent), serial custody rules, quarantine available, orphan exec/putaway, dispatch without exec.

---

## Alternate stock-path results

| Path | Result |
| --- | --- |
| Quick Counter `issueStock` | Fail-closed for batch/serial/expiry items; FOR UPDATE locks; available=`on_hand-reserved`; idempotent QCI voucher; excludes quarantine/staging. Runtime: invalid-request gate proven. |
| Stock Control `saveStockOut` | Runtime: post + idempotent retry + expired batch rejected. |
| PRN `postPurchaseReturnDispatch` | Structural: idempotency key `purchase-return:{brand}:{returnId}:{itemId}` + `hasPostedStockMovementForItem`. |

Full alternate-path field audit is in `INVENTORY_CORE_WORKFLOW_RUNTIME_RESULTS.json` → `alternate_paths`.

---

## Remaining backend blockers

**None for controlled real-data workflow testing** of the core custody chain.

Known non-blockers / ops notes:

* Quick Counter remains a separate path (by design) and refuses tracked items.  
* PRN still posts via Stock Posting Service (not logistics execution allocations); that matches vendor-return quarantine dispatch.  
* Gate/POD only apply when purpose flags require them (`manual_exception` typically does not).

---

## Intentionally deferred UI work

* Full inbound/outbound/return UI redesign  
* Broad operator UX polish beyond minimal transport / exec pick-pack / return identity hooks already present  
* Quick Counter UI changes for tracked-item messaging (backend already fail-closed)

---

## Routes and payloads the UI can rely on

| Workflow | Entry |
| --- | --- |
| Inbound save / gate / receive / status | Logistics inbound APIs → `saveInboundDelivery`, `createInboundGatePass`, `saveInboundReceivingLines`, `updateInboundDeliveryStatus` |
| Putaway | `createPutawayTask`, `assignPutaway`, `confirmPutaway` (`allocation_id`) |
| Demand / release | `saveDemand` (`purpose_key`, `approve_now`, `destination_name`, `lines`), `createRelease` (`demand_id`, `warehouse_id`, `lines[].demand_line_id/release_qty`) |
| Exec pick/pack | `updateLineProgress` (`mode=pick|pack`, `allocations[{id,quantity}]`) |
| Transport / stock-out / gate / POD | `assignTransport`, `postStockOut`, `createGatePass`, `saveDeliveryProof` |
| Reallocate | `POST …/outbound-dispatch/reallocate` |
| Returns | `createReturn` (identity on lines) then `receiveReturn` (`return_id` only) |
| Stock Control out | `saveStockOut` with `idempotency_key` |
| Quick Counter | `issueStock` with `issue_mode=quick_counter_issue`, `handover_confirmed`, `handover_reason` (untracked only) |

---

## Files changed in this final pass

* `app/Models/Inventory/InventoryStockControlModel.php` — expired batch fail-closed on stock-out  
* `app/Models/Inventory/InventoryRequestsModel.php` — Quick Counter locks, tracked fail-closed, idempotency, available calc, env DB name  
* `app/Models/Inventory/InventoryLogisticsModel.php` — PRN idempotency key; posting service DB  
* `app/Models/Inventory/InventoryOutboundPlanningModel.php` — schedule/priority null-safe; demand snapshot; removed recursive `defaultStockIssueMethod`  
* `app/Models/Inventory/InventoryOutboundStockEligibilityTrait.php` — recursion guard on issue-method resolve  
* `app/Models/Inventory/InventoryOutboundOperationsModel.php` — return serial custody restore; posting service DB  
* `app/Models/Inventory/InventoryStockPostingService.php` — optional mysqli constructor  
* `app/Models/Inventory/InventoryWarehousePutawayModel.php` / `InventoryInboundWorkflowModel.php` — pass DB into posting service  
* `Inventory/CLI/run_core_workflow_e2e_freeze_suite.php` — full classified E2E suite  
* Reports / JSON / this freeze report

---

## Final migration order

1. `Inventory/DB/patches/2026_08_05_…` (Patch 01 serial/putaway — already on live)  
2. `Inventory/DB/patches/2026_08_06_inventory_core_workflow_execution_returns_v1.sql` via `apply_2026_08_06_core_workflow.php`  
   - Keys: `20260806_inventory_core_workflow_execution_returns_v1`, `20260806_inventory_core_workflow_alters_v1`  
   - Rerun-safe; honors `INVENTORY_DB_DATABASE`  
3. No new migration required for this freeze pass (logic-only fixes)

Preflight: live already applied (`would_change=0`).

---

## Safety evidence (latest run)

* Live fingerprint before = after (**YES**, live unchanged)  
* Disposable clone created, migrated, exercised, dropped  
* Fixture transactions only on clone  

---

## Final go/no-go verdict

**Ready for controlled real-data workflow testing**

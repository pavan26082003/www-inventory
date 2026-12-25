# Inventory Inbound and Outbound Workflow Audit

**Audit date:** 2026-08-05  
**Scope:** Inventory module only  
**Application:** CodeIgniter 4 Inventory/Warehouse Management System  
**Execution mode:** Service-level PHP CLI and database validation against a disposable clone  
**Run ID:** `INV-IO-20260805-144312-81091B`

## 1. Executive verdict

**Overall result: FAIL — remediation is required before the complete Inventory inbound/outbound workflow can be considered production-ready.**

The audit executed 12 Inventory-only scenarios. Seven passed and five failed. The underlying validation contained 58 explicit checks: 54 passed and 4 failed; one additional scenario ended on the expected runtime exception that exposed the serial-putaway defect.

The module has a strong working base:

- untracked inbound receiving and putaway completed with correct stock and ledger reconciliation;
- batch/expiry inbound controls, damaged-quantity quarantine, and available-stock posting worked;
- outbound demand, hard reservation, release, picking, packing, stock-out, gate-out, proof of delivery, and customer returns could complete in the isolated test;
- idempotency controls prevented duplicate receipts, putaways, stock-outs, and return postings;
- quantity ceilings rejected over-receipt, over-release, over-pick, and over-pack attempts;
- the final database reconciliation found no negative stock, allocation over-consumption, reservation over-consumption, putaway imbalance, or duplicate dispatch stock-out vouchers.

However, the end-to-end result is not clean because the following confirmed defects affect core workflows:

1. A serial-controlled inbound receipt cannot complete putaway and stock posting.
2. A demand-created outbound dispatch has no official service path to assign the transport details required for gate-out.
3. A batch selected during outbound execution can be ignored; stock-out silently consumes the batch/location stored by the hard reservation instead.
4. Damaged outbound-return stock is posted to an automatically created location that is not governed as a quarantine location.
5. Two optional outbound planning inputs raise undefined-array-key errors when omitted.

No Procurement or Finance workflow, data exchange, journal posting, purchase-order receipt, sales integration, or cross-module reconciliation was included in this audit.

## 2. Scope and exclusions

### Included

- Inventory Item Master selection and tracking rules
- manual inbound expected lines
- gate-in and receiving
- untracked, batch/expiry, and serial-controlled inbound items
- inspection dispositions for accepted and damaged quantities
- putaway planning, allocation, confirmation, and stock posting
- outbound destination and demand setup
- hard reservation and partial release
- picking, packing, stock-out, gate-out, and proof of delivery
- untracked, batch-controlled, and serial-controlled outbound items
- accepted and damaged customer returns
- idempotency, quantity ceilings, stock, voucher, ledger, reservation, and allocation reconciliation
- route reachability and relevant PHP syntax validation

### Explicitly excluded

- Procurement, purchase orders, suppliers, and three-way matching
- Finance, costing journals, general ledger, accounts payable, and accounts receivable
- production integration events and external consumers; `ERP_INTEGRATION_CONSUMERS=0` was used
- warehouse transfers
- multi-warehouse or multi-line outbound waves
- concurrent scanner/operator races
- performance, load, and volume testing
- authenticated browser/UI acceptance testing
- production user-role and permission testing
- PHP 7.4 runtime execution; the available CLI runtime was PHP 8.2.31

## 3. Test safety, demo-data isolation, and cleanup proof

No demo transaction was written to the live `inventory_db` database. The audit:

1. captured a pre-test live-database snapshot;
2. cloned `inventory_db` to `inventory_workflow_test_20260805_142737`;
3. created all demo records and ran every mutating scenario in that clone;
4. explicitly dropped the test database;
5. deleted the temporary SQL dump;
6. captured a post-test live-database snapshot; and
7. compared the before/after values.

### Live database reconciliation

| Measure | Before (14:34:33) | After (14:44:25) | Difference |
|---|---:|---:|---:|
| Inbound deliveries | 4 | 4 | 0 |
| Receipt events | 4 | 4 | 0 |
| Putaway tasks | 4 | 4 | 0 |
| Outbound demands | 0 | 0 | 0 |
| Outbound releases | 0 | 0 | 0 |
| Outbound dispatches | 1 | 1 | 0 |
| Stock vouchers | 697 | 697 | 0 |
| Stock ledger rows | 908 | 908 | 0 |
| Stock balance rows | 783 | 783 | 0 |
| Total active on-hand | 61,853.0000 | 61,853.0000 | 0 |
| Total reserved | 0.0000 | 0.0000 | 0 |

Cleanup verification returned:

```text
CLONE_EXISTS=0
DUMP_EXISTS=False
```

**Cleanup conclusion:** all test transactions were removed with the disposable database. The live Inventory data remained unchanged, and no demo test records remain there.

## 4. Test design and representative master data

The scenarios used active Inventory-owned master data copied into the isolated database:

| Purpose | Master data used |
|---|---|
| Brand / branch | Brand `1`, branch `1` |
| Warehouse | ID `5`, code `MAIN-WH` |
| Receiving staging | ID `26`, code `INBOUND-STAGE-5` |
| Existing pick bin | ID `12`, code `BIN-A1-01` |
| Auto-selected putaway bin | ID `16`, code `RM-RACK-01-BIN-02` |
| Untracked item | ID `91`, `PKG-BX-ECO-0002`, TOPS BOX / ECO / SMALL |
| Batch/expiry item | ID `739`, `BAT-CR2477-001`, CR2477 Lithium Battery |
| Serial item | ID `703`, `IOT-TAG-BLE-0001`, EdgeTrack BLE Asset Tag |
| Existing outbound serial | `DEMO-ETAG-20260805-0006` |

Unique run identifiers and idempotency keys were used throughout. The final test run began at `2026-08-05T14:43:12+05:30` and finished at `2026-08-05T14:43:15+05:30`.

## 5. Scenario result matrix

| # | Workflow scenario | Result | Key outcome |
|---:|---|---|---|
| 1 | Safety, schema, and Inventory master prerequisites | PASS | Required masters, warehouse locations, and tables were available in the clone. |
| 2 | Untracked manual receipt through gate-in, receiving, and putaway | PASS | Quantity 10 reached stock once; receipt/putaway retries did not duplicate it. |
| 3 | Batch/expiry receipt with damaged-quantity quarantine | PASS | Accepted 2 became available; damaged 1 remained unavailable in quarantine. |
| 4 | Serial-controlled receipt and putaway | **FAIL** | Putaway posting stopped with `The selected serial is already active in Inventory.` |
| 5 | Outbound destination with omitted optional status | **FAIL** | `Undefined array key "status"`. |
| 6 | Outbound demand with omitted optional schedule frequency | **FAIL** | `Undefined array key "schedule_frequency"`. |
| 7 | Demand, hard reservation, release, pick, pack, stock-out, gate-out, and POD | PASS with diagnostic fixture | Quantity controls and reconciliation passed, but transport metadata required a clone-only database fixture because no official update path exists. |
| 8 | Accepted and damaged customer return with idempotent repost | PASS | Accepted 1 restored pickable stock; damaged 1 stayed unavailable; retry posted no new voucher. |
| 9 | Generated outbound-return quarantine governance | **FAIL** | Auto-created location was a normal `floor_area`, not a governed quarantine location. |
| 10 | Batch-controlled material issue | **FAIL** | Voucher consumed the reserved batch/location, not the batch/location selected on the dispatch line. |
| 11 | Serial-controlled customer shipment | PASS with diagnostic fixture | Missing serial was rejected; selected active serial issued exactly once and retained identity. |
| 12 | Database reconciliation after demo workflows | PASS | No negative balances, formula errors, over-consumption, putaway mismatches, or duplicate stock-out vouchers. |

## 6. What is working correctly

### 6.1 Untracked inbound

- A manual inbound delivery and expected item line were created from an active Item Master.
- Gate-in was idempotent.
- Receipt posting was idempotent.
- An over-receipt attempt was rejected.
- Direct inbound stock posting was rejected, enforcing the receiving/putaway workflow.
- A putaway task and allocation were generated.
- Retrying putaway confirmation returned the existing result rather than creating another stock movement.
- Ordered, received, accepted, and posted quantities all reconciled at 10.
- Warehouse stock increased by exactly 10.
- The inbound closed only after putaway completion.
- Voucher and ledger quantities reconciled.

### 6.2 Batch/expiry inbound and damaged disposition

- Receipt without the required expiry date was rejected.
- The supplier lot was retained separately from the generated internal lot/batch identity.
- Accepted quantity 2 and damaged quantity 1 reconciled to the received total.
- Only accepted quantity 2 became available stock.
- Damaged quantity 1 was posted as unavailable exception/quarantine stock.
- Putaway and receipt retries did not duplicate stock.
- Voucher, ledger, task, allocation, and inbound statuses reconciled.

### 6.3 Outbound quantity and idempotency controls

- An approved demand generated a hard reservation.
- Release above the approved demand quantity was rejected.
- Pick above the allocated quantity was rejected.
- Pack above the picked quantity was rejected.
- A stock-out retry returned one existing voucher rather than reducing stock twice.
- On-hand and reserved quantities decreased exactly once.
- Demand, release, dispatch, stock-out, gate, and POD states were coherent after the full isolated flow.

### 6.4 Customer returns

- A duplicate return request returned the existing return instead of creating another request.
- First receipt posted two movements: one accepted and one damaged.
- Retrying the same receipt posted zero additional movements, leaving the voucher count at two.
- Accepted quantity 1 returned to pickable stock.
- Damaged quantity 1 did not leak into available stock.

### 6.5 Serial outbound

- Stock-out without a required serial selection was rejected.
- With an active serial selected, exactly one unit was issued.
- The stock voucher retained the selected serial identity.

### 6.6 Final database integrity

The final isolated-database reconciliation found:

- zero active stock rows with negative on-hand, reserved, allocated, in-transit, quarantine, or damaged quantities;
- zero available-quantity formula violations outside controlled quarantine/hold locations;
- zero reservations over-consumed or over-released;
- zero outbound allocations over-consumed or over-released;
- zero test putaway allocation/ledger mismatches; and
- zero duplicate stock-out vouchers for the tested dispatches.

## 7. Confirmed workflow defects

### INV-001 — Serial inbound cannot complete putaway

**Severity: High**  
**Runtime evidence:** receipt successfully created the serial identity, received unit, putaway task, and allocation. Putaway stock posting then failed with:

```text
The selected serial is already active in Inventory.
```

**Root cause:**

- `app/Models/Inventory/InventoryInboundReceivingModel.php:265` gives an accepted received serial the `in_stock` state during receiving.
- The receipt also assigns its current receiving location (`InventoryInboundReceivingModel.php:588`).
- `app/Models/Inventory/InventoryWarehousePutawayModel.php:1628` subsequently uses `InventoryStockPostingService` to post the putaway allocation.
- `app/Models/Inventory/InventoryStockControlModel.php:1663-1668` rejects a stock-in when that serial is already active as `in_stock` or `reserved`.

The receiving and stock-posting layers therefore disagree about whether the received serial is already active stock or still awaiting putaway.

**Recommended correction:** introduce an explicit pre-stock/receiving state such as `receiving_pending_putaway`, or make a putaway allocation an idempotent location/state transition for the receipt-created serial. The correction must reuse the original serial identity and must not create a duplicate serial record.

**Required regression:** serial receipt, serial putaway, retry, serial ledger/voucher identity, availability, and duplicate-serial protection.

### INV-002 — Outbound batch selection is silently overridden

**Severity: High**  
**Runtime evidence:** the dispatch line was deliberately assigned the newly received batch at location 16. The hard reservation still referenced pre-existing batch 31 at location 12. Stock-out created voucher 890 against batch 31/location 12, while the dispatch line retained the selected new batch/location. The selected batch's quantity stayed at 2 before and after the issue.

**Root cause:**

- line execution accepts location/batch progress through `app/Models/Inventory/InventoryOutboundOperationsModel.php:845`;
- demand-linked stock-out calls `allocateLinkedReservationStockForLine()` at `InventoryOutboundOperationsModel.php:1319`;
- that allocator, implemented at line 2355, derives the issued stock identity from `inventory_outbound_reservation_allocations`;
- there is no validation that the dispatch line's selected batch/location agrees with the reservation allocation.

**Business risk:** the physical operator can report picking one lot while the stock ledger and voucher issue another. This compromises lot traceability, recall accuracy, expiry control, and audit evidence.

**Recommended correction:** choose one governed behavior:

- restrict execution choices to the identities allocated by the reservation;
- atomically reallocate the reservation when an authorized operator changes batch/location; or
- reject the stock-out on any mismatch.

The system must never silently post a different batch, serial, or location from the confirmed execution identity.

### INV-003 — Demand-driven dispatch has no official transport-assignment path

**Severity: High**  
**Runtime evidence:** a demand release created its dispatch, but the official save path rejected an attempt to add transport details with:

```text
Demand-linked warehouse execution is created and controlled through a partial release.
```

Gate-out then required either a vehicle number or courier. To test the remaining gate/POD stages, the harness inserted demo transport metadata directly into the disposable clone only. This diagnostic fixture is not an acceptable production workflow and was never applied to the live database.

**Root cause:**

- `app/Models/Inventory/InventoryOutboundOperationsModel.php:518` rejects `saveDispatch()` for a dispatch whose `reference_type` is `outbound_demand`, including an update;
- the release creation path creates that linked dispatch but does not supply vehicle/courier data; and
- gate-out requires those data.

**Recommended correction:** provide a dedicated transport-assignment operation, or permit a strictly header-only update on demand-linked dispatches while keeping demand, source, quantity, reservation, and warehouse fields immutable.

**Audit qualification:** the untracked and serial customer-shipment scenarios passed their downstream state and quantity checks only after this clone-only fixture. The official customer-shipment workflow is blocked before gate-out until this defect is repaired.

### INV-004 — Generated return quarantine location is not governed as quarantine

**Severity: Medium**  
**Runtime evidence:** damaged return stock remained unavailable, but the automatically generated location had these attributes:

```text
code=QUARANTINE-OUTBOUND-RET
location_type=floor_area
is_quarantine=0
is_qc_hold=0
is_stock_holding=0
is_putaway_enabled=0
status=active
```

**Root cause:** `app/Models/Inventory/InventoryOutboundOperationsModel.php:3545-3567` creates the fallback return location as `floor_area` and does not set the quarantine governance flags.

**Recommended correction:** resolve the warehouse's configured quarantine route/location first. If controlled auto-creation is supported, create `location_type='quarantine'`, set `is_quarantine=1`, apply valid stock-holding semantics, and register it in the warehouse route/role configuration.

### INV-005 — Optional destination status raises an undefined-key error

**Severity: Medium**  
**Runtime evidence:** saving a destination without `status`, which is treated as optional by the expression, raised `Undefined array key "status"`.

**Root cause:** `app/Models/Inventory/InventoryOutboundPlanningModel.php:218` uses a null-coalescing default in the condition but directly reads `$payload['status']` in the true branch.

**Recommended correction:** normalize once, for example `$status = $payload['status'] ?? 'active'`, validate the normalized value, and use it in the data array. Audit the same pattern at line 142 and nearby optional inputs.

### INV-006 — Optional schedule frequency raises an undefined-key error

**Severity: Medium**  
**Runtime evidence:** saving a demand without `schedule_frequency` raised `Undefined array key "schedule_frequency"`.

**Root cause:** `app/Models/Inventory/InventoryOutboundPlanningModel.php:404-405` tests a defaulted expression but then directly reads the absent array key.

**Recommended correction:** normalize the optional value once and validate that value. Review all optional fields in `saveDemand()` for the same access pattern.

## 8. Validation outside the workflow scenarios

### PHP syntax

Eleven relevant Inventory models, services, controllers, and route files passed `php -l` under PHP CLI 8.2.31: **11/11 passed**.

This confirms syntax in the available environment, but it does not prove PHP 7.4 compatibility. A PHP 7.4 CI/runtime pass is still required if PHP 7.4 is the deployment target.

### Existing static inbound suite

`tests/inventory/inbound_putaway/run_static_validation.php` returned **19 passed and 2 failed** out of 21 checks:

- `Tracked receipt is fail-closed`
- `Manual inbound item editor exists`

These failures are stale test assertions rather than newly confirmed production breakages:

- the first assertion at line 55 still expects the former text `Authoritative tracked receiving is intentionally blocked`, while tracked receiving is now implemented through `InventoryInboundReceivingModel::prepareTracking()`;
- the second assertion at line 105 expects older UI markers, while the current inbound editor uses `data-item-search`, `data-add-item`, and `data-manual-items` in `app/Views/inventory/Pages/Logistics/inbound-deliveries.php:82`.

**Recommended correction:** update this static test to assert the current tracked-receiving implementation and current manual-item editor selectors. These failures should not be suppressed; the suite should be brought back to green.

### HTTP route probes

Read-only probes reached the following routes and ultimately returned HTTP 200:

- `/api/v1/inventory/health`
- `/warehouse-putaway/workspace`
- `/logistics/inbound-deliveries`
- `/logistics/outbound-planning`
- `/logistics/outbound-dispatch`

The returned content was the sign-in page after authentication handling. This proves route reachability only; it does **not** prove authenticated API payloads or UI behavior. Functional evidence in this report comes from the Inventory service/model calls and direct database reconciliation in the disposable clone.

## 9. Coverage gaps requiring later tests

The following should not be inferred as working or broken from this audit:

- authenticated UI/scanner operation and JavaScript behavior;
- permission separation between planner, receiver, picker, packer, gate, and supervisor;
- concurrent receipt, pick, reservation, or stock-out attempts;
- partial/multi-event receipt across multiple lines;
- short-pick, cancellation, reversal, and dispatch exception recovery;
- warehouse transfers and replenishment;
- multi-warehouse demand and wave planning;
- high-volume or performance behavior;
- integration event delivery, retries, and consumer acknowledgements; and
- Procurement/Finance integration or accounting consequences.

## 10. Recommended remediation order

| Priority | Action | Exit criterion |
|---:|---|---|
| 1 | Repair serial receiving-to-putaway state ownership (INV-001). | A serial receipt can be put away once, retried safely, and reconciles to one serial/voucher identity. |
| 2 | Enforce identity consistency between reservation and executed batch/location/serial (INV-002). | A mismatch is reallocated atomically or rejected; voucher identity always matches confirmed execution. |
| 3 | Add an official transport-assignment operation for demand-created dispatches (INV-003). | A released dispatch can receive required carrier/vehicle data and reach gate-out without direct SQL. |
| 4 | Correct return quarantine routing and location governance (INV-004). | Damaged returns resolve to a configured, flagged quarantine location. |
| 5 | Normalize optional planning inputs (INV-005 and INV-006). | Destination and demand creation succeed when optional defaults are omitted, with no PHP warnings. |
| 6 | Refresh the stale static test assertions. | The existing inbound static validation returns 21/21. |
| 7 | Re-run this complete disposable-clone audit plus authenticated UI and concurrency tests. | All scenarios pass without any diagnostic database fixture and cleanup reconciliation remains exact. |

## 11. Files most likely to require correction

- `app/Models/Inventory/InventoryInboundReceivingModel.php`
- `app/Models/Inventory/InventoryWarehousePutawayModel.php`
- `app/Models/Inventory/InventoryStockControlModel.php`
- `app/Models/Inventory/InventoryOutboundPlanningModel.php`
- `app/Models/Inventory/InventoryOutboundOperationsModel.php`
- `tests/inventory/inbound_putaway/run_static_validation.php`

No production application source was changed during this diagnostic audit.

## 12. Regression acceptance checklist

After corrections, the Inventory-only regression should demonstrate all of the following without direct database intervention:

- untracked, batch/expiry, and serial inbound receipts complete putaway;
- missing batch expiry and missing serial inputs remain blocked;
- damaged inbound stock remains unavailable in a governed quarantine location;
- receipt and putaway retries create no duplicate voucher or ledger movement;
- optional destination and demand inputs safely use documented defaults;
- demand release creates a reservation-consistent dispatch;
- transport assignment is supported through an official service/API path;
- over-release, over-pick, and over-pack remain blocked;
- selected batch/location/serial identities exactly match voucher, ledger, and reservation consumption;
- stock-out, gate-out, and POD complete without a fixture or direct SQL;
- customer-return retries remain idempotent;
- damaged returns use a governed warehouse quarantine location;
- all balance, reservation, allocation, voucher, and ledger reconciliation queries return zero exceptions;
- authenticated API/UI workflows pass under the deployment PHP version; and
- the disposable test database and all demo records are removed, with the live snapshot unchanged.

## 13. Evidence files

- Test harness: `writable/inventory_inbound_outbound_audit_20260805_142737/run_inventory_only_workflow.php`
- Detailed machine-readable result: `writable/inventory_inbound_outbound_audit_20260805_142737/workflow-results.json`
- Result SHA-256: `041E7D8B2E519DA4AF868E802678A8EB8CF738FCCD7C1FD918B362B8F2006614`

The JSON contains scenario-level checks, generated demo identifiers, before/after quantities, status transitions, voucher evidence, database reconciliation, and cleanup-related run metadata. It does not represent surviving database test records; the disposable database containing those records was deleted after execution.

## 14. Final conclusion

The Inventory module's foundational controls are substantially implemented and several important happy-path and guardrail behaviors work correctly. Nevertheless, **the complete Inventory inbound/outbound workflow should not be signed off yet**. Serial inbound is blocked, demand-driven dispatch requires an unofficial transport-data bypass to finish, and batch execution can disagree with the posted stock identity. Those three high-severity problems affect stock custody and traceability and should be repaired before broader Procurement and Finance integration testing begins.

Once the Inventory-only regression is green without fixtures, the next audit can safely extend the chain from Procurement receipt expectations into Inventory and then into Finance valuation and journals.

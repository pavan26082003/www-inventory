# Finance Vendor Return Settlements — Process, Issues, and Testing

This document explains the **end-to-end PRN (Purchase Return Note) finance workflow**, the problems we hit getting **Vendor Return Settlements** to work, which files are involved, and how to verify fixes.

---

## 1. Big picture: two Finance screens (not one)

Finance handles vendor returns in **two separate places**. Approving a row in one does **not** complete the other.

| Screen | Menu path | Purpose |
|--------|-----------|---------|
| **Requests inbox** | Finance → Administration → **Requests** | MIR notification queue. Review → **Approve** → **Complete**. Approve triggers ERP write-back. Amount is often **₹0.00** (informational, not payment). |
| **Vendor Return Settlements** | Finance → Finance Operations → **Vendor Return Settlements** | **Actual money settlement**: record refund received, credit note received, or adjust against invoice. Writes back to Procurement via MIR `completed` + `response_json`. |

**Replacement PRNs** (vendor sends replacement goods) **do not** use Finance settlement. Flow: Procurement → Create Replacement Inbound → Inventory receive/stock-in → Close PRN.

**Refund / credit-note PRNs** use both screens:

1. Procurement sends PRN to Finance (after vendor accepts).
2. Finance **Requests**: Approve (and optionally Complete) the `procurement_vendor_return` MIR row.
3. Finance **Vendor Return Settlements**: Record **Refund Received** / **Credit Note Received** / **Adjust Invoice**.
4. Procurement: financial settlement status updates → user can **Close PRN**.

---

## 2. Full process (refund / credit-note path)

```mermaid
flowchart LR
  subgraph Inventory
    A[Return request / stock out]
  end
  subgraph Procurement
    B[Create PRN from return]
    C[Send to vendor]
    D[Vendor accepts]
    E[Send to Finance]
    F[Close PRN]
  end
  subgraph Finance
    G[Requests: Approve MIR]
    H[Vendor Return Settlements: Record settlement]
  end
  A --> B --> C --> D --> E --> G
  E --> H
  H --> F
```

### Refund received — bank deposit + original payment link

When Finance clicks **Refund Received**, the system now:

1. Resolves the **original vendor bank payment** for the PRN’s PO (via vendor invoice → finance bridge → `finance_bank_payment_requests`).
2. Prompts for **amount**, **receive-into bank account** (defaults to the same account used for the original payment), and **incoming UTR**.
3. Posts a **Bank Book deposit** (`finance_bc_bank_book`) for the refund.
4. Stores linkage in `finance_vendor_refund_receipts` and updates the settlement row (`original_bank_payment_id`, `receive_to_account`, `bank_receipt_id`).

**Credit note → Adjust Invoice** reduces `proc_pm_vendor_invoices.balance_amount` and records the CN on the invoice `finance_response_json`.

API: `GET finance/vendor-return-settlements/context/{id}` loads PRN, invoices, and original payment for the modal.

---

| Step | Module | Action |
|------|--------|--------|
| 1 | Inventory | Raise return / dispatch goods back to vendor |
| 2 | Procurement | Open PRN, choose resolution **refund** or **credit note** (not replacement) |
| 3 | Procurement | **Send to vendor** → vendor **accepts** (email portal or manual) |
| 4 | Procurement | **Send to Finance** — creates `finance_vendor_return_settlements` row + Finance request + MIR |
| 5 | Finance → Requests | Find `procurement_vendor_return` → **Review** → **Approve** → **Complete** |
| 6 | Finance → Vendor Return Settlements | Click **Credit Note Received** (or Refund / Adjust) with reference number |
| 7 | Procurement | Confirm `financial_settlement_status` is `credit_note_received` / `refund_received` → **Close PRN** |

### Replacement path (no Finance settlement)

| Step | Module | Action |
|------|--------|--------|
| 1–3 | Same | PRN with resolution **replacement** |
| 4 | Procurement | **Create Replacement Inbound** |
| 5 | Inventory | Receive inbound → stock-in |
| 6 | Procurement | **Close PRN** |

`sendPrnToFinanceSettlement()` rejects replacement types with: *"Financial settlement is not required for this resolution type."*

---

## 3. Issues we faced

### Issue A — Page missing from sidebar

**Symptom:** No **Vendor Return Settlements** link under Finance.

**Causes:**
- Wrong URL: use `finance?module=vendor-return-settlements` (not `?page=`).
- Module missing from `finance_permissions` catalog → hidden when permissions table is populated.

**Fix:** Added module to `FinancePermissionsCatalogModel`, sidebar map in `finance/index.php`, shortcut on Requests page. Seed script: `writable/tests/seed_vendor_return_settlements_permissions.php`.

---

### Issue B — Empty queue (“No vendor return settlements pending”) while DB has rows

**Symptom:** Page loads but shows nothing. User approved Requests and expected settlements to appear.

**Root cause:** `FinanceVendorReturnSettlementController` used:

```php
\Config\Database::connect('finance', false);
```

There is **no `finance` connection group** in `app/Config/Database.php` (only `default` → `factor_db2` and `tests`). CodeIgniter silently fell back to **`factor_db2`**, which has no (or empty) `finance_vendor_return_settlements` table.

Settlement rows live in **`finance_db`**, written by `Finance_Database::connect()` from Procurement.

**Fix:** Controller now uses `\Config\Finance_Database::ci()` everywhere (same as `FinanceBaseModel` and `FinanceRequestsModel`).

**How we verified:**
```bash
php writable/tests/inspect_finance_prn_settlements.php
php writable/tests/finance_vendor_return_settlements_api_test.php
```

After fix, refresh **Vendor Return Settlements** — pending rows for PRN #28 (credit note) should appear.

---

### Issue C — Confusion: Approve in Requests vs actual settlement

**Symptom:** User approved/completed Finance Requests and thought finance was done.

**Explanation:** Requests inbox is the **MIR approval queue** (₹0.00 notification). **Vendor Return Settlements** is where Finance records that money/credit was actually received.

---

### Issue D — Duplicate settlement rows

**Symptom:** PRN #28 had **5 duplicate** `pending` credit_note rows (ids 9–13) from repeated **Send to Finance** clicks.

**Fix:** `sendPrnToFinanceSettlement()` now reuses an existing `pending` / `finance_review` row for the same PRN + settlement type instead of inserting again.

**Cleanup (optional, manual):** Cancel or delete duplicate pending rows in `finance_db.finance_vendor_return_settlements`, keeping one row per PRN.

---

## 4. Affected files

| File | Role |
|------|------|
| `app/Controllers/finance/FinanceVendorReturnSettlementController.php` | API: list + record settlement (**DB connection fix**) |
| `app/Services/finance/FinanceVendorReturnSettlementNative.php` | MIR write-back to Procurement on settlement |
| `app/Views/finance/pages/vendor-return-settlements.php` | Settlement queue UI + AJAX |
| `app/Views/finance/index.php` | Sidebar module map |
| `app/Views/finance/pages/requests.php` | Shortcut button to settlements |
| `app/Models/finance/FinancePermissionsCatalogModel.php` | Module permissions for sidebar |
| `app/Models/finance/FinanceRequestsModel.php` | Requests inbox (uses `Finance_Database::ci()` correctly) |
| `app/Models/Procurement/ProcurementReturnModel.php` | `sendPrnToFinanceSettlement()` — creates settlement rows (**dedup fix**) |
| `app/Config/FinanceRoutes.php` | Routes for settlement API |
| `app/Config/Finance_Database.php` | Dedicated `finance_db` connection |
| `app/Config/Database.php` | **No `finance` group** — reason wrong connection failed |
| `writable/tests/inspect_finance_prn_settlements.php` | Read-only DB state inspector |
| `writable/tests/finance_vendor_return_settlements_api_test.php` | API DB connection regression test |
| `writable/tests/seed_vendor_return_settlements_permissions.php` | Seeds sidebar permissions |
| `writable/docs/PURCHASE_TO_PAY_AND_PRN_README.md` | Broader purchase-to-pay + PRN doc |

---

## 5. Database tables

| Database | Table | Purpose |
|----------|-------|---------|
| `finance_db` | `finance_vendor_return_settlements` | Settlement queue (refund/credit amounts, status) |
| `finance_db` | `finance_requests` | Requests inbox rows (`procurement_vendor_return`) |
| `factor_db2` (ERP) | `erp_module_integration_requests` | MIR between Procurement ↔ Finance |
| Procurement DB | `proc_pm_purchase_returns` | PRN header (`financial_settlement_status`, etc.) |

---

## 6. Testing

### Inspect live state (read-only)

```bash
php writable/tests/inspect_finance_prn_settlements.php
```

Expect settlement rows in `finance_vendor_return_settlements` for sent PRNs.

### Regression: API uses finance_db

```bash
php writable/tests/finance_vendor_return_settlements_api_test.php
```

### Browser check (after login as Finance admin)

1. Open `finance?module=vendor-return-settlements`
2. Click **Refresh**
3. Should show summary like `5 pending · 8 total` (numbers depend on data)
4. For a `pending` **credit_note** row, click **Credit Note Received** → row status updates → Procurement PRN `financial_settlement_status` should become `credit_note_received`

### PRN workflow tests (Procurement / Inventory)

```bash
php writable/tests/prn_replacement_workflow_test.php
php writable/tests/purchase_return_workflow_test.php
```

---

## 7. Current known state (example from inspection)

| PRN | Settlement | Notes |
|-----|------------|-------|
| #28 | 5× pending credit_note ₹25 | Duplicates from repeated send; fix prevents new dupes |
| #26, #27 | refund_received / credit_note_received | Already settled |
| #23–25 | Replacement | Closed, no Finance settlement |

**Next action for PRN #28:** Use **Vendor Return Settlements** → **Credit Note Received** on one pending row (ignore or clean duplicate rows).

---

## 8. Quick troubleshooting

| Problem | Check |
|---------|-------|
| Sidebar link missing | Run seed permissions script; confirm role has `vendor-return-settlements` |
| Empty queue | Run API test; confirm `Finance_Database::ci()` in controller; hard-refresh browser |
| “Financial settlement not required” | PRN is replacement type — use Inventory inbound path |
| Settlement button does nothing | Browser console / Network tab on `finance/vendor-return-settlements/...` POST |
| Procurement status not updating | Check MIR `erp_module_integration_requests` and `FinanceVendorReturnSettlementNative` logs |

---

## 9. URL reference

| Page | URL |
|------|-----|
| Vendor Return Settlements | `/finance?module=vendor-return-settlements` |
| Finance Requests | `/finance?module=requests` |
| Procurement PRNs | `/procurement?module=purchase-returns` |

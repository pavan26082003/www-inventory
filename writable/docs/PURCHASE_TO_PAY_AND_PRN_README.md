# Purchase-to-Pay & PRN Workflow

Generated for the AMPPS ERP stack (Inventory → Procurement → Finance).

## Architecture

| Database | Role |
|----------|------|
| **ERP DB** | Cross-module truth: `erp_requests`, `erp_module_integration_requests` (MIR), `erp_request_items` |
| **Procurement DB** | Sourcing, RFQ, quotations, POs, vendor invoices, purchase returns (`proc_pm_*`) |
| **Finance DB** | Budget handoffs, vendor invoices, bank payments, return settlements |
| **Inventory DB** | Warehouses, inbound deliveries, receiving lines, stock |

**Integration pattern:** Module handoffs create (1) `erp_requests`, (2) MIR row, (3) module-specific records.

Inventory `requests` maps to **`erp_requests`**.

---

## End-to-end: Purchase Request → Payment

### A. Inventory raises purchase request

- **UI:** Inventory → Requests → Create Purchase Request
- **Model:** `InventoryRequestsModel::createRequest()`
- **ERP:** `request_type = purchase_request`, `target_module = procurement`
- **MIR:** `inventory.purchase_request.procurement_requested`

### B. Procurement receives & sources

- **UI:** Procurement → Incoming → Sourcing → RFQ → Quotation
- **Models:** `ProcurementIncomingModel`, `ProcurementSourcingModel`, `ProcurementRfqModel`, `ProcurementQuotationModel`
- **Vendor email:** `ProcurementVendorContactService`

### C. Finance budget approval (pre-PO)

- **Action:** Send quotation to Finance
- **Model:** `ProcurementFinanceModel::sendToFinance()` → `proc_pm_finance_handoffs`

### D. Purchase order → Inventory

- **Model:** `ProcurementPurchaseOrderModel`
- **MIR:** Procurement → Inventory (`proc_pm_purchase_order`)
- **Fields:** `vendor_accept_status`, `inventory_send_status`, `erp_inventory_request_id`

### E. Inbound receiving

- **UI:** Inventory → Inbound Deliveries
- **Model:** `InventoryLogisticsModel`
- **Receiving:** accepted / rejected / damaged qty per line
- **Payment display:** read-only, synced from Procurement invoice

### F. Vendor invoice → Finance payment

1. Procurement → Vendor Invoices → verify → Send to Finance
2. Finance → Bank Payment Queue → Mark Paid + UTR
3. Procurement sync / repair → **Paid** → Send payment receipt email

**Write-back services:**

| Service | Role |
|---------|------|
| `FinanceBankPaymentCallbackService` | Paid callback → resolve invoice from `payload_json.finance_request` |
| `ProcurementFinancePaymentSyncNative` | Repair stuck `approved_awaiting_bank` |
| `ProcurementPaymentWritebackNative` | Native paid write-back |
| `ProcurementPaymentAdviceService` | Vendor payment receipt email |

**Rule:** MIR `request_status = completed` (never `paid`). Payment meaning lives on invoice columns + ERP `response_json`.

**Test:** `writable/tests/purchase_to_pay_mock_test.php`

---

## PRN workflow (rejected / bad quality goods)

### Flow

1. **Inventory:** Inbound receiving → enter rejected/damaged qty → Raise PRN
2. **ERP + MIR:** Inventory → Procurement (`purchase_return_request`)
3. **Procurement:** Review PRN → Send to vendor → Record vendor response
4. **Procurement → Inventory:** Send updated PRN back
5. **Replacement:** `createReplacementInboundFromPrn()` if resolution = replacement
6. **Finance:** Refund / credit note via `finance_vendor_return_settlements`

### Inventory PRN APIs

```
GET  inventory/logistics/inbound-deliveries/purchase-return-prefill/{deliveryId}
POST inventory/logistics/inbound-deliveries/purchase-return/{deliveryId}
```

### Procurement PRN routes

```
POST procurement/returns/review-prn/{erpRequestId}
POST procurement/returns/send-vendor/{returnId}
POST procurement/returns/send-inventory/{returnId}
POST procurement/returns/send-finance/{returnId}
POST procurement/returns/create-replacement-inbound/{returnId}
GET  procurement/returns/vendor/accept/{token}
GET  procurement/returns/vendor/reject/{token}
```

### Key PRN statuses (`proc_pm_purchase_returns`)

| Field | Examples |
|-------|----------|
| `return_status` | `under_procurement_review`, `sent_to_vendor`, `sent_back_to_inventory`, `finance_settlement_pending`, `closed` |
| `prn_status` | `procurement_review`, `vendor_accepted`, `disputed`, `settled` |
| `vendor_accept_status` | `pending`, `accepted`, `rejected` |

### PRN prerequisites

- Receiving lines must have `rejected_qty` and/or `damaged_qty` before Raise PRN is enabled
- Vendor must have `proc_vendors.email` for vendor send
- Finance settlement requires `vendor_accept_status = accepted`

---

## Key files by module

### Inventory

- `app/Models/Inventory/InventoryRequestsModel.php`
- `app/Models/Inventory/InventoryLogisticsModel.php`
- `app/Views/Inventory/Pages/requests.php`
- `app/Views/Inventory/Pages/Logistics/inbound-deliveries.php`
- `app/Config/Inventory_Routes.php`

### Procurement

- `app/Models/Procurement/ProcurementIncomingModel.php`
- `app/Models/Procurement/ProcurementFinanceModel.php`
- `app/Models/Procurement/ProcurementPurchaseOrderModel.php`
- `app/Models/Procurement/ProcurementInvoiceModel.php`
- `app/Models/Procurement/ProcurementReturnModel.php`
- `app/Views/procurement/pages/purchase-returns.php`
- `app/Views/procurement/pages/vendor-invoices.php`
- `app/Config/ProcurementRoutes.php`

### Finance

- `app/Services/finance/FinanceBankPaymentCallbackService.php`
- `app/Services/finance/FinanceVendorReturnSettlementNative.php`
- `app/Views/finance/pages/vendor-return-settlements.php`
- `app/Config/FinanceRoutes.php`

---

## Demo URLs

| Step | Page |
|------|------|
| Raise need | `?page=requests` |
| Receive goods | `?page=inbound-deliveries` |
| Handle PRN | `procurement?page=purchase-returns` |
| Pay vendor | Finance Bank Payment Queue |
| Send receipt | `procurement?page=vendor-invoices` |
| Settle return | `finance?page=vendor-return-settlements` |

---

## Constraints

- **HRMS is out of scope**
- Procurement MIR uses `completed`, not `paid`
- Inventory payment on inbound is **read-only** after sync

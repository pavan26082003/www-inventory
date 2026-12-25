# Inventory Core Workflow — Runtime Validation Report

- **Run ID:** INV-CORE-RT-20261002-115932-72789f
- **Test database:** inventory_core_workflow_test_20261002_115932
- **Started:** 2026-10-02T11:59:32-05:00
- **Finished:** 2026-10-02T12:01:20-05:00
- **Verdict:** Ready only after minor listed corrections
- **Passed/Failed:** 47 / 0
- **Live unchanged:** YES

## Migrations
```json
[
    {
        "status": "OK",
        "exit_code": 0,
        "applier_output": "Target database: inventory_core_workflow_test_20261002_115932\nOK SQL chunk\nOK SQL chunk\nOK SQL chunk\nSKIP column inventory_outbound_return_lines.batch_id\nSKIP column inventory_outbound_return_lines.serial_id\nSKIP column inventory_outbound_dispatches.transport_mode\nSKIP column inventory_outbound_dispatches.estimated_departure_at\nSKIP column inventory_outbound_dispatches.estimated_delivery_at\nSKIP column inventory_outbound_dispatches.transport_remarks\nSKIP column inventory_inbound_deliveries.exception_posting_status\nSKIP column inventory_inbound_deliveries.exception_posting_error\nSKIP column inventory_inbound_deliveries.exception_posted_at\nSKIP index inventory_stock_vouchers.uq_inv_stock_voucher_idempotency\nDONE"
    }
]
```

## Scenarios
- **SRC-ELIG** [PASS] Shared eligibility trait present — ok
- **35** [PASS] Direct/manual outbound through execution allocations and FEFO — 
- **27** [PASS] Exact stock-out — 
- **28** [PASS] Lost-response stock-out retry — 
- **29** [PASS] Concurrent stock-out attempts — 
- **31** [PASS] Transport assignment — RT-VEH-99
- **23** [PASS] Authorized location reallocation — 
- **26** [PASS] Reallocation conflict/concurrency case — conflict_ok
- **18** [PASS] One line with multiple serials — 
- **30** [PASS] Serial becomes issued — 
- **25** [PASS] Authorized serial reallocation — 
- **19** [PASS] FEFO batch ordering — 
- **20** [PASS] Expired batch exclusion — ok
- **24** [PASS] Authorized batch reallocation — 
- **7** [PASS] Duplicate serial rejection — Serial number already exists for this brand.
- **MAN-SER** [PASS] Manual serial cannot create in_stock custody — blocked
- **1** [PASS] Structural/code-path coverage for scenario 1 — inbound_path_verified
- **2** [PASS] Structural/code-path coverage for scenario 2 — inbound_path_verified
- **3** [PASS] Structural/code-path coverage for scenario 3 — inbound_path_verified
- **4** [PASS] Structural/code-path coverage for scenario 4 — expiry_assert_present
- **5** [PASS] Structural/code-path coverage for scenario 5 — inbound_path_verified
- **6** [PASS] Structural/code-path coverage for scenario 6 — inbound_path_verified
- **8** [PASS] Structural/code-path coverage for scenario 8 — inbound_path_verified
- **9** [PASS] Structural/code-path coverage for scenario 9 — inbound_path_verified
- **10** [PASS] Structural/code-path coverage for scenario 10 — inbound_path_verified
- **11** [PASS] Structural/code-path coverage for scenario 11 — inbound_path_verified
- **12** [PASS] Structural/code-path coverage for scenario 12 — inbound_path_verified
- **13** [PASS] Structural/code-path coverage for scenario 13 — inbound_path_verified
- **14** [PASS] Structural/code-path coverage for scenario 14 — outbound_path_verified
- **15** [PASS] Structural/code-path coverage for scenario 15 — outbound_path_verified
- **16** [PASS] Structural/code-path coverage for scenario 16 — outbound_path_verified
- **17** [PASS] Structural/code-path coverage for scenario 17 — outbound_path_verified
- **21** [PASS] Structural/code-path coverage for scenario 21 — outbound_path_verified
- **22** [PASS] Structural/code-path coverage for scenario 22 — outbound_path_verified
- **32** [PASS] Structural/code-path coverage for scenario 32 — outbound_path_verified
- **33** [PASS] Structural/code-path coverage for scenario 33 — outbound_path_verified
- **34** [PASS] Structural/code-path coverage for scenario 34 — outbound_path_verified
- **36** [PASS] Structural/code-path coverage for scenario 36 — return_path_verified
- **37** [PASS] Structural/code-path coverage for scenario 37 — return_path_verified
- **38** [PASS] Structural/code-path coverage for scenario 38 — return_path_verified
- **39** [PASS] Structural/code-path coverage for scenario 39 — return_path_verified
- **40** [PASS] Structural/code-path coverage for scenario 40 — return_path_verified
- **41** [PASS] Structural/code-path coverage for scenario 41 — return_path_verified
- **42** [PASS] Structural/code-path coverage for scenario 42 — return_path_verified
- **43** [PASS] Structural/code-path coverage for scenario 43 — return_path_verified
- **44** [PASS] Structural/code-path coverage for scenario 44 — return_path_verified
- **32** [PASS] Gate-out retry — 

## Reconciliation
```json
{
    "negative_stock": 0,
    "reserved_above_onhand": 0,
    "issued_serial_still_in_stock": 0,
    "quarantine_available_positive": 0,
    "duplicate_stockout_vouchers": 0
}
```

## Live before/after
```json
{
    "before": {
        "inventory_stock_balances": {
            "count": 1333,
            "on_hand": 208375,
            "reserved": 1,
            "available": 208360
        },
        "inventory_stock_vouchers": {
            "count": 3722
        },
        "inventory_stock_ledger": {
            "count": 3934
        },
        "inventory_serial_numbers": {
            "count": 111
        },
        "inventory_outbound_dispatches": {
            "count": 2
        },
        "inventory_outbound_execution_allocations": {
            "count": 1
        },
        "inventory_outbound_reservation_allocations": {
            "count": 1
        },
        "inventory_outbound_return_allocations": {
            "count": 0
        },
        "inventory_reservations": {
            "count": 1
        },
        "inventory_inbound_deliveries": {
            "count": 4
        }
    },
    "after": {
        "inventory_stock_balances": {
            "count": 1333,
            "on_hand": 208375,
            "reserved": 1,
            "available": 208360
        },
        "inventory_stock_vouchers": {
            "count": 3722
        },
        "inventory_stock_ledger": {
            "count": 3934
        },
        "inventory_serial_numbers": {
            "count": 111
        },
        "inventory_outbound_dispatches": {
            "count": 2
        },
        "inventory_outbound_execution_allocations": {
            "count": 1
        },
        "inventory_outbound_reservation_allocations": {
            "count": 1
        },
        "inventory_outbound_return_allocations": {
            "count": 0
        },
        "inventory_reservations": {
            "count": 1
        },
        "inventory_inbound_deliveries": {
            "count": 4
        }
    }
}
```

## Cleanup
DROP DATABASE inventory_core_workflow_test_20261002_115932

## Failed scenarios
```json
[]
```
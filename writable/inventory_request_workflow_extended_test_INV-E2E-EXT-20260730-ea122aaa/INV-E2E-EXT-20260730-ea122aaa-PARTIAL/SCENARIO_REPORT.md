# Scenario Report — PARTIAL

## Verdict: **PASS**

- Run ID: `INV-E2E-EXT-20260730-ea122aaa-PARTIAL`
- Type: service-level CLI + database validation (not browser)
- Error: none
- Remaining records: 0
- Cleanup OK: yes

### Stock stages
```json
{
    "after_stock_in": {
        "rows": [
            {
                "id": "55",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "60.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            55
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 0,
        "available_quantity": 60
    },
    "after_reserve": {
        "rows": [
            {
                "id": "55",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "60.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            55
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 60,
        "available_quantity": 0
    },
    "after_stock_out": {
        "rows": [
            {
                "id": "55",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "0.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            55
        ],
        "quantity_on_hand": 0,
        "reserved_quantity": 0,
        "available_quantity": 0
    }
}
```

### Key IDs
```json
{
    "request_id": 209,
    "plan_id": 45,
    "reservation_id": 49,
    "dispatch_id": 32,
    "dispatch_line_id": 31,
    "stock_out_voucher_id": 165,
    "gate_pass_id": 20,
    "pod_id": 9
}
```

### Notes
- Retry returned already_exists for fully linked 60
- Retry returned already_exists for fully linked 60

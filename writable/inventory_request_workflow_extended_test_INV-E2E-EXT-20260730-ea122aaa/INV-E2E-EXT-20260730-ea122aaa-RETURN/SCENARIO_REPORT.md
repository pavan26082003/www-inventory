# Scenario Report — RETURN

## Verdict: **PASS**

- Run ID: `INV-E2E-EXT-20260730-ea122aaa-RETURN`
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
                "id": "58",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "60.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            58
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 0,
        "available_quantity": 60
    },
    "after_full_delivery": {
        "rows": [
            {
                "id": "58",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "0.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            58
        ],
        "quantity_on_hand": 0,
        "reserved_quantity": 0,
        "available_quantity": 0
    },
    "after_return_receipt": {
        "rows": [
            {
                "id": "58",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "10.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "10.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            58
        ],
        "quantity_on_hand": 10,
        "reserved_quantity": 0,
        "available_quantity": 10
    }
}
```

### Key IDs
```json
{
    "request_id": 212,
    "dispatch_id": 37,
    "return_id": 4,
    "stock_out_voucher_id": 172,
    "return_vouchers": [
        173
    ]
}
```

### Notes
- Request reopened: partially_fulfilled / partially_delivered
- Request reopened: partially_fulfilled / partially_delivered

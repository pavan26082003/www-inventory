# Scenario Report — CANCEL

## Verdict: **PASS**

- Run ID: `INV-E2E-EXT-20260730-ea122aaa-CANCEL`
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
                "id": "57",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "60.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            57
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 0,
        "available_quantity": 60
    },
    "after_reserve": {
        "rows": [
            {
                "id": "57",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "60.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            57
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 60,
        "available_quantity": 0
    },
    "after_cancel": {
        "rows": [
            {
                "id": "57",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "60.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            57
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 60,
        "available_quantity": 0
    }
}
```

### Key IDs
```json
{
    "request_id": 211,
    "cancelled_dispatch_id": 35,
    "replacement_dispatch_id": 36,
    "replacement_alloc_open": 60
}
```

### Notes
- Cancelled outbound stock-out blocked: The dispatch must be packed before stock-out.
- Stopped after proving reservation reuse on replacement Outbound (no stock-out on replacement).
- Cancelled outbound stock-out blocked: The dispatch must be packed before stock-out.
- Stopped after proving reservation reuse on replacement Outbound (no stock-out on replacement).

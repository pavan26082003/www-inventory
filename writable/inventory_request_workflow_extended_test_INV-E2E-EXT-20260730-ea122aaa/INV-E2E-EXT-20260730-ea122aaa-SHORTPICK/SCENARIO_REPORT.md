# Scenario Report — SHORTPICK

## Verdict: **PASS**

- Run ID: `INV-E2E-EXT-20260730-ea122aaa-SHORTPICK`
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
                "id": "56",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "60.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            56
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 0,
        "available_quantity": 60
    },
    "after_reserve": {
        "rows": [
            {
                "id": "56",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "60.0000",
                "reserved_quantity": "60.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            56
        ],
        "quantity_on_hand": 60,
        "reserved_quantity": 60,
        "available_quantity": 0
    },
    "after_stock_out": {
        "rows": [
            {
                "id": "56",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "5.0000",
                "reserved_quantity": "5.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            56
        ],
        "quantity_on_hand": 5,
        "reserved_quantity": 5,
        "available_quantity": 0
    }
}
```

### Key IDs
```json
{
    "second_dispatch_id": 34,
    "request_id": 210,
    "dispatch_id": 33,
    "stock_out_voucher_id": 167,
    "short_pick_policy": "A_reservation_remains_open_outbound_link_released"
}
```

### Notes
- Pack>picked blocked: Packed quantity cannot exceed picked quantity.
- Short-pick policy: A_reservation_remains_open_outbound_link_released
- Short-pick reason recorded on package notes: Physical count shortage during controlled E2E test
- Second outbound 34 created for remaining 5 (not fully executed)
- Pack>picked blocked: Packed quantity cannot exceed picked quantity.
- Short-pick policy: A_reservation_remains_open_outbound_link_released
- Short-pick reason recorded on package notes: Physical count shortage during controlled E2E test
- Second outbound 34 created for remaining 5 (not fully executed)

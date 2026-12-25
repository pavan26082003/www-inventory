# Scenario Report — CONCURRENCY

## Verdict: **PASS**

- Run ID: `INV-E2E-EXT-20260730-ea122aaa-CONCURRENCY`
- Type: service-level CLI + database validation (not browser)
- Error: none
- Remaining records: 0
- Cleanup OK: yes

### Stock stages
```json
{
    "rep1_before": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "100.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 0,
        "available_quantity": 100
    },
    "rep1_after": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "100.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 100,
        "available_quantity": 0
    },
    "rep2_before": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "100.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 0,
        "available_quantity": 100
    },
    "rep2_after": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "100.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 100,
        "available_quantity": 0
    },
    "rep3_before": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "0.0000",
                "available_quantity": "100.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 0,
        "available_quantity": 100
    },
    "rep3_after": {
        "rows": [
            {
                "id": "59",
                "warehouse_id": "1",
                "location_id": "1",
                "quantity_on_hand": "100.0000",
                "reserved_quantity": "100.0000",
                "available_quantity": "0.0000",
                "status": "active"
            }
        ],
        "row_ids": [
            59
        ],
        "quantity_on_hand": 100,
        "reserved_quantity": 100,
        "available_quantity": 0
    }
}
```

### Key IDs
```json
{
    "concurrency_reps": [
        {
            "rep": 1,
            "request_a": 213,
            "request_b": 214,
            "reserved_a": 70,
            "reserved_b": 30,
            "balance_reserved": 100,
            "worker_a": {
                "request_id": 213,
                "pid": 14208,
                "ok": true,
                "error": null,
                "reserved_now_qty": 70,
                "started_at": "2026-07-30T03:33:34-05:00",
                "reservation_id": 53,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 70,
                    "reservation_id": 53
                },
                "finished_at": "2026-07-30T03:33:35-05:00"
            },
            "worker_b": {
                "request_id": 214,
                "pid": 14196,
                "ok": true,
                "error": null,
                "reserved_now_qty": 30,
                "started_at": "2026-07-30T03:33:34-05:00",
                "reservation_id": 54,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 30,
                    "reservation_id": 54
                },
                "finished_at": "2026-07-30T03:33:35-05:00"
            }
        },
        {
            "rep": 2,
            "request_a": 215,
            "request_b": 216,
            "reserved_a": 30,
            "reserved_b": 70,
            "balance_reserved": 100,
            "worker_a": {
                "request_id": 215,
                "pid": 5196,
                "ok": true,
                "error": null,
                "reserved_now_qty": 30,
                "started_at": "2026-07-30T03:33:35-05:00",
                "reservation_id": 56,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 30,
                    "reservation_id": 56
                },
                "finished_at": "2026-07-30T03:33:36-05:00"
            },
            "worker_b": {
                "request_id": 216,
                "pid": 13352,
                "ok": true,
                "error": null,
                "reserved_now_qty": 70,
                "started_at": "2026-07-30T03:33:35-05:00",
                "reservation_id": 55,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 70,
                    "reservation_id": 55
                },
                "finished_at": "2026-07-30T03:33:36-05:00"
            }
        },
        {
            "rep": 3,
            "request_a": 217,
            "request_b": 218,
            "reserved_a": 30,
            "reserved_b": 70,
            "balance_reserved": 100,
            "worker_a": {
                "request_id": 217,
                "pid": 10524,
                "ok": true,
                "error": null,
                "reserved_now_qty": 30,
                "started_at": "2026-07-30T03:33:36-05:00",
                "reservation_id": 58,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 30,
                    "reservation_id": 58
                },
                "finished_at": "2026-07-30T03:33:37-05:00"
            },
            "worker_b": {
                "request_id": 218,
                "pid": 9516,
                "ok": true,
                "error": null,
                "reserved_now_qty": 70,
                "started_at": "2026-07-30T03:33:36-05:00",
                "reservation_id": 57,
                "raw": {
                    "target_qty": 70,
                    "reserved_now_qty": 70,
                    "reservation_id": 57
                },
                "finished_at": "2026-07-30T03:33:37-05:00"
            }
        }
    ]
}
```

### Notes
- Rep 1: A=70, B=30, balance_reserved=100
- Rep 2: A=30, B=70, balance_reserved=100
- Rep 3: A=30, B=70, balance_reserved=100
- Rep 1: A=70, B=30, balance_reserved=100
- Rep 2: A=30, B=70, balance_reserved=100
- Rep 3: A=30, B=70, balance_reserved=100

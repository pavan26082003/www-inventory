# Consumer, Retry and Dead-Letter Design

## Existing state

No CodeIgniter application command or Spark front controller existed. MIR consumption was split among:

- test-only calls,
- page-triggered Finance synchronization,
- Procurement manual intake/controllers,
- batch services with no durable per-message lock, and
- target methods that sometimes updated the MIR row themselves.

There was no durable attempt history, next-attempt time, lock owner/time, stale-lock recovery, dead-letter state, or central event registry.

## Added foundation

Commands:

```text
php spark integrations:consume --dry-run --limit 50
php spark integrations:consume --target finance --event-key <exact-key> --dry-run
php spark integrations:consume --message-id <id> --dry-run
php spark integrations:diagnose --brand 1 --branch 0
```

The consume command is no-write unless `--write` is explicitly present.

### Runtime sidecar

`erp_integration_runtime_states` adds, without rewriting historical MIR rows:

- message ID
- runtime status
- attempt count
- next attempt time
- lock owner/time
- processing start time
- last error type/message
- completed/dead-letter time
- target reference type/ID/number and response
- correlation ID
- idempotency key

`erp_integration_attempt_history` retains every completed, retry, or dead-letter attempt outcome and error.

Both tables have a foreign key to the ERP MIR row. No global database lock is used.

### Selection and safety

- Read/no-write mode can inspect pending, approved, processing, and failed messages.
- Write mode selects only pending/failed/processing candidates that pass the explicit new-message boundary.
- Target, exact event key, message ID, and limit filters are supported.
- Source/target module names, event key, JSON payload, schema version, and registered consumer are validated.
- Missing correlation/idempotency values are represented safely as `mir-<id>` and `mir:<id>` in the runtime state; existing shared IDs are not changed.

### Atomic lock

Each message gets one sidecar row. A single conditional update acquires only that message when it is due or when an old processing lock is stale. Concurrent workers cannot both increment/acquire the same eligible state.

The target consumer executes outside an ERP transaction. This avoids a transaction spanning ERP plus Procurement/Finance/Inventory databases.

### Completion and retry

- The MIR is marked completed only after the target consumer reports success.
- Transient errors use exponential backoff from 60 seconds.
- Permanent validation/contract errors go directly to dead letter.
- Transient failures dead-letter after five attempts.
- Full error type/message history is retained.
- Stale processing locks are recoverable after 900 seconds by default.

### Registered Phase 1 contracts

| Source | Target | Event prefix | Consumer |
|---|---|---|---|
| Finance | Procurement | `finance.vendor_payment.` | `ProcurementPaymentMessageConsumer` |
| Finance | Procurement | `finance.vendor_invoice.` | `ProcurementPaymentMessageConsumer` |
| Inventory | Procurement | `inventory.item.` | `ProcurementItemMessageConsumer` |
| Procurement | Finance | `procurement.finance_approval.` | `FinanceInboundMessageConsumer` |
| Procurement | Finance | `procurement.vendor_invoice.` | `FinanceInboundMessageConsumer` |
| Inventory | Finance | `inventory.finance.` | `FinanceInboundMessageConsumer` |

Unknown event contracts fail closed. No prefix is routed merely because its target module appears installed.

### Deliberately unregistered

- Inventory purchase-request intake
- Procurement PO/vendor acceptance to Inventory inbound
- Inventory receipt-status callback to Procurement
- Purchase return/replacement flows
- Finance return/refund/credit-note callback
- Legacy `finance.bank_payment.*`

These require reconciliation or contract refactoring before worker activation. In particular, the existing Inventory PO consumer both performs the target action and updates the MIR; it must be separated into a target-only idempotent adapter before registration.

## Dry-run result

The command inspected 50 historical candidate rows:

- completed by worker: 0
- retry rows written: 0
- dead-letter rows written: 0
- locks written: 0
- runtime state rows after run: 0
- attempt history rows after run: 0

Registered historical Finance inbound contracts validated read-only. Every historical row remained write-ineligible because no new-message boundary is configured.

## Activation sequence for new messages

Do not enable until the next-phase contract adapters and monitoring are approved.

1. Record the current maximum MIR ID after reconciliation.
2. Set `ERP_INTEGRATION_MIN_MESSAGE_ID` to that maximum, or set a controlled `ERP_INTEGRATION_NOT_BEFORE` timestamp.
3. Keep `ERP_INTEGRATION_ALLOW_HISTORICAL_REPLAY=0`.
4. Set `ERP_INTEGRATION_CONSUMERS=1`.
5. Start with `--dry-run --target <module>` and a low limit.
6. Enable scheduled `--write` runs only for registered contracts.
7. Monitor runtime state and attempt history; stop on any dead-letter event.

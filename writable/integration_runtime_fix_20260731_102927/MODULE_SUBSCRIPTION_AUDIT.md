# Module Subscription and Entitlement Audit

## Source of truth

The effective source is:

1. `erp_db.erp_modules` for global module availability.
2. `erp_db.erp_company_module_subscriptions` for brand/branch entitlement and integration mode.
3. `procurement_db.proc_module_integrations` only for optional local endpoint/fallback overrides.

`ProcurementIntegrationModel` already used the ERP subscription table as authoritative. The defect was missing Finance data, not a missing brand-specific code branch.

## Defect

The global Finance module was active, but brands 1, 2, and 3 had only Inventory and Procurement subscription rows. Procurement correctly concluded that Finance was not subscribed and selected manual-only behavior.

The local `proc_module_integrations` table had 0 rows and did not supply an external Finance integration.

## Correction

The idempotent SQL patch inserts Finance only when:

- the same brand/branch already has an active/trial Procurement subscription, and
- the global Finance module is active.

It uses `INSERT IGNORE`, so an existing Finance row—including an explicitly inactive/disabled row—is not overwritten. No `if ($brandId === 1)` exception was introduced.

Inserted rows:

| ID | Brand | Branch | Module | Subscription | Mode |
|---:|---:|---:|---|---|---|
| 7 | 1 | 0 | FINANCE | active | internal_erp |
| 8 | 2 | 0 | FINANCE | active | internal_erp |
| 9 | 3 | 0 | FINANCE | active | internal_erp |

`ProcurementIntegrationModel` was also corrected to:

- select branch-specific local overrides before branch 0,
- preserve an explicit `disabled` mode instead of silently converting it to manual,
- report whether Finance approval is required,
- report integration enabled state, and
- report whether manual fallback is allowed.

## Diagnostic command

```text
php spark integrations:diagnose --brand 1 --branch 0
```

For brand 1, Inventory, Procurement, and Finance all reported:

- global status `active`
- subscription `active`
- source `erp_subscription`
- integration mode `internal_erp`
- integration enabled `true`

Endpoint class/method checks passed for all three. The command also reports registered consumer availability; Inventory correctly remains false until its existing PO consumer is adapted to the new worker contract.

## Result

Subscription detection: **PASS**.

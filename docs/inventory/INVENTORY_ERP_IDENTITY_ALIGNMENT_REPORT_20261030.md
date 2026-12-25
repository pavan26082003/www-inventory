# Inventory ERP Identity Alignment Report

Date: 2026-10-30  
Scope: Inventory module, `erp_db`, and Factor organization identity only

## Outcome

Inventory now follows the current ERP identity contract:

- Inventory operational tables continue to use the numeric Factor brand surrogate (`224` for Artic Fox).
- ERP access grants use the canonical Factor brand code (`BR26W3Z5V8AD`).
- ERP access grants use the Factor branch string (`BH26NDX76FG5`).
- Factor `access.module_access` is required to include `inventory` before an ERP Inventory grant is accepted.
- Removed legacy tables are no longer queried by the Inventory application paths.

## Root causes found

1. Inventory still queried removed tables: `erp_user_brand_access`, `erp_roles`, `erp_user_roles`, and `erp_role_permissions`.
2. The Inventory dashboard compared numeric business brand IDs directly with canonical ERP grant brand IDs.
3. Some Inventory settings JavaScript parsed Factor branch strings as integers.
4. `FactorSchema` selected `factor_db1` when CodeIgniter booted in production mode, although this installation is configured for `factor_db2`.
5. One active ERP Inventory grant belonged to a user whose Factor module list did not include Inventory.

## Application corrections

- Access context and roles are projected from `erp_user_module_access.access_level`.
- Brand conversion uses `CanonicalBrandId` at ERP access boundaries.
- Branch IDs remain strings end-to-end.
- Factor membership and module eligibility are checked before Inventory access is returned or assigned.
- Dashboard, requests, warehouse manager, item master manager, context switcher, profile, and Users & Roles data paths were aligned.
- The local Inventory grant fixture now uses only the current Factor + ERP module grant model.
- Role permission editing is shown as read-only because the removed role-master tables are no longer an authority.

## Database repair applied

Package: `database/inventory_erp_identity_alignment_v1`

The apply step first copied affected Inventory grants into:

`erp_db.erp_inventory_grant_backup_20261030`

Results:

| Check | Before | After |
|---|---:|---:|
| Numeric Inventory grant brand IDs | 0 | 0 |
| Invalid active brand/branch links | 0 | 0 |
| Active Factor module mismatches | 1 | 0 |

Grant changes:

- User `177`: owner grant stayed active and valid.
- User `219`: admin grant was suspended because Factor did not enable Inventory for that user.
- No grant row was deleted.

Rollback is available in `04-rollback.sql` and restores the backed-up grant state.

## Verification

`tests/inventory_erp_identity_alignment_verification.php` passed all checks:

- numeric Inventory brand resolves to the canonical ERP brand;
- Factor branch string is preserved;
- the valid owner grant resolves;
- the Factor-ineligible grant fails closed;
- the access dashboard loads without legacy tables;
- only one valid active branch grant is counted;
- the Inventory dashboard resolves the canonical grant from numeric brand `224`;
- warehouse manager lookup uses valid branch-exact grants.

Final result: `FAILED 0`.

PHP syntax checks also passed for all modified PHP files.

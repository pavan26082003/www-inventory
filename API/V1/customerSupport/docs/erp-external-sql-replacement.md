# ERP API requirements — active Customer Support SQL replacements

Customer Support currently reads ERP branch authorization through `ErpBranchAccessService`. Module grant and company entry requirements remain in `erp-customer-support-access-api.md`. This document covers the remaining direct `erp_db` read used by ticket and analytics workflows.

Authentication: existing ERP server credential with `authorization:read`. HTTP 401 for a bad credential, HTTP 403 for the wrong scope, HTTP 404 when the user or company does not exist. Success body must state authorization explicitly. Do not invent an authorized response when the provider is unavailable.

## 1. Branch access authorization — replaces ErpBranchAccessService

Current reader: `App\Services\CustomerSupport\ErpBranchAccessService`

Database: `erp_db.erp_user_branch_access`

Active SQL predicates:

- `user_id` = Factor / ERP user id
- `brand_id` = Factor brand id
- `access_status` = `active`
- `branch_id` equals the Factor branch id, or `branch_id` is NULL for brand-wide access

Inputs:

- `factor_user_id` integer
- `factor_brand_id` integer
- `factor_branch_id` integer, or null for brand-wide ticket work
- `source_module` = `customer_support`

Required response fields:

- `authorized` boolean
- `branch_id` integer or null
- `scope` one of `branch`, `brand_wide`, `denied`
- optional `branch_ids` array for list operations

List operation: return authorized Factor branch ids for one user and Factor brand. A NULL branch grant means every active Factor branch of that brand that E-Factor reports as active.

Consumers: `TicketService` branch selection, `AnalyticsFilterService`, `BranchValidationService`, `BranchScopeContext`

Failure when unavailable: deny specific branch selection. Brand-wide work without a branch id may continue only when the ticket path already allows an unspecified branch.

Approved equivalent today: none. `POST api/v1/erp/authorization/check` does not return Factor branch grants for `customer_support`.

## 2. Module access and company entry

See `erp-customer-support-access-api.md` for identity resolve, company map, active `customer_support` grant checks, and grant/update/suspend/reactivate/revoke writes.

The previous Customer Support ERP Owner SQL bypass has been removed. ERP Owner status alone must not open Customer Support. Historical Owner console access depends on local Customer Support role assignment in `customer_support`.

## Customer Support client readiness

`App\Services\CustomerSupport\ErpBranchAccessApiClient` documents the branch-access contract and returns unavailable without opening `erp_db`. `ErpCustomerSupportAccessClient` remains blocked for module writes. `ErpAuthorizationClient` continues to call the existing authorization check for verified company maps and treats non-authorized outcomes as denied. Historical `ErpBranchAccessService` remains until the branch-access API is delivered.

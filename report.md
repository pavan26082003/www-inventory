# Inventory Factor-Only Authorization Migration Plan

**Type:** Analysis only. No source, schema, Factor, or ERP data was changed.  
**Date:** 2026-10-31  
**Working tree:** `c:\Program Files\Ampps\www`  
**HRMS reference:** current working source plus `app/Services/HRMS/Authorization/*` (same classes as `HRMS_Replace_v1.zip`)  
**Inventory working source:** `app/Controllers/Inventory`, `app/Models/Inventory`, `API/V1/Inventory`, `app/Config/Inventory_Routes.php`, `app/Config/Inventory_Database.php`

Legend used below:

- **Confirmed** — observed in source with path and line numbers.
- **Recommendation** — proposed Inventory change; not implemented.
- **Assumption** — not verified against a live HTTP call or a live schema dump in this audit.
- **Contract gap** — Factor/organization HTTP surface is missing or is not usable as specified for a separate Inventory process.

This audit did **not** execute SQL, HTTP Factor calls, or Inventory acceptance tests.

---

## 1. Executive Summary

HRMS entry is already Factor-first: session Factor user → identity proof → `access.module_access` JSON for `hrms` → brand/branch/subscription checks → local `hrms_users` / `hrms_roles`. ERP `erp_users` / `erp_user_module_access` are not required to open HRMS.

Inventory has **partially** moved the same way, but it is **not** migration-complete:

1. Inventory **does** call `FactorAuthorizationService` and `ErpOrganizationService` for module eligibility and company/branch lists (`InventoryBaseController.php` 1288–1365, `InventoryAccessModel.php` 97–112, 693–718).
2. Inventory **does not** call Factor over HTTP. It uses in-process PHP classes that query Factor tables on `\Config\Database::connect()` and `FactorSchema::name()`. That is acceptable only while Inventory is the same CodeIgniter application as Factor. The required target architecture forbids copying that SQL into Inventory.
3. Session and operational tenancy still use a **numeric Factor surrogate** `brand_id` (`CanonicalBrandId::surrogate`, `inventory_active_brand_id`). Canonical codes such as `BR26W3Z5V8AD` exist only as `canonical_brand_id` beside that integer. Inventory `brand_id` columns were remapped to surrogates `203/204/205` (`database/migrations/2026_10_25_inventory_factor_company_ids.sql`), not to Factor `brands.brand_id` strings.
4. Local operational roles (receiving, QC, putaway, pick, pack, dispatch) are **not** stored in Inventory. Runtime permissions are a hard-coded map from Factor `access_level` (`owner|admin|manager|operator|viewer`) (`InventoryBaseController.php` 988–1046). The access UI still reads `erp_permissions` (`InventoryAccessModel.php` 418–432).
5. The HTML shell (`InventoryController::index`, lines 13–26) **renders even when `can_access` is false**. JSON APIs generally call `requireInventoryAccess()`. That is a denial-handling gap versus HRMS `requireHrmsLogin()`.
6. Factor HTTP APIs exist for authorize / modules / branches / grant / revoke (`API/V1/Factor/FactorAuthorizationApiController.php`) and organization companies/branches (`API/V1/Organization/OrganizationApiController.php`). **Confirmed contract gap:** Factor authorize/grant uses **browser session only** (`actorUserId()` at lines 141–147). Organization APIs accept `X-Factor-Organization-Token`. There is **no verified HTTP identity-only endpoint**. There is **no verified HTTP user-directory endpoint**.

**Highest-priority work (when implementation is approved):** introduce an Inventory HTTP Factor client (fail-closed); stop treating ERP grants as entry; store canonical string `brand_id` / `branch_id` in `inventory_db`; create Inventory-local operational roles; deny the Inventory shell on Factor denial; do not copy Factor SQL into Inventory.

**Recommended database approach:** clean rebuild of demo `inventory_db` with varchar Factor brand/branch IDs, rather than preserving numeric surrogate compatibility. Do not modify Factor or ERP data.

---

## 2. Existing HRMS Factor Authorization Architecture

### 2.1 Two copies of Factor services (confirmed)

| Location | Used by |
|---|---|
| `app/Services/HRMS/Authorization/FactorAuthorizationService.php` (ZIP + working source) | HRMS `HRMSBaseModel::buildHrmsErpContext` (line 329) |
| `app/Services/Factor/FactorAuthorizationService.php` | Inventory, ERPBaseModel, mutator API |

The two classes are the same design: `authorizeModule`, `listAssignedModules`, `listAuthorizedBranches`, overlay/subscription rules. Inventory currently imports **`App\Services\Factor\...`**, not the HRMS Authorization namespace.

**Recommendation:** Inventory must not depend on either PHP class at the end state. It must call HTTP APIs. Do not copy Factor SQL from either class into Inventory.

### 2.2 How an authenticated Factor user enters HRMS (confirmed)

1. Browser hits `/hrms/...` with main-site session (`Security_Controller` → `$this->login_user->id`).
2. `HRMSBaseController::getIncomingHrmsBridge()` (lines 115–) treats `login_user->id` as Factor `users.id`. Query `user_id` is accepted only when it matches that session (or a locked local-dev bridge).
3. `HRMSBaseController::getHrmsContext()` (around 240–289) calls `HRMSBaseModel::buildHrmsErpContext()`.
4. `buildHrmsErpContext()` (`HRMSBaseModel.php` 281–287, 328+) uses HRMS `FactorAuthorizationService::authorizeModule(..., 'hrms')`.
5. On allow: resolve/provision local `hrms_users` (`findHrmsUserForAuthorizedIdentity` / `provisionAuthorizedErpActor`, `HRMSBaseController.php` 281–289).
6. Local HRMS roles/permissions load from `hrms_db` and **cannot grant entry** (`HRMSBaseController.php` 301–302).
7. `requireHrmsLogin()` (63–76) redirects or shows denial. AJAX uses HTTP 403 (`requireHrmsAjaxLogin`, 79–95).

Despite the flag `$hrmsRequireErpAccess = true` (`HRMSBaseController.php` 48), “ERP access” now means Factor HRMS authorization (`erp_can_access` is set from Factor). Missing `erp_users` does not 403.

### 2.3 Factor user verification (confirmed)

`ErpFactorIdentityVerifier::verify()` (`app/Services/ERP/ErpFactorIdentityVerifier.php` 20–40, duplicated under `app/Services/HRMS/Authorization/ErpFactorIdentityVerifier.php`) reads Factor `users` on `\Config\Database::connect()`: active, not deleted, `disable_login` clear.

`FactorAuthorizationService::authorizeModule()` calls this first (`FactorAuthorizationService.php` 80–84). Failure reason: `FACTOR_ACCOUNT_INVALID`.

### 2.4 Brand membership (confirmed)

`loadMembership()` reads Factor `access` for `user_id` + canonical `brand_id`, preferring empty `branch_id` (company-wide) (`FactorAuthorizationService.php` 486–497). Missing row → `MEMBERSHIP_MISSING`. Non-active status → `MEMBERSHIP_*`.

Canonical brand key: `CanonicalBrandId::grantBrandKey()` (`app/Services/ERP/CanonicalBrandId.php` 73–76), which maps numeric surrogate ↔ `brands.brand_id` by querying Factor `brands` through `ERP_Database::connect()` + `FactorSchema::name()` (`warm()`, 78–99).

### 2.5 Branch access (confirmed)

- Empty branch → `BRANCH_REQUIRED` (`authorizeModule` lines 76–78).
- Branch must be an active branch of the brand (`branchBelongsToBrand`, 475–484). Else `BRANCH_NOT_IN_BRAND`.
- Membership `access.branch_id` if set must equal requested branch (`authorizeModule` 100–104). Else `BRANCH_SCOPE_DENIED`.
- `listAuthorizedBranches()` (198–235) returns all active brand branches for company-wide membership, else the one membership branch.

### 2.6 `access.module_access` JSON (confirmed)

Decoded in `decodeModules()`. Module key must be present or deny `MODULE_NOT_ASSIGNED` (`authorizeModule` 106–109). Overlay `user_module_access` with `suspended|removed|inactive` → `MODULE_REVOKED_OVERLAY` (111–115). Overlay is **not** an independent grant.

### 2.7 Owner / Admin levels (confirmed)

- Brand owner: `brands.current_owner_user_id` (`isBrandOwner`, 238–252) forces `access_level = owner` (`authorizeModule` 126–127).
- Otherwise overlay `user_module_access.access_level` for the **requested branch or empty**, ordered exact branch first (`resolveAccessLevel`, 310–328). Default `operator`.
- Delegated HRMS admin: `actorMayManageHrmsAccess` (266–296) requires owner, Control Center super-admin, or `hrms_admin_local` plus Factor HRMS `owner|admin` on a **concrete** branch.

### 2.8 HRMS-local roles (confirmed)

Stored in `hrms_roles`, `hrms_permissions`, `hrms_role_permissions`, `hrms_user_roles` (`HRMSBaseModel` table map). They constrain UI/features after Factor allows entry. They must not elevate a Factor viewer to owner (`HRMSBaseController.php` 306–317).

**Partial leftover:** `HRMSRolesModel.php` still contains write paths to `erp_role_permissions` / `erp_user_roles` / `erp_permissions` (comments at 939, 1117; inserts around 959–1186, 1351–1365). Runtime HRMS login does not require those tables. Classify as **legacy compatibility**, not the entry gate.

### 2.9 Grant / revoke (confirmed)

`FactorModuleAccessMutator` (`app/Services/Factor/FactorModuleAccessMutator.php` and HRMS Authorization copy):

- Updates only `access.module_access` JSON for one module key.
- Does not INSERT membership (`MEMBERSHIP_REQUIRED`).
- HRMS mutations require a concrete branch (`BRANCH_REQUIRED`).
- Non-owner cannot mutate company-wide (empty) membership (`COMPANY_SCOPE_DENIED`).
- Writes `access_module_audit` or fails the transaction.
- HTTP: `POST /api/v1/factor/modules/grant` and `/revoke` (`FactorAuthorizationApiController.php` 87–135).

HRMS employee enable/disable: `FactorHrmsModuleEligibilityService` + `EmployeeDigitalAccessService` (local `can_login` on `hrms_users`).

### 2.10 Denial (confirmed)

Reason codes from `authorizeModule`: `UNAUTHENTICATED`, `INVALID_SCOPE`, `BRANCH_REQUIRED`, `FACTOR_ACCOUNT_INVALID`, `MEMBERSHIP_*`, `BRANCH_NOT_IN_BRAND`, `BRANCH_SCOPE_DENIED`, `MODULE_NOT_ASSIGNED`, `MODULE_REVOKED_OVERLAY`, `SUBSCRIPTION_EXPIRED`, `SUBSCRIPTION_MISSING`, `MODULE_CATALOGUE_INACTIVE`, `FACTOR_UNAVAILABLE` (catch at 143–146, fail-closed).

HRMS UI: access-denied page + 403 AJAX with a log reference.

### 2.11 Remaining ERP authorization in HRMS (confirmed)

| Item | Status |
|---|---|
| `erp_users` / `erp_user_module_access` for login | Removed from runtime path (`HRMSBaseModel.php` 285) |
| `ERP_Database` in `CanonicalBrandId::warm()` | Still used to read Factor `brands` (cross-schema) |
| `ErpOrganizationService` | In-process `FactorOrganizationReader` SQL, not HTTP (`ErpOrganizationService.php` 7–12) |
| `HRMSRolesModel` ERP role writes | Legacy; not the login gate |
| Field names `erp_user_id`, `erp_can_access` | Compatibility aliases of Factor identity / Factor allow |

**Fully implemented:** Factor-gated HRMS entry, owner provision, grant/revoke of `hrms` only.  
**Partial:** dual Factor service namespaces; leftover ERP role SQL; in-process Factor SQL (valid inside Factor/ERP host, not a pattern for Inventory HTTP).

---

## 3. Current Inventory Authorization Architecture

### 3.1 Entry path (confirmed)

1. Routes: `app/Config/Inventory_Routes.php` (included from `Routes.php` 163–164). Shell `/inventory`, APIs `/api/v1/inventory/*`.
2. `InventoryController::index()` always renders the shell (`InventoryController.php` 13–26). **No `can_access` check.**
3. Identity: `$this->login_user->id` (`getMainWebsiteUserId`, `InventoryBaseController.php` 586–593).
4. `resolveInventoryErpUserId()` (600–619): session id must match optional `user_id` query; then `ErpFactorIdentityVerifier::verify()`. Cache name still says “ErpUserId” but value is Factor `users.id` (comment lines 28, 595–598).
5. Allowed contexts: `ErpOrganizationService::listCompanies` + `FactorAuthorizationService::listAssignedModules` must include `inventory` + `listAuthorizedBranches` + `authorizeModule(..., 'inventory')` (`getInventoryAllowedContexts`, 1288–1365).
6. Active scope: query `brand_id` (**int**) + `branch_id` (string) or session `inventory_active_brand_id` / `inventory_active_branch_id` (`getInventoryActiveScope`, 1163–1236). Contexts store **surrogate** `brand_id` and `canonical_brand_id` (1343–1346).
7. Roles: one role from Factor `access_level` (`resolveInventoryRoles`, 988–1024). Empty roles if Factor denies.
8. Permissions: hard-coded map (`getInventoryRolePermissionMap`, 654+) via compatibility aliases (`getInventoryRoleCompatibilityMap`, 877–897).
9. JSON APIs typically `requireInventoryAccess()` on `getInventoryContext()['can_access']` (e.g. `InventoryAccessApiController.php` 32–38; many logistics/stock controllers).

**Partial migration:** Factor is already the module gate for APIs. HTML shell and numeric tenancy remain.

### 3.2 Identity verification (confirmed)

Same `ErpFactorIdentityVerifier` as HRMS — **direct Factor SQL**, not HTTP (`InventoryBaseController.php` 612, 634). Display name also queries `` `{FactorSchema}.users` `` via `resolveInventoryErpDb()` (`loadInventoryFactorUserRow`, 1454–1466; connection picker 1469–1496 can land on `erp_db` or `default`).

### 3.3 Brand / branch (confirmed)

- Brand for Factor APIs: canonical string via `CanonicalBrandId`.
- Brand for Inventory session and most queries: **integer surrogate**.
- Branch in PHP: Factor string (`FactorBranchId::normalize`).
- `InventoryBaseModel::assertFactorBranch()` (326–342) uses in-process `ErpOrganizationService::branchBelongsToCompany`.
- Warehouse/stock tables: `branch_id VARCHAR(60)` after `database/migrations/2026_10_26_inventory_branch_id_varchar.sql`. Values may still be numeric digit strings (migration comment: “not Factor branch ids”).

### 3.4 Module eligibility (confirmed)

`module_key = 'inventory'` in Factor JSON. Contexts skip companies without `inventory` in `listAssignedModules` (`InventoryBaseController.php` 1322–1325). Grant/revoke: `InventoryAccessModel::saveUserAccess` (71–125) calls `FactorModuleAccessMutator` **in process**, without `hrms_admin_local` / Inventory-equivalent delegated options. Non-owners will receive `ACTOR_FORBIDDEN` unless they are brand owner or CC admin (`FactorModuleAccessMutator.php` 81–93).

### 3.5 Local Inventory permissions (confirmed)

- No `inventory_users` table in `InventoryBaseModel::$inventoryTables` (13–54).
- Access dashboard synthesizes roles from Factor levels (`getRoles`, 398–416).
- Permission catalogue still loaded from **`erp_permissions`** (`getPermissions`, 418–432).
- `saveRolePermissions` throws: permissions are “fixed by access level” (61–68).
- Hard-coded operational keys exist (`inv_admin`, `inv_wh_manager`, `inv_operator`, `inv_qc` in labels 904–907) but **`resolveInventoryRoles` never emits `inv_qc` or receiving/putaway/dispatch roles**. Owner/admin collapse to `inventory_owner`/`inventory_admin` → `inv_admin` (compatibility map 880–884).
- `inventory_warehouse_location_roles` is listed on the Inventory table map (`InventoryBaseModel.php` 52) as warehouse-location operational assignment — **KEEP / LOCALIZE**, not Factor module eligibility.

### 3.6 ERP usage that is not the entry gate (confirmed)

| Use | Classification |
|---|---|
| `erp_requests` and manufacturing callbacks | KEEP — integration |
| `erp_audit_logs` writes from access model (873–886) | INVESTIGATE — should be `inventory_audit_logs` |
| `erp_permissions` for access UI | REMOVE / LOCALIZE |
| `erp_numbering_sequences` in `InventorySettingsModel.php` 24 | INVESTIGATE — numbering may stay ERP or move local |
| `ERPBaseModel` import in `InventoryBaseController.php` 6 | UNUSED import — REMOVE later |
| `InventoryAccessModel::resolveErpConnection()` 899–934 | REPLACE — must not scan `erp_db`/`default` for Factor `users` |
| Cross-schema `` `{schema}`.users `` / `` `.access` `` in AccessModel 478–541 | REPLACE with Factor HTTP; do not keep SQL |

### 3.7 Session (confirmed)

- `inventory_active_brand_id` int (`setInventorySessionInt`, 1231).
- `inventory_active_branch_id` string (1232).
- No Factor decision cache with TTL. Revocation is visible on next `authorizeModule` call in-process; an HTTP client will need explicit revalidation.

### 3.8 Filters / middleware (confirmed)

`app/Config/Filters.php` has **no Inventory-specific filter**. Authorization is controller-level. **Recommendation:** a shared Inventory auth filter after the HTTP client exists.

---

## 4. HRMS vs Inventory Comparison

| Component | HRMS implementation | Current Inventory | Required Inventory change |
|---|---|---|---|
| Authentication | Main-site session = Factor `users.id` (`HRMSBaseController.php` 98–113) | Same (`InventoryBaseController.php` 586–619) | Keep session; do not trust query `user_id` unless it matches session (already checked at 607–610) |
| Factor verification | `ErpFactorIdentityVerifier` SQL (`verify` 20+) | Same in-process SQL | **REPLACE** with Factor HTTP authorize (identity is included). Do not copy SQL |
| Module access | `authorizeModule(..., 'hrms')` (`HRMSBaseModel.php` 329+) | `authorizeModule(..., 'inventory')` (`InventoryBaseController.php` 1005–1006, 1334) | Same decision, via HTTP `POST /api/v1/factor/authorize` |
| Brand membership | Factor `access` + canonical `brand_id` | Same, then **surrogate int** for session | Store/use **string** `BR…` only |
| Branch membership | Factor string `BH…`, empty denied | Factor string in PHP; DB may still hold numeric strings | Rebuild/migrate all `branch_id` to Factor ids |
| Owner entry | Factor owner → provision `hrms_users` (`HRMSBaseController.php` 287–289) | Owner gets `inventory_owner` → `inv_admin` map; **no local user row** | Provision local Inventory user/profile **without** granting module eligibility |
| Employee entry | Factor `hrms` + local `can_login` | Factor `inventory` only; no local `can_login` | Add local assignment for operational work; Factor still required |
| Local roles | `hrms_roles` / `hrms_user_roles` | Synthesized from Factor `access_level` only | **LOCALIZE** operational roles in Inventory DB |
| Role permissions | `hrms_permissions` matrix | Hard-coded PHP map + optional `erp_permissions` | Inventory-owned permission tables; never ERP |
| Session context | HRMS user + Factor brand/branch strings | `inventory_active_brand_id` **int** + branch string | Session `brand_id` = canonical string |
| ERP dependency | Not required for login | Not required for `authorizeModule`; still used for permissions catalogue, audit, numbering, connection probing | Remove auth ERP; keep `erp_requests` integrations |
| Authorization APIs | Factor HTTP exists; HRMS does not use it (in-process) | Inventory does not use HTTP | Inventory **must** use HTTP |

---

## 5. ERP Dependencies to Remove or Preserve

### 5.1 File-by-file (Inventory + shared classes Inventory already calls)

| Path | Method / area | Lines | Finding | Class |
|---|---|---|---|---|
| `app/Controllers/Inventory/InventoryBaseController.php` | `use ERPBaseModel` | 6 | Unused import | REMOVE |
| same | `resolveInventoryErpUserId` | 600–619 | Factor id + SQL verifier | REPLACE (HTTP) |
| same | `resolveAuthenticatedFactorUserId` | 629–640 | SQL verifier | REPLACE |
| same | `resolveInventoryRoles` | 988–1024 | Factor PHP service; int brand | REPLACE HTTP; string brand |
| same | `getInventoryActiveScope` | 1163–1236 | int `brand_id` session | REPLACE string ids |
| same | `getInventoryContextOptions` | 1239–1285 | int brand keys | REPLACE |
| same | `getInventoryAllowedContexts` | 1288–1365 | In-process org + Factor SQL services | REPLACE HTTP |
| same | `findInventoryContext` | 1367–1383 | int brand match | REPLACE |
| same | `loadInventoryFactorUserRow` | 1454–1466 | Cross-db Factor `users` | REPLACE HTTP profile (gap if no profile API) |
| same | `resolveInventoryErpDb` / `isValidInventoryErpConnection` | 1469–1518 | Probes Factor via ERP/default | REMOVE for auth |
| `app/Models/Inventory/InventoryAccessModel.php` | constructor `resolveErpConnection` | 19–21, 899–934 | Prefers `erp_db` then Factor schema | REPLACE |
| same | `saveUserAccess` | 71–125 | In-process mutator + Factor org | REPLACE HTTP grant/revoke |
| same | `writeAudit` | 873–886 | `erp_audit_logs` | LOCALIZE `inventory_audit_logs` |
| same | `getUsers` / `getUserAccess` | 470–576 | SQL on Factor `access`/`users` | REPLACE; **directory API is a contract gap** |
| same | `getPermissions` | 418–432 | `erp_permissions` | LOCALIZE |
| same | `getRoles` | 398–416 | Fake Factor-level roles | LOCALIZE |
| same | `companyBranches` | 245–289 | In-process org reader | REPLACE HTTP `/api/v1/organization/*` |
| same | `getAllowedContexts` | 693–718 | Same as controller | REPLACE HTTP |
| same | `canonicalBrandKey` / surrogate `brand_id` | 679–716 | Numeric tenancy | REPLACE string |
| `app/Models/Inventory/InventoryBaseModel.php` | `assertFactorBranch` | 326–342 | In-process org | REPLACE HTTP membership |
| `app/Models/Inventory/InventorySettingsModel.php` | `$numberingTable = 'erp_numbering_sequences'` | 24 | ERP numbering | INVESTIGATE; likely KEEP until numbering is local |
| same | settings in `inventory_db` | 14–15, 27–29 | Correct Inventory DB | KEEP |
| `app/Models/Inventory/InventoryDashboardModel.php` | Factor grant | 113 | In-process Factor | REPLACE HTTP |
| same | `erp_permissions` probe | 1034 | Connection heuristic | REMOVE |
| `app/Models/Inventory/InventoryRequestsModel.php` | FactorSchema users join | 33, 555 | Cross-db Factor users | REPLACE (names via API/cache) |
| `app/Models/Inventory/InventoryWarehouseSetupModel.php` | `getBranch` / FactorAuth | 49, 340 | In-process | REPLACE HTTP |
| `app/Models/Inventory/InventoryWarehousePutawayModel.php` | `getBranch` | 2566 | In-process | REPLACE HTTP |
| `app/Models/Inventory/InventoryMastersModel.php` | `getBranch` / FactorAuth | 1297, 1346 | In-process | REPLACE HTTP |
| `app/Services/ERP/CanonicalBrandId.php` | `warm()` | 78–99 | SQL Factor brands via ERP mysqli | Inventory must **not** keep this; Factor APIs already return `brand_id` strings |
| `app/Services/ERP/ErpOrganizationService.php` | entire class | 7–47 | In-process reader; comment says it does **not** HTTP | Inventory HTTP client should call `OrganizationApiController` instead |
| `app/Services/ControlCenter/FactorOrganizationReader.php` | Factor SQL | (reader) | Factor-side | KEEP on Factor host; Inventory must not copy |
| `app/Services/Factor/FactorAuthorizationService.php` | Factor SQL | entire | Factor-side | KEEP on Factor host; Inventory HTTP only |
| `app/Models/ERP/ERPBaseModel.php` | `getModuleAccess` | 474–490 | Factor-only helper | Inventory should not call this long-term; HTTP instead |
| `API/V1/Inventory/InventoryAccessApiController.php` | `requireInventoryAccess` | 32–38 | Uses context `can_access` | KEEP pattern; feed from HTTP |
| `API/V1/Inventory/InventoryManufacturingIntegrationApiController.php` | ERP callbacks | (file) | Cross-module | KEEP |
| `API/V1/Inventory/InventoryManufacturingCallbackApiController.php` | ERP callbacks | (file) | Cross-module | KEEP |

Searches for `erp_users`, `erp_user_module_access`, `erp_user_brand_access`, `erp_user_roles` under `app/Controllers/Inventory`, `app/Models/Inventory`, and `API/V1/Inventory` found **no runtime queries** of those tables. Comments explicitly say they are not required (`InventoryAccessModel.php` 11, 903).

**Conclusion:** Inventory is **not** blocked by missing ERP identity tables today **if** Factor in-process services succeed. The remaining ERP auth surface is `erp_permissions`, connection probing, and numeric mapping through `CanonicalBrandId`/`ERP_Database`.

---

## 6. Factor API Contracts and Gaps

### 6.1 Confirmed HTTP — Factor authorization

Source: `app/Config/Factor-routes.php` 15–21, `API/V1/Factor/FactorAuthorizationApiController.php`.

Auth for these routes: **signed-in `$this->login_user->id` only** (`actorUserId`, 141–147). No organization token.

| Method | Path | Input | Success body (from service) |
|---|---|---|---|
| POST | `/api/v1/factor/authorize` | JSON `brand_id`, `branch_id`, `module_key` | `allowed`, `factor_user_id`, `brand_id`, `branch_id`, `module_key`, `reason_code`, `access_level`, `is_owner`, `membership_status`, `modules`, `subscription_status`, `message` (`authorize()` 36–50; service shape `FactorAuthorizationService.php` 32–44) |
| GET | `/api/v1/factor/modules?brand_id=` | query `brand_id`; `user_id` other than self is 403 (55–67) | `ok`, `modules`, `access_status`, `branch_id`, `message` |
| GET | `/api/v1/factor/branches?brand_id=` | query `brand_id` | `ok`, `branches[]` with `id`, `brand_id`, `branch_code`, `branch_name`, `status`, `is_head_office` |
| POST | `/api/v1/factor/modules/grant` | `target_user_id`, `brand_id`, `module_key`, `branch_id?`, `delegated_module?`, `reinstate_membership?` | `ok`, `message`, `modules`, `changed`, `reason_code` |
| POST | `/api/v1/factor/modules/revoke` | same actor/target/module/branch | same |

Denied authorize → HTTP 403 with the decision payload (line 49). Unauthenticated → 401 `UNAUTHENTICATED`.

**Do not invent** a `GET /api/v1/factor/users/{id}` — it is not in this controller.

### 6.2 Confirmed HTTP — organization

Source: `app/Config/Organization-routes.php` 16–22, `API/V1/Organization/OrganizationApiController.php`.

Auth: session **or** `X-Factor-Organization-Token` + `X-Factor-User-Id` when `Config\OrganizationService::token()` is non-empty (88–95). Query-string user id is ignored (comment line 13).

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/organization/companies` | list companies for actor |
| GET | `/api/v1/organization/companies/{id}` | one company |
| GET | `/api/v1/organization/companies/{id}/branches` | branches of company |
| GET | `/api/v1/organization/branches/{id}` | one branch |
| GET | `/api/v1/organization/companies/{id}/branches/{id}` | membership / belongs-to |

Success JSON: `{ success: true, data: ... }` (108–111). Failure: HTTP status from error code (104–106).

`OrganizationService::baseUrl()` (`app/Config/OrganizationService.php` 31–38) is empty unless `FACTOR_ORGANIZATION_API_BASE` is set. Empty URL is documented as fail-closed. **On this monolith, PHP still bypasses HTTP** via `ErpOrganizationService` → `FactorOrganizationReader`.

### 6.3 Contract gaps (explicit)

1. **No Factor service-token on authorize/grant/revoke.** A separate Inventory process cannot call Factor auth APIs with `X-Factor-Organization-Token` as written. Browser same-site session cookies would work only if Inventory is still the same host/session.
2. **No dedicated identity-verify HTTP method.** Verification is a side effect of `authorize`.
3. **No user directory / profile HTTP method** for listing company members or reading `first_name`/`email` (Inventory currently SQL-joins Factor `users`).
4. **No HTTP “list brands where module inventory is assigned”** other than: list companies → for each, GET modules.
5. **Grant options** include `delegated_module` but Inventory-specific delegated admin (`inventory_admin_local`) is **not** a documented Factor API field. HRMS uses `hrms_admin_local` only in PHP mutator options, **not** in the Factor HTTP controller (`grantModule` 98–101 does not pass `hrms_admin_local`).
6. **Brand/branch create/update from Inventory** (`InventoryAccessApiController` saveBrand/saveBranch routes, `Inventory_Routes.php` 136–137) must not write Factor masters. Confirmed `companyBranches` is read-only Factor org (`canManage` stays false at `InventoryAccessModel.php` 252). Treat write endpoints as **retire or no-op**.

### 6.4 Recommended Inventory HTTP client (recommendation)

- Browser: same-session `POST /api/v1/factor/authorize` with canonical `brand_id`, `branch_id`, `module_key=inventory`.
- Server-to-server: **blocked** until Factor auth APIs accept the organization token (gap). Do not work around with Factor SQL.
- Timeouts: fail-closed (`FACTOR_UNAVAILABLE` equivalent).
- Cache: short TTL keyed by `(factor_user_id, brand_id, branch_id, module)`; flush on branch switch and after grant/revoke.
- Logging: reason_code + factor_user_id; never passwords or tokens.
- Revalidation: every protected API, not only shell bootstrap.

---

## 7. Inventory Database Migration Requirements

**Assumption:** live `information_schema` was not queried (SQL forbidden). Findings use migrations and PHP table maps.

### 7.1 Current ID model (confirmed)

- `database/migrations/2026_10_25_inventory_factor_company_ids.sql`: numeric `1,2,3` → Factor **surrogate** `203,204,205` on a long list of `inventory_*` tables. That is **not** `BR26W3Z5V8AD`.
- `database/migrations/2026_10_26_inventory_branch_id_varchar.sql`: `branch_id` → `VARCHAR(60)`; leftover digit strings are **not** Factor branch ids (file header).
- Controller comment: “Inventory's stock tables still use a numeric Factor surrogate; Factor grants do not.” (`InventoryBaseController.php` 994–995).

### 7.2 Required final model (requirement)

```
brand_id  = Factor canonical brand ID   e.g. BR26W3Z5V8AD
branch_id = Factor canonical branch ID  e.g. BH26NDX76FG5
```

- VARCHAR (recommend 32–64), NOT NULL on tenant-scoped operational rows.
- No `factor_brand_id`, `canonical_id`, or parallel mapping tables.
- Keep local PKs for warehouses, items, vouchers, tasks.

### 7.3 Tables that must convert `brand_id` (from the 2026-10-25 script + `InventoryBaseModel` map)

All `inventory_*` operational tables in that UPDATE list, including (non-exhaustive but confirmed in the migration): `inventory_items`, `inventory_categories`, `inventory_warehouses`, `inventory_warehouse_locations`, `inventory_stock_balances`, `inventory_stock_ledger`, `inventory_stock_vouchers`, `inventory_opening_stock`, `inventory_inbound_*`, `inventory_outbound_*`, `inventory_putaway_*`, `inventory_settings`, `inventory_audit_logs`, `inventory_boms`, `inventory_requests` related tables if present, manufacturing integration tables, identifiers, batches, serials, reservations, reorder rules, etc.

**Recommendation:** do not ALTER hundreds of INT columns in place on demo data. **Rebuild `inventory_db`** with varchar tenants and reload demo stock for `BR26W3Z5V8AD` / `BH26NDX76FG5`.

### 7.4 Permission tables

| Table | Action |
|---|---|
| `erp_permissions` (ERP) | Stop reading; do not recreate in Inventory as ERP |
| `erp_user_module_access` | Already unused by Inventory; do not resurrect |
| New `inventory_permissions`, `inventory_roles`, `inventory_role_permissions`, `inventory_user_roles` (names illustrative) | CREATE in `inventory_db` |
| `inventory_warehouse_location_roles` | RETAIN / rebuild with string brand/branch |

### 7.5 Queries that will fail if types change without code change

Any `(int) $context['brand_id']` (`InventoryBaseController.php` 992, 1141, 1170, 1239, 1246) will coerce `BR26…` to `0`. `findInventoryContext` compares ints (1378). Session `getInventorySessionInt('inventory_active_brand_id')` (1172) cannot store `BR26…`.

### 7.6 Script later (when approved)

One consolidated Inventory SQL rebuild file — not executed in this audit. Do not touch Factor/ERP schemas.

---

## 8. Inventory Local Roles and Permissions Plan

### 8.1 Reconcile with actual keys (confirmed)

Hard-coded maps already define:

- `inv_admin` — full `inventory.*` including access_control and company.manage (`InventoryBaseController.php` 657–722)
- `inv_wh_manager` — warehouse/stock/QC/logistics/putaway subset (723+)
- `inv_operator` — store operations
- `inv_logistics`, `inv_planner`, `requester`, viewer
- Labels also mention `inv_qc` (907) **without** a matching permission set in `getInventoryRolePermissionMap` (starts at 654; no `inv_qc` key in the first keys listed)

Factor levels currently collapse to owner/admin/manager/operator/viewer/restricted (`resolveInventoryRoles` 1012–1019). **That cannot express receiving vs QC vs putaway vs pick vs pack vs dispatch.**

### 8.2 Recommended local model (recommendation)

**Store in `inventory_db`:**

- `inventory_roles` — keys such as `inventory_owner_local`, `inventory_admin_local`, `inventory_manager`, `warehouse_manager`, `inwards_manager`, `receiving_operator`, `qc_inspector`, `putaway_operator`, `outwards_manager`, `picking_operator`, `packing_operator`, `dispatch_manager`, `planner`, `requester`, `viewer`. Create only keys you will assign; merge overlapping maps rather than duplicating `inv_admin` and `inventory_admin`.
- `inventory_permissions` — copy the existing PHP permission strings (`inventory.stock.adjust`, `inventory.qc.inspect`, `inventory.putaway.confirm`, `inventory.logistics.dispatch`, …).
- `inventory_role_permissions`
- `inventory_user_roles` — `(brand_id, branch_id, factor_user_id, role_id, warehouse_id nullable, status)`
- Optional warehouse scope via existing `inventory_warehouse_location_roles`

**How employees receive roles:** Owner/admin (Factor `access_level` owner|admin **and** Factor `inventory` assigned) assigns local roles in Inventory UI. Assignment never calls Factor grant.

**Multiple responsibilities:** multiple `inventory_user_roles` rows per user/branch.

**Branch scope:** every assignment has Factor `branch_id`; empty branch is invalid (same as Factor `BRANCH_REQUIRED`).

**Owner managing permissions:** Factor owner/admin may assign local roles inside authorized branches only. Factor grant/revoke of module `inventory` stays on Factor HTTP (Owner/CC, or a future documented delegated API).

**Never:** creating a local role grants Factor module eligibility.

**Owner without local row:** allow module entry from Factor; auto-provision a local profile + default local owner role **idempotently** (HRMS pattern at `provisionAuthorizedErpActor`). Do not call Factor grant.

**Verified employee, Factor inventory assigned, no local role:** allow a restricted viewer/self-service shell **or** deny operational APIs with a clear reason `LOCAL_ASSIGNMENT_MISSING`. Recommendation: enter module, block receiving/QC/dispatch until assigned.

**Verified employee, no Factor inventory assignment:** deny `MODULE_NOT_ASSIGNED` even if local roles exist (stale rows). Revalidation required.

---

## 9. File-by-File Change List

Implementation later; this is the inventory of work.

### New (recommendation)

- `app/Services/Inventory/FactorAuthorizationClient.php` — HTTP only
- `app/Services/Inventory/OrganizationApiClient.php` — HTTP `/api/v1/organization/*`
- `app/Services/Inventory/InventoryAuthorizationService.php` — combine Factor decision + local roles
- `app/Services/Inventory/InventoryLocalAccessService.php` — CRUD local roles
- Inventory filter or `requireInventoryEntry()` on the shell
- SQL rebuild script (not in this audit)

### Controllers

- `InventoryBaseController.php` — HTTP auth, string brand, deny shell, drop ERP connection helpers
- `InventoryController.php` — call require-entry before render
- All `API/V1/Inventory/*ApiController.php` — shared require-entry; keep operational permission checks
- `InventoryAccessApiController.php` — grant/revoke via Factor HTTP; local role APIs

### Models

- `InventoryAccessModel.php` — remove Factor SQL and `erp_permissions`
- `InventoryBaseModel.php` — HTTP branch assert; varchar brand bind
- `InventorySettingsModel.php` — tenant ids; numbering decision
- All operational models that take `(int) brand_id` — string brand/branch bind
- Warehouse/putaway/masters/requests/dashboard — replace in-process Factor/org calls

### Config / routes

- `Inventory_Routes.php` — keep; add local-role endpoints if needed
- Do not copy Factor SQL config; do not add Factor DB group
- Merge-only if Factor/organization route includes missing on a split host

### Shared (do not fork Factor SQL into Inventory)

- Keep Factor services on the Factor application
- Inventory consumes HTTP

---

## 10. Step-by-Step Migration Roadmap

### Phase A — Factor authorization foundation

- **Files:** new HTTP clients; `InventoryBaseController` context builder; denial view.
- **DB:** none required.
- **Deps:** Factor HTTP authorize/modules/branches; **token gap** must be resolved if Inventory is a separate process.
- **Risk:** fail-open if errors are swallowed (`getInventoryAllowedContexts` catch 1359–1361 currently returns `[]`, which denies contexts — fail-closed for lists, but the shell still renders).
- **Verify:** Owner with `inventory` in JSON, no ERP tables, can obtain `allowed=true` via HTTP.
- **Accept:** unauthenticated 401; Factor deny 403 with `reason_code`; outage → secure denial.

### Phase B — Remove ERP entry dependency

- **Files:** AccessModel connection; unused `ERPBaseModel` import; `erp_permissions` reads; `erp_audit_logs` for access.
- **Keep:** `erp_requests`, manufacturing callbacks, any real stock sync.
- **Accept:** drop/disable `erp_user_module_access` does not change Inventory entry (already true in-process; must remain true via HTTP).

### Phase C — Local permissions

- **DB:** role/permission/user_role tables in `inventory_db`.
- **Files:** Access UI, `resolveInventoryPermissions`, warehouse location roles.
- **Accept:** QC user cannot dispatch; owner can assign roles; local role does not add Factor `inventory`.

### Phase D — Organization ID migration

- **DB:** rebuild demo `inventory_db` with varchar `brand_id`/`branch_id`.
- **Files:** every `(int) brand_id` in Inventory controllers/models/views/JS (`data-` attributes in `app/Views/Inventory/index.php` 2–90).
- **Risk:** integrations posting numeric brand to Inventory APIs.
- **Accept:** stock queries for `BR26W3Z5V8AD`+`BH26NDX76FG5` only; other company empty.

### Phase E — Workflow verification

Requests, Item Masters, Warehouse Setup, Stock Control, Inwards, Outwards, Logistics, Reports, manufacturing callbacks — each with Factor context and local permission.

### Phase F — Legacy cleanup

Remove surrogate helpers from Inventory paths, FactorSchema SQL, `canonical_brand_id` dual field, dead ERP role comments, unused connection fallbacks.

### Rollback

- Keep previous Inventory PHP tree and a snapshot of demo `inventory_db` taken **before** rebuild.
- Factor/ERP unchanged, so rollback is Inventory-only.
- Feature flag (recommendation): `INVENTORY_FACTOR_HTTP=0` temporarily re-enables in-process Factor **only on the monolith** during Phase A. Remove the flag in Phase F. Do not ship Factor SQL to a split Inventory host.

---

## 11. Security Risks and Potential Breaking Changes

| Risk | Evidence | Impact |
|---|---|---|
| Shell renders without Factor allow | `InventoryController.php` 13–26 | Users see UI chrome; APIs 403. Must deny shell |
| Catch-all empty contexts | `getInventoryAllowedContexts` 1359–1361 | Looks like “no companies” rather than outage |
| Direct Factor SQL in Inventory | AccessModel 478–541; BaseController 1457–1459 | Violates module boundary; breaks if default DB is not Factor |
| Numeric brand `0` after string migration | `(int) 'BR26…'` | Cross-tenant or empty dataset |
| Grant without delegated options | AccessModel 103 | Only Factor owner/CC can grant from Inventory UI |
| Overlay/default operator | Factor `resolveAccessLevel` default `operator` | Over-permission vs warehouse task roles |
| `erp_permissions` if table missing | getPermissions returns `[]` | Access UI empty; runtime still uses PHP map |
| Company-wide empty branch | Factor denies; Inventory `requireFactorBranch` | Keep deny |
| Same-host vs split-host | Factor API session-only | Split Inventory **cannot** authorize until token gap is closed |
| Dual Factor PHP copies | `App\Services\Factor` vs `App\Services\HRMS\Authorization` | Drift risk; Inventory should use neither |

---

## 12. Testing and Acceptance Plan

**None of the following were executed in this audit. Do not mark passed.**

1. Factor Owner with `inventory` in `access.module_access`, no `erp_users` / `erp_user_module_access`, opens Inventory shell and APIs.
2. Verified employee with Factor inventory + authorized branch enters that branch only.
3. Verified employee without `inventory` in JSON: `MODULE_NOT_ASSIGNED`, no shell.
4. Unverified Factor user (`disable_login` / inactive): cannot enter.
5. Suspended Factor membership: `MEMBERSHIP_*`.
6. Revoke `inventory` then next request denied; `finance`/other modules unchanged.
7. Unauthorized `branch_id` query: denied context, no stock.
8. Brand A session cannot read brand B `inventory_stock_balances`.
9. Owner with no local Inventory row: provisioned locally, still no ERP grant required.
10. Local roles: receiving cannot QC-release; picker cannot dispatch; etc.
11. Removing ERP user-module grants (already absent locally) does not block Owner.
12. Procurement/Finance/Sales `erp_requests` and manufacturing callbacks still post with the same Factor brand/branch strings.
13. All `/api/v1/inventory/*` mutating routes call the same tenant authorize.
14. Factor HTTP timeout/5xx → deny, not a cached allow and not ERP fallback.

Suggested fixtures (from prior HRMS tests, **not re-run here**): Factor user 177, brand `BR26W3Z5V8AD`, branch `BH26NDX76FG5`; user 6 denied module; user 354 membership required.

---

## 13. Recommended Implementation Order

1. Close Factor HTTP **service-auth gap** on the Factor application (authorize/grant must accept the same token as organization APIs) — **prerequisite for a separate Inventory process**. If Inventory remains same-host temporarily, session cookies can start Phase A only.
2. Phase A HTTP client + shell denial (fail-closed).
3. Phase B strip ERP permission/audit/auth connection probing.
4. Phase C local roles (so operator split exists before demo rebuild).
5. Phase D demo DB rebuild to string IDs + code switch (one cutover).
6. Phase E workflow + integration tests.
7. Phase F delete in-process Factor/org usage from Inventory.

Do **not** start this implementation from this report automatically.

---

## 14. Final Readiness Assessment

| Question | Assessment |
|---|---|
| Is HRMS a valid pattern for Inventory? | **Yes**, for session → Factor authorize → local roles. Not for copying Factor SQL. |
| Can Inventory copy HRMS `FactorAuthorizationService` PHP? | **No.** Inventory must use HTTP. |
| Is Inventory already Factor-gated for APIs? | **Partially yes** (in-process). |
| Is Inventory ready to drop in-process Factor SQL? | **No** — HTTP client missing; token gap; directory API gap. |
| Are ERP identity tables still the Inventory gate? | **No** (confirmed: no Inventory queries of `erp_users` / `erp_user_module_access`). |
| Can numeric brand IDs stay? | **No** — requirement is canonical strings; current surrogate `203` is the wrong identifier. |
| Demo rebuild vs migrate? | **Rebuild `inventory_db`.** |
| Ready to implement now? | **No until** Factor auth HTTP token (if split) and this plan are approved. |
| Tests in this document | **Not executed.** |

### Highest-priority findings

1. Inventory still talks to Factor via **in-process SQL**, including `FactorSchema` joins — invalid as the long-term Inventory design.
2. Tenancy is still **numeric Factor surrogate `brand_id`**, not `BR…` / `BH…`.
3. Operational WMS roles are **not** real; they are Factor `access_level` aliases.
4. The **HTML shell does not deny** Factor failures.
5. Factor **HTTP grant/authorize is session-only**; organization HTTP has a token. That is a **contract gap** for a standalone Inventory app.
6. ERP identity tables are **already irrelevant** to Inventory entry; remaining ERP auth leftovers are `erp_permissions`, audit, numbering, and connection fallbacks.

---

*End of report. No application code, database, Factor, or ERP data was modified.*

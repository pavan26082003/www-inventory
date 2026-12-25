# Inventory Factor-Only Authorization Migration Plan

Analysis only. No application code, schema, Factor data, or ERP data was changed for this report. No acceptance scenario below was executed.

**Baseline used:** the live working tree under `c:\Program Files\Ampps\www`.

**Limitation:** `C:\Users\ADMIN\Downloads\HRMS_Replace_v1.zip` was located and was not unpacked or diffed against the live tree. Findings below are from the running HRMS and Factor source. Treat any claim about the zip contents as unverified.

**Architecture boundary:** HRMS and `App\Services\Factor\*` read Factor tables with SQL because they run inside the Factor application. Inventory must not copy that SQL. It must call the HTTP APIs that already wrap those services.

---

## 1. Executive Summary

HRMS entry is already decided by `FactorAuthorizationService::authorizeModule()`. That method checks a verified Factor user, an active `access` membership, a Factor branch that belongs to the brand, the `access.module_access` JSON, a suspended-row overlay, a subscription, and the software catalogue. Owner is `brands.current_owner_user_id`. Local HRMS roles constrain features after entry. They do not create module eligibility.

That decision is **not** a clean cut from ERP. The same service still reads `user_module_access` as a denial overlay and as the source of `access_level`. `CanonicalBrandId` still maps canonical codes to numeric `brands.id`. `HRMSRolesModel::syncUserRoleToErp()` returns before it writes `erp_user_roles`, but the old write remains as unreachable code. Several methods are still named and shaped as ERP context.

Inventory has already stopped using `erp_users` and `erp_user_module_access` as the door. `InventoryBaseController::getInventoryAllowedContexts()` calls `App\Services\Factor\FactorAuthorizationService` in-process for module key `inventory`. That is the wrong boundary. Those classes open Factor tables directly. Inventory also still stores the company as a **numeric Factor surrogate** (`CanonicalBrandId::surrogate()`), while the branch is already a canonical string. Session key `inventory_active_brand_id` is an integer. Operational tables still use `brand_id bigint`. A migration dated 2026-10-25 rewrote demo companies `1, 2, 3` to surrogates `203, 204, 205`, which is the opposite of the target `BR…` / `BH…` tenancy.

Live Inventory permissions are one Factor `access_level` mapped to one role (`inventory_owner` through `inventory_restricted`). There is no local assignment for Receiving, QC, Putaway, Picking, Packing, or Dispatch. Permission keys for those jobs exist only inside hardcoded maps. The Access screen still reads `erp_permissions` and writes `erp_audit_logs` on the ERP connection.

**Highest-priority implementation work, when approved:**

1. Add an Inventory HTTP client for the existing Factor and organization APIs. Remove in-process `FactorAuthorizationService`, `FactorModuleAccessMutator`, `ErpFactorIdentityVerifier`, and `ErpOrganizationService` calls from Inventory.
2. Stop using the numeric surrogate as Inventory `brand_id`. Use the canonical brand string everywhere, including session and schema.
3. Add Inventory-owned role and permission tables. Keep Factor module eligibility as a separate gate that a local role cannot grant.
4. Prefer a clean Inventory database rebuild for demo data. Do not migrate ERP or Factor rows.
5. Keep ERP only for cross-module requests, events, delivery tracking, and integration audit.

Confirmed Factor HTTP surface (session actor, not invented):

| Method | Path | Controller |
|---|---|---|
| POST | `api/v1/factor/authorize` | `FactorAuthorizationApiController::authorize` |
| GET | `api/v1/factor/modules` | `::modules` |
| GET | `api/v1/factor/branches` | `::branches` |
| POST | `api/v1/factor/modules/grant` | `::grantModule` |
| POST | `api/v1/factor/modules/revoke` | `::revokeModule` |
| GET | `api/v1/organization/companies` | `OrganizationApiController::companies` |
| GET | `api/v1/organization/companies/{id}` | `::company` |
| GET | `api/v1/organization/companies/{id}/branches` | `::branches` |
| GET | `api/v1/organization/branches/{id}` | `::branch` |
| GET | `api/v1/organization/companies/{id}/branches/{branchId}` | `::branchMembership` |

Contract gaps: no Factor HTTP endpoint verifies identity before a brand and branch are known; no HTTP profile endpoint returns email and name; grant/revoke delegation is hard-coded to module `hrms` except for brand owner and Control Center super-admin.

---

## 2. Existing HRMS Factor Authorization Architecture

### 2.1 How an authenticated Factor user enters HRMS

Confirmed. `HRMSBaseController::getHrmsContext()` (`app/Controllers/HRMS/HRMSBaseController.php` around lines 218–305) reads the website session user (`login_user->id`), requires it to match the bridge external user id, then calls `HRMSBaseModel::buildHrmsErpContext()`.

`buildHrmsErpContext()` (`app/Models/HRMS/HRMSBaseModel.php` lines 288–475) does this:

1. Rejects `factorUserId <= 0` with `UNAUTHENTICATED`.
2. Verifies the account with `ErpFactorIdentityVerifier`.
3. Lists stored brand memberships, then `listAuthorizedBranches()`, then `authorizeModule(..., 'hrms')` for each branch.
4. Selects the hinted brand or the first eligible brand/branch.
5. Builds a synthetic grant with `authorizeAsGrant()`.
6. The controller then loads or provisions a local `hrms_users` row and local roles. Local admin roles are stripped unless Factor `access_level` is `owner` or `admin` (controller lines 306–316).

The method name and fields (`erp_can_access`, `erp_user_id`) are legacy names. The comments at lines 282–286 state that `erp_users` and `erp_user_module_access` are not required. `erp_user_id` is set to the Factor user id (line 343).

### 2.2 How Factor user verification works

Confirmed. `App\Services\HRMS\Authorization\ErpFactorIdentityVerifier::verify()` (`ErpFactorIdentityVerifier.php` lines 20–79) selects `users.id, status, deleted, disable_login, email, first_name, last_name` on the default Factor connection. Verified means `status = active`, `deleted = 0`, and `disable_login = 0`. Missing connection or SQL failure returns unverified (fail closed). This is direct Factor SQL and is appropriate only inside the Factor application.

`authorizeModule()` repeats that check and returns `FACTOR_ACCOUNT_INVALID` (lines 81–84).

### 2.3 How brand membership is validated

Confirmed. `loadMembership()` (service around line 563) reads `access` for the user and canonical brand. Missing row is `MEMBERSHIP_MISSING`. `access_status` other than `active` is `MEMBERSHIP_{STATUS}` (lines 86–94). Brand key comes from `CanonicalBrandId::grantBrandKey()`, which is `code()` (lines 73–76). `code()` accepts either numeric `brands.id` or the canonical `brands.brand_id` and always returns the canonical code. It loads the map with `Database::connect()->table('brands')` (lines 86–89).

`isBrandOwner()` compares `brands.current_owner_user_id` to the Factor user id for an active brand (lines 238–251).

### 2.4 How branch access is validated

Confirmed. `FactorBranchId::normalize()` (`FactorBranchId.php` lines 16–23) accepts only a string matching `^[A-Za-z][A-Za-z0-9_-]{3,59}$`. A numeric ERP branch id becomes empty. Empty branch is `BRANCH_REQUIRED` (authorization service lines 76–78).

`branchBelongsToBrand()` must succeed or the reason is `BRANCH_NOT_IN_BRAND` (lines 96–98). If `access.branch_id` is non-empty and differs from the requested branch, the reason is `BRANCH_SCOPE_DENIED` (lines 100–104). Empty membership `branch_id` means company-wide membership, and `listAuthorizedBranches()` then returns every active branch of the brand (lines 198–236).

### 2.5 How `access.module_access` determines eligibility

Confirmed. `decodeModules()` parses the JSON. If the normalized module key is absent, the reason is `MODULE_NOT_ASSIGNED` (lines 106–109). `listAssignedModules()` returns that JSON only (lines 178–195). It does not read `erp_user_module_access`.

Partial legacy: `userModuleOverlayStatus()` still reads `user_module_access`. Status `suspended`, `removed`, or `inactive` denies with `MODULE_REVOKED_OVERLAY` even when the JSON contains the module (lines 111–115, 334–351). The class comment (lines 13–16) says this table is not an independent authority and is an overlay until reconciled.

Subscription check `resolveSubscription()` and catalogue check `softwareModuleActive()` run after the JSON check (lines 117–124). Failure reason codes come from those methods (`subscription` block starts at line 362; catalogue at line 465).

### 2.6 How Owner and Admin levels are determined

Confirmed.

- Owner is only `isBrandOwner()` (brand row). If true, `access_level` is forced to `owner` (lines 126–127).
- Otherwise `resolveAccessLevel()` reads an active `user_module_access` row and accepts `owner`, `admin`, `manager`, `operator`, `viewer`, `restricted`. Default is `operator` (lines 310–328).
- Control Center super-admin is `control_center_master_user_ids()` when that function exists (lines 298–307). It does not by itself grant module entry. It can grant or revoke modules in the mutator.
- `actorMayManageHrmsAccess()` (lines 266–296) allows the brand owner, the Control Center allowlist, or a caller that passes `hrms_admin_local=true` and already has HRMS `owner` or `admin` on a concrete branch. Ordinary members cannot manage other employees. An empty branch never elevates a delegated admin.

### 2.7 How HRMS-local roles and permissions work

Confirmed, with leftover ERP code.

After Factor allows entry, `getHrmsUserRoles()` and `getHrmsUserPermissions()` load local rows (`HRMSBaseModel.php` lines 908 and 953, called from the controller at 298–305). A local `admin`, `brand_admin`, `owner`, or `super_admin` role is discarded unless Factor access level is `owner` or `admin`.

`HRMSRolesModel::syncUserRoleToErp()` (line 1115) returns immediately with “Local HRMS role saved.” The following `erp_user_roles` insert (lines 1161–1186) is unreachable. That is retired behavior left in the file, not a live ERP gate.

`factorHrmsEligible()` (around line 839) and `verifiedFactorBranch()` (around line 764) call `authorizeModule` / `listAuthorizedBranches` before local role writes. Local role assignment does not add `hrms` to `module_access`.

### 2.8 How granting and revoking module access works

Confirmed. `FactorModuleAccessMutator::mutate()` (`FactorModuleAccessMutator.php` lines 44–203):

- Verifies actor and target with `ErpFactorIdentityVerifier`.
- Allows the change for Control Center super-admin or brand owner.
- Delegated admins may change only `hrms`, and only with `hrms_admin_local`.
- Refuses to create a brand membership. Grant requires an existing `access` row (`MEMBERSHIP_REQUIRED`).
- Refuses inactive, suspended, or removed memberships.
- On grant, appends the module key to `access.module_access` and deletes the `user_module_access` overlay row.
- On revoke, removes the key from the JSON.

`FactorHrmsModuleEligibilityService::ensureHrmsModule()` (line 22) and `revokeHrmsModule()` (line 100) are the HRMS wrappers. They do not write `erp_users` or `erp_user_module_access` (class comment lines 13–14).

The same mutator class exists as `App\Services\Factor\FactorModuleAccessMutator`. Inventory’s Access screen calls that copy directly (see section 3).

### 2.9 How HRMS handles access denial

Confirmed. `authorizeModule()` returns `allowed: false` plus a `reason_code` and `message`. The catch path is `FACTOR_UNAVAILABLE` (lines 143–146). `buildHrmsErpContext()` copies the last deny code into `authorization_failure_reason_code` and sets `erp_can_access` false (lines 434–440, 457–464). Empty eligible set does not fall open.

### 2.10 Whether ERP authorization dependencies remain

| Item | Status |
|---|---|
| Module entry via `access.module_access` | Implemented |
| `erp_user_module_access` as the HRMS door | Removed from the entry path that was read |
| `user_module_access` overlay and access level | Still live. Partial retirement |
| `CanonicalBrandId::surrogate()` | Still live. HRMS may keep it internally. Inventory must not |
| `syncUserRoleToErp` body that writes `erp_user_roles` | Dead code after the early return at line 1117 |
| Context field names `erp_*` | Compatibility names, not a second authority |
| Direct Factor SQL inside HRMS | Expected, because HRMS runs in the Factor app |

`EmployeeAccessReverificationService::inspect()` starts at line 18 and calls `authorizeModule` (grep hit at line 144). Its class comment says it does not query `erp_users` or `erp_user_module_access`.

---

## 3. Current Inventory Authorization Architecture

Inventory entry is already Factor-shaped, but it is implemented by calling Factor PHP services that run SQL, and it still keys the tenant by numeric surrogate.

### 3.1 Entry and session

Confirmed in `app/Controllers/Inventory/InventoryBaseController.php`.

| Step | Method | Lines | What it does |
|---|---|---|---|
| Website session | `getMainWebsiteUserId` | 586–592 | `login_user->id` |
| Identity | `resolveInventoryErpUserId` | 600–619 | Same id, rejected if `?user_id` mismatches, then `App\Services\ERP\ErpFactorIdentityVerifier::verify()` |
| Storage identity | `resolveAuthenticatedFactorUserId` | 629–640 | Same verifier. Ignores browser-supplied ids |
| Allowed companies | `getInventoryAllowedContexts` | 1288–1364 | `ErpOrganizationService::listCompanies`, then Factor `listAssignedModules`, `listAuthorizedBranches`, `authorizeModule(..., 'inventory')` |
| Selected scope | `getInventoryActiveScope` | 1163–1236 | Query `brand_id` (int) and `branch_id` (string), else session `inventory_active_brand_id` / `inventory_active_branch_id` |
| Context | `getInventoryContext` | 1128–1160 | `can_access` only when the selected scope says so and status is `active` |
| Roles | `resolveInventoryRoles` | 988–1024 | One role from Factor `access_level` |

`getInventoryAllowedContexts()` stores:

- `brand_id` = `CanonicalBrandId::surrogate()` when that integer is positive, otherwise the canonical code (line 1344).
- `canonical_brand_id` = canonical code (line 1345).
- `branch_id` = Factor branch id string (line 1346).

`findInventoryContext()` (line 1367) compares `(int) brand_id`. A canonical-only id that is not numeric will not match a requested integer brand. Session persistence uses `setInventorySessionInt('inventory_active_brand_id', ...)`.

On exception, allowed contexts become an empty array (lines 1359–1361). That denies entry. It does not fall back to an ERP grant. That fail-closed behavior is correct. The call path is not.

Denial copy in the empty scope is “No assigned company” / `access_status = denied` (lines 1181–1193 and 1214–1227). There is no reason code on the Inventory context. The Factor decision’s `reason_code` is discarded except as a skip.

### 3.2 What Inventory no longer uses as the door

Search of `app/Controllers/Inventory`, `app/Models/Inventory`, and `API/V1/Inventory` found **no live queries** of `erp_users`, `erp_user_module_access`, `erp_user_brand_access`, or `erp_user_roles`. The remaining hits are comments stating those tables are not required (`InventoryBaseController.php` lines 28 and 598; `InventoryAccessModel.php` lines 11, 903, 997; `InventoryDashboardModel.php` line 1023; `InventoryRequestsModel.php` line 33).

`database/inventory_erp_identity_alignment_v1/02-apply.sql` still updates `erp_db.erp_user_module_access` for `module_key = 'inventory'`. That script is a historical ERP repair. The live controller does not read that table. Leaving the script in place is safe only if nobody runs it as part of Inventory startup. It must not be treated as the new gate.

### 3.3 Direct Factor SQL still called by Inventory

These are **REPLACE** (HTTP), not patterns to keep.

| File | Method | Lines | Call |
|---|---|---|---|
| `InventoryBaseController.php` | `resolveInventoryErpUserId` | 612 | `ErpFactorIdentityVerifier` |
| `InventoryBaseController.php` | `resolveAuthenticatedFactorUserId` | 634 | same |
| `InventoryBaseController.php` | `resolveInventoryRoles` | 1005–1006 | `FactorAuthorizationService::authorizeModule` |
| `InventoryBaseController.php` | `getInventoryAllowedContexts` | 1308–1334 | organization list, module list, branch list, authorize |
| `InventoryBaseController.php` | `isValidInventoryErpConnection` | 1501–1502 | `SELECT 1 FROM {factor schema}.users` |
| `InventoryAccessModel.php` | `saveUserAccess` | 91–111 | `ErpOrganizationService`, `authorizeAsGrant`, `FactorModuleAccessMutator` |
| `InventoryAccessModel.php` | `getAllowedContexts` | 700+ | same Factor services as the controller |
| `InventoryAccessModel.php` | `getUsers` / `getUserAccess` | 483, 536 | Factor `access` SQL (`fa.brand_id`) |
| `InventoryAccessModel.php` | `loadFactorProfile` | 971 | Factor `users` read |
| `InventoryBaseModel.php` | `assertFactorBranch` | 334 | `ErpOrganizationService::branchBelongsToCompany` |
| `InventoryWarehouseSetupModel.php` | (call site) | 340 | `FactorAuthorizationService` |
| `InventoryDashboardModel.php` | (call site) | 113 | `authorizeAsGrant` |
| `InventoryRequestsModel.php` | (call site) | 555 | `FactorAuthorizationService` |
| `InventoryMastersModel.php` | (call site) | 1346 | `FactorAuthorizationService` |

`InventoryBaseController` also imports `App\Models\ERP\ERPBaseModel` (line 6). That import was not found as the entry gate in the methods read for this audit. Classify the import as **INVESTIGATE** during Phase B: delete it if unused.

### 3.4 Local permissions today

`resolveInventoryRoles()` returns exactly one of `inventory_owner`, `inventory_admin`, `inventory_manager`, `inventory_operator`, `inventory_viewer`, `inventory_restricted` from Factor `access_level` (lines 1011–1021). Any exception returns no roles.

`getInventoryRoleCompatibilityMap()` (lines 877–897) maps `inventory_owner` and `inventory_admin` to `inv_admin`, `inventory_manager` to `inv_wh_manager`, and `inventory_operator` to `inv_operator`. `getInventoryRolePermissionMap()` (from line 654) is a hardcoded catalogue. It includes QC, putaway, logistics, and request permissions inside the broad roles. It does not assign Receiving Operator, QC Inspector, Putaway Operator, Picking Operator, Packing Operator, or Dispatch Manager as separate roles.

`InventoryAccessModel::getRoles()` (lines 398–415) fabricates one role per access level. It does not read an Inventory role table. `saveRolePermissions()` (lines 61–67) throws: permissions are “fixed by access level.” `getPermissions()` (lines 418–428) still reads `erp_permissions` where `module_key = 'inventory'`. That is display data on the ERP connection, not the runtime allow-list. Runtime allow-list is the PHP map.

`writeAudit()` (lines 873–881) inserts `erp_audit_logs` with a numeric `brand_id`.

### 3.5 Operational tenancy

`InventoryBaseModel::requireFactorBranch()` (lines 309–315) uses `FactorBranchId::normalize()`. Numeric branch ids fail closed. `scopeBranchId()` (line 372) rejects a filter branch that is not the context branch.

Company id is not on that standard. Models cast context `brand_id` to int before every stock query. Examples:

- `InventoryRequestsModel.php` lines 387 and 433
- `InventoryWarehouseSetupModel.php` line 310
- `InventoryWarehousePutawayModel.php` line 2737
- `InventoryRequestSupplyPlanningModel.php` line 2220
- `InventoryDashboardModel.php` lines 255, 335, 349, 380, 408, 460, 582, 737

A canonical id such as `BR26W3Z5V8AD` cast to int becomes `0`, so those queries would no longer match rows. This is why a clean rebuild is safer than an in-place type change on a live numeric tenant.

Schema evidence (files, not a live query):

- `database/migrations/2026_10_25_inventory_factor_company_ids.sql` rewrites `brand_id` `1/2/3` to `203/204/205` across inventory tables. Comment says branch columns stay numeric in that migration.
- `database/migrations/2026_10_26_inventory_branch_id_varchar.sql` changes many `branch_id` columns to `VARCHAR(60)` and explicitly says the leftover digit strings are not Factor branch ids.
- `Inventory/DB/patches/2026_08_06_inventory_core_workflow_execution_returns_v1.sql` lines 11 and 47 declare `brand_id bigint unsigned NOT NULL`.

No live `information_schema` query was run.

### 3.6 ERP connection that remains

`InventoryAccessModel::resolveErpConnection()` (lines 899–923) prefers group `erp_db` and validates it by the presence of `erp_requests`, `erp_permissions`, or `erp_audit_logs` (lines 946–948). `InventoryBaseController` has the same ERP connection helper around lines 1483–1515, and it first probes Factor `users`.

Cross-module request rows in ERP are a **KEEP** if they carry integration payloads. Using that same connection to decide who may open Inventory, to list permissions, or to read Factor `users` is not a KEEP.

---

## 4. HRMS vs Inventory Comparison

| Component | HRMS implementation | Current Inventory | Required Inventory change |
|---|---|---|---|
| Authentication | Website session `login_user->id` must equal the bridge user. `HRMSBaseController.php` 227–233 | Same session id. `getMainWebsiteUserId` 586–592. Query `user_id` must match or identity is 0 | Keep the session rule. Do not accept a user id from the client |
| Factor verification | In-process `ErpFactorIdentityVerifier` SQL on `users`. Lines 20–79 of the HRMS verifier | In-process `App\Services\ERP\ErpFactorIdentityVerifier` at controller lines 612 and 634 | Call HTTP. No verified identity endpoint exists yet (gap). Until it exists, `POST api/v1/factor/authorize` is the only verified decision, and it requires brand, branch, and module |
| Module access | `authorizeModule(..., 'hrms')` against `access.module_access`. Service lines 106–109 | `authorizeModule(..., 'inventory')` in-process. Controller lines 1005–1006 and 1334 | `POST api/v1/factor/authorize` with `module_key=inventory`. Fail closed on non-200 and on `allowed: false` |
| Brand membership | `access` row plus canonical brand key. Service lines 86–94 | `ErpOrganizationService::listCompanies` then canonical key. Controller lines 1310–1321 | `GET api/v1/organization/companies` and `GET api/v1/factor/modules?brand_id=` |
| Branch membership | `listAuthorizedBranches` and branch-on-membership rule. Service lines 96–104 and 204–236 | Same service, in-process. Controller lines 1327–1337. Scope match is integer brand plus string branch. Lines 1367–1378 | `GET api/v1/factor/branches?brand_id=`. Persist canonical brand string in the session, not the surrogate |
| Owner entry | `brands.current_owner_user_id` forces level `owner`. Service lines 126–127 and 238–251. Local HRMS user may be provisioned. Controller 286–289 | Owner is only an `access_level` mapped to `inventory_owner` → `inv_admin`. No local user row is required to enter | Keep owner entry without an ERP grant and without a pre-created Inventory user. Still require Factor `inventory` in `module_access` and an authorized branch. Owner does not skip local checks on sensitive operational actions once those roles exist |
| Employee entry | Factor allow, then local HRMS user and roles. Controller 281–305 | Factor allow, then one synthetic role. No employee assignment table | Factor allow is necessary. Local operational role is necessary for sensitive actions. No local role means view or a clear “no operational assignment” state, not a module grant |
| Local roles | HRMS role tables. Privileged local roles stripped unless Factor level is owner/admin. Controller 306–316 | Fabricated from access level. `InventoryAccessModel::getRoles` 398–415 | Inventory tables for roles, permissions, and user-role assignments scoped by canonical brand and branch |
| Role permissions | Local permission rows. ERP sync method returns early. `HRMSRolesModel.php` 1115–1120 | Hardcoded map at controller 654+. Optional display from `erp_permissions` at `InventoryAccessModel.php` 424–428 | Inventory permission catalogue. Stop reading `erp_permissions` for Inventory |
| Session context | `hrms_erp_brand_hint_id` is a canonical brand hint. Controller 204–205 and 245–253 | `inventory_active_brand_id` integer and `inventory_active_branch_id` string. Controller 1172–1173 and 1230–1232 | Store canonical `brand_id` and `branch_id` strings. Revalidate with Factor on each protected request or on a short TTL, and always on branch switch |
| ERP dependency | Not on the entry path that was read. Dead `erp_user_roles` code remains | Not on the entry path. Still used for permissions display, access audit, and connection probing. Surrogate brand id is the tenant key | Remove ERP from entry, permissions, and tenancy. Keep integration request/event tables |
| Authorization APIs | HRMS does not need them because it is in-process. The HTTP API exists for other modules | Inventory calls the in-process services instead of the HTTP API | Inventory client for the routes in section 6 only |

---

## 5. ERP Dependencies to Remove or Preserve

### REMOVE — obsolete as an authorization dependency

| Location | Why |
|---|---|
| `erp_user_module_access` inventory grants, including `database/inventory_erp_identity_alignment_v1/02-apply.sql` | Live entry does not read them. They must not be reintroduced. Do not run this script as a migration step |
| `InventoryAccessModel::getPermissions()` lines 421–428 (`erp_permissions`) | Catalogue moves to Inventory |
| `InventoryAccessModel::writeAudit()` lines 876–881 (`erp_audit_logs` for module grant UI) | Operational audit belongs in Inventory. Integration audit can stay in ERP when the event is an integration event |
| `InventoryBaseController::isValidInventoryErpConnection()` Factor `users` probe, lines 1501–1502 | Inventory must not touch Factor tables to decide whether a connection is valid |
| Numeric surrogate as `brand_id` (`CanonicalBrandId::surrogate` at controller line 1326 and 1344, and `InventoryAccessModel.php` line 856) | Target tenancy is the canonical string |
| Session integer `inventory_active_brand_id` | Same |

### REPLACE — use Factor HTTP

Every in-process call listed in section 3.3. Also `App\Services\ERP\OrganizationApiClient` (`OrganizationApiClient.php` lines 21–40) is a token client for organization GETs only. It is not wired as Inventory’s entry path. Inventory should grow its own client that uses the routes in section 6 and does not add a second direct SQL reader.

### LOCALIZE — Inventory operational permissions

The hardcoded map in `getInventoryRolePermissionMap()` and the fabricated roles in `getRoles()`. QC, putaway, picking, packing, and dispatch keys already exist inside broad roles. They need real assignments. See section 8.

### KEEP — legitimate ERP integration

- ERP request and response rows used to talk to Procurement, Finance, or Sales (`erp_requests` is the table the connection probe looks for at controller line 1513 and access model line 946).
- Event and delivery tracking tables that are not user-entry grants.
- Integration audit that records a message between modules.

This audit did not open every integration writer. Phase E must list each `erp_requests` insert and confirm it carries a business payload, not an access grant. Classify any remaining `erp_user_*` write found in that pass as REMOVE.

### INVESTIGATE

| Item | Why it is unclear |
|---|---|
| `use App\Models\ERP\ERPBaseModel` at `InventoryBaseController.php` line 6 | Import seen; entry methods that were read do not use it |
| `InventoryAccessModel::resolveErpConnection()` when the caller is a cross-module request screen | Same helper serves both access UI and possible request integration |
| `user_module_access` overlay inside Factor’s own `authorizeModule` | Factor behavior, not an Inventory table. Inventory will inherit it automatically if it calls the API. Do not reimplement the overlay in Inventory |
| Whether `02-apply.sql` has already been executed on this machine | Not queried. Irrelevant to the new gate either way |

---

## 6. Factor API Contracts and Gaps

Routes are registered in `app/Config/Factor-routes.php` lines 15–20 and `app/Config/Organization-routes.php` lines 16–21. Controllers: `API/V1/Factor/FactorAuthorizationApiController.php` and `API/V1/Organization/OrganizationApiController.php`.

### 6.1 Confirmed contracts

**POST `api/v1/factor/authorize`**

- Auth: session `login_user->id` only (`actorUserId`, lines 142–146). Body `user_id` is ignored.
- Body fields read: `brand_id`, `branch_id`, `module_key` (lines 42–47).
- Success HTTP 200 with the `authorizeModule` array: `allowed`, `factor_user_id`, `brand_id`, `branch_id`, `module_key`, `reason_code`, `access_level`, `is_owner`, `membership_status`, `modules`, `subscription_status`, `message`.
- Denial HTTP 403 with the same array and `allowed: false`.
- No session: HTTP 401, `reason_code` `UNAUTHENTICATED`.

**GET `api/v1/factor/modules?brand_id=`**

- Session actor. `user_id` query is accepted only when it equals the actor; any other value is HTTP 403 (lines 63–66).
- Response is `listAssignedModules`: `ok`, `modules` (string array), `access_status`, `branch_id`, `message`.

**GET `api/v1/factor/branches?brand_id=`**

- Response is `listAuthorizedBranches`: `ok`, `branches`, `message`.
- Each branch row is the SQL shape from `FactorAuthorizationService::listAuthorizedBranches` lines 216–220: `id`, `brand_id`, `branch_code`, `branch_name`, `status`, `is_head_office`. The branch id is `id`, not a separate `branch_id` field. This is the live service shape. Do not rename it in Inventory by guessing.

**POST `api/v1/factor/modules/grant` and `.../revoke`**

- Body fields read: `target_user_id`, `brand_id`, `module_key`, `branch_id`, `delegated_module`, and for grant `reinstate_membership` (controller lines 97–108 and 124–131).
- Response is the mutator array: `ok`, `message`, `modules`, `changed`, `reason_code`. HTTP 200 or 403.
- Actor rule, from `FactorModuleAccessMutator.php` lines 78–101: brand owner or Control Center super-admin may change any module, including `inventory`. A delegated admin may change **only** `hrms`. An Inventory manager who is not the brand owner cannot grant Inventory through this API today.

**Organization GETs** (`OrganizationApiController`)

- Session, or header pair `X-Factor-Organization-Token` plus `X-Factor-User-Id` when the token matches `OrganizationService::token()` (lines 88–95). Query-string user id is ignored.
- Success JSON: `{ success: true, data: ... }`.
- Company object from `FactorOrganizationReader::companyPayload` lines 336–346: `company_id`, `canonical_brand_id`, `surrogate_id`, `brand_code`, `name`, `status`, `city`, `state`, `country`.
- Branch object from `branchPayload` lines 382–392: `branch_id`, `company_id`, `branch_name`, `branch_code`, `status`, `is_head_office`, `city`, `state`, `location`.
- Error JSON: `{ success: false, error: { code, message } }` with 401 for `unauthenticated` or `unverified_user`, 403 for `company_forbidden` or `branch_forbidden` (lines 136–141).

`listCompanies` only returns brands with an **active** `access` row (reader lines 49–74). It does not filter by module. Inventory must still call `authorize` or `modules` before treating a company as an Inventory tenant.

### 6.2 Contract gaps

| Need | Status |
|---|---|
| Standalone “verify this Factor user” HTTP API | **Missing.** Verifier is PHP-only. `authorize` verifies as part of a full decision and needs brand, branch, and module |
| User profile HTTP API (email, name, photo) | **Missing.** `ErpFactorIdentityVerifier` returns email and name only to in-process callers. Organization payloads have company and branch fields, not a person profile |
| Grant Inventory as a delegated Inventory admin | **Missing.** Mutator allows delegated grant only for `hrms`. Owner and Control Center can grant `inventory`. If Inventory’s Access screen must let a non-owner admin assign the module, Factor must extend the mutator. Do not bypass it with SQL |
| Service credential on `api/v1/factor/*` | **Missing.** Those routes are session-only. Organization routes accept a shared token and then trust `X-Factor-User-Id`. That header is not proof of identity by itself. Inventory server-side calls should forward the user session to Factor routes. Do not invent a token scheme for `api/v1/factor/authorize` |
| Company module-subscription HTTP API separate from `authorize` | **Not a separate route.** Subscription failure is a `reason_code` inside `authorize`. That is enough for the gate |

### 6.3 Inventory client rules

- Send the signed-in session. Never send `user_id` from the browser as the actor.
- Timeout: short (recommendation: 3 seconds connect, 5 seconds total). This number is a recommendation, not an existing config value.
- Non-200, timeout, malformed JSON, or `allowed: false` → deny. Never open Inventory because ERP grants exist or because the API was unreachable.
- Map `reason_code` to a fixed message. Log the code, Factor user id, brand, and branch. Do not log tokens, passwords, or full `module_access` lists at info level.
- Cache the successful decision in the session with a short TTL (recommendation: one to five minutes) and drop it on branch switch, logout, and any grant/revoke performed in this session. A revoke in another session is visible on the next TTL expiry or the next `authorize` call. There is no push channel in the API.
- Branch switch calls `authorize` for the new pair before the session keys change.
- A request whose brand or branch does not match the authorized decision is denied even if the record id exists. `InventoryBaseModel::scopeBranchId()` already fails closed for branch. Brand must use string equality on the canonical id, not an integer cast.
- Organization token mode, if used, must only run on the server. The browser must not see `X-Factor-Organization-Token`.

---

## 7. Inventory Database Migration Requirements

No SQL was executed. Types below are from migration and patch files, not from a live `information_schema` read.

### 7.1 Brand and branch columns

**`brand_id`:** still a numeric tenant key in application code (`(int)` casts) and in patch DDL (`bigint unsigned` in `Inventory/DB/patches/2026_08_06_inventory_core_workflow_execution_returns_v1.sql`). The 2026-10-25 migration rewrote demo values to Factor **surrogate** integers. Target column is `VARCHAR` holding `brands.brand_id` (example `BR26W3Z5V8AD`). Do not add `factor_brand_id`, `canonical_brand_id`, or `canonical_id`. The column name stays `brand_id`.

**`branch_id`:** many tables were widened to `VARCHAR(60)` on 2026-10-26, but the migration comment says existing values were left as digit strings and are not Factor branch ids. Target values are `branches.id` strings (example `BH26NDX76FG5`). `FactorBranchId::normalize()` already rejects digit-only ids, so digit leftovers will not authorize. Do not add `factor_branch_id`.

Every inventory table updated by `database/migrations/2026_10_25_inventory_factor_company_ids.sql` has a `brand_id` that must become the canonical string if that table is kept. That file lists the operational set (items, warehouses, stock, inbound, outbound, reservations, audit, and others). Line-item tables that carry `brand_id` only for tenant scope change type and gain no new meaning. Local primary keys (`id` on items, warehouses, ledger rows) stay numeric.

### 7.2 Tables to retire, create, or leave

| Object | Action |
|---|---|
| `erp_user_module_access`, `erp_user_brand_access`, `erp_user_roles` as Inventory gates | Do not create. Do not read. Existing ERP rows can remain untouched |
| `erp_permissions` rows for Inventory | Stop reading. Do not delete ERP rows in this project |
| Inventory role, permission, and user-role tables | **Create** in `inventory_db` during the rebuild. They do not exist today. `getRoles()` fabricates rows |
| Factor `brands` / `branches` copies inside Inventory | Do not create |
| `erp_requests` and integration logs | Keep in ERP |

Suggested local tables (recommendation, not an existing schema):

- `inventory_roles` — `brand_id` varchar, `role_key`, name, status.
- `inventory_permissions` — `permission_key` unique.
- `inventory_role_permissions` — role to permission.
- `inventory_user_roles` — `brand_id`, `branch_id`, `factor_user_id`, `role_id`. Unique on brand, branch, user, role. `factor_user_id` is the numeric Factor user id, which is an identity, not a tenant key.
- `inventory_audit_logs` — local operational audit, string `brand_id`.

Warehouse, bin, and location access stays on existing warehouse tables once `brand_id` and `branch_id` are canonical. Do not invent a second company master.

### 7.3 What breaks if only the column type changes

Any query that binds `brand_id` as an integer will not match `BR…` values. Confirmed cast sites are listed in section 3.5. The same pattern appears across more than 200 `brand_id` references under `app/Models/Inventory` (search truncated at 40 cast-style hits). Foreign keys and unique keys that include `brand_id` (warehouse default-branch unique key in the 2026-10-26 migration, outbound unique keys in the July and August patches) must be recreated with the string column.

Indexes on `(brand_id, branch_id)` stay valid after the type change only if they are rebuilt with the new type. A bigint index cannot hold `BR26W3Z5V8AD`.

### 7.4 Rebuild versus migrate

**Recommendation: clean Inventory rebuild** for this environment.

Reasons that are confirmed:

- Current `brand_id` values are surrogate integers (`203`, `204`, `205` in the 2026-10-25 script), not canonical codes.
- Current `branch_id` strings may still be numeric digits, which `FactorBranchId` rejects.
- The product data has been treated as demo data in those migrations.
- Preserving both id systems would require the duplicate columns this design forbids.

Do not generate the destructive script in this audit. When implementation is approved, deliver **one** Inventory SQL script that creates the rebuilt schema. Do not put Factor or ERP DDL in that script. Take a backup of `inventory_db` first. ERP and Factor databases are not part of the rebuild.

Workflow impact of a rebuild: open requests, stock balances, reservations, inbound tasks, and outbound tasks in the demo database are discarded. Integration rows in ERP that point at old inventory ids will dangle. Phase E must either ignore those demo ERP rows or mark them cancelled. That is an integration consequence, not a reason to keep numeric tenancy.

---

## 8. Inventory Local Roles and Permissions Plan

### 8.1 What exists now

Runtime authority is one Factor access level. Compatibility map (controller lines 877–897) collapses owner and admin to full `inv_admin`, manager to `inv_wh_manager`, operator to `inv_operator`. Permission keys already present in the admin map include `inventory.qc.inspect`, `inventory.qc.reject`, `inventory.putaway.assign`, `inventory.putaway.confirm`, `inventory.logistics.dispatch`, `inventory.logistics.gatepass`, and request approve/issue. There are no separate stored roles for Receiving Operator, QC Inspector, Putaway Operator, Picking Operator, Packing Operator, or Dispatch Manager.

### 8.2 Where roles should be stored

In `inventory_db`, tables in section 7.2. Seed keys should match the existing map names so current checks can be retargeted without a second vocabulary:

| Role key | Maps from today’s behavior | Sensitive work |
|---|---|---|
| `inventory_owner` | Factor level owner, compatibility `inv_admin` | All Inventory actions, plus access management |
| `inventory_admin` | Factor level admin | All Inventory actions, plus access management, never module grant unless Factor says the actor is owner or Control Center |
| `inventory_manager` | Factor level manager → `inv_wh_manager` | Warehouse-wide operational actions already in that map |
| `inventory_operator` | Factor level operator | The current operator map only |
| `warehouse_manager` | Alias already in the compatibility map | Same permission set as inventory manager unless a later review splits them |
| `receiving_operator` | **Not assigned today.** Keys live under logistics inbound / stock in | Receiving only |
| `qc_inspector` | Keys `inventory.qc.*` exist on admin, not as a role | QC queue only |
| `putaway_operator` | Keys `inventory.putaway.*` | Putaway only |
| `outwards_manager` | Not a separate role. Dispatch keys sit on admin and logistics | Outbound release and dispatch oversight |
| `picking_operator` | No dedicated key found in the portion of the map that was read | Add only if a code check already expects it. Do not invent a permission that no controller reads |
| `packing_operator` | Same | Same |
| `dispatch_manager` | Closest existing keys: `inventory.logistics.dispatch`, `gatepass`, `pod` | Dispatch only |
| `inventory_viewer` | Factor level viewer | Read-only keys already on `inv_viewer` |
| `requester` | Compatibility map lines 895–896 | Request create, not warehouse execution |

Phase C must diff the full `getInventoryRolePermissionMap()` (it continues past line 733) and attach each existing key to one of these roles. Keys with no current caller stay out of the seed.

### 8.3 Assignment rules

1. Store roles in Inventory. Assign them to a Factor user id, a canonical brand, and a canonical branch. A person may hold several roles on one branch.
2. The brand owner (Factor `is_owner` from `authorize`) may assign local roles. A local `inventory_admin` may assign operational roles. Neither action writes `access.module_access`.
3. Module eligibility stays on Factor. Creating `inventory_user_roles` never adds `inventory` to the JSON. The Access screen’s current `saveUserAccess()` (lines 102–111) grants the module through the Factor mutator. Split that button into “Factor module assignment” (owner / Control Center, HTTP grant) and “local operational roles” (Inventory tables).
4. An authorized owner with no local Inventory row may enter. For owner and admin Factor levels, synthesize the matching local capability for that request only, the way HRMS strips fake local admins but still lets Factor owner through. Do not insert a row as a side effect of opening the module unless the owner explicitly saves a profile.
5. A verified employee with Factor `inventory` and no local role may open the module in a restricted state: dashboard and own requests if those keys are viewer-safe. Receiving, QC, putaway, picking, packing, and dispatch stay denied. A verified employee without `inventory` in `module_access` is denied before any local table is consulted.
6. Branch scope: a role on branch A does not authorize branch B. Company-wide Factor membership still requires a selected branch on every request.
7. Factor level `restricted` or `viewer` cannot be raised by a local admin role. Mirror HRMS controller lines 306–316.

---

## 9. File-by-File Change List

Classification applies to the authorization behavior in that file. Workflow math inside the same file stays untouched until Phase E retests it.

| File | Methods / lines | Class |
|---|---|---|
| `app/Controllers/Inventory/InventoryBaseController.php` | `resolveInventoryErpUserId` 600–619, `resolveAuthenticatedFactorUserId` 629–640, `resolveInventoryRoles` 988–1024, `getInventoryContext` 1128–1160, `getInventoryActiveScope` 1163–1236, `getInventoryAllowedContexts` 1288–1364, `findInventoryContext` 1367–1378, permission maps 654–897, ERP probe 1498–1515, `ERPBaseModel` import line 6 | REPLACE Factor calls with HTTP. LOCALIZE maps into DB. REMOVE surrogate brand and Factor SQL probe. INVESTIGATE the ERP import |
| `app/Models/Inventory/InventoryAccessModel.php` | `saveUserAccess` 70–120, `getRoles` 398–415, `getPermissions` 418–448, `getUsers` 470–483, `getUserAccess` 521–536, `canonicalBrandKey` 679–681, `normalizeBranchRow` 856, `writeAudit` 873–881, `resolveErpConnection` 899–948, `loadFactorProfile` 971, local profile 1001–1062 | REPLACE module grant with HTTP. LOCALIZE roles and audit. REMOVE `erp_permissions` and surrogate brand. KEEP ERP connection only if a method is a real integration write |
| `app/Models/Inventory/InventoryBaseModel.php` | `assertFactorBranch` 326–341, `requireFactorBranch` 309–315, `scopeBranchId` 372, audit insert 286–289 | REPLACE organization call with HTTP membership check. Change `brand_id` parameters from `int` to string (`hasPostedStockMovement` and `findPostedVoucherId` at 266–279) |
| `app/Models/Inventory/InventoryWarehouseSetupModel.php` | line 340 Factor service; line 310 `(int) brand_id` | REPLACE and string brand |
| `app/Models/Inventory/InventoryDashboardModel.php` | line 113 grant; line 1023 comment; `where('brand_id')` at 255, 335, 349, 380, 408, 460, 582, 737 | REPLACE grant check. String brand |
| `app/Models/Inventory/InventoryRequestsModel.php` | line 33 comment; line 555 Factor service; brand casts 387, 433 | REPLACE. String brand. KEEP any ERP request payload writer found in the same file during Phase E |
| `app/Models/Inventory/InventoryMastersModel.php` | line 1346 | REPLACE |
| `app/Models/Inventory/InventoryWarehousePutawayModel.php` | `(int) brand` at 2514 and 2737 and the `brand_id` update predicates through the file | String brand. No Factor SQL to copy |
| `app/Models/Inventory/InventoryRequestSupplyPlanningModel.php` | line 2220 and update predicates | String brand |
| `app/Models/Inventory/InventorySettingsModel.php` | Not an entry gate in the sections read. Re-read in Phase A for stored brand keys | INVESTIGATE |
| `app/Config/Inventory_Routes.php` and `app/Config/Routes.php` lines 163–164 | Route include | KEEP. No new Factor route belongs in the Inventory route file |
| `database/migrations/2026_10_25_inventory_factor_company_ids.sql` | Surrogate rewrite | Do not extend. Superseded by the rebuild script |
| `database/migrations/2026_10_26_inventory_branch_id_varchar.sql` | Width change, digit values kept | Superseded for values. Type idea (varchar) is the right end state |
| `database/inventory_erp_identity_alignment_v1/02-apply.sql` | Writes `erp_user_module_access` | REMOVE from the Inventory procedure. Do not execute |
| `app/Services/Factor/*`, `app/Services/HRMS/Authorization/*`, `API/V1/Factor/*`, `API/V1/Organization/*` | Factor-side | Do not modify in the Inventory project. Call them over HTTP. A Factor change is required only if delegated Inventory grant must work for non-owners (gap in section 6.2) |

New Inventory files, when implementation starts:

- `app/Services/Inventory/FactorAccessClient.php` — HTTP only.
- `app/Services/Inventory/InventoryAuthorizationService.php` — composes Factor decision plus local roles.
- One consolidated `inventory_db` SQL script. Not part of this audit.

---

## 10. Step-by-Step Migration Roadmap

### Phase A — Factor authorization foundation

**Files:** new client and authorization service; `InventoryBaseController` identity and context methods (section 9).

**New API usage:** the ten routes in section 6. No new Factor endpoint in this phase.

**Database:** none.

**Depends on:** session login already used by Inventory. Organization and Factor route files already loaded.

**Risk:** in-process and HTTP decisions could disagree if both stay live. Switch call sites in one change and delete the Inventory in-process calls in the same phase.

**Verify:** a signed-in user with Inventory in `module_access` gets `allowed: true` from `POST api/v1/factor/authorize`. A user without it gets 403 and `MODULE_NOT_ASSIGNED`. Stop Factor (or block the route) and confirm the module does not open.

**Accept when:** Inventory entry uses only HTTP, logs a reason code, and fails closed.

**Rollback:** restore the previous controller methods from version control. No schema change to undo.

### Phase B — Remove ERP entry dependency

**Files:** `InventoryAccessModel` ERP permission and audit reads; connection probe in the base controller; unused `ERPBaseModel` import if confirmed unused.

**Database:** none on ERP. Stop reading `erp_permissions` for the access screen.

**Depends on:** Phase A.

**Risk:** a screen that used `erp_permissions` as its only catalogue will show an empty catalogue until Phase C seeds Inventory permissions.

**Verify:** disable or ignore `erp_user_module_access` for the test user and open Inventory. Entry still follows the Factor decision.

**Accept when:** no Inventory request reads `erp_users`, `erp_user_module_access`, `erp_user_brand_access`, `erp_user_roles`, or `erp_role_permissions`.

**Rollback:** restore the PHP files. ERP data was not changed.

### Phase C — Local permissions

**Files:** new Inventory tables via the later SQL script; `resolveInventoryRoles` and `resolveInventoryPermissions`; `InventoryAccessModel::saveUserAccess` split into module grant versus local roles.

**Database:** role tables in section 7.2. Can be created before the brand-id rebuild only if `brand_id` is already varchar. Otherwise create them in Phase D’s script.

**Depends on:** Phase A for Factor level. Owner and admin synthesis must not wait on a local row.

**Risk:** seeding every current operator as a full warehouse role would widen access. Seed viewer-equivalent until an owner assigns operational roles. Owner and admin Factor levels keep their current broad map so the owner is not locked out.

**Verify:** owner opens Inventory with no local row. Employee with module access and no local role cannot confirm putaway. Employee with `putaway_operator` on branch A cannot confirm putaway on branch B.

**Accept when:** local rows do not change `access.module_access`, and Factor viewer cannot gain QC by a local admin role.

**Rollback:** drop the new Inventory tables if they contain only seed data. Restore role methods.

### Phase D — Organization id migration

**Files:** every Inventory model that casts `brand_id` to int (section 3.5 and the wider `brand_id` search). Session helpers `getInventorySessionInt('inventory_active_brand_id')`. API payloads that emit numeric `brand_id`.

**Database:** one rebuild script. Backup `inventory_db` first. Do not alter `factor_db2` or `erp_db`.

**Depends on:** Phases A–C so new rows are written with canonical ids only.

**Risk:** ERP integration rows that store the old numeric brand or old inventory document ids will not match. Demo documents are discarded.

**Verify:** a request with `brand_id=BR…` and `branch_id=BH…` reads only that tenant. Integer `203` does not match. Cross-brand stock query returns nothing.

**Accept when:** no Inventory tenancy column is an integer brand or a digit-only branch, and no `factor_brand_id` column exists.

**Rollback:** restore the `inventory_db` backup. Redeploy the previous PHP. Factor and ERP stay as they were.

### Phase E — Integration and workflow verification

**Surfaces:** Requests, Item Masters, Warehouse Setup, Stock Control, Inwards, Outwards, Logistics, Reports, and each `api/v1/inventory/*` route.

**Work:** confirm each route calls the Phase A service and the string brand scope. Classify each ERP write as KEEP or REMOVE.

**Depends on:** Phase D in the rebuilt database.

**Risk:** a route that still casts brand to int will silently query brand `0`.

**Verify:** the fourteen scenarios in section 12, plus one happy path per workflow. Do not mark them passed in code comments until they have been run.

**Accept when:** those workflows authorize with the Factor context and still post stock only under their existing business rules.

**Rollback:** same as Phase D if data was rebuilt; otherwise revert the route guards.

### Phase F — Legacy cleanup

Remove dead compatibility: surrogate fallbacks, `canonical_brand_id` as a second field once `brand_id` is canonical, comments that tell the next reader to query Factor tables, and the unused ERP alignment script from the Inventory runbook.

**Accept when:** repository search for `erp_user_module_access`, `CanonicalBrandId::surrogate`, and `FactorAuthorizationService` under `app/Controllers/Inventory`, `app/Models/Inventory`, and `app/Services/Inventory` returns nothing.

**Rollback:** revert the cleanup commit. Do not restore surrogate columns.

### Rollback summary

Phases A–C are PHP-only and revert by redeploying the previous application files. Phase D is the only data-destructive step. Recovery is a full `inventory_db` restore from the backup taken immediately before the rebuild script. Factor and ERP are not restored because they are not modified. There is no half-migrated brand column: the rebuild replaces the database in one script so integer and string tenants are not mixed.

---

## 11. Security Risks and Potential Breaking Changes

| Risk | Why it matters | Mitigation |
|---|---|---|
| Inventory keeps calling Factor SQL | A separate module with database credentials can read or write `access` outside the API rules | Phase A removes those calls |
| Organization token trusts `X-Factor-User-Id` | Anyone who can read the token can query organization data as any user id | Do not expose the token to the browser. Prefer the user session for Factor authorize |
| Surrogate `brand_id` collision | Integer `203` is not `BR…`. Casting `BR…` to int yields `0` and can mix tenants or show empty stock | String compare on every query. Rebuild |
| Fail-open on API errors | An empty catch that leaves the last session scope in place would keep a revoked user inside | Treat transport failure as deny and clear `can_access` |
| Local role grants the module | Recreates the ERP-grant problem inside Inventory | Module JSON is the only eligibility. Local roles only narrow |
| Delegated grant cannot target `inventory` | Access UI will fail for non-owner admins. That is current mutator behavior (lines 82–97), not a regression | Either only owners assign the module, or Factor changes the mutator in a separate approved change |
| Session brand stored as int | User can be “in” a company that no longer matches the canonical decision | Replace session fields in Phase A before the rebuild |
| Overlay `user_module_access` | A suspended overlay denies even when JSON contains the module | Inventory inherits this by calling `authorize`. Document it. Do not duplicate the table |
| Rebuilding demo stock | Open operational documents disappear | Backup and announce. Do not run against a non-demo database without a separate decision |
| ERP request ids | Dangling links after rebuild | Phase E reconciliation. Do not rewrite ERP inside the Inventory script |

Breaking changes that are intended:

- Users whose only Inventory entitlement is an `erp_user_module_access` row lose entry. Factor `module_access` is required.
- Users with a digit-only `branch_id` in Inventory data lose branch scope until data is rebuilt with `BH…` ids.
- The access screen can no longer edit `erp_permissions`.
- Permission checks become narrower for operators once local roles replace the single operator bundle. Owner and admin stay broad so the owner is not blocked.

---

## 12. Testing and Acceptance Plan

None of these tests were executed for this report. Do not record them as passed until they are run against the implementation.

| # | Scenario | How to observe it | Expected evidence |
|---|---|---|---|
| 1 | Factor owner with `inventory` in `module_access`, no ERP grant | Remove or ignore ERP inventory grants. Sign in as the brand owner. Open Inventory | HTTP authorize `allowed: true`, `is_owner: true`. Module shell loads |
| 2 | Verified employee with Inventory assignment | Employee membership active, module present, branch authorized | Entry limited to that brand and branch |
| 3 | Verified employee without Inventory assignment | Module absent from JSON | HTTP 403 `MODULE_NOT_ASSIGNED`. Inventory shows a denial, not an empty warehouse |
| 4 | Unverified Factor user | `users.status` not active, or `disable_login` set | `FACTOR_ACCOUNT_INVALID` or HTTP 401. No Inventory data |
| 5 | Suspended membership | `access.access_status` suspended | `MEMBERSHIP_SUSPENDED` (or the status suffix the service already returns). No entry |
| 6 | Revoked module | Owner revokes via `POST api/v1/factor/modules/revoke`, then the employee refreshes after cache TTL | Next authorize is `MODULE_NOT_ASSIGNED`. Session scope cleared |
| 7 | Unauthorized branch | Request `branch_id` of another branch in the same brand | Denied by authorize `BRANCH_SCOPE_DENIED` or by `scopeBranchId` fail-closed. Session branch unchanged |
| 8 | Cross-company stock | Brand A session requests a Brand B item id | No row. Query brand predicate is the canonical string |
| 9 | Owner without ERP provisioning | New owner, no `erp_users` row, no ERP module row | Same as scenario 1 |
| 10 | Local operational permissions | Assign only `qc_inspector` or only `putaway_operator` | That action succeeds. Receiving, picking, packing, or dispatch actions outside the role fail. Owner still succeeds |
| 11 | ERP grant removal | Active ERP `erp_user_module_access` row deleted or suspended while Factor JSON still contains `inventory` | Inventory still opens |
| 12 | Procurement, Finance, Sales | Submit one existing integration action that writes `erp_requests` or the module’s current integration table | Request row created. No Factor table write from Inventory. Stock rules unchanged |
| 13 | Workflow APIs | Call the existing inventory APIs for requests, inbound, outbound, and stock with the session | Same brand and branch checks as the UI. Mismatched tenant denied |
| 14 | Factor API outage | Block `api/v1/factor/authorize` | Denial message that authorization is unavailable. No data from the previous user’s scope. No ERP fallback |

Also record the reason code shown to the user for scenarios 3, 4, 5, 7, and 14. The code list to expect from the live service is: `UNAUTHENTICATED`, `INVALID_SCOPE`, `BRANCH_REQUIRED`, `FACTOR_ACCOUNT_INVALID`, `MEMBERSHIP_MISSING`, `MEMBERSHIP_{STATUS}`, `BRANCH_NOT_IN_BRAND`, `BRANCH_SCOPE_DENIED`, `MODULE_NOT_ASSIGNED`, `MODULE_REVOKED_OVERLAY`, subscription codes from `resolveSubscription`, `MODULE_CATALOGUE_INACTIVE`, `FACTOR_UNAVAILABLE`, `ACCESS_GRANTED`.

---

## 13. Recommended Implementation Order

1. Phase A HTTP client and fail-closed entry, still on the current numeric brand, so authorization can be proven before the rebuild.
2. Phase B deletion of ERP permission reads and Factor SQL probes.
3. Phase C local roles, with owner and admin still synthesized from Factor so nobody is locked out.
4. Backup `inventory_db`.
5. Phase D single rebuild script and string `brand_id` in code, deployed together.
6. Phase E workflow and integration tests (section 12).
7. Phase F search-and-remove of leftover surrogate and ERP-grant code.
8. Only if product requires it: a separate Factor change so a non-owner Inventory admin may call grant/revoke for `inventory`. That change is outside Inventory and is not required for owner-operated module assignment.

Do not start this order automatically. Implementation waits for an explicit approval.

---

## 14. Final Readiness Assessment

**Ready to plan from:** the live HRMS gate (`authorizeModule` and the mutator), the live Factor HTTP routes, and the live Inventory entry methods. The target shape is unambiguous: Factor HTTP for identity, brand, branch, and module; Inventory tables for operational roles; ERP for integration only; canonical strings for `brand_id` and `branch_id`.

**Not ready to code from without these decisions:**

- Confirm the database to rebuild is demo data. The 2026-10-25 and 2026-10-26 scripts describe demo id repair, but this audit did not count production rows.
- Confirm whether non-owner Inventory admins must grant the module. Today they cannot. Owners can.
- Add a profile HTTP contract before removing `loadFactorProfile`, or keep photo and name blank until that contract exists.
- Diff `HRMS_Replace_v1.zip` against the live tree if the zip, rather than the live tree, must be the HRMS baseline. That diff was not done.

**Confirmed versus assumed**

- Confirmed: file paths, methods, and line numbers cited from the live tree; route paths; request and response fields cited from the controllers and `companyPayload` / `branchPayload` / `authorizeModule`.
- Confirmed absent: Inventory reads of `erp_user_module_access` in the Inventory controller and model trees that were searched.
- Assumption: demo rows may be discarded. The task statement allows that. Row counts were not measured.
- Assumption: `HRMS_Replace_v1.zip` matches the direction of the live HRMS code. Not verified by unpacking.
- Recommendation, not a measured result: 3 second and 5 second HTTP timeouts, and a one-to-five minute session cache.
- Unverified contract: any endpoint, field, or header not listed in section 6.1.

---

*End of report. No source file other than this document was written. No SQL was executed.*

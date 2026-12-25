# HRMS-owned portal model extraction

Date: 2026-09-10  
Scope: remove HRMS runtime imports of ERP models while preserving the existing workflow. Implemented locally; no production deployment performed.

## Outcome

HRMS no longer loads or extends a model from `app/Models/ERP`. Its required portal/common-master workflow now lives in `app/Models/HRMS/HRMSPortalModel.php`.

This is **model-code ownership**, not removal of the ERP database or portal identity integration. The new model still uses `Config/ERP_Database.php` and the existing ERP tables. Moving those tables, changing the login authority, replacing permissions or changing IDs would be a separate migration and was not performed.

## Dependency audit

The active HRMS models, services, controllers, API controllers and views had two direct ERP model consumers:

- HRMSBaseModel: portal user lookup, active brand memberships, module access, roles and effective permissions.
- HRMSEmployeeModel: user/profile enrichment, branch/department/designation display maps and existing department/designation mirror writes/status changes.

Both used ERPBaseModel. No direct HRMS runtime dependency on ERPProfileModel, ERPModuleIntegrationModel, ErpTagRegistryModel, ModuleDocumentRefModel or ERPProcurementIntakePolicy was found in those trees.

## Implementation

- Extracted 31 required methods and their table mappings into HRMSPortalModel. Each extracted method has an identical SHA-256 body hash to the pre-change implementation.
- Excluded unrelated Inventory context, financial-period queries, unused role-list and branch-save methods, and unused financial/audit table mappings.
- Removed ERPBaseModel imports from the two HRMS consumers.
- Added a protected HRMS-owned model factory in HRMSBaseModel. The existing context builder and Employee model use it; Employee's cached adapter behavior is preserved.
- Kept public method names, successful context fields, ERP/HRMS mapping fields, SQL, parameters, active-status checks, permission override rules and brand/branch/module predicates unchanged.
- Kept existing common-master mirroring. No new headcount, position, seat or organization authority was introduced.
- Left app/Models/ERP/ERPBaseModel.php unchanged because ERPProfileModel and Project Management, among other consumers, still use it. Do not delete that shared file from a server hosting those modules.

No controllers, routes, views, JavaScript, schema or authentication contracts changed.

## Exact server upload list

Add these three files to the earlier HRMS/Tracking update ZIP, preserving paths:

```text
app/Models/HRMS/HRMSPortalModel.php       NEW
app/Models/HRMS/HRMSBaseModel.php         REPLACE
app/Models/HRMS/HRMSEmployeeModel.php     REPLACE
```

Upload all three together. The new file must exist before the updated consumers execute. Use the current local versions, not the previous Employee model copy from an older archive.

This is an incremental patch, not a full HRMS reinstall. Do not delete the current site, ERP models, uploaded evidence or production configuration. No config/SQL/asset upload is required for this extraction.

Existing `app/Config/ERP_Database.php` and ERP data remain required. The model must read the same portal identity/access records as before. Omit the old ERP model from an HRMS-only update, but do not remove it from other modules' deployment requirements.

Back up the two replaced files; restore them together to roll back. The new model can then be removed if no consumers reference it. Reload OPcache through the host if deployed PHP files remain cached.

## Tests and limitations

| Check | Result |
| --- | --- |
| New offline model/workflow suite | PASS: 58 checks |
| Extracted method implementation parity | PASS: 31/31 frozen pre-move hashes |
| Context and permissions | PASS: permitted/mapped brand selection, unauthorized hint containment, inactive/missing user and membership denial, permission normalization, newest/specific override behavior |
| Employee enrichment | PASS: mapped display label, local ID, ERP reference ID, source field and adapter cache preserved |
| Department/designation workflow | PASS with in-memory query doubles: creation, scoped update, deactivation, invalid brand rejection |
| Active HRMS runtime scan | PASS: no ERP model references remain |
| Earlier service/Attendance dependency suite | PASS: 41 checks |
| Tracking configuration/message suite | PASS: 33 checks |
| Tracking isolated authentication suite | PASS: 19 checks |
| PHP lint | PASS: all four changed/new PHP files |
| Existing PHP 7.4 static scan | PASS: 276 active HRMS files, zero reported issues |
| Scoped before/after hash check | 207 baseline files; only the two intended existing HRMS models changed, plus the new model; original ERP model/config unchanged |

All functional tests used doubles and blocked ERP-model/database-config class loading. No real database writes, fixtures, network calls or uploads occurred. The tests verify behavior/code parity and query construction, not live MySQL execution.

Installed runtime: PHP 8.2.31. Exact PHP 7.4.33 execution: NOT RUN. The copied query methods retain their previous mysqli/mysqlnd requirements; this extraction does not fix unrelated database-driver/server configuration problems.

Authenticated browser and live server workflow acceptance: NOT RUN. After deployment, verify login/brand switching, Employee Directory/profile labels and an authorized department/designation edit in a safe test context. This change is not proof that the separate production Employee Directory 500 is resolved.

**Database changes: none.** No SQL migration, record normalization, identity relinking or schema cleanup was needed.

## Exact changed/created files and hashes

### app/Models/HRMS/HRMSBaseModel.php

Type: modified. HRMS runtime.

Before SHA-256: 374AE10995FA392BEA0D646600F3862983FDF046695891F68942C6A8F6F1DB35  
After SHA-256: 8045202D529F20FEA0BE8E44508C6DEEDEBABBB4C43455394E9E3C197934420C

### app/Models/HRMS/HRMSEmployeeModel.php

Type: modified. HRMS runtime.

Before SHA-256: 814242E23085C3BFC75E9AD215DC3CFD93E015F2168E79E09E52440E7F86553A  
After SHA-256: 9780C933E5B1C9BF9AE0E705BA1BB4D59DF43B145EC4F44A95504E3331A8F3EE

### app/Models/HRMS/HRMSPortalModel.php

Type: new. HRMS runtime.

Before SHA-256: not present  
After SHA-256: C0C06BAF823F61A1569CF290AEC1A946998B17DB94E33A1A658BADC933EF8581

### tests/hrms/hrms_portal_model_test.php

Type: new. Offline test artifact; do not upload to production.

Before SHA-256: not present  
After SHA-256: D2573AFFB4E08784773F4A5C6ED6A2E02B9A33E06014DD179BDD03594F5C9EFB

Additional new artifact: `docs/hrms/HRMS_MODEL_OWNERSHIP_20260910.md` (this report). Its own hash is omitted to avoid self-reference. Earlier reports remain historical records of their respective patches.

## Reproduction

```powershell
php tests/hrms/hrms_portal_model_test.php
php tests/hrms/hrms_owned_dependencies_test.php
php tests/hrms/tracking_session_configuration_test.php
php -n tests/hrms/tracking_auth_store_offline_test.php
php tests/hrms/check_hrms_php74_compat.php
```

Captured new-suite output:

```text
PASS __construct matches pre-move implementation
PASS tableName matches pre-move implementation
PASS fetchAll matches pre-move implementation
PASS fetchOne matches pre-move implementation
PASS executeStatement matches pre-move implementation
PASS updateRows matches pre-move implementation
PASS insertRow matches pre-move implementation
PASS prepareAndExecute matches pre-move implementation
PASS getParamTypes matches pre-move implementation
PASS now matches pre-move implementation
PASS getUserById matches pre-move implementation
PASS getUserByEmail matches pre-move implementation
PASS getUserBrandAccess matches pre-move implementation
PASS getModuleAccess matches pre-move implementation
PASS getUserRoles matches pre-move implementation
PASS getUserPermissions matches pre-move implementation
PASS getBranchesByCode matches pre-move implementation
PASS getDepartmentsByCode matches pre-move implementation
PASS getDesignationsByCode matches pre-move implementation
PASS getUsersByIds matches pre-move implementation
PASS getBranchByCode matches pre-move implementation
PASS getDepartmentByCode matches pre-move implementation
PASS getDesignationByCode matches pre-move implementation
PASS saveDepartmentCommon matches pre-move implementation
PASS saveDesignationCommon matches pre-move implementation
PASS setDepartmentCommonStatusByCode matches pre-move implementation
PASS setDesignationCommonStatusByCode matches pre-move implementation
PASS makeCommonCode matches pre-move implementation
PASS cleanText matches pre-move implementation
PASS cleanNullable matches pre-move implementation
PASS normalizeErpStatus matches pre-move implementation
PASS Unrelated Inventory/Finance workflows not copied
PASS Context identity/accessible brand selection: hint 0
PASS Permission normalization and context fields preserved: hint 0
PASS Context identity/accessible brand selection: hint 2
PASS Permission normalization and context fields preserved: hint 2
PASS Context identity/accessible brand selection: hint 12
PASS Permission normalization and context fields preserved: hint 12
PASS Context identity/accessible brand selection: hint 999
PASS Permission normalization and context fields preserved: hint 999
PASS Missing/inactive portal user remains denied
PASS No active brand membership remains denied
PASS Missing identity cannot issue permission lookups
PASS Newest/specific deny wins; allowed override preserved
PASS Permission lookup retains user/brand/branch/module and primary-role scope
PASS Override query retains brand and branch scope
PASS Directory enrichment retains local ID, mapped ID and source contract
PASS Employee model caches the HRMS-owned adapter
PASS Department create keeps existing mirror table, brand and audit actor
PASS Department update retains brand-scoped existing ID
PASS Department deactivation remains brand-scoped
PASS Department invalid brand remains rejected
PASS Designation create keeps existing mirror table, brand and audit actor
PASS Designation update retains brand-scoped existing ID
PASS Designation deactivation remains brand-scoped
PASS Designation invalid brand remains rejected
PASS Active HRMS runtime has no ERP model references
PASS No ERP model or database config class was loaded during offline workflows
RESULT checks=58 failures=0 real_db_writes=0 network_requests=0
PHP_FILES_SCANNED=276
PHP74_COMPAT_ISSUES=0
```

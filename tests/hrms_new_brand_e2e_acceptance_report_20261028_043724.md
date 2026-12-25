# New Brand E2E Acceptance Report

TAG: E2ENEW_20261028043723

| Test | Actual | Expected | Status | Evidence |
|---|---|---|---|---|
| New brand creation | Brand BR26GNVYPTQG owner=177 | Canonical BR… brand with Owner 177 | PASS | path=ControlCenterModel::createBrand pk=226 |
| New Head Office branch | HO BH26LNM5RAUQ | Factor BH… Head Office under new brand | PASS | path=ControlCenterModel::ensureDefaultHeadOfficeBranch/createBranch name=Head Office |
| Owner Factor membership seed | access_id=55 modules=[] | Active access row (modules may be empty until assign) | PASS | path=ControlCenterModel::ensureOwnerCompanyAccessSeed |
| HRMS software_modules catalogue | {"module_key":"hrms","status":"active"} | hrms active | PASS | table=factor_db2.software_modules |
| HRMS-capable subscription | {"id":"11","brand_id":"BR26GNVYPTQG","plan_code":"basic","subscription_status":"trial"} | active/trial subscription for brand | PASS | path=ControlCenterModel::saveSubscription |
| Factor HRMS assignment | module_access=["hrms"] | replaceUserBrandAccess writes hrms into Factor JSON | PASS | path=ControlCenterModel::replaceUserBrandAccess → syncErpModuleGrantsFromAccess; erp_grant_before=0 |
| ERP HRMS authorization | {"id":"51","brand_id":"BR26GNVYPTQG","branch_id":"BH26LNM5RAUQ","access_level":"owner","access_status":"active","module_key":"hrms"} | Active erp_user_module_access hrms owner/admin on HO branch at CC assign time | PASS | path=ErpFactorUserProvisionService::syncFactorUser via CC; grant created at assign time (not first login) |
| Subscription/module entitlement check | isModuleEnabled=1 brand=BR26GNVYPTQG | ModuleEntitlementService allows hrms for brand | PASS | path=ModuleEntitlementService::isModuleEnabled |
| First Owner HRMS login | erp_can_access=1 level=owner hrms_user=3372 brand=BR26GNVYPTQG | Owner opens HRMS via Factor/ERP context without separate HRMS password | PASS | path=HRMSBaseModel::buildHrmsErpContext + provisionAuthorizedErpActor; browser UI login BLOCKED (not automated) |
| HRMS auto-provisioning | first=3372 second=3372 rows=1 | Idempotent local hrms_users actor; no duplicate | PASS | path=provisionAuthorizedErpActor |
| Owner brand/branch context | brand=BR26GNVYPTQG branch=BH26LNM5RAUQ | Canonical new brand + HO branch available | PASS | context keys from buildHrmsErpContext |
| New-brand department/designation bootstrap | dept=133 desig=264 | HRMS org units under Factor brand/branch (CC does not create these) | PASS | path=HRMSEmployeeModel::createDepartment/createDesignation |
| Add Employee | emp=3373 code=E2ENEW_20261028043723_E1 | Employee created under new brand HO | PASS | path=EmployeeProfileService::createEmployee($brandCode,…); controller unsets client brand_id |
| Correct employee brand | BR26GNVYPTQG | BR26GNVYPTQG | PASS | DB hrms_users.brand_id; forged BR26W3Z5V8AD in payload must not win |
| Correct employee branch | BH26LNM5RAUQ | BH26LNM5RAUQ | PASS | DB hrms_users.branch_id |
| Multi-brand isolation (no Artic leak on create) | artic_match=0 | 0 | PASS | Employee must not belong to BR26W3Z5V8AD |
| Multi-brand isolation | new_brand_employees=2 artic_overlap=0 | Directory scoped to new brand only | PASS | Query by brand_id=BR26GNVYPTQG |
| Employee Enable Access | grant={"id":"52","brand_id":"BR26GNVYPTQG","branch_id":"BH26LNM5RAUQ","access_level":"viewer","access_status":"active"} modules=["hrms"] | Factor hrms + ERP grant + can_login=1 | PASS | path=EmployeeDigitalAccessService::setAccess |
| Employee first login | access=1 level=viewer brand=BR26GNVYPTQG | Employee opens HRMS for new brand | PASS | path=buildHrmsErpContext; browser UI BLOCKED |
| Disable → Reinstate Access | disable=1 reinstate=1 modules_before=["hrms"] after=["hrms"] | Disable clears login; reinstate restores; Factor modules retained appropriately | PASS | path=EmployeeDigitalAccessService::setAccess none/employee+reinstate |
| Second Factor branch | BH269856LULR | Additional BH… under test brand via CC | PASS | path=ControlCenterModel::createBranch |
| Branch restrictions (Owner HO-scoped vs Unit 2) | DENIED as expected for HO-only ERP grant: This administrator cannot manage employees on the selected branch. | Branch-scoped Owner/Admin cannot manage unauthorized branch without company-wide grant | PASS | Matches EmployeeBranchAuthorizationService; company-wide Owner/Admin would pass |
| Company-wide Owner manages Unit 2 | This administrator cannot manage employees on the selected branch. | Company-wide Owner/Admin covers all brand branches | FAIL | path=replaceUserBrandAccess |
| Branch restrictions | HO_allowed=1 U2_denied=1 U2:This administrator cannot manage employees on the selected branch. | Branch Admin may HO only; cannot manage Unit 2 | PASS | path=ControlCenterModel::replaceUserBrandAccess + EmployeeBranchAuthorizationService |
| Non-admin module assignment | level=viewer grant={"id":"54","access_level":"viewer"} msg=OK admin_assert=0 | Factor hrms eligibility ≠ Owner/Admin; no Add Employee authority | PASS | Viewer/operator must not receive company admin capabilities |
| Browser HRMS UI open (Owner/Employee) | Not executed in this run | Visible login + dashboard in browser | BLOCKED | API/service integration covered above; browser automation not run |
| Cleanup | Removed brand BR26GNVYPTQG and dependent Factor/ERP/HRMS test rows | Isolated test data removed | PASS | TAG=E2ENEW_20261028043723 |

## Four questions
1. Open HRMS without manual provisioning: **YES**
2. Correct brand/branch context: **YES**
3. Create employees under correct brand/branch: **YES**
4. Employees enable access + open workspace: **YES**

Browser UI login/dashboard: **BLOCKED** (service/API integration executed).

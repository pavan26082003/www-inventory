# New Brand E2E Acceptance Report

TAG: E2ENEW_20261028043650

| Test | Actual | Expected | Status | Evidence |
|---|---|---|---|---|
| New brand creation | Brand BR26F6VSFWG3 owner=177 | Canonical BR… brand with Owner 177 | PASS | path=ControlCenterModel::createBrand pk=225 |
| New Head Office branch | HO BH26N9H6QKW3 | Factor BH… Head Office under new brand | PASS | path=ControlCenterModel::ensureDefaultHeadOfficeBranch/createBranch name=Head Office |
| Owner Factor membership seed | access_id=54 modules=[] | Active access row (modules may be empty until assign) | PASS | path=ControlCenterModel::ensureOwnerCompanyAccessSeed |
| HRMS software_modules catalogue | {"module_key":"hrms","status":"active"} | hrms active | PASS | table=factor_db2.software_modules |
| Suite fatal | Choose a valid subscription plan. | Complete without fatal | FAIL | C:\Program Files\Ampps\www\app\Models\ControlCenter\ControlCenterModel.php:2850 |
| Cleanup | Removed brand BR26F6VSFWG3 and dependent Factor/ERP/HRMS test rows | Isolated test data removed | PASS | TAG=E2ENEW_20261028043650 |

## Four questions
1. Open HRMS without manual provisioning: **NO**
2. Correct brand/branch context: **NO**
3. Create employees under correct brand/branch: **NO**
4. Employees enable access + open workspace: **NO**

Browser UI login/dashboard: **BLOCKED** (service/API integration executed).

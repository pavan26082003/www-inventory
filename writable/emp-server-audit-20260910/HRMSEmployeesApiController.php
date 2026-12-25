<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\Employees\EmployeeFactorAssetAccessService;
use App\Services\HRMS\Employees\EmployeePermissionResolver;
use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use Config\HRMS_Database;

class HRMSEmployeesApiController extends HRMSBaseController
{
    protected HRMSEmployeeModel $employeeModel;

    protected HrCaseModel $hrCaseModel;

    /** @var EmployeeProfileService */
    protected $profileService;

    /** @var EmployeeFactorAssetAccessService */
    protected $factorAssetAccess;

    /** @var string Controller-side payload step, for failure reporting only. */
    private $employeeStep = '';

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = new HRMSEmployeeModel();
        $this->hrCaseModel = new HrCaseModel();
        $this->profileService = new EmployeeProfileService($this->employeeModel);
        $this->factorAssetAccess = new EmployeeFactorAssetAccessService();
    }

    public function page($page = "employee-list")
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        $page = $this->normalizeHrmsPageKey($page);

        $allowedPages = [
            "employee-list",
            "employee-details",
            "departments",
            "designations",
            "branches",
            "headcount-plan",
        ];

        if (!in_array($page, $allowedPages, true)) {
            return $this->hrmsHtmlError("Employee module page not found: " . $page, 404);
        }

        $permissionMap = [
            "employee-list"    => ["users", "view"],
            "employee-details" => ["users", "view"],
            "departments"      => ["departments", "view"],
            "designations"     => ["designations", "view"],
            "branches"         => ["branches", "view"],
            "headcount-plan"  => ["departments", "view"],
        ];

        [$module, $action] = $permissionMap[$page] ?? ["users", "view"];

        /*
         * Employee Details is a shared context page:
         * - normal employee can open only their own profile
         * - HR/Admin can open/search employees based on permission
         * - Manager can open employees in their own department
         * The exact target access check is handled inside getEmployeeDetailsPayload().
         */
        if ($page !== "employee-details") {
            $permissionError = $this->requireHrmsPermission($module, $action);

            if ($permissionError) {
                return $permissionError;
            }
        }

        $stage = 'auth';

        try {
            $stage = 'brand';
            $this->getHrmsBrandId();

            $stage = 'payload';
            $payload = $this->loadPagePayload($page);

            $stage = 'render';
            $viewData = $this->getHrmsBaseViewData(array_merge([
                "page_title"  => ucwords(str_replace("-", " ", $page)),
                "active_page" => $page,
                "module_key"  => $module,
            ], $payload));

            return $this->renderHrmsPartial($page, $viewData);
        } catch (\Throwable $e) {
            $errorId = $this->employeeLogFailure('page=' . $page, $stage, $e);
            $friendly = $page === 'employee-list'
                ? 'Employee Directory could not be loaded.'
                : 'This HRMS employee page could not be loaded.';

            return $this->hrmsHtmlError(
                $friendly . ' [stage: ' . $this->employeeStageLabel($stage) . ' | ref: ' . $errorId . ']',
                500
            );
        }
    }

    public function employee_list()
    {
        return $this->page("employee-list");
    }

    public function employee_details()
    {
        return $this->page("employee-details");
    }

    public function departments()
    {
        return $this->page("departments");
    }

    public function designations()
    {
        return $this->page("designations");
    }

    public function branches()
    {
        return $this->page("branches");
    }

    public function headcount_plan()
    {
        return $this->page("headcount-plan");
    }

    public function employees_data()
    {
        return $this->jsonPagePayload("employee-list", "Employee list loaded.");
    }

    public function departments_data()
    {
        return $this->jsonPagePayload("departments", "Departments loaded.");
    }

    public function designations_data()
    {
        return $this->jsonPagePayload("designations", "Designations loaded.");
    }

    public function branches_data()
    {
        return $this->jsonPagePayload("branches", "Branches loaded.");
    }

    public function headcount_plan_data()
    {
        return $this->jsonPagePayload("headcount-plan", "Headcount plan loaded.");
    }

    public function saveHeadcountPlan()
    {
        $guard = $this->guardHrmsRequest("departments", "manage");

        if ($guard) {
            return $guard;
        }

        try {
            $row = $this->employeeModel->saveHeadcountPlan(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->getRequestData()
            );

            return $this->respondSuccess([
                "row" => $row,
            ], "Headcount plan saved successfully.", "headcount-plan");
        } catch (\Throwable $e) {
            log_message("error", "HRMS headcount plan save failed: " . $e->getMessage());
            return $this->respondFailure($e->getMessage() ?: "Unable to save headcount plan.", 422, "headcount-plan");
        }
    }

    public function updateHeadcountPlanStatus()
    {
        $guard = $this->guardHrmsRequest("departments", "manage");

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $row = $this->employeeModel->updateHeadcountPlanStatus(
                $this->getHrmsBrandId(),
                (int) ($data["id"] ?? $data["plan_id"] ?? 0),
                (string) ($data["status"] ?? "inactive"),
                $this->getHrmsUserId()
            );

            return $this->respondSuccess([
                "row" => $row,
            ], "Headcount plan status updated.", "headcount-plan");
        } catch (\Throwable $e) {
            log_message("error", "HRMS headcount plan status failed: " . $e->getMessage());
            return $this->respondFailure($e->getMessage() ?: "Unable to update headcount plan status.", 422, "headcount-plan");
        }
    }

    public function debug_db()
    {
        try {
            $data = $this->employeeModel->debugHrmsDatabase();

            return $this->response->setJSON([
                "success" => true,
                "data"    => $data,
            ]);
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    "success" => false,
                    "message" => $e->getMessage(),
                ]);
        }
    }

    public function debug_employees()
    {
        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->employeeModel->getEmployeeListPageData($brandId);

            return $this->response->setJSON([
                "success"        => true,
                "brand_id"       => $brandId,
                "employee_count" => count($data["employees"] ?? []),
                "data_keys"      => array_keys($data),
                "employees"      => $data["employees"] ?? [],
            ]);
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    "success" => false,
                    "message" => $e->getMessage(),
                    "file"    => $e->getFile(),
                    "line"    => $e->getLine(),
                ]);
        }
    }

    /*
     * EMPLOYEE CRUD
     * These methods support both normal popup form POSTs and AJAX requests.
     */

    public function storeEmployee()
    {
        return $this->create();
    }

    public function create()
    {
        $guard = $this->guardHrmsRequest("users", "create");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $createdBy = $this->getHrmsUserId();
            $data = $this->getRequestData();

            // Thin delegate → EmployeeProfileService (single implementation path).
            $result = $this->profileService->createEmployee($brandId, $data, $createdBy);
            if (empty($result['success'])) {
                return $this->respondFailure((string) ($result['message'] ?? 'Unable to create employee.'), 422, "employee-list");
            }

            $this->factorAssetAccess->clearGrant(
                $brandId,
                $createdBy,
                (int) ($result['factor_user_id'] ?? ($data['factor_user_id'] ?? 0))
            );

            // Legacy contract: employee_id. Additive erp_user_id for new clients.
            return $this->respondSuccess([
                "employee_id" => (int) $result['employee_id'],
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
            ], (string) ($result['message'] ?? "Employee created successfully."), "employee-list");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee create failed: " . $e->getMessage());
            return $this->respondFailure("Unable to create employee.", 500, "employee-list");
        }
    }


    public function verifyEfactorUser()
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $employeeId = $this->getPostedId($data, ["id", "employee_id", "user_id"]);
            $brandId = $this->getHrmsBrandId();
            $actorEmployeeId = $this->getHrmsUserId();
            $result = $this->profileService->verifyEfactorUser($brandId, $data, $employeeId);

            if (empty($result['found'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'No matching eFactor user found.'), 404);
            }

            if (!empty($result['duplicate'])) {
                return $this->hrmsJsonError('This eFactor user is already linked to another employee.', 409, $result);
            }

            if (empty($result['usable'])) {
                return $this->hrmsJsonError('The matched eFactor user is not active for login.', 422, $result);
            }

            $factorUserId = (int) ($result['user']['id'] ?? 0);
            if (!$this->factorAssetAccess->grantVerifiedIdentity(
                $brandId,
                $actorEmployeeId,
                $factorUserId,
                $employeeId
            )) {
                return $this->hrmsJsonError('No matching eFactor user found.', 404);
            }

            return $this->hrmsJsonSuccess($result, 'eFactor user verified.');
        } catch (\Throwable $e) {
            log_message("error", "HRMS eFactor verification failed: " . $e->getMessage());
            return $this->hrmsJsonError('Unable to verify eFactor user.', 500);
        }
    }


    public function factorDocumentTypes()
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'document_types' => $this->employeeModel->getFactorDocumentTypes(),
            ), 'Document types loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor document types failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load eFactor document types. Run the factor_db2 universal user assets patch first.', 500);
        }
    }

    public function factorBankAccounts($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $resolved = $this->resolveFactorUserId((int) $factorUserId, $this->getRequestData());
            if (empty($resolved['valid'])) {
                return $this->hrmsJsonError('Invalid eFactor user ID.', 422);
            }
            $factorUserId = (int) $resolved['factor_user_id'];
            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            return $this->hrmsJsonSuccess(array(
                'factor_user_id' => $factorUserId,
                'bank_accounts' => $this->employeeModel->getFactorUserBankAccounts($factorUserId),
            ), 'Bank accounts loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor bank accounts failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load bank accounts.', 500);
        }
    }

    public function saveFactorBankAccount($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $resolved = $this->resolveFactorUserId((int) $factorUserId, $data);
            if (empty($resolved['valid'])) {
                return $this->hrmsJsonError('Verify an eFactor user before saving bank details.', 422);
            }
            $factorUserId = (int) $resolved['factor_user_id'];
            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            $result = $this->employeeModel->saveFactorUserBankAccount(
                $factorUserId,
                $data,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save bank account.'), 422, $result);
            }

            return $this->hrmsJsonSuccess($result, 'Bank account saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor bank account save failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save bank account.', 500);
        }
    }

    public function deleteFactorBankAccount($factorUserId = 0, $bankAccountId = 0)
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $resolved = $this->resolveFactorUserId((int) $factorUserId, $data);
            if (empty($resolved['valid'])) {
                return $this->hrmsJsonError('Invalid bank account request.', 422);
            }
            $factorUserId = (int) $resolved['factor_user_id'];

            $postedBankAccountId = (int) ($data['bank_account_id'] ?? 0);
            $bankAccountId = (int) $bankAccountId;
            if ($bankAccountId > 0 && $postedBankAccountId > 0 && $bankAccountId !== $postedBankAccountId) {
                return $this->hrmsJsonError('Invalid bank account request.', 422);
            }
            if ($bankAccountId <= 0) {
                $bankAccountId = $postedBankAccountId;
            }

            if ($factorUserId <= 0 || $bankAccountId <= 0) {
                return $this->hrmsJsonError('Invalid bank account request.', 422);
            }

            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            $result = $this->employeeModel->deleteFactorUserBankAccount(
                $factorUserId,
                $bankAccountId,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to delete bank account.'), 422, $result);
            }

            return $this->hrmsJsonSuccess($result, 'Bank account deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor bank account delete failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to delete bank account.', 500);
        }
    }

    public function factorDocuments($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $resolved = $this->resolveFactorUserId((int) $factorUserId, $this->getRequestData());
            if (empty($resolved['valid'])) {
                return $this->hrmsJsonError('Invalid eFactor user ID.', 422);
            }
            $factorUserId = (int) $resolved['factor_user_id'];
            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            return $this->hrmsJsonSuccess(array(
                'factor_user_id' => $factorUserId,
                'documents' => $this->employeeModel->getFactorUserDocuments($factorUserId),
            ), 'Personal documents loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor documents failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load personal documents.', 500);
        }
    }

    public function saveFactorDocument($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest();

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $resolved = $this->resolveFactorUserId((int) $factorUserId, $data);
            if (empty($resolved['valid'])) {
                return $this->hrmsJsonError('Verify an eFactor user before saving personal documents.', 422);
            }
            $factorUserId = (int) $resolved['factor_user_id'];
            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            $documentType = trim((string) ($data['document_type_code'] ?? ''));
            if ($documentType === '') {
                return $this->hrmsJsonError('Document type is required.', 422);
            }

            $files = $this->request->getFiles();
            $documentFiles = array();
            if (isset($files['document_files']) && is_array($files['document_files'])) {
                $documentFiles = $files['document_files'];
            }
            $singleFile = $this->request->getFile('document_file');
            if (is_object($singleFile)) {
                $documentFiles['single'] = $singleFile;
            }

            $result = $this->employeeModel->saveFactorUserDocument(
                $factorUserId,
                $data,
                $documentFiles,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save personal document.'), 422, $result);
            }

            return $this->hrmsJsonSuccess($result, 'Personal document saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor document save failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save personal document.', 500);
        }
    }

    public function updateEmployee($employeeId = 0)
    {
        return $this->update($employeeId);
    }

    public function update($employeeId = 0)
    {
        $guard = $this->guardHrmsRequest("users", "update");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();
            $data = $this->getRequestData();

            $employeeId = (int) $employeeId;

            if ($employeeId <= 0) {
                $employeeId = $this->getPostedId($data, ["id", "employee_id", "user_id"]);
            }

            if ($employeeId <= 0) {
                return $this->respondFailure("Invalid employee ID. Refresh the employee list and try again.", 422, "employee-list");
            }

            $validationError = $this->validateEmployeePayload($data, true);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "employee-list");
            }

            // Identity sync (Factor verify → ERP) then thin delegate to ProfileService.
            $identity = $this->employeeModel->prepareEfactorEmployeePayload($brandId, $data, $employeeId, $updatedBy);
            if (empty($identity['success'])) {
                return $this->respondFailure((string) ($identity['message'] ?? 'Unable to verify eFactor user.'), 422, "employee-list");
            }
            if (!empty($identity['employee_payload']) && is_array($identity['employee_payload'])) {
                $data = array_merge($data, $identity['employee_payload']);
            }

            $result = $this->profileService->updateEmployee($brandId, $employeeId, $data, $updatedBy);
            if (empty($result['success'])) {
                return $this->respondFailure((string) ($result['message'] ?? 'Unable to update employee.'), 422, "employee-list");
            }

            $this->factorAssetAccess->clearGrant(
                $brandId,
                $updatedBy,
                (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0))
            );

            return $this->respondSuccess([
                "employee_id" => (int) $result['employee_id'],
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
            ], (string) ($result['message'] ?? "Employee updated successfully."), "employee-list");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update employee.", 500, "employee-list");
        }
    }


    public function updateLifecycle($employeeId = 0)
    {
        $guard = $this->guardHrmsRequest("users", "update");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();
            $data = $this->getRequestData();

            $employeeId = (int) $employeeId;
            if ($employeeId <= 0) {
                $employeeId = $this->getPostedId($data, ["id", "employee_id", "user_id"]);
            }

            if ($employeeId <= 0) {
                return $this->respondFailure("Invalid employee ID. Refresh the employee profile and try again.", 422, "employee-details");
            }

            $allowedTypes = ["full_time", "part_time", "contract", "intern", "consultant"];
            $allowedStages = ["onboarding", "intern", "trainee", "probation", "confirmed", "contract_active", "notice_period", "exited"];
            $allowedStatuses = ["active", "inactive", "blocked", "resigned"];

            if (!empty($data["employment_type"]) && !in_array(strtolower((string) $data["employment_type"]), $allowedTypes, true)) {
                return $this->respondFailure("Invalid employment type.", 422, "employee-details");
            }

            if (!empty($data["employment_stage"]) && !in_array(strtolower((string) $data["employment_stage"]), $allowedStages, true)) {
                return $this->respondFailure("Invalid employment stage.", 422, "employee-details");
            }

            if (!empty($data["status"]) && !in_array(strtolower((string) $data["status"]), $allowedStatuses, true)) {
                return $this->respondFailure("Invalid employee status.", 422, "employee-details");
            }

            $result = $this->profileService->updateLifecycle($brandId, $employeeId, $data, $updatedBy);
            if (empty($result['success'])) {
                return $this->respondFailure((string) ($result['message'] ?? 'Unable to update employee lifecycle or position.'), 422, "employee-details");
            }

            return $this->respondSuccess([
                "employee_id" => (int) $result['employee_id'],
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
            ], "Employee lifecycle and position updated successfully.", "employee-details");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee lifecycle update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update employee lifecycle.", 500, "employee-details");
        }
    }

    public function deactivateEmployee($employeeId = 0)
    {
        return $this->delete($employeeId);
    }

    public function delete($employeeId = 0)
    {
        $guard = $this->guardHrmsRequest("users", "delete");

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $employeeId = (int) $employeeId;

            if ($employeeId <= 0) {
                $employeeId = $this->getPostedId($data, ["id", "employee_id", "user_id"]);
            }

            if ($employeeId <= 0) {
                return $this->respondFailure("Invalid employee ID. Refresh the employee list and try again.", 422, "employee-list");
            }

            $deleted = $this->employeeModel->deactivateEmployee(
                $this->getHrmsBrandId(),
                $employeeId,
                $this->getHrmsUserId()
            );

            if (!$deleted) {
                return $this->respondFailure("Unable to deactivate employee. The employee may not exist for this brand.", 422, "employee-list");
            }

            return $this->respondSuccess([
                "employee_id" => $employeeId,
            ], "Employee deactivated successfully.", "employee-list");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee delete failed: " . $e->getMessage());
            return $this->respondFailure("Unable to deactivate employee.", 500, "employee-list");
        }
    }


    public function deleteEmployee($employeeId = 0)
    {
        $guard = $this->guardHrmsRequest("users", "delete");

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $employeeId = (int) $employeeId;

            if ($employeeId <= 0) {
                $employeeId = $this->getPostedId($data, ["id", "employee_id", "user_id"]);
            }

            if ($employeeId <= 0) {
                return $this->respondFailure("Invalid employee ID. Refresh the employee list and try again.", 422, "employee-list");
            }

            $brandId = $this->getHrmsBrandId();

            $deleted = method_exists($this->employeeModel, "deleteEmployee")
                ? (bool) $this->employeeModel->deleteEmployee($brandId, $employeeId, $this->getHrmsUserId())
                : $this->hardDeleteEmployeeDirect($brandId, $employeeId);

            if (!$deleted) {
                return $this->respondFailure("Unable to delete employee. The employee may not exist, may belong to another brand, or may be protected by related records.", 422, "employee-list");
            }

            return $this->respondSuccess([
                "employee_id" => $employeeId,
            ], "Employee deleted permanently.", "employee-list");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee hard delete failed: " . $e->getMessage());
            return $this->respondFailure("Unable to delete employee.", 500, "employee-list");
        }
    }

    /*
     * DEPARTMENT CRUD
     */

    public function storeDepartment()
    {
        $guard = $this->guardHrmsRequest("departments", "create");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $createdBy = $this->getHrmsUserId();
            $data = $this->getRequestData();

            $validationError = $this->validateDepartmentPayload($data, false);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "departments");
            }

            $departmentId = method_exists($this->employeeModel, "createDepartment")
                ? (int) $this->employeeModel->createDepartment($brandId, $data, $createdBy)
                : $this->insertDepartmentDirect($brandId, $data);

            if ($departmentId <= 0) {
                return $this->respondFailure("Unable to create department.", 422, "departments");
            }

            return $this->respondSuccess([
                "department_id" => $departmentId,
            ], "Department created successfully.", "departments");
        } catch (\Throwable $e) {
            log_message("error", "HRMS department create failed: " . $e->getMessage());
            return $this->respondFailure("Unable to create department.", 500, "departments");
        }
    }

    public function updateDepartment($departmentId = 0)
    {
        $guard = $this->guardHrmsRequest("departments", "update");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();
            $data = $this->getRequestData();
            $departmentId = (int) $departmentId;

            if ($departmentId <= 0) {
                $departmentId = $this->getPostedId($data, ["id", "department_id"]);
            }

            if ($departmentId <= 0) {
                return $this->respondFailure("Invalid department ID.", 422, "departments");
            }

            $validationError = $this->validateDepartmentPayload($data, true);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "departments");
            }

            $updated = method_exists($this->employeeModel, "updateDepartment")
                ? (bool) $this->employeeModel->updateDepartment($brandId, $departmentId, $data, $updatedBy)
                : $this->updateDepartmentDirect($brandId, $departmentId, $data);

            if (!$updated) {
                return $this->respondFailure("Unable to update department.", 422, "departments");
            }

            return $this->respondSuccess([
                "department_id" => $departmentId,
            ], "Department updated successfully.", "departments");
        } catch (\Throwable $e) {
            log_message("error", "HRMS department update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update department.", 500, "departments");
        }
    }

    public function deleteDepartment($departmentId = 0)
    {
        $guard = $this->guardHrmsRequest("departments", "delete");

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $departmentId = (int) $departmentId;

            if ($departmentId <= 0) {
                $departmentId = $this->getPostedId($data, ["id", "department_id"]);
            }

            if ($departmentId <= 0) {
                return $this->respondFailure("Invalid department ID.", 422, "departments");
            }

            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();

            $updated = method_exists($this->employeeModel, "deleteDepartment")
                ? (bool) $this->employeeModel->deleteDepartment($brandId, $departmentId, $updatedBy)
                : $this->softDeleteDepartmentDirect($brandId, $departmentId);

            if (!$updated) {
                return $this->respondFailure("Unable to deactivate department.", 422, "departments");
            }

            return $this->respondSuccess([
                "department_id" => $departmentId,
            ], "Department deactivated successfully.", "departments");
        } catch (\Throwable $e) {
            log_message("error", "HRMS department delete failed: " . $e->getMessage());
            return $this->respondFailure("Unable to deactivate department.", 500, "departments");
        }
    }

    /*
     * DESIGNATION CRUD
     */

    public function storeDesignation()
    {
        $guard = $this->guardHrmsRequest("designations", "create");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $createdBy = $this->getHrmsUserId();
            $data = $this->getRequestData();

            $validationError = $this->validateDesignationPayload($data, false);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "designations");
            }

            $designationId = method_exists($this->employeeModel, "createDesignation")
                ? (int) $this->employeeModel->createDesignation($brandId, $data, $createdBy)
                : $this->insertDesignationDirect($brandId, $data);

            if ($designationId <= 0) {
                return $this->respondFailure("Unable to create designation.", 422, "designations");
            }

            return $this->respondSuccess([
                "designation_id" => $designationId,
            ], "Designation created successfully.", "designations");
        } catch (\Throwable $e) {
            log_message("error", "HRMS designation create failed: " . $e->getMessage());
            return $this->respondFailure("Unable to create designation.", 500, "designations");
        }
    }

    public function updateDesignation($designationId = 0)
    {
        $guard = $this->guardHrmsRequest("designations", "update");

        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();
            $data = $this->getRequestData();
            $designationId = (int) $designationId;

            if ($designationId <= 0) {
                $designationId = $this->getPostedId($data, ["id", "designation_id"]);
            }

            if ($designationId <= 0) {
                return $this->respondFailure("Invalid designation ID.", 422, "designations");
            }

            $validationError = $this->validateDesignationPayload($data, true);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "designations");
            }

            $updated = method_exists($this->employeeModel, "updateDesignation")
                ? (bool) $this->employeeModel->updateDesignation($brandId, $designationId, $data, $updatedBy)
                : $this->updateDesignationDirect($brandId, $designationId, $data);

            if (!$updated) {
                return $this->respondFailure("Unable to update designation.", 422, "designations");
            }

            return $this->respondSuccess([
                "designation_id" => $designationId,
            ], "Designation updated successfully.", "designations");
        } catch (\Throwable $e) {
            log_message("error", "HRMS designation update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update designation.", 500, "designations");
        }
    }

    public function deleteDesignation($designationId = 0)
    {
        $guard = $this->guardHrmsRequest("designations", "delete");

        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $designationId = (int) $designationId;

            if ($designationId <= 0) {
                $designationId = $this->getPostedId($data, ["id", "designation_id"]);
            }

            if ($designationId <= 0) {
                return $this->respondFailure("Invalid designation ID.", 422, "designations");
            }

            $brandId = $this->getHrmsBrandId();
            $updatedBy = $this->getHrmsUserId();

            $updated = method_exists($this->employeeModel, "deleteDesignation")
                ? (bool) $this->employeeModel->deleteDesignation($brandId, $designationId, $updatedBy)
                : $this->softDeleteDesignationDirect($brandId, $designationId);

            if (!$updated) {
                return $this->respondFailure("Unable to deactivate designation.", 422, "designations");
            }

            return $this->respondSuccess([
                "designation_id" => $designationId,
            ], "Designation deactivated successfully.", "designations");
        } catch (\Throwable $e) {
            log_message("error", "HRMS designation delete failed: " . $e->getMessage());
            return $this->respondFailure("Unable to deactivate designation.", 500, "designations");
        }
    }

    private function jsonPagePayload(string $page, string $message)
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionMap = array(
            'employee-list'    => array('users.view', 'users.manage'),
            'employee-details' => array('users.view', 'users.manage'),
            'departments'      => array('departments.view', 'departments.manage'),
            'designations'     => array('designations.view', 'designations.manage'),
            'branches'         => array('branches.view', 'branches.manage'),
            'headcount-plan'  => array('departments.view', 'departments.manage', 'users.view', 'users.manage'),
        );

        $page = $this->normalizeHrmsPageKey($page);

        if (isset($permissionMap[$page]) && $page !== 'employee-details') {
            $permissionError = $this->requireAnyHrmsPermission(
                $permissionMap[$page],
                'You do not have permission to view this employee module data.'
            );

            if ($permissionError) {
                return $permissionError;
            }
        }
        // end

        $stage = 'auth';

        try {
            $stage = 'brand';
            $this->getHrmsBrandId();

            $stage = 'payload';
            $payload = $this->loadPagePayload($page);

            return $this->hrmsJsonSuccess($payload, $message);
        } catch (\Throwable $e) {
            $errorId = $this->employeeLogFailure('page=' . $page, $stage, $e);

            return $this->hrmsJsonError(
                $page === 'employee-list'
                    ? 'Employee Directory could not be loaded.'
                    : 'Unable to load ' . $page . ' data.',
                500,
                array(
                    'stage' => $this->employeeStageLabel($stage),
                    'error_id' => $errorId,
                )
            );
        }
    }

    /* ─────────────────────────────────────────────────────────────────────
     * Self-contained failure reporting.
     *
     * Deliberately depends on nothing outside this file except log_message().
     * An earlier revision called shared diagnostic helpers on the base
     * controller; when only some files were deployed those methods were
     * missing and the diagnostic itself became the fatal. Reporting a failure
     * must never be able to fail.
     * ───────────────────────────────────────────────────────────────────── */

    /**
     * Log the real exception and return an opaque reference for the browser.
     */
    private function employeeLogFailure(string $context, string $stage, \Throwable $e): string
    {
        $errorId = 'HRMS-ED-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        log_message(
            'error',
            'HRMS Employee Directory failed [' . $errorId . '] ' . $context
            . ' stage=' . $this->employeeStageLabel($stage)
            . ' ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine()
        );

        return $errorId;
    }

    /**
     * Narrow the stage to the model's own step when the payload was in flight,
     * then clamp it to a fixed vocabulary so nothing dynamic reaches the browser.
     */
    private function employeeStageLabel(string $stage): string
    {
        if ($stage === 'payload') {
            // Controller-side steps run after the model has finished.
            if ($this->employeeStep !== '') {
                $stage = $this->employeeStep;
            } elseif (method_exists($this->employeeModel, 'getPayloadStage')) {
                $modelStage = (string) $this->employeeModel->getPayloadStage();
                if ($modelStage !== '' && $modelStage !== 'payload:done') {
                    $stage = $modelStage;
                }
            }
        }

        $allowed = array(
            'auth', 'brand', 'payload', 'render',
            'payload:employees', 'payload:branches', 'payload:departments',
            'payload:designations', 'payload:roles', 'payload:total',
            'payload:summary', 'payload:enrich', 'payload:permissions',
        );

        return in_array($stage, $allowed, true) ? $stage : 'unknown';
    }

    private function loadPagePayload(string $page): array
    {
        $brandId = $this->getHrmsBrandId();

        switch ($page) {
            case "employee-list":
                return $this->getEmployeeListPayload($brandId);

            case "employee-details":
                return $this->getEmployeeDetailsPayload($brandId);

            case "departments":
                return $this->getDepartmentsPayload($brandId);

            case "designations":
                return $this->getDesignationsPayload($brandId);

            case "branches":
                return $this->getBranchesPayload($brandId);

            case "headcount-plan":
                return $this->getHeadcountPlanPayload($brandId);

            default:
                return [];
        }
    }

    private function getEmployeeListPayload(int $brandId): array
    {
        $payload = $this->employeeModel->getEmployeeListPageData($brandId);

        $this->employeeStep = 'payload:enrich';
        $payload = $this->enrichEmployeePayload($brandId, $payload);

        $this->employeeStep = 'payload:permissions';
        $directoryPermissions = $this->getEmployeeDirectoryPermissions();
        $payload["directoryPermissions"] = $directoryPermissions;

        if (empty($directoryPermissions["can_view_test_demo"]) && !empty($payload["employees"]) && is_array($payload["employees"])) {
            $payload["employees"] = array_values(array_filter(
                $payload["employees"],
                static function (array $employee): bool {
                    return (string) ($employee["record_classification"] ?? "workforce") !== "test_demo";
                }
            ));
            $payload["totalEmployees"] = count($payload["employees"]);
        }

        $payload["employeeCreateUrl"] = $this->routeUrl("hrms/admin/employees/store");
        $payload["employeeUpdateUrl"] = $this->routeUrl("hrms/admin/employees/update/{id}");
        $payload["employeeDeactivateUrl"] = $this->routeUrl("hrms/admin/employees/deactivate/{id}");
        $payload["employeeDeleteUrl"] = $this->routeUrl("hrms/admin/employees/delete/{id}");

        return $payload;
    }

    private function getEmployeeDetailsPayload(int $brandId): array
    {
        $context = $this->getHrmsContext();
        $viewerId = $this->getHrmsUserId();

        /*
         * Important:
         * The shell URL already uses ?user_id=177&appuser=...
         * That user_id is the main/ERP login user id, not the HRMS employee profile id.
         * So employee details must only use employee_id/id/employee as target params.
         */
        $requestedEmployeeId = $this->getRequestedEmployeeId();
        $targetEmployeeId = $requestedEmployeeId > 0 ? $requestedEmployeeId : $viewerId;

        $scope = $this->getEmployeeDetailsScope($context);
        $departmentScopeId = $scope === 'department' ? (int) ($context['department_id'] ?? 0) : 0;
        $canSwitchEmployee = in_array($scope, array('all', 'department'), true);
        $searchText = trim((string) ($this->request->getGet('employee_search') ?? ''));

        $basePayload = array(
            'selectedEmployeeId' => $targetEmployeeId,
            'viewerEmployeeId' => $viewerId,
            'viewerScope' => $scope,
            'isOwnProfile' => $targetEmployeeId === $viewerId,
            'canSwitchEmployee' => $canSwitchEmployee,
            'employeeSearchList' => $canSwitchEmployee
                ? $this->employeeModel->searchEmployeesForDetails($brandId, $searchText, $departmentScopeId, 60)
                : array(),
            'accessDenied' => false,
            'accessMessage' => '',
            'adminProfileFallback' => array(),
            'employeeRelationsAccess' => array(
                'can_view' => false,
                'can_create' => false,
                'scope_mode' => 'none',
            ),
        );

        if ($brandId <= 0 || $viewerId <= 0) {
            $basePayload['accessDenied'] = true;
            $basePayload['accessMessage'] = 'HRMS user context is missing. Please open HRMS from the main website login again.';
            return $basePayload;
        }

        $targetRecord = $this->employeeModel->getEmployeeDetailsRecord($brandId, $targetEmployeeId);

        /*
         * If the logged-in admin/owner opens their own employee-details page and
         * they do not have a normal employee payroll/attendance profile, show a
         * useful admin profile card instead of an empty unavailable state.
         */
        if (!empty($targetRecord) && $this->shouldUseAdminProfileFallback($targetRecord, $context, $requestedEmployeeId, $targetEmployeeId, $viewerId)) {
            return array_merge($basePayload, array(
                'employeeDetails' => array(),
                'attendanceSnapshot' => array(),
                'requestsSnapshot' => array(),
                'appraisalSnapshot' => array(),
                'payrollSnapshot' => array(),
                'profileFormSnapshot' => array(),
                'adminProfileFallback' => $this->buildAdminProfileFallback($targetRecord, $context),
                'isOwnProfile' => true,
                'employeeListHash' => 'employee-list',
                'employeeDetailsHash' => 'employee-details',
                'accessDenied' => false,
                'accessMessage' => '',
            ));
        }

        if (empty($targetRecord)) {
            $basePayload['accessDenied'] = true;
            $basePayload['accessMessage'] = 'Employee profile was not found for this company.';
            return $basePayload;
        }

        if (!$this->canViewEmployeeDetailsRecord($targetRecord, $context, $scope)) {
            $basePayload['accessDenied'] = true;
            $basePayload['accessMessage'] = 'You can open your own employee profile only. HR/Admin can search all employees, and managers can open employees in their department.';
            return $basePayload;
        }

        $detailsPayload = $this->employeeModel->getEmployeeDetailsPageData($brandId, $targetEmployeeId);
        $canonicalIdentity = $this->profileService->getCanonicalIdentity($brandId, $targetEmployeeId);
        $profilePermissions = $this->getEmployeeProfilePermissions(
            $context,
            $targetEmployeeId,
            $scope
        );
        $detailRecord = is_array($detailsPayload['employeeDetails'] ?? null)
            ? $detailsPayload['employeeDetails']
            : $targetRecord;
        $factorUserId = (int) ($detailRecord['factor_user_id'] ?? 0);
        $documents = array();
        $documentTypes = array();
        $bankAccounts = array();

        if ($factorUserId <= 0) {
            $profilePermissions['can_upload_documents'] = false;
            $profilePermissions['can_change_bank'] = false;
        }

        if ($factorUserId > 0 && !empty($profilePermissions['can_view_documents'])) {
            $documents = $this->employeeModel->getFactorUserDocuments($factorUserId);
        }
        if ($factorUserId > 0 && !empty($profilePermissions['can_upload_documents'])) {
            $documentTypes = $this->employeeModel->getFactorDocumentTypes();
        }
        if ($factorUserId > 0 && !empty($profilePermissions['can_view_bank'])) {
            $bankAccounts = $this->employeeModel->getFactorUserBankAccounts($factorUserId);
        }

        $hrCasePermissions = $this->getHrmsPermissions();
        $hrCaseScopeMode = HrCasePermissionResolver::scopeMode($hrCasePermissions);
        $isOtherEmployee = $targetEmployeeId > 0 && $targetEmployeeId !== $viewerId;
        $canViewEmployeeRelations = $isOtherEmployee && in_array($hrCaseScopeMode, array('full', 'operations'), true);
        $canCreateEmployeeRelations = $canViewEmployeeRelations && (
            HrCasePermissionResolver::can($hrCasePermissions, 'hr_cases.manage')
            || HrCasePermissionResolver::can($hrCasePermissions, 'hr_cases.triage')
        );
        $employeeRelationsSummary = $canViewEmployeeRelations
            ? $this->hrCaseModel->getEmployeeMasterRelationsSummary(
                $brandId,
                $targetEmployeeId,
                $viewerId,
                $hrCasePermissions
            )
            : array(
                'permitted_case_count' => 0,
                'active_case_count' => 0,
                'closed_case_count' => 0,
                'open_corrective_action_count' => 0,
                'formal_action_count' => 0,
                'recent_cases' => array(),
                'formal_history' => array(),
            );

        return array_merge($basePayload, $detailsPayload, array(
            'employeeDetails' => $detailRecord,
            'isOwnProfile' => $targetEmployeeId === $viewerId,
            'employeeListHash' => 'employee-list',
            'employeeDetailsHash' => 'employee-details',
            'employeeMovementHash' => 'employee-movements',
            'selfAttendanceContextUrl' => $this->routeUrl('hrms/admin/attendance/self/context'),
            'selfAttendancePunchUrl' => $this->routeUrl('hrms/admin/attendance/self/punch'),
            'selfAttendanceEvidenceBaseUrl' => $this->routeUrl('hrms/admin/attendance/self/evidence/{id}'),
            'profileUpdateRequestUrl' => !empty($profilePermissions['can_request_profile_update'])
                ? $this->routeUrl('hrms/admin/employees/my-profile/update-request')
                : '',
            'organizationCorrectionRequestUrl' => !empty($profilePermissions['can_request_assignment_correction'])
                ? $this->routeUrl('hrms/admin/employees/my-profile/correction-request')
                : '',
            'selfDocumentSaveUrl' => !empty($profilePermissions['can_upload_documents'])
                ? $this->routeUrl('hrms/admin/employees/my-profile/documents/save')
                : '',
            'selfBankSaveUrl' => !empty($profilePermissions['can_change_bank'])
                ? $this->routeUrl('hrms/admin/employees/my-profile/bank-accounts/save')
                : '',
            'employeeProfilePermissions' => $profilePermissions,
            'employeeRelationsAccess' => array(
                'can_view' => $canViewEmployeeRelations,
                'can_create' => $canCreateEmployeeRelations,
                'scope_mode' => $hrCaseScopeMode,
            ),
            'employeeRelationsSummary' => $employeeRelationsSummary,
            'documentsSnapshot' => $documents,
            'documentTypesSnapshot' => $documentTypes,
            'bankAccountsSnapshot' => $bankAccounts,
            'canonicalIdentity' => is_array($canonicalIdentity) ? $canonicalIdentity : array(),
            'branchesRaw' => $this->employeeModel->getBranchesRaw($brandId),
            'departmentsRaw' => $this->employeeModel->getDepartmentsRaw($brandId),
            'designationsRaw' => $this->employeeModel->getDesignationsRaw($brandId),
        ));
    }

    private function getRequestedEmployeeId(): int
    {
        /*
         * Do not read "user_id" here.
         * In this application user_id is the main/ERP login user id passed by the
         * website, while employee details needs the HRMS profile id.
         */
        $keys = array('employee_id', 'id', 'employee');

        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }

            if ((int) $value > 0) {
                return (int) $value;
            }
        }

        return 0;
    }

    private function getEmployeeDetailsScope(array $context): string
    {
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKeys = array_map('strtolower', array_map('strval', $roleKeys));
        $userType = strtolower((string) ($context['user_type'] ?? ''));

        if (
            EmployeePermissionResolver::can($this->getHrmsPermissions(), 'factor_assets.manage')
            || in_array('*', $this->getHrmsPermissions(), true)
            || $userType === 'brand_admin'
            || $userType === 'hr'
            || $userType === 'hr_admin'
            || in_array('admin', $roleKeys, true)
            || in_array('hr_admin', $roleKeys, true)
            || in_array('hr', $roleKeys, true)
            || in_array('human_resources', $roleKeys, true)
        ) {
            return 'all';
        }

        foreach (array('manager', 'department_manager', 'team_lead', 'supervisor') as $managerRole) {
            if (in_array($managerRole, $roleKeys, true)) {
                return 'department';
            }
        }

        return 'self';
    }

    private function canViewEmployeeDetailsRecord(array $targetRecord, array $context, string $scope): bool
    {
        $viewerId = (int) ($context['hrms_user_id'] ?? 0);
        $targetId = (int) ($targetRecord['id'] ?? 0);

        if ($viewerId > 0 && $targetId === $viewerId) {
            return true;
        }

        if ($scope === 'all') {
            return true;
        }

        if ($scope === 'department') {
            $viewerDepartmentId = (int) ($context['department_id'] ?? 0);
            $targetDepartmentId = (int) ($targetRecord['department_id'] ?? 0);

            return $viewerDepartmentId > 0 && $targetDepartmentId > 0 && $viewerDepartmentId === $targetDepartmentId;
        }

        return false;
    }

    private function shouldUseAdminProfileFallback(array $targetRecord, array $context, int $requestedEmployeeId, int $targetEmployeeId, int $viewerId): bool
    {
        if ($requestedEmployeeId > 0 || $targetEmployeeId !== $viewerId) {
            return false;
        }

        $userType = strtolower(trim((string) ($targetRecord['user_type'] ?? ($context['user_type'] ?? ''))));
        $accessLevel = strtolower(trim((string) ($context['erp_access_level'] ?? ($context['access_level'] ?? ''))));
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $roleKeys = array_map('strtolower', array_map('strval', $roleKeys));

        if ($userType !== '' && $userType !== 'employee') {
            return true;
        }

        if (in_array($accessLevel, array('owner', 'admin', 'brand_admin', 'super_admin'), true)) {
            return true;
        }

        foreach (array('erp_owner', 'brand_admin', 'admin', 'super_admin', 'hrms_admin') as $adminRole) {
            if (in_array($adminRole, $roleKeys, true)) {
                return true;
            }
        }

        return false;
    }

    private function buildAdminProfileFallback(array $record, array $context): array
    {
        $roleNames = $record['role_names'] ?? array();
        if (!is_array($roleNames)) {
            $roleNames = array_filter(array_map('trim', explode(',', (string) $roleNames)));
        }

        $erpUserId = (int) ($record['external_user_id'] ?? ($context['erp_user_id'] ?? ($context['user_id'] ?? 0)));
        $hrmsProfileId = (int) ($record['id'] ?? ($context['hrms_user_id'] ?? 0));

        return array(
            'name' => trim((string) ($record['display_name'] ?? ($context['display_name'] ?? 'Admin Profile'))),
            'email' => trim((string) ($record['work_email'] ?? ($record['external_email'] ?? ($context['email'] ?? '')))),
            'mobile' => trim((string) ($record['mobile'] ?? ($context['mobile'] ?? ''))),
            'photo' => trim((string) ($record['profile_photo_path'] ?? ($context['profile_photo_path'] ?? ''))),
            'user_type' => trim((string) ($record['user_type'] ?? ($context['user_type'] ?? 'admin'))),
            'access_level' => trim((string) ($context['erp_access_level'] ?? ($context['access_level'] ?? 'admin'))),
            'role_names' => $roleNames,
            'erp_user_id' => $erpUserId,
            'hrms_profile_id' => $hrmsProfileId,
            'brand_name' => trim((string) ($record['brand_name'] ?? ($context['brand_name'] ?? ''))),
            'branch_name' => trim((string) ($record['branch_name'] ?? ($context['branch_name'] ?? ''))),
            'department_name' => trim((string) ($record['department_name'] ?? 'Not assigned')),
            'designation_name' => trim((string) ($record['designation_name'] ?? 'Admin / Owner')),
            'status' => trim((string) ($record['status'] ?? ($record['active_status'] ?? 'active'))),
            'can_login' => (int) ($record['can_login'] ?? 1),
            'note' => 'This is a main application admin profile. Attendance, salary, and employee payroll cards are shown only for normal HRMS employee profiles.',
        );
    }

    private function getEmployeeDirectoryPermissions(): array
    {
        $permissions = $this->getHrmsPermissions();
        $wildcard = in_array('*', $permissions, true);
        $canManage = $wildcard || EmployeePermissionResolver::can($permissions, 'factor_assets.manage');
        $canEdit = $canManage || $this->hasAnyHrmsPermission(array('users.edit', 'users.update'));
        $canCreate = $canManage || $this->hasAnyHrmsPermission(array('users.create'));
        $canExport = $wildcard || $this->hasAnyHrmsPermission(array(
            'users.view',
            'users.manage',
            'employee_reports.view',
            'employee_reports.download',
        ));

        return array(
            'can_create' => $canCreate,
            'can_edit' => $canEdit,
            'can_export' => $canExport,
            'can_export_sensitive' => $canManage || $this->hasAnyHrmsPermission(array('users.identity.view')),
            'can_view_test_demo' => $canManage,
            'can_select' => $canExport,
        );
    }

    private function getEmployeeProfilePermissions(array $context, int $targetEmployeeId, string $scope): array
    {
        $permissions = $this->getHrmsPermissions();
        $wildcard = in_array('*', $permissions, true);
        $isOwn = (int) ($context['hrms_user_id'] ?? 0) === $targetEmployeeId;
        $isDepartmentScope = $scope === 'department';
        $canManageEmployees = $wildcard || EmployeePermissionResolver::can($permissions, 'factor_assets.manage');
        $canEditEmployees = $canManageEmployees || $this->hasAnyHrmsPermission(array('users.edit', 'users.update'));
        $canViewAttendance = $isOwn
            || $isDepartmentScope
            || $wildcard
            || $this->hasAnyHrmsPermission(array(
                'attendance.view',
                'attendance.daily.view',
                'attendance.monthly.view',
                'attendance.daily.manage',
            ));
        $canViewAppraisal = $isOwn
            || $isDepartmentScope
            || $wildcard
            || $this->hasAnyHrmsPermission(array('appraisals.view', 'appraisals.manage'));
        $canViewCompensation = $isOwn
            || $wildcard
            || $this->hasAnyHrmsPermission(array('payroll.view', 'payroll.manage', 'payroll.salary.manage'));
        $canManageCompensation = $wildcard
            || $this->hasAnyHrmsPermission(array('payroll.manage', 'payroll.salary.manage'));
        $canViewIdentity = $canManageEmployees
            || $this->hasAnyHrmsPermission(array('users.identity.view'));
        $canViewDocuments = $isOwn
            || $canManageEmployees
            || $this->hasAnyHrmsPermission(array('users.documents.view'));
        $canViewBank = $isOwn
            || $canManageCompensation
            || $this->hasAnyHrmsPermission(array('payroll.bank.view'));
        $canViewAssets = $isOwn
            || $isDepartmentScope
            || $canManageEmployees
            || $this->hasAnyHrmsPermission(array('assets.view', 'employees.assets.view'));
        $canViewAudit = $canManageEmployees
            || $wildcard
            || $this->hasAnyHrmsPermission(array('users.audit.view', 'roles_permissions.audit.view'));
        $canStartMovement = $canEditEmployees
            || $this->hasAnyHrmsPermission(array('employees.movements.create', 'employees.movements.manage'));
        $canInitiateExit = $wildcard || $this->hasAnyHrmsPermission(array(
            'exit.cases.create',
            'exit.manage',
            'employees.exit.initiate',
        ));
        $canMessage = !$isOwn && ($wildcard || $this->hasAnyHrmsPermission(array('messages.send')));

        return array(
            'is_own_profile' => $isOwn,
            'can_view_personal' => $isOwn || $canManageEmployees,
            'can_view_contact' => $isOwn || $scope === 'all' || $isDepartmentScope,
            'can_view_attendance' => $canViewAttendance,
            'can_view_appraisal' => $canViewAppraisal,
            'can_view_compensation' => $canViewCompensation,
            'can_manage_compensation' => !$isOwn && $canManageCompensation,
            'can_view_bank' => $canViewBank,
            'can_change_bank' => $isOwn,
            'can_view_documents' => $canViewDocuments,
            'can_upload_documents' => $isOwn,
            'can_verify_documents' => !$isOwn && (
                $canManageEmployees
                || $this->hasAnyHrmsPermission(array('users.documents.verify'))
            ),
            'can_view_assets' => $canViewAssets,
            'can_view_identity_status' => $isOwn || $canViewIdentity,
            'can_view_identity' => !$isOwn && $canViewIdentity,
            'can_view_access' => $isOwn || $canManageEmployees,
            'can_view_audit' => !$isOwn && $canViewAudit,
            'can_request_profile_update' => $isOwn,
            'can_request_assignment_correction' => $isOwn,
            'can_edit_basic' => !$isOwn && $canEditEmployees,
            'can_start_movement' => !$isOwn && $canStartMovement,
            'can_initiate_exit' => !$isOwn && $canInitiateExit,
            'can_message' => $canMessage,
            'can_record_manual_attendance' => $wildcard || $this->hasAnyHrmsPermission(array(
                'attendance.manual_mark',
                'attendance.manual.manage',
            )),
        );
    }

    private function getDepartmentsPayload(int $brandId): array
    {
        if (method_exists($this->employeeModel, "getDepartmentsPageData")) {
            $payload = $this->employeeModel->getDepartmentsPageData($brandId);
        } else {
            $payload = [
                "departments"      => [],
                "totalDepartments" => 0,
                "totalEmployees"   => $this->employeeModel->getTotalEmployees($brandId),
                "activeShifts"     => 0,
                "avgHeadcount"     => 0,
                "departmentMeta"   => [],
            ];
        }

        $payload = $this->enrichDepartmentsPayload($brandId, $payload);
        $payload["branchesRaw"] = $this->employeeModel->getBranchesRaw($brandId);
        $payload["managerUsersRaw"] = $this->getManagerUsersRaw($brandId);
        $payload["departmentCreateUrl"] = $this->routeUrl("hrms/admin/departments/store");
        $payload["departmentUpdateUrl"] = $this->routeUrl("hrms/admin/departments/update/{id}");
        $payload["departmentDeleteUrl"] = $this->routeUrl("hrms/admin/departments/delete/{id}");

        return $payload;
    }

    private function getDesignationsPayload(int $brandId): array
    {
        if (method_exists($this->employeeModel, "getDesignationsPageData")) {
            $payload = $this->employeeModel->getDesignationsPageData($brandId);
        } else {
            $payload = [
                "designations"      => [],
                "totalDesignations" => $this->employeeModel->getDesignationsCount($brandId),
                "designationMeta"   => [],
            ];
        }

        $payload = $this->enrichDesignationsPayload($brandId, $payload);
        $payload["departmentsRaw"] = $this->employeeModel->getDepartmentsRaw($brandId);
        $payload["designationsRaw"] = $this->employeeModel->getDesignationsRaw($brandId);
        $payload["designationCreateUrl"] = $this->routeUrl("hrms/admin/designations/store");
        $payload["designationUpdateUrl"] = $this->routeUrl("hrms/admin/designations/update/{id}");
        $payload["designationDeleteUrl"] = $this->routeUrl("hrms/admin/designations/delete/{id}");

        return $payload;
    }

    private function getHeadcountPlanPayload(int $brandId): array
    {
        $payload = method_exists($this->employeeModel, "getHeadcountPlanPageData")
            ? $this->employeeModel->getHeadcountPlanPageData($brandId)
            : array("plans" => array(), "coverage" => array("summary" => array(), "rows" => array()), "lookups" => array());

        $payload["headcountDataUrl"] = $this->routeUrl("hrms/admin/headcount-plan/data");
        $payload["headcountSaveUrl"] = $this->routeUrl("hrms/admin/headcount-plan/save");
        $payload["headcountStatusUrl"] = $this->routeUrl("hrms/admin/headcount-plan/status");

        return $payload;
    }

    private function getBranchesPayload(int $brandId): array
    {
        return [
            "branches"      => method_exists($this->employeeModel, "getBranchesRaw")
                ? $this->employeeModel->getBranchesRaw($brandId)
                : [],
            "totalBranches" => $this->employeeModel->getBranchesCount($brandId),
        ];
    }

    private function getRequestData(): array
    {
        $data = $this->request->getPost();

        if (is_array($data) && !empty($data)) {
            return $data;
        }

        $json = $this->request->getJSON(true);

        if (is_array($json)) {
            return $json;
        }

        return [];
    }

    private function getPostedId(array $data, array $keys = ["id"]): int
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && (int) $data[$key] > 0) {
                return (int) $data[$key];
            }
        }

        return 0;
    }

    private function validateEmployeePayload(array $data, bool $isUpdate): ?string
    {
        $firstName = trim((string) ($data["first_name"] ?? ""));
        $workEmail = trim((string) ($data["work_email"] ?? ""));
        $personalEmail = trim((string) ($data["personal_email"] ?? ""));

        if ($firstName === "") {
            return "First name is required. Verify the eFactor user or enter the employee first name.";
        }

        if (!$isUpdate) {
            $factorUserId = (int) ($data["factor_user_id"] ?? 0);
            if ($factorUserId <= 0) {
                return "Please verify an existing eFactor user before saving the employee.";
            }
            if ((int) ($data["branch_id"] ?? 0) <= 0) {
                return "Branch is required.";
            }
            if ((int) ($data["department_id"] ?? 0) <= 0) {
                return "Department is required.";
            }
            if ((int) ($data["designation_id"] ?? 0) <= 0) {
                return "Designation is required.";
            }
            if (trim((string) ($data["joining_date"] ?? "")) === "") {
                return "Joining date is required.";
            }
        }

        if ($workEmail !== "" && !filter_var($workEmail, FILTER_VALIDATE_EMAIL)) {
            return "Work email is invalid.";
        }

        if ($personalEmail !== "" && !filter_var($personalEmail, FILTER_VALIDATE_EMAIL)) {
            return "Personal email is invalid.";
        }

        $efactorEmail = trim((string) ($data["efactor_email"] ?? ""));
        if ($efactorEmail !== "" && !filter_var($efactorEmail, FILTER_VALIDATE_EMAIL)) {
            return "eFactor email is invalid.";
        }

        return null;
    }

    private function validateDepartmentPayload(array $data, bool $isUpdate): ?string
    {
        $name = trim((string) ($data["department_name"] ?? ""));

        if ($name === "") {
            return "Department name is required.";
        }

        return null;
    }

    private function validateDesignationPayload(array $data, bool $isUpdate): ?string
    {
        $name = trim((string) ($data["designation_name"] ?? ""));
        $departmentId = (int) ($data["department_id"] ?? 0);

        if ($name === "") {
            return "Designation name is required.";
        }

        if ($departmentId <= 0) {
            return "Department is required for designation.";
        }

        return null;
    }


    private function hardDeleteEmployeeDirect(int $brandId, int $employeeId): bool
    {
        /*
         * Hard delete is intentionally separate from deactivateEmployee().
         * It removes only employees scoped to the active HRMS brand.
         * Related role mappings are cleaned first when the table exists.
         */
        $roleStmt = $this->dbPrepareExecute(
            "DELETE FROM hrms_user_roles WHERE user_id = ?",
            [$employeeId]
        );

        if ($roleStmt) {
            $roleStmt->close();
        }

        $stmt = $this->dbPrepareExecute(
            "DELETE FROM hrms_users WHERE id = ? AND brand_id = ? AND user_type = 'employee'",
            [$employeeId, $brandId]
        );

        if (!$stmt) {
            return false;
        }

        $affectedRows = (int) $stmt->affected_rows;
        $stmt->close();

        return $affectedRows > 0;
    }

    private function insertDepartmentDirect(int $brandId, array $data): int
    {
        return $this->dbInsert("hrms_departments", [
            "brand_id"         => $brandId,
            "branch_id"        => $this->intOrNull($data["branch_id"] ?? null),
            "department_name"  => $this->cleanString($data["department_name"] ?? ""),
            "department_code"  => $this->nullIfEmpty($data["department_code"] ?? null),
            "manager_user_id"  => $this->intOrNull($data["manager_user_id"] ?? null),
            "description"      => $this->nullIfEmpty($data["description"] ?? null),
            "status"           => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "created_at"       => $this->now(),
            "updated_at"       => $this->now(),
        ]);
    }

    private function updateDepartmentDirect(int $brandId, int $departmentId, array $data): bool
    {
        return $this->dbUpdate("hrms_departments", [
            "branch_id"        => $this->intOrNull($data["branch_id"] ?? null),
            "department_name"  => $this->cleanString($data["department_name"] ?? ""),
            "department_code"  => $this->nullIfEmpty($data["department_code"] ?? null),
            "manager_user_id"  => $this->intOrNull($data["manager_user_id"] ?? null),
            "description"      => $this->nullIfEmpty($data["description"] ?? null),
            "status"           => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "updated_at"       => $this->now(),
        ], [
            "id"       => $departmentId,
            "brand_id" => $brandId,
        ]);
    }

    private function softDeleteDepartmentDirect(int $brandId, int $departmentId): bool
    {
        return $this->dbUpdate("hrms_departments", [
            "status"     => "inactive",
            "updated_at" => $this->now(),
        ], [
            "id"       => $departmentId,
            "brand_id" => $brandId,
        ]);
    }

    private function insertDesignationDirect(int $brandId, array $data): int
    {
        return $this->dbInsert("hrms_designations", [
            "brand_id"                  => $brandId,
            "department_id"             => (int) ($data["department_id"] ?? 0),
            "reports_to_designation_id" => $this->intOrNull($data["reports_to_designation_id"] ?? null),
            "designation_name"          => $this->cleanString($data["designation_name"] ?? ""),
            "designation_code"          => $this->nullIfEmpty($data["designation_code"] ?? null),
            "pay_grade"                 => $this->nullIfEmpty($data["pay_grade"] ?? null),
            "level_name"                => $this->nullIfEmpty($data["level_name"] ?? null),
            "description"               => $this->nullIfEmpty($data["description"] ?? null),
            "status"                    => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "created_at"                => $this->now(),
            "updated_at"                => $this->now(),
        ]);
    }

    private function updateDesignationDirect(int $brandId, int $designationId, array $data): bool
    {
        return $this->dbUpdate("hrms_designations", [
            "department_id"             => (int) ($data["department_id"] ?? 0),
            "reports_to_designation_id" => $this->intOrNull($data["reports_to_designation_id"] ?? null),
            "designation_name"          => $this->cleanString($data["designation_name"] ?? ""),
            "designation_code"          => $this->nullIfEmpty($data["designation_code"] ?? null),
            "pay_grade"                 => $this->nullIfEmpty($data["pay_grade"] ?? null),
            "level_name"                => $this->nullIfEmpty($data["level_name"] ?? null),
            "description"               => $this->nullIfEmpty($data["description"] ?? null),
            "status"                    => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "updated_at"                => $this->now(),
        ], [
            "id"       => $designationId,
            "brand_id" => $brandId,
        ]);
    }

    private function softDeleteDesignationDirect(int $brandId, int $designationId): bool
    {
        return $this->dbUpdate("hrms_designations", [
            "status"     => "inactive",
            "updated_at" => $this->now(),
        ], [
            "id"       => $designationId,
            "brand_id" => $brandId,
        ]);
    }

    private function enrichEmployeePayload(int $brandId, array $payload): array
    {
        if (empty($payload["employees"]) || !is_array($payload["employees"])) {
            return $payload;
        }

        $rows = $this->dbFetchAll(
            "SELECT id, employee_code, first_name, last_name, display_name, work_email, personal_email, mobile, branch_id, department_id, designation_id, joining_date, employment_type, status, can_login FROM hrms_users WHERE brand_id = ? AND user_type = 'employee'",
            [$brandId]
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) ($row["id"] ?? 0)] = $row;
        }

        foreach ($payload["employees"] as $index => $employee) {
            $dbId = (int) ($employee["db_id"] ?? ($employee["employee_id"] ?? 0));

            if ($dbId > 0 && isset($map[$dbId])) {
                $row = $map[$dbId];
                $payload["employees"][$index]["employee_id"] = $dbId;
                $payload["employees"][$index]["branch_id"] = (int) ($row["branch_id"] ?? 0);
                $payload["employees"][$index]["department_id"] = (int) ($row["department_id"] ?? 0);
                $payload["employees"][$index]["designation_id"] = (int) ($row["designation_id"] ?? 0);
                $payload["employees"][$index]["first_name"] = (string) ($row["first_name"] ?? "");
                $payload["employees"][$index]["last_name"] = (string) ($row["last_name"] ?? "");
                $payload["employees"][$index]["work_email"] = (string) ($row["work_email"] ?? "");
                $payload["employees"][$index]["personal_email"] = (string) ($row["personal_email"] ?? "");
                $payload["employees"][$index]["mobile"] = (string) ($row["mobile"] ?? "");
                $payload["employees"][$index]["phone"] = (string) ($row["mobile"] ?? ($employee["phone"] ?? ""));
                $payload["employees"][$index]["employee_code"] = (string) ($row["employee_code"] ?? ($employee["id"] ?? ""));
                $payload["employees"][$index]["joining_date"] = (string) ($row["joining_date"] ?? "");
                $payload["employees"][$index]["employment_type"] = (string) ($row["employment_type"] ?? "full_time");
                $payload["employees"][$index]["raw_status"] = (string) ($row["status"] ?? "active");
                $payload["employees"][$index]["can_login"] = (int) ($row["can_login"] ?? 0);
            }
        }

        return $payload;
    }

    private function enrichDepartmentsPayload(int $brandId, array $payload): array
    {
        if (empty($payload["departments"]) || !is_array($payload["departments"])) {
            return $payload;
        }

        $rows = $this->dbFetchAll(
            "SELECT id, branch_id, manager_user_id, department_name, department_code, description, status FROM hrms_departments WHERE brand_id = ?",
            [$brandId]
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) ($row["id"] ?? 0)] = $row;
        }

        foreach ($payload["departments"] as $index => $department) {
            $id = (int) ($department["id"] ?? 0);

            if ($id > 0 && isset($map[$id])) {
                $row = $map[$id];
                $payload["departments"][$index]["branch_id"] = (int) ($row["branch_id"] ?? 0);
                $payload["departments"][$index]["manager_user_id"] = (int) ($row["manager_user_id"] ?? 0);
                $payload["departments"][$index]["department_name"] = (string) ($row["department_name"] ?? "");
                $payload["departments"][$index]["department_code"] = (string) ($row["department_code"] ?? "");
                $payload["departments"][$index]["description"] = (string) ($row["description"] ?? "");
                $payload["departments"][$index]["status"] = ucfirst((string) ($row["status"] ?? "active"));
            }
        }

        return $payload;
    }

    private function enrichDesignationsPayload(int $brandId, array $payload): array
    {
        if (empty($payload["designations"]) || !is_array($payload["designations"])) {
            return $payload;
        }

        $rows = $this->dbFetchAll(
            "SELECT id, department_id, reports_to_designation_id, designation_name, designation_code, pay_grade, level_name, description, status FROM hrms_designations WHERE brand_id = ?",
            [$brandId]
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) ($row["id"] ?? 0)] = $row;
        }

        foreach ($payload["designations"] as $index => $designation) {
            $id = (int) ($designation["id"] ?? 0);

            if ($id > 0 && isset($map[$id])) {
                $row = $map[$id];
                $payload["designations"][$index]["department_id"] = (int) ($row["department_id"] ?? 0);
                $payload["designations"][$index]["reports_to_designation_id"] = (int) ($row["reports_to_designation_id"] ?? 0);
                $payload["designations"][$index]["designation_name"] = (string) ($row["designation_name"] ?? "");
                $payload["designations"][$index]["designation_code"] = (string) ($row["designation_code"] ?? "");
                $payload["designations"][$index]["pay_grade"] = (string) ($row["pay_grade"] ?? "");
                $payload["designations"][$index]["level_name"] = (string) ($row["level_name"] ?? "");
                $payload["designations"][$index]["description"] = (string) ($row["description"] ?? "");
                $payload["designations"][$index]["status"] = ucfirst((string) ($row["status"] ?? "active"));
            }
        }

        return $payload;
    }

    private function getManagerUsersRaw(int $brandId): array
    {
        return $this->dbFetchAll(
            "SELECT id, display_name, employee_code, work_email, user_type FROM hrms_users WHERE brand_id = ? AND status = 'active' AND user_type IN ('admin', 'hr', 'manager', 'employee') ORDER BY display_name ASC LIMIT 250",
            [$brandId]
        );
    }

    private function guardHrmsRequest(string $module, string $action)
    {
        if (method_exists($this, "requireHrmsLogin")) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }

        if ($loginError && $loginError !== true) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission($module, $action);

        if ($permissionError) {
            return $permissionError;
        }

        return null;
    }

    private function guardFactorAssetRequest()
    {
        if (method_exists($this, 'requireHrmsLogin')) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }

        if ($loginError && $loginError !== true) {
            return $loginError;
        }

        if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), 'factor_assets.manage')) {
            return $this->hrmsJsonError('You do not have permission for this employee action.', 403);
        }

        return null;
    }

    private function guardFactorAssetTarget(int $factorUserId)
    {
        try {
            $access = $this->factorAssetAccess->authorize(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $factorUserId
            );
            if (!empty($access['allowed'])) {
                return null;
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor asset authorization failed: ' . $e->getMessage());
        }

        return $this->hrmsJsonError('Employee asset record was not found in the current brand.', 404);
    }

    /**
     * A route-bound Factor id may not be replaced by a form/query id.
     *
     * @param array $data
     * @return array{valid:bool,factor_user_id:int}
     */
    private function resolveFactorUserId(int $routeFactorUserId, array $data): array
    {
        $payloadFactorUserId = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0));
        $queryFactorUserId = (int) ($this->request->getGet('factor_user_id') ?? 0);

        if ($routeFactorUserId > 0) {
            if (($payloadFactorUserId > 0 && $payloadFactorUserId !== $routeFactorUserId)
                || ($queryFactorUserId > 0 && $queryFactorUserId !== $routeFactorUserId)) {
                return array('valid' => false, 'factor_user_id' => 0);
            }
            return array('valid' => true, 'factor_user_id' => $routeFactorUserId);
        }

        if ($payloadFactorUserId > 0 && $queryFactorUserId > 0 && $payloadFactorUserId !== $queryFactorUserId) {
            return array('valid' => false, 'factor_user_id' => 0);
        }

        $factorUserId = $payloadFactorUserId > 0 ? $payloadFactorUserId : $queryFactorUserId;
        return array('valid' => $factorUserId > 0, 'factor_user_id' => $factorUserId);
    }

    private function respondSuccess(array $data, string $message, string $page)
    {
        if ($this->wantsJsonResponse()) {
            return $this->hrmsJsonSuccess($data, $message);
        }

        if (function_exists("session")) {
            session()->setFlashdata("success", $message);
        }

        return redirect()->to($this->routeUrl("hrms/admin/page/" . $page));
    }

    private function respondFailure(string $message, int $statusCode, string $page)
    {
        if ($this->wantsJsonResponse()) {
            return $this->hrmsJsonError($message, $statusCode);
        }

        if (function_exists("session")) {
            session()->setFlashdata("error", $message);
        }

        return redirect()->back()->withInput();
    }

    private function wantsJsonResponse(): bool
    {
        $accept = strtolower((string) ($this->request->getHeaderLine("Accept") ?? ""));
        $contentType = strtolower((string) ($this->request->getHeaderLine("Content-Type") ?? ""));

        return $this->request->isAJAX()
            || strpos($accept, "application/json") !== false
            || strpos($contentType, "application/json") !== false;
    }

    private function routeUrl(string $path): string
    {
        return function_exists("site_url") ? site_url($path) : "/" . ltrim($path, "/");
    }

    private function normalizeSimpleStatus($status): string
    {
        $status = strtolower(trim((string) $status));

        if (!in_array($status, ["active", "inactive"], true)) {
            return "active";
        }

        return $status;
    }

    private function cleanString($value): string
    {
        return trim((string) $value);
    }

    private function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);

        return $value !== "" ? $value : null;
    }

    private function intOrNull($value): ?int
    {
        $value = trim((string) $value);

        if ($value === "" || (int) $value <= 0) {
            return null;
        }

        return (int) $value;
    }

    private function now(): string
    {
        return date("Y-m-d H:i:s");
    }

    private function dbConnection(): \mysqli
    {
        return HRMS_Database::connect();
    }

    private function dbFetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->dbPrepareExecute($sql, $params);

        if (!$stmt) {
            return [];
        }

        $rows = $this->dbFetchStatementRows($stmt);
        $stmt->close();

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dbFetchStatementRows(\mysqli_stmt $stmt): array
    {
        if (method_exists($stmt, 'get_result')) {
            $result = @$stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);

                return is_array($rows) ? $rows : [];
            }
        }

        if (!$stmt->store_result()) {
            log_message('error', 'HRMS employee API store_result failed: ' . $stmt->error);

            return [];
        }

        $meta = $stmt->result_metadata();
        if (!$meta) {
            return [];
        }

        $fields = [];
        $row = [];
        $bind = [];

        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
            $row[$field->name] = null;
            $bind[] = &$row[$field->name];
        }

        $meta->free();

        if (empty($fields)) {
            return [];
        }

        call_user_func_array([$stmt, 'bind_result'], $bind);

        $rows = [];
        while ($stmt->fetch()) {
            $copy = [];
            foreach ($fields as $field) {
                $copy[$field] = $row[$field];
            }
            $rows[] = $copy;
        }

        return $rows;
    }

    private function dbInsert(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), "?");
        $sql = "INSERT INTO {$table} (`" . implode("`, `", $columns) . "`) VALUES (" . implode(", ", $placeholders) . ")";
        $stmt = $this->dbPrepareExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->dbConnection()->insert_id;
        $stmt->close();

        return $insertId;
    }

    private function dbUpdate(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = [];

        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = [];

        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(", ", $setParts) . " WHERE " . implode(" AND ", $whereParts);
        $stmt = $this->dbPrepareExecute($sql, array_merge(array_values($data), array_values($where)));

        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    private function dbPrepareExecute(string $sql, array $params = [])
    {
        $db = $this->dbConnection();
        $stmt = $db->prepare($sql);

        if (!$stmt) {
            log_message("error", "HRMS SQL prepare failed: " . $db->error . " SQL: " . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->paramTypes($params);
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            log_message("error", "HRMS SQL execute failed: " . $stmt->error . " SQL: " . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    private function paramTypes(array $params): string
    {
        $types = "";

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= "i";
            } elseif (is_float($param)) {
                $types .= "d";
            } else {
                $types .= "s";
            }
        }

        return $types;
    }
}

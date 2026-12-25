<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSEmployeeDirectoryModel;
use App\Models\HRMS\HRMSEmployeeRecordModel;
use App\Models\HRMS\HRMSOrganizationModel;
use App\Models\HRMS\HRMSPayrollModel;
use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\Employees\EmployeeFactorAssetAccessService;
use App\Services\HRMS\Employees\EmployeePermissionResolver;
use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\Employees\EmployeeInvitationMailService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\EmployeeAccessReverificationService;
use App\Services\HRMS\Employees\EmployeeBulkTransferService;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\HRMSStorageService;
use Config\HRMS_Database;

class HRMSEmployeesApiController extends HRMSBaseController
{
    protected HRMSEmployeeModel $employeeModel;

    /** @var HRMSEmployeeDirectoryModel */
    protected $employeeDirectoryModel;

    /** @var HRMSEmployeeRecordModel */
    protected $employeeRecordModel;

    /** @var HRMSOrganizationModel */
    protected $organizationModel;

    /** @var HRMSPayrollModel */
    protected $payrollModel;

    protected HrCaseModel $hrCaseModel;

    /** @var EmployeeProfileService */
    protected $profileService;

    /** @var EmployeeFactorAssetAccessService */
    protected $factorAssetAccess;

    /** @var EmployeeInvitationMailService */
    protected $invitationMail;

    /** @var EmployeeDigitalAccessService */
    protected $digitalAccess;

    /** @var string Controller-side payload step, for failure reporting only. */
    private $employeeStep = '';

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = new HRMSEmployeeModel();
        $this->employeeDirectoryModel = new HRMSEmployeeDirectoryModel();
        $this->employeeRecordModel = new HRMSEmployeeRecordModel();
        $this->organizationModel = new HRMSOrganizationModel();
        $this->payrollModel = new HRMSPayrollModel();
        $this->hrCaseModel = new HrCaseModel();
        $this->profileService = new EmployeeProfileService($this->employeeModel);
        $this->factorAssetAccess = new EmployeeFactorAssetAccessService();
        $this->invitationMail = new EmployeeInvitationMailService();
        $this->digitalAccess = new EmployeeDigitalAccessService();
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
            "department-details",
            "designations",
            "designation-details",
            "branches",
            "headcount-plan",
        ];

        if (!in_array($page, $allowedPages, true)) {
            return $this->hrmsHtmlError("Employee module page not found: " . $page, 404);
        }

        $permissionMap = [
            "employee-list"    => ["users", "view"],
            "employee-details" => ["users", "view"],
            "departments"         => ["departments", "view"],
            "department-details"  => ["departments", "view"],
            "designations"        => ["designations", "view"],
            "designation-details" => ["designations", "view"],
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
            $activePage = $page;
            if ($page === 'department-details') {
                $activePage = 'departments';
            } elseif ($page === 'designation-details') {
                $activePage = 'designations';
            }
            $viewData = $this->getHrmsBaseViewData(array_merge([
                "page_title"  => ucwords(str_replace("-", " ", $page)),
                "active_page" => $activePage,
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

    public function department_details()
    {
        return $this->page("department-details");
    }

    public function designations()
    {
        return $this->page("designations");
    }

    public function designation_details()
    {
        return $this->page("designation-details");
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

    /**
     * Header quick search. Searches the employee directory inside the caller's branch scope and
     * returns the HRMS employee id that the employee record opens by.
     */
    public function employeeQuickSearch()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $permissionError = $this->requireAnyHrmsPermission(
            array('users.view', 'users.manage'),
            'You do not have permission to search employees.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $scope = $this->resolveDirectoryBranchScope($brandId);
            $rows = $this->employeeDirectoryModel->quickSearch(
                $brandId,
                (string) $this->request->getGet('q'),
                $scope['authorized_branch_ids'],
                8
            );
            $users = array();
            foreach ($rows as $row) {
                $users[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'employee_code' => (string) ($row['employee_code'] ?? ''),
                    'display_name' => (string) ($row['display_name'] ?? ''),
                    'work_email' => (string) ($row['work_email'] ?? ''),
                    'mobile' => (string) ($row['mobile'] ?? ''),
                    'status' => (string) ($row['status'] ?? ''),
                    'department_name' => (string) ($row['department_name'] ?? ''),
                    'designation_name' => (string) ($row['designation_name'] ?? ''),
                );
            }
            return $this->hrmsJsonSuccess(array('users' => $users), 'Employees found.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee quick search failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to search employees.', 500);
        }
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
        $guard = $this->guardEmployeeDebugEndpoint();
        if ($guard) {
            return $guard;
        }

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
        $guard = $this->guardEmployeeDebugEndpoint();
        if ($guard) {
            return $guard;
        }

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

    private function employeeCreateRequestId(array $data): string
    {
        $requestId = trim((string) ($data['create_request_id'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $requestId)) {
            return '';
        }

        return $requestId;
    }

    private function recalledEmployeeCreate($brandId, string $requestId): ?array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId === '' || !function_exists('session')) {
            return null;
        }
        $bag = session()->get('hrms_employee_create_requests');
        if (!is_array($bag)) {
            return null;
        }
        $row = $bag[$brandId . ':' . $requestId] ?? null;
        if (!is_array($row) || (int) ($row['employee_id'] ?? 0) <= 0) {
            return null;
        }

        return $row;
    }

    private function rememberEmployeeCreate($brandId, string $requestId, array $payload): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId === '' || !function_exists('session')) {
            return;
        }
        $bag = session()->get('hrms_employee_create_requests');
        if (!is_array($bag)) {
            $bag = array();
        }
        $bag[$brandId . ':' . $requestId] = $payload;
        if (count($bag) > 30) {
            $bag = array_slice($bag, -30, null, true);
        }
        session()->set('hrms_employee_create_requests', $bag);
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
        $requestId = $this->employeeCreateRequestId($data);
        $recalled = $this->recalledEmployeeCreate($brandId, $requestId);
        if ($recalled !== null) {
            return $this->respondSuccess($recalled, 'This employee was already created.', "employee-list");
        }

        $data = $this->normalizeAdditionalBranchIds($data);
        unset($data['additional_branch_ids']);
        // Company authority is the authenticated HRMS context — never the client payload.
        unset($data['brand_id'], $data['hrms_brand_id'], $data['company_id']);
        $contextBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($this->getHrmsContext()['branch_id'] ?? '');
        if ($brandId === '' || $contextBranch === '') {
            return $this->respondFailure('Choose an authorized Factor company and branch before adding an employee.', 403, 'employee-list');
        }
        $postedBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '');
        if ($postedBranch === '' && $contextBranch !== '') {
            $data['branch_id'] = $contextBranch;
            $postedBranch = $contextBranch;
        }
        if ($postedBranch !== '') {
            $branchOk = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->branchStatus($brandId, $postedBranch);
            if (empty($branchOk['active'])) {
                return $this->respondFailure('Branch must be active and belong to the current company.', 422, 'employee-list');
            }
            $data['branch_id'] = $postedBranch;
        }

        try {
            $this->assertAuthorizedEmployeeBranchPayload($brandId, $createdBy, $data);
        } catch (\DomainException $scopeError) {
            return $this->respondFailure($scopeError->getMessage(), 403, 'employee-list');
        }

        // Thin delegate → EmployeeProfileService (single implementation path).
            $result = $this->profileService->createEmployee(
                $brandId,
                $data,
                $createdBy,
                array('require_verified_identity' => false, 'workflow' => 'manual_directory')
            );
            if (empty($result['success'])) {
                return $this->respondFailure((string) ($result['message'] ?? 'Unable to create employee.'), 422, "employee-list");
            }

            $employeeId = (int) $result['employee_id'];
            if (empty($result['created'])) {
                $existingPayload = array(
                    "employee_id" => $employeeId,
                    "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
                    "factor_user_id" => (int) ($result['factor_user_id'] ?? 0),
                    "identity_status" => (string) ($result['identity_status'] ?? 'unverified'),
                    "hrms_access_status" => 'no_access',
                    "invitation_status" => '',
                    "invitation_warning" => '',
                    "created" => false,
                );
                return $this->respondSuccess($existingPayload, (string) ($result['message'] ?? 'This employee was already created.'), "employee-list");
            }
            $digitalMode = strtolower(trim((string) ($data['digital_access_mode'] ?? 'none')));
            $accessStatus = 'no_access';
            $invitationStatus = '';
            $postCreateWarning = '';
            if ($digitalMode === 'invite') {
                $email = strtolower(trim((string) ($data['work_email'] ?? '')));
                $mobile = trim((string) ($data['mobile'] ?? ''));
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) preg_replace('/\D+/', '', $mobile)) < 8) {
                    $invitationStatus = 'not_sent';
                    $postCreateWarning = ' Registration invitation was not sent because a valid email and mobile number are required.';
                } else {
                    $mail = $this->invitationMail->send($email, trim((string) (($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''))));
                    if (empty($mail['success'])) {
                        $invitationStatus = 'delivery_failed';
                        $postCreateWarning = ' Registration invitation could not be delivered; resend it from Employee Details.';
                    } else {
                        $this->digitalAccess->recordInvitation($brandId, $employeeId, $email, $createdBy);
                        $invitationStatus = 'sent';
                    }
                }
            } elseif ($digitalMode === 'link' && !empty($data['enable_hrms_access'])) {
                try {
                    $access = $this->digitalAccess->setAccess($brandId, $employeeId, 'employee', $createdBy);
                    $accessStatus = (string) ($access['hrms_access_status'] ?? 'employee_self_service');
                } catch (\DomainException $accessError) {
                    $accessStatus = 'no_access';
                    $postCreateWarning = ' Employee was created. Access was not enabled: ' . $accessError->getMessage();
                } catch (\InvalidArgumentException $accessError) {
                    $accessStatus = 'no_access';
                    $postCreateWarning = ' Employee was created. Access was not enabled: ' . $accessError->getMessage();
                } catch (\Throwable $accessError) {
                    $accessStatus = 'no_access';
                    $reference = $accessError instanceof \App\Services\HRMS\Employees\EmployeeAccessProvisionException
                        ? $accessError->reference() : '';
                    $postCreateWarning = ' Employee was created, but access could not be saved.'
                        . ($reference !== '' ? ' Reference ' . $reference . '.' : ' Open the employee and use Save & Enable Access.');
                }
            }

            $this->factorAssetAccess->clearGrant(
                $brandId,
                $createdBy,
                (int) ($result['factor_user_id'] ?? ($data['factor_user_id'] ?? 0))
            );

            // Attendance is a separate database. Failure must not roll back HRMS
            // Employee Master creation. A retry is available on Employee Photo.
            $attendanceRegistration = array('status' => 'unconfigured', 'registered' => false);
            if (\Config\Attendance_Database::enabled()) {
                try {
                    $attendanceRegistration = (new \App\Services\HRMS\Attendance\AttendanceEmployeeRegistry())
                        ->register((string) $brandId, (int) $employeeId);
                } catch (\Throwable $attendanceError) {
                    log_message('error', 'HRMS new employee Attendance registration pending: ' . $attendanceError->getMessage());
                    $attendanceRegistration = array('status' => 'pending', 'registered' => false);
                    $postCreateWarning .= ' Attendance registration is pending; retry from the Employee Photo tab.';
                }
            }

            $payload = [
                "employee_id" => $employeeId,
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
                "factor_user_id" => (int) ($result['factor_user_id'] ?? 0),
                "identity_status" => (string) ($result['identity_status'] ?? 'unverified'),
                "hrms_access_status" => $accessStatus,
                "invitation_status" => $invitationStatus,
                "invitation_warning" => $postCreateWarning !== '' ? trim($postCreateWarning) : '',
                "attendance_registration" => $attendanceRegistration,
                "created" => true,
            ];
            if ($requestId !== '') {
                $this->rememberEmployeeCreate($brandId, $requestId, $payload);
            }

            // Legacy contract: employee_id. Additive erp_user_id for new clients.
            return $this->respondSuccess($payload, (string) ($result['message'] ?? "Employee created successfully.") . $postCreateWarning, "employee-list");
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
            $employeeId = $this->getPostedId($data, array("id", "employee_id"));
            $brandId = $this->getHrmsBrandId();
            $actorEmployeeId = $this->getHrmsUserId();

            // Previewing a match for an existing employee is part of the
            // privileged relink workflow. Directory creators may verify a
            // prospective employee, but cannot inspect/link arbitrary records.
            if (
                $employeeId > 0
                && !EmployeePermissionResolver::can($this->getHrmsPermissions(), 'identity.relink')
            ) {
                return $this->hrmsJsonError('You do not have permission to link employee identities.', 403);
            }

            if ($employeeId > 0) {
                $target = $this->digitalAccess->employee($brandId, $employeeId);
                if (!$target) return $this->hrmsJsonError('Employee not found in this company.', 404);
                if ($employeeId === $actorEmployeeId || !$this->targetBranchIsAssigned($this->getHrmsContext(), $target)) {
                    return $this->hrmsJsonError('That employee is outside your permitted identity-link scope.', 403);
                }
            }
            $email = trim((string) ($data['efactor_email'] ?? ($data['email'] ?? ($data['work_email'] ?? ''))));
            $mobile = trim((string) ($data['efactor_mobile'] ?? ($data['mobile'] ?? '')));

            /* Any one identifier can resolve a unique canonical user. When
             * several are provided, the model requires one common match. */
            $result = $this->profileService->verifyEfactorUser($brandId, array_merge($data, array(
                'efactor_email' => $email,
                'efactor_mobile' => $mobile,
            )), $employeeId);

            if (empty($result['found'])) {
                $reason = (string) ($result['reason'] ?? 'not_found');
                $status = in_array($reason, array('identifier_conflict', 'ambiguous_match'), true)
                    ? 409
                    : (in_array($reason, array('missing_identifier', 'invalid_identifier'), true)
                        ? 422
                        : (in_array($reason, array('lookup_unavailable', 'unexpected'), true) ? 500 : 404));
                $errorData = array(
                    'can_invite' => $status === 404,
                    'reason' => $reason,
                );
                if (!empty($result['reference'])) {
                    $errorData['reference'] = (string) $result['reference'];
                }
                if (!empty($result['debug']) && is_array($result['debug'])) {
                    $errorData['debug'] = $result['debug'];
                }
                return $this->hrmsJsonError(
                    (string) ($result['message'] ?? 'No matching eFactor user found.'),
                    $status,
                    $errorData
                );
            }

            if (!empty($result['duplicate'])) {
                return $this->hrmsJsonError(
                    (string) ($result['duplicate_employee']['message'] ?? 'This eFactor account is already linked to another employee in this company.'),
                    409,
                    $result
                );
            }

            if (empty($result['usable'])) {
                return $this->hrmsJsonError(
                    'The matched eFactor identity is inactive or deleted.',
                    422,
                    $result
                );
            }

            $verifiedFactorUserId = (int) ($result['user']['id'] ?? 0);
            $result['account_state'] = 'found';
            $result['membership_state'] = 'unknown';
            $result['module_state'] = 'unknown';
            try {
                $factorApi = new \App\Services\HRMS\Authorization\FactorApiV1Client();
                $membership = $factorApi->companyMembership($verifiedFactorUserId, $brandId);
                $result['membership_state'] = !empty($membership['belongs']) ? 'active' : 'missing';
                $grantRows = $factorApi->listGrants($verifiedFactorUserId, $brandId);
                $hasHrmsGrant = false;
                foreach ((array) $grantRows as $grantRow) {
                    if (strtolower((string) ($grantRow['module_key'] ?? '')) === 'hrms'
                        && strtolower((string) ($grantRow['access_status'] ?? 'active')) === 'active') {
                        $hasHrmsGrant = true;
                        break;
                    }
                }
                $result['module_state'] = $hasHrmsGrant ? 'active' : 'missing';
            } catch (\Throwable $identityScopeError) {
                log_message('error', 'HRMS identity scope lookup failed: ' . $identityScopeError->getMessage());
                $result['membership_state'] = 'unavailable';
                $result['module_state'] = 'unavailable';
                $result['scope_message'] = 'Factor could not confirm company membership or module access. The account lookup itself succeeded.';
            }
            $currentLink = $this->factorAssetAccess->currentBrandLink($brandId, $verifiedFactorUserId);
            if (!empty($currentLink['ambiguous'])) {
                return $this->hrmsJsonError('This eFactor account has conflicting HRMS links. Review the existing records.', 409);
            }
            if (!empty($currentLink['id']) && ($employeeId <= 0 || (int) $currentLink['id'] !== $employeeId)) {
                if ($employeeId <= 0) {
                    return $this->hrmsJsonError('Create the employee without an identity, then use Link eFactor Account in Employee Details.', 409);
                }
                $relinkGuard = $this->guardEmployeeIdentityRelinkRequest();
                if ($relinkGuard) { return $relinkGuard; }
                if (!$this->employeeModel->canPreviewFormerOwnerTransfer($brandId, $employeeId, $verifiedFactorUserId, $actorEmployeeId)) {
                    return $this->hrmsJsonError('This account is already linked. A former Owner link can be released only after Factor confirms non-owner access and authorized branch management.', 409);
                }
                // No document/bank verification session grant while the old link exists.
                $result['former_owner_transfer'] = true;
                $result['message'] = 'Former system Owner link can be released when you save this verified identity.';
                return $this->hrmsJsonSuccess($result, $result['message']);
            }
            if (!$this->factorAssetAccess->grantVerifiedIdentity(
                $brandId,
                $actorEmployeeId,
                $verifiedFactorUserId,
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

    public function linkEfactorIdentity($employeeId = 0)
    {
        $guard = $this->guardEmployeeIdentityRelinkRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $employeeId = (int) $employeeId;
            if ($employeeId <= 0) {
                $employeeId = $this->getPostedId($data, array('id', 'employee_id'));
            }
            if ($employeeId <= 0) {
                return $this->hrmsJsonError('Invalid employee ID.', 422);
            }

            $brandId = $this->getHrmsBrandId();
            $actorEmployeeId = $this->getHrmsUserId();
            if ($employeeId > 0) {
                $target = $this->digitalAccess->employee($brandId, $employeeId);
                if (!$target) return $this->hrmsJsonError('Employee not found in this company.', 404);
                if ($employeeId === $actorEmployeeId || !$this->targetBranchIsAssigned($this->getHrmsContext(), $target)) {
                    return $this->hrmsJsonError('That employee is outside your permitted identity-link scope.', 403);
                }
            }
            $result = $this->profileService->linkEfactorIdentity(
                $brandId,
                $employeeId,
                $data,
                $actorEmployeeId
            );
            if (empty($result['success'])) {
                $message = (string) ($result['message'] ?? 'Unable to link eFactor identity.');
                return $this->hrmsJsonError(
                    $message,
                    stripos($message, 'already') !== false ? 409 : 422
                );
            }

            $this->factorAssetAccess->clearGrant(
                $brandId,
                $actorEmployeeId,
                (int) ($result['factor_user_id'] ?? 0)
            );

            return $this->hrmsJsonSuccess(array(
                'employee_id' => (int) ($result['employee_id'] ?? $employeeId),
                'erp_user_id' => (int) ($result['erp_user_id'] ?? 0),
                'factor_user_id' => (int) ($result['factor_user_id'] ?? 0),
                'grid_id' => $result['grid_id'] ?? null,
                'identity_status' => 'verified',
                'factor_verified_at' => (string) ($result['factor_verified_at'] ?? ''),
            ), (string) ($result['message'] ?? 'eFactor identity verified and linked successfully.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee identity link failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to link eFactor identity.', 500);
        }
    }

    public function sendEmployeeInvitation()
    {
        $guard = $this->guardEmployeeInvitationRequest();

        if ($guard) {
            return $guard;
        }
        if (!$this->isEmployeeDigitalAdmin()) {
            return $this->hrmsJsonError('You do not have permission to invite employee identities.', 403);
        }

        try {
            $data = $this->getRequestData();
            $brandId = $this->getHrmsBrandId();

            $employeeId = $this->getPostedId($data, array('id', 'employee_id'));
            $employee = $employeeId > 0 ? $this->digitalAccess->employee($brandId, $employeeId) : array();
            if (!$employee) {
                return $this->hrmsJsonError('Employee not found in this company.', 404);
            }
            if ((int) ($employee['factor_user_id'] ?? 0) > 0) {
                return $this->hrmsJsonError('This employee already has a linked eFactor identity.', 409);
            }
            if (!$this->digitalAccess->invitationStorageAvailable()) {
                return $this->hrmsJsonError('Employee invitation storage is not installed.', 503);
            }

            $email = strtolower(trim((string) (
                $data['efactor_email']
                ?? $data['email']
                ?? $data['work_email']
                ?? ''
            )));
            $mobile = trim((string) (
                $data['efactor_mobile']
                ?? $data['mobile']
                ?? ''
            ));
            $storedEmail = strtolower(trim((string) ($employee['work_email'] ?: ($employee['personal_email'] ?? ''))));
            $storedMobile = trim((string) ($employee['mobile'] ?? ''));
            if (($storedEmail === '' || $storedMobile === '') && !empty($data['confirm_save_invitation_contacts'])) {
                // Explicitly authorized convenience: save only missing employee contact fields.
                if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.update')) {
                    return $this->hrmsJsonError('You cannot update employee contact details. Ask an HRMS employee administrator to save them.', 403);
                }
                $employee = $this->digitalAccess->saveMissingInvitationContacts(
                    $brandId, $employeeId, $email, $mobile, $this->getHrmsUserId());
                $storedEmail = strtolower(trim((string) ($employee['work_email'] ?: ($employee['personal_email'] ?? ''))));
                $storedMobile = trim((string) ($employee['mobile'] ?? ''));
            }
            if ($storedEmail === '' || $storedMobile === '') {
                return $this->hrmsJsonError('Save an employee email and mobile number before inviting them.', 422);
            }
            if ($email !== $storedEmail || preg_replace('/\D+/', '', $mobile) !== preg_replace('/\D+/', '', $storedMobile)) {
                return $this->hrmsJsonError('Invitation contact must match the saved employee email and mobile number.', 422);
            }
            $firstName = trim((string) ($employee['first_name'] ?? ''));
            $lastName = trim((string) ($employee['last_name'] ?? ''));
            $displayName = trim((string) ($data['display_name'] ?? ($firstName . ' ' . $lastName)));

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $this->hrmsJsonError('Enter a valid employee email address.', 422);
            }

            $phoneDigits = preg_replace('/\D+/', '', $mobile);
            if ($mobile === '' || strlen((string) $phoneDigits) < 8) {
                return $this->hrmsJsonError(
                    'Enter the employee mobile number before sending the invitation. They must register with the same email and mobile number.',
                    422
                );
            }

            /*
             * Avoid inviting somebody who has already registered. In that case
             * HR should verify the existing account and continue onboarding.
             */
            $existing = $this->employeeModel->verifyEfactorUserByEmailMobile(
                $brandId,
                $email,
                $mobile,
                $employeeId
            );

            if (!empty($existing['found'])) {
                if (!empty($existing['duplicate'])) {
                    return $this->hrmsJsonError(
                        'This eFactor identity is already linked to another employee.',
                        409
                    );
                }

                $this->digitalAccess->markRegistered($brandId, $employeeId);

                return $this->hrmsJsonError(
                    'An eFactor account already exists for this email and mobile number. Click Verify Identity instead of sending an invitation.',
                    409,
                    array(
                        'account_exists' => true,
                    )
                );
            }

            if (!empty($existing['reason']) && (string) $existing['reason'] !== 'not_found') {
                return $this->hrmsJsonError(
                    (string) ($existing['message'] ?? 'Unable to validate the invitation identity.'),
                    in_array((string) $existing['reason'], array('identifier_conflict', 'ambiguous_match'), true) ? 409 : 422
                );
            }

            $mail = $this->invitationMail->send($email, $displayName);
            if (empty($mail['success'])) {
                return $this->hrmsJsonError(
                    (string) ($mail['message'] ?? 'Invitation email could not be delivered.'),
                    422
                );
            }

            $this->digitalAccess->recordInvitation($brandId, $employeeId, $email, $this->getHrmsUserId());

            return $this->hrmsJsonSuccess(
                array(
                    'employee_id' => $employeeId,
                    'email' => $email,
                    'apk_url' => (string) ($mail['apk_url'] ?? ''), // backward-compatible key
                    'app_url' => (string) ($mail['apk_url'] ?? ''),
                    'next_step' => 'After the employee registers or logs in, verify and link the same eFactor identity. Sending an invitation does not verify the employee.',
                ),
                (string) ($mail['message'] ?? 'Invitation sent successfully.')
            );
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee invitation failed: ' . $e->getMessage());

            return $this->hrmsJsonError(
                'Invitation email could not be delivered. Please try again.',
                500
            );
        }
    }

    public function employeeDigitalStatus($employeeId = 0)
    {
        $guard = $this->guardEmployeeAccessRequest();
        if ($guard) { return $guard; }
        if (!$this->isEmployeeDigitalAdmin()) {
            return $this->hrmsJsonError('You do not have permission to manage employee access.', 403);
        }
        $brandId = $this->getHrmsBrandId();
        $status = $this->digitalAccess->status($brandId, (int) $employeeId);
        return $status
            ? $this->hrmsJsonSuccess($status, 'Employee digital status loaded.')
            : $this->hrmsJsonError('Employee not found in this company.', 404);
    }

    /** Access verification. May store a missing GRID mapping. Never creates or reactivates grants. */
    public function checkEmployeeAccess($employeeId = 0)
    {
        $guard = $this->guardEmployeeAccessRequest();
        if ($guard) { return $guard; }
        if (!$this->isEmployeeDigitalAdmin()
            || !EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.update')) {
            return $this->hrmsJsonError('You cannot inspect employee access.', 403);
        }
        try {
            $target = $this->digitalAccess->employee($this->getHrmsBrandId(), (int)$employeeId);
            if (!$target) return $this->hrmsJsonError('Employee not found in this company.', 404);
            if (!$this->targetBranchIsAssigned($this->getHrmsContext(), $target)) return $this->hrmsJsonError('That employee is outside your branch scope.', 403);
            $result = (new EmployeeAccessReverificationService())->inspect(
                $this->getHrmsBrandId(), (int)$employeeId, $this->getHrmsUserId());
            $liveGrid = trim((string) ($result['grid_id'] ?? ''));
            $savedFactorId = (int) ($target['factor_user_id'] ?? 0);
            $identityState = (string) ($result['identity_account_state'] ?? '');
            if ($savedFactorId <= 0) {
                $result['grid_persist'] = 'unlinked';
            } elseif ($identityState === 'unavailable') {
                $result['grid_persist'] = 'unavailable';
            } elseif ($liveGrid === '') {
                $result['grid_persist'] = !empty($result['identity_verified']) ? 'not_assigned' : 'not_synchronized';
            } else {
                $saved = $this->employeeModel->fillVerifiedEmployeeGrid($this->getHrmsBrandId(), (int) $employeeId, $savedFactorId, $liveGrid);
                $result['grid_persist'] = (string) ($this->employeeModel->lastGridFillStatus ?: ($saved ? 'saved' : 'save_failed'));
                if (!$saved) {
                    unset($result['grid_id']);
                }
            }
            $permissions = $this->getHrmsPermissions();
            if ((int)$employeeId === $this->getHrmsUserId() || (!in_array('*', $permissions, true) && !EmployeePermissionResolver::can($permissions, 'factor_assets.manage') && !$this->hasAnyHrmsPermission(array('users.identity.view')))) {
                unset($result['grid_id']);
            }
            return $this->hrmsJsonSuccess($result, 'Access verification completed.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 404);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS access verification error: ' . get_class($e));
            return $this->hrmsJsonError('Unable to verify employee access right now.', 500);
        }
    }

    /** Explicit, preview-bound administrator-only reprovisioning. */
    public function repairEmployeeAccess($employeeId = 0)
    {
        $guard = $this->guardEmployeeIdentityRelinkRequest();
        if ($guard) return $guard;
        return $this->hrmsJsonError('Legacy access repair has been retired. Use Factor/Control Center for central access review.', 410);
    }

    public function repairLegacyEmployeeAccess($employeeId = 0)
    {
        $guard = $this->guardEmployeeIdentityRelinkRequest();
        if ($guard) return $guard;
        return $this->hrmsJsonError('Legacy access repair has been retired. Use Factor/Control Center for central access review.', 410);
    }

    public function setEmployeeAccess($employeeId = 0)
    {
        $diagnostics = new \App\Services\HRMS\Employees\EmployeeAccessDiagnostics();
        $guard = $this->guardEmployeeAccessRequest();
        if ($guard) { return $guard; }
        if (!$this->isEmployeeDigitalAdmin()) {
            return $this->hrmsJsonError('You do not have permission to manage employee access.', 403);
        }
        try {
            $data = $this->getRequestData();
            $level = strtolower(trim((string) ($data['access_level'] ?? '')));
            if (in_array($level, array('owner', 'admin', 'brand_admin', 'super_admin'), true)) {
                return $this->hrmsJsonError('Owner and Administrator access are not assigned from Employee Details.', 403);
            }
            $actorId = $this->getHrmsUserId();
            $brandId = $this->getHrmsBrandId();
            $employeeRow = $this->digitalAccess->employee($brandId, (int) $employeeId);
            if (!$employeeRow) {
                return $this->hrmsJsonError('Employee not found in this company.', 404);
            }
            if (!$this->targetBranchIsAssigned($this->getHrmsContext(), $employeeRow)) {
                return $this->hrmsJsonError('That employee is outside your branch scope.', 403);
            }
            $elevatedActor = $this->actorMayAssignAdditionalBranches($this->getHrmsContext());
            if ((int) $employeeId === $actorId && !$elevatedActor) {
                return $this->hrmsJsonError('You cannot change your own HRMS access.', 403);
            }
            $currentAccess = $this->digitalAccess->status($brandId, (int) $employeeId);
            $currentLevel = strtolower((string) ($currentAccess['access_level'] ?? 'employee'));
            if (!$elevatedActor && (
                in_array($level, array('hr', 'manager'), true)
                || in_array($currentLevel, array('hr', 'manager'), true)
            )) {
                return $this->hrmsJsonError('Only the company Owner can assign or change HR or Manager access.', 403);
            }
            // Normal authorization above is mandatory. No browser flag can enable this.
            $diagnostics = new \App\Services\HRMS\Employees\EmployeeAccessDiagnostics(
                \App\Services\HRMS\Employees\EmployeeAccessDiagnostics::allowed(
                    $this->getHrmsContext(), (int) ($this->login_user->id ?? 0),
                    (int) $employeeId, strtoupper($this->request->getMethod()), $level
                )
            );
            $diagnostics->complete(); // Request received, parsed and authenticated.
            $diagnostics->begin('admin_authorization');
            $diagnostics->complete(); // Both existing authorization guards passed.
            $diagnostics->begin('employee_lookup');
            $diagnostics->complete();
            $reinstate = !empty($data['reinstate']);
            if ($reinstate && ($level === 'none'
                || !hash_equals('reinstate_employee_access', (string) ($data['confirm_reinstate'] ?? '')))) {
                return $this->hrmsJsonError('Explicit confirmation is required to reinstate revoked access.', 422);
            }
            $onboard = $level !== 'none' && !empty($data['onboard_membership'])
                && (string)($data['confirm_membership']??'')==='onboard_employee_for_company';
            $grantConfirmed = $level !== 'none' && !empty($data['grant_hrms'])
                && hash_equals('approve_factor_hrms_grant', (string) ($data['confirm_hrms_grant'] ?? ''));
            $status = $this->digitalAccess->setAccess(
                $brandId, (int)$employeeId, $level, $this->getHrmsUserId(),
                $reinstate, $diagnostics, $onboard, $grantConfirmed
            );
            $message = $level === 'none'
                ? 'HRMS login disabled for this employee.'
                : (!empty($status['login_enabled'])
                    ? 'Login Enabled. HRMS access is active for this employee.'
                    : (string) ($status['message'] ?? 'Access was not enabled. Check Access before retrying.'));
            if ($diagnostics->payload()) {
                $status['access_debug'] = $diagnostics->payload();
                $this->response->setHeader('Cache-Control', 'no-store');
            }
            return $this->hrmsJsonSuccess($status, $message);
        } catch (\DomainException $e) {
            // Previously revoked memberships/grants require an explicit action.
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            // The service already wrote the private diagnostic. This fallback
            // covers failures that never entered that transaction.
            $stage = $e instanceof \App\Services\HRMS\Employees\EmployeeAccessProvisionException
                ? $e->failedStage() : 'unexpected';
            $reference = $e instanceof \App\Services\HRMS\Employees\EmployeeAccessProvisionException
                ? $e->reference() : '';
            if ($reference === '') {
                $reference = \App\Services\HRMS\Employees\EmployeeAccessProvisionException::writeLog(
                    (int) $employeeId,
                    $stage,
                    $e
                );
            }
            log_message('error', $reference . ' employee access update failed at stage ' . $stage);
            $partialCommit = $stage === 'partial_commit';
            $diagnostics->capture($e);
            $safeDiagnostics = $diagnostics->payload();
            if ($safeDiagnostics) { $this->response->setHeader('Cache-Control', 'no-store'); }
            $console = $diagnostics->consoleReport();
            $console['error_reference'] = $reference;
            $console['failed_stage'] = preg_replace('/[^a-z0-9_]/', '', strtolower($stage)) ?: 'unknown';
            // A rollback attempt does not prove every table returned to its
            // previous state. Do not tell the browser that retry is safe.
            $console = array_merge($console, $safeDiagnostics);
            $console['retry_safe'] = false;
            $console['retry_safety'] = 'not_established_check_access_first';
            return $this->hrmsJsonError(
                $partialCommit
                    ? 'Factor access may have been changed but HRMS did not complete. Run Check Access before retrying. Reference ' . $reference . '.'
                    : 'Employee access could not be saved at stage ' . $stage . '. Run Check Access before retrying. Reference ' . $reference . '.',
                500,
                $console
            );
        }
    }

    public function employeeImportTemplate()
    {
        $guard = $this->guardEmployeeImportRequest();
        if ($guard) { return $guard; }
        $bulk = new EmployeeBulkTransferService();
        return $this->csvResponse('employee_import_template.csv', $bulk->headers(), array(
            array('EMP-0001', 'Ravi', 'Kumar', '', '', date('Y-m-d'), 'full_time',
                'BRANCH-CODE', 'DEPARTMENT-CODE', 'DESIGNATION-CODE', 'active')
        ));
    }

    public function employeeImportPreview()
    {
        $guard = $this->guardEmployeeImportRequest();
        if ($guard) { return $guard; }
        try {
            $file = $this->request->getFile('file');
            if (!$file || !$file->isValid()) { return $this->hrmsJsonError('Choose a .csv or .xlsx file.', 422); }
            $bulk = new EmployeeBulkTransferService();
            $preview = $bulk->preview($file->getTempName(), $file->getClientName(), $this->getHrmsBrandId());
            session()->set('hrms_employee_import_preview', array(
                'brand_id' => $this->getHrmsBrandId(),
                'actor_id' => $this->getHrmsUserId(),
                'source_sha256' => $preview['source_sha256'],
                'expires_at' => time() + 900,
            ));
            return $this->hrmsJsonSuccess($preview, 'Employee import preview ready.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee import preview failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to preview employee import.', 500);
        }
    }

    public function employeeImportCommit()
    {
        $guard = $this->guardEmployeeImportRequest();
        if ($guard) { return $guard; }
        try {
            $file = $this->request->getFile('file');
            $hash = strtolower(trim((string) ($this->request->getPost('source_sha256') ?? '')));
            if (!$file || !$file->isValid() || !preg_match('/^[a-f0-9]{64}$/', $hash)) {
                return $this->hrmsJsonError('Preview the import file before confirming.', 422);
            }
            $previewGrant = session()->get('hrms_employee_import_preview');
            if (!is_array($previewGrant) || \App\Services\HRMS\FactorOrganizationKey::id($previewGrant['brand_id'] ?? '') !== $this->getHrmsBrandId()
                || (int) ($previewGrant['actor_id'] ?? 0) !== $this->getHrmsUserId()
                || (int) ($previewGrant['expires_at'] ?? 0) < time()
                || !hash_equals((string) ($previewGrant['source_sha256'] ?? ''), $hash)) {
                return $this->hrmsJsonError('Import preview expired or belongs to another session. Preview again.', 409);
            }
            $bulk = new EmployeeBulkTransferService();
            $result = $bulk->commit($file->getTempName(), $file->getClientName(),
                $this->getHrmsBrandId(), $this->getHrmsUserId(), $hash);
            session()->remove('hrms_employee_import_preview');
            return $this->hrmsJsonSuccess($result, 'Employee import completed. Review row results.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee import commit failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete employee import. Review import history.', 500);
        }
    }

    public function employeeImportHistory()
    {
        $guard = $this->guardEmployeeImportRequest();
        if ($guard) { return $guard; }
        try {
            return $this->hrmsJsonSuccess((new EmployeeBulkTransferService())->history($this->getHrmsBrandId()),
                'Employee import history loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee import history failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load employee import history.', 500);
        }
    }

    public function employeeImportErrors($batchId = 0)
    {
        $guard = $this->guardEmployeeImportRequest();
        if ($guard) { return $guard; }
        try {
            $batch = (new EmployeeBulkTransferService())->batch($this->getHrmsBrandId(), (int) $batchId);
            if (!$batch) { return $this->hrmsJsonError('Import batch not found.', 404); }
            $rows = array();
            foreach ($batch['rows'] as $row) {
                if (empty($row['errors'])) { continue; }
                $rows[] = array($row['row'] ?? '', $row['employee_code'] ?? '',
                    implode('; ', (array) $row['errors']));
            }
            return $this->csvResponse('employee_import_errors_' . (int) $batchId . '.csv',
                array('row', 'employee_code', 'errors'), $rows);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee import error report failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to download import errors.', 500);
        }
    }

    public function employeeExport()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.view')) {
            return $this->hrmsJsonError('You do not have permission to export employees.', 403);
        }
        $scope = $this->employeeTransferScope();
        if ($scope === 'self') { return $this->hrmsJsonError('You do not have permission to export employees.', 403); }
        try {
            $data = $this->getRequestData();
            $selected = $data['selected'] ?? array();
            if (is_string($selected)) { $selected = explode(',', $selected); }
            $dirScope = $this->resolveDirectoryBranchScope($this->getHrmsBrandId());
            $filters = array(
                'selected' => array_slice((array) $selected, 0, 5000),
                'active_only' => !empty($data['active_only']),
                'branch_id' => $data['branch_id'] ?? '',
                'department_id' => $data['department_id'] ?? '',
                'designation_id' => $data['designation_id'] ?? '',
                'employment_type' => $data['employment_type'] ?? '',
                'status' => $data['status'] ?? '',
                'search' => $data['search'] ?? '',
                'authorized_branch_ids' => $dirScope['authorized_branch_ids'],
            );
            $departmentScopeId = $scope === 'department' ? (int) ($this->getHrmsContext()['department_id'] ?? 0) : 0;
            if ($scope === 'department' && $departmentScopeId <= 0) {
                return $this->hrmsJsonError('Department scope is unavailable.', 403);
            }
            $transfer = new EmployeeBulkTransferService();
            $includeContact = $scope === 'all' && $this->hasAnyHrmsPermission(array('users.update','users.manage'));
            $file = $transfer->exportFile($this->getHrmsBrandId(), $filters, $departmentScopeId, $includeContact);
            $unmapped = $file['unmapped'];
            if ($unmapped) {
                log_message('warning', 'HRMS employee export unmapped Factor branches: ' . json_encode($unmapped));
            }
            $response = $this->csvResponse('employee_master_' . date('Ymd_His') . '.csv', $file['headers'], $file['rows']);
            if ($unmapped) {
                $response->setHeader('X-HRMS-Unmapped-Factor-Branches', (string) count($unmapped));
            }
            return $response;
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee export failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to export employees.', 500);
        }
    }

    private function guardEmployeeImportRequest()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.create')
            || !$this->isEmployeeDigitalAdmin()) {
            return $this->hrmsJsonError('You do not have permission to import employees.', 403);
        }
        return null;
    }

    private function isEmployeeDigitalAdmin(): bool
    {
        $context = $this->getHrmsContext();
        if ($this->isHrmsBrandAdminContext($context) || $this->hasHrmsPermission('users.manage')) {
            return true;
        }
        $roleKeys = array_map('strtolower', array_map('strval',
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()));
        $userType = strtolower((string) ($context['user_type'] ?? ''));
        return in_array($userType, array('hr','hr_admin'), true)
            || (bool) array_intersect($roleKeys, array('hr','hr_admin','human_resources'));
    }

    private function employeeTransferScope(): string
    {
        if ($this->isEmployeeDigitalAdmin()) { return 'all'; }
        $context = $this->getHrmsContext();
        $roleKeys = array_map('strtolower', array_map('strval',
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()));
        return array_intersect($roleKeys, array('manager','department_manager','team_lead','supervisor'))
            ? 'department' : 'self';
    }

    private function csvResponse(string $filename, array $headers, array $rows)
    {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            $safe = array_map(function ($value) {
                $value = (string) $value;
                return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
            }, $row);
            fputcsv($stream, $safe);
        }
        rewind($stream);
        $body = stream_get_contents($stream);
        fclose($stream);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($body);
    }

    public function factorDocumentTypes()
    {
        $guard = $this->guardFactorAssetRequest('documents.upload');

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
        $guard = $this->guardFactorAssetRequest('bank.view');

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

            $accounts = $this->runSensitiveFactorRead(
                'bank.read',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $this->getHrmsBrandId(),
                function () use ($factorUserId) {
                    return $this->employeeModel->getFactorUserBankAccounts($factorUserId);
                }
            );
            return $this->hrmsJsonSuccess(array(
                'factor_user_id' => $factorUserId,
                'bank_accounts' => is_array($accounts) ? $accounts : array(),
            ), 'Bank accounts loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor bank accounts failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load bank accounts.', 500);
        }
    }

    public function saveFactorBankAccount($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest('bank.manage');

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

            $data['brand_id'] = $this->getHrmsBrandId();
            $result = $this->runSensitiveFactorRead(
                'bank.manage',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $data['brand_id'],
                function () use ($factorUserId, $data) {
                    return $this->employeeModel->saveFactorUserBankAccount(
                        $factorUserId,
                        $data,
                        $this->getHrmsUserId()
                    );
                }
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
        $guard = $this->guardFactorAssetRequest('bank.manage');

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

            $result = $this->runSensitiveFactorRead(
                'bank.manage',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $this->getHrmsBrandId(),
                function () use ($factorUserId, $bankAccountId) {
                    return $this->employeeModel->deleteFactorUserBankAccount(
                        $factorUserId,
                        $bankAccountId,
                        $this->getHrmsUserId()
                    );
                }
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
        $guard = $this->guardFactorAssetRequest('documents.view');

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

            $documents = $this->runSensitiveFactorRead(
                'documents.read',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $this->getHrmsBrandId(),
                function () use ($factorUserId) {
                    return $this->employeeModel->getFactorUserDocuments($factorUserId);
                }
            );
            $documents = $this->secureFactorDocumentUrls($documents, $factorUserId);

            return $this->hrmsJsonSuccess(array(
                'factor_user_id' => $factorUserId,
                'documents' => $documents,
            ), 'Personal documents loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor documents failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load personal documents.', 500);
        }
    }

    public function saveFactorDocument($factorUserId = 0)
    {
        $guard = $this->guardFactorAssetRequest('documents.upload');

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

            $data['brand_id'] = $this->getHrmsBrandId();
            $data['hrms_user_id'] = (int) ($data['hrms_user_id'] ?? 0);
            $result = $this->runSensitiveFactorRead(
                'documents.upload',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $data['brand_id'],
                function () use ($factorUserId, $data, $documentFiles) {
                    return $this->employeeModel->saveFactorUserDocument(
                        $factorUserId,
                        $data,
                        $documentFiles,
                        $this->getHrmsUserId()
                    );
                }
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save personal document.'), 422, $result);
            }

            $result = $this->secureFactorDocumentSaveResult($result, $factorUserId);

            return $this->hrmsJsonSuccess($result, 'Personal document saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS factor document save failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save personal document.', 500);
        }
    }

    public function viewEmployeeDocumentFile($employeeId = 0, $documentId = 0, $fileId = 0)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $employeeId = (int) $employeeId;
            $documentId = (int) $documentId;
            $fileId = (int) $fileId;
            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || $documentId <= 0 || $fileId <= 0) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            $record = $this->employeeRecordModel->getEmployeeRecord($brandId, $employeeId);
            if (empty($record)) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            $context = $this->getHrmsContext();
            $scope = $this->getEmployeeDetailsScope($context);
            if (!$this->canViewEmployeeDetailsRecord($record, $context, $scope)) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            $permissions = $this->getEmployeeProfilePermissions($context, $employeeId, $scope);
            if (empty($permissions['can_view_documents'])) {
                return $this->hrmsJsonError('You do not have permission to view this employee document.', 403);
            }

            $factorUserId = (int) ($record['factor_user_id'] ?? 0);
            $file = $this->runSensitiveFactorRead(
                'documents.read',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $brandId,
                function () use ($factorUserId, $documentId, $fileId) {
                    return $this->employeeModel->getFactorUserDocumentFile($factorUserId, $documentId, $fileId);
                }
            );
            if (empty($file)) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            return $this->streamEmployeeDocumentFile($file, $factorUserId);
        } catch (\Throwable $e) {
            log_message('error', 'Employee document stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }
    }

    public function viewFactorDocumentFile($factorUserId = 0, $documentId = 0, $fileId = 0)
    {
        $guard = $this->guardFactorAssetRequest('documents.view');
        if ($guard) {
            return $guard;
        }

        try {
            $factorUserId = (int) $factorUserId;
            $documentId = (int) $documentId;
            $fileId = (int) $fileId;
            if ($factorUserId <= 0 || $documentId <= 0 || $fileId <= 0) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            $accessError = $this->guardFactorAssetTarget($factorUserId);
            if ($accessError) {
                return $accessError;
            }

            $file = $this->runSensitiveFactorRead(
                'documents.read',
                $this->getHrmsFactorUserId(),
                $factorUserId,
                $this->getHrmsBrandId(),
                function () use ($factorUserId, $documentId, $fileId) {
                    return $this->employeeModel->getFactorUserDocumentFile($factorUserId, $documentId, $fileId);
                }
            );
            if (empty($file)) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }

            return $this->streamEmployeeDocumentFile($file, $factorUserId);
        } catch (\Throwable $e) {
            log_message('error', 'Factor employee document stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }
    }

    public function verifyFactorDocument($factorUserId = 0, $documentId = 0)
    {
        $guard = $this->guardFactorAssetRequest('documents.verify');
        if ($guard) {
            return $guard;
        }
        $factorUserId = (int) $factorUserId;
        $documentId = (int) $documentId;
        $accessError = $this->guardFactorAssetTarget($factorUserId);
        if ($accessError) {
            return $accessError;
        }
        $data = $this->getRequestData();
        $status = strtolower(trim((string) ($data['verification_status'] ?? 'verified')));
        $result = $this->runSensitiveFactorRead(
            'documents.verify',
            $this->getHrmsFactorUserId(),
            $factorUserId,
            $this->getHrmsBrandId(),
            function () use ($factorUserId, $documentId, $status, $data) {
                return (new \App\Services\HRMS\FactorAssetHttpClient())->documentVerify(
                    $factorUserId,
                    $this->getHrmsFactorUserId(),
                    $this->getHrmsBrandId(),
                    $documentId,
                    $status,
                    (string) ($data['rejection_reason'] ?? '')
                );
            }
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update document verification.'), 422);
        }
        return $this->hrmsJsonSuccess($result, 'Document verification updated.');
    }

    public function archiveFactorDocument($factorUserId = 0, $documentId = 0)
    {
        $guard = $this->guardFactorAssetRequest('documents.verify');
        if ($guard) {
            return $guard;
        }
        $factorUserId = (int) $factorUserId;
        $documentId = (int) $documentId;
        $accessError = $this->guardFactorAssetTarget($factorUserId);
        if ($accessError) {
            return $accessError;
        }
        $result = $this->runSensitiveFactorRead(
            'documents.verify',
            $this->getHrmsFactorUserId(),
            $factorUserId,
            $this->getHrmsBrandId(),
            function () use ($factorUserId, $documentId) {
                return (new \App\Services\HRMS\FactorAssetHttpClient())->documentArchive(
                    $factorUserId,
                    $this->getHrmsFactorUserId(),
                    $this->getHrmsBrandId(),
                    $documentId
                );
            }
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to archive the document.'), 422);
        }
        return $this->hrmsJsonSuccess($result, 'Document archived.');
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

            $targetRecord = $this->employeeModel->getEmployeeDetailsRecord($brandId, $employeeId);
            if (empty($targetRecord)) {
                return $this->respondFailure("Employee was not found in the current company.", 404, "employee-list");
            }
            $context = $this->getHrmsContext();
            $scope = $this->getEmployeeDetailsScope($context);
            if (!$this->canViewEmployeeDetailsRecord($targetRecord, $context, $scope)) {
                return $this->respondFailure("You cannot edit employees outside your permitted employee scope.", 403, "employee-list");
            }

            $data = $this->normalizeAdditionalBranchIds($data);
            $data = $this->keepAdditionalBranchesForHrManager($brandId, $employeeId, $data);
            try {
                $this->assertAuthorizedEmployeeBranchPayload($brandId, $updatedBy, $data);
            } catch (\DomainException $scopeError) {
                return $this->respondFailure($scopeError->getMessage(), 403, 'employee-list');
            }
            $validationError = $this->validateEmployeePayload($data, true);

            if ($validationError !== null) {
                return $this->respondFailure($validationError, 422, "employee-list");
            }

            // Identity sync (Factor verify → ERP) then thin delegate to ProfileService.
            $identityRequested = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0)) > 0
                || trim((string) ($data['efactor_email'] ?? '')) !== ''
                || trim((string) ($data['efactor_mobile'] ?? '')) !== '';
            if ($identityRequested) {
                $identity = $this->employeeModel->prepareEfactorEmployeePayload($brandId, $data, $employeeId, $updatedBy);
                if (empty($identity['success'])) {
                    return $this->respondFailure((string) ($identity['message'] ?? 'Unable to verify eFactor user.'), 422, "employee-list");
                }
                if (!empty($identity['employee_payload']) && is_array($identity['employee_payload'])) {
                    $data = array_merge($data, $identity['employee_payload']);
                }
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

            $attendanceSync = array('status' => 'unconfigured');
            if (\Config\Attendance_Database::enabled()) {
                try {
                    $attendanceSync = (new \App\Services\HRMS\Attendance\AttendanceEmployeeRegistry())
                        ->register((string) $brandId, (int) $employeeId);
                } catch (\Throwable $attendanceError) {
                    log_message('error', 'HRMS Attendance employee update sync pending: ' . $attendanceError->getMessage());
                    $attendanceSync = array('status' => 'pending');
                }
            }
            return $this->respondSuccess([
                "employee_id" => (int) $result['employee_id'],
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
                "attendance_registration" => $attendanceSync,
            ], (string) ($result['message'] ?? "Employee updated successfully.")
                . (($attendanceSync['status'] ?? '') === 'pending' ? ' Attendance sync is pending; retry from Employee Photo.' : ''), "employee-list");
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
            $allowedStages = ["onboarding", "intern", "trainee", "probation", "confirmed", "contract_active"];
            $allowedStatuses = ["active", "inactive", "blocked"];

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
                return $this->respondFailure((string) ($result['message'] ?? 'Unable to update employee lifecycle.'), 422, "employee-details");
            }

            $attendanceSync = array('status' => 'unconfigured');
            if (\Config\Attendance_Database::enabled()) {
                try {
                    $attendanceSync = (new \App\Services\HRMS\Attendance\AttendanceEmployeeRegistry())
                        ->register((string) $brandId, (int) $employeeId);
                } catch (\Throwable $attendanceError) {
                    log_message('error', 'HRMS Attendance lifecycle sync pending: ' . $attendanceError->getMessage());
                    $attendanceSync = array('status' => 'pending');
                }
            }
            return $this->respondSuccess([
                "employee_id" => (int) $result['employee_id'],
                "erp_user_id" => (int) ($result['erp_user_id'] ?? 0),
                "attendance_registration" => $attendanceSync,
            ], "Employee lifecycle updated successfully."
                . (($attendanceSync['status'] ?? '') === 'pending' ? ' Attendance sync is pending; retry from Employee Photo.' : ''), "employee-details");
        } catch (\Throwable $e) {
            log_message("error", "HRMS employee lifecycle update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update employee lifecycle.", 500, "employee-details");
        }
    }

    public function saveAttendanceMode()
    {
        $guard = $this->guardHrmsRequest('users', 'update');
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $data = $this->getRequestData();
            $employeeId = $this->getPostedId($data, array('id', 'employee_id', 'user_id'));
            if ($employeeId <= 0) {
                return $this->respondFailure('Invalid employee ID. Refresh the employee profile and try again.', 422, 'employee-details');
            }

            $context = $this->getHrmsContext();
            $scope = $this->employeeTransferScope();
            $permissions = $this->getEmployeeProfilePermissions($context, $employeeId, $scope);
            if (empty($permissions['can_manage_attendance_mode'])) {
                return $this->respondFailure('You do not have permission to change attendance mode for this employee.', 403, 'employee-details');
            }
            if ((int) ($context['hrms_user_id'] ?? 0) === $employeeId) {
                return $this->respondFailure('Attendance mode cannot be changed from your own profile.', 403, 'employee-details');
            }

            $mode = strtolower(trim((string) ($data['attendance_mode'] ?? 'office')));
            if ($mode === 'wfh' || $mode === 'work_from_home') {
                $mode = 'remote';
            }
            if ($mode === 'field') {
                $mode = 'field_work';
            }
            if (!in_array($mode, array('office', 'regular', 'field_work', 'remote', 'hybrid'), true)) {
                return $this->respondFailure('Choose a valid attendance mode.', 422, 'employee-details');
            }
            if ($mode === 'regular') {
                $mode = 'office';
            }

            $existingProfileId = (int) ($data['profile_id'] ?? 0);
            $organization = new \App\Models\HRMS\HRMSOrganizationModel();
            $configIn = is_array($data['config'] ?? null) ? $data['config'] : array();
            $flag = static function ($value): bool {
                return \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::enabled($value);
            };
            // Attendance Settings V2 keys, with legacy drawer aliases accepted.
            $evidenceEnabled = $flag(
                $data['v2_evidence_enabled']
                ?? $data['evidence']
                ?? $configIn['v2_evidence_enabled']
                ?? false
            );
            $gpsRequired = $flag(
                $data['v2_location_required']
                ?? $data['gps']
                ?? $configIn['v2_location_required']
                ?? false
            );
            $legacyLivePhoto = $data['live_photo_required'] ?? $configIn['live_photo_required'] ?? null;
            $photoIn = array_key_exists('v2_check_in_photo', $data) || array_key_exists('photo_in', $data) || array_key_exists('v2_check_in_photo', $configIn)
                ? $flag($data['v2_check_in_photo'] ?? $data['photo_in'] ?? $configIn['v2_check_in_photo'] ?? false)
                : ($legacyLivePhoto !== null ? !((string) $legacyLivePhoto === '0' || $legacyLivePhoto === 0 || $legacyLivePhoto === false) : false);
            $photoOut = array_key_exists('v2_check_out_photo', $data) || array_key_exists('photo_out', $data) || array_key_exists('v2_check_out_photo', $configIn)
                ? $flag($data['v2_check_out_photo'] ?? $data['photo_out'] ?? $configIn['v2_check_out_photo'] ?? false)
                : $photoIn;
            $accuracyRaw = $data['v2_maximum_accuracy_meters']
                ?? $data['maximum_accuracy_meters']
                ?? $data['accuracy']
                ?? $configIn['v2_maximum_accuracy_meters']
                ?? $configIn['maximum_accuracy_meters']
                ?? 150;
            $accuracy = is_numeric($accuracyRaw) ? (int) $accuracyRaw : 150;
            if ($accuracy < 20 || $accuracy > 1000) {
                $accuracy = 150;
            }
            $managerReview = $flag(
                $data['requires_manager_review']
                ?? $data['review']
                ?? $configIn['requires_manager_review']
                ?? false
            );
            $allowRemoteWithoutRequest = $mode === 'hybrid' && $flag(
                $data['allow_remote_without_request']
                ?? $data['remote']
                ?? $configIn['allow_remote_without_request']
                ?? false
            );

            // Office with no evidence: clear any active special/office profile.
            if ($mode === 'office' && !$evidenceEnabled) {
                if ($existingProfileId > 0) {
                    $ok = $organization->changeProfileStatus($brandId, $existingProfileId, 'inactive', $actorId);
                    if (!$ok) {
                        return $this->respondFailure('Unable to clear the special attendance mode.', 422, 'employee-details');
                    }
                }
                return $this->respondSuccess(array(
                    'employee_id' => $employeeId,
                    'attendance_mode' => 'office',
                    'profile_id' => 0,
                ), 'Attendance mode set to Office / On-site.', 'employee-details');
            }

            if ($evidenceEnabled && !$gpsRequired && !$photoIn && !$photoOut) {
                return $this->respondFailure('Turn on GPS or a check-in/checkout photo when evidence is enforced.', 422, 'employee-details');
            }
            if ($gpsRequired && !$evidenceEnabled) {
                $evidenceEnabled = true;
            }
            if (($photoIn || $photoOut) && !$evidenceEnabled) {
                $evidenceEnabled = true;
            }

            $profileNames = array(
                'office' => 'Office Attendance',
                'field_work' => 'Field Attendance',
                'remote' => 'Work From Home',
                'hybrid' => 'Hybrid Attendance',
            );
            $profileType = $mode === 'office' ? 'regular' : $mode;

            $profileId = (int) $organization->saveEmployeeAttendanceProfile(
                $brandId,
                array(
                    'id' => $existingProfileId > 0 ? $existingProfileId : 0,
                    'user_id' => $employeeId,
                    'profile_name' => $profileNames[$mode],
                    'profile_type' => $profileType,
                    'status' => 'active',
                    'effective_from' => date('Y-m-d'),
                    'effective_to' => '',
                    'notes' => 'Updated from Employee Details.',
                    'config' => array(
                        'v2_evidence_enabled' => $evidenceEnabled ? 1 : 0,
                        'v2_location_required' => $gpsRequired ? 1 : 0,
                        'v2_check_in_photo' => $photoIn ? 1 : 0,
                        'v2_check_out_photo' => $photoOut ? 1 : 0,
                        'v2_maximum_accuracy_meters' => $accuracy,
                        'requires_manager_review' => $managerReview ? 1 : 0,
                        'allow_remote_without_request' => $allowRemoteWithoutRequest ? 1 : 0,
                        // Legacy mirrors for older readers of the profile card.
                        'live_photo_required' => ($photoIn || $photoOut) ? 1 : 0,
                        'check_in_photo_required' => $photoIn ? 1 : 0,
                        'check_out_photo_required' => $photoOut ? 1 : 0,
                        'maximum_accuracy_meters' => $accuracy,
                    ),
                ),
                $actorId
            );

            if ($profileId <= 0) {
                return $this->respondFailure('Unable to save attendance mode. Check for an overlapping active profile in Employee Setup.', 422, 'employee-details');
            }

            return $this->respondSuccess(array(
                'employee_id' => $employeeId,
                'attendance_mode' => $mode,
                'profile_id' => $profileId,
            ), 'Attendance mode updated.', 'employee-details');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance mode update failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to update attendance mode.', 500, 'employee-details');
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
        return $this->respondFailure(
            'Permanent employee deletion is disabled. Use governed status, Exit Management V2, and retained history.',
            410,
            'employee-list'
        );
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

            $lifecycle = $this->applyDepartmentStatusFromRequest($brandId, $departmentId, $updatedBy, $data);
            $lifecycleStatus = is_array($lifecycle) ? (string) ($lifecycle['status'] ?? '') : '';
            unset($data['status']);

            $updated = method_exists($this->employeeModel, "updateDepartment")
                ? (bool) $this->employeeModel->updateDepartment($brandId, $departmentId, $data, $updatedBy)
                : false;

            if (!$updated && $lifecycle === null) {
                return $this->respondFailure("Unable to update department.", 422, "departments");
            }

            $message = is_array($lifecycle) ? (string) ($lifecycle['message'] ?? 'Department updated successfully.') : 'Department updated successfully.';
            if (!$updated && is_array($lifecycle)) {
                $message .= ' Other department fields could not be saved.';
            }
            $payload = array(
                'department_id' => $departmentId,
                'attendance_synchronized' => $lifecycle === null ? true : !empty($lifecycle['attendance_synchronized']),
                'status' => $lifecycleStatus,
            );
            return $this->respondSuccess($payload, $message, "departments");
        } catch (\DomainException $e) {
            return $this->respondFailure($e->getMessage(), 422, "departments");
        } catch (\Throwable $e) {
            log_message("error", "HRMS department update failed: " . $e->getMessage());
            return $this->respondFailure("Unable to update department.", 500, "departments");
        }
    }

    public function departmentLifecycle($departmentId = 0)
    {
        $data = $this->getRequestData();
        $action = strtolower(trim((string) ($data['action'] ?? 'preview')));
        $guard = $this->guardHrmsRequest('departments', $action === 'preview' ? 'view' : 'update');
        if ($guard) {
            return $guard;
        }
        $departmentId = (int) $departmentId;
        if ($departmentId <= 0) {
            $departmentId = $this->getPostedId($data, array('id', 'department_id'));
        }
        if ($departmentId <= 0) {
            return $this->respondFailure('Invalid department ID.', 422, 'departments');
        }
        try {
            $result = (new \App\Services\HRMS\Employees\DepartmentLifecycleService())->apply(
                $this->getHrmsBrandId(),
                $departmentId,
                $this->getHrmsUserId(),
                $this->departmentLifecycleInput($data, $action)
            );
            return $this->respondSuccess($result, (string) ($result['message'] ?? 'Department updated.'), 'departments');
        } catch (\DomainException $e) {
            return $this->respondFailure($e->getMessage(), 422, 'departments');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS department lifecycle failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to update the department.', 500, 'departments');
        }
    }

    public function departmentReconciliation()
    {
        $guard = $this->guardHrmsRequest('departments', 'view');
        if ($guard) {
            return $guard;
        }
        try {
            $context = $this->getHrmsContext();
            $rows = (new \App\Services\HRMS\Employees\DepartmentLifecycleService())->reconciliation(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '')
            );
            return $this->respondSuccess(array('departments' => $rows), 'Department reconciliation loaded.', 'departments');
        } catch (\DomainException $e) {
            return $this->respondFailure($e->getMessage(), 422, 'departments');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS department reconciliation failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to load department reconciliation.', 500, 'departments');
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

            $result = (new \App\Services\HRMS\Employees\DepartmentLifecycleService())->apply(
                $brandId,
                $departmentId,
                $updatedBy,
                $this->departmentLifecycleInput($data, 'deactivate')
            );

            return $this->respondSuccess(array(
                'department_id' => $departmentId,
                'attendance_synchronized' => !empty($result['attendance_synchronized']),
                'status' => (string) ($result['status'] ?? 'inactive'),
                'employees_deactivated' => (int) ($result['employees_deactivated'] ?? 0),
            ), (string) ($result['message'] ?? 'Department deactivated.'), 'departments');
        } catch (\DomainException $e) {
            return $this->respondFailure($e->getMessage(), 422, 'departments');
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

            $this->saveDesignationApprovedHeadcount($brandId, $designationId, $data, $createdBy);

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

            $data['designation_id'] = $designationId;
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

            $this->saveDesignationApprovedHeadcount($brandId, $designationId, $data, $updatedBy);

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

            case "department-details":
                return $this->getDepartmentDetailsPayload($brandId);

            case "designations":
                return $this->getDesignationsPayload($brandId);

            case "designation-details":
                return $this->getDesignationDetailsPayload($brandId);

            case "branches":
                return $this->getBranchesPayload($brandId);

            case "headcount-plan":
                return $this->getHeadcountPlanPayload($brandId);

            default:
                return [];
        }
    }

    private function getEmployeeListPayload($brandId): array
    {
        /*
         * Employee Directory V1 intentionally uses an isolated core-HRMS read
         * model. It must not depend on Positions/Workforce, ERP enrichment,
         * attendance, payroll, documents or optional employee subsystems.
         */
        $this->employeeStep = 'payload:employees';
        $payload = $this->getDirectoryPageDataForActor($brandId);

        $this->employeeStep = 'payload:permissions';
        $payload['directoryPermissions'] = $this->getEmployeeDirectoryPermissions();

        /*
         * Preserve the existing onboarding mutation endpoints. The new
         * Directory UI uses the same verified-eFactor create workflow.
         */
        $payload['employeeCreateUrl'] = $this->routeUrl('hrms/admin/employees/store');
        $payload['employeeVerifyEfactorUrl'] = $this->routeUrl('hrms/admin/employees/verify-efactor');
        $payload['employeeInviteUrl'] = $this->routeUrl('hrms/admin/employees/send-invitation');
        $payload['employeesDataUrl'] = $this->routeUrl('hrms/admin/employees-data');
        $payload['employeeImportTemplateUrl'] = $this->routeUrl('hrms/admin/employees/import/template');
        $payload['employeeImportPreviewUrl'] = $this->routeUrl('hrms/admin/employees/import/preview');
        $payload['employeeImportCommitUrl'] = $this->routeUrl('hrms/admin/employees/import/commit');
        $payload['employeeImportHistoryUrl'] = $this->routeUrl('hrms/admin/employees/import/history');
        $payload['employeeImportErrorsBaseUrl'] = $this->routeUrl('hrms/admin/employees/import/');
        $payload['employeeExportUrl'] = $this->routeUrl('hrms/admin/employees/export');

        return $payload;
    }

    /**
     * Directory reads fail closed without verified Factor branch scope.
     * Prefer assignment-admin scope; otherwise use branches already granted
     * on HRMS entry for this company.
     *
     * @return array{authorized_branch_ids:list<string>,employmentAssignment:array<string,mixed>}
     */
    private function resolveDirectoryBranchScope($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $context = $this->getHrmsContext();
        $sessionBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '');
        $assignment = (new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService())
            ->resolve($brandId, $this->getHrmsUserId(), $sessionBranch);

        $ids = array();
        if (!empty($assignment['ok'])) {
            foreach ((array) ($assignment['authorized_branch_ids'] ?? array()) as $id) {
                $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
                if ($normalized !== '') {
                    $ids[$normalized] = $normalized;
                }
            }
        }
        if (!$ids) {
            foreach ((array) ($context['accessible_brands'] ?? array()) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '') !== $brandId) {
                    continue;
                }
                $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                if ($normalized !== '') {
                    $ids[$normalized] = $normalized;
                }
            }
        }

        return array(
            'authorized_branch_ids' => array_values($ids),
            'employmentAssignment' => $assignment,
        );
    }

    private function getDirectoryPageDataForActor($brandId): array
    {
        $scope = $this->resolveDirectoryBranchScope($brandId);
        $payload = $this->employeeDirectoryModel->getDirectoryPageData($brandId, array(
            'authorized_branch_ids' => $scope['authorized_branch_ids'],
        ));
        $payload['employmentAssignment'] = $scope['employmentAssignment'];
        return $payload;
    }

    private function getEmployeeDetailsPayload($brandId): array
    {
        /*
         * Keep the existing My Profile experience untouched when no explicit
         * employee target is supplied. Directory/open-record flows use the new
         * simple Employee Record workspace.
         */
        $requestedEmployeeId = $this->getRequestedEmployeeId();

        if ($requestedEmployeeId <= 0) {
            return $this->getLegacyEmployeeDetailsPayload($brandId);
        }

        return $this->getSimpleEmployeeRecordPayload($brandId, $requestedEmployeeId);
    }

    private function getSimpleEmployeeRecordPayload($brandId, int $targetEmployeeId): array
    {
        $context = $this->getHrmsContext();
        $viewerId = $this->getHrmsUserId();
        $scope = $this->getEmployeeDetailsScope($context);
        $departmentScopeId = $scope === 'department'
            ? (int) ($context['department_id'] ?? 0)
            : 0;
        $canAccessDirectory = $this->canAccessEmployeeDirectory();
        $canSwitchEmployee = $canAccessDirectory && in_array($scope, array('all', 'department'), true);
        $searchText = trim((string) ($this->request->getGet('employee_search') ?? ''));

        $payload = array(
            'selectedEmployeeId' => $targetEmployeeId,
            'viewerEmployeeId' => $viewerId,
            'viewerScope' => $scope,
            'isOwnProfile' => $targetEmployeeId === $viewerId,
            'canSwitchEmployee' => $canSwitchEmployee,
            'canAccessDirectory' => $canAccessDirectory,
            'employeeSearchList' => $canSwitchEmployee
                ? $this->employeeRecordModel->searchEmployees(
                    $brandId,
                    $searchText,
                    $departmentScopeId,
                    60
                )
                : array(),
            'employeeDetails' => array(),
            'employeeProfilePermissions' => array(),
            'documentsSnapshot' => array(),
            'documentTypesSnapshot' => array(),
            'bankAccountsSnapshot' => array(),
            'auditSnapshot' => array(),
            'attendanceSnapshot' => array(),
            'attendanceSetupSnapshot' => array(),
            'leaveSnapshot' => array(),
            'appraisalSnapshot' => array(),
            'payrollSnapshot' => array(),
            'payslipHistory' => array(),
            'requestsSnapshot' => array(),
            'employeeRelationsAccess' => array(
                'can_view' => false,
                'can_create' => false,
                'scope_mode' => 'none',
            ),
            'employeeRelationsSummary' => array(
                'permitted_case_count' => 0,
                'active_case_count' => 0,
                'closed_case_count' => 0,
                'open_corrective_action_count' => 0,
                'formal_action_count' => 0,
                'recent_cases' => array(),
                'formal_history' => array(),
            ),
            'employeePeopleContext' => array(
                'reporting_manager' => array(),
                'department_head' => array(),
            ),
            'accessDenied' => false,
            'accessMessage' => '',
            'employeeListHash' => 'employee-list',
            'employeeDetailsHash' => 'employee-details',
            // Existing/frozen Self Attendance endpoints. No backend attendance change.
            'selfAttendanceContextUrl' => $this->routeUrl('hrms/admin/attendance/self/context'),
            'selfAttendancePunchUrl' => $this->routeUrl('hrms/admin/attendance/self/punch'),
            'selfAttendanceEvidenceBaseUrl' => $this->routeUrl('hrms/admin/attendance/self/evidence/{id}'),
            'selfDocumentSaveUrl' => '',
            'selfBankSaveUrl' => '',
            'factorDocumentSaveUrl' => '',
            'factorBankSaveUrl' => '',
            'factorIdentityLinked' => false,
            'employeeIdentityVerifyUrl' => $this->routeUrl('hrms/admin/employees/verify-efactor'),
            'employeeIdentityLinkUrl' => $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/link-efactor'),
            'employeeInviteUrl' => $this->routeUrl('hrms/admin/employees/send-invitation'),
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerId <= 0) {
            $payload['accessDenied'] = true;
            $payload['accessMessage'] = 'HRMS user context is missing. Please open HRMS from the main website login again.';
            return $payload;
        }

        $record = $this->employeeRecordModel->getEmployeeRecord($brandId, $targetEmployeeId);

        if (empty($record)) {
            $payload['accessDenied'] = true;
            $payload['accessMessage'] = 'Employee profile was not found for this company.';
            return $payload;
        }

        if (!$this->canViewEmployeeDetailsRecord($record, $context, $scope)) {
            $payload['accessDenied'] = true;
            $payload['accessMessage'] = 'You do not have access to this employee record.';
            return $payload;
        }

        $profilePermissions = $this->getEmployeeProfilePermissions(
            $context,
            $targetEmployeeId,
            $scope
        );
        $profilePermissions['can_manage_access'] = !$profilePermissions['is_own_profile']
            && $this->isEmployeeDigitalAdmin()
            && EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.update');
        $profilePermissions['can_assign_manager_access'] = $profilePermissions['can_manage_access']
            && $this->hasAnyHrmsPermission(array('roles_permissions.assign_users'));
        $payload['employeeDigitalStatus'] = $this->digitalAccess->status($brandId, $targetEmployeeId);
        $payload['employeeAccessUrl'] = $profilePermissions['can_manage_access']
            ? $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/access') : '';
        $payload['employeeAccessCheckUrl'] = $profilePermissions['can_manage_access']
            ? $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/access-check') : '';
        $payload['employeeAccessRepairUrl'] = $profilePermissions['can_manage_access']
            ? $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/access-repair') : '';
        $payload['employeeAccessLegacyRepairUrl'] = $profilePermissions['can_manage_access']
            ? $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/access-legacy-repair') : '';

        $documents = array();
        $documentTypes = array();
        $bankAccounts = array();
        $activity = array();
        $factorUserId = (int) ($record['factor_user_id'] ?? 0);
        $payload['factorIdentityLinked'] = $factorUserId > 0;
        $payload['factorDocumentsAvailable'] = true;
        $payload['factorBankAvailable'] = true;
        $payload['factorDocumentsDenied'] = false;
        $payload['factorBankDenied'] = false;
        $payload['factorDocumentsMessage'] = '';
        $payload['factorBankMessage'] = '';

        /*
         * Bank/Documents are Factor-owned via HTTP APIs. Failure must never take
         * down the core Employee Record, and must not look like "no data".
         */
        if ($factorUserId > 0 && !empty($profilePermissions['can_view_documents'])) {
            try {
                $docResult = $this->runSensitiveFactorRead(
                    'documents.read',
                    \App\Services\HRMS\FactorAssetContext::actorUserId(),
                    $factorUserId,
                    \App\Services\HRMS\FactorAssetContext::brandId(),
                    function () use ($factorUserId) {
                        return (new \App\Services\HRMS\FactorAssetHttpClient())->documentList(
                            $factorUserId,
                            \App\Services\HRMS\FactorAssetContext::actorUserId(),
                            \App\Services\HRMS\FactorAssetContext::brandId()
                        );
                    }
                );
                $classified = $this->classifyFactorAssetResult(is_array($docResult) ? $docResult : array());
                if (empty($classified['ok'])) {
                    $payload['factorDocumentsAvailable'] = false;
                    $payload['factorDocumentsDenied'] = !empty($classified['denied']);
                    $payload['factorDocumentsMessage'] = (string) $classified['message'];
                    $documents = array();
                } else {
                    $documents = is_array($docResult['data']['documents'] ?? null) ? $docResult['data']['documents'] : array();
                    $documents = $this->secureEmployeeDocumentUrls($documents, $targetEmployeeId);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record documents failed: ' . $e->getMessage());
                $payload['factorDocumentsAvailable'] = false;
                $payload['factorDocumentsMessage'] = 'Factor documents API unavailable.';
                $documents = array();
            }
        }

        if ($factorUserId > 0 && !empty($profilePermissions['can_upload_documents'])) {
            try {
                $documentTypes = $this->employeeModel->getFactorDocumentTypes();
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record document types failed: ' . $e->getMessage());
                $documentTypes = array();
            }
        }

        if ($factorUserId > 0 && !empty($profilePermissions['can_view_bank'])) {
            try {
                $bankResult = $this->runSensitiveFactorRead(
                    'bank.read',
                    \App\Services\HRMS\FactorAssetContext::actorUserId(),
                    $factorUserId,
                    \App\Services\HRMS\FactorAssetContext::brandId(),
                    function () use ($factorUserId) {
                        return (new \App\Services\HRMS\FactorAssetHttpClient())->bankList(
                            $factorUserId,
                            \App\Services\HRMS\FactorAssetContext::actorUserId(),
                            \App\Services\HRMS\FactorAssetContext::brandId()
                        );
                    }
                );
                $classified = $this->classifyFactorAssetResult(is_array($bankResult) ? $bankResult : array());
                if (empty($classified['ok'])) {
                    $payload['factorBankAvailable'] = false;
                    $payload['factorBankDenied'] = !empty($classified['denied']);
                    $payload['factorBankMessage'] = (string) $classified['message'];
                    $bankAccounts = array();
                } else {
                    $bankAccounts = is_array($bankResult['data']['accounts'] ?? null) ? $bankResult['data']['accounts'] : array();
                }
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record bank accounts failed: ' . $e->getMessage());
                $payload['factorBankAvailable'] = false;
                $payload['factorBankMessage'] = 'Factor bank API unavailable.';
                $bankAccounts = array();
            }
        }

        if (!empty($profilePermissions['can_view_audit'])) {
            try {
                $activity = $this->employeeModel->getEmployeeAuditSnapshot(
                    $brandId,
                    $targetEmployeeId,
                    20
                );
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record activity failed: ' . $e->getMessage());
                $activity = array();
            }
        }

        /*
         * Employee 360 summaries are intentionally isolated from the core
         * Employee Record. A failure in Attendance/PMS/Payroll/ER must never
         * make the employee master record unavailable.
         */
        if (!empty($profilePermissions['can_view_attendance'])) {
            try {
                $payload['attendanceSnapshot'] = $this->employeeModel->getEmployeeAttendanceSnapshot($brandId, $targetEmployeeId);
                $payload['leaveSnapshot'] = $this->employeeModel->getEmployeeLeaveSnapshot($brandId, $targetEmployeeId);
                $payload['requestsSnapshot'] = $this->employeeModel->getEmployeeRequestsSnapshot($brandId, $targetEmployeeId);
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record attendance insight failed: ' . $e->getMessage());
            }

            /*
             * Resolved Attendance configuration belongs with the employee record,
             * not inside the Attendance Settings workspace. Keep this isolated so
             * a policy-resolution problem never prevents the employee record from
             * loading.
             */
            try {
                $payload['attendanceSetupSnapshot'] = $this->organizationModel->getEffectiveAttendanceSetup(
                    $brandId,
                    $targetEmployeeId,
                    date('Y-m-d')
                );
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record attendance setup failed: ' . $e->getMessage());
                $payload['attendanceSetupSnapshot'] = array();
            }
        }

        if (!empty($profilePermissions['can_view_appraisal'])) {
            try {
                $payload['appraisalSnapshot'] = $this->employeeModel->getEmployeeAppraisalSnapshot($brandId, $targetEmployeeId);
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record appraisal insight failed: ' . $e->getMessage());
            }
        }

        if (!empty($profilePermissions['can_view_compensation'])) {
            try {
                $payload['payrollSnapshot'] = $this->employeeModel->getEmployeePayrollSnapshot($brandId, $targetEmployeeId);
            } catch (\Throwable $e) {
                log_message('error', 'Simple Employee Record payroll insight failed: ' . $e->getMessage());
            }
            if ($targetEmployeeId === $viewerId) {
                try {
                    $payload['payslipHistory'] = $this->payrollModel->getReleasedPayslipsForEmployee($brandId, $targetEmployeeId, 24);
                } catch (\Throwable $e) {
                    log_message('error', 'Simple Employee Record payslip history failed: ' . $e->getMessage());
                }
            }
        }

        try {
            $hrCasePermissions = $this->getHrmsPermissions();
            $hrCaseScopeMode = HrCasePermissionResolver::scopeMode($hrCasePermissions);
            $isOtherEmployee = $targetEmployeeId > 0 && $targetEmployeeId !== $viewerId;
            $canViewEmployeeRelations = $isOtherEmployee && in_array($hrCaseScopeMode, array('full', 'operations'), true);
            $canCreateEmployeeRelations = $canViewEmployeeRelations && (
                HrCasePermissionResolver::can($hrCasePermissions, 'hr_cases.manage')
                || HrCasePermissionResolver::can($hrCasePermissions, 'hr_cases.triage')
            );
            $payload['employeeRelationsAccess'] = array(
                'can_view' => $canViewEmployeeRelations,
                'can_create' => $canCreateEmployeeRelations,
                'scope_mode' => $hrCaseScopeMode,
            );
            if ($canViewEmployeeRelations) {
                $payload['employeeRelationsSummary'] = $this->hrCaseModel->getEmployeeMasterRelationsSummary(
                    $brandId,
                    $targetEmployeeId,
                    $viewerId,
                    $hrCasePermissions
                );
            }
            $payload['employeeRelationsV2History'] = $canViewEmployeeRelations
                ? (new \App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model())->getEmployeeHistory(
                    $brandId, $targetEmployeeId, $viewerId, $hrCaseScopeMode
                ) : array();
            $canViewExitHistory = $isOtherEmployee
                && \App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($hrCasePermissions, 'exit.cases.view');
            $payload['employeeExitHistory'] = $canViewExitHistory
                ? (new \App\Models\HRMS\ExitManagementV2\ExitManagementV2Model())->getEmployeeExitHistory($brandId, $targetEmployeeId)
                : array();
            $payload['employeeExitAccess'] = array('can_view' => $canViewExitHistory);
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Record ER insight failed: ' . $e->getMessage());
        }

        try {
            $directory = $this->getDirectoryPageDataForActor($brandId);
            $directoryEmployees = is_array($directory['employees'] ?? null) ? $directory['employees'] : array();
            $targetDirectoryRow = array();
            $directoryById = array();
            foreach ($directoryEmployees as $directoryEmployee) {
                $directoryEmployeeId = (int) ($directoryEmployee['employee_id'] ?? $directoryEmployee['id'] ?? 0);
                if ($directoryEmployeeId > 0) {
                    $directoryById[$directoryEmployeeId] = $directoryEmployee;
                }
                if ($directoryEmployeeId === $targetEmployeeId) {
                    $targetDirectoryRow = $directoryEmployee;
                }
            }

            $managerId = (int) ($targetDirectoryRow['reporting_manager_id'] ?? 0);
            if ($managerId > 0) {
                $manager = $directoryById[$managerId] ?? array();
                $payload['employeePeopleContext']['reporting_manager'] = array(
                    'employee_id' => $managerId,
                    'name' => (string) ($manager['display_name'] ?? $manager['name'] ?? $targetDirectoryRow['reporting_manager_name'] ?? ''),
                    'designation' => (string) ($manager['designation_name'] ?? ''),
                    'department' => (string) ($manager['department_name'] ?? ''),
                );
            }

            $departmentId = (int) ($record['department_id'] ?? 0);
            if ($departmentId > 0) {
                $departmentPage = $this->employeeModel->getDepartmentsPageData($brandId);
                foreach ((array) ($departmentPage['departments'] ?? array()) as $department) {
                    if ((int) ($department['id'] ?? 0) !== $departmentId) {
                        continue;
                    }
                    $hodId = (int) ($department['manager_user_id'] ?? 0);
                    if ($hodId > 0) {
                        $hod = $directoryById[$hodId] ?? array();
                        $payload['employeePeopleContext']['department_head'] = array(
                            'employee_id' => $hodId,
                            'name' => (string) ($hod['display_name'] ?? $hod['name'] ?? $department['manager_name'] ?? ''),
                            'designation' => (string) ($hod['designation_name'] ?? ''),
                            'department' => (string) ($hod['department_name'] ?? $department['department_name'] ?? ''),
                        );
                    }
                    break;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Record people context failed: ' . $e->getMessage());
        }

        $payload['employeeDetails'] = $this->redactEmployeeRecordForPermissions($record, $profilePermissions);
        $payload['employeeProfilePermissions'] = $profilePermissions;
        $payload['documentsSnapshot'] = is_array($documents) ? $documents : array();
        $payload['documentTypesSnapshot'] = is_array($documentTypes) ? $documentTypes : array();
        $payload['bankAccountsSnapshot'] = is_array($bankAccounts) ? $bankAccounts : array();
        $payload['auditSnapshot'] = is_array($activity) ? $activity : array();

        /* Reuse existing secured save endpoints; document reads use the
         * authenticated Employee Master stream route added by Phase 1. */
        if ($factorUserId > 0) {
            if (!empty($profilePermissions['is_own_profile'])) {
                if (!empty($profilePermissions['can_upload_documents'])) {
                    $payload['selfDocumentSaveUrl'] = $this->routeUrl(
                        'hrms/admin/employees/my-profile/documents/save'
                    );
                }

                if (!empty($profilePermissions['can_change_bank'])) {
                    $payload['selfBankSaveUrl'] = $this->routeUrl(
                        'hrms/admin/employees/my-profile/bank-accounts/save'
                    );
                }
            }

            if (!empty($profilePermissions['can_upload_documents'])) {
                $payload['factorDocumentSaveUrl'] = $this->routeUrl(
                    'hrms/admin/employees/factor-assets/' . $factorUserId . '/documents/save'
                );
            }
            if (!empty($profilePermissions['can_change_bank'])) {
                $payload['factorBankSaveUrl'] = $this->routeUrl(
                    'hrms/admin/employees/factor-assets/' . $factorUserId . '/bank-accounts/save'
                );
            }
        }

        $payload['statutoryProfile'] = array('status' => 'not_configured');
        $payload['salaryStructures'] = array();
        $payload['salaryTemplates'] = array();
        $payload['payrollHistory'] = array();
        $payload['statutorySaveUrl'] = '';
        $payload['salarySaveUrl'] = '';
        $payload['salaryLoadFailed'] = false;
        $payload['factorStatutoryDenied'] = false;
        $payload['factorStatutoryAvailable'] = true;
        $payload['factorStatutoryMessage'] = '';
        if ($targetEmployeeId > 0 && !empty($profilePermissions['can_view_statutory'])) {
            try {
                $statutory = new \App\Services\HRMS\HRMSStatutoryProfileService();
                $maskStatutory = empty($profilePermissions['can_manage_statutory']);
                $mergedStatutory = $this->runSensitiveFactorRead(
                    'statutory.read',
                    \App\Services\HRMS\FactorAssetContext::actorUserId(),
                    $factorUserId,
                    \App\Services\HRMS\FactorAssetContext::brandId(),
                    function () use ($statutory, $brandId, $targetEmployeeId, $factorUserId) {
                        return $statutory->getMerged($brandId, $targetEmployeeId, $factorUserId, false);
                    }
                );
                $payload['statutoryProfile'] = $statutory->present($mergedStatutory['profile'], $maskStatutory);
                $payload['factorStatutoryMessage'] = (string) ($mergedStatutory['factor_identifiers_message'] ?? '');
                $payload['factorStatutoryAvailable'] = !empty($mergedStatutory['factor_identifiers_available']);
                $payload['factorStatutoryDenied'] = $payload['factorStatutoryMessage'] !== ''
                    && stripos($payload['factorStatutoryMessage'], 'unavailable') === false
                    && stripos($payload['factorStatutoryMessage'], 'Identity linking') === false;
            } catch (\Throwable $e) {
                log_message('error', 'Employee statutory snapshot failed: ' . $e->getMessage());
                $payload['factorStatutoryAvailable'] = false;
                $payload['factorStatutoryMessage'] = 'Factor statutory API unavailable.';
            }
        }
        if ($targetEmployeeId > 0 && !empty($profilePermissions['can_view_salary'])) {
            try {
                $payrollModel = new \App\Models\HRMS\HRMSPayrollModel();
                $payload['salaryStructures'] = $payrollModel->listEmployeeSalaryStructures($brandId, $targetEmployeeId);
                $payload['payrollHistory'] = $payrollModel->listEmployeePayrollHistory($brandId, $targetEmployeeId);
                if (!empty($profilePermissions['can_manage_salary'])) {
                    $payload['salaryTemplates'] = $payrollModel->listSalaryTemplatesForSetup($brandId);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Employee salary snapshot failed: ' . $e->getMessage());
                $payload['salaryLoadFailed'] = true;
                $payload['salaryStructures'] = array();
            }
        }
        if ($targetEmployeeId > 0 && !empty($profilePermissions['can_manage_statutory'])) {
            $payload['statutorySaveUrl'] = $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/statutory/save');
        }
        if ($targetEmployeeId > 0 && !empty($profilePermissions['can_manage_salary'])) {
            $payload['salarySaveUrl'] = $this->routeUrl('hrms/admin/payroll/salary-structure/save');
        }

        return $payload;
    }

    private function getLegacyEmployeeDetailsPayload($brandId): array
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
        $canAccessDirectory = $this->canAccessEmployeeDirectory();
        $canSwitchEmployee = $canAccessDirectory && in_array($scope, array('all', 'department'), true);
        $searchText = trim((string) ($this->request->getGet('employee_search') ?? ''));

        $basePayload = array(
            'selectedEmployeeId' => $targetEmployeeId,
            'viewerEmployeeId' => $viewerId,
            'viewerScope' => $scope,
            'isOwnProfile' => $targetEmployeeId === $viewerId,
            'canSwitchEmployee' => $canSwitchEmployee,
            'canAccessDirectory' => $canAccessDirectory,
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
            'factorIdentityLinked' => false,
            'employeeIdentityVerifyUrl' => $this->routeUrl('hrms/admin/employees/verify-efactor'),
            'employeeIdentityLinkUrl' => $this->routeUrl('hrms/admin/employees/' . $targetEmployeeId . '/link-efactor'),
            'employeeInviteUrl' => $this->routeUrl('hrms/admin/employees/send-invitation'),
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerId <= 0) {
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
                'payslipHistory' => array(),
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

        $profilePermissions = $this->getEmployeeProfilePermissions(
            $context,
            $targetEmployeeId,
            $scope
        );
        $detailsPayload = $this->employeeModel->getEmployeeDetailsPageData(
            $brandId,
            $targetEmployeeId,
            $profilePermissions
        );
        $canonicalIdentity = !empty($profilePermissions['can_view_identity'])
            ? $this->profileService->getCanonicalIdentity($brandId, $targetEmployeeId)
            : array();
        $detailRecord = is_array($detailsPayload['employeeDetails'] ?? null)
            ? $detailsPayload['employeeDetails']
            : $targetRecord;
        $factorUserId = (int) ($detailRecord['factor_user_id'] ?? 0);
        $factorIdentityLinked = $factorUserId > 0;
        $documents = array();
        $documentTypes = array();
        $bankAccounts = array();
        $factorDocumentsAvailable = true;
        $factorBankAvailable = true;
        $factorDocumentsDenied = false;
        $factorBankDenied = false;
        $factorStatutoryDenied = false;
        $factorDocumentsMessage = '';
        $factorBankMessage = '';
        $factorStatutoryAvailable = true;
        $factorStatutoryMessage = '';

        if ($factorUserId <= 0) {
            $profilePermissions['can_upload_documents'] = false;
            $profilePermissions['can_change_bank'] = false;
        }

        if ($factorUserId > 0 && !empty($profilePermissions['can_view_documents'])) {
            $docResult = $this->runSensitiveFactorRead(
                'documents.read',
                \App\Services\HRMS\FactorAssetContext::actorUserId(),
                $factorUserId,
                \App\Services\HRMS\FactorAssetContext::brandId(),
                function () use ($factorUserId) {
                    return (new \App\Services\HRMS\FactorAssetHttpClient())->documentList(
                        $factorUserId,
                        \App\Services\HRMS\FactorAssetContext::actorUserId(),
                        \App\Services\HRMS\FactorAssetContext::brandId()
                    );
                }
            );
            $classified = $this->classifyFactorAssetResult(is_array($docResult) ? $docResult : array());
            if (empty($classified['ok'])) {
                $factorDocumentsAvailable = false;
                $factorDocumentsDenied = !empty($classified['denied']);
                $factorDocumentsMessage = (string) $classified['message'];
            } else {
                $documents = is_array($docResult['data']['documents'] ?? null) ? $docResult['data']['documents'] : array();
                $documents = $this->secureEmployeeDocumentUrls($documents, $targetEmployeeId);
            }
        }
        if ($factorUserId > 0 && !empty($profilePermissions['can_upload_documents'])) {
            $documentTypes = $this->employeeModel->getFactorDocumentTypes();
        }
        if ($factorUserId > 0 && !empty($profilePermissions['can_view_bank'])) {
            $bankResult = $this->runSensitiveFactorRead(
                'bank.read',
                \App\Services\HRMS\FactorAssetContext::actorUserId(),
                $factorUserId,
                \App\Services\HRMS\FactorAssetContext::brandId(),
                function () use ($factorUserId) {
                    return (new \App\Services\HRMS\FactorAssetHttpClient())->bankList(
                        $factorUserId,
                        \App\Services\HRMS\FactorAssetContext::actorUserId(),
                        \App\Services\HRMS\FactorAssetContext::brandId()
                    );
                }
            );
            $classified = $this->classifyFactorAssetResult(is_array($bankResult) ? $bankResult : array());
            if (empty($classified['ok'])) {
                $factorBankAvailable = false;
                $factorBankDenied = !empty($classified['denied']);
                $factorBankMessage = (string) $classified['message'];
            } else {
                $bankAccounts = is_array($bankResult['data']['accounts'] ?? null) ? $bankResult['data']['accounts'] : array();
            }
        }
        if ($factorUserId > 0 && !empty($profilePermissions['can_view_statutory'])) {
            try {
                $mergedStatutory = $this->runSensitiveFactorRead(
                    'statutory.read',
                    \App\Services\HRMS\FactorAssetContext::actorUserId(),
                    $factorUserId,
                    \App\Services\HRMS\FactorAssetContext::brandId(),
                    function () use ($brandId, $targetEmployeeId, $factorUserId) {
                        return (new \App\Services\HRMS\HRMSStatutoryProfileService())->getMerged(
                            $brandId,
                            $targetEmployeeId,
                            $factorUserId,
                            false
                        );
                    }
                );
                $factorStatutoryAvailable = !empty($mergedStatutory['factor_identifiers_available']);
                $factorStatutoryDenied = $factorStatutoryAvailable === false
                    && stripos((string) ($mergedStatutory['factor_identifiers_message'] ?? ''), 'permission') !== false;
                $factorStatutoryMessage = (string) ($mergedStatutory['factor_identifiers_message'] ?? '');
                if (!empty($mergedStatutory['profile'])) {
                    $detailsPayload['statutoryProfile'] = (new \App\Services\HRMS\HRMSStatutoryProfileService())->present(
                        $mergedStatutory['profile'],
                        empty($profilePermissions['can_manage_statutory'])
                    );
                }
            } catch (\Throwable $e) {
                $factorStatutoryAvailable = false;
                $factorStatutoryMessage = 'Factor statutory API unavailable.';
            }
        }

        if (isset($detailsPayload['profileFormSnapshot']) && is_array($detailsPayload['profileFormSnapshot'])) {
            if (empty($profilePermissions['can_view_bank'])) {
                $detailsPayload['profileFormSnapshot']['bank_account'] = '';
            }
            if (empty($profilePermissions['can_view_identity'])) {
                $detailsPayload['profileFormSnapshot']['id_proof'] = '';
            }
        }

        $attendanceSetupSnapshot = array();
        if (!empty($profilePermissions['can_view_attendance'])) {
            try {
                $attendanceSetupSnapshot = $this->organizationModel->getEffectiveAttendanceSetup(
                    $brandId,
                    $targetEmployeeId,
                    date('Y-m-d')
                );
            } catch (\Throwable $e) {
                log_message('error', 'Legacy Employee Details attendance setup failed: ' . $e->getMessage());
                $attendanceSetupSnapshot = array();
            }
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

        $employeeRelationsV2History = array();
        $employeeExitHistory = array();
        $canViewExitHistory = false;
        if ($isOtherEmployee) {
            if ($canViewEmployeeRelations) {
                try {
                    $employeeRelationsV2History = (new \App\Models\HRMS\EmployeeRelationsV2\EmployeeRelationsV2Model())->getEmployeeHistory(
                        $brandId, $targetEmployeeId, $viewerId, $hrCaseScopeMode
                    );
                } catch (\Throwable $e) { log_message('error', 'Employee Relations history failed: '.$e->getMessage()); }
            }
            $canViewExitHistory = \App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($hrCasePermissions, 'exit.cases.view');
            if ($canViewExitHistory) {
                try {
                    $employeeExitHistory = (new \App\Models\HRMS\ExitManagementV2\ExitManagementV2Model())->getEmployeeExitHistory($brandId, $targetEmployeeId);
                } catch (\Throwable $e) { log_message('error', 'Employee Exit history failed: '.$e->getMessage()); }
            }
        }

        return array_merge($basePayload, $detailsPayload, array(
            'employeeDetails' => $this->redactEmployeeRecordForPermissions($detailRecord, $profilePermissions),
            'isOwnProfile' => $targetEmployeeId === $viewerId,
            'employeeListHash' => 'employee-list',
            'employeeDetailsHash' => 'employee-details',
            'employeeMovementHash' => 'employee-movements',
            'employeeAttendanceModeUrl' => !empty($profilePermissions['can_manage_attendance_mode'])
                ? $this->routeUrl('hrms/admin/employees/attendance-mode')
                : '',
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
            'attendanceSetupSnapshot' => $attendanceSetupSnapshot,
            'factorIdentityLinked' => $factorIdentityLinked,
            'factorDocumentsAvailable' => $factorDocumentsAvailable,
            'factorBankAvailable' => $factorBankAvailable,
            'factorStatutoryAvailable' => $factorStatutoryAvailable,
            'factorDocumentsDenied' => $factorDocumentsDenied,
            'factorBankDenied' => $factorBankDenied,
            'factorStatutoryDenied' => $factorStatutoryDenied,
            'factorDocumentsMessage' => $factorDocumentsMessage,
            'factorBankMessage' => $factorBankMessage,
            'factorStatutoryMessage' => $factorStatutoryMessage,
            'employeeRelationsAccess' => array(
                'can_view' => $canViewEmployeeRelations,
                'can_create' => $canCreateEmployeeRelations,
                'scope_mode' => $hrCaseScopeMode,
            ),
            'employeeRelationsSummary' => $employeeRelationsSummary,
            'employeeRelationsV2History' => $employeeRelationsV2History,
            'employeeExitHistory' => $employeeExitHistory,
            'employeeExitAccess' => array('can_view' => $canViewExitHistory),
            'documentsSnapshot' => $documents,
            'documentTypesSnapshot' => $documentTypes,
            'bankAccountsSnapshot' => $bankAccounts,
            'canonicalIdentity' => is_array($canonicalIdentity) ? $canonicalIdentity : array(),
            'payslipHistory' => ($targetEmployeeId === $viewerId && !empty($profilePermissions['can_view_compensation']))
                ? $this->payrollModel->getReleasedPayslipsForEmployee($brandId, $targetEmployeeId, 24)
                : array(),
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
            return $this->targetBranchIsAssigned($context, $targetRecord);
        }

        if ($scope === 'department') {
            $viewerDepartmentId = (int) ($context['department_id'] ?? 0);
            $targetDepartmentId = (int) ($targetRecord['department_id'] ?? 0);
            $sameDepartment = $viewerDepartmentId > 0 && $targetDepartmentId > 0 && $viewerDepartmentId === $targetDepartmentId;
            return $sameDepartment && $this->targetBranchIsAssigned($context, $targetRecord);
        }

        return false;
    }

    /**
     * Owner and company-wide HR keep the whole company. Everyone else is
     * limited to the branches assigned on their HRMS record.
     */
    private function targetBranchIsAssigned(array $context, array $targetRecord): bool
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        $sessionBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '');
        return (new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService())
            ->actorMayOpenEmployee($brandId, $actorId, $sessionBranch, $targetRecord['branch_id'] ?? '');
    }

    /**
     * Additional branches are an admin assignment for an HR user or manager only.
     */
    private function keepAdditionalBranchesForHrManager($brandId, int $employeeId, array $data): array
    {
        if (!array_key_exists('additional_branch_ids', $data)) {
            return $data;
        }
        $context = $this->getHrmsContext();
        $status = (new \App\Services\HRMS\Employees\EmployeeDigitalAccessService())->status($brandId, $employeeId);
        $level = (string) ($status['access_level'] ?? 'employee');
        if (!$this->actorMayAssignAdditionalBranches($context) || !in_array($level, array('hr', 'manager'), true)) {
            unset($data['additional_branch_ids']);
        }
        return $data;
    }

    private function actorMayAssignAdditionalBranches(array $context): bool
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        $factorId = (int) ($context['factor_user_id'] ?? 0);
        if ($brandId === '' || $actorId <= 0) {
            return false;
        }
        if ((new \App\Services\HRMS\Employees\EmployeeBranchAuthorizationService())->isLocalHrmsAdministrator($actorId, $brandId)) {
            return true;
        }
        if ($factorId <= 0) {
            return false;
        }
        return (new \App\Services\HRMS\Authorization\FactorApiV1Client())->isBrandOwner($factorId, $brandId);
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

        $erpUserId = (int) ($record['factor_user_id'] ?? ($context['erp_user_id'] ?? ($context['user_id'] ?? 0)));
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
        $canEdit = EmployeePermissionResolver::can($permissions, 'directory.update');
        $canCreate = $canManage || $this->hasAnyHrmsPermission(array('users.create'));
        $canExport = $wildcard || $this->hasAnyHrmsPermission(array(
            'users.view',
            'users.manage',
            'employee_reports.view',
            'employee_reports.download',
        ));

        $canLifecycle = $wildcard
            || EmployeePermissionResolver::can($permissions, 'lifecycle.update')
            || $canEdit;
        $canDeactivate = $wildcard
            || EmployeePermissionResolver::can($permissions, 'directory.deactivate')
            || $canLifecycle;

        return array(
            'can_create' => $canCreate,
            'can_import' => $canCreate && $this->isEmployeeDigitalAdmin(),
            'can_edit' => $canEdit,
            'can_lifecycle' => $canLifecycle,
            'can_deactivate' => $canDeactivate,
            'can_manage_access' => $canEdit,
            'can_assign_manager_access' => $canEdit && $this->hasAnyHrmsPermission(array('roles_permissions.assign_users')),
            'can_export' => $canExport && $this->employeeTransferScope() !== 'self',
            'can_export_sensitive' => $canManage || $this->hasAnyHrmsPermission(array('users.identity.view')),
            'can_view_identity' => $canManage || $this->hasAnyHrmsPermission(array('users.identity.view')),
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
        $canViewStatutory = $isOwn || $wildcard || EmployeePermissionResolver::can($permissions, 'statutory.view');
        $canManageStatutory = $wildcard || EmployeePermissionResolver::can($permissions, 'statutory.manage');
        $canViewSalary = $isOwn || $wildcard || EmployeePermissionResolver::can($permissions, 'salary.view');
        $canManageSalary = $wildcard || EmployeePermissionResolver::can($permissions, 'salary.manage');
        $canViewCompensation = $canViewStatutory || $canViewSalary;
        $canManageCompensation = $canManageStatutory || $canManageSalary;
        $canViewIdentity = $canManageEmployees
            || $this->hasAnyHrmsPermission(array('users.identity.view'));
        $canLinkIdentity = !$isOwn
            && $this->isEmployeeDigitalAdmin()
            && EmployeePermissionResolver::can($permissions, 'identity.relink');
        /*
         * Bank details and employee documents follow the Roles & Permissions keys.
         * A department assignment does not grant them. Employees do not manage
         * their own bank or document files from Employee Master.
         */
        $canViewDocuments = !$isOwn && ($wildcard || EmployeePermissionResolver::can($permissions, 'documents.view'));
        $canUploadDocuments = !$isOwn && ($wildcard || EmployeePermissionResolver::can($permissions, 'documents.upload'));
        $canVerifyDocuments = !$isOwn && ($wildcard || EmployeePermissionResolver::can($permissions, 'documents.verify'));
        $canViewBank = !$isOwn && ($wildcard || EmployeePermissionResolver::can($permissions, 'bank.view'));
        $canManageBank = !$isOwn && ($wildcard || EmployeePermissionResolver::can($permissions, 'bank.manage'));
        $canViewAssets = $isOwn
            || $isDepartmentScope
            || $canManageEmployees
            || $this->hasAnyHrmsPermission(array('assets.view', 'employees.assets.view'));
        $canViewAudit = $canManageEmployees
            || $wildcard
            || $this->hasAnyHrmsPermission(array('users.audit.view', 'roles_permissions.audit.view'));
        $canStartMovement = $canEditEmployees
            || $this->hasAnyHrmsPermission(array('employees.movements.create', 'employees.movements.manage'));
        $canLifecycle = !$isOwn && (
            $wildcard
            || EmployeePermissionResolver::can($permissions, 'lifecycle.update')
            || $canEditEmployees
        );
        $canDeactivate = !$isOwn && (
            $wildcard
            || EmployeePermissionResolver::can($permissions, 'directory.deactivate')
            || $canLifecycle
        );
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
            'can_view_statutory' => $canViewStatutory,
            'can_manage_statutory' => !$isOwn && $canManageStatutory,
            'can_view_salary' => $canViewSalary,
            'can_manage_salary' => !$isOwn && $canManageSalary,
            'can_view_bank' => $canViewBank,
            'can_change_bank' => $canManageBank,
            'can_manage_factor_assets' => $canManageEmployees,
            'can_view_documents' => $canViewDocuments,
            'can_upload_documents' => $canUploadDocuments,
            'can_verify_documents' => $canVerifyDocuments,
            'can_view_assets' => $canViewAssets,
            'can_view_identity_status' => $isOwn || $canViewIdentity,
            'can_view_identity' => !$isOwn && $canViewIdentity,
            'can_link_identity' => $canLinkIdentity,
            'can_view_access' => $isOwn || $canManageEmployees,
            'can_view_audit' => !$isOwn && $canViewAudit,
            'can_request_profile_update' => $isOwn,
            'can_request_assignment_correction' => $isOwn,
            'can_edit_basic' => !$isOwn && $canEditEmployees,
            'can_lifecycle' => $canLifecycle,
            'can_deactivate' => $canDeactivate,
            'can_assign_additional_branches' => !$isOwn && $this->actorMayAssignAdditionalBranches($context),
            'can_assign_elevated_access' => !$isOwn && $this->actorMayAssignAdditionalBranches($context),
            'can_start_movement' => !$isOwn && $canStartMovement,
            'can_initiate_exit' => !$isOwn && $canInitiateExit,
            'can_message' => $canMessage,
            'can_record_manual_attendance' => $wildcard || $this->hasAnyHrmsPermission(array(
                'attendance.manual_mark',
                'attendance.manual.manage',
            )),
            'can_manage_attendance_mode' => !$isOwn && (
                $wildcard
                || $this->hasAnyHrmsPermission(array(
                    'organization_rules.manage',
                    'attendance.manage',
                    'attendance.daily.manage',
                ))
                || $canEditEmployees
            ),
            'can_review_face_duplicate' => in_array('attendance.face.duplicate_review', $permissions, true)
                || $this->currentActorIsCompanyOwner($context),
        );
    }

    /** Company Owner only. A wildcard permission does not count. */
    private function currentActorIsCompanyOwner(array $context): bool
    {
        $factorUserId = (int) ($context['factor_user_id'] ?? 0);
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? $this->getHrmsBrandId());
        if ($factorUserId <= 0 || $brand === '') {
            return false;
        }
        return (new \App\Services\HRMS\Authorization\FactorApiV1Client())->isBrandOwner($factorUserId, $brand);
    }

    private function runSensitiveFactorRead($operation, $actorId, $targetId, $brandId, callable $reader)
    {
        unset($operation, $actorId, $targetId, $brandId);
        return $reader();
    }

    private function classifyFactorAssetResult(array $result)
    {
        if (!empty($result['success'])) {
            return array('ok' => true, 'denied' => false, 'unavailable' => false, 'message' => '');
        }
        $denied = (string) ($result['outcome'] ?? '') === 'denied';
        return array(
            'ok' => false,
            'denied' => $denied,
            'unavailable' => !$denied,
            'message' => (string) ($result['message'] ?? ($denied
                ? 'You do not have permission to read this sensitive data.'
                : 'Factor service is unavailable.')),
        );
    }

    private function canAccessEmployeeDirectory(): bool
    {
        return EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.view');
    }

    private function redactEmployeeRecordForPermissions(array $record, array $permissions): array
    {
        if (empty($permissions['can_view_identity'])) {
            foreach (array(
                'factor_user_id', 'grid_id', 'external_user_id', 'erp_user_id', 'external_email',
                'erp_email', 'erp_display_name', 'factor_verified_at', 'biometric_code',
                'main_user_sync_status', 'main_user_sync_error', 'main_user_synced_at',
            ) as $field) {
                unset($record[$field]);
            }
        }

        if (empty($permissions['can_view_identity_status'])) {
            unset($record['identity_status']);
        }

        if (empty($permissions['can_view_access'])) {
            foreach (array('user_type', 'can_login', 'last_login_at', 'role_names') as $field) {
                unset($record[$field]);
            }
        }

        return $record;
    }

    private function secureEmployeeDocumentUrls(array $documents, int $employeeId): array
    {
        return $this->replaceDocumentFileUrls($documents, function (int $documentId, int $fileId) use ($employeeId): string {
            return $this->routeUrl(
                'hrms/admin/employees/' . $employeeId . '/documents/' . $documentId . '/files/' . $fileId
            );
        });
    }

    private function secureFactorDocumentUrls(array $documents, int $factorUserId): array
    {
        return $this->replaceDocumentFileUrls($documents, function (int $documentId, int $fileId) use ($factorUserId): string {
            return $this->routeUrl(
                'hrms/admin/employees/factor-assets/' . $factorUserId . '/documents/' . $documentId . '/files/' . $fileId
            );
        });
    }

    private function secureFactorDocumentSaveResult(array $result, int $factorUserId): array
    {
        $documentId = (int) ($result['document_id'] ?? 0);
        $files = is_array($result['files'] ?? null) ? $result['files'] : array();

        foreach ($files as $index => $file) {
            $fileId = (int) ($file['file_id'] ?? ($file['id'] ?? 0));
            $secureUrl = ($factorUserId > 0 && $documentId > 0 && $fileId > 0)
                ? $this->routeUrl(
                    'hrms/admin/employees/factor-assets/' . $factorUserId . '/documents/' . $documentId . '/files/' . $fileId
                )
                : '';
            $files[$index]['file_path'] = $secureUrl;
            $files[$index]['file_url'] = $secureUrl;
            $files[$index]['download_url'] = $secureUrl !== '' ? ($secureUrl . '?download=1') : '';
        }

        $result['files'] = $files;
        return $result;
    }

    private function replaceDocumentFileUrls(array $documents, callable $urlBuilder): array
    {
        foreach ($documents as $documentIndex => $document) {
            $documentId = (int) ($document['id'] ?? 0);
            $files = is_array($document['files'] ?? null) ? $document['files'] : array();

            foreach ($files as $fileIndex => $file) {
                $fileId = (int) ($file['id'] ?? 0);
                $secureUrl = ($documentId > 0 && $fileId > 0)
                    ? $urlBuilder($documentId, $fileId)
                    : '';
                $files[$fileIndex]['file_url'] = $secureUrl;
                $files[$fileIndex]['file_path'] = $secureUrl;
                $files[$fileIndex]['download_url'] = $secureUrl !== '' ? ($secureUrl . '?download=1') : '';
                unset($files[$fileIndex]['file_hash'], $files[$fileIndex]['stored_name']);
            }

            $documents[$documentIndex]['files'] = $files;
        }

        return $documents;
    }

    public function saveStatutoryProfile($employeeId = 0)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $employeeId = (int) $employeeId;
        $brandId = $this->getHrmsBrandId();
        $record = $this->employeeRecordModel->getEmployeeRecord($brandId, $employeeId);
        if (empty($record) || (int) ($record['id'] ?? 0) !== $employeeId) {
            return $this->hrmsJsonError('Employee profile was not found for this company.', 404);
        }
        $permissions = $this->getEmployeeProfilePermissions($this->getHrmsContext(), $employeeId, 'all');
        if (empty($permissions['can_manage_statutory']) || !empty($permissions['is_own_profile'])) {
            return $this->hrmsJsonError('You cannot change statutory applicability.', 403);
        }
        $result = (new \App\Services\HRMS\HRMSStatutoryProfileService())->save(
            $brandId,
            $employeeId,
            $this->getRequestData(),
            $this->getHrmsUserId(),
            true,
            (int) ($record['factor_user_id'] ?? 0)
        );
        if (empty($result['success'])) {
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save statutory details.'), 422);
        }
        return $this->hrmsJsonSuccess($result, 'Statutory details saved.');
    }

    private function streamEmployeeDocumentFile(array $file, int $factorUserId)
    {
        $encoded = (string) ($file['content_base64'] ?? '');
        if ($encoded !== '') {
            $binary = base64_decode($encoded, true);
            if ($binary === false || $binary === '') {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }
            $allowedMimeTypes = array('application/pdf', 'image/jpeg', 'image/png', 'image/webp');
            $mimeType = strtolower(trim((string) ($file['mime_type'] ?? '')));
            if (!in_array($mimeType, $allowedMimeTypes, true)) {
                return $this->hrmsJsonError('Employee document was not found.', 404);
            }
            $name = basename(str_replace('\\', '/', (string) ($file['original_name'] ?? 'employee-document')));
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
            if ($name === '' || $name === null) {
                $name = 'employee-document';
            }
            $download = in_array(strtolower((string) ($this->request->getGet('download') ?? '')), array('1', 'true', 'yes'), true);
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"')
                ->setHeader('Content-Length', (string) strlen($binary))
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setBody($binary);
        }
        $storageReference = trim((string) ($file['file_path'] ?? ($file['file_url'] ?? '')));
        if ($factorUserId <= 0 || $storageReference === '') {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        $storage = new HRMSStorageService();
        try {
            $storageKey = $storage->normalizeStorageKey($storageReference);
        } catch (\Throwable $e) {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        if (!$this->isEmployeeDocumentStorageKeyAllowed($storageKey, $factorUserId)) {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        $readers = array();
        if (strpos($storageKey, 'hrms/employees/') === 0) {
            $readers[] = HRMSStorageService::webFiles();
        }
        $readers[] = $storage;
        $absolutePath = '';
        $reader = $storage;
        foreach ($readers as $candidate) {
            $found = $candidate->resolveExistingFile($storageReference);
            if ($found !== '' && is_file($found) && is_readable($found)) {
                $absolutePath = $found;
                $reader = $candidate;
                break;
            }
        }
        if ($absolutePath === '') {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        $binary = $reader->readAuthorizedBytes($absolutePath);
        if ($binary === '') {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        $allowedMimeTypes = array('application/pdf', 'image/jpeg', 'image/png', 'image/webp');
        $mimeType = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mimeType = (string) @finfo_buffer($finfo, $binary);
                @finfo_close($finfo);
            }
        }
        if ($mimeType === '' || !in_array($mimeType, $allowedMimeTypes, true)) {
            $mimeType = strtolower(trim((string) ($file['mime_type'] ?? '')));
        }
        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            return $this->hrmsJsonError('Employee document was not found.', 404);
        }

        $name = basename(str_replace('\\', '/', (string) ($file['original_name'] ?? 'employee-document')));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
        if ($name === '' || $name === null) {
            $name = 'employee-document';
        }
        $download = in_array(strtolower((string) ($this->request->getGet('download') ?? '')), array('1', 'true', 'yes'), true);
        $disposition = $download ? 'attachment' : 'inline';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mimeType)
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $name . '"')
            ->setHeader('Content-Length', (string) strlen($binary))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody($binary);
    }

    private function isEmployeeDocumentStorageKeyAllowed(string $storageKey, int $factorUserId): bool
    {
        if ($factorUserId <= 0 || strpos($storageKey, '..') !== false) {
            return false;
        }

        foreach (array(
            'users/' . $factorUserId . '/hrms/employee-master/employment-documents/',
            'users/' . $factorUserId . '/hrms/personal_docs/',
        ) as $prefix) {
            if (strpos($storageKey, $prefix) === 0) {
                return true;
            }
        }

        return preg_match(
            '#^hrms/employees/[A-Za-z][A-Za-z0-9_-]{3,59}/documents/' . $factorUserId . '/#',
            $storageKey
        ) === 1;
    }

    private function guardEmployeeDebugEndpoint()
    {
        if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
            return $this->hrmsJsonError('Not found.', 404);
        }

        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->isHrmsBrandAdminContext($this->getHrmsContext())) {
            return $this->hrmsJsonError('Not found.', 404);
        }

        return null;
    }

    private function getDepartmentsPayload($brandId): array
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
        $permissions = $this->getHrmsPermissions();
        $owner = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->isBrandOwner(
            $this->getHrmsFactorUserId(),
            $brandId
        );
        $payload['canManageDepartments'] = \App\Services\HRMS\Employees\EmployeePermissionResolver::can(
            $permissions,
            'setup.departments.manage'
        );
        $payload['canDeactivateDepartmentEmployees'] = $owner || \App\Services\HRMS\Employees\EmployeePermissionResolver::can($permissions, 'directory.deactivate');
        $payload['canRestoreDepartmentEmployees'] = $owner || \App\Services\HRMS\Employees\EmployeePermissionResolver::can($permissions, 'lifecycle.update');
        $payload['departmentReconciliation'] = array();
        try {
            $context = $this->getHrmsContext();
            $payload['departmentReconciliation'] = (new \App\Services\HRMS\Employees\DepartmentLifecycleService())->reconciliation(
                $brandId,
                $this->getHrmsUserId(),
                \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '')
            );
        } catch (\Throwable $e) {
            log_message('error', 'Department reconciliation could not be loaded: ' . $e->getMessage());
        }
        $payload["departmentCreateUrl"] = $this->routeUrl("hrms/admin/departments/store");
        $payload["departmentUpdateUrl"] = $this->routeUrl("hrms/admin/departments/update/{id}");
        $payload["departmentDeleteUrl"] = $this->routeUrl("hrms/admin/departments/delete/{id}");
        $payload["departmentLifecycleUrl"] = $this->routeUrl("hrms/admin/departments/lifecycle");

        return $payload;
    }

    private function getDesignationsPayload($brandId): array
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
        $coverage = $this->employeeModel->getWorkforceCoverage($brandId);
        $coverageByDesignation = array();
        foreach (($coverage['rows'] ?? array()) as $row) {
            $designationId = (int) ($row['designation_id'] ?? 0);
            if ($designationId <= 0) { continue; }
            if (!isset($coverageByDesignation[$designationId])) {
                $coverageByDesignation[$designationId] = array(
                    'approved_headcount' => 0,
                    'current_employees' => 0,
                    'joining_soon' => 0,
                );
            }
            $coverageByDesignation[$designationId]['approved_headcount'] += (int) ($row['planned_headcount'] ?? 0);
            $coverageByDesignation[$designationId]['current_employees'] += (int) ($row['active_employees'] ?? 0);
            $coverageByDesignation[$designationId]['joining_soon'] += (int) ($row['joining_soon'] ?? 0);
        }
        foreach (($payload['designations'] ?? array()) as $index => $designation) {
            $designationId = (int) ($designation['id'] ?? 0);
            $row = $coverageByDesignation[$designationId] ?? array(
                'approved_headcount' => 0,
                'current_employees' => (int) ($designation['employees'] ?? 0),
                'joining_soon' => 0,
            );
            $row['available_vacancies'] = max(0,
                (int) $row['approved_headcount'] - (int) $row['current_employees'] - (int) $row['joining_soon']
            );
            $payload['designations'][$index] = array_merge($designation, $row);
        }
        $payload['headcountCoverage'] = $coverage;
        $payload["departmentsRaw"] = $this->employeeModel->getDepartmentsRaw($brandId);
        $payload["designationsRaw"] = $this->employeeModel->getDesignationsRaw($brandId);
        $payload['canManageDesignations'] = \App\Services\HRMS\Employees\EmployeePermissionResolver::can(
            $this->getHrmsPermissions(),
            'setup.designations.manage'
        );
        $payload["designationCreateUrl"] = $this->routeUrl("hrms/admin/designations/store");
        $payload["designationUpdateUrl"] = $this->routeUrl("hrms/admin/designations/update/{id}");
        $payload["designationDeleteUrl"] = $this->routeUrl("hrms/admin/designations/delete/{id}");

        return $payload;
    }

    private function getDepartmentDetailsPayload($brandId): array
    {
        $departmentId = (int) ($this->request->getGet('department_id') ?? 0);

        $payload = array(
            'departmentDetail' => array(),
            'departmentDesignations' => array(),
            'departmentEmployees' => array(),
            'departmentSummary' => array(
                'employees' => 0,
                'designations' => 0,
                'approved_headcount' => 0,
                'joining_soon' => 0,
                'vacancies' => 0,
            ),
            'notFound' => false,
            'requestedDepartmentId' => $departmentId,
        );

        if ($departmentId <= 0) {
            $payload['notFound'] = true;
            return $payload;
        }

        $departmentsPayload = $this->getDepartmentsPayload($brandId);
        foreach (($departmentsPayload['departments'] ?? array()) as $department) {
            if ((int) ($department['id'] ?? 0) === $departmentId) {
                $payload['departmentDetail'] = $department;
                break;
            }
        }

        if (empty($payload['departmentDetail'])) {
            $payload['notFound'] = true;
            return $payload;
        }

        $designationsPayload = $this->getDesignationsPayload($brandId);
        $designationRows = array();
        $approved = 0;
        $joining = 0;
        $vacancies = 0;

        foreach (($designationsPayload['designations'] ?? array()) as $designation) {
            if ((int) ($designation['department_id'] ?? 0) !== $departmentId) {
                continue;
            }

            $designationRows[] = $designation;
            $approved += (int) ($designation['approved_headcount'] ?? 0);
            $joining += (int) ($designation['joining_soon'] ?? 0);
            $vacancies += (int) ($designation['available_vacancies'] ?? 0);
        }

        usort($designationRows, static function (array $a, array $b): int {
            return strcasecmp(
                (string) ($a['designation_name'] ?? $a['title'] ?? ''),
                (string) ($b['designation_name'] ?? $b['title'] ?? '')
            );
        });

        $directory = $this->getDirectoryPageDataForActor($brandId);
        $employees = array();
        foreach (($directory['employees'] ?? array()) as $employee) {
            if ((int) ($employee['department_id'] ?? 0) !== $departmentId) {
                continue;
            }
            if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
                continue;
            }
            $employees[] = $employee;
        }

        usort($employees, static function (array $a, array $b): int {
            return strcasecmp(
                (string) ($a['display_name'] ?? $a['name'] ?? ''),
                (string) ($b['display_name'] ?? $b['name'] ?? '')
            );
        });

        $hodId = (int) ($payload['departmentDetail']['manager_user_id'] ?? 0);
        if ($hodId > 0) {
            foreach (($directory['employees'] ?? array()) as $employee) {
                if ((int) ($employee['employee_id'] ?? 0) === $hodId) {
                    $payload['departmentDetail']['hod_employee'] = $employee;
                    break;
                }
            }
        }

        $payload['departmentDesignations'] = $designationRows;
        $payload['departmentEmployees'] = $employees;
        $payload['departmentSummary'] = array(
            'employees' => count($employees),
            'designations' => count($designationRows),
            'approved_headcount' => $approved,
            'joining_soon' => $joining,
            'vacancies' => $vacancies,
        );

        $permissions = $this->getHrmsPermissions();
        $payload['branchesRaw'] = is_array($departmentsPayload['branchesRaw'] ?? null) ? $departmentsPayload['branchesRaw'] : array();
        $payload['managerUsersRaw'] = is_array($departmentsPayload['managerUsersRaw'] ?? null) ? $departmentsPayload['managerUsersRaw'] : array();
        $payload['allDesignations'] = is_array($designationsPayload['designations'] ?? null) ? $designationsPayload['designations'] : array();
        $payload['departmentUpdateUrl'] = $this->routeUrl('hrms/admin/departments/update/' . $departmentId);
        $payload['departmentLifecycleUrl'] = $this->routeUrl('hrms/admin/departments/lifecycle/' . $departmentId);
        $payload['designationCreateUrl'] = $this->routeUrl('hrms/admin/designations/store');
        $owner = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->isBrandOwner($this->getHrmsFactorUserId(), $brandId);
        $payload['detailPermissions'] = array(
            'can_manage_department' => EmployeePermissionResolver::can($permissions, 'setup.departments.manage'),
            'can_manage_designations' => EmployeePermissionResolver::can($permissions, 'setup.designations.manage'),
            'can_deactivate_employees' => $owner || EmployeePermissionResolver::can($permissions, 'directory.deactivate'),
            'can_restore_employees' => $owner || EmployeePermissionResolver::can($permissions, 'lifecycle.update'),
        );

        return $payload;
    }

    private function getDesignationDetailsPayload($brandId): array
    {
        $designationId = (int) ($this->request->getGet('designation_id') ?? 0);

        $payload = array(
            'designationDetail' => array(),
            'designationEmployees' => array(),
            'designationSummary' => array(
                'approved_headcount' => 0,
                'current_employees' => 0,
                'joining_soon' => 0,
                'vacancies' => 0,
            ),
            'departmentDetail' => array(),
            'notFound' => false,
            'requestedDesignationId' => $designationId,
        );

        if ($designationId <= 0) {
            $payload['notFound'] = true;
            return $payload;
        }

        $designationsPayload = $this->getDesignationsPayload($brandId);
        foreach (($designationsPayload['designations'] ?? array()) as $designation) {
            if ((int) ($designation['id'] ?? 0) === $designationId) {
                $payload['designationDetail'] = $designation;
                break;
            }
        }

        if (empty($payload['designationDetail'])) {
            $payload['notFound'] = true;
            return $payload;
        }

        $departmentId = (int) ($payload['designationDetail']['department_id'] ?? 0);
        $departmentsPayload = $this->getDepartmentsPayload($brandId);
        if ($departmentId > 0) {
            foreach (($departmentsPayload['departments'] ?? array()) as $department) {
                if ((int) ($department['id'] ?? 0) === $departmentId) {
                    $payload['departmentDetail'] = $department;
                    break;
                }
            }
        }

        $directory = $this->getDirectoryPageDataForActor($brandId);
        $employees = array();
        foreach (($directory['employees'] ?? array()) as $employee) {
            if ((int) ($employee['designation_id'] ?? 0) !== $designationId) {
                continue;
            }
            if (strtolower((string) ($employee['status'] ?? '')) !== 'active') {
                continue;
            }
            $employees[] = $employee;
        }

        usort($employees, static function (array $a, array $b): int {
            return strcasecmp(
                (string) ($a['display_name'] ?? $a['name'] ?? ''),
                (string) ($b['display_name'] ?? $b['name'] ?? '')
            );
        });

        $payload['designationEmployees'] = $employees;
        $payload['designationSummary'] = array(
            'approved_headcount' => (int) ($payload['designationDetail']['approved_headcount'] ?? 0),
            'current_employees' => count($employees),
            'joining_soon' => (int) ($payload['designationDetail']['joining_soon'] ?? 0),
            'vacancies' => max(
                0,
                (int) ($payload['designationDetail']['approved_headcount'] ?? 0)
                - count($employees)
                - (int) ($payload['designationDetail']['joining_soon'] ?? 0)
            ),
        );

        $permissions = $this->getHrmsPermissions();
        $payload['departmentsRaw'] = is_array($departmentsPayload['departments'] ?? null) ? $departmentsPayload['departments'] : array();
        $payload['designationsRaw'] = is_array($designationsPayload['designations'] ?? null) ? $designationsPayload['designations'] : array();
        $payload['designationUpdateUrl'] = $this->routeUrl('hrms/admin/designations/update/' . $designationId);
        $payload['detailPermissions'] = array(
            'can_manage_designation' => EmployeePermissionResolver::can($permissions, 'setup.designations.manage'),
            'can_manage_headcount' => EmployeePermissionResolver::can($permissions, 'setup.designations.manage'),
            'can_recruit' => RecruitmentPermissionResolver::can($permissions, 'jobs.view')
                || RecruitmentPermissionResolver::can($permissions, 'workforce.view'),
        );

        return $payload;
    }

    private function getHeadcountPlanPayload($brandId): array
    {
        $payload = method_exists($this->employeeModel, "getHeadcountPlanPageData")
            ? $this->employeeModel->getHeadcountPlanPageData($brandId)
            : array("plans" => array(), "coverage" => array("summary" => array(), "rows" => array()), "lookups" => array());

        $payload["headcountDataUrl"] = $this->routeUrl("hrms/admin/headcount-plan/data");
        $payload["headcountSaveUrl"] = $this->routeUrl("hrms/admin/headcount-plan/save");
        $payload["headcountStatusUrl"] = $this->routeUrl("hrms/admin/headcount-plan/status");

        return $payload;
    }

    private function getBranchesPayload($brandId): array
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

    /**
     * Normalize multi-select / CSV / JSON additional branch payload.
     *
     * @param array $data
     * @return array
     */
    private function normalizeAdditionalBranchIds(array $data): array
    {
        if (!array_key_exists('additional_branch_ids', $data)
            && !array_key_exists('additional_branch_ids[]', $data)
        ) {
            return $data;
        }

        $raw = $data['additional_branch_ids'] ?? ($data['additional_branch_ids[]'] ?? array());
        $service = new \App\Services\HRMS\Employees\EmployeeBranchAssignmentService();
        $data['additional_branch_ids'] = $service->normalizeBranchList($raw);
        unset($data['additional_branch_ids[]']);

        return $data;
    }

    /**
     * Server-side scope gate for both primary and additional branches.
     * Requires an active ERP HRMS owner/admin grant and permits a verified
     * Factor owner to manage all branches in the owned company.
     */
    private function assertAuthorizedEmployeeBranchPayload($brandId, int $actorHrmsId, array $data): void
    {
        $ids = array();
        if (array_key_exists('branch_id', $data) && trim((string) $data['branch_id']) !== '') {
            $ids[] = $data['branch_id'];
        }
        if (array_key_exists('additional_branch_ids', $data)) {
            foreach ((array) $data['additional_branch_ids'] as $id) {
                $ids[] = $id;
            }
        }
        if ($ids) {
            (new \App\Services\HRMS\Employees\EmployeeBranchAuthorizationService())
                ->assertAllowed($brandId, $actorHrmsId, array_values(array_unique($ids)));
        }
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
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '');
            if ($branchId === '') {
                return "Branch is required.";
            }
            $branchOk = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->branchStatus($this->getHrmsBrandId(), $branchId);
            if (empty($branchOk['active'])) {
                return 'Branch must be active and belong to the current company.';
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

        $brandId = $this->getHrmsBrandId();
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '');
        if ($branchId === '') {
            return 'Branch is required for department.';
        }
        $branchOk = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
            ->branchStatus($brandId, $branchId);
        if (empty($branchOk['active'])) {
            return 'Department must belong to an active branch in the current brand.';
        }
        $hodId = (int) ($data['manager_user_id'] ?? 0);
        if ($hodId > 0) {
            $hod = $this->dbFetchAll(
                "SELECT id,branch_id FROM hrms_users WHERE id=? AND brand_id=? AND user_type='employee' AND status='active' LIMIT 1",
                array($hodId, $brandId)
            );
            if (empty($hod)) {
                return 'HOD must be an active employee in the current brand.';
            }
            $hodBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($hod[0]['branch_id'] ?? '');
            if ($hodBranch !== '' && $hodBranch !== $branchId) {
                return 'HOD must belong to the selected branch.';
            }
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

        $brandId = $this->getHrmsBrandId();
        $requestedStatus = strtolower(trim((string) ($data['status'] ?? 'active')));
        $allowInactiveScope = $isUpdate && $requestedStatus === 'inactive';
        // Department is HRMS operational data; Factor branch is resolved separately
        // through the existing default Factor connection, not a hardcoded schema join.
        $departmentSql = "SELECT id,branch_id,status department_status
                          FROM hrms_departments WHERE id=? AND brand_id=?";
        if (!$allowInactiveScope) {
            $departmentSql .= " AND status='active'";
        }
        $departmentSql .= ' LIMIT 1';
        $department = $this->dbFetchAll($departmentSql, array($departmentId, $brandId));
        if (empty($department)) {
            return $allowInactiveScope
                ? 'Designation department/branch was not found in the current brand.'
                : 'Designation must belong to an active department and branch in the current brand.';
        }
        $departmentBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($department[0]['branch_id'] ?? '');
        if ($departmentBranchId === '') {
            return 'Designation department has no valid Factor branch.';
        }
        if ($allowInactiveScope) {
            // Deactivation may reference an inactive but existing Factor branch.
            $factorBranch = \Config\Database::connect()->table('branches')
                ->select('id')->where('brand_id', $brandId)
                ->where('id', $departmentBranchId)->limit(1)->get()->getRowArray();
            $validBranch = !empty($factorBranch['id']);
        } else {
            $branchStatus = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->branchStatus($brandId, $departmentBranchId);
            $validBranch = !empty($branchStatus['active']);
        }
        if (!$validBranch) {
            return 'Designation department/branch was not found in the current brand.';
        }
        $reportsToId = (int) ($data['reports_to_designation_id'] ?? 0);
        if ($reportsToId > 0) {
            $currentDesignationId = (int) ($data['designation_id'] ?? 0);
            if ($currentDesignationId > 0 && $reportsToId === $currentDesignationId) {
                return 'A designation cannot report to itself.';
            }
            $reportsTo = $this->dbFetchAll(
                "SELECT id FROM hrms_designations WHERE id=? AND brand_id=? AND status='active' LIMIT 1",
                array($reportsToId, $brandId)
            );
            if (empty($reportsTo)) {
                return 'Reports To Role must be an active designation in the current brand.';
            }
        }

        if (array_key_exists('approved_headcount', $data)) {
            $approved = filter_var($data['approved_headcount'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 0, 'max_range' => 100000)));
            if ($approved === false) {
                return 'Approved Headcount must be a whole number between 0 and 100000.';
            }
        }

        return null;
    }

    private function saveDesignationApprovedHeadcount($brandId, int $designationId, array $data, int $actorId): void
    {
        if (!array_key_exists('approved_headcount', $data)) {
            return;
        }
        $approved = max(0, (int) $data['approved_headcount']);
        $scope = $this->dbFetchAll(
            "SELECT des.department_id,d.branch_id FROM hrms_designations des
             INNER JOIN hrms_departments d ON d.id=des.department_id AND d.brand_id=des.brand_id
             WHERE des.id=? AND des.brand_id=? LIMIT 1",
            array($designationId, $brandId)
        );
        if (empty($scope)) {
            throw new \InvalidArgumentException('Designation headcount scope was not found.');
        }
        $other = $this->dbFetchAll(
            "SELECT COALESCE(SUM(planned_headcount),0) total FROM hrms_headcount_plans
             WHERE brand_id=? AND designation_id=? AND status='active' AND employment_type<>'full_time'",
            array($brandId, $designationId)
        );
        $fullTimeApproved = max(0, $approved - (int) ($other[0]['total'] ?? 0));
        $this->employeeModel->saveHeadcountPlan($brandId, $actorId, array(
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($scope[0]['branch_id'] ?? ''),
            'department_id' => (int) ($scope[0]['department_id'] ?? 0),
            'designation_id' => $designationId,
            'employment_type' => 'full_time',
            'planned_headcount' => $fullTimeApproved,
            'minimum_headcount' => 0,
            'status' => 'active',
            'reason' => 'Managed from Employee Master Designations.',
            'notes' => 'Approved headcount edited from the simplified Designations workspace.',
        ));
    }


    private function hardDeleteEmployeeDirect($brandId, int $employeeId): bool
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

    private function insertDepartmentDirect($brandId, array $data): int
    {
        return $this->dbInsert("hrms_departments", [
            "brand_id"         => $brandId,
            "branch_id"        => \App\Services\HRMS\Authorization\FactorBranchId::normalize($data["branch_id"] ?? '') ?: null,
            "department_name"  => $this->cleanString($data["department_name"] ?? ""),
            "department_code"  => $this->nullIfEmpty($data["department_code"] ?? null),
            "manager_user_id"  => $this->intOrNull($data["manager_user_id"] ?? null),
            "description"      => $this->nullIfEmpty($data["description"] ?? null),
            "status"           => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "created_at"       => $this->now(),
            "updated_at"       => $this->now(),
        ]);
    }

    private function updateDepartmentDirect($brandId, int $departmentId, array $data): bool
    {
        throw new \DomainException('Department status changes must use the department lifecycle.');
    }

    private function softDeleteDepartmentDirect($brandId, int $departmentId): bool
    {
        throw new \DomainException('Department deactivation must use the department lifecycle.');
    }

    /** @param array<string,mixed> $data @return array<string,mixed>|null */
    private function applyDepartmentStatusFromRequest($brandId, int $departmentId, int $actorId, array $data): ?array
    {
        if (!array_key_exists('status', $data)) {
            return null;
        }
        $requested = strtolower(trim((string) $data['status']));
        if (!in_array($requested, array('active', 'inactive'), true)) {
            return null;
        }
        $rows = $this->dbFetchAll(
            'SELECT status FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1',
            array($departmentId, $brandId)
        );
        if (empty($rows)) {
            throw new \DomainException('Department was not found in this company.');
        }
        if (strtolower((string) ($rows[0]['status'] ?? '')) === $requested) {
            return null;
        }
        return (new \App\Services\HRMS\Employees\DepartmentLifecycleService())->apply(
            $brandId,
            $departmentId,
            $actorId,
            $this->departmentLifecycleInput($data, $requested === 'inactive' ? 'deactivate' : 'activate')
        );
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function departmentLifecycleInput(array $data, $action): array
    {
        $context = $this->getHrmsContext();
        $restore = $data['restore_employees'] ?? false;
        return array(
            'action' => $action,
            'reason' => (string) ($data['lifecycle_reason'] ?? ($data['reason'] ?? '')),
            'restore_employees' => $restore === true || $restore === 1 || $restore === '1',
            'repair' => !empty($data['repair']) || $action === 'repair',
            'session_branch' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? ''),
        );
    }

    private function insertDesignationDirect($brandId, array $data): int
    {
        return $this->dbInsert("hrms_designations", [
            "brand_id"                  => $brandId,
            "department_id"             => (int) ($data["department_id"] ?? 0),
            "reports_to_designation_id" => $this->intOrNull($data["reports_to_designation_id"] ?? null),
            "designation_name"          => $this->cleanString($data["designation_name"] ?? ""),
            "designation_code"          => $this->nullIfEmpty($data["designation_code"] ?? null),
            "pay_grade"                 => $this->nullIfEmpty($data["pay_grade"] ?? null),
            "description"               => $this->nullIfEmpty($data["description"] ?? null),
            "status"                    => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "created_at"                => $this->now(),
            "updated_at"                => $this->now(),
        ]);
    }

    private function updateDesignationDirect($brandId, int $designationId, array $data): bool
    {
        return $this->dbUpdate("hrms_designations", [
            "department_id"             => (int) ($data["department_id"] ?? 0),
            "reports_to_designation_id" => $this->intOrNull($data["reports_to_designation_id"] ?? null),
            "designation_name"          => $this->cleanString($data["designation_name"] ?? ""),
            "designation_code"          => $this->nullIfEmpty($data["designation_code"] ?? null),
            "pay_grade"                 => $this->nullIfEmpty($data["pay_grade"] ?? null),
            "description"               => $this->nullIfEmpty($data["description"] ?? null),
            "status"                    => $this->normalizeSimpleStatus($data["status"] ?? "active"),
            "updated_at"                => $this->now(),
        ], [
            "id"       => $designationId,
            "brand_id" => $brandId,
        ]);
    }

    private function softDeleteDesignationDirect($brandId, int $designationId): bool
    {
        return $this->dbUpdate("hrms_designations", [
            "status"     => "inactive",
            "updated_at" => $this->now(),
        ], [
            "id"       => $designationId,
            "brand_id" => $brandId,
        ]);
    }

    private function enrichEmployeePayload($brandId, array $payload): array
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
                $payload["employees"][$index]["branch_id"] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row["branch_id"] ?? '');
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

    private function enrichDepartmentsPayload($brandId, array $payload): array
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
                $payload["departments"][$index]["branch_id"] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row["branch_id"] ?? '');
                $payload["departments"][$index]["manager_user_id"] = (int) ($row["manager_user_id"] ?? 0);
                $payload["departments"][$index]["department_name"] = (string) ($row["department_name"] ?? "");
                $payload["departments"][$index]["department_code"] = (string) ($row["department_code"] ?? "");
                $payload["departments"][$index]["description"] = (string) ($row["description"] ?? "");
                $payload["departments"][$index]["status"] = ucfirst((string) ($row["status"] ?? "active"));
            }
        }

        return $payload;
    }

    private function enrichDesignationsPayload($brandId, array $payload): array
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

    private function getManagerUsersRaw($brandId): array
    {
        return $this->dbFetchAll(
            "SELECT id, display_name, employee_code, work_email, user_type, branch_id, department_id, designation_id FROM hrms_users WHERE brand_id = ? AND status = 'active' AND user_type = 'employee' ORDER BY display_name ASC LIMIT 500",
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

    private function guardFactorAssetRequest($intent = 'factor_assets.manage')
    {
        if (method_exists($this, 'requireHrmsLogin')) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }

        if ($loginError && $loginError !== true) {
            return $loginError;
        }
        $this->getHrmsBrandId();

        if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission for this employee action.', 403);
        }

        return null;
    }

    /** Access actions require local employee-management permission, not identity-relink permission. */
    private function guardEmployeeAccessRequest()
    {
        $loginError = method_exists($this, 'requireHrmsLogin')
            ? $this->requireHrmsLogin() : $this->requireHrmsAjaxLogin();
        if ($loginError && $loginError !== true) {
            return $loginError;
        }
        if (!$this->isEmployeeDigitalAdmin()
            || !EmployeePermissionResolver::can($this->getHrmsPermissions(), 'directory.update')) {
            return $this->hrmsJsonError('You do not have permission to manage employee HRMS access.', 403);
        }
        return null;
    }

    private function guardEmployeeIdentityRelinkRequest()
    {
        if (method_exists($this, 'requireHrmsLogin')) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }

        if ($loginError && $loginError !== true) {
            return $loginError;
        }

        if (!EmployeePermissionResolver::can($this->getHrmsPermissions(), 'identity.relink')) {
            return $this->hrmsJsonError('You do not have permission to link employee identities.', 403);
        }
        if (!$this->isEmployeeDigitalAdmin()) {
            return $this->hrmsJsonError('You do not have permission to link employee identities.', 403);
        }

        return null;
    }

    private function guardEmployeeInvitationRequest()
    {
        if (method_exists($this, 'requireHrmsLogin')) {
            $loginError = $this->requireHrmsLogin();
        } else {
            $loginError = $this->requireHrmsAjaxLogin();
        }

        if ($loginError && $loginError !== true) {
            return $loginError;
        }

        $permissions = $this->getHrmsPermissions();
        if (
            !EmployeePermissionResolver::can($permissions, 'directory.create')
            && !EmployeePermissionResolver::can($permissions, 'identity.relink')
        ) {
            return $this->hrmsJsonError('You do not have permission to invite employee identities.', 403);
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

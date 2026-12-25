<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceEmployeeDirectoryModel;
use App\Services\finance\FinanceAuditService;
use App\Services\finance\FinanceEfactorIdentityApiService;
use App\Services\finance\FinanceInvitationMailService;

if (!class_exists('App\\Services\\Erp\\ErpFactorUserProvisionService', false)) {
    $erpClassFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Erp' . DIRECTORY_SEPARATOR . 'ErpFactorUserProvisionService.php';
    $erpClassFileAlt = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'erp' . DIRECTORY_SEPARATOR . 'ErpFactorUserProvisionService.php';
    $erpStubFile = __DIR__ . DIRECTORY_SEPARATOR . 'ErpFactorUserProvisionService.php';
    $erpBootstrap = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ErpFactorUserProvisionBootstrap.php';
    foreach (array($erpClassFile, $erpClassFileAlt, $erpStubFile, $erpBootstrap) as $erpFile) {
        if (is_file($erpFile)) {
            require_once $erpFile;
            if (class_exists('App\\Services\\Erp\\ErpFactorUserProvisionService', false)) {
                break;
            }
        }
    }
}

/**
 * Finance Employee Directory — verify Factor, add to erp_db, assign Finance roles.
 * Identity lookup/invitations go through central eFactor APIs.
 * PHP 7.4.33 compatible.
 */
class FinanceEmployeeDirectoryController extends Finance_BaseController
{
    /** @var FinanceEmployeeDirectoryModel */
    protected $directoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->directoryModel = new FinanceEmployeeDirectoryModel();
        helper('email');
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $data = $this->directoryModel->getPageData(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                false,
                $this->directoryFactorScope()
            );
            $data['can_delete'] = $this->canOffboardDirectoryEmployee() ? 1 : 0;
            return $this->financeJsonSuccess($data, 'Employee directory loaded.');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (strpos($msg, 'ErpFactorUserProvisionService') !== false) {
                try {
                    $data = $this->directoryModel->getPageData(
                        $this->activeCompanyId(),
                        $this->activeBranchId(),
                        false,
                        $this->directoryFactorScope()
                    );
                    $data['can_delete'] = $this->canOffboardDirectoryEmployee() ? 1 : 0;
                    return $this->financeJsonSuccess($data, 'Employee directory loaded.');
                } catch (\Throwable $ignored) {
                }
            }
            return $this->financeJsonError('Unable to load employee directory: ' . $msg, 500);
        }
    }

    public function lookupFactorUser()
    {
        return $this->verifyFactorUser();
    }

    public function verifyFactorUser()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $externalUserId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
            $email = trim((string) ($payload['email'] ?? ''));
            $mobile = trim((string) ($payload['mobile'] ?? $payload['phone'] ?? ''));
            $name = trim((string) ($payload['name'] ?? $payload['display_name'] ?? $payload['full_name'] ?? ''));
            $employeeReference = trim((string) ($payload['employee_reference'] ?? ''));

            $result = $this->directoryModel->verifyFactorUser(
                $externalUserId,
                $email,
                $mobile,
                $this->activeCompanyId(),
                $employeeReference,
                $name
            );

            if (!empty($result['unavailable'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to verify eFactor identity right now.'), 502, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'eFactor verification complete.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to verify eFactor identity right now.', 500);
        }
    }

    public function saveEmployee()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->withFactorScope($this->jsonOrPost());
            $context = $this->getFinanceContext();
            $actorUserId = (int) ($context['external_user_id'] ?? 0);

            $result = $this->directoryModel->saveEmployee(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $payload,
                $actorUserId
            );

            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Employee could not be saved.'), 422, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Employee saved.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to save employee: ' . $e->getMessage(), 500);
        }
    }

    public function updateEmployee()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'edit');
        if ($permissionCheck !== null) {
            $createCheck = $this->requireFinancePermission('employee-directory', 'create');
            if ($createCheck !== null) {
                return $permissionCheck;
            }
        }

        try {
            $payload = $this->withFactorScope($this->jsonOrPost());
            $result = $this->directoryModel->updateEmployee(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $payload,
                $this->actorUserId()
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Employee could not be updated.'), 422, $result);
            }
            $this->auditDirectory('employee_updated', $payload, $result);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Employee updated.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to update employee: ' . $e->getMessage(), 500);
        }
    }

    public function deleteEmployee()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        if (!$this->canOffboardDirectoryEmployee()) {
            return $this->financeJsonError('You do not have permission to delete employees. Owner/Admin access is required.', 403);
        }

        try {
            $payload = $this->jsonOrPost();
            $financeUserId = (int) ($payload['finance_user_id'] ?? 0);
            $result = $this->directoryModel->offboardEmployee(
                $this->activeCompanyId(),
                $financeUserId,
                $this->actorUserId(),
                $payload
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Employee could not be deleted.'), 422, $result);
            }
            $this->auditDirectory('employee_offboarded', $payload, $result);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Employee deleted.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to delete employee.', 500);
        }
    }

    public function delete_employee()
    {
        return $this->deleteEmployee();
    }

    public function offboardEmployee()
    {
        return $this->deleteEmployee();
    }

    public function assignRole()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'edit');
        if ($permissionCheck !== null) {
            $createCheck = $this->requireFinancePermission('employee-directory', 'create');
            if ($createCheck !== null) {
                return $permissionCheck;
            }
        }

        try {
            $payload = $this->jsonOrPost();
            $guard = $this->guardFinanceOwnerRole($payload);
            if ($guard !== null) {
                return $guard;
            }
            $result = $this->directoryModel->assignRole($this->activeCompanyId(), $this->activeBranchId(), $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Role could not be assigned.'), 422, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Finance role assigned.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to assign role: ' . $e->getMessage(), 500);
        }
    }

    public function refreshFromFactor()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('employee-directory', 'edit');
        if ($permissionCheck !== null) {
            $createCheck = $this->requireFinancePermission('employee-directory', 'create');
            if ($createCheck !== null) {
                return $permissionCheck;
            }
        }

        try {
            $data = $this->directoryModel->getPageData(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                true,
                $this->directoryFactorScope()
            );
            return $this->financeJsonSuccess(array(
                'updated_count' => count($data['users'] ?? array()),
                'failed_count' => 0,
                'users' => $data['users'] ?? array(),
                'identity_sync' => $data['identity_sync'] ?? array(),
                'source' => 'erp_db+identity_api',
            ), 'Directory refreshed from ERP and eFactor Identity Service.');
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (strpos($msg, 'ErpFactorUserProvisionService') !== false) {
                try {
                    $data = $this->directoryModel->getPageData(
                        $this->activeCompanyId(),
                        $this->activeBranchId(),
                        true,
                        $this->directoryFactorScope()
                    );
                    return $this->financeJsonSuccess(array(
                        'updated_count' => count($data['users'] ?? array()),
                        'failed_count' => 0,
                        'users' => $data['users'] ?? array(),
                        'identity_sync' => $data['identity_sync'] ?? array(),
                        'source' => 'erp_db+identity_api',
                    ), 'Directory refreshed from ERP and eFactor Identity Service.');
                } catch (\Throwable $ignored) {
                }
            }
            return $this->financeJsonError('Unable to refresh directory: ' . $msg, 500);
        }
    }

    public function sendInvitation()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('employee-directory', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        @set_time_limit(90);
        try {
            $payload = $this->jsonOrPost();
            $result = $this->directoryModel->sendEmployeeInvitation(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $payload,
                $this->actorUserId(),
                $this->activeCompanyName()
            );
            if (empty($result['success']) || (empty($result['skipped']) && empty($result['email_sent']))) {
                $code = (int) ($result['status_code'] ?? 422);
                return $this->financeJsonError((string) ($result['message'] ?? 'Invitation email could not be delivered.'), $code, $result);
            }
            $this->auditDirectory('employee_invitation_sent', $payload, $result);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Invitation sent.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Invitation email failed: ' . $e->getMessage(), 422);
        }
    }

    public function sendInvitationsBulk()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('employee-directory', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        @set_time_limit(90);
        try {
            $payload = $this->jsonOrPost();
            $result = $this->directoryModel->sendBulkInvitations(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $payload,
                $this->actorUserId(),
                $this->activeCompanyName()
            );
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Bulk invitations could not be sent.'), 422, $result);
            }
            $this->auditDirectory('bulk_employee_invitations_sent', $payload, $result);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Invitations processed.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Invitation email failed: ' . $e->getMessage(), 422);
        }
    }

    public function resendInvitation()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('employee-directory', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        @set_time_limit(90);
        try {
            $payload = $this->jsonOrPost();
            $payload['resend'] = true;
            $result = $this->directoryModel->sendEmployeeInvitation(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $payload,
                $this->actorUserId(),
                $this->activeCompanyName(),
                true
            );
            if (empty($result['success']) || (empty($result['skipped']) && empty($result['email_sent']))) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Invitation email could not be delivered.'), 422, $result);
            }
            $this->auditDirectory('employee_invitation_resent', $payload, $result);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Invitation resent.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Invitation email failed: ' . $e->getMessage(), 422);
        }
    }

    public function identityStatus()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('employee-directory', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $employeeReference = trim((string) ($this->request->getGet('employee_reference') ?: ''));
            $email = trim((string) ($this->request->getGet('email') ?: ''));
            $result = $this->directoryModel->getEmployeeIdentityStatus(
                $this->activeCompanyId(),
                $employeeReference,
                $email
            );
            if (empty($result['api_available']) && !empty($result['unavailable'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to verify eFactor identity right now.'), 502, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Identity status loaded.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to verify eFactor identity right now.', 500);
        }
    }

    public function employeeDetails()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        $permissionCheck = $this->requireFinancePermission('employee-directory', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $financeUserId = (int) ($payload['finance_user_id'] ?? $this->request->getGet('finance_user_id') ?: 0);
            $erpUserId = (int) ($payload['erp_user_id'] ?? 0);
            $email = trim((string) ($payload['email'] ?? $this->request->getGet('email') ?: ''));
            $result = $this->directoryModel->getEmployeeDetails(
                $this->activeCompanyId(),
                $this->activeBranchId(),
                $financeUserId,
                $erpUserId,
                $email
            );
            return $this->financeJsonSuccess($result, 'Employee details loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to load employee details.', 500);
        }
    }

    public function identityLinked()
    {
        $payload = $this->jsonOrPost();
        $rawBody = (string) $this->request->getBody();
        if ($rawBody === '') {
            $rawBody = json_encode($payload);
        }
        $timestamp = trim((string) $this->request->getHeaderLine('X-Identity-Timestamp'));
        $signature = trim((string) $this->request->getHeaderLine('X-Identity-Signature'));
        $identity = new FinanceEfactorIdentityApiService();
        $config = config('FinanceIdentity');
        $secret = trim((string) ($config->userApiKey ?? getenv('MAIN_USER_API_KEY') ?: getenv('IDENTITY_HMAC_SECRET') ?: ''));
        if ($secret === '' || $timestamp === '' || $signature === '') {
            return $this->financeJsonError('You do not have permission to perform this action.', 401);
        }
        if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return $this->financeJsonError('You do not have permission to perform this action.', 401);
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        if (!hash_equals($expected, $signature)) {
            return $this->financeJsonError('You do not have permission to perform this action.', 401);
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId > 0 && $companyId !== $this->activeCompanyId() && $this->activeCompanyId() > 0) {
            // Server-to-server callback may not have a Finance session; company is taken from payload.
        }
        $result = $this->directoryModel->applyIdentityLinked($payload);
        $this->auditDirectory('identity_linked', $payload, $result);
        return $this->financeJsonSuccess($result, 'Employee identity linked successfully.');
    }

    private function deliverInvitationEmail(array &$result)
    {
        @set_time_limit(90);
        $payload = isset($result['email_payload']) && is_array($result['email_payload']) ? $result['email_payload'] : array();
        $to = trim((string) ($payload['to'] ?? $result['email_to'] ?? ''));
        $subject = trim((string) ($payload['subject'] ?? ''));
        $html = (string) ($payload['html'] ?? '');
        $text = (string) ($payload['text'] ?? strip_tags($html));
        if ($to === '' || $subject === '' || $html === '') {
            $result['email_sent'] = false;
            $result['message'] = 'Invitation saved but email was not delivered: missing email content.';
            return;
        }

        $mailer = new FinanceInvitationMailService();
        try {
            $sent = $mailer->send($this->activeCompanyId(), $to, $subject, $html, $text);
        } catch (\Throwable $e) {
            $result['email_sent'] = false;
            $result['email_to'] = $to;
            $result['message'] = 'Invitation email could not be delivered: ' . $e->getMessage();
            return;
        }
        $result['email_sent'] = !empty($sent['success']);
        $result['email_to'] = $to;
        $result['email_delivery'] = (string) ($sent['source'] ?? $sent['message'] ?? '');
        $result['message'] = (string) ($sent['message'] ?? ($result['email_sent']
            ? ('Invitation sent to ' . $to . '. Check inbox and spam.')
            : 'Invitation saved but email was not delivered.'));
    }

    private function auditDirectory($action, array $before, array $after)
    {
        try {
            $audit = new FinanceAuditService();
            $audit->log(
                $this->activeCompanyId(),
                'employee_directory',
                (string) ($after['employee_reference'] ?? $before['employee_reference'] ?? $before['email'] ?? 'directory'),
                (string) $action,
                $before,
                $after,
                $this->actorUserId()
            );
        } catch (\Throwable $e) {
            // Audit must never block invitation/identity workflow.
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function directoryFactorScope()
    {
        $context = $this->getFinanceContext();
        return array(
            'factor_user_id' => (int) ($context['external_user_id'] ?? $context['factor_user_id'] ?? 0),
            'factor_brand_id' => strtoupper(trim((string) ($context['factor_brand_id'] ?? ''))),
        );
    }

    private function withFactorScope(array $payload)
    {
        $context = $this->getFinanceContext();
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        $branch = trim((string) ($context['factor_branch_id'] ?? ''));
        if ($brand !== '' && trim((string) ($payload['factor_brand_id'] ?? '')) === '') {
            $payload['factor_brand_id'] = $brand;
        }
        if ($branch !== '' && trim((string) ($payload['factor_branch_id'] ?? '')) === '') {
            $payload['factor_branch_id'] = $branch;
        }
        return $payload;
    }

    private function actorUserId()
    {
        $context = $this->getFinanceContext();
        return (int) ($context['external_user_id'] ?? 0);
    }

    private function activeCompanyName()
    {
        $context = $this->getFinanceContext();
        $name = trim((string) ($context['company_name'] ?? ''));
        return $name !== '' ? $name : 'eFactor';
    }

    private function jsonOrPost(): array
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        return is_array($payload) ? $payload : array();
    }

    private function activeCompanyId(): int
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        }
        return $companyId > 0 ? $companyId : 1;
    }

    private function activeBranchId(): int
    {
        $context = $this->getFinanceContext();
        $branchId = (int) ($context['branch_id'] ?? 0);
        if ($branchId <= 0) {
            $branchId = (int) ($this->request->getGet('branch_id') ?: 0);
        }
        return $branchId;
    }

    /**
     * A browser role id cannot make someone the brand owner, and cannot demote the current owner.
     *
     * @param array $payload
     * @return \CodeIgniter\HTTP\Response|null
     */
    private function guardFinanceOwnerRole(array $payload)
    {
        $roleId = (int) ($payload['role_id'] ?? 0);
        $financeUserId = (int) ($payload['finance_user_id'] ?? 0);
        if ($roleId <= 0 || $financeUserId <= 0) {
            return null;
        }
        $db = \Config\Finance_Database::connect();
        $roleStmt = $db->prepare('SELECT role_key FROM finance_roles WHERE id = ? LIMIT 1');
        $userStmt = $db->prepare('SELECT user_id, brand_id FROM finance_users WHERE id = ? LIMIT 1');
        if (!$roleStmt || !$userStmt) {
            return null;
        }
        $roleStmt->bind_param('i', $roleId);
        $roleStmt->execute();
        $roleRow = $roleStmt->get_result()->fetch_assoc();
        $roleStmt->close();
        $userStmt->bind_param('i', $financeUserId);
        $userStmt->execute();
        $userRow = $userStmt->get_result()->fetch_assoc();
        $userStmt->close();
        $roleKey = strtolower((string) ($roleRow['role_key'] ?? ''));
        $targetUserId = (int) ($userRow['user_id'] ?? 0);
        $brandId = (string) ($userRow['brand_id'] ?? '');
        $isOwnerRole = in_array($roleKey, array('owner', 'erp_owner', 'brand_owner', 'module_owner'), true);
        $isCurrentOwner = $brandId !== '' && (new \App\Services\Factor\FactorOwnershipService())->isCurrentOwner($targetUserId, $brandId);
        if ($isOwnerRole && !$isCurrentOwner) {
            return $this->financeJsonError('Only the current Factor brand owner can hold the Finance owner role.', 403);
        }
        if (!$isOwnerRole && $isCurrentOwner) {
            return $this->financeJsonError('The current Factor brand owner cannot be assigned a lower Finance role.', 403);
        }
        return null;
    }
}

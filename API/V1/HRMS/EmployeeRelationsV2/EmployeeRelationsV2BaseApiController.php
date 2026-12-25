<?php

namespace Api\V1\HRMS\EmployeeRelationsV2;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;

/** Shared API behavior for Employee Relations V2. */
class EmployeeRelationsV2BaseApiController extends HRMSBaseController
{
    protected function guardIntent(string $intent)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        if (!$this->canIntent($intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Employee Relations V2 action.', 403);
        }
        return null;
    }

    protected function canIntent(string $intent): bool
    {
        $p = $this->getHrmsPermissions();
        if (in_array('*', $p, true) || HrCasePermissionResolver::can($p, 'hr_cases.manage')) {
            return true;
        }
        if ($intent === 'view') {
            return HrCasePermissionResolver::can($p, 'hr_cases.triage')
                || HrCasePermissionResolver::can($p, 'hr_cases.investigate')
                || HrCasePermissionResolver::can($p, 'hr_cases.decide');
        }
        if ($intent === 'intake') {
            return HrCasePermissionResolver::can($p, 'hr_cases.triage');
        }
        if ($intent === 'investigate') {
            return HrCasePermissionResolver::can($p, 'hr_cases.investigate')
                || HrCasePermissionResolver::can($p, 'hr_cases.triage');
        }
        if ($intent === 'decide') {
            return HrCasePermissionResolver::can($p, 'hr_cases.decide');
        }
        if ($intent === 'actions') {
            return HrCasePermissionResolver::can($p, 'hr_cases.decide')
                || HrCasePermissionResolver::can($p, 'hr_cases.investigate');
        }
        return false;
    }

    /** Strict confidentiality is separate from ordinary HR case scope. */
    protected function canViewConfidential(): bool
    {
        return HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.confidential.view');
    }

    protected function scopeMode(): string
    {
        $mode = HrCasePermissionResolver::scopeMode($this->getHrmsPermissions());
        if (in_array($mode, array('full','operations'), true)) {
            return $mode;
        }
        return 'owner';
    }

    protected function safeJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Relations V2 API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the Employee Relations V2 action.', 500);
        }
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }
}

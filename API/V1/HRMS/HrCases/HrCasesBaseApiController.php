<?php

namespace Api\V1\HRMS\HrCases;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;

/** Shared canonical HR Cases API behavior. PHP 7.4 compatible. */
class HrCasesBaseApiController extends HRMSBaseController
{
    protected function guardIntent(string $intent)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        if (!HrCasePermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this HR Cases action.', 403);
        }
        return null;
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
            log_message('error', 'HR Cases API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the HR Cases action.', 500);
        }
    }

    protected function payloadId(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && is_numeric($payload[$key])) {
                return max(0, (int) $payload[$key]);
            }
        }
        return 0;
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

    protected function caseScope(): array
    {
        $permissions = $this->getHrmsPermissions();
        $mode = HrCasePermissionResolver::scopeMode($permissions);
        return array(
            'mode' => $mode,
            'permissions' => $permissions,
            'can_confidential' => HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view'),
        );
    }

    /**
     * Apply the actor's resolved data scope to a specific case. This prevents a
     * capability such as investigate/approve from being treated as brand-wide access.
     */
    protected function assertScopedCaseAccess($caseModel, int $caseId, string $mode = ''): array
    {
        if ($mode === '') {
            $mode = HrCasePermissionResolver::scopeMode($this->getHrmsPermissions());
        }
        return $caseModel->assertAccess(
            $this->getHrmsBrandId(),
            $caseId,
            $this->getHrmsUserId(),
            $this->getHrmsPermissions(),
            $mode
        );
    }

    /**
     * Capability flags for the current actor. Named distinctly from the HTTP
     * action capabilities() so the controller cannot recurse into itself.
     */
    protected function capabilityMap(array $scope = array()): array
    {
        $p = $this->getHrmsPermissions();
        return array(
            'can_view' => HrCasePermissionResolver::can($p, 'hr_cases.view'),
            'can_manage' => HrCasePermissionResolver::can($p, 'hr_cases.manage'),
            'can_self_create' => HrCasePermissionResolver::can($p, 'hr_cases.self.create'),
            'can_self_view' => HrCasePermissionResolver::can($p, 'hr_cases.self.view'),
            'can_manager_create' => HrCasePermissionResolver::can($p, 'hr_cases.manager.create'),
            'can_manager_view' => HrCasePermissionResolver::can($p, 'hr_cases.manager.view'),
            'can_triage' => HrCasePermissionResolver::can($p, 'hr_cases.triage'),
            'can_investigate' => HrCasePermissionResolver::can($p, 'hr_cases.investigate'),
            'can_assign' => HrCasePermissionResolver::can($p, 'hr_cases.assign'),
            'can_confidential' => HrCasePermissionResolver::can($p, 'hr_cases.confidential.view'),
            'can_evidence' => HrCasePermissionResolver::can($p, 'hr_cases.evidence.manage'),
            'can_findings' => HrCasePermissionResolver::can($p, 'hr_cases.findings.manage'),
            'can_decide' => HrCasePermissionResolver::can($p, 'hr_cases.decide'),
            'can_approve' => HrCasePermissionResolver::can($p, 'hr_cases.approve'),
            'can_escalate' => HrCasePermissionResolver::can($p, 'hr_cases.escalate'),
            'can_settings' => HrCasePermissionResolver::can($p, 'hr_cases.settings.manage'),
            'can_insights' => HrCasePermissionResolver::can($p, 'hr_cases.insights.view'),
            'can_audit' => HrCasePermissionResolver::can($p, 'hr_cases.audit.view'),
            'can_exit_referral' => HrCasePermissionResolver::can($p, 'hr_cases.exit_referral'),
            'can_pip_referral' => HrCasePermissionResolver::can($p, 'hr_cases.pip_referral'),
            'scope_mode' => isset($scope['mode']) ? $scope['mode'] : HrCasePermissionResolver::scopeMode($p),
        );
    }
}

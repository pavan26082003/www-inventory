<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSRequestModel;

/**
 * HRMS_RequestController
 * Universal HRMS request center.
 * PHP 7.4 compatible.
 */
class HRMSRequestsApiController extends HRMSBaseController
{
    protected HRMSRequestModel $requestModel;

    public function __construct()
    {
        parent::__construct();
        $this->requestModel = new HRMSRequestModel();
    }

    public function requests()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canViewRequestsPage()) {
            return $this->hrmsHtmlError('You do not have permission to open Requests.', 403);
        }

        $filters = $this->request->getGet();
        $data = $this->requestModel->getRequestDashboard($this->getHrmsContext(), is_array($filters) ? $filters : array());

        $viewData = $this->getHrmsBaseViewData(array(
            'page_title' => 'Requests',
            'active_page' => 'requests',
            'module_key' => 'requests',
            'requests_data' => $data,
            'request_types' => $this->requestTypeOptions(),
            'leave_type_options' => $this->leaveTypeOptions(),
            'request_statuses' => array(
                'pending',
                'under_intake_review',
                'returned_for_information',
                'converted_to_exit',
                'converted_to_hr_case',
                'approved',
                'rejected',
                'cancelled',
            ),
            'can_manage_requests' => $this->canManageRequests(),
            'endpoints' => array(
                'data' => site_url('hrms/admin/requests/data'),
                'lookups' => site_url('hrms/admin/requests/lookups'),
                'store' => site_url('hrms/admin/requests/store'),
                'approve' => site_url('hrms/admin/requests/approve'),
                'reject' => site_url('hrms/admin/requests/reject'),
                'cancel' => site_url('hrms/admin/requests/cancel'),
                'convert_to_exit' => site_url('hrms/admin/requests/convert-to-exit'),
                'return_for_information' => site_url('hrms/admin/requests/return-for-information'),
                'convert_to_hr_case' => site_url('hrms/admin/requests/convert-to-hr-case'),
                'open_er_from_exit_request' => site_url('hrms/admin/requests/open-employee-relations'),
            ),
        ));

        return $this->renderHrmsPartial('requests', $viewData);
    }

    /** Leave types the signed-in employee may currently request (standard + company leave types). */
    protected function leaveTypeOptions(): array
    {
        try {
            return (new \App\Models\HRMS\HRMSOrganizationModel())->getLeaveTypeOptions($this->getHrmsBrandId(), (int) $this->getHrmsUserId(), date('Y-m-d'));
        } catch (\Throwable $e) {
            error_log('[HRMS][requests] leave type options failed: ' . $e->getMessage());
            return array();
        }
    }

    public function data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canViewRequestsPage()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to view requests.', 403);
        }

        try {
            $filters = $this->request->getGet();
            $data = $this->requestModel->getRequestDashboard($this->getHrmsContext(), is_array($filters) ? $filters : array());
            return $this->hrmsJsonSuccess($data, 'Requests loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS requests data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load requests.', 500);
        }
    }



    public function lookups()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canViewRequestsPage()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to load request lookups.', 403);
        }

        try {
            $lookups = $this->requestModel->getRequestLookups($this->getHrmsContext());
            return $this->hrmsJsonSuccess($lookups, 'Request lookups loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request lookups failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load request lookups.', 500);
        }
    }

    public function store()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canCreateRequests()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to create requests.', 403);
        }

        try {
            $input = $this->inputData();
            $result = $this->requestModel->createRequest($this->getHrmsContext(), $input);

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit request.'), 400, $result['data'] ?? array());
            }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), (string) ($result['message'] ?? 'Request submitted.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request store failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to submit request.', 500);
        }
    }

    public function approve($id = null)
    {
        return $this->reviewRequest($id, 'approve');
    }

    public function reject($id = null)
    {
        return $this->reviewRequest($id, 'reject');
    }

    public function cancel($id = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['note'] ?? ($input['admin_note'] ?? '')));
            $result = $this->requestModel->cancelRequest($this->getHrmsContext(), $requestId, $note);

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to cancel request.'), 400, $result['data'] ?? array());
            }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), (string) ($result['message'] ?? 'Request cancelled.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request cancel failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to cancel request.', 500);
        }
    }

    public function convertToExit($id = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canConvertExitRequest()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to take this request into Exit Management.', 403);
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['admin_note'] ?? ($input['note'] ?? '')));
            $context = $this->getHrmsContext();

            // Ensure caller can review this assigned request before conversion.
            $rows = $this->requestModel->getRequests($context, array(), 300);
            $match = null;
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $requestId) {
                    $match = $row;
                    break;
                }
            }
            if (empty($match)) {
                return $this->hrmsJsonError('Exit request was not found.', 404);
            }
            if (empty($match['can_convert_to_exit']) && empty($match['linked_record_id'])) {
                return $this->hrmsJsonError('This Exit request is not available for conversion in your queue.', 403);
            }

            $result = (new \App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService())->takeIntoExit($context, $requestId, $note);
            return $this->hrmsJsonSuccess($result, !empty($result['idempotent'])
                ? 'Exit Management V2 case already linked to this request.'
                : 'Request taken into Exit Management V2 for HR review.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS exit request conversion failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to take request into Exit Management.', 500);
        }
    }

    public function returnForInformation($id = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canManageRequests()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to return requests for information.', 403);
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['admin_note'] ?? ($input['note'] ?? ($input['reason'] ?? ''))));
            $context = $this->getHrmsContext();

            if ($requestId <= 0) {
                return $this->hrmsJsonError('Request ID is required.', 400);
            }

            $rows = $this->requestModel->getRequests($context, array(), 300);
            $match = null;
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $requestId) {
                    $match = $row;
                    break;
                }
            }
            if (empty($match)) {
                return $this->hrmsJsonError('Request was not found.', 404);
            }

            $requestType = (string) ($match['request_type'] ?? '');
            if ($requestType === 'exit_request') {
                $result = (new \App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService())->returnForInformation(
                    $context,
                    $requestId,
                    $note
                );
                return $this->hrmsJsonSuccess($result, 'Exit / Resignation request returned for information.');
            }

            if (in_array($requestType, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
                $result = (new \App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsRequestIntakeService())->returnForInformation(
                    $context,
                    $requestId,
                    $note
                );
                return $this->hrmsJsonSuccess($result, 'Employee Relations request returned for information.');
            }

            return $this->hrmsJsonError('Return for information is not available for this request type.', 400);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request return-for-info failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to return request for information.', 500);
        }
    }

    public function convertToHrCase($id = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissions = $this->getHrmsPermissions();
        // Employee Relations intake conversion requires explicit ER triage/manage — not generic request approval.
        $canConvert = \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
            || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.manage');
        if (!$canConvert) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to take this request into Employee Relations.', 403);
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['admin_note'] ?? ($input['note'] ?? '')));
            $context = $this->getHrmsContext();
            $rows = $this->requestModel->getRequests($context, array(), 300);
            $match = null;
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $requestId) {
                    $match = $row;
                    break;
                }
            }
            if (empty($match)) {
                return $this->hrmsJsonError('HR Case request was not found.', 404);
            }
            if (empty($match['can_convert_to_hr_case']) && empty($match['linked_record_id'])) {
                return $this->hrmsJsonError('This request is not available for Employee Relations intake in your queue.', 403);
            }

            $result = (new \App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsRequestIntakeService())->takeIntoEmployeeRelations($context, $requestId, $note);
            return $this->hrmsJsonSuccess($result, !empty($result['idempotent'])
                ? 'Employee Relations V2 case already linked to this request.'
                : 'Request taken into Employee Relations V2.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS HR Case request conversion failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to take request into Employee Relations.', 500);
        }
    }

    public function openEmployeeRelationsFromExitRequest($id = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissions = $this->getHrmsPermissions();
        $canOpen = \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
            || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.manage');
        if (!$canOpen) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to open Employee Relations from resignation intake.', 403);
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['note'] ?? ($input['admin_note'] ?? '')));
            if ($note === '') {
                return $this->hrmsJsonError('Add a short confidential HR intake note explaining why Employee Relations follow-up is needed.', 400);
            }
            $context = $this->getHrmsContext();
            $rows = $this->requestModel->getRequests($context, array(), 300);
            $match = null;
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $requestId) {
                    $match = $row;
                    break;
                }
            }
            if (empty($match) || (string) ($match['request_type'] ?? '') !== 'exit_request') {
                return $this->hrmsJsonError('Resignation request was not found.', 404);
            }
            if (empty($match['can_open_er_from_exit_request']) && empty($match['hr_case_id'])) {
                return $this->hrmsJsonError('This resignation request is not available for Employee Relations referral in your queue.', 403);
            }

            $result = (new \App\Services\HRMS\EmployeeRelationsV2\EmployeeRelationsRequestIntakeService())->createFromResignationRequest(
                $context,
                $requestId,
                array(
                    'case_type_key' => trim((string) ($input['case_type_key'] ?? 'workplace_concern')),
                    'title' => trim((string) ($input['title'] ?? '')),
                    'allegation' => $note,
                    'subject_user_id' => (int) ($input['subject_user_id'] ?? 0),
                )
            );

            return $this->hrmsJsonSuccess(
                $result,
                !empty($result['idempotent'])
                    ? 'Employee Relations case already linked to this resignation request.'
                    : 'Employee Relations case opened. The resignation / Exit workflow continues independently.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'Resignation request Employee Relations referral failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to open Employee Relations from this resignation request.', 500);
        }
    }

    private function reviewRequest($id, string $action)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!$this->canManageRequests()) {
            return $this->hrmsJsonError('Forbidden: you do not have permission to review requests.', 403);
        }

        try {
            $input = $this->inputData();
            $requestId = $this->payloadId($input, $id);
            $note = trim((string) ($input['admin_note'] ?? ($input['note'] ?? '')));

            $result = $action === 'approve'
                ? $this->requestModel->approveRequest($this->getHrmsContext(), $requestId, $note)
                : $this->requestModel->rejectRequest($this->getHrmsContext(), $requestId, $note);

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to review request.'), 400, $result['data'] ?? array());
            }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), (string) ($result['message'] ?? 'Request updated.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request review failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to review request.', 500);
        }
    }

    private function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $raw = '';
        if (method_exists($this->request, 'getRawInput')) {
            $rawInput = $this->request->getRawInput();
            if (is_array($rawInput) && !empty($rawInput)) {
                return $rawInput;
            }
        }

        return array();
    }

    private function payloadId(array $payload, $fallback = null): int
    {
        $keys = array('request_id', 'id');
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $value = $payload[$key];
            if (is_int($value) && $value > 0) {
                return $value;
            }
            $value = trim((string) $value);
            if ($value !== '' && is_numeric($value) && (int) $value > 0) {
                return (int) $value;
            }
        }

        if ($fallback !== null && is_numeric($fallback) && (int) $fallback > 0) {
            return (int) $fallback;
        }

        return 0;
    }

    private function canViewRequestsPage(): bool
    {
        return $this->hasHrmsPermission('*')
            || $this->hasHrmsPermission('requests.view')
            || $this->hasHrmsPermission('requests.create')
            || $this->hasHrmsPermission('requests.manage')
            || $this->hasHrmsPermission('requests.approve.assigned');
    }

    private function canCreateRequests(): bool
    {
        return $this->hasHrmsPermission('*')
            || $this->hasHrmsPermission('requests.create')
            || $this->hasHrmsPermission('requests.manage')
            || $this->hasHrmsPermission('requests.approve.assigned');
    }

    private function canManageRequests(): bool
    {
        return $this->hasHrmsPermission('*')
            || $this->hasHrmsPermission('requests.manage')
            || $this->hasHrmsPermission('requests.approve.assigned');
    }

    private function canConvertExitRequest(): bool
    {
        $permissions = $this->getHrmsPermissions();
        if (\App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($permissions, 'exit.intake.convert')) {
            return true;
        }
        return $this->canManageRequests();
    }

    private function requestTypeOptions(): array
    {
        return array(
            'leave' => 'Leave Request',
            'overtime' => 'Overtime Request',
            'attendance_correction' => 'Attendance Correction',
            'work_from_home' => 'Work From Home',
            'hiring_request' => 'Hiring Request',
            'exit_request' => 'Exit / Resignation Request',
            'hr_case_request' => 'Workplace / HR Concern',
            'grievance_request' => 'Grievance Request',
            'complaint_request' => 'Complaint Request',
            'payroll_query' => 'Payroll Query',
            'document_request' => 'Document Request',
            'profile_update' => 'Profile Update',
            'other' => 'Other Request',
        );
    }
}

<?php

namespace App\Models\HRMS;

/**
 * HRMS_RequestModel
 * Universal request model with historical hiring/Exit request-link compatibility.
 * PHP 7.4 compatible.
 */
class HRMSRequestModel extends HRMSBaseModel
{
    private array $allowedTypes = array(
        'leave',
        'overtime',
        'attendance_correction',
        'work_from_home',
        'hiring_request',
        'exit_request',
        'hr_case_request',
        'grievance_request',
        'complaint_request',
        'payroll_query',
        'document_request',
        'profile_update',
        'other',
    );

    public function getRequestDashboard(array $context, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array('stats' => $this->emptyStats(), 'rows' => array(), 'message' => 'hrms_requests table is missing.');
        }

        $filters = is_array($filters) ? $filters : array();

        return array(
            'stats' => $this->getStats($context),
            'rows' => $this->getRequests($context, $filters, 200),
            'filters' => $filters,
            'request_types' => $this->requestTypes(),
            'statuses' => $this->statuses(),
        );
    }


    public function getRequestLookups(array $context): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array('branches' => array(), 'departments' => array(), 'designations' => array(), 'employees' => array(), 'reviewers' => array());
        }

        $branches = array();
        if ($this->tableExists('' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches')) {
            $branches = $this->fetchAll(
                "
                SELECT id, branch_name AS name, branch_name, branch_code
                FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches
                WHERE brand_id = ? AND status = 'active'
                ORDER BY branch_name ASC, id ASC
                ",
                array($brandId)
            );
        }

        $departments = array();
        if ($this->tableExists('hrms_departments')) {
            $departments = $this->fetchAll(
                "
                SELECT id, branch_id, department_name AS name, department_name, department_code
                FROM hrms_departments
                WHERE brand_id = ? AND status = 'active'
                ORDER BY department_name ASC, id ASC
                ",
                array($brandId)
            );
        }

        $designations = array();
        if ($this->tableExists('hrms_designations')) {
            $designations = $this->fetchAll(
                "
                SELECT id, department_id, designation_name AS name, designation_name, designation_code
                FROM hrms_designations
                WHERE brand_id = ? AND status = 'active'
                ORDER BY designation_name ASC, id ASC
                ",
                array($brandId)
            );
        }

        $employees = array();
        if ($this->tableExists('hrms_users')) {
            $employees = $this->fetchAll(
                "
                SELECT
                    u.id,
                    u.display_name AS name,
                    u.display_name,
                    u.employee_code,
                    u.work_email,
                    u.mobile,
                    u.branch_id,
                    u.department_id,
                    u.designation_id,
                    d.department_name,
                    des.designation_name
                FROM hrms_users u
                LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id
                LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = u.brand_id
                WHERE u.brand_id = ?
                  AND u.status = 'active'
                ORDER BY u.display_name ASC, u.id ASC
                LIMIT 500
                ",
                array($brandId)
            );
        }

        $reviewers = array();
        if ($this->tableExists('hrms_users') && $this->tableExists('hrms_user_roles') && $this->tableExists('hrms_roles')) {
            $reviewers = $this->fetchAll(
                "
                SELECT
                    u.id,
                    u.display_name AS name,
                    u.display_name,
                    u.employee_code,
                    u.work_email,
                    u.mobile,
                    u.branch_id,
                    u.department_id,
                    d.department_name,
                    GROUP_CONCAT(DISTINCT r.role_key ORDER BY r.role_key SEPARATOR ',') AS role_keys
                FROM hrms_users u
                LEFT JOIN hrms_user_roles ur ON ur.user_id = u.id AND ur.brand_id = u.brand_id AND ur.status = 'active'
                LEFT JOIN hrms_roles r ON r.id = ur.role_id AND r.status = 'active'
                LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id
                WHERE u.brand_id = ?
                  AND u.status = 'active'
                  AND u.can_login = 1
                  AND (
                        u.user_type IN ('hr', 'hr_admin', 'admin', 'brand_admin')
                        OR r.role_key IN ('hr', 'admin', 'brand_admin')
                  )
                GROUP BY u.id, u.display_name, u.employee_code, u.work_email, u.mobile, u.branch_id, u.department_id, d.department_name
                ORDER BY u.display_name ASC, u.id ASC
                LIMIT 200
                ",
                array($brandId)
            );
        }

        return array(
            'branches' => $this->normalizeLookupRows($branches),
            'departments' => $this->normalizeLookupRows($departments),
            'designations' => $this->normalizeLookupRows($designations),
            'employees' => $this->normalizeLookupRows($employees),
            'reviewers' => $this->normalizeLookupRows($reviewers),
        );
    }

    private function normalizeLookupRows(array $rows): array
    {
        $out = array();
        foreach ($rows as $row) {
            $item = array();
            foreach ($row as $key => $value) {
                if (is_numeric($key)) {
                    continue;
                }
                $item[$key] = $value;
            }
            $item['id'] = (int) ($item['id'] ?? 0);
            $item['name'] = (string) ($item['name'] ?? ($item['display_name'] ?? ''));
            $out[] = $item;
        }
        return $out;
    }

    public function getRequests(array $context, array $filters = array(), int $limit = 100): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array();
        }

        $scope = $this->buildScope($context);
        $where = array('r.brand_id = ?');
        $params = array(\App\Services\HRMS\FactorOrganizationKey::id($scope['brand_id'] ?? ''));

        if (!$scope['can_view_all']) {
            $visibility = array(
                'r.user_id = ?',
                'r.requested_by_user_id = ?',
                'r.assigned_to_user_id = ?'
            );
            $params[] = (int) $scope['user_id'];
            $params[] = (int) $scope['user_id'];
            $params[] = (int) $scope['user_id'];

            $roleKeys = is_array($scope['role_keys'] ?? null) ? $scope['role_keys'] : array();
            $roleKeys = array_values(array_unique(array_filter(array_map('strval', $roleKeys))));
            if (!empty($roleKeys)) {
                $placeholders = implode(',', array_fill(0, count($roleKeys), '?'));
                $visibility[] = '((r.assigned_to_user_id IS NULL OR r.assigned_to_user_id = 0) AND r.assigned_to_role_key IN (' . $placeholders . '))';
                foreach ($roleKeys as $roleKey) {
                    $params[] = $roleKey;
                }
            }

            if (!empty($scope['is_hr'])) {
                $visibility[] = "((r.assigned_to_user_id IS NULL OR r.assigned_to_user_id = 0) AND r.assigned_to_type = 'hr' AND (r.assigned_to_role_key IS NULL OR r.assigned_to_role_key = '' OR r.assigned_to_role_key = 'hr'))";
            }

            $where[] = '(' . implode(' OR ', $visibility) . ')';
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && in_array($status, $this->statuses(), true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $type = strtolower(trim((string) ($filters['request_type'] ?? ($filters['type'] ?? ''))));
        if ($type !== '' && in_array($type, $this->allowedTypes, true)) {
            $where[] = 'r.request_type = ?';
            $params[] = $type;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.request_code LIKE ? OR r.title LIKE ? OR r.description LIKE ? OR u.display_name LIKE ? OR u.employee_code LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $hasLinkedModule = $this->columnExists('hrms_requests', 'linked_module');
        $hasLinkedRecord = $this->columnExists('hrms_requests', 'linked_record_id');
        $linkedSelect = $hasLinkedModule ? 'r.linked_module' : "NULL AS linked_module";
        $linkedRecordSelect = $hasLinkedRecord ? 'r.linked_record_id' : "NULL AS linked_record_id";

        $rows = $this->fetchAll(
            "
            SELECT
                r.id, r.brand_id, r.branch_id, r.department_id, r.user_id, r.request_type,
                r.request_code, r.title, r.description, r.from_date, r.to_date, r.request_payload,
                r.status, r.requested_by_user_id, r.assigned_to_type, r.assigned_to_user_id,
                r.assigned_to_role_key, r.reviewed_by_user_id, r.reviewed_at, r.admin_note,
                r.created_at, r.updated_at,
                {$linkedSelect}, {$linkedRecordSelect},
                u.display_name, u.employee_code, u.work_email, u.mobile, u.user_type,
                b.branch_name, d.department_name, des.designation_name,
                reviewer.display_name AS reviewed_by_name,
                assigned.display_name AS assigned_to_name
            FROM hrms_requests r
            LEFT JOIN hrms_users u ON u.id = r.user_id AND u.brand_id = r.brand_id
            LEFT JOIN hrms_users reviewer ON reviewer.id = r.reviewed_by_user_id AND reviewer.brand_id = r.brand_id
            LEFT JOIN hrms_users assigned ON assigned.id = r.assigned_to_user_id AND assigned.brand_id = r.brand_id
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = r.branch_id AND b.brand_id = r.brand_id
            LEFT JOIN hrms_departments d ON d.id = r.department_id AND d.brand_id = r.brand_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = r.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD(r.status, 'pending', 'under_intake_review', 'returned_for_information', 'converted_to_exit', 'approved', 'rejected', 'cancelled'), r.created_at DESC
            LIMIT " . $this->safeLimit($limit, 100, 300),
            $params
        );

        $out = array();
        $currentUserId = (int) $scope['user_id'];
        $canConvertExit = $this->canConvertExitRequest($context);
        $canConvertHrCase = $this->canConvertHrCaseRequest($context);
        foreach ($rows as $row) {
            $payload = $this->decodePayload($row['request_payload'] ?? null);
            $linkedRecordId = (int) ($row['linked_record_id'] ?? 0);
            if ($linkedRecordId <= 0) {
                $linkedRecordId = $this->findLinkedLifecycleRecordId(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), (int) ($row['id'] ?? 0), (string) ($row['request_type'] ?? ''));
            }

            $requestType = (string) ($row['request_type'] ?? 'other');
            $status = (string) ($row['status'] ?? 'pending');
            $isExitRequest = $requestType === 'exit_request';
            $isHrCaseRequest = in_array($requestType, array('hr_case_request', 'grievance_request', 'complaint_request'), true);
            $canReviewBase = in_array($status, array('pending', 'under_intake_review', 'returned_for_information'), true)
                && (int) ($row['user_id'] ?? 0) !== $currentUserId
                && $this->canReviewAssignedRequest($context, $row);
            $canConvert = $isExitRequest
                && $canConvertExit
                && $canReviewBase
                && $linkedRecordId <= 0
                && in_array($status, array('pending', 'under_intake_review', 'returned_for_information'), true);
            $canConvertHrCaseIntake = $isHrCaseRequest
                && $canConvertHrCase
                && $canReviewBase
                && $linkedRecordId <= 0
                && in_array($status, array('pending', 'under_intake_review', 'returned_for_information'), true);

            // A resignation Request may independently feed both Exit Management
            // and Employee Relations. ER referral is not a conversion of the
            // resignation Request, so it remains available before or after Exit
            // conversion while the request is not terminal.
            $resignationEr = $isExitRequest && $canConvertHrCase
                ? $this->findResignationRequestErCases(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), (int) ($row['id'] ?? 0))
                : array('active' => array(), 'cancelled' => array());
            $activeErCase = is_array($resignationEr['active'] ?? null) ? $resignationEr['active'] : array();
            $cancelledErCase = is_array($resignationEr['cancelled'] ?? null) ? $resignationEr['cancelled'] : array();
            $canOpenErFromExitRequest = $isExitRequest
                && $canConvertHrCase
                && (int) ($row['user_id'] ?? 0) !== $currentUserId
                && $this->canActOnAssignedRequestIgnoringStatus($context, $row)
                && !in_array($status, array('cancelled', 'rejected'), true)
                && empty($activeErCase['id']);
            $canReturnInfo = ($isExitRequest || $isHrCaseRequest)
                && $canReviewBase
                && $linkedRecordId <= 0
                && in_array($status, array('pending', 'under_intake_review'), true);
            $canReviewLegacy = !$isExitRequest && !$isHrCaseRequest && !in_array($requestType, array('attendance_correction', 'leave', 'overtime'), true) && $status === 'pending'
                && (int) ($row['user_id'] ?? 0) !== $currentUserId
                && $this->canReviewAssignedRequest($context, $row);

            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
                'user_id' => (int) ($row['user_id'] ?? 0),
                'request_code' => (string) ($row['request_code'] ?? ''),
                'request_type' => $requestType,
                'request_type_label' => $this->labelForType($requestType),
                'title' => (string) ($row['title'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'from_date' => (string) ($row['from_date'] ?? ''),
                'to_date' => (string) ($row['to_date'] ?? ''),
                'date_range' => $this->formatDateRange($row['from_date'] ?? '', $row['to_date'] ?? ''),
                'status' => $status,
                'status_label' => $this->statusLabelFor($requestType, $status),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'created_label' => $this->formatDateTime($row['created_at'] ?? ''),
                'reviewed_at' => (string) ($row['reviewed_at'] ?? ''),
                'reviewed_label' => $this->formatDateTime($row['reviewed_at'] ?? ''),
                'admin_note' => (string) ($row['admin_note'] ?? ''),
                'reviewed_by_name' => (string) ($row['reviewed_by_name'] ?? ''),
                'assigned_to_type' => (string) ($row['assigned_to_type'] ?? 'hr'),
                'assigned_to_user_id' => (int) ($row['assigned_to_user_id'] ?? 0),
                'assigned_to_role_key' => (string) ($row['assigned_to_role_key'] ?? ''),
                'assigned_to_name' => (string) ($row['assigned_to_name'] ?? ''),
                'display_name' => (string) ($row['display_name'] ?? 'User'),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'work_email' => (string) ($row['work_email'] ?? ''),
                'mobile' => (string) ($row['mobile'] ?? ''),
                'user_type' => (string) ($row['user_type'] ?? ''),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'initials' => $this->initials((string) ($row['display_name'] ?? 'User')),
                'payload' => $isExitRequest ? $this->redactExitPayloadForViewer($payload, (int) ($row['user_id'] ?? 0) === $currentUserId) : $payload,
                'linked_module' => (string) ($row['linked_module'] ?? ''),
                'linked_record_id' => $linkedRecordId,
                'is_mine' => (int) ($row['user_id'] ?? 0) === $currentUserId,
                'is_inbox' => $this->isInboxRow($scope, $row),
                'can_review' => $canReviewLegacy,
                'can_convert_to_exit' => $canConvert,
                'can_convert_to_hr_case' => $canConvertHrCaseIntake,
                'can_open_er_from_exit_request' => $canOpenErFromExitRequest,
                // ER links from resignation intake are HR-only metadata. Do not
                // expose confidential case identifiers to employee self-service.
                'hr_case_id' => (int) ($activeErCase['id'] ?? 0),
                'hr_case_number' => (string) ($activeErCase['case_number'] ?? ''),
                'hr_case_status' => (string) ($activeErCase['status'] ?? ''),
                'hr_case_module' => (string) ($activeErCase['module'] ?? ''),
                'cancelled_hr_case_id' => (int) ($cancelledErCase['id'] ?? 0),
                'cancelled_hr_case_module' => (string) ($cancelledErCase['module'] ?? ''),
                'cancelled_hr_case_number' => (string) ($cancelledErCase['case_number'] ?? ''),
                'can_return_for_information' => $canReturnInfo,
                'converted_message' => $isExitRequest && ($status === 'converted_to_exit' || $linkedRecordId > 0)
                    ? ((int) ($row['user_id'] ?? 0) === $currentUserId
                        ? 'Your resignation request is now being handled in Exit Management.'
                        : 'Converted to Exit Management.')
                    : ($isHrCaseRequest && ($status === 'converted_to_hr_case' || (in_array((string) ($row['linked_module'] ?? ''), array('hr_cases','employee_relations_v2'), true) && $linkedRecordId > 0))
                        ? ((int) ($row['user_id'] ?? 0) === $currentUserId
                            ? 'Your workplace concern is now being handled in Employee Relations.'
                            : 'Converted to HR Case.')
                        : ($requestType === 'attendance_correction' && $linkedRecordId > 0
                            ? ((int) ($row['user_id'] ?? 0) === $currentUserId
                                ? 'Your attendance correction is in the Attendance review queue.'
                                : 'Open the linked Attendance Correction to review this request.')
                            : '')),
                'assignment_label' => $this->assignmentLabel($row),
            );
        }

        return $out;
    }

    public function createRequest(array $context, array $input): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array('success' => false, 'message' => 'Request table missing. Please run the HRMS request SQL first.', 'data' => array());
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $userId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array('success' => false, 'message' => 'Invalid HRMS user context.', 'data' => array());
        }

        $type = strtolower(trim((string) ($input['request_type'] ?? 'other')));
        if (!in_array($type, $this->allowedTypes, true)) {
            $type = 'other';
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $title = $this->labelForType($type);
        }

        $description = trim((string) ($input['description'] ?? ($input['reason'] ?? '')));
        if ($description === '') {
            if ($type === 'hiring_request') {
                $description = 'Hiring request submitted from Requests module.';
            } elseif ($type === 'exit_request') {
                return array('success' => false, 'message' => 'Please enter the reason for resignation.', 'data' => array());
            } elseif (in_array($type, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
                return array('success' => false, 'message' => 'Please describe the workplace concern or allegation.', 'data' => array());
            } else {
                return array('success' => false, 'message' => 'Please enter request details/reason.', 'data' => array());
            }
        }

        $fromDate = $this->safeDate($input['from_date'] ?? null);
        $toDate = $this->safeDate($input['to_date'] ?? null);

        if ($type === 'attendance_correction') {
            $correctionDate = $this->safeDate($input['attendance_date'] ?? ($input['from_date'] ?? null));
            if ($correctionDate === null) {
                return array('success' => false, 'message' => 'Please select the attendance correction date.', 'data' => array());
            }

            $windowStart = date('Y-m-01', strtotime('first day of last month'));
            $windowEnd = date('Y-m-d');
            if ($correctionDate < $windowStart || $correctionDate > $windowEnd) {
                return array('success' => false, 'message' => 'Attendance corrections are allowed only for the current and previous calendar month.', 'data' => array());
            }

            $correctionType = strtolower(trim((string) ($input['correction_type'] ?? '')));
            $requestedIn = trim((string) ($input['requested_check_in'] ?? ''));
            $requestedOut = trim((string) ($input['requested_check_out'] ?? ''));
            $requestedStatus = trim((string) ($input['requested_status'] ?? ''));

            if ($correctionType === 'missed_check_in' && $requestedIn === '') {
                return array('success' => false, 'message' => 'Enter the requested check-in time.', 'data' => array());
            }
            if ($correctionType === 'missed_check_out' && $requestedOut === '') {
                return array('success' => false, 'message' => 'Enter the requested check-out time.', 'data' => array());
            }
            if ($correctionType === 'wrong_time' && $requestedIn === '' && $requestedOut === '') {
                return array('success' => false, 'message' => 'Enter at least one corrected attendance time.', 'data' => array());
            }
            if ($correctionType === 'status_change' && $requestedStatus === '') {
                return array('success' => false, 'message' => 'Select the requested attendance status.', 'data' => array());
            }

            try {
                if ((new HRMSAttendanceModel())->isMonthlyAttendanceLocked($brandId, $userId, $correctionDate)) {
                    return array('success' => false, 'message' => 'Attendance for this month is finalized for payroll. Ask HR to reopen the month before requesting a correction.', 'data' => array());
                }
            } catch (\Throwable $e) {
                // Compatibility for installations that have not applied finalization yet.
            }
            $fromDate = $correctionDate;
            $toDate = $correctionDate;
            $input['attendance_date'] = $correctionDate;
        } elseif ($type === 'leave') {
            if ($fromDate === null) {
                return array('success' => false, 'message' => 'Please select the leave from date.', 'data' => array());
            }
            $toDate = $toDate !== null ? $toDate : $fromDate;
            $leaveType = strtolower(trim((string) ($input['leave_type'] ?? 'casual_leave')));
            // Standard and company leave types share one catalogue; the effective policy decides availability.
            if (!preg_match('/^[a-z][a-z0-9_]{1,59}$/', $leaveType)) {
                return array('success' => false, 'message' => 'Select a valid leave type.', 'data' => array());
            }
            try {
                $policy = (new HRMSOrganizationModel())->getLeavePolicyForEmployeeDate($brandId, $userId, $fromDate, $leaveType);
            } catch (\Throwable $e) {
                $policy = array();
            }
            if (empty($policy['enabled'])) {
                return array('success' => false, 'message' => ($policy['label'] ?? $this->labelForType('leave')) . ' is not enabled for your effective Attendance Policy.', 'data' => array());
            }
            if (!empty($policy['document_required']) && trim((string) ($input['attachment_note'] ?? '')) === '') {
                return array('success' => false, 'message' => ($policy['label'] ?? 'This leave type') . ' needs a supporting document reference. Enter it in the supporting document field.', 'data' => array());
            }
            try {
                $attendanceModel = new HRMSAttendanceModel();
                $probeMonth = date('Y-m-01', strtotime($fromDate));
                $endMonth = date('Y-m-01', strtotime($toDate));
                while ($probeMonth <= $endMonth) {
                    if ($attendanceModel->isMonthlyAttendanceLocked($brandId, $userId, $probeMonth)) {
                        return array('success' => false, 'message' => 'Attendance for part of this leave period is finalized for payroll. Ask HR to reopen the affected month before submitting the request.', 'data' => array());
                    }
                    $probeMonth = date('Y-m-01', strtotime($probeMonth . ' +1 month'));
                }
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Unable to verify attendance lock. Contact HR.', 'data' => array());
            }
            $leaveSession = strtolower(trim((string) ($input['leave_session'] ?? ($input['leave_duration'] ?? 'full_day'))));
            if (!in_array($leaveSession, array('full_day', 'first_half', 'second_half'), true)) {
                $leaveSession = 'full_day';
            }
            if ($leaveSession !== 'full_day') {
                if (empty($policy['allow_half_day'])) {
                    return array('success' => false, 'message' => ($policy['label'] ?? 'This leave type') . ' does not allow half-day leave.', 'data' => array());
                }
                // Half-day leave is always a single calendar day.
                if ($toDate !== $fromDate) {
                    return array('success' => false, 'message' => 'Half-day leave must be requested for a single date.', 'data' => array());
                }
            }
            $input['leave_type'] = $leaveType;
            $input['leave_session'] = $leaveSession;
            $input['leave_policy_rule_id'] = (int) ($policy['rule_id'] ?? 0);
            $input['leave_policy_source'] = (string) ($policy['source'] ?? 'attendance_settings');
        } elseif ($type === 'overtime') {
            $overtimeDate = $this->safeDate($input['overtime_date'] ?? ($input['from_date'] ?? null));
            if ($overtimeDate === null) {
                return array('success' => false, 'message' => 'Please select the overtime date.', 'data' => array());
            }

            $overtimeType = strtolower(trim((string) ($input['overtime_type'] ?? 'hourly')));
            if (!in_array($overtimeType, array('hourly', 'full_day'), true)) {
                return array('success' => false, 'message' => 'Select a valid overtime type.', 'data' => array());
            }

            try {
                $organizationModel = new HRMSOrganizationModel();
                $otPolicy = $organizationModel->getOvertimePolicyForEmployeeDate($brandId, $userId, $overtimeDate);
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Unable to resolve overtime policy. Contact HR.', 'data' => array());
            }
            if (empty($otPolicy['overtime_enabled'])) {
                return array('success' => false, 'message' => 'Overtime is disabled by your effective Attendance Policy.', 'data' => array());
            }
            try {
                if ((new HRMSAttendanceModel())->isMonthlyAttendanceLocked($brandId, $userId, $overtimeDate)) {
                    return array('success' => false, 'message' => 'Attendance for this month is finalized for payroll. Ask HR to reopen the month before submitting an overtime request for this period.', 'data' => array());
                }
            } catch (\Throwable $e) {
                // Older installations without the finalization columns remain compatible.
            }
            if ($overtimeDate < date('Y-m-d') && empty($otPolicy['retroactive_requests_allowed'])) {
                return array('success' => false, 'message' => 'Retroactive overtime requests are not allowed by your Attendance Policy.', 'data' => array());
            }
            if ($overtimeType === 'full_day') {
                $calendarStatus = (string) ($otPolicy['calendar_status'] ?? 'working_day');
                $allowed = ($calendarStatus === 'week_off' && !empty($otPolicy['full_day_allow_week_off']))
                    || ($calendarStatus === 'holiday' && !empty($otPolicy['full_day_allow_holiday']));
                if (!$allowed) {
                    return array('success' => false, 'message' => 'Full-Day OT can be requested only for an eligible holiday or weekly off under the active Attendance Policy.', 'data' => array());
                }
            }

            $requestedMinutes = 0;
            if ($overtimeType === 'hourly') {
                $hours = (float) ($input['requested_overtime_hours'] ?? ($input['overtime_hours'] ?? 0));
                $requestedMinutes = (int) round($hours * 60);
                if ($requestedMinutes <= 0) {
                    return array('success' => false, 'message' => 'Enter the requested overtime hours.', 'data' => array());
                }
                $policyMax = max(0, (int) ($otPolicy['max_overtime_minutes_per_day'] ?? 0));
                if ($policyMax > 0 && $requestedMinutes > $policyMax) {
                    return array('success' => false, 'message' => 'Requested overtime exceeds the policy maximum of ' . round($policyMax / 60, 2) . ' hour(s) for one day.', 'data' => array());
                }
                if ($requestedMinutes > 24 * 60) {
                    return array('success' => false, 'message' => 'Hourly overtime cannot exceed 24 hours for one request.', 'data' => array());
                }
            }

            $fromDate = $overtimeDate;
            $toDate = $overtimeDate;
            $input['overtime_date'] = $overtimeDate;
            $input['overtime_type'] = $overtimeType;
            $input['requested_overtime_minutes'] = $requestedMinutes;
            if ($requestedMinutes > 0) {
                $input['overtime_hours'] = round($requestedMinutes / 60, 2);
            } else {
                // Full-day OT is a day authorization, not an hourly request.
                $input['requested_overtime_hours'] = null;
                $input['overtime_hours'] = null;
            }
        } elseif ($type === 'work_from_home' && $fromDate === null) {
            return array('success' => false, 'message' => 'Please select the request date/from date.', 'data' => array());
        }

        if ($toDate !== null && $fromDate !== null && strtotime($toDate) < strtotime($fromDate)) {
            return array('success' => false, 'message' => 'To date cannot be before from date.', 'data' => array());
        }

        // Exit / Resignation is intake-only until Manager/HR converts it into Exit Management.
        if ($type === 'exit_request') {
            $lwd = $this->safeDate($input['requested_last_working_date'] ?? ($input['to_date'] ?? null));
            if ($lwd === null) {
                return array('success' => false, 'message' => 'Please select the requested last working day.', 'data' => array());
            }
            $toDate = $lwd;
            $fromDate = $fromDate !== null ? $fromDate : $lwd;
            $input['exit_type'] = 'resignation';
            $input['requested_last_working_date'] = $lwd;
            $input['employee_id'] = $userId;
            unset($input['replacement_required'], $input['rehire_eligibility'], $input['confidentiality']);

            try {
                (new \App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService())->assertEmployeeMaySubmitExitRequest($brandId, $userId);
            } catch (\LogicException $e) {
                return array('success' => false, 'message' => $e->getMessage(), 'data' => array());
            }

            if ($title === '' || $title === $this->labelForType('exit_request') || strcasecmp($title, 'Exit Request') === 0) {
                $title = 'Exit / Resignation Request';
            }
        }

        $payload = $this->collectPayload($input);
        try {
            $approvalService = new \App\Services\HRMS\Attendance\AttendanceApprovalPolicyService();
            $eventDate = $fromDate !== null ? $fromDate : date('Y-m-d');
            $policySnapshot = $approvalService->resolveForRequest($brandId, $userId, $type, $eventDate);
            if (!empty($policySnapshot)) {
                $reviewers = $approvalService->resolveReviewers($brandId, $userId, $policySnapshot);
                $payload['approval_policy_snapshot'] = $policySnapshot;
                if (!empty($reviewers['primary_reviewer_user_id'])) {
                    $payload['assigned_reviewer_user_id'] = (int) $reviewers['primary_reviewer_user_id'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS request approval policy snapshot skipped: ' . $e->getMessage());
        }
        $requestCode = 'REQ-' . date('Ymd-His') . '-' . mt_rand(100, 999);
        $assignedTarget = $this->resolveAssignedTarget($brandId, $userId, $this->defaultAssignedType($context, $type, $input), $input, $type);
        if (!empty($assignedTarget['error'])) {
            return array('success' => false, 'message' => (string) $assignedTarget['error'], 'data' => array());
        }

        $insert = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($context['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '') : null,
            'department_id' => !empty($input['department_id']) ? (int) $input['department_id'] : (!empty($context['department_id']) ? (int) $context['department_id'] : null),
            'user_id' => $userId,
            'request_type' => $type,
            'request_code' => $requestCode,
            'title' => $title,
            'description' => $description,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'request_payload' => json_encode($payload),
            'status' => 'pending',
            'requested_by_user_id' => $userId,
            'assigned_to_type' => $assignedTarget['type'],
            'assigned_to_user_id' => $assignedTarget['user_id'],
            'assigned_to_role_key' => $assignedTarget['role_key'],
            'created_at' => date('Y-m-d H:i:s'),
        );

        if ($type === 'leave') {
            if (!$this->beginTransaction()) {
                return array('success' => false, 'message' => 'Unable to start leave request transaction.', 'data' => array());
            }
            try {
                $employeeLock = $this->fetchOne('SELECT id FROM hrms_users WHERE brand_id = ? AND id = ? FOR UPDATE', array($brandId, $userId));
                if (empty($employeeLock)) {
                    throw new \RuntimeException('Unable to lock employee for leave validation.');
                }
                $check = (new HRMSAttendanceWorkbenchModel())->validateLeaveSubmission($brandId, $userId, $fromDate, $toDate, $payload);
                if (empty($check['success'])) {
                    throw new \RuntimeException((string) ($check['message'] ?? 'Leave policy validation failed.'));
                }
                $id = $this->insertRow('hrms_requests', $insert);
                if ($id <= 0) {
                    throw new \RuntimeException('Unable to save leave request.');
                }
                $this->addNote($id, $brandId, $userId, 'employee', 'Request submitted.');
                if (!$this->commitTransaction()) {
                    throw new \RuntimeException('Unable to commit leave request.');
                }
                return array('success' => true, 'message' => 'Request submitted successfully.', 'data' => array('id' => $id, 'request_code' => $requestCode, 'request_type' => $type, 'status' => 'pending', 'linked' => array()));
            } catch (\Throwable $e) {
                $this->rollbackTransaction();
                return array('success' => false, 'message' => $e->getMessage(), 'data' => array());
            }
        }
        $id = $this->insertRow('hrms_requests', $insert);
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Unable to save request.', 'data' => array());
        }

        $linked = array();
        // Hiring still creates its lifecycle row immediately. Exit/HR Cases are created only via conversion.
        if ($type !== 'exit_request' && !in_array($type, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
        $linked = $this->createLifecycleRecordFromRequest($brandId, $id, $userId, $type, $input, $title, $description);
        if (!empty($linked['module']) && !empty($linked['id'])) {
            $this->updateRequestLink($brandId, $id, $linked['module'], (int) $linked['id']);
            } elseif ($type === 'attendance_correction') {
                // Attendance Correction is request-driven but the specialized attendance
                // queue is the decision authority. Do not leave an orphan generic request.
                $this->executeStatement('DELETE FROM hrms_requests WHERE id = ? AND brand_id = ?', array($id, $brandId));
                return array(
                    'success' => false,
                    'message' => !empty($linked['message']) ? (string) $linked['message'] : 'Unable to create the Attendance Correction case.',
                    'data' => array()
                );
            }
        }

        $submitNote = 'Request submitted.';
        if ($type === 'exit_request') {
            $submitNote = 'Exit Request submitted.';
        } elseif (in_array($type, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            $submitNote = 'HR Case intake request submitted.';
        }
        $this->addNote($id, $brandId, $userId, 'employee', $submitNote);

        return array('success' => true, 'message' => 'Request submitted successfully.', 'data' => array('id' => $id, 'request_code' => $requestCode, 'request_type' => $type, 'status' => 'pending', 'linked' => $linked));
    }

    public function approveRequest(array $context, int $id, string $note = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $row = $this->fetchOne('SELECT request_type FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        $rtype = (string) ($row['request_type'] ?? '');
        if ($rtype === 'exit_request') {
            return array(
                'success' => false,
                'message' => 'Exit / Resignation requests cannot be approved here. Use Take into Exit Management to create the Exit case.',
                'data' => array('id' => $id),
            );
        }
        if (in_array($rtype, array('attendance_correction', 'leave', 'overtime'), true)) {
            return array(
                'success' => false,
                'message' => 'Attendance, leave, and overtime requests are reviewed in Attendance > Attendance Workbench.',
                'data' => array('id' => $id),
            );
        }
        if (in_array($rtype, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            return array(
                'success' => false,
                'message' => 'Workplace concerns cannot be decided in Requests. Use Take into Employee Relations to create the governed HR Case.',
                'data' => array('id' => $id),
            );
        }
        return $this->changeStatus($context, $id, 'approved', $note);
    }

    public function rejectRequest(array $context, int $id, string $note = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $row = $this->fetchOne('SELECT request_type FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        $rtype = (string) ($row['request_type'] ?? '');
        if ($rtype === 'exit_request') {
            return array(
                'success' => false,
                'message' => 'Exit / Resignation requests cannot be rejected as a separation decision here. Return for information, or convert into Exit Management.',
                'data' => array('id' => $id),
            );
        }
        if (in_array($rtype, array('attendance_correction', 'leave', 'overtime'), true)) {
            return array(
                'success' => false,
                'message' => 'Attendance, leave, and overtime requests are reviewed in Attendance > Attendance Workbench.',
                'data' => array('id' => $id),
            );
        }
        if (in_array($rtype, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            return array(
                'success' => false,
                'message' => 'Workplace concerns cannot be rejected as a case decision in Requests. Return for information or take the request into Employee Relations.',
                'data' => array('id' => $id),
            );
        }
        return $this->changeStatus($context, $id, 'rejected', $note);
    }

    /**
     * Finalize an Attendance Workbench-owned request without allowing the generic
     * Request Center to become the decision authority for leave/overtime.
     */
    public function reviewAttendanceWorkbenchRequest(array $context, int $id, string $status, string $note = ''): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, array('approved', 'rejected'), true)) {
            return array('success' => false, 'message' => 'Invalid Attendance Workbench decision.', 'data' => array('id' => $id));
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $row = $this->fetchOne('SELECT request_type FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        $type = (string) ($row['request_type'] ?? '');
        if (!in_array($type, array('leave', 'overtime'), true)) {
            return array('success' => false, 'message' => 'This request is not owned by Attendance Workbench.', 'data' => array('id' => $id));
        }

        return $this->changeStatus($context, $id, $status, $note, array('pending', 'under_intake_review'));
    }

    public function cancelRequest(array $context, int $id, string $note = ''): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array('success' => false, 'message' => 'Request table missing.', 'data' => array());
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $userId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        $row = $this->fetchOne('SELECT id, user_id, status, request_type, linked_record_id FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        if (empty($row)) {
            return array('success' => false, 'message' => 'Request not found.', 'data' => array());
        }
        if ((int) ($row['user_id'] ?? 0) !== $userId && !$this->buildScope($context)['can_view_all']) {
            return array('success' => false, 'message' => 'You can only cancel your own pending request.', 'data' => array());
        }
        if ((string) ($row['request_type'] ?? '') === 'exit_request' && ((int) ($row['linked_record_id'] ?? 0) > 0 || (string) ($row['status'] ?? '') === 'converted_to_exit')) {
            return array('success' => false, 'message' => 'This request is already in Exit Management. Use My Exit withdrawal instead of request cancellation.', 'data' => array());
        }
        if (!in_array((string) ($row['status'] ?? ''), array('pending', 'returned_for_information', 'under_intake_review'), true)) {
            return array('success' => false, 'message' => 'Only open intake requests can be cancelled.', 'data' => array());
        }

        $isLeave = ($row['request_type'] ?? '') === 'leave';
        // Leave cancellation is a compare-and-set on the current status, so exactly one row must change.
        // (affected_rows must be read before the statement closes; see HRMSBaseModel::updateRowsAffected.)
        $affected = $this->updateRowsAffected('hrms_requests', array('status' => 'cancelled', 'admin_note' => $note !== '' ? $note : null, 'updated_at' => date('Y-m-d H:i:s')), array_merge(array('id' => $id, 'brand_id' => $brandId), $isLeave ? array('status' => (string) $row['status']) : array()));
        $ok = $isLeave ? ($affected === 1) : ($affected >= 0);
        if ($ok) {
            if ((string) ($row['request_type'] ?? '') !== 'exit_request') {
            $this->syncLifecycleStatus($brandId, $id, (string) ($row['request_type'] ?? ''), 'cancelled', $userId, $note);
            }
            $this->addNote($id, $brandId, $userId, 'employee', ((string) ($row['request_type'] ?? '') === 'exit_request' ? 'Exit Request cancelled.' : 'Request cancelled.') . ($note !== '' ? ' ' . $note : ''));
        }

        return array('success' => $ok, 'message' => $ok ? 'Request cancelled successfully.' : 'Unable to cancel request.', 'data' => array('id' => $id, 'status' => 'cancelled'));
    }

    private function changeStatus(array $context, int $id, string $status, string $note = '', array $allowedFromStatuses = array('pending')): array
    {
        if (!$this->tableExists('hrms_requests')) {
            return array('success' => false, 'message' => 'Request table missing.', 'data' => array());
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $reviewerId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        if ($id <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $reviewerId <= 0) {
            return array('success' => false, 'message' => 'Invalid request.', 'data' => array());
        }

        $row = $this->fetchOne('SELECT id, user_id, request_type, status, assigned_to_type, assigned_to_user_id, assigned_to_role_key FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        if (empty($row)) {
            return array('success' => false, 'message' => 'Request not found.', 'data' => array());
        }
        if (!in_array((string) ($row['status'] ?? ''), $allowedFromStatuses, true)) {
            return array('success' => false, 'message' => 'This request is not awaiting a decision.', 'data' => array());
        }
        if ((int) ($row['user_id'] ?? 0) === $reviewerId) {
            return array('success' => false, 'message' => 'You cannot approve or reject your own request.', 'data' => array());
        }
        if (!$this->canReviewAssignedRequest($context, $row)) {
            return array('success' => false, 'message' => 'This request is not assigned to you.', 'data' => array());
        }

        $note = trim($note);
        // Leave decisions are compare-and-set on the status read above: exactly one row must change,
        // otherwise another reviewer (or a cancellation) got there first. The count is read before the
        // statement closes; $this->db->affected_rows is always -1 afterwards.
        $isLeaveRow = (string) ($row['request_type'] ?? '') === 'leave';
        $affected = $this->updateRowsAffected('hrms_requests', array('status' => $status, 'reviewed_by_user_id' => $reviewerId, 'reviewed_at' => date('Y-m-d H:i:s'), 'admin_note' => $note !== '' ? $note : null, 'updated_at' => date('Y-m-d H:i:s')), array_merge(array('id' => $id, 'brand_id' => $brandId), $isLeaveRow ? array('status' => (string) $row['status']) : array()));
        $ok = $isLeaveRow ? ($affected === 1) : ($affected >= 0);
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to update request; refresh its current status.', 'data' => array());
        }

        $this->syncLifecycleStatus($brandId, $id, (string) ($row['request_type'] ?? ''), $status, $reviewerId, $note);
        $this->addNote($id, $brandId, $reviewerId, 'admin', $this->labelize($status) . ($note !== '' ? ': ' . $note : '.'));

        return array('success' => true, 'message' => 'Request ' . $status . ' successfully.', 'data' => array('id' => $id, 'status' => $status));
    }

    private function createLifecycleRecordFromRequest($brandId, int $requestId, int $userId, string $type, array $input, string $title, string $description): array
    {
        if ($type === 'hiring_request' && $this->tableExists('hrms_hiring_requests')) {
            $row = array(
                'brand_id' => $brandId,
                'branch_id' => !empty($input['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($input['branch_id'] ?? '') : null,
                'department_id' => !empty($input['department_id']) ? (int) $input['department_id'] : null,
                'designation_id' => !empty($input['designation_id']) ? (int) $input['designation_id'] : null,
                'requested_by_user_id' => $userId,
                'request_title' => $title,
                'vacancies' => max(1, (int) ($input['vacancies'] ?? 1)),
                'hiring_type' => $this->inList((string) ($input['hiring_type'] ?? 'new_position'), array('new_position', 'replacement', 'temporary', 'internship'), 'new_position'),
                'employment_type' => $this->inList((string) ($input['employment_type'] ?? 'full_time'), array('full_time', 'part_time', 'contract', 'intern', 'consultant'), 'full_time'),
                'required_by_date' => $this->safeDate($input['required_by_date'] ?? null),
                'reason' => $description,
                'skills_required' => trim((string) ($input['skills_required'] ?? '')),
                'experience_required' => trim((string) ($input['experience_required'] ?? '')),
                'salary_range_min' => $this->safeDecimal($input['salary_range_min'] ?? null),
                'salary_range_max' => $this->safeDecimal($input['salary_range_max'] ?? null),
                'status' => 'submitted',
                'created_at' => date('Y-m-d H:i:s'),
            );
            if ($this->columnExists('hrms_hiring_requests', 'source_request_id')) {
                $row['source_request_id'] = $requestId;
            }
            $id = $this->insertRow('hrms_hiring_requests', $row);
            return array('module' => 'talent_hiring', 'id' => $id);
        }

        if ($type === 'attendance_correction' && $this->tableExists('hrms_attendance_corrections')) {
            try {
                $result = (new HRMSAttendanceModel())->createCorrectionFromRequestCenter($brandId, $requestId);
                if (!empty($result['success']) && !empty($result['correction_id'])) {
                    return array('module' => 'attendance_corrections', 'id' => (int) $result['correction_id']);
                }
                return array('message' => (string) ($result['message'] ?? 'Unable to create Attendance Correction case.'));
            } catch (\Throwable $e) {
                return array('message' => 'Unable to create Attendance Correction case: ' . $e->getMessage());
            }
        }

        if ($type === 'exit_request' && $this->tableExists('hrms_exit_records')) {
            // Intentionally no-op: Exit cases are created only via ExitRequestIntakeService::convertRequestToExit.
            // Legacy parallel write against the Exit case table is removed to keep Exit as the separation authority.
        return array();
    }

        return array();
    }

    private function syncLifecycleStatus($brandId, int $requestId, string $type, string $status, int $actorId, string $note = ''): void
    {
        if ($type === 'hiring_request' && $this->tableExists('hrms_hiring_requests') && $this->columnExists('hrms_hiring_requests', 'source_request_id')) {
            $targetStatus = $status === 'approved' ? 'approved' : ($status === 'rejected' ? 'rejected' : 'cancelled');
            $this->updateRows('hrms_hiring_requests', array('status' => $targetStatus, 'reviewed_by_user_id' => $actorId, 'reviewed_at' => date('Y-m-d H:i:s'), 'review_note' => $note !== '' ? $note : null, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'source_request_id' => $requestId));
        }

        if ($type === 'attendance_correction'
            && $status === 'cancelled'
            && $this->tableExists('hrms_attendance_corrections')
            && $this->columnExists('hrms_attendance_corrections', 'source_request_id')) {
            $this->updateRows(
                'hrms_attendance_corrections',
                array('status' => 'cancelled', 'admin_note' => $note !== '' ? $note : null, 'updated_at' => date('Y-m-d H:i:s')),
                array('brand_id' => $brandId, 'source_request_id' => $requestId, 'status' => 'pending')
            );
        }

        // Exit request statuses must never mutate Exit case rows. Exit Management owns the state machine.
    }

    private function updateRequestLink($brandId, int $requestId, string $module, int $recordId): void
    {
        $data = array('updated_at' => date('Y-m-d H:i:s'));
        if ($this->columnExists('hrms_requests', 'linked_module')) {
            $data['linked_module'] = $module;
        }
        if ($this->columnExists('hrms_requests', 'linked_record_id')) {
            $data['linked_record_id'] = $recordId;
        }
        if (count($data) > 1) {
            $this->updateRows('hrms_requests', $data, array('id' => $requestId, 'brand_id' => $brandId));
        }
    }

    private function findLinkedLifecycleRecordId($brandId, int $requestId, string $type): int
    {
        if ($type === 'hiring_request' && $this->tableExists('hrms_hiring_requests') && $this->columnExists('hrms_hiring_requests', 'source_request_id')) {
            $row = $this->fetchOne('SELECT id FROM hrms_hiring_requests WHERE brand_id = ? AND source_request_id = ? LIMIT 1', array($brandId, $requestId));
            return (int) ($row['id'] ?? 0);
        }
        if ($type === 'exit_request' && $this->tableExists('hrms_exit_records') && $this->columnExists('hrms_exit_records', 'source_request_id')) {
            $row = $this->fetchOne('SELECT id FROM hrms_exit_records WHERE brand_id = ? AND source_request_id = ? LIMIT 1', array($brandId, $requestId));
            return (int) ($row['id'] ?? 0);
        }
        if (in_array($type, array('hr_case_request','grievance_request','complaint_request'), true) && $this->tableExists('hrms_er_v2_cases') && $this->columnExists('hrms_er_v2_cases', 'source_request_id')) {
            $row = $this->fetchOne('SELECT id FROM hrms_er_v2_cases WHERE brand_id = ? AND source_request_id = ? LIMIT 1', array($brandId, $requestId));
            return (int) ($row['id'] ?? 0);
        }
        if ($type === 'attendance_correction' && $this->tableExists('hrms_attendance_corrections') && $this->columnExists('hrms_attendance_corrections', 'source_request_id')) {
            $row = $this->fetchOne('SELECT id FROM hrms_attendance_corrections WHERE brand_id = ? AND source_request_id = ? LIMIT 1', array($brandId, $requestId));
            return (int) ($row['id'] ?? 0);
        }
        return 0;
    }

    private function getStats(array $context): array
    {
        $rows = $this->getRequests($context, array(), 300);
        $stats = $this->emptyStats();
        foreach ($rows as $row) {
            $stats['total']++;
            $status = (string) ($row['status'] ?? 'pending');
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
            if (!empty($row['is_mine'])) {
                $stats['mine']++;
            }
            if (!empty($row['is_inbox'])) {
                $stats['assigned']++;
            }
            if (in_array($row['request_type'], array('hiring_request','exit_request'), true)) {
                $stats['talent']++;
            }
        }
        return $stats;
    }

    private function emptyStats(): array
    {
        return array('total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'mine' => 0, 'assigned' => 0, 'talent' => 0);
    }

    private function buildScope(array $context): array
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $permissions = array_values(array_unique(array_map('strval', $permissions)));
        $roleKeys = is_array($context['role_keys'] ?? null) ? array_map('strtolower', array_map('strval', $context['role_keys'])) : array();
        $roleKeys = array_values(array_unique(array_filter($roleKeys)));
        $userType = strtolower((string) ($context['user_type'] ?? ''));
        $userId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));

        $isHr = in_array('hr', $roleKeys, true) || in_array('hr_admin', $roleKeys, true) || $userType === 'hr' || $userType === 'hr_admin';
        $isAdmin = in_array('*', $permissions, true)
            || in_array('admin', $roleKeys, true)
            || in_array('brand_admin', $roleKeys, true)
            || $userType === 'admin'
            || $userType === 'brand_admin';

        $canReview = $isAdmin
            || in_array('requests.manage', $permissions, true)
            || in_array('requests.approve.assigned', $permissions, true)
            || in_array('attendance.workbench.manage', $permissions, true)
            || in_array('attendance.corrections.manage', $permissions, true);

        return array(
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            'user_id' => $userId,
            'can_manage' => $canReview,
            'can_review' => $canReview,
            'can_view_all' => $isAdmin,
            'is_admin' => $isAdmin,
            'is_hr' => $isHr,
            'role_keys' => $roleKeys,
            'user_type' => $userType,
        );
    }

    private function isInboxRow(array $scope, array $row): bool
    {
        $status = (string) ($row['status'] ?? '');
        $openStatuses = array('pending', 'under_intake_review', 'returned_for_information');
        if (!in_array($status, $openStatuses, true)) {
            return false;
        }

        if (!empty($scope['can_view_all'])) {
            return true;
        }

        $assignedUserId = (int) ($row['assigned_to_user_id'] ?? 0);
        if ($assignedUserId > 0) {
            return $assignedUserId === (int) $scope['user_id'];
        }

        $roleKey = strtolower(trim((string) ($row['assigned_to_role_key'] ?? '')));
        $roleKeys = is_array($scope['role_keys'] ?? null) ? $scope['role_keys'] : array();
        if ($roleKey !== '' && in_array($roleKey, $roleKeys, true)) {
            return true;
        }

        return (string) ($row['assigned_to_type'] ?? '') === 'hr'
            && ($roleKey === '' || $roleKey === 'hr')
            && !empty($scope['is_hr']);
    }

    private function findResignationRequestErCases($brandId, int $requestId): array
    {
        $result = array('active' => array(), 'cancelled' => array());
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0) {
            return $result;
        }

        if ($this->tableExists('hrms_er_v2_cases')) {
            $result['active'] = $this->fetchOne(
                "SELECT id,case_number,status,confidentiality,category_code AS case_type_key,'employee_relations_v2' AS module
                 FROM hrms_er_v2_cases
                 WHERE brand_id=? AND source_type='exit_request_referral' AND source_request_id=? AND status<>'cancelled'
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $requestId)
            );
            $result['cancelled'] = $this->fetchOne(
                "SELECT id,case_number,status,confidentiality,category_code AS case_type_key,'employee_relations_v2' AS module
                 FROM hrms_er_v2_cases
                 WHERE brand_id=? AND source_type='exit_request_referral' AND source_request_id=? AND status='cancelled'
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $requestId)
            );
            if (!empty($result['active']['id']) || !empty($result['cancelled']['id'])) {
                return $result;
            }
        }

        if (!$this->tableExists('hrms_hr_case_links') || !$this->tableExists('hrms_hr_cases')) {
            return $result;
        }
        $result['active'] = $this->fetchOne(
            "SELECT c.id,c.case_number,c.status,c.confidentiality,c.case_type_key,'hr_cases' AS module
             FROM hrms_hr_case_links l
             INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
             WHERE l.brand_id=? AND l.linked_entity_type='request'
               AND l.linked_entity_id=? AND l.link_role='from_resignation_request'
               AND c.status<>'cancelled'
             ORDER BY c.id DESC LIMIT 1",
            array($brandId, $requestId)
        );
        $result['cancelled'] = $this->fetchOne(
            "SELECT c.id,c.case_number,c.status,c.confidentiality,c.case_type_key,'hr_cases' AS module
             FROM hrms_hr_case_links l
             INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
             WHERE l.brand_id=? AND l.linked_entity_type='request'
               AND l.linked_entity_id=? AND l.link_role='from_resignation_request'
               AND c.status='cancelled'
             ORDER BY c.id DESC LIMIT 1",
            array($brandId, $requestId)
        );
        return $result;
    }

    private function canActOnAssignedRequestIgnoringStatus(array $context, array $row): bool
    {
        $scope = $this->buildScope($context);
        if (!empty($scope['can_view_all'])) {
            return true;
        }
        $actorId = (int) ($scope['user_id'] ?? 0);
        $assignedUserId = (int) ($row['assigned_to_user_id'] ?? 0);
        if ($assignedUserId > 0) {
            return $assignedUserId === $actorId;
        }
        $roleKey = strtolower(trim((string) ($row['assigned_to_role_key'] ?? '')));
        $roleKeys = is_array($scope['role_keys'] ?? null) ? $scope['role_keys'] : array();
        if ($roleKey !== '' && in_array($roleKey, $roleKeys, true)) {
            return true;
        }
        return (string) ($row['assigned_to_type'] ?? '') === 'hr'
            && ($roleKey === '' || $roleKey === 'hr')
            && !empty($scope['is_hr']);
    }

    private function canConvertExitRequest(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        if (\App\Services\HRMS\ExitManagement\ExitPermissionResolver::can($permissions, 'exit.intake.convert')) {
            return true;
        }
        $scope = $this->buildScope($context);
        return !empty($scope['can_review']);
    }

    private function canConvertHrCaseRequest(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        // Do not fall back to generic request can_review — ER conversion is triage/manage only.
        return \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
            || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.manage');
    }

    private function statusLabelFor(string $requestType, string $status): string
    {
        if ($requestType === 'exit_request') {
            $map = array(
                'pending' => 'Submitted',
                'under_intake_review' => 'Under intake review',
                'returned_for_information' => 'Returned for information',
                'converted_to_exit' => 'Converted to Exit Management',
                'cancelled' => 'Cancelled',
                'approved' => 'Converted to Exit Management',
                'rejected' => 'Closed',
            );
            if (isset($map[$status])) {
                return $map[$status];
            }
        }
        if (in_array($requestType, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            $map = array(
                'pending' => 'Submitted',
                'under_intake_review' => 'Under intake review',
                'returned_for_information' => 'Returned for information',
                'converted_to_hr_case' => 'Converted to Employee Relations',
                'approved' => 'Converted to Employee Relations',
                'cancelled' => 'Cancelled',
                'rejected' => 'Closed',
            );
            if (isset($map[$status])) {
                return $map[$status];
            }
        }
        return $this->labelize($status);
    }

    private function redactExitPayloadForViewer(array $payload, bool $isOwner): array
    {
        $allowed = array(
            'requested_last_working_date',
            'exit_type',
            'attachment_note',
            'submitted_from',
        );
        $out = array();
        foreach ($allowed as $key) {
            if (array_key_exists($key, $payload)) {
                $out[$key] = $payload[$key];
            }
        }
        // Force resignation-only vocabulary for employee intake.
        if (isset($out['exit_type'])) {
            $out['exit_type'] = 'resignation';
        }
        return $out;
    }

    public function addPublicNote(int $requestId, $brandId, int $userId, string $type, string $text): void
    {
        $this->addNote($requestId, $brandId, $userId, $type, $text);
    }

    private function canReviewAssignedRequest(array $context, array $row): bool
    {
        $scope = $this->buildScope($context);
        if (!empty($scope['can_view_all'])) {
            return true;
        }
        if (empty($scope['can_review'])) {
            return false;
        }
        return $this->isInboxRow($scope, $row);
    }

    private function collectPayload(array $input): array
    {
        $keys = array('leave_type','leave_session','leave_duration','leave_policy_rule_id','leave_policy_source','overtime_type','overtime_date','requested_overtime_hours','requested_overtime_minutes','expected_start_time','expected_end_time','attendance_date','correction_type','requested_check_in','requested_check_out','requested_status','overtime_hours','document_type','payroll_month','profile_field','profile_changes','correction_area','current_value','requested_value','work_mode','contact_during_wfh','attachment_note','department_id','designation_id','vacancies','hiring_type','employment_type','required_by_date','experience_required','skills_required','salary_range_min','salary_range_max','employee_id','exit_type','requested_last_working_date','replacement_required','case_type_key','subject_user_id','affected_user_id','severity','confidentiality');
        $payload = array(
            'submitted_from' => trim((string) ($input['submitted_from'] ?? 'requests_module')),
        );
        foreach ($keys as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            if (is_array($input[$key])) {
                if (!empty($input[$key])) {
                    $payload[$key] = $input[$key];
                }
                continue;
            }
            if (trim((string) $input[$key]) !== '') {
                $payload[$key] = trim((string) $input[$key]);
            }
        }
        return $payload;
    }

    private function defaultAssignedType(array $context, string $type, array $input): string
    {
        $requested = strtolower(trim((string) ($input['assigned_to_type'] ?? ($input['route_target'] ?? ''))));

        // Employee Relations intake is confidential by default. Never route a grievance/
        // complaint to a department manager or generic admin target based on client input.
        if (in_array($type, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            return in_array($requested, array('specific_hr', 'hr_user'), true) ? $requested : 'hr';
        }

        if ($requested !== '') {
            return $requested;
        }

        if ($type === 'exit_request') {
            // Prefer reporting-line manager intake; fall back to HR queue.
            return 'department_manager';
        }
        if (in_array($type, array('leave', 'overtime'), true)) {
            // Attendance-impacting employee requests should normally reach the
            // reporting-line manager first; resolveAssignedTarget falls back to HR.
            return 'department_manager';
        }
        if (in_array($type, array('hr_case_request', 'grievance_request', 'complaint_request'), true)) {
            return 'hr';
        }

        if ($type === 'hiring_request' || $type === 'payroll_query' || $type === 'document_request') {
            return 'hr';
        }

        return $this->isManagerContext($context) ? 'admin' : 'hr';
    }

    private function resolveAssignedTarget($brandId, int $requesterId, string $type, array $input = array(), string $requestType = ''): array
    {
        $type = $this->normalizeAssignedToType($type);
        $selectedUserId = (int) ($input['assigned_to_user_id'] ?? ($input['reviewer_user_id'] ?? 0));
        $isHrCaseIntake = in_array($requestType, array('hr_case_request', 'grievance_request', 'complaint_request'), true);

        // Defense in depth: sensitive Employee Relations intake can only enter the HR
        // queue or a specifically selected, eligible HR reviewer.
        if ($isHrCaseIntake && !in_array($type, array('hr', 'specific_hr', 'hr_user'), true)) {
            $type = 'hr';
            $selectedUserId = 0;
        }

        if ($type === 'specific_hr' || $type === 'hr_user' || $selectedUserId > 0) {
            if ($selectedUserId <= 0) {
                return array('error' => 'Please select the HR reviewer for this request.');
            }

            $reviewer = $this->findEligibleReviewerUser($brandId, $selectedUserId, $requesterId);
            if (empty($reviewer)) {
                return array('error' => 'Selected reviewer is not an active HR/Admin reviewer.');
            }

            // Sensitive ER intake must never assign the named subject (or affected employee) as reviewer.
            if ($isHrCaseIntake) {
                $subjectId = (int) ($input['subject_user_id'] ?? ($input['primary_subject_user_id'] ?? 0));
                $affectedId = (int) ($input['affected_user_id'] ?? ($input['primary_affected_user_id'] ?? 0));
                if (($subjectId > 0 && $selectedUserId === $subjectId)
                    || ($affectedId > 0 && $selectedUserId === $affectedId)) {
                    return array('error' => 'Sensitive Employee Relations requests cannot be routed to the subject or affected employee.');
                }
            }

            return array('type' => 'hr', 'user_id' => $selectedUserId, 'role_key' => null);
        }

        if ($type === 'admin') {
            $adminId = $this->findBrandAdminUserId($brandId, $requesterId);
            return array('type' => 'admin', 'user_id' => $adminId > 0 ? $adminId : null, 'role_key' => $adminId > 0 ? null : 'admin');
        }

        if ($type === 'department_manager') {
            $managerId = $this->findRequesterDepartmentManagerId($brandId, $requesterId);
            if ($managerId > 0 && $managerId !== $requesterId) {
                return array('type' => 'department_manager', 'user_id' => $managerId, 'role_key' => null);
            }
            if (in_array($requestType, array('exit_request', 'leave', 'overtime'), true)) {
                return array('type' => 'hr', 'user_id' => null, 'role_key' => 'hr');
            }
            return array('error' => 'No active department manager is assigned for your profile.');
        }

        return array('type' => 'hr', 'user_id' => null, 'role_key' => 'hr');
    }

    private function normalizeAssignedToType(string $type): string
    {
        $type = strtolower(trim($type));
        return in_array($type, array('hr', 'specific_hr', 'hr_user', 'admin', 'department_manager'), true) ? $type : 'hr';
    }

    private function findEligibleReviewerUser($brandId, int $userId, int $requesterId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0 || $userId === $requesterId || !$this->tableExists('hrms_users')) {
            return array();
        }

        if ($this->tableExists('hrms_user_roles') && $this->tableExists('hrms_roles')) {
            $row = $this->fetchOne(
                "
                SELECT u.id
                FROM hrms_users u
                LEFT JOIN hrms_user_roles ur ON ur.user_id = u.id AND ur.brand_id = u.brand_id AND ur.status = 'active'
                LEFT JOIN hrms_roles r ON r.id = ur.role_id AND r.status = 'active'
                WHERE u.id = ?
                  AND u.brand_id = ?
                  AND u.status = 'active'
                  AND u.can_login = 1
                  AND (
                        u.user_type IN ('hr', 'hr_admin', 'admin', 'brand_admin')
                        OR r.role_key IN ('hr', 'admin', 'brand_admin')
                  )
                LIMIT 1
                ",
                array($userId, $brandId)
            );
            return is_array($row) ? $row : array();
        }

        $row = $this->fetchOne(
            "SELECT id FROM hrms_users WHERE id = ? AND brand_id = ? AND id <> ? AND status = 'active' AND can_login = 1 AND user_type IN ('hr', 'hr_admin', 'admin', 'brand_admin') LIMIT 1",
            array($userId, $brandId, $requesterId)
        );

        return is_array($row) ? $row : array();
    }

    private function assignmentLabel(array $row): string
    {
        $assignedName = trim((string) ($row['assigned_to_name'] ?? ''));
        if ($assignedName !== '') {
            return 'Assigned to ' . $assignedName;
        }

        $roleKey = trim((string) ($row['assigned_to_role_key'] ?? ''));
        if ($roleKey !== '') {
            return 'Assigned to ' . $this->labelize($roleKey) . ' queue';
        }

        $type = trim((string) ($row['assigned_to_type'] ?? 'hr'));
        return 'Assigned to ' . $this->labelize($type);
    }

    private function isManagerContext(array $context): bool
    {
        $roleKeys = isset($context['role_keys']) && is_array($context['role_keys']) ? array_map('strtolower', array_map('strval', $context['role_keys'])) : array();
        $userType = strtolower(trim((string) ($context['user_type'] ?? '')));
        return in_array('manager', $roleKeys, true) || in_array('department_manager', $roleKeys, true) || in_array('team_lead', $roleKeys, true) || $userType === 'manager' || $userType === 'department_manager' || $userType === 'team_lead';
    }

    private function findBrandAdminUserId($brandId, int $requesterId): int
    {
        $row = $this->fetchOne("SELECT id FROM hrms_users WHERE brand_id = ? AND id <> ? AND status = 'active' AND user_type IN ('brand_admin', 'admin') ORDER BY id ASC LIMIT 1", array($brandId, $requesterId));
        return (int) ($row['id'] ?? 0);
    }

    private function findRequesterDepartmentManagerId($brandId, int $requesterId): int
    {
        $row = $this->fetchOne("SELECT d.manager_user_id FROM hrms_users u LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id WHERE u.id = ? AND u.brand_id = ? LIMIT 1", array($requesterId, $brandId));
        return (int) ($row['manager_user_id'] ?? 0);
    }

    private function addNote(int $requestId, $brandId, int $userId, string $type, string $text): void
    {
        if (!$this->tableExists('hrms_request_notes') || trim($text) === '') {
            return;
        }
        $this->insertRow('hrms_request_notes', array('request_id' => $requestId, 'brand_id' => $brandId, 'user_id' => $userId > 0 ? $userId : null, 'note_type' => $type, 'note_text' => trim($text), 'created_at' => date('Y-m-d H:i:s')));
    }

    public function requestTypes(): array
    {
        $out = array();
        foreach ($this->allowedTypes as $type) {
            $out[$type] = $this->labelForType($type);
        }
        return $out;
    }

    public function statuses(): array
    {
        return array(
            'pending',
            'under_intake_review',
            'returned_for_information',
            'converted_to_exit',
            'converted_to_hr_case',
            'approved',
            'rejected',
            'cancelled',
        );
    }

    public function labelForType(string $type): string
    {
        $map = array(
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
        return $map[$type] ?? 'Other Request';
    }

    private function safeDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        $time = strtotime($value);
        return $time ? date('Y-m-d', $time) : null;
    }

    private function safeDecimal($value)
    {
        $value = trim((string) $value);
        return $value === '' || !is_numeric($value) ? null : (float) $value;
    }

    private function inList(string $value, array $allowed, string $fallback): string
    {
        $value = strtolower(trim($value));
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function decodePayload($value): array
    {
        if (empty($value)) return array();
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function formatDateRange($from, $to): string
    {
        $from = trim((string) $from); $to = trim((string) $to);
        if ($from === '' && $to === '') return '—';
        $fromLabel = $from !== '' ? $this->formatDate($from) : '—';
        if ($to === '' || $to === $from) return $fromLabel;
        return $fromLabel . ' — ' . $this->formatDate($to);
    }

    private function formatDateTime($value): string
    {
        if (empty($value)) return '—';
        $time = strtotime((string) $value);
        return $time ? date('M d, Y h:i A', $time) : '—';
    }

    private function labelize(string $value): string
    {
        return ucwords(trim(str_replace('_', ' ', $value)));
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));
        $first = isset($parts[0]) && $parts[0] !== '' ? strtoupper(substr($parts[0], 0, 1)) : 'U';
        $last = count($parts) > 1 ? strtoupper(substr($parts[count($parts) - 1], 0, 1)) : '';
        return $first . ($last !== '' && $last !== $first ? $last : '');
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1', array($table));
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1', array($table, $column));
        return (int) ($row['total'] ?? 0) > 0;
    }
}

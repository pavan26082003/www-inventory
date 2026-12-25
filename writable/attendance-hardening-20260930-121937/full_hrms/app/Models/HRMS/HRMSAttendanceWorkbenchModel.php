<?php

namespace App\Models\HRMS;

use RuntimeException;

/**
 * Attendance Workbench orchestration for leave/LOP and overtime requests.
 *
 * Request Center remains the employee intake surface. This model is the
 * attendance-impact decision/apply layer and deliberately keeps corrections in
 * HRMSAttendanceModel for backward compatibility.
 *
 * PHP 7.4 compatible.
 */
class HRMSAttendanceWorkbenchModel extends HRMSBaseModel
{
    private HRMSRequestModel $requestModel;
    private HRMSAttendanceModel $attendanceModel;
    private HRMSOrganizationModel $organizationModel;

    public function __construct()
    {
        parent::__construct();
        $this->requestModel = new HRMSRequestModel();
        $this->attendanceModel = new HRMSAttendanceModel();
        $this->organizationModel = new HRMSOrganizationModel();
    }

    public function getDashboard(array $context, array $filters = array()): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($brandId <= 0) {
            return array(
                'stats' => $this->emptyStats(),
                'needs_review' => array(),
                'leave' => array(),
                'overtime' => array(),
                'history' => array(),
                'schema_ready' => false,
            );
        }

        $leaveRows = $this->getLeaveRows($context, $filters);
        $overtimeRows = $this->getOvertimeRows($context, $filters);
        $correctionRows = array();
        $correctionStats = array('pending' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0, 'total' => 0);
        try {
            $corr = $this->attendanceModel->getCorrectionsData(array(
                'brand_id' => $brandId,
                'date_from' => $filters['date_from'] ?? date('Y-m-d', strtotime('-180 days')),
                'date_to' => $filters['date_to'] ?? date('Y-m-d'),
                'limit' => 100,
                'offset' => 0,
            ));
            $correctionStats = is_array($corr['stats'] ?? null) ? $corr['stats'] : $correctionStats;
            $correctionRows = is_array($corr['rows'] ?? null) ? $corr['rows'] : array();
        } catch (\Throwable $e) {
            log_message('warning', 'Attendance Workbench correction data failed: ' . $e->getMessage());
        }

        $needsReview = array();
        $history = array();

        foreach ($correctionRows as $row) {
            if ((string) ($row['status'] ?? '') === 'pending') {
                $needsReview[] = $this->toUnifiedCorrectionItem($row);
            } else {
                $history[] = $this->toUnifiedCorrectionItem($row);
            }
        }
        foreach ($leaveRows as $row) {
            if (in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review'), true)) {
                $needsReview[] = $this->toUnifiedItem('leave', $row);
            } else {
                $history[] = $this->toUnifiedItem('leave', $row);
            }
        }
        foreach ($overtimeRows as $row) {
            $stage = (string) ($row['stage'] ?? '');
            if (in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review'), true)
                || in_array($stage, array('authorized_awaiting_attendance', 'ready_to_finalize'), true)) {
                $needsReview[] = $this->toUnifiedItem('overtime', $row);
            } else {
                $history[] = $this->toUnifiedItem('overtime', $row);
            }
        }

        usort($needsReview, function ($a, $b) {
            return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
        });
        usort($history, function ($a, $b) {
            return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
        });

        $leavePending = $this->countStatuses($leaveRows, array('pending', 'under_intake_review'));
        $overtimePending = 0;
        foreach ($overtimeRows as $row) {
            if (in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review'), true)
                || in_array((string) ($row['stage'] ?? ''), array('authorized_awaiting_attendance', 'ready_to_finalize'), true)) {
                $overtimePending++;
            }
        }

        return array(
            'stats' => array(
                'needs_review' => (int) ($correctionStats['pending'] ?? 0) + $leavePending + $overtimePending,
                'attendance_pending' => (int) ($correctionStats['pending'] ?? 0),
                'leave_pending' => $leavePending,
                'overtime_pending' => $overtimePending,
                'leave_approved' => $this->countStatuses($leaveRows, array('approved')),
                'overtime_finalized' => count(array_filter($overtimeRows, function ($row) {
                    return (string) ($row['stage'] ?? '') === 'finalized';
                })),
            ),
            'correction_stats' => $correctionStats,
            'needs_review' => array_slice($needsReview, 0, 100),
            'attendance' => $correctionRows,
            'leave' => $leaveRows,
            'overtime' => $overtimeRows,
            'history' => array_slice($history, 0, 150),
            'schema_ready' => $this->isSchemaReady(),
            'schema_message' => $this->isSchemaReady()
                ? ''
                : 'Run the Attendance Workbench SQL patch before applying leave/LOP or payable overtime.',
        );
    }

    public function getLeaveRows(array $context, array $filters = array()): array
    {
        $rows = $this->requestModel->getRequests($context, array('request_type' => 'leave'), 300);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->enrichLeaveRow($row);
        }
        return $this->filterRows($out, $filters);
    }

    public function getOvertimeRows(array $context, array $filters = array()): array
    {
        $rows = $this->requestModel->getRequests($context, array('request_type' => 'overtime'), 300);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->enrichOvertimeRow($row);
        }
        return $this->filterRows($out, $filters);
    }

    public function decideLeave(array $context, int $requestId, string $decision, string $note = ''): array
    {
        $decision = strtolower(trim($decision));
        if (!in_array($decision, array('approve', 'reject'), true)) {
            return $this->fail('Invalid leave decision.');
        }

        $row = $this->findVisibleRequest($context, $requestId, 'leave');
        if (empty($row)) {
            return $this->fail('Leave request was not found in your Attendance Workbench queue.');
        }
        if (!$this->canActOnRow($context, $row)) {
            return $this->fail('This leave request is not assigned to you.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review'), true)) {
            return $this->fail('Only open leave requests can be decided.');
        }

        $brandId = (int) ($context['brand_id'] ?? 0);
        $actorId = $this->contextUserId($context);
        $note = trim($note);

        if ($decision === 'reject') {
            $result = $this->requestModel->reviewAttendanceWorkbenchRequest($context, $requestId, 'rejected', $note);
            if (!empty($result['success'])) {
                $this->addAuditLog(array(
                    'brand_id' => $brandId,
                    'user_id' => $actorId ?: null,
                    'action_key' => 'attendance.workbench.leave.reject',
                    'module_key' => 'attendance',
                    'record_table' => 'hrms_requests',
                    'record_id' => $requestId,
                    'new_data' => array('decision' => 'rejected', 'note' => $note),
                ));
            }
            return $result;
        }

        $leaveFromDate = (string) ($row['from_date'] ?? $row['attendance_date'] ?? '');
        $leaveToDate = (string) ($row['to_date'] ?? $leaveFromDate);
        if ($leaveFromDate !== '') {
            $probeMonth = date('Y-m-01', strtotime($leaveFromDate));
            $endMonth = date('Y-m-01', strtotime($leaveToDate !== '' ? $leaveToDate : $leaveFromDate));
            while ($probeMonth <= $endMonth) {
                if ($this->attendanceModel->isMonthlyAttendanceLocked($brandId, (int) ($row['user_id'] ?? 0), $probeMonth)) {
                    return $this->fail('Part of this leave period is finalized for payroll. Reopen the affected attendance month before approving leave changes.');
                }
                $probeMonth = date('Y-m-01', strtotime($probeMonth . ' +1 month'));
            }
        }

        if (!$this->isSchemaReady()) {
            return $this->fail('Attendance Workbench database patch is required before leave can be applied.');
        }

        $impact = $this->leaveImpact($row, true);
        if (empty($impact['success'])) {
            return $impact;
        }

        $this->beginTransaction();
        try {
            // Serialize decisions for this request. A double click or concurrent
            // reviewer must never debit leave or write attendance twice.
            $lockedRequest = $this->fetchOne(
                'SELECT id, status FROM hrms_requests WHERE brand_id = ? AND id = ? FOR UPDATE',
                array($brandId, $requestId)
            );
            if (empty($lockedRequest) || !in_array((string) ($lockedRequest['status'] ?? ''), array('pending', 'under_intake_review'), true)) {
                throw new RuntimeException('This leave request has already been processed or is no longer pending.');
            }
            $paidDays = (float) ($impact['paid_days'] ?? 0);
            $balance = is_array($impact['balance'] ?? null) ? $impact['balance'] : array();
            $balanceBefore = (float) ($balance['available_days'] ?? 0);
            $balanceAfter = $balanceBefore;

            if ($paidDays > 0 && !empty($impact['policy']['balance_required'])) {
                $ensured = $this->ensureLeaveBalance(
                    $brandId,
                    (int) $row['user_id'],
                    (string) $impact['leave_type'],
                    (int) substr((string) ($row['from_date'] ?? date('Y-m-d')), 0, 4),
                    (string) ($row['from_date'] ?? date('Y-m-d')),
                    $impact['policy'],
                    $actorId
                );
                if (empty($ensured)) {
                    throw new RuntimeException('Unable to initialize the employee leave balance from Attendance Settings.');
                }
                $balance = $ensured;
                $balanceBefore = (float) ($balance['available_days'] ?? 0);
                $balanceId = (int) ($balance['id'] ?? 0);
                $balanceAfter = max(0.0, $balanceBefore - $paidDays);
                $usedBefore = (float) ($balance['used_days'] ?? 0);
                $ok = $this->updateRows('hrms_leave_balances', array(
                    'available_days' => $balanceAfter,
                    'used_days' => $usedBefore + $paidDays,
                    'updated_at' => $this->now(),
                ), array('id' => $balanceId, 'brand_id' => $brandId));
                if (!$ok) {
                    throw new RuntimeException('Unable to update the employee leave balance.');
                }
                $this->insertLeaveTransaction(
                    $brandId,
                    (int) $row['user_id'],
                    (string) $impact['leave_type'],
                    $paidDays,
                    (string) ($row['from_date'] ?? date('Y-m-d')),
                    $balanceBefore,
                    $balanceAfter,
                    $requestId,
                    $actorId,
                    $note
                );
            }

            foreach ($impact['days'] as $day) {
                $result = $this->attendanceModel->applyWorkbenchLeaveDay(
                    $brandId,
                    (int) $row['user_id'],
                    (string) $day['date'],
                    (string) $impact['leave_type'],
                    (string) $day['payroll_treatment'],
                    $requestId,
                    $actorId,
                    $note !== '' ? $note : (string) ($row['description'] ?? 'Approved leave'),
                    (string) ($day['leave_session'] ?? 'full_day'),
                    (float) ($day['leave_day_units'] ?? 1.0)
                );
                if (empty($result['success'])) {
                    throw new RuntimeException((string) ($result['message'] ?? 'Unable to apply approved leave to attendance.'));
                }
            }

            $statusResult = $this->requestModel->reviewAttendanceWorkbenchRequest($context, $requestId, 'approved', $note);
            if (empty($statusResult['success'])) {
                throw new RuntimeException((string) ($statusResult['message'] ?? 'Unable to finalize the leave request.'));
            }

            $this->addAuditLog(array(
                'brand_id' => $brandId,
                'user_id' => $actorId ?: null,
                'action_key' => 'attendance.workbench.leave.approve',
                'module_key' => 'attendance',
                'record_table' => 'hrms_requests',
                'record_id' => $requestId,
                'old_data' => array('balance' => $balanceBefore),
                'new_data' => array(
                    'leave_type' => $impact['leave_type'],
                    'working_days' => $impact['working_days'],
                    'paid_days' => $impact['paid_days'],
                    'lop_days' => $impact['lop_days'],
                    'balance_after' => $balanceAfter,
                ),
            ));

            $this->commitTransaction();
            return array(
                'success' => true,
                'message' => 'Leave approved and applied to attendance.',
                'data' => array(
                    'request_id' => $requestId,
                    'paid_days' => $impact['paid_days'],
                    'lop_days' => $impact['lop_days'],
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                ),
            );
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            return $this->fail($e->getMessage());
        }
    }

    public function decideOvertime(array $context, int $requestId, string $decision, string $note = ''): array
    {
        $decision = strtolower(trim($decision));
        if (!in_array($decision, array('approve', 'reject'), true)) {
            return $this->fail('Invalid overtime decision.');
        }

        $row = $this->findVisibleRequest($context, $requestId, 'overtime');
        if (empty($row)) {
            return $this->fail('Overtime request was not found in your Attendance Workbench queue.');
        }
        if (!$this->canActOnRow($context, $row)) {
            return $this->fail('This overtime request is not assigned to you.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review'), true)) {
            return $this->fail('Only open overtime requests can be decided.');
        }

        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($decision === 'approve') {
            $overtimeDate = (string) ($row['overtime_date'] ?? $row['from_date'] ?? '');
            if ($overtimeDate !== '' && $this->attendanceModel->isMonthlyAttendanceLocked($brandId, (int) ($row['user_id'] ?? 0), $overtimeDate)) {
                return $this->fail('This attendance month is finalized for payroll. Reopen the month before authorizing overtime changes.');
            }
        }

        $targetStatus = $decision === 'approve' ? 'approved' : 'rejected';
        $this->beginTransaction();
        try {
            $lockedRequest = $this->fetchOne(
                'SELECT id, status FROM hrms_requests WHERE brand_id = ? AND id = ? FOR UPDATE',
                array($brandId, $requestId)
            );
            if (empty($lockedRequest) || !in_array((string) ($lockedRequest['status'] ?? ''), array('pending', 'under_intake_review'), true)) {
                throw new RuntimeException('This overtime request has already been processed or is no longer awaiting review.');
            }
            $statusResult = $this->requestModel->reviewAttendanceWorkbenchRequest($context, $requestId, $targetStatus, trim($note));
            if (empty($statusResult['success'])) {
                throw new RuntimeException((string) ($statusResult['message'] ?? 'Unable to update the overtime request.'));
            }
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            return $this->fail($e->getMessage());
        }

        $actorId = $this->contextUserId($context);
        $this->addAuditLog(array(
            'brand_id' => $brandId,
            'user_id' => $actorId ?: null,
            'action_key' => 'attendance.workbench.overtime.' . ($decision === 'approve' ? 'authorize' : 'reject'),
            'module_key' => 'attendance',
            'record_table' => 'hrms_requests',
            'record_id' => $requestId,
            'new_data' => array('decision' => $targetStatus, 'note' => trim($note)),
        ));

        if ($decision === 'reject') {
            return array('success' => true, 'message' => 'Overtime request rejected.', 'data' => array('request_id' => $requestId, 'status' => 'rejected'));
        }

        // If attendance already exists (retroactive/emergency OT), finalize in the
        // same action when the policy result is payable. Future/pre-approved OT
        // remains authorized until attendance evidence exists.
        $fresh = $this->findVisibleRequest($context, $requestId, 'overtime', true);
        $impact = !empty($fresh) ? $this->overtimeImpact($fresh) : array();
        if (!empty($impact['can_finalize'])) {
            $final = $this->finalizeOvertime($context, $requestId, $note);
            if (!empty($final['success'])) {
                $final['message'] = 'Overtime authorized and payable overtime applied.';
                return $final;
            }
        }

        return array(
            'success' => true,
            'message' => 'Overtime authorized. Attendance evidence will be reconciled before it becomes payable.',
            'data' => array('request_id' => $requestId, 'status' => 'approved', 'stage' => 'authorized_awaiting_attendance'),
        );
    }

    public function finalizeOvertime(array $context, int $requestId, string $note = ''): array
    {
        if (!$this->isSchemaReady()) {
            return $this->fail('Attendance Workbench database patch is required before payable overtime can be applied.');
        }

        $row = $this->findVisibleRequest($context, $requestId, 'overtime', true);
        if (empty($row)) {
            return $this->fail('Overtime request was not found.');
        }
        if (!$this->canActOnRow($context, $row)) {
            return $this->fail('This overtime request is not assigned to you.');
        }
        if ((string) ($row['status'] ?? '') !== 'approved') {
            return $this->fail('Overtime must be authorized before payable overtime is finalized.');
        }

        $impact = $this->overtimeImpact($row);
        if (empty($impact['can_finalize'])) {
            return $this->fail((string) ($impact['finalize_message'] ?? 'Attendance evidence is not ready for overtime finalization.'));
        }
        if (!empty($impact['finalized'])) {
            return array('success' => true, 'message' => 'Payable overtime is already finalized.', 'data' => $impact);
        }

        $brandId = (int) ($context['brand_id'] ?? 0);
        $actorId = $this->contextUserId($context);
        $result = $this->attendanceModel->applyWorkbenchOvertime(
            $brandId,
            (int) $row['user_id'],
            (string) $impact['date'],
            (int) $impact['payable_minutes'],
            (float) $impact['payable_full_day'],
            $requestId,
            $actorId,
            trim($note),
            (float) ($impact['policy']['hourly_multiplier'] ?? 1.5),
            (float) ($impact['policy']['full_day_multiplier'] ?? 1.5)
        );
        if (empty($result['success'])) {
            return $result;
        }

        $this->addAuditLog(array(
            'brand_id' => $brandId,
            'user_id' => $actorId ?: null,
            'action_key' => 'attendance.workbench.overtime.finalize',
            'module_key' => 'attendance',
            'record_table' => 'hrms_requests',
            'record_id' => $requestId,
            'new_data' => array(
                'overtime_type' => $impact['overtime_type'],
                'raw_overtime_minutes' => $impact['raw_overtime_minutes'],
                'eligible_minutes' => $impact['eligible_minutes'],
                'payable_minutes' => $impact['payable_minutes'],
                'payable_full_day' => $impact['payable_full_day'],
            ),
        ));

        return array('success' => true, 'message' => 'Payable overtime finalized.', 'data' => $impact);
    }

    /**
     * Close authorized OT as non-payable when attendance evidence never qualifies.
     * Uses request status=cancelled (terminal) so month readiness no longer blocks.
     */
    public function closeOvertimeNoPayable(array $context, int $requestId, string $note = ''): array
    {
        $row = $this->findVisibleRequest($context, $requestId, 'overtime', true);
        if (empty($row)) {
            return $this->fail('Overtime request was not found.');
        }
        if (!$this->canActOnRow($context, $row)) {
            return $this->fail('This overtime request is not assigned to you.');
        }
        if ((string) ($row['status'] ?? '') !== 'approved') {
            return $this->fail('Only an authorized overtime request can be closed as No Payable OT.');
        }

        $note = trim($note);
        if ($note === '') {
            return $this->fail('A reason is required to close overtime as No Payable OT.');
        }

        $impact = $this->overtimeImpact($row);
        if (!empty($impact['finalized'])) {
            return $this->fail('Payable overtime is already finalized. Reopen/clear approved OT before closing.');
        }
        if (!empty($impact['can_finalize'])) {
            return $this->fail('Attendance evidence currently qualifies for payable OT. Finalize payable OT instead of closing.');
        }

        $otDate = (string) ($impact['date'] ?? ($row['from_date'] ?? ''));
        if ($otDate === '' || $otDate >= date('Y-m-d')) {
            return $this->fail('Close as No Payable OT is allowed only after the overtime date has passed.');
        }

        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($otDate !== '' && $this->attendanceModel->isMonthlyAttendanceLocked($brandId, (int) ($row['user_id'] ?? 0), $otDate)) {
            return $this->fail('This attendance month is finalized for payroll. Reopen the month before closing overtime.');
        }

        $actorId = $this->contextUserId($context);
        $this->beginTransaction();
        try {
            $lockedRequest = $this->fetchOne(
                'SELECT id, status FROM hrms_requests WHERE brand_id = ? AND id = ? FOR UPDATE',
                array($brandId, $requestId)
            );
            if (empty($lockedRequest) || (string) ($lockedRequest['status'] ?? '') !== 'approved') {
                throw new RuntimeException('Overtime request changed while closing. Reload and try again.');
            }

            // Persist close metadata on payload without inventing a new request status enum value.
            $payload = is_array($row['payload'] ?? null) ? $row['payload'] : array();
            if (!is_array($payload)) {
                $payload = array();
            }
            $payload['ot_close_reason'] = $note;
            $payload['ot_closed_as'] = 'no_payable_ot';
            $payload['ot_closed_at'] = $this->now();
            $payload['ot_closed_by_user_id'] = $actorId > 0 ? $actorId : null;

            $ok = $this->updateRows('hrms_requests', array(
                'status' => 'cancelled',
                'request_payload' => json_encode($payload, JSON_UNESCAPED_SLASHES),
                'updated_at' => $this->now(),
            ), array('id' => $requestId, 'brand_id' => $brandId));
            if (!$ok) {
                throw new RuntimeException('Unable to close the overtime request.');
            }

            // Prefer Workbench review helper when available for notes/audit consistency.
            if (method_exists($this->requestModel, 'reviewAttendanceWorkbenchRequest')) {
                // Already cancelled above; append a review note if supported via a soft update.
            }

            $this->addAuditLog(array(
                'brand_id' => $brandId,
                'user_id' => $actorId ?: null,
                'action_key' => 'attendance.workbench.overtime.close_no_payable',
                'module_key' => 'attendance',
                'record_table' => 'hrms_requests',
                'record_id' => $requestId,
                'new_data' => array(
                    'status' => 'cancelled',
                    'ot_closed_as' => 'no_payable_ot',
                    'reason' => $note,
                    'finalize_message' => (string) ($impact['finalize_message'] ?? ''),
                ),
            ));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            return $this->fail($e->getMessage());
        }

        return array(
            'success' => true,
            'message' => 'Overtime closed as No Payable OT. Month finalization will no longer treat this request as unresolved.',
            'data' => array('request_id' => $requestId, 'status' => 'cancelled'),
        );
    }

    private function enrichLeaveRow(array $row): array
    {
        $impact = $this->leaveImpact($row, false);
        $row['workbench_type'] = 'leave';
        $row['leave_type'] = (string) ($impact['leave_type'] ?? (($row['payload']['leave_type'] ?? 'casual_leave')));
        $row['leave_type_label'] = $this->labelize((string) $row['leave_type']);
        $row['working_days'] = (float) ($impact['working_days'] ?? 0);
        $row['paid_days_preview'] = (float) ($impact['paid_days'] ?? 0);
        $row['lop_days_preview'] = (float) ($impact['lop_days'] ?? 0);
        $row['balance_before'] = (float) (($impact['balance']['available_days'] ?? 0));
        $row['balance_after_preview'] = (float) ($impact['balance_after'] ?? $row['balance_before']);
        $row['payroll_effect'] = (string) ($impact['payroll_effect'] ?? 'Pending policy evaluation');
        $row['policy'] = $impact['policy'] ?? array();
        $row['leave_session'] = (string) ($impact['leave_session'] ?? 'full_day');
        $row['leave_session_label'] = $this->leaveSessionLabel($row['leave_session']);
        $row['impact_error'] = empty($impact['success']) ? (string) ($impact['message'] ?? '') : '';
        return $row;
    }

    private function leaveSessionLabel(string $session): string
    {
        $session = strtolower(trim($session));
        if ($session === 'first_half') {
            return 'First Half';
        }
        if ($session === 'second_half') {
            return 'Second Half';
        }
        return 'Full Day';
    }

    private function enrichOvertimeRow(array $row): array
    {
        $impact = $this->overtimeImpact($row);
        $row['workbench_type'] = 'overtime';
        foreach ($impact as $key => $value) {
            $row[$key] = $value;
        }
        return $row;
    }

    private function leaveImpact(array $row, bool $strict): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $userId = (int) ($row['user_id'] ?? 0);
        $payload = is_array($row['payload'] ?? null) ? $row['payload'] : array();
        $leaveType = strtolower(trim((string) ($payload['leave_type'] ?? 'casual_leave')));
        $fromDate = $this->safeDate($row['from_date'] ?? null);
        $toDate = $this->safeDate($row['to_date'] ?? ($row['from_date'] ?? null));
        if ($brandId <= 0 || $userId <= 0 || $fromDate === null || $toDate === null) {
            return $this->fail('Leave request dates are incomplete.');
        }
        if (substr($fromDate, 0, 4) !== substr($toDate, 0, 4)) {
            return $this->fail('Cross-year leave requests must be split so the correct annual leave balance can be applied.');
        }

        $employee = $this->getEmployee($brandId, $userId);
        if (empty($employee)) {
            return $this->fail('Employee was not found.');
        }
        $policy = $this->leavePolicy($brandId, $userId, $fromDate, $employee, $leaveType);
        if (empty($policy['enabled'])) {
            return $this->fail(($policy['label'] ?? $this->labelize($leaveType)) . ' is disabled by the effective Attendance Settings policy.');
        }

        $leaveSession = strtolower(trim((string) ($payload['leave_session'] ?? ($payload['leave_duration'] ?? 'full_day'))));
        if (!in_array($leaveSession, array('full_day', 'first_half', 'second_half'), true)) {
            $leaveSession = 'full_day';
        }
        $isHalfDay = in_array($leaveSession, array('first_half', 'second_half'), true);
        if ($isHalfDay) {
            if (empty($policy['allow_half_day'])) {
                return $this->fail(($policy['label'] ?? 'This leave type') . ' does not allow half-day leave.');
            }
            // Half-day leave is a single calendar working day only.
            $toDate = $fromDate;
        }

        $dates = $this->workingDates($brandId, $employee, $fromDate, $toDate);
        if (empty($dates)) {
            return $this->fail('The selected leave range contains no working days.');
        }
        if ($isHalfDay && count($dates) !== 1) {
            return $this->fail('Half-day leave must cover a single working day.');
        }

        $balance = $this->leaveBalancePreview($brandId, $userId, $leaveType, (int) substr($fromDate, 0, 4), $fromDate, $policy);
        $dayUnit = $isHalfDay ? 0.5 : 1.0;
        $requestedDays = (float) count($dates) * $dayUnit;
        $paidDays = 0.0;
        $lopDays = 0.0;

        if (empty($policy['is_paid'])) {
            $lopDays = $requestedDays;
        } elseif (empty($policy['balance_required'])) {
            $paidDays = $requestedDays;
        } else {
            $available = (float) ($balance['available_days'] ?? 0);
            $paidDays = min($requestedDays, max(0.0, $available));
            // Snap half-day remainder: if residual is tiny, treat as exact.
            if ($isHalfDay && $paidDays > 0 && $paidDays < 0.5 && $available >= 0.5) {
                $paidDays = 0.5;
            }
            if ($isHalfDay && $available < 0.5 && $available > 0 && empty($policy['lop_after_exhaustion'])) {
                // Insufficient for half day without LOP conversion.
                if ($strict) {
                    return $this->fail('Insufficient paid leave balance for a half-day request.');
                }
            }
            $shortfall = max(0.0, $requestedDays - $paidDays);
            if ($shortfall > 0) {
                if (!empty($policy['lop_after_exhaustion'])) {
                    $lopDays = $shortfall;
                } elseif ($strict) {
                    return $this->fail('Insufficient paid leave balance and this leave policy does not allow conversion to LOP.');
                }
            }
        }

        $days = array();
        $paidUnitsRemaining = $paidDays;
        foreach ($dates as $date) {
            $units = $dayUnit;
            $treatment = 'lop';
            if ($paidUnitsRemaining + 0.0001 >= $units) {
                $treatment = 'paid';
                $paidUnitsRemaining -= $units;
            } elseif ($paidUnitsRemaining > 0.0001 && !$isHalfDay) {
                // Full-day split already handled day-by-day above; keep whole-day paid/lop.
                $treatment = 'paid';
                $paidUnitsRemaining = 0;
            }
            $conflict = $this->attendanceConflict($brandId, $userId, $date);
            if ($strict && !empty($conflict)) {
                $message = (string) ($conflict['status'] ?? '') === 'on_leave'
                    ? 'Leave is already applied on ' . date('d M Y', strtotime($date)) . '. Resolve the overlapping leave before approval.'
                    : 'Attendance already records worked time on ' . date('d M Y', strtotime($date)) . '. Resolve the attendance conflict before approving leave.';
                return $this->fail($message);
            }
            $days[] = array(
                'date' => $date,
                'payroll_treatment' => $treatment,
                'leave_session' => $leaveSession,
                'leave_day_units' => $units,
                'conflict' => !empty($conflict),
            );
        }

        return array(
            'success' => true,
            'leave_type' => $leaveType,
            'leave_session' => $leaveSession,
            'policy' => $policy,
            'balance' => $balance,
            'working_days' => $requestedDays,
            'paid_days' => $paidDays,
            'lop_days' => $lopDays,
            'balance_after' => max(0.0, (float) ($balance['available_days'] ?? 0) - $paidDays),
            'payroll_effect' => $lopDays > 0
                ? ($paidDays > 0 ? $paidDays . ' paid day(s) + ' . $lopDays . ' LOP day(s)' : $lopDays . ' LOP day(s)')
                : 'Paid leave — no LOP deduction',
            'days' => $days,
        );
    }

    private function overtimeImpact(array $row): array
    {
        $brandId = (int) ($row['brand_id'] ?? 0);
        $userId = (int) ($row['user_id'] ?? 0);
        $payload = is_array($row['payload'] ?? null) ? $row['payload'] : array();
        $date = $this->safeDate($payload['overtime_date'] ?? ($row['from_date'] ?? null));
        $type = strtolower(trim((string) ($payload['overtime_type'] ?? 'hourly')));
        if (!in_array($type, array('hourly', 'full_day'), true)) {
            $type = 'hourly';
        }
        $requestedMinutes = (int) ($payload['requested_overtime_minutes'] ?? 0);
        if ($requestedMinutes <= 0 && isset($payload['requested_overtime_hours'])) {
            $requestedMinutes = (int) round(((float) $payload['requested_overtime_hours']) * 60);
        }
        if ($requestedMinutes <= 0 && isset($payload['overtime_hours'])) {
            $requestedMinutes = (int) round(((float) $payload['overtime_hours']) * 60);
        }

        $daily = ($brandId > 0 && $userId > 0 && $date !== null) ? $this->dailyRow($brandId, $userId, $date) : array();
        $employee = ($brandId > 0 && $userId > 0) ? $this->getEmployee($brandId, $userId) : array();
        $policy = ($brandId > 0 && $userId > 0 && $date !== null)
            ? $this->overtimePolicy($brandId, $userId, $date, $employee)
            : $this->defaultOvertimePolicy();

        $rawMinutes = (int) ($daily['overtime_minutes'] ?? 0);
        $workMinutes = (int) ($daily['work_minutes'] ?? 0);
        $otherFinalizedRequestId = !empty($daily['overtime_request_id']) && (int) $daily['overtime_request_id'] !== (int) ($row['id'] ?? 0)
            ? (int) $daily['overtime_request_id']
            : 0;
        $eligibleMinutes = 0;
        $payableMinutes = 0;
        $payableFullDay = 0.0;
        $finalizeMessage = '';
        $calendarStatus = 'working_day';

        if (!empty($employee) && $date !== null) {
            $ruleContext = $this->organizationModel->getAttendanceRuleContext($brandId, $userId, $date, $employee);
            $calendarStatus = (string) (($ruleContext['calendar']['status'] ?? 'working_day'));
        }

        if (empty($policy['overtime_enabled'])) {
            $finalizeMessage = 'Overtime is disabled by the active attendance policy.';
        } elseif ($otherFinalizedRequestId > 0) {
            $finalizeMessage = 'Another overtime request is already finalized for this attendance date.';
        } elseif ($type === 'full_day') {
            $isNonWorking = ($calendarStatus === 'holiday' && !empty($policy['full_day_allow_holiday']))
                || ($calendarStatus === 'week_off' && !empty($policy['full_day_allow_week_off']));
            $minimum = max(1, (int) ($policy['full_day_min_minutes'] ?? 420));
            if (!$isNonWorking) {
                $finalizeMessage = 'Full-day overtime is not allowed for this date by the effective Attendance Policy.';
            } elseif (empty($daily)) {
                $finalizeMessage = 'Attendance evidence is not available yet.';
            } elseif ($workMinutes < $minimum) {
                $finalizeMessage = 'Worked time has not reached the full-day overtime minimum of ' . $minimum . ' minutes.';
            } else {
                $payableFullDay = 1.0;
            }
        } else {
            $eligibleMinutes = $this->eligibleHourlyOvertime($rawMinutes, $policy);
            if ($requestedMinutes > 0) {
                $payableMinutes = min($requestedMinutes, $eligibleMinutes);
            } else {
                $payableMinutes = $eligibleMinutes;
            }
            if (empty($daily)) {
                $finalizeMessage = 'Attendance evidence is not available yet.';
            } elseif ($eligibleMinutes <= 0) {
                $finalizeMessage = 'Actual extra time does not meet the overtime minimum/rounding policy.';
            } elseif ($payableMinutes <= 0) {
                $finalizeMessage = 'No payable overtime remains after request and policy limits.';
            }
        }

        $finalized = false;
        if (!empty($daily)) {
            $finalized = (int) ($daily['overtime_request_id'] ?? 0) === (int) ($row['id'] ?? 0)
                && ((int) ($daily['approved_overtime_minutes'] ?? 0) > 0 || (float) ($daily['approved_full_day_overtime'] ?? 0) > 0);
        }

        $status = (string) ($row['status'] ?? 'pending');
        if ($finalized) {
            $stage = 'finalized';
        } elseif ($status === 'approved') {
            $stage = (!empty($daily) && (($type === 'full_day' && $payableFullDay > 0) || ($type === 'hourly' && $payableMinutes > 0)))
                ? 'ready_to_finalize'
                : 'authorized_awaiting_attendance';
        } elseif ($status === 'rejected' || $status === 'cancelled') {
            $stage = 'closed';
        } else {
            $stage = 'pending_authorization';
        }

        return array(
            'overtime_type' => $type,
            'overtime_type_label' => $type === 'full_day' ? 'Full-Day OT' : 'Hourly OT',
            'date' => $date ?: '',
            'requested_minutes' => $requestedMinutes,
            'raw_overtime_minutes' => $rawMinutes,
            'work_minutes' => $workMinutes,
            'eligible_minutes' => $eligibleMinutes,
            'payable_minutes' => $payableMinutes,
            'payable_full_day' => $payableFullDay,
            'calendar_status' => $calendarStatus,
            'policy' => $policy,
            'daily_attendance' => $daily,
            'can_finalize' => $status === 'approved' && !$finalized && empty($otherFinalizedRequestId) && !empty($policy['overtime_enabled']) && (($type === 'full_day' && $payableFullDay > 0) || ($type === 'hourly' && $payableMinutes > 0)),
            'finalized' => $finalized,
            'finalize_message' => $finalizeMessage,
            'other_finalized_request_id' => $otherFinalizedRequestId,
            'stage' => $stage,
        );
    }

    private function eligibleHourlyOvertime(int $rawMinutes, array $policy): int
    {
        $minimum = max(0, (int) ($policy['minimum_overtime_minutes'] ?? 60));
        if ($rawMinutes < $minimum) {
            return 0;
        }
        $max = max(0, (int) ($policy['max_overtime_minutes_per_day'] ?? 240));
        $minutes = $max > 0 ? min($rawMinutes, $max) : $rawMinutes;
        $interval = max(1, (int) ($policy['rounding_interval_minutes'] ?? 30));
        $method = strtolower((string) ($policy['rounding_method'] ?? 'down'));
        $units = $minutes / $interval;
        if ($method === 'up') {
            $units = ceil($units);
        } elseif ($method === 'nearest') {
            $units = round($units);
        } else {
            $units = floor($units);
        }
        return max(0, (int) $units * $interval);
    }

    private function overtimePolicy(int $brandId, int $userId, string $date, array $employee): array
    {
        try {
            return $this->organizationModel->getOvertimePolicyForEmployeeDate($brandId, $userId, $date, $employee);
        } catch (\Throwable $e) {
            return $this->defaultOvertimePolicy();
        }
    }

    private function defaultOvertimePolicy(): array
    {
        return array(
            'overtime_enabled' => 1,
            'minimum_overtime_minutes' => 60,
            'rounding_interval_minutes' => 30,
            'rounding_method' => 'down',
            'max_overtime_minutes_per_day' => 240,
            'hourly_multiplier' => 1.5,
            'full_day_min_minutes' => 420,
            'full_day_multiplier' => 1.5,
            'full_day_allow_week_off' => 1,
            'full_day_allow_holiday' => 1,
            'retroactive_requests_allowed' => 1,
            'requires_approval' => 1,
        );
    }

    private function leavePolicy(int $brandId, int $userId, string $date, array $employee, string $leaveType): array
    {
        try {
            // Attendance Settings / Organization Rules is the only policy authority.
            // When HR has not saved a scoped rule yet, OrganizationModel supplies the
            // documented Attendance defaults; the legacy hidden leave-policy table is
            // intentionally not consulted.
            return $this->organizationModel->getLeavePolicyForEmployeeDate($brandId, $userId, $date, $leaveType, $employee);
        } catch (\Throwable $e) {
            return array(
                'leave_type' => $leaveType,
                'label' => $this->labelize($leaveType),
                'enabled' => 0,
                'is_paid' => 0,
                'balance_required' => 0,
                'lop_after_exhaustion' => 1,
                'allow_half_day' => 0,
                'requires_approval' => 1,
                'annual_entitlement' => 0.0,
                'monthly_accrual' => 0.0,
                'carry_forward' => 0,
                'max_carry_forward' => 0.0,
                'source' => 'policy_error',
            );
        }
    }

    private function leaveBalancePreview(int $brandId, int $userId, string $leaveType, int $year, string $asOfDate, array $policy): array
    {
        $existing = $this->leaveBalance($brandId, $userId, $leaveType, $year);
        if (empty($policy['balance_required']) || empty($policy['is_paid'])) {
            return $existing;
        }
        $target = $this->leaveAllocationTarget($brandId, $userId, $leaveType, $year, $asOfDate, $policy);
        if (empty($existing)) {
            return array(
                'id' => 0,
                'leave_type' => $leaveType,
                'available_days' => $target,
                'used_days' => 0.0,
                'balance_year' => $year,
                'status' => 'active',
                'pending_allocation_days' => $target,
            );
        }
        $available = (float) ($existing['available_days'] ?? 0);
        $used = (float) ($existing['used_days'] ?? 0);
        $currentAllocated = $available + $used;
        $credit = max(0.0, $target - $currentAllocated);
        $existing['available_days'] = $available + $credit;
        $existing['pending_allocation_days'] = $credit;
        return $existing;
    }

    private function ensureLeaveBalance(int $brandId, int $userId, string $leaveType, int $year, string $asOfDate, array $policy, int $actorId): array
    {
        $preview = $this->leaveBalancePreview($brandId, $userId, $leaveType, $year, $asOfDate, $policy);
        if (empty($policy['balance_required']) || empty($policy['is_paid'])) {
            return $preview;
        }
        $credit = (float) ($preview['pending_allocation_days'] ?? 0);
        if ((int) ($preview['id'] ?? 0) <= 0) {
            $id = $this->insertRow('hrms_leave_balances', array(
                'brand_id' => $brandId,
                'user_id' => $userId,
                'leave_type' => $leaveType,
                'available_days' => (float) ($preview['available_days'] ?? 0),
                'used_days' => 0,
                'balance_year' => $year,
                'status' => 'active',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if ($id <= 0) {
                return array();
            }
            $preview['id'] = $id;
            if ($credit > 0) {
                $this->insertLeaveCreditTransaction($brandId, $userId, $leaveType, $credit, $asOfDate, 0.0, $credit, $actorId, 'Leave balance initialized from Attendance Settings policy.');
            }
        } elseif ($credit > 0) {
            $before = (float) ($preview['available_days'] ?? 0) - $credit;
            $after = (float) ($preview['available_days'] ?? 0);
            $this->updateRows('hrms_leave_balances', array('available_days' => $after, 'updated_at' => $this->now()), array('id' => (int) $preview['id'], 'brand_id' => $brandId));
            $this->insertLeaveCreditTransaction($brandId, $userId, $leaveType, $credit, $asOfDate, $before, $after, $actorId, 'Leave accrual synchronized from Attendance Settings policy.');
        }
        unset($preview['pending_allocation_days']);
        return $preview;
    }

    private function leaveAllocationTarget(int $brandId, int $userId, string $leaveType, int $year, string $asOfDate, array $policy): float
    {
        $annual = max(0.0, (float) ($policy['annual_entitlement'] ?? 0));
        $monthly = max(0.0, (float) ($policy['monthly_accrual'] ?? 0));
        if ($monthly > 0) {
            $monthNumber = max(1, min(12, (int) date('n', strtotime($asOfDate))));
            $current = $monthly * $monthNumber;
            if ($annual > 0) {
                $current = min($annual, $current);
            }
        } else {
            $current = $annual;
        }

        $carry = 0.0;
        if (!empty($policy['carry_forward']) && $year > 1970) {
            $previous = $this->leaveBalance($brandId, $userId, $leaveType, $year - 1);
            $carry = max(0.0, (float) ($previous['available_days'] ?? 0));
            $cap = max(0.0, (float) ($policy['max_carry_forward'] ?? 0));
            if ($cap > 0) {
                $carry = min($carry, $cap);
            }
        }
        return round($current + $carry, 2);
    }

    private function insertLeaveCreditTransaction(int $brandId, int $userId, string $leaveType, float $days, string $transactionDate, float $before, float $after, int $actorId, string $note): void
    {
        if (!$this->tableExists('hrms_leave_transactions') || $days <= 0) {
            return;
        }
        $id = $this->insertRow('hrms_leave_transactions', array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'leave_type' => $leaveType,
            'transaction_date' => $this->safeDate($transactionDate) ?? date('Y-m-d'),
            'transaction_type' => 'earned',
            'days' => $days,
            'balance_before' => $before,
            'balance_after' => $after,
            'source_module' => 'attendance_policy',
            'source_record_id' => null,
            'notes' => $note,
            'reference_type' => 'attendance_policy_accrual',
            'reference_id' => null,
            'note' => $note,
            'created_by_user_id' => $actorId > 0 ? $actorId : null,
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new RuntimeException('Unable to record the leave allocation transaction.');
        }
    }

    private function leaveBalance(int $brandId, int $userId, string $leaveType, int $year): array
    {
        if (!$this->tableExists('hrms_leave_balances')) {
            return array();
        }
        return $this->fetchOne(
            "SELECT id, leave_type, available_days, used_days, balance_year, status
             FROM hrms_leave_balances
             WHERE brand_id = ? AND user_id = ? AND leave_type = ? AND balance_year = ? AND status = 'active'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $userId, $leaveType, $year)
        );
    }

    private function workingDates(int $brandId, array $employee, string $fromDate, string $toDate): array
    {
        $dates = array();
        $cursor = strtotime($fromDate);
        $end = strtotime($toDate);
        $guard = 0;
        while ($cursor !== false && $cursor <= $end && $guard < 370) {
            $date = date('Y-m-d', $cursor);
            $ctx = $this->organizationModel->getAttendanceRuleContext($brandId, (int) $employee['id'], $date, $employee);
            $calendarStatus = (string) ($ctx['calendar']['status'] ?? 'working_day');
            if (!in_array($calendarStatus, array('holiday', 'week_off'), true)) {
                $dates[] = $date;
            }
            $cursor = strtotime('+1 day', $cursor);
            $guard++;
        }
        return $dates;
    }

    private function attendanceConflict(int $brandId, int $userId, string $date): array
    {
        $fields = array('id', 'status', 'check_in_at', 'check_out_at', 'work_minutes');
        if ($this->columnExists('hrms_daily_attendance', 'leave_request_id')) {
            $fields[] = 'leave_request_id';
        }
        $row = $this->fetchOne(
            'SELECT ' . implode(', ', $fields) . "
             FROM hrms_daily_attendance
             WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1",
            array($brandId, $userId, $date)
        );
        if (empty($row)) {
            return array();
        }
        $worked = (int) ($row['work_minutes'] ?? 0) > 0 || !empty($row['check_in_at']) || !empty($row['check_out_at']);
        $workingStatus = in_array((string) ($row['status'] ?? ''), array('present', 'late', 'work_from_home'), true);
        $existingLeave = (string) ($row['status'] ?? '') === 'on_leave';
        return (($worked && $workingStatus) || $existingLeave) ? $row : array();
    }

    private function dailyRow(int $brandId, int $userId, string $date): array
    {
        $fields = array('id', 'attendance_date', 'status', 'check_in_at', 'check_out_at', 'work_minutes', 'overtime_minutes');
        foreach (array('approved_overtime_minutes', 'approved_full_day_overtime', 'overtime_request_id') as $field) {
            if ($this->columnExists('hrms_daily_attendance', $field)) {
                $fields[] = $field;
            }
        }
        return $this->fetchOne(
            'SELECT ' . implode(', ', $fields) . ' FROM hrms_daily_attendance WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1',
            array($brandId, $userId, $date)
        );
    }

    private function getEmployee(int $brandId, int $userId): array
    {
        return $this->fetchOne(
            "SELECT id, brand_id, branch_id, department_id, designation_id, display_name, employee_code
             FROM hrms_users WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $userId)
        );
    }

    private function insertLeaveTransaction(int $brandId, int $userId, string $leaveType, float $days, string $transactionDate, float $before, float $after, int $requestId, int $actorId, string $note): void
    {
        if (!$this->tableExists('hrms_leave_transactions') || $days <= 0) {
            return;
        }
        $existing = $this->fetchOne(
            "SELECT id FROM hrms_leave_transactions WHERE brand_id = ? AND reference_type = 'attendance_workbench_leave' AND reference_id = ? LIMIT 1",
            array($brandId, $requestId)
        );
        if (!empty($existing)) {
            throw new RuntimeException('This leave request already has a balance transaction.');
        }
        $ledgerNote = $note !== '' ? $note : 'Approved leave applied from Attendance Workbench.';
        $id = $this->insertRow('hrms_leave_transactions', array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'leave_type' => $leaveType,
            'transaction_date' => $this->safeDate($transactionDate) ?? date('Y-m-d'),
            'transaction_type' => 'used',
            'days' => $days,
            'balance_before' => $before,
            'balance_after' => $after,
            'source_module' => 'attendance_workbench',
            'source_record_id' => $requestId,
            'notes' => $ledgerNote,
            'reference_type' => 'attendance_workbench_leave',
            'reference_id' => $requestId,
            'note' => $ledgerNote,
            'created_by_user_id' => $actorId > 0 ? $actorId : null,
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new RuntimeException('Unable to record the approved leave balance transaction.');
        }
    }

    private function findVisibleRequest(array $context, int $requestId, string $type, bool $allowClosed = false): array
    {
        $rows = $this->requestModel->getRequests($context, array('request_type' => $type), 300);
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) !== $requestId) {
                continue;
            }
            if (!$allowClosed && !in_array((string) ($row['status'] ?? ''), array('pending', 'under_intake_review', 'returned_for_information'), true)) {
                return $row;
            }
            return $row;
        }
        return array();
    }

    private function canActOnRow(array $context, array $row): bool
    {
        $userId = $this->contextUserId($context);
        if ($userId <= 0 || (int) ($row['user_id'] ?? 0) === $userId) {
            return false;
        }
        $permissions = array_values(array_unique(array_map('strval', is_array($context['permissions'] ?? null) ? $context['permissions'] : array())));
        $roleKeys = array_map('strtolower', array_map('strval', is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()));
        $userType = strtolower((string) ($context['user_type'] ?? ''));
        $isAdmin = in_array('*', $permissions, true)
            || in_array('admin', $roleKeys, true)
            || in_array('brand_admin', $roleKeys, true)
            || in_array($userType, array('admin', 'brand_admin'), true);
        if ($isAdmin) {
            return true;
        }
        if (!empty($row['is_inbox'])) {
            return true;
        }
        return in_array('attendance.corrections.manage', $permissions, true)
            || in_array('attendance.workbench.manage', $permissions, true)
            || in_array('requests.manage', $permissions, true);
    }

    private function filterRows(array $rows, array $filters): array
    {
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        if ($status === '' && $search === '') {
            return $rows;
        }
        return array_values(array_filter($rows, function ($row) use ($status, $search) {
            if ($status !== '' && strtolower((string) ($row['status'] ?? '')) !== $status) {
                return false;
            }
            if ($search !== '') {
                $hay = strtolower(implode(' ', array(
                    $row['display_name'] ?? '',
                    $row['employee_code'] ?? '',
                    $row['request_code'] ?? '',
                    $row['title'] ?? '',
                    $row['description'] ?? '',
                )));
                if (strpos($hay, $search) === false) {
                    return false;
                }
            }
            return true;
        }));
    }

    private function toUnifiedCorrectionItem(array $row): array
    {
        $changed = $this->labelize((string) ($row['correction_type'] ?? 'attendance_correction'));
        return array(
            'type' => 'attendance',
            'id' => (int) ($row['id'] ?? 0),
            'request_id' => (int) ($row['source_request_id'] ?? 0),
            'request_code' => (string) ($row['request_code'] ?? ('COR-' . (int) ($row['id'] ?? 0))),
            'display_name' => (string) ($row['display_name'] ?? 'Employee'),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'date_label' => (string) ($row['attendance_date'] ?? ''),
            'subtype' => $changed,
            'status' => (string) ($row['status'] ?? ''),
            'stage' => (string) ($row['status'] ?? ''),
            'impact' => 'Requested ' . $changed . ' change',
            'sort_at' => (string) ($row['updated_at'] ?? ($row['created_at'] ?? '')),
        );
    }

    private function toUnifiedItem(string $type, array $row): array
    {
        $impact = '';
        $subtype = '';
        if ($type === 'leave') {
            $subtype = (string) ($row['leave_type_label'] ?? 'Leave');
            $impact = (string) ($row['payroll_effect'] ?? '');
        } else {
            $subtype = (string) ($row['overtime_type_label'] ?? 'Overtime');
            if ((string) ($row['overtime_type'] ?? '') === 'full_day') {
                $impact = ((float) ($row['payable_full_day'] ?? 0) > 0 ? '1 full OT day eligible' : (string) ($row['finalize_message'] ?? 'Awaiting attendance'));
            } else {
                $impact = (int) ($row['payable_minutes'] ?? 0) > 0
                    ? $this->minutesLabel((int) $row['payable_minutes']) . ' payable OT'
                    : (string) ($row['finalize_message'] ?? 'Awaiting attendance');
            }
        }
        return array(
            'type' => $type,
            'id' => (int) ($row['id'] ?? 0),
            'request_code' => (string) ($row['request_code'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? 'Employee'),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'date_label' => (string) ($row['date_range'] ?? ($row['date'] ?? '')),
            'subtype' => $subtype,
            'status' => (string) ($row['status'] ?? ''),
            'stage' => (string) ($row['stage'] ?? ''),
            'impact' => $impact,
            'sort_at' => (string) ($row['updated_at'] ?? ($row['created_at'] ?? '')),
        );
    }

    private function countStatuses(array $rows, array $statuses): int
    {
        $count = 0;
        foreach ($rows as $row) {
            if (in_array((string) ($row['status'] ?? ''), $statuses, true)) {
                $count++;
            }
        }
        return $count;
    }

    private function contextUserId(array $context): int
    {
        return (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
    }

    private function safeDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function labelize(string $value): string
    {
        return ucwords(str_replace('_', ' ', trim($value)));
    }

    private function minutesLabel(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        return $hours > 0 ? $hours . 'h ' . ($mins > 0 ? $mins . 'm' : '') : $mins . 'm';
    }

    private function isSchemaReady(): bool
    {
        return $this->tableExists('hrms_leave_balances')
            && $this->tableExists('hrms_leave_transactions')
            && $this->columnExists('hrms_daily_attendance', 'leave_type')
            && $this->columnExists('hrms_daily_attendance', 'payroll_treatment')
            && $this->columnExists('hrms_daily_attendance', 'leave_request_id')
            && $this->columnExists('hrms_daily_attendance', 'leave_session')
            && $this->columnExists('hrms_daily_attendance', 'leave_day_units')
            && $this->columnExists('hrms_daily_attendance', 'approved_overtime_minutes')
            && $this->columnExists('hrms_daily_attendance', 'approved_full_day_overtime')
            && $this->columnExists('hrms_daily_attendance', 'overtime_request_id')
            && $this->columnExists('hrms_daily_attendance', 'approved_overtime_multiplier')
            && $this->columnExists('hrms_daily_attendance', 'approved_full_day_overtime_multiplier')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'paid_leave_days')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'unpaid_leave_days')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'lop_days')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'approved_overtime_minutes')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'full_day_overtime_days')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'weighted_overtime_minutes')
            && $this->columnExists('hrms_monthly_attendance_summaries', 'weighted_full_day_overtime_days');
    }

    private function emptyStats(): array
    {
        return array('needs_review' => 0, 'attendance_pending' => 0, 'leave_pending' => 0, 'overtime_pending' => 0, 'leave_approved' => 0, 'overtime_finalized' => 0);
    }

    private function fail(string $message): array
    {
        return array('success' => false, 'message' => $message, 'data' => array());
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            array($table, $column)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }
}

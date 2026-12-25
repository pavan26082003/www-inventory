<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSAttendanceWorkbenchModel;

class HRMSAttendanceApiController extends HRMSBaseController
{
    private const ATTENDANCE_TIMEZONE = 'Asia/Kolkata';

    protected HRMSAttendanceModel $attendanceModel;
    protected HRMSAttendanceWorkbenchModel $attendanceWorkbenchModel;

    protected array $attendanceStatuses = [
        'present',
        'late',
        'absent',
        'half_day',
        'on_leave',
        'week_off',
        'holiday',
        'work_from_home',
        'missed_punch',
    ];

    protected array $correctionStatuses = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
    ];

    protected array $correctionTypes = [
        'check_in',
        'check_out',
        'both',
        'status',
        'shift',
        'full_day',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->attendanceModel = new HRMSAttendanceModel();
        $this->attendanceWorkbenchModel = new HRMSAttendanceWorkbenchModel();
    }

    /* -------------------------------------------------------------------------
     * Partial pages loaded by hrms.js hash routing.
     * Routes:
     * - hrms/admin/page/daily-attendance
     * - hrms/admin/page/monthly-attendance
     * - hrms/admin/page/manual-attendance
     * - hrms/admin/page/attendance-corrections
     * ---------------------------------------------------------------------- */

    public function daily_attendance()
    {
        return $this->renderAttendancePage('daily-attendance');
    }

    public function monthly_attendance()
    {
        return $this->renderAttendancePage('monthly-attendance');
    }

    public function manual_attendance()
    {
        return $this->renderAttendancePage('manual-attendance');
    }

    public function attendance_workbench()
    {
        return $this->renderAttendancePage('attendance-workbench');
    }

    /**
     * Legacy route kept for old bookmarks.
     */
    public function attendance_corrections()
    {
        return $this->renderAttendancePage('attendance-workbench');
    }

    public function workbench_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.view', 'attendance.workbench.view'),
            'You do not have permission to view Attendance Workbench.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $filters = $this->request->getGet();
            $data = $this->attendanceWorkbenchModel->getDashboard(
                $this->getHrmsContext(),
                is_array($filters) ? $filters : array()
            );
            return $this->hrmsJsonSuccess($data, 'Attendance Workbench loaded.');
        } catch (\Throwable $e) {
            log_message(
                'error',
                'HRMS Attendance Workbench data failed: '
                . get_class($e) . ': ' . $e->getMessage()
                . ' @ ' . $e->getFile() . ':' . $e->getLine()
            );

            $schemaStatus = array('ready' => true, 'message' => '');
            try {
                $schemaStatus = $this->attendanceWorkbenchModel->getSchemaStatus();
            } catch (\Throwable $schemaError) {
                log_message('warning', 'HRMS Attendance Workbench schema probe failed: ' . $schemaError->getMessage());
            }

            return $this->hrmsJsonError(
                'Unable to load Attendance Workbench.',
                500,
                array(
                    'schema_ready' => !empty($schemaStatus['ready']),
                    'schema_message' => (string) ($schemaStatus['message'] ?? ''),
                    'load_error' => 'Attendance Workbench data could not be loaded.',
                ),
                array(
                    'exception' => get_class($e),
                    'stage' => 'workbench_data',
                )
            );
        }
    }

    public function workbench_leave_decision()
    {
        return $this->attendanceWorkbenchDecision('leave');
    }

    public function workbench_overtime_decision()
    {
        return $this->attendanceWorkbenchDecision('overtime');
    }

    public function workbench_overtime_finalize()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage', 'attendance.workbench.manage'),
            'You do not have permission to finalize overtime.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $requestId = $this->positiveInt($payload['request_id'] ?? $payload['id'] ?? null);
            if ($requestId <= 0) {
                return $this->hrmsJsonError('Overtime request is required.', 422);
            }

            $result = $this->attendanceWorkbenchModel->finalizeOvertime(
                $this->getHrmsContext(),
                $requestId,
                trim((string) ($payload['note'] ?? ''))
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError(
                    (string) ($result['message'] ?? 'Unable to finalize overtime.'),
                    422,
                    $result['data'] ?? array()
                );
            }

            return $this->hrmsJsonSuccess(
                $result['data'] ?? array(),
                (string) ($result['message'] ?? 'Payable overtime finalized.')
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Workbench overtime finalize failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to finalize overtime.', 500);
        }
    }

    public function workbench_overtime_close_no_payable()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage', 'attendance.workbench.manage'),
            'You do not have permission to close overtime.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $requestId = $this->positiveInt($payload['request_id'] ?? $payload['id'] ?? null);
            if ($requestId <= 0) {
                return $this->hrmsJsonError('Overtime request is required.', 422);
            }

            $result = $this->attendanceWorkbenchModel->closeOvertimeNoPayable(
                $this->getHrmsContext(),
                $requestId,
                trim((string) ($payload['note'] ?? $payload['reason'] ?? ''))
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError(
                    (string) ($result['message'] ?? 'Unable to close overtime.'),
                    422,
                    $result['data'] ?? array()
                );
            }

            return $this->hrmsJsonSuccess(
                $result['data'] ?? array(),
                (string) ($result['message'] ?? 'Overtime closed as No Payable OT.')
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Workbench overtime close failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to close overtime.', 500);
        }
    }

    private function attendanceWorkbenchDecision(string $type)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage', 'attendance.workbench.manage'),
            'You do not have permission to review Attendance Workbench requests.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $requestId = $this->positiveInt($payload['request_id'] ?? $payload['id'] ?? null);
            $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
            $note = trim((string) ($payload['note'] ?? $payload['admin_note'] ?? ''));

            if ($requestId <= 0) {
                return $this->hrmsJsonError('Request is required.', 422);
            }
            if (!in_array($decision, array('approve', 'reject'), true)) {
                return $this->hrmsJsonError('Decision must be approve or reject.', 422);
            }

            $result = $type === 'leave'
                ? $this->attendanceWorkbenchModel->decideLeave($this->getHrmsContext(), $requestId, $decision, $note)
                : $this->attendanceWorkbenchModel->decideOvertime($this->getHrmsContext(), $requestId, $decision, $note);

            if (empty($result['success'])) {
                return $this->hrmsJsonError(
                    (string) ($result['message'] ?? 'Unable to complete Attendance Workbench decision.'),
                    422,
                    $result['data'] ?? array()
                );
            }

            return $this->hrmsJsonSuccess(
                $result['data'] ?? array(),
                (string) ($result['message'] ?? 'Attendance Workbench updated.')
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Workbench ' . $type . ' decision failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete Attendance Workbench decision.', 500);
        }
    }

    /* -------------------------------------------------------------------------
     * JSON read endpoints
     * ---------------------------------------------------------------------- */

    public function filters_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $brandId = $this->getCurrentBrandId();
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($this->request->getGet('branch_id'));

            $data = $this->attendanceModel->getFiltersData(
                $brandId,
                $branchId !== '' ? $branchId : null
            );

            return $this->hrmsJsonSuccess($data, 'Attendance filters loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance filters failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load attendance filters.', 500);
        }
    }

    public function daily_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.daily', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        $stage = 'daily-data:filters';

        try {
            $filters = $this->collectFiltersFromGet([
                'date'  => $this->attendanceToday(),
                'limit' => 100,
            ]);

            $forceSync = in_array(
                strtolower(trim((string) ($this->request->getGet('force_sync') ?? $this->request->getGet('sync') ?? ''))),
                array('1', 'true', 'yes', 'force'),
                true
            );
            $autoSync = in_array(
                strtolower(trim((string) ($this->request->getGet('auto_sync') ?? '1'))),
                array('1', 'true', 'yes'),
                true
            );

            $syncMeta = array(
                'attempted' => false,
                'skipped' => true,
                'success' => true,
                'warning' => null,
                'message' => null,
            );

            // Soft / forced server-side sync before reading HRMS daily rows.
            // Browser never calls the external Attendance API directly.
            if ($forceSync || $autoSync) {
                $stage = 'daily-data:external-sync';
                $syncMeta = $this->attendanceModel->maybeSyncAttendanceApiForDailyPage(
                    $this->getCurrentBrandId(),
                    (string) ($filters['date'] ?? $this->attendanceToday()),
                    $forceSync,
                    $this->attendanceSyncBranch($filters['branch_id'] ?? '')
                );
            }

            $stage = 'daily-data:query';
            $data = $this->attendanceModel->getDailyAttendanceData($this->dailyAttendanceFiltersOnly($filters));

            $stage = 'daily-data:shape';
            $payload = $this->normalizeDailyAttendancePayload($data);
            $payload = $this->attachDailyEligibilityDiagnostics($payload, $this->dailyAttendanceFiltersOnly($filters));
            $payload['sync'] = array(
                'attempted' => !empty($syncMeta['attempted']),
                'skipped' => !empty($syncMeta['skipped']),
                'success' => !empty($syncMeta['success']),
                'warning' => $syncMeta['warning'] ?? null,
                'message' => $syncMeta['message'] ?? null,
                'summary' => is_array($syncMeta['data'] ?? null) ? array(
                    'rows_received' => (int) ($syncMeta['data']['rows_received'] ?? 0),
                    'imported_count' => (int) ($syncMeta['data']['imported_count'] ?? 0),
                    'updated_count' => (int) ($syncMeta['data']['updated_count'] ?? 0),
                    'unmatched_count' => (int) ($syncMeta['data']['unmatched_count'] ?? 0),
                    'failed_count' => (int) ($syncMeta['data']['failed_count'] ?? 0),
                ) : null,
            );

            $message = 'Daily attendance loaded.';
            if (!empty($payload['sync']['warning'])) {
                $message = (string) $payload['sync']['warning'];
            }

            return $this->hrmsJsonSuccess($payload, $message);
        } catch (\Throwable $e) {
            $errorId = $this->attendanceLogFailure('daily-data', $stage, $e);

            $diagnostic = $this->attendancePublicDiagnostic($e);

            return $this->hrmsJsonError(
                'Unable to load daily attendance.',
                500,
                array(
                    'stage' => $stage,
                    'error_id' => $errorId,
                    'diagnostic' => $diagnostic,
                    // Keep the shape stable so the browser can render an empty
                    // grid instead of tripping over missing keys.
                    'rows' => array(),
                    'filtered_employee_count' => 0,
                    'total_employees' => 0,
                    'stats' => new \stdClass(),
                )
            );
        }
    }

    /**
     * Guarantee the four keys the Daily Attendance grid reads are always
     * present and correctly typed. The model has several branches; without
     * this a missing key silently became "0 rows" in the browser.
     */
    private function normalizeDailyAttendancePayload(array $data): array
    {
        $rows = isset($data['rows']) && is_array($data['rows'])
            ? array_values(array_filter($data['rows'], 'is_array'))
            : array();

        $data['rows'] = $rows;

        $data['filtered_employee_count'] = isset($data['filtered_employee_count'])
            ? (int) $data['filtered_employee_count']
            : count($rows);

        $data['total_employees'] = isset($data['total_employees'])
            ? (int) $data['total_employees']
            : $data['filtered_employee_count'];

        if (!isset($data['stats']) || !is_array($data['stats'])) {
            $data['stats'] = array();
        }

        /*
         * A positive filtered count with no rows is a backend mismatch, not a
         * healthy empty result. Say so explicitly rather than letting the page
         * print "N of N" over an empty grid.
         */
        $data['row_count'] = count($rows);
        $data['count_mismatch'] = ($data['row_count'] === 0 && $data['filtered_employee_count'] > 0);

        if ($data['count_mismatch']) {
            log_message(
                'error',
                'HRMS daily attendance returned 0 rows with filtered_employee_count='
                . $data['filtered_employee_count']
            );
        }

        return $data;
    }

    /**
     * Self-contained failure reporting: logs the real exception and returns an
     * opaque reference. Depends on nothing outside this file but log_message(),
     * so a partial deploy can never make the error handler itself fatal.
     */
    private function attendanceLogFailure(string $context, string $stage, \Throwable $e): string
    {
        $errorId = 'HRMS-DA-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        log_message(
            'error',
            'HRMS Daily Attendance failed [' . $errorId . '] ' . $context
            . ' stage=' . $stage
            . ' ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine()
        );

        return $errorId;
    }

    /**
     * Short identifier safe to show an administrator. Never includes SQL or credentials.
     */
    private function attendancePublicDiagnostic(\Throwable $e): ?string
    {
        $message = $e->getMessage();
        if (strpos($message, 'Daily attendance storage is missing required column ') === 0) {
            return $message;
        }

        $code = (int) $e->getCode();
        if (in_array($code, array(1054, 1146, 1267, 1356, 1449), true)) {
            return 'Database error ' . $code;
        }

        return null;
    }

    public function monthly_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.monthly', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        $stage = 'monthly-data:filters';
        $syncWarning = null;

        try {
            $filters = $this->collectFiltersFromGet([
                'month' => $this->attendanceMonthStart(),
                'limit' => 500,
                'user_id' => 0,
            ]);

            $forceSync = in_array(
                strtolower(trim((string) ($this->request->getGet('force_sync') ?? $this->request->getGet('sync') ?? ''))),
                array('1', 'true', 'yes', 'force'),
                true
            );

            /*
             * The shell appends the ERP login id as user_id on the page URL.
             * That value is not an HRMS employee id. Detail mode runs only for
             * an explicit employee_id. The general month stays on the list path.
             */
            $employeeId = $this->positiveInt($filters['employee_id'] ?? null);
            if ($employeeId > 0) {
                $stage = 'monthly-data:detail';
                $filters['user_id'] = $employeeId;
                try {
                    $data = $this->attendanceModel->getMonthlyAttendanceDetail($filters);
                } catch (\RuntimeException $detailError) {
                    if (strpos($detailError->getMessage(), 'Employee was not found') !== false) {
                        return $this->hrmsJsonError($detailError->getMessage(), 404, array(
                            'stage' => $stage,
                        ));
                    }
                    throw $detailError;
                }

                return $this->hrmsJsonSuccess($data, 'Monthly attendance detail loaded.');
            }
            $filters['user_id'] = 0;

            // Optional server-side device sync for eligible dates (never from the browser).
            if ($forceSync) {
                $stage = 'monthly-data:external-sync';
                $monthStart = (string) ($filters['month'] ?? $this->attendanceMonthStart());
                $today = $this->attendanceToday();
                $monthEnd = date('Y-m-t', strtotime($monthStart));
                $syncTo = $monthEnd < $today ? $monthEnd : $today;
                if ($syncTo >= $monthStart) {
                    try {
                        $syncResult = $this->attendanceModel->syncDeviceDatabaseAttendance(
                            $this->getCurrentBrandId(),
                            array(
                                'date_from' => $monthStart,
                                'date_to' => $syncTo,
                                'branch_id' => $this->attendanceSyncBranch($filters['branch_id'] ?? ''),
                                'sync_mode' => 'manual',
                            )
                        );
                        if (empty($syncResult['success'])) {
                            $syncWarning = 'Attendance source synchronization is temporarily unavailable. Showing the latest synchronized HRMS attendance.';
                        }
                    } catch (\Throwable $syncError) {
                        log_message('error', 'HRMS monthly external sync failed: ' . $syncError->getMessage());
                        $syncWarning = 'Attendance source synchronization is temporarily unavailable. Showing the latest synchronized HRMS attendance.';
                    }
                }

            }

            $stage = 'monthly-data:query';
            $filters['branch_id'] = $this->attendanceSyncBranch($filters['branch_id'] ?? '');
            $data = $this->attendanceModel->getMonthlyAttendanceData($filters);
            if ($syncWarning !== null) {
                $data['sync_warning'] = $syncWarning;
            }

            $message = $syncWarning !== null ? $syncWarning : 'Monthly attendance loaded.';
            return $this->hrmsJsonSuccess($data, $message);
        } catch (\Throwable $e) {
            $errorId = $this->attendanceLogFailure('monthly-data', $stage, $e);

            return $this->hrmsJsonError(
                'Unable to load monthly attendance.',
                500,
                array(
                    'stage' => $stage,
                    'error_id' => $errorId,
                    'diagnostic' => $this->attendancePublicDiagnostic($e),
                    'rows' => array(),
                    'heatmap' => array(),
                    'metrics' => new \stdClass(),
                )
            );
        }
    }

    public function monthly_detail()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.monthly', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $filters = $this->collectFiltersFromGet([
                'month' => $this->attendanceMonthStart(),
                'user_id' => 0,
            ]);

            $employeeId = $this->positiveInt($filters['employee_id'] ?? null);
            if ($employeeId <= 0) {
                $employeeId = $this->positiveInt($filters['user_id'] ?? null);
            }
            if ($employeeId <= 0) {
                return $this->hrmsJsonError('A valid employee is required.', 422);
            }
            $filters['user_id'] = $employeeId;

            $data = $this->attendanceModel->getMonthlyAttendanceDetail($filters);

            return $this->hrmsJsonSuccess($data, 'Monthly attendance detail loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS monthly attendance detail failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load monthly attendance detail.', 500);
        }
    }

    public function monthly_lock()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) return $loginError;
        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage', 'attendance.manual.manage', 'payroll.manage'),
            'You do not have permission to finalize attendance for payroll.'
        );
        if ($permissionError) return $permissionError;

        try {
            $json = $this->request->getJSON(true);
            $month = (string) ($this->request->getPost('month') ?? (is_array($json) ? ($json['month'] ?? null) : null) ?? $this->attendanceMonthStart());
            $result = $this->attendanceModel->lockMonthlyAttendance($this->getHrmsBrandId(), $month, $this->getHrmsUserId());
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Attendance is not ready to finalize.'), 422, $result);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Attendance finalized.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS monthly attendance lock failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to finalize attendance for payroll.', 500);
        }
    }

    public function monthly_unlock()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) return $loginError;
        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage', 'attendance.manual.manage', 'payroll.manage'),
            'You do not have permission to reopen finalized attendance.'
        );
        if ($permissionError) return $permissionError;

        try {
            $json = $this->request->getJSON(true);
            $month = (string) ($this->request->getPost('month') ?? (is_array($json) ? ($json['month'] ?? null) : null) ?? $this->attendanceMonthStart());
            $result = $this->attendanceModel->unlockMonthlyAttendance($this->getHrmsBrandId(), $month, $this->getHrmsUserId());
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to reopen attendance.'), 422, $result);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Attendance reopened.'));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS monthly attendance unlock failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to reopen attendance month.', 500);
        }
    }

    public function manual_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.manual', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $data = $this->attendanceModel->getManualAttendanceData(
                $this->collectFiltersFromGet(['date' => $this->attendanceToday(), 'limit' => 500])
            );

            return $this->hrmsJsonSuccess($data, 'Manual attendance data loaded.');
        } catch (\Throwable $e) {
            $errorId = $this->attendanceLogFailure('manual-data', 'manual-data:query', $e);

            return $this->hrmsJsonError('Unable to load manual attendance data.', 500, array(
                'stage' => 'manual-data:query',
                'error_id' => $errorId,
                'diagnostic' => $this->attendancePublicDiagnostic($e),
            ));
        }
    }

    public function corrections_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.corrections', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getCurrentBrandId();

            if ($this->hasHrmsPermission('attendance.corrections.manage')) {
                $this->attendanceModel->synchronizeCorrectionRequestsFromRequestCenter($brandId);
            }

            $data = $this->attendanceModel->getCorrectionsData(
                $this->collectFiltersFromGet(['limit' => 50, 'view' => 'queue'])
            );

            return $this->hrmsJsonSuccess($data, 'Attendance corrections loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load attendance corrections.', 500);
        }
    }

    public function correction_detail($correctionId = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.corrections', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $id = $this->positiveInt($correctionId ?: $this->request->getGet('correction_id'));
            if ($id <= 0) {
                return $this->hrmsJsonError('Correction id is required.', 422);
            }

            $brandId = $this->getCurrentBrandId();
            $row = $this->attendanceModel->getCorrectionById($brandId, $id);
            if (empty($row)) {
                return $this->hrmsJsonError('Correction request was not found.', 404);
            }

            return $this->hrmsJsonSuccess(array(
                'correction' => $row,
                'notes' => $this->attendanceModel->getCorrectionNotes($brandId, $id),
                'can_manage' => $this->hasHrmsPermission('attendance.corrections.manage'),
            ), 'Correction detail loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction detail failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load correction detail.', 500);
        }
    }

    /* -------------------------------------------------------------------------
     * Manual attendance write endpoints
     * ---------------------------------------------------------------------- */

    public function save_manual_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.manual', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $payload = $this->requestPayload();
            if (!empty($payload['emergency_override'])) {
                // Emergency recovery is deliberately stricter than ordinary manual entry.
                $emergencyPermission = $this->requireHrmsPermission('attendance.corrections', 'manage');
                if ($emergencyPermission) {
                    return $emergencyPermission;
                }
            }
            $payload = $this->normalizeManualPayload($payload);

            $result = $this->attendanceModel->saveManualAttendance($payload);

            return $this->respondModelResult($result, 'Manual attendance saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save manual attendance failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save manual attendance.', 500);
        }
    }

    public function bulk_save_manual_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.manual', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $payload = $this->requestPayload();
            $items = $this->extractItems($payload['items'] ?? $payload['rows'] ?? []);

            if (empty($items)) {
                return $this->hrmsJsonError('No attendance rows were selected.', 422);
            }

            $meta = $this->normalizeManualMeta($payload);
            $result = $this->attendanceModel->bulkSaveManualAttendance(
                $this->getCurrentBrandId(),
                $items,
                $meta
            );

            return $this->respondModelResult($result, 'Bulk manual attendance processed.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS bulk manual attendance failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to process bulk manual attendance.', 500);
        }
    }

    public function import_manual_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.manual', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $file = $this->request->getFile('attendance_file');

            if (!$file || !$file->isValid()) {
                return $this->hrmsJsonError('Please upload a valid CSV attendance file.', 422);
            }

            $extension = strtolower((string) $file->getClientExtension());
            if ($extension !== 'csv') {
                return $this->hrmsJsonError('Only CSV import is supported right now.', 422);
            }

            $rows = $this->parseCsvAttendanceFile($file->getTempName());
            if (empty($rows)) {
                return $this->hrmsJsonError('The uploaded CSV file has no valid rows.', 422);
            }

            $post = $this->request->getPost() ?: [];
            $meta = $this->normalizeManualMeta($post);
            $meta['entry_mode'] = 'bulk_import';
            $meta['source'] = 'bulk_import';
            $meta['remarks'] = $post['remarks'] ?? ('Imported from ' . $file->getClientName());
            $meta['original_file_name'] = $file->getClientName();

            $result = $this->attendanceModel->bulkSaveManualAttendance(
                $this->getCurrentBrandId(),
                $rows,
                $meta
            );

            return $this->respondModelResult($result, 'Attendance file imported.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS manual attendance import failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to import manual attendance.', 500);
        }
    }

    public function download_manual_sample_template()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('attendance.manual', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        $rows = [
            [
                'user_id',
                'employee_code',
                'attendance_date',
                'status',
                'check_in_time',
                'check_out_time',
                'shift_id',
                'reason',
                'notes',
            ],
            [
                '2',
                'EMP001',
                $this->attendanceToday(),
                'present',
                '09:05',
                '18:10',
                '1',
                'Manual entry',
                'Sample row using user_id. employee_code may be used instead.',
            ],
            [
                '',
                'EMP002',
                $this->attendanceToday(),
                'absent',
                '',
                '',
                '1',
                'Approved manual absence',
                'Sample row using employee_code without user_id.',
            ],
        ];

        return $this->downloadCsv('manual-attendance-sample.csv', $this->arrayToCsv($rows, false));
    }

    /* -------------------------------------------------------------------------
     * Correction write endpoints
     * ---------------------------------------------------------------------- */

    public function store_correction_request()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage'),
            'You do not have permission to create administrative correction requests.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $payload = $this->normalizeCorrectionPayload($payload);

            $result = $this->attendanceModel->storeCorrectionRequest($payload);

            return $this->respondModelResult($result, 'Correction request created.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction create failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create correction request.', 500);
        }
    }

    public function approve_correction($correctionId = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage'),
            'You do not have permission to approve corrections.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $id = $this->positiveInt($correctionId ?: ($payload['correction_id'] ?? $payload['id'] ?? null));

            if ($id <= 0) {
                return $this->hrmsJsonError('Correction id is required.', 422);
            }

            $result = $this->attendanceModel->approveCorrection(
                $this->getCurrentBrandId(),
                $id,
                $this->getCurrentHrmsUserId(),
                $payload['admin_note'] ?? $payload['note'] ?? null
            );

            return $this->respondModelResult($result, 'Correction approved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction approve failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to approve correction.', 500);
        }
    }

    public function reject_correction($correctionId = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage'),
            'You do not have permission to reject corrections.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $id = $this->positiveInt($correctionId ?: ($payload['correction_id'] ?? $payload['id'] ?? null));

            if ($id <= 0) {
                return $this->hrmsJsonError('Correction id is required.', 422);
            }

            $result = $this->attendanceModel->rejectCorrection(
                $this->getCurrentBrandId(),
                $id,
                $this->getCurrentHrmsUserId(),
                $payload['admin_note'] ?? $payload['note'] ?? null
            );

            return $this->respondModelResult($result, 'Correction rejected.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction reject failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to reject correction.', 500);
        }
    }

    public function save_correction_note($correctionId = null)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('attendance.corrections.manage'),
            'You do not have permission to save correction notes.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $id = $this->positiveInt($correctionId ?: ($payload['correction_id'] ?? $payload['id'] ?? null));
            $note = trim((string) ($payload['note_text'] ?? $payload['note'] ?? $payload['admin_note'] ?? ''));

            if ($id <= 0 || $note === '') {
                return $this->hrmsJsonError('Correction id and note are required.', 422);
            }

            $result = $this->attendanceModel->saveCorrectionNote(
                $this->getCurrentBrandId(),
                $id,
                $this->getCurrentHrmsUserId(),
                $note
            );

            return $this->respondModelResult($result, 'Correction note saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction note failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save correction note.', 500);
        }
    }

    /* -------------------------------------------------------------------------
     * Reports / exports
     * ---------------------------------------------------------------------- */


    /* -------------------------------------------------------------------------
     * Face recognition API sync endpoints
     * ---------------------------------------------------------------------- */

    public function sync_face_attendance()
    {
        $isTokenRequest = $this->isValidFaceSyncToken();

        if (!$isTokenRequest) {
            $loginError = $this->requireHrmsAjaxLogin();
            if ($loginError) {
                return $loginError;
            }

            $permissionError = $this->requireHrmsPermission('attendance.daily', 'manage');
            if ($permissionError) {
                $permissionError = $this->requireHrmsPermission('attendance.daily', 'edit');
                if ($permissionError) {
                    return $permissionError;
                }
            }
        }

        try {
            $brandId = $isTokenRequest
                ? \App\Services\HRMS\FactorOrganizationKey::id($this->request->getGet('brand_id'))
                : $this->getCurrentBrandId();

            $employeeId = trim((string) ($this->request->getGetPost('employee_id') ?? ''));
            $syncMode = trim((string) ($this->request->getGetPost('sync_mode') ?? 'manual'));
            $updateEmployeeMaster = (int) ($this->request->getGetPost('update_employee_master') ?? 1);

            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
                return $this->hrmsJsonError('Invalid brand selected for face attendance sync.', 422);
            }

            $result = $this->attendanceModel->syncFaceRecognitionAttendance($brandId, [
                'employee_id' => $employeeId,
                'sync_mode' => $syncMode !== '' ? $syncMode : 'manual',
                'update_employee_master' => $updateEmployeeMaster,
            ]);

            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Face attendance sync failed.', 422, $result['data'] ?? []);
            }

            return $this->hrmsJsonSuccess($result['data'] ?? [], $result['message'] ?? 'Face attendance synced.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS face attendance sync failed: ' . $e->getMessage());
            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production'
                    ? 'Face attendance sync failed: ' . $e->getMessage()
                    : 'Face attendance sync failed.',
                500
            );
        }
    }


    /**
     * Legacy device-db-sync route, now using the HTTP Attendance API only.
     * Retains the existing authorization checks and response envelope.
     */
    public function sync_device_db_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // Daily Attendance intentionally refreshes trusted external raw events on
        // page load and when the user presses Refresh. Anyone already authorized
        // to view the admin Daily Attendance workspace may request this deterministic
        // ingestion; it does not grant manual attendance editing rights.
        $permissionError = $this->requireHrmsPermission('attendance.daily', 'manage');
        if ($permissionError) {
            $permissionError = $this->requireHrmsPermission('attendance.daily', 'edit');
            if ($permissionError) {
                $permissionError = $this->requireHrmsPermission('attendance.daily', 'view');
            if ($permissionError) {
                return $permissionError;
                }
            }
        }

        try {
            $brandId = $this->getCurrentBrandId();
            $date = trim((string) ($this->request->getGetPost('date') ?? $this->request->getGetPost('attendance_date') ?? $this->attendanceToday()));
            $dateFrom = trim((string) ($this->request->getGetPost('date_from') ?? $this->request->getGetPost('from_date') ?? $date));
            $dateTo = trim((string) ($this->request->getGetPost('date_to') ?? $this->request->getGetPost('to_date') ?? $dateFrom));
            $factorUserId = $this->positiveInt($this->request->getGetPost('factor_user_id') ?? $this->request->getGetPost('employee_id'));
            $syncMode = trim((string) ($this->request->getGetPost('sync_mode') ?? 'manual'));
            $limit = $this->positiveInt($this->request->getGetPost('limit')) ?: 2000;

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $dateFrom = $this->attendanceToday();
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $dateTo = $dateFrom;
            }

            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
                return $this->hrmsJsonError('Invalid brand selected for Attendance API sync.', 422);
            }

            $result = $this->attendanceModel->syncDeviceDatabaseAttendance($brandId, [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'factor_user_id' => $this->positiveInt($this->request->getGetPost('factor_user_id')),
                'employee_id' => $this->positiveInt($this->request->getGetPost('employee_id')),
                'branch_id' => $this->attendanceSyncBranch($this->request->getGetPost('branch_id')),
                'sync_mode' => $syncMode !== '' ? $syncMode : 'manual',
                'limit' => $limit,
            ]);

            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Attendance API sync failed.', 422, $result['data'] ?? []);
            }

            return $this->hrmsJsonSuccess($result['data'] ?? [], $result['message'] ?? 'Attendance API synced.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS legacy Attendance API sync failed: ' . $e->getMessage());

            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production'
                    ? 'Attendance API sync failed: ' . $e->getMessage()
                    : 'Attendance API sync failed.',
                500
            );
        }
    }

    /**
     * New HTTP-based external Attendance sync.
     *
     * The external Attendance system returns raw punch events. HRMS then maps
     * factor_user_id to hrms_users and keeps all shift/rule/daily calculations
     * inside the existing HRMS attendance engine.
     */
    public function sync_external_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.daily', 'manage');
        if ($permissionError) {
            $permissionError = $this->requireHrmsPermission('attendance.daily', 'edit');
            if ($permissionError) {
                return $permissionError;
            }
        }

        try {
            $brandId = $this->getCurrentBrandId();
            $date = trim((string) ($this->request->getGetPost('date') ?? $this->request->getGetPost('attendance_date') ?? $this->attendanceToday()));
            $dateFrom = trim((string) ($this->request->getGetPost('date_from') ?? $this->request->getGetPost('from_date') ?? $date));
            $dateTo = trim((string) ($this->request->getGetPost('date_to') ?? $this->request->getGetPost('to_date') ?? $dateFrom));
            $factorUserId = $this->positiveInt($this->request->getGetPost('factor_user_id') ?? $this->request->getGetPost('employee_id'));
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($this->request->getGetPost('branch_id'));
            $afterId = $this->positiveInt($this->request->getGetPost('after_id') ?? $this->request->getGetPost('cursor'));
            $syncMode = trim((string) ($this->request->getGetPost('sync_mode') ?? 'manual'));
            $limit = $this->positiveInt($this->request->getGetPost('limit'));

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $dateFrom = $this->attendanceToday();
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $dateTo = $dateFrom;
            }

            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
                return $this->hrmsJsonError('Invalid brand selected for Attendance API sync.', 422);
            }

            $result = $this->attendanceModel->syncDeviceDatabaseAttendance($brandId, array(
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'factor_user_id' => $this->positiveInt($this->request->getGetPost('factor_user_id')),
                'employee_id' => $this->positiveInt($this->request->getGetPost('employee_id')),
                'branch_id' => $this->attendanceSyncBranch($this->request->getGetPost('branch_id')),
                'sync_mode' => $syncMode !== '' ? $syncMode : 'manual',
                'limit' => $limit > 0 ? $limit : null,
            ));
            if (empty($result['success'])) { return $this->hrmsJsonError($result['message'] ?? 'Attendance sync failed.', 422, $result['data'] ?? array()); }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), $result['message'] ?? 'Attendance API synced.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS external Attendance API sync failed: ' . $e->getMessage());

            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production'
                    ? 'Attendance API sync failed: ' . $e->getMessage()
                    : 'Attendance API sync failed.',
                500
            );
        }
    }

    /**
     * Authenticated HRMS-side proxy health check for the configured external
     * Attendance API. Useful during Postman/UAT without exposing credentials.
     */
    public function attendance_api_health()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.daily', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $result = $this->attendanceModel->getAttendanceApiHealth($this->getCurrentBrandId());
            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Attendance API health check failed.', 502, $result['data'] ?? array());
            }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), $result['message'] ?? 'Attendance API is available.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Attendance API health check failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Attendance API health check failed.', 500);
        }
    }

    /**
     * Read-only Filter API sample for the selected brand, branch and date.
     * Returns counts and mapping results, not employee contact details.
     */
    public function attendance_api_preview()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.daily', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $result = $this->attendanceModel->previewAttendanceApi($this->getCurrentBrandId(), array(
                'date' => $this->request->getGet('date'),
                'from_date' => $this->request->getGet('from_date'),
                'to_date' => $this->request->getGet('to_date'),
                'branch_id' => $this->request->getGet('branch_id'),
            ));
            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Attendance API preview failed.', 422, $result['data'] ?? array());
            }

            return $this->hrmsJsonSuccess($result['data'] ?? array(), $result['message'] ?? 'Attendance API preview completed.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Attendance API preview failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Attendance API preview failed.', 500);
        }
    }

    /**
     * Legacy demo route alias. Uses the same HTTP-only transport as device sync.
     */
    public function sync_demo_device_attendance()
    {
        /* Backward-compatible route only. The old standalone /API/HRMS demo
         * service has been removed from the execution flow; use the configured
         * Attendance HTTP API through the compatibility route instead.
         */
        return $this->sync_device_db_attendance();
    }

    public function face_imports_data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $filters = [
                'brand_id' => $this->getCurrentBrandId(),
                'status' => trim((string) ($this->request->getGet('status') ?? '')),
                'date' => trim((string) ($this->request->getGet('date') ?? '')),
                'search' => trim((string) ($this->request->getGet('search') ?? '')),
                'limit' => $this->positiveInt($this->request->getGet('limit')) ?: 50,
            ];

            $data = $this->attendanceModel->getFaceAttendanceImportLogs($filters);

            return $this->hrmsJsonSuccess($data, 'Face attendance import logs loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS face attendance import logs failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load face attendance import logs.', 500);
        }
    }

    private function isValidFaceSyncToken(): bool
    {
        $token = trim((string) ($this->request->getGet('token') ?? $this->request->getPost('token') ?? ''));
        if ($token === '') {
            return false;
        }

        $expected = trim((string) getenv('HRMS_FACE_SYNC_TOKEN'));
        if ($expected === '') {
            $expected = 'change-this-face-sync-token';
        }

        return function_exists('hash_equals') ? hash_equals($expected, $token) : $expected === $token;
    }

    public function monthly_report()
    {
        return $this->monthly_data();
    }

    public function export_daily_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $filters = $this->collectFiltersFromGet(['date' => $this->attendanceToday(), 'limit' => 5000]);
            $filters = $this->dailyAttendanceFiltersOnly($filters);
            $data = $this->attendanceModel->getDailyAttendanceData($filters);

            return $this->downloadCsv(
                'daily-attendance-' . $filters['date'] . '.csv',
                $this->rowsToCsv($data['rows'] ?? [])
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS daily attendance export failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to export daily attendance.', 500);
        }
    }

    public function export_monthly_attendance()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.monthly', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $filters = $this->collectFiltersFromGet(['month' => $this->attendanceMonthStart(), 'limit' => 5000]);
            $data = $this->attendanceModel->getMonthlyAttendanceData($filters);

            return $this->downloadCsv(
                'monthly-attendance-' . date('Y-m', strtotime($filters['month'])) . '.csv',
                $this->rowsToCsv($data['rows'] ?? [])
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS monthly attendance export failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to export monthly attendance.', 500);
        }
    }

    public function export_corrections()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('attendance.corrections', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $filters = $this->collectFiltersFromGet(['limit' => 5000]);
            $data = $this->attendanceModel->getCorrectionsData($filters);

            return $this->downloadCsv(
                'attendance-corrections-' . $this->attendanceToday() . '.csv',
                $this->rowsToCsv($data['rows'] ?? [])
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS correction export failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to export corrections.', 500);
        }
    }

    /* -------------------------------------------------------------------------
     * Debug endpoints. Remove before production.
     * ---------------------------------------------------------------------- */

    public function debug_db()
    {
        $accessError = $this->requireAttendanceDebugAccess();
        if ($accessError) {
            return $accessError;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->attendanceModel->debugAttendanceDatabase($this->getCurrentBrandId()),
                'Attendance database debug loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance debug DB failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load attendance diagnostics.', 500);
        }
    }

    public function debug_daily()
    {
        $accessError = $this->requireAttendanceDebugAccess();
        if ($accessError) {
            return $accessError;
        }

        return $this->daily_data();
    }

    public function debug_monthly()
    {
        $accessError = $this->requireAttendanceDebugAccess();
        if ($accessError) {
            return $accessError;
        }

        return $this->monthly_data();
    }

    /* -------------------------------------------------------------------------
     * Internal page/data helpers
     * ---------------------------------------------------------------------- */

    private function renderAttendancePage(string $page)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        $page = $this->normalizeHrmsPageKey($page);
        $pagePermissionMap = array(
            'daily-attendance'       => array('attendance.daily.view'),
            'monthly-attendance'     => array('attendance.monthly.view'),
            'manual-attendance'      => array('attendance.manual.view'),
            'attendance-corrections' => array('attendance.corrections.view'),
            'attendance-workbench'   => array('attendance.corrections.view', 'attendance.workbench.view'),
        );

        if (isset($pagePermissionMap[$page])) {
            $permissionError = $this->requireAnyHrmsPermission(
                $pagePermissionMap[$page],
                'You do not have permission to open this attendance page.'
            );

            if ($permissionError) {
                return $permissionError;
            }
        }
        // end

        $filters = [];
        $viewData = [];

        try {
            $filters = $this->collectFiltersFromGet($this->defaultFiltersForPage($page));
            if ($page === 'daily-attendance') {
                $filters = $this->dailyAttendanceInitialFilters($filters);
            }
            $brandId = $this->getCurrentBrandId();
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');

            $viewData = $this->getHrmsBaseViewData([
                'page_title'           => ucwords(str_replace('-', ' ', $page)),
                'active_page'          => $page,
                'module_key'           => $page,
                'attendance_filters'   => $this->attendanceModel->getFiltersData($brandId, $branchId !== '' ? $branchId : null),
                'attendance_endpoints' => $this->attendanceEndpoints(),
                'attendance_context'   => [
                    'brand_id'     => $brandId,
                    'hrms_user_id' => $this->getCurrentHrmsUserId(),
                    'today'              => $this->attendanceToday(),
                    'month'              => $this->attendanceMonthStart(),
                    'open_correction_id' => $this->positiveInt($this->request->getGet('correction_id')),
                    'source_request_id'  => $this->positiveInt($this->request->getGet('request_id')),
                    'open_workbench_tab' => trim((string) ($this->request->getGet('tab') ?? '')),
                ],
                // added this for role and permission //start
                'can_manage_manual_attendance' => $this->hasHrmsPermission('attendance.manual.manage'),
                'can_manage_attendance_corrections' => $this->hasHrmsPermission('attendance.corrections.manage'),
                // end
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance base page setup failed [' . $page . ']: ' . $e->getMessage());

            return $this->hrmsHtmlError(
                'Unable to prepare attendance page. ' . $e->getMessage(),
                500
            );
        }

        /*
         * Do not fail the entire page if one attendance query fails.
         * This keeps the shell/page alive and lets the frontend show an empty state
         * instead of a 500 partial-load error.
         */
        try {
            switch ($page) {
                case 'daily-attendance':
                    $dailyFilters = $this->dailyAttendanceFiltersOnly($filters);
                    $viewData['daily_attendance'] = $this->attachDailyEligibilityDiagnostics(
                        $this->attendanceModel->getDailyAttendanceData($dailyFilters),
                        $dailyFilters
                    );
                    break;

                case 'monthly-attendance':
                    $viewData['monthly_attendance'] = $this->attendanceModel->getMonthlyAttendanceData($filters);
                    break;

                case 'manual-attendance':
                    $viewData['manual_attendance'] = $this->attendanceModel->getManualAttendanceData($filters);
                    break;

                case 'attendance-workbench':
                    $canManageWorkbench = $this->hasHrmsPermission('attendance.corrections.manage')
                        || $this->hasHrmsPermission('attendance.workbench.manage')
                        || in_array('*', $this->getHrmsPermissions(), true);
                    $viewData['can_manage_attendance_workbench'] = $canManageWorkbench;
                    // Governing-rule link in the Policy tab is shown only to users who can open Attendance Settings.
                    $viewData['can_open_attendance_settings'] = $this->hasHrmsPermission('organization_rules.view')
                        || in_array('*', $this->getHrmsPermissions(), true);

                    /*
                     * The embedded legacy correction panel is optional support UI.
                     * A failure in its synchronization/read path must not prevent
                     * Leave/LOP and Overtime Workbench data from loading.
                     */
                    $viewData['attendance_corrections'] = array(
                        'rows' => array(),
                        'total' => 0,
                        'stats' => array(
                            'total' => 0,
                            'pending' => 0,
                            'approved' => 0,
                            'rejected' => 0,
                            'cancelled' => 0,
                        ),
                        'filters' => $filters,
                    );

                    if ($canManageWorkbench) {
                        try {
                            $this->attendanceModel->synchronizeCorrectionRequestsFromRequestCenter($brandId);
                        } catch (\Throwable $e) {
                            log_message(
                                'warning',
                                'HRMS Attendance Workbench correction sync failed: '
                                . get_class($e) . ': ' . $e->getMessage()
                            );
                        }
                    }

                    try {
                        $viewData['attendance_corrections'] = $this->attendanceModel->getCorrectionsData($filters);
                    } catch (\Throwable $e) {
                        log_message(
                            'warning',
                            'HRMS Attendance Workbench embedded correction data failed: '
                            . get_class($e) . ': ' . $e->getMessage()
                        );
                        $viewData['attendance_load_error'] = 'Attendance correction details could not be loaded.';
                    }

                    // Always attempt the unified Workbench independently.
                    $viewData['attendance_workbench'] = $this->attendanceWorkbenchModel->getDashboard($this->getHrmsContext(), $filters);
                    break;

                case 'attendance-corrections':
                    if ($this->hasHrmsPermission('attendance.corrections.manage')) {
                        $this->attendanceModel->synchronizeCorrectionRequestsFromRequestCenter($brandId);
                    }
                    $viewData['attendance_corrections'] = $this->attendanceModel->getCorrectionsData($filters);
                    break;
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance data load failed [' . $page . ']: ' . $e->getMessage());

            $viewData['attendance_load_error'] = $page === 'attendance-workbench'
                ? 'Attendance Workbench data could not be loaded.'
                : $e->getMessage();

            if ($page === 'daily-attendance') {
                $viewData['daily_attendance'] = [
                    'date'    => $filters['date'] ?? $this->attendanceToday(),
                    'stats'   => [
                        'total_employees' => 0,
                        'present_count'   => 0,
                        'late_count'      => 0,
                        'absent_count'    => 0,
                        'leave_count'     => 0,
                        'week_off_count'  => 0,
                    ],
                    'rows'    => [],
                    'total'   => 0,
                    'filters' => $filters,
                ];
            }

            if ($page === 'attendance-corrections' || $page === 'attendance-workbench') {
                $viewData['attendance_corrections'] = [
                    'rows'    => [],
                    'total'   => 0,
                    'stats'   => [
                        'total'     => 0,
                        'pending'   => 0,
                        'approved'  => 0,
                        'rejected'  => 0,
                        'cancelled' => 0,
                    ],
                    'filters' => $filters,
                ];
                if ($page === 'attendance-workbench') {
                    $schemaStatus = array('ready' => true, 'message' => '');
                    try {
                        $schemaStatus = $this->attendanceWorkbenchModel->getSchemaStatus();
                    } catch (\Throwable $schemaError) {
                        log_message('warning', 'HRMS Attendance Workbench schema probe failed during page fallback: ' . $schemaError->getMessage());
                    }

                    $viewData['attendance_workbench'] = array(
                        'stats' => array(
                            'needs_review' => 0,
                            'attendance_pending' => 0,
                            'leave_pending' => 0,
                            'overtime_pending' => 0,
                            'leave_approved' => 0,
                            'overtime_finalized' => 0,
                        ),
                        'needs_review' => array(),
                        'attendance' => array(),
                        'leave' => array(),
                        'overtime' => array(),
                        'history' => array(),
                        'schema_ready' => !empty($schemaStatus['ready']),
                        'schema_message' => (string) ($schemaStatus['message'] ?? ''),
                        'schema_status' => $schemaStatus,
                        'load_error' => 'Attendance Workbench data could not be loaded.',
                    );
                }
            }
        }

        try {
            return $this->renderHrmsPartial($page, $viewData);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance view render failed [' . $page . ']: ' . $e->getMessage());

            return $this->hrmsHtmlError(
                'Unable to render ' . str_replace('-', ' ', $page) . '. ' . $e->getMessage(),
                500
            );
        }
    }

    /**
     * Daily Attendance filters.
     *
     * Branch / Department / Designation / Shift define the KPI population.
     * Search and Status narrow the employee list/count only; they do not rewrite
     * the KPI summary, so the top cards remain useful context while reviewing
     * a filtered subset.
     */
    /**
     * Brand administrators can see why an Active directory employee is absent
     * from Daily Attendance. Other viewers do not receive the list.
     */
    private function attachDailyEligibilityDiagnostics(array $data, array $filters): array
    {
        if (!method_exists($this, 'isHrmsBrandAdminContext') || !method_exists($this->attendanceModel, 'getActiveEmployeeAttendanceExclusions')) {
            return $data;
        }

        try {
            $context = $this->getHrmsContext();
        } catch (\Throwable $e) {
            return $data;
        }

        if (!$this->isHrmsBrandAdminContext(is_array($context) ? $context : array())) {
            return $data;
        }

        try {
            $diagnostic = $this->attendanceModel->getActiveEmployeeAttendanceExclusions($filters);
            if (!is_array($diagnostic)) {
                return $data;
            }
            $diagnostic['visible'] = true;
            $data['eligibility_exclusions'] = $diagnostic;
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS daily attendance exclusion diagnostic skipped: ' . $e->getMessage());
        }

        return $data;
    }

    private function dailyAttendanceFiltersOnly(array $filters): array
    {
        unset(
            $filters['status_filter'],
            $filters['location_id'],
            $filters['attendance_location_id']
        );

        $filters['date'] = $this->normalizeDate(
            $filters['date'] ?? $filters['attendance_date'] ?? null,
            $this->attendanceToday()
        );
        $filters['attendance_date'] = $filters['date'];

        $filters['branch_id'] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');
        $filters['department_id'] = $this->positiveInt($filters['department_id'] ?? null);
        $filters['designation_id'] = $this->positiveInt($filters['designation_id'] ?? null);
        $filters['shift_id'] = $this->positiveInt($filters['shift_id'] ?? null);
        $filters['search'] = trim((string) ($filters['search'] ?? ''));
        $filters['status'] = trim((string) ($filters['status'] ?? ''));
        $filters['limit'] = $this->positiveInt($filters['limit'] ?? 500) ?: 500;
        $filters['offset'] = max(0, (int) ($filters['offset'] ?? 0));

        return $filters;
    }

    /**
     * Daily Attendance always opens with a clean employee-list filter state.
     *
     * The SPA shell carries authentication and may also carry unrelated query
     * parameters from a previous workspace. Those parameters must not silently
     * narrow the initial Daily Attendance population. The selected date remains
     * supported; interactive filters continue through daily_data().
     */
    private function dailyAttendanceInitialFilters(array $filters): array
    {
        $filters['branch_id'] = null;
        $filters['department_id'] = null;
        $filters['designation_id'] = null;
        $filters['shift_id'] = null;
        $filters['search'] = '';
        $filters['status'] = '';
        $filters['offset'] = 0;
        $filters['limit'] = 500;

        return $filters;
    }

    private function defaultFiltersForPage(string $page): array
    {
        switch ($page) {
            case 'monthly-attendance':
                return ['month' => $this->attendanceMonthStart(), 'limit' => 100];

            case 'manual-attendance':
                return ['date' => $this->attendanceToday(), 'limit' => 500, 'recent_limit' => 20];

            case 'attendance-workbench':
            case 'attendance-corrections':
                return [
                    'limit' => 50,
                    'view' => 'queue',
                    'date_from' => $this->attendancePreviousMonthStart(),
                    'date_to' => $this->attendanceToday(),
                ];

            case 'daily-attendance':
            default:
                return ['date' => $this->attendanceToday(), 'limit' => 500];
        }
    }

    private function collectFiltersFromGet(array $defaults = []): array
    {
        $get = $this->request->getGet() ?: [];
        $filters = array_merge($defaults, $get);

        $dateValue = $filters['date'] ?? $filters['attendance_date'] ?? null;
        // A scoped Attendance month selection must override the page default month.
        // Without this, a default 'month' can mask an explicit attendance_month.
        $rawGet = $this->request->getGet() ?: [];
        $monthValue = isset($rawGet['month']) ? $rawGet['month']
            : (isset($rawGet['attendance_month']) ? $rawGet['attendance_month']
            : ($filters['month'] ?? $filters['attendance_month'] ?? null));
        $dateFromValue = $filters['date_from'] ?? $filters['from_date'] ?? null;
        $dateToValue = $filters['date_to'] ?? $filters['to_date'] ?? null;

        $filters['brand_id'] = $this->getCurrentBrandId();
        $filters['admin_user_id'] = $this->getCurrentHrmsUserId();
        $filters['branch_id'] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');
        $filters['department_id'] = $this->positiveInt($filters['department_id'] ?? null);
        $filters['designation_id'] = $this->positiveInt($filters['designation_id'] ?? null);
        $filters['shift_id'] = $this->positiveInt($filters['shift_id'] ?? null);
        $filters['location_id'] = $this->positiveInt($filters['location_id'] ?? $filters['attendance_location_id'] ?? null);
        $filters['attendance_location_id'] = $filters['location_id'];
        $filters['user_id'] = $this->positiveInt($filters['user_id'] ?? null);
        $filters['limit'] = $this->positiveInt($filters['limit'] ?? ($defaults['limit'] ?? 50));
        $filters['offset'] = max(0, (int) ($filters['offset'] ?? 0));
        $filters['recent_limit'] = $this->positiveInt($filters['recent_limit'] ?? ($defaults['recent_limit'] ?? 10));
        $filters['search'] = trim((string) ($filters['search'] ?? ''));
        $filters['status'] = trim((string) ($filters['status'] ?? ''));
        $filters['source'] = trim((string) ($filters['source'] ?? ''));
        $filters['correction_status'] = trim((string) ($filters['correction_status'] ?? $filters['status_filter'] ?? ''));
        $filters['correction_type'] = trim((string) ($filters['correction_type'] ?? ''));
        if ($filters['status'] === '' && $filters['correction_status'] !== '') {
            $filters['status'] = $filters['correction_status'];
        }
        $filters['date'] = $this->normalizeDate($dateValue, $defaults['date'] ?? $this->attendanceToday());
        $filters['attendance_date'] = $filters['date'];
        $filters['month'] = $this->normalizeMonth($monthValue, $defaults['month'] ?? $this->attendanceMonthStart());
        $filters['attendance_month'] = $filters['month'];
        $filters['date_from'] = $dateFromValue !== null && trim((string) $dateFromValue) !== ''
            ? $this->normalizeDate($dateFromValue, $defaults['date_from'] ?? $this->attendancePreviousMonthStart())
            : (string) ($defaults['date_from'] ?? '');
        $filters['date_to'] = $dateToValue !== null && trim((string) $dateToValue) !== ''
            ? $this->normalizeDate($dateToValue, $defaults['date_to'] ?? $this->attendanceToday())
            : (string) ($defaults['date_to'] ?? '');
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $swap = $filters['date_from'];
            $filters['date_from'] = $filters['date_to'];
            $filters['date_to'] = $swap;
        }

        return $filters;
    }

    private function requestPayload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    private function normalizeManualPayload(array $payload): array
    {
        $date = $this->normalizeDate(
            $payload['attendance_date'] ?? $payload['date'] ?? null,
            $this->attendanceToday()
        );

        return [
            'brand_id'               => $this->getCurrentBrandId(),
            'admin_user_id'          => $this->getCurrentHrmsUserId(),
            'created_by_user_id'     => $this->getCurrentHrmsUserId(),
            'user_id'                => $this->positiveInt($payload['user_id'] ?? $payload['employee_id'] ?? null),
            'attendance_date'        => $date,
            'date'                   => $date,
            'status'                 => $this->allowedValue($payload['status'] ?? $payload['attendance_status'] ?? 'present', $this->attendanceStatuses, 'present'),
            'attendance_status'      => $this->allowedValue($payload['attendance_status'] ?? $payload['status'] ?? 'present', $this->attendanceStatuses, 'present'),
            'check_in_time'          => $payload['check_in_time'] ?? $payload['check_in'] ?? null,
            'check_out_time'         => $payload['check_out_time'] ?? $payload['check_out'] ?? null,
            'check_in_at'            => $payload['check_in_at'] ?? null,
            'check_out_at'           => $payload['check_out_at'] ?? null,
            'shift_id'               => $this->positiveInt($payload['shift_id'] ?? null),
            'attendance_location_id' => $this->positiveInt($payload['attendance_location_id'] ?? $payload['location_id'] ?? null),
            'reason'                 => trim((string) ($payload['reason'] ?? $payload['manual_reason'] ?? '')),
            'manual_reason'          => trim((string) ($payload['manual_reason'] ?? $payload['reason'] ?? '')),
            'notes'                  => trim((string) ($payload['notes'] ?? '')),
            'emergency_override'     => !empty($payload['emergency_override']) ? 1 : 0,
        ];
    }

    private function normalizeManualMeta(array $payload): array
    {
        $date = $this->normalizeDate(
            $payload['attendance_date'] ?? $payload['date'] ?? null,
            $this->attendanceToday()
        );

        $entryMode = trim((string) ($payload['entry_mode'] ?? 'single'));
        if (!in_array($entryMode, ['single', 'bulk', 'bulk_import'], true)) {
            $entryMode = 'single';
        }

        return [
            'brand_id'           => $this->getCurrentBrandId(),
            'admin_user_id'      => $this->getCurrentHrmsUserId(),
            'created_by_user_id' => $this->getCurrentHrmsUserId(),
            'branch_id'          => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ''),
            'attendance_date'    => $date,
            'date'               => $date,
            'entry_mode'         => $entryMode,
            'source'             => $payload['source'] ?? 'manual',
            'remarks'            => trim((string) ($payload['remarks'] ?? $payload['reason'] ?? 'Bulk manual attendance update')),
            'original_file_name' => trim((string) ($payload['original_file_name'] ?? '')),
            'stored_file_path'   => trim((string) ($payload['stored_file_path'] ?? '')),
        ];
    }

    private function normalizeCorrectionPayload(array $payload): array
    {
        $date = $this->normalizeDate(
            $payload['attendance_date'] ?? $payload['date'] ?? null,
            $this->attendanceToday()
        );

        return [
            'brand_id'              => $this->getCurrentBrandId(),
            'branch_id'             => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ''),
            'user_id'               => $this->positiveInt($payload['user_id'] ?? $payload['employee_id'] ?? null),
            'daily_attendance_id'   => $this->positiveInt($payload['daily_attendance_id'] ?? null),
            'attendance_date'       => $date,
            'date'                  => $date,
            'correction_type'       => $this->allowedValue($payload['correction_type'] ?? 'both', $this->correctionTypes, 'both'),
            'before_check_in_at'    => $payload['before_check_in_at'] ?? null,
            'before_check_out_at'   => $payload['before_check_out_at'] ?? null,
            'before_status'         => $payload['before_status'] ?? null,
            'before_shift_id'       => $this->positiveInt($payload['before_shift_id'] ?? null),
            'after_check_in_at'     => $payload['after_check_in_at'] ?? $payload['requested_check_in_at'] ?? null,
            'after_check_out_at'    => $payload['after_check_out_at'] ?? $payload['requested_check_out_at'] ?? null,
            'after_status'          => $this->allowedValue($payload['after_status'] ?? $payload['status'] ?? 'present', $this->attendanceStatuses, 'present'),
            'after_shift_id'        => $this->positiveInt($payload['after_shift_id'] ?? $payload['shift_id'] ?? null),
            'reason'                => trim((string) ($payload['reason'] ?? 'Attendance correction request')),
            'employee_note'         => trim((string) ($payload['employee_note'] ?? $payload['note'] ?? '')),
            'requested_by_user_id'  => $this->positiveInt($payload['requested_by_user_id'] ?? $this->getCurrentHrmsUserId()),
        ];
    }

    private function extractItems($items): array
    {
        if (is_string($items)) {
            $decoded = json_decode($items, true);
            $items = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $normalized[] = [
                'user_id'                => $this->positiveInt($item['user_id'] ?? $item['employee_id'] ?? null),
                'employee_code'          => trim((string) ($item['employee_code'] ?? '')),
                'attendance_date'        => trim((string) ($item['attendance_date'] ?? $item['date'] ?? '')),
                'status'                 => $this->allowedValue($item['status'] ?? $item['attendance_status'] ?? 'present', $this->attendanceStatuses, 'present'),
                'attendance_status'      => $this->allowedValue($item['attendance_status'] ?? $item['status'] ?? 'present', $this->attendanceStatuses, 'present'),
                'check_in_time'          => trim((string) ($item['check_in_time'] ?? $item['check_in'] ?? '')),
                'check_out_time'         => trim((string) ($item['check_out_time'] ?? $item['check_out'] ?? '')),
                'shift_id'               => $this->positiveInt($item['shift_id'] ?? null),
                'attendance_location_id' => $this->positiveInt($item['attendance_location_id'] ?? $item['location_id'] ?? null),
                'reason'                 => trim((string) ($item['reason'] ?? $item['manual_reason'] ?? '')),
                'manual_reason'          => trim((string) ($item['manual_reason'] ?? $item['reason'] ?? '')),
                'notes'                  => trim((string) ($item['notes'] ?? '')),
            ];
        }

        return $normalized;
    }

    private function parseCsvAttendanceFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if (!$handle) {
            return [];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return [];
        }

        $header = array_map(function ($column) {
            $column = strtolower(trim((string) $column));
            $column = preg_replace('/[^a-z0-9_]+/', '_', $column);
            return trim($column, '_');
        }, $header);

        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, static function ($value) {
                return trim((string) $value) !== '';
            })) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $index => $key) {
                if ($key === '') {
                    continue;
                }

                $row[$key] = $line[$index] ?? null;
            }

            $normalized = $this->extractItems([$row]);
            if (!empty($normalized[0]['user_id']) || trim((string) ($normalized[0]['employee_code'] ?? '')) !== '') {
                $normalized[0]['attendance_date'] = $this->normalizeDate(
                    $row['attendance_date'] ?? $row['date'] ?? null,
                    $this->attendanceToday()
                );
                $rows[] = $normalized[0];
            }
        }

        fclose($handle);

        return $rows;
    }

    private function respondModelResult(array $result, string $fallbackSuccessMessage)
    {
        if (!empty($result['success'])) {
            return $this->hrmsJsonSuccess($result, $result['message'] ?? $fallbackSuccessMessage);
        }

        return $this->hrmsJsonError($result['message'] ?? 'Action failed.', 422);
    }
private function getDailyAttendanceDataDirect(array $filters): array
{
    $db = \Config\HRMS_Database::connect();

    $brandId = \App\Services\HRMS\FactorOrganizationKey::id($filters['brand_id'] ?? '');
    if ($brandId === '') {
        throw new \RuntimeException('Missing HRMS brand id.');
    }

    $date = $this->normalizeDate(
        $filters['date'] ?? $filters['attendance_date'] ?? null,
        $this->attendanceToday()
    );

    $limit = $this->positiveInt($filters['limit'] ?? 100);
    if ($limit <= 0) {
        $limit = 100;
    }

    $offset = max(0, (int) ($filters['offset'] ?? 0));

    $where = [
        'brand_id = ?',
        'attendance_date = ?',
    ];

    $params = [
        $brandId,
        $date,
    ];

    $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');
    if ($branchId !== '') {
        $where[] = 'branch_id = ?';
        $params[] = $branchId;
    }

    $departmentId = $this->positiveInt($filters['department_id'] ?? null);
    if ($departmentId > 0) {
        $where[] = 'department_id = ?';
        $params[] = $departmentId;
    }

    $designationId = $this->positiveInt($filters['designation_id'] ?? null);
    if ($designationId > 0) {
        $where[] = 'designation_id = ?';
        $params[] = $designationId;
    }

    $shiftId = $this->positiveInt($filters['shift_id'] ?? null);
    if ($shiftId > 0) {
        $where[] = 'shift_id = ?';
        $params[] = $shiftId;
    }

    $locationId = $this->positiveInt($filters['location_id'] ?? $filters['attendance_location_id'] ?? null);
    if ($locationId > 0) {
        $where[] = 'attendance_location_id = ?';
        $params[] = $locationId;
    }

    $status = trim((string) ($filters['status'] ?? ''));
    if ($status !== '') {
        $where[] = 'status = ?';
        $params[] = $status;
    }

    $search = trim((string) ($filters['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(
            display_name LIKE ?
            OR employee_code LIKE ?
            OR department_name LIKE ?
            OR branch_name LIKE ?
            OR shift_name LIKE ?
        )';

        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $totalRow = $this->queryOneDirect(
        $db,
        "SELECT COUNT(*) AS total FROM hrms_v_daily_attendance {$whereSql}",
        $params
    );

    $total = (int) ($totalRow['total'] ?? 0);

    $summary = $this->getDailySummaryDirect($db, $brandId, $date, $whereSql, $params);

    $rowParams = $params;
    $rowParams[] = $limit;
    $rowParams[] = $offset;

    $records = $this->queryAllDirect(
        $db,
        "
        SELECT
            id,
            user_id,
            employee_code,
            display_name,
            branch_id,
            branch_name,
            department_id,
            department_name,
            designation_id,
            designation_name,
            shift_id,
            shift_name,
            attendance_location_id,
            location_name,
            attendance_date,
            check_in_display,
            check_out_display,
            work_minutes,
            late_minutes,
            early_leave_minutes,
            overtime_minutes,
            status,
            approval_status,
            source,
            is_manual,
            is_correction_applied
        FROM hrms_v_daily_attendance
        {$whereSql}
        ORDER BY display_name ASC
        LIMIT ? OFFSET ?
        ",
        $rowParams
    );

    $rows = [];

    foreach ($records as $record) {
        $rows[] = [
            'id'                     => (int) ($record['id'] ?? 0),
            'user_id'                => (int) ($record['user_id'] ?? 0),
            'employee_code'          => $record['employee_code'] ?? '',
            'employee_name'          => $record['display_name'] ?? '',
            'display_name'           => $record['display_name'] ?? '',
            'branch_id'              => \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['branch_id'] ?? ''),
            'branch_name'            => $record['branch_name'] ?? '',
            'department_id'          => (int) ($record['department_id'] ?? 0),
            'department_name'        => $record['department_name'] ?? '',
            'designation_id'         => (int) ($record['designation_id'] ?? 0),
            'designation_name'       => $record['designation_name'] ?? '',
            'shift_id'               => (int) ($record['shift_id'] ?? 0),
            'shift_name'             => $record['shift_name'] ?? '',
            'attendance_location_id' => (int) ($record['attendance_location_id'] ?? 0),
            'location_name'          => $record['location_name'] ?? '',
            'attendance_date'        => $record['attendance_date'] ?? $date,
            'check_in'               => $record['check_in_display'] ?: '—',
            'check_out'              => $record['check_out_display'] ?: '—',
            'check_in_display'       => $record['check_in_display'] ?: '—',
            'check_out_display'      => $record['check_out_display'] ?: '—',
            'work_minutes'           => (int) ($record['work_minutes'] ?? 0),
            'work_display'           => $this->formatMinutesDirect((int) ($record['work_minutes'] ?? 0)),
            'late_minutes'           => (int) ($record['late_minutes'] ?? 0),
            'early_leave_minutes'    => (int) ($record['early_leave_minutes'] ?? 0),
            'overtime_minutes'       => (int) ($record['overtime_minutes'] ?? 0),
            'status'                 => $record['status'] ?? 'absent',
            'approval_status'        => $record['approval_status'] ?? '',
            'source'                 => $record['source'] ?? '',
            'is_manual'              => (int) ($record['is_manual'] ?? 0),
            'is_correction_applied'  => (int) ($record['is_correction_applied'] ?? 0),
        ];
    }

    return [
        'date'          => $date,
        'attendance_date'=> $date,
        'date_label'    => date('F j, Y', strtotime($date)),
        'summary'       => $summary,
        'rows'          => $rows,
        'pagination'    => [
            'total'  => $total,
            'limit'  => $limit,
            'offset' => $offset,
        ],
        'total'         => $total,
    ];
}

private function getDailySummaryDirect($db, $brandId, string $date, string $whereSql, array $params): array
{
    $rollup = $this->queryOneDirect(
        $db,
        "
        SELECT
            total_staff,
            present_count,
            late_count,
            absent_count,
            leave_count,
            week_off_count,
            holiday_count,
            attendance_percentage
        FROM hrms_attendance_daily_rollups
        WHERE brand_id = ?
          AND scope_type = 'brand'
          AND scope_id = 0
          AND attendance_date = ?
        LIMIT 1
        ",
        [$brandId, $date]
    );

    if (!empty($rollup)) {
        $total = (int) ($rollup['total_staff'] ?? 0);

        return [
            'total'                 => $total,
            'total_employees'       => $total,
            'present'               => (int) ($rollup['present_count'] ?? 0),
            'present_count'         => (int) ($rollup['present_count'] ?? 0),
            'late'                  => (int) ($rollup['late_count'] ?? 0),
            'late_count'            => (int) ($rollup['late_count'] ?? 0),
            'absent'                => (int) ($rollup['absent_count'] ?? 0),
            'absent_count'          => (int) ($rollup['absent_count'] ?? 0),
            'on_leave'              => (int) ($rollup['leave_count'] ?? 0),
            'leave'                 => (int) ($rollup['leave_count'] ?? 0),
            'leave_count'           => (int) ($rollup['leave_count'] ?? 0),
            'week_off'              => (int) ($rollup['week_off_count'] ?? 0),
            'week_off_count'        => (int) ($rollup['week_off_count'] ?? 0),
            'holiday'               => (int) ($rollup['holiday_count'] ?? 0),
            'holiday_count'         => (int) ($rollup['holiday_count'] ?? 0),
            'missed_punch'          => 0,
            'half_day'              => 0,
            'attendance_percentage' => (float) ($rollup['attendance_percentage'] ?? 0),
        ];
    }

    $computed = $this->queryOneDirect(
        $db,
        "
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent,
            SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS on_leave,
            SUM(CASE WHEN status = 'week_off' THEN 1 ELSE 0 END) AS week_off,
            SUM(CASE WHEN status = 'holiday' THEN 1 ELSE 0 END) AS holiday,
            SUM(CASE WHEN status = 'missed_punch' THEN 1 ELSE 0 END) AS missed_punch,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) AS half_day
        FROM hrms_v_daily_attendance
        {$whereSql}
        ",
        $params
    );

    $total = (int) ($computed['total'] ?? 0);
    $present = (int) ($computed['present'] ?? 0);

    return [
        'total'                 => $total,
        'total_employees'       => $total,
        'present'               => $present,
        'present_count'         => $present,
        'late'                  => (int) ($computed['late'] ?? 0),
        'late_count'            => (int) ($computed['late'] ?? 0),
        'absent'                => (int) ($computed['absent'] ?? 0),
        'absent_count'          => (int) ($computed['absent'] ?? 0),
        'on_leave'              => (int) ($computed['on_leave'] ?? 0),
        'leave'                 => (int) ($computed['on_leave'] ?? 0),
        'leave_count'           => (int) ($computed['on_leave'] ?? 0),
        'week_off'              => (int) ($computed['week_off'] ?? 0),
        'week_off_count'        => (int) ($computed['week_off'] ?? 0),
        'holiday'               => (int) ($computed['holiday'] ?? 0),
        'holiday_count'         => (int) ($computed['holiday'] ?? 0),
        'missed_punch'          => (int) ($computed['missed_punch'] ?? 0),
        'half_day'              => (int) ($computed['half_day'] ?? 0),
        'attendance_percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0,
    ];
}

private function queryAllDirect($db, string $sql, array $params = []): array
{
    $stmt = $db->prepare($sql);

    if (!$stmt) {
        throw new \RuntimeException('SQL prepare failed: ' . $db->error);
    }

    if (!empty($params)) {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new \RuntimeException('SQL execute failed: ' . $error);
    }

    $result = $stmt->get_result();

    if (!$result) {
        $stmt->close();
        return [];
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

private function queryOneDirect($db, string $sql, array $params = []): array
{
    $rows = $this->queryAllDirect($db, $sql, $params);

    return $rows[0] ?? [];
}

private function formatMinutesDirect(int $minutes): string
{
    if ($minutes <= 0) {
        return '—';
    }

    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;

    if ($hours > 0 && $mins > 0) {
        return $hours . 'h ' . $mins . 'm';
    }

    if ($hours > 0) {
        return $hours . 'h';
    }

    return $mins . 'm';
}

    /**
     * Call the standalone local HRMS attendance API in /API/HRMS.
     *
     * Default URL:
     * http://127.0.0.1/API/HRMS/api/daily-attendance.php
     *
     * You may override it from .env using:
     * HRMS_LOCAL_ATTENDANCE_API_URL=http://127.0.0.1/API/HRMS/api/daily-attendance.php
     */
    private function callLocalDemoAttendanceApi(string $action, array $params = []): array
    {
        $baseUrl = trim((string) getenv('HRMS_LOCAL_ATTENDANCE_API_URL'));

        if ($baseUrl === '') {
            $baseUrl = 'http://127.0.0.1/API/HRMS/api/daily-attendance.php';
        }

        $query = array_merge(['action' => $action], $params);
        $url = $baseUrl . (strpos($baseUrl, '?') === false ? '?' : '&') . http_build_query($query);

        $body = '';
        $httpCode = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: application/json',
                'X-Requested-With: XMLHttpRequest',
            ]);
            curl_setopt($ch, CURLOPT_USERAGENT, 'EMS-HRMS-CI-DemoDeviceSync/1.0');

            $result = curl_exec($ch);
            $error = curl_error($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($result === false || $result === '') {
                throw new \RuntimeException('Local demo API request failed: ' . ($error ?: 'Empty response from ' . $url));
            }

            $body = (string) $result;
        } else {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 60,
                    'header' => "Accept: application/json\r\nX-Requested-With: XMLHttpRequest\r\nUser-Agent: EMS-HRMS-CI-DemoDeviceSync/1.0\r\n",
                ],
            ]);

            $body = (string) @file_get_contents($url, false, $context);
            $httpCode = 200;

            if ($body === '') {
                throw new \RuntimeException('Local demo API request failed. cURL is unavailable and file_get_contents returned an empty response from ' . $url);
            }
        }

        if ($httpCode >= 400) {
            throw new \RuntimeException('Local demo API returned HTTP ' . $httpCode . '. Response: ' . substr($body, 0, 500));
        }

        $json = json_decode($body, true);

        if (!is_array($json)) {
            throw new \RuntimeException('Local demo API returned invalid JSON. Response: ' . substr($body, 0, 500));
        }

        return $json;
    }

    /**
     * Attendance diagnostics are development-only.
     *
     * The explicit legacy routes can remain in older route files without
     * exposing production data: the controller itself returns 404 outside
     * development. Development access also requires an authenticated HRMS
     * attendance manager.
     */
    private function requireAttendanceDebugAccess()
    {
        if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
            return $this->hrmsJsonError('Not found.', 404);
        }

        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        return $this->requireAnyHrmsPermission(
            array(
                'attendance.daily.manage',
                'attendance.manual.manage',
                'attendance.corrections.manage',
            ),
            'You do not have permission to access attendance diagnostics.'
        );
    }

    private function attendanceEndpoints(): array
    {
        return [
            'filters_data'      => $this->endpointUrl('hrms/admin/attendance/filters-data'),
            'daily_data'        => $this->endpointUrl('hrms/admin/attendance/daily-data'),
            'monthly_data'      => $this->endpointUrl('hrms/admin/attendance/monthly-data'),
            'monthly_detail'    => $this->endpointUrl('hrms/admin/attendance/monthly-data'),
            'monthly_lock'      => $this->endpointUrl('hrms/admin/attendance/monthly/lock'),
            'monthly_unlock'    => $this->endpointUrl('hrms/admin/attendance/monthly/unlock'),
            'manual_data'       => $this->endpointUrl('hrms/admin/attendance/manual-data'),
            'workbench_data' => $this->endpointUrl('hrms/admin/attendance/workbench/data'),
            'workbench_leave_decision' => $this->endpointUrl('hrms/admin/attendance/workbench/leave/decision'),
            'workbench_overtime_decision' => $this->endpointUrl('hrms/admin/attendance/workbench/overtime/decision'),
            'workbench_overtime_finalize' => $this->endpointUrl('hrms/admin/attendance/workbench/overtime/finalize'),
            'workbench_overtime_close_no_payable' => $this->endpointUrl('hrms/admin/attendance/workbench/overtime/close-no-payable'),
            'corrections_data'  => $this->endpointUrl('hrms/admin/attendance/corrections-data'),
            'correction_detail' => $this->endpointUrl('hrms/admin/attendance/corrections/detail'),
            'correction_store'  => $this->endpointUrl('hrms/admin/attendance/corrections/store'),
            'manual_save'       => $this->endpointUrl('hrms/admin/attendance/manual/save'),
            'manual_bulk_save'  => $this->endpointUrl('hrms/admin/attendance/manual/bulk-save'),
            'manual_import'     => $this->endpointUrl('hrms/admin/attendance/manual/import'),
            'sample_template'   => $this->endpointUrl('hrms/admin/attendance/manual/sample-template'),
            'approve'           => $this->endpointUrl('hrms/admin/attendance/corrections/approve'),
            'reject'            => $this->endpointUrl('hrms/admin/attendance/corrections/reject'),
            'note'              => $this->endpointUrl('hrms/admin/attendance/corrections/note'),
            'export_daily'      => $this->endpointUrl('hrms/admin/attendance/daily/export'),
            'export_monthly'    => $this->endpointUrl('hrms/admin/attendance/monthly/export'),
            'export_corrections' => $this->endpointUrl('hrms/admin/attendance/corrections/export'),
            'face_sync'          => $this->endpointUrl('hrms/admin/attendance/face-sync/run'),
            'face_imports_data'  => $this->endpointUrl('hrms/admin/attendance/face-sync/imports-data'),
            'external_sync'      => $this->endpointUrl('hrms/admin/attendance/external-sync'),
            'external_health'    => $this->endpointUrl('hrms/admin/attendance/external-health'),
            'demo_device_sync'   => $this->endpointUrl('hrms/admin/attendance/demo-device-sync'),
        ];
    }

    private function endpointUrl(string $path): string
    {
        if (function_exists('site_url')) {
            return site_url($path);
        }

        return '/' . ltrim($path, '/');
    }

    private function getCurrentBrandId(): string
    {
        return \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
    }

    private function attendanceSyncBranch($requested = null): string
    {
        $launch = $this->getHrmsBranchId();
        $selected = \App\Services\HRMS\Authorization\FactorBranchId::normalize($requested);
        if ($launch !== '') {
            if ($selected !== '' && $selected !== $launch) { throw new \InvalidArgumentException('Attendance branch is outside the current launch scope.'); }
            return $launch;
        }
        if (trim((string) $requested) !== '' && $selected === '') { throw new \InvalidArgumentException('Invalid attendance branch.'); }
        return $selected;
    }

    private function getCurrentHrmsUserId(): int
    {
        return $this->positiveInt($this->getHrmsUserId());
    }

    /**
     * Attendance events and HRMS attendance imports use the company operating
     * clock, not the legacy ERP application's America/Chicago default clock.
     * Keeping this local prevents unrelated ERP modules from changing timezone
     * while ensuring "today" matches face/device punch event_date values.
     */
    private function attendanceNow(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone(self::ATTENDANCE_TIMEZONE));
    }

    private function attendanceToday(): string
    {
        return $this->attendanceNow()->format('Y-m-d');
    }

    private function attendanceMonthStart(): string
    {
        return $this->attendanceNow()->format('Y-m-01');
    }

    private function attendancePreviousMonthStart(): string
    {
        return $this->attendanceNow()->modify('first day of last month')->format('Y-m-01');
    }

    private function positiveInt($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value !== false && (int) $value > 0 ? (int) $value : 0;
    }

    private function allowedValue($value, array $allowed, string $fallback): string
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function normalizeDate($value, string $fallback): string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return $fallback;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : $fallback;
    }

    private function normalizeMonth($value, string $fallback): string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            $value = $fallback;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-01', $timestamp) : date('Y-m-01', strtotime($fallback));
    }

    private function rowsToCsv(array $rows): string
    {
        if (empty($rows)) {
            return $this->arrayToCsv([['No records found']], false);
        }

        $headers = array_keys($rows[0]);
        $csvRows = [$headers];

        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $header) {
                $value = $row[$header] ?? '';
                if (is_array($value) || is_object($value)) {
                    $value = json_encode($value);
                }
                $line[] = $value;
            }
            $csvRows[] = $line;
        }

        return $this->arrayToCsv($csvRows, false);
    }

    private function arrayToCsv(array $rows, bool $withBom = true): string
    {
        $handle = fopen('php://temp', 'rb+');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return ($withBom ? "\xEF\xBB\xBF" : '') . $csv;
    }

    private function downloadCsv(string $filename, string $csv)
    {
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }
}

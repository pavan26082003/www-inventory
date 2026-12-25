<?php

declare(strict_types=1);

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Employees\EmployeePermissionResolver;
use Config\HRMS_Database;

/** Browser-only HRMS employee registration/photo endpoints. No device APIs. */
class AttendanceEmployeeApiController extends HRMSBaseController
{
    /** Configuration checks must not mask the original API error with a PHP Error. */
    private function attendanceConfigured(): bool
    {
        try {
            return class_exists(\Config\Attendance_Database::class)
                && \Config\Attendance_Database::enabled();
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Attendance configuration check failed: ' . get_class($e));
            return false;
        }
    }

    private function authorize(int $employeeId, bool $write)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $context = $this->getHrmsContext();
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        $actor = (int) $this->getHrmsUserId();
        if ($employeeId <= 0 || $brand === '' || $actor <= 0) {
            return $this->hrmsJsonError('Choose an employee in your authorized HRMS company.', 403);
        }
        $row = HRMS_Database::ci()->query(
            'SELECT id, brand_id, branch_id, department_id FROM hrms_users WHERE id = ? AND brand_id = ? LIMIT 1',
            array($employeeId, $brand)
        )->getRowArray();
        if (!$row) {
            return $this->hrmsJsonError('Employee was not found in the current company.', 404);
        }
        $permissions = (array) $this->getHrmsPermissions();
        $canView = EmployeePermissionResolver::can($permissions, 'directory.view');
        $canWrite = EmployeePermissionResolver::can($permissions, 'directory.create')
            || EmployeePermissionResolver::can($permissions, 'directory.update');
        if ($write && (!$canWrite || $employeeId === $actor)) {
            return $this->hrmsJsonError('Employee Directory create/update permission is required.', 403);
        }
        if (!$write && !$canView && $actor !== $employeeId) {
            return $this->hrmsJsonError('Employee Directory view permission is required.', 403);
        }
        $roles = array_map('strtolower', array_map('strval', (array) ($context['role_keys'] ?? array())));
        $type = strtolower((string) ($context['user_type'] ?? ''));
        $isAdmin = $type === 'brand_admin' || in_array($type, array('hr', 'hr_admin'), true)
            || EmployeePermissionResolver::hasWildcard($permissions)
            || EmployeePermissionResolver::hasAny($permissions, array('users.manage'))
            || count(array_intersect($roles, array('admin', 'hr_admin', 'hr', 'human_resources'))) > 0;
        $isManager = count(array_intersect($roles, array('manager', 'department_manager', 'team_lead', 'supervisor'))) > 0;
        if (!$isAdmin && $actor !== $employeeId) {
            if (!$isManager || (int) ($context['department_id'] ?? 0) <= 0
                || (int) $context['department_id'] !== (int) $row['department_id']) {
                return $this->hrmsJsonError('You may manage only employees in your assigned department.', 403);
            }
            $actorBranch = (string) ($context['branch_id'] ?? '');
            if ($actorBranch !== '' && !in_array(strtolower($actorBranch), array('all', 'all branches', '*'), true)
                && $actorBranch !== (string) ($row['branch_id'] ?? '')) {
                return $this->hrmsJsonError('This employee belongs to another branch.', 403);
            }
        }
        return array('brand' => $brand, 'actor' => $actor);
    }

    private function failed(\Throwable $error)
    {
        log_message('error', 'HRMS Attendance employee integration: ' . get_class($error) . ': ' . $error->getMessage());
        // Return only a fixed, actionable state. Never expose SQL, credentials,
        // server paths or the raw exception text to the browser.
        $raw = strtolower((string) $error->getMessage());
        $state = 'enrollment_error';
        $status = 409;
        $message = 'Attendance enrollment could not be completed. Retry once, then ask an administrator to review the employee mapping.';

        if (!$this->attendanceConfigured()) {
            $state = 'database_not_configured';
            $status = 503;
            $message = 'Attendance database integration is not configured.';
        } elseif (strpos($raw, 'gd') !== false || strpos($raw, 'jpeg support') !== false || strpos($raw, 'image library') !== false) {
            $state = 'image_processing_unavailable';
            $status = 503;
            $message = 'Face enrollment requires PHP GD with JPEG support. Ask an administrator to enable extension=gd and restart Apache.';
        } elseif (strpos($raw, 'encrypt') !== false || strpos($raw, 'biometric encryption') !== false || strpos($raw, 'openssl') !== false) {
            $state = 'biometric_encryption_unavailable';
            $status = 503;
            $message = 'Biometric encryption is unavailable. Ask an administrator to verify OpenSSL and the Attendance face encryption key.';
        } elseif (strpos($raw, 'storage') !== false || strpos($raw, 'directory') !== false || strpos($raw, 'image storage') !== false) {
            $state = 'image_storage_unavailable';
            $status = 503;
            $message = 'Attendance image storage is unavailable. Ask an administrator to check files/attendance/Face_Recognition permissions.';
        } elseif (strpos($raw, 'connection') !== false || strpos($raw, 'connect') !== false) {
            $state = 'connection_failed';
            $status = 503;
            $message = 'Attendance database connection failed. Ask an administrator to check the dedicated Attendance database configuration.';
        } elseif (strpos($raw, 'table') !== false && (strpos($raw, 'missing') !== false || strpos($raw, "doesn't exist") !== false || strpos($raw, 'migration') !== false)) {
            $state = 'required_table_missing';
            $status = 503;
            $message = 'Attendance database setup is incomplete. A required table or migration is missing.';
        } elseif (strpos($raw, 'canonical factor bh branch') !== false || strpos($raw, 'assign an active factor branch') !== false) {
            $state = 'missing_branch';
            $status = 422;
            $message = 'Assign an active Factor branch on Employment before Attendance registration.';
        } elseif (strpos($raw, 'register') !== false && strpos($raw, 'before') !== false) {
            $state = 'employee_not_registered';
            $status = 422;
            $message = 'Register this employee in Attendance before managing their photo or face enrollment.';
        } elseif (strpos($raw, 'mapping') !== false || strpos($raw, 'different brand') !== false || strpos($raw, 'reconcile') !== false) {
            $state = 'identity_reconciliation_required';
            $message = 'The Attendance identity or branch mapping requires administrator review before this action can continue.';
        } elseif (strpos($raw, 'branch') !== false) {
            $state = 'branch_sync_required';
            $status = 422;
            $message = 'Sync this employee in Attendance so the Factor branch matches Employment, then retry.';
        }

        // Temporary admin-facing debug for file-only deploys (safe: no SQL/paths/secrets).
        $hint = preg_replace('/[^A-Za-z0-9 _.:\\-]/', '', (string) $error->getMessage());
        if (!is_string($hint)) {
            $hint = '';
        }
        $hint = substr(trim($hint), 0, 160);

        return $this->hrmsJsonError($message, $status, array(
            'integration_state' => $state,
            'debug' => array(
                'class' => get_class($error),
                'code' => (string) $error->getCode(),
                'hint' => $hint,
            ),
        ));
    }

    /** Safe, authenticated check for the dedicated Attendance DB connection. */
    public function health()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) return $login;
        if (!$this->hasAnyHrmsPermission(array('users.manage', 'attendance.manage', 'attendance.settings.manage', '*'))) {
            return $this->hrmsJsonError('Attendance integration diagnostics require administrator permissions.', 403);
        }
        if (!$this->attendanceConfigured()) {
            return $this->hrmsJsonError(
                'Attendance database integration is not configured.',
                503,
                array('configured' => false, 'connected' => false, 'integration_state' => 'database_not_configured')
            );
        }
        try {
            $db = \Config\Attendance_Database::ci();
            $tables = array();
            $requiredColumns = array(
                'users' => array('id', 'employee_code', 'hrms_employee_id', 'brand_id', 'branch_id', 'status', 'profile_photo_relpath'),
                'face_enrollments' => array('id', 'user_id', 'brand_id', 'branch_id', 'hrms_employee_id', 'status', 'consent_reference'),
                'face_templates' => array('id', 'enrollment_id', 'user_id', 'brand_id', 'descriptor_encrypted', 'is_active'),
                'face_images' => array('id', 'enrollment_id', 'user_id', 'relative_path', 'sample_index', 'sha256'),
                'face_data' => array('id', 'user_id', 'descriptor', 'is_primary', 'enrollment_id'),
                'attendance_events' => array('id', 'brand_id', 'branch_id', 'user_id', 'event_at', 'event_type'),
                'attendance_devices' => array('id', 'brand_id', 'branch_id', 'device_uid', 'status'),
                'hrms_face_enrollment_audit' => array('id', 'brand_id', 'branch_id', 'attendance_user_id', 'hrms_employee_id', 'actor_hrms_user_id', 'action'),
            );
            $missingColumns = array();
            foreach ($requiredColumns as $name => $columns) {
                $found = $db->query(
                    'SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                    array($name)
                )->getRowArray();
                $tables[$name] = (int) ($found['n'] ?? 0) === 1;
                if (!$tables[$name]) {
                    continue;
                }
                foreach ($columns as $column) {
                    if (!$db->fieldExists($column, $name)) {
                        $missingColumns[] = $name . '.' . $column;
                    }
                }
            }
            $ready = !in_array(false, $tables, true) && empty($missingColumns);
            $gdReady = function_exists('imagecreatetruecolor') && function_exists('imagejpeg');
            $opensslReady = extension_loaded('openssl');
            return $this->hrmsJsonSuccess(array(
                'configured' => true,
                'connected' => true,
                'schema_ready' => $ready,
                'tables' => $tables,
                'missing_columns' => $missingColumns,
                'runtime' => array(
                    'gd_jpeg' => $gdReady,
                    'openssl' => $opensslReady,
                    'image_root' => 'files/attendance/Face_Recognition',
                ),
                'enrollment_ready' => $ready && $gdReady && $opensslReady,
            ), ($ready && $gdReady && $opensslReady)
                ? 'Attendance database connection checked.'
                : 'Attendance database schema or image-processing runtime is incomplete.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Attendance DB health: ' . $e->getMessage());
            return $this->hrmsJsonError('Attendance database connection failed. Check server configuration and database privileges.', 503);
        }
    }

    public function status($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, false);
            if (!is_array($access)) return $access;
            $data = (new AttendanceEmployeeRegistry())->status($access['brand'], (int) $employeeId);
            if (!empty($data['registered'])) {
                $data = array_merge($data, (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                    ->metadata($access['brand'], (int) $employeeId));
            }
            return $this->hrmsJsonSuccess($data, 'Attendance registration status loaded.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function register($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, true);
            if (!is_array($access)) return $access;
            $result = (new AttendanceEmployeeRegistry())->register($access['brand'], (int) $employeeId);
            return $this->hrmsJsonSuccess($result, 'Employee registered or synchronized in the Attendance database.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Register/sync all active HRMS employees for the session brand into attendance_db. */
    public function syncAll()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $permissions = (array) $this->getHrmsPermissions();
        $canWrite = EmployeePermissionResolver::can($permissions, 'directory.create')
            || EmployeePermissionResolver::can($permissions, 'directory.update')
            || $this->hasAnyHrmsPermission(array('attendance.manage', 'attendance.settings.manage', 'users.manage', '*'));
        if (!$canWrite) {
            return $this->hrmsJsonError('Employee Directory create/update permission is required.', 403);
        }
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        if ($brand === '') {
            return $this->hrmsJsonError('Authorized HRMS company is required.', 403);
        }
        try {
            if (!$this->attendanceConfigured()) {
                return $this->hrmsJsonError('Attendance database integration is not configured.', 503);
            }
            $result = (new AttendanceEmployeeRegistry())->syncBrandActiveEmployees($brand);
            $message = 'Attendance sync finished: '
                . (int) $result['registered'] . ' registered, '
                . (int) $result['synced'] . ' updated'
                . ((int) $result['failed'] > 0 ? ', ' . (int) $result['failed'] . ' failed' : '')
                . '.';
            return $this->hrmsJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function photo($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, false);
            if (!is_array($access)) return $access;
            $path = (new AttendanceEmployeeRegistry())->photoPath($access['brand'], (int) $employeeId);
            if ($path === '' || !is_file($path)) {
                return $this->hrmsJsonError('No managed profile photograph is available.', 404);
            }
            $info = @getimagesize($path);
            if (!$info || !in_array($info['mime'], array('image/jpeg', 'image/png', 'image/webp'), true)) {
                return $this->hrmsJsonError('Profile photograph cannot be displayed.', 404);
            }
            return $this->response->setHeader('Content-Type', $info['mime'])
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody((string) file_get_contents($path));
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function uploadPhoto($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, true);
            if (!is_array($access)) return $access;
            $file = $this->request->getFile('photo');
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                return $this->hrmsJsonError('Select a valid profile photograph (JPG, PNG or WebP, max 2 MB).', 422);
            }
            $result = (new AttendanceEmployeeRegistry())->savePhoto(
                $access['brand'], (int) $employeeId, $file->getTempName(), $file->getMimeType()
            );
            return $this->hrmsJsonSuccess($result, 'Employee photo updated.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Stronger scope/permission gate for sensitive biometric changes. */
    private function authorizeFace(int $employeeId, bool $write)
    {
        $access = $this->authorize($employeeId, $write);
        if (!is_array($access)) return $access;
        if (!$write) return $access;

        $permissions = (array) $this->getHrmsPermissions();
        $canEnroll = EmployeePermissionResolver::can($permissions, 'directory.update')
            || EmployeePermissionResolver::hasAny($permissions, array('attendance.face.enroll', 'attendance.workbench.manage'));
        if (!$canEnroll) return $this->hrmsJsonError('Employee edit or dedicated face enrollment permission is required.', 403);

        $context = $this->getHrmsContext();
        $actorBranch = trim((string) ($context['branch_id'] ?? ''));
        $target = HRMS_Database::ci()->query(
            'SELECT branch_id FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1',
            array($access['brand'], $employeeId)
        )->getRowArray();
        if (!$target) return $this->hrmsJsonError('Employee not found in this company.', 404);
        if ($actorBranch !== '' && !in_array(strtolower($actorBranch), array('all', 'all branches', '*'), true)
            && $actorBranch !== (string) $target['branch_id']) {
            return $this->hrmsJsonError('Biometric enrollment requires access to this specific branch.', 403);
        }
        return $access;
    }

    /** HRMS-only face enrollment. This does not expose any biometric descriptor. */
    public function faceMetadata($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, false);
            if (!is_array($access)) return $access;
            $data = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->metadata($access['brand'], (int) $employeeId);
            return $this->hrmsJsonSuccess($data, 'Face enrollment status loaded.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function enrollFace($employeeId = 0)
    {
        try {
            $access = $this->authorizeFace((int) $employeeId, true);
            if (!is_array($access)) return $access;
            // One JPEG and its descriptor travel together. A legacy three-sample body is still accepted.
            if (strlen((string) $this->request->getBody()) > 1572864) {
                return $this->hrmsJsonError('Face enrollment payload is too large.', 413);
            }
            $data = $this->request->getJSON(true);
            if (!is_array($data)) return $this->hrmsJsonError('Invalid face enrollment request.', 422);
            if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
                return $this->hrmsJsonError(
                    'Face enrollment requires PHP GD with JPEG support. Ask an administrator to enable extension=gd and restart Apache.',
                    503,
                    array('integration_state' => 'image_processing_unavailable')
                );
            }
            $result = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->enroll($access['brand'], (int) $employeeId, (int) $access['actor'], $data);
            return $this->hrmsJsonSuccess($result, 'Employee face enrolled successfully.');
        } catch (\App\Services\HRMS\Attendance\AttendanceFaceIntegrityException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422, array(
                'integration_state' => 'template_integrity',
                'enrollment_changed' => false,
                'failures' => $this->visibleIntegrity($access['brand'], $e->failures),
            ));
        } catch (\App\Services\HRMS\Attendance\AttendanceFaceDuplicateException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422, array(
                'integration_state' => 'duplicate_review_required',
                'review_id' => (int) $e->reviewId,
                'review_permitted' => !empty((new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                    ->reviewerDecision($access['brand'], (int) $access['actor'])['allowed']),
                'previous_enrollment_active' => (bool) $e->replacementPreserved,
                'enrollment_changed' => false,
            ));
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422, array(
                'integration_state' => 'validation_error',
                'previous_enrollment_active' => stripos($e->getMessage(), 'previous enrollment remains active') !== false,
            ));
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Compare one descriptor with this employee's current template. It does not record attendance. */
    public function recognizeFace($employeeId = 0)
    {
        try {
            $access = $this->authorizeFace((int) $employeeId, true);
            if (!is_array($access)) return $access;
            $data = $this->request->getJSON(true);
            if (!is_array($data) || ($data['consent_confirmed'] ?? null) !== true) {
                return $this->hrmsJsonError('Confirm that the employee agreed to this recognition test.', 422);
            }
            $descriptor = $data['descriptor'] ?? null;
            if (!is_array($descriptor) || count($descriptor) !== 128) {
                return $this->hrmsJsonError('Capture one face and send its 128-value descriptor.', 422);
            }
            $branch = trim((string) ($this->getHrmsContext()['branch_id'] ?? ''));
            if (in_array(strtolower($branch), array('all', 'all branches', '*'), true)) {
                $branch = '';
            }
            $result = (new \App\Services\HRMS\Attendance\AttendanceFaceTestService())
                ->verify($access['brand'], $branch, $descriptor);
            $matched = !empty($result['matched']) && (int) ($result['hrms_employee_id'] ?? 0) === (int) $employeeId;
            return $this->hrmsJsonSuccess(array(
                'matched' => $matched,
                'status' => $matched ? 'matched' : 'not_this_employee',
                'face_distance' => $matched ? (float) ($result['face_distance'] ?? 0) : null,
                'enrollment_changed' => false,
            ), $matched
                ? 'This photograph matches the enrolled employee.'
                : 'This photograph does not match the enrolled employee.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Authorized reviewer details. Employee codes and out-of-scope identities are omitted. */
    public function reviewFaceDuplicateDetail($employeeId = 0, $reviewId = 0)
    {
        try {
            $access = $this->authorizeFaceReview((int) $employeeId);
            if (!is_array($access)) return $access;
            $result = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->reviewConflictSummary(
                    $access['brand'],
                    (int) $employeeId,
                    (int) $access['actor'],
                    (int) $reviewId,
                    $access['may_open'],
                    true
                );
            return $this->hrmsJsonSuccess($result, 'Duplicate review details loaded.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Authorized review of a suspected duplicate. Never approves or writes a template. */
    public function reviewFaceDuplicate($employeeId = 0)
    {
        try {
            $access = $this->authorizeFaceReview((int) $employeeId);
            if (!is_array($access)) return $access;
            $data = $this->request->getJSON(true);
            if (!is_array($data)) return $this->hrmsJsonError('Invalid duplicate review request.', 422);
            $verified = $data['verified_conflicts'] ?? array();
            if (!is_array($verified)) {
                $verified = array();
            }
            $result = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->reviewDuplicate(
                    $access['brand'],
                    (int) $employeeId,
                    (int) $access['actor'],
                    (int) ($data['review_id'] ?? 0),
                    (string) ($data['decision'] ?? ''),
                    (string) ($data['reason'] ?? ''),
                    (string) ($data['target_employee_code'] ?? ''),
                    $verified,
                    ($data['identity_verified'] ?? null) === true,
                    $access['may_open'],
                    true
                );
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Duplicate review recorded.'));
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Duplicate review is a separate permission. A wildcard or enrollment grant is not enough. */
    private function hasExactFaceReviewPermission(): bool
    {
        return in_array('attendance.face.duplicate_review', (array) $this->getHrmsPermissions(), true);
    }

    /** @param array<int,array<string,mixed>> $failures @return array<string,mixed> */
    private function visibleIntegrity(string $brand, array $failures): array
    {
        $mayOpen = $this->branchScope($brand, (int) $this->getHrmsUserId());
        $visible = array();
        $hidden = 0;
        foreach ($failures as $failure) {
            if (!is_array($failure)) {
                continue;
            }
            if (!$mayOpen((string) ($failure['branch_id'] ?? ''))) {
                $hidden++;
                continue;
            }
            $visible[] = array(
                'enrollment_id' => (int) ($failure['enrollment_id'] ?? 0),
                'template_id' => (int) ($failure['template_id'] ?? 0),
                'reason' => (string) ($failure['reason'] ?? 'unreadable_template'),
            );
        }
        return array(
            'in_scope' => $visible,
            'outside_scope_count' => $hidden,
        );
    }

    /** @return array<string,mixed>|mixed */
    private function authorizeFaceReview(int $employeeId)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        $actor = (int) $this->getHrmsUserId();
        if ($employeeId <= 0 || $brand === '' || $actor <= 0) {
            return $this->hrmsJsonError('Choose an employee in your authorized HRMS company.', 403);
        }
        $decision = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())->reviewerDecision($brand, $actor);
        if (empty($decision['allowed'])) {
            return $this->hrmsJsonError('Duplicate-review permission is required. Enrollment permission does not authorize this.', 403);
        }
        $row = HRMS_Database::ci()->query(
            'SELECT id, branch_id, status FROM hrms_users WHERE id = ? AND brand_id = ? LIMIT 1',
            array($employeeId, $brand)
        )->getRowArray();
        if (!$row || (string) ($row['status'] ?? '') !== 'active') {
            return $this->hrmsJsonError('Employee was not found as an active member of this company.', 404);
        }
        $mayOpen = $this->branchScope($brand, $actor);
        if (!$mayOpen((string) $row['branch_id'])) {
            return $this->hrmsJsonError('This employee is outside your authorized branch.', 403);
        }
        return array(
            'brand' => $brand,
            'actor' => $actor,
            'may_open' => $mayOpen,
        );
    }

    private function branchScope(string $brand, int $actorId): callable
    {
        $context = $this->getHrmsContext();
        $sessionBranch = trim((string) ($context['branch_id'] ?? ''));
        $scope = new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService();
        return static function ($branchId) use ($scope, $brand, $actorId, $sessionBranch) {
            return $scope->actorMayOpenEmployee($brand, $actorId, $sessionBranch, $branchId);
        };
    }

    /** Consolidated employee + Attendance mapping + photo + face status (no templates). */
    public function directory($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, false);
            if (!is_array($access)) return $access;
            $data = (new AttendanceEmployeeRegistry())->directoryEntry($access['brand'], (int) $employeeId);
            return $this->hrmsJsonSuccess($data, 'Attendance employee directory entry loaded.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /**
     * Bulk Attendance employee directory (V3.1).
     * Filters are constrained to the Factor-authorized HRMS session brand/branch scope.
     */
    public function employees()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $permissions = (array) $this->getHrmsPermissions();
        $canView = \App\Services\HRMS\Employees\EmployeePermissionResolver::can($permissions, 'directory.view')
            || $this->hasAnyHrmsPermission(array('attendance.manage', 'attendance.settings.manage', 'users.manage', '*'));
        if (!$canView) {
            return $this->hrmsJsonError('Employee Directory view permission is required.', 403);
        }

        $sessionBrand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        if ($sessionBrand === '') {
            return $this->hrmsJsonError('Authorized HRMS company is required.', 403);
        }

        $requestedBrand = \App\Services\HRMS\FactorOrganizationKey::id(
            (string) ($this->request->getGet('brand_id') ?: $sessionBrand)
        );
        if ($requestedBrand === '' || $requestedBrand !== $sessionBrand) {
            return $this->hrmsJsonError('brand_id filter must match your authorized HRMS company.', 403);
        }

        $context = $this->getHrmsContext();
        $sessionBranch = trim((string) ($context['branch_id'] ?? ''));
        $companyWide = in_array(strtolower($sessionBranch), array('', 'all', 'all branches', '*'), true);
        $requestedBranch = trim((string) ($this->request->getGet('branch_id') ?: ''));

        if (!$companyWide) {
            if ($requestedBranch !== '' && $requestedBranch !== $sessionBranch) {
                return $this->hrmsJsonError('branch_id filter is outside your authorized branch scope.', 403);
            }
            $branchFilter = $sessionBranch;
        } else {
            // Company-wide: optional branch filter must still be a Factor-authorized branch.
            $branchFilter = $requestedBranch;
            if ($branchFilter !== '') {
                if (!preg_match('/^BH[A-Za-z0-9]{3,58}$/', $branchFilter)) {
                    return $this->hrmsJsonError('branch_id must be a canonical Factor BH identifier.', 422);
                }
                $factorUserId = (int) ($context['factor_user_id'] ?? 0);
                if ($factorUserId <= 0) {
                    return $this->hrmsJsonError('Factor identity is required to validate company-wide branch scope.', 403);
                }
                $allowed = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                    ->listAuthorizedBranches($factorUserId, $requestedBrand);
                if (empty($allowed['ok'])) {
                    return $this->hrmsJsonError('Factor branch authorization is unavailable for this company.', 403);
                }
                $permitted = false;
                foreach ((array) ($allowed['branches'] ?? array()) as $branchRow) {
                    $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchRow['id'] ?? '');
                    if ($id === $branchFilter) {
                        $permitted = true;
                        break;
                    }
                }
                if (!$permitted) {
                    return $this->hrmsJsonError('branch_id filter is outside your Factor-authorized branch scope.', 403);
                }
            }
        }

        try {
            if (!$this->attendanceConfigured()) {
                return $this->hrmsJsonError('Attendance database integration is not configured.', 503);
            }
            $list = (new AttendanceEmployeeRegistry())->directoryList($requestedBrand, array(
                'branch_id' => $branchFilter,
                'employee_id' => (int) ($this->request->getGet('employee_id') ?: 0),
                'employee_code' => trim((string) ($this->request->getGet('employee_code') ?: '')),
                'search' => trim((string) ($this->request->getGet('search') ?: '')),
                'status' => trim((string) ($this->request->getGet('status') ?: '')),
                'face_enrolled' => $this->request->getGet('face_enrolled'),
                'page' => (int) ($this->request->getGet('page') ?: 1),
                'limit' => (int) ($this->request->getGet('limit') ?: 50),
            ));
            return $this->hrmsJsonSuccess($list, 'Attendance employees loaded.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** @return array|mixed */
    private function authorizeDeviceAdmin()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        if (!$this->hasAnyHrmsPermission(array(
            'attendance.settings.manage', 'attendance.manage', 'users.manage', '*'
        ))) {
            return $this->hrmsJsonError('Attendance device provisioning requires an HRMS attendance administrator.', 403);
        }
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        $actor = (int) $this->getHrmsUserId();
        if ($brand === '' || $actor <= 0) {
            return $this->hrmsJsonError('Authorized HRMS company and user are required.', 403);
        }
        $context = $this->getHrmsContext();
        $branch = trim((string) ($context['branch_id'] ?? ''));
        $companyWide = in_array(strtolower($branch), array('', 'all', 'all branches', '*'), true);
        return array(
            'brand' => $brand,
            'actor' => $actor,
            'branch' => $companyWide ? '' : $branch,
            'company_wide' => $companyWide,
        );
    }

    public function devices()
    {
        $access = $this->authorizeDeviceAdmin();
        if (!is_array($access)) {
            return $access;
        }
        try {
            $branchFilter = trim((string) ($this->request->getGet('branch_id') ?: $access['branch']));
            if (!$access['company_wide'] && $branchFilter !== '' && $branchFilter !== $access['branch']) {
                return $this->hrmsJsonError('branch_id filter is outside your authorized branch scope.', 403);
            }
            $data = (new \App\Services\HRMS\Attendance\AttendanceDeviceAuthService())
                ->listDevices($access['brand'], $branchFilter);
            return $this->hrmsJsonSuccess($data, 'Attendance devices loaded.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function provisionDevice()
    {
        $access = $this->authorizeDeviceAdmin();
        if (!is_array($access)) {
            return $access;
        }
        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input)) {
                $input = $this->request->getPost();
            }
            if (!is_array($input)) {
                $input = array();
            }
            $branch = trim((string) ($input['branch_id'] ?? $access['branch']));
            if ($branch === '') {
                return $this->hrmsJsonError('Select one Factor branch when provisioning a device.', 422);
            }
            if (!$access['company_wide'] && $branch !== $access['branch']) {
                return $this->hrmsJsonError('You may provision devices only for your authorized branch.', 403);
            }
            $device = (new \App\Services\HRMS\Attendance\AttendanceDeviceAuthService())
                ->provision($access['brand'], $branch, (int) $access['actor'], $input);
            return $this->hrmsJsonSuccess($device, 'Attendance device provisioned. Store the device key now; it will not be shown again.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function rotateDeviceCredential($deviceId = 0)
    {
        $access = $this->authorizeDeviceAdmin();
        if (!is_array($access)) {
            return $access;
        }
        try {
            $svc = new \App\Services\HRMS\Attendance\AttendanceDeviceAuthService();
            $listed = $svc->listDevices($access['brand']);
            $found = null;
            foreach ($listed['devices'] as $d) {
                if ((int) $d['id'] === (int) $deviceId) {
                    $found = $d;
                    break;
                }
            }
            if (!$found) {
                return $this->hrmsJsonError('Attendance device was not found in this company.', 404);
            }
            if (!$access['company_wide'] && (string) ($found['branch_id'] ?? '') !== $access['branch']) {
                return $this->hrmsJsonError('This device belongs to another branch.', 403);
            }
            $device = $svc->rotateCredential($access['brand'], (int) $deviceId, (int) $access['actor']);
            return $this->hrmsJsonSuccess($device, 'Device credential rotated. Store the new device key now.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function revokeDevice($deviceId = 0)
    {
        $access = $this->authorizeDeviceAdmin();
        if (!is_array($access)) {
            return $access;
        }
        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input)) {
                $input = array();
            }
            $reason = trim((string) ($input['reason'] ?? ''));
            $svc = new \App\Services\HRMS\Attendance\AttendanceDeviceAuthService();
            $listed = $svc->listDevices($access['brand']);
            $found = null;
            foreach ($listed['devices'] as $d) {
                if ((int) $d['id'] === (int) $deviceId) {
                    $found = $d;
                    break;
                }
            }
            if (!$found) {
                return $this->hrmsJsonError('Attendance device was not found in this company.', 404);
            }
            if (!$access['company_wide'] && (string) ($found['branch_id'] ?? '') !== $access['branch']) {
                return $this->hrmsJsonError('This device belongs to another branch.', 403);
            }
            $device = $svc->revoke($access['brand'], (int) $deviceId, (int) $access['actor'], $reason);
            return $this->hrmsJsonSuccess($device, 'Attendance device credentials revoked.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /** Protected enrollment JPEG retrieval (sample 1–3). */
    public function faceImage($employeeId = 0, $sampleIndex = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, false);
            if (!is_array($access)) return $access;
            $requestedEnrollment = (int) ($this->request->getGet('enrollment') ?: 0);
            $path = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->faceImagePath($access['brand'], (int) $employeeId, (int) $sampleIndex, $requestedEnrollment);
            if ($path === '' || !is_file($path)) {
                return $this->hrmsJsonError('No enrollment photograph is available for that sample.', 404);
            }
            $info = @getimagesize($path);
            if (!$info || ($info['mime'] ?? '') !== 'image/jpeg') {
                return $this->hrmsJsonError('Enrollment photograph cannot be displayed.', 404);
            }
            return $this->response->setHeader('Content-Type', 'image/jpeg')
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody((string) file_get_contents($path));
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    /**
     * Separately authorized sync of encrypted face templates for trusted recognition clients.
     * Never returns plaintext descriptors.
     */
    public function syncFaceTemplates()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) return $login;
        if (!$this->hasAnyHrmsPermission(array(
            'attendance.face.template_sync', 'attendance.face.enroll', 'attendance.settings.manage', '*'
        ))) {
            return $this->hrmsJsonError('Face template synchronization requires a dedicated attendance administrator permission.', 403);
        }
        $brand = \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId());
        if ($brand === '') {
            return $this->hrmsJsonError('Authorized HRMS company is required.', 403);
        }
        $context = $this->getHrmsContext();
        $branch = trim((string) ($context['branch_id'] ?? ''));
        if (in_array(strtolower($branch), array('', 'all', 'all branches', '*'), true)) {
            $branch = '';
        }
        try {
            $sync = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->templateSync($brand, $branch);
            return $this->hrmsJsonSuccess(array(
                'brand_id' => $brand,
                'branch_id' => $branch !== '' ? $branch : null,
                'template_count' => count($sync['templates']),
                'templates' => $sync['templates'],
                'superseded_count' => count($sync['superseded']),
                'superseded' => $sync['superseded'],
                'cache_policy' => 'Replace the device template cache with templates. Drop every cached enrollment whose id is in superseded or absent from templates.',
                'descriptor_format' => 'HRMSFACE1 AES-256-GCM encrypted JSON; plaintext never returned',
            ), 'Encrypted face templates synchronized.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function revokeFace($employeeId = 0)
    {
        try {
            $access = $this->authorizeFace((int) $employeeId, true);
            if (!is_array($access)) return $access;
            $data = $this->request->getJSON(true);
            if (!is_array($data) || ($data['confirm'] ?? null) !== true) {
                return $this->hrmsJsonError('Confirm the revocation before submitting.', 422);
            }
            $result = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->revoke($access['brand'], (int) $employeeId, (int) $access['actor'], (string) ($data['reason'] ?? ''));
            return $this->hrmsJsonSuccess($result, 'Biometric enrollment revoked.');
        } catch (\DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }

    public function removePhoto($employeeId = 0)
    {
        try {
            $access = $this->authorize((int) $employeeId, true);
            if (!is_array($access)) return $access;
            $result = (new AttendanceEmployeeRegistry())->removePhoto($access['brand'], (int) $employeeId);
            return $this->hrmsJsonSuccess($result, 'Employee photo removed.');
        } catch (\Throwable $e) {
            return $this->failed($e);
        }
    }
}

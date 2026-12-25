<?php

declare(strict_types=1);

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceExternalAuthException;
use App\Services\HRMS\Attendance\AttendanceExternalAuthGuard;
use App\Services\HRMS\Attendance\AttendanceExternalAuthService;
use App\Services\HRMS\Attendance\AttendanceExternalOrganizationCatalog;
use App\Services\HRMS\Attendance\AttendanceFaceEnrollment;
use App\Services\HRMS\Attendance\AttendanceFacePunchService;
use App\Services\HRMS\Attendance\AttendanceOfflineBatchException;
use App\Services\HRMS\Attendance\AttendanceOfflinePunchService;
use App\Services\HRMS\Attendance\AttendanceOfflineSigningKeyStore;
use Config\AttendanceExternalApi;
use App\Services\HRMS\Attendance\AttendanceJpegStorage;
use App\Services\HRMS\Attendance\AttendanceFaceTestService;
use Config\Attendance_Database;
use Config\HRMS_Database;
use DomainException;

/**
 * External Face Attendance API.
 * Every action calls the shared guard before any employee, image, or attendance work.
 * The guard checks the static Bearer token and the requested brand/branch grant.
 */
class AttendanceExternalApiController extends HRMSBaseController
{
    /**
     * These actions are not browser pages. Security_Controller must not send
     * a 302 to signin before AttendanceExternalAuthGuard runs.
     */
    protected bool $hrmsSkipBrowserLogin = true;

    /** @var AttendanceExternalOrganizationCatalog|null */
    private $orgCatalog;

    private function organizations(): AttendanceExternalOrganizationCatalog
    {
        if (!$this->orgCatalog) {
            $this->orgCatalog = new AttendanceExternalOrganizationCatalog();
        }
        return $this->orgCatalog;
    }

    /** @return array<string,mixed>|\CodeIgniter\HTTP\ResponseInterface */
    private function scope(string $permission)
    {
        try {
            return (new AttendanceExternalAuthGuard())->authorize($this->request, $permission);
        } catch (AttendanceExternalAuthException $e) {
            return $this->authFailure($e);
        }
    }

    /**
     * Token-only auth (no brand/branch). Accepts scopes.read or employees.read.
     * @return array<string,mixed>|\CodeIgniter\HTTP\ResponseInterface
     */
    private function tokenOnly()
    {
        $auth = new AttendanceExternalAuthService();
        $last = null;
        foreach (array('scopes.read', 'employees.read') as $permission) {
            try {
                return $auth->authenticate($this->request, $permission);
            } catch (AttendanceExternalAuthException $e) {
                $last = $e;
                if ($e->payload()['error_code'] !== 'PERMISSION_DENIED') {
                    return $this->authFailure($e);
                }
            }
        }
        return $this->authFailure($last instanceof AttendanceExternalAuthException
            ? $last
            : new AttendanceExternalAuthException('This API token cannot call that operation.', 403, 'PERMISSION_DENIED'));
    }

    /** @return array{brand_id:string,brand_name:string,branch_id:string,branch_name:string} */
    private function scopeLabels(array $scope): array
    {
        return $this->organizations()->labels(
            (string) ($scope['brand_id'] ?? ''),
            (string) ($scope['branch_id'] ?? '')
        );
    }

    private function authFailure(AttendanceExternalAuthException $error)
    {
        return $this->response->setStatusCode($error->statusCode())->setJSON($error->payload());
    }

    private function deny(string $message, int $status, string $code)
    {
        return $this->response->setStatusCode($status)->setJSON(array(
            'success' => false,
            'message' => $message,
            'error_code' => $code,
            'data' => array(),
        ));
    }

    /** @param array<string,mixed> $scope */
    private function rejectForeignScope(array $scope)
    {
        $brand = trim((string) ($this->request->getGet('brand_id') ?: ''));
        $branch = trim((string) ($this->request->getGet('branch_id') ?: ''));
        if ($brand !== '' && $brand !== (string) $scope['brand_id']) {
            return $this->deny('brand_id is outside this API token scope.', 403, 'OUT_OF_SCOPE');
        }
        if ($branch !== '' && $branch !== (string) $scope['branch_id']) {
            return $this->deny('branch_id is outside this API token scope.', 403, 'OUT_OF_SCOPE');
        }
        return null;
    }

    /** @param array<string,mixed> $scope @param array<string,mixed> $input */
    private function rejectBodyScope(array $scope, array $input)
    {
        $brand = trim((string) ($input['brand_id'] ?? ''));
        $branch = trim((string) ($input['branch_id'] ?? ''));
        if ($brand !== '' && $brand !== (string) $scope['brand_id']) {
            return $this->deny('brand_id is outside this API token scope.', 403, 'OUT_OF_SCOPE');
        }
        if ($branch !== '' && $branch !== (string) $scope['branch_id']) {
            return $this->deny('branch_id is outside this API token scope.', 403, 'OUT_OF_SCOPE');
        }
        return null;
    }

    /** @param array<string,mixed> $scope */
    private function allows(array $scope, string $permission): bool
    {
        return in_array($permission, (array) ($scope['permissions'] ?? array()), true);
    }

    /**
     * Fixed bases for the two known deployments. Any other Host is ignored so a
     * client cannot turn the response into a link on an arbitrary domain.
     */
    private function externalBaseUrl(): string
    {
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        if (in_array($host, array('localhost', '127.0.0.1', '::1'), true)) {
            return 'http://localhost/index.php';
        }
        if ($host === 'efactor.tech' || $host === 'www.efactor.tech') {
            return 'https://efactor.tech';
        }
        return '';
    }

    /** @param array<string,mixed> $scope */
    private function protectedApiUrl(int $employeeId, string $suffix, array $scope): string
    {
        $path = '/api/v1/hrms/attendance/employees/' . $employeeId . '/' . ltrim($suffix, '/');
        $query = http_build_query(array(
            'brand_id' => (string) ($scope['brand_id'] ?? ''),
            'branch_id' => (string) ($scope['branch_id'] ?? ''),
        ));
        $base = $this->externalBaseUrl();
        if ($base === '') {
            return '/index.php' . $path . '?' . $query;
        }
        return $base . $path . '?' . $query;
    }

    /** @param array<string,mixed> $scope */
    private function photoPayload(array $scope, int $employeeId, bool $available): array
    {
        $payload = array('available' => $available);
        if ($available && $this->allows($scope, 'employees.photo.read')) {
            $payload['url'] = $this->protectedApiUrl($employeeId, 'photo', $scope);
        }
        return $payload;
    }

    /**
     * @param array<string,mixed> $scope
     * @param array<string,mixed> $face
     * @param array<int,mixed> $images
     * @return array<string,mixed>
     */
    private function facePayload(array $scope, int $employeeId, array $face, array $images, bool $includeStatus): array
    {
        $payload = array(
            'enrollment_id' => $face['enrollment_id'] ?? null,
            'sample_count' => (int) ($face['sample_count'] ?? 0),
            'enrolled_at' => $face['enrolled_at'] ?? null,
            'images' => array(),
        );
        if ($includeStatus) {
            $payload['status'] = (string) ($face['status'] ?? 'not_enrolled');
        }
        if (!$this->allows($scope, 'face.images.read')) {
            return $payload;
        }
        $image = $this->publishedFaceSample($images);
        if ($image === null) {
            return $payload;
        }
        $index = (int) $image['sample_index'];
        $enrollmentId = (int) ($face['enrollment_id'] ?? 0);
        $version = substr((string) preg_replace('/[^a-f0-9]/i', '', (string) ($image['sha256'] ?? '')), 0, 16);
        if ($version === '') {
            $version = (string) max(1, $enrollmentId);
        }
        $url = $this->protectedApiUrl($employeeId, 'face-images/' . $index, $scope);
        if ($enrollmentId > 0) {
            $url .= '&enrollment=' . $enrollmentId . '&v=' . $version;
        }
        $payload['images'][] = array(
            'sample_index' => $index,
            'mime_type' => 'image/jpeg',
            'width' => AttendanceJpegStorage::PUBLISHED_WIDTH,
            'height' => AttendanceJpegStorage::PUBLISHED_HEIGHT,
            'byte_size' => (int) ($image['byte_size'] ?? 0),
            'url' => $url,
        );
        return $payload;
    }

    /**
     * External callers receive one enrollment photo. The other captures stay
     * stored for face matching and are not published.
     *
     * @param array<int,mixed> $images
     * @return array<string,mixed>|null
     */
    private function publishedFaceSample(array $images): ?array
    {
        $chosen = null;
        foreach ($images as $image) {
            if (!is_array($image)) {
                continue;
            }
            $index = (int) ($image['sample_index'] ?? 0);
            if ($index < 1) {
                continue;
            }
            if ($chosen === null || $index < (int) $chosen['sample_index']) {
                $chosen = $image;
            }
        }
        return $chosen;
    }

    /** @param array<string,mixed> $scope @param array<string,mixed> $row */
    private function publicEmployee(array $scope, array $row): array
    {
        $photo = is_array($row['photo'] ?? null) ? $row['photo'] : array();
        $face = is_array($row['face'] ?? null) ? $row['face'] : array();
        $employeeId = (int) ($row['hrms_employee_id'] ?? 0);
        $brandId = (string) ($row['brand_id'] ?? ($scope['brand_id'] ?? ''));
        $branchId = (string) ($row['branch_id'] ?? ($scope['branch_id'] ?? ''));
        $labels = $this->organizations()->labels($brandId, $branchId);
        return array(
            'hrms_employee_id' => $employeeId,
            'attendance_user_id' => $row['attendance_user_id'] ?? null,
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'name' => (string) ($row['name'] ?? ($row['display_name'] ?? '')),
            'department' => (string) ($row['department'] ?? ''),
            'designation' => (string) ($row['designation'] ?? ''),
            'employment_status' => (string) ($row['employment_status'] ?? ($row['status'] ?? '')),
            'brand_id' => $labels['brand_id'],
            'brand_name' => $labels['brand_name'],
            'branch_id' => $labels['branch_id'],
            'branch_name' => $labels['branch_name'],
            'attendance_registered' => !empty($row['attendance_registered']),
            'attendance_status' => $row['attendance_status'] ?? null,
            'face_enrolled' => !empty($row['face_enrolled']),
            'photo' => $this->photoPayload($scope, $employeeId, !empty($photo['relative_path'])),
            'face' => $this->facePayload($scope, $employeeId, $face, (array) ($face['images'] ?? array()), false),
        );
    }

    /**
     * Discovery: list Factor brands and branches with names.
     * Auth only (Bearer). Optional ?brand_id= filters to one company.
     */
    public function scopes()
    {
        $token = $this->tokenOnly();
        if (!is_array($token)) {
            return $token;
        }
        $mode = (string) ($token['company_access_mode'] ?? 'restricted');
        $grants = is_array($token['company_grants'] ?? null) ? $token['company_grants'] : array();
        if (!in_array($mode, array('restricted', 'all_hrms_companies'), true) || ($mode === 'restricted' && !$grants)) {
            return $this->deny('This API token has no company grant.', 403, 'COMPANY_NOT_GRANTED');
        }
        try {
            $brandFilter = trim((string) ($this->request->getGet('brand_id') ?: ''));
            if ($mode === 'restricted' && $brandFilter !== '' && !isset($grants[$brandFilter])) {
                return $this->deny('This API token is not granted this brand.', 403, 'BRAND_NOT_GRANTED');
            }
            $catalog = $this->organizations()->scopes($brandFilter !== '' ? $brandFilter : null,
                $mode === 'all_hrms_companies' ? null : $grants);
            return $this->hrmsJsonSuccess(array(
                'note' => 'Use brand_id and branch_id from this list on employee and attendance endpoints.',
                'total_brands' => (int) $catalog['total_brands'],
                'total_branches' => (int) $catalog['total_branches'],
                'brands' => $catalog['brands'],
            ), 'Attendance API scopes loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance scopes: ' . get_class($e));
            return $this->deny('Unable to load attendance scopes.', 503, 'SCOPES_UNAVAILABLE');
        }
    }

    public function employees()
    {
        $scope = $this->scope('employees.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        try {
            $labels = $this->scopeLabels($scope);
            $list = (new AttendanceEmployeeRegistry())->directoryList((string) $scope['brand_id'], array(
                'branch_id' => (string) $scope['branch_id'],
                'employee_id' => (int) ($this->request->getGet('employee_id') ?: 0),
                'employee_code' => trim((string) ($this->request->getGet('employee_code') ?: '')),
                'search' => trim((string) ($this->request->getGet('search') ?: '')),
                'status' => trim((string) ($this->request->getGet('status') ?: '')),
                'face_enrolled' => $this->request->getGet('face_enrolled'),
                'page' => (int) ($this->request->getGet('page') ?: 1),
                'limit' => (int) ($this->request->getGet('limit') ?: 50),
            ));
            $rows = array();
            foreach ((array) ($list['employees'] ?? array()) as $row) {
                if (is_array($row)) {
                    $rows[] = $this->publicEmployee($scope, $row);
                }
            }
            return $this->hrmsJsonSuccess(array(
                'brand_id' => $labels['brand_id'],
                'brand_name' => $labels['brand_name'],
                'branch_id' => $labels['branch_id'],
                'branch_name' => $labels['branch_name'],
                'total' => (int) ($list['total'] ?? 0),
                'page' => (int) ($list['page'] ?? 1),
                'limit' => (int) ($list['limit'] ?? 50),
                'employees' => $rows,
            ), 'Attendance employees loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance employees: ' . get_class($e));
            return $this->deny('Unable to load attendance employees.', 503, 'EMPLOYEES_UNAVAILABLE');
        }
    }

    public function employee($employeeId = 0)
    {
        $scope = $this->scope('employees.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $employeeId = (int) $employeeId;
        if ($employeeId <= 0) {
            return $this->deny('Employee id is required.', 422, 'VALIDATION_FAILED');
        }
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $entry = (new AttendanceEmployeeRegistry())->directoryEntry((string) $scope['brand_id'], $employeeId);
            $attendance = is_array($entry['attendance'] ?? null) ? $entry['attendance'] : array();
            $face = is_array($entry['face_enrollment'] ?? null) ? $entry['face_enrollment'] : array();
            $photo = is_array($entry['photo'] ?? null) ? $entry['photo'] : array();
            $labels = $this->organizations()->labels(
                (string) ($entry['brand_id'] ?? ($scope['brand_id'] ?? '')),
                (string) ($entry['branch_id'] ?? ($scope['branch_id'] ?? ''))
            );
            return $this->hrmsJsonSuccess(array(
                'hrms_employee_id' => (int) ($entry['hrms_employee_id'] ?? $employeeId),
                'attendance_user_id' => $attendance['attendance_user_id'] ?? null,
                'employee_code' => (string) ($entry['employee_code'] ?? ''),
                'name' => (string) ($entry['display_name'] ?? ''),
                'department' => (string) ($entry['department'] ?? ''),
                'designation' => (string) ($entry['designation'] ?? ''),
                'employment_status' => (string) ($entry['status'] ?? ''),
                'brand_id' => $labels['brand_id'],
                'brand_name' => $labels['brand_name'],
                'branch_id' => $labels['branch_id'],
                'branch_name' => $labels['branch_name'],
                'attendance_registered' => !empty($attendance['registered']),
                'attendance_status' => $attendance['attendance_status'] ?? null,
                'face_enrolled' => !empty($face['enrolled']),
                'photo' => $this->photoPayload($scope, $employeeId, !empty($photo['has_photo'])),
                'face' => $this->facePayload(
                    $scope,
                    $employeeId,
                    array(
                        'enrollment_id' => $face['enrollment_id'] ?? null,
                        'sample_count' => (int) ($face['sample_count'] ?? 0),
                        'enrolled_at' => $face['enrolled_at'] ?? null,
                        'status' => (string) ($face['status'] ?? 'not_enrolled'),
                    ),
                    (array) ($face['images'] ?? array()),
                    true
                ),
            ), 'Attendance employee loaded.');
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 409, 'IDENTITY_RECONCILIATION_REQUIRED');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance employee: ' . get_class($e));
            return $this->deny('Unable to load the attendance employee.', 503, 'EMPLOYEE_UNAVAILABLE');
        }
    }

    public function register($employeeId = 0)
    {
        $scope = $this->scope('employees.register');
        if (!is_array($scope)) {
            return $scope;
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $status = (new AttendanceEmployeeRegistry())->register((string) $scope['brand_id'], $employeeId);
            return $this->hrmsJsonSuccess($status, !empty($status['registered'])
                ? 'Attendance registration is current.'
                : 'Attendance registration did not complete.');
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 409, 'IDENTITY_RECONCILIATION_REQUIRED');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance register: ' . get_class($e));
            return $this->deny('Attendance registration could not be completed.', 503, 'REGISTER_FAILED');
        }
    }

    public function enrollFace($employeeId = 0)
    {
        $scope = $this->scope('face.enroll');
        if (!is_array($scope)) {
            return $scope;
        }
        // PHP normally consumes multipart bodies before getBody() can see them.
        $contentLength = trim((string) $this->request->getHeaderLine('Content-Length'));
        if (($contentLength !== '' && ctype_digit($contentLength) && (float) $contentLength > 8 * 1024 * 1024)
            || strlen((string) $this->request->getBody()) > 8 * 1024 * 1024) {
            return $this->deny('Enrollment request is too large.', 413, 'REQUEST_TOO_LARGE');
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        $contentType = strtolower(trim(explode(';', (string) $this->request->getHeaderLine('Content-Type'), 2)[0]));
        try {
            if ($contentType === 'multipart/form-data') {
                $input = $this->multipartEnrollmentInput();
            } else {
                $input = $this->request->getJSON(true);
            }
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'VALIDATION_FAILED');
        }
        if (!is_array($input)) {
            return $this->deny('Enrollment body must be JSON or multipart/form-data.', 422, 'VALIDATION_FAILED');
        }
        $foreignBody = $this->rejectBodyScope($scope, $input);
        if ($foreignBody) {
            return $foreignBody;
        }
        if (($input['consent_confirmed'] ?? null) !== true) {
            return $this->deny('Employee biometric consent must be confirmed.', 422, 'CONSENT_REQUIRED');
        }
        try {
            $this->assertEnrollmentSamples($input);
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'VALIDATION_FAILED');
        }
        $replace = $input['replace'] ?? false;
        if ($replace !== true) {
            try {
                $existing = (new AttendanceFaceEnrollment())->metadata((string) $scope['brand_id'], $employeeId);
            } catch (DomainException $e) {
                return $this->deny($e->getMessage(), 422, 'ENROLLMENT_PREREQUISITE');
            }
            if (!empty($existing['face_enrolled'])) {
                return $this->deny('This employee is already enrolled. Send replace true to re-enroll.', 409, 'ENROLLMENT_EXISTS');
            }
        }
        $input['replace'] = $replace === true;
        try {
            $result = (new AttendanceFaceEnrollment())->enroll(
                (string) $scope['brand_id'],
                $employeeId,
                0,
                $input,
                array('channel' => 'external', 'token_scoped' => true)
            );
            unset($result['images']);
            return $this->hrmsJsonSuccess(array(
                'hrms_employee_id' => $employeeId,
                'face_enrolled' => !empty($result['face_enrolled']),
                'enrollment_id' => $result['enrollment_id'] ?? null,
                'sample_count' => (int) ($result['sample_count'] ?? 0),
                'enrolled_at' => $result['enrolled_at'] ?? null,
                'enrollment_status' => (string) ($result['enrollment_status'] ?? ''),
            ), 'Face enrollment saved.');
        } catch (\App\Services\HRMS\Attendance\AttendanceFaceIntegrityException $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
                'error_code' => 'TEMPLATE_INTEGRITY',
                'data' => array(
                    'enrollment_changed' => false,
                    'failure_count' => count($e->failures),
                ),
            ));
        } catch (\App\Services\HRMS\Attendance\AttendanceFaceDuplicateException $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
                'error_code' => 'DUPLICATE_REVIEW_REQUIRED',
                'data' => array(
                    'review_id' => (int) $e->reviewId,
                    'previous_enrollment_active' => (bool) $e->replacementPreserved,
                    'enrollment_changed' => false,
                    'handoff' => 'An authorized HRMS reviewer resolves this review id. Resubmit the same photograph and descriptor with duplicate_review_id set to the clearance id they record. A legacy client may resubmit its original three consistent samples.',
                ),
            ));
        } catch (DomainException $e) {
            $code = stripos($e->getMessage(), 'previous enrollment remains active') !== false
                ? 'REPLACEMENT_PRESERVED'
                : 'ENROLLMENT_REJECTED';
            return $this->deny($e->getMessage(), 422, $code);
        } catch (\Throwable $e) {
            log_message('error', 'External face enroll: ' . get_class($e));
            return $this->deny('Face enrollment could not be completed.', 503, 'ENROLLMENT_FAILED');
        }
    }

    public function verify()
    {
        $scope = $this->scope('face.verify');
        if (!is_array($scope)) {
            return $scope;
        }
        if (strlen((string) $this->request->getBody()) > 16384) {
            return $this->deny('Verification request is too large.', 413, 'REQUEST_TOO_LARGE');
        }
        $contentType = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        if (strpos($contentType, 'multipart/form-data') !== false) {
            return $this->deny(
                'Face verify accepts JSON with a 128-value face descriptor only. Image uploads are not accepted.',
                422,
                'DESCRIPTOR_REQUIRED'
            );
        }
        $input = $this->request->getJSON(true);
        if (!is_array($input) || ($input['consent_confirmed'] ?? null) !== true) {
            return $this->deny('Employee biometric consent must be confirmed.', 422, 'CONSENT_REQUIRED');
        }
        $foreignBody = $this->rejectBodyScope($scope, $input);
        if ($foreignBody) {
            return $foreignBody;
        }
        $descriptorError = $this->rejectNonDescriptorFaceProbe($input);
        if ($descriptorError) {
            return $descriptorError;
        }
        try {
            $match = (new AttendanceFaceTestService())->verify(
                (string) $scope['brand_id'],
                (string) $scope['branch_id'],
                $input['descriptor']
            );
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'VERIFICATION_REJECTED');
        } catch (\Throwable $e) {
            log_message('error', 'External face verify: ' . get_class($e));
            return $this->deny('Face verification failed.', 503, 'VERIFICATION_FAILED');
        }
        $labels = $this->scopeLabels($scope);
        $response = array(
            'matched' => !empty($match['matched']),
            'status' => (string) ($match['status'] ?? 'unrecognized'),
            'candidates_compared' => (int) ($match['candidates_compared'] ?? 0),
            'brand_id' => $labels['brand_id'],
            'brand_name' => $labels['brand_name'],
            'branch_id' => $labels['branch_id'],
            'branch_name' => $labels['branch_name'],
            'punch_recorded' => false,
            'limitations' => array(
                'descriptor_only' => true,
                'liveness_claimed' => false,
                'note' => 'Descriptor matching does not prove liveness. A captured descriptor can be replayed by a compromised client. This endpoint does not record attendance.',
            ),
        );
        if (!empty($match['matched'])) {
            if ((string) ($match['branch_id'] ?? '') !== (string) $scope['branch_id']) {
                return $this->deny('Matched employee is outside this API token scope.', 403, 'OUT_OF_SCOPE');
            }
            $response['hrms_employee_id'] = (int) $match['hrms_employee_id'];
            $response['attendance_user_id'] = (int) $match['attendance_user_id'];
            $response['employee_code'] = (string) ($match['employee_code'] ?? '');
            $response['employee_name'] = (string) ($match['employee_name'] ?? '');
            $response['face_distance'] = (float) ($match['face_distance'] ?? 0);
            $response['recognized_at'] = (string) ($match['recognized_at'] ?? '');
            $response['verification_reference'] = 'AVR-' . substr(hash('sha256', implode('|', array(
                (string) $scope['brand_id'],
                (string) $scope['branch_id'],
                (string) $response['hrms_employee_id'],
                (string) $response['recognized_at'],
                (string) $response['face_distance'],
            ))), 0, 32);
        }
        return $this->hrmsJsonSuccess($response, !empty($match['matched']) ? 'Face match completed.' : 'No unambiguous employee match was found.');
    }

    public function punch()
    {
        $scope = $this->scope('attendance.punch');
        if (!is_array($scope)) {
            return $scope;
        }
        if (strlen((string) $this->request->getBody()) > 16384) {
            return $this->deny('Punch request is too large.', 413, 'REQUEST_TOO_LARGE');
        }
        $contentType = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        if (strpos($contentType, 'multipart/form-data') !== false) {
            return $this->deny(
                'Attendance punch accepts JSON with a 128-value face descriptor only. Image uploads are not accepted.',
                422,
                'DESCRIPTOR_REQUIRED'
            );
        }
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            return $this->deny('Punch body must be JSON.', 422, 'VALIDATION_FAILED');
        }
        $foreignBody = $this->rejectBodyScope($scope, $input);
        if ($foreignBody) {
            return $foreignBody;
        }
        if (isset($input['hrms_employee_id']) || isset($input['attendance_user_id']) || isset($input['employee_id'])) {
            return $this->deny('Client-selected employee identity is not accepted. Recognition is server-side only.', 422, 'CLIENT_IDENTITY_REJECTED');
        }
        if (($input['consent_confirmed'] ?? null) !== true) {
            return $this->deny('Employee biometric consent must be confirmed.', 422, 'CONSENT_REQUIRED');
        }
        $legacyAction = strtolower(trim((string) ($input['punch_type'] ?? '')));
        if (!in_array($legacyAction, array('', 'punch', 'auto', 'check_in', 'check_out'), true)) {
            return $this->deny('punch_type can be omitted, null, punch, auto, check_in or check_out.', 422, 'VALIDATION_FAILED');
        }
        $action = 'punch'; // External caller never decides the derived direction.
        $captureTime = $input['recognition_time'] ?? '';
        if (!is_string($captureTime)) {
            return $this->deny('recognition_time must be a timestamp string.', 422, 'VALIDATION_FAILED');
        }
        $eventId = trim((string) ($input['client_event_id'] ?? ''));
        if ($eventId === '' || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $eventId)) {
            return $this->deny('Provide a unique client_event_id (8–120 characters).', 422, 'VALIDATION_FAILED');
        }
        $descriptorError = $this->rejectNonDescriptorFaceProbe($input);
        if ($descriptorError) {
            return $descriptorError;
        }
        $deviceUid = (string) ($scope['punch_device_uid'] ?? '');
        if ($deviceUid === '') {
            return $this->deny('Punch device is not configured for this API token.', 503, 'PUNCH_DEVICE_UNCONFIGURED');
        }
        try {
            $recognition = (new AttendanceFaceTestService())->verify(
                (string) $scope['brand_id'],
                (string) $scope['branch_id'],
                $input['descriptor']
            );
            if (empty($recognition['matched'])) {
                return $this->deny('No unambiguous employee match was found. Attendance was not saved.', 422, 'FACE_NOT_MATCHED');
            }
            if ((string) ($recognition['branch_id'] ?? '') !== (string) $scope['branch_id']) {
                return $this->deny('Matched employee is outside this API token scope.', 403, 'OUT_OF_SCOPE');
            }
            $recorded = (new AttendanceFacePunchService())->record(
                (string) $scope['brand_id'],
                (string) $scope['branch_id'],
                0,
                $action,
                $recognition,
                $eventId,
                $deviceUid,
                $captureTime
            );
            $labels = $this->scopeLabels($scope);
            return $this->hrmsJsonSuccess(array(
                'matched' => true,
                'hrms_employee_id' => (int) $recognition['hrms_employee_id'],
                'attendance_user_id' => (int) $recognition['attendance_user_id'],
                'employee_code' => (string) ($recognition['employee_code'] ?? ''),
                'employee_name' => (string) ($recognition['employee_name'] ?? ''),
                'brand_id' => $labels['brand_id'],
                'brand_name' => $labels['brand_name'],
                'branch_id' => $labels['branch_id'],
                'branch_name' => $labels['branch_name'],
                'punch' => $recorded,
            ), (string) ($recorded['message'] ?? 'Attendance saved.'));
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'PUNCH_REJECTED');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance punch: ' . get_class($e));
            return $this->deny('Attendance could not be saved.', 503, 'PUNCH_FAILED');
        }
    }

    public function punchesBulk()
    {
        $scope = $this->scope('attendance.punch.bulk');
        if (!is_array($scope)) {
            return $scope;
        }
        $config = config(AttendanceExternalApi::class);
        $maxBody = 1048576;
        if ($config instanceof AttendanceExternalApi && isset($config->offlineBulk) && is_array($config->offlineBulk)) {
            $maxBody = max(1024, (int) ($config->offlineBulk['max_body_bytes'] ?? 1048576));
        }
        if (strlen((string) $this->request->getBody()) > $maxBody) {
            return $this->deny('Bulk attendance request is too large.', 413, 'REQUEST_TOO_LARGE');
        }
        $contentType = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        if (strpos($contentType, 'multipart/form-data') !== false) {
            return $this->deny('Bulk attendance accepts a JSON batch. File uploads are not accepted.', 422, 'JSON_REQUIRED');
        }
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            return $this->deny('Bulk attendance body must be JSON.', 422, 'VALIDATION_FAILED');
        }
        $keyId = trim((string) ($scope['offline_signing_key_id'] ?? ''));
        $signingKey = $keyId !== '' ? AttendanceOfflineSigningKeyStore::load($keyId) : '';
        if ($signingKey === '') {
            return $this->deny('Offline signing key is not configured for this API token.', 503, 'SIGNING_KEY_UNCONFIGURED');
        }
        try {
            $processed = (new AttendanceOfflinePunchService())->submit($scope, $input, $signingKey);
            return $this->hrmsJsonSuccess($processed, 'Offline attendance batch processed.');
        } catch (AttendanceOfflineBatchException $e) {
            return $this->deny($e->getMessage(), $e->statusCode(), $e->errorCode());
        } catch (\Throwable $e) {
            log_message('error', 'Offline attendance batch: ' . get_class($e));
            return $this->deny('Offline attendance could not be processed.', 503, 'BULK_PUNCH_FAILED');
        }
    }

    /** Notification after the trusted writer has committed its raw inserts. */
    public function processPunches()
    {
        if (strlen((string) $this->request->getBody()) > 4096) {
            return $this->deny('Processing notification is too large.', 413, 'REQUEST_TOO_LARGE');
        }
        $contentType = strtolower(trim(explode(';', (string) $this->request->getHeaderLine('Content-Type'), 2)[0]));
        if ($contentType !== 'application/json') {
            return $this->deny('Use a JSON processing notification.', 422, 'JSON_REQUIRED');
        }
        try { $input = $this->request->getJSON(true); } catch (\Throwable $e) { $input = null; }
        if (!is_array($input) || array_diff(array_keys($input), array('brand_id', 'branch_id', 'limit'))) {
            return $this->deny('Send only brand_id, branch_id and optional limit.', 422, 'VALIDATION_FAILED');
        }
        $scope = $this->scope('attendance.punch.bulk');
        if (!is_array($scope)) { return $scope; }
        $limit = array_key_exists('limit', $input) ? $input['limit'] : 100;
        if (!is_int($limit) || $limit < 1 || $limit > 500) {
            return $this->deny('limit must be an integer from 1 to 500.', 422, 'VALIDATION_FAILED');
        }
        try {
            $result = (new \App\Services\HRMS\Attendance\AttendancePendingPunchProcessor())
                ->process($limit, (string) $scope['brand_id'], (string) $scope['branch_id']);
            $result['complete'] = empty($result['remaining']) && empty($result['failed']);
            // Do not expose detailed internal event identifiers or exception text.
            unset($result['errors']);
            return $this->hrmsJsonSuccess($result, $result['complete']
                ? 'Pending punches processed. Review skipped or protected records separately.'
                : 'Processing incomplete. Retry the same notification; do not insert the punches again.');
        } catch (\Throwable $e) {
            log_message('error', 'Attendance processing notification: ' . $e->getMessage());
            return $this->deny('Pending punches could not be processed. Retry the notification.', 503, 'PUNCH_PROCESSING_UNAVAILABLE');
        }
    }

    public function records()
    {
        $scope = $this->scope('attendance.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $from = trim((string) ($this->request->getGet('from') ?: ''));
        $to = trim((string) ($this->request->getGet('to') ?: ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return $this->deny('from and to are required as YYYY-MM-DD.', 422, 'VALIDATION_FAILED');
        }
        if ($from > $to) {
            return $this->deny('from must be on or before to.', 422, 'VALIDATION_FAILED');
        }
        $start = strtotime($from . ' 00:00:00');
        $end = strtotime($to . ' 00:00:00');
        if ($start === false || $end === false || (($end - $start) / 86400) > 31) {
            return $this->deny('Date range cannot exceed 31 days.', 422, 'DATE_RANGE_TOO_LARGE');
        }
        $page = max(1, (int) ($this->request->getGet('page') ?: 1));
        $limit = (int) ($this->request->getGet('limit') ?: 50);
        if ($limit < 1) {
            $limit = 50;
        }
        if ($limit > 100) {
            $limit = 100;
        }
        $offset = ($page - 1) * $limit;
        $employeeId = (int) ($this->request->getGet('employee_id') ?: 0);
        if ($employeeId > 0 && !$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $db = HRMS_Database::ci();
            $where = 'da.brand_id = ? AND u.branch_id = ? AND da.attendance_date >= ? AND da.attendance_date <= ?';
            $params = array($scope['brand_id'], $scope['branch_id'], $from, $to);
            if ($employeeId > 0) {
                $where .= ' AND u.id = ?';
                $params[] = $employeeId;
            }
            $count = $db->query(
                'SELECT COUNT(*) AS total
                   FROM hrms_daily_attendance da
                   INNER JOIN hrms_users u ON u.id = da.user_id AND u.brand_id = da.brand_id
                  WHERE ' . $where,
                $params
            )->getRowArray();
            $rows = $db->query(
                'SELECT u.id AS hrms_employee_id, u.employee_code, u.display_name, u.branch_id,
                        da.attendance_date, da.check_in_at, da.check_out_at, da.work_minutes, da.status, da.source
                   FROM hrms_daily_attendance da
                   INNER JOIN hrms_users u ON u.id = da.user_id AND u.brand_id = da.brand_id
                  WHERE ' . $where . '
                  ORDER BY da.attendance_date DESC, u.id ASC
                  LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
                $params
            )->getResultArray();
            $labels = $this->scopeLabels($scope);
            $records = array();
            foreach ($rows as $row) {
                $records[] = array(
                    'record_type' => 'daily_summary',
                    'hrms_employee_id' => (int) $row['hrms_employee_id'],
                    'employee_code' => (string) $row['employee_code'],
                    'name' => (string) ($row['display_name'] ?? ''),
                    'branch_id' => (string) $row['branch_id'],
                    'branch_name' => $labels['branch_name'],
                    'attendance_date' => (string) $row['attendance_date'],
                    'check_in_at' => $row['check_in_at'],
                    'check_out_at' => $row['check_out_at'],
                    'work_minutes' => $row['work_minutes'] === null ? null : (int) $row['work_minutes'],
                    'status' => $row['status'],
                    'source' => $row['source'],
                );
            }
            return $this->hrmsJsonSuccess(array(
                'brand_id' => $labels['brand_id'],
                'brand_name' => $labels['brand_name'],
                'branch_id' => $labels['branch_id'],
                'branch_name' => $labels['branch_name'],
                'record_type' => 'daily_summary',
                'note' => 'These are calculated HRMS Daily Attendance rows. Raw punch events are not included and missing days are not fabricated.',
                'from' => $from,
                'to' => $to,
                'total' => (int) ($count['total'] ?? 0),
                'page' => $page,
                'limit' => $limit,
                'records' => $records,
            ), 'Attendance records loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance records: ' . get_class($e));
            return $this->deny('Unable to load attendance records.', 503, 'RECORDS_UNAVAILABLE');
        }
    }

    public function photo($employeeId = 0)
    {
        $scope = $this->scope('employees.photo.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $path = (new AttendanceEmployeeRegistry())->photoPath((string) $scope['brand_id'], $employeeId);
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 404, 'PHOTO_NOT_FOUND');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance photo: ' . get_class($e));
            return $this->deny('Profile photograph is not available.', 404, 'PHOTO_NOT_FOUND');
        }
        if ($path !== '' && is_file($path)) {
            $this->auditImageRead($scope, $employeeId, 'profile_photo', 0);
        }
        return $this->streamProtectedImage($path, array('image/jpeg', 'image/png', 'image/webp'), 'PHOTO_NOT_FOUND', 'No managed profile photograph is available.');
    }

    public function face($employeeId = 0)
    {
        $scope = $this->scope('face.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        return $this->hrmsJsonSuccess($this->safeFaceMetadata((string) $scope['brand_id'], $employeeId, false), 'Face enrollment status loaded.');
    }

    public function faceImages($employeeId = 0)
    {
        $scope = $this->scope('face.images.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        $this->auditImageRead($scope, $employeeId, 'face_image_metadata', 0);
        return $this->hrmsJsonSuccess($this->safeFaceMetadata((string) $scope['brand_id'], $employeeId, true), 'Face image metadata loaded.');
    }

    public function faceImage($employeeId = 0, $sampleIndex = 0)
    {
        $scope = $this->scope('face.images.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $employeeId = (int) $employeeId;
        $sampleIndex = (int) $sampleIndex;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $requestedEnrollment = (int) ($this->request->getGet('enrollment') ?: 0);
            $path = (new AttendanceFaceEnrollment())->faceImagePath(
                (string) $scope['brand_id'],
                $employeeId,
                $sampleIndex,
                $requestedEnrollment
            );
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'VALIDATION_FAILED');
        } catch (\Throwable $e) {
            log_message('error', 'External face image: ' . get_class($e));
            return $this->deny('Enrollment photograph is not available.', 404, 'FACE_IMAGE_NOT_FOUND');
        }
        if ($path === '' || !is_file($path)) {
            return $this->deny('No enrollment photograph is available for that sample.', 404, 'FACE_IMAGE_NOT_FOUND');
        }
        try {
            $bytes = AttendanceJpegStorage::fittedJpegBytes($path);
        } catch (\Throwable $e) {
            log_message('error', 'External face image resize: ' . get_class($e));
            return $this->deny('Enrollment photograph is not available.', 503, 'FACE_IMAGE_UNAVAILABLE');
        }
        $this->auditImageRead($scope, $employeeId, 'face_image', $sampleIndex);
        return $this->response
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Content-Length', (string) strlen($bytes))
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline')
            ->setBody($bytes);
    }

    public function revokeFace($employeeId = 0)
    {
        $scope = $this->scope('face.revoke');
        if (!is_array($scope)) {
            return $scope;
        }
        $employeeId = (int) $employeeId;
        if (!$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        $input = $this->request->getJSON(true);
        if (!is_array($input)) {
            return $this->deny('Revocation body must be JSON.', 422, 'VALIDATION_FAILED');
        }
        $foreignBody = $this->rejectBodyScope($scope, $input);
        if ($foreignBody) {
            return $foreignBody;
        }
        if (($input['confirm'] ?? null) !== true) {
            return $this->deny('Confirm the revocation before submitting.', 422, 'CONFIRMATION_REQUIRED');
        }
        try {
            $result = (new AttendanceFaceEnrollment())->revoke(
                (string) $scope['brand_id'],
                $employeeId,
                0,
                (string) ($input['reason'] ?? '')
            );
            unset($result['images']);
            return $this->hrmsJsonSuccess($result, 'Biometric enrollment revoked.');
        } catch (DomainException $e) {
            return $this->deny($e->getMessage(), 422, 'REVOCATION_REJECTED');
        } catch (\Throwable $e) {
            log_message('error', 'External face revoke: ' . get_class($e));
            return $this->deny('Face enrollment could not be revoked.', 503, 'REVOCATION_FAILED');
        }
    }

    public function punches()
    {
        $scope = $this->scope('attendance.punches.read');
        if (!is_array($scope)) {
            return $scope;
        }
        $foreign = $this->rejectForeignScope($scope);
        if ($foreign) {
            return $foreign;
        }
        $from = trim((string) ($this->request->getGet('from') ?: ''));
        $to = trim((string) ($this->request->getGet('to') ?: ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return $this->deny('from and to are required as YYYY-MM-DD.', 422, 'VALIDATION_FAILED');
        }
        if ($from > $to) {
            return $this->deny('from must be on or before to.', 422, 'VALIDATION_FAILED');
        }
        $start = strtotime($from . ' 00:00:00');
        $end = strtotime($to . ' 00:00:00');
        if ($start === false || $end === false || (($end - $start) / 86400) > 31) {
            return $this->deny('Date range cannot exceed 31 days.', 422, 'DATE_RANGE_TOO_LARGE');
        }
        $eventType = strtolower(trim((string) ($this->request->getGet('event_type') ?: '')));
        if ($eventType !== '' && !in_array($eventType, array('check_in', 'check_out'), true)) {
            return $this->deny('event_type must be check_in or check_out.', 422, 'VALIDATION_FAILED');
        }
        $deviceUid = trim((string) ($this->request->getGet('device_id') ?: ''));
        if ($deviceUid !== '' && !preg_match('/^[A-Za-z0-9._:-]{1,120}$/D', $deviceUid)) {
            return $this->deny('device_id is not valid.', 422, 'VALIDATION_FAILED');
        }
        $page = max(1, (int) ($this->request->getGet('page') ?: 1));
        $limit = (int) ($this->request->getGet('limit') ?: 50);
        if ($limit < 1) {
            $limit = 50;
        }
        if ($limit > 100) {
            $limit = 100;
        }
        $offset = ($page - 1) * $limit;
        $employeeId = (int) ($this->request->getGet('employee_id') ?: 0);
        if ($employeeId > 0 && !$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], $employeeId)) {
            return $this->deny('Employee was not found in the authorized attendance scope.', 404, 'EMPLOYEE_NOT_IN_SCOPE');
        }
        try {
            $where = array('e.brand_id = ?', 'e.branch_id = ?', 'e.event_date >= ?', 'e.event_date <= ?');
            $params = array($scope['brand_id'], $scope['branch_id'], $from, $to);
            if ($eventType !== '') {
                $where[] = 'e.event_type = ?';
                $params[] = $eventType;
            }
            if ($deviceUid !== '') {
                $where[] = 'e.device_uid = ?';
                $params[] = $deviceUid;
            }
            if ($employeeId > 0) {
                $where[] = 'u.hrms_employee_id = ?';
                $params[] = $employeeId;
            }
            $whereSql = implode(' AND ', $where);
            $db = Attendance_Database::ci();
            $count = $db->query(
                'SELECT COUNT(*) AS total FROM attendance_events e JOIN users u ON u.id = e.user_id WHERE ' . $whereSql,
                $params
            )->getRowArray();
            $rows = $db->query(
                'SELECT e.id, e.event_type, e.event_at, e.event_date, e.device_uid, e.hrms_import_status,
                        u.hrms_employee_id, u.employee_code, u.display_name
                   FROM attendance_events e
                   JOIN users u ON u.id = e.user_id
                  WHERE ' . $whereSql . '
                  ORDER BY e.event_at DESC, e.id DESC
                  LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
                $params
            )->getResultArray();
            $punches = array();
            foreach ($rows as $row) {
                if ((int) $row['hrms_employee_id'] > 0 && !$this->employeeInScope((string) $scope['brand_id'], (string) $scope['branch_id'], (int) $row['hrms_employee_id'])) {
                    continue;
                }
                $punches[] = array(
                    'record_type' => 'punch_event',
                    'event_id' => (int) $row['id'],
                    'event_type' => (string) $row['event_type'],
                    'event_at' => (string) $row['event_at'],
                    'event_date' => (string) $row['event_date'],
                    'device_uid' => (string) $row['device_uid'],
                    'hrms_employee_id' => (int) $row['hrms_employee_id'],
                    'employee_code' => (string) $row['employee_code'],
                    'employee_name' => (string) ($row['display_name'] ?? ''),
                    'hrms_import_status' => (string) ($row['hrms_import_status'] ?? ''),
                );
            }
            $labels = $this->scopeLabels($scope);
            return $this->hrmsJsonSuccess(array(
                'brand_id' => $labels['brand_id'],
                'brand_name' => $labels['brand_name'],
                'branch_id' => $labels['branch_id'],
                'branch_name' => $labels['branch_name'],
                'record_type' => 'punch_event',
                'note' => 'These are raw Attendance punch events. They are not calculated Daily Attendance summaries.',
                'from' => $from,
                'to' => $to,
                'total' => (int) ($count['total'] ?? 0),
                'page' => $page,
                'limit' => $limit,
                'punches' => $punches,
            ), 'Attendance punch history loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'External attendance punches: ' . get_class($e));
            return $this->deny('Unable to load punch history.', 503, 'PUNCHES_UNAVAILABLE');
        }
    }

    /** @param array<string,mixed> $scope */
    private function auditImageRead(array $scope, int $employeeId, string $action, int $sampleIndex): void
    {
        log_message('info', 'External attendance image access token_id=' . (string) ($scope['id'] ?? '')
            . ' action=' . $action
            . ' employee=' . $employeeId
            . ' sample=' . $sampleIndex);
    }

    /** @return array<string,mixed> */
    private function safeFaceMetadata(string $brand, int $employeeId, bool $includeSamples): array
    {
        try {
            $meta = (new AttendanceFaceEnrollment())->metadata($brand, $employeeId);
        } catch (DomainException $e) {
            return array(
                'hrms_employee_id' => $employeeId,
                'face_enrolled' => false,
                'enrollment_id' => null,
                'sample_count' => 0,
                'enrolled_at' => null,
                'enrollment_status' => 'not_enrolled',
                'samples' => array(),
                'note' => $e->getMessage(),
            );
        }
        $samples = array();
        if ($includeSamples) {
            $image = $this->publishedFaceSample((array) ($meta['images'] ?? array()));
            if ($image !== null) {
                $samples[] = array(
                    'sample_index' => (int) $image['sample_index'],
                    'mime_type' => 'image/jpeg',
                    'width' => AttendanceJpegStorage::PUBLISHED_WIDTH,
                    'height' => AttendanceJpegStorage::PUBLISHED_HEIGHT,
                    'byte_size' => (int) ($image['byte_size'] ?? 0),
                );
            }
        }
        return array(
            'hrms_employee_id' => $employeeId,
            'face_enrolled' => !empty($meta['face_enrolled']),
            'enrollment_id' => $meta['enrollment_id'] ?? null,
            'sample_count' => (int) ($meta['sample_count'] ?? 0),
            'enrolled_at' => $meta['enrolled_at'] ?? null,
            'enrollment_status' => (string) ($meta['enrollment_status'] ?? 'not_enrolled'),
            'samples' => $samples,
        );
    }

    /** @param array<int,string> $allowedMimes */
    private function streamProtectedImage(string $path, array $allowedMimes, string $errorCode, string $message)
    {
        if ($path === '' || !is_file($path)) {
            return $this->deny($message, 404, $errorCode);
        }
        $info = @getimagesize($path);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        if (!in_array($mime, $allowedMimes, true)) {
            return $this->deny($message, 404, $errorCode);
        }
        $bytes = @file_get_contents($path);
        if (!is_string($bytes) || $bytes === '') {
            return $this->deny($message, 404, $errorCode);
        }
        if ($mime === 'image/jpeg' && substr($bytes, 0, 3) !== "\xFF\xD8\xFF") {
            return $this->deny($message, 404, $errorCode);
        }
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) strlen($bytes))
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline')
            ->setBody($bytes);
    }

    private function employeeInScope(string $brand, string $branch, int $employeeId): bool
    {
        if ($employeeId <= 0) {
            return false;
        }
        $row = HRMS_Database::ci()->query(
            'SELECT id FROM hrms_users WHERE id = ? AND brand_id = ? AND branch_id = ? LIMIT 1',
            array($employeeId, $brand, $branch)
        )->getRowArray();
        return (bool) $row;
    }

    /**
     * Verify/punch accept a 128-float descriptor only.
     * Image fields or missing/invalid descriptors are rejected with DESCRIPTOR_REQUIRED.
     *
     * @param array<string,mixed> $input
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    private function rejectNonDescriptorFaceProbe(array $input)
    {
        foreach (array('image', 'image_base64', 'face_image', 'photo') as $imageKey) {
            if (!array_key_exists($imageKey, $input)) {
                continue;
            }
            $value = $input[$imageKey];
            if ($value === null || $value === '') {
                continue;
            }
            return $this->deny(
                'Image payloads are not accepted. Send a 128-value face descriptor only.',
                422,
                'DESCRIPTOR_REQUIRED'
            );
        }

        if (!isset($input['descriptor']) || !is_array($input['descriptor'])) {
            return $this->deny(
                'Provide a 128-value face descriptor. Image-only verification is not supported.',
                422,
                'DESCRIPTOR_REQUIRED'
            );
        }
        if (count($input['descriptor']) !== 128) {
            return $this->deny('Face descriptor must contain exactly 128 numeric values.', 422, 'VALIDATION_FAILED');
        }
        return null;
    }

    /**
     * Normalize form fields and actual HTTP uploads into the existing enrollment
     * contract. No file paths or client-provided filenames are used for storage.
     * A supplied upload wins over the optional Base64 image for that sample.
     */
    private function multipartEnrollmentInput(): array
    {
        $input = $this->request->getPost();
        if (!is_array($input)) {
            throw new DomainException('Enrollment form data is missing.');
        }
        foreach (array('consent_confirmed', 'replace') as $key) {
            if (array_key_exists($key, $input)) {
                $value = $input[$key];
                if ($value === 'true' || $value === '1' || $value === true) {
                    $input[$key] = true;
                } elseif ($value === 'false' || $value === '0' || $value === false) {
                    $input[$key] = false;
                } else {
                    throw new DomainException($key . ' must be true or false.');
                }
            }
        }
        // Do not read or decode uploads before explicit biometric consent.
        if (($input['consent_confirmed'] ?? null) !== true) {
            return $input;
        }

        if (array_key_exists('samples', $input)) {
            // Legacy three-sample clients can use samples[0][descriptor],
            // samples[0][image_file], etc. (or a JSON samples text field).
            $samples = $input['samples'];
            if (is_string($samples)) {
                $samples = json_decode($samples, true);
            }
            if (!is_array($samples) || (count($samples) !== 1 && count($samples) !== 3)
                || array_keys($samples) !== range(0, count($samples) - 1)) {
                throw new DomainException('Provide one enrollment photograph or three indexed legacy samples.');
            }
            $flatUpload = $this->request->getFile('image_file');
            if (array_key_exists('descriptor', $input) || array_key_exists('image', $input)
                || ($flatUpload !== null && $flatUpload->getError() !== UPLOAD_ERR_NO_FILE)) {
                throw new DomainException('Use either top-level enrollment fields or indexed samples, not both.');
            }
            foreach ($samples as $index => $sample) {
                if (!is_array($sample)) {
                    throw new DomainException('Each enrollment sample must be an object.');
                }
                $samples[$index] = $this->multipartEnrollmentSample($sample, 'samples.' . $index . '.image_file');
            }
        } else {
            $samples = array($this->multipartEnrollmentSample($input, 'image_file'));
        }
        $input['samples'] = $samples;
        return $input;
    }

    private function multipartEnrollmentSample(array $sample, string $field): array
    {
        $descriptor = $sample['descriptor'] ?? null;
        if (is_string($descriptor)) {
            $descriptor = json_decode($descriptor, true);
        }
        $image = $sample['image'] ?? null;
        $file = $this->request->getFile($field);
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            // Reject failed uploads even if a Base64 fallback was also sent.
            if (!$file->isValid() || $file->hasMoved()) {
                throw new DomainException('The enrollment image upload failed. Upload the JPEG again.');
            }
            // Same decoded byte limit used by AttendanceFaceEnrollment::enroll().
            $maxBytes = 900000;
            $size = (int) $file->getSize();
            if ($size <= 0 || $size > $maxBytes) {
                throw new DomainException('Each enrollment JPEG must be at most 900000 bytes.');
            }
            $bytes = @file_get_contents($file->getTempName(), false, null, 0, $maxBytes + 1);
            if (!is_string($bytes) || strlen($bytes) !== $size || strlen($bytes) > $maxBytes) {
                throw new DomainException('The uploaded enrollment image could not be read.');
            }
            $info = @getimagesizefromstring($bytes);
            if (substr($bytes, 0, 3) !== "\xFF\xD8\xFF" || !is_array($info)
                || ($info[2] ?? null) !== IMAGETYPE_JPEG) {
                throw new DomainException('The uploaded enrollment image must be a valid JPEG.');
            }
            if ($info[0] < 64 || $info[1] < 64 || $info[0] > 4000 || $info[1] > 4000) {
                throw new DomainException('Enrollment photographs must be between 64x64 and 4000x4000 pixels.');
            }
            // Internal transport only; the external client never needs Base64.
            $image = 'data:image/jpeg;base64,' . base64_encode($bytes);
        }
        if (!is_string($image) || trim($image) === '') {
            throw new DomainException('Each sample requires a JPEG image_file upload or a JPEG base64 image.');
        }
        return array('descriptor' => $descriptor, 'image' => $image);
    }

    /** @param array<string,mixed> $input */
    private function assertEnrollmentSamples(array $input): void
    {
        $samples = $input['samples'] ?? null;
        if (!is_array($samples) || (count($samples) !== 1 && count($samples) !== 3)) {
            throw new DomainException('Provide one enrollment photograph. A legacy client may send three consistent samples.');
        }
        $seen = array();
        $legacy = count($samples) === 3;
        foreach ($samples as $sample) {
            if (!is_array($sample) || !isset($sample['descriptor']) || !is_array($sample['descriptor'])) {
                throw new DomainException('Each sample must include a descriptor and a JPEG image.');
            }
            if (count($sample['descriptor']) !== 128) {
                throw new DomainException('Each descriptor must contain 128 numeric values.');
            }
            $normalized = array();
            foreach ($sample['descriptor'] as $value) {
                if (!is_int($value) && !is_float($value) && !is_numeric($value)) {
                    throw new DomainException('Descriptor values must be finite numbers.');
                }
                $number = (float) $value;
                if (!is_finite($number)) {
                    throw new DomainException('Descriptor values must be finite numbers.');
                }
                $normalized[] = round($number, 6);
            }
            $fingerprint = hash('sha256', json_encode($normalized));
            if ($legacy && isset($seen[$fingerprint])) {
                throw new DomainException('Legacy enrollment samples must be independent captures, not repeated descriptors.');
            }
            $seen[$fingerprint] = true;
            $image = $sample['image'] ?? null;
            if (!is_string($image)) {
                throw new DomainException('Each sample must include a JPEG data URL.');
            }
            if (preg_match('/^[A-Za-z]:[\\\\\\/]|^\\\\\\\\|file:\\/\\//', $image) || strpos($image, ':\\') !== false) {
                throw new DomainException('Image file paths are not accepted. Send a JPEG base64 data URL.');
            }
            if (!preg_match('#^data:image/jpeg;base64,[A-Za-z0-9+/=\r\n]+$#', $image)) {
                throw new DomainException('Each image must be a JPEG base64 data URL.');
            }
            if (strlen($image) > 2500000) {
                throw new DomainException('Each enrollment image must be 2 MB or smaller.');
            }
        }
    }
}

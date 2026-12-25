<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSSelfAttendanceModel;

/**
 * Employee-owned mobile/WFH attendance endpoints.
 *
 * The target employee is always resolved from the authenticated HRMS context.
 * A posted employee/user id is never used as an authorization decision.
 * PHP 7.4 compatible.
 */
class HRMSSelfAttendanceApiController extends HRMSBaseController
{
    private const MAX_PHOTO_BYTES = 4194304;
    private const MIN_PHOTO_EDGE = 160;
    private const MAX_PHOTO_EDGE = 4096;

    protected HRMSSelfAttendanceModel $selfAttendanceModel;

    public function __construct()
    {
        parent::__construct();
        $this->selfAttendanceModel = new HRMSSelfAttendanceModel();
    }

    public function context()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $data = $this->selfAttendanceModel->getContext(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                date('Y-m-d')
            );

            return $this->hrmsJsonSuccess(
                $this->publicAttendanceContext($data),
                'Self attendance context loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS self attendance context failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load self attendance.', 500);
        }
    }

    public function punch()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();
        $storedPhoto = array();

        $this->hrmsDiagBegin('SC', 'auth');

        try {
            $this->hrmsDiagMark('attendance-profile');
            $context = $this->selfAttendanceModel->getContext($brandId, $userId, date('Y-m-d'));
            if (empty($context['tables_ready'])) {
                return $this->hrmsJsonError(
                    (string) ($context['message'] ?? 'Location attendance is not installed.'),
                    409,
                    array(),
                    $this->hrmsDiagBlock()
                );
            }
            if (empty($context['eligible'])) {
                return $this->hrmsJsonError(
                    (string) ($context['message'] ?? 'This attendance method is not assigned to your profile.'),
                    403,
                    array(),
                    $this->hrmsDiagBlock()
                );
            }

            $action = strtolower(trim((string) ($this->request->getPost('action') ?? '')));
            $photoRequiredKey = $action === 'check_out'
                ? 'check_out_photo_required'
                : 'check_in_photo_required';
            $photoRequired = !empty($context['policy'][$photoRequiredKey]) || !empty($context['policy']['face_required']);

            if (!empty($context['policy']['face_required']) && empty($context['face']['face_enrolled'])) {
                return $this->hrmsJsonError(
                    'Face enrollment is required before self attendance. Contact HR to enroll your face.',
                    422,
                    array(),
                    $this->hrmsDiagBlock()
                );
            }

            $photoFile = $this->request->getFile('live_photo');
            if ($photoRequired || (is_object($photoFile) && $photoFile->getName() !== '')) {
                $this->hrmsDiagMark('storage');
                $storedPhoto = $this->storeLivePhoto(
                    $photoFile,
                    $brandId,
                    $userId,
                    (int) ($context['employee']['factor_user_id'] ?? 0)
                );
                if (empty($storedPhoto['success'])) {
                    return $this->hrmsJsonError(
                        (string) ($storedPhoto['message'] ?? 'A valid live camera photo is required.'),
                        422,
                        array(),
                        $this->hrmsDiagBlock()
                    );
                }
            }

            $descriptorRaw = $this->request->getPost('face_descriptor');
            $faceDescriptor = array();
            if (is_string($descriptorRaw) && $descriptorRaw !== '') {
                $decoded = json_decode($descriptorRaw, true);
                if (is_array($decoded)) {
                    $faceDescriptor = $decoded;
                }
            } elseif (is_array($descriptorRaw)) {
                $faceDescriptor = $descriptorRaw;
            }

            $input = array(
                'action' => $action,
                'expected_last_event_id' => $this->request->getPost('expected_last_event_id'),
                'expected_attendance_date' => $this->request->getPost('expected_attendance_date'),
                'latitude' => $this->request->getPost('latitude'),
                'longitude' => $this->request->getPost('longitude'),
                'accuracy_meters' => $this->request->getPost('accuracy_meters'),
                'captured_at_device' => $this->request->getPost('captured_at_device'),
                'device_id' => $this->request->getPost('device_id'),
                'face_descriptor' => $faceDescriptor,
            );

            $this->hrmsDiagMark('event-write');
            $result = $this->selfAttendanceModel->recordPunch(
                $brandId,
                $userId,
                $input,
                $storedPhoto,
                array(
                    'ip_address' => (string) $this->request->getIPAddress(),
                    'user_agent' => (string) $this->request->getHeaderLine('User-Agent'),
                )
            );

            if (empty($result['success'])) {
                $this->removeStoredPhoto($storedPhoto);
                $errorKind = (string) ($result['error_kind'] ?? 'validation');
                $message = $this->clientAttendanceMessage($result, $errorKind);

                /*
                 * The model reports which write it failed on; map only known
                 * stage names so nothing from the exception text can leak.
                 */
                $this->hrmsDiagMark((string) ($result['stage'] ?? 'daily-write'));

                $diagnostic = $errorKind === 'internal'
                    ? $this->hrmsDiagBlock($this->hrmsDiagNewErrorId())
                    : $this->hrmsDiagBlock();

                return $this->hrmsJsonError(
                    $message,
                    $errorKind === 'internal' ? 500 : 422,
                    array(),
                    $diagnostic
                );
            }

            $this->hrmsDiagMark('commit');

            $resultData = is_array($result['data'] ?? null) ? $result['data'] : array();
            if (is_array($resultData['context'] ?? null)) {
                $resultData['context'] = $this->publicAttendanceContext($resultData['context']);
            }

            return $this->hrmsJsonSuccess($resultData, (string) ($result['message'] ?? 'Attendance saved.'));
        } catch (\Throwable $e) {
            $this->removeStoredPhoto($storedPhoto);
            $diagnostic = $this->hrmsDiagFail('HRMS self attendance punch failed', $e);

            return $this->hrmsJsonError(
                'Attendance evidence could not be saved. Please contact HR/admin.',
                500,
                array(),
                $diagnostic
            );
        }
    }

    public function evidencePhoto($eventId = 0)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $viewerId = $this->getHrmsUserId();
            $event = $this->selfAttendanceModel->getEvidenceRecord($brandId, (int) $eventId);

            if (empty($event)) {
                return $this->response->setStatusCode(404)->setBody('Attendance evidence was not found.');
            }

            $context = $this->getHrmsContext();
            $canViewAll = $this->hasAnyHrmsPermission(array(
                    'attendance.manage',
                    'users.manage',
                ));
            $canReviewScoped = $this->hasHrmsPermission('attendance.review')
                && (
                    (int) ($event['reporting_manager_user_id'] ?? 0) === $viewerId
                    || (
                        (int) ($context['department_id'] ?? 0) > 0
                        && (int) ($context['department_id'] ?? 0) === (int) ($event['department_id'] ?? 0)
                    )
                );
            $canView = (int) ($event['user_id'] ?? 0) === $viewerId
                || $canViewAll
                || $canReviewScoped;

            if (!$canView) {
                return $this->response->setStatusCode(403)->setBody('Attendance evidence access denied.');
            }

            $relativePath = ltrim(str_replace('\\', '/', (string) ($event['live_photo_path'] ?? '')), '/');
            $storage = new \App\Services\HRMS\HRMSStorageService();
            $realPath = '';
            if (
                strpos($relativePath, 'files/users/') === 0
                || strpos($relativePath, 'users/') === 0
            ) {
                $realPath = $storage->resolveExistingFile($relativePath);
            } elseif (strpos($relativePath, 'attendance_evidence/') === 0) {
                // Backward-compatible read path for evidence created before files/users storage.
                $legacy = rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR . 'uploads'
                    . DIRECTORY_SEPARATOR . 'hrms'
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                $realPath = is_file($legacy) ? (string) realpath($legacy) : '';
            } else {
                return $this->response->setStatusCode(404)->setBody('Attendance evidence file was not found.');
            }

            if ($relativePath === '' || $realPath === '' || !is_file($realPath)) {
                return $this->response->setStatusCode(404)->setBody('Attendance evidence file was not found.');
            }

            $mimeType = (string) ($event['live_photo_mime'] ?? 'image/jpeg');
            if (!in_array($mimeType, array('image/jpeg', 'image/png', 'image/webp'), true)) {
                $mimeType = 'application/octet-stream';
            }

            return $this->response
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Content-Security-Policy', "default-src 'none'")
                ->setBody((string) file_get_contents($realPath));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attendance evidence photo failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody('Unable to load attendance evidence.');
        }
    }

    private function storeLivePhoto($file, $brandId, int $userId, int $factorUserId): array
    {
        if (!is_object($file) || !$file->isValid() || $file->hasMoved()) {
            return array('success' => false, 'message' => 'Capture a fresh live photo and try again.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_PHOTO_BYTES) {
            return array('success' => false, 'message' => 'The live photo must be smaller than 4 MB.');
        }

        $tempPath = (string) $file->getTempName();
        $imageInfo = $tempPath !== '' ? @getimagesize($tempPath) : false;
        if (!is_array($imageInfo)) {
            return array('success' => false, 'message' => 'The uploaded camera evidence is not a valid image.');
        }

        $width = (int) ($imageInfo[0] ?? 0);
        $height = (int) ($imageInfo[1] ?? 0);
        if (
            $width < self::MIN_PHOTO_EDGE
            || $height < self::MIN_PHOTO_EDGE
            || $width > self::MAX_PHOTO_EDGE
            || $height > self::MAX_PHOTO_EDGE
        ) {
            return array('success' => false, 'message' => 'Capture a clear photo between 160 and 4096 pixels per side.');
        }

        $mimeType = strtolower(trim((string) ($imageInfo['mime'] ?? '')));
        $extensionMap = array(
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        );
        if (!isset($extensionMap[$mimeType])) {
            return array('success' => false, 'message' => 'Only JPEG, PNG, or WebP live photos are accepted.');
        }

        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'A verified eFactor identity is required for attendance evidence storage.');
        }

        $year = date('Y');
        $month = date('m');
        $storage = new \App\Services\HRMS\HRMSStorageService();
        $storageKeyDir = $storage->employeeKey(
            $factorUserId,
            \App\Services\HRMS\HRMSStorageService::CAT_ATTENDANCE,
            'evidence/' . $year . '/' . $month
        );
        try {
            $absoluteDirectory = $storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'HRMS attendance evidence mkdir failed: ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine()
            );
            return array(
                'success' => false,
                'message' => 'Attendance evidence could not be saved. Please contact HR/admin.',
            );
        }

        $fileName = 'attendance-' . date('Ymd-His') . '-' . bin2hex(random_bytes(12))
            . '.' . $extensionMap[$mimeType];
        $file->move($absoluteDirectory, $fileName, false);
        $absolutePath = rtrim($absoluteDirectory, "\\/") . DIRECTORY_SEPARATOR . $fileName;

        if (!is_file($absolutePath)) {
            return array('success' => false, 'message' => 'Unable to store the live attendance photo.');
        }

        @chmod($absolutePath, 0640);

        return array(
            'success' => true,
            'path' => $storage->publicUrlPath($storageKeyDir . '/' . $fileName),
            'absolute_path' => $absolutePath,
            'original_name' => 'live-camera.' . $extensionMap[$mimeType],
            'mime_type' => $mimeType,
            'size_bytes' => (int) filesize($absolutePath),
            'sha256' => (string) hash_file('sha256', $absolutePath),
            'width' => $width,
            'height' => $height,
        );
    }

    private function resolvePublicStorageRoot(): string
    {
        return dirname((new \App\Services\HRMS\HRMSStorageService())->root());
    }

    private function protectEvidenceDirectory(string $absoluteDirectory): void
    {
        // .htaccess deny is created by HRMSStorageService::ensureDirectory for attendance/evidence.
        $path = rtrim($absoluteDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($path)) {
            return;
        }

        $rules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
        @file_put_contents($path, $rules, LOCK_EX);
        if (is_file($path)) {
            @chmod($path, 0644);
        }
    }

    private function publicAttendanceContext(array $context): array
    {
        if (is_array($context['employee'] ?? null)) {
            unset($context['employee']['factor_user_id']);
        }

        return $context;
    }

    private function removeStoredPhoto(array $photo): void
    {
        $path = (string) ($photo['absolute_path'] ?? '');
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    private function clientAttendanceMessage(array $result, string $errorKind): string
    {
        if ($errorKind === 'internal') {
            return 'Attendance evidence could not be saved. Please contact HR/admin.';
        }

        $message = trim((string) ($result['message'] ?? ''));
        if ($message === '') {
            return 'Unable to save attendance.';
        }

        $unsafePatterns = array(
            '/SQLSTATE/i',
            '/\b(INSERT|UPDATE|DELETE|SELECT)\s+/i',
            '/Unknown column/i',
            "/Table '.*' doesn't exist/i",
            '/mysqli_/i',
            '/\bPDO\b/i',
            '/stack trace/i',
        );

        foreach ($unsafePatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return 'Attendance evidence could not be saved. Please contact HR/admin.';
            }
        }

        return $message;
    }
}

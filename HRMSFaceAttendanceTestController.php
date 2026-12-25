<?php

declare(strict_types=1);

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Attendance\AttendanceFaceTestService;
use App\Services\HRMS\FactorOrganizationKey;
use Config\Attendance_Database;
use Config\HRMSFaceTest;
use DomainException;

/** Restricted administrative experiment. Not a production time clock or device API. */
class HRMSFaceAttendanceTestController extends HRMSBaseController
{
    private function access()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) return $login;
        if (!$this->hasAnyHrmsPermission(array(
            'attendance.face.enroll', 'attendance.settings.manage', '*'
        ))) return $this->hrmsJsonError('Face Attendance Test requires an HRMS attendance administrator.', 403);
        $brand = FactorOrganizationKey::id($this->getHrmsBrandId());
        $actor = (int) $this->getHrmsUserId();
        if ($brand === '' || $actor <= 0) return $this->hrmsJsonError('Authorized HRMS company and user are required.', 403);
        $context = $this->getHrmsContext();
        $branch = trim((string) ($context['branch_id'] ?? ''));
        if (in_array(strtolower($branch), array('', 'all', 'all branches', '*'), true)) $branch = '';
        if (!HRMSFaceTest::enabled()) return $this->hrmsJsonError('Face Attendance Test is disabled outside a local or staging environment.', 403);
        if ($branch === '') return $this->hrmsJsonError('Select one authorized branch before using Face Attendance Test.', 403);
        return array('brand' => $brand, 'branch' => $branch, 'actor' => $actor);
    }

    public function page()
    {
        $access = $this->access();
        if (!is_array($access)) return $access;
        return view('Hrms/pages/attendance/face-test');
    }

    public function health()
    {
        $access = $this->access();
        if (!is_array($access)) return $access;
        try {
            if (!Attendance_Database::enabled()) return $this->hrmsJsonError('Attendance database is disabled.', 503);
            $db = Attendance_Database::ci();
            foreach (array('users','face_data') as $table) {
                if (!$db->tableExists($table)) return $this->hrmsJsonError('Attendance DB is missing a required table.', 503);
            }
            return $this->hrmsJsonSuccess(array(
                'ready' => true, 'write_enabled' => false,
            ), 'Face Attendance Test is available.');
        } catch (\Throwable $e) {
            log_message('error','Face Attendance Test health: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Face test setup could not be checked. Ask the HRMS administrator.', 503);
        }
    }

    public function verify()
    {
        $access = $this->access();
        if (!is_array($access)) return $access;
        if (!$this->request->isAJAX()) return $this->hrmsJsonError('Invalid test request.', 403);
        if (strlen((string) $this->request->getBody()) > 16384) return $this->hrmsJsonError('Face test request is too large.', 413);
        if (!Attendance_Database::enabled()) return $this->hrmsJsonError('Attendance database is not enabled.', 503);
        try {
            $session = session();
            $now = time();
            $attempts = array_values(array_filter((array) $session->get('hrms_face_test_attempts'),
                static function ($timestamp) use ($now): bool { return is_numeric($timestamp) && (int) $timestamp >= $now - 60; }));
            if (count($attempts) >= 8) return $this->hrmsJsonError('Too many recognition attempts. Try again later.', 429);
            $attempts[] = $now;
            $session->set('hrms_face_test_attempts', $attempts);
            $input = $this->request->getJSON(true);
            if (!is_array($input) || !isset($input['descriptor']) || !is_array($input['descriptor'])
                || ($input['consent_for_test'] ?? null) !== true) {
                return $this->hrmsJsonError('Confirm the consenting test participant and capture exactly one face.', 422);
            }
            $punchType = (string) ($input['test_punch_type'] ?? '');
            if ($punchType !== '' && !in_array($punchType, array('check_in', 'check_out'), true)) {
                return $this->hrmsJsonError('Unsupported test punch type.', 422);
            }
            // Test-only comparison. Simulated punch metadata is returned but NEVER stored.
            $service = new AttendanceFaceTestService();
            $result = $service->verify($access['brand'], $access['branch'], $input['descriptor']);
            if ($punchType !== '' && !empty($result['matched'])) {
                $result['simulated_punch'] = array(
                    'event_type' => $punchType, 'saved' => false,
                    'status' => 'simulation_only',
                    'message' => 'Recognition comparison passed; no punch was recorded.'
                );
            }
            return $this->hrmsJsonSuccess($result,
                !empty($result['matched']) ? 'Test face match completed.' : 'No unambiguous employee match was found.');
        } catch (DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error','Face Attendance Test verify: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Recognition test failed. Check enrolled employees, encryption key and server logs.', 503);
        }
    }
}

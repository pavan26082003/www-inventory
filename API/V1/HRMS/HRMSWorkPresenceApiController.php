<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSWorkPresenceModel;
use Throwable;

/**
 * Work Presence APIs. Identity always comes from the authenticated HRMS context.
 * PHP 7.4 compatible.
 */
class HRMSWorkPresenceApiController extends HRMSBaseController
{
    /** @var HRMSWorkPresenceModel */
    protected $presenceModel;

    public function __construct()
    {
        parent::__construct();
        $this->presenceModel = new HRMSWorkPresenceModel();
    }

    public function policy()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $policy = $this->presenceModel->resolvePolicy(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->getHrmsContext()
            );
            $policy['endpoints'] = $this->presenceEndpoints();
            return $this->hrmsJsonSuccess($policy, (string) ($policy['message'] ?? 'Work Presence policy resolved.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS Work Presence policy failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to resolve Work Presence policy.', 500);
        }
    }

    public function status()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $userId = $this->getHrmsUserId();
            $policy = $this->presenceModel->resolvePolicy($brandId, $userId, $this->getHrmsContext());
            $snapshot = $this->presenceModel->presenceSnapshotForEmployee($brandId, $userId);
            return $this->hrmsJsonSuccess(array(
                'policy' => $policy,
                'presence' => $snapshot,
            ), 'Work Presence status loaded.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS Work Presence status failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load Work Presence status.', 500);
        }
    }

    public function stop()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $ended = $this->presenceModel->endOpenPresence($this->getHrmsBrandId(), $this->getHrmsUserId());
            return $this->hrmsJsonSuccess(array('ended' => $ended), $ended ? 'Work Presence ended.' : 'No open Work Presence session.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS Work Presence stop failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to end Work Presence.', 500);
        }
    }

    public function pause()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $paused = $this->presenceModel->pauseOpenPresence($this->getHrmsBrandId(), $this->getHrmsUserId());
            return $this->hrmsJsonSuccess(array('paused' => $paused), $paused ? 'Work Presence paused.' : 'No open Work Presence session.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS Work Presence pause failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to pause Work Presence.', 500);
        }
    }

    public function resume()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $session = $this->presenceModel->resumeOpenPresence($this->getHrmsBrandId(), $this->getHrmsUserId());
            return $this->hrmsJsonSuccess(array('session' => $session), !empty($session) ? 'Work Presence resumed.' : 'No open Work Presence session to resume.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS Work Presence resume failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to resume Work Presence.', 500);
        }
    }

    protected function presenceEndpoints(): array
    {
        return array(
            'policy' => site_url('hrms/admin/work-presence/policy'),
            'status' => site_url('hrms/admin/work-presence/status'),
            'stop' => site_url('hrms/admin/work-presence/stop'),
            'pause' => site_url('hrms/admin/work-presence/pause'),
            'resume' => site_url('hrms/admin/work-presence/resume'),
            'trackingAuthorize' => site_url('hrms/admin/tracking/authorize'),
            'trackingStart' => base_url('API/V1/Tracking/sessions.php?action=start'),
            'trackingStop' => base_url('API/V1/Tracking/sessions.php?action=stop'),
            'trackingPause' => base_url('API/V1/Tracking/sessions.php?action=pause'),
            'trackingResume' => base_url('API/V1/Tracking/sessions.php?action=resume'),
            'trackingLocation' => base_url('API/V1/Tracking/location.php'),
            'trackingBatch' => base_url('API/V1/Tracking/location.php?action=batch'),
            'trackingHeartbeat' => base_url('API/V1/Tracking/heartbeat.php'),
        );
    }
}

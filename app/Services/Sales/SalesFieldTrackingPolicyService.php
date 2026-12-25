<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Sales field-team stationary policy. Lives with Sales settings, not HRMS.
 * A notice is a location review item. It is not proof of misconduct.
 * PHP 7.4.
 */
class SalesFieldTrackingPolicyService
{
    const MIN_SAMPLES = 3;
    const MIN_GAP_SECONDS = 45;
    const GPS_OFFLINE_SECONDS = 180;

    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->ensureSchema();
    }

    public function defaults(): array
    {
        return array(
            'stationaryEnabled' => true,
            'warningAfterMinutes' => 10,
            'movementRadiusMeters' => 100,
            'maxAccuracyMeters' => 50,
            'repeatAlertMinutes' => 15,
            'notifyManager' => true,
            'excludeApprovedVisitsAndBreaks' => true,
        );
    }

    public function normalize(array $raw): array
    {
        $base = $this->defaults();
        $warn = (int) ($raw['warningAfterMinutes'] ?? $base['warningAfterMinutes']);
        if (!in_array($warn, array(5, 10, 15, 30), true)) {
            $warn = 10;
        }
        $repeat = (int) ($raw['repeatAlertMinutes'] ?? $base['repeatAlertMinutes']);
        if (!in_array($repeat, array(5, 10, 15, 30, 60), true)) {
            $repeat = 15;
        }
        $radius = (int) ($raw['movementRadiusMeters'] ?? $base['movementRadiusMeters']);
        if ($radius < 20) {
            $radius = 20;
        }
        if ($radius > 2000) {
            $radius = 2000;
        }
        $accuracy = (int) ($raw['maxAccuracyMeters'] ?? $base['maxAccuracyMeters']);
        if ($accuracy < 5) {
            $accuracy = 5;
        }
        if ($accuracy > 500) {
            $accuracy = 500;
        }

        return array(
            'stationaryEnabled' => !empty($raw['stationaryEnabled']),
            'warningAfterMinutes' => $warn,
            'movementRadiusMeters' => $radius,
            'maxAccuracyMeters' => $accuracy,
            'repeatAlertMinutes' => $repeat,
            'notifyManager' => !empty($raw['notifyManager']),
            'excludeApprovedVisitsAndBreaks' => !empty($raw['excludeApprovedVisitsAndBreaks']),
        );
    }

    public function policyFor(array $context): array
    {
        $policy = $this->defaults();
        if (!$this->model->tableExists('sales_company_settings')) {
            return $policy;
        }
        $b = $this->model->db()->table('sales_company_settings');
        $this->model->applyTenant($b, $context);
        $row = $b->where('section_key', 'fieldTracking')->where('sales_type_id', 0)->get()->getRowArray();
        if (!$row) {
            return $policy;
        }
        $json = json_decode((string) ($row['settings_json'] ?? '{}'), true);
        if (!is_array($json)) {
            return $policy;
        }
        return $this->normalize(array_merge($policy, $json));
    }

    /**
     * @param array|null $point latest stored sample, or null when only checking staleness
     */
    public function observe(array $context, array $session, $point = null): array
    {
        $policy = $this->policyFor($context);
        $notice = 'A stationary notice is for review. It is not proof of misconduct.';
        $sid = (int) ($session['id'] ?? 0);
        if ($sid <= 0 || !$this->model->tableExists('sales_field_alerts')) {
            return $this->statePayload('not_monitored', 'Field tracking policy is unavailable.', null, $notice);
        }
        if (empty($policy['stationaryEnabled'])) {
            $this->writeLocationState($sid, 'not_monitored');
            return $this->statePayload('not_monitored', 'Stationary detection is off.', $this->openAlert($sid), $notice);
        }

        $nowTs = time();
        $maxAccuracy = (int) $policy['maxAccuracyMeters'];
        $warnSeconds = (int) $policy['warningAfterMinutes'] * 60;
        $lastGoodTs = $this->lastGoodFixTs($sid, $maxAccuracy);
        $startedTs = strtotime((string) ($session['started_at'] ?? ''));
        $waitingForFirstFix = $lastGoodTs <= 0 && $startedTs && ($nowTs - $startedTs) < self::GPS_OFFLINE_SECONDS;
        if ($waitingForFirstFix) {
            $this->writeLocationState($sid, 'unknown');
            return $this->statePayload('unknown', 'Waiting for a GPS fix.', $this->openAlert($sid), $notice);
        }
        $offline = $lastGoodTs <= 0 || ($nowTs - $lastGoodTs) > self::GPS_OFFLINE_SECONDS;

        if ($offline) {
            $this->writeLocationState($sid, 'gps_offline');
            $this->quietOpenAlert($sid, 'unknown');
            return $this->statePayload(
                'gps_offline',
                'Unknown / GPS offline. Location updates are missing or not accurate enough, so this is not a stationary warning.',
                $this->openAlert($sid),
                $notice
            );
        }

        $samples = $this->usableSamples($sid, $maxAccuracy, $nowTs, $warnSeconds);
        $cluster = $this->cluster($samples, (int) $policy['movementRadiusMeters'], $warnSeconds);
        $excluded = !empty($policy['excludeApprovedVisitsAndBreaks']) && $this->isExcluded($context, $session);

        if ($cluster && $excluded) {
            $this->writeLocationState($sid, 'excluded');
            $this->quietOpenAlert($sid, 'excluded');
            return $this->statePayload(
                'excluded',
                'Approved customer visit or break covers this time, so no stationary warning is raised.',
                $this->openAlert($sid),
                $notice
            );
        }

        if (!$cluster) {
            $this->writeLocationState($sid, 'moving');
            $this->quietOpenAlert($sid, 'fresh');
            return $this->statePayload('moving', 'Moving.', $this->openAlert($sid), $notice);
        }

        $alert = $this->upsertStationaryAlert($context, $session, $policy, $cluster);
        if ((string) ($alert['status'] ?? '') === 'reviewed') {
            $this->writeLocationState($sid, 'moving');
            return $this->statePayload('moving', 'This stop was already reviewed.', null, $notice);
        }
        $this->writeLocationState($sid, 'stationary');
        return $this->statePayload(
            'stationary',
            'Stationary notice: stayed within ' . (int) $policy['movementRadiusMeters'] . ' metres. This is not proof of misconduct.',
            $alert,
            $notice
        );
    }

    public function listAlerts(array $context): array
    {
        $this->ensureSchema();
        $items = array();
        if (!$this->model->tableExists('sales_field_alerts')) {
            return array('items' => $items, 'notice' => 'A stationary notice is for review. It is not proof of misconduct.');
        }
        $companyId = max(1, $this->model->companyId($context));
        $b = $this->model->db()->table('sales_field_alerts')->where('company_id', $companyId);
        if (!$this->canReview($context)) {
            $b->where('user_id', $this->model->userId($context));
        }
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        foreach ($rows as $row) {
            $items[] = $this->alertDto($row);
        }
        return array(
            'items' => $items,
            'can_review' => $this->canReview($context),
            'notice' => 'A stationary notice is for review. It is not proof of misconduct.',
        );
    }

    public function acknowledge(array $context, int $id, string $note): array
    {
        $row = $this->requireAlert($context, $id, false);
        if ((string) $row['status'] === 'reviewed') {
            throw new \RuntimeException('This notice is already reviewed.', 409);
        }
        $note = trim($note);
        if (strlen($note) > 500) {
            $note = substr($note, 0, 500);
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_field_alerts')->where('id', (int) $row['id'])->update(array(
            'status' => 'acknowledged',
            'salesperson_note' => $note !== '' ? $note : null,
            'acknowledged_at' => $now,
            'acknowledged_by' => $this->model->userId($context),
            'updated_at' => $now,
        ));
        $this->addEvent((int) $row['session_id'], 'stationary_acknowledged', 'Stationary notice acknowledged', $note);
        $fresh = $this->model->db()->table('sales_field_alerts')->where('id', (int) $row['id'])->get()->getRowArray();
        return $this->alertDto($fresh ?: $row);
    }

    public function review(array $context, int $id, string $note): array
    {
        if (!$this->canReview($context)) {
            throw new \RuntimeException('Only a sales manager can review field tracking notices.', 403);
        }
        $row = $this->requireAlert($context, $id, true);
        $note = trim($note);
        if (strlen($note) > 500) {
            $note = substr($note, 0, 500);
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_field_alerts')->where('id', (int) $row['id'])->update(array(
            'status' => 'reviewed',
            'still_active' => 0,
            'manager_note' => $note !== '' ? $note : null,
            'reviewed_at' => $now,
            'reviewed_by' => $this->model->userId($context),
            'updated_at' => $now,
        ));
        $this->addEvent((int) $row['session_id'], 'stationary_reviewed', 'Stationary notice reviewed', $note);
        $fresh = $this->model->db()->table('sales_field_alerts')->where('id', (int) $row['id'])->get()->getRowArray();
        return $this->alertDto($fresh ?: $row);
    }

    public function ensureSchema(): void
    {
        $db = $this->model->db();
        if (!$db) {
            return;
        }
        try {
            $db->query("CREATE TABLE IF NOT EXISTS `sales_field_alerts` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `brand_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `session_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `manager_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `alert_type` VARCHAR(40) NOT NULL DEFAULT 'stationary',
                `status` VARCHAR(20) NOT NULL DEFAULT 'open',
                `signal_state` VARCHAR(20) NOT NULL DEFAULT 'fresh',
                `still_active` TINYINT(1) NOT NULL DEFAULT 1,
                `sample_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `dwell_started_at` DATETIME NULL,
                `center_lat` DECIMAL(10,7) NULL,
                `center_lng` DECIMAL(10,7) NULL,
                `radius_meters` INT UNSIGNED NOT NULL DEFAULT 100,
                `max_accuracy_meters` INT UNSIGNED NOT NULL DEFAULT 50,
                `warning_after_minutes` INT UNSIGNED NOT NULL DEFAULT 10,
                `last_notified_at` DATETIME NULL,
                `salesperson_note` VARCHAR(500) NULL,
                `acknowledged_at` DATETIME NULL,
                `acknowledged_by` INT UNSIGNED NULL,
                `manager_note` VARCHAR(500) NULL,
                `reviewed_at` DATETIME NULL,
                `reviewed_by` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_sfa_session` (`session_id`, `status`),
                KEY `idx_sfa_user` (`company_id`, `user_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $db->query("CREATE TABLE IF NOT EXISTS `sales_field_breaks` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `brand_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `session_id` INT UNSIGNED NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'approved',
                `reason` VARCHAR(255) NULL,
                `starts_at` DATETIME NOT NULL,
                `ends_at` DATETIME NULL,
                `approved_by` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_sfb_user` (`company_id`, `user_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            if ($db->tableExists('crm_track_sessions') && !$db->fieldExists('location_state', 'crm_track_sessions')) {
                $db->query("ALTER TABLE `crm_track_sessions` ADD COLUMN `location_state` VARCHAR(20) NULL");
            }
            if ($db->tableExists('crm_track_sessions') && !$db->fieldExists('location_state_at', 'crm_track_sessions')) {
                $db->query("ALTER TABLE `crm_track_sessions` ADD COLUMN `location_state_at` DATETIME NULL");
            }
        } catch (\Throwable $e) {
        }
    }

    protected function upsertStationaryAlert(array $context, array $session, array $policy, array $cluster): array
    {
        $sid = (int) $session['id'];
        $now = date('Y-m-d H:i:s');
        $latest = $this->model->db()->table('sales_field_alerts')
            ->where('session_id', $sid)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if ($latest && (string) ($latest['status'] ?? '') === 'reviewed' && $latest['center_lat'] !== null && $latest['center_lng'] !== null) {
            $dist = $this->metres((float) $latest['center_lat'], (float) $latest['center_lng'], (float) $cluster['lat'], (float) $cluster['lng']);
            if ($dist <= (int) $policy['movementRadiusMeters']) {
                return $this->alertDto($latest);
            }
        }
        $existing = $this->model->db()->table('sales_field_alerts')
            ->where('session_id', $sid)
            ->whereIn('status', array('open', 'acknowledged'))
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        $managerId = $this->managerId($session);
        if ($existing) {
            $this->model->db()->table('sales_field_alerts')->where('id', (int) $existing['id'])->update(array(
                'signal_state' => 'fresh',
                'still_active' => 1,
                'sample_count' => (int) $cluster['count'],
                'center_lat' => $cluster['lat'],
                'center_lng' => $cluster['lng'],
                'manager_user_id' => $managerId,
                'updated_at' => $now,
            ));
            $existing['still_active'] = 1;
            $existing['signal_state'] = 'fresh';
            $existing['sample_count'] = (int) $cluster['count'];
            $this->maybeNotify($context, $session, $existing, $policy, $managerId);
            $fresh = $this->model->db()->table('sales_field_alerts')->where('id', (int) $existing['id'])->get()->getRowArray();
            return $this->alertDto($fresh ?: $existing);
        }

        $this->model->db()->table('sales_field_alerts')->insert(array(
            'company_id' => (int) ($session['company_id'] ?? $this->model->companyId($context)),
            'brand_id' => (int) ($session['brand_id'] ?? $this->model->brandId($context)),
            'session_id' => $sid,
            'user_id' => (int) ($session['user_id'] ?? 0),
            'manager_user_id' => $managerId,
            'alert_type' => 'stationary',
            'status' => 'open',
            'signal_state' => 'fresh',
            'still_active' => 1,
            'sample_count' => (int) $cluster['count'],
            'dwell_started_at' => $cluster['started'],
            'center_lat' => $cluster['lat'],
            'center_lng' => $cluster['lng'],
            'radius_meters' => (int) $policy['movementRadiusMeters'],
            'max_accuracy_meters' => (int) $policy['maxAccuracyMeters'],
            'warning_after_minutes' => (int) $policy['warningAfterMinutes'],
            'last_notified_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        $row = $this->model->db()->table('sales_field_alerts')->where('id', $id)->get()->getRowArray();
        $this->addEvent($sid, 'stationary_notice', 'Stationary notice opened', 'Not proof of misconduct. Samples: ' . (int) $cluster['count']);
        if ($row) {
            $this->maybeNotify($context, $session, $row, $policy, $managerId);
            $row = $this->model->db()->table('sales_field_alerts')->where('id', $id)->get()->getRowArray() ?: $row;
        }
        return $this->alertDto($row ?: array('id' => $id, 'session_id' => $sid, 'status' => 'open'));
    }

    protected function maybeNotify(array $context, array $session, array $alert, array $policy, int $managerId): void
    {
        if (empty($policy['notifyManager']) || $managerId <= 0) {
            return;
        }
        if ((int) ($alert['still_active'] ?? 0) !== 1) {
            return;
        }
        $repeat = max(1, (int) $policy['repeatAlertMinutes']) * 60;
        $last = !empty($alert['last_notified_at']) ? strtotime((string) $alert['last_notified_at']) : 0;
        if ($last && (time() - $last) < $repeat) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_field_alerts')->where('id', (int) $alert['id'])->update(array(
            'last_notified_at' => $now,
            'updated_at' => $now,
        ));
        $this->notifyManager($context, $managerId, (int) $alert['id'], (int) ($session['user_id'] ?? 0));
    }

    protected function notifyManager(array $context, int $managerId, int $alertId, int $userId): void
    {
        if ($managerId <= 0 || !$this->model->tableExists('sales_notifications')) {
            return;
        }
        $db = $this->model->db();
        $name = $this->model->personLabel($userId);
        $body = ($name !== '' ? $name : 'A salesperson') . ' has a stationary field notice. Review it in Sales Settings → Field Tracking. This is not proof of misconduct.';
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $managerId,
            'created_at' => $now,
        );
        if ($db->fieldExists('title', 'sales_notifications')) {
            $row['title'] = 'Field tracking stationary notice';
        }
        if ($db->fieldExists('body', 'sales_notifications')) {
            $row['body'] = $body;
        }
        if ($db->fieldExists('message', 'sales_notifications')) {
            $row['message'] = $body;
        }
        if ($db->fieldExists('type', 'sales_notifications')) {
            $row['type'] = 'field_stationary';
        }
        if ($db->fieldExists('entity_type', 'sales_notifications')) {
            $row['entity_type'] = 'field_alert';
        }
        if ($db->fieldExists('entity_id', 'sales_notifications')) {
            $row['entity_id'] = $alertId;
        }
        if ($db->fieldExists('link_page', 'sales_notifications')) {
            $row['link_page'] = 'settings';
        }
        if ($db->fieldExists('action_url', 'sales_notifications')) {
            $row['action_url'] = '#sales/settings?tab=field-tracking';
        }
        if ($db->fieldExists('is_read', 'sales_notifications')) {
            $row['is_read'] = 0;
        }
        try {
            $db->table('sales_notifications')->insert($row);
        } catch (\Throwable $e) {
        }
    }

    protected function quietOpenAlert(int $sessionId, string $signal): void
    {
        if (!$this->model->tableExists('sales_field_alerts')) {
            return;
        }
        $this->model->db()->table('sales_field_alerts')
            ->where('session_id', $sessionId)
            ->whereIn('status', array('open', 'acknowledged'))
            ->update(array(
                'still_active' => 0,
                'signal_state' => $signal,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    protected function openAlert(int $sessionId): ?array
    {
        if ($sessionId <= 0 || !$this->model->tableExists('sales_field_alerts')) {
            return null;
        }
        $row = $this->model->db()->table('sales_field_alerts')
            ->where('session_id', $sessionId)
            ->whereIn('status', array('open', 'acknowledged'))
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return $row ? $this->alertDto($row) : null;
    }

    protected function usableSamples(int $sessionId, int $maxAccuracy, int $nowTs, int $warnSeconds): array
    {
        $from = date('Y-m-d H:i:s', $nowTs - $warnSeconds - 60);
        $rows = $this->model->db()->table('crm_track_points')
            ->where('session_id', $sessionId)
            ->where('captured_at >=', $from)
            ->orderBy('captured_at', 'ASC')
            ->limit(240)
            ->get()
            ->getResultArray();
        $chosen = array();
        foreach ($rows as $row) {
            if (!isset($row['accuracy']) || $row['accuracy'] === '' || $row['accuracy'] === null) {
                continue;
            }
            $accuracy = (float) $row['accuracy'];
            if ($accuracy < 0 || $accuracy > $maxAccuracy) {
                continue;
            }
            $ts = strtotime((string) ($row['captured_at'] ?? ''));
            if ($ts === false || $ts > $nowTs + 120) {
                continue;
            }
            if (($nowTs - $ts) > ($warnSeconds + 60)) {
                continue;
            }
            if ($chosen) {
                $prevTs = strtotime((string) $chosen[count($chosen) - 1]['captured_at']);
                if ($prevTs && ($ts - $prevTs) < self::MIN_GAP_SECONDS) {
                    continue;
                }
            }
            $chosen[] = $row;
        }
        return $chosen;
    }

    protected function cluster(array $samples, int $radiusMeters, int $warnSeconds): ?array
    {
        if (count($samples) < self::MIN_SAMPLES) {
            return null;
        }
        $firstTs = strtotime((string) $samples[0]['captured_at']);
        $lastTs = strtotime((string) $samples[count($samples) - 1]['captured_at']);
        if ($firstTs === false || $lastTs === false || ($lastTs - $firstTs) < $warnSeconds) {
            return null;
        }
        $lat = 0.0;
        $lng = 0.0;
        foreach ($samples as $sample) {
            $lat += (float) $sample['lat'];
            $lng += (float) $sample['lng'];
        }
        $count = count($samples);
        $lat /= $count;
        $lng /= $count;
        foreach ($samples as $sample) {
            if ($this->metres($lat, $lng, (float) $sample['lat'], (float) $sample['lng']) > $radiusMeters) {
                return null;
            }
        }
        return array(
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'count' => $count,
            'started' => (string) $samples[0]['captured_at'],
        );
    }

    protected function lastGoodFixTs(int $sessionId, int $maxAccuracy): int
    {
        $row = $this->model->db()->table('crm_track_points')
            ->select('captured_at, accuracy')
            ->where('session_id', $sessionId)
            ->where('accuracy <=', $maxAccuracy)
            ->where('accuracy >=', 0)
            ->orderBy('captured_at', 'DESC')
            ->get(1)
            ->getRowArray();
        if (!$row || empty($row['captured_at'])) {
            return 0;
        }
        $ts = strtotime((string) $row['captured_at']);
        return $ts === false ? 0 : $ts;
    }

    protected function isExcluded(array $context, array $session): bool
    {
        $db = $this->model->db();
        $uid = (int) ($session['user_id'] ?? 0);
        if ($uid <= 0) {
            return false;
        }
        $companyId = (int) ($session['company_id'] ?? $this->model->companyId($context));
        $now = date('Y-m-d H:i:s');

        if ($db->tableExists('crm_field_assignments')) {
            $job = $db->table('crm_field_assignments')
                ->where('company_id', $companyId)
                ->where('assigned_user_id', $uid)
                ->where('status', 'at_site')
                ->get(1)
                ->getRowArray();
            if ($job) {
                return true;
            }
        }

        if ($db->tableExists('sales_checkins') && $db->fieldExists('check_out_at', 'sales_checkins')) {
            $checkin = $db->table('sales_checkins')
                ->where('owner_user_id', $uid)
                ->where('check_out_at IS NULL', null, false)
                ->get(1)
                ->getRowArray();
            if ($checkin) {
                return true;
            }
        }

        if ($db->tableExists('sales_visits')) {
            $b = $db->table('sales_visits')->where('owner_user_id', $uid);
            if ($db->fieldExists('company_id', 'sales_visits')) {
                $b->where('company_id', $companyId);
            }
            $b->whereIn('status', array('In Progress', 'in_progress', 'checked_in', 'Checked In', 'ongoing', 'at_site', 'Approved', 'approved'));
            $visit = $b->orderBy('id', 'DESC')->get(1)->getRowArray();
            if ($visit && $this->visitCoversNow($visit, $now)) {
                return true;
            }
        }

        if ($db->tableExists('sales_field_breaks')) {
            $breakRow = $db->table('sales_field_breaks')
                ->where('company_id', $companyId)
                ->where('user_id', $uid)
                ->whereIn('status', array('approved', 'active'))
                ->where('starts_at <=', $now)
                ->get()
                ->getResultArray();
            foreach ($breakRow as $row) {
                $ends = (string) ($row['ends_at'] ?? '');
                if ($ends === '' || $ends >= $now) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function visitCoversNow(array $visit, string $now): bool
    {
        $status = strtolower(trim((string) ($visit['status'] ?? '')));
        $active = array('in progress', 'in_progress', 'checked_in', 'checked in', 'ongoing', 'at_site');
        if (in_array($status, $active, true)) {
            return true;
        }
        if (!in_array($status, array('approved'), true)) {
            return false;
        }
        $start = (string) ($visit['planned_at'] ?? $visit['scheduled_at'] ?? '');
        if ($start === '') {
            return false;
        }
        $startTs = strtotime($start);
        $nowTs = strtotime($now);
        if ($startTs === false || $nowTs === false) {
            return false;
        }
        return $startTs <= $nowTs && ($nowTs - $startTs) <= 4 * 3600;
    }

    protected function managerId(array $session): int
    {
        $db = $this->model->db();
        if (!$db->tableExists('crm_field_assignments') || !$db->fieldExists('manager_user_id', 'crm_field_assignments')) {
            return 0;
        }
        $assignmentId = (int) ($session['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $job = $db->table('crm_field_assignments')->select('manager_user_id')->where('id', $assignmentId)->get()->getRowArray();
            if ($job && (int) ($job['manager_user_id'] ?? 0) > 0) {
                return (int) $job['manager_user_id'];
            }
        }
        $uid = (int) ($session['user_id'] ?? 0);
        if ($uid <= 0) {
            return 0;
        }
        $job = $db->table('crm_field_assignments')
            ->select('manager_user_id')
            ->where('assigned_user_id', $uid)
            ->where('manager_user_id >', 0)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return $job ? (int) $job['manager_user_id'] : 0;
    }

    protected function requireAlert(array $context, int $id, bool $manager): array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_field_alerts')) {
            throw new \InvalidArgumentException('Field tracking notice not found.');
        }
        $row = $this->model->db()->table('sales_field_alerts')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Field tracking notice not found.');
        }
        $companyId = max(1, $this->model->companyId($context));
        if ((int) ($row['company_id'] ?? 0) !== $companyId && (int) ($row['company_id'] ?? 0) !== 0) {
            throw new \RuntimeException('Field tracking notice not found.', 404);
        }
        $uid = $this->model->userId($context);
        $owns = (int) ($row['user_id'] ?? 0) === $uid;
        if ($manager) {
            return $row;
        }
        if (!$owns && !$this->canReview($context)) {
            throw new \RuntimeException('You can only acknowledge your own field notice.', 403);
        }
        return $row;
    }

    protected function canReview(array $context): bool
    {
        return !empty($context['is_admin'])
            || $this->access->can($context, 'settings.manage')
            || $this->access->can($context, 'sales.settings.manage')
            || $this->access->can($context, 'sales.*')
            || $this->access->isCrmManager($context);
    }

    protected function alertDto(array $row): array
    {
        $signal = (string) ($row['signal_state'] ?? 'fresh');
        $active = (int) ($row['still_active'] ?? 0) === 1;
        $label = 'Stationary notice';
        if ($signal === 'unknown') {
            $label = 'Unknown / GPS offline';
        } elseif ($signal === 'excluded') {
            $label = 'Covered by an approved visit or break';
        } elseif (!$active && (string) ($row['status'] ?? '') !== 'reviewed') {
            $label = 'Movement resumed';
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'session_id' => (int) ($row['session_id'] ?? 0),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'owner' => $this->model->personLabel($row['user_id'] ?? 0),
            'manager_user_id' => (int) ($row['manager_user_id'] ?? 0),
            'status' => (string) ($row['status'] ?? 'open'),
            'signal_state' => $signal,
            'still_active' => $active,
            'label' => $label,
            'sample_count' => (int) ($row['sample_count'] ?? 0),
            'dwell_started_at' => (string) ($row['dwell_started_at'] ?? ''),
            'radius_meters' => (int) ($row['radius_meters'] ?? 0),
            'max_accuracy_meters' => (int) ($row['max_accuracy_meters'] ?? 0),
            'warning_after_minutes' => (int) ($row['warning_after_minutes'] ?? 0),
            'salesperson_note' => (string) ($row['salesperson_note'] ?? ''),
            'manager_note' => (string) ($row['manager_note'] ?? ''),
            'acknowledged_at' => (string) ($row['acknowledged_at'] ?? ''),
            'reviewed_at' => (string) ($row['reviewed_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'not_misconduct' => true,
            'notice' => 'This notice is for review. It is not proof of misconduct.',
        );
    }

    protected function statePayload(string $state, string $label, $alert, string $notice): array
    {
        return array(
            'location_state' => $state,
            'location_label' => $label,
            'open_alert' => $alert,
            'notice' => $notice,
        );
    }

    protected function writeLocationState(int $sessionId, string $state): void
    {
        $db = $this->model->db();
        if ($sessionId <= 0 || !$db->tableExists('crm_track_sessions') || !$db->fieldExists('location_state', 'crm_track_sessions')) {
            return;
        }
        $update = array('location_state' => $state);
        if ($db->fieldExists('location_state_at', 'crm_track_sessions')) {
            $update['location_state_at'] = date('Y-m-d H:i:s');
        }
        try {
            $db->table('crm_track_sessions')->where('id', $sessionId)->update($update);
        } catch (\Throwable $e) {
        }
    }

    protected function addEvent(int $sessionId, string $type, string $title, string $message): void
    {
        if ($sessionId <= 0 || !$this->model->tableExists('crm_track_events')) {
            return;
        }
        try {
            $this->model->db()->table('crm_track_events')->insert(array(
                'session_id' => $sessionId,
                'event_type' => $type,
                'title' => $title,
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function metres($lat1, $lng1, $lat2, $lng2): float
    {
        $r = 6371000;
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos($p1) * cos($p2) * sin($dLng / 2) * sin($dLng / 2);
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

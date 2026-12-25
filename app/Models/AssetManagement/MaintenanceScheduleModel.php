<?php

namespace App\Models\AssetManagement;

/**
 * Preventive / scheduled maintenance plans for physical (and maintainable) assets.
 */
class MaintenanceScheduleModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_maintenance_schedules';

    public function listSchedules(array $user, $filters = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $this->refreshDue($brandId);

        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('deleted', 0);

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status === 'overdue') {
            $builder->groupStart()
                ->where('due_status', 'overdue')
                ->orWhere('next_scheduled_at <', date('Y-m-d'))
                ->groupEnd()
                ->where('status', 'active');
        } elseif ($status === 'due_soon' || $status === 'due') {
            $builder->whereIn('due_status', array('due_soon', 'due_today', 'due'))
                ->where('status', 'active');
        } elseif ($status !== '') {
            $builder->where('status', $status);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('display_asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('department_name', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('next_scheduled_at', 'ASC')->limit(400)->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['checklist'] = $this->decode($row['checklist_json'] ?? null);
            unset($row['checklist_json']);
            $row['days_remaining'] = $this->daysUntil((string) ($row['next_scheduled_at'] ?? ''));
        }
        unset($row);
        return array('rows' => $rows, 'summary' => $this->summary($brandId));
    }

    public function createSchedule(array $user, array $data)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $assetId = trim((string) ($data['asset_id'] ?? $data['display_asset_id'] ?? ''));
        if ($assetId === '') {
            throw new \InvalidArgumentException('Asset is required for a maintenance schedule.');
        }
        $reg = (new AssetRegistryModel())->findRegistration($brandId, $assetId);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can have maintenance schedules.');
        }
        if (in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposal_pending', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('Assets in disposal, disposed, or retired cannot have maintenance schedules.');
        }

        $frequency = strtolower(trim((string) ($data['frequency'] ?? 'quarterly')));
        $allowedFreq = array('monthly', 'quarterly', 'half_yearly', 'half-yearly', 'annual', 'custom');
        if (!in_array($frequency, $allowedFreq, true)) {
            $frequency = 'quarterly';
        }
        $frequency = str_replace('-', '_', $frequency);

        $intervalDays = (int) ($data['interval_days'] ?? 0);
        if ($intervalDays <= 0) {
            $intervalDays = $this->frequencyToDays($frequency);
        }

        $last = trim((string) ($data['last_maintenance'] ?? $data['last_maintenance_at'] ?? ''));
        $start = trim((string) ($data['start_date'] ?? $data['maintenance_start'] ?? ''));
        $next = $this->resolveNextScheduledDate(
            (string) ($data['next_scheduled'] ?? $data['next_scheduled_at'] ?? ''),
            $last,
            $start,
            $frequency,
            $intervalDays
        );

        $now = date('Y-m-d H:i:s');
        $row = array(
            'brand_id' => $brandId,
            'registration_id' => (int) $reg['id'],
            'display_asset_id' => (string) ($reg['display_asset_id'] ?? $assetId),
            'asset_name' => (string) ($reg['asset_name'] ?? ''),
            'department_id' => !empty($reg['department_id']) ? (int) $reg['department_id'] : (!empty($data['department_id']) ? (int) $data['department_id'] : null),
            'department_name' => (string) ($data['department_name'] ?? $reg['department_name'] ?? ''),
            'location_name' => (string) ($data['location_name'] ?? $reg['location_name'] ?? ''),
            'maintenance_type' => (string) ($data['maintenance_type'] ?? 'preventive'),
            'frequency' => $frequency,
            'interval_days' => $intervalDays,
            'provider' => (string) ($data['provider'] ?? ''),
            'responsible_user_id' => !empty($data['responsible_user_id']) ? (int) $data['responsible_user_id'] : null,
            'responsible_name' => (string) ($data['responsible_name'] ?? ''),
            'checklist_json' => json_encode(isset($data['checklist']) && is_array($data['checklist']) ? $data['checklist'] : array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'estimated_duration_hours' => isset($data['estimated_duration_hours']) ? (float) $data['estimated_duration_hours'] : null,
            'estimated_cost' => (float) ($data['estimated_cost'] ?? 0),
            'last_maintenance_at' => $last !== '' ? $last : null,
            'next_scheduled_at' => $next,
            'reminder_days' => max(1, (int) ($data['reminder_days'] ?? 7)),
            'start_date' => $start !== '' ? $start : null,
            'maintenance_required' => !empty($data['maintenance_required']) || !isset($data['maintenance_required']) ? 1 : 0,
            'due_status' => $this->computeDueStatus($next, max(1, (int) ($data['reminder_days'] ?? 7))),
            'status' => 'active',
            'notes' => (string) ($data['notes'] ?? ''),
            'instructions' => (string) ($data['instructions'] ?? $data['checklist_instructions'] ?? ''),
            'source' => (string) ($data['source'] ?? 'admin'),
            'created_by_user_id' => $this->actorId($user),
            'updated_by_user_id' => $this->actorId($user),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        $this->db->table($this->table)->insert($row);
        $id = (int) $this->db->insertID();

        (new AssetLifecycleService())->updateAssetLifecycle($user, (string) $row['display_asset_id'], (string) ($reg['lifecycle_status'] ?? 'available'), array(
            'last_maintenance' => (string) ($row['last_maintenance_at'] ?? ''),
            'next_scheduled' => (string) $row['next_scheduled_at'],
            'current_status' => (string) ($reg['lifecycle_status'] ?? 'available') === 'maintenance' ? 'Under Maintenance' : 'Scheduled',
        ));

        return $this->findSchedule($brandId, $id);
    }

    public function completeSchedule(array $user, $id, array $data = array())
    {
        $brandId = $this->brandId($user);
        $row = $this->findSchedule($brandId, $id);
        if (!$row) {
            throw new \RuntimeException('Maintenance schedule not found.');
        }
        $this->assertAssetServiceable($brandId, (int) ($row['registration_id'] ?? 0));
        if ($row['status'] === 'completed_cycle' && empty($data['force'])) {
            // Allow completing a cycle and rolling next date — not a terminal delete.
        }

        $completedOn = trim((string) ($data['completed_on'] ?? $data['actual_completion'] ?? date('Y-m-d')));
        $interval = max(1, (int) ($row['interval_days'] ?? $this->frequencyToDays((string) $row['frequency'])));
        $next = $this->nextDateForFrequency($completedOn, (string) ($row['frequency'] ?? 'quarterly'), $interval);
        if (!empty($data['next_scheduled'])) {
            $next = (string) $data['next_scheduled'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'last_maintenance_at' => $completedOn,
            'next_scheduled_at' => $next,
            'due_status' => $this->computeDueStatus($next, max(1, (int) ($data['reminder_days'] ?? $row['reminder_days'] ?? 7))),
            'provider' => (string) ($data['provider'] ?? $row['provider'] ?? ''),
            'notes' => (string) ($data['notes'] ?? $row['notes'] ?? ''),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
            'status' => 'active',
        ));

        (new AssetLifecycleService())->updateAssetLifecycle($user, (string) $row['display_asset_id'], 'available', array(
            'last_maintenance' => $completedOn,
            'next_scheduled' => $next,
            'current_status' => 'In Service',
            'vendor' => (string) ($data['provider'] ?? $row['provider'] ?? ''),
            'history_entry' => array(
                'type' => 'scheduled_maintenance',
                'completed_on' => $completedOn,
                'work' => (string) ($data['work_performed'] ?? ''),
                'technician' => (string) ($data['technician'] ?? ''),
                'at' => $now,
            ),
            'preserve_assignment' => true,
        ));
        // Restore assigned if seats active.
        (new AssetLifecycleService())->restoreAssetAfterService($user, (string) $row['display_asset_id'], array(
            'last_maintenance' => $completedOn,
            'next_scheduled' => $next,
        ));

        return $this->findSchedule($brandId, $id);
    }

    /**
     * Admin starts scheduled preventive maintenance (asset → under maintenance).
     */
    public function startMaintenance(array $user, $id, array $data = array())
    {
        $brandId = $this->brandId($user);
        $row = $this->findSchedule($brandId, $id);
        if (!$row) {
            throw new \RuntimeException('Maintenance schedule not found.');
        }
        $this->assertAssetServiceable($brandId, (int) ($row['registration_id'] ?? 0));
        if (strtolower((string) ($row['status'] ?? '')) === 'in_progress') {
            return $row;
        }

        $now = date('Y-m-d H:i:s');
        $assetId = (string) ($row['display_asset_id'] ?? '');
        (new AssetLifecycleService())->setAssetUnderMaintenance($user, $assetId, array(
            'current_status' => 'Scheduled Maintenance In Progress',
            'next_scheduled' => (string) ($row['next_scheduled_at'] ?? ''),
            'schedule_id' => (int) $id,
        ));

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => 'in_progress',
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        ));

        return $this->findSchedule($brandId, $id);
    }

    public function findSchedule($brandId, $id)
    {
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $id)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        $row['checklist'] = $this->decode($row['checklist_json'] ?? null);
        unset($row['checklist_json']);
        $row['days_remaining'] = $this->daysUntil((string) ($row['next_scheduled_at'] ?? ''));
        return $row;
    }

    public function refreshDue($brandId)
    {
        try {
            $rows = $this->db->table($this->table)
                ->select('id, next_scheduled_at, reminder_days, due_status')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->where('status', 'active')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $due = $this->computeDueStatus(
                    (string) ($row['next_scheduled_at'] ?? ''),
                    max(1, (int) ($row['reminder_days'] ?? 7))
                );
                if ($due !== (string) ($row['due_status'] ?? '')) {
                    $this->db->table($this->table)->where('id', (int) $row['id'])->update(array(
                        'due_status' => $due,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        } catch (\Throwable $e) {
        }
    }

    protected function summary($brandId)
    {
        $out = array('active' => 0, 'overdue' => 0, 'due_soon' => 0, 'due_today' => 0, 'in_progress' => 0);
        try {
            $rows = $this->db->table($this->table)
                ->select('due_status, status')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $st = (string) ($row['status'] ?? '');
                if ($st === 'active') {
                    $out['active']++;
                }
                if ($st === 'in_progress') {
                    $out['in_progress']++;
                }
                $d = (string) ($row['due_status'] ?? '');
                if (isset($out[$d])) {
                    $out[$d]++;
                }
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    protected function frequencyToDays($frequency)
    {
        $f = str_replace('-', '_', strtolower((string) $frequency));
        if ($f === 'monthly') {
            return 30;
        }
        if ($f === 'half_yearly') {
            return 182;
        }
        if ($f === 'annual') {
            return 365;
        }
        return 90;
    }

    protected function nextDateForFrequency($baseDate, $frequency, $intervalDays)
    {
        $base = new \DateTimeImmutable((string) $baseDate);
        $frequency = str_replace('-', '_', strtolower((string) $frequency));
        $modifiers = array(
            'monthly' => '+1 month',
            'quarterly' => '+3 months',
            'half_yearly' => '+6 months',
            'annual' => '+1 year',
        );
        $modifier = $modifiers[$frequency] ?? ('+' . max(1, (int) $intervalDays) . ' days');
        return $base->modify($modifier)->format('Y-m-d');
    }

    protected function computeDueStatus($nextDate, $reminderDays = 7)
    {
        $days = $this->daysUntil($nextDate);
        if ($days === null) {
            return 'upcoming';
        }
        if ($days < 0) {
            return 'overdue';
        }
        if ($days === 0) {
            return 'due_today';
        }
        if ($days <= max(1, (int) $reminderDays)) {
            return 'due_soon';
        }
        return 'upcoming';
    }

    /**
     * Upsert schedule from physical asset registration maintenance config.
     * Staff cannot create schedules — only registration/admin.
     */
    public function syncFromRegistration(array $user, array $reg, array $maintenance)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $requiredRaw = $maintenance['required'] ?? $maintenance['maintenance_required'] ?? 0;
        $required = $requiredRaw === true || $requiredRaw === 1 || $requiredRaw === '1'
            || strcasecmp((string) $requiredRaw, 'yes') === 0;
        $regId = (int) ($reg['id'] ?? 0);
        $assetId = (string) ($reg['display_asset_id'] ?? $reg['asset_id'] ?? '');
        if ($regId <= 0 || $assetId === '') {
            return null;
        }
        if (in_array(strtolower((string) ($reg['lifecycle_status'] ?? '')), array('disposal_pending', 'disposed', 'retired'), true)) {
            $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('registration_id', $regId)
                ->where('deleted', 0)
                ->update(array('maintenance_required' => 0, 'status' => 'inactive', 'updated_at' => date('Y-m-d H:i:s')));
            return null;
        }

        $existing = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('registration_id', $regId)
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        if (!$required) {
            if ($existing) {
                $this->db->table($this->table)->where('id', (int) $existing['id'])->update(array(
                    'maintenance_required' => 0,
                    'status' => 'inactive',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
            return null;
        }

        $data = array(
            'asset_id' => $assetId,
            'frequency' => (string) ($maintenance['frequency'] ?? 'quarterly'),
            'interval_days' => (int) ($maintenance['interval_days'] ?? $maintenance['custom_interval_days'] ?? 0),
            'start_date' => (string) ($maintenance['start_date'] ?? $maintenance['maintenance_start'] ?? ''),
            'last_maintenance' => (string) ($maintenance['last_maintenance'] ?? ''),
            'next_scheduled' => (string) ($maintenance['next_scheduled'] ?? $maintenance['next_maintenance'] ?? ''),
            'reminder_days' => (int) ($maintenance['reminder_days'] ?? 7),
            'provider' => (string) ($maintenance['provider'] ?? $maintenance['preferred_provider'] ?? ''),
            'estimated_cost' => (float) ($maintenance['estimated_cost'] ?? 0),
            'instructions' => (string) ($maintenance['instructions'] ?? ''),
            'checklist' => is_array($maintenance['checklist'] ?? null) ? $maintenance['checklist'] : array(),
            'maintenance_required' => 1,
            'source' => 'registration',
            'notes' => (string) ($maintenance['notes'] ?? ''),
        );

        if ($existing) {
            $frequency = strtolower(str_replace('-', '_', trim((string) $data['frequency'])));
            $intervalDays = (int) $data['interval_days'];
            if ($intervalDays <= 0) {
                $intervalDays = $this->frequencyToDays($frequency);
            }
            $next = $this->resolveNextScheduledDate(
                (string) $data['next_scheduled'],
                (string) $data['last_maintenance'],
                (string) $data['start_date'],
                $frequency,
                $intervalDays
            );
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update(array(
                'maintenance_required' => 1,
                'frequency' => $frequency,
                'interval_days' => $intervalDays,
                'start_date' => trim((string) $data['start_date']) !== '' ? $data['start_date'] : null,
                'last_maintenance_at' => trim((string) $data['last_maintenance']) !== '' ? $data['last_maintenance'] : null,
                'next_scheduled_at' => $next,
                'reminder_days' => max(1, (int) $data['reminder_days']),
                'provider' => (string) $data['provider'],
                'estimated_cost' => (float) $data['estimated_cost'],
                'instructions' => (string) $data['instructions'],
                'checklist_json' => json_encode($data['checklist'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'due_status' => $this->computeDueStatus($next, max(1, (int) $data['reminder_days'])),
                'status' => 'active',
                'source' => 'registration',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return $this->findSchedule($brandId, (int) $existing['id']);
        }

        return $this->createSchedule($user, $data);
    }

    /**
     * Resolve the first/next due date consistently.
     *
     * The configured start date is the first maintenance due date, not a
     * previous-service date. Once maintenance has actually been completed,
     * the next date is calculated from last_maintenance. An explicit next
     * date always wins.
     */

    protected function assertAssetServiceable($brandId, $registrationId)
    {
        $registration = $this->db->table('amserp_asset_registrations')
            ->select('lifecycle_status')
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $registrationId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if ($registration && in_array(strtolower((string) ($registration['lifecycle_status'] ?? '')), array('disposal_pending', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('Assets in disposal, disposed, or retired cannot continue through maintenance.');
        }
    }

    protected function resolveNextScheduledDate($explicitNext, $lastMaintenance, $startDate, $frequency, $intervalDays)
    {
        $next = trim((string) $explicitNext);
        if ($next !== '' && strtotime($next) !== false) {
            return date('Y-m-d', strtotime($next));
        }

        $last = trim((string) $lastMaintenance);
        if ($last !== '' && strtotime($last) !== false) {
            return $this->nextDateForFrequency($last, (string) $frequency, (int) $intervalDays);
        }

        $start = trim((string) $startDate);
        if ($start !== '' && strtotime($start) !== false) {
            return date('Y-m-d', strtotime($start));
        }

        return $this->nextDateForFrequency(date('Y-m-d'), (string) $frequency, (int) $intervalDays);
    }

    protected function daysUntil($date)
    {
        $date = trim((string) $date);
        if ($date === '') {
            return null;
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return null;
        }
        return (int) floor(($ts - strtotime(date('Y-m-d'))) / 86400);
    }

    protected function decode($raw)
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return array();
        }
        $d = json_decode($raw, true);
        return is_array($d) ? $d : array();
    }
}

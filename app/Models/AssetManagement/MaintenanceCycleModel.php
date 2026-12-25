<?php

namespace App\Models\AssetManagement;

/**
 * Automatic scheduled maintenance work cycles (separate from physical repair tickets).
 *
 * Ops flow: due/upcoming/overdue → start (service type) → in_maintenance
 *   → mark completed → work_completed
 * Warranty: close
 * Paid: upload receipt → send to Finance → close (only after Finance handoff)
 */
class MaintenanceCycleModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_maintenance_cycles';

    /** Active queue statuses (not yet History). */
    protected static $openStatuses = array(
        'upcoming', 'due', 'overdue', 'scheduled', 'in_maintenance', 'work_completed',
    );

    /** Terminal / History only. */
    protected static $historyStatuses = array('completed', 'cancelled');

    public function listCycles(array $user, $filters = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        // READ-ONLY queue. Generation is owned by CLI (AmsGenerateMaintenanceCycles)
        // or the explicit admin refresh action — not a side-effect of every list GET.

        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('deleted', 0);

        $queue = strtolower(trim((string) ($filters['queue'] ?? $filters['tab'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));

        $this->scopePhysicalOnly($builder);

        if ($queue === 'digital') {
            // Digital assets have no maintenance queue.
            $builder->where('id', 0);
        } elseif ($queue === 'physical' || $queue === '' || $queue === 'open') {
            $builder->whereIn('status', self::$openStatuses);
        } elseif ($queue === 'history' || $status === 'history') {
            $builder->whereIn('status', self::$historyStatuses);
        } elseif ($status === 'open') {
            $builder->whereIn('status', self::$openStatuses);
        } elseif ($status === 'in_maintenance') {
            $builder->whereIn('status', array('scheduled', 'in_maintenance', 'work_completed'));
        } elseif ($status !== '') {
            $builder->where('status', $status);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('cycle_no', $search)
                ->orLike('display_asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('provider', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('due_date', 'ASC')->orderBy('id', 'DESC')->limit(400)->get()->getResultArray();
        foreach ($rows as &$row) {
            $row = $this->hydrate($row);
            $row = $this->decorateActions($user, $row);
        }
        unset($row);

        return array(
            'rows' => $rows,
            'kpis' => $this->kpis($brandId),
            'summary' => $this->kpis($brandId),
        );
    }

    public function findCycle($brandId, $id)
    {
        $this->ensureSchema();
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $id)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Open (active) cycle for a registration, if any.
     */
    public function findOpenCycleForRegistration($brandId, $registrationId)
    {
        $this->ensureSchema();
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses);
        $this->scopePhysicalOnly($builder);
        $row = $builder
            ->orderBy('due_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Remove a duplicate automatic digital-expiry task from the active queue
     * after a staff/lead renewal request becomes the authoritative workflow.
     * The record is retained in History as superseded for audit purposes.
     */
    public function supersedeDigitalCycle($brandId, $registrationId, $expiry, $renewalId = 0, $renewalNo = '')
    {
        $this->ensureSchema();
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('asset_nature', 'digital')
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses);
        if (trim((string) $expiry) !== '') {
            $builder->where('due_date', (string) $expiry);
        }
        $rows = $builder->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $details = $this->decode($row['details_json'] ?? null);
            $history = $this->decode($row['history_json'] ?? null);
            $details['superseded_by_renewal_id'] = (int) $renewalId;
            $details['superseded_by_renewal_no'] = (string) $renewalNo;
            $details['superseded_reason'] = 'Matching staff/lead renewal request';
            $history[] = array(
                'event' => 'superseded_by_renewal_request',
                'at' => $now,
                'by' => 'System',
                'note' => 'Removed from active Maintenance because renewal request '
                    . ((string) $renewalNo !== '' ? (string) $renewalNo : ('#' . (int) $renewalId))
                    . ' now owns this asset and expiry.',
            );
            $this->db->table($this->table)
                ->where('id', (int) $row['id'])
                ->where('brand_id', (int) $brandId)
                ->update(array(
                    'status' => 'cancelled',
                    'completion_notes' => 'Superseded by a requested digital renewal.',
                    'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => $now,
                ));
        }
        return count($rows);
    }

    /**
     * Create open cycles from active schedules / digital expiries within reminder window.
     * Idempotent via unique (brand_id, registration_id, due_date).
     * Concurrency-safe with MySQL GET_LOCK per brand.
     */
    public function generateDueCycles(array $user)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        if ($brandId <= 0) {
            return array('created' => 0);
        }
        if (!$this->db->tableExists($this->table)) {
            return array('created' => 0);
        }

        $lockName = 'ams_maint_gen_' . $brandId;
        if (strlen($lockName) > 64) {
            $lockName = 'ams_maint_' . substr(sha1($lockName), 0, 54);
        }
        $gotLock = false;
        try {
            $lockRow = $this->db->query(
                'SELECT GET_LOCK(' . $this->db->escape($lockName) . ', 8) AS locked'
            )->getRowArray();
            $gotLock = !empty($lockRow) && (int) ($lockRow['locked'] ?? 0) === 1;
        } catch (\Throwable $e) {
            $gotLock = false;
        }
        if (!$gotLock) {
            return array('created' => 0, 'skipped' => 'lock_busy');
        }

        try {
            $created = 0;
            if ($this->db->tableExists('amserp_maintenance_schedules')) {
                $this->reconcilePhysicalSchedules($brandId, $user);
                (new MaintenanceScheduleModel())->refreshDue($brandId);
                $created += $this->generatePhysicalCycles($brandId, $user);
            }
            $this->retireOpenDigitalCycles($brandId);

            return array('created' => $created);
        } finally {
            try {
                $this->db->query('SELECT RELEASE_LOCK(' . $this->db->escape($lockName) . ')');
            } catch (\Throwable $e) {
                // Non-fatal: lock expires with connection.
            }
        }
    }

    /**
     * Repair legacy/incomplete physical schedules from Asset Tracking metadata.
     *
     * Older records can have maintenance enabled in digital_meta_json while
     * the schedule row is absent, inactive, or has no next_scheduled_at. Those
     * assets must not disappear from Maintenance merely because the original
     * registration sync was incomplete.
     */
    protected function reconcilePhysicalSchedules($brandId, array $user)
    {
        if (!$this->db->tableExists('amserp_asset_registrations')) {
            return;
        }

        $registrations = $this->db->table('amserp_asset_registrations')
            ->select('id, brand_id, display_asset_id, asset_name, department_id, department_name, location_name, lifecycle_status, digital_meta_json')
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->whereNotIn('lifecycle_status', array('incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired'))
            ->where('asset_nature', 'physical')
            ->limit(1000)
            ->get()->getResultArray();

        if (empty($registrations)) {
            return;
        }

        $scheduleRows = $this->db->table('amserp_maintenance_schedules')
            ->select('registration_id, maintenance_required, status, next_scheduled_at')
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->get()->getResultArray();
        $schedules = array();
        foreach ($scheduleRows as $schedule) {
            $schedules[(int) ($schedule['registration_id'] ?? 0)] = $schedule;
        }

        $model = new MaintenanceScheduleModel();
        foreach ($registrations as $registration) {
            $meta = $this->decode($registration['digital_meta_json'] ?? null);
            $maintenance = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();
            $requiredRaw = $maintenance['required'] ?? $maintenance['maintenance_required'] ?? 0;
            $required = $requiredRaw === true || $requiredRaw === 1 || $requiredRaw === '1'
                || strcasecmp((string) $requiredRaw, 'yes') === 0;
            if (!$required) {
                continue;
            }

            $registrationId = (int) ($registration['id'] ?? 0);
            $schedule = $schedules[$registrationId] ?? null;
            $needsSync = !$schedule
                || empty($schedule['maintenance_required'])
                || (string) ($schedule['status'] ?? '') !== 'active'
                || trim((string) ($schedule['next_scheduled_at'] ?? '')) === '';
            if (!$needsSync) {
                continue;
            }

            try {
                $model->syncFromRegistration($user, $registration, $maintenance);
            } catch (\Throwable $e) {
                log_message('error', 'AMS maintenance schedule reconciliation: {message}', array(
                    'message' => $e->getMessage(),
                ));
            }
        }
    }

    protected function generatePhysicalCycles($brandId, array $user)
    {
        // Assignment is intentionally not part of this query. Maintenance belongs
        // to the registered asset, so assigned, department-held and available-pool
        // assets all enter the queue when their configured reminder window opens.
        $schedules = $this->db->table('amserp_maintenance_schedules')
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            ->where('status', 'active')
            ->where('maintenance_required', 1)
            ->where('next_scheduled_at IS NOT NULL', null, false)
            ->get()->getResultArray();

        $created = 0;
        $today = date('Y-m-d');
        foreach ($schedules as $sched) {
            $due = (string) ($sched['next_scheduled_at'] ?? '');
            if ($due === '' || strtotime($due) === false) {
                continue;
            }
            // Appear only from this asset's reminder day (schedule reminder_days), including overdue.
            $reminder = max(1, (int) ($sched['reminder_days'] ?? 7));
            $days = (int) floor((strtotime($due) - strtotime($today)) / 86400);
            if ($days > $reminder) {
                continue;
            }

            $regId = (int) ($sched['registration_id'] ?? 0);
            if ($regId <= 0) {
                continue;
            }
            $registration = $this->db->table('amserp_asset_registrations')
                ->select('lifecycle_status, asset_nature')
                ->where('brand_id', (int) $brandId)
                ->where('id', $regId)
                ->where('deleted', 0)
                ->get(1)->getRowArray();
            if (!$registration
                || strtolower((string) ($registration['asset_nature'] ?? '')) === 'digital'
                || in_array(strtolower((string) ($registration['lifecycle_status'] ?? '')), array('incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired'), true)
            ) {
                continue;
            }

            if ($this->refreshOrSkipExisting($brandId, $regId, $due, $days, 'physical', $sched)) {
                continue;
            }

            $created += $this->insertCycle($brandId, $user, array(
                'schedule_id' => (int) $sched['id'],
                'registration_id' => $regId,
                'display_asset_id' => (string) ($sched['display_asset_id'] ?? ''),
                'asset_name' => (string) ($sched['asset_name'] ?? ''),
                'asset_nature' => 'physical',
                'due_date' => $due,
                'status' => $days < 0 ? 'overdue' : ($days === 0 ? 'due' : 'upcoming'),
                'provider' => (string) ($sched['provider'] ?? ''),
                'estimated_cost' => (float) ($sched['estimated_cost'] ?? 0),
                'checklist_json' => (string) ($sched['checklist_json'] ?? '[]'),
                'details' => array(
                    'frequency' => (string) ($sched['frequency'] ?? ''),
                    'instructions' => (string) ($sched['instructions'] ?? $sched['notes'] ?? ''),
                    'source' => 'automatic_schedule',
                    'assignment_requirement' => 'none',
                    'reminder_days' => $reminder,
                ),
            )) ? 1 : 0;
        }
        return $created;
    }

    /**
     * Digital assets are never maintained here. Cancel leftover digital cycles
     * so they cannot reappear on the Maintenance board.
     */
    protected function retireOpenDigitalCycles($brandId)
    {
        if (!$this->db->tableExists($this->table)) {
            return 0;
        }
        $rows = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('asset_nature', 'digital')
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses)
            ->get()->getResultArray();
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $details = $this->decode($row['details_json'] ?? null);
            $history = $this->decode($row['history_json'] ?? null);
            $details['retired_reason'] = 'Digital assets use Repairs & Renewals, not Maintenance';
            $history[] = array(
                'event' => 'retired_from_maintenance',
                'at' => $now,
                'by' => 'System',
                'note' => 'Removed from Maintenance. Digital subscriptions are renewed on Repairs & Renewals.',
            );
            $this->db->table($this->table)
                ->where('id', (int) $row['id'])
                ->where('brand_id', (int) $brandId)
                ->update(array(
                    'status' => 'cancelled',
                    'completion_notes' => 'Digital assets are not maintained. Use Digital Renewals.',
                    'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => $now,
                ));
        }
        return count($rows);
    }

    /**
     * Any open RenewalRequest for the same registration + expiry owns the lifecycle.
     * Prevents a parallel automatic digital maintenance cycle for the same plan term.
     */
    protected function hasOpenRequestedRenewal($brandId, $registrationId, $expiry)
    {
        if (!$this->db->tableExists('amserp_renewal_requests')) {
            return false;
        }
        $open = array(
            'upcoming', 'due', 'overdue', 'at_risk', 'expired', 'review', 'renew',
            'submitted', 'pending_lead', 'pending_admin_review', 'approved',
            'renewal_in_progress', 'awaiting_access_confirm', 'payment_recorded',
            'finance_pending', 'payment_pending', 'payment_failed', 'on_hold',
        );
        $builder = $this->db->table('amserp_renewal_requests')
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('deleted', 0)
            ->whereIn('status', $open);
        if (trim((string) $expiry) !== '') {
            $builder->where('current_expiry', (string) $expiry);
        }
        return (int) $builder->countAllResults() > 0;
    }

    /**
     * @return bool true when an open/matching cycle already exists (caller should skip insert)
     */
    protected function refreshOrSkipExisting($brandId, $regId, $due, $days, $nature = 'physical', array $source = array())
    {
        $existing = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('registration_id', $regId)
            ->where('due_date', $due)
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        if (!$existing) {
            return false;
        }
        if (strtolower((string) $nature) === 'digital'
            || strtolower((string) ($existing['asset_nature'] ?? '')) === 'digital'
        ) {
            return true;
        }

        $status = $days < 0 ? 'overdue' : ($days === 0 ? 'due' : 'upcoming');
        $existingStatus = strtolower(trim((string) ($existing['status'] ?? '')));

        if (in_array($existingStatus, self::$openStatuses, true)) {
            if (in_array($existingStatus, array('upcoming', 'due', 'overdue'), true)) {
                $this->db->table($this->table)
                    ->where('id', (int) $existing['id'])
                    ->where('brand_id', (int) $brandId)
                    ->update(array(
                        'status' => $status,
                        'asset_nature' => strtolower((string) $nature) === 'digital' ? 'digital' : 'physical',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
            }
            return true;
        }

        /*
         * The unique cycle key includes the due date. Previously any History
         * row with that key was treated as an active task, so Tracking could
         * show "Needs Maintenance" while the Maintenance queue stayed empty.
         */
        if ($existingStatus === 'completed') {
            if (strtolower((string) $nature) !== 'digital') {
                $this->advanceStaleCompletedSchedule($brandId, $existing, $source, $due);
            }
            return true;
        }

        if ($existingStatus === 'cancelled') {
            $details = $this->decode($existing['details_json'] ?? null);
            if (strtolower((string) $nature) === 'digital'
                && (!empty($details['superseded_by_renewal_id']) || !empty($details['superseded_by_renewal_no']))
            ) {
                return true;
            }

            $history = $this->decode($existing['history_json'] ?? null);
            $history[] = array(
                'event' => 'automatic_cycle_reopened',
                'at' => date('Y-m-d H:i:s'),
                'by' => 'System',
                'note' => 'The asset is still due and no active maintenance task exists.',
            );
            $details['reopened_from_cancelled'] = 1;
            $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->where('brand_id', (int) $brandId)
                ->update(array(
                    'status' => $status,
                    'asset_nature' => strtolower((string) $nature) === 'digital' ? 'digital' : 'physical',
                    'scheduled_for' => null,
                    'started_at' => null,
                    'completed_at' => null,
                    'completion_notes' => null,
                    'technician_name' => null,
                    'technician_contact' => null,
                    'work_performed' => null,
                    'parts_replaced' => null,
                    'checklist_result' => null,
                    'asset_condition' => null,
                    'actual_cost' => null,
                    'tax_amount' => null,
                    'total_amount' => null,
                    'invoice_no' => null,
                    'documents_json' => null,
                    'next_maintenance_date' => null,
                    'finance_status' => 'not_required',
                    'erp_finance_request_id' => null,
                    'erp_finance_request_no' => null,
                    'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            return true;
        }

        throw new \RuntimeException(
            'Maintenance cycle ' . (string) ($existing['cycle_no'] ?? ('#' . (int) $existing['id']))
            . ' has unsupported status "' . $existingStatus . '" for due-date reconciliation.'
        );
    }

    /**
     * A completed cycle satisfies its due date. If the schedule was not rolled
     * forward (legacy/incomplete completion), advance it here so Tracking does
     * not continue to advertise a task that correctly belongs only to History.
     */
    protected function advanceStaleCompletedSchedule($brandId, array $cycle, array $source, $due)
    {
        $scheduleId = (int) ($cycle['schedule_id'] ?? $source['id'] ?? 0);
        if ($scheduleId <= 0 || !$this->db->tableExists('amserp_maintenance_schedules')) {
            return;
        }

        $schedule = $this->db->table('amserp_maintenance_schedules')
            ->where('id', $scheduleId)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$schedule || trim((string) ($schedule['next_scheduled_at'] ?? '')) !== trim((string) $due)) {
            return;
        }

        $completedDate = trim((string) ($cycle['completed_at'] ?? ''));
        $completedDate = $completedDate !== '' ? substr($completedDate, 0, 10) : (string) $due;
        $next = trim((string) ($cycle['next_maintenance_date'] ?? ''));
        if ($next === '' || strtotime($next) === false || $next <= $completedDate) {
            $frequency = strtolower(str_replace('-', '_', (string) ($schedule['frequency'] ?? 'quarterly')));
            $modifiers = array(
                'monthly' => '+1 month',
                'quarterly' => '+3 months',
                'half_yearly' => '+6 months',
                'annual' => '+1 year',
            );
            $interval = max(1, (int) ($schedule['interval_days'] ?? 90));
            $modifier = $modifiers[$frequency] ?? ('+' . $interval . ' days');
            $next = (new \DateTimeImmutable($completedDate))->modify($modifier)->format('Y-m-d');
        }

        $reminder = max(1, (int) ($schedule['reminder_days'] ?? 7));
        $days = (int) floor((strtotime($next) - strtotime(date('Y-m-d'))) / 86400);
        $dueStatus = $days < 0 ? 'overdue' : ($days === 0 ? 'due_today' : ($days <= $reminder ? 'due_soon' : 'upcoming'));
        $this->db->table('amserp_maintenance_schedules')
            ->where('id', $scheduleId)
            ->where('brand_id', (int) $brandId)
            ->update(array(
                'last_maintenance_at' => $completedDate,
                'next_scheduled_at' => $next,
                'due_status' => $dueStatus,
                'status' => 'active',
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        $registrationId = (int) ($cycle['registration_id'] ?? $schedule['registration_id'] ?? 0);
        if ($registrationId <= 0 || !$this->db->tableExists('amserp_asset_registrations')) {
            return;
        }
        $registration = $this->db->table('amserp_asset_registrations')
            ->select('digital_meta_json')
            ->where('id', $registrationId)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$registration) {
            return;
        }
        $meta = $this->decode($registration['digital_meta_json'] ?? null);
        if (!is_array($meta['maintenance'] ?? null)) {
            $meta['maintenance'] = array();
        }
        $meta['maintenance']['required'] = 1;
        $meta['maintenance']['last_maintenance'] = $completedDate;
        $meta['maintenance']['next_scheduled'] = $next;
        $meta['maintenance']['current_status'] = 'In Service';
        $this->db->table('amserp_asset_registrations')
            ->where('id', $registrationId)
            ->where('brand_id', (int) $brandId)
            ->update(array(
                'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    protected function findOpenCycleByDueKey($brandId, $registrationId, $due)
    {
        return $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('due_date', (string) $due)
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses)
            ->get(1)->getRowArray();
    }

    protected function insertCycle($brandId, array $user, array $data)
    {
        $now = date('Y-m-d H:i:s');
        $cycleNo = $this->nextNumber($this->table, 'cycle_no', 'MTC-', $brandId);
        $est = (float) ($data['estimated_cost'] ?? 0);
        $details = is_array($data['details'] ?? null) ? $data['details'] : array();
        try {
            $row = array(
                'brand_id' => $brandId,
                'cycle_no' => $cycleNo,
                'schedule_id' => (int) ($data['schedule_id'] ?? 0),
                'registration_id' => (int) ($data['registration_id'] ?? 0),
                'display_asset_id' => (string) ($data['display_asset_id'] ?? ''),
                'asset_name' => (string) ($data['asset_name'] ?? ''),
                'asset_nature' => (string) ($data['asset_nature'] ?? 'physical'),
                'due_date' => (string) ($data['due_date'] ?? ''),
                'status' => (string) ($data['status'] ?? 'due'),
                'provider' => (string) ($data['provider'] ?? ''),
                'estimated_cost' => $est,
                'currency' => 'INR',
                'checklist_json' => (string) ($data['checklist_json'] ?? '[]'),
                'finance_status' => $est > 0 ? 'documents_pending' : 'not_required',
                'history_json' => json_encode(array(array(
                    'event' => 'cycle_created',
                    'at' => $now,
                    'by' => 'System',
                    'note' => 'Automatic maintenance task for due date ' . (string) ($data['due_date'] ?? ''),
                )), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted' => 0,
            );
            $inserted = $this->db->table($this->table)->insert($row);
            if (!$inserted) {
                $error = $this->db->error();
                $message = is_array($error) ? trim((string) ($error['message'] ?? '')) : '';
                throw new \RuntimeException($message !== '' ? $message : 'Database rejected the maintenance cycle.');
            }
            return true;
        } catch (\Throwable $e) {
            // A second request may have created the same unique due cycle.
            if ($this->findOpenCycleByDueKey(
                $brandId,
                (int) ($data['registration_id'] ?? 0),
                (string) ($data['due_date'] ?? '')
            )) {
                return false;
            }
            log_message('error', 'AMS automatic maintenance cycle creation failed: {message}', array(
                'message' => $e->getMessage(),
            ));
            throw new \RuntimeException(
                'Could not create the automatic maintenance task for '
                . (string) ($data['display_asset_id'] ?? $data['asset_name'] ?? 'the due asset')
                . ': ' . $e->getMessage()
            );
        }
    }

    public function applyAction(array $user, $id, $action, array $data = array())
    {
        $this->ensureSchema();
        if ($this->isStaffUser($user)) {
            throw new \RuntimeException('Only Asset Admin may manage scheduled maintenance cycles.');
        }
        $brandId = $this->brandId($user);
        $row = $this->findCycle($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Maintenance cycle not found.');
        }
        if (strtolower((string) ($row['asset_nature'] ?? '')) === 'digital') {
            throw new \RuntimeException('Digital assets have no maintenance. Renew them on Repairs & Renewals.');
        }
        $registration = $this->db->table('amserp_asset_registrations')
            ->select('lifecycle_status')
            ->where('brand_id', $brandId)
            ->where('id', (int) ($row['registration_id'] ?? 0))
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if ($registration && in_array(strtolower((string) ($registration['lifecycle_status'] ?? '')), array('incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('Assets under an unresolved incident, in disposal, disposed, or retired cannot continue through scheduled maintenance.');
        }
        $action = strtolower(trim((string) $action));
        $allowed = array();
        foreach ($this->availableActions($user, $row) as $a) {
            $allowed[] = (string) ($a['code'] ?? '');
        }
        if (!in_array($action, $allowed, true)) {
            throw new \RuntimeException('Action "' . $action . '" is not allowed in the current maintenance stage.');
        }

        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $docs = is_array($row['documents'] ?? null) ? $row['documents'] : array();
        $now = date('Y-m-d H:i:s');
        $update = array(
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        );

        if ($action === 'schedule') {
            $update['status'] = 'scheduled';
            $update['scheduled_for'] = (string) ($data['scheduled_for'] ?? $row['due_date']);
            $update['provider'] = (string) ($data['provider'] ?? $row['provider'] ?? '');
            $history[] = array('event' => 'scheduled', 'at' => $now, 'by' => $this->actorName($user), 'note' => 'Scheduled for ' . $update['scheduled_for']);
        } elseif ($action === 'start') {
            $isDigital = strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital';
            $serviceType = $isDigital
                ? 'paid'
                : strtolower(trim((string) ($data['service_type'] ?? '')));
            if (!$isDigital && !in_array($serviceType, array('warranty', 'paid'), true)) {
                throw new \InvalidArgumentException('Select service type: In Warranty or Paid Service.');
            }
            if (!$isDigital && $serviceType === 'warranty') {
                $this->assertActiveWarranty((int) ($row['registration_id'] ?? 0), date('Y-m-d'));
            }
            $details['service_type'] = $serviceType;
            $details['warranty_covered'] = $serviceType === 'warranty' ? 1 : 0;
            $details['lifecycle_label'] = 'In Maintenance';
            $update['status'] = 'in_maintenance';
            $update['started_at'] = $now;
            $update['scheduled_for'] = (string) ($row['scheduled_for'] ?? $row['due_date'] ?? date('Y-m-d'));
            $update['provider'] = (string) ($data['provider'] ?? $row['provider'] ?? '');
            $update['technician_name'] = (string) ($data['technician_name'] ?? '');
            $update['finance_status'] = $serviceType === 'warranty' ? 'not_required' : 'documents_pending';
            $history[] = array(
                'event' => 'started',
                'at' => $now,
                'by' => $this->actorName($user),
                'note' => $isDigital
                    ? 'Started digital renewal (Paid Service).'
                    : ('Started maintenance — ' . ($serviceType === 'warranty' ? 'In Warranty' : 'Paid Service') . '.'),
            );
            if (!$isDigital) {
                $life = new AssetLifecycleService();
                $life->setAssetUnderMaintenance($user, (string) $row['display_asset_id'], array(
                    'open_repair' => (string) $row['cycle_no'],
                    'current_status' => 'Under Maintenance',
                    'vendor' => (string) ($update['provider'] ?? ''),
                ));
            }
        } elseif ($action === 'update') {
            if (!empty($data['provider'])) {
                $update['provider'] = (string) $data['provider'];
            }
            if (!empty($data['technician_name'])) {
                $update['technician_name'] = (string) $data['technician_name'];
            }
            if (!empty($data['work_performed'])) {
                $update['work_performed'] = (string) $data['work_performed'];
            }
            if (isset($data['estimated_cost'])) {
                $update['estimated_cost'] = (float) $data['estimated_cost'];
            }
            $details['progress_notes'] = (string) ($data['progress_notes'] ?? $data['notes'] ?? '');
            $history[] = array('event' => 'updated', 'at' => $now, 'by' => $this->actorName($user), 'note' => $details['progress_notes']);
        } elseif ($action === 'complete') {
            return $this->completeWork($user, $row, $data, $details, $history, $docs, $now);
        } elseif ($action === 'upload_documents') {
            return $this->uploadDocuments($user, $row, $data, $docs, $history, $now);
        } elseif ($action === 'send_to_finance') {
            return $this->sendToFinanceAndFinalize($user, $row, $data, $details, $history, $docs, $now);
        } elseif ($action === 'sync_finance') {
            return $this->syncFinanceStatus($user, $row, $details, $history, $now);
        } elseif ($action === 'close') {
            return $this->closeMaintenance($user, $row, $data, $details, $history, $now);
        } else {
            throw new \InvalidArgumentException('Unknown maintenance action.');
        }

        $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $update['history_json'] = json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update($update);
        return $this->decorateActions($user, $this->findCycle($brandId, (int) $id));
    }

    /**
     * Mark maintenance work completed.
     * Warranty → work_completed (ready to close, no Finance).
     * Paid → work_completed; receipt upload + Finance handoff required before close.
     */
    protected function completeWork(array $user, array $row, array $data, array $details, array $history, array $docs, $now)
    {
        $brandId = $this->brandId($user);
        $id = (int) $row['id'];
        $isDigital = strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital';

        $serviceType = $isDigital
            ? 'paid'
            : strtolower(trim((string) ($details['service_type'] ?? $data['service_type'] ?? '')));
        if (!$isDigital && !in_array($serviceType, array('warranty', 'paid'), true)) {
            throw new \InvalidArgumentException('Service type must be set when starting maintenance (In Warranty or Paid Service).');
        }
        $actual = max(0.0, (float) ($data['actual_cost'] ?? $row['actual_cost'] ?? $row['estimated_cost'] ?? 0));
        $tax = max(0.0, (float) ($data['tax_amount'] ?? 0));
        if ($serviceType === 'warranty') {
            $actual = 0.0;
            $tax = 0.0;
        }
        $total = max(0.0, (float) ($data['total_amount'] ?? ($actual + $tax)));
        if ($serviceType === 'warranty') {
            $total = 0.0;
        }
        if (($isDigital || $serviceType === 'paid') && $total <= 0) {
            throw new \InvalidArgumentException($isDigital
                ? 'Enter the paid digital renewal amount. Payment receipt must be sent to Finance before closing.'
                : 'Enter the paid maintenance amount. Use In Warranty only when active warranty coverage applies.');
        }
        $completionDate = trim((string) ($data['completion_date'] ?? date('Y-m-d')));
        if ($completionDate === '') {
            $completionDate = date('Y-m-d');
        }
        if (!$isDigital && $serviceType === 'warranty') {
            $this->assertActiveWarranty((int) ($row['registration_id'] ?? 0), $completionDate);
        }

        $next = $this->resolveNextDate($row, $data, $isDigital, $completionDate);

        $work = trim((string) ($data['work_performed'] ?? $data['subscription_renewed'] ?? $row['work_performed'] ?? ''));
        if ($work === '') {
            throw new \InvalidArgumentException($isDigital
                ? 'Describe the subscription renewal / work performed.'
                : 'Describe the maintenance work performed.');
        }

        $update = array(
            'work_performed' => $work,
            'parts_replaced' => (string) ($data['parts_replaced'] ?? ''),
            'checklist_result' => (string) ($data['checklist_result'] ?? ''),
            'asset_condition' => (string) ($data['asset_condition'] ?? $data['access_verification'] ?? ''),
            'provider' => (string) ($data['provider'] ?? $row['provider'] ?? ''),
            'technician_name' => (string) ($data['technician_name'] ?? $row['technician_name'] ?? ''),
            'technician_contact' => (string) ($data['technician_contact'] ?? ''),
            'actual_cost' => $actual,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'invoice_no' => (string) ($data['invoice_no'] ?? $data['invoice'] ?? ''),
            'completion_notes' => (string) ($data['completion_notes'] ?? $data['notes'] ?? ''),
            'next_maintenance_date' => $next,
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
            'status' => 'work_completed',
            'completed_at' => null,
        );

        if ($isDigital) {
            $details['new_plan'] = (string) ($data['new_plan'] ?? $data['product_plan'] ?? '');
            $details['new_expiry'] = (string) ($data['new_expiry'] ?? $data['subscription_expiry'] ?? $next);
            $details['access_verification'] = (string) ($data['access_verification'] ?? $data['asset_condition'] ?? '');
            if ($details['new_expiry'] !== '') {
                $update['next_maintenance_date'] = $details['new_expiry'];
                $next = $details['new_expiry'];
            }
        }

        $details['completion_date'] = $completionDate;
        $details['service_type'] = $serviceType;
        $details['warranty_covered'] = $serviceType === 'warranty' ? 1 : 0;
        $details['previous_due_date'] = (string) ($row['due_date'] ?? '');
        $details['previous_next_date'] = (string) ($row['next_maintenance_date'] ?? '');

        foreach (array('bill_path', 'bill_name', 'payment_receipt_path', 'payment_receipt_name', 'supporting_docs') as $dk) {
            if (isset($data[$dk]) && $data[$dk] !== '') {
                $docs[$dk] = $data[$dk];
            }
        }
        if (!empty($data['invoice_no']) || !empty($data['invoice'])) {
            $docs['invoice_no'] = (string) ($data['invoice_no'] ?? $data['invoice']);
        }

        $hasReceipt = trim((string) ($docs['payment_receipt_path'] ?? $details['payment_receipt_path'] ?? '')) !== '';

        if ($serviceType === 'warranty') {
            $update['finance_status'] = 'not_required';
            $details['lifecycle_label'] = 'Maintenance Completed – Ready to Close';
            $history[] = array(
                'event' => 'work_completed',
                'at' => $now,
                'by' => $this->actorName($user),
                'note' => 'In-warranty work completed. Close maintenance when ready.',
            );
        } else {
            $hasFinance = $this->brandHasFinance($user);
            $finLabels = AmsModuleCapabilities::labels($hasFinance);
            $update['finance_status'] = $hasReceipt ? 'ready_to_send' : 'documents_pending';
            $details['lifecycle_label'] = $hasReceipt
                ? ('Maintenance Completed – ' . $finLabels['send_receipt'])
                : ('Maintenance Completed – '
                    . AmsModuleCapabilities::copy(
                        $hasFinance,
                        'Upload Receipt and Send to Finance',
                        'Upload Receipt and Record Evidence'
                    ));
            $history[] = array(
                'event' => 'work_completed',
                'at' => $now,
                'by' => $this->actorName($user),
                'note' => 'Work completed — '
                    . ($hasReceipt
                        ? (strtolower($finLabels['send']) . ' before closing (total ' . number_format($total, 2) . ').')
                        : ('upload the payment receipt and '
                            . strtolower($finLabels['send'])
                            . ' before closing (total ' . number_format($total, 2) . ').')),
            );
        }

        $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $update['history_json'] = json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $update['documents_json'] = json_encode($docs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db->table($this->table)->where('id', $id)->where('brand_id', $brandId)->update($update);
        return $this->decorateActions($user, $this->findCycle($brandId, $id));
    }

    /**
     * Warranty service may only be selected when Asset Tracking has active
     * coverage on the maintenance completion date.
     */
    protected function assertActiveWarranty($registrationId, $completionDate)
    {
        if ($registrationId <= 0 || !$this->db->tableExists('amserp_asset_registrations')) {
            throw new \RuntimeException('Active warranty coverage could not be verified for this asset. Select Paid service.');
        }
        $reg = $this->db->table('amserp_asset_registrations')
            ->select('digital_meta_json')
            ->where('id', (int) $registrationId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        $meta = $reg ? $this->decode($reg['digital_meta_json'] ?? null) : array();
        $warranty = is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array();
        $status = strtolower(trim((string) ($warranty['status'] ?? '')));
        $end = trim((string) ($warranty['end'] ?? $warranty['expiry'] ?? ''));
        $hasCoverage = $end !== ''
            || trim((string) ($warranty['provider'] ?? '')) !== ''
            || in_array($status, array('active', 'extended'), true);
        $completionTs = strtotime((string) $completionDate);
        $endTs = $end !== '' ? strtotime($end) : false;
        if (!$hasCoverage
            || in_array($status, array('expired', 'cancelled', 'inactive'), true)
            || ($endTs !== false && $completionTs !== false && $endTs < $completionTs)
        ) {
            throw new \RuntimeException('Warranty is not active on the maintenance completion date. Select Paid service and send the receipt to Finance.');
        }
    }

    protected function resolveNextDate(array $row, array $data, $isDigital, $completionDate)
    {
        $next = trim((string) ($data['next_maintenance_date'] ?? $data['new_expiry'] ?? $data['subscription_expiry'] ?? ''));
        if ($next !== '') {
            return $next;
        }
        if ($isDigital) {
            return '';
        }
        $sched = null;
        if ((int) ($row['schedule_id'] ?? 0) > 0) {
            $sched = $this->db->table('amserp_maintenance_schedules')
                ->where('id', (int) $row['schedule_id'])->get(1)->getRowArray();
        }
        $frequency = strtolower(str_replace('-', '_', (string) ($sched['frequency'] ?? ($row['details']['frequency'] ?? 'quarterly'))));
        $modifiers = array(
            'monthly' => '+1 month',
            'quarterly' => '+3 months',
            'half_yearly' => '+6 months',
            'annual' => '+1 year',
        );
        $interval = max(1, (int) ($sched['interval_days'] ?? 90));
        $modifier = $modifiers[$frequency] ?? ('+' . $interval . ' days');
        return (new \DateTimeImmutable($completionDate))->modify($modifier)->format('Y-m-d');
    }

    protected function uploadDocuments(array $user, array $row, array $data, array $docs, array $history, $now)
    {
        $brandId = $this->brandId($user);
        $id = (int) $row['id'];
        foreach (array('bill_path', 'bill_name', 'payment_receipt_path', 'payment_receipt_name', 'supporting_docs', 'invoice_no') as $dk) {
            if (isset($data[$dk]) && $data[$dk] !== '') {
                $docs[$dk] = $data[$dk];
            }
        }
        if (!empty($data['invoice_no']) || !empty($data['invoice'])) {
            $docs['invoice_no'] = (string) ($data['invoice_no'] ?? $data['invoice']);
        }
        $fin = ((float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0) > 0)
            ? (trim((string) ($docs['payment_receipt_path'] ?? '')) !== '' ? 'ready_to_send' : 'documents_pending')
            : 'not_required';
        $history[] = array('event' => 'documents_uploaded', 'at' => $now, 'by' => $this->actorName($user));
        $this->db->table($this->table)->where('id', $id)->where('brand_id', $brandId)->update(array(
            'documents_json' => json_encode($docs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'finance_status' => $fin,
            'invoice_no' => (string) ($docs['invoice_no'] ?? $row['invoice_no'] ?? ''),
            'updated_at' => $now,
            'updated_by_user_id' => $this->actorId($user),
        ));
        return $this->decorateActions($user, $this->findCycle($brandId, $id));
    }

    /**
     * Send payment receipt to Finance. Does not close the record —
     * Close Maintenance becomes available only after a successful handoff.
     */
    protected function sendToFinanceAndFinalize(array $user, array $row, array $data, array $details, array $history, array $docs, $now)
    {
        $brandId = $this->brandId($user);
        $id = (int) $row['id'];
        $financeCap = $this->knownFinanceCapability($user);
        $hasFinance = !empty($financeCap['available']);
        $finLabels = AmsModuleCapabilities::labels($financeCap);
        $st = strtolower((string) ($row['status'] ?? ''));
        if ($st !== 'work_completed') {
            throw new \RuntimeException('Mark maintenance completed before recording payment evidence.');
        }
        $serviceType = strtolower(trim((string) ($details['service_type'] ?? '')));
        if ($serviceType === 'warranty') {
            throw new \RuntimeException('In-warranty maintenance does not require payment evidence. Use Close Maintenance.');
        }
        $amount = (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0);
        if ($amount <= 0) {
            throw new \RuntimeException('Payment evidence requires amount greater than zero.');
        }
        if (strtolower((string) ($row['finance_status'] ?? '')) === 'sent'
            && !empty($row['erp_finance_request_id'])
        ) {
            throw new \RuntimeException('Payment evidence already recorded (' . ($row['erp_finance_request_no'] ?? '') . ').');
        }
        if (trim((string) ($docs['payment_receipt_path'] ?? '')) === '') {
            throw new \RuntimeException('Attach the payment receipt before ' . strtolower($finLabels['send']) . '.');
        }

        $financeService = new AssetLifecycleFinanceService();
        try {
            $result = $financeService->sendToFinance($user, 'maintenance', $id, array_merge($data, array(
                'notes' => (string) ($data['finance_notes'] ?? $data['notes'] ?? $row['completion_notes'] ?? ''),
            )));
            if (!$hasFinance && empty($result['ams_self_confirmed'])) {
                $financeService->amsConfirmHandoff($user, 'maintenance', $id, array(
                    'notes' => 'Confirmed in Asset Management (Finance module not connected for this brand).',
                ));
                $result['ams_self_confirmed'] = true;
            }
        } catch (\Throwable $e) {
            $details['finance_handoff_error'] = $e->getMessage();
            $history[] = array(
                'event' => 'finance_handoff_failed',
                'at' => $now,
                'by' => $this->actorName($user),
                'note' => $e->getMessage(),
            );
            $this->db->table($this->table)->where('id', $id)->where('brand_id', $brandId)->update(array(
                'status' => 'work_completed',
                'finance_status' => 'documents_pending',
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
                'updated_by_user_id' => $this->actorId($user),
            ));
            throw new \RuntimeException(
                AmsModuleCapabilities::copy(
                    $hasFinance,
                    'Finance handoff failed: ',
                    'Payment evidence recording failed: '
                ) . $e->getMessage() . ' Close remains disabled until this step succeeds.'
            );
        }

        $erpId = (int) ($result['erp_finance_request_id'] ?? 0);
        $erpNo = (string) ($result['erp_finance_request_no'] ?? '');

        unset($details['finance_handoff_error']);
        $financeStatus = !empty($result['ams_self_confirmed']) ? 'confirmed' : 'sent';
        $details['lifecycle_label'] = $hasFinance
            ? 'Finance Decision Pending'
            : 'Payment Evidence Recorded – Ready to Close';
        $details['finance_request_id'] = $erpId;
        $details['finance_request_no'] = $erpNo;
        $history[] = array(
            'event' => 'finance_handoff_sent',
            'at' => $now,
            'by' => $this->actorName($user),
            'note' => ($hasFinance ? 'Payment receipt sent to Finance' : 'Payment evidence recorded in Asset Management')
                . ($erpNo !== '' ? (' (' . $erpNo . ')') : '')
                . ($financeStatus === 'confirmed'
                    ? '. Close Maintenance is now available.'
                    : '. Finance must complete the shared request before maintenance can close.'),
        );

        $this->db->table($this->table)->where('id', $id)->where('brand_id', $brandId)->update(array(
            'status' => 'work_completed',
            'finance_status' => $financeStatus,
            'erp_finance_request_id' => $erpId > 0 ? $erpId : null,
            'erp_finance_request_no' => $erpNo !== '' ? $erpNo : null,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
            'updated_by_user_id' => $this->actorId($user),
        ));

        $out = $this->decorateActions($user, $this->findCycle($brandId, $id));
        $out['finance_result'] = $result;
        return $out;
    }

    protected function syncFinanceStatus(array $user, array $row, array $details, array $history, $now)
    {
        $result = (new AssetLifecycleFinanceService())->syncHandoff($user, 'maintenance', (int) $row['id']);
        $status = !empty($result['rejected']) ? 'rejected' : (!empty($result['confirmed']) ? 'confirmed' : 'sent');
        $details['lifecycle_label'] = $status === 'confirmed'
            ? 'Finance Completed – Ready to Close'
            : ($status === 'rejected' ? 'Finance Rejected – Action Required' : 'Finance Decision Pending');
        $history[] = array(
            'event' => 'finance_status_refreshed',
            'at' => $now,
            'by' => $this->actorName($user),
            'note' => $status === 'confirmed' ? 'Finance completed the shared request.' : ($status === 'rejected' ? 'Finance rejected the shared request.' : 'Finance request is still pending.'),
        );
        $this->db->table($this->table)
            ->where('id', (int) $row['id'])
            ->where('brand_id', $this->brandId($user))
            ->update(array(
                'finance_status' => $status,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
        return $this->decorateActions($user, $this->findCycle($this->brandId($user), (int) $row['id']));
    }

    /**
     * Close maintenance after work is done.
     * Warranty: allowed after Mark Completed.
     * Paid: allowed only after payment receipt has been sent to Finance.
     */
    protected function closeMaintenance(array $user, array $row, array $data, array $details, array $history, $now)
    {
        $brandId = $this->brandId($user);
        $id = (int) $row['id'];
        $st = strtolower((string) ($row['status'] ?? ''));
        if ($st !== 'work_completed') {
            throw new \RuntimeException('Mark maintenance completed before closing.');
        }

        $isDigital = strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital';
        $serviceType = strtolower(trim((string) ($details['service_type'] ?? '')));
        if ($isDigital) {
            $serviceType = 'paid';
        }
        $fin = strtolower(trim((string) ($row['finance_status'] ?? '')));
        $total = (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0);

        $isWarranty = (!$isDigital && $serviceType === 'warranty')
            || (!$isDigital && $serviceType === '' && ($fin === 'not_required' || $total <= 0));
        $paidReady = ($isDigital || $serviceType === 'paid' || $serviceType === 'digital_renewal')
            && in_array($fin, array('confirmed', 'acknowledged', 'approved', 'payment_completed'), true);

        if (!$isWarranty && !$paidReady) {
            throw new \RuntimeException(
                'Paid-service maintenance cannot be closed until Finance completes the shared request or the authorized AMS fallback records payment.'
            );
        }

        $next = (string) ($row['next_maintenance_date'] ?? '');
        $completionDate = (string) ($details['completion_date'] ?? date('Y-m-d'));
        $amount = $isWarranty ? 0.0 : (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0);

        $details['lifecycle_label'] = 'Completed';
        $history[] = array(
            'event' => 'closed',
            'at' => $now,
            'by' => $this->actorName($user),
            'note' => $isWarranty
                ? 'In-warranty maintenance closed.'
                : 'Maintenance closed after Finance receipt handoff.',
        );
        $history[] = array('event' => 'completed', 'at' => $now, 'by' => $this->actorName($user));

        $this->db->table($this->table)->where('id', $id)->where('brand_id', $brandId)->update(array(
            'status' => 'completed',
            'completed_at' => $now,
            'finance_status' => $isWarranty ? 'not_required' : $fin,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
            'updated_by_user_id' => $this->actorId($user),
        ));

        $this->finalizeAssetAfterCompletion(
            $user,
            array_merge($row, array(
                'status' => 'completed',
                'provider' => $row['provider'],
                'work_performed' => $row['work_performed'],
                'erp_finance_request_no' => $row['erp_finance_request_no'] ?? ($details['finance_request_no'] ?? ''),
            )),
            $next,
            $completionDate,
            $amount,
            $isDigital,
            $details
        );

        return $this->decorateActions($user, $this->findCycle($brandId, $id));
    }

    /**
     * After terminal completion: update schedule, registration meta, restore asset (physical).
     */
    protected function finalizeAssetAfterCompletion(array $user, array $row, $next, $completionDate, $actual, $isDigital, array $details)
    {
        $brandId = $this->brandId($user);
        $now = date('Y-m-d H:i:s');
        $next = trim((string) $next);

        if (!$isDigital && (int) ($row['schedule_id'] ?? 0) > 0) {
            $this->db->table('amserp_maintenance_schedules')
                ->where('id', (int) $row['schedule_id'])
                ->where('brand_id', $brandId)
                ->update(array(
                    'last_maintenance_at' => $completionDate,
                    'next_scheduled_at' => $next !== '' ? $next : null,
                    'due_status' => $next !== '' ? 'upcoming' : 'upcoming',
                    'provider' => (string) ($row['provider'] ?? ''),
                    'status' => 'active',
                    'updated_at' => $now,
                ));
        }

        $life = new AssetLifecycleService();
        if ($isDigital) {
            try {
                $reg = $this->db->table('amserp_asset_registrations')->where('id', (int) $row['registration_id'])->get(1)->getRowArray();
                if ($reg) {
                    $meta = $this->decode($reg['digital_meta_json'] ?? null);
                    if (!empty($details['new_plan'])) {
                        $meta['plan_edition'] = $details['new_plan'];
                        $meta['plan'] = $details['new_plan'];
                    }
                    if ($next !== '') {
                        $meta['expiry_date'] = $next;
                        $meta['subscription_end'] = $next;
                        $meta['renewal_date'] = $next;
                    }
                    $this->db->table('amserp_asset_registrations')->where('id', (int) $reg['id'])->update(array(
                        'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => $now,
                    ));
                }
            } catch (\Throwable $e) {
            }
        } else {
            $life->restoreAssetAfterService($user, (string) $row['display_asset_id'], array(
                'last_maintenance' => $completionDate,
                'next_scheduled' => $next,
                'current_status' => 'In Service',
                'open_repair' => '',
                'repair_cost' => (string) $actual,
                'vendor' => (string) ($row['provider'] ?? ''),
                'history_entry' => array(
                    'cycle_no' => (string) ($row['cycle_no'] ?? ''),
                    'outcome' => 'scheduled_maintenance_completed',
                    'at' => $now,
                ),
            ));
        }

        try {
            $reg = $this->db->table('amserp_asset_registrations')->where('id', (int) $row['registration_id'])->get(1)->getRowArray();
            if ($reg) {
                $meta = $this->decode($reg['digital_meta_json'] ?? null);
                if (!is_array($meta['maintenance'] ?? null)) {
                    $meta['maintenance'] = array();
                }
                $meta['maintenance']['last_maintenance'] = $completionDate;
                $meta['maintenance']['next_scheduled'] = $next;
                $meta['maintenance']['current_status'] = 'Available';
                $meta['maintenance']['open_repair'] = '';
                $hist = is_array($meta['maintenance']['history'] ?? null) ? $meta['maintenance']['history'] : array();
                $hist[] = array(
                    'cycle_no' => (string) ($row['cycle_no'] ?? ''),
                    'completed_at' => $now,
                    'due_date' => (string) ($row['due_date'] ?? ''),
                    'next_date' => $next,
                    'work' => (string) ($row['work_performed'] ?? ''),
                    'cost' => $actual,
                    'provider' => (string) ($row['provider'] ?? ''),
                    'finance_ref' => (string) ($row['erp_finance_request_no'] ?? $details['finance_request_no'] ?? ''),
                );
                $meta['maintenance']['history'] = array_slice($hist, -40);
                $this->db->table('amserp_asset_registrations')->where('id', (int) $reg['id'])->update(array(
                    'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at' => $now,
                ));
            }
        } catch (\Throwable $e) {
        }
    }

    public function attachReceipt(array $user, $id, array $file, $docKind = 'payment_receipt')
    {
        $brandId = $this->brandId($user);
        $row = $this->findCycle($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Maintenance cycle not found.');
        }
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Document file is required.');
        }
        if ((int) ($file['size'] ?? 0) > 10485760) {
            throw new \InvalidArgumentException('File exceeds 10 MB.');
        }
        $kind = in_array($docKind, array('payment_receipt', 'bill', 'supporting'), true) ? $docKind : 'payment_receipt';
        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUploadAsPdf($file, $user, 'maintenance', (int) $row['id'], $kind);
        $rel = $storedFile['relative_path'];
        $stored = $storedFile['stored_name'];
        $displayName = (string) ($storedFile['original_name'] ?? ($file['name'] ?? $stored));
        $docs = is_array($row['documents'] ?? null) ? $row['documents'] : array();
        if ($kind === 'bill') {
            $docs['bill_path'] = $rel;
            $docs['bill_name'] = $displayName;
        } elseif ($kind === 'supporting') {
            $list = is_array($docs['supporting_docs'] ?? null) ? $docs['supporting_docs'] : array();
            $list[] = array('path' => $rel, 'name' => $displayName);
            $docs['supporting_docs'] = $list;
        } else {
            $docs['payment_receipt_path'] = $rel;
            $docs['payment_receipt_name'] = $displayName;
        }
        $docs['invoice_no'] = (string) ($row['invoice_no'] ?? $docs['invoice_no'] ?? '');
        $fin = ((float) ($row['total_amount'] ?? $row['actual_cost'] ?? $row['estimated_cost'] ?? 0) > 0)
            ? (trim((string) ($docs['payment_receipt_path'] ?? '')) !== '' ? 'ready_to_send' : 'documents_pending')
            : 'not_required';
        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $history[] = array(
            'event' => 'document_attached',
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($user),
            'note' => $kind . ': ' . $displayName,
        );
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'documents_json' => json_encode($docs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'finance_status' => $fin,
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by_user_id' => $this->actorId($user),
        ));

        // Mirror onto Asset Tracking documents (PDF ledger).
        try {
            $regId = (int) ($row['registration_id'] ?? 0);
            if ($regId > 0) {
                $docType = $kind === 'bill' ? 'bill' : ($kind === 'supporting' ? 'other' : 'receipt');
                $invoiceNo = trim((string) ($docs['invoice_no'] ?? ''));
                $note = 'Maintenance ' . $docType
                    . ($invoiceNo !== '' ? (' · Invoice ' . $invoiceNo) : '')
                    . ' · ' . (string) ($row['cycle_no'] ?? ('#' . $id));
                (new AssetRegistryModel())->registerStoredAssetDocument($user, $regId, array(
                    'doc_type' => $docType,
                    'file_name' => $displayName,
                    'stored_name' => $stored,
                    'relative_path' => $rel,
                    'mime_type' => (string) ($storedFile['mime'] ?? 'application/pdf'),
                    'file_size' => (int) ($storedFile['size'] ?? 0),
                    'notes' => $note,
                    'source' => 'maintenance',
                    'source_id' => (int) $id,
                ));
            }
        } catch (\Throwable $e) {
        }

        return $this->decorateActions($user, $this->findCycle($brandId, (int) $id));
    }

    public function availableActions(array $user, array $row)
    {
        if ($this->isStaffUser($user)) {
            return array();
        }
        if (!in_array(strtolower((string) ($user['role'] ?? '')), array('owner', 'admin', 'manager'), true)) {
            return array();
        }
        $st = strtolower((string) ($row['status'] ?? ''));
        $actions = array();
        $isDigital = strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital';
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $serviceType = strtolower(trim((string) ($details['service_type'] ?? '')));
        if ($isDigital) {
            $serviceType = 'paid';
        }
        $fin = strtolower(trim((string) ($row['finance_status'] ?? '')));
        $docs = is_array($row['documents'] ?? null) ? $row['documents'] : array();
        $hasReceipt = trim((string) ($docs['payment_receipt_path'] ?? '')) !== '';
        $financeUnknown = !empty($row['finance_unknown']);
        $hasFinance = array_key_exists('has_finance', $row)
            ? !empty($row['has_finance'])
            : $this->brandHasFinance($user);
        $finLabels = AmsModuleCapabilities::labels($hasFinance);

        if (in_array($st, array('upcoming', 'due', 'overdue', 'scheduled'), true)) {
            $actions[] = array(
                'code' => 'start',
                'label' => 'Start Maintenance',
                'tone' => 'primary',
            );
        }
        if ($st === 'in_maintenance') {
            $actions[] = array(
                'code' => 'complete',
                'label' => 'Mark Maintenance Completed',
                'tone' => 'primary',
            );
        }
        if ($st === 'work_completed') {
            $isWarrantyFlow = $serviceType === 'warranty'
                || ($serviceType === '' && ($fin === 'not_required' || (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0) <= 0) && !$isDigital);
            if ($isWarrantyFlow) {
                $actions[] = array('code' => 'close', 'label' => 'Close Maintenance', 'tone' => 'primary');
            } else {
                // Paid Service: one action uploads receipt (if needed) and records evidence / sends to Finance.
                if (in_array($fin, array('ready_to_send', 'documents_pending', 'correction_required', 'rejected', ''), true)
                    && (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0) > 0
                    && !$financeUnknown
                ) {
                    $actions[] = array(
                        'code' => 'send_to_finance',
                        'label' => $hasReceipt
                            ? $finLabels['send_receipt']
                            : AmsModuleCapabilities::copy(
                                $hasFinance,
                                'Upload Receipt and Send to Finance',
                                'Upload Receipt and Record Evidence'
                            ),
                        'tone' => 'primary',
                    );
                }
                if ($fin === 'sent' && $hasFinance) {
                    $actions[] = array('code' => 'sync_finance', 'label' => 'Refresh Finance Status', 'tone' => 'secondary');
                }
                if (in_array($fin, array('confirmed', 'acknowledged', 'approved', 'payment_completed'), true)) {
                    $actions[] = array('code' => 'close', 'label' => 'Close Maintenance', 'tone' => 'primary');
                }
            }
        }
        return $actions;
    }

    protected function decorateActions(array $user, array $row)
    {
        $financeCap = $this->financeCapability($user);
        $hasFinance = !empty($financeCap['available']);
        $row['has_finance'] = $hasFinance;
        $row['finance_unknown'] = !empty($financeCap['unknown']);
        $row['available_actions'] = $this->availableActions($user, $row);
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $customLabel = trim((string) ($details['lifecycle_label'] ?? ''));
        if ($customLabel !== '' && !$hasFinance && empty($financeCap['unknown'])) {
            $customLabel = str_replace(
                array(
                    'Upload Payment Receipt',
                    'Send Receipt to Finance',
                    'Send to Finance',
                    'Finance Receipt Sent',
                    'Finance Handoff Pending',
                ),
                array(
                    'Upload Receipt and Record Evidence',
                    'Record payment evidence',
                    'Record payment evidence',
                    'Payment Evidence Recorded',
                    'Payment Evidence Pending',
                ),
                $customLabel
            );
        }
        $row['lifecycle_label'] = $customLabel !== '' ? $customLabel : $this->label($row['status'] ?? '');
        $row['service_type'] = strtolower(trim((string) ($details['service_type'] ?? '')));
        $row['finance_link_label'] = AssetLifecycleService::financeLinkLabel($row['finance_status'] ?? 'not_required', $hasFinance);
        $row['queue'] = in_array(strtolower((string) ($row['status'] ?? '')), self::$historyStatuses, true)
            ? 'history'
            : (strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital' ? 'digital' : 'physical');
        $row['is_history'] = $row['queue'] === 'history';
        $row['is_active'] = !$row['is_history'];
        return $row;
    }

    protected function hydrate(array $row)
    {
        $row['checklist'] = $this->decode($row['checklist_json'] ?? null);
        $row['history'] = $this->decode($row['history_json'] ?? null);
        $row['details'] = $this->decode($row['details_json'] ?? null);
        $row['documents'] = $this->decode($row['documents_json'] ?? null);
        if (!isset($row['asset_nature']) || trim((string) $row['asset_nature']) === '') {
            $src = (string) (($row['details']['source'] ?? ''));
            $row['asset_nature'] = (strpos($src, 'digital') !== false) ? 'digital' : 'physical';
        }
        unset($row['checklist_json'], $row['history_json'], $row['details_json'], $row['documents_json']);
        return $row;
    }

    protected function kpis($brandId)
    {
        $out = array(
            'upcoming' => 0, 'due' => 0, 'overdue' => 0, 'scheduled' => 0,
            'in_maintenance' => 0, 'work_completed' => 0, 'completed' => 0,
            'active' => 0, 'history' => 0, 'physical_active' => 0, 'digital_active' => 0,
            'total' => 0,
        );
        try {
            $rows = $this->db->table($this->table)
                ->select('status, asset_nature, COUNT(*) AS c')
                ->where('brand_id', (int) $brandId)->where('deleted', 0)
                ->groupBy('status, asset_nature')->get()->getResultArray();
            foreach ($rows as $r) {
                $st = strtolower((string) ($r['status'] ?? ''));
                $nature = strtolower((string) ($r['asset_nature'] ?? 'physical'));
                $n = (int) ($r['c'] ?? 0);
                if ($nature === 'digital') {
                    continue;
                }
                $out['total'] += $n;
                if (isset($out[$st])) {
                    $out[$st] += $n;
                }
                if (in_array($st, self::$openStatuses, true)) {
                    $out['active'] += $n;
                    $out['physical_active'] += $n;
                }
                if (in_array($st, self::$historyStatuses, true)) {
                    $out['history'] += $n;
                }
            }
        } catch (\Throwable $e) {
            // Older schema without asset_nature — fall back.
            try {
                $rows = $this->db->table($this->table)->select('status, COUNT(*) AS c')
                    ->where('brand_id', (int) $brandId)->where('deleted', 0)
                    ->groupBy('status')->get()->getResultArray();
                foreach ($rows as $r) {
                    $st = strtolower((string) ($r['status'] ?? ''));
                    $n = (int) ($r['c'] ?? 0);
                    $out['total'] += $n;
                    if (isset($out[$st])) {
                        $out[$st] += $n;
                    }
                    if (in_array($st, self::$openStatuses, true)) {
                        $out['active'] += $n;
                        $out['physical_active'] += $n;
                    }
                    if (in_array($st, self::$historyStatuses, true)) {
                        $out['history'] += $n;
                    }
                }
            } catch (\Throwable $e2) {
            }
        }
        return $out;
    }

    protected function label($status)
    {
        $map = array(
            'upcoming' => 'Upcoming',
            'due' => 'Due',
            'overdue' => 'Overdue',
            'scheduled' => 'Scheduled',
            'in_maintenance' => 'In Maintenance',
            'work_completed' => 'Maintenance Completed',
            'completed' => 'Closed',
            'cancelled' => 'Cancelled',
        );
        $s = strtolower((string) $status);
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s));
    }

    protected function isStaffUser($user)
    {
        $role = strtolower((string) (is_array($user) ? ($user['role'] ?? 'viewer') : 'viewer'));
        return in_array($role, array('viewer', 'staff', 'employee', 'operator', 'restricted'), true);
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

    protected function scopePhysicalOnly($builder)
    {
        $builder->groupStart()
            ->where('asset_nature', 'physical')
            ->orWhere('asset_nature', '')
            ->orWhere('asset_nature IS NULL', null, false)
            ->groupEnd();
        return $builder;
    }

    public function ensureSchema()
    {
        parent::ensureSchema();
        if (!$this->db->tableExists($this->table)) {
            throw new \RuntimeException('AMS maintenance schema is not installed. Run the controlled AMS schema upgrade.');
        }
        $fields = $this->db->getFieldNames($this->table);
        if (!in_array('asset_nature', $fields, true)) {
            throw new \RuntimeException('AMS maintenance schema upgrade is required (asset_nature).');
        }
    }
}

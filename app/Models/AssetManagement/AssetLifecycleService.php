<?php

namespace App\Models\AssetManagement;

/**
 * Orchestrates Maintenance, Repair, Warranty and Renewal side-effects.
 * Reuses amserp_ops_tickets, digital_meta_json, erp_requests, and asset events.
 * PHP 7.4 compatible.
 */
class AssetLifecycleService extends AssetManagementBaseModel
{
    /** @var array */
    protected static $maintenanceOpenStatuses = array(
        'pending_lead', 'submitted', 'under_review', 'more_info_required', 'approved',
        'waiting_handover', 'received_for_repair', 'under_diagnosis',
        'waiting_warranty', 'waiting_finance', 'waiting_procurement',
        'waiting_parts', 'under_repair', 'vendor_service', 'testing',
        'in_progress', 'acknowledged', 'on_hold', 'finance_rejected',
        'returned_to_service', 'repair_work_completed',
    );

    /** @var array */
    protected static $maintenanceTerminal = array(
        'completed', 'closed', 'rejected', 'cancelled', 'beyond_repair', 'resolved',
    );

    /** Staff-facing status labels for maintenance / repair tickets. */
    public static function staffStatusLabel($internal, $hasFinance = true)
    {
        $s = strtolower(trim((string) $internal));
        $handoff = AmsModuleCapabilities::labels((bool) $hasFinance)['handoff_pending'];
        $map = array(
            'pending_lead' => 'Pending Lead Review',
            'submitted' => 'Pending Admin Review',
            'under_review' => 'Pending Admin Review',
            'more_info_required' => 'Information Requested',
            'approved' => 'Approved',
            'waiting_handover' => 'In Repair',
            'received_for_repair' => 'In Repair',
            'under_diagnosis' => 'In Repair',
            'waiting_warranty' => 'In Repair',
            'waiting_finance' => 'In Repair',
            'waiting_procurement' => 'In Repair',
            'waiting_parts' => 'In Repair',
            'under_repair' => 'In Repair',
            'vendor_service' => 'In Repair',
            'in_progress' => 'In Repair',
            'testing' => 'In Repair',
            'resolved' => 'Completed',
            'returned_to_service' => $handoff,
            'repair_work_completed' => $handoff,
            'completed' => 'Completed',
            'closed' => 'Completed',
            'rejected' => 'Rejected',
            'beyond_repair' => 'Beyond Repair',
            'cancelled' => 'Cancelled',
            'on_hold' => 'In Repair',
            'finance_rejected' => $handoff,
        );
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s));
    }

    /** Linked Finance status — never mixed into operational repair/renewal status. */
    public static function financeLinkLabel($status, $hasFinance = true)
    {
        return AmsModuleCapabilities::financeStatusLabel($status, (bool) $hasFinance);
    }

    public function policies($brandId)
    {
        $this->ensureSchema();
        $brandId = (int) $brandId;
        $out = array(
            'department_approval_limit' => 5000,
            'finance_approval_limit' => 25000,
            'procurement_required_above' => 100000,
            'quotation_count_required' => 2,
            'renewal_alert_days' => array(60, 30, 15, 7),
            'maintenance_alert_days' => array(60, 30, 15, 7),
            'warranty_alert_days' => array(60, 30, 15, 7),
        );
        try {
            if (!$this->db->tableExists('amserp_lifecycle_policies')) {
                return $out;
            }
            $rows = $this->db->table('amserp_lifecycle_policies')
                ->whereIn('brand_id', array($brandId, 0, 1))
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $key = (string) ($row['policy_key'] ?? '');
                $val = (string) ($row['policy_value'] ?? '');
                if ($key === '' || $val === '') {
                    continue;
                }
                if (substr($key, -5) === '_days') {
                    $parts = array_filter(array_map('intval', explode(',', $val)));
                    $out[$key] = array_values($parts);
                } elseif (is_numeric($val)) {
                    $out[$key] = (float) $val;
                } else {
                    $out[$key] = $val;
                }
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    public function approvalRouteForAmount($brandId, $amount)
    {
        $p = $this->policies($brandId);
        $amount = (float) $amount;
        if ($amount <= 0) {
            return 'none';
        }
        if ($amount > (float) $p['procurement_required_above']) {
            return 'procurement';
        }
        if ($amount > (float) $p['finance_approval_limit']) {
            return 'finance';
        }
        if ($amount > (float) $p['department_approval_limit']) {
            return 'finance';
        }
        return 'department';
    }

    /**
     * Assets staff may report for repair: own custody + department/location assets in their dept.
     */
    public function listReportableAssets(array $user, $nature = '', $limit = 150)
    {
        $registry = new AssetRegistryModel();
        $brandId = $this->brandId($user);
        $userId = $this->actorId($user);
        $role = strtolower((string) ($user['role'] ?? ''));
        $isAdmin = in_array($role, array('owner', 'admin', 'manager'), true);
        $natureNorm = strtolower(trim((string) $nature));

        // Admins manage brand-wide digital renewals (not only personal custody).
        if ($isAdmin && $natureNorm === 'digital') {
            $listed = $registry->listRegistered($brandId, array(
                'nature' => 'digital',
                'limit' => max(50, (int) $limit),
            ));
            $rows = array();
            foreach (($listed['rows'] ?? array()) as $t) {
                $life = strtolower((string) ($t['lifecycle_status'] ?? ''));
                if (in_array($life, array('missing', 'lost', 'disposal_pending', 'disposed', 'retired'), true)) {
                    continue;
                }
                $digital = is_array($t['digital_details'] ?? null) ? $t['digital_details'] : array();
                if (!$digital) {
                    try {
                        $regRow = $this->db->table('amserp_asset_registrations')
                            ->select('digital_meta_json')
                            ->where('id', (int) ($t['registration_id'] ?? 0))
                            ->get(1)->getRowArray();
                        $digital = $this->decodeJson($regRow['digital_meta_json'] ?? null);
                    } catch (\Throwable $e) {
                        $digital = array();
                    }
                }
                $expiry = (string) ($digital['expiry_date'] ?? $digital['subscription_end'] ?? $digital['renewal_date'] ?? $t['expiry_date'] ?? '');
                $rows[] = array(
                    'assignment_id' => (int) ($t['active_assignment_id'] ?? 0),
                    'registration_id' => (int) ($t['registration_id'] ?? 0),
                    'asset_id' => (string) ($t['asset_id'] ?? ''),
                    'asset_name' => (string) ($t['asset_name'] ?? ''),
                    'asset_nature' => 'digital',
                    'category' => (string) ($t['category'] ?? ''),
                    'assignment_scope' => (string) ($t['assignment_scope'] ?? 'employee'),
                    'department_name' => (string) ($t['department_name'] ?? ''),
                    'location_name' => (string) ($t['location'] ?? ''),
                    'employee_name' => (string) ($t['assigned_to'] ?? ''),
                    'employee_user_id' => (int) ($t['assigned_to_user_id'] ?? 0),
                    'lifecycle_status' => $life,
                    'warranty' => array(),
                    'maintenance' => array(),
                    'auto_renewal' => !empty($digital['auto_renewal']) ? 1 : 0,
                    'expiry_date' => $expiry,
                    'current_expiry' => $expiry,
                    'product_plan' => (string) ($digital['plan_edition'] ?? $digital['plan'] ?? $digital['product_service'] ?? ''),
                    'digital_meta' => $digital,
                    'in_my_custody' => 0,
                );
            }
            foreach ($rows as &$r) {
                if (!empty($r['expiry_date'])) {
                    try {
                        $end = new \DateTimeImmutable(substr((string) $r['expiry_date'], 0, 10));
                        $today = new \DateTimeImmutable('today');
                        $r['days_remaining'] = (int) $today->diff($end)->format('%r%a');
                    } catch (\Throwable $e) {
                        $r['days_remaining'] = null;
                    }
                } else {
                    $r['days_remaining'] = null;
                }
            }
            unset($r);
            return $rows;
        }

        $listOpts = array();
        if ($role === 'operator') {
            $deptId = (int) ($user['department_id'] ?? 0);
            if ($deptId > 0) {
                $listOpts['include_team'] = true;
                $listOpts['team_user_ids'] = (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, 0);
            }
        }
        $rows = $registry->listAssignedToUser($brandId, $userId, $limit, $listOpts);
        foreach ($rows as &$r) {
            $regId = (int) ($r['registration_id'] ?? 0);
            if ($regId > 0) {
                try {
                    $reg = $this->db->table('amserp_asset_registrations')->where('id', $regId)->get(1)->getRowArray();
                    if ($reg) {
                        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
                        $r['warranty'] = is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array();
                        $r['maintenance'] = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();
                        $r['lifecycle_status'] = (string) ($reg['lifecycle_status'] ?? '');
                        $r['category'] = (string) ($reg['category'] ?? $r['category_name'] ?? '');
                        $r['assignment_scope'] = (string) ($r['assignment_scope'] ?? 'employee');
                        $r['department_name'] = (string) ($reg['department_name'] ?? '');
                        $r['location_name'] = (string) ($reg['location_name'] ?? '');
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        unset($r);
        $deptId = (int) ($user['department_id'] ?? 0);
        $deptName = strtolower(trim((string) ($user['department_name'] ?? $user['department'] ?? '')));

        if ($deptId > 0 || $deptName !== '') {
            try {
                $builder = $this->db->table('amserp_asset_assignments a')
                    ->select('a.id AS assignment_id, a.display_asset_id, a.employee_user_id, a.employee_name, a.assigned_at, a.assignment_scope, a.department_id, a.department_name, a.location_name, a.building, a.floor, a.room_area, a.responsible_head_user_id, a.responsible_head_name, r.asset_name, r.asset_nature, r.category, r.id AS registration_id, r.digital_meta_json, r.external_tag_id, r.external_asset_id, r.display_asset_id AS reg_display_asset_id, r.lifecycle_status')
                    ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
                    ->where('a.brand_id', $brandId)
                    ->where('a.assignment_status', 'active')
                    ->where('a.deleted', 0)
                    ->where('r.deleted', 0)
                    ->whereIn('a.assignment_scope', array('department', 'location'))
                    ->limit($limit);
                if ($deptId > 0) {
                    $builder->groupStart()
                        ->where('a.department_id', $deptId)
                        ->orWhere('r.department_id', $deptId)
                        ->orWhere('a.responsible_head_user_id', $userId)
                        ->groupEnd();
                } elseif ($deptName !== '') {
                    $builder->groupStart()
                        ->like('a.department_name', $deptName)
                        ->orLike('r.department_name', $deptName)
                        ->orWhere('a.responsible_head_user_id', $userId)
                        ->groupEnd();
                }
                $extra = $builder->get()->getResultArray();
                $byId = array();
                foreach ($rows as $r) {
                    $byId[$r['asset_id']] = $r;
                }
                foreach ($extra as $row) {
                    $meta = $this->decodeJson($row['digital_meta_json'] ?? null);
                    $primary = !empty($row['external_tag_id'])
                        ? (string) $row['external_tag_id']
                        : (string) ($row['reg_display_asset_id'] ?? $row['display_asset_id'] ?? '');
                    if ($primary === '' || isset($byId[$primary])) {
                        continue;
                    }
                    $byId[$primary] = array(
                        'assignment_id' => (int) $row['assignment_id'],
                        'registration_id' => (int) $row['registration_id'],
                        'asset_id' => $primary,
                        'asset_name' => (string) ($row['asset_name'] ?? ''),
                        'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
                        'category' => (string) ($row['category'] ?? ''),
                        'assignment_scope' => (string) ($row['assignment_scope'] ?? 'department'),
                        'department_name' => (string) ($row['department_name'] ?? ''),
                        'location_name' => (string) ($row['location_name'] ?? ''),
                        'building' => (string) ($row['building'] ?? ''),
                        'floor' => (string) ($row['floor'] ?? ''),
                        'room_area' => (string) ($row['room_area'] ?? ''),
                        'employee_name' => (string) ($row['employee_name'] ?? $row['responsible_head_name'] ?? ''),
                        'employee_user_id' => (int) ($row['employee_user_id'] ?? $row['responsible_head_user_id'] ?? 0),
                        'lifecycle_status' => (string) ($row['lifecycle_status'] ?? ''),
                        'warranty' => is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array(),
                        'maintenance' => is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array(),
                        'in_my_custody' => (int) ($row['responsible_head_user_id'] ?? 0) === $userId
                            || (int) ($row['employee_user_id'] ?? 0) === $userId,
                    );
                }
                $rows = array_values($byId);
            } catch (\Throwable $e) {
            }
        }

        $nature = strtolower(trim((string) $nature));
        if (in_array($nature, array('physical', 'digital'), true)) {
            $rows = array_values(array_filter($rows, static function ($r) use ($nature) {
                return strtolower((string) ($r['asset_nature'] ?? '')) === $nature;
            }));
        }
        foreach ($rows as &$r) {
            $auto = 0;
            $expiry = '';
            $plan = '';
            $meta = array();
            if (!empty($r['registration_id'])) {
                try {
                    $regRow = $this->db->table('amserp_asset_registrations')
                        ->select('digital_meta_json')
                        ->where('id', (int) $r['registration_id'])
                        ->get(1)->getRowArray();
                    if ($regRow) {
                        $meta = $this->decodeJson($regRow['digital_meta_json'] ?? null);
                        $auto = !empty($meta['auto_renewal']) ? 1 : 0;
                        $expiry = (string) ($meta['expiry_date'] ?? $meta['subscription_end'] ?? $meta['renewal_date'] ?? '');
                        $plan = (string) ($meta['plan_edition'] ?? $meta['plan'] ?? $meta['product_service'] ?? '');
                    }
                } catch (\Throwable $e) {
                }
            }
            $r['auto_renewal'] = $auto;
            $r['expiry_date'] = $expiry !== '' ? $expiry : AssetRegistryModel::digitalRenewalDueDate($meta);
            $r['current_expiry'] = $r['expiry_date'];
            $r['renewal_reminder_days'] = AssetRegistryModel::digitalRenewalReminderDays($meta);
            $r['product_plan'] = $plan !== '' ? $plan : (string) ($r['product_plan'] ?? '');
            $r['digital_meta'] = $meta;
            if ($expiry !== '') {
                try {
                    $end = new \DateTimeImmutable(substr($expiry, 0, 10));
                    $today = new \DateTimeImmutable('today');
                    $r['days_remaining'] = (int) $today->diff($end)->format('%r%a');
                } catch (\Throwable $e) {
                    $r['days_remaining'] = null;
                }
            } else {
                $r['days_remaining'] = null;
            }
        }
        unset($r);
        return $rows;
    }

    public function hasOpenRepair($brandId, $assetId, $excludeTicketId = 0)
    {
        $brandId = (int) $brandId;
        $assetId = trim((string) $assetId);
        if ($brandId <= 0 || $assetId === '') {
            return false;
        }
        $builder = $this->db->table('amserp_ops_tickets')
            ->where('brand_id', $brandId)
            ->where('ticket_type', 'maintenance')
            ->where('deleted', 0)
            ->where('asset_id', $assetId)
            ->whereIn('status', self::$maintenanceOpenStatuses);
        if ((int) $excludeTicketId > 0) {
            $builder->where('id !=', (int) $excludeTicketId);
        }
        return (int) $builder->countAllResults() > 0;
    }

    public function setAssetUnderMaintenance(array $user, $assetId, array $context = array())
    {
        return $this->updateAssetLifecycle($user, $assetId, 'maintenance', array_merge($context, array(
            'availability' => 'unavailable',
            'preserve_assignment' => true,
        )));
    }

    public function restoreAssetAfterService(array $user, $assetId, array $context = array())
    {
        $registry = new AssetRegistryModel();
        $brandId = $this->brandId($user);
        $reg = $registry->findRegistration($brandId, $assetId);
        if (!$reg) {
            return null;
        }
        $active = $registry->listActiveAssignments($brandId, $assetId);
        $next = count($active) > 0 ? 'assigned' : 'available';
        if (!empty($context['beyond_repair'])) {
            $next = 'beyond_repair';
        }
        return $this->updateAssetLifecycle($user, $assetId, $next, $context);
    }

    public function markBeyondRepair(array $user, $assetId, array $context = array())
    {
        return $this->updateAssetLifecycle($user, $assetId, 'beyond_repair', array_merge($context, array(
            'availability' => 'unavailable',
            'preserve_assignment' => true,
        )));
    }

    /**
     * Update lifecycle_status + maintenance meta. Does NOT clear employee assignment.
     */
    public function updateAssetLifecycle(array $user, $assetId, $lifecycleStatus, array $context = array())
    {
        $this->ensureSchema();
        $registry = new AssetRegistryModel();
        $brandId = $this->brandId($user);
        $reg = $registry->findRegistration($brandId, $assetId);
        if (!$reg) {
            throw new \RuntimeException('Asset registration not found for lifecycle update.');
        }

        $currentLifecycle = strtolower(trim((string) ($reg['lifecycle_status'] ?? '')));
        if (in_array($currentLifecycle, array('disposal_pending', 'disposed', 'retired'), true)) {
            throw new \RuntimeException('Assets in disposal, disposed, or retired cannot receive lifecycle service updates.');
        }
        $lifecycleStatus = strtolower(trim((string) $lifecycleStatus));
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        if (!is_array($meta['maintenance'] ?? null)) {
            $meta['maintenance'] = array();
        }
        $mnt = $meta['maintenance'];
        if (isset($context['open_repair'])) {
            $mnt['open_repair'] = (string) $context['open_repair'];
        }
        if (isset($context['current_status'])) {
            $mnt['current_status'] = (string) $context['current_status'];
        } else {
            $mnt['current_status'] = $lifecycleStatus === 'maintenance' ? 'Under Maintenance' : (string) ($mnt['current_status'] ?? '');
        }
        if (isset($context['last_maintenance'])) {
            $mnt['last_maintenance'] = (string) $context['last_maintenance'];
        }
        if (isset($context['next_scheduled'])) {
            $mnt['next_scheduled'] = (string) $context['next_scheduled'];
        }
        if (isset($context['repair_cost'])) {
            $mnt['repair_cost'] = (string) $context['repair_cost'];
        }
        if (isset($context['vendor'])) {
            $mnt['vendor'] = (string) $context['vendor'];
        }
        if (isset($context['history_entry']) && is_array($context['history_entry'])) {
            $hist = is_array($mnt['history'] ?? null) ? $mnt['history'] : array();
            $entry = $context['history_entry'];
            if (empty($entry['source_ref'])) {
                $entry['source_ref'] = (string) ($entry['ticket_no'] ?? $entry['renewal_no'] ?? $context['open_repair'] ?? '');
            }
            $src = trim((string) ($entry['source_ref'] ?? ''));
            $ev = strtolower(trim((string) ($entry['event'] ?? $entry['status'] ?? '')));
            $dup = false;
            if ($src !== '') {
                foreach ($hist as $h) {
                    if (!is_array($h)) {
                        continue;
                    }
                    $hSrc = trim((string) ($h['source_ref'] ?? $h['ticket_no'] ?? $h['renewal_no'] ?? ''));
                    $hEv = strtolower(trim((string) ($h['event'] ?? $h['status'] ?? '')));
                    if ($hSrc === $src && ($ev === '' || $hEv === $ev || $hEv === 'completed' && $ev === 'completed')) {
                        $dup = true;
                        break;
                    }
                }
            }
            if (!$dup) {
                array_unshift($hist, $entry);
                $mnt['history'] = array_slice($hist, 0, 50);
            }
        }
        if ($lifecycleStatus === 'available' || $lifecycleStatus === 'assigned') {
            $mnt['open_repair'] = '';
            if (($mnt['current_status'] ?? '') === 'Under Maintenance') {
                $mnt['current_status'] = 'In Service';
            }
        }
        if ($lifecycleStatus === 'beyond_repair') {
            $mnt['current_status'] = 'Beyond Economic Repair';
            $mnt['open_repair'] = (string) ($context['open_repair'] ?? $mnt['open_repair'] ?? '');
        }
        $meta['maintenance'] = $mnt;

        if (isset($context['warranty']) && is_array($context['warranty'])) {
            $meta['warranty'] = array_merge(is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array(), $context['warranty']);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('amserp_asset_registrations')
            ->where('id', (int) $reg['id'])
            ->where('brand_id', $brandId)
            ->update(array(
                'lifecycle_status' => $lifecycleStatus,
                'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
            ));

        $this->event(
            $brandId,
            (string) ($reg['display_asset_id'] ?? $assetId),
            'lifecycle',
            (int) $reg['id'],
            'asset.lifecycle.' . $lifecycleStatus,
            $lifecycleStatus,
            $user,
            $context
        );

        return $registry->findRegistration($brandId, $assetId);
    }

    /**
     * Apply digital or warranty renewal to the same registration.
     */
    public function applyRenewalToSameAsset(array $user, $registrationId, array $renewal)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $registrationId = (int) $registrationId;
        $reg = $this->db->table('amserp_asset_registrations')
            ->where('id', $registrationId)
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$reg) {
            throw new \RuntimeException('Registration not found for renewal.');
        }
        $lifeStatus = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        $nature = strtolower((string) ($reg['asset_nature'] ?? ''));
        $type = strtolower(trim((string) ($renewal['renewal_type'] ?? 'digital')));
        $isDigital = $nature === 'digital' || in_array($type, array('digital', 'subscription', 'license'), true);
        $blockedLife = array('missing', 'lost', 'disposal_pending', 'disposed', 'retired');
        // Digital licences can still be renewed while an incident is open (same rule as renewal intake).
        if (!$isDigital) {
            $blockedLife[] = 'incident_under_review';
            $blockedLife[] = 'damaged_unusable';
        }
        if (in_array($lifeStatus, $blockedLife, true)) {
            throw new \RuntimeException('Assets under an unresolved incident, in disposal, disposed, or retired cannot be renewed.');
        }

        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        $history = is_array($meta['renewal_history'] ?? null) ? $meta['renewal_history'] : array();
        $entry = array(
            'renewal_type' => $type,
            'previous_expiry' => (string) ($renewal['previous_expiry'] ?? $meta['expiry_date'] ?? $meta['subscription_end'] ?? ''),
            'new_expiry' => (string) ($renewal['new_expiry'] ?? ''),
            'amount' => (float) ($renewal['amount'] ?? 0),
            'currency' => (string) ($renewal['currency'] ?? 'INR'),
            'invoice' => (string) ($renewal['invoice'] ?? ''),
            'payment_reference' => (string) ($renewal['payment_reference'] ?? ''),
            'finance_ref' => (string) ($renewal['finance_ref'] ?? ''),
            'provider' => (string) ($renewal['provider'] ?? ''),
            'renewed_at' => date('Y-m-d H:i:s'),
            'renewed_by' => $this->actorName($user),
            'notes' => (string) ($renewal['notes'] ?? ''),
        );

        if ($type === 'digital' || $type === 'subscription' || $type === 'license') {
            $oldExpiry = (string) ($meta['expiry_date'] ?? $meta['subscription_end'] ?? '');
            $entry['previous_expiry'] = $entry['previous_expiry'] !== '' ? $entry['previous_expiry'] : $oldExpiry;
            if ($entry['new_expiry'] === '') {
                throw new \InvalidArgumentException('New expiry is required to complete a digital renewal.');
            }
            // Idempotency: same expiry already on asset — treat as success (do not block Finance close).
            if ($oldExpiry !== '' && $oldExpiry === $entry['new_expiry']) {
                if (!empty($renewal['finance_ref'])) {
                    $meta['finance_reference'] = (string) $renewal['finance_ref'];
                }
                if (!empty($renewal['invoice'])) {
                    $meta['invoice_reference'] = (string) $renewal['invoice'];
                }
                if (isset($renewal['plan']) && $renewal['plan'] !== '') {
                    $meta['plan_edition'] = (string) $renewal['plan'];
                }
                $meta['last_renewal_at'] = date('Y-m-d H:i:s');
                $meta['renewal_status'] = 'renewed';
                // Do not append a duplicate renewal_history row for the same new_expiry + finance_ref.
                $srcRef = trim((string) ($renewal['finance_ref'] ?? $renewal['renewal_no'] ?? ''));
                $dupHist = false;
                foreach ($history as $h) {
                    if (!is_array($h)) {
                        continue;
                    }
                    if ((string) ($h['new_expiry'] ?? '') === $entry['new_expiry']
                        && ($srcRef === '' || (string) ($h['finance_ref'] ?? '') === $srcRef)
                    ) {
                        $dupHist = true;
                        break;
                    }
                }
                if (!$dupHist && $srcRef !== '') {
                    $entry['source_ref'] = $srcRef;
                    array_unshift($history, $entry);
                    $meta['renewal_history'] = array_slice($history, 0, 50);
                }
                $this->db->table('amserp_asset_registrations')
                    ->where('id', $registrationId)
                    ->update(array(
                        'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                return (new AssetRegistryModel())->findRegistration($brandId, (string) $reg['display_asset_id']);
            }
            $meta['expiry_date'] = $entry['new_expiry'];
            $meta['subscription_end'] = $entry['new_expiry'];
            if (!empty($renewal['renewal_date'])) {
                $meta['renewal_date'] = (string) $renewal['renewal_date'];
            }
            if (!empty($renewal['subscription_start'])) {
                $meta['subscription_start'] = (string) $renewal['subscription_start'];
                $meta['activation_date'] = (string) $renewal['subscription_start'];
            }
            if (isset($renewal['plan']) && $renewal['plan'] !== '') {
                $meta['plan_edition'] = (string) $renewal['plan'];
            }
            if (isset($renewal['auto_renewal'])) {
                $meta['auto_renewal'] = !empty($renewal['auto_renewal']) ? 1 : 0;
            }
            if (!empty($renewal['invoice'])) {
                $meta['invoice_reference'] = (string) $renewal['invoice'];
            }
            if (!empty($renewal['finance_ref'])) {
                $meta['finance_reference'] = (string) $renewal['finance_ref'];
            }
        } elseif ($type === 'warranty_extension' || $type === 'warranty') {
            if (!is_array($meta['warranty'] ?? null)) {
                $meta['warranty'] = array();
            }
            $wHist = is_array($meta['warranty_history'] ?? null) ? $meta['warranty_history'] : array();
            $wHist[] = $meta['warranty'];
            $meta['warranty_history'] = array_slice($wHist, -20);
            $meta['original_warranty'] = isset($meta['original_warranty']) ? $meta['original_warranty'] : $meta['warranty'];
            $meta['warranty'] = array_merge($meta['warranty'], array(
                'provider' => (string) ($renewal['provider'] ?? $meta['warranty']['provider'] ?? ''),
                'start' => (string) ($meta['warranty']['start'] ?? $renewal['start'] ?? ''),
                'end' => (string) ($renewal['new_expiry'] ?? $renewal['end'] ?? ''),
                'status' => 'Extended',
                'extended' => true,
                'extension_end' => (string) ($renewal['new_expiry'] ?? $renewal['end'] ?? ''),
            ));
            $entry['previous_expiry'] = (string) ($wHist[count($wHist) - 1]['end'] ?? '');
            $entry['new_expiry'] = (string) ($meta['warranty']['end'] ?? '');
        }

        array_unshift($history, $entry);
        $meta['renewal_history'] = array_slice($history, 0, 50);
        $meta['last_renewal_at'] = date('Y-m-d H:i:s');
        $meta['renewal_status'] = 'renewed';

        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        if (in_array($life, array('expired', 'at_risk'), true)) {
            $active = (new AssetRegistryModel())->listActiveAssignments($brandId, (string) $reg['display_asset_id']);
            $life = count($active) > 0 ? 'assigned' : 'available';
        }

        $this->db->table('amserp_asset_registrations')
            ->where('id', $registrationId)
            ->update(array(
                'lifecycle_status' => $life,
                'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        $this->event(
            $brandId,
            (string) $reg['display_asset_id'],
            'renewal',
            $registrationId,
            'asset.renewed',
            'renewed',
            $user,
            $entry
        );

        return (new AssetRegistryModel())->findRegistration($brandId, (string) $reg['display_asset_id']);
    }

    /**
     * Create a child Finance request for paid repair, maintenance or renewal.
     * Does NOT create a staff Asset Request.
     */
    public function createFinanceChildRequest(array $admin, array $parent, array $plan)
    {
        $this->ensureSchema();
        $kind = strtolower(trim((string) ($plan['kind'] ?? 'repair')));
        // All paid lifecycle work, including digital renewal, uses one direct
        // Finance child request. It must never create a second Asset Request or
        // re-enter the initial-acquisition workflow.
        return $this->insertLifecycleFinanceRequest($admin, $parent, $plan);
    }

    protected function insertLifecycleFinanceRequest(array $admin, array $parent, array $plan)
    {
        $erp = $this->erpDb();
        $brandId = $this->brandId($admin);
        $now = date('Y-m-d H:i:s');
        $amount = (float) ($plan['estimated_amount'] ?? 0);
        $currency = trim((string) ($plan['currency'] ?? 'INR')) ?: 'INR';
        $kind = strtolower(trim((string) ($plan['kind'] ?? 'repair')));
        $isDisposal = in_array($kind, array('asset_disposal', 'asset_disposal_writeoff', 'disposal'), true);
        $isIncident = strpos($kind, 'asset_incident_') === 0 || $kind === 'asset_loss_writeoff';
        $isRenewal = $kind === 'digital_renewal';
        $isMaintenance = $kind === 'maintenance';
        $requestCategory = $isDisposal
            ? 'ams_asset_disposal'
            : ($isIncident
                ? 'ams_asset_incident'
                : ($isRenewal ? 'ams_digital_renewal' : ($isMaintenance ? 'ams_maintenance' : 'ams_repair')));
        $requestType = $isDisposal
            ? 'asset_disposal_finance_handoff'
            : ($isIncident
                ? 'asset_incident_finance_handoff'
                : ($isRenewal ? 'digital_renewal_finance_approval' : ($isMaintenance ? 'maintenance_finance_approval' : 'repair_finance_approval')));
        $sourceReferenceType = $isDisposal
            ? 'ams_disposal'
            : ($isIncident
                ? 'ams_incident'
                : ($isRenewal ? 'ams_digital_renewal' : ($isMaintenance ? 'ams_maintenance' : 'ams_repair')));
        $targetReferenceType = $requestCategory;
        $requestPrefix = $isDisposal
            ? 'FIN-DSP-'
            : ($isIncident ? 'FIN-INC-' : ($isRenewal ? 'FIN-REN-' : ($isMaintenance ? 'FIN-MNT-' : 'FIN-RPR-')));
        $title = trim((string) ($plan['title'] ?? ($isDisposal
            ? 'Asset disposal finance handoff'
            : ($isIncident ? 'Asset incident finance handoff' : 'AMS lifecycle finance approval'))));
        $ticketNo = (string) ($parent['ticket_no'] ?? $parent['renewal_no'] ?? '');
        $assetId = (string) ($parent['asset_id'] ?? $parent['display_asset_id'] ?? '');
        $tmpNo = 'TMP-FIN-LIF-' . str_replace('.', '', uniqid('', true));

        // Idempotency: one lifecycle Finance request per operational source record.
        // This also makes a retry safe if Finance committed but the local workflow
        // update failed immediately afterwards.
        try {
            $fields = $erp->getFieldNames('erp_requests');
            if (in_array('source_reference_id', $fields, true)
                && in_array('source_module', $fields, true)
            ) {
                $existingBuilder = $erp->table('erp_requests')
                    ->where('source_module', 'asset_management')
                    ->where('source_reference_id', (int) ($parent['id'] ?? 0));
                if (in_array('brand_id', $fields, true)) {
                    $existingBuilder->where('brand_id', $brandId);
                }
                $existingRows = $existingBuilder->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
                $existingFinance = null;
                foreach ($existingRows as $candidate) {
                    $candidateKind = '';
                    $candidatePayload = json_decode((string) ($candidate['request_payload_json'] ?? ''), true);
                    if (is_array($candidatePayload)) {
                        $candidateKind = strtolower(trim((string) ($candidatePayload['kind'] ?? '')));
                    }
                    $candidateCategory = strtolower(trim((string) ($candidate['request_category'] ?? '')));
                    $candidateSourceType = strtolower(trim((string) ($candidate['source_reference_type'] ?? '')));
                    if ($candidateCategory === $requestCategory
                        || $candidateSourceType === $sourceReferenceType
                        || ($candidateKind !== '' && $candidateKind === $kind)
                    ) {
                        $existingFinance = $candidate;
                        break;
                    }
                }
                if ($existingFinance) {
                    $approval = strtolower((string) ($existingFinance['approval_status'] ?? ''));
                    $fulfillment = strtolower((string) ($existingFinance['fulfillment_status'] ?? ''));
                    $requestStatus = strtolower((string) ($existingFinance['request_status'] ?? ''));
                    $terminalRejected = $isDisposal && (
                        in_array($approval, array('rejected', 'declined', 'cancelled'), true)
                        || in_array($fulfillment, array('rejected', 'declined', 'cancelled', 'finance_rejected'), true)
                        || in_array($requestStatus, array('rejected', 'declined', 'cancelled'), true)
                    );
                    if (!$terminalRejected) {
                        return array(
                            'id' => (int) ($existingFinance['id'] ?? 0),
                            'request_no' => (string) ($existingFinance['request_no'] ?? ''),
                            'estimated_amount' => (float) ($existingFinance['total_estimated_amount'] ?? $amount),
                            'currency' => (string) ($existingFinance['currency_code'] ?? $currency),
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            // Continue with normal insert when the shared ERP schema cannot be inspected.
        }

        $payload = array(
            'source' => $isDisposal
                ? 'asset_management_disposal'
                : ($isIncident ? 'asset_management_incident' : 'asset_management_lifecycle'),
            'finance_handoff_policy' => 'use_common_erp_requests_table',
            'parent_ticket' => array(
                'id' => (int) ($parent['id'] ?? 0),
                'ticket_no' => $ticketNo,
                'ticket_type' => (string) ($parent['ticket_type'] ?? $parent['renewal_type'] ?? ''),
            ),
            'asset_id' => $assetId,
            'asset_name' => (string) ($parent['asset_name'] ?? ''),
            'department' => (string) ($plan['department'] ?? $parent['department_name'] ?? ''),
            'problem' => (string) ($plan['problem'] ?? $parent['reason'] ?? ''),
            'vendor' => (string) ($plan['vendor'] ?? ''),
            'estimated_amount' => $amount,
            'currency_code' => $currency,
            'warranty_status' => (string) ($plan['warranty_status'] ?? ''),
            'justification' => (string) ($plan['justification'] ?? ''),
            'kind' => (string) ($plan['kind'] ?? 'repair'),
        );

        $insert = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($admin['branch_id']) ? (int) $admin['branch_id'] : null,
            'department_id' => !empty($admin['department_id']) ? (int) $admin['department_id'] : null,
            'request_no' => $tmpNo,
            'request_title' => $title,
            'request_description' => ($isDisposal
                ? 'Asset disposal finance handoff linked to '
                : ($isIncident ? 'Asset incident finance handoff linked to ' : 'Lifecycle finance approval linked to '))
                . ($ticketNo !== '' ? $ticketNo : $assetId),
            'request_type' => $requestType,
            'request_category' => $requestCategory,
            'source_module' => 'asset_management',
            'source_reference_type' => $sourceReferenceType,
            'source_reference_id' => (int) ($parent['id'] ?? 0),
            'source_reference_no' => $ticketNo,
            'target_module' => 'finance',
            'target_reference_type' => $targetReferenceType,
            'requested_by_user_id' => $this->actorId($admin),
            'priority' => (string) ($parent['priority'] ?? 'normal'),
            'request_status' => 'submitted',
            'approval_status' => 'pending',
            'fulfillment_status' => 'finance_review_pending',
            'total_estimated_amount' => $amount,
            'currency_code' => $currency,
            'purpose' => (string) ($plan['justification'] ?? $plan['problem'] ?? ''),
            'request_payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'meta_json' => json_encode(array(
                'route_label' => $isDisposal
                    ? 'AMS Disposal → Finance'
                    : ($isIncident ? 'AMS Incident → Finance' : 'AMS Lifecycle → Finance'),
                'finance_status' => 'pending_finance_review',
                'parent_ticket_id' => (int) ($parent['id'] ?? 0),
                'parent_ticket_no' => $ticketNo,
                'not_staff_asset_request' => true,
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status' => 'active',
            'created_by_user_id' => $this->actorId($admin),
            'updated_by_user_id' => $this->actorId($admin),
            'created_at' => $now,
            'updated_at' => $now,
            'submitted_at' => $now,
        );

        // Drop unknown columns safely.
        try {
            $fields = $erp->getFieldNames('erp_requests');
            $clean = array();
            foreach ($insert as $k => $v) {
                if (in_array($k, $fields, true)) {
                    $clean[$k] = $v;
                }
            }
            $insert = $clean;
        } catch (\Throwable $e) {
        }

        $ok = $erp->table('erp_requests')->insert($insert);
        $erpId = (int) $erp->insertID();
        if (!$ok || $erpId <= 0) {
            throw new \RuntimeException('Unable to create Finance child request.');
        }
        $requestNo = $requestPrefix . date('Ym') . '-' . str_pad((string) $erpId, 6, '0', STR_PAD_LEFT);
        $erp->table('erp_requests')->where('id', $erpId)->update(array(
            'request_no' => $requestNo,
            'updated_at' => $now,
        ));

        try {
            $mirKey = $isDisposal
                ? 'asset_management.disposal_finance_approval.requested'
                : ($isIncident
                    ? 'asset_management.incident_finance_approval.requested'
                    : 'asset_management.lifecycle_finance_approval.requested');
            (new AssetFinanceRequestModel())->queueFinanceMirHandoff(array(
                'erp_request_id' => $erpId,
                'brand_id' => $brandId,
                'branch_id' => (int) ($admin['branch_id'] ?? 0),
                'request_key' => $mirKey,
                'reference_type' => $sourceReferenceType,
                'reference_id' => (int) ($parent['id'] ?? $erpId),
                'payload' => array_merge($payload, array(
                    'request_type' => $requestType,
                    'request_no' => $requestNo,
                    'handoff_id' => (int) ($parent['id'] ?? $erpId),
                    'handoff_no' => $ticketNo !== '' ? $ticketNo : $requestNo,
                    'amount' => $amount,
                    'currency_code' => $currency,
                )),
                'actor_user_id' => $this->actorId($admin),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'AMS lifecycle Finance MIR queue failed: ' . $e->getMessage());
        }

        return array(
            'id' => $erpId,
            'request_no' => $requestNo,
            'estimated_amount' => $amount,
            'currency' => $currency,
        );
    }

    public function dueBoard(array $user)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $registry = new AssetRegistryModel();
        $listed = $registry->listRegistered($brandId, array('limit' => 500));
        $rows = is_array($listed['rows'] ?? null) ? $listed['rows'] : array();
        $due = array();
        $needsMaint = 0;
        $needsRenew = 0;
        foreach ($rows as $r) {
            if (empty($r['needs_maintenance']) && empty($r['needs_renewal'])) {
                continue;
            }
            if (!empty($r['needs_maintenance'])) {
                $needsMaint++;
            }
            if (!empty($r['needs_renewal'])) {
                $needsRenew++;
            }
            $due[] = array(
                'registration_id' => (int) ($r['registration_id'] ?? 0),
                'asset_id' => (string) ($r['asset_id'] ?? ''),
                'asset_name' => (string) ($r['asset_name'] ?? ''),
                'asset_nature' => (string) ($r['nature'] ?? $r['asset_nature'] ?? ''),
                'department' => (string) ($r['department_name'] ?? $r['department'] ?? ''),
                'service_signal' => (string) ($r['service_signal'] ?? ''),
                'service_signal_date' => (string) ($r['service_signal_date'] ?? ''),
                'service_signal_days' => $r['service_signal_days'] ?? null,
                'needs_maintenance' => !empty($r['needs_maintenance']),
                'needs_renewal' => !empty($r['needs_renewal']),
                'maintenance_schedule_id' => (int) ($r['maintenance_schedule_id'] ?? 0),
                'maintenance_frequency' => (string) ($r['maintenance_frequency'] ?? ''),
                'maintenance_in_progress' => !empty($r['maintenance_in_progress']),
            );
        }
        usort($due, static function ($a, $b) {
            $da = $a['service_signal_days'];
            $db = $b['service_signal_days'];
            if ($da === null && $db === null) {
                return 0;
            }
            if ($da === null) {
                return 1;
            }
            if ($db === null) {
                return -1;
            }
            return $da - $db;
        });

        $sched = (new MaintenanceScheduleModel())->listSchedules($user, array());
        $schedSummary = is_array($sched['summary'] ?? null) ? $sched['summary'] : array();

        return array(
            'rows' => $due,
            'kpis' => array(
                'needs_maintenance' => $needsMaint,
                'needs_renewal' => $needsRenew,
                'overdue' => (int) ($schedSummary['overdue'] ?? 0),
                'due_soon' => (int) ($schedSummary['due_soon'] ?? 0),
                'active' => (int) ($schedSummary['active'] ?? 0),
                'in_progress' => (int) ($schedSummary['in_progress'] ?? 0),
            ),
        );
    }

    public function overview(array $user)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $openRepair = 0;
        $underRepair = 0;
        $critical = 0;
        $waitingFinance = 0;
        $waitingVendor = 0;
        $beyond = 0;
        $warrantyOpen = 0;
        $costPeriod = 0.0;

        try {
            $rows = $this->db->table('amserp_ops_tickets')
                ->select('status, priority, details_json')
                ->where('brand_id', $brandId)
                ->where('ticket_type', 'maintenance')
                ->where('deleted', 0)
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $st = strtolower((string) ($row['status'] ?? ''));
                $pri = strtolower((string) ($row['priority'] ?? ''));
                $details = $this->decodeJson($row['details_json'] ?? null);
                if (in_array($st, self::$maintenanceOpenStatuses, true)) {
                    $openRepair++;
                }
                if (in_array($st, array('under_repair', 'vendor_service', 'waiting_parts', 'under_diagnosis', 'received_for_repair', 'in_progress', 'testing'), true)) {
                    $underRepair++;
                }
                if (in_array($pri, array('urgent', 'critical', 'high'), true) && in_array($st, self::$maintenanceOpenStatuses, true)) {
                    $critical++;
                }
                if (in_array($st, array('waiting_finance', 'finance_rejected', 'on_hold'), true)) {
                    $waitingFinance++;
                }
                if (in_array($st, array('waiting_warranty', 'vendor_service'), true)) {
                    $waitingVendor++;
                }
                if ($st === 'beyond_repair') {
                    $beyond++;
                }
                $route = strtolower((string) ($details['service_route'] ?? ''));
                if ($route === 'warranty' && in_array($st, self::$maintenanceOpenStatuses, true)) {
                    $warrantyOpen++;
                }
                if (isset($details['actual_cost'])) {
                    $costPeriod += (float) $details['actual_cost'];
                } elseif (isset($details['estimated_cost']) && in_array($st, array('completed', 'closed', 'resolved', 'returned_to_service'), true)) {
                    $costPeriod += (float) $details['estimated_cost'];
                }
            }
        } catch (\Throwable $e) {
        }

        $schedMonth = 0;
        $overdueMaint = 0;
        try {
            if ($this->db->tableExists('amserp_maintenance_schedules')) {
                $from = date('Y-m-01');
                $to = date('Y-m-t');
                $schedMonth = (int) $this->db->table('amserp_maintenance_schedules')
                    ->where('brand_id', $brandId)->where('deleted', 0)->where('status', 'active')
                    ->where('next_scheduled_at >=', $from)->where('next_scheduled_at <=', $to)
                    ->countAllResults();
                $overdueMaint = (int) $this->db->table('amserp_maintenance_schedules')
                    ->where('brand_id', $brandId)->where('deleted', 0)->where('status', 'active')
                    ->groupStart()
                        ->where('due_status', 'overdue')
                        ->orWhere('next_scheduled_at <', date('Y-m-d'))
                    ->groupEnd()
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
        }

        return array(
            'open_repair_requests' => $openRepair,
            'under_repair' => $underRepair,
            'critical_issues' => $critical,
            'scheduled_this_month' => $schedMonth,
            'overdue_maintenance' => $overdueMaint,
            'warranty_covered_open' => $warrantyOpen,
            'waiting_finance' => $waitingFinance,
            'waiting_vendor' => $waitingVendor,
            'beyond_repair' => $beyond,
            'maintenance_cost_period' => round($costPeriod, 2),
            'policies' => $this->policies($brandId),
        );
    }

    public function coverageList(array $user, $filter = '')
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $filter = strtolower(trim((string) $filter));
        $rows = $this->db->table('amserp_asset_registrations')
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->limit(500)
            ->get()->getResultArray();

        $out = array();
        $today = strtotime(date('Y-m-d'));
        foreach ($rows as $reg) {
            $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
            $w = is_array($meta['warranty'] ?? null) ? $meta['warranty'] : array();
            $m = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();
            $wEnd = (string) ($w['end'] ?? '');
            $wStatus = $this->coverageStatus($wEnd, (string) ($w['status'] ?? ''), !empty($w['provider']) || $wEnd !== '');

            $item = array(
                'registration_id' => (int) $reg['id'],
                'asset_id' => (string) ($reg['display_asset_id'] ?? ''),
                'asset_name' => (string) ($reg['asset_name'] ?? ''),
                'asset_nature' => (string) ($reg['asset_nature'] ?? ''),
                'department' => (string) ($reg['department_name'] ?? ''),
                'assignment_scope' => (string) ($reg['assignment_scope'] ?? ''),
                'warranty_provider' => (string) ($w['provider'] ?? ''),
                'warranty_end' => $wEnd,
                'warranty_status' => $wStatus,
                'next_maintenance' => (string) ($m['next_scheduled'] ?? ''),
                'lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''),
            );

            $include = true;
            if ($filter === 'active_warranty') {
                $include = $wStatus === 'Active';
            } elseif ($filter === 'expiring_warranty') {
                $include = $wStatus === 'Expiring Soon';
            } elseif ($filter === 'expired_warranty') {
                $include = $wStatus === 'Expired';
            } elseif ($filter === 'no_coverage') {
                $include = $wStatus === 'Not Available';
            }
            if ($include) {
                $out[] = $item;
            }
        }
        return $out;
    }

    protected function coverageStatus($endDate, $rawStatus, $hasCoverage)
    {
        if (!$hasCoverage && trim((string) $endDate) === '') {
            return 'Not Available';
        }
        $raw = strtolower(trim((string) $rawStatus));
        if (in_array($raw, array('extended'), true)) {
            // still compute from date
        }
        if ($endDate === '') {
            return $hasCoverage ? 'Active' : 'Not Available';
        }
        $ts = strtotime($endDate);
        if ($ts === false) {
            return $hasCoverage ? 'Active' : 'Not Available';
        }
        $today = strtotime(date('Y-m-d'));
        $days = (int) floor(($ts - $today) / 86400);
        if ($days < 0) {
            return 'Expired';
        }
        if ($days <= 60) {
            return 'Expiring Soon';
        }
        if (in_array($raw, array('extended'), true)) {
            return 'Extended';
        }
        return 'Active';
    }

    protected function decodeJson($raw)
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || trim($raw) === '') {
            return array();
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : array();
    }
}

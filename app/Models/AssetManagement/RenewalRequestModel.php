<?php

namespace App\Models\AssetManagement;

/**
 * Requested renewals for digital subscriptions.
 * Always updates the SAME registered asset — never creates a duplicate digital id.
 */
class RenewalRequestModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_renewal_requests';

    /** @var array */
    protected static $openStatuses = array(
        'upcoming', 'due', 'overdue', 'review', 'renew', 'finance_pending', 'payment_pending',
        'payment_failed', 'on_hold', 'submitted', 'pending_lead', 'pending_admin_review',
        'approved', 'renewal_in_progress', 'awaiting_access_confirm', 'payment_recorded',
        'at_risk', 'expired',
    );

    public function listRenewals(array $user, $filters = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $this->refreshDueStatuses($brandId);
        $tabEarly = strtolower(trim((string) ($filters['tab'] ?? '')));
        $queueEarly = strtolower(trim((string) ($filters['queue'] ?? '')));
        // Same intent as Tracking "Renewal Due": persist due digital assets into this queue
        // so they appear without a staff request. Skip History so listing stays cheap.
        if ($queueEarly !== 'history' && !in_array($tabEarly, array('history', 'renewed', 'rejected'), true)) {
            try {
                $this->discoverFromRegistry($user);
            } catch (\Throwable $e) {
                log_message('error', 'AMS renewal discover on list failed: {message}', array(
                    'message' => $e->getMessage(),
                ));
            }
        }
        $staffScope = !empty($filters['staff_scope']);
        $staffUserId = $staffScope ? (int) $this->actorId($user) : 0;

        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('deleted', 0);

        // Digital Renewals queue is digital subscriptions only (not physical warranty rows).
        $builder->groupStart()
            ->where('asset_nature', 'digital')
            ->orWhere('renewal_type', 'digital')
            ->groupEnd();

        // Staff: only renewals for assets currently assigned to them (or explicitly tagged).
        if ($staffScope && $staffUserId > 0) {
            $assignedRegIds = $this->db->table('amserp_asset_assignments')
                ->select('registration_id')
                ->where('brand_id', $brandId)
                ->where('employee_user_id', $staffUserId)
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->get()->getResultArray();
            $regIds = array();
            foreach ($assignedRegIds as $a) {
                $rid = (int) ($a['registration_id'] ?? 0);
                if ($rid > 0) {
                    $regIds[$rid] = $rid;
                }
            }
            // Team Lead: include team members' assigned digital renewals.
            $role = strtolower((string) ($user['role'] ?? ''));
            if ($role === 'operator') {
                $deptId = (int) ($user['department_id'] ?? 0);
                if ($deptId > 0) {
                    $teamIds = (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, 0);
                    if ($teamIds) {
                        $teamRegs = $this->db->table('amserp_asset_assignments')
                            ->select('registration_id')
                            ->where('brand_id', $brandId)
                            ->whereIn('employee_user_id', $teamIds)
                            ->where('assignment_status', 'active')
                            ->where('deleted', 0)
                            ->get()->getResultArray();
                        foreach ($teamRegs as $a) {
                            $rid = (int) ($a['registration_id'] ?? 0);
                            if ($rid > 0) {
                                $regIds[$rid] = $rid;
                            }
                        }
                    }
                }
            }
            $builder->groupStart()
                ->where('assigned_user_id', $staffUserId);
            if (!empty($regIds)) {
                $builder->orWhereIn('registration_id', array_values($regIds));
            }
            $builder->groupEnd();
        }

        $tab = strtolower(trim((string) ($filters['tab'] ?? '')));
        $queue = strtolower(trim((string) ($filters['queue'] ?? '')));
        if ($queue === '' || $queue === 'open') {
            // Infer queue from legacy tabs.
            if (in_array($tab, array('history', 'renewed', 'rejected'), true)) {
                $queue = 'history';
            } elseif ($tab === '' || $tab === 'upcoming' || $tab === 'mine' || $tab === 'all'
                || $tab === 'admin_queue' || $tab === 'inbox' || $tab === 'auto_renew'
                || $tab === 'auto_renewing' || $tab === 'awaiting_ack' || $tab === 'awaiting_access'
                || $tab === 'expired' || $tab === 'at_risk' || $tab === 'active'
            ) {
                $queue = 'active';
            } else {
                $queue = 'active';
            }
        }

        $statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
        $duePeriod = strtolower(trim((string) ($filters['due_period'] ?? '')));

        // Digital Renewals: staff/admin requests plus discovered due assets.
        // Auto-renew subscriptions stay off this board — they renew without a work item.
        if ($queue !== 'history' && $tab !== 'history' && $tab !== 'renewed' && $tab !== 'rejected') {
            $builder->groupStart()
                ->where('auto_renewal', 0)
                ->orWhere('auto_renewal IS NULL', null, false)
                ->groupEnd();
            $builder->where('request_source !=', 'auto_renew');
        }
        if (!in_array($tab, array('auto_renew', 'auto_renewing'), true)) {
            $builder->groupStart()
                ->whereIn('request_source', array(
                    'staff_request', 'staff_linked_automatic', 'lead_request', 'admin_request',
                    'discovered', 'auto_renew', 'automatic', 'system',
                ))
                ->orLike('details_json', '"staff_requested":true')
                ->groupEnd();
        }

        if ($staffScope && ($tab === '' || $tab === 'mine' || $tab === 'all') && $queue === 'active') {
            $builder->whereIn('status', RrWorkflowStatus::renewalActiveStatuses());
        } elseif ($queue === 'history' || $tab === 'history') {
            $statusList = RrWorkflowStatus::renewalTerminalStatuses();
            if ($statusFilter !== '') {
                $expanded = RrWorkflowStatus::expandHistoryOutcomeFilter($statusFilter);
                if (is_array($expanded) && $expanded) {
                    $statusList = array_values(array_intersect(
                        array_merge($statusList, array('expired')),
                        $expanded
                    ));
                    if (!$statusList) {
                        $statusList = $expanded;
                    }
                }
            }
            $builder->whereIn('status', $statusList ?: array('renewed'));
        } elseif ($tab === 'upcoming' || $tab === 'active' || ($tab === '' && !$staffScope && $queue === 'active')) {
            // Admin active Digital Renewals — include due/expired auto-renew monitor rows.
            $statusList = $statusFilter !== ''
                ? RrWorkflowStatus::expandRenewalStatusFilter($statusFilter)
                : array_values(array_diff(
                    RrWorkflowStatus::renewalActiveStatuses(),
                    array('pending_lead')
                ));
            $builder->whereIn('status', $statusList);
        } elseif ($tab === 'admin_queue' || $tab === 'inbox') {
            $builder->whereIn('status', array(
                'pending_admin_review', 'submitted', 'approved', 'renewal_in_progress',
                'finance_pending', 'payment_pending', 'payment_recorded', 'payment_failed', 'on_hold',
            ));
            $builder->where('auto_renewal', 0);
        } elseif ($tab === 'auto_renew' || $tab === 'auto_renewing') {
            $builder->where('auto_renewal', 1);
            $builder->whereIn('status', RrWorkflowStatus::renewalActiveStatuses());
        } elseif ($tab === 'finance_pending') {
            // Legacy tab — map to Finance handoff pending (payment_recorded), not operational finance_pending alone.
            $builder->whereIn('status', array('payment_recorded', 'finance_pending'));
            $builder->whereNotIn('finance_status', array('sent', 'acknowledged', 'payment_completed'));
        } elseif ($tab === 'payment_pending') {
            $builder->whereIn('status', array('payment_pending', 'payment_failed', 'on_hold', 'payment_recorded'));
        } elseif ($tab === 'awaiting_ack' || $tab === 'awaiting_access') {
            $builder->where('status', 'awaiting_access_confirm');
        } elseif ($tab === 'renewed') {
            $builder->whereIn('status', array('renewed', 'completed'));
        } elseif ($tab === 'rejected') {
            $builder->whereIn('status', array('rejected', 'do_not_renew', 'cancelled', 'skipped', 'discontinued'));
        } elseif ($tab === 'expired' || $tab === 'at_risk') {
            $builder->whereIn('status', array('expired', 'at_risk', 'overdue', 'due'));
        } elseif ($statusFilter !== '' && $queue === 'active') {
            $builder->whereIn('status', RrWorkflowStatus::expandRenewalStatusFilter($statusFilter));
        } elseif ($tab !== '' && $tab !== 'active') {
            $builder->where('status', $tab);
        } elseif ($queue === 'active') {
            $builder->whereIn('status', RrWorkflowStatus::renewalActiveStatuses());
        }

        if ($duePeriod === 'upcoming') {
            $builder->where('status', 'upcoming');
        } elseif ($duePeriod === 'due') {
            $builder->where('status', 'due');
        } elseif ($duePeriod === 'overdue') {
            $builder->whereIn('status', array('overdue', 'at_risk', 'expired'));
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('created_at <=', $dateTo . ' 23:59:59');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('renewal_no', $search)
                ->orLike('display_asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('product_plan', $search)
                ->orLike('assigned_user_name', $search)
                ->orLike('raised_by_name', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('current_expiry', 'ASC')->orderBy('id', 'DESC')->limit(400)->get()->getResultArray();
        foreach ($rows as &$row) {
            $row = $this->hydrate($row);
            $row = $this->decorateRenewalActions($user, $row);
            if ($staffScope) {
                $row = $this->staffSafeRow($row);
            }
            $row['operational_label'] = RrWorkflowStatus::renewalOperationalLabel($row['status'] ?? '');
            $row['is_terminal'] = RrWorkflowStatus::isRenewalTerminal($row['status'] ?? '') ? 1 : 0;
        }
        unset($row);

        $visible = array();
        $reminderCache = array();
        foreach ($rows as $row) {
            if ($this->discoveredRowVisible($row, $brandId, $reminderCache)) {
                $visible[] = $row;
            }
        }
        $rows = $visible;

        $kpis = $this->kpis($brandId);
        if ($staffScope) {
            $kpis = $this->staffKpis($rows);
        } else {
            $kpis = array_merge($kpis, $this->renewalQueueKpis($brandId));
        }

        return array(
            'rows' => $rows,
            'summary' => $staffScope ? $kpis : $this->summarize($brandId),
            'kpis' => $kpis,
            'role_view' => $staffScope ? 'staff' : 'admin',
            'queue' => $queue,
            'total' => count($rows),
        );
    }

    /**
     * Discovered monitor rows stay hidden until the asset reminder window opens
     * (e.g. 6 days before the renewal date). In-progress requests always show.
     */
    protected function discoveredRowVisible(array $row, $brandId, array &$reminderCache)
    {
        $src = strtolower((string) ($row['request_source'] ?? ''));
        $st = strtolower((string) ($row['status'] ?? ''));
        if (!in_array($src, array('discovered', 'automatic', 'system', 'auto_renew'), true)) {
            return true;
        }
        if (!in_array($st, array('upcoming', 'at_risk', 'expired', 'due', 'overdue'), true)) {
            return true;
        }
        $days = $row['days_remaining'] ?? $this->daysUntil((string) ($row['current_expiry'] ?? ''));
        $regId = (int) ($row['registration_id'] ?? 0);
        if (!array_key_exists($regId, $reminderCache)) {
            $reminderCache[$regId] = $this->reminderDaysForRegistration($brandId, $regId);
        }
        $reminder = max(1, (int) $reminderCache[$regId]);
        if ($days === null) {
            return true;
        }
        return (int) $days <= $reminder;
    }

    protected function reminderDaysForRegistration($brandId, $registrationId)
    {
        $registrationId = (int) $registrationId;
        if ($registrationId <= 0) {
            return 30;
        }
        $reg = $this->db->table('amserp_asset_registrations')
            ->select('digital_meta_json')
            ->where('brand_id', (int) $brandId)
            ->where('id', $registrationId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$reg) {
            return 30;
        }
        return AssetRegistryModel::digitalRenewalReminderDays($this->decode($reg['digital_meta_json'] ?? null));
    }

    /** Staff-facing fields only — hide finance/payment internals. */
    protected function staffSafeRow(array $row)
    {
        $status = strtolower((string) ($row['status'] ?? ''));
        $staffStatus = 'Subscription status';
        if (in_array($status, array('renewed'), true)) {
            $staffStatus = 'Renewed';
        } elseif (in_array($status, array('awaiting_access_confirm'), true)) {
            $staffStatus = 'Confirm Access';
        } elseif (in_array($status, array('rejected', 'do_not_renew', 'cancelled'), true)) {
            $staffStatus = 'Renewal Not Approved';
        } elseif (in_array($status, array('expired'), true)) {
            $staffStatus = 'Expired';
        } elseif (in_array($status, array('at_risk'), true) || ((int) ($row['days_remaining'] ?? 999) <= 30)) {
            $staffStatus = 'Subscription Expiring';
        } elseif (in_array($status, array('finance_pending', 'payment_pending', 'payment_failed', 'on_hold', 'renew', 'review', 'submitted', 'pending_lead', 'pending_admin_review', 'approved', 'renewal_in_progress', 'payment_recorded'), true)) {
            $staffStatus = 'Renewal In Progress';
        } else {
            $staffStatus = 'Upcoming';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'renewal_no' => (string) ($row['renewal_no'] ?? ''),
            'display_asset_id' => (string) ($row['display_asset_id'] ?? ''),
            'asset_name' => (string) ($row['asset_name'] ?? ''),
            'asset_nature' => (string) ($row['asset_nature'] ?? ''),
            'renewal_type' => (string) ($row['renewal_type'] ?? ''),
            'product_plan' => (string) ($row['product_plan'] ?? ''),
            'current_expiry' => $row['current_expiry'] ?? null,
            'requested_expiry' => $row['requested_expiry'] ?? null,
            'days_remaining' => $row['days_remaining'] ?? null,
            'status' => $status,
            'staff_status' => $staffStatus,
            'provider' => (string) ($row['provider'] ?? ''),
            'auto_renewal' => (int) ($row['auto_renewal'] ?? 0),
            'assigned_user_id' => (int) ($row['assigned_user_id'] ?? 0),
            'assigned_user_name' => (string) ($row['assigned_user_name'] ?? ''),
            'can_confirm_access' => $status === 'awaiting_access_confirm',
            'lifecycle_label' => (string) ($row['lifecycle_label'] ?? $staffStatus),
            'available_actions' => is_array($row['available_actions'] ?? null) ? $row['available_actions'] : array(),
            'account_details' => is_array($row['account_details'] ?? null) ? $row['account_details'] : array(),
            'history' => is_array($row['history'] ?? null) ? $row['history'] : array(),
        );
    }

    protected function staffKpis(array $rows)
    {
        $due30 = 0;
        $expired = 0;
        $renewed = 0;
        $rejected = 0;
        foreach ($rows as $r) {
            $st = strtolower((string) ($r['status'] ?? ''));
            $days = $r['days_remaining'];
            if ($st === 'renewed') {
                $renewed++;
            } elseif (in_array($st, array('rejected', 'do_not_renew', 'cancelled'), true)) {
                $rejected++;
            } elseif ($st === 'expired' || ($days !== null && (int) $days < 0)) {
                $expired++;
            } elseif ($days !== null && (int) $days <= 30) {
                $due30++;
            }
        }
        return array(
            'due_30' => $due30,
            'expired' => $expired,
            'renewed' => $renewed,
            'rejected' => $rejected,
        );
    }

    public function discoverFromRegistry(array $user)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);

        $regs = $this->db->table('amserp_asset_registrations')
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            // Keep renewals available while Tracking can still flag Renewal Due.
            // Permanently closed custodial states stay excluded.
            ->whereNotIn('lifecycle_status', array('missing', 'lost', 'disposal_pending', 'disposed', 'retired'))
            ->orderBy('id', 'DESC')
            ->limit(800)
            ->get()->getResultArray();

        $created = 0;
        foreach ($regs as $reg) {
            $meta = $this->decode($reg['digital_meta_json'] ?? null);
            $candidates = array();

            if ((string) ($reg['asset_nature'] ?? '') === 'digital') {
                if (!empty($meta['auto_renewal'])) {
                    continue;
                }
                $expiry = AssetRegistryModel::digitalRenewalDueDate($meta);
                if ($expiry !== '') {
                    $candidates[] = array(
                        'renewal_type' => 'digital',
                        'request_source' => 'discovered',
                        'current_expiry' => $expiry,
                        'product_plan' => (string) ($meta['plan_edition'] ?? $meta['plan'] ?? $reg['asset_type'] ?? ''),
                        'provider' => (string) ($meta['provider_vendor'] ?? $meta['provider'] ?? $reg['brand_name'] ?? ''),
                        'auto_renewal' => 0,
                        'estimated_amount' => (float) ($meta['purchase_amount'] ?? 0),
                        'currency' => (string) ($meta['currency'] ?? 'INR'),
                        'reminder_days' => AssetRegistryModel::digitalRenewalReminderDays($meta),
                    );
                }
            }

            $wEnd = (string) ((is_array($meta['warranty'] ?? null) ? ($meta['warranty']['end'] ?? '') : ''));
            if ($wEnd !== '' && (string) ($reg['asset_nature'] ?? '') === 'physical') {
                $candidates[] = array(
                    'renewal_type' => 'warranty_extension',
                    'request_source' => 'discovered',
                    'current_expiry' => $wEnd,
                    'product_plan' => 'Warranty — ' . (string) ($meta['warranty']['provider'] ?? 'OEM'),
                    'provider' => (string) ($meta['warranty']['provider'] ?? ''),
                    'auto_renewal' => 0,
                    'estimated_amount' => 0,
                    'currency' => 'INR',
                );
            }

            foreach ($candidates as $c) {
                try {
                    $days = $this->daysUntil($c['current_expiry']);
                    $reminder = max(1, (int) ($c['reminder_days'] ?? AssetRegistryModel::digitalRenewalReminderDays($meta)));
                    // e.g. reminder 6 → first appear on (renewal date minus 6 days).
                    if ($days === null || $days > $reminder) {
                        continue;
                    }
                    $cycleKey = (string) ($c['renewal_type'] ?? 'digital') . ':' . (int) $reg['id'] . ':' . (string) $c['current_expiry'];
                    if ($this->hasOpenForAsset($brandId, (int) $reg['id'], $c['renewal_type'], $c['current_expiry'], $cycleKey)) {
                        continue;
                    }
                    $c['cycle_key'] = $cycleKey;
                    $c['request_source'] = (string) ($c['request_source'] ?? 'discovered');
                    $this->createFromRegistration($user, $reg, $c);
                    $created++;
                } catch (\Throwable $e) {
                    // Skip one bad asset; continue discovering the rest.
                }
            }
        }

        return array('created' => $created, 'summary' => $this->summarize($brandId));
    }

    public function createFromRegistration(array $user, array $reg, array $data)
    {
        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        $blocked = array('missing', 'lost', 'disposal_pending', 'disposed', 'retired');
        // Digital subscriptions may still need renewal while marked damaged/unusable.
        if ((string) ($reg['asset_nature'] ?? '') !== 'digital') {
            $blocked[] = 'incident_under_review';
            $blocked[] = 'damaged_unusable';
        }
        if (in_array($life, $blocked, true)) {
            throw new \RuntimeException('Assets under an unresolved incident, in disposal, disposed, or retired cannot enter renewal.');
        }
        $brandId = $this->brandId($user);
        $now = date('Y-m-d H:i:s');
        $expiry = (string) ($data['current_expiry'] ?? '');
        $days = $this->daysUntil($expiry);
        $status = 'upcoming';
        if ($days !== null && $days < 0) {
            $status = 'expired';
        } elseif ($days !== null && $days <= 7) {
            $status = 'at_risk';
        }

        $assignee = $this->db->table('amserp_asset_assignments')
            ->where('brand_id', $brandId)
            ->where('registration_id', (int) $reg['id'])
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        $renewalType = (string) ($data['renewal_type'] ?? 'digital');
        $cycleKey = trim((string) ($data['cycle_key'] ?? ''));
        if ($cycleKey === '') {
            $cycleKey = $renewalType . ':' . (int) $reg['id'] . ':' . $expiry;
        }
        $requestSource = trim((string) ($data['request_source'] ?? ''));
        if ($requestSource === '') {
            $requestSource = !empty($data['auto_renewal']) ? 'auto_renew' : 'discovered';
        }

        $row = array(
            'brand_id' => $brandId,
            'renewal_no' => $this->nextNumber($this->table, 'renewal_no', 'RNW-', $brandId),
            'renewal_type' => $renewalType,
            'request_source' => $requestSource,
            'cycle_key' => $cycleKey,
            'registration_id' => (int) $reg['id'],
            'display_asset_id' => (string) ($reg['display_asset_id'] ?? ''),
            'asset_name' => (string) ($reg['asset_name'] ?? ''),
            'asset_nature' => (string) ($reg['asset_nature'] ?? 'digital'),
            'department_id' => !empty($reg['department_id']) ? (int) $reg['department_id'] : null,
            'department_name' => (string) ($reg['department_name'] ?? ''),
            'assigned_user_id' => ($assignee && (int) ($assignee['employee_user_id'] ?? 0) > 0)
                ? (int) $assignee['employee_user_id']
                : null,
            'assigned_user_name' => $assignee ? (string) ($assignee['employee_name'] ?? '') : '',
            'raised_by_user_id' => !empty($data['raised_by_user_id']) ? (int) $data['raised_by_user_id'] : $this->actorId($user),
            'raised_by_name' => (string) ($data['raised_by_name'] ?? $this->actorName($user)),
            'raised_for_user_id' => !empty($data['raised_for_user_id']) ? (int) $data['raised_for_user_id'] : null,
            'raised_for_name' => (string) ($data['raised_for_name'] ?? ''),
            'lead_user_id' => !empty($data['lead_user_id']) ? (int) $data['lead_user_id'] : null,
            'product_plan' => (string) ($data['product_plan'] ?? ''),
            'provider' => (string) ($data['provider'] ?? ''),
            'current_expiry' => $expiry !== '' ? $expiry : null,
            'requested_expiry' => null,
            'renewal_duration' => (string) ($data['renewal_duration'] ?? ''),
            'estimated_amount' => (float) ($data['estimated_amount'] ?? 0),
            'actual_amount' => null,
            'currency' => (string) ($data['currency'] ?? 'INR'),
            'auto_renewal' => !empty($data['auto_renewal']) ? 1 : 0,
            'status' => $status,
            'finance_status' => 'not_required',
            'payment_status' => 'not_started',
            'details_json' => json_encode(array_merge(
                isset($data['details']) && is_array($data['details']) ? $data['details'] : array(),
                array('reminder_days' => max(1, (int) ($data['reminder_days'] ?? 30)))
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode(array(array(
                'event' => 'discovered',
                'at' => $now,
                'by' => $this->actorName($user),
                'days_remaining' => $days,
                'request_source' => $requestSource,
            )), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by_user_id' => $this->actorId($user),
            'updated_by_user_id' => $this->actorId($user),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        // Drop new columns if schema not yet migrated (safe fallback).
        try {
            $fields = $this->db->getFieldNames($this->table);
            foreach (array_keys($row) as $col) {
                if (!in_array($col, $fields, true)) {
                    unset($row[$col]);
                }
            }
        } catch (\Throwable $e) {
        }

        $this->db->table($this->table)->insert($row);
        return $this->findRenewal($brandId, (int) $this->db->insertID());
    }

    public function findRenewal($brandId, $id)
    {
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $id)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        return $row ? $this->hydrate($row) : null;
    }

    public function decide(array $user, $id, $action, array $data = array())
    {
        $brandId = $this->brandId($user);
        $row = $this->findRenewal($brandId, $id);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        $registration = $this->db->table('amserp_asset_registrations')
            ->select('lifecycle_status')
            ->where('brand_id', $brandId)
            ->where('id', (int) ($row['registration_id'] ?? 0))
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if ($registration) {
            $life = strtolower((string) ($registration['lifecycle_status'] ?? ''));
            $nature = '';
            try {
                $natRow = $this->db->table('amserp_asset_registrations')
                    ->select('asset_nature')
                    ->where('brand_id', $brandId)
                    ->where('id', (int) ($row['registration_id'] ?? 0))
                    ->get(1)->getRowArray();
                $nature = strtolower((string) ($natRow['asset_nature'] ?? ''));
            } catch (\Throwable $e) {
            }
            $blocked = array('missing', 'lost', 'disposal_pending', 'disposed', 'retired');
            if ($nature !== 'digital') {
                $blocked[] = 'incident_under_review';
                $blocked[] = 'damaged_unusable';
            }
            if (in_array($life, $blocked, true)) {
                throw new \RuntimeException('Assets under an unresolved incident, in disposal, disposed, or retired cannot continue through renewal.');
            }
        }
        $action = strtolower(trim((string) $action));
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $now = date('Y-m-d H:i:s');
        $update = array(
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        );

        if ($action === 'lead_approve' || $action === 'lead_reject' || $action === 'lead_request_info' || $action === 'request_info') {
            $role = strtolower((string) ($user['role'] ?? ''));
            $isLead = $role === 'operator' || !empty($user['is_team_lead']);
            $isAdmin = !in_array($role, array('staff', 'employee', 'operator'), true) || in_array($role, array('owner', 'admin', 'manager'), true);
            // request_info may be lead or admin depending on stage
            if ($action === 'lead_approve' || $action === 'lead_reject' || ($action === 'request_info' && strtolower((string) ($row['status'] ?? '')) === 'pending_lead') || $action === 'lead_request_info') {
                if (!$isLead) {
                    throw new \RuntimeException('Only a Team Lead can review this renewal.');
                }
                if (!in_array(strtolower((string) ($row['status'] ?? '')), array('pending_lead', 'more_info_required'), true)) {
                    throw new \RuntimeException('This renewal is not awaiting Team Lead review.');
                }
                if ($action === 'lead_reject' || ($action === 'reject' && false)) {
                    // handled below via lead_reject
                }
                if ($action === 'lead_reject') {
                    $reason = trim((string) ($data['reason'] ?? $data['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A rejection reason is required.');
                    }
                    $update['status'] = 'rejected';
                    $update['rejection_reason'] = $reason;
                    $details['lifecycle_label'] = 'Rejected by Team Lead';
                    $history[] = array('event' => 'lead_rejected', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
                } elseif ($action === 'lead_request_info' || $action === 'request_info') {
                    $reason = trim((string) ($data['reason'] ?? $data['notes'] ?? ''));
                    if ($reason === '') {
                        throw new \InvalidArgumentException('A reason is required when requesting information.');
                    }
                    $update['status'] = 'pending_lead';
                    $details['info_request_reason'] = $reason;
                    $details['info_request_stage'] = 'lead';
                    $details['lifecycle_label'] = 'Information Requested';
                    $history[] = array('event' => 'lead_request_info', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
                } else {
                    $update['status'] = 'pending_admin_review';
                    $details['lifecycle_label'] = 'Pending Admin Review';
                    $history[] = array('event' => 'lead_approved', 'at' => $now, 'by' => $this->actorName($user));
                }
            } elseif ($action === 'request_info') {
                // Admin request info
                if (!in_array(strtolower((string) ($row['status'] ?? '')), array('pending_admin_review', 'submitted', 'more_info_required'), true)) {
                    throw new \RuntimeException('Information can only be requested during Admin review.');
                }
                $reason = trim((string) ($data['reason'] ?? $data['notes'] ?? ''));
                if ($reason === '') {
                    throw new \InvalidArgumentException('A reason is required when requesting information.');
                }
                $update['status'] = 'pending_admin_review';
                $details['info_request_reason'] = $reason;
                $details['info_request_stage'] = 'admin';
                $details['lifecycle_label'] = 'Information Requested';
                $history[] = array('event' => 'admin_request_info', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
            }
        } elseif ($action === 'admin_approve') {
            if (!in_array(strtolower((string) ($row['status'] ?? '')), array(
                'pending_admin_review', 'submitted', 'upcoming', 'at_risk', 'expired', 'due', 'overdue',
            ), true)) {
                throw new \RuntimeException('This renewal is not awaiting Admin review.');
            }
            $update['status'] = 'approved';
            $details['lifecycle_label'] = 'Approved';
            $history[] = array('event' => 'admin_approved', 'at' => $now, 'by' => $this->actorName($user), 'note' => (string) ($data['notes'] ?? $data['admin_notes'] ?? ''));
        } elseif ($action === 'admin_reject') {
            $reason = trim((string) ($data['reason'] ?? $data['rejection_reason'] ?? ''));
            if ($reason === '') {
                throw new \InvalidArgumentException('A rejection reason is required.');
            }
            if (!in_array(strtolower((string) ($row['status'] ?? '')), array('pending_admin_review', 'submitted', 'approved'), true)) {
                throw new \RuntimeException('This renewal cannot be rejected in its current stage.');
            }
            $update['status'] = 'rejected';
            $update['rejection_reason'] = $reason;
            $details['lifecycle_label'] = 'Rejected';
            $history[] = array('event' => 'admin_rejected', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
        } elseif ($action === 'start_renewal' || $action === 'renew' || $action === 'change_plan') {
            $allowedStart = array(
                'approved', 'renewal_in_progress', 'payment_pending', 'payment_failed', 'on_hold', 'finance_pending',
                // Auto-discovered due/expired rows can be started by Admin without a separate request.
                'upcoming', 'at_risk', 'expired', 'due', 'overdue',
            );
            if (!in_array(strtolower((string) ($row['status'] ?? '')), $allowedStart, true)) {
                throw new \RuntimeException('This renewal cannot be started in its current stage.');
            }
            if (!empty($data['requested_expiry'])) {
                $update['requested_expiry'] = (string) $data['requested_expiry'];
            }
            if (isset($data['estimated_amount'])) {
                $update['estimated_amount'] = (float) $data['estimated_amount'];
            }
            if (!empty($data['currency'])) {
                $update['currency'] = strtoupper(trim((string) $data['currency'])) ?: 'INR';
            }
            if (!empty($data['renewal_duration'])) {
                $update['renewal_duration'] = (string) $data['renewal_duration'];
            }
            if (!empty($data['product_plan'])) {
                $update['product_plan'] = (string) $data['product_plan'];
            }
            if ($action === 'change_plan') {
                $details['change_plan'] = true;
                $details['requested_plan'] = (string) ($data['product_plan'] ?? $row['product_plan']);
            }
            // Manual start leaves auto-renew monitoring — Admin is renewing this cycle by hand.
            if (!empty($row['auto_renewal'])) {
                $update['auto_renewal'] = 0;
                $details['was_auto_renewal'] = 1;
                $details['manual_renewal_override'] = 1;
            }
            $amount = (float) ($update['estimated_amount'] ?? $row['estimated_amount'] ?? 0);
            // Do not create Finance ERP request at start — receipt handoff happens after Mark Renewed.
            $update['status'] = 'renewal_in_progress';
            if ($amount <= 0) {
                $update['finance_status'] = 'not_required';
            } else {
                $update['finance_status'] = empty($row['finance_status']) || in_array((string) $row['finance_status'], array('none', 'not_required'), true)
                    ? 'not_started'
                    : (string) $row['finance_status'];
            }
            $details['lifecycle_label'] = 'Renewal In Progress';
            $details['finance_required'] = $amount > 0 ? 1 : 0;
            $history[] = array('event' => $action === 'start_renewal' ? 'start_renewal' : $action, 'at' => $now, 'by' => $this->actorName($user));
        } elseif ($action === 'update_renewal') {
            if (!in_array(strtolower((string) ($row['status'] ?? '')), array('renewal_in_progress', 'payment_pending', 'payment_recorded', 'finance_pending', 'on_hold'), true)) {
                throw new \RuntimeException('Renewal can only be updated while in progress.');
            }
            if (!empty($data['product_plan'])) {
                $update['product_plan'] = (string) $data['product_plan'];
            }
            if (isset($data['estimated_amount'])) {
                $update['estimated_amount'] = (float) $data['estimated_amount'];
            }
            if (!empty($data['currency'])) {
                $update['currency'] = strtoupper(trim((string) $data['currency'])) ?: 'INR';
            }
            if (!empty($data['requested_expiry'])) {
                $update['requested_expiry'] = (string) $data['requested_expiry'];
            }
            $details['progress_notes'] = (string) ($data['progress_notes'] ?? $data['notes'] ?? '');
            $pay = is_array($details['payment'] ?? null) ? $details['payment'] : array();
            $newPlan = trim((string) ($data['new_plan'] ?? $data['product_plan'] ?? $pay['new_plan'] ?? ''));
            if ($newPlan !== '') {
                $pay['new_plan'] = $newPlan;
                $update['product_plan'] = $newPlan;
            }
            $renewalStart = trim((string) ($data['renewal_start'] ?? $data['subscription_start'] ?? $pay['subscription_start'] ?? ''));
            if ($renewalStart !== '') {
                $pay['subscription_start'] = $renewalStart;
            }
            $newExpiry = trim((string) ($data['new_expiry'] ?? $data['requested_expiry'] ?? ''));
            if ($newExpiry !== '') {
                $this->assertRenewalExpiryIsForward($newExpiry, (string) ($row['current_expiry'] ?? ''), 'update renewal');
                $pay['new_expiry'] = $newExpiry;
                $update['requested_expiry'] = $newExpiry;
            }
            if (isset($data['actual_amount']) || isset($data['amount'])) {
                $pay['actual_amount'] = (float) ($data['actual_amount'] ?? $data['amount'] ?? 0);
                $update['actual_amount'] = $pay['actual_amount'];
                if ($pay['actual_amount'] > 0 && (float) ($row['estimated_amount'] ?? 0) <= 0) {
                    $update['estimated_amount'] = $pay['actual_amount'];
                }
            }
            if (!empty($data['currency'])) {
                $pay['currency'] = strtoupper(trim((string) $data['currency'])) ?: 'INR';
            }
            if (isset($data['billing_cycle'])) {
                $pay['billing_cycle'] = (string) $data['billing_cycle'];
            }
            if (isset($data['invoice']) || isset($data['invoice_number'])) {
                $pay['invoice'] = (string) ($data['invoice'] ?? $data['invoice_number'] ?? '');
            }
            $emails = trim((string) ($data['account_emails'] ?? $data['emails'] ?? $data['login_email'] ?? ''));
            if ($emails !== '') {
                $pay['account_emails'] = $emails;
                if (!is_array($details['account_details'] ?? null)) {
                    $details['account_details'] = array();
                }
                $details['account_details']['login_email'] = $emails;
            }
            $details['payment'] = $pay;
            $details['lifecycle_label'] = 'Add payment receipt';
            if (strtolower((string) ($row['status'] ?? '')) !== 'payment_recorded') {
                $update['status'] = 'renewal_in_progress';
            }
            $history[] = array('event' => 'update_renewal', 'at' => $now, 'by' => $this->actorName($user), 'note' => $details['progress_notes']);
        } elseif ($action === 'mark_renewed') {
            if (!in_array(strtolower((string) ($row['status'] ?? '')), array('renewal_in_progress', 'payment_pending', 'payment_recorded', 'finance_pending', 'approved', 'on_hold'), true)) {
                throw new \RuntimeException('Renewal must be in progress before it can be marked renewed.');
            }
            $newExpiry = trim((string) ($data['new_expiry'] ?? $data['requested_expiry'] ?? $row['requested_expiry'] ?? ''));
            $renewalStart = trim((string) ($data['renewal_start'] ?? $data['subscription_start'] ?? date('Y-m-d')));
            if ($renewalStart === '') {
                throw new \InvalidArgumentException('Renewal start date is required.');
            }
            if ($newExpiry === '') {
                throw new \InvalidArgumentException('New expiry date is required.');
            }
            $this->assertRenewalExpiryIsForward($newExpiry, (string) ($row['current_expiry'] ?? ''), 'mark renewed');
            $newPlan = trim((string) ($data['new_plan'] ?? $data['product_plan'] ?? $row['product_plan'] ?? ''));
            if ($newPlan === '') {
                throw new \InvalidArgumentException('New / renewed plan name is required.');
            }
            $payment = array(
                'actual_amount' => (float) ($data['actual_amount'] ?? $data['amount'] ?? $row['estimated_amount'] ?? 0),
                'currency' => strtoupper(trim((string) ($data['currency'] ?? $row['currency'] ?? 'INR'))) ?: 'INR',
                'payment_date' => (string) ($data['payment_date'] ?? date('Y-m-d')),
                'invoice' => (string) ($data['invoice'] ?? $data['invoice_number'] ?? ''),
                'payment_reference' => (string) ($data['payment_reference'] ?? ''),
                'subscription_start' => $renewalStart,
                'new_expiry' => $newExpiry,
                'billing_cycle' => (string) ($data['billing_cycle'] ?? ''),
                'access_verification' => (string) ($data['access_verification'] ?? $data['access_verification_result'] ?? ''),
                'new_plan' => $newPlan,
                'notes' => (string) ($data['notes'] ?? ''),
                'account_emails' => trim((string) ($data['account_emails'] ?? $data['emails'] ?? $data['login_email'] ?? '')),
            );
            if (!empty($details['payment']['payment_slip_path'])) {
                $payment['payment_slip_path'] = $details['payment']['payment_slip_path'];
                $payment['payment_slip_name'] = $details['payment']['payment_slip_name'] ?? '';
            }
            $details['payment'] = $payment;
            if (!empty($payment['new_plan'])) {
                $update['product_plan'] = $payment['new_plan'];
            }
            $update['actual_amount'] = $payment['actual_amount'];
            // Keep list amount in sync so Est. Amount is not stuck at 0 while receipt is pending.
            if ($payment['actual_amount'] > 0 && (float) ($row['estimated_amount'] ?? 0) <= 0) {
                $update['estimated_amount'] = $payment['actual_amount'];
            }
            $update['requested_expiry'] = $newExpiry;
            $update['payment_status'] = 'recorded';
            $update['currency'] = $payment['currency'];
            if (!empty($row['auto_renewal'])) {
                $update['auto_renewal'] = 0;
                $details['was_auto_renewal'] = 1;
                $details['manual_renewal_override'] = 1;
            }
            if ($payment['account_emails'] !== '') {
                if (!is_array($details['account_details'] ?? null)) {
                    $details['account_details'] = array();
                }
                $details['account_details']['login_email'] = $payment['account_emails'];
            }

            $needsPaidClose = $payment['actual_amount'] > 0;
            $hasReceipt = trim((string) ($payment['payment_slip_path'] ?? '')) !== '';
            if ($needsPaidClose && !$hasReceipt) {
                throw new \RuntimeException('Attach the payment receipt before marking the renewal complete.');
            }

            $brandHasFinance = AmsModuleCapabilities::userHasFinance($user);
            if (!$needsPaidClose || !$brandHasFinance) {
                (new AssetLifecycleService())->applyRenewalToSameAsset($user, (int) $row['registration_id'], array(
                    'renewal_type' => (string) $row['renewal_type'],
                    'previous_expiry' => (string) ($row['current_expiry'] ?? ''),
                    'new_expiry' => $newExpiry,
                    'amount' => (float) $payment['actual_amount'],
                    'currency' => (string) ($payment['currency'] ?? 'INR'),
                    'invoice' => (string) ($payment['invoice'] ?? ''),
                    'subscription_start' => $renewalStart,
                    'plan' => (string) ($payment['new_plan'] ?? $row['product_plan'] ?? ''),
                    'start' => $renewalStart,
                    'end' => $newExpiry,
                    'provider' => (string) ($row['provider'] ?? ''),
                ));
                $update['status'] = 'awaiting_access_confirm';
                $update['finance_status'] = 'not_required';
                $details['lifecycle_label'] = 'Renewed — Awaiting Access Verification';
                $history[] = array(
                    'event' => 'mark_renewed',
                    'at' => $now,
                    'by' => $this->actorName($user),
                    'payment' => $payment,
                    'note' => $needsPaidClose
                        ? 'Receipt recorded in Asset Management. Assigned asset dates updated.'
                        : 'No payment amount — asset dates updated.',
                );
            } else {
                // Paid: work done → add receipt → send Finance → complete + update user.
                $update['status'] = 'payment_recorded';
                $update['finance_status'] = $hasReceipt ? 'ready_to_send' : 'receipt_pending';
                $details['lifecycle_label'] = $hasReceipt
                    ? 'Ready to send to Finance'
                    : 'Add receipt and send to Finance';
                $details['finance_required'] = 1;
                $history[] = array(
                    'event' => 'mark_renewed',
                    'at' => $now,
                    'by' => $this->actorName($user),
                    'payment' => $payment,
                    'note' => $hasReceipt
                        ? 'Renewal work done — receipt on file. Send to Finance to close and update the assigned user.'
                        : 'Renewal work done — add payment receipt, then Send to Finance to close and update the assigned user.',
                );
            }
        } elseif ($action === 'do_not_renew' || $action === 'cancel') {
            $update['status'] = $action === 'cancel' ? 'cancelled' : 'do_not_renew';
            $update['rejection_reason'] = trim((string) ($data['reason'] ?? 'Do not renew'));
            $history[] = array('event' => $action, 'at' => $now, 'by' => $this->actorName($user), 'reason' => $update['rejection_reason']);
        } elseif ($action === 'finance_approve') {
            // Linked Finance only — do not change operational renewal status.
            $update['finance_status'] = 'acknowledged';
            if (in_array(strtolower((string) ($row['status'] ?? '')), array('finance_pending', 'payment_pending'), true)) {
                $update['status'] = 'renewal_in_progress';
            }
            $details['lifecycle_label'] = (string) ($details['lifecycle_label'] ?? 'Renewal In Progress');
            $history[] = array('event' => 'finance_acknowledged', 'at' => $now, 'by' => $this->actorName($user));
        } elseif ($action === 'finance_reject') {
            $reason = trim((string) ($data['reason'] ?? $data['rejection_reason'] ?? ''));
            if ($reason === '') {
                throw new \InvalidArgumentException('Finance rejection reason is required.');
            }
            // Never reverse a completed/renewed operational lifecycle for Finance rejection.
            $ops = strtolower((string) ($row['status'] ?? ''));
            if (in_array($ops, array('renewed', 'completed', 'awaiting_access_confirm'), true)) {
                $update['finance_status'] = 'rejected';
                $details['finance_rejection_reason'] = $reason;
                $history[] = array('event' => 'finance_rejected_linked', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
            } else {
                $update['finance_status'] = 'rejected';
                $details['finance_rejection_reason'] = $reason;
                if (in_array($ops, array('finance_pending', 'payment_pending'), true)) {
                    $update['status'] = 'renewal_in_progress';
                }
                $details['lifecycle_label'] = 'Renewal In Progress';
                $history[] = array('event' => 'finance_rejected_linked', 'at' => $now, 'by' => $this->actorName($user), 'reason' => $reason);
            }
        } elseif ($action === 'payment_failed') {
            $update['status'] = 'renewal_in_progress';
            $update['payment_status'] = 'failed';
            $update['finance_status'] = (string) ($row['finance_status'] ?? 'receipt_pending');
            $history[] = array('event' => 'payment_failed', 'at' => $now, 'by' => $this->actorName($user), 'note' => (string) ($data['reason'] ?? ''));
        } elseif ($action === 'record_payment') {
            if (!in_array($row['status'], array('payment_pending', 'payment_failed', 'on_hold', 'payment_recorded', 'renewal_in_progress', 'finance_pending'), true)
                && $row['finance_status'] !== 'approved'
                && $row['finance_status'] !== 'department_approved'
                && $row['finance_status'] !== 'not_required'
                && $row['finance_status'] !== 'acknowledged'
            ) {
                throw new \RuntimeException('Payment can only be recorded during renewal in progress.');
            }
            $newExpiry = trim((string) ($data['new_expiry'] ?? $data['requested_expiry'] ?? $row['requested_expiry'] ?? ''));
            if ($newExpiry === '') {
                throw new \InvalidArgumentException('New expiry date is required before recording payment.');
            }
            if ($row['status'] === 'renewed' || $row['status'] === 'completed') {
                throw new \RuntimeException('This renewal is already completed.');
            }
            $payment = array(
                'actual_amount' => (float) ($data['actual_amount'] ?? $row['estimated_amount'] ?? 0),
                'currency' => (string) ($data['currency'] ?? $row['currency'] ?? 'INR'),
                'payment_date' => (string) ($data['payment_date'] ?? date('Y-m-d')),
                'transaction_id' => (string) ($data['transaction_id'] ?? ''),
                'payment_reference' => (string) ($data['payment_reference'] ?? ''),
                'invoice' => (string) ($data['invoice'] ?? $data['invoice_number'] ?? ''),
                'provider' => (string) ($data['provider'] ?? $row['provider'] ?? ''),
                'subscription_start' => (string) ($data['renewal_start'] ?? $data['subscription_start'] ?? date('Y-m-d')),
                'new_expiry' => $newExpiry,
                'notes' => (string) ($data['notes'] ?? ''),
            );
            if (!empty($details['payment']['payment_slip_path'])) {
                $payment['payment_slip_path'] = $details['payment']['payment_slip_path'];
                $payment['payment_slip_name'] = $details['payment']['payment_slip_name'] ?? '';
            }
            $details['payment'] = $payment;
            $update['actual_amount'] = $payment['actual_amount'];
            $update['requested_expiry'] = $newExpiry;
            $update['payment_status'] = 'recorded';
            $update['status'] = 'renewal_in_progress';
            if (empty($payment['payment_slip_path'])) {
                $update['finance_status'] = 'receipt_pending';
            }
            $details['lifecycle_label'] = 'Renewal In Progress';
            $history[] = array('event' => 'payment_recorded', 'at' => $now, 'by' => $this->actorName($user), 'payment' => $payment);
        } elseif ($action === 'send_payment_to_finance') {
            return $this->sendPaymentToFinance($user, $id, $data);
        } elseif ($action === 'sync_finance') {
            return $this->syncRenewalFinance($user, $id);
        } elseif ($action === 'confirm_access') {
            return $this->confirmAccess($user, $id, $data);
        } elseif ($action === 'verify_auto_renew') {
            if (empty($row['auto_renewal'])) {
                throw new \RuntimeException('This action applies only to auto-renew monitoring cases.');
            }
            $newExpiry = trim((string) ($data['new_expiry'] ?? $data['verified_expiry'] ?? ''));
            $verified = !empty($data['renewed']) || !empty($data['confirmed']) || strtolower((string) ($data['result'] ?? '')) === 'renewed';
            if (!$verified && $newExpiry === '') {
                throw new \InvalidArgumentException('Confirm whether auto-renew succeeded and enter the new expiry.');
            }
            if ($verified || $newExpiry !== '') {
                if ($newExpiry === '') {
                    throw new \InvalidArgumentException('New expiry is required after successful auto-renewal.');
                }
                $this->assertRenewalExpiryIsForward($newExpiry, (string) ($row['current_expiry'] ?? ''), 'verify auto-renewal');
                (new AssetLifecycleService())->applyRenewalToSameAsset($user, (int) $row['registration_id'], array(
                    'renewal_type' => 'digital',
                    'previous_expiry' => (string) ($row['current_expiry'] ?? ''),
                    'new_expiry' => $newExpiry,
                    'amount' => (float) ($data['actual_amount'] ?? $row['estimated_amount'] ?? 0),
                    'currency' => (string) ($row['currency'] ?? 'INR'),
                    'provider' => (string) ($row['provider'] ?? ''),
                    'subscription_start' => (string) ($data['subscription_start'] ?? date('Y-m-d')),
                    'plan' => (string) ($row['product_plan'] ?? ''),
                    'notes' => 'Auto-renewal verified by Admin',
                ));
                $update['status'] = 'awaiting_access_confirm';
                $update['requested_expiry'] = $newExpiry;
                $update['finance_status'] = 'not_required';
                $details['lifecycle_label'] = 'Auto-renew verified — awaiting access';
                $details['auto_renew_verified'] = true;
                $history[] = array(
                    'event' => 'verify_auto_renew',
                    'at' => $now,
                    'by' => $this->actorName($user),
                    'new_expiry' => $newExpiry,
                    'note' => (string) ($data['notes'] ?? 'Auto-renewal verified'),
                );
            } else {
                $update['status'] = 'at_risk';
                $details['lifecycle_label'] = 'Auto-renew failed — needs manual renewal';
                $history[] = array('event' => 'auto_renew_failed', 'at' => $now, 'by' => $this->actorName($user));
            }
        } elseif ($action === 'retry_payment') {
            if ($row['status'] !== 'payment_failed' && $row['status'] !== 'on_hold' && $row['status'] !== 'renewal_in_progress') {
                throw new \RuntimeException('Only failed / on-hold payments can be retried.');
            }
            $update['status'] = 'renewal_in_progress';
            $update['payment_status'] = 'pending';
            $history[] = array('event' => 'retry_payment', 'at' => $now, 'by' => $this->actorName($user));
        } else {
            throw new \InvalidArgumentException('Unknown renewal action.');
        }

        $update['details_json'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $update['history_json'] = json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update($update);
        return $this->findRenewal($brandId, $id);
    }

    protected function emailsFromRegistration($registrationId)
    {
        $registrationId = (int) $registrationId;
        if ($registrationId <= 0) {
            return 'asset.renewal@company.local';
        }
        try {
            $reg = $this->db->table('amserp_asset_registrations')->where('id', $registrationId)->get(1)->getRowArray();
            if (!$reg) {
                return 'asset.renewal@company.local';
            }
            $meta = $this->decode($reg['digital_meta_json'] ?? null);
            $email = trim((string) ($meta['assigned_email'] ?? $meta['account_emails'] ?? $meta['emails'] ?? ''));
            if ($email !== '') {
                return $email;
            }
        } catch (\Throwable $e) {
        }
        return 'asset.renewal@company.local';
    }

    /**
     * Attach a staff/lead renewal request onto an existing automatic renewal
     * for the same registration + expiry (discovered / auto_renew / digital cycle).
     *
     * @return array|null Linked renewal row, or null when no automatic task exists.
     */
    protected function linkStaffRequestToAutomatic(array $user, array $reg, $expiry, $holderId, $holderName, array $data, array $meta)
    {
        $brandId = $this->brandId($user);
        $openStatuses = self::$openStatuses;
        $auto = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('registration_id', (int) $reg['id'])
            ->where('deleted', 0)
            ->where('renewal_type', 'digital')
            ->where('current_expiry', (string) $expiry)
            ->whereIn('status', $openStatuses)
            ->whereIn('request_source', array('discovered', 'auto_renew', 'automatic', 'system'))
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        // Also accept any open automatic-looking row without staff_request source.
        if (!$auto) {
            $candidate = $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('registration_id', (int) $reg['id'])
                ->where('deleted', 0)
                ->where('renewal_type', 'digital')
                ->where('current_expiry', (string) $expiry)
                ->whereIn('status', $openStatuses)
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            if ($candidate && !in_array(strtolower((string) ($candidate['request_source'] ?? '')), array('staff_request'), true)) {
                $auto = $candidate;
            }
        }

        // Link to open digital maintenance cycle due date when renewal row missing.
        if (!$auto) {
            try {
                $cycle = (new MaintenanceCycleModel())->findOpenCycleForRegistration($brandId, (int) $reg['id']);
                if ($cycle && strtolower((string) ($cycle['asset_nature'] ?? '')) === 'digital'
                    && (string) ($cycle['due_date'] ?? '') === (string) $expiry
                ) {
                    // Create renewal linked to the automatic cycle, or return cycle-backed marker via new renewal.
                    // Prefer creating a staff-linked renewal that references the cycle.
                    $details = array(
                        'linked_maintenance_cycle_id' => (int) $cycle['id'],
                        'linked_maintenance_cycle_no' => (string) ($cycle['cycle_no'] ?? ''),
                        'staff_requested' => true,
                        'linked_to_automatic' => true,
                        'request_kind' => 'renewal',
                        'request_reason' => trim((string) ($data['reason'] ?? $data['justification'] ?? '')),
                    );
                    $created = $this->createFromRegistration($user, $reg, array(
                        'renewal_type' => 'digital',
                        'request_source' => 'staff_linked_automatic',
                        'cycle_key' => 'digital:' . (int) $reg['id'] . ':' . $expiry . ':linked',
                        'current_expiry' => $expiry,
                        'product_plan' => (string) ($meta['plan_edition'] ?? $meta['plan'] ?? ''),
                        'provider' => (string) ($meta['provider_vendor'] ?? $meta['provider'] ?? ''),
                        'details' => $details,
                    ));
                    (new MaintenanceCycleModel())->supersedeDigitalCycle(
                        $brandId,
                        (int) $reg['id'],
                        $expiry,
                        (int) ($created['id'] ?? 0),
                        (string) ($created['renewal_no'] ?? '')
                    );
                    return $this->findRenewal($brandId, (int) $created['id']);
                }
            } catch (\Throwable $e) {
            }
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $actorId = (int) $this->actorId($user);
        $isLead = strtolower((string) ($user['role'] ?? '')) === 'operator' || !empty($user['is_team_lead']);
        $details = $this->decode($auto['details_json'] ?? null);
        $history = $this->decode($auto['history_json'] ?? null);
        $details['staff_requested'] = true;
        $details['linked_to_automatic'] = true;
        $details['request_kind'] = 'renewal';
        $details['request_reason'] = trim((string) ($data['reason'] ?? $data['justification'] ?? ''));
        $details['requested_by_user_id'] = $actorId;
        $details['requested_by_name'] = $this->actorName($user);
        $details['raised_for_user_id'] = $holderId > 0 ? $holderId : $actorId;
        $details['raised_for_name'] = $holderName !== '' ? $holderName : $this->actorName($user);
        $details['lead_initiated'] = $isLead;
        $targetStatus = $isLead ? 'pending_admin_review' : 'pending_lead';
        // Keep automatic statuses that are already past lead (admin-owned).
        $current = strtolower((string) ($auto['status'] ?? ''));
        if (in_array($current, array('upcoming', 'at_risk', 'expired', 'discovered'), true)) {
            $details['lifecycle_label'] = $targetStatus === 'pending_lead' ? 'Pending Lead Review' : 'Pending Admin Review';
        } else {
            $targetStatus = $current;
            $details['lifecycle_label'] = (string) ($details['lifecycle_label'] ?? 'Linked to automatic renewal');
        }
        $history[] = array(
            'event' => 'staff_linked_to_automatic',
            'at' => $now,
            'by' => $this->actorName($user),
            'status' => $targetStatus,
            'note' => 'Staff/lead renewal linked to existing automatic renewal ' . (string) ($auto['renewal_no'] ?? $auto['id']),
        );
        $this->db->table($this->table)->where('id', (int) $auto['id'])->where('brand_id', $brandId)->update(array(
            'status' => $targetStatus,
            'raised_by_user_id' => $actorId,
            'raised_by_name' => $this->actorName($user),
            'raised_for_user_id' => $holderId > 0 ? $holderId : $actorId,
            'raised_for_name' => $holderName !== '' ? $holderName : $this->actorName($user),
            'assigned_user_id' => $holderId > 0 ? $holderId : $actorId,
            'assigned_user_name' => $holderName !== '' ? $holderName : $this->actorName($user),
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
            'updated_by_user_id' => $actorId,
        ));
        (new MaintenanceCycleModel())->supersedeDigitalCycle(
            $brandId,
            (int) $reg['id'],
            $expiry,
            (int) $auto['id'],
            (string) ($auto['renewal_no'] ?? '')
        );
        return $this->findRenewal($brandId, (int) $auto['id']);
    }

    protected function hasOpenForAsset($brandId, $registrationId, $type, $expiry, $cycleKey = '')
    {
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses);
        $cycleKey = trim((string) $cycleKey);
        if ($cycleKey !== '') {
            try {
                $fields = $this->db->getFieldNames($this->table);
                if (in_array('cycle_key', $fields, true)) {
                    $builder->groupStart()
                        ->where('cycle_key', $cycleKey)
                        ->orGroupStart()
                            ->where('renewal_type', (string) $type)
                            ->where('current_expiry', (string) $expiry)
                        ->groupEnd()
                        ->groupEnd();
                    return (int) $builder->countAllResults() > 0;
                }
            } catch (\Throwable $e) {
            }
        }
        $builder->where('renewal_type', (string) $type);
        if ($expiry !== '') {
            $builder->where('current_expiry', $expiry);
        }
        return (int) $builder->countAllResults() > 0;
    }

    /**
     * Open renewal for the same registration (+ optional expiry/plan term).
     *
     * @param int $brandId
     * @param int $registrationId
     * @param string $expiry
     * @return array|null
     */
    public function findOpenRenewalForRegistration($brandId, $registrationId, $expiry = '')
    {
        $this->ensureSchema();
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('deleted', 0)
            ->whereIn('status', self::$openStatuses);
        if (trim((string) $expiry) !== '') {
            $builder->where('current_expiry', (string) $expiry);
        }
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        return $row ? $this->findRenewal((int) $brandId, (int) $row['id']) : null;
    }

    protected function refreshDueStatuses($brandId)
    {
        try {
            $rows = $this->db->table($this->table)
                ->select('id, current_expiry, status')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->whereIn('status', array('upcoming', 'at_risk', 'expired', 'review'))
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $days = $this->daysUntil((string) ($row['current_expiry'] ?? ''));
                $next = (string) $row['status'];
                if ($days === null) {
                    continue;
                }
                if ($days < 0) {
                    $next = 'expired';
                } elseif ($days <= 7) {
                    $next = 'at_risk';
                } elseif (in_array($row['status'], array('expired', 'at_risk'), true) && $days > 7) {
                    $next = 'upcoming';
                }
                if ($next !== $row['status']) {
                    $this->db->table($this->table)->where('id', (int) $row['id'])->update(array(
                        'status' => $next,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Active / History / Finance-pending KPIs aligned with table classification.
     */
    protected function renewalQueueKpis($brandId)
    {
        $brandId = (int) $brandId;
        $active = 0;
        $financePending = 0;
        $completed = 0;
        $rejected = 0;
        try {
            $active = (int) $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('deleted', 0)
                ->groupStart()
                    ->where('asset_nature', 'digital')
                    ->orWhere('renewal_type', 'digital')
                ->groupEnd()
                ->whereIn('status', array_values(array_diff(
                    RrWorkflowStatus::renewalActiveStatuses(),
                    array('pending_lead')
                )))
                ->groupStart()
                    ->where('auto_renewal', 0)
                    ->orWhere('auto_renewal IS NULL', null, false)
                ->groupEnd()
                ->where('request_source !=', 'auto_renew')
                ->countAllResults();

            $financePending = (int) $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('deleted', 0)
                ->groupStart()
                    ->where('asset_nature', 'digital')
                    ->orWhere('renewal_type', 'digital')
                ->groupEnd()
                ->where('status', 'payment_recorded')
                ->whereNotIn('finance_status', array('sent', 'acknowledged', 'payment_completed'))
                ->countAllResults();

            $completed = (int) $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('deleted', 0)
                ->groupStart()
                    ->where('asset_nature', 'digital')
                    ->orWhere('renewal_type', 'digital')
                ->groupEnd()
                ->whereIn('status', array('renewed', 'completed'))
                ->countAllResults();

            $rejected = (int) $this->db->table($this->table)
                ->where('brand_id', $brandId)
                ->where('deleted', 0)
                ->groupStart()
                    ->where('asset_nature', 'digital')
                    ->orWhere('renewal_type', 'digital')
                ->groupEnd()
                ->whereIn('status', array('rejected', 'cancelled', 'do_not_renew', 'skipped', 'discontinued'))
                ->countAllResults();
        } catch (\Throwable $e) {
        }

        return array(
            'active' => $active,
            'finance_pending' => $financePending,
            'completed' => $completed,
            'rejected' => $rejected,
            'due_30' => (int) ($this->summarize($brandId)['due_30'] ?? 0),
            'due_60' => (int) ($this->summarize($brandId)['due_60'] ?? 0),
        );
    }

    protected function kpis($brandId)
    {
        $sum = $this->summarize($brandId);
        $exposure = 0.0;
        try {
            $rows = $this->db->table($this->table)
                ->select('estimated_amount')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->whereIn('status', array('upcoming', 'at_risk', 'finance_pending', 'payment_pending', 'review', 'renew'))
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $exposure += (float) ($r['estimated_amount'] ?? 0);
            }
        } catch (\Throwable $e) {
        }
        return array(
            'due_30' => (int) ($sum['due_30'] ?? 0),
            'due_60' => (int) ($sum['due_60'] ?? 0),
            'finance_pending' => (int) ($sum['finance_pending'] ?? 0),
            'payment_pending' => (int) ($sum['payment_pending'] ?? 0),
            'expired' => (int) ($sum['expired'] ?? 0),
            'estimated_exposure' => round($exposure, 2),
        );
    }

    protected function summarize($brandId)
    {
        $out = array(
            'upcoming' => 0, 'finance_pending' => 0, 'payment_pending' => 0,
            'renewed' => 0, 'rejected' => 0, 'expired' => 0, 'due_30' => 0, 'due_60' => 0,
        );
        try {
            $rows = $this->db->table($this->table)
                ->select('status, current_expiry')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $st = (string) ($row['status'] ?? '');
                if (isset($out[$st])) {
                    $out[$st]++;
                }
                if (in_array($st, array('payment_failed', 'on_hold'), true)) {
                    $out['payment_pending']++;
                }
                if (in_array($st, array('do_not_renew', 'cancelled'), true)) {
                    $out['rejected']++;
                }
                if (in_array($st, array('at_risk'), true)) {
                    $out['expired']++; // surface in at-risk bucket with expired tab
                }
                $days = $this->daysUntil((string) ($row['current_expiry'] ?? ''));
                if ($days !== null && $days >= 0 && $days <= 30 && !in_array($st, array('renewed', 'rejected', 'cancelled', 'do_not_renew'), true)) {
                    $out['due_30']++;
                }
                if ($days !== null && $days >= 0 && $days <= 60 && !in_array($st, array('renewed', 'rejected', 'cancelled', 'do_not_renew'), true)) {
                    $out['due_60']++;
                }
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    protected function hydrate(array $row)
    {
        $row['details'] = $this->decode($row['details_json'] ?? null);
        $row['history'] = $this->decode($row['history_json'] ?? null);
        $payment = is_array($row['details']['payment'] ?? null) ? $row['details']['payment'] : array();
        $row['payment'] = $payment;
        $row['has_payment_receipt'] = trim((string) ($payment['payment_slip_path'] ?? '')) !== '';
        $row['payment_slip_name'] = (string) ($payment['payment_slip_name'] ?? '');
        $st = strtolower((string) ($row['status'] ?? ''));

        // Prefer planned/new expiry once renewal work has moved past monitoring.
        $currentExpiry = (string) ($row['current_expiry'] ?? '');
        $plannedExpiry = trim((string) ($row['requested_expiry'] ?? $payment['new_expiry'] ?? ''));
        $usePlanned = $plannedExpiry !== '' && in_array($st, array(
            'renewal_in_progress', 'payment_pending', 'payment_recorded', 'finance_pending',
            'payment_failed', 'on_hold', 'awaiting_access_confirm',
        ), true);
        // Ignore a planned expiry that is not actually forward (bad mark-renewed data).
        if ($usePlanned) {
            $plannedDays = $this->daysUntil($plannedExpiry);
            $currentDays = $this->daysUntil($currentExpiry);
            if ($plannedDays !== null && $plannedDays <= 0
                && ($currentDays === null || $plannedDays <= $currentDays)
            ) {
                $usePlanned = false;
                if ($st === 'payment_recorded' && empty($row['has_payment_receipt'])) {
                    $row['details']['lifecycle_label'] = 'Correct new expiry, then add receipt';
                    $row['needs_expiry_correction'] = 1;
                }
            }
        }
        $row['display_expiry'] = $usePlanned ? $plannedExpiry : $currentExpiry;
        $row['days_remaining'] = $this->daysUntil($row['display_expiry']);
        $row['days_to_current_expiry'] = $this->daysUntil($currentExpiry);

        $actual = (float) ($row['actual_amount'] ?? $payment['actual_amount'] ?? 0);
        $estimated = (float) ($row['estimated_amount'] ?? 0);
        $row['display_amount'] = $actual > 0 ? $actual : $estimated;
        $row['amount_is_actual'] = $actual > 0 ? 1 : 0;

        $row['account_details'] = is_array($row['details']['account_details'] ?? null) ? $row['details']['account_details'] : array();
        $startedManual = $this->historyHasEvent($row['history'], 'start_renewal')
            || $this->historyHasEvent($row['history'], 'mark_renewed');
        $row['manual_renewal_override'] = (
            !empty($row['details']['manual_renewal_override'])
            || !empty($row['details']['was_auto_renewal'])
            || $startedManual
        ) ? 1 : 0;
        // After manual start/mark, stop presenting the row as Auto-renew monitoring.
        if ($startedManual && !in_array($st, array('upcoming', 'at_risk', 'expired', 'due', 'overdue'), true)) {
            $row['auto_renewal'] = 0;
            $row['manual_renewal_override'] = 1;
        }
        $hasFinance = AmsModuleCapabilities::brandHasFinance((int) ($row['brand_id'] ?? 0));
        $row['has_finance'] = $hasFinance ? 1 : 0;
        $fin = strtolower((string) ($row['finance_status'] ?? ''));
        if ($fin === '') {
            $fin = 'not_required';
        }
        if ($hasFinance && $st === 'payment_recorded' && (float) ($row['actual_amount'] ?? $row['estimated_amount'] ?? 0) > 0
            && empty($row['needs_expiry_correction'])
        ) {
            if (!empty($row['has_payment_receipt']) && !in_array($fin, array('sent', 'acknowledged', 'payment_completed'), true)) {
                $row['lifecycle_label'] = 'Ready to send to Finance';
                if ($fin === 'receipt_pending' || $fin === 'documents_pending' || $fin === 'not_required' || $fin === 'not_started') {
                    $fin = 'ready_to_send';
                    $row['finance_status'] = $fin;
                }
            } elseif (empty($row['has_payment_receipt']) && !in_array($fin, array('sent', 'acknowledged', 'payment_completed'), true)) {
                $row['lifecycle_label'] = 'Add receipt and send to Finance';
                if ($fin !== 'receipt_pending') {
                    $fin = 'receipt_pending';
                    $row['finance_status'] = $fin;
                }
            }
        } else {
            $row['lifecycle_label'] = (string) ($row['details']['lifecycle_label'] ?? $this->renewalLifecycleLabel($st));
            if (!$hasFinance && $st === 'renewal_in_progress') {
                if (!empty($row['has_payment_receipt'])) {
                    $row['lifecycle_label'] = 'Receipt on file — mark renewed';
                } elseif ($this->historyHasEvent($row['history'] ?? array(), 'update_renewal')) {
                    $row['lifecycle_label'] = 'Add payment receipt';
                }
            }
        }
        if (!empty($row['needs_expiry_correction'])) {
            $row['lifecycle_label'] = 'Correct new expiry, then add receipt';
        }
        if (empty($row['lifecycle_label'])) {
            $row['lifecycle_label'] = $this->renewalLifecycleLabel($st);
        }
        $row['finance_link_status'] = $fin;
        $row['finance_link_label'] = $hasFinance ? AssetLifecycleService::financeLinkLabel($fin, true) : '';
        $row['can_attach_receipt'] = in_array($st, array(
            'payment_pending', 'payment_recorded', 'payment_failed', 'on_hold',
            'renewal_in_progress', 'finance_pending',
        ), true);
        $row['can_send_payment_to_finance'] = $hasFinance
            && in_array($st, array('payment_recorded', 'renewal_in_progress', 'finance_pending'), true)
            && !empty($row['has_payment_receipt'])
            && (float) ($row['actual_amount'] ?? $row['estimated_amount'] ?? 0) > 0
            && !in_array(strtolower((string) ($row['finance_status'] ?? '')), array('sent', 'acknowledged', 'payment_completed'), true);
        $row['can_confirm_access'] = ($st === 'awaiting_access_confirm');
        $row['available_actions'] = array(); // filled by decorateRenewalActions when user known
        unset($row['details_json'], $row['history_json']);
        return $row;
    }

    protected function renewalLifecycleLabel($status)
    {
        $map = array(
            'pending_lead' => 'Pending Lead Review',
            'pending_admin_review' => 'Pending Admin Review',
            'submitted' => 'Pending Admin Review',
            'approved' => 'Approved',
            'renewal_in_progress' => 'Renewal In Progress',
            'finance_pending' => 'Renewal In Progress',
            'payment_pending' => 'Renewal In Progress',
            'payment_recorded' => 'Receipt recorded',
            'payment_failed' => 'Renewal In Progress',
            'on_hold' => 'Renewal In Progress',
            'awaiting_access_confirm' => 'Renewed — Access Verification',
            'renewed' => 'Completed',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'do_not_renew' => 'Do Not Renew',
        );
        $s = strtolower((string) $status);
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s));
    }

    public function decorateRenewalActions(array $user, array $row)
    {
        $st = strtolower((string) ($row['status'] ?? ''));
        if (RrWorkflowStatus::isRenewalTerminal($st)) {
            $row['available_actions'] = array();
            $row['is_terminal'] = 1;
            $row['read_only'] = 1;
            return $row;
        }
        $role = strtolower((string) ($user['role'] ?? ''));
        $isLead = $role === 'operator' || !empty($user['is_team_lead']);
        $isAdmin = in_array($role, array('owner', 'admin', 'manager'), true);
        $actions = array();
        if ($st === 'pending_lead' && $isLead) {
            $actions[] = array('code' => 'lead_approve', 'label' => 'Forward to Admin', 'tone' => 'primary');
            $actions[] = array('code' => 'request_info', 'label' => 'Request Information', 'tone' => 'secondary');
            $actions[] = array('code' => 'lead_reject', 'label' => 'Reject', 'tone' => 'danger');
        }
        if (in_array($st, array('pending_admin_review', 'submitted'), true) && $isAdmin) {
            $actions[] = array('code' => 'admin_approve', 'label' => 'Approve Renewal', 'tone' => 'primary');
            $actions[] = array('code' => 'request_info', 'label' => 'Request Information', 'tone' => 'secondary');
            $actions[] = array('code' => 'admin_reject', 'label' => 'Reject', 'tone' => 'danger');
        }
        if ($st === 'approved' && $isAdmin) {
            $actions[] = array('code' => 'start_renewal', 'label' => 'Start Renewal', 'tone' => 'primary');
        }
        if (in_array($st, array('renewal_in_progress', 'finance_pending', 'payment_pending', 'payment_recorded', 'payment_failed', 'on_hold'), true) && $isAdmin) {
            $actions[] = array('code' => 'update_renewal', 'label' => 'Update Renewal', 'tone' => 'secondary');
            $financeSent = in_array(strtolower((string) ($row['finance_status'] ?? $row['finance_link_status'] ?? '')), array(
                'sent', 'acknowledged', 'payment_completed',
            ), true);
            $hasReceipt = !empty($row['has_payment_receipt']);
            $amountDue = (float) ($row['actual_amount'] ?? $row['display_amount'] ?? $row['estimated_amount'] ?? 0);
            $brandHasFinance = AmsModuleCapabilities::userHasFinance($user);
            if ($st !== 'payment_recorded') {
                if ($hasReceipt || ($amountDue <= 0 && $this->historyHasEvent($row['history'] ?? array(), 'update_renewal'))) {
                    $actions[] = array('code' => 'mark_renewed', 'label' => 'Mark Renewed / Upgraded', 'tone' => 'primary');
                }
            } elseif (!$financeSent) {
                if (!$brandHasFinance && $hasReceipt) {
                    $actions[] = array('code' => 'mark_renewed', 'label' => 'Mark Renewed / Upgraded', 'tone' => 'primary');
                } else {
                    $actions[] = array('code' => 'mark_renewed', 'label' => 'Correct renewal details', 'tone' => 'secondary');
                }
            }
            if (!empty($row['can_send_payment_to_finance']) && $brandHasFinance) {
                $actions[] = array(
                    'code' => 'send_payment_to_finance',
                    'label' => 'Send to Finance',
                    'tone' => 'primary',
                );
            }
            if ($financeSent && strtolower((string) ($row['finance_status'] ?? '')) === 'sent') {
                $actions[] = array(
                    'code' => 'sync_finance',
                    'label' => 'Refresh Finance Status',
                    'tone' => 'secondary',
                );
            }
        }
        // Discovered due digital assets: Admin can begin work immediately.
        if (empty($row['auto_renewal']) && in_array($st, array('upcoming', 'at_risk', 'expired', 'due', 'overdue'), true) && $isAdmin) {
            $actions[] = array('code' => 'admin_approve', 'label' => 'Approve & Queue', 'tone' => 'secondary');
            $actions[] = array('code' => 'start_renewal', 'label' => 'Start Renewal', 'tone' => 'primary');
            $actions[] = array('code' => 'do_not_renew', 'label' => 'Do Not Renew', 'tone' => 'danger');
        }
        // Auto-renew: verification only — never auto-complete on expiry date.
        if (!empty($row['auto_renewal']) && in_array($st, array('upcoming', 'at_risk', 'expired', 'due', 'overdue'), true) && $isAdmin) {
            $actions[] = array('code' => 'verify_auto_renew', 'label' => 'Verify Auto-Renewal', 'tone' => 'primary');
            $actions[] = array('code' => 'start_renewal', 'label' => 'Start Manual Renewal', 'tone' => 'secondary');
            $actions[] = array('code' => 'do_not_renew', 'label' => 'Do Not Renew', 'tone' => 'danger');
        }
        if ($st === 'awaiting_access_confirm') {
            $actions[] = array('code' => 'confirm_access', 'label' => 'Confirm Access', 'tone' => 'primary');
        }
        $row['available_actions'] = $actions;
        $row['is_terminal'] = 0;
        $row['read_only'] = 0;
        return $row;
    }

    /**
     * Attach payment receipt/slip. Required before handing payment details to Finance.
     */
    public function attachPaymentReceipt(array $user, $id, array $file)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $row = $this->findRenewal($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        $st = strtolower((string) ($row['status'] ?? ''));
        if (!in_array($st, array(
            'payment_pending', 'payment_recorded', 'payment_failed', 'on_hold',
            'renewal_in_progress', 'finance_pending', 'awaiting_access_confirm',
        ), true)) {
            throw new \RuntimeException('Payment receipt can be attached after renewal work is in progress.');
        }
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Payment receipt file is required.');
        }
        if ((int) ($file['size'] ?? 0) > 10485760) {
            throw new \InvalidArgumentException('File exceeds 10 MB limit.');
        }

        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUploadAsPdf($file, $user, 'renewals', (int) $row['id'], 'receipt');
        $rel = $storedFile['relative_path'];
        $stored = $storedFile['stored_name'];
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $payment = is_array($details['payment'] ?? null) ? $details['payment'] : array();
        $payment['payment_slip_path'] = $rel;
        $payment['payment_slip_name'] = (string) ($storedFile['original_name'] ?? ($file['name'] ?? $stored));
        $payment['receipt_attached_at'] = date('Y-m-d H:i:s');
        $payment['receipt_attached_by'] = $this->actorName($user);
        $details['payment'] = $payment;

        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $history[] = array(
            'event' => 'payment_receipt_attached',
            'at' => date('Y-m-d H:i:s'),
            'by' => $this->actorName($user),
            'file' => $payment['payment_slip_name'],
            'note' => 'Receipt attached.',
        );

        $update = array(
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update($update);

        try {
            $regId = (int) ($row['registration_id'] ?? 0);
            if ($regId > 0) {
                (new AssetRegistryModel())->registerStoredAssetDocument($user, $regId, array(
                    'doc_type' => 'receipt',
                    'file_name' => (string) $payment['payment_slip_name'],
                    'stored_name' => $stored,
                    'relative_path' => $rel,
                    'mime_type' => (string) ($storedFile['mime'] ?? 'application/pdf'),
                    'file_size' => (int) ($storedFile['size'] ?? 0),
                    'notes' => 'Renewal payment receipt · ' . (string) ($row['renewal_no'] ?? ('#' . $id)),
                    'source' => 'renewal',
                    'source_id' => (int) $id,
                ));
            }
        } catch (\Throwable $e) {
        }

        return $this->findRenewal($brandId, (int) $id);
    }

    /**
     * Hand payment details + receipt to Finance, then complete renewal on SAME asset.
     */
    public function sendPaymentToFinance(array $user, $id, array $data = array())
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $row = $this->findRenewal($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        $st = strtolower((string) ($row['status'] ?? ''));
        $payStatus = strtolower((string) ($row['payment_status'] ?? ''));
        if ($st === 'renewed' || $st === 'completed') {
            throw new \RuntimeException('This renewal is already completed.');
        }
        if (!in_array($st, array('payment_recorded', 'renewal_in_progress', 'finance_pending', 'payment_pending', 'awaiting_access_confirm'), true)
            && $payStatus !== 'recorded'
        ) {
            throw new \RuntimeException('Mark the renewal completed (with payment details) before sending the receipt to Finance.');
        }

        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $payment = is_array($details['payment'] ?? null) ? $details['payment'] : array();
        if (empty($payment)) {
            throw new \RuntimeException('No payment details found to send.');
        }
        if (trim((string) ($payment['payment_slip_path'] ?? '')) === '') {
            throw new \RuntimeException('Attach the payment receipt before sending payment details to Finance.');
        }
        $newExpiry = trim((string) ($payment['new_expiry'] ?? $row['requested_expiry'] ?? $data['new_expiry'] ?? ''));
        if ($newExpiry === '') {
            throw new \InvalidArgumentException('New expiry is required to complete renewal.');
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($data['currency'])) {
            $payment['currency'] = strtoupper(trim((string) $data['currency'])) ?: ($payment['currency'] ?? 'INR');
        }
        if (!empty($data['actual_amount'])) {
            $payment['actual_amount'] = (float) $data['actual_amount'];
        }
        if (!empty($data['invoice'])) {
            $payment['invoice'] = (string) $data['invoice'];
        }
        if (!empty($data['notes'])) {
            $payment['notes'] = (string) $data['notes'];
        }
        $emails = trim((string) ($data['account_emails'] ?? $data['emails'] ?? $data['login_email'] ?? $payment['account_emails'] ?? ''));
        if ($emails === '') {
            $acct = is_array($details['account_details'] ?? null) ? $details['account_details'] : array();
            $emails = trim((string) ($acct['login_email'] ?? $acct['recovery_contact_email'] ?? ''));
        }
        if ($emails !== '') {
            $payment['account_emails'] = $emails;
            if (!is_array($details['account_details'] ?? null)) {
                $details['account_details'] = array();
            }
            $details['account_details']['login_email'] = $emails;
        }
        $details['payment'] = $payment;
        $result = (new AssetLifecycleFinanceService())->sendToFinance($user, 'digital_renewal', (int) $id, array_merge($data, array(
            'currency' => (string) ($payment['currency'] ?? $row['currency'] ?? 'INR'),
            'emails' => $emails,
            'account_emails' => $emails,
            'login_email' => $emails,
        )));
        $financeId = (int) ($result['erp_finance_request_id'] ?? 0);
        $financeNo = (string) ($result['erp_finance_request_no'] ?? '');
        $alreadySent = !empty($result['already_sent']);

        $financeCap = $this->knownFinanceCapability($user);
        if (!empty($financeCap['unavailable']) && empty($result['ams_self_confirmed'])) {
            $result = (new AssetLifecycleFinanceService())->amsConfirmHandoff($user, 'digital_renewal', (int) $id, array(
                'notes' => 'Payment recorded in Asset Management (Finance module not enabled for this brand).',
            ));
            $financeId = (int) ($result['erp_finance_request_id'] ?? $financeId);
            $financeNo = (string) ($result['erp_finance_request_no'] ?? $financeNo);
        }
        $financeConfirmed = !empty($result['ams_self_confirmed'])
            || strtolower((string) ($result['finance_status'] ?? '')) === 'confirmed';

        if (!$financeConfirmed) {
            $history = is_array($row['history'] ?? null) ? $row['history'] : array();
            $history[] = array(
                'event' => 'finance_handoff_sent',
                'at' => $now,
                'by' => $this->actorName($user),
                'finance_request_id' => $financeId,
                'finance_request_no' => $financeNo,
                'receipt' => (string) ($payment['payment_slip_name'] ?? ''),
                'already_sent' => $alreadySent ? 1 : 0,
                'note' => 'Sent to Finance' . ($financeNo !== '' ? (' (' . $financeNo . ')') : '')
                    . '. Renewal remains open until Finance completes the shared request.',
            );
            $details['payment_sent_to_finance_at'] = $now;
            $details['payment'] = $payment;
            $details['finance_request_id'] = $financeId;
            $details['finance_request_no'] = $financeNo;
            $details['lifecycle_label'] = 'Finance Decision Pending';
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'finance_pending',
                'payment_status' => 'recorded',
                'finance_status' => 'sent',
                'erp_finance_request_id' => $financeId > 0 ? $financeId : null,
                'erp_finance_request_no' => $financeNo !== '' ? $financeNo : null,
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
            return $this->findRenewal($brandId, (int) $id);
        }

        $assetUpdated = true;
        $assetNote = 'Asset dates updated.';
        try {
            (new AssetLifecycleService())->applyRenewalToSameAsset($user, (int) $row['registration_id'], array(
                'renewal_type' => (string) ($row['renewal_type'] ?? 'digital'),
                'previous_expiry' => (string) ($row['current_expiry'] ?? ''),
                'new_expiry' => $newExpiry,
                'amount' => (float) ($payment['actual_amount'] ?? 0),
                'currency' => (string) ($payment['currency'] ?? 'INR'),
                'invoice' => (string) ($payment['invoice'] ?? ''),
                'payment_reference' => (string) ($payment['payment_reference'] ?? ''),
                'finance_ref' => $financeNo,
                'provider' => (string) ($payment['provider'] ?? $row['provider'] ?? ''),
                'subscription_start' => (string) ($payment['subscription_start'] ?? date('Y-m-d')),
                'plan' => (string) ($payment['new_plan'] ?? $row['product_plan'] ?? ''),
                'contract_reference' => (string) ($details['contract_reference'] ?? ''),
                'start' => (string) ($payment['subscription_start'] ?? date('Y-m-d')),
                'end' => $newExpiry,
                'notes' => (string) ($payment['notes'] ?? ''),
                'payment_slip_path' => (string) ($payment['payment_slip_path'] ?? ''),
                'payment_slip_name' => (string) ($payment['payment_slip_name'] ?? ''),
            ));
        } catch (\Throwable $e) {
            // Never leave Finance sent but renewal open — dates may already be on the asset.
            $assetUpdated = false;
            $assetNote = 'Asset date apply skipped (' . $e->getMessage() . '). Renewal still closed.';
        }

        $assigneeName = (string) ($details['raised_for_name'] ?? $row['assigned_user_name'] ?? $row['raised_for_name'] ?? '');
        $assigneeId = (int) ($details['raised_for_user_id'] ?? $row['assigned_user_id'] ?? $row['raised_for_user_id'] ?? 0);

        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $history[] = array(
            'event' => 'finance_handoff_sent',
            'at' => $now,
            'by' => $this->actorName($user),
            'finance_request_id' => $financeId,
            'finance_request_no' => $financeNo,
            'receipt' => (string) ($payment['payment_slip_name'] ?? ''),
            'already_sent' => $alreadySent ? 1 : 0,
            'note' => ($alreadySent
                    ? 'Linked existing Finance request'
                    : 'Sent to Finance')
                . ($financeNo !== '' ? (' (' . $financeNo . ')') : '')
                . '. ' . $assetNote,
        );
        $history[] = array(
            'event' => 'completed',
            'at' => $now,
            'by' => $this->actorName($user),
            'payment' => $payment,
            'note' => 'Renewal closed/completed after Finance handoff.'
                . ($assigneeName !== '' ? (' Assigned user updated: ' . $assigneeName . '.') : ''),
        );
        if ($assigneeId > 0 || $assigneeName !== '') {
            $history[] = array(
                'event' => 'user_updated',
                'at' => $now,
                'by' => $this->actorName($user),
                'user_id' => $assigneeId,
                'user_name' => $assigneeName,
                'note' => 'Assigned user notified that digital renewal is completed.',
            );
        }

        $details['payment_sent_to_finance_at'] = $now;
        $details['payment'] = $payment;
        $details['finance_request_id'] = $financeId;
        $details['finance_request_no'] = $financeNo;
        $details['lifecycle_label'] = 'Completed';
        $details['asset_dates_applied'] = $assetUpdated ? 1 : 0;
        $details['assigned_user_notified_at'] = $now;
        $details['assigned_user_id'] = $assigneeId;
        $details['assigned_user_name'] = $assigneeName;
        unset($details['finance_handoff_error']);

        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => 'renewed',
            'payment_status' => 'completed',
            'finance_status' => 'confirmed',
            'current_expiry' => $newExpiry,
            'erp_finance_request_id' => $financeId > 0 ? $financeId : ($row['erp_finance_request_id'] ?? null),
            'erp_finance_request_no' => $financeNo !== '' ? $financeNo : ($row['erp_finance_request_no'] ?? null),
            'completed_at' => $now,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        ));

        return $this->findRenewal($brandId, (int) $id);
    }

    protected function syncRenewalFinance(array $user, $id)
    {
        $brandId = $this->brandId($user);
        $row = $this->findRenewal($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        $result = (new AssetLifecycleFinanceService())->syncHandoff($user, 'digital_renewal', (int) $id);
        if (!empty($result['rejected'])) {
            $details = is_array($row['details'] ?? null) ? $row['details'] : array();
            $history = is_array($row['history'] ?? null) ? $row['history'] : array();
            $details['lifecycle_label'] = 'Finance Rejected – Action Required';
            $history[] = array('event' => 'finance_rejected', 'at' => date('Y-m-d H:i:s'), 'by' => $this->actorName($user));
            $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
                'status' => 'payment_recorded',
                'finance_status' => 'rejected',
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_by_user_id' => $this->actorId($user),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return $this->findRenewal($brandId, (int) $id);
        }
        if (empty($result['confirmed'])) {
            return $row;
        }
        // The idempotent send reloads the acknowledged handoff and performs the
        // one final registration update after Finance has actually completed it.
        return $this->sendPaymentToFinance($user, (int) $id, array());
    }

    /**
     * Staff / Team Lead request renewal or upgrade for a digital asset in their custody/team.
     * Plain renewal is blocked when auto_renewal=1; upgrade / change_plan is allowed.
     */
    public function requestStaffRenewal(array $user, array $data)
    {
        $this->ensureSchema();
        $brandId = $this->brandId($user);
        $assetId = trim((string) ($data['asset_id'] ?? $data['display_asset_id'] ?? ''));
        if ($assetId === '') {
            throw new \InvalidArgumentException('Select a digital asset to renew.');
        }
        $registry = new AssetRegistryModel();
        $life = new AssetLifecycleService();
        $reg = $registry->findRegistration($brandId, $assetId);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can be renewed.');
        }
        $role = strtolower((string) ($user['role'] ?? ''));
        $isAdmin = in_array($role, array('owner', 'admin', 'manager'), true);
        $lifeStatus = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        $blockedLife = array('missing', 'lost', 'disposal_pending', 'disposed', 'retired');
        if (!$isAdmin) {
            $blockedLife[] = 'incident_under_review';
            $blockedLife[] = 'damaged_unusable';
        }
        if (in_array($lifeStatus, $blockedLife, true)) {
            throw new \RuntimeException('Assets under an unresolved incident, in disposal, disposed, or retired cannot enter renewal.');
        }
        if (strtolower((string) ($reg['asset_nature'] ?? '')) !== 'digital') {
            throw new \InvalidArgumentException('Digital renewals only — use Physical Repairs for hardware.');
        }
        $meta = $this->decode($reg['digital_meta_json'] ?? null);
        if (!empty($meta['auto_renewal']) && !$isAdmin) {
            $kind = strtolower(trim((string) ($data['request_kind'] ?? $data['renewal_kind'] ?? 'renewal')));
            if (!in_array($kind, array('upgrade', 'change_plan'), true)) {
                throw new \RuntimeException('This asset is set to Auto-renew. Admin monitors renewals automatically. Choose Upgrade to request a plan change, or ask Admin to disable Auto-renew for a manual renewal.');
            }
        }
        $reportable = $life->listReportableAssets($user, 'digital');
        $ok = $isAdmin;
        $match = (string) ($reg['display_asset_id'] ?? $assetId);
        $holderId = 0;
        $holderName = '';
        foreach ($reportable as $r) {
            if ((string) ($r['asset_id'] ?? '') === $match
                || (string) ($r['asset_id'] ?? '') === $assetId
                || (int) ($r['registration_id'] ?? 0) === (int) $reg['id']
            ) {
                $ok = true;
                $holderId = (int) ($r['employee_user_id'] ?? 0);
                $holderName = (string) ($r['employee_name'] ?? '');
                break;
            }
        }
        if (!$ok) {
            throw new \RuntimeException('You can only request renewal for digital assets assigned to you or your team.');
        }
        if ($isAdmin && ($holderId <= 0 || $holderName === '')) {
            $assignee = $this->db->table('amserp_asset_assignments')
                ->where('brand_id', $brandId)
                ->where('registration_id', (int) $reg['id'])
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            if ($assignee) {
                $holderId = (int) ($assignee['employee_user_id'] ?? 0);
                $holderName = (string) ($assignee['employee_name'] ?? '');
            }
        }

        $requestKind = strtolower(trim((string) ($data['request_kind'] ?? $data['renewal_kind'] ?? 'renewal')));
        if (!in_array($requestKind, array('renewal', 'upgrade', 'renew', 'change_plan'), true)) {
            $requestKind = 'renewal';
        }
        if ($requestKind === 'renew' || $requestKind === 'change_plan') {
            $requestKind = $requestKind === 'change_plan' ? 'upgrade' : 'renewal';
        }
        $isUpgrade = $requestKind === 'upgrade';
        $expiry = (string) ($meta['expiry_date'] ?? $meta['subscription_end'] ?? $meta['renewal_date'] ?? $data['current_expiry'] ?? '');

        // Link staff/lead renewals to an existing automatic renewal for the same asset + due date.
        if (!$isUpgrade && $expiry !== '') {
            $linked = $this->linkStaffRequestToAutomatic($user, $reg, $expiry, $holderId, $holderName, $data, $meta);
            if ($linked) {
                return $linked;
            }
        }

        if ($this->hasOpenForAsset($brandId, (int) $reg['id'], 'digital', '')) {
            throw new \RuntimeException('An open renewal already exists for this asset.');
        }

        $actorId = (int) $this->actorId($user);
        $isLead = strtolower((string) ($user['role'] ?? '')) === 'operator' || !empty($user['is_team_lead']);
        // Staff → Team Lead first; Team Lead → Admin; Admin creates a managed request.
        if ($isAdmin) {
            $initialStatus = 'pending_admin_review';
            $requestSource = 'admin_request';
        } elseif ($isLead) {
            $initialStatus = 'pending_admin_review';
            $requestSource = 'lead_request';
        } else {
            $initialStatus = 'pending_lead';
            $requestSource = 'staff_request';
        }
        $created = $this->createFromRegistration($user, $reg, array(
            'renewal_type' => 'digital',
            'request_source' => $requestSource,
            'cycle_key' => 'digital:' . (int) $reg['id'] . ':' . $expiry . ':' . $requestKind,
            'current_expiry' => $expiry,
            'product_plan' => (string) ($data['product_plan'] ?? $meta['plan_edition'] ?? $meta['plan'] ?? $reg['asset_type'] ?? ''),
            'provider' => (string) ($data['provider'] ?? $meta['provider_vendor'] ?? $meta['provider'] ?? ''),
            'auto_renewal' => 0,
            'estimated_amount' => (float) ($data['estimated_amount'] ?? $meta['purchase_amount'] ?? 0),
            'currency' => (string) ($data['currency'] ?? $meta['currency'] ?? 'INR'),
            'renewal_duration' => (string) ($data['renewal_duration'] ?? ''),
            'raised_by_user_id' => $actorId,
            'raised_by_name' => $this->actorName($user),
            'raised_for_user_id' => $holderId > 0 ? $holderId : $actorId,
            'raised_for_name' => $holderName !== '' ? $holderName : $this->actorName($user),
            'status' => $initialStatus,
            'details' => array(
                'staff_requested' => !$isAdmin,
                'admin_requested' => $isAdmin,
                'request_kind' => $isUpgrade ? 'upgrade' : 'renewal',
                'request_reason' => trim((string) ($data['reason'] ?? $data['justification'] ?? '')),
                'requested_by_user_id' => $actorId,
                'requested_by_name' => $this->actorName($user),
                'raised_for_user_id' => $holderId > 0 ? $holderId : $actorId,
                'raised_for_name' => $holderName !== '' ? $holderName : $this->actorName($user),
                'lead_initiated' => $isLead && !$isAdmin,
                'lifecycle_label' => $initialStatus === 'pending_lead' ? 'Pending Lead Review' : 'Pending Admin Review',
                'account_details' => array(
                    'product_service_name' => (string) ($meta['product_service'] ?? $reg['asset_name'] ?? ''),
                    'plan' => (string) ($meta['plan_edition'] ?? $meta['plan'] ?? ''),
                    'workspace_name' => (string) ($meta['workspace_name'] ?? ''),
                    'login_email' => (string) ($meta['assigned_email'] ?? ''),
                    'license_seat_identifier' => (string) ($meta['license_reference'] ?? ''),
                    'assigned_employee' => $holderName,
                    'account_owner' => (string) ($meta['account_reference'] ?? ''),
                    'login_url' => (string) ($meta['login_url'] ?? ''),
                    'subscription_start_date' => (string) ($meta['activation_date'] ?? ''),
                    'subscription_expiry_date' => (string) ($meta['expiry_date'] ?? $expiry),
                    'billing_cycle' => (string) ($meta['billing_frequency'] ?? ''),
                    'auto_renewal' => !empty($meta['auto_renewal']) ? 1 : 0,
                    'recovery_contact_email' => (string) ($meta['recovery_contact_email'] ?? ''),
                    'secure_credential_reference' => (string) ($meta['credential_reference'] ?? ''),
                    'access_notes' => (string) ($meta['access_notes'] ?? ''),
                    'mfa_status' => (string) ($meta['mfa_status'] ?? ''),
                ),
                'no_procurement' => true,
                'no_vendor_rfq' => true,
            ),
        ));

        $now = date('Y-m-d H:i:s');
        $history = is_array($created['history'] ?? null) ? $created['history'] : array();
        $forSelf = $holderId <= 0 || $holderId === $actorId;
        $history[] = array(
            'event' => $initialStatus === 'pending_lead'
                ? 'staff_requested'
                : ($forSelf ? 'lead_requested_self' : 'lead_requested_for_member'),
            'at' => $now,
            'by' => $this->actorName($user),
            'status' => $initialStatus,
            'note' => $initialStatus === 'pending_lead'
                ? 'Renewal request submitted for Team Lead review.'
                : ($forSelf
                    ? 'Team Lead raised renewal — sent directly to Asset Admin.'
                    : 'Team Lead raised renewal for team member — sent directly to Asset Admin.'),
        );
        $assigneeId = $holderId > 0 ? $holderId : (int) ($created['assigned_user_id'] ?? 0);
        $this->db->table($this->table)->where('id', (int) $created['id'])->where('brand_id', $brandId)->update(array(
            'status' => $initialStatus,
            'assigned_user_id' => $assigneeId > 0 ? $assigneeId : null,
            'assigned_user_name' => $holderName !== '' ? $holderName : ($created['assigned_user_name'] ?? ''),
            'details_json' => json_encode(array_merge((array) ($created['details'] ?? array()), array(
                'lifecycle_label' => $initialStatus === 'pending_lead' ? 'Pending Lead Review' : 'Pending Admin Review',
            )), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => $now,
            'updated_by_user_id' => $this->actorId($user),
        ));

        (new MaintenanceCycleModel())->supersedeDigitalCycle(
            $brandId,
            (int) $reg['id'],
            $expiry,
            (int) $created['id'],
            (string) ($created['renewal_no'] ?? '')
        );

        return $this->findRenewal($brandId, (int) $created['id']);
    }

    /**
     * Team Lead inbox rows for digital renewals awaiting Lead (and optional history).
     */
    public function listTeamLeadRenewals(array $user, array $filters = array())
    {
        $this->ensureSchema();
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 50)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $empty = array(
            'rows' => array(),
            'summary' => array(
                'total' => 0, 'pending_lead' => 0, 'forwarded' => 0, 'rejected' => 0, 'in_progress' => 0, 'completed' => 0,
            ),
            'pagination' => array('page' => 1, 'pages' => 1, 'total' => 0, 'limit' => $limit),
        );

        $role = strtolower((string) ($user['role'] ?? ''));
        $isLead = $role === 'operator' || !empty($user['is_team_lead']);
        if (!$isLead) {
            return $empty;
        }

        $brandId = $this->brandId($user);
        $deptId = (int) ($user['department_id'] ?? 0);
        $teamIds = (new AssetManagementUserModel())->teamMemberIds($brandId, $deptId, $this->actorId($user));
        if (empty($teamIds)) {
            return $empty;
        }

        $builder = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('deleted', 0)
            ->where('auto_renewal', 0)
            ->groupStart()
                ->whereIn('assigned_user_id', $teamIds);
        // Also match requests raised by team members stored in details_json.
        foreach ($teamIds as $tid) {
            $builder->orLike('details_json', '"requested_by_user_id":' . (int) $tid);
        }
        $builder->groupEnd();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('renewal_no', $search)
                ->orLike('display_asset_id', $search)
                ->orLike('asset_name', $search)
                ->orLike('product_plan', $search)
                ->groupEnd();
        }

        $all = $builder->orderBy('id', 'DESC')->limit(500)->get()->getResultArray();
        $mapped = array();
        $summary = $empty['summary'];

        foreach ($all as $raw) {
            $row = $this->hydrate($raw);
            $row = $this->decorateRenewalActions($user, $row);
            $status = strtolower((string) ($row['status'] ?? ''));
            $details = is_array($row['details'] ?? null) ? $row['details'] : array();
            $requestedBy = (int) ($details['requested_by_user_id'] ?? 0);
            $assigned = (int) ($row['assigned_user_id'] ?? 0);
            if ($requestedBy > 0 && !in_array($requestedBy, $teamIds, true)
                && $assigned > 0 && !in_array($assigned, $teamIds, true)
            ) {
                continue;
            }

            $approval = 'in_progress';
            $fulfill = $status;
            if (in_array($status, array('pending_lead', 'more_info_required'), true)) {
                $approval = 'pending_lead';
            } elseif (in_array($status, array('pending_admin_review', 'submitted'), true)) {
                $approval = 'pending';
            } elseif (in_array($status, array('rejected', 'cancelled', 'do_not_renew'), true)) {
                $approval = 'rejected';
            } elseif (in_array($status, array('renewed', 'completed'), true)) {
                $approval = 'approved';
                $fulfill = 'completed';
            } else {
                $approval = 'approved';
            }

            $summary['total']++;
            if ($approval === 'pending_lead') {
                $summary['pending_lead']++;
            } elseif ($approval === 'pending') {
                $summary['forwarded']++;
            } elseif ($approval === 'rejected') {
                $summary['rejected']++;
            } elseif ($fulfill === 'completed') {
                $summary['completed']++;
            } else {
                $summary['in_progress']++;
            }

            $approvalFilter = strtolower(trim((string) ($filters['approval_status'] ?? '')));
            if ($approvalFilter !== '') {
                $ok = false;
                if ($approvalFilter === 'pending_lead' && $approval === 'pending_lead') {
                    $ok = true;
                } elseif (in_array($approvalFilter, array('forwarded', 'pending'), true) && $approval === 'pending') {
                    $ok = true;
                } elseif ($approvalFilter === 'rejected' && $approval === 'rejected') {
                    $ok = true;
                } elseif (in_array($approvalFilter, array('in_progress', 'approved'), true)
                    && $approval === 'approved' && $fulfill !== 'completed'
                ) {
                    $ok = true;
                } elseif ($approvalFilter === 'completed' && $fulfill === 'completed') {
                    $ok = true;
                }
                if (!$ok) {
                    continue;
                }
            }

            $kind = strtolower((string) ($details['request_kind'] ?? 'renewal'));
            $mapped[] = array(
                'id' => (int) $row['id'],
                'inbox_type' => 'digital_renewal',
                'request_kind' => $kind === 'upgrade' ? 'Digital upgrade' : 'Digital renewal',
                'request_no' => (string) ($row['renewal_no'] ?? ''),
                'requester_name' => (string) ($details['requested_by_name'] ?? $row['assigned_user_name'] ?? ''),
                'employee_code' => '',
                'department_name' => '',
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_category' => (string) ($row['display_asset_id'] ?? ''),
                'asset_type' => 'digital',
                'quantity' => null,
                'priority' => 'normal',
                'approval_status' => $approval,
                'fulfillment_status' => $fulfill === 'completed'
                    ? 'completed'
                    : (string) ($row['lifecycle_label'] ?? $status),
                'can_lead_review' => in_array($status, array('pending_lead', 'more_info_required'), true),
                'submitted_at' => (string) ($row['created_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
                'renewal' => $row,
            );
        }

        $total = count($mapped);
        $pages = max(1, (int) ceil($total / max(1, $limit)));
        $slice = array_slice($mapped, ($page - 1) * $limit, $limit);

        return array(
            'rows' => $slice,
            'summary' => $summary,
            'pagination' => array(
                'page' => $page,
                'pages' => $pages,
                'total' => $total,
                'limit' => $limit,
            ),
        );
    }

    /** Assigned staff confirms digital access after Admin renews the plan. */
    public function confirmAccess(array $user, $id, array $data = array())
    {
        $brandId = $this->brandId($user);
        $row = $this->findRenewal($brandId, (int) $id);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        if (strtolower((string) ($row['status'] ?? '')) !== 'awaiting_access_confirm') {
            throw new \RuntimeException('This renewal is not awaiting access confirmation.');
        }
        $actorId = $this->actorId($user);
        $assignee = (int) ($row['assigned_user_id'] ?? 0);
        $role = strtolower((string) ($user['role'] ?? ''));
        $isAdmin = in_array($role, array('owner', 'admin', 'manager'), true);
        if (!$isAdmin && $assignee > 0 && $assignee !== $actorId) {
            throw new \RuntimeException('Only the assigned staff member can confirm access.');
        }
        $now = date('Y-m-d H:i:s');
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        $history = is_array($row['history'] ?? null) ? $row['history'] : array();
        $details['access_confirmed_at'] = $now;
        $details['access_confirmed_by_user_id'] = $actorId;
        $details['access_confirmed_by_name'] = $this->actorName($user);
        $details['access_confirm_note'] = trim((string) ($data['note'] ?? $data['reason'] ?? ''));
        $details['lifecycle_label'] = 'Completed';
        $history[] = array('event' => 'access_verified', 'at' => $now, 'by' => $this->actorName($user), 'note' => $details['access_confirm_note']);
        $history[] = array('event' => 'completed', 'at' => $now, 'by' => $this->actorName($user));
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', $brandId)->update(array(
            'status' => 'completed',
            'completed_at' => $now,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'history_json' => json_encode($history, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_by_user_id' => $actorId,
            'updated_at' => $now,
        ));
        return $this->findRenewal($brandId, (int) $id);
    }

    protected function historyHasEvent($history, $event)
    {
        if (!is_array($history)) {
            return false;
        }
        $event = strtolower(trim((string) $event));
        foreach ($history as $h) {
            if (strtolower((string) ($h['event'] ?? '')) === $event) {
                return true;
            }
        }
        return false;
    }

    /**
     * New plan end must be after today and after the previous expiry when that is known.
     */
    protected function assertRenewalExpiryIsForward($newExpiry, $previousExpiry = '', $context = 'renewal')
    {
        $newExpiry = substr(trim((string) $newExpiry), 0, 10);
        $previousExpiry = substr(trim((string) $previousExpiry), 0, 10);
        $newTs = strtotime($newExpiry);
        if ($newTs === false) {
            throw new \InvalidArgumentException('Enter a valid new expiry date.');
        }
        $todayTs = strtotime(date('Y-m-d'));
        if ($newTs <= $todayTs) {
            throw new \InvalidArgumentException(
                'New expiry must be a future date when you ' . $context . ' (got ' . $newExpiry . ').'
            );
        }
        if ($previousExpiry !== '') {
            $prevTs = strtotime($previousExpiry);
            if ($prevTs !== false && $newTs <= $prevTs) {
                throw new \InvalidArgumentException(
                    'New expiry must be after the current plan end (' . $previousExpiry . ').'
                );
            }
        }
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
        $today = strtotime(date('Y-m-d'));
        return (int) floor(($ts - $today) / 86400);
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

<?php

namespace App\Models\AssetManagement;

/**
 * Admin Dashboard aggregate — reuses existing AMS models only.
 * Returns one payload so the UI can render without multiple duplicate fetches.
 */
class AdminDashboardModel
{
    /** Admin operations overview stats. */
    public function stats($brandId, array $user)
    {
        $brandId = (int) $brandId;
        $ops = $this->safeOps($brandId, $user);
        $portfolio = $this->safePortfolio($brandId);
        $requests = $this->safeRequests($user);
        $due = $this->safeDue($user);
        $audits = $this->safeAudits($brandId);
        $activity = $this->safeActivity($brandId);

        $attentionCount = 0;
        $attention = $this->buildAttention($ops, $portfolio, $requests, $due, $audits, $attentionCount);

        return array(
            // Backward-compatible ticket KPIs
            'open_tickets' => (int) ($ops['open_tickets'] ?? 0),
            'submitted' => (int) ($ops['submitted'] ?? 0),
            'in_progress' => (int) ($ops['in_progress'] ?? 0),
            'completed' => (int) ($ops['completed'] ?? 0),
            'high_priority' => (int) ($ops['high_priority'] ?? 0),
            'by_type' => is_array($ops['by_type'] ?? null) ? $ops['by_type'] : array(),

            // Executive KPIs
            'kpis' => array(
                'total_assets' => (int) ($portfolio['summary']['total'] ?? 0),
                'assigned_assets' => (int) ($portfolio['summary']['assigned'] ?? 0),
                'available_assets' => (int) ($portfolio['summary']['available'] ?? 0),
                'attention' => (int) $attentionCount,
                'open_requests' => (int) (($requests['pending'] ?? 0) + ($requests['in_progress'] ?? 0)),
                'active_incidents' => (int) (($ops['by_type']['damage_loss']['open'] ?? 0)),
            ),

            'portfolio' => $portfolio,
            'workload' => $this->buildWorkload($ops['by_type'] ?? array()),
            'lifecycle' => is_array($portfolio['lifecycle'] ?? null) ? $portfolio['lifecycle'] : array(),
            'attention_items' => $attention,
            'upcoming' => $this->buildUpcoming($due),
            'activity' => $activity,
            'requests' => $requests,
            'due' => array(
                'kpis' => is_array($due['kpis'] ?? null) ? $due['kpis'] : array(),
            ),
            'audits' => $audits,
            'generated_at' => date('c'),
        );
    }

    protected function safeOps($brandId, array $user)
    {
        try {
            return (new OpsTicketModel())->dashboardStats((int) $brandId, $user);
        } catch (\Throwable $e) {
            return array(
                'open_tickets' => 0,
                'submitted' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'high_priority' => 0,
                'by_type' => array(),
            );
        }
    }

    protected function safePortfolio($brandId)
    {
        $empty = array(
            'summary' => array(
                'total' => 0, 'physical' => 0, 'digital' => 0,
                'available' => 0, 'assigned' => 0, 'needs_maintenance' => 0,
            ),
            'nature' => array('physical' => 0, 'digital' => 0),
            'availability' => array('assigned' => 0, 'available' => 0, 'maintenance' => 0, 'disposed' => 0, 'other' => 0),
            'categories' => array(),
            'lifecycle' => array(),
        );
        try {
            $list = (new AssetTrackingService())->listAssets((int) $brandId, array('limit' => 500));
            $rows = is_array($list['rows'] ?? null) ? $list['rows'] : array();
            $summary = is_array($list['summary'] ?? null) ? $list['summary'] : $empty['summary'];

            $nature = array('physical' => 0, 'digital' => 0);
            $availability = array('assigned' => 0, 'available' => 0, 'maintenance' => 0, 'disposed' => 0, 'other' => 0);
            $categories = array();
            $lifecycle = array();

            foreach ($rows as $row) {
                $isDigital = strtolower((string) ($row['nature'] ?? '')) === 'digital';
                $nature[$isDigital ? 'digital' : 'physical']++;

                $life = strtolower(trim((string) ($row['lifecycle_status'] ?? '')));
                if ($life === '') {
                    $life = 'unknown';
                }
                if (!isset($lifecycle[$life])) {
                    $lifecycle[$life] = 0;
                }
                $lifecycle[$life]++;

                $cat = trim((string) ($row['category'] ?? ''));
                if ($cat === '') {
                    $cat = 'Uncategorized';
                }
                if (!isset($categories[$cat])) {
                    $categories[$cat] = 0;
                }
                $categories[$cat]++;

                $assign = strtolower((string) ($row['assignment_status'] ?? ''));
                $avail = strtolower((string) ($row['availability'] ?? ''));
                if (in_array($life, array('disposed', 'disposed_of', 'written_off'), true)) {
                    $availability['disposed']++;
                } elseif (in_array($life, array('maintenance', 'in_maintenance', 'under_repair', 'repair'), true)
                    || !empty($row['maintenance_in_progress'])
                ) {
                    $availability['maintenance']++;
                } elseif ($assign === 'assigned') {
                    $availability['assigned']++;
                } elseif ($avail === 'available' || $assign === 'unassigned') {
                    $availability['available']++;
                } else {
                    $availability['other']++;
                }
            }

            arsort($categories);
            $topCategories = array();
            $i = 0;
            foreach ($categories as $name => $count) {
                $topCategories[] = array('name' => (string) $name, 'count' => (int) $count);
                if (++$i >= 8) {
                    break;
                }
            }

            $lifeRows = array();
            foreach ($lifecycle as $name => $count) {
                $lifeRows[] = array('name' => (string) $name, 'count' => (int) $count);
            }
            usort($lifeRows, static function ($a, $b) {
                return $b['count'] - $a['count'];
            });

            return array(
                'summary' => array(
                    'total' => (int) ($summary['total'] ?? count($rows)),
                    'physical' => (int) ($summary['physical'] ?? $nature['physical']),
                    'digital' => (int) ($summary['digital'] ?? $nature['digital']),
                    'available' => (int) ($summary['available'] ?? $availability['available']),
                    'assigned' => (int) ($summary['assigned'] ?? $availability['assigned']),
                    'needs_maintenance' => (int) ($summary['needs_maintenance'] ?? 0),
                ),
                'nature' => $nature,
                'availability' => $availability,
                'categories' => $topCategories,
                'lifecycle' => $lifeRows,
            );
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    protected function safeRequests(array $user)
    {
        try {
            return (new AssetRequestModel())->summaryForAdmin($user);
        } catch (\Throwable $e) {
            return array(
                'total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0,
                'cancelled' => 0, 'fulfilled' => 0, 'in_progress' => 0,
            );
        }
    }

    protected function safeDue(array $user)
    {
        try {
            return (new AssetLifecycleService())->dueBoard($user);
        } catch (\Throwable $e) {
            return array('rows' => array(), 'kpis' => array());
        }
    }

    protected function safeAudits($brandId)
    {
        try {
            $model = new AssetAuditModel();
            $dash = $model->dashboard(array('brand_id' => (int) $brandId), array('limit' => 20));
            return is_array($dash['summary'] ?? null) ? $dash['summary'] : array();
        } catch (\Throwable $e) {
            return array(
                'events_30_days' => 0,
                'high_risk_events' => 0,
                'open_audits' => 0,
                'completed_audits' => 0,
            );
        }
    }

    protected function safeActivity($brandId)
    {
        try {
            $rows = (new AssetAuditModel())->listLogs((int) $brandId, array('limit' => 12));
            $out = array();
            foreach ($rows as $row) {
                $out[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'event_type' => (string) ($row['event_type'] ?? ''),
                    'event_label' => (string) ($row['event_label'] ?? ''),
                    'source' => (string) ($row['source'] ?? ''),
                    'asset_id' => (string) ($row['asset_id'] ?? ''),
                    'reference' => (string) ($row['reference'] ?? ''),
                    'status' => (string) ($row['status'] ?? ''),
                    'actor_name' => (string) ($row['actor_name'] ?? 'System'),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                    'risk' => (string) ($row['risk'] ?? 'normal'),
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function buildWorkload(array $byType)
    {
        $map = array(
            array('key' => 'transfer', 'label' => 'Transfers', 'page' => 'transfers'),
            array('key' => 'return', 'label' => 'Returns', 'page' => 'returns-recovery'),
            array('key' => 'maintenance', 'label' => 'Maintenance', 'page' => 'maintenance'),
            array('key' => 'warranty', 'label' => 'Repairs / Renewals', 'page' => 'renewal-and-repairs'),
            array('key' => 'damage_loss', 'label' => 'Incidents', 'page' => 'incidents'),
            array('key' => 'disposal', 'label' => 'Disposal', 'page' => 'disposal'),
            array('key' => 'audit', 'label' => 'Audits', 'page' => 'audits'),
        );
        $rows = array();
        foreach ($map as $item) {
            $row = is_array($byType[$item['key']] ?? null) ? $byType[$item['key']] : array();
            $open = (int) ($row['open'] ?? 0);
            $total = (int) ($row['total'] ?? 0);
            $rows[] = array(
                'key' => $item['key'],
                'label' => $item['label'],
                'page' => $item['page'],
                'open' => $open,
                'total' => $total,
                'pct' => $total > 0 ? (int) round(($open / max($total, 1)) * 100) : 0,
            );
        }
        return $rows;
    }

    protected function buildAttention(array $ops, array $portfolio, array $requests, array $due, array $audits, &$count)
    {
        $items = array();
        $kpis = is_array($due['kpis'] ?? null) ? $due['kpis'] : array();

        $add = static function (&$items, $nameid, $level, $icon, $title, $n, $detail, $page) {
            $n = (int) $n;
            if ($n <= 0) {
                return;
            }
            $items[] = array(
                'id' => $nameid,
                'level' => $level,
                'icon' => $icon,
                'title' => $title,
                'count' => $n,
                'detail' => $detail,
                'page' => $page,
            );
        };

        $add($items, 'maint_overdue', 'critical', 'alarm-clock', 'Maintenance overdue', $kpis['overdue'] ?? 0, 'Scheduled maintenance past due date.', 'maintenance');
        $add($items, 'maint_due', 'warning', 'wrench', 'Maintenance due soon', ($kpis['due_soon'] ?? 0) ?: ($kpis['needs_maintenance'] ?? 0), 'Assets approaching maintenance windows.', 'maintenance');
        $add($items, 'renewal', 'warning', 'refresh-cw', 'Digital renewals due', $kpis['needs_renewal'] ?? 0, 'Licenses or plans needing renewal attention.', 'renewal-and-repairs');
        $add($items, 'incidents', 'critical', 'triangle-alert', 'Unresolved incidents', $ops['by_type']['damage_loss']['open'] ?? 0, 'Open damage, loss, or security incidents.', 'incidents');
        $add($items, 'disposal', 'warning', 'archive', 'Disposal awaiting action', $ops['by_type']['disposal']['open'] ?? 0, 'Disposal cases still in progress.', 'disposal');
        $add($items, 'requests', 'info', 'file-input', 'Pending asset requests', $requests['pending'] ?? 0, 'Requests waiting for admin review.', 'asset-requests');
        $add($items, 'high_priority', 'critical', 'flame', 'High-priority tickets', $ops['high_priority'] ?? 0, 'Open tickets marked high or urgent.', 'dashboard');
        $add($items, 'audits', 'info', 'clipboard-check', 'Open verification audits', $audits['open_audits'] ?? 0, 'Asset verification audits still active.', 'audits');
        $add($items, 'returns', 'warning', 'package-minus', 'Open return / recovery', $ops['by_type']['return']['open'] ?? 0, 'Return and recovery tickets still open.', 'returns-recovery');
        $add($items, 'registry_maint', 'warning', 'settings-2', 'Assets flagged for maintenance', $portfolio['summary']['needs_maintenance'] ?? 0, 'Registered assets currently signalling maintenance need.', 'tracking');

        $count = 0;
        foreach ($items as $item) {
            $count += (int) $item['count'];
        }
        return $items;
    }

    protected function buildUpcoming(array $due)
    {
        $rows = is_array($due['rows'] ?? null) ? $due['rows'] : array();
        $overdue = array();
        $dueSoon = array();
        $upcoming = array();

        foreach ($rows as $row) {
            $days = $row['service_signal_days'];
            $item = array(
                'asset_id' => (string) ($row['asset_id'] ?? ''),
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_nature' => (string) ($row['asset_nature'] ?? ''),
                'signal' => (string) ($row['service_signal'] ?? ''),
                'date' => (string) ($row['service_signal_date'] ?? ''),
                'days' => is_numeric($days) ? (int) $days : null,
                'needs_maintenance' => !empty($row['needs_maintenance']),
                'needs_renewal' => !empty($row['needs_renewal']),
                'page' => !empty($row['needs_renewal']) && empty($row['needs_maintenance']) ? 'renewal-and-repairs' : 'maintenance',
            );
            if ($item['days'] === null) {
                $upcoming[] = $item;
            } elseif ($item['days'] < 0) {
                $overdue[] = $item;
            } elseif ($item['days'] <= 7) {
                $dueSoon[] = $item;
            } else {
                $upcoming[] = $item;
            }
        }

        return array(
            'overdue' => array_slice($overdue, 0, 8),
            'due_soon' => array_slice($dueSoon, 0, 8),
            'upcoming' => array_slice($upcoming, 0, 8),
            'counts' => array(
                'overdue' => count($overdue),
                'due_soon' => count($dueSoon),
                'upcoming' => count($upcoming),
            ),
        );
    }
}

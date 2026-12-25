<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Operational sales performance metrics grouped by owner (not HR appraisal).
 */
class SalesPerformanceService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function leaderboard(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'reports.view');
        $period = $this->resolvePeriod($filters);
        $owners = $this->distinctOwners($context);
        $rows = array();
        foreach ($owners as $ownerId) {
            if ($ownerId <= 0) {
                continue;
            }
            $rows[] = $this->metricsForOwner($context, $ownerId, $period['start'], $period['end']);
        }
        usort($rows, function ($a, $b) {
            return ($b['won_value'] ?? 0) <=> ($a['won_value'] ?? 0);
        });
        $names = $this->personNames(array_column($rows, 'owner_id'));
        $rank = 1;
        foreach ($rows as &$r) {
            $r['rank'] = $rank++;
            $named = $names[(int) ($r['owner_id'] ?? 0)] ?? '';
            if ($named !== '') {
                $r['name'] = $named;
            }
            $meta = $this->roleAndTeam((int) ($r['owner_id'] ?? 0));
            $r['role'] = $meta['role'];
            $r['team'] = $meta['team'];
            $target = $this->targetFor((int) ($r['owner_id'] ?? 0), $context);
            $r['target'] = $target;
            $r['achievement_pct'] = $target > 0 ? round(((float) $r['won_value']) / $target * 100, 1) : null;
        }
        unset($r);
        return array(
            'period' => $period,
            'items' => $rows,
            'summary' => array(
                'top_performer' => !empty($rows[0]['name']) ? $rows[0]['name'] : '—',
                'highest_revenue' => !empty($rows[0]['won_value']) ? $rows[0]['won_value'] : 0,
                'highest_win_rate' => $this->maxField($rows, 'win_rate'),
                'fastest_cycle' => $this->minField($rows, 'avg_cycle_days'),
            ),
        );
    }

    protected function metricsForOwner(array $context, int $ownerId, string $since, string $until): array
    {
        $name = 'Unmapped owner';
        $wonVal = 0.0;
        $wonCount = 0;
        $lostCount = 0;
        $openPipeline = 0.0;
        $openCount = 0;
        $quotesSent = 0;
        $quotesAccepted = 0;
        $orderValue = 0.0;
        $orderCount = 0;
        $collected = 0.0;
        $inquiries = 0;
        $converted = 0;
        $activitiesDone = 0;
        $overdueActs = 0;
        $cycleSum = 0.0;
        $cycleN = 0;

        if ($this->model->tableExists('sales_deals')) {
            $b = $this->model->db()->table('sales_deals')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            foreach ($b->get()->getResultArray() as $d) {
                $st = (string) ($d['status'] ?? '');
                $amt = (float) ($d['amount'] ?? 0);
                if ($st === 'Won') {
                    $wonAt = (string) ($d['won_at'] ?? $d['updated_at'] ?? '');
                    if ($wonAt === '' || ($wonAt >= $since && $wonAt <= $until)) {
                        $wonCount++;
                        $wonVal += (float) ($d['won_amount'] ?? $amt);
                        if (!empty($d['won_at']) && !empty($d['created_at'])) {
                            $c = strtotime((string) $d['created_at']);
                            $w = strtotime((string) $d['won_at']);
                            if ($c && $w && $w >= $c) {
                                $cycleSum += ($w - $c) / 86400;
                                $cycleN++;
                            }
                        }
                    }
                } elseif ($st === 'Lost') {
                    $lostCount++;
                } else {
                    $openCount++;
                    $openPipeline += $amt;
                }
            }
        }

        if ($this->model->tableExists('sales_quotes')) {
            $b = $this->model->db()->table('sales_quotes')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            foreach ($b->get()->getResultArray() as $q) {
                $st = (string) ($q['status'] ?? '');
                if (in_array($st, array('Sent', 'Viewed', 'Under Negotiation', 'Negotiation', 'Approved'), true)) {
                    $quotesSent++;
                }
                if (in_array($st, array('Accepted', 'Converted to Order'), true)) {
                    $quotesAccepted++;
                }
            }
        }

        if ($this->model->tableExists('sales_orders')) {
            $col = $this->model->db()->fieldExists('grand_total', 'sales_orders') ? 'grand_total' : 'total_amount';
            $b = $this->model->db()->table('sales_orders')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            $b->where('created_at >=', $since)->where('created_at <=', $until);
            foreach ($b->get()->getResultArray() as $o) {
                $orderCount++;
                $orderValue += (float) ($o[$col] ?? $o['amount'] ?? 0);
            }
        }

        if ($this->model->tableExists('sales_payments')) {
            $b = $this->model->db()->table('sales_payments')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            $dateCol = $this->model->db()->fieldExists('paid_at', 'sales_payments') ? 'paid_at' : 'created_at';
            $b->where($dateCol . ' >=', $since)->where($dateCol . ' <=', $until);
            $b->selectSum('amount', 'total');
            $collected = (float) ($b->get()->getRowArray()['total'] ?? 0);
        }

        if ($this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            $inquiries = (int) $b->countAllResults(false);
            $bConv = $this->model->db()->table('sales_leads')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($bConv, $context);
            $bConv->whereIn('status', array('Converted to Opportunity', 'Converted to Deal'));
            $converted = (int) $bConv->countAllResults(false);
        }

        if ($this->model->tableExists('sales_activities')) {
            $b = $this->model->db()->table('sales_activities')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b, $context);
            $b->whereIn('status', array('Completed', 'Done'));
            $activitiesDone = (int) $b->countAllResults(false);
            $b2 = $this->model->db()->table('sales_activities')->where('owner_user_id', $ownerId);
            $this->model->applyTenant($b2, $context);
            if ($this->model->db()->fieldExists('due_at', 'sales_activities')) {
                $b2->where('due_at <', date('Y-m-d H:i:s'));
            }
            $b2->whereNotIn('status', array('Completed', 'Cancelled', 'Done'));
            $overdueActs = (int) $b2->countAllResults(false);
        }

        $winRate = ($wonCount + $lostCount) > 0 ? round($wonCount / max(1, $wonCount + $lostCount) * 100, 1) : 0;
        return array(
            'owner_id' => $ownerId,
            'name' => $name,
            'target' => 0,
            'won_value' => round($wonVal, 2),
            'won_deals' => $wonCount,
            'lost_deals' => $lostCount,
            'open_pipeline' => round($openPipeline, 2),
            'open_deals' => $openCount,
            'win_rate' => $winRate,
            'avg_deal' => $wonCount > 0 ? round($wonVal / $wonCount, 2) : 0,
            'avg_cycle_days' => $cycleN > 0 ? round($cycleSum / $cycleN, 1) : 0,
            'quotes_sent' => $quotesSent,
            'quotes_accepted' => $quotesAccepted,
            'assigned_tasks' => $this->taskCount($ownerId, 'assigned'),
            'open_tasks' => $this->taskCount($ownerId, 'open'),
            'overdue_tasks' => $this->taskCount($ownerId, 'overdue'),
            'completed_tasks' => $this->taskCount($ownerId, 'completed'),
            'orders' => $orderCount,
            'order_value' => round($orderValue, 2),
            'collected' => round($collected, 2),
            'inquiries' => $inquiries,
            'converted_inquiries' => $converted,
            'activities_completed' => $activitiesDone,
            'overdue_activities' => $overdueActs,
            'customer_feedback' => $this->customerFeedback($ownerId),
            'relationship_score' => null,
        );
    }

    protected function customerFeedback(int $ownerId): ?float
    {
        try {
            return (new SalesPostSaleService())->feedbackAverage($ownerId, 'sales');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function roleAndTeam(int $userId): array
    {
        $role = '';
        $team = '';
        if ($userId > 0 && $this->model->tableExists('sales_user_roles')) {
            $row = $this->model->db()->table('sales_user_roles ur')->select('r.name')
                ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                ->where('ur.user_id', $userId)->where('ur.status', 'active')->get()->getRowArray();
            $role = (string) ($row['name'] ?? '');
        }
        if ($userId > 0 && $this->model->tableExists('sales_team_members')) {
            $row = $this->model->db()->table('sales_team_members m')->select('t.name')
                ->join('sales_teams t', 't.id = m.team_id', 'inner')
                ->where('m.user_id', $userId)->where('m.status', 'active')->get()->getRowArray();
            $team = (string) ($row['name'] ?? '');
        }
        return array('role' => $role, 'team' => $team);
    }

    protected function personNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return array();
        }
        try {
            $rows = \Config\ERP_Database::ci()->table('erp_users')->select('id, display_name')->whereIn('id', $ids)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['id']] = trim((string) ($row['display_name'] ?? ''));
        }
        return $out;
    }

    protected function targetFor(int $ownerId, array $context): float
    {
        if ($ownerId <= 0 || !$this->model->tableExists('sales_targets')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_targets')->where('owner_user_id', $ownerId);
        $this->model->applyTenant($b, $context);
        $b->where('period_start <=', date('Y-m-d'))->where('period_end >=', date('Y-m-d'));
        $b->where('metric', 'revenue');
        $row = $b->orderBy('id', 'DESC')->get()->getRowArray();
        return (float) ($row['target_value'] ?? 0);
    }

    protected function taskCount(int $ownerId, string $kind): int
    {
        if ($ownerId <= 0 || !$this->model->tableExists('sales_work_tasks')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_work_tasks')->where('assigned_to', $ownerId);
        if ($kind === 'open') {
            $builder->whereNotIn('status', array('Completed', 'Cancelled'));
        } elseif ($kind === 'completed') {
            $builder->where('status', 'Completed');
        } elseif ($kind === 'overdue') {
            $builder->where('due_at <', date('Y-m-d H:i:s'))->whereNotIn('status', array('Completed', 'Cancelled'));
        } else {
            $builder->where('assigned_by >', 0)->where('status !=', 'Cancelled');
        }
        return (int) $builder->countAllResults();
    }

    protected function distinctOwners(array $context): array
    {
        $ids = array();
        foreach (array('sales_deals', 'sales_leads', 'sales_quotes', 'sales_orders') as $table) {
            if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists('owner_user_id', $table)) {
                continue;
            }
            $b = $this->model->db()->table($table)->select('owner_user_id')->distinct();
            $this->model->applyTenant($b, $context);
            foreach ($b->get()->getResultArray() as $r) {
                $id = (int) ($r['owner_user_id'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }
        if (!$ids) {
            $ids[(int) ($context['user_id'] ?? 0)] = (int) ($context['user_id'] ?? 0);
        }
        return array_values($ids);
    }

    protected function resolvePeriod(array $filters): array
    {
        return (new SalesDashboardService())->resolvePeriod($filters);
    }

    protected function maxField(array $rows, string $field)
    {
        $max = null;
        foreach ($rows as $r) {
            $v = $r[$field] ?? null;
            if ($v === null) {
                continue;
            }
            if ($max === null || $v > $max) {
                $max = $v;
            }
        }
        return $max;
    }

    protected function minField(array $rows, string $field)
    {
        $min = null;
        foreach ($rows as $r) {
            $v = $r[$field] ?? null;
            if ($v === null || $v <= 0) {
                continue;
            }
            if ($min === null || $v < $min) {
                $min = $v;
            }
        }
        return $min;
    }
}

<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Live Sales dashboard KPIs + Attention Required (no hardcoded chart fiction).
 */
class SalesDashboardService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var int */
    protected $typeId = 0;
    /** @var string */
    protected $typeName = '';

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function overview(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'dashboard.view');
        $this->bindTypeFilter($context, $filters);
        $period = $this->resolvePeriod($filters);
        $since = $period['start'];
        $until = $period['end'];
        $target = $this->activeTarget($context, $since, $until);

        $achieved = $this->sumWonSince($context, $since, $until);
        $openVal = $this->sumOpenDeals($context, 'amount');
        $weighted = $this->weightedPipeline($context);
        $lostVal = $this->sumLostSince($context, $since, $until);
        $openCount = $this->countOpenDeals($context);
        $wonCount = $this->countWonSince($context, $since, $until);
        $lostCount = $this->countLostSince($context, $since, $until);
        $pendingQuotes = $this->countQuotesPending($context);
        $awaitingResponse = $this->countQuotesAwaitingResponse($context);
        $pendingOrders = $this->countOrdersPending($context);
        $ordersThisMonth = $this->countOrdersBetween($context, $since, $until);
        $orderValueMonth = $this->sumOrdersBetween($context, $since, $until);
        $pendingApprovals = $this->count('sales_approval_requests', $context, array('status' => 'Pending'));
        $outstanding = $this->sum('sales_invoices', 'outstanding_amount', $context, array());
        if ($outstanding == 0) {
            $outstanding = $this->sum('sales_invoices', 'balance_amount', $context, array());
        }
        $collected = $this->sumPaymentsBetween($context, $since, $until);
        $collectedAll = $this->sum('sales_payments', 'amount', $context, array());
        $overdueActivities = $this->countOverdueActivities($context);
        $openInquiries = $this->countOpenInquiries($context);
        $handoffsPending = $this->countPendingHandoffs($context);
        $avgCycle = $this->averageSalesCycleDays($context);
        $pipelineByStage = $this->pipelineByStage($context);
        $todaysWork = $this->todaysWork($context);

        $attention = $this->attentionRequired($context, array(
            'pending_handoffs' => $handoffsPending,
            'overdue_activities' => $overdueActivities,
            'pending_approvals' => $pendingApprovals,
        ));

        return array(
            'sales_target' => $target,
            'sales_achieved' => $achieved,
            'target_pct' => $target > 0 ? round($achieved / $target * 100, 1) : 0,
            'remaining_target' => max(0, $target - $achieved),
            'open_inquiries' => $openInquiries,
            'open_pipeline' => $openVal,
            'pipeline_value' => $openVal,
            'weighted_pipeline' => $weighted,
            'expected_value' => $weighted,
            'won_revenue' => $achieved,
            'won_sales_value' => $achieved,
            'lost_revenue' => $lostVal,
            'open_opportunities' => $openCount,
            'open_deals' => $openCount,
            'won_opportunities' => $wonCount,
            'won_deals' => $wonCount,
            'lost_deals' => $lostCount,
            'average_deal' => $wonCount > 0 ? round($achieved / max(1, $wonCount), 2) : ($openCount > 0 ? round($openVal / $openCount, 2) : 0),
            'win_rate' => ($wonCount + $lostCount) > 0
                ? round($wonCount / max(1, $wonCount + $lostCount) * 100, 1)
                : 0,
            'average_sales_cycle_days' => $avgCycle,
            'pending_quotations' => $pendingQuotes,
            'quotations_awaiting_response' => $awaitingResponse,
            'pending_orders' => $pendingOrders,
            'orders_this_month' => $ordersThisMonth,
            'order_value_this_month' => $orderValueMonth,
            'pending_approvals' => $pendingApprovals,
            'outstanding_invoices' => $outstanding,
            'payments_due' => $outstanding,
            'collected_payments' => $collectedAll,
            'collected_this_month' => $collected,
            'overdue_activities' => $overdueActivities,
            'crm_handoffs_pending' => $handoffsPending,
            'attention_required' => $attention,
            'pipeline_by_stage' => $pipelineByStage,
            'todays_work' => $todaysWork,
            'access_scope' => (string) ($context['access_scope'] ?? 'own'),
            'role_key' => (string) ($context['role_key'] ?? ''),
            'currency' => 'INR',
            'period' => $period,
            'role_workspace' => $this->roleWorkspace($context),
        );
    }

    protected function bindTypeFilter(array $context, array $filters): void
    {
        $name = trim((string) ($filters['sales_type'] ?? $filters['type'] ?? ''));
        if ($name === '' || strcasecmp($name, 'All Sales') === 0) {
            $this->typeId = 0;
            $this->typeName = '';
            return;
        }
        $this->typeName = $name;
        $this->typeId = 0;
        try {
            $profile = (new SalesSettingsService())->resolveProfile($context, $name);
            $this->typeId = (int) ($profile['sales_type_id'] ?? 0);
        } catch (\Throwable $e) {
            $this->typeId = 0;
        }
    }

    protected function dash($builder, array $context)
    {
        $this->model->applyTenant($builder, $context);
        $this->access->scopeOwnRecords($builder, $context);
        $this->applyType($builder);
        return $builder;
    }

    protected function applyType($builder): void
    {
        if ($this->typeId <= 0 && $this->typeName === '') {
            return;
        }
        try {
            $table = $builder->getTable();
            if ($this->typeId > 0 && $this->model->db()->fieldExists('sales_type_id', $table)) {
                $builder->where('sales_type_id', $this->typeId);
                return;
            }
            if ($this->typeName !== '' && $this->model->db()->fieldExists('sales_type', $table)) {
                $builder->where('sales_type', $this->typeName);
            }
        } catch (\Throwable $e) {
        }
    }

    public function resolvePeriod(array $filters): array
    {
        $preset = strtolower(trim((string) ($filters['period'] ?? $filters['preset'] ?? 'this_month')));
        $from = trim((string) ($filters['from'] ?? $filters['date_from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? $filters['date_to'] ?? ''));
        if ($preset === 'custom' && $from !== '' && $to !== '') {
            return array(
                'preset' => 'custom',
                'start' => $from . (strlen($from) <= 10 ? ' 00:00:00' : ''),
                'end' => $to . (strlen($to) <= 10 ? ' 23:59:59' : ''),
                'label' => $from . ' – ' . $to,
            );
        }
        $now = time();
        if ($preset === 'last_month') {
            $start = date('Y-m-01 00:00:00', strtotime('first day of last month', $now));
            $end = date('Y-m-t 23:59:59', strtotime('last day of last month', $now));
            return array('preset' => 'last_month', 'start' => $start, 'end' => $end, 'label' => date('F Y', strtotime($start)));
        }
        if ($preset === 'quarter') {
            $month = (int) date('n', $now);
            $qStart = (int) (floor(($month - 1) / 3) * 3 + 1);
            $start = date('Y-' . str_pad((string) $qStart, 2, '0', STR_PAD_LEFT) . '-01 00:00:00', $now);
            $end = date('Y-m-d 23:59:59', $now);
            return array('preset' => 'quarter', 'start' => $start, 'end' => $end, 'label' => 'Q' . (ceil($month / 3)) . ' ' . date('Y', $now));
        }
        if ($preset === 'year') {
            return array(
                'preset' => 'year',
                'start' => date('Y-01-01 00:00:00', $now),
                'end' => date('Y-m-d 23:59:59', $now),
                'label' => date('Y', $now),
            );
        }
        $start = date('Y-m-01 00:00:00', $now);
        return array('preset' => 'this_month', 'start' => $start, 'end' => date('Y-m-d 23:59:59', $now), 'label' => date('F Y', $now));
    }

    protected function attentionRequired(array $context, array $counts): array
    {
        $items = array();
        if (!empty($counts['pending_handoffs'])) {
            $crmOn = !empty($context['modules']['crm']) || !empty($context['integrations']['crm']);
            $items[] = array(
                'key' => 'crm_handoffs',
                'label' => 'CRM handoffs awaiting acceptance',
                'count' => (int) $counts['pending_handoffs'],
                'href' => $crmOn ? '#crm/opportunities' : '#sales/opportunities',
            );
        }
        // Expiring quotations (valid_until within 7 days, still Sent)
        if ($this->model->tableExists('sales_quotes') && $this->model->db()->fieldExists('valid_until', 'sales_quotes')) {
            $b = $this->model->db()->table('sales_quotes');
            $this->dash($b, $context);
            $b->whereIn('status', array('Sent', 'Approved', 'Under Negotiation'))
                ->where('valid_until >=', date('Y-m-d'))
                ->where('valid_until <=', date('Y-m-d', strtotime('+7 days')));
            $n = (int) $b->countAllResults();
            if ($n > 0) {
                $items[] = array('key' => 'quotes_expiring', 'label' => 'Quotations expiring soon', 'count' => $n, 'href' => '#sales/quotations');
            }
        }
        if (!empty($counts['overdue_activities'])) {
            $items[] = array(
                'key' => 'overdue_followups',
                'label' => 'Overdue follow-ups',
                'count' => (int) $counts['overdue_activities'],
                'href' => '#sales/activities?filter=overdue',
            );
        }
        if (!empty($counts['pending_approvals'])) {
            $items[] = array(
                'key' => 'pending_approvals',
                'label' => 'Approvals pending',
                'count' => (int) $counts['pending_approvals'],
                'href' => '#sales/approvals',
            );
        }
        // Overdue invoices
        if ($this->model->tableExists('sales_invoices') && $this->model->db()->fieldExists('due_date', 'sales_invoices')) {
            $b = $this->model->db()->table('sales_invoices');
            $this->dash($b, $context);
            $b->where('due_date <', date('Y-m-d'));
            if ($this->model->db()->fieldExists('outstanding_amount', 'sales_invoices')) {
                $b->where('outstanding_amount >', 0);
            } elseif ($this->model->db()->fieldExists('balance_amount', 'sales_invoices')) {
                $b->where('balance_amount >', 0);
            }
            $n = (int) $b->countAllResults();
            if ($n > 0) {
                $items[] = array('key' => 'overdue_invoices', 'label' => 'Overdue invoices', 'count' => $n, 'href' => '#sales/invoices');
            }
        }
        // Orders blocked / pending stock
        if ($this->model->tableExists('sales_orders') && $this->model->db()->fieldExists('fulfilment_status', 'sales_orders')) {
            $b = $this->model->db()->table('sales_orders');
            $this->dash($b, $context);
            $b->whereIn('fulfilment_status', array('Pending', 'Processing', 'Pending Stock', 'Blocked'));
            $b->whereNotIn('status', array('Cancelled', 'Closed', 'Delivered'));
            $n = (int) $b->countAllResults();
            if ($n > 0) {
                $items[] = array('key' => 'fulfillment_blocked', 'label' => 'Orders pending fulfilment / stock', 'count' => $n, 'href' => '#sales/deliveries');
            }
        }
        // Deals with no next activity
        if ($this->model->tableExists('sales_deals')) {
            $n = $this->countDealsNoNextActivity($context);
            if ($n > 0) {
                $items[] = array('key' => 'deals_no_activity', 'label' => 'Deals with no next activity', 'count' => $n, 'href' => '#sales/opportunities?filter=no-activity');
            }
        }
        // Deals past expected close
        if ($this->model->tableExists('sales_deals') && $this->model->db()->fieldExists('expected_close', 'sales_deals')) {
            $b = $this->model->db()->table('sales_deals');
            $this->dash($b, $context);
            $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'))
                ->where('expected_close <', date('Y-m-d'))
                ->where('expected_close IS NOT NULL', null, false);
            $n = (int) $b->countAllResults();
            if ($n > 0) {
                $items[] = array('key' => 'deals_past_close', 'label' => 'Deals past expected close', 'count' => $n, 'href' => '#sales/opportunities?filter=past-close');
            }
        }
        // Returns awaiting action
        if ($this->model->tableExists('sales_returns')) {
            $b = $this->model->db()->table('sales_returns');
            $this->dash($b, $context);
            $b->whereIn('status', array('Requested', 'Under Review', 'Awaiting Return', 'Replacement Pending'));
            $n = (int) $b->countAllResults();
            if ($n > 0) {
                $items[] = array('key' => 'returns_pending', 'label' => 'Returns awaiting action', 'count' => $n, 'href' => '#sales/returns');
            }
        }
        return $items;
    }

    protected function countDealsNoNextActivity(array $context): int
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'));
        if ($this->model->db()->fieldExists('next_activity_at', 'sales_deals')) {
            $b->groupStart()->where('next_activity_at IS NULL', null, false)->orWhere('next_activity_at', '')->groupEnd();
        } elseif ($this->model->db()->fieldExists('next_action', 'sales_deals')) {
            $b->groupStart()->where('next_action IS NULL', null, false)->orWhere('next_action', '')->groupEnd();
        }
        return (int) $b->countAllResults();
    }

    protected function pipelineByStage(array $context): array
    {
        if (!$this->model->tableExists('sales_deals')) {
            return array();
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'));
        $rows = $b->select('next_action, amount, probability')->get()->getResultArray();
        $stages = array();
        foreach ($rows as $r) {
            $stage = trim((string) ($r['next_action'] ?? 'New Opportunity'));
            if ($stage === '') {
                $stage = 'New Opportunity';
            }
            if (!isset($stages[$stage])) {
                $stages[$stage] = array('stage' => $stage, 'count' => 0, 'value' => 0.0, 'expected_value' => 0.0);
            }
            $amt = (float) ($r['amount'] ?? 0);
            $prob = (int) ($r['probability'] ?? 0);
            $stages[$stage]['count']++;
            $stages[$stage]['value'] += $amt;
            $stages[$stage]['expected_value'] += $amt * $prob / 100.0;
        }
        $out = array_values($stages);
        usort($out, function ($a, $b) {
            return $b['value'] <=> $a['value'];
        });
        return $out;
    }

    protected function todaysWork(array $context): array
    {
        if (!$this->model->tableExists('sales_activities')) {
            return array();
        }
        $start = date('Y-m-d 00:00:00');
        $end = date('Y-m-d 23:59:59');
        $b = $this->model->db()->table('sales_activities');
        $this->dash($b, $context);
        if ($this->model->db()->fieldExists('due_at', 'sales_activities')) {
            $b->where('due_at >=', $start)->where('due_at <=', $end);
        }
        $b->whereNotIn('status', array('Completed', 'Cancelled', 'Done'));
        $b->orderBy('due_at', 'ASC')->limit(30);
        $rows = $b->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $type = (string) ($r['type'] ?? 'task');
            $relType = (string) ($r['related_entity_type'] ?? '');
            $relId = (int) ($r['related_entity_id'] ?? 0);
            $href = '#sales/activities';
            if ($relType === 'deal' && $relId > 0) {
                $href = '#sales/opportunities/' . $relId;
            } elseif ($relType === 'quote' && $relId > 0) {
                $href = '#sales/quotations/' . $relId;
            } elseif ($relType === 'lead' && $relId > 0) {
                $href = '#sales/inquiries/' . $relId;
            }
            $out[] = array(
                'id' => (int) ($r['id'] ?? 0),
                'type' => $type,
                'subject' => (string) ($r['subject'] ?? 'Activity'),
                'due_at' => (string) ($r['due_at'] ?? ''),
                'priority' => (string) ($r['priority'] ?? 'Medium'),
                'href' => $href,
            );
        }
        return $out;
    }

    protected function sumWonSince(array $context, string $since, string $until): float
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0.0;
        }
        $col = $this->model->db()->fieldExists('won_amount', 'sales_deals') ? 'won_amount' : 'amount';
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->where('status', 'Won');
        if ($this->model->db()->fieldExists('won_at', 'sales_deals')) {
            $b->where('won_at >=', $since)->where('won_at <=', $until);
        } else {
            $b->where('updated_at >=', $since)->where('updated_at <=', $until);
        }
        $b->selectSum($col, 'total');
        return (float) ($b->get()->getRowArray()['total'] ?? 0);
    }

    protected function countWonSince(array $context, string $since, string $until): int
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->where('status', 'Won');
        if ($this->model->db()->fieldExists('won_at', 'sales_deals')) {
            $b->where('won_at >=', $since)->where('won_at <=', $until);
        }
        return (int) $b->countAllResults();
    }

    protected function sumLostSince(array $context, string $since, string $until): float
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->where('status', 'Lost');
        $dateCol = $this->model->db()->fieldExists('lost_at', 'sales_deals') ? 'lost_at' : 'updated_at';
        if ($this->model->db()->fieldExists($dateCol, 'sales_deals')) {
            $b->where($dateCol . ' >=', $since)->where($dateCol . ' <=', $until);
        }
        $b->selectSum('amount', 'total');
        return (float) ($b->get()->getRowArray()['total'] ?? 0);
    }

    protected function countLostSince(array $context, string $since, string $until): int
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->where('status', 'Lost');
        $dateCol = $this->model->db()->fieldExists('lost_at', 'sales_deals') ? 'lost_at' : 'updated_at';
        if ($this->model->db()->fieldExists($dateCol, 'sales_deals')) {
            $b->where($dateCol . ' >=', $since)->where($dateCol . ' <=', $until);
        }
        return (int) $b->countAllResults();
    }

    protected function countOrdersBetween(array $context, string $since, string $until): int
    {
        if (!$this->model->tableExists('sales_orders')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_orders');
        $this->dash($b, $context);
        $b->where('created_at >=', $since)->where('created_at <=', $until)->whereNotIn('status', array('Cancelled'));
        return (int) $b->countAllResults();
    }

    protected function sumOrdersBetween(array $context, string $since, string $until): float
    {
        if (!$this->model->tableExists('sales_orders')) {
            return 0.0;
        }
        $col = $this->model->db()->fieldExists('grand_total', 'sales_orders') ? 'grand_total'
            : ($this->model->db()->fieldExists('total_amount', 'sales_orders') ? 'total_amount' : 'amount');
        if (!$this->model->db()->fieldExists($col, 'sales_orders')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_orders');
        $this->dash($b, $context);
        $b->where('created_at >=', $since)->where('created_at <=', $until)->whereNotIn('status', array('Cancelled', 'Draft'));
        $b->selectSum($col, 'total');
        return (float) ($b->get()->getRowArray()['total'] ?? 0);
    }

    protected function sumPaymentsBetween(array $context, string $since, string $until): float
    {
        if (!$this->model->tableExists('sales_payments') || !$this->model->db()->fieldExists('amount', 'sales_payments')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_payments');
        $this->dash($b, $context);
        $dateCol = $this->model->db()->fieldExists('paid_at', 'sales_payments') ? 'paid_at' : 'created_at';
        $b->where($dateCol . ' >=', $since)->where($dateCol . ' <=', $until);
        $b->selectSum('amount', 'total');
        return (float) ($b->get()->getRowArray()['total'] ?? 0);
    }

    protected function activeTarget(array $context, string $since = '', string $until = ''): float
    {
        if ($this->model->tableExists('sales_targets')) {
            $b = $this->model->db()->table('sales_targets');
            $this->dash($b, $context);
            if ($this->model->db()->fieldExists('period_start', 'sales_targets')) {
                $ref = $since !== '' ? substr($since, 0, 10) : date('Y-m-d');
                $b->where('period_start <=', $ref);
                if ($until !== '') {
                    $b->where('period_end >=', substr($until, 0, 10));
                } else {
                    $b->where('period_end >=', $ref);
                }
            }
            $b->orderBy('id', 'DESC')->limit(1);
            $row = $b->get()->getRowArray();
            if ($row) {
                $val = (float) ($row['target_amount'] ?? $row['amount'] ?? $row['target'] ?? 0);
                if ($val > 0) {
                    return $val;
                }
            }
        }
        return 0.0;
    }

    protected function countOpenInquiries(array $context): int
    {
        if (!$this->model->tableExists('sales_leads')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_leads');
        $this->dash($b, $context);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->groupStart()->where('origin_module', 'sales')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
        }
        $b->whereNotIn('status', array('Converted to Opportunity', 'Converted to Deal', 'Closed', 'Not Proceeding', 'Lost', 'Won'));
        return (int) $b->countAllResults();
    }

    protected function countPendingHandoffs(array $context): int
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return 0;
        }
        $b = $this->model->db()->table('crm_sales_handoffs');
        $this->dash($b, $context);
        $b->where('status', 'Pending');
        return (int) $b->countAllResults();
    }

    protected function countOpenDeals(array $context): int
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'));
        return (int) $b->countAllResults();
    }

    protected function sumOpenDeals(array $context, string $column): float
    {
        if (!$this->model->tableExists('sales_deals') || !$this->model->db()->fieldExists($column, 'sales_deals')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'));
        $b->selectSum($column, 'total');
        $row = $b->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    protected function countQuotesPending(array $context): int
    {
        if (!$this->model->tableExists('sales_quotes')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->dash($builder, $context);
        $builder->whereIn('status', array(
            'Draft', 'Internal Approval', 'Pending Approval', 'Sent', 'Viewed', 'Under Negotiation', 'Approved', 'Negotiation',
        ));
        return (int) $builder->countAllResults();
    }

    protected function countQuotesAwaitingResponse(array $context): int
    {
        if (!$this->model->tableExists('sales_quotes')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->dash($builder, $context);
        $builder->whereIn('status', array('Sent', 'Approved', 'Under Negotiation', 'Negotiation'));
        return (int) $builder->countAllResults();
    }

    protected function countOrdersPending(array $context): int
    {
        if (!$this->model->tableExists('sales_orders')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->dash($builder, $context);
        $builder->whereIn('status', array('Draft', 'Confirmed', 'Ready to Pack', 'Packed', 'Dispatched', 'In Transit', 'In Production', 'On Hold'));
        return (int) $builder->countAllResults();
    }

    protected function countOrdersSince(array $context, string $since): int
    {
        if (!$this->model->tableExists('sales_orders')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_orders');
        $this->dash($b, $context);
        $b->where('created_at >=', $since)->whereNotIn('status', array('Cancelled'));
        return (int) $b->countAllResults();
    }

    protected function sumOrdersSince(array $context, string $since): float
    {
        if (!$this->model->tableExists('sales_orders')) {
            return 0.0;
        }
        $col = $this->model->db()->fieldExists('grand_total', 'sales_orders') ? 'grand_total'
            : ($this->model->db()->fieldExists('total_amount', 'sales_orders') ? 'total_amount' : 'amount');
        if (!$this->model->db()->fieldExists($col, 'sales_orders')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_orders');
        $this->dash($b, $context);
        $b->where('created_at >=', $since)->whereNotIn('status', array('Cancelled', 'Draft'));
        $b->selectSum($col, 'total');
        $row = $b->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    protected function sumPaymentsSince(array $context, string $since): float
    {
        if (!$this->model->tableExists('sales_payments') || !$this->model->db()->fieldExists('amount', 'sales_payments')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_payments');
        $this->dash($b, $context);
        $dateCol = $this->model->db()->fieldExists('paid_at', 'sales_payments') ? 'paid_at' : 'created_at';
        $b->where($dateCol . ' >=', $since);
        $b->selectSum('amount', 'total');
        $row = $b->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    protected function averageSalesCycleDays(array $context): float
    {
        if (!$this->model->tableExists('sales_deals') || !$this->model->db()->fieldExists('won_at', 'sales_deals')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->where('status', 'Won')->where('won_at IS NOT NULL', null, false)
            ->where('created_at IS NOT NULL', null, false)->orderBy('id', 'DESC')->limit(50);
        $rows = $b->get()->getResultArray();
        if (!$rows) {
            return 0.0;
        }
        $sum = 0;
        $n = 0;
        foreach ($rows as $r) {
            $c = strtotime((string) $r['created_at']);
            $w = strtotime((string) $r['won_at']);
            if ($c && $w && $w >= $c) {
                $sum += ($w - $c) / 86400;
                $n++;
            }
        }
        return $n > 0 ? round($sum / $n, 1) : 0.0;
    }

    protected function countOverdueActivities(array $context): int
    {
        if (!$this->model->tableExists('sales_activities')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($builder, $context);
        if ($this->model->db()->fieldExists('due_at', 'sales_activities')) {
            $builder->where('due_at <', date('Y-m-d H:i:s'));
        }
        $builder->whereNotIn('status', array('Completed', 'Cancelled', 'Done'));
        return (int) $builder->countAllResults();
    }

    protected function sum(string $table, string $column, array $context, array $where): float
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists($column, $table)) {
            return 0.0;
        }
        $builder = $this->model->db()->table($table);
        $this->dash($builder, $context);
        foreach ($where as $k => $v) {
            $builder->where($k, $v);
        }
        $builder->selectSum($column, 'total');
        $row = $builder->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    protected function count(string $table, array $context, array $where): int
    {
        if (!$this->model->tableExists($table)) {
            return 0;
        }
        $builder = $this->model->db()->table($table);
        $this->dash($builder, $context);
        foreach ($where as $k => $v) {
            $builder->where($k, $v);
        }
        return (int) $builder->countAllResults();
    }

    protected function weightedPipeline(array $context): float
    {
        if (!$this->model->tableExists('sales_deals')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_deals');
        $this->dash($b, $context);
        $b->whereNotIn('status', array('Won', 'Lost', 'Abandoned'));
        $rows = $b->select('amount, probability')->get()->getResultArray();
        $sum = 0.0;
        foreach ($rows as $r) {
            $sum += ((float) ($r['amount'] ?? 0)) * ((int) ($r['probability'] ?? 0)) / 100.0;
        }
        return round($sum, 2);
    }

    protected function roleWorkspace(array $context): array
    {
        try {
            return (new SalesOperationsService())->dashboard($context);
        } catch (\Throwable $e) {
            return array();
        }
    }
}

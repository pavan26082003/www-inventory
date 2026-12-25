<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesContextService;

/**
 * Daily targets vs actual CRM work. Actuals are calculated, never typed in.
 */
class CrmSalesPerformanceService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmRelationshipWorkflowSchema();
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function dashboard(array $context): array
    {
        $manager = $this->access->isCrmManager($context);
        $follow = new CrmFollowUpWorkflowService();
        $buckets = $follow->buckets($context, $manager ? array() : array('user_id' => (int) ($context['user_id'] ?? 0)));
        $userId = (int) ($context['user_id'] ?? 0);
        $mine = $this->forUser($context, $userId);
        $assigned = (new CrmCustomerAssignmentService())->listForUser($context, $userId);
        $out = array(
            'is_manager' => $manager,
            'followups' => array(
                'today' => count($buckets['today']),
                'overdue' => count($buckets['overdue']),
                'upcoming' => count($buckets['upcoming']),
                'completed_today' => count($buckets['completed_today']),
                'items' => $buckets,
            ),
            'my_performance' => $mine,
            'assigned_customers' => $assigned,
            'available_leads' => $this->countAvailableLeads($context),
            'my_leads' => $this->countMyLeads($context, $userId),
        );
        if ($manager) {
            $out['team'] = $this->teamBoard($context);
            $out['lead_stage'] = $this->leadStageCounts($context);
        }
        return $out;
    }

    public function users(array $context): array
    {
        $this->assertManager($context);
        $ids = $this->salespersonIds($context);
        $items = array();
        foreach ($ids as $id) {
            $items[] = $this->forUser($context, $id);
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function forUser(array $context, int $userId): array
    {
        if ($userId <= 0) {
            $userId = (int) ($context['user_id'] ?? 0);
        }
        $todayStart = date('Y-m-d 00:00:00');
        $todayEnd = date('Y-m-d 23:59:59');
        $targets = $this->targetsFor($context, $userId);
        $contacts = $this->countToday($context, 'sales_leads', 'contacted_at', $userId, $todayStart, $todayEnd, 'contacted_by');
        $followups = $this->countCompletedFollowups($context, $userId, $todayStart, $todayEnd);
        $revenue = $this->revenueToday($context, $userId, $todayStart, $todayEnd);
        $metrics = array(
            'lead_contacts' => $this->metric($targets['lead_contact_target'], $contacts),
            'followups' => $this->metric($targets['followup_completion_target'], $followups),
            'revenue' => $this->metric($targets['revenue_target'], $revenue, true),
        );
        $reached = 0;
        $tracked = 0;
        foreach ($metrics as $m) {
            if ((float) $m['target'] <= 0) {
                continue;
            }
            $tracked++;
            if (!empty($m['reached'])) {
                $reached++;
            }
        }
        return array(
            'user_id' => $userId,
            'name' => $this->userName($context, $userId),
            'role' => $userId === (int) ($context['user_id'] ?? 0) ? (string) ($context['role_key'] ?? '') : 'salesperson',
            'targets' => $targets,
            'metrics' => $metrics,
            'assigned_customers' => $this->countAssigned($context, $userId),
            'active_leads' => $this->countMyLeads($context, $userId),
            'overdue_followups' => $this->countOverdue($context, $userId),
            'open_opportunities' => $this->countOpenOpps($context, $userId),
            'pipeline_value' => $this->pipelineValue($context, $userId),
            'targets_reached' => $reached,
            'targets_tracked' => $tracked,
            'status' => $tracked === 0 ? 'No targets' : ($reached === $tracked ? 'Targets reached' : ($reached > 0 ? $reached . ' of ' . $tracked . ' targets reached' : 'In progress')),
        );
    }

    public function saveTargets(array $context, int $userId, array $payload): array
    {
        $this->assertManager($context);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Salesperson is required.');
        }
        if (!$this->model->tableExists('crm_user_daily_targets')) {
            throw new \RuntimeException('Daily targets table is not installed.');
        }
        $from = date('Y-m-d');
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $userId,
            'lead_contact_target' => (int) ($payload['lead_contact_target'] ?? ($payload['lead_contacts'] ?? 0)),
            'followup_completion_target' => (int) ($payload['followup_completion_target'] ?? ($payload['followups'] ?? 0)),
            'revenue_target' => (float) ($payload['revenue_target'] ?? ($payload['revenue'] ?? 0)),
            'meeting_target' => (int) ($payload['meeting_target'] ?? 0),
            'opportunity_target' => (int) ($payload['opportunity_target'] ?? 0),
            'quotation_target' => (int) ($payload['quotation_target'] ?? 0),
            'effective_from' => $from,
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $existing = $this->model->db()->table('crm_user_daily_targets')
            ->where('company_id', $row['company_id'])
            ->where('brand_id', $row['brand_id'])
            ->where('user_id', $userId)
            ->where('effective_from', $from)
            ->get()->getRowArray();
        if ($existing) {
            $this->model->db()->table('crm_user_daily_targets')->where('id', (int) $existing['id'])->update($row);
        } else {
            $this->model->db()->table('crm_user_daily_targets')->insert($row);
        }
        return $this->forUser($context, $userId);
    }

    public function teamBoard(array $context): array
    {
        $items = array();
        foreach ($this->salespersonIds($context) as $id) {
            $items[] = $this->forUser($context, $id);
        }
        return $items;
    }

    protected function assertManager(array $context): void
    {
        if (!$this->access->isCrmManager($context) && !$this->access->can($context, 'crm.users')) {
            throw new \RuntimeException('Not allowed: users', 403);
        }
    }

    protected function targetsFor(array $context, int $userId): array
    {
        $empty = array(
            'lead_contact_target' => 0,
            'followup_completion_target' => 0,
            'revenue_target' => 0,
            'meeting_target' => 0,
            'opportunity_target' => 0,
            'quotation_target' => 0,
            'effective_from' => '',
        );
        if (!$this->model->tableExists('crm_user_daily_targets')) {
            return $empty;
        }
        $row = $this->model->db()->table('crm_user_daily_targets')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('user_id', $userId)
            ->where('effective_from <=', date('Y-m-d'))
            ->orderBy('effective_from', 'DESC')
            ->limit(1)
            ->get()->getRowArray();
        if (!$row) {
            return $empty;
        }
        foreach ($empty as $k => $v) {
            if (isset($row[$k])) {
                $empty[$k] = $row[$k];
            }
        }
        return $empty;
    }

    protected function metric($target, $actual, bool $money = false): array
    {
        $target = (float) $target;
        $actual = (float) $actual;
        $pct = $target > 0 ? round(($actual / $target) * 100, 1) : ($actual > 0 ? 100 : 0);
        return array(
            'target' => $money ? $target : (int) $target,
            'actual' => $money ? $actual : (int) $actual,
            'progress_pct' => $pct,
            'reached' => $target > 0 && $actual >= $target,
            'status' => $target <= 0 ? 'No target' : ($actual >= $target ? 'Reached' : 'In Progress'),
        );
    }

    protected function countToday(array $context, string $table, string $dateCol, int $userId, string $from, string $to, string $userCol): int
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists($dateCol, $table)) {
            return 0;
        }
        $b = $this->model->db()->table($table);
        $this->model->applyTenant($b, $context);
        $b->where($userCol, $userId)->where($dateCol . ' >=', $from)->where($dateCol . ' <=', $to);
        return (int) $b->countAllResults();
    }

    protected function countCompletedFollowups(array $context, int $userId, string $from, string $to): int
    {
        if (!$this->model->tableExists('sales_activities')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($b, $context);
        $b->where('status', 'Completed')
            ->groupStart()->where('completed_by', $userId)->orWhere('owner_user_id', $userId)->groupEnd()
            ->where('completed_at >=', $from)->where('completed_at <=', $to);
        return (int) $b->countAllResults();
    }

    protected function revenueToday(array $context, int $userId, string $from, string $to): float
    {
        $total = 0.0;
        if ($this->model->tableExists('crm_opportunities')) {
            $b = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($b, $context);
            $b->groupStart()->like('status', 'Won')->orLike('stage', 'Won')->groupEnd();
            $b->groupStart()->where('owner_user_id', $userId)->orWhere('created_by', $userId)->groupEnd();
            $dateCol = $this->model->db()->fieldExists('won_at', 'crm_opportunities') ? 'won_at' : 'updated_at';
            $b->where($dateCol . ' >=', $from)->where($dateCol . ' <=', $to);
            foreach ($b->get()->getResultArray() as $row) {
                $total += (float) ($row['won_value'] ?? ($row['expected_value'] ?? 0));
            }
        }
        return $total;
    }

    protected function countAssigned(array $context, int $userId): int
    {
        if (!$this->model->tableExists('crm_customer_assignments')) {
            return 0;
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $b->where('salesperson_user_id', $userId)->where('status', 'active');
        return (int) $b->countAllResults();
    }

    protected function countMyLeads(array $context, int $userId): int
    {
        if (!$this->model->tableExists('sales_leads')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->where('origin_module', 'crm');
        }
        if ($this->model->db()->fieldExists('contacted_by', 'sales_leads')) {
            $b->where('contacted_by', $userId);
        } else {
            $b->where('owner_user_id', $userId);
        }
        return (int) $b->countAllResults();
    }

    protected function countAvailableLeads(array $context): int
    {
        if (!$this->model->tableExists('sales_leads')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->where('origin_module', 'crm');
        }
        if ($this->model->db()->fieldExists('contacted_by', 'sales_leads')) {
            $b->where('(contacted_by IS NULL OR contacted_by = 0)', null, false);
        }
        return (int) $b->countAllResults();
    }

    protected function countOverdue(array $context, int $userId): int
    {
        if (!$this->model->tableExists('sales_activities')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($b, $context);
        $b->where('owner_user_id', $userId)
            ->whereNotIn('status', array('Completed', 'Cancelled'))
            ->where('due_at <', date('Y-m-d H:i:s'))
            ->where('due_at !=', null);
        return (int) $b->countAllResults();
    }

    protected function countOpenOpps(array $context, int $userId): int
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return 0;
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $b->where('owner_user_id', $userId)
            ->whereNotIn('status', array('Won', 'Lost'));
        return (int) $b->countAllResults();
    }

    protected function pipelineValue(array $context, int $userId): float
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return 0;
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $b->where('owner_user_id', $userId)->whereNotIn('status', array('Won', 'Lost'));
        $sum = 0.0;
        foreach ($b->get()->getResultArray() as $row) {
            $sum += (float) ($row['expected_value'] ?? ($row['amount'] ?? 0));
        }
        return $sum;
    }

    protected function leadStageCounts(array $context): array
    {
        $leads = new \App\Models\Crm\CrmLeadModel();
        return $leads->countsByStatus($context);
    }

    protected function salespersonIds(array $context): array
    {
        $ids = array();
        $companyId = max(1, $this->model->companyId($context));
        $tables = array(
            array('sales_leads', array('owner_user_id', 'contacted_by', 'created_by')),
            array('sales_accounts', array('owner_user_id')),
            array('crm_customer_assignments', array('salesperson_user_id')),
            array('crm_user_daily_targets', array('user_id')),
            array('sales_activities', array('owner_user_id')),
        );
        foreach ($tables as $spec) {
            if (!$this->model->tableExists($spec[0])) {
                continue;
            }
            foreach ($spec[1] as $col) {
                if (!$this->model->db()->fieldExists($col, $spec[0])) {
                    continue;
                }
                try {
                    $rows = $this->model->db()->table($spec[0])->select($col)->where('company_id', $companyId)->groupBy($col)->get()->getResultArray();
                    foreach ($rows as $row) {
                        $id = (int) ($row[$col] ?? 0);
                        if ($id > 0) {
                            $ids[$id] = $id;
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        $self = (int) ($context['user_id'] ?? 0);
        if ($self > 0) {
            $ids[$self] = $self;
        }
        if ($this->model->tableExists('sales_user_roles') && $this->model->tableExists('sales_roles')) {
            try {
                $rows = $this->model->db()->table('sales_user_roles ur')
                    ->select('ur.user_id')
                    ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                    ->where('ur.status', 'active')
                    ->whereIn('r.code', array('sales_executive', 'field_sales_executive', 'bde_bdr', 'crm_executive'))
                    ->get()->getResultArray();
                foreach ($rows as $row) {
                    $id = (int) ($row['user_id'] ?? 0);
                    if ($id > 0) {
                        $ids[$id] = $id;
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        return array_values($ids);
    }

    public function relatedWork(array $context, int $userId): array
    {
        $leads = array();
        $opportunities = array();
        if ($userId > 0 && $this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($b, $context);
            $b->where('owner_user_id', $userId);
            if ($this->model->db()->fieldExists('deleted_at', 'sales_leads')) {
                $b->where('deleted_at', null);
            }
            $b->orderBy('id', 'DESC')->limit(50);
            foreach ($b->get()->getResultArray() as $row) {
                $leads[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'lead_no' => (string) ($row['lead_no'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                    'company' => (string) ($row['company_name'] ?? ''),
                    'status' => (string) ($row['status'] ?? ''),
                    'origin' => (string) ($row['origin_module'] ?? ''),
                    'next_follow_up_at' => (string) ($row['next_follow_up_at'] ?? ''),
                    'last_activity_at' => (string) ($row['last_activity_at'] ?? ''),
                );
            }
        }
        if ($userId > 0 && $this->model->tableExists('crm_opportunities')) {
            $b = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($b, $context);
            $b->where('owner_user_id', $userId);
            $b->orderBy('id', 'DESC')->limit(50);
            foreach ($b->get()->getResultArray() as $row) {
                $opportunities[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'name' => (string) ($row['name'] ?? $row['title'] ?? ''),
                    'status' => (string) ($row['status'] ?? $row['stage'] ?? ''),
                    'value' => (float) ($row['expected_value'] ?? $row['amount'] ?? 0),
                );
            }
        }
        return array('leads' => $leads, 'opportunities' => $opportunities);
    }

    protected function safeDeskKpis(array $context, int $userId): array
    {
        try {
            return $this->deskKpis($context, $userId);
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * Book-of-business figures for one salesperson. Every count is limited to that person.
     */
    public function deskKpis(array $context, int $userId): array
    {
        $empty = array(
            'leads' => 0,
            'open_leads' => 0,
            'new_leads' => 0,
            'qualified_leads' => 0,
            'converted_leads' => 0,
            'conversion_pct' => 0,
            'opportunities' => 0,
            'open_opportunities' => 0,
            'pipeline_value' => 0,
            'weighted_pipeline' => 0,
            'won_revenue' => 0,
            'lost_revenue' => 0,
            'closing_this_month' => 0,
            'inquiries' => 0,
            'open_quotations' => 0,
            'orders' => 0,
            'outstanding' => 0,
            'packages' => 0,
            'tasks' => 0,
            'followups_due' => 0,
            'followups_overdue' => 0,
        );
        if ($userId <= 0) {
            return $empty;
        }
        $leadRows = array();
        if ($this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($b, $context);
            $this->scopePerson($b, $userId, 'sales_leads');
            if ($this->model->db()->fieldExists('deleted_at', 'sales_leads')) {
                $b->where('deleted_at', null);
            }
            $leadRows = $b->select('status, origin_module')->get()->getResultArray();
        }
        foreach ($leadRows as $row) {
            $origin = strtolower((string) ($row['origin_module'] ?? 'crm'));
            $status = (string) ($row['status'] ?? '');
            $closed = (bool) preg_match('/converted|unqualified|lost|won|closed|not proceeding/i', $status);
            if ($origin === 'sales' || $origin === '') {
                if (!$closed) {
                    $empty['inquiries']++;
                }
                continue;
            }
            $empty['leads']++;
            if (!$closed) {
                $empty['open_leads']++;
            }
            if (preg_match('/^new(\s*lead)?$/i', $status)) {
                $empty['new_leads']++;
            }
            if (preg_match('/qualified/i', $status) && !preg_match('/unqualified/i', $status)) {
                $empty['qualified_leads']++;
            }
            if (preg_match('/converted/i', $status)) {
                $empty['converted_leads']++;
            }
        }
        if ($empty['leads'] > 0) {
            $empty['conversion_pct'] = round($empty['converted_leads'] / $empty['leads'] * 100, 1);
        }
        if ($this->model->tableExists('crm_opportunities')) {
            $b = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($b, $context);
            $b->where('owner_user_id', $userId);
            $monthStart = date('Y-m-01');
            $monthEnd = date('Y-m-t');
            foreach ($b->get()->getResultArray() as $row) {
                $state = strtolower((string) ($row['status'] ?? '') . ' ' . (string) ($row['stage'] ?? ''));
                $value = (float) ($row['expected_value'] ?? ($row['amount'] ?? 0));
                $wonValue = (float) ($row['won_value'] ?? $value);
                $prob = (float) ($row['probability'] ?? 0);
                $empty['opportunities']++;
                if (strpos($state, 'won') !== false) {
                    $empty['won_revenue'] += $wonValue > 0 ? $wonValue : $value;
                } elseif (strpos($state, 'lost') !== false) {
                    $empty['lost_revenue'] += $value;
                } else {
                    $empty['open_opportunities']++;
                    $empty['pipeline_value'] += $value;
                    $empty['weighted_pipeline'] += $value * $prob / 100;
                    $close = substr((string) ($row['expected_close'] ?? ''), 0, 10);
                    if ($close !== '' && $close >= $monthStart && $close <= $monthEnd) {
                        $empty['closing_this_month']++;
                    }
                }
            }
        }
        $empty['open_quotations'] = $this->countOwned($context, $userId, 'sales_quotes', array(
            'Draft', 'Internal Approval', 'Pending Approval', 'Sent', 'Viewed', 'Under Negotiation', 'Approved', 'Negotiation',
        ));
        $empty['orders'] = $this->countOwned($context, $userId, 'sales_orders', array(), array('Cancelled'));
        $empty['packages'] = $this->countOwned($context, $userId, 'sales_orders', array(
            'Confirmed', 'Ready to Pack', 'Packed', 'Dispatched', 'In Transit', 'In Production', 'On Hold',
        ));
        $empty['outstanding'] = $this->outstandingFor($context, $userId);
        $empty['tasks'] = $this->countOpenTasks($context, $userId);
        try {
            $follow = (new CrmFollowUpWorkflowService())->buckets($context, array('user_id' => $userId));
            $empty['followups_due'] = count((array) ($follow['today'] ?? array()));
            $empty['followups_overdue'] = count((array) ($follow['overdue'] ?? array()));
        } catch (\Throwable $e) {
        }
        $empty['pipeline_value'] = round($empty['pipeline_value'], 2);
        $empty['weighted_pipeline'] = round($empty['weighted_pipeline'], 2);
        $empty['won_revenue'] = round($empty['won_revenue'], 2);
        $empty['lost_revenue'] = round($empty['lost_revenue'], 2);
        $empty['outstanding'] = round($empty['outstanding'], 2);
        return $empty;
    }

    protected function scopePerson($builder, int $userId, string $table): void
    {
        if ($table === 'sales_leads' && $this->model->db()->fieldExists('contacted_by', 'sales_leads')) {
            $builder->groupStart()
                ->where('owner_user_id', $userId)
                ->orWhere('contacted_by', $userId)
                ->groupEnd();
            return;
        }
        if ($this->model->db()->fieldExists('owner_user_id', $table)) {
            $builder->where('owner_user_id', $userId);
            return;
        }
        $builder->where('id', 0);
    }

    protected function countOwned(array $context, int $userId, string $table, array $include, array $exclude = array()): int
    {
        if ($userId <= 0 || !$this->model->tableExists($table) || !$this->model->db()->fieldExists('owner_user_id', $table)) {
            return 0;
        }
        $b = $this->model->db()->table($table);
        $this->model->applyTenant($b, $context);
        $b->where('owner_user_id', $userId);
        if ($include && $this->model->db()->fieldExists('status', $table)) {
            $b->whereIn('status', $include);
        }
        if ($exclude && $this->model->db()->fieldExists('status', $table)) {
            $b->whereNotIn('status', $exclude);
        }
        return (int) $b->countAllResults();
    }

    protected function outstandingFor(array $context, int $userId): float
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_invoices') || !$this->model->db()->fieldExists('owner_user_id', 'sales_invoices')) {
            return 0.0;
        }
        $b = $this->model->db()->table('sales_invoices');
        $this->model->applyTenant($b, $context);
        $b->where('owner_user_id', $userId);
        $sum = 0.0;
        foreach ($b->get()->getResultArray() as $row) {
            $due = (float) ($row['outstanding_amount'] ?? ($row['balance_amount'] ?? 0));
            if ($due > 0) {
                $sum += $due;
            }
        }
        return $sum;
    }

    protected function countOpenTasks(array $context, int $userId): int
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_work_tasks') || !$this->model->db()->fieldExists('assigned_to', 'sales_work_tasks')) {
            return 0;
        }
        $b = $this->model->db()->table('sales_work_tasks');
        $this->model->applyTenant($b, $context);
        $b->where('assigned_to', $userId);
        if ($this->model->db()->fieldExists('status', 'sales_work_tasks')) {
            $b->whereNotIn('status', array('Completed', 'Cancelled', 'Done', 'Closed'));
        }
        return (int) $b->countAllResults();
    }

    public function salespersonDesk(array $context): array
    {
        $userId = (int) ($context['user_id'] ?? 0);
        $mine = $this->forUser($context, $userId);
        $related = $this->relatedWork($context, $userId);
        $tasks = array();
        try {
            $listed = (new \App\Services\Sales\SalesOperationsService())->listTasks($context, array('view' => 'mine'));
            $tasks = isset($listed['items']) && is_array($listed['items']) ? $listed['items'] : array();
        } catch (\Throwable $e) {
            $tasks = array();
        }
        $follow = array('today' => array(), 'overdue' => array(), 'upcoming' => array());
        try {
            $follow = (new CrmFollowUpWorkflowService())->buckets($context, array('user_id' => $userId));
        } catch (\Throwable $e) {
        }
        $openLeads = array();
        foreach ($related['leads'] as $lead) {
            $status = (string) ($lead['status'] ?? '');
            if (preg_match('/converted|unqualified|lost|won/i', $status)) {
                continue;
            }
            $openLeads[] = $lead;
        }
        return array(
            'user_id' => $userId,
            'name' => (string) ($mine['name'] ?? ''),
            'email' => (string) ($mine['email'] ?? ''),
            'role' => (string) ($mine['role'] ?? 'Sales Executive'),
            'targets' => $mine['targets'] ?? array(),
            'metrics' => $mine['metrics'] ?? array(),
            'kpis' => $this->safeDeskKpis($context, $userId),
            'leads' => $related['leads'],
            'open_leads' => $openLeads,
            'opportunities' => $related['opportunities'],
            'tasks' => $tasks,
            'followups' => array(
                'today' => array_slice((array) ($follow['today'] ?? array()), 0, 20),
                'overdue' => array_slice((array) ($follow['overdue'] ?? array()), 0, 20),
                'upcoming' => array_slice((array) ($follow['upcoming'] ?? array()), 0, 20),
            ),
        );
    }

    protected function userEmail(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('users')) {
                $row = $db->table('users')->select('email')->where('id', $userId)->get()->getRowArray();
                return trim((string) ($row['email'] ?? ''));
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    protected function roleLabel(array $context, int $userId): string
    {
        if ($userId > 0 && $userId === (int) ($context['user_id'] ?? 0)) {
            $own = trim((string) ($context['role_name'] ?? ''));
            if ($own !== '') {
                return $own;
            }
        }
        try {
            if ($this->model->tableExists('sales_user_roles') && $this->model->tableExists('sales_roles')) {
                $row = $this->model->db()->table('sales_user_roles ur')
                    ->select('r.name')
                    ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                    ->where('ur.user_id', $userId)
                    ->where('ur.status', 'active')
                    ->orderBy('ur.id', 'DESC')
                    ->get()->getRowArray();
                if (!empty($row['name'])) {
                    return (string) $row['name'];
                }
            }
        } catch (\Throwable $e) {
        }
        return 'Salesperson';
    }

    public function userName(array $context, int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        if ((int) ($context['user_id'] ?? 0) === $userId) {
            $name = trim((string) ($context['display_name'] ?? ($context['name'] ?? '')));
            if ($name !== '') {
                return $name;
            }
        }
        try {
            $svc = new SalesContextService();
            if (method_exists($svc, 'factorDb') || true) {
                $ref = new \ReflectionClass($svc);
                if ($ref->hasMethod('factorDb')) {
                    $m = $ref->getMethod('factorDb');
                    $m->setAccessible(true);
                    $db = $m->invoke($svc);
                    if ($db && $db->tableExists('users')) {
                        $row = $db->table('users')->where('id', $userId)->get()->getRowArray();
                        if ($row) {
                            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
                            if ($name === '') {
                                $name = (string) ($row['email'] ?? '');
                            }
                            if ($name !== '') {
                                return $name;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
        }
        return 'User #' . $userId;
    }
}

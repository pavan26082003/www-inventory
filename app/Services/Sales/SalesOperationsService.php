<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Role dashboards, assigned work, and commercial objects that extend Sales/CRM.
 * PHP 7.4 compatible. Does not replace existing deal, quote, or lead services.
 */
class SalesOperationsService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var bool */
    protected static $ready = false;

    public function __construct()
    {
        $this->ensureReady();
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function ensureReady(): void
    {
        if (self::$ready) {
            return;
        }
        try {
            (new SalesCrmSchemaInstaller())->ensureEnterpriseOperationsSchema();
            (new SalesOperationsBootstrap())->ensure();
        } catch (\Throwable $e) {
            log_message('error', 'Sales operations bootstrap: ' . $e->getMessage());
        }
        self::$ready = true;
    }

    public function dashboard(array $context): array
    {
        $this->access->assertCan($context, 'dashboard.view');
        $kind = $this->dashboardKind($context);
        $payload = array(
            'kind' => $kind,
            'title' => $this->dashboardTitle($kind),
            'additive' => $kind === 'owner',
            'preview_active' => !empty($context['preview_active']),
            'preview_role_key' => (string) ($context['preview_role_key'] ?? ''),
            'role_key' => (string) ($context['role_key'] ?? ''),
            'access_scope' => (string) ($context['access_scope'] ?? 'own'),
            'can_preview' => false,
            'preview_options' => array(),
        );
        if ($kind === 'owner') {
            $payload['sections'] = $this->ownerSections($context);
        } elseif ($kind === 'sales_manager' || $kind === 'regional_manager' || $kind === 'crm_manager' || $kind === 'crm_head' || $kind === 'sales_head') {
            $payload['sections'] = $this->managerSections($context, $kind);
        } elseif ($kind === 'crm_executive') {
            $payload['sections'] = $this->crmExecutiveSections($context);
        } elseif ($kind === 'finance') {
            $payload['sections'] = $this->financeSections($context);
        } elseif ($kind === 'operations') {
            $payload['sections'] = $this->operationsSections($context);
        } else {
            $payload['sections'] = $this->salespersonSections($context);
        }
        return $payload;
    }

    public function listTasks(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'activities.view');
        $builder = $this->model->db()->table('sales_work_tasks');
        $this->scopeTasks($builder, $context);
        $view = (string) ($filters['view'] ?? '');
        $uid = $this->scopeUserId($context);
        if ($view === 'mine') {
            $builder->where('assigned_to', $uid);
        } elseif ($view === 'assigned') {
            $builder->where('assigned_by', $this->actorId($context));
        } elseif ($view === 'team') {
            if (!$this->canManageTasks($context)) {
                throw new \RuntimeException('Team tasks are visible to managers.', 403);
            }
        } elseif ($view === 'overdue') {
            $builder->where('due_at <', date('Y-m-d H:i:s'))->whereNotIn('status', array('Completed', 'Cancelled'));
        } elseif ($view === 'today') {
            $builder->where('due_at >=', date('Y-m-d 00:00:00'))->where('due_at <=', date('Y-m-d 23:59:59'))->whereNotIn('status', array('Completed', 'Cancelled'));
        } elseif ($view === 'completed') {
            $builder->where('status', 'Completed');
        }
        if (!empty($filters['employee'])) {
            $builder->where('assigned_to', (int) $filters['employee']);
        }
        if (!empty($filters['priority'])) {
            $builder->where('priority', $filters['priority']);
        }
        if (!empty($filters['entity']) || !empty($filters['related_type'])) {
            $builder->where('related_entity_type', (string) ($filters['entity'] ?: $filters['related_type']));
        }
        if (!empty($filters['overdue'])) {
            $builder->where('due_at <', date('Y-m-d H:i:s'))->whereNotIn('status', array('Completed', 'Cancelled'));
        }
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['q'])) {
            $builder->like('title', $filters['q']);
        }
        $rows = $builder->orderBy('due_at', 'ASC')->limit(100)->get()->getResultArray();
        return array('items' => $this->decorateTasks($rows), 'total' => count($rows));
    }

    public function createTask(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'activities.create') && !$this->access->can($context, 'leads.assign') && !$this->access->can($context, 'sales.*')) {
            $this->access->assertCan($context, 'activities.create');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        $assignee = (int) ($payload['assigned_to'] ?? 0);
        if ($title === '' || $assignee <= 0) {
            throw new \InvalidArgumentException('Title and assignee are required.');
        }
        $now = date('Y-m-d H:i:s');
        $due = trim((string) ($payload['due_at'] ?? ''));
        if ($due === '' && !empty($payload['due_date'])) {
            $due = trim($payload['due_date'] . ' ' . ($payload['due_time'] ?? '17:00'));
        }
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'task_no' => $this->model->nextNumber($context, 'work_task', 'TSK'),
            'title' => $title,
            'description' => (string) ($payload['description'] ?? ''),
            'instructions' => (string) ($payload['instructions'] ?? ''),
            'assigned_by' => $this->actorId($context),
            'assigned_to' => $assignee,
            'team_id' => (int) ($payload['team_id'] ?? 0) ?: null,
            'related_entity_type' => (string) ($payload['related_entity_type'] ?? 'general'),
            'related_entity_id' => (int) ($payload['related_entity_id'] ?? 0) ?: null,
            'related_label' => (string) ($payload['related_label'] ?? ''),
            'priority' => $this->priority($payload['priority'] ?? 'Medium'),
            'due_at' => $due !== '' ? $due : null,
            'status' => 'Assigned',
            'created_by' => $this->actorId($context),
            'created_at' => $now,
        );
        $this->model->db()->table('sales_work_tasks')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->event($context, $id, 'assigned', 'Assigned the task', null, 'Assigned');
        $this->notify($context, $assignee, 'task_assigned', 'Task assigned', $title, 'task', $id);
        return $this->getTask($context, $id);
    }

    public function actOnTask(array $context, int $id, string $action, array $payload = array()): array
    {
        $task = $this->requireTask($context, $id);
        $actor = $this->actorId($context);
        $assignee = (int) ($task['assigned_to'] ?? 0);
        $isAssignee = $actor === $assignee;
        $isManager = $this->canManageTasks($context);
        $now = date('Y-m-d H:i:s');
        $update = array('updated_at' => $now);
        $note = trim((string) ($payload['note'] ?? $payload['comment'] ?? ''));
        $old = (string) $task['status'];
        if ($action === 'acknowledge' && $isAssignee) {
            $update['status'] = 'Acknowledged';
            $update['acknowledged_at'] = $now;
        } elseif ($action === 'start' && $isAssignee) {
            $update['status'] = 'In Progress';
            $update['started_at'] = $task['started_at'] ?: $now;
        } elseif ($action === 'block' && $isAssignee) {
            $update['status'] = 'Blocked';
            $update['outcome'] = $note;
        } elseif ($action === 'reschedule' && $isAssignee) {
            $update['status'] = 'Rescheduled';
            $update['next_follow_up_at'] = $payload['due_at'] ?? null;
        } elseif ($action === 'complete' && $isAssignee) {
            $update['status'] = 'Completed';
            $update['completed_at'] = $now;
            $update['outcome'] = (string) ($payload['outcome'] ?? $note);
            $update['next_action'] = (string) ($payload['next_action'] ?? '');
        } elseif ($action === 'comment' && ($isAssignee || $isManager)) {
            $this->event($context, $id, 'comment', $note !== '' ? $note : 'Comment added', null, null);
            return $this->getTask($context, $id);
        } elseif ($isManager && $action === 'reassign') {
            $update['assigned_to'] = (int) ($payload['assigned_to'] ?? 0);
            $update['status'] = 'Assigned';
            $this->event($context, $id, 'reassigned', 'Reassigned the task', (string) $assignee, (string) $update['assigned_to']);
        } elseif ($isManager && $action === 'cancel') {
            $update['status'] = 'Cancelled';
        } elseif ($isManager && $action === 'extend') {
            $update['due_at'] = $payload['due_at'] ?? $task['due_at'];
            $update['status'] = 'Assigned';
            $this->event($context, $id, 'due_extended', 'Approved a new due date', (string) $task['due_at'], (string) $update['due_at']);
        } elseif ($isManager && $action === 'priority') {
            $update['priority'] = $this->priority($payload['priority'] ?? 'High');
        } elseif ($isManager && $action === 'escalate') {
            $update['priority'] = 'Urgent';
            $this->event($context, $id, 'escalated', $note !== '' ? $note : 'Escalated', $old, 'Urgent');
        } else {
            throw new \InvalidArgumentException('This task action is not allowed.');
        }
        if (isset($update['status']) && $update['status'] !== $old && $action !== 'reassign' && $action !== 'extend' && $action !== 'escalate') {
            $this->event($context, $id, $action, $note !== '' ? $note : ucfirst($action), $old, (string) $update['status']);
        }
        $this->model->db()->table('sales_work_tasks')->where('id', $id)->update($update);
        return $this->getTask($context, $id);
    }

    public function getTask(array $context, int $id): array
    {
        $task = $this->requireTask($context, $id);
        $events = $this->model->db()->table('sales_work_task_events')->where('task_id', $id)->orderBy('id', 'ASC')->get()->getResultArray();
        $decorated = $this->decorateTasks(array($task));
        $task = $decorated[0];
        $task['history'] = $events;
        return $task;
    }

    public function workbench(array $context, array $filters = array()): array
    {
        if (!$this->canManageTasks($context) && !$this->access->can($context, 'leads.assign')) {
            $this->access->assertCan($context, 'reports.view');
        }
        $company = max(1, $this->model->companyId($context));
        return array(
            'unassigned_leads' => $this->countWhere('sales_leads', $company, 'owner_user_id', 0),
            'unassigned_deals' => $this->countWhere('sales_deals', $company, 'owner_user_id', 0),
            'pending_handoffs' => $this->countHandoffs($company, 'Pending'),
            'unassigned_tasks' => $this->countWhere('sales_work_tasks', $company, 'assigned_to', 0),
            'tasks_due_today' => $this->tasksDue($company, true),
            'overdue_tasks' => $this->tasksDue($company, false),
            'employees' => $this->filterWorkload($this->workload($context), $filters),
            'employee_href' => '#sales/workbench/',
            'thresholds' => array(
                'low' => (int) $this->setting($company, 'workload.low_max', '8'),
                'normal' => (int) $this->setting($company, 'workload.normal_max', '15'),
                'high' => (int) $this->setting($company, 'workload.high_max', '25'),
            ),
        );
    }

    public function employeeDetail(array $context, int $userId): array
    {
        if (!$this->canManageTasks($context) && (int) ($context['user_id'] ?? 0) !== $userId) {
            $this->access->assertCan($context, 'reports.view');
        }
        $people = $this->workload($context);
        $person = null;
        foreach ($people as $row) {
            if ((int) $row['user_id'] === $userId) {
                $person = $row;
                break;
            }
        }
        if (!$person) {
            $names = $this->personNames(array($userId));
            $person = array('user_id' => $userId, 'name' => $names[$userId] ?? ('User ' . $userId));
        }
        $company = max(1, $this->model->companyId($context));
        return array(
            'employee' => $person,
            'leads' => $this->ownedRows('sales_leads', $userId, $company, 'lead_no', 'name', 'status'),
            'opportunities' => $this->ownedRows('crm_opportunities', $userId, $company, 'opp_no', 'name', 'stage'),
            'deals' => $this->ownedRows('sales_deals', $userId, $company, 'deal_no', 'name', 'status'),
            'customers' => $this->ownedRows('sales_accounts', $userId, $company, 'account_no', 'name', 'status'),
            'tasks' => $this->model->tableExists('sales_work_tasks')
                ? $this->model->db()->table('sales_work_tasks')->where('assigned_to', $userId)->orderBy('id', 'DESC')->limit(30)->get()->getResultArray()
                : array(),
        );
    }

    public function settings(array $context): array
    {
        $this->access->assertCan($context, 'settings.manage');
        $rows = $this->model->db()->table('sales_module_settings')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->orderBy('setting_key', 'ASC')->get()->getResultArray();
        $rules = $this->model->tableExists('sales_approval_rules')
            ? $this->model->db()->table('sales_approval_rules')->where('company_id', max(1, $this->model->companyId($context)))->orderBy('sort_order', 'ASC')->get()->getResultArray()
            : array();
        return array('settings' => $rows, 'approval_rules' => $rules);
    }

    public function saveSetting(array $context, string $key, string $value): array
    {
        $this->access->assertCan($context, 'settings.manage');
        $key = trim($key);
        if ($key === '' || !preg_match('/^[a-z0-9._-]+$/i', $key)) {
            throw new \InvalidArgumentException('Setting key is invalid.');
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        $row = $this->model->db()->table('sales_module_settings')
            ->where('company_id', $company)->where('brand_id', $brand)->where('setting_key', $key)->get()->getRowArray();
        if ($row) {
            $this->model->db()->table('sales_module_settings')->where('id', $row['id'])->update(array(
                'setting_value' => $value,
                'updated_by' => $this->actorId($context),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } else {
            $this->model->db()->table('sales_module_settings')->insert(array(
                'company_id' => $company,
                'brand_id' => $brand,
                'setting_key' => $key,
                'setting_value' => $value,
                'updated_by' => $this->actorId($context),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return array('setting_key' => $key, 'setting_value' => $value);
    }

    public function saveApprovalRule(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'settings.manage');
        if (!$this->model->tableExists('sales_approval_rules')) {
            throw new \RuntimeException('Approval rules table is not installed.');
        }
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Rule name is required.');
        }
        $metric = strtolower(trim((string) ($payload['metric'] ?? 'discount_pct')));
        if (!in_array($metric, array('discount_pct', 'margin_pct', 'amount'), true)) {
            $metric = 'discount_pct';
        }
        $code = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name));
        $code = trim((string) $code, '_');
        if ($code === '') {
            $code = 'rule_' . time();
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        $exists = $this->model->db()->table('sales_approval_rules')
            ->where('company_id', $company)->where('rule_code', $code)->get()->getRowArray();
        if ($exists) {
            $code = $code . '_' . substr((string) time(), -4);
        }
        $this->model->db()->table('sales_approval_rules')->insert(array(
            'company_id' => $company,
            'brand_id' => $brand,
            'rule_code' => $code,
            'name' => $name,
            'metric' => $metric,
            'min_value' => (float) ($payload['min_value'] ?? 0),
            'max_value' => (float) ($payload['max_value'] ?? 0),
            'approver_role' => trim((string) ($payload['approver_role'] ?? 'sales_manager')),
            'requires_approval' => !empty($payload['requires_approval']) ? 1 : 0,
            'is_active' => 1,
            'sort_order' => (int) ($payload['sort_order'] ?? 60),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $id = (int) $this->model->db()->insertID();
        $saved = $this->model->db()->table('sales_approval_rules')->where('id', $id)->get()->getRowArray();
        return $saved ?: array('id' => $id, 'name' => $name);
    }

    public function approvalDecision(array $context, array $quote): array
    {
        $pct = (float) ($quote['discount_pct'] ?? 0);
        $margin = (float) ($quote['margin_pct'] ?? 0);
        $rules = array();
        if ($this->model->tableExists('sales_approval_rules')) {
            $rules = $this->model->db()->table('sales_approval_rules')
                ->where('company_id', max(1, $this->model->companyId($context)))
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        }
        if (!$rules) {
            return array(
                'required' => $pct > 10,
                'approver_role' => $pct > 10 ? 'sales_manager' : '',
                'rule' => $pct > 10 ? 'Legacy discount above 10%' : '',
            );
        }
        $match = null;
        foreach ($rules as $rule) {
            $metric = (string) $rule['metric'];
            $value = $metric === 'margin_pct' ? $margin : $pct;
            $min = $rule['min_value'] === null ? null : (float) $rule['min_value'];
            $max = $rule['max_value'] === null ? null : (float) $rule['max_value'];
            if ($min !== null && $value < $min) {
                continue;
            }
            if ($max !== null && $value > $max) {
                continue;
            }
            if (!empty($rule['requires_approval'])) {
                $match = $rule;
            }
        }
        if (!$match) {
            return array('required' => false, 'approver_role' => '', 'rule' => '');
        }
        return array(
            'required' => true,
            'approver_role' => (string) $match['approver_role'],
            'rule' => (string) $match['name'],
        );
    }

    public function creditCheck(array $context, int $accountId, float $newOrder): array
    {
        $this->access->assertCan($context, 'customers.view');
        $account = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
        if (!$account) {
            throw new \InvalidArgumentException('Customer was not found.');
        }
        $limit = (float) ($account['credit_limit'] ?? 0);
        $outstanding = (float) ($account['outstanding_amount'] ?? 0);
        $pending = 0.0;
        if ($this->model->tableExists('sales_orders')) {
            $row = $this->model->db()->table('sales_orders')
                ->selectSum('total_amount', 'v')
                ->where('account_id', $accountId)
                ->whereNotIn('status', array('Cancelled', 'Closed', 'Invoiced'))
                ->get()->getRowArray();
            $pending = (float) ($row['v'] ?? 0);
        }
        $available = $limit - $outstanding - $pending;
        $decision = ($outstanding + $pending + $newOrder) > $limit && $limit > 0
            ? 'Credit Approval Required'
            : 'Within limit';
        $finance = !empty($context['integrations']['finance']) ? 'Synced' : 'Sync Pending';
        if ($this->model->tableExists('sales_credit_reviews')) {
            $this->model->db()->table('sales_credit_reviews')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'account_id' => $accountId,
                'credit_limit' => $limit,
                'outstanding' => $outstanding,
                'pending_orders' => $pending,
                'new_order_value' => $newOrder,
                'available_credit' => $available,
                'decision' => $decision,
                'finance_sync' => $finance,
                'created_by' => $this->actorId($context),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        return array(
            'account' => (string) ($account['name'] ?? ''),
            'credit_limit' => $limit,
            'outstanding' => $outstanding,
            'pending_orders' => $pending,
            'new_order_value' => $newOrder,
            'available_credit' => $available,
            'decision' => $decision,
            'finance_sync' => $finance,
        );
    }

    public function listPurchaseOrders(array $context): array
    {
        $this->access->assertCan($context, 'orders.view');
        if (!$this->model->tableExists('sales_customer_pos')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_customer_pos');
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $account = !empty($row['account_id']) ? $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $row['account_id'])->get()->getRowArray() : null;
            $quote = !empty($row['quote_id']) && $this->model->tableExists('sales_quotes')
                ? $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $row['quote_id'])->get()->getRowArray() : null;
            $deal = !empty($row['deal_id']) && $this->model->tableExists('sales_deals')
                ? $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $row['deal_id'])->get()->getRowArray() : null;
            $order = !empty($row['order_id']) && $this->model->tableExists('sales_orders')
                ? $this->model->db()->table('sales_orders')->select('order_no')->where('id', (int) $row['order_id'])->get()->getRowArray() : null;
            $items[] = array(
                'id' => (int) $row['id'],
                'po_number' => (string) $row['po_number'],
                'customer' => (string) ($account['name'] ?? ''),
                'quote' => (string) ($quote['quote_no'] ?? ''),
                'deal' => (string) ($deal['deal_no'] ?? ''),
                'amount' => (float) ($row['amount'] ?? 0),
                'po_date' => (string) ($row['po_date'] ?? ''),
                'received_via' => (string) ($row['received_via'] ?? 'Manual'),
                'integration_status' => (string) ($row['integration_status'] ?? ''),
                'owner' => $this->model->personLabel($row['owner_user_id'] ?? 0),
                'verification_status' => (string) ($row['verification_status'] ?? 'Received'),
                'order' => (string) ($order['order_no'] ?? ''),
                'order_id' => (int) ($row['order_id'] ?? 0),
            );
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function createPurchaseOrder(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'orders.edit') && !$this->access->can($context, 'sales.*')) {
            $this->access->assertCan($context, 'orders.edit');
        }
        $number = trim((string) ($payload['po_number'] ?? ''));
        $accountRef = trim((string) ($payload['account'] ?? $payload['customer'] ?? ''));
        $amount = (float) ($payload['amount'] ?? 0);
        if ($number === '' || $accountRef === '') {
            throw new \InvalidArgumentException('PO number and customer are required.');
        }
        $account = null;
        if ($this->model->tableExists('sales_accounts')) {
            $builder = $this->model->db()->table('sales_accounts');
            if (ctype_digit($accountRef)) {
                $builder->where('id', (int) $accountRef);
            } else {
                $builder->where('account_no', $accountRef);
            }
            $account = $builder->get()->getRowArray();
        }
        if (!$account) {
            throw new \InvalidArgumentException('Choose a customer that already exists.');
        }
        $via = trim((string) ($payload['received_via'] ?? 'Manual'));
        if (!in_array($via, array('Manual', 'Upload', 'Email', 'Import', 'Integration'), true)) {
            $via = 'Manual';
        }
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'po_number' => $number,
            'po_date' => (string) ($payload['po_date'] ?? date('Y-m-d')),
            'account_id' => (int) $account['id'],
            'amount' => $amount,
            'verification_status' => 'Received',
            'notes' => (string) ($payload['notes'] ?? ''),
            'attachment_note' => (string) ($payload['attachment_note'] ?? ''),
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? 0) ?: null,
            'created_by' => $this->actorId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('received_via', 'sales_customer_pos')) {
            $row['received_via'] = $via;
        }
        if ($this->model->db()->fieldExists('integration_status', 'sales_customer_pos')) {
            $row['integration_status'] = $via === 'Email' || $via === 'Integration' ? 'Pending' : 'Not required';
        }
        $this->model->db()->table('sales_customer_pos')->insert($row);
        return array('id' => (int) $this->model->db()->insertID(), 'po_number' => $number);
    }

    public function listContracts(array $context): array
    {
        $this->access->assertCan($context, 'customers.view');
        if (!$this->model->tableExists('sales_contracts')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_contracts');
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $account = !empty($row['account_id']) ? $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $row['account_id'])->get()->getRowArray() : null;
            $deal = !empty($row['deal_id']) && $this->model->tableExists('sales_deals')
                ? $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $row['deal_id'])->get()->getRowArray() : null;
            $po = !empty($row['po_id']) && $this->model->tableExists('sales_customer_pos')
                ? $this->model->db()->table('sales_customer_pos')->select('po_number')->where('id', (int) $row['po_id'])->get()->getRowArray() : null;
            $tasks = 0;
            if ($this->model->tableExists('sales_work_tasks')) {
                $tasks = (int) $this->model->db()->table('sales_work_tasks')->where('related_entity_type', 'contract')->where('related_entity_id', (int) $row['id'])->whereNotIn('status', array('Cancelled'))->countAllResults();
            }
            $items[] = array(
                'id' => (int) $row['id'],
                'contract_no' => (string) $row['contract_no'],
                'title' => (string) $row['title'],
                'customer' => (string) ($account['name'] ?? ''),
                'deal' => (string) ($deal['deal_no'] ?? ''),
                'po' => (string) ($po['po_number'] ?? ''),
                'contract_type' => (string) ($row['contract_type'] ?? ''),
                'contract_value' => (float) ($row['contract_value'] ?? 0),
                'owner' => $this->model->personLabel($row['owner_user_id'] ?? 0),
                'start_date' => (string) ($row['start_date'] ?? ''),
                'end_date' => (string) ($row['end_date'] ?? ''),
                'renewal_date' => (string) ($row['renewal_date'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'assigned_tasks' => $tasks,
            );
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function createContract(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'customers.edit') && !$this->access->can($context, 'sales.*')) {
            $this->access->assertCan($context, 'customers.edit');
        }
        $title = trim((string) ($payload['title'] ?? ''));
        $accountRef = trim((string) ($payload['account'] ?? ''));
        if ($title === '' || $accountRef === '') {
            throw new \InvalidArgumentException('Contract title and customer are required.');
        }
        $account = $this->model->db()->table('sales_accounts');
        if (ctype_digit($accountRef)) {
            $account->where('id', (int) $accountRef);
        } else {
            $account->where('account_no', $accountRef);
        }
        $account = $account->get()->getRowArray();
        if (!$account) {
            throw new \InvalidArgumentException('Choose a customer that already exists.');
        }
        $no = trim((string) ($payload['contract_no'] ?? ''));
        if ($no === '') {
            $no = 'CT-' . date('Ymd-His');
        }
        $this->model->db()->table('sales_contracts')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'contract_no' => $no,
            'title' => $title,
            'account_id' => (int) $account['id'],
            'contract_type' => (string) ($payload['contract_type'] ?? 'AMC'),
            'start_date' => (string) ($payload['start_date'] ?? date('Y-m-d')),
            'end_date' => (string) ($payload['end_date'] ?? date('Y-m-d', strtotime('+1 year'))),
            'renewal_date' => (string) ($payload['renewal_date'] ?? date('Y-m-d', strtotime('+11 months'))),
            'contract_value' => (float) ($payload['contract_value'] ?? 0),
            'status' => 'Draft',
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? 0) ?: null,
            'created_by' => $this->actorId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array('id' => (int) $this->model->db()->insertID(), 'contract_no' => $no);
    }

    public function listSimple(array $context, string $table, string $permission): array
    {
        $this->access->assertCan($context, $permission);
        if (!$this->model->tableExists($table)) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        return array('items' => $rows, 'total' => count($rows));
    }

    public function search(array $context, string $q): array
    {
        $q = trim($q);
        if (strlen($q) < 2) {
            return array('items' => array());
        }
        $items = array();
        $company = max(1, $this->model->companyId($context));
        $maps = array(
            array('sales_leads', 'lead_no', 'name', 'Lead', '#crm/leads/'),
            array('sales_accounts', 'account_no', 'name', 'Account', '#sales/customers/'),
            array('sales_deals', 'deal_no', 'name', 'Deal', '#sales/opportunities/'),
            array('sales_quotes', 'quote_no', 'title', 'Quote', '#sales/quotations/'),
        );
        foreach ($maps as $map) {
            if (!$this->model->tableExists($map[0])) {
                continue;
            }
            $rows = $this->model->db()->table($map[0])
                ->where('company_id', $company)
                ->groupStart()
                ->like($map[1], $q)
                ->orLike($map[2], $q)
                ->groupEnd()
                ->limit(5)->get()->getResultArray();
            foreach ($rows as $row) {
                $items[] = array(
                    'type' => $map[3],
                    'title' => (string) ($row[$map[2]] ?? $row[$map[1]] ?? ''),
                    'ref' => (string) ($row[$map[1]] ?? ''),
                    'href' => $map[4] . (int) $row['id'],
                );
            }
        }
        return array('items' => $items);
    }

    public function subjectForRole(string $code, int $companyId): int
    {
        if (!$this->model->tableExists('sales_user_roles')) {
            return 0;
        }
        $row = $this->model->db()->table('sales_user_roles ur')
            ->select('ur.user_id')
            ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
            ->where('ur.status', 'active')
            ->where('r.code', $code)
            ->where('r.code !=', 'sales_administrator')
            ->orderBy('ur.id', 'ASC')
            ->get()->getRowArray();
        return (int) ($row['user_id'] ?? 0);
    }

    protected function salespersonSections(array $context): array
    {
        $tasks = $this->myTasks($context);
        return array(
            array('key' => 'today', 'title' => "Today's work", 'items' => $tasks),
            array('key' => 'pipeline', 'title' => 'My pipeline', 'items' => $this->pipelineCounts($context)),
            array('key' => 'performance', 'title' => 'Performance', 'metrics' => $this->myPerformance($context)),
        );
    }

    protected function managerSections(array $context, string $kind): array
    {
        return array(
            array('key' => 'team', 'title' => 'Team snapshot', 'metrics' => $this->teamMetrics($context)),
            array('key' => 'attention', 'title' => 'Needs attention', 'items' => $this->attention($context)),
            array('key' => 'people', 'title' => 'Employee performance', 'rows' => $this->workload($context)),
            array('key' => 'kind', 'title' => $kind, 'items' => array()),
        );
    }

    protected function crmExecutiveSections(array $context): array
    {
        $uid = $this->scopeUserId($context);
        $company = max(1, $this->model->companyId($context));
        $counts = array();
        if ($this->model->tableExists('sales_leads')) {
            $rows = $this->model->db()->table('sales_leads')
                ->select('status, COUNT(*) c')
                ->where('company_id', $company)
                ->where('owner_user_id', $uid)
                ->groupBy('status')->get()->getResultArray();
            foreach ($rows as $row) {
                $counts[] = array('label' => (string) $row['status'], 'value' => (int) $row['c']);
            }
        }
        return array(
            array('key' => 'leads', 'title' => 'My leads', 'items' => $counts),
            array('key' => 'today', 'title' => "Today's work", 'items' => $this->myTasks($context)),
        );
    }

    protected function financeSections(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        $outstanding = 0;
        if ($this->model->tableExists('sales_invoices') && $this->model->db()->fieldExists('outstanding_amount', 'sales_invoices')) {
            $row = $this->model->db()->table('sales_invoices')->selectSum('outstanding_amount', 'v')->where('company_id', $company)->get()->getRowArray();
            $outstanding = (float) ($row['v'] ?? 0);
        }
        return array(array('key' => 'collections', 'title' => 'Collections', 'metrics' => array(
            array('label' => 'Outstanding', 'value' => $outstanding),
            array('label' => 'Finance sync', 'value' => !empty($context['integrations']['finance']) ? 'Synced' : 'Awaiting Finance'),
        )));
    }

    protected function operationsSections(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        $open = 0;
        if ($this->model->tableExists('sales_orders')) {
            $open = (int) $this->model->db()->table('sales_orders')->where('company_id', $company)
                ->whereNotIn('status', array('Delivered', 'Cancelled', 'Closed'))->countAllResults();
        }
        return array(array('key' => 'fulfilment', 'title' => 'Fulfilment', 'metrics' => array(
            array('label' => 'Open orders', 'value' => $open),
            array('label' => 'Inventory', 'value' => !empty($context['integrations']['inventory']) ? 'Synced' : 'Awaiting Inventory'),
        )));
    }

    protected function ownerSections(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        return array(
            array('key' => 'governance', 'title' => 'Sales and CRM operations', 'metrics' => array(
                array('label' => 'Open tasks', 'value' => $this->countOpenTasks($company)),
                array('label' => 'Pending handoffs', 'value' => $this->countHandoffs($company, 'Pending')),
                array('label' => 'Active teams', 'value' => $this->model->tableExists('sales_teams') ? (int) $this->model->db()->table('sales_teams')->where('company_id', $company)->where('status', 'active')->countAllResults() : 0),
                array('label' => 'Approval rules', 'value' => $this->model->tableExists('sales_approval_rules') ? (int) $this->model->db()->table('sales_approval_rules')->where('company_id', $company)->where('is_active', 1)->countAllResults() : 0),
            )),
        );
    }

    protected function myTasks(array $context): array
    {
        if (!$this->model->tableExists('sales_work_tasks')) {
            return array();
        }
        $uid = $this->scopeUserId($context);
        $rows = $this->model->db()->table('sales_work_tasks')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('assigned_to', $uid)
            ->whereNotIn('status', array('Completed', 'Cancelled'))
            ->orderBy('due_at', 'ASC')->limit(8)->get()->getResultArray();
        return $this->decorateTasks($rows);
    }

    protected function pipelineCounts(array $context): array
    {
        if (!$this->model->tableExists('sales_deals')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_deals')->select('status, COUNT(*) c, SUM(amount) v');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $this->readContext($context));
        $rows = $builder->groupBy('status')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('label' => (string) $row['status'], 'value' => (int) $row['c'], 'amount' => (float) $row['v']);
        }
        return $out;
    }

    protected function myPerformance(array $context): array
    {
        $uid = $this->scopeUserId($context);
        $company = max(1, $this->model->companyId($context));
        $target = 0;
        if ($this->model->tableExists('sales_targets')) {
            $row = $this->model->db()->table('sales_targets')
                ->where('company_id', $company)->where('owner_user_id', $uid)
                ->where('period_start <=', date('Y-m-d'))->where('period_end >=', date('Y-m-d'))
                ->orderBy('id', 'DESC')->get()->getRowArray();
            $target = (float) ($row['target_value'] ?? 0);
        }
        $won = 0;
        if ($this->model->tableExists('sales_deals')) {
            $row = $this->model->db()->table('sales_deals')->selectSum('amount', 'v')
                ->where('company_id', $company)->where('owner_user_id', $uid)
                ->whereIn('status', array('Won', 'Closed Won'))->get()->getRowArray();
            $won = (float) ($row['v'] ?? 0);
        }
        return array(
            array('label' => 'Monthly target', 'value' => $target, 'href' => '#sales/targets'),
            array('label' => 'Won revenue', 'value' => $won, 'href' => '#sales/performance'),
            array('label' => 'Achievement', 'value' => $target > 0 ? round($won / $target * 100, 1) : null, 'href' => '#sales/targets'),
        );
    }

    protected function teamMetrics(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        $pipeline = 0;
        if ($this->model->tableExists('sales_deals')) {
            $builder = $this->model->db()->table('sales_deals')->selectSum('amount', 'v');
            $this->model->applyTenant($builder, $context);
            $this->access->applyOwnership($builder, $this->readContext($context));
            $builder->whereNotIn('status', array('Won', 'Lost', 'Cancelled', 'Closed Won', 'Closed Lost'));
            $row = $builder->get()->getRowArray();
            $pipeline = (float) ($row['v'] ?? 0);
        }
        return array(
            array('label' => 'Open pipeline', 'value' => $pipeline, 'href' => '#sales/pipeline'),
            array('label' => 'Overdue tasks', 'value' => $this->tasksDue($company, false), 'href' => '#sales/tasks?view=overdue'),
            array('label' => 'Pending handoffs', 'value' => $this->countHandoffs($company, 'Pending'), 'href' => '#crm/handoffs'),
        );
    }

    protected function attention(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        return array(
            array('label' => 'Overdue tasks', 'value' => $this->tasksDue($company, false), 'href' => '#sales/tasks?view=overdue'),
            array('label' => 'Handoffs waiting', 'value' => $this->countHandoffs($company, 'Pending'), 'href' => '#crm/handoffs'),
            array('label' => 'Quotes pending approval', 'value' => $this->countStatus('sales_quotes', $company, 'approval_status', 'Pending'), 'href' => '#sales/approvals'),
        );
    }

    protected function workload(array $context): array
    {
        if (!$this->model->tableExists('sales_team_members')) {
            return array();
        }
        $company = max(1, $this->model->companyId($context));
        $members = $this->model->db()->table('sales_team_members')->where('company_id', $company)->where('status', 'active')->get()->getResultArray();
        $low = (int) $this->setting($company, 'workload.low_max', '8');
        $normal = (int) $this->setting($company, 'workload.normal_max', '15');
        $high = (int) $this->setting($company, 'workload.high_max', '25');
        $rows = array();
        $seen = array();
        foreach ($members as $member) {
            $uid = (int) $member['user_id'];
            if (isset($seen[$uid])) {
                continue;
            }
            $seen[$uid] = true;
            $openTasks = $this->model->tableExists('sales_work_tasks')
                ? (int) $this->model->db()->table('sales_work_tasks')->where('assigned_to', $uid)->whereNotIn('status', array('Completed', 'Cancelled'))->countAllResults()
                : 0;
            $openDeals = $this->model->tableExists('sales_deals')
                ? (int) $this->model->db()->table('sales_deals')->where('owner_user_id', $uid)->whereNotIn('status', array('Won', 'Lost', 'Cancelled'))->countAllResults()
                : 0;
            $load = $openTasks + $openDeals;
            $band = 'At Capacity';
            if ($load <= $low) {
                $band = 'Low';
            } elseif ($load <= $normal) {
                $band = 'Normal';
            } elseif ($load <= $high) {
                $band = 'High';
            }
            $openLeads = $this->model->tableExists('sales_leads')
                ? (int) $this->model->db()->table('sales_leads')->where('owner_user_id', $uid)->whereNotIn('status', array('Converted', 'Unqualified', 'Lost'))->countAllResults()
                : 0;
            $openOpps = $this->model->tableExists('crm_opportunities')
                ? (int) $this->model->db()->table('crm_opportunities')->where('owner_user_id', $uid)->where('status', 'Open')->countAllResults()
                : 0;
            $wonDeals = $this->model->tableExists('sales_deals')
                ? (int) $this->model->db()->table('sales_deals')->where('owner_user_id', $uid)->whereIn('status', array('Won', 'Closed Won'))->countAllResults()
                : 0;
            $lostDeals = $this->model->tableExists('sales_deals')
                ? (int) $this->model->db()->table('sales_deals')->where('owner_user_id', $uid)->whereIn('status', array('Lost', 'Closed Lost'))->countAllResults()
                : 0;
            $pipeline = 0.0;
            if ($this->model->tableExists('sales_deals')) {
                $sum = $this->model->db()->table('sales_deals')->selectSum('amount', 'v')->where('owner_user_id', $uid)
                    ->whereNotIn('status', array('Won', 'Lost', 'Cancelled', 'Abandoned', 'Closed Won', 'Closed Lost'))->get()->getRowArray();
                $pipeline = (float) ($sum['v'] ?? 0);
            }
            $rows[] = array(
                'user_id' => $uid,
                'name' => '',
                'role' => '',
                'team' => '',
                'open_leads' => $openLeads,
                'open_opportunities' => $openOpps,
                'open_tasks' => $openTasks,
                'assigned_tasks' => $this->model->tableExists('sales_work_tasks')
                    ? (int) $this->model->db()->table('sales_work_tasks')->where('assigned_to', $uid)->where('assigned_by >', 0)->whereNotIn('status', array('Cancelled'))->countAllResults()
                    : 0,
                'customers' => $this->model->tableExists('sales_accounts')
                    ? (int) $this->model->db()->table('sales_accounts')->where('owner_user_id', $uid)->countAllResults()
                    : 0,
                'open_deals' => $openDeals,
                'overdue_tasks' => $this->model->tableExists('sales_work_tasks')
                    ? (int) $this->model->db()->table('sales_work_tasks')->where('assigned_to', $uid)->where('due_at <', date('Y-m-d H:i:s'))->whereNotIn('status', array('Completed', 'Cancelled'))->countAllResults()
                    : 0,
                'meetings_today' => $this->activityCount($uid, array('meeting', 'visit')),
                'followups_today' => $this->activityCount($uid, array('followup', 'follow-up', 'call')),
                'pipeline' => $pipeline,
                'completed_tasks' => $this->model->tableExists('sales_work_tasks')
                    ? (int) $this->model->db()->table('sales_work_tasks')->where('assigned_to', $uid)->where('status', 'Completed')->countAllResults()
                    : 0,
                'won_deals' => $wonDeals,
                'won_revenue' => $this->wonRevenue($uid),
                'target' => $this->revenueTarget($uid),
                'conversion_pct' => ($wonDeals + $lostDeals) > 0 ? round($wonDeals / ($wonDeals + $lostDeals) * 100, 1) : null,
                'load' => $load,
                'workload' => $band,
            );
        }
        return $this->decoratePeople($rows);
    }

    protected function dashboardKind(array $context): string
    {
        if (empty($context['preview_active'])) {
            $keys = array_map('strtolower', (array) ($context['role_keys'] ?? array()));
            $keys[] = strtolower((string) ($context['role_key'] ?? ''));
            if (!empty($context['is_admin'])
                || !empty($context['actual_is_admin'])
                || in_array(strtolower((string) ($context['access_level'] ?? '')), array('owner', 'admin'), true)
                || in_array('sales_administrator', $keys, true)) {
                return 'owner';
            }
        }
        return $this->kindFromRole((string) ($context['role_key'] ?? ''));
    }

    protected function kindFromRole(string $code): string
    {
        $map = array(
            'crm_executive' => 'crm_executive',
            'bde_bdr' => 'crm_executive',
            'crm_manager' => 'crm_manager',
            'crm_head' => 'crm_head',
            'sales_executive' => 'salesperson',
            'field_sales_executive' => 'salesperson',
            'sales_manager' => 'sales_manager',
            'territory_sales_manager' => 'sales_manager',
            'area_sales_manager' => 'sales_manager',
            'regional_sales_manager' => 'regional_manager',
            'sales_head' => 'sales_head',
            'national_sales_manager' => 'sales_head',
            'finance_viewer' => 'finance',
            'operations_user' => 'operations',
            'sales_administrator' => 'owner',
            'admin' => 'owner',
            'owner' => 'owner',
            'erp_owner' => 'owner',
        );
        return $map[strtolower($code)] ?? 'salesperson';
    }

    protected function dashboardTitle(string $kind): string
    {
        $titles = array(
            'owner' => 'Operations extension',
            'salesperson' => 'Salesperson workspace',
            'sales_manager' => 'Sales manager workspace',
            'regional_manager' => 'Regional workspace',
            'sales_head' => 'Sales head workspace',
            'crm_executive' => 'CRM executive workspace',
            'crm_manager' => 'CRM manager workspace',
            'crm_head' => 'CRM head workspace',
            'finance' => 'Collections workspace',
            'operations' => 'Fulfilment workspace',
        );
        return $titles[$kind] ?? 'Workspace';
    }

    public function previewOptions(): array
    {
        return array(
            array('code' => 'crm_executive', 'label' => 'CRM Executive'),
            array('code' => 'crm_manager', 'label' => 'CRM Manager'),
            array('code' => 'crm_head', 'label' => 'CRM Head'),
            array('code' => 'sales_executive', 'label' => 'Salesperson'),
            array('code' => 'sales_manager', 'label' => 'Sales Manager'),
            array('code' => 'regional_sales_manager', 'label' => 'Regional Manager'),
            array('code' => 'sales_head', 'label' => 'Sales Head'),
            array('code' => 'operations_user', 'label' => 'Operations'),
            array('code' => 'finance_viewer', 'label' => 'Finance'),
        );
    }

    protected function scopeTasks($builder, array $context): void
    {
        $this->model->applyTenant($builder, $context);
        if (!empty($context['preview_active']) && (string) ($context['access_scope'] ?? 'own') === 'own') {
            $builder->where('assigned_to', $this->scopeUserId($context));
            return;
        }
        if ($this->access->can($context, 'sales.*') || in_array((string) ($context['access_scope'] ?? ''), array('organisation', 'all', 'company'), true)) {
            return;
        }
        if (($context['access_scope'] ?? '') === 'team') {
            $teamIds = $context['team_ids'] ?? array();
            $memberIds = array($this->scopeUserId($context));
            if ($teamIds && $this->model->tableExists('sales_team_members')) {
                $members = $this->model->db()->table('sales_team_members')->select('user_id')->whereIn('team_id', $teamIds)->where('status', 'active')->get()->getResultArray();
                foreach ($members as $member) {
                    $memberIds[] = (int) $member['user_id'];
                }
            }
            $builder->groupStart();
            if ($teamIds) {
                $builder->whereIn('team_id', $teamIds);
                $builder->orWhereIn('assigned_to', array_values(array_unique($memberIds)));
            } else {
                $builder->where('assigned_to', $this->scopeUserId($context));
            }
            $builder->groupEnd();
            return;
        }
        $builder->where('assigned_to', $this->actorId($context));
    }

    protected function readContext(array $context): array
    {
        if (empty($context['preview_active']) || empty($context['preview_subject_user_id'])) {
            return $context;
        }
        $copy = $context;
        $copy['user_id'] = (int) $context['preview_subject_user_id'];
        return $copy;
    }

    protected function scopeUserId(array $context): int
    {
        if (!empty($context['preview_active']) && !empty($context['preview_subject_user_id'])) {
            return (int) $context['preview_subject_user_id'];
        }
        return $this->actorId($context);
    }

    protected function actorId(array $context): int
    {
        return (int) ($context['user_id'] ?? 0);
    }

    protected function canManageTasks(array $context): bool
    {
        if (!empty($context['preview_active']) && ($context['access_scope'] ?? '') === 'own') {
            return false;
        }
        return !empty($context['is_admin'])
            || $this->access->can($context, 'leads.assign')
            || $this->access->can($context, 'sales.*')
            || in_array((string) ($context['access_scope'] ?? ''), array('team', 'territory', 'organisation', 'all'), true);
    }

    protected function requireTask(array $context, int $id): array
    {
        $builder = $this->model->db()->table('sales_work_tasks')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Task was not found.');
        }
        $uid = $this->scopeUserId($context);
        if (!$this->canManageTasks($context) && (int) $row['assigned_to'] !== $uid && (int) $row['assigned_by'] !== $this->actorId($context)) {
            throw new \RuntimeException('Not allowed to open this task.', 403);
        }
        return $row;
    }

    protected function event(array $context, int $taskId, string $type, string $note, $old, $new): void
    {
        $this->model->db()->table('sales_work_task_events')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'task_id' => $taskId,
            'event_type' => $type,
            'note' => $note,
            'old_value' => $old,
            'new_value' => $new,
            'actor_user_id' => $this->actorId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function notify(array $context, int $userId, string $type, string $title, string $message, string $entity, int $entityId): void
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_notifications')) {
            return;
        }
        $existing = $this->model->db()->table('sales_notifications')
            ->where('user_id', $userId)->where('type', $type)
            ->where('entity_type', $entity)->where('entity_id', $entityId)
            ->where('is_read', 0)->get()->getRowArray();
        if ($existing) {
            return;
        }
        $this->model->db()->table('sales_notifications')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'entity_type' => $entity,
            'entity_id' => $entityId,
            'action_url' => '#sales/tasks/' . $entityId,
            'created_by' => $this->actorId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function decorateTasks(array $rows): array
    {
        $now = time();
        foreach ($rows as &$row) {
            $due = !empty($row['due_at']) ? strtotime((string) $row['due_at']) : 0;
            if ($due && $due < $now && !in_array($row['status'], array('Completed', 'Cancelled'), true)) {
                $row['status_display'] = 'Overdue';
            } else {
                $row['status_display'] = $row['status'];
            }
        }
        unset($row);
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) ($row['assigned_to'] ?? 0);
            $ids[] = (int) ($row['assigned_by'] ?? 0);
        }
        $names = $this->personNames($ids);
        foreach ($rows as &$row) {
            $row['assigned_to_name'] = $names[(int) ($row['assigned_to'] ?? 0)] ?? '';
            $row['assigned_by_name'] = $names[(int) ($row['assigned_by'] ?? 0)] ?? '';
        }
        return $rows;
    }

    protected function priority($value): string
    {
        $value = ucfirst(strtolower(trim((string) $value)));
        return in_array($value, array('Low', 'Medium', 'High', 'Urgent'), true) ? $value : 'Medium';
    }

    protected function countWhere(string $table, int $company, string $column, int $value): int
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists($column, $table)) {
            return 0;
        }
        $builder = $this->model->db()->table($table)->where('company_id', $company);
        if ($value === 0) {
            $builder->groupStart()->where($column, 0)->orWhere($column, null)->groupEnd();
        } else {
            $builder->where($column, $value);
        }
        return (int) $builder->countAllResults();
    }

    protected function countStatus(string $table, int $company, string $column, string $status): int
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists($column, $table)) {
            return 0;
        }
        return (int) $this->model->db()->table($table)->where('company_id', $company)->where($column, $status)->countAllResults();
    }

    protected function countHandoffs(int $company, string $status): int
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return 0;
        }
        $builder = $this->model->db()->table('crm_sales_handoffs')->where('company_id', $company);
        if ($this->model->db()->fieldExists('status', 'crm_sales_handoffs')) {
            $builder->where('status', $status);
        }
        return (int) $builder->countAllResults();
    }

    protected function countOpenTasks(int $company): int
    {
        if (!$this->model->tableExists('sales_work_tasks')) {
            return 0;
        }
        return (int) $this->model->db()->table('sales_work_tasks')->where('company_id', $company)
            ->whereNotIn('status', array('Completed', 'Cancelled'))->countAllResults();
    }

    protected function tasksDue(int $company, bool $today): int
    {
        if (!$this->model->tableExists('sales_work_tasks')) {
            return 0;
        }
        $builder = $this->model->db()->table('sales_work_tasks')->where('company_id', $company)
            ->whereNotIn('status', array('Completed', 'Cancelled'));
        if ($today) {
            $builder->where('due_at >=', date('Y-m-d 00:00:00'))->where('due_at <=', date('Y-m-d 23:59:59'));
        } else {
            $builder->where('due_at <', date('Y-m-d H:i:s'));
        }
        return (int) $builder->countAllResults();
    }

    protected function wonRevenue(int $userId): float
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_deals')) {
            return 0.0;
        }
        $row = $this->model->db()->table('sales_deals')->selectSum('amount', 'v')->where('owner_user_id', $userId)
            ->whereIn('status', array('Won', 'Closed Won'))->get()->getRowArray();
        return (float) ($row['v'] ?? 0);
    }

    protected function revenueTarget(int $userId): float
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_targets')) {
            return 0.0;
        }
        $row = $this->model->db()->table('sales_targets')->where('owner_user_id', $userId)
            ->where('metric', 'revenue')->where('period_start <=', date('Y-m-d'))->where('period_end >=', date('Y-m-d'))
            ->orderBy('id', 'DESC')->get()->getRowArray();
        return (float) ($row['target_value'] ?? 0);
    }

    protected function ownedRows(string $table, int $userId, int $company, string $no, string $title, string $status): array
    {
        if (!$this->model->tableExists($table)) {
            return array();
        }
        $rows = $this->model->db()->table($table)->where('company_id', $company)->where('owner_user_id', $userId)->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'ref' => (string) ($row[$no] ?? $row['id']),
                'title' => (string) ($row[$title] ?? ''),
                'status' => (string) ($row[$status] ?? ''),
                'amount' => (float) ($row['amount'] ?? ($row['expected_value'] ?? ($row['estimated_value'] ?? 0))),
            );
        }
        return $out;
    }

    protected function filterWorkload(array $rows, array $filters): array
    {
        $out = array();
        foreach ($rows as $row) {
            if (!empty($filters['employee']) && (int) $filters['employee'] !== (int) $row['user_id']) {
                continue;
            }
            if (!empty($filters['workload']) && strcasecmp((string) $filters['workload'], (string) $row['workload']) !== 0) {
                continue;
            }
            if (!empty($filters['overdue']) && (int) ($row['overdue_tasks'] ?? 0) <= 0) {
                continue;
            }
            if (!empty($filters['team']) && stripos((string) ($row['team'] ?? ''), (string) $filters['team']) === false) {
                continue;
            }
            if (!empty($filters['role']) && stripos((string) ($row['role'] ?? ''), (string) $filters['role']) === false) {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    protected function activityCount(int $userId, array $types): int
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_activities')) {
            return 0;
        }
        return (int) $this->model->db()->table('sales_activities')
            ->where('owner_user_id', $userId)
            ->whereIn('type', $types)
            ->where('due_at >=', date('Y-m-d 00:00:00'))
            ->where('due_at <=', date('Y-m-d 23:59:59'))
            ->countAllResults();
    }

    protected function decoratePeople(array $rows): array
    {
        if (!$rows) {
            return $rows;
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['user_id'];
        }
        $names = $this->personNames($ids);
        $roles = array();
        $teams = array();
        if ($this->model->tableExists('sales_user_roles')) {
            $roleRows = $this->model->db()->table('sales_user_roles ur')
                ->select('ur.user_id, r.name')
                ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                ->whereIn('ur.user_id', $ids)
                ->where('ur.status', 'active')
                ->get()->getResultArray();
            foreach ($roleRows as $roleRow) {
                $roles[(int) $roleRow['user_id']] = (string) $roleRow['name'];
            }
        }
        if ($this->model->tableExists('sales_team_members')) {
            $teamRows = $this->model->db()->table('sales_team_members m')
                ->select('m.user_id, t.name')
                ->join('sales_teams t', 't.id = m.team_id', 'inner')
                ->whereIn('m.user_id', $ids)
                ->where('m.status', 'active')
                ->get()->getResultArray();
            foreach ($teamRows as $teamRow) {
                $teams[(int) $teamRow['user_id']] = (string) $teamRow['name'];
            }
        }
        foreach ($rows as &$row) {
            $uid = (int) $row['user_id'];
            $row['name'] = $names[$uid] ?? ('User ' . $uid);
            $row['role'] = $roles[$uid] ?? '';
            $row['team'] = $teams[$uid] ?? '';
            $target = (float) ($row['target'] ?? 0);
            $won = (float) ($row['won_revenue'] ?? 0);
            $row['achievement_pct'] = $target > 0 ? round($won / $target * 100, 1) : null;
        }
        return $rows;
    }

    protected function personNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return array();
        }
        try {
            $people = \Config\ERP_Database::ci()->table('erp_users')->select('id, display_name')->whereIn('id', $ids)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        foreach ($people as $person) {
            $out[(int) $person['id']] = (string) ($person['display_name'] ?: ('User ' . $person['id']));
        }
        return $out;
    }

    protected function setting(int $company, string $key, string $default): string
    {
        if (!$this->model->tableExists('sales_module_settings')) {
            return $default;
        }
        $row = $this->model->db()->table('sales_module_settings')->where('company_id', $company)->where('setting_key', $key)->get()->getRowArray();
        return $row ? (string) $row['setting_value'] : $default;
    }
}

<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Assigns leads, customers, opportunities and deals and keeps the history.
 * PHP 7.4 compatible.
 */
class SalesAssignmentService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
        try {
            (new \App\Database\SalesCrmSchemaInstaller())->ensureEnterpriseOperationsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function assignees(array $context): array
    {
        $this->assertAssign($context, 'lead');
        $company = max(1, $this->model->companyId($context));
        $ops = new SalesOperationsService();
        $people = $ops->workbench($context, array());
        $items = array();
        $seen = array();
        foreach ($people['employees'] ?? array() as $row) {
            $uid = (int) $row['user_id'];
            $seen[$uid] = true;
            $items[] = $this->assigneeRow($row, $company);
        }
        if ($this->isOwnerOrAdmin($context) && $this->model->tableExists('sales_user_roles')) {
            $roles = $this->model->db()->table('sales_user_roles ur')
                ->select('ur.user_id, r.name role_name, r.code role_code')
                ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                ->where('ur.status', 'active')
                ->get()->getResultArray();
            $missing = array();
            foreach ($roles as $role) {
                $uid = (int) $role['user_id'];
                if ($uid <= 0 || isset($seen[$uid]) || (string) $role['role_code'] === 'sales_administrator') {
                    continue;
                }
                $seen[$uid] = true;
                $missing[$uid] = (string) $role['role_name'];
            }
            $names = $this->displayNames(array_keys($missing));
            foreach ($missing as $uid => $roleName) {
                $items[] = $this->assigneeRow(array(
                    'user_id' => $uid,
                    'name' => $names[$uid] ?? ('User ' . $uid),
                    'role' => $roleName,
                    'team' => '',
                    'open_tasks' => 0,
                    'workload' => 'Normal',
                ), $company);
            }
        }
        usort($items, function ($a, $b) {
            $am = !empty($a['is_manager']) ? 0 : 1;
            $bm = !empty($b['is_manager']) ? 0 : 1;
            if ($am !== $bm) {
                return $am - $bm;
            }
            return strcasecmp((string) $a['name'], (string) $b['name']);
        });
        return array('items' => $items);
    }

    public function assign(array $context, array $payload): array
    {
        $type = strtolower(trim((string) ($payload['entity_type'] ?? '')));
        if ($type === 'customer') {
            $type = 'account';
        }
        $spec = $this->spec($type);
        $this->assertAssign($context, $type);
        $ids = $payload['ids'] ?? ($payload['id'] ?? array());
        if (!is_array($ids)) {
            $ids = array($ids);
        }
        $assignee = (int) ($payload['assigned_to'] ?? 0);
        if ($assignee <= 0 || !$ids) {
            throw new \InvalidArgumentException('Choose a record and an employee.');
        }
        $role = strtolower((string) ($payload['owner_role'] ?? 'owner'));
        $column = 'owner_user_id';
        if ($type === 'account' && $role === 'crm' && $this->model->db()->fieldExists('crm_owner_user_id', 'sales_accounts')) {
            $column = 'crm_owner_user_id';
        }
        $reason = trim((string) ($payload['reason'] ?? ''));
        $teamId = (int) ($payload['team_id'] ?? 0);
        $changed = array();
        foreach ($ids as $raw) {
            $row = $this->find($spec, (string) $raw);
            if (!$row) {
                continue;
            }
            $old = (int) ($row[$column] ?? 0);
            $update = array($column => $assignee, 'updated_at' => date('Y-m-d H:i:s'));
            if ($teamId > 0 && $this->model->db()->fieldExists('team_id', $spec['table'])) {
                $update['team_id'] = $teamId;
            }
            $this->model->db()->table($spec['table'])->where('id', (int) $row['id'])->update($update);
            $this->writeHistory($context, $type, (int) $row['id'], $old, $assignee, $teamId, $role, $reason);
            $this->audit->log($context, $type, (int) $row['id'], 'assign', array('owner' => $old), array(
                'owner' => $assignee,
                'reason' => $reason,
                'column' => $column,
            ));
            $this->notify($context, $assignee, $type, (string) ($row[$spec['no']] ?? $row['id']));
            if (!empty($payload['create_task'])) {
                $due = trim((string) ($payload['due_at'] ?? ''));
                (new SalesOperationsService())->createTask($context, array(
                    'title' => trim((string) ($payload['task_title'] ?? ('Follow up ' . ($row[$spec['no']] ?? '')))),
                    'assigned_to' => $assignee,
                    'related_entity_type' => $type,
                    'related_entity_id' => (int) $row['id'],
                    'related_label' => (string) ($row[$spec['no']] ?? ''),
                    'priority' => (string) ($payload['priority'] ?? 'Medium'),
                    'due_at' => $due,
                    'instructions' => $reason,
                ));
            }
            $changed[] = (string) ($row[$spec['no']] ?? $row['id']);
        }
        if (!$changed) {
            throw new \InvalidArgumentException('No matching records were found in your scope.');
        }
        return array('assigned' => $changed, 'assigned_to' => $assignee);
    }

    public function queues(array $context): array
    {
        $this->assertAssign($context, 'lead');
        return array(
            'leads' => $this->unassigned('sales_leads', $context, 'lead_no', 'name'),
            'customers' => $this->unassigned('sales_accounts', $context, 'account_no', 'name'),
            'opportunities' => $this->unassigned('crm_opportunities', $context, 'opp_no', 'name'),
            'deals' => $this->unassigned('sales_deals', $context, 'deal_no', 'name'),
            'tasks' => $this->unassignedTasks($context),
        );
    }

    public function pendingDesk(array $context): array
    {
        $this->assertAssign($context, 'lead');
        $company = max(1, $this->model->companyId($context));
        $openTasks = $this->openTaskIndex($company);
        $groups = array(
            $this->pendingGroup($context, 'unassigned_leads', 'Unassigned leads', 'Lead', 'lead', 'sales_leads', 'lead_no', 'company_name', 'name', 'Assign lead and contact customer', true),
            $this->followUpLeads($context, $openTasks),
            $this->pendingGroup($context, 'unassigned_customers', 'Unassigned customers', 'Customer', 'account', 'sales_accounts', 'account_no', 'name', 'name', 'Assign a sales owner', true),
            $this->pendingGroup($context, 'unassigned_opportunities', 'Unassigned opportunities', 'Opportunity', 'opportunity', 'crm_opportunities', 'opp_no', 'name', 'name', 'Assign owner and set the next action', true),
            $this->opportunitiesWithoutAction($context, $openTasks),
            $this->pendingGroup($context, 'unassigned_deals', 'Unassigned deals', 'Deal', 'deal', 'sales_deals', 'deal_no', 'name', 'name', 'Assign a sales owner', true),
            $this->stuckDeals($context, $openTasks),
            $this->pendingHandoffs($context, $openTasks),
            $this->pendingQuotes($context, $openTasks, false),
            $this->pendingQuotes($context, $openTasks, true),
            $this->pendingPos($context, $openTasks),
            $this->pendingOrders($context, $openTasks),
            $this->pendingInvoices($context, $openTasks),
            $this->pendingReturns($context, $openTasks),
            $this->pendingContracts($context, $openTasks),
            $this->pendingOverdueTasks($context),
            $this->pendingPostSale($context),
        );
        $flat = array();
        foreach ($groups as $group) {
            if (isset($group[0]) && is_array($group[0]) && isset($group[0]['key'])) {
                foreach ($group as $child) {
                    $flat[] = $child;
                }
            } else {
                $flat[] = $group;
            }
        }
        $groups = array_values(array_filter($flat, function ($group) {
            return !empty($group['items']);
        }));
        return array(
            'groups' => $groups,
            'assignees' => $this->assignees($context)['items'],
            'total' => array_sum(array_map(function ($group) {
                return count($group['items']);
            }, $groups)),
        );
    }

    public function relatedOptions(array $context, string $type): array
    {
        $this->access->assertCan($context, 'activities.view');
        $type = strtolower(trim($type));
        $map = array(
            'lead' => array('sales_leads', 'lead_no', 'company_name'),
            'customer' => array('sales_accounts', 'account_no', 'name'),
            'account' => array('sales_accounts', 'account_no', 'name'),
            'contact' => array('sales_contacts', 'id', 'name'),
            'opportunity' => array('crm_opportunities', 'opp_no', 'name'),
            'deal' => array('sales_deals', 'deal_no', 'name'),
            'quotation' => array('sales_quotes', 'quote_no', 'title'),
            'quote' => array('sales_quotes', 'quote_no', 'title'),
            'po' => array('sales_customer_pos', 'po_number', 'po_number'),
            'order' => array('sales_orders', 'order_no', 'order_no'),
            'invoice' => array('sales_invoices', 'invoice_no', 'invoice_no'),
            'return' => array('sales_returns', 'return_no', 'return_no'),
            'contract' => array('sales_contracts', 'contract_no', 'title'),
        );
        if (!isset($map[$type]) || !$this->model->tableExists($map[$type][0])) {
            return array('items' => array());
        }
        $spec = $map[$type];
        $builder = $this->model->db()->table($spec[0]);
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'DESC')->limit(40)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $ref = (string) ($row[$spec[1]] ?? $row['id']);
            $label = (string) ($row[$spec[2]] ?? $ref);
            $items[] = array(
                'id' => (int) $row['id'],
                'ref' => $ref,
                'label' => $label !== '' ? $label : $ref,
            );
        }
        return array('items' => $items);
    }

    public function history(array $context, string $type, string $ref): array
    {
        $this->access->assertCan($context, 'activities.view');
        $spec = $this->spec($type);
        $row = $this->find($spec, $ref);
        if (!$row || !$this->model->tableExists('sales_assignment_events')) {
            return array('items' => array());
        }
        $rows = $this->model->db()->table('sales_assignment_events')
            ->where('entity_type', $type)->where('entity_id', (int) $row['id'])
            ->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $ids = array();
        foreach ($rows as $event) {
            $ids[] = (int) ($event['old_owner_user_id'] ?? 0);
            $ids[] = (int) ($event['new_owner_user_id'] ?? 0);
            $ids[] = (int) ($event['changed_by'] ?? 0);
        }
        $names = $this->model->personLabels($ids);
        foreach ($rows as &$event) {
            $event['old_owner'] = $this->model->personLabel($event['old_owner_user_id'] ?? 0);
            $event['new_owner'] = $this->model->personLabel($event['new_owner_user_id'] ?? 0);
            $event['assigned_by'] = $names[(int) ($event['changed_by'] ?? 0)] ?? 'Unassigned';
            unset($event['old_owner_user_id'], $event['new_owner_user_id'], $event['changed_by']);
        }
        unset($event);
        return array('items' => $rows);
    }

    public function saveTarget(array $context, array $payload): array
    {
        if (!$this->access->can($context, 'targets.view') && !$this->access->can($context, 'sales.*')) {
            $this->access->assertCan($context, 'targets.view');
        }
        if (!$this->access->can($context, 'sales.*') && !$this->access->can($context, 'assignment.manage') && !$this->access->can($context, 'leads.assign') && !$this->access->can($context, 'targets.edit')) {
            throw new \RuntimeException('You can view targets but not change them.', 403);
        }
        $owner = (int) ($payload['owner_user_id'] ?? 0);
        $metric = strtolower(trim((string) ($payload['metric'] ?? 'revenue')));
        $value = (float) ($payload['target_value'] ?? 0);
        if ($owner <= 0 || $value < 0) {
            throw new \InvalidArgumentException('Employee and target value are required.');
        }
        $start = (string) ($payload['period_start'] ?? date('Y-m-01'));
        $end = (string) ($payload['period_end'] ?? date('Y-m-t'));
        $existing = $this->model->db()->table('sales_targets')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->where('owner_user_id', $owner)->where('metric', $metric)
            ->where('period_start', $start)->get()->getRowArray();
        $row = array(
            'target_value' => $value,
            'metric' => $metric,
            'period_start' => $start,
            'period_end' => $end,
            'status' => 'Active',
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($existing) {
            $this->model->db()->table('sales_targets')->where('id', (int) $existing['id'])->update($row);
            $id = (int) $existing['id'];
        } else {
            $row['company_id'] = max(1, $this->model->companyId($context));
            $row['brand_id'] = max(1, $this->model->brandId($context));
            $row['owner_user_id'] = $owner;
            $row['target_level'] = 'user';
            $row['period_type'] = 'monthly';
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_targets')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $this->audit->log($context, 'target', $id, 'set', null, $row);
        return array('id' => $id, 'target_value' => $value, 'metric' => $metric);
    }

    public function fulfilmentBoard(array $context): array
    {
        return (new SalesFulfilmentService())->board($context);
    }

    public function collectionBoard(array $context): array
    {
        $this->access->assertCan($context, 'orders.view');
        $finance = !empty($context['integrations']['finance']);
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->where('balance_amount >', 0);
        $orders = $builder->orderBy('id', 'DESC')->limit(40)->get()->getResultArray();
        $items = array();
        foreach ($orders as $order) {
            $account = !empty($order['account_id'])
                ? $this->model->db()->table('sales_accounts')->select('name, owner_user_id')->where('id', (int) $order['account_id'])->get()->getRowArray()
                : null;
            $items[] = array(
                'id' => (int) $order['id'],
                'customer' => (string) ($account['name'] ?? ''),
                'invoice' => $finance ? (string) ($order['invoice_no'] ?? '') : 'Awaiting Finance',
                'order' => (string) $order['order_no'],
                'invoiced' => $finance ? (float) ($order['invoiced_amount'] ?? 0) : null,
                'paid' => $finance ? (float) ($order['paid_amount'] ?? 0) : null,
                'outstanding' => (float) ($order['balance_amount'] ?? 0),
                'due_date' => (string) ($order['expected_delivery_date'] ?? ''),
                'collection_owner' => (int) ($account['owner_user_id'] ?? $order['owner_user_id'] ?? 0),
                'finance_sync' => $finance ? 'Synced' : 'Sync Pending',
                'status' => (string) ($order['payment_status'] ?? 'Unpaid'),
            );
        }
        return array('items' => $items, 'finance' => $finance ? 'Connected' : 'Sync Pending');
    }

    protected function pendingPostSale(array $context): array
    {
        try {
            return (new SalesPostSaleService())->pendingItems($context);
        } catch (\Throwable $e) {
            return array('key' => 'post_sale_queries', 'title' => 'Post-sale queries', 'items' => array());
        }
    }

    protected function pendingGroup(array $context, string $key, string $title, string $type, string $entity, string $table, string $no, string $label, string $fallback, string $action, bool $unassigned): array
    {
        $empty = array('key' => $key, 'title' => $title, 'items' => array());
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists('owner_user_id', $table)) {
            return $empty;
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if ($unassigned) {
            $builder->groupStart()->where('owner_user_id', null)->orWhere('owner_user_id', 0)->groupEnd();
        }
        if ($this->model->db()->fieldExists('status', $table) && in_array($table, array('sales_leads', 'sales_deals', 'crm_opportunities'), true)) {
            $builder->whereNotIn('status', array('Converted', 'Unqualified', 'Lost', 'Won', 'Closed Won', 'Closed Lost', 'Cancelled', 'Abandoned'));
        }
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $record = trim((string) ($row[$label] ?? ''));
            if ($record === '') {
                $record = trim((string) ($row[$fallback] ?? ''));
            }
            $items[] = $this->deskItem($type, $entity, (int) $row['id'], (string) ($row[$no] ?? $row['id']), $record, $record, (int) ($row['owner_user_id'] ?? 0), (int) ($row['team_id'] ?? 0), (string) ($row['status'] ?? 'Open'), 'Medium', (string) ($row['created_at'] ?? ''), $action, 'owner', array());
        }
        $empty['items'] = $items;
        return $empty;
    }

    protected function followUpLeads(array $context, array $openTasks): array
    {
        $group = array('key' => 'leads_followup', 'title' => 'Leads needing follow-up', 'items' => array());
        if (!$this->model->tableExists('sales_leads')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->where('owner_user_id >', 0);
        $builder->whereNotIn('status', array('Converted', 'Unqualified', 'Lost', 'Converted to Opportunity', 'Converted to Deal'));
        $cutoff = date('Y-m-d H:i:s', strtotime('-5 days'));
        $builder->groupStart();
        if ($this->model->db()->fieldExists('next_follow_up_at', 'sales_leads')) {
            $builder->where('next_follow_up_at <', date('Y-m-d H:i:s'));
            $builder->orWhere('updated_at <', $cutoff);
        } else {
            $builder->where('updated_at <', $cutoff);
        }
        $builder->groupEnd();
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            if (isset($openTasks['lead|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Lead', 'lead', (int) $row['id'], (string) $row['lead_no'], (string) ($row['company_name'] ?: $row['name']), (string) ($row['company_name'] ?: $row['name']), (int) $row['owner_user_id'], (int) ($row['team_id'] ?? 0), (string) $row['status'], 'High', (string) ($row['updated_at'] ?? $row['created_at']), 'Create follow-up task', 'task', $openTasks);
        }
        return $group;
    }

    protected function opportunitiesWithoutAction(array $context, array $openTasks): array
    {
        $group = array('key' => 'opportunities_next', 'title' => 'Opportunities without next action', 'items' => array());
        if (!$this->model->tableExists('crm_opportunities') || !$this->model->db()->fieldExists('next_action', 'crm_opportunities')) {
            return $group;
        }
        $builder = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->groupStart()->where('next_action', null)->orWhere('next_action', '')->groupEnd();
        $builder->where('owner_user_id >', 0);
        if ($this->model->db()->fieldExists('status', 'crm_opportunities')) {
            $builder->whereNotIn('status', array('Won', 'Lost', 'Closed'));
        }
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            if (isset($openTasks['opportunity|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Opportunity', 'opportunity', (int) $row['id'], (string) ($row['opp_no'] ?? $row['id']), (string) ($row['name'] ?? ''), (string) ($row['name'] ?? ''), (int) ($row['owner_user_id'] ?? 0), (int) ($row['team_id'] ?? 0), (string) ($row['stage'] ?? $row['status'] ?? 'Open'), 'Medium', (string) ($row['updated_at'] ?? $row['created_at'] ?? ''), 'Assign a next-action task', 'task', $openTasks);
        }
        return $group;
    }

    protected function stuckDeals(array $context, array $openTasks): array
    {
        $group = array('key' => 'deals_stuck', 'title' => 'Deals stuck too long', 'items' => array());
        if (!$this->model->tableExists('sales_deals')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->where('updated_at <', date('Y-m-d H:i:s', strtotime('-14 days')));
        $builder->whereNotIn('status', array('Won', 'Lost', 'Cancelled', 'Abandoned', 'Closed Won', 'Closed Lost'));
        $rows = $builder->orderBy('updated_at', 'ASC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $customer = $this->accountName((int) ($row['account_id'] ?? 0));
            $group['items'][] = $this->deskItem('Deal', 'deal', (int) $row['id'], (string) $row['deal_no'], (string) $row['name'], $customer !== '' ? $customer : (string) $row['name'], (int) ($row['owner_user_id'] ?? 0), (int) ($row['team_id'] ?? 0), (string) ($row['status'] ?? 'Open'), 'High', (string) ($row['updated_at'] ?? ''), 'Assign a follow-up before the deal stalls', 'task', $openTasks);
        }
        return $group;
    }

    protected function pendingHandoffs(array $context, array $openTasks): array
    {
        $group = array('key' => 'handoffs', 'title' => 'Pending handoffs', 'items' => array());
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return $group;
        }
        $builder = $this->model->db()->table('crm_sales_handoffs');
        $this->model->applyTenant($builder, $context);
        if ($this->model->db()->fieldExists('status', 'crm_sales_handoffs')) {
            $builder->where('status', 'Pending');
        }
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $ref = (string) ($row['handoff_no'] ?? ('Handoff ' . $row['id']));
            $group['items'][] = $this->deskItem('Handoff', 'opportunity', (int) ($row['opportunity_id'] ?? $row['id']), $ref, $ref, $this->accountName((int) ($row['account_id'] ?? 0)), (int) ($row['owner_user_id'] ?? 0), 0, 'Pending', 'High', (string) ($row['created_at'] ?? ''), 'Accept or assign the handoff', 'task', $openTasks);
        }
        return $group;
    }

    protected function pendingQuotes(array $context, array $openTasks, bool $approval): array
    {
        $group = array(
            'key' => $approval ? 'quotes_approval' : 'quotes_followup',
            'title' => $approval ? 'Quotes needing approval' : 'Quotes needing follow-up',
            'items' => array(),
        );
        if (!$this->model->tableExists('sales_quotes')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if ($approval && $this->model->db()->fieldExists('approval_status', 'sales_quotes')) {
            $builder->where('approval_status', 'Pending');
        } elseif (!$approval) {
            $builder->whereIn('status', array('Sent', 'Issued', 'Negotiation', 'Under Negotiation'));
        } else {
            return $group;
        }
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $entity = 'quotation';
            if (isset($openTasks[$entity . '|' . (int) $row['id']]) || isset($openTasks['quote|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Quotation', 'quotation', (int) $row['id'], (string) ($row['quote_no'] ?? $row['id']), (string) ($row['quote_no'] ?? ''), $this->accountName((int) ($row['account_id'] ?? 0)), (int) ($row['owner_user_id'] ?? 0), (int) ($row['team_id'] ?? 0), $approval ? 'Pending approval' : (string) ($row['status'] ?? 'Sent'), 'High', (string) ($row['updated_at'] ?? $row['created_at'] ?? ''), $approval ? 'Assign an approval follow-up' : 'Create quote follow-up task', 'task', $openTasks);
        }
        return $group;
    }

    protected function pendingPos(array $context, array $openTasks): array
    {
        $group = array('key' => 'po_verify', 'title' => 'Customer PO needing verification', 'items' => array());
        if (!$this->model->tableExists('sales_customer_pos')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_customer_pos');
        $this->model->applyTenant($builder, $context);
        $builder->whereNotIn('verification_status', array('Converted', 'Verified', 'Rejected'));
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $group['items'][] = $this->deskItem('Customer PO', 'po', (int) $row['id'], (string) $row['po_number'], (string) $row['po_number'], $this->accountName((int) ($row['account_id'] ?? 0)), (int) ($row['owner_user_id'] ?? 0), 0, (string) ($row['verification_status'] ?? 'Received'), 'High', (string) ($row['po_date'] ?? $row['created_at'] ?? ''), 'Verify the PO or assign an owner', 'owner', $openTasks);
        }
        return $group;
    }

    protected function pendingOrders(array $context, array $openTasks): array
    {
        $group = array('key' => 'orders_action', 'title' => 'Orders needing action', 'items' => array());
        $fulfil = array('key' => 'fulfilment', 'title' => 'Fulfilment awaiting action', 'items' => array());
        if (!$this->model->tableExists('sales_orders')) {
            return array($group, $fulfil);
        }
        $builder = $this->model->db()->table('sales_orders');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->whereNotIn('status', array('Cancelled', 'Closed'));
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $customer = $this->accountName((int) ($row['account_id'] ?? 0));
            $status = (string) ($row['fulfilment_status'] ?? 'Pending');
            if (in_array($status, array('', 'Pending', 'Processing', 'Pending Stock'), true)) {
                $fulfil['items'][] = $this->deskItem('Order', 'order', (int) $row['id'], (string) $row['order_no'], (string) $row['order_no'], $customer, (int) ($row['owner_user_id'] ?? 0), 0, 'Pending', 'Medium', (string) ($row['order_date'] ?? $row['created_at'] ?? ''), 'Update delivery status and POD on Fulfilment.', 'task', $openTasks);
            }
            if ((float) ($row['balance_amount'] ?? 0) > 0 || in_array((string) ($row['status'] ?? ''), array('Confirmed', 'Open'), true)) {
                $group['items'][] = $this->deskItem('Order', 'order', (int) $row['id'], (string) $row['order_no'], (string) $row['order_no'], $customer, (int) ($row['owner_user_id'] ?? 0), 0, (string) ($row['status'] ?? 'Open'), 'Medium', (string) ($row['order_date'] ?? ''), 'Review the order and assign the next owner action', 'task', $openTasks);
            }
        }
        return array($group, $fulfil);
    }

    protected function pendingInvoices(array $context, array $openTasks): array
    {
        $group = array('key' => 'invoices_due', 'title' => 'Unpaid and overdue invoices', 'items' => array());
        if (!$this->model->tableExists('sales_invoices')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_invoices');
        $this->model->applyTenant($builder, $context);
        $builder->where('balance_amount >', 0);
        $rows = $builder->orderBy('due_date', 'ASC')->limit(15)->get()->getResultArray();
        $orders = array();
        foreach ($rows as $row) {
            $outstanding = (float) ($row['balance_amount'] ?? 0);
            if ($outstanding <= 0.009) {
                continue;
            }
            $orderNo = '';
            $oid = (int) ($row['order_id'] ?? 0);
            if ($oid > 0) {
                if (!isset($orders[$oid]) && $this->model->tableExists('sales_orders')) {
                    $orders[$oid] = $this->model->db()->table('sales_orders')->select('order_no, account_id')->where('id', $oid)->get()->getRowArray() ?: array();
                }
                $orderNo = (string) ($orders[$oid]['order_no'] ?? '');
            }
            $due = (string) ($row['due_date'] ?? '');
            $overdue = $due !== '' && strtotime($due) && strtotime($due) < strtotime(date('Y-m-d'));
            if (isset($openTasks['invoice|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Invoice', 'invoice', (int) $row['id'], (string) $row['invoice_no'], (string) $row['invoice_no'], $this->accountName((int) ($row['account_id'] ?? ($orders[$oid]['account_id'] ?? 0))), (int) ($row['owner_user_id'] ?? 0), 0, $overdue ? 'Overdue' : (string) ($row['status'] ?? 'Unpaid'), $overdue ? 'High' : 'Medium', $due !== '' ? $due : (string) ($row['created_at'] ?? ''), $overdue ? 'Assign collection task' : 'Assign collection follow-up', 'task', $openTasks);
            if ($orderNo !== '') {
                $group['items'][count($group['items']) - 1]['record'] = $row['invoice_no'] . ' · ' . $orderNo;
            }
        }
        return $group;
    }

    protected function pendingReturns(array $context, array $openTasks): array
    {
        $group = array('key' => 'returns', 'title' => 'Returns needing action', 'items' => array());
        if (!$this->model->tableExists('sales_returns')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_returns');
        $this->model->applyTenant($builder, $context);
        $builder->whereNotIn('status', array('Closed', 'Rejected', 'Cancelled'));
        $rows = $builder->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            if (isset($openTasks['return|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Return', 'return', (int) $row['id'], (string) ($row['return_no'] ?? $row['id']), (string) ($row['return_no'] ?? ''), $this->accountName((int) ($row['account_id'] ?? 0)), (int) ($row['owner_user_id'] ?? 0), 0, (string) ($row['status'] ?? 'Open'), 'Medium', (string) ($row['created_at'] ?? ''), 'Assign return follow-up. Inventory receipt stays Awaiting Receipt.', 'task', $openTasks);
        }
        return $group;
    }

    protected function pendingContracts(array $context, array $openTasks): array
    {
        $group = array('key' => 'contracts', 'title' => 'Contracts nearing renewal', 'items' => array());
        if (!$this->model->tableExists('sales_contracts')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_contracts');
        $this->model->applyTenant($builder, $context);
        $builder->groupStart()->where('status', 'Expiring')->orWhere('end_date <=', date('Y-m-d', strtotime('+60 days')))->groupEnd();
        $builder->whereNotIn('status', array('Closed', 'Cancelled'));
        $rows = $builder->orderBy('end_date', 'ASC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            if (isset($openTasks['contract|' . (int) $row['id']])) {
                continue;
            }
            $group['items'][] = $this->deskItem('Contract', 'contract', (int) $row['id'], (string) $row['contract_no'], (string) ($row['title'] ?: $row['contract_no']), $this->accountName((int) ($row['account_id'] ?? 0)), (int) ($row['owner_user_id'] ?? 0), 0, (string) ($row['status'] ?? 'Active'), 'High', (string) ($row['renewal_date'] ?: $row['end_date']), 'Assign contract renewal follow-up', 'task', $openTasks);
        }
        return $group;
    }

    protected function pendingOverdueTasks(array $context): array
    {
        $group = array('key' => 'overdue_tasks', 'title' => 'Overdue tasks', 'items' => array());
        if (!$this->model->tableExists('sales_work_tasks')) {
            return $group;
        }
        $builder = $this->model->db()->table('sales_work_tasks');
        $this->model->applyTenant($builder, $context);
        $builder->where('due_at <', date('Y-m-d H:i:s'))->whereNotIn('status', array('Completed', 'Cancelled'));
        $rows = $builder->orderBy('due_at', 'ASC')->limit(12)->get()->getResultArray();
        foreach ($rows as $row) {
            $group['items'][] = $this->deskItem('Task', 'task', (int) $row['id'], (string) ($row['task_no'] ?? $row['id']), (string) $row['title'], (string) ($row['related_label'] ?? ''), (int) ($row['assigned_to'] ?? 0), (int) ($row['team_id'] ?? 0), 'Overdue', (string) ($row['priority'] ?? 'High'), (string) $row['due_at'], 'Reassign or change the due date', 'task', array());
        }
        return $group;
    }

    protected function deskItem(string $type, string $entity, int $id, string $ref, string $record, string $customer, int $ownerId, int $teamId, string $status, string $priority, string $when, string $action, string $mode, array $openTasks): array
    {
        $key = strtolower($entity) . '|' . $id;
        $open = (int) ($openTasks[$key] ?? 0);
        if ($open > 0 && $mode === 'task') {
            $action = 'Suggested task already open';
            $mode = 'view';
        }
        return array(
            'type' => $type,
            'entity_type' => $entity,
            'id' => $ref !== '' ? $ref : (string) $id,
            'numeric_id' => $id,
            'record' => $record !== '' ? $record : $ref,
            'customer' => $customer !== '' ? $customer : '—',
            'owner' => $this->model->personLabel($ownerId),
            'team' => $this->teamName($teamId),
            'status' => $status !== '' ? $status : 'Open',
            'priority' => $priority !== '' ? $priority : 'Medium',
            'age' => $this->ageLabel($when),
            'action' => $action,
            'mode' => $mode,
            'suggested' => $open <= 0,
            'task_id' => $open,
        );
    }

    protected function openTaskIndex(int $company): array
    {
        if (!$this->model->tableExists('sales_work_tasks')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_work_tasks')->select('id, related_entity_type, related_entity_id')
            ->where('company_id', $company)->whereNotIn('status', array('Completed', 'Cancelled'))->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $type = strtolower((string) ($row['related_entity_type'] ?? ''));
            $id = (int) ($row['related_entity_id'] ?? 0);
            if ($type !== '' && $id > 0) {
                $out[$type . '|' . $id] = (int) $row['id'];
            }
        }
        return $out;
    }

    protected function accountName(int $id): string
    {
        if ($id <= 0 || !$this->model->tableExists('sales_accounts')) {
            return '';
        }
        static $cache = array();
        if (!array_key_exists($id, $cache)) {
            $row = $this->model->db()->table('sales_accounts')->select('name')->where('id', $id)->get()->getRowArray();
            $cache[$id] = (string) ($row['name'] ?? '');
        }
        return $cache[$id];
    }

    protected function teamName(int $id): string
    {
        if ($id <= 0 || !$this->model->tableExists('sales_teams')) {
            return '—';
        }
        static $cache = array();
        if (!array_key_exists($id, $cache)) {
            $row = $this->model->db()->table('sales_teams')->select('name')->where('id', $id)->get()->getRowArray();
            $cache[$id] = (string) ($row['name'] ?? '—');
        }
        return $cache[$id] !== '' ? $cache[$id] : '—';
    }

    protected function ageLabel(string $from): string
    {
        $ts = strtotime($from);
        if (!$ts) {
            return '—';
        }
        $days = (int) floor((time() - $ts) / 86400);
        if ($days <= 0) {
            return 'Today';
        }
        return $days === 1 ? '1 day' : ($days . ' days');
    }

    protected function unassigned(string $table, array $context, string $no, string $title): array
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists('owner_user_id', $table)) {
            return array();
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $builder->groupStart()->where('owner_user_id', null)->orWhere('owner_user_id', 0)->groupEnd();
        $rows = $builder->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'ref' => (string) ($row[$no] ?? $row['id']),
                'title' => (string) ($row[$title] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
            );
        }
        return $out;
    }

    protected function unassignedTasks(array $context): array
    {
        if (!$this->model->tableExists('sales_work_tasks')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_work_tasks')
            ->where('company_id', max(1, $this->model->companyId($context)))
            ->groupStart()->where('assigned_to', null)->orWhere('assigned_to', 0)->groupEnd()
            ->limit(20)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('id' => (int) $row['id'], 'ref' => (string) ($row['task_no'] ?? $row['id']), 'title' => (string) $row['title'], 'status' => (string) $row['status']);
        }
        return $out;
    }

    protected function spec(string $type): array
    {
        $map = array(
            'lead' => array('table' => 'sales_leads', 'no' => 'lead_no'),
            'account' => array('table' => 'sales_accounts', 'no' => 'account_no'),
            'customer' => array('table' => 'sales_accounts', 'no' => 'account_no'),
            'opportunity' => array('table' => 'crm_opportunities', 'no' => 'opp_no'),
            'deal' => array('table' => 'sales_deals', 'no' => 'deal_no'),
            'po' => array('table' => 'sales_customer_pos', 'no' => 'po_number'),
            'contract' => array('table' => 'sales_contracts', 'no' => 'contract_no'),
        );
        if (!isset($map[$type])) {
            throw new \InvalidArgumentException('This record cannot be assigned.');
        }
        if ($type === 'customer') {
            $type = 'account';
        }
        return $map[$type];
    }

    protected function assertAssign(array $context, string $type): void
    {
        if (!empty($context['is_admin']) || $this->access->can($context, 'sales.*') || $this->access->can($context, 'assignment.manage') || $this->access->can($context, 'leads.assign') || $this->access->can($context, 'lead.assign')) {
            return;
        }
        if ($type === 'deal' && $this->access->can($context, 'opportunities.edit') && in_array((string) ($context['access_scope'] ?? ''), array('team', 'territory', 'organisation', 'company', 'all'), true)) {
            return;
        }
        throw new \RuntimeException('You do not have permission to assign this record.', 403);
    }

    protected function find(array $spec, string $ref): ?array
    {
        $ref = trim($ref);
        if ($ref === '' || !$this->model->tableExists($spec['table'])) {
            return null;
        }
        $builder = $this->model->db()->table($spec['table']);
        if (ctype_digit($ref)) {
            $row = $builder->where('id', (int) $ref)->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return $this->model->db()->table($spec['table'])->where($spec['no'], $ref)->get()->getRowArray() ?: null;
    }

    protected function writeHistory(array $context, string $type, int $id, int $old, int $new, int $teamId, string $role, string $reason): void
    {
        if (!$this->model->tableExists('sales_assignment_events')) {
            return;
        }
        $this->model->db()->table('sales_assignment_events')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'entity_type' => $type,
            'entity_id' => $id,
            'old_owner_user_id' => $old ?: null,
            'new_owner_user_id' => $new,
            'team_id' => $teamId ?: null,
            'owner_role' => $role,
            'reason' => $reason,
            'changed_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function notify(array $context, int $userId, string $type, string $ref): void
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_notifications')) {
            return;
        }
        $message = ucfirst($type) . ' ' . $ref . ' was assigned to you.';
        try {
            $dup = $this->model->db()->table('sales_notifications')
                ->where('user_id', $userId)->where('type', 'assignment')->where('message', $message)
                ->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            if ($dup > 0) {
                return;
            }
            $this->model->db()->table('sales_notifications')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'user_id' => $userId,
                'type' => 'assignment',
                'title' => 'Work assigned',
                'message' => $message,
                'entity_type' => $type,
                'entity_id' => 0,
                'created_by' => (int) ($context['user_id'] ?? 0),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function isOwnerOrAdmin(array $context): bool
    {
        if (!empty($context['is_admin']) || $this->access->can($context, 'sales.*')) {
            return true;
        }
        $keys = array_map('strtolower', (array) ($context['role_keys'] ?? array()));
        $keys[] = strtolower((string) ($context['role_key'] ?? ''));
        foreach ($keys as $key) {
            if (in_array($key, array('erp_owner', 'owner', 'admin', 'sales_administrator'), true)) {
                return true;
            }
        }
        return false;
    }

    protected function assigneeRow(array $row, int $company): array
    {
        $role = (string) ($row['role'] ?? '');
        $uid = (int) ($row['user_id'] ?? 0);
        return array(
            'user_id' => $uid,
            'name' => (string) ($row['name'] ?? ''),
            'role' => $role,
            'team' => (string) ($row['team'] ?? ''),
            'is_manager' => (bool) preg_match('/manager|head|regional/i', $role),
            'open_leads' => (int) ($row['open_leads'] ?? 0),
            'open_opportunities' => (int) ($row['open_opportunities'] ?? 0),
            'open_deals' => (int) ($row['open_deals'] ?? 0),
            'customers' => $this->countOwned('sales_accounts', $uid, $company),
            'open_tasks' => (int) ($row['open_tasks'] ?? 0),
            'workload' => (string) ($row['workload'] ?? ''),
        );
    }

    protected function displayNames(array $ids): array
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

    protected function countOwned(string $table, int $userId, int $company): int
    {
        if ($userId <= 0 || !$this->model->tableExists($table)) {
            return 0;
        }
        return (int) $this->model->db()->table($table)->where('company_id', $company)->where('owner_user_id', $userId)->countAllResults();
    }
}

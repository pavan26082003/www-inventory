<?php

namespace App\Models\finance;

/**
 * FinanceBudgetControlsModel
 * DB model for Budget & Controls.
 * PHP 7.4.33 compatible.
 */
class FinanceBudgetControlsModel extends FinanceBaseModel
{
    private function tabs()
    {
        return array(
            'allotment' => array(
                'title' => 'Budget Allotment',
                'subtitle' => 'Company-level budget allocation by period, department and budget head.',
                'table' => 'finance_budget_allotments',
                'date' => 'record_date',
                'number' => 'budget_no',
                'amounts' => array('allocated_budget', 'reserved_amount', 'available_budget'),
                'columns' => array(
                    'budget_no' => 'Budget ID',
                    'department' => 'Department',
                    'budget_head' => 'Budget Head',
                    'period_name' => 'Period',
                    'allocated_budget' => 'Allocated Budget',
                    'reserved_amount' => 'Reserved Amount',
                    'available_budget' => 'Available Budget',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Budget ID', 'key' => 'budget_no', 'type' => 'text', 'placeholder' => 'BUD-001'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Budget Head', 'key' => 'budget_head', 'type' => 'text', 'placeholder' => 'Audit & Compliance'),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Period', 'key' => 'period_name', 'type' => 'text', 'placeholder' => 'June 2026'),
                    array('name' => 'Allocated Budget', 'key' => 'allocated_budget', 'type' => 'number', 'placeholder' => '450000'),
                    array('name' => 'Reserved Amount', 'key' => 'reserved_amount', 'type' => 'number', 'placeholder' => '90000'),
                    array('name' => 'Available Budget', 'key' => 'available_budget', 'type' => 'number', 'placeholder' => '360000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Active', 'Approved', 'Review')),
                ),
                'search' => array('budget_no', 'department', 'budget_head', 'period_name', 'status'),
            ),
            'department' => array(
                'title' => 'Department Budgets',
                'subtitle' => 'Department-wise allocated budget, actual spend and remaining balance.',
                'table' => 'finance_budget_departments',
                'date' => 'record_date',
                'number' => 'dept_budget_no',
                'amounts' => array('allocated_budget', 'actual_spend', 'committed_spend', 'remaining_budget'),
                'columns' => array(
                    'dept_budget_no' => 'Budget ID',
                    'department' => 'Department',
                    'budget_head' => 'Budget Head',
                    'budget_owner' => 'Budget Owner',
                    'allocated_budget' => 'Allocated Budget',
                    'actual_spend' => 'Actual Spend',
                    'committed_spend' => 'Committed Spend',
                    'remaining_budget' => 'Remaining Budget',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Budget ID', 'key' => 'dept_budget_no', 'type' => 'text', 'placeholder' => 'DBUD-001'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Budget Head', 'key' => 'budget_head', 'type' => 'text', 'placeholder' => 'Travel Expenses'),
                    array('name' => 'Budget Owner', 'key' => 'budget_owner', 'type' => 'text', 'placeholder' => 'Finance Manager'),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Allocated Budget', 'key' => 'allocated_budget', 'type' => 'number', 'placeholder' => '300000'),
                    array('name' => 'Actual Spend', 'key' => 'actual_spend', 'type' => 'number', 'placeholder' => '180000'),
                    array('name' => 'Committed Spend', 'key' => 'committed_spend', 'type' => 'number', 'placeholder' => '25000'),
                    array('name' => 'Remaining Budget', 'key' => 'remaining_budget', 'type' => 'number', 'placeholder' => '95000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Active', 'Controlled', 'Review', 'Overrun')),
                ),
                'search' => array('dept_budget_no', 'department', 'budget_head', 'budget_owner', 'status'),
            ),
            'actual' => array(
                'title' => 'Budget vs Actual',
                'subtitle' => 'Actual spending comparison against approved budget for control decisions.',
                'table' => 'finance_budget_actuals',
                'date' => 'record_date',
                'number' => 'report_no',
                'amounts' => array('budget_amount', 'actual_amount', 'variance_amount', 'utilization_pct'),
                'columns' => array(
                    'report_no' => 'Report ID',
                    'department' => 'Department',
                    'budget_head' => 'Budget Head',
                    'budget_amount' => 'Budget',
                    'actual_amount' => 'Actual',
                    'variance_amount' => 'Variance',
                    'utilization_pct' => 'Utilization %',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Report ID', 'key' => 'report_no', 'type' => 'text', 'placeholder' => 'BVA-001'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Budget Head', 'key' => 'budget_head', 'type' => 'text', 'placeholder' => 'Marketing Campaign'),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Budget', 'key' => 'budget_amount', 'type' => 'number', 'placeholder' => '400000'),
                    array('name' => 'Actual', 'key' => 'actual_amount', 'type' => 'number', 'placeholder' => '315000'),
                    array('name' => 'Variance', 'key' => 'variance_amount', 'type' => 'number', 'placeholder' => '85000'),
                    array('name' => 'Utilization %', 'key' => 'utilization_pct', 'type' => 'number', 'placeholder' => '78.75'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Controlled', 'Review', 'Overrun')),
                ),
                'search' => array('report_no', 'department', 'budget_head', 'status'),
            ),
            'alerts' => array(
                'title' => 'Budget Overrun Alerts',
                'subtitle' => 'Alerts for departments exceeding threshold or approved budget.',
                'table' => 'finance_budget_alerts',
                'date' => 'record_date',
                'number' => 'alert_no',
                'amounts' => array('threshold_pct', 'overrun_amount'),
                'columns' => array(
                    'alert_no' => 'Alert ID',
                    'department' => 'Department',
                    'budget_head' => 'Budget Head',
                    'threshold_pct' => 'Threshold %',
                    'overrun_amount' => 'Overrun Amount',
                    'severity' => 'Severity',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Alert ID', 'key' => 'alert_no', 'type' => 'text', 'placeholder' => 'ALT-001'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Budget Head', 'key' => 'budget_head', 'type' => 'text', 'placeholder' => 'Repairs & Maintenance'),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Threshold %', 'key' => 'threshold_pct', 'type' => 'number', 'placeholder' => '90'),
                    array('name' => 'Overrun Amount', 'key' => 'overrun_amount', 'type' => 'number', 'placeholder' => '45000'),
                    array('name' => 'Severity', 'key' => 'severity', 'type' => 'select', 'options' => array('Low', 'Medium', 'High', 'Critical')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Pending', 'Review', 'Overrun', 'Controlled')),
                ),
                'search' => array('alert_no', 'department', 'budget_head', 'severity', 'status'),
            ),
            'controls' => array(
                'title' => 'Control Rules',
                'subtitle' => 'Policy controls for approval limits, freeze rules and spend thresholds.',
                'table' => 'finance_budget_controls',
                'date' => 'record_date',
                'number' => 'rule_no',
                'amounts' => array('limit_amount'),
                'columns' => array(
                    'rule_no' => 'Rule ID',
                    'control_name' => 'Control Name',
                    'department' => 'Department',
                    'limit_amount' => 'Limit Amount',
                    'approver_role' => 'Approver Role',
                    'action_name' => 'Action',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Rule ID', 'key' => 'rule_no', 'type' => 'text', 'placeholder' => 'CTRL-001'),
                    array('name' => 'Control Name', 'key' => 'control_name', 'type' => 'text', 'placeholder' => 'Manager Approval Limit'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('All', 'Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Limit Amount', 'key' => 'limit_amount', 'type' => 'number', 'placeholder' => '100000'),
                    array('name' => 'Approver Role', 'key' => 'approver_role', 'type' => 'select', 'options' => array('Finance Manager', 'Department Head', 'CFO', 'Admin')),
                    array('name' => 'Action', 'key' => 'action_name', 'type' => 'select', 'options' => array('Require Approval', 'Block Spend', 'Warn Only', 'Auto Approve')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Active', 'Review', 'Inactive')),
                ),
                'search' => array('rule_no', 'control_name', 'department', 'approver_role', 'action_name', 'status'),
            ),
            'approvals' => array(
                'title' => 'Approval Queue',
                'subtitle' => 'Pending budget requests requiring finance or management approval.',
                'table' => 'finance_budget_approvals',
                'date' => 'record_date',
                'number' => 'request_no',
                'amounts' => array('requested_amount'),
                'columns' => array(
                    'request_no' => 'Request ID',
                    'department' => 'Department',
                    'requested_by' => 'Requested By',
                    'budget_head' => 'Budget Head',
                    'requested_amount' => 'Requested Amount',
                    'approver' => 'Approver',
                    'priority' => 'Priority',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Request ID', 'key' => 'request_no', 'type' => 'text', 'placeholder' => 'REQ-001'),
                    array('name' => 'Department', 'key' => 'department', 'type' => 'select', 'options' => array('Finance', 'Operations', 'Sales', 'HR', 'IT')),
                    array('name' => 'Requested By', 'key' => 'requested_by', 'type' => 'text', 'placeholder' => 'Anika Rao'),
                    array('name' => 'Budget Head', 'key' => 'budget_head', 'type' => 'text', 'placeholder' => 'Software Subscription'),
                    array('name' => 'Record Date', 'key' => 'record_date', 'type' => 'date'),
                    array('name' => 'Requested Amount', 'key' => 'requested_amount', 'type' => 'number', 'placeholder' => '75000'),
                    array('name' => 'Approver', 'key' => 'approver', 'type' => 'text', 'placeholder' => 'CFO'),
                    array('name' => 'Priority', 'key' => 'priority', 'type' => 'select', 'options' => array('Low', 'Normal', 'High', 'Urgent')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Pending', 'Approved', 'Review', 'Rejected')),
                ),
                'search' => array('request_no', 'department', 'requested_by', 'budget_head', 'approver', 'priority', 'status'),
            ),
        );
    }

    public function getPageData($companyId, $filters)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab((string) ($filters['tab'] ?? ''), $tabs);
        $period = $this->normalizePeriod((string) ($filters['period'] ?? 'all'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = (int) ($filters['per_page'] ?? 10);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 10;
        }

        $dateRange = $this->periodToDateRange($period, (string) ($filters['from_date'] ?? ''), (string) ($filters['to_date'] ?? ''));
        $filters['period'] = $period;

        $rows = $this->getRows($companyId, $tab, $filters, $dateRange, $page, $perPage);
        $kpis = $this->getKpis($companyId, $filters, $dateRange);
        $charts = $this->getCharts($companyId, $filters, $dateRange);
        $detail = $this->getKpiDetail($companyId, (string) ($filters['detail_key'] ?? ''), $filters, $dateRange);

        return array(
            'tabs' => $this->publicTabs($tabs),
            'active_tab' => $tab,
            'active_config' => $this->publicTab($tabs[$tab]),
            'companies' => $this->getCompanies(),
            'departments' => $this->getDistinctDepartments($companyId),
            'statuses' => $this->getDistinctStatuses($companyId),
            'filters' => array(
                'company_id' => $companyId,
                'department' => (string) ($filters['department'] ?? 'all'),
                'period' => $period,
                'status' => (string) ($filters['status'] ?? 'all'),
                'from_date' => (string) ($filters['from_date'] ?? ''),
                'to_date' => (string) ($filters['to_date'] ?? ''),
                'search' => (string) ($filters['search'] ?? ''),
                'page' => $page,
                'per_page' => $perPage,
            ),
            'rows' => $rows['rows'],
            'total' => $rows['total'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $perPage > 0 ? (int) ceil($rows['total'] / $perPage) : 1,
            'kpis' => $kpis,
            'charts' => $charts,
            'detail' => $detail,
            'generated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function saveRecord($companyId, $userId, $tab, $payload)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        $db = $this->financeDb();

        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Missing table: ' . $cfg['table']);
        }

        $id = (int) ($payload['id'] ?? 0);
        $data = $this->payloadToRow($cfg, $payload);
        $data['company_id'] = (int) $companyId;
        $data['updated_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $data['updated_at'] = date('Y-m-d H:i:s');

        if (!isset($data['record_date']) || trim((string) $data['record_date']) === '') {
            $data['record_date'] = date('Y-m-d');
        }
        if (!isset($data['department']) || trim((string) $data['department']) === '') {
            $data['department'] = 'Finance';
        }
        if (!isset($data['status']) || trim((string) $data['status']) === '') {
            $data['status'] = 'Draft';
        }

        $this->applyCalculations($tab, $data);

        if ($id > 0) {
            $db->table($cfg['table'])
                ->where('id', $id)
                ->where('company_id', (int) $companyId)
                ->update($data);
            return array('success' => true, 'id' => $id, 'message' => 'Budget & Controls record updated.');
        }

        $data['created_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $data['created_at'] = date('Y-m-d H:i:s');
        $db->table($cfg['table'])->insert($data);
        return array('success' => true, 'id' => (int) $db->insertID(), 'message' => 'Budget & Controls record created.');
    }

    public function deleteRecord($companyId, $tab, $id, $userId)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record id.');
        }
        $db = $this->financeDb();
        $db->table($cfg['table'])
            ->where('id', (int) $id)
            ->where('company_id', (int) $companyId)
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_by_user_id' => (int) $userId > 0 ? (int) $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        return array('success' => true);
    }

    public function duplicateRecord($companyId, $tab, $id, $userId)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        $row = $db->table($cfg['table'])
            ->where('id', (int) $id)
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!is_array($row) || empty($row)) {
            return array('success' => false, 'message' => 'Record not found.');
        }
        unset($row['id']);
        $row[$cfg['number']] = $this->makeCopyNumber((string) ($row[$cfg['number']] ?? 'BC'));
        $row['record_date'] = date('Y-m-d');
        $row['created_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $row['updated_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $row['deleted_at'] = null;
        $db->table($cfg['table'])->insert($row);
        return array('success' => true, 'id' => (int) $db->insertID());
    }

    public function importRecords($companyId, $userId, $tab, $payload)
    {
        $rows = $payload['rows'] ?? array();
        if (!is_array($rows) || empty($rows)) {
            return array('success' => false, 'message' => 'No import rows were received.');
        }
        $count = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['company_id'] = (int) $companyId;
            $res = $this->saveRecord($companyId, $userId, $tab, $row);
            if (!empty($res['success'])) {
                $count++;
            }
        }
        return array('success' => true, 'imported' => $count);
    }

    private function getRows($companyId, $tab, $filters, $dateRange, $page, $perPage)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $totalRow = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COUNT(*) AS total')->get()->getRowArray();
        $total = (int) ($totalRow['total'] ?? 0);
        $offset = ($page - 1) * $perPage;
        $rows = $this->builderFor($cfg, $companyId, $filters, $dateRange, '*')
            ->orderBy($cfg['date'], 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();
        return array('rows' => $rows, 'total' => $total);
    }

    private function getAllRows($tab, $companyId, $filters, $dateRange, $limit = 500)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        return $this->builderFor($cfg, $companyId, $filters, $dateRange, '*')
            ->orderBy($cfg['date'], 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    private function getKpis($companyId, $filters, $dateRange)
    {
        $totalBudget = $this->sumColumn('actual', 'budget_amount', $companyId, $filters, $dateRange);
        if ($totalBudget <= 0) {
            $totalBudget = $this->sumColumn('allotment', 'allocated_budget', $companyId, $filters, $dateRange);
        }
        $actualSpend = $this->sumColumn('actual', 'actual_amount', $companyId, $filters, $dateRange);
        $remaining = $totalBudget - $actualSpend;
        $utilization = $totalBudget > 0 ? ($actualSpend / $totalBudget) * 100 : 0;
        $committed = $this->sumColumn('department', 'committed_spend', $companyId, $filters, $dateRange);
        $pending = $this->countByStatus('approvals', array('Pending', 'Review'), $companyId, $filters, $dateRange);
        $overruns = $this->countByStatus('actual', array('Overrun'), $companyId, $filters, $dateRange) + $this->countByStatus('alerts', array('Overrun'), $companyId, $filters, $dateRange);

        return array(
            array('key' => 'total_budget', 'label' => 'Total Budget', 'value' => $totalBudget, 'format' => 'money', 'icon' => 'wallet-cards', 'color' => 'blue', 'note' => 'Approved budget'),
            array('key' => 'actual_spend', 'label' => 'Actual Spend', 'value' => $actualSpend, 'format' => 'money', 'icon' => 'receipt-indian-rupee', 'color' => $utilization > 90 ? 'orange' : 'green', 'note' => 'Booked actuals'),
            array('key' => 'remaining', 'label' => 'Remaining', 'value' => $remaining, 'format' => 'money', 'icon' => 'piggy-bank', 'color' => $remaining < 0 ? 'red' : 'green', 'note' => $remaining < 0 ? 'Over budget' : 'Available'),
            array('key' => 'utilization', 'label' => 'Utilization', 'value' => $utilization, 'format' => 'percent', 'icon' => 'activity', 'color' => $utilization > 100 ? 'red' : ($utilization > 85 ? 'orange' : 'green'), 'note' => 'Actual / Budget'),
            array('key' => 'committed', 'label' => 'Committed', 'value' => $committed, 'format' => 'money', 'icon' => 'lock-keyhole', 'color' => 'orange', 'note' => 'Reserved spend'),
            array('key' => 'pending_overrun', 'label' => 'Pending / Overrun', 'value' => $pending . ' / ' . $overruns, 'format' => 'text', 'icon' => 'triangle-alert', 'color' => $overruns ? 'red' : 'orange', 'note' => 'Needs finance control'),
        );
    }

    private function getCharts($companyId, $filters, $dateRange)
    {
        return array(
            'department_utilization' => $this->chartDepartmentUtilization($companyId, $filters, $dateRange),
            'budget_actual' => $this->chartBudgetActual($companyId, $filters, $dateRange),
            'alert_severity' => $this->chartAlertSeverity($companyId, $filters, $dateRange),
            'control_summary' => $this->chartControlSummary($companyId, $filters, $dateRange),
        );
    }

    private function getKpiDetail($companyId, $key, $filters, $dateRange)
    {
        if ($key === '') {
            return array('visible' => false);
        }
        if ($key === 'total_budget') {
            return array('visible' => true, 'title' => 'Budget allotment detail', 'columns' => $this->tabs()['allotment']['columns'], 'rows' => $this->getAllRows('allotment', $companyId, $filters, $dateRange, 50));
        }
        if ($key === 'actual_spend' || $key === 'remaining' || $key === 'utilization') {
            return array('visible' => true, 'title' => 'Budget vs actual KPI detail', 'columns' => $this->tabs()['actual']['columns'], 'rows' => $this->getAllRows('actual', $companyId, $filters, $dateRange, 50));
        }
        if ($key === 'committed') {
            return array('visible' => true, 'title' => 'Committed spend detail', 'columns' => $this->tabs()['department']['columns'], 'rows' => $this->getAllRows('department', $companyId, $filters, $dateRange, 50));
        }
        if ($key === 'pending_overrun') {
            return array('visible' => true, 'title' => 'Pending approvals and overrun alerts', 'columns' => array('source' => 'Source', 'record_no' => 'Record ID', 'department' => 'Department', 'budget_head' => 'Budget Head', 'amount' => 'Amount', 'status' => 'Status'), 'rows' => $this->mergedPendingOverrunRows($companyId, $filters, $dateRange));
        }
        return array('visible' => false);
    }

    private function mergedPendingOverrunRows($companyId, $filters, $dateRange)
    {
        $out = array();
        foreach ($this->getAllRows('approvals', $companyId, $filters, $dateRange, 50) as $row) {
            if (!in_array((string) ($row['status'] ?? ''), array('Pending', 'Review'), true)) {
                continue;
            }
            $out[] = array('source' => 'Approval Queue', 'record_no' => (string) ($row['request_no'] ?? ''), 'department' => (string) ($row['department'] ?? ''), 'budget_head' => (string) ($row['budget_head'] ?? ''), 'amount' => $row['requested_amount'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        foreach ($this->getAllRows('alerts', $companyId, $filters, $dateRange, 50) as $row) {
            if (!in_array((string) ($row['status'] ?? ''), array('Overrun', 'Pending', 'Review'), true)) {
                continue;
            }
            $out[] = array('source' => 'Budget Alert', 'record_no' => (string) ($row['alert_no'] ?? ''), 'department' => (string) ($row['department'] ?? ''), 'budget_head' => (string) ($row['budget_head'] ?? ''), 'amount' => $row['overrun_amount'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        return $out;
    }

    private function builderFor($cfg, $companyId, $filters, $dateRange, $select)
    {
        $db = $this->financeDb();
        $builder = $db->table($cfg['table'])->select($select);
        $builder->where('company_id', (int) $companyId)->where('deleted_at', null);

        $department = trim((string) ($filters['department'] ?? 'all'));
        if ($department !== '' && $department !== 'all') {
            $builder->groupStart()->where('department', $department)->orWhere('department', 'All')->groupEnd();
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }

        if (!empty($dateRange['from'])) {
            $builder->where($cfg['date'] . ' >=', $dateRange['from']);
        }
        if (!empty($dateRange['to'])) {
            $builder->where($cfg['date'] . ' <=', $dateRange['to']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            foreach ($cfg['search'] as $idx => $col) {
                if ($idx === 0) {
                    $builder->like($col, $search);
                } else {
                    $builder->orLike($col, $search);
                }
            }
            $builder->groupEnd();
        }
        return $builder;
    }

    private function sumColumn($tab, $column, $companyId, $filters, $dateRange)
    {
        $cfg = $this->tabs()[$tab];
        $row = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COALESCE(SUM(' . $column . '),0) AS total')->get()->getRowArray();
        return $this->num($row['total'] ?? 0);
    }

    private function countByStatus($tab, $statuses, $companyId, $filters, $dateRange)
    {
        $cfg = $this->tabs()[$tab];
        $builder = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COUNT(*) AS total');
        $builder->whereIn('status', $statuses);
        $row = $builder->get()->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    private function chartDepartmentUtilization($companyId, $filters, $dateRange)
    {
        $rows = $this->getAllRows('actual', $companyId, $filters, $dateRange, 1000);
        $groups = array();
        foreach ($rows as $row) {
            $dept = (string) ($row['department'] ?? 'Other');
            if (!isset($groups[$dept])) {
                $groups[$dept] = array('budget' => 0, 'actual' => 0);
            }
            $groups[$dept]['budget'] += $this->num($row['budget_amount'] ?? 0);
            $groups[$dept]['actual'] += $this->num($row['actual_amount'] ?? 0);
        }
        $out = array();
        foreach ($groups as $dept => $item) {
            $pct = $item['budget'] > 0 ? ($item['actual'] / $item['budget']) * 100 : 0;
            $out[] = array('label' => $dept, 'value' => round($pct, 2), 'amount' => $item['actual']);
        }
        return $out;
    }

    private function chartBudgetActual($companyId, $filters, $dateRange)
    {
        $totalBudget = $this->sumColumn('actual', 'budget_amount', $companyId, $filters, $dateRange);
        $totalActual = $this->sumColumn('actual', 'actual_amount', $companyId, $filters, $dateRange);
        $committed = $this->sumColumn('department', 'committed_spend', $companyId, $filters, $dateRange);
        return array(
            array('label' => 'Budget', 'value' => $totalBudget),
            array('label' => 'Actual', 'value' => $totalActual),
            array('label' => 'Committed', 'value' => $committed),
            array('label' => 'Remaining', 'value' => $totalBudget - $totalActual),
        );
    }

    private function chartAlertSeverity($companyId, $filters, $dateRange)
    {
        $rows = $this->getAllRows('alerts', $companyId, $filters, $dateRange, 1000);
        $groups = array();
        foreach ($rows as $row) {
            $key = (string) ($row['severity'] ?? 'Other');
            $groups[$key] = ($groups[$key] ?? 0) + 1;
        }
        return $this->groupsToChart($groups);
    }

    private function chartControlSummary($companyId, $filters, $dateRange)
    {
        $activeRules = $this->countByStatus('controls', array('Active'), $companyId, $filters, $dateRange);
        $pending = $this->countByStatus('approvals', array('Pending', 'Review'), $companyId, $filters, $dateRange);
        $openAlerts = $this->countByStatus('alerts', array('Overrun', 'Pending', 'Review'), $companyId, $filters, $dateRange);
        $overrunAmount = $this->sumColumn('alerts', 'overrun_amount', $companyId, $filters, $dateRange);
        return array(
            array('label' => 'Active control rules', 'value' => $activeRules),
            array('label' => 'Open approval requests', 'value' => $pending),
            array('label' => 'Open budget alerts', 'value' => $openAlerts),
            array('label' => 'Total overrun amount', 'value' => $overrunAmount),
        );
    }

    private function groupsToChart($groups)
    {
        arsort($groups);
        $out = array();
        foreach ($groups as $label => $value) {
            $out[] = array('label' => (string) $label, 'value' => $this->num($value));
        }
        return $out;
    }

    private function payloadToRow($cfg, $payload)
    {
        $data = array();
        $fieldMap = array();
        foreach ($cfg['fields'] as $field) {
            $fieldMap[$field['key']] = $field['key'];
            $fieldMap[$field['name']] = $field['key'];
        }
        foreach ($fieldMap as $inputKey => $columnKey) {
            if (array_key_exists($inputKey, $payload)) {
                $data[$columnKey] = $payload[$inputKey];
            }
        }
        foreach ($cfg['amounts'] as $amountCol) {
            if (array_key_exists($amountCol, $data)) {
                $data[$amountCol] = $this->num($data[$amountCol]);
            }
        }
        return $data;
    }

    private function applyCalculations($tab, &$data)
    {
        if ($tab === 'allotment') {
            $data['available_budget'] = $this->num($data['allocated_budget'] ?? 0) - $this->num($data['reserved_amount'] ?? 0);
        }
        if ($tab === 'department') {
            $data['remaining_budget'] = $this->num($data['allocated_budget'] ?? 0) - $this->num($data['actual_spend'] ?? 0) - $this->num($data['committed_spend'] ?? 0);
            if ($data['remaining_budget'] < 0) {
                $data['status'] = 'Overrun';
            }
        }
        if ($tab === 'actual') {
            $budget = $this->num($data['budget_amount'] ?? 0);
            $actual = $this->num($data['actual_amount'] ?? 0);
            $data['variance_amount'] = $budget - $actual;
            $data['utilization_pct'] = $budget > 0 ? round(($actual / $budget) * 100, 2) : 0;
            if ($actual > $budget) {
                $data['status'] = 'Overrun';
            } elseif ($data['utilization_pct'] > 85) {
                $data['status'] = 'Review';
            } elseif (trim((string) ($data['status'] ?? '')) === '') {
                $data['status'] = 'Controlled';
            }
        }
    }

    private function publicTabs($tabs)
    {
        $out = array();
        foreach ($tabs as $key => $cfg) {
            $out[] = array('key' => $key, 'title' => $cfg['title'], 'subtitle' => $cfg['subtitle']);
        }
        return $out;
    }

    private function publicTab($cfg)
    {
        return array('title' => $cfg['title'], 'subtitle' => $cfg['subtitle'], 'columns' => $cfg['columns'], 'fields' => $cfg['fields'], 'date' => $cfg['date'], 'number' => $cfg['number']);
    }

    private function getCompanies()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }
        return $db->table('finance_companies')->select('id, company_name, company_code')->where('status', 'active')->orderBy('id', 'ASC')->get()->getResultArray();
    }

    private function getDistinctDepartments($companyId)
    {
        $out = array();
        foreach ($this->tabs() as $cfg) {
            $db = $this->financeDb();
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])->select('department')->where('company_id', (int) $companyId)->where('deleted_at', null)->groupBy('department')->get()->getResultArray();
            foreach ($rows as $row) {
                $v = trim((string) ($row['department'] ?? ''));
                if ($v !== '' && $v !== 'All') {
                    $out[$v] = $v;
                }
            }
        }
        return array_values($out);
    }

    private function getDistinctStatuses($companyId)
    {
        $out = array();
        foreach ($this->tabs() as $cfg) {
            $db = $this->financeDb();
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])->select('status')->where('company_id', (int) $companyId)->where('deleted_at', null)->groupBy('status')->get()->getResultArray();
            foreach ($rows as $row) {
                $v = trim((string) ($row['status'] ?? ''));
                if ($v !== '') {
                    $out[$v] = $v;
                }
            }
        }
        return array_values($out);
    }

    private function normalizeTab($tab, $tabs)
    {
        return isset($tabs[$tab]) ? $tab : 'allotment';
    }

    private function normalizePeriod($period)
    {
        $allowed = array('all', 'today', 'week', 'month', 'quarter', 'year', 'custom');
        return in_array($period, $allowed, true) ? $period : 'all';
    }

    private function periodToDateRange($period, $from, $to)
    {
        if ($period === 'all') {
            return array('from' => '', 'to' => '');
        }
        if ($period === 'custom') {
            return array('from' => $this->safeDate($from), 'to' => $this->safeDate($to));
        }
        $today = date('Y-m-d');
        if ($period === 'today') {
            return array('from' => $today, 'to' => $today);
        }
        if ($period === 'week') {
            return array('from' => date('Y-m-d', strtotime($today . ' -6 days')), 'to' => $today);
        }
        if ($period === 'month') {
            return array('from' => date('Y-m-01'), 'to' => date('Y-m-t'));
        }
        if ($period === 'quarter') {
            $m = (int) date('n');
            $qStart = (int) (floor(($m - 1) / 3) * 3 + 1);
            return array('from' => date('Y-') . str_pad((string) $qStart, 2, '0', STR_PAD_LEFT) . '-01', 'to' => date('Y-m-t', strtotime(date('Y-') . str_pad((string) ($qStart + 2), 2, '0', STR_PAD_LEFT) . '-01')));
        }
        return array('from' => date('Y-01-01'), 'to' => date('Y-12-31'));
    }

    private function safeDate($date)
    {
        $date = trim((string) $date);
        if ($date === '') {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    private function num($value)
    {
        return (float) preg_replace('/[^0-9.\-]/', '', (string) $value);
    }

    private function makeCopyNumber($number)
    {
        return substr($number . '-COPY-' . date('His'), 0, 80);
    }
}

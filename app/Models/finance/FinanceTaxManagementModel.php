<?php

namespace App\Models\finance;

use App\Services\finance\FinanceTaxGovtPortalService;

/**
 * FinanceTaxManagementModel
 * DB model for Tax Management records.
 * PHP 7.4.33 compatible.
 */
class FinanceTaxManagementModel extends FinanceBaseModel
{
    private function tabs()
    {
        return array(
            'gstInput' => array(
                'title' => 'GST Input / ITC',
                'subtitle' => 'Purchase-side GST credits, ITC availability and vendor invoice matching.',
                'table' => 'finance_tax_gst_input',
                'date' => 'invoice_date',
                'number' => 'invoice_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array('taxable_value', 'gst_amount'),
                'columns' => array(
                    'gstin' => 'GSTIN',
                    'invoice_no' => 'Invoice No',
                    'vendor_name' => 'Vendor',
                    'invoice_date' => 'Date',
                    'taxable_value' => 'Taxable Value',
                    'gst_rate' => 'GST Rate',
                    'gst_amount' => 'GST Amount',
                    'itc_status' => 'ITC Status',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'GSTIN', 'key' => 'gstin', 'type' => 'text', 'placeholder' => '36APEX9988F1Z3'),
                    array('name' => 'Invoice No', 'key' => 'invoice_no', 'type' => 'text', 'placeholder' => 'PINV-001'),
                    array('name' => 'Vendor', 'key' => 'vendor_name', 'type' => 'text', 'placeholder' => 'Apex Raw Materials'),
                    array('name' => 'Date', 'key' => 'invoice_date', 'type' => 'date'),
                    array('name' => 'Taxable Value', 'key' => 'taxable_value', 'type' => 'number', 'placeholder' => '75000'),
                    array('name' => 'GST Rate', 'key' => 'gst_rate', 'type' => 'select', 'options' => array('0%', '5%', '12%', '18%', '28%')),
                    array('name' => 'GST Amount', 'key' => 'gst_amount', 'type' => 'number', 'placeholder' => '13500'),
                    array('name' => 'ITC Status', 'key' => 'itc_status', 'type' => 'select', 'options' => array('Claimed', 'Available', 'Review', 'Blocked', 'Rejected')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Matched', 'Review', 'Draft', 'Rejected')),
                ),
                'search' => array('gstin', 'invoice_no', 'vendor_name', 'itc_status', 'status'),
                'tax_type_default' => 'GST',
            ),
            'gstOutput' => array(
                'title' => 'GST Output',
                'subtitle' => 'Sales-side GST liability by customer invoice and supply type.',
                'table' => 'finance_tax_gst_output',
                'date' => 'invoice_date',
                'number' => 'invoice_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array('taxable_value', 'gst_amount'),
                'columns' => array(
                    'gstin' => 'GSTIN',
                    'invoice_no' => 'Invoice No',
                    'customer_name' => 'Customer',
                    'invoice_date' => 'Date',
                    'taxable_value' => 'Taxable Value',
                    'gst_rate' => 'GST Rate',
                    'gst_amount' => 'GST Amount',
                    'supply_type' => 'Supply Type',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'GSTIN', 'key' => 'gstin', 'type' => 'text', 'placeholder' => '27ACME1234A1Z5'),
                    array('name' => 'Invoice No', 'key' => 'invoice_no', 'type' => 'text', 'placeholder' => 'SINV-001'),
                    array('name' => 'Customer', 'key' => 'customer_name', 'type' => 'text', 'placeholder' => 'Acme Corporation'),
                    array('name' => 'Date', 'key' => 'invoice_date', 'type' => 'date'),
                    array('name' => 'Taxable Value', 'key' => 'taxable_value', 'type' => 'number', 'placeholder' => '125000'),
                    array('name' => 'GST Rate', 'key' => 'gst_rate', 'type' => 'select', 'options' => array('0%', '5%', '12%', '18%', '28%')),
                    array('name' => 'GST Amount', 'key' => 'gst_amount', 'type' => 'number', 'placeholder' => '22500'),
                    array('name' => 'Supply Type', 'key' => 'supply_type', 'type' => 'select', 'options' => array('B2B', 'B2C', 'Export', 'SEZ', 'RCM')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Matched', 'Pending', 'Draft', 'Cancelled')),
                ),
                'search' => array('gstin', 'invoice_no', 'customer_name', 'supply_type', 'status'),
                'tax_type_default' => 'GST',
            ),
            'filing' => array(
                'title' => 'Tax Filing',
                'subtitle' => 'GST, TDS, TCS and income tax return filing tracker.',
                'table' => 'finance_tax_returns',
                'date' => 'due_date',
                'number' => 'return_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array('payable_amount', 'paid_amount'),
                'columns' => array(
                    'return_no' => 'Return ID',
                    'return_period' => 'Period',
                    'tax_type' => 'Tax Type',
                    'filing_type' => 'Filing Type',
                    'due_date' => 'Due Date',
                    'filed_date' => 'Filed Date',
                    'payable_amount' => 'Payable',
                    'paid_amount' => 'Paid',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Return ID', 'key' => 'return_no', 'type' => 'text', 'placeholder' => 'GSTR3B-2026-06'),
                    array('name' => 'Period', 'key' => 'return_period', 'type' => 'text', 'placeholder' => 'June 2026'),
                    array('name' => 'Tax Type', 'key' => 'tax_type', 'type' => 'select', 'options' => array('GST', 'TDS', 'TCS', 'Income Tax')),
                    array('name' => 'Filing Type', 'key' => 'filing_type', 'type' => 'select', 'options' => array('GSTR-1', 'GSTR-3B', 'TDS Return', 'TCS Return', 'Advance Tax', 'ITR')),
                    array('name' => 'Due Date', 'key' => 'due_date', 'type' => 'date'),
                    array('name' => 'Filed Date', 'key' => 'filed_date', 'type' => 'date'),
                    array('name' => 'Payable', 'key' => 'payable_amount', 'type' => 'number', 'placeholder' => '38000'),
                    array('name' => 'Paid', 'key' => 'paid_amount', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Pending', 'Filed', 'Review', 'Overdue', 'Draft')),
                ),
                'search' => array('return_no', 'return_period', 'tax_type', 'filing_type', 'status'),
            ),
            'tdsTcs' => array(
                'title' => 'TDS / TCS',
                'subtitle' => 'Deduction and collection tax payable with section-wise tracking.',
                'table' => 'finance_tax_tds_tcs',
                'date' => 'due_date',
                'number' => 'record_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array('base_amount', 'tax_amount'),
                'columns' => array(
                    'record_no' => 'Record ID',
                    'period_name' => 'Period',
                    'party_name' => 'Party',
                    'tax_type' => 'Tax Type',
                    'section_code' => 'Section',
                    'base_amount' => 'Base Amount',
                    'tax_rate' => 'Tax Rate',
                    'tax_amount' => 'Tax Amount',
                    'due_date' => 'Due Date',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Record ID', 'key' => 'record_no', 'type' => 'text', 'placeholder' => 'TDSTCS-001'),
                    array('name' => 'Period', 'key' => 'period_name', 'type' => 'text', 'placeholder' => 'June 2026'),
                    array('name' => 'Party', 'key' => 'party_name', 'type' => 'text', 'placeholder' => 'Vendor Services Pvt Ltd'),
                    array('name' => 'Tax Type', 'key' => 'tax_type', 'type' => 'select', 'options' => array('TDS', 'TCS')),
                    array('name' => 'Section', 'key' => 'section_code', 'type' => 'select', 'options' => array('194C', '194J', '194I', '194H', '206C')),
                    array('name' => 'Base Amount', 'key' => 'base_amount', 'type' => 'number', 'placeholder' => '180000'),
                    array('name' => 'Tax Rate', 'key' => 'tax_rate', 'type' => 'select', 'options' => array('1%', '2%', '5%', '10%')),
                    array('name' => 'Tax Amount', 'key' => 'tax_amount', 'type' => 'number', 'placeholder' => '3600'),
                    array('name' => 'Due Date', 'key' => 'due_date', 'type' => 'date'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Payable', 'Paid', 'Pending', 'Review', 'Overdue')),
                ),
                'search' => array('record_no', 'period_name', 'party_name', 'tax_type', 'section_code', 'status'),
            ),
            'payments' => array(
                'title' => 'Tax Payments',
                'subtitle' => 'Challan and bank payment tracking for statutory tax dues.',
                'table' => 'finance_tax_payments',
                'date' => 'payment_date',
                'number' => 'payment_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array('amount'),
                'columns' => array(
                    'payment_no' => 'Payment ID',
                    'tax_type' => 'Tax Type',
                    'payment_date' => 'Payment Date',
                    'period_name' => 'Period',
                    'amount' => 'Amount',
                    'bank_account' => 'Bank Account',
                    'challan_no' => 'Challan No',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Payment ID', 'key' => 'payment_no', 'type' => 'text', 'placeholder' => 'TAXPAY-001'),
                    array('name' => 'Tax Type', 'key' => 'tax_type', 'type' => 'select', 'options' => array('GST', 'TDS', 'TCS', 'Income Tax')),
                    array('name' => 'Payment Date', 'key' => 'payment_date', 'type' => 'date'),
                    array('name' => 'Period', 'key' => 'period_name', 'type' => 'text', 'placeholder' => 'June 2026'),
                    array('name' => 'Amount', 'key' => 'amount', 'type' => 'number', 'placeholder' => '22500'),
                    array('name' => 'Bank Account', 'key' => 'bank_account', 'type' => 'text', 'placeholder' => 'HDFC Current Account'),
                    array('name' => 'Challan No', 'key' => 'challan_no', 'type' => 'text', 'placeholder' => 'GST-CHLN-001'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Paid', 'Pending', 'Failed', 'Reconciled')),
                ),
                'search' => array('payment_no', 'tax_type', 'period_name', 'bank_account', 'challan_no', 'status'),
            ),
            'calendar' => array(
                'title' => 'Compliance Calendar',
                'subtitle' => 'Upcoming filing, payment and statutory compliance tasks.',
                'table' => 'finance_tax_compliance_calendar',
                'date' => 'due_date',
                'number' => 'task_no',
                'tax_type_column' => 'tax_type',
                'amounts' => array(),
                'columns' => array(
                    'task_no' => 'Task ID',
                    'task_name' => 'Compliance Task',
                    'tax_type' => 'Tax Type',
                    'period_name' => 'Period',
                    'due_date' => 'Due Date',
                    'owner_name' => 'Owner',
                    'priority' => 'Priority',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Task ID', 'key' => 'task_no', 'type' => 'text', 'placeholder' => 'TCAL-001'),
                    array('name' => 'Compliance Task', 'key' => 'task_name', 'type' => 'text', 'placeholder' => 'GSTR-1 Filing'),
                    array('name' => 'Tax Type', 'key' => 'tax_type', 'type' => 'select', 'options' => array('GST', 'TDS', 'TCS', 'Income Tax')),
                    array('name' => 'Period', 'key' => 'period_name', 'type' => 'text', 'placeholder' => 'June 2026'),
                    array('name' => 'Due Date', 'key' => 'due_date', 'type' => 'date'),
                    array('name' => 'Owner', 'key' => 'owner_name', 'type' => 'text', 'placeholder' => 'Finance Admin'),
                    array('name' => 'Priority', 'key' => 'priority', 'type' => 'select', 'options' => array('Low', 'Medium', 'High', 'Critical')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Pending', 'Completed', 'Review', 'Overdue')),
                ),
                'search' => array('task_no', 'task_name', 'tax_type', 'period_name', 'owner_name', 'priority', 'status'),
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
        $portalService = new FinanceTaxGovtPortalService();

        return array(
            'tabs' => $this->publicTabs($tabs),
            'active_tab' => $tab,
            'active_config' => $this->publicTab($tabs[$tab]),
            'companies' => $this->getCompanies(),
            'branches' => $this->getBranches($companyId),
            'tax_types' => $this->getDistinctTaxTypes($companyId),
            'statuses' => $this->getDistinctStatuses($companyId),
            'filters' => array(
                'company_id' => $companyId,
                'branch_id' => (int) ($filters['branch_id'] ?? 0),
                'tax_type' => (string) ($filters['tax_type'] ?? 'all'),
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
            'govt_portals' => $portalService->getPortalCatalog(),
            'tab_portal' => $portalService->tabDefaultPortal($tab),
            'govt_filing_enabled' => $portalService->tabSupportsGovtFiling($tab),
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
            return array('success' => false, 'message' => 'Database table does not exist. Run the Tax Management SQL first.');
        }

        $id = (int) ($payload['id'] ?? 0);
        $data = array(
            'company_id' => $companyId,
            'branch_id' => (int) ($payload['branch_id'] ?? 0),
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        foreach ($cfg['fields'] as $field) {
            $key = (string) $field['key'];
            if (array_key_exists($key, $payload)) {
                $value = $payload[$key];
                if (($field['type'] ?? '') === 'number') {
                    $value = is_numeric($value) ? (float) $value : 0;
                } elseif (($field['type'] ?? '') === 'date') {
                    $value = trim((string) $value) !== '' ? (string) $value : null;
                } else {
                    $value = trim((string) $value);
                }
                $data[$key] = $value;
            }
        }

        if (!empty($cfg['tax_type_default']) && empty($data['tax_type'])) {
            $data['tax_type'] = $cfg['tax_type_default'];
        }

        if (empty($data[$cfg['number']])) {
            $data[$cfg['number']] = $this->nextNumber($db, $cfg['table'], $cfg['number'], $tab);
        }

        if ($id > 0) {
            $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update($data);
            return array('success' => true, 'id' => $id, 'tab' => $tab, 'message' => 'Record updated.');
        }

        $data['created_by'] = $userId > 0 ? $userId : null;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['deleted_at'] = null;
        $db->table($cfg['table'])->insert($data);
        return array('success' => true, 'id' => (int) $db->insertID(), 'tab' => $tab, 'message' => 'Record created.');
    }

    public function deleteRecord($companyId, $tab, $id, $userId)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record id.');
        }
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist.');
        }
        $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update(array(
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $userId > 0 ? $userId : null,
        ));
        return array('success' => true, 'id' => $id, 'tab' => $tab);
    }

    public function duplicateRecord($companyId, $tab, $id, $userId)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Invalid record id.');
        }
        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist.');
        }
        $row = $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (!$row) {
            return array('success' => false, 'message' => 'Record was not found.');
        }
        unset($row['id']);
        $row[$cfg['number']] = $this->nextNumber($db, $cfg['table'], $cfg['number'], $tab);
        $row['status'] = 'Draft';
        $row['created_by'] = $userId > 0 ? $userId : null;
        $row['updated_by'] = $userId > 0 ? $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $row['deleted_at'] = null;
        $db->table($cfg['table'])->insert($row);
        return array('success' => true, 'id' => (int) $db->insertID(), 'tab' => $tab);
    }

    public function importRecords($companyId, $userId, $tab, $payload)
    {
        $rows = $payload['rows'] ?? array();
        if (!is_array($rows) || count($rows) === 0) {
            return array('success' => false, 'message' => 'No import rows were received.');
        }
        $count = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['company_id'] = $companyId;
            $row['branch_id'] = $payload['branch_id'] ?? 0;
            $row['id'] = 0;
            $saved = $this->saveRecord($companyId, $userId, $tab, $row);
            if (!empty($saved['success'])) {
                $count++;
            }
        }
        return array('success' => true, 'imported' => $count, 'tab' => $tab);
    }

    private function getRows($companyId, $tab, $filters, $dateRange, $page, $perPage)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array('rows' => array(), 'total' => 0);
        }
        $total = (int) $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true)->countAllResults();
        $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, false);
        $rawRows = $builder->orderBy($cfg['date'], 'DESC')->orderBy('id', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        return array('rows' => $this->formatRows($tab, $rawRows), 'total' => $total);
    }

    private function filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, $forCount)
    {
        $builder = $db->table($cfg['table']);
        if (!$forCount) {
            $builder->select($cfg['table'] . '.*, fb.branch_name');
            if ($db->tableExists('finance_branches')) {
                $builder->join('finance_branches fb', 'fb.id = ' . $cfg['table'] . '.branch_id', 'left');
            }
        }
        $builder->where($cfg['table'] . '.company_id', $companyId);
        $builder->where($cfg['table'] . '.deleted_at IS NULL', null, false);

        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where($cfg['table'] . '.branch_id', $branchId);
        }
        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && strtolower($status) !== 'all') {
            $builder->where($cfg['table'] . '.status', $status);
        }
        $taxType = trim((string) ($filters['tax_type'] ?? 'all'));
        if ($taxType !== '' && strtolower($taxType) !== 'all' && !empty($cfg['tax_type_column'])) {
            $builder->where($cfg['table'] . '.' . $cfg['tax_type_column'], $taxType);
        }
        if (!empty($dateRange['from_date'])) {
            $builder->where($cfg['table'] . '.' . $cfg['date'] . ' >=', $dateRange['from_date']);
        }
        if (!empty($dateRange['to_date'])) {
            $builder->where($cfg['table'] . '.' . $cfg['date'] . ' <=', $dateRange['to_date']);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart();
            foreach ($cfg['search'] as $index => $column) {
                if ($index === 0) {
                    $builder->like($cfg['table'] . '.' . $column, $search);
                } else {
                    $builder->orLike($cfg['table'] . '.' . $column, $search);
                }
            }
            $builder->groupEnd();
        }
        return $builder;
    }

    private function getKpis($companyId, $filters, $dateRange)
    {
        $input = $this->sumTable($companyId, 'gstInput', $filters, $dateRange, array('gst_amount', 'taxable_value'));
        $output = $this->sumTable($companyId, 'gstOutput', $filters, $dateRange, array('gst_amount', 'taxable_value'));
        $tds = $this->sumTable($companyId, 'tdsTcs', $filters, $dateRange, array('tax_amount'));
        $payments = $this->sumTable($companyId, 'payments', $filters, $dateRange, array('amount'));
        $pendingFiling = $this->countStatus($companyId, 'filing', $filters, $dateRange, array('Pending', 'Review', 'Overdue')) + $this->countStatus($companyId, 'calendar', $filters, $dateRange, array('Pending', 'Review', 'Overdue'));
        $overdue = $this->countOverdue($companyId, $filters, $dateRange);
        $netPayable = (float) ($output['gst_amount'] ?? 0) - (float) ($input['gst_amount'] ?? 0);
        if ($netPayable < 0) {
            $netPayable = 0;
        }
        $tdsPayable = $this->sumUnpaidTds($companyId, $filters, $dateRange);

        return array(
            array('key' => 'input_gst', 'label' => 'Input GST / ITC', 'value' => (float) ($input['gst_amount'] ?? 0), 'format' => 'money', 'icon' => 'receipt', 'color' => 'blue', 'note' => 'Eligible credits'),
            array('key' => 'output_gst', 'label' => 'Output GST', 'value' => (float) ($output['gst_amount'] ?? 0), 'format' => 'money', 'icon' => 'file-text', 'color' => 'orange', 'note' => 'Sales liability'),
            array('key' => 'net_gst_payable', 'label' => 'Net GST Payable', 'value' => $netPayable, 'format' => 'money', 'icon' => 'scale', 'color' => 'red', 'note' => 'Output minus input'),
            array('key' => 'tds_tcs_payable', 'label' => 'TDS/TCS Payable', 'value' => $tdsPayable, 'format' => 'money', 'icon' => 'landmark', 'color' => 'blue', 'note' => 'Unpaid deductions'),
            array('key' => 'tax_paid', 'label' => 'Tax Paid', 'value' => (float) ($payments['amount'] ?? 0), 'format' => 'money', 'icon' => 'badge-check', 'color' => 'green', 'note' => 'Challan payments'),
            array('key' => 'pending_filings', 'label' => 'Pending Filings', 'value' => $pendingFiling + $overdue, 'format' => 'number', 'icon' => 'calendar-clock', 'color' => 'red', 'note' => 'Due tasks'),
        );
    }

    private function getCharts($companyId, $filters, $dateRange)
    {
        return array(
            'tax_type_mix' => $this->taxTypeChart($companyId, $filters, $dateRange),
            'status_mix' => $this->statusChart($companyId, $filters, $dateRange),
            'liability_flow' => array(
                array('label' => 'Input GST', 'value' => $this->sumTable($companyId, 'gstInput', $filters, $dateRange, array('gst_amount'))['gst_amount'] ?? 0),
                array('label' => 'Output GST', 'value' => $this->sumTable($companyId, 'gstOutput', $filters, $dateRange, array('gst_amount'))['gst_amount'] ?? 0),
                array('label' => 'TDS/TCS', 'value' => $this->sumTable($companyId, 'tdsTcs', $filters, $dateRange, array('tax_amount'))['tax_amount'] ?? 0),
                array('label' => 'Paid', 'value' => $this->sumTable($companyId, 'payments', $filters, $dateRange, array('amount'))['amount'] ?? 0),
            ),
            'filing_due' => $this->filingDueChart($companyId, $filters, $dateRange),
        );
    }

    private function getKpiDetail($companyId, $detailKey, $filters, $dateRange)
    {
        if ($detailKey === '') {
            return array('visible' => false, 'title' => '', 'rows' => array(), 'columns' => array());
        }
        $map = array(
            'input_gst' => array('tab' => 'gstInput', 'title' => 'Input GST / ITC Detail'),
            'output_gst' => array('tab' => 'gstOutput', 'title' => 'Output GST Detail'),
            'tds_tcs_payable' => array('tab' => 'tdsTcs', 'title' => 'TDS/TCS Payable Detail', 'status_exclude' => 'Paid'),
            'tax_paid' => array('tab' => 'payments', 'title' => 'Tax Paid Detail'),
            'pending_filings' => array('tab' => 'calendar', 'title' => 'Pending Filing / Compliance Detail'),
            'net_gst_payable' => array('tab' => 'gstOutput', 'title' => 'Net GST Payable Source Detail'),
        );
        if (!isset($map[$detailKey])) {
            return array('visible' => false, 'title' => '', 'rows' => array(), 'columns' => array());
        }
        $tabs = $this->tabs();
        $tab = $map[$detailKey]['tab'];
        $localFilters = $filters;
        if ($detailKey === 'pending_filings') {
            $localFilters['status'] = 'all';
        }
        $result = $this->getRows($companyId, $tab, $localFilters, $dateRange, 1, 8);
        $rows = $result['rows'];
        if (!empty($map[$detailKey]['status_exclude'])) {
            $rows = array_values(array_filter($rows, function ($row) use ($map, $detailKey) {
                return strcasecmp((string) ($row['status'] ?? ''), (string) $map[$detailKey]['status_exclude']) !== 0;
            }));
        }
        if ($detailKey === 'pending_filings') {
            $rows = array_values(array_filter($rows, function ($row) {
                return preg_match('/pending|overdue|review/i', (string) ($row['status'] ?? '')) === 1;
            }));
        }
        return array('visible' => true, 'title' => $map[$detailKey]['title'], 'rows' => $rows, 'columns' => $tabs[$tab]['columns']);
    }

    private function sumTable($companyId, $tab, $filters, $dateRange, $sumColumns)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        $out = array();
        foreach ($sumColumns as $column) {
            $out[$column] = 0;
        }
        if (!$db->tableExists($cfg['table'])) {
            return $out;
        }
        $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
        $select = array();
        foreach ($sumColumns as $column) {
            $select[] = 'COALESCE(SUM(' . $column . '),0) AS ' . $column;
        }
        $row = $builder->select(implode(',', $select), false)->get()->getRowArray();
        return is_array($row) ? array_merge($out, $row) : $out;
    }

    private function sumUnpaidTds($companyId, $filters, $dateRange)
    {
        $tabs = $this->tabs();
        $cfg = $tabs['tdsTcs'];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return 0;
        }
        $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
        $builder->where('status !=', 'Paid');
        $row = $builder->select('COALESCE(SUM(tax_amount),0) AS total', false)->get()->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function countStatus($companyId, $tab, $filters, $dateRange, $statuses)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return 0;
        }
        $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
        $builder->whereIn('status', $statuses);
        return (int) $builder->countAllResults();
    }

    private function countOverdue($companyId, $filters, $dateRange)
    {
        $tabs = $this->tabs();
        $db = $this->financeDb();
        $count = 0;
        foreach (array('filing', 'calendar') as $tab) {
            $cfg = $tabs[$tab];
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
            $builder->where($cfg['date'] . ' <', date('Y-m-d'));
            $builder->whereNotIn('status', array('Filed', 'Completed', 'Paid'));
            $count += (int) $builder->countAllResults();
        }
        return $count;
    }

    private function taxTypeChart($companyId, $filters, $dateRange)
    {
        $items = array();
        $tabs = $this->tabs();
        foreach (array('gstInput' => 'GST Input', 'gstOutput' => 'GST Output', 'tdsTcs' => 'TDS/TCS', 'payments' => 'Payments') as $tab => $label) {
            $amountColumn = $tab === 'payments' ? 'amount' : ($tab === 'tdsTcs' ? 'tax_amount' : 'gst_amount');
            $sum = $this->sumTable($companyId, $tab, $filters, $dateRange, array($amountColumn));
            $items[] = array('label' => $label, 'value' => (float) ($sum[$amountColumn] ?? 0));
        }
        return $items;
    }

    private function statusChart($companyId, $filters, $dateRange)
    {
        $tabs = $this->tabs();
        $db = $this->financeDb();
        $mix = array();
        foreach ($tabs as $tab => $cfg) {
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
            $rows = $builder->select('status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray();
            foreach ($rows as $row) {
                $status = (string) ($row['status'] ?? 'Unknown');
                if (!isset($mix[$status])) {
                    $mix[$status] = 0;
                }
                $mix[$status] += (int) ($row['total'] ?? 0);
            }
        }
        $out = array();
        foreach ($mix as $label => $value) {
            $out[] = array('label' => $label, 'value' => $value);
        }
        return $out;
    }

    private function filingDueChart($companyId, $filters, $dateRange)
    {
        $pending = $this->countStatus($companyId, 'calendar', $filters, $dateRange, array('Pending'));
        $review = $this->countStatus($companyId, 'calendar', $filters, $dateRange, array('Review'));
        $overdue = $this->countStatus($companyId, 'calendar', $filters, $dateRange, array('Overdue'));
        $completed = $this->countStatus($companyId, 'calendar', $filters, $dateRange, array('Completed'));
        return array(
            array('label' => 'Pending', 'value' => $pending),
            array('label' => 'Review', 'value' => $review),
            array('label' => 'Overdue', 'value' => $overdue),
            array('label' => 'Completed', 'value' => $completed),
        );
    }

    private function getCompanies()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }
        return $db->table('finance_companies')->select('id, company_name, company_code, status')->where('status', 'active')->orderBy('company_name', 'ASC')->get()->getResultArray();
    }

    private function getBranches($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) {
            return array();
        }
        return $db->table('finance_branches')->select('id, branch_name, branch_code, status')->where('company_id', $companyId)->where('status', 'active')->orderBy('branch_name', 'ASC')->get()->getResultArray();
    }

    private function getDistinctTaxTypes($companyId)
    {
        $set = array('GST' => true, 'TDS' => true, 'TCS' => true, 'Income Tax' => true);
        $tabs = $this->tabs();
        $db = $this->financeDb();
        foreach ($tabs as $cfg) {
            if (empty($cfg['tax_type_column']) || !$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])->select($cfg['tax_type_column'] . ' AS value')->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->groupBy($cfg['tax_type_column'])->get()->getResultArray();
            foreach ($rows as $row) {
                $value = trim((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $set[$value] = true;
                }
            }
        }
        return array_keys($set);
    }

    private function getDistinctStatuses($companyId)
    {
        $set = array();
        $tabs = $this->tabs();
        $db = $this->financeDb();
        foreach ($tabs as $cfg) {
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])->select('status')->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->groupBy('status')->get()->getResultArray();
            foreach ($rows as $row) {
                $value = trim((string) ($row['status'] ?? ''));
                if ($value !== '') {
                    $set[$value] = true;
                }
            }
        }
        return array_keys($set);
    }

    private function formatRows($tab, $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $row['_tab'] = $tab;
            $row['_branch_name'] = $row['branch_name'] ?? '';
            $out[] = $row;
        }
        return $out;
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
        return array(
            'title' => $cfg['title'],
            'subtitle' => $cfg['subtitle'],
            'columns' => $cfg['columns'],
            'fields' => $cfg['fields'],
            'date' => $cfg['date'],
            'number' => $cfg['number'],
        );
    }

    private function normalizeTab($tab, $tabs)
    {
        return isset($tabs[$tab]) ? $tab : 'gstInput';
    }

    private function normalizePeriod($period)
    {
        $allowed = array('all', 'today', 'week', 'month', 'quarter', 'year', 'custom');
        return in_array($period, $allowed, true) ? $period : 'all';
    }

    private function periodToDateRange($period, $fromDate, $toDate)
    {
        $today = date('Y-m-d');
        if ($period === 'today') {
            return array('from_date' => $today, 'to_date' => $today);
        }
        if ($period === 'week') {
            return array('from_date' => date('Y-m-d', strtotime('monday this week')), 'to_date' => date('Y-m-d', strtotime('sunday this week')));
        }
        if ($period === 'month') {
            return array('from_date' => date('Y-m-01'), 'to_date' => date('Y-m-t'));
        }
        if ($period === 'quarter') {
            $month = (int) date('n');
            $quarterStartMonth = 1 + 3 * floor(($month - 1) / 3);
            $from = date('Y-' . str_pad((string) $quarterStartMonth, 2, '0', STR_PAD_LEFT) . '-01');
            $to = date('Y-m-t', strtotime($from . ' +2 months'));
            return array('from_date' => $from, 'to_date' => $to);
        }
        if ($period === 'year') {
            return array('from_date' => date('Y-01-01'), 'to_date' => date('Y-12-31'));
        }
        if ($period === 'custom') {
            return array('from_date' => $this->validDate($fromDate), 'to_date' => $this->validDate($toDate));
        }
        return array('from_date' => '', 'to_date' => '');
    }

    private function validDate($date)
    {
        $date = trim((string) $date);
        if ($date === '') {
            return '';
        }
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    }

    private function nextNumber($db, $table, $column, $tab)
    {
        $prefixes = array('gstInput' => 'PINV', 'gstOutput' => 'SINV', 'filing' => 'TAXRET', 'tdsTcs' => 'TDSTCS', 'payments' => 'TAXPAY', 'calendar' => 'TCAL');
        $prefix = isset($prefixes[$tab]) ? $prefixes[$tab] : 'TAX';
        $row = $db->table($table)->select('COUNT(*) AS c')->get()->getRowArray();
        return $prefix . '-' . str_pad((string) (((int) ($row['c'] ?? 0)) + 1), 3, '0', STR_PAD_LEFT);
    }
}

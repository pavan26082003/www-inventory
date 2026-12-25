<?php

namespace App\Models\finance;

/**
 * FinanceAssetsModel
 * DB model for Assets records.
 * PHP 7.4.33 compatible.
 */
class FinanceAssetsModel extends FinanceBaseModel
{
    private function tabs()
    {
        return array(
            'register' => array(
                'title' => 'Asset Register',
                'subtitle' => 'Complete fixed asset master with purchase cost, current book value, location and status.',
                'table' => 'finance_assets_register',
                'date' => 'purchase_date',
                'number' => 'asset_code',
                'amounts' => array('cost', 'book_value'),
                'columns' => array(
                    'asset_code' => 'Asset ID',
                    'asset_name' => 'Asset Name',
                    'category' => 'Category',
                    'location_name' => 'Location',
                    'purchase_date' => 'Purchase Date',
                    'cost' => 'Cost',
                    'book_value' => 'Book Value',
                    'source_voucher_no' => 'Source Voucher',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Asset ID', 'key' => 'asset_code', 'type' => 'text', 'placeholder' => 'AMS Asset ID'),
                    array('name' => 'Asset Name', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'CNC Machine Line A'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Plant & Machinery', 'IT Equipment', 'Vehicles', 'Furniture', 'Buildings')),
                    array('name' => 'Location', 'key' => 'location_name', 'type' => 'text', 'placeholder' => 'Plant 1'),
                    array('name' => 'Purchase Date', 'key' => 'purchase_date', 'type' => 'date'),
                    array('name' => 'Capitalization Date', 'key' => 'capitalization_date', 'type' => 'date'),
                    array('name' => 'Cost', 'key' => 'cost', 'type' => 'number', 'placeholder' => '850000'),
                    array('name' => 'Book Value', 'key' => 'book_value', 'type' => 'number', 'placeholder' => '720000'),
                    array('name' => 'Depreciation Method', 'key' => 'depreciation_method', 'type' => 'select', 'options' => array('Straight Line', 'Written Down Value', 'Units of Production')),
                    array('name' => 'Source Voucher', 'key' => 'source_voucher_no', 'type' => 'text', 'placeholder' => 'Linked Finance voucher'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Active', 'In Use', 'Maintenance', 'Disposed')),
                ),
                'search' => array('asset_code', 'asset_name', 'category', 'location_name', 'status', 'source_voucher_no', 'ams_asset_id'),
            ),
            'depreciation' => array(
                'title' => 'Depreciation',
                'subtitle' => 'Period-wise depreciation posting against the linked Asset ID.',
                'table' => 'finance_assets_depreciation',
                'date' => 'posting_date',
                'number' => 'dep_no',
                'amounts' => array('depreciation_amount', 'accumulated_depreciation', 'book_value_after_dep'),
                'columns' => array(
                    'dep_no' => 'Dep ID',
                    'ams_asset_id' => 'Asset ID',
                    'asset_name' => 'Asset',
                    'method_name' => 'Method',
                    'period_name' => 'Period',
                    'posting_date' => 'Posting Date',
                    'depreciation_amount' => 'Dep Amount',
                    'accumulated_depreciation' => 'Accumulated',
                    'book_value_after_dep' => 'Book Value After Dep',
                    'voucher_no' => 'Journal',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Dep ID', 'key' => 'dep_no', 'type' => 'text', 'placeholder' => 'DEP-001'),
                    array('name' => 'Asset ID', 'key' => 'ams_asset_id', 'type' => 'text', 'placeholder' => 'AMS Asset ID'),
                    array('name' => 'Asset', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'CNC Machine Line A'),
                    array('name' => 'Method', 'key' => 'method_name', 'type' => 'select', 'options' => array('Straight Line', 'Written Down Value', 'Units of Production')),
                    array('name' => 'Period', 'key' => 'period_name', 'type' => 'text', 'placeholder' => 'Jun 2026'),
                    array('name' => 'Posting Date', 'key' => 'posting_date', 'type' => 'date'),
                    array('name' => 'Dep Amount', 'key' => 'depreciation_amount', 'type' => 'number', 'placeholder' => '18500'),
                    array('name' => 'Accumulated', 'key' => 'accumulated_depreciation', 'type' => 'number', 'placeholder' => '130000'),
                    array('name' => 'Book Value After Dep', 'key' => 'book_value_after_dep', 'type' => 'number', 'placeholder' => '720000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Posted', 'Draft', 'Review')),
                ),
                'search' => array('dep_no', 'asset_name', 'ams_asset_id', 'method_name', 'period_name', 'status', 'voucher_no'),
            ),
            'maintenance' => array(
                'title' => 'Maintenance',
                'subtitle' => 'Asset service tickets, maintenance cost and next service planning.',
                'table' => 'finance_assets_maintenance',
                'date' => 'service_date',
                'number' => 'ticket_no',
                'amounts' => array('maintenance_cost'),
                'columns' => array(
                    'ticket_no' => 'Ticket No',
                    'ams_asset_id' => 'Asset ID',
                    'asset_name' => 'Asset',
                    'service_date' => 'Service Date',
                    'vendor_name' => 'Vendor',
                    'maintenance_cost' => 'Maintenance Cost',
                    'next_service_date' => 'Next Service',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Ticket No', 'key' => 'ticket_no', 'type' => 'text', 'placeholder' => 'AMT-001'),
                    array('name' => 'Asset', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'Delivery Van 01'),
                    array('name' => 'Service Date', 'key' => 'service_date', 'type' => 'date'),
                    array('name' => 'Vendor', 'key' => 'vendor_name', 'type' => 'text', 'placeholder' => 'Prime Service Works'),
                    array('name' => 'Maintenance Cost', 'key' => 'maintenance_cost', 'type' => 'number', 'placeholder' => '14500'),
                    array('name' => 'Next Service', 'key' => 'next_service_date', 'type' => 'date'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Completed', 'Maintenance', 'Scheduled', 'Draft')),
                ),
                'search' => array('ticket_no', 'ams_asset_id', 'asset_name', 'vendor_name', 'status'),
            ),
            'transfers' => array(
                'title' => 'Asset Transfers',
                'subtitle' => 'Track movement of assets between branches, locations and departments.',
                'table' => 'finance_assets_transfers',
                'date' => 'transfer_date',
                'number' => 'transfer_no',
                'amounts' => array(),
                'columns' => array(
                    'transfer_no' => 'Transfer ID',
                    'ams_asset_id' => 'Asset ID',
                    'asset_name' => 'Asset',
                    'from_location' => 'From Location',
                    'to_location' => 'To Location',
                    'transfer_date' => 'Transfer Date',
                    'approved_by' => 'Approved By',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Transfer ID', 'key' => 'transfer_no', 'type' => 'text', 'placeholder' => 'TRF-001'),
                    array('name' => 'Asset', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'Laptop Set Finance Team'),
                    array('name' => 'From Location', 'key' => 'from_location', 'type' => 'text', 'placeholder' => 'Head Office'),
                    array('name' => 'To Location', 'key' => 'to_location', 'type' => 'text', 'placeholder' => 'Hyderabad Branch'),
                    array('name' => 'Transfer Date', 'key' => 'transfer_date', 'type' => 'date'),
                    array('name' => 'Approved By', 'key' => 'approved_by', 'type' => 'text', 'placeholder' => 'Finance Manager'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Transferred', 'Draft', 'Approved')),
                ),
                'search' => array('transfer_no', 'ams_asset_id', 'asset_name', 'from_location', 'to_location', 'approved_by', 'status'),
            ),
            'disposal' => array(
                'title' => 'Disposal',
                'subtitle' => 'Accounting for Asset Management disposals. Gain/Loss = Net proceeds − Net book value.',
                'table' => 'finance_assets_disposals',
                'date' => 'disposal_date',
                'number' => 'disposal_no',
                'amounts' => array('original_cost', 'accumulated_depreciation', 'net_book_value', 'book_value', 'sale_value', 'proceeds', 'disposal_expenses', 'net_proceeds', 'gain_loss'),
                'columns' => array(
                    'disposal_no' => 'Disposal ID',
                    'ams_asset_id' => 'Asset ID',
                    'asset_name' => 'Asset',
                    'category' => 'Category',
                    'disposal_method' => 'Method',
                    'disposal_date' => 'Disposal Date',
                    'original_cost' => 'Original Cost',
                    'accumulated_depreciation' => 'Accum. Dep',
                    'net_book_value' => 'NBV',
                    'sale_value' => 'Proceeds',
                    'gain_loss' => 'Gain/Loss',
                    'voucher_no' => 'Journal',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Disposal ID', 'key' => 'disposal_no', 'type' => 'text', 'placeholder' => 'DSP-001'),
                    array('name' => 'Asset ID', 'key' => 'ams_asset_id', 'type' => 'text', 'placeholder' => 'AMS Asset ID'),
                    array('name' => 'Asset', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'Old Desktop Set'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'text', 'placeholder' => 'IT Equipment'),
                    array('name' => 'Disposal Method', 'key' => 'disposal_method', 'type' => 'select', 'options' => array('Sale', 'Scrap', 'Write-off', 'Donation', 'Return/other')),
                    array('name' => 'Disposal Date', 'key' => 'disposal_date', 'type' => 'date'),
                    array('name' => 'Original Cost', 'key' => 'original_cost', 'type' => 'number', 'placeholder' => '85000'),
                    array('name' => 'Accumulated Depreciation', 'key' => 'accumulated_depreciation', 'type' => 'number', 'placeholder' => '40000'),
                    array('name' => 'Net Book Value', 'key' => 'net_book_value', 'type' => 'number', 'placeholder' => '45000'),
                    array('name' => 'Sale / Proceeds', 'key' => 'sale_value', 'type' => 'number', 'placeholder' => '52000'),
                    array('name' => 'Disposal Expenses', 'key' => 'disposal_expenses', 'type' => 'number', 'placeholder' => '0'),
                    array('name' => 'Buyer / Recipient', 'key' => 'buyer_name', 'type' => 'text', 'placeholder' => 'Buyer name'),
                    array('name' => 'AMS Disposal Ref', 'key' => 'ams_disposal_no', 'type' => 'text', 'placeholder' => 'DSP-...'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Finance Pending', 'Posted', 'Disposed', 'Draft')),
                ),
                'search' => array('disposal_no', 'asset_name', 'ams_asset_id', 'disposal_method', 'status', 'ams_disposal_no', 'voucher_no'),
            ),
            'revenue' => array(
                'title' => 'Revenue Ledger',
                'subtitle' => 'Income generated by company assets through rental, usage, service or sale.',
                'table' => 'finance_assets_revenue',
                'date' => 'revenue_date',
                'number' => 'revenue_no',
                'amounts' => array('gross_revenue', 'direct_cost', 'net_revenue'),
                'columns' => array(
                    'revenue_no' => 'Revenue ID',
                    'revenue_date' => 'Date',
                    'asset_name' => 'Asset',
                    'revenue_source' => 'Revenue Source',
                    'gross_revenue' => 'Gross Revenue',
                    'direct_cost' => 'Direct Cost',
                    'net_revenue' => 'Net Revenue',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Revenue ID', 'key' => 'revenue_no', 'type' => 'text', 'placeholder' => 'REV-001'),
                    array('name' => 'Date', 'key' => 'revenue_date', 'type' => 'date'),
                    array('name' => 'Asset', 'key' => 'asset_name', 'type' => 'text', 'placeholder' => 'CNC Machine Line A'),
                    array('name' => 'Revenue Source', 'key' => 'revenue_source', 'type' => 'select', 'options' => array('Rental Income', 'Usage Income', 'Service Income', 'Sale/Disposal Income')),
                    array('name' => 'Gross Revenue', 'key' => 'gross_revenue', 'type' => 'number', 'placeholder' => '125000'),
                    array('name' => 'Direct Cost', 'key' => 'direct_cost', 'type' => 'number', 'placeholder' => '15000'),
                    array('name' => 'Net Revenue', 'key' => 'net_revenue', 'type' => 'number', 'placeholder' => '110000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Posted', 'Draft', 'Review')),
                ),
                'search' => array('revenue_no', 'asset_name', 'revenue_source', 'status'),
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
        $filters['period_from'] = (string) ($dateRange['from'] ?? '');
        $filters['period_to'] = (string) ($dateRange['to'] ?? '');

        $rows = $this->getRows($companyId, $tab, $filters, $dateRange, $page, $perPage);
        $kpis = $this->getKpis($companyId, $filters, $dateRange);
        $charts = $this->getCharts($companyId, $filters, $dateRange);
        $detail = $this->getKpiDetail($companyId, (string) ($filters['detail_key'] ?? ''), $filters, $dateRange);
        $life = new \App\Services\finance\FinanceAssetLifecycleService($this->financeDb());
        $annual = $life->annualDisposalReport($companyId, (string) ($filters['fiscal_year'] ?? ''), $filters);

        return array(
            'tabs' => $this->publicTabs($tabs),
            'active_tab' => $tab,
            'active_config' => $this->publicTab($tabs[$tab]),
            'companies' => $this->getCompanies(),
            'branches' => $this->getBranches($companyId),
            'categories' => $this->getDistinctCategories($companyId),
            'statuses' => $this->getDistinctStatuses($companyId),
            'filters' => array(
                'company_id' => $companyId,
                'branch_id' => (int) ($filters['branch_id'] ?? 0),
                'category' => (string) ($filters['category'] ?? 'all'),
                'period' => $period,
                'status' => (string) ($filters['status'] ?? 'all'),
                'from_date' => (string) ($filters['from_date'] ?? ''),
                'to_date' => (string) ($filters['to_date'] ?? ''),
                'search' => (string) ($filters['search'] ?? ''),
                'fiscal_year' => (string) ($annual['fiscal_year'] ?? ($filters['fiscal_year'] ?? '')),
                'page' => $page,
                'per_page' => $perPage,
            ),
            'fiscal_years' => $life->fiscalYearOptions(),
            'rows' => $rows['rows'],
            'total' => $rows['total'],
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $perPage > 0 ? (int) ceil($rows['total'] / $perPage) : 1,
            'kpis' => $kpis,
            'charts' => $charts,
            'detail' => $detail,
            'annual_disposals' => $annual,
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
        $data['branch_id'] = (int) ($payload['branch_id'] ?? 0) > 0 ? (int) $payload['branch_id'] : null;
        $data['updated_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $data['updated_at'] = date('Y-m-d H:i:s');
        $life = new \App\Services\finance\FinanceAssetLifecycleService($db);
        $existing = null;
        if ($id > 0) {
            $existing = $db->table($cfg['table'])->where('id', $id)->where('company_id', (int) $companyId)->get()->getRowArray();
        }

        if ($tab === 'revenue') {
            $data['net_revenue'] = $this->num($data['gross_revenue'] ?? 0) - $this->num($data['direct_cost'] ?? 0);
        }
        if ($tab === 'register') {
            if (empty($data['ams_asset_id']) && !empty($data['asset_code'])) {
                $data['ams_asset_id'] = $data['asset_code'];
            }
        }
        if ($tab === 'depreciation') {
            $amsId = trim((string) ($data['ams_asset_id'] ?? ($payload['ams_asset_id'] ?? '')));
            if ($amsId === '' && is_array($existing)) {
                $amsId = trim((string) ($existing['ams_asset_id'] ?? ''));
            }
            if ($amsId !== '') {
                $data['ams_asset_id'] = $amsId;
                $register = $life->findRegisterByAmsAsset((int) $companyId, $amsId);
                if ($register) {
                    $data['register_id'] = (int) $register['id'];
                    if (empty($data['asset_name'])) {
                        $data['asset_name'] = (string) ($register['asset_name'] ?? '');
                    }
                    if (empty($data['method_name']) && !empty($register['depreciation_method'])) {
                        $data['method_name'] = (string) $register['depreciation_method'];
                    }
                }
            }
        }
        if ($tab === 'disposal') {
            foreach (array('ams_disposal_id', 'ams_disposal_no', 'register_id', 'proceeds', 'net_proceeds', 'buyer_name', 'erp_request_id', 'finance_request_id') as $extraKey) {
                if (array_key_exists($extraKey, $payload) && !array_key_exists($extraKey, $data)) {
                    $data[$extraKey] = $payload[$extraKey];
                }
            }
            $amsId = trim((string) ($data['ams_asset_id'] ?? ($payload['ams_asset_id'] ?? '')));
            $register = $amsId !== '' ? $life->findRegisterByAmsAsset((int) $companyId, $amsId) : array();
            if ($register) {
                $data['register_id'] = (int) $register['id'];
                $data['ams_asset_id'] = (string) ($register['ams_asset_id'] ?? $register['asset_code'] ?? $amsId);
                if (empty($data['asset_name'])) {
                    $data['asset_name'] = (string) ($register['asset_name'] ?? '');
                }
                if (empty($data['category'])) {
                    $data['category'] = (string) ($register['category'] ?? '');
                }
                if (!isset($data['original_cost']) || $this->num($data['original_cost'] ?? 0) <= 0) {
                    $data['original_cost'] = $this->num($register['cost'] ?? 0);
                }
                if (!isset($data['net_book_value']) || $this->num($data['net_book_value'] ?? 0) <= 0) {
                    $data['net_book_value'] = $this->num($register['book_value'] ?? 0);
                }
            }
            if (isset($data['sale_value'])) {
                $data['proceeds'] = $this->num($data['sale_value']);
            } elseif (isset($payload['sale_value']) && !isset($data['proceeds'])) {
                $data['proceeds'] = $this->num($payload['sale_value']);
            }
            $data = $life->hydrateDisposalAccounting($data, $register ?: array());
            $wanted = strtolower(trim((string) ($data['status'] ?? '')));
            $amsDisposalId = (int) ($data['ams_disposal_id'] ?? ($payload['ams_disposal_id'] ?? (is_array($existing) ? ($existing['ams_disposal_id'] ?? 0) : 0)));
            if (in_array($wanted, array('disposed', 'posted', 'approved'), true) && $amsDisposalId <= 0 && $id <= 0) {
                $data['status'] = 'Draft';
            }
            $existingStatus = strtolower((string) (is_array($existing) ? ($existing['status'] ?? '') : ''));
            if (is_array($existing) && in_array($existingStatus, array('posted', 'disposed'), true)) {
                foreach (array('original_cost', 'accumulated_depreciation', 'net_book_value', 'book_value', 'sale_value', 'proceeds', 'disposal_expenses', 'net_proceeds', 'gain_loss', 'ams_disposal_id', 'ams_asset_id', 'register_id') as $lockCol) {
                    if (array_key_exists($lockCol, $existing)) {
                        $data[$lockCol] = $existing[$lockCol];
                    }
                }
                $data['status'] = (string) ($existing['status'] ?? 'Posted');
            }
        }

        if (!isset($data['category']) || trim((string) $data['category']) === '') {
            $data['category'] = $this->defaultCategory($tab);
        }
        if (!isset($data['status']) || trim((string) $data['status']) === '') {
            $data['status'] = 'Draft';
        }
        if (!isset($data[$cfg['date']]) || trim((string) $data[$cfg['date']]) === '') {
            $data[$cfg['date']] = date('Y-m-d');
        }

        if ($id > 0) {
            $db->table($cfg['table'])
                ->where('id', $id)
                ->where('company_id', (int) $companyId)
                ->update($data);
            $savedId = $id;
            $message = 'Assets record updated.';
        } else {
            $data['created_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table($cfg['table'])->insert($data);
            $savedId = (int) $db->insertID();
            $message = 'Assets record created.';
        }

        $glResult = $this->triggerSubLedgerPosting(
            (int) $companyId,
            (int) $userId,
            'assets',
            $tab,
            (string) $cfg['table'],
            $savedId
        );

        $savedRow = $db->table($cfg['table'])->where('id', $savedId)->get()->getRowArray();
        $outExtra = array();
        if (is_array($savedRow)) {
            if ($tab === 'depreciation') {
                $life->applyDepreciationToRegister((int) $companyId, $savedRow);
            }
            if ($tab === 'disposal') {
                $glPosted = !empty($glResult['posted']) || (int) ($glResult['voucher_id'] ?? 0) > 0;
                $alreadyPosted = in_array(strtolower((string) ($savedRow['status'] ?? '')), array('posted', 'disposed'), true)
                    && ((int) ($savedRow['voucher_id'] ?? 0) > 0 || $glPosted);
                if ($glPosted || $alreadyPosted) {
                    $outExtra = $life->afterDisposalPosted((int) $companyId, array_merge($savedRow, array('id' => $savedId)), is_array($glResult) ? $glResult : array(), $userId);
                }
            }
        }

        $out = array(
            'success' => true,
            'id' => $savedId,
            'message' => $this->appendGlPostingMessage($message, $glResult),
            'gl_posting' => $glResult,
        );
        if (!empty($outExtra)) {
            $out['ams_confirmation'] = $outExtra;
        }

        // Quiet DMS sync for finalized disposal / maintenance packets only.
        $tabKey = strtolower((string) $tab);
        if (in_array($tabKey, array('disposal', 'maintenance'), true)) {
            try {
                $sync = (new \App\Services\Dms\ModuleDmsAutoSync())->syncAssetDocument(array(
                    'id' => $savedId,
                    'asset_id' => $savedId,
                    'brand_id' => (int) $companyId,
                    'company_id' => (int) $companyId,
                    'document_type' => $tabKey === 'disposal' ? 'Asset Disposal' : 'Asset Maintenance',
                    'title' => ($tabKey === 'disposal' ? 'Asset Disposal #' : 'Asset Maintenance #') . $savedId,
                    'html_content' => '<h1>' . htmlspecialchars(ucfirst($tabKey) . ' #' . $savedId, ENT_QUOTES, 'UTF-8') . '</h1>',
                ), (int) $userId);
                if (is_array($sync)) {
                    $out['dms_document_id'] = (int) ($sync['document_id'] ?? 0);
                    $out['dms_sync_status'] = (string) ($sync['sync_status'] ?? ($sync['success'] ? 'synced' : 'failed'));
                }
            } catch (\Throwable $e) {
                log_message('error', 'Finance asset DMS sync skipped: ' . $e->getMessage());
                $out['dms_sync_status'] = 'retry_pending';
            }
        }

        return $out;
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
        $row[$cfg['number']] = $this->makeCopyNumber((string) ($row[$cfg['number']] ?? 'AST'));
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
            $row['branch_id'] = (int) ($payload['branch_id'] ?? 0);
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
        $totalRow = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COUNT(*) AS total')
            ->get()
            ->getRowArray();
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
        $totalCost = $this->sumColumn('register', 'cost', $companyId, $filters, $dateRange);
        $bookValue = $this->sumColumn('register', 'book_value', $companyId, $filters, $dateRange);
        $depAmount = $this->sumColumn('depreciation', 'depreciation_amount', $companyId, $filters, $dateRange);
        $maintenance = $this->sumColumn('maintenance', 'maintenance_cost', $companyId, $filters, $dateRange);
        $grossRevenue = $this->sumColumn('revenue', 'gross_revenue', $companyId, $filters, $dateRange);
        $directCost = $this->sumColumn('revenue', 'direct_cost', $companyId, $filters, $dateRange);
        $saleValue = $this->sumColumn('disposal', 'sale_value', $companyId, $filters, $dateRange);
        $totalRevenue = $grossRevenue + $saleValue;
        $netContribution = $totalRevenue - $directCost - $maintenance - $depAmount;
        $activeAssets = $this->countRegisterAssets($companyId, $filters, $dateRange);
        $life = new \App\Services\finance\FinanceAssetLifecycleService($this->financeDb());
        $annual = $life->annualDisposalReport($companyId, (string) ($filters['fiscal_year'] ?? ''), $filters);

        return array(
            array('key' => 'total_cost', 'label' => 'Total Asset Cost', 'value' => $totalCost, 'format' => 'money', 'icon' => 'factory', 'color' => 'blue', 'note' => 'Purchase cost'),
            array('key' => 'book_value', 'label' => 'Book Value', 'value' => $bookValue, 'format' => 'money', 'icon' => 'landmark', 'color' => 'green', 'note' => 'After depreciation'),
            array('key' => 'total_revenue', 'label' => 'Total Revenue', 'value' => $totalRevenue, 'format' => 'money', 'icon' => 'indian-rupee', 'color' => 'purple', 'note' => 'Revenue + sale value'),
            array('key' => 'net_contribution', 'label' => 'Net Contribution', 'value' => $netContribution, 'format' => 'money', 'icon' => 'trending-up', 'color' => $netContribution >= 0 ? 'green' : 'red', 'note' => 'Revenue minus costs'),
            array('key' => 'depreciation', 'label' => 'Depreciation', 'value' => $depAmount, 'format' => 'money', 'icon' => 'line-chart', 'color' => 'orange', 'note' => 'Selected period'),
            array('key' => 'fy_disposals', 'label' => $annual['fiscal_year'] . ' Disposals', 'value' => $annual['net_gain_loss'], 'format' => 'money', 'icon' => 'recycle', 'color' => $annual['net_gain_loss'] >= 0 ? 'green' : 'red', 'note' => $annual['assets_disposed'] . ' assets · NBV ' . number_format((float) $annual['net_book_value'], 2)),
        );
    }

    private function getCharts($companyId, $filters, $dateRange)
    {
        return array(
            'revenue_source' => $this->chartRevenueSource($companyId, $filters, $dateRange),
            'category_cost' => $this->chartCategoryCost($companyId, $filters, $dateRange),
            'status_mix' => $this->chartStatusMix($companyId, $filters, $dateRange),
            'asset_health' => $this->chartAssetHealth($companyId, $filters, $dateRange),
        );
    }

    private function getKpiDetail($companyId, $key, $filters, $dateRange)
    {
        if ($key === '') {
            return array('visible' => false);
        }

        if ($key === 'total_cost' || $key === 'book_value' || $key === 'active_assets') {
            $rows = $this->getAllRows('register', $companyId, $filters, $dateRange, 50);
            if ($key === 'active_assets') {
                $rows = array_values(array_filter($rows, function ($row) {
                    return in_array((string) ($row['status'] ?? ''), array('Active', 'In Use'), true);
                }));
            }
            return array(
                'visible' => true,
                'title' => $key === 'active_assets' ? 'Active asset detail' : 'Asset register KPI detail',
                'columns' => $this->tabs()['register']['columns'],
                'rows' => $rows,
            );
        }

        if ($key === 'fy_disposals') {
            $life = new \App\Services\finance\FinanceAssetLifecycleService($this->financeDb());
            $annual = $life->annualDisposalReport($companyId, (string) ($filters['fiscal_year'] ?? ''), $filters);
            return array(
                'visible' => true,
                'title' => $annual['fiscal_year'] . ' asset disposals',
                'columns' => $this->tabs()['disposal']['columns'],
                'rows' => array_slice($annual['rows'], 0, 50),
                'summary' => $annual,
            );
        }

        if ($key === 'depreciation') {
            return array(
                'visible' => true,
                'title' => 'Depreciation detail',
                'columns' => $this->tabs()['depreciation']['columns'],
                'rows' => $this->getAllRows('depreciation', $companyId, $filters, $dateRange, 50),
            );
        }

        if ($key === 'total_revenue') {
            return array(
                'visible' => true,
                'title' => 'Revenue detail',
                'columns' => array('source' => 'Source', 'record_no' => 'Record No', 'asset_name' => 'Asset', 'date' => 'Date', 'amount' => 'Amount', 'status' => 'Status'),
                'rows' => $this->mergedRevenueRows($companyId, $filters, $dateRange),
            );
        }

        if ($key === 'net_contribution') {
            return array(
                'visible' => true,
                'title' => 'Net contribution detail',
                'columns' => array('source' => 'Source', 'record_no' => 'Record No', 'asset_name' => 'Asset', 'date' => 'Date', 'amount' => 'Impact Amount', 'status' => 'Status'),
                'rows' => $this->mergedContributionRows($companyId, $filters, $dateRange),
            );
        }

        return array('visible' => false);
    }

    private function mergedRevenueRows($companyId, $filters, $dateRange)
    {
        $out = array();
        foreach ($this->getAllRows('revenue', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => (string) ($row['revenue_source'] ?? 'Revenue'), 'record_no' => (string) ($row['revenue_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['revenue_date'] ?? ''), 'amount' => $row['gross_revenue'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        foreach ($this->getAllRows('disposal', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => 'Sale/Disposal Income', 'record_no' => (string) ($row['disposal_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['disposal_date'] ?? ''), 'amount' => $row['sale_value'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        return $out;
    }

    private function mergedContributionRows($companyId, $filters, $dateRange)
    {
        $out = array();
        foreach ($this->getAllRows('revenue', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => 'Net Revenue', 'record_no' => (string) ($row['revenue_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['revenue_date'] ?? ''), 'amount' => $row['net_revenue'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        foreach ($this->getAllRows('maintenance', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => 'Maintenance Cost', 'record_no' => (string) ($row['ticket_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['service_date'] ?? ''), 'amount' => -1 * $this->num($row['maintenance_cost'] ?? 0), 'status' => (string) ($row['status'] ?? ''));
        }
        foreach ($this->getAllRows('depreciation', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => 'Depreciation', 'record_no' => (string) ($row['dep_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['posting_date'] ?? ''), 'amount' => -1 * $this->num($row['depreciation_amount'] ?? 0), 'status' => (string) ($row['status'] ?? ''));
        }
        foreach ($this->getAllRows('disposal', $companyId, $filters, $dateRange, 50) as $row) {
            $out[] = array('source' => 'Disposal Gain/Loss', 'record_no' => (string) ($row['disposal_no'] ?? ''), 'asset_name' => (string) ($row['asset_name'] ?? ''), 'date' => (string) ($row['disposal_date'] ?? ''), 'amount' => $row['gain_loss'] ?? 0, 'status' => (string) ($row['status'] ?? ''));
        }
        return $out;
    }

    private function builderFor($cfg, $companyId, $filters, $dateRange, $select)
    {
        $db = $this->financeDb();
        $builder = $db->table($cfg['table'])->select($select);
        $builder->where('company_id', (int) $companyId)->where('deleted_at', null);

        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        }

        $category = trim((string) ($filters['category'] ?? 'all'));
        if ($category !== '' && $category !== 'all') {
            $builder->where('category', $category);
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
            $searchCols = $cfg['search'];
            $builder->groupStart();
            foreach ($searchCols as $idx => $col) {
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
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $row = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COALESCE(SUM(' . $column . '),0) AS total')
            ->get()
            ->getRowArray();
        return $this->num($row['total'] ?? 0);
    }

    private function countRegisterAssets($companyId, $filters, $dateRange)
    {
        $tabs = $this->tabs();
        $cfg = $tabs['register'];
        $builder = $this->builderFor($cfg, $companyId, $filters, $dateRange, 'COUNT(*) AS total');
        $builder->whereIn('status', array('Active', 'In Use'));
        $row = $builder->get()->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    private function chartRevenueSource($companyId, $filters, $dateRange)
    {
        $rows = $this->getAllRows('revenue', $companyId, $filters, $dateRange, 1000);
        $groups = array();
        foreach ($rows as $row) {
            $key = (string) ($row['revenue_source'] ?? 'Other');
            $groups[$key] = ($groups[$key] ?? 0) + $this->num($row['gross_revenue'] ?? 0);
        }
        return $this->groupsToChart($groups);
    }

    private function chartCategoryCost($companyId, $filters, $dateRange)
    {
        $rows = $this->getAllRows('register', $companyId, $filters, $dateRange, 1000);
        $groups = array();
        foreach ($rows as $row) {
            $key = (string) ($row['category'] ?? 'Other');
            $groups[$key] = ($groups[$key] ?? 0) + $this->num($row['cost'] ?? 0);
        }
        return $this->groupsToChart($groups);
    }

    private function chartStatusMix($companyId, $filters, $dateRange)
    {
        $groups = array();
        foreach (array_keys($this->tabs()) as $tab) {
            foreach ($this->getAllRows($tab, $companyId, $filters, $dateRange, 1000) as $row) {
                $key = (string) ($row['status'] ?? 'Unknown');
                $groups[$key] = ($groups[$key] ?? 0) + 1;
            }
        }
        return $this->groupsToChart($groups);
    }

    private function chartAssetHealth($companyId, $filters, $dateRange)
    {
        $totalCost = $this->sumColumn('register', 'cost', $companyId, $filters, $dateRange);
        $bookValue = $this->sumColumn('register', 'book_value', $companyId, $filters, $dateRange);
        $depAmount = $this->sumColumn('depreciation', 'depreciation_amount', $companyId, $filters, $dateRange);
        return array(
            array('label' => 'Asset Cost', 'value' => $totalCost),
            array('label' => 'Book Value', 'value' => $bookValue),
            array('label' => 'Depreciation', 'value' => $depAmount),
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
            'amounts' => isset($cfg['amounts']) && is_array($cfg['amounts']) ? $cfg['amounts'] : array(),
        );
    }

    private function getCompanies()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }
        return $db->table('finance_companies')
            ->select('id, company_name, company_code')
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function getBranches($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) {
            return array();
        }
        return $db->table('finance_branches')
            ->select('id, branch_name, branch_code')
            ->where('company_id', (int) $companyId)
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function getDistinctCategories($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_assets_register')) {
            return array('Plant & Machinery', 'IT Equipment', 'Vehicles', 'Furniture', 'Buildings');
        }
        $rows = $db->table('finance_assets_register')
            ->select('category')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->groupBy('category')
            ->orderBy('category', 'ASC')
            ->get()
            ->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $v = trim((string) ($row['category'] ?? ''));
            if ($v !== '') {
                $out[] = $v;
            }
        }
        return empty($out) ? array('Plant & Machinery', 'IT Equipment', 'Vehicles', 'Furniture', 'Buildings') : $out;
    }

    private function getDistinctStatuses($companyId)
    {
        $out = array();
        foreach ($this->tabs() as $cfg) {
            $db = $this->financeDb();
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])
                ->select('status')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->groupBy('status')
                ->get()
                ->getResultArray();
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
        return isset($tabs[$tab]) ? $tab : 'register';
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

    private function defaultCategory($tab)
    {
        if ($tab === 'vehicles') {
            return 'Vehicles';
        }
        return 'Plant & Machinery';
    }

    protected function resolveSubLedgerTableForGl(string $module, string $tab): string
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        return (string) ($tabs[$tab]['table'] ?? '');
    }
}

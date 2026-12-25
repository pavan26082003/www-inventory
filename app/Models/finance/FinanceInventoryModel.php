<?php

namespace App\Models\finance;

/**
 * FinanceInventoryModel
 * DB model for Inventory Finance records.
 * PHP 7.4.33 compatible.
 */
class FinanceInventoryModel extends FinanceBaseModel
{
    private function tabs()
    {
        return array(
            'valuation' => array(
                'title' => 'Stock Valuation',
                'subtitle' => 'Finance value of available stock by item and warehouse.',
                'table' => 'finance_inv_stock_valuations',
                'date' => 'valuation_date',
                'number' => 'item_code',
                'warehouse' => 'warehouse',
                'category' => 'category',
                'amounts' => array('quantity', 'unit_cost', 'stock_value'),
                'columns' => array(
                    'item_code' => 'Item Code',
                    'valuation_date' => 'Date',
                    'item_name' => 'Item Name',
                    'category' => 'Category',
                    'warehouse' => 'Warehouse',
                    'quantity' => 'Quantity',
                    'unit_cost' => 'Unit Cost',
                    'stock_value' => 'Stock Value',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Item Code', 'key' => 'item_code', 'type' => 'text', 'placeholder' => 'ITM-001'),
                    array('name' => 'Date', 'key' => 'valuation_date', 'type' => 'date'),
                    array('name' => 'Item Name', 'key' => 'item_name', 'type' => 'text', 'placeholder' => 'Smart Cooker Model A'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Finished Goods', 'Raw Material', 'Consumable', 'Spare Parts')),
                    array('name' => 'Warehouse', 'key' => 'warehouse', 'type' => 'select', 'options' => array('Main Warehouse', 'Raw Material Store', 'Finished Goods Store', 'Service Stock Room')),
                    array('name' => 'Quantity', 'key' => 'quantity', 'type' => 'number', 'placeholder' => '120'),
                    array('name' => 'Unit Cost', 'key' => 'unit_cost', 'type' => 'number', 'placeholder' => '1800'),
                    array('name' => 'Stock Value', 'key' => 'stock_value', 'type' => 'number', 'placeholder' => '216000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Available', 'Reserved', 'Low Stock', 'Review')),
                ),
                'search' => array('item_code', 'item_name', 'category', 'warehouse', 'status'),
            ),
            'movement' => array(
                'title' => 'Inventory Movement',
                'subtitle' => 'Inbound, outbound and transfer movements with value impact.',
                'table' => 'finance_inv_inventory_movements',
                'date' => 'movement_date',
                'number' => 'movement_no',
                'warehouse' => 'to_warehouse',
                'category' => 'category',
                'amounts' => array('quantity', 'value_amount'),
                'columns' => array(
                    'movement_no' => 'Movement ID',
                    'movement_date' => 'Date',
                    'movement_type' => 'Movement Type',
                    'item_name' => 'Item',
                    'category' => 'Category',
                    'from_warehouse' => 'From Warehouse',
                    'to_warehouse' => 'To Warehouse',
                    'quantity' => 'Quantity',
                    'value_amount' => 'Value',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Movement ID', 'key' => 'movement_no', 'type' => 'text', 'placeholder' => 'MOV-001'),
                    array('name' => 'Date', 'key' => 'movement_date', 'type' => 'date'),
                    array('name' => 'Movement Type', 'key' => 'movement_type', 'type' => 'select', 'options' => array('GRN Inward', 'Sales Issue', 'Transfer', 'Production Issue', 'Return Inward', 'Adjustment')),
                    array('name' => 'Item', 'key' => 'item_name', 'type' => 'text', 'placeholder' => 'Heating Coil'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Finished Goods', 'Raw Material', 'Consumable', 'Spare Parts')),
                    array('name' => 'From Warehouse', 'key' => 'from_warehouse', 'type' => 'select', 'options' => array('Main Warehouse', 'Raw Material Store', 'Finished Goods Store', 'Service Stock Room', 'Vendor')),
                    array('name' => 'To Warehouse', 'key' => 'to_warehouse', 'type' => 'select', 'options' => array('Main Warehouse', 'Raw Material Store', 'Finished Goods Store', 'Service Stock Room', 'Customer')),
                    array('name' => 'Quantity', 'key' => 'quantity', 'type' => 'number', 'placeholder' => '30'),
                    array('name' => 'Value', 'key' => 'value_amount', 'type' => 'number', 'placeholder' => '54000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Posted', 'In Transit', 'Review', 'Cancelled')),
                ),
                'search' => array('movement_no', 'movement_type', 'item_name', 'category', 'from_warehouse', 'to_warehouse', 'status'),
            ),
            'warehouse' => array(
                'title' => 'Warehouse Stock',
                'subtitle' => 'Warehouse-wise available, reserved and finance value balance.',
                'table' => 'finance_inv_warehouse_stock',
                'date' => 'stock_date',
                'number' => 'item_code',
                'warehouse' => 'warehouse',
                'category' => 'category',
                'amounts' => array('available_qty', 'reserved_qty', 'reorder_level', 'stock_value'),
                'columns' => array(
                    'warehouse' => 'Warehouse',
                    'stock_date' => 'Date',
                    'item_code' => 'Item Code',
                    'item_name' => 'Item Name',
                    'category' => 'Category',
                    'available_qty' => 'Available Qty',
                    'reserved_qty' => 'Reserved Qty',
                    'reorder_level' => 'Reorder Level',
                    'stock_value' => 'Stock Value',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Warehouse', 'key' => 'warehouse', 'type' => 'select', 'options' => array('Main Warehouse', 'Raw Material Store', 'Finished Goods Store', 'Service Stock Room')),
                    array('name' => 'Date', 'key' => 'stock_date', 'type' => 'date'),
                    array('name' => 'Item Code', 'key' => 'item_code', 'type' => 'text', 'placeholder' => 'ITM-001'),
                    array('name' => 'Item Name', 'key' => 'item_name', 'type' => 'text', 'placeholder' => 'Smart Cooker Model A'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Finished Goods', 'Raw Material', 'Consumable', 'Spare Parts')),
                    array('name' => 'Available Qty', 'key' => 'available_qty', 'type' => 'number', 'placeholder' => '75'),
                    array('name' => 'Reserved Qty', 'key' => 'reserved_qty', 'type' => 'number', 'placeholder' => '12'),
                    array('name' => 'Reorder Level', 'key' => 'reorder_level', 'type' => 'number', 'placeholder' => '20'),
                    array('name' => 'Stock Value', 'key' => 'stock_value', 'type' => 'number', 'placeholder' => '135000'),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Available', 'Reserved', 'Low Stock', 'Review')),
                ),
                'search' => array('warehouse', 'item_code', 'item_name', 'category', 'status'),
            ),
            'costing' => array(
                'title' => 'Item Costing',
                'subtitle' => 'Material cost, landed cost, average cost and costing method.',
                'table' => 'finance_inv_item_costing',
                'date' => 'costing_date',
                'number' => 'item_code',
                'warehouse' => '',
                'category' => 'category',
                'amounts' => array('material_cost', 'landed_cost', 'average_cost'),
                'columns' => array(
                    'item_code' => 'Item Code',
                    'costing_date' => 'Date',
                    'item_name' => 'Item Name',
                    'category' => 'Category',
                    'material_cost' => 'Material Cost',
                    'landed_cost' => 'Landed Cost',
                    'average_cost' => 'Average Cost',
                    'valuation_method' => 'Valuation Method',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Item Code', 'key' => 'item_code', 'type' => 'text', 'placeholder' => 'ITM-002'),
                    array('name' => 'Date', 'key' => 'costing_date', 'type' => 'date'),
                    array('name' => 'Item Name', 'key' => 'item_name', 'type' => 'text', 'placeholder' => 'Heating Coil'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Finished Goods', 'Raw Material', 'Consumable', 'Spare Parts')),
                    array('name' => 'Material Cost', 'key' => 'material_cost', 'type' => 'number', 'placeholder' => '850'),
                    array('name' => 'Landed Cost', 'key' => 'landed_cost', 'type' => 'number', 'placeholder' => '920'),
                    array('name' => 'Average Cost', 'key' => 'average_cost', 'type' => 'number', 'placeholder' => '910'),
                    array('name' => 'Valuation Method', 'key' => 'valuation_method', 'type' => 'select', 'options' => array('FIFO', 'Weighted Average', 'Standard Cost', 'Moving Average')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Available', 'Review', 'Posted')),
                ),
                'search' => array('item_code', 'item_name', 'category', 'valuation_method', 'status'),
            ),
            'adjustment' => array(
                'title' => 'Inventory Adjustments',
                'subtitle' => 'Physical stock variance, damage, write-off and finance adjustment entries.',
                'table' => 'finance_inv_adjustments',
                'date' => 'adjustment_date',
                'number' => 'adjustment_no',
                'warehouse' => 'warehouse',
                'category' => 'category',
                'amounts' => array('qty_change', 'value_change'),
                'columns' => array(
                    'adjustment_no' => 'Adjustment ID',
                    'adjustment_date' => 'Date',
                    'item_name' => 'Item',
                    'category' => 'Category',
                    'warehouse' => 'Warehouse',
                    'reason' => 'Reason',
                    'qty_change' => 'Qty Change',
                    'value_change' => 'Value Change',
                    'approval_status' => 'Approval Status',
                    'status' => 'Status',
                ),
                'fields' => array(
                    array('name' => 'Adjustment ID', 'key' => 'adjustment_no', 'type' => 'text', 'placeholder' => 'ADJ-001'),
                    array('name' => 'Date', 'key' => 'adjustment_date', 'type' => 'date'),
                    array('name' => 'Item', 'key' => 'item_name', 'type' => 'text', 'placeholder' => 'Packaging Box'),
                    array('name' => 'Category', 'key' => 'category', 'type' => 'select', 'options' => array('Finished Goods', 'Raw Material', 'Consumable', 'Spare Parts')),
                    array('name' => 'Warehouse', 'key' => 'warehouse', 'type' => 'select', 'options' => array('Main Warehouse', 'Raw Material Store', 'Finished Goods Store', 'Service Stock Room')),
                    array('name' => 'Reason', 'key' => 'reason', 'type' => 'select', 'options' => array('Physical Count Variance', 'Damage', 'Expiry', 'Write Off', 'Opening Correction')),
                    array('name' => 'Qty Change', 'key' => 'qty_change', 'type' => 'number', 'placeholder' => '-5'),
                    array('name' => 'Value Change', 'key' => 'value_change', 'type' => 'number', 'placeholder' => '-2500'),
                    array('name' => 'Approval Status', 'key' => 'approval_status', 'type' => 'select', 'options' => array('Draft', 'Approved', 'Posted', 'Review')),
                    array('name' => 'Status', 'key' => 'status', 'type' => 'select', 'options' => array('Posted', 'Review', 'Draft')),
                ),
                'search' => array('adjustment_no', 'item_name', 'category', 'warehouse', 'reason', 'approval_status', 'status'),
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
            'branches' => $this->getBranches($companyId),
            'warehouses' => $this->getDistinctValues($companyId, 'warehouse'),
            'categories' => $this->getDistinctValues($companyId, 'category'),
            'statuses' => $this->getDistinctValues($companyId, 'status'),
            'filters' => array(
                'company_id' => $companyId,
                'branch_id' => (int) ($filters['branch_id'] ?? 0),
                'warehouse' => (string) ($filters['warehouse'] ?? 'all'),
                'category' => (string) ($filters['category'] ?? 'all'),
                'period' => $period,
                'from_date' => $dateRange['from_date'],
                'to_date' => $dateRange['to_date'],
                'status' => (string) ($filters['status'] ?? 'all'),
                'search' => (string) ($filters['search'] ?? ''),
            ),
            'rows' => $rows['rows'],
            'total' => $rows['total'],
            'pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $rows['total'],
                'total_pages' => max(1, (int) ceil($rows['total'] / $perPage)),
            ),
            'kpis' => $kpis,
            'charts' => $charts,
            'detail' => $detail,
            'diagnostics' => $this->diagnostics($companyId),
        );
    }

    public function saveRecord($companyId, $userId, $tab, $payload)
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        $cfg = $tabs[$tab];
        $db = $this->financeDb();

        if (!$db->tableExists($cfg['table'])) {
            return array('success' => false, 'message' => 'Database table does not exist: ' . $cfg['table']);
        }

        $data = $this->payloadToDb($cfg, $payload);
        $id = (int) ($payload['id'] ?? 0);
        $data['company_id'] = $companyId;
        $data['branch_id'] = (int) ($payload['branch_id'] ?? 0);
        if ($data['branch_id'] <= 0) {
            $data['branch_id'] = null;
        }
        $data['updated_by'] = $userId > 0 ? $userId : null;
        $data['updated_at'] = date('Y-m-d H:i:s');

        if (isset($data[$cfg['date']]) && $data[$cfg['date']] === '') {
            $data[$cfg['date']] = date('Y-m-d');
        }
        if (isset($data[$cfg['number']]) && $data[$cfg['number']] === '') {
            $data[$cfg['number']] = $this->nextNumber($db, $cfg['table'], $cfg['number'], $tab);
        }

        $this->applyCompanyStatutoryTaxes($companyId, 'inventory', $tab, $data);
        $this->autoCalculate($tab, $data);

        if ($id > 0) {
            $exists = $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->countAllResults();
            if (!$exists) {
                return array('success' => false, 'message' => 'Record was not found for update.');
            }
            $db->table($cfg['table'])->where('id', $id)->where('company_id', $companyId)->update($data);
            $savedId = $id;
            $message = 'Inventory Finance record updated.';
        } else {
            $data['created_by'] = $userId > 0 ? $userId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table($cfg['table'])->insert($data);
            $savedId = (int) $db->insertID();
            $message = 'Inventory Finance record created.';
        }

        $glResult = $this->triggerSubLedgerPosting(
            $companyId,
            $userId,
            'inventory',
            $tab,
            (string) $cfg['table'],
            $savedId
        );

        return array(
            'success' => true,
            'message' => $this->appendGlPostingMessage($message, $glResult),
            'id' => $savedId,
            'tab' => $tab,
            'gl_posting' => $glResult,
        );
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

        $db->table($cfg['table'])
            ->where('id', $id)
            ->where('company_id', $companyId)
            ->update(array(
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

        $totalBuilder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, true);
        $total = (int) $totalBuilder->countAllResults();

        $builder = $this->filteredBuilder($db, $cfg, $companyId, $filters, $dateRange, false);
        $rawRows = $builder
            ->orderBy($cfg['date'], 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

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

        $warehouse = trim((string) ($filters['warehouse'] ?? 'all'));
        if ($warehouse !== '' && strtolower($warehouse) !== 'all' && !empty($cfg['warehouse'])) {
            $builder->where($cfg['table'] . '.' . $cfg['warehouse'], $warehouse);
        }

        $category = trim((string) ($filters['category'] ?? 'all'));
        if ($category !== '' && strtolower($category) !== 'all' && !empty($cfg['category'])) {
            $builder->where($cfg['table'] . '.' . $cfg['category'], $category);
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
        $valuation = $this->sumTable($companyId, 'valuation', $filters, $dateRange, array('quantity', 'stock_value'));
        $warehouse = $this->sumTable($companyId, 'warehouse', $filters, $dateRange, array('available_qty', 'reserved_qty', 'reorder_level', 'stock_value'));
        $movement = $this->sumTable($companyId, 'movement', $filters, $dateRange, array('quantity', 'value_amount'));
        $adjustment = $this->sumTable($companyId, 'adjustment', $filters, $dateRange, array('qty_change', 'value_change'));

        return array(
            array('key' => 'stock_value', 'label' => 'Stock Value', 'value' => (float) ($valuation['stock_value'] ?? 0), 'format' => 'money', 'icon' => 'boxes', 'color' => 'blue', 'note' => 'Valuation total'),
            array('key' => 'available_qty', 'label' => 'Available Qty', 'value' => (float) ($warehouse['available_qty'] ?? 0), 'format' => 'qty', 'icon' => 'package-check', 'color' => 'green', 'note' => 'Warehouse stock'),
            array('key' => 'reserved_qty', 'label' => 'Reserved Qty', 'value' => (float) ($warehouse['reserved_qty'] ?? 0), 'format' => 'qty', 'icon' => 'archive', 'color' => 'orange', 'note' => 'Reserved units'),
            array('key' => 'movement_value', 'label' => 'Movement Value', 'value' => (float) ($movement['value_amount'] ?? 0), 'format' => 'money', 'icon' => 'truck', 'color' => 'blue', 'note' => 'Stock movement'),
            array('key' => 'low_stock', 'label' => 'Low Stock', 'value' => (int) ($warehouse['low_stock_count'] ?? 0), 'format' => 'number', 'icon' => 'triangle-alert', 'color' => 'red', 'note' => 'Below reorder level'),
            array('key' => 'adjustment_impact', 'label' => 'Adjustment Impact', 'value' => (float) ($adjustment['value_change'] ?? 0), 'format' => 'money', 'icon' => 'sliders-horizontal', 'color' => 'orange', 'note' => 'Variance value'),
        );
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
        $out['low_stock_count'] = 0;

        if (!$db->tableExists($cfg['table'])) {
            return $out;
        }

        $builder = $db->table($cfg['table'])->where('company_id', $companyId)->where('deleted_at IS NULL', null, false);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        }
        $warehouse = trim((string) ($filters['warehouse'] ?? 'all'));
        if ($warehouse !== '' && strtolower($warehouse) !== 'all' && !empty($cfg['warehouse'])) {
            $builder->where($cfg['warehouse'], $warehouse);
        }
        $category = trim((string) ($filters['category'] ?? 'all'));
        if ($category !== '' && strtolower($category) !== 'all' && !empty($cfg['category'])) {
            $builder->where($cfg['category'], $category);
        }
        if (!empty($dateRange['from_date'])) {
            $builder->where($cfg['date'] . ' >=', $dateRange['from_date']);
        }
        if (!empty($dateRange['to_date'])) {
            $builder->where($cfg['date'] . ' <=', $dateRange['to_date']);
        }

        $select = array();
        foreach ($sumColumns as $column) {
            $select[] = 'COALESCE(SUM(' . $column . '),0) AS ' . $column;
        }
        if ($tab === 'warehouse') {
            $select[] = "SUM(CASE WHEN status = 'Low Stock' OR available_qty <= reorder_level THEN 1 ELSE 0 END) AS low_stock_count";
        }
        $row = $builder->select(implode(',', $select), false)->get()->getRowArray();
        return is_array($row) ? array_merge($out, $row) : $out;
    }

    private function getCharts($companyId, $filters, $dateRange)
    {
        return array(
            'category_value' => $this->groupChart($companyId, 'valuation', 'category', 'stock_value', $filters, $dateRange),
            'warehouse_value' => $this->groupChart($companyId, 'valuation', 'warehouse', 'stock_value', $filters, $dateRange),
            'movement_type' => $this->groupChart($companyId, 'movement', 'movement_type', 'value_amount', $filters, $dateRange),
            'status_mix' => $this->statusChart($companyId, $filters, $dateRange),
        );
    }

    private function groupChart($companyId, $tab, $groupColumn, $amountColumn, $filters, $dateRange)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $db = $this->financeDb();
        if (!$db->tableExists($cfg['table'])) {
            return array();
        }
        $builder = $this->baseChartBuilder($db, $cfg, $companyId, $filters, $dateRange);
        $rows = $builder->select($groupColumn . ' AS label, COALESCE(SUM(' . $amountColumn . '),0) AS value', false)
            ->groupBy($groupColumn)
            ->orderBy('value', 'DESC')
            ->limit(10)
            ->get()->getResultArray();
        return is_array($rows) ? $rows : array();
    }

    private function statusChart($companyId, $filters, $dateRange)
    {
        $db = $this->financeDb();
        $totals = array();
        foreach ($this->tabs() as $cfg) {
            if (!$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $this->baseChartBuilder($db, $cfg, $companyId, $filters, $dateRange)
                ->select('status AS label, COUNT(*) AS value', false)
                ->groupBy('status')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $label = (string) ($row['label'] ?? 'Other');
                if (!isset($totals[$label])) {
                    $totals[$label] = 0;
                }
                $totals[$label] += (float) ($row['value'] ?? 0);
            }
        }
        $items = array();
        foreach ($totals as $label => $value) {
            $items[] = array('label' => $label, 'value' => $value);
        }
        usort($items, function ($a, $b) { return $b['value'] <=> $a['value']; });
        return $items;
    }

    private function baseChartBuilder($db, $cfg, $companyId, $filters, $dateRange)
    {
        $builder = $db->table($cfg['table'])->where('company_id', $companyId)->where('deleted_at IS NULL', null, false);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        }
        $warehouse = trim((string) ($filters['warehouse'] ?? 'all'));
        if ($warehouse !== '' && strtolower($warehouse) !== 'all' && !empty($cfg['warehouse'])) {
            $builder->where($cfg['warehouse'], $warehouse);
        }
        $category = trim((string) ($filters['category'] ?? 'all'));
        if ($category !== '' && strtolower($category) !== 'all' && !empty($cfg['category'])) {
            $builder->where($cfg['category'], $category);
        }
        if (!empty($dateRange['from_date'])) {
            $builder->where($cfg['date'] . ' >=', $dateRange['from_date']);
        }
        if (!empty($dateRange['to_date'])) {
            $builder->where($cfg['date'] . ' <=', $dateRange['to_date']);
        }
        return $builder;
    }

    private function getKpiDetail($companyId, $detailKey, $filters, $dateRange)
    {
        $map = array(
            'stock_value' => array('tab' => 'valuation', 'title' => 'Stock Valuation Details'),
            'available_qty' => array('tab' => 'warehouse', 'title' => 'Available Stock Details'),
            'reserved_qty' => array('tab' => 'warehouse', 'title' => 'Reserved Stock Details'),
            'movement_value' => array('tab' => 'movement', 'title' => 'Inventory Movement Details'),
            'low_stock' => array('tab' => 'warehouse', 'title' => 'Low Stock Details'),
            'adjustment_impact' => array('tab' => 'adjustment', 'title' => 'Inventory Adjustment Impact Details'),
        );
        if (!isset($map[$detailKey])) {
            return array('key' => '', 'title' => '', 'rows' => array(), 'columns' => array());
        }
        $detailFilters = $filters;
        $detailFilters['tab'] = $map[$detailKey]['tab'];
        if ($detailKey === 'low_stock') {
            $detailFilters['status'] = 'all';
            $rows = $this->getRows($companyId, 'warehouse', $detailFilters, $dateRange, 1, 100);
            $filtered = array();
            foreach ($rows['rows'] as $row) {
                if ((string) ($row['Status'] ?? '') === 'Low Stock' || (float) ($row['Available Qty'] ?? 0) <= (float) ($row['Reorder Level'] ?? 0)) {
                    $filtered[] = $row;
                }
            }
            $rows['rows'] = $filtered;
        } else {
            $rows = $this->getRows($companyId, $map[$detailKey]['tab'], $detailFilters, $dateRange, 1, 100);
        }
        $tabs = $this->tabs();
        return array(
            'key' => $detailKey,
            'title' => $map[$detailKey]['title'],
            'tab' => $map[$detailKey]['tab'],
            'columns' => array_values($tabs[$map[$detailKey]['tab']]['columns']),
            'rows' => $rows['rows'],
        );
    }

    private function payloadToDb($cfg, $payload)
    {
        $data = array();
        foreach ($cfg['fields'] as $field) {
            $key = $field['key'];
            $label = $field['name'];
            $value = $payload[$key] ?? ($payload[$label] ?? '');
            if ($field['type'] === 'number') {
                $value = $this->money($value);
            } else {
                $value = trim((string) $value);
            }
            $data[$key] = $value;
        }
        if (isset($data['status']) && $data['status'] === '') {
            $data['status'] = 'Draft';
        }
        return $data;
    }

    private function autoCalculate($tab, &$data)
    {
        if ($tab === 'valuation') {
            $data['stock_value'] = isset($data['stock_value']) && (float) $data['stock_value'] != 0 ? (float) $data['stock_value'] : ((float) $data['quantity'] * (float) $data['unit_cost']);
        }
        if ($tab === 'warehouse') {
            if ((float) ($data['available_qty'] ?? 0) <= (float) ($data['reorder_level'] ?? 0) && (float) ($data['reorder_level'] ?? 0) > 0) {
                $data['status'] = 'Low Stock';
            }
        }
    }

    private function formatRows($tab, $rows)
    {
        $tabs = $this->tabs();
        $cfg = $tabs[$tab];
        $out = array();
        foreach ($rows as $row) {
            $item = array(
                'id' => (int) ($row['id'] ?? 0),
                'company_id' => (int) ($row['company_id'] ?? 0),
                'branch_id' => (int) ($row['branch_id'] ?? 0),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
            );
            foreach ($cfg['columns'] as $dbColumn => $label) {
                $value = $row[$dbColumn] ?? '';
                if (in_array($dbColumn, $cfg['amounts'], true)) {
                    $value = (float) $value;
                }
                $item[$label] = $value;
                $item[$dbColumn] = $value;
            }
            $out[] = $item;
        }
        return $out;
    }

    private function publicTabs($tabs)
    {
        $out = array();
        foreach ($tabs as $key => $cfg) {
            $out[$key] = $this->publicTab($cfg);
        }
        return $out;
    }

    private function publicTab($cfg)
    {
        return array(
            'title' => $cfg['title'],
            'subtitle' => $cfg['subtitle'],
            'columns' => array_values($cfg['columns']),
            'fields' => $cfg['fields'],
        );
    }

    private function getCompanies()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }
        $builder = $db->table('finance_companies')->select('id, company_name, company_code, status');
        if ($db->fieldExists('deleted_at', 'finance_companies')) {
            $builder->where('deleted_at IS NULL', null, false);
        }
        if ($db->fieldExists('is_default', 'finance_companies')) {
            $builder->orderBy('is_default', 'DESC');
        }
        return $builder->orderBy('company_name', 'ASC')->get()->getResultArray();
    }

    private function getBranches($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) {
            return array();
        }
        $builder = $db->table('finance_branches')
            ->select('id, branch_name, branch_code, status')
            ->where('company_id', $companyId);
        if ($db->fieldExists('deleted_at', 'finance_branches')) {
            $builder->where('deleted_at IS NULL', null, false);
        }
        return $builder->orderBy('branch_name', 'ASC')->get()->getResultArray();
    }

    private function getDistinctValues($companyId, $type)
    {
        $db = $this->financeDb();
        $values = array();
        foreach ($this->tabs() as $cfg) {
            $column = '';
            if ($type === 'warehouse' && !empty($cfg['warehouse'])) {
                $column = $cfg['warehouse'];
            } elseif ($type === 'category' && !empty($cfg['category'])) {
                $column = $cfg['category'];
            } elseif ($type === 'status') {
                $column = 'status';
            }
            if ($column === '' || !$db->tableExists($cfg['table'])) {
                continue;
            }
            $rows = $db->table($cfg['table'])
                ->select($column . ' AS value')
                ->where('company_id', $companyId)
                ->where('deleted_at IS NULL', null, false)
                ->where($column . ' IS NOT NULL', null, false)
                ->groupBy($column)
                ->orderBy($column, 'ASC')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $value = trim((string) ($row['value'] ?? ''));
                if ($value !== '') {
                    $values[$value] = $value;
                }
            }
        }
        return array_values($values);
    }

    private function periodToDateRange($period, $fromDate, $toDate)
    {
        $today = date('Y-m-d');
        $range = array('from_date' => '', 'to_date' => '');
        if ($period === 'today') {
            $range['from_date'] = $today;
            $range['to_date'] = $today;
        } elseif ($period === 'week') {
            $range['from_date'] = date('Y-m-d', strtotime('monday this week'));
            $range['to_date'] = date('Y-m-d', strtotime('sunday this week'));
        } elseif ($period === 'month') {
            $range['from_date'] = date('Y-m-01');
            $range['to_date'] = date('Y-m-t');
        } elseif ($period === 'year') {
            $range['from_date'] = date('Y-01-01');
            $range['to_date'] = date('Y-12-31');
        } elseif ($period === 'custom') {
            $range['from_date'] = $this->dateOrEmpty($fromDate);
            $range['to_date'] = $this->dateOrEmpty($toDate);
        }
        return $range;
    }

    private function normalizePeriod($period)
    {
        $allowed = array('all', 'today', 'week', 'month', 'year', 'custom');
        return in_array($period, $allowed, true) ? $period : 'all';
    }

    private function normalizeTab($tab, $tabs)
    {
        return isset($tabs[$tab]) ? $tab : 'valuation';
    }

    private function dateOrEmpty($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : '';
    }

    private function money($value)
    {
        return (float) str_replace(array(',', '₹', ' '), '', (string) $value);
    }

    private function nextNumber($db, $table, $numberColumn, $tab)
    {
        $prefixMap = array('valuation' => 'ITM', 'movement' => 'MOV', 'warehouse' => 'STK', 'costing' => 'CST', 'adjustment' => 'ADJ');
        $prefix = $prefixMap[$tab] ?? 'INV';
        $count = (int) $db->table($table)->countAllResults();
        return $prefix . '-' . str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);
    }

    private function diagnostics($companyId)
    {
        $db = $this->financeDb();
        $out = array();
        foreach ($this->tabs() as $key => $cfg) {
            $exists = $db->tableExists($cfg['table']);
            $out[$key] = array('table' => $cfg['table'], 'exists' => $exists ? 1 : 0, 'company_count' => 0, 'all_count' => 0);
            if ($exists) {
                $out[$key]['company_count'] = (int) $db->table($cfg['table'])->where('company_id', $companyId)->where('deleted_at IS NULL', null, false)->countAllResults();
                $out[$key]['all_count'] = (int) $db->table($cfg['table'])->where('deleted_at IS NULL', null, false)->countAllResults();
            }
        }
        return $out;
    }

    protected function resolveSubLedgerTableForGl(string $module, string $tab): string
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        return (string) ($tabs[$tab]['table'] ?? '');
    }
}

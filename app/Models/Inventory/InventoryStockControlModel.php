<?php

namespace App\Models\Inventory;

class InventoryStockControlModel extends InventoryBaseModel
{
    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->ensureAuditDamageColumns();
        $this->ensureDamageRegister();
        $this->ensureOutwardReleaseColumn();
    }

    /**
     * Stock audit lines created before damage capture do not have these columns.
     * CREATE TABLE IF NOT EXISTS does not alter an existing table, and stock
     * posting checks them before it will move quantity.
     */
    protected function ensureAuditDamageColumns(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        $present = array();
        foreach ($this->fetchAll(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventory_stock_audit_lines'"
        ) as $column) {
            $present[(string) ($column['COLUMN_NAME'] ?? '')] = true;
        }
        if (!$present) {
            return;
        }

        $alter = array();
        if (!isset($present['damaged_qty'])) {
            $alter[] = 'ADD COLUMN damaged_qty decimal(18,4) NOT NULL DEFAULT 0 AFTER counted_qty';
        }
        if (!isset($present['damage_placement_confirmed'])) {
            $alter[] = 'ADD COLUMN damage_placement_confirmed tinyint NOT NULL DEFAULT 0 AFTER damaged_qty';
        }
        if (!isset($present['damage_case_id'])) {
            $alter[] = 'ADD COLUMN damage_case_id bigint unsigned DEFAULT NULL AFTER damage_placement_confirmed';
        }
        if ($alter && !$this->db->query('ALTER TABLE inventory_stock_audit_lines ' . implode(', ', $alter))) {
            return;
        }
        $ready = true;
    }

    /** Damage capture writes these tables. Older databases never received the create. */
    protected function ensureDamageRegister(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $cases = $this->db->query(
            "CREATE TABLE IF NOT EXISTS inventory_damage_cases (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                brand_id varchar(80) NOT NULL,
                branch_id varchar(80) NOT NULL,
                warehouse_id bigint unsigned NOT NULL,
                item_id bigint unsigned NOT NULL,
                source_type varchar(40) NOT NULL,
                source_id bigint unsigned NOT NULL DEFAULT 0,
                source_line_id bigint unsigned NOT NULL DEFAULT 0,
                source_balance_id bigint unsigned NOT NULL DEFAULT 0,
                original_location_id bigint unsigned NOT NULL DEFAULT 0,
                current_balance_id bigint unsigned DEFAULT NULL,
                quarantine_balance_id bigint unsigned DEFAULT NULL,
                quarantine_voucher_id bigint unsigned DEFAULT NULL,
                batch_id bigint unsigned NOT NULL DEFAULT 0,
                serial_id bigint unsigned NOT NULL DEFAULT 0,
                quantity decimal(18,4) NOT NULL,
                remaining_qty decimal(18,4) NOT NULL,
                recovered_qty decimal(18,4) NOT NULL DEFAULT 0,
                written_off_qty decimal(18,4) NOT NULL DEFAULT 0,
                active_qty decimal(18,4) DEFAULT NULL,
                repair_pass_qty decimal(18,4) DEFAULT NULL,
                qc_pass_qty decimal(18,4) DEFAULT NULL,
                status varchar(30) NOT NULL DEFAULT 'quarantine',
                revision int unsigned NOT NULL DEFAULT 0,
                capture_key varchar(80) NOT NULL,
                reason varchar(500) NOT NULL,
                task_note varchar(500) DEFAULT NULL,
                claimed_by_user_id bigint unsigned DEFAULT NULL,
                created_by_user_id bigint unsigned DEFAULT NULL,
                created_at datetime NOT NULL,
                updated_at datetime DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_damage_capture (brand_id, branch_id, capture_key),
                KEY idx_damage_source (brand_id, branch_id, source_type, source_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $events = $this->db->query(
            "CREATE TABLE IF NOT EXISTS inventory_damage_events (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                brand_id varchar(80) NOT NULL,
                branch_id varchar(80) NOT NULL,
                damage_id bigint unsigned NOT NULL,
                action varchar(40) NOT NULL,
                quantity decimal(18,4) NOT NULL DEFAULT 0,
                voucher_id bigint unsigned DEFAULT NULL,
                note varchar(500) DEFAULT NULL,
                actor_user_id bigint unsigned DEFAULT NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY (id),
                KEY idx_damage_events (brand_id, branch_id, damage_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        if ($cases && $events) {
            $ready = true;
        }
    }

    /**
     * Manager review stores whether goods stay on site or leave through a gate pass.
     * Older outward tables were created before that column existed, so the review
     * update failed and the page only showed a generic message.
     */
    protected function ensureOutwardReleaseColumn(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $present = array();
        foreach ($this->fetchAll(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventory_outward_issues'"
        ) as $column) {
            $present[(string) ($column['COLUMN_NAME'] ?? '')] = true;
        }
        if (!$present) {
            return;
        }
        if (!isset($present['release_type'])) {
            if (!$this->db->query(
                "ALTER TABLE inventory_outward_issues ADD COLUMN release_type varchar(20) DEFAULT NULL AFTER work_state"
            )) {
                return;
            }
        }
        $ready = true;
    }

    public function getBootstrap(array $context): array
    {
        return array(
            'summary' => $this->getSummary($context),
            'dropdowns' => $this->getDropdowns($context),
            'warehouse_stock' => $this->getWarehouseStockRows($context, array()),
            'stock_ledger' => $this->getStockLedgerRows($context, array()),
            'stock_in' => $this->getStockInRows($context, array()),
            'stock_out' => $this->getStockOutRows($context, array()),
            'stock_transfer' => $this->getStockTransferRows($context, array()),
            'physical_count' => $this->getPhysicalStockCountRows($context, array()),
        );
    }

    public function getSummary(array $context): array
    {
        $balances = $this->tableName('stock_balances');
        $ledger = $this->tableName('stock_ledger');
        $items = $this->tableName('items');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $balanceWhere = array('b.brand_id = ?', "b.status = 'active'");
        $balanceParams = array($brandId);
        $this->appendBranchFilter($balanceWhere, $balanceParams, 'b', $branchId);

        $whereSql = implode(' AND ', $balanceWhere);

        $stockSummary = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS balance_rows,
                COUNT(DISTINCT b.item_id) AS item_count,
                COUNT(DISTINCT b.warehouse_id) AS warehouse_count,
                COALESCE(SUM(b.quantity_on_hand), 0) AS total_on_hand,
                COALESCE(SUM(CASE WHEN loc.is_pickable=1 AND loc.is_quarantine=0 AND loc.is_qc_hold=0 AND loc.is_receiving_staging=0 AND loc.is_outbound_staging=0 AND loc.location_type<>'employee_custody' THEN b.available_quantity ELSE 0 END),0) AS total_available,
                COALESCE(SUM(CASE WHEN loc.is_quarantine=1 THEN b.quantity_on_hand ELSE 0 END),0) AS quarantine_qty,
                COALESCE(SUM(CASE WHEN loc.location_type='repair_hold' THEN b.quantity_on_hand ELSE 0 END),0) AS repair_qty,
                COALESCE(SUM(CASE WHEN loc.is_qc_hold=1 AND loc.location_type<>'repair_hold' AND loc.is_quarantine=0 THEN b.quantity_on_hand ELSE 0 END),0) AS qc_qty,
                COALESCE(SUM(CASE WHEN loc.location_type='employee_custody' THEN b.quantity_on_hand ELSE 0 END),0) AS external_qty,
                COALESCE(SUM(b.reserved_quantity), 0) AS total_reserved,
                COALESCE(SUM(b.total_value), 0) AS total_value,
                COALESCE(SUM(CASE WHEN i.reorder_level > 0 AND b.available_quantity <= i.reorder_level THEN 1 ELSE 0 END), 0) AS low_count,
                COALESCE(SUM(CASE WHEN i.reorder_level > 0 AND b.available_quantity <= (i.reorder_level / 2) THEN 1 WHEN b.available_quantity <= 0 THEN 1 ELSE 0 END), 0) AS critical_count
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
            LEFT JOIN inventory_warehouse_locations loc ON loc.id=b.location_id AND loc.brand_id=b.brand_id
            WHERE {$whereSql}
            ",
            $balanceParams
        );

        $ledgerWhere = array('l.brand_id = ?');
        $ledgerParams = array($brandId);
        $this->appendBranchFilter($ledgerWhere, $ledgerParams, 'l', $branchId);
        $ledgerWhereSql = implode(' AND ', $ledgerWhere);

        $ledgerSummary = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS movement_count,
                COALESCE(SUM(quantity_in), 0) AS total_stock_in,
                COALESCE(SUM(quantity_out), 0) AS total_stock_out,
                COALESCE(SUM(CASE WHEN movement_type IN ('adjustment_in','adjustment_out','physical_count_adjustment') THEN 1 ELSE 0 END), 0) AS adjustment_count,
                COALESCE(SUM(CASE WHEN movement_type IN ('reservation','reservation_release') THEN 1 ELSE 0 END), 0) AS reservation_count
            FROM `{$ledger}` l
            WHERE {$ledgerWhereSql}
            ",
            $ledgerParams
        );

        $health = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS item_count,
                COALESCE(SUM(CASE WHEN available_quantity > 0 THEN 1 ELSE 0 END), 0) AS items_in_stock,
                COALESCE(SUM(CASE WHEN available_quantity <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_count,
                COALESCE(SUM(CASE WHEN available_quantity > 0 AND reorder_level > 0 AND available_quantity <= reorder_level THEN 1 ELSE 0 END), 0) AS low_item_count,
                COALESCE(SUM(CASE WHEN available_quantity > 0 AND (reorder_level <= 0 OR available_quantity > reorder_level) THEN 1 ELSE 0 END), 0) AS healthy_count
            FROM (
                SELECT b.item_id,
                       COALESCE(SUM(CASE WHEN loc.is_pickable=1 AND loc.is_quarantine=0 AND loc.is_qc_hold=0 AND loc.is_receiving_staging=0 AND loc.is_outbound_staging=0 AND loc.location_type<>'employee_custody' THEN b.available_quantity ELSE 0 END),0) AS available_quantity,
                       COALESCE(MAX(i.reorder_level), 0) AS reorder_level
                FROM `{$balances}` b
                INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
                LEFT JOIN inventory_warehouse_locations loc ON loc.id=b.location_id AND loc.brand_id=b.brand_id
                WHERE {$whereSql}
                GROUP BY b.item_id
            ) item_stock
            ",
            $balanceParams
        );

        $trendRows = $this->fetchAll(
            "
            SELECT DATE(l.movement_date) AS movement_day,
                   COALESCE(SUM(l.quantity_in), 0) AS quantity_in,
                   COALESCE(SUM(l.quantity_out), 0) AS quantity_out
            FROM `{$ledger}` l
            WHERE {$ledgerWhereSql}
              AND l.movement_date >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
            GROUP BY DATE(l.movement_date)
            ORDER BY movement_day ASC
            ",
            $ledgerParams
        );
        $trend = array();
        foreach ($trendRows as $trendRow) {
            $trend[] = array(
                'date' => (string) ($trendRow['movement_day'] ?? ''),
                'quantity_in' => $this->toFloat($trendRow['quantity_in'] ?? 0),
                'quantity_out' => $this->toFloat($trendRow['quantity_out'] ?? 0),
            );
        }

        return array(
            'balance_rows' => (int) ($stockSummary['balance_rows'] ?? 0),
            'item_count' => (int) ($stockSummary['item_count'] ?? 0),
            'warehouse_count' => (int) ($stockSummary['warehouse_count'] ?? 0),
            'total_on_hand' => $this->toFloat($stockSummary['total_on_hand'] ?? 0),
            'total_available' => $this->toFloat($stockSummary['total_available'] ?? 0),
            'total_reserved' => $this->toFloat($stockSummary['total_reserved'] ?? 0),
            'quarantine_qty'=>$this->toFloat($stockSummary['quarantine_qty']??0),
            'repair_qty'=>$this->toFloat($stockSummary['repair_qty']??0),
            'qc_qty'=>$this->toFloat($stockSummary['qc_qty']??0),
            'external_qty'=>$this->toFloat($stockSummary['external_qty']??0),
            'total_value' => $this->toFloat($stockSummary['total_value'] ?? 0),
            'low_count' => (int) ($stockSummary['low_count'] ?? 0),
            'critical_count' => (int) ($stockSummary['critical_count'] ?? 0),
            'items_in_stock' => (int) ($health['items_in_stock'] ?? 0),
            'healthy_count' => (int) ($health['healthy_count'] ?? 0),
            'low_item_count' => (int) ($health['low_item_count'] ?? 0),
            'out_of_stock_count' => (int) ($health['out_of_stock_count'] ?? 0),
            'trend' => $trend,
            'movement_count' => (int) ($ledgerSummary['movement_count'] ?? 0),
            'total_stock_in' => $this->toFloat($ledgerSummary['total_stock_in'] ?? 0),
            'total_stock_out' => $this->toFloat($ledgerSummary['total_stock_out'] ?? 0),
            'adjustment_count' => (int) ($ledgerSummary['adjustment_count'] ?? 0),
            'reservation_count' => (int) ($ledgerSummary['reservation_count'] ?? 0),
        );
    }

    public function getDropdowns(array $context): array
    {
        $categories = $this->tableName('categories');
        $items = $this->tableName('items');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $warehouseWhere = array('brand_id = ?', "status = 'active'");
        $warehouseParams = array($brandId);
        $this->appendContextBranchFilter($warehouseWhere, $warehouseParams, '', $context, $branchId);

        $locationWhere = array(
            'brand_id = ?',
            "status = 'active'",
            'COALESCE(is_stock_holding, 1) = 1',
            'COALESCE(is_quarantine, 0) = 0',
            'COALESCE(is_qc_hold, 0) = 0',
            'COALESCE(is_receiving_staging, 0) = 0',
            'COALESCE(is_outbound_staging, 0) = 0',
            "LOWER(COALESCE(location_type, '')) NOT IN ('receiving_staging', 'outbound_staging', 'staging', 'quarantine', 'qc_hold', 'repair_hold', 'employee_custody')",
        );
        $locationParams = array($brandId);
        $this->appendContextBranchFilter($locationWhere, $locationParams, '', $context, $branchId);

        return array(
            'categories' => $this->fetchAll(
                "SELECT id, category_code, category_name FROM `{$categories}` WHERE brand_id = ? AND status = 'active' ORDER BY sort_order ASC, category_name ASC",
                array($brandId)
            ),
            'items' => $this->fetchAll(
                "SELECT i.id, i.item_code, i.sku, i.item_name, i.unit_id, i.standard_cost, i.item_type, i.is_stockable,
                        i.batch_tracking_enabled, i.serial_tracking_enabled, i.expiry_tracking_enabled,
                        COALESCE(u.unit_short_name, u.unit_name, '') AS unit_short_name,
                        COALESCE(u.unit_name, '') AS unit_name
                 FROM `{$items}` i
                 LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
                 WHERE i.brand_id = ?
                   AND i.status = 'active'
                   AND COALESCE(i.is_stockable, 1) = 1
                   AND i.item_type != 'service_item'
                 ORDER BY i.item_name ASC
                 LIMIT 5000",
                array($brandId)
            ),
            'warehouses' => $this->fetchAll(
                "SELECT id, warehouse_code, warehouse_name, warehouse_type FROM `{$warehouses}` WHERE " . implode(' AND ', $warehouseWhere) . " ORDER BY is_default DESC, warehouse_name ASC",
                $warehouseParams
            ),
            'locations' => $this->fetchAll(
                "SELECT id, warehouse_id, location_code, location_name, location_type, zone_name, rack_name, bin_name,
                        is_stock_holding, is_quarantine, is_qc_hold, is_receiving_staging, is_outbound_staging
                 FROM `{$locations}`
                 WHERE " . implode(' AND ', $locationWhere) . "
                 ORDER BY warehouse_id ASC, location_type ASC, location_name ASC",
                $locationParams
            ),
            'movement_types' => $this->movementTypes(),
            'stock_statuses' => array(
                array('key' => 'healthy', 'label' => 'Healthy'),
                array('key' => 'low', 'label' => 'Low'),
                array('key' => 'critical', 'label' => 'Critical'),
            ),
        );
    }

    public function getWarehouseStockRows(array $context, array $filters = array()): array
    {
        $balances = $this->tableName('stock_balances');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('b.brand_id = ?', "b.status = 'active'");
        $params = array($brandId);
        $this->appendBranchFilter($where, $params, 'b', $branchId);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 'b.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'b.item_id = ?';
            $params[] = $itemId;
        }

        $locationId = (int) ($filters['location_id'] ?? 0);
        if ($locationId > 0) {
            $where[] = 'b.location_id = ?';
            $params[] = $locationId;
        }

        if (!empty($filters['postable_only'])) {
            $where[] = "l.status = 'active'";
            $where[] = 'COALESCE(l.is_stock_holding, 1) = 1';
            $where[] = 'COALESCE(l.is_quarantine, 0) = 0';
            $where[] = 'COALESCE(l.is_qc_hold, 0) = 0';
            $where[] = 'COALESCE(l.is_receiving_staging, 0) = 0';
            $where[] = 'COALESCE(l.is_outbound_staging, 0) = 0';
            $where[] = "LOWER(COALESCE(l.location_type, '')) NOT IN ('receiving_staging','outbound_staging','staging','quarantine','qc_hold','repair_hold','employee_custody')";
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ? OR l.location_name LIKE ? OR l.location_code LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $sql = "
            SELECT
                b.id,
                b.brand_id,
                b.branch_id,
                b.warehouse_id,
                b.location_id,
                b.item_id,
                b.batch_id,
                b.serial_id,
                b.quantity_on_hand,
                b.reserved_quantity,
                b.available_quantity,
                b.average_cost,
                b.total_value,
                b.last_movement_at,
                b.status,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.category_id,
                i.reorder_level,
                i.batch_tracking_enabled,
                i.serial_tracking_enabled,
                i.expiry_tracking_enabled,
                i.warranty_tracking_enabled,
                i.valuation_method,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                l.location_code,
                l.location_name,
                l.location_type,
                l.zone_name,
                l.rack_name,
                l.bin_name
            FROM `{$balances}` b
            INNER JOIN `{$items}` i ON i.id = b.item_id AND i.brand_id = b.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = b.warehouse_id AND w.brand_id = b.brand_id
            LEFT JOIN `{$locations}` l ON l.id = b.location_id AND l.brand_id = b.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY b.last_movement_at DESC, i.item_name ASC, b.id DESC
            LIMIT 1000
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $mapped[] = $this->mapStockBalanceRow($row);
        }

        return array(
            'rows' => $mapped,
            'summary' => $this->buildWarehouseRowsSummary($mapped),
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    public function getStockLedgerRows(array $context, array $filters = array()): array
    {
        $ledger = $this->tableName('stock_ledger');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $vouchers = $this->tableName('stock_vouchers');
        $batches = $this->tableName('batches');
        $serials = $this->tableName('serials');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('l.brand_id = ?');
        $params = array($brandId);
        $this->appendContextBranchFilter($where, $params, 'l', $context, $branchId, $filters);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = 'l.warehouse_id = ?';
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'l.item_id = ?';
            $params[] = $itemId;
        }

        $locationId = (int) ($filters['location_id'] ?? 0);
        if ($locationId > 0) {
            $where[] = 'l.location_id = ?';
            $params[] = $locationId;
        }

        $movementType = trim((string) ($filters['movement_type'] ?? ''));
        if ($movementType !== '' && $movementType !== 'all') {
            $where[] = 'l.movement_type = ?';
            $params[] = $movementType;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ? OR l.reference_type LIKE ? OR sv.voucher_no LIKE ? OR l.remarks LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'DATE(l.movement_date) >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'DATE(l.movement_date) <= ?';
            $params[] = $dateTo;
        }

        $sql = "
            SELECT
                l.id,
                l.brand_id,
                l.branch_id,
                l.warehouse_id,
                l.location_id,
                l.item_id,
                l.batch_id,
                l.serial_id,
                l.voucher_id,
                l.voucher_item_id,
                l.movement_date,
                l.movement_type,
                l.source_module,
                l.reference_type,
                l.reference_id,
                l.quantity_in,
                l.quantity_out,
                l.balance_after,
                l.unit_cost,
                l.total_value,
                l.remarks,
                l.created_by_user_id,
                l.created_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                loc.location_code,
                loc.location_name,
                loc.location_type,
                bat.batch_no,
                bat.expiry_date,
                ser.serial_no,
                sv.voucher_no,
                sv.voucher_type,
                sv.voucher_date,
                sv.approval_status,
                sv.status AS voucher_status
            FROM `{$ledger}` l
            INNER JOIN `{$items}` i ON i.id = l.item_id AND i.brand_id = l.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = l.location_id AND loc.brand_id = l.brand_id
            LEFT JOIN `{$batches}` bat ON bat.id = l.batch_id AND bat.brand_id = l.brand_id
            LEFT JOIN `{$serials}` ser ON ser.id = l.serial_id AND ser.brand_id = l.brand_id
            LEFT JOIN `{$vouchers}` sv ON sv.id = l.voucher_id AND sv.brand_id = l.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY l.movement_date DESC, l.id DESC
            LIMIT 1000
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $mapped[] = $this->mapLedgerRow($row);
        }

        return array(
            'rows' => $mapped,
            'summary' => $this->buildLedgerRowsSummary($mapped),
            'dropdowns' => $this->getDropdowns($context),
        );
    }


    public function getStockInRows(array $context, array $filters = array()): array
    {
        return $this->getStockVoucherRows($context, $filters, 'stock_in');
    }

    public function getStockOutRows(array $context, array $filters = array()): array
    {
        return $this->getStockVoucherRows($context, $filters, 'stock_out');
    }

    public function postMovement(array $context, array $payload, string $voucherType): array
    {
        if (isset($payload['items']) && is_array($payload['items'])) {
            return $this->postStockMovementBatch($context, $payload, $voucherType);
        }

        return $this->postStockMovement($context, $payload, $voucherType);
    }

    public function saveStockIn(array $context, array $payload): array
    {
        foreach ((array) ($payload['items'] ?? array()) as $line) {
            if ((int)($line['batch_id'] ?? 0) > 0 || (int)($line['serial_id'] ?? 0) > 0) {
                throw new \RuntimeException('Batch/serial tracking is retired. Use normal quantity stock receiving.');
            }
        }

        if (isset($payload['items']) && is_array($payload['items'])) {
            return $this->postStockMovementBatch($context, $payload, 'stock_in');
        }

        return $this->postStockMovement($context, $payload, 'stock_in');
    }

    public function saveStockOut(array $context, array $payload): array
    {
        if (isset($payload['items']) && is_array($payload['items'])) {
            return $this->postStockMovementBatch($context, $payload, 'stock_out');
        }

        return $this->postStockMovement($context, $payload, 'stock_out');
    }

    public function getStockTransferRows(array $context, array $filters = array()): array
    {
        return $this->getTransferVoucherRows($context, $filters);
    }

    public function getStockAdjustmentRows(array $context, array $filters = array()): array
    {
        return $this->getAdjustmentVoucherRows($context, $filters);
    }

    public function saveStockAdjustment(array $context, array $payload): array
    {
        return $this->postStockAdjustment($context, $payload);
    }


    public function getPhysicalStockCountRows(array $context, array $filters = array()): array
    {
        $recent = $this->getPhysicalCountVoucherRows($context, $filters);
        $stock = $this->getWarehouseStockRows($context, $filters);

        return array(
            'rows' => $recent['rows'],
            'summary' => $this->buildPhysicalCountSummary($recent['rows'], $stock['rows']),
            'balances' => $stock['rows'],
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    public function savePhysicalStockCount(array $context, array $payload): array
    {
        return $this->postPhysicalStockCount($context, $payload);
    }

    protected function getStockVoucherRows(array $context, array $filters, string $voucherType): array
    {
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('v.brand_id = ?', 'v.voucher_type = ?', "v.status != 'cancelled'");
        $params = array($brandId, $voucherType);
        $this->appendBranchFilter($where, $params, 'v', $branchId);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            if ($voucherType === 'stock_in') {
                $where[] = 'v.to_warehouse_id = ?';
            } else {
                $where[] = '(v.from_warehouse_id = ? OR floc.warehouse_id = ?)';
                $params[] = $warehouseId;
            }
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'vi.item_id = ?';
            $params[] = $itemId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(v.voucher_no LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR w.warehouse_name LIKE ? OR loc.location_name LIKE ? OR v.remarks LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'v.voucher_date >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'v.voucher_date <= ?';
            $params[] = $dateTo;
        }

        $warehouseJoinId = $voucherType === 'stock_in' ? 'v.to_warehouse_id' : 'COALESCE(v.from_warehouse_id, floc.warehouse_id)';
        $locationJoinId = $voucherType === 'stock_in' ? 'vi.to_location_id' : 'vi.from_location_id';

        $sql = "
            SELECT
                v.id,
                v.voucher_no,
                v.voucher_type,
                v.voucher_date,
                v.source_module,
                v.reference_type,
                v.reference_id,
                v.from_warehouse_id,
                v.to_warehouse_id,
                v.approval_status,
                v.remarks AS voucher_remarks,
                v.status AS voucher_status,
                v.created_by_user_id,
                v.posted_at,
                v.created_at,
                vi.id AS voucher_item_id,
                vi.item_id,
                vi.unit_id,
                vi.from_location_id,
                vi.to_location_id,
                vi.quantity,
                vi.unit_cost,
                vi.total_value,
                vi.remarks AS line_remarks,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.category_id,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                w.id AS resolved_warehouse_id,
                loc.location_code,
                loc.location_name,
                loc.location_type
            FROM `{$vouchers}` v
            INNER JOIN `{$voucherItems}` vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
            INNER JOIN `{$items}` i ON i.id = vi.item_id AND i.brand_id = v.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = vi.unit_id AND u.brand_id = v.brand_id
            LEFT JOIN `{$locations}` floc ON floc.id = vi.from_location_id AND floc.brand_id = v.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = {$warehouseJoinId} AND w.brand_id = v.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = {$locationJoinId} AND loc.brand_id = v.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY v.voucher_date DESC, v.id DESC, vi.id DESC
            LIMIT 500
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $mapped[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'voucher_item_id' => (int) ($row['voucher_item_id'] ?? 0),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'voucher_type' => (string) ($row['voucher_type'] ?? ''),
                'voucher_date' => (string) ($row['voucher_date'] ?? ''),
                'source_module' => (string) ($row['source_module'] ?? ''),
                'reference_type' => (string) ($row['reference_type'] ?? ''),
                'reference_id' => isset($row['reference_id']) ? (int) $row['reference_id'] : null,
                'approval_status' => (string) ($row['approval_status'] ?? ''),
                'voucher_status' => (string) ($row['voucher_status'] ?? ''),
                'posted_at' => (string) ($row['posted_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? ''),
                'item_type' => (string) ($row['item_type'] ?? ''),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
                'unit_id' => isset($row['unit_id']) ? (int) $row['unit_id'] : null,
                'unit_name' => (string) ($row['unit_name'] ?? ''),
                'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
                'warehouse_id' => $voucherType === 'stock_in'
                    ? (int) ($row['to_warehouse_id'] ?? 0)
                    : (int) (($row['from_warehouse_id'] ?? 0) ?: ($row['resolved_warehouse_id'] ?? 0)),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'location_id' => $voucherType === 'stock_in' ? (isset($row['to_location_id']) ? (int) $row['to_location_id'] : null) : (isset($row['from_location_id']) ? (int) $row['from_location_id'] : null),
                'location_code' => (string) ($row['location_code'] ?? ''),
                'location_name' => (string) ($row['location_name'] ?? 'Default Location'),
                'quantity' => $this->toFloat($row['quantity'] ?? 0),
                'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
                'total_value' => $this->toFloat($row['total_value'] ?? 0),
                'remarks' => (string) ($row['line_remarks'] ?: ($row['voucher_remarks'] ?? '')),
            );
        }

        return array(
            'rows' => $mapped,
            'summary' => $this->buildVoucherRowsSummary($mapped),
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    protected function getTransferVoucherRows(array $context, array $filters): array
    {
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('v.brand_id = ?', "v.voucher_type = 'transfer'", "v.status != 'cancelled'");
        $params = array($brandId);
        $this->appendBranchFilter($where, $params, 'v', $branchId);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = '(v.from_warehouse_id = ? OR v.to_warehouse_id = ?)';
            $params[] = $warehouseId;
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'vi.item_id = ?';
            $params[] = $itemId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(v.voucher_no LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR fw.warehouse_name LIKE ? OR tw.warehouse_name LIKE ? OR fl.location_name LIKE ? OR tl.location_name LIKE ? OR v.remarks LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'v.voucher_date >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'v.voucher_date <= ?';
            $params[] = $dateTo;
        }

        $sql = "
            SELECT
                v.id,
                v.voucher_no,
                v.voucher_type,
                v.voucher_date,
                v.source_module,
                v.reference_type,
                v.reference_id,
                v.from_warehouse_id,
                v.to_warehouse_id,
                v.approval_status,
                v.remarks AS voucher_remarks,
                v.status AS voucher_status,
                v.created_by_user_id,
                v.posted_at,
                v.created_at,
                vi.id AS voucher_item_id,
                vi.item_id,
                vi.unit_id,
                vi.from_location_id,
                vi.to_location_id,
                vi.quantity,
                vi.unit_cost,
                vi.total_value,
                vi.remarks AS line_remarks,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.category_id,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                fw.warehouse_code AS from_warehouse_code,
                fw.warehouse_name AS from_warehouse_name,
                fw.warehouse_type AS from_warehouse_type,
                tw.warehouse_code AS to_warehouse_code,
                tw.warehouse_name AS to_warehouse_name,
                tw.warehouse_type AS to_warehouse_type,
                fl.location_code AS from_location_code,
                fl.location_name AS from_location_name,
                fl.location_type AS from_location_type,
                tl.location_code AS to_location_code,
                tl.location_name AS to_location_name,
                tl.location_type AS to_location_type
            FROM `{$vouchers}` v
            INNER JOIN `{$voucherItems}` vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
            INNER JOIN `{$items}` i ON i.id = vi.item_id AND i.brand_id = v.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = vi.unit_id AND u.brand_id = v.brand_id
            LEFT JOIN `{$warehouses}` fw ON fw.id = v.from_warehouse_id AND fw.brand_id = v.brand_id
            LEFT JOIN `{$warehouses}` tw ON tw.id = v.to_warehouse_id AND tw.brand_id = v.brand_id
            LEFT JOIN `{$locations}` fl ON fl.id = vi.from_location_id AND fl.brand_id = v.brand_id
            LEFT JOIN `{$locations}` tl ON tl.id = vi.to_location_id AND tl.brand_id = v.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY v.voucher_date DESC, v.id DESC, vi.id DESC
            LIMIT 500
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $mapped[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'voucher_item_id' => (int) ($row['voucher_item_id'] ?? 0),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'voucher_type' => (string) ($row['voucher_type'] ?? ''),
                'voucher_date' => (string) ($row['voucher_date'] ?? ''),
                'source_module' => (string) ($row['source_module'] ?? ''),
                'reference_type' => (string) ($row['reference_type'] ?? ''),
                'reference_id' => isset($row['reference_id']) ? (int) $row['reference_id'] : null,
                'approval_status' => (string) ($row['approval_status'] ?? ''),
                'voucher_status' => (string) ($row['voucher_status'] ?? ''),
                'posted_at' => (string) ($row['posted_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? ''),
                'item_type' => (string) ($row['item_type'] ?? ''),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
                'unit_id' => isset($row['unit_id']) ? (int) $row['unit_id'] : null,
                'unit_name' => (string) ($row['unit_name'] ?? ''),
                'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
                'from_warehouse_id' => isset($row['from_warehouse_id']) ? (int) $row['from_warehouse_id'] : null,
                'from_warehouse_code' => (string) ($row['from_warehouse_code'] ?? ''),
                'from_warehouse_name' => (string) ($row['from_warehouse_name'] ?? 'Source Warehouse'),
                'from_warehouse_type' => (string) ($row['from_warehouse_type'] ?? ''),
                'to_warehouse_id' => isset($row['to_warehouse_id']) ? (int) $row['to_warehouse_id'] : null,
                'to_warehouse_code' => (string) ($row['to_warehouse_code'] ?? ''),
                'to_warehouse_name' => (string) ($row['to_warehouse_name'] ?? 'Destination Warehouse'),
                'to_warehouse_type' => (string) ($row['to_warehouse_type'] ?? ''),
                'from_location_id' => isset($row['from_location_id']) ? (int) $row['from_location_id'] : null,
                'from_location_code' => (string) ($row['from_location_code'] ?? ''),
                'from_location_name' => (string) ($row['from_location_name'] ?? 'Default Source'),
                'to_location_id' => isset($row['to_location_id']) ? (int) $row['to_location_id'] : null,
                'to_location_code' => (string) ($row['to_location_code'] ?? ''),
                'to_location_name' => (string) ($row['to_location_name'] ?? 'Default Destination'),
                'quantity' => $this->toFloat($row['quantity'] ?? 0),
                'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
                'total_value' => $this->toFloat($row['total_value'] ?? 0),
                'remarks' => (string) ($row['line_remarks'] ?: ($row['voucher_remarks'] ?? '')),
            );
        }

        return array(
            'rows' => $mapped,
            'summary' => $this->buildTransferRowsSummary($mapped),
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    protected function getAdjustmentVoucherRows(array $context, array $filters): array
    {
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('v.brand_id = ?', "v.voucher_type = 'adjustment'", "v.status != 'cancelled'");
        $params = array($brandId);
        $this->appendBranchFilter($where, $params, 'v', $branchId);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = '(v.from_warehouse_id = ? OR v.to_warehouse_id = ?)';
            $params[] = $warehouseId;
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'vi.item_id = ?';
            $params[] = $itemId;
        }

        $movementType = trim((string) ($filters['movement_type'] ?? ''));
        if ($movementType !== '' && $movementType !== 'all') {
            $where[] = 'sl.movement_type = ?';
            $params[] = $movementType;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(v.voucher_no LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR w.warehouse_name LIKE ? OR loc.location_name LIKE ? OR v.remarks LIKE ? OR vi.remarks LIKE ? OR sl.remarks LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'v.voucher_date >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'v.voucher_date <= ?';
            $params[] = $dateTo;
        }

        $sql = "
            SELECT
                v.id,
                v.voucher_no,
                v.voucher_type,
                v.voucher_date,
                v.source_module,
                v.reference_type,
                v.reference_id,
                v.from_warehouse_id,
                v.to_warehouse_id,
                v.approval_status,
                v.remarks AS voucher_remarks,
                v.status AS voucher_status,
                v.created_by_user_id,
                v.posted_at,
                v.created_at,
                vi.id AS voucher_item_id,
                vi.item_id,
                vi.unit_id,
                vi.from_location_id,
                vi.to_location_id,
                vi.quantity,
                vi.unit_cost,
                vi.total_value,
                vi.remarks AS line_remarks,
                sl.movement_type,
                sl.quantity_in,
                sl.quantity_out,
                sl.balance_after,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.category_id,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                w.warehouse_code,
                w.warehouse_name,
                w.warehouse_type,
                loc.location_code,
                loc.location_name,
                loc.location_type
            FROM `{$vouchers}` v
            INNER JOIN `{$voucherItems}` vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
            LEFT JOIN `{$ledger}` sl ON sl.voucher_item_id = vi.id AND sl.voucher_id = v.id AND sl.brand_id = v.brand_id
            INNER JOIN `{$items}` i ON i.id = vi.item_id AND i.brand_id = v.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = vi.unit_id AND u.brand_id = v.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = COALESCE(v.to_warehouse_id, v.from_warehouse_id) AND w.brand_id = v.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = COALESCE(vi.to_location_id, vi.from_location_id) AND loc.brand_id = v.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY v.voucher_date DESC, v.id DESC, vi.id DESC
            LIMIT 500
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $movementType = (string) ($row['movement_type'] ?? 'adjustment_in');
            $isOut = $movementType === 'adjustment_out';
            $quantity = $this->toFloat($row['quantity'] ?? 0);
            $signedQty = $isOut ? (-1 * $quantity) : $quantity;

            $mapped[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'voucher_item_id' => (int) ($row['voucher_item_id'] ?? 0),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'voucher_type' => (string) ($row['voucher_type'] ?? 'adjustment'),
                'voucher_date' => (string) ($row['voucher_date'] ?? ''),
                'source_module' => (string) ($row['source_module'] ?? 'inventory'),
                'reference_type' => (string) ($row['reference_type'] ?? ''),
                'reference_id' => isset($row['reference_id']) ? (int) $row['reference_id'] : null,
                'approval_status' => (string) ($row['approval_status'] ?? ''),
                'voucher_status' => (string) ($row['voucher_status'] ?? ''),
                'posted_at' => (string) ($row['posted_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'movement_type' => $movementType,
                'adjustment_type' => $isOut ? 'decrease' : 'increase',
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? ''),
                'item_type' => (string) ($row['item_type'] ?? ''),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
                'unit_id' => isset($row['unit_id']) ? (int) $row['unit_id'] : null,
                'unit_name' => (string) ($row['unit_name'] ?? ''),
                'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
                'warehouse_id' => $isOut ? (int) ($row['from_warehouse_id'] ?? 0) : (int) ($row['to_warehouse_id'] ?? 0),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'location_id' => $isOut ? (isset($row['from_location_id']) ? (int) $row['from_location_id'] : null) : (isset($row['to_location_id']) ? (int) $row['to_location_id'] : null),
                'location_code' => (string) ($row['location_code'] ?? ''),
                'location_name' => (string) ($row['location_name'] ?? 'Default Location'),
                'quantity' => $quantity,
                'signed_quantity' => $signedQty,
                'quantity_in' => $this->toFloat($row['quantity_in'] ?? 0),
                'quantity_out' => $this->toFloat($row['quantity_out'] ?? 0),
                'balance_after' => $this->toFloat($row['balance_after'] ?? 0),
                'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
                'total_value' => $this->toFloat($row['total_value'] ?? 0),
                'value_impact' => $signedQty * $this->toFloat($row['unit_cost'] ?? 0),
                'remarks' => (string) ($row['line_remarks'] ?: ($row['voucher_remarks'] ?? '')),
            );
        }

        return array(
            'rows' => $mapped,
            'summary' => $this->buildAdjustmentRowsSummary($mapped),
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    protected function buildVoucherRowsSummary(array $rows): array
    {
        $summary = array(
            'movement_count' => count($rows),
            'total_qty' => 0.0,
            'total_value' => 0.0,
            'item_count' => 0,
            'warehouse_count' => 0,
        );

        $items = array();
        $warehouses = array();

        foreach ($rows as $row) {
            $summary['total_qty'] += $this->toFloat($row['quantity'] ?? 0);
            $summary['total_value'] += $this->toFloat($row['total_value'] ?? 0);
            if (!empty($row['item_id'])) {
                $items[(int) $row['item_id']] = true;
            }
            if (!empty($row['warehouse_id'])) {
                $warehouses[(int) $row['warehouse_id']] = true;
            }
        }

        $summary['item_count'] = count($items);
        $summary['warehouse_count'] = count($warehouses);

        return $summary;
    }

    protected function buildTransferRowsSummary(array $rows): array
    {
        $summary = array(
            'movement_count' => count($rows),
            'total_qty' => 0.0,
            'total_value' => 0.0,
            'item_count' => 0,
            'warehouse_count' => 0,
        );

        $items = array();
        $warehouses = array();

        foreach ($rows as $row) {
            $summary['total_qty'] += $this->toFloat($row['quantity'] ?? 0);
            $summary['total_value'] += $this->toFloat($row['total_value'] ?? 0);
            if (!empty($row['item_id'])) {
                $items[(int) $row['item_id']] = true;
            }
            if (!empty($row['from_warehouse_id'])) {
                $warehouses[(int) $row['from_warehouse_id']] = true;
            }
            if (!empty($row['to_warehouse_id'])) {
                $warehouses[(int) $row['to_warehouse_id']] = true;
            }
        }

        $summary['item_count'] = count($items);
        $summary['warehouse_count'] = count($warehouses);

        return $summary;
    }

    protected function buildAdjustmentRowsSummary(array $rows): array
    {
        $summary = array(
            'movement_count' => count($rows),
            'increase_count' => 0,
            'decrease_count' => 0,
            'total_increase_qty' => 0.0,
            'total_decrease_qty' => 0.0,
            'positive_value' => 0.0,
            'negative_value' => 0.0,
            'net_value' => 0.0,
            'item_count' => 0,
            'warehouse_count' => 0,
        );

        $items = array();
        $warehouses = array();

        foreach ($rows as $row) {
            $valueImpact = $this->toFloat($row['value_impact'] ?? 0);
            $qty = $this->toFloat($row['quantity'] ?? 0);
            if (($row['adjustment_type'] ?? '') === 'decrease') {
                $summary['decrease_count']++;
                $summary['total_decrease_qty'] += $qty;
                $summary['negative_value'] += abs($valueImpact);
            } else {
                $summary['increase_count']++;
                $summary['total_increase_qty'] += $qty;
                $summary['positive_value'] += abs($valueImpact);
            }
            $summary['net_value'] += $valueImpact;
            if (!empty($row['item_id'])) {
                $items[(int) $row['item_id']] = true;
            }
            if (!empty($row['warehouse_id'])) {
                $warehouses[(int) $row['warehouse_id']] = true;
            }
        }

        $summary['item_count'] = count($items);
        $summary['warehouse_count'] = count($warehouses);

        return $summary;
    }


    protected function getPhysicalCountVoucherRows(array $context, array $filters): array
    {
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');

        $where = array('v.brand_id = ?', "v.voucher_type = 'physical_count'", "v.status != 'cancelled'");
        $params = array($brandId);
        $this->appendBranchFilter($where, $params, 'v', $branchId);

        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        if ($warehouseId > 0) {
            $where[] = '(v.from_warehouse_id = ? OR v.to_warehouse_id = ?)';
            $params[] = $warehouseId;
            $params[] = $warehouseId;
        }

        $itemId = (int) ($filters['item_id'] ?? 0);
        if ($itemId > 0) {
            $where[] = 'vi.item_id = ?';
            $params[] = $itemId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(v.voucher_no LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR w.warehouse_name LIKE ? OR loc.location_name LIKE ? OR v.remarks LIKE ? OR vi.remarks LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $where[] = 'v.voucher_date >= ?';
            $params[] = $dateFrom;
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $where[] = 'v.voucher_date <= ?';
            $params[] = $dateTo;
        }

        $sql = "
            SELECT
                v.id,
                v.voucher_no,
                v.voucher_date,
                v.reference_type,
                v.reference_id,
                v.from_warehouse_id,
                v.to_warehouse_id,
                v.remarks AS voucher_remarks,
                v.status AS voucher_status,
                v.posted_at,
                v.created_at,
                vi.id AS voucher_item_id,
                vi.item_id,
                vi.unit_id,
                vi.from_location_id,
                vi.to_location_id,
                vi.quantity,
                vi.unit_cost,
                vi.total_value,
                vi.remarks AS line_remarks,
                sl.quantity_in,
                sl.quantity_out,
                sl.balance_after,
                i.item_code,
                i.sku,
                i.item_name,
                i.category_id,
                c.category_name,
                u.unit_name,
                u.unit_short_name,
                w.warehouse_code,
                w.warehouse_name,
                loc.location_code,
                loc.location_name,
                loc.location_type
            FROM `{$vouchers}` v
            INNER JOIN `{$voucherItems}` vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
            LEFT JOIN `{$ledger}` sl ON sl.voucher_item_id = vi.id AND sl.voucher_id = v.id AND sl.brand_id = v.brand_id
            INNER JOIN `{$items}` i ON i.id = vi.item_id AND i.brand_id = v.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = vi.unit_id AND u.brand_id = v.brand_id
            LEFT JOIN `{$warehouses}` w ON w.id = COALESCE(v.to_warehouse_id, v.from_warehouse_id) AND w.brand_id = v.brand_id
            LEFT JOIN `{$locations}` loc ON loc.id = COALESCE(vi.to_location_id, vi.from_location_id) AND loc.brand_id = v.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY v.voucher_date DESC, v.id DESC, vi.id DESC
            LIMIT 500
        ";

        $rows = $this->fetchAll($sql, $params);
        $mapped = array();

        foreach ($rows as $row) {
            $quantityIn = $this->toFloat($row['quantity_in'] ?? 0);
            $quantityOut = $this->toFloat($row['quantity_out'] ?? 0);
            $variance = $quantityIn > 0 ? $quantityIn : (-1 * $quantityOut);
            $systemQty = $this->toFloat($row['balance_after'] ?? 0) - $variance;
            $countedQty = $this->toFloat($row['balance_after'] ?? 0);

            $mapped[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'voucher_item_id' => (int) ($row['voucher_item_id'] ?? 0),
                'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                'voucher_type' => 'physical_count',
                'voucher_date' => (string) ($row['voucher_date'] ?? ''),
                'reference_type' => (string) ($row['reference_type'] ?? ''),
                'reference_id' => isset($row['reference_id']) ? (int) $row['reference_id'] : null,
                'voucher_status' => (string) ($row['voucher_status'] ?? ''),
                'posted_at' => (string) ($row['posted_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'movement_type' => 'physical_count_adjustment',
                'item_id' => (int) ($row['item_id'] ?? 0),
                'item_code' => (string) ($row['item_code'] ?? ''),
                'sku' => (string) ($row['sku'] ?? ''),
                'item_name' => (string) ($row['item_name'] ?? ''),
                'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
                'unit_id' => isset($row['unit_id']) ? (int) $row['unit_id'] : null,
                'unit_name' => (string) ($row['unit_name'] ?? ''),
                'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
                'warehouse_id' => (int) (($row['to_warehouse_id'] ?? 0) ?: ($row['from_warehouse_id'] ?? 0)),
                'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
                'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                'location_id' => (int) (($row['to_location_id'] ?? 0) ?: ($row['from_location_id'] ?? 0)),
                'location_code' => (string) ($row['location_code'] ?? ''),
                'location_name' => (string) ($row['location_name'] ?? 'Default Location'),
                'system_quantity' => $systemQty,
                'counted_quantity' => $countedQty,
                'variance_quantity' => $variance,
                'quantity' => abs($variance),
                'quantity_in' => $quantityIn,
                'quantity_out' => $quantityOut,
                'balance_after' => $countedQty,
                'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
                'total_value' => abs($variance) * $this->toFloat($row['unit_cost'] ?? 0),
                'remarks' => (string) ($row['line_remarks'] ?: ($row['voucher_remarks'] ?? '')),
            );
        }

        return array('rows' => $mapped);
    }

    protected function buildPhysicalCountSummary(array $rows, array $balances): array
    {
        $summary = array(
            'session_count' => count($rows),
            'stock_rows' => count($balances),
            'variance_count' => 0,
            'positive_count' => 0,
            'negative_count' => 0,
            'no_variance_count' => 0,
            'positive_qty' => 0.0,
            'negative_qty' => 0.0,
            'net_qty' => 0.0,
            'net_value' => 0.0,
            'item_count' => 0,
            'warehouse_count' => 0,
        );

        $items = array();
        $warehouses = array();

        foreach ($rows as $row) {
            $variance = $this->toFloat($row['variance_quantity'] ?? 0);
            if ($variance > 0) {
                $summary['positive_count']++;
                $summary['positive_qty'] += $variance;
            } elseif ($variance < 0) {
                $summary['negative_count']++;
                $summary['negative_qty'] += abs($variance);
            } else {
                $summary['no_variance_count']++;
            }
            if ($variance != 0.0) {
                $summary['variance_count']++;
            }
            $summary['net_qty'] += $variance;
            $summary['net_value'] += $variance * $this->toFloat($row['unit_cost'] ?? 0);
            if (!empty($row['item_id'])) {
                $items[(int) $row['item_id']] = true;
            }
            if (!empty($row['warehouse_id'])) {
                $warehouses[(int) $row['warehouse_id']] = true;
            }
        }

        $summary['item_count'] = count($items);
        $summary['warehouse_count'] = count($warehouses);

        return $summary;
    }

    protected function postPhysicalStockCount(array $context, array $payload, bool $ownTransaction = true): array
    {
        $brandId=$this->scopeBrand($context);
        $contextBranchId=\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId=$this->contextInt($context,'user_id');
        $itemId=(int)($payload['item_id']??0); $warehouseId=(int)($payload['warehouse_id']??0);
        $locationId=(int)($payload['location_id']??0); $batchId=(int)($payload['batch_id']??0);
        $serialId=(int)($payload['serial_id']??0); $countedQty=$this->toFloat($payload['counted_quantity']??($payload['physical_quantity']??0));
        $unitCost=$this->toFloat($payload['unit_cost']??0); $voucherDate=trim((string)($payload['voucher_date']??''));
        $referenceType=$this->nullIfEmpty($payload['reference_type']??'physical_count'); $referenceId=(int)($payload['reference_id']??0);
        $remarks=$this->nullIfEmpty($payload['remarks']??'Physical stock count variance posted.');
        $idempotencyKey=(string)($payload['idempotency_key']??'');
        if($this->brandMissing($brandId)) throw new \RuntimeException('Invalid inventory brand context.');
        if($itemId<=0) throw new \RuntimeException('Please select an item.');
        if($countedQty<0) throw new \RuntimeException('Counted quantity cannot be negative.');
        if($voucherDate==='') $voucherDate=$this->today();
        $scope=$this->validatePostingScope($brandId,$contextBranchId,$warehouseId,$locationId,'physical stock count');
        $branchId=\App\Services\ERP\FactorBranchId::normalize($scope['branch_id'] ?? '');
        $items=$this->tableName('items'); $balances=$this->tableName('stock_balances'); $vouchers=$this->tableName('stock_vouchers');
        $voucherItems=$this->tableName('stock_voucher_items'); $ledger=$this->tableName('stock_ledger');
        $item=$this->fetchOne("SELECT id,brand_id,unit_id,item_code,item_name,standard_cost,item_type,is_stockable,status,batch_tracking_enabled,serial_tracking_enabled FROM `{$items}` WHERE id=? AND brand_id=? AND status='active' LIMIT 1",array($itemId,$brandId));
        if(empty($item)) throw new \RuntimeException('Selected item is not active or does not exist.');
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($item,'physical_count');
        if((int)($item['serial_tracking_enabled']??0)===1 || $serialId>0)
            throw new \RuntimeException('Serial-controlled counts require the dedicated serial reconciliation workflow.');
        if((int)($item['batch_tracking_enabled']??0)===1 && $batchId<=0)
            throw new \RuntimeException('Select the exact batch / lot before posting this physical count.');
        $this->validateBatchIdentity($brandId,$itemId,$batchId);

        if ($ownTransaction) $this->beginTransaction();
        try{
            $duplicate=$this->claimPostingIdempotency($brandId,'physical_count',$idempotencyKey,$userId);
            if(is_array($duplicate)){ if ($ownTransaction) $this->commit(); return $duplicate; }
            $balance=$this->findStockBalanceForUpdate($brandId,$branchId,$warehouseId,$locationId,$itemId,$batchId,0);
            if(empty($balance['id'])) throw new \RuntimeException('No exact system stock row found for this item identity at the selected location.');
            if ($ownTransaction) $this->assertNoPendingAuditDamage((int)$balance['id']);
            $systemQty=$this->toFloat($balance['quantity_on_hand']??0); $reservedQty=$this->toFloat($balance['reserved_quantity']??0);
            $oldAverageCost=$this->toFloat($balance['average_cost']??0); if($oldAverageCost<=0)$oldAverageCost=$this->toFloat($item['standard_cost']??0);
            if($unitCost<=0)$unitCost=$oldAverageCost; $variance=$countedQty-$systemQty;
            if(abs($variance)<0.0001) throw new \RuntimeException('No variance found. Counted quantity is same as system quantity.');
            if($countedQty<$reservedQty) throw new \RuntimeException('Counted quantity cannot be less than reserved quantity ('.number_format($reservedQty,4).').');
            $isIncrease=$variance>0; $movementQty=abs($variance); $newOnHand=$countedQty; $newAvailable=$newOnHand-$reservedQty;
            $newAverageCost=$isIncrease&&$systemQty>0?(($systemQty*$oldAverageCost)+($movementQty*$unitCost))/$newOnHand:$oldAverageCost;
            if($newAverageCost<=0)$newAverageCost=$unitCost; $newTotalValue=$newOnHand*$newAverageCost; $now=$this->now();
            $voucherNo=$this->generateStockVoucherNo('CNT'); $lineRemarks=$remarks?:'Physical stock count variance posted.';
            $voucherId=$this->insertRow($vouchers,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'voucher_no'=>$voucherNo,
                'voucher_type'=>'physical_count','voucher_date'=>$voucherDate,'source_module'=>'inventory','reference_type'=>$referenceType,
                'reference_id'=>$referenceId?:null,'from_warehouse_id'=>$isIncrease?null:$warehouseId,'to_warehouse_id'=>$isIncrease?$warehouseId:null,
                'approval_status'=>'approved','remarks'=>$lineRemarks,'status'=>'posted','created_by_user_id'=>$userId?:null,
                'approved_by_user_id'=>$userId?:null,'approved_at'=>$now,'posted_by_user_id'=>$userId?:null,'posted_at'=>$now,'created_at'=>$now,'updated_at'=>$now));
            if($voucherId<=0) throw new \RuntimeException('Unable to create physical count voucher.');
            $voucherItemId=$this->insertRow($voucherItems,array('brand_id'=>$brandId,'voucher_id'=>$voucherId,'item_id'=>$itemId,
                'batch_id'=>$batchId?:null,'serial_id'=>null,'unit_id'=>isset($item['unit_id'])?(int)$item['unit_id']:null,
                'from_location_id'=>$isIncrease?null:$locationId,'to_location_id'=>$isIncrease?$locationId:null,'quantity'=>$movementQty,
                'unit_cost'=>$unitCost,'total_value'=>$movementQty*$unitCost,'remarks'=>$lineRemarks,'created_at'=>$now,'updated_at'=>$now));
            if($voucherItemId<=0) throw new \RuntimeException('Unable to create physical count voucher item.');
            if(!$this->updateRows($balances,array('quantity_on_hand'=>$newOnHand,'available_quantity'=>$newAvailable,'average_cost'=>$newAverageCost,
                'total_value'=>$newTotalValue,'last_movement_at'=>$now,'status'=>'active','updated_at'=>$now),array('id'=>(int)$balance['id'])))
                throw new \RuntimeException('Unable to update stock balance from physical count.');
            $ledgerId=$this->insertRow($ledger,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'warehouse_id'=>$warehouseId,
                'location_id'=>$locationId,'item_id'=>$itemId,'batch_id'=>$batchId?:null,'serial_id'=>null,'voucher_id'=>$voucherId,
                'voucher_item_id'=>$voucherItemId,'movement_date'=>$voucherDate.' '.date('H:i:s'),'movement_type'=>'physical_count_adjustment',
                'source_module'=>'inventory','reference_type'=>$referenceType,'reference_id'=>$referenceId?:null,
                'quantity_in'=>$isIncrease?$movementQty:0.0,'quantity_out'=>$isIncrease?0.0:$movementQty,'balance_after'=>$newOnHand,
                'unit_cost'=>$unitCost,'total_value'=>$movementQty*$unitCost,'remarks'=>$lineRemarks,'created_by_user_id'=>$userId?:null,'created_at'=>$now));
            if($ledgerId<=0) throw new \RuntimeException('Unable to create physical count ledger row.');
            $this->addInventoryAuditLog(array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'user_id'=>$userId?:null,
                'action_key'=>'inventory.physical_count.posted','record_table'=>'inventory_stock_vouchers','record_id'=>$voucherId,
                'new_data'=>array('voucher_no'=>$voucherNo,'item_id'=>$itemId,'warehouse_id'=>$warehouseId,'location_id'=>$locationId,
                    'batch_id'=>$batchId?:null,'system_quantity'=>$systemQty,'counted_quantity'=>$countedQty,'variance_quantity'=>$variance)));
            $result=array('voucher_id'=>$voucherId,'voucher_no'=>$voucherNo,'voucher_item_id'=>$voucherItemId,'ledger_id'=>$ledgerId,
                'balance_id'=>(int)$balance['id'],'system_quantity'=>$systemQty,'counted_quantity'=>$countedQty,'variance_quantity'=>$variance,
                'quantity'=>$movementQty,'balance_after'=>$newOnHand,'movement_type'=>'physical_count_adjustment','batch_id'=>$batchId?:null);
            $this->completePostingIdempotency($brandId,'physical_count',$idempotencyKey,$result); if ($ownTransaction) $this->commit(); return $result;
        }catch(\Throwable $e){if ($ownTransaction) $this->rollback();throw $e;}
    }

    protected function postStockAdjustment(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $contextBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id');
        $itemId = (int) ($payload['item_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $serialId = (int) ($payload['serial_id'] ?? 0);
        $quantity = $this->toFloat($payload['quantity'] ?? 0);
        $unitCost = $this->toFloat($payload['unit_cost'] ?? 0);
        $voucherDate = trim((string) ($payload['voucher_date'] ?? ''));
        $referenceType = $this->nullIfEmpty($payload['reference_type'] ?? 'manual_adjustment');
        $referenceId = (int) ($payload['reference_id'] ?? 0);
        $reason = $this->nullIfEmpty($payload['reason'] ?? null);
        $remarks = $this->nullIfEmpty($payload['remarks'] ?? null);
        $type = strtolower(trim((string) ($payload['adjustment_type'] ?? ($payload['movement_type'] ?? 'decrease'))));
        $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
        $isIncrease = in_array($type, array('increase','in','positive','adjustment_in'), true);
        $isDecrease = in_array($type, array('decrease','out','negative','adjustment_out'), true);

        if (!$isIncrease && !$isDecrease) throw new \RuntimeException('Please choose Increase or Decrease adjustment type.');
        if ($this->brandMissing($brandId)) throw new \RuntimeException('Invalid inventory brand context.');
        if ($itemId <= 0) throw new \RuntimeException('Please select an item.');
        if ($quantity <= 0) throw new \RuntimeException('Adjustment quantity must be greater than zero.');
        if ($voucherDate === '') $voucherDate = $this->today();

        $scope = $this->validatePostingScope($brandId, $contextBranchId, $warehouseId, $locationId, 'stock adjustment');
        $branchId = \App\Services\ERP\FactorBranchId::normalize($scope['branch_id'] ?? '');
        $items = $this->tableName('items');
        $balances = $this->tableName('stock_balances');
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');

        $item = $this->fetchOne(
            "SELECT id, brand_id, unit_id, item_code, item_name, standard_cost, item_type, is_stockable, status,
                    batch_tracking_enabled, serial_tracking_enabled
             FROM `{$items}` WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($itemId, $brandId)
        );
        if (empty($item)) throw new \RuntimeException('Selected item is not active or does not exist.');
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($item, 'adjustment');
        if ((int) ($item['serial_tracking_enabled'] ?? 0) === 1 || $serialId > 0) {
            throw new \RuntimeException('Serial-controlled adjustments require the dedicated serial reconciliation workflow.');
        }
        if ((int) ($item['batch_tracking_enabled'] ?? 0) === 1 && $batchId <= 0) {
            throw new \RuntimeException('Select the exact batch / lot before adjusting this item.');
        }
        $this->validateBatchIdentity($brandId, $itemId, $batchId);
        if ($unitCost <= 0) $unitCost = $this->toFloat($item['standard_cost'] ?? 0);

        $lineValue = $quantity * ($unitCost > 0 ? $unitCost : $this->toFloat($item['standard_cost'] ?? 0));
        $options = $isDecrease ? array('is_negative_adjustment'=>true) : array();
        (new InventoryWorkflowPolicy())->assertStockPostingAllowed($context, 'Adjustment', $lineValue, $options);

        $this->beginTransaction();
        try {
            $duplicate = $this->claimPostingIdempotency($brandId, 'stock_adjustment', $idempotencyKey, $userId);
            if (is_array($duplicate)) { $this->commit(); return $duplicate; }

            $balance = $this->findStockBalanceForUpdate($brandId, $branchId, $warehouseId, $locationId, $itemId, $batchId, 0);
            $this->assertNoPendingAuditDamage((int)($balance['id']??0));
            $oldOnHand = $this->toFloat($balance['quantity_on_hand'] ?? 0);
            $oldReserved = $this->toFloat($balance['reserved_quantity'] ?? 0);
            $oldAverageCost = $this->toFloat($balance['average_cost'] ?? 0);
            if ($oldAverageCost <= 0) $oldAverageCost = $this->toFloat($item['standard_cost'] ?? 0);
            if ($unitCost <= 0) $unitCost = $oldAverageCost;

            if ($isDecrease) {
                if (empty($balance['id'])) throw new \RuntimeException('No active stock balance found for this item identity at the selected location.');
                $available = $oldOnHand - $oldReserved;
                if ($available < $quantity) throw new \RuntimeException('Insufficient available stock for adjustment out. Available: ' . number_format($available, 4));
                $newOnHand = $oldOnHand - $quantity; $newAverageCost = $oldAverageCost;
                $movementType='adjustment_out'; $quantityIn=0.0; $quantityOut=$quantity;
                $fromWarehouseId=$warehouseId; $toWarehouseId=null; $fromLocationId=$locationId; $toLocationId=null;
            } else {
                $newOnHand = $oldOnHand + $quantity;
                $newAverageCost = $newOnHand > 0 ? (($oldOnHand * $oldAverageCost + $quantity * $unitCost) / $newOnHand) : $unitCost;
                $movementType='adjustment_in'; $quantityIn=$quantity; $quantityOut=0.0;
                $fromWarehouseId=null; $toWarehouseId=$warehouseId; $fromLocationId=null; $toLocationId=$locationId;
            }
            $newAvailable=$newOnHand-$oldReserved; $newTotalValue=$newOnHand*$newAverageCost; $now=$this->now();
            $voucherNo=$this->generateStockVoucherNo('ADJ');
            $lineRemarks=trim((string) ($reason ?: ''));
            if ($remarks !== null) $lineRemarks=$lineRemarks !== '' ? $lineRemarks . ' - ' . $remarks : $remarks;
            if ($lineRemarks === '') $lineRemarks=$isDecrease ? 'Manual adjustment out' : 'Manual adjustment in';

            $voucherId=$this->insertRow($vouchers,array('brand_id'=>$brandId,'branch_id'=>$branchId ?: null,'voucher_no'=>$voucherNo,
                'voucher_type'=>'adjustment','voucher_date'=>$voucherDate,'source_module'=>'inventory','reference_type'=>$referenceType,
                'reference_id'=>$referenceId ?: null,'from_warehouse_id'=>$fromWarehouseId,'to_warehouse_id'=>$toWarehouseId,
                'approval_status'=>'approved','remarks'=>$lineRemarks,'status'=>'posted','created_by_user_id'=>$userId ?: null,
                'approved_by_user_id'=>$userId ?: null,'approved_at'=>$now,'posted_by_user_id'=>$userId ?: null,'posted_at'=>$now,
                'created_at'=>$now,'updated_at'=>$now));
            if($voucherId<=0) throw new \RuntimeException('Unable to create stock adjustment voucher.');
            $voucherItemId=$this->insertRow($voucherItems,array('brand_id'=>$brandId,'voucher_id'=>$voucherId,'item_id'=>$itemId,
                'batch_id'=>$batchId ?: null,'serial_id'=>null,'unit_id'=>isset($item['unit_id'])?(int)$item['unit_id']:null,
                'from_location_id'=>$fromLocationId,'to_location_id'=>$toLocationId,'quantity'=>$quantity,'unit_cost'=>$unitCost,
                'total_value'=>$quantity*$unitCost,'remarks'=>$lineRemarks,'created_at'=>$now,'updated_at'=>$now));
            if($voucherItemId<=0) throw new \RuntimeException('Unable to create stock adjustment item.');

            if(!empty($balance['id'])){
                if(!$this->updateRows($balances,array('quantity_on_hand'=>$newOnHand,'available_quantity'=>$newAvailable,
                    'average_cost'=>$newAverageCost,'total_value'=>$newTotalValue,'last_movement_at'=>$now,'status'=>'active','updated_at'=>$now),array('id'=>(int)$balance['id'])))
                    throw new \RuntimeException('Unable to update adjustment stock balance.');
                $balanceId=(int)$balance['id'];
            }else{
                $balanceId=$this->insertRow($balances,array('brand_id'=>$brandId,'branch_id'=>$branchId ?: null,'warehouse_id'=>$warehouseId,
                    'location_id'=>$locationId,'item_id'=>$itemId,'batch_id'=>$batchId ?: null,'serial_id'=>null,
                    'quantity_on_hand'=>$newOnHand,'reserved_quantity'=>$oldReserved,'available_quantity'=>$newAvailable,
                    'average_cost'=>$newAverageCost,'total_value'=>$newTotalValue,'last_movement_at'=>$now,'status'=>'active','created_at'=>$now,'updated_at'=>$now));
                if($balanceId<=0) throw new \RuntimeException('Unable to create adjustment stock balance.');
            }
            $ledgerId=$this->insertRow($ledger,array('brand_id'=>$brandId,'branch_id'=>$branchId ?: null,'warehouse_id'=>$warehouseId,
                'location_id'=>$locationId,'item_id'=>$itemId,'batch_id'=>$batchId ?: null,'serial_id'=>null,'voucher_id'=>$voucherId,
                'voucher_item_id'=>$voucherItemId,'movement_date'=>$voucherDate.' '.date('H:i:s'),'movement_type'=>$movementType,
                'source_module'=>'inventory','reference_type'=>$referenceType,'reference_id'=>$referenceId ?: null,
                'quantity_in'=>$quantityIn,'quantity_out'=>$quantityOut,'balance_after'=>$newOnHand,'unit_cost'=>$unitCost,
                'total_value'=>$quantity*$unitCost,'remarks'=>$lineRemarks,'created_by_user_id'=>$userId ?: null,'created_at'=>$now));
            if($ledgerId<=0) throw new \RuntimeException('Unable to create stock adjustment ledger row.');
            $this->addInventoryAuditLog(array('brand_id'=>$brandId,'branch_id'=>$branchId ?: null,'user_id'=>$userId ?: null,
                'action_key'=>'inventory.stock_adjustment.posted','record_table'=>'inventory_stock_vouchers','record_id'=>$voucherId,
                'new_data'=>array('voucher_no'=>$voucherNo,'movement_type'=>$movementType,'reason'=>$reason,'item_id'=>$itemId,
                    'warehouse_id'=>$warehouseId,'location_id'=>$locationId,'batch_id'=>$batchId ?: null,'quantity'=>$quantity,'balance_after'=>$newOnHand)));
            $result=array('voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,'ledger_id'=>$ledgerId,'balance_id'=>$balanceId,
                'voucher_no'=>$voucherNo,'movement_type'=>$movementType,'quantity'=>$quantity,'balance_after'=>$newOnHand,
                'batch_id'=>$batchId ?: null,'message'=>'Stock adjustment posted successfully.');
            $this->completePostingIdempotency($brandId,'stock_adjustment',$idempotencyKey,$result);
            $this->commit(); return $result;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    /**
     * Public API entry for the existing single-line transfer poster.
     * Batch/serial transfers remain blocked until the transfer UI supplies
     * exact tracked identities; this avoids silently moving the wrong stock.
     */
    public function saveStockTransfer(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $itemId = (int) ($payload['item_id'] ?? 0);
        if ($this->brandMissing($brandId) || $itemId <= 0) {
            throw new \RuntimeException('Please select a valid item for transfer.');
        }

        $item = $this->fetchOne(
            "SELECT id, batch_tracking_enabled, serial_tracking_enabled FROM inventory_items WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($itemId, $brandId)
        );
        if (empty($item)) {
            throw new \RuntimeException('Selected item is not active or does not exist.');
        }
        if (!empty($item['batch_tracking_enabled']) || !empty($item['serial_tracking_enabled'])) {
            throw new \RuntimeException('Batch/serial tracked transfers require the tracked-transfer workflow. The current quick transfer supports non-tracked items only.');
        }

        return $this->postStockTransfer($context, $payload);
    }

    protected function postStockTransfer(array $context, array $payload): array
    {
        $brandId=$this->contextInt($context,'brand_id'); $contextBranchId=\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ''); $userId=$this->contextInt($context,'user_id');
        $itemId=(int)($payload['item_id']??0); $fromWarehouseId=(int)($payload['from_warehouse_id']??($payload['source_warehouse_id']??0));
        $toWarehouseId=(int)($payload['to_warehouse_id']??($payload['destination_warehouse_id']??0));
        $fromLocationId=(int)($payload['from_location_id']??($payload['source_location_id']??0));
        $toLocationId=(int)($payload['to_location_id']??($payload['destination_location_id']??0));
        $quantity=$this->toFloat($payload['quantity']??0); $unitCost=$this->toFloat($payload['unit_cost']??0);
        $voucherDate=trim((string)($payload['voucher_date']??'')); $referenceType=$this->nullIfEmpty($payload['reference_type']??null);
        $referenceId=(int)($payload['reference_id']??0); $remarks=$this->nullIfEmpty($payload['remarks']??null);
        $idempotencyKey=(string)($payload['idempotency_key']??'');
        if($brandId<=0) throw new \RuntimeException('Invalid inventory brand context.');
        if($itemId<=0) throw new \RuntimeException('Please select an item.');
        if($quantity<=0) throw new \RuntimeException('Transfer quantity must be greater than zero.');
        if($voucherDate==='')$voucherDate=$this->today();
        $sourceScope=$this->validatePostingScope($brandId,$contextBranchId,$fromWarehouseId,$fromLocationId,'stock transfer source');
        $destScope=$this->validatePostingScope($brandId,$contextBranchId,$toWarehouseId,$toLocationId,'stock transfer destination');
        $fromBranch=\App\Services\ERP\FactorBranchId::normalize($sourceScope['branch_id']??''); $toBranch=\App\Services\ERP\FactorBranchId::normalize($destScope['branch_id']??'');
        if($fromBranch!==$toBranch) throw new \RuntimeException('Quick Stock Transfer cannot cross branches. Use the controlled warehouse-transfer workflow.');
        if($fromWarehouseId===$toWarehouseId && $fromLocationId===$toLocationId) throw new \RuntimeException('Source and destination cannot be the same warehouse/location.');
        $branchId=$fromBranch;
        $items=$this->tableName('items');$balances=$this->tableName('stock_balances');$vouchers=$this->tableName('stock_vouchers');
        $voucherItems=$this->tableName('stock_voucher_items');$ledger=$this->tableName('stock_ledger');
        $item=$this->fetchOne("SELECT id,brand_id,unit_id,item_code,item_name,standard_cost,item_type,is_stockable,status,batch_tracking_enabled,serial_tracking_enabled FROM `{$items}` WHERE id=? AND brand_id=? AND status='active' LIMIT 1",array($itemId,$brandId));
        if(empty($item))throw new \RuntimeException('Selected item is not active or does not exist.');
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($item,'transfer');
        if(!empty($item['batch_tracking_enabled'])||!empty($item['serial_tracking_enabled']))
            throw new \RuntimeException('Batch/serial tracked transfers require the tracked-transfer workflow.');
        if($unitCost<=0)$unitCost=$this->toFloat($item['standard_cost']??0);
        (new InventoryWorkflowPolicy())->assertStockPostingAllowed($context,'Transfer',$quantity*$unitCost,array('is_inter_branch_transfer'=>false));
        $this->beginTransaction();
        try{
            $duplicate=$this->claimPostingIdempotency($brandId,'stock_transfer',$idempotencyKey,$userId);
            if(is_array($duplicate)){ $this->commit(); return $duplicate; }
            $source=$this->findStockBalanceForUpdate($brandId,$branchId,$fromWarehouseId,$fromLocationId,$itemId,0,0);
            if(empty($source['id']))throw new \RuntimeException('No active stock balance found at the selected source bin.');
            $destination=$this->findStockBalanceForUpdate($brandId,$branchId,$toWarehouseId,$toLocationId,$itemId,0,0);
            $this->assertNoPendingAuditDamage((int)$source['id']); $this->assertNoPendingAuditDamage((int)($destination['id']??0));
            if(!empty($destination['id'])&&(int)$destination['id']===(int)$source['id'])throw new \RuntimeException('Source and destination resolve to the same stock balance.');
            $sourceOnHand=$this->toFloat($source['quantity_on_hand']??0);$sourceReserved=$this->toFloat($source['reserved_quantity']??0);
            $sourceAvailable=$sourceOnHand-$sourceReserved;$sourceAverageCost=$this->toFloat($source['average_cost']??0);
            if($sourceAvailable<$quantity)throw new \RuntimeException('Insufficient source stock. Available: '.number_format($sourceAvailable,4));
            if($unitCost<=0)$unitCost=$sourceAverageCost>0?$sourceAverageCost:$this->toFloat($item['standard_cost']??0);
            $destOnHand=$this->toFloat($destination['quantity_on_hand']??0);$destReserved=$this->toFloat($destination['reserved_quantity']??0);
            $destAverageCost=$this->toFloat($destination['average_cost']??$unitCost);if($destAverageCost<=0)$destAverageCost=$unitCost;
            $newSourceOnHand=$sourceOnHand-$quantity;$newSourceAvailable=$newSourceOnHand-$sourceReserved;$newSourceTotalValue=$newSourceOnHand*$sourceAverageCost;
            $newDestOnHand=$destOnHand+$quantity;$newDestAverageCost=$newDestOnHand>0?(($destOnHand*$destAverageCost+$quantity*$unitCost)/$newDestOnHand):$unitCost;
            $newDestAvailable=$newDestOnHand-$destReserved;$newDestTotalValue=$newDestOnHand*$newDestAverageCost;$now=$this->now();$voucherNo=$this->generateStockVoucherNo('TRF');
            $voucherId=$this->insertRow($vouchers,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'voucher_no'=>$voucherNo,'voucher_type'=>'transfer',
                'voucher_date'=>$voucherDate,'source_module'=>'inventory','reference_type'=>$referenceType,'reference_id'=>$referenceId?:null,
                'from_warehouse_id'=>$fromWarehouseId,'to_warehouse_id'=>$toWarehouseId,'approval_status'=>'approved','remarks'=>$remarks,'status'=>'posted',
                'created_by_user_id'=>$userId?:null,'approved_by_user_id'=>$userId?:null,'approved_at'=>$now,'posted_by_user_id'=>$userId?:null,'posted_at'=>$now,'created_at'=>$now,'updated_at'=>$now));
            if($voucherId<=0)throw new \RuntimeException('Unable to create transfer voucher.');
            $voucherItemId=$this->insertRow($voucherItems,array('brand_id'=>$brandId,'voucher_id'=>$voucherId,'item_id'=>$itemId,'batch_id'=>null,'serial_id'=>null,
                'unit_id'=>isset($item['unit_id'])?(int)$item['unit_id']:null,'from_location_id'=>$fromLocationId,'to_location_id'=>$toLocationId,
                'quantity'=>$quantity,'unit_cost'=>$unitCost,'total_value'=>$quantity*$unitCost,'remarks'=>$remarks,'created_at'=>$now,'updated_at'=>$now));
            if($voucherItemId<=0)throw new \RuntimeException('Unable to create transfer voucher item.');
            if(!$this->updateRows($balances,array('quantity_on_hand'=>$newSourceOnHand,'available_quantity'=>$newSourceAvailable,'total_value'=>$newSourceTotalValue,
                'last_movement_at'=>$now,'status'=>'active','updated_at'=>$now),array('id'=>(int)$source['id'])))throw new \RuntimeException('Unable to update source stock balance.');
            if(!empty($destination['id'])){
                if(!$this->updateRows($balances,array('quantity_on_hand'=>$newDestOnHand,'available_quantity'=>$newDestAvailable,'average_cost'=>$newDestAverageCost,
                    'total_value'=>$newDestTotalValue,'last_movement_at'=>$now,'status'=>'active','updated_at'=>$now),array('id'=>(int)$destination['id'])))throw new \RuntimeException('Unable to update destination stock balance.');
                $destinationBalanceId=(int)$destination['id'];
            }else{
                $destinationBalanceId=$this->insertRow($balances,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'warehouse_id'=>$toWarehouseId,
                    'location_id'=>$toLocationId,'item_id'=>$itemId,'batch_id'=>null,'serial_id'=>null,'quantity_on_hand'=>$newDestOnHand,
                    'reserved_quantity'=>$destReserved,'available_quantity'=>$newDestAvailable,'average_cost'=>$newDestAverageCost,'total_value'=>$newDestTotalValue,
                    'last_movement_at'=>$now,'status'=>'active','created_at'=>$now,'updated_at'=>$now));
                if($destinationBalanceId<=0)throw new \RuntimeException('Unable to create destination stock balance.');
            }
            $sourceLedgerId=$this->insertRow($ledger,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'warehouse_id'=>$fromWarehouseId,'location_id'=>$fromLocationId,
                'item_id'=>$itemId,'batch_id'=>null,'serial_id'=>null,'voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,'movement_date'=>$voucherDate.' '.date('H:i:s'),
                'movement_type'=>'transfer_out','source_module'=>'inventory','reference_type'=>$referenceType,'reference_id'=>$referenceId?:null,'quantity_in'=>0.0,'quantity_out'=>$quantity,
                'balance_after'=>$newSourceOnHand,'unit_cost'=>$unitCost,'total_value'=>$quantity*$unitCost,'remarks'=>$remarks,'created_by_user_id'=>$userId?:null,'created_at'=>$now));
            $destLedgerId=$this->insertRow($ledger,array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'warehouse_id'=>$toWarehouseId,'location_id'=>$toLocationId,
                'item_id'=>$itemId,'batch_id'=>null,'serial_id'=>null,'voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,'movement_date'=>$voucherDate.' '.date('H:i:s'),
                'movement_type'=>'transfer_in','source_module'=>'inventory','reference_type'=>$referenceType,'reference_id'=>$referenceId?:null,'quantity_in'=>$quantity,'quantity_out'=>0.0,
                'balance_after'=>$newDestOnHand,'unit_cost'=>$unitCost,'total_value'=>$quantity*$unitCost,'remarks'=>$remarks,'created_by_user_id'=>$userId?:null,'created_at'=>$now));
            if($sourceLedgerId<=0||$destLedgerId<=0)throw new \RuntimeException('Unable to create transfer ledger rows.');
            $this->addInventoryAuditLog(array('brand_id'=>$brandId,'branch_id'=>$branchId?:null,'user_id'=>$userId?:null,'action_key'=>'inventory.stock_transfer.posted',
                'record_table'=>'inventory_stock_vouchers','record_id'=>$voucherId,'new_data'=>array('voucher_no'=>$voucherNo,'item_id'=>$itemId,
                    'from_warehouse_id'=>$fromWarehouseId,'to_warehouse_id'=>$toWarehouseId,'from_location_id'=>$fromLocationId,'to_location_id'=>$toLocationId,
                    'quantity'=>$quantity,'source_balance_after'=>$newSourceOnHand,'destination_balance_after'=>$newDestOnHand)));
            $result=array('voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,'source_ledger_id'=>$sourceLedgerId,'destination_ledger_id'=>$destLedgerId,
                'source_balance_id'=>(int)$source['id'],'destination_balance_id'=>$destinationBalanceId,'voucher_no'=>$voucherNo,'quantity'=>$quantity,
                'source_balance_after'=>$newSourceOnHand,'destination_balance_after'=>$newDestOnHand,'message'=>'Stock transfer posted successfully.');
            $this->completePostingIdempotency($brandId,'stock_transfer',$idempotencyKey,$result);$this->commit();return $result;
        }catch(\Throwable $e){$this->rollback();throw $e;}
    }

    /**
     * Post a multi-line Stock In / Stock Out voucher atomically.
     *
     * The existing single-line posting path remains intact for integrations.
     * This method is used by the simplified Stock Control UI when payload.items
     * is present. One voucher is created, every line is validated/locked, and
     * either all balance + ledger changes commit or none do.
     */
    protected function postStockMovementBatch(array $context, array $payload, string $voucherType): array
    {
        if (!in_array($voucherType, array('stock_in', 'stock_out'), true)) {
            throw new \RuntimeException('Unsupported stock posting type.');
        }

        $brandId = $this->scopeBrand($context);
        $contextBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id');
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $voucherDate = trim((string) ($payload['voucher_date'] ?? ''));
        $referenceType = $this->nullIfEmpty($payload['reference_type'] ?? null);
        $referenceId = (int) ($payload['reference_id'] ?? 0);
        $referenceText = trim((string) ($payload['reference_text'] ?? ''));
        $remarks = trim((string) ($payload['remarks'] ?? ''));
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        $rawLines = isset($payload['items']) && is_array($payload['items']) ? array_values($payload['items']) : array();
        $uomRole = $voucherType === 'stock_out' ? 'issue' : 'purchase';
        // Never trust the raw stock-out API to mutate Outwards documents.
        $outwardId = (int) ($payload['outward_issue_id'] ?? 0);
        if ($outwardId > 0 && (empty($context['_outwards_authorized']) || $voucherType !== 'stock_out'
            || $referenceType !== 'inventory_outward' || $referenceId !== $outwardId)) {
            throw new \RuntimeException('Outwards posting requires the authorized handover endpoint.');
        }


        if ($this->brandMissing($brandId)) {
            throw new \RuntimeException('Invalid inventory brand context.');
        }
        if ($warehouseId <= 0) {
            throw new \RuntimeException('Please select a warehouse.');
        }
        if (empty($rawLines)) {
            throw new \RuntimeException('Add at least one item before posting.');
        }
        if (count($rawLines) > 100) {
            throw new \RuntimeException('A stock voucher can contain up to 100 item lines.');
        }
        if ($voucherDate === '') {
            $voucherDate = $this->today();
        }
        if ($referenceText !== '') {
            $remarks = trim($remarks . ($remarks !== '' ? "\n" : '') . 'Reference: ' . $referenceText);
        }

        $itemsTable = $this->tableName('items');
        $balances = $this->tableName('stock_balances');
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');
        $itemMasterModel = new InventoryItemMasterModel();
        $policy = new InventoryItemMasterPolicy();

        $this->beginTransaction();
        try {
            $duplicate = $this->claimPostingIdempotency($brandId, $voucherType, $idempotencyKey, $userId);
            if (is_array($duplicate)) {
                $this->commit();
                return $duplicate;
            }

            $outwardHeldByBalance = array();
            $outwardHeader = array();
            if ($outwardId > 0) {
                $canonical = trim((string) ($context['canonical_brand_id'] ?? ''));
                $outwardHeader = $this->fetchOne(
                    'SELECT * FROM inventory_outward_issues WHERE id=? AND brand_id=? AND branch_id=? LIMIT 1 FOR UPDATE',
                    array($outwardId, $canonical, $contextBranchId)
                );
                if (!$outwardHeader || !in_array($outwardHeader['status'], array('draft','picking'), true)
                    || (int) $outwardHeader['warehouse_id'] !== $warehouseId
                    || (string) ($outwardHeader['work_state'] ?? '') !== 'ready_to_post') {
                    throw new \RuntimeException('Outward is missing, already posted, or assigned to another warehouse.');
                }
                if (($outwardHeader['release_type'] ?? '') !== 'internal') throw new \RuntimeException('Direct Outwards posting requires an approved internal issue.');
                if ($this->fetchOne("SELECT id FROM inventory_logistics_movements WHERE source_outward_id=? AND brand_id=? AND status<>'cancelled' LIMIT 1",array($outwardId,$canonical))) throw new \RuntimeException('A linked Logistics movement must be resolved before direct posting.');
                $permissions = (array) ($context['permissions'] ?? array());
                $manager = in_array('inventory.*',$permissions,true) || in_array('inventory.outwards.manage',$permissions,true);
                if (!$manager) {
                    throw new \RuntimeException('Only a manager may post an approved outward handover.');
                }
                if (trim((string) ($payload['receiver_name'] ?? '')) === '' || trim((string) ($payload['destination'] ?? '')) === '') {
                    throw new \RuntimeException('Receiver and destination are required.');
                }
                $held = $this->fetchAll(
                    "SELECT p.stock_balance_id, SUM(p.picked_qty) AS quantity FROM inventory_outward_pick_allocations p "
                    . "WHERE p.outward_id=? AND p.brand_id=? AND p.pick_status='held' GROUP BY p.stock_balance_id FOR UPDATE",
                    array($outwardId, $canonical)
                );
                foreach ($held as $one) $outwardHeldByBalance[(int) $one['stock_balance_id']] = (float) $one['quantity'];
                if (!$outwardHeldByBalance) throw new \RuntimeException('Nothing has been picked for this outward.');
                // Require exactly the held stock identities; never accept arbitrary client lines.
                $matched = array();
                foreach ($rawLines as $one) {
                    $id = (int) ($one['stock_balance_id'] ?? 0);
                    if ($id > 0) $matched[$id] = (float) ($one['quantity'] ?? 0);
                }
                if (count($matched) !== count($outwardHeldByBalance)) {
                    throw new \RuntimeException('The selected stock does not match reserved picks.');
                }
                foreach ($outwardHeldByBalance as $id => $qty) {
                    if (!isset($matched[$id]) || abs($matched[$id] - $qty) > 0.00001) {
                        throw new \RuntimeException('Picked quantities changed. Refresh and confirm again.');
                    }
                }
            }

            $prepared = array();
            $seenIdentities = array();
            $voucherBranchId = 0;

            foreach ($rawLines as $index => $rawLine) {
                if (!is_array($rawLine)) {
                    throw new \RuntimeException('Invalid item line #' . ($index + 1) . '.');
                }

                $itemId = (int) ($rawLine['item_id'] ?? 0);
                $lineWarehouseId = (int) ($rawLine['warehouse_id'] ?? $warehouseId);
                $locationId = (int) ($rawLine['location_id'] ?? 0);
                $batchId = (int) ($rawLine['batch_id'] ?? 0);
                $serialId = (int) ($rawLine['serial_id'] ?? 0);
                $serialStatusOverride = strtolower(trim((string) ($rawLine['serial_status'] ?? '')));
                $transactionQty = $this->toFloat($rawLine['quantity'] ?? 0);
                $unitCost = $this->toFloat($rawLine['unit_cost'] ?? 0);
                $txnUomId = (int) ($rawLine['transaction_uom_id'] ?? ($rawLine['uom_id'] ?? 0));
                $lineRemarks = trim((string) ($rawLine['remarks'] ?? ''));

                if ($lineWarehouseId !== $warehouseId) {
                    throw new \RuntimeException('All item lines must use the selected warehouse.');
                }
                if ($itemId <= 0) {
                    throw new \RuntimeException('Select an item on line #' . ($index + 1) . '.');
                }
                if ($locationId <= 0) {
                    throw new \RuntimeException('Select a location on line #' . ($index + 1) . '.');
                }
                if ($transactionQty <= 0) {
                    throw new \RuntimeException('Quantity must be greater than zero on line #' . ($index + 1) . '.');
                }

                $scope = $this->validatePostingScope(
                    $brandId,
                    $contextBranchId,
                    $lineWarehouseId,
                    $locationId,
                    str_replace('_', ' ', $voucherType)
                );
                $branchId = \App\Services\ERP\FactorBranchId::normalize($scope['branch_id'] ?? '');
                if ((\App\Services\ERP\FactorBranchId::normalize($voucherBranchId) === '')) {
                    $voucherBranchId = $branchId;
                } elseif ($branchId !== '' && $voucherBranchId !== $branchId) {
                    throw new \RuntimeException('All item lines must belong to the same warehouse branch.');
                }

                $item = $this->fetchOne(
                    "SELECT id, brand_id, unit_id, item_code, item_name, standard_cost, item_type, is_stockable, status,
                            batch_tracking_enabled, serial_tracking_enabled
                     FROM `{$itemsTable}` WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
                    array($itemId, $brandId)
                );
                if (empty($item)) {
                    throw new \RuntimeException('The item on line #' . ($index + 1) . ' is not active or does not exist.');
                }
                $policy->assertStockOperationAllowed($item, $voucherType);

                if ((int) ($item['batch_tracking_enabled'] ?? 0) === 1 && $batchId <= 0) {
                    throw new \RuntimeException('Select a batch / lot for ' . (string) ($item['item_name'] ?? ('line #' . ($index + 1))) . '.');
                }
                $this->validateBatchIdentity($brandId, $itemId, $batchId);
                if ($voucherType === 'stock_out' && $batchId > 0) {
                    $this->assertBatchNotExpiredForIssue($brandId, $itemId, $batchId);
                }
                if ((int) ($item['serial_tracking_enabled'] ?? 0) === 1 && $serialId <= 0) {
                    throw new \RuntimeException('Select a serial number for ' . (string) ($item['item_name'] ?? ('line #' . ($index + 1))) . '.');
                }

                $qtyResolved = $itemMasterModel->resolvePostedQuantity(
                    $context,
                    $itemId,
                    $transactionQty,
                    $txnUomId > 0 ? $txnUomId : null,
                    $uomRole
                );
                $quantity = $this->toFloat($qtyResolved['stock_qty'] ?? $transactionQty);
                if ($quantity <= 0) {
                    throw new \RuntimeException('Converted stock quantity must be greater than zero on line #' . ($index + 1) . '.');
                }
                if ($serialId > 0 && abs($quantity - 1.0) > 0.0001) {
                    throw new \RuntimeException('Serial-controlled items must be posted one serial per line.');
                }
                if ($unitCost <= 0) {
                    $unitCost = $this->toFloat($item['standard_cost'] ?? 0);
                }

                $identityKey = implode(':', array($itemId, $lineWarehouseId, $locationId, $batchId, $serialId));
                if (isset($seenIdentities[$identityKey])) {
                    throw new \RuntimeException('Duplicate item/location/tracking identity found. Combine its quantity into one line.');
                }
                $seenIdentities[$identityKey] = true;

                $serial = array();
                if ($serialId > 0) {
                    $serial = $this->fetchOne(
                        "SELECT id, item_id, batch_id, warehouse_id, location_id, current_status, source_module, reference_type, reference_id
                         FROM `" . $this->tableName('serials') . "`
                         WHERE id = ? AND brand_id = ? LIMIT 1 FOR UPDATE",
                        array($serialId, $brandId)
                    );
                    if (empty($serial) || (int) ($serial['item_id'] ?? 0) !== $itemId) {
                        throw new \RuntimeException('The selected serial on line #' . ($index + 1) . ' does not belong to the item.');
                    }
                    if ($batchId > 0 && !empty($serial['batch_id']) && (int) $serial['batch_id'] !== $batchId) {
                        throw new \RuntimeException('The selected serial does not belong to the selected batch / lot.');
                    }
                    if ($voucherType === 'stock_out') {
                        if ((int) ($serial['warehouse_id'] ?? 0) !== $lineWarehouseId
                            || (int) ($serial['location_id'] ?? 0) !== $locationId
                            || !in_array((string) ($serial['current_status'] ?? ''), array('in_stock', 'reserved'), true)) {
                            throw new \RuntimeException('The selected serial is not available at the selected warehouse/location.');
                        }
                    } else {
                        $this->assertSerialStockInLifecycle(
                            $brandId,
                            $serialId,
                            $serial,
                            (string) ($referenceType ?? ''),
                            $referenceId
                        );
                    }
                }

                $balance = $this->findStockBalanceForUpdate(
                    $brandId,
                    $branchId,
                    $lineWarehouseId,
                    $locationId,
                    $itemId,
                    $batchId,
                    $serialId
                );
                $this->assertNoPendingAuditDamage((int)($balance['id']??0));
                if ($voucherType === 'stock_out' && empty($balance['id'])) {
                    throw new \RuntimeException('No active stock exists for ' . (string) ($item['item_name'] ?? ('line #' . ($index + 1))) . ' at the selected location.');
                }

                $ownReserved = 0.0;
                if ($outwardId > 0) {
                    $balanceId = (int) ($balance['id'] ?? 0);
                    $claimedBalanceId = (int) ($rawLine['stock_balance_id'] ?? 0);
                    if (!$balanceId || $balanceId !== $claimedBalanceId || !isset($outwardHeldByBalance[$balanceId])) {
                        throw new \RuntimeException('Picked stock identity no longer matches the locked balance.');
                    }
                    $ownReserved = $outwardHeldByBalance[$balanceId];
                    if (abs($ownReserved - $quantity) > 0.00001) {
                        throw new \RuntimeException('Picked quantity does not match stock quantity after UOM conversion.');
                    }
                }
                $oldOnHand = $this->toFloat($balance['quantity_on_hand'] ?? 0);
                $oldReserved = $this->toFloat($balance['reserved_quantity'] ?? 0);
                if ($outwardId > 0 && $oldReserved + 0.00001 < $ownReserved) {
                    throw new \RuntimeException('The reserved stock balance is inconsistent.');
                }
                $newReserved = max(0, $oldReserved - $ownReserved);
                $oldAverageCost = $this->toFloat($balance['average_cost'] ?? $unitCost);
                if ($oldAverageCost <= 0) {
                    $oldAverageCost = $unitCost;
                }

                if ($voucherType === 'stock_out') {
                    $available = $oldOnHand - $oldReserved + $ownReserved;
                    if ($available + 0.0000001 < $quantity) {
                        throw new \RuntimeException(
                            'Insufficient available stock for ' . (string) ($item['item_name'] ?? ('line #' . ($index + 1))) .
                            '. Available: ' . number_format($available, 4)
                        );
                    }
                    $newOnHand = $oldOnHand - $quantity;
                    $newAverageCost = $oldAverageCost;
                    $movementType = 'stock_out';
                    $quantityIn = 0.0;
                    $quantityOut = $quantity;
                    $movementUnitCost = $oldAverageCost > 0 ? $oldAverageCost : $unitCost;
                    $fromLocationId = $locationId;
                    $toLocationId = null;
                } else {
                    $newOnHand = $oldOnHand + $quantity;
                    $oldValue = $oldOnHand * $oldAverageCost;
                    $newValue = $quantity * $unitCost;
                    $newAverageCost = $newOnHand > 0 ? (($oldValue + $newValue) / $newOnHand) : $unitCost;
                    $movementType = 'stock_in';
                    $quantityIn = $quantity;
                    $quantityOut = 0.0;
                    $movementUnitCost = $unitCost;
                    $fromLocationId = null;
                    $toLocationId = $locationId;
                }

                $isQuarantineLocation = $this->isQuarantineLocation($brandId, $lineWarehouseId, $locationId);
                $newAvailable = $isQuarantineLocation ? 0.0 : ($newOnHand - $newReserved);
                $newTotalValue = $newOnHand * $newAverageCost;

                $prepared[] = array(
                    'line_no' => $index + 1,
                    'branch_id' => $branchId,
                    'warehouse_id' => $lineWarehouseId,
                    'location_id' => $locationId,
                    'item_id' => $itemId,
                    'batch_id' => $batchId,
                    'serial_id' => $serialId,
                    'serial_status_override' => $serialStatusOverride,
                    'item' => $item,
                    'balance' => $balance,
                    'quantity' => $quantity,
                    'qty_resolved' => $qtyResolved,
                    'movement_type' => $movementType,
                    'quantity_in' => $quantityIn,
                    'quantity_out' => $quantityOut,
                    'movement_unit_cost' => $movementUnitCost,
                    'old_reserved' => $oldReserved,
                    'new_reserved' => $newReserved,
                    'new_on_hand' => $newOnHand,
                    'new_available' => $newAvailable,
                    'new_average_cost' => $newAverageCost,
                    'new_total_value' => $newTotalValue,
                    'from_location_id' => $fromLocationId,
                    'to_location_id' => $toLocationId,
                    'is_quarantine_location' => $isQuarantineLocation,
                    'line_remarks' => $lineRemarks,
                );
            }

            $now = $this->now();
            $voucherNo = $this->generateStockVoucherNo($voucherType === 'stock_in' ? 'SIN' : 'SOUT');
            $voucherId = $this->insertRow($vouchers, array(
                'brand_id' => $brandId,
                'branch_id' => $voucherBranchId !== '' ? $voucherBranchId : null,
                'voucher_no' => $voucherNo,
                'voucher_type' => $voucherType,
                'voucher_date' => $voucherDate,
                'source_module' => 'inventory',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId > 0 ? $referenceId : null,
                'from_warehouse_id' => $voucherType === 'stock_out' ? $warehouseId : null,
                'to_warehouse_id' => $voucherType === 'stock_in' ? $warehouseId : null,
                'approval_status' => 'approved',
                'remarks' => $remarks !== '' ? $remarks : null,
                'status' => 'posted',
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'approved_by_user_id' => $userId > 0 ? $userId : null,
                'approved_at' => $now,
                'posted_by_user_id' => $userId > 0 ? $userId : null,
                'posted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($voucherId <= 0) {
                throw new \RuntimeException('Unable to create stock voucher.');
            }

            $lineResults = array();
            $totalQty = 0.0;
            $totalValue = 0.0;

            foreach ($prepared as $line) {
                $item = $line['item'];
                $lineRemarks = trim((string) ($line['line_remarks'] ?? ''));
                $effectiveRemarks = $lineRemarks !== '' ? $lineRemarks : ($remarks !== '' ? $remarks : null);
                $voucherItemId = $this->insertRow($voucherItems, array(
                    'brand_id' => $brandId,
                    'voucher_id' => $voucherId,
                    'item_id' => $line['item_id'],
                    'batch_id' => $line['batch_id'] > 0 ? $line['batch_id'] : null,
                    'serial_id' => $line['serial_id'] > 0 ? $line['serial_id'] : null,
                    'unit_id' => isset($item['unit_id']) ? (int) $item['unit_id'] : null,
                    'from_location_id' => $line['from_location_id'],
                    'to_location_id' => $line['to_location_id'],
                    'quantity' => $line['quantity'],
                    'transaction_qty' => $this->toFloat($line['qty_resolved']['transaction_qty'] ?? $line['quantity']),
                    'transaction_uom_id' => !empty($line['qty_resolved']['transaction_uom_id']) ? (int) $line['qty_resolved']['transaction_uom_id'] : null,
                    'conversion_factor_applied' => $this->toFloat($line['qty_resolved']['conversion_factor_applied'] ?? 1),
                    'unit_cost' => $line['movement_unit_cost'],
                    'total_value' => $line['quantity'] * $line['movement_unit_cost'],
                    'remarks' => $effectiveRemarks,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                if ($voucherItemId <= 0) {
                    throw new \RuntimeException('Unable to create stock voucher item on line #' . $line['line_no'] . '.');
                }

                $storedBranchId = $this->storedBranchId($line['branch_id']);
                if ($storedBranchId === null) {
                    throw new \RuntimeException('Stock posting requires a canonical branch id on line #' . $line['line_no'] . '.');
                }

                $balance = $line['balance'];
                if (!empty($balance['id'])) {
                    if (!$this->updateRows($balances, array(
                        'quantity_on_hand' => $line['new_on_hand'],
                        'reserved_quantity' => $line['new_reserved'],
                        'available_quantity' => $line['new_available'],
                        'average_cost' => $line['new_average_cost'],
                        'total_value' => $line['new_total_value'],
                        'last_movement_at' => $now,
                        'status' => 'active',
                        'updated_at' => $now,
                    ), array('id' => (int) $balance['id']))) {
                        throw new \RuntimeException('Unable to update stock balance on line #' . $line['line_no'] . '.');
                    }
                    $balanceId = (int) $balance['id'];
                } else {
                    $balanceId = $this->insertRow($balances, array(
                        'brand_id' => $brandId,
                        'branch_id' => $storedBranchId,
                        'warehouse_id' => $line['warehouse_id'],
                        'location_id' => $line['location_id'],
                        'item_id' => $line['item_id'],
                        'batch_id' => $line['batch_id'] > 0 ? $line['batch_id'] : null,
                        'serial_id' => $line['serial_id'] > 0 ? $line['serial_id'] : null,
                        'quantity_on_hand' => $line['new_on_hand'],
                        'reserved_quantity' => $line['new_reserved'],
                        'available_quantity' => $line['new_available'],
                        'average_cost' => $line['new_average_cost'],
                        'total_value' => $line['new_total_value'],
                        'last_movement_at' => $now,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                    if ($balanceId <= 0) {
                        throw new \RuntimeException('Unable to create stock balance on line #' . $line['line_no'] . '.');
                    }
                }

                $ledgerId = $this->insertRow($ledger, array(
                    'brand_id' => $brandId,
                    'branch_id' => $storedBranchId,
                    'warehouse_id' => $line['warehouse_id'],
                    'location_id' => $line['location_id'],
                    'item_id' => $line['item_id'],
                    'batch_id' => $line['batch_id'] > 0 ? $line['batch_id'] : null,
                    'serial_id' => $line['serial_id'] > 0 ? $line['serial_id'] : null,
                    'voucher_id' => $voucherId,
                    'voucher_item_id' => $voucherItemId,
                    'movement_date' => $voucherDate . ' ' . date('H:i:s'),
                    'movement_type' => $line['movement_type'],
                    'source_module' => 'inventory',
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId > 0 ? $referenceId : null,
                    'quantity_in' => $line['quantity_in'],
                    'quantity_out' => $line['quantity_out'],
                    'balance_after' => $line['new_on_hand'],
                    'unit_cost' => $line['movement_unit_cost'],
                    'total_value' => $line['quantity'] * $line['movement_unit_cost'],
                    'remarks' => $effectiveRemarks,
                    'created_by_user_id' => $userId > 0 ? $userId : null,
                    'created_at' => $now,
                ));
                if ($ledgerId <= 0) {
                    throw new \RuntimeException('Unable to create stock ledger row on line #' . $line['line_no'] . '.');
                }

                if ($line['serial_id'] > 0) {
                    $allowed = array('in_stock', 'reserved', 'issued', 'sold', 'quarantined', 'damaged', 'returned', 'scrapped', 'archived');
                    $serialStatus = $voucherType === 'stock_out' ? 'issued' : ($line['is_quarantine_location'] ? 'quarantined' : 'in_stock');
                    if ($voucherType === 'stock_in' && in_array($line['serial_status_override'], $allowed, true)) {
                        $serialStatus = $line['serial_status_override'];
                    }
                    $this->updateRows($this->tableName('serials'), array(
                        'warehouse_id' => $voucherType === 'stock_out' ? null : $line['warehouse_id'],
                        'location_id' => $voucherType === 'stock_out' ? null : $line['location_id'],
                        'current_status' => $serialStatus,
                        'updated_at' => $now,
                    ), array('id' => $line['serial_id'], 'brand_id' => $brandId));
                }

                $lineValue = $line['quantity'] * $line['movement_unit_cost'];
                $totalQty += $line['quantity'];
                $totalValue += $lineValue;
                $lineResults[] = array(
                    'line_no' => $line['line_no'],
                    'voucher_item_id' => $voucherItemId,
                    'ledger_id' => $ledgerId,
                    'balance_id' => $balanceId,
                    'item_id' => $line['item_id'],
                    'quantity' => $line['quantity'],
                    'balance_after' => $line['new_on_hand'],
                    'batch_id' => $line['batch_id'] ?: null,
                    'serial_id' => $line['serial_id'] ?: null,
                    'total_value' => $lineValue,
                );
            }

            if ($outwardId > 0) {
                $canonical = (string) ($context['canonical_brand_id'] ?? '');
                $outwardPicks = $this->fetchAll(
                    "SELECT outward_line_id, SUM(picked_qty) AS qty FROM inventory_outward_pick_allocations "
                    . "WHERE outward_id=? AND brand_id=? AND pick_status='held' GROUP BY outward_line_id",
                    array($outwardId, $canonical)
                );
                foreach ($outwardPicks as $picked) {
                    if (!$this->updateRows('inventory_outward_issue_lines',
                        array('issued_qty'=>(float) $picked['qty'], 'updated_at'=>$this->now()),
                        array('id'=>(int) $picked['outward_line_id'],'outward_id'=>$outwardId))) {
                        throw new \RuntimeException('Unable to record the issued quantities.');
                    }
                }
                if (!$this->executeStatement("UPDATE inventory_outward_pick_allocations SET pick_status='consumed',updated_at=NOW() "
                    . "WHERE outward_id=? AND brand_id=? AND pick_status='held'", array($outwardId,$canonical))) {
                    throw new \RuntimeException('Unable to consume outward reservations.');
                }
                if (!$this->updateRows('inventory_outward_issues', array(
                    'status'=>'posted', 'work_state'=>'posted', 'receiver_name'=>trim((string) $payload['receiver_name']),
                    'destination'=>trim((string) $payload['destination']),
                    'remarks'=>$remarks, 'stock_voucher_id'=>$voucherId, 'stock_voucher_no'=>$voucherNo,
                    'issued_by_user_id'=>$userId,'posted_at'=>$this->now(), 'updated_at'=>$this->now()
                ), array('id'=>$outwardId,'brand_id'=>$canonical,'branch_id'=>$contextBranchId))) {
                    throw new \RuntimeException('Unable to finalize the handover.');
                }
            }

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $voucherBranchId !== '' ? $voucherBranchId : null,
                'user_id' => $userId > 0 ? $userId : null,
                'action_key' => 'inventory.' . $voucherType . '.batch_posted',
                'record_table' => 'inventory_stock_vouchers',
                'record_id' => $voucherId,
                'new_data' => array(
                    'voucher_no' => $voucherNo,
                    'voucher_type' => $voucherType,
                    'warehouse_id' => $warehouseId,
                    'line_count' => count($lineResults),
                    'total_quantity' => $totalQty,
                    'total_value' => $totalValue,
                    'lines' => $lineResults,
                ),
            ));

            $result = array(
                'voucher_id' => $voucherId,
                'voucher_no' => $voucherNo,
                'voucher_type' => $voucherType,
                'line_count' => count($lineResults),
                'total_quantity' => $totalQty,
                'total_value' => $totalValue,
                'lines' => $lineResults,
                'message' => ($voucherType === 'stock_in' ? 'Stock In' : 'Stock Out') . ' posted successfully for ' . count($lineResults) . ' item line(s).',
            );

            $this->completePostingIdempotency($brandId, $voucherType, $idempotencyKey, $result);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }


    protected function postStockMovement(array $context, array $payload, string $voucherType, bool $ownTransaction = true): array
    {
        $brandId = $this->scopeBrand($context);
        $contextBranchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id');

        $itemId = (int) ($payload['item_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $serialId = (int) ($payload['serial_id'] ?? 0);
        $serialStatusOverride = strtolower(trim((string) ($payload['serial_status'] ?? '')));
        $quantity = $this->toFloat($payload['quantity'] ?? 0);
        $unitCost = $this->toFloat($payload['unit_cost'] ?? 0);
        $voucherDate = trim((string) ($payload['voucher_date'] ?? ''));
        $referenceType = $this->nullIfEmpty($payload['reference_type'] ?? null);
        $referenceId = (int) ($payload['reference_id'] ?? 0);
        $remarks = $this->nullIfEmpty($payload['remarks'] ?? null);
        $txnUomId = (int) ($payload['transaction_uom_id'] ?? ($payload['uom_id'] ?? 0));
        $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
        $uomRole = $voucherType === 'stock_out' ? 'issue' : 'purchase';

        if (!in_array($voucherType, array('stock_in','stock_out'), true)) {
            throw new \RuntimeException('Unsupported stock posting type.');
        }
        if ($this->brandMissing($brandId)) throw new \RuntimeException('Invalid inventory brand context.');
        if ($itemId <= 0) throw new \RuntimeException('Please select an item.');
        if ($quantity <= 0) throw new \RuntimeException('Quantity must be greater than zero.');
        if ($voucherDate === '') $voucherDate = $this->today();

        $scope = $this->validatePostingScope($brandId, $contextBranchId, $warehouseId, $locationId, str_replace('_', ' ', $voucherType));
        $branchId = \App\Services\ERP\FactorBranchId::normalize($scope['branch_id'] ?? '');

        $items = $this->tableName('items');
        $balances = $this->tableName('stock_balances');
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');
        $isQuarantineLocation = $this->isQuarantineLocation($brandId, $warehouseId, $locationId);

        $item = $this->fetchOne(
            "SELECT id, brand_id, unit_id, item_code, item_name, standard_cost, item_type, is_stockable, status,
                    batch_tracking_enabled, serial_tracking_enabled
             FROM `{$items}` WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($itemId, $brandId)
        );
        if (empty($item)) throw new \RuntimeException('Selected item is not active or does not exist.');
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($item, $voucherType);

        if ((int) ($item['batch_tracking_enabled'] ?? 0) === 1 && $batchId <= 0) {
            throw new \RuntimeException('Batch / lot identity is required for this item. Use the tracked receiving/issue workflow.');
        }
        $this->validateBatchIdentity($brandId, $itemId, $batchId);
        if ($voucherType === 'stock_out' && $batchId > 0) {
            $this->assertBatchNotExpiredForIssue($brandId, $itemId, $batchId);
        }
        if ((int) ($item['serial_tracking_enabled'] ?? 0) === 1 && $serialId <= 0) {
            throw new \RuntimeException('Serial identity is required for this item. Use the tracked receiving/issue workflow.');
        }

        $qtyResolved = (new InventoryItemMasterModel())->resolvePostedQuantity(
            $context, $itemId, $quantity, $txnUomId > 0 ? $txnUomId : null, $uomRole
        );
        $quantity = $this->toFloat($qtyResolved['stock_qty'] ?? $quantity);
        if ($quantity <= 0) throw new \RuntimeException('Converted stock quantity must be greater than zero.');
        if ($serialId > 0 && abs($quantity - 1.0) > 0.0001) {
            throw new \RuntimeException('A serial-controlled stock movement must post exactly one stock unit.');
        }
        if ($unitCost <= 0) $unitCost = $this->toFloat($item['standard_cost'] ?? 0);

        if ($ownTransaction) $this->beginTransaction();
        try {
            $duplicate = $this->claimPostingIdempotency($brandId, $voucherType, $idempotencyKey, $userId);
            if (is_array($duplicate)) {
                if ($ownTransaction) $this->commit();
                return $duplicate;
            }

            if ($serialId > 0) {
                $serial = $this->fetchOne(
                    "SELECT id, item_id, batch_id, warehouse_id, location_id, current_status, source_module, reference_type, reference_id
                     FROM `" . $this->tableName('serials') . "`
                     WHERE id = ? AND brand_id = ? LIMIT 1 FOR UPDATE",
                    array($serialId, $brandId)
                );
                if (empty($serial) || (int) ($serial['item_id'] ?? 0) !== $itemId) {
                    throw new \RuntimeException('The selected serial does not belong to this item.');
                }
                if ($batchId > 0 && !empty($serial['batch_id']) && (int) $serial['batch_id'] !== $batchId) {
                    throw new \RuntimeException('The selected serial does not belong to the selected batch / lot.');
                }
                if ($voucherType === 'stock_out') {
                    if ((int) ($serial['warehouse_id'] ?? 0) !== $warehouseId
                        || (int) ($serial['location_id'] ?? 0) !== $locationId
                        || !in_array((string) ($serial['current_status'] ?? ''), array('in_stock','reserved'), true)) {
                        throw new \RuntimeException('The selected serial is not available at the selected warehouse/location.');
                    }
                } else {
                    $this->assertSerialStockInLifecycle(
                        $brandId,
                        $serialId,
                        $serial,
                        (string) ($referenceType ?? ''),
                        $referenceId
                    );
                }
            }

            $balance = $this->findStockBalanceForUpdate(
                $brandId, $branchId, $warehouseId, $locationId, $itemId, $batchId, $serialId
            );
            $this->assertNoPendingAuditDamage((int)($balance['id']??0));
            if ($voucherType === 'stock_out' && empty($balance['id'])) {
                throw new \RuntimeException('No active stock balance exists for the selected item identity at this location.');
            }

            $oldOnHand = $this->toFloat($balance['quantity_on_hand'] ?? 0);
            $oldReserved = $this->toFloat($balance['reserved_quantity'] ?? 0);
            $oldAverageCost = $this->toFloat($balance['average_cost'] ?? $unitCost);
            if ($oldAverageCost <= 0) $oldAverageCost = $unitCost;

            if ($voucherType === 'stock_out') {
                $available = $oldOnHand - $oldReserved;
                if ($available < $quantity) {
                    throw new \RuntimeException('Insufficient available stock. Available: ' . number_format($available, 4));
                }
                $newOnHand = $oldOnHand - $quantity;
                $newAverageCost = $oldAverageCost;
                $movementType = 'stock_out';
                $quantityIn = 0.0; $quantityOut = $quantity;
                $movementUnitCost = $oldAverageCost > 0 ? $oldAverageCost : $unitCost;
                $fromWarehouseId = $warehouseId; $toWarehouseId = null;
                $fromLocationId = $locationId; $toLocationId = null;
            } else {
                $newOnHand = $oldOnHand + $quantity;
                $oldValue = $oldOnHand * $oldAverageCost;
                $newValue = $quantity * $unitCost;
                $newAverageCost = $newOnHand > 0 ? (($oldValue + $newValue) / $newOnHand) : $unitCost;
                $movementType = 'stock_in';
                $quantityIn = $quantity; $quantityOut = 0.0;
                $movementUnitCost = $unitCost;
                $fromWarehouseId = null; $toWarehouseId = $warehouseId;
                $fromLocationId = null; $toLocationId = $locationId;
            }

            $newAvailable = $isQuarantineLocation ? 0.0 : ($newOnHand - $oldReserved);
            $newTotalValue = $newOnHand * $newAverageCost;
            $now = $this->now();
            $voucherNo = $this->generateStockVoucherNo($voucherType === 'stock_in' ? 'SIN' : 'SOUT');

            $voucherId = $this->insertRow($vouchers, array(
                'brand_id'=>$brandId,'branch_id'=>$branchId !== '' ? $branchId : null,'voucher_no'=>$voucherNo,
                'voucher_type'=>$voucherType,'voucher_date'=>$voucherDate,'source_module'=>'inventory',
                'reference_type'=>$referenceType,'reference_id'=>$referenceId > 0 ? $referenceId : null,
                'from_warehouse_id'=>$fromWarehouseId,'to_warehouse_id'=>$toWarehouseId,
                'approval_status'=>'approved','remarks'=>$remarks,'status'=>'posted',
                'created_by_user_id'=>$userId > 0 ? $userId : null,'approved_by_user_id'=>$userId > 0 ? $userId : null,
                'approved_at'=>$now,'posted_by_user_id'=>$userId > 0 ? $userId : null,'posted_at'=>$now,
                'created_at'=>$now,'updated_at'=>$now,
            ));
            if ($voucherId <= 0) throw new \RuntimeException('Unable to create stock voucher.');

            $voucherItemId = $this->insertRow($voucherItems, array(
                'brand_id'=>$brandId,'voucher_id'=>$voucherId,'item_id'=>$itemId,
                'batch_id'=>$batchId > 0 ? $batchId : null,'serial_id'=>$serialId > 0 ? $serialId : null,
                'unit_id'=>isset($item['unit_id']) ? (int) $item['unit_id'] : null,
                'from_location_id'=>$fromLocationId,'to_location_id'=>$toLocationId,'quantity'=>$quantity,
                'transaction_qty'=>$this->toFloat($qtyResolved['transaction_qty'] ?? $quantity),
                'transaction_uom_id'=>!empty($qtyResolved['transaction_uom_id']) ? (int) $qtyResolved['transaction_uom_id'] : null,
                'conversion_factor_applied'=>$this->toFloat($qtyResolved['conversion_factor_applied'] ?? 1),
                'unit_cost'=>$movementUnitCost,'total_value'=>$quantity * $movementUnitCost,'remarks'=>$remarks,
                'created_at'=>$now,'updated_at'=>$now,
            ));
            if ($voucherItemId <= 0) throw new \RuntimeException('Unable to create stock voucher item.');

            if (!empty($balance['id'])) {
                if (!$this->updateRows($balances, array(
                    'quantity_on_hand'=>$newOnHand,'available_quantity'=>$newAvailable,'average_cost'=>$newAverageCost,
                    'total_value'=>$newTotalValue,'last_movement_at'=>$now,'status'=>'active','updated_at'=>$now,
                ), array('id'=>(int) $balance['id']))) {
                    throw new \RuntimeException('Unable to update stock balance.');
                }
                $balanceId = (int) $balance['id'];
            } else {
                $balanceId = $this->insertRow($balances, array(
                    'brand_id'=>$brandId,'branch_id'=>$branchId !== '' ? $branchId : null,'warehouse_id'=>$warehouseId,
                    'location_id'=>$locationId,'item_id'=>$itemId,'batch_id'=>$batchId > 0 ? $batchId : null,
                    'serial_id'=>$serialId > 0 ? $serialId : null,'quantity_on_hand'=>$newOnHand,
                    'reserved_quantity'=>$oldReserved,'available_quantity'=>$newAvailable,'average_cost'=>$newAverageCost,
                    'total_value'=>$newTotalValue,'last_movement_at'=>$now,'status'=>'active','created_at'=>$now,'updated_at'=>$now,
                ));
                if ($balanceId <= 0) throw new \RuntimeException('Unable to create stock balance.');
            }

            $ledgerId = $this->insertRow($ledger, array(
                'brand_id'=>$brandId,'branch_id'=>$branchId !== '' ? $branchId : null,'warehouse_id'=>$warehouseId,
                'location_id'=>$locationId,'item_id'=>$itemId,'batch_id'=>$batchId > 0 ? $batchId : null,
                'serial_id'=>$serialId > 0 ? $serialId : null,'voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,
                'movement_date'=>$voucherDate . ' ' . date('H:i:s'),'movement_type'=>$movementType,'source_module'=>'inventory',
                'reference_type'=>$referenceType,'reference_id'=>$referenceId > 0 ? $referenceId : null,
                'quantity_in'=>$quantityIn,'quantity_out'=>$quantityOut,'balance_after'=>$newOnHand,
                'unit_cost'=>$movementUnitCost,'total_value'=>$quantity * $movementUnitCost,'remarks'=>$remarks,
                'created_by_user_id'=>$userId > 0 ? $userId : null,'created_at'=>$now,
            ));
            if ($ledgerId <= 0) throw new \RuntimeException('Unable to create stock ledger row.');

            if ($serialId > 0) {
                $allowed = array('in_stock','reserved','issued','sold','quarantined','damaged','returned','scrapped','archived');
                $serialStatus = $voucherType === 'stock_out' ? 'issued' : ($isQuarantineLocation ? 'quarantined' : 'in_stock');
                if ($voucherType === 'stock_in' && in_array($serialStatusOverride, $allowed, true)) {
                    $serialStatus = $serialStatusOverride;
                }
                $this->updateRows($this->tableName('serials'), array(
                    'warehouse_id'=>$voucherType === 'stock_out' ? null : $warehouseId,
                    'location_id'=>$voucherType === 'stock_out' ? null : $locationId,
                    'current_status'=>$serialStatus,'updated_at'=>$now,
                ), array('id'=>$serialId,'brand_id'=>$brandId));
            }

            $this->addInventoryAuditLog(array(
                'brand_id'=>$brandId,'branch_id'=>$branchId !== '' ? $branchId : null,'user_id'=>$userId > 0 ? $userId : null,
                'action_key'=>'inventory.' . $voucherType . '.posted','record_table'=>'inventory_stock_vouchers','record_id'=>$voucherId,
                'new_data'=>array('voucher_no'=>$voucherNo,'voucher_type'=>$voucherType,'item_id'=>$itemId,
                    'warehouse_id'=>$warehouseId,'location_id'=>$locationId,'batch_id'=>$batchId ?: null,
                    'serial_id'=>$serialId ?: null,'quantity'=>$quantity,'balance_after'=>$newOnHand),
            ));

            $result = array('voucher_id'=>$voucherId,'voucher_item_id'=>$voucherItemId,'ledger_id'=>$ledgerId,
                'balance_id'=>$balanceId,'voucher_no'=>$voucherNo,'quantity'=>$quantity,'balance_after'=>$newOnHand,
                'batch_id'=>$batchId ?: null,'serial_id'=>$serialId ?: null,
                'message'=>$voucherType === 'stock_in' ? 'Stock in posted successfully.' : 'Stock out posted successfully.');
            $this->completePostingIdempotency($brandId, $voucherType, $idempotencyKey, $result);
            if ($ownTransaction) $this->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($ownTransaction) $this->rollback();
            throw $e;
        }
    }


    /**
     * A receipt-created serial is an identity under warehouse custody, but it is
     * not active stock until its linked putaway or exception posting succeeds.
     * Only the authoritative linked workflow may activate these pending states.
     */
    protected function assertSerialStockInLifecycle(
        string $brandId,
        int $serialId,
        array $serial,
        string $referenceType,
        int $referenceId
    ): void {
        $status = (string) ($serial['current_status'] ?? '');

        if ($status === 'receiving_pending_putaway') {
            $ownedByInwards = $referenceType === 'inventory_inward'
                && (string) ($serial['source_module'] ?? '') === 'inventory'
                && (string) ($serial['reference_type'] ?? '') === 'inventory_inward'
                && (int) ($serial['reference_id'] ?? 0) === $referenceId;
            if ($ownedByInwards) {
                return;
            }
            throw new \RuntimeException('This pending serial belongs to another receiving workflow and cannot be activated here.');
        }
        if ($status === 'receiving_pending_quarantine') {
            throw new \RuntimeException('This serial is pending quarantine and cannot be activated from direct Stock In.');
        }

        if (in_array($status, array('in_stock','reserved','quarantined'), true)
            && !empty($serial['warehouse_id'])) {
            throw new \RuntimeException('The selected serial is already active in Inventory.');
        }
        if (in_array($status, array('scrapped','archived'), true)) {
            throw new \RuntimeException('The selected serial is closed and cannot be posted into stock without an authorized lifecycle reversal.');
        }
    }


    /**
     * Validate a warehouse/location pair against the current brand and branch.
     * Direct stock postings must use a real active bin/work location, never a
     * system-managed inbound/outbound staging route.
     */
    protected function validatePostingScope(
        string $brandId,
        $contextBranchId,
        int $warehouseId,
        int $locationId,
        string $operation
    ): array {
        $contextBranchId = $this->requireFactorBranch($contextBranchId);
        if ($warehouseId <= 0 || $locationId <= 0) {
            throw new \RuntimeException('Select an explicit warehouse location for ' . $operation . '.');
        }

        $warehouse = $this->fetchOne(
            "SELECT id, branch_id, warehouse_code, warehouse_name, status
             FROM `" . $this->tableName('warehouses') . "`
             WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($warehouse)) {
            throw new \RuntimeException('Selected warehouse is inactive or does not belong to this brand.');
        }

        $warehouseBranchId = \App\Services\ERP\FactorBranchId::normalize($warehouse['branch_id'] ?? '');
        if ($contextBranchId === '' || $warehouseBranchId === '' || $warehouseBranchId !== $contextBranchId) {
            throw new \RuntimeException('Selected warehouse is not assigned to this Factor branch.');
        }

        $location = $this->fetchOne(
            "SELECT l.id, l.branch_id, l.warehouse_id, l.location_code, l.location_name, l.status,
                    (l.is_receiving_staging = 1 OR l.is_outbound_staging = 1) AS is_default_stage, l.is_quarantine, l.is_qc_hold, l.location_type
             FROM `" . $this->tableName('locations') . "` l
             WHERE l.id = ? AND l.brand_id = ? AND l.warehouse_id = ? AND l.status = 'active'
             LIMIT 1",
            array($locationId, $brandId, $warehouseId)
        );
        if (empty($location)) {
            throw new \RuntimeException('Selected location is inactive or does not belong to the selected warehouse.');
        }
        if ((int) ($location['is_default_stage'] ?? 0) === 1) {
            throw new \RuntimeException('System-managed inbound/outbound staging cannot be used for direct stock posting. Select a real storage or exception location.');
        }
        if (!empty($location['is_quarantine']) || !empty($location['is_qc_hold']) || ($location['location_type']??'')==='employee_custody' || InventoryWarehouseSystemLocationService::isSystemRecoveryCode((string) ($location['location_code'] ?? ''))) {
            throw new \RuntimeException('System recovery locations require the controlled damage and recovery workflow. Direct posting is not allowed.');
        }
        $locationBranchId = \App\Services\ERP\FactorBranchId::normalize($location['branch_id'] ?? '');
        if ($warehouseBranchId !== '' && $locationBranchId !== '' && $locationBranchId !== $warehouseBranchId) {
            throw new \RuntimeException('Selected location belongs to another branch.');
        }

        return array('warehouse' => $warehouse, 'location' => $location, 'branch_id' => $warehouseBranchId);
    }

    protected function validateBatchIdentity(string $brandId, int $itemId, int $batchId): array
    {
        if ($batchId <= 0) {
            return array();
        }
        $batch = $this->fetchOne(
            "SELECT id, item_id, status, expiry_date FROM `" . $this->tableName('batches') . "`
             WHERE id = ? AND brand_id = ? LIMIT 1",
            array($batchId, $brandId)
        );
        if (empty($batch) || (int) ($batch['item_id'] ?? 0) !== $itemId
            || (string) ($batch['status'] ?? '') === 'archived') {
            throw new \RuntimeException('The selected batch / lot does not belong to this item.');
        }
        return $batch;
    }

    /**
     * Manual Stock Control stock-out must fail closed on expired lots.
     * Inbound of expired goods remains allowed through receiving/quarantine paths.
     */
    protected function assertBatchNotExpiredForIssue(string $brandId, int $itemId, int $batchId): void
    {
        $batch = $this->validateBatchIdentity($brandId, $itemId, $batchId);
        if (empty($batch)) {
            return;
        }
        if ((string) ($batch['status'] ?? '') !== 'active') {
            throw new \RuntimeException('Only active batches can be issued.');
        }
        if (!empty($batch['expiry_date']) && (string) $batch['expiry_date'] < $this->today()) {
            throw new \RuntimeException('Expired batches cannot be issued from Stock Control.');
        }
    }

    /**
     * Claim a client-supplied idempotency key inside the posting transaction.
     * A completed duplicate returns the original response; an in-flight
     * duplicate is rejected without creating another voucher.
     */
    protected function claimPostingIdempotency(
        string $brandId,
        string $operationKey,
        string $idempotencyKey,
        int $userId
    ) {
        $idempotencyKey = substr(trim($idempotencyKey), 0, 190);
        if ($idempotencyKey === '') {
            return null;
        }

        $inserted = $this->executeAffectingStatement(
            "INSERT IGNORE INTO inventory_stock_posting_idempotency
                (brand_id, operation_key, idempotency_key, posting_status, created_by_user_id, created_at, updated_at)
             VALUES (?, ?, ?, 'processing', ?, ?, ?)",
            array($brandId, $operationKey, $idempotencyKey, $userId > 0 ? $userId : null, $this->now(), $this->now())
        );
        if ($inserted === 1) {
            return null;
        }

        $existing = $this->fetchOne(
            "SELECT posting_status, result_json
             FROM inventory_stock_posting_idempotency
             WHERE brand_id = ? AND operation_key = ? AND idempotency_key = ?
             LIMIT 1 FOR UPDATE",
            array($brandId, $operationKey, $idempotencyKey)
        );
        if ((string) ($existing['posting_status'] ?? '') === 'completed') {
            $result = json_decode((string) ($existing['result_json'] ?? ''), true);
            if (is_array($result)) {
                $result['idempotent'] = true;
                return $result;
            }
        }

        throw new \RuntimeException('This stock posting request is already being processed. Retry with the same key after the first request completes.');
    }

    protected function completePostingIdempotency(
        string $brandId,
        string $operationKey,
        string $idempotencyKey,
        array $result
    ): void {
        $idempotencyKey = substr(trim($idempotencyKey), 0, 190);
        if ($idempotencyKey === '') {
            return;
        }
        $this->updateRows('inventory_stock_posting_idempotency', array(
            'posting_status' => 'completed',
            'result_json' => json_encode($result),
            'updated_at' => $this->now(),
        ), array(
            'brand_id' => $brandId,
            'operation_key' => $operationKey,
            'idempotency_key' => $idempotencyKey,
        ));
    }

    protected function isQuarantineLocation(string $brandId, int $warehouseId, int $locationId): bool
    {
        if ($this->brandMissing($brandId) || $warehouseId <= 0 || $locationId <= 0) {
            return false;
        }

        $location = $this->fetchOne(
            "SELECT is_quarantine, is_stock_holding, status
             FROM `" . $this->tableName('locations') . "`
             WHERE id = ? AND brand_id = ? AND warehouse_id = ?
             LIMIT 1",
            array($locationId, $brandId, $warehouseId)
        );

        return (string) ($location['status'] ?? '') === 'active'
            && (int) ($location['is_quarantine'] ?? 0) === 1
            && (int) ($location['is_stock_holding'] ?? 0) === 1;
    }

    /** Prevent ordinary stock moves while an identified audit damage row awaits quarantine posting. */
    protected function assertNoPendingAuditDamage(int $balanceId): void
    {
        if ($balanceId<=0) return;
        $pending=$this->fetchOne("SELECT l.id FROM inventory_stock_audit_lines l JOIN inventory_stock_audits a ON a.id=l.audit_id AND a.brand_id=l.brand_id AND a.branch_id=l.branch_id WHERE l.balance_id=? AND l.damaged_qty>0 AND l.damage_case_id IS NULL AND a.status IN ('counting','review') LIMIT 1 FOR UPDATE",[$balanceId]);
        if ($pending) throw new \RuntimeException('Damaged goods on this balance are awaiting Stock Audit approval. Post the quarantine transfer before normal stock operations.');
    }

    protected function findStockBalanceForUpdate(string $brandId, $branchId, int $warehouseId, int $locationId, int $itemId, int $batchId = 0, int $serialId = 0): array
    {
        $branchId = $this->requireFactorBranch($branchId);
        $balances = $this->tableName('stock_balances');
        $where = array(
            'brand_id = ?',
            'branch_id = ?',
            'warehouse_id = ?',
            'item_id = ?',
            "status = 'active'",
        );
        $params = array($brandId, $branchId, $warehouseId, $itemId);
        $where[] = 'COALESCE(batch_id, 0) = ?';
        $params[] = max(0, $batchId);
        $where[] = 'COALESCE(serial_id, 0) = ?';
        $params[] = max(0, $serialId);

        if ($locationId > 0) {
            $where[] = 'location_id = ?';
            $params[] = $locationId;
            $orderBy = 'branch_id DESC, id ASC';
        } else {
            /* Auto source bin: pick any active balance in the selected warehouse,
               preferring rows that actually have available stock. */
            $orderBy = '(quantity_on_hand - reserved_quantity) DESC, location_id IS NULL ASC, branch_id DESC, id ASC';
        }

        return $this->fetchOne(
            "SELECT * FROM `{$balances}` WHERE " . implode(' AND ', $where) . " ORDER BY {$orderBy} LIMIT 1 FOR UPDATE",
            $params
        );
    }

    protected function getDefaultLocationId(string $brandId, $branchId, int $warehouseId): int
    {
        $branchId = $this->requireFactorBranch($branchId);
        if ($warehouseId <= 0) {
            throw new \RuntimeException('A warehouse is required for the branch location.');
        }

        $locations = $this->tableName('locations');
        $where = array('brand_id = ?', 'warehouse_id = ?', 'branch_id = ?', "status = 'active'");
        $params = array($brandId, $warehouseId, $branchId);

        $where[] = "UPPER(COALESCE(location_code, '')) NOT LIKE 'QUARANTINE%'";
        $where[] = "UPPER(COALESCE(location_name, '')) != 'QUARANTINE'";
        $where[] = "UPPER(COALESCE(location_name, '')) NOT LIKE 'QUARANTINE %'";

        $row = $this->fetchOne(
            "SELECT id FROM `{$locations}` WHERE " . implode(' AND ', $where) . " ORDER BY CASE WHEN location_type = 'bin' THEN 0 ELSE 1 END, id ASC LIMIT 1",
            $params
        );

        return isset($row['id']) ? (int) $row['id'] : 0;
    }

    protected function generateStockVoucherNo(string $prefix): string
    {
        return $prefix . '-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }


    protected function mapStockBalanceRow(array $row): array
    {
        $onHand = $this->toFloat($row['quantity_on_hand'] ?? 0);
        $reserved = $this->toFloat($row['reserved_quantity'] ?? 0);
        $available = $this->toFloat($row['available_quantity'] ?? ($onHand - $reserved));
        $reorder = $this->toFloat($row['reorder_level'] ?? 0);
        $statusKey = 'healthy';
        $statusLabel = 'Healthy';
        $statusClass = 'emerald';

        if ($available <= 0 || ($reorder > 0 && $available <= ($reorder / 2))) {
            $statusKey = 'critical';
            $statusLabel = 'Critical';
            $statusClass = 'red';
        } elseif ($reorder > 0 && $available <= $reorder) {
            $statusKey = 'low';
            $statusLabel = 'Low';
            $statusClass = 'amber';
        }

        $tracking = array();
        if ((int) ($row['batch_tracking_enabled'] ?? 0) === 1) {
            $tracking[] = 'Batch';
        }
        if ((int) ($row['serial_tracking_enabled'] ?? 0) === 1) {
            $tracking[] = 'Serial';
        }
        if ((int) ($row['expiry_tracking_enabled'] ?? 0) === 1) {
            $tracking[] = 'Expiry';
        }
        if ((int) ($row['warranty_tracking_enabled'] ?? 0) === 1) {
            $tracking[] = 'Warranty';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($row['brand_id'] ?? ''),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? ''),
            'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
            'location_id' => isset($row['location_id']) ? (int) $row['location_id'] : null,
            'item_id' => (int) ($row['item_id'] ?? 0),
            'batch_id' => isset($row['batch_id']) ? (int) $row['batch_id'] : null,
            'serial_id' => isset($row['serial_id']) ? (int) $row['serial_id'] : null,
            'item_code' => (string) ($row['item_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'item_name' => (string) ($row['item_name'] ?? ''),
            'item_type' => (string) ($row['item_type'] ?? ''),
            'category_id' => isset($row['category_id']) ? (int) $row['category_id'] : null,
            'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
            'unit_name' => (string) ($row['unit_name'] ?? ''),
            'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
            'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
            'warehouse_type' => (string) ($row['warehouse_type'] ?? ''),
            'location_code' => (string) ($row['location_code'] ?? ''),
            'location_name' => (string) ($row['location_name'] ?? 'Default Location'),
            'location_type' => (string) ($row['location_type'] ?? ''),
            'zone_name' => (string) ($row['zone_name'] ?? ''),
            'rack_name' => (string) ($row['rack_name'] ?? ''),
            'bin_name' => (string) ($row['bin_name'] ?? ''),
            'quantity_on_hand' => $onHand,
            'reserved_quantity' => $reserved,
            'available_quantity' => $available,
            'average_cost' => $this->toFloat($row['average_cost'] ?? 0),
            'total_value' => $this->toFloat($row['total_value'] ?? 0),
            'reorder_level' => $reorder,
            'last_movement_at' => (string) ($row['last_movement_at'] ?? ''),
            'tracking_label' => empty($tracking) ? 'None' : implode(' / ', $tracking),
            'stock_status' => $statusKey,
            'stock_status_label' => $statusLabel,
            'stock_status_class' => $statusClass,
        );
    }

    protected function mapLedgerRow(array $row): array
    {
        $movementType = (string) ($row['movement_type'] ?? 'opening');
        $typeMeta = $this->movementTypeMeta($movementType);
        $reason = strtolower((string) ($row['reference_type'] ?? ''));
        $reasonLabels = array(
            'erp_request' => 'Request Fulfillment',
            'opening_stock' => 'Opening Stock',
            'production_issue' => 'Production Issue',
            'production_receipt' => 'Production Receipt',
            'return' => 'Return',
            'purchase_receipt' => 'Purchase / Received Stock',
            'internal_issue' => 'Internal Issue',
            'sales_issue' => 'Sales Issue',
            'damage_consumption' => 'Damage / Consumption',
            'manual_stock_in' => 'Manual Stock In',
            'manual_stock_out' => 'Manual Stock Out',
            'other' => 'Other Stock Movement',
        );
        if (isset($reasonLabels[$reason])) {
            $typeMeta['label'] = $reasonLabels[$reason];
        }
        $voucherNo = (string) ($row['voucher_no'] ?? '');
        if ($voucherNo === '') {
            $voucherNo = 'LED-' . str_pad((string) ($row['id'] ?? 0), 5, '0', STR_PAD_LEFT);
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? ''),
            'warehouse_id' => (int) ($row['warehouse_id'] ?? 0),
            'location_id' => isset($row['location_id']) ? (int) $row['location_id'] : null,
            'item_id' => (int) ($row['item_id'] ?? 0),
            'voucher_id' => isset($row['voucher_id']) ? (int) $row['voucher_id'] : null,
            'voucher_item_id' => isset($row['voucher_item_id']) ? (int) $row['voucher_item_id'] : null,
            'voucher_no' => $voucherNo,
            'voucher_type' => (string) ($row['voucher_type'] ?? ''),
            'voucher_status' => (string) ($row['voucher_status'] ?? ''),
            'movement_date' => (string) ($row['movement_date'] ?? ''),
            'movement_type' => $movementType,
            'movement_type_label' => $typeMeta['label'],
            'movement_type_class' => $typeMeta['class'],
            'source_module' => (string) ($row['source_module'] ?? ''),
            'reference_type' => (string) ($row['reference_type'] ?? ''),
            'reference_id' => isset($row['reference_id']) ? (int) $row['reference_id'] : null,
            'quantity_in' => $this->toFloat($row['quantity_in'] ?? 0),
            'quantity_out' => $this->toFloat($row['quantity_out'] ?? 0),
            'balance_after' => $this->toFloat($row['balance_after'] ?? 0),
            'unit_cost' => $this->toFloat($row['unit_cost'] ?? 0),
            'total_value' => $this->toFloat($row['total_value'] ?? 0),
            'remarks' => (string) ($row['remarks'] ?? ''),
            'item_code' => (string) ($row['item_code'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'item_name' => (string) ($row['item_name'] ?? ''),
            'item_type' => (string) ($row['item_type'] ?? ''),
            'category_id' => isset($row['category_id']) ? (int) $row['category_id'] : null,
            'category_name' => (string) ($row['category_name'] ?? 'Uncategorised'),
            'unit_name' => (string) ($row['unit_name'] ?? ''),
            'unit_short_name' => (string) ($row['unit_short_name'] ?? ''),
            'warehouse_code' => (string) ($row['warehouse_code'] ?? ''),
            'warehouse_name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
            'location_code' => (string) ($row['location_code'] ?? ''),
            'location_name' => (string) ($row['location_name'] ?? 'Default Location'),
            'batch_no' => (string) ($row['batch_no'] ?? ''),
            'serial_no' => (string) ($row['serial_no'] ?? ''),
            'expiry_date' => (string) ($row['expiry_date'] ?? ''),
            'created_by_user_id' => isset($row['created_by_user_id']) ? (int) $row['created_by_user_id'] : null,
            'user_label' => !empty($row['created_by_user_id']) ? ('User #' . (int) $row['created_by_user_id']) : 'System',
        );
    }

    protected function buildWarehouseRowsSummary(array $rows): array
    {
        $summary = array(
            'balance_rows' => count($rows),
            'item_count' => 0,
            'warehouse_count' => 0,
            'total_on_hand' => 0.0,
            'total_reserved' => 0.0,
            'total_available' => 0.0,
            'total_value' => 0.0,
            'low_count' => 0,
            'critical_count' => 0,
        );
        $itemIds = array();
        $warehouseIds = array();

        foreach ($rows as $row) {
            $itemIds[(int) $row['item_id']] = true;
            $warehouseIds[(int) $row['warehouse_id']] = true;
            $summary['total_on_hand'] += $this->toFloat($row['quantity_on_hand'] ?? 0);
            $summary['total_reserved'] += $this->toFloat($row['reserved_quantity'] ?? 0);
            $summary['total_available'] += $this->toFloat($row['available_quantity'] ?? 0);
            $summary['total_value'] += $this->toFloat($row['total_value'] ?? 0);
            if (($row['stock_status'] ?? '') === 'low') {
                $summary['low_count']++;
            }
            if (($row['stock_status'] ?? '') === 'critical') {
                $summary['critical_count']++;
            }
        }

        $summary['item_count'] = count($itemIds);
        $summary['warehouse_count'] = count($warehouseIds);

        return $summary;
    }

    protected function buildLedgerRowsSummary(array $rows): array
    {
        $summary = array(
            'movement_count' => count($rows),
            'total_stock_in' => 0.0,
            'total_stock_out' => 0.0,
            'adjustment_count' => 0,
            'reservation_count' => 0,
        );

        foreach ($rows as $row) {
            $summary['total_stock_in'] += $this->toFloat($row['quantity_in'] ?? 0);
            $summary['total_stock_out'] += $this->toFloat($row['quantity_out'] ?? 0);
            $type = (string) ($row['movement_type'] ?? '');
            if (in_array($type, array('adjustment_in', 'adjustment_out', 'physical_count_adjustment'), true)) {
                $summary['adjustment_count']++;
            }
            if (in_array($type, array('reservation', 'reservation_release'), true)) {
                $summary['reservation_count']++;
            }
        }

        return $summary;
    }

    protected function movementTypes(): array
    {
        $types = array();
        foreach (array('opening', 'stock_in', 'stock_out', 'transfer_in', 'transfer_out', 'adjustment_in', 'adjustment_out', 'reservation', 'reservation_release', 'physical_count_adjustment') as $key) {
            $meta = $this->movementTypeMeta($key);
            $types[] = array('key' => $key, 'label' => $meta['label'], 'class' => $meta['class']);
        }

        return $types;
    }

    protected function movementTypeMeta(string $type): array
    {
        $map = array(
            'opening' => array('label' => 'Opening', 'class' => 'blue'),
            'stock_in' => array('label' => 'Stock In', 'class' => 'emerald'),
            'stock_out' => array('label' => 'Stock Out', 'class' => 'red'),
            'transfer_in' => array('label' => 'Transfer In', 'class' => 'violet'),
            'transfer_out' => array('label' => 'Transfer Out', 'class' => 'violet'),
            'adjustment_in' => array('label' => 'Adjustment In', 'class' => 'amber'),
            'adjustment_out' => array('label' => 'Adjustment Out', 'class' => 'amber'),
            'reservation' => array('label' => 'Reservation', 'class' => 'cyan'),
            'reservation_release' => array('label' => 'Reservation Release', 'class' => 'cyan'),
            'physical_count_adjustment' => array('label' => 'Physical Count', 'class' => 'amber'),
        );

        return $map[$type] ?? array('label' => ucwords(str_replace('_', ' ', $type)), 'class' => 'slate');
    }

    protected function appendBranchFilter(array &$where, array &$params, string $alias, $branchId): void
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            $where[] = '1 = 0';
            return;
        }

        $prefix = $alias !== '' ? $alias . '.' : '';
        $where[] = $prefix . 'branch_id = ?';
        $params[] = $branchId;
    }

    /**
     * Canonical Factor branch id, or null when the value is empty or numeric.
     * A string such as BH26NDX76FG5 must not be compared with 0: PHP 7.4
     * casts it to 0 and would store a NULL branch.
     *
     * @param mixed $value
     * @return string|null
     */
    protected function storedBranchId($value): ?string
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($value);
        return $branchId !== '' ? $branchId : null;
    }

    /**
     * Stock Ledger "All authorized branches" uses only the branch ids already
     * placed on the context by the Inventory access layer. An empty list is
     * denied. It is never expanded to every branch of the brand.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $filters
     */
    protected function appendContextBranchFilter(array &$where, array &$params, string $alias, array $context, $branchId, array $filters = array()): void
    {
        $requested = strtolower(trim((string) ($filters['branch_scope'] ?? ($context['branch_scope'] ?? ''))));
        if ($requested !== 'authorized') {
            $this->appendBranchFilter($where, $params, $alias, $branchId);
            return;
        }

        $allowed = isset($context['authorized_branch_ids']) && is_array($context['authorized_branch_ids'])
            ? $context['authorized_branch_ids']
            : array();
        $clean = array();
        foreach ($allowed as $candidate) {
            $candidate = \App\Services\ERP\FactorBranchId::normalize($candidate);
            if ($candidate !== '') {
                $clean[$candidate] = $candidate;
            }
        }
        if (!$clean) {
            $where[] = '1 = 0';
            return;
        }

        $prefix = $alias !== '' ? $alias . '.' : '';
        $where[] = $prefix . 'branch_id IN (' . implode(', ', array_fill(0, count($clean), '?')) . ')';
        foreach ($clean as $candidate) {
            $params[] = $candidate;
        }
    }

    /**
     * Post only the Logistics lines that were locked by the handover.
     * Caller owns the database transaction. A repeated key returns the voucher
     * already stored for that movement and does not post again.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $spec
     * @return array<string,mixed>
     */
    public function postLogisticsAllocation(array $context, array $spec): array
    {
        if (empty($context['_logistics_authorized'])) {
            throw new \RuntimeException('Logistics stock posting requires the handover service.');
        }
        $treatment = (string) ($spec['treatment'] ?? '');
        if (!in_array($treatment, array('stock_out', 'custody_transfer', 'internal_transfer'), true)) {
            throw new \RuntimeException('This handover has no implemented stock treatment.');
        }
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($spec['branch_id'] ?? '');
        $userId = (int) ($context['user_id'] ?? 0);
        $movementId = (int) ($spec['movement_id'] ?? 0);
        $outwardId = (int) ($spec['outward_id'] ?? 0);
        $warehouseId = (int) ($spec['warehouse_id'] ?? 0);
        $custodyLocationId = (int) ($spec['custody_location_id'] ?? 0);
        $idempotencyKey = substr(trim((string) ($spec['idempotency_key'] ?? '')), 0, 180);
        $lines = isset($spec['lines']) && is_array($spec['lines']) ? $spec['lines'] : array();
        if ($this->brandMissing($brandId) || $branchId === '' || $movementId <= 0 || $outwardId <= 0 || $warehouseId <= 0 || $idempotencyKey === '' || !$lines) {
            throw new \RuntimeException('Logistics posting is missing the movement, branch, warehouse, or lines.');
        }
        $destWarehouseId = (int) ($spec['destination_warehouse_id'] ?? 0);
        $destBranchId = \App\Services\ERP\FactorBranchId::normalize($spec['destination_branch_id'] ?? '');
        $destLocationId = (int) ($spec['destination_location_id'] ?? 0);
        if ($treatment === 'custody_transfer' && $custodyLocationId <= 0) {
            throw new \RuntimeException('Employee custody needs a custody location in the source warehouse.');
        }
        if ($treatment === 'internal_transfer' && ($destWarehouseId <= 0 || $destBranchId === '' || $destLocationId <= 0)) {
            throw new \RuntimeException('A branch or warehouse transfer needs a destination warehouse, branch and location.');
        }
        if ($treatment === 'internal_transfer' && $destWarehouseId === $warehouseId && $destLocationId <= 0) {
            throw new \RuntimeException('The destination location must be different from the source bin.');
        }
        $holdsStock = $treatment === 'custody_transfer' || $treatment === 'internal_transfer';
        $holdWarehouse = $treatment === 'internal_transfer' ? $destWarehouseId : $warehouseId;
        $holdBranch = $treatment === 'internal_transfer' ? $destBranchId : $branchId;
        $holdLocation = $treatment === 'internal_transfer' ? $destLocationId : $custodyLocationId;

        $duplicate = $this->claimPostingIdempotency($brandId, 'logistics_allocation', $idempotencyKey, $userId);
        if (is_array($duplicate)) {
            return $duplicate;
        }

        $balances = $this->tableName('stock_balances');
        $vouchers = $this->tableName('stock_vouchers');
        $voucherItems = $this->tableName('stock_voucher_items');
        $ledger = $this->tableName('stock_ledger');
        $canonical = trim((string) ($context['canonical_brand_id'] ?? $brandId));
        $now = $this->now();
        $voucherDate = $this->today();
        $remarks = substr(trim((string) ($spec['remarks'] ?? '')), 0, 3000);
        $voucherType = $treatment === 'stock_out' ? 'stock_out' : 'transfer';
        $voucherPrefix = $treatment === 'stock_out' ? 'SOUT' : ($treatment === 'internal_transfer' ? 'XFER' : 'CTY');
        $voucherNo = $this->generateStockVoucherNo($voucherPrefix);
        $prepared = array();
        $seenSerial = array();

        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new \RuntimeException('A handover line is invalid.');
            }
            $qty = round((float) ($line['quantity'] ?? 0), 4);
            $balanceId = (int) ($line['stock_balance_id'] ?? 0);
            $pickId = (int) ($line['outward_pick_id'] ?? 0);
            $serialId = (int) ($line['serial_id'] ?? 0);
            if ($qty <= 0 || $balanceId <= 0 || $pickId <= 0) {
                throw new \RuntimeException('Each posted handover line needs a reserved pick and a quantity.');
            }
            if ($serialId > 0) {
                if (abs($qty - 1.0) > 0.0001) {
                    throw new \RuntimeException('A serial-controlled handover must be exactly one unit.');
                }
                if (isset($seenSerial[$serialId])) {
                    throw new \RuntimeException('The same serial was submitted twice.');
                }
                $seenSerial[$serialId] = true;
            }
            $source = $this->fetchOne(
                "SELECT * FROM `{$balances}` WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' LIMIT 1 FOR UPDATE",
                array($balanceId, $brandId, $branchId, $warehouseId)
            );
            if (empty($source['id'])) {
                throw new \RuntimeException('Reserved stock for this handover is no longer in the source warehouse.');
            }
            $this->assertNoPendingAuditDamage((int)$source['id']);
            $pick = $this->fetchOne(
                "SELECT * FROM inventory_outward_pick_allocations WHERE id=? AND outward_id=? AND stock_balance_id=? AND pick_status='held' LIMIT 1 FOR UPDATE",
                array($pickId, $outwardId, $balanceId)
            );
            if (!$pick || (float) $pick['picked_qty'] + 0.00001 < $qty) {
                throw new \RuntimeException('The reserved outward quantity changed. Refresh the handover.');
            }
            $onHand = (float) $source['quantity_on_hand'];
            $reserved = (float) $source['reserved_quantity'];
            if ($onHand + 0.00001 < $qty || $reserved + 0.00001 < $qty) {
                throw new \RuntimeException('Warehouse stock or its reservation cannot cover this handover.');
            }
            $prepared[] = array(
                'source' => $source,
                'pick' => $pick,
                'quantity' => $qty,
                'serial_id' => $serialId,
                'batch_id' => (int) ($source['batch_id'] ?? 0),
                'item_id' => (int) $source['item_id'],
                'location_id' => (int) $source['location_id'],
                'line_id' => (int) $pick['outward_line_id'],
                'cost' => (float) $source['average_cost'],
            );
        }

        $voucherId = $this->insertRow($vouchers, array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'voucher_no' => $voucherNo,
            'voucher_type' => $voucherType,
            'voucher_date' => $voucherDate,
            'source_module' => 'inventory',
            'reference_type' => 'inventory_logistics_movement',
            'reference_id' => $movementId,
            'from_warehouse_id' => $warehouseId,
            'to_warehouse_id' => $holdsStock ? $holdWarehouse : null,
            'approval_status' => 'approved',
            'remarks' => $remarks !== '' ? $remarks : null,
            'status' => 'posted',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'approved_by_user_id' => $userId > 0 ? $userId : null,
            'approved_at' => $now,
            'posted_by_user_id' => $userId > 0 ? $userId : null,
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($voucherId <= 0) {
            throw new \RuntimeException('Unable to create the handover stock voucher.');
        }

        foreach ($prepared as $line) {
            $source = $this->fetchOne(
                "SELECT * FROM `{$balances}` WHERE id=? LIMIT 1 FOR UPDATE",
                array((int) $line['source']['id'])
            );
            if (empty($source['id'])) {
                throw new \RuntimeException('Reserved stock disappeared during posting.');
            }
            $qty = (float) $line['quantity'];
            $newOnHand = round((float) $source['quantity_on_hand'] - $qty, 4);
            $newReserved = round((float) $source['reserved_quantity'] - $qty, 4);
            if ($newOnHand < -0.00001 || $newReserved < -0.00001) {
                throw new \RuntimeException('Stock would become negative.');
            }
            $newAvailable = round($newOnHand - $newReserved, 4);
            $cost = (float) $line['cost'];
            $changed = $this->executeAffectingStatement(
                "UPDATE `{$balances}` SET quantity_on_hand=?, reserved_quantity=?, available_quantity=?, total_value=?, last_movement_at=?, updated_at=? WHERE id=? AND quantity_on_hand>=? AND reserved_quantity>=?",
                array($newOnHand, $newReserved, $newAvailable, $newOnHand * $cost, $now, $now, (int) $source['id'], $qty, $qty)
            );
            if ($changed !== 1) {
                throw new \RuntimeException('The source stock balance changed during posting.');
            }
            $destBalanceId = 0;
            $destOnHand = 0.0;
            if ($holdsStock) {
                $dest = $this->fetchOne(
                    "SELECT * FROM `{$balances}` WHERE brand_id=? AND warehouse_id=? AND location_id=? AND item_id=? AND COALESCE(batch_id,0)=? AND COALESCE(serial_id,0)=? AND status='active' LIMIT 1 FOR UPDATE",
                    array($brandId, $holdWarehouse, $holdLocation, (int) $line['item_id'], (int) $line['batch_id'], (int) $line['serial_id'])
                );
                if (!empty($dest['id']) && (int) $dest['id'] === (int) $source['id']) {
                    throw new \RuntimeException('Custody location resolved to the source bin.');
                }
                if (!empty($dest['id'])) {
                    $destOnHand = round((float) $dest['quantity_on_hand'] + $qty, 4);
                    $destReserved = (float) $dest['reserved_quantity'];
                    $destAvailable = round($destOnHand - $destReserved, 4);
                    $destCost = (float) $dest['average_cost'];
                    if ($destCost <= 0) {
                        $destCost = $cost;
                    }
                    $blended = $destOnHand > 0 ? (((float) $dest['quantity_on_hand'] * $destCost) + ($qty * $cost)) / $destOnHand : $cost;
                    if ($this->executeAffectingStatement(
                        "UPDATE `{$balances}` SET quantity_on_hand=?, available_quantity=?, average_cost=?, total_value=?, last_movement_at=?, updated_at=? WHERE id=?",
                        array($destOnHand, $destAvailable, $blended, $destOnHand * $blended, $now, $now, (int) $dest['id'])
                    ) !== 1) {
                        throw new \RuntimeException('Unable to add employee custody stock.');
                    }
                    $destBalanceId = (int) $dest['id'];
                } else {
                    $destOnHand = $qty;
                    $destBalanceId = $this->insertRow($balances, array(
                        'brand_id' => $brandId,
                        'branch_id' => $holdBranch,
                        'warehouse_id' => $holdWarehouse,
                        'location_id' => $holdLocation,
                        'item_id' => (int) $line['item_id'],
                        'batch_id' => (int) $line['batch_id'] > 0 ? (int) $line['batch_id'] : null,
                        'serial_id' => (int) $line['serial_id'] > 0 ? (int) $line['serial_id'] : null,
                        'quantity_on_hand' => $qty,
                        'reserved_quantity' => 0,
                        'available_quantity' => $qty,
                        'average_cost' => $cost,
                        'total_value' => $qty * $cost,
                        'last_movement_at' => $now,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                    if ($destBalanceId <= 0) {
                        throw new \RuntimeException('Unable to open the employee custody balance.');
                    }
                }
            }

            $fromLocation = (int) $line['location_id'];
            $toLocation = $holdsStock ? $holdLocation : null;
            $voucherItemId = $this->insertRow($voucherItems, array(
                'brand_id' => $brandId,
                'voucher_id' => $voucherId,
                'item_id' => (int) $line['item_id'],
                'batch_id' => (int) $line['batch_id'] > 0 ? (int) $line['batch_id'] : null,
                'serial_id' => (int) $line['serial_id'] > 0 ? (int) $line['serial_id'] : null,
                'from_location_id' => $fromLocation,
                'to_location_id' => $toLocation,
                'quantity' => $qty,
                'unit_cost' => $cost,
                'total_value' => $qty * $cost,
                'remarks' => $remarks !== '' ? $remarks : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($voucherItemId <= 0) {
                throw new \RuntimeException('Unable to write a handover voucher line.');
            }
            $outType = $holdsStock ? 'transfer_out' : 'stock_out';
            $sourceLedger = $this->insertRow($ledger, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'warehouse_id' => $warehouseId,
                'location_id' => $fromLocation,
                'item_id' => (int) $line['item_id'],
                'batch_id' => (int) $line['batch_id'] > 0 ? (int) $line['batch_id'] : null,
                'serial_id' => (int) $line['serial_id'] > 0 ? (int) $line['serial_id'] : null,
                'voucher_id' => $voucherId,
                'voucher_item_id' => $voucherItemId,
                'movement_date' => $now,
                'movement_type' => $outType,
                'source_module' => 'inventory',
                'reference_type' => 'inventory_logistics_movement',
                'reference_id' => $movementId,
                'quantity_in' => 0,
                'quantity_out' => $qty,
                'balance_after' => $newOnHand,
                'unit_cost' => $cost,
                'total_value' => $qty * $cost,
                'remarks' => $remarks !== '' ? $remarks : null,
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $now,
            ));
            if ($sourceLedger <= 0) {
                throw new \RuntimeException('Unable to write the source stock ledger row.');
            }
            if ($holdsStock) {
                $destLedger = $this->insertRow($ledger, array(
                    'brand_id' => $brandId,
                    'branch_id' => $holdBranch,
                    'warehouse_id' => $holdWarehouse,
                    'location_id' => $holdLocation,
                    'item_id' => (int) $line['item_id'],
                    'batch_id' => (int) $line['batch_id'] > 0 ? (int) $line['batch_id'] : null,
                    'serial_id' => (int) $line['serial_id'] > 0 ? (int) $line['serial_id'] : null,
                    'voucher_id' => $voucherId,
                    'voucher_item_id' => $voucherItemId,
                    'movement_date' => $now,
                    'movement_type' => 'transfer_in',
                    'source_module' => 'inventory',
                    'reference_type' => 'inventory_logistics_movement',
                    'reference_id' => $movementId,
                    'quantity_in' => $qty,
                    'quantity_out' => 0,
                    'balance_after' => $destOnHand,
                    'unit_cost' => $cost,
                    'total_value' => $qty * $cost,
                    'remarks' => $remarks !== '' ? $remarks : null,
                    'created_by_user_id' => $userId > 0 ? $userId : null,
                    'created_at' => $now,
                ));
                if ($destLedger <= 0) {
                    throw new \RuntimeException('Unable to write the custody stock ledger row.');
                }
                if ((int) $line['serial_id'] > 0) {
                    $this->updateRows($this->tableName('serials'), array(
                        'warehouse_id' => $holdWarehouse,
                        'location_id' => $holdLocation,
                        'current_status' => 'in_stock',
                        'updated_at' => $now,
                    ), array('id' => (int) $line['serial_id'], 'brand_id' => $brandId));
                }
            } elseif ((int) $line['serial_id'] > 0) {
                $this->updateRows($this->tableName('serials'), array(
                    'warehouse_id' => null,
                    'location_id' => null,
                    'current_status' => 'issued',
                    'updated_at' => $now,
                ), array('id' => (int) $line['serial_id'], 'brand_id' => $brandId));
            }

            $pick = $line['pick'];
            $left = round((float) $pick['picked_qty'] - $qty, 4);
            if ($left <= 0.00001) {
                if (!$this->updateRows('inventory_outward_pick_allocations', array(
                    'picked_qty' => $qty,
                    'pick_status' => 'consumed',
                    'updated_at' => $now,
                ), array('id' => (int) $pick['id']))) {
                    throw new \RuntimeException('Unable to consume the outward reservation.');
                }
            } else {
                if (!$this->updateRows('inventory_outward_pick_allocations', array(
                    'picked_qty' => $left,
                    'updated_at' => $now,
                ), array('id' => (int) $pick['id']))) {
                    throw new \RuntimeException('Unable to reduce the remaining outward reservation.');
                }
            }
            if ($treatment === 'stock_out') {
                $issueLine = $this->fetchOne(
                    'SELECT id, issued_qty FROM inventory_outward_issue_lines WHERE id=? AND outward_id=? LIMIT 1 FOR UPDATE',
                    array((int) $line['line_id'], $outwardId)
                );
                $issued = round((float) ($issueLine['issued_qty'] ?? 0) + $qty, 4);
                if (!$this->updateRows('inventory_outward_issue_lines', array(
                    'issued_qty' => $issued,
                    'updated_at' => $now,
                ), array('id' => (int) $line['line_id'], 'outward_id' => $outwardId))) {
                    throw new \RuntimeException('Unable to record the issued quantity.');
                }
            }
        }

        $remaining = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM inventory_outward_pick_allocations WHERE outward_id=? AND brand_id=? AND pick_status='held' AND picked_qty>0",
            array($outwardId, $canonical)
        );
        $fullyDone = (int) ($remaining['total'] ?? 0) === 0;
        if ($treatment === 'stock_out' && $fullyDone) {
            if (!$this->updateRows('inventory_outward_issues', array(
                'status' => 'posted',
                'work_state' => 'posted',
                'receiver_name' => substr(trim((string) ($spec['receiver_name'] ?? '')), 0, 160),
                'destination' => substr(trim((string) ($spec['destination'] ?? '')), 0, 200),
                'stock_voucher_id' => $voucherId,
                'stock_voucher_no' => $voucherNo,
                'issued_by_user_id' => $userId,
                'posted_at' => $now,
                'updated_at' => $now,
            ), array('id' => $outwardId, 'brand_id' => $canonical, 'branch_id' => $branchId))) {
                throw new \RuntimeException('Unable to mark the outward as posted.');
            }
        } elseif ($treatment === 'custody_transfer' && $fullyDone) {
            $this->updateRows('inventory_outward_issues', array(
                'work_state' => 'custody_transferred',
                'updated_at' => $now,
            ), array('id' => $outwardId, 'brand_id' => $canonical));
        } elseif ($treatment === 'internal_transfer' && $fullyDone) {
            $this->updateRows('inventory_outward_issues', array(
                'work_state' => 'transferred',
                'updated_at' => $now,
            ), array('id' => $outwardId, 'brand_id' => $canonical));
        }

        $result = array(
            'voucher_id' => $voucherId,
            'voucher_no' => $voucherNo,
            'voucher_type' => $voucherType,
            'treatment' => $treatment,
            'fully_posted' => $treatment === 'stock_out' && $fullyDone ? 1 : 0,
            'message' => $treatment === 'custody_transfer'
                ? 'Stock transferred into employee custody.'
                : ($treatment === 'internal_transfer'
                    ? 'Stock transferred to the destination warehouse. Company stock was not issued.'
                    : 'Permanent issue posted for the handed quantity only.'),
        );
        $this->completePostingIdempotency($brandId, 'logistics_allocation', $idempotencyKey, $result);
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'user_id' => $userId > 0 ? $userId : null,
            'action_key' => 'inventory.logistics.stock_posted',
            'record_table' => 'inventory_stock_vouchers',
            'record_id' => $voucherId,
            'new_data' => $result,
        ));
        return $result;
    }

    public function receiveLogisticsCustody(array $context, array $spec): array
    {
        if (empty($context['_logistics_authorized'])) {
            throw new \RuntimeException('A custody return must be posted by Logistics.');
        }
        $mode = (string) ($spec['mode'] ?? 'return');
        if (!in_array($mode, array('return', 'write_off'), true)) {
            throw new \RuntimeException('That custody resolution is not supported.');
        }
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($spec['branch_id'] ?? '');
        $userId = (int) ($context['user_id'] ?? 0);
        $movementId = (int) ($spec['movement_id'] ?? 0);
        $warehouseId = (int) ($spec['warehouse_id'] ?? 0);
        $custodyLocationId = (int) ($spec['custody_location_id'] ?? 0);
        $sourceLocationId = (int) ($spec['source_location_id'] ?? 0);
        $itemId = (int) ($spec['item_id'] ?? 0);
        $batchId = (int) ($spec['batch_id'] ?? 0);
        $serialId = (int) ($spec['serial_id'] ?? 0);
        $qty = round((float) ($spec['quantity'] ?? 0), 4);
        $key = substr(trim((string) ($spec['idempotency_key'] ?? '')), 0, 180);
        if ($this->brandMissing($brandId) || $branchId === '' || $movementId <= 0 || $warehouseId <= 0 || $custodyLocationId <= 0 || $itemId <= 0 || $qty <= 0 || $key === '') {
            throw new \RuntimeException('The custody return is missing the movement, location or quantity.');
        }
        if ($mode === 'return' && $sourceLocationId <= 0) {
            throw new \RuntimeException('Returned goods need the original warehouse location.');
        }
        $duplicate = $this->claimPostingIdempotency($brandId, 'logistics_return', $key, $userId);
        if (is_array($duplicate)) {
            return $duplicate;
        }
        $balances = $this->tableName('stock_balances');
        $now = $this->now();
        $custody = $this->fetchOne(
            "SELECT * FROM `{$balances}` WHERE brand_id=? AND warehouse_id=? AND location_id=? AND item_id=? AND COALESCE(batch_id,0)=? AND COALESCE(serial_id,0)=? AND status='active' LIMIT 1 FOR UPDATE",
            array($brandId, $warehouseId, $custodyLocationId, $itemId, $batchId, $serialId)
        );
        if (empty($custody['id']) || (float) $custody['quantity_on_hand'] + 0.00001 < $qty) {
            throw new \RuntimeException('Custody stock cannot cover this return.');
        }
        $left = round((float) $custody['quantity_on_hand'] - $qty, 4);
        $reserved = (float) $custody['reserved_quantity'];
        if ($left + 0.00001 < $reserved) {
            throw new \RuntimeException('Custody stock is reserved and cannot be reduced by this return.');
        }
        $cost = (float) $custody['average_cost'];
        if ($this->executeAffectingStatement(
            "UPDATE `{$balances}` SET quantity_on_hand=?, available_quantity=?, total_value=?, last_movement_at=?, updated_at=? WHERE id=? AND quantity_on_hand>=?",
            array($left, round($left - $reserved, 4), $left * $cost, $now, $now, (int) $custody['id'], $qty)
        ) !== 1) {
            throw new \RuntimeException('Custody stock changed during the return.');
        }
        $voucherNo = $this->generateStockVoucherNo($mode === 'return' ? 'RTN' : 'LOSS');
        $voucherType = $mode === 'return' ? 'transfer' : 'stock_out';
        $voucherId = $this->insertRow($this->tableName('stock_vouchers'), array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'voucher_no' => $voucherNo,
            'voucher_type' => $voucherType,
            'voucher_date' => $this->today(),
            'source_module' => 'inventory',
            'reference_type' => 'inventory_logistics_return',
            'reference_id' => (int) ($spec['return_id'] ?? 0),
            'from_warehouse_id' => $warehouseId,
            'to_warehouse_id' => $mode === 'return' ? $warehouseId : null,
            'approval_status' => 'approved',
            'remarks' => substr(trim((string) ($spec['remarks'] ?? '')), 0, 3000),
            'status' => 'posted',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'approved_by_user_id' => $userId > 0 ? $userId : null,
            'approved_at' => $now,
            'posted_by_user_id' => $userId > 0 ? $userId : null,
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($voucherId <= 0) {
            throw new \RuntimeException('Unable to create the return voucher.');
        }
        $voucherItemId = $this->insertRow($this->tableName('stock_voucher_items'), array(
            'brand_id' => $brandId,
            'voucher_id' => $voucherId,
            'item_id' => $itemId,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_id' => $serialId > 0 ? $serialId : null,
            'from_location_id' => $custodyLocationId,
            'to_location_id' => $mode === 'return' ? $sourceLocationId : null,
            'quantity' => $qty,
            'unit_cost' => $cost,
            'total_value' => $qty * $cost,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($voucherItemId <= 0) {
            throw new \RuntimeException('Unable to write the return voucher line.');
        }
        $destOnHand = 0.0;
        if ($mode === 'return') {
            $dest = $this->fetchOne(
                "SELECT * FROM `{$balances}` WHERE brand_id=? AND warehouse_id=? AND location_id=? AND item_id=? AND COALESCE(batch_id,0)=? AND COALESCE(serial_id,0)=? AND status='active' LIMIT 1 FOR UPDATE",
                array($brandId, $warehouseId, $sourceLocationId, $itemId, $batchId, $serialId)
            );
            if (!empty($dest['id'])) {
                $destOnHand = round((float) $dest['quantity_on_hand'] + $qty, 4);
                $destReserved = (float) $dest['reserved_quantity'];
                if ($this->executeAffectingStatement(
                    "UPDATE `{$balances}` SET quantity_on_hand=?, available_quantity=?, total_value=?, last_movement_at=?, updated_at=? WHERE id=?",
                    array($destOnHand, round($destOnHand - $destReserved, 4), $destOnHand * $cost, $now, $now, (int) $dest['id'])
                ) !== 1) {
                    throw new \RuntimeException('Unable to put the returned goods back into the warehouse location.');
                }
            } else {
                $destOnHand = $qty;
                if ($this->insertRow($balances, array(
                    'brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $sourceLocationId,
                    'item_id' => $itemId,
                    'batch_id' => $batchId > 0 ? $batchId : null,
                    'serial_id' => $serialId > 0 ? $serialId : null,
                    'quantity_on_hand' => $qty,
                    'reserved_quantity' => 0,
                    'available_quantity' => $qty,
                    'average_cost' => $cost,
                    'total_value' => $qty * $cost,
                    'last_movement_at' => $now,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                )) <= 0) {
                    throw new \RuntimeException('Unable to open the warehouse balance for the returned goods.');
                }
            }
        }
        $ledger = $this->tableName('stock_ledger');
        $outId = $this->insertRow($ledger, array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'warehouse_id' => $warehouseId,
            'location_id' => $custodyLocationId,
            'item_id' => $itemId,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_id' => $serialId > 0 ? $serialId : null,
            'voucher_id' => $voucherId,
            'voucher_item_id' => $voucherItemId,
            'movement_date' => $now,
            'movement_type' => $mode === 'return' ? 'transfer_out' : 'stock_out',
            'source_module' => 'inventory',
            'reference_type' => 'inventory_logistics_return',
            'reference_id' => (int) ($spec['return_id'] ?? 0),
            'quantity_in' => 0,
            'quantity_out' => $qty,
            'balance_after' => $left,
            'unit_cost' => $cost,
            'total_value' => $qty * $cost,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $now,
        ));
        if ($outId <= 0) {
            throw new \RuntimeException('Unable to write the custody return ledger row.');
        }
        if ($mode === 'return') {
            $inId = $this->insertRow($ledger, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'warehouse_id' => $warehouseId,
                'location_id' => $sourceLocationId,
                'item_id' => $itemId,
                'batch_id' => $batchId > 0 ? $batchId : null,
                'serial_id' => $serialId > 0 ? $serialId : null,
                'voucher_id' => $voucherId,
                'voucher_item_id' => $voucherItemId,
                'movement_date' => $now,
                'movement_type' => 'transfer_in',
                'source_module' => 'inventory',
                'reference_type' => 'inventory_logistics_return',
                'reference_id' => (int) ($spec['return_id'] ?? 0),
                'quantity_in' => $qty,
                'quantity_out' => 0,
                'balance_after' => $destOnHand,
                'unit_cost' => $cost,
                'total_value' => $qty * $cost,
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $now,
            ));
            if ($inId <= 0) {
                throw new \RuntimeException('Unable to write the warehouse return ledger row.');
            }
            if ($serialId > 0) {
                $this->updateRows($this->tableName('serials'), array(
                    'warehouse_id' => $warehouseId,
                    'location_id' => $sourceLocationId,
                    'current_status' => 'in_stock',
                    'updated_at' => $now,
                ), array('id' => $serialId, 'brand_id' => $brandId));
            }
        } elseif ($serialId > 0) {
            $this->updateRows($this->tableName('serials'), array(
                'current_status' => 'issued',
                'warehouse_id' => null,
                'location_id' => null,
                'updated_at' => $now,
            ), array('id' => $serialId, 'brand_id' => $brandId));
        }
        $result = array('voucher_id' => $voucherId, 'voucher_no' => $voucherNo, 'mode' => $mode);
        $this->completePostingIdempotency($brandId, 'logistics_return', $key, $result);
        return $result;
    }

    protected function contextInt(array $context, string $key): int
    {
        return isset($context[$key]) ? (int) $context[$key] : 0;
    }

    protected function toFloat($value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}

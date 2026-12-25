<?php

namespace App\Models\Inventory;

use App\Models\ERP\ERPProcurementIntakePolicy;
use mysqli;
use RuntimeException;

/**
 * InventoryRequestsModel
 *
 * Inventory request center.
 * Shared request headers, lines, events, and module handoffs stay in erp_db.
 * Comments, documents, numbering, and notifications stay in inventory_db.
 * PHP 7.4.33 compatible.
 */
class InventoryRequestsModel
{
    /** @var mysqli */
    protected $db;

    /** @var array */
    protected $tables = array(
        'requests' => 'erp_requests',
        'request_items' => 'erp_request_items',
        'request_events' => 'erp_request_events',
        'request_comments' => 'inventory_request_comments',
        'module_integration_requests' => 'erp_module_integration_requests',
        'notifications' => 'inventory_notifications',
        'notification_reads' => 'inventory_notification_reads',
        'numbering' => 'inventory_numbering_sequences',
        'documents' => 'inventory_documents',
        'document_links' => 'inventory_document_links',
    );

    /** @var array<string,bool> */
    protected $inventoryOwnedTables = array(
        'request_comments' => true,
        'notifications' => true,
        'notification_reads' => true,
        'numbering' => true,
        'documents' => true,
        'document_links' => true,
    );


    /** @var string */
    protected $inventoryDbName = 'inventory_db';

    /** @var array */
    protected $inventoryTables = array(
        'items' => 'inventory_items',
        'warehouses' => 'inventory_warehouses',
        'locations' => 'inventory_warehouse_locations',
        'stock_balances' => 'inventory_stock_balances',
        'stock_vouchers' => 'inventory_stock_vouchers',
        'stock_voucher_items' => 'inventory_stock_voucher_items',
        'stock_ledger' => 'inventory_stock_ledger',
        'reservations' => 'inventory_reservations',
        'reservation_items' => 'inventory_reservation_items',
        'serial_numbers' => 'inventory_serial_numbers',
    );

    public function __construct()
    {
        $envDb = getenv('INVENTORY_DB_DATABASE');
        if (is_string($envDb) && $envDb !== '') {
            $this->inventoryDbName = $envDb;
        } elseif (!empty($_ENV['INVENTORY_DB_DATABASE'])) {
            $this->inventoryDbName = (string) $_ENV['INVENTORY_DB_DATABASE'];
        }
        $this->db = $this->connectErpDatabase();
    }

    /**
     * Connect to common erp_db.
     * Create Config\ERP_Database::connect() if your project does not already have it.
     */
    protected function connectErpDatabase()
    {
        $candidates = array(
            'Config\\ERP_Database',
            'Config\\Erp_Database',
            'Config\\ERPDatabase',
            'Config\\ErpDatabase',
        );

        foreach ($candidates as $className) {
            if (class_exists($className) && method_exists($className, 'connect')) {
                $conn = $className::connect();
                if ($conn instanceof mysqli) {
                    return $conn;
                }
            }
        }

        throw new RuntimeException('ERP database connection class not found. Create Config\\ERP_Database::connect() for erp_db.');
    }

    protected function factorUsersTable(): string
    {
        return '`' . \App\Services\ERP\FactorSchema::name() . '`.`users`';
    }

    protected function tableName($key)
    {
        if ($key === 'users') {
            return $this->factorUsersTable();
        }
        if (!isset($this->tables[$key])) {
            throw new RuntimeException('Unknown request table key: ' . $key);
        }

        $name = $this->tables[$key];
        if (!empty($this->inventoryOwnedTables[$key])) {
            return $this->inventoryDbName . '`.`' . $name;
        }

        return $name;
    }

    protected function scopeBrand(array $context): string
    {
        $raw = '';
        if (isset($context['canonical_brand_id']) && trim((string) $context['canonical_brand_id']) !== '') {
            $raw = $context['canonical_brand_id'];
        } elseif (isset($context['brand_id'])) {
            $raw = $context['brand_id'];
        }
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($raw);
    }

    protected function brandMissing($brandId): bool
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId) === '';
    }

    protected function now()
    {
        return date('Y-m-d H:i:s');
    }

    protected function safeString($value)
    {
        return trim((string) $value);
    }

    protected function nullIfEmpty($value)
    {
        $value = trim((string) $value);
        return $value !== '' ? $value : null;
    }

    protected function decimal($value)
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    protected function intOrNull($value)
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

    protected function jsonEncode($value)
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value);
    }

    protected function prepareAndExecute($sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            log_message('error', 'ERP request SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bindParams = array($types);

            foreach ($params as $key => $value) {
                $bindParams[] = &$params[$key];
            }

            call_user_func_array(array($stmt, 'bind_param'), $bindParams);
        }

        if (!$stmt->execute()) {
            log_message('error', 'ERP request SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    protected function getParamTypes(array $params)
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    protected function fetchAll($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    protected function fetchOne($sql, array $params = array())
    {
        $rows = $this->fetchAll($sql, $params);
        return isset($rows[0]) ? $rows[0] : array();
    }

    protected function executeStatement($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    protected function insertRow($table, array $data)
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->prepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function updateRows($table, array $data, array $where)
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = '`' . $column . '` = ?';
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }

        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $setParts) . ' WHERE ' . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    protected function beginTransaction()
    {
        $this->db->begin_transaction();
    }

    protected function commit()
    {
        $this->db->commit();
    }

    protected function rollback()
    {
        $this->db->rollback();
    }

    public function getBootstrap(array $context, array $filters = array())
    {
        if (empty($filters['queue_view'])) {
            $filters['queue_view'] = 'demand';
        }
        if (!isset($filters['page'])) {
            $filters['page'] = 1;
        }
        if (!isset($filters['per_page'])) {
            $filters['per_page'] = 10;
        }

        return array(
            'summary' => $this->getSummary($context, $filters),
            'dropdowns' => $this->getDropdowns($context),
            'requests' => $this->getRequests($context, $filters),
        );
    }

    /**
     * Inventory Request Center ownership rule (authoritative).
     *
     * A request belongs to Inventory when:
     * 1) source_module = inventory, OR
     * 2) target_module = inventory, OR
     * 3) both modules are empty AND request_type is on the legacy Inventory whitelist.
     *
     * request_type alone must NEVER pull HRMS/Finance rows that already set foreign modules.
     */
    protected function inventoryLegacyRequestTypes()
    {
        return array(
            'stock_request',
            'material_request',
            'purchase_request',
            'purchase_return_request',
            'reorder_purchase_request',
            'general_request',
            'sales.stock_reservation.requested',
            'sales_dispatch',
        );
    }

    protected function inventoryRequestScopeSql($alias = 'r')
    {
        $a = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $alias);
        if ($a === '') {
            $a = 'r';
        }

        $types = array();
        foreach ($this->inventoryLegacyRequestTypes() as $type) {
            $types[] = "'" . str_replace("'", "''", $type) . "'";
        }
        $typeList = implode(',', $types);

        return '('
            . $a . ".source_module = 'inventory'"
            . ' OR ' . $a . ".target_module = 'inventory'"
            . ' OR ('
            . ' ( ' . $a . ".source_module IS NULL OR TRIM(" . $a . ".source_module) = '' )"
            . ' AND ( ' . $a . ".target_module IS NULL OR TRIM(" . $a . ".target_module) = '' )"
            . ' AND ' . $a . '.request_type IN (' . $typeList . ')'
            . ')'
            . ')';
    }

    /**
     * Append Inventory scope to a WHERE clause builder (shared by list/summary).
     *
     * @param array $where
     * @param array $params unused for this scope (kept for API symmetry)
     */
    public function applyInventoryScope(array &$where, array &$params, $alias = 'r')
    {
        $where[] = $this->inventoryRequestScopeSql($alias);
    }

    public function isInventoryScopedRequest(array $request)
    {
        $source = strtolower(trim((string) ($request['source_module'] ?? '')));
        $target = strtolower(trim((string) ($request['target_module'] ?? '')));
        $type = strtolower(trim((string) ($request['request_type'] ?? '')));

        if ($source === 'inventory' || $target === 'inventory') {
            return true;
        }

        if ($source === '' && $target === '') {
            return in_array($type, $this->inventoryLegacyRequestTypes(), true);
        }

        return false;
    }

    /**
     * @throws RuntimeException when missing or out of Inventory scope
     */
    public function findInventoryScopedRequestOrFail(array $context, $requestId)
    {
        $brandId = $this->scopeBrand($context);
        $requestId = (int) $requestId;
        if ($this->brandMissing($brandId) || $requestId <= 0) {
            throw new RuntimeException('This request does not belong to Inventory.');
        }

        $requests = $this->tableName('requests');
        $request = $this->fetchOne(
            "SELECT * FROM `{$requests}`
             WHERE id = ? AND brand_id = ? AND status != 'deleted'
             LIMIT 1",
            array($requestId, $brandId)
        );

        if (empty($request)) {
            throw new RuntimeException('This request does not belong to Inventory.');
        }

        $contextBranch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $requestBranch = \App\Services\ERP\FactorBranchId::normalize($request['branch_id'] ?? '');
        if ($contextBranch === '' || $requestBranch === '' || $requestBranch !== $contextBranch) {
            throw new RuntimeException('This request belongs to another branch.');
        }

        if (!$this->isInventoryScopedRequest($request)) {
            throw new RuntimeException('This request does not belong to Inventory.');
        }

        return $request;
    }

    protected function normalizeRequestListFilter($value)
    {
        if ($value === null) {
            return '';
        }
        $value = $this->safeString($value);
        if ($value === '' || strtolower($value) === 'all' || strtolower($value) === 'undefined' || strtolower($value) === 'null') {
            return '';
        }

        return $value;
    }

    public function getSummary(array $context, array $filters = array())
    {
        $brandId = $this->scopeBrand($context);
        $requests = $this->tableName('requests');
        $where = array('r.brand_id = ?', "r.status != 'deleted'");
        $params = array($brandId);
        $this->applyInventoryScope($where, $params, 'r');
        $this->applyQueueViewFilter($where, $params, $filters, 'r');

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS total_requests,
                SUM(CASE WHEN request_status IN ('draft') THEN 1 ELSE 0 END) AS draft_requests,
                SUM(CASE WHEN request_status IN ('submitted','under_review') THEN 1 ELSE 0 END) AS pending_requests,
                SUM(CASE WHEN request_status IN ('approved','in_progress','sent_to_procurement','partially_fulfilled') THEN 1 ELSE 0 END) AS active_requests,
                SUM(CASE WHEN request_status IN ('closed','completed') THEN 1 ELSE 0 END) AS closed_requests,
                SUM(CASE WHEN request_status IN ('rejected','cancelled') THEN 1 ELSE 0 END) AS cancelled_requests,
                SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) AS urgent_requests,
                SUM(CASE WHEN fulfillment_status IN ('shortage','partially_fulfilled','partially_delivered') OR request_status = 'shortage' THEN 1 ELSE 0 END) AS shortage_requests
            FROM `{$requests}` r
            WHERE " . implode(' AND ', $where),
            $params
        );

        return array(
            'total_requests' => (int) ($row['total_requests'] ?? 0),
            'draft_requests' => (int) ($row['draft_requests'] ?? 0),
            'pending_requests' => (int) ($row['pending_requests'] ?? 0),
            'active_requests' => (int) ($row['active_requests'] ?? 0),
            'closed_requests' => (int) ($row['closed_requests'] ?? 0),
            'cancelled_requests' => (int) ($row['cancelled_requests'] ?? 0),
            'urgent_requests' => (int) ($row['urgent_requests'] ?? 0),
            'shortage_requests' => (int) ($row['shortage_requests'] ?? 0),
        );
    }

    protected function applyQueueViewFilter(array &$where, array &$params, array $filters, $alias = 'r')
    {
        $a = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $alias);
        if ($a === '') {
            $a = 'r';
        }
        $view = strtolower($this->normalizeRequestListFilter($filters['queue_view'] ?? 'demand'));
        if ($view === '' || $view === 'all') {
            $view = 'demand';
        }

        if ($view === 'returns') {
            $where[] = $a . ".request_type = 'purchase_return_request'";
            return;
        }

        if ($view === 'archived') {
            $where[] = $a . ".request_status IN ('closed','completed','cancelled','rejected')";
            return;
        }

        if ($view === 'exceptions') {
            $where[] = $a . ".request_type <> 'purchase_return_request'";
            $where[] = '('
                . $a . ".request_status = 'shortage'"
                . ' OR ' . $a . ".fulfillment_status IN ('shortage','partially_fulfilled','partially_delivered')"
                . ')';
            return;
        }

        // demand (default): active Inventory demand, excluding purchase returns and archived terminal states
        $where[] = $a . ".request_type <> 'purchase_return_request'";
        $where[] = $a . ".request_status NOT IN ('closed','completed','cancelled','rejected')";
    }

    public function getDropdowns(array $context)
    {
        return array(
            'modules' => $this->getModules(),
            'users' => $this->getUsers($context),
            'departments' => $this->getDepartments($context),
            'request_types' => $this->getRequestTypes(),
            'statuses' => $this->getStatuses(),
            'priorities' => array('low', 'normal', 'high', 'urgent'),
            'items' => $this->getInventoryItems($context),
            'warehouses' => $this->getInventoryWarehouses($context),
        );
    }

    protected function getModules()
    {
        return array(
            array('module_key' => 'inventory', 'module_name' => 'Inventory', 'icon' => '', 'route_url' => 'inventory', 'status' => 'active'),
            array('module_key' => 'procurement', 'module_name' => 'Procurement', 'icon' => '', 'route_url' => '', 'status' => 'active'),
            array('module_key' => 'manufacturing', 'module_name' => 'Manufacturing', 'icon' => '', 'route_url' => '', 'status' => 'active'),
            array('module_key' => 'sales', 'module_name' => 'Sales', 'icon' => '', 'route_url' => '', 'status' => 'active'),
            array('module_key' => 'finance', 'module_name' => 'Finance', 'icon' => '', 'route_url' => '', 'status' => 'active'),
        );
    }

    protected function getUsers(array $context)
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::code($this->scopeBrand($context));
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        return (new \App\Services\Inventory\InventoryModuleGrantService())->usersForBranch($brandId, $branchId);
    }

    protected function getDepartments(array $context)
    {
        return array();
    }

    protected function getRequestTypes()
    {
        return array(
            array('key' => 'purchase_request', 'label' => 'Purchase Request'),
            array('key' => 'purchase_return_request', 'label' => 'Purchase Return Request'),
            array('key' => 'stock_request', 'label' => 'Stock Request'),
            array('key' => 'material_request', 'label' => 'Material Request'),
            array('key' => 'general_request', 'label' => 'General Request'),
        );
    }

    protected function getStatuses()
    {
        return array(
            'draft',
            'submitted',
            'under_review',
            'approved',
            'rejected',
            'in_progress',
            'partially_fulfilled',
            'shortage',
            'sent_to_procurement',
            'completed',
            'closed',
            'cancelled',
        );
    }

    public function getRequests(array $context, array $filters)
    {
        $brandId = $this->scopeBrand($context);
        $requests = $this->tableName('requests');
        $users = $this->factorUsersTable();

        $where = array('r.brand_id = ?', "r.status != 'deleted'");
        $params = array($brandId);
        $this->applyInventoryScope($where, $params, 'r');
        $this->applyQueueViewFilter($where, $params, $filters, 'r');

        $search = $this->safeString($filters['search'] ?? '');
        if ($search !== '') {
            $requestItemsSearch = $this->tableName('request_items');
            $where[] = "(r.request_no LIKE ? OR r.request_title LIKE ? OR r.request_type LIKE ? OR r.source_module LIKE ? OR r.target_module LIKE ?
                OR EXISTS (
                    SELECT 1 FROM `{$requestItemsSearch}` ris
                    WHERE ris.request_id = r.id AND ris.status != 'deleted'
                      AND (ris.item_name LIKE ? OR ris.item_code LIKE ?)
                )
            )";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $status = $this->normalizeRequestListFilter($filters['request_status'] ?? ($filters['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'r.request_status = ?';
            $params[] = $status;
        }

        $sourceModule = $this->normalizeRequestListFilter($filters['source_module'] ?? '');
        if ($sourceModule !== '') {
            $where[] = 'r.source_module = ?';
            $params[] = $sourceModule;
        }

        $targetModule = $this->normalizeRequestListFilter($filters['target_module'] ?? '');
        if ($targetModule !== '') {
            $where[] = 'r.target_module = ?';
            $params[] = $targetModule;
        }

        $requestType = $this->normalizeRequestListFilter($filters['request_type'] ?? '');
        if ($requestType !== '') {
            $where[] = 'r.request_type = ?';
            $params[] = $requestType;
        }

        $priority = $this->normalizeRequestListFilter($filters['priority'] ?? '');
        if ($priority !== '') {
            $where[] = 'r.priority = ?';
            $params[] = $priority;
        }

        $warehouseId = isset($filters['warehouse_id']) && is_numeric($filters['warehouse_id'])
            ? (int) $filters['warehouse_id']
            : 0;
        if ($warehouseId > 0) {
            $requestItemsWarehouse = $this->tableName('request_items');
            $where[] = "EXISTS (
                SELECT 1 FROM `{$requestItemsWarehouse}` riw
                WHERE riw.request_id = r.id AND riw.status != 'deleted' AND riw.warehouse_id = ?
            )";
            $params[] = $warehouseId;
        }

        $requestIds = isset($filters['request_ids']) && is_array($filters['request_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $filters['request_ids']))))
            : array();
        if (!empty($requestIds)) {
            $where[] = 'r.id IN (' . implode(',', array_fill(0, count($requestIds), '?')) . ')';
            foreach ($requestIds as $requestId) {
                $params[] = $requestId;
            }
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = (int) ($filters['per_page'] ?? ($filters['limit'] ?? 10));
        if ($perPage <= 0) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }
        $offset = ($page - 1) * $perPage;

        $countRow = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM `{$requests}` r WHERE " . implode(' AND ', $where),
            $params
        );
        $total = (int) ($countRow['total'] ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $sql = "
            SELECT
                r.*,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(req.first_name, ''), ' ', COALESCE(req.last_name, ''))), ''), req.email, CONCAT('User #', r.requested_by_user_id)) AS requested_by_name,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(ass.first_name, ''), ' ', COALESCE(ass.last_name, ''))), ''), ass.email, CONCAT('User #', r.assigned_to_user_id)) AS assigned_to_name,
                r.department_label AS department_name,
                (
                    SELECT COUNT(*)
                    FROM `" . $this->tableName('request_items') . "` ri
                    WHERE ri.request_id = r.id
                      AND ri.status != 'deleted'
                ) AS item_count,
                (
                    SELECT COALESCE(SUM(ri.shortage_qty), 0)
                    FROM `" . $this->tableName('request_items') . "` ri
                    WHERE ri.request_id = r.id
                      AND ri.status != 'deleted'
                ) AS total_shortage_qty
            FROM `{$requests}` r
            LEFT JOIN {$users} req ON req.id = r.requested_by_user_id
            LEFT JOIN {$users} ass ON ass.id = r.assigned_to_user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT " . $perPage . " OFFSET " . $offset;

        $rows = $this->fetchAll($sql, $params);

        return array(
            'rows' => $this->attachProcurementBridgeToRequestList($this->attachItemsToRequestList($rows, $context)),
            'pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ),
        );
    }


    protected function attachItemsToRequestList(array $requests, array $context = array())
{
    if (empty($requests)) {
        return $requests;
    }

    $requestIds = array();

    foreach ($requests as $request) {
        if (!empty($request['id'])) {
            $requestIds[] = (int) $request['id'];
        }
    }

    $requestIds = array_values(array_unique(array_filter($requestIds)));

    if (empty($requestIds)) {
        return $requests;
    }

    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $itemsTable = $this->tableName('request_items');

    $items = $this->fetchAll(
        "
        SELECT
            id,
            request_id,
            brand_id,
            line_no,
            item_source_module,
            item_reference_type,
            item_reference_id,
            item_code,
            item_name,
            item_description,
            category_id,
            unit_id,
            unit_name,
            requested_qty,
            approved_qty,
            available_qty,
            reserved_qty,
            issued_qty,
            shortage_qty,
            estimated_unit_price,
            estimated_total,
            currency_code,
            item_status,
            item_snapshot_json,
            status,
            created_at,
            updated_at
        FROM `{$itemsTable}`
        WHERE request_id IN ({$placeholders})
          AND status != 'deleted'
        ORDER BY request_id ASC, line_no ASC, id ASC
        ",
        $requestIds
    );

    $liveItemIds = array();
    foreach ($items as $liveItemRow) {
        $liveItemId = (int) ($liveItemRow['item_reference_id'] ?? 0);
        if ($liveItemId > 0) {
            $liveItemIds[] = $liveItemId;
        }
    }
    $liveAvailableByItem = $this->getLiveAvailableQtyMap($context, $liveItemIds);

    $itemsByRequest = array();

    foreach ($items as $item) {
        $requestId = (int) ($item['request_id'] ?? 0);

        if ($requestId <= 0) {
            continue;
        }

        if (!isset($itemsByRequest[$requestId])) {
            $itemsByRequest[$requestId] = array();
        }

        $item['requested_qty'] = (float) ($item['requested_qty'] ?? 0);
        $item['approved_qty'] = (float) ($item['approved_qty'] ?? 0);
        $liveItemId = (int) ($item['item_reference_id'] ?? 0);
        if ($liveItemId > 0 && array_key_exists($liveItemId, $liveAvailableByItem)) {
            $item['available_qty'] = (float) $liveAvailableByItem[$liveItemId];
        } else {
            $item['available_qty'] = (float) ($item['available_qty'] ?? 0);
        }
        $item['reserved_qty'] = (float) ($item['reserved_qty'] ?? 0);
        $item['issued_qty'] = (float) ($item['issued_qty'] ?? 0);
        $requiredQty = $item['approved_qty'] > 0 ? $item['approved_qty'] : $item['requested_qty'];
        $item['shortage_qty'] = max($requiredQty - $item['available_qty'], 0);
        $item['estimated_unit_price'] = (float) ($item['estimated_unit_price'] ?? 0);
        $item['estimated_total'] = (float) ($item['estimated_total'] ?? 0);

        $itemsByRequest[$requestId][] = $item;
    }

    foreach ($requests as &$request) {
        $requestId = (int) ($request['id'] ?? 0);
        $requestItems = isset($itemsByRequest[$requestId]) ? $itemsByRequest[$requestId] : array();

        $totalRequested = 0;
        $totalAvailable = 0;
        $totalReserved = 0;
        $totalIssued = 0;
        $totalShortage = 0;

        foreach ($requestItems as $item) {
            $totalRequested += (float) ($item['requested_qty'] ?? 0);
            $totalAvailable += (float) ($item['available_qty'] ?? 0);
            $totalReserved += (float) ($item['reserved_qty'] ?? 0);
            $totalIssued += (float) ($item['issued_qty'] ?? 0);
            $totalShortage += (float) ($item['shortage_qty'] ?? 0);
        }

        $stockStatus = 'not_checked';

        if (!empty($requestItems)) {
            if ($totalIssued > 0 && $totalIssued >= $totalRequested) {
                $stockStatus = 'issued';
            } elseif ($totalReserved > 0 && $totalReserved >= $totalRequested) {
                $stockStatus = 'reserved';
            } elseif ($totalShortage > 0 && $totalAvailable > 0) {
                $stockStatus = 'partially_available';
            } elseif ($totalShortage > 0 && $totalAvailable <= 0) {
                $stockStatus = 'shortage';
            } elseif ($totalAvailable >= $totalRequested && $totalRequested > 0) {
                $stockStatus = 'available';
            }
        }

        /*
         * Important:
         * The Requests page currently reads req.items.
         * These extra aliases are added so old/new JS structures both work.
         */
        $request['items'] = $requestItems;
        $request['request_items'] = $requestItems;
        $request['lines'] = $requestItems;

        $request['item_count'] = count($requestItems);
        $request['stock_status'] = $stockStatus;
        $request['total_requested_qty'] = $totalRequested;
        $request['total_available_qty'] = $totalAvailable;
        $request['total_reserved_qty'] = $totalReserved;
        $request['total_issued_qty'] = $totalIssued;
        $request['total_shortage_qty'] = $totalShortage;
    }

    unset($request);

    return $requests;
}

    protected function attachProcurementBridgeToRequestList(array $requests)
    {
        if (empty($requests)) {
            return $requests;
        }

        foreach ($requests as &$request) {
            $request = $this->enrichRequestProcurementBridge($request);
        }

        unset($request);

        return $requests;
    }

    protected function enrichRequestProcurementBridge(array $request)
    {
        $policy = new ERPProcurementIntakePolicy();
        $targetModule = strtolower(trim((string) ($request['target_module'] ?? '')));

        if ($targetModule !== 'procurement') {
            $request['procurement_bridge_status'] = '';
            $request['procurement_bridge_label'] = '';
            return $request;
        }

        $requestId = (int) ($request['id'] ?? 0);
        $mir = array();

        if ($requestId > 0) {
            $mir = $this->fetchOne(
                "
                SELECT id, request_key, reference_type, request_status, response_json, error_message, processed_at, created_at
                FROM `" . $this->tableName('module_integration_requests') . "`
                WHERE request_id = ?
                  AND target_module = 'procurement'
                ORDER BY id DESC
                LIMIT 1
                ",
                array($requestId)
            );
            if (!is_array($mir)) {
                $mir = array();
            }
            if (!empty($mir['response_json'])) {
                $mir['integration_response_json'] = $mir['response_json'];
            }
        }

        $status = $policy->procurementBridgeStatus($request, $mir);
        $response = $policy->decodeResponsePayload($request, $mir);
        $response = $this->flattenProcurementBridgeResponse($response);

        $request['procurement_bridge_status'] = $status;
        $request['procurement_bridge_label'] = $this->procurementBridgeStatusLabel($status);
        $request['procurement_integration_id'] = (int) ($mir['id'] ?? 0);
        $request['procurement_integration_error'] = (string) ($mir['error_message'] ?? '');
        $request['procurement_integration_processed_at'] = (string) ($mir['processed_at'] ?? '');
        $request['procurement_integration_created_at'] = (string) ($mir['created_at'] ?? '');
        $request['procurement_sourcing_request_id'] = (int) ($response['procurement_sourcing_request_id'] ?? ($request['target_reference_id'] ?? 0));
        $request['procurement_sourcing_request_no'] = (string) ($response['procurement_sourcing_request_no'] ?? ($response['tracking_request_no'] ?? ($request['target_reference_no'] ?? '')));
        $request['procurement_rejection_reason'] = (string) ($response['rejection_reason'] ?? '');
        $request['procurement_response'] = $response;
        $request['procurement_prn_no'] = (string) ($response['prn_no'] ?? '');
        $request['procurement_return_vendor_status'] = (string) ($response['vendor_status'] ?? '');
        $request['procurement_replacement_required'] = !empty($response['replacement_required']);
        $request['procurement_return_refund_required'] = !empty($response['return_refund_required']);
        $request['procurement_inventory_action_required'] = !empty($response['inventory_action_required']);
        $request['procurement_po_no'] = (string) ($response['po_no'] ?? '');
        $request['procurement_po_id'] = (int) ($response['po_id'] ?? 0);
        $request['procurement_inbound_delivery_id'] = (int) ($response['inbound_delivery_id'] ?? 0);
        $request['procurement_inbound_delivery_no'] = (string) ($response['inbound_delivery_no'] ?? '');
        $request['procurement_vendor_invoice_no'] = '';
        $request['procurement_vendor_invoice_id'] = 0;
        $request['procurement_vendor_invoice_amount'] = 0.0;
        $request['procurement_vendor_invoice_payment_status'] = '';
        $request['procurement_vendor_invoice_payment_label'] = '';

        if ($requestId > 0) {
            $invoiceMir = $this->fetchOne(
                "
                SELECT response_json, payload_json, request_status, request_key
                FROM `" . $this->tableName('module_integration_requests') . "`
                WHERE request_id = ?
                  AND source_module = 'procurement'
                  AND target_module = 'inventory'
                  AND request_key IN ('procurement.vendor_invoice.received', 'procurement.advance_invoice.received')
                ORDER BY id DESC
                LIMIT 1
                ",
                array($requestId)
            );

            if (is_array($invoiceMir) && !empty($invoiceMir)) {
                $invoicePayload = $this->decodeJsonField($invoiceMir['response_json'] ?? '');
                if (empty($invoicePayload)) {
                    $invoicePayload = $this->decodeJsonField($invoiceMir['payload_json'] ?? '');
                }
                $invoicePayload = $this->flattenProcurementBridgeResponse($invoicePayload);

                $request['procurement_vendor_invoice_no'] = (string) ($invoicePayload['invoice_no'] ?? '');
                $request['procurement_vendor_invoice_id'] = (int) ($invoicePayload['invoice_id'] ?? 0);
                $request['procurement_vendor_invoice_amount'] = (float) ($invoicePayload['total_amount'] ?? ($invoicePayload['amount'] ?? 0));
                $request['procurement_vendor_invoice_payment_status'] = (string) ($invoicePayload['finance_payment_status'] ?? ($invoicePayload['payment_status'] ?? ''));
                $request['procurement_vendor_invoice_payment_label'] = $this->vendorInvoicePaymentStatusLabel($request['procurement_vendor_invoice_payment_status']);
            }
        }

        if ($request['procurement_vendor_invoice_no'] === '' && !empty($response['invoice_payment']) && is_array($response['invoice_payment'])) {
            $invoicePayment = $response['invoice_payment'];
            $request['procurement_vendor_invoice_no'] = (string) ($invoicePayment['invoice_no'] ?? '');
            $request['procurement_vendor_invoice_id'] = (int) ($invoicePayment['invoice_id'] ?? 0);
            $request['procurement_vendor_invoice_amount'] = (float) ($invoicePayment['total_amount'] ?? 0);
            $request['procurement_vendor_invoice_payment_status'] = (string) ($invoicePayment['finance_payment_status'] ?? ($invoicePayment['payment_status'] ?? ''));
            $request['procurement_vendor_invoice_payment_label'] = $this->vendorInvoicePaymentStatusLabel($request['procurement_vendor_invoice_payment_status']);
        }

        return $request;
    }

    protected function flattenProcurementBridgeResponse(array $response)
    {
        if (empty($response)) {
            return $response;
        }

        if (!empty($response['inventory_payload']) && is_array($response['inventory_payload'])) {
            $nested = $response['inventory_payload'];
            foreach (array('po_no', 'po_id', 'inbound_delivery_id', 'inbound_delivery_no', 'inbound_status') as $key) {
                if (empty($response[$key]) && !empty($nested[$key])) {
                    $response[$key] = $nested[$key];
                }
            }
        }

        if (!empty($response['invoice_payment']) && is_array($response['invoice_payment'])) {
            $payment = $response['invoice_payment'];
            foreach (array('invoice_no', 'invoice_id', 'total_amount', 'payment_status', 'finance_payment_status') as $key) {
                if (empty($response[$key]) && !empty($payment[$key])) {
                    $response[$key] = $payment[$key];
                }
            }
        }

        return $response;
    }

    protected function vendorInvoicePaymentStatusLabel($status)
    {
        $status = strtolower(trim((string) $status));
        $labels = array(
            'pending_finance' => 'With Finance — pending approval',
            'approved_awaiting_bank' => 'Finance approved — bank payment queued',
            'sent_to_bank' => 'Payment sent to bank',
            'paid' => 'Vendor invoice paid',
            'rejected' => 'Finance rejected invoice payment',
            'payment_failed' => 'Bank payment failed',
        );

        return isset($labels[$status]) ? $labels[$status] : ($status !== '' ? ucwords(str_replace('_', ' ', $status)) : '');
    }

    protected function decodeJsonField($json)
    {
        $json = trim((string) $json);
        if ($json === '') {
            return array();
        }

        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }

    public function createFromSalesOrder(array $context, array $payload)
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Brand context is required.');
        }

        $salesOrderNo = $this->safeString($payload['sales_order_no'] ?? ($payload['order_no'] ?? ''));
        $salesOrderId = $this->intOrNull($payload['sales_order_id'] ?? ($payload['order_id'] ?? 0));
        $title = $this->safeString($payload['request_title'] ?? '');
        if ($title === '') {
            $title = $salesOrderNo !== '' ? ('Sales order fulfillment ' . $salesOrderNo) : 'Sales order material request';
        }

        $items = $payload['items'] ?? array();
        if (!is_array($items)) {
            $items = array();
        }

        if (empty($items)) {
            throw new RuntimeException('At least one item line is required for the sales fulfillment request.');
        }

        $normalizedItems = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $itemId = $this->intOrNull($item['item_reference_id'] ?? ($item['item_id'] ?? 0));
            $qty = $this->decimal($item['requested_qty'] ?? ($item['quantity'] ?? 0));
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }

            $normalizedItems[] = array_merge($item, array(
                'item_source_module' => 'inventory',
                'item_reference_type' => 'inventory_item',
                'item_reference_id' => $itemId,
                'requested_qty' => $qty,
                'required_qty' => $this->decimal($item['required_qty'] ?? $qty),
            ));
        }

        if (empty($normalizedItems)) {
            throw new RuntimeException('Valid inventory item lines are required.');
        }

        $createPayload = array_merge($payload, array(
            'request_title' => $title,
            'request_description' => $this->safeString($payload['request_description'] ?? 'Material required to fulfill sales order before dispatch.'),
            'request_type' => 'material_request',
            'request_category' => 'sales_fulfillment',
            'source_module' => 'sales',
            'source_reference_type' => 'sales_order',
            'source_reference_id' => $salesOrderId,
            'source_reference_no' => $salesOrderNo !== '' ? $salesOrderNo : null,
            'target_module' => 'inventory',
            'target_reference_type' => 'inventory_request',
            'priority' => $this->safeString($payload['priority'] ?? 'high') ?: 'high',
            'items' => $normalizedItems,
        ));

        return $this->createRequest($context, $createPayload);
    }

    public function findPurchaseReturnForInbound($brandId, $deliveryId)
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $deliveryId = (int) $deliveryId;

        if ($this->brandMissing($brandId) || $deliveryId <= 0) {
            return array();
        }

        $row = $this->fetchOne(
            "
            SELECT id, request_no, request_type, request_status, fulfillment_status, created_at
            FROM `" . $this->tableName('requests') . "`
            WHERE brand_id = ?
              AND request_type = 'purchase_return_request'
              AND source_module = 'inventory'
              AND source_reference_type = 'inbound_delivery'
              AND source_reference_id = ?
              AND request_status NOT IN ('cancelled', 'deleted')
            ORDER BY id DESC
            LIMIT 1
            ",
            array($brandId, $deliveryId)
        );

        return is_array($row) ? $row : array();
    }

    protected function procurementBridgeStatusLabel($status)
    {
        $status = strtolower(trim((string) $status));

        $labels = array(
            'pending' => 'Waiting on Procurement',
            'accepted' => 'Accepted by Procurement',
            'rejected' => 'Rejected by Procurement',
            'processing' => 'Procurement in progress',
            'sent_back_to_inventory' => 'Procurement sent PRN update',
            'inventory_intake_completed' => 'PO accepted — awaiting receipt',
            'po_sent_to_inventory' => 'PO accepted — awaiting receipt',
        );

        return isset($labels[$status]) ? $labels[$status] : ($status !== '' ? ucwords(str_replace('_', ' ', $status)) : '');
    }

    public function getRequestDetails(array $context, $requestId)
    {
        $brandId = $this->scopeBrand($context);
        $requestId = (int) $requestId;

        if ($requestId <= 0) {
            throw new RuntimeException('Request id is required.');
        }

        $requests = $this->tableName('requests');
        $users = $this->factorUsersTable();

        $request = $this->fetchOne(
            "
            SELECT
                r.*,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(req.first_name, ''), ' ', COALESCE(req.last_name, ''))), ''), req.email, CONCAT('User #', r.requested_by_user_id)) AS requested_by_name,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(ass.first_name, ''), ' ', COALESCE(ass.last_name, ''))), ''), ass.email, CONCAT('User #', r.assigned_to_user_id)) AS assigned_to_name,
                r.department_label AS department_name
            FROM `{$requests}` r
            LEFT JOIN {$users} req ON req.id = r.requested_by_user_id
            LEFT JOIN {$users} ass ON ass.id = r.assigned_to_user_id
            WHERE r.id = ?
              AND r.brand_id = ?
              AND r.status != 'deleted'
            LIMIT 1
            ",
            array($requestId, $brandId)
        );

        if (empty($request)) {
            throw new RuntimeException('Request not found.');
        }

        if (!$this->isInventoryScopedRequest($request)) {
            throw new RuntimeException('This request does not belong to Inventory.');
        }

        $request = $this->enrichRequestProcurementBridge($request);
        $this->maybeSyncProcurementFinanceStatus($context, $request);
        $request = $this->enrichRequestProcurementBridge($request);
        $request['procurement_journey'] = $this->buildProcurementJourney($request);
        $request['procurement_navigation'] = $this->buildProcurementNavigation($request);

        $requestItems = $this->getRequestItems($requestId);

        /*
         * Compatibility for early Request Center rows that accidentally stored
         * requested_qty as zero. The parent request_payload_json is the exact
         * submitted client payload, so use it as a second read-time recovery
         * source when the line snapshot itself is missing the quantity.
         */
        $requestPayload = $this->decodeJsonField((string) ($request['request_payload_json'] ?? ''));
        $payloadItems = isset($requestPayload['items']) && is_array($requestPayload['items'])
            ? array_values($requestPayload['items'])
            : array();
        foreach ($requestItems as $requestIndex => &$requestItem) {
            if ((float) ($requestItem['requested_qty'] ?? 0) > 0 || empty($payloadItems)) {
                continue;
            }

            $matchedPayloadItem = null;
            $requestItemReferenceId = (int) ($requestItem['item_reference_id'] ?? 0);
            $requestItemCode = trim((string) ($requestItem['item_code'] ?? ''));
            foreach ($payloadItems as $payloadItem) {
                if (!is_array($payloadItem)) {
                    continue;
                }
                $payloadReferenceId = (int) ($payloadItem['item_reference_id'] ?? ($payloadItem['item_id'] ?? 0));
                $payloadItemCode = trim((string) ($payloadItem['item_code'] ?? ''));
                if (($requestItemReferenceId > 0 && $payloadReferenceId === $requestItemReferenceId)
                    || ($requestItemCode !== '' && $payloadItemCode !== '' && $payloadItemCode === $requestItemCode)) {
                    $matchedPayloadItem = $payloadItem;
                    break;
                }
            }
            if ($matchedPayloadItem === null && isset($payloadItems[$requestIndex]) && is_array($payloadItems[$requestIndex])) {
                $matchedPayloadItem = $payloadItems[$requestIndex];
            }

            if (is_array($matchedPayloadItem)) {
                $recoveredQty = $this->decimal($matchedPayloadItem['requested_qty'] ?? ($matchedPayloadItem['quantity'] ?? 0));
                if ($recoveredQty > 0) {
                    $requestItem['requested_qty'] = $recoveredQty;
                    $requestItem['quantity_recovered_from_request_payload'] = true;
                }
            }
        }
        unset($requestItem);

        $detailItemIds = array();
        foreach ($requestItems as $detailItem) {
            $detailItemId = (int) ($detailItem['item_reference_id'] ?? 0);
            if ($detailItemId > 0) {
                $detailItemIds[] = $detailItemId;
            }
        }
        $detailAvailableByItem = $this->getLiveAvailableQtyMap($context, $detailItemIds);

        $totalRequested = 0.0;
        $totalApproved = 0.0;
        $totalIssued = 0.0;
        $totalAvailable = 0.0;
        $totalPending = 0.0;

        foreach ($requestItems as &$requestItem) {
            $requestedQty = (float) ($requestItem['requested_qty'] ?? 0);
            $approvedQty = (float) ($requestItem['approved_qty'] ?? 0);
            $issuedQty = (float) ($requestItem['issued_qty'] ?? 0);
            $detailItemId = (int) ($requestItem['item_reference_id'] ?? 0);
            $availableQty = ($detailItemId > 0 && array_key_exists($detailItemId, $detailAvailableByItem))
                ? (float) $detailAvailableByItem[$detailItemId]
                : (float) ($requestItem['available_qty'] ?? 0);
            $requiredQty = $approvedQty > 0 ? $approvedQty : $requestedQty;
            $pendingQty = max($requiredQty - $issuedQty, 0);

            $requestItem['requested_qty'] = $requestedQty;
            $requestItem['approved_qty'] = $approvedQty;
            $requestItem['issued_qty'] = $issuedQty;
            $requestItem['available_qty'] = $availableQty;
            $requestItem['required_qty'] = $requiredQty;
            $requestItem['pending_qty'] = $pendingQty;
            $requestItem['shortage_qty'] = max($requiredQty - $availableQty, 0);

            $totalRequested += $requestedQty;
            $totalApproved += $approvedQty;
            $totalIssued += $issuedQty;
            $totalAvailable += $availableQty;
            $totalPending += $pendingQty;
        }
        unset($requestItem);

        $request['item_count'] = count($requestItems);
        $request['total_requested_qty'] = $totalRequested;
        $request['total_approved_qty'] = $totalApproved;
        $request['total_issued_qty'] = $totalIssued;
        $request['total_available_qty'] = $totalAvailable;
        $request['total_pending_qty'] = $totalPending;

        return array(
            'request' => $request,
            'items' => $requestItems,
            'events' => $this->getRequestEvents($requestId),
            'comments' => $this->getRequestComments($requestId),
            'links' => $this->getRequestLinks($requestId),
            'documents' => $this->getRequestDocuments($requestId),
            'procurement_journey' => $request['procurement_journey'],
            'procurement_navigation' => $request['procurement_navigation'],
        );
    }

    protected function maybeSyncProcurementFinanceStatus(array $context, array $request)
    {
        $brandId = $this->scopeBrand(array('brand_id' => $context['brand_id'] ?? ($request['brand_id'] ?? '')));
        $invoiceId = (int) ($request['procurement_vendor_invoice_id'] ?? 0);
        $paymentStatus = strtolower(trim((string) ($request['procurement_vendor_invoice_payment_status'] ?? '')));

        if ($this->brandMissing($brandId) || ($invoiceId <= 0 && $paymentStatus === '')) {
            return;
        }

        try {
            $invoiceModel = new \App\Models\Procurement\ProcurementInvoiceModel();
            $invoiceModel->syncFinancePaymentStatusesFromErp(array(
                'brand_id' => $brandId,
                'user_id' => (int) ($context['user_id'] ?? 0),
            ), $brandId);
        } catch (\Throwable $e) {
            log_message('error', 'Inventory request finance sync failed: ' . $e->getMessage());
        }
    }

    public function buildProcurementJourney(array $request)
    {
        $type = strtolower(trim((string) ($request['request_type'] ?? '')));
        if (!in_array($type, array('purchase_request', 'purchase_return_request'), true)
            && strtolower(trim((string) ($request['target_module'] ?? ''))) !== 'procurement') {
            return array();
        }

        $rs = strtolower(trim((string) ($request['request_status'] ?? 'submitted')));
        $bridge = strtolower(trim((string) ($request['procurement_bridge_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($request['fulfillment_status'] ?? '')));
        $hasPo = trim((string) ($request['procurement_po_no'] ?? '')) !== '';
        $hasInbound = (int) ($request['procurement_inbound_delivery_id'] ?? 0) > 0
            || trim((string) ($request['procurement_inbound_delivery_no'] ?? '')) !== '';
        $hasInvoice = trim((string) ($request['procurement_vendor_invoice_no'] ?? '')) !== '';
        $payStatus = strtolower(trim((string) ($request['procurement_vendor_invoice_payment_status'] ?? '')));
        $isReturn = $type === 'purchase_return_request';

        $stepState = function ($done, $active = false) {
            if ($active) {
                return 'active';
            }
            return $done ? 'done' : 'pending';
        };

        if ($isReturn) {
            return array(
                array('key' => 'submitted', 'label' => 'Return raised', 'status' => $stepState(true), 'detail' => (string) ($request['request_no'] ?? '')),
                array('key' => 'procurement', 'label' => 'Procurement / vendor', 'status' => $stepState(in_array($rs, array('sent_to_procurement', 'processing', 'completed', 'closed'), true), $rs === 'sent_to_procurement'), 'detail' => (string) ($request['procurement_sourcing_request_no'] ?? '')),
                array('key' => 'vendor_response', 'label' => 'Vendor response', 'status' => $stepState($bridge === 'sent_back_to_inventory' || !empty($request['procurement_prn_no']), $bridge === 'sent_to_procurement'), 'detail' => (string) ($request['procurement_prn_no'] ?? '')),
                array('key' => 'warehouse', 'label' => 'Warehouse action', 'status' => $stepState(in_array($rs, array('completed', 'closed'), true), !empty($request['procurement_inventory_action_required'])), 'detail' => !empty($request['procurement_replacement_required']) ? 'Replacement expected' : 'Review return outcome'),
            );
        }

        $financeDone = in_array($payStatus, array('paid'), true);
        $financeActive = in_array($payStatus, array('pending_finance', 'approved_awaiting_bank', 'sent_to_bank'), true) || $fulfillment === 'vendor_invoice_with_finance';
        $invoiceDone = $financeDone || in_array($payStatus, array('rejected', 'payment_failed'), true);
        $receiveDone = in_array($fulfillment, array('partially_fulfilled', 'fulfilled', 'vendor_invoice_with_finance', 'vendor_invoice_paid'), true)
            || (in_array($bridge, array('po_sent_to_inventory', 'sent_back_to_inventory'), true) && $hasInbound);
        $poDone = $hasPo || in_array($bridge, array('po_sent_to_inventory', 'sent_back_to_inventory'), true);
        $closedDone = in_array($rs, array('completed', 'closed'), true) || $financeDone;
        $closedActive = in_array($rs, array('processing', 'approved', 'in_progress'), true) && $financeDone;

        return array(
            array('key' => 'submitted', 'label' => 'Request submitted', 'status' => $stepState(true), 'detail' => (string) ($request['request_no'] ?? '')),
            array('key' => 'procurement', 'label' => 'Procurement sourcing', 'status' => $stepState(in_array($rs, array('sent_to_procurement', 'processing', 'completed', 'closed'), true) || $poDone, $rs === 'sent_to_procurement' && !$poDone), 'detail' => (string) ($request['procurement_sourcing_request_no'] ?? '')),
            array('key' => 'finance_budget', 'label' => 'Finance budget approval', 'status' => $stepState($poDone, $bridge === 'sent_to_procurement'), 'detail' => 'Pre-PO internal approval'),
            array('key' => 'po', 'label' => 'PO accepted', 'status' => $stepState($poDone, $bridge === 'po_sent_to_inventory' && !$hasInbound), 'detail' => (string) ($request['procurement_po_no'] ?? '')),
            array('key' => 'inbound', 'label' => 'Inbound receiving', 'status' => $stepState($receiveDone, $hasInbound && !$invoiceDone), 'detail' => (string) ($request['procurement_inbound_delivery_no'] ?? '')),
            array('key' => 'invoice', 'label' => 'Vendor invoice', 'status' => $stepState($hasInvoice, $hasInvoice && !$invoiceDone), 'detail' => $hasInvoice ? ((string) $request['procurement_vendor_invoice_no'] . ' · ₹' . number_format((float) ($request['procurement_vendor_invoice_amount'] ?? 0), 2)) : ''),
            array('key' => 'finance_payment', 'label' => 'Finance payment', 'status' => $stepState($financeDone, $financeActive), 'detail' => (string) ($request['procurement_vendor_invoice_payment_label'] ?? ($payStatus !== '' ? ucwords(str_replace('_', ' ', $payStatus)) : ''))),
            array('key' => 'closed', 'label' => 'Closed', 'status' => $stepState($closedDone, $closedActive), 'detail' => in_array($rs, array('completed', 'closed'), true) ? 'Request closed' : 'Awaiting closure'),
        );
    }

    public function buildProcurementNavigation(array $request)
    {
        $inboundId = (int) ($request['procurement_inbound_delivery_id'] ?? 0);
        $requestId = (int) ($request['id'] ?? 0);

        return array(
            'request_id' => $requestId,
            'request_no' => (string) ($request['request_no'] ?? ''),
            'po_no' => (string) ($request['procurement_po_no'] ?? ''),
            'po_id' => (int) ($request['procurement_po_id'] ?? 0),
            'inbound_delivery_id' => $inboundId,
            'inbound_delivery_no' => (string) ($request['procurement_inbound_delivery_no'] ?? ''),
            'invoice_no' => (string) ($request['procurement_vendor_invoice_no'] ?? ''),
            'invoice_id' => (int) ($request['procurement_vendor_invoice_id'] ?? 0),
            'prn_no' => (string) ($request['procurement_prn_no'] ?? ''),
            'inbound_page' => '',
            'inbound_url' => '',
            'requests_page' => 'requests',
        );
    }

    public function applyProcurementInboundProgress($erpRequestId, $brandId, array $delivery, array $receivingLines = array(), $event = 'receiving')
    {
        $erpRequestId = (int) $erpRequestId;
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($erpRequestId <= 0 || $this->brandMissing($brandId)) {
            return false;
        }

        $requests = $this->tableName('requests');
        $items = $this->tableName('request_items');
        $erpRow = $this->fetchOne("SELECT id, fulfillment_status, response_payload_json FROM `{$requests}` WHERE id = ? AND brand_id = ? LIMIT 1", array($erpRequestId, $brandId));
        if (empty($erpRow['id'])) {
            return false;
        }

        $inboundStatus = strtolower(trim((string) ($delivery['inbound_status'] ?? 'expected')));
        $itemStatus = 'ordered';
        $fulfillment = (string) ($erpRow['fulfillment_status'] ?? 'not_started');

        if (in_array($inboundStatus, array('expected', 'arrived'), true)) {
            $itemStatus = 'in_transit';
            $fulfillment = 'po_sent_to_inventory';
        } elseif ($inboundStatus === 'checking') {
            $itemStatus = 'checking';
            $fulfillment = 'receiving_in_progress';
        } elseif ($inboundStatus === 'received' || $event === 'stock_in') {
            $itemStatus = 'received';
            $qtySummary = $this->procurementInboundQuantitySummary($receivingLines);
            $fulfillment = $this->resolveProcurementInboundFulfillment($qtySummary, $event);
        } elseif (in_array($inboundStatus, array('rejected', 'cancelled'), true)) {
            $itemStatus = 'on_hold';
            $fulfillment = 'receiving_exception';
        }

        foreach ($receivingLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $itemId = (int) ($line['item_id'] ?? 0);
            $itemCode = trim((string) ($line['item_code'] ?? ''));
            $accepted = (float) ($line['accepted_qty'] ?? 0);
            $damaged = (float) ($line['damaged_qty'] ?? 0);
            $rejected = (float) ($line['rejected_qty'] ?? 0);
            $lineStatus = 'pending';

            if ($accepted > 0 && ($damaged > 0 || $rejected > 0)) {
                $lineStatus = 'partial_return';
            } elseif ($accepted > 0) {
                $lineStatus = 'received';
            } elseif ($damaged > 0 || $rejected > 0) {
                $lineStatus = 'return_pending';
            } elseif ($inboundStatus === 'checking') {
                $lineStatus = 'checking';
            } elseif ($inboundStatus !== 'expected') {
                $lineStatus = 'ordered';
            }

            $whereSql = 'request_id = ? AND brand_id = ?';
            $params = array($erpRequestId, $brandId);
            if ($itemId > 0) {
                $whereSql .= ' AND (item_reference_id = ? OR item_code = ?)';
                $params[] = $itemId;
                $params[] = $itemCode;
            } elseif ($itemCode !== '') {
                $whereSql .= ' AND item_code = ?';
                $params[] = $itemCode;
            } else {
                continue;
            }

            $this->executeStatement(
                "UPDATE `{$items}` SET item_status = ?, updated_at = ? WHERE {$whereSql}",
                array_merge(array($lineStatus, $this->now()), $params)
            );
        }

        if (empty($receivingLines)) {
            $this->executeStatement(
                "UPDATE `{$items}` SET item_status = ?, updated_at = ? WHERE request_id = ? AND brand_id = ? AND item_status IN ('pending','ordered','checking')",
                array($itemStatus, $this->now(), $erpRequestId, $brandId)
            );
        }

        $response = $this->decodeJsonField($erpRow['response_payload_json'] ?? '');
        if (!is_array($response)) {
            $response = array();
        }
        $response['inbound_status'] = $inboundStatus;
        $response['inbound_delivery_id'] = (int) ($delivery['id'] ?? ($delivery['inbound_delivery_id'] ?? 0));
        $response['inbound_delivery_no'] = (string) ($delivery['delivery_no'] ?? ($delivery['inbound_delivery_no'] ?? ''));
        $response['receiving_updated_at'] = $this->now();
        if (isset($qtySummary) && is_array($qtySummary)) {
            $response['receiving_quantity_summary'] = $qtySummary;
        }

        $this->updateRows($requests, array(
            'fulfillment_status' => $fulfillment,
            'response_payload_json' => $this->jsonEncode($response),
            'updated_at' => $this->now(),
        ), array('id' => $erpRequestId, 'brand_id' => $brandId));

        $this->addRequestEvent(
            $erpRequestId,
            $brandId,
            'inventory.inbound.progress',
            'Inbound progress updated',
            'Inbound ' . ($delivery['delivery_no'] ?? '') . ' is now ' . ucwords(str_replace('_', ' ', $inboundStatus)) . '.',
            null,
            null,
            null,
            null,
            'inventory',
            0,
            array('inbound_status' => $inboundStatus, 'event' => $event)
        );

        return true;
    }

    protected function procurementInboundQuantitySummary(array $receivingLines)
    {
        $ordered = 0.0;
        $received = 0.0;
        $accepted = 0.0;
        $quarantine = 0.0;
        $damaged = 0.0;
        $rejected = 0.0;

        foreach ($receivingLines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $ordered += (float) ($line['expected_qty'] ?? ($line['ordered_qty'] ?? ($line['requested_qty'] ?? 0)));
            $received += (float) ($line['received_qty'] ?? 0);
            $accepted += (float) ($line['accepted_qty'] ?? 0);
            $quarantine += (float) ($line['quarantine_qty'] ?? 0);
            $damaged += (float) ($line['damaged_qty'] ?? 0);
            $rejected += (float) ($line['rejected_qty'] ?? 0);
        }

        return array(
            'ordered_qty' => round($ordered, 4),
            'received_qty' => round($received, 4),
            'accepted_qty' => round($accepted, 4),
            'quarantine_qty' => round($quarantine, 4),
            'damaged_qty' => round($damaged, 4),
            'rejected_qty' => round($rejected, 4),
            'pending_qty' => round(max(0, $ordered - $received), 4),
        );
    }

    protected function resolveProcurementInboundFulfillment(array $qtySummary, $event)
    {
        $ordered = (float) ($qtySummary['ordered_qty'] ?? 0);
        $accepted = (float) ($qtySummary['accepted_qty'] ?? 0);
        $pending = (float) ($qtySummary['pending_qty'] ?? 0);
        $exceptions = (float) ($qtySummary['quarantine_qty'] ?? 0) + (float) ($qtySummary['damaged_qty'] ?? 0) + (float) ($qtySummary['rejected_qty'] ?? 0);

        if ($ordered > 0 && $accepted >= $ordered && $pending <= 0.0001 && $exceptions <= 0.0001) {
            return $event === 'stock_in' ? 'stock_in_completed' : 'received_completed';
        }
        if ($accepted > 0) {
            return 'partially_fulfilled';
        }
        if ($exceptions > 0) {
            return 'receiving_exception';
        }

        return 'receiving_in_progress';
    }

    protected function getRequestItems($requestId)
    {
        $items = $this->tableName('request_items');
        $rows = $this->fetchAll(
            "
            SELECT *
            FROM `{$items}`
            WHERE request_id = ?
              AND status != 'deleted'
            ORDER BY line_no ASC, id ASC
            ",
            array((int) $requestId)
        );

        /*
         * A few early Request Center records were created before requested_qty
         * validation was tightened. Their line snapshot still carries the user
         * submitted quantity. Use that snapshot as a read-time compatibility
         * fallback so the drawer does not show 0 requested / 0 pending for a
         * real item line. New writes are validated below.
         */
        foreach ($rows as &$row) {
            if ((float) ($row['requested_qty'] ?? 0) > 0) {
                continue;
            }
            $snapshot = array();
            $rawSnapshot = $row['item_snapshot_json'] ?? null;
            if (is_string($rawSnapshot) && trim($rawSnapshot) !== '') {
                $decoded = json_decode($rawSnapshot, true);
                if (is_array($decoded)) {
                    $snapshot = $decoded;
                }
            } elseif (is_array($rawSnapshot)) {
                $snapshot = $rawSnapshot;
            }
            $fallbackQty = $this->decimal($snapshot['requested_qty'] ?? ($snapshot['quantity'] ?? 0));
            if ($fallbackQty <= 0) {
                $estimatedUnitPrice = $this->decimal($row['estimated_unit_price'] ?? 0);
                $estimatedTotal = $this->decimal($row['estimated_total'] ?? 0);
                if ($estimatedUnitPrice > 0 && $estimatedTotal > 0) {
                    $fallbackQty = $estimatedTotal / $estimatedUnitPrice;
                }
            }
            if ($fallbackQty > 0) {
                $row['requested_qty'] = $fallbackQty;
                $row['quantity_recovered_from_snapshot'] = true;
            }
        }
        unset($row);

        return $rows;
    }

    protected function getRequestEvents($requestId)
    {
        $events = $this->tableName('request_events');
        $users = $this->factorUsersTable();

        return $this->fetchAll(
            "
            SELECT
                e.*,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), u.email, CONCAT('User #', e.created_by_user_id)) AS created_by_name
            FROM `{$events}` e
            LEFT JOIN {$users} u ON u.id = e.created_by_user_id
            WHERE e.request_id = ?
              AND e.status = 'active'
            ORDER BY e.created_at DESC, e.id DESC
            ",
            array((int) $requestId)
        );
    }

    protected function getRequestComments($requestId)
    {
        $comments = $this->tableName('request_comments');
        $users = $this->factorUsersTable();

        return $this->fetchAll(
            "
            SELECT
                c.*,
                COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))), ''), u.email, CONCAT('User #', c.created_by_user_id)) AS created_by_name
            FROM `{$comments}` c
            LEFT JOIN {$users} u ON u.id = c.created_by_user_id
            WHERE c.request_id = ?
              AND c.status = 'active'
            ORDER BY c.created_at DESC, c.id DESC
            ",
            array((int) $requestId)
        );
    }

    protected function getRequestLinks($requestId)
    {
        return array();
    }

    protected function getRequestDocuments($requestId)
    {
        $documents = $this->tableName('documents');
        $links = $this->tableName('document_links');

        return $this->fetchAll(
            "
            SELECT
                d.*,
                l.link_type,
                l.created_at AS linked_at
            FROM `{$links}` l
            INNER JOIN `{$documents}` d ON d.id = l.document_id
            WHERE l.module_key = 'requests'
              AND l.reference_type = 'erp_request'
              AND l.reference_id = ?
              AND d.status = 'active'
            ORDER BY d.created_at DESC, d.id DESC
            ",
            array((int) $requestId)
        );
    }

    public function createRequest(array $context, array $payload)
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $userId = (int) ($context['user_id'] ?? 0);

        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Brand context is required.');
        }

        $title = $this->safeString($payload['request_title'] ?? ($payload['title'] ?? ''));
        if ($title === '') {
            throw new RuntimeException('Request title is required.');
        }

        $requestType = $this->safeString($payload['request_type'] ?? 'stock_request');
        if ($requestType === '') {
            $requestType = 'stock_request';
        }

        $isProcurementRequest = $this->isProcurementPurchaseType($requestType);

        $sourceModule = $this->safeString($payload['source_module'] ?? 'inventory');
        if ($sourceModule === '') {
            $sourceModule = 'inventory';
        }

        $targetModule = $this->safeString($payload['target_module'] ?? 'inventory');
        if ($targetModule === '') {
            $targetModule = 'inventory';
        }

        if ($isProcurementRequest) {
            // Inventory procurement form must always route Inventory -> Procurement.
            // Do not trust editable/module fields from the frontend.
            $sourceModule = 'inventory';
            $targetModule = 'procurement';
            $payload['request_category'] = $this->defaultRequestCategory($requestType);
            $explicitSourceRefType = strtolower(trim($this->safeString($payload['source_reference_type'] ?? '')));
            if ($explicitSourceRefType === '' || in_array($explicitSourceRefType, array('purchase_request', 'purchase_return_request'), true)) {
                $payload['source_reference_type'] = $requestType;
            }
            $payload['target_reference_type'] = $this->procurementTargetReferenceType($requestType);
            if (empty($payload['source_reference_no'])) {
                $payload['source_reference_no'] = null;
            }
        }

        $payload['request_type'] = $requestType;
        $payload['source_module'] = $sourceModule;
        $payload['target_module'] = $targetModule;
        $payload['route_label'] = $isProcurementRequest ? 'Inventory → Procurement' : ($sourceModule . ' → ' . $targetModule);

        $priority = $this->safeString($payload['priority'] ?? 'normal');
        if (!in_array($priority, array('low', 'normal', 'high', 'urgent'), true)) {
            $priority = 'normal';
        }

        $items = $payload['items'] ?? array();
        if (!is_array($items)) {
            $items = array();
        }

        $items = $this->enrichItemsWithWarehouseDelivery($brandId, $items);
        $items = $this->enrichItemsWithInventoryCatalog($brandId, $items);
        $payload['items'] = $items;
        $this->applyRequestLevelDeliveryFromItems($payload, $items);

        $this->beginTransaction();

        try {
            $requestNo = $this->generateRequestNo($brandId, $branchId);
            if ($this->isProcurementPurchaseType($requestType) && empty($payload['source_reference_no'])) {
                $payload['source_reference_no'] = $requestNo;
            }
            $status = !empty($payload['save_as_draft']) ? 'draft' : 'submitted';
            if ($isProcurementRequest && $status === 'submitted') {
                $status = 'sent_to_procurement';
            }
            $submittedAt = $status === 'submitted' || $status === 'sent_to_procurement' ? $this->now() : null;
            $approvalStatus = $isProcurementRequest ? 'approved' : 'pending';
            $approvedAt = ($isProcurementRequest && ($status === 'submitted' || $status === 'sent_to_procurement')) ? $this->now() : null;
            $fulfillmentStatus = $isProcurementRequest ? $this->procurementFulfillmentStatus($requestType) : 'not_started';

            $requests = $this->tableName('requests');

            $requestId = $this->insertRow($requests, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_label' => $this->nullIfEmpty($payload['department_label'] ?? ($payload['department_name'] ?? '')),
                'request_no' => $requestNo,
                'request_title' => $title,
                'request_description' => $this->nullIfEmpty($payload['request_description'] ?? ($payload['description'] ?? '')),
                'request_type' => $requestType,
                'request_category' => $this->nullIfEmpty($payload['request_category'] ?? ''),
                'source_module' => $sourceModule,
                'source_reference_type' => $this->nullIfEmpty($payload['source_reference_type'] ?? ''),
                'source_reference_id' => $this->intOrNull($payload['source_reference_id'] ?? 0),
                'source_reference_no' => $this->nullIfEmpty($payload['source_reference_no'] ?? ''),
                'target_module' => $targetModule,
                'target_reference_type' => $this->nullIfEmpty($payload['target_reference_type'] ?? ''),
                'target_reference_id' => $this->intOrNull($payload['target_reference_id'] ?? 0),
                'target_reference_no' => $this->nullIfEmpty($payload['target_reference_no'] ?? ''),
                'requested_by_user_id' => $userId > 0 ? $userId : null,
                'assigned_to_user_id' => $this->intOrNull($payload['assigned_to_user_id'] ?? 0),
                'assigned_role_id' => $this->intOrNull($payload['assigned_role_id'] ?? 0),
                'priority' => $priority,
                'request_status' => $status,
                'approval_status' => $approvalStatus,
                'fulfillment_status' => $fulfillmentStatus,
                'required_date' => $this->nullIfEmpty($payload['required_date'] ?? ''),
                'submitted_at' => $submittedAt,
                'approved_at' => $approvedAt,
                'total_estimated_amount' => 0.00,
                'currency_code' => $this->safeString($payload['currency_code'] ?? 'INR') ?: 'INR',
                'request_payload_json' => $this->jsonEncode($payload),
                'meta_json' => $this->jsonEncode(array(
                    'created_from' => 'inventory_request_center',
                    'schema_version' => 'v1',
                    'route_label' => $isProcurementRequest ? 'Inventory → Procurement' : ($sourceModule . ' → ' . $targetModule),
                    'request_reason' => $payload['request_reason'] ?? null,
                )),
                'status' => 'active',
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $this->now(),
            ));

            if ($requestId <= 0) {
                throw new RuntimeException('Unable to create request.');
            }

            $total = $this->saveRequestItems($requestId, $brandId, $items, $payload['currency_code'] ?? 'INR');
            $this->updateRows($requests, array('total_estimated_amount' => $total), array('id' => $requestId, 'brand_id' => $brandId));

            $this->insertRequestLink($requestId, $brandId, $sourceModule, $payload['source_reference_type'] ?? 'manual_request', $payload['source_reference_id'] ?? null, $payload['source_reference_no'] ?? $requestNo, 'source', $payload);

            if ($targetModule !== '') {
                $this->insertRequestLink($requestId, $brandId, $targetModule, $payload['target_reference_type'] ?? 'target_module', $payload['target_reference_id'] ?? null, $payload['target_reference_no'] ?? null, 'target', $payload);
            }

            $this->addRequestEvent($requestId, $brandId, 'request.created', 'Request created', 'New request created from Inventory Request Center.', null, $status, null, $approvalStatus, $sourceModule, $userId, $payload);

            $this->createNotification($brandId, $branchId, $payload['assigned_to_user_id'] ?? null, $targetModule, 'Request created', $requestNo . ' - ' . $title, 'erp_request', $requestId, $priority, $userId);

            if ($targetModule === 'procurement' && $this->isProcurementPurchaseType($requestType)) {
                $this->ensureProcurementIntegrationRequest($requestId, $brandId, $branchId, $userId, $requestNo, $title, $requestType, $payload);
            }

            $this->commit();

            return array('id' => $requestId, 'request_no' => $requestNo);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    protected function saveRequestItems($requestId, $brandId, array $items, $currencyCode)
    {
        $table = $this->tableName('request_items');
        $total = 0.0;
        $lineNo = 1;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $itemName = $this->safeString($item['item_name'] ?? ($item['name'] ?? ''));
            if ($itemName === '') {
                $itemId = (int) ($item['item_reference_id'] ?? ($item['item_id'] ?? 0));
                if ($itemId > 0) {
                    $item = $this->enrichRequestItemWithInventoryCatalog($brandId, $item);
                    $itemName = $this->safeString($item['item_name'] ?? ($item['name'] ?? ''));
                }
            }

            if ($itemName === '') {
                continue;
            }

            $qty = $this->decimal($item['requested_qty'] ?? ($item['quantity'] ?? 0));
            if ($qty <= 0) {
                throw new RuntimeException('Requested quantity must be greater than zero for ' . $itemName . '.');
            }
            $unitPrice = $this->decimal($item['estimated_unit_price'] ?? ($item['unit_price'] ?? 0));
            $lineTotal = $qty * $unitPrice;
            $total += $lineTotal;

            $this->insertRow($table, array(
                'request_id' => (int) $requestId,
                'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId),
                'line_no' => $lineNo,
                'item_source_module' => $this->nullIfEmpty($item['item_source_module'] ?? ''),
                'item_reference_type' => $this->nullIfEmpty($item['item_reference_type'] ?? ''),
                'item_reference_id' => $this->intOrNull($item['item_reference_id'] ?? 0),
                'item_code' => $this->nullIfEmpty($item['item_code'] ?? ''),
                'item_name' => $itemName,
                'item_description' => $this->nullIfEmpty($item['item_description'] ?? ($item['description'] ?? '')),
                'category_id' => $this->intOrNull($item['category_id'] ?? 0),
                'unit_id' => $this->intOrNull($item['unit_id'] ?? 0),
                'unit_name' => $this->nullIfEmpty($item['unit_name'] ?? ($item['unit'] ?? '')),
                'requested_qty' => $qty,
                'approved_qty' => 0.0,
                'available_qty' => $this->decimal($item['available_qty'] ?? 0),
                'reserved_qty' => 0.0,
                'issued_qty' => 0.0,
                'shortage_qty' => $this->decimal($item['shortage_qty'] ?? 0),
                'estimated_unit_price' => $unitPrice,
                'estimated_total' => $lineTotal,
                'currency_code' => $this->safeString($currencyCode) ?: 'INR',
                'item_status' => 'pending',
                'item_snapshot_json' => $this->jsonEncode($item),
                'status' => 'active',
                'created_at' => $this->now(),
            ));

            $lineNo += 1;
        }

        return $total;
    }

    protected function generateRequestNo($brandId, $branchId)
    {
        $table = $this->tableName('numbering');
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $branchCompare = \App\Services\ERP\FactorBranchId::normalize($branchId);

        $row = $this->fetchOne(
            "
            SELECT id, prefix, current_number, padding_length, suffix
            FROM `{$table}`
            WHERE brand_id = ?
              AND module_key = 'requests'
              AND sequence_key = 'request_no'
              AND status = 'active'
            ORDER BY CASE WHEN IFNULL(branch_id, '') = ? THEN 0 ELSE 1 END, id ASC
            LIMIT 1
            ",
            array($brandId, $branchCompare)
        );

        if (empty($row)) {
            $sequenceId = $this->insertRow($table, array(
                'brand_id' => $brandId,
                'branch_id' => $branchCompare !== '' ? $branchCompare : null,
                'module_key' => 'requests',
                'sequence_key' => 'request_no',
                'prefix' => 'REQ-',
                'current_number' => 0,
                'padding_length' => 5,
                'reset_rule' => 'yearly',
                'status' => 'active',
                'created_at' => $this->now(),
            ));

            $row = array(
                'id' => $sequenceId,
                'prefix' => 'REQ-',
                'current_number' => 0,
                'padding_length' => 5,
                'suffix' => null,
            );
        }

        $next = (int) $row['current_number'] + 1;
        $padding = (int) $row['padding_length'];
        if ($padding <= 0) {
            $padding = 5;
        }

        $this->updateRows($table, array('current_number' => $next), array('id' => (int) $row['id']));

        return (string) $row['prefix'] . str_pad((string) $next, $padding, '0', STR_PAD_LEFT) . (string) ($row['suffix'] ?? '');
    }

    protected function insertRequestLink($requestId, $brandId, $moduleKey, $referenceType, $referenceId, $referenceNo, $linkType, array $snapshot)
    {
        return 0;
    }

    public function updateRequestStatus(array $context, array $payload)
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $requestId = (int) ($payload['id'] ?? ($payload['request_id'] ?? 0));
        $action = $this->safeString($payload['action'] ?? '');
        $note = $this->safeString($payload['note'] ?? '');

        if ($requestId <= 0) {
            throw new RuntimeException('Request id is required.');
        }

        $details = $this->getRequestDetails($context, $requestId);
        $old = $details['request'];

        $requestStatus = $old['request_status'];
        $approvalStatus = $old['approval_status'];
        $fulfillmentStatus = $old['fulfillment_status'];
        $eventKey = 'request.updated';
        $eventTitle = 'Request updated';
        $update = array('updated_by_user_id' => $userId > 0 ? $userId : null);

        if ($action === 'approve') {
            $requestStatus = 'approved';
            $approvalStatus = 'approved';
            $update['approved_at'] = $this->now();
            $eventKey = 'request.approved';
            $eventTitle = 'Request approved';
            $this->setApprovedQuantitiesForRequest($requestId, $brandId);
        } elseif ($action === 'reject') {
            $requestStatus = 'rejected';
            $approvalStatus = 'rejected';
            $update['rejected_at'] = $this->now();
            $eventKey = 'request.rejected';
            $eventTitle = 'Request rejected';
        } elseif ($action === 'start') {
            $requestStatus = 'in_progress';
            $fulfillmentStatus = 'in_progress';
            $eventKey = 'request.started';
            $eventTitle = 'Request processing started';
        } elseif ($action === 'shortage') {
            $requestStatus = 'shortage';
            $fulfillmentStatus = 'shortage';
            $eventKey = 'request.shortage_marked';
            $eventTitle = 'Stock shortage marked';
        } elseif ($action === 'send_to_procurement') {
            $requestType = $this->safeString($payload['request_type'] ?? ($old['request_type'] ?? ''));
            if (!$this->isProcurementPurchaseType($requestType)) {
                $requestType = ($old['request_type'] ?? '') === 'purchase_return_request' ? 'purchase_return_request' : 'purchase_request';
            }

            $requestStatus = 'sent_to_procurement';
            $fulfillmentStatus = $this->procurementFulfillmentStatus($requestType);
            $approvalStatus = 'approved';
            $update['approved_at'] = $this->now();
            $update['request_type'] = $requestType;
            $update['request_category'] = $this->safeString($payload['request_category'] ?? '') ?: $this->defaultRequestCategory($requestType);
            $update['source_reference_type'] = $requestType;
            $update['source_reference_no'] = $this->safeString($payload['source_reference_no'] ?? ($old['source_reference_no'] ?? '')) ?: ($old['request_no'] ?? null);
            $update['target_module'] = 'procurement';
            $update['target_reference_type'] = $this->procurementTargetReferenceType($requestType);
            $eventKey = 'request.sent_to_procurement';
            $eventTitle = 'Request sent to procurement';
        } elseif ($action === 'close') {
            if (strtolower(trim((string) ($old['request_type'] ?? ''))) === 'purchase_request') {
                $poId = (int) ($details['procurement_po_id'] ?? 0);
                if ($poId <= 0) {
                    $payloadJson = json_decode((string) ($old['request_payload_json'] ?? ''), true);
                    if (is_array($payloadJson)) {
                        $poId = (int) ($payloadJson['po_id'] ?? ($payloadJson['procurement_po_id'] ?? 0));
                    }
                }
                if ($poId > 0) {
                    $returnModel = new \App\Models\Procurement\ProcurementReturnModel();
                    if ($returnModel->hasOpenPrnForPo($brandId, $poId)) {
                        throw new RuntimeException('Cannot close purchase request while an open PRN exists for this PO.');
                    }
                }
            }
            $requestStatus = 'closed';
            $fulfillmentStatus = 'completed';
            $update['closed_at'] = $this->now();
            $eventKey = 'request.closed';
            $eventTitle = 'Request closed';
        } elseif ($action === 'cancel') {
            $requestStatus = 'cancelled';
            $update['cancelled_at'] = $this->now();
            $eventKey = 'request.cancelled';
            $eventTitle = 'Request cancelled';
        } elseif ($action === 'assign') {
            $update['assigned_to_user_id'] = $this->intOrNull($payload['assigned_to_user_id'] ?? 0);
            $update['assigned_role_id'] = $this->intOrNull($payload['assigned_role_id'] ?? 0);
            $eventKey = 'request.assigned';
            $eventTitle = 'Request assigned';
        } else {
            throw new RuntimeException('Invalid request action.');
        }

        if ($action !== 'assign') {
            $update['request_status'] = $requestStatus;
            $update['approval_status'] = $approvalStatus;
            $update['fulfillment_status'] = $fulfillmentStatus;
        }

        $requests = $this->tableName('requests');

        $this->beginTransaction();

        try {
            $this->updateRows($requests, $update, array('id' => $requestId, 'brand_id' => $brandId));

            $this->addRequestEvent(
                $requestId,
                $brandId,
                $eventKey,
                $eventTitle,
                $note !== '' ? $note : $eventTitle,
                $old['request_status'],
                $requestStatus,
                $old['approval_status'],
                $approvalStatus,
                'inventory',
                $userId,
                $payload
            );

            if ($note !== '') {
                $this->addComment($context, array(
                    'request_id' => $requestId,
                    'comment_text' => $note,
                    'comment_type' => 'status_note',
                    'created_by_module' => 'inventory',
                ));
            }

            $targetUser = $update['assigned_to_user_id'] ?? ($old['requested_by_user_id'] ?? null);
            $this->createNotification($brandId, $branchId, $targetUser, 'requests', $eventTitle, $old['request_no'] . ' - ' . $old['request_title'], 'erp_request', $requestId, $old['priority'], $userId);

            if ($action === 'send_to_procurement') {
                $integrationType = $update['request_type'] ?? ($old['request_type'] ?? 'purchase_request');
                $integrationPayload = array_merge($old, $payload, array(
                    'request_type' => $integrationType,
                    'request_category' => $update['request_category'] ?? ($old['request_category'] ?? null),
                    'source_reference_type' => $update['source_reference_type'] ?? $integrationType,
                    'source_reference_no' => $update['source_reference_no'] ?? ($old['request_no'] ?? null),
                    'target_module' => 'procurement',
                    'target_reference_type' => $update['target_reference_type'] ?? $this->procurementTargetReferenceType($integrationType),
                ));
                $this->ensureProcurementIntegrationRequest($requestId, $brandId, $branchId, $userId, $old['request_no'] ?? ('REQ-' . $requestId), $old['request_title'] ?? 'Inventory request', $integrationType, $integrationPayload);
            }

            if (in_array($action, array('cancel', 'reject'), true)) {
                $this->releaseReservationsForRequest($context, $requestId, $userId);
            }

            $this->commit();

            $result = array('id' => $requestId, 'action' => $action);

            // Authoritative path: Approve → Check/Plan Supply → Reserve → Create Outbound.
            // Do not auto-reserve via the legacy reserveStock path after approval.
            if ($action === 'approve') {
                $result['next_action'] = 'generate_supply_plan';
                $result['message'] = 'Approved. Generate a supply plan, reserve available stock, then create Outbound.';
            }

            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }


    protected function isProcurementPurchaseType($requestType)
    {
        return in_array($requestType, array('purchase_request', 'purchase_return_request'), true);
    }

    protected function defaultRequestCategory($requestType)
    {
        if ($requestType === 'purchase_return_request') {
            return 'vendor_return';
        }

        if ($requestType === 'purchase_request') {
            return 'material_purchase';
        }

        return null;
    }

    protected function procurementFulfillmentStatus($requestType)
    {
        if ($requestType === 'purchase_return_request') {
            return 'return_requested';
        }

        if ($requestType === 'purchase_request') {
            return 'procurement_pending';
        }

        return 'not_started';
    }

    protected function procurementTargetReferenceType($requestType)
    {
        return $requestType === 'purchase_return_request'
            ? 'procurement_purchase_return_request'
            : 'procurement_incoming_request';
    }

    protected function procurementRequestKey($requestType)
    {
        return $requestType === 'purchase_return_request'
            ? 'inventory.purchase_return_request.procurement_requested'
            : 'inventory.purchase_request.procurement_requested';
    }

    protected function ensureProcurementIntegrationRequest($requestId, $brandId, $branchId, $userId, $requestNo, $title, $requestType, array $payload)
    {
        if (!$this->isProcurementPurchaseType($requestType)) {
            return 0;
        }

        $table = $this->tableName('module_integration_requests');
        $requestKey = $this->procurementRequestKey($requestType);
        $referenceType = $requestType === 'purchase_return_request' ? 'inventory_purchase_return' : $requestType;
        $referenceId = (int) $requestId;

        $integrationPayload = array(
            'request_id' => $referenceId,
            'request_no' => $requestNo,
            'request_title' => $title,
            'request_type' => $requestType,
            'request_category' => $this->defaultRequestCategory($requestType),
            'request_reason' => $payload['request_reason'] ?? null,
            'return_details' => $payload['return_details'] ?? null,
            'source_module' => 'inventory',
            'target_module' => 'procurement',
            'source_reference_type' => $requestType,
            'source_reference_no' => $requestNo,
            'target_reference_type' => $this->procurementTargetReferenceType($requestType),
            'request_key' => $requestKey,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'payload' => $payload,
        );

        $existing = $this->fetchOne(
            "
            SELECT id
            FROM `{$table}`
            WHERE target_module = 'procurement'
              AND request_key = ?
              AND reference_type = ?
              AND reference_id = ?
              AND request_status IN ('pending', 'processing', 'submitted')
            ORDER BY id DESC
            LIMIT 1
            ",
            array($requestKey, $referenceType, $referenceId)
        );

        $sourceModule = $this->safeString($payload['source_module'] ?? 'inventory');
        if ($sourceModule === '') {
            $sourceModule = 'inventory';
        }

        $row = array(
            'request_id' => $referenceId,
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId),
            'branch_id' => $branchId,
            'source_module' => $sourceModule,
            'target_module' => 'procurement',
            'request_key' => $requestKey,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'request_status' => 'pending',
            'payload_json' => $this->jsonEncode($integrationPayload),
            'response_json' => null,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
            'processed_at' => null,
            'error_message' => null,
        );

        if (!empty($existing['id'])) {
            $update = $row;
            unset($update['created_at']);
            unset($update['created_by_user_id']);
            $this->updateRows($table, $update, array('id' => (int) $existing['id']));
            return (int) $existing['id'];
        }

        return $this->insertRow($table, $row);
    }

    public function addComment(array $context, array $payload)
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $requestId = (int) ($payload['request_id'] ?? 0);
        $comment = $this->safeString($payload['comment_text'] ?? ($payload['comment'] ?? ''));

        if ($requestId <= 0 || $comment === '') {
            throw new RuntimeException('Request id and comment are required.');
        }

        $this->getRequestDetails($context, $requestId);

        $table = $this->tableName('request_comments');
        $commentId = $this->insertRow($table, array(
            'request_id' => $requestId,
            'brand_id' => $brandId,
            'comment_text' => $comment,
            'comment_type' => $this->safeString($payload['comment_type'] ?? 'comment') ?: 'comment',
            'created_by_module' => $this->safeString($payload['created_by_module'] ?? 'inventory') ?: 'inventory',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'is_internal' => !empty($payload['is_internal']) ? 1 : 0,
            'status' => 'active',
            'created_at' => $this->now(),
        ));

        $this->addRequestEvent($requestId, $brandId, 'request.comment.created', 'Comment added', $comment, null, null, null, null, 'inventory', $userId, $payload);

        return array('id' => $commentId);
    }

    public function noteOutboundStage(array $context, $requestId, $stageCode, $failed = false)
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $requestId = (int) $requestId;
        $details = $this->getRequestDetails($context, $requestId);
        $request = $details['request'];
        if (in_array(strtolower((string) ($request['request_status'] ?? '')), array('completed', 'cancelled', 'rejected', 'closed'), true)) {
            return $details;
        }
        $labels = array(
            'pick' => array('picking', 'Sent to warehouse pick'),
            'outbound_qc' => array('quality_check', 'Picked items are with QC'),
            'pack' => array('packing', 'QC passed. Packing can take the items'),
            'dispatch' => array('dispatching', 'Packed items are with Logistics'),
            'qc_failed' => array('qc_failed', 'Outbound QC failed. The items stay out of dispatch'),
        );
        $stageCode = (string) $stageCode;
        $pair = isset($labels[$stageCode]) ? $labels[$stageCode] : array('in_progress', 'Outbound step updated');
        $this->updateRows($this->tableName('requests'), array(
            'request_status' => 'in_progress',
            'fulfillment_status' => $pair[0],
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));
        $this->addRequestEvent(
            $requestId,
            $brandId,
            'inventory.outbound_stage',
            $failed ? 'QC failed' : 'Outbound step',
            $pair[1],
            $request['request_status'] ?? null,
            'in_progress',
            $request['approval_status'] ?? null,
            $request['approval_status'] ?? null,
            'inventory',
            $userId,
            array('stage' => $stageCode)
        );
        return $this->getRequestDetails($context, $requestId);
    }

    protected function addRequestEvent($requestId, $brandId, $eventKey, $title, $note, $oldRequestStatus, $newRequestStatus, $oldApprovalStatus, $newApprovalStatus, $module, $userId, array $payload)
    {
        $table = $this->tableName('request_events');

        return $this->insertRow($table, array(
            'request_id' => (int) $requestId,
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId),
            'event_key' => $eventKey,
            'event_title' => $title,
            'event_note' => $note,
            'old_request_status' => $oldRequestStatus,
            'new_request_status' => $newRequestStatus,
            'old_approval_status' => $oldApprovalStatus,
            'new_approval_status' => $newApprovalStatus,
            'event_payload_json' => $this->jsonEncode($payload),
            'created_by_module' => $module,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'status' => 'active',
            'created_at' => $this->now(),
        ));
    }

    protected function createNotification($brandId, $branchId, $targetUserId, $moduleKey, $title, $message, $referenceType, $referenceId, $priority, $createdByUserId)
    {
        $table = $this->tableName('notifications');

        return $this->insertRow($table, array(
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId),
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
            'target_user_id' => $this->intOrNull($targetUserId),
            'target_role_id' => null,
            'title' => $title,
            'message' => $message,
            'notification_type' => 'request',
            'reference_type' => $referenceType,
            'reference_id' => (int) $referenceId,
            'action_url' => 'inventory?page=requests&request_id=' . (int) $referenceId,
            'payload_json' => $this->jsonEncode(array('request_id' => (int) $referenceId)),
            'priority' => in_array($priority, array('low', 'normal', 'high', 'urgent'), true) ? $priority : 'normal',
            'is_broadcast' => 0,
            'created_by_user_id' => $createdByUserId > 0 ? $createdByUserId : null,
            'created_at' => $this->now(),
            'status' => 'active',
        ));
    }

    protected function inventoryTableName($key)
    {
        if (!isset($this->inventoryTables[$key])) {
            throw new RuntimeException('Unknown inventory table key: ' . $key);
        }

        return '`' . $this->inventoryDbName . '`.`' . $this->inventoryTables[$key] . '`';
    }

    protected function insertInventoryRow($key, array $data)
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = 'INSERT INTO ' . $this->inventoryTableName($key) . ' (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->prepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function updateInventoryRows($key, array $data, array $where)
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = '`' . $column . '` = ?';
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }

        $sql = 'UPDATE ' . $this->inventoryTableName($key) . ' SET ' . implode(', ', $setParts) . ' WHERE ' . implode(' AND ', $whereParts);
        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    protected function getInventoryItems(array $context)
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            return array();
        }

        $items = $this->inventoryTableName('items');
        $rows = $this->fetchAll(
            "
            SELECT
                i.id, i.item_code, i.sku, i.item_name, i.unit_id, i.category_id,
                i.item_type, i.is_stockable, i.supply_policy,
                i.is_purchasable, i.is_manufacturable, i.standard_cost,
                i.reorder_level, i.batch_tracking_enabled,
                i.serial_tracking_enabled, i.expiry_tracking_enabled,
                i.warranty_tracking_enabled, i.valuation_method,
                u.unit_name, u.unit_short_name,
                c.category_code, c.category_name
            FROM {$items} i
            LEFT JOIN `{$this->inventoryDbName}`.`inventory_units` u
              ON u.id=i.unit_id AND u.brand_id=i.brand_id
            LEFT JOIN `{$this->inventoryDbName}`.`inventory_categories` c
              ON c.id=i.category_id AND c.brand_id=i.brand_id
            WHERE i.brand_id = ?
              AND i.status = 'active'
              AND COALESCE(i.is_stockable, 1) = 1
              AND i.item_type != 'service_item'
            ORDER BY i.item_name ASC
            LIMIT 5000
            ",
            array($brandId)
        );

        $itemIds = array();
        foreach ($rows as $row) {
            $itemIds[] = (int) ($row['id'] ?? 0);
        }
        $availableByItem = $this->getLiveAvailableQtyMap($context, $itemIds);
        foreach ($rows as &$row) {
            $itemId = (int) ($row['id'] ?? 0);
            $row['available_qty'] = isset($availableByItem[$itemId]) ? (float) $availableByItem[$itemId] : 0.0;
        }
        unset($row);

        return $rows;
    }

    protected function requireBranchConstraint(array &$clauses, array &$params, $branchId, $column)
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            $clauses[] = '1 = 0';
            return;
        }
        $clauses[] = $column . ' = ?';
        $params[] = $branchId;
    }

    protected function getInventoryWarehouses(array $context)
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);

        if ($this->brandMissing($brandId)) {
            return array();
        }

        $warehouses = $this->inventoryTableName('warehouses');
        $params = array($brandId);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return array();
        }
        $where = "brand_id = ? AND status = 'active' AND branch_id = ?";
        $params[] = $branchId;

        return $this->fetchAll(
            "
            SELECT id, warehouse_code, warehouse_name, warehouse_type, is_default,
                   address_line1, address_line2, city, state, country, pincode
            FROM {$warehouses}
            WHERE {$where}
            ORDER BY is_default DESC, warehouse_name ASC
            LIMIT 200
            ",
            $params
        );
    }

    protected function formatWarehouseAddress(array $warehouse)
    {
        $parts = array();

        foreach (array('address_line1', 'address_line2', 'city', 'state', 'pincode', 'country') as $key) {
            $value = trim((string) ($warehouse[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return implode(', ', $parts);
    }

    protected function getWarehouseDeliveryDetails($brandId, $warehouseId)
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $warehouseId = (int) $warehouseId;

        if ($this->brandMissing($brandId) || $warehouseId <= 0) {
            return array();
        }

        static $cache = array();
        $cacheKey = $brandId . ':' . $warehouseId;

        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $warehouses = $this->inventoryTableName('warehouses');
        $row = $this->fetchOne(
            "
            SELECT id, warehouse_code, warehouse_name, warehouse_type,
                   address_line1, address_line2, city, state, country, pincode
            FROM {$warehouses}
            WHERE brand_id = ?
              AND id = ?
              AND status = 'active'
            LIMIT 1
            ",
            array($brandId, $warehouseId)
        );

        if (empty($row)) {
            $cache[$cacheKey] = array();
            return array();
        }

        $address = $this->formatWarehouseAddress($row);
        $name = trim((string) ($row['warehouse_name'] ?? ''));

        $details = array(
            'delivery_warehouse_id' => (int) $row['id'],
            'preferred_warehouse_id' => (int) $row['id'],
            'warehouse_id' => (int) $row['id'],
            'delivery_warehouse_name' => $name,
            'warehouse_name' => $name,
            'warehouse_code' => trim((string) ($row['warehouse_code'] ?? '')),
            'warehouse_type' => trim((string) ($row['warehouse_type'] ?? '')),
            'delivery_address' => $address,
            'warehouse_address' => $address,
        );

        $cache[$cacheKey] = $details;

        return $details;
    }

    protected function enrichRequestItemWithWarehouseDelivery($brandId, array $item)
    {
        $warehouseId = (int) ($item['delivery_warehouse_id'] ?? ($item['preferred_warehouse_id'] ?? ($item['warehouse_id'] ?? 0)));

        if ($warehouseId <= 0) {
            return $item;
        }

        $details = $this->getWarehouseDeliveryDetails($brandId, $warehouseId);

        if (empty($details)) {
            return $item;
        }

        foreach ($details as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }

            if (!isset($item[$key]) || $item[$key] === '' || $item[$key] === null) {
                $item[$key] = $value;
            }
        }

        return $item;
    }

    protected function enrichItemsWithInventoryCatalog($brandId, array $items)
    {
        $enriched = array();

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $enriched[] = $this->enrichRequestItemWithInventoryCatalog($brandId, $item);
        }

        return $enriched;
    }

    protected function enrichRequestItemWithInventoryCatalog($brandId, array $item)
    {
        $itemName = trim((string) ($item['item_name'] ?? ($item['name'] ?? '')));
        $itemId = (int) ($item['item_reference_id'] ?? ($item['item_id'] ?? 0));

        if ($itemName !== '' || $itemId <= 0) {
            return $item;
        }

        $itemsTable = $this->inventoryTableName('items');
        $unitsTable = '`' . $this->inventoryDbName . '`.`inventory_units`';
        $row = $this->fetchOne(
            "
            SELECT i.id, i.item_code, i.item_name, i.description, i.category_id, i.unit_id,
                   COALESCE(NULLIF(u.unit_name, ''), u.unit_short_name, '') AS unit_name
            FROM {$itemsTable} i
            LEFT JOIN {$unitsTable} u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            WHERE i.brand_id = ?
              AND i.id = ?
              AND i.status = 'active'
            LIMIT 1
            ",
            array($brandId, $itemId)
        );

        if (empty($row)) {
            return $item;
        }

        if (empty($item['item_reference_type'])) {
            $item['item_reference_type'] = 'inventory_item';
        }

        if (empty($item['item_source_module'])) {
            $item['item_source_module'] = 'inventory';
        }

        if (empty($item['item_code'])) {
            $item['item_code'] = trim((string) ($row['item_code'] ?? ''));
        }

        $item['item_name'] = trim((string) ($row['item_name'] ?? ''));
        if (empty($item['item_description'])) {
            $item['item_description'] = trim((string) ($row['description'] ?? ''));
        }

        if (empty($item['category_id']) && !empty($row['category_id'])) {
            $item['category_id'] = (int) $row['category_id'];
        }

        if (empty($item['unit_id']) && !empty($row['unit_id'])) {
            $item['unit_id'] = (int) $row['unit_id'];
        }

        if (empty($item['unit_name'])) {
            $item['unit_name'] = trim((string) ($row['unit_name'] ?? ''));
        }

        return $item;
    }

    protected function enrichItemsWithWarehouseDelivery($brandId, array $items)
    {
        $enriched = array();

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $enriched[] = $this->enrichRequestItemWithWarehouseDelivery($brandId, $item);
        }

        return $enriched;
    }

    protected function applyRequestLevelDeliveryFromItems(array &$payload, array $items)
    {
        if (empty($items)) {
            return;
        }

        $warehouseIds = array();
        $warehouseNames = array();
        $addresses = array();

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $warehouseId = (int) ($item['delivery_warehouse_id'] ?? ($item['preferred_warehouse_id'] ?? ($item['warehouse_id'] ?? 0)));
            if ($warehouseId > 0) {
                $warehouseIds[$warehouseId] = true;
            }

            $name = trim((string) ($item['delivery_warehouse_name'] ?? ($item['warehouse_name'] ?? '')));
            if ($name !== '') {
                $warehouseNames[$name] = true;
            }

            $address = trim((string) ($item['delivery_address'] ?? ($item['warehouse_address'] ?? '')));
            if ($address !== '') {
                $addresses[$address] = true;
            }
        }

        if (count($warehouseIds) === 1) {
            $ids = array_keys($warehouseIds);
            $payload['delivery_warehouse_id'] = (int) $ids[0];
        }

        if (count($warehouseNames) === 1) {
            $names = array_keys($warehouseNames);
            $payload['delivery_warehouse_name'] = $names[0];
            $payload['warehouse_name'] = $names[0];
        }

        if (count($addresses) === 1) {
            $addrs = array_keys($addresses);
            $payload['delivery_address'] = $addrs[0];
            $payload['warehouse_address'] = $addrs[0];
        }
    }

    protected function resolveInventoryItemId(array $context, array $requestItem)
    {
        $brandId = $this->scopeBrand($context);
        $itemId = (int) ($requestItem['item_reference_id'] ?? 0);

        if ($itemId > 0) {
            return $itemId;
        }

        $items = $this->inventoryTableName('items');
        $params = array($brandId);
        $where = array('brand_id = ?', "status = 'active'");

        $code = $this->safeString($requestItem['item_code'] ?? '');
        $name = $this->safeString($requestItem['item_name'] ?? '');

        if ($code !== '') {
            $where[] = '(item_code = ? OR sku = ? OR barcode_value = ?)';
            $params[] = $code;
            $params[] = $code;
            $params[] = $code;
        } elseif ($name !== '') {
            $where[] = 'item_name = ?';
            $params[] = $name;
        } else {
            return 0;
        }

        $row = $this->fetchOne(
            "
            SELECT id
            FROM {$items}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY id ASC
            LIMIT 1
            ",
            $params
        );

        return (int) ($row['id'] ?? 0);
    }

    protected function getLiveAvailableQtyMap(array $context, array $itemIds): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $itemIds = array_values(array_unique(array_filter(array_map('intval', $itemIds))));
        if ($this->brandMissing($brandId) || empty($itemIds)) {
            return array();
        }

        $balances = $this->inventoryTableName('stock_balances');
        $locations = $this->inventoryTableName('locations');
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        $where = array(
            'sb.brand_id = ?',
            "sb.status = 'active'",
            "loc.status = 'active'",
            'COALESCE(loc.is_stock_holding, 1) = 1',
            'COALESCE(loc.is_quarantine, 0) = 0',
            'COALESCE(loc.is_receiving_staging, 0) = 0',
            'COALESCE(loc.is_outbound_staging, 0) = 0',
            "LOWER(COALESCE(loc.location_type, '')) NOT IN ('receiving_staging','outbound_staging','staging','quarantine')",
            "sb.item_id IN ({$placeholders})",
        );
        $params = array_merge(array($brandId), $itemIds);
        $this->requireBranchConstraint($where, $params, $branchId, 'sb.branch_id');

        $rows = $this->fetchAll(
            "SELECT sb.item_id, COALESCE(SUM(sb.available_quantity), 0) AS available_qty
             FROM {$balances} sb
             INNER JOIN {$locations} loc ON loc.id = sb.location_id AND loc.brand_id = sb.brand_id
             WHERE " . implode(' AND ', $where) . "
             GROUP BY sb.item_id",
            $params
        );

        $result = array();
        foreach ($itemIds as $itemId) {
            $result[(int) $itemId] = 0.0;
        }
        foreach ($rows as $row) {
            $result[(int) ($row['item_id'] ?? 0)] = $this->decimal($row['available_qty'] ?? 0);
        }
        return $result;
    }

    protected function getTotalAvailableQty(array $context, $itemId)
    {
        $itemId = (int) $itemId;
        $map = $this->getLiveAvailableQtyMap($context, array($itemId));
        return isset($map[$itemId]) ? $this->decimal($map[$itemId]) : 0.0;
    }

    /**
     * Authoritative stock check: generate/refresh supply plan (BOM + finished stock).
     * Legacy line-only checker remains as checkStockLegacy for internal compatibility.
     */
    public function checkStock(array $context, $requestId)
    {
        $this->findInventoryScopedRequestOrFail($context, $requestId);
        $supply = new InventoryRequestSupplyPlanningModel();
        $plan = $supply->generatePlan($context, (int) $requestId);

        return array(
            'delegated_to' => 'supply_plan',
            'request_id' => (int) $requestId,
            'plan' => $plan,
            'message' => 'Stock availability checked through the supply plan. Reserve available stock, then create Outbound.',
        );
    }

    /**
     * Authoritative reservation: supply-plan finished-stock reservation only.
     * Does not reduce on-hand; creates/updates inventory_reservations for the planned stock portion.
     */
    public function reserveStock(array $context, $requestId)
    {
        $this->findInventoryScopedRequestOrFail($context, $requestId);
        $supply = new InventoryRequestSupplyPlanningModel();
        $supply->generatePlan($context, (int) $requestId);
        $reserved = $supply->reserveFinishedStock($context, (int) $requestId);

        return array(
            'delegated_to' => 'supply_plan',
            'request_id' => (int) $requestId,
            'result' => $reserved,
            'message' => 'Finished stock reserved through the supply plan. Create Outbound from the reservation.',
        );
    }

    protected function checkStockLegacy(array $context, $requestId)
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $requestId = (int) $requestId;

        if ($requestId <= 0) {
            throw new RuntimeException('Request id is required.');
        }

        $details = $this->getRequestDetails($context, $requestId);
        $request = $details['request'];
        $items = $details['items'];

        if (empty($items)) {
            throw new RuntimeException('Request has no item lines.');
        }

        $itemTable = $this->tableName('request_items');
        $totalShortage = 0.0;
        $availableLines = 0;
        $checkedLines = 0;

        $this->beginTransaction();

        try {
            foreach ($items as $item) {
                $required = $this->decimal($item['approved_qty'] ?? 0);
                if ($required <= 0) {
                    $required = $this->decimal($item['requested_qty'] ?? 0);
                }

                $itemId = $this->resolveInventoryItemId($context, $item);
                $available = $itemId > 0 ? $this->getTotalAvailableQty($context, $itemId) : 0.0;
                $shortage = max($required - $available, 0);
                $status = 'not_mapped';

                if ($itemId > 0) {
                    if ($required <= 0) {
                        $status = 'pending';
                    } elseif ($available >= $required) {
                        $status = 'available';
                        $availableLines += 1;
                    } elseif ($available > 0) {
                        $status = 'partially_available';
                    } else {
                        $status = 'shortage';
                    }
                }

                $update = array(
                    'approved_qty' => $required,
                    'available_qty' => $available,
                    'shortage_qty' => $shortage,
                    'item_status' => $status,
                    'updated_at' => $this->now(),
                );

                if ($itemId > 0) {
                    $update['item_reference_type'] = 'inventory_item';
                    $update['item_reference_id'] = $itemId;
                }

                $this->updateRows($itemTable, $update, array('id' => (int) $item['id'], 'request_id' => $requestId));
                $totalShortage += $shortage;
                $checkedLines += 1;
            }

            $requestStatus = $totalShortage > 0 ? 'shortage' : 'approved';
            $fulfillmentStatus = $totalShortage > 0 ? 'shortage' : 'not_started';

            $this->updateRows($this->tableName('requests'), array(
                'request_status' => $requestStatus,
                'fulfillment_status' => $fulfillmentStatus,
                'updated_by_user_id' => $userId > 0 ? $userId : null,
            ), array('id' => $requestId, 'brand_id' => $brandId));

            $this->addRequestEvent(
                $requestId,
                $brandId,
                'inventory.stock_checked',
                'Stock availability checked',
                $totalShortage > 0 ? 'Stock checked with shortage.' : 'Stock is available for requested items.',
                $request['request_status'] ?? null,
                $requestStatus,
                $request['approval_status'] ?? null,
                $request['approval_status'] ?? null,
                'inventory',
                $userId,
                array('total_shortage_qty' => $totalShortage, 'checked_lines' => $checkedLines)
            );

            $this->commit();

            return array(
                'id' => $requestId,
                'checked_lines' => $checkedLines,
                'available_lines' => $availableLines,
                'total_shortage_qty' => $totalShortage,
                'request_status' => $requestStatus,
                'fulfillment_status' => $fulfillmentStatus,
            );
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    protected function getPreferredWarehouseId(array $item): int
    {
        $preferred = (int) ($item['preferred_warehouse_id'] ?? 0);
        if ($preferred > 0) {
            return $preferred;
        }

        $snapshot = $item['item_snapshot_json'] ?? '';
        if (is_string($snapshot) && $snapshot !== '') {
            $decoded = json_decode($snapshot, true);
            if (is_array($decoded)) {
                $preferred = (int) ($decoded['preferred_warehouse_id'] ?? 0);
                if ($preferred > 0) {
                    return $preferred;
                }
            }
        }

        return 0;
    }

    protected function assertStockWorkflowAllowed(array $request, string $step): void
    {
        $approval = (string) ($request['approval_status'] ?? '');
        $status = (string) ($request['request_status'] ?? '');

        if ($step === 'reserve') {
            if ($approval !== 'approved' && !in_array($status, array('approved', 'in_progress', 'shortage'), true)) {
                throw new RuntimeException('Request must be approved before reserving stock.');
            }
        }

        if ($step === 'issue') {
            if ($approval !== 'approved' && !in_array($status, array('approved', 'in_progress', 'partially_fulfilled', 'shortage'), true)) {
                throw new RuntimeException('Request must be approved before issuing stock.');
            }
        }
    }

    /**
     * Quick Counter Issue is only for immediate physical handover — not normal dispatch fulfilment.
     */
    protected function assertQuickCounterIssueAllowed(array $request, array $payload = array()): void
    {
        $mode = strtolower(trim((string) ($payload['issue_mode'] ?? '')));
        if ($mode !== 'quick_counter_issue') {
            throw new RuntimeException(
                'Direct stock issue is disabled for normal fulfilment. Use Reserve Stock and Create Outbound, '
                . 'or submit issue_mode=quick_counter_issue with handover confirmation.'
            );
        }

        if (empty($payload['handover_confirmed'])) {
            throw new RuntimeException('Quick Counter Issue requires handover_confirmed=true.');
        }

        $reason = trim((string) ($payload['handover_reason'] ?? ''));
        if ($reason === '') {
            throw new RuntimeException('Quick Counter Issue requires a non-empty handover_reason.');
        }

        $type = strtolower(trim((string) ($request['request_type'] ?? '')));
        $dispatchTypes = array('sales_dispatch', 'sales.stock_reservation.requested');
        if (in_array($type, $dispatchTypes, true)) {
            throw new RuntimeException(
                'Quick Counter Issue is not allowed for dispatch requests. Use Reserve Stock and Create Outbound.'
            );
        }
    }

    protected function setApprovedQuantitiesForRequest(int $requestId, string $brandId): void
    {
        $itemTable = $this->tableName('request_items');
        $this->executeStatement(
            "
            UPDATE `{$itemTable}`
            SET approved_qty = CASE WHEN approved_qty > 0 THEN approved_qty ELSE requested_qty END,
                updated_at = ?
            WHERE request_id = ? AND brand_id = ? AND status = 'active'
            ",
            array($this->now(), $requestId, $brandId)
        );
    }

    protected function writeReservationLedgerRow(array $context, int $requestId, array $balance, int $itemId, float $reserveQty, int $userId): void
    {
        if ($reserveQty <= 0) {
            return;
        }

        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $avgCost = $this->decimal($balance['average_cost'] ?? 0);
        $onHand = $this->decimal($balance['quantity_on_hand'] ?? 0);
        $newReserved = $this->decimal($balance['reserved_quantity'] ?? 0);

        $this->insertInventoryRow('stock_ledger', array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'warehouse_id' => (int) ($balance['warehouse_id'] ?? 0),
            'location_id' => $this->intOrNull($balance['location_id'] ?? 0),
            'item_id' => $itemId,
            'batch_id' => $this->intOrNull($balance['batch_id'] ?? 0),
            'serial_id' => $this->intOrNull($balance['serial_id'] ?? 0),
            'movement_date' => $this->now(),
            'movement_type' => 'reservation',
            'source_module' => 'inventory',
            'reference_type' => 'erp_request',
            'reference_id' => $requestId,
            'quantity_in' => 0,
            'quantity_out' => $reserveQty,
            'balance_after' => $onHand,
            'unit_cost' => $avgCost,
            'total_value' => $reserveQty * $avgCost,
            'remarks' => 'Stock reserved for ERP request #' . $requestId,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
        ));
    }

    protected function consumeReservationForIssue(string $brandId, int $requestId, int $itemId, int $warehouseId, float $qty): void
    {
        if ($qty <= 0) {
            return;
        }

        $reservations = $this->inventoryTableName('reservations');
        $reservationItems = $this->inventoryTableName('reservation_items');

        $lines = $this->fetchAll(
            "
            SELECT ri.id, ri.reserved_qty, ri.released_qty, ri.consumed_qty, ri.reservation_id
            FROM {$reservationItems} ri
            INNER JOIN {$reservations} r ON r.id = ri.reservation_id AND r.brand_id = ri.brand_id
            WHERE r.brand_id = ?
              AND r.reference_type = 'erp_request'
              AND r.reference_id = ?
              AND r.reservation_status = 'active'
              AND ri.item_id = ?
              AND ri.warehouse_id = ?
              AND (ri.reserved_qty - ri.released_qty - ri.consumed_qty) > 0
            ORDER BY ri.id ASC
            ",
            array($brandId, $requestId, $itemId, $warehouseId)
        );

        $remaining = $qty;
        $touchedReservations = array();

        foreach ($lines as $line) {
            if ($remaining <= 0) {
                break;
            }

            $open = $this->decimal($line['reserved_qty'] ?? 0)
                - $this->decimal($line['released_qty'] ?? 0)
                - $this->decimal($line['consumed_qty'] ?? 0);

            if ($open <= 0) {
                continue;
            }

            $use = min($remaining, $open);
            $this->executeStatement(
                "UPDATE {$reservationItems} SET consumed_qty = consumed_qty + ? WHERE id = ?",
                array($use, (int) ($line['id'] ?? 0))
            );

            $touchedReservations[(int) ($line['reservation_id'] ?? 0)] = true;
            $remaining -= $use;
        }

        foreach (array_keys($touchedReservations) as $reservationId) {
            if ($reservationId <= 0) {
                continue;
            }

            $openRow = $this->fetchOne(
                "
                SELECT COALESCE(SUM(reserved_qty - released_qty - consumed_qty), 0) AS open_qty
                FROM {$reservationItems}
                WHERE reservation_id = ?
                ",
                array($reservationId)
            );

            if ($this->decimal($openRow['open_qty'] ?? 0) <= 0) {
                $this->executeStatement(
                    "UPDATE {$reservations} SET reservation_status = 'consumed', updated_at = ? WHERE id = ? AND brand_id = ?",
                    array($this->now(), $reservationId, $brandId)
                );
            }
        }
    }

    protected function handleShortageAfterReserve(array $context, $requestId, array $request, float $totalShortage, $userId): void
    {
        if ($totalShortage <= 0) {
            return;
        }

        $behavior = (new InventoryWorkflowPolicy())->shortageBehavior($context);
        $requestType = (string) ($request['request_type'] ?? '');

        if ($behavior === 'hold_pending') {
            return;
        }

        if ($behavior === 'auto_reject') {
            $this->updateRequestStatus($context, array(
                'request_id' => $requestId,
                'action' => 'reject',
                'note' => 'Auto-rejected due to inventory shortage policy.',
            ));

            return;
        }

        if (in_array($requestType, array('stock_request', 'material_request'), true)) {
            $this->updateRequestStatus($context, array(
                'request_id' => $requestId,
                'action' => 'send_to_procurement',
                'request_type' => 'purchase_request',
                'request_category' => 'material_purchase',
                'note' => 'Shortage routed to procurement per inventory policy.',
            ));
        }
    }

    protected function getAllocatableBalances(array $context, $itemId, int $preferredWarehouseId = 0)
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $balances = $this->inventoryTableName('stock_balances');
        $locations = '`' . $this->inventoryDbName . '`.`inventory_warehouse_locations`';

        $where = array('sb.brand_id = ?', 'sb.item_id = ?', "sb.status = 'active'", '(sb.available_quantity > 0 OR sb.reserved_quantity > 0)');
        $params = array($brandId, (int) $itemId);

        $this->requireBranchConstraint($where, $params, $branchId, 'sb.branch_id');

        $order = 'sb.available_quantity DESC, sb.quantity_on_hand DESC, sb.id ASC';
        if ($preferredWarehouseId > 0) {
            $order = 'CASE WHEN sb.warehouse_id = ' . (int) $preferredWarehouseId . ' THEN 0 ELSE 1 END ASC, ' . $order;
        }

        return $this->fetchAll(
            "
            SELECT sb.*
            FROM {$balances} sb
            INNER JOIN {$locations} loc
              ON loc.id = sb.location_id AND loc.brand_id = sb.brand_id
            WHERE " . implode(' AND ', $where) . "
              AND loc.status = 'active'
              AND loc.is_stock_holding = 1
              AND loc.is_quarantine = 0
              AND loc.is_receiving_staging = 0
            ORDER BY {$order}
            ",
            $params
        );
    }

    protected function reserveStockLegacy(array $context, $requestId)
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $userId = (int) ($context['user_id'] ?? 0);
        $requestId = (int) $requestId;

        $details = $this->getRequestDetails($context, $requestId);
        $request = $details['request'];
        $items = $details['items'];

        $this->assertStockWorkflowAllowed($request, 'reserve');

        $this->beginTransaction();

        try {
            $reservationId = 0;
            $reservationNo = 'RSV-REQ-' . $requestId . '-' . date('YmdHis');
            $totalReserved = 0.0;
            $totalShortage = 0.0;

            foreach ($items as $item) {
                $required = $this->decimal($item['approved_qty'] ?? 0);
                if ($required <= 0) {
                    $required = $this->decimal($item['requested_qty'] ?? 0);
                }

                $alreadyReserved = $this->decimal($item['reserved_qty'] ?? 0);
                $alreadyIssued = $this->decimal($item['issued_qty'] ?? 0);
                $need = max($required - $alreadyReserved - $alreadyIssued, 0);

                if ($need <= 0) {
                    continue;
                }

                $itemId = $this->resolveInventoryItemId($context, $item);
                if ($itemId <= 0) {
                    $totalShortage += $need;
                    continue;
                }

                $masterItem = $this->fetchOne(
                    'SELECT id, item_type, is_stockable, status FROM inventory_items WHERE id = ? AND brand_id = ? LIMIT 1',
                    array($itemId, $brandId)
                );
                try {
                    (new InventoryItemMasterPolicy())->assertStockOperationAllowed($masterItem, 'reserve');
                } catch (\Throwable $e) {
                    $totalShortage += $need;
                    continue;
                }

                if ($reservationId <= 0) {
                    $reservationId = $this->insertInventoryRow('reservations', array(
                        'brand_id' => $brandId,
                        'branch_id' => $branchId,
                        'reservation_no' => $reservationNo,
                        'reservation_date' => date('Y-m-d'),
                        'source_module' => 'inventory',
                        'reference_type' => 'erp_request',
                        'reference_id' => $requestId,
                        'reservation_status' => 'active',
                        'reserved_by_user_id' => $userId > 0 ? $userId : null,
                        'remarks' => 'Reserved from Inventory Request ' . ($request['request_no'] ?? $requestId),
                        'created_at' => $this->now(),
                    ));
                }

                $remaining = $need;
                $allocated = 0.0;
                $balances = $this->getAllocatableBalances($context, $itemId, $this->getPreferredWarehouseId($item));

                foreach ($balances as $balance) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $available = $this->decimal($balance['available_quantity'] ?? 0);
                    if ($available <= 0) {
                        continue;
                    }

                    $reserveQty = min($remaining, $available);
                    $newAvailable = $available - $reserveQty;
                    $newReserved = $this->decimal($balance['reserved_quantity'] ?? 0) + $reserveQty;

                    $this->updateInventoryRows('stock_balances', array(
                        'reserved_quantity' => $newReserved,
                        'available_quantity' => $newAvailable,
                        'last_movement_at' => $this->now(),
                    ), array('id' => (int) $balance['id']));

                    $this->insertInventoryRow('reservation_items', array(
                        'brand_id' => $brandId,
                        'reservation_id' => $reservationId,
                        'warehouse_id' => (int) ($balance['warehouse_id'] ?? 0),
                        'location_id' => $this->intOrNull($balance['location_id'] ?? 0),
                        'item_id' => $itemId,
                        'batch_id' => $this->intOrNull($balance['batch_id'] ?? 0),
                        'serial_id' => $this->intOrNull($balance['serial_id'] ?? 0),
                        'reserved_qty' => $reserveQty,
                        'released_qty' => 0,
                        'consumed_qty' => 0,
                        'created_at' => $this->now(),
                    ));

                    $balance['reserved_quantity'] = $newReserved;
                    $balance['available_quantity'] = $newAvailable;
                    $this->writeReservationLedgerRow($context, $requestId, $balance, $itemId, $reserveQty, $userId);

                    $remaining -= $reserveQty;
                    $allocated += $reserveQty;
                }

                $newReservedItemQty = $alreadyReserved + $allocated;
                $shortage = max($required - $newReservedItemQty - $alreadyIssued, 0);
                $status = $shortage <= 0 ? 'reserved' : ($newReservedItemQty > 0 ? 'partially_reserved' : 'shortage');

                $this->updateRows($this->tableName('request_items'), array(
                    'item_reference_type' => 'inventory_item',
                    'item_reference_id' => $itemId,
                    'reserved_qty' => $newReservedItemQty,
                    'shortage_qty' => $shortage,
                    'item_status' => $status,
                    'updated_at' => $this->now(),
                ), array('id' => (int) $item['id'], 'request_id' => $requestId));

                $totalReserved += $allocated;
                $totalShortage += $shortage;
            }

            $requestStatus = $totalReserved > 0 ? 'in_progress' : 'shortage';
            $fulfillmentStatus = $totalShortage > 0 ? 'partially_fulfilled' : 'in_progress';

            $this->updateRows($this->tableName('requests'), array(
                'request_status' => $requestStatus,
                'fulfillment_status' => $fulfillmentStatus,
                'updated_by_user_id' => $userId > 0 ? $userId : null,
            ), array('id' => $requestId, 'brand_id' => $brandId));

            $this->addRequestEvent(
                $requestId,
                $brandId,
                'inventory.stock_reserved',
                'Stock reserved',
                $totalReserved > 0 ? 'Stock reserved for request.' : 'No stock could be reserved.',
                $request['request_status'] ?? null,
                $requestStatus,
                $request['approval_status'] ?? null,
                $request['approval_status'] ?? null,
                'inventory',
                $userId,
                array('reservation_id' => $reservationId, 'reserved_qty' => $totalReserved, 'shortage_qty' => $totalShortage)
            );

            $this->commit();

            if ($totalShortage > 0) {
                $this->handleShortageAfterReserve($context, $requestId, $request, $totalShortage, $userId);
            }

            return array(
                'id' => $requestId,
                'reservation_id' => $reservationId,
                'reserved_qty' => $totalReserved,
                'shortage_qty' => $totalShortage,
                'request_status' => $requestStatus,
                'fulfillment_status' => $fulfillmentStatus,
            );
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Fulfil open request quantities through the canonical Stock Out service.
     * The request layer updates ERP request status only; it never mutates an
     * Inventory balance or ledger row itself.
     */
    public function issueStock(array $context, $requestId, array $payload = array())
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $requestId = (int) $requestId;
        $details = $this->getRequestDetails($context, $requestId);
        $request = $details['request'];
        $items = $details['items'];
        $requestedLines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        $lineOptions = array();
        foreach ($requestedLines as $line) {
            if (is_array($line) && (int) ($line['request_item_id'] ?? 0) > 0) {
                $lineOptions[(int) $line['request_item_id']] = $line;
            }
        }

        if (in_array(strtolower((string) ($request['request_status'] ?? '')), array('cancelled','rejected','closed','completed'), true)) {
            throw new RuntimeException('This request is already closed and cannot be fulfilled from stock.');
        }

        $posting = new InventoryStockPostingService();
        $posted = array();
        $totalIssued = 0.0;
        foreach ($items as $item) {
            $requestItemId = (int) ($item['id'] ?? 0);
            $itemId = $this->resolveInventoryItemId($context, $item);
            if ($requestItemId <= 0 || $itemId <= 0) {
                continue;
            }
            $required = (float) ($item['approved_qty'] ?? 0);
            if ($required <= 0) {
                $required = (float) ($item['requested_qty'] ?? 0);
            }
            $alreadyIssued = max((float) ($item['issued_qty'] ?? 0), 0);
            $openQty = max($required - $alreadyIssued, 0);
            if ($openQty <= 0) {
                continue;
            }
            $option = $lineOptions[$requestItemId] ?? array();
            if (!empty($requestedLines) && empty($option)) {
                continue;
            }
            $requestedIssueQty = (float) ($option['quantity'] ?? $openQty);
            $remaining = min(max($requestedIssueQty, 0), $openQty);
            if ($remaining <= 0) {
                continue;
            }

            $where = array('sb.brand_id=?', 'sb.item_id=?', "sb.status='active'", 'sb.available_quantity>0', "l.status='active'", 'l.is_stock_holding=1', 'l.is_quarantine=0', 'l.is_receiving_staging=0', 'l.is_outbound_staging=0');
            $params = array($brandId, $itemId);
            $warehouseId = (int) ($option['warehouse_id'] ?? 0);
            $locationId = (int) ($option['location_id'] ?? 0);
            $batchId = (int) ($option['batch_id'] ?? 0);
            $serialId = (int) ($option['serial_id'] ?? 0);
            if ($warehouseId > 0) { $where[] = 'sb.warehouse_id=?'; $params[] = $warehouseId; }
            if ($locationId > 0) { $where[] = 'sb.location_id=?'; $params[] = $locationId; }
            if ($batchId > 0) { $where[] = 'sb.batch_id=?'; $params[] = $batchId; }
            if ($serialId > 0) { $where[] = 'sb.serial_id=?'; $params[] = $serialId; }
            $balances = $this->fetchAll(
                "SELECT sb.id, sb.warehouse_id, sb.location_id, sb.batch_id, sb.serial_id, sb.available_quantity
                 FROM `{$this->inventoryDbName}`.`inventory_stock_balances` sb
                 INNER JOIN `{$this->inventoryDbName}`.`inventory_warehouse_locations` l
                   ON l.id=sb.location_id AND l.brand_id=sb.brand_id
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY sb.available_quantity DESC, sb.id ASC",
                $params
            );

            $lineIssued = 0.0;
            foreach ($balances as $balance) {
                if ($remaining <= 0.0001) { break; }
                $qty = min($remaining, (float) ($balance['available_quantity'] ?? 0));
                if ((int) ($balance['serial_id'] ?? 0) > 0) { $qty = min($qty, 1.0); }
                if ($qty <= 0) { continue; }
                $result = $posting->postMovement($context, array(
                    'item_id' => $itemId,
                    'warehouse_id' => (int) $balance['warehouse_id'],
                    'location_id' => (int) $balance['location_id'],
                    'batch_id' => (int) ($balance['batch_id'] ?? 0),
                    'serial_id' => (int) ($balance['serial_id'] ?? 0),
                    'quantity' => $qty,
                    'voucher_date' => date('Y-m-d'),
                    'reference_type' => 'erp_request',
                    'reference_id' => $requestId,
                    'remarks' => 'Request Fulfillment ' . (string) ($request['request_no'] ?? $requestId) . ' · line #' . $requestItemId,
                    'idempotency_key' => 'request-' . $requestId . '-line-' . $requestItemId . '-balance-' . (int) $balance['id'] . '-issued-' . number_format($alreadyIssued + $lineIssued, 4, '.', ''),
                ), 'stock_out');
                $posted[] = array_merge($result, array('request_item_id' => $requestItemId, 'item_id' => $itemId));
                $lineIssued += $qty;
                $remaining -= $qty;
            }

            $newIssued = $alreadyIssued + $lineIssued;
            $shortage = max($required - $newIssued, 0);
            $this->updateRows($this->tableName('request_items'), array(
                'item_reference_type' => 'inventory_item',
                'item_reference_id' => $itemId,
                'issued_qty' => $newIssued,
                'shortage_qty' => $shortage,
                'item_status' => $shortage <= 0 ? 'delivered' : ($newIssued > 0 ? 'partially_delivered' : 'shortage'),
                'updated_at' => $this->now(),
            ), array('id' => $requestItemId, 'request_id' => $requestId));
            $totalIssued += $lineIssued;
        }

        $totals = $this->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN approved_qty>0 THEN approved_qty ELSE requested_qty END),0) AS required_qty,
                    COALESCE(SUM(issued_qty),0) AS issued_qty
             FROM `{$this->tableName('request_items')}` WHERE request_id=? AND status<>'deleted'",
            array($requestId)
        );
        $requiredTotal = (float) ($totals['required_qty'] ?? 0);
        $issuedTotal = (float) ($totals['issued_qty'] ?? 0);
        $pendingTotal = max($requiredTotal - $issuedTotal, 0);
        $requestStatus = $pendingTotal <= 0.0001 && $issuedTotal > 0 ? 'completed' : ($issuedTotal > 0 ? 'partially_fulfilled' : 'shortage');
        $fulfillmentStatus = $pendingTotal <= 0.0001 && $issuedTotal > 0 ? 'fully_delivered' : ($issuedTotal > 0 ? 'partially_delivered' : 'shortage');
        $this->updateRows($this->tableName('requests'), array(
            'request_status' => $requestStatus,
            'fulfillment_status' => $fulfillmentStatus,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => $requestId, 'brand_id' => $brandId));
        $this->addRequestEvent($requestId, $brandId, 'inventory.request_stock_out', 'Stock issued', $totalIssued > 0 ? 'Request fulfilled through canonical Stock Out.' : 'No available stock could be issued.', $request['request_status'] ?? null, $requestStatus, $request['approval_status'] ?? null, $request['approval_status'] ?? null, 'inventory', $userId, array('postings' => $posted, 'issued_qty' => $totalIssued, 'pending_qty' => $pendingTotal));

        return array('id'=>$requestId,'postings'=>$posted,'issued_qty'=>$totalIssued,'pending_qty'=>$pendingTotal,'request_status'=>$requestStatus,'fulfillment_status'=>$fulfillmentStatus,'issue_mode'=>'canonical_stock_out');
    }

    public function releaseReservationsForRequest(array $context, $requestId, $userId = 0)
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $requestId = (int) $requestId;
        $userId = (int) $userId;

        if ($this->brandMissing($brandId) || $requestId <= 0) {
            return array('released_qty' => 0);
        }

        $reservations = $this->inventoryTableName('reservations');
        $reservationItems = $this->inventoryTableName('reservation_items');
        $balances = $this->inventoryTableName('stock_balances');
        $ledger = $this->inventoryTableName('stock_ledger');
        $itemTable = $this->tableName('request_items');

        $resRows = $this->fetchAll(
            "
            SELECT id, reservation_no
            FROM {$reservations}
            WHERE brand_id = ?
              AND reference_type = 'erp_request'
              AND reference_id = ?
              AND reservation_status = 'active'
            ",
            array($brandId, $requestId)
        );

        if (empty($resRows)) {
            return array('released_qty' => 0);
        }

        $totalReleased = 0.0;

        foreach ($resRows as $resRow) {
            $reservationId = (int) ($resRow['id'] ?? 0);
            if ($reservationId <= 0) {
                continue;
            }

            $lines = $this->fetchAll(
                "
                SELECT *
                FROM {$reservationItems}
                WHERE reservation_id = ?
                  AND (reserved_qty - released_qty - consumed_qty) > 0
                ",
                array($reservationId)
            );

            foreach ($lines as $line) {
                $releaseQty = $this->decimal($line['reserved_qty'] ?? 0)
                    - $this->decimal($line['released_qty'] ?? 0)
                    - $this->decimal($line['consumed_qty'] ?? 0);

                if ($releaseQty <= 0) {
                    continue;
                }

                $balanceId = (int) ($line['warehouse_id'] ?? 0);
                $itemId = (int) ($line['item_id'] ?? 0);
                $locationId = $this->intOrNull($line['location_id'] ?? 0);

                $balance = $this->fetchOne(
                    "
                    SELECT *
                    FROM {$balances}
                    WHERE brand_id = ?
                      AND warehouse_id = ?
                      AND item_id = ?
                      AND status = 'active'
                      " . ($locationId ? ' AND location_id = ?' : ' AND (location_id IS NULL OR location_id = 0)') . "
                    ORDER BY id ASC
                    LIMIT 1
                    ",
                    $locationId
                        ? array($brandId, (int) ($line['warehouse_id'] ?? 0), $itemId, $locationId)
                        : array($brandId, (int) ($line['warehouse_id'] ?? 0), $itemId)
                );

                if (!empty($balance['id'])) {
                    $newReserved = max($this->decimal($balance['reserved_quantity'] ?? 0) - $releaseQty, 0);
                    $newAvailable = $this->decimal($balance['quantity_on_hand'] ?? 0) - $newReserved;

                    $this->executeStatement(
                        "UPDATE {$balances} SET reserved_quantity = ?, available_quantity = ?, last_movement_at = ? WHERE id = ?",
                        array($newReserved, $newAvailable, $this->now(), (int) $balance['id'])
                    );

                    $this->insertInventoryRow('stock_ledger', array(
                        'brand_id' => $brandId,
                        'branch_id' => $branchId,
                        'warehouse_id' => (int) ($balance['warehouse_id'] ?? 0),
                        'location_id' => $this->intOrNull($balance['location_id'] ?? 0),
                        'item_id' => $itemId,
                        'movement_date' => $this->now(),
                        'movement_type' => 'reservation_release',
                        'source_module' => 'inventory',
                        'reference_type' => 'erp_request',
                        'reference_id' => $requestId,
                        'quantity_in' => $releaseQty,
                        'quantity_out' => 0,
                        'balance_after' => $this->decimal($balance['quantity_on_hand'] ?? 0),
                        'unit_cost' => $this->decimal($balance['average_cost'] ?? 0),
                        'total_value' => $releaseQty * $this->decimal($balance['average_cost'] ?? 0),
                        'remarks' => 'Reservation released for cancelled/rejected request #' . $requestId,
                        'created_by_user_id' => $userId > 0 ? $userId : null,
                        'created_at' => $this->now(),
                    ));
                }

                $this->executeStatement(
                    "UPDATE {$reservationItems} SET released_qty = released_qty + ? WHERE id = ?",
                    array($releaseQty, (int) ($line['id'] ?? 0))
                );

                $totalReleased += $releaseQty;
            }

            $this->executeStatement(
                "UPDATE {$reservations} SET reservation_status = 'released', updated_at = ? WHERE id = ?",
                array($this->now(), $reservationId)
            );
        }

        $this->executeStatement(
            "
            UPDATE `{$itemTable}`
            SET reserved_qty = 0,
                item_status = CASE WHEN issued_qty > 0 THEN item_status ELSE 'pending' END,
                updated_at = ?
            WHERE request_id = ?
              AND brand_id = ?
              AND reserved_qty > 0
            ",
            array($this->now(), $requestId, $brandId)
        );

        if ($totalReleased > 0) {
            $this->addRequestEvent(
                $requestId,
                $brandId,
                'inventory.stock_released',
                'Reservations released',
                'Reserved stock released after request cancellation or rejection.',
                null,
                null,
                null,
                null,
                'inventory',
                $userId,
                array('released_qty' => $totalReleased)
            );
        }

        return array('released_qty' => $totalReleased);
    }


    /**
     * Idempotent fulfillment reconciliation for the new Inventory Outwards module.
     * The authoritative issue quantities are posted Outwards vouchers; input rows
     * contain earliest source baseline + SUM(posted Outwards line quantities).
     * This never calls issueStock(), which would post stock a second time.
     */
    public function syncOutwardPosted(array $context, int $requestId, array $postedLines): array
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId) || $requestId <= 0) throw new RuntimeException('Invalid Inventory request scope.');
        $detail = $this->getRequestDetails($context, $requestId);
        $request = $detail['request'] ?? array();
        $branch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $sourceBranch = \App\Services\ERP\FactorBranchId::normalize($request['branch_id'] ?? '');
        if ($branch === '' || $sourceBranch !== $branch) {
            throw new RuntimeException('Source request branch does not match the active Factor branch.');
        }
        $byId = array();
        foreach ((array) ($detail['items'] ?? array()) as $line) $byId[(int) $line['id']] = $line;
        $this->beginTransaction();
        try {
            foreach ($postedLines as $one) {
                $lineId = (int) ($one['request_line_id'] ?? 0);
                if (!isset($byId[$lineId])) throw new RuntimeException('An outward source line is missing.');
                $line = $byId[$lineId];
                $baseline = max(0, (float) ($one['baseline'] ?? 0));
                $posted = max(0, (float) ($one['issued'] ?? 0));
                $required = max(0, (float) ($line['required_qty'] ?? 0));
                $issued = max((float) ($line['issued_qty'] ?? 0), $baseline + $posted);
                if ($issued > $required + 0.0001) throw new RuntimeException('Source request fulfillment would exceed approved quantity.');
                $pending = max(0, $required - $issued);
                $this->updateRows($this->tableName('request_items'), array(
                    'issued_qty'=>$issued, 'shortage_qty'=>$pending,
                    'item_status'=>$pending < 0.0001 ? 'delivered' : ($issued > 0 ? 'partially_delivered' : 'shortage'),
                    'updated_at'=>$this->now(),
                ), array('id'=>$lineId,'request_id'=>$requestId));
                $byId[$lineId]['issued_qty']=$issued;
            }
            $requiredTotal=0.0;$issuedTotal=0.0;
            foreach ($byId as $line) {
                $requiredTotal+=max(0,(float)($line['required_qty']??0));
                $issuedTotal+=max(0,(float)($line['issued_qty']??0));
            }
            $pending=max(0,$requiredTotal-$issuedTotal);
            $status=$pending<0.0001&&$issuedTotal>0 ? 'completed' : ($issuedTotal>0?'partially_fulfilled':'shortage');
            $fulfillment=$pending<0.0001&&$issuedTotal>0 ? 'fully_delivered' : ($issuedTotal>0?'partially_delivered':'shortage');
            $this->updateRows($this->tableName('requests'),array(
                'request_status'=>$status,'fulfillment_status'=>$fulfillment,
                'updated_by_user_id'=>(int)($context['user_id']??0),'updated_at'=>$this->now(),
            ),array('id'=>$requestId,'brand_id'=>$brandId));
            $this->commit();
            return array('status'=>$status,'fulfillment_status'=>$fulfillment,'issued'=>$issuedTotal,'pending'=>$pending);
        } catch (\Throwable $e) {$this->rollback();throw $e;}
    }

}

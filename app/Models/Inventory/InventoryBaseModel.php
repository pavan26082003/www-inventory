<?php

namespace App\Models\Inventory;

use Config\Inventory_Database;
use mysqli;
use RuntimeException;

class InventoryBaseModel
{
    protected mysqli $db;

    protected array $inventoryTables = array(
        'categories'                => 'inventory_categories',
        'units'                     => 'inventory_units',
        'items'                     => 'inventory_items',
        'item_attributes'           => 'inventory_item_attributes',
        'item_attribute_values'     => 'inventory_item_attribute_values',
        'item_attribute_options'    => 'inventory_item_attribute_options',
        'item_templates'            => 'inventory_item_templates',
        'item_template_attributes'  => 'inventory_item_template_attributes',
        'item_template_categories'  => 'inventory_item_template_categories',
        'product_families'          => 'inventory_product_families',
        'family_attribute_values'  => 'inventory_family_attribute_values',
        'item_uoms'                 => 'inventory_item_uoms',
        'item_import_maps'          => 'inventory_item_import_maps',
        'item_import_jobs'          => 'inventory_item_import_jobs',
        'boms'                      => 'inventory_boms',
        'bom_versions'              => 'inventory_bom_versions',
        'bom_version_lines'         => 'inventory_bom_version_lines',
        'warehouses'                => 'inventory_warehouses',
        'locations'                 => 'inventory_warehouse_locations',
        'batches'                   => 'inventory_batches',
        'serials'                   => 'inventory_serial_numbers',
        'stock_vouchers'            => 'inventory_stock_vouchers',
        'stock_voucher_items'       => 'inventory_stock_voucher_items',
        'stock_balances'            => 'inventory_stock_balances',
        'stock_ledger'              => 'inventory_stock_ledger',
        'opening_stock'             => 'inventory_opening_stock',
        'opening_stock_items'       => 'inventory_opening_stock_items',
        'settings'                  => 'inventory_settings',
        'audit_logs'                => 'inventory_audit_logs',
        'storage_profile_masters'   => 'inventory_storage_profile_masters',
        'storage_profile_assignments' => 'inventory_storage_profile_assignments',
        'item_governance'           => 'inventory_item_governance',
        'identifiers'               => 'inventory_identifiers',
        'identifier_events'         => 'inventory_identifier_events',
        'warehouse_governance'      => 'inventory_warehouse_governance',
        'warehouse_capabilities'    => 'inventory_warehouse_capabilities',
        'location_profiles'         => 'inventory_location_profiles',
        'warehouse_location_settings' => 'inventory_warehouse_location_settings',
        'warehouse_location_roles'  => 'inventory_warehouse_location_roles',
        'warehouse_routes'          => 'inventory_warehouse_routes',
    );

    public function __construct(?mysqli $connection = null)
    {
        $this->db = $connection ?: Inventory_Database::connect();
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->inventoryTables[$key])) {
            throw new RuntimeException("Unknown Inventory table key: {$key}");
        }

        return $this->inventoryTables[$key];
    }

    protected function fetchAll(string $sql, array $params = array()): array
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

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? array();
    }

    protected function executeStatement(string $sql, array $params = array()): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return false;
        }

        // Capture before close: mysqli connection affected_rows becomes -1 after stmt->close().
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    /**
     * Execute a write statement and return affected_rows before the statement is closed.
     *
     * Callers must not read $this->db->affected_rows after executeStatement()/this method
     * returns — closing the prepared statement clears the connection-level count.
     *
     * @return int affected rows on success; -1 when prepare/execute failed
     */
    protected function executeAffectingStatement(string $sql, array $params = array()): int
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return -1;
        }

        $affected = (int) $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    protected function insertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data);
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO {$table} (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->prepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data, $where, true);
        if (empty($data)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    protected function prepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            log_message('error', 'Inventory SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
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
            log_message('error', 'Inventory SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    protected function getParamTypes(array $params): string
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

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    protected function today(): string
    {
        return date('Y-m-d');
    }

    protected function safeString($value): string
    {
        return trim((string) $value);
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    protected function numeric($value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    protected function beginTransaction(): void
    {
        $this->db->begin_transaction();
    }

    protected function commit(): void
    {
        $this->db->commit();
    }

    protected function rollback(): void
    {
        $this->db->rollback();
    }

    /**
     * Factor brand code for this request. Numeric surrogate ids are mapped
     * once, then rejected as a tenant key.
     */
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

    protected function hasPostedStockMovement(string $brandId, string $referenceType, int $referenceId, string $voucherType): bool
    {
        return $this->findPostedVoucherId($brandId, $referenceType, $referenceId, $voucherType) > 0;
    }

    protected function findPostedVoucherId(string $brandId, string $referenceType, int $referenceId, string $voucherType): int
    {
        if ($this->brandMissing($brandId) || $referenceType === '' || $referenceId <= 0) {
            return 0;
        }

        $vouchers = $this->tableName('stock_vouchers');
        $row = $this->fetchOne(
            "SELECT id FROM `{$vouchers}` WHERE brand_id = ? AND reference_type = ? AND reference_id = ? AND voucher_type = ? AND status = 'posted' ORDER BY id DESC LIMIT 1",
            array($brandId, $referenceType, $referenceId, $voucherType)
        );

        return (int) ($row['id'] ?? 0);
    }

    public function addInventoryAuditLog(array $data): int
    {
        return $this->insertRow($this->tableName('audit_logs'), array(
            'brand_id'      => $data['brand_id'] ?? null,
            'branch_id'     => $data['branch_id'] ?? null,
            'user_id'       => $data['user_id'] ?? null,
            'action_key'    => $data['action_key'] ?? 'inventory.unknown',
            'record_table'  => $data['record_table'] ?? null,
            'record_id'     => $data['record_id'] ?? null,
            'old_data_json' => isset($data['old_data']) ? json_encode($data['old_data']) : null,
            'new_data_json' => isset($data['new_data']) ? json_encode($data['new_data']) : null,
            'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'    => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'created_at'    => $this->now(),
        ));
    }

    /**
     * A Factor branch id. An empty value is rejected and is not company-wide access.
     *
     * @param mixed $value
     * @return string
     */
    protected function requireFactorBranch($value)
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($value);
        if ($branchId === '') {
            throw new RuntimeException('A valid Factor branch is required.');
        }
        return $branchId;
    }

    /**
     * Confirm the branch belongs to this company for the signed-in Factor user.
     *
     * @param mixed $userId
     * @param mixed $companyId
     * @param mixed $branchId
     * @return string
     */
    protected function assertFactorBranch($userId, $companyId, $branchId)
    {
        $branchId = $this->requireFactorBranch($branchId);
        $userId = (int) $userId;
        $companyKey = \App\Services\ERP\CanonicalBrandId::code($companyId);
        if ($userId <= 0 || $companyKey === '') {
            throw new RuntimeException('A signed-in user and company are required.');
        }
        $result = (new \App\Services\ERP\ErpOrganizationService())->branchBelongsToCompany($userId, $companyKey, $branchId);
        if (empty($result['ok'])) {
            $code = isset($result['error']['code']) ? (string) $result['error']['code'] : '';
            if ($code === 'organization_unavailable') {
                throw new RuntimeException('Factor organization data is unavailable.');
            }
            throw new RuntimeException('Branch is inactive, invalid, or belongs to another company.');
        }
        return $branchId;
    }

    /**
     * Exact branch predicate. An invalid branch matches nothing.
     *
     * @param array $clauses
     * @param array $params
     * @param mixed $branchId
     * @param string $column
     */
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

    /**
     * The authorized branch is the context branch. A different requested branch fails closed.
     *
     * @param array $context
     * @param array $filters
     * @param string $filterKey
     * @return string
     */
    protected function scopeBranchId(array $context, array $filters = array(), $filterKey = 'branch_id')
    {
        $contextBranch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $requested = '';
        if ($filterKey !== '' && array_key_exists($filterKey, $filters)) {
            $requested = \App\Services\ERP\FactorBranchId::normalize($filters[$filterKey]);
        }
        if ($filterKey !== 'branch_id' && array_key_exists('branch_id', $filters)) {
            $also = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id']);
            if ($also !== '' && $requested !== '' && $also !== $requested) {
                return '';
            }
            if ($requested === '') {
                $requested = $also;
            }
        }
        if ($contextBranch === '') {
            return '';
        }
        if ($requested !== '' && $requested !== $contextBranch) {
            return '';
        }
        return $contextBranch;
    }
}

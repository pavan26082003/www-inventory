<?php

namespace App\Models\Inventory;

use InvalidArgumentException;
use RuntimeException;

/**
 * Canonical barcode / QR / RFID identifier workflow.
 *
 * Phase 3 keeps inventory_identifiers as the source of truth while
 * synchronising the legacy barcode and RFID tables for backward compatibility.
 * PHP 7.4.33 compatible.
 */
class InventoryIdentifierModel extends InventoryFoundationModel
{
    protected array $phase3Columns = array(
        'verification_state',
        'verified_by_user_id',
        'verified_at',
        'label_template',
        'print_count',
        'last_printed_at',
        'scan_count',
        'last_scanned_at',
        'replacement_identifier_id',
    );

    /**
     * Identifier lifecycle is independent from the retired governance and
     * storage-profile masters. Keep the inherited persistence helpers while
     * validating only the identifier schema that this class actually uses.
     */
    protected function assertFoundationAvailable(): void
    {
        $required = array(
            'id', 'brand_id', 'identifier_kind', 'identifier_value',
            'normalized_value', 'entity_type', 'entity_id', 'status',
        );
        $missing = array_values(array_diff($required, $this->tableColumns('inventory_identifiers')));
        if (!empty($missing)) {
            throw new RuntimeException('Inventory identifier schema is incomplete: ' . implode(', ', $missing));
        }
    }

    public function schemaStatus(): array
    {
        $this->assertFoundationAvailable();
        $columns = $this->tableColumns('inventory_identifiers');
        $missing = array_values(array_diff($this->phase3Columns, $columns));

        return array(
            'ready' => empty($missing) ? 1 : 0,
            'missing_columns' => $missing,
            'migration_key' => '20260801_inventory_identifier_phase3_v1',
        );
    }

    public function workspace(array $context, array $filters = array()): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $kind = $this->safeKind((string) ($filters['identifier_kind'] ?? 'barcode'));
        $search = trim((string) ($filters['search'] ?? ''));
        $entityType = strtolower(trim((string) ($filters['entity_type'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $verification = strtolower(trim((string) ($filters['verification_state'] ?? '')));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(10, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = array('x.brand_id = ?', 'x.identifier_kind = ?');
        $params = array($brandId, $kind);

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(x.identifier_value LIKE ? OR x.normalized_value LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR b.batch_no LIKE ? OR s.serial_no LIKE ? OR w.warehouse_code LIKE ? OR w.warehouse_name LIKE ? OR l.location_code LIKE ? OR l.location_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
        }
        if ($entityType !== '' && in_array($entityType, $this->entityTypes(), true)) {
            $where[] = 'x.entity_type = ?';
            $params[] = $entityType;
        }
        if ($status !== '' && in_array($status, $this->identifierStatuses(), true)) {
            $where[] = 'x.status = ?';
            $params[] = $status;
        }
        if ($verification !== '' && in_array($verification, array('verified', 'unverified'), true)) {
            $where[] = 'x.verification_state = ?';
            $params[] = $verification;
        }

        $count = $this->fetchOne(
            "SELECT COUNT(*) AS row_count FROM inventory_identifiers x
            LEFT JOIN inventory_items i ON i.brand_id = x.brand_id AND i.id = x.item_id
            LEFT JOIN inventory_batches b ON b.brand_id = x.brand_id AND b.id = x.batch_id
            LEFT JOIN inventory_serial_numbers s ON s.brand_id = x.brand_id AND s.id = x.serial_id
            LEFT JOIN inventory_warehouses w ON w.brand_id = x.brand_id AND w.id = x.warehouse_id
            LEFT JOIN inventory_warehouse_locations l ON l.brand_id = x.brand_id AND l.id = x.location_id
            WHERE " . implode(' AND ', $where),
            $params
        );

        $rows = $this->fetchAll(
            "SELECT x.*, i.item_code, i.sku, i.item_name, b.batch_no, s.serial_no,
                    w.warehouse_code, w.warehouse_name, l.location_code, l.location_name,
                    l.zone_name, l.rack_name, l.bin_name
             FROM inventory_identifiers x
             LEFT JOIN inventory_items i ON i.brand_id = x.brand_id AND i.id = x.item_id
             LEFT JOIN inventory_batches b ON b.brand_id = x.brand_id AND b.id = x.batch_id
             LEFT JOIN inventory_serial_numbers s ON s.brand_id = x.brand_id AND s.id = x.serial_id
             LEFT JOIN inventory_warehouses w ON w.brand_id = x.brand_id AND w.id = x.warehouse_id
             LEFT JOIN inventory_warehouse_locations l ON l.brand_id = x.brand_id AND l.id = x.location_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY x.status = 'active' DESC, x.verification_state = 'verified' DESC,
                      COALESCE(x.updated_at, x.assigned_at) DESC, x.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, array($limit, $offset))
        );

        foreach ($rows as &$row) {
            $row = $this->formatIdentifierRow($row);
        }
        unset($row);

        $summary = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'active') AS active,
                    SUM(status = 'inactive') AS inactive,
                    SUM(status IN ('retired','lost','damaged')) AS unavailable,
                    SUM(verification_state = 'verified') AS verified,
                    SUM(verification_state = 'unverified') AS unverified,
                    SUM(status = 'active' AND verification_state = 'verified') AS operational,
                    COALESCE(SUM(print_count), 0) AS print_count,
                    COALESCE(SUM(scan_count), 0) AS scan_count
             FROM inventory_identifiers
             WHERE brand_id = ? AND identifier_kind = ?",
            array($brandId, $kind)
        );

        foreach ($summary as $key => $value) {
            $summary[$key] = (int) ($value ?? 0);
        }

        return array(
            'meta' => array(
                'identifier_version' => 'phase3_v1',
                'identifier_kind' => $kind,
                'brand_id' => $brandId,
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0),
            ),
            'summary' => $summary,
            'rows' => $rows,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => (int) ($count['row_count'] ?? 0),
                'pages' => max(1, (int) ceil(((int) ($count['row_count'] ?? 0)) / $limit)),
            ),
            'options' => array(
                'entity_types' => $this->entityTypes(),
                'statuses' => $this->identifierStatuses(),
                'verification_states' => array('unverified', 'verified'),
                'barcode_templates' => array(
                    'item_standard',
                    'batch_standard',
                    'serial_compact',
                    'warehouse_standard',
                    'location_compact',
                ),
            ),
        );
    }

    /**
     * Finished-goods registry. One row per item, including items with no code.
     * Counts use the same finished-goods population, not every legacy identifier.
     */
    public function finishedGoodsRegistry(array $context, array $filters = array()): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $assignment = strtolower(trim((string) ($filters['assignment'] ?? '')));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(10, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $join = "LEFT JOIN inventory_identifiers x ON x.id = (
            SELECT x2.id FROM inventory_identifiers x2
            WHERE x2.brand_id = i.brand_id AND x2.entity_type = 'item' AND x2.entity_id = i.id
              AND x2.identifier_kind IN ('barcode','qr')
            ORDER BY x2.status = 'active' DESC, x2.is_primary DESC, x2.verification_state = 'verified' DESC, x2.id DESC
            LIMIT 1
        )";
        $where = array('i.brand_id = ?', "i.item_type = 'finished_goods'", "i.status <> 'archived'");
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR x.identifier_value LIKE ? OR x.normalized_value LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($assignment === 'assigned') {
            $where[] = "x.id IS NOT NULL AND x.status = 'active'";
        } elseif ($assignment === 'not_assigned') {
            $where[] = "(x.id IS NULL OR x.status <> 'active')";
        } elseif ($assignment === 'needs_verification') {
            $where[] = "x.id IS NOT NULL AND x.status = 'active' AND x.verification_state <> 'verified'";
        }

        $count = $this->fetchOne(
            'SELECT COUNT(*) AS row_count FROM inventory_items i ' . $join . ' WHERE ' . implode(' AND ', $where),
            $params
        );
        $rows = $this->fetchAll(
            "SELECT i.id AS item_id, i.item_name, i.item_code, i.sku, i.status AS item_status, i.updated_at AS item_updated_at,
                    x.id AS identifier_id, x.identifier_kind, x.identifier_value, x.status AS code_status,
                    x.verification_state, x.is_primary, x.print_count, x.scan_count, x.label_template,
                    COALESCE(x.updated_at, x.assigned_at, i.updated_at) AS last_updated
             FROM inventory_items i
             {$join}
             WHERE " . implode(' AND ', $where) . "
             ORDER BY (x.id IS NULL) DESC, i.item_name ASC
             LIMIT ? OFFSET ?",
            array_merge($params, array($limit, $offset))
        );

        foreach ($rows as &$row) {
            $hasActive = !empty($row['identifier_id']) && (string) ($row['code_status'] ?? '') === 'active';
            $verified = (string) ($row['verification_state'] ?? '') === 'verified';
            if (!$hasActive) {
                $row['assignment_status'] = empty($row['identifier_id']) ? 'not_assigned' : (string) ($row['code_status'] ?? 'inactive');
            } elseif (!$verified) {
                $row['assignment_status'] = 'needs_verification';
            } else {
                $row['assignment_status'] = 'assigned';
            }
            $row['identifier_id'] = (int) ($row['identifier_id'] ?? 0);
            $row['item_id'] = (int) ($row['item_id'] ?? 0);
        }
        unset($row);

        $summary = $this->fetchOne(
            "SELECT COUNT(*) AS finished_goods,
                    SUM(EXISTS (
                        SELECT 1 FROM inventory_identifiers a
                        WHERE a.brand_id = i.brand_id AND a.entity_type = 'item' AND a.entity_id = i.id
                          AND a.identifier_kind IN ('barcode','qr') AND a.status = 'active'
                    )) AS codes_assigned,
                    SUM(CASE WHEN NOT EXISTS (
                        SELECT 1 FROM inventory_identifiers a
                        WHERE a.brand_id = i.brand_id AND a.entity_type = 'item' AND a.entity_id = i.id
                          AND a.identifier_kind IN ('barcode','qr') AND a.status = 'active'
                    ) THEN 1 ELSE 0 END) AS not_assigned,
                    SUM(EXISTS (
                        SELECT 1 FROM inventory_identifiers a
                        WHERE a.brand_id = i.brand_id AND a.entity_type = 'item' AND a.entity_id = i.id
                          AND a.identifier_kind IN ('barcode','qr') AND a.status = 'active'
                          AND a.verification_state <> 'verified'
                    )) AS needs_verification
             FROM inventory_items i
             WHERE i.brand_id = ? AND i.item_type = 'finished_goods' AND i.status <> 'archived'",
            array($brandId)
        );
        $activeCodes = $this->fetchOne(
            "SELECT COUNT(*) AS active_codes FROM inventory_identifiers
             WHERE brand_id = ? AND entity_type = 'item' AND identifier_kind IN ('barcode','qr') AND status = 'active'",
            array($brandId)
        );
        foreach ($summary as $key => $value) {
            $summary[$key] = (int) ($value ?? 0);
        }
        $summary['active_codes'] = (int) ($activeCodes['active_codes'] ?? 0);
        $total = (int) ($count['row_count'] ?? 0);

        return array(
            'summary' => $summary,
            'rows' => $rows,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => max(1, (int) ceil($total / $limit)),
            ),
        );
    }

    public function searchTargets(array $context, array $filters = array()): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $entityType = strtolower(trim((string) ($filters['entity_type'] ?? 'item')));
        $search = trim((string) ($filters['search'] ?? ''));
        $itemId = max(0, (int) ($filters['item_id'] ?? 0));
        $warehouseId = max(0, (int) ($filters['warehouse_id'] ?? 0));
        $limit = max(5, min(50, (int) ($filters['limit'] ?? 20)));

        if (!in_array($entityType, $this->entityTypes(), true)) {
            throw new InvalidArgumentException('Target type is invalid.');
        }

        $like = '%' . $search . '%';
        $rows = array();

        if ($entityType === 'item') {
            $rows = $this->fetchAll(
                "SELECT i.id AS entity_id, 'item' AS entity_type, i.item_name AS title,
                        CONCAT_WS(' · ', NULLIF(i.item_code,''), NULLIF(i.sku,'')) AS subtitle,
                        i.id AS item_id, NULL AS batch_id, NULL AS serial_id,
                        NULL AS warehouse_id, NULL AS location_id, i.status
                 FROM inventory_items i
                 WHERE i.brand_id = ? AND i.status = 'active' AND i.item_type = 'finished_goods'
                   AND (? = '' OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ?)
                 ORDER BY i.item_name ASC LIMIT ?",
                array($brandId, $search, $like, $like, $like, $limit)
            );
        } elseif ($entityType === 'batch') {
            $rows = $this->fetchAll(
                "SELECT b.id AS entity_id, 'batch' AS entity_type, b.batch_no AS title,
                        CONCAT_WS(' · ', i.item_name, NULLIF(i.item_code,''), NULLIF(i.sku,'')) AS subtitle,
                        b.item_id, b.id AS batch_id, NULL AS serial_id,
                        NULL AS warehouse_id, NULL AS location_id, b.status
                 FROM inventory_batches b
                 INNER JOIN inventory_items i ON i.brand_id = b.brand_id AND i.id = b.item_id
                 WHERE b.brand_id = ? AND b.status <> 'archived'
                   AND (? = 0 OR b.item_id = ?)
                   AND (? = '' OR b.batch_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ?)
                 ORDER BY b.batch_no ASC LIMIT ?",
                array($brandId, $itemId, $itemId, $search, $like, $like, $like, $like, $limit)
            );
        } elseif ($entityType === 'serial') {
            $rows = $this->fetchAll(
                "SELECT s.id AS entity_id, 'serial' AS entity_type, s.serial_no AS title,
                        CONCAT_WS(' · ', i.item_name, NULLIF(i.item_code,''), NULLIF(b.batch_no,'')) AS subtitle,
                        s.item_id, s.batch_id, s.id AS serial_id, s.warehouse_id, s.location_id,
                        s.current_status AS status
                 FROM inventory_serial_numbers s
                 INNER JOIN inventory_items i ON i.brand_id = s.brand_id AND i.id = s.item_id
                 LEFT JOIN inventory_batches b ON b.brand_id = s.brand_id AND b.id = s.batch_id
                 WHERE s.brand_id = ? AND s.current_status <> 'archived'
                   AND (? = 0 OR s.item_id = ?)
                   AND (? = '' OR s.serial_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ?)
                 ORDER BY s.serial_no ASC LIMIT ?",
                array($brandId, $itemId, $itemId, $search, $like, $like, $like, $like, $limit)
            );
        } elseif ($entityType === 'warehouse') {
            $rows = $this->fetchAll(
                "SELECT w.id AS entity_id, 'warehouse' AS entity_type, w.warehouse_name AS title,
                        CONCAT_WS(' · ', w.warehouse_code, CONCAT('Branch ', COALESCE(w.branch_id, 0))) AS subtitle,
                        NULL AS item_id, NULL AS batch_id, NULL AS serial_id,
                        w.id AS warehouse_id, NULL AS location_id, w.status
                 FROM inventory_warehouses w
                 WHERE w.brand_id = ? AND w.status <> 'archived'
                   AND w.branch_id = ?
                   AND (? = '' OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)
                 ORDER BY w.is_default DESC, w.warehouse_name ASC LIMIT ?",
                array($brandId, $branchId, $search, $like, $like, $limit)
            );
        } elseif ($entityType === 'location') {
            $rows = $this->fetchAll(
                "SELECT l.id AS entity_id, 'location' AS entity_type, l.location_name AS title,
                        CONCAT_WS(' · ', w.warehouse_code, l.location_code, NULLIF(l.zone_name,''), NULLIF(l.rack_name,''), NULLIF(l.bin_name,'')) AS subtitle,
                        NULL AS item_id, NULL AS batch_id, NULL AS serial_id,
                        l.warehouse_id, l.id AS location_id, l.status
                 FROM inventory_warehouse_locations l
                 INNER JOIN inventory_warehouses w ON w.brand_id = l.brand_id AND w.id = l.warehouse_id
                 WHERE l.brand_id = ? AND l.status <> 'archived' AND w.status <> 'archived'
                   AND l.branch_id = ?
                   AND (? = 0 OR l.warehouse_id = ?)
                   AND (? = '' OR l.location_name LIKE ? OR l.location_code LIKE ? OR l.zone_name LIKE ? OR l.rack_name LIKE ? OR l.bin_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)
                 ORDER BY w.warehouse_name ASC, l.zone_name ASC, l.rack_name ASC, l.bin_name ASC, l.location_name ASC LIMIT ?",
                array($brandId, $branchId, $warehouseId, $warehouseId, $search, $like, $like, $like, $like, $like, $like, $like, $limit)
            );
        }

        return array('rows' => $rows, 'count' => count($rows));
    }

    /** Only finished goods can receive new item-level Barcode/QR assignments.
     *  Batch/serial codes remain permitted for tracked materials.
     */
    private function assertItemCodeEligibility(string $brandId, string $entityType, int $entityId): void
    {
        if ($entityType !== 'item') {
            return;
        }
        $item = $this->fetchOne(
            'SELECT item_type FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $entityId)
        );
        if (!$item || (string) ($item['item_type'] ?? '') !== 'finished_goods') {
            throw new RuntimeException('Item-level Barcode/QR assignment is limited to Finished Goods. Batch and serial traceability remain available separately.');
        }
    }

    public function generateValue(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $kind = $this->safeKind((string) ($payload['identifier_kind'] ?? 'barcode'));
        $entityType = strtolower(trim((string) ($payload['entity_type'] ?? 'item')));
        $entityId = (int) ($payload['entity_id'] ?? 0);

        if (!in_array($entityType, $this->entityTypes(), true) || $entityId <= 0) {
            throw new InvalidArgumentException('Select a valid identifier target before generating a value.');
        }

        $this->assertItemCodeEligibility($brandId, $entityType, $entityId);
        $entity = $this->validateEntity($brandId, $entityType, $entityId);
        $details = $this->entityDetails($brandId, $entityType, $entityId);
        $value = $kind === 'rfid_epc'
            ? $this->generateEpc($brandId, $entityType, $entityId)
            : $this->generateBarcode($brandId, $entityType, $entityId, $details, $kind);

        return array(
            'identifier_kind' => $kind,
            'identifier_value' => $value,
            'normalized_value' => $this->normalizeIdentifier($value),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'references' => $this->entityReferenceData($entityType, $entity),
        );
    }

    public function saveLifecycleIdentifier(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $kind = $this->safeKind((string) ($payload['identifier_kind'] ?? 'barcode'));
        $entityType = strtolower(trim((string) ($payload['entity_type'] ?? 'item')));
        $entityId = (int) ($payload['entity_id'] ?? 0);

        if (!in_array($entityType, $this->entityTypes(), true) || $entityId <= 0) {
            throw new InvalidArgumentException('Identifier target is required.');
        }

        $this->assertItemCodeEligibility($brandId, $entityType, $entityId);
        $value = trim((string) ($payload['identifier_value'] ?? ''));
        if ($value === '') {
            $generated = $this->generateValue($context, array(
                'identifier_kind' => $kind,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ));
            $value = (string) $generated['identifier_value'];
        }

        if ($kind === 'rfid_epc') {
            $value = strtoupper((string) preg_replace('/\s+/', '', $value));
            if (!preg_match('/^[0-9A-F]{8,64}$/', $value) || (strlen($value) % 2) !== 0) {
                throw new InvalidArgumentException('RFID EPC must be an even-length hexadecimal value between 8 and 64 characters.');
            }
        }

        $verificationState = strtolower(trim((string) ($payload['verification_state'] ?? 'unverified')));
        if (!in_array($verificationState, array('verified', 'unverified'), true)) {
            $verificationState = 'unverified';
        }

        $savePayload = $payload;
        $savePayload['identifier_kind'] = $kind;
        $savePayload['identifier_value'] = $value;
        $savePayload['entity_type'] = $entityType;
        $savePayload['entity_id'] = $entityId;
        $savePayload['assignment_source'] = (string) ($payload['assignment_source'] ?? 'manual');
        $savePayload['encoding_format'] = $kind === 'rfid_epc'
            ? ((string) ($payload['encoding_format'] ?? '') ?: 'epc_hex_96')
            : ($kind === 'qr'
                ? ((string) ($payload['encoding_format'] ?? '') ?: 'qr_utf8')
                : ((string) ($payload['encoding_format'] ?? '') ?: 'code39'));

        $normalized = $this->normalizeIdentifier($value);
        $currentId = (int) ($payload['id'] ?? 0);
        $activeSameItem = $this->fetchOne(
            "SELECT id, identifier_value FROM inventory_identifiers
             WHERE brand_id = ? AND entity_type = 'item' AND entity_id = ? AND identifier_kind = ?
               AND status = 'active' AND id <> ? LIMIT 1",
            array($brandId, $entityId, $kind, $currentId)
        );
        if (!empty($activeSameItem)) {
            throw new InvalidArgumentException('This finished good already has an active ' . ($kind === 'qr' ? 'QR code' : 'barcode') . '. Retire or replace it before assigning another.');
        }
        $collision = $this->fetchOne(
            'SELECT id, entity_type, entity_id, status, identifier_value FROM inventory_identifiers
             WHERE brand_id = ? AND identifier_kind = ? AND normalized_value = ? AND id <> ? LIMIT 1',
            array($brandId, $kind, $normalized, $currentId)
        );
        if (!empty($collision)) {
            $collisionStatus = (string) ($collision['status'] ?? '');
            if ($collisionStatus === 'retired') {
                throw new InvalidArgumentException('This code is retired. Generate a new value instead of reusing a retired identifier.');
            }
            throw new InvalidArgumentException('This code is already assigned to another record (' . $collisionStatus . ').');
        }

        $saved = parent::saveIdentifier($context, $savePayload);
        $identifierId = (int) ($saved['id'] ?? 0);
        if ($identifierId <= 0) {
            throw new RuntimeException('Identifier could not be saved.');
        }

        $lifecycle = array(
            'verification_state' => $verificationState,
            'label_template' => $kind === 'rfid_epc' ? null : ($this->nullIfEmpty($payload['label_template'] ?? null) ?: $this->defaultLabelTemplate($entityType)),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );
        if ($verificationState === 'verified') {
            $lifecycle['verified_by_user_id'] = $userId > 0 ? $userId : null;
            $lifecycle['verified_at'] = $this->now();
        } else {
            $lifecycle['verified_by_user_id'] = null;
            $lifecycle['verified_at'] = null;
        }
        $this->updateRows('inventory_identifiers', $lifecycle, array('brand_id' => $brandId, 'id' => $identifierId));

        $row = $this->identifierById($brandId, $identifierId);
        $this->syncLegacyFromCanonical($row, $userId);

        return $this->formatIdentifierRow($this->identifierById($brandId, $identifierId));
    }

    public function changeStatus(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $result = parent::toggleIdentifier($context, $payload);
        $row = $this->identifierById($brandId, $id);
        $this->syncLegacyFromCanonical($row, $userId);
        return $result;
    }

    public function verify(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $state = strtolower(trim((string) ($payload['verification_state'] ?? 'verified')));
        if ($id <= 0 || !in_array($state, array('verified', 'unverified'), true)) {
            throw new InvalidArgumentException('Identifier and verification state are required.');
        }
        $old = $this->identifierById($brandId, $id);
        if (empty($old)) {
            throw new InvalidArgumentException('Identifier was not found.');
        }

        $data = array(
            'verification_state' => $state,
            'verified_by_user_id' => $state === 'verified' && $userId > 0 ? $userId : null,
            'verified_at' => $state === 'verified' ? $this->now() : null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );
        $this->updateRows('inventory_identifiers', $data, array('brand_id' => $brandId, 'id' => $id));
        $this->recordLifecycleEvent($brandId, $id, $state === 'verified' ? 'verified' : 'unverified', $userId, array(
            'previous_state' => $old['verification_state'] ?? null,
            'new_state' => $state,
        ));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.identifier.verification_changed',
            'record_table' => 'inventory_identifiers',
            'record_id' => $id,
            'old_data' => $old,
            'new_data' => $data,
        ));

        return $this->formatIdentifierRow($this->identifierById($brandId, $id));
    }

    public function replace(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $oldId = (int) ($payload['id'] ?? 0);
        if ($oldId <= 0) {
            throw new InvalidArgumentException('Identifier to replace is required.');
        }
        $old = $this->identifierById($brandId, $oldId);
        if (empty($old)) {
            throw new InvalidArgumentException('Identifier was not found.');
        }
        if ((string) ($old['status'] ?? '') === 'retired') {
            throw new InvalidArgumentException('This identifier is already retired.');
        }

        $newValue = trim((string) ($payload['identifier_value'] ?? ''));
        if ($newValue === '') {
            $generated = $this->generateValue($context, array(
                'identifier_kind' => $old['identifier_kind'],
                'entity_type' => $old['entity_type'],
                'entity_id' => $old['entity_id'],
            ));
            $newValue = (string) $generated['identifier_value'];
        }

        $this->db->begin_transaction();
        try {
            $new = $this->saveLifecycleIdentifier($context, array(
                'identifier_kind' => $old['identifier_kind'],
                'identifier_value' => $newValue,
                'entity_type' => $old['entity_type'],
                'entity_id' => $old['entity_id'],
                'is_primary' => (int) ($old['is_primary'] ?? 0),
                'encoding_format' => $old['encoding_format'] ?? null,
                'assignment_source' => 'manual',
                'status' => 'active',
                'verification_state' => (string) ($payload['verification_state'] ?? 'verified'),
                'label_template' => $old['label_template'] ?? null,
                'notes' => trim((string) ($payload['notes'] ?? '')) ?: ('Replacement for identifier #' . $oldId),
            ));
            $newId = (int) ($new['id'] ?? 0);

            $this->updateRows('inventory_identifiers', array(
                'status' => 'retired',
                'is_primary' => 0,
                'replacement_identifier_id' => $newId,
                'updated_by_user_id' => $userId > 0 ? $userId : null,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $oldId));

            $this->recordLifecycleEvent($brandId, $oldId, 'replaced', $userId, array(
                'replacement_identifier_id' => $newId,
                'replacement_value' => $newValue,
                'reason' => trim((string) ($payload['reason'] ?? '')),
            ));
            $this->syncLegacyFromCanonical($this->identifierById($brandId, $oldId), $userId);
            $this->db->commit();

            return array(
                'retired_identifier' => $this->formatIdentifierRow($this->identifierById($brandId, $oldId)),
                'replacement_identifier' => $this->formatIdentifierRow($this->identifierById($brandId, $newId)),
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function markPrinted(array $context, array $payload): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $copies = max(1, min(100, (int) ($payload['copies'] ?? 1)));
        $row = $this->identifierById($brandId, $id);
        if (empty($row)) {
            throw new InvalidArgumentException('Identifier was not found.');
        }
        if (!in_array((string) ($row['identifier_kind'] ?? ''), array('barcode', 'qr'), true)) {
            throw new InvalidArgumentException('Only barcode and QR identifiers have printable labels.');
        }

        $this->executeStatement(
            'UPDATE inventory_identifiers SET print_count = print_count + ?, last_printed_at = ?, updated_by_user_id = ?, updated_at = ? WHERE brand_id = ? AND id = ?',
            array($copies, $this->now(), $userId > 0 ? $userId : null, $this->now(), $brandId, $id)
        );
        $this->recordLifecycleEvent($brandId, $id, 'printed', $userId, array(
            'copies' => $copies,
            'event' => 'print_confirmed',
            'label_template' => trim((string) ($payload['label_template'] ?? ($row['label_template'] ?? ''))),
            'width_mm' => max(20, min(120, (int) ($payload['width_mm'] ?? 50))),
            'height_mm' => max(15, min(80, (int) ($payload['height_mm'] ?? 25))),
        ));
        $updated = $this->identifierById($brandId, $id);
        $this->syncLegacyFromCanonical($updated, $userId);

        return $this->formatIdentifierRow($updated);
    }

    public function events(array $context, int $identifierId): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $identifier = $this->identifierById($brandId, $identifierId);
        if (empty($identifier)) {
            throw new InvalidArgumentException('Identifier was not found.');
        }
        $rows = $this->fetchAll(
            "SELECT id, event_type, old_entity_type, old_entity_id, new_entity_type, new_entity_id,
                    reference_type, reference_id, metadata_json, performed_by_user_id, performed_at
             FROM inventory_identifier_events
             WHERE brand_id = ? AND identifier_id = ?
             ORDER BY performed_at DESC, id DESC LIMIT 100",
            array($brandId, $identifierId)
        );
        foreach ($rows as &$row) {
            $row['metadata'] = $this->decodeJsonObject($row['metadata_json'] ?? null);
        }
        unset($row);
        return array('identifier' => $this->formatIdentifierRow($identifier), 'rows' => $rows);
    }

    public function manualSearch(array $context, array $filters = array()): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id'] ?? ($context['branch_id'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $entityType = strtolower(trim((string) ($filters['entity_type'] ?? 'all')));
        $limit = max(5, min(50, (int) ($filters['limit'] ?? 20)));
        if ($search === '') {
            return array('rows' => array(), 'count' => 0);
        }

        $like = '%' . $search . '%';
        $rows = array();

        if ($entityType === 'all' || $entityType === 'identifier') {
            $found = $this->fetchAll(
                "SELECT x.entity_type, x.entity_id, x.identifier_value AS code,
                        CONCAT(UPPER(REPLACE(x.identifier_kind, '_', ' ')), ' · ', x.identifier_value) AS title,
                        CONCAT('Identifier · ', x.status, ' · ', x.verification_state) AS subtitle,
                        x.status, x.identifier_kind, x.id AS identifier_id,
                        COALESCE(x.updated_at, x.assigned_at) AS sort_at
                 FROM inventory_identifiers x
                 WHERE x.brand_id = ? AND (x.identifier_value LIKE ? OR x.normalized_value LIKE ?)
                 ORDER BY x.status = 'active' DESC, x.id DESC LIMIT ?",
                array($brandId, $like, $like, $limit)
            );
            $rows = array_merge($rows, $found);
        }
        if ($entityType === 'all' || $entityType === 'item') {
            $found = $this->fetchAll(
                "SELECT 'item' AS entity_type, i.id AS entity_id,
                        COALESCE(NULLIF(i.item_code,''), i.sku) AS code, i.item_name AS title,
                        CONCAT_WS(' · ', NULLIF(i.item_code,''), NULLIF(i.sku,'')) AS subtitle,
                        i.status, NULL AS identifier_kind, NULL AS identifier_id,
                        COALESCE(i.updated_at, i.created_at) AS sort_at
                 FROM inventory_items i
                 WHERE i.brand_id = ? AND i.status <> 'archived'
                   AND (i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.barcode_value LIKE ?)
                 ORDER BY i.item_name ASC LIMIT ?",
                array($brandId, $like, $like, $like, $like, $limit)
            );
            $rows = array_merge($rows, $found);
        }
        if ($entityType === 'all' || $entityType === 'batch') {
            $found = $this->fetchAll(
                "SELECT 'batch' AS entity_type, b.id AS entity_id, b.batch_no AS code,
                        b.batch_no AS title, CONCAT_WS(' · ', i.item_name, NULLIF(i.item_code,'')) AS subtitle,
                        b.status, NULL AS identifier_kind, NULL AS identifier_id,
                        COALESCE(b.updated_at, b.created_at) AS sort_at
                 FROM inventory_batches b
                 INNER JOIN inventory_items i ON i.brand_id = b.brand_id AND i.id = b.item_id
                 WHERE b.brand_id = ? AND b.status <> 'archived'
                   AND (b.batch_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ?)
                   AND EXISTS (SELECT 1 FROM inventory_stock_balances sb WHERE sb.brand_id = b.brand_id AND sb.batch_id = b.id AND sb.branch_id = ? AND sb.status <> 'archived')
                 ORDER BY b.batch_no ASC LIMIT ?",
                array($brandId, $like, $like, $like, $like, $branchId, $limit)
            );
            $rows = array_merge($rows, $found);
        }
        if ($entityType === 'all' || $entityType === 'serial') {
            $found = $this->fetchAll(
                "SELECT 'serial' AS entity_type, s.id AS entity_id, s.serial_no AS code,
                        s.serial_no AS title, CONCAT_WS(' · ', i.item_name, NULLIF(i.item_code,'')) AS subtitle,
                        s.current_status AS status, NULL AS identifier_kind, NULL AS identifier_id,
                        COALESCE(s.updated_at, s.created_at) AS sort_at
                 FROM inventory_serial_numbers s
                 INNER JOIN inventory_items i ON i.brand_id = s.brand_id AND i.id = s.item_id
                 LEFT JOIN inventory_warehouses w ON w.brand_id = s.brand_id AND w.id = s.warehouse_id
                 WHERE s.brand_id = ? AND s.current_status <> 'archived'
                   AND (s.serial_no LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ?)
                   AND w.branch_id = ?
                 ORDER BY s.serial_no ASC LIMIT ?",
                array($brandId, $like, $like, $like, $like, $branchId, $limit)
            );
            $rows = array_merge($rows, $found);
        }
        if ($entityType === 'all' || $entityType === 'warehouse') {
            $found = $this->fetchAll(
                "SELECT 'warehouse' AS entity_type, w.id AS entity_id, w.warehouse_code AS code,
                        w.warehouse_name AS title, CONCAT('Warehouse · Branch ', COALESCE(w.branch_id,0)) AS subtitle,
                        w.status, NULL AS identifier_kind, NULL AS identifier_id,
                        COALESCE(w.updated_at, w.created_at) AS sort_at
                 FROM inventory_warehouses w
                 WHERE w.brand_id = ? AND w.status <> 'archived'
                   AND (w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)
                   AND w.branch_id = ?
                 ORDER BY w.warehouse_name ASC LIMIT ?",
                array($brandId, $like, $like, $branchId, $limit)
            );
            $rows = array_merge($rows, $found);
        }
        if ($entityType === 'all' || $entityType === 'location') {
            $found = $this->fetchAll(
                "SELECT 'location' AS entity_type, l.id AS entity_id, l.location_code AS code,
                        l.location_name AS title,
                        CONCAT_WS(' · ', w.warehouse_code, NULLIF(l.zone_name,''), NULLIF(l.rack_name,''), NULLIF(l.bin_name,'')) AS subtitle,
                        l.status, NULL AS identifier_kind, NULL AS identifier_id,
                        COALESCE(l.updated_at, l.created_at) AS sort_at
                 FROM inventory_warehouse_locations l
                 INNER JOIN inventory_warehouses w ON w.brand_id = l.brand_id AND w.id = l.warehouse_id
                 WHERE l.brand_id = ? AND l.status <> 'archived' AND w.status <> 'archived'
                   AND (l.location_name LIKE ? OR l.location_code LIKE ? OR l.zone_name LIKE ? OR l.rack_name LIKE ? OR l.bin_name LIKE ? OR w.warehouse_name LIKE ? OR w.warehouse_code LIKE ?)
                   AND l.branch_id = ?
                 ORDER BY w.warehouse_name ASC, l.location_name ASC LIMIT ?",
                array($brandId, $like, $like, $like, $like, $like, $like, $like, $branchId, $limit)
            );
            $rows = array_merge($rows, $found);
        }

        $seen = array();
        $deduped = array();
        foreach ($rows as $row) {
            $key = (string) ($row['entity_type'] ?? '') . ':' . (int) ($row['entity_id'] ?? 0);
            if ($key === ':0' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $row;
        }
        usort($deduped, function (array $a, array $b): int {
            return strcmp((string) ($b['sort_at'] ?? ''), (string) ($a['sort_at'] ?? ''));
        });
        $deduped = array_slice($deduped, 0, $limit);

        return array('rows' => $deduped, 'count' => count($deduped));
    }

    public function resolveExact(array $context, array $filters = array()): array
    {
        $this->assertPhase3Available();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id'] ?? ($context['branch_id'] ?? ''));
        $value = trim((string) ($filters['value'] ?? ''));
        if ($value === '') {
            throw new InvalidArgumentException('Scan or lookup value is required.');
        }
        $normalized = $this->normalizeIdentifier($value);

        $matches = $this->fetchAll(
            "SELECT * FROM inventory_identifiers
             WHERE brand_id = ? AND normalized_value = ?
             ORDER BY status = 'active' DESC, verification_state = 'verified' DESC, id DESC LIMIT 10",
            array($brandId, $normalized)
        );
        $identifier = $matches[0] ?? array();
        $activeMatches = array();
        foreach ($matches as $match) {
            if ((string) ($match['status'] ?? '') === 'active') {
                $activeMatches[] = $match;
            }
        }

        if (!empty($identifier)) {
            if (count($activeMatches) > 1) {
                return array(
                    'found' => true,
                    'match_type' => 'conflict',
                    'identifier' => $this->formatIdentifierRow($identifier),
                    'conflict_count' => count($activeMatches),
                    'usable_for_operations' => 0,
                    'warning' => 'More than one active identifier uses this code. Review the conflicting assignments before scanning it in a stock workflow.',
                    'snapshot' => $this->entitySnapshot($context, (string) $identifier['entity_type'], (int) $identifier['entity_id'], $branchId),
                );
            }
            if ((string) ($identifier['status'] ?? '') === 'active') {
                $this->executeStatement(
                    'UPDATE inventory_identifiers SET scan_count = scan_count + 1, last_scanned_at = ?, updated_at = updated_at WHERE brand_id = ? AND id = ?',
                    array($this->now(), $brandId, (int) $identifier['id'])
                );
                $this->recordLifecycleEvent($brandId, (int) $identifier['id'], 'scanned', $userId, array(
                    'branch_id' => $branchId,
                    'lookup_value' => $value,
                    'status' => $identifier['status'] ?? null,
                ));
                $identifier = $this->identifierById($brandId, (int) $identifier['id']);
            }
            return array(
                'found' => true,
                'match_type' => 'identifier',
                'identifier' => $this->formatIdentifierRow($identifier),
                'usable_for_operations' => ((string) ($identifier['status'] ?? '') === 'active' && (string) ($identifier['verification_state'] ?? '') === 'verified') ? 1 : 0,
                'warning' => $this->identifierWarning($identifier),
                'snapshot' => $this->entitySnapshot($context, (string) $identifier['entity_type'], (int) $identifier['entity_id'], $branchId),
            );
        }

        $fallback = $this->findExactEntityByCode($brandId, $value, $branchId);
        if (!empty($fallback)) {
            return array(
                'found' => true,
                'match_type' => 'entity_code',
                'identifier' => null,
                'usable_for_operations' => 0,
                'warning' => 'The value matched a master or tracking number, but no active verified barcode/RFID assignment exists for operational scanning.',
                'snapshot' => $this->entitySnapshot($context, (string) $fallback['entity_type'], (int) $fallback['entity_id'], $branchId),
            );
        }

        return array(
            'found' => false,
            'match_type' => 'not_found',
            'identifier' => null,
            'usable_for_operations' => 0,
            'warning' => 'No exact identifier, SKU, item code, batch, serial, warehouse, or location matched this value.',
            'snapshot' => null,
        );
    }

    public function entityLookup(array $context, string $entityType, int $entityId, $branchId = ''): array
    {
        $this->assertPhase3Available();
        if (!in_array($entityType, $this->entityTypes(), true) || $entityId <= 0) {
            throw new InvalidArgumentException('Lookup target is invalid.');
        }
        return $this->entitySnapshot($context, $entityType, $entityId, (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0));
    }

    protected function entitySnapshot(array $context, string $entityType, int $entityId, $branchId): array
    {
        $brandId = $this->brandId($context);
        $details = $this->entityDetails($brandId, $entityType, $entityId);
        if (empty($details)) {
            throw new InvalidArgumentException('Lookup target was not found.');
        }

        $itemId = $entityType === 'item' ? $entityId : (int) ($details['item_id'] ?? 0);
        $batchId = $entityType === 'batch' ? $entityId : (int) ($details['batch_id'] ?? 0);
        $serialId = $entityType === 'serial' ? $entityId : (int) ($details['serial_id'] ?? 0);
        $warehouseId = $entityType === 'warehouse' ? $entityId : (int) ($details['warehouse_id'] ?? 0);
        $locationId = $entityType === 'location' ? $entityId : (int) ($details['location_id'] ?? 0);

        $stockWhere = array('sb.brand_id = ?', "sb.status <> 'archived'");
        $stockParams = array($brandId);
        $this->requireBranchConstraint($stockWhere, $stockParams, $branchId, 'sb.branch_id');
        if ($itemId > 0) {
            $stockWhere[] = 'sb.item_id = ?';
            $stockParams[] = $itemId;
        }
        if ($batchId > 0) {
            $stockWhere[] = 'sb.batch_id = ?';
            $stockParams[] = $batchId;
        }
        if ($serialId > 0) {
            $stockWhere[] = 'sb.serial_id = ?';
            $stockParams[] = $serialId;
        }
        if ($warehouseId > 0) {
            $stockWhere[] = 'sb.warehouse_id = ?';
            $stockParams[] = $warehouseId;
        }
        if ($locationId > 0) {
            $stockWhere[] = 'sb.location_id = ?';
            $stockParams[] = $locationId;
        }

        $locations = array();
        $stockSummary = array(
            'quantity_on_hand' => 0.0,
            'available_quantity' => 0.0,
            'reserved_quantity' => 0.0,
            'total_value' => 0.0,
        );
        if ($itemId > 0 || $warehouseId > 0 || $locationId > 0) {
            $locations = $this->fetchAll(
                "SELECT sb.branch_id, sb.warehouse_id, sb.location_id, sb.item_id, sb.batch_id, sb.serial_id,
                        sb.quantity_on_hand, sb.available_quantity, sb.reserved_quantity, sb.total_value,
                        w.warehouse_code, w.warehouse_name, l.location_code, l.location_name,
                        l.zone_name, l.rack_name, l.bin_name, b.batch_no, s.serial_no
                 FROM inventory_stock_balances sb
                 INNER JOIN inventory_warehouses w ON w.brand_id = sb.brand_id AND w.id = sb.warehouse_id
                 LEFT JOIN inventory_warehouse_locations l ON l.brand_id = sb.brand_id AND l.id = sb.location_id
                 LEFT JOIN inventory_batches b ON b.brand_id = sb.brand_id AND b.id = sb.batch_id
                 LEFT JOIN inventory_serial_numbers s ON s.brand_id = sb.brand_id AND s.id = sb.serial_id
                 WHERE " . implode(' AND ', $stockWhere) . "
                 ORDER BY sb.available_quantity DESC, w.warehouse_name ASC, l.location_name ASC LIMIT 100",
                $stockParams
            );
            foreach ($locations as $stockRow) {
                $stockSummary['quantity_on_hand'] += (float) ($stockRow['quantity_on_hand'] ?? 0);
                $stockSummary['available_quantity'] += (float) ($stockRow['available_quantity'] ?? 0);
                $stockSummary['reserved_quantity'] += (float) ($stockRow['reserved_quantity'] ?? 0);
                $stockSummary['total_value'] += (float) ($stockRow['total_value'] ?? 0);
            }
        }

        $movementWhere = array('sl.brand_id = ?');
        $movementParams = array($brandId);
        $this->requireBranchConstraint($movementWhere, $movementParams, $branchId, 'sl.branch_id');
        if ($itemId > 0) {
            $movementWhere[] = 'sl.item_id = ?';
            $movementParams[] = $itemId;
        }
        if ($batchId > 0) {
            $movementWhere[] = 'sl.batch_id = ?';
            $movementParams[] = $batchId;
        }
        if ($serialId > 0) {
            $movementWhere[] = 'sl.serial_id = ?';
            $movementParams[] = $serialId;
        }
        if ($warehouseId > 0) {
            $movementWhere[] = 'sl.warehouse_id = ?';
            $movementParams[] = $warehouseId;
        }
        if ($locationId > 0) {
            $movementWhere[] = 'sl.location_id = ?';
            $movementParams[] = $locationId;
        }
        $movements = $this->fetchAll(
            "SELECT sl.id, sl.movement_date, sl.movement_type, sl.quantity_in, sl.quantity_out,
                    sl.balance_after, sl.reference_type, sl.reference_id, sl.remarks,
                    w.warehouse_code, w.warehouse_name, l.location_code, l.location_name
             FROM inventory_stock_ledger sl
             INNER JOIN inventory_warehouses w ON w.brand_id = sl.brand_id AND w.id = sl.warehouse_id
             LEFT JOIN inventory_warehouse_locations l ON l.brand_id = sl.brand_id AND l.id = sl.location_id
             WHERE " . implode(' AND ', $movementWhere) . "
             ORDER BY sl.movement_date DESC, sl.id DESC LIMIT 20",
            $movementParams
        );

        $identifierWhere = array('x.brand_id = ?', 'x.entity_type = ?', 'x.entity_id = ?');
        $identifierParams = array($brandId, $entityType, $entityId);
        $identifiers = $this->fetchAll(
            "SELECT * FROM inventory_identifiers x WHERE " . implode(' AND ', $identifierWhere) . "
             ORDER BY x.status = 'active' DESC, x.is_primary DESC, x.id DESC LIMIT 50",
            $identifierParams
        );
        foreach ($identifiers as &$identifierRow) {
            $identifierRow = $this->formatIdentifierRow($identifierRow);
        }
        unset($identifierRow);

        // Kept as empty response keys for API compatibility. Governance and
        // storage-profile masters were retired by the simplified architecture.
        $governance = array();
        $profile = array();

        return array(
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'title' => $this->entityTitle($entityType, $details),
            'subtitle' => $this->entitySubtitle($entityType, $details),
            'status' => $this->entityStatus($entityType, $details),
            'details' => $details,
            'references' => array(
                'item_id' => $itemId ?: null,
                'batch_id' => $batchId ?: null,
                'serial_id' => $serialId ?: null,
                'warehouse_id' => $warehouseId ?: null,
                'location_id' => $locationId ?: null,
            ),
            'stock' => $stockSummary,
            'stock_locations' => $locations,
            'identifiers' => $identifiers,
            'governance' => $governance,
            'storage_profile' => $profile,
            'movements' => $movements,
            'branch_id' => $branchId,
        );
    }

    protected function findExactEntityByCode(string $brandId, string $value, $branchId): array
    {
        $item = $this->fetchOne(
            "SELECT id AS entity_id, 'item' AS entity_type FROM inventory_items
             WHERE brand_id = ? AND status <> 'archived' AND (item_code = ? OR sku = ? OR barcode_value = ?) LIMIT 1",
            array($brandId, $value, $value, $value)
        );
        if (!empty($item)) return $item;

        $serial = $this->fetchOne(
            "SELECT s.id AS entity_id, 'serial' AS entity_type
             FROM inventory_serial_numbers s
             LEFT JOIN inventory_warehouses w ON w.brand_id = s.brand_id AND w.id = s.warehouse_id
             WHERE s.brand_id = ? AND s.current_status <> 'archived' AND s.serial_no = ?
               AND w.branch_id = ? LIMIT 1",
            array($brandId, $value, $branchId)
        );
        if (!empty($serial)) return $serial;

        $batch = $this->fetchOne(
            "SELECT b.id AS entity_id, 'batch' AS entity_type
             FROM inventory_batches b
             WHERE b.brand_id = ? AND b.status <> 'archived' AND b.batch_no = ?
               AND EXISTS (SELECT 1 FROM inventory_stock_balances sb WHERE sb.brand_id = b.brand_id AND sb.batch_id = b.id AND sb.branch_id = ? AND sb.status <> 'archived')
             LIMIT 1",
            array($brandId, $value, $branchId)
        );
        if (!empty($batch)) return $batch;

        $warehouse = $this->fetchOne(
            "SELECT id AS entity_id, 'warehouse' AS entity_type FROM inventory_warehouses
             WHERE brand_id = ? AND status <> 'archived' AND (warehouse_code = ? OR warehouse_name = ?)
               AND branch_id = ? LIMIT 1",
            array($brandId, $value, $value, $branchId)
        );
        if (!empty($warehouse)) return $warehouse;

        return $this->fetchOne(
            "SELECT id AS entity_id, 'location' AS entity_type FROM inventory_warehouse_locations
             WHERE brand_id = ? AND status <> 'archived' AND (location_code = ? OR location_name = ?)
               AND branch_id = ? LIMIT 1",
            array($brandId, $value, $value, $branchId)
        );
    }

    protected function generateBarcode(string $brandId, string $entityType, int $entityId, array $details, string $kind = 'barcode'): string
    {
        $prefixMap = array(
            'item' => 'ITEM',
            'batch' => 'BAT',
            'serial' => 'SER',
            'warehouse' => 'WH',
            'location' => 'LOC',
            'handling_unit' => 'HU',
        );
        $raw = '';
        if ($entityType === 'item') {
            $raw = (string) (($details['item_code'] ?? '') ?: ($details['sku'] ?? '') ?: $entityId);
        } elseif ($entityType === 'batch') {
            $raw = (string) (($details['batch_no'] ?? '') ?: $entityId);
        } elseif ($entityType === 'serial') {
            $raw = (string) (($details['serial_no'] ?? '') ?: $entityId);
        } elseif ($entityType === 'warehouse') {
            $raw = (string) (($details['warehouse_code'] ?? '') ?: $entityId);
        } elseif ($entityType === 'handling_unit') {
            $raw = (string) (($details['handling_unit_no'] ?? '') ?: $entityId);
        } else {
            $raw = (string) (($details['location_code'] ?? '') ?: $entityId);
        }
        $raw = strtoupper((string) preg_replace('/[^A-Z0-9.\- ]+/', '-', $raw));
        $raw = trim((string) preg_replace('/[ ]+/', '-', $raw), '-');
        $base = ($prefixMap[$entityType] ?? 'INV') . '-' . ($raw !== '' ? $raw : $entityId);
        return $this->uniqueValue($brandId, $kind, $base);
    }

    protected function generateEpc(string $brandId, string $entityType, int $entityId): string
    {
        $seed = implode('|', array($brandId, $entityType, $entityId, microtime(true), random_int(100000, 999999)));
        $base = strtoupper(substr(hash('sha256', $seed), 0, 24));
        return $this->uniqueValue($brandId, 'rfid_epc', $base);
    }

    protected function uniqueValue(string $brandId, string $kind, string $base): string
    {
        $candidate = strtoupper(trim($base));
        $candidate = substr($candidate, 0, 240);
        $counter = 1;
        while (!empty($this->fetchOne(
            'SELECT id FROM inventory_identifiers WHERE brand_id = ? AND identifier_kind = ? AND normalized_value = ? LIMIT 1',
            array($brandId, $kind, $this->normalizeIdentifier($candidate))
        ))) {
            $counter++;
            $candidate = substr($base, 0, 230) . '-' . $counter;
            if ($counter > 999) {
                $candidate = substr($base, 0, 210) . '-' . strtoupper(substr(hash('sha1', microtime(true) . random_int(1, 999999)), 0, 12));
                break;
            }
        }
        return $candidate;
    }

    protected function syncLegacyFromCanonical(array $row, int $userId): void
    {
        if (empty($row)) {
            return;
        }
        $kind = (string) ($row['identifier_kind'] ?? '');
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($row['brand_id'] ?? '');
        $sourceId = (int) ($row['source_reference_id'] ?? 0);
        $sourceTable = (string) ($row['source_reference_table'] ?? '');
        $statusMap = array(
            'active' => 'active',
            'inactive' => 'inactive',
            'retired' => 'archived',
            'lost' => 'archived',
            'damaged' => 'archived',
        );
        $legacyStatus = $statusMap[(string) ($row['status'] ?? 'inactive')] ?? 'inactive';
        $entityType = (string) ($row['entity_type'] ?? 'item');
        if ($entityType === 'handling_unit') {
            return;
        }

        if (in_array($kind, array('barcode', 'qr'), true)) {
            $data = array(
                'brand_id' => $brandId,
                'barcode_value' => (string) ($row['identifier_value'] ?? ''),
                'tag_type' => $entityType,
                'item_id' => !empty($row['item_id']) ? (int) $row['item_id'] : null,
                'batch_id' => !empty($row['batch_id']) ? (int) $row['batch_id'] : null,
                'serial_id' => !empty($row['serial_id']) ? (int) $row['serial_id'] : null,
                'warehouse_id' => !empty($row['warehouse_id']) ? (int) $row['warehouse_id'] : null,
                'location_id' => !empty($row['location_id']) ? (int) $row['location_id'] : null,
                'label_template' => $this->nullIfEmpty($row['label_template'] ?? null),
                'print_count' => max(0, (int) ($row['print_count'] ?? 0)),
                'status' => $legacyStatus,
                'updated_at' => $this->now(),
            );
            $legacy = array();
            if ($sourceTable === 'inventory_barcode_tags' && $sourceId > 0) {
                $legacy = $this->fetchOne('SELECT id FROM inventory_barcode_tags WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $sourceId));
            }
            if (empty($legacy)) {
                $legacy = $this->fetchOne('SELECT id FROM inventory_barcode_tags WHERE brand_id = ? AND barcode_value = ? LIMIT 1', array($brandId, $data['barcode_value']));
            }
            if (!empty($legacy)) {
                $legacyId = (int) $legacy['id'];
                $this->updateRows('inventory_barcode_tags', $data, array('brand_id' => $brandId, 'id' => $legacyId));
            } else {
                $data['created_by_user_id'] = $userId > 0 ? $userId : null;
                $data['created_at'] = $this->now();
                $legacyId = $this->insertRow('inventory_barcode_tags', $data);
            }
            if ($legacyId > 0 && ($sourceTable !== 'inventory_barcode_tags' || $sourceId !== $legacyId)) {
                $this->updateRows('inventory_identifiers', array(
                    'source_reference_table' => 'inventory_barcode_tags',
                    'source_reference_id' => $legacyId,
                    'updated_at' => $this->now(),
                ), array('brand_id' => $brandId, 'id' => (int) $row['id']));
            }
            return;
        }

        if ($kind === 'rfid_epc') {
            $data = array(
                'brand_id' => $brandId,
                'rfid_value' => (string) ($row['identifier_value'] ?? ''),
                'tag_type' => $entityType,
                'item_id' => !empty($row['item_id']) ? (int) $row['item_id'] : null,
                'batch_id' => !empty($row['batch_id']) ? (int) $row['batch_id'] : null,
                'serial_id' => !empty($row['serial_id']) ? (int) $row['serial_id'] : null,
                'warehouse_id' => !empty($row['warehouse_id']) ? (int) $row['warehouse_id'] : null,
                'location_id' => !empty($row['location_id']) ? (int) $row['location_id'] : null,
                'status' => $legacyStatus,
                'updated_at' => $this->now(),
            );
            $legacy = array();
            if ($sourceTable === 'inventory_rfid_tags' && $sourceId > 0) {
                $legacy = $this->fetchOne('SELECT id FROM inventory_rfid_tags WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $sourceId));
            }
            if (empty($legacy)) {
                $legacy = $this->fetchOne('SELECT id FROM inventory_rfid_tags WHERE brand_id = ? AND rfid_value = ? LIMIT 1', array($brandId, $data['rfid_value']));
            }
            if (!empty($legacy)) {
                $legacyId = (int) $legacy['id'];
                $this->updateRows('inventory_rfid_tags', $data, array('brand_id' => $brandId, 'id' => $legacyId));
            } else {
                $data['created_by_user_id'] = $userId > 0 ? $userId : null;
                $data['created_at'] = $this->now();
                $legacyId = $this->insertRow('inventory_rfid_tags', $data);
            }
            if ($legacyId > 0 && ($sourceTable !== 'inventory_rfid_tags' || $sourceId !== $legacyId)) {
                $this->updateRows('inventory_identifiers', array(
                    'source_reference_table' => 'inventory_rfid_tags',
                    'source_reference_id' => $legacyId,
                    'updated_at' => $this->now(),
                ), array('brand_id' => $brandId, 'id' => (int) $row['id']));
            }
        }
    }

    protected function formatIdentifierRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['entity_id'] = (int) ($row['entity_id'] ?? 0);
        $row['is_primary'] = (int) ($row['is_primary'] ?? 0);
        $row['print_count'] = (int) ($row['print_count'] ?? 0);
        $row['scan_count'] = (int) ($row['scan_count'] ?? 0);
        $type = (string) ($row['entity_type'] ?? 'item');
        if ($type === 'item') {
            $row['target_title'] = (string) (($row['item_name'] ?? '') ?: ('Item #' . $row['entity_id']));
            $row['target_subtitle'] = trim((string) (($row['item_code'] ?? '') . (($row['item_code'] ?? '') && ($row['sku'] ?? '') ? ' · ' : '') . ($row['sku'] ?? '')));
        } elseif ($type === 'batch') {
            $row['target_title'] = (string) (($row['batch_no'] ?? '') ?: ('Batch #' . $row['entity_id']));
            $row['target_subtitle'] = (string) (($row['item_name'] ?? '') ?: ($row['item_code'] ?? ''));
        } elseif ($type === 'serial') {
            $row['target_title'] = (string) (($row['serial_no'] ?? '') ?: ('Serial #' . $row['entity_id']));
            $row['target_subtitle'] = (string) (($row['item_name'] ?? '') ?: ($row['item_code'] ?? ''));
        } elseif ($type === 'warehouse') {
            $row['target_title'] = (string) (($row['warehouse_name'] ?? '') ?: ('Warehouse #' . $row['entity_id']));
            $row['target_subtitle'] = (string) ($row['warehouse_code'] ?? '');
        } elseif ($type === 'handling_unit') {
            $details = $this->entityDetails(\App\Services\ERP\CanonicalBrandId::grantBrandKey($row['brand_id'] ?? ''), 'handling_unit', (int) ($row['entity_id'] ?? 0));
            $row['handling_unit_no'] = (string) ($details['handling_unit_no'] ?? '');
            $row['target_title'] = $row['handling_unit_no'] !== '' ? $row['handling_unit_no'] : ('Handling Unit #' . $row['entity_id']);
            $row['target_subtitle'] = trim((string) (($details['item_name'] ?? '') . (($details['item_name'] ?? '') && ($details['batch_no'] ?? '') ? ' · ' : '') . ($details['batch_no'] ?? '')));
        } else {
            $row['target_title'] = (string) (($row['location_name'] ?? '') ?: ('Location #' . $row['entity_id']));
            $row['target_subtitle'] = trim((string) (($row['warehouse_code'] ?? '') . (($row['warehouse_code'] ?? '') && ($row['location_code'] ?? '') ? ' · ' : '') . ($row['location_code'] ?? '')));
        }
        return $row;
    }

    protected function identifierById(string $brandId, int $id): array
    {
        return $this->fetchOne(
            "SELECT x.*, i.item_code, i.sku, i.item_name, b.batch_no, s.serial_no,
                    w.warehouse_code, w.warehouse_name, l.location_code, l.location_name,
                    l.zone_name, l.rack_name, l.bin_name
             FROM inventory_identifiers x
             LEFT JOIN inventory_items i ON i.brand_id = x.brand_id AND i.id = x.item_id
             LEFT JOIN inventory_batches b ON b.brand_id = x.brand_id AND b.id = x.batch_id
             LEFT JOIN inventory_serial_numbers s ON s.brand_id = x.brand_id AND s.id = x.serial_id
             LEFT JOIN inventory_warehouses w ON w.brand_id = x.brand_id AND w.id = x.warehouse_id
             LEFT JOIN inventory_warehouse_locations l ON l.brand_id = x.brand_id AND l.id = x.location_id
             WHERE x.brand_id = ? AND x.id = ? LIMIT 1",
            array($brandId, $id)
        );
    }

    protected function recordLifecycleEvent(string $brandId, int $identifierId, string $eventType, int $userId, array $metadata = array()): void
    {
        $this->insertRow('inventory_identifier_events', array(
            'brand_id' => $brandId,
            'identifier_id' => $identifierId,
            'event_type' => $eventType,
            'metadata_json' => json_encode($metadata),
            'performed_by_user_id' => $userId > 0 ? $userId : null,
            'performed_at' => $this->now(),
        ));
    }

    protected function identifierWarning(array $identifier): ?string
    {
        if ((string) ($identifier['status'] ?? '') !== 'active') {
            return 'The identifier exists but is ' . (string) ($identifier['status'] ?? 'inactive') . '.';
        }
        if ((string) ($identifier['verification_state'] ?? '') !== 'verified') {
            return 'The identifier is active but has not been verified for operational use.';
        }
        return null;
    }

    protected function entityTitle(string $entityType, array $details): string
    {
        if ($entityType === 'item') return (string) (($details['item_name'] ?? '') ?: ('Item #' . ($details['id'] ?? '')));
        if ($entityType === 'batch') return (string) (($details['batch_no'] ?? '') ?: ('Batch #' . ($details['id'] ?? '')));
        if ($entityType === 'serial') return (string) (($details['serial_no'] ?? '') ?: ('Serial #' . ($details['id'] ?? '')));
        if ($entityType === 'warehouse') return (string) (($details['warehouse_name'] ?? '') ?: ('Warehouse #' . ($details['id'] ?? '')));
        if ($entityType === 'handling_unit') return (string) (($details['handling_unit_no'] ?? '') ?: ('Handling Unit #' . ($details['id'] ?? '')));
        return (string) (($details['location_name'] ?? '') ?: ('Location #' . ($details['id'] ?? '')));
    }

    protected function entitySubtitle(string $entityType, array $details): string
    {
        if ($entityType === 'item') return trim((string) (($details['item_code'] ?? '') . (($details['item_code'] ?? '') && ($details['sku'] ?? '') ? ' · ' : '') . ($details['sku'] ?? '')));
        if ($entityType === 'batch' || $entityType === 'serial') return trim((string) (($details['item_name'] ?? '') . (($details['item_name'] ?? '') && ($details['item_code'] ?? '') ? ' · ' : '') . ($details['item_code'] ?? '')));
        if ($entityType === 'warehouse') return (string) ($details['warehouse_code'] ?? '');
        if ($entityType === 'handling_unit') return trim((string) (($details['item_name'] ?? '') . (($details['item_name'] ?? '') && ($details['batch_no'] ?? '') ? ' · ' : '') . ($details['batch_no'] ?? '')));
        return trim((string) (($details['warehouse_code'] ?? '') . (($details['warehouse_code'] ?? '') && ($details['location_code'] ?? '') ? ' · ' : '') . ($details['location_code'] ?? '')));
    }

    protected function entityStatus(string $entityType, array $details): string
    {
        return (string) (($details['current_status'] ?? '') ?: ($details['status'] ?? 'active'));
    }

    protected function defaultLabelTemplate(string $entityType): string
    {
        $map = array(
            'item' => 'item_standard',
            'batch' => 'batch_standard',
            'serial' => 'serial_compact',
            'warehouse' => 'warehouse_standard',
            'location' => 'location_compact',
            'handling_unit' => 'handling_unit_standard',
        );
        return $map[$entityType] ?? 'item_standard';
    }

    protected function entityTypes(): array
    {
        return array('item', 'batch', 'serial', 'warehouse', 'location', 'handling_unit');
    }

    protected function identifierStatuses(): array
    {
        return array('active', 'inactive', 'retired', 'lost', 'damaged');
    }

    protected function safeKind(string $kind): string
    {
        $kind = strtolower(trim($kind));
        if (!in_array($kind, array('barcode', 'qr', 'rfid_epc'), true)) {
            throw new InvalidArgumentException('Identifier kind is invalid.');
        }
        return $kind;
    }

    protected function decodeJsonObject($value): array
    {
        if (is_array($value)) return $value;
        if ($value === null || $value === '') return array();
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function assertPhase3Available(): void
    {
        $this->assertFoundationAvailable();
        $missing = array_values(array_diff($this->phase3Columns, $this->tableColumns('inventory_identifiers')));
        if (!empty($missing)) {
            throw new RuntimeException('Inventory Phase 3 identifier patch is not applied. Missing columns: ' . implode(', ', $missing));
        }
    }
}

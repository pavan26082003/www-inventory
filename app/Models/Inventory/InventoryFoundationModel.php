<?php

namespace App\Models\Inventory;

use InvalidArgumentException;
use RuntimeException;

/**
 * Inventory Phase 1 data-foundation service.
 *
 * Provides non-destructive item governance, BOM readiness, effective storage
 * profile resolution, and canonical software-only barcode/RFID identifiers.
 * PHP 7.4.33 compatible.
 */
class InventoryFoundationModel extends InventoryBaseModel
{
    protected array $foundationTables = array(
        'inventory_storage_profile_masters',
        'inventory_storage_profile_assignments',
        'inventory_item_governance',
        'inventory_identifiers',
        'inventory_identifier_events',
    );

    protected array $foundationRequiredColumns = array(
        'inventory_storage_profile_masters' => array('id','brand_id','profile_code','profile_name','storage_mode','allowed_location_types','preferred_zone_id','status'),
        'inventory_storage_profile_assignments' => array('id','brand_id','profile_id','scope_type','scope_id','priority','status'),
        'inventory_item_governance' => array('id','brand_id','item_id','data_classification','manufacturing_readiness','storage_profile_status','review_state'),
        'inventory_identifiers' => array('id','brand_id','identifier_kind','identifier_value','normalized_value','entity_type','entity_id','status'),
        'inventory_identifier_events' => array('id','brand_id','identifier_id','event_type','performed_at'),
    );

    protected function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Inventory brand context is required.');
        }
        return $brandId;
    }

    protected function userId(array $context): int
    {
        return isset($context['user_id']) && is_numeric($context['user_id']) ? (int) $context['user_id'] : 0;
    }

    public function schemaStatus(): array
    {
        $database = $this->fetchOne('SELECT DATABASE() AS database_name');
        $databaseName = (string) ($database['database_name'] ?? '');
        $rows = array();
        $ready = true;

        foreach ($this->foundationTables as $table) {
            $exists = $this->tableExists($table);
            $missingColumns = array();
            if ($exists) {
                $availableColumns = $this->tableColumns($table);
                $requiredColumns = $this->foundationRequiredColumns[$table] ?? array();
                $missingColumns = array_values(array_diff($requiredColumns, $availableColumns));
            }
            $rows[] = array(
                'table' => $table,
                'exists' => $exists ? 1 : 0,
                'missing_columns' => $missingColumns,
                'ready' => ($exists && empty($missingColumns)) ? 1 : 0,
            );
            if (!$exists || !empty($missingColumns)) {
                $ready = false;
            }
        }

        $migration = array();
        if ($this->tableExists('inventory_schema_migrations')) {
            $migration = $this->fetchOne(
                "SELECT migration_key, description, applied_at
                 FROM inventory_schema_migrations
                 WHERE migration_key = '20260731_inventory_phase1_foundation_v1'
                 LIMIT 1"
            );
        }

        return array(
            'database' => $databaseName,
            'ready' => $ready ? 1 : 0,
            'migration' => $migration,
            'tables' => $rows,
        );
    }

    public function dashboard(array $context): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);

        return array(
            'meta' => array(
                'foundation_version' => 'inventory_phase1_foundation_v1',
                'brand_id' => $brandId,
                'generated_at' => $this->now(),
                'non_destructive' => 1,
            ),
            'summary' => $this->summary($brandId),
            'classification' => $this->groupCounts(
                'SELECT data_classification AS label, COUNT(*) AS count FROM inventory_item_governance WHERE brand_id = ? GROUP BY data_classification ORDER BY data_classification',
                array($brandId)
            ),
            'manufacturing_readiness' => $this->groupCounts(
                'SELECT manufacturing_readiness AS label, COUNT(*) AS count FROM inventory_item_governance WHERE brand_id = ? GROUP BY manufacturing_readiness ORDER BY manufacturing_readiness',
                array($brandId)
            ),
            'storage_profile_status' => $this->groupCounts(
                'SELECT storage_profile_status AS label, COUNT(*) AS count FROM inventory_item_governance WHERE brand_id = ? GROUP BY storage_profile_status ORDER BY storage_profile_status',
                array($brandId)
            ),
            'identifiers' => $this->fetchAll(
                "SELECT identifier_kind, entity_type, status, COUNT(*) AS count
                 FROM inventory_identifiers
                 WHERE brand_id = ?
                 GROUP BY identifier_kind, entity_type, status
                 ORDER BY identifier_kind, entity_type, status",
                array($brandId)
            ),
        );
    }

    protected function summary(string $brandId): array
    {
        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM inventory_items i WHERE i.brand_id = ?) AS total_items,
                (SELECT COUNT(*) FROM inventory_items i WHERE i.brand_id = ? AND i.status = 'active') AS active_items,
                (SELECT COUNT(*) FROM inventory_items i WHERE i.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1) AS active_stockable_items,
                (SELECT COUNT(*) FROM inventory_item_governance g WHERE g.brand_id = ?) AS governance_rows,
                (SELECT COUNT(*) FROM inventory_item_governance g WHERE g.brand_id = ? AND g.data_classification = 'requires_review') AS items_requiring_review,
                (SELECT COUNT(*) FROM inventory_item_governance g WHERE g.brand_id = ? AND g.manufacturing_readiness = 'bom_required') AS bom_required_items,
                (SELECT COUNT(*) FROM inventory_item_governance g WHERE g.brand_id = ? AND g.manufacturing_readiness = 'approved_bom') AS approved_bom_items,
                (SELECT COUNT(*) FROM inventory_storage_profile_masters p WHERE p.brand_id = ? AND p.status <> 'archived') AS reusable_storage_profiles,
                (SELECT COUNT(*) FROM inventory_storage_profile_assignments a WHERE a.brand_id = ? AND a.status = 'active') AS active_storage_assignments,
                (SELECT COUNT(*) FROM inventory_item_storage_profiles p WHERE p.brand_id = ? AND p.status = 'active') AS item_storage_overrides,
                (SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id = ? AND x.status = 'active') AS active_identifiers,
                (SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id = ? AND x.identifier_kind = 'barcode' AND x.status = 'active') AS active_barcodes,
                (SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id = ? AND x.identifier_kind = 'rfid_epc' AND x.status = 'active') AS active_rfid_epcs",
            array($brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId)
        );

        foreach ($row as $key => $value) {
            $row[$key] = (int) $value;
        }
        return $row;
    }

    public function listItems(array $context, array $filters = array()): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $classification = trim((string) ($filters['classification'] ?? ''));
        $readiness = trim((string) ($filters['readiness'] ?? ''));
        $storageStatus = trim((string) ($filters['storage_profile_status'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(1, min(200, (int) ($filters['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;

        $where = array('i.brand_id = ?');
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ? OR i.barcode_value LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if ($classification !== '') {
            $where[] = 'g.data_classification = ?';
            $params[] = $classification;
        }
        if ($readiness !== '') {
            $where[] = 'g.manufacturing_readiness = ?';
            $params[] = $readiness;
        }
        if ($storageStatus !== '') {
            $where[] = 'g.storage_profile_status = ?';
            $params[] = $storageStatus;
        }

        $whereSql = implode(' AND ', $where);
        $total = $this->fetchOne(
            "SELECT COUNT(*) AS count
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             WHERE {$whereSql}",
            $params
        );

        $rows = $this->fetchAll(
            "SELECT
                i.id AS item_id, i.item_code, i.sku, i.item_name, i.item_type,
                i.category_id, i.template_id, i.product_family_id,
                i.status AS item_status, i.is_stockable, i.is_purchasable,
                i.is_saleable, i.is_manufacturable, i.supply_policy,
                i.batch_tracking_enabled, i.serial_tracking_enabled,
                i.barcode_value,
                g.data_classification, g.classification_source,
                g.manufacturing_readiness, g.readiness_source,
                g.storage_profile_status, g.review_state,
                g.source_note, g.review_notes, g.reviewed_by_user_id, g.reviewed_at,
                EXISTS(
                    SELECT 1 FROM inventory_boms b
                    INNER JOIN inventory_bom_versions bv ON bv.id = b.current_approved_version_id
                    WHERE b.brand_id = i.brand_id AND b.output_item_id = i.id
                      AND b.status = 'active' AND bv.status = 'approved'
                ) AS has_approved_bom,
                (SELECT COUNT(*) FROM inventory_identifiers x
                 WHERE x.brand_id = i.brand_id AND x.item_id = i.id AND x.status = 'active') AS active_identifier_count
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             WHERE {$whereSql}
             ORDER BY i.item_name ASC, i.id ASC
             LIMIT ? OFFSET ?",
            array_merge($params, array($limit, $offset))
        );

        foreach ($rows as &$row) {
            $profile = $this->resolveEffectiveStorageProfile($brandId, (int) $row['item_id']);
            $row['effective_storage_profile'] = $profile;
            $row['has_approved_bom'] = (int) ($row['has_approved_bom'] ?? 0);
            $row['active_identifier_count'] = (int) ($row['active_identifier_count'] ?? 0);
        }
        unset($row);

        return array(
            'rows' => $rows,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => (int) ($total['count'] ?? 0),
                'pages' => (int) ceil(((int) ($total['count'] ?? 0)) / $limit),
            ),
        );
    }

    public function itemDetails(array $context, int $itemId): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $item = $this->fetchOne(
            "SELECT i.*, g.data_classification, g.classification_source,
                    g.manufacturing_readiness, g.readiness_source,
                    g.storage_profile_status, g.review_state, g.source_note,
                    g.review_notes, g.reviewed_by_user_id, g.reviewed_at
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             WHERE i.brand_id = ? AND i.id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new RuntimeException('Inventory item was not found.');
        }

        return array(
            'item' => $item,
            'effective_storage_profile' => $this->resolveEffectiveStorageProfile($brandId, $itemId),
            'identifiers' => $this->fetchAll(
                "SELECT * FROM inventory_identifiers
                 WHERE brand_id = ? AND item_id = ?
                 ORDER BY status = 'active' DESC, identifier_kind, is_primary DESC, id DESC",
                array($brandId, $itemId)
            ),
            'boms' => $this->fetchAll(
                "SELECT b.id, b.bom_code, b.bom_name, b.status,
                        b.current_approved_version_id, bv.version_no,
                        bv.status AS version_status, bv.effective_from, bv.effective_to
                 FROM inventory_boms b
                 LEFT JOIN inventory_bom_versions bv ON bv.id = b.current_approved_version_id
                 WHERE b.brand_id = ? AND b.output_item_id = ? AND b.status <> 'archived'
                 ORDER BY b.id DESC",
                array($brandId, $itemId)
            ),
        );
    }

    public function saveGovernance(array $context, array $payload): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $itemId = (int) ($payload['item_id'] ?? 0);
        if ($itemId <= 0) {
            throw new InvalidArgumentException('Item is required.');
        }
        $item = $this->fetchOne('SELECT id, is_manufacturable FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $itemId));
        if (empty($item)) {
            throw new InvalidArgumentException('Inventory item was not found.');
        }

        $classification = trim((string) ($payload['data_classification'] ?? ''));
        $readiness = trim((string) ($payload['manufacturing_readiness'] ?? ''));
        $reviewState = trim((string) ($payload['review_state'] ?? 'reviewed'));
        $allowedClassifications = array('confirmed_operational','requires_review','demo','incomplete','archived');
        $allowedReadiness = array('not_manufacturable','bom_required','draft_bom','under_review','approved_bom','blocked');
        $allowedReviewStates = array('pending','in_review','reviewed');

        if ($classification !== '' && !in_array($classification, $allowedClassifications, true)) {
            throw new InvalidArgumentException('Data classification is invalid.');
        }
        if ($readiness !== '' && !in_array($readiness, $allowedReadiness, true)) {
            throw new InvalidArgumentException('Manufacturing readiness is invalid.');
        }
        if (!in_array($reviewState, $allowedReviewStates, true)) {
            throw new InvalidArgumentException('Review state is invalid.');
        }
        if ($readiness === 'approved_bom' && !$this->hasApprovedBom($brandId, $itemId)) {
            throw new InvalidArgumentException('Approved BOM readiness cannot be set without an active approved BOM.');
        }

        $this->ensureGovernanceRows($brandId);
        $old = $this->fetchOne('SELECT * FROM inventory_item_governance WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $itemId));
        $data = array(
            'review_state' => $reviewState,
            'review_notes' => trim((string) ($payload['review_notes'] ?? '')) ?: null,
            'reviewed_by_user_id' => $userId > 0 ? $userId : null,
            'reviewed_at' => $reviewState === 'reviewed' ? $this->now() : null,
            'updated_at' => $this->now(),
        );
        if ($classification !== '') {
            $data['data_classification'] = $classification;
            $data['classification_source'] = 'manual';
        }
        if ($readiness !== '') {
            $data['manufacturing_readiness'] = $readiness;
            $data['readiness_source'] = 'manual';
        }

        $this->updateRows('inventory_item_governance', $data, array('brand_id' => $brandId, 'item_id' => $itemId));
        $new = $this->fetchOne('SELECT * FROM inventory_item_governance WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $itemId));

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.foundation.item_governance.updated',
            'record_table' => 'inventory_item_governance',
            'record_id' => (int) ($new['id'] ?? 0),
            'old_data' => $old,
            'new_data' => $new,
        ));

        return $new;
    }

    public function refreshSystemReadiness(array $context): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $this->ensureGovernanceRows($brandId);

        $readinessAffected = $this->executeAffectingStatement(
            "UPDATE inventory_item_governance g
             INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id
             SET g.manufacturing_readiness = CASE
                 WHEN COALESCE(i.is_manufacturable, 0) = 0 THEN 'not_manufacturable'
                 WHEN EXISTS (
                    SELECT 1 FROM inventory_boms b
                    INNER JOIN inventory_bom_versions bv ON bv.id = b.current_approved_version_id
                    WHERE b.brand_id = i.brand_id AND b.output_item_id = i.id
                      AND b.status = 'active' AND bv.status = 'approved'
                 ) THEN 'approved_bom'
                 WHEN EXISTS (
                    SELECT 1 FROM inventory_boms b
                    INNER JOIN inventory_bom_versions bv ON bv.bom_id = b.id
                    WHERE b.brand_id = i.brand_id AND b.output_item_id = i.id
                      AND b.status <> 'archived' AND bv.status = 'under_review'
                 ) THEN 'under_review'
                 WHEN EXISTS (
                    SELECT 1 FROM inventory_boms b
                    INNER JOIN inventory_bom_versions bv ON bv.bom_id = b.id
                    WHERE b.brand_id = i.brand_id AND b.output_item_id = i.id
                      AND b.status <> 'archived' AND bv.status = 'draft'
                 ) THEN 'draft_bom'
                 ELSE 'bom_required'
               END,
               g.updated_at = NOW()
             WHERE g.brand_id = ? AND g.readiness_source = 'system'",
            array($brandId)
        );

        if ($this->hasPhase2StorageSchema()) {
            $storageModel = new InventoryStorageProfileModel($this->db);
            $storageAffected = $storageModel->refreshStorageGovernanceForBrand($brandId);
        } else {
            $storageAffected = $this->executeAffectingStatement(
                "UPDATE inventory_item_governance g
                 INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id
                 SET g.storage_profile_status = CASE
                     WHEN EXISTS (
                        SELECT 1 FROM inventory_item_storage_profiles isp
                        WHERE isp.brand_id = i.brand_id AND isp.item_id = i.id AND isp.status = 'active'
                     ) THEN 'item_override'
                     WHEN EXISTS (
                        SELECT 1
                        FROM inventory_storage_profile_assignments a
                        INNER JOIN inventory_storage_profile_masters p
                          ON p.id = a.profile_id AND p.brand_id = a.brand_id AND p.status = 'active'
                        WHERE a.brand_id = i.brand_id AND a.status = 'active'
                          AND (a.effective_from IS NULL OR a.effective_from <= CURRENT_DATE())
                          AND (a.effective_to IS NULL OR a.effective_to >= CURRENT_DATE())
                          AND (
                            (a.scope_type = 'item' AND a.scope_id = i.id) OR
                            (a.scope_type = 'family' AND a.scope_id = COALESCE(i.product_family_id, 0)) OR
                            (a.scope_type = 'template' AND a.scope_id = COALESCE(i.template_id, 0)) OR
                            (a.scope_type = 'category' AND a.scope_id = COALESCE(i.category_id, 0)) OR
                            (a.scope_type = 'company' AND a.scope_id = 0)
                          )
                     ) THEN 'inherited'
                     ELSE 'unassigned'
                   END,
                   g.updated_at = NOW()
                 WHERE g.brand_id = ?",
                array($brandId)
            );
        }

        return array(
            'readiness_rows_affected' => max(0, $readinessAffected),
            'storage_rows_affected' => max(0, $storageAffected),
            'summary' => $this->summary($brandId),
        );
    }

    public function effectiveStorageProfile(array $context, int $itemId): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $item = $this->fetchOne('SELECT id FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $itemId));
        if (empty($item)) {
            throw new RuntimeException('Inventory item was not found.');
        }
        return $this->resolveEffectiveStorageProfile($brandId, $itemId);
    }

    public function listIdentifiers(array $context, array $filters = array()): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $kind = trim((string) ($filters['identifier_kind'] ?? ''));
        $entityType = trim((string) ($filters['entity_type'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $itemId = (int) ($filters['item_id'] ?? 0);
        $limit = max(1, min(500, (int) ($filters['limit'] ?? 100)));

        $where = array('x.brand_id = ?');
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(x.identifier_value LIKE ? OR x.normalized_value LIKE ? OR i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($kind !== '') {
            $where[] = 'x.identifier_kind = ?';
            $params[] = $kind;
        }
        if ($entityType !== '') {
            $where[] = 'x.entity_type = ?';
            $params[] = $entityType;
        }
        if ($status !== '') {
            $where[] = 'x.status = ?';
            $params[] = $status;
        }
        if ($itemId > 0) {
            $where[] = 'x.item_id = ?';
            $params[] = $itemId;
        }

        $rows = $this->fetchAll(
            "SELECT x.*, i.item_code, i.sku, i.item_name,
                    b.batch_no, s.serial_no, w.warehouse_code, w.warehouse_name,
                    l.location_code, l.location_name
             FROM inventory_identifiers x
             LEFT JOIN inventory_items i ON i.brand_id = x.brand_id AND i.id = x.item_id
             LEFT JOIN inventory_batches b ON b.brand_id = x.brand_id AND b.id = x.batch_id
             LEFT JOIN inventory_serial_numbers s ON s.brand_id = x.brand_id AND s.id = x.serial_id
             LEFT JOIN inventory_warehouses w ON w.brand_id = x.brand_id AND w.id = x.warehouse_id
             LEFT JOIN inventory_warehouse_locations l ON l.brand_id = x.brand_id AND l.id = x.location_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY x.status = 'active' DESC, x.updated_at DESC, x.id DESC
             LIMIT ?",
            array_merge($params, array($limit))
        );

        return array('rows' => $rows, 'count' => count($rows));
    }

    public function saveIdentifier(array $context, array $payload): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $kind = strtolower(trim((string) ($payload['identifier_kind'] ?? 'barcode')));
        $value = trim((string) ($payload['identifier_value'] ?? ''));
        $entityType = strtolower(trim((string) ($payload['entity_type'] ?? 'item')));
        $entityId = (int) ($payload['entity_id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));

        if (!in_array($kind, array('barcode','qr','rfid_epc'), true)) {
            throw new InvalidArgumentException('Identifier kind is invalid.');
        }
        if (!in_array($entityType, array('item','batch','serial','warehouse','location','handling_unit'), true)) {
            throw new InvalidArgumentException('Identifier entity type is not supported in Phase 1.');
        }
        if (!in_array($status, array('active','inactive','retired','lost','damaged'), true)) {
            throw new InvalidArgumentException('Identifier status is invalid.');
        }
        if ($value === '' || strlen($value) > 255) {
            throw new InvalidArgumentException('Identifier value is required and must not exceed 255 characters.');
        }
        if ($entityId <= 0) {
            throw new InvalidArgumentException('Identifier target is required.');
        }

        $entity = $this->validateEntity($brandId, $entityType, $entityId);
        $normalized = $this->normalizeIdentifier($value);
        if ($normalized === '') {
            throw new InvalidArgumentException('Identifier value is invalid.');
        }

        $duplicate = $this->fetchOne(
            'SELECT * FROM inventory_identifiers WHERE brand_id = ? AND identifier_kind = ? AND normalized_value = ? AND id <> ? LIMIT 1',
            array($brandId, $kind, $normalized, $id)
        );
        if (!empty($duplicate)) {
            throw new InvalidArgumentException('This identifier is already assigned to another record.');
        }

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_identifiers WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
            if (empty($old)) {
                throw new InvalidArgumentException('Identifier record was not found.');
            }
        }

        $references = $this->entityReferenceData($entityType, $entity);
        $data = array_merge(array(
            'brand_id' => $brandId,
            'identifier_kind' => $kind,
            'identifier_value' => $value,
            'normalized_value' => $normalized,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'is_primary' => !empty($payload['is_primary']) ? 1 : 0,
            'encoding_format' => trim((string) ($payload['encoding_format'] ?? '')) ?: null,
            'assignment_source' => $this->safeAssignmentSource((string) ($payload['assignment_source'] ?? 'manual')),
            'status' => $status,
            'notes' => trim((string) ($payload['notes'] ?? '')) ?: null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), $references);

        if ($id > 0) {
            $this->updateRows('inventory_identifiers', $data, array('brand_id' => $brandId, 'id' => $id));
            $savedId = $id;
            $eventType = ((string) ($old['entity_type'] ?? '') !== $entityType || (int) ($old['entity_id'] ?? 0) !== $entityId) ? 'reassigned' : 'assigned';
        } else {
            $data['assigned_by_user_id'] = $userId > 0 ? $userId : null;
            $data['assigned_at'] = $this->now();
            $savedId = $this->insertRow('inventory_identifiers', $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to save identifier.');
            }
            $eventType = 'assigned';
        }

        if ((int) $data['is_primary'] === 1) {
            $this->executeStatement(
                "UPDATE inventory_identifiers SET is_primary = 0, updated_at = NOW()
                 WHERE brand_id = ? AND identifier_kind = ? AND entity_type = ? AND entity_id = ? AND id <> ?",
                array($brandId, $kind, $entityType, $entityId, $savedId)
            );
        }

        $this->recordIdentifierEvent($brandId, $savedId, $eventType, $old, $data, $userId);
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.identifier.saved',
            'record_table' => 'inventory_identifiers',
            'record_id' => $savedId,
            'old_data' => $old,
            'new_data' => $data,
        ));

        return $this->fetchOne('SELECT * FROM inventory_identifiers WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $savedId));
    }

    public function toggleIdentifier(array $context, array $payload): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        if ($id <= 0 || !in_array($status, array('active','inactive','retired','lost','damaged'), true)) {
            throw new InvalidArgumentException('Identifier and valid status are required.');
        }
        $old = $this->fetchOne('SELECT * FROM inventory_identifiers WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
        if (empty($old)) {
            throw new InvalidArgumentException('Identifier was not found.');
        }
        $this->updateRows('inventory_identifiers', array(
            'status' => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $id));

        $eventMap = array(
            'active' => 'activated',
            'inactive' => 'deactivated',
            'retired' => 'retired',
            'lost' => 'reported_lost',
            'damaged' => 'reported_damaged',
        );
        $new = $old;
        $new['status'] = $status;
        $this->recordIdentifierEvent($brandId, $id, $eventMap[$status], $old, $new, $userId);
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.identifier.status_changed',
            'record_table' => 'inventory_identifiers',
            'record_id' => $id,
            'old_data' => $old,
            'new_data' => $new,
        ));

        return array('id' => $id, 'status' => $status);
    }

    public function resolveIdentifier(array $context, string $value, string $kind = ''): array
    {
        $this->assertFoundationAvailable();
        $brandId = $this->brandId($context);
        $normalized = $this->normalizeIdentifier($value);
        if ($normalized === '') {
            throw new InvalidArgumentException('Scanned identifier is required.');
        }
        $params = array($brandId, $normalized);
        $kindSql = '';
        if ($kind !== '') {
            $kind = strtolower(trim($kind));
            if (!in_array($kind, array('barcode','qr','rfid_epc'), true)) {
                throw new InvalidArgumentException('Identifier kind is invalid.');
            }
            $kindSql = ' AND identifier_kind = ?';
            $params[] = $kind;
        }
        $matches = $this->fetchAll(
            "SELECT * FROM inventory_identifiers
             WHERE brand_id = ? AND normalized_value = ? {$kindSql}
             ORDER BY status = 'active' DESC, id DESC",
            $params
        );
        if (empty($matches)) {
            throw new RuntimeException('No exact barcode, QR or RFID assignment was found.');
        }

        $targets = array();
        foreach ($matches as $match) {
            $targets[(string) ($match['entity_type'] ?? '') . ':' . (int) ($match['entity_id'] ?? 0)] = true;
        }
        if (count($targets) > 1) {
            throw new RuntimeException('The scanned value is assigned to more than one target. Resolve the identifier conflict before using scan lookup.');
        }

        $identifier = $matches[0];
        $identifierStatus = (string) ($identifier['status'] ?? 'inactive');
        return array(
            'match_type' => 'exact_identifier',
            'identifier' => $identifier,
            'duplicate_records' => count($matches),
            'usable_for_operations' => $identifierStatus === 'active' ? 1 : 0,
            'warning' => $identifierStatus === 'active'
                ? null
                : 'The identifier was found, but its status is ' . $identifierStatus . '. Review or activate it before operational use.',
            'entity' => $this->entityDetails($brandId, (string) $identifier['entity_type'], (int) $identifier['entity_id']),
        );
    }

    protected function resolveEffectiveStorageProfile(string $brandId, int $itemId): array
    {
        $override = $this->fetchOne(
            "SELECT *, id AS profile_id
             FROM inventory_item_storage_profiles
             WHERE brand_id = ? AND item_id = ? AND status = 'active'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $itemId)
        );
        if (!empty($override)) {
            $override['profile_source'] = 'item_override';
            $override['profile_source_id'] = $itemId;
            $override['profile_name'] = 'Item-specific override';
            $override['allowed_location_types'] = $this->decodeJsonArray($override['allowed_location_types'] ?? null);
            return $override;
        }

        if (!$this->tableExists('inventory_storage_profile_masters') || !$this->tableExists('inventory_storage_profile_assignments')) {
            return array();
        }
        if ($this->hasPhase2StorageSchema()) {
            $storageModel = new InventoryStorageProfileModel($this->db);
            return $storageModel->resolveForBrandItem($brandId, $itemId);
        }
        $item = $this->fetchOne(
            'SELECT id, category_id, template_id, product_family_id FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $itemId)
        );
        if (empty($item)) {
            return array();
        }

        $profile = $this->fetchOne(
            "SELECT p.*, p.id AS profile_id, a.scope_type AS profile_source,
                    a.scope_id AS profile_source_id, a.priority AS assignment_priority
             FROM inventory_storage_profile_assignments a
             INNER JOIN inventory_storage_profile_masters p
               ON p.id = a.profile_id AND p.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.status = 'active' AND p.status = 'active'
               AND (a.effective_from IS NULL OR a.effective_from <= CURRENT_DATE())
               AND (a.effective_to IS NULL OR a.effective_to >= CURRENT_DATE())
               AND (
                 (a.scope_type = 'item' AND a.scope_id = ?) OR
                 (a.scope_type = 'family' AND a.scope_id = ?) OR
                 (a.scope_type = 'template' AND a.scope_id = ?) OR
                 (a.scope_type = 'category' AND a.scope_id = ?) OR
                 (a.scope_type = 'company' AND a.scope_id = 0)
               )
             ORDER BY CASE a.scope_type
                 WHEN 'item' THEN 500
                 WHEN 'family' THEN 400
                 WHEN 'template' THEN 300
                 WHEN 'category' THEN 200
                 WHEN 'company' THEN 100
                 ELSE 0 END DESC,
                 a.priority DESC, a.id DESC
             LIMIT 1",
            array(
                $brandId,
                $itemId,
                (int) ($item['product_family_id'] ?? 0),
                (int) ($item['template_id'] ?? 0),
                (int) ($item['category_id'] ?? 0)
            )
        );
        if (!empty($profile)) {
            $profile['unit_weight'] = $profile['default_unit_weight_kg'] ?? null;
            $profile['unit_volume'] = $profile['default_unit_volume_m3'] ?? null;
            $profile['allowed_location_types'] = $this->decodeJsonArray($profile['allowed_location_types'] ?? null);
        }
        return $profile;
    }

    protected function ensureGovernanceRows(string $brandId): void
    {
        $this->executeStatement(
            "INSERT IGNORE INTO inventory_item_governance (
                brand_id, item_id, data_classification, classification_source,
                manufacturing_readiness, readiness_source, storage_profile_status,
                review_state, source_note, created_at
             )
             SELECT i.brand_id, i.id,
                    CASE WHEN i.status = 'archived' THEN 'archived' ELSE 'requires_review' END,
                    'system',
                    CASE
                      WHEN COALESCE(i.is_manufacturable, 0) = 0 THEN 'not_manufacturable'
                      WHEN EXISTS (
                        SELECT 1 FROM inventory_boms b
                        INNER JOIN inventory_bom_versions bv ON bv.id = b.current_approved_version_id
                        WHERE b.brand_id = i.brand_id AND b.output_item_id = i.id
                          AND b.status = 'active' AND bv.status = 'approved'
                      ) THEN 'approved_bom'
                      ELSE 'bom_required'
                    END,
                    'system',
                    CASE WHEN EXISTS (
                      SELECT 1 FROM inventory_item_storage_profiles isp
                      WHERE isp.brand_id = i.brand_id AND isp.item_id = i.id AND isp.status = 'active'
                    ) THEN 'item_override' ELSE 'unassigned' END,
                    'pending',
                    'Automatically created by Inventory Phase 1 foundation.',
                    NOW()
             FROM inventory_items i
             WHERE i.brand_id = ?",
            array($brandId)
        );
    }

    protected function hasApprovedBom(string $brandId, int $itemId): bool
    {
        $row = $this->fetchOne(
            "SELECT b.id
             FROM inventory_boms b
             INNER JOIN inventory_bom_versions bv ON bv.id = b.current_approved_version_id
             WHERE b.brand_id = ? AND b.output_item_id = ?
               AND b.status = 'active' AND bv.status = 'approved'
             LIMIT 1",
            array($brandId, $itemId)
        );
        return !empty($row);
    }

    protected function validateEntity(string $brandId, string $entityType, int $entityId): array
    {
        $queries = array(
            'item' => 'SELECT id, id AS item_id, NULL AS batch_id, NULL AS serial_id, NULL AS warehouse_id, NULL AS location_id, NULL AS handling_unit_id FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1',
            'batch' => 'SELECT id, item_id, id AS batch_id, NULL AS serial_id, NULL AS warehouse_id, NULL AS location_id, NULL AS handling_unit_id FROM inventory_batches WHERE brand_id = ? AND id = ? LIMIT 1',
            'serial' => 'SELECT id, item_id, batch_id, id AS serial_id, warehouse_id, location_id, NULL AS handling_unit_id FROM inventory_serial_numbers WHERE brand_id = ? AND id = ? LIMIT 1',
            'warehouse' => 'SELECT id, NULL AS item_id, NULL AS batch_id, NULL AS serial_id, id AS warehouse_id, NULL AS location_id, NULL AS handling_unit_id FROM inventory_warehouses WHERE brand_id = ? AND id = ? LIMIT 1',
            'location' => 'SELECT id, NULL AS item_id, NULL AS batch_id, NULL AS serial_id, warehouse_id, id AS location_id, NULL AS handling_unit_id FROM inventory_warehouse_locations WHERE brand_id = ? AND id = ? LIMIT 1',
            'handling_unit' => 'SELECT id, item_id, batch_id, NULL AS serial_id, warehouse_id, current_location_id AS location_id, id AS handling_unit_id FROM inventory_handling_units WHERE brand_id = ? AND id = ? AND status <> \'void\' LIMIT 1',
        );
        $entity = $this->fetchOne($queries[$entityType], array($brandId, $entityId));
        if (empty($entity)) {
            throw new InvalidArgumentException('Identifier target was not found in the current brand.');
        }
        return $entity;
    }

    protected function entityReferenceData(string $entityType, array $entity): array
    {
        return array(
            'item_id' => !empty($entity['item_id']) ? (int) $entity['item_id'] : null,
            'batch_id' => !empty($entity['batch_id']) ? (int) $entity['batch_id'] : null,
            'serial_id' => !empty($entity['serial_id']) ? (int) $entity['serial_id'] : null,
            'warehouse_id' => !empty($entity['warehouse_id']) ? (int) $entity['warehouse_id'] : null,
            'location_id' => !empty($entity['location_id']) ? (int) $entity['location_id'] : null,
            'handling_unit_id' => !empty($entity['handling_unit_id']) ? (int) $entity['handling_unit_id'] : null,
        );
    }

    protected function entityDetails(string $brandId, string $entityType, int $entityId): array
    {
        switch ($entityType) {
            case 'item':
                return $this->fetchOne('SELECT * FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $entityId));
            case 'batch':
                return $this->fetchOne(
                    "SELECT b.*, i.item_code, i.sku, i.item_name
                     FROM inventory_batches b INNER JOIN inventory_items i ON i.id = b.item_id AND i.brand_id = b.brand_id
                     WHERE b.brand_id = ? AND b.id = ? LIMIT 1",
                    array($brandId, $entityId)
                );
            case 'serial':
                return $this->fetchOne(
                    "SELECT s.*, i.item_code, i.sku, i.item_name, b.batch_no,
                            w.warehouse_code, w.warehouse_name, l.location_code, l.location_name
                     FROM inventory_serial_numbers s
                     INNER JOIN inventory_items i ON i.id = s.item_id AND i.brand_id = s.brand_id
                     LEFT JOIN inventory_batches b ON b.id = s.batch_id AND b.brand_id = s.brand_id
                     LEFT JOIN inventory_warehouses w ON w.id = s.warehouse_id AND w.brand_id = s.brand_id
                     LEFT JOIN inventory_warehouse_locations l ON l.id = s.location_id AND l.brand_id = s.brand_id
                     WHERE s.brand_id = ? AND s.id = ? LIMIT 1",
                    array($brandId, $entityId)
                );
            case 'warehouse':
                return $this->fetchOne('SELECT * FROM inventory_warehouses WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $entityId));
            case 'location':
                return $this->fetchOne(
                    "SELECT l.*, w.warehouse_code, w.warehouse_name
                     FROM inventory_warehouse_locations l
                     INNER JOIN inventory_warehouses w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
                     WHERE l.brand_id = ? AND l.id = ? LIMIT 1",
                    array($brandId, $entityId)
                );
            case 'handling_unit':
                return $this->fetchOne(
                    "SELECT hu.*, i.item_code, i.sku, i.item_name, b.batch_no,
                            w.warehouse_code, w.warehouse_name, l.location_code, l.location_name
                     FROM inventory_handling_units hu
                     LEFT JOIN inventory_items i ON i.id = hu.item_id AND i.brand_id = hu.brand_id
                     LEFT JOIN inventory_batches b ON b.id = hu.batch_id AND b.brand_id = hu.brand_id
                     LEFT JOIN inventory_warehouses w ON w.id = hu.warehouse_id AND w.brand_id = hu.brand_id
                     LEFT JOIN inventory_warehouse_locations l ON l.id = hu.current_location_id AND l.brand_id = hu.brand_id
                     WHERE hu.brand_id = ? AND hu.id = ? LIMIT 1",
                    array($brandId, $entityId)
                );
            default:
                return array();
        }
    }

    protected function recordIdentifierEvent(string $brandId, int $identifierId, string $eventType, array $old, array $new, int $userId): void
    {
        $this->insertRow('inventory_identifier_events', array(
            'brand_id' => $brandId,
            'identifier_id' => $identifierId,
            'event_type' => $eventType,
            'old_entity_type' => !empty($old['entity_type']) ? (string) $old['entity_type'] : null,
            'old_entity_id' => !empty($old['entity_id']) ? (int) $old['entity_id'] : null,
            'new_entity_type' => !empty($new['entity_type']) ? (string) $new['entity_type'] : null,
            'new_entity_id' => !empty($new['entity_id']) ? (int) $new['entity_id'] : null,
            'metadata_json' => json_encode(array('old_status' => $old['status'] ?? null, 'new_status' => $new['status'] ?? null)),
            'performed_by_user_id' => $userId > 0 ? $userId : null,
            'performed_at' => $this->now(),
        ));
    }

    protected function normalizeIdentifier(string $value): string
    {
        $value = preg_replace('/\s+/', '', trim($value));
        return strtoupper((string) $value);
    }

    protected function safeAssignmentSource(string $source): string
    {
        $source = strtolower(trim($source));
        return in_array($source, array('manual','generated','imported','legacy_sync','device'), true) ? $source : 'manual';
    }

    protected function groupCounts(string $sql, array $params): array
    {
        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['count'] = (int) ($row['count'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    protected function decodeJsonArray($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if ($value === null || $value === '') {
            return array();
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? array_values($decoded) : array();
    }

    protected function assertFoundationAvailable(): void
    {
        foreach ($this->foundationTables as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Inventory Phase 1 database patch is not applied. Missing table: ' . $table);
            }
            $missing = array_values(array_diff(
                $this->foundationRequiredColumns[$table] ?? array(),
                $this->tableColumns($table)
            ));
            if (!empty($missing)) {
                throw new RuntimeException('Inventory Phase 1 table is incomplete: ' . $table . '. Missing columns: ' . implode(', ', $missing));
            }
        }
    }


    protected function hasPhase2StorageSchema(): bool
    {
        if (!$this->tableExists('inventory_storage_profile_assignments')) {
            return false;
        }
        $required = array('include_descendants', 'assignment_state', 'confirmed_by_user_id', 'confirmed_at');
        return empty(array_diff($required, $this->tableColumns('inventory_storage_profile_assignments')));
    }

    protected function tableColumns(string $table): array
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return array();
        }

        // SHOW COLUMNS is connection-local and avoids information_schema casing /
        // current-schema inconsistencies seen in Windows AMPPS/MySQL deployments.
        $result = $this->db->query('SHOW COLUMNS FROM `' . $table . '`');
        if (!$result) {
            return array();
        }

        $columns = array();
        while ($row = $result->fetch_assoc()) {
            $field = (string) ($row['Field'] ?? ($row['field'] ?? ($row['COLUMN_NAME'] ?? ($row['column_name'] ?? ''))));
            if ($field !== '') {
                $columns[] = $field;
            }
        }
        $result->free();

        return array_values(array_unique($columns));
    }

    protected function tableExists(string $table): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return false;
        }

        $escaped = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$escaped}'");
        if (!$result) {
            return false;
        }

        $exists = $result->num_rows > 0;
        $result->free();

        return $exists;
    }
}

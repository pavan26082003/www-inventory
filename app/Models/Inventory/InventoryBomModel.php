<?php

namespace App\Models\Inventory;

use RuntimeException;
use Throwable;

/**
 * Versioned BOM Master.
 *
 * Phase 1 intentionally owns recipe definitions only. It does not reserve,
 * dispatch, consume, procure, or post stock.
 */
class InventoryBomModel extends InventoryBaseModel
{
    public function schemaStatus(): array
    {
        $required = array(
            $this->tableName('boms'),
            $this->tableName('bom_versions'),
            $this->tableName('bom_version_lines'),
        );

        $missing = array();
        foreach ($required as $table) {
            if (!$this->tableExists($table)) {
                $missing[] = $table;
            }
        }

        return array(
            'ready' => empty($missing),
            'missing_tables' => $missing,
            'migration' => 'Inventory/DB/patches/2026_07_29_bom_master_phase1_v1.sql',
        );
    }

    public function getWorkspace(array $context, array $filters = array()): array
    {
        $this->requireSchema();

        return array(
            'meta' => array(
                'version' => 'bom_master_phase1_v1',
                'generated_at' => $this->now(),
                'stock_posting_enabled' => false,
                'uom_conversion_enabled' => false,
            ),
            'summary' => $this->getSummary($context),
            'boms' => $this->getBoms($context, $filters),
            'dropdowns' => $this->getDropdowns($context),
        );
    }

    public function getSummary(array $context): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $boms = $this->tableName('boms');
        $versions = $this->tableName('bom_versions');
        $items = $this->tableName('items');

        $row = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM `{$boms}` b WHERE b.brand_id = ? AND b.status <> 'archived') AS total_boms,
                (SELECT COUNT(*) FROM `{$boms}` b WHERE b.brand_id = ? AND b.status = 'active' AND b.current_approved_version_id IS NOT NULL) AS approved_boms,
                (SELECT COUNT(*) FROM `{$versions}` v WHERE v.brand_id = ? AND v.status = 'under_review') AS under_review,
                (SELECT COUNT(*) FROM `{$items}` i WHERE i.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1 AND i.is_manufacturable = 1) AS manufacturable_items,
                (SELECT COUNT(*)
                   FROM `{$items}` i
                  WHERE i.brand_id = ?
                    AND i.status = 'active'
                    AND i.is_stockable = 1
                    AND i.is_manufacturable = 1
                    AND NOT EXISTS (
                        SELECT 1 FROM `{$boms}` b
                         WHERE b.brand_id = i.brand_id
                           AND b.output_item_id = i.id
                           AND b.status = 'active'
                           AND b.current_approved_version_id IS NOT NULL
                    )) AS missing_approved_bom",
            array($brandId, $brandId, $brandId, $brandId, $brandId)
        );

        return array(
            'total_boms' => (int) ($row['total_boms'] ?? 0),
            'approved_boms' => (int) ($row['approved_boms'] ?? 0),
            'under_review' => (int) ($row['under_review'] ?? 0),
            'manufacturable_items' => (int) ($row['manufacturable_items'] ?? 0),
            'missing_approved_bom' => (int) ($row['missing_approved_bom'] ?? 0),
        );
    }

    public function getBoms(array $context, array $filters = array()): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $boms = $this->tableName('boms');
        $versions = $this->tableName('bom_versions');
        $lines = $this->tableName('bom_version_lines');
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');

        $where = array('b.brand_id = ?');
        $params = array($brandId);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(b.bom_code LIKE ? OR b.bom_name LIKE ? OR i.item_name LIKE ? OR i.item_code LIKE ? OR COALESCE(i.sku, \'\') LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, array('active', 'inactive', 'archived'), true)) {
            $where[] = 'b.status = ?';
            $params[] = $status;
        } else {
            $where[] = "b.status <> 'archived'";
        }

        $versionStatus = trim((string) ($filters['version_status'] ?? ''));
        if (in_array($versionStatus, array('draft', 'under_review', 'approved', 'superseded', 'inactive'), true)) {
            $where[] = 'lv.status = ?';
            $params[] = $versionStatus;
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 'i.category_id = ?';
            $params[] = $categoryId;
        }

        $outputItemId = (int) ($filters['output_item_id'] ?? 0);
        if ($outputItemId > 0) {
            $where[] = 'b.output_item_id = ?';
            $params[] = $outputItemId;
        }

        return $this->fetchAll(
            "SELECT
                b.id,
                b.bom_code,
                b.bom_name,
                b.output_item_id,
                b.current_approved_version_id,
                b.status,
                b.owner_module,
                b.created_at,
                b.updated_at,
                i.item_code,
                i.sku,
                i.item_name,
                i.item_type,
                i.supply_policy,
                i.category_id,
                c.category_name,
                u.unit_short_name AS output_unit,
                lv.id AS latest_version_id,
                lv.version_no AS latest_version_no,
                lv.status AS latest_version_status,
                lv.output_quantity,
                lv.yield_percent,
                lv.scrap_percent,
                lv.effective_from,
                lv.effective_to,
                cv.version_no AS approved_version_no,
                (SELECT COUNT(*) FROM `{$lines}` bl WHERE bl.bom_version_id = lv.id) AS component_count,
                (SELECT COALESCE(SUM(
                    bl.normalized_stock_quantity * (1 + (bl.scrap_percent / 100)) * COALESCE(ci.standard_cost, 0)
                ), 0)
                   FROM `{$lines}` bl
                   INNER JOIN `{$items}` ci ON ci.id = bl.component_item_id AND ci.brand_id = bl.brand_id
                  WHERE bl.bom_version_id = lv.id) AS estimated_material_cost
            FROM `{$boms}` b
            INNER JOIN `{$items}` i ON i.id = b.output_item_id AND i.brand_id = b.brand_id
            LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN `{$versions}` lv ON lv.id = (
                SELECT v1.id FROM `{$versions}` v1
                 WHERE v1.brand_id = b.brand_id AND v1.bom_id = b.id
                 ORDER BY v1.version_no DESC, v1.id DESC LIMIT 1
            )
            LEFT JOIN `{$versions}` cv ON cv.id = b.current_approved_version_id AND cv.brand_id = b.brand_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY b.updated_at DESC, b.id DESC",
            $params
        );
    }

    public function getDropdowns(array $context): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $items = $this->tableName('items');
        $units = $this->tableName('units');
        $categories = $this->tableName('categories');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $boms = $this->tableName('boms');

        $outputItems = $this->fetchAll(
            "SELECT i.id, i.item_code, i.sku, i.item_name, i.item_type, i.unit_id,
                    i.category_id, i.supply_policy,
                    u.unit_name, u.unit_short_name,
                    CASE WHEN b.id IS NULL THEN 0 ELSE 1 END AS has_bom
               FROM `{$items}` i
               LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
               LEFT JOIN `{$boms}` b ON b.output_item_id = i.id AND b.brand_id = i.brand_id
              WHERE i.brand_id = ?
                AND i.status = 'active'
                AND i.is_stockable = 1
                AND i.is_manufacturable = 1
              ORDER BY i.item_name ASC",
            array($brandId)
        );

        $componentItems = $this->fetchAll(
            "SELECT i.id, i.item_code, i.sku, i.item_name, i.item_type, i.unit_id,
                    i.standard_cost, i.is_manufacturable, i.supply_policy,
                    u.unit_name, u.unit_short_name
               FROM `{$items}` i
               LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
              WHERE i.brand_id = ?
                AND i.status = 'active'
                AND i.is_stockable = 1
                AND i.item_type <> 'service_item'
              ORDER BY i.item_name ASC",
            array($brandId)
        );

        return array(
            'output_items' => $outputItems,
            'component_items' => $componentItems,
            'units' => $this->fetchAll(
                "SELECT id, unit_name, unit_short_name, decimal_allowed
                   FROM `{$units}` WHERE brand_id = ? AND status = 'active' ORDER BY unit_name ASC",
                array($brandId)
            ),
            'categories' => $this->fetchAll(
                "SELECT id, category_name, category_code FROM `{$categories}`
                  WHERE brand_id = ? AND status = 'active' ORDER BY category_name ASC",
                array($brandId)
            ),
            'families' => array(), // compatibility key; product families are retired
            'warehouses' => $this->fetchAll(
                "SELECT id, warehouse_code, warehouse_name, warehouse_type
                   FROM `{$warehouses}` WHERE brand_id = ? AND status = 'active' ORDER BY warehouse_name ASC",
                array($brandId)
            ),
            'locations' => $this->fetchAll(
                "SELECT id, warehouse_id, location_code, location_name, location_type
                   FROM `{$locations}` WHERE brand_id = ? AND status = 'active' ORDER BY location_name ASC",
                array($brandId)
            ),
            'bom_statuses' => array('active', 'inactive', 'archived'),
            'version_statuses' => array('draft', 'under_review', 'approved', 'superseded', 'inactive'),
            'line_types' => array('component', 'packaging'),
        );
    }

    public function getBomDetails(array $context, int $bomId, int $versionId = 0): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $bom = $this->findBom($brandId, $bomId);
        if (empty($bom)) {
            throw new RuntimeException('BOM not found for the active company.');
        }

        $versions = $this->tableName('bom_versions');
        $items = $this->tableName('items');
        $units = $this->tableName('units');

        $versionRows = $this->fetchAll(
            "SELECT v.*,
                    u.unit_name AS output_unit_name,
                    u.unit_short_name AS output_unit,
                    (SELECT COUNT(*) FROM `{$this->tableName('bom_version_lines')}` bl WHERE bl.bom_version_id = v.id) AS component_count,
                    (SELECT COALESCE(SUM(
                        bl.normalized_stock_quantity * (1 + (bl.scrap_percent / 100)) * COALESCE(ci.standard_cost, 0)
                    ), 0)
                       FROM `{$this->tableName('bom_version_lines')}` bl
                       INNER JOIN `{$items}` ci ON ci.id = bl.component_item_id AND ci.brand_id = bl.brand_id
                      WHERE bl.bom_version_id = v.id) AS estimated_material_cost
               FROM `{$versions}` v
               LEFT JOIN `{$units}` u ON u.id = v.output_uom_id AND u.brand_id = v.brand_id
              WHERE v.brand_id = ? AND v.bom_id = ?
              ORDER BY v.version_no DESC, v.id DESC",
            array($brandId, $bomId)
        );

        if ($versionId <= 0 && !empty($versionRows)) {
            $versionId = (int) $versionRows[0]['id'];
        }

        $selectedVersion = array();
        foreach ($versionRows as $row) {
            if ((int) $row['id'] === $versionId) {
                $selectedVersion = $row;
                break;
            }
        }

        if ($versionId > 0 && empty($selectedVersion)) {
            throw new RuntimeException('BOM version not found for this BOM.');
        }

        $selectedVersion['lines'] = $versionId > 0 ? $this->getVersionLines($brandId, $versionId) : array();

        return array(
            'bom' => $bom,
            'versions' => $versionRows,
            'selected_version' => $selectedVersion,
            'can_edit_selected_version' => !empty($selectedVersion) && (string) ($selectedVersion['status'] ?? '') === 'draft',
            'can_submit_selected_version' => !empty($selectedVersion) && (string) ($selectedVersion['status'] ?? '') === 'draft',
            'can_approve_selected_version' => !empty($selectedVersion) && (string) ($selectedVersion['status'] ?? '') === 'under_review',
        );
    }

    public function getItemBomSummary(array $context, int $itemId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $items = $this->tableName('items');
        $boms = $this->tableName('boms');
        $versions = $this->tableName('bom_versions');
        $lines = $this->tableName('bom_version_lines');

        $row = $this->fetchOne(
            "SELECT i.id AS item_id, i.item_code, i.item_name, i.sku, i.is_manufacturable,
                    i.is_stockable, i.supply_policy,
                    b.id AS bom_id, b.bom_code, b.bom_name, b.status AS bom_status,
                    v.id AS approved_version_id, v.version_no, v.output_quantity,
                    v.yield_percent, v.scrap_percent, v.effective_from,
                    (SELECT COUNT(*) FROM `{$lines}` bl WHERE bl.bom_version_id = v.id) AS component_count
               FROM `{$items}` i
               LEFT JOIN `{$boms}` b ON b.brand_id = i.brand_id AND b.output_item_id = i.id AND b.status <> 'archived'
               LEFT JOIN `{$versions}` v ON v.id = b.current_approved_version_id AND v.brand_id = i.brand_id
              WHERE i.brand_id = ? AND i.id = ? LIMIT 1",
            array($brandId, $itemId)
        );

        if (empty($row)) {
            throw new RuntimeException('Item not found for the active company.');
        }

        $row['has_bom'] = !empty($row['bom_id']);
        $row['has_approved_bom'] = !empty($row['approved_version_id']);

        return $row;
    }

    public function saveBom(array $context, array $payload): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $bomId = (int) ($payload['id'] ?? $payload['bom_id'] ?? 0);
        $versionId = (int) ($payload['version_id'] ?? 0);
        $outputItemId = (int) ($payload['output_item_id'] ?? 0);
        $bomName = trim((string) ($payload['bom_name'] ?? ''));
        $bomCode = strtoupper(trim((string) ($payload['bom_code'] ?? '')));

        if ($outputItemId <= 0) {
            throw new RuntimeException('Select a manufacturable output item.');
        }
        if ($bomName === '') {
            throw new RuntimeException('BOM name is required.');
        }

        $outputItem = $this->validateOutputItem($brandId, $outputItemId);
        if ($bomCode === '') {
            $bomCode = $this->generateBomCode($brandId, (string) ($outputItem['item_code'] ?? 'BOM'));
        }

        $this->assertBomCodeAvailable($brandId, $bomCode, $bomId);
        $this->assertOutputAvailable($brandId, $outputItemId, $bomId);

        $versionPayload = is_array($payload['version'] ?? null) ? $payload['version'] : $payload;
        $linesPayload = is_array($versionPayload['lines'] ?? null) ? $versionPayload['lines'] : array();

        $this->beginTransaction();
        try {
            $oldData = array();
            if ($bomId <= 0) {
                $bomId = $this->insertRow($this->tableName('boms'), array(
                    'brand_id' => $brandId,
                    'bom_code' => $bomCode,
                    'bom_name' => $bomName,
                    'output_item_id' => $outputItemId,
                    'current_approved_version_id' => null,
                    'status' => 'active',
                    'owner_module' => 'inventory',
                    'created_by_user_id' => $userId ?: null,
                    'updated_by_user_id' => $userId ?: null,
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
                if ($bomId <= 0) {
                    throw new RuntimeException('Unable to create BOM header.');
                }
            } else {
                $oldData = $this->findBom($brandId, $bomId);
                if (empty($oldData)) {
                    throw new RuntimeException('BOM not found for the active company.');
                }
                if ((int) $oldData['output_item_id'] !== $outputItemId) {
                    throw new RuntimeException('The output item cannot be changed after a BOM is created. Clone the BOM for another output item.');
                }
                if ((string) ($oldData['status'] ?? '') === 'archived') {
                    throw new RuntimeException('Archived BOMs cannot be edited.');
                }
                if (!$this->updateRows($this->tableName('boms'), array(
                    'bom_code' => $bomCode,
                    'bom_name' => $bomName,
                    'updated_by_user_id' => $userId ?: null,
                    'updated_at' => $this->now(),
                ), array('id' => $bomId, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update BOM header.');
                }
            }

            if ($versionId <= 0 && !empty($oldData)) {
                $versionId = $this->latestVersionId($brandId, $bomId);
            }

            if ($versionId <= 0) {
                $versionId = $this->insertVersion($brandId, $bomId, 1, $outputItem, $versionPayload, $userId, null);
            } else {
                $version = $this->findVersion($brandId, $bomId, $versionId);
                if (empty($version)) {
                    throw new RuntimeException('BOM version not found.');
                }
                if ((string) $version['status'] !== 'draft') {
                    throw new RuntimeException('Only draft BOM versions can be edited. Create a new version for approved or submitted BOMs.');
                }
                $this->updateVersion($brandId, $versionId, $outputItem, $versionPayload, $userId);
            }

            $normalizedLines = $this->validateAndNormalizeLines($brandId, $outputItemId, $linesPayload, false);
            // Reject direct and indirect loops before draft lines are persisted.
            // Release-time validation remains as a second fail-closed boundary.
            $this->assertNoCircularBom($brandId, $outputItemId, $normalizedLines);
            $this->replaceVersionLines($brandId, $versionId, $normalizedLines, $userId);

            $newData = array(
                'bom_id' => $bomId,
                'version_id' => $versionId,
                'bom_code' => $bomCode,
                'bom_name' => $bomName,
                'output_item_id' => $outputItemId,
                'line_count' => count($normalizedLines),
            );
            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
                'user_id' => $userId ?: null,
                'action_key' => empty($oldData) ? 'inventory.bom.created' : 'inventory.bom.updated',
                'record_table' => $this->tableName('boms'),
                'record_id' => $bomId,
                'old_data' => $oldData ?: null,
                'new_data' => $newData,
            ));

            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return $this->getBomDetails($context, $bomId, $versionId);
    }

    public function submitVersion(array $context, int $bomId, int $versionId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $version = $this->findVersion($brandId, $bomId, $versionId);

        if (empty($version)) {
            throw new RuntimeException('BOM version not found.');
        }
        if ((string) $version['status'] !== 'draft') {
            throw new RuntimeException('Only a draft BOM version can be submitted.');
        }

        $this->validateVersionForRelease($brandId, $bomId, $versionId);

        if (!$this->updateRows($this->tableName('bom_versions'), array(
            'status' => 'under_review',
            'updated_by_user_id' => $userId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $versionId, 'bom_id' => $bomId, 'brand_id' => $brandId))) {
            throw new RuntimeException('Unable to submit the BOM version.');
        }

        $this->auditLifecycle($context, $bomId, $versionId, 'inventory.bom.submitted', 'under_review');
        return $this->getBomDetails($context, $bomId, $versionId);
    }

    public function returnVersionToDraft(array $context, int $bomId, int $versionId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $version = $this->findVersion($brandId, $bomId, $versionId);

        if (empty($version)) {
            throw new RuntimeException('BOM version not found.');
        }
        if ((string) $version['status'] !== 'under_review') {
            throw new RuntimeException('Only a BOM version under review can be returned to draft.');
        }

        if (!$this->updateRows($this->tableName('bom_versions'), array(
            'status' => 'draft',
            'updated_by_user_id' => $userId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $versionId, 'bom_id' => $bomId, 'brand_id' => $brandId))) {
            throw new RuntimeException('Unable to return the BOM version to draft.');
        }

        $this->auditLifecycle($context, $bomId, $versionId, 'inventory.bom.returned_to_draft', 'draft');
        return $this->getBomDetails($context, $bomId, $versionId);
    }

    public function approveVersion(array $context, int $bomId, int $versionId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $bom = $this->findBom($brandId, $bomId);
        $version = $this->findVersion($brandId, $bomId, $versionId);

        if (empty($bom) || empty($version)) {
            throw new RuntimeException('BOM or BOM version not found.');
        }
        if ((string) $version['status'] !== 'under_review') {
            throw new RuntimeException('Only a BOM version under review can be approved.');
        }

        $this->validateVersionForRelease($brandId, $bomId, $versionId);

        $this->beginTransaction();
        try {
            $oldApprovedId = (int) ($bom['current_approved_version_id'] ?? 0);
            if ($oldApprovedId > 0 && $oldApprovedId !== $versionId) {
                $oldApproved = $this->findVersion($brandId, $bomId, $oldApprovedId);
                if (!empty($oldApproved) && (string) $oldApproved['status'] === 'approved') {
                    if (!$this->updateRows($this->tableName('bom_versions'), array(
                        'status' => 'superseded',
                        'effective_to' => $this->today(),
                        'updated_by_user_id' => $userId ?: null,
                        'updated_at' => $this->now(),
                    ), array('id' => $oldApprovedId, 'brand_id' => $brandId))) {
                        throw new RuntimeException('Unable to supersede the previous BOM version.');
                    }
                }
            }

            $effectiveFrom = trim((string) ($version['effective_from'] ?? ''));
            if ($effectiveFrom === '') {
                $effectiveFrom = $this->today();
            }

            if (!$this->updateRows($this->tableName('bom_versions'), array(
                'status' => 'approved',
                'effective_from' => $effectiveFrom,
                'effective_to' => null,
                'supersedes_version_id' => $oldApprovedId > 0 && $oldApprovedId !== $versionId ? $oldApprovedId : null,
                'approved_by_user_id' => $userId ?: null,
                'approved_at' => $this->now(),
                'updated_by_user_id' => $userId ?: null,
                'updated_at' => $this->now(),
            ), array('id' => $versionId, 'bom_id' => $bomId, 'brand_id' => $brandId))) {
                throw new RuntimeException('Unable to approve the BOM version.');
            }

            if (!$this->updateRows($this->tableName('boms'), array(
                'current_approved_version_id' => $versionId,
                'status' => 'active',
                'updated_by_user_id' => $userId ?: null,
                'updated_at' => $this->now(),
            ), array('id' => $bomId, 'brand_id' => $brandId))) {
                throw new RuntimeException('Unable to update the approved BOM pointer.');
            }

            $this->auditLifecycle($context, $bomId, $versionId, 'inventory.bom.approved', 'approved');
            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return $this->getBomDetails($context, $bomId, $versionId);
    }

    public function createVersion(array $context, int $bomId, int $sourceVersionId = 0): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $bom = $this->findBom($brandId, $bomId);
        if (empty($bom)) {
            throw new RuntimeException('BOM not found for the active company.');
        }
        if ((string) $bom['status'] === 'archived') {
            throw new RuntimeException('Archived BOMs cannot receive new versions.');
        }

        $existingDraft = $this->fetchOne(
            "SELECT id, version_no FROM `{$this->tableName('bom_versions')}`
              WHERE brand_id = ? AND bom_id = ? AND status IN ('draft','under_review')
              ORDER BY version_no DESC LIMIT 1",
            array($brandId, $bomId)
        );
        if (!empty($existingDraft)) {
            throw new RuntimeException('This BOM already has an open draft or review version. Complete it before creating another version.');
        }

        if ($sourceVersionId <= 0) {
            $sourceVersionId = (int) ($bom['current_approved_version_id'] ?? 0);
        }
        if ($sourceVersionId <= 0) {
            $sourceVersionId = $this->latestVersionId($brandId, $bomId);
        }

        $source = $sourceVersionId > 0 ? $this->findVersion($brandId, $bomId, $sourceVersionId) : array();
        if (empty($source)) {
            throw new RuntimeException('No source BOM version is available to copy.');
        }

        $max = $this->fetchOne(
            "SELECT COALESCE(MAX(version_no), 0) AS max_version FROM `{$this->tableName('bom_versions')}` WHERE brand_id = ? AND bom_id = ?",
            array($brandId, $bomId)
        );
        $nextVersion = (int) ($max['max_version'] ?? 0) + 1;
        $outputItem = $this->validateOutputItem($brandId, (int) $bom['output_item_id']);

        $this->beginTransaction();
        try {
            $newVersionId = $this->insertVersion($brandId, $bomId, $nextVersion, $outputItem, array(
                'output_quantity' => $source['output_quantity'],
                'yield_percent' => $source['yield_percent'],
                'scrap_percent' => $source['scrap_percent'],
                'effective_from' => $this->today(),
                'effective_to' => null,
                'notes' => $source['notes'] ?? null,
            ), $userId, $sourceVersionId);

            $sourceLines = $this->getVersionLines($brandId, $sourceVersionId);
            $copyLines = array();
            foreach ($sourceLines as $line) {
                $copyLines[] = array(
                    'component_item_id' => (int) $line['component_item_id'],
                    'component_quantity' => (float) $line['component_quantity'],
                    'component_uom_id' => (int) $line['component_uom_id'],
                    'scrap_percent' => (float) $line['scrap_percent'],
                    'line_type' => (string) $line['line_type'],
                    'default_issue_warehouse_id' => (int) ($line['default_issue_warehouse_id'] ?? 0),
                    'default_issue_location_id' => (int) ($line['default_issue_location_id'] ?? 0),
                    'sequence_no' => (int) ($line['sequence_no'] ?? 10),
                    'notes' => (string) ($line['notes'] ?? ''),
                );
            }
            $copyLines = $this->validateAndNormalizeLines($brandId, (int) $bom['output_item_id'], $copyLines, false);
            $this->replaceVersionLines($brandId, $newVersionId, $copyLines, $userId);

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
                'user_id' => $userId ?: null,
                'action_key' => 'inventory.bom.version_created',
                'record_table' => $this->tableName('bom_versions'),
                'record_id' => $newVersionId,
                'new_data' => array('bom_id' => $bomId, 'version_no' => $nextVersion, 'source_version_id' => $sourceVersionId),
            ));

            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return $this->getBomDetails($context, $bomId, $newVersionId);
    }

    public function cloneBom(array $context, array $payload): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $sourceBomId = (int) ($payload['source_bom_id'] ?? $payload['bom_id'] ?? 0);
        $targetOutputItemId = (int) ($payload['target_output_item_id'] ?? $payload['output_item_id'] ?? 0);

        $sourceBom = $this->findBom($brandId, $sourceBomId);
        if (empty($sourceBom)) {
            throw new RuntimeException('Source BOM not found.');
        }
        $targetItem = $this->validateOutputItem($brandId, $targetOutputItemId);
        $this->assertOutputAvailable($brandId, $targetOutputItemId, 0);

        $sourceVersionId = (int) ($payload['source_version_id'] ?? 0);
        if ($sourceVersionId <= 0) {
            $sourceVersionId = $this->latestVersionId($brandId, $sourceBomId);
        }
        $sourceVersion = $this->findVersion($brandId, $sourceBomId, $sourceVersionId);
        if (empty($sourceVersion)) {
            throw new RuntimeException('Source BOM version not found.');
        }

        $sourceLines = $this->getVersionLines($brandId, $sourceVersionId);
        foreach ($sourceLines as $line) {
            if ((int) $line['component_item_id'] === $targetOutputItemId) {
                throw new RuntimeException('The selected output item already appears as a source component. Remove that component before cloning to prevent a self-referencing BOM.');
            }
        }

        $bomCode = strtoupper(trim((string) ($payload['bom_code'] ?? '')));
        if ($bomCode === '') {
            $bomCode = $this->generateBomCode($brandId, (string) ($targetItem['item_code'] ?? 'BOM'));
        }
        $bomName = trim((string) ($payload['bom_name'] ?? ''));
        if ($bomName === '') {
            $bomName = (string) ($targetItem['item_name'] ?? 'Item') . ' BOM';
        }
        $this->assertBomCodeAvailable($brandId, $bomCode, 0);

        $this->beginTransaction();
        try {
            $newBomId = $this->insertRow($this->tableName('boms'), array(
                'brand_id' => $brandId,
                'bom_code' => $bomCode,
                'bom_name' => $bomName,
                'output_item_id' => $targetOutputItemId,
                'status' => 'active',
                'owner_module' => 'inventory',
                'created_by_user_id' => $userId ?: null,
                'updated_by_user_id' => $userId ?: null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if ($newBomId <= 0) {
                throw new RuntimeException('Unable to create cloned BOM header.');
            }

            $newVersionId = $this->insertVersion($brandId, $newBomId, 1, $targetItem, array(
                'output_quantity' => $sourceVersion['output_quantity'],
                'yield_percent' => $sourceVersion['yield_percent'],
                'scrap_percent' => $sourceVersion['scrap_percent'],
                'effective_from' => $this->today(),
                'notes' => 'Cloned from ' . (string) $sourceBom['bom_code'] . ' version ' . (string) $sourceVersion['version_no'],
            ), $userId, null);

            $copyLines = array();
            foreach ($sourceLines as $line) {
                $copyLines[] = array(
                    'component_item_id' => (int) $line['component_item_id'],
                    'component_quantity' => (float) $line['component_quantity'],
                    'component_uom_id' => (int) $line['component_uom_id'],
                    'scrap_percent' => (float) $line['scrap_percent'],
                    'line_type' => (string) $line['line_type'],
                    'default_issue_warehouse_id' => (int) ($line['default_issue_warehouse_id'] ?? 0),
                    'default_issue_location_id' => (int) ($line['default_issue_location_id'] ?? 0),
                    'sequence_no' => (int) ($line['sequence_no'] ?? 10),
                    'notes' => (string) ($line['notes'] ?? ''),
                );
            }
            $copyLines = $this->validateAndNormalizeLines($brandId, $targetOutputItemId, $copyLines, false);
            $this->replaceVersionLines($brandId, $newVersionId, $copyLines, $userId);

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
                'user_id' => $userId ?: null,
                'action_key' => 'inventory.bom.cloned',
                'record_table' => $this->tableName('boms'),
                'record_id' => $newBomId,
                'new_data' => array('source_bom_id' => $sourceBomId, 'source_version_id' => $sourceVersionId, 'output_item_id' => $targetOutputItemId),
            ));

            $this->commit();
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return $this->getBomDetails($context, $newBomId, $newVersionId);
    }

    public function toggleBom(array $context, int $bomId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $bom = $this->findBom($brandId, $bomId);
        if (empty($bom)) {
            throw new RuntimeException('BOM not found.');
        }
        if ((string) $bom['status'] === 'archived') {
            throw new RuntimeException('Archived BOMs cannot be toggled.');
        }

        $newStatus = (string) $bom['status'] === 'active' ? 'inactive' : 'active';
        if (!$this->updateRows($this->tableName('boms'), array(
            'status' => $newStatus,
            'updated_by_user_id' => $userId ?: null,
            'updated_at' => $this->now(),
        ), array('id' => $bomId, 'brand_id' => $brandId))) {
            throw new RuntimeException('Unable to update BOM status.');
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.bom.status_changed',
            'record_table' => $this->tableName('boms'),
            'record_id' => $bomId,
            'old_data' => array('status' => $bom['status']),
            'new_data' => array('status' => $newStatus),
        ));

        return array('id' => $bomId, 'status' => $newStatus);
    }

    protected function insertVersion(string $brandId, int $bomId, int $versionNo, array $outputItem, array $payload, int $userId, ?int $supersedesVersionId): int
    {
        $data = $this->normalizeVersionData($outputItem, $payload, $userId);
        $data['brand_id'] = $brandId;
        $data['bom_id'] = $bomId;
        $data['version_no'] = $versionNo;
        $data['status'] = 'draft';
        $data['supersedes_version_id'] = $supersedesVersionId;
        $data['created_by_user_id'] = $userId ?: null;
        $data['created_at'] = $this->now();

        $id = $this->insertRow($this->tableName('bom_versions'), $data);
        if ($id <= 0) {
            throw new RuntimeException('Unable to create BOM version.');
        }

        return $id;
    }

    protected function updateVersion(string $brandId, int $versionId, array $outputItem, array $payload, int $userId): void
    {
        $data = $this->normalizeVersionData($outputItem, $payload, $userId);
        if (!$this->updateRows($this->tableName('bom_versions'), $data, array('id' => $versionId, 'brand_id' => $brandId))) {
            throw new RuntimeException('Unable to update BOM version.');
        }
    }

    protected function normalizeVersionData(array $outputItem, array $payload, int $userId): array
    {
        $outputQty = $this->positiveNumber($payload['output_quantity'] ?? 1, 'Output quantity');
        $yield = $this->percentage($payload['yield_percent'] ?? 100, 'Yield percentage', false);
        if ($yield <= 0) {
            throw new RuntimeException('Yield percentage must be greater than zero.');
        }
        $scrap = $this->percentage($payload['scrap_percent'] ?? 0, 'Scrap percentage', true);
        $outputUomId = (int) ($payload['output_uom_id'] ?? $outputItem['unit_id'] ?? 0);
        $stockUomId = (int) ($outputItem['unit_id'] ?? 0);

        if ($stockUomId <= 0) {
            throw new RuntimeException('The output item must have a stock UOM before a BOM can be created.');
        }
        if ($outputUomId !== $stockUomId) {
            throw new RuntimeException('BOM output UOM must match the item stock UOM while UOM conversion is disabled.');
        }

        $effectiveFrom = $this->dateOrNull($payload['effective_from'] ?? null);
        $effectiveTo = $this->dateOrNull($payload['effective_to'] ?? null);
        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new RuntimeException('Effective-to date cannot be earlier than effective-from date.');
        }

        return array(
            'output_quantity' => $outputQty,
            'output_uom_id' => $outputUomId,
            'yield_percent' => $yield,
            'scrap_percent' => $scrap,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? null),
            'updated_by_user_id' => $userId ?: null,
            'updated_at' => $this->now(),
        );
    }

    protected function validateAndNormalizeLines(string $brandId, int $outputItemId, array $linesPayload, bool $requireLines): array
    {
        if ($requireLines && empty($linesPayload)) {
            throw new RuntimeException('Add at least one component before submitting or approving the BOM.');
        }

        $normalized = array();
        $seen = array();
        $sequence = 10;
        foreach ($linesPayload as $index => $line) {
            if (!is_array($line)) {
                continue;
            }
            $componentId = (int) ($line['component_item_id'] ?? 0);
            if ($componentId <= 0) {
                throw new RuntimeException('Select a component item on line ' . ((int) $index + 1) . '.');
            }
            if ($componentId === $outputItemId) {
                throw new RuntimeException('The output item cannot be used as its own BOM component.');
            }
            if (isset($seen[$componentId])) {
                throw new RuntimeException('The same component cannot be added more than once. Combine the quantity into one line.');
            }
            $seen[$componentId] = true;

            $component = $this->validateComponentItem($brandId, $componentId);
            $quantity = $this->positiveNumber($line['component_quantity'] ?? $line['quantity'] ?? 0, 'Component quantity');
            $componentUomId = (int) ($line['component_uom_id'] ?? $component['unit_id'] ?? 0);
            $stockUomId = (int) ($component['unit_id'] ?? 0);
            if ($stockUomId <= 0) {
                throw new RuntimeException('Component ' . (string) $component['item_name'] . ' must have a stock UOM.');
            }
            if ($componentUomId !== $stockUomId) {
                throw new RuntimeException('Component UOM must match the item stock UOM while UOM conversion is disabled: ' . (string) $component['item_name'] . '.');
            }

            $lineType = trim((string) ($line['line_type'] ?? 'component'));
            if (!in_array($lineType, array('component', 'packaging'), true)) {
                throw new RuntimeException('Invalid BOM line type.');
            }

            $warehouseId = (int) ($line['default_issue_warehouse_id'] ?? 0);
            $locationId = (int) ($line['default_issue_location_id'] ?? 0);
            $this->validateWarehouseLocation($brandId, $warehouseId, $locationId);

            $normalized[] = array(
                'component_item_id' => $componentId,
                'component_quantity' => $quantity,
                'component_uom_id' => $componentUomId,
                'normalized_stock_quantity' => $quantity,
                'scrap_percent' => $this->percentage($line['scrap_percent'] ?? 0, 'Component scrap percentage', true),
                'line_type' => $lineType,
                'default_issue_warehouse_id' => $warehouseId > 0 ? $warehouseId : null,
                'default_issue_location_id' => $locationId > 0 ? $locationId : null,
                'sequence_no' => max(1, (int) ($line['sequence_no'] ?? $sequence)),
                'notes' => $this->nullIfEmpty($line['notes'] ?? null),
            );
            $sequence += 10;
        }

        return $normalized;
    }

    protected function replaceVersionLines(string $brandId, int $versionId, array $lines, int $userId): void
    {
        if (!$this->executeStatement(
            "DELETE FROM `{$this->tableName('bom_version_lines')}` WHERE brand_id = ? AND bom_version_id = ?",
            array($brandId, $versionId)
        )) {
            throw new RuntimeException('Unable to replace BOM component lines.');
        }

        foreach ($lines as $line) {
            $line['brand_id'] = $brandId;
            $line['bom_version_id'] = $versionId;
            $line['created_by_user_id'] = $userId ?: null;
            $line['updated_by_user_id'] = $userId ?: null;
            $line['created_at'] = $this->now();
            $line['updated_at'] = $this->now();

            if ($this->insertRow($this->tableName('bom_version_lines'), $line) <= 0) {
                throw new RuntimeException('Unable to save a BOM component line.');
            }
        }
    }

    protected function validateVersionForRelease(string $brandId, int $bomId, int $versionId): void
    {
        $bom = $this->findBom($brandId, $bomId);
        $version = $this->findVersion($brandId, $bomId, $versionId);
        if (empty($bom) || empty($version)) {
            throw new RuntimeException('BOM or version not found.');
        }
        $this->validateOutputItem($brandId, (int) $bom['output_item_id']);
        $lines = $this->getVersionLines($brandId, $versionId);
        $normalized = $this->validateAndNormalizeLines($brandId, (int) $bom['output_item_id'], $lines, true);
        $this->assertNoCircularBom($brandId, (int) $bom['output_item_id'], $normalized);
    }

    protected function assertNoCircularBom(string $brandId, int $outputItemId, array $proposedLines): void
    {
        $queue = array();
        foreach ($proposedLines as $line) {
            $queue[] = (int) $line['component_item_id'];
        }

        $visited = array();
        $boms = $this->tableName('boms');
        $lines = $this->tableName('bom_version_lines');

        while (!empty($queue)) {
            $itemId = (int) array_shift($queue);
            if ($itemId === $outputItemId) {
                throw new RuntimeException('Circular BOM detected. A component chain leads back to the output item.');
            }
            if ($itemId <= 0 || isset($visited[$itemId])) {
                continue;
            }
            $visited[$itemId] = true;

            // A loop must be rejected while authors are still editing drafts,
            // not only after every intermediate BOM has been approved. Prefer
            // the approved version when present; otherwise traverse the latest
            // draft/review version for the active output BOM.
            $children = $this->fetchAll(
                "SELECT bl.component_item_id
                   FROM `{$boms}` b
                   INNER JOIN `{$this->tableName('bom_versions')}` bv
                     ON bv.id = COALESCE(
                         b.current_approved_version_id,
                         (SELECT MAX(bv2.id)
                            FROM `{$this->tableName('bom_versions')}` bv2
                           WHERE bv2.brand_id = b.brand_id
                             AND bv2.bom_id = b.id
                             AND bv2.status IN ('draft','under_review','approved'))
                     )
                    AND bv.brand_id = b.brand_id
                   INNER JOIN `{$lines}` bl ON bl.bom_version_id = bv.id AND bl.brand_id = b.brand_id
                  WHERE b.brand_id = ?
                    AND b.output_item_id = ?
                    AND b.status = 'active'",
                array($brandId, $itemId)
            );
            foreach ($children as $child) {
                $queue[] = (int) ($child['component_item_id'] ?? 0);
            }
        }
    }

    protected function validateOutputItem(string $brandId, int $itemId): array
    {
        $item = $this->fetchOne(
            "SELECT id, brand_id, item_code, sku, item_name, item_type, unit_id,
                    is_stockable, is_manufacturable, supply_policy, status
               FROM `{$this->tableName('items')}` WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new RuntimeException('Output item not found for the active company.');
        }
        if ((string) $item['status'] !== 'active') {
            throw new RuntimeException('The output item must be active before creating a BOM.');
        }
        if ((int) $item['is_stockable'] !== 1 || (int) $item['is_manufacturable'] !== 1) {
            throw new RuntimeException('The output item must be both stockable and manufacturable.');
        }
        if ((int) ($item['unit_id'] ?? 0) <= 0) {
            throw new RuntimeException('The output item must have a stock UOM.');
        }

        return $item;
    }

    protected function validateComponentItem(string $brandId, int $itemId): array
    {
        $item = $this->fetchOne(
            "SELECT id, item_code, item_name, item_type, unit_id, standard_cost,
                    is_stockable, is_manufacturable, supply_policy, status
               FROM `{$this->tableName('items')}` WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new RuntimeException('A component item was not found for the active company.');
        }
        if ((string) $item['status'] !== 'active') {
            throw new RuntimeException('Component ' . (string) $item['item_name'] . ' must be active.');
        }
        if ((int) $item['is_stockable'] !== 1 || (string) $item['item_type'] === 'service_item') {
            throw new RuntimeException('Component ' . (string) $item['item_name'] . ' must be a stockable non-service item.');
        }

        return $item;
    }

    protected function validateWarehouseLocation(string $brandId, int $warehouseId, int $locationId): void
    {
        if ($warehouseId <= 0 && $locationId <= 0) {
            return;
        }
        if ($warehouseId <= 0 && $locationId > 0) {
            throw new RuntimeException('Select a warehouse before selecting its issue location.');
        }

        $warehouse = $this->fetchOne(
            "SELECT id FROM `{$this->tableName('warehouses')}` WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $warehouseId)
        );
        if (empty($warehouse)) {
            throw new RuntimeException('Default issue warehouse is invalid or inactive.');
        }

        if ($locationId > 0) {
            $location = $this->fetchOne(
                "SELECT id FROM `{$this->tableName('locations')}` WHERE brand_id = ? AND id = ? AND warehouse_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $locationId, $warehouseId)
            );
            if (empty($location)) {
                throw new RuntimeException('Default issue location does not belong to the selected warehouse.');
            }
        }
    }

    protected function getVersionLines(string $brandId, int $versionId): array
    {
        $lines = $this->tableName('bom_version_lines');
        $items = $this->tableName('items');
        $units = $this->tableName('units');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        return $this->fetchAll(
            "SELECT bl.*,
                    i.item_code, i.sku, i.item_name, i.item_type, i.standard_cost,
                    i.is_manufacturable, i.supply_policy,
                    u.unit_name AS component_unit_name,
                    u.unit_short_name AS component_unit,
                    w.warehouse_name AS default_issue_warehouse_name,
                    l.location_name AS default_issue_location_name,
                    (bl.normalized_stock_quantity * (1 + (bl.scrap_percent / 100))) AS gross_required_quantity,
                    (bl.normalized_stock_quantity * (1 + (bl.scrap_percent / 100)) * COALESCE(i.standard_cost, 0)) AS estimated_line_cost
               FROM `{$lines}` bl
               INNER JOIN `{$items}` i ON i.id = bl.component_item_id AND i.brand_id = bl.brand_id
               LEFT JOIN `{$units}` u ON u.id = bl.component_uom_id AND u.brand_id = bl.brand_id
               LEFT JOIN `{$warehouses}` w ON w.id = bl.default_issue_warehouse_id AND w.brand_id = bl.brand_id
               LEFT JOIN `{$locations}` l ON l.id = bl.default_issue_location_id AND l.brand_id = bl.brand_id
              WHERE bl.brand_id = ? AND bl.bom_version_id = ?
              ORDER BY bl.sequence_no ASC, bl.id ASC",
            array($brandId, $versionId)
        );
    }

    protected function findBom(string $brandId, int $bomId): array
    {
        $boms = $this->tableName('boms');
        $items = $this->tableName('items');
        $units = $this->tableName('units');
        $categories = $this->tableName('categories');

        return $this->fetchOne(
            "SELECT b.*,
                    i.item_code, i.sku, i.item_name, i.item_type, i.unit_id,
                    i.is_stockable, i.is_manufacturable, i.supply_policy,
                    i.category_id,
                    u.unit_name AS output_unit_name, u.unit_short_name AS output_unit,
                    c.category_name
               FROM `{$boms}` b
               INNER JOIN `{$items}` i ON i.id = b.output_item_id AND i.brand_id = b.brand_id
               LEFT JOIN `{$units}` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
               LEFT JOIN `{$categories}` c ON c.id = i.category_id AND c.brand_id = i.brand_id
              WHERE b.brand_id = ? AND b.id = ? LIMIT 1",
            array($brandId, $bomId)
        );
    }

    protected function findVersion(string $brandId, int $bomId, int $versionId): array
    {
        return $this->fetchOne(
            "SELECT * FROM `{$this->tableName('bom_versions')}` WHERE brand_id = ? AND bom_id = ? AND id = ? LIMIT 1",
            array($brandId, $bomId, $versionId)
        );
    }

    protected function latestVersionId(string $brandId, int $bomId): int
    {
        $row = $this->fetchOne(
            "SELECT id FROM `{$this->tableName('bom_versions')}` WHERE brand_id = ? AND bom_id = ? ORDER BY version_no DESC, id DESC LIMIT 1",
            array($brandId, $bomId)
        );

        return (int) ($row['id'] ?? 0);
    }

    protected function assertBomCodeAvailable(string $brandId, string $bomCode, int $excludeBomId): void
    {
        $row = $this->fetchOne(
            "SELECT id FROM `{$this->tableName('boms')}` WHERE brand_id = ? AND bom_code = ? AND id <> ? LIMIT 1",
            array($brandId, $bomCode, $excludeBomId)
        );
        if (!empty($row)) {
            throw new RuntimeException('BOM code already exists for this company.');
        }
    }

    protected function assertOutputAvailable(string $brandId, int $outputItemId, int $excludeBomId): void
    {
        $row = $this->fetchOne(
            "SELECT id FROM `{$this->tableName('boms')}` WHERE brand_id = ? AND output_item_id = ? AND id <> ? LIMIT 1",
            array($brandId, $outputItemId, $excludeBomId)
        );
        if (!empty($row)) {
            throw new RuntimeException('This output item already has a BOM. Create a new BOM version instead.');
        }
    }

    protected function generateBomCode(string $brandId, string $itemCode): string
    {
        $base = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', trim($itemCode)));
        $base = trim($base, '-');
        if ($base === '') {
            $base = 'ITEM';
        }
        $candidate = 'BOM-' . substr($base, 0, 90);
        $counter = 1;
        while (!empty($this->fetchOne(
            "SELECT id FROM `{$this->tableName('boms')}` WHERE brand_id = ? AND bom_code = ? LIMIT 1",
            array($brandId, $candidate)
        ))) {
            $counter++;
            $candidate = 'BOM-' . substr($base, 0, 80) . '-' . $counter;
        }

        return $candidate;
    }

    protected function auditLifecycle(array $context, int $bomId, int $versionId, string $action, string $status): void
    {
        $this->addInventoryAuditLog(array(
            'brand_id' => $this->brandId($context),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $this->userId($context) ?: null,
            'action_key' => $action,
            'record_table' => $this->tableName('bom_versions'),
            'record_id' => $versionId,
            'new_data' => array('bom_id' => $bomId, 'version_id' => $versionId, 'status' => $status),
        ));
    }

    protected function tableExists(string $table): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return false;
        $escaped = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$escaped}'");
        if (!$result) return false;
        $exists = $result->num_rows > 0;
        $result->free();
        return $exists;
    }

    protected function requireSchema(): void
    {
        $status = $this->schemaStatus();
        if (empty($status['ready'])) {
            throw new RuntimeException(
                'BOM Master schema is not installed. Run ' . (string) $status['migration'] . ' first.'
            );
        }
    }

    protected function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('A valid company context is required.');
        }

        return $brandId;
    }

    protected function userId(array $context): int
    {
        return (int) ($context['user_id'] ?? $context['main_user_id'] ?? 0);
    }

    protected function positiveNumber($value, string $label): float
    {
        $number = is_numeric($value) ? (float) $value : 0.0;
        if ($number <= 0) {
            throw new RuntimeException($label . ' must be greater than zero.');
        }

        return round($number, 4);
    }

    protected function percentage($value, string $label, bool $allowZero): float
    {
        $number = is_numeric($value) ? (float) $value : 0.0;
        if ((!$allowZero && $number <= 0) || ($allowZero && $number < 0) || $number > 100) {
            throw new RuntimeException($label . ($allowZero ? ' must be between 0 and 100.' : ' must be greater than 0 and no more than 100.'));
        }

        return round($number, 4);
    }

    protected function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new RuntimeException('Dates must use YYYY-MM-DD format.');
        }

        return $value;
    }
}

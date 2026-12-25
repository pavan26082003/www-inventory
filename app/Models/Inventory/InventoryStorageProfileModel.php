<?php

namespace App\Models\Inventory;

use InvalidArgumentException;
use RuntimeException;

/**
 * Reusable storage-profile masters, scoped inheritance and coverage review.
 * PHP 7.4.33 compatible.
 */
class InventoryStorageProfileModel extends InventoryBaseModel
{
    private const LOCATION_TYPES = array(
        'receiving_staging', 'zone', 'rack', 'shelf', 'bin', 'pallet_position',
        'floor_position', 'bulk_zone', 'yard_position', 'secure_cage',
        'cold_storage', 'qc_hold', 'quarantine'
    );

    private const STORAGE_MODES = array('flexible','restricted','dedicated','bulk','floor','pallet');
    private const PROFILE_STATUSES = array('draft','active','inactive','archived');
    private const ASSIGNMENT_STATUSES = array('active','inactive','archived');
    private const ASSIGNMENT_STATES = array('provisional','confirmed');
    private const SCOPE_TYPES = array('company','category','template','family','item');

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

    public function workspace(array $context): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $this->refreshGovernance($brandId);

        $summary = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM inventory_storage_profile_masters p WHERE p.brand_id = ? AND p.status <> 'archived') AS profile_count,
                (SELECT COUNT(*) FROM inventory_storage_profile_masters p WHERE p.brand_id = ? AND p.status = 'active') AS active_profile_count,
                (SELECT COUNT(*) FROM inventory_storage_profile_masters p WHERE p.brand_id = ? AND p.status = 'draft') AS draft_profile_count,
                (SELECT COUNT(*) FROM inventory_storage_profile_assignments a WHERE a.brand_id = ? AND a.status = 'active') AS active_assignment_count,
                (SELECT COUNT(*) FROM inventory_storage_profile_assignments a WHERE a.brand_id = ? AND a.status = 'active' AND a.assignment_state = 'provisional') AS provisional_assignment_count,
                (SELECT COUNT(*) FROM inventory_storage_profile_assignments a WHERE a.brand_id = ? AND a.status = 'active' AND a.assignment_state = 'confirmed') AS confirmed_assignment_count,
                (SELECT COUNT(*) FROM inventory_items i WHERE i.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1) AS stockable_item_count,
                (SELECT COUNT(*) FROM inventory_item_governance g INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id WHERE g.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1 AND g.storage_profile_status = 'unassigned') AS unassigned_item_count,
                (SELECT COUNT(*) FROM inventory_item_governance g INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id WHERE g.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1 AND g.storage_profile_status = 'inherited') AS inherited_item_count,
                (SELECT COUNT(*) FROM inventory_item_governance g INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id WHERE g.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1 AND g.storage_profile_status = 'review_required') AS review_required_item_count,
                (SELECT COUNT(*) FROM inventory_item_governance g INNER JOIN inventory_items i ON i.brand_id = g.brand_id AND i.id = g.item_id WHERE g.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1 AND g.storage_profile_status = 'item_override') AS override_item_count",
            array($brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId, $brandId)
        );
        foreach ($summary as $key => $value) {
            $summary[$key] = (int) $value;
        }
        $summary['operational_item_count'] = (int) $summary['inherited_item_count'] + (int) $summary['override_item_count'];
        $summary['attention_item_count'] = (int) $summary['review_required_item_count'] + (int) $summary['unassigned_item_count'];
        $summary['coverage_percent'] = (int) $summary['stockable_item_count'] > 0
            ? round(((int) $summary['operational_item_count'] / (int) $summary['stockable_item_count']) * 100, 1)
            : 0.0;

        $companyDefault = $this->fetchOne(
            "SELECT a.id AS assignment_id, a.profile_id, a.assignment_state, a.status AS assignment_status,
                    a.priority, a.confirmed_by_user_id, a.confirmed_at,
                    p.profile_code, p.profile_name, p.storage_mode, p.status AS profile_status
             FROM inventory_storage_profile_assignments a
             INNER JOIN inventory_storage_profile_masters p
               ON p.id = a.profile_id AND p.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.scope_type = 'company' AND a.scope_id = 0
               AND a.status = 'active' AND p.status = 'active'
             ORDER BY a.assignment_state = 'confirmed' DESC, a.priority DESC, a.id DESC
             LIMIT 1",
            array($brandId)
        );

        return array(
            'meta' => array(
                'version' => 'inventory_storage_profiles_v2',
                'brand_id' => $brandId,
                'generated_at' => $this->now(),
                'resolution_order' => array('item_override','item','family','template','category','company'),
            ),
            'summary' => $summary,
            'company_default' => $companyDefault,
            'workflow' => array(
                'steps' => array('rules','assignments','coverage'),
                'enforcement_note' => 'Only confirmed assignments and item-specific overrides are enforced during putaway.',
            ),
            'dropdowns' => array(
                'profiles' => $this->fetchAll(
                    "SELECT id, profile_code, profile_name, storage_mode, status
                     FROM inventory_storage_profile_masters
                     WHERE brand_id = ? AND status <> 'archived'
                     ORDER BY status = 'active' DESC, profile_name ASC",
                    array($brandId)
                ),
                'categories' => $this->fetchAll(
                    "SELECT c.id, c.parent_id, c.category_code AS code, c.category_name AS name, c.status,
                            COUNT(i.id) AS direct_item_count
                     FROM inventory_categories c
                     LEFT JOIN inventory_items i ON i.brand_id = c.brand_id AND i.category_id = c.id AND i.status = 'active' AND i.is_stockable = 1
                     WHERE c.brand_id = ? AND c.status <> 'archived'
                     GROUP BY c.id, c.parent_id, c.category_code, c.category_name, c.status
                     ORDER BY c.category_name ASC",
                    array($brandId)
                ),
                'templates' => $this->fetchAll(
                    "SELECT t.id, t.template_code AS code, t.template_name AS name, t.status, COUNT(i.id) AS item_count
                     FROM inventory_item_templates t
                     LEFT JOIN inventory_items i ON i.brand_id = t.brand_id AND i.template_id = t.id AND i.status = 'active' AND i.is_stockable = 1
                     WHERE t.brand_id = ? AND t.status <> 'archived'
                     GROUP BY t.id, t.template_code, t.template_name, t.status
                     ORDER BY t.template_name ASC",
                    array($brandId)
                ),
                'families' => $this->fetchAll(
                    "SELECT f.id, f.family_code AS code, f.family_name AS name, f.status, COUNT(i.id) AS item_count
                     FROM inventory_product_families f
                     LEFT JOIN inventory_items i ON i.brand_id = f.brand_id AND i.product_family_id = f.id AND i.status = 'active' AND i.is_stockable = 1
                     WHERE f.brand_id = ? AND f.status <> 'archived'
                     GROUP BY f.id, f.family_code, f.family_name, f.status
                     ORDER BY f.family_name ASC",
                    array($brandId)
                ),
                'items' => $this->fetchAll(
                    "SELECT id, item_code AS code, sku, item_name AS name
                     FROM inventory_items
                     WHERE brand_id = ? AND status = 'active' AND is_stockable = 1
                     ORDER BY item_name ASC",
                    array($brandId)
                ),
                'location_types' => self::LOCATION_TYPES,
            ),
        );
    }

    public function listProfiles(array $context, array $filters = array()): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = array('p.brand_id = ?');
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(p.profile_code LIKE ? OR p.profile_name LIKE ? OR p.description LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($status !== '' && in_array($status, self::PROFILE_STATUSES, true)) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        } else {
            $where[] = "p.status <> 'archived'";
        }
        $whereSql = implode(' AND ', $where);
        $totalRow = $this->fetchOne("SELECT COUNT(*) AS count FROM inventory_storage_profile_masters p WHERE {$whereSql}", $params);
        $rows = $this->fetchAll(
            "SELECT p.*,
                    COUNT(DISTINCT CASE WHEN a.status = 'active' THEN a.id END) AS active_assignment_count,
                    COUNT(DISTINCT CASE WHEN a.status = 'active' AND a.assignment_state = 'confirmed' THEN a.id END) AS confirmed_assignment_count,
                    COUNT(DISTINCT CASE WHEN a.status = 'active' AND a.assignment_state = 'provisional' THEN a.id END) AS provisional_assignment_count
             FROM inventory_storage_profile_masters p
             LEFT JOIN inventory_storage_profile_assignments a ON a.brand_id = p.brand_id AND a.profile_id = p.id
             WHERE {$whereSql}
             GROUP BY p.id
             ORDER BY p.status = 'active' DESC, p.profile_name ASC
             LIMIT ? OFFSET ?",
            array_merge($params, array($limit, $offset))
        );
        foreach ($rows as &$row) {
            $row['allowed_location_types'] = $this->decodeArray($row['allowed_location_types'] ?? null);
            $row['active_assignment_count'] = (int) ($row['active_assignment_count'] ?? 0);
            $row['confirmed_assignment_count'] = (int) ($row['confirmed_assignment_count'] ?? 0);
            $row['provisional_assignment_count'] = (int) ($row['provisional_assignment_count'] ?? 0);
        }
        unset($row);

        return array(
            'rows' => $rows,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => (int) ($totalRow['count'] ?? 0),
                'pages' => max(1, (int) ceil(((int) ($totalRow['count'] ?? 0)) / $limit)),
            ),
        );
    }

    public function saveProfile(array $context, array $payload): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $code = strtoupper(trim((string) ($payload['profile_code'] ?? '')));
        $name = trim((string) ($payload['profile_name'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        $mode = strtolower(trim((string) ($payload['storage_mode'] ?? 'flexible')));
        $status = strtolower(trim((string) ($payload['status'] ?? 'draft')));
        $preferredType = strtolower(trim((string) ($payload['preferred_location_type'] ?? '')));
        $allowed = $this->normaliseTypes($payload['allowed_location_types'] ?? array());

        if ($code === '' || !preg_match('/^[A-Z0-9][A-Z0-9_-]{1,99}$/', $code)) {
            throw new InvalidArgumentException('Profile code must use 2–100 uppercase letters, numbers, underscores or hyphens.');
        }
        if ($name === '' || strlen($name) > 180) {
            throw new InvalidArgumentException('Profile name is required and must not exceed 180 characters.');
        }
        if (!in_array($mode, self::STORAGE_MODES, true)) {
            throw new InvalidArgumentException('Storage mode is invalid.');
        }
        if (!in_array($status, self::PROFILE_STATUSES, true)) {
            throw new InvalidArgumentException('Profile status is invalid.');
        }
        if ($preferredType !== '' && !in_array($preferredType, self::LOCATION_TYPES, true)) {
            throw new InvalidArgumentException('Preferred location type is invalid.');
        }
        if ($mode === 'restricted' && empty($allowed)) {
            throw new InvalidArgumentException('Restricted profiles require at least one allowed location type.');
        }
        if ($preferredType !== '' && !empty($allowed) && !in_array($preferredType, $allowed, true)) {
            throw new InvalidArgumentException('Preferred location type must also be included in the allowed location types.');
        }

        $duplicate = $this->fetchOne(
            'SELECT id FROM inventory_storage_profile_masters WHERE brand_id = ? AND profile_code = ? AND id <> ? LIMIT 1',
            array($brandId, $code, $id)
        );
        if (!empty($duplicate)) {
            throw new InvalidArgumentException('Another storage profile already uses this code.');
        }

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_storage_profile_masters WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
            if (empty($old)) {
                throw new InvalidArgumentException('Storage profile was not found.');
            }
        }

        $data = array(
            'brand_id' => $brandId,
            'profile_code' => $code,
            'profile_name' => $name,
            'description' => $description !== '' ? $description : null,
            'storage_mode' => $mode,
            'preferred_location_type' => $preferredType !== '' ? $preferredType : null,
            'allowed_location_types' => !empty($allowed) ? json_encode(array_values($allowed)) : null,
            'preferred_zone_id' => null,
            'requires_secure_storage' => !empty($payload['requires_secure_storage']) ? 1 : 0,
            'requires_cold_storage' => !empty($payload['requires_cold_storage']) ? 1 : 0,
            'requires_hazardous_storage' => !empty($payload['requires_hazardous_storage']) ? 1 : 0,
            'requires_floor_space' => !empty($payload['requires_floor_space']) ? 1 : 0,
            'requires_pallet' => !empty($payload['requires_pallet']) ? 1 : 0,
            'stackable' => array_key_exists('stackable', $payload) ? (!empty($payload['stackable']) ? 1 : 0) : 1,
            'maximum_stack_height' => $this->nullableNumber($payload['maximum_stack_height'] ?? null),
            'default_unit_weight_kg' => $this->nullableNumber($payload['default_unit_weight_kg'] ?? null),
            'default_unit_volume_m3' => $this->nullableNumber($payload['default_unit_volume_m3'] ?? null),
            'lot_separation_required' => !empty($payload['lot_separation_required']) ? 1 : 0,
            'serial_separation_required' => !empty($payload['serial_separation_required']) ? 1 : 0,
            'is_company_default' => 0,
            'status' => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        if ($id > 0) {
            $this->updateRows('inventory_storage_profile_masters', $data, array('brand_id' => $brandId, 'id' => $id));
            $savedId = $id;
        } else {
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow('inventory_storage_profile_masters', $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create storage profile.');
            }
        }

        if ($status !== 'active') {
            $this->executeStatement(
                "UPDATE inventory_storage_profile_assignments SET status = 'inactive', updated_by_user_id = ?, updated_at = NOW()
                 WHERE brand_id = ? AND profile_id = ? AND status = 'active'",
                array($userId > 0 ? $userId : null, $brandId, $savedId)
            );
            $this->refreshGovernance($brandId);
        }

        $new = $this->fetchOne('SELECT * FROM inventory_storage_profile_masters WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $savedId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.storage_profile.master.saved',
            'record_table' => 'inventory_storage_profile_masters',
            'record_id' => $savedId,
            'old_data' => $old,
            'new_data' => $new,
        ));
        $new['allowed_location_types'] = $this->decodeArray($new['allowed_location_types'] ?? null);
        return $new;
    }

    public function toggleProfile(array $context, array $payload): array
    {
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        if ($id <= 0 || !in_array($status, self::PROFILE_STATUSES, true)) {
            throw new InvalidArgumentException('Storage profile and valid status are required.');
        }
        $payload['id'] = $id;
        $current = $this->fetchOne(
            'SELECT * FROM inventory_storage_profile_masters WHERE brand_id = ? AND id = ? LIMIT 1',
            array($this->brandId($context), $id)
        );
        if (empty($current)) {
            throw new InvalidArgumentException('Storage profile was not found.');
        }
        $payload = array_merge($current, $payload);
        $payload['allowed_location_types'] = $this->decodeArray($current['allowed_location_types'] ?? null);
        return $this->saveProfile($context, $payload);
    }

    public function createRecommendedProfiles(array $context): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $definitions = array(
            array('GENERAL-SHELF','General Shelf Storage','Flexible dry storage for ordinary stockable items.','flexible','bin',array('bin','shelf','rack','pallet_position','bulk_zone'),0,0,0,0,0,1),
            array('DRY-PACKAGING','Dry Packaging Storage','Dry, clean storage for packaging boxes and non-sensitive packaging materials.','restricted','shelf',array('shelf','bin','rack','pallet_position','bulk_zone'),0,0,0,0,0,1),
            array('SMALL-BIN','Small Bin Storage','Controlled small-bin storage for compact parts and consumables.','restricted','bin',array('bin','shelf'),0,0,0,0,0,1),
            array('BULK-FLOOR','Bulk / Floor Storage','Bulk or floor-position storage for large nested containers and oversized stock.','bulk','bulk_zone',array('bulk_zone','floor_position','pallet_position'),0,0,0,1,0,1),
            array('PALLET','Pallet Storage','Pallet-position storage for palletised handling units.','pallet','pallet_position',array('pallet_position'),0,0,0,0,1,1),
            array('SECURE-HIGH-VALUE','Secure High-Value Storage','Restricted secure-cage storage for high-value finished goods.','restricted','secure_cage',array('secure_cage'),1,0,0,0,0,1),
            array('ESD-ELECTRONICS','ESD-Safe Electronics','Controlled small-bin or secure storage for electronic components. Physical ESD controls must be verified at the location.','restricted','bin',array('bin','shelf','secure_cage'),0,0,0,0,0,1),
            array('BATTERY-CONTROLLED','Battery-Controlled Storage','Controlled storage template for batteries. Final safety requirements require business and EHS confirmation.','restricted','secure_cage',array('secure_cage','shelf'),1,0,1,0,0,0),
            array('HAZARDOUS-CONTROLLED','Hazardous / Controlled Storage','Hazardous-capable storage for confirmed controlled materials.','restricted','secure_cage',array('secure_cage','bulk_zone'),1,0,1,0,0,0),
            array('COLD-STORAGE','Cold Storage','Temperature-controlled storage for items with confirmed cold-chain requirements.','restricted','cold_storage',array('cold_storage'),0,1,0,0,0,1),
        );

        $created = 0;
        $existing = 0;
        foreach ($definitions as $definition) {
            $row = $this->fetchOne(
                'SELECT id FROM inventory_storage_profile_masters WHERE brand_id = ? AND profile_code = ? LIMIT 1',
                array($brandId, $definition[0])
            );
            if (!empty($row)) {
                $existing++;
                continue;
            }
            $id = $this->insertRow('inventory_storage_profile_masters', array(
                'brand_id' => $brandId,
                'profile_code' => $definition[0],
                'profile_name' => $definition[1],
                'description' => $definition[2],
                'storage_mode' => $definition[3],
                'preferred_location_type' => $definition[4],
                'allowed_location_types' => json_encode($definition[5]),
                'requires_secure_storage' => $definition[6],
                'requires_cold_storage' => $definition[7],
                'requires_hazardous_storage' => $definition[8],
                'requires_floor_space' => $definition[9],
                'requires_pallet' => $definition[10],
                'stackable' => $definition[11],
                'status' => 'draft',
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $this->now(),
            ));
            if ($id > 0) {
                $created++;
            }
        }
        return array('created' => $created, 'already_present' => $existing, 'status' => 'draft');
    }

    public function listAssignments(array $context, array $filters = array()): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $scopeType = trim((string) ($filters['scope_type'] ?? ''));
        $state = trim((string) ($filters['assignment_state'] ?? ''));
        $status = trim((string) ($filters['status'] ?? 'active'));

        $where = array('a.brand_id = ?');
        $params = array($brandId);
        if ($status !== '' && in_array($status, self::ASSIGNMENT_STATUSES, true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($scopeType !== '' && in_array($scopeType, self::SCOPE_TYPES, true)) {
            $where[] = 'a.scope_type = ?';
            $params[] = $scopeType;
        }
        if ($state !== '' && in_array($state, self::ASSIGNMENT_STATES, true)) {
            $where[] = 'a.assignment_state = ?';
            $params[] = $state;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(p.profile_code LIKE ? OR p.profile_name LIKE ? OR c.category_name LIKE ? OR t.template_name LIKE ? OR f.family_name LIKE ? OR i.item_name LIKE ? OR i.sku LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $rows = $this->fetchAll(
            "SELECT a.*, p.profile_code, p.profile_name, p.storage_mode, p.status AS profile_status,
                    c.category_code, c.category_name,
                    t.template_code, t.template_name,
                    f.family_code, f.family_name,
                    i.item_code, i.sku, i.item_name
             FROM inventory_storage_profile_assignments a
             INNER JOIN inventory_storage_profile_masters p ON p.brand_id = a.brand_id AND p.id = a.profile_id
             LEFT JOIN inventory_categories c ON a.scope_type = 'category' AND c.brand_id = a.brand_id AND c.id = a.scope_id
             LEFT JOIN inventory_item_templates t ON a.scope_type = 'template' AND t.brand_id = a.brand_id AND t.id = a.scope_id
             LEFT JOIN inventory_product_families f ON a.scope_type = 'family' AND f.brand_id = a.brand_id AND f.id = a.scope_id
             LEFT JOIN inventory_items i ON a.scope_type = 'item' AND i.brand_id = a.brand_id AND i.id = a.scope_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY a.status = 'active' DESC, a.assignment_state = 'confirmed' DESC,
                      FIELD(a.scope_type, 'item','family','template','category','company'), a.id DESC
             LIMIT 250",
            $params
        );
        foreach ($rows as &$row) {
            $row['scope_label'] = $this->scopeLabelFromRow($row);
            $row['affected_item_count'] = $this->countScopeItems(
                $brandId,
                (string) $row['scope_type'],
                (int) $row['scope_id'],
                !empty($row['include_descendants'])
            );
        }
        unset($row);
        return array('rows' => $rows, 'count' => count($rows));
    }

    public function previewAssignment(array $context, array $payload): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $profileId = (int) ($payload['profile_id'] ?? 0);
        $scopeType = strtolower(trim((string) ($payload['scope_type'] ?? '')));
        $scopeId = $scopeType === 'company' ? 0 : (int) ($payload['scope_id'] ?? 0);
        $includeDescendants = $scopeType === 'category' && !empty($payload['include_descendants']);

        $profile = $this->validateAssignmentTarget($brandId, $profileId, $scopeType, $scopeId);
        $scope = $this->scopeDefinition($brandId, $scopeType, $scopeId);
        list($whereSql, $params) = $this->scopeItemFilter($brandId, $scopeType, $scopeId, $includeDescendants);

        $summary = $this->fetchOne(
            "SELECT COUNT(*) AS total_items,
                    SUM(EXISTS(SELECT 1 FROM inventory_item_storage_profiles isp WHERE isp.brand_id = i.brand_id AND isp.item_id = i.id AND isp.status = 'active')) AS item_override_count,
                    SUM(CASE WHEN g.storage_profile_status = 'unassigned' THEN 1 ELSE 0 END) AS currently_unassigned_count,
                    SUM(CASE WHEN g.storage_profile_status = 'inherited' THEN 1 ELSE 0 END) AS currently_inherited_count
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             WHERE {$whereSql}",
            $params
        );
        foreach ($summary as $key => $value) {
            $summary[$key] = (int) $value;
        }
        $summary['eligible_without_item_override'] = max(0, $summary['total_items'] - $summary['item_override_count']);

        $existing = $this->fetchOne(
            'SELECT a.*, p.profile_code, p.profile_name FROM inventory_storage_profile_assignments a INNER JOIN inventory_storage_profile_masters p ON p.brand_id = a.brand_id AND p.id = a.profile_id WHERE a.brand_id = ? AND a.scope_type = ? AND a.scope_id = ? LIMIT 1',
            array($brandId, $scopeType, $scopeId)
        );
        $sample = $this->fetchAll(
            "SELECT i.id AS item_id, i.item_code, i.sku, i.item_name, g.storage_profile_status
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             WHERE {$whereSql}
             ORDER BY i.item_name ASC LIMIT 8",
            $params
        );

        return array(
            'profile' => $profile,
            'scope' => array(
                'type' => $scopeType,
                'id' => $scopeId,
                'label' => $scope['label'],
                'include_descendants' => $includeDescendants ? 1 : 0,
            ),
            'summary' => $summary,
            'existing_assignment' => $existing,
            'sample_items' => $sample,
            'notice' => 'Item overrides and more-specific assignments continue to take precedence over this assignment.',
        );
    }

    public function assignmentRequiresConfirmationPermission(array $context, array $payload): bool
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        if (strtolower(trim((string) ($payload['assignment_state'] ?? ''))) === 'confirmed') {
            return true;
        }
        $id = (int) ($payload['id'] ?? 0);
        if ($id > 0) {
            $row = $this->fetchOne(
                'SELECT assignment_state FROM inventory_storage_profile_assignments WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, $id)
            );
            return (string) ($row['assignment_state'] ?? '') === 'confirmed';
        }
        $scopeType = strtolower(trim((string) ($payload['scope_type'] ?? '')));
        $scopeId = $scopeType === 'company' ? 0 : (int) ($payload['scope_id'] ?? 0);
        if (!in_array($scopeType, self::SCOPE_TYPES, true)) {
            return false;
        }
        $row = $this->fetchOne(
            'SELECT assignment_state FROM inventory_storage_profile_assignments WHERE brand_id = ? AND scope_type = ? AND scope_id = ? LIMIT 1',
            array($brandId, $scopeType, $scopeId)
        );
        return (string) ($row['assignment_state'] ?? '') === 'confirmed';
    }

    public function saveAssignment(array $context, array $payload): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $profileId = (int) ($payload['profile_id'] ?? 0);
        $scopeType = strtolower(trim((string) ($payload['scope_type'] ?? '')));
        $scopeId = $scopeType === 'company' ? 0 : (int) ($payload['scope_id'] ?? 0);
        $state = strtolower(trim((string) ($payload['assignment_state'] ?? 'provisional')));
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        $includeDescendants = $scopeType === 'category' && !empty($payload['include_descendants']) ? 1 : 0;
        $effectiveFrom = $this->nullableDate($payload['effective_from'] ?? null);
        $effectiveTo = $this->nullableDate($payload['effective_to'] ?? null);

        $this->validateAssignmentTarget($brandId, $profileId, $scopeType, $scopeId);
        if (!in_array($state, self::ASSIGNMENT_STATES, true)) {
            throw new InvalidArgumentException('Assignment state is invalid.');
        }
        if (!in_array($status, self::ASSIGNMENT_STATUSES, true)) {
            throw new InvalidArgumentException('Assignment status is invalid.');
        }
        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new InvalidArgumentException('Effective-to date cannot be earlier than effective-from date.');
        }

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_storage_profile_assignments WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
            if (empty($old)) {
                throw new InvalidArgumentException('Storage-profile assignment was not found.');
            }
        } else {
            $old = $this->fetchOne(
                'SELECT * FROM inventory_storage_profile_assignments WHERE brand_id = ? AND scope_type = ? AND scope_id = ? LIMIT 1',
                array($brandId, $scopeType, $scopeId)
            );
            if (!empty($old)) {
                $id = (int) $old['id'];
            }
        }

        $scopeConflict = $this->fetchOne(
            'SELECT id FROM inventory_storage_profile_assignments WHERE brand_id = ? AND scope_type = ? AND scope_id = ? AND id <> ? LIMIT 1',
            array($brandId, $scopeType, $scopeId, $id)
        );
        if (!empty($scopeConflict)) {
            throw new InvalidArgumentException('This scope already has a storage-profile assignment. Edit the existing assignment instead.');
        }

        $data = array(
            'brand_id' => $brandId,
            'profile_id' => $profileId,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'priority' => max(0, min(1000, (int) ($payload['priority'] ?? 100))),
            'include_descendants' => $includeDescendants,
            'assignment_state' => $state,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => $status,
            'notes' => trim((string) ($payload['notes'] ?? '')) ?: null,
            'confirmed_by_user_id' => $state === 'confirmed' && $userId > 0 ? $userId : null,
            'confirmed_at' => $state === 'confirmed' ? $this->now() : null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        $this->beginTransaction();
        try {
            if ($id > 0) {
                $this->updateRows('inventory_storage_profile_assignments', $data, array('brand_id' => $brandId, 'id' => $id));
                $savedId = $id;
            } else {
                $data['created_by_user_id'] = $userId > 0 ? $userId : null;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_storage_profile_assignments', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to save storage-profile assignment.');
                }
            }
            $this->syncCompanyDefaultFlag($brandId);
            $affected = $this->refreshGovernance($brandId);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        $new = $this->fetchOne(
            'SELECT a.*, p.profile_code, p.profile_name FROM inventory_storage_profile_assignments a INNER JOIN inventory_storage_profile_masters p ON p.brand_id = a.brand_id AND p.id = a.profile_id WHERE a.brand_id = ? AND a.id = ? LIMIT 1',
            array($brandId, $savedId)
        );
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0) ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.storage_profile.assignment.saved',
            'record_table' => 'inventory_storage_profile_assignments',
            'record_id' => $savedId,
            'old_data' => $old,
            'new_data' => $new,
        ));
        $new['governance_rows_affected'] = $affected;
        return $new;
    }

    public function toggleAssignment(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $id = (int) ($payload['id'] ?? 0);
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        if ($id <= 0 || !in_array($status, self::ASSIGNMENT_STATUSES, true)) {
            throw new InvalidArgumentException('Assignment and valid status are required.');
        }
        $row = $this->fetchOne('SELECT * FROM inventory_storage_profile_assignments WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
        if (empty($row)) {
            throw new InvalidArgumentException('Storage-profile assignment was not found.');
        }
        $this->updateRows('inventory_storage_profile_assignments', array(
            'status' => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $id));
        $this->syncCompanyDefaultFlag($brandId);
        $this->refreshGovernance($brandId);
        return $this->fetchOne('SELECT * FROM inventory_storage_profile_assignments WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $id));
    }

    public function resolveForBrandItem(string $brandId, int $itemId, bool $confirmedOnly = false): array
    {
        $this->assertSchema();
        if ($this->brandMissing($brandId) || $itemId <= 0) {
            return array();
        }
        return $this->resolveEffectiveProfile($brandId, $itemId, $confirmedOnly);
    }

    public function refreshStorageGovernanceForBrand(string $brandId): int
    {
        $this->assertSchema();
        if ($this->brandMissing($brandId)) {
            return 0;
        }
        return $this->refreshGovernance($brandId);
    }

    public function coverage(array $context, array $filters = array()): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $storageStatus = trim((string) ($filters['storage_profile_status'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(1, min(100, (int) ($filters['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = array('i.brand_id = ?', "i.status = 'active'", 'i.is_stockable = 1');
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($storageStatus !== '' && in_array($storageStatus, array('unassigned','inherited','item_override','review_required'), true)) {
            $where[] = 'g.storage_profile_status = ?';
            $params[] = $storageStatus;
        }
        $whereSql = implode(' AND ', $where);
        $total = $this->fetchOne(
            "SELECT COUNT(*) AS count FROM inventory_items i LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id WHERE {$whereSql}",
            $params
        );
        $rows = $this->fetchAll(
            "SELECT i.id AS item_id, i.item_code, i.sku, i.item_name, i.item_type,
                    i.category_id, i.template_id, i.product_family_id,
                    c.category_name, t.template_name, f.family_name,
                    g.storage_profile_status, g.review_state
             FROM inventory_items i
             LEFT JOIN inventory_item_governance g ON g.brand_id = i.brand_id AND g.item_id = i.id
             LEFT JOIN inventory_categories c ON c.brand_id = i.brand_id AND c.id = i.category_id
             LEFT JOIN inventory_item_templates t ON t.brand_id = i.brand_id AND t.id = i.template_id
             LEFT JOIN inventory_product_families f ON f.brand_id = i.brand_id AND f.id = i.product_family_id
             WHERE {$whereSql}
             ORDER BY i.item_name ASC LIMIT ? OFFSET ?",
            array_merge($params, array($limit, $offset))
        );
        foreach ($rows as &$row) {
            $effective = $this->resolveEffectiveProfile($brandId, (int) $row['item_id']);
            $operational = $this->resolveEffectiveProfile($brandId, (int) $row['item_id'], true);
            $row['effective_profile_id'] = (int) ($effective['profile_id'] ?? 0) ?: null;
            $row['effective_profile_code'] = (string) ($effective['profile_code'] ?? '');
            $row['effective_profile_name'] = (string) ($effective['profile_name'] ?? '');
            $row['effective_profile_source'] = (string) ($effective['profile_source'] ?? '');
            $row['effective_profile_source_id'] = (int) ($effective['profile_source_id'] ?? 0) ?: null;
            $row['assignment_state'] = (string) ($effective['assignment_state'] ?? '');
            $row['operational_profile_id'] = (int) ($operational['profile_id'] ?? 0) ?: null;
            $row['operational_profile_code'] = (string) ($operational['profile_code'] ?? '');
            $row['operational_profile_name'] = (string) ($operational['profile_name'] ?? '');
            $row['operational_profile_source'] = (string) ($operational['profile_source'] ?? '');
            $row['storage_mode'] = (string) ($effective['storage_mode'] ?? 'flexible');
            $row['preferred_location_type'] = (string) ($effective['preferred_location_type'] ?? '');
            $row['allowed_location_types'] = $this->decodeArray($effective['allowed_location_types'] ?? null);
            $row['requires_secure_storage'] = (int) ($effective['requires_secure_storage'] ?? 0);
            $row['requires_cold_storage'] = (int) ($effective['requires_cold_storage'] ?? 0);
            $row['requires_hazardous_storage'] = (int) ($effective['requires_hazardous_storage'] ?? 0);
            $row['requires_floor_space'] = (int) ($effective['requires_floor_space'] ?? 0);
            $row['requires_pallet'] = (int) ($effective['requires_pallet'] ?? 0);
            $row['stackable'] = array_key_exists('stackable', $effective) ? (int) $effective['stackable'] : 1;
            $row['maximum_stack_height'] = $effective['maximum_stack_height'] ?? null;
            $row['unit_weight'] = $effective['unit_weight'] ?? ($effective['default_unit_weight_kg'] ?? null);
            $row['unit_volume'] = $effective['unit_volume'] ?? ($effective['default_unit_volume_m3'] ?? null);
            $row['lot_separation_required'] = (int) ($effective['lot_separation_required'] ?? 0);
            $row['serial_separation_required'] = (int) ($effective['serial_separation_required'] ?? 0);
        }
        unset($row);

        return array(
            'rows' => $rows,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => (int) ($total['count'] ?? 0),
                'pages' => max(1, (int) ceil(((int) ($total['count'] ?? 0)) / $limit)),
            ),
        );
    }

    public function saveItemOverride(array $context, array $payload): array
    {
        $this->assertSchema();
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $item = $this->fetchOne(
            "SELECT id, item_code, sku, item_name FROM inventory_items WHERE brand_id = ? AND id = ? AND status = 'active' AND is_stockable = 1 LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new InvalidArgumentException('Active stockable item is required.');
        }
        $mode = strtolower(trim((string) ($payload['storage_mode'] ?? 'flexible')));
        $preferredType = strtolower(trim((string) ($payload['preferred_location_type'] ?? '')));
        $allowed = $this->normaliseTypes($payload['allowed_location_types'] ?? array());
        if (!in_array($mode, self::STORAGE_MODES, true)) {
            throw new InvalidArgumentException('Storage mode is invalid.');
        }
        if ($preferredType !== '' && !in_array($preferredType, self::LOCATION_TYPES, true)) {
            throw new InvalidArgumentException('Preferred location type is invalid.');
        }
        if ($mode === 'restricted' && empty($allowed)) {
            throw new InvalidArgumentException('Restricted item overrides require allowed location types.');
        }
        $data = array(
            'storage_mode' => $mode,
            'preferred_location_type' => $preferredType !== '' ? $preferredType : null,
            'allowed_location_types' => !empty($allowed) ? json_encode(array_values($allowed)) : null,
            'preferred_zone_id' => null,
            'requires_secure_storage' => !empty($payload['requires_secure_storage']) ? 1 : 0,
            'requires_cold_storage' => !empty($payload['requires_cold_storage']) ? 1 : 0,
            'requires_hazardous_storage' => !empty($payload['requires_hazardous_storage']) ? 1 : 0,
            'requires_floor_space' => !empty($payload['requires_floor_space']) ? 1 : 0,
            'requires_pallet' => !empty($payload['requires_pallet']) ? 1 : 0,
            'stackable' => array_key_exists('stackable', $payload) ? (!empty($payload['stackable']) ? 1 : 0) : 1,
            'maximum_stack_height' => $this->nullableNumber($payload['maximum_stack_height'] ?? null),
            'unit_weight' => $this->nullableNumber($payload['unit_weight'] ?? null),
            'unit_volume' => $this->nullableNumber($payload['unit_volume'] ?? null),
            'lot_separation_required' => !empty($payload['lot_separation_required']) ? 1 : 0,
            'serial_separation_required' => !empty($payload['serial_separation_required']) ? 1 : 0,
            'status' => 'active',
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );
        $existing = $this->fetchOne('SELECT * FROM inventory_item_storage_profiles WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $itemId));
        if (!empty($existing)) {
            $this->updateRows('inventory_item_storage_profiles', $data, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
            $id = (int) $existing['id'];
        } else {
            $data['brand_id'] = $brandId;
            $data['item_id'] = $itemId;
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $id = $this->insertRow('inventory_item_storage_profiles', $data);
            if ($id <= 0) {
                throw new RuntimeException('Unable to save item storage override.');
            }
        }
        $this->refreshGovernance($brandId);
        return array('id' => $id, 'item' => $item, 'effective_profile' => $this->resolveEffectiveProfile($brandId, $itemId));
    }

    public function clearItemOverride(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $itemId = (int) ($payload['item_id'] ?? 0);
        if ($itemId <= 0) {
            throw new InvalidArgumentException('Item is required.');
        }
        $row = $this->fetchOne('SELECT id FROM inventory_item_storage_profiles WHERE brand_id = ? AND item_id = ? AND status = \'active\' LIMIT 1', array($brandId, $itemId));
        if (empty($row)) {
            return array('item_id' => $itemId, 'cleared' => 0, 'effective_profile' => $this->resolveEffectiveProfile($brandId, $itemId));
        }
        $this->updateRows('inventory_item_storage_profiles', array(
            'status' => 'archived',
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => (int) $row['id']));
        $this->refreshGovernance($brandId);
        return array('item_id' => $itemId, 'cleared' => 1, 'effective_profile' => $this->resolveEffectiveProfile($brandId, $itemId));
    }

    protected function validateAssignmentTarget(string $brandId, int $profileId, string $scopeType, int $scopeId): array
    {
        if ($profileId <= 0) {
            throw new InvalidArgumentException('Storage profile is required.');
        }
        if (!in_array($scopeType, self::SCOPE_TYPES, true)) {
            throw new InvalidArgumentException('Assignment scope is invalid.');
        }
        if ($scopeType !== 'company' && $scopeId <= 0) {
            throw new InvalidArgumentException('Assignment scope record is required.');
        }
        $profile = $this->fetchOne(
            "SELECT * FROM inventory_storage_profile_masters WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $profileId)
        );
        if (empty($profile)) {
            throw new InvalidArgumentException('Only an active storage profile can be assigned.');
        }
        $this->scopeDefinition($brandId, $scopeType, $scopeId);
        return $profile;
    }

    protected function scopeDefinition(string $brandId, string $scopeType, int $scopeId): array
    {
        if ($scopeType === 'company') {
            return array('id' => 0, 'label' => 'Company default');
        }
        $definitions = array(
            'category' => array('inventory_categories','category_name','category_code'),
            'template' => array('inventory_item_templates','template_name','template_code'),
            'family' => array('inventory_product_families','family_name','family_code'),
            'item' => array('inventory_items','item_name','sku'),
        );
        if (!isset($definitions[$scopeType])) {
            throw new InvalidArgumentException('Assignment scope is invalid.');
        }
        $definition = $definitions[$scopeType];
        $row = $this->fetchOne(
            "SELECT id, {$definition[1]} AS name, {$definition[2]} AS code FROM {$definition[0]} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $scopeId)
        );
        if (empty($row)) {
            throw new InvalidArgumentException(ucfirst($scopeType) . ' scope record was not found.');
        }
        return array('id' => $scopeId, 'label' => (string) $row['name'] . ((string) ($row['code'] ?? '') !== '' ? ' · ' . (string) $row['code'] : ''));
    }

    protected function scopeLabelFromRow(array $row): string
    {
        switch ((string) ($row['scope_type'] ?? '')) {
            case 'company': return 'Company default';
            case 'category': return (string) ($row['category_name'] ?? 'Category') . ((string) ($row['category_code'] ?? '') !== '' ? ' · ' . (string) $row['category_code'] : '');
            case 'template': return (string) ($row['template_name'] ?? 'Template') . ((string) ($row['template_code'] ?? '') !== '' ? ' · ' . (string) $row['template_code'] : '');
            case 'family': return (string) ($row['family_name'] ?? 'Family') . ((string) ($row['family_code'] ?? '') !== '' ? ' · ' . (string) $row['family_code'] : '');
            case 'item': return (string) ($row['item_name'] ?? 'Item') . ((string) ($row['sku'] ?? '') !== '' ? ' · ' . (string) $row['sku'] : '');
        }
        return 'Unknown scope';
    }

    protected function scopeItemFilter(string $brandId, string $scopeType, int $scopeId, bool $includeDescendants): array
    {
        $base = "i.brand_id = ? AND i.status = 'active' AND i.is_stockable = 1";
        $params = array($brandId);
        if ($scopeType === 'company') {
            return array($base, $params);
        }
        if ($scopeType === 'item') {
            return array($base . ' AND i.id = ?', array($brandId, $scopeId));
        }
        if ($scopeType === 'family') {
            return array($base . ' AND i.product_family_id = ?', array($brandId, $scopeId));
        }
        if ($scopeType === 'template') {
            return array($base . ' AND i.template_id = ?', array($brandId, $scopeId));
        }
        if ($scopeType === 'category') {
            if (!$includeDescendants) {
                return array($base . ' AND i.category_id = ?', array($brandId, $scopeId));
            }
            $categoryIds = $this->categoryDescendantIds($brandId, $scopeId);
            if (empty($categoryIds)) {
                $categoryIds = array($scopeId);
            }
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            return array($base . " AND i.category_id IN ({$placeholders})", array_merge(array($brandId), $categoryIds));
        }
        throw new InvalidArgumentException('Assignment scope is invalid.');
    }


    protected function categoryDescendantIds(string $brandId, int $categoryId): array
    {
        $rows = $this->fetchAll(
            'SELECT id, parent_id FROM inventory_categories WHERE brand_id = ?',
            array($brandId)
        );
        $children = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $parentId = (int) ($row['parent_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if (!isset($children[$parentId])) {
                $children[$parentId] = array();
            }
            $children[$parentId][] = $id;
        }

        $ids = array();
        $queue = array($categoryId);
        $visited = array();
        while (!empty($queue)) {
            $id = (int) array_shift($queue);
            if ($id <= 0 || isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            $ids[] = $id;
            foreach ($children[$id] ?? array() as $childId) {
                if (!isset($visited[$childId])) {
                    $queue[] = $childId;
                }
            }
        }
        return $ids;
    }

    protected function countScopeItems(string $brandId, string $scopeType, int $scopeId, bool $includeDescendants): int
    {
        list($whereSql, $params) = $this->scopeItemFilter($brandId, $scopeType, $scopeId, $includeDescendants);
        $row = $this->fetchOne("SELECT COUNT(*) AS count FROM inventory_items i WHERE {$whereSql}", $params);
        return (int) ($row['count'] ?? 0);
    }

    protected function resolveEffectiveProfile(string $brandId, int $itemId, bool $confirmedOnly = false): array
    {
        $override = $this->fetchOne(
            "SELECT *, id AS profile_id FROM inventory_item_storage_profiles
             WHERE brand_id = ? AND item_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1",
            array($brandId, $itemId)
        );
        if (!empty($override)) {
            $override['profile_source'] = 'item_override';
            $override['profile_source_id'] = $itemId;
            $override['profile_code'] = 'ITEM-OVERRIDE';
            $override['profile_name'] = 'Item-specific override';
            $override['assignment_state'] = 'confirmed';
            return $override;
        }
        $item = $this->fetchOne(
            'SELECT id, category_id, template_id, product_family_id FROM inventory_items WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $itemId)
        );
        if (empty($item)) {
            return array();
        }

        $candidates = array(
            array('item', $itemId),
            array('family', (int) ($item['product_family_id'] ?? 0)),
            array('template', (int) ($item['template_id'] ?? 0)),
        );
        foreach ($candidates as $candidate) {
            if ($candidate[1] <= 0) {
                continue;
            }
            $profile = $this->findAssignmentProfile($brandId, $candidate[0], $candidate[1], $confirmedOnly);
            if (!empty($profile)) {
                return $profile;
            }
        }

        $categoryId = (int) ($item['category_id'] ?? 0);
        if ($categoryId > 0) {
            $categoryRows = $this->fetchAll(
                'SELECT id, parent_id FROM inventory_categories WHERE brand_id = ?',
                array($brandId)
            );
            $parents = array();
            foreach ($categoryRows as $categoryRow) {
                $parents[(int) ($categoryRow['id'] ?? 0)] = (int) ($categoryRow['parent_id'] ?? 0);
            }

            $depth = 0;
            $visited = array();
            while ($categoryId > 0 && !isset($visited[$categoryId])) {
                $visited[$categoryId] = true;
                $categoryProfile = $this->findAssignmentProfile($brandId, 'category', $categoryId, $confirmedOnly);
                if (!empty($categoryProfile) && ($depth === 0 || (int) ($categoryProfile['include_descendants'] ?? 0) === 1)) {
                    $categoryProfile['category_depth'] = $depth;
                    return $categoryProfile;
                }
                $categoryId = (int) ($parents[$categoryId] ?? 0);
                $depth++;
            }
        }

        return $this->findAssignmentProfile($brandId, 'company', 0, $confirmedOnly);
    }

    protected function findAssignmentProfile(string $brandId, string $scopeType, int $scopeId, bool $confirmedOnly = false): array
    {
        $stateSql = $confirmedOnly ? " AND a.assignment_state = 'confirmed'" : '';
        return $this->fetchOne(
            "SELECT p.*, p.id AS profile_id, a.scope_type AS profile_source,
                    a.scope_id AS profile_source_id, a.priority AS assignment_priority,
                    a.assignment_state, a.include_descendants
             FROM inventory_storage_profile_assignments a
             INNER JOIN inventory_storage_profile_masters p ON p.brand_id = a.brand_id AND p.id = a.profile_id
             WHERE a.brand_id = ? AND a.scope_type = ? AND a.scope_id = ?
               AND a.status = 'active' AND p.status = 'active'" . $stateSql . "
               AND (a.effective_from IS NULL OR a.effective_from <= CURRENT_DATE())
               AND (a.effective_to IS NULL OR a.effective_to >= CURRENT_DATE())
             ORDER BY a.priority DESC, a.id DESC LIMIT 1",
            array($brandId, $scopeType, $scopeId)
        );
    }

    protected function refreshGovernance(string $brandId): int
    {
        $this->ensureGovernanceRows($brandId);

        $items = $this->fetchAll(
            "SELECT id, category_id, template_id, product_family_id, status, is_stockable
             FROM inventory_items WHERE brand_id = ?",
            array($brandId)
        );
        $overrideRows = $this->fetchAll(
            "SELECT item_id FROM inventory_item_storage_profiles
             WHERE brand_id = ? AND status = 'active'",
            array($brandId)
        );
        $assignmentRows = $this->fetchAll(
            "SELECT a.id, a.scope_type, a.scope_id, a.priority, a.include_descendants, a.assignment_state
             FROM inventory_storage_profile_assignments a
             INNER JOIN inventory_storage_profile_masters p
               ON p.brand_id = a.brand_id AND p.id = a.profile_id AND p.status = 'active'
             WHERE a.brand_id = ? AND a.status = 'active'
               AND (a.effective_from IS NULL OR a.effective_from <= CURRENT_DATE())
               AND (a.effective_to IS NULL OR a.effective_to >= CURRENT_DATE())
             ORDER BY FIELD(a.scope_type, 'item', 'family', 'template', 'category', 'company'),
                      a.scope_id ASC, a.priority DESC, a.id DESC",
            array($brandId)
        );
        $categoryRows = $this->fetchAll(
            'SELECT id, parent_id FROM inventory_categories WHERE brand_id = ?',
            array($brandId)
        );

        $overrides = array();
        foreach ($overrideRows as $row) {
            $overrides[(int) ($row['item_id'] ?? 0)] = true;
        }

        $assignments = array(
            'item' => array(),
            'family' => array(),
            'template' => array(),
            'category' => array(),
            'company' => array(),
        );
        foreach ($assignmentRows as $row) {
            $scopeType = (string) ($row['scope_type'] ?? '');
            $scopeId = (int) ($row['scope_id'] ?? 0);
            if (!isset($assignments[$scopeType]) || isset($assignments[$scopeType][$scopeId])) {
                continue;
            }
            $assignments[$scopeType][$scopeId] = array(
                'assignment_state' => (string) ($row['assignment_state'] ?? 'provisional'),
                'include_descendants' => (int) ($row['include_descendants'] ?? 0),
            );
        }

        $categoryParents = array();
        foreach ($categoryRows as $row) {
            $categoryParents[(int) ($row['id'] ?? 0)] = (int) ($row['parent_id'] ?? 0);
        }

        $statusItems = array(
            'unassigned' => array(),
            'inherited' => array(),
            'review_required' => array(),
            'item_override' => array(),
        );

        foreach ($items as $item) {
            $itemId = (int) ($item['id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            if (isset($overrides[$itemId])) {
                $statusItems['item_override'][] = $itemId;
                continue;
            }
            if ((string) ($item['status'] ?? '') !== 'active' || (int) ($item['is_stockable'] ?? 0) !== 1) {
                $statusItems['unassigned'][] = $itemId;
                continue;
            }

            $assignment = $assignments['item'][$itemId] ?? null;
            if ($assignment === null) {
                $familyId = (int) ($item['product_family_id'] ?? 0);
                $assignment = $familyId > 0 ? ($assignments['family'][$familyId] ?? null) : null;
            }
            if ($assignment === null) {
                $templateId = (int) ($item['template_id'] ?? 0);
                $assignment = $templateId > 0 ? ($assignments['template'][$templateId] ?? null) : null;
            }
            if ($assignment === null) {
                $categoryId = (int) ($item['category_id'] ?? 0);
                $depth = 0;
                $visited = array();
                while ($categoryId > 0 && !isset($visited[$categoryId])) {
                    $visited[$categoryId] = true;
                    if (isset($assignments['category'][$categoryId])) {
                        $candidate = $assignments['category'][$categoryId];
                        if ($depth === 0 || (int) ($candidate['include_descendants'] ?? 0) === 1) {
                            $assignment = $candidate;
                            break;
                        }
                    }
                    $categoryId = (int) ($categoryParents[$categoryId] ?? 0);
                    $depth++;
                }
            }
            if ($assignment === null) {
                $assignment = $assignments['company'][0] ?? null;
            }

            if ($assignment === null) {
                $statusItems['unassigned'][] = $itemId;
            } elseif ((string) ($assignment['assignment_state'] ?? '') === 'confirmed') {
                $statusItems['inherited'][] = $itemId;
            } else {
                $statusItems['review_required'][] = $itemId;
            }
        }

        $affected = 0;
        foreach ($statusItems as $status => $itemIds) {
            foreach (array_chunk($itemIds, 500) as $chunk) {
                if (empty($chunk)) {
                    continue;
                }
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $params = array_merge(array($status, $brandId), $chunk);
                $affected += max(0, $this->executeAffectingStatement(
                    "UPDATE inventory_item_governance
                     SET storage_profile_status = ?, updated_at = NOW()
                     WHERE brand_id = ? AND item_id IN ({$placeholders})",
                    $params
                ));
            }
        }
        return $affected;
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
                    'Automatically created by Inventory storage-profile governance.',
                    NOW()
             FROM inventory_items i
             WHERE i.brand_id = ?",
            array($brandId)
        );
    }

    protected function syncCompanyDefaultFlag(string $brandId): void
    {
        $this->executeStatement('UPDATE inventory_storage_profile_masters SET is_company_default = 0 WHERE brand_id = ?', array($brandId));
        $this->executeStatement(
            "UPDATE inventory_storage_profile_masters p
             INNER JOIN inventory_storage_profile_assignments a ON a.brand_id = p.brand_id AND a.profile_id = p.id
             SET p.is_company_default = 1
             WHERE p.brand_id = ? AND a.scope_type = 'company' AND a.scope_id = 0 AND a.status = 'active' AND a.assignment_state = 'confirmed'",
            array($brandId)
        );
    }

    protected function assertSchema(): void
    {
        $required = array('inventory_storage_profile_masters','inventory_storage_profile_assignments','inventory_item_governance');
        $rows = $this->fetchAll(
            "SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('inventory_storage_profile_masters','inventory_storage_profile_assignments','inventory_item_governance')"
        );
        if (count($rows) !== count($required)) {
            throw new RuntimeException('Inventory Phase 1 foundation is not installed.');
        }
        $columns = $this->fetchAll(
            "SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'inventory_storage_profile_assignments' AND column_name IN ('include_descendants','assignment_state','confirmed_by_user_id','confirmed_at')"
        );
        if (count($columns) !== 4) {
            throw new RuntimeException('Inventory Storage Profiles Phase 2 database patch is not installed.');
        }
    }

    protected function normaliseTypes($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $value, -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($value)) {
            return array();
        }
        $types = array();
        foreach ($value as $type) {
            $type = strtolower(trim((string) $type));
            if (in_array($type, self::LOCATION_TYPES, true)) {
                $types[$type] = true;
            }
        }
        return array_keys($types);
    }

    protected function decodeArray($value): array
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

    protected function nullableNumber($value)
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (!is_numeric($value) || (float) $value < 0) {
            throw new InvalidArgumentException('Numeric storage values must be zero or greater.');
        }
        return (float) $value;
    }

    protected function nullableDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Effective dates must use YYYY-MM-DD.');
        }
        return $value;
    }
}

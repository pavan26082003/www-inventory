<?php

namespace App\Models\Inventory;

use Config\ERP_Database;
use RuntimeException;

/**
 * InventoryManufacturingIntegrationModel
 *
 * Inventory-owned boundary for a future Manufacturing module.
 *
 * Important:
 * - Inventory remains the stock authority.
 * - This model records handoff/callback state only.
 * - It does not post material issues, consumption, returns, scrap, or
 *   finished-goods receipts. Those require explicit Inventory services.
 * - The existing MIR request key and schema remain unchanged.
 *
 * PHP 7.4.33 compatible.
 */
class InventoryManufacturingIntegrationModel extends InventoryBaseModel
{
    /** @var \mysqli */
    protected $erpDb;

    protected const HANDOFF_SCHEMA_VERSION = 'inventory_manufacturing_requirement_v1';
    protected const CALLBACK_SCHEMA_VERSION = 'manufacturing_inventory_callback_v1';

    public function __construct(?\mysqli $connection = null, ?\mysqli $erpConnection = null)
    {
        parent::__construct($connection);
        $this->erpDb = $erpConnection ?: ERP_Database::connect();

        $this->inventoryTables['manufacturing_integration_settings'] = 'inventory_manufacturing_integration_settings';
        $this->inventoryTables['manufacturing_integration_links'] = 'inventory_manufacturing_integration_links';
        $this->inventoryTables['manufacturing_callback_inbox'] = 'inventory_manufacturing_callback_inbox';
        $this->inventoryTables['request_supply_plans'] = 'inventory_request_supply_plans';
        $this->inventoryTables['request_supply_plan_lines'] = 'inventory_request_supply_plan_lines';
    }

    public function schemaStatus(): array
    {
        $required = array(
            $this->tableName('manufacturing_integration_settings'),
            $this->tableName('manufacturing_integration_links'),
            $this->tableName('manufacturing_callback_inbox'),
        );
        $missing = array();

        foreach ($required as $table) {
            if (!$this->inventoryTableExists($table)) {
                $missing[] = $table;
            }
        }

        return array(
            'ready' => empty($missing),
            'schema_version' => 'inventory_manufacturing_integration_readiness_v1',
            'handoff_schema_version' => self::HANDOFF_SCHEMA_VERSION,
            'callback_schema_version' => self::CALLBACK_SCHEMA_VERSION,
            'missing_tables' => $missing,
        );
    }

    public function getStatus(array $context): array
    {
        $brandId = $this->brandId($context);
        $branchId = max(\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0), 0);
        $schema = $this->schemaStatus();
        if (!$schema['ready']) {
            return array(
                'schema' => $schema,
                'settings' => $this->defaultSettings($brandId, $branchId),
                'summary' => array(),
                'capabilities' => $this->capabilityDefinitions(),
            );
        }

        $settings = $this->getSettings($brandId, $branchId, true);

        $linkWhere = "brand_id = ? AND status NOT IN ('deleted','archived')";
        $linkParams = array($brandId);
        $callbackWhere = 'brand_id = ?';
        $callbackParams = array($brandId);
        $mirWhere = "brand_id = ?
               AND source_module = 'inventory'
               AND target_module = 'manufacturing'
               AND request_key = 'inventory.manufacturing_requirement.requested'";
        $mirParams = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $linkWhere .= ' AND branch_id = ?';
            $linkParams[] = $branchId;
            $callbackWhere .= ' AND branch_id = ?';
            $callbackParams[] = $branchId;
            $mirWhere .= ' AND branch_id = ?';
            $mirParams[] = $branchId;
        }

        $links = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_links,
                SUM(CASE WHEN integration_status = 'waiting_for_manufacturing_module' THEN 1 ELSE 0 END) AS waiting_for_module,
                SUM(CASE WHEN integration_status = 'pending_inventory_action' THEN 1 ELSE 0 END) AS pending_inventory_action,
                SUM(CASE WHEN production_status IN ('in_progress','partially_completed') THEN 1 ELSE 0 END) AS production_in_progress,
                SUM(CASE WHEN status = 'error' OR integration_status = 'failed' THEN 1 ELSE 0 END) AS failed_links
             FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE {$linkWhere}",
            $linkParams
        );
        $callbacks = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_callbacks,
                SUM(CASE WHEN processing_status = 'processed' THEN 1 ELSE 0 END) AS processed_callbacks,
                SUM(CASE WHEN processing_status = 'failed' THEN 1 ELSE 0 END) AS failed_callbacks,
                SUM(CASE WHEN processing_status = 'rejected' THEN 1 ELSE 0 END) AS rejected_callbacks,
                SUM(CASE WHEN processing_status IN ('received','processing') THEN 1 ELSE 0 END) AS pending_callbacks,
                SUM(CASE WHEN inventory_state_applied = 1 AND erp_sync_status IN ('pending','failed') THEN 1 ELSE 0 END) AS erp_sync_retry_required
             FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
             WHERE {$callbackWhere}",
            $callbackParams
        );
        $mir = $this->erpFetchOne(
            "SELECT
                COUNT(*) AS total_mir,
                SUM(CASE WHEN request_status IN ('pending','processing','approved') THEN 1 ELSE 0 END) AS open_mir,
                SUM(CASE WHEN request_status = 'completed' THEN 1 ELSE 0 END) AS completed_mir,
                SUM(CASE WHEN request_status IN ('failed','rejected','cancelled') THEN 1 ELSE 0 END) AS exception_mir
             FROM erp_module_integration_requests
             WHERE {$mirWhere}",
            $mirParams
        );

        unset($settings['shared_key_hash']);
        $settings['shared_key_configured'] = !empty($this->getSettings($brandId, $branchId, true)['shared_key_hash']);

        return array(
            'schema' => $schema,
            'settings' => $settings,
            'summary' => array_merge($links, $callbacks, $mir),
            'capabilities' => $this->capabilityDefinitions(),
            'event_contracts' => array_keys($this->eventDefinitions()),
            'stock_authority' => 'inventory',
            'standalone_safe' => true,
            'scope' => array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_type' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? 'branch' : 'brand',
            ),
        );
    }

    public function getSettings(string $brandId, $branchId = '', $createIfMissing = false): array
    {
        $this->requireSchema();
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return $this->defaultSettings($brandId, '');
        }
        $row = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('manufacturing_integration_settings') . "`
             WHERE brand_id = ? AND branch_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $branchId)
        );

        if (empty($row) && $createIfMissing) {
            $defaults = $this->defaultSettings($brandId, $branchId);
            $insertDefaults = $defaults;
            unset($insertDefaults['capabilities']);
            $id = $this->insertRow($this->tableName('manufacturing_integration_settings'), $insertDefaults);
            if ($id > 0) {
                $row = $this->fetchOne(
                    "SELECT * FROM `" . $this->tableName('manufacturing_integration_settings') . "` WHERE id = ? LIMIT 1",
                    array($id)
                );
            }
        }

        return empty($row) ? $this->defaultSettings($brandId, $branchId) : $this->decodeSettings($row);
    }

    public function saveSettings(array $context, array $payload): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $requestedBranch = \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? '');
        $contextBranch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($requestedBranch !== '' && $requestedBranch !== $contextBranch) {
            throw new RuntimeException('Manufacturing settings are restricted to the current branch.');
        }
        $branchId = $contextBranch;
        $userId = (int) ($context['user_id'] ?? 0);
        $current = $this->getSettings($brandId, $branchId, true);
        $exactSetting = $this->fetchOne(
            "SELECT id, shared_key_hash FROM `" . $this->tableName('manufacturing_integration_settings') . "`
             WHERE brand_id = ? AND branch_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $branchId)
        );

        $mode = strtolower(trim((string) ($payload['integration_mode'] ?? $current['integration_mode'] ?? 'disabled')));
        if (!in_array($mode, array('disabled', 'contract_only', 'active'), true)) {
            throw new RuntimeException('Integration mode must be disabled, contract_only, or active.');
        }

        $callbacksEnabled = array_key_exists('callbacks_enabled', $payload)
            ? (!empty($payload['callbacks_enabled']) ? 1 : 0)
            : (int) ($current['callbacks_enabled'] ?? 0);
        if ($mode === 'disabled') {
            $callbacksEnabled = 0;
        }

        $allowedSource = strtolower(trim((string) ($payload['allowed_source_module'] ?? ($current['allowed_source_module'] ?? 'manufacturing'))));
        if ($allowedSource !== 'manufacturing') {
            throw new RuntimeException('The version-one contract only accepts the Manufacturing source module.');
        }

        $capabilities = $this->normalizeCapabilities(
            isset($payload['capabilities']) && is_array($payload['capabilities'])
                ? $payload['capabilities']
                : ($current['capabilities'] ?? array())
        );
        $capabilities['requirement_handoff']['enabled'] = true;
        $capabilities['callback_idempotency']['enabled'] = true;
        $capabilities['production_order_reference']['enabled'] = true;
        $capabilities['status_callbacks']['enabled'] = $callbacksEnabled === 1;

        $data = array(
            'integration_mode' => $mode,
            'callbacks_enabled' => $callbacksEnabled,
            'allowed_source_module' => 'manufacturing',
            'handoff_schema_version' => self::HANDOFF_SCHEMA_VERSION,
            'callback_schema_version' => self::CALLBACK_SCHEMA_VERSION,
            'capabilities_json' => $this->encodeJson($capabilities),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        if (array_key_exists('integration_key', $payload)) {
            $rawKey = trim((string) $payload['integration_key']);
            $data['shared_key_hash'] = $rawKey === '' ? null : hash('sha256', $rawKey);
        } elseif (!empty($exactSetting['shared_key_hash'])) {
            // Preserve only the exact scope key. A new branch override must rotate
            // its own key instead of silently inheriting the brand-wide secret.
            $data['shared_key_hash'] = (string) $exactSetting['shared_key_hash'];
        }

        $effectiveKeyHash = array_key_exists('shared_key_hash', $data)
            ? $data['shared_key_hash']
            : ($exactSetting['shared_key_hash'] ?? null);
        if ($callbacksEnabled && trim((string) $effectiveKeyHash) === '') {
            throw new RuntimeException('Rotate or provide an integration key before enabling Manufacturing callbacks.');
        }

        $row = $exactSetting;
        if (!empty($row['id'])) {
            $this->updateRows(
                $this->tableName('manufacturing_integration_settings'),
                $data,
                array('id' => (int) $row['id'], 'brand_id' => $brandId)
            );
            $settingsId = (int) $row['id'];
        } else {
            $data['brand_id'] = $brandId;
            $data['branch_id'] = $branchId;
            $data['status'] = 'active';
            $data['created_by_user_id'] = $userId > 0 ? $userId : null;
            $data['created_at'] = $this->now();
            $settingsId = $this->insertRow($this->tableName('manufacturing_integration_settings'), $data);
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
            'user_id' => $userId > 0 ? $userId : null,
            'action_key' => 'inventory.manufacturing_integration.settings_saved',
            'record_table' => $this->tableName('manufacturing_integration_settings'),
            'record_id' => $settingsId,
            'old_data' => array(
                'integration_mode' => $current['integration_mode'] ?? 'disabled',
                'callbacks_enabled' => $current['callbacks_enabled'] ?? 0,
            ),
            'new_data' => array(
                'integration_mode' => $mode,
                'callbacks_enabled' => $callbacksEnabled,
                'capabilities' => $capabilities,
            ),
        ));

        $settings = $this->getSettings($brandId, $branchId, true);
        unset($settings['shared_key_hash']);
        $settings['shared_key_configured'] = !empty($this->getSettings($brandId, $branchId, true)['shared_key_hash']);

        return $settings;
    }

    public function rotateIntegrationKey(array $context, $branchId = ''): array
    {
        $brandId = $this->brandId($context);
        $branchId = max($branchId, 0);
        $rawKey = 'IMFG-' . strtoupper(bin2hex(random_bytes(24)));
        $current = $this->getSettings($brandId, $branchId, true);

        $this->saveSettings($context, array(
            'branch_id' => $branchId,
            'integration_mode' => $current['integration_mode'] ?? 'disabled',
            'callbacks_enabled' => !empty($current['callbacks_enabled']),
            'allowed_source_module' => 'manufacturing',
            'capabilities' => $current['capabilities'] ?? array(),
            'integration_key' => $rawKey,
        ));

        return array(
            'integration_key' => $rawKey,
            'shown_once' => true,
            'message' => 'Store this integration key securely. Inventory stores only its SHA-256 hash.',
        );
    }

    /**
     * Register or refresh the Inventory-side link for an existing Manufacturing MIR.
     * Safe to call repeatedly.
     */
    public function registerHandoff(array $data): array
    {
        if (!$this->schemaStatus()['ready']) {
            return array('registered' => false, 'reason' => 'schema_missing');
        }

        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($data['brand_id'] ?? '');
        $mirId = (int) ($data['inventory_mir_id'] ?? 0);
        if ($this->brandMissing($brandId) || $mirId <= 0) {
            throw new RuntimeException('Brand and Inventory MIR IDs are required to register a Manufacturing link.');
        }

        $mir = $this->erpFetchOne(
            "SELECT * FROM erp_module_integration_requests
             WHERE id = ? AND brand_id = ?
               AND source_module = 'inventory'
               AND target_module = 'manufacturing'
               AND request_key = 'inventory.manufacturing_requirement.requested'
             LIMIT 1",
            array($mirId, $brandId)
        );
        if (empty($mir)) {
            throw new RuntimeException('The Inventory Manufacturing MIR was not found.');
        }

        $payload = $this->decodeJson((string) ($mir['payload_json'] ?? ''));
        $original = isset($payload['original_request']) && is_array($payload['original_request']) ? $payload['original_request'] : array();
        $requirement = isset($payload['production_requirement']) && is_array($payload['production_requirement']) ? $payload['production_requirement'] : array();
        $supplyPlan = isset($payload['supply_plan']) && is_array($payload['supply_plan']) ? $payload['supply_plan'] : array();

        $payloadSchema = trim((string) ($payload['schema_version'] ?? ($mir['schema_version'] ?? '')));
        if ($payloadSchema !== '' && $payloadSchema !== self::HANDOFF_SCHEMA_VERSION) {
            throw new RuntimeException('Unsupported Inventory Manufacturing handoff schema version.');
        }

        $requestId = (int) ($data['erp_request_id'] ?? ($mir['request_id'] ?? ($original['id'] ?? 0)));
        $requestItemId = (int) ($data['erp_request_item_id'] ?? ($mir['reference_id'] ?? ($original['request_item_id'] ?? 0)));
        $finishedItemId = (int) ($requirement['finished_item_id'] ?? 0);
        $productionQty = (float) ($requirement['production_qty'] ?? 0);
        $bomVersionId = (int) ($requirement['bom_version_id'] ?? 0);
        if ($requestId <= 0 || $requestItemId <= 0) {
            throw new RuntimeException('Original ERP request and request-item references are required.');
        }
        if ($finishedItemId <= 0 || $productionQty <= 0) {
            throw new RuntimeException('A valid finished Item Master and positive production quantity are required.');
        }
        if ($bomVersionId <= 0) {
            throw new RuntimeException('An approved BOM version reference is required for the Manufacturing handoff.');
        }
        $this->assertErpRequestReferences(
            $brandId,
            $requestId,
            $requestItemId,
            $finishedItemId,
            \App\Services\ERP\FactorBranchId::normalize($mir['branch_id'] ?? 0)
        );

        $bomId = (int) ($requirement['bom_id'] ?? 0);
        $this->assertManufacturingHandoffReferences(
            $brandId,
            $finishedItemId,
            $bomId,
            $bomVersionId
        );

        $planId = (int) ($data['supply_plan_id'] ?? ($supplyPlan['id'] ?? 0));
        $planLineId = (int) ($data['supply_plan_line_id'] ?? 0);
        if ($planLineId <= 0 && $requestItemId > 0) {
            $planLine = $this->fetchOne(
                "SELECT id FROM `" . $this->tableName('request_supply_plan_lines') . "`
                 WHERE brand_id = ? AND erp_request_item_id = ? AND manufacturing_mir_id = ?
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $requestItemId, $mirId)
            );
            $planLineId = (int) ($planLine['id'] ?? 0);
        }

        $settings = $this->getSettings($brandId, max(\App\Services\ERP\FactorBranchId::normalize($mir['branch_id'] ?? 0), 0), true);
        $integrationStatus = (($settings['integration_mode'] ?? 'disabled') === 'active' && !empty($settings['callbacks_enabled']))
            ? 'sent_waiting_acceptance'
            : 'waiting_for_manufacturing_module';

        $row = array(
            'brand_id' => $brandId,
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($mir['branch_id'] ?? 0),
            'erp_request_id' => $requestId,
            'erp_request_item_id' => $requestItemId,
            'inventory_request_no' => (string) ($mir['erp_request_no'] ?? ($original['request_no'] ?? '')),
            'supply_plan_id' => $planId > 0 ? $planId : null,
            'supply_plan_line_id' => $planLineId > 0 ? $planLineId : null,
            'planning_version' => (int) ($supplyPlan['planning_version'] ?? 1),
            'inventory_mir_id' => $mirId,
            'handoff_idempotency_key' => trim((string) ($mir['idempotency_key'] ?? '')) !== ''
                ? (string) $mir['idempotency_key']
                : ('inventory-mfg-mir:' . $brandId . ':' . $mirId),
            'correlation_id' => (string) ($mir['correlation_id'] ?? ''),
            'trace_id' => (string) ($mir['trace_id'] ?? ''),
            'finished_item_id' => $finishedItemId,
            'finished_item_code' => (string) ($requirement['item_code'] ?? ''),
            'finished_item_name' => (string) ($requirement['item_name'] ?? ''),
            'production_qty' => $productionQty,
            'bom_id' => $bomId,
            'bom_version_id' => $bomVersionId,
            'integration_status' => $integrationStatus,
            'manufacturing_status' => 'requested',
            'material_readiness_status' => $this->readinessStatus((float) ($requirement['component_readiness_percent'] ?? 0)),
            'manufacturing_reported_material_readiness_status' => 'not_reported',
            'production_status' => 'not_started',
            'material_issue_status' => 'not_requested',
            'production_receipt_status' => 'not_requested',
            'payload_snapshot_json' => $this->encodeJson($payload),
            'latest_response_json' => null,
            'error_message' => null,
            'status' => 'active',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );

        $sql = "INSERT INTO `" . $this->tableName('manufacturing_integration_links') . "`
            (`brand_id`,`branch_id`,`erp_request_id`,`erp_request_item_id`,`inventory_request_no`,
             `supply_plan_id`,`supply_plan_line_id`,`planning_version`,`inventory_mir_id`,
             `handoff_idempotency_key`,`correlation_id`,`trace_id`,`finished_item_id`,
             `finished_item_code`,`finished_item_name`,`production_qty`,`bom_id`,`bom_version_id`,
             `integration_status`,`manufacturing_status`,`material_readiness_status`,
             `manufacturing_reported_material_readiness_status`,`production_status`,
             `material_issue_status`,`production_receipt_status`,`payload_snapshot_json`,
             `latest_response_json`,`error_message`,`status`,`created_at`,`updated_at`)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                branch_id = VALUES(branch_id),
                erp_request_id = VALUES(erp_request_id),
                erp_request_item_id = VALUES(erp_request_item_id),
                inventory_request_no = VALUES(inventory_request_no),
                supply_plan_id = VALUES(supply_plan_id),
                supply_plan_line_id = VALUES(supply_plan_line_id),
                planning_version = VALUES(planning_version),
                correlation_id = VALUES(correlation_id),
                trace_id = VALUES(trace_id),
                finished_item_id = VALUES(finished_item_id),
                finished_item_code = VALUES(finished_item_code),
                finished_item_name = VALUES(finished_item_name),
                production_qty = VALUES(production_qty),
                bom_id = VALUES(bom_id),
                bom_version_id = VALUES(bom_version_id),
                payload_snapshot_json = VALUES(payload_snapshot_json),
                integration_status = CASE
                    WHEN integration_status IN ('accepted','production_planned','in_production','partially_completed','awaiting_production_receipt','pending_inventory_action','completed','rejected','cancelled','failed')
                    THEN integration_status ELSE VALUES(integration_status) END,
                updated_at = VALUES(updated_at)";

        $ok = $this->executeStatement($sql, array_values($row));
        if (!$ok) {
            throw new RuntimeException('Unable to register the Inventory Manufacturing integration link.');
        }

        $link = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE brand_id = ? AND inventory_mir_id = ? LIMIT 1",
            array($brandId, $mirId)
        );

        return array('registered' => true, 'link' => $this->formatLink($link));
    }

    public function listLinks(array $context, array $filters = array()): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = max(\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0), 0);
        $where = array('brand_id = ?', "status NOT IN ('deleted','archived')");
        $params = array($brandId);
        $this->requireBranchConstraint($where, $params, $branchId, 'branch_id');

        $status = strtolower(trim((string) ($filters['integration_status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            $where[] = 'integration_status = ?';
            $params[] = $status;
        }
        $productionStatus = strtolower(trim((string) ($filters['production_status'] ?? '')));
        if ($productionStatus !== '' && $productionStatus !== 'all') {
            $where[] = 'production_status = ?';
            $params[] = $productionStatus;
        }
        $requestId = (int) ($filters['erp_request_id'] ?? 0);
        if ($requestId > 0) {
            $where[] = 'erp_request_id = ?';
            $params[] = $requestId;
        }
        $mirId = (int) ($filters['inventory_mir_id'] ?? 0);
        if ($mirId > 0) {
            $where[] = 'inventory_mir_id = ?';
            $params[] = $mirId;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(inventory_request_no LIKE ? OR finished_item_code LIKE ? OR finished_item_name LIKE ? OR external_requirement_no LIKE ? OR external_production_order_no LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $limit = min(max((int) ($filters['limit'] ?? 50), 1), 200);
        $offset = max((int) ($filters['offset'] ?? 0), 0);
        $rows = $this->fetchAll(
            "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE " . implode(' AND ', $where) . "
             ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );

        return array(
            'rows' => array_map(array($this, 'formatLink'), $rows),
            'limit' => $limit,
            'offset' => $offset,
        );
    }

    public function getLink(array $context, int $linkId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = max(\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0), 0);
        $where = "id = ? AND brand_id = ? AND status NOT IN ('deleted','archived')";
        $params = array($linkId, $brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where .= ' AND branch_id = ?';
            $params[] = $branchId;
        }
        $link = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE {$where} LIMIT 1",
            $params
        );
        if (empty($link)) {
            throw new RuntimeException('Manufacturing integration link not found.');
        }

        $callbacks = $this->fetchAll(
            "SELECT id, event_key, schema_version, idempotency_key, processing_status, processing_attempts,
                    is_duplicate, inventory_state_applied, erp_sync_status, erp_event_id,
                    erp_sync_error, erp_synced_at, error_message, received_at, processed_at
             FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
             WHERE brand_id = ? AND integration_link_id = ?
             ORDER BY id DESC LIMIT 100",
            array($brandId, $linkId)
        );

        return array('link' => $this->formatLink($link), 'callbacks' => $callbacks);
    }

    /**
     * Receive a callback from a future Manufacturing module.
     * This method updates integration state only; no stock posting occurs here.
     */
    public function receiveCallback(array $context, array $payload, string $integrationKey = ''): array
    {
        $this->requireSchema();
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($context['brand_id'] ?? ($payload['brand_id'] ?? ''));
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? ($payload['branch_id'] ?? ''));
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Callback brand_id is required.');
        }

        $settings = $this->getSettings($brandId, $branchId, true);
        $this->authorizeCallback($context, $settings, $integrationKey);

        $schemaVersion = trim((string) ($payload['schema_version'] ?? ''));
        if ($schemaVersion !== self::CALLBACK_SCHEMA_VERSION) {
            throw new RuntimeException('Unsupported Manufacturing callback schema version.');
        }
        $sourceModule = strtolower(trim((string) ($payload['source_module'] ?? 'manufacturing')));
        if ($sourceModule !== 'manufacturing' || $sourceModule !== (string) ($settings['allowed_source_module'] ?? 'manufacturing')) {
            throw new RuntimeException('Callback source module is not allowed.');
        }
        $eventKey = strtolower(trim((string) ($payload['event_key'] ?? '')));
        $events = $this->eventDefinitions();
        if (!isset($events[$eventKey])) {
            throw new RuntimeException('Unsupported Manufacturing callback event key.');
        }
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            throw new RuntimeException('Manufacturing callback idempotency_key is required.');
        }

        $payloadHash = hash('sha256', $this->encodeJson($this->normalizeForHash($payload)));
        $existing = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
             WHERE brand_id = ? AND source_module = ? AND idempotency_key = ? LIMIT 1",
            array($brandId, $sourceModule, $idempotencyKey)
        );
        if (!empty($existing)) {
            if (!hash_equals((string) ($existing['payload_hash'] ?? ''), $payloadHash)) {
                throw new RuntimeException('The callback idempotency key was already used with a different payload.');
            }
            if ((string) ($existing['processing_status'] ?? '') === 'processed') {
                $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                    'is_duplicate' => 1,
                ), array('id' => (int) $existing['id'], 'brand_id' => $brandId));
                return array(
                    'duplicate' => true,
                    'callback_id' => (int) $existing['id'],
                    'result' => $this->decodeJson((string) ($existing['response_json'] ?? '')),
                );
            }
        }

        $link = $this->resolveCallbackLink($brandId, $payload);
        if (empty($link)) {
            throw new RuntimeException('No Inventory Manufacturing handoff matches this callback.');
        }
        $this->assertCallbackMatchesLink($link, $payload);
        $this->validateEventPayload($brandId, $eventKey, $payload);
        $this->assertNoEarlierUnsyncedCallback(
            $brandId,
            (int) $link['id'],
            (int) ($existing['id'] ?? 0)
        );

        $inventoryStateApplied = !empty($existing['inventory_state_applied']);
        if (!$inventoryStateApplied) {
            $this->validateEventTransition($link, $eventKey);
        }

        $callbackId = (int) ($existing['id'] ?? 0);
        if ($callbackId > 0) {
            $claimed = $this->executeAffectingStatement(
                "UPDATE `" . $this->tableName('manufacturing_callback_inbox') . "`
                 SET processing_status = 'processing',
                     processing_attempts = processing_attempts + 1,
                     is_duplicate = 0,
                     error_message = NULL,
                     payload_json = ?,
                     received_at = ?,
                     processed_at = NULL
                 WHERE id = ? AND brand_id = ? AND processing_status IN ('received','failed')",
                array($this->encodeJson($payload), $this->now(), $callbackId, $brandId)
            );
            if ($claimed <= 0) {
                throw new RuntimeException('The same Manufacturing callback is already being processed.');
            }
        } else {
            $callbackId = $this->insertRow($this->tableName('manufacturing_callback_inbox'), array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'source_module' => $sourceModule,
                'event_key' => $eventKey,
                'schema_version' => $schemaVersion,
                'idempotency_key' => $idempotencyKey,
                'payload_hash' => $payloadHash,
                'correlation_id' => $this->nullIfEmpty($payload['correlation_id'] ?? ''),
                'trace_id' => $this->nullIfEmpty($payload['trace_id'] ?? ''),
                'integration_link_id' => (int) $link['id'],
                'inventory_mir_id' => (int) $link['inventory_mir_id'],
                'erp_request_id' => (int) $link['erp_request_id'],
                'erp_request_item_id' => (int) $link['erp_request_item_id'],
                'external_requirement_id' => $this->externalId($payload, 'manufacturing_requirement_id'),
                'external_production_order_id' => $this->externalId($payload, 'production_order_id'),
                'processing_status' => 'processing',
                'processing_attempts' => 1,
                'is_duplicate' => 0,
                'inventory_state_applied' => 0,
                'erp_sync_status' => 'not_started',
                'erp_event_id' => null,
                'erp_sync_error' => null,
                'erp_synced_at' => null,
                'payload_json' => $this->encodeJson($payload),
                'response_json' => null,
                'error_message' => null,
                'received_at' => $this->now(),
                'processed_at' => null,
                'created_at' => $this->now(),
            ));
            if ($callbackId <= 0) {
                $race = $this->fetchOne(
                    "SELECT * FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
                     WHERE brand_id = ? AND source_module = ? AND idempotency_key = ? LIMIT 1",
                    array($brandId, $sourceModule, $idempotencyKey)
                );
                if (!empty($race) && hash_equals((string) ($race['payload_hash'] ?? ''), $payloadHash)) {
                    if ((string) ($race['processing_status'] ?? '') === 'processed') {
                        return array(
                            'duplicate' => true,
                            'callback_id' => (int) $race['id'],
                            'result' => $this->decodeJson((string) ($race['response_json'] ?? '')),
                        );
                    }
                    throw new RuntimeException('The same Manufacturing callback is already being processed.');
                }
                throw new RuntimeException('Unable to register the Manufacturing callback.');
            }
        }

        if ((string) ($settings['integration_mode'] ?? 'disabled') === 'contract_only' && !$inventoryStateApplied) {
            $result = array(
                'processed' => true,
                'contract_only' => true,
                'callback_id' => $callbackId,
                'link_id' => (int) $link['id'],
                'event_key' => $eventKey,
                'stock_posted' => false,
                'erp_sync_status' => 'not_required',
                'message' => 'Callback contract validated and recorded. No operational state, ERP status, or stock movement was applied.',
            );
            $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                'erp_sync_status' => 'not_required',
                'erp_sync_error' => null,
            ), array('id' => $callbackId, 'brand_id' => $brandId));
            $this->markCallbackProcessed($callbackId, $brandId, $result);
            return $result;
        }

        try {
            $definition = $events[$eventKey];
            if ($inventoryStateApplied) {
                $result = $this->resumeCallbackErpSync($brandId, $callbackId, $link, $payload, $definition);
            } else {
                $result = $this->applyCallbackEvent($brandId, $branchId, $callbackId, $link, $payload, $definition);
            }
            $this->markCallbackProcessed($callbackId, $brandId, $result);
            return $result;
        } catch (\Throwable $e) {
            $callback = $this->fetchOne(
                "SELECT inventory_state_applied, erp_sync_status FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
                 WHERE id = ? AND brand_id = ? LIMIT 1",
                array($callbackId, $brandId)
            );
            $stateAppliedNow = !empty($callback['inventory_state_applied']);
            $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                'processing_status' => 'failed',
                'error_message' => $e->getMessage(),
                'processed_at' => $this->now(),
            ), array('id' => $callbackId, 'brand_id' => $brandId));

            // A technical sync failure is not a Manufacturing production failure.
            // Preserve the real operational state and leave the callback retryable.
            $this->updateRows($this->tableName('manufacturing_integration_links'), array(
                'error_message' => $stateAppliedNow
                    ? ('ERP synchronization pending: ' . $e->getMessage())
                    : $e->getMessage(),
                'updated_at' => $this->now(),
            ), array('id' => (int) $link['id'], 'brand_id' => $brandId));
            throw $e;
        }
    }

    public function reconcileHandoffs(array $context, int $limit = 200): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = max(\App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0), 0);
        $limit = min(max($limit, 1), 1000);
        $where = "brand_id = ?
               AND source_module = 'inventory'
               AND target_module = 'manufacturing'
               AND request_key = 'inventory.manufacturing_requirement.requested'";
        $params = array($brandId);
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where .= ' AND branch_id = ?';
            $params[] = $branchId;
        }
        $rows = $this->erpFetchAll(
            "SELECT id FROM erp_module_integration_requests
             WHERE {$where}
             ORDER BY id DESC LIMIT {$limit}",
            $params
        );

        $registered = 0;
        $failed = array();
        foreach ($rows as $row) {
            try {
                $result = $this->registerHandoff(array('brand_id' => $brandId, 'inventory_mir_id' => (int) $row['id']));
                if (!empty($result['registered'])) {
                    $registered++;
                }
            } catch (\Throwable $e) {
                $failed[] = array('inventory_mir_id' => (int) $row['id'], 'error' => $e->getMessage());
            }
        }

        return array(
            'scanned' => count($rows),
            'registered_or_refreshed' => $registered,
            'failed' => $failed,
        );
    }

    public function findByMir(string $brandId, int $mirId): array
    {
        if (!$this->schemaStatus()['ready'] || $this->brandMissing($brandId) || $mirId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE brand_id = ? AND inventory_mir_id = ? LIMIT 1",
            array($brandId, $mirId)
        );
        return $this->formatLink($row);
    }

    protected function applyCallbackEvent(
        string $brandId,
        $branchId,
        int $callbackId,
        array $link,
        array $payload,
        array $definition
    ): array {
        $eventKey = strtolower((string) ($payload['event_key'] ?? ''));
        $statusData = isset($payload['status']) && is_array($payload['status']) ? $payload['status'] : array();
        $quantities = isset($payload['quantities']) && is_array($payload['quantities']) ? $payload['quantities'] : array();

        $nextManufacturingStatus = (string) $definition['manufacturing_status'];
        $nextProductionStatus = (string) $definition['production_status'];
        $currentManufacturingStatus = (string) ($link['manufacturing_status'] ?? 'requested');
        $currentProductionStatus = (string) ($link['production_status'] ?? 'not_started');
        if (!in_array($eventKey, array('manufacturing.requirement.rejected', 'manufacturing.production.cancelled', 'manufacturing.production.failed'), true)) {
            if ($this->statusRank($nextManufacturingStatus) < $this->statusRank($currentManufacturingStatus)) {
                $nextManufacturingStatus = $currentManufacturingStatus;
            }
            if ($this->statusRank($nextProductionStatus) < $this->statusRank($currentProductionStatus)) {
                $nextProductionStatus = $currentProductionStatus;
            }
        }

        $update = array(
            'integration_status' => (string) $definition['integration_status'],
            'manufacturing_status' => $nextManufacturingStatus,
            'production_status' => $nextProductionStatus,
            'last_callback_event' => $eventKey,
            'last_callback_at' => $this->now(),
            'latest_response_json' => $this->encodeJson($payload),
            'error_message' => null,
            'updated_at' => $this->now(),
        );

        $externalRequirementId = $this->externalId($payload, 'manufacturing_requirement_id');
        $externalRequirementNo = $this->externalString($payload, 'manufacturing_requirement_no');
        $externalOrderId = $this->externalId($payload, 'production_order_id');
        $externalOrderNo = $this->externalString($payload, 'production_order_no');
        if ($externalRequirementId !== null) {
            $this->assertExternalReferenceAvailable(
                $brandId,
                (int) $link['id'],
                'external_requirement_id',
                $externalRequirementId
            );
            $update['external_requirement_id'] = $externalRequirementId;
        }
        if ($externalRequirementNo !== null) {
            $update['external_requirement_no'] = $externalRequirementNo;
        }
        if ($externalOrderId !== null) {
            $this->assertExternalReferenceAvailable(
                $brandId,
                (int) $link['id'],
                'external_production_order_id',
                $externalOrderId
            );
            $update['external_production_order_id'] = $externalOrderId;
        }
        if ($externalOrderNo !== null) {
            $update['external_production_order_no'] = $externalOrderNo;
        }

        if (isset($statusData['material_readiness_status'])) {
            $update['manufacturing_reported_material_readiness_status'] = $this->materialReadinessStatus($statusData['material_readiness_status']);
        } elseif (isset($payload['material_readiness_status'])) {
            $update['manufacturing_reported_material_readiness_status'] = $this->materialReadinessStatus($payload['material_readiness_status']);
        }
        if (isset($definition['material_issue_status'])) {
            $update['material_issue_status'] = (string) $definition['material_issue_status'];
        }
        if (isset($definition['production_receipt_status'])) {
            $update['production_receipt_status'] = (string) $definition['production_receipt_status'];
        }
        if (isset($quantities['completed_qty'])) {
            $update['reported_completed_qty'] = max(
                (float) ($link['reported_completed_qty'] ?? 0),
                (float) $quantities['completed_qty'],
                0
            );
        }
        if (isset($quantities['accepted_qty'])) {
            $update['reported_accepted_qty'] = max(
                (float) ($link['reported_accepted_qty'] ?? 0),
                (float) $quantities['accepted_qty'],
                0
            );
        }
        if (isset($quantities['rejected_qty'])) {
            $update['reported_rejected_qty'] = max(
                (float) ($link['reported_rejected_qty'] ?? 0),
                (float) $quantities['rejected_qty'],
                0
            );
        }
        if (isset($quantities['rework_qty'])) {
            $update['reported_rework_qty'] = max(
                (float) ($link['reported_rework_qty'] ?? 0),
                (float) $quantities['rework_qty'],
                0
            );
        }

        $this->beginTransaction();
        try {
            $this->updateRows(
                $this->tableName('manufacturing_integration_links'),
                $update,
                array('id' => (int) $link['id'], 'brand_id' => $brandId)
            );
            $this->executeStatement(
                "UPDATE `" . $this->tableName('manufacturing_integration_links') . "`
                 SET callback_count = callback_count + 1
                 WHERE id = ? AND brand_id = ?",
                array((int) $link['id'], $brandId)
            );

            if (!empty($link['supply_plan_line_id']) && $this->inventoryTableExists($this->tableName('request_supply_plan_lines'))) {
                $this->updateRows($this->tableName('request_supply_plan_lines'), array(
                    'manufacturing_handoff_status' => (string) $definition['line_status'],
                    'updated_at' => $this->now(),
                ), array(
                    'id' => (int) $link['supply_plan_line_id'],
                    'brand_id' => $brandId,
                ));
            }

            $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                'inventory_state_applied' => 1,
                'erp_sync_status' => 'pending',
                'erp_sync_error' => null,
                'erp_synced_at' => null,
            ), array('id' => $callbackId, 'brand_id' => $brandId));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        // ERP synchronization is retriable and idempotent. No stock is posted.
        $erpEventId = $this->synchronizeCallbackToErp($brandId, $callbackId, $link, $payload, $definition);

        return $this->callbackResult(
            $callbackId,
            $link,
            $payload,
            $definition,
            false,
            $erpEventId
        );
    }

    /**
     * Retry only the ERP-side synchronization after Inventory state was already
     * applied. This avoids reapplying the link state or incrementing callback_count.
     */
    protected function resumeCallbackErpSync(
        string $brandId,
        int $callbackId,
        array $link,
        array $payload,
        array $definition
    ): array {
        $erpEventId = $this->synchronizeCallbackToErp($brandId, $callbackId, $link, $payload, $definition);

        return $this->callbackResult(
            $callbackId,
            $link,
            $payload,
            $definition,
            true,
            $erpEventId
        );
    }

    protected function synchronizeCallbackToErp(
        string $brandId,
        int $callbackId,
        array $link,
        array $payload,
        array $definition
    ): int {
        $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
            'erp_sync_status' => 'pending',
            'erp_sync_error' => null,
            'erp_synced_at' => null,
        ), array('id' => $callbackId, 'brand_id' => $brandId));

        try {
            $this->syncErpMirFromCallback($brandId, $link, $payload, $definition);
            $eventId = $this->addErpRequestEvent(
                $brandId,
                (int) $link['erp_request_id'],
                strtolower((string) ($payload['event_key'] ?? '')),
                $definition,
                $payload
            );
            $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                'erp_sync_status' => 'synced',
                'erp_event_id' => $eventId > 0 ? $eventId : null,
                'erp_sync_error' => null,
                'erp_synced_at' => $this->now(),
            ), array('id' => $callbackId, 'brand_id' => $brandId));
            $this->updateRows($this->tableName('manufacturing_integration_links'), array(
                'error_message' => null,
                'updated_at' => $this->now(),
            ), array('id' => (int) $link['id'], 'brand_id' => $brandId));

            return $eventId;
        } catch (\Throwable $e) {
            $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
                'erp_sync_status' => 'failed',
                'erp_sync_error' => $e->getMessage(),
                'erp_synced_at' => null,
            ), array('id' => $callbackId, 'brand_id' => $brandId));
            throw new RuntimeException('ERP synchronization failed: ' . $e->getMessage(), 0, $e);
        }
    }

    protected function callbackResult(
        int $callbackId,
        array $link,
        array $payload,
        array $definition,
        bool $resumedErpSync,
        int $erpEventId
    ): array {
        $requiresExecution = !empty($definition['requires_inventory_execution']);

        return array(
            'processed' => true,
            'duplicate' => false,
            'resumed_erp_sync' => $resumedErpSync,
            'callback_id' => $callbackId,
            'link_id' => (int) $link['id'],
            'inventory_mir_id' => (int) $link['inventory_mir_id'],
            'erp_request_id' => (int) $link['erp_request_id'],
            'erp_request_item_id' => (int) $link['erp_request_item_id'],
            'erp_event_id' => $erpEventId > 0 ? $erpEventId : null,
            'erp_sync_status' => 'synced',
            'event_key' => strtolower((string) ($payload['event_key'] ?? '')),
            'integration_status' => (string) $definition['integration_status'],
            'requires_inventory_execution' => $requiresExecution,
            'inventory_action' => (string) ($definition['inventory_action'] ?? 'none'),
            'stock_posted' => false,
            'message' => $requiresExecution
                ? 'Manufacturing callback recorded. Inventory execution is still required and no stock was posted automatically.'
                : 'Manufacturing callback recorded.',
        );
    }

    protected function syncErpMirFromCallback(string $brandId, array $link, array $payload, array $definition): void
    {
        $mirId = (int) ($link['inventory_mir_id'] ?? 0);
        if ($mirId <= 0) {
            return;
        }

        $fields = array(
            'request_status' => (string) $definition['mir_request_status'],
            'fulfillment_status' => (string) $definition['mir_fulfillment_status'],
            'last_event_key' => strtolower((string) ($payload['event_key'] ?? '')),
            'response_json' => $this->encodeJson($payload),
            'processed_at' => $this->now(),
            'error_message' => null,
        );
        if ((string) $definition['mir_request_status'] === 'approved') {
            $fields['approval_status'] = 'approved';
            $fields['accepted_at'] = $this->now();
        }
        if ((string) $definition['mir_request_status'] === 'rejected') {
            $fields['approval_status'] = 'rejected';
            $fields['rejected_at'] = $this->now();
            $fields['error_message'] = trim((string) ($payload['reason'] ?? 'Manufacturing requirement rejected.'));
        }
        if ((string) $definition['mir_request_status'] === 'cancelled') {
            $fields['cancelled_at'] = $this->now();
        }
        if ((string) $definition['mir_request_status'] === 'failed') {
            $fields['failed_at'] = $this->now();
            $fields['error_message'] = trim((string) ($payload['reason'] ?? 'Manufacturing callback reported a failure.'));
        }

        $externalRequirementId = $this->externalId($payload, 'manufacturing_requirement_id');
        $externalRequirementNo = $this->externalString($payload, 'manufacturing_requirement_no');
        if ($externalRequirementId !== null && ctype_digit($externalRequirementId)) {
            $fields['target_reference_id'] = (int) $externalRequirementId;
        }
        if ($externalRequirementNo !== null) {
            $fields['target_reference_no'] = $externalRequirementNo;
        }

        $updated = $this->erpUpdateRows('erp_module_integration_requests', $fields, array('id' => $mirId, 'brand_id' => $brandId));
        if (!$updated) {
            throw new RuntimeException('Unable to synchronize the Manufacturing callback to the ERP MIR.');
        }
    }

    protected function addErpRequestEvent(
        string $brandId,
        int $requestId,
        string $eventKey,
        array $definition,
        array $payload
    ): int {
        if ($requestId <= 0) {
            return 0;
        }

        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        $eventLabel = 'mfg-callback:' . substr(
            hash('sha256', $idempotencyKey !== '' ? $idempotencyKey : $this->encodeJson($payload)),
            0,
            32
        );
        $existing = $this->erpFetchOne(
            "SELECT id FROM erp_request_events
             WHERE request_id = ? AND brand_id = ? AND event_label = ?
             ORDER BY id DESC LIMIT 1",
            array($requestId, $brandId, $eventLabel)
        );
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }

        $eventId = $this->erpInsertRow('erp_request_events', array(
            'request_id' => $requestId,
            'brand_id' => $brandId,
            'event_key' => $eventKey,
            'event_title' => (string) ($definition['title'] ?? 'Manufacturing update'),
            'event_note' => (string) ($definition['note'] ?? 'Manufacturing integration status updated.'),
            'event_payload_json' => $this->encodeJson($payload),
            'created_by_module' => 'manufacturing',
            'created_by_user_id' => null,
            'status' => 'active',
            'created_at' => $this->now(),
            'event_label' => $eventLabel,
        ));
        if ($eventId <= 0) {
            // A concurrent retry may have inserted the same event after our check.
            $race = $this->erpFetchOne(
                "SELECT id FROM erp_request_events
                 WHERE request_id = ? AND brand_id = ? AND event_label = ?
                 ORDER BY id DESC LIMIT 1",
                array($requestId, $brandId, $eventLabel)
            );
            if (!empty($race['id'])) {
                return (int) $race['id'];
            }
            throw new RuntimeException('Unable to record the Manufacturing callback event on the original ERP request.');
        }

        return $eventId;
    }

    protected function resolveCallbackLink(string $brandId, array $payload): array
    {
        $references = isset($payload['references']) && is_array($payload['references']) ? $payload['references'] : array();
        $mirId = (int) ($payload['inventory_mir_id'] ?? ($references['inventory_mir_id'] ?? 0));
        if ($mirId > 0) {
            $link = $this->fetchOne(
                "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
                 WHERE brand_id = ? AND inventory_mir_id = ? LIMIT 1",
                array($brandId, $mirId)
            );
            if (empty($link)) {
                $this->registerHandoff(array('brand_id' => $brandId, 'inventory_mir_id' => $mirId));
                $link = $this->fetchOne(
                    "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
                     WHERE brand_id = ? AND inventory_mir_id = ? LIMIT 1",
                    array($brandId, $mirId)
                );
            }
            return $link;
        }

        $handoffKey = trim((string) ($payload['handoff_idempotency_key'] ?? ($references['handoff_idempotency_key'] ?? '')));
        if ($handoffKey !== '') {
            return $this->fetchOne(
                "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
                 WHERE brand_id = ? AND handoff_idempotency_key = ? LIMIT 1",
                array($brandId, $handoffKey)
            );
        }

        $externalRequirementId = $this->externalId($payload, 'manufacturing_requirement_id');
        if ($externalRequirementId !== null) {
            return $this->fetchOne(
                "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
                 WHERE brand_id = ? AND external_requirement_id = ? LIMIT 1",
                array($brandId, $externalRequirementId)
            );
        }

        $requestId = (int) ($references['original_request_id'] ?? 0);
        $requestItemId = (int) ($references['original_request_item_id'] ?? 0);
        if ($requestId > 0 && $requestItemId > 0) {
            return $this->fetchOne(
                "SELECT * FROM `" . $this->tableName('manufacturing_integration_links') . "`
                 WHERE brand_id = ? AND erp_request_id = ? AND erp_request_item_id = ?
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $requestId, $requestItemId)
            );
        }

        return array();
    }

    protected function assertExternalReferenceAvailable(
        string $brandId,
        int $linkId,
        string $column,
        string $reference
    ): void {
        if (!in_array($column, array('external_requirement_id', 'external_production_order_id'), true)) {
            throw new RuntimeException('Unsupported external Manufacturing reference field.');
        }
        $row = $this->fetchOne(
            "SELECT id FROM `" . $this->tableName('manufacturing_integration_links') . "`
             WHERE brand_id = ? AND `" . $column . "` = ? AND id <> ?
             LIMIT 1",
            array($brandId, $reference, $linkId)
        );
        if (!empty($row['id'])) {
            throw new RuntimeException('The external Manufacturing reference is already linked to another Inventory handoff.');
        }
    }

    protected function assertNoEarlierUnsyncedCallback(string $brandId, int $linkId, int $currentCallbackId = 0): void
    {
        $sql = "SELECT id, event_key, idempotency_key, erp_sync_status
                FROM `" . $this->tableName('manufacturing_callback_inbox') . "`
                WHERE brand_id = ? AND integration_link_id = ?
                  AND inventory_state_applied = 1
                  AND erp_sync_status IN ('pending','failed')";
        $params = array($brandId, $linkId);
        if ($currentCallbackId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $currentCallbackId;
        }
        $sql .= ' ORDER BY id ASC LIMIT 1';

        $pending = $this->fetchOne($sql, $params);
        if (!empty($pending['id'])) {
            throw new RuntimeException(
                'A previous Manufacturing callback is waiting for ERP synchronization and must be retried first.'
            );
        }
    }

    protected function validateEventTransition(array $link, string $eventKey): void
    {
        $manufacturingStatus = strtolower((string) ($link['manufacturing_status'] ?? 'requested'));
        $productionStatus = strtolower((string) ($link['production_status'] ?? 'not_started'));

        $terminal = array('cancelled', 'failed');
        if (in_array($manufacturingStatus, $terminal, true) || in_array($productionStatus, $terminal, true)) {
            throw new RuntimeException('The Manufacturing handoff is already in a terminal state.');
        }

        if ($eventKey === 'manufacturing.requirement.accepted'
            && !in_array($manufacturingStatus, array('requested', 'waiting_for_manufacturing_module', 'sent_waiting_acceptance'), true)) {
            throw new RuntimeException('The Manufacturing requirement can no longer be accepted at its current stage.');
        }
        if ($eventKey === 'manufacturing.requirement.rejected'
            && !in_array($productionStatus, array('not_started'), true)) {
            throw new RuntimeException('The Manufacturing requirement cannot be rejected after production planning has started.');
        }
        if ($eventKey === 'manufacturing.production_order.created'
            && !in_array($manufacturingStatus, array('requested', 'accepted', 'planning', 'waiting_for_materials'), true)) {
            throw new RuntimeException('A production order cannot be linked at the current Manufacturing stage.');
        }
        if ($eventKey === 'manufacturing.material_readiness.updated'
            && !in_array($productionStatus, array('planned', 'released'), true)) {
            throw new RuntimeException('Material readiness can be updated only for a planned or released production order.');
        }
        if ($eventKey === 'manufacturing.material_issue.requested'
            && !in_array($productionStatus, array('planned', 'released'), true)) {
            throw new RuntimeException('The initial material issue must be requested before production starts.');
        }
        if ($eventKey === 'manufacturing.additional_material.requested'
            && !in_array($productionStatus, array('in_progress', 'partially_completed'), true)) {
            throw new RuntimeException('Additional material requires an in-progress production order.');
        }
        if ($eventKey === 'manufacturing.substitution.requested'
            && !in_array($productionStatus, array('planned', 'released', 'in_progress', 'partially_completed'), true)) {
            throw new RuntimeException('Material substitution is not available at the current production stage.');
        }
        if ($eventKey === 'manufacturing.production.started'
            && !in_array($productionStatus, array('not_started', 'planned', 'released'), true)) {
            throw new RuntimeException('Production cannot be started from the current production status.');
        }
        if ($eventKey === 'manufacturing.production.started') {
            $inventoryReadiness = strtolower((string) ($link['material_readiness_status'] ?? 'not_checked'));
            $issueStatus = strtolower((string) ($link['material_issue_status'] ?? 'not_requested'));
            if (!in_array($inventoryReadiness, array('fully_reserved', 'fully_issued', 'reconciled'), true)) {
                throw new RuntimeException('Inventory materials must be fully reserved or issued before production starts.');
            }
            if (!in_array($issueStatus, array('issued', 'not_required', 'reconciled'), true)) {
                throw new RuntimeException('Inventory must complete or waive the production material issue before production starts.');
            }
        }
        if ($eventKey === 'manufacturing.production.partially_completed'
            && !in_array($productionStatus, array('in_progress', 'partially_completed'), true)) {
            throw new RuntimeException('Partial completion requires an in-progress production order.');
        }
        if ($eventKey === 'manufacturing.production.completed'
            && !in_array($productionStatus, array('in_progress', 'partially_completed'), true)) {
            throw new RuntimeException('Production completion requires an in-progress or partially completed order.');
        }
        if ($eventKey === 'manufacturing.production.completed'
            && in_array(strtolower((string) ($link['material_issue_status'] ?? '')), array('requested','additional_requested','picking','staged'), true)) {
            throw new RuntimeException('Pending production material issues must be resolved before production completion.');
        }
        if (in_array($eventKey, array('manufacturing.material_return.requested', 'manufacturing.scrap.recorded'), true)
            && !in_array($productionStatus, array('in_progress', 'partially_completed', 'completed'), true)) {
            throw new RuntimeException('Production material return/scrap requires an active or completed production order.');
        }
        if ($eventKey === 'manufacturing.finished_goods.receipt_requested'
            && !in_array($productionStatus, array('completed'), true)) {
            throw new RuntimeException('Finished-goods receipt can be requested only after production completion.');
        }
        if ($eventKey === 'manufacturing.production.cancelled'
            && in_array($productionStatus, array('completed', 'closed'), true)) {
            throw new RuntimeException('A completed production order cannot be cancelled through this callback.');
        }
    }

    protected function statusRank(string $status): int
    {
        $map = array(
            'not_required' => 0,
            'not_started' => 10,
            'requested' => 10,
            'waiting_for_manufacturing_module' => 10,
            'sent_waiting_acceptance' => 10,
            'accepted' => 20,
            'planning' => 30,
            'planned' => 30,
            'waiting_for_materials' => 35,
            'materials_partially_ready' => 36,
            'materials_ready' => 37,
            'released' => 40,
            'in_production' => 50,
            'in_progress' => 50,
            'partially_completed' => 60,
            'completed' => 70,
            'closed' => 80,
            'cancelled' => 90,
            'failed' => 90,
            'rejected' => 90,
        );
        return $map[strtolower(trim($status))] ?? 0;
    }

    protected function assertCallbackMatchesLink(array $link, array $payload): void
    {
        $references = isset($payload['references']) && is_array($payload['references']) ? $payload['references'] : array();
        $checks = array(
            'original_request_id' => array((int) ($references['original_request_id'] ?? 0), (int) ($link['erp_request_id'] ?? 0)),
            'original_request_item_id' => array((int) ($references['original_request_item_id'] ?? 0), (int) ($link['erp_request_item_id'] ?? 0)),
            'finished_item_id' => array((int) ($references['finished_item_id'] ?? ($payload['finished_item_id'] ?? 0)), (int) ($link['finished_item_id'] ?? 0)),
        );
        foreach ($checks as $name => $values) {
            if ($values[0] > 0 && $values[1] > 0 && $values[0] !== $values[1]) {
                throw new RuntimeException('Manufacturing callback ' . $name . ' does not match the Inventory handoff.');
            }
        }

        $payloadBranchId = \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? 0);
        $linkBranchId = \App\Services\ERP\FactorBranchId::normalize($link['branch_id'] ?? 0);
        if ((\App\Services\ERP\FactorBranchId::normalize($payloadBranchId) !== '') && (\App\Services\ERP\FactorBranchId::normalize($linkBranchId) !== '') && $payloadBranchId !== $linkBranchId) {
            throw new RuntimeException('Manufacturing callback branch_id does not match the Inventory handoff.');
        }

        $incomingRequirementId = $this->externalId($payload, 'manufacturing_requirement_id');
        $linkedRequirementId = trim((string) ($link['external_requirement_id'] ?? ''));
        if ($incomingRequirementId !== null && $linkedRequirementId !== '' && !hash_equals($linkedRequirementId, $incomingRequirementId)) {
            throw new RuntimeException('Manufacturing requirement reference does not match the existing Inventory link.');
        }
        $incomingOrderId = $this->externalId($payload, 'production_order_id');
        $linkedOrderId = trim((string) ($link['external_production_order_id'] ?? ''));
        if ($incomingOrderId !== null && $linkedOrderId !== '' && !hash_equals($linkedOrderId, $incomingOrderId)) {
            throw new RuntimeException('Production order reference does not match the existing Inventory link.');
        }

        $correlation = trim((string) ($payload['correlation_id'] ?? ''));
        $expectedCorrelation = trim((string) ($link['correlation_id'] ?? ''));
        if ($correlation !== '' && $expectedCorrelation !== '' && !hash_equals($expectedCorrelation, $correlation)) {
            throw new RuntimeException('Manufacturing callback correlation_id does not match the Inventory handoff.');
        }
    }

    protected function validateEventPayload(string $brandId, string $eventKey, array $payload): void
    {
        $requirementId = $this->externalId($payload, 'manufacturing_requirement_id');
        $requirementNo = $this->externalString($payload, 'manufacturing_requirement_no');
        $orderId = $this->externalId($payload, 'production_order_id');
        $orderNo = $this->externalString($payload, 'production_order_no');
        $hasRequirement = $requirementId !== null || $requirementNo !== null;
        $hasOrder = $orderId !== null || $orderNo !== null;

        if (in_array($eventKey, array('manufacturing.requirement.accepted', 'manufacturing.requirement.rejected'), true) && !$hasRequirement) {
            throw new RuntimeException('Manufacturing requirement ID or number is required for this callback.');
        }
        if ($eventKey === 'manufacturing.requirement.rejected' && trim((string) ($payload['reason'] ?? '')) === '') {
            throw new RuntimeException('A rejection reason is required.');
        }
        if ($eventKey === 'manufacturing.production_order.created' && !$hasOrder) {
            throw new RuntimeException('Production order ID or number is required.');
        }

        $orderEvents = array(
            'manufacturing.material_readiness.updated',
            'manufacturing.material_issue.requested',
            'manufacturing.additional_material.requested',
            'manufacturing.substitution.requested',
            'manufacturing.production.started',
            'manufacturing.production.partially_completed',
            'manufacturing.production.completed',
            'manufacturing.finished_goods.receipt_requested',
            'manufacturing.material_return.requested',
            'manufacturing.scrap.recorded',
            'manufacturing.production.cancelled',
            'manufacturing.production.failed',
        );
        if (in_array($eventKey, $orderEvents, true) && !$hasOrder) {
            throw new RuntimeException('Production order ID or number is required for this callback.');
        }

        if ($eventKey === 'manufacturing.material_readiness.updated') {
            $status = $payload['material_readiness_status'] ?? (($payload['status']['material_readiness_status'] ?? null));
            if ($status === null || trim((string) $status) === '') {
                throw new RuntimeException('material_readiness_status is required.');
            }
            $this->materialReadinessStatus($status);
        }

        $quantities = isset($payload['quantities']) && is_array($payload['quantities']) ? $payload['quantities'] : array();
        if ($eventKey === 'manufacturing.production.partially_completed'
            && (float) ($quantities['completed_qty'] ?? 0) <= 0) {
            throw new RuntimeException('A positive completed_qty is required for partial completion.');
        }
        if ($eventKey === 'manufacturing.production.completed'
            && (float) ($quantities['completed_qty'] ?? 0) <= 0) {
            throw new RuntimeException('A positive completed_qty is required for production completion.');
        }
        if ($eventKey === 'manufacturing.production.completed'
            || $eventKey === 'manufacturing.finished_goods.receipt_requested') {
            $completedQty = max((float) ($quantities['completed_qty'] ?? 0), 0);
            $acceptedQty = max((float) ($quantities['accepted_qty'] ?? 0), 0);
            $rejectedQty = max((float) ($quantities['rejected_qty'] ?? 0), 0);
            $reworkQty = max((float) ($quantities['rework_qty'] ?? 0), 0);
            if ($completedQty > 0 && ($acceptedQty + $rejectedQty + $reworkQty) > ($completedQty + 0.0001)) {
                throw new RuntimeException('Accepted, rejected, and rework quantities cannot exceed completed_qty.');
            }
        }

        if ($eventKey === 'manufacturing.finished_goods.receipt_requested') {
            if ((float) ($quantities['accepted_qty'] ?? 0) <= 0) {
                throw new RuntimeException('A positive accepted_qty is required for a finished-goods receipt request.');
            }
            $destination = isset($payload['destination']) && is_array($payload['destination']) ? $payload['destination'] : array();
            if ((int) ($destination['warehouse_id'] ?? 0) <= 0) {
                throw new RuntimeException('Destination warehouse_id is required for a finished-goods receipt request.');
            }
            $this->assertWarehouseBelongsToBrand($brandId, (int) $destination['warehouse_id']);
            $destinationLocationId = (int) ($destination['location_id'] ?? 0);
            if ($destinationLocationId > 0) {
                $this->assertLocationBelongsToWarehouse(
                    $brandId,
                    (int) $destination['warehouse_id'],
                    $destinationLocationId
                );
            }
        }

        if ($eventKey === 'manufacturing.material_issue.requested') {
            $issue = isset($payload['material_issue']) && is_array($payload['material_issue'])
                ? $payload['material_issue']
                : array();
            if ((int) ($issue['source_warehouse_id'] ?? 0) <= 0) {
                throw new RuntimeException('material_issue.source_warehouse_id is required.');
            }
            $this->assertWarehouseBelongsToBrand($brandId, (int) $issue['source_warehouse_id']);
            $stagingLocationId = (int) ($issue['production_staging_location_id'] ?? 0);
            if ($stagingLocationId > 0) {
                $this->assertLocationBelongsToWarehouse(
                    $brandId,
                    (int) $issue['source_warehouse_id'],
                    $stagingLocationId
                );
            }
            $this->validateMaterialLines($brandId, $issue['lines'] ?? array(), 'material_issue.lines');
        }

        if ($eventKey === 'manufacturing.additional_material.requested') {
            $request = isset($payload['additional_material']) && is_array($payload['additional_material'])
                ? $payload['additional_material']
                : array();
            if (trim((string) ($request['reason'] ?? '')) === '') {
                throw new RuntimeException('additional_material.reason is required.');
            }
            $this->validateMaterialLines($brandId, $request['lines'] ?? array(), 'additional_material.lines');
        }

        if ($eventKey === 'manufacturing.substitution.requested') {
            $substitution = isset($payload['substitution']) && is_array($payload['substitution'])
                ? $payload['substitution']
                : array();
            if ((int) ($substitution['original_component_item_id'] ?? 0) <= 0
                || (int) ($substitution['substitute_component_item_id'] ?? 0) <= 0) {
                throw new RuntimeException('Substitution requires original and substitute component Item Master IDs.');
            }
            $this->assertActiveInventoryItem($brandId, (int) $substitution['original_component_item_id']);
            $this->assertActiveInventoryItem($brandId, (int) $substitution['substitute_component_item_id']);
            if ((float) ($substitution['quantity'] ?? 0) <= 0) {
                throw new RuntimeException('Substitution quantity must be greater than zero.');
            }
            if (trim((string) ($substitution['reason'] ?? '')) === '') {
                throw new RuntimeException('Substitution reason is required.');
            }
        }

        if ($eventKey === 'manufacturing.material_return.requested') {
            $return = isset($payload['material_return']) && is_array($payload['material_return'])
                ? $payload['material_return']
                : array();
            $returnWarehouseId = (int) ($return['destination_warehouse_id'] ?? 0);
            if ($returnWarehouseId <= 0) {
                throw new RuntimeException('material_return.destination_warehouse_id is required.');
            }
            $this->assertWarehouseBelongsToBrand($brandId, $returnWarehouseId);
            $returnLocationId = (int) ($return['destination_location_id'] ?? 0);
            if ($returnLocationId > 0) {
                $this->assertLocationBelongsToWarehouse($brandId, $returnWarehouseId, $returnLocationId);
            }
            $this->validateMaterialLines($brandId, $return['lines'] ?? array(), 'material_return.lines');
        }

        if ($eventKey === 'manufacturing.scrap.recorded') {
            $scrap = isset($payload['scrap']) && is_array($payload['scrap'])
                ? $payload['scrap']
                : array();
            if (trim((string) ($scrap['reason'] ?? '')) === '') {
                throw new RuntimeException('Scrap reason is required.');
            }
            $this->validateMaterialLines($brandId, $scrap['lines'] ?? array(), 'scrap.lines');
        }
    }

    protected function validateMaterialLines(string $brandId, $lines, string $field): void
    {
        if (!is_array($lines) || empty($lines)) {
            throw new RuntimeException($field . ' must contain at least one material line.');
        }

        foreach (array_values($lines) as $index => $line) {
            if (!is_array($line)) {
                throw new RuntimeException($field . '[' . $index . '] must be an object.');
            }
            $itemId = (int) ($line['component_item_id'] ?? 0);
            if ($itemId <= 0) {
                throw new RuntimeException($field . '[' . $index . '].component_item_id is required.');
            }
            $this->assertActiveInventoryItem($brandId, $itemId);

            $qty = $line['quantity'] ?? ($line['required_qty'] ?? ($line['return_qty'] ?? ($line['scrap_qty'] ?? 0)));
            if ((float) $qty <= 0) {
                throw new RuntimeException($field . '[' . $index . '] quantity must be greater than zero.');
            }
        }
    }

    protected function assertErpRequestReferences(
        string $brandId,
        int $requestId,
        int $requestItemId,
        int $finishedItemId,
        $mirBranchId
    ): void {
        $row = $this->erpFetchOne(
            "SELECT r.id AS request_id, r.branch_id, r.status AS request_record_status,
                    ri.id AS request_item_id, ri.item_reference_id, ri.status AS item_record_status
             FROM erp_requests r
             INNER JOIN erp_request_items ri
                ON ri.request_id = r.id AND ri.brand_id = r.brand_id
             WHERE r.id = ? AND ri.id = ? AND r.brand_id = ?
               AND r.status <> 'deleted' AND ri.status <> 'deleted'
             LIMIT 1",
            array($requestId, $requestItemId, $brandId)
        );
        if (empty($row['request_id']) || empty($row['request_item_id'])) {
            throw new RuntimeException('The Manufacturing handoff original ERP request or request item was not found.');
        }
        $requestBranchId = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? 0);
        if ((\App\Services\ERP\FactorBranchId::normalize($mirBranchId) !== '') && (\App\Services\ERP\FactorBranchId::normalize($requestBranchId) !== '') && $mirBranchId !== $requestBranchId) {
            throw new RuntimeException('The Manufacturing MIR branch does not match the original ERP request branch.');
        }
        $requestItemReferenceId = (int) ($row['item_reference_id'] ?? 0);
        if ($requestItemReferenceId > 0 && $requestItemReferenceId !== $finishedItemId) {
            throw new RuntimeException('The Manufacturing handoff finished item does not match the original ERP request item.');
        }
    }

    protected function assertManufacturingHandoffReferences(
        string $brandId,
        int $finishedItemId,
        int $bomId,
        int $bomVersionId
    ): void {
        $item = $this->fetchOne(
            "SELECT id, is_manufacturable, status FROM `" . $this->tableName('items') . "`
             WHERE id = ? AND brand_id = ? LIMIT 1",
            array($finishedItemId, $brandId)
        );
        if (empty($item['id']) || (string) ($item['status'] ?? '') !== 'active' || empty($item['is_manufacturable'])) {
            throw new RuntimeException('The Manufacturing handoff finished item must be an active manufacturable Item Master.');
        }
        if ($bomId <= 0) {
            throw new RuntimeException('A BOM header reference is required for the Manufacturing handoff.');
        }

        $bom = $this->fetchOne(
            "SELECT b.id, b.output_item_id, b.status AS bom_status,
                    v.id AS version_id, v.status AS version_status,
                    v.effective_from, v.effective_to
             FROM `" . $this->tableName('boms') . "` b
             INNER JOIN `" . $this->tableName('bom_versions') . "` v
                ON v.bom_id = b.id AND v.brand_id = b.brand_id
             WHERE b.id = ? AND v.id = ? AND b.brand_id = ?
             LIMIT 1",
            array($bomId, $bomVersionId, $brandId)
        );
        if (empty($bom['id'])
            || (int) ($bom['output_item_id'] ?? 0) !== $finishedItemId
            || (string) ($bom['bom_status'] ?? '') !== 'active'
            || (string) ($bom['version_status'] ?? '') !== 'approved') {
            throw new RuntimeException('The Manufacturing handoff BOM/version is not an approved active BOM for the finished item.');
        }

        $today = $this->today();
        if (!empty($bom['effective_from']) && (string) $bom['effective_from'] > $today) {
            throw new RuntimeException('The Manufacturing handoff BOM version is not yet effective.');
        }
        if (!empty($bom['effective_to']) && (string) $bom['effective_to'] < $today) {
            throw new RuntimeException('The Manufacturing handoff BOM version has expired.');
        }

        $coverage = $this->fetchOne(
            "SELECT
                COUNT(*) AS component_count,
                SUM(CASE WHEN i.id IS NULL OR i.status <> 'active' OR i.brand_id <> ? THEN 1 ELSE 0 END) AS invalid_components
             FROM `" . $this->tableName('bom_version_lines') . "` l
             LEFT JOIN `" . $this->tableName('items') . "` i
                ON i.id = l.component_item_id
             WHERE l.brand_id = ? AND l.bom_version_id = ?",
            array($brandId, $brandId, $bomVersionId)
        );
        if ((int) ($coverage['component_count'] ?? 0) <= 0) {
            throw new RuntimeException('The approved BOM version has no component lines.');
        }
        if ((int) ($coverage['invalid_components'] ?? 0) > 0) {
            throw new RuntimeException('The approved BOM version contains inactive, missing, or foreign-brand components.');
        }
    }

    protected function assertActiveInventoryItem(string $brandId, int $itemId): void
    {
        $row = $this->fetchOne(
            "SELECT id, is_stockable FROM `" . $this->tableName('items') . "`
             WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($itemId, $brandId)
        );
        if (empty($row['id']) || empty($row['is_stockable'])) {
            throw new RuntimeException('Manufacturing callback references an inactive, non-stockable, missing, or foreign-brand Item Master.');
        }
    }

    protected function assertWarehouseBelongsToBrand(string $brandId, int $warehouseId): void
    {
        $row = $this->fetchOne(
            "SELECT id FROM `" . $this->tableName('warehouses') . "`
             WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($row['id'])) {
            throw new RuntimeException('Manufacturing callback references an inactive, missing, or foreign-brand warehouse.');
        }
    }

    protected function assertLocationBelongsToWarehouse(
        string $brandId,
        int $warehouseId,
        int $locationId
    ): void {
        $row = $this->fetchOne(
            "SELECT id FROM `" . $this->tableName('locations') . "`
             WHERE id = ? AND brand_id = ? AND warehouse_id = ? AND status = 'active' LIMIT 1",
            array($locationId, $brandId, $warehouseId)
        );
        if (empty($row['id'])) {
            throw new RuntimeException('Manufacturing callback references an inactive, missing, or mismatched warehouse location.');
        }
    }

    protected function authorizeCallback(array $context, array $settings, string $integrationKey): void
    {
        if ((string) ($settings['integration_mode'] ?? 'disabled') === 'disabled' || empty($settings['callbacks_enabled'])) {
            throw new RuntimeException('Manufacturing callbacks are disabled for this Inventory scope.');
        }

        $permissions = isset($context['permissions']) && is_array($context['permissions']) ? $context['permissions'] : array();
        $trustedUser = !empty($context['user_id'])
            && (in_array('inventory.*', $permissions, true)
                || in_array('inventory.settings.manage', $permissions, true)
                || in_array('inventory.integrations.manage', $permissions, true));

        if (!$trustedUser) {
            $expected = trim((string) ($settings['shared_key_hash'] ?? ''));
            if ($expected === '' || trim($integrationKey) === '' || !hash_equals($expected, hash('sha256', trim($integrationKey)))) {
                throw new RuntimeException('Manufacturing callback authentication failed.');
            }
        }
    }

    protected function markCallbackProcessed(int $callbackId, string $brandId, array $result): void
    {
        $this->updateRows($this->tableName('manufacturing_callback_inbox'), array(
            'processing_status' => 'processed',
            'response_json' => $this->encodeJson($result),
            'error_message' => null,
            'processed_at' => $this->now(),
        ), array('id' => $callbackId, 'brand_id' => $brandId));
    }

    protected function eventDefinitions(): array
    {
        return array(
            'manufacturing.requirement.accepted' => array(
                'title' => 'Manufacturing requirement accepted',
                'note' => 'Manufacturing accepted the Inventory production requirement.',
                'integration_status' => 'accepted',
                'manufacturing_status' => 'accepted',
                'production_status' => 'not_started',
                'line_status' => 'accepted',
                'mir_request_status' => 'approved',
                'mir_fulfillment_status' => 'accepted',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.requirement.rejected' => array(
                'title' => 'Manufacturing requirement rejected',
                'note' => 'Manufacturing rejected the Inventory production requirement.',
                'integration_status' => 'rejected',
                'manufacturing_status' => 'rejected',
                'production_status' => 'not_started',
                'line_status' => 'rejected',
                'mir_request_status' => 'rejected',
                'mir_fulfillment_status' => 'rejected',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.production_order.created' => array(
                'title' => 'Production order created',
                'note' => 'Manufacturing created a production order for the requirement.',
                'integration_status' => 'production_planned',
                'manufacturing_status' => 'planning',
                'production_status' => 'planned',
                'line_status' => 'planning',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'planning',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.material_readiness.updated' => array(
                'title' => 'Material readiness updated',
                'note' => 'Manufacturing updated material readiness for the production order.',
                'integration_status' => 'production_planned',
                'manufacturing_status' => 'waiting_for_materials',
                'production_status' => 'planned',
                'line_status' => 'waiting_for_materials',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'waiting_for_materials',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.material_issue.requested' => array(
                'title' => 'Material issue requested',
                'note' => 'Manufacturing requested materials from Inventory for production.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'waiting_for_materials',
                'production_status' => 'planned',
                'line_status' => 'material_issue_requested',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'material_issue_requested',
                'material_issue_status' => 'requested',
                'requires_inventory_execution' => true,
                'inventory_action' => 'production_material_issue',
            ),
            'manufacturing.additional_material.requested' => array(
                'title' => 'Additional material requested',
                'note' => 'Manufacturing requested additional production material.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'in_production',
                'production_status' => 'in_progress',
                'line_status' => 'additional_material_requested',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'additional_material_requested',
                'material_issue_status' => 'additional_requested',
                'requires_inventory_execution' => true,
                'inventory_action' => 'additional_production_material_issue',
            ),
            'manufacturing.substitution.requested' => array(
                'title' => 'Material substitution requested',
                'note' => 'Manufacturing requested approval for a BOM component substitution.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'waiting_for_materials',
                'production_status' => 'planned',
                'line_status' => 'substitution_requested',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'substitution_requested',
                'requires_inventory_execution' => true,
                'inventory_action' => 'material_substitution_review',
            ),
            'manufacturing.production.started' => array(
                'title' => 'Production started',
                'note' => 'Manufacturing started production.',
                'integration_status' => 'in_production',
                'manufacturing_status' => 'in_production',
                'production_status' => 'in_progress',
                'line_status' => 'in_progress',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'in_progress',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.production.partially_completed' => array(
                'title' => 'Production partially completed',
                'note' => 'Manufacturing reported partial production output.',
                'integration_status' => 'partially_completed',
                'manufacturing_status' => 'partially_completed',
                'production_status' => 'partially_completed',
                'line_status' => 'partially_completed',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'partially_completed',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.production.completed' => array(
                'title' => 'Production completed',
                'note' => 'Manufacturing completed production; Inventory receipt is still required.',
                'integration_status' => 'awaiting_production_receipt',
                'manufacturing_status' => 'completed',
                'production_status' => 'completed',
                'line_status' => 'awaiting_inventory_receipt',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'awaiting_inventory_receipt',
                'production_receipt_status' => 'awaiting_request',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.finished_goods.receipt_requested' => array(
                'title' => 'Finished-goods receipt requested',
                'note' => 'Manufacturing requested an Inventory production receipt for accepted output.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'completed',
                'production_status' => 'completed',
                'line_status' => 'production_receipt_requested',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'production_receipt_requested',
                'production_receipt_status' => 'requested',
                'requires_inventory_execution' => true,
                'inventory_action' => 'production_finished_goods_receipt',
            ),
            'manufacturing.material_return.requested' => array(
                'title' => 'Production material return requested',
                'note' => 'Manufacturing requested return of unused production material to Inventory.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'in_production',
                'production_status' => 'in_progress',
                'line_status' => 'material_return_requested',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'material_return_requested',
                'requires_inventory_execution' => true,
                'inventory_action' => 'production_material_return',
            ),
            'manufacturing.scrap.recorded' => array(
                'title' => 'Manufacturing scrap reported',
                'note' => 'Manufacturing reported production scrap for Inventory reconciliation.',
                'integration_status' => 'pending_inventory_action',
                'manufacturing_status' => 'in_production',
                'production_status' => 'in_progress',
                'line_status' => 'scrap_reconciliation_pending',
                'mir_request_status' => 'processing',
                'mir_fulfillment_status' => 'scrap_reconciliation_pending',
                'requires_inventory_execution' => true,
                'inventory_action' => 'production_scrap_reconciliation',
            ),
            'manufacturing.production.cancelled' => array(
                'title' => 'Production cancelled',
                'note' => 'Manufacturing cancelled the production requirement/order.',
                'integration_status' => 'cancelled',
                'manufacturing_status' => 'cancelled',
                'production_status' => 'cancelled',
                'line_status' => 'cancelled',
                'mir_request_status' => 'cancelled',
                'mir_fulfillment_status' => 'cancelled',
                'requires_inventory_execution' => false,
            ),
            'manufacturing.production.failed' => array(
                'title' => 'Production failed',
                'note' => 'Manufacturing reported a production failure.',
                'integration_status' => 'failed',
                'manufacturing_status' => 'failed',
                'production_status' => 'failed',
                'line_status' => 'failed',
                'mir_request_status' => 'failed',
                'mir_fulfillment_status' => 'failed',
                'requires_inventory_execution' => false,
            ),
        );
    }

    protected function capabilityDefinitions(): array
    {
        return array(
            'requirement_handoff' => array('implemented' => true, 'stock_effect' => false, 'default_enabled' => true),
            'status_callbacks' => array('implemented' => true, 'stock_effect' => false, 'default_enabled' => false),
            'callback_idempotency' => array('implemented' => true, 'stock_effect' => false, 'default_enabled' => true),
            'production_order_reference' => array('implemented' => true, 'stock_effect' => false, 'default_enabled' => true),
            'component_reservation' => array('implemented' => false, 'future_owner' => 'inventory', 'default_enabled' => false),
            'material_issue_to_wip' => array('implemented' => false, 'future_owner' => 'inventory', 'default_enabled' => false),
            'material_consumption' => array('implemented' => false, 'future_owner' => 'manufacturing_with_inventory_reconciliation', 'default_enabled' => false),
            'material_return' => array('implemented' => false, 'future_owner' => 'inventory', 'default_enabled' => false),
            'scrap_reconciliation' => array('implemented' => false, 'future_owner' => 'inventory_and_manufacturing', 'default_enabled' => false),
            'production_receipt' => array('implemented' => false, 'future_owner' => 'inventory', 'default_enabled' => false),
            'finished_goods_request_allocation' => array('implemented' => false, 'future_owner' => 'inventory', 'default_enabled' => false),
        );
    }

    protected function normalizeCapabilities(array $input): array
    {
        $definitions = $this->capabilityDefinitions();
        $result = array();
        foreach ($definitions as $key => $definition) {
            $value = $input[$key] ?? null;
            if (is_array($value)) {
                $enabled = array_key_exists('enabled', $value)
                    ? !empty($value['enabled'])
                    : !empty($definition['default_enabled']);
            } elseif ($value !== null) {
                $enabled = !empty($value);
            } else {
                $enabled = !empty($definition['default_enabled']);
            }
            $result[$key] = array(
                'enabled' => $enabled,
                'implemented' => !empty($definition['implemented']),
            );
        }
        // Stock-impacting capabilities remain disabled in readiness v1.
        foreach (array('component_reservation','material_issue_to_wip','material_consumption','material_return','scrap_reconciliation','production_receipt','finished_goods_request_allocation') as $key) {
            $result[$key]['enabled'] = false;
        }
        return $result;
    }

    protected function defaultSettings(string $brandId, $branchId): array
    {
        return array(
            'brand_id' => $brandId,
            'branch_id' => max($branchId, 0),
            'integration_mode' => 'disabled',
            'callbacks_enabled' => 0,
            'shared_key_hash' => null,
            'allowed_source_module' => 'manufacturing',
            'handoff_schema_version' => self::HANDOFF_SCHEMA_VERSION,
            'callback_schema_version' => self::CALLBACK_SCHEMA_VERSION,
            'capabilities_json' => $this->encodeJson($this->normalizeCapabilities(array())),
            'status' => 'active',
            'created_by_user_id' => null,
            'updated_by_user_id' => null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
            'capabilities' => $this->normalizeCapabilities(array()),
        );
    }

    protected function decodeSettings(array $row): array
    {
        $row['callbacks_enabled'] = (int) ($row['callbacks_enabled'] ?? 0);
        $row['capabilities'] = $this->decodeJson((string) ($row['capabilities_json'] ?? ''));
        if (empty($row['capabilities'])) {
            $row['capabilities'] = $this->normalizeCapabilities(array());
        }
        return $row;
    }

    protected function formatLink(array $row): array
    {
        if (empty($row)) {
            return array();
        }
        $row['production_qty'] = (float) ($row['production_qty'] ?? 0);
        $row['reported_completed_qty'] = (float) ($row['reported_completed_qty'] ?? 0);
        $row['reported_accepted_qty'] = (float) ($row['reported_accepted_qty'] ?? 0);
        $row['reported_rejected_qty'] = (float) ($row['reported_rejected_qty'] ?? 0);
        $row['reported_rework_qty'] = (float) ($row['reported_rework_qty'] ?? 0);
        $row['callback_count'] = (int) ($row['callback_count'] ?? 0);
        $row['payload_snapshot'] = $this->decodeJson((string) ($row['payload_snapshot_json'] ?? ''));
        $row['latest_response'] = $this->decodeJson((string) ($row['latest_response_json'] ?? ''));
        return $row;
    }

    protected function readinessStatus(float $percent): string
    {
        if ($percent >= 99.999) {
            return 'fully_available';
        }
        if ($percent > 0) {
            return 'partially_available';
        }
        return 'shortage';
    }

    protected function materialReadinessStatus($value): string
    {
        $status = strtolower(trim((string) $value));
        $allowed = array(
            'not_checked',
            'shortage',
            'procuring',
            'partially_available',
            'materials_partially_ready',
            'fully_available',
            'materials_ready',
            'fully_reserved',
            'partially_issued',
            'fully_issued',
            'reconciled',
        );
        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Unsupported material_readiness_status.');
        }
        return $status;
    }

    protected function externalId(array $payload, string $key): ?string
    {
        $references = isset($payload['references']) && is_array($payload['references']) ? $payload['references'] : array();
        $value = $payload[$key] ?? ($references[$key] ?? null);
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        return substr(trim((string) $value), 0, 120);
    }

    protected function externalString(array $payload, string $key): ?string
    {
        return $this->externalId($payload, $key);
    }

    protected function normalizeForHash($value)
    {
        if (!is_array($value)) {
            return $value;
        }
        if ($this->isAssoc($value)) {
            ksort($value);
        }
        foreach ($value as $key => $item) {
            $value[$key] = $this->normalizeForHash($item);
        }
        return $value;
    }

    protected function isAssoc(array $array): bool
    {
        if ($array === array()) {
            return false;
        }
        return array_keys($array) !== range(0, count($array) - 1);
    }

    protected function encodeJson($value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json !== false ? $json : '{}';
    }

    protected function decodeJson(string $json): array
    {
        if (trim($json) === '') {
            return array();
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Inventory brand context is required.');
        }
        return $brandId;
    }

    protected function requireSchema(): void
    {
        $schema = $this->schemaStatus();
        if (!$schema['ready']) {
            throw new RuntimeException('Install the Manufacturing Integration Readiness SQL patch first. Missing: ' . implode(', ', $schema['missing_tables']));
        }
    }

    protected function inventoryTableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    protected function erpFetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->erpPrepareAndExecute($sql, $params);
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

    protected function erpFetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->erpFetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    protected function erpInsertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }
        $columns = array_keys($data);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $columns) . '`) VALUES (' . $placeholders . ')';
        $stmt = $this->erpPrepareAndExecute($sql, array_values($data));
        if (!$stmt) {
            return 0;
        }
        $id = (int) $this->erpDb->insert_id;
        $stmt->close();
        return $id;
    }

    protected function erpUpdateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }
        $set = array();
        foreach (array_keys($data) as $column) {
            $set[] = '`' . $column . '` = ?';
        }
        $conditions = array();
        foreach (array_keys($where) as $column) {
            $conditions[] = '`' . $column . '` = ?';
        }
        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $set) . ' WHERE ' . implode(' AND ', $conditions);
        $stmt = $this->erpPrepareAndExecute($sql, array_merge(array_values($data), array_values($where)));
        if (!$stmt) {
            return false;
        }
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();
        return $ok;
    }

    protected function erpPrepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->erpDb->prepare($sql);
        if (!$stmt) {
            log_message('error', 'Manufacturing integration ERP prepare failed: ' . $this->erpDb->error . ' SQL: ' . $sql);
            return null;
        }
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
            }
            $bind = array($types);
            foreach ($params as $key => $value) {
                $bind[] = &$params[$key];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }
        if (!$stmt->execute()) {
            log_message('error', 'Manufacturing integration ERP execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }
        return $stmt;
    }
}

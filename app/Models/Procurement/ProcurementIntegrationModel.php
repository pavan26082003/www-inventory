<?php

namespace App\Models\Procurement;

/**
 * Module subscription and outbound integration policy for Procurement.
 * Supports standalone procurement, internal ERP modules, and external integrations.
 */
class ProcurementIntegrationModel extends ProcurementWorkflowBaseModel
{
    private $subscriptionTableReady = null;
    private $localSettingsTableReady = null;

    public function contextFromUser($user)
    {
        return array(
            'brand_id' => $this->brandId($user),
            'branch_id' => $this->branchId($user),
            'user_id' => $this->userId($user),
            'actor_tag' => $this->actorTagFromUser($user),
        );
    }

    private function actorTagFromUser($user)
    {
        if (!is_array($user)) {
            return null;
        }

        foreach (array('actor_tag', 'tag_uid', 'user_tag_uid') as $key) {
            if (!empty($user[$key])) {
                $tag = strtoupper(trim((string) $user[$key]));
                return $tag !== '' ? $tag : null;
            }
        }

        $userId = $this->userId($user);
        if ($userId > 0) {
            return 'USR-' . str_pad((string) $userId, 5, '0', STR_PAD_LEFT);
        }

        return null;
    }

    private function moduleCode($module)
    {
        $module = strtoupper(trim((string) $module));
        $module = preg_replace('/[^A-Z0-9_\-]/', '', $module);

        return $module !== '' ? $module : 'PROCUREMENT';
    }

    private function subscriptionTableReady()
    {
        if ($this->subscriptionTableReady !== null) {
            return (bool) $this->subscriptionTableReady;
        }

        if (!$this->erpDb) {
            $this->subscriptionTableReady = false;
            return false;
        }

        try {
            $this->erpDb->table('erp_company_module_subscriptions')->limit(1)->get();
            $this->subscriptionTableReady = true;
        } catch (\Throwable $e) {
            $this->subscriptionTableReady = false;
        }

        return (bool) $this->subscriptionTableReady;
    }

    private function localIntegrationRow(array $ctx, $module)
    {
        if (!$this->localSettingsTableReady()) {
            return null;
        }

        try {
            return $this->db->table('proc_module_integrations')
                ->where('brand_id', (int) ($ctx['brand_id'] ?? 1))
                ->where('module_code', $this->moduleCode($module))
                ->get()
                ->getRowArray();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function ensureLocalIntegrationsTable()
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `proc_module_integrations` (
                `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                `brand_id` bigint UNSIGNED NOT NULL,
                `branch_id` bigint UNSIGNED NOT NULL DEFAULT 0,
                `module_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
                `integration_mode` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
                `endpoint_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `fallback_behavior` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual_queue',
                `meta_json` text COLLATE utf8mb4_unicode_ci,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_proc_module_integrations` (`brand_id`,`branch_id`,`module_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->localSettingsTableReady = true;
            return true;
        } catch (\Throwable $e) {
            $this->localSettingsTableReady = false;
            return false;
        }
    }

    private function localSettingsTableReady()
    {
        if ($this->localSettingsTableReady !== null) {
            return (bool) $this->localSettingsTableReady;
        }

        try {
            $this->db->table('proc_module_integrations')->limit(1)->get();
            $this->localSettingsTableReady = true;
        } catch (\Throwable $e) {
            $this->localSettingsTableReady = $this->ensureLocalIntegrationsTable();
        }

        return (bool) $this->localSettingsTableReady;
    }

    private function subscriptionRow(array $ctx, $module)
    {
        if (!$this->subscriptionTableReady()) {
            return null;
        }

        try {
            $brandId = (int) ($ctx['brand_id'] ?? 1);
            $branchId = (int) ($ctx['branch_id'] ?? 0);

            return $this->erpDb->table('erp_company_module_subscriptions')
                ->where('brand_id', $brandId)
                ->where('module_code', $this->moduleCode($module))
                ->groupStart()
                    ->where('branch_id', $branchId)
                    ->orWhere('branch_id', 0)
                ->groupEnd()
                ->orderBy('branch_id', 'DESC')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function isActiveSubscription($row)
    {
        if (empty($row)) {
            return false;
        }

        $status = strtolower((string) ($row['subscription_status'] ?? 'inactive'));
        if (!in_array($status, array('active', 'trial'), true)) {
            return false;
        }

        $expiresAt = $row['expires_at'] ?? null;
        if ($expiresAt && strtotime((string) $expiresAt) !== false && strtotime((string) $expiresAt) < strtotime(date('Y-m-d 00:00:00'))) {
            return false;
        }

        return true;
    }

    public function moduleSubscription(array $ctx, $module)
    {
        $module = $this->moduleCode($module);
        $local = $this->localIntegrationRow($ctx, $module);
        $row = $this->subscriptionRow($ctx, $module);

        if (!$this->subscriptionTableReady()) {
            return array(
                'module_code' => $module,
                'subscribed' => $module === 'PROCUREMENT',
                'subscription_status' => $module === 'PROCUREMENT' ? 'active' : 'not_configured',
                'integration_mode' => isset($local['integration_mode']) ? $local['integration_mode'] : 'manual',
                'provider_type' => 'none',
                'endpoint_url' => isset($local['endpoint_url']) ? $local['endpoint_url'] : null,
                'fallback_behavior' => isset($local['fallback_behavior']) ? $local['fallback_behavior'] : 'manual_queue',
                'source' => 'fallback_no_erp_subscription_table',
            );
        }

        if (empty($row)) {
            return array(
                'module_code' => $module,
                'subscribed' => false,
                'subscription_status' => 'not_subscribed',
                'integration_mode' => isset($local['integration_mode']) ? $local['integration_mode'] : 'manual',
                'provider_type' => 'none',
                'endpoint_url' => isset($local['endpoint_url']) ? $local['endpoint_url'] : null,
                'fallback_behavior' => isset($local['fallback_behavior']) ? $local['fallback_behavior'] : 'manual_queue',
                'source' => 'erp_subscription_missing',
            );
        }

        $mode = strtolower((string) ($row['integration_mode'] ?? 'manual'));
        if (!in_array($mode, array('manual', 'internal_erp', 'external_api', 'disabled'), true)) {
            $mode = 'manual';
        }

        return array(
            'module_code' => $module,
            'subscribed' => $this->isActiveSubscription($row),
            'subscription_status' => $row['subscription_status'] ?? 'inactive',
            'integration_mode' => $mode,
            'provider_type' => $row['provider_type'] ?? ($mode === 'external_api' ? 'external' : 'internal'),
            'endpoint_url' => $row['endpoint_url'] ?? (isset($local['endpoint_url']) ? $local['endpoint_url'] : null),
            'fallback_behavior' => $row['fallback_behavior'] ?? (isset($local['fallback_behavior']) ? $local['fallback_behavior'] : 'manual_queue'),
            'source' => 'erp_subscription',
        );
    }

    public function subscriptionMatrix(array $ctx)
    {
        $modules = array('PROCUREMENT', 'INVENTORY', 'FINANCE', 'HRMS', 'EXTERNAL_INVENTORY', 'EXTERNAL_FINANCE');
        $out = array();

        foreach ($modules as $module) {
            $out[$module] = $this->moduleSubscription($ctx, $module);
        }

        return $out;
    }

    public function integrationMode(array $ctx, $module)
    {
        $module = $this->moduleCode($module);
        $sub = $this->moduleSubscription($ctx, $module);

        if ($module === 'INVENTORY' && empty($sub['subscribed'])) {
            $external = $this->moduleSubscription($ctx, 'EXTERNAL_INVENTORY');
            if (!empty($external['subscribed']) && ($external['integration_mode'] ?? '') === 'external_api') {
                return array(
                    'mode' => 'external_api',
                    'subscribed' => true,
                    'subscription' => $external,
                    'reason' => 'external_inventory_subscription',
                );
            }
        }

        if ($module === 'FINANCE' && empty($sub['subscribed'])) {
            $external = $this->moduleSubscription($ctx, 'EXTERNAL_FINANCE');
            if (!empty($external['subscribed']) && ($external['integration_mode'] ?? '') === 'external_api') {
                return array(
                    'mode' => 'external_api',
                    'subscribed' => true,
                    'subscription' => $external,
                    'reason' => 'external_finance_subscription',
                );
            }
        }

        if (empty($sub['subscribed'])) {
            return array(
                'mode' => 'manual',
                'subscribed' => false,
                'subscription' => $sub,
                'reason' => 'module_not_subscribed',
            );
        }

        $mode = strtolower((string) ($sub['integration_mode'] ?? 'manual'));
        if (!in_array($mode, array('manual', 'internal_erp', 'external_api', 'disabled'), true)) {
            $mode = 'manual';
        }

        if ($mode === 'disabled') {
            $mode = 'manual';
        }

        return array(
            'mode' => $mode,
            'subscribed' => true,
            'subscription' => $sub,
            'reason' => 'subscription_' . $mode,
        );
    }

    public function canDispatchToModule(array $ctx, $module)
    {
        $mode = $this->integrationMode($ctx, $module);

        return array(
            'can_dispatch' => in_array($mode['mode'], array('internal_erp', 'external_api'), true) && !empty($mode['subscribed']),
            'mode' => $mode['mode'],
            'subscribed' => !empty($mode['subscribed']),
            'reason' => $mode['reason'] ?? '',
            'subscription' => $mode['subscription'] ?? array(),
        );
    }

    /**
     * Queue outbound integration safely. Never blocks procurement when target module is absent.
     */
    public function dispatchOutbound(array $ctx, $targetModule, array $mirData, array $options = array())
    {
        $targetModule = strtolower($this->moduleCode($targetModule));
        $policy = $this->canDispatchToModule($ctx, $targetModule);

        if (empty($policy['can_dispatch'])) {
            return array(
                'success' => true,
                'dispatched' => false,
                'integration_status' => 'manual_queue',
                'message' => ucfirst($targetModule) . ' module is not connected. Procurement recorded this step locally.',
                'mode' => $policy['mode'],
                'reason' => $policy['reason'],
            );
        }

        if (!$this->erpDb) {
            return array(
                'success' => true,
                'dispatched' => false,
                'integration_status' => 'manual_queue',
                'message' => 'ERP bridge database is unavailable. Step queued locally in Procurement.',
                'mode' => 'manual',
            );
        }

        $mirData['target_module'] = $targetModule;
        $mirData['source_module'] = isset($mirData['source_module']) ? $mirData['source_module'] : 'procurement';

        if ($policy['mode'] === 'external_api') {
            $mirData['request_status'] = isset($mirData['request_status']) ? $mirData['request_status'] : 'pending';
            $payload = isset($mirData['payload_json']) ? $this->decodeArrayJson($mirData['payload_json']) : array();
            if (!is_array($payload)) {
                $payload = array();
            }
            $payload['integration_mode'] = 'external_api';
            $payload['endpoint_url'] = $policy['subscription']['endpoint_url'] ?? null;
            $mirData['payload_json'] = $this->jsonEncode($payload);
        }

        $insert = $this->onlyExistingColumns('erp_module_integration_requests', $mirData, true);
        if (empty($insert)) {
            return array(
                'success' => false,
                'dispatched' => false,
                'integration_status' => 'failed',
                'message' => 'Integration table fields could not be resolved.',
            );
        }

        try {
            $this->erpDb->table('erp_module_integration_requests')->insert($insert);
            $id = (int) $this->erpDb->insertID();

            return array(
                'success' => true,
                'dispatched' => true,
                'integration_status' => $policy['mode'] === 'external_api' ? 'external_queued' : 'queued',
                'mir_id' => $id,
                'mode' => $policy['mode'],
                'message' => 'Sent to ' . ucfirst($targetModule) . ' through ERP bridge.',
            );
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'dispatched' => false,
                'integration_status' => 'failed',
                'message' => $e->getMessage(),
            );
        }
    }

    public function isFinanceApprovalSatisfied(array $ctx, $financeStatus)
    {
        $financeStatus = strtolower(trim((string) $financeStatus));
        if (in_array($financeStatus, array('approved', 'manual_approved'), true)) {
            return true;
        }

        $financeMode = $this->integrationMode($ctx, 'FINANCE');
        if (empty($financeMode['subscribed']) && $financeStatus === 'manual_pending') {
            return false;
        }

        return false;
    }

    public function financeDispatchPolicy(array $ctx)
    {
        $policy = $this->canDispatchToModule($ctx, 'FINANCE');

        return array(
            'use_erp_bridge' => !empty($policy['can_dispatch']),
            'manual_only' => empty($policy['can_dispatch']),
            'mode' => $policy['mode'],
            'reason' => $policy['reason'],
        );
    }

    public function inventoryDispatchPolicy(array $ctx)
    {
        $policy = $this->canDispatchToModule($ctx, 'INVENTORY');

        return array(
            'use_erp_bridge' => !empty($policy['can_dispatch']),
            'manual_only' => empty($policy['can_dispatch']),
            'mode' => $policy['mode'],
            'reason' => $policy['reason'],
        );
    }
}

<?php

namespace App\Services\CustomerSupport;

use Config\CustomerSupportErpSync;
use Config\CustomerSupport_Database;

/**
 * Copies a verified ERP registry response into a local snapshot.
 * Does not create support products, mappings, clients, subscriptions, or permissions.
 * PHP 7.4.33 compatible.
 */
class ErpModuleSyncService
{
    const LOCK_NAME = 'cs_erp_module_sync';

    /** @var ErpModuleRegistryClient */
    protected $client;

    /**
     * @param ErpModuleRegistryClient|null $client
     */
    public function __construct($client = null)
    {
        $this->client = $client instanceof ErpModuleRegistryClient
            ? $client
            : new ErpModuleRegistryClient();
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function pageState($brandId)
    {
        $state = $this->readState();
        $snapshots = $this->readSnapshots();
        $linked = $this->linkedModuleIds((int) $brandId);
        $unlinked = array();
        $byId = array();
        foreach ($snapshots as $row) {
            if (!empty($row['absent_at'])) {
                continue;
            }
            $id = (int) $row['erp_module_id'];
            $byId[$id] = $row;
            if (!isset($linked[$id])) {
                $unlinked[] = $row;
            }
        }

        return array(
            'ready' => $state !== null,
            'last_attempt_at' => $state ? $state['last_attempt_at'] : null,
            'last_success_at' => $state ? $state['last_success_at'] : null,
            'last_result' => $state ? (string) $state['last_result'] : 'never',
            'last_error_code' => $state ? (string) $state['last_error_code'] : '',
            'last_message' => $state ? (string) $state['last_message'] : '',
            'module_count' => $state ? (int) $state['module_count'] : 0,
            'discovered_count' => $state ? (int) $state['discovered_count'] : 0,
            'changed_count' => $state ? (int) $state['changed_count'] : 0,
            'interval_minutes' => CustomerSupportErpSync::intervalMinutes(),
            'unlinked' => $unlinked,
            'by_id' => $byId
        );
    }

    /**
     * @return array
     */
    public function synchronize()
    {
        if (!$this->tablesReady()) {
            return $this->failure(503, 'SYNC_SCHEMA_UNAVAILABLE', 'ERP synchronization storage is not installed.');
        }

        $db = CustomerSupport_Database::ci();
        $locked = $db->query('SELECT GET_LOCK(?, 0) AS locked', array(self::LOCK_NAME))->getRowArray();
        if (!$locked || (int) $locked['locked'] !== 1) {
            return $this->failure(409, 'SYNC_IN_PROGRESS', 'Another ERP synchronization is already running.');
        }

        $started = false;
        try {
            $listed = $this->client->listModules('');
            if (empty($listed['ok']) || !isset($listed['modules']) || !is_array($listed['modules'])) {
                $code = isset($listed['code']) && $listed['code'] !== '' ? (string) $listed['code'] : 'PROVIDER_UNAVAILABLE';
                $this->recordFailure($code, 'The ERP module registry could not be synchronized.');
                $this->releaseLock($db);

                return $this->failure(503, $code, 'The ERP module registry could not be synchronized.');
            }
            if (count($listed['modules']) === 0) {
                $this->recordFailure('EMPTY_REGISTRY', 'The ERP module registry returned no modules.');
                $this->releaseLock($db);

                return $this->failure(502, 'EMPTY_REGISTRY', 'The ERP module registry returned no modules.');
            }

            $modules = array();
            $seenIds = array();
            $seenKeys = array();
            foreach ($listed['modules'] as $module) {
                $normalized = $this->normalizeModule($module);
                if ($normalized === null || isset($seenIds[$normalized['id']]) || isset($seenKeys[$normalized['module_key']])) {
                    $this->recordFailure('ERP_MODULE_REGISTRY_INVALID', 'The ERP module registry returned an invalid module list.');
                    $this->releaseLock($db);

                    return $this->failure(502, 'ERP_MODULE_REGISTRY_INVALID', 'The ERP module registry returned an invalid module list.');
                }
                $seenIds[$normalized['id']] = true;
                $seenKeys[$normalized['module_key']] = true;
                $modules[] = $normalized;
            }

            $db->transBegin();
            $started = true;
            $existingRows = $db->query('SELECT erp_module_id, module_key, module_name, description, route_url, erp_status, absent_at FROM cs_erp_module_snapshots')->getResultArray();
            $existing = array();
            foreach ($existingRows as $row) {
                $existing[(int) $row['erp_module_id']] = $row;
            }
            $now = CustomerSupport_Database::now();
            $discovered = 0;
            $changed = 0;
            $seen = array();
            foreach ($modules as $module) {
                $id = (int) $module['id'];
                $seen[$id] = true;
                if (!isset($existing[$id])) {
                    $db->table('cs_erp_module_snapshots')->insert(array(
                        'erp_module_id' => $id,
                        'module_key' => $module['module_key'],
                        'module_name' => $module['module_name'],
                        'description' => $module['description'],
                        'route_url' => $module['route_url'],
                        'erp_status' => $module['status'],
                        'first_seen_at' => $now,
                        'last_seen_at' => $now,
                        'last_changed_at' => $now,
                        'absent_at' => null
                    ));
                    $discovered++;
                    continue;
                }
                $current = $existing[$id];
                $metadataChanged = (string) $current['module_key'] !== $module['module_key']
                    || (string) $current['module_name'] !== $module['module_name']
                    || (string) $current['erp_status'] !== $module['status']
                    || $this->nullableText($current['description']) !== $this->nullableText($module['description'])
                    || $this->nullableText($current['route_url']) !== $this->nullableText($module['route_url'])
                    || !empty($current['absent_at']);
                $update = array('last_seen_at' => $now, 'absent_at' => null);
                if ($metadataChanged) {
                    $update['module_key'] = $module['module_key'];
                    $update['module_name'] = $module['module_name'];
                    $update['description'] = $module['description'];
                    $update['route_url'] = $module['route_url'];
                    $update['erp_status'] = $module['status'];
                    $update['last_changed_at'] = $now;
                    $changed++;
                }
                $db->table('cs_erp_module_snapshots')->where('erp_module_id', $id)->update($update);
            }
            foreach ($existing as $id => $current) {
                if (!isset($seen[(int) $id]) && empty($current['absent_at'])) {
                    $db->table('cs_erp_module_snapshots')->where('erp_module_id', (int) $id)->update(array(
                        'absent_at' => $now,
                        'last_changed_at' => $now
                    ));
                    $changed++;
                }
            }
            $db->table('cs_erp_sync_state')->where('id', 1)->update(array(
                'last_attempt_at' => $now,
                'last_success_at' => $now,
                'last_result' => 'success',
                'last_error_code' => null,
                'last_message' => 'ERP module registry synchronized.',
                'module_count' => count($modules),
                'discovered_count' => $discovered,
                'changed_count' => $changed,
                'recommended_interval_minutes' => CustomerSupportErpSync::intervalMinutes()
            ));
            $db->transCommit();
            $this->releaseLock($db);

            return array(
                'ok' => true,
                'http' => 200,
                'code' => '',
                'message' => 'ERP module registry synchronized.',
                'module_count' => count($modules),
                'discovered_count' => $discovered,
                'changed_count' => $changed
            );
        } catch (\Throwable $e) {
            if ($started) {
                $db->transRollback();
            }
            $this->recordFailure('SYNC_FAILED', 'ERP synchronization could not be saved.');
            $this->releaseLock($db);

            return $this->failure(500, 'SYNC_FAILED', 'ERP synchronization could not be saved.');
        }
    }

    /**
     * @param mixed $module
     * @return array|null
     */
    protected function normalizeModule($module)
    {
        if (!is_array($module)) {
            return null;
        }
        $id = isset($module['id']) ? (int) $module['id'] : 0;
        $key = isset($module['module_key']) ? trim((string) $module['module_key']) : '';
        $name = isset($module['module_name']) ? trim((string) $module['module_name']) : '';
        $status = isset($module['status']) ? trim((string) $module['status']) : '';
        if ($id <= 0 || $key === '' || $name === '' || !in_array($status, array('active', 'coming_soon', 'inactive', 'archived'), true)) {
            return null;
        }
        if (!preg_match('/^[a-z0-9_]{1,80}$/', $key)) {
            return null;
        }

        return array(
            'id' => $id,
            'module_key' => $key,
            'module_name' => substr($name, 0, 160),
            'description' => !isset($module['description']) || $module['description'] === null ? null : (string) $module['description'],
            'route_url' => !isset($module['route_url']) || $module['route_url'] === null ? null : substr((string) $module['route_url'], 0, 180),
            'status' => $status
        );
    }

    /**
     * @param string $code
     * @param string $message
     * @return void
     */
    protected function recordFailure($code, $message)
    {
        if (!$this->tablesReady()) {
            return;
        }
        CustomerSupport_Database::ci()->table('cs_erp_sync_state')->where('id', 1)->update(array(
            'last_attempt_at' => CustomerSupport_Database::now(),
            'last_result' => 'failed',
            'last_error_code' => substr((string) $code, 0, 80),
            'last_message' => substr((string) $message, 0, 255)
        ));
    }

    /**
     * @param int $brandId
     * @return array
     */
    protected function linkedModuleIds($brandId)
    {
        if ($brandId <= 0) {
            return array();
        }
        $rows = CustomerSupport_Database::ci()->query(
            'SELECT DISTINCT erp_module_id FROM cs_products WHERE brand_id = ? AND deleted_at IS NULL AND erp_module_id IS NOT NULL',
            array($brandId)
        )->getResultArray();
        $linked = array();
        foreach ($rows as $row) {
            $linked[(int) $row['erp_module_id']] = true;
        }

        return $linked;
    }

    /**
     * @return array|null
     */
    protected function readState()
    {
        if (!$this->tablesReady()) {
            return null;
        }
        $row = CustomerSupport_Database::ci()->query('SELECT * FROM cs_erp_sync_state WHERE id = 1')->getRowArray();

        return $row ? $row : null;
    }

    /**
     * @return array
     */
    protected function readSnapshots()
    {
        if (!$this->tablesReady()) {
            return array();
        }

        return CustomerSupport_Database::ci()->query('SELECT * FROM cs_erp_module_snapshots ORDER BY module_name ASC, erp_module_id ASC')->getResultArray();
    }

    /**
     * @return bool
     */
    protected function tablesReady()
    {
        $db = CustomerSupport_Database::ci();

        return $db->tableExists('cs_erp_module_snapshots') && $db->tableExists('cs_erp_sync_state');
    }

    /**
     * @param object $db
     * @return void
     */
    protected function releaseLock($db)
    {
        $db->query('SELECT RELEASE_LOCK(?)', array(self::LOCK_NAME));
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected function nullableText($value)
    {
        return $value === null ? '' : (string) $value;
    }

    /**
     * @param int $http
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function failure($http, $code, $message)
    {
        return array(
            'ok' => false,
            'http' => (int) $http,
            'code' => $code,
            'message' => $message,
            'module_count' => 0,
            'discovered_count' => 0,
            'changed_count' => 0
        );
    }
}

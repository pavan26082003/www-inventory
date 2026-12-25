<?php

namespace App\Services\Finance\Setup;

use App\Models\Finance\FinanceStore;

/**
 * Company settings stored in fin_settings. The browser company id is never used.
 */
class SettingsStore
{
    /** @var FinanceStore */
    protected $store;

    public function __construct($store = null)
    {
        $this->store = $store instanceof FinanceStore ? $store : new FinanceStore();
    }

    public function read($companyId, $scope, $key)
    {
        $row = $this->store->one(
            'SELECT setting_json FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
            'iss',
            array((int) $companyId, (string) $scope, (string) $key)
        );
        $data = $row ? json_decode((string) $row['setting_json'], true) : array();
        return is_array($data) ? $data : array();
    }

    public function write($companyId, $userId, $scope, $key, array $value)
    {
        $json = json_encode($value);
        $now = $this->store->now();
        $row = $this->store->one(
            'SELECT id FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
            'iss',
            array((int) $companyId, (string) $scope, (string) $key)
        );
        if ($row) {
            $this->store->exec(
                'UPDATE fin_settings SET setting_json = ?, updated_by = ?, updated_at = ? WHERE id = ?',
                'sisi',
                array($json, (int) $userId, $now, (int) $row['id'])
            );
            return;
        }
        $this->store->exec(
            'INSERT INTO fin_settings (company_id, scope, setting_key, setting_json, updated_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            'isssis',
            array((int) $companyId, (string) $scope, (string) $key, $json, (int) $userId, $now)
        );
    }
}

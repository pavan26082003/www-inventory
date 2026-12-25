<?php

namespace App\Services\Dms;

/**
 * Validates scoped DMS service credentials from dms_service_credentials.
 * Request company/module/action must match the credential record (not widen scope).
 * PHP 7.4 compatible.
 */
class DmsServiceCredentialValidator
{
    /**
     * @param string $providedSecret Plaintext secret from header/bearer
     * @param int    $requestCompanyId Company/brand from request
     * @param string $requestModule Source module from request
     * @param string $action Action being performed (upload|view)
     * @param int    $requestBranchId Optional branch from request
     * @return array{ok:bool,message?:string,credential?:array}
     */
    public function validate($providedSecret, $requestCompanyId, $requestModule, $action = 'upload', $requestBranchId = 0)
    {
        $providedSecret = trim((string) $providedSecret);
        $requestCompanyId = (int) $requestCompanyId;
        $requestModule = trim((string) $requestModule);
        $action = strtolower(trim((string) $action));
        $requestBranchId = (int) $requestBranchId;

        if ($providedSecret === '' || $requestCompanyId <= 0 || $requestModule === '') {
            return array('ok' => false, 'message' => 'Service credential requires secret, company_id, and source_module.');
        }

        if (!class_exists('\\Config\\DmsDatabase')) {
            return array('ok' => false, 'message' => 'DMS database connector unavailable.');
        }

        try {
            $db = \Config\DmsDatabase::ci();
        } catch (\Throwable $e) {
            return array('ok' => false, 'message' => 'DMS database unavailable for credential check.');
        }

        if (!$this->tableExists($db, 'dms_service_credentials')) {
            return array('ok' => false, 'message' => 'dms_service_credentials table missing.');
        }

        $secretHash = hash('sha256', $providedSecret);
        $now = date('Y-m-d H:i:s');

        try {
            $rows = $db->table('dms_service_credentials')
                ->where('secret_hash', $secretHash)
                ->where('status', 'active')
                ->where('company_id', $requestCompanyId)
                ->where('source_module', $requestModule)
                ->limit(5)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array('ok' => false, 'message' => 'Credential lookup failed.');
        }

        if (empty($rows)) {
            return array('ok' => false, 'message' => 'No matching active service credential.');
        }

        foreach ($rows as $row) {
            if (!empty($row['revoked_at'])) {
                continue;
            }
            if (!empty($row['expires_at']) && (string) $row['expires_at'] < $now) {
                continue;
            }

            $allowed = $this->decodeJsonList($row['allowed_actions_json'] ?? '[]');
            if (!empty($allowed) && !in_array($action, $allowed, true)) {
                continue;
            }

            $branches = $this->decodeJsonList($row['allowed_branch_ids_json'] ?? null, true);
            if (!empty($branches) && $requestBranchId > 0 && !in_array($requestBranchId, $branches, true)) {
                continue;
            }

            try {
                $db->table('dms_service_credentials')->where('id', (int) $row['id'])->update(array(
                    'last_used_at' => $now,
                    'updated_at' => $now,
                ));
            } catch (\Throwable $e) {
                // Non-fatal: auth still succeeds.
            }

            return array('ok' => true, 'credential' => $row);
        }

        return array('ok' => false, 'message' => 'Service credential expired, revoked, or action/branch not allowed.');
    }

    /**
     * @param mixed $db
     * @param string $table
     * @return bool
     */
    protected function tableExists($db, $table)
    {
        try {
            return $db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param mixed $json
     * @param bool  $asInt
     * @return array
     */
    protected function decodeJsonList($json, $asInt = false)
    {
        if ($json === null || $json === '') {
            return array();
        }
        $decoded = json_decode((string) $json, true);
        if (!is_array($decoded)) {
            return array();
        }
        $out = array();
        foreach ($decoded as $item) {
            if ($asInt) {
                $v = (int) $item;
                if ($v > 0) {
                    $out[] = $v;
                }
            } else {
                $v = strtolower(trim((string) $item));
                if ($v !== '') {
                    $out[] = $v;
                }
            }
        }
        return $out;
    }
}

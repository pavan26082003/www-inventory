<?php

namespace App\Services\Erp;

use Config\ERP_Database;

/**
 * Shared Factor → erp_db identity provisioner for all ERP modules.
 *
 * Contract:
 * - Factor users.id === erp_users.id (same numerical; no external_user_id column required)
 * - Module local PKs (finance_users.id, hrms_users.id) are NEVER Factor IDs
 * - brand_id in erp_user_module_access is a string brand code (or mapped tenant brand)
 *
 * Prefer the HTTP ERP Module Users API for cross-app callers.
 * This service remains for in-process ERP-owned code paths only.
 *
 * PHP 7.4.33 compatible.
 */
class ErpFactorUserProvisionService
{
    /** @var string[] */
    protected $allowedModules = array(
        'finance', 'hrms', 'inventory', 'dms', 'assets', 'procurement', 'payroll', 'sales',
    );

    /** @var string[] */
    protected $allowedAccessLevels = array(
        'owner', 'admin', 'manager', 'operator', 'viewer', 'restricted',
    );

    /**
     * @param int|string $brandId Brand code preferred; numeric company ids are resolved via tenant links when possible.
     * @return array{success:bool,erp_user_id:int,external_user_id:int,already_existed:bool,modules:array,message:string}
     */
    public function syncFactorUser($brandId, array $factorUser, array $data = array(), int $actorUserId = 0): array
    {
        $factorUserId = (int) ($factorUser['external_user_id'] ?? $factorUser['id'] ?? $data['external_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return $this->fail('Invalid Factor user id.');
        }

        $accessLevel = $this->normalizeAccessLevel((string) ($data['access_level'] ?? 'viewer'));
        $modules = $this->normalizeModules($data['modules'] ?? array('finance'));
        $branchId = trim((string) ($data['branch_id'] ?? $data['branch_code'] ?? ''));
        if ($branchId === '0') {
            $branchId = '';
        }

        $email = trim((string) (($data['email'] ?? '') ?: ($factorUser['email'] ?? '')));
        $phone = trim((string) (($data['phone'] ?? '') ?: ($factorUser['phone'] ?? '')));
        $firstName = trim((string) ($factorUser['first_name'] ?? ($data['first_name'] ?? '')));
        $lastName = trim((string) ($factorUser['last_name'] ?? ($data['last_name'] ?? '')));
        $displayName = trim((string) ($data['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string) ($factorUser['display_name'] ?? ($factorUser['full_name'] ?? '')));
        }
        if ($displayName === '') {
            $displayName = trim($firstName . ' ' . $lastName);
        }
        if ($displayName === '') {
            $displayName = 'ERP User';
        }

        try {
            $db = ERP_Database::connect();
            $now = date('Y-m-d H:i:s');
            $brandKey = $this->resolveBrandKey($db, $brandId, $modules[0] ?? 'finance', (int) ($data['company_id'] ?? 0));
            if ($brandKey === '') {
                return $this->fail('brand_id is required.');
            }

            $stmt = $db->prepare('SELECT id FROM erp_users WHERE id = ? LIMIT 1');
            if (!$stmt) {
                return $this->fail('ERP lookup prepare failed: ' . $db->error);
            }
            $stmt->bind_param('i', $factorUserId);
            $stmt->execute();
            $res = $stmt->get_result();
            $existing = $res ? $res->fetch_assoc() : array();
            $stmt->close();

            $erpUserId = $factorUserId;
            $alreadyExisted = false;

            if (!empty($existing['id'])) {
                $alreadyExisted = true;
                $stmt = $db->prepare("UPDATE erp_users SET external_email = ?, display_name = ?, first_name = ?, last_name = ?, email = ?, phone = ?, status = 'active', last_synced_at = ?, updated_at = ? WHERE id = ?");
                if (!$stmt) {
                    return $this->fail('ERP update prepare failed: ' . $db->error);
                }
                $stmt->bind_param('ssssssssi', $email, $displayName, $firstName, $lastName, $email, $phone, $now, $now, $erpUserId);
                if (!$stmt->execute()) {
                    $err = $stmt->error;
                    $stmt->close();
                    return $this->fail('ERP update failed: ' . $err);
                }
                $stmt->close();
            } else {
                $stmt = $db->prepare("INSERT INTO erp_users (id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'employee', 'active', ?, ?, ?)");
                if (!$stmt) {
                    return $this->fail('ERP insert prepare failed: ' . $db->error);
                }
                $stmt->bind_param('isssssssss', $erpUserId, $email, $displayName, $firstName, $lastName, $email, $phone, $now, $now, $now);
                if (!$stmt->execute()) {
                    $err = $stmt->error;
                    $stmt->close();
                    $check = $db->prepare('SELECT id FROM erp_users WHERE id = ? LIMIT 1');
                    if ($check) {
                        $check->bind_param('i', $factorUserId);
                        $check->execute();
                        $cres = $check->get_result();
                        $row = $cres ? $cres->fetch_assoc() : array();
                        $check->close();
                        if (!empty($row['id'])) {
                            $erpUserId = (int) $row['id'];
                            $alreadyExisted = true;
                        } else {
                            return $this->fail('ERP insert failed: ' . $err);
                        }
                    } else {
                        return $this->fail('ERP insert failed: ' . $err);
                    }
                } else {
                    $stmt->close();
                }
            }

            $moduleResults = array();
            foreach ($modules as $moduleKey) {
                $err = $this->ensureModuleAccess($db, $erpUserId, $brandKey, $branchId, $moduleKey, $accessLevel, $actorUserId);
                $moduleResults[$moduleKey] = $err === '' ? 'ok' : $err;
                if ($err !== '') {
                    return array(
                        'success' => false,
                        'erp_user_id' => $erpUserId,
                        'external_user_id' => $factorUserId,
                        'already_existed' => $alreadyExisted,
                        'modules' => $moduleResults,
                        'message' => 'ERP user saved, but module access failed for ' . $moduleKey . ': ' . $err,
                    );
                }
            }

            return array(
                'success' => true,
                'erp_user_id' => $erpUserId,
                'external_user_id' => $factorUserId,
                'already_existed' => $alreadyExisted,
                'modules' => $moduleResults,
                'brand_id' => $brandKey,
                'message' => $alreadyExisted
                    ? 'Existing ERP user updated (Factor id ' . $factorUserId . ').'
                    : 'ERP user created with Factor id ' . $factorUserId . '.',
            );
        } catch (\Throwable $e) {
            log_message('error', 'ErpFactorUserProvisionService failed: ' . $e->getMessage());
            return $this->fail('ERP provision failed: ' . $e->getMessage());
        }
    }

    public function normalizeAccessLevel(string $level): string
    {
        $level = strtolower(trim($level));
        $aliases = array(
            'employee' => 'viewer',
            'staff' => 'viewer',
            'user' => 'viewer',
            'accountant' => 'operator',
            'finance_manager' => 'manager',
            'accounts_payable' => 'operator',
            'accounts_receivable' => 'operator',
            'approver' => 'manager',
            'super_admin' => 'admin',
            'company_admin' => 'admin',
            'brand_admin' => 'admin',
        );
        if (isset($aliases[$level])) {
            $level = $aliases[$level];
        }
        return in_array($level, $this->allowedAccessLevels, true) ? $level : 'viewer';
    }

    public function normalizeModules($modules): array
    {
        if (is_string($modules) && $modules !== '') {
            $modules = preg_split('/[\s,;]+/', $modules) ?: array();
        }
        if (!is_array($modules) || empty($modules)) {
            $modules = array('finance');
        }
        $out = array();
        foreach ($modules as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && in_array($key, $this->allowedModules, true) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        return !empty($out) ? $out : array('finance');
    }

    protected function resolveBrandKey(\mysqli $db, $brandId, string $moduleKey, int $companyId = 0): string
    {
        $brandId = trim((string) $brandId);
        if ($brandId !== '' && !ctype_digit($brandId)) {
            return strtoupper($brandId);
        }
        if ($companyId > 0 || ($brandId !== '' && ctype_digit($brandId))) {
            $companyStr = $companyId > 0 ? (string) $companyId : $brandId;
            $stmt = $db->prepare("SELECT brand_id FROM erp_module_tenant_links WHERE module_key = ? AND module_company_id = ? AND status = 'active' LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('ss', $moduleKey, $companyStr);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : array();
                $stmt->close();
                if (!empty($row['brand_id']) && !ctype_digit((string) $row['brand_id'])) {
                    return strtoupper((string) $row['brand_id']);
                }
            }
            $guess = $db->prepare("SELECT brand_id FROM erp_user_module_access WHERE module_key = ? AND brand_id REGEXP '^[A-Z]' ORDER BY id DESC LIMIT 1");
            if ($guess) {
                $guess->bind_param('s', $moduleKey);
                $guess->execute();
                $gres = $guess->get_result();
                $grow = $gres ? $gres->fetch_assoc() : array();
                $guess->close();
                if (!empty($grow['brand_id'])) {
                    return strtoupper((string) $grow['brand_id']);
                }
            }
        }
        return strtoupper($brandId);
    }

    protected function ensureModuleAccess(\mysqli $db, int $erpUserId, string $brandId, $branchId, string $moduleKey, string $accessLevel, int $actorUserId = 0): string
    {
        $accessLevel = $this->normalizeAccessLevel($accessLevel);
        $brandId = trim($brandId);
        $branchValue = trim((string) $branchId);
        if ($branchValue === '0') {
            $branchValue = '';
        }

        $stmt = $db->prepare('SELECT id FROM erp_user_module_access WHERE user_id = ? AND brand_id = ? AND module_key = ? LIMIT 1');
        if (!$stmt) {
            return 'prepare failed: ' . $db->error;
        }
        $stmt->bind_param('iss', $erpUserId, $brandId, $moduleKey);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        $now = date('Y-m-d H:i:s');
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            if ($branchValue === '') {
                $stmt = $db->prepare("UPDATE erp_user_module_access SET branch_id = NULL, access_status = 'active', access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                if (!$stmt) {
                    return 'update prepare failed: ' . $db->error;
                }
                $stmt->bind_param('sisi', $accessLevel, $actorUserId, $now, $id);
            } else {
                $stmt = $db->prepare("UPDATE erp_user_module_access SET branch_id = ?, access_status = 'active', access_level = ?, updated_by_user_id = ?, updated_at = ? WHERE id = ?");
                if (!$stmt) {
                    return 'update prepare failed: ' . $db->error;
                }
                $stmt->bind_param('ssisi', $branchValue, $accessLevel, $actorUserId, $now, $id);
            }
            if (!$stmt->execute()) {
                $err = $stmt->error;
                $stmt->close();
                return $err;
            }
            $stmt->close();
            return '';
        }

        if ($branchValue === '') {
            $stmt = $db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, NULL, ?, 'active', ?, ?, ?, ?)");
            if (!$stmt) {
                return 'insert prepare failed: ' . $db->error;
            }
            $stmt->bind_param('isssiss', $erpUserId, $brandId, $moduleKey, $accessLevel, $actorUserId, $now, $now);
        } else {
            $stmt = $db->prepare("INSERT INTO erp_user_module_access (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?)");
            if (!$stmt) {
                return 'insert prepare failed: ' . $db->error;
            }
            $stmt->bind_param('issssiss', $erpUserId, $brandId, $branchValue, $moduleKey, $accessLevel, $actorUserId, $now, $now);
        }
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            return $err;
        }
        $stmt->close();
        return '';
    }

    protected function fail(string $message): array
    {
        return array(
            'success' => false,
            'erp_user_id' => 0,
            'external_user_id' => 0,
            'already_existed' => false,
            'modules' => array(),
            'message' => $message,
        );
    }
}

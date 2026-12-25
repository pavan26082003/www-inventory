<?php

declare(strict_types=1);

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Config as Database;
use Config\Finance_Database;

/**
 * Sync authenticated factor_db users into finance_users.
 * Finance keeps role-permission control in finance_db only; factor roles are not mirrored.
 * PHP 7.4.33 compatible.
 */
class FinanceFactorUserSyncService
{
    /** @var BaseConnection|null */
    private $financeDb;

    /** @var BaseConnection|null */
    private $factorDb;

    /** @var FinanceMainUserApiService|null */
    private $mainUserApi;

    /** @var object|null */
    private $identityConfig;

    /** @var string[] */
    private $factorTableCandidates = array('erp_users', 'users', 'app_users', 'user_details', 'factor_users', 'efactor_users');

    public function __construct(BaseConnection $financeDb = null, FinanceMainUserApiService $mainUserApi = null)
    {
        $this->financeDb = $financeDb ?: Finance_Database::ci();
        $this->mainUserApi = $mainUserApi;
        if (function_exists('config')) {
            $this->identityConfig = config('FinanceIdentity');
        }
        if ($this->identityConfig && !empty($this->identityConfig->userTableCandidates)) {
            $this->factorTableCandidates = array_values(array_unique(array_merge(
                (array) $this->identityConfig->userTableCandidates,
                $this->factorTableCandidates
            )));
        }
    }

    public function syncFromFactor(int $externalUserId, string $email, int $companyId, int $branchId = 0): array
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return array();
        }

        $this->ensureFinanceUserTables();
        $factor = $this->findFactorUser($externalUserId, $email);
        if (empty($factor)) {
            return array();
        }

        // Never invent company 1 or a numeric branch. Factor BR/BH stay on the caller.
        if ($companyId <= 0) {
            $companyId = 0;
        }
        $branchId = $branchId > 0 ? $branchId : 0;
        $emailValue = (string) ($factor['email'] ?? $email);
        $displayName = (string) ($factor['display_name'] ?? '');
        $roleTitle = (string) ($factor['role_title'] ?? '');
        if ($roleTitle === '' && !empty($factor['job_title'])) {
            $roleTitle = (string) $factor['job_title'];
        }
        $userName = (string) ($factor['user_name'] ?? '');
        if ($userName === '' && $emailValue !== '' && strpos($emailValue, '@') !== false) {
            $userName = (string) strtok($emailValue, '@');
        }

        $externalId = (int) ($factor['external_user_id'] ?? $externalUserId);
        $columns = array();
        try {
            foreach ($this->financeDb->getFieldNames('finance_users') as $field) {
                $columns[strtolower((string) $field)] = true;
            }
        } catch (\Throwable $e) {
            $columns = array();
        }

        $row = array(
            'external_user_id' => $externalId,
            'company_id' => $companyId,
            'user_name' => $userName,
            'display_name' => $displayName !== '' ? $displayName : 'Finance User',
            'external_email' => $emailValue,
            'work_email' => $emailValue,
            'phone' => (string) ($factor['phone'] ?? ''),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($columns['status'])) {
            $row['status'] = 'active';
        }

        if (!empty($columns['user_id'])) {
            $row['user_id'] = $externalId;
        }
        if (!empty($columns['designation']) && $roleTitle !== '') {
            $row['designation'] = $roleTitle;
        }

        foreach (array_keys($row) as $key) {
            if (!empty($columns) && empty($columns[strtolower($key)])) {
                unset($row[$key]);
            }
        }

        $builder = $this->financeDb->table('finance_users');
        if (!empty($columns['company_id'])) {
            $builder->where('company_id', $companyId);
        } elseif (!empty($columns['brand_id'])) {
            $mappedBrand = '';
            try {
                $mapped = (new \App\Models\finance\FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                $mappedBrand = strtoupper(trim((string) ($mapped['factor_brand_id'] ?? '')));
            } catch (\Throwable $e) {
                $mappedBrand = '';
            }
            if ($mappedBrand !== '') {
                $builder->where('brand_id', $mappedBrand);
            }
        }
        $builder->groupStart();
        $hasCondition = false;
        if (!empty($columns['external_user_id'])) {
            $builder->where('external_user_id', $externalId);
            $hasCondition = true;
        }
        if (!empty($columns['user_id'])) {
            if ($hasCondition) {
                $builder->orWhere('user_id', $externalId);
            } else {
                $builder->where('user_id', $externalId);
                $hasCondition = true;
            }
        }
        if ($emailValue !== '' && !empty($columns['external_email'])) {
            $builder->orWhere('external_email', $emailValue);
            $hasCondition = true;
        }
        if ($emailValue !== '' && !empty($columns['work_email'])) {
            $builder->orWhere('work_email', $emailValue);
            $hasCondition = true;
        }
        if (!$hasCondition) {
            return array();
        }
        $existing = $builder->groupEnd()->orderBy('id', 'ASC')->get()->getRowArray();

        try {
            if (is_array($existing) && !empty($existing['id'])) {
                $stamp = (string) ($existing['deleted_at'] ?? '');
                $offboarded = ($stamp !== '' && $stamp !== '0000-00-00 00:00:00')
                    || (strtolower((string) ($existing['status'] ?? '')) === 'inactive' && (int) ($existing['can_login'] ?? 1) === 0);
                if ($offboarded) {
                    return array();
                }
                $userId = (int) $existing['id'];
                if (strtolower((string) ($existing['role'] ?? '')) === 'owner') {
                    unset($row['role']);
                    if (!empty($columns['role_title'])) {
                        $row['role_title'] = 'Owner';
                    }
                }
                $this->financeDb->table('finance_users')->where('id', $userId)->update($row);
            } else {
                $row['created_at'] = date('Y-m-d H:i:s');
                $this->financeDb->table('finance_users')->insert($row);
                $userId = (int) $this->financeDb->insertID();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance factor user upsert failed: ' . $e->getMessage());
            return array();
        }

        if ($userId <= 0) {
            return array();
        }

        if ($this->financeDb->tableExists('finance_user_directory_profiles')) {
            $profile = array(
                'external_user_id' => (int) ($factor['external_user_id'] ?? $externalUserId),
                'finance_user_id' => $userId > 0 ? $userId : null,
                'company_id' => $companyId,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'role_key' => null,
                'role_title' => $roleTitle !== '' ? $roleTitle : null,
                'display_name' => $row['display_name'],
                'email' => $emailValue,
                'phone' => (string) ($factor['phone'] ?? ''),
                'source_db' => 'factor_db',
                'source_table' => (string) ($factor['source_table'] ?? ''),
                'raw_payload_json' => json_encode((array) ($factor['raw'] ?? array())),
                'synced_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            $existingProfile = $this->financeDb->table('finance_user_directory_profiles')
                ->where('company_id', $companyId)
                ->where('external_user_id', (int) $profile['external_user_id'])
                ->get()
                ->getRowArray();
            if (is_array($existingProfile) && !empty($existingProfile['id'])) {
                $this->financeDb->table('finance_user_directory_profiles')
                    ->where('id', (int) $existingProfile['id'])
                    ->update($profile);
            } else {
                $profile['created_at'] = date('Y-m-d H:i:s');
                $this->financeDb->table('finance_user_directory_profiles')->insert($profile);
            }
        }

        return $this->financeDb->table('finance_users fu')
            ->select('fu.*, fu.id AS finance_user_id')
            ->where('fu.id', $userId)
            ->get()
            ->getRowArray() ?: array();
    }

    private function ensureFinanceUserTables(): void
    {
        if (!$this->financeDb->tableExists('finance_users')) {
            $this->financeDb->query("CREATE TABLE IF NOT EXISTS finance_users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                external_user_id INT UNSIGNED NOT NULL DEFAULT 0,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                branch_id INT UNSIGNED NULL DEFAULT NULL,
                user_name VARCHAR(120) NULL,
                display_name VARCHAR(150) NOT NULL,
                external_email VARCHAR(191) NULL,
                work_email VARCHAR(191) NULL,
                phone VARCHAR(40) NULL,
                user_type VARCHAR(80) NOT NULL DEFAULT 'employee',
                role_title VARCHAR(120) NULL,
                can_login TINYINT(1) NOT NULL DEFAULT 1,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                last_login_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_fu_ext (external_user_id),
                KEY idx_fu_company (company_id),
                KEY idx_fu_email (external_email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->financeDb->tableExists('finance_user_directory_profiles')) {
            $this->financeDb->query("CREATE TABLE IF NOT EXISTS finance_user_directory_profiles (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                external_user_id INT UNSIGNED NOT NULL DEFAULT 0,
                finance_user_id INT UNSIGNED NULL DEFAULT NULL,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                branch_id INT UNSIGNED NULL DEFAULT NULL,
                role_key VARCHAR(80) NULL,
                role_title VARCHAR(120) NULL,
                display_name VARCHAR(150) NOT NULL,
                email VARCHAR(191) NULL,
                phone VARCHAR(40) NULL,
                source_db VARCHAR(32) NOT NULL DEFAULT 'factor_db',
                source_table VARCHAR(120) NULL,
                raw_payload_json LONGTEXT NULL,
                synced_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_fudp_ext (external_user_id),
                KEY idx_fudp_finuser (finance_user_id),
                KEY idx_fudp_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function factorDb(): ?BaseConnection
    {
        if ($this->factorDb) {
            return $this->factorDb;
        }

        $config = config('Database');
        $connection = array();
        if ($config && isset($config->default)) {
            $connection = (array) $config->default;
        }
        if (empty($connection)) {
            return null;
        }

        $dbNames = array('factor_db', 'factor_db2');
        if ($this->identityConfig && !empty($this->identityConfig->databaseFallbacks)) {
            $dbNames = array_values(array_unique(array_merge((array) $this->identityConfig->databaseFallbacks, $dbNames)));
        }

        foreach ($dbNames as $dbName) {
            try {
                $connection['database'] = $dbName;
                $db = Database::connect($connection, false);
                if ($db && $db->connID) {
                    $this->factorDb = $db;
                    return $this->factorDb;
                }
            } catch (\Throwable $e) {
                // Try next fallback database.
            }
        }

        return null;
    }

    private function mainUserApi(): FinanceMainUserApiService
    {
        if ($this->mainUserApi instanceof FinanceMainUserApiService) {
            return $this->mainUserApi;
        }

        $this->mainUserApi = new FinanceMainUserApiService($this->identityConfig);
        return $this->mainUserApi;
    }

    private function allowDirectDatabaseFallback(): bool
    {
        if ($this->identityConfig && isset($this->identityConfig->allowDirectDatabaseFallback)) {
            return (bool) $this->identityConfig->allowDirectDatabaseFallback;
        }

        return false;
    }

    private function findFactorUser(int $externalUserId, string $email): array
    {
        $apiUser = $this->findFactorUserViaApi($externalUserId, $email);
        if (!empty($apiUser)) {
            return $apiUser;
        }

        if (!$this->allowDirectDatabaseFallback()) {
            return array();
        }

        $db = $this->factorDb();
        if (!$db) {
            return array();
        }

        $email = strtolower(trim($email));
        foreach ($this->factorTableCandidates as $table) {
            if (!$db->tableExists($table)) {
                continue;
            }

            $columns = $db->getFieldNames($table);
            $idCol = $this->pickColumn($columns, array('external_user_id', 'user_id', 'id'));
            $emailCol = $this->pickColumn($columns, array('email', 'work_email', 'user_email', 'external_email'));
            $nameCol = $this->pickColumn($columns, array('display_name', 'name', 'full_name', 'user_name', 'username'));
            $roleCol = $this->pickColumn($columns, array('role_key', 'role', 'user_type', 'role_name', 'designation'));
            $statusCol = $this->pickColumn($columns, array('status', 'is_active', 'active'));
            $phoneCol = $this->pickColumn($columns, array('phone', 'mobile', 'mobile_no'));

            $builder = $db->table($table);
            if ($statusCol !== '' && $statusCol !== 'is_active' && $statusCol !== 'active') {
                $builder->where($statusCol, 'active');
            } elseif ($statusCol !== '') {
                $builder->where($statusCol, 1);
            }

            if ($externalUserId > 0 && $idCol !== '') {
                $builder->groupStart()->where($idCol, $externalUserId);
                if ($idCol !== 'id') {
                    $builder->orWhere('id', $externalUserId);
                }
                $builder->groupEnd();
            } elseif ($email !== '' && $emailCol !== '') {
                $builder->where($emailCol, $email);
            } else {
                continue;
            }

            $row = $builder->get()->getRowArray();
            if (!is_array($row) || empty($row)) {
                continue;
            }

            $resolvedEmail = $emailCol !== '' ? (string) ($row[$emailCol] ?? '') : $email;
            $resolvedRole = $roleCol !== '' ? (string) ($row[$roleCol] ?? '') : 'employee';
            $resolvedName = $nameCol !== '' ? (string) ($row[$nameCol] ?? '') : '';
            $resolvedExternalUserId = $idCol !== '' ? (int) ($row[$idCol] ?? 0) : (int) ($row['id'] ?? 0);
            if ($resolvedExternalUserId <= 0) {
                $resolvedExternalUserId = $externalUserId;
            }

            return array(
                'external_user_id' => $resolvedExternalUserId,
                'email' => $resolvedEmail !== '' ? $resolvedEmail : $email,
                'display_name' => $resolvedName,
                'user_name' => (string) ($row['user_name'] ?? ($row['username'] ?? '')),
                'phone' => $phoneCol !== '' ? (string) ($row[$phoneCol] ?? '') : '',
                'role_key' => $resolvedRole,
                'role_title' => ucwords(str_replace('_', ' ', $this->normalizeRoleKey($resolvedRole))),
                'source_table' => $table,
                'raw' => $row,
            );
        }

        return array();
    }

    private function findFactorUserViaApi(int $externalUserId, string $email): array
    {
        try {
            $api = $this->mainUserApi();
            $result = null;

            if ($externalUserId > 0) {
                $result = $api->userById($externalUserId);
            }

            if ((empty($result) || empty($result['success']) || empty($result['user'])) && trim($email) !== '') {
                $search = $api->users(1, 5, $email, 'active');
                if (!empty($search['success']) && is_array($search['data']['users'] ?? null)) {
                    foreach ($search['data']['users'] as $candidate) {
                        if (!is_array($candidate)) {
                            continue;
                        }
                        $candidateEmail = strtolower(trim((string) ($candidate['email'] ?? '')));
                        if ($candidateEmail === strtolower(trim($email))) {
                            $result = array('success' => true, 'user' => $candidate);
                            break;
                        }
                    }
                }
            }

            if (empty($result['success']) || empty($result['user']) || !is_array($result['user'])) {
                return array();
            }

            $row = $result['user'];
            $resolvedExternalUserId = (int) ($row['id'] ?? $externalUserId);
            if ($resolvedExternalUserId <= 0) {
                return array();
            }

            $fullName = trim((string) ($row['full_name'] ?? ''));
            if ($fullName === '') {
                $fullName = trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
            }

            $roleTitle = trim((string) ($row['role_title'] ?? ''));
            if ($roleTitle === '') {
                $roleTitle = trim((string) ($row['job_title'] ?? ''));
            }
            $roleKey = trim((string) ($row['user_type'] ?? ''));
            if ($roleKey === '') {
                $roleKey = $roleTitle !== '' ? $roleTitle : 'employee';
            }
            if ($roleTitle === '') {
                $roleTitle = ucwords(str_replace('_', ' ', $this->normalizeRoleKey($roleKey)));
            }

            return array(
                'external_user_id' => $resolvedExternalUserId,
                'email' => (string) ($row['email'] ?? $email),
                'display_name' => $fullName !== '' ? $fullName : 'Finance User',
                'user_name' => (string) ($row['first_name'] ?? ($row['email'] ?? '')),
                'phone' => (string) ($row['phone'] ?? $row['alternative_phone'] ?? ''),
                'job_title' => (string) ($row['job_title'] ?? ''),
                'role_key' => $roleKey,
                'role_title' => $roleTitle,
                'source_table' => 'main_user_api',
                'raw' => $row,
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance Main User API lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    private function upsertRoleAssignment(int $companyId, int $userId, int $branchId, string $roleKey, string $roleTitle): void
    {
        if ($userId <= 0 || !$this->financeDb->tableExists('finance_roles') || !$this->financeDb->tableExists('finance_user_roles')) {
            return;
        }

        $role = $this->financeDb->table('finance_roles')
            ->where('company_id', $companyId)
            ->where('role_key', $roleKey)
            ->get()
            ->getRowArray();

        if (!is_array($role)) {
            $this->financeDb->table('finance_roles')->insert(array(
                'company_id' => $companyId,
                'role_key' => $roleKey,
                'role_name' => $roleTitle !== '' ? $roleTitle : ucwords(str_replace('_', ' ', $roleKey)),
                'description' => 'Auto-synced from factor_db role.',
                'is_system' => 0,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            $roleId = (int) $this->financeDb->insertID();
        } else {
            $roleId = (int) ($role['id'] ?? 0);
        }

        if ($roleId <= 0) {
            return;
        }

        $this->financeDb->table('finance_user_roles')
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->delete();

        $this->financeDb->table('finance_user_roles')->insert(array(
            'company_id' => $companyId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'user_id' => $userId,
            'role_id' => $roleId,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function pickColumn(array $columns, array $candidates): string
    {
        $normalized = array();
        foreach ($columns as $column) {
            $normalized[strtolower((string) $column)] = (string) $column;
        }
        foreach ($candidates as $candidate) {
            $key = strtolower((string) $candidate);
            if (isset($normalized[$key])) {
                return $normalized[$key];
            }
        }
        return '';
    }

    private function normalizeRoleKey(string $role): string
    {
        $role = strtolower(trim($role));
        $role = preg_replace('/[^a-z0-9]+/', '_', $role);
        $role = trim((string) $role, '_');
        if ($role === '') {
            return 'employee';
        }
        $aliases = array(
            'administrator' => 'admin',
            'superadmin' => 'super_admin',
            'finance_user' => 'accountant',
            'finance' => 'accountant',
            'staff' => 'employee',
            'user' => 'employee',
        );
        return $aliases[$role] ?? $role;
    }
}


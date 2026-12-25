<?php

namespace App\Models\HRMS;

use Config\HRMS_Database;
use Config\ERP_Database;
use mysqli;
use RuntimeException;

class HRMSBaseModel
{
    protected mysqli $db;
    protected string $factorSchema;
    protected $lastSqlError = '';

    protected array $hrmsTables = [
        'brands'           => 'brands',
        'branches'         => 'branches',
        'departments'      => 'hrms_departments',
        'designations'     => 'hrms_designations',
        'users'            => 'hrms_users',
        'roles'            => 'hrms_roles',
        'permissions'      => 'hrms_permissions',
        'role_permissions' => 'hrms_role_permissions',
        'user_roles'       => 'hrms_user_roles',
        'audit_logs'       => 'hrms_audit_logs',
    ];

    public function __construct()
    {
        $this->db = HRMS_Database::connect();
        $this->factorSchema = \App\Services\HRMS\Authorization\FactorSchema::name();
        $this->hrmsTables['brands'] = $this->factorSchema . '.brands';
        $this->hrmsTables['branches'] = $this->factorSchema . '.branches';
    }

    /** HRMS-owned adapter; callers keep their existing ERP identity contracts. */
    protected function createPortalModel(): HRMSPortalModel
    {
        return new HRMSPortalModel();
    }

    protected function lastSqlError(): string
    {
        return trim((string) $this->lastSqlError);
    }

    protected function setLastSqlError(string $message): void
    {
        $this->lastSqlError = $message;
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->hrmsTables[$key])) {
            throw new RuntimeException("Unknown HRMS table key: {$key}");
        }

        return $this->hrmsTables[$key];
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return [];
        }

        $rows = $this->fetchStatementRows($stmt);
        $stmt->close();

        return $rows;
    }

    /**
     * Portable SELECT result fetch for hosts without mysqlnd / stmt::get_result().
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchStatementRows(\mysqli_stmt $stmt): array
    {
        if (method_exists($stmt, 'get_result')) {
            $result = @$stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);

                return is_array($rows) ? $rows : [];
            }
        }

        if (!$stmt->store_result()) {
            log_message('error', 'HRMS SQL store_result failed: ' . $stmt->error);

            return [];
        }

        $meta = $stmt->result_metadata();
        if (!$meta) {
            return [];
        }

        $fields = [];
        $row = [];
        $bind = [];

        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
            $row[$field->name] = null;
            $bind[] = &$row[$field->name];
        }

        $meta->free();

        if (empty($fields)) {
            return [];
        }

        call_user_func_array([$stmt, 'bind_result'], $bind);

        $rows = [];
        while ($stmt->fetch()) {
            $copy = [];
            foreach ($fields as $field) {
                $copy[$field] = $row[$field];
            }
            $rows[] = $copy;
        }

        return $rows;
    }

    protected function fetchOne(string $sql, array $params = []): array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? [];
    }

    protected function executeStatement(string $sql, array $params = []): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;

        $stmt->close();

        return $ok;
    }

    protected function insertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data);
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO {$table} (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->prepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;

        $stmt->close();

        return $insertId;
    }

    /**
     * UPDATE and return the number of rows actually changed, or -1 on failure.
     *
     * The count is read before the statement is closed. Reading $this->db->affected_rows
     * after executeStatement()/updateRows() is always -1 with mysqlnd (PHP 8.x), so any
     * "exactly one row changed" guard must use this method instead.
     */
    protected function updateRowsAffected(string $table, array $data, array $where): int
    {
        if (empty($data) || empty($where)) {
            return -1;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data, $where, true);
        if (empty($data)) {
            return -1;
        }

        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }
        $whereParts = [];
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
        $stmt = $this->prepareAndExecute($sql, array_merge(array_values($data), array_values($where)));
        if (!$stmt) {
            return -1;
        }

        $affected = (int) $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $data = \App\Services\Grid\GridCompanion::prepare($this->db, $table, $data, $where, true);
        if (empty($data)) {
            return false;
        }

        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = [];
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    private function prepareAndExecute(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            $this->lastSqlError = (string) $this->db->error;
            log_message('error', 'HRMS SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            $this->lastSqlError = (string) $stmt->error;
            log_message('error', 'HRMS SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    private function getParamTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif ($param === null) {
                $types .= 's';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    protected function safeLimit($limit, int $default = 20, int $max = 100): int
    {
        $limit = (int) $limit;

        if ($limit <= 0) {
            return $default;
        }

        return min($limit, $max);
    }

    protected function safeString($value): string
    {
        return trim((string) $value);
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    protected function valueOrFallback($value, string $fallback): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : $fallback;
    }

    protected function formatDate($date): string
    {
        if (empty($date)) {
            return 'Not set';
        }

        $timestamp = strtotime((string) $date);

        if (!$timestamp) {
            return 'Not set';
        }

        return date('M d, Y', $timestamp);
    }

    /**
     * Build HRMS access context from Factor authorization only.
     *
     * Flow: Factor session → Factor HRMS authorization → local HRMS user/roles.
     * Does not require erp_users or erp_user_module_access.
     * hrms_users.factor_user_id remains the operational Factor mapping.
     */
    public function buildHrmsErpContext(int $factorUserId, string $email = '', $erpBrandHintId = '', $hrmsBrandHintId = '', $branchHintId = ''): array
    {
        $context = array(
            'erp_enabled' => true,
            'erp_can_access' => false,
            'message' => 'Factor authorization is unavailable.',
            'main_user_id' => $factorUserId,
            'erp_user_id' => $factorUserId,
            'erp_user' => array(),
            'brand_id' => '',
            'hrms_brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'brand_code' => '',
            'canonical_brand_id' => '',
            'branch_name' => '',
            'branch_code' => '',
            'module_key' => 'hrms',
            'access_level' => '',
            'module_access' => array(),
            'roles' => array(),
            'permissions' => array(),
            'accessible_brands' => array(),
            'authorization_failure_reason_code' => '',
            'authorization_checks' => array(
                'factor_account_valid' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
                'selected_brand_resolved' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
                'factor_identity_resolved' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
                'factor_hrms_authorized' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
                'factor_brand_matches' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
                'factor_branch_matches' => array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED'),
            ),
        );

        if ($factorUserId <= 0) {
            $context['message'] = 'Authenticated eFactor identity is required.';
            $context['authorization_failure_reason_code'] = 'UNAUTHENTICATED';
            return $context;
        }

        try {
            $proof = (new \App\Services\HRMS\Authorization\ErpFactorIdentityVerifier())->verify($factorUserId);
            $context['authorization_checks']['factor_account_valid'] = !empty($proof['verified'])
                ? array('status' => 'PASS', 'reason_code' => 'OK')
                : array('status' => 'FAIL', 'reason_code' => 'FACTOR_ACCOUNT_INVALID');
            $context['authorization_checks']['factor_identity_resolved'] = !empty($proof['verified'])
                ? array('status' => 'PASS', 'reason_code' => 'OK')
                : array('status' => 'FAIL', 'reason_code' => 'FACTOR_IDENTITY_UNRESOLVED');
            if (empty($proof['verified'])) {
                $identityReason = (string) ($proof['reason_code'] ?? 'FACTOR_ACCOUNT_INVALID');
                if ($identityReason === '') {
                    $identityReason = 'FACTOR_ACCOUNT_INVALID';
                }
                $context['message'] = $identityReason === 'FACTOR_UNAVAILABLE'
                    ? 'Factor authorization could not be verified.'
                    : 'Authenticated eFactor identity could not be verified.';
                $context['authorization_failure_reason_code'] = $identityReason;
                return $context;
            }

            $context['erp_user_id'] = $factorUserId;
            $context['erp_user'] = array(
                'id' => $factorUserId,
                'email' => (string) ($proof['email'] ?? $email),
                'first_name' => (string) ($proof['first_name'] ?? ''),
                'last_name' => (string) ($proof['last_name'] ?? ''),
                'display_name' => trim((string) ($proof['first_name'] ?? '') . ' ' . (string) ($proof['last_name'] ?? '')),
                'status' => 'active',
                'source' => 'factor',
            );
            $context['main_user_id'] = $factorUserId;

            $erp = $this->createPortalModel();
            $api = new \App\Services\HRMS\Authorization\FactorApiV1Client();
            $requestedBrand = \App\Services\HRMS\FactorOrganizationKey::id($erpBrandHintId);
            if ($requestedBrand === '') {
                $requestedBrand = \App\Services\HRMS\FactorOrganizationKey::id($hrmsBrandHintId);
            }
            $requestedBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchHintId);
            $eligible = array();
            $denials = array();
            $brandCandidateFound = false;
            $authFound = false;
            $authBrandMatched = false;
            $authBranchMatched = false;
            $lastDeny = '';

            try {
                $contextRows = $api->contexts($factorUserId, 'hrms');
            } catch (\Throwable $contextError) {
                log_message('error', 'Factor HRMS context request failed.');
                $context['message'] = 'Factor authorization could not be verified.';
                $context['authorization_failure_reason_code'] = 'FACTOR_UNAVAILABLE';
                $context['authorization_checks']['factor_hrms_authorized'] = array(
                    'status' => 'FAIL',
                    'reason_code' => 'FACTOR_UNAVAILABLE',
                );
                return $context;
            }

            foreach ($contextRows as $contextRow) {
                if (!is_array($contextRow) || empty($contextRow['can_access'])) {
                    continue;
                }
                $canonicalBrandId = \App\Services\HRMS\FactorOrganizationKey::id($contextRow['brand_id'] ?? '');
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($contextRow['branch_id'] ?? '');
                if ($canonicalBrandId === '' || $branchId === '') {
                    continue;
                }
                $brandCandidateFound = true;
                $authFound = true;
                $authBrandMatched = true;
                $authBranchMatched = true;
                $level = (string) ($contextRow['access_level'] ?? 'operator');
                $eligible[] = array(
                    'brand_id' => $canonicalBrandId,
                    'branch_id' => $branchId,
                    'canonical_brand_id' => $canonicalBrandId,
                    'brand_code' => $canonicalBrandId,
                    'hrms_brand_id' => $canonicalBrandId,
                    'branch_name' => (string) ($contextRow['branch_name'] ?? ''),
                    'branch_code' => (string) ($contextRow['branch_code'] ?? ''),
                    'organization_status' => 'branch_authorized',
                    'access_level' => $level,
                    'module_access' => array(
                        'allowed' => true,
                        'access_level' => $level,
                        'reason_code' => 'ACCESS_GRANTED',
                        'subscription_status' => 'active',
                    ),
                );
            }
            $brandCandidateFound = true;

            if ($lastDeny === '') {
                $lastDeny = 'BRAND_ACCESS_DENIED';
            }
            $context['authorization_checks']['selected_brand_resolved'] = $brandCandidateFound
                ? array('status' => 'PASS', 'reason_code' => 'OK')
                : array('status' => 'FAIL', 'reason_code' => 'FACTOR_UNAVAILABLE');
            $context['authorization_checks']['factor_hrms_authorized'] = $authFound
                ? array('status' => 'PASS', 'reason_code' => 'OK')
                : array('status' => 'FAIL', 'reason_code' => $lastDeny);
            $context['authorization_checks']['factor_brand_matches'] = $authFound
                ? ($authBrandMatched
                    ? array('status' => 'PASS', 'reason_code' => 'OK')
                    : array('status' => 'FAIL', 'reason_code' => 'FACTOR_BRAND_MISMATCH'))
                : array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED');
            $context['authorization_checks']['factor_branch_matches'] = $authBrandMatched
                ? ($authBranchMatched
                    ? array('status' => 'PASS', 'reason_code' => 'OK')
                    : array('status' => 'FAIL', 'reason_code' => 'FACTOR_BRANCH_MISMATCH'))
                : array('status' => 'NOT_REACHED', 'reason_code' => 'NOT_REACHED');
            $context['accessible_brands'] = $eligible;
            if (empty($eligible)) {
                if ($requestedBrand !== '' && isset($denials[$requestedBrand])) {
                    $lastDeny = $denials[$requestedBrand];
                }
                $context['message'] = 'Factor API V1 did not grant HRMS for the selected company.';
                $context['authorization_failure_reason_code'] = $lastDeny;
                $context['authorization_checks']['factor_hrms_authorized'] = array(
                    'status' => 'FAIL',
                    'reason_code' => $lastDeny,
                );
                return $context;
            }

            $selected = $eligible[0];
            $hintMatched = $requestedBrand === '';
            $branchMatched = $requestedBranch === '';
            foreach ($eligible as $row) {
                $companyId = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
                if ($requestedBrand !== '' && $companyId !== $requestedBrand) {
                    continue;
                }
                $hintMatched = true;
                $rowBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                if ($requestedBranch !== '' && $rowBranch !== $requestedBranch) {
                    continue;
                }
                $selected = $row;
                $branchMatched = true;
                break;
            }
            // Explicit brand chosen but no eligible row for that brand.
            if ($requestedBrand !== '' && !$hintMatched) {
                $hintDeny = isset($denials[$requestedBrand]) ? (string) $denials[$requestedBrand] : 'BRAND_ACCESS_DENIED';
                $context['authorization_checks']['selected_brand_resolved'] = array(
                    'status' => 'FAIL',
                    'reason_code' => $hintDeny,
                );
                $context['authorization_checks']['factor_hrms_authorized'] = array(
                    'status' => 'FAIL',
                    'reason_code' => $hintDeny,
                );
                $context['message'] = 'Requested company is not an authorized Factor HRMS company.';
                $context['authorization_failure_reason_code'] = $hintDeny;
                return $context;
            }
            // Brand matched but explicit branch was unauthorized — do not open another branch silently.
            if ($requestedBrand !== '' && $requestedBranch !== '' && !$branchMatched) {
                $context['authorization_checks']['factor_branch_matches'] = array(
                    'status' => 'FAIL',
                    'reason_code' => 'FACTOR_BRANCH_MISMATCH',
                );
                $context['authorization_checks']['factor_hrms_authorized'] = array(
                    'status' => 'FAIL',
                    'reason_code' => 'FACTOR_BRANCH_MISMATCH',
                );
                $context['message'] = 'Requested branch is not authorized for Factor HRMS in this company.';
                $context['authorization_failure_reason_code'] = 'FACTOR_BRANCH_MISMATCH';
                return $context;
            }

            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($selected['brand_id'] ?? '');
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($selected['branch_id'] ?? '');
            $decision = is_array($selected['module_access'] ?? null) ? $selected['module_access'] : array();
            if ($brandId === '' || $branchId === '' || empty($decision['allowed'])) {
                $context['message'] = 'Factor authorization could not be verified.';
                $context['authorization_failure_reason_code'] = 'FACTOR_UNAVAILABLE';
                return $context;
            }

            $moduleAccess = array(
                'id' => 0,
                'user_id' => $factorUserId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => 'hrms',
                'access_status' => 'active',
                'access_level' => (string) ($decision['access_level'] ?? ''),
                'source' => 'factor',
                'reason_code' => 'ACCESS_GRANTED',
            );
            $roles = $erp->getUserRoles($factorUserId, $brandId, $branchId, 'hrms');
            $permissions = $this->normalizeErpHrmsPermissionKeys(
                $erp->getUserPermissions($factorUserId, $brandId, $branchId, 'hrms')
            );
            $level = strtolower(trim((string) ($moduleAccess['access_level'] ?? '')));

            $context['accessible_brands'] = $eligible;
            $context['erp_can_access'] = true;
            $context['message'] = 'OK';
            $context['factor_module_json_mismatch'] = false;
            $context['brand_id'] = $brandId;
            $context['hrms_brand_id'] = $brandId;
            $context['branch_id'] = $branchId;
            $context['brand_name'] = '';
            $context['brand_code'] = $brandId;
            $context['canonical_brand_id'] = $brandId;
            $context['branch_name'] = (string) ($selected['branch_name'] ?? '');
            $context['branch_code'] = (string) ($selected['branch_code'] ?? '');
            $context['access_level'] = $level;
            $context['module_access'] = $moduleAccess;
            $context['factor_reason_code'] = 'ACCESS_GRANTED';
            $context['subscription_status'] = (string) ($decision['subscription_status'] ?? 'active');
            $context['roles'] = $roles;
            $context['permissions'] = $permissions;
            return $context;
        } catch (\Throwable $e) {
            log_message('error', 'Factor HRMS authorization failed: ' . $e->getMessage());
            $context['message'] = 'Factor HRMS authorization could not be verified.';
            $context['authorization_failure_reason_code'] = 'FACTOR_UNAVAILABLE';
            return $context;
        }
    }

    /**
     * Factor owns company discovery. A new Owner needs no hrms_users row.
     * A requested brand is only a selection hint; it is never a grant.
     *
     * @return array<int,string>
     */
    private function factorApiBrandCandidates(int $factorUserId, $requestedBrand, \App\Services\HRMS\Authorization\FactorApiV1Client $api)
    {
        if ($factorUserId <= 0) {
            return array();
        }
        $result = $api->brands($factorUserId);
        if (empty($result['ok'])) {
            // Fail closed. Do not misreport an API outage as "no company access".
            throw new \RuntimeException('Factor company discovery failed: '
                . (string) ($result['reason_code'] ?? 'FACTOR_UNAVAILABLE'));
        }
        $ids = array();
        $requestedBrand = \App\Services\HRMS\FactorOrganizationKey::id($requestedBrand);
        if ($requestedBrand !== '') {
            $ids[$requestedBrand] = $requestedBrand;
        }
        foreach ((array) ($result['brands'] ?? array()) as $brand) {
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id(
                is_array($brand) ? ($brand['brand_id'] ?? '') : $brand
            );
            if ($brandId !== '') {
                $ids[$brandId] = $brandId;
            }
        }
        return array_values($ids);
    }

    private function preferFactorDenial($current, $incoming)
    {
        $rank = array(
            'FACTOR_UNAVAILABLE' => 100,
            'AUTHENTICATION_REQUIRED' => 95,
            'FACTOR_ACCOUNT_INVALID' => 90,
            'SUBSCRIPTION_EXPIRED' => 80,
            'SUBSCRIPTION_INACTIVE' => 75,
            'SUBSCRIPTION_MISSING' => 74,
            'MEMBERSHIP_REQUIRED' => 70,
            'MEMBERSHIP_SUSPENDED' => 70,
            'MEMBERSHIP_INACTIVE' => 70,
            'MODULE_REVOKED_OVERLAY' => 60,
            'MODULE_CATALOGUE_INACTIVE' => 55,
            'MODULE_NOT_ASSIGNED' => 50,
            'BRANCH_ACCESS_DENIED' => 40,
            'BRANCH_REQUIRED' => 40,
            'BRANCH_NOT_IN_BRAND' => 40,
            'BRAND_ACCESS_DENIED' => 30,
            'INVALID_SCOPE' => 20,
        );
        $current = strtoupper(trim((string) $current));
        $incoming = strtoupper(trim((string) $incoming));
        if ($incoming === '') {
            return $current !== '' ? $current : 'FACTOR_UNAVAILABLE';
        }
        if ($current === '') {
            return $incoming;
        }
        $currentScore = isset($rank[$current]) ? $rank[$current] : 10;
        $incomingScore = isset($rank[$incoming]) ? $rank[$incoming] : 10;
        return $incomingScore >= $currentScore ? $incoming : $current;
    }

    /**
     * A Factor branch matches only when Factor confirms it belongs to this company
     * for this user. A lookup failure or an empty branch is a denial.
     */
    private function hrmsErpBranchMatchesCompany(int $factorUserId, $branchId, $companyId): bool
    {
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        $companyKey = \App\Services\HRMS\Authorization\CanonicalBrandId::code($companyId);
        if ($factorUserId <= 0 || $companyKey === '' || $branchId === '') {
            return false;
        }
        try {
            $result = (new \App\Services\HRMS\Authorization\ErpOrganizationService())->branchBelongsToCompany($factorUserId, $companyKey, $branchId);
        } catch (\Throwable $error) {
            return false;
        }

        return !empty($result['ok']);
    }

    /**
     * Branch-scoped grants must match the Factor branch. Company-wide Owner/Admin
     * (NULL/empty branch_id) may cover any verified company branch. Viewer/manager
     * with NULL branch never elevates to company-wide.
     */
    private function hrmsErpGrantCoversBranch(array $grant, $branchId, int $factorUserId, $companyId): bool
    {
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        if ($branchId === '' || !$this->hrmsErpBranchMatchesCompany($factorUserId, $branchId, $companyId)) {
            return false;
        }
        $grantBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($grant['branch_id'] ?? '');
        $level = strtolower(trim((string) ($grant['access_level'] ?? '')));
        if ($grantBranch !== '') {
            return $grantBranch === $branchId;
        }
        return in_array($level, array('owner', 'admin'), true);
    }

    /** True when Factor JSON lacks hrms while an ERP grant may still authorize entry. */
    private function hrmsFactorModuleJsonMismatch(int $factorUserId, $brandId): bool
    {
        try {
            $modules = (new \App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService())
                ->readModules($factorUserId, $brandId);
            $mismatch = !in_array('hrms', $modules, true);
            if ($mismatch) {
                log_message(
                    'warning',
                    'HRMS entry authorized by ERP grant but Factor access.module_access JSON lacks hrms for user '
                    . $factorUserId . ' brand ' . \App\Services\HRMS\Authorization\CanonicalBrandId::grantBrandKey($brandId)
                );
            }
            return $mismatch;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function normalizeErpHrmsPermissionKeys(array $permissions): array
    {
        $out = array();

        foreach ($permissions as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey === '') {
                continue;
            }

            if ($permissionKey === 'hrms.access') {
                $out[] = 'dashboard.view';
                continue;
            }

            if (strpos($permissionKey, 'hrms.') === 0) {
                $permissionKey = substr($permissionKey, 5);
            }

            if ($permissionKey !== '') {
                $out[] = $permissionKey;
            }
        }

        return array_values(array_unique($out));
    }

    /** First-run company checklist. These are HRMS operational records, not ERP grants. */
    public function companySetupReadiness($hrmsBrandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($hrmsBrandId) === '') { return array('needed' => false); }
        $counts = array();
        foreach (array(
            'branches' => $this->factorSchema . '.branches',
            'departments' => 'hrms_departments',
            'designations' => 'hrms_designations',
        ) as $key => $table) {
            $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE brand_id=? AND status='active'", array($hrmsBrandId));
            $counts[$key] = (int) ($row['total'] ?? 0);
        }
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM hrms_users WHERE brand_id=? AND user_type='employee' AND status='active'", array($hrmsBrandId));
        $counts['employees'] = (int) ($row['total'] ?? 0);
        $counts['needed'] = $counts['branches'] === 0 || $counts['departments'] === 0 || $counts['designations'] === 0;
        return $counts;
    }

    /** ERP has already authorized the SELECTED company. Never widen its scope using hints. */
    public function resolveHrmsBrandIdForScope(array $erpContext, $brandHintId = '', $explicitHrmsBrandId = ''): string
    {
        if (empty($erpContext['erp_can_access'])) {
            return '';
        }
        $selected = \App\Services\HRMS\FactorOrganizationKey::id($erpContext['hrms_brand_id'] ?? '');
        if ($selected === '') {
            return '';
        }
        $brandHintId = \App\Services\HRMS\FactorOrganizationKey::id($brandHintId);
        $explicitHrmsBrandId = \App\Services\HRMS\FactorOrganizationKey::id($explicitHrmsBrandId);
        if ($brandHintId !== '' && $brandHintId !== \App\Services\HRMS\FactorOrganizationKey::id($erpContext['brand_id'] ?? '')) {
            return '';
        }
        if ($explicitHrmsBrandId !== '' && $explicitHrmsBrandId !== $selected) {
            return '';
        }
        return $selected;
    }

    public function accessibleHrmsBrandIdsFromErpContext(array $erpContext): array
    {
        $ids = array();
        foreach ((array) ($erpContext['accessible_brands'] ?? array()) as $row) {
            $id = \App\Services\HRMS\FactorOrganizationKey::id($row['hrms_brand_id'] ?? '');
            if ($id !== '') {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Resolve identity for an ERP-approved brand without requiring a local login switch.
     * Only active local rows resolve. Inactive historical Owner shadows (user_type=system)
     * stay in place for audit attribution but cannot re-enter or auto-provision over the
     * same factor_user_id (collision path in provisionAuthorizedErpActor).
     */
    public function findHrmsUserForAuthorizedIdentity(int $factorId, int $erpId, $hrmsBrandId): array
    {
        if ($factorId <= 0 || $erpId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($hrmsBrandId) === '') {
            return array();
        }
        if ($factorId !== $erpId) {
            return array();
        }
        return $this->fetchOne(
            "SELECT u.id AS hrms_user_id, u.*, u.brand_id AS brand_code, '' AS brand_name
             FROM hrms_users u
             WHERE u.brand_id = ? AND u.factor_user_id = ? AND u.status = 'active'
             ORDER BY u.id ASC LIMIT 1",
            array($hrmsBrandId, $factorId)
        );
    }

    /**
     * Persist the local Admin role for a newly provisioned Factor brand Owner.
     * The role is an HRMS operational record. It does not create a Factor grant.
     */
    private function assignLocalOwnerRole(array $user, $brandId, $branchId)
    {
        $hrmsUserId = (int) ($user['hrms_user_id'] ?? 0);
        if ($hrmsUserId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return;
        }
        $role = $this->fetchOne(
            "SELECT id FROM hrms_roles WHERE role_key = 'admin' AND status = 'active' LIMIT 1"
        );
        if (empty($role['id'])) {
            return;
        }
        $existing = $this->fetchOne(
            'SELECT id FROM hrms_user_roles WHERE brand_id = ? AND user_id = ? AND role_id = ? ORDER BY (status = \'active\') DESC, id DESC LIMIT 1',
            array($brandId, $hrmsUserId, (int) $role['id'])
        );
        $scope = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        $branchValue = $scope !== '' ? $scope : 'All branches';
        $now = $this->now();
        // Ensure a single primary: deactivate other active roles for this user/brand.
        $this->executeStatement(
            "UPDATE hrms_user_roles SET status = 'inactive', is_primary = 0, updated_at = ? WHERE brand_id = ? AND user_id = ? AND status = 'active'",
            array($now, $brandId, $hrmsUserId)
        );
        if (!empty($existing['id'])) {
            $this->updateRows('hrms_user_roles', array(
                'branch_id' => $branchValue,
                'is_primary' => 1,
                'status' => 'active',
                'updated_at' => $now,
            ), array('id' => (int) $existing['id']));
            return;
        }
        $this->insertRow('hrms_user_roles', array(
            'brand_id' => $brandId,
            'branch_id' => $branchValue,
            'user_id' => $hrmsUserId,
            'role_id' => (int) $role['id'],
            'is_primary' => 1,
            'status' => 'active',
            'created_at' => $now,
        ));
    }

    /**
     * A nonemployee HRMS actor is an operational id for audit/legacy modules, NOT a grant.
     * Provision only for ERP-approved management/HR roles. All requests recheck ERP.
     */
    public function provisionAuthorizedErpActor(array $erpContext, int $factorId): array
    {
        if (empty($erpContext['erp_can_access']) || $factorId <= 0) {
            return array();
        }
        $erpId = (int) ($erpContext['erp_user_id'] ?? 0);
        $hrmsBrandId = \App\Services\HRMS\FactorOrganizationKey::id($erpContext['hrms_brand_id'] ?? '');
        if ($erpId <= 0 || $hrmsBrandId === '') {
            return array();
        }
        $level = strtolower((string) ($erpContext['access_level'] ?? ''));
        $roleKeys = array();
        foreach ((array) ($erpContext['roles'] ?? array()) as $role) {
            $roleKeys[] = strtolower((string) ($role['role_key'] ?? ''));
        }
        $managementRole = (bool) array_intersect($roleKeys, array(
            'hrms_hr', 'hr_manager', 'hrms_admin', 'hrms_manager', 'department_manager',
            // Soft role projection from Factor authorization access_level
            'hrms_owner', 'hrms_admin', 'hrms_manager', 'hrms_operator',
        ));
        if (!in_array($level, array('owner', 'admin', 'manager'), true) && !$managementRole) {
            return array();
        }
        $existing = $this->findHrmsUserForAuthorizedIdentity($factorId, $erpId, $hrmsBrandId);
        if ($existing) {
            return $existing;
        }
        // Do not create a shadow record over conflicting pre-existing identities.
        $collision = $this->fetchOne(
            'SELECT id FROM hrms_users WHERE brand_id = ? AND factor_user_id = ? LIMIT 1',
            array($hrmsBrandId, $factorId)
        );
        if ($collision) {
            log_message('error', 'HRMS actor identity conflict for ERP id ' . $erpId . ' brand ' . $hrmsBrandId);
            return array();
        }
        $profile = (array) ($erpContext['erp_user'] ?? array());
        $firstName = trim((string) ($profile['first_name'] ?? '')) ?: 'Owner';
        $lastName = trim((string) ($profile['last_name'] ?? ''));
        $display = trim((string) ($profile['display_name'] ?? '')) ?: trim($firstName . ' ' . $lastName);
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($erpContext['branch_id'] ?? '');
        $payload = array(
            'brand_id' => $hrmsBrandId,
            'factor_user_id' => $factorId,
            'external_email' => (string) ($profile['external_email'] ?? ($profile['email'] ?? '')),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => $display,
            'user_type' => 'system',
            // ERP already authorized entry; local can_login is for employees only.
            'can_login' => 0,
            'status' => 'active',
            'main_user_sync_status' => 'synced',
            'factor_verified_at' => $this->now(),
            'created_at' => $this->now(),
        );
        if ($branchId !== '') {
            $payload['branch_id'] = $branchId;
            $payload['factor_branch_id'] = $branchId;
        }
        $this->insertRow('hrms_users', $payload);
        return $this->findHrmsUserForAuthorizedIdentity($factorId, $erpId, $hrmsBrandId);
    }

    public function countHrmsUsersByExternalId(int $externalUserId, string $email = ''): int
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return 0;
        }

        $usersTable = $this->tableName('users');
        $whereParts = array();
        $binds = array();

        if ($externalUserId > 0) {
            $whereParts[] = 'factor_user_id = ?';
            $binds[] = $externalUserId;
        } elseif (trim($email) !== '') {
            $whereParts[] = '(external_email = ? OR work_email = ?)';
            $binds[] = trim($email);
            $binds[] = trim($email);
        }

        $row = $this->fetchOne(
            'SELECT COUNT(DISTINCT brand_id) AS total FROM ' . $usersTable
            . ' WHERE (' . implode(' OR ', $whereParts) . ") AND can_login = 1 AND status = 'active'",
            $binds
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getHrmsUserByExternalId(int $externalUserId, string $email = '', $brandHintId = ''): array
    {
        $email = trim($email);

        if ($externalUserId <= 0 && $email === '') {
            return [];
        }

        $usersTable = $this->tableName('users');
        $brandsTable = $this->tableName('brands');

        $whereParts = array();
        $binds = array();

        if ($externalUserId > 0) {
            $whereParts[] = 'u.factor_user_id = ?';
            $binds[] = $externalUserId;
        } elseif ($email !== '') {
            $whereParts[] = 'u.external_email = ?';
            $whereParts[] = 'u.work_email = ?';
            $binds[] = $email;
            $binds[] = $email;
        }

        $brandWhere = '';
        $brandHintId = \App\Services\HRMS\FactorOrganizationKey::id($brandHintId);
        if ($brandHintId !== '') {
            $brandWhere = ' AND u.brand_id = ? ';
            $binds[] = $brandHintId;
        }

        return $this->fetchOne(
            "
            SELECT
                u.id AS hrms_user_id,
                u.brand_id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.factor_user_id,
                u.external_email,
                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.mobile,
                u.user_type,
                u.can_login,
                u.status,
                b.name AS brand_name,
                b.brand_id AS brand_code
            FROM {$usersTable} u
            INNER JOIN {$brandsTable} b
                ON b.brand_id = u.brand_id
            WHERE (" . implode(' OR ', $whereParts) . ")
              {$brandWhere}
              AND u.can_login = 1
              AND u.status = 'active'
              AND b.status = 'active'
            ORDER BY (u.factor_user_id = ?) DESC, u.id ASC
            LIMIT 1
            ",
            array_merge($binds, array($externalUserId))
        );
    }

    /**
     * Why an authenticated website user did not resolve to an HRMS login.
     * Does not grant access.
     */
    public function explainMissingHrmsLogin(int $websiteUserId, $brandHintId = ''): string
    {
        if ($websiteUserId <= 0) {
            return 'not_mapped';
        }

        $usersTable = $this->tableName('users');
        $brandsTable = $this->tableName('brands');
        $row = $this->fetchOne(
            "SELECT u.id, u.brand_id, u.can_login, u.status, b.status AS brand_status
             FROM {$usersTable} u
             INNER JOIN {$brandsTable} b ON b.brand_id = u.brand_id
             WHERE u.factor_user_id = ?
             ORDER BY (u.can_login = 1) DESC, (u.status = 'active') DESC, u.id ASC
             LIMIT 1",
            array($websiteUserId)
        );
        if (empty($row)) {
            return 'not_mapped';
        }
        if ((string) ($row['brand_status'] ?? '') !== 'active') {
            return 'brand_inactive';
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandHintId) !== '' && \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '') !== \App\Services\HRMS\FactorOrganizationKey::id($brandHintId)) {
            return 'brand_mismatch';
        }
        if ((string) ($row['status'] ?? '') !== 'active') {
            return 'inactive';
        }
        if ((int) ($row['can_login'] ?? 0) !== 1) {
            return 'login_disabled';
        }
        return 'not_mapped';
    }

    /**
     * Deliberately disabled: logging in to HRMS may not re-create a revoked ERP
     * company membership. Grant changes belong exclusively to ERP administration.
     * Kept temporarily as a no-op for backward compatibility with older callers.
     */
    public function repairErpBrandAccessForEnabledEmployee(int $erpUserId, int $factorUserId, $brandId, $branchId): bool
    {
        return false;
    }

    public function hrmsLocationIdForFactorBranch($brandId, string $factorBranchId): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $factorBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($factorBranchId);
        if ($brandId === '' || $factorBranchId === '') {
            return '';
        }
        $row = $this->fetchOne(
            "SELECT id FROM {$this->factorSchema}.branches WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($factorBranchId, $brandId)
        );
        return !empty($row['id']) ? $factorBranchId : '';
    }

    /**
     * When more than one primary is still active, HR and admin outrank a leftover employee row.
     */
    public static function effectivePrimaryRankSql($roleKeyColumn = 'r.role_key'): string
    {
        return 'CASE ' . $roleKeyColumn
            . " WHEN 'owner' THEN 1 WHEN 'super_admin' THEN 1 WHEN 'brand_admin' THEN 1"
            . " WHEN 'admin' THEN 1 WHEN 'hrms_admin' THEN 1"
            . " WHEN 'hr_manager' THEN 2 WHEN 'hr' THEN 2 WHEN 'human_resources' THEN 2"
            . " WHEN 'payroll' THEN 3"
            . " WHEN 'manager' THEN 4 WHEN 'department_manager' THEN 4"
            . " WHEN 'employee' THEN 6 WHEN 'viewer' THEN 7 ELSE 5 END";
    }

    public function getHrmsUserRoles(int $hrmsUserId, $brandId = null, $locationId = ''): array
    {
        if ($hrmsUserId <= 0) {
            return [];
        }

        $userRolesTable = $this->tableName('user_roles');
        $rolesTable = $this->tableName('roles');

        $binds = [$hrmsUserId];
        $brandWhere = '';

        if ($brandId !== null && \App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') {
            $brandWhere = ' AND ur.brand_id = ? ';
            $binds[] = $brandId;
        }
        // Single primary-role model: only the effective primary assignment grants access.
        $brandWhere .= ' AND ur.is_primary = 1 ';
        $locationId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($locationId);
        if ($locationId !== '') {
            // Primary may be company-wide (NULL/empty/All branches) or branch-scoped.
            $brandWhere .= ' AND (ur.branch_id = ? OR ur.branch_id IS NULL OR ur.branch_id = \'\' OR ur.branch_id = \'All branches\') ';
            $binds[] = $locationId;
        }

        return $this->fetchAll(
            "
            SELECT
                r.id,
                r.role_key,
                r.role_name,
                ur.brand_id,
                ur.branch_id,
                ur.is_primary
            FROM {$userRolesTable} ur
            INNER JOIN {$rolesTable} r
                ON r.id = ur.role_id
            WHERE ur.user_id = ?
              {$brandWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
              AND (r.is_system = 1 OR LEFT(r.role_key, CHAR_LENGTH(CONCAT('custom_', ur.brand_id, '_'))) = CONCAT('custom_', ur.brand_id, '_'))
            ORDER BY " . self::effectivePrimaryRankSql('r.role_key') . ",
                COALESCE(ur.updated_at, ur.created_at) DESC, ur.id DESC, r.role_name ASC
            LIMIT 1
            ",
            $binds
        );
    }

    /**
     * Permission keys granted to one or more system roles (by role_key).
     * Used so Factor hrms_hr actors inherit the local HR matrix defaults.
     *
     * @param array<int,string> $roleKeys
     * @return array<int,string>
     */
    public function getPermissionKeysForRoleKeys(array $roleKeys): array
    {
        $roleKeys = array_values(array_unique(array_filter(array_map(static function ($key) {
            return strtolower(trim((string) $key));
        }, $roleKeys))));
        if ($roleKeys === []) {
            return [];
        }

        $rolesTable = $this->tableName('roles');
        $rolePermissionsTable = $this->tableName('role_permissions');
        $permissionsTable = $this->tableName('permissions');
        $placeholders = implode(',', array_fill(0, count($roleKeys), '?'));
        $rows = $this->fetchAll(
            "
            SELECT DISTINCT p.permission_key
            FROM {$rolesTable} r
            INNER JOIN {$rolePermissionsTable} rp ON rp.role_id = r.id
            INNER JOIN {$permissionsTable} p ON p.id = rp.permission_id
            WHERE r.role_key IN ({$placeholders})
              AND r.status = 'active'
              AND p.status = 'active'
            ORDER BY p.permission_key ASC
            ",
            $roleKeys
        );

        $out = [];
        foreach ($rows as $row) {
            $key = trim((string) ($row['permission_key'] ?? ''));
            if ($key !== '') {
                $out[] = $key;
            }
        }
        return $out;
    }

    public function getHrmsUserPermissions(int $hrmsUserId, $brandId = null, $locationId = ''): array
    {
        if ($hrmsUserId <= 0) {
            return [];
        }

        $userRolesTable = $this->tableName('user_roles');
        $rolesTable = $this->tableName('roles');
        $rolePermissionsTable = $this->tableName('role_permissions');
        $permissionsTable = $this->tableName('permissions');

        $binds = [$hrmsUserId];
        $brandWhere = '';

        if ($brandId !== null && \App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') {
            $brandWhere = ' AND ur.brand_id = ? ';
            $binds[] = $brandId;
        }
        // Effective permissions come only from the active primary role.
        // Stale non-primary active rows must not elevate access.
        $brandWhere .= ' AND ur.is_primary = 1 ';
        $locationId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($locationId);
        if ($locationId !== '') {
            $brandWhere .= ' AND (ur.branch_id = ? OR ur.branch_id IS NULL OR ur.branch_id = \'\' OR ur.branch_id = \'All branches\') ';
            $binds[] = $locationId;
        }

        // If multiple conflicting primaries still exist, use only the newest one.
        $rows = $this->fetchAll(
            "
            SELECT DISTINCT
                p.permission_key
            FROM {$userRolesTable} ur
            INNER JOIN {$rolesTable} r
                ON r.id = ur.role_id
            INNER JOIN {$rolePermissionsTable} rp
                ON rp.role_id = r.id
            INNER JOIN {$permissionsTable} p
                ON p.id = rp.permission_id
            WHERE ur.user_id = ?
              {$brandWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
              AND (r.is_system = 1 OR LEFT(r.role_key, CHAR_LENGTH(CONCAT('custom_', ur.brand_id, '_'))) = CONCAT('custom_', ur.brand_id, '_'))
              AND p.status = 'active'
              AND ur.id = (
                  SELECT urx.id
                  FROM {$userRolesTable} urx
                  INNER JOIN {$rolesTable} rx ON rx.id = urx.role_id AND rx.status = 'active'
                  WHERE urx.user_id = ur.user_id
                    AND urx.status = 'active'
                    AND urx.is_primary = 1
                    AND (rx.is_system = 1 OR LEFT(rx.role_key, CHAR_LENGTH(CONCAT('custom_', urx.brand_id, '_'))) = CONCAT('custom_', urx.brand_id, '_'))
                    " . ($brandId !== null && \App\Services\HRMS\FactorOrganizationKey::id($brandId) !== ''
                        ? ' AND urx.brand_id = ur.brand_id '
                        : '') . "
                  ORDER BY " . self::effectivePrimaryRankSql('rx.role_key') . ",
                    COALESCE(urx.updated_at, urx.created_at) DESC, urx.id DESC
                  LIMIT 1
              )
            ORDER BY p.permission_key ASC
            ",
            $binds
        );

        $permissions = [];

        foreach ($rows as $row) {
            if (!empty($row['permission_key'])) {
                $permissions[] = $row['permission_key'];
            }
        }

        return $permissions;
    }

    public function addAuditLog(array $data): int
    {
        $auditTable = $this->tableName('audit_logs');

        return $this->insertRow($auditTable, [
            'brand_id'     => $data['brand_id'] ?? null,
            'branch_id'    => $data['branch_id'] ?? null,
            'user_id'      => $data['user_id'] ?? null,
            'action_key'   => $data['action_key'] ?? 'unknown.action',
            'module_key'   => $data['module_key'] ?? 'system',
            'record_table' => $data['record_table'] ?? null,
            'record_id'    => $data['record_id'] ?? null,
            'old_data'     => isset($data['old_data']) ? json_encode($data['old_data']) : null,
            'new_data'     => isset($data['new_data']) ? json_encode($data['new_data']) : null,
            'ip_address'   => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'created_at'   => $this->now(),
        ]);
    }

    public function touchLastLogin(int $hrmsUserId): void
    {
        if ($hrmsUserId <= 0) {
            return;
        }

        $usersTable = $this->tableName('users');

        $this->executeStatement(
            "UPDATE {$usersTable} SET last_login_at = ? WHERE id = ? LIMIT 1",
            [$this->now(), $hrmsUserId]
        );
    }

    public function debugHrmsDatabase(): array
    {
        $usersTable = $this->tableName('users');

        $database = null;
        $result = $this->db->query("SELECT DATABASE() AS db");

        if ($result) {
            $row = $result->fetch_assoc();
            $database = $row['db'] ?? null;
        }

        return [
            'connected' => $this->db->ping(),
            'database' => $database,
            'users_total' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable}")['total'] ?? 0),
            'sample_users' => $this->fetchAll("
                SELECT id, employee_code, display_name, user_type, status
                FROM {$usersTable}
                ORDER BY id ASC
                LIMIT 10
            "),
        ];
    }

    /**
     * Expose mysqli for controlled transactional cutovers (Employees domain).
     */
    public function getMysqli(): mysqli
    {
        return $this->db;
    }

    public function beginTransaction(): bool
    {
        return $this->db->begin_transaction();
    }

    public function commitTransaction(): bool
    {
        return $this->db->commit();
    }

    public function rollbackTransaction(): bool
    {
        return $this->db->rollback();
    }
}

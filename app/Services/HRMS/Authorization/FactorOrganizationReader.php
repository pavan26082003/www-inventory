<?php

namespace App\Services\HRMS\Authorization;

use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;

/**
 * Factor Control Center reader for companies and branches.
 * This is the only class that queries factor_db2 organization tables for ERP.
 * It is read-only. ERP modules must use the organization API instead.
 * PHP 7.4 compatible.
 */
class FactorOrganizationReader
{
    /** @var string */
    private $factorSchema;

    /**
     * Empty schema uses the CodeIgniter default connection and unqualified tables.
     * A non-empty schema is only for disposable tests that query a clone database.
     *
     * @param string $factorSchema
     */
    public function __construct($factorSchema = '')
    {
        $schema = preg_replace('/[^A-Za-z0-9_]/', '', (string) $factorSchema);
        $this->factorSchema = $schema;
    }

    private function qualify($table)
    {
        $table = preg_replace('/[^A-Za-z0-9_]/', '', (string) $table);
        if ($this->factorSchema === '') {
            return '`' . $table . '`';
        }
        return '`' . $this->factorSchema . '`.`' . $table . '`';
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    public function listCompanies($factorUserId)
    {
        $user = $this->requireUser($factorUserId);
        if (empty($user['ok'])) {
            return $user;
        }
        $accessRows = $this->rows(
            "SELECT brand_id FROM " . $this->qualify('access') . "
             WHERE user_id = ? AND access_status = 'active'
             ORDER BY brand_id ASC",
            'i',
            array((int) $factorUserId)
        );
        if (isset($accessRows['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        $companies = array();
        $seen = array();
        foreach ($accessRows as $accessRow) {
            $storedKey = $this->normalizeCompanyId($accessRow['brand_id'] ?? '');
            if ($storedKey === '' || isset($seen[$storedKey])) {
                continue;
            }
            $brand = $this->findBrand($storedKey);
            if (isset($brand['error'])) {
                return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
            }
            if (empty($brand['id']) || strtolower((string) ($brand['status'] ?? '')) !== 'active') {
                continue;
            }
            $seen[$storedKey] = true;
            $companies[] = $this->companyPayload($brand, $storedKey);
        }
        return $this->success($companies);
    }

    /**
     * @param int $factorUserId
     * @param mixed $companyId
     * @return array
     */
    public function getCompany($factorUserId, $companyId)
    {
        $user = $this->requireUser($factorUserId);
        if (empty($user['ok'])) {
            return $user;
        }
        $companyId = $this->normalizeCompanyId($companyId);
        if ($companyId === '') {
            return $this->failure('invalid_company_id', 'Company id must be the canonical Brand ID.');
        }
        $brand = $this->findBrand($companyId);
        if (isset($brand['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        if (empty($brand['id'])) {
            return $this->failure('company_not_found', 'Factor company was not found.');
        }
        if (strtolower((string) $brand['status']) !== 'active') {
            return $this->failure('company_inactive', 'Factor company is not active.');
        }
        $access = $this->accessResult((int) $factorUserId, $companyId);
        if (empty($access['ok'])) {
            return $access;
        }
        $published = trim((string) ($brand['brand_id'] ?? ''));
        if ($published === '' || $published === (string) ($brand['id'] ?? '')) {
            $published = $companyId;
        }
        return $this->success($this->companyPayload($brand, $published));
    }

    /**
     * @param int $factorUserId
     * @param mixed $companyId
     * @return array
     */
    public function listBranches($factorUserId, $companyId)
    {
        $company = $this->getCompany($factorUserId, $companyId);
        if (empty($company['ok'])) {
            return $company;
        }
        $companyId = (string) $company['data']['company_id'];
        $rows = $this->rows(
            "SELECT id, brand_id, branch_name, branch_code, status, is_head_office, city, state
             FROM " . $this->qualify('branches') . "
             WHERE brand_id = ? AND status = 'active'
             ORDER BY is_head_office DESC, branch_name ASC, id ASC",
            's',
            array($companyId)
        );
        if (isset($rows['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        $branches = array();
        foreach ($rows as $row) {
            $branches[] = $this->branchPayload($row);
        }
        return $this->success($branches);
    }

    /**
     * @param int $factorUserId
     * @param mixed $branchId
     * @return array
     */
    public function getBranch($factorUserId, $branchId)
    {
        $user = $this->requireUser($factorUserId);
        if (empty($user['ok'])) {
            return $user;
        }
        $branchId = $this->normalizeBranchId($branchId);
        if ($branchId === '') {
            return $this->failure('invalid_branch_id', 'Branch id must be the Factor branch id.');
        }
        $row = $this->one(
            "SELECT id, brand_id, branch_name, branch_code, status, is_head_office, city, state
             FROM " . $this->qualify('branches') . " WHERE id = ? LIMIT 1",
            's',
            array($branchId)
        );
        if (isset($row['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        if (empty($row['id'])) {
            return $this->failure('branch_not_found', 'Factor branch was not found.');
        }
        $companyId = $this->normalizeCompanyId($row['brand_id'] ?? '');
        if ($companyId === '') {
            return $this->failure('branch_company_mismatch', 'This branch does not belong to an active company.');
        }
        $access = $this->accessResult((int) $factorUserId, $companyId);
        if (empty($access['ok'])) {
            if (($access['error']['code'] ?? '') === 'company_forbidden') {
                return $this->failure('branch_forbidden', 'You do not have access to this branch.');
            }
            return $access;
        }
        $company = $this->findBrand($companyId);
        if (isset($company['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        if (empty($company['id'])) {
            return $this->failure('company_not_found', 'Factor company was not found.');
        }
        if (strtolower((string) ($company['status'] ?? '')) !== 'active') {
            return $this->failure('company_inactive', 'Factor company is not active.');
        }
        if (strtolower((string) ($row['status'] ?? '')) !== 'active') {
            return $this->failure('branch_inactive', 'Factor branch is not active.');
        }
        return $this->success($this->branchPayload($row));
    }

    /**
     * @param int $factorUserId
     * @param mixed $companyId
     * @param mixed $branchId
     * @return array
     */
    public function branchBelongsToCompany($factorUserId, $companyId, $branchId)
    {
        $branch = $this->getBranch($factorUserId, $branchId);
        if (empty($branch['ok'])) {
            return $branch;
        }
        $companyId = $this->normalizeCompanyId($companyId);
        $storedCompanyId = (string) ($branch['data']['company_id'] ?? '');
        if ($companyId === '' || !$this->sameBrand($companyId, $storedCompanyId)) {
            return $this->failure('branch_company_mismatch', 'This branch does not belong to the company.');
        }
        $published = $storedCompanyId;
        $brand = $this->findBrand($companyId);
        $code = trim((string) ($brand['brand_id'] ?? ''));
        if ($code !== '' && $code !== (string) ($brand['id'] ?? '')) {
            $published = $code;
        }
        return $this->success(array(
            'company_id' => $published,
            'branch_id' => (string) $branch['data']['branch_id'],
            'belongs' => true,
        ));
    }

    /**
     * @param mixed $companyId
     * @return string
     */
    public function normalizeCompanyId($companyId)
    {
        $companyId = trim((string) $companyId);
        if (preg_match('/^[1-9][0-9]{0,17}$/', $companyId)) {
            return $companyId;
        }
        if (preg_match('/^[A-Za-z][A-Za-z0-9-]{2,79}$/', $companyId)) {
            return $companyId;
        }
        return '';
    }

    /**
     * @param mixed $branchId
     * @return string
     */
    public function normalizeBranchId($branchId)
    {
        $branchId = trim((string) $branchId);
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $branchId)) {
            return '';
        }
        return $branchId;
    }

    /**
     * @param int $factorUserId
     * @return array
     */
    private function requireUser($factorUserId)
    {
        $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            return $this->failure('unverified_user', (string) ($proof['message'] ?? 'Factor identity was not verified.'));
        }
        return array('ok' => true);
    }

    /**
     * Database failures stay organization_unavailable. A missing membership is forbidden.
     *
     * @param int $factorUserId
     * @param string $companyId
     * @return array
     */
    private function accessResult($factorUserId, $companyId)
    {
        $keys = array((string) $companyId);
        $brand = $this->findBrand($companyId);
        if (!isset($brand['error']) && !empty($brand['id'])) {
            $keys[] = (string) $brand['id'];
            $code = trim((string) ($brand['brand_id'] ?? ''));
            if ($code !== '') {
                $keys[] = $code;
            }
        }
        $keys = array_values(array_unique($keys));
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $types = 'i' . str_repeat('s', count($keys));
        $params = array_merge(array((int) $factorUserId), $keys);
        $row = $this->one(
            "SELECT id FROM " . $this->qualify('access') . "
             WHERE user_id = ? AND brand_id IN ({$placeholders}) AND access_status = 'active' LIMIT 1",
            $types,
            $params
        );
        if (isset($row['error'])) {
            return $this->failure('organization_unavailable', 'Factor organization data is unavailable.');
        }
        if (empty($row['id'])) {
            return $this->failure('company_forbidden', 'You do not have access to this company.');
        }
        return array('ok' => true);
    }

    /**
     * @param string $left
     * @param string $right
     * @return bool
     */
    private function sameBrand($left, $right)
    {
        $leftBrand = $this->findBrand($this->normalizeCompanyId($left));
        $rightBrand = $this->findBrand($this->normalizeCompanyId($right));
        if (isset($leftBrand['error']) || isset($rightBrand['error'])) {
            return false;
        }
        $leftId = (int) ($leftBrand['id'] ?? 0);
        $rightId = (int) ($rightBrand['id'] ?? 0);
        return $leftId > 0 && $leftId === $rightId;
    }

    /**
     * @param array $row
     * @return array
     */
    private function companyPayload(array $row, $storedKey)
    {
        $canonical = trim((string) ($row['brand_id'] ?? ''));
        $surrogate = trim((string) ($row['id'] ?? ''));
        if ($canonical === '' || $canonical === $surrogate) {
            $canonical = '';
        }
        return array(
            'company_id' => (string) $storedKey,
            'canonical_brand_id' => $canonical,
            'surrogate_id' => $surrogate,
            'brand_code' => $canonical,
            'name' => (string) ($row['name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? ''),
        );
    }

    /**
     * Resolve a stored company key. A numeric key is the surrogate brands.id.
     * Any other accepted key is the canonical brands.brand_id.
     *
     * @param string $companyKey
     * @return array
     */
    private function findBrand($companyKey)
    {
        if (preg_match('/^[1-9][0-9]{0,17}$/', $companyKey)) {
            return $this->one(
                "SELECT id, brand_id, name, status, city, state, country
                 FROM " . $this->qualify('brands') . " WHERE id = ? LIMIT 1",
                'i',
                array((int) $companyKey)
            );
        }
        return $this->one(
            "SELECT id, brand_id, name, status, city, state, country
             FROM " . $this->qualify('brands') . " WHERE brand_id = ? LIMIT 1",
            's',
            array($companyKey)
        );
    }

    /**
     * @param array $row
     * @return array
     */
    private function branchPayload(array $row)
    {
        $city = trim((string) ($row['city'] ?? ''));
        $state = trim((string) ($row['state'] ?? ''));
        return array(
            'branch_id' => (string) $row['id'],
            'company_id' => (string) $row['brand_id'],
            'branch_name' => (string) ($row['branch_name'] ?? ''),
            'branch_code' => (string) ($row['branch_code'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'is_head_office' => (int) ($row['is_head_office'] ?? 0) === 1,
            'city' => $city,
            'state' => $state,
            'location' => trim($city . ($city !== '' && $state !== '' ? ', ' : '') . $state),
        );
    }

    /**
     * @param mixed $data
     * @return array
     */
    private function success($data)
    {
        return array('ok' => true, 'data' => $data);
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    private function failure($code, $message)
    {
        return array('ok' => false, 'error' => array('code' => $code, 'message' => $message));
    }

    /**
     * @param string $sql
     * @param string $types
     * @param array $params
     * @return array
     */
    private function one($sql, $types, array $params)
    {
        $rows = $this->rows($sql, $types, $params);
        if (isset($rows['error'])) {
            return $rows;
        }
        return isset($rows[0]) ? $rows[0] : array();
    }

    /**
     * @param string $sql
     * @param string $types
     * @param array $params
     * @return array
     */
    private function mysqli()
    {
        if ($this->factorSchema !== '') {
            throw new \RuntimeException('HRMS Factor reader only supports the existing default connection.');
        }
        $db = \Config\Database::connect();
        if (method_exists($db, 'initialize')) {
            $db->initialize();
        }
        $conn = $db->connID;
        if (!$conn instanceof \mysqli) {
            throw new \RuntimeException('The default database connection is unavailable.');
        }
        return $conn;
    }

    private function rows($sql, $types, array $params)
    {
        try {
            $db = $this->mysqli();
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                log_message('error', 'Factor organization SELECT prepare failed. schema=' . $this->factorSchema . ' errno=' . (int) $db->errno);
                return array('error' => true);
            }
            $this->bind($stmt, $types, $params);
            if (!$stmt->execute()) {
                log_message('error', 'Factor organization SELECT execute failed. schema=' . $this->factorSchema . ' errno=' . (int) $stmt->errno);
                $stmt->close();
                return array('error' => true);
            }
            $rows = \App\Services\HRMS\Authorization\MysqliStatementRows::all($stmt);
            $stmt->close();
            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'Factor organization SELECT unavailable. schema=' . $this->factorSchema . ' cause=' . get_class($e) . ': ' . $e->getMessage());
            return array('error' => true);
        }
    }

    /**
     * @param \mysqli_stmt $stmt
     * @param string $types
     * @param array $params
     * @return void
     */
    private function bind($stmt, $types, array $params)
    {
        if ($types === '' || $params === array()) {
            return;
        }
        $refs = array();
        foreach ($params as $index => $value) {
            $refs[$index] = &$params[$index];
        }
        $stmt->bind_param($types, ...$refs);
    }
}

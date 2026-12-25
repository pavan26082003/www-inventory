<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorConnection;
use mysqli;

/**
 * factor_db2.users — Factor identity only.
 * PHP 7.4.33 compatible.
 */
class FactorUserModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    /**
     * A failed prepare or execute must not look like "no account".
     *
     * @param string $sql
     * @return \mysqli_stmt
     */
    private function statement($sql)
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('Factor identity query failed.');
        }
        return $stmt;
    }

    /**
     * Execute a SELECT. A missing mysqlnd get_result() must not fatal.
     * A failed prepare, execute, or result read still throws.
     *
     * @param \mysqli_stmt $stmt
     * @return array<int,array<string,mixed>>
     */
    private function rows($stmt)
    {
        if (!$stmt->execute()) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        if (function_exists('mysqli_stmt_get_result')) {
            $res = $stmt->get_result();
            if (!$res instanceof \mysqli_result) {
                $stmt->close();
                throw new \RuntimeException('Factor identity query failed.');
            }
            $rows = array();
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $res->free();
            return $rows;
        }
        $fetched = \App\Services\Factor\FactorStatementRows::all($stmt);
        if (!is_array($fetched)) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        return $fetched;
    }

    public function findById($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }
        $stmt = $this->statement("SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id FROM users WHERE id = ? AND deleted = 0 LIMIT 1");
        if (!$stmt->bind_param('i', $userId)) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        $rows = $this->rows($stmt);
        $stmt->close();
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
    }

    public function findByEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return array();
        }
        $stmt = $this->statement("SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id FROM users WHERE LOWER(email) = ? AND deleted = 0 LIMIT 1");
        if (!$stmt->bind_param('s', $email)) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        $rows = $this->rows($stmt);
        $stmt->close();
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
    }

    /**
     * Match phone by trailing digits so +91 / spacing variants still resolve.
     *
     * @return array<int,array<string,mixed>>
     */
    public function findByPhoneDigits($digits, $limit = 5)
    {
        $digits = preg_replace('/\D+/', '', (string) $digits);
        $limit = max(1, min(20, (int) $limit));
        if ($digits === '' || strlen($digits) < 6) {
            return array();
        }
        $needle = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        $like = '%' . $needle;
        $sql = "SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id
                FROM users
                WHERE deleted = 0
                  AND REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone,''),' ',''),'-',''),'+',''),'(','') LIKE ?
                ORDER BY id ASC
                LIMIT ?";
        $stmt = $this->statement($sql);
        if (!$stmt->bind_param('si', $like, $limit)) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        $fetched = $this->rows($stmt);
        $rows = array();
        foreach ($fetched as $row) {
            $stored = preg_replace('/\D+/', '', (string) ($row['phone'] ?? ''));
            if ($stored === '') {
                continue;
            }
            if ($stored === $digits
                || (strlen($stored) >= 10 && strlen($digits) >= 10 && substr($stored, -10) === substr($digits, -10))
                || (strlen($needle) < 10 && substr($stored, -strlen($needle)) === $needle)
            ) {
                $rows[] = $row;
            }
        }
        $stmt->close();
        return $rows;
    }

    /**
     * @param array<int,int|string> $ids
     * @return array<int,array<string,mixed>>
     */
    public function findDisplayNames(array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        $clean = array_slice(array_values($clean), 0, 200);
        if (!$clean) {
            return array();
        }
        $marks = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, first_name, last_name, email, grid_id FROM users WHERE deleted = 0 AND id IN ({$marks})"
        );
        if (!$stmt) {
            return array();
        }
        $types = str_repeat('i', count($clean));
        $stmt->bind_param($types, ...$clean);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = array();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    /**
     * @param array<int,int> $ids
     * @return array<int,int>
     */
    public function idsInBrandScope($brandId, array $ids)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        $clean = array_slice(array_values($clean), 0, 200);
        if ($brandId === '' || !$clean) {
            return array();
        }
        $marks = implode(',', array_fill(0, count($clean), '?'));
        $types = 's' . str_repeat('i', count($clean));
        $params = array_merge(array($brandId), $clean);
        $allowed = array();
        $queries = array(
            "SELECT user_id FROM access WHERE brand_id = ? AND user_id IN ({$marks})",
            "SELECT user_id FROM user_module_access WHERE brand_id = ? AND user_id IN ({$marks})",
        );
        foreach ($queries as $sql) {
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                continue;
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $id = (int) ($row['user_id'] ?? 0);
                if ($id > 0) {
                    $allowed[$id] = $id;
                }
            }
            $stmt->close();
        }
        $stmt = $this->db->prepare('SELECT current_owner_user_id, user_id FROM brands WHERE brand_id = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $brandId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            if (is_array($row)) {
                foreach (array((int) ($row['current_owner_user_id'] ?? 0), (int) ($row['user_id'] ?? 0)) as $id) {
                    if ($id > 0 && in_array($id, $clean, true)) {
                        $allowed[$id] = $id;
                    }
                }
            }
        }
        return array_values($allowed);
    }

    public function search($page, $limit, $search = '', $status = '')
    {
        $page = max(1, (int) $page);
        $limit = max(1, min(100, (int) $limit));
        $offset = ($page - 1) * $limit;
        $search = trim((string) $search);
        $status = strtolower(trim((string) $status));

        $where = array('deleted = 0');
        $types = '';
        $params = array();
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(email LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR CAST(id AS CHAR) = ? OR grid_id = ?)';
            $types .= 'ssssss';
            $params = array_merge($params, array($like, $like, $like, $like, $search, $search));
        }
        if (in_array($status, array('active', 'inactive'), true)) {
            $where[] = 'status = ?';
            $types .= 's';
            $params[] = $status;
        }
        $sqlWhere = implode(' AND ', $where);

        $total = 0;
        $countSql = 'SELECT COUNT(*) AS c FROM users WHERE ' . $sqlWhere;
        $stmt = $this->db->prepare($countSql);
        if ($stmt) {
            if ($types !== '') {
                $bind = array($types);
                foreach ($params as $k => $v) {
                    $bind[] = &$params[$k];
                }
                call_user_func_array(array($stmt, 'bind_param'), $bind);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            $crow = $res ? $res->fetch_assoc() : array();
            $total = (int) ($crow['c'] ?? 0);
            $stmt->close();
        }

        $listSql = 'SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id FROM users WHERE ' . $sqlWhere . ' ORDER BY id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($listSql);
        $users = array();
        if ($stmt) {
            $types2 = $types . 'ii';
            $params2 = $params;
            $params2[] = $limit;
            $params2[] = $offset;
            $bind = array($types2);
            foreach ($params2 as $k => $v) {
                $bind[] = &$params2[$k];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($res && ($row = $res->fetch_assoc())) {
                $users[] = $row;
            }
            $stmt->close();
        }

        return array('users' => $users, 'page' => $page, 'limit' => $limit, 'total' => $total);
    }

    /**
     * Identity row including inactive and deleted accounts.
     *
     * @param int $userId
     * @param bool $includeHistorical
     * @return array<string,mixed>
     */
    public function findIdentityById($userId, $includeHistorical = true)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }
        if (!$includeHistorical) {
            return $this->findById($userId);
        }
        $stmt = $this->db->prepare('SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id FROM users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    /**
     * @param string $gridId
     * @param bool $includeHistorical
     * @return array<int,array<string,mixed>>
     */
    public function findByGridId($gridId, $includeHistorical = true)
    {
        $gridId = trim((string) $gridId);
        if ($gridId === '' || strlen($gridId) > 100) {
            return array();
        }
        $sql = 'SELECT id, first_name, last_name, email, phone, status, user_type, role_id, image, address, deleted, disable_login, job_title, created_at, last_online, grid_id FROM users WHERE grid_id = ?';
        if (!$includeHistorical) {
            $sql .= ' AND deleted = 0';
        }
        $sql .= ' LIMIT 3';
        $stmt = $this->statement($sql);
        if (!$stmt->bind_param('s', $gridId)) {
            $stmt->close();
            throw new \RuntimeException('Factor identity query failed.');
        }
        $fetched = $this->rows($stmt);
        $rows = array();
        foreach ($fetched as $row) {
            $stored = trim((string) ($row['grid_id'] ?? ''));
            if ($stored !== '' && strcmp($stored, $gridId) === 0) {
                $rows[] = $row;
            }
        }
        $stmt->close();
        return $rows;
    }

    /**
     * @param array<int,int|string> $ids
     * @return array<int,array<string,mixed>>
     */
    public function gridMap(array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        $clean = array_slice(array_values($clean), 0, 50);
        if (!$clean) {
            return array();
        }
        $marks = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare("SELECT id, grid_id, status, deleted, disable_login FROM users WHERE id IN ({$marks})");
        if (!$stmt) {
            return array();
        }
        $types = str_repeat('i', count($clean));
        $bind = array($types);
        foreach ($clean as $key => $value) {
            $clean[$key] = (int) $value;
            $bind[] = &$clean[$key];
        }
        if (!call_user_func_array(array($stmt, 'bind_param'), $bind)) {
            $stmt->close();
            return array();
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $found = array();
        while ($res && ($row = $res->fetch_assoc())) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $found[$id] = $row;
            }
        }
        $stmt->close();
        $out = array();
        foreach ($clean as $id) {
            if (!isset($found[$id])) {
                $out[] = array(
                    'user_id' => $id,
                    'grid_id' => null,
                    'exists' => false,
                    'status' => '',
                    'deleted' => 0,
                );
                continue;
            }
            $grid = trim((string) ($found[$id]['grid_id'] ?? ''));
            $out[] = array(
                'user_id' => $id,
                'grid_id' => $grid === '' ? null : $grid,
                'exists' => true,
                'status' => (string) ($found[$id]['status'] ?? ''),
                'deleted' => (int) ($found[$id]['deleted'] ?? 0),
            );
        }
        return $out;
    }
}

<?php

namespace App\Services\Grid;

use App\Services\Factor\FactorGridIdentity;

/**
 * Fills GRID companion columns from the authoritative Factor mapping.
 * A supplied GRID ID is stored only when it matches that mapping.
 * PHP 7.4 compatible.
 */
class GridCompanion
{
    /** @var callable|null */
    private static $resolver;

    /** @var array<int,array{grid:?string,exists:bool,error:string}> */
    private static $memory = array();

    /** @var array<string,mixed>|null */
    private static $cacheStore = null;

    /**
     * @param callable|null $resolver function(array $ids): array{ok:bool,error:string,rows:array}
     */
    public static function setResolver($resolver)
    {
        self::$resolver = $resolver;
        self::$memory = array();
        self::$cacheStore = array();
    }

    /**
     * @param \mysqli $db
     * @param string $table
     * @param array<string,mixed> $data
     * @param array<string,mixed> $where
     * @param bool $isUpdate
     * @return array<string,mixed>
     */
    public static function prepare($db, $table, array $data, array $where = array(), $isUpdate = false)
    {
        $pairs = GridColumnMap::forTable($table);
        if (!$pairs || !$data) {
            return $data;
        }
        $bare = GridColumnMap::bareTable($table);
        $columns = self::columnSet($db, $bare);
        $existing = $isUpdate ? self::loadExisting($db, $bare, $where, $pairs) : array();
        $unreadable = !empty($existing['__unreadable']);
        $wanted = array();
        foreach ($pairs as $numericColumn => $gridColumn) {
            if (!isset($columns[$gridColumn])) {
                continue;
            }
            $id = 0;
            if (array_key_exists($numericColumn, $data)) {
                $id = self::numericId($data[$numericColumn]);
            } elseif (array_key_exists($gridColumn, $data) && isset($existing[$numericColumn])) {
                $id = self::numericId($existing[$numericColumn]);
            }
            if ($id > 0) {
                $wanted[$id] = $id;
            }
        }
        $resolved = self::resolveMany(array_values($wanted));
        foreach ($pairs as $numericColumn => $gridColumn) {
            $hasNumeric = array_key_exists($numericColumn, $data);
            $hasGrid = array_key_exists($gridColumn, $data);
            if (!$hasNumeric && !$hasGrid) {
                continue;
            }
            if (!isset($columns[$gridColumn])) {
                continue;
            }
            $supplied = $hasGrid ? FactorGridIdentity::supplied($data[$gridColumn]) : FactorGridIdentity::supplied(null);
            if (!empty($supplied['present']) && empty($supplied['valid'])) {
                throw new GridIdentityConflictException('GRID ID is malformed for ' . $gridColumn . '.');
            }
            $id = $hasNumeric ? self::numericId($data[$numericColumn]) : self::numericId($existing[$numericColumn] ?? null);
            $existingId = self::numericId($existing[$numericColumn] ?? null);
            $unchanged = $isUpdate && $hasNumeric && $existingId > 0 && $existingId === $id;
            if (!$hasNumeric && $hasGrid) {
                if ($id <= 0) {
                    throw new GridIdentityConflictException('GRID ID was supplied without a Factor user id for ' . $numericColumn . '.');
                }
                $item = isset($resolved[$id]) ? $resolved[$id] : array('grid' => null, 'exists' => false, 'error' => 'FACTOR_GRID_API_FAILED');
                if (!empty($item['error']) || empty($item['exists'])) {
                    throw new GridIdentityConflictException('GRID ID could not be verified for Factor user ' . $id . '.');
                }
                $authoritative = $item['grid'] === null ? '' : (string) $item['grid'];
                $given = !empty($supplied['present']) ? (string) $supplied['value'] : $authoritative;
                if ($authoritative === '' || strcmp($authoritative, $given) !== 0) {
                    throw new GridIdentityConflictException('GRID ID does not match Factor user ' . $id . '.');
                }
                $data[$gridColumn] = $authoritative;
                continue;
            }
            if ($id <= 0) {
                if (!empty($supplied['present'])) {
                    throw new GridIdentityConflictException('GRID ID was supplied without a Factor user id for ' . $numericColumn . '.');
                }
                $data[$gridColumn] = null;
                continue;
            }
            $item = isset($resolved[$id]) ? $resolved[$id] : array('grid' => null, 'exists' => false, 'error' => 'FACTOR_GRID_API_FAILED');
            if (!empty($supplied['present'])) {
                if (!empty($item['error']) || empty($item['exists']) || $item['grid'] === null || strcmp((string) $item['grid'], (string) $supplied['value']) !== 0) {
                    throw new GridIdentityConflictException('GRID ID does not match Factor user ' . $id . '.');
                }
            }
            if (!empty($item['error'])) {
                if ($unchanged || ($isUpdate && !$hasNumeric) || $unreadable) {
                    unset($data[$gridColumn]);
                    continue;
                }
                if ($isUpdate && $hasNumeric && $existingId > 0 && $existingId !== $id) {
                    $data[$gridColumn] = null;
                    continue;
                }
                $data[$gridColumn] = null;
                continue;
            }
            if (empty($item['exists'])) {
                if (!empty($supplied['present'])) {
                    throw new GridIdentityConflictException('GRID ID does not match Factor user ' . $id . '.');
                }
                $data[$gridColumn] = null;
                continue;
            }
            $data[$gridColumn] = $item['grid'];
        }
        return $data;
    }

    /**
     * @param array<int,int> $ids
     * @return array<int,array{grid:?string,exists:bool,error:string}>
     */
    public static function resolveMany(array $ids)
    {
        $missing = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0 || isset(self::$memory[$id])) {
                continue;
            }
            $session = self::sessionGrid($id);
            if ($session !== null) {
                self::$memory[$id] = $session;
                continue;
            }
            $cached = self::cacheGet($id);
            if ($cached !== null) {
                self::$memory[$id] = $cached;
            } else {
                $missing[$id] = $id;
            }
        }
        if ($missing) {
            $response = self::call(array_values($missing));
            $byId = array();
            if (!empty($response['ok'])) {
                foreach ($response['rows'] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $id = (int) ($row['user_id'] ?? 0);
                    if ($id <= 0) {
                        continue;
                    }
                    $grid = FactorGridIdentity::clean($row['grid_id'] ?? '');
                    $byId[$id] = array(
                        'grid' => $grid === '' ? null : $grid,
                        'exists' => !empty($row['exists']),
                        'error' => '',
                    );
                }
            }
            foreach ($missing as $id) {
                if (isset($byId[$id])) {
                    self::$memory[$id] = $byId[$id];
                } else {
                    self::$memory[$id] = array(
                        'grid' => null,
                        'exists' => false,
                        'error' => !empty($response['ok']) ? '' : (string) ($response['error'] ?? 'FACTOR_GRID_API_FAILED'),
                    );
                }
                self::cachePut($id, self::$memory[$id], self::$memory[$id]['error'] === '' ? 600 : 30);
            }
        }
        $out = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && isset(self::$memory[$id])) {
                $out[$id] = self::$memory[$id];
            }
        }
        return $out;
    }

    /**
     * @param array<int,int> $ids
     * @return array{ok:bool,error:string,rows:array}
     */
    private static function call(array $ids)
    {
        if (self::$resolver !== null) {
            $result = call_user_func(self::$resolver, $ids);
            return is_array($result) ? $result : array('ok' => false, 'error' => 'FACTOR_GRID_API_FAILED', 'rows' => array());
        }
        return (new FactorGridHttpClient())->map($ids);
    }

    /**
     * @param int $id
     * @return array{grid:?string,exists:bool,error:string}|null
     */
    private static function sessionGrid($id)
    {
        if (!function_exists('session')) {
            return null;
        }
        try {
            $session = session();
            if (!$session || (int) $session->get('factor_grid_verified') !== 1) {
                return null;
            }
            if ((int) $session->get('user_id') !== (int) $id) {
                return null;
            }
            $grid = $session->get('factor_grid_id');
            $grid = $grid === null ? '' : FactorGridIdentity::clean($grid);
            return array(
                'grid' => $grid === '' ? null : $grid,
                'exists' => true,
                'error' => '',
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param mixed $value
     * @return int
     */
    private static function numericId($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value) || (is_string($value) && preg_match('/^\d+$/', $value))) {
            return (int) $value;
        }
        return 0;
    }

    /**
     * @param \mysqli $db
     * @param string $table
     * @param array<string,mixed> $where
     * @param array<string,string> $pairs
     * @return array<string,mixed>
     */
    private static function loadExisting($db, $table, array $where, array $pairs)
    {
        if (!$where || !preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return array();
        }
        $select = array();
        foreach ($pairs as $numeric => $grid) {
            if (preg_match('/^[A-Za-z0-9_]+$/', $numeric)) {
                $select[$numeric] = '`' . $numeric . '`';
            }
            if (preg_match('/^[A-Za-z0-9_]+$/', $grid)) {
                $select[$grid] = '`' . $grid . '`';
            }
        }
        $whereSql = array();
        $types = '';
        $values = array();
        foreach ($where as $column => $value) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $column)) {
                continue;
            }
            $whereSql[] = '`' . $column . '` = ?';
            $types .= is_int($value) ? 'i' : 's';
            $values[] = $value;
        }
        if (!$select || !$whereSql) {
            return array('__unreadable' => true);
        }
        $sql = 'SELECT ' . implode(', ', $select) . ' FROM `' . $table . '` WHERE ' . implode(' AND ', $whereSql) . ' LIMIT 1';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array('__unreadable' => true);
        }
        $stmt->bind_param($types, ...$values);
        if (!$stmt->execute()) {
            $stmt->close();
            return array('__unreadable' => true);
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    /**
     * @param \mysqli $db
     * @param string $table
     * @return array<string,bool>
     */
    private static function columnSet($db, $table)
    {
        $key = spl_object_hash($db) . '.' . $table;
        static $cache = array();
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $set = array();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            $cache[$key] = $set;
            return $set;
        }
        $result = $db->query('SHOW COLUMNS FROM `' . $table . '`');
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $name = (string) ($row['Field'] ?? '');
                if ($name !== '') {
                    $set[$name] = true;
                }
            }
            $result->free();
        }
        $cache[$key] = $set;
        return $set;
    }

    /**
     * @param int $id
     * @return array{grid:?string,exists:bool,error:string}|null
     */
    private static function cacheGet($id)
    {
        $all = self::readCache();
        $key = (string) $id;
        if (!isset($all[$key]) || !is_array($all[$key])) {
            return null;
        }
        if ((int) ($all[$key]['until'] ?? 0) < time()) {
            return null;
        }
        return array(
            'grid' => $all[$key]['grid'] === null || $all[$key]['grid'] === '' ? null : (string) $all[$key]['grid'],
            'exists' => !empty($all[$key]['exists']),
            'error' => (string) ($all[$key]['error'] ?? ''),
        );
    }

    /**
     * @param int $id
     * @param array{grid:?string,exists:bool,error:string} $item
     * @param int $ttl
     */
    private static function cachePut($id, array $item, $ttl)
    {
        $all = self::readCache();
        $all[(string) $id] = array(
            'grid' => $item['grid'],
            'exists' => !empty($item['exists']) ? 1 : 0,
            'error' => (string) ($item['error'] ?? ''),
            'until' => time() + (int) $ttl,
        );
        self::storeCache($all);
    }

    /**
     * @param array<string,mixed> $all
     */
    private static function storeCache(array $all)
    {
        self::$cacheStore = $all;
        $path = self::cachePath();
        if ($path === '') {
            return;
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, json_encode($all));
    }

    /**
     * @return array<string,mixed>
     */
    private static function readCache()
    {
        if (is_array(self::$cacheStore)) {
            return self::$cacheStore;
        }
        $path = self::cachePath();
        self::$cacheStore = array();
        if ($path !== '' && is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                self::$cacheStore = $decoded;
            }
        }
        return self::$cacheStore;
    }

    /**
     * @return string
     */
    private static function cachePath()
    {
        if (defined('WRITEPATH')) {
            return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'grid-id-cache.json';
        }
        return '';
    }
}

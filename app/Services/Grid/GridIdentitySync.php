<?php

namespace App\Services\Grid;

use Config\HRMS_Database;
use Config\Inventory_Database;
use Config\Messaging\Database as MessagingDatabase;
use Config\Tracking_Database;

/**
 * Cursor-based GRID backfill. One bounded batch per call.
 * Does not scan the schema on an ordinary tick, and does not
 * overwrite a conflicting GRID value or a business timestamp.
 * PHP 7.4 compatible.
 */
class GridIdentitySync
{
    const ROW_LIMIT = 40;
    const ID_LIMIT = 25;
    const CATALOG_TTL = 21600;
    const CATALOG_REVISION = 2;

    /** @var array<string,\mysqli> */
    private static $extraConnections = array();

    /** @var array<int,array<string,mixed>>|null */
    private static $forcedCatalog = null;

    /** @var array<string,mixed>|null */
    private static $scope = null;

    /** @var bool */
    private static $manualReset = false;

    /** @var bool */
    private static $manualOwned = false;

    /** @var string */
    private static $lockFailure = '';

    /** @var string hrms or inventory. Default stays hrms so existing callers are unchanged. */
    private static $module = 'hrms';

    /**
     * @param string $module
     */
    public static function beginModule($module)
    {
        $module = strtolower(trim((string) $module));
        self::$module = $module === 'inventory' ? 'inventory' : 'hrms';
    }

    public static function endModule()
    {
        self::$module = 'hrms';
    }

    /**
     * @return array{database:string,table:string,numeric:string,grid:string}
     */
    private static function employeeTarget()
    {
        if (self::$module === 'inventory') {
            return array(
                'database' => 'inventory_db',
                'table' => 'inventory_employees',
                'numeric' => 'factor_user_id',
                'grid' => 'grid_id',
            );
        }
        return array(
            'database' => 'hrms_db',
            'table' => 'hrms_users',
            'numeric' => 'factor_user_id',
            'grid' => 'grid_id',
        );
    }

    /** @var bool|null */
    private static $factorBranchColumn = null;

    /**
     * Test seam. Production calls leave this unset.
     *
     * @param array<string,\mysqli> $connections
     * @param array<int,array<string,mixed>>|null $catalog
     */
    public static function useLab(array $connections, $catalog)
    {
        self::$extraConnections = $connections;
        self::$forcedCatalog = $catalog;
    }

    /**
     * Temporary administrator control. GRID_MANUAL_SYNC=0 hides the button
     * and refuses the manual endpoint without removing the sync engine.
     *
     * @return bool
     */
    public static function manualEnabled()
    {
        $raw = getenv('GRID_MANUAL_SYNC');
        if (!is_string($raw)) {
            return true;
        }
        $raw = strtolower(trim($raw));
        return $raw === '' || $raw === '1' || $raw === 'true' || $raw === 'yes';
    }

    /**
     * One scoped batch. Reset clears idle holds and retry parks so an earlier
     * automatic pass cannot block this request. The 20 second cooldown is not applied.
     *
     * @param array<string,mixed> $scope
     * @param bool $reset
     * @return array<string,mixed>
     */
    public static function manualBatch(array $scope, $reset)
    {
        if (!self::manualEnabled()) {
            return array(
                'last_result' => 'disabled',
                'last_error' => 'GRID_MANUAL_SYNC_DISABLED',
                'pending' => false,
                'retry_after' => 0,
                'synced_this_run' => 0,
                'write_failures' => 0,
            );
        }
        self::$scope = self::acceptedScope($scope);
        self::$manualReset = (bool) $reset;
        self::$manualOwned = true;
        try {
            return self::tick(false, false);
        } finally {
            self::$scope = null;
            self::$manualReset = false;
            self::$manualOwned = false;
        }
    }

    /**
     * Scoped counts for the dialog. Does not start a batch or write the cache.
     *
     * @param array<string,mixed> $scope
     * @return array<string,mixed>
     */
    public static function manualSnapshot(array $scope)
    {
        self::$scope = self::acceptedScope($scope);
        try {
            $state = self::readState();
            $hint = self::continuationHint($state, time());
            $state['pending'] = $hint['pending'] ? 1 : 0;
            $state['retry_after'] = (int) $hint['retry_after'];
            self::overlayScopeCounts($state);
            return self::publicState($state);
        } finally {
            self::$scope = null;
        }
    }

    /**
     * Saved GRID for one employee inside the authorized scope.
     *
     * @param int $employeeId
     * @param array<string,mixed> $scope
     * @return array{found:bool,grid_id:string,factor_user_id:int}
     */
    public static function savedEmployeeGrid($employeeId, array $scope)
    {
        $empty = array('found' => false, 'grid_id' => '', 'factor_user_id' => 0);
        $employeeId = (int) $employeeId;
        if ($employeeId <= 0) {
            return $empty;
        }
        self::$scope = self::acceptedScope($scope);
        try {
            $connections = self::connections();
            $employee = self::employeeTarget();
            $db = isset($connections[$employee['database']]) ? $connections[$employee['database']] : null;
            if (!$db instanceof \mysqli) {
                return $empty;
            }
            $clause = self::scopeClause($db, $employee);
            $sql = 'SELECT `grid_id`, `factor_user_id` FROM `' . $employee['table'] . '` WHERE `id` = ?' . $clause['sql'] . ' LIMIT 1';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return $empty;
            }
            $params = array_merge(array($employeeId), $clause['params']);
            if (!self::bindStatement($stmt, 'i' . $clause['types'], $params)) {
                $stmt->close();
                return $empty;
            }
            if (!$stmt->execute()) {
                $stmt->close();
                return $empty;
            }
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if (!is_array($row)) {
                return $empty;
            }
            return array(
                'found' => true,
                'grid_id' => trim((string) ($row['grid_id'] ?? '')),
                'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            );
        } finally {
            self::$scope = null;
        }
    }

    /**
     * @param bool $force retry pending identities before the cursor walk
     * @param bool $paced when true, a recent tick is left alone
     * @return array<string,mixed>
     */
    public static function tick($force = false, $paced = true)
    {
        $state = self::readState();
        $now = time();
        $cooldownOff = getenv('GRID_SYNC_DISABLE_COOLDOWN') === '1';
        if (!$force && $paced && !$cooldownOff && (int) ($state['last_tick'] ?? 0) > ($now - 20)) {
            $state['skipped'] = 'cooldown';
            $hint = self::continuationHint($state, $now);
            $state['pending'] = $hint['pending'] ? 1 : 0;
            $state['retry_after'] = (int) $hint['retry_after'];
            return self::publicState($state);
        }
        $lock = self::lock();
        if ($lock === null) {
            if (self::$lockFailure === 'unavailable') {
                $state['skipped'] = '';
                $state['last_result'] = 'exception';
                $state['last_error'] = 'GRID_LOCK_UNAVAILABLE';
            } else {
                $state['skipped'] = 'busy';
                $state['last_result'] = (string) ($state['last_result'] ?? '') !== ''
                    ? (string) $state['last_result']
                    : 'running';
            }
            $state['pending'] = 1;
            $state['retry_after'] = 2;
            $state['job_state'] = self::$lockFailure === 'unavailable' ? 'failed' : 'running';
            if (is_array(self::$scope)) {
                self::overlayScopeCounts($state);
            }
            return self::publicState($state);
        }
        try {
            if (self::$manualReset) {
                $state = self::releaseManualHolds(self::readState());
            }
            if (self::$manualOwned) {
                $state['manual_until'] = $now + 90;
            }
            $state['last_tick'] = $now;
            $state['last_error'] = '';
            $state['skipped'] = '';
            if ($force) {
                $state = self::armRetry($state);
            }
            $state = self::ensureCatalog($state, $now);
            $targets = isset($state['catalog']) && is_array($state['catalog']) ? array_values($state['catalog']) : array();
            if (!$targets) {
                $state['last_result'] = 'nothing_due';
                $state['last_error'] = (string) ($state['catalog_error'] ?? 'NO_SYNC_TARGETS');
                $state['last_failure_at'] = $now;
                $state['last_failure_reason'] = (string) $state['last_error'];
                return self::finish($state, $now);
            }
            $connections = self::connections();
            $index = (int) ($state['target_index'] ?? 0) % count($targets);
            $index = self::preferEmployeeTarget($state, $targets, $index, $force);
            $handled = false;
            $probes = 0;
            while ($probes < count($targets)) {
                $target = $targets[$index];
                $idleKey = self::targetKey($target);
                $idleMeta = isset($state['targets'][$idleKey]) && is_array($state['targets'][$idleKey]) ? $state['targets'][$idleKey] : array();
                if (!$force && !empty($idleMeta['idle']) && (int) ($idleMeta['idle_until'] ?? 0) > $now) {
                    $index = ($index + 1) % count($targets);
                    $probes++;
                    continue;
                }
                $db = isset($connections[$target['database']]) ? $connections[$target['database']] : null;
                if (!$db instanceof \mysqli) {
                    self::markTarget($state, $target, 'schema_error', 'DATABASE_UNAVAILABLE');
                    $index = ($index + 1) % count($targets);
                    $probes++;
                    continue;
                }
                $batch = self::nextRows($db, $state, $target, $force, $now);
                if (!empty($batch['schema_error'])) {
                    self::markTarget($state, $target, 'schema_error', (string) $batch['schema_error']);
                    $state['last_error'] = (string) $batch['schema_error'];
                    $index = ($index + 1) % count($targets);
                    $probes++;
                    continue;
                }
                if (empty($batch['rows'])) {
                    $key = self::targetKey($target);
                    $previous = (int) ($state['targets'][$key]['cursor'] ?? 0);
                    if ($previous === 0) {
                        self::markTarget($state, $target, 'pass_from_zero', 1);
                    }
                    if ((int) ($batch['cursor'] ?? 0) > $previous) {
                        self::markTarget($state, $target, 'cursor', (int) $batch['cursor']);
                        $probes++;
                        continue;
                    }
                    if ($previous > 0 && empty($state['targets'][$key]['pass_from_zero'])) {
                        self::markTarget($state, $target, 'cursor', 0);
                        self::markTarget($state, $target, 'pass_from_zero', 1);
                        $probes++;
                        continue;
                    }
                    self::markTarget($state, $target, 'cursor', 0);
                    self::markTarget($state, $target, 'pass_from_zero', 0);
                    self::countRemaining($db, $state, $target);
                    $missing = (int) ($state['targets'][$key]['remaining_missing'] ?? 0);
                    self::markTarget($state, $target, 'idle', 1);
                    self::markTarget($state, $target, 'idle_until', $now + ($missing === 0 ? 3600 : 900));
                    $index = ($index + 1) % count($targets);
                    $probes++;
                    continue;
                }
                $result = self::applyBatch($db, $state, $target, $batch['rows'], $now);
                $state['last_table'] = $target['database'] . '.' . $target['table'] . '.' . $target['numeric'];
                $state['last_batch_ids'] = $result['ids'];
                $state['last_filled'] = $result['filled'];
                $state['last_result'] = $result['result'];
                $state['filled_rows'] = (int) ($state['filled_rows'] ?? 0) + (int) $result['filled'];
                if (is_array(self::$scope)) {
                    $state['synced_this_run'] = (int) ($state['synced_this_run'] ?? 0) + (int) $result['filled'];
                    $state['write_failures'] = (int) ($state['write_failures'] ?? 0) + (int) ($result['write_failures'] ?? 0);
                }
                if ((string) $result['result'] === 'processed') {
                    $state['last_success_at'] = $now;
                    $state['last_error'] = '';
                } else {
                    $state['last_failure_at'] = $now;
                    $state['last_failure_reason'] = (string) ($state['last_error'] ?? $result['result']);
                }
                if (!empty($batch['cursor'])) {
                    self::markTarget($state, $target, 'cursor', (int) $batch['cursor']);
                }
                $handled = true;
                $index = ($index + 1) % count($targets);
                break;
            }
            $state['target_index'] = $index;
            if (!$handled) {
                $state['last_result'] = $state['last_error'] !== '' ? 'schema_error' : 'nothing_due';
            }
            self::refreshUserCounts($state, $now);
            self::refreshEmployeeSnapshot($state, $now);
            return self::finish($state, $now);
        } catch (\Throwable $e) {
            $state['last_error'] = substr($e->getMessage(), 0, 300);
            $state['last_result'] = 'exception';
            $state['last_failure_at'] = time();
            $state['last_failure_reason'] = (string) $state['last_error'];
            log_message('error', 'GRID sync exception: ' . $e->getMessage());
            return self::finish($state, time());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string,mixed>
     */
    public static function status()
    {
        $state = self::readState();
        $hint = self::continuationHint($state, time());
        $state['pending'] = $hint['pending'] ? 1 : 0;
        $state['retry_after'] = (int) $hint['retry_after'];
        return self::publicState($state);
    }

    /**
     * One batch for the open HRMS page. The caller already authorized this request.
     *
     * @return array<string,mixed>
     */
    public static function continueBatch()
    {
        return self::tick(false, false);
    }

    /**
     * One batch inside an already authorized company or platform scope.
     * Does not depend on the temporary manual-sync switch.
     *
     * @param array<string,mixed> $scope
     * @param bool $reset
     * @return array<string,mixed>
     */
    public static function scopedBatch(array $scope, $reset = false)
    {
        $scope = self::acceptedScope($scope);
        self::$scope = $scope;
        try {
            $existing = self::readState();
            if (!$reset && (int) ($existing['manual_until'] ?? 0) > time()) {
                $attached = self::manualSnapshot($scope);
                $attached['skipped'] = 'attached';
                $attached['job_state'] = 'running';
                $attached['pending'] = true;
                $attached['retry_after'] = 2;
                return $attached;
            }
            self::$manualReset = (bool) $reset;
            return self::tick(false, false);
        } finally {
            self::$scope = null;
            self::$manualReset = false;
        }
    }

    /**
     * @param array<string,mixed> $state
     * @param int $now
     * @return array<string,mixed>
     */
    private static function ensureCatalog(array $state, $now)
    {
        if (is_array(self::$forcedCatalog)) {
            $state['catalog'] = self::$forcedCatalog;
            $state['catalog_built_at'] = $now;
            $state['skipped_schemas'] = array();
            $state['schema_errors'] = array();
            return $state;
        }
        $scope = implode(',', self::enabledDatabases());
        if ((string) ($state['enabled_scope'] ?? '') !== $scope || (int) ($state['catalog_revision'] ?? 0) !== self::CATALOG_REVISION) {
            $state['enabled_scope'] = $scope;
            $state['catalog_revision'] = self::CATALOG_REVISION;
            $state['catalog_built_at'] = 0;
            $state['target_index'] = 0;
            $state['retry_ids'] = array();
            $resetTargets = isset($state['targets']) && is_array($state['targets']) ? $state['targets'] : array();
            foreach ($resetTargets as $key => $meta) {
                if (!is_array($meta)) {
                    continue;
                }
                $resetTargets[$key]['cursor'] = 0;
                $resetTargets[$key]['idle'] = 0;
                $resetTargets[$key]['idle_until'] = 0;
                $resetTargets[$key]['pass_from_zero'] = 0;
            }
            $state['targets'] = $resetTargets;
            $keptUsers = array();
            foreach ((array) ($state['users'] ?? array()) as $id => $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (in_array((string) ($row['status'] ?? ''), array('unknown', 'no_grid', 'api_error'), true)) {
                    continue;
                }
                $keptUsers[(string) $id] = $row;
            }
            $state['users'] = $keptUsers;
        }
        $built = (int) ($state['catalog_built_at'] ?? 0);
        if ($built > 0 && ($now - $built) < self::CATALOG_TTL && !empty($state['catalog']) && is_array($state['catalog'])) {
            return $state;
        }
        $catalog = array();
        $skipped = array();
        $errors = array();
        $sources = self::sourceMap();
        foreach ($sources as $name => $spec) {
            try {
                $db = call_user_func(array($spec[0], 'connect'));
            } catch (\Throwable $e) {
                $skipped[] = $name;
                continue;
            }
            if (!$db instanceof \mysqli) {
                $skipped[] = $name;
                continue;
            }
            if (!self::schemaExists($db)) {
                $skipped[] = $name;
                continue;
            }
            foreach ($spec[1] as $table => $pairs) {
                if (!self::safeName($table) || !self::tableExists($db, $table)) {
                    $errors[] = $name . '.' . $table . ' missing';
                    continue;
                }
                $hasId = self::columnExists($db, $table, 'id');
                foreach ($pairs as $numeric => $grid) {
                    if (!self::safeName($numeric) || !self::safeName($grid)) {
                        $errors[] = $name . '.' . $table . ' unsafe column';
                        continue;
                    }
                    if (!self::columnExists($db, $table, $numeric) || !self::columnExists($db, $table, $grid)) {
                        $errors[] = $name . '.' . $table . '.' . $numeric . ' column missing';
                        continue;
                    }
                    $catalog[] = array(
                        'database' => $name,
                        'table' => $table,
                        'numeric' => $numeric,
                        'grid' => $grid,
                        'has_id' => $hasId ? 1 : 0,
                    );
                }
            }
        }
        $state['catalog'] = $catalog;
        $state['catalog_built_at'] = $now;
        $state['skipped_schemas'] = $skipped;
        $state['schema_errors'] = $errors;
        $state['catalog_error'] = $errors ? 'SCHEMA_ERRORS' : '';
        return $state;
    }

    /**
     * @return array<string,\mysqli>
     */
    private static function connections()
    {
        $out = array();
        $sources = self::sourceMap();
        foreach ($sources as $name => $spec) {
            $class = $spec[0];
            try {
                $db = call_user_func(array($class, 'connect'));
            } catch (\Throwable $e) {
                continue;
            }
            if ($db instanceof \mysqli) {
                $out[$name] = $db;
            }
        }
        foreach (self::$extraConnections as $name => $db) {
            if ($db instanceof \mysqli) {
                $out[$name] = $db;
            }
        }
        return $out;
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $state
     * @param array<string,mixed> $target
     * @param bool $force
     * @param int $now
     * @return array<string,mixed>
     */
    private static function nextRows($db, array &$state, array $target, $force, $now)
    {
        $key = self::targetKey($target);
        $meta = isset($state['targets'][$key]) && is_array($state['targets'][$key]) ? $state['targets'][$key] : array();
        if ($force && !empty($state['retry_ids']) && is_array($state['retry_ids'])) {
            $pending = array();
            foreach ($state['retry_ids'] as $retryId) {
                $retryId = (int) $retryId;
                if ($retryId > 0) {
                    $pending[$retryId] = $retryId;
                }
            }
            $pending = array_values($pending);
            $slice = array_slice($pending, 0, self::ID_LIMIT);
            $rows = self::rowsForIds($db, $target, $slice);
            if (!empty($rows['schema_error'])) {
                return $rows;
            }
            if (!empty($rows['rows'])) {
                $used = array();
                foreach ($rows['rows'] as $row) {
                    $used[(int) $row['user_id']] = true;
                }
                $left = array();
                foreach ($pending as $retryId) {
                    if (!isset($used[$retryId])) {
                        $left[] = $retryId;
                    }
                }
                $state['retry_ids'] = $left;
                return $rows;
            }
        }
        $cursor = (int) ($meta['cursor'] ?? 0);
        $scope = self::scopeClause($db, $target);
        if (!empty($target['has_id'])) {
            $sql = 'SELECT `id` AS row_id, `' . $target['numeric'] . '` AS factor_user_id, `' . $target['grid'] . '` AS grid_value'
                . ' FROM `' . $target['table'] . '` WHERE `id` > ? AND `' . $target['numeric'] . '` IS NOT NULL'
                . ' AND `' . $target['numeric'] . '` > 0'
                . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')'
                . $scope['sql']
                . ' ORDER BY `id` ASC LIMIT ' . (int) self::ROW_LIMIT;
        } else {
            $sql = 'SELECT `' . $target['numeric'] . '` AS row_id, `' . $target['numeric'] . '` AS factor_user_id, `' . $target['grid'] . '` AS grid_value'
                . ' FROM `' . $target['table'] . '` WHERE `' . $target['numeric'] . '` > ?'
                . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')'
                . $scope['sql']
                . ' ORDER BY `' . $target['numeric'] . '` ASC LIMIT ' . (int) self::ROW_LIMIT;
        }
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array('schema_error' => 'QUERY_FAILED ' . $key, 'rows' => array());
        }
        $params = array_merge(array($cursor), $scope['params']);
        if (!self::bindStatement($stmt, 'i' . $scope['types'], $params)) {
            $stmt->close();
            return array('schema_error' => 'QUERY_FAILED ' . $key, 'rows' => array());
        }
        if (!$stmt->execute()) {
            $stmt->close();
            return array('schema_error' => 'QUERY_FAILED ' . $key, 'rows' => array());
        }
        $result = $stmt->get_result();
        $rows = array();
                $last = $cursor;
        $users = isset($state['users']) && is_array($state['users']) ? $state['users'] : array();
        $seen = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rowId = (int) ($row['row_id'] ?? 0);
                $id = (int) ($row['factor_user_id'] ?? 0);
                if ($id <= 0) {
                    if ($rowId > $last) {
                        $last = $rowId;
                    }
                    continue;
                }
                $retry = (int) ($users[(string) $id]['retry_after'] ?? 0);
                if (!$force && $retry > $now) {
                    if ($rowId > $last) {
                        $last = $rowId;
                    }
                    continue;
                }
                if (!isset($seen[$id]) && count($seen) >= self::ID_LIMIT) {
                    break;
                }
                if ($rowId > $last) {
                    $last = $rowId;
                }
                $seen[$id] = $id;
                $rows[] = array(
                    'row_id' => $rowId,
                    'user_id' => $id,
                    'grid_value' => (string) ($row['grid_value'] ?? ''),
                );
            }
            $result->free();
        }
        $stmt->close();
        return array('rows' => $rows, 'cursor' => $last, 'schema_error' => '');
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @param array<int,int> $ids
     * @return array<string,mixed>
     */
    private static function rowsForIds($db, array $target, array $ids)
    {
        $ids = array_values(array_filter(array_map('intval', $ids), function ($id) {
            return $id > 0;
        }));
        if (!$ids) {
            return array('rows' => array(), 'cursor' => 0, 'schema_error' => '');
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $idSelect = !empty($target['has_id']) ? '`id`' : '0';
        $scope = self::scopeClause($db, $target);
        $sql = 'SELECT ' . $idSelect . ' AS row_id, `' . $target['numeric'] . '` AS factor_user_id, `' . $target['grid'] . '` AS grid_value'
            . ' FROM `' . $target['table'] . '` WHERE `' . $target['numeric'] . '` IN (' . $marks . ')'
            . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')'
            . $scope['sql']
            . ' LIMIT ' . (int) self::ROW_LIMIT;
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array('schema_error' => 'RETRY_QUERY_FAILED ' . self::targetKey($target), 'rows' => array());
        }
        $params = array_merge($ids, $scope['params']);
        if (!self::bindStatement($stmt, str_repeat('i', count($ids)) . $scope['types'], $params)) {
            $stmt->close();
            return array('schema_error' => 'RETRY_QUERY_FAILED ' . self::targetKey($target), 'rows' => array());
        }
        if (!$stmt->execute()) {
            $stmt->close();
            return array('schema_error' => 'RETRY_QUERY_FAILED ' . self::targetKey($target), 'rows' => array());
        }
        $result = $stmt->get_result();
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $id = (int) ($row['factor_user_id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $rows[] = array(
                    'row_id' => (int) ($row['row_id'] ?? 0),
                    'user_id' => $id,
                    'grid_value' => (string) ($row['grid_value'] ?? ''),
                );
            }
            $result->free();
        }
        $stmt->close();
        return array('rows' => $rows, 'cursor' => 0, 'schema_error' => '');
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $state
     * @param array<string,mixed> $target
     * @param array<int,array<string,mixed>> $rows
     * @param int $now
     * @return array<string,mixed>
     */
    private static function applyBatch($db, array &$state, array $target, array $rows, $now)
    {
        $ids = array();
        foreach ($rows as $row) {
            $ids[(int) $row['user_id']] = (int) $row['user_id'];
        }
        $idList = array_values($ids);
        $response = self::loadMap($idList);
        if (empty($response['ok'])) {
            $state['last_error'] = (string) ($response['error'] ?? 'FACTOR_GRID_API_FAILED');
            $state['api_failures'] = (int) ($state['api_failures'] ?? 0) + 1;
            foreach ($idList as $id) {
                self::rememberUser($state, $id, 'api_error', '', $now + 300);
            }
            if (!empty($state['last_error']) && $state['last_error'] !== '') {
                $retry = isset($state['retry_ids']) && is_array($state['retry_ids']) ? $state['retry_ids'] : array();
                foreach ($idList as $id) {
                    $retry[] = $id;
                }
                $state['retry_ids'] = array_values(array_unique(array_map('intval', $retry)));
            }
            return array('result' => 'api_failed', 'filled' => 0, 'ids' => $idList);
        }
        $byId = array();
        foreach ($response['rows'] as $row) {
            if (is_array($row) && (int) ($row['user_id'] ?? 0) > 0) {
                $byId[(int) $row['user_id']] = $row;
            }
        }
        $filled = 0;
        $writeFailures = 0;
        $writeFailed = false;
        $conflicts = isset($state['conflicts']) && is_array($state['conflicts']) ? $state['conflicts'] : array();
        foreach ($idList as $id) {
            $mapped = isset($byId[$id]) ? $byId[$id] : array('exists' => false, 'grid_id' => null);
            if (empty($mapped['exists'])) {
                self::rememberUser($state, $id, 'unknown', '', $now + 3600);
                continue;
            }
            $grid = \App\Services\Factor\FactorGridIdentity::clean($mapped['grid_id'] ?? '');
            if ($grid === '') {
                self::rememberUser($state, $id, 'no_grid', '', $now + 21600);
                continue;
            }
            $rowIds = array();
            $conflictRows = 0;
            foreach ($rows as $row) {
                if ((int) $row['user_id'] !== $id) {
                    continue;
                }
                $current = trim((string) $row['grid_value']);
                if ($current !== '' && strcmp($current, $grid) !== 0) {
                    $conflictRows++;
                    continue;
                }
                if ($current === '' && (int) $row['row_id'] > 0) {
                    $rowIds[] = (int) $row['row_id'];
                }
            }
            $duplicate = self::duplicateOwners($db, $target, $id, $grid);
            if ($duplicate < 0) {
                $writeFailed = true;
                $writeFailures++;
                $state['last_error'] = 'GRID_CONFLICT_CHECK_FAILED ' . self::targetKey($target);
                self::rememberUser($state, $id, 'api_error', $grid, $now + 300);
                continue;
            }
            if ($duplicate > 0 || $conflictRows > 0) {
                $conflicts[] = array(
                    'database' => $target['database'],
                    'table' => $target['table'],
                    'column' => $target['numeric'],
                    'user_id' => $id,
                    'factor_grid_id' => $grid,
                    'kind' => $duplicate > 0 ? 'duplicate_grid' : 'mismatch',
                    'rows' => $duplicate > 0 ? $duplicate : $conflictRows,
                );
                self::rememberUser($state, $id, 'conflict', $grid, $now + 86400);
                continue;
            }
            self::rememberUser($state, $id, 'ready', $grid, 0);
            $wrote = self::fillNulls($db, $target, $id, $grid, $rowIds);
            if (!empty($wrote['error'])) {
                $writeFailed = true;
                $writeFailures++;
                $state['last_error'] = (string) $wrote['error'];
                self::rememberUser($state, $id, 'api_error', $grid, $now + 300);
                continue;
            }
            $filled += (int) $wrote['affected'];
        }
        if (count($conflicts) > 100) {
            $conflicts = array_slice($conflicts, -100);
        }
        $state['conflicts'] = $conflicts;
        return array(
            'result' => $writeFailed ? 'write_failed' : 'processed',
            'filled' => $filled,
            'write_failures' => $writeFailures,
            'ids' => $idList,
        );
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @param int $id
     * @param string $grid
     * @return int
     */
    private static function duplicateOwners($db, array $target, $id, $grid)
    {
        $sql = 'SELECT COUNT(DISTINCT `' . $target['numeric'] . '`) AS c FROM `' . $target['table'] . '`'
            . ' WHERE `' . $target['grid'] . '` = ? AND `' . $target['numeric'] . '` <> ?'
            . ' AND `' . $target['numeric'] . '` IS NOT NULL AND `' . $target['numeric'] . '` > 0';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            log_message('error', 'GRID conflict check failed for ' . $target['table'] . ': ' . $db->error);
            return -1;
        }
        $stmt->bind_param('si', $grid, $id);
        if (!$stmt->execute()) {
            log_message('error', 'GRID conflict check failed for ' . $target['table'] . ': ' . $stmt->error);
            $stmt->close();
            return -1;
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        return (int) ($row['c'] ?? 0);
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @param int $id
     * @param string $grid
     * @param array<int,int> $rowIds
     * @return array{affected:int,error:string}
     */
    private static function fillNulls($db, array $target, $id, $grid, array $rowIds)
    {
        $rowIds = array_values(array_unique(array_filter(array_map('intval', $rowIds), function ($rowId) {
            return $rowId > 0;
        })));
        if (!$rowIds) {
            return array('affected' => 0, 'error' => 'ROW_ID_REQUIRED ' . self::targetKey($target));
        }
        $preserve = self::columnExists($db, $target['table'], 'updated_at') ? ', `updated_at` = `updated_at`' : '';
        $params = array($grid);
        $types = 's';
        if (!empty($target['has_id'])) {
            $marks = implode(',', array_fill(0, count($rowIds), '?'));
            $sql = 'UPDATE `' . $target['table'] . '` SET `' . $target['grid'] . '` = ?' . $preserve
                . ' WHERE `id` IN (' . $marks . ') AND `' . $target['numeric'] . '` = ?'
                . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')';
            foreach ($rowIds as $rowId) {
                $params[] = $rowId;
                $types .= 'i';
            }
            $params[] = $id;
            $types .= 'i';
        } else {
            $sql = 'UPDATE `' . $target['table'] . '` SET `' . $target['grid'] . '` = ?' . $preserve
                . ' WHERE `' . $target['numeric'] . '` = ?'
                . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')';
            $params[] = $id;
            $types .= 'i';
        }
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            log_message('error', 'GRID fill prepare failed for ' . $target['table'] . ': ' . $db->error);
            return array('affected' => 0, 'error' => 'GRID_FILL_FAILED ' . self::targetKey($target) . ' ' . $db->error);
        }
        $bind = array($types);
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        if (!call_user_func_array(array($stmt, 'bind_param'), $bind)) {
            $stmt->close();
            return array('affected' => 0, 'error' => 'GRID_FILL_FAILED ' . self::targetKey($target));
        }
        if (!$stmt->execute()) {
            $error = $stmt->error;
            log_message('error', 'GRID fill failed for ' . $target['table'] . ': ' . $error);
            $stmt->close();
            return array('affected' => 0, 'error' => 'GRID_FILL_FAILED ' . self::targetKey($target) . ' ' . $error);
        }
        $affected = (int) $stmt->affected_rows;
        $stmt->close();
        return array('affected' => $affected < 0 ? 0 : $affected, 'error' => '');
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $state
     * @param array<string,mixed> $target
     */
    private static function countRemaining($db, array &$state, array $target)
    {
        $sql = 'SELECT COUNT(*) AS c FROM `' . $target['table'] . '`'
            . ' WHERE `' . $target['numeric'] . '` IS NOT NULL AND `' . $target['numeric'] . '` > 0'
            . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')';
        $result = $db->query($sql);
        $count = 0;
        if ($result) {
            $row = $result->fetch_assoc();
            $count = (int) ($row['c'] ?? 0);
            $result->free();
        } else {
            self::markTarget($state, $target, 'schema_error', 'COUNT_FAILED');
            return;
        }
        self::markTarget($state, $target, 'remaining_missing', $count);
        self::markTarget($state, $target, 'remaining_counted_at', time());
    }

    /**
     * @param array<string,mixed> $state
     * @param int $now
     */
    private static function refreshUserCounts(array &$state, $now)
    {
        $users = isset($state['users']) && is_array($state['users']) ? $state['users'] : array();
        $waiting = 0;
        $kept = array();
        foreach ($users as $id => $row) {
            if (!is_array($row)) {
                continue;
            }
            $retry = (int) ($row['retry_after'] ?? 0);
            if ($retry > 0 && $retry < ($now - 86400)) {
                continue;
            }
            $kept[(string) $id] = $row;
            $status = (string) ($row['status'] ?? '');
            if ($retry > $now && in_array($status, array('no_grid', 'unknown', 'api_error', 'conflict'), true)) {
                $waiting++;
            }
        }
        if (count($kept) > 5000) {
            $kept = array_slice($kept, -5000, null, true);
        }
        $state['users'] = $kept;
        $remaining = 0;
        $targets = isset($state['targets']) && is_array($state['targets']) ? $state['targets'] : array();
        foreach ($targets as $meta) {
            if (is_array($meta)) {
                $remaining += (int) ($meta['remaining_missing'] ?? 0);
            }
        }
        $state['remaining_missing_rows'] = $remaining;
        $state['waiting_users'] = $waiting;
    }

    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private static function armRetry(array $state)
    {
        $users = isset($state['users']) && is_array($state['users']) ? $state['users'] : array();
        $retry = array();
        foreach ($users as $id => $row) {
            if (!is_array($row)) {
                continue;
            }
            if (!in_array((string) ($row['status'] ?? ''), array('no_grid', 'unknown', 'api_error'), true)) {
                continue;
            }
            $users[(string) $id]['retry_after'] = 0;
            $retry[] = (int) $id;
        }
        $state['users'] = $users;
        $state['retry_ids'] = array_slice($retry, 0, 200);
        return $state;
    }

    /**
     * @param array<string,mixed> $state
     * @param int $id
     * @param string $status
     * @param string $grid
     * @param int $retryAfter
     */
    private static function rememberUser(array &$state, $id, $status, $grid, $retryAfter)
    {
        if (!isset($state['users']) || !is_array($state['users'])) {
            $state['users'] = array();
        }
        $state['users'][(string) (int) $id] = array(
            'status' => (string) $status,
            'grid' => (string) $grid,
            'retry_after' => (int) $retryAfter,
        );
    }

    /**
     * @param array<string,mixed> $state
     * @param array<string,mixed> $target
     * @param string $field
     * @param mixed $value
     */
    private static function markTarget(array &$state, array $target, $field, $value)
    {
        $key = self::targetKey($target);
        if (!isset($state['targets']) || !is_array($state['targets'])) {
            $state['targets'] = array();
        }
        if (!isset($state['targets'][$key]) || !is_array($state['targets'][$key])) {
            $state['targets'][$key] = array();
        }
        $state['targets'][$key][$field] = $value;
    }

    /**
     * @param array<string,mixed> $target
     * @return string
     */
    private static function targetKey(array $target)
    {
        return $target['database'] . '.' . $target['table'] . '.' . $target['numeric'];
    }

    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private static function publicState(array $state)
    {
        return array(
            'last_result' => (string) ($state['last_result'] ?? ''),
            'last_error' => (string) ($state['last_error'] ?? ''),
            'last_table' => (string) ($state['last_table'] ?? ''),
            'last_batch_ids' => isset($state['last_batch_ids']) && is_array($state['last_batch_ids']) ? $state['last_batch_ids'] : array(),
            'last_filled' => (int) ($state['last_filled'] ?? 0),
            'filled_rows' => (int) ($state['filled_rows'] ?? 0),
            'filled' => (int) ($state['filled_rows'] ?? 0),
            'remaining_missing_rows' => (int) ($state['remaining_missing_rows'] ?? 0),
            'waiting_users' => (int) ($state['waiting_users'] ?? 0),
            'waiting' => (int) ($state['waiting_users'] ?? 0),
            'conflicts' => isset($state['conflicts']) && is_array($state['conflicts']) ? $state['conflicts'] : array(),
            'schema_errors' => isset($state['schema_errors']) && is_array($state['schema_errors']) ? $state['schema_errors'] : array(),
            'skipped_schemas' => isset($state['skipped_schemas']) && is_array($state['skipped_schemas']) ? $state['skipped_schemas'] : array(),
            'target_index' => (int) ($state['target_index'] ?? 0),
            'skipped' => (string) ($state['skipped'] ?? ''),
            'enabled_scope' => (string) ($state['enabled_scope'] ?? ''),
            'employees_total' => (int) ($state['employees_total'] ?? 0),
            'employees_linked' => (int) ($state['employees_linked'] ?? 0),
            'employees_unlinked' => (int) ($state['employees_unlinked'] ?? 0),
            'grid_populated' => (int) ($state['grid_populated'] ?? 0),
            'grid_missing' => (int) ($state['grid_missing'] ?? 0),
            'factor_without_grid' => (int) ($state['factor_without_grid'] ?? 0),
            'failed_users' => (int) ($state['failed_users'] ?? 0),
            'unresolved_users' => (int) ($state['unresolved_users'] ?? 0),
            'conflict_count' => isset($state['conflicts']) && is_array($state['conflicts']) ? count($state['conflicts']) : 0,
            'last_success_at' => (int) ($state['last_success_at'] ?? 0),
            'last_failure_at' => (int) ($state['last_failure_at'] ?? 0),
            'last_failure_reason' => (string) ($state['last_failure_reason'] ?? ''),
            'employee_snapshot_error' => (string) ($state['employee_snapshot_error'] ?? ''),
            'pending' => !empty($state['pending']),
            'retry_after' => (int) ($state['retry_after'] ?? 0),
            'state_persist_error' => (string) ($state['state_persist_error'] ?? ''),
            'catalog_revision' => (int) ($state['catalog_revision'] ?? 0),
            'synced_this_run' => (int) ($state['synced_this_run'] ?? 0),
            'write_failures' => (int) ($state['write_failures'] ?? 0),
            'api_failures' => (int) ($state['api_failures'] ?? 0),
            'job_state' => self::jobState($state),
        );
    }

    /**
     * @param array<string,mixed> $state
     * @return string
     */
    private static function jobState(array $state)
    {
        if (!empty($state['job_state'])) {
            return (string) $state['job_state'];
        }
        if ((string) ($state['skipped'] ?? '') === 'busy') {
            return 'running';
        }
        $result = (string) ($state['last_result'] ?? '');
        if (in_array($result, array('api_failed', 'write_failed', 'exception'), true)) {
            return 'failed';
        }
        if (!empty($state['pending'])) {
            return $result === '' ? 'starting' : 'running';
        }
        if ((int) ($state['grid_missing'] ?? 0) > 0 || (int) ($state['factor_without_grid'] ?? 0) > 0 || (int) ($state['conflict_count'] ?? 0) > 0) {
            return 'completed_unresolved';
        }
        if ($result === '') {
            return 'idle';
        }
        return 'completed';
    }

    /**
     * This deployment synchronizes hrms_db only.
     * GRID_SYNC_DATABASES may later add inventory_db, tracking_db, or messaging_db
     * after those schemas have the GRID columns. Mappings stay in GridColumnMap.
     *
     * @return array<int,string>
     */
    private static function enabledDatabases()
    {
        if (self::$module === 'inventory') {
            return array('inventory_db');
        }
        return array('hrms_db');
    }

    /**
     * @return array<string,array{0:class-string,1:array<string,array<string,string>>}>
     */
    private static function sourceMap()
    {
        $all = array(
            'hrms_db' => array(HRMS_Database::class, GridColumnMap::hrms()),
            'inventory_db' => array(Inventory_Database::class, GridColumnMap::inventory()),
            'tracking_db' => array(Tracking_Database::class, GridColumnMap::tracking()),
            'messaging_db' => array(MessagingDatabase::class, GridColumnMap::messaging()),
        );
        $out = array();
        foreach (self::enabledDatabases() as $name) {
            if (isset($all[$name])) {
                $out[$name] = $all[$name];
            }
        }
        return $out;
    }

    /**
     * Keep filling blank employee GRID columns before companion tables.
     *
     * @param array<string,mixed> $state
     * @param array<int,array<string,mixed>> $targets
     * @param int $index
     * @param bool $force
     * @return int
     */
    private static function preferEmployeeTarget(array $state, array $targets, $index, $force = false)
    {
        foreach ($targets as $i => $target) {
            $employee = self::employeeTarget();
            if (($target['database'] ?? '') !== $employee['database'] || ($target['table'] ?? '') !== $employee['table'] || ($target['numeric'] ?? '') !== $employee['numeric']) {
                continue;
            }
            $key = self::targetKey($target);
            $meta = isset($state['targets'][$key]) && is_array($state['targets'][$key]) ? $state['targets'][$key] : array();
            if (!$force && !empty($meta['idle']) && (int) ($meta['idle_until'] ?? 0) > time()) {
                break;
            }
            return (int) $i;
        }
        return (int) $index;
    }

    /**
     * Bulk mapping uses the Factor grid-map API. When that request fails,
     * each id is confirmed through the same identity lookup the employee
     * screen already uses. Factor tables are not queried from HRMS.
     *
     * @param array<int,int> $idList
     * @return array{ok:bool,error:string,rows:array<int,array<string,mixed>>}
     */
    private static function loadMap(array $idList)
    {
        \App\Services\Factor\FactorUniversalApiClient::beginBudget(6);
        try {
            $mapped = (new FactorGridHttpClient())->map($idList);
            if (!empty($mapped['ok'])) {
                return $mapped;
            }
            $error = (string) ($mapped['error'] ?? '');
            if ($error === 'FACTOR_GRID_API_UNAUTHORIZED' || $error === 'FACTOR_GRID_API_UNAVAILABLE') {
                log_message('error', 'GRID map stopped without per-user fallback: ' . $error);
                return $mapped;
            }
            log_message('error', 'GRID map request failed; confirming a small fallback batch. ' . $error);
            $rows = array();
            $confirmed = 0;
            $fallback = array_slice(array_values($idList), 0, 8);
            foreach ($fallback as $id) {
                if (\App\Services\Factor\FactorUniversalApiClient::budgetExpired()) {
                    log_message('error', 'GRID identity fallback stopped because the request budget was used.');
                    break;
                }
                $id = (int) $id;
                if ($id <= 0) {
                    continue;
                }
                try {
                    $proof = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->identity($id);
                } catch (\Throwable $e) {
                    log_message('error', 'GRID identity lookup failed.');
                    break;
                }
                if (empty($proof['ok'])) {
                    if ((string) ($proof['reason_code'] ?? '') === 'FACTOR_UNAVAILABLE') {
                        break;
                    }
                    continue;
                }
                $confirmed++;
                $factorId = (int) ($proof['factor_user_id'] ?? 0);
                $grid = trim((string) ($proof['grid_id'] ?? ''));
                $rows[] = array(
                    'user_id' => $factorId > 0 ? $factorId : $id,
                    'grid_id' => $grid === '' ? null : $grid,
                    'exists' => $factorId > 0,
                    'status' => '',
                    'deleted' => 0,
                );
            }
            if ($confirmed === 0) {
                return $mapped;
            }
            return array('ok' => true, 'error' => '', 'rows' => $rows);
        } finally {
            \App\Services\Factor\FactorUniversalApiClient::clearBudget();
        }
    }

    /**
     * @param array<string,mixed> $state
     * @param int $now
     * @return array{pending:bool,retry_after:int}
     */
    private static function continuationHint(array $state, $now)
    {
        $result = (string) ($state['last_result'] ?? '');
        if (in_array($result, array('api_failed', 'write_failed', 'exception'), true)) {
            return array('pending' => true, 'retry_after' => 30);
        }
        $targets = isset($state['catalog']) && is_array($state['catalog']) ? $state['catalog'] : array();
        $meta = isset($state['targets']) && is_array($state['targets']) ? $state['targets'] : array();
        foreach ($targets as $target) {
            if (!is_array($target)) {
                continue;
            }
            $key = self::targetKey($target);
            $row = isset($meta[$key]) && is_array($meta[$key]) ? $meta[$key] : array();
            if (empty($row['idle']) || (int) ($row['idle_until'] ?? 0) <= $now) {
                return array('pending' => true, 'retry_after' => 1);
            }
        }
        $soonest = 0;
        foreach ((array) ($state['users'] ?? array()) as $row) {
            if (!is_array($row) || (string) ($row['status'] ?? '') !== 'api_error') {
                continue;
            }
            $retry = (int) ($row['retry_after'] ?? 0);
            if ($retry > $now && ($soonest === 0 || $retry < $soonest)) {
                $soonest = $retry;
            }
        }
        if ($soonest > 0 && ($soonest - $now) <= 600) {
            return array('pending' => true, 'retry_after' => max(30, $soonest - $now));
        }
        return array('pending' => false, 'retry_after' => 0);
    }

    /**
     * @param array<string,mixed> $state
     * @param int $now
     * @return array<string,mixed>
     */
    private static function finish(array $state, $now)
    {
        $hint = self::continuationHint($state, $now);
        $state['pending'] = $hint['pending'] ? 1 : 0;
        $state['retry_after'] = (int) $hint['retry_after'];
        if (empty($state['pending'])) {
            $state['manual_until'] = 0;
        }
        $saved = $state;
        if (!self::writeState($saved)) {
            if ((string) ($state['last_result'] ?? '') === 'processed' || (string) ($state['last_result'] ?? '') === '' || (string) ($state['last_result'] ?? '') === 'nothing_due') {
                $state['last_result'] = 'write_failed';
            }
            $state['last_error'] = (string) ($state['last_error'] ?? '') !== '' ? (string) $state['last_error'] : 'GRID_STATE_NOT_SAVED';
            $state['last_failure_at'] = $now;
            $state['last_failure_reason'] = (string) $state['last_error'];
            $state['state_persist_error'] = 'CACHE_NOT_WRITABLE';
            $state['pending'] = 1;
            $state['retry_after'] = 30;
            log_message('error', 'GRID sync state was not saved.');
        } else {
            $state['state_persist_error'] = '';
        }
        if (is_array(self::$scope)) {
            self::overlayScopeCounts($state);
        }
        return self::publicState($state);
    }

    /**
     * @param array<string,mixed> $state
     * @param int $now
     */
    private static function refreshEmployeeSnapshot(array &$state, $now)
    {
        if (is_array(self::$scope)) {
            self::countCachedUsers($state);
            return;
        }
        if ((int) ($state['employee_snapshot_at'] ?? 0) > ($now - 60) && isset($state['employees_total'])) {
            self::countCachedUsers($state);
            return;
        }
        $connections = self::connections();
        $employee = self::employeeTarget();
        $db = isset($connections[$employee['database']]) ? $connections[$employee['database']] : null;
        $prefix = self::$module === 'inventory' ? 'INVENTORY' : 'HRMS';
        if (!$db instanceof \mysqli) {
            $state['employee_snapshot_error'] = $prefix . '_DATABASE_UNAVAILABLE';
            self::countCachedUsers($state);
            return;
        }
        if (!self::columnExists($db, $employee['table'], 'grid_id') || !self::columnExists($db, $employee['table'], 'factor_user_id')) {
            $state['employee_snapshot_error'] = $prefix . '_GRID_COLUMN_UNAVAILABLE';
            self::countCachedUsers($state);
            return;
        }
        $sql = 'SELECT COUNT(*) AS total,'
            . ' SUM(CASE WHEN factor_user_id > 0 THEN 1 ELSE 0 END) AS linked,'
            . ' SUM(CASE WHEN factor_user_id IS NULL OR factor_user_id <= 0 THEN 1 ELSE 0 END) AS unlinked,'
            . ' SUM(CASE WHEN factor_user_id > 0 AND grid_id IS NOT NULL AND TRIM(grid_id) <> \'\' THEN 1 ELSE 0 END) AS populated,'
            . ' SUM(CASE WHEN factor_user_id > 0 AND (grid_id IS NULL OR TRIM(grid_id) = \'\') THEN 1 ELSE 0 END) AS missing'
            . ' FROM `' . $employee['table'] . '`';
        $result = $db->query($sql);
        if (!$result) {
            $state['employee_snapshot_error'] = (self::$module === 'inventory' ? 'INVENTORY' : 'HRMS') . '_COUNT_FAILED';
            log_message('error', 'GRID employee count failed: ' . $db->error);
            self::countCachedUsers($state);
            return;
        }
        $row = $result->fetch_assoc() ?: array();
        $result->free();
        $state['employees_total'] = (int) ($row['total'] ?? 0);
        $state['employees_linked'] = (int) ($row['linked'] ?? 0);
        $state['employees_unlinked'] = (int) ($row['unlinked'] ?? 0);
        $state['grid_populated'] = (int) ($row['populated'] ?? 0);
        $state['grid_missing'] = (int) ($row['missing'] ?? 0);
        $state['employee_snapshot_at'] = $now;
        $state['employee_snapshot_error'] = '';
        self::countCachedUsers($state);
    }

    /**
     * @param array<string,mixed> $state
     */
    private static function countCachedUsers(array &$state)
    {
        $noGrid = 0;
        $failed = 0;
        $unknown = 0;
        foreach ((array) ($state['users'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            if ($status === 'no_grid') {
                $noGrid++;
            } elseif ($status === 'unknown') {
                $unknown++;
            } elseif ($status === 'api_error') {
                $failed++;
            }
        }
        $state['factor_without_grid'] = $noGrid;
        $state['failed_users'] = $failed;
        $state['unresolved_users'] = $unknown;
    }

    /**
     * @param \mysqli $db
     * @return bool
     */
    private static function schemaExists($db)
    {
        $result = $db->query('SELECT DATABASE() AS dbname');
        if (!$result) {
            return false;
        }
        $row = $result->fetch_assoc();
        $result->free();
        return trim((string) ($row['dbname'] ?? '')) !== '';
    }

    /**
     * @param \mysqli $db
     * @param string $table
     * @return bool
     */
    private static function tableExists($db, $table)
    {
        $stmt = $db->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('s', $table);
        $stmt->execute();
        $result = $stmt->get_result();
        $ok = $result && $result->fetch_row();
        $stmt->close();
        return (bool) $ok;
    }

    /**
     * @param \mysqli $db
     * @param string $table
     * @param string $column
     * @return bool
     */
    private static function columnExists($db, $table, $column)
    {
        $stmt = $db->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ss', $table, $column);
        $stmt->execute();
        $result = $stmt->get_result();
        $ok = $result && $result->fetch_row();
        $stmt->close();
        return (bool) $ok;
    }

    /**
     * @param string $name
     * @return bool
     */
    private static function safeName($name)
    {
        return (bool) preg_match('/^[A-Za-z0-9_]+$/', (string) $name);
    }

    /**
     * @return resource|null
     */
    private static function lock()
    {
        $path = self::path('grid-identity-sync.lock');
        if ($path === '') {
            self::$lockFailure = 'unavailable';
            return null;
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        self::$lockFailure = '';
        $handle = @fopen($path, 'c+');
        if (!$handle) {
            self::$lockFailure = 'unavailable';
            log_message('error', 'GRID sync lock could not be opened.');
            return null;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            $raw = stream_get_contents($handle);
            fclose($handle);
            $meta = is_string($raw) ? json_decode($raw, true) : array();
            $expires = is_array($meta) ? (int) ($meta['expires'] ?? 0) : 0;
            if ($expires > 0 && $expires < time()) {
                log_message('error', 'GRID sync lock is still held after its expiry. The active owner was left in place.');
            }
            self::$lockFailure = 'busy';
            return null;
        }
        $meta = json_encode(array(
            'owner' => bin2hex(random_bytes(8)),
            'started' => time(),
            'expires' => time() + 45,
        ));
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, (string) $meta);
        fflush($handle);
        return $handle;
    }

    /**
     * @return array<string,mixed>
     */
    private static function readState()
    {
        $path = self::path('grid-identity-sync.json');
        if ($path === '' || !is_file($path)) {
            return array('filled_rows' => 0, 'conflicts' => array(), 'users' => array(), 'targets' => array());
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : array();
    }

    /**
     * @param array<string,mixed> $state
     * @return bool
     */
    private static function writeState(array $state)
    {
        $path = self::path('grid-identity-sync.json');
        if ($path === '') {
            log_message('error', 'GRID sync cache path is not available.');
            return false;
        }
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            log_message('error', 'GRID sync cache directory was not created: ' . $dir);
            return false;
        }
        if (!is_writable($dir)) {
            log_message('error', 'GRID sync cache directory is not writable: ' . $dir);
            return false;
        }
        $tmp = $path . '.' . getmypid() . '.tmp';
        $payload = json_encode($state);
        if ($payload === false || @file_put_contents($tmp, $payload, LOCK_EX) === false) {
            log_message('error', 'GRID sync state file was not written: ' . $path);
            return false;
        }
        if (is_file($path) && !@unlink($path)) {
            @unlink($tmp);
            log_message('error', 'GRID sync state file could not be replaced: ' . $path);
            return false;
        }
        if (!@rename($tmp, $path)) {
            $written = @file_put_contents($path, $payload, LOCK_EX);
            @unlink($tmp);
            if ($written === false) {
                log_message('error', 'GRID sync state file was not written: ' . $path);
                return false;
            }
        }
        return is_file($path);
    }

    /**
     * @param array<string,mixed> $scope
     * @return array<string,mixed>
     */
    private static function acceptedScope(array $scope)
    {
        $branches = array();
        foreach ((array) ($scope['branches'] ?? array()) as $branch) {
            $branch = trim((string) $branch);
            if ($branch !== '' && preg_match('/^[A-Za-z0-9_-]+$/', $branch)) {
                $branches[$branch] = $branch;
            }
        }
        $brand = strtoupper(trim((string) ($scope['brand_id'] ?? '')));
        if ($brand !== '' && !preg_match('/^[A-Z0-9]+$/', $brand)) {
            $brand = '';
        }
        return array(
            'platform' => !empty($scope['platform']),
            'brand_id' => $brand,
            'branches' => array_values($branches),
        );
    }

    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private static function releaseManualHolds(array $state)
    {
        $targets = isset($state['targets']) && is_array($state['targets']) ? $state['targets'] : array();
        foreach ($targets as $key => $meta) {
            if (!is_array($meta)) {
                continue;
            }
            $targets[$key]['cursor'] = 0;
            $targets[$key]['idle'] = 0;
            $targets[$key]['idle_until'] = 0;
            $targets[$key]['pass_from_zero'] = 0;
        }
        $state['targets'] = $targets;
        $state['target_index'] = 0;
        $state['catalog_built_at'] = 0;
        $state = self::armRetry($state);
        $state['synced_this_run'] = 0;
        $state['write_failures'] = 0;
        $state['last_result'] = '';
        $state['last_error'] = '';
        return $state;
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @return array{sql:string,types:string,params:array<int,mixed>}
     */
    private static function scopeClause($db, array $target)
    {
        $scope = self::$scope;
        if (!is_array($scope) || !empty($scope['platform'])) {
            return array('sql' => '', 'types' => '', 'params' => array());
        }
        if (self::$module === 'inventory') {
            return self::inventoryScopeClause($db, $target);
        }
        $brand = (string) ($scope['brand_id'] ?? '');
        $branches = isset($scope['branches']) && is_array($scope['branches']) ? array_values($scope['branches']) : array();
        if ($brand === '' || !$branches || ($target['database'] ?? 'hrms_db') !== 'hrms_db') {
            return array('sql' => ' AND 1=0', 'types' => '', 'params' => array());
        }
        $marks = implode(',', array_fill(0, count($branches), '?'));
        $branchSql = ' AND (`branch_id` IN (' . $marks . ')';
        $types = str_repeat('s', count($branches));
        $params = $branches;
        if (self::hrmsHasFactorBranch($db)) {
            $branchSql .= ' OR `factor_branch_id` IN (' . $marks . ')';
            $types .= str_repeat('s', count($branches));
            $params = array_merge($params, $branches);
        }
        $branchSql .= ')';
        if (($target['table'] ?? '') === 'hrms_users') {
            return array(
                'sql' => ' AND `brand_id` = ?' . $branchSql,
                'types' => 's' . $types,
                'params' => array_merge(array($brand), $params),
            );
        }
        $numeric = self::safeName($target['numeric'] ?? '') ? (string) $target['numeric'] : 'factor_user_id';
        return array(
            'sql' => ' AND `' . $numeric . '` IN (SELECT `factor_user_id` FROM `hrms_users` WHERE `factor_user_id` IS NOT NULL AND `factor_user_id` > 0 AND `brand_id` = ?' . $branchSql . ')',
            'types' => 's' . $types,
            'params' => array_merge(array($brand), $params),
        );
    }

    /**
     * Brand and branch live on the Inventory row when those columns exist.
     * A numeric user id alone never decides that a row is in scope.
     *
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @return array{sql:string,types:string,params:array<int,mixed>}
     */
    private static function inventoryScopeClause($db, array $target)
    {
        $scope = self::$scope;
        $brand = is_array($scope) ? (string) ($scope['brand_id'] ?? '') : '';
        $branches = is_array($scope) && isset($scope['branches']) && is_array($scope['branches']) ? array_values($scope['branches']) : array();
        if ($brand === '' || !$branches || ($target['database'] ?? '') !== 'inventory_db') {
            return array('sql' => ' AND 1=0', 'types' => '', 'params' => array());
        }
        $table = (string) ($target['table'] ?? '');
        if (!self::safeName($table) || !self::tableExists($db, $table)) {
            return array('sql' => ' AND 1=0', 'types' => '', 'params' => array());
        }
        $marks = implode(',', array_fill(0, count($branches), '?'));
        $branchTypes = str_repeat('s', count($branches));
        if (self::columnExists($db, $table, 'brand_id') && self::columnExists($db, $table, 'branch_id')) {
            return array(
                'sql' => ' AND `brand_id` = ? AND `branch_id` IN (' . $marks . ')',
                'types' => 's' . $branchTypes,
                'params' => array_merge(array($brand), $branches),
            );
        }
        if (self::columnExists($db, $table, 'brand_id')) {
            $numeric = self::safeName($target['numeric'] ?? '') ? (string) $target['numeric'] : 'factor_user_id';
            return array(
                'sql' => ' AND `brand_id` = ? AND `' . $numeric . '` IN (SELECT `factor_user_id` FROM `inventory_employees` WHERE `factor_user_id` > 0 AND `brand_id` = ? AND `branch_id` IN (' . $marks . '))',
                'types' => 'ss' . $branchTypes,
                'params' => array_merge(array($brand, $brand), $branches),
            );
        }
        return array('sql' => ' AND 1=0', 'types' => '', 'params' => array());
    }

    /**
     * @param \mysqli $db
     * @return bool
     */
    private static function hrmsHasFactorBranch($db)
    {
        if (self::$factorBranchColumn === null) {
            self::$factorBranchColumn = self::columnExists($db, 'hrms_users', 'factor_branch_id');
        }
        return (bool) self::$factorBranchColumn;
    }

    /**
     * @param \mysqli_stmt $stmt
     * @param string $types
     * @param array<int,mixed> $params
     * @return bool
     */
    private static function bindStatement($stmt, $types, array $params)
    {
        if ($types === '') {
            return true;
        }
        $bind = array($types);
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        return (bool) call_user_func_array(array($stmt, 'bind_param'), $bind);
    }

    /**
     * @param array<string,mixed> $state
     */
    private static function overlayScopeCounts(array &$state)
    {
        $connections = self::connections();
        $employee = self::employeeTarget();
        $db = isset($connections[$employee['database']]) ? $connections[$employee['database']] : null;
        if (!$db instanceof \mysqli) {
            return;
        }
        $clause = self::scopeClause($db, $employee);
        $sql = 'SELECT COUNT(*) AS total,'
            . ' SUM(CASE WHEN factor_user_id > 0 THEN 1 ELSE 0 END) AS linked,'
            . ' SUM(CASE WHEN factor_user_id IS NULL OR factor_user_id <= 0 THEN 1 ELSE 0 END) AS unlinked,'
            . ' SUM(CASE WHEN factor_user_id > 0 AND grid_id IS NOT NULL AND TRIM(grid_id) <> \'\' THEN 1 ELSE 0 END) AS populated,'
            . ' SUM(CASE WHEN factor_user_id > 0 AND (grid_id IS NULL OR TRIM(grid_id) = \'\') THEN 1 ELSE 0 END) AS missing'
            . ' FROM `' . $employee['table'] . '` WHERE 1=1' . $clause['sql'];
        $stmt = $db->prepare($sql);
        if ($stmt && self::bindStatement($stmt, $clause['types'], $clause['params']) && $stmt->execute()) {
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : array();
            $stmt->close();
            $state['employees_total'] = (int) ($row['total'] ?? 0);
            $state['employees_linked'] = (int) ($row['linked'] ?? 0);
            $state['employees_unlinked'] = (int) ($row['unlinked'] ?? 0);
            $state['grid_populated'] = (int) ($row['populated'] ?? 0);
            $state['grid_missing'] = (int) ($row['missing'] ?? 0);
            $state['employee_snapshot_error'] = '';
        } elseif ($stmt) {
            $stmt->close();
            $state['employee_snapshot_error'] = (self::$module === 'inventory' ? 'INVENTORY' : 'HRMS') . '_COUNT_FAILED';
        }
        $targets = isset($state['catalog']) && is_array($state['catalog']) && $state['catalog']
            ? $state['catalog']
            : array($employee);
        $remaining = 0;
        foreach ($targets as $target) {
            if (!is_array($target)) {
                continue;
            }
            $name = (string) ($target['database'] ?? '');
            $targetDb = isset($connections[$name]) ? $connections[$name] : null;
            if (!$targetDb instanceof \mysqli) {
                continue;
            }
            $remaining += self::countMissing($targetDb, $target);
        }
        $state['remaining_missing_rows'] = $remaining;
        $allowed = self::scopedFactorIds($db);
        if ($allowed === null) {
            self::countCachedUsers($state);
            return;
        }
        $noGrid = 0;
        $failed = 0;
        $unknown = 0;
        foreach ((array) ($state['users'] ?? array()) as $id => $row) {
            if (!is_array($row) || !isset($allowed[(int) $id])) {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            if ($status === 'no_grid') {
                $noGrid++;
            } elseif ($status === 'unknown') {
                $unknown++;
            } elseif ($status === 'api_error') {
                $failed++;
            }
        }
        $state['factor_without_grid'] = $noGrid;
        $state['failed_users'] = $failed;
        $state['unresolved_users'] = $unknown;
        $conflicts = array();
        foreach ((array) ($state['conflicts'] ?? array()) as $row) {
            if (is_array($row) && isset($allowed[(int) ($row['user_id'] ?? 0)])) {
                $conflicts[] = $row;
            }
        }
        $state['conflicts'] = $conflicts;
    }

    /**
     * @param \mysqli $db
     * @param array<string,mixed> $target
     * @return int
     */
    private static function countMissing($db, array $target)
    {
        if (!self::safeName($target['table'] ?? '') || !self::safeName($target['numeric'] ?? '') || !self::safeName($target['grid'] ?? '')) {
            return 0;
        }
        $scope = self::scopeClause($db, $target);
        $sql = 'SELECT COUNT(*) AS c FROM `' . $target['table'] . '`'
            . ' WHERE `' . $target['numeric'] . '` IS NOT NULL AND `' . $target['numeric'] . '` > 0'
            . ' AND (`' . $target['grid'] . '` IS NULL OR TRIM(`' . $target['grid'] . '`) = \'\')'
            . $scope['sql'];
        $stmt = $db->prepare($sql);
        if (!$stmt || !self::bindStatement($stmt, $scope['types'], $scope['params']) || !$stmt->execute()) {
            if ($stmt) {
                $stmt->close();
            }
            return 0;
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        return (int) ($row['c'] ?? 0);
    }

    /**
     * Null means the caller is platform-wide and every cached user applies.
     *
     * @param \mysqli $db
     * @return array<int,bool>|null
     */
    private static function scopedFactorIds($db)
    {
        $scope = self::$scope;
        if (!is_array($scope) || !empty($scope['platform'])) {
            return null;
        }
        $employee = self::employeeTarget();
        $clause = self::scopeClause($db, $employee);
        $sql = 'SELECT `factor_user_id` FROM `' . $employee['table'] . '` WHERE `factor_user_id` IS NOT NULL AND `factor_user_id` > 0' . $clause['sql'];
        $stmt = $db->prepare($sql);
        if (!$stmt || !self::bindStatement($stmt, $clause['types'], $clause['params']) || !$stmt->execute()) {
            if ($stmt) {
                $stmt->close();
            }
            return array();
        }
        $result = $stmt->get_result();
        $ids = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $id = (int) ($row['factor_user_id'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = true;
                }
            }
            $result->free();
        }
        $stmt->close();
        return $ids;
    }

    /**
     * @param string $file
     * @return string
     */
    private static function path($file)
    {
        if (!defined('WRITEPATH')) {
            return '';
        }
        if (self::$module === 'inventory') {
            $file = preg_replace('/(\.json|\.lock)$/', '-inventory$1', (string) $file);
        }
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . $file;
    }
}

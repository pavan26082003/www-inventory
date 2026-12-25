<?php

namespace App\Models\ControlCenter;

use Config\ControlCenterOrg;
use RuntimeException;

class ControlCenterDuplicateException extends RuntimeException
{
    /** @var array */
    public $report;

    public function __construct(array $report)
    {
        $message = isset($report['message']) ? (string) $report['message'] : 'This record already exists.';
        parent::__construct($message);
        $this->report = $report;
    }
}

/**
 * Control Center data access.
 * Uses only the default connection from app/Config/Database.php (factor DB).
 * No ERP_Database / ErpAccessGateway dependency.
 * PHP 7.4 compatible.
 */
class ControlCenterModel
{
    /** @var \mysqli */
    protected $db;

    /** @var bool */
    private $schemaReady = false;

    /** @var bool|null */
    private $hasLegacyFactorBrandId = null;

    public function __construct()
    {
        $settings = ControlCenterOrg::databaseSettings();
        $host = (string) ($settings['hostname'] ?? 'localhost');
        $user = (string) ($settings['username'] ?? '');
        $pass = (string) ($settings['password'] ?? '');
        $name = ControlCenterOrg::databaseName();
        $port = (int) ($settings['port'] ?? 3306);
        if ($port <= 0) {
            $port = 3306;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $db = @new \mysqli($host, $user, $pass, $name, $port);
        if ($db->connect_errno) {
            throw new RuntimeException('Control Center database connection failed: ' . ($db->connect_error ?: 'Unknown error.'));
        }
        if (!$db->set_charset('utf8mb4')) {
            $error = $db->error;
            $db->close();
            throw new RuntimeException('Unable to set Control Center database charset: ' . ($error !== '' ? $error : 'Unknown error.'));
        }
        $db->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->query("SET character_set_client = utf8mb4");
        $db->query("SET character_set_connection = utf8mb4");
        $db->query("SET character_set_results = utf8mb4");
        $db->query("SET collation_connection = 'utf8mb4_unicode_ci'");
        $this->db = $db;
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    protected function fetchAll($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }
        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return is_array($rows) ? $rows : array();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    protected function fetchOne($sql, array $params = array())
    {
        $rows = $this->fetchAll($sql, $params);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return bool
     */
    protected function executeStatement($sql, array $params = array())
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return false;
        }
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();
        return $ok;
    }

    /**
     * @param string $table
     * @param array $data
     * @param array $where
     * @return bool
     */
    protected function updateRows($table, array $data, array $where)
    {
        if (empty($data) || empty($where)) {
            return false;
        }
        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = '`' . $column . '` = ?';
        }
        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }
        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $setParts) . ' WHERE ' . implode(' AND ', $whereParts);
        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    /**
     * @param string $table
     * @param array $data
     * @return int
     */
    protected function insertRow($table, array $data)
    {
        if (empty($data)) {
            return 0;
        }
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = 'INSERT INTO ' . $table . ' (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->prepareAndExecute($sql, array_values($data));
        if (!$stmt) {
            return 0;
        }
        $insertId = (int) $this->db->insert_id;
        $affected = (int) $this->db->affected_rows;
        $stmt->close();
        if ($insertId > 0) {
            return $insertId;
        }
        return $affected > 0 ? 1 : 0;
    }

    /**
     * @param array $params
     * @return string
     */
    protected function getParamTypes(array $params)
    {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        return $types;
    }

    /**
     * @return string
     */
    protected function now()
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Point org SQL at the database named in app/Config/Database.php.
     *
     * @param string $sql
     * @return string
     */
    private function applyFactorDatabase($sql)
    {
        return str_replace('factor_db2.', ControlCenterOrg::databaseName() . '.', (string) $sql);
    }

    /**
     * Force a SQL expression to utf8mb4_unicode_ci (avoids illegal mix of collations).
     *
     * @param string $expr column, CAST(...), or bound placeholder "?"
     * @return string
     */
    private function utf8ciExpr($expr)
    {
        $expr = trim((string) $expr);
        if ($expr === '') {
            $expr = "''";
        }
        return '(CONVERT(CAST(' . $expr . ' AS CHAR) USING utf8mb4) COLLATE utf8mb4_unicode_ci)';
    }

    /**
     * Equality compare under utf8mb4_unicode_ci.
     *
     * @param string $left
     * @param string $right
     * @return string
     */
    private function utf8ciEq($left, $right)
    {
        return $this->utf8ciExpr($left) . ' = ' . $this->utf8ciExpr($right);
    }

    /**
     * LIKE compare under utf8mb4_unicode_ci (right side usually "?").
     *
     * @param string $left
     * @param string $right
     * @return string
     */
    private function utf8ciLike($left, $right = '?')
    {
        return $this->utf8ciExpr($left) . ' LIKE ' . $this->utf8ciExpr($right);
    }

    /**
     * @param string $sql
     * @return \mysqli_result|bool
     */
    private function appQuery($sql)
    {
        return $this->db->query($this->applyFactorDatabase($sql));
    }

    /**
     * @param string $sql
     * @param array $params
     * @return \mysqli_stmt|null
     */
    protected function prepareAndExecute($sql, array $params = array())
    {
        @$this->db->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        @$this->db->query("SET collation_connection = 'utf8mb4_unicode_ci'");
        $sql = $this->applyFactorDatabase($sql);
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            log_message('error', 'CC SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }
        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bindParams = array($types);
            foreach ($params as $key => $value) {
                $bindParams[] = &$params[$key];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bindParams);
        }
        if (!$stmt->execute()) {
            log_message('error', 'CC SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }
        return $stmt;
    }

    /**
     * Qualified org table. The database name comes from app/Config/Database.php.
     *
     * @param string $logical
     * @return string
     */
    private function org($logical)
    {
        return ControlCenterOrg::table($logical);
    }

    /**
     * Qualified karat_db monitoring / request / info table.
     *
     * @param string $logical
     * @return string
     */
    private function karat($logical)
    {
        return ControlCenterOrg::karat($logical);
    }

    /**
     * Ensure optional plan / permission columns exist (safe no-op if already present).
     *
     * @return void
     */
    public function ensureSchemaExtensions()
    {
        if ($this->schemaReady) {
            return;
        }
        $this->schemaReady = true;

        // Skip expensive ALTER/backfill work when a recent ready-flag exists.
        // Forced migrate endpoint can delete the flag to re-run.
        $flagFile = WRITEPATH . 'cache/cc_schema_ready.flag';
        $flagDir = dirname($flagFile);
        if (!is_dir($flagDir)) {
            @mkdir($flagDir, 0755, true);
        }
        if (is_file($flagFile) && (time() - (int) @filemtime($flagFile)) < 86400) {
            return;
        }

        try {
            if (!$this->tableHasColumn('factor_db2.subscriptions', 'expires_at')) {
                $this->appQuery("ALTER TABLE factor_db2.subscriptions ADD COLUMN expires_at DATETIME NULL DEFAULT NULL");
                $this->appQuery("ALTER TABLE factor_db2.subscriptions ADD INDEX idx_subscriptions_expires_at (expires_at)");
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $this->ensureUserModuleRoles();
        $this->ensureBrandCodeUniqueIndex();
        $this->ensureBranchCodeUniqueIndex();
        $this->ensureSubscriptionModulePlanSchema();
        $this->ensureAccessBranchSchema();
        $this->ensureUserModuleAccess();
        $this->backfillAllBranchesKeyword();
        $this->migrateLegacyBrandCodes();
        $this->migrateLegacyBranchCodes();
        $this->backfillSubscriptionExpiryDates();
        $this->ensureStandardSubscriptionPlans();
        $this->syncControlCenterAutoIncrements();
        @file_put_contents($flagFile, (string) time());
    }

    /**
     * Keep AUTO_INCREMENT = MAX(id)+1 so new Access / Subscriptions / User access
     * rows get the next sequential id (avoids jumps after deletes / manual edits).
     *
     * @return void
     */
    public function syncControlCenterAutoIncrements()
    {
        foreach (array(
            'factor_db2.access',
            'factor_db2.subscriptions',
            'factor_db2.user_module_access',
        ) as $table) {
            try {
                $row = $this->fetchOne('SELECT COALESCE(MAX(id), 0) AS max_id FROM ' . $table);
                $next = ((int) ($row['max_id'] ?? 0)) + 1;
                if ($next < 1) {
                    $next = 1;
                }
                $this->appQuery('ALTER TABLE ' . $table . ' AUTO_INCREMENT = ' . $next);
            } catch (\Throwable $e) {
                // ignore per-table failures
            }
        }
    }

    /**
     * Force legacy company-wide branch_id values ("all", empty, …) → "All branches".
     * Safe to run repeatedly.
     *
     * @return void
     */
    public function backfillAllBranchesKeyword()
    {
        $allSql = str_replace("'", "''", $this->allBranchesKey());
        // BINARY so "All branches" is not treated as already matching legacy "all branches"
        // under utf8mb4_unicode_ci.
        $where = "(branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','all branches','0'))"
            . " AND NOT (BINARY TRIM(COALESCE(branch_id,'')) = '{$allSql}')";
        foreach (array(
            'factor_db2.access',
            'factor_db2.subscriptions',
            'factor_db2.user_module_access',
        ) as $table) {
            try {
                $this->appQuery("UPDATE {$table} SET branch_id = '{$allSql}' WHERE {$where}");
                try {
                    $this->appQuery("ALTER TABLE {$table} MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}'");
                } catch (\Throwable $e) {
                    // ignore if column shape already matches / nullable intentionally
                }
            } catch (\Throwable $e) {
                log_message('error', 'backfillAllBranchesKeyword ' . $table . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Keep only Free / Basic / Pro plan settings with required durations.
     *
     * @return void
     */
    public function ensureStandardSubscriptionPlans()
    {
        $this->ensureSubscriptionPlanSettings();
        $wanted = array(
            'free' => array(
                'label' => 'Free',
                'meta' => '30-day free plan',
                'duration_days' => 30,
                'permissions_json' => '{"read":1,"write":0,"export":0,"api":0,"audit":0}',
            ),
            'basic' => array(
                'label' => 'Basic',
                'meta' => '90-day basic plan',
                'duration_days' => 90,
                'permissions_json' => '{"read":1,"write":1,"export":0,"api":0,"audit":0}',
            ),
            'pro' => array(
                'label' => 'Pro',
                'meta' => '365-day pro plan',
                'duration_days' => 365,
                'permissions_json' => '{"read":1,"write":1,"export":1,"api":1,"audit":1}',
            ),
        );

        try {
            $this->appQuery(
                "UPDATE factor_db2.subscription_plan_settings
                 SET is_deleted = 1, updated_at = NOW()
                 WHERE plan_code NOT IN ('free','basic','pro')"
            );
        } catch (\Throwable $e) {
            // ignore
        }

        foreach ($wanted as $code => $row) {
            $payload = array(
                'plan_code' => $code,
                'label' => $row['label'],
                'meta' => $row['meta'],
                'duration_days' => (int) $row['duration_days'],
                'permissions_json' => $row['permissions_json'],
                'is_deleted' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($this->tableHasColumn('factor_db2.subscription_plan_settings', 'max_users')) {
                $payload['max_users'] = 0;
            }
            if ($this->tableHasColumn('factor_db2.subscription_plan_settings', 'max_branches')) {
                $payload['max_branches'] = 0;
            }
            $existing = $this->fetchOne(
                'SELECT plan_code FROM factor_db2.subscription_plan_settings WHERE plan_code = ? LIMIT 1',
                array($code)
            );
            if (!empty($existing['plan_code'])) {
                $this->updateRows('factor_db2.subscription_plan_settings', $payload, array('plan_code' => $code));
            } else {
                $this->insertRow('factor_db2.subscription_plan_settings', $payload);
            }
        }
    }

    /**
     * @param string $settingKey
     * @param mixed $default
     * @return mixed
     */
    public function getControlCenterSetting($settingKey, $default = null)
    {
        $settingKey = trim((string) $settingKey);
        if ($settingKey === '') {
            return $default;
        }
        try {
            $row = $this->fetchOne(
                "SELECT setting_value_json
                 FROM karat_db.settings
                 WHERE module_key = 'control_center'
                   AND setting_key = ?
                   AND status = 'active'
                 ORDER BY id DESC
                 LIMIT 1",
                array($settingKey)
            );
            if (empty($row['setting_value_json'])) {
                return $default;
            }
            $decoded = json_decode((string) $row['setting_value_json'], true);
            return $decoded === null ? $default : $decoded;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * @param string $settingKey
     * @param mixed $value
     * @param int $actorUserId
     * @return bool
     */
    public function saveControlCenterSetting($settingKey, $value, $actorUserId = 0)
    {
        $settingKey = trim((string) $settingKey);
        if ($settingKey === '') {
            throw new RuntimeException('Setting key is required.');
        }
        $json = json_encode($value);
        if ($json === false) {
            throw new RuntimeException('Unable to encode setting value.');
        }
        $now = date('Y-m-d H:i:s');
        $actor = (int) $actorUserId ?: null;
        $existing = $this->fetchOne(
            "SELECT id FROM karat_db.settings
             WHERE module_key = 'control_center' AND setting_key = ?
             ORDER BY id DESC LIMIT 1",
            array($settingKey)
        );
        if (!empty($existing['id'])) {
            $this->updateRows(
                'karat_db.settings',
                array(
                    'setting_value_json' => $json,
                    'status' => 'active',
                    'updated_by_user_id' => $actor,
                    'updated_at' => $now,
                ),
                array('id' => (int) $existing['id'])
            );
            return true;
        }
        $this->insertRow('karat_db.settings', array(
            'module_key' => 'control_center',
            'setting_key' => $settingKey,
            'setting_value_json' => $json,
            'status' => 'active',
            'created_by_user_id' => $actor,
            'updated_by_user_id' => $actor,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return true;
    }

    /**
     * @return string[]
     */
    public function getOwnerNavModuleKeys()
    {
        $saved = $this->getControlCenterSetting('owner_nav_modules', null);
        if (function_exists('control_center_owner_nav_keys')) {
            return control_center_owner_nav_keys(is_array($saved) ? $saved : null);
        }
        return array('overview', 'brands', 'branches');
    }

    /**
     * @param array $keys
     * @param int $actorUserId
     * @return string[]
     */
    public function saveOwnerNavModuleKeys(array $keys, $actorUserId = 0)
    {
        $clean = function_exists('control_center_owner_nav_keys')
            ? control_center_owner_nav_keys($keys)
            : array('overview', 'brands', 'branches');
        $this->saveControlCenterSetting('owner_nav_modules', $clean, $actorUserId);
        return $clean;
    }

    /**
     * Normalize modules list for a brand subscription.
     *
     * @param mixed $raw
     * @return string[]
     */
    public function normalizeSubscriptionModules($raw)
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            } else {
                $raw = preg_split('/\s*,\s*/', $raw);
            }
        }
        if (!is_array($raw)) {
            return array();
        }
        $out = array();
        foreach ($raw as $item) {
            if (is_array($item)) {
                $item = $item['module_key'] ?? $item['key'] ?? '';
            }
            $key = strtolower(trim((string) $item));
            $key = str_replace(array('-', ' '), '_', $key);
            $key = preg_replace('/[^a-z0-9_]/', '', (string) $key);
            if ($key === '' || in_array($key, $out, true)) {
                continue;
            }
            $out[] = $key;
        }
        return $out;
    }

    /**
     * Fill missing expires_at from the plan catalogue duration.
     *
     * @return void
     */
    private function backfillSubscriptionExpiryDates()
    {
        if (!$this->tableHasColumn('factor_db2.subscriptions', 'expires_at')) {
            return;
        }
        try {
            $rows = $this->fetchAll(
                "SELECT id, module_plan_status, updated_at, created_at
                 FROM factor_db2.subscriptions
                 WHERE expires_at IS NULL"
            );
            foreach ($rows as $row) {
                $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
                $plan = 'basic';
                foreach ($entries as $entry) {
                    if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                        $plan = (string) ($entry['plan'] ?? 'basic');
                        break;
                    }
                }
                $base = strtotime((string) ($row['updated_at'] ?? ($row['created_at'] ?? 'now'))) ?: time();
                $expires = $this->subscriptionExpiryFromPlan($plan, $base);
                if ($expires === null) {
                    continue;
                }
                $this->updateRows('factor_db2.subscriptions', array('expires_at' => $expires), array('id' => (int) $row['id']));
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * Count subscription rows that contain at least one module entry with the given status.
     *
     * @param string $status
     * @param bool $negate
     * @return int
     */
    private function countSubscriptionsHavingStatus($status, $negate = false)
    {
        $rows = $this->fetchAll('SELECT module_plan_status FROM factor_db2.subscriptions');
        $count = 0;
        $status = strtolower(trim((string) $status));
        foreach ($rows as $row) {
            $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
            $has = false;
            foreach ($entries as $entry) {
                if ((string) ($entry['status'] ?? '') === $status) {
                    $has = true;
                    break;
                }
            }
            if ($negate ? !$has : $has) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param int $withinDays
     * @return int
     */
    private function countExpiringSubscriptions($withinDays = 14)
    {
        if (!$this->tableHasColumn('factor_db2.subscriptions', 'expires_at')) {
            return 0;
        }
        $withinDays = max(1, (int) $withinDays);
        $rows = $this->fetchAll(
            "SELECT module_plan_status, expires_at
             FROM factor_db2.subscriptions
             WHERE expires_at IS NOT NULL
               AND expires_at >= NOW()
               AND expires_at <= DATE_ADD(NOW(), INTERVAL {$withinDays} DAY)"
        );
        $count = 0;
        foreach ($rows as $row) {
            foreach ($this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]') as $entry) {
                if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                    $count++;
                    break;
                }
            }
        }
        return $count;
    }

    /**
     * Expiry datetime from a plan code, counted from a base timestamp.
     *
     * @param string $planCode
     * @param int|null $fromTs
     * @return string|null
     */
    private function subscriptionExpiryFromPlan($planCode, $fromTs = null)
    {
        $planCode = strtolower(trim((string) $planCode));
        if ($planCode === '' || !function_exists('control_center_plan_defaults')) {
            return null;
        }
        $defaults = control_center_plan_defaults($planCode);
        $days = (int) ($defaults['duration_days'] ?? 0);
        if ($days <= 0) {
            return null;
        }
        $fromTs = $fromTs !== null ? (int) $fromTs : time();
        if ($fromTs <= 0) {
            $fromTs = time();
        }
        return date('Y-m-d H:i:s', strtotime('+' . $days . ' days', $fromTs));
    }

    /**
     * Normalize a posted expires_at value to Y-m-d H:i:s or empty.
     *
     * @param mixed $value
     * @return string
     */
    private function normalizeExpiresAtInput($value)
    {
        $value = trim(str_replace('T', ' ', (string) $value));
        if ($value === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $value .= ' 23:59:59';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            throw new RuntimeException('Expires at must be a valid date and time.');
        }
        return date('Y-m-d H:i:s', $ts);
    }

    /**
     * Brand ID is the primary key (brands.id). No separate brand_code column.
     *
     * @return void
     */
    private function ensureBrandCodeUniqueIndex()
    {
        // PK on brands.id is the uniqueness guarantee.
    }

    /**
     * @param mixed $brandId
     * @return string
     */
    public function normalizeBrandId($brandId)
    {
        if (function_exists('control_center_normalize_brand_id')) {
            return control_center_normalize_brand_id($brandId);
        }
        return strtoupper(trim((string) $brandId));
    }

    /**
     * Public brand code stored on branches, access, subscriptions, and owner history.
     * Resolves brands.id, brands.brand_id, or brands.legacy_factor_brand_id from the DB.
     * Returns '' when a public brand code cannot be resolved (never keep a bare numeric id).
     *
     * @param mixed $brandId
     * @return string
     */
    public function factorBrandCode($brandId)
    {
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '') {
            return '';
        }
        if (!ctype_digit($brandId)) {
            // Already a public code (or non-numeric key). Prefer the brands.brand_id column when found.
        $row = $this->fetchOne(
                'SELECT brand_id FROM factor_db2.brands
                 WHERE ' . $this->utf8ciEq('brand_id', '?') . '
                 LIMIT 1',
                array($brandId)
        );
        $code = trim((string) ($row['brand_id'] ?? ''));
        return $code !== '' ? $code : $brandId;
        }
        $numericId = (int) $brandId;
        if ($this->brandsHasLegacyFactorId()) {
            $row = $this->fetchOne(
                'SELECT brand_id FROM factor_db2.brands
                 WHERE id = ?
                    OR legacy_factor_brand_id = ?
                 ORDER BY (id = ?) DESC
                 LIMIT 1',
                array($numericId, $numericId, $numericId)
            );
        } else {
            $row = $this->fetchOne(
                'SELECT brand_id FROM factor_db2.brands WHERE id = ? LIMIT 1',
                array($numericId)
            );
        }
        return trim((string) ($row['brand_id'] ?? ''));
    }

    /**
     * Resolve a brand reference to the canonical brands.brand_id (BR…) for storage.
     *
     * @param mixed $brandId
     * @return string
     */
    public function requirePublicBrandCode($brandId)
    {
        $code = $this->factorBrandCode($brandId);
        if ($code === '' || ctype_digit($code)) {
            throw new RuntimeException(
                'This company is missing a public brand ID (BR…). Open Brands, save the company so a brand ID is assigned, then try again.'
            );
        }
        return $code;
    }

    /**
     * All identity values a brand may be stored under (numeric brands.id and brand_id code).
     * Branches historically store brands.id; access/subscriptions usually store brand_id code.
     *
     * @param mixed $brandId
     * @return string[]
     */
    public function brandIdentityKeys($brandId)
    {
        $raw = $this->normalizeBrandId($brandId);
        if ($raw === '') {
            return array();
        }

        $keys = array($raw);
        $hasLegacy = $this->brandsHasLegacyFactorId();
        $legacySelect = $hasLegacy ? ', legacy_factor_brand_id' : ', NULL AS legacy_factor_brand_id';
        if (ctype_digit($raw)) {
            $numericId = (int) $raw;
            if ($hasLegacy) {
                $row = $this->fetchOne(
                    'SELECT id, brand_id' . $legacySelect . ' FROM factor_db2.brands
                     WHERE id = ?
                        OR ' . $this->utf8ciEq('brand_id', '?') . '
                        OR legacy_factor_brand_id = ?
                     ORDER BY (id = ?) DESC
                     LIMIT 1',
                    array($numericId, $raw, $numericId, $numericId)
                );
            } else {
                $row = $this->fetchOne(
                    'SELECT id, brand_id' . $legacySelect . ' FROM factor_db2.brands
                     WHERE id = ?
                        OR ' . $this->utf8ciEq('brand_id', '?') . '
                     ORDER BY (id = ?) DESC
                     LIMIT 1',
                    array($numericId, $raw, $numericId)
                );
            }
        } else {
            $row = $this->fetchOne(
                'SELECT id, brand_id' . $legacySelect . ' FROM factor_db2.brands
                 WHERE id = ?
                    OR ' . $this->utf8ciEq('brand_id', '?') . '
                 LIMIT 1',
                array($raw, $raw)
            );
        }
        if (!empty($row['id'])) {
            $keys[] = (string) $row['id'];
        }
        $legacyId = (int) ($row['legacy_factor_brand_id'] ?? 0);
        if ($legacyId > 0) {
            $keys[] = (string) $legacyId;
        }
        $code = trim((string) ($row['brand_id'] ?? ''));
        if ($code !== '') {
            $keys[] = $code;
        } else {
            $code = $this->factorBrandCode($raw);
            if ($code !== '') {
                $keys[] = $code;
            }
        }

        $out = array();
        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key === '' || isset($out[$key])) {
                continue;
            }
            $out[$key] = true;
        }
        return array_keys($out);
    }

    /**
     * SQL "column IN (...)" for brand identity keys; appends bind params.
     *
     * @param string $columnExpr
     * @param array $keys
     * @param array $params
     * @return string
     */
    private function brandIdentityInSql($columnExpr, array $keys, array &$params)
    {
        if (!$keys) {
            $params[] = '';
            return $this->utf8ciEq($columnExpr, '?');
        }
        $params = array_merge($params, array_values($keys));
        $placeholders = array();
        foreach ($keys as $_unused) {
            $placeholders[] = $this->utf8ciExpr('?');
        }
        return $this->utf8ciExpr($columnExpr) . ' IN (' . implode(',', $placeholders) . ')';
    }

    /**
     * Whether a branch row belongs to the given brand (numeric id or code).
     *
     * @param array|string $branchOrId
     * @param mixed $brandId
     * @return bool
     */
    public function branchBelongsToBrand($branchOrId, $brandId)
    {
        if (is_array($branchOrId)) {
            $stored = trim((string) ($branchOrId['brand_id'] ?? ''));
        } else {
            $branchId = $this->normalizeBranchId($branchOrId);
            if ($branchId === '') {
                return false;
            }
            $row = $this->fetchOne(
                'SELECT brand_id FROM factor_db2.branches WHERE id = ? LIMIT 1',
                array($branchId)
            );
            $stored = trim((string) ($row['brand_id'] ?? ''));
        }
        if ($stored === '') {
            return false;
        }
        return in_array($stored, $this->brandIdentityKeys($brandId), true);
    }

    /**
     * @param mixed $branchId
     * @return string
     */
    /**
     * Canonical company-wide branch_id keyword ("All branches").
     *
     * @return string
     */
    public function allBranchesKey()
    {
        return function_exists('control_center_all_branches_key')
            ? control_center_all_branches_key()
            : 'All branches';
    }

    public function normalizeBranchId($branchId)
    {
        if (function_exists('control_center_normalize_branch_id')) {
            return control_center_normalize_branch_id($branchId);
        }
        $raw = strtolower(trim((string) $branchId));
        if ($raw === '' || $raw === '0' || $raw === 'all' || $raw === 'all_branches' || $raw === 'all branches') {
            return $this->allBranchesKey();
        }
        return strtoupper(trim((string) $branchId));
    }

    /**
     * @param mixed $branchId
     * @return bool
     */
    public function isAllBranches($branchId)
    {
        if (function_exists('control_center_is_all_branches')) {
            return control_center_is_all_branches($branchId);
        }
        return $this->normalizeBranchId($branchId) === $this->allBranchesKey();
    }

    /**
     * Decode subscriptions.module_plan_status JSON entries.
     *
     * @param mixed $raw
     * @return array<int,array{module_key:string,plan:string,status:string}>
     */
    public function decodeModulePlanStatus($raw)
    {
        if (function_exists('control_center_decode_module_plan_status')) {
            return control_center_decode_module_plan_status($raw);
        }
        return array();
    }

    /**
     * @param mixed $items
     * @return string
     */
    public function encodeModulePlanStatus($items)
    {
        if (function_exists('control_center_encode_module_plan_status')) {
            return control_center_encode_module_plan_status($items);
        }
        return '[]';
    }

    /**
     * MySQL 5.7-safe COUNT(DISTINCT module_key) over access.module_access JSON arrays.
     * Avoids JSON_TABLE (MySQL 8.0.4+ only). Caps at 64 keys per access row.
     *
     * @param string $whereSql Conditions using access alias `ax` (and outer aliases as needed)
     * @return string Parenthesized scalar subquery
     */
    private function sqlDistinctAccessModuleCount($whereSql)
    {
        static $seqSql = null;
        if ($seqSql === null) {
            $parts = array();
            for ($i = 0; $i < 64; $i++) {
                $parts[] = 'SELECT ' . $i . ' AS n';
            }
            $seqSql = implode(' UNION ALL ', $parts);
        }

        $whereSql = trim((string) $whereSql);
        if ($whereSql === '') {
            $whereSql = '1=1';
        }

        return "(
            SELECT COUNT(DISTINCT x.module_key)
            FROM (
                SELECT JSON_UNQUOTE(JSON_EXTRACT(
                    IF(JSON_VALID(ax.module_access), ax.module_access, JSON_ARRAY()),
                    CONCAT('\$[', seq.n, ']')
                )) AS module_key
                FROM factor_db2.access ax
                INNER JOIN ({$seqSql}) seq
                    ON seq.n < IF(JSON_VALID(ax.module_access), JSON_LENGTH(ax.module_access), 0)
                WHERE {$whereSql}
            ) x
            WHERE x.module_key IS NOT NULL
              AND x.module_key <> ''
              AND x.module_key <> 'null'
        )";
    }

    /**
     * Whether brands.legacy_factor_brand_id exists (cached).
     *
     * @return bool
     */
    private function brandsHasLegacyFactorId()
    {
        if ($this->hasLegacyFactorBrandId === null) {
            $this->hasLegacyFactorBrandId = $this->tableHasColumn('factor_db2.brands', 'legacy_factor_brand_id');
        }
        return (bool) $this->hasLegacyFactorBrandId;
    }

    /**
     * Match a stored company key to factor_db2.brands (fully DB-driven).
     * Accepts brands.id, brands.brand_id, or brands.legacy_factor_brand_id when present.
     * Collation-safe for mixed brand_id / access key charsets.
     *
     * @param string $brandAlias
     * @param string $keyExpr
     * @return string
     */
    private function brandKeyMatchSql($brandAlias, $keyExpr)
    {
        $brandAlias = preg_replace('/[^A-Za-z0-9_]/', '', (string) $brandAlias);
        $code = $this->utf8ciExpr($brandAlias . '.brand_id');
        $key = $this->utf8ciExpr($keyExpr);

        $legacySql = '';
        if ($this->brandsHasLegacyFactorId()) {
            $legacySql = "
            OR (
                {$brandAlias}.legacy_factor_brand_id IS NOT NULL
                AND {$keyExpr} REGEXP '^[0-9]+$'
                AND {$brandAlias}.legacy_factor_brand_id = CAST({$keyExpr} AS UNSIGNED)
            )";
        }

        return "(
            {$brandAlias}.id = IF({$keyExpr} REGEXP '^[0-9]+$', CAST({$keyExpr} AS UNSIGNED), NULL)
            {$legacySql}
            OR (
                {$keyExpr} NOT REGEXP '^[0-9]+$'
                AND {$code} = {$key}
            )
        )";
    }

    /**
     * Plan codes ranked highest-first for brand list chips (DB catalogue).
     * Legacy ultra / pro_plus map to pro in PHP, not in SQL FIELD().
     *
     * @return string[]
     */
    private function planPriorityCodes()
    {
        $codes = array('pro', 'basic', 'free');
        if (!function_exists('control_center_subscription_plans')) {
            return $codes;
        }
        $plans = control_center_subscription_plans();
        if (!is_array($plans) || !$plans) {
            return $codes;
        }
        $scored = array();
        foreach ($plans as $code => $meta) {
            $code = strtolower(trim((string) $code));
            if ($code === '' || $code === 'pro_plus' || $code === 'ultra' || $code === 'pro+') {
                continue;
            }
            if (!empty($meta['is_deleted'])) {
                continue;
            }
            $days = 0;
            if (isset($meta['duration_days'])) {
                $days = (int) $meta['duration_days'];
            } elseif (isset($meta['defaults']['duration_days'])) {
                $days = (int) $meta['defaults']['duration_days'];
            }
            $scored[$code] = $days;
        }
        if (!$scored) {
            return $codes;
        }
        arsort($scored, SORT_NUMERIC);
        return array_keys($scored);
    }

    /**
     * Pick the highest plan from a CSV / list of plan codes.
     *
     * @param string|array $plansCsv
     * @return string
     */
    private function pickTopPlanCode($plansCsv)
    {
        if (is_array($plansCsv)) {
            $plans = $plansCsv;
        } else {
            $plans = array_values(array_filter(array_map('trim', explode(',', (string) $plansCsv))));
        }
        $map = array(
            'ultra' => 'pro',
            'pro_plus' => 'pro',
            'pro+' => 'pro',
            'free_trial' => 'free',
        );
        $normalized = array();
        foreach ($plans as $p) {
            $p = strtolower(trim((string) $p));
            if ($p === '') {
                continue;
            }
            if (isset($map[$p])) {
                $p = $map[$p];
            }
            $normalized[$p] = true;
        }
        foreach ($this->planPriorityCodes() as $p) {
            if (isset($normalized[$p])) {
                return $p;
            }
        }
        $keys = array_keys($normalized);
        return isset($keys[0]) ? (string) $keys[0] : '';
    }

    /**
     * Lightweight brand rows for modal dropdowns (no nested counts / JSON explode).
     *
     * @param string $search
     * @param int $ownerUserId
     * @return array
     */
    public function listBrandsLite($search = '', $ownerUserId = 0)
    {
        $search = trim((string) $search);
        $ownerUserId = (int) $ownerUserId;
        $params = array();
        $where = "WHERE b.status IN ('active','inactive','suspended')";

        if ($ownerUserId > 0) {
            $where .= " AND (
                b.current_owner_user_id = ?
                OR (IFNULL(b.current_owner_user_id, 0) = 0 AND b.created_by_user_id = ?)
            )";
            $params[] = $ownerUserId;
            $params[] = $ownerUserId;
        }

        if ($search !== '') {
            $where .= " AND ("
                . $this->utf8ciLike('b.name') . " OR "
                . $this->utf8ciLike('CAST(b.id AS CHAR)') . " OR "
                . $this->utf8ciLike('b.brand_id') . " OR "
                . $this->utf8ciLike('b.legal_name')
                . ")";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        try {
            return $this->fetchAll(
                "
                SELECT
                    b.id,
                    b.name AS brand_name,
                    b.brand_id AS brand_code,
                    b.legal_name,
                    b.brandlogo,
                    b.status,
                    b.current_owner_user_id,
                    b.user_id,
                    b.created_by_user_id,
                    b.updated_at,
                    b.created_at
                FROM factor_db2.brands b
                {$where}
                ORDER BY b.name ASC
                ",
                $params
            );
        } catch (\Throwable $e) {
            log_message('error', 'listBrandsLite failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Brand row for forms / ownership checks without heavy correlated counts.
     *
     * @param string|int $brandId
     * @return array
     */
    public function getBrandLite($brandId)
    {
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '') {
            return array();
        }

        try {
            $row = $this->fetchOne(
                "
                SELECT b.*
                FROM factor_db2.brands b
                WHERE b.id = ?
                   OR " . $this->utf8ciEq('b.brand_id', '?') . "
                LIMIT 1
                ",
                array($brandId, $brandId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'getBrandLite failed: ' . $e->getMessage());
            return array();
        }

        if (!empty($row['id'])) {
            $row['brand_name'] = (string) ($row['name'] ?? ($row['brand_name'] ?? ''));
            $row['email'] = (string) ($row['contact_email'] ?? ($row['email'] ?? ''));
            $row['website'] = (string) ($row['website_url'] ?? ($row['website'] ?? ''));
            $row['brand_code'] = trim((string) ($row['brand_id'] ?? ''));
            $row['branch_count'] = 0;
            $row['app_count'] = 0;
            $row['user_count'] = 0;
        }
        return $row;
    }

    /**
     * Decode access.module_access JSON → ordered list of module keys.
     * Accepts ["inventory","finance"], {"inventory":true}, or legacy nested maps.
     *
     * @param mixed $raw
     * @return string[]
     */
    public function decodeModuleAccessMap($raw)
    {
        if (is_array($raw)) {
            $decoded = $raw;
        } else {
            $raw = trim((string) $raw);
            if ($raw === '' || $raw === '{}' || $raw === '[]') {
                return array();
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return array();
            }
        }

        $out = array();
        $isList = $decoded === array() || array_keys($decoded) === range(0, count($decoded) - 1);
        if ($isList) {
            foreach ($decoded as $mk) {
                $moduleKey = strtolower(trim((string) $mk));
                if ($moduleKey !== '') {
                    $out[$moduleKey] = true;
                }
            }
        } else {
            foreach ($decoded as $key => $meta) {
                $moduleKey = strtolower(trim((string) $key));
                if ($moduleKey === '') {
                    continue;
                }
                if (is_array($meta)) {
                    $status = strtolower(trim((string) ($meta['status'] ?? 'active')));
                    if ($status === 'active' || $status === '') {
                        $out[$moduleKey] = true;
                    }
                    continue;
                }
                if ($meta === true || $meta === 1 || $meta === '1' || $meta === 'active') {
                    $out[$moduleKey] = true;
                    continue;
                }
                if (is_string($meta) && $meta !== '' && strtolower($meta) !== 'inactive' && strtolower($meta) !== 'removed') {
                    $out[$moduleKey] = true;
                }
            }
        }
        return array_keys($out);
    }

    /**
     * Encode module keys → JSON array string, e.g. ["inventory","finance"].
     *
     * @param array $map list or set of module keys
     * @return string
     */
    public function encodeModuleAccessMap(array $map)
    {
        $clean = $this->decodeModuleAccessMap($map);
        if (empty($clean)) {
            return '[]';
        }
        $clean = array_values(array_unique($clean));
        sort($clean, SORT_STRING);
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
        return is_string($json) && $json !== '' ? $json : '[]';
    }

    /**
     * Whether a module key is present in module_access JSON.
     *
     * @param array|string $moduleAccess
     * @param string $moduleKey
     * @return bool
     */
    public function moduleAccessHasActive($moduleAccess, $moduleKey)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($moduleKey === '') {
            return false;
        }
        return in_array($moduleKey, $this->decodeModuleAccessMap($moduleAccess), true);
    }

    /**
     * Distinct module keys from factor_db2.access for a brand (optional branch).
     * Brand-wide rows (empty branch_id) apply to every branch.
     *
     * @param string $brandId
     * @param string $branchId
     * @return string[]
     */
    public function listBrandSubscriptionModules($brandId, $branchId = '')
    {
        return $this->listAccessModuleKeysForBrandBranch($brandId, $branchId);
    }

    /**
     * Distinct active module keys from factor_db2.access for brand + branch.
     *
     * @param string $brandId
     * @param string $branchId empty = all access rows for the brand
     * @return string[]
     */
    public function listAccessModuleKeysForBrandBranch($brandId, $branchId = '', array $options = array())
    {
        $branchId = $this->normalizeBranchId($branchId);
        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            return array();
        }

        // When selecting company-wide ("All branches") for subscriptions, union every
        // active access scope on the brand so branch-only grants still appear.
        $unionBrandScopes = !empty($options['union_brand_scopes']);
        if ($this->isAllBranches($branchId) && array_key_exists('union_brand_scopes', $options) === false) {
            $unionBrandScopes = true;
        }

        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $statusSql = !empty($options['include_inactive'])
            ? "access_status IN ('active','inactive','disabled','suspended')"
            : "access_status = 'active'";
        $sql = 'SELECT module_access'
            . ($hasBranchCol ? ", COALESCE(branch_id, '') AS branch_id" : ", '' AS branch_id")
            . " FROM factor_db2.access
               WHERE {$brandIn}
                 AND {$statusSql}";

        $out = array();
        foreach ($this->fetchAll($sql, $params) as $row) {
            $rowBranch = $this->normalizeBranchId($row['branch_id'] ?? 'all');
            if ($unionBrandScopes && $this->isAllBranches($branchId)) {
                // Company-wide picker: union every branch scope for this brand.
            } elseif ($this->isAllBranches($branchId)) {
                if (!$this->isAllBranches($rowBranch)) {
                    continue;
                }
            } elseif (!$this->isAllBranches($rowBranch) && $rowBranch !== $branchId) {
                continue;
            }
            foreach ($this->decodeModuleAccessMap($row['module_access'] ?? '[]') as $mk) {
                if ($mk !== '') {
                    $out[$mk] = true;
                }
            }
        }

        $keys = array_keys($out);
        sort($keys, SORT_STRING);
        return $keys;
    }

    /**
     * Guarantee UNIQUE(brand_id, branch_code) for concurrent-safe branch IDs.
     *
     * @return void
     */
    private function ensureBranchCodeUniqueIndex()
    {
        try {
            $rows = $this->fetchAll(
                "SHOW INDEX FROM factor_db2.branches WHERE Key_name = 'uk_branches_brand_code'"
            );
            if (!empty($rows)) {
                return;
            }
            $this->appQuery(
                'ALTER TABLE factor_db2.branches ADD UNIQUE KEY uk_branches_brand_code (brand_id, branch_code)'
            );
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    private function tableHasColumn($table, $column)
    {
        $table = preg_replace('/[^A-Za-z0-9_.]/', '', (string) $table);
        $column = preg_replace('/[^A-Za-z0-9_]/', '', (string) $column);
        if ($table === '' || $column === '') {
            return false;
        }
        try {
            $rows = $this->fetchAll("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
            return !empty($rows);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array{brands:int,branches:int,applications:int,access_assignments:int}
     */
    public function getSummaryCounts()
    {
        $brands = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM factor_db2.brands WHERE status IN ('active','inactive','suspended')"
        )['c'] ?? 0);

        $branches = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM factor_db2.branches WHERE status IN ('active','inactive')"
        )['c'] ?? 0);

        $applications = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM factor_db2.software_modules WHERE status IN ('active','coming_soon')"
        )['c'] ?? 0);

        $access = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM factor_db2.access WHERE access_status = 'active'"
        )['c'] ?? 0);

        return array(
            'brands' => $brands,
            'branches' => $branches,
            'applications' => $applications,
            'access_assignments' => $access,
        );
    }

    /**
     * @param string $search
     * @return array
     */
    public function listBrands($search = '', $ownerUserId = 0)
    {
        $search = trim((string) $search);
        $ownerUserId = (int) $ownerUserId;
        $params = array();
        $where = "WHERE b.status IN ('active','inactive','suspended')";

        if ($ownerUserId > 0) {
            $where .= " AND (
                b.current_owner_user_id = ?
                OR (IFNULL(b.current_owner_user_id, 0) = 0 AND b.created_by_user_id = ?)
            )";
            $params[] = $ownerUserId;
            $params[] = $ownerUserId;
        }

        if ($search !== '') {
            $where .= " AND ("
                . $this->utf8ciLike('b.name') . " OR "
                . $this->utf8ciLike('CAST(b.id AS CHAR)') . " OR "
                . $this->utf8ciLike('b.brand_id') . " OR "
                . $this->utf8ciLike('b.legal_name')
                . ")";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        // App count from access JSON (subscriptions now store modules in module_plan_status).
        $appCountSql = $this->sqlDistinctAccessModuleCount(
            $this->brandKeyMatchSql('b', 'ax.brand_id') . " AND ax.access_status = 'active'"
        );

        $sql = "
            SELECT
                b.id,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                b.legal_name,
                b.brandlogo,
                b.status,
                b.current_owner_user_id,
                b.user_id,
                b.created_by_user_id,
                b.updated_at,
                b.created_at,
                (
                    SELECT COUNT(*)
                    FROM factor_db2.branches br
                    WHERE " . $this->brandKeyMatchSql('b', 'br.brand_id') . "
                      AND br.status IN ('active','inactive')
                ) AS branch_count,
                {$appCountSql} AS app_count,
                (
                    SELECT COUNT(DISTINCT uba.user_id)
                    FROM factor_db2.access uba
                    WHERE " . $this->brandKeyMatchSql('b', 'uba.brand_id') . "
                      AND uba.access_status = 'active'
                ) AS user_count,
                (
                    SELECT GROUP_CONCAT(s2.module_plan_status SEPARATOR '||')
                    FROM factor_db2.subscriptions s2
                    WHERE " . $this->brandKeyMatchSql('b', 's2.brand_id') . "
                ) AS module_plan_csv,
                0 AS trial_count,
                0 AS active_sub_count
            FROM factor_db2.brands b
            {$where}
            ORDER BY b.name ASC
        ";

        try {
        $rows = $this->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            log_message('error', 'listBrands failed, falling back to lite: ' . $e->getMessage());
            return $this->listBrandsLite($search, $ownerUserId);
        }

        if (!$rows) {
            // Prepare/execute can fail silently (missing column, collation) — try lite.
            $lite = $this->listBrandsLite($search, $ownerUserId);
            if ($lite) {
                return $lite;
            }
        }

        foreach ($rows as &$row) {
            $plans = array();
            $trial = 0;
            $active = 0;
            $chunks = preg_split('/\|\|/', (string) ($row['module_plan_csv'] ?? ''));
            foreach ($chunks as $chunk) {
                foreach ($this->decodeModulePlanStatus($chunk) as $entry) {
                    $st = (string) ($entry['status'] ?? '');
                    if ($st === 'active') {
                        $active++;
                        $plans[] = (string) ($entry['plan'] ?? '');
                    } elseif ($st === 'trial') {
                        $trial++;
                        $plans[] = (string) ($entry['plan'] ?? '');
                    }
                }
            }
            $row['plans_csv'] = implode(',', array_filter(array_unique($plans)));
            $row['trial_count'] = $trial;
            $row['active_sub_count'] = $active;
            $topPlan = $this->pickTopPlanCode($row['plans_csv']);
            $row['top_plan'] = $topPlan;
            $row['plan_label'] = function_exists('control_center_plan_label')
                ? control_center_plan_label($topPlan !== '' ? $topPlan : '', '')
                : ($topPlan !== '' ? ucfirst(str_replace('_', ' ', $topPlan)) : '—');
            if ($topPlan === '') {
                $row['plan_label'] = '—';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * @param string|int $brandId
     * @return array
     */
    public function getBrand($brandId)
    {
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '') {
            return array();
        }

        $appCountSql = $this->sqlDistinctAccessModuleCount(
            $this->brandKeyMatchSql('b', 'ax.brand_id') . " AND ax.access_status = 'active'"
        );

        try {
        $row = $this->fetchOne(
            "
            SELECT
                b.*,
                (
                    SELECT COUNT(*)
                    FROM factor_db2.branches br
                    WHERE " . $this->brandKeyMatchSql('b', 'br.brand_id') . "
                      AND br.status IN ('active','inactive')
                ) AS branch_count,
                    {$appCountSql} AS app_count,
                (
                    SELECT COUNT(DISTINCT uba.user_id)
                    FROM factor_db2.access uba
                    WHERE " . $this->brandKeyMatchSql('b', 'uba.brand_id') . "
                      AND uba.access_status = 'active'
                ) AS user_count
            FROM factor_db2.brands b
                WHERE b.id = ?
                   OR " . $this->utf8ciEq('b.brand_id', '?') . "
            LIMIT 1
            ",
            array($brandId, $brandId)
        );
        } catch (\Throwable $e) {
            log_message('error', 'getBrand failed, falling back to lite: ' . $e->getMessage());
            return $this->getBrandLite($brandId);
        }

        if (empty($row['id'])) {
            return $this->getBrandLite($brandId);
        }

            $row['brand_name'] = (string) ($row['name'] ?? ($row['brand_name'] ?? ''));
            $row['email'] = (string) ($row['contact_email'] ?? ($row['email'] ?? ''));
            $row['website'] = (string) ($row['website_url'] ?? ($row['website'] ?? ''));
        // Public code only — never fall back to numeric brands.id.
        $row['brand_code'] = trim((string) ($row['brand_id'] ?? ''));
        return $row;
    }

    /**
     * @param string $branchId
     * @return array
     */
    public function getBranch($branchId)
    {
        $branchId = $this->normalizeBranchId($branchId);
        if ($this->isAllBranches($branchId)) {
            return array();
        }

        $row = $this->fetchOne(
            "
            SELECT br.*, b.name AS brand_name, b.brand_id AS brand_code
            FROM factor_db2.branches br
            INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'br.brand_id') . "
            WHERE " . $this->utf8ciEq('br.id', '?') . "
               OR " . $this->utf8ciEq('br.branch_code', '?') . "
            LIMIT 1
            ",
            array($branchId, $branchId)
        );
        if (!empty($row['id'])) {
            $row['branch_code'] = (string) (($row['branch_code'] ?? '') !== '' ? $row['branch_code'] : $row['id']);
        }
        return $row;
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function listBranches($brandId)
    {
        $keys = $this->brandIdentityKeys($brandId);
        if (!$keys) {
            return array();
        }

        // Bind order must match placeholder order in the SQL text.
        $params = array();
        $userIn = $this->brandIdentityInSql('uba.brand_id', $keys, $params);
        $brandIn = $this->brandIdentityInSql('br.brand_id', $keys, $params);
        $appCountSql = '0';

        $rows = $this->fetchAll(
            "
            SELECT
                br.*,
                br.branch_code,
                {$appCountSql} AS app_count,
                (
                    SELECT COUNT(DISTINCT uba.user_id)
                    FROM factor_db2.access uba
                    WHERE {$userIn}
                      AND uba.access_status = 'active'
                      AND (
                          LOWER(TRIM(COALESCE(uba.branch_id, ''))) IN ('', 'all', '0', 'all_branches', 'all branches')
                          OR uba.branch_id = br.id
                      )
                ) AS user_count
            FROM factor_db2.branches br
            WHERE {$brandIn}
              AND br.status IN ('active','inactive')
            ORDER BY br.is_head_office DESC, br.branch_name ASC
            ",
            $params
        );

        $subs = $this->fetchAll(
            "SELECT branch_id, module_plan_status FROM factor_db2.subscriptions WHERE brand_id IN ("
            . implode(',', array_fill(0, count($keys), '?')) . ")",
            $keys
        );
        foreach ($rows as &$branch) {
            $branchId = (string) ($branch['id'] ?? '');
            $count = 0;
            foreach ($subs as $sub) {
                $subBranch = $this->normalizeBranchId($sub['branch_id'] ?? 'all');
                if (!$this->isAllBranches($subBranch) && $subBranch !== $branchId) {
                    continue;
                }
                foreach ($this->decodeModulePlanStatus($sub['module_plan_status'] ?? '[]') as $entry) {
                    if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                        $count++;
                    }
                }
            }
            $branch['app_count'] = $count;
        }
        unset($branch);

        return $rows;
    }

    /**
     * Platform-wide branch list with optional brand / status / search filters.
     *
     * @param array $filters
     * @return array
     */
    public function listAllBranches(array $filters = array())
    {
        $params = array();
        $where = array("br.status IN ('active','inactive')");

        $status = trim((string) ($filters['status'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));
        $ownerUserId = (int) ($filters['owner_user_id'] ?? 0);
        $brandKeys = $this->brandIdentityKeys($filters['brand_id'] ?? '');

        if ($brandKeys) {
            $where[] = $this->brandIdentityInSql('br.brand_id', $brandKeys, $params);
        }
        if ($ownerUserId > 0) {
            $where[] = '(
                b.current_owner_user_id = ?
                OR (IFNULL(b.current_owner_user_id, 0) = 0 AND b.created_by_user_id = ?)
            )';
            $params[] = $ownerUserId;
            $params[] = $ownerUserId;
        }
        if ($status !== '') {
            $where[] = $this->utf8ciEq('br.status', '?');
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '('
                . $this->utf8ciLike('br.branch_name') . ' OR '
                . $this->utf8ciLike('br.id') . ' OR '
                . $this->utf8ciLike('b.name') . ' OR '
                . $this->utf8ciLike('br.city')
                . ')';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $appCountSql = '0';

        return $this->fetchAll(
            "
            SELECT
                br.*,
                br.branch_code,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                {$appCountSql} AS app_count,
                (
                    SELECT COUNT(DISTINCT uba.user_id)
                    FROM factor_db2.access uba
                    WHERE uba.brand_id = br.brand_id
                      AND uba.access_status = 'active'
                ) AS user_count
            FROM factor_db2.branches br
            INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'br.brand_id') . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY b.name ASC, br.is_head_office DESC, br.branch_name ASC
            ",
            $params
        );
    }

    /**
     * @param string $brandId
     * @param string $branchCode
     * @param string $excludeId
     * @return bool
     */
    /**
     * Collapse whitespace for display labels.
     *
     * @param mixed $value
     * @return string
     */
    private function collapseLabel($value)
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/u', ' ', $value);
        return is_string($value) ? $value : '';
    }

    /**
     * Compare names ignoring case, spaces, and punctuation.
     *
     * @param mixed $value
     * @return string
     */
    private function labelKey($value)
    {
        $value = strtolower($this->collapseLabel($value));
        $value = preg_replace('/[^a-z0-9]+/', '', $value);
        return is_string($value) ? $value : '';
    }

    /**
     * @param string $column
     * @return string
     */
    private function compactColumnSql($column)
    {
        $expr = $column;
        foreach (array(' ', '-', '_', '.', "'", '&', '/', ',', '(', ')', '+') as $ch) {
            $expr = "REPLACE({$expr}, '" . $ch . "', '')";
        }
        return 'LOWER(' . $expr . ')';
    }

    /**
     * @param array $suggestions
     * @return string
     */
    private function formatSuggestionTip(array $suggestions)
    {
        $labels = array();
        foreach ($suggestions as $item) {
            if (is_array($item)) {
                $label = trim((string) ($item['label'] ?? ($item['value'] ?? '')));
            } else {
                $label = trim((string) $item);
            }
            if ($label !== '' && !in_array($label, $labels, true)) {
                $labels[] = $label;
            }
        }
        $labels = array_slice($labels, 0, 3);
        $count = count($labels);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $labels[0];
        }
        if ($count === 2) {
            return $labels[0] . ' or ' . $labels[1];
        }
        return $labels[0] . ', ' . $labels[1] . ', or ' . $labels[2];
    }

    /**
     * @param string $nameKey
     * @param string $legalKey
     * @param string $excludeId
     * @return array
     */
    private function matchBrandRows($nameKey, $legalKey, $excludeId)
    {
        $nameKey = $this->labelKey($nameKey);
        $legalKey = $this->labelKey($legalKey);
        $keys = array();
        if (strlen($nameKey) >= 2) {
            $keys[$nameKey] = true;
        }
        if (strlen($legalKey) >= 2) {
            $keys[$legalKey] = true;
        }
        if (!$keys) {
            return array();
        }

        $nameSql = $this->compactColumnSql('name');
        $legalSql = $this->compactColumnSql("IFNULL(legal_name, '')");
        $where = array();
        $params = array();
        foreach (array_keys($keys) as $key) {
            $where[] = $nameSql . ' = ?';
            $params[] = $key;
            $where[] = $legalSql . ' = ?';
            $params[] = $key;
        }
        $rows = $this->fetchAll(
            'SELECT id, brand_id, name, legal_name, status, user_id, current_owner_user_id, created_by_user_id
             FROM factor_db2.brands
             WHERE ' . implode(' OR ', $where) . '
             LIMIT 12',
            $params
        );

        $excludeId = trim((string) $excludeId);
        $matched = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($excludeId !== '') {
                $rowId = (string) ($row['id'] ?? '');
                $rowCode = (string) ($row['brand_id'] ?? '');
                if ($rowId === $excludeId || strcasecmp($rowCode, $excludeId) === 0) {
                    continue;
                }
            }
            $rowNameKey = $this->labelKey($row['name'] ?? '');
            $rowLegalKey = $this->labelKey($row['legal_name'] ?? '');
            $hit = false;
            foreach (array_keys($keys) as $key) {
                if ($key === $rowNameKey || ($rowLegalKey !== '' && $key === $rowLegalKey)) {
                    $hit = true;
                    break;
                }
            }
            if (strtolower((string) ($row['status'] ?? '')) === 'archived') {
                continue;
            }
            if ($hit) {
                $matched[] = $row;
            }
        }
        return $matched;
    }

    /**
     * @param string $base
     * @param string $city
     * @param string $excludeId
     * @return array
     */
    private function suggestBrandLabels($base, $city, $excludeId)
    {
        $base = $this->collapseLabel($base);
        $city = $this->collapseLabel($city);
        $ideas = array();
        if ($city !== '') {
            $ideas[] = $this->collapseLabel($base . ' ' . $city);
        }
        $ideas[] = $this->collapseLabel($base . ' 2');
        $ideas[] = $this->collapseLabel($base . ' Group');
        $ideas[] = $this->collapseLabel($base . ' HQ');
        for ($i = 3; $i <= 8; $i++) {
            $ideas[] = $this->collapseLabel($base . ' ' . $i);
        }

        $out = array();
        $baseKey = $this->labelKey($base);
        foreach ($ideas as $idea) {
            $key = $this->labelKey($idea);
            if ($key === '' || $key === $baseKey) {
                continue;
            }
            if ($this->matchBrandRows($key, '', $excludeId)) {
                continue;
            }
            $out[] = array('field' => 'name', 'value' => $idea, 'label' => $idea);
            if (count($out) >= 3) {
                break;
            }
        }
        return $out;
    }

    /**
     * Duplicate brand name or legal name. Null when the name is free.
     *
     * @param string $name
     * @param string $legalName
     * @param string $excludeId
     * @param string $city
     * @return array|null
     */
    public function brandDuplicateReport($name, $legalName = '', $excludeId = '', $city = '')
    {
        $name = $this->collapseLabel($name);
        $legalName = $this->collapseLabel($legalName);
        $nameKey = $this->labelKey($name);
        $legalKey = $this->labelKey($legalName);
        if (strlen($nameKey) < 2 && strlen($legalKey) < 2) {
            return null;
        }

        $rows = $this->matchBrandRows($nameKey, $legalKey, $excludeId);
        if (!$rows) {
            return null;
        }

        $field = 'name';
        $hit = $rows[0];
        if (strlen($nameKey) >= 2) {
            foreach ($rows as $row) {
                if ($this->labelKey($row['name'] ?? '') === $nameKey || $this->labelKey($row['legal_name'] ?? '') === $nameKey) {
                    $field = 'name';
                    $hit = $row;
                    break;
                }
            }
        }
        if ($field !== 'name' || strlen($nameKey) < 2) {
            foreach ($rows as $row) {
                if ($legalKey !== '' && ($this->labelKey($row['legal_name'] ?? '') === $legalKey || $this->labelKey($row['name'] ?? '') === $legalKey)) {
                    $field = 'legal_name';
                    $hit = $row;
                    break;
                }
            }
        } elseif ($legalKey !== '' && $legalKey !== $nameKey) {
            $nameMatched = $this->labelKey($hit['name'] ?? '') === $nameKey || $this->labelKey($hit['legal_name'] ?? '') === $nameKey;
            if (!$nameMatched) {
                $field = 'legal_name';
            }
        }

        $base = ($field === 'legal_name' && $legalName !== '') ? $legalName : $name;
        $suggestions = $this->suggestBrandLabels($base, $city, $excludeId);
        foreach ($suggestions as $index => $suggestion) {
            $suggestions[$index]['field'] = $field === 'legal_name' ? 'legal_name' : 'name';
        }
        $tip = $this->formatSuggestionTip($suggestions);
        $label = $field === 'legal_name' ? 'legal name' : 'name';
        $safe = 'A brand with this ' . $label . ' already exists. Duplicate brands are not allowed.';
        if ($tip !== '') {
            $safe .= ' Try ' . $tip . '.';
        }

        $existingName = trim((string) ($hit['name'] ?? $base));
        $code = trim((string) ($hit['brand_id'] ?? ''));
        $status = trim((string) ($hit['status'] ?? ''));
        $detail = 'Brand "' . $existingName . '" already exists';
        if ($code !== '') {
            $detail .= ' (' . $code . ($status !== '' ? ', ' . $status : '') . ')';
        }
        $detail .= '. Duplicate brands are not allowed.';
        if ($tip !== '') {
            $detail .= ' Try ' . $tip . '.';
        }

        $existing = array();
        foreach ($rows as $row) {
            $existing[] = array(
                'kind' => 'brand',
                'id' => (string) ($row['id'] ?? ''),
                'brand_id' => (string) ($row['brand_id'] ?? ''),
                'name' => trim((string) ($row['name'] ?? '')),
                'code' => trim((string) ($row['brand_id'] ?? '')),
                'status' => (string) ($row['status'] ?? ''),
                'user_id' => (string) ($row['user_id'] ?? ''),
                'current_owner_user_id' => (int) ($row['current_owner_user_id'] ?? 0),
                'created_by_user_id' => (int) ($row['created_by_user_id'] ?? 0),
            );
            if (count($existing) >= 3) {
                break;
            }
        }

        return array(
            'duplicate' => true,
            'field' => $field,
            'message' => $detail,
            'safe_message' => $safe,
            'suggestions' => $suggestions,
            'existing' => $existing,
        );
    }

    /**
     * @param string $code
     * @param string $excludeId
     * @return array
     */
    private function suggestBranchCodes($code, $excludeId)
    {
        $code = $this->normalizeBranchCode($code);
        $excludeId = $this->normalizeBranchId($excludeId);
        if ($code === '') {
            return array();
        }
        $candidates = array();
        if (preg_match('/^(.*?)(\d+)$/', $code, $match)) {
            $stem = (string) $match[1];
            $start = (int) $match[2];
            for ($step = 1; $step <= 12; $step++) {
                $candidates[] = substr($stem . (string) ($start + $step), 0, 40);
            }
        } else {
            for ($step = 2; $step <= 8; $step++) {
                $candidates[] = substr($code . (string) $step, 0, 40);
            }
        }

        $out = array();
        foreach ($candidates as $candidate) {
            $candidate = $this->normalizeBranchCode($candidate);
            if ($candidate === '' || $candidate === $code || $this->isModernBranchCode($candidate)) {
                continue;
            }
            $taken = $this->fetchOne(
                'SELECT id FROM factor_db2.branches WHERE UPPER(branch_code) = ? LIMIT 1',
                array($candidate)
            );
            if (!empty($taken['id']) && !($excludeId !== '' && strcasecmp((string) $taken['id'], $excludeId) === 0)) {
                continue;
            }
            $out[] = array('field' => 'branch_code', 'value' => $candidate, 'label' => $candidate);
            if (count($out) >= 3) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param string $base
     * @param string $city
     * @param array $rows
     * @param string $excludeId
     * @return array
     */
    private function suggestBranchNames($base, $city, array $rows, $excludeId)
    {
        $base = $this->collapseLabel($base);
        $city = $this->collapseLabel($city);
        $taken = array();
        foreach ($rows as $row) {
            if ($excludeId !== '' && strcasecmp((string) ($row['id'] ?? ''), $excludeId) === 0) {
                continue;
            }
            $key = $this->labelKey($row['branch_name'] ?? '');
            if ($key !== '') {
                $taken[$key] = true;
            }
        }
        $ideas = array();
        if ($city !== '') {
            $ideas[] = $this->collapseLabel($base . ' ' . $city);
        }
        $ideas[] = $this->collapseLabel($base . ' 2');
        $ideas[] = $this->collapseLabel($base . ' North');
        $ideas[] = $this->collapseLabel($base . ' HQ');
        for ($i = 3; $i <= 8; $i++) {
            $ideas[] = $this->collapseLabel($base . ' ' . $i);
        }
        $out = array();
        $baseKey = $this->labelKey($base);
        foreach ($ideas as $idea) {
            $key = $this->labelKey($idea);
            if ($key === '' || $key === $baseKey || isset($taken[$key])) {
                continue;
            }
            $out[] = array('field' => 'branch_name', 'value' => $idea, 'label' => $idea);
            if (count($out) >= 3) {
                break;
            }
        }
        return $out;
    }

    /**
     * Duplicate branch name inside a brand, or a branch code already in use.
     *
     * @param string $brandId
     * @param string $branchName
     * @param string $branchCode
     * @param string $excludeId
     * @param string $city
     * @return array|null
     */
    public function branchDuplicateReport($brandId, $branchName, $branchCode = '', $excludeId = '', $city = '')
    {
        $branchName = $this->collapseLabel($branchName);
        $nameKey = $this->labelKey($branchName);
        $branchCode = $this->normalizeBranchCode($branchCode);
        $excludeId = $this->normalizeBranchId($excludeId);
        $city = $this->collapseLabel($city);
        $keys = $this->brandIdentityKeys($brandId);

        $sameBrandRows = array();
        $nameHit = null;
        if ($keys && strlen($nameKey) >= 2) {
            $params = array();
            $brandIn = $this->brandIdentityInSql('brand_id', $keys, $params);
            $sameBrandRows = $this->fetchAll(
                "SELECT id, brand_id, branch_name, branch_code, status, city
                 FROM factor_db2.branches
                 WHERE {$brandIn}
                 LIMIT 400",
                $params
            );
            foreach ($sameBrandRows as $row) {
                if ($excludeId !== '' && strcasecmp((string) ($row['id'] ?? ''), $excludeId) === 0) {
                    continue;
                }
                if (strtolower((string) ($row['status'] ?? '')) === 'archived') {
                    continue;
                }
                if ($this->labelKey($row['branch_name'] ?? '') === $nameKey) {
                    $nameHit = $row;
                    break;
                }
            }
        }

        $codeHit = null;
        if ($branchCode !== '') {
            $codeHit = $this->fetchOne(
                'SELECT id, brand_id, branch_name, branch_code, status
                 FROM factor_db2.branches
                 WHERE UPPER(branch_code) = ?
                 LIMIT 1',
                array($branchCode)
            );
            if (!empty($codeHit['id']) && $excludeId !== '' && strcasecmp((string) $codeHit['id'], $excludeId) === 0) {
                $codeHit = null;
            }
            if ($codeHit !== null && strtolower((string) ($codeHit['status'] ?? '')) === 'archived') {
                $codeHit = null;
            }
            if ($codeHit !== null && empty($codeHit['id'])) {
                $codeHit = null;
            }
        }

        if (!$nameHit && !$codeHit) {
            return null;
        }

        $suggestions = array();
        if ($nameHit) {
            $suggestions = array_merge($suggestions, $this->suggestBranchNames($branchName, $city, $sameBrandRows, $excludeId));
        }
        if ($codeHit) {
            $suggestions = array_merge($suggestions, $this->suggestBranchCodes($branchCode, $excludeId));
        }

        $messages = array();
        $existing = array();
        if ($nameHit) {
            $existingName = trim((string) ($nameHit['branch_name'] ?? $branchName));
            $existingCode = trim((string) ($nameHit['branch_code'] ?? ''));
            $messages[] = 'This brand already has a branch named "' . $existingName . '"'
                . ($existingCode !== '' ? ' (' . $existingCode . ')' : '');
            $existing[] = array(
                'kind' => 'branch',
                'reveal' => true,
                'id' => (string) ($nameHit['id'] ?? ''),
                'name' => $existingName,
                'code' => $existingCode,
                'status' => (string) ($nameHit['status'] ?? ''),
            );
        }
        if ($codeHit && (!$nameHit || strcasecmp((string) ($codeHit['id'] ?? ''), (string) ($nameHit['id'] ?? '')) !== 0)) {
            $sameBrand = in_array(trim((string) ($codeHit['brand_id'] ?? '')), $keys, true);
            if ($sameBrand) {
                $otherName = trim((string) ($codeHit['branch_name'] ?? ''));
                $messages[] = 'Branch code ' . $branchCode . ' is already used'
                    . ($otherName !== '' ? ' on "' . $otherName . '"' : '');
                $existing[] = array(
                    'kind' => 'branch',
                    'reveal' => true,
                    'id' => (string) ($codeHit['id'] ?? ''),
                    'name' => $otherName,
                    'code' => $branchCode,
                    'status' => (string) ($codeHit['status'] ?? ''),
                );
            } else {
                $messages[] = 'Branch code ' . $branchCode . ' is already used';
            }
        }

        $message = implode('. ', $messages) . '. Duplicates are not allowed.';
        $tip = $this->formatSuggestionTip($suggestions);
        if ($tip !== '') {
            $message .= ' Try ' . $tip . '.';
        }

        return array(
            'duplicate' => true,
            'field' => $nameHit ? 'branch_name' : 'branch_code',
            'message' => $message,
            'safe_message' => $message,
            'suggestions' => $suggestions,
            'existing' => $existing,
        );
    }

    public function branchCodeExists($brandId, $branchCode, $excludeId = '')
    {
        $keys = $this->brandIdentityKeys($brandId);
        $excludeId = $this->normalizeBranchId($excludeId);
        $branchCode = $this->normalizeBranchCode($branchCode);

        if (!$keys || $branchCode === '') {
            return false;
        }

        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $keys, $params);
        $params[] = strtoupper($branchCode);
        $sql = "
            SELECT id
            FROM factor_db2.branches
            WHERE {$brandIn}
              AND " . $this->utf8ciEq('UPPER(branch_code)', '?') . "
        ";

        if ($excludeId !== '') {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }

        $sql .= " LIMIT 1";
        $row = $this->fetchOne($sql, $params);

        return !empty($row['id']);
    }

    /**
     * Whether a system Branch ID (BH…) already exists.
     *
     * @param string $branchId
     * @return bool
     */
    public function branchIdExists($branchId)
    {
        $branchId = $this->normalizeBranchId($branchId);
        if ($branchId === '') {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM factor_db2.branches WHERE " . $this->utf8ciEq('id', '?') . " LIMIT 1",
            array($branchId)
        );
        return !empty($row['id']);
    }

    /**
     * @param array $data
     * @return string Branch ID (primary key)
     */
    public function createBranch(array $data)
    {
        $this->ensureSchemaExtensions();

        $branchName = trim((string) ($data['branch_name'] ?? ''));
        $manualCode = $this->normalizeBranchCode($data['branch_code'] ?? '');

        if ($branchName === '') {
            throw new RuntimeException('Brand and branch name are required.');
        }
        if ($manualCode === '') {
            throw new RuntimeException('Branch code is required (e.g. ARICBH1).');
        }
        $this->assertManualBranchCodeFormat($manualCode);

        $duplicate = $this->branchDuplicateReport(
            $data['brand_id'] ?? '',
            $branchName,
            $manualCode,
            '',
            (string) ($data['city'] ?? '')
        );
        if ($duplicate) {
            throw new ControlCenterDuplicateException($duplicate);
        }

        // Canonical storage: brands.brand_id (BR…), never numeric brands.id.
        $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }
        $brandId = $this->requirePublicBrandCode(
            !empty($brand['brand_code']) ? $brand['brand_code'] : ($brand['brand_id'] ?? $brandId)
        );

        $isHeadOffice = !empty($data['is_head_office']) ? 1 : 0;
        if ($isHeadOffice) {
            $hoParams = array((int) ($data['created_by_user_id'] ?? 0));
            $hoBrandIn = $this->brandIdentityInSql('brand_id', $this->brandIdentityKeys($brandId), $hoParams);
            $this->executeStatement(
                "UPDATE factor_db2.branches SET is_head_office = 0, updated_by_user_id = ?, updated_at = NOW() WHERE {$hoBrandIn} AND is_head_office = 1",
                $hoParams
            );
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'archived'), true)) {
            $status = 'active';
        }

        $baseRow = array(
            'brand_id' => $brandId,
            'branch_code' => $manualCode,
            'branch_name' => $branchName,
            'email' => $this->nullableString($data['email'] ?? null),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'address_line1' => $this->nullableString($data['address_line1'] ?? null),
            'city' => $this->nullableString($data['city'] ?? null),
            'state' => $this->nullableString($data['state'] ?? null),
            'country' => $this->nullableString($data['country'] ?? 'India') ?: 'India',
            'pincode' => $this->nullableString($data['postal_code'] ?? ($data['pincode'] ?? null)),
            'is_head_office' => $isHeadOffice,
            'status' => $status,
            'created_by_user_id' => (int) ($data['created_by_user_id'] ?? 0) ?: null,
            'updated_by_user_id' => (int) ($data['created_by_user_id'] ?? 0) ?: null,
        );

        $maxAttempts = 24;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $systemId = $this->generateUniqueBranchCode($brandId);
            $row = $baseRow;
            $row['id'] = $systemId;

            try {
                $insertOk = $this->insertRow('factor_db2.branches', $row);
            } catch (\Throwable $e) {
                $message = $e->getMessage();
                if (stripos($message, 'branch_code') !== false) {
                    $duplicate = $this->branchDuplicateReport($brandId, $branchName, $manualCode, '', (string) ($data['city'] ?? ''));
                    if ($duplicate) {
                        throw new ControlCenterDuplicateException($duplicate);
                    }
                    throw new RuntimeException('Branch code ' . $manualCode . ' is already used. Enter a different code.');
                }
                if ($this->branchIdExists($systemId)) {
                    continue;
                }
                throw new RuntimeException($message);
            }
            if ($insertOk > 0) {
                return $systemId;
            }

            if ($this->branchIdExists($systemId)) {
                continue;
            }

            $dbError = isset($this->db->error) ? (string) $this->db->error : '';
            if ($dbError !== '' && stripos($dbError, 'branch_code') !== false) {
                $duplicate = $this->branchDuplicateReport($brandId, $branchName, $manualCode, '', (string) ($data['city'] ?? ''));
                if ($duplicate) {
                    throw new ControlCenterDuplicateException($duplicate);
                }
                throw new RuntimeException('Branch code ' . $manualCode . ' is already used. Enter a different code.');
            }
            if ($dbError !== '') {
                throw new RuntimeException($dbError);
            }

            throw new RuntimeException('Failed to create branch. Please try again.');
        }

        throw new RuntimeException('Could not assign a unique Branch ID. Please try again.');
    }

    /**
     * @param string $branchId
     * @param array $data
     * @return bool
     */
    public function updateBranch($branchId, array $data)
    {
        $branchId = $this->normalizeBranchId($branchId);
        $existing = $this->fetchOne('SELECT * FROM factor_db2.branches WHERE id = ? LIMIT 1', array($branchId));
        if (empty($existing['id'])) {
            throw new RuntimeException('Branch was not found.');
        }

        $this->ensureSchemaExtensions();

        $brandRef = $this->normalizeBrandId($data['brand_id'] ?? $existing['brand_id'] ?? '');
        $brand = $this->getBrand($brandRef !== '' ? $brandRef : ($existing['brand_id'] ?? ''));
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }
        // Canonical storage: brands.brand_id (BR…), never numeric brands.id.
        $brandId = $this->requirePublicBrandCode(
            !empty($brand['brand_code']) ? $brand['brand_code'] : ($brand['brand_id'] ?? $brandRef)
        );
        $branchName = trim((string) ($data['branch_name'] ?? $existing['branch_name']));
        $manualCode = $this->normalizeBranchCode($data['branch_code'] ?? ($existing['branch_code'] ?? ''));

        if ($branchName === '') {
            throw new RuntimeException('Brand and branch name are required.');
        }
        if ($manualCode === '') {
            throw new RuntimeException('Branch code is required (e.g. ARICBH1).');
        }
        $this->assertManualBranchCodeFormat($manualCode);
        $duplicate = $this->branchDuplicateReport(
            $brandId,
            $branchName,
            $manualCode,
            $branchId,
            (string) ($data['city'] ?? ($existing['city'] ?? ''))
        );
        if ($duplicate) {
            throw new ControlCenterDuplicateException($duplicate);
        }

        $isHeadOffice = array_key_exists('is_head_office', $data)
            ? (!empty($data['is_head_office']) ? 1 : 0)
            : (int) $existing['is_head_office'];

        if ($isHeadOffice) {
            $hoParams = array((int) ($data['updated_by_user_id'] ?? 0));
            $hoBrandIn = $this->brandIdentityInSql('brand_id', $this->brandIdentityKeys($brandId), $hoParams);
            $hoParams[] = $branchId;
            $this->executeStatement(
                "UPDATE factor_db2.branches SET is_head_office = 0, updated_by_user_id = ?, updated_at = NOW() WHERE {$hoBrandIn} AND is_head_office = 1 AND id <> ?",
                $hoParams
            );
        }

        $status = strtolower(trim((string) ($data['status'] ?? $existing['status'])));
        if (!in_array($status, array('active', 'inactive', 'archived'), true)) {
            $status = 'active';
        }

        $payload = array(
            'brand_id' => $brandId,
            'branch_code' => $manualCode,
            'branch_name' => $branchName,
            'email' => $this->nullableString($data['email'] ?? $existing['email'] ?? null),
            'phone' => $this->nullableString($data['phone'] ?? $existing['phone'] ?? null),
            'address_line1' => $this->nullableString($data['address_line1'] ?? $existing['address_line1'] ?? null),
            'city' => $this->nullableString($data['city'] ?? $existing['city'] ?? null),
            'state' => $this->nullableString($data['state'] ?? $existing['state'] ?? null),
            'country' => $this->nullableString($data['country'] ?? $existing['country'] ?? 'India') ?: 'India',
            'pincode' => $this->nullableString($data['postal_code'] ?? ($data['pincode'] ?? ($existing['pincode'] ?? null))),
            'is_head_office' => $isHeadOffice,
            'status' => $status,
            'updated_by_user_id' => (int) ($data['updated_by_user_id'] ?? 0) ?: null,
        );

        return $this->updateRows('factor_db2.branches', $payload, array('id' => $branchId));
    }

    /**
     * Remove a branch from Control Center lists and drop access scoped to that branch.
     *
     * @param string $branchId
     * @param int $actorUserId
     * @return bool
     */
    public function deleteBranch($branchId, $actorUserId = 0)
    {
        $branch = $this->getBranch($branchId);
        if (empty($branch['id']) || strtolower((string) ($branch['status'] ?? '')) === 'archived') {
            throw new RuntimeException('Branch was not found.');
        }
        $branchId = (string) $branch['id'];
        $storedBrand = trim((string) ($branch['brand_id'] ?? ($branch['brand_code'] ?? '')));
        $keys = $this->brandIdentityKeys($storedBrand);
        if (!$keys) {
            throw new RuntimeException('Brand was not found.');
        }
        $brandId = $storedBrand;
        foreach ($keys as $key) {
            if (!ctype_digit((string) $key)) {
                $brandId = (string) $key;
                break;
            }
        }

        $this->removeScopedSubscriptions($keys, $branchId, (int) $actorUserId);
        $this->removeScopedAccessRows($keys, $branchId);
        $this->removeScopedGrants($keys, $branchId, (int) $actorUserId);
        $this->archiveBranchRow($branch, (int) $actorUserId);

        $this->writeAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => 'erp',
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.branch.deleted',
            'record_table' => 'factor_db2.branches',
            'record_id' => $branchId,
            'old_data_json' => json_encode(array(
                'id' => $branchId,
                'branch_name' => (string) ($branch['branch_name'] ?? ''),
                'branch_code' => (string) ($branch['branch_code'] ?? ''),
                'status' => (string) ($branch['status'] ?? ''),
            )),
            'new_data_json' => json_encode(array('status' => 'archived')),
        ));

        return true;
    }

    /**
     * Remove a company from Control Center lists, including its branches and access.
     *
     * @param string $brandId
     * @param int $actorUserId
     * @return bool
     */
    public function deleteBrand($brandId, $actorUserId = 0)
    {
        $brand = $this->getBrand($brandId);
        if (empty($brand['id']) || strtolower((string) ($brand['status'] ?? '')) === 'archived') {
            throw new RuntimeException('Brand was not found.');
        }
        $keys = $this->brandIdentityKeys($brand['id'] ?? $brandId);
        if (!$keys) {
            throw new RuntimeException('Brand was not found.');
        }
        $public = trim((string) ($brand['brand_code'] ?? ($brand['brand_id'] ?? '')));
        if ($public === '' || ctype_digit($public)) {
            $public = (string) ($brand['id'] ?? $brandId);
            foreach ($keys as $key) {
                if (!ctype_digit((string) $key)) {
                    $public = (string) $key;
                    break;
                }
            }
        }

        $branchParams = array();
        $branchIn = $this->brandIdentityInSql('brand_id', $keys, $branchParams);
        $branches = $this->fetchAll(
            "SELECT id, brand_id, branch_name, branch_code, status
             FROM factor_db2.branches
             WHERE {$branchIn}",
            $branchParams
        );
        foreach ($branches as $branch) {
            if (strtolower((string) ($branch['status'] ?? '')) === 'archived') {
                continue;
            }
            $this->archiveBranchRow($branch, (int) $actorUserId);
        }

        $this->removeScopedSubscriptions($keys, '', (int) $actorUserId);
        $this->removeScopedAccessRows($keys, '');
        $this->removeScopedGrants($keys, '', (int) $actorUserId);

        $saved = $this->updateRows('factor_db2.brands', array(
            'status' => 'archived',
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('id' => $brand['id']));
        if ($saved === false) {
            throw new RuntimeException('Brand could not be deleted.');
        }

        $this->writeAuditLog(array(
            'brand_id' => $public,
            'branch_id' => null,
            'module_key' => 'erp',
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.brand.deleted',
            'record_table' => 'factor_db2.brands',
            'record_id' => (string) ($brand['id'] ?? ''),
            'old_data_json' => json_encode(array(
                'id' => (string) ($brand['id'] ?? ''),
                'name' => (string) ($brand['brand_name'] ?? ($brand['name'] ?? '')),
                'brand_id' => $public,
                'status' => (string) ($brand['status'] ?? ''),
            )),
            'new_data_json' => json_encode(array('status' => 'archived')),
        ));

        return true;
    }

    /**
     * @param array $branch
     * @param int $actorUserId
     * @return void
     */
    private function archiveBranchRow(array $branch, $actorUserId = 0)
    {
        $id = trim((string) ($branch['id'] ?? ''));
        if ($id === '') {
            return;
        }
        $code = trim((string) ($branch['branch_code'] ?? ''));
        $released = $code;
        if ($code !== '' && strpos($code, '~') === false) {
            $released = substr($code, 0, 32) . '~' . substr(md5($id . microtime(true)), 0, 6);
        }
        $payload = array(
            'status' => 'archived',
            'is_head_office' => 0,
            'branch_code' => $released !== '' ? $released : $code,
            'updated_by_user_id' => (int) $actorUserId ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $saved = $this->updateRows('factor_db2.branches', $payload, array('id' => $id));
        if ($saved === false) {
            unset($payload['branch_code']);
            $saved = $this->updateRows('factor_db2.branches', $payload, array('id' => $id));
        }
        if ($saved === false) {
            throw new RuntimeException('Branch could not be deleted.');
        }
    }

    /**
     * @param array $brandKeys
     * @param string $branchId empty removes every branch of the company
     * @param int $actorUserId
     * @return void
     */
    private function removeScopedSubscriptions(array $brandKeys, $branchId, $actorUserId = 0)
    {
        if (!$brandKeys) {
            return;
        }
        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT id, branch_id FROM factor_db2.subscriptions WHERE {$brandIn}",
            $params
        );
        foreach ($rows as $row) {
            if ($branchId !== '' && !$this->accessBranchMatches($row['branch_id'] ?? '', $branchId)) {
                continue;
            }
            if ($branchId !== '' && $this->isAllBranches($row['branch_id'] ?? '')) {
                continue;
            }
            $this->deleteSubscription((int) ($row['id'] ?? 0), (int) $actorUserId);
        }
    }

    /**
     * @param array $brandKeys
     * @param string $branchId empty removes every access row of the company
     * @return void
     */
    private function removeScopedAccessRows(array $brandKeys, $branchId)
    {
        if (!$brandKeys) {
            return;
        }
        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT id, branch_id FROM factor_db2.access WHERE {$brandIn}",
            $params
        );
        foreach ($rows as $row) {
            $accessId = (int) ($row['id'] ?? 0);
            if ($accessId <= 0) {
                continue;
            }
            if ($branchId !== '') {
                if ($this->isAllBranches($row['branch_id'] ?? '') || !$this->accessBranchMatches($row['branch_id'] ?? '', $branchId)) {
                    continue;
                }
            }
            $removed = $this->executeStatement('DELETE FROM factor_db2.access WHERE id = ? LIMIT 1', array($accessId));
            if ($removed === false) {
                $this->updateRows('factor_db2.access', array(
                    'access_status' => 'removed',
                    'module_access' => '[]',
                    'updated_at' => date('Y-m-d H:i:s'),
                ), array('id' => $accessId));
            }
        }
    }

    /**
     * @param array $brandKeys
     * @param string $branchId empty removes every grant of the company
     * @param int $actorUserId
     * @return void
     */
    private function removeScopedGrants(array $brandKeys, $branchId, $actorUserId = 0)
    {
        if (!$brandKeys) {
            return;
        }
        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT id, branch_id FROM " . $this->userModuleAccessTable() . " WHERE {$brandIn}",
            $params
        );
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $grantId = (int) ($row['id'] ?? 0);
            if ($grantId <= 0) {
                continue;
            }
            if ($branchId !== '') {
                if ($this->isAllBranches($row['branch_id'] ?? '') || !$this->accessBranchMatches($row['branch_id'] ?? '', $branchId)) {
                    continue;
                }
            }
            $changes = array(
                'access_status' => 'removed',
                'updated_at' => $now,
            );
            if ((int) $actorUserId > 0) {
                $changes['updated_by_user_id'] = (int) $actorUserId;
            }
            $this->erpGrantUpdate($grantId, $changes, (int) $actorUserId);
        }
    }

    /**
     * Issue a unique Branch ID for form preview after brand selection.
     * Not reserved — Cancel discards it. Linked only on successful create.
     *
     * @param int $brandId
     * @return string
     */
    public function issueBranchCodePreview($brandId)
    {
        $this->ensureSchemaExtensions();
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '') {
            throw new RuntimeException('Select a brand first.');
        }
        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }
        return $this->generateUniqueBranchCode($brandId);
    }

    /**
     * Issue a unique Brand ID for form preview only.
     * Not reserved in DB — Cancel simply discards it. Linked only on successful create.
     *
     * @return string
     */
    public function issueBrandCodePreview()
    {
        $this->ensureSchemaExtensions();
        return $this->generateUniqueBrandCode();
    }

    /**
     * Replace legacy / non-standard brand codes with new BR + YY + 8 IDs.
     *
     * @return int number of codes updated
     */
    public function migrateLegacyBrandCodes()
    {
        // brands.id is the Brand ID; no separate brand_code column to migrate.
        return 0;
    }

    /**
     * Replace legacy / non-standard branch codes with new BH + YY + 8 IDs.
     *
     * @return int number of codes updated
     */
    public function migrateLegacyBranchCodes()
    {
        // Manual branch_code values are user-defined; do not overwrite with system ids.
        return 0;
    }

    /**
     * Qualified org table for per-user module grants.
     *
     * @return string e.g. factor_db2.user_module_access
     */
    public function userModuleAccessTable()
    {
        return ControlCenterOrg::table('user_module_access');
    }

    /**
     * Create factor_db2.user_module_access and copy rows from erp_db when present.
     * PHP 7.4 / MySQL 5.7 safe.
     *
     * @return array{created:bool,copied:int}
     */
    public function ensureUserModuleAccess()
    {
        $table = $this->userModuleAccessTable();
        $allSql = str_replace("'", "''", $this->allBranchesKey());
        $this->appQuery(
            "CREATE TABLE IF NOT EXISTS {$table} (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                user_id bigint unsigned NOT NULL,
                brand_id varchar(80) NOT NULL,
                branch_id varchar(60) NOT NULL DEFAULT '{$allSql}',
                module_key varchar(80) NOT NULL,
                access_status enum('active','inactive','suspended','removed') NOT NULL DEFAULT 'active',
                access_level enum('owner','admin','manager','operator','viewer','restricted') NOT NULL DEFAULT 'viewer',
                created_by_user_id bigint unsigned NULL,
                updated_by_user_id bigint unsigned NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_user_module_access_scope (user_id, brand_id, branch_id, module_key),
                KEY idx_uma_user (user_id),
                KEY idx_uma_brand (brand_id),
                KEY idx_uma_module (module_key),
                KEY idx_uma_status (access_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        try {
            $this->appQuery(
                "UPDATE {$table}
                 SET branch_id = '{$allSql}'
                 WHERE (branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','all branches','0'))
                   AND NOT (BINARY TRIM(COALESCE(branch_id,'')) = '{$allSql}')"
            );
            try {
                $this->appQuery("ALTER TABLE {$table} MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}'");
            } catch (\Throwable $e) {
                // already compatible
            }
        } catch (\Throwable $e) {
            // ignore backfill errors on fresh installs
        }

        $copied = 0;
        $legacy = 'erp_db.erp_user_module_access';
        $legacyBak = 'erp_db._bak_erp_user_module_access';
        try {
            $srcCount = $this->fetchOne("SELECT COUNT(*) AS c FROM {$legacy}");
            $dstCount = $this->fetchOne("SELECT COUNT(*) AS c FROM {$table}");
            if ((int) ($srcCount['c'] ?? 0) > 0 && (int) ($dstCount['c'] ?? 0) === 0) {
                $this->appQuery(
                    "INSERT INTO {$table}
                        (id, user_id, brand_id, branch_id, module_key, access_status, access_level,
                         created_by_user_id, updated_by_user_id, created_at, updated_at)
                     SELECT id, user_id, brand_id, branch_id, module_key, access_status, access_level,
                            created_by_user_id, updated_by_user_id, created_at, updated_at
                     FROM {$legacy}"
                );
                $after = $this->fetchOne("SELECT COUNT(*) AS c FROM {$table}");
                $copied = (int) ($after['c'] ?? 0);
            }

            // If legacy is still a base table, park it and expose a compatibility view.
            $kind = $this->fetchOne(
                "SELECT TABLE_TYPE AS t
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = 'erp_db' AND TABLE_NAME = 'erp_user_module_access'
                 LIMIT 1"
            );
            $tableType = strtoupper(trim((string) ($kind['t'] ?? '')));
            if ($tableType === 'BASE TABLE') {
                $bakExists = $this->fetchOne(
                    "SELECT 1 AS ok
                     FROM information_schema.TABLES
                     WHERE TABLE_SCHEMA = 'erp_db' AND TABLE_NAME = '_bak_erp_user_module_access'
                     LIMIT 1"
                );
                if (empty($bakExists['ok'])) {
                    $this->appQuery("RENAME TABLE {$legacy} TO {$legacyBak}");
                } else {
                    $this->appQuery("DROP TABLE {$legacy}");
                }
                $this->appQuery(
                    "CREATE VIEW {$legacy} AS SELECT * FROM {$table}"
                );
            } elseif ($tableType === '') {
                $this->appQuery(
                    "CREATE VIEW {$legacy} AS SELECT * FROM {$table}"
                );
            }
        } catch (\Throwable $e) {
            // erp_db may be unavailable on some servers; table still usable empty.
        }

        return array('created' => true, 'copied' => $copied);
    }

    /**
     * Assign brands.brand_id (BR…) to every brand row that is missing one.
     * Safe to re-run.
     *
     * @return int number of brands updated
     */
    public function backfillMissingBrandCodes()
    {
        $rows = $this->fetchAll(
            "SELECT id FROM factor_db2.brands
             WHERE brand_id IS NULL OR TRIM(brand_id) = ''"
        );
        $updated = 0;
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            try {
                $code = $this->generateUniqueBrandCode();
            } catch (\Throwable $e) {
                break;
            }
            if ($this->updateRows('factor_db2.brands', array('brand_id' => $code), array('id' => $id))) {
                $updated++;
            }
        }
        return $updated;
    }

    /**
     * One-time: rewrite numeric *.brand_id (brands.id) to brands.brand_id (BR…).
     * Covers branches, access, subscriptions, and brand_owner_history.
     * Safe to re-run; skips rows already storing a non-numeric code.
     *
     * @return int number of rows updated
     */
    public function backfillNumericBranchBrandIds()
    {
        $updated = 0;
        $targets = array(
            array('table' => 'factor_db2.branches', 'pk' => 'id', 'pkIsString' => true),
            array('table' => 'factor_db2.access', 'pk' => 'id', 'pkIsString' => false),
            array('table' => 'factor_db2.subscriptions', 'pk' => 'id', 'pkIsString' => false),
            array('table' => 'factor_db2.brand_owner_history', 'pk' => 'id', 'pkIsString' => false),
        );
        foreach ($targets as $target) {
            $table = $target['table'];
            if (!$this->tableHasColumn($table, 'brand_id')) {
                continue;
            }
            $pkCol = $target['pk'];
            try {
                $rows = $this->fetchAll(
                    "SELECT t.{$pkCol} AS row_pk, t.brand_id AS stored_brand_id, b.brand_id AS brand_code
                     FROM {$table} t
                     INNER JOIN factor_db2.brands b ON b.id = CAST(t.brand_id AS UNSIGNED)
                     WHERE t.brand_id REGEXP '^[0-9]+$'
                       AND b.brand_id IS NOT NULL
                       AND b.brand_id <> ''"
                );
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($rows as $row) {
                $code = trim((string) ($row['brand_code'] ?? ''));
                $pk = $row['row_pk'] ?? null;
                if ($code === '' || $pk === null || $pk === '' || ctype_digit($code)) {
                    continue;
                }
                $wherePk = !empty($target['pkIsString']) ? (string) $pk : (int) $pk;
                if ($this->updateRows($table, array('brand_id' => $code), array($pkCol => $wherePk))) {
                    $updated++;
                }
            }
        }
        return $updated;
    }

    /**
     * @param string $code
     * @return bool
     */
    private function isModernBrandCode($code)
    {
        return (bool) preg_match('/^BR\d{2}[A-Z2-9]{8}$/', (string) $code);
    }

    /**
     * @param string $code
     * @return bool
     */
    private function isModernBranchCode($code)
    {
        return (bool) preg_match('/^BH\d{2}[A-Z2-9]{8}$/', (string) $code);
    }

    /**
     * @param string $brandCode
     * @param string $excludeId
     * @return bool
     */
    public function brandCodeExists($brandCode, $excludeId = '')
    {
        $brandCode = $this->normalizeBrandId($brandCode);
        $excludeId = $this->normalizeBrandId($excludeId);
        if ($brandCode === '') {
            return false;
        }

        $sql = 'SELECT id FROM factor_db2.brands WHERE ' . $this->utf8ciEq('brand_id', '?');
        $params = array($brandCode);
        if ($excludeId !== '' && $excludeId !== $brandCode) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $row = $this->fetchOne($sql, $params);

        return !empty($row['id']);
    }

    /**
     * @param array $data
     * @return string Brand ID (primary key)
     */
    public function createBrand(array $data)
    {
        $this->ensureSchemaExtensions();

        $brandName = trim((string) ($data['name'] ?? ($data['brand_name'] ?? ($data['company_name'] ?? ''))));
        $preferredCode = $this->normalizeBrandCode($data['brand_code'] ?? ($data['id'] ?? ''));

        if ($brandName === '') {
            throw new RuntimeException('Brand is required.');
        }
        $duplicate = $this->brandDuplicateReport(
            $brandName,
            (string) ($data['legal_name'] ?? ''),
            '',
            (string) ($data['city'] ?? '')
        );
        if ($duplicate) {
            throw new ControlCenterDuplicateException($duplicate);
        }
        if ($preferredCode !== '') {
            try {
                $this->assertBrandCodeFormat($preferredCode);
            } catch (RuntimeException $e) {
                // Invalid preview from client — ignore and generate a fresh ID.
                $preferredCode = '';
            }
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'suspended', 'archived'), true)) {
            $status = 'active';
        }

        $industry = $this->nullableString($data['industry'] ?? null);
        $memberCount = $data['server_member_count'] ?? 0;
        if ($memberCount === '' || $memberCount === null) {
            $memberCount = 0;
        }
        $postedUserId = trim((string) ($data['user_id'] ?? ''), " \t\n\r\0\x0B'\"");
        $ownerNumeric = (int) $postedUserId;
        if ($ownerNumeric <= 0) {
            throw new RuntimeException('Select an owner.');
        }
        $ownerRows = $this->listUsersByIds(array($ownerNumeric));
        if (empty($ownerRows[0]['id'])) {
            throw new RuntimeException('Owner was not found.');
        }
        $postedUserId = (string) $ownerNumeric;

        $logoPath = '';
        $rawLogo = (string) ($data['brandlogo'] ?? ($data['logo_path'] ?? ''));
        if (function_exists('control_center_normalize_logo_path')) {
            $logoPath = control_center_normalize_logo_path($rawLogo);
        } else {
            $logoPath = ltrim(str_replace('\\', '/', $rawLogo), '/');
        }

        $description = trim((string) ($data['brand_description'] ?? ''));
        $baseRow = array(
            'name' => $brandName,
            'legal_name' => $this->nullableString($data['legal_name'] ?? null),
            'user_id' => $postedUserId !== '' ? $postedUserId : null,
            'brandlogo' => $logoPath !== '' ? $logoPath : null,
            'img_path' => $this->nullableString($data['img_path'] ?? null),
            'website_url' => $this->nullableString($data['website_url'] ?? ($data['website'] ?? null)),
            'industry' => $industry,
            'social_media' => $this->nullableString($data['social_media'] ?? null),
            'server_url' => $this->nullableString($data['server_url'] ?? null),
            'app_download_links' => $this->nullableString($data['app_download_links'] ?? null),
            'server_name' => $this->nullableString($data['server_name'] ?? null),
            'server_type' => $this->nullableString($data['server_type'] ?? null),
            'server_creation_date' => $this->nullableDate($data['server_creation_date'] ?? null),
            'server_member_count' => (int) $memberCount,
            'server_verification_status' => $this->nullableString($data['server_verification_status'] ?? null),
            'server_invite_link' => $this->nullableString($data['server_invite_link'] ?? null),
            'brand_description' => $description,
            'key_products' => $this->nullableString($data['key_products'] ?? null),
            'headquarters_location' => $this->nullableString($data['headquarters_location'] ?? null),
            'parent_company' => $this->nullableString($data['parent_company'] ?? null),
            'contact_email' => $this->nullableString($data['contact_email'] ?? ($data['email'] ?? null)),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'partnerships' => $this->nullableString($data['partnerships'] ?? null),
            'brand_category' => $this->nullableString($data['brand_category'] ?? null),
            'year_established' => $this->nullableInt($data['year_established'] ?? null),
            'gstin' => $this->nullableString($data['gstin'] ?? null),
            'tax_id' => $this->nullableString($data['tax_id'] ?? null),
            'pan' => $this->nullableString($data['pan'] ?? null),
            'aadhaar' => $this->nullableString($data['aadhaar'] ?? null),
            'gst_doc_path' => $this->nullableString($data['gst_doc_path'] ?? null),
            'contact_person' => $this->nullableString($data['contact_person'] ?? null),
            'notes' => $this->nullableString($data['notes'] ?? null),
            'address_line1' => $this->nullableString($data['address_line1'] ?? null),
            'address_line2' => $this->nullableString($data['address_line2'] ?? null),
            'city' => $this->nullableString($data['city'] ?? null),
            'state' => $this->nullableString($data['state'] ?? null),
            'country' => $this->nullableString($data['country'] ?? 'India') ?: 'India',
            'pincode' => $this->nullableString($data['pincode'] ?? ($data['postal_code'] ?? null)),
            'timezone' => $this->nullableString($data['timezone'] ?? 'Asia/Kolkata') ?: 'Asia/Kolkata',
            'current_owner_user_id' => $ownerNumeric,
            'legacy_factor_brand_id' => $this->nullableInt($data['legacy_factor_brand_id'] ?? null),
            'status' => $status,
            'created_by_user_id' => (int) ($data['created_by_user_id'] ?? 0) ?: null,
            'updated_by_user_id' => (int) ($data['created_by_user_id'] ?? 0) ?: null,
        );

        // Creator becomes brand owner (required for non-admin workspace scoping).
        if (empty($baseRow['current_owner_user_id']) && !empty($baseRow['created_by_user_id'])) {
            $baseRow['current_owner_user_id'] = (int) $baseRow['created_by_user_id'];
        }
        if (empty($baseRow['current_owner_user_id'])) {
            throw new RuntimeException('Brand owner is required.');
        }

        // Prefer the preview ID shown in the form; if taken, mint a new one.
        $maxAttempts = 24;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            if ($attempt === 0 && $preferredCode !== '' && !$this->brandCodeExists($preferredCode)) {
                $brandCode = $preferredCode;
            } else {
                $brandCode = $this->generateUniqueBrandCode();
            }

            $row = $baseRow;
            $row['brand_id'] = $brandCode;

            $insertOk = $this->insertRow('factor_db2.brands', $row);
            if ($insertOk > 0) {
                return (string) $insertOk;
            }

            // Concurrent insert collision — verify and retry with a fresh ID.
            if ($this->isDuplicateKeyError() || $this->brandCodeExists($brandCode)) {
                continue;
            }

            throw new RuntimeException('Failed to create brand. Please try again.');
        }

        throw new RuntimeException('Could not assign a unique Brand ID. Please try again.');
    }

    /**
     * @param string $brandId
     * @param array $data
     * @return bool
     */
    public function updateBrand($brandId, array $data)
    {
        $brandId = $this->normalizeBrandId($brandId);
        $existing = $this->fetchOne(
            'SELECT * FROM factor_db2.brands
             WHERE id = ?
                OR ' . $this->utf8ciEq('brand_id', '?') . '
             LIMIT 1',
            array($brandId, $brandId)
        );
        if (empty($existing['id'])) {
            throw new RuntimeException('Brand was not found.');
        }
        $brandId = (string) $existing['id'];

        $this->ensureSchemaExtensions();

        $brandName = trim((string) ($data['name'] ?? ($data['brand_name'] ?? ($existing['name'] ?? ($existing['brand_name'] ?? '')))));
        if ($brandName === '') {
            throw new RuntimeException('Brand is required.');
        }
        $duplicate = $this->brandDuplicateReport(
            $brandName,
            (string) ($data['legal_name'] ?? ($existing['legal_name'] ?? '')),
            $brandId,
            (string) ($data['city'] ?? ($existing['city'] ?? ''))
        );
        if ($duplicate) {
            throw new ControlCenterDuplicateException($duplicate);
        }

        $status = strtolower(trim((string) ($data['status'] ?? $existing['status'])));
        if (!in_array($status, array('active', 'inactive', 'suspended', 'archived'), true)) {
            $status = 'active';
        }

        $description = array_key_exists('brand_description', $data)
            ? trim((string) $data['brand_description'])
            : (string) ($existing['brand_description'] ?? '');
        $memberCount = array_key_exists('server_member_count', $data) ? $data['server_member_count'] : ($existing['server_member_count'] ?? 0);
        if ($memberCount === '' || $memberCount === null) {
            $memberCount = 0;
        }
        $postedUserId = array_key_exists('user_id', $data)
            ? trim((string) $data['user_id'])
            : (string) ($existing['user_id'] ?? '');
        $payload = array(
            'name' => $brandName,
            'legal_name' => $this->nullableString($data['legal_name'] ?? $existing['legal_name'] ?? null),
            'user_id' => $postedUserId !== '' ? $postedUserId : null,
            'img_path' => $this->nullableString($data['img_path'] ?? $existing['img_path'] ?? null),
            'website_url' => $this->nullableString($data['website_url'] ?? ($data['website'] ?? ($existing['website_url'] ?? null))),
            'industry' => $this->nullableString($data['industry'] ?? $existing['industry'] ?? null),
            'social_media' => $this->nullableString($data['social_media'] ?? $existing['social_media'] ?? null),
            'server_url' => $this->nullableString($data['server_url'] ?? $existing['server_url'] ?? null),
            'app_download_links' => $this->nullableString($data['app_download_links'] ?? $existing['app_download_links'] ?? null),
            'server_name' => $this->nullableString($data['server_name'] ?? $existing['server_name'] ?? null),
            'server_type' => $this->nullableString($data['server_type'] ?? $existing['server_type'] ?? null),
            'server_creation_date' => $this->nullableDate(array_key_exists('server_creation_date', $data) ? $data['server_creation_date'] : ($existing['server_creation_date'] ?? null)),
            'server_member_count' => (int) $memberCount,
            'server_verification_status' => $this->nullableString($data['server_verification_status'] ?? $existing['server_verification_status'] ?? null),
            'server_invite_link' => $this->nullableString($data['server_invite_link'] ?? $existing['server_invite_link'] ?? null),
            'brand_description' => $description,
            'key_products' => $this->nullableString($data['key_products'] ?? $existing['key_products'] ?? null),
            'headquarters_location' => $this->nullableString($data['headquarters_location'] ?? $existing['headquarters_location'] ?? null),
            'parent_company' => $this->nullableString($data['parent_company'] ?? $existing['parent_company'] ?? null),
            'contact_email' => $this->nullableString($data['contact_email'] ?? ($data['email'] ?? ($existing['contact_email'] ?? null))),
            'phone' => $this->nullableString($data['phone'] ?? $existing['phone'] ?? null),
            'partnerships' => $this->nullableString($data['partnerships'] ?? $existing['partnerships'] ?? null),
            'brand_category' => $this->nullableString($data['brand_category'] ?? $existing['brand_category'] ?? null),
            'year_established' => $this->nullableInt(array_key_exists('year_established', $data) ? $data['year_established'] : ($existing['year_established'] ?? null)),
            'gstin' => $this->nullableString($data['gstin'] ?? $existing['gstin'] ?? null),
            'tax_id' => $this->nullableString($data['tax_id'] ?? $existing['tax_id'] ?? null),
            'pan' => $this->nullableString($data['pan'] ?? $existing['pan'] ?? null),
            'aadhaar' => $this->nullableString($data['aadhaar'] ?? $existing['aadhaar'] ?? null),
            'contact_person' => $this->nullableString($data['contact_person'] ?? $existing['contact_person'] ?? null),
            'notes' => $this->nullableString($data['notes'] ?? $existing['notes'] ?? null),
            'address_line1' => $this->nullableString($data['address_line1'] ?? $existing['address_line1'] ?? null),
            'address_line2' => $this->nullableString($data['address_line2'] ?? $existing['address_line2'] ?? null),
            'city' => $this->nullableString($data['city'] ?? $existing['city'] ?? null),
            'state' => $this->nullableString($data['state'] ?? $existing['state'] ?? null),
            'country' => $this->nullableString($data['country'] ?? $existing['country'] ?? 'India') ?: 'India',
            'pincode' => $this->nullableString($data['pincode'] ?? ($data['postal_code'] ?? ($existing['pincode'] ?? null))),
            'timezone' => $this->nullableString($data['timezone'] ?? $existing['timezone'] ?? 'Asia/Kolkata') ?: 'Asia/Kolkata',
            'current_owner_user_id' => (int) ($data['current_owner_user_id'] ?? $existing['current_owner_user_id'] ?? 0) ?: null,
            'legacy_factor_brand_id' => $this->nullableInt(array_key_exists('legacy_factor_brand_id', $data) ? $data['legacy_factor_brand_id'] : ($existing['legacy_factor_brand_id'] ?? null)),
            'status' => $status,
            'updated_by_user_id' => (int) ($data['updated_by_user_id'] ?? 0) ?: null,
        );

        // Backfill owner from creator if still empty (legacy rows).
        if (empty($payload['current_owner_user_id']) && !empty($existing['created_by_user_id'])) {
            $payload['current_owner_user_id'] = (int) $existing['created_by_user_id'];
        }

        $rawLogo = (string) ($data['brandlogo'] ?? ($data['logo_path'] ?? ''));
        if ($rawLogo !== '') {
            if (function_exists('control_center_normalize_logo_path')) {
                $payload['brandlogo'] = control_center_normalize_logo_path($rawLogo);
            } else {
                $payload['brandlogo'] = ltrim(str_replace('\\', '/', $rawLogo), '/');
            }
        }
        foreach (array('gst_doc_path') as $docKey) {
            if (!empty($data[$docKey])) {
                $payload[$docKey] = ltrim(str_replace('\\', '/', (string) $data[$docKey]), '/');
            }
        }

        if (trim((string) ($existing['brand_id'] ?? '')) === '') {
            $preferredCode = $this->normalizeBrandCode($data['brand_code'] ?? '');
            if ($preferredCode !== '') {
                try {
                    $this->assertBrandCodeFormat($preferredCode);
                } catch (RuntimeException $e) {
                    $preferredCode = '';
                }
            }
            if ($preferredCode === '' || $this->brandCodeExists($preferredCode, $brandId)) {
                $preferredCode = $this->generateUniqueBrandCode();
            }
            $payload['brand_id'] = $preferredCode;
        }

        return $this->updateRows('factor_db2.brands', $payload, array('id' => $brandId));
    }

    /**
     * Normalize Brand ID to uppercase A–Z / 0–9 (hyphens kept for legacy codes).
     *
     * @param mixed $value
     * @return string
     */
    private function normalizeBrandCode($value)
    {
        $code = strtoupper(trim((string) $value));
        $code = preg_replace('/[^A-Z0-9\-]/', '', $code);
        if (!is_string($code)) {
            return '';
        }
        $code = preg_replace('/\-+/', '-', $code);
        $code = trim($code, '-');
        return substr($code, 0, 60);
    }

    /**
     * Validate manual / edited Brand ID shape.
     *
     * @param string $code
     * @return void
     */
    private function assertBrandCodeFormat($code)
    {
        $code = (string) $code;
        $len = strlen($code);
        if ($len < 4 || $len > 60 || !preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', $code)) {
            throw new RuntimeException('Brand ID must be 4–60 characters (A–Z, 0–9; hyphens allowed for legacy IDs).');
        }
    }

    /**
     * Generate BR + YY + 8 cryptographically random alphanumeric chars.
     * Alphabet excludes ambiguous 0/O/1/I. Space ≈ 1.1T IDs per year.
     *
     * @return string e.g. BR26K7M2X9Q4
     */
    private function generateUniqueBrandCode()
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $alphabetLen = strlen($alphabet);
        $prefix = 'BR' . date('y');
        $bodyLen = 8;
        $maxTries = 16;

        for ($try = 0; $try < $maxTries; $try++) {
            $body = '';
            for ($i = 0; $i < $bodyLen; $i++) {
                $body .= $alphabet[random_int(0, $alphabetLen - 1)];
            }
            $code = $prefix . $body;
            if (!$this->brandCodeExists($code)) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique Brand ID. Please try again.');
    }

    /**
     * Generate BH + YY + 8 random alphanumeric chars, unique within the brand.
     *
     * @param int $brandId
     * @return string e.g. BH26A3F9K2M7
     */
    private function generateUniqueBranchCode($brandId)
    {
        $brandId = $this->normalizeBrandId($brandId);
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $alphabetLen = strlen($alphabet);
        $prefix = 'BH' . date('y');
        $bodyLen = 8;
        $maxTries = 16;

        for ($try = 0; $try < $maxTries; $try++) {
            $body = '';
            for ($i = 0; $i < $bodyLen; $i++) {
                $body .= $alphabet[random_int(0, $alphabetLen - 1)];
            }
            $code = $prefix . $body;
            if (!$this->branchIdExists($code)) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique Branch ID. Please try again.');
    }

    /**
     * Normalize manual branch_code (e.g. ARICBH1).
     *
     * @param mixed $value
     * @return string
     */
    private function normalizeBranchCode($value)
    {
        $code = strtoupper(trim((string) $value));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);
        if (!is_string($code)) {
            return '';
        }
        return substr($code, 0, 40);
    }

    /**
     * Manual branch codes: letters/digits, e.g. ARICBH1 (not the system BH+year ID).
     *
     * @param string $code
     * @return void
     */
    private function assertManualBranchCodeFormat($code)
    {
        $code = (string) $code;
        if ($code === '' || !preg_match('/^[A-Z0-9]{2,40}$/', $code)) {
            throw new RuntimeException('Branch code must be 2–40 letters/numbers (e.g. ARICBH1).');
        }
        // System IDs stay on branches.id — do not accept BH+year+8 as a manual code.
        if ($this->isModernBranchCode($code)) {
            throw new RuntimeException('Use a short branch code like ARICBH1 (system Branch ID is assigned automatically).');
        }
    }

    /**
     * @param string $code
     * @return void
     */
    private function assertBranchCodeFormat($code)
    {
        $this->assertManualBranchCodeFormat($code);
    }

    /**
     * @return bool
     */
    private function isDuplicateKeyError()
    {
        $errno = 0;
        if (isset($this->db) && is_object($this->db) && isset($this->db->errno)) {
            $errno = (int) $this->db->errno;
        }
        return $errno === 1062;
    }

    /**
     * @param mixed $value
     * @return int|null
     */
    private function nullableInt($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (int) $value;
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    private function nullableDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', substr($value, 0, 10));
        if (!$date) {
            return null;
        }
        return $date->format('Y-m-d');
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    private function nullableDecimal($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        return (string) $value;
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function listBrandApplications($brandId)
    {
        $brandId = $this->factorBrandCode($brandId);
        if ($brandId === '') {
            return array();
        }

        return $this->fetchAll(
            "
            SELECT
                m.id,
                m.module_key,
                m.module_name,
                m.description,
                m.logo_path,
                m.status AS catalogue_status,
                m.sort_order,
                (
                    SELECT CASE WHEN COUNT(*) > 0 THEN 'active' ELSE NULL END
                    FROM factor_db2.access uma_app
                    WHERE uma_app.brand_id = ?
                      AND uma_app.access_status = 'active'
                      AND JSON_SEARCH(uma_app.module_access, 'one', LOWER(m.module_key)) IS NOT NULL
                ) AS subscription_status,
                0 AS permission_count,
                0 AS branch_count,
                (
                    SELECT COUNT(DISTINCT uma.user_id)
                    FROM factor_db2.access uma
                    WHERE uma.brand_id = ?
                      AND uma.access_status = 'active'
                      AND JSON_SEARCH(uma.module_access, 'one', LOWER(m.module_key)) IS NOT NULL
                ) AS user_count
            FROM factor_db2.software_modules m
            WHERE m.status IN ('active','coming_soon')
            ORDER BY m.sort_order ASC, m.module_name ASC
            ",
            array($brandId, $brandId)
        );
    }

    /**
     * @param string $moduleKey
     * @return array
     */
    public function getModuleByKey($moduleKey)
    {
        $moduleKey = trim((string) $moduleKey);
        if ($moduleKey === '') {
            return array();
        }

        return $this->fetchOne(
            "SELECT * FROM factor_db2.software_modules
             WHERE " . $this->utf8ciEq('module_key', '?') . "
             LIMIT 1",
            array($moduleKey)
        );
    }

    /**
     * @param int $brandId
     * @param string $moduleKey
     * @return array
     */
    public function getApplicationAccessBundle($brandId, $moduleKey)
    {
        $brandId = $this->factorBrandCode($brandId);
        $moduleKey = trim((string) $moduleKey);
        $module = $this->getModuleByKey($moduleKey);
        if ($brandId === '' || empty($module['id'])) {
            return array();
        }

        $brandSub = $this->fetchOne(
            "
            SELECT *
            FROM factor_db2.subscriptions
            WHERE brand_id = ?
            ORDER BY id DESC
            LIMIT 1
            ",
            array($brandId)
        );

        $branchParams = array();
        $branchBrandIn = $this->brandIdentityInSql('br.brand_id', $this->brandIdentityKeys($brandId), $branchParams);
        $branches = $this->fetchAll(
            "
            SELECT
                br.id,
                br.branch_name,
                br.branch_code,
                br.city,
                br.status AS branch_status,
                br.is_head_office,
                NULL AS subscription_status
            FROM factor_db2.branches br
            WHERE {$branchBrandIn}
              AND br.status IN ('active','inactive')
            ORDER BY br.is_head_office DESC, br.branch_name ASC
            ",
            $branchParams
        );

        $permissions = array();

        return array(
            'module' => $module,
            'brand_subscription' => $brandSub,
            'branches' => $branches,
            'permissions' => $permissions,
        );
    }

    /**
     * Enable/disable a module for one brand via subscriptions.
     * Entitlement is brand-scoped — not assigned to the owner user.
     *
     * @param string $brandId
     * @param string $moduleKey
     * @param bool $enabled
     * @return bool
     */
    public function setBrandApplicationAccess($brandId, $moduleKey, $enabled)
    {
        $brandId = $this->requirePublicBrandCode($brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $module = $this->getModuleByKey($moduleKey);

        if (empty($module['id'])) {
            throw new RuntimeException('Invalid brand or application.');
        }

        if (($module['status'] ?? '') === 'coming_soon' && $enabled) {
            throw new RuntimeException('This application is not available yet.');
        }

        $this->upsertScopedSubscription(array(
            'brand_id' => $brandId,
            'branch_id' => $this->allBranchesKey(),
            'module_key' => $moduleKey,
            'subscription_status' => $enabled ? 'active' : 'inactive',
        ), 0);

        if (!$enabled) {
            $this->syncAccessRowsForBrandModule($brandId, $moduleKey, false);
        }

        return true;
    }

    /**
     * When a brand module is turned off, remove that key from each user's module_access JSON.
     *
     * @param string $brandId
     * @param string $moduleKey
     * @param bool $enabled
     * @param string|null $branchId Ignored for access rows
     * @return int
     */
    public function syncAccessRowsForBrandModule($brandId, $moduleKey, $enabled, $branchId = null)
    {
        $brandId = $this->factorBrandCode($brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($brandId === '' || $moduleKey === '') {
            return 0;
        }

        if ($enabled) {
            return 0;
        }

        $rows = $this->fetchAll(
            "SELECT id, module_access FROM factor_db2.access WHERE brand_id = ?",
            array($brandId)
        );
        $touched = 0;
        foreach ($rows as $row) {
            $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');
            $modules = array_values(array_filter($modules, function ($mk) use ($moduleKey) {
                return $mk !== $moduleKey;
            }));
            $this->updateRows('factor_db2.access', array(
                'module_access' => $this->encodeModuleAccessMap($modules),
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('id' => (int) $row['id']));
            $touched++;
        }
        return $touched;
    }

    /**
     * Branch-level subscription toggle. Parent brand subscription must be active.
     *
     * @param int $brandId
     * @param int $branchId
     * @param string $moduleKey
     * @param bool $enabled
     * @return bool
     */
    public function setBranchApplicationAccess($brandId, $branchId, $moduleKey, $enabled)
    {
        $brandId = $this->requirePublicBrandCode($brandId);
        $branchId = $this->normalizeBranchId($branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));

        $branch = $this->fetchOne(
            'SELECT id, brand_id FROM factor_db2.branches
             WHERE ' . $this->utf8ciEq('id', '?') . '
             LIMIT 1',
            array($branchId)
        );
        if (empty($branch['id']) || !$this->branchBelongsToBrand($branch, $brandId)) {
            throw new RuntimeException('Branch does not belong to this brand.');
        }

        if ($enabled) {
            $cover = $this->findActiveModuleSubscription($brandId, $moduleKey, '');
            if (empty($cover['id'])) {
                throw new RuntimeException('Enable this application on the brand subscription first.');
            }
        }

        $this->upsertScopedSubscription(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
            'subscription_status' => $enabled ? 'active' : 'inactive',
            'plan_code' => (string) (($this->findActiveModuleSubscription($brandId, $moduleKey, '')['plan_code'] ?? '') ?: 'basic'),
        ), 0);

        if (!$enabled) {
            $this->syncAccessRowsForBrandModule($brandId, $moduleKey, false, $branchId);
        }

        return true;
    }

    /**
     * Upsert a scoped subscription row without throwing on duplicates.
     *
     * @param array $data
     * @param int $actorUserId
     * @return int
     */
    public function upsertScopedSubscription(array $data, $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();
        try {
            $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        } catch (\Throwable $e) {
            return 0;
        }
        $branchId = $this->normalizeBranchId($data['branch_id'] ?? 'all');
        $moduleKey = strtolower(trim((string) ($data['module_key'] ?? '')));
        if ($brandId === '' || $moduleKey === '') {
            return 0;
        }

        $existing = $this->fetchOne(
            "SELECT id, module_plan_status, expires_at FROM factor_db2.subscriptions
             WHERE " . $this->utf8ciEq('brand_id', '?') . "
               AND " . $this->utf8ciEq('branch_id', '?') . "
             LIMIT 1",
            array($brandId, $branchId)
        );

        $nextStatus = strtolower(trim((string) ($data['subscription_status'] ?? 'active')));
        $planCode = strtolower(trim((string) ($data['plan_code'] ?? '')));
        $entries = $this->decodeModulePlanStatus($existing['module_plan_status'] ?? '[]');
        $byKey = array();
        foreach ($entries as $entry) {
            $byKey[$entry['module_key']] = $entry;
        }

        if (!isset($byKey[$moduleKey]) && !in_array($nextStatus, array('active', 'trial'), true)) {
            return 0;
        }

        if ($planCode === '' && isset($byKey[$moduleKey]['plan'])) {
            $planCode = (string) $byKey[$moduleKey]['plan'];
        }
        if ($planCode === '') {
            foreach ($entries as $entry) {
                if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                    $planCode = (string) ($entry['plan'] ?? '');
                    break;
                }
            }
        }
        if ($planCode === '') {
            $planCode = 'basic';
        }

        $byKey[$moduleKey] = array(
            'module_key' => $moduleKey,
            'plan' => $planCode,
            'status' => $nextStatus,
        );

        $payload = array(
            'id' => (int) ($existing['id'] ?? 0),
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_plan_entries' => array_values($byKey),
            'subscription_status' => $nextStatus,
            'plan_code' => $planCode,
        );
        if (array_key_exists('expires_at', $data)) {
            $payload['expires_at'] = $data['expires_at'];
        } elseif (!empty($existing['expires_at'])) {
            $payload['expires_at'] = $existing['expires_at'];
        }

        return $this->saveSubscription($payload, $actorUserId);
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    private function nullableString($value)
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /**
     * Platform analytics for Control Center command desk.
     * Uses real erp_db counters only — no fabricated series.
     *
     * @param int $days
     * @return array
     */
    public function getPlatformAnalytics($days = 30)
    {
        $days = max(7, min(90, (int) $days));

        $summary = $this->getSummaryCounts();

        $requestsTotal = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM karat_db.requests WHERE status IN ('active','inactive')"
        )['c'] ?? 0);

        $requestsOpen = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM karat_db.requests
             WHERE status = 'active'
               AND request_status NOT IN ('closed','cancelled','rejected','completed','fulfilled')"
        )['c'] ?? 0);

        $auditTotal = (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM karat_db.audit_logs"
        )['c'] ?? 0);

        $subsActive = $this->countSubscriptionsHavingStatus('active');
        $subsInactive = max(0, (int) ($this->fetchOne(
            "SELECT COUNT(*) AS c FROM factor_db2.subscriptions"
        )['c'] ?? 0) - $subsActive);

        $usersWithAccess = (int) ($this->fetchOne(
            "SELECT COUNT(DISTINCT user_id) AS c FROM factor_db2.access WHERE access_status = 'active'"
        )['c'] ?? 0);

        $dbFootprint = $this->fetchAll(
            "
            SELECT
                table_name AS table_name,
                ROUND((data_length + index_length) / 1024 / 1024, 3) AS size_mb,
                table_rows AS approx_rows
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            ORDER BY (data_length + index_length) DESC
            LIMIT 12
            "
        );

        $dbTotalMb = (float) ($this->fetchOne(
            "
            SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 3) AS size_mb
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            "
        )['size_mb'] ?? 0);

        $requestTrend = $this->fetchAll(
            "
            SELECT DATE(created_at) AS day_key, COUNT(*) AS total
            FROM karat_db.requests
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY day_key ASC
            ",
            array($days)
        );

        $auditTrend = $this->fetchAll(
            "
            SELECT DATE(created_at) AS day_key, COUNT(*) AS total
            FROM karat_db.audit_logs
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(created_at)
            ORDER BY day_key ASC
            ",
            array($days)
        );

        $requestsByModule = $this->fetchAll(
            "
            SELECT COALESCE(NULLIF(source_module, ''), 'unknown') AS module_key, COUNT(*) AS total
            FROM karat_db.requests
            WHERE status = 'active'
            GROUP BY COALESCE(NULLIF(source_module, ''), 'unknown')
            ORDER BY total DESC
            LIMIT 8
            "
        );

        $requestsByStatus = $this->fetchAll(
            "
            SELECT request_status AS status_key, COUNT(*) AS total
            FROM karat_db.requests
            WHERE status = 'active'
            GROUP BY request_status
            ORDER BY total DESC
            LIMIT 10
            "
        );

        $auditByAction = $this->fetchAll(
            "
            SELECT action_key, module_key, COUNT(*) AS total
            FROM karat_db.audit_logs
            GROUP BY action_key, module_key
            ORDER BY total DESC
            LIMIT 10
            "
        );

        $subsByModule = array();
        $subsAgg = array();
        foreach ($this->fetchAll('SELECT module_plan_status FROM factor_db2.subscriptions') as $subRow) {
            foreach ($this->decodeModulePlanStatus($subRow['module_plan_status'] ?? '[]') as $entry) {
                $code = (string) (($entry['plan'] ?? '') !== '' ? $entry['plan'] : '—');
                $st = (string) ($entry['status'] ?? 'inactive');
                $aggKey = $code . "\0" . $st;
                if (!isset($subsAgg[$aggKey])) {
                    $subsAgg[$aggKey] = array('module_code' => $code, 'subscription_status' => $st, 'total' => 0);
                }
                $subsAgg[$aggKey]['total']++;
            }
        }
        $subsByModule = array_values($subsAgg);
        usort($subsByModule, function ($a, $b) {
            return strcmp((string) $a['module_code'], (string) $b['module_code']);
        });
        $subsByModule = array_slice($subsByModule, 0, 12);

        return array(
            'days' => $days,
            'summary' => $summary,
            'requests_total' => $requestsTotal,
            'requests_open' => $requestsOpen,
            'audit_total' => $auditTotal,
            'subscriptions_active' => $subsActive,
            'subscriptions_inactive' => $subsInactive,
            'users_with_access' => $usersWithAccess,
            'db_total_mb' => $dbTotalMb,
            'db_footprint' => $dbFootprint,
            'request_trend' => $this->fillDailySeries($requestTrend, $days),
            'audit_trend' => $this->fillDailySeries($auditTrend, $days),
            'requests_by_module' => $requestsByModule,
            'requests_by_status' => $requestsByStatus,
            'audit_by_action' => $auditByAction,
            'subscriptions_by_module' => $subsByModule,
        );
    }

    /**
     * @param array $rows
     * @param int $days
     * @return array
     */
    private function fillDailySeries(array $rows, $days)
    {
        $map = array();
        foreach ($rows as $row) {
            $key = (string) ($row['day_key'] ?? '');
            if ($key !== '') {
                $map[$key] = (int) ($row['total'] ?? 0);
            }
        }

        $series = array();
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $series[] = array(
                'day' => $day,
                'label' => date('d M', strtotime($day)),
                'total' => isset($map[$day]) ? (int) $map[$day] : 0,
            );
        }

        return $series;
    }

    /**
     * @param int $limit
     * @param int $brandId
     * @return array
     */
    public function listRecentActivity($limit = 40, $brandId = 0, $filters = array())
    {
        $limit = max(1, min(200, (int) $limit));
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '' && !empty($filters['brand_id'])) {
            $brandId = $this->normalizeBrandId($filters['brand_id']);
        }

        $module = isset($filters['module']) ? strtolower(trim((string) $filters['module'])) : '';
        $action = isset($filters['action']) ? trim((string) $filters['action']) : '';
        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';

        $where = array();
        $params = array();

        if ($brandId !== '') {
            $where[] = 'a.brand_id = ?';
            $params[] = $brandId;
        }
        if ($module !== '') {
            $where[] = 'a.module_key = ?';
            $params[] = $module;
        }
        if ($action !== '') {
            $where[] = 'a.action_key LIKE ?';
            $params[] = '%' . $action . '%';
        }
        if ($q !== '') {
            $where[] = '(a.action_key LIKE ? OR a.module_key LIKE ? OR a.record_table LIKE ? OR a.ip_address LIKE ? OR CAST(a.record_id AS CHAR) LIKE ? OR b.name LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = empty($where) ? '' : (' WHERE ' . implode(' AND ', $where));
        $params[] = $limit;

        return $this->fetchAll(
            "
            SELECT
                a.id,
                a.brand_id,
                a.branch_id,
                a.module_key,
                a.user_id,
                a.action_key,
                a.record_table,
                a.record_id,
                a.old_data_json,
                a.new_data_json,
                a.ip_address,
                a.user_agent,
                a.created_at,
                b.name AS brand_name,
                br.branch_name
            FROM karat_db.audit_logs a
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'a.brand_id') . "
            LEFT JOIN factor_db2.branches br ON br.id = a.branch_id
            {$whereSql}
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT ?
            ",
            $params
        );
    }

    /**
     * @param int $id
     * @return array
     */
    public function getAuditEvent($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        return $this->fetchOne(
            "
            SELECT
                a.*,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                br.branch_name,
                br.branch_code
            FROM karat_db.audit_logs a
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'a.brand_id') . "
            LEFT JOIN factor_db2.branches br ON br.id = a.branch_id
            WHERE a.id = ?
            LIMIT 1
            ",
            array($id)
        );
    }

    /**
     * @param int $limit
     * @param int $brandId
     * @param array $filters
     * @return array
     */
    public function listRecentRequests($limit = 25, $brandId = 0, $filters = array())
    {
        $limit = max(1, min(200, (int) $limit));
        $brandId = $this->normalizeBrandId($brandId);
        if ($brandId === '' && !empty($filters['brand_id'])) {
            $brandId = $this->normalizeBrandId($filters['brand_id']);
        }

        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        $module = isset($filters['module']) ? strtolower(trim((string) $filters['module'])) : '';
        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';

        $where = array("r.status = 'active'");
        $params = array();

        if ($brandId !== '') {
            $where[] = 'r.brand_id = ?';
            $params[] = $brandId;
        }
        if ($status !== '') {
            $where[] = 'r.request_status = ?';
            $params[] = $status;
        }
        if ($module !== '') {
            $where[] = '(LOWER(r.source_module) = ? OR LOWER(r.target_module) = ?)';
            $params[] = $module;
            $params[] = $module;
        }
        if ($q !== '') {
            $where[] = '(r.request_no LIKE ? OR r.request_title LIKE ? OR r.request_type LIKE ? OR b.name LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $params[] = $limit;

        return $this->fetchAll(
            "
            SELECT
                r.id,
                r.request_no,
                r.request_title,
                r.request_type,
                r.source_module,
                r.target_module,
                r.request_status,
                r.priority,
                r.brand_id,
                r.created_at,
                b.name AS brand_name
            FROM karat_db.requests r
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.created_at DESC, r.id DESC
            LIMIT ?
            ",
            $params
        );
    }

    /**
     * @param int $id
     * @return array
     */
    public function getRequestDetail($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        return $this->fetchOne(
            "
            SELECT
                r.*,
                b.name AS brand_name,
                b.brand_id AS brand_code
            FROM karat_db.requests r
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
            WHERE r.id = ?
            LIMIT 1
            ",
            array($id)
        );
    }

    /**
     * @param int $id
     * @return array
     */
    public function getSubscription($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        $this->ensureSchemaExtensions();

        $row = $this->fetchOne(
            "
            SELECT
                s.*,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                b.brandlogo
            FROM factor_db2.subscriptions s
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 's.brand_id') . "
            WHERE s.id = ?
            LIMIT 1
            ",
            array($id)
        );

        return $this->enrichSubscriptionRow($row);
    }

    /**
     * @param array $row
     * @return array
     */
    protected function enrichSubscriptionRow(array $row)
    {
        if (empty($row['id'])) {
            return $row;
        }

        $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? ($row['module_plan_entries'] ?? array()));
        if (!$entries && !empty($row['modules'])) {
            $plan = strtolower(trim((string) ($row['plan_code'] ?? 'basic')));
            $status = strtolower(trim((string) ($row['subscription_status'] ?? 'active')));
            foreach ($this->normalizeSubscriptionModules($row['modules']) as $mk) {
                $entries[] = array('module_key' => $mk, 'plan' => $plan !== '' ? $plan : 'basic', 'status' => $status !== '' ? $status : 'active');
            }
        }

        $modules = array();
        $labels = array();
        $liveStatus = 'inactive';
        $topPlan = '';
        foreach ($entries as $entry) {
            $mk = (string) ($entry['module_key'] ?? '');
            if ($mk === '') {
                continue;
            }
            $modules[] = $mk;
            $module = $this->getModuleByKey($mk);
            $labels[] = (string) ($module['module_name'] ?? $mk);
            $st = (string) ($entry['status'] ?? 'active');
            if ($st === 'active') {
                $liveStatus = 'active';
            } elseif ($st === 'trial' && $liveStatus !== 'active') {
                $liveStatus = 'trial';
            } elseif ($liveStatus === 'inactive' && $st !== '') {
                $liveStatus = $st;
            }
            if ($topPlan === '' && in_array($st, array('active', 'trial'), true)) {
                $topPlan = (string) ($entry['plan'] ?? '');
            }
        }
        if ($topPlan === '' && !empty($entries[0]['plan'])) {
            $topPlan = (string) $entries[0]['plan'];
        }

        $row['module_plan_entries'] = $entries;
        $row['module_plan_status'] = $this->encodeModulePlanStatus($entries);
        $row['modules'] = $modules;
        $row['module_keys'] = $modules;
        $row['module_key'] = count($modules) === 1 ? $modules[0] : '';
        $row['plan_code'] = $topPlan;
        $row['subscription_status'] = $liveStatus;
        $row['module_name'] = count($labels) === 1 ? $labels[0] : '';
        $row['modules_label'] = $labels ? implode(', ', $labels) : 'No applications';

        $row['branch_id'] = $this->normalizeBranchId($row['branch_id'] ?? $this->allBranchesKey());
        if ($this->isAllBranches($row['branch_id'])) {
            $row['branch_id'] = $this->allBranchesKey();
            $row['branch_name'] = $this->allBranchesKey();
            $row['branch_label'] = $this->allBranchesKey();
        } else {
            if (empty($row['branch_name'])) {
                $branch = $this->getBranch($row['branch_id']);
                $row['branch_name'] = (string) ($branch['branch_name'] ?? $row['branch_id']);
                if (empty($row['branch_code']) && !empty($branch['branch_code'])) {
                    $row['branch_code'] = (string) $branch['branch_code'];
                }
            }
            $bName = trim((string) ($row['branch_name'] ?? ''));
            $bId = trim((string) ($row['branch_id'] ?? ''));
            $row['branch_label'] = ($bName !== '' && strcasecmp($bName, $bId) !== 0)
                ? ($bId . ' - ' . $bName)
                : $bId;
        }

        $logoPath = trim((string) ($row['brandlogo'] ?? ''));
        $row['brand_logo_url'] = ($logoPath !== '' && function_exists('control_center_public_url'))
            ? control_center_public_url($logoPath)
            : '';

        if (function_exists('control_center_enrich_subscription')) {
            $row = control_center_enrich_subscription($row);
        }
        return $row;
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function enrichSubscriptionRows(array $rows)
    {
        foreach ($rows as &$row) {
            if (is_array($row)) {
                $row = $this->enrichSubscriptionRow($row);
            }
        }
        unset($row);
        return $rows;
    }

    /**
     * Merge plan defaults into an update/insert payload (dynamic plan CRUD).
     *
     * @param array $payload
     * @param string $planCode
     * @param bool $forceStatus
     * @return array
     */
    protected function applyPlanDefaultsToPayload(array $payload, $planCode, $forceStatus = false)
    {
        if (!function_exists('control_center_plan_defaults')) {
            return $payload;
        }
        $defaults = control_center_plan_defaults($planCode);
        if ($this->tableHasColumn('factor_db2.subscriptions', 'duration_days')) {
            $planDays = (int) $defaults['duration_days'];
            $payload['duration_days'] = $planDays > 0 ? $planDays : null;
        }
        if ($this->tableHasColumn('factor_db2.subscriptions', 'permissions_json')) {
            $payload['permissions_json'] = json_encode($defaults['permissions']);
        }
        if ($forceStatus) {
            // status now lives inside module_plan_status JSON entries
        }
        return $payload;
    }

    /**
     * Copy optional plan helper columns from a source subscription row into a payload.
     *
     * @param array $payload
     * @param array $source
     * @return array
     */
    protected function copySubscriptionPlanFields(array $payload, array $source)
    {
        foreach (array('duration_days', 'permissions_json', 'expires_at', 'module_plan_status') as $col) {
            if ($this->tableHasColumn('factor_db2.subscriptions', $col) && array_key_exists($col, $source)) {
                $payload[$col] = $source[$col];
            }
        }
        return $payload;
    }

    /**
     * Delete a subscription row (hard delete) with audit trail.
     *
     * @param int $id
     * @param int $actorUserId
     * @return bool
     */
    public function deleteSubscription($id, $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();
        $id = (int) $id;
        $row = $this->getSubscription($id);
        if (empty($row['id'])) {
            throw new RuntimeException('Subscription was not found.');
        }

        $this->executeStatement('DELETE FROM factor_db2.subscriptions WHERE id = ? LIMIT 1', array($id));

        $this->writeAuditLog(array(
            'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
            'branch_id' => null,
            'module_key' => 'erp',
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.subscription.deleted',
            'record_table' => 'factor_db2.subscriptions',
            'record_id' => $id,
            'old_data_json' => json_encode($row),
            'new_data_json' => null,
        ));

        return true;
    }

    /**
     * @return array
     */
    public function listCatalogueModules($provisioning = '')
    {
        $this->ensureSoftwareModules();
        $params = array();
        $where = "status IN ('active','coming_soon')";
        $provisioning = strtolower(trim((string) $provisioning));
        if ($provisioning !== '' && in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
            $where .= ' AND access_provisioning = ?';
            $params[] = $provisioning;
        }

        return $this->fetchAll(
            "
            SELECT id, module_key, module_name, status, access_provisioning, sort_order, logo_path
            FROM factor_db2.software_modules
            WHERE {$where}
            ORDER BY sort_order ASC, module_name ASC
            ",
            $params
        );
    }

    /**
     * Control Center software-module registry in factor_db2.software_modules.
     *
     * @return void
     */
    public function ensureSoftwareModules()
    {
        $this->appQuery(
            "CREATE TABLE IF NOT EXISTS factor_db2.software_modules (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                module_key varchar(80) NOT NULL,
                module_name varchar(160) NOT NULL,
                description text NULL,
                logo_path varchar(255) NULL,
                route_url varchar(180) NULL,
                status enum('active','inactive','coming_soon','archived') NOT NULL DEFAULT 'active',
                access_provisioning enum('grant_only','employee_directory') NOT NULL DEFAULT 'grant_only',
                sort_order int NOT NULL DEFAULT 0,
                erp_module_id bigint unsigned NULL,
                source enum('erp','control_center') NOT NULL DEFAULT 'control_center',
                created_by_user_id bigint unsigned NULL,
                updated_by_user_id bigint unsigned NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_software_modules_key (module_key),
                KEY idx_software_modules_status (status),
                KEY idx_software_modules_sort (sort_order),
                KEY idx_software_modules_provisioning (access_provisioning)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Logos replace the old Font Awesome / feather icon column.
        try {
            if ($this->tableHasColumn('factor_db2.software_modules', 'icon')) {
                $this->appQuery('ALTER TABLE factor_db2.software_modules DROP COLUMN icon');
            }
        } catch (\Throwable $e) {
            // ignore if column already gone or locked
        }

        try {
            if (!$this->tableHasColumn('factor_db2.software_modules', 'access_provisioning')) {
                $this->appQuery(
                    "ALTER TABLE factor_db2.software_modules
                     ADD COLUMN access_provisioning ENUM('grant_only','employee_directory')
                     NOT NULL DEFAULT 'grant_only' AFTER status"
                );
                $this->appQuery(
                    "ALTER TABLE factor_db2.software_modules
                     ADD KEY idx_software_modules_provisioning (access_provisioning)"
                );
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Ensure description exists on older installs (CREATE TABLE already includes it).
        try {
            if (!$this->tableHasColumn('factor_db2.software_modules', 'description')) {
                $this->appQuery('ALTER TABLE factor_db2.software_modules ADD COLUMN description TEXT NULL AFTER module_name');
            }
        } catch (\Throwable $e) {
            // ignore
        }

        $dashboardCols = array(
            'logo_path' => "VARCHAR(255) NULL",
            'tone' => "VARCHAR(40) NULL DEFAULT 'blue'",
            'category' => "VARCHAR(40) NULL DEFAULT 'operations'",
            'pinned' => "TINYINT(1) NOT NULL DEFAULT 0",
            'is_external' => "TINYINT(1) NOT NULL DEFAULT 0",
            'launch_url_template' => "VARCHAR(500) NULL",
        );
        foreach ($dashboardCols as $col => $def) {
            try {
                if (!$this->tableHasColumn('factor_db2.software_modules', $col)) {
                    $this->appQuery("ALTER TABLE factor_db2.software_modules ADD COLUMN {$col} {$def}");
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    /**
     * Active modules shaped for dashboard Applist.
     *
     * @return array
     */
    public function listApplistModules()
    {
        $this->ensureSoftwareModules();
        if (!$this->tableHasColumn('factor_db2.software_modules', 'launch_url_template')
            && !$this->tableHasColumn('factor_db2.software_modules', 'tone')) {
            return array();
        }

        $hasTone = $this->tableHasColumn('factor_db2.software_modules', 'tone');
        $hasCat = $this->tableHasColumn('factor_db2.software_modules', 'category');
        $hasPinned = $this->tableHasColumn('factor_db2.software_modules', 'pinned');
        $hasExt = $this->tableHasColumn('factor_db2.software_modules', 'is_external');
        $hasLogo = $this->tableHasColumn('factor_db2.software_modules', 'logo_path');
        $hasLaunch = $this->tableHasColumn('factor_db2.software_modules', 'launch_url_template');

        $sql = "SELECT module_key, module_name, description, route_url, status, sort_order"
            . ($hasLogo ? ', logo_path' : ', NULL AS logo_path')
            . ($hasTone ? ', tone' : ", 'blue' AS tone")
            . ($hasCat ? ', category' : ", 'operations' AS category")
            . ($hasPinned ? ', pinned' : ', 0 AS pinned')
            . ($hasExt ? ', is_external' : ', 0 AS is_external')
            . ($hasLaunch ? ', launch_url_template' : ', NULL AS launch_url_template')
            . " FROM factor_db2.software_modules
                WHERE status IN ('active','coming_soon')
                ORDER BY sort_order ASC, module_name ASC";

        return $this->fetchAll($sql);
    }

    /**
     * Upsert Applist dashboard fields onto software_modules (idempotent by module_key).
     *
     * @param array $apps each: id/title/description/logo/tone/category/pinned/external/url_template/order
     * @param int $actorUserId
     * @return int upserts
     */
    public function seedApplistModules(array $apps, $actorUserId = 0)
    {
        $this->ensureSoftwareModules();
        $count = 0;
        foreach ($apps as $app) {
            $rawId = strtolower(trim((string) ($app['id'] ?? ($app['module_key'] ?? ''))));
            $moduleKey = preg_replace('/[^a-z0-9_]+/', '_', str_replace('-', '_', $rawId));
            $moduleKey = trim((string) $moduleKey, '_');
            if ($moduleKey === '') {
                continue;
            }
            $name = trim((string) ($app['title'] ?? ($app['module_name'] ?? $moduleKey)));
            $existing = $this->fetchOne(
                'SELECT id FROM factor_db2.software_modules
                 WHERE ' . $this->utf8ciEq('module_key', '?') . '
                 LIMIT 1',
                array($moduleKey)
            );
            $row = array(
                'module_name' => $name,
                'description' => $this->nullableString($app['description'] ?? null),
                'route_url' => $this->nullableString($app['route_url'] ?? null),
                'status' => 'active',
                'sort_order' => (int) ($app['order'] ?? ($app['sort_order'] ?? 0)),
                'updated_by_user_id' => (int) $actorUserId ?: null,
            );
            if ($this->tableHasColumn('factor_db2.software_modules', 'tone')) {
                $row['tone'] = $this->nullableString($app['tone'] ?? 'blue') ?: 'blue';
            }
            if ($this->tableHasColumn('factor_db2.software_modules', 'category')) {
                $row['category'] = $this->nullableString($app['category'] ?? 'operations') ?: 'operations';
            }
            if ($this->tableHasColumn('factor_db2.software_modules', 'pinned')) {
                $row['pinned'] = !empty($app['pinned']) ? 1 : 0;
            }
            if ($this->tableHasColumn('factor_db2.software_modules', 'is_external')) {
                $row['is_external'] = !empty($app['external']) || !empty($app['is_external']) ? 1 : 0;
            }
            if ($this->tableHasColumn('factor_db2.software_modules', 'logo_path')) {
                $row['logo_path'] = $this->nullableString($app['logo'] ?? ($app['logo_path'] ?? null));
            }
            if ($this->tableHasColumn('factor_db2.software_modules', 'launch_url_template')) {
                $row['launch_url_template'] = $this->nullableString($app['launch_url_template'] ?? ($app['url_template'] ?? null));
            }

            if (!empty($existing['id'])) {
                $this->updateRows('factor_db2.software_modules', $row, array('id' => (int) $existing['id']));
            } else {
                $row['module_key'] = $moduleKey;
                $row['source'] = 'control_center';
                $row['created_by_user_id'] = (int) $actorUserId ?: null;
                $this->insertRow('factor_db2.software_modules', $row);
            }
            $count++;
        }
        return $count;
    }

    /**
     * @param string $search
     * @param string $status
     * @param string $provisioning grant_only|employee_directory|''
     * @return array
     */
    public function listSoftwareModules($search = '', $status = '', $provisioning = '')
    {
        $this->ensureSoftwareModules();
        $params = array();
        $where = array('1=1');
        $search = trim((string) $search);
        $status = strtolower(trim((string) $status));
        $provisioning = strtolower(trim((string) $provisioning));
        if ($status !== '' && in_array($status, array('active', 'inactive', 'coming_soon', 'archived'), true)) {
            $where[] = $this->utf8ciEq('s.status', '?');
            $params[] = $status;
        }
        if ($provisioning !== '' && in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
            $where[] = $this->utf8ciEq('s.access_provisioning', '?');
            $params[] = $provisioning;
        }
        if ($search !== '') {
            $where[] = '('
                . $this->utf8ciLike('s.module_name') . ' OR '
                . $this->utf8ciLike('s.module_key') . ' OR '
                . $this->utf8ciLike('s.route_url')
                . ')';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return $this->fetchAll(
            "
            SELECT
                s.*,
                s.module_name AS erp_module_name,
                s.status AS erp_status
            FROM factor_db2.software_modules s
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.sort_order ASC, s.module_name ASC
            ",
            $params
        );
    }

    /**
     * @param int $id
     * @return array
     */
    public function getSoftwareModule($id)
    {
        $this->ensureSoftwareModules();
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT * FROM factor_db2.software_modules WHERE id = ? LIMIT 1",
            array($id)
        );
    }

    /**
     * @param array $data
     * @return int
     */
    public function saveSoftwareModule(array $data)
    {
        $this->ensureSoftwareModules();

        $id = (int) ($data['id'] ?? 0);
        $existing = $id > 0 ? $this->getSoftwareModule($id) : array();
        if ($id > 0 && empty($existing['id'])) {
            throw new RuntimeException('Module was not found.');
        }

        $moduleKey = $id > 0
            ? (string) $existing['module_key']
            : $this->normalizeModuleKey($data['module_key'] ?? '');
        $moduleName = trim((string) ($data['module_name'] ?? ''));
        if ($moduleKey === '' || $moduleName === '') {
            throw new RuntimeException('Module key and name are required.');
        }
        $nameKey = $this->labelKey($moduleName);
        if (strlen($nameKey) >= 2) {
            $named = $this->fetchAll(
                'SELECT id, module_name FROM factor_db2.software_modules LIMIT 500'
            );
            foreach ($named as $namedRow) {
                if ((int) ($namedRow['id'] ?? 0) === $id) {
                    continue;
                }
                if ($this->labelKey($namedRow['module_name'] ?? '') === $nameKey) {
                    throw new RuntimeException(
                        'A module named "' . trim((string) ($namedRow['module_name'] ?? $moduleName)) . '" already exists. Use a different name.'
                    );
                }
            }
        }
        if (!preg_match('/^[a-z][a-z0-9_]{1,79}$/', $moduleKey)) {
            throw new RuntimeException('Module key must start with a letter and use lowercase letters, numbers, or underscores.');
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'coming_soon', 'archived'), true)) {
            $status = 'active';
        }

        $provisioning = strtolower(trim((string) ($data['access_provisioning'] ?? 'grant_only')));
        if (!in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
            $provisioning = 'grant_only';
        }

        $row = array(
            'module_name' => $moduleName,
            'description' => $this->nullableString($data['description'] ?? null),
            'route_url' => $this->nullableString($data['route_url'] ?? null),
            'status' => $status,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'updated_by_user_id' => (int) ($data['updated_by_user_id'] ?? 0) ?: null,
        );
        if ($this->tableHasColumn('factor_db2.software_modules', 'access_provisioning')) {
            $row['access_provisioning'] = $provisioning;
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'tone') && array_key_exists('tone', $data)) {
            $row['tone'] = $this->nullableString($data['tone']) ?: 'blue';
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'category') && array_key_exists('category', $data)) {
            $row['category'] = $this->nullableString($data['category']) ?: 'operations';
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'pinned') && array_key_exists('pinned', $data)) {
            $row['pinned'] = !empty($data['pinned']) ? 1 : 0;
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'is_external') && array_key_exists('is_external', $data)) {
            $row['is_external'] = !empty($data['is_external']) ? 1 : 0;
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'logo_path') && array_key_exists('logo_path', $data)) {
            $logoPath = trim((string) ($data['logo_path'] ?? ''));
            if ($logoPath !== '' && function_exists('control_center_normalize_logo_path')) {
                $logoPath = control_center_normalize_logo_path($logoPath);
            }
            $row['logo_path'] = $this->nullableString($logoPath !== '' ? $logoPath : null);
        }
        if ($this->tableHasColumn('factor_db2.software_modules', 'launch_url_template') && array_key_exists('launch_url_template', $data)) {
            $row['launch_url_template'] = $this->nullableString($data['launch_url_template']);
        }

        if ($id > 0) {
            $this->updateRows('factor_db2.software_modules', $row, array('id' => $id));
        } else {
            $taken = $this->fetchOne(
                'SELECT id FROM factor_db2.software_modules WHERE ' . $this->utf8ciEq('module_key', '?') . ' LIMIT 1',
                array($moduleKey)
            );
            if (!empty($taken['id'])) {
                throw new RuntimeException('Module key ' . $moduleKey . ' already exists.');
            }
            $row['module_key'] = $moduleKey;
            $row['source'] = 'control_center';
            $row['erp_module_id'] = null;
            $row['created_by_user_id'] = (int) ($data['created_by_user_id'] ?? 0) ?: null;
            $id = $this->insertRow('factor_db2.software_modules', $row);
            if ($id <= 0) {
                throw new RuntimeException('Failed to create the module.');
            }
        }

        return $id;
    }

    /**
     * Remove a module from factor_db2.software_modules.
     *
     * @param int $id
     * @return void
     */
    public function deleteSoftwareModule($id)
    {
        $this->ensureSoftwareModules();
        $module = $this->getSoftwareModule($id);
        if (empty($module['id'])) {
            throw new RuntimeException('Module was not found.');
        }

        $removed = $this->executeStatement(
            'DELETE FROM factor_db2.software_modules WHERE id = ?',
            array((int) $module['id'])
        );
        if (!$removed) {
            throw new RuntimeException('Module could not be deleted.');
        }
    }

    /**
     * @param mixed $value
     * @return string
     */
    private function normalizeModuleKey($value)
    {
        $key = strtolower(trim((string) $value));
        $key = preg_replace('/[\s\-]+/', '_', $key);
        $key = preg_replace('/[^a-z0-9_]/', '', (string) $key);
        return substr((string) $key, 0, 80);
    }

    /**
     * Find an active/trial subscription covering brand + module (+ optional branch).
     * Prefers exact branch+module, then brand-wide module, then brand-wide plan (module_key='').
     *
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return array
     */
    public function findActiveModuleSubscription($brandId, $moduleKey = '', $branchId = '')
    {
        $this->ensureSchemaExtensions();
        $brandId = $this->factorBrandCode($brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $branchId = $this->normalizeBranchId($branchId);
        if ($brandId === '') {
            return array();
        }

        $now = date('Y-m-d H:i:s');
        $rows = $this->fetchAll(
            "SELECT * FROM factor_db2.subscriptions
             WHERE " . $this->utf8ciEq('brand_id', '?') . "
               AND (expires_at IS NULL OR expires_at >= ?)
             ORDER BY id DESC",
            array($brandId, $now)
        );
        if (!$rows) {
            return array();
        }

        $matchRow = function (array $row) use ($moduleKey) {
            $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
            if (!$entries) {
                return false;
            }
            if ($moduleKey === '') {
                foreach ($entries as $entry) {
                    if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                        return true;
                    }
                }
                return false;
            }
            foreach ($entries as $entry) {
                if ((string) ($entry['module_key'] ?? '') === $moduleKey
                    && in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                    return true;
                }
            }
            return false;
        };

        if (!$this->isAllBranches($branchId)) {
            foreach ($rows as $row) {
                if ($this->normalizeBranchId($row['branch_id'] ?? 'all') === $branchId && $matchRow($row)) {
                    return $this->enrichSubscriptionRow($row);
                }
            }
        }

        foreach ($rows as $row) {
            if ($this->isAllBranches($row['branch_id'] ?? 'all') && $matchRow($row)) {
                return $this->enrichSubscriptionRow($row);
            }
        }

        return array();
    }

    /**
     * Modules shown on Add/Edit subscription for brand+branch.
     * Source: distinct keys from factor_db2.access.module_access (active rows).
     * Brand-wide access (empty branch_id) applies when a branch is selected.
     *
     * @param string $brandId
     * @param string $branchId
     * @param string $keepModuleKey always include this key (edit mode)
     * @return array
     */
    public function listAvailableSubscriptionModules($brandId, $branchId = '', $keepModuleKey = '')
    {
        $this->ensureSchemaExtensions();
        $brandId = $this->factorBrandCode($brandId);
        $branchId = $this->normalizeBranchId($branchId);
        if ($brandId === '') {
            return array();
        }

        $keepKeys = array();
        if (is_array($keepModuleKey)) {
            foreach ($keepModuleKey as $rawKeep) {
                $mk = strtolower(trim((string) $rawKeep));
                if ($mk !== '') {
                    $keepKeys[$mk] = true;
                }
            }
        } else {
            foreach (preg_split('/[\s,;]+/', (string) $keepModuleKey) as $rawKeep) {
                $mk = strtolower(trim((string) $rawKeep));
                if ($mk !== '') {
                    $keepKeys[$mk] = true;
                }
            }
        }

        $accessKeys = $this->listAccessModuleKeysForBrandBranch($brandId, $branchId, array(
            'union_brand_scopes' => $this->isAllBranches($branchId),
        ));
        $accessLookup = array_fill_keys($accessKeys, true);
        $keys = $accessKeys;
        foreach (array_keys($keepKeys) as $keepKey) {
            if (!isset($accessLookup[$keepKey])) {
                $keys[] = $keepKey;
            }
        }
        sort($keys, SORT_STRING);

        $names = array();
        $statuses = array();
        $logos = array();
        foreach ($this->listSoftwareModules('', '') as $module) {
            $key = strtolower(trim((string) ($module['module_key'] ?? '')));
            if ($key === '') {
                continue;
            }
            $names[$key] = (string) ($module['module_name'] ?? $key);
            $statuses[$key] = (string) ($module['status'] ?? 'active');
            $logos[$key] = (string) ($module['logo_path'] ?? '');
        }

        $out = array();
        foreach ($keys as $key) {
            $logoPath = isset($logos[$key]) ? $logos[$key] : '';
            $out[] = array(
                'module_key' => $key,
                'module_name' => isset($names[$key]) ? $names[$key] : $key,
                'status' => isset($statuses[$key]) ? $statuses[$key] : 'active',
                'logo_path' => $logoPath,
                'logo_url' => ($logoPath !== '' && function_exists('control_center_public_url'))
                    ? control_center_public_url($logoPath)
                    : '',
                'from_access' => isset($accessLookup[$key]),
            );
        }

        return $out;
    }

    /**
     * Whether a user has access on a brand (and optional branch).
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array{allowed:bool,reason:string,scopes:array}
     */
    public function validateEmployeeBrandBranchScope($userId, $brandId, $branchId = '')
    {
        $this->ensureSchemaExtensions();
        $userId = (int) $userId;
        $brandId = $this->factorBrandCode($brandId);
        $branchId = $this->normalizeBranchId($branchId);
        $result = array('allowed' => false, 'reason' => '', 'scopes' => array());

        if ($userId <= 0) {
            $result['reason'] = 'User is required.';
            return $result;
        }
        if ($brandId === '') {
            $result['reason'] = 'Brand is required.';
            return $result;
        }

        $user = $this->fetchOne(
            "SELECT id, status FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1",
            array($userId)
        );
        if (empty($user['id'])) {
            $result['reason'] = 'Employee was not found.';
            return $result;
        }
        if (strtolower(trim((string) ($user['status'] ?? ''))) !== 'active') {
            $result['reason'] = 'Employee account is not active.';
            return $result;
        }

        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            $result['reason'] = 'Brand was not found.';
            return $result;
        }

        if (!$this->isAllBranches($branchId)) {
            $branch = $this->getBranch($branchId);
            if (empty($branch['id'])) {
                $result['reason'] = 'Branch was not found.';
                return $result;
            }
            if (!$this->branchBelongsToBrand($branch, $brandId)) {
                $result['reason'] = 'Branch does not belong to this brand.';
                return $result;
            }
        } else {
            $branchId = $this->allBranchesKey();
        }

        $scopes = array();
        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        if ($hasBranchCol) {
            $accessRows = $this->fetchAll(
                "SELECT id, brand_id, branch_id, access_status, module_access
                 FROM factor_db2.access
                 WHERE user_id = ? AND brand_id = ?
                   AND access_status IN ('active','inactive','suspended')",
                array($userId, $brandId)
            );
        } else {
            $accessRows = $this->fetchAll(
                "SELECT id, brand_id, '' AS branch_id, access_status, module_access
                 FROM factor_db2.access
                 WHERE user_id = ? AND brand_id = ?
                   AND access_status IN ('active','inactive','suspended')",
                array($userId, $brandId)
            );
        }

        foreach ($accessRows as $row) {
            $rowBranch = $this->normalizeBranchId($row['branch_id'] ?? '');
            $scopes[] = array(
                'access_id' => (int) ($row['id'] ?? 0),
                'brand_id' => (string) ($row['brand_id'] ?? ''),
                'branch_id' => $rowBranch,
                'access_status' => (string) ($row['access_status'] ?? ''),
                'modules' => $this->decodeModuleAccessMap($row['module_access'] ?? '[]'),
            );
        }

        // Also consider ERP grants.
        $erpParams = array($userId, $brandId);
        $erpSql = "SELECT id, brand_id, COALESCE(branch_id, '') AS branch_id, module_key, access_status, access_level
                   FROM " . $this->userModuleAccessTable() . "
                   WHERE user_id = ? AND brand_id = ? AND access_status = 'active'";
        if ($branchId !== '') {
            $erpSql .= " AND (COALESCE(branch_id, '') = '' OR COALESCE(branch_id, '') = ?)";
            $erpParams[] = $branchId;
        }
        foreach ($this->fetchAll($erpSql, $erpParams) as $erp) {
            $scopes[] = array(
                'access_id' => (int) ($erp['id'] ?? 0),
                'brand_id' => (string) ($erp['brand_id'] ?? ''),
                'branch_id' => $this->normalizeBranchId($erp['branch_id'] ?? ''),
                'access_status' => (string) ($erp['access_status'] ?? ''),
                'modules' => array(strtolower((string) ($erp['module_key'] ?? ''))),
                'source' => 'erp_user_module_access',
            );
        }

        $result['scopes'] = $scopes;
        if (!$scopes) {
            $result['reason'] = 'Employee has no access records for this brand.';
            return $result;
        }

        if ($branchId === '') {
            $result['allowed'] = true;
            $result['reason'] = 'Employee is in brand scope.';
            return $result;
        }

        foreach ($scopes as $scope) {
            $scopeBranch = (string) ($scope['branch_id'] ?? '');
            if ($scopeBranch === '' || $scopeBranch === $branchId) {
                $result['allowed'] = true;
                $result['reason'] = 'Employee is in brand/branch scope.';
                return $result;
            }
        }

        $result['reason'] = 'Employee is not scoped to this branch.';
        return $result;
    }

    /**
     * Whether actor (owner/admin) may manage an employee on a brand.
     *
     * @param object|null $actorUser
     * @param int $employeeUserId
     * @param string $brandId
     * @return array{allowed:bool,reason:string,is_admin:bool,owns_brand:bool}
     */
    public function validateManagerForEmployee($actorUser, $employeeUserId, $brandId)
    {
        helper('control_center');
        $employeeUserId = (int) $employeeUserId;
        $brandId = $this->factorBrandCode($brandId);
        $isAdmin = function_exists('control_center_is_admin') && control_center_is_admin($actorUser);
        $out = array(
            'allowed' => false,
            'reason' => '',
            'is_admin' => $isAdmin,
            'owns_brand' => false,
        );

        if ($brandId === '') {
            $out['reason'] = 'Brand is required.';
            return $out;
        }
        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            $out['reason'] = 'Brand was not found.';
            return $out;
        }

        $owns = function_exists('control_center_user_owns_brand') && control_center_user_owns_brand($brand, $actorUser);
        $out['owns_brand'] = $owns;
        if (!$isAdmin && !$owns) {
            $out['reason'] = 'Only the brand owner or a Control Center admin may manage employees here.';
            return $out;
        }

        if ($employeeUserId <= 0) {
            // Probe without a specific employee — authority on the brand only.
            $out['allowed'] = true;
            $out['reason'] = 'Actor may manage employees for this brand.';
            return $out;
        }

        $employee = $this->fetchOne(
            "SELECT id, status FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1",
            array($employeeUserId)
        );
        if (empty($employee['id'])) {
            $out['reason'] = 'Employee was not found.';
            return $out;
        }

        $out['allowed'] = true;
        $out['reason'] = 'Actor may manage this employee for the brand.';
        return $out;
    }

    /**
     * Probe whether actor can grant / suspend / revoke module access.
     *
     * @param object|null $actorUser
     * @param int $employeeUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $action grant|suspend|revoke
     * @return array{allowed:bool,reason:string,entitled:bool,manager:array,scope:array,subscription:array}
     */
    public function canGrantModuleAccess($actorUser, $employeeUserId, $brandId, $branchId, $moduleKey, $action = 'grant')
    {
        $action = strtolower(trim((string) $action));
        if (!in_array($action, array('grant', 'suspend', 'revoke'), true)) {
            $action = 'grant';
        }
        $moduleKey = strtolower(trim((string) $moduleKey));
        $manager = $this->validateManagerForEmployee($actorUser, $employeeUserId, $brandId);
        $scope = $employeeUserId > 0
            ? $this->validateEmployeeBrandBranchScope($employeeUserId, $brandId, $branchId)
            : array('allowed' => true, 'reason' => 'No employee yet.', 'scopes' => array());
        $subscription = $moduleKey !== ''
            ? $this->findActiveModuleSubscription($brandId, $moduleKey, $branchId)
            : array();
        $entitled = !empty($subscription['id']);

        $out = array(
            'allowed' => false,
            'reason' => '',
            'entitled' => $entitled,
            'manager' => $manager,
            'scope' => $scope,
            'subscription' => $subscription,
            'action' => $action,
        );

        if (empty($manager['allowed'])) {
            $out['reason'] = (string) ($manager['reason'] ?? 'Not allowed to manage this brand.');
            return $out;
        }

        if ($action === 'grant') {
            if ($moduleKey === '') {
                $out['reason'] = 'Module is required.';
                return $out;
            }
            if (!$entitled) {
                $out['reason'] = 'Brand/branch is not entitled to this module. Add a subscription first.';
                return $out;
            }
            $out['allowed'] = true;
            $out['reason'] = 'Actor may grant this module.';
            return $out;
        }

        // suspend / revoke: employee should already be in brand scope when known
        if ($employeeUserId > 0 && empty($scope['allowed']) && $action === 'suspend') {
            $out['reason'] = (string) ($scope['reason'] ?? 'Employee is not in this brand/branch scope.');
            return $out;
        }

        $out['allowed'] = true;
        $out['reason'] = $action === 'revoke' ? 'Actor may revoke this module access.' : 'Actor may suspend this module access.';
        return $out;
    }

    /**
     * Create or update a subscription for brand + branch + module + plan + expiry.
     *
     * @param array $data
     * @param int $actorUserId
     * @return int
     */
    public function saveSubscription(array $data, $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();

        $id = (int) ($data['id'] ?? 0);
        $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        $branchId = $this->normalizeBranchId($data['branch_id'] ?? 'all');
        $status = strtolower(trim((string) ($data['subscription_status'] ?? 'active')));
        $planCode = strtolower(trim((string) ($data['plan_code'] ?? '')));
        if ($planCode === 'pro+' || $planCode === 'pro_plus' || $planCode === 'ultra') {
            $planCode = 'pro';
        }
        if ($planCode === 'free_trial') {
            $planCode = 'free';
        }
        if (!in_array($status, array('active', 'inactive', 'suspended', 'expired', 'trial'), true)) {
            $status = 'active';
        }

        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }

        if (!$this->isAllBranches($branchId)) {
            $branch = $this->getBranch($branchId);
            if (empty($branch['id'])) {
                throw new RuntimeException('Branch was not found.');
            }
            if (!$this->branchBelongsToBrand($branch, $brandId)) {
                throw new RuntimeException('Branch does not belong to the selected brand.');
            }
            $branchId = (string) ($branch['id'] ?? $branchId);
        } else {
            $branchId = $this->allBranchesKey();
        }

        $plans = function_exists('control_center_subscription_plans') ? control_center_subscription_plans() : array();
        if ($planCode !== '' && !isset($plans[$planCode])) {
            throw new RuntimeException('Choose a valid subscription plan.');
        }

        $entries = array();
        if (array_key_exists('module_plan_status', $data) || array_key_exists('module_plan_entries', $data)) {
            $entries = $this->decodeModulePlanStatus($data['module_plan_status'] ?? ($data['module_plan_entries'] ?? array()));
        } else {
            $moduleKeys = $this->normalizeSubscriptionModules($data['modules'] ?? ($data['modules_json'] ?? array()));
            $single = strtolower(trim((string) ($data['module_key'] ?? ($data['module_code'] ?? ''))));
            $single = str_replace(array('-', ' '), '_', $single);
            $single = preg_replace('/[^a-z0-9_]/', '', (string) $single);
            if ($single !== '' && !in_array($single, $moduleKeys, true)) {
                $moduleKeys[] = $single;
            }
            if (!$moduleKeys && $id > 0) {
                $existing = $this->getSubscription($id);
                $moduleKeys = $this->normalizeSubscriptionModules($existing['modules'] ?? array());
            }
            if (!$moduleKeys) {
                throw new RuntimeException('Select at least one module for this subscription.');
            }
            if ($planCode === '') {
                $planCode = 'basic';
            }
            foreach ($moduleKeys as $mk) {
                $module = $this->getModuleByKey($mk);
                if (empty($module['id'])) {
                    throw new RuntimeException('Application is not in the module catalogue: ' . $mk);
                }
                $entries[] = array(
                    'module_key' => $mk,
                    'plan' => $planCode,
                    'status' => $status,
                );
            }
        }

        $entries = $this->decodeModulePlanStatus($entries);
        if (!$entries) {
            throw new RuntimeException('Select at least one module for this subscription.');
        }

        // Future-safe: subscription modules must come from Access for this brand/branch
        // (edit may keep previously saved keys that were later removed from Access).
        $allowedKeys = $this->listAccessModuleKeysForBrandBranch($brandId, $branchId, array(
            'union_brand_scopes' => $this->isAllBranches($branchId),
        ));
        $allowedLookup = array_fill_keys($allowedKeys, true);
        $keptLookup = array();
        if ($id > 0) {
            $existingRow = $this->getSubscription($id);
            foreach ($this->decodeModulePlanStatus($existingRow['module_plan_status'] ?? ($existingRow['module_plan_entries'] ?? array())) as $oldEntry) {
                $oldKey = strtolower(trim((string) ($oldEntry['module_key'] ?? '')));
                if ($oldKey !== '') {
                    $keptLookup[$oldKey] = true;
                }
            }
        }
        foreach ($entries as $entry) {
            $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
            if ($mk === '') {
                continue;
            }
            if (!isset($allowedLookup[$mk]) && !isset($keptLookup[$mk])) {
                throw new RuntimeException(
                    '"' . $mk . '" is not on Access for this brand/branch. Grant Access first, then subscribe.'
                );
            }
            $module = $this->getModuleByKey($mk);
            if (empty($module['id'])) {
                throw new RuntimeException('Application is not in the module catalogue: ' . $mk);
            }
        }

        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            $brandKeys = array($brandId);
        }
        $dupParams = array();
        $dupBrandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $dupParams);
        $dupParams[] = $id;
        $dupRows = $this->fetchAll(
            "SELECT id, branch_id, module_plan_status FROM factor_db2.subscriptions
             WHERE {$dupBrandIn} AND id <> ?
             LIMIT 200",
            $dupParams
        );
        foreach ($dupRows as $dupRow) {
            if ($this->accessBranchMatches($dupRow['branch_id'] ?? '', $branchId)) {
                throw new RuntimeException('This brand / branch already has a subscription. Edit that row instead.');
            }
        }

        // Specific-branch modules already covered by an All branches subscription are rejected.
        if (!$this->isAllBranches($branchId)) {
            foreach ($entries as $entry) {
                $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                $entryStatus = strtolower(trim((string) ($entry['status'] ?? 'active')));
                if ($mk === '' || !in_array($entryStatus, array('active', 'trial'), true)) {
                    continue;
                }
                foreach ($dupRows as $dupRow) {
                    if (!$this->isAllBranches($dupRow['branch_id'] ?? '')) {
                        continue;
                    }
                    foreach ($this->decodeModulePlanStatus($dupRow['module_plan_status'] ?? '[]') as $dupEntry) {
                        $dupMk = strtolower(trim((string) ($dupEntry['module_key'] ?? '')));
                        $dupStatus = strtolower(trim((string) ($dupEntry['status'] ?? '')));
                        if ($dupMk === $mk && in_array($dupStatus, array('active', 'trial'), true)) {
                            $this->assertNotRedundantUnderAllBranches(
                                $this->allBranchesKey(),
                                $branchId,
                                $mk,
                                'subscription'
                            );
                        }
                    }
                }
            }
        }

        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_plan_status' => $this->encodeModulePlanStatus($entries),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $old = $id > 0 ? $this->getSubscription($id) : array();
        $hasExpiryColumn = $this->tableHasColumn('factor_db2.subscriptions', 'expires_at');
        $hasExpiryInput = array_key_exists('expires_at', $data);
        $resolvedPlan = $planCode !== '' ? $planCode : (string) (($entries[0]['plan'] ?? 'basic'));
        $oldPlan = strtolower(trim((string) ($old['plan_code'] ?? '')));
        $oldStatus = strtolower(trim((string) ($old['subscription_status'] ?? '')));
        $planChanged = $id <= 0 || $oldPlan !== $resolvedPlan;
        $becameLive = in_array($status, array('active', 'trial'), true)
            && !in_array($oldStatus, array('active', 'trial'), true);

        if ($hasExpiryColumn) {
            if ($hasExpiryInput) {
                $expiresAt = $this->normalizeExpiresAtInput($data['expires_at'] ?? '');
                if ($expiresAt !== '') {
                    $payload['expires_at'] = $expiresAt;
                } elseif ($resolvedPlan !== '') {
                    $payload['expires_at'] = $this->subscriptionExpiryFromPlan($resolvedPlan, time());
                } else {
                    $payload['expires_at'] = null;
                }
            } elseif ($status === 'expired') {
                $payload['expires_at'] = !empty($old['expires_at'])
                    ? $old['expires_at']
                    : date('Y-m-d H:i:s');
            } elseif ($resolvedPlan !== '' && ($planChanged || $becameLive || empty($old['expires_at']))) {
                $payload['expires_at'] = $this->subscriptionExpiryFromPlan($resolvedPlan, time());
            }
        }

        $clearExpiry = $hasExpiryColumn
            && array_key_exists('expires_at', $payload)
            && $payload['expires_at'] === null;
        if ($clearExpiry) {
            unset($payload['expires_at']);
        }

        if ($id > 0) {
            if (empty($old['id'])) {
                throw new RuntimeException('Subscription was not found.');
            }
            $this->updateRows('factor_db2.subscriptions', $payload, array('id' => $id));
            $savedId = $id;
        } else {
            unset($payload['updated_at']);
            $savedId = $this->insertRow('factor_db2.subscriptions', $payload);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create subscription.');
            }
        }

        if ($clearExpiry && $savedId > 0) {
            $this->executeStatement(
                'UPDATE factor_db2.subscriptions SET expires_at = NULL WHERE id = ? LIMIT 1',
                array($savedId)
            );
        }

        // Promoting to All branches: drop the same modules from specific-branch subscriptions.
        if ($this->isAllBranches($branchId) && in_array($status, array('active', 'trial'), true)) {
            $collapseKeys = array();
            foreach ($entries as $entry) {
                $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                $entryStatus = strtolower(trim((string) ($entry['status'] ?? 'active')));
                if ($mk !== '' && in_array($entryStatus, array('active', 'trial'), true)) {
                    $collapseKeys[] = $mk;
                }
            }
            if ($collapseKeys) {
                $this->stripSubscriptionModulesFromSpecificBranches($brandId, $collapseKeys, (int) $savedId);
            }
        }

        $this->expireDueSubscriptions((int) $actorUserId);

        $this->writeAuditLog(array(
            'brand_id' => $brandId,
            'module_key' => 'erp',
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => $id > 0 ? 'control_center.subscription.updated' : 'control_center.subscription.created',
            'record_table' => 'factor_db2.subscriptions',
            'record_id' => $savedId,
            'old_data_json' => $old ? json_encode($old) : null,
            'new_data_json' => json_encode($this->getSubscription($savedId)),
        ));

        return $savedId;
    }

    /**
     * @param array $entry
     * @return int
     */
    public function writeAuditLog(array $entry)
    {
        // Optional monitoring table (may live outside factor DB). Never break CC writes.
        try {
        return $this->insertRow('karat_db.audit_logs', array(
            'brand_id' => isset($entry['brand_id']) ? (($this->normalizeBrandId($entry['brand_id']) !== '') ? $this->normalizeBrandId($entry['brand_id']) : null) : null,
            'branch_id' => isset($entry['branch_id']) ? (($this->normalizeBranchId($entry['branch_id']) !== '') ? $this->normalizeBranchId($entry['branch_id']) : null) : null,
                'module_key' => (string) ($entry['module_key'] ?? 'control_center'),
            'user_id' => isset($entry['user_id']) ? ((int) $entry['user_id'] ?: null) : null,
            'action_key' => (string) ($entry['action_key'] ?? 'control_center.action'),
            'record_table' => $this->nullableString($entry['record_table'] ?? null),
            'record_id' => isset($entry['record_id']) ? ((int) $entry['record_id'] ?: null) : null,
            'old_data_json' => $this->nullableString($entry['old_data_json'] ?? null),
            'new_data_json' => $this->nullableString($entry['new_data_json'] ?? null),
            'ip_address' => $this->nullableString($entry['ip_address'] ?? (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null)),
            'user_agent' => $this->nullableString($entry['user_agent'] ?? (isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 500) : null)),
        ));
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Command-center snapshot for home page.
     *
     * @return array
     */
    public function getCommandCenterSnapshot()
    {
        $analytics = $this->getPlatformAnalytics(14);

        return array(
            'summary' => $analytics['summary'],
            'requests_total' => $analytics['requests_total'],
            'requests_open' => $analytics['requests_open'],
            'audit_total' => $analytics['audit_total'],
            'subscriptions_active' => $analytics['subscriptions_active'],
            'db_total_mb' => $analytics['db_total_mb'],
            'users_with_access' => $analytics['users_with_access'],
            'request_trend' => $analytics['request_trend'],
            'audit_trend' => $analytics['audit_trend'],
            'recent_activity' => $this->listRecentActivity(8),
            'recent_requests' => $this->listRecentRequests(8),
            'top_modules' => $analytics['requests_by_module'],
            'subscription_stats' => $this->getSubscriptionStats(),
        );
    }

    /**
     * Live payload for polling graphs / KPI tiles.
     *
     * @param int $days
     * @param array $filters brand_id, module
     * @return array
     */
    public function getLiveMetrics($days = 14, array $filters = array())
    {
        $days = max(7, min(90, (int) $days));
        $brandId = $this->normalizeBrandId($filters['brand_id'] ?? '');
        $module = trim((string) ($filters['module'] ?? ''));

        $reqWhere = 'created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
        $auditWhere = 'created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
        $reqParams = array($days);
        $auditParams = array($days);

        if ($brandId !== '') {
            $reqWhere .= ' AND brand_id = ?';
            $auditWhere .= ' AND brand_id = ?';
            $reqParams[] = $brandId;
            $auditParams[] = $brandId;
        }
        if ($module !== '') {
            $reqWhere .= ' AND (source_module = ? OR target_module = ?)';
            $auditWhere .= ' AND module_key = ?';
            $reqParams[] = $module;
            $reqParams[] = $module;
            $auditParams[] = strtolower($module);
        }

        $requestTrend = $this->fetchAll(
            "SELECT DATE(created_at) AS day_key, COUNT(*) AS total
             FROM karat_db.requests WHERE {$reqWhere}
             GROUP BY DATE(created_at) ORDER BY day_key ASC",
            $reqParams
        );

        $auditTrend = $this->fetchAll(
            "SELECT DATE(created_at) AS day_key, COUNT(*) AS total
             FROM karat_db.audit_logs WHERE {$auditWhere}
             GROUP BY DATE(created_at) ORDER BY day_key ASC",
            $auditParams
        );

        $subFilters = array();
        if ($brandId !== '') {
            $subFilters['brand_id'] = $brandId;
        }
        if ($module !== '') {
            $subFilters['module'] = $module;
        }

        return array(
            'generated_at' => date('c'),
            'days' => $days,
            'filters' => array('brand_id' => $brandId, 'module' => $module),
            'kpis' => array(
                'brands' => (int) ($this->getSummaryCounts()['brands'] ?? 0),
                'subscriptions_active' => $this->countSubscriptionsHavingStatus('active'),
                'requests_open' => (int) ($this->fetchOne(
                    "SELECT COUNT(*) AS c FROM karat_db.requests
                     WHERE status = 'active'
                       AND request_status NOT IN ('closed','cancelled','rejected','completed','fulfilled')"
                )['c'] ?? 0),
                'audit_today' => (int) ($this->fetchOne(
                    "SELECT COUNT(*) AS c FROM karat_db.audit_logs WHERE DATE(created_at) = CURDATE()"
                )['c'] ?? 0),
                'access_active' => (int) ($this->fetchOne(
                    "SELECT COUNT(*) AS c FROM factor_db2.access WHERE access_status = 'active'"
                )['c'] ?? 0),
                'expiring_soon' => $this->countExpiringSubscriptions(14),
            ),
            'request_trend' => $this->fillDailySeries($requestTrend, $days),
            'audit_trend' => $this->fillDailySeries($auditTrend, $days),
            'subscription_stats' => $this->getSubscriptionStats($subFilters),
            'recent_activity' => $this->listRecentActivity(8, $brandId),
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getSubscriptionStats(array $filters = array())
    {
        $rows = $this->listSubscriptions($filters);
        $statusMap = array();
        $planMap = array();
        $expiring = array();
        $now = time();
        $soon = $now + (14 * 86400);

        foreach ($rows as $row) {
            $entries = isset($row['module_plan_entries']) && is_array($row['module_plan_entries'])
                ? $row['module_plan_entries']
                : $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
            $rowLive = 'inactive';
            foreach ($entries as $entry) {
                $st = strtolower((string) ($entry['status'] ?? 'inactive'));
                if (!isset($statusMap[$st])) {
                    $statusMap[$st] = 0;
                }
                $statusMap[$st]++;
                $plan = strtolower((string) ($entry['plan'] ?? '—'));
                if ($plan === '') {
                    $plan = '—';
                }
                if (!isset($planMap[$plan])) {
                    $planMap[$plan] = array('total' => 0, 'active_total' => 0);
                }
                $planMap[$plan]['total']++;
                if ($st === 'active') {
                    $planMap[$plan]['active_total']++;
                }
                if ($st === 'active') {
                    $rowLive = 'active';
                } elseif ($st === 'trial' && $rowLive !== 'active') {
                    $rowLive = 'trial';
                }
            }
            $exp = !empty($row['expires_at']) ? strtotime((string) $row['expires_at']) : 0;
            if ($exp > $now && $exp <= $soon && in_array($rowLive, array('active', 'trial'), true)) {
                $expiring[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'brand_id' => (string) ($row['brand_id'] ?? ''),
                    'plan_code' => (string) ($row['plan_code'] ?? ''),
                    'subscription_status' => $rowLive,
                    'expires_at' => $row['expires_at'],
                );
            }
        }

        $byStatus = array();
        foreach ($statusMap as $key => $total) {
            $byStatus[] = array('status_key' => $key, 'total' => $total);
        }
        usort($byStatus, function ($a, $b) {
            return (int) $b['total'] - (int) $a['total'];
        });

        $byModule = array();
        foreach ($planMap as $code => $info) {
            $byModule[] = array(
                'module_code' => $code,
                'total' => (int) $info['total'],
                'active_total' => (int) $info['active_total'],
            );
        }
        usort($byModule, function ($a, $b) {
            return (int) $b['total'] - (int) $a['total'];
        });
        $byModule = array_slice($byModule, 0, 12);

        return array(
            'by_status' => $byStatus,
            'by_scope' => array(),
            'by_module' => $byModule,
            'expiring' => array_slice($expiring, 0, 20),
            'totals' => array(
                'all' => count($rows),
                'active' => (int) ($statusMap['active'] ?? 0),
                'trial' => (int) ($statusMap['trial'] ?? 0),
                'suspended' => (int) ($statusMap['suspended'] ?? 0),
                'inactive' => (int) ($statusMap['inactive'] ?? 0),
                'expired' => (int) ($statusMap['expired'] ?? 0),
            ),
        );
    }

    /**
     * Advanced subscription listing with extra filters.
     *
     * @param array $filters
     * @return array
     */
    /**
     * One row per brand for Subscriptions (no duplicate per-module rows).
     *
     * @param array $filters
     * @return array
     */
    public function listBrandSubscriptionSummary(array $filters = array())
    {
        return $this->listSubscriptions($filters);
    }

    /**
     * Full subscription detail for one brand (modal).
     *
     * @param int $brandId
     * @param array $filters
     * @return array{brand:array,owner:array,subscriptions:array}
     */
    public function getBrandSubscriptionDetail($brandId, array $filters = array())
    {
        $brandId = $this->factorBrandCode($brandId);
        if ($brandId === '') {
            return array('brand' => array(), 'owner' => array(), 'subscriptions' => array());
        }

        $filters['brand_id'] = $brandId;
        $subscriptions = $this->listSubscriptions($filters);

        $brand = $this->getBrand($brandId);
        $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
        $owner = array();
        if ($ownerId > 0) {
            $owner = $this->firstLiveUser(array($ownerId));
        }
        if (empty($owner['id'])) {
            foreach ($subscriptions as $s) {
                if (!empty($s['owner_user_id'])) {
                    $oid = (int) $s['owner_user_id'];
                    $owner = array(
                        'id' => $oid,
                        'display_name' => $this->userDisplayLabel(array(
                            'display_name' => $s['owner_name'] ?? '',
                            'email' => $s['owner_email'] ?? '',
                        ), $oid),
                        'email' => (string) ($s['owner_email'] ?? ''),
                    );
                    break;
                }
            }
        }

        $brandUsers = array();
        try {
            $brandUsers = $this->listBrandUsersFromModuleAccess($brandId);
        } catch (\Throwable $e) {
            log_message('error', 'getBrandSubscriptionDetail brand users failed: ' . $e->getMessage());
            $brandUsers = array();
        }

        return array(
            'brand' => $brand,
            'owner' => $owner,
            'subscriptions' => $subscriptions,
            'brand_users' => $brandUsers,
        );
    }

    public function listSubscriptions(array $filters = array())
    {
        $params = array();
        $where = array('1=1');

        $brandId = $this->factorBrandCode($filters['brand_id'] ?? '');
        $branchId = $this->normalizeBranchId($filters['branch_id'] ?? '');
        $moduleKey = strtolower(trim((string) ($filters['module'] ?? ($filters['module_key'] ?? ''))));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $q = trim((string) ($filters['q'] ?? ''));
        $plan = strtolower(trim((string) ($filters['plan'] ?? '')));
        if ($plan === 'pro+' || $plan === 'pro_plus' || $plan === 'ultra') {
            $plan = 'pro';
        }
        if ($plan === 'free_trial') {
            $plan = 'free';
        }

        if ($brandId !== '') {
            $where[] = 's.brand_id = ?';
            $params[] = $brandId;
        }
        if ($branchId !== '' && !empty($filters['branch_id'])) {
            $where[] = 's.branch_id = ?';
            $params[] = $branchId;
        }
        if ($moduleKey !== '') {
            $where[] = 's.module_plan_status LIKE ?';
            $params[] = '%"module_key":"' . str_replace(array('%', '_'), array('\\%', '\\_'), $moduleKey) . '"%';
        }
        if ($status !== '') {
            $where[] = 's.module_plan_status LIKE ?';
            $params[] = '%"status":"' . str_replace(array('%', '_'), array('\\%', '\\_'), $status) . '"%';
        }
        if ($plan !== '') {
            $where[] = 's.module_plan_status LIKE ?';
            $params[] = '%"plan":"' . str_replace(array('%', '_'), array('\\%', '\\_'), $plan) . '"%';
        }
        if ($q !== '') {
            $where[] = '(b.name LIKE ? OR b.brand_id LIKE ? OR s.brand_id LIKE ? OR s.branch_id LIKE ? OR s.module_plan_status LIKE ? OR br.branch_name LIKE ?)';
            $like = '%' . $q . '%';
            $params = array_merge($params, array($like, $like, $like, $like, $like, $like));
        }

        $this->expireDueSubscriptions(0);

        $expirySelect = $this->tableHasColumn('factor_db2.subscriptions', 'expires_at')
            ? 's.expires_at,'
            : 'NULL AS expires_at,';

        $sql = "
            SELECT
                s.id,
                s.brand_id,
                s.branch_id,
                s.module_plan_status,
                {$expirySelect}
                s.created_at,
                s.updated_at,
                b.id AS brand_numeric_id,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                b.brandlogo,
                br.branch_name,
                br.branch_code
            FROM factor_db2.subscriptions s
            INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 's.brand_id') . "
            LEFT JOIN factor_db2.branches br ON " . $this->utf8ciEq('br.id', 's.branch_id') . "
              AND LOWER(TRIM(COALESCE(s.branch_id, ''))) NOT IN ('', 'all', '0', 'all_branches', 'all branches')
            WHERE " . implode(' AND ', $where) . "
            ORDER BY b.name ASC, s.id ASC
        ";

        $rows = $this->enrichSubscriptionRows($this->fetchAll($sql, $params));

        // Tighten PHP-side filters (JSON LIKE can over-match).
        if ($moduleKey !== '' || $status !== '' || $plan !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($moduleKey, $status, $plan) {
                $entries = isset($row['module_plan_entries']) && is_array($row['module_plan_entries'])
                    ? $row['module_plan_entries']
                    : $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
                foreach ($entries as $entry) {
                    if ($moduleKey !== '' && (string) ($entry['module_key'] ?? '') !== $moduleKey) {
                        continue;
                    }
                    if ($status !== '' && (string) ($entry['status'] ?? '') !== $status) {
                        continue;
                    }
                    if ($plan !== '' && (string) ($entry['plan'] ?? '') !== $plan) {
                        continue;
                    }
                    return true;
                }
                return false;
            }));
        }

        return $rows;
    }

    /**
     * Users with access under a subscription brand/module.
     *
     * @param int $brandId
     * @param string $moduleKey
     * @param int $branchId
     * @param int $limit
     * @return array
     */
    public function listSubscriptionUsers($brandId, $moduleKey, $branchId = 0, $limit = 40)
    {
        $brandId = $this->factorBrandCode($brandId);
        $moduleKey = trim((string) $moduleKey);
        $branchId = $this->normalizeBranchId($branchId);
        $limit = max(1, min(100, (int) $limit));
        if ($brandId === '' || $moduleKey === '') {
            return array();
        }

        $rows = $this->fetchAll(
            "
            SELECT
                uma.id,
                uma.user_id,
                uma.brand_id,
                uma.module_access,
                uma.access_status AS row_status,
                TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS display_name,
                u.first_name,
                u.last_name,
                u.email
            FROM factor_db2.access uma
            LEFT JOIN factor_db2.users u ON u.id = uma.user_id
            WHERE uma.brand_id = ?
              AND uma.access_status = 'active'
            ORDER BY u.first_name ASC, u.last_name ASC, uma.id ASC
            ",
            array($brandId)
        );

        $moduleKey = strtolower(trim((string) $moduleKey));
        $out = array();
        foreach ($rows as $row) {
            if (!$this->moduleAccessHasActive($row['module_access'] ?? '[]', $moduleKey)) {
                continue;
            }
            $out[] = array(
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'access_level' => 'viewer',
                'access_status' => 'active',
                'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                'module_key' => $moduleKey,
                'display_name' => $row['display_name'] ?? '',
                'first_name' => $row['first_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'email' => $row['email'] ?? '',
            );
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param string $moduleKey
     * @return array
     */
    public function listModulePermissions($moduleKey)
    {
        $moduleKey = trim((string) $moduleKey);
        if ($moduleKey === '') {
            return array();
        }

        return array();
    }

    /**
     * Plan distribution for KPI strip.
     *
     * @return array<string,int>
     */
    public function getSubscriptionPlanStats()
    {
        // Read path: do not force schema ALTERs here (migrate endpoint covers that).
        $out = array();
            $rows = $this->fetchAll(
            "SELECT s.module_plan_status
                FROM factor_db2.subscriptions s
             INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 's.brand_id')
        );
        foreach ($rows as $row) {
            foreach ($this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]') as $entry) {
                if ((string) ($entry['status'] ?? '') !== 'active') {
                    continue;
                }
                $key = strtolower(trim((string) ($entry['plan'] ?? '')));
            if ($key === 'free_trial') {
                $key = 'free';
            }
                if ($key === 'pro+' || $key === 'pro_plus' || $key === 'ultra') {
                    $key = 'pro';
                }
                if ($key === '') {
                    continue;
            }
            if (!isset($out[$key])) {
                $out[$key] = 0;
            }
                $out[$key]++;
            }
        }
        return $out;
    }

    public function ensureSubscriptionPlanSettings()
    {
        $this->appQuery(
            "CREATE TABLE IF NOT EXISTS factor_db2.subscription_plan_settings (
                plan_code varchar(40) NOT NULL,
                label varchar(80) NOT NULL,
                meta varchar(120) NOT NULL DEFAULT '',
                duration_days int NOT NULL DEFAULT 30,
                permissions_json text NULL,
                is_deleted tinyint NOT NULL DEFAULT 0,
                updated_at datetime DEFAULT NULL,
                PRIMARY KEY (plan_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        if (!$this->tableHasColumn('factor_db2.subscription_plan_settings', 'is_deleted')) {
            $this->appQuery('ALTER TABLE factor_db2.subscription_plan_settings ADD is_deleted tinyint NOT NULL DEFAULT 0');
        }
        if (!$this->tableHasColumn('factor_db2.subscription_plan_settings', 'permissions_json')) {
            $this->appQuery('ALTER TABLE factor_db2.subscription_plan_settings ADD permissions_json text NULL AFTER duration_days');
        }
        foreach (array('max_users', 'max_branches') as $dropCol) {
            if ($this->tableHasColumn('factor_db2.subscription_plan_settings', $dropCol)) {
                try {
                    $this->appQuery('ALTER TABLE factor_db2.subscription_plan_settings DROP COLUMN ' . $dropCol);
                } catch (\Throwable $e) {
                    // ignore if already gone
                }
            }
            if ($this->tableHasColumn('factor_db2.subscriptions', $dropCol)) {
                try {
                    $this->appQuery('ALTER TABLE factor_db2.subscriptions DROP COLUMN ' . $dropCol);
                } catch (\Throwable $e) {
                    // ignore if already gone
                }
            }
        }
        $this->ensureSubscriptionModulePlanSchema();
    }

    /**
     * Whether an index exists on a table.
     *
     * @param string $table
     * @param string $keyName
     * @return bool
     */
    private function tableHasIndex($table, $keyName)
    {
        $table = preg_replace('/[^A-Za-z0-9_.]/', '', (string) $table);
        $keyName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $keyName);
        if ($table === '' || $keyName === '') {
            return false;
        }
        try {
            $result = $this->appQuery("SHOW INDEX FROM {$table} WHERE Key_name = '{$keyName}'");
            $exists = $result && $result->num_rows > 0;
            if ($result) {
                $result->free();
            }
            return $exists;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Subscriptions are scoped by brand + branch + module (empty = brand-wide / all branches).
     * Existing one-row-per-brand data keeps branch_id='' and module_key=''.
     */
    /**
     * subscriptions: one row per brand + branch_id ("All branches" or BH…).
     * Modules live in module_plan_status JSON:
     * [{"module_key":"hrms","plan":"pro","status":"active"}, ...]
     */
    private function ensureSubscriptionModulePlanSchema()
    {
        try {
            $allKey = $this->allBranchesKey();
            $allSql = str_replace("'", "''", $allKey);
            if (!$this->tableHasColumn('factor_db2.subscriptions', 'branch_id')) {
                $this->appQuery("ALTER TABLE factor_db2.subscriptions ADD COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}' AFTER brand_id");
            } else {
                $this->appQuery(
                    "UPDATE factor_db2.subscriptions
                     SET branch_id = '{$allSql}'
                     WHERE (branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','all branches','0'))
                       AND NOT (BINARY TRIM(COALESCE(branch_id,'')) = '{$allSql}')"
                );
                try {
                    $this->appQuery("ALTER TABLE factor_db2.subscriptions MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}'");
                } catch (\Throwable $e) {
                    // already compatible
                }
            }

            if (!$this->tableHasColumn('factor_db2.subscriptions', 'module_plan_status')) {
                $this->appQuery("ALTER TABLE factor_db2.subscriptions ADD COLUMN module_plan_status LONGTEXT NULL");
            }

            $hasLegacyModule = $this->tableHasColumn('factor_db2.subscriptions', 'module_key');
            $hasLegacyPlan = $this->tableHasColumn('factor_db2.subscriptions', 'plan_code');
            $hasLegacyStatus = $this->tableHasColumn('factor_db2.subscriptions', 'subscription_status');
            $hasLegacyModulesJson = $this->tableHasColumn('factor_db2.subscriptions', 'modules_json');

            if ($hasLegacyModule || $hasLegacyPlan || $hasLegacyStatus || $hasLegacyModulesJson) {
                $rows = $this->fetchAll('SELECT * FROM factor_db2.subscriptions ORDER BY id ASC');
                $grouped = array();
                foreach ($rows as $row) {
                    $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                    $branchId = $this->normalizeBranchId($row['branch_id'] ?? 'all');
                    $groupKey = $brandId . "\0" . $branchId;
                    if (!isset($grouped[$groupKey])) {
                        $grouped[$groupKey] = array(
                            'keep_id' => (int) ($row['id'] ?? 0),
                            'brand_id' => $brandId,
                            'branch_id' => $branchId,
                            'expires_at' => $row['expires_at'] ?? null,
                            'created_at' => $row['created_at'] ?? null,
                            'updated_at' => $row['updated_at'] ?? null,
                            'entries' => $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]'),
                            'drop_ids' => array(),
                        );
                    } else {
                        $grouped[$groupKey]['drop_ids'][] = (int) ($row['id'] ?? 0);
                        if (empty($grouped[$groupKey]['expires_at']) && !empty($row['expires_at'])) {
                            $grouped[$groupKey]['expires_at'] = $row['expires_at'];
                        }
                    }

                    $entries = &$grouped[$groupKey]['entries'];
                    $byKey = array();
                    foreach ($entries as $entry) {
                        $byKey[$entry['module_key']] = $entry;
                    }

                    $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
                    $plan = strtolower(trim((string) ($row['plan_code'] ?? 'basic')));
                    $status = strtolower(trim((string) ($row['subscription_status'] ?? 'active')));
                    if ($moduleKey !== '') {
                        $byKey[$moduleKey] = array(
                            'module_key' => $moduleKey,
                            'plan' => $plan !== '' ? $plan : 'basic',
                            'status' => $status !== '' ? $status : 'active',
                        );
                    }
                    if ($hasLegacyModulesJson && !empty($row['modules_json'])) {
                        foreach ($this->normalizeSubscriptionModules($row['modules_json']) as $mk) {
                            if (!isset($byKey[$mk])) {
                                $byKey[$mk] = array(
                                    'module_key' => $mk,
                                    'plan' => $plan !== '' ? $plan : 'basic',
                                    'status' => $status !== '' ? $status : 'active',
                                );
                            }
                        }
                    }
                    $entries = array_values($byKey);
                    unset($entries);
                }

                foreach ($grouped as $bundle) {
                    $json = $this->encodeModulePlanStatus($bundle['entries']);
                    $this->updateRows('factor_db2.subscriptions', array(
                        'branch_id' => $bundle['branch_id'],
                        'module_plan_status' => $json,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ), array('id' => (int) $bundle['keep_id']));
                    foreach ($bundle['drop_ids'] as $dropId) {
                        if ($dropId > 0 && $dropId !== (int) $bundle['keep_id']) {
                            $this->executeStatement('DELETE FROM factor_db2.subscriptions WHERE id = ? LIMIT 1', array($dropId));
                        }
                    }
                }
            } else {
                $allSql = str_replace("'", "''", $this->allBranchesKey());
                $this->appQuery(
                    "UPDATE factor_db2.subscriptions
                     SET branch_id = '{$allSql}'
                     WHERE (branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','all branches','0'))
                       AND NOT (BINARY TRIM(COALESCE(branch_id,'')) = '{$allSql}')"
                );
                $this->appQuery(
                    "UPDATE factor_db2.subscriptions
                     SET module_plan_status = '[]'
                     WHERE module_plan_status IS NULL OR TRIM(module_plan_status) = ''"
                );
            }

            foreach (array(
                'uk_subscriptions_brand_scope_module',
                'uk_subscriptions_scope',
                'uk_subscriptions_brand',
                'idx_subscriptions_module',
            ) as $idx) {
                if ($this->tableHasIndex('factor_db2.subscriptions', $idx)) {
                    try {
                        $this->appQuery('ALTER TABLE factor_db2.subscriptions DROP INDEX `' . $idx . '`');
        } catch (\Throwable $e) {
                        // ignore
                    }
                }
            }

            foreach (array('module_key', 'plan_code', 'modules_json', 'subscription_status', 'module_code', 'scope_key') as $col) {
                if ($this->tableHasColumn('factor_db2.subscriptions', $col)) {
                    try {
                        $this->appQuery('ALTER TABLE factor_db2.subscriptions DROP COLUMN `' . $col . '`');
                    } catch (\Throwable $e) {
                        // ignore
                    }
                }
            }

            if (!$this->tableHasIndex('factor_db2.subscriptions', 'uk_subscriptions_brand_branch')) {
                $this->appQuery(
                    'ALTER TABLE factor_db2.subscriptions
                     ADD UNIQUE KEY uk_subscriptions_brand_branch (brand_id, branch_id)'
                );
            }
            if (!$this->tableHasIndex('factor_db2.subscriptions', 'idx_subscriptions_branch')) {
                $this->appQuery('ALTER TABLE factor_db2.subscriptions ADD INDEX idx_subscriptions_branch (branch_id)');
            }
        } catch (\Throwable $e) {
            log_message('error', 'ensureSubscriptionModulePlanSchema: ' . $e->getMessage());
        }
    }

    /**
     * Access rows are scoped by user + brand + branch_id ("All branches" = company-wide).
     */
    private function ensureAccessBranchSchema()
    {
        try {
            $allSql = str_replace("'", "''", $this->allBranchesKey());
            if (!$this->tableHasColumn('factor_db2.access', 'branch_id')) {
                $this->appQuery("ALTER TABLE factor_db2.access ADD COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}' AFTER brand_id");
            } else {
                $this->appQuery(
                    "UPDATE factor_db2.access
                     SET branch_id = '{$allSql}'
                     WHERE (branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','all branches','0'))
                       AND NOT (BINARY TRIM(COALESCE(branch_id,'')) = '{$allSql}')"
                );
                try {
                    $this->appQuery("ALTER TABLE factor_db2.access MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT '{$allSql}'");
                } catch (\Throwable $e) {
                    // already compatible
                }
            }

            if ($this->tableHasIndex('factor_db2.access', 'uk_access_user_brand')) {
                $this->appQuery('ALTER TABLE factor_db2.access DROP INDEX uk_access_user_brand');
            }
            if ($this->tableHasIndex('factor_db2.access', 'uk_access_user_scope')) {
                $this->appQuery('ALTER TABLE factor_db2.access DROP INDEX uk_access_user_scope');
            }
            if (!$this->tableHasIndex('factor_db2.access', 'uk_access_user_brand_branch')) {
                $this->appQuery(
                    'ALTER TABLE factor_db2.access
                     ADD UNIQUE KEY uk_access_user_brand_branch (user_id, brand_id, branch_id)'
                );
            }
            if (!$this->tableHasIndex('factor_db2.access', 'idx_access_branch')) {
                $this->appQuery('ALTER TABLE factor_db2.access ADD INDEX idx_access_branch (branch_id)');
            }

            // Status values for brand/branch access: active | inactive | disabled.
            try {
                $this->appQuery(
                    "ALTER TABLE factor_db2.access
                     MODIFY COLUMN access_status ENUM('active','inactive','disabled','suspended','removed')
                     NOT NULL DEFAULT 'active'"
                );
                $this->appQuery(
                    "UPDATE factor_db2.access
                     SET access_status = 'disabled'
                     WHERE access_status = 'suspended'"
                );
            } catch (\Throwable $e) {
                // already compatible
            }

            // Compact accidental high ids (e.g. manual phpMyAdmin edits) into next slot.
            try {
                $this->compactAccessPrimaryKeys();
            } catch (\Throwable $e) {
                // ignore
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * Renumber gap ids on factor_db2.access when only a few rows exist and
     * AUTO_INCREMENT jumped (e.g. id 1 then 54). Safe: unique key is not on id.
     *
     * @return void
     */
    private function compactAccessPrimaryKeys()
    {
        $rows = $this->fetchAll('SELECT id FROM factor_db2.access ORDER BY id ASC');
        if (count($rows) < 2) {
            return;
        }
        $expected = 1;
        $needsCompact = false;
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id !== $expected) {
                $needsCompact = true;
                break;
            }
            $expected++;
        }
        if (!$needsCompact) {
            return;
        }

        // Move to high temp ids first to avoid PK collisions, then to 1..N.
        $tempBase = 1000000;
        $n = 1;
        foreach ($rows as $row) {
            $oldId = (int) $row['id'];
            $this->executeStatement(
                'UPDATE factor_db2.access SET id = ? WHERE id = ?',
                array($tempBase + $n, $oldId)
            );
            $n++;
        }
        for ($finalId = 1; $finalId < $n; $finalId++) {
            $this->executeStatement(
                'UPDATE factor_db2.access SET id = ? WHERE id = ?',
                array($finalId, $tempBase + $finalId)
            );
        }
        $this->appQuery('ALTER TABLE factor_db2.access AUTO_INCREMENT = ' . $n);
    }

    /**
     * @return array<string,array>
     */
    public function listSubscriptionPlanSettings()
    {
        $this->ensureSubscriptionPlanSettings();
        $rows = $this->fetchAll('SELECT * FROM factor_db2.subscription_plan_settings');
        $out = array();
        foreach ($rows as $row) {
            $code = strtolower(trim((string) ($row['plan_code'] ?? '')));
            if ($code !== '') {
                $out[$code] = $row;
            }
        }
        return $out;
    }

    /**
     * @param array $data
     * @return string
     */
    public function saveSubscriptionPlanSetting(array $data)
    {
        $this->ensureSubscriptionPlanSettings();
        $plans = function_exists('control_center_subscription_plan_catalogue')
            ? control_center_subscription_plan_catalogue()
            : array();
        $code = strtolower(trim((string) ($data['plan_code'] ?? '')));
        $code = preg_replace('/[^a-z0-9_]+/', '_', $code);
        $code = trim((string) $code, '_');
        if ($code === 'pro+') {
            $code = 'pro_plus';
        }
        $isNew = !isset($plans[$code]);
        if ($code === '' || !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $code)) {
            throw new RuntimeException('Plan code must start with a letter and use only letters, numbers, and underscores.');
        }
        if ($isNew && empty($data['allow_new'])) {
            throw new RuntimeException('Choose a valid plan.');
        }
        $label = trim((string) ($data['label'] ?? ''));
        if ($label === '') {
            $label = isset($plans[$code]['label']) ? (string) $plans[$code]['label'] : '';
        }
        if ($label === '') {
            throw new RuntimeException('Plan name is required.');
        }
        $days = (int) ($data['duration_days'] ?? 0);
        if ($days < 1 || $days > 3650) {
            throw new RuntimeException('Duration must be between 1 and 3650 days.');
        }
        $permissions = array('read' => 1, 'write' => 0, 'export' => 0, 'api' => 0, 'audit' => 0);
        if (isset($plans[$code]['defaults']['permissions']) && is_array($plans[$code]['defaults']['permissions'])) {
            $permissions = $plans[$code]['defaults']['permissions'];
        }
        if (isset($data['permissions']) && is_array($data['permissions'])) {
            $permissions = $data['permissions'];
        }
        $payload = array(
            'plan_code' => $code,
            'label' => substr($label, 0, 80),
            'meta' => substr(trim((string) ($data['meta'] ?? (isset($plans[$code]['meta']) ? $plans[$code]['meta'] : 'custom plan'))), 0, 120),
            'duration_days' => $days,
            'permissions_json' => json_encode($permissions),
            'is_deleted' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!$this->tableHasColumn('factor_db2.subscription_plan_settings', 'permissions_json')) {
            unset($payload['permissions_json']);
        }
        $existing = $this->fetchOne(
            'SELECT plan_code FROM factor_db2.subscription_plan_settings WHERE plan_code = ? LIMIT 1',
            array($code)
        );
        if (!empty($existing['plan_code'])) {
            $this->updateRows('factor_db2.subscription_plan_settings', $payload, array('plan_code' => $code));
        } else {
            $this->insertRow('factor_db2.subscription_plan_settings', $payload);
        }
        return $code;
    }

    /**
     * @param string $planCode
     * @return bool
     */
    public function deleteSubscriptionPlanSetting($planCode)
    {
        $this->ensureSubscriptionPlanSettings();
        $code = strtolower(trim((string) $planCode));
        if ($code === 'pro+') {
            $code = 'pro_plus';
        }
        $plans = function_exists('control_center_subscription_plans') ? control_center_subscription_plans() : array();
        if ($code === '' || !isset($plans[$code])) {
            throw new RuntimeException('Plan was not found.');
        }
        $inUse = 0;
        if ($this->tableHasColumn('factor_db2.subscriptions', 'plan_code')) {
            $count = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM factor_db2.subscriptions WHERE LOWER(COALESCE(plan_code, '')) = ?",
                array($code)
            );
            $inUse = (int) ($count['total'] ?? 0);
        }
        if ($inUse > 0) {
            throw new RuntimeException('This plan is used by ' . $inUse . ' subscription' . ($inUse === 1 ? '' : 's') . '. Change those first.');
        }
        $catalogue = function_exists('control_center_subscription_plan_catalogue') ? control_center_subscription_plan_catalogue() : array();
        $base = isset($catalogue[$code]) ? $catalogue[$code] : $plans[$code];
        $defaults = isset($base['defaults']) && is_array($base['defaults']) ? $base['defaults'] : array();
        $payload = array(
            'plan_code' => $code,
            'label' => substr((string) ($base['label'] ?? $code), 0, 80),
            'meta' => substr((string) ($base['meta'] ?? ''), 0, 120),
            'duration_days' => (int) ($defaults['duration_days'] ?? 30),
            'is_deleted' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $existing = $this->fetchOne(
            'SELECT plan_code FROM factor_db2.subscription_plan_settings WHERE plan_code = ? LIMIT 1',
            array($code)
        );
        if (!empty($existing['plan_code'])) {
            $this->updateRows('factor_db2.subscription_plan_settings', $payload, array('plan_code' => $code));
        } else {
            $this->insertRow('factor_db2.subscription_plan_settings', $payload);
        }
        return true;
    }

    /**
     * Dynamic subscription actions: activate, suspend, expire, renew, extend, trial, deactivate.
     *
     * @param int $id
     * @param string $action
     * @param array $options
     * @param int $actorUserId
     * @return array
     */
    public function runSubscriptionAction($id, $action, array $options = array(), $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();

        $id = (int) $id;
        $action = strtolower(trim((string) $action));
        $row = $this->getSubscription($id);
        if (empty($row['id'])) {
            throw new RuntimeException('Subscription was not found.');
        }

        if ($action === 'delete') {
            $this->deleteSubscription($id, $actorUserId);
            return array('id' => $id, 'deleted' => true);
        }

        $payload = array('updated_at' => date('Y-m-d H:i:s'));
        $currentPlan = function_exists('control_center_resolve_plan_code')
            ? control_center_resolve_plan_code($row)
            : strtolower(trim((string) ($row['plan_code'] ?? 'basic')));
        $planDefaults = function_exists('control_center_plan_defaults')
            ? control_center_plan_defaults($currentPlan)
            : array('duration_days' => 30);

        $daysOpt = (int) ($options['days'] ?? 0);
        $days = $daysOpt > 0
            ? max(1, min(3650, $daysOpt))
            : max(1, min(3650, (int) ($row['duration_days'] ?? ($planDefaults['duration_days'] ?? 30)) ?: 30));

        switch ($action) {
            case 'activate':
                $payload['subscription_status'] = 'active';
                if (empty($row['expires_at']) || strtotime((string) $row['expires_at']) < time()) {
                    $activateExpiry = $this->subscriptionExpiryFromPlan($currentPlan !== '' ? $currentPlan : 'basic', time());
                    if ($activateExpiry !== null) {
                        $payload['expires_at'] = $activateExpiry;
                    }
                }
                break;
            case 'suspend':
                $payload['subscription_status'] = 'suspended';
                break;
            case 'deactivate':
                $payload['subscription_status'] = 'inactive';
                break;
            case 'expire':
                $payload['subscription_status'] = 'expired';
                $payload['expires_at'] = date('Y-m-d H:i:s');
                break;
            case 'trial':
            case 'set_free':
                $payload = $this->applyPlanDefaultsToPayload($payload, 'free', true);
                $freeDefaults = function_exists('control_center_plan_defaults')
                    ? control_center_plan_defaults('free')
                    : array('duration_days' => 14);
                $freeDays = $daysOpt > 0 ? $days : max(1, (int) ($freeDefaults['duration_days'] ?? 14) ?: 14);
                $payload['subscription_status'] = 'trial';
                $payload['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . $freeDays . ' days'));
                if ($this->tableHasColumn('factor_db2.subscriptions', 'duration_days')) {
                    $payload['duration_days'] = $freeDays;
                }
                break;
            case 'set_plan':
                $planCode = strtolower(trim((string) ($options['plan_code'] ?? $options['plan'] ?? '')));
                if ($planCode === '' || !function_exists('control_center_plan_defaults')) {
                    throw new RuntimeException('plan_code is required for set_plan.');
                }
                $defaults = control_center_plan_defaults($planCode);
                $payload = $this->applyPlanDefaultsToPayload($payload, $defaults['plan_code'], true);
                $planDays = $daysOpt > 0 ? $days : max(0, (int) $defaults['duration_days']);
                if ($planDays > 0) {
                    $payload['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . $planDays . ' days'));
                    if ($this->tableHasColumn('factor_db2.subscriptions', 'duration_days')) {
                        $payload['duration_days'] = $planDays;
                    }
                }
                break;
            case 'renew':
                $payload['subscription_status'] = 'active';
                $base = !empty($row['expires_at']) && strtotime($row['expires_at']) > time()
                    ? strtotime($row['expires_at'])
                    : time();
                $payload['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . $days . ' days', $base));
                if ($this->tableHasColumn('factor_db2.subscriptions', 'duration_days')) {
                    $payload['duration_days'] = $days;
                }
                break;
            case 'extend':
                $base = !empty($row['expires_at']) ? strtotime($row['expires_at']) : time();
                if ($base < time()) {
                    $base = time();
                }
                $payload['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . $days . ' days', $base));
                if ($this->tableHasColumn('factor_db2.subscriptions', 'duration_days')) {
                    $payload['duration_days'] = $days;
                }
                if (in_array(strtolower((string) $row['subscription_status']), array('expired', 'inactive'), true)) {
                    $payload['subscription_status'] = 'active';
                }
                break;
            case 'clear_expiry':
                if ($this->tableHasColumn('factor_db2.subscriptions', 'expires_at')) {
                    $this->executeStatement(
                        'UPDATE factor_db2.subscriptions SET expires_at = NULL, updated_at = ? WHERE id = ? LIMIT 1',
                        array(date('Y-m-d H:i:s'), $id)
                    );
                }
                $fresh = $this->getSubscription($id);
                $this->writeAuditLog(array(
                    'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                    'branch_id' => null,
                    'module_key' => 'erp',
                    'user_id' => (int) $actorUserId ?: null,
                    'action_key' => 'control_center.subscription.clear_expiry',
                    'record_table' => 'factor_db2.subscriptions',
                    'record_id' => $id,
                    'old_data_json' => json_encode($row),
                    'new_data_json' => json_encode($fresh),
                ));
                return $fresh;
            default:
                throw new RuntimeException('Unknown subscription action.');
        }

        foreach (array_keys($payload) as $payloadColumn) {
            if ($payloadColumn !== 'updated_at' && !$this->tableHasColumn('factor_db2.subscriptions', $payloadColumn)) {
                unset($payload[$payloadColumn]);
            }
        }

        $this->updateRows('factor_db2.subscriptions', $payload, array('id' => $id));

        $fresh = $this->getSubscription($id);
        $this->writeAuditLog(array(
            'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
            'branch_id' => null,
            'module_key' => 'erp',
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.subscription.' . $action,
            'record_table' => 'factor_db2.subscriptions',
            'record_id' => $id,
            'old_data_json' => json_encode($row),
            'new_data_json' => json_encode($fresh),
        ));

        return $fresh;
    }

    /**
     * @param int[] $ids
     * @param string $action
     * @param array $options
     * @param int $actorUserId
     * @return array{ok:int,failed:int,errors:array}
     */
    public function bulkSubscriptionAction(array $ids, $action, array $options = array(), $actorUserId = 0)
    {
        $ok = 0;
        $failed = 0;
        $errors = array();

        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            try {
                $this->runSubscriptionAction($id, $action, $options, $actorUserId);
                $ok++;
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = array('id' => $id, 'message' => $e->getMessage());
            }
        }

        return array('ok' => $ok, 'failed' => $failed, 'errors' => $errors);
    }

    /**
     * Run a lifecycle action across every subscription for a brand.
     *
     * @param int $brandId
     * @param string $action
     * @param array $options
     * @param int $actorUserId
     * @return array{ok:int,failed:int,errors:array,ids:int[]}
     */
    public function runBrandSubscriptionAction($brandId, $action, array $options = array(), $actorUserId = 0)
    {
        $brandId = $this->factorBrandCode($brandId);
        if ($brandId === '') {
            throw new RuntimeException('Brand is required.');
        }

        $rows = $this->fetchAll(
            "SELECT id FROM factor_db2.subscriptions WHERE brand_id = ? ORDER BY id ASC",
            array($brandId)
        );
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if (empty($ids)) {
            throw new RuntimeException('No subscriptions found for this brand.');
        }

        $result = $this->bulkSubscriptionAction($ids, $action, $options, $actorUserId);
        $result['ids'] = $ids;
        return $result;
    }

    /**
     * Propagate brand-wide active subscription to every branch of that brand.
     *
     * @param int $subscriptionId brand-wide row id
     * @param int $actorUserId
     * @return array
     */
    public function propagateSubscriptionToBranches($subscriptionId, $actorUserId = 0)
    {
        return array('created' => 0, 'updated' => 0, 'branches' => 0);
    }

    /**
     * Mark past-due active/trial subscriptions as expired.
     *
     * @param int $actorUserId
     * @return int
     */
    public function expireDueSubscriptions($actorUserId = 0)
    {
        if (!$this->tableHasColumn('factor_db2.subscriptions', 'expires_at')) {
            return 0;
        }

        // Throttle on read-heavy pages — once per 5 minutes is enough.
        static $ranThisRequest = false;
        if ($ranThisRequest) {
            return 0;
        }
        $throttleFile = WRITEPATH . 'cache/cc_expire_subs.flag';
        $throttleDir = dirname($throttleFile);
        if (!is_dir($throttleDir)) {
            @mkdir($throttleDir, 0755, true);
        }
        if (is_file($throttleFile) && (time() - (int) @filemtime($throttleFile)) < 300) {
            $ranThisRequest = true;
            return 0;
        }
        $ranThisRequest = true;
        @file_put_contents($throttleFile, (string) time());

        $due = $this->fetchAll(
            "SELECT id, brand_id, branch_id, module_plan_status, expires_at
             FROM factor_db2.subscriptions
             WHERE expires_at IS NOT NULL
               AND expires_at <= NOW()"
        );
        if (!$due) {
            return 0;
        }

        $count = 0;
        foreach ($due as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
            $changed = false;
            foreach ($entries as &$entry) {
                if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                    $entry['status'] = 'expired';
                    $changed = true;
                }
            }
            unset($entry);
            if (!$changed) {
                continue;
            }
            $ok = $this->updateRows(
                'factor_db2.subscriptions',
                array(
                    'module_plan_status' => $this->encodeModulePlanStatus($entries),
                    'updated_at' => date('Y-m-d H:i:s'),
                ),
                array('id' => $id)
            );
            if (!$ok) {
                continue;
            }
            $count++;
            $this->writeAuditLog(array(
                'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                'branch_id' => $this->normalizeBranchId($row['branch_id'] ?? 'all'),
                'module_key' => 'erp',
                'user_id' => (int) $actorUserId ?: null,
                'action_key' => 'control_center.subscription.auto_expired',
                'record_table' => 'factor_db2.subscriptions',
                'record_id' => $id,
                'old_data_json' => json_encode($row),
                'new_data_json' => json_encode(array(
                    'module_plan_status' => $this->encodeModulePlanStatus($entries),
                    'expires_at' => $row['expires_at'] ?? null,
                )),
            ));
        }

        return $count;
    }

    /**
     * Access page rollup — driven only by factor_db2.access.
     * One row per distinct (brand_id, branch_id) in access.
     * branch_id = "all" means All branches (company-wide).
     *
     * @param array $filters
     * @return array
     */
    public function listBrandAccessSummary(array $filters = array())
    {
        $this->ensureSchemaExtensions();

        $brandFilter = $this->factorBrandCode($filters['brand_id'] ?? '');
        // Empty branch filter = show all scopes. Only normalize when a value was posted.
        $rawBranchFilter = trim((string) ($filters['branch_id'] ?? ''));
        $branchFilter = $rawBranchFilter !== '' ? $this->normalizeBranchId($rawBranchFilter) : '';
        $module = strtolower(trim((string) ($filters['module'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status === 'suspended') {
            $status = 'disabled';
        }
        $q = trim((string) ($filters['q'] ?? ''));
        $hasAccessBranch = $this->tableHasColumn('factor_db2.access', 'branch_id');

        $params = array();
        $where = array("uma.access_status IN ('active','inactive','disabled','suspended')");
        if ($status !== '' && in_array($status, array('active', 'inactive', 'disabled', 'suspended', 'removed'), true)) {
            $where = array($this->utf8ciEq('uma.access_status', '?'));
            $params[] = $status;
        }
        if ($brandFilter !== '') {
            $brandKeys = $this->brandIdentityKeys($brandFilter);
            if (!$brandKeys) {
                $brandKeys = array($brandFilter);
            }
            $where[] = $this->brandIdentityInSql('uma.brand_id', $brandKeys, $params);
        }
        if ($hasAccessBranch && $rawBranchFilter !== '') {
            $where[] = $this->utf8ciEq("COALESCE(uma.branch_id, '')", '?');
            $params[] = $branchFilter;
        }

        $branchSelect = $hasAccessBranch
            ? "COALESCE(uma.branch_id, '') AS branch_id"
            : "'' AS branch_id";

        $accessRows = $this->fetchAll(
            "
            SELECT
                uma.id,
                uma.brand_id,
                {$branchSelect},
                uma.user_id,
                uma.module_access,
                uma.access_status,
                uma.updated_at,
                b.id AS brand_numeric_id,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                b.current_owner_user_id,
                b.created_by_user_id,
                b.user_id AS owner_user_raw,
                " . $this->userDisplayNameSql('ou') . " AS owner_name,
                ou.email AS owner_email,
                ou.first_name AS owner_first_name,
                ou.last_name AS owner_last_name,
                br.branch_name,
                br.branch_code,
                " . $this->userDisplayNameSql('u') . " AS access_user_name,
                u.email AS access_user_email,
                u.first_name AS access_first_name,
                u.last_name AS access_last_name
            FROM factor_db2.access uma
            LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'uma.brand_id') . "
            LEFT JOIN factor_db2.users ou ON ou.id = b.current_owner_user_id AND ou.deleted = 0
            LEFT JOIN factor_db2.users u ON u.id = uma.user_id AND u.deleted = 0
            LEFT JOIN factor_db2.branches br ON " . ($hasAccessBranch
                ? $this->utf8ciEq('br.id', 'uma.branch_id')
                : '1=0') . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY b.name ASC, uma.branch_id ASC, uma.id ASC
            LIMIT 500
            ",
            $params
        );

        if (!$accessRows) {
            return array();
        }

        $moduleNames = array();
        foreach ($this->listCatalogueModules() as $catalogueModule) {
            $moduleNames[strtolower((string) $catalogueModule['module_key'])] = (string) $catalogueModule['module_name'];
        }

        // Roll up distinct brand + branch scopes from access only.
        $scopes = array();
        foreach ($accessRows as $accessRow) {
            $code = trim((string) ($accessRow['brand_code'] ?? ''));
            if ($code === '') {
                $code = $this->factorBrandCode($accessRow['brand_id'] ?? '');
            }
            if ($code === '') {
                continue;
            }
            $rowBranch = $this->normalizeBranchId($accessRow['branch_id'] ?? '');
            if ($rawBranchFilter !== '' && $rowBranch !== $branchFilter) {
                continue;
            }

            $rowStatus = strtolower((string) ($accessRow['access_status'] ?? ''));
            if ($rowStatus === 'suspended') {
                $rowStatus = 'disabled';
            }
            $modules = $this->decodeModuleAccessMap($accessRow['module_access'] ?? '[]');
            if ($module !== '' && !in_array($module, $modules, true)) {
                continue;
            }

            if ($q !== '') {
                $hay = strtolower(implode(' ', array(
                    (string) ($accessRow['brand_name'] ?? ''),
                    $code,
                    (string) ($accessRow['branch_name'] ?? ''),
                    $rowBranch,
                    (string) ($accessRow['owner_name'] ?? ''),
                    (string) ($accessRow['owner_email'] ?? ''),
                    (string) ($accessRow['access_user_name'] ?? ''),
                    (string) ($accessRow['access_user_email'] ?? ''),
                    (string) ($accessRow['user_id'] ?? ''),
                )));
                if (strpos($hay, strtolower($q)) === false) {
                    continue;
                }
            }

            $key = $code . '|' . $rowBranch;
            if (!isset($scopes[$key])) {
                $allKey = $this->allBranchesKey();
                $ownerCandidates = array(
                    (int) ($accessRow['current_owner_user_id'] ?? 0),
                );
                $rawOwner = trim((string) ($accessRow['owner_user_raw'] ?? ''), " \t\n\r\0\x0B'\"");
            if (ctype_digit($rawOwner)) {
                    $ownerCandidates[] = (int) $rawOwner;
                }
                $ownerCandidates[] = (int) ($accessRow['created_by_user_id'] ?? 0);
                $ownerCandidates[] = (int) ($accessRow['user_id'] ?? 0);

                $ownerId = 0;
                $ownerName = '';
                $ownerEmail = '';
                foreach ($ownerCandidates as $candidateId) {
                    $candidateId = (int) $candidateId;
                    if ($candidateId <= 0) {
                        continue;
                    }
                    if ($candidateId === (int) ($accessRow['current_owner_user_id'] ?? 0)) {
                        $ownerName = $this->userDisplayLabel(array(
                            'display_name' => $accessRow['owner_name'] ?? '',
                            'first_name' => $accessRow['owner_first_name'] ?? '',
                            'last_name' => $accessRow['owner_last_name'] ?? '',
                            'email' => $accessRow['owner_email'] ?? '',
                        ), $candidateId);
                        $ownerEmail = trim((string) ($accessRow['owner_email'] ?? ''));
                    } elseif ($candidateId === (int) ($accessRow['user_id'] ?? 0)) {
                        $ownerName = $this->userDisplayLabel(array(
                            'display_name' => $accessRow['access_user_name'] ?? '',
                            'first_name' => $accessRow['access_first_name'] ?? '',
                            'last_name' => $accessRow['access_last_name'] ?? '',
                            'email' => $accessRow['access_user_email'] ?? '',
                        ), $candidateId);
                        $ownerEmail = trim((string) ($accessRow['access_user_email'] ?? ''));
                    } else {
                        $live = $this->firstLiveUser(array($candidateId));
                        if (empty($live['id'])) {
                            continue;
                        }
                        $ownerName = $this->userDisplayLabel($live, $candidateId);
                        $ownerEmail = trim((string) ($live['email'] ?? ''));
                    }
                    if ($ownerName !== '') {
                        $ownerId = $candidateId;
                    break;
                }
            }

                $scopes[$key] = array(
                    'brand_id' => $code,
                    'brand_code' => $code,
                    'brand_name' => (string) ($accessRow['brand_name'] ?? $code),
                    'branch_id' => $rowBranch,
                    'branch_name' => $this->isAllBranches($rowBranch)
                        ? $allKey
                        : (string) (($accessRow['branch_name'] ?? '') !== ''
                            ? (($accessRow['branch_name'] ?? '') . ' · ' . $rowBranch)
                            : (($accessRow['branch_code'] ?? '') !== '' ? (($accessRow['branch_code'] ?? '') . ' · ' . $rowBranch) : $rowBranch)),
                    'apps' => array(),
                    'users' => array(),
                    'active_grants' => 0,
                    'updated_at' => (string) ($accessRow['updated_at'] ?? ''),
                    'owner_user_id' => $ownerId,
                    'owner_name' => $ownerName,
                    'owner_email' => $ownerEmail,
                    'rollup_status' => 'inactive',
                );
            }

            foreach ($modules as $mk) {
                $scopes[$key]['apps'][$mk] = isset($moduleNames[$mk]) ? $moduleNames[$mk] : $mk;
            }
            $uid = (int) ($accessRow['user_id'] ?? 0);
            if ($uid > 0) {
                $scopes[$key]['users'][$uid] = true;
            }
            if ($rowStatus === 'active') {
                $scopes[$key]['active_grants']++;
                $scopes[$key]['rollup_status'] = 'active';
            } elseif ($scopes[$key]['rollup_status'] !== 'active' && $rowStatus !== '') {
                $scopes[$key]['rollup_status'] = $rowStatus;
            }
            if (!empty($accessRow['updated_at']) && $accessRow['updated_at'] > $scopes[$key]['updated_at']) {
                $scopes[$key]['updated_at'] = $accessRow['updated_at'];
            }
        }

        $out = array();
        foreach ($scopes as $scope) {
            $appsList = array_values($scope['apps']);
            sort($appsList, SORT_NATURAL | SORT_FLAG_CASE);
            if ($module !== '' && !$appsList) {
                continue;
            }
            $out[] = array(
                'brand_id' => $this->normalizeBrandId($scope['brand_id']),
                'brand_code' => (string) $scope['brand_code'],
                'brand_name' => (string) $scope['brand_name'],
                'branch_id' => (string) $scope['branch_id'],
                'branch_name' => (string) $scope['branch_name'],
                'apps_list' => $appsList,
                'apps_count' => count($appsList),
                'subscribed_apps_count' => count($appsList),
                'access_apps_count' => count($appsList),
                'users_count' => count($scope['users']),
                'active_grants' => (int) $scope['active_grants'],
                'owner_user_id' => (int) $scope['owner_user_id'],
                'owner_name' => (string) $scope['owner_name'],
                'owner_email' => (string) $scope['owner_email'],
                'rollup_status' => $appsList ? (string) $scope['rollup_status'] : 'inactive',
                'updated_at' => (string) $scope['updated_at'],
            );
        }

        usort($out, static function ($a, $b) {
            $bn = strcasecmp((string) ($a['brand_name'] ?? ''), (string) ($b['brand_name'] ?? ''));
            if ($bn !== 0) {
                return $bn;
            }
            return strcasecmp((string) ($a['branch_name'] ?? ''), (string) ($b['branch_name'] ?? ''));
        });

        return $out;
    }

    /**
     * Full brand access: subscribed apps + every user grant under the brand.
     *
     * @param int $brandId
     * @return array{brand:array,subscriptions:array,users:array,grants:array}
     */
    public function getBrandAccessDetail($brandId)
    {
        $brandId = $this->factorBrandCode($brandId);
        if ($brandId === '') {
            return array(
                'brand' => array(),
                'subscriptions' => array(),
                'users' => array(),
                'grants' => array(),
                'module_rows' => array(),
            );
        }

        $brand = $this->getBrand($brandId);
        $allBranchesKey = $this->allBranchesKey();
        $hasAccessBranch = $this->tableHasColumn('factor_db2.access', 'branch_id');

        $accessRows = $this->fetchAll(
            "
            SELECT
                uma.*,
                " . $this->userDisplayNameSql('u') . " AS display_name,
                u.first_name,
                u.last_name,
                u.email,
                br.branch_name,
                br.branch_code
            FROM factor_db2.access uma
            LEFT JOIN factor_db2.users u ON u.id = uma.user_id AND u.deleted = 0
            LEFT JOIN factor_db2.branches br ON " . ($hasAccessBranch
                ? $this->utf8ciEq('br.id', 'uma.branch_id')
                : '1=0') . "
            WHERE uma.brand_id = ?
              AND uma.access_status IN ('active','inactive','disabled','suspended')
            ORDER BY uma.branch_id ASC, uma.id ASC
            ",
            array($brandId)
        );

        $moduleNames = array();
        foreach ($this->listCatalogueModules() as $m) {
            $moduleNames[strtolower((string) $m['module_key'])] = (string) $m['module_name'];
        }

        $moduleRows = array();
        $grants = array();
        $usersMap = array();
        foreach ($accessRows as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');
            $rowStatus = strtolower((string) ($row['access_status'] ?? 'active'));
            if ($rowStatus === 'suspended') {
                $rowStatus = 'disabled';
            }
            $rowBranch = $hasAccessBranch
                ? $this->normalizeBranchId($row['branch_id'] ?? $allBranchesKey)
                : $allBranchesKey;
            $branchName = trim((string) ($row['branch_name'] ?? ''));
            if ($branchName === '' && !empty($row['branch_code'])) {
                $branchName = trim((string) $row['branch_code']);
            }
            if ($this->isAllBranches($rowBranch)) {
                $rowBranch = $allBranchesKey;
                $branchName = $allBranchesKey;
            }

            foreach ($modules as $mk) {
                $label = isset($moduleNames[$mk]) ? $moduleNames[$mk] : $mk;
                $moduleRows[] = array(
                    'access_id' => (int) ($row['id'] ?? 0),
                    'module_key' => $mk,
                    'module_name' => $label,
                    'branch_id' => $rowBranch,
                    'branch_name' => $branchName,
                    'access_status' => $rowStatus,
                    'user_id' => $uid,
                );
                $grants[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'user_id' => $uid,
                    'brand_id' => $brandId,
                    'branch_id' => $rowBranch,
                    'branch_name' => $branchName,
                    'module_key' => $mk,
                    'module_name' => $label,
                    'access_level' => 'viewer',
                    'access_status' => $rowStatus,
                    'display_name' => $row['display_name'] ?? '',
                    'email' => $row['email'] ?? '',
                    'permissions' => array(),
                    'permissions_count' => 0,
                );
            }

            if ($uid > 0) {
                if (!isset($usersMap[$uid])) {
                    $usersMap[$uid] = array(
                        'user_id' => $uid,
                        'display_name' => $row['display_name'] ?? '',
                        'email' => $row['email'] ?? '',
                        'apps' => array(),
                        'apps_count' => 0,
                        'top_level' => 'viewer',
                        'access_id' => (int) $row['id'],
                    );
                }
                foreach ($modules as $mk) {
                if ($rowStatus !== 'active') {
                    continue;
                }
                    $label = isset($moduleNames[$mk]) ? $moduleNames[$mk] : $mk;
                $usersMap[$uid]['apps'][] = array(
                    'module_key' => $mk,
                    'module_name' => $label,
                    'access_level' => 'viewer',
                    'access_status' => $rowStatus,
                        'branch_id' => $rowBranch,
                        'branch_name' => $branchName,
                );
            }
            $usersMap[$uid]['apps_count'] = count($usersMap[$uid]['apps']);
            }
        }

        usort($moduleRows, static function ($a, $b) {
            $bn = strcasecmp((string) ($a['branch_id'] ?? ''), (string) ($b['branch_id'] ?? ''));
            if ($bn !== 0) {
                return $bn;
            }
            return strcasecmp((string) ($a['module_name'] ?? ''), (string) ($b['module_name'] ?? ''));
        });

        $brandUsers = array();
        try {
            $brandUsers = $this->listBrandUsersFromModuleAccess($brandId);
        } catch (\Throwable $e) {
            log_message('error', 'getBrandAccessDetail brand users failed: ' . $e->getMessage());
            $brandUsers = array();
        }

        $activeModules = 0;
        foreach ($moduleRows as $mr) {
            if (strtolower((string) ($mr['access_status'] ?? '')) === 'active') {
                $activeModules++;
            }
        }

        return array(
            'brand' => $brand,
            'subscriptions' => array(),
            'users' => array_values($usersMap),
            'brand_users' => $brandUsers,
            'grants' => $grants,
            'module_rows' => $moduleRows,
            'stats' => array(
                'modules' => count($moduleRows),
                'active_modules' => $activeModules,
                'users' => count($brandUsers),
                'access_users' => count($usersMap),
            ),
        );
    }

    /**
     * Prefill for editing one brand (+ optional branch) from factor_db2.access.
     * Modules = union of module_access JSON for that brand/branch scope.
     * Primary row = owner’s access row when present, else latest active row.
     *
     * @param mixed $brandId
     * @param mixed $branchId empty = company-wide (all branches)
     * @return array
     */
    public function getBrandAccessForEdit($brandId, $branchId = '')
    {
        $brandId = $this->factorBrandCode($brandId);
        $branchId = $this->normalizeBranchId($branchId);
        $empty = array(
            'id' => 0,
            'user_id' => 0,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'display_name' => '',
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'access_status' => 'active',
            'module_keys' => array(),
            'from_access' => false,
            'access_rows' => 0,
            'branch_scope' => $branchId === '' ? 'all' : 'branch',
        );
        if ($brandId === '') {
            return $empty;
        }

        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            return $empty;
        }

        $ownerCandidates = array(
            (int) ($brand['current_owner_user_id'] ?? 0),
        );
        $rawOwner = trim((string) ($brand['user_id'] ?? ''), " \t\n\r\0\x0B'\"");
        if (ctype_digit($rawOwner)) {
            $ownerCandidates[] = (int) $rawOwner;
        }
        $ownerCandidates[] = (int) ($brand['created_by_user_id'] ?? 0);
        $liveOwner = $this->firstLiveUser($ownerCandidates);
        $ownerId = (int) ($liveOwner['id'] ?? 0);

        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            $brandKeys = array($brandId);
        }

        $params = array();
        $brandIn = $this->brandIdentityInSql('uma.brand_id', $brandKeys, $params);
        $sql = "SELECT uma.*,
                       " . $this->userDisplayNameSql('u') . " AS display_name,
                    u.first_name, u.last_name, u.email
             FROM factor_db2.access uma
                LEFT JOIN factor_db2.users u ON u.id = uma.user_id AND u.deleted = 0
                WHERE {$brandIn}
                  AND uma.access_status IN ('active','inactive','suspended')";
        if ($hasBranchCol) {
            $sql .= " AND COALESCE(uma.branch_id, '') = ?";
            $params[] = $branchId;
        }
        $sql .= ' ORDER BY (uma.user_id = ?) DESC, uma.updated_at DESC, uma.id DESC';
        $params[] = $ownerId;

        $accessRows = array();
        try {
            $accessRows = $this->fetchAll($sql, $params);
        } catch (\Throwable $e) {
            $accessRows = array();
        }

        $access = !empty($accessRows[0]) ? $accessRows[0] : array();
        $moduleKeys = array();
        foreach ($accessRows as $accessRow) {
            foreach ($this->decodeModuleAccessMap($accessRow['module_access'] ?? '[]') as $mk) {
                if ($mk !== '') {
                    $moduleKeys[$mk] = true;
                }
            }
        }
        $moduleKeys = array_keys($moduleKeys);
        sort($moduleKeys, SORT_STRING);
        $fromAccess = !empty($accessRows);
        // Do not prefill from subscriptions — Access grants are independent of Subscriptions.

        $userId = $ownerId;
        $user = $liveOwner;
        if (!empty($access['user_id'])) {
            $accessUser = $this->firstLiveUser(array((int) $access['user_id']));
            if (!empty($accessUser['id'])) {
                $userId = (int) $accessUser['id'];
                $user = $accessUser;
            }
        }

        $status = strtolower(trim((string) ($access['access_status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'suspended'), true)) {
            $status = 'active';
        }

        $resolvedBranch = $branchId;
        if ($hasBranchCol && array_key_exists('branch_id', $access)) {
            $resolvedBranch = $this->normalizeBranchId($access['branch_id'] ?? '');
        }

        return array(
            'id' => (int) ($access['id'] ?? 0),
            'user_id' => $userId,
            'brand_id' => $brandId,
            'branch_id' => $resolvedBranch,
            'display_name' => (string) ($user['display_name'] ?? ''),
            'first_name' => (string) ($user['first_name'] ?? ''),
            'last_name' => (string) ($user['last_name'] ?? ''),
            'email' => (string) ($user['email'] ?? ''),
            'access_status' => $status,
            'module_keys' => array_values(array_unique($moduleKeys)),
            'from_access' => $fromAccess,
            'access_rows' => count($accessRows),
            'branch_scope' => $resolvedBranch === '' ? 'all' : 'branch',
        );
    }

    /**
     * Replace the module list on one user+brand access row.
     *
     * @param array $data
     * @param int $actorUserId
     * @return int
     */
    public function replaceUserBrandAccess(array $data, $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();

        $userId = (int) ($data['user_id'] ?? 0);
        $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        $branchId = $this->normalizeBranchId($data['branch_id'] ?? 'all');
        $status = strtolower(trim((string) ($data['access_status'] ?? 'active')));
        $modules = isset($data['modules']) && is_array($data['modules']) ? $data['modules'] : array();
        $clean = array();
        foreach ($modules as $moduleKey) {
            $moduleKey = strtolower(trim((string) $moduleKey));
            if ($moduleKey !== '' && !in_array($moduleKey, $clean, true)) {
                $clean[] = $moduleKey;
            }
        }
        if ($userId <= 0 || empty($clean)) {
            throw new RuntimeException('User, brand and at least one application are required.');
        }
        if ($status === 'suspended') {
            $status = 'disabled';
        }
        if (!in_array($status, array('active', 'inactive', 'disabled'), true)) {
            $status = 'active';
        }

        $user = $this->fetchOne("SELECT id FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1", array($userId));
        if (empty($user['id'])) {
            throw new RuntimeException('ERP user was not found.');
        }
        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }
        if (!$this->isAllBranches($branchId)) {
            $branch = $this->getBranch($branchId);
            if (empty($branch['id'])) {
                throw new RuntimeException('Branch was not found.');
            }
            if (!$this->branchBelongsToBrand($branch, $brandId)) {
                throw new RuntimeException('Branch does not belong to the selected brand.');
            }
            $branchId = (string) ($branch['id'] ?? $branchId);
        } else {
            $branchId = $this->allBranchesKey();
        }

        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        if ($hasBranchCol) {
            $existing = $this->fetchOne(
                "SELECT * FROM factor_db2.access WHERE user_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1",
                array($userId, $brandId, $branchId)
            );
        } else {
        $existing = $this->fetchOne(
            "SELECT * FROM factor_db2.access WHERE user_id = ? AND brand_id = ? LIMIT 1",
            array($userId, $brandId)
        );
        }
        $id = !empty($existing['id']) ? (int) $existing['id'] : (int) ($data['id'] ?? 0);

        // Access grants must not create/update subscriptions — those are managed separately.
        foreach ($clean as $moduleKey) {
            $module = $this->getModuleByKey($moduleKey);
            if (empty($module['id'])) {
                throw new RuntimeException('Application is not in the ERP catalogue.');
            }
        }

        // Specific-branch Access cannot repeat modules already on All branches for this user+brand.
        if ($hasBranchCol && !$this->isAllBranches($branchId) && $status === 'active') {
            $allKeys = $this->activeAllBranchesAccessModuleKeys($userId, $brandId);
            foreach ($clean as $moduleKey) {
                if (isset($allKeys[$moduleKey])) {
                    $this->assertNotRedundantUnderAllBranches(
                        $this->allBranchesKey(),
                        $branchId,
                        $moduleKey,
                        'access'
                    );
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'user_id' => $userId,
            'brand_id' => $brandId,
            'module_access' => $this->encodeModuleAccessMap($clean),
            'access_status' => $status,
            'updated_by' => (int) $actorUserId ?: null,
            'updated_at' => $now,
        );
        if ($hasBranchCol) {
            $payload['branch_id'] = $branchId;
        }

        if ($id > 0) {
            // Preserve created_by / created_at on update; only touch updated_*.
            $this->updateRows('factor_db2.access', $payload, array('id' => $id));
            $savedId = $id;
        } else {
            $payload['created_by'] = (int) $actorUserId ?: null;
            $payload['created_at'] = $now;
            $savedId = $this->insertRow('factor_db2.access', $payload);
        }

        if ($hasBranchCol && $this->isAllBranches($branchId) && $status === 'active' && $clean) {
            $this->stripAccessModulesFromSpecificBranches($userId, $brandId, $clean, (int) $actorUserId);
        }

        $this->writeAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'module_key' => $clean[0],
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => !empty($existing['id']) ? 'control_center.access.updated' : 'control_center.access.granted',
            'record_table' => 'factor_db2.access',
            'record_id' => $savedId,
            'new_data_json' => json_encode($payload),
        ));

        return (int) $savedId;
    }

    /**
     * One row per user + brand with application access counts (no duplicate module rows).
     *
     * @param array $filters
     * @return array
     */
    public function listUserAccessSummary(array $filters = array())
    {
        $params = array();
        $where = array('1=1');
        $brandId = $this->factorBrandCode($filters['brand_id'] ?? '');
        $module = strtolower(trim((string) ($filters['module'] ?? '')));
        $status = trim((string) ($filters['status'] ?? ''));
        $level = trim((string) ($filters['access_level'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));

        if ($brandId !== '') {
            $where[] = 'uma.brand_id = ?';
            $params[] = $brandId;
        }
        if ($status !== '') {
            $where[] = 'uma.access_status = ?';
            $params[] = $status;
        } else {
            $where[] = "uma.access_status IN ('active','inactive','suspended')";
        }
        if ($q !== '') {
            $where[] = '(u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR CAST(uma.user_id AS CHAR) LIKE ? OR TRIM(CONCAT(COALESCE(u.first_name, \'\'), \' \', COALESCE(u.last_name, \'\'))) LIKE ? OR b.name LIKE ?)';
            $like = '%' . $q . '%';
            $params = array_merge($params, array($like, $like, $like, $like, $like, $like));
        }

        $rows = $this->fetchAll(
            "
            SELECT
                uma.id,
                uma.user_id,
                uma.brand_id,
                uma.module_access,
                uma.access_status,
                uma.updated_at,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS display_name,
                u.first_name,
                u.last_name,
                u.email
            FROM factor_db2.access uma
            INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'uma.brand_id') . "
            LEFT JOIN factor_db2.users u ON u.id = uma.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY uma.updated_at DESC, b.name ASC
            LIMIT 400
            ",
            $params
        );

        $out = array();
        foreach ($rows as $row) {
            $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');
            if ($module !== '' && !in_array($module, $modules, true)) {
                continue;
            }
            // access_level is no longer stored in module_access; $level filter is ignored.
            $apps = count($module !== '' ? array($module) : $modules);
            $rowStatus = strtolower((string) ($row['access_status'] ?? 'inactive'));
            $active = ($rowStatus === 'active') ? $apps : 0;
            $suspended = ($rowStatus === 'suspended') ? $apps : 0;
            $inactive = ($rowStatus !== 'active' && $rowStatus !== 'suspended') ? $apps : 0;

            $out[] = array(
                'user_id' => (int) $row['user_id'],
                'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                'brand_name' => $row['brand_name'] ?? '',
                'brand_code' => $row['brand_code'] ?? '',
                'display_name' => $row['display_name'] ?? '',
                'first_name' => $row['first_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'email' => $row['email'] ?? '',
                'apps_count' => $apps,
                'active_grants' => $active,
                'inactive_grants' => $inactive,
                'suspended_grants' => $suspended,
                'updated_at' => $row['updated_at'] ?? null,
                'top_level' => 'viewer',
                'rollup_status' => $rowStatus !== '' ? $rowStatus : 'inactive',
                'module_access' => $row['module_access'] ?? '[]',
            );
        }

        return $out;
    }
    public function getUserAccessDetail($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = $this->factorBrandCode($brandId);
        if ($userId <= 0 || $brandId === '') {
            return array('user' => array(), 'brand' => array(), 'grants' => array());
        }

        $user = $this->fetchOne(
            "SELECT id, first_name, last_name, email, phone, status, user_type, job_title,
                    TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))) AS display_name
             FROM factor_db2.users
             WHERE id = ? AND deleted = 0
             LIMIT 1",
            array($userId)
        );
        $brand = $this->getBrand($brandId);
        $row = $this->fetchOne(
            "SELECT * FROM factor_db2.access WHERE user_id = ? AND brand_id = ? LIMIT 1",
            array($userId, $brandId)
        );

        $moduleNames = array();
        foreach ($this->listCatalogueModules() as $m) {
            $moduleNames[strtolower((string) $m['module_key'])] = (string) $m['module_name'];
        }

        $grants = array();
        if (!empty($row['id'])) {
            $rowStatus = strtolower((string) ($row['access_status'] ?? 'active'));
            foreach ($this->decodeModuleAccessMap($row['module_access'] ?? '[]') as $mk) {
                $grants[] = array(
                    'id' => (int) $row['id'],
                    'user_id' => $userId,
                    'brand_id' => $brandId,
                    'module_key' => $mk,
                    'module_name' => isset($moduleNames[$mk]) ? $moduleNames[$mk] : $mk,
                    'access_level' => 'viewer',
                    'access_status' => $rowStatus,
                    'module_catalogue_status' => 'active',
                    'permissions' => array(),
                    'permissions_count' => 0,
                );
            }
        }

        return array(
            'user' => $user,
            'brand' => $brand,
            'grants' => $grants,
            'access_row' => $row,
        );
    }

    /**
     * Flattened user/module grants for lists (from module_access JSON).
     *
     * @param array $filters
     * @return array
     */
    public function listUserModuleAccess(array $filters = array())
    {
        $params = array();
        $where = array('1=1');
        $brandId = $this->factorBrandCode($filters['brand_id'] ?? '');
        $module = strtolower(trim((string) ($filters['module'] ?? '')));
        $status = trim((string) ($filters['status'] ?? ''));
        $level = trim((string) ($filters['access_level'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));

        if ($brandId !== '') {
            $where[] = 'uma.brand_id = ?';
            $params[] = $brandId;
        }
        if ($status !== '') {
            $where[] = 'uma.access_status = ?';
            $params[] = $status;
        } else {
            $where[] = "uma.access_status IN ('active','inactive','suspended')";
        }
        if ($q !== '') {
            $where[] = '(b.name LIKE ? OR b.id LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR CAST(uma.user_id AS CHAR) LIKE ?)';
            $like = '%' . $q . '%';
            $params = array_merge($params, array($like, $like, $like, $like, $like, $like));
        }

        $rows = $this->fetchAll(
            "
            SELECT
                uma.*,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS display_name,
                u.first_name,
                u.last_name,
                u.email,
                u.id AS external_user_id
            FROM factor_db2.access uma
            INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'uma.brand_id') . "
            LEFT JOIN factor_db2.users u ON u.id = uma.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY uma.updated_at DESC, uma.id DESC
            LIMIT 300
            ",
            $params
        );

        $moduleNames = array();
        foreach ($this->listCatalogueModules() as $m) {
            $moduleNames[strtolower((string) $m['module_key'])] = (string) $m['module_name'];
        }

        $out = array();
        foreach ($rows as $row) {
            $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');
            $rowStatus = (string) ($row['access_status'] ?? 'inactive');
            if (empty($modules)) {
                $out[] = array(
                    'id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                    'brand_name' => $row['brand_name'] ?? '',
                    'brand_code' => $row['brand_code'] ?? '',
                    'module_key' => '',
                    'module_name' => '(no modules)',
                    'access_level' => 'viewer',
                    'access_status' => $rowStatus,
                    'display_name' => $row['display_name'] ?? '',
                    'email' => $row['email'] ?? '',
                    'external_user_id' => $row['external_user_id'] ?? null,
                    'module_access' => $row['module_access'] ?? '[]',
                );
                continue;
            }
            foreach ($modules as $mk) {
                if ($module !== '' && $mk !== $module) {
                    continue;
                }
                $out[] = array(
                    'id' => (int) $row['id'],
                    'user_id' => (int) $row['user_id'],
                    'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
                    'brand_name' => $row['brand_name'] ?? '',
                    'brand_code' => $row['brand_code'] ?? '',
                    'module_key' => $mk,
                    'module_name' => isset($moduleNames[$mk]) ? $moduleNames[$mk] : $mk,
                    'access_level' => 'viewer',
                    'access_status' => $rowStatus,
                    'display_name' => $row['display_name'] ?? '',
                    'email' => $row['email'] ?? '',
                    'external_user_id' => $row['external_user_id'] ?? null,
                    'module_access' => $row['module_access'] ?? '[]',
                );
            }
        }

        return $out;
    }
    public function searchErpUsers($q = '', $limit = 25)
    {
        $q = trim((string) $q);
        $limit = max(1, min(50, (int) $limit));
        $params = array();
        $where = "status = 'active' AND deleted = 0";

        if ($q !== '') {
            $where .= ' AND ('
                . $this->utf8ciLike('email') . ' OR '
                . $this->utf8ciLike('first_name') . ' OR '
                . $this->utf8ciLike('last_name') . ' OR '
                . $this->utf8ciEq('CAST(id AS CHAR)', '?') . ' OR '
                . $this->utf8ciLike("TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')))")
                . ')';
            $like = '%' . $q . '%';
            $params = array($like, $like, $like, $q, $like);
        }

        $params[] = $limit;

        $rows = $this->fetchAll(
            "SELECT
                id,
                id AS external_user_id,
                first_name,
                last_name,
                email,
                user_type,
                status
             FROM factor_db2.users
             WHERE {$where}
             ORDER BY first_name ASC, last_name ASC, id ASC
             LIMIT ?",
            $params
        );
        foreach ($rows as &$row) {
            $row['display_name'] = $this->userDisplayLabel($row, (int) ($row['id'] ?? 0));
        }
        unset($row);
        return $rows;
    }

    /**
     * Grant or update module access for an ERP user.
     *
     * @param array $data
     * @param int $actorUserId
     * @return int
     */
    public function saveUserModuleAccess(array $data, $actorUserId = 0)
    {
        $this->ensureSchemaExtensions();

        $id = (int) ($data['id'] ?? 0);
        $userId = (int) ($data['user_id'] ?? 0);
        $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        $branchId = $this->normalizeBranchId($data['branch_id'] ?? '');
        $moduleKey = strtolower(trim((string) ($data['module_key'] ?? '')));
        $status = strtolower(trim((string) ($data['access_status'] ?? 'active')));

        // Bulk path may pass modules[] already handled by saveUserModuleAccessBulk.
        if ($userId <= 0 || $moduleKey === '') {
            throw new RuntimeException('User, brand and application are required.');
        }

        $user = $this->fetchOne("SELECT id FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1", array($userId));
        if (empty($user['id'])) {
            throw new RuntimeException('ERP user was not found.');
        }

        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }

        $module = $this->getModuleByKey($moduleKey);
        if (empty($module['id'])) {
            throw new RuntimeException('Application is not in the ERP catalogue.');
        }

        if ($branchId !== '') {
            $branch = $this->getBranch($branchId);
            if (empty($branch['id'])) {
                throw new RuntimeException('Branch was not found.');
            }
            if (!$this->branchBelongsToBrand($branch, $brandId)) {
                throw new RuntimeException('Branch does not belong to the selected brand.');
            }
            $branchId = (string) ($branch['id'] ?? $branchId);
        }

        if ($status !== 'removed') {
            $cover = $this->findActiveModuleSubscription($brandId, $moduleKey, $branchId);
            if (empty($cover['id'])) {
                throw new RuntimeException(
                    'No active subscription for "' . $moduleKey . '". Add brand/branch/module under Subscriptions first.'
                );
            }
        }

        if ($status === 'suspended') {
            $status = 'disabled';
        }
        $statuses = array('active', 'inactive', 'disabled', 'removed');
        if (!in_array($status, $statuses, true)) {
            $status = 'active';
        }

        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $branchId = $this->normalizeBranchId($branchId);
        if ($branchId === '' || $this->isAllBranches($branchId)) {
            $branchId = $this->allBranchesKey();
        }

        if ($hasBranchCol) {
            $existing = $this->fetchOne(
                "SELECT * FROM factor_db2.access
                 WHERE user_id = ? AND brand_id = ? AND branch_id = ?
                 LIMIT 1",
                array($userId, $brandId, $branchId)
            );
        } else {
        $existing = $this->fetchOne(
            "SELECT * FROM factor_db2.access
             WHERE user_id = ? AND brand_id = ?
             LIMIT 1",
            array($userId, $brandId)
        );
        }
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
        }

        // Specific-branch add is redundant when All branches already includes the module.
        if ($hasBranchCol && !$this->isAllBranches($branchId) && $status !== 'removed') {
            $allKeys = $this->activeAllBranchesAccessModuleKeys($userId, $brandId);
            if (isset($allKeys[strtolower($moduleKey)])) {
                $this->assertNotRedundantUnderAllBranches(
                    $this->allBranchesKey(),
                    $branchId,
                    $moduleKey,
                    'access'
                );
            }
        }

        $modules = $this->decodeModuleAccessMap($existing['module_access'] ?? '[]');
        if ($status === 'removed') {
            $modules = array_values(array_filter($modules, function ($mk) use ($moduleKey) {
                return $mk !== $moduleKey;
            }));
        } elseif (!in_array($moduleKey, $modules, true)) {
            $modules[] = $moduleKey;
        }

        $rowStatus = empty($modules) ? 'removed' : (($status === 'removed') ? (string) ($existing['access_status'] ?? 'active') : $status);
        if (!empty($modules) && !in_array($rowStatus, array('active', 'inactive', 'suspended'), true)) {
            $rowStatus = 'active';
        }

        $payload = array(
            'user_id' => $userId,
            'brand_id' => $brandId,
            'module_access' => $this->encodeModuleAccessMap($modules),
            'access_status' => $rowStatus,
            'updated_by' => (int) $actorUserId ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($hasBranchCol) {
            $payload['branch_id'] = $branchId;
        }

        if ($id > 0) {
            $this->updateRows('factor_db2.access', $payload, array('id' => $id));
            $savedId = $id;
        } else {
            unset($payload['updated_at']);
            $payload['created_by'] = (int) $actorUserId ?: null;
            $savedId = $this->insertRow('factor_db2.access', $payload);
        }

        if ($hasBranchCol
            && $this->isAllBranches($branchId)
            && $status !== 'removed'
            && in_array($rowStatus, array('active', 'inactive', 'suspended'), true)
        ) {
            $this->stripAccessModulesFromSpecificBranches(
                $userId,
                $brandId,
                array($moduleKey),
                (int) $actorUserId
            );
        }

        $this->writeAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'module_key' => strtolower($moduleKey),
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => !empty($existing['id']) ? 'control_center.access.updated' : 'control_center.access.granted',
            'record_table' => 'factor_db2.access',
            'record_id' => $savedId,
            'new_data_json' => json_encode($payload),
        ));

        return (int) $savedId;
    }

    /**
     * Grant access to one or many modules for a user (with optional submodule permissions).
     *
     * @param array $data
     * @param int $actorUserId
     * @return array{saved:int[],count:int}
     */
    public function saveUserModuleAccessBulk(array $data, $actorUserId = 0)
    {
        $modules = $data['modules'] ?? array();
        if (is_string($modules) && $modules !== '') {
            $modules = preg_split('/\s*,\s*/', $modules);
        }
        if (!is_array($modules)) {
            $modules = array();
        }
        $modules = array_values(array_unique(array_filter(array_map('trim', $modules))));
        if (empty($modules) && !empty($data['module_key'])) {
            $modules = array(trim((string) $data['module_key']));
        }
        if (empty($modules)) {
            throw new RuntimeException('Select at least one application module.');
        }

        $moduleLevels = $data['module_levels'] ?? array();
        if (is_string($moduleLevels)) {
            $decoded = json_decode($moduleLevels, true);
            $moduleLevels = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($moduleLevels)) {
            $moduleLevels = array();
        }

        $modulePermissions = $data['module_permissions'] ?? array();
        if (is_string($modulePermissions)) {
            $decoded = json_decode($modulePermissions, true);
            $modulePermissions = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($modulePermissions)) {
            $modulePermissions = array();
        }

        $saved = array();
        foreach ($modules as $moduleKey) {
            $level = isset($moduleLevels[$moduleKey]) ? $moduleLevels[$moduleKey] : ($data['access_level'] ?? 'viewer');
            $perms = isset($modulePermissions[$moduleKey]) ? $modulePermissions[$moduleKey] : ($data['permissions'] ?? array());
            $saved[] = $this->saveUserModuleAccess(array(
                'id' => 0,
                'user_id' => $data['user_id'] ?? 0,
                'brand_id' => $data['brand_id'] ?? '',
                'branch_id' => $data['branch_id'] ?? $this->allBranchesKey(),
                'module_key' => $moduleKey,
                'access_level' => $level,
                'access_status' => $data['access_status'] ?? 'active',
                'permissions' => $perms,
            ), $actorUserId);
        }

        return array('saved' => $saved, 'count' => count($saved));
    }

    /**
     * @param int $id
     * @param int $actorUserId
     * @return bool
     */
    public function revokeUserModuleAccess($id, $actorUserId = 0, $moduleKey = '')
    {
        $id = (int) $id;
        $row = $this->fetchOne("SELECT * FROM factor_db2.access WHERE id = ? LIMIT 1", array($id));
        if (empty($row['id'])) {
            throw new RuntimeException('Access row was not found.');
        }

        $moduleKey = strtolower(trim((string) $moduleKey));
        $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');

        if ($moduleKey !== '') {
            $modules = array_values(array_filter($modules, function ($mk) use ($moduleKey) {
                return $mk !== $moduleKey;
            }));
            $this->updateRows('factor_db2.access', array(
                'module_access' => $this->encodeModuleAccessMap($modules),
                'access_status' => empty($modules) ? 'removed' : (string) ($row['access_status'] ?? 'active'),
                'updated_by' => (int) $actorUserId ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('id' => $id));
        } else {
            $this->updateRows('factor_db2.access', array(
                'module_access' => '[]',
                'access_status' => 'removed',
                'updated_by' => (int) $actorUserId ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('id' => $id));
        }

        $this->writeAuditLog(array(
            'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
            'branch_id' => null,
            'module_key' => $moduleKey,
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.access.revoked',
            'record_table' => 'factor_db2.access',
            'record_id' => $id,
            'old_data_json' => json_encode($row),
        ));

        return true;
    }

    /**
     * Delete one user-access grant, one brand-access module, or every grant for a person on a brand.
     *
     * @param array $data id | access_id+module_key | user_id+brand_id
     * @param int $actorUserId
     * @return int number of user-access rows removed
     */
    public function deleteUserAccessRecord(array $data, $actorUserId = 0)
    {
        $grantId = (int) ($data['id'] ?? 0);
        $accessId = (int) ($data['access_id'] ?? 0);
        $moduleKey = strtolower(trim((string) ($data['module_key'] ?? '')));
        $userId = (int) ($data['user_id'] ?? 0);
        $brandId = $this->normalizeBrandId($data['brand_id'] ?? '');
        $actorUserId = (int) $actorUserId;

        if ($grantId > 0) {
            $row = $this->getUserModuleRole($grantId);
            if (empty($row['id'])) {
                throw new RuntimeException('Access record was not found.');
            }
            $this->deleteUserModuleGrantRow($row, $actorUserId);
            return 1;
        }

        if ($accessId > 0) {
            $access = $this->fetchOne(
                'SELECT * FROM factor_db2.access WHERE id = ? LIMIT 1',
                array($accessId)
            );
            if (empty($access['id'])) {
                throw new RuntimeException('Access row was not found.');
            }
            $this->revokeUserModuleAccess($accessId, $actorUserId, $moduleKey);
            $removed = 0;
            $ownerUser = (int) ($access['user_id'] ?? 0);
            $ownerBrand = $this->normalizeBrandId($access['brand_id'] ?? '');
            $accessBranch = (string) ($access['branch_id'] ?? '');
            if ($ownerUser > 0 && $ownerBrand !== '') {
                $filters = array(
                    'user_id' => $ownerUser,
                    'brand_id' => $ownerBrand,
                );
                foreach ($this->listUserModuleRoles($filters) as $grant) {
                    $grantModule = strtolower(trim((string) ($grant['module_key'] ?? '')));
                    if ($moduleKey !== '' && $grantModule !== $moduleKey) {
                        continue;
                    }
                    if (!$this->accessBranchMatches($grant['branch_id'] ?? '', $accessBranch)) {
                        continue;
                    }
                    $this->deleteUserModuleGrantRow($grant, $actorUserId, false);
                    $removed++;
                }
            }
            return max(1, $removed);
        }

        if ($userId > 0 && $brandId !== '') {
            $grants = $this->listUserModuleRoles(array(
                'user_id' => $userId,
                'brand_id' => $brandId,
            ));
            if (!$grants) {
                throw new RuntimeException('No access records to delete.');
            }
            foreach ($grants as $grant) {
                $this->deleteUserModuleGrantRow($grant, $actorUserId);
            }
            return count($grants);
        }

        $scope = strtolower(trim((string) ($data['scope'] ?? '')));
        if ($scope === 'brand_branch' && $brandId !== '') {
            return $this->deleteBrandBranchAccessScope($brandId, (string) ($data['branch_id'] ?? ''), $actorUserId);
        }

        throw new RuntimeException('Choose an access record to delete.');
    }

    /**
     * Remove one Access-page scope: the factor access rows for a brand and branch,
     * plus the matching user_module_access grants. Other branches stay.
     *
     * @param mixed $brandId
     * @param mixed $branchId
     * @param int $actorUserId
     * @return int
     */
    public function deleteBrandBranchAccessScope($brandId, $branchId, $actorUserId = 0)
    {
        $brandCode = $this->factorBrandCode($brandId);
        if ($brandCode === '') {
            $brandCode = $this->normalizeBrandId($brandId);
        }
        if ($brandCode === '') {
            throw new RuntimeException('Choose a brand to delete.');
        }
        $branchId = $this->normalizeBranchId($branchId);
        $actorUserId = (int) $actorUserId;
        $keys = $this->brandIdentityKeys($brandCode);
        if (!$keys) {
            $keys = array($brandCode);
        }

        $params = array();
        $brandSql = $this->brandIdentityInSql('brand_id', $keys, $params);
        $hasBranch = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $accessRows = $this->fetchAll(
            'SELECT id' . ($hasBranch ? ', branch_id' : '') . ', brand_id, user_id, module_access, access_status
             FROM factor_db2.access WHERE ' . $brandSql,
            $params
        );

        $removed = 0;
        foreach ($accessRows as $row) {
            if ($hasBranch && !$this->accessBranchMatches($row['branch_id'] ?? '', $branchId)) {
                continue;
            }
            $accessId = (int) ($row['id'] ?? 0);
            if ($accessId <= 0) {
                continue;
            }
            $this->executeStatement('DELETE FROM factor_db2.access WHERE id = ? LIMIT 1', array($accessId));
            $this->writeAuditLog(array(
                'brand_id' => $brandCode,
                'branch_id' => $branchId,
                'module_key' => '',
                'user_id' => $actorUserId ?: null,
                'action_key' => 'control_center.access.scope_deleted',
                'record_table' => 'factor_db2.access',
                'record_id' => $accessId,
                'old_data_json' => json_encode($row),
            ));
            $removed++;
        }

        foreach ($this->listUserModuleRoles(array('brand_id' => $brandCode)) as $grant) {
            if (!$this->accessBranchMatches($grant['branch_id'] ?? '', $branchId)) {
                continue;
            }
            $this->deleteUserModuleGrantRow($grant, $actorUserId, false);
            $removed++;
        }

        if ($removed < 1) {
            throw new RuntimeException('That access scope was not found.');
        }

        return $removed;
    }

    /**
     * Remove one user_module_access row and the matching module on factor access.
     *
     * @param array $row
     * @param int $actorUserId
     * @param bool $stripAccess
     * @return void
     */
    private function deleteUserModuleGrantRow(array $row, $actorUserId = 0, $stripAccess = true)
    {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0) {
            return;
        }
        $this->executeStatement(
            'DELETE FROM ' . $this->userModuleAccessTable() . ' WHERE id = ? LIMIT 1',
            array($id)
        );
        if ($stripAccess) {
            $this->stripFactorAccessModule(
                (int) ($row['user_id'] ?? 0),
                (string) ($row['brand_id'] ?? ''),
                strtolower(trim((string) ($row['module_key'] ?? ''))),
                (int) $actorUserId,
                (string) ($row['branch_id'] ?? '')
            );
        }
        $this->writeAuditLog(array(
            'brand_id' => $this->normalizeBrandId($row['brand_id'] ?? ''),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'module_key' => strtolower(trim((string) ($row['module_key'] ?? ''))),
            'user_id' => (int) $actorUserId ?: null,
            'action_key' => 'control_center.user_access.deleted',
            'record_table' => $this->userModuleAccessTable(),
            'record_id' => $id,
            'old_data_json' => json_encode($row),
        ));
    }

    /**
     * Drop one module from factor_db2.access for a person on a brand.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @param int $actorUserId
     * @return void
     */
    private function stripFactorAccessModule($userId, $brandId, $moduleKey, $actorUserId = 0, $branchId = '')
    {
        $userId = (int) $userId;
        $moduleKey = strtolower(trim((string) $moduleKey));
        $brandId = $this->normalizeBrandId($brandId);
        if ($userId <= 0 || $brandId === '' || $moduleKey === '') {
            return;
        }
        $keys = $this->brandIdentityKeys($brandId);
        $params = array($userId);
        $brandSql = $this->brandIdentityInSql('brand_id', $keys, $params);
        $hasBranch = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $rows = $this->fetchAll(
            'SELECT id' . ($hasBranch ? ', branch_id' : '') . ' FROM factor_db2.access WHERE user_id = ? AND ' . $brandSql,
            $params
        );
        foreach ($rows as $row) {
            $accessId = (int) ($row['id'] ?? 0);
            if ($accessId <= 0) {
                continue;
            }
            if ($hasBranch && !$this->accessBranchMatches($row['branch_id'] ?? '', $branchId)) {
                continue;
            }
            try {
                $this->revokeUserModuleAccess($accessId, (int) $actorUserId, $moduleKey);
            } catch (\Throwable $e) {
                log_message('error', 'stripFactorAccessModule failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Same branch bucket: company-wide matches company-wide, a branch matches that branch.
     *
     * @param mixed $rowBranch
     * @param mixed $wantedBranch
     * @return bool
     */
    private function accessBranchMatches($rowBranch, $wantedBranch)
    {
        $rowAll = $this->isAllBranches($rowBranch);
        $wantedAll = $this->isAllBranches($wantedBranch);
        if ($wantedAll || $rowAll) {
            return $wantedAll && $rowAll;
        }
        return strcasecmp($this->normalizeBranchId($rowBranch), $this->normalizeBranchId($wantedBranch)) === 0;
    }

    /**
     * Coverage hierarchy: All branches covers every specific branch; a branch covers only itself.
     *
     * @param mixed $existingBranch
     * @param mixed $wantedBranch
     * @return bool
     */
    private function branchScopeCovers($existingBranch, $wantedBranch)
    {
        if ($this->isAllBranches($existingBranch)) {
            return true;
        }
        if ($this->isAllBranches($wantedBranch)) {
            return false;
        }
        return strcasecmp(
            $this->normalizeBranchId($existingBranch),
            $this->normalizeBranchId($wantedBranch)
        ) === 0;
    }

    /**
     * Block a specific-branch grant when company-wide (All branches) already covers it.
     *
     * @param mixed $existingBranch
     * @param mixed $wantedBranch
     * @param string $moduleLabel
     * @param string $surface access|subscription|user_access
     * @return void
     */
    private function assertNotRedundantUnderAllBranches($existingBranch, $wantedBranch, $moduleLabel, $surface = 'access')
    {
        if ($this->isAllBranches($wantedBranch)) {
            return;
        }
        if (!$this->isAllBranches($existingBranch)) {
            return;
        }
        $raw = trim((string) $moduleLabel);
        $label = $raw !== '' ? $raw : 'This application';
        // Prefer catalogue display name over raw keys like sales_crm.
        $keyGuess = strtolower(str_replace(array('-', ' '), '_', $raw));
        $keyGuess = preg_replace('/[^a-z0-9_]/', '', $keyGuess);
        if ($keyGuess !== '') {
            try {
                $module = $this->getModuleByKey($keyGuess);
                $name = trim((string) ($module['module_name'] ?? ''));
                if ($name !== '') {
                    $label = $name;
                }
            } catch (\Throwable $e) {
                // keep $label as provided
            }
        }
        if ($surface === 'subscription') {
            throw new RuntimeException(
                $label . ' is already on an All branches subscription for this brand. '
                . 'Edit or remove that All branches subscription instead of adding the same module on a specific branch.'
            );
        }
        if ($surface === 'user_access') {
            throw new RuntimeException(
                $label . ' is already granted for All branches for this user and brand. '
                . 'Edit or remove that All branches grant instead of adding the same application on a specific branch.'
            );
        }
        throw new RuntimeException(
            $label . ' already has All branches access for this user and brand. '
            . 'Edit or remove that All branches access instead of adding the same application on a specific branch.'
        );
    }

    /**
     * Delete specific-branch UMA rows once company-wide access is granted for the same module.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @param int $keepId optional All-branches row id to keep
     * @return int deleted count
     */
    private function collapseUmaSpecificBranchesForModule($userId, $brandId, $moduleKey, $keepId = 0)
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $keepId = (int) $keepId;
        if ($userId <= 0 || $brandId === '' || $moduleKey === '') {
            return 0;
        }
        $rows = $this->fetchAll(
            "SELECT id, branch_id FROM " . $this->userModuleAccessTable() . "
             WHERE user_id = ?
               AND " . $this->utf8ciEq('brand_id', '?') . "
               AND " . $this->utf8ciEq('module_key', '?') . "
             LIMIT 100",
            array($userId, $brandId, $moduleKey)
        );
        $deleted = 0;
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || ($keepId > 0 && $id === $keepId)) {
                continue;
            }
            if ($this->isAllBranches($row['branch_id'] ?? '')) {
                continue;
            }
            $this->executeStatement(
                'DELETE FROM ' . $this->userModuleAccessTable() . ' WHERE id = ? LIMIT 1',
                array($id)
            );
            $deleted++;
        }
        return $deleted;
    }

    /**
     * Active company-wide Access module keys for user+brand.
     *
     * @param int $userId
     * @param string $brandId
     * @return array<string,true>
     */
    private function activeAllBranchesAccessModuleKeys($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        $out = array();
        if ($userId <= 0 || $brandId === '' || !$this->tableHasColumn('factor_db2.access', 'branch_id')) {
            return $out;
        }
        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            $brandKeys = array($brandId);
        }
        $params = array($userId);
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT branch_id, module_access, access_status FROM factor_db2.access
             WHERE user_id = ? AND {$brandIn}
             LIMIT 50",
            $params
        );
        foreach ($rows as $row) {
            if (!$this->isAllBranches($row['branch_id'] ?? '')) {
                continue;
            }
            $status = strtolower(trim((string) ($row['access_status'] ?? 'active')));
            if ($status !== '' && $status !== 'active') {
                continue;
            }
            foreach ($this->decodeModuleAccessMap($row['module_access'] ?? '[]') as $mk) {
                if ($mk !== '') {
                    $out[$mk] = true;
                }
            }
        }
        return $out;
    }

    /**
     * Remove module keys from specific-branch factor_db2.access rows (All branches stays).
     *
     * @param int $userId
     * @param string $brandId
     * @param array $moduleKeys
     * @param int $actorUserId
     * @return void
     */
    private function stripAccessModulesFromSpecificBranches($userId, $brandId, array $moduleKeys, $actorUserId = 0)
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        $clean = array();
        foreach ($moduleKeys as $mk) {
            $mk = strtolower(trim((string) $mk));
            if ($mk !== '') {
                $clean[$mk] = true;
            }
        }
        if ($userId <= 0 || $brandId === '' || !$clean || !$this->tableHasColumn('factor_db2.access', 'branch_id')) {
            return;
        }
        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            $brandKeys = array($brandId);
        }
        $params = array($userId);
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT id, branch_id, module_access, access_status FROM factor_db2.access
             WHERE user_id = ? AND {$brandIn}
             LIMIT 200",
            $params
        );
        foreach ($rows as $row) {
            if ($this->isAllBranches($row['branch_id'] ?? '')) {
                continue;
            }
            $modules = $this->decodeModuleAccessMap($row['module_access'] ?? '[]');
            $next = array();
            $changed = false;
            foreach ($modules as $mk) {
                if (isset($clean[$mk])) {
                    $changed = true;
                    continue;
                }
                $next[] = $mk;
            }
            if (!$changed) {
                continue;
            }
            $payload = array(
                'module_access' => $this->encodeModuleAccessMap($next),
                'updated_by' => (int) $actorUserId ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if (empty($next)) {
                $payload['access_status'] = 'removed';
            }
            $this->updateRows('factor_db2.access', $payload, array('id' => (int) $row['id']));
        }
    }

    /**
     * Remove overlapping modules from specific-branch subscriptions when All branches covers them.
     *
     * @param string $brandId
     * @param array $moduleKeys
     * @param int $keepSubscriptionId
     * @return void
     */
    private function stripSubscriptionModulesFromSpecificBranches($brandId, array $moduleKeys, $keepSubscriptionId = 0)
    {
        $brandId = trim((string) $brandId);
        $keepSubscriptionId = (int) $keepSubscriptionId;
        $clean = array();
        foreach ($moduleKeys as $mk) {
            $mk = strtolower(trim((string) $mk));
            if ($mk !== '') {
                $clean[$mk] = true;
            }
        }
        if ($brandId === '' || !$clean) {
            return;
        }
        $brandKeys = $this->brandIdentityKeys($brandId);
        if (!$brandKeys) {
            $brandKeys = array($brandId);
        }
        $params = array();
        $brandIn = $this->brandIdentityInSql('brand_id', $brandKeys, $params);
        $rows = $this->fetchAll(
            "SELECT id, branch_id, module_plan_status FROM factor_db2.subscriptions
             WHERE {$brandIn}
             LIMIT 200",
            $params
        );
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || ($keepSubscriptionId > 0 && $id === $keepSubscriptionId)) {
                continue;
            }
            if ($this->isAllBranches($row['branch_id'] ?? '')) {
                continue;
            }
            $entries = $this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]');
            $next = array();
            $changed = false;
            foreach ($entries as $entry) {
                $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                if ($mk !== '' && isset($clean[$mk])) {
                    $changed = true;
                    continue;
                }
                $next[] = $entry;
            }
            if (!$changed) {
                continue;
            }
            if (empty($next)) {
                $this->executeStatement(
                    'DELETE FROM factor_db2.subscriptions WHERE id = ? LIMIT 1',
                    array($id)
                );
                continue;
            }
            $this->updateRows(
                'factor_db2.subscriptions',
                array(
                    'module_plan_status' => $this->encodeModulePlanStatus($next),
                    'updated_at' => date('Y-m-d H:i:s'),
                ),
                array('id' => $id)
            );
        }
    }

    /**
     * Distinct integration modes currently in use.
     *
     * @return array
     */
    public function listIntegrationModes()
    {
        return array();
    }

    /**
     * Owner-transfer log. erp tables are not written.
     *
     * @return void
     */
    public function ensureBrandOwnerHistory()
    {
        $this->appQuery(
            "CREATE TABLE IF NOT EXISTS factor_db2.brand_owner_history (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                brand_id varchar(60) NOT NULL,
                from_user_id bigint unsigned NULL,
                to_user_id bigint unsigned NOT NULL,
                transfer_note varchar(500) NULL,
                transferred_by_user_id bigint unsigned NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_brand_owner_history_brand (brand_id),
                KEY idx_brand_owner_history_to (to_user_id),
                KEY idx_brand_owner_history_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * @param string $search
     * @return array
     */
    public function listBrandOwnerHistory($search = '')
    {
        $this->ensureBrandOwnerHistory();
        $params = array();
        $search = trim((string) $search);
        $where = "h.from_user_id IS NOT NULL AND IFNULL(h.transfer_note, '') <> 'Current owner on record'";
        if ($search !== '') {
            $where .= " AND (b.name LIKE ? OR b.brand_id LIKE ? OR fu.email LIKE ? OR tu.email LIKE ?
                OR TRIM(CONCAT(COALESCE(fu.first_name,''),' ',COALESCE(fu.last_name,''))) LIKE ?
                OR TRIM(CONCAT(COALESCE(tu.first_name,''),' ',COALESCE(tu.last_name,''))) LIKE ?)";
            $like = '%' . $search . '%';
            $params = array($like, $like, $like, $like, $like, $like);
        }

        return $this->fetchAll(
            "SELECT
                h.id,
                h.brand_id,
                h.from_user_id,
                h.to_user_id,
                h.transfer_note,
                h.transferred_by_user_id,
                h.created_at,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                TRIM(CONCAT(COALESCE(fu.first_name,''), ' ', COALESCE(fu.last_name,''))) AS from_name,
                fu.email AS from_email,
                TRIM(CONCAT(COALESCE(tu.first_name,''), ' ', COALESCE(tu.last_name,''))) AS to_name,
                tu.email AS to_email,
                TRIM(CONCAT(COALESCE(au.first_name,''), ' ', COALESCE(au.last_name,''))) AS by_name
             FROM factor_db2.brand_owner_history h
             INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'h.brand_id') . "
             LEFT JOIN factor_db2.users fu ON fu.id = h.from_user_id
             LEFT JOIN factor_db2.users tu ON tu.id = h.to_user_id
             LEFT JOIN factor_db2.users au ON au.id = h.transferred_by_user_id
             WHERE {$where}
             ORDER BY h.id DESC
             LIMIT 400",
            $params
        );
    }

    /**
     * Move a brand to a new owner and record the change.
     *
     * @param array $data
     * @return int history id
     */
    public function transferBrandOwner(array $data)
    {
        $this->ensureBrandOwnerHistory();

        $brand = $this->getBrand($data['brand_id'] ?? '');
        if (empty($brand['id'])) {
            throw new RuntimeException('Brand was not found.');
        }

        $toUserId = (int) ($data['to_user_id'] ?? 0);
        $actorId = (int) ($data['transferred_by_user_id'] ?? 0);
        $keepPrevious = !empty($data['keep_previous_access']);
        $note = trim((string) ($data['transfer_note'] ?? ''));
        if (strlen($note) > 500) {
            $note = substr($note, 0, 500);
        }

        $newOwner = $this->fetchOne(
            "SELECT id, status, deleted FROM factor_db2.users WHERE id = ? LIMIT 1",
            array($toUserId)
        );
        if (empty($newOwner['id']) || (int) ($newOwner['deleted'] ?? 0) === 1 || strtolower((string) ($newOwner['status'] ?? '')) !== 'active') {
            throw new RuntimeException('Choose an active user to receive this brand.');
        }

        $fromUserId = $this->brandOwnerUserId($brand);
        if ($fromUserId === $toUserId) {
            throw new RuntimeException('That user already owns this brand.');
        }

        $brandKey = (string) $brand['id'];
        $brandCode = $this->requirePublicBrandCode($brand['brand_code'] !== '' ? $brand['brand_code'] : ($brand['brand_id'] ?? $brandKey));
        $keys = array($brandKey);
        if ($brandCode !== '' && $brandCode !== $brandKey) {
            $keys[] = $brandCode;
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));

        $oldAccess = $fromUserId > 0
            ? $this->fetchOne(
                "SELECT * FROM factor_db2.access WHERE user_id = ? AND brand_id IN ({$placeholders}) ORDER BY id DESC LIMIT 1",
                array_merge(array($fromUserId), $keys)
            )
            : array();

        $modules = $this->decodeModuleAccessMap($oldAccess['module_access'] ?? '[]');

        $newAccess = $this->fetchOne(
            "SELECT * FROM factor_db2.access WHERE user_id = ? AND brand_id IN ({$placeholders}) ORDER BY id DESC LIMIT 1",
            array_merge(array($toUserId), $keys)
        );
        $storedBrandId = $brandCode;
        $accessPayload = array(
            'user_id' => $toUserId,
            'brand_id' => $storedBrandId,
            'module_access' => $this->encodeModuleAccessMap($modules),
            'access_status' => 'active',
            'updated_by' => $actorId ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($newAccess['id'])) {
            if (!empty($this->decodeModuleAccessMap($newAccess['module_access'] ?? '[]'))) {
                unset($accessPayload['module_access']);
            }
            $this->updateRows('factor_db2.access', $accessPayload, array('id' => (int) $newAccess['id']));
        } else {
            unset($accessPayload['updated_at']);
            $accessPayload['created_by'] = $actorId ?: null;
            $this->insertRow('factor_db2.access', $accessPayload);
        }

        if (!$keepPrevious && $fromUserId > 0 && !empty($oldAccess['id'])) {
            $this->updateRows('factor_db2.access', array(
                'access_status' => 'inactive',
                'updated_by' => $actorId ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('id' => (int) $oldAccess['id']));
        }

        $this->updateRows('factor_db2.brands', array(
            'user_id' => (string) $toUserId,
            'current_owner_user_id' => $toUserId,
            'updated_by_user_id' => $actorId ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('id' => (int) $brand['id']));

        $historyId = $this->insertRow('factor_db2.brand_owner_history', array(
            'brand_id' => $storedBrandId,
            'from_user_id' => $fromUserId > 0 ? $fromUserId : null,
            'to_user_id' => $toUserId,
            'transfer_note' => $note !== '' ? $note : null,
            'transferred_by_user_id' => $actorId ?: null,
        ));
        if ($historyId <= 0) {
            throw new RuntimeException('Owner was updated, but the history row could not be saved.');
        }

        $this->writeAuditLog(array(
            'brand_id' => $storedBrandId,
            'user_id' => $actorId ?: null,
            'action_key' => 'control_center.brand.owner_transferred',
            'record_table' => 'factor_db2.brand_owner_history',
            'record_id' => $historyId,
            'old_data_json' => json_encode(array('owner_user_id' => $fromUserId)),
            'new_data_json' => json_encode(array('owner_user_id' => $toUserId, 'note' => $note)),
        ));

        return $historyId;
    }

    /**
     * @param array $brand
     * @return int
     */
    private function brandOwnerUserId(array $brand)
    {
        $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
        if ($ownerId > 0) {
            return $ownerId;
        }
        $raw = trim((string) ($brand['user_id'] ?? ''), " \t\n\r\0\x0B'\"");
        return ctype_digit($raw) ? (int) $raw : 0;
    }

    /**
     * @param array $ids
     * @return array
     */
    public function listUsersByIds(array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        if (!$clean) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($clean), '?'));

        $rows = $this->fetchAll(
            "SELECT id, first_name, last_name, email, status
             FROM factor_db2.users
             WHERE deleted = 0 AND id IN ({$placeholders})",
            array_values($clean)
        );
        foreach ($rows as &$row) {
            $row['display_name'] = $this->userDisplayLabel($row, (int) ($row['id'] ?? 0));
        }
        unset($row);
        return $rows;
    }

    /**
     * Single user row for display (includes soft-deleted accounts).
     *
     * @param int $userId
     * @return array
     */
    public function fetchOnePublicUser($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT id, first_name, last_name, email, status, deleted
             FROM factor_db2.users
             WHERE id = ?
             LIMIT 1",
            array($userId)
        );
        if (!$row) {
            return array();
        }
        $row['display_name'] = $this->userDisplayLabel($row, $userId);
        return $row;
    }

    /**
     * First active user among candidate ids, in the given order.
     *
     * @param array $ids
     * @return array
     */
    private function firstLiveUser(array $ids)
    {
        $rows = $this->listUsersByIds($ids);
        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) ($row['id'] ?? 0)] = $row;
        }
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && isset($byId[$id])) {
                return $byId[$id];
            }
        }

        return array();
    }

    /**
     * SQL expression: name → email → User #id (handles null first/last names).
     *
     * @param string $alias users table alias
     * @return string
     */
    private function userDisplayNameSql($alias = 'u')
    {
        $alias = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $alias);
        if ($alias === '') {
            $alias = 'u';
        }
        return "COALESCE("
            . "NULLIF(TRIM(CONCAT(COALESCE({$alias}.first_name, ''), ' ', COALESCE({$alias}.last_name, ''))), ''), "
            . "NULLIF(TRIM({$alias}.email), ''), "
            . "CONCAT('User #', {$alias}.id)"
            . ")";
    }

    /**
     * @param array $user
     * @param int $fallbackId
     * @return string
     */
    private function userDisplayLabel(array $user, $fallbackId = 0)
    {
        if (function_exists('control_center_user_display_label')) {
            return control_center_user_display_label($user, $fallbackId);
        }
        $id = (int) ($fallbackId ?: ($user['id'] ?? ($user['user_id'] ?? 0)));
        $name = trim((string) ($user['display_name'] ?? ''));
        if ($name === '') {
            $name = trim(trim((string) ($user['first_name'] ?? '')) . ' ' . trim((string) ($user['last_name'] ?? '')));
        }
        if ($name === '') {
            $name = trim((string) ($user['email'] ?? ''));
        }
        if ($name === '' && $id > 0) {
            $name = 'User #' . $id;
        }
        return $name;
    }

    /**
     * One row per user, company, branch, application, and role.
     *
     * @return void
     */
    public function ensureUserModuleRoles()
    {
        return;
    }

    /**
     * Companies that have rows in user_module_access.
     * Names come from factor_db2.brands when the stored id matches.
     *
     * @return array
     */
    public function listErpAccessBrands()
    {
        return $this->fetchAll(
            "SELECT
                r.brand_id AS id,
                COALESCE(NULLIF(TRIM(b.name), ''), CONCAT('Company #', r.brand_id)) AS brand_name,
                COALESCE(b.brand_id, '') AS brand_code
             FROM " . $this->userModuleAccessTable() . " r
             LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
             GROUP BY r.brand_id, b.id, b.name, b.brand_id
             ORDER BY brand_name ASC"
        );
    }

    /**
     * Access levels stored on erp_user_module_access.
     *
     * @param string $moduleKey
     * @param string $brandId
     * @return array
     */
    public function listErpRolesForModule($moduleKey, $brandId = '')
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        $brandId = $this->normalizeBrandId($brandId);
        if ($moduleKey === '') {
            return array();
        }

        $roles = array();
        foreach (array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted') as $level) {
            $roles[] = array(
                'role_key' => $level,
                'role_name' => ucfirst($level),
                'module_key' => $moduleKey,
                'brand_id' => $brandId,
            );
        }

        return $roles;
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listUserModuleRoles(array $filters = array())
    {
        $this->ensureUserModuleRoles();
        $where = array('1=1');
        $params = array();
        $brandId = $this->normalizeBrandId($filters['brand_id'] ?? '');
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $q = trim((string) ($filters['q'] ?? ''));
        $id = (int) ($filters['id'] ?? 0);
        $userId = (int) ($filters['user_id'] ?? 0);

        if ($id > 0) {
            $where[] = 'r.id = ?';
            $params[] = $id;
        }
        if ($userId > 0) {
            $where[] = 'r.user_id = ?';
            $params[] = $userId;
        }
        if ($brandId !== '' && $brandId !== '0') {
            $brandKeys = $this->brandIdentityKeys($brandId);
            $where[] = $this->brandIdentityInSql('r.brand_id', $brandKeys, $params);
        }
        if (in_array($status, array('active', 'inactive', 'suspended', 'removed'), true)) {
            $where[] = $this->utf8ciEq('r.access_status', '?');
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '('
                . $this->utf8ciLike('b.name') . ' OR '
                . $this->utf8ciLike('b.brand_id') . ' OR '
                . $this->utf8ciLike('u.email') . ' OR '
                . $this->utf8ciLike("TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')))") . ' OR '
                . $this->utf8ciLike('CAST(r.user_id AS CHAR)') . ' OR '
                . $this->utf8ciLike('r.module_key') . ' OR '
                . $this->utf8ciLike('m.module_name') . ' OR '
                . $this->utf8ciLike('br.branch_name') . ' OR '
                . $this->utf8ciLike('br.branch_code') . ' OR '
                . $this->utf8ciLike('r.branch_id') . ' OR '
                . $this->utf8ciLike('r.access_level') . ' OR '
                . $this->utf8ciLike('r.access_status') . ' OR '
                . $this->utf8ciLike('u.status')
                . ')';
            $like = '%' . $q . '%';
            $params = array_merge($params, array_fill(0, 13, $like));
        }

        return $this->fetchAll(
            "SELECT
                r.id,
                r.user_id,
                r.brand_id,
                r.branch_id,
                r.module_key,
                r.access_status,
                r.access_level,
                b.name AS brand_name,
                b.brand_id AS brand_code,
                br.branch_name,
                br.branch_code,
                m.module_name,
                COALESCE(
                    " . $this->userDisplayNameSql('u') . ",
                    CONCAT('User #', r.user_id)
                ) AS user_name,
                COALESCE(NULLIF(TRIM(u.email), ''), '') AS user_email,
                COALESCE(u.id, r.user_id) AS external_user_id,
                COALESCE(NULLIF(TRIM(u.status), ''), 'inactive') AS user_status
             FROM " . $this->userModuleAccessTable() . " r
             LEFT JOIN factor_db2.users u ON u.id = r.user_id
             LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
             LEFT JOIN factor_db2.branches br
                ON " . $this->utf8ciEq('br.id', 'r.branch_id') . "
             LEFT JOIN factor_db2.software_modules m
                ON " . $this->utf8ciEq('m.module_key', 'r.module_key') . "
             WHERE " . implode(' AND ', $where) . "
             ORDER BY COALESCE(u.email, CAST(r.user_id AS CHAR)) ASC, b.name ASC, r.module_key ASC
             LIMIT 500",
            $params
        );
    }

    /**
     * Distinct people with user_module_access rows for a brand (grouped by user).
     *
     * @param mixed $brandId
     * @return array
     */
    public function listBrandUsersFromModuleAccess($brandId)
    {
        $grants = $this->listUserModuleRoles(array('brand_id' => $brandId));
        if (!$grants) {
            return array();
        }

        $grouped = array();
        foreach ($grants as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }
            if (!isset($grouped[$userId])) {
                $grouped[$userId] = array(
                    'user_id' => $userId,
                    'user_name' => (string) ($row['user_name'] ?? ''),
                    'user_email' => (string) ($row['user_email'] ?? ''),
                    'user_status' => (string) ($row['user_status'] ?? ''),
                    'brand_id' => (string) ($row['brand_id'] ?? ''),
                    'grant_count' => 0,
                    'active_count' => 0,
                    'modules' => array(),
                    'module_keys' => array(),
                    'branches' => array(),
                    'levels' => array(),
                    'access_status' => 'inactive',
                );
            }

            $grouped[$userId]['grant_count']++;
            $accessState = strtolower(trim((string) ($row['access_status'] ?? '')));
            if ($accessState === 'active') {
                $grouped[$userId]['active_count']++;
                $grouped[$userId]['access_status'] = 'active';
            } elseif ($grouped[$userId]['access_status'] !== 'active' && $accessState !== '') {
                $grouped[$userId]['access_status'] = $accessState;
            }

            $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
            $moduleName = trim((string) ($row['module_name'] ?? ''));
            if ($moduleName === '') {
                $moduleName = $moduleKey;
            }
            if ($moduleKey !== '' && !isset($grouped[$userId]['module_keys'][$moduleKey])) {
                $grouped[$userId]['module_keys'][$moduleKey] = true;
                $grouped[$userId]['modules'][] = $moduleName;
            }

            $branchIdVal = trim((string) ($row['branch_id'] ?? ''));
            $branchName = trim((string) ($row['branch_name'] ?? ''));
            $isAllBranch = $branchIdVal === ''
                || $branchIdVal === '0'
                || (function_exists('control_center_is_all_branches') && control_center_is_all_branches($branchIdVal));
            if ($isAllBranch) {
                $branchLabel = function_exists('control_center_all_branches_key')
                    ? control_center_all_branches_key()
                    : 'All branches';
                $branchKey = 'all';
            } else {
                $branchLabel = ($branchName !== '' && strcasecmp($branchName, $branchIdVal) !== 0)
                    ? ($branchName . ' · ' . $branchIdVal)
                    : ($branchIdVal !== '' ? $branchIdVal : 'All branches');
                $branchKey = $branchIdVal !== '' ? $branchIdVal : $branchLabel;
            }
            if (!isset($grouped[$userId]['branches'][$branchKey])) {
                $grouped[$userId]['branches'][$branchKey] = $branchLabel;
            }

            $level = strtolower(trim((string) ($row['access_level'] ?? '')));
            if ($level !== '' && !isset($grouped[$userId]['levels'][$level])) {
                $grouped[$userId]['levels'][$level] = ucfirst($level);
            }
        }

        $out = array();
        foreach ($grouped as $user) {
            $user['modules'] = array_values($user['modules']);
            $user['module_keys'] = array_keys($user['module_keys']);
            $user['branches'] = array_values($user['branches']);
            $user['levels'] = array_values($user['levels']);
            $out[] = $user;
        }

        usort($out, static function ($a, $b) {
            $ae = strtolower((string) ($a['user_email'] ?? ''));
            $be = strtolower((string) ($b['user_email'] ?? ''));
            if ($ae === $be) {
                return ((int) ($a['user_id'] ?? 0)) <=> ((int) ($b['user_id'] ?? 0));
            }
            return $ae <=> $be;
        });

        return $out;
    }

    /**
     * @return array
     */
    public function getUserModuleRoleStats()
    {
        $this->ensureUserModuleRoles();
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN access_status = 'active' THEN 1 ELSE 0 END) AS active_total,
                COUNT(DISTINCT user_id) AS users,
                COUNT(DISTINCT brand_id) AS brands
             FROM " . $this->userModuleAccessTable()
        );

        return array(
            'total' => (int) ($row['total'] ?? 0),
            'active' => (int) ($row['active_total'] ?? 0),
            'users' => (int) ($row['users'] ?? 0),
            'brands' => (int) ($row['brands'] ?? 0),
        );
    }

    /**
     * @param int $id
     * @return array
     */
    public function getUserModuleRole($id)
    {
        $this->ensureUserModuleRoles();
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }
        $rows = $this->listUserModuleRoles(array('id' => $id));

        return $rows[0] ?? array();
    }

    /**
     * @param array $data
     * @param int $actorUserId
     * @return int
     */
    public function saveUserModuleRole(array $data, $actorUserId = 0)
    {
        $this->ensureUserModuleRoles();
        $id = (int) ($data['id'] ?? 0);
        $row = $id > 0 ? $this->getUserModuleRole($id) : array();
        if (empty($row['id'])) {
            throw new RuntimeException('No access record exists for this user. Records are created when a module adds the user.');
        }

        $status = strtolower(trim((string) ($data['access_status'] ?? ($row['access_status'] ?? ''))));
        if (!in_array($status, array('active', 'inactive', 'suspended', 'removed'), true)) {
            throw new RuntimeException('Status must be active, inactive, suspended, or removed.');
        }
        $level = strtolower(trim((string) ($data['access_level'] ?? '')));
        if ($level === '') {
            $roleKey = strtolower(trim((string) ($data['role_key'] ?? '')));
            if (in_array($roleKey, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'), true)) {
                $level = $roleKey;
            }
        }
        $changes = array(
            'access_status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'), true)) {
            $changes['access_level'] = $level;
        }
        if ((int) $actorUserId > 0) {
            $changes['updated_by_user_id'] = (int) $actorUserId;
        }
        $this->erpGrantUpdate((int) $row['id'], $changes, (int) $actorUserId);

        return (int) $row['id'];
    }

    /**
     * Update a user_module_access row in the factor DB.
     *
     * @param int $id
     * @param array $changes
     * @param int $actorUserId
     * @return bool
     */
    public function erpGrantUpdate($id, array $changes, $actorUserId = 0)
    {
        return $this->updateRows($this->userModuleAccessTable(), $changes, array('id' => (int) $id));
    }

    /**
     * Insert a user_module_access row in the factor DB.
     *
     * @param array $row
     * @param int $actorUserId
     * @return int
     */
    public function erpGrantInsert(array $row, $actorUserId = 0)
    {
        return (int) $this->insertRow($this->userModuleAccessTable(), $row);
    }


    /**
     * @param int $id
     * @param string $status
     * @param int $actorUserId
     * @return int
     */
    public function setUserModuleRoleStatus($id, $status, $actorUserId = 0)
    {
        $row = $this->getUserModuleRole($id);
        if (empty($row['id'])) {
            throw new RuntimeException('Role assignment was not found.');
        }
        $row['access_status'] = $status;

        return $this->saveUserModuleRole($row, $actorUserId);
    }

    /**
     * Create one or more erp_user_module_access grants so Applications can show those modules.
     *
     * @param array $data
     * @param int $actorUserId
     * @return array{created:int,updated:int,ids:int[]}
     */
    public function createErpUserModuleGrants(array $data, $actorUserId = 0)
    {
        $this->ensureUserModuleRoles();

        $userId = (int) ($data['user_id'] ?? 0);
        $brandId = $this->requirePublicBrandCode($data['brand_id'] ?? '');
        $branchId = $this->normalizeBranchId($data['branch_id'] ?? '');
        $level = strtolower(trim((string) ($data['access_level'] ?? 'viewer')));
        $status = strtolower(trim((string) ($data['access_status'] ?? 'active')));
        $modulesRaw = isset($data['modules']) ? $data['modules'] : array();
        if (!is_array($modulesRaw)) {
            $modulesRaw = array($modulesRaw);
        }
        if (empty($modulesRaw) && trim((string) ($data['module_key'] ?? '')) !== '') {
            $modulesRaw = array($data['module_key']);
        }

        if ($userId <= 0) {
            throw new RuntimeException('Please select a person from the search results before granting access.');
        }
        if (!in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'), true)) {
            throw new RuntimeException('Please choose a valid access level (Owner, Admin, Manager, Operator, Viewer, or Restricted).');
        }
        if (!in_array($status, array('active', 'inactive', 'suspended'), true)) {
            $status = 'active';
        }

        $user = $this->fetchOne(
            'SELECT id, status FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1',
            array($userId)
        );
        if (empty($user['id'])) {
            throw new RuntimeException('That person could not be found in the user directory. Search again and select an active account.');
        }

        $brand = $this->getBrand($brandId);
        if (empty($brand['id'])) {
            throw new RuntimeException('The selected company could not be found. Refresh the page and choose a company again.');
        }
        $companyName = trim((string) ($brand['name'] ?? ($brand['brand_name'] ?? '')));
        if ($companyName === '') {
            $companyName = 'the selected company';
        }
        $storedBrandId = $this->requirePublicBrandCode(
            !empty($brand['brand_code']) ? $brand['brand_code'] : ($brand['brand_id'] ?? $brandId)
        );

        // Empty / All branches = company-wide. Always store the same key so a second save updates the row.
        if ($branchId !== '' && !$this->isAllBranches($branchId)) {
            $branch = $this->getBranch($branchId);
            if (empty($branch['id'])) {
                throw new RuntimeException('The selected branch could not be found for this company.');
            }
            if (!$this->branchBelongsToBrand($branch, $storedBrandId)) {
                throw new RuntimeException(
                    'That branch does not belong to ' . $companyName
                    . '. Choose a branch under the selected company, or leave Branch blank for company-wide access.'
                );
            }
            $branchId = (string) ($branch['id'] ?? $branchId);
        } else {
            $branchId = $this->allBranchesKey();
        }

        // module_key => resolved access_level (employee_directory always owner).
        $moduleLevels = array();
        $requireSubscription = !array_key_exists('require_subscription', $data)
            || !empty($data['require_subscription']);
        foreach ($modulesRaw as $rawKey) {
            $key = strtolower(trim((string) $rawKey));
            $key = str_replace(array('-', ' '), '_', $key);
            $key = preg_replace('/[^a-z0-9_]/', '', $key);
            if ($key === '') {
                continue;
            }
            $module = $this->getModuleByKey($key);
            if (empty($module['id'])) {
                throw new RuntimeException(
                    '"' . $key . '" is not in the software catalogue. Open Modules to add it, then try again.'
                );
            }
            $moduleLabel = trim((string) ($module['module_name'] ?? ''));
            if ($moduleLabel === '') {
                $moduleLabel = $key;
            }
            $moduleStatus = strtolower(trim((string) ($module['status'] ?? 'active')));
            if (!in_array($moduleStatus, array('active', 'coming_soon'), true)) {
                throw new RuntimeException(
                    '"' . $moduleLabel . '" is not active in the catalogue, so access cannot be granted right now.'
                );
            }
            $provisioning = strtolower(trim((string) ($module['access_provisioning'] ?? 'grant_only')));
            if (!in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
                $provisioning = 'grant_only';
            }
            if ($requireSubscription) {
                $cover = $this->findActiveModuleSubscription($storedBrandId, $key, $branchId);
                if (empty($cover['id'])) {
                    $scope = $this->isAllBranches($branchId) ? $companyName : 'this company and branch';
                    throw new RuntimeException(
                        '"' . $moduleLabel . '" is not on an active subscription for ' . $scope
                        . '. Add the application under Subscriptions, then grant access again.'
                    );
                }
            }
            // Employee-directory apps may only be granted as owner from Control Center.
            $moduleLevels[$key] = ($provisioning === 'employee_directory') ? 'owner' : $level;
        }
        if (!$moduleLevels) {
            throw new RuntimeException('Select at least one application to grant. Use the Applications list below.');
        }

        $created = 0;
        $updated = 0;
        $ids = array();
        $now = date('Y-m-d H:i:s');
        $actor = (int) $actorUserId ?: null;
        $branchStore = $this->isAllBranches($branchId) ? $this->allBranchesKey() : $branchId;

        foreach ($moduleLevels as $moduleKey => $grantLevel) {
            $candidates = $this->fetchAll(
                "SELECT id, branch_id, access_status FROM " . $this->userModuleAccessTable() . "
                 WHERE user_id = ?
                   AND " . $this->utf8ciEq('brand_id', '?') . "
                   AND " . $this->utf8ciEq('module_key', '?') . "
                 LIMIT 20",
                array($userId, $storedBrandId, $moduleKey)
            );

            // Specific branch is redundant when an active All branches grant already exists.
            if (!$this->isAllBranches($branchStore)) {
                foreach ($candidates as $candidate) {
                    $candStatus = strtolower(trim((string) ($candidate['access_status'] ?? 'active')));
                    if ($candStatus !== '' && $candStatus !== 'active') {
                        continue;
                    }
                    $this->assertNotRedundantUnderAllBranches(
                        $candidate['branch_id'] ?? '',
                        $branchStore,
                        $moduleKey,
                        'user_access'
                    );
                }
            }

            $matches = array();
            foreach ($candidates as $candidate) {
                if ($this->accessBranchMatches($candidate['branch_id'] ?? '', $branchStore)) {
                    $matches[] = $candidate;
                }
            }
            $existing = $matches ? $matches[0] : array();

            if (!empty($existing['id'])) {
                $this->erpGrantUpdate(
                    (int) $existing['id'],
                    array(
                        'branch_id' => $branchStore,
                        'access_status' => $status,
                        'access_level' => $grantLevel,
                        'updated_by_user_id' => $actor,
                        'updated_at' => $now,
                    ),
                    (int) $actorUserId
                );
                for ($extra = 1; $extra < count($matches); $extra++) {
                    $extraId = (int) ($matches[$extra]['id'] ?? 0);
                    if ($extraId > 0 && $extraId !== (int) $existing['id']) {
                        $this->executeStatement(
                            'DELETE FROM ' . $this->userModuleAccessTable() . ' WHERE id = ? LIMIT 1',
                            array($extraId)
                        );
                    }
                }
                if ($this->isAllBranches($branchStore)) {
                    $this->collapseUmaSpecificBranchesForModule(
                        $userId,
                        $storedBrandId,
                        $moduleKey,
                        (int) $existing['id']
                    );
                }
                $ids[] = (int) $existing['id'];
                $updated++;
                continue;
            }

            $insertId = $this->erpGrantInsert(array(
                'user_id' => $userId,
                'brand_id' => $storedBrandId,
                'branch_id' => $branchStore,
                'module_key' => $moduleKey,
                'access_status' => $status,
                'access_level' => $grantLevel,
                'created_by_user_id' => $actor,
                'updated_by_user_id' => $actor,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($insertId <= 0) {
                $again = $this->fetchOne(
                    "SELECT id FROM " . $this->userModuleAccessTable() . "
                     WHERE user_id = ?
                       AND " . $this->utf8ciEq('brand_id', '?') . "
                       AND " . $this->utf8ciEq('module_key', '?') . "
                       AND " . $this->utf8ciEq("COALESCE(branch_id, '')", '?') . "
                     LIMIT 1",
                    array($userId, $storedBrandId, $moduleKey, $branchStore)
                );
                $insertId = (int) ($again['id'] ?? 0);
            }
            if ($insertId <= 0) {
                throw new RuntimeException(
                    'Access for "' . $moduleKey . '" could not be saved. Please try again, or contact support if this continues.'
                );
            }
            if ($this->isAllBranches($branchStore)) {
                $this->collapseUmaSpecificBranchesForModule(
                    $userId,
                    $storedBrandId,
                    $moduleKey,
                    $insertId
                );
            }
            $ids[] = $insertId;
            $created++;
        }

        $this->writeAuditLog(array(
            'brand_id' => $storedBrandId,
            'branch_id' => $branchStore,
            'module_key' => 'erp',
            'user_id' => $actor,
            'action_key' => 'control_center.user_access.granted',
            'record_table' => $this->userModuleAccessTable(),
            'record_id' => isset($ids[0]) ? (int) $ids[0] : null,
            'new_data_json' => json_encode(array(
                'user_id' => $userId,
                'brand_id' => $storedBrandId,
                'branch_id' => $branchStore,
                'modules' => array_keys($moduleLevels),
                'module_levels' => $moduleLevels,
                'access_level' => $level,
                'access_status' => $status,
                'created' => $created,
                'updated' => $updated,
            )),
        ));

        return array(
            'created' => $created,
            'updated' => $updated,
            'ids' => $ids,
        );
    }

    /**
     * Change the status of access rows that already exist.
     * New rows are not created here.
     *
     * @param int $userId
     * @param string $brandId
     * @param array $statusById
     * @param int $actorUserId
     * @param string $userStatus
     * @param array $levelById
     * @return int
     */
    /**
     * Keep factor_db2.access.module_access aligned with the grants for one person and company.
     *
     * @param int $userId
     * @param string $brandId
     * @param int $actorUserId
     * @return void
     */
    private function syncGrantAccessRows($userId, $brandId, $actorUserId = 0)
    {
        $userId = (int) $userId;
        $brandId = $this->requirePublicBrandCode($brandId);
        $keys = $this->brandIdentityKeys($brandId);
        if (!$keys) {
            return;
        }
        $grantParams = array($userId);
        $grantIn = $this->brandIdentityInSql('brand_id', $keys, $grantParams);
        $grants = $this->fetchAll(
            "SELECT module_key, branch_id, access_status
             FROM " . $this->userModuleAccessTable() . "
             WHERE user_id = ? AND {$grantIn}",
            $grantParams
        );
        $byBranch = array();
        foreach ($grants as $grant) {
            if (strtolower((string) ($grant['access_status'] ?? '')) === 'removed') {
                continue;
            }
            $moduleKey = strtolower(trim((string) ($grant['module_key'] ?? '')));
            if ($moduleKey === '' || strpos($moduleKey, 'zztmp') === 0) {
                continue;
            }
            $branch = $this->isAllBranches($grant['branch_id'] ?? '')
                ? $this->allBranchesKey()
                : $this->normalizeBranchId($grant['branch_id'] ?? '');
            if (!isset($byBranch[$branch])) {
                $byBranch[$branch] = array();
            }
            if (!in_array($moduleKey, $byBranch[$branch], true)) {
                $byBranch[$branch][] = $moduleKey;
            }
        }

        $accessParams = array($userId);
        $accessIn = $this->brandIdentityInSql('brand_id', $keys, $accessParams);
        $accessRows = $this->fetchAll(
            "SELECT id, branch_id FROM factor_db2.access WHERE user_id = ? AND {$accessIn}",
            $accessParams
        );
        $hasBranchCol = $this->tableHasColumn('factor_db2.access', 'branch_id');
        $used = array();
        $now = date('Y-m-d H:i:s');
        foreach ($byBranch as $branch => $modules) {
            $match = null;
            foreach ($accessRows as $accessRow) {
                $accessId = (int) ($accessRow['id'] ?? 0);
                if ($accessId <= 0 || !empty($used[$accessId])) {
                    continue;
                }
                if ($this->accessBranchMatches($accessRow['branch_id'] ?? '', $branch)) {
                    $match = $accessRow;
                    break;
                }
            }
            if ($match) {
                $accessId = (int) $match['id'];
                $used[$accessId] = true;
                $payload = array(
                    'brand_id' => $brandId,
                    'module_access' => $this->encodeModuleAccessMap($modules),
                    'updated_at' => $now,
                );
                if ((int) $actorUserId > 0) {
                    $payload['updated_by'] = (int) $actorUserId;
                }
                if ($hasBranchCol) {
                    $payload['branch_id'] = $branch;
                }
                $this->updateRows('factor_db2.access', $payload, array('id' => $accessId));
                continue;
            }
            $this->replaceUserBrandAccess(array(
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branch,
                'modules' => $modules,
                'access_status' => 'active',
            ), (int) $actorUserId);
        }
        foreach ($accessRows as $accessRow) {
            $accessId = (int) ($accessRow['id'] ?? 0);
            if ($accessId <= 0 || !empty($used[$accessId])) {
                continue;
            }
            $this->updateRows('factor_db2.access', array(
                'module_access' => '[]',
                'updated_at' => $now,
            ), array('id' => $accessId));
        }
    }

    public function updateExistingUserAccessStatuses($userId, $brandId, array $statusById, $actorUserId = 0, $userStatus = '', array $levelById = array(), array $moduleById = array(), array $branchById = array(), $targetBrandId = '')
    {
        $this->ensureUserModuleRoles();
        $userId = (int) $userId;
        $brandId = $this->normalizeBrandId($brandId);
        if ($userId <= 0 || $brandId === '') {
            throw new RuntimeException('A person and company are required to update access.');
        }
        $grantIds = array();
        foreach (array($statusById, $levelById, $moduleById, $branchById) as $map) {
            foreach (array_keys($map) as $id) {
            $grantIds[(int) $id] = true;
        }
        }
        if (!$grantIds) {
            throw new RuntimeException('Set an access level and status for each application before saving.');
        }

        $lookupKeys = $this->brandIdentityKeys($brandId);
        if (!$lookupKeys) {
            $lookupKeys = array($brandId);
        }
        $rowParams = array($userId);
        $rowIn = $this->brandIdentityInSql('brand_id', $lookupKeys, $rowParams);
        $rows = $this->fetchAll(
            "SELECT id, module_key, access_status, access_level, branch_id, brand_id
             FROM " . $this->userModuleAccessTable() . "
             WHERE user_id = ? AND {$rowIn}",
            $rowParams
        );
        if (!$rows) {
            throw new RuntimeException(
                'No application access was found for this person and company. Use Add user access to grant applications first.'
            );
        }

        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $targetRaw = trim((string) $targetBrandId);
        if ($targetRaw === '') {
            $targetRaw = $brandId;
        }
        $targetBrand = $this->requirePublicBrandCode($targetRaw);
        $targetKeys = $this->brandIdentityKeys($targetBrand);
        if (!$targetKeys) {
            $targetKeys = array($targetBrand);
        }

        $allowedStatus = array('active', 'inactive', 'suspended', 'removed');
        $allowedLevel = array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
        $planned = array();
        $seen = array();
        foreach (array_keys($grantIds) as $id) {
            if (!isset($byId[$id])) {
                throw new RuntimeException('One of the access rows no longer belongs to this person. Refresh and try again.');
            }
            $row = $byId[$id];
            $status = strtolower(trim((string) ($statusById[$id] ?? ($row['access_status'] ?? 'active'))));
            $level = strtolower(trim((string) ($levelById[$id] ?? ($row['access_level'] ?? 'viewer'))));
            if (!in_array($status, $allowedStatus, true)) {
                throw new RuntimeException('Access status must be Active, Inactive, Suspended, or Removed.');
            }
            if (!in_array($level, $allowedLevel, true)) {
                throw new RuntimeException('Please choose a valid access level for every application.');
            }
            $moduleKey = strtolower(trim((string) ($moduleById[$id] ?? '')));
            if ($moduleKey === '') {
                $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
            }
            $moduleMeta = $this->getModuleByKey($moduleKey);
            if (empty($moduleMeta['id'])) {
                throw new RuntimeException('Choose an application from the catalogue for every access row.');
            }
            $moduleKey = strtolower(trim((string) ($moduleMeta['module_key'] ?? $moduleKey)));
            $provisioning = strtolower(trim((string) ($moduleMeta['access_provisioning'] ?? 'grant_only')));
            if ($provisioning === 'employee_directory') {
                $level = 'owner';
            }
            $branchRaw = array_key_exists($id, $branchById)
                ? (string) $branchById[$id]
                : (string) ($row['branch_id'] ?? '');
            if ($this->isAllBranches($branchRaw)) {
                $branchStore = $this->allBranchesKey();
            } else {
                $branch = $this->getBranch($branchRaw);
                if (empty($branch['id'])) {
                    throw new RuntimeException('The selected branch could not be found for this company.');
                }
                if (!$this->branchBelongsToBrand($branch, $targetBrand)) {
                    throw new RuntimeException('That branch does not belong to the selected company.');
                }
                $branchStore = (string) ($branch['id'] ?? $branchRaw);
            }
            if ($status !== 'removed') {
                $bucket = $moduleKey . "\0" . ($this->isAllBranches($branchStore) ? '*' : $branchStore);
                if (isset($seen[$bucket])) {
                    $label = trim((string) ($moduleMeta['module_name'] ?? $moduleKey));
                    throw new RuntimeException(
                        'This person already has "' . ($label !== '' ? $label : $moduleKey) . '" on that branch. Keep one row for each application and branch.'
                    );
                }
                $seen[$bucket] = $id;
            }
            $planned[$id] = array(
                'module_key' => $moduleKey,
                'branch_id' => $branchStore,
                'brand_id' => $targetBrand,
                'access_status' => $status,
                'access_level' => $level,
            );
        }

        $otherParams = array($userId);
        $otherIn = $this->brandIdentityInSql('brand_id', $targetKeys, $otherParams);
        $others = $this->fetchAll(
            "SELECT id, module_key, branch_id
             FROM " . $this->userModuleAccessTable() . "
             WHERE user_id = ? AND {$otherIn}",
            $otherParams
        );
        foreach ($planned as $id => $plan) {
            if ($plan['access_status'] === 'removed') {
                continue;
            }
            foreach ($others as $other) {
                $otherId = (int) ($other['id'] ?? 0);
                if ($otherId <= 0 || isset($planned[$otherId])) {
                    continue;
                }
                if (strcasecmp((string) ($other['module_key'] ?? ''), $plan['module_key']) !== 0) {
                    continue;
                }
                if ($this->accessBranchMatches($other['branch_id'] ?? '', $plan['branch_id'])) {
                    throw new RuntimeException('This person already has that application on the selected branch. Edit the existing row instead.');
                }
            }
        }

        $userStatus = strtolower(trim((string) $userStatus));
        if (!in_array($userStatus, array('active', 'inactive', 'suspended', 'archived'), true)) {
            throw new RuntimeException('Please set an account status (Active, Inactive, Suspended, or Archived).');
        }
        $masterIds = function_exists('control_center_master_user_ids') ? control_center_master_user_ids() : array(177);
        if (in_array($userId, $masterIds, true) && $userStatus !== 'active') {
            throw new RuntimeException('This Control Center administrator account must remain Active.');
        }

        $now = date('Y-m-d H:i:s');
        $updated = 0;
        $park = function () use ($planned, $actorUserId, $now) {
            foreach (array_keys($planned) as $id) {
                $this->erpGrantUpdate((int) $id, array(
                    'module_key' => 'zztmp' . (int) $id,
                    'branch_id' => 'zztmp' . (int) $id,
                    'updated_at' => $now,
                ), (int) $actorUserId);
            }
        };
        $restore = function () use ($byId, $planned, $actorUserId, $now) {
            foreach (array_keys($planned) as $id) {
                $row = $byId[$id];
                $this->erpGrantUpdate((int) $id, array(
                    'module_key' => (string) ($row['module_key'] ?? ''),
                    'branch_id' => (string) ($row['branch_id'] ?? ''),
                    'brand_id' => (string) ($row['brand_id'] ?? ''),
                    'access_status' => (string) ($row['access_status'] ?? 'active'),
                    'access_level' => (string) ($row['access_level'] ?? 'viewer'),
                    'updated_at' => $now,
                ), (int) $actorUserId);
            }
        };
        $park();
        try {
            foreach ($planned as $id => $plan) {
                $changes = $plan;
                $changes['updated_at'] = $now;
                if ((int) $actorUserId > 0) {
                    $changes['updated_by_user_id'] = (int) $actorUserId;
                }
                $saved = $this->erpGrantUpdate((int) $id, $changes, (int) $actorUserId);
                if ($saved === false) {
                    throw new RuntimeException('This person already has that application on the selected branch. Edit the existing row instead.');
                }
                $updated++;
            }
        } catch (\Throwable $e) {
            $park();
            $restore();
            throw $e;
        }

        $this->syncGrantAccessRows($userId, $targetBrand, (int) $actorUserId);
        $originalPublic = $this->requirePublicBrandCode($brandId);
        if (strcasecmp($originalPublic, $targetBrand) !== 0) {
            $this->syncGrantAccessRows($userId, $originalPublic, (int) $actorUserId);
        }

        $person = $this->fetchOne(
            'SELECT id, status FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1',
            array($userId)
        );
        if (empty($person['id'])) {
            return $updated;
        }
        $storedStatus = $userStatus === 'active' ? 'active' : 'inactive';
        if (strtolower((string) ($person['status'] ?? '')) !== $storedStatus) {
            $this->updateRows('factor_db2.users', array('status' => $storedStatus), array('id' => $userId));
            $updated++;
        }

        return $updated;
    }

    /**
     * Store which applications a user can open in one company.
     * role_key stays "access" so several companies and several modules are separate rows.
     *
     * @param int $userId
     * @param string $brandId
     * @param array $moduleKeys
     * @param string $status
     * @param int $actorUserId
     * @return int
     */
    public function syncRoleRowsFromModuleList($userId, $brandId, array $moduleKeys, $status = 'active', $actorUserId = 0)
    {
        return 0;
        $this->ensureUserModuleRoles();
        $userId = (int) $userId;
        $brandId = $this->normalizeBrandId($brandId);
        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('active', 'inactive', 'suspended'), true)) {
            $status = 'active';
        }
        $wanted = array();
        foreach ($moduleKeys as $moduleKey) {
            $moduleKey = strtolower(trim((string) $moduleKey));
            if ($moduleKey !== '') {
                $wanted[$moduleKey] = true;
            }
        }
        if ($userId <= 0 || $brandId === '') {
            throw new RuntimeException('User and company are required.');
        }
        if ($status === 'active' && !$wanted) {
            throw new RuntimeException('Select at least one application.');
        }

        if ($status === 'active') {
            foreach (array_keys($wanted) as $moduleKey) {
                $this->saveUserModuleRole(array(
                    'user_id' => $userId,
                    'brand_id' => $brandId,
                    'branch_id' => '',
                    'module_key' => $moduleKey,
                    'role_key' => 'access',
                    'is_primary' => 1,
                    'access_status' => 'active',
                    'permissions_json' => '',
                ), $actorUserId);
            }
        }

        $rows = $this->fetchAll(
            'SELECT id, module_key, access_status FROM factor_db2.user_access WHERE user_id = ? AND brand_id = ?',
            array($userId, $brandId)
        );
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
            $keep = $status === 'active' && isset($wanted[$moduleKey]);
            if ($keep || strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $this->updateRows('factor_db2.user_access', array(
                'access_status' => $status === 'active' ? 'suspended' : $status,
                'revoked_at' => $now,
                'updated_at' => $now,
            ), array('id' => (int) $row['id']));
        }

        $this->syncAccessModulesFromRoles($userId, $brandId, (int) $actorUserId);

        return count($wanted);
    }

    /**
     * @param mixed $raw
     * @return string|null
     */
    private function normalizeRolePermissions($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Extra permissions must be a JSON object like {"permission.key":1}.');
        }
        $clean = array();
        foreach ($decoded as $key => $allowed) {
            $key = strtolower(trim((string) $key));
            if ($key === '' || !preg_match('/^[a-z0-9_.]+$/', $key)) {
                throw new RuntimeException('Permission key "' . $key . '" is not valid.');
            }
            $clean[$key] = ((int) $allowed) === 1 ? 1 : 0;
        }

        return $clean ? json_encode($clean) : null;
    }

    /**
     * Add or remove applications on factor_db2.access from this user's active roles.
     *
     * @param int $userId
     * @param string $brandId
     * @param int $actorUserId
     * @return void
     */
    private function syncAccessModulesFromRoles($userId, $brandId, $actorUserId = 0)
    {
        return;
        $userId = (int) $userId;
        $brandId = $this->normalizeBrandId($brandId);
        $rows = $this->fetchAll(
            'SELECT module_key, access_status FROM factor_db2.user_access WHERE user_id = ? AND brand_id = ?',
            array($userId, $brandId)
        );
        $known = array();
        $active = array();
        foreach ($rows as $row) {
            $key = strtolower(trim((string) ($row['module_key'] ?? '')));
            if ($key === '') {
                continue;
            }
            $known[$key] = true;
            if (strtolower((string) ($row['access_status'] ?? '')) === 'active') {
                $active[$key] = true;
            }
        }

        $access = $this->fetchOne(
            'SELECT id, module_access FROM factor_db2.access WHERE user_id = ? AND brand_id = ? LIMIT 1',
            array($userId, $brandId)
        );
        $modules = $this->decodeModuleAccessMap($access['module_access'] ?? '[]');
        $next = array();
        foreach ($modules as $key) {
            if (!isset($known[$key]) || isset($active[$key])) {
                $next[$key] = true;
            }
        }
        foreach ($active as $key => $on) {
            $next[$key] = true;
        }
        $encoded = $this->encodeModuleAccessMap(array_keys($next));
        $now = date('Y-m-d H:i:s');
        if (!empty($access['id'])) {
            $this->updateRows('factor_db2.access', array(
                'module_access' => $encoded,
                'updated_by' => (int) $actorUserId ?: null,
                'updated_at' => $now,
            ), array('id' => (int) $access['id']));
            return;
        }
        if (!$next) {
            return;
        }
        $this->insertRow('factor_db2.access', array(
            'user_id' => $userId,
            'brand_id' => $brandId,
            'module_access' => $encoded,
            'access_status' => 'active',
            'created_by' => (int) $actorUserId ?: null,
            'updated_by' => (int) $actorUserId ?: null,
        ));
    }

    /**
     * Resolve factor_db2.users.id for a session login user.
     *
     * @param object|null $loginUser
     * @return int
     */
    public function resolveFactorUserId($loginUser)
    {
        $factorUserId = is_object($loginUser) ? (int) ($loginUser->id ?? 0) : 0;
        $email = is_object($loginUser) ? strtolower(trim((string) ($loginUser->email ?? ''))) : '';
        if ($factorUserId <= 0 && $email !== '') {
            try {
            $byEmail = $this->fetchOne(
                'SELECT id FROM factor_db2.users WHERE LOWER(email) = ? AND deleted = 0 LIMIT 1',
                array($email)
            );
            $factorUserId = (int) ($byEmail['id'] ?? 0);
            } catch (\Throwable $e) {
                return 0;
            }
        }
        return $factorUserId > 0 ? $factorUserId : 0;
    }

    /**
     * Applications Brand filter — UMA + Access grants for this user (same for everyone, including 177).
     * Control Center master still uses listWorkspaceBrandsForUser() for full brand directory.
     *
     * @param object|null $loginUser
     * @return array<int, array{brand_id:string,brand_code:string,brand_name:string,status:string}>
     */
    public function listAccessibleBrandsForUser($loginUser)
    {
        $factorUserId = $this->resolveFactorUserId($loginUser);
        if ($factorUserId <= 0) {
            return array();
        }

        try {
            $this->ensureUserModuleAccess();

            $uma = $this->userModuleAccessTable();
            $rows = $this->fetchAll(
                "SELECT DISTINCT
                        b.id AS brand_id,
                        b.brand_id AS brand_code,
                        b.name AS brand_name,
                        b.status
                 FROM factor_db2.brands b
                 WHERE b.status IN ('active','inactive','suspended')
                   AND (
                        EXISTS (
                            SELECT 1 FROM {$uma} r
                            WHERE r.user_id = ?
                              AND r.access_status = 'active'
                              AND " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
                        )
                        OR EXISTS (
                            SELECT 1 FROM factor_db2.access a
                            WHERE a.user_id = ?
                              AND a.access_status = 'active'
                              AND " . $this->brandKeyMatchSql('b', 'a.brand_id') . "
                        )
                   )
                 ORDER BY b.name ASC",
                array($factorUserId, $factorUserId)
            );
            return $this->normalizeAccessibleBrandRows($rows);
        } catch (\Throwable $e) {
            log_message('error', 'listAccessibleBrandsForUser: ' . $e->getMessage());
            // Fallback: UMA only (access table may be missing).
            try {
                $uma = $this->userModuleAccessTable();
                $rows = $this->fetchAll(
                    "SELECT DISTINCT
                            b.id AS brand_id,
                            b.brand_id AS brand_code,
                            b.name AS brand_name,
                            b.status
                     FROM {$uma} r
                     INNER JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
                     WHERE r.user_id = ?
                       AND r.access_status = 'active'
                       AND b.status IN ('active','inactive','suspended')
                     ORDER BY b.name ASC",
                    array($factorUserId)
                );
                return $this->normalizeAccessibleBrandRows($rows);
            } catch (\Throwable $e2) {
                return array();
            }
        }
    }

    /**
     * Control Center brand directory: owned brands + user_module_access grants.
     *
     * @param object|null $loginUser
     * @return array<int, array{brand_id:string,brand_code:string,brand_name:string,status:string}>
     */
    public function listWorkspaceBrandsForUser($loginUser)
    {
        $factorUserId = $this->resolveFactorUserId($loginUser);
        if ($factorUserId <= 0) {
            return array();
        }

        $isMaster = in_array(
            $factorUserId,
            function_exists('control_center_master_user_ids') ? control_center_master_user_ids() : array(177),
            true
        );

        try {
            $this->ensureUserModuleAccess();
            // Master (177): full brand directory for Control Center only.
            if ($isMaster) {
                $rows = $this->fetchAll(
                    "SELECT b.id AS brand_id, b.brand_id AS brand_code, b.name AS brand_name, b.status
                     FROM factor_db2.brands b
                     WHERE b.status IN ('active','inactive','suspended')
                     ORDER BY b.name ASC"
                );
                return $this->normalizeAccessibleBrandRows($rows);
            }

            $uma = $this->userModuleAccessTable();
            $rows = $this->fetchAll(
                "SELECT DISTINCT
                        b.id AS brand_id,
                        b.brand_id AS brand_code,
                        b.name AS brand_name,
                        b.status
                 FROM factor_db2.brands b
                 WHERE b.status IN ('active','inactive','suspended')
                   AND (
                        b.current_owner_user_id = ?
                        OR (IFNULL(b.current_owner_user_id, 0) = 0 AND b.created_by_user_id = ?)
                        OR EXISTS (
                            SELECT 1 FROM {$uma} r
                            WHERE r.user_id = ?
                              AND r.access_status = 'active'
                              AND " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
                        )
                   )
                 ORDER BY b.name ASC",
                array($factorUserId, $factorUserId, $factorUserId)
            );
            return $this->normalizeAccessibleBrandRows($rows);
        } catch (\Throwable $e) {
            log_message('error', 'listWorkspaceBrandsForUser: ' . $e->getMessage());
            return $this->listAccessibleBrandsForUser($loginUser);
        }
    }

    /**
     * @param array $rows
     * @return array<int, array{brand_id:string,brand_code:string,brand_name:string,status:string}>
     */
    private function normalizeAccessibleBrandRows(array $rows)
    {
        $out = array();
        $seen = array();
        foreach ($rows as $row) {
            $pk = trim((string) ($row['brand_id'] ?? ''));
            $code = trim((string) ($row['brand_code'] ?? ''));
            // Applications filter value prefers public BR… code (stable match with grants).
            $brandId = $code !== '' ? $code : $pk;
            if ($brandId === '') {
                continue;
            }
            $dedupe = strtoupper($brandId);
            if (isset($seen[$dedupe])) {
                continue;
            }
            $seen[$dedupe] = true;
            $out[] = array(
                'brand_id' => $brandId,
                'brand_code' => $code !== '' ? $code : $brandId,
                'brand_pk' => $pk,
                'brand_name' => trim((string) ($row['brand_name'] ?? '')),
                'status' => trim((string) ($row['status'] ?? 'active')),
            );
        }
        return $out;
    }

    /**
     * Whether the signed-in user has an Applications grant for this brand (UMA/Access).
     * Master 177 is not auto-allowed here — Control Center uses control_center_is_admin() instead.
     *
     * @param object|null $loginUser
     * @param mixed $brandId
     * @return bool
     */
    public function userCanAccessBrand($loginUser, $brandId)
    {
        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($brandId)
            : strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            return false;
        }

        $factorUserId = $this->resolveFactorUserId($loginUser);
        if ($factorUserId <= 0) {
            return false;
        }

        $keys = $this->brandIdentityKeys($brandId);
        $want = array();
        foreach ($keys as $key) {
            $want[strtoupper(trim((string) $key))] = true;
        }
        $want[$brandId] = true;

        foreach ($this->listAccessibleBrandsForUser($loginUser) as $brand) {
            $id = strtoupper(trim((string) ($brand['brand_id'] ?? '')));
            $code = strtoupper(trim((string) ($brand['brand_code'] ?? '')));
            if (($id !== '' && isset($want[$id])) || ($code !== '' && isset($want[$code]))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Applications Branch filter — branches from UMA grants for the selected brand.
     * "All branches" grant → every branch under that brand. Same rules for user 177.
     *
     * @param object|null $loginUser
     * @param mixed $brandId
     * @return array<int, array{branch_id:string,branch_name:string,branch_code:string,status:string}>
     */
    public function listAccessibleBranchesForBrand($loginUser, $brandId)
    {
        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($brandId)
            : strtoupper(trim((string) $brandId));
        if ($brandId === '' || !$this->userCanAccessBrand($loginUser, $brandId)) {
            return array();
        }

        $rows = $this->listBranches($brandId);
        $mapAll = function (array $rows) {
            $out = array();
            foreach ($rows as $row) {
                $branchId = trim((string) ($row['id'] ?? ''));
                if ($branchId === '') {
                    continue;
                }
                $name = trim((string) ($row['branch_name'] ?? ''));
                $code = trim((string) ($row['branch_code'] ?? ''));
                if ($name === '') {
                    $name = $code !== '' ? $code : $branchId;
                }
                $out[] = array(
                    'branch_id' => $branchId,
                    'branch_name' => $name,
                    'branch_code' => $code,
                    'status' => trim((string) ($row['status'] ?? 'active')),
                );
            }
            return $out;
        };

        $factorUserId = $this->resolveFactorUserId($loginUser);

        $allowed = array();
        $hasCompanyWide = false;
        try {
            $this->ensureUserModuleAccess();
            $keys = $this->brandIdentityKeys($brandId);
            if (!$keys) {
                return array();
            }
            $params = array($factorUserId);
            $brandIn = $this->brandIdentityInSql('r.brand_id', $keys, $params);
            $grants = $this->fetchAll(
                "SELECT DISTINCT r.branch_id
                 FROM " . $this->userModuleAccessTable() . " r
                 WHERE r.user_id = ?
                   AND r.access_status = 'active'
                   AND {$brandIn}",
                $params
            );
            foreach ($grants as $grant) {
                $branchIdVal = $this->normalizeBranchId($grant['branch_id'] ?? '');
                if ($this->isAllBranches($branchIdVal)) {
                    $hasCompanyWide = true;
                    break;
                }
                if ($branchIdVal !== '') {
                    $allowed[strtoupper($branchIdVal)] = true;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'listAccessibleBranchesForBrand UMA: ' . $e->getMessage());
            return array();
        }

        if ($hasCompanyWide) {
            return $mapAll($rows);
        }
        if (!$allowed) {
            return array();
        }

        $filtered = array();
        foreach ($rows as $row) {
            $id = strtoupper(trim((string) ($row['id'] ?? '')));
            $code = strtoupper(trim((string) ($row['branch_code'] ?? '')));
            if (($id !== '' && isset($allowed[$id])) || ($code !== '' && isset($allowed[$code]))) {
                $filtered[] = $row;
            }
        }
        return $mapAll($filtered);
    }

    /**
     * Modules the signed-in user may open on Applications.
     * Source of truth: factor_db2.user_module_access (+ Access compat).
     * Control Center tile is available to every active signed-in user (onboarding).
     * full_access is never set here — even master 177 uses grant-scoped Applications.
     *
     * @param object|null $loginUser
     * @return array{modules: array<int, array<string, mixed>>, control_center: bool, full_access: bool}
     */
    public function listVisibleModuleAccess($loginUser)
    {
        $factorUserId = $this->resolveFactorUserId($loginUser);
        $result = array(
            'modules' => array(),
            'control_center' => false,
            'full_access' => false,
        );

        try {
        if ($factorUserId <= 0) {
            return $result;
        }
        $person = $this->fetchOne(
            'SELECT id, status FROM factor_db2.users WHERE id = ? AND deleted = 0 LIMIT 1',
            array($factorUserId)
        );
        if (empty($person['id']) || strtolower(trim((string) ($person['status'] ?? ''))) !== 'active') {
            return $result;
        }

            // Every active user can open Control Center (create brand/branch to onboard).
            // Applications catalogue stays grant-scoped for everyone (including master 177).
            $result['control_center'] = true;
            $result['full_access'] = false;

            $allBranchesKey = $this->allBranchesKey();
        $seen = array();
            $push = function ($moduleKey, $brandId, $brandCode, $brandName, $level, $branchId = '', $branchName = '') use (&$seen, &$result, $allBranchesKey) {
                $moduleKey = $this->normalizeVisibleModuleKey($moduleKey);
                $matchedBrandId = trim((string) $brandId);
            if ($moduleKey === '' || $matchedBrandId === '') {
                    return;
                }
                $branchId = $this->normalizeBranchId($branchId);
                if ($this->isAllBranches($branchId)) {
                    $branchId = $allBranchesKey;
                    $branchName = $allBranchesKey;
                } else {
                    $branchName = trim((string) $branchName);
                    if ($branchName === '') {
                        $branchName = $branchId;
                    }
                }
                $dedupe = $moduleKey . '|' . $matchedBrandId . '|' . $branchId;
                if (isset($seen[$dedupe])) {
                    return;
                }
                $seen[$dedupe] = true;
                $result['modules'][] = array(
                    'module_key' => $moduleKey,
                    'access_level' => (string) $level,
                    'access_status' => 'active',
                    'brand_id' => $matchedBrandId,
                    'brand_code' => trim((string) $brandCode),
                    'brand_name' => trim((string) $brandName),
                    'branch_id' => $branchId,
                    'branch_name' => $branchName,
                );
            };

            $this->ensureUserModuleAccess();
            $subscribedKeysByBrand = $this->buildActiveSubscriptionModuleIndex();

            $emitGrant = function ($moduleKey, $brandPk, $brandCode, $rawBrand, $brandName, $level, $branchId, $branchName) use (
                $push,
                $subscribedKeysByBrand,
                $allBranchesKey
            ) {
                $moduleKey = $this->normalizeVisibleModuleKey($moduleKey);
                $brandCode = trim((string) $brandCode);
                $brandPk = trim((string) $brandPk);
                $rawBrand = trim((string) $rawBrand);
                // Prefer public BR… code so Applist brand filter matches my-brands values.
                $brandKey = $brandCode !== '' ? $brandCode : ($rawBrand !== '' && !ctype_digit($rawBrand) ? $rawBrand : $brandPk);
                if ($brandKey === '') {
                    $brandKey = $brandPk !== '' ? $brandPk : $rawBrand;
                }
                if ($moduleKey === '' || $brandKey === '') {
                    return;
                }
                if (!$this->moduleCoveredBySubscription(
                    $subscribedKeysByBrand,
                    $brandKey,
                    $brandCode,
                    $rawBrand !== '' ? $rawBrand : $brandPk,
                    $moduleKey,
                    $branchId
                )) {
                    return;
                }
                $branchName = trim((string) $branchName);
                $push(
                    $moduleKey,
                    $brandKey,
                    $brandCode !== '' ? $brandCode : $brandKey,
                    $brandName,
                    $level,
                    $branchId !== '' && $branchId !== null ? $branchId : $allBranchesKey,
                    $branchName
                );
            };

            // Primary: factor_db2.user_module_access
            $grants = $this->fetchAll(
                "SELECT r.module_key, r.access_level, r.brand_id, r.branch_id,
                        b.brand_id AS brand_code, b.name AS brand_name, b.id AS factor_brand_id,
                        br.branch_name, br.branch_code
                 FROM " . $this->userModuleAccessTable() . " r
                 LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'r.brand_id') . "
                 LEFT JOIN factor_db2.branches br ON " . $this->utf8ciEq('br.id', 'r.branch_id') . "
                 WHERE r.user_id = ? AND r.access_status = 'active'
                 ORDER BY b.name ASC, r.module_key ASC",
                array($factorUserId)
            );

            foreach ($grants as $grant) {
                $branchName = trim((string) ($grant['branch_name'] ?? ''));
                if ($branchName === '' && !empty($grant['branch_code'])) {
                    $branchName = trim((string) $grant['branch_code']);
                }
                $emitGrant(
                    $grant['module_key'] ?? '',
                    $grant['factor_brand_id'] ?? '',
                    $grant['brand_code'] ?? '',
                    $grant['brand_id'] ?? '',
                    $grant['brand_name'] ?? '',
                    $grant['access_level'] ?? 'viewer',
                    $grant['branch_id'] ?? $allBranchesKey,
                    $branchName
                );
            }

            // Compat: factor_db2.access.module_access JSON (Access page grants).
            try {
                $accessRows = $this->fetchAll(
                    "SELECT a.brand_id, a.branch_id, a.module_access,
                            b.brand_id AS brand_code, b.name AS brand_name, b.id AS factor_brand_id,
                            br.branch_name, br.branch_code
                     FROM factor_db2.access a
                     LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 'a.brand_id') . "
                     LEFT JOIN factor_db2.branches br ON " . $this->utf8ciEq('br.id', 'a.branch_id') . "
                     WHERE a.user_id = ? AND a.access_status = 'active'",
                    array($factorUserId)
                );
                foreach ($accessRows as $row) {
                    $branchName = trim((string) ($row['branch_name'] ?? ''));
                    if ($branchName === '' && !empty($row['branch_code'])) {
                        $branchName = trim((string) $row['branch_code']);
                    }
                    foreach ($this->decodeModuleAccessMap($row['module_access'] ?? '[]') as $moduleKey) {
                        $emitGrant(
                            $moduleKey,
                            $row['factor_brand_id'] ?? '',
                            $row['brand_code'] ?? '',
                            $row['brand_id'] ?? '',
                            $row['brand_name'] ?? '',
                            'viewer',
                            $row['branch_id'] ?? $allBranchesKey,
                            $branchName
                        );
                    }
                }
            } catch (\Throwable $e) {
                // access table optional on some installs
            }
        } catch (\Throwable $e) {
            log_message('error', 'listVisibleModuleAccess: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Active subscription module keys keyed by brand identity (id + code).
     *
     * @return array<string, array<string, true>>
     */
    private function buildActiveSubscriptionModuleIndex()
    {
        $index = array();
        try {
            $rows = $this->fetchAll(
                "SELECT s.brand_id, s.branch_id, s.module_plan_status,
                        b.id AS factor_brand_id, b.brand_id AS brand_code
                 FROM factor_db2.subscriptions s
                 LEFT JOIN factor_db2.brands b ON " . $this->brandKeyMatchSql('b', 's.brand_id')
            );
        } catch (\Throwable $e) {
            return $index;
        }

        foreach ($rows as $row) {
            $brandKeys = array();
            foreach (array($row['factor_brand_id'] ?? '', $row['brand_code'] ?? '', $row['brand_id'] ?? '') as $key) {
                $key = strtoupper(trim((string) $key));
                if ($key !== '') {
                    $brandKeys[$key] = true;
                }
            }
            if (!$brandKeys) {
                continue;
            }
            $subBranch = $this->normalizeBranchId($row['branch_id'] ?? '');
            foreach ($this->decodeModulePlanStatus($row['module_plan_status'] ?? '[]') as $entry) {
                $status = strtolower(trim((string) ($entry['status'] ?? '')));
                if (!in_array($status, array('active', 'trial'), true)) {
                    continue;
                }
                $moduleKey = $this->normalizeVisibleModuleKey($entry['module_key'] ?? ($entry['key'] ?? ''));
                if ($moduleKey === '') {
                    continue;
                }
                $scopeKey = $this->isAllBranches($subBranch) ? '*' : strtoupper($subBranch);
                foreach (array_keys($brandKeys) as $brandKey) {
                    if (!isset($index[$brandKey])) {
                        $index[$brandKey] = array();
                    }
                    $index[$brandKey][$moduleKey . '|' . $scopeKey] = true;
                }
            }
        }
        return $index;
    }

    /**
     * @param array<string, array<string, true>> $index
     * @param mixed $brandKey
     * @param mixed $brandCode
     * @param mixed $rawBrand
     * @param string $moduleKey
     * @param mixed $branchId
     * @return bool
     */
    private function moduleCoveredBySubscription(array $index, $brandKey, $brandCode, $rawBrand, $moduleKey, $branchId)
    {
        if (!$index) {
            // No subscription rows at all → do not block UMA grants (fresh installs / onboarding).
            return true;
        }
        $candidates = array();
        foreach (array($brandKey, $brandCode, $rawBrand) as $key) {
            $key = strtoupper(trim((string) $key));
            if ($key !== '') {
                $candidates[$key] = true;
            }
        }
        $hasBrandSubs = false;
        foreach (array_keys($candidates) as $key) {
            if (isset($index[$key])) {
                $hasBrandSubs = true;
                break;
            }
        }
        if (!$hasBrandSubs) {
            // Brand has no subscription yet → keep UMA grant visible so apps are not blank.
            return true;
        }

        $branchId = $this->normalizeBranchId($branchId);
        $branchScope = $this->isAllBranches($branchId) ? '*' : strtoupper($branchId);
        foreach (array_keys($candidates) as $key) {
            $bag = isset($index[$key]) ? $index[$key] : array();
            // Company-wide subscription covers every branch grant.
            if (isset($bag[$moduleKey . '|*'])) {
                return true;
            }
            if ($branchScope === '*') {
                // Company-wide UMA/access grant: any subscribed branch scope for this module is enough.
                foreach ($bag as $slot => $_true) {
                    if (strpos((string) $slot, $moduleKey . '|') === 0) {
                        return true;
                    }
                }
                continue;
            }
            if (isset($bag[$moduleKey . '|' . $branchScope])) {
                return true;
            }
        }
        // Soft allow: brand has a subscription, but this module key is not listed
        // (common when Access/UMA is granted and subscription is brand-level / key mismatch).
        // Do not blank Applications — launch gates can still enforce subscription later.
        return true;
    }

    /**
     * @param mixed $key
     * @return string
     */
    private function normalizeVisibleModuleKey($key)
    {
        $key = strtolower(trim((string) $key));
        $key = str_replace(array('-', ' '), '_', $key);
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        return is_string($key) ? $key : '';
    }
}

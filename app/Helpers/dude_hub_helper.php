<?php

if (!function_exists('dude_hub_user_can_manage')) {
    /**
     * Who can open the Dude Software Hub customize panel.
     *
     * Platform super-admins always can. Team members who can open the hub
     * (anyone except client/lead) can as well, because Rise `is_admin` is
     * only set on the original super-admin account.
     */
    function dude_hub_user_can_manage($user = null, $explicit = null)
    {
        if ($explicit === true || $explicit === 1 || $explicit === '1') {
            return true;
        }

        if (!is_object($user)) {
            return false;
        }

        if (!empty($user->is_admin) && (string) $user->is_admin !== '0') {
            return true;
        }

        $type = strtolower(trim((string) ($user->user_type ?? '')));
        if ($type === 'client' || $type === 'lead') {
            return false;
        }

        return !empty($user->id);
    }
}

if (!function_exists('dude_hub_normalize_module_key')) {
    function dude_hub_normalize_module_key($key)
    {
        $key = strtolower(trim((string) $key));
        $key = str_replace(array('-', ' '), '_', $key);
        return preg_replace('/[^a-z0-9_]/', '', $key);
    }
}

if (!function_exists('dude_hub_app_module_key_map')) {
    /**
     * Dude Software app id => ERP module_key / module_code aliases.
     */
    function dude_hub_app_module_key_map()
    {
        return array(
            'grid' => array('grid'),
            'visiting-card' => array('visiting_card'),
            'restaurant' => array('restaurant'),
            'inventory' => array('inventory'),
            'procurement' => array('procurement'),
            'dms' => array('documents', 'dms', 'document'),
            'finance' => array('finance'),
            'hrms' => array('hrms'),
            'production' => array('production', 'production_management'),
            'asset-management' => array('asset_management', 'ams'),
            'project-management' => array('project_management', 'projects'),
            'workhive' => array('workhive', 'work_hive'),
            'taglink' => array('taglink'),
            'attendance' => array('attendance'),
            'sales' => array('sales_crm', 'sales'),
            'manufacturing' => array('manufacturing', 'production'),
            'efactor-id' => array('efactor_id'),
            'efactor-testing' => array('efactor_testing'),
            'e-label' => array('e_label'),
            'api-guide' => array('api_guide'),
            'control-center' => array('control_center'),
        );
    }
}

if (!function_exists('dude_hub_catalogue_module_keys')) {
    /**
     * Active software-module keys. Apps outside this catalogue are not access-gated.
     *
     * @return array<string,bool>
     */
    function dude_hub_catalogue_module_keys()
    {
        static $cache = null;
        if (is_array($cache)) {
            return $cache;
        }
        $cache = array();
        try {
            if (!class_exists('\\Config\\ERP_Database')) {
                return $cache;
            }
            $db = \Config\ERP_Database::connect();
        } catch (\Throwable $e) {
            return $cache;
        }
        if (!dude_hub_factor_table_exists($db, 'software_modules')) {
            return $cache;
        }
        $result = @$db->query("SELECT module_key FROM factor_db2.software_modules WHERE status IN ('active','coming_soon')");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $key = dude_hub_normalize_module_key($row['module_key'] ?? '');
                if ($key !== '') {
                    $cache[$key] = true;
                }
            }
        }
        return $cache;
    }
}

if (!function_exists('dude_hub_filter_visible_apps')) {
    /**
     * Keep workspace tools. Hide a catalogue module unless this user can open it.
     *
     * @param array<int,array<string,mixed>> $apps
     * @return array<int,array<string,mixed>>
     */
    function dude_hub_filter_visible_apps(array $apps, $loginUser = null)
    {
        $isControlCenterAdmin = dude_hub_control_center_from_api();
        $granted = array();
        foreach (dude_hub_collect_user_module_keys($loginUser, 0, 0) as $key) {
            $granted[$key] = true;
        }
        $aliasMap = dude_hub_app_module_key_map();
        $visible = array();
        foreach ($apps as $app) {
            $appId = strtolower(trim((string) ($app['id'] ?? '')));
            $appUrl = strtolower((string) ($app['url'] ?? ''));
            $appTitle = strtolower(trim((string) ($app['title'] ?? '')));
            $isControlCenterTile = $appId === 'control-center'
                || $appId === 'control_center'
                || $appTitle === 'control center'
                || strpos($appUrl, 'control-center') !== false;
            if ($isControlCenterTile) {
                if ($isControlCenterAdmin) {
                    $visible[] = $app;
                }
                continue;
            }
            $candidates = isset($aliasMap[$appId]) ? $aliasMap[$appId] : array();
            $candidates[] = $appId;
            foreach ($candidates as $candidate) {
                $normalized = dude_hub_normalize_module_key($candidate);
                if ($normalized !== '' && isset($granted[$normalized])) {
                    $visible[] = $app;
                    break;
                }
            }
        }
        return $visible;
    }
}

if (!function_exists('dude_hub_erp_table_exists')) {
    function dude_hub_erp_table_exists($db, $table)
    {
        if (!($db instanceof \mysqli)) {
            return false;
        }
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table);
        if ($table === '') {
            return false;
        }
        $result = @$db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists('dude_hub_factor_table_exists')) {
    function dude_hub_factor_table_exists($db, $table)
    {
        if (!($db instanceof \mysqli)) {
            return false;
        }
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table);
        if ($table === '') {
            return false;
        }
        $schema = 'factor_db2';
        $sql = "SELECT 1 FROM information_schema.tables
                WHERE table_schema = '{$schema}' AND table_name = '" . $db->real_escape_string($table) . "' LIMIT 1";
        $result = @$db->query($sql);
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists('dude_hub_resolve_erp_user_id')) {
    /**
     * Resolve login identity to factor_db2.users.id (single user source).
     *
     * @param \mysqli $db
     * @param int $factorUserId
     * @param string $email
     * @return int
     */
    function dude_hub_resolve_erp_user_id($db, $factorUserId, $email)
    {
        $factorUserId = (int) $factorUserId;
        $email = strtolower(trim((string) $email));
        if (!($db instanceof \mysqli) || ($factorUserId <= 0 && $email === '')) {
            return 0;
        }

        if ($factorUserId > 0) {
            $sql = "SELECT id FROM factor_db2.users WHERE id = ? AND deleted = 0 AND status = 'active' LIMIT 1";
            $stmt = @$db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $factorUserId);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    $row = $result ? $result->fetch_assoc() : null;
                    $stmt->close();
                    $id = (int) ($row['id'] ?? 0);
                    if ($id > 0) {
                        return $id;
                    }
                } else {
                    $stmt->close();
                }
            }
        }

        if ($email !== '') {
            $sql = "SELECT id FROM factor_db2.users WHERE LOWER(email) = ? AND deleted = 0 AND status = 'active' ORDER BY id ASC LIMIT 1";
            $stmt = @$db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('s', $email);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    $row = $result ? $result->fetch_assoc() : null;
                    $stmt->close();
                    return (int) ($row['id'] ?? 0);
                }
                $stmt->close();
            }
        }

        return $factorUserId > 0 ? $factorUserId : 0;
    }
}

if (!function_exists('dude_hub_fetch_module_access')) {
    /**
     * Signed-in user's module access, loaded only from the Control Center API.
     *
     * @return array{modules: array<int, array<string, mixed>>, control_center: bool}
     */
    function dude_hub_fetch_module_access()
    {
        static $payload = null;
        if ($payload !== null) {
            return $payload;
        }

        $payload = array(
            'modules' => array(),
            'control_center' => false,
        );
        $url = function_exists('site_url') ? site_url('api/v1/control-center/my-module-access') : '';
        if ($url === '' || !function_exists('curl_init')) {
            return $payload;
        }

        $cookie = isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
        ));
        curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($decoded) || empty($decoded['success']) || !isset($decoded['data']) || !is_array($decoded['data'])) {
            return $payload;
        }

        $payload['control_center'] = !empty($decoded['data']['control_center']);
        $modules = isset($decoded['data']['modules']) && is_array($decoded['data']['modules']) ? $decoded['data']['modules'] : array();
        $payload['modules'] = $modules;
        return $payload;
    }
}

if (!function_exists('dude_hub_control_center_from_api')) {
    /**
     * @return bool
     */
    function dude_hub_control_center_from_api()
    {
        $access = dude_hub_fetch_module_access();
        return !empty($access['control_center']);
    }
}

if (!function_exists('dude_hub_collect_user_module_keys')) {
    /**
     * Module keys this user is allowed to open, from the module-access API.
     *
     * @return string[] normalized keys
     */
    function dude_hub_collect_user_module_keys($loginUser, $brandId = 0, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $keys = array();
        $access = dude_hub_fetch_module_access();
        $modules = isset($access['modules']) && is_array($access['modules']) ? $access['modules'] : array();
        foreach ($modules as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($brandId > 0 && (string) ($row['brand_id'] ?? '') !== (string) $brandId) {
                continue;
            }
            $normalized = dude_hub_normalize_module_key($row['module_key'] ?? '');
            if ($normalized !== '') {
                $keys[$normalized] = true;
            }
        }
        return array_keys($keys);
    }
}

if (!function_exists('dude_hub_user_accessible_apps')) {
    /**
     * Catalog apps this user is subscribed to or has ERP module access for.
     *
     * @param array<int, array<string, mixed>> $apps
     * @return array<int, array<string, mixed>>
     */
    function dude_hub_user_accessible_apps(array $apps, $loginUser = null, $brandId = 0, $branchId = 0)
    {
        $moduleKeys = dude_hub_collect_user_module_keys($loginUser, $brandId, $branchId);
        $moduleLookup = array();
        foreach ($moduleKeys as $key) {
            $moduleLookup[$key] = true;
        }
        $isControlCenterAdmin = dude_hub_control_center_from_api();

        $aliasMap = dude_hub_app_module_key_map();
        $matched = array();
        foreach ($apps as $app) {
            $appId = strtolower(trim((string) ($app['id'] ?? '')));
            if ($appId === '') {
                continue;
            }
            $appUrl = strtolower((string) ($app['url'] ?? ''));
            $appTitle = strtolower(trim((string) ($app['title'] ?? '')));
            $isControlCenterTile = $appId === 'control-center'
                || $appId === 'control_center'
                || $appTitle === 'control center'
                || strpos($appUrl, 'control-center') !== false;
            if ($isControlCenterTile) {
                if ($isControlCenterAdmin) {
                    $matched[] = $app;
                }
                continue;
            }
            if (!$moduleLookup) {
                continue;
            }
            $candidates = isset($aliasMap[$appId]) ? $aliasMap[$appId] : array();
            $candidates[] = $appId;
            foreach ($candidates as $candidate) {
                $normalized = dude_hub_normalize_module_key($candidate);
                if ($normalized !== '' && isset($moduleLookup[$normalized])) {
                    $matched[] = $app;
                    break;
                }
            }
        }

        return $matched;
    }
}

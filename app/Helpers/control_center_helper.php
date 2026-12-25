<?php

/**
 * DUDE / E-Factor Control Center helpers.
 * PHP 7.4 compatible.
 */

if (!function_exists('control_center_master_user_ids')) {
    /**
     * Platform Control Center super-admins (full access).
     * User 177 is the only intentional hardcoded super-admin.
     *
     * @return int[]
     */
    function control_center_master_user_ids()
    {
        return array(177);
    }
}

if (!function_exists('control_center_normalize_brand_id')) {
    /**
     * Brand primary key is the Brand ID string (e.g. BR264PAP9TM4).
     *
     * @param mixed $value
     * @return string
     */
    function control_center_normalize_brand_id($value)
    {
        $value = strtoupper(trim((string) $value));
        if ($value === '0') {
            return '';
        }
        return $value;
    }
}

if (!function_exists('control_center_brand_id_ok')) {
    /**
     * @param mixed $value
     * @return bool
     */
    function control_center_brand_id_ok($value)
    {
        return control_center_normalize_brand_id($value) !== '';
    }
}

if (!function_exists('control_center_is_legacy_all_branches')) {
    /**
     * Old company-wide keyword(s). Kept only to detect leftover / pre-migration values.
     *
     * @param mixed $value
     * @return bool
     */
    function control_center_is_legacy_all_branches($value)
    {
        if (is_array($value)) {
            return false;
        }
        $value = strtolower(trim(preg_replace('/\s+/', ' ', (string) $value)));
        return $value === ''
            || $value === '0'
            || $value === 'all'
            || $value === 'all_branches'
            || $value === 'all branches'
            || $value === 'company'
            || $value === 'company-wide'
            || $value === 'company_wide';
    }
}

if (!function_exists('control_center_all_branches_key')) {
    /**
     * @deprecated Company-wide branch keyword removed. Returns empty string.
     * @return string
     */
    function control_center_all_branches_key()
    {
        return '';
    }
}

if (!function_exists('control_center_is_all_branches')) {
    /**
     * @deprecated Prefer control_center_decode_branch_ids / branch_ids_label.
     * True only for leftover legacy keyword strings (not JSON lists).
     *
     * @param mixed $value
     * @return bool
     */
    function control_center_is_all_branches($value)
    {
        return control_center_is_legacy_all_branches($value);
    }
}

if (!function_exists('control_center_decode_branch_ids')) {
    /**
     * Decode a stored/posted branch scope into a sorted unique list of branch ids.
     * Accepts: JSON array string, PHP array, single id, or comma/space-separated ids.
     * Legacy "All branches" / empty → [].
     *
     * @param mixed $value
     * @return array<int, string>
     */
    function control_center_decode_branch_ids($value)
    {
        if (is_array($value)) {
            $rawList = $value;
        } else {
            $raw = trim((string) $value);
            if ($raw === '' || control_center_is_legacy_all_branches($raw)) {
                return array();
            }
            if ($raw[0] === '[') {
                $decoded = json_decode($raw, true);
                $rawList = is_array($decoded) ? $decoded : array();
            } elseif (strpos($raw, ',') !== false || preg_match('/\s/', $raw)) {
                $rawList = preg_split('/[\s,]+/', $raw);
            } else {
                $rawList = array($raw);
            }
        }
        $out = array();
        foreach ($rawList as $item) {
            if (is_array($item)) {
                continue;
            }
            $id = strtoupper(trim((string) $item));
            if ($id === '' || control_center_is_legacy_all_branches($id)) {
                continue;
            }
            // Ignore accidental JSON wrappers posted as a single token.
            if ($id[0] === '[' || $id[0] === '{') {
                continue;
            }
            $out[$id] = $id;
        }
        $list = array_values($out);
        sort($list, SORT_STRING);
        return $list;
    }
}

if (!function_exists('control_center_encode_branch_ids')) {
    /**
     * Canonical JSON array for branch_id storage, e.g. ["BH1","BH2"].
     *
     * @param mixed $value
     * @return string
     */
    function control_center_encode_branch_ids($value)
    {
        return json_encode(control_center_decode_branch_ids($value));
    }
}

if (!function_exists('control_center_normalize_branch_id')) {
    /**
     * Branch scope for access/subscriptions/UMA: always a JSON array string.
     * Empty input → "[]". Callers that require at least one branch must check decode().
     * Do NOT use for branches table PK — use control_center_normalize_branch_pk().
     *
     * @param mixed $value
     * @return string
     */
    function control_center_normalize_branch_id($value)
    {
        return control_center_encode_branch_ids($value);
    }
}

if (!function_exists('control_center_branch_ids_contain')) {
    /**
     * @param mixed $stored
     * @param mixed $wanted
     * @return bool
     */
    function control_center_branch_ids_contain($stored, $wanted)
    {
        $have = control_center_decode_branch_ids($stored);
        if (!$have) {
            return false;
        }
        $want = control_center_decode_branch_ids($wanted);
        if (!$want) {
            return false;
        }
        $set = array_fill_keys($have, true);
        foreach ($want as $id) {
            if (!isset($set[$id])) {
                return false;
            }
        }
        return true;
    }
}

if (!function_exists('control_center_branch_ids_overlap')) {
    /**
     * @param mixed $a
     * @param mixed $b
     * @return bool
     */
    function control_center_branch_ids_overlap($a, $b)
    {
        $left = control_center_decode_branch_ids($a);
        $right = control_center_decode_branch_ids($b);
        if (!$left || !$right) {
            return false;
        }
        $set = array_fill_keys($left, true);
        foreach ($right as $id) {
            if (isset($set[$id])) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('control_center_branch_ids_label')) {
    /**
     * Short label for tables: "3 branches" or a single id.
     *
     * @param mixed $value
     * @return string
     */
    function control_center_branch_ids_label($value)
    {
        $ids = control_center_decode_branch_ids($value);
        $n = count($ids);
        if ($n === 0) {
            return 'No branches';
        }
        if ($n === 1) {
            return $ids[0];
        }
        return $n . ' branches';
    }
}

if (!function_exists('control_center_normalize_branch_pk')) {
    /**
     * Branches table primary key (e.g. BH26NDX76FG5).
     * Empty / legacy-all / JSON values mean "new branch" (create).
     *
     * @param mixed $value
     * @return string
     */
    function control_center_normalize_branch_pk($value)
    {
        $raw = trim((string) $value);
        if ($raw === '' || control_center_is_legacy_all_branches($raw) || (isset($raw[0]) && $raw[0] === '[')) {
            return '';
        }
        return strtoupper($raw);
    }
}

if (!function_exists('control_center_decode_module_plan_status')) {
    /**
     * Decode subscriptions.module_plan_status JSON.
     * Shape: [{"module_key":"hrms","plan":"pro","status":"active"}, ...]
     *
     * @param mixed $raw
     * @return array<int,array{module_key:string,plan:string,status:string}>
     */
    function control_center_decode_module_plan_status($raw)
    {
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $items = is_array($decoded) ? $decoded : array();
        }
        $out = array();
        $seen = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $key = strtolower(trim((string) ($item['module_key'] ?? ($item['key'] ?? ''))));
            $key = str_replace(array('-', ' '), '_', $key);
            $key = preg_replace('/[^a-z0-9_]/', '', (string) $key);
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $plan = strtolower(trim((string) ($item['plan'] ?? ($item['plan_code'] ?? 'basic'))));
            if ($plan === 'pro+' || $plan === 'pro_plus' || $plan === 'ultra') {
                $plan = 'pro';
            }
            if ($plan === 'free_trial') {
                $plan = 'free';
            }
            if ($plan === '') {
                $plan = 'basic';
            }
            $status = strtolower(trim((string) ($item['status'] ?? ($item['subscription_status'] ?? 'active'))));
            if (!in_array($status, array('active', 'inactive', 'suspended', 'expired', 'trial'), true)) {
                $status = 'active';
            }
            $seen[$key] = true;
            $out[] = array(
                'module_key' => $key,
                'plan' => $plan,
                'status' => $status,
            );
        }
        return $out;
    }
}

if (!function_exists('control_center_encode_module_plan_status')) {
    /**
     * @param mixed $items
     * @return string JSON
     */
    function control_center_encode_module_plan_status($items)
    {
        $decoded = control_center_decode_module_plan_status($items);
        return json_encode(array_values($decoded));
    }
}

if (!function_exists('control_center_user_id')) {
    /**
     * @param object|null $loginUser
     * @return int
     */
    function control_center_user_id($loginUser)
    {
        if (!$loginUser || empty($loginUser->id)) {
            return 0;
        }
        return (int) $loginUser->id;
    }
}

if (!function_exists('control_center_grid_id_for_user')) {
    /**
     * Lookup factor_db2.users.grid_id for a numeric user id.
     *
     * @param int|string $userId
     * @return string
     */
    function control_center_grid_id_for_user($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return '';
        }
        static $cache = array();
        if (array_key_exists($userId, $cache)) {
            return $cache[$userId];
        }
        try {
            $db = \Config\Database::connect();
            $row = $db->query(
                'SELECT grid_id FROM users WHERE id = ? LIMIT 1',
                array($userId)
            )->getRowArray();
            $gridId = trim((string) ($row['grid_id'] ?? ''));
            $cache[$userId] = $gridId;
            return $gridId;
        } catch (\Throwable $e) {
            $cache[$userId] = '';
            return '';
        }
    }
}

if (!function_exists('control_center_is_valid_grid_id')) {
    /**
     * A grid_id is a 20-character alphanumeric token (e.g. 23C9409E7C5A08C57E7E).
     *
     * @param mixed $gridId
     * @return bool
     */
    function control_center_is_valid_grid_id($gridId)
    {
        return is_string($gridId) && preg_match('/^[A-Za-z0-9]{20}$/', $gridId) === 1;
    }
}

if (!function_exists('control_center_login_grid_id')) {
    /**
     * grid_id of the signed-in user. Server-side only: read from the session user's
     * row in the users table (never from request input).
     *
     * @param object|null $loginUser
     * @return string '' when the user has no valid grid_id
     */
    function control_center_login_grid_id($loginUser)
    {
        $userId = control_center_user_id($loginUser);
        if ($userId <= 0) {
            return '';
        }
        // Always read from the users table (cached per request). A grid_id property on
        // the login object is never trusted, so it cannot be spoofed or go stale.
        $gridId = control_center_grid_id_for_user($userId);

        return control_center_is_valid_grid_id($gridId) ? $gridId : '';
    }
}

if (!function_exists('control_center_user_id_for_grid')) {
    /**
     * Reverse lookup: grid_id → users.id
     *
     * @param string $gridId
     * @return int
     */
    function control_center_user_id_for_grid($gridId)
    {
        $gridId = trim((string) $gridId);
        if ($gridId === '') {
            return 0;
        }
        static $cache = array();
        if (array_key_exists($gridId, $cache)) {
            return $cache[$gridId];
        }
        try {
            $db = \Config\Database::connect();
            $row = $db->query(
                'SELECT id FROM users WHERE grid_id = ? AND deleted = 0 LIMIT 1',
                array($gridId)
            )->getRowArray();
            $cache[$gridId] = (int) ($row['id'] ?? 0);
            return $cache[$gridId];
        } catch (\Throwable $e) {
            $cache[$gridId] = 0;
            return 0;
        }
    }
}

if (!function_exists('control_center_is_admin')) {
    /**
     * Full Control Center admin (hardcoded super-admin user 177).
     *
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_is_admin($loginUser)
    {
        $userId = control_center_user_id($loginUser);
        if ($userId <= 0) {
            return false;
        }
        return in_array($userId, control_center_master_user_ids(), true);
    }
}

if (!function_exists('control_center_user_is_brand_owner')) {
    /**
     * True when the user owns at least one active brand.
     *
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_user_is_brand_owner($loginUser)
    {
        static $cache = array();
        $userId = control_center_user_id($loginUser);
        if ($userId <= 0) {
            return false;
        }
        if (array_key_exists($userId, $cache)) {
            return $cache[$userId];
        }
        try {
            $gridId = control_center_grid_id_for_user($userId);
            if ($gridId === '') {
                $cache[$userId] = false;
                return false;
            }
            $db = \Config\Database::connect();
            $row = $db->query(
                "SELECT id
                 FROM brands
                 WHERE status = 'active'
                   AND (
                        current_owner_grid_id = ?
                        OR ((current_owner_grid_id IS NULL OR current_owner_grid_id = '') AND created_by_grid_id = ?)
                   )
                 LIMIT 1",
                array($gridId, $gridId)
            )->getRowArray();
            $cache[$userId] = !empty($row['id']);
        } catch (\Throwable $e) {
            $cache[$userId] = false;
        }
        return $cache[$userId];
    }
}

if (!function_exists('control_center_is_authorized')) {
    /**
     * Control Center launcher access:
     * - Any signed-in user may open CC (onboard by creating brand/branch).
     * - Super-admin 177 has full admin tools.
     * - Brand owners manage their own brands; granted users view only.
     *
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_is_authorized($loginUser)
    {
        return control_center_user_id($loginUser) > 0;
    }
}

if (!function_exists('control_center_user_can_view_brand')) {
    /**
     * View a brand in Control Center: admin, owner, or active user_module_access grant.
     * (Applications brand filter itself is UMA-only via my-brands.)
     *
     * @param array $brand
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_user_can_view_brand(array $brand, $loginUser)
    {
        if (control_center_is_admin($loginUser)) {
            return true;
        }
        if (control_center_user_owns_brand($brand, $loginUser)) {
            return true;
        }
        $userId = control_center_user_id($loginUser);
        if ($userId <= 0 || empty($brand)) {
            return false;
        }
        try {
            $model = new \App\Models\ControlCenter\ControlCenterModel();
            $ref = $brand['brand_id'] ?? ($brand['brand_code'] ?? ($brand['id'] ?? ''));
            return $model->userCanAccessBrand($loginUser, $ref);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('control_center_owner_nav_catalogue')) {
    /**
     * Modules brand owners are allowed to see (admin can enable/disable these).
     *
     * @return array<string,array{key:string,label:string,url:string,icon:string}>
     */
    function control_center_owner_nav_catalogue()
    {
        return array(
            'overview' => array('key' => 'overview', 'label' => 'Overview', 'url' => 'control-center', 'icon' => 'layout'),
            'brands' => array('key' => 'brands', 'label' => 'Brands', 'url' => 'control-center/brands', 'icon' => 'briefcase'),
            'branches' => array('key' => 'branches', 'label' => 'Branches', 'url' => 'control-center/branches', 'icon' => 'git-branch'),
        );
    }
}

if (!function_exists('control_center_default_owner_nav_keys')) {
    /**
     * @return string[]
     */
    function control_center_default_owner_nav_keys()
    {
        return array('overview', 'brands', 'branches');
    }
}

if (!function_exists('control_center_owner_scope_user_id')) {
    /**
     * When > 0, list/get queries must be limited to this owner's brands.
     * Admins return 0 (no owner filter).
     *
     * @param object|null $loginUser
     * @return int
     */
    function control_center_owner_scope_user_id($loginUser)
    {
        if (control_center_is_admin($loginUser)) {
            return 0;
        }
        return control_center_user_id($loginUser);
    }
}

if (!function_exists('control_center_user_owns_brand')) {
    /**
     * @param array $brand
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_user_owns_brand(array $brand, $loginUser)
    {
        if (control_center_is_admin($loginUser)) {
            return true;
        }
        $gridId = control_center_login_grid_id($loginUser);
        if ($gridId === '' || empty($brand['id'])) {
            return false;
        }
        $ownerGrid = trim((string) ($brand['current_owner_grid_id'] ?? ''));
        if ($ownerGrid === '') {
            $ownerGrid = trim((string) ($brand['created_by_grid_id'] ?? ''));
        }
        return $ownerGrid !== '' && strcasecmp($ownerGrid, $gridId) === 0;
    }
}

if (!function_exists('control_center_can_manage_brand')) {
    /**
     * Create is always allowed for signed-in users (onboarding).
     * Edit/manage requires admin or brand ownership — granted UMA users stay view-only.
     *
     * @param array $brand empty for create
     * @param object|null $loginUser
     * @return bool
     */
    function control_center_can_manage_brand(array $brand, $loginUser)
    {
        if (!control_center_is_authorized($loginUser)) {
            return false;
        }
        if (empty($brand['id']) && empty($brand['brand_id']) && empty($brand['brand_code'])) {
            return true;
        }
        return control_center_user_owns_brand($brand, $loginUser);
    }
}

if (!function_exists('control_center_owner_nav_keys')) {
    /**
     * Enabled owner-nav keys (from settings or defaults).
     *
     * @param string[]|null $savedKeys
     * @return string[]
     */
    function control_center_owner_nav_keys($savedKeys = null)
    {
        $catalogue = control_center_owner_nav_catalogue();
        $defaults = control_center_default_owner_nav_keys();
        $keys = is_array($savedKeys) ? $savedKeys : $defaults;
        $out = array();
        foreach ($keys as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && isset($catalogue[$key]) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        if (!$out) {
            $out = $defaults;
        }
        return $out;
    }
}

if (!function_exists('control_center_nav_items_for_user')) {
    /**
     * @param object|null $loginUser
     * @param string[]|null $ownerNavKeys optional saved owner keys from settings
     * @return array<int,array{key:string,label:string,url:string,icon:string}>
     */
    function control_center_nav_items_for_user($loginUser, $ownerNavKeys = null)
    {
        if (!control_center_is_admin($loginUser)) {
            $catalogue = control_center_owner_nav_catalogue();
            $items = array();
            foreach (control_center_owner_nav_keys($ownerNavKeys) as $key) {
                if (isset($catalogue[$key])) {
                    $items[] = $catalogue[$key];
                }
            }
            return $items;
        }
        return array(
            array('key' => 'overview', 'label' => 'Overview', 'url' => 'control-center', 'icon' => 'layout'),
            array('key' => 'brands', 'label' => 'Brands', 'url' => 'control-center/brands', 'icon' => 'briefcase'),
            array('key' => 'branches', 'label' => 'Branches', 'url' => 'control-center/branches', 'icon' => 'git-branch'),
            array('key' => 'modules', 'label' => 'Modules', 'url' => 'control-center/modules', 'icon' => 'grid'),
            array('key' => 'access', 'label' => 'Access', 'url' => 'control-center/access', 'icon' => 'key'),
            array('key' => 'subscriptions', 'label' => 'Subscriptions', 'url' => 'control-center/subscriptions', 'icon' => 'package'),
            array('key' => 'roles', 'label' => 'User access', 'url' => 'control-center/roles', 'icon' => 'shield'),
            array('key' => 'ownership', 'label' => 'Ownership', 'url' => 'control-center/ownership', 'icon' => 'repeat'),
            array('key' => 'activity', 'label' => 'Activity', 'url' => 'control-center/activity', 'icon' => 'activity'),
            array('key' => 'ios-tracking', 'label' => 'IOS tracking', 'url' => 'control-center/ios-tracking', 'icon' => 'cpu'),
            array('key' => 'settings', 'label' => 'Settings', 'url' => 'control-center/settings', 'icon' => 'settings'),
        );
    }
}

if (!function_exists('control_center_clean_label')) {
    /**
     * Strip wrapping quotes left on imported text.
     *
     * @param mixed $value
     * @return string
     */
    function control_center_clean_label($value)
    {
        $value = trim((string) $value);
        $value = trim($value, " \t\n\r\0\x0B\"'`");
        return trim($value);
    }
}

if (!function_exists('control_center_user_display_label')) {
    /**
     * Safe person label when first/last name may be empty.
     * Order: display_name → first+last → email → User #id.
     *
     * @param array|object $user
     * @param int $fallbackId
     * @return string
     */
    function control_center_user_display_label($user = array(), $fallbackId = 0)
    {
        if (is_object($user)) {
            $user = (array) $user;
        }
        if (!is_array($user)) {
            $user = array();
        }

        $id = (int) ($fallbackId ?: ($user['id'] ?? ($user['user_id'] ?? ($user['owner_user_id'] ?? 0))));
        $label = control_center_clean_label($user['display_name'] ?? ($user['owner_name'] ?? ($user['user_name'] ?? ($user['access_user_name'] ?? ''))));
        if ($label === '' || preg_match('/^user\s*#?\s*\d+$/i', $label)) {
            $first = trim((string) ($user['first_name'] ?? ''));
            $last = trim((string) ($user['last_name'] ?? ''));
            $combined = trim($first . ' ' . $last);
            if ($combined !== '') {
                $label = $combined;
            }
        }
        if ($label === '' || preg_match('/^user\s*#?\s*\d+$/i', $label)) {
            $email = trim((string) ($user['email'] ?? ($user['owner_email'] ?? ($user['user_email'] ?? ($user['access_user_email'] ?? '')))));
            if ($email !== '') {
                $label = $email;
            }
        }
        if ($label === '' && $id > 0) {
            $grid = trim((string) ($user['grid_id'] ?? ''));
            if ($grid === '') {
                $grid = control_center_grid_id_for_user($id);
            }
            $label = $grid !== '' ? $grid : 'Unmapped user';
        }
        return $label;
    }
}

if (!function_exists('control_center_brand_owner_id')) {
    /**
     * Numeric owner id from a brand row.
     *
     * @param array $brand
     * @return int
     */
    function control_center_brand_owner_id($brand)
    {
        $ownerGrid = trim((string) ($brand['current_owner_grid_id'] ?? ''));
        if ($ownerGrid === '') {
            $ownerGrid = trim((string) ($brand['created_by_grid_id'] ?? ''));
        }
        if ($ownerGrid !== '') {
            $fromGrid = control_center_user_id_for_grid($ownerGrid);
            if ($fromGrid > 0) {
                return $fromGrid;
            }
        }
        $brandGrid = trim((string) ($brand['grid_id'] ?? ''));
        if ($brandGrid !== '') {
            $fromBrandGrid = (int) control_center_user_id_for_grid($brandGrid);
            if ($fromBrandGrid > 0) {
                return $fromBrandGrid;
            }
        }
        $rawUserId = trim((string) ($brand['user_id'] ?? ''), " \t\n\r\0\x0B'\"");
        return ctype_digit($rawUserId) ? (int) $rawUserId : 0;
    }
}

if (!function_exists('control_center_is_admin_nav')) {
    /**
     * Nav keys reserved for platform admins.
     *
     * @param string $navKey
     * @return bool
     */
    function control_center_is_admin_nav($navKey)
    {
        return in_array(strtolower(trim((string) $navKey)), array(
            'analytics', 'access', 'roles', 'subscriptions', 'modules', 'ownership', 'activity', 'ios-tracking', 'settings',
        ), true);
    }
}

if (!function_exists('control_center_status_chip_class')) {
    /**
     * @param string $status
     * @return string
     */
    function control_center_status_chip_class($status)
    {
        $status = strtolower(trim((string) $status));
        if (in_array($status, array('active', 'enabled', 'owner', 'admin', 'basic', 'pro', 'pro_plus', 'ultra'), true)) {
            return 'cc-chip cc-chip-active';
        }
        if (in_array($status, array('inactive', 'disabled'), true)) {
            return 'cc-chip cc-chip-muted';
        }
        if (in_array($status, array('suspended', 'removed', 'expired'), true)) {
            return 'cc-chip cc-chip-suspended';
        }
        if (in_array($status, array('coming_soon', 'pending', 'archived', 'trial', 'free', 'free_trial', 'mixed'), true)) {
            return 'cc-chip cc-chip-warn';
        }
        return 'cc-chip';
    }
}

if (!function_exists('control_center_subscription_plan_catalogue')) {
    /**
     * Built-in plan catalogue. Saved edits are applied on top of this.
     *
     * @return array<string,array>
     */
    function control_center_subscription_plan_catalogue()
    {
        return array(
            'free' => array(
                'label' => 'Free',
                'status' => 'trial',
                'meta' => '30-day free plan',
                'defaults' => array(
                    'duration_days' => 30,
                    'permissions' => array('read' => 1, 'write' => 0, 'export' => 0, 'api' => 0, 'audit' => 0),
                ),
            ),
            'basic' => array(
                'label' => 'Basic',
                'status' => 'active',
                'meta' => '90-day basic plan',
                'defaults' => array(
                    'duration_days' => 90,
                    'permissions' => array('read' => 1, 'write' => 1, 'export' => 0, 'api' => 0, 'audit' => 0),
                ),
            ),
            'pro' => array(
                'label' => 'Pro',
                'status' => 'active',
                'meta' => '365-day pro plan',
                'defaults' => array(
                    'duration_days' => 365,
                    'permissions' => array('read' => 1, 'write' => 1, 'export' => 1, 'api' => 1, 'audit' => 1),
                ),
            ),
        );
    }
}

if (!function_exists('control_center_merge_subscription_plans')) {
    /**
     * Apply plan rows loaded by the Control Center API onto the built-in catalogue.
     *
     * @param array $saved
     * @return array
     */
    function control_center_merge_subscription_plans(array $saved)
    {
        $plans = control_center_subscription_plan_catalogue();
        foreach ($saved as $code => $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = strtolower(trim((string) $code));
            if ($code === '') {
                continue;
            }
            if (!empty($row['is_deleted'])) {
                unset($plans[$code]);
                continue;
            }
            $savedPermissions = array();
            if (!empty($row['permissions_json'])) {
                $decodedPermissions = json_decode((string) $row['permissions_json'], true);
                if (is_array($decodedPermissions)) {
                    $savedPermissions = $decodedPermissions;
                }
            }
            if (!isset($plans[$code])) {
                $plans[$code] = array(
                    'label' => (string) ($row['label'] ?? $code),
                    'status' => 'active',
                    'meta' => trim((string) ($row['meta'] ?? '')) !== '' ? (string) $row['meta'] : 'custom plan',
                    'defaults' => array(
                        'duration_days' => (int) ($row['duration_days'] ?? 30),
                        'permissions' => !empty($savedPermissions) ? $savedPermissions : array('read' => 1, 'write' => 1, 'export' => 0, 'api' => 0, 'audit' => 0),
                    ),
                );
                continue;
            }
            if (trim((string) ($row['label'] ?? '')) !== '') {
                $plans[$code]['label'] = (string) $row['label'];
            }
            if (trim((string) ($row['meta'] ?? '')) !== '') {
                $plans[$code]['meta'] = (string) $row['meta'];
            }
            $plans[$code]['defaults']['duration_days'] = (int) ($row['duration_days'] ?? $plans[$code]['defaults']['duration_days']);
            unset($plans[$code]['defaults']['max_users'], $plans[$code]['defaults']['max_branches']);
            if (!empty($savedPermissions)) {
                $plans[$code]['defaults']['permissions'] = $savedPermissions;
            }
        }
        return $plans;
    }
}

if (!function_exists('control_center_use_subscription_plans')) {
    /**
     * Install the plan catalogue returned by the Control Center API.
     *
     * @param array $plans
     * @return void
     */
    function control_center_use_subscription_plans(array $plans)
    {
        $GLOBALS['control_center_subscription_plans_cache'] = $plans;
    }
}

if (!function_exists('control_center_subscription_plans')) {
    /**
     * Plan catalogue already loaded by the Control Center API.
     * Pages do not read the plan table themselves.
     *
     * @return array
     */
    function control_center_subscription_plans()
    {
        if (isset($GLOBALS['control_center_subscription_plans_cache']) && is_array($GLOBALS['control_center_subscription_plans_cache'])) {
            return $GLOBALS['control_center_subscription_plans_cache'];
        }
        return control_center_subscription_plan_catalogue();
    }
}

if (!function_exists('control_center_plan_label')) {
    /**
     * @param string $planCode
     * @param string $fallbackStatus
     * @return string
     */
    function control_center_plan_label($planCode, $fallbackStatus = '')
    {
        $plans = control_center_subscription_plans();
        $code = strtolower(trim((string) $planCode));
        if ($code === 'pro+') {
            $code = 'pro_plus';
        }
        if ($code === 'free_trial') {
            $code = 'free';
        }
        if ($code !== '' && isset($plans[$code])) {
            return $plans[$code]['label'];
        }
        return '—';
    }
}

if (!function_exists('control_center_access_levels')) {
    /**
     * @return string[]
     */
    function control_center_access_levels()
    {
        return array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
    }
}

if (!function_exists('control_center_resolve_plan_code')) {
    /**
     * Infer plan from stored plan_code or subscription status.
     *
     * @param array $row
     * @return string
     */
    function control_center_resolve_plan_code(array $row)
    {
        $plans = control_center_subscription_plans();
        $code = strtolower(trim((string) ($row['plan_code'] ?? '')));
        if ($code === '') {
            $entries = control_center_decode_module_plan_status($row['module_plan_status'] ?? ($row['module_plan_entries'] ?? array()));
            foreach ($entries as $entry) {
                if (in_array((string) ($entry['status'] ?? ''), array('active', 'trial'), true)) {
                    $code = strtolower(trim((string) ($entry['plan'] ?? '')));
                    break;
                }
            }
            if ($code === '' && !empty($entries[0]['plan'])) {
                $code = strtolower(trim((string) $entries[0]['plan']));
            }
        }
        if ($code === 'pro+' || $code === 'pro_plus' || $code === 'ultra') {
            $code = 'pro';
        }
        if ($code === 'free_trial') {
            $code = 'free';
        }
        if ($code !== '' && isset($plans[$code])) {
            return $code;
        }
        return '';
    }
}

if (!function_exists('control_center_plan_defaults')) {
    /**
     * Defaults for a plan code (duration, permissions).
     *
     * @param string $planCode
     * @return array{duration_days:int,permissions:array,status:string,label:string,plan_code:string}
     */
    function control_center_plan_defaults($planCode)
    {
        $plans = control_center_subscription_plans();
        $code = strtolower(trim((string) $planCode));
        if ($code === 'pro+') {
            $code = 'pro_plus';
        }
        if ($code === 'free_trial') {
            $code = 'free';
        }
        if ($code === '' || !isset($plans[$code])) {
            $code = 'basic';
        }
        $plan = $plans[$code];
        $defaults = isset($plan['defaults']) && is_array($plan['defaults']) ? $plan['defaults'] : array();
        return array(
            'plan_code' => $code,
            'label' => (string) ($plan['label'] ?? $code),
            'status' => (string) ($plan['status'] ?? 'active'),
            'duration_days' => (int) ($defaults['duration_days'] ?? 30),
            'permissions' => isset($defaults['permissions']) && is_array($defaults['permissions'])
                ? $defaults['permissions']
                : array('read' => 1, 'write' => 1, 'export' => 0, 'api' => 0, 'audit' => 0),
        );
    }
}

if (!function_exists('control_center_enrich_subscription')) {
    /**
     * Normalize a subscription row for UI/API (plan, permissions).
     *
     * @param array $row
     * @return array
     */
    function control_center_enrich_subscription(array $row)
    {
        if (empty($row)) {
            return $row;
        }

        $entries = control_center_decode_module_plan_status($row['module_plan_status'] ?? ($row['module_plan_entries'] ?? array()));
        if ($entries) {
            $row['module_plan_entries'] = $entries;
            $row['module_plan_status'] = control_center_encode_module_plan_status($entries);
            if (empty($row['modules']) || !is_array($row['modules'])) {
                $row['modules'] = array_map(function ($e) {
                    return $e['module_key'];
                }, $entries);
            }
            if (empty($row['subscription_status'])) {
                $row['subscription_status'] = 'inactive';
                foreach ($entries as $entry) {
                    if (($entry['status'] ?? '') === 'active') {
                        $row['subscription_status'] = 'active';
                        break;
                    }
                    if (($entry['status'] ?? '') === 'trial') {
                        $row['subscription_status'] = 'trial';
                    }
                }
            }
        }

        $planCode = control_center_resolve_plan_code($row);
        $row['plan_code_resolved'] = $planCode;
        if ($planCode !== '' && empty($row['plan_code'])) {
            $row['plan_code'] = $planCode;
        }
        $row['plan_label'] = control_center_plan_label($planCode, $row['subscription_status'] ?? '');
        if ($planCode === '') {
            $row['permissions'] = array();
            $row['permissions_summary'] = '';
            return $row;
        }
        $defaults = control_center_plan_defaults($planCode);

        $perms = array();
        if (!empty($row['permissions_json'])) {
            $decoded = json_decode((string) $row['permissions_json'], true);
            if (is_array($decoded)) {
                $perms = $decoded;
            }
        }
        if (empty($perms)) {
            $perms = $defaults['permissions'];
        }
        foreach (array('read', 'write', 'export', 'api', 'audit') as $key) {
            if (!array_key_exists($key, $perms)) {
                $perms[$key] = 0;
            } else {
                $perms[$key] = !empty($perms[$key]) ? 1 : 0;
            }
        }
        $row['permissions'] = $perms;
        $row['permissions_summary'] = implode(', ', array_keys(array_filter($perms)));

        $row['duration_days'] = array_key_exists('duration_days', $row) && $row['duration_days'] !== null && $row['duration_days'] !== ''
            ? (int) $row['duration_days']
            : (int) $defaults['duration_days'];
        unset($row['max_users'], $row['max_branches'], $row['max_users_label'], $row['max_branches_label']);

        return $row;
    }
}

if (!function_exists('control_center_upload_last_error')) {
    /**
     * Last upload-dir failure detail (for API messages).
     *
     * @param string|null $set
     * @return string
     */
    function control_center_upload_last_error($set = null)
    {
        static $msg = '';
        if ($set !== null) {
            $msg = trim((string) $set);
        }
        return $msg;
    }
}

if (!function_exists('control_center_upload_web_prefix')) {
    /**
     * Web-relative upload prefix (Production-style under files/).
     * Example: files/ControlCenter/brands/logos/...
     *
     * @return string
     */
    function control_center_upload_web_prefix()
    {
        return 'files/ControlCenter';
    }
}

if (!function_exists('control_center_upload_root_candidates')) {
    /**
     * Candidate absolute roots for ControlCenter uploads under files/
     * (same public-root pattern as Production Management files/Users/...).
     *
     * @return string[]
     */
    function control_center_upload_root_candidates()
    {
        $out = array();
        $prefix = control_center_upload_web_prefix();
        $add = static function ($base) use (&$out, $prefix) {
            $base = rtrim(str_replace('\\', '/', (string) $base), '/');
            if ($base === '' || $base === '/') {
                return;
            }
            $root = $base . '/' . $prefix;
            if (!in_array($root, $out, true)) {
                $out[] = $root;
            }
        };

        if (defined('FCPATH')) {
            $add(FCPATH);
        }
        $doc = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($doc !== '') {
            $add($doc);
        }
        // dirname(APPPATH) is usually the same as FCPATH for this project layout.
        if (defined('APPPATH')) {
            $add(dirname(rtrim(str_replace('\\', '/', APPPATH), '/')));
        }

        return $out;
    }
}

if (!function_exists('control_center_upload_root')) {
    /**
     * Absolute path to www/files/ControlCenter (trailing slash stripped).
     * Prefers an existing writable/creatable root (Production files/ style).
     *
     * @return string
     */
    function control_center_upload_root()
    {
        $candidates = control_center_upload_root_candidates();
        foreach ($candidates as $root) {
            if (is_dir($root)) {
                return $root;
            }
        }
        // Default: FCPATH/files/ControlCenter (alongside Production files/Users/...).
        $prefix = control_center_upload_web_prefix();
        if (defined('FCPATH')) {
            return rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . $prefix;
        }
        $doc = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
        return $doc !== '' ? ($doc . '/' . $prefix) : '';
    }
}

if (!function_exists('control_center_dir_is_really_writable')) {
    /**
     * Same writability check Production Management uses: PHP is_writable().
     * Optional soft probe is best-effort only and never required.
     *
     * @param string $dir
     * @return bool
     */
    function control_center_dir_is_really_writable($dir)
    {
        $dir = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $dir), DIRECTORY_SEPARATOR);
        if ($dir === '' || !is_dir($dir)) {
            return false;
        }
        if (@is_writable($dir)) {
            return true;
        }
        @chmod($dir, 0775);
        return @is_writable($dir);
    }
}

if (!function_exists('control_center_prepare_upload_dir')) {
    /**
     * Match ProductionController::ensureWritableDirectory — mkdir 0775 + is_writable.
     *
     * @param string $dir absolute path
     * @return bool
     */
    function control_center_prepare_upload_dir($dir)
    {
        $dir = (string) $dir;
        if ($dir === '') {
            return false;
        }

        $dir = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $dir), DIRECTORY_SEPARATOR);

        if (is_dir($dir)) {
            if (!@is_writable($dir)) {
                @chmod($dir, 0775);
            }
            return @is_writable($dir);
        }

        $parts = explode(DIRECTORY_SEPARATOR, $dir);
        $built = '';
        foreach ($parts as $index => $part) {
            if ($part === '') {
                if ($index === 0) {
                    $built = DIRECTORY_SEPARATOR;
                }
                continue;
            }
            if ($built === '' && preg_match('/^[A-Za-z]:$/', $part)) {
                $built = $part;
                continue;
            }
            $built = ($built === '' || $built === DIRECTORY_SEPARATOR)
                ? ($built . $part)
                : ($built . DIRECTORY_SEPARATOR . $part);

            if (is_dir($built)) {
                continue;
            }
            $ok = @mkdir($built, 0775, false);
            if (!$ok && !is_dir($built)) {
                return false;
            }
            @chmod($built, 0775);
        }

        return is_dir($dir) && @is_writable($dir);
    }
}

if (!function_exists('control_center_ensure_upload_dir')) {
    /**
     * Create files/ControlCenter/{subdir} the same way Production creates files/Users/...
     * Prefer FCPATH, then fall back to other public roots.
     *
     * @param string $subdir e.g. brands/logos | modules/logos | brands/docs/pan
     * @return string absolute dir path, or '' on failure
     */
    function control_center_ensure_upload_dir($subdir)
    {
        control_center_upload_last_error('');
        $subdir = trim(str_replace('\\', '/', (string) $subdir), '/');
        if ($subdir === '' || strpos($subdir, '..') !== false) {
            control_center_upload_last_error('Invalid upload subdir.');
            return '';
        }

        $roots = control_center_upload_root_candidates();
        if (!$roots) {
            control_center_upload_last_error('No public web root (FCPATH) available for ControlCenter uploads.');
            return '';
        }

        $lastFail = '';
        foreach ($roots as $root) {
            $rootAbs = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $root), DIRECTORY_SEPARATOR);
            $filesParent = dirname($rootAbs);
            $target = $rootAbs . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subdir);

            // Ensure files/ → files/ControlCenter → …/subdir (Production segment style).
            if (!control_center_prepare_upload_dir($filesParent)) {
                $lastFail = $filesParent;
                continue;
            }
            if (!control_center_prepare_upload_dir($rootAbs)) {
                $lastFail = $rootAbs;
                continue;
            }
            if (!control_center_prepare_upload_dir($target)) {
                $lastFail = $target;
                continue;
            }

            control_center_upload_last_error('');
            return str_replace('\\', '/', $target);
        }

        $hint = $lastFail !== '' ? str_replace('\\', '/', $lastFail) : (string) ($roots[0] ?? '') . '/' . $subdir;
        control_center_upload_last_error(
            'Upload directory is not writable: ' . $hint
            . '. On the server, grant write access for the web user, e.g. '
            . 'chown -R www-data:www-data files && chmod -R 775 files'
        );
        if (function_exists('log_message')) {
            log_message('error', 'Control Center upload dir not writable: ' . $hint);
        }
        return '';
    }
}

if (!function_exists('control_center_store_upload')) {
    /**
     * Store an uploaded image under www/files/ControlCenter/{subdir}/.
     * Returns web-relative path only (files/ControlCenter/...) or empty string on failure.
     *
     * Options:
     *   square_px (int)  – crop/fit to fixed 1:1 square (default 0 = keep original)
     *   max_bytes (int)  – upload size limit (default 8MB)
     *
     * Accepts all common image formats. When square_px > 0 and GD is available,
     * output is normalized to PNG at that size.
     *
     * @param array|null $file $_FILES-style array
     * @param string $subdir e.g. brands/logos
     * @param string $prefix
     * @param array $options
     * @return string
     */
    function control_center_store_upload($file, $subdir, $prefix = 'file', $options = array())
    {
        if (empty($file) || !is_array($file)) {
            return '';
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return '';
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $name = (string) ($file['name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            return '';
        }

        $maxBytes = isset($options['max_bytes']) ? (int) $options['max_bytes'] : (8 * 1024 * 1024);
        $size = (int) ($file['size'] ?? filesize($tmp));
        if ($size <= 0 || $size > $maxBytes) {
            return '';
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = strtolower((string) ($file['type'] ?? ''));
        $imgInfo = @getimagesize($tmp);
        $isImage = is_array($imgInfo) && !empty($imgInfo[0]) && !empty($imgInfo[1]);

        // Accept any image/* plus common extensions (all formats).
        $allowedExt = array(
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg',
            'ico', 'tif', 'tiff', 'avif', 'heic', 'heif', 'jfif', 'pjpeg', 'pjp',
        );
        $allowDocs = !empty($options['allow_docs']);
        if ($allowDocs) {
            $allowedExt = array_merge($allowedExt, array('pdf', 'doc', 'docx'));
        }
        $okByExt = ($ext !== '' && in_array($ext, $allowedExt, true));
        $okByMime = ($mime !== '' && (
            strpos($mime, 'image/') === 0
            || $mime === 'image/svg+xml'
            || ($allowDocs && in_array($mime, array(
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/octet-stream',
            ), true))
        ));
        if (!$isImage && !$okByExt && !$okByMime) {
            return '';
        }
        if ($ext === '' && $isImage) {
            $map = array(
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
                IMAGETYPE_BMP => 'bmp',
            );
            $typeId = isset($imgInfo[2]) ? (int) $imgInfo[2] : 0;
            $ext = isset($map[$typeId]) ? $map[$typeId] : 'png';
        }
        if ($ext === '') {
            $ext = 'png';
        }

        $subdir = trim(str_replace('\\', '/', $subdir), '/');
        $destDir = control_center_ensure_upload_dir($subdir);
        if ($destDir === '') {
            $detail = function_exists('control_center_upload_last_error')
                ? control_center_upload_last_error()
                : (control_center_upload_web_prefix() . '/' . $subdir);
            log_message('error', 'Control Center upload dir not writable: ' . $detail);
            return '';
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $prefix);
        if ($safePrefix === '') {
            $safePrefix = 'file';
        }

        $squarePx = isset($options['square_px']) ? (int) $options['square_px'] : 0;
        $normalized = false;
        $filename = $safePrefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $dest = '';

        if ($squarePx > 0 && $isImage && $ext !== 'svg' && function_exists('imagecreatetruecolor')) {
            $src = control_center_image_create_from_file($tmp, $imgInfo);
            if ($src) {
                $dst = control_center_image_fit_square($src, $squarePx);
                imagedestroy($src);
                if ($dst) {
                    $filename .= '.png';
                    $dest = $destDir . '/' . $filename;
                    $normalized = @imagepng($dst, $dest, 6);
                    imagedestroy($dst);
                }
            }
        }

        if (!$normalized) {
            $filename .= '.' . $ext;
            $dest = $destDir . '/' . $filename;
            $moved = false;
            if (is_uploaded_file($tmp)) {
                $moved = @move_uploaded_file($tmp, $dest);
            }
            if (!$moved) {
                $moved = @rename($tmp, $dest) || @copy($tmp, $dest);
            }
            if (!$moved) {
                return '';
            }
        }

        if (is_file($dest)) {
            @chmod($dest, 0644);
        }

        // Relative path only — never absolute / full URL.
        return control_center_upload_web_prefix() . '/' . $subdir . '/' . $filename;
    }
}

if (!function_exists('control_center_load_brand_logo_storage')) {
    /**
     * Load the grid base path and brand-logo resolvers.
     *
     * @return bool
     */
    function control_center_load_brand_logo_storage()
    {
        $file = APPPATH . 'Config/Efactor_Storage/brand_logo.php';
        if (!is_file($file)) {
            return false;
        }
        require_once $file;

        return function_exists('efactor_brand_logo_save') && function_exists('efactor_storage_base_path');
    }
}

if (!function_exists('control_center_delete_upload')) {
    /**
     * Delete a previously stored ControlCenter file (logo/doc). Safe path only.
     * Accepts new files/ControlCenter/... and legacy ControlCenter/... paths.
     *
     * @param string $relativePath e.g. files/ControlCenter/brands/logos/brand-logo-….png
     * @return bool
     */
    function control_center_delete_upload($relativePath, $gridId = '')
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            return false;
        }
        if (control_center_load_brand_logo_storage()) {
            $logoRelative = efactor_brand_logo_relative_from_db($relativePath);
            if ($logoRelative !== '') {
                return efactor_brand_logo_delete($logoRelative, (string) $gridId);
            }
        }

        $prefix = control_center_upload_web_prefix() . '/';
        $legacyOk = (stripos($relativePath, 'ControlCenter/') === 0);
        $newOk = (stripos($relativePath, $prefix) === 0);
        $legacyBrandLogo = (stripos($relativePath, 'files/brand_logo/') === 0)
            || (strpos($relativePath, '/') === false && preg_match('/^[A-Za-z0-9._-]+\.(png|jpe?g|gif|webp|svg)$/i', $relativePath));
        if ($legacyBrandLogo && strpos($relativePath, '/') === false) {
            $relativePath = 'files/brand_logo/' . $relativePath;
        }
        if (!$newOk && !$legacyOk && !$legacyBrandLogo) {
            return false;
        }
        if (strpos($relativePath, '..') !== false || !defined('FCPATH')) {
            return false;
        }
        $full = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . $relativePath;
        $real = realpath($full);
        if ($real === false || !is_file($real)) {
            return false;
        }
        $root = strtolower(str_replace('\\', '/', realpath(FCPATH) ?: FCPATH));
        $realNorm = strtolower(str_replace('\\', '/', $real));
        $allowed = false;
        foreach (array('files/controlcenter/', 'controlcenter/', 'files/brand_logo/') as $allowedPrefix) {
            if (strpos($realNorm, $root . '/' . $allowedPrefix) === 0) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return false;
        }
        return @unlink($real);
    }
}

if (!function_exists('control_center_brand_logo_web_path')) {
    /**
     * Web-relative path for a stored brand logo.
     * Resolution is owned by Config\EfactorStorage.
     *
     * @param string $stored
     * @param string $gridId
     * @return string
     */
    function control_center_brand_logo_web_path($stored, $gridId = '')
    {
        if (!control_center_load_brand_logo_storage()) {
            return '';
        }
        $resolved = efactor_brand_logo_retrieve((string) $stored, (string) $gridId);

        return !empty($resolved['web']) ? (string) $resolved['web'] : '';
    }
}

if (!function_exists('control_center_brand_logo_url')) {
    /**
     * Public URL from the Config brand-logo resolver.
     *
     * @param string $stored
     * @param string $gridId
     * @return string
     */
    function control_center_brand_logo_url($stored, $gridId = '')
    {
        $webPath = control_center_brand_logo_web_path($stored, $gridId);
        if ($webPath === '' || !function_exists('efactor_brand_logo_web_url_path')) {
            return '';
        }

        return base_url(efactor_brand_logo_web_url_path($webPath));
    }
}

if (!function_exists('control_center_brand_logo_grid')) {
    /**
     * Owner grid already stored on the brand row. Does not invent a grid id.
     *
     * @param array $brand
     * @return string
     */
    function control_center_brand_logo_grid($brand)
    {
        if (!is_array($brand)) {
            return '';
        }
        control_center_load_brand_logo_storage();
        foreach (array('current_owner_grid_id', 'brand_current_owner_grid_id', 'grid_id', 'brand_owner_grid_id', 'created_by_grid_id', 'brand_created_by_grid_id') as $key) {
            $gridId = trim((string) ($brand[$key] ?? ''));
            if (function_exists('efactor_storage_is_valid_grid_id') && efactor_storage_is_valid_grid_id($gridId)) {
                return $gridId;
            }
            if (function_exists('control_center_is_valid_grid_id') && control_center_is_valid_grid_id($gridId)) {
                return $gridId;
            }
        }

        return '';
    }
}

if (!function_exists('control_center_store_brand_logo')) {
    /**
     * Store a brand logo at efactor_storage/{grid_id}/brand/brand_logo.{ext}.
     * Creates the grid folder when it is missing. Replacing a logo deletes the previous file.
     *
     * @param array|null $file
     * @param string $gridId Brand owner grid id
     * @param string $brandName Brand name used as the folder name
     * @param string $previousPath Previous brands.brandlogo value
     * @return string Relative path for the database, or empty string on failure
     */
    function control_center_store_brand_logo($file, $gridId = '', $brandName = '', $previousPath = '')
    {
        control_center_upload_last_error('');
        $gridId = trim((string) $gridId);
        $brandName = trim((string) $brandName);
        if (!control_center_load_brand_logo_storage() || !efactor_storage_is_valid_grid_id($gridId)) {
            control_center_upload_last_error('Brand owner grid id is required to store the logo.');
            return '';
        }
        if (efactor_brand_logo_folder_name($brandName) === '') {
            control_center_upload_last_error('Brand name is required to create the logo folder.');
            return '';
        }
        if (empty($file) || !is_array($file)) {
            control_center_upload_last_error('Logo file is missing.');
            return '';
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            control_center_upload_last_error('Logo upload failed.');
            return '';
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $name = (string) ($file['name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            control_center_upload_last_error('Logo upload failed.');
            return '';
        }

        $maxBytes = 12 * 1024 * 1024;
        $size = (int) ($file['size'] ?? filesize($tmp));
        if ($size <= 0 || $size > $maxBytes) {
            control_center_upload_last_error('Logo must be an image up to 12MB.');
            return '';
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $imgInfo = @getimagesize($tmp);
        $isImage = is_array($imgInfo) && !empty($imgInfo[0]) && !empty($imgInfo[1]);
        if (!$isImage && $ext !== 'svg') {
            control_center_upload_last_error('Logo must be an image.');
            return '';
        }
        if ($ext === '' && $isImage) {
            $map = array(
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
            );
            $typeId = isset($imgInfo[2]) ? (int) $imgInfo[2] : 0;
            $ext = isset($map[$typeId]) ? $map[$typeId] : 'png';
        }
        if ($ext === '') {
            $ext = 'png';
        }

        $stored = efactor_brand_logo_save($gridId, $brandName, $tmp, $name !== '' ? $name : ('brand_logo.' . $ext), (string) $previousPath);
        if ($stored === '') {
            control_center_upload_last_error('Logo could not be saved under the brand folder.');
            return '';
        }

        return $stored;
    }
}

if (!function_exists('control_center_store_module_logo')) {
    /**
     * Module logo helper: files/ControlCenter/modules/logos, fixed 1:1 @ 512px.
     *
     * @param array|null $file
     * @return string relative files/ControlCenter/... path or empty
     */
    function control_center_store_module_logo($file)
    {
        return control_center_store_upload($file, 'modules/logos', 'module-logo', array(
            'square_px' => 512,
            'max_bytes' => 12 * 1024 * 1024,
        ));
    }
}

if (!function_exists('control_center_store_brand_document')) {
    /**
     * Store PAN / Aadhaar / GST proof under files/ControlCenter/brands/docs/{type}/.
     * Accepts PDF + images. Returns relative path only.
     *
     * @param array|null $file
     * @param string $type pan|aadhaar|gst
     * @return string
     */
    function control_center_store_brand_document($file, $type = 'doc')
    {
        $type = strtolower(preg_replace('/[^a-z0-9_-]+/i', '', (string) $type));
        if ($type === '') {
            $type = 'doc';
        }
        return control_center_store_upload($file, 'brands/docs/' . $type, 'brand-' . $type, array(
            'square_px' => 0,
            'allow_docs' => true,
            'max_bytes' => 15 * 1024 * 1024,
        ));
    }
}

if (!function_exists('control_center_image_create_from_file')) {
    /**
     * @param string $path
     * @param array|false $imgInfo
     * @return resource|\GdImage|false
     */
    function control_center_image_create_from_file($path, $imgInfo = false)
    {
        if (!is_file($path)) {
            return false;
        }
        if ($imgInfo === false) {
            $imgInfo = @getimagesize($path);
        }
        $type = is_array($imgInfo) && isset($imgInfo[2]) ? (int) $imgInfo[2] : 0;

        if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
            return @imagecreatefromjpeg($path);
        }
        if ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            return @imagecreatefrompng($path);
        }
        if ($type === IMAGETYPE_GIF && function_exists('imagecreatefromgif')) {
            return @imagecreatefromgif($path);
        }
        if (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            return @imagecreatefromwebp($path);
        }
        if (defined('IMAGETYPE_BMP') && $type === IMAGETYPE_BMP && function_exists('imagecreatefrombmp')) {
            return @imagecreatefrombmp($path);
        }
        // Fallback: let GD sniff
        if (function_exists('imagecreatefromstring')) {
            $bin = @file_get_contents($path);
            if ($bin !== false && $bin !== '') {
                return @imagecreatefromstring($bin);
            }
        }
        return false;
    }
}

if (!function_exists('control_center_image_fit_square')) {
    /**
     * Cover-crop source into a fixed square canvas (1:1 ratio).
     *
     * @param resource|\GdImage $src
     * @param int $size
     * @return resource|\GdImage|false
     */
    function control_center_image_fit_square($src, $size)
    {
        $size = max(64, min(2048, (int) $size));
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) {
            return false;
        }

        $dst = imagecreatetruecolor($size, $size);
        if (!$dst) {
            return false;
        }
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);
        imagealphablending($dst, true);

        $scale = max($size / $sw, $size / $sh);
        $nw = (int) round($sw * $scale);
        $nh = (int) round($sh * $scale);
        $dx = (int) round(($size - $nw) / 2);
        $dy = (int) round(($size - $nh) / 2);

        imagecopyresampled($dst, $src, $dx, $dy, 0, 0, $nw, $nh, $sw, $sh);
        return $dst;
    }
}

if (!function_exists('control_center_public_url')) {
    /**
     * @param string $relativePath
     * @return string
     */
    function control_center_public_url($relativePath)
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($relativePath === '') {
            return '';
        }
        if (control_center_load_brand_logo_storage() && efactor_brand_logo_relative_from_db($relativePath) !== '') {
            return control_center_brand_logo_url($relativePath);
        }
        $prefix = control_center_upload_web_prefix();
        // Guard: never expose absolute filesystem paths from DB mistakes.
        if (preg_match('#^[a-zA-Z]:[/\\\\]#', $relativePath) || strpos($relativePath, '://') !== false) {
            $normalized = str_replace('\\', '/', $relativePath);
            if (stripos($normalized, 'files/ControlCenter/') !== false) {
                $relativePath = $prefix . '/' . ltrim(substr($normalized, stripos($normalized, 'files/ControlCenter/') + strlen('files/ControlCenter/')), '/');
            } elseif (stripos($normalized, 'ControlCenter/') !== false) {
                // Legacy absolute path still under old ControlCenter/ root.
                $relativePath = 'ControlCenter/' . ltrim(substr($normalized, stripos($normalized, 'ControlCenter/') + strlen('ControlCenter/')), '/');
            } else {
                return '';
            }
        }
        return base_url($relativePath);
    }
}

if (!function_exists('control_center_normalize_logo_path')) {
    /**
     * Force logo DB value to relative files/ControlCenter/... path.
     * Legacy ControlCenter/... values are kept readable; new uploads use files/.
     *
     * @param string $path
     * @return string
     */
    function control_center_normalize_logo_path($path)
    {
        $path = trim(str_replace('\\', '/', (string) $path));
        if ($path === '') {
            return '';
        }
        $prefix = control_center_upload_web_prefix();
        $path = ltrim($path, '/');

        if (control_center_load_brand_logo_storage()) {
            $storageRelative = efactor_brand_logo_relative_from_db($path);
            if ($storageRelative !== '') {
                return $storageRelative;
            }
        }

        // Prefer new Production-style prefix.
        if (stripos($path, 'files/ControlCenter/') !== false) {
            return $prefix . '/' . ltrim(substr($path, stripos($path, 'files/ControlCenter/') + strlen('files/ControlCenter/')), '/');
        }

        // Legacy root (still valid for existing DB rows / files on disk).
        if (stripos($path, 'ControlCenter/') === 0) {
            return $path;
        }
        if (stripos($path, 'ControlCenter/') !== false) {
            return 'ControlCenter/' . ltrim(substr($path, stripos($path, 'ControlCenter/') + strlen('ControlCenter/')), '/');
        }

        if (strpos($path, 'brands/') === 0 || strpos($path, 'modules/') === 0) {
            return $prefix . '/' . $path;
        }

        return $path;
    }
}

if (!function_exists('control_center_applist_default_seed')) {
    /**
     * @deprecated Catalogue is DB-only (software_modules). Kept empty for legacy callers.
     * @return array
     */
    function control_center_applist_default_seed()
    {
        return array();
    }
}

if (!function_exists('control_center_expand_launch_url')) {
    /**
     * Expand Applist launch URL templates.
     * Ensures a slash between index.php (or base) and the path:
     * {site}control-center → http://host/index.php/control-center
     *
     * @param string $template
     * @param int $userId
     * @param string $appuser
     * @return string
     */
    function control_center_expand_launch_url($template, $userId = 0, $appuser = '', $passIdentity = true)
    {
        $template = trim((string) $template);
        if ($template === '') {
            return '';
        }

        $userIdEnc = $passIdentity ? urlencode((string) $userId) : '';
        $appuserEnc = $passIdentity ? urlencode((string) $appuser) : '';
        $template = str_replace(
            array('{user_id}', '{appuser}'),
            array($userIdEnc, $appuserEnc),
            $template
        );

        // Prefer site_url/base_url path join when the whole template is {site}… or {base}…
        if (preg_match('#^\{site\}/*(.*)$#i', $template, $m)) {
            $path = ltrim((string) $m[1], '/');
            if (function_exists('site_url')) {
                $url = $path === '' ? rtrim((string) site_url(''), '/') . '/' : site_url($path);
            } else {
                $url = '/' . $path;
            }
            if (!$passIdentity && function_exists('control_center_strip_launch_identity_params')) {
                return control_center_strip_launch_identity_params($url);
            }
            return $url;
        }
        if (preg_match('#^\{base\}/*(.*)$#i', $template, $m)) {
            $path = ltrim((string) $m[1], '/');
            if (function_exists('base_url')) {
                $url = $path === '' ? rtrim((string) base_url(''), '/') . '/' : base_url($path);
            } else {
                $url = '/' . $path;
            }
            if (!$passIdentity && function_exists('control_center_strip_launch_identity_params')) {
                return control_center_strip_launch_identity_params($url);
            }
            return $url;
        }

        $site = function_exists('site_url') ? rtrim((string) site_url(''), '/') : '';
        $base = function_exists('base_url') ? rtrim((string) base_url(''), '/') : '';
        $url = str_replace(
            array('{site}', '{base}'),
            array($site, $base),
            $template
        );

        // Repair legacy glue: .../index.phpcontrol-center → .../index.php/control-center
        $url = preg_replace('#(index\.php)(?!/)([^?\s\#]|$)#i', '$1/$2', (string) $url);
        $url = preg_replace('#(index\.php)/{2,}#i', '$1/', (string) $url);

        $url = (string) $url;
        if (!$passIdentity && function_exists('control_center_strip_launch_identity_params')) {
            $url = control_center_strip_launch_identity_params($url);
        }

        return $url;
    }
}

if (!function_exists('control_center_strip_launch_identity_params')) {
    /**
     * Drop identity and scope ids from an Applications launch URL.
     *
     * @param string $url
     * @return string
     */
    function control_center_strip_launch_identity_params($url)
    {
        $url = trim((string) $url);
        if ($url === '' || strpos($url, '?') === false) {
            return $url;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['query'])) {
            return $url;
        }

        $query = array();
        parse_str((string) $parts['query'], $query);
        $drop = array(
            'user_id', 'appuser', 'app_user', 'grid_id',
            'brand_id', 'brand_code', 'branch_id', 'branch_code',
            'hrms_brand_id', 'erp_brand_id', 'company_id',
        );
        foreach ($drop as $key) {
            unset($query[$key]);
        }

        $rebuilt = '';
        if (!empty($parts['scheme'])) {
            $rebuilt .= $parts['scheme'] . '://';
        }
        if (!empty($parts['user'])) {
            $rebuilt .= $parts['user'];
            if (isset($parts['pass'])) {
                $rebuilt .= ':' . $parts['pass'];
            }
            $rebuilt .= '@';
        }
        if (!empty($parts['host'])) {
            $rebuilt .= $parts['host'];
        }
        if (!empty($parts['port'])) {
            $rebuilt .= ':' . $parts['port'];
        }
        $rebuilt .= isset($parts['path']) ? $parts['path'] : '';
        if ($query) {
            $rebuilt .= '?' . http_build_query($query);
        }
        if (!empty($parts['fragment'])) {
            $rebuilt .= '#' . $parts['fragment'];
        }

        return $rebuilt !== '' ? $rebuilt : $url;
    }
}

if (!function_exists('control_center_applist_module_key_map')) {
    /**
     * Applications tile id => module_key aliases (for UMA matching).
     *
     * @return array<string, string[]>
     */
    function control_center_applist_module_key_map()
    {
        if (function_exists('dude_hub_app_module_key_map')) {
            $map = dude_hub_app_module_key_map();
            if (is_array($map) && $map) {
                return $map;
            }
        }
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

if (!function_exists('control_center_load_applist_applications')) {
    /**
     * Load Applications cards from factor_db2.software_modules only (no PHP seed).
     * Used by api/v1/control-center/my-applications (not by the view directly).
     *
     * @param int $userId
     * @param string $appusername
     * @return array
     */
    function control_center_load_applist_applications($userId = 0, $appusername = '')
    {
        $apps = array();
        try {
            $model = new \App\Models\ControlCenter\ControlCenterModel();
            $rows = $model->listApplistModules();
            foreach ($rows as $row) {
                $key = (string) ($row['module_key'] ?? '');
                if ($key === '') {
                    continue;
                }
                $template = trim((string) ($row['launch_url_template'] ?? ''));
                if ($template === '') {
                    $route = trim((string) ($row['route_url'] ?? ''));
                    // Keep a slash after {site} so index.php + path never glue together.
                    $template = $route !== '' ? '{site}/' . ltrim($route, '/') : '';
                }
                $provisioning = strtolower(trim((string) ($row['access_provisioning'] ?? 'grant_only')));
                if ($provisioning !== 'employee_directory') {
                    $provisioning = 'grant_only';
                }
                $passIdentity = ($provisioning === 'employee_directory');
                $apps[] = array(
                    'id' => str_replace('_', '-', $key),
                    'order' => (int) ($row['sort_order'] ?? 0),
                    'title' => (string) ($row['module_name'] ?? $key),
                    'description' => (string) ($row['description'] ?? ''),
                    'url' => control_center_expand_launch_url($template, $userId, $appusername, $passIdentity),
                    'provisioning' => $provisioning,
                    'tone' => (string) ($row['tone'] ?? 'blue'),
                    'category' => (string) ($row['category'] ?? 'operations'),
                    'pinned' => !empty($row['pinned']),
                    'external' => !empty($row['is_external']),
                    'logo' => !empty($row['logo_path']) ? control_center_public_url($row['logo_path']) : '',
                );
            }
        } catch (\Throwable $e) {
            $apps = array();
        }

        usort($apps, static function ($a, $b) {
            return ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0));
        });

        return $apps;
    }
}

if (!function_exists('control_center_normalize_brand_name')) {
    /**
     * Trim and collapse spaces in a brand name.
     *
     * @param mixed $value
     * @return string
     */
    function control_center_normalize_brand_name($value)
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/u', ' ', $value);
        return is_string($value) ? $value : '';
    }
}

if (!function_exists('control_center_brand_name_key')) {
    /**
     * Case-insensitive brand-name key. PAVAN, pavan, and Pavan share one key.
     * Spaces and punctuation are ignored, matching the existing duplicate check.
     *
     * @param mixed $value
     * @return string
     */
    function control_center_brand_name_key($value)
    {
        $value = strtolower(control_center_normalize_brand_name($value));
        $value = preg_replace('/[^a-z0-9]+/', '', $value);
        return is_string($value) ? $value : '';
    }
}

if (!function_exists('control_center_brand_name_is_valid')) {
    /**
     * New brand names use letters and spaces only. No numbers or symbols.
     *
     * @param mixed $value
     * @return bool
     */
    function control_center_brand_name_is_valid($value)
    {
        $value = control_center_normalize_brand_name($value);
        if ($value === '' || strlen($value) > 100) {
            return false;
        }
        if (!preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $value)) {
            return false;
        }
        return strlen(preg_replace('/[^A-Za-z]/', '', $value)) >= 2;
    }
}

if (!function_exists('control_center_brand_name_format_message')) {
    /**
     * @param mixed $value
     * @return string Empty when the name is valid.
     */
    function control_center_brand_name_format_message($value)
    {
        $value = control_center_normalize_brand_name($value);
        if ($value === '') {
            return 'Enter a brand name.';
        }
        if (preg_match('/[0-9]/', $value)) {
            return 'Brand name cannot contain numbers.';
        }
        if (preg_match('/[^A-Za-z ]/', $value)) {
            return 'Brand name cannot contain symbols.';
        }
        if (strlen(preg_replace('/[^A-Za-z]/', '', $value)) < 2) {
            return 'Brand name must contain at least 2 letters.';
        }
        if (strlen($value) > 100) {
            return 'Brand name must be 100 characters or fewer.';
        }
        if (!control_center_brand_name_is_valid($value)) {
            return 'Brand name can use letters and spaces only.';
        }
        return '';
    }
}

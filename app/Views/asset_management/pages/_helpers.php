<?php
if (!function_exists('ams_safe')) { function ams_safe($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('ams_page_header')) {
    function ams_page_header($eyebrow, $title, $description, $action = '') {
        echo '<header class="ams-page-head"><div class="ams-page-head-copy"><span class="ams-eyebrow">'.ams_safe($eyebrow).'</span><h1>'.ams_safe($title).'</h1><p>'.ams_safe($description).'</p></div>'.$action.'</header>';
    }
}
if (!function_exists('ams_table_shell')) {
    function ams_table_shell($id, $columns) {
        echo '<div class="ams-table-card"><div class="ams-table-wrap"><table><thead><tr>';
        foreach ($columns as $column) echo '<th>'.ams_safe($column).'</th>';
        echo '</tr></thead><tbody id="'.ams_safe($id).'"><tr><td colspan="'.count($columns).'" class="ams-empty">Loading records…</td></tr></tbody></table></div></div>';
    }
}
if (!function_exists('ams_api_url')) {
    /**
     * Prefer CodeIgniter route (reliable on Ampps). Fallback to standalone API entry.
     */
    function ams_api_url($path = '') {
        $path = trim((string) $path, '/');
        // Primary: go through main index.php routing
        $base = rtrim(site_url('api/v1/asset-management'), '/');
        return $path === '' ? $base : $base . '/' . $path;
    }
}
if (!function_exists('ams_icon_btn')) {
    function ams_icon_btn($action, $icon, $label) {
        return '<button type="button" class="ams-action-tile" data-ams-open="'.ams_safe($action).'"><span data-icon="'.ams_safe($icon).'"></span><strong>'.ams_safe($label).'</strong></button>';
    }
}
?>

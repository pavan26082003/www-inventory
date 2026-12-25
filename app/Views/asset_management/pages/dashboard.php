<?php
/**
 * dashboard slug dispatcher.
 * Delegates to the per-page view based on role:
 *   - admin/manager/owner -> admin-dashboardView (admin-dashboard.php)
 *   - staff/viewer        -> staff-dashboardView (staff-dashboard.php)
 * This preserves the SPA "dashboard" slug while each role owns its own page files.
 */
$__dashboardView = !empty($is_staff) ? 'staff-dashboard' : 'admin-dashboard';
include __DIR__ . '/' . $__dashboardView . '.php';

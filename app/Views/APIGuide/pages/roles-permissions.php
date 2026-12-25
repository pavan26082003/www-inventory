<?php
if (!empty($rolesAwaitingApi)) {
    $rolesUrl = isset($rolesDataUrl) ? (string) $rolesDataUrl : '';
    ?>
    <div data-ag-admin-panel data-url="<?= esc($rolesUrl, 'attr') ?>" data-unavailable="Roles &amp; Permissions could not be loaded.">
        <div class="ag-note" data-ag-admin-status>Loading roles…</div>
    </div>
    <?php
    return;
}
$apiGuideUsers = isset($apiGuideUsers) && is_array($apiGuideUsers)
    ? $apiGuideUsers
    : array();

$permissionDefinitions = isset($permissionDefinitions) && is_array($permissionDefinitions)
    ? $permissionDefinitions
    : array();

$developerRoles = isset($developerRoles) && is_array($developerRoles)
    ? $developerRoles
    : array();

$developerRolePermissionSets = isset($developerRolePermissionSets) && is_array($developerRolePermissionSets)
    ? $developerRolePermissionSets
    : array();

$rolePermissionSets = isset($rolePermissionSets) && is_array($rolePermissionSets)
    ? $rolePermissionSets
    : array();

$permissionTableReady = !empty($permissionTableReady);
$developerRoleColumnReady = !empty($developerRoleColumnReady);
$developerModuleAccessReady = !empty($developerModuleAccessReady);
$rolesLeadScoped = !empty($rolesLeadScoped);
$assignableSoftwareModules = isset($assignableSoftwareModules) && is_array($assignableSoftwareModules)
    ? $assignableSoftwareModules
    : array();

$permissionGroups = array();
foreach ($permissionDefinitions as $key => $definition) {
    $group = trim((string) ($definition['group'] ?? 'Permissions'));
    if ($group === '') {
        $group = 'Permissions';
    }
    if (!isset($permissionGroups[$group])) {
        $permissionGroups[$group] = array();
    }
    $permissionGroups[$group][$key] = $definition;
}

$openUserId = (int) ($openUserId ?? 0);
$teamLookupReady = !isset($teamLookupReady) || !empty($teamLookupReady);
$teamLookupMessage = isset($teamLookupMessage) ? trim((string) $teamLookupMessage) : '';
if (!$teamLookupReady && $teamLookupMessage === '') {
    $teamLookupMessage = 'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.';
}

$roleLabels = array(
    'customer' => 'Customer',
    'developer' => 'Developer',
    'admin' => 'Admin',
);

$legacyDeveloperDefaults = isset($rolePermissionSets['developer']) && is_array($rolePermissionSets['developer'])
    ? $rolePermissionSets['developer']
    : array();

$leadPermissionSet = isset($developerRolePermissionSets['lead_developer'])
    && is_array($developerRolePermissionSets['lead_developer'])
    ? $developerRolePermissionSets['lead_developer']
    : $legacyDeveloperDefaults;
$juniorPermissionSet = isset($developerRolePermissionSets['junior_developer'])
    && is_array($developerRolePermissionSets['junior_developer'])
    ? $developerRolePermissionSets['junior_developer']
    : $legacyDeveloperDefaults;
$customerPermissionSet = isset($rolePermissionSets['customer']) && is_array($rolePermissionSets['customer'])
    ? $rolePermissionSets['customer']
    : array();
$adminPermissionSet = isset($rolePermissionSets['admin']) && is_array($rolePermissionSets['admin'])
    ? $rolePermissionSets['admin']
    : array();

$roleUserCounts = isset($roleUserCounts) && is_array($roleUserCounts)
    ? $roleUserCounts
    : array();

$agRpRoleCatalog = array(
    array(
        'key' => 'admin',
        'name' => 'Admin',
        'summary' => 'Full API Guide administration, catalogue and Roles & Permissions.',
        'scope' => 'All software · Full administration',
        'protected' => true,
        'matrix_editable' => false,
        'permissions' => $adminPermissionSet,
        'user_count' => (int) ($roleUserCounts['admin'] ?? 0),
    ),
    array(
        'key' => 'lead_developer',
        'name' => 'Lead Developer',
        'summary' => 'Developer access with all software in Manage Catalogue.',
        'scope' => 'All software · Catalogue management',
        'protected' => true,
        'matrix_editable' => true,
        'permissions' => $leadPermissionSet,
        'user_count' => (int) ($roleUserCounts['lead_developer'] ?? 0),
    ),
    array(
        'key' => 'junior_developer',
        'name' => 'Junior Developer',
        'summary' => 'Developer access limited to assigned software.',
        'scope' => 'Assigned software only',
        'protected' => true,
        'matrix_editable' => true,
        'permissions' => $juniorPermissionSet,
        'user_count' => (int) ($roleUserCounts['junior_developer'] ?? 0),
    ),
    array(
        'key' => 'customer',
        'name' => 'Customer',
        'summary' => 'Primary Customer accounts with subscribed software documentation access.',
        'scope' => 'Subscribed software · Documentation',
        'protected' => true,
        'matrix_editable' => false,
        'permissions' => $customerPermissionSet,
        'user_count' => (int) ($roleUserCounts['customer'] ?? 0),
    ),
    array(
        'key' => 'customer_employee',
        'name' => 'Customer Employee',
        'summary' => 'Employees from Customer Employee Directory (same company and brand scope).',
        'scope' => 'Company Employee Directory · Viewer',
        'protected' => true,
        'matrix_editable' => false,
        'permissions' => $customerPermissionSet,
        'user_count' => (int) ($roleUserCounts['customer_employee'] ?? 0),
    ),
);

/*
 * Lead Developer UI: Junior Developer only across Roles, Matrix and User Access.
 */
if ($rolesLeadScoped) {
    $agRpRoleCatalog = array_values(array_filter(
        $agRpRoleCatalog,
        static function ($roleCard) {
            return is_array($roleCard)
                && (string) ($roleCard['key'] ?? '') === 'junior_developer';
        }
    ));
}

$agRpMatrixRoles = array();
foreach ($agRpRoleCatalog as $roleCard) {
    if (!is_array($roleCard)) {
        continue;
    }
    $matrixKey = (string) ($roleCard['key'] ?? '');
    // Customer Employee is a Directory count card, not a matrix permission role.
    if ($matrixKey === '' || $matrixKey === 'customer_employee') {
        continue;
    }
    $agRpMatrixRoles[$matrixKey] = $roleCard;
}

$agRpPermissionDescriptions = array(
    'view_docs' => 'Open and read API Guide documentation pages.',
    'use_api_tester' => 'Run the documentation demo tester for visible APIs.',
    'manage_catalogue' => 'Open Manage Catalogue for authorized software.',
    'view_history' => 'View API Guide history and audit entries.',
    'add_software' => 'Register entirely new software from a source ZIP and discover its APIs.',
    'add_module' => 'Add a module ZIP to existing software and discover its APIs.',
    'add_api' => 'Add API ZIP endpoints to an existing module, and edit API documentation.',
    'import_api' => 'Authorize automatic source ZIP import and documentation generation.',
    'archive_module' => 'Archive catalogue modules within authorized scope.',
    'restore_module' => 'Restore archived catalogue modules within authorized scope.',
    'delete_api' => 'Permanently delete an API endpoint from the catalogue.',
    'delete_module' => 'Permanently delete a catalogue module and its API documentation.',
    'delete_software' => 'Delete an entire software catalogue and its associated modules and API documentation.',
    'manage_roles_permissions' => 'Open and manage Roles & Permissions.',
);

$agRpMatrixProtectedKeys = array(
    'manage_roles_permissions' => true,
    'use_preview' => true,
);

$requestedTab = isset($requestedTab) ? strtolower(trim((string) $requestedTab)) : '';
if ($openUserId > 0) {
    $agRpDefaultTab = 'users';
} elseif (in_array($requestedTab, array('roles', 'matrix', 'users'), true)) {
    $agRpDefaultTab = $requestedTab;
} else {
    $agRpDefaultTab = 'roles';
}

/* Admin edits Lead+Junior; Lead edits Junior only (protected keys stay locked). */
$agRpMatrixCanEdit = true;
$agRpMatrixSaveUrl = site_url('api-guide/admin/roles-permissions/matrix');
?>

<style>
.ag-rp-page{max-width:1180px}.ag-rp-intro{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:16px}.ag-rp-warning{margin:14px 0;padding:13px 15px;border:1px solid #f59e0b;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12px}.ag-rp-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0 14px;padding:6px;border:1px solid var(--line);border-radius:8px;background:var(--soft)}.ag-rp-tab{border:1px solid transparent;background:transparent;color:var(--muted);border-radius:6px;min-height:34px;padding:0 12px;font-size:12px;font-weight:800;cursor:pointer}.ag-rp-tab.is-active{background:var(--panel);border-color:var(--line);color:var(--theme-primary,var(--accent));box-shadow:0 1px 0 rgba(23,33,27,.04)}.ag-rp-tab:hover{color:var(--text)}.ag-rp-panel[hidden]{display:none!important}.ag-rp-panel-note{margin:0 0 12px;color:var(--muted);font-size:12px;line-height:1.45}.ag-rp-role-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.ag-rp-role-card{border:1px solid var(--line);border-radius:8px;background:var(--panel);padding:14px}.ag-rp-role-card h2{margin:0 0 6px;font-size:14px;color:var(--text)}.ag-rp-role-card p{margin:0 0 10px;color:var(--muted);font-size:12px;line-height:1.45}.ag-rp-role-perms{display:grid;gap:4px;margin:0;padding:0;list-style:none}.ag-rp-role-perms li{display:flex;align-items:flex-start;gap:7px;font-size:11px;line-height:1.4;color:var(--text)}.ag-rp-role-perms li span{color:var(--theme-primary,var(--accent));font-weight:800}.ag-rp-role-empty{color:var(--muted);font-size:11px}.ag-rp-matrix-wrap{overflow:auto;border:1px solid var(--line);border-radius:8px;background:var(--panel)}.ag-rp-matrix{width:100%;border-collapse:collapse;min-width:720px}.ag-rp-matrix th,.ag-rp-matrix td{padding:10px 11px;border-bottom:1px solid var(--line);text-align:left;font-size:11px;vertical-align:middle}.ag-rp-matrix th{background:var(--soft);color:var(--muted);font-weight:800;white-space:nowrap}.ag-rp-matrix td.ag-rp-matrix-check{text-align:center;font-weight:800;color:var(--theme-primary,var(--accent))}.ag-rp-matrix td.ag-rp-matrix-off{text-align:center;color:#c4cbc7}.ag-rp-matrix-group{background:var(--soft);color:var(--muted);font-size:10px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}.ag-rp-list{display:grid;gap:12px}.ag-rp-user{border:1px solid #e5e7eb;border-radius:8px;background:#fff;overflow:hidden}.ag-rp-user summary{list-style:none;cursor:pointer;padding:15px 17px;display:flex;align-items:center;gap:12px}.ag-rp-user summary::-webkit-details-marker{display:none}.ag-rp-avatar{width:38px;height:38px;border-radius:8px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);display:grid;place-items:center;font-weight:800;flex:0 0 auto}.ag-rp-user-main{min-width:0;flex:1}.ag-rp-user-name{font-size:14px;font-weight:800;color:#1f1235}.ag-rp-user-meta{margin-top:3px;color:#6b7280;font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.ag-rp-role-chip{padding:6px 9px;border-radius:8px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:10px;font-weight:800;text-transform:uppercase}.ag-rp-chevron{font-size:17px;color:var(--theme-primary);transition:transform .2s}.ag-rp-user[open] .ag-rp-chevron{transform:rotate(180deg)}.ag-rp-body{border-top:1px solid #eef0f3;padding:17px}.ag-rp-top{margin-bottom:17px;display:grid;gap:12px}.ag-rp-field{max-width:260px}.ag-rp-field label{display:block;margin-bottom:7px;font-size:10px;font-weight:800;text-transform:uppercase;color:#6b7280}.ag-rp-role,.ag-rp-role-text{width:100%;padding:10px 11px;border:1px solid #d1d5db;border-radius:8px;background:#fff;color:#111827;font-size:13px;font-weight:700;box-sizing:border-box}.ag-rp-role-text{display:block;background:#f9fafb;color:#374151}.ag-rp-groups{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.ag-rp-group{border:1px solid #e5e7eb;border-radius:8px;padding:13px}.ag-rp-group h3{margin:0 0 10px;font-size:12px}.ag-rp-check{display:flex;align-items:flex-start;gap:8px;padding:7px 0}.ag-rp-check input{width:17px;height:17px;margin:1px 0 0;accent-color:var(--theme-primary)}.ag-rp-check label{font-size:11px;line-height:1.4;color:#374151;cursor:pointer}.ag-rp-check.is-disabled label{color:#9ca3af}.ag-rp-actions{display:flex;justify-content:flex-end;align-items:center;gap:10px;margin-top:16px;flex-wrap:wrap}.ag-rp-lock{margin-right:auto;color:#6b7280;font-size:11px}.ag-rp-save{border:0;border-radius:8px;background:var(--theme-primary);color:var(--theme-on-primary);padding:9px 14px;font-weight:800;cursor:pointer}.ag-rp-save:disabled{opacity:.45;cursor:not-allowed}.ag-rp-status{margin-left:8px;padding:5px 8px;border-radius:8px;font-size:10px;font-weight:800;text-transform:uppercase}.ag-rp-status.is-active{background:#edf6f0;color:#175b39}.ag-rp-status.is-inactive{background:#fff1f2;color:#a72d39}.ag-rp-section{margin:14px 0 2px;font-size:11px;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#6b7280}.ag-rp-employee-note{margin:0 0 12px;color:#6b7280;font-size:12px;line-height:1.45}.ag-rp-review{margin:0 0 12px;padding:10px 12px;border:1px solid #f59e0b;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12px}.ag-rp-deactivate{border:1px solid #efc9cd;border-radius:8px;background:#fff8f8;color:#a72d39;padding:9px 14px;font-weight:800;cursor:pointer}.ag-rp-reactivate{border:1px solid #c8dfd1;border-radius:8px;background:#edf6f0;color:#175b39;padding:9px 14px;font-weight:800;cursor:pointer}.ag-rp-software{margin:0 0 16px;border:1px solid #e5e7eb;border-radius:8px;padding:13px}.ag-rp-software h3{margin:0 0 8px;font-size:12px}.ag-rp-software-note{margin:0 0 10px;color:#6b7280;font-size:11px;line-height:1.45}.ag-rp-software-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 12px}.ag-rp-all-software{display:inline-block;padding:8px 11px;border-radius:8px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:12px;font-weight:800}body.ag-dark .ag-rp-tabs{background:#0f172a;border-color:#334155}body.ag-dark .ag-rp-tab.is-active{background:#111827;border-color:#334155;color:#f8fafc}body.ag-dark .ag-rp-role-card,body.ag-dark .ag-rp-matrix-wrap,body.ag-dark .ag-rp-user,body.ag-dark .ag-rp-group,body.ag-dark .ag-rp-software{background:#111827;border-color:#334155}body.ag-dark .ag-rp-role-card h2,body.ag-dark .ag-rp-user-name,body.ag-dark .ag-rp-group h3,body.ag-dark .ag-rp-software h3,body.ag-dark .ag-rp-role-perms li{color:#f8fafc}body.ag-dark .ag-rp-matrix th,body.ag-dark .ag-rp-matrix-group{background:#0f172a;color:#94a3b8}body.ag-dark .ag-rp-matrix td{border-color:#334155}body.ag-dark .ag-rp-role,body.ag-dark .ag-rp-role-text{background:#0f172a;border-color:#334155;color:#f8fafc}body.ag-dark .ag-rp-check label{color:#cbd5e1}@media(max-width:900px){.ag-rp-role-grid,.ag-rp-groups,.ag-rp-software-grid{grid-template-columns:1fr}}@media(max-width:600px){.ag-rp-user summary{align-items:flex-start;flex-wrap:wrap}.ag-rp-role-chip{margin-left:50px}}
.ag-rp-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 12px;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--panel)}.ag-rp-search-wrap{flex:1 1 260px;min-width:200px}.ag-rp-search{width:100%;height:36px;border:1px solid var(--line);border-radius:6px;background:var(--panel);color:var(--text);padding:0 11px;box-sizing:border-box}.ag-rp-toolbar-note{color:var(--muted);font-size:11px;font-weight:700;white-space:nowrap}.ag-rp-table-wrap{overflow:auto;border:1px solid var(--line);border-radius:8px;background:var(--panel)}.ag-rp-users-table{width:100%;border-collapse:collapse;min-width:920px}.ag-rp-users-table th,.ag-rp-users-table td{padding:10px 11px;border-bottom:1px solid var(--line);text-align:left;font-size:11px;vertical-align:middle}.ag-rp-users-table th{background:var(--soft);color:var(--muted);font-weight:800;white-space:nowrap}.ag-rp-user-pill{display:inline-flex;align-items:center;gap:8px}.ag-rp-user-pill strong{font-size:12px;color:var(--text)}.ag-rp-chip{display:inline-flex;align-items:center;min-height:24px;padding:3px 8px;border-radius:6px;background:var(--theme-soft-bg-2,var(--accent-soft));color:var(--theme-soft-text,var(--accent));font-size:10px;font-weight:800}.ag-rp-action-btn{border:1px solid var(--line);background:var(--panel);color:var(--text);border-radius:6px;min-height:32px;padding:0 11px;font-size:11px;font-weight:800;cursor:pointer}.ag-rp-action-btn:hover{background:var(--soft)}.ag-rp-modal-backdrop{position:fixed;inset:0;background:rgba(17,24,39,.42);display:grid;place-items:center;padding:20px;z-index:80}.ag-rp-modal-backdrop[hidden]{display:none!important}.ag-rp-modal{width:min(520px,96vw);max-height:90vh;overflow:auto;background:var(--panel);color:var(--text);border:1px solid var(--line);border-radius:8px;box-shadow:0 18px 48px rgba(23,33,27,.18)}.ag-rp-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--line)}.ag-rp-modal-head strong{display:block;font-size:15px;font-weight:700}.ag-rp-modal-head span{display:block;margin-top:4px;color:var(--muted);font-size:11.5px;font-weight:500}.ag-rp-modal-body{padding:16px}.ag-rp-modal-actions{display:flex;justify-content:flex-end;align-items:center;gap:8px;flex-wrap:wrap;margin-top:14px}.ag-rp-assign-role-form{display:grid;gap:12px}.ag-rp-assign-role-form .ag-rp-field{max-width:none;display:flex;flex-direction:column;gap:6px;min-width:0}.ag-rp-assign-role-form .ag-rp-field label{margin:0;font-size:11px;font-weight:600;text-transform:none;letter-spacing:0;color:var(--muted)}.ag-rp-assign-role-form .ag-rp-input,.ag-rp-assign-role-form .ag-rp-select{width:100%;min-height:38px;padding:8px 10px;border:1px solid var(--line);border-radius:6px;background:var(--panel);color:var(--text);font-size:12px;font-weight:600;box-sizing:border-box;outline:none;box-shadow:none}.ag-rp-assign-role-form .ag-rp-input[readonly]{background:var(--soft);color:var(--text)}.ag-rp-assign-role-form .ag-rp-select{appearance:auto;-webkit-appearance:menulist;cursor:pointer}.ag-rp-assign-role-form .ag-rp-software{margin:0;border:1px solid var(--line);border-radius:8px;padding:12px;background:var(--soft)}.ag-rp-assign-role-form .ag-rp-software[hidden]{display:none!important}.ag-rp-assign-role-form .ag-rp-software h3{margin:0 0 6px;font-size:12px;color:var(--text)}.ag-rp-assign-role-form .ag-rp-software-note{margin:0 0 10px;color:var(--muted);font-size:11px;line-height:1.45}.ag-rp-assign-role-form .ag-rp-software-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 12px}.ag-rp-assign-role-form .ag-rp-check{display:flex;align-items:flex-start;gap:8px;padding:6px 0}.ag-rp-assign-role-form .ag-rp-check label{margin:0;text-transform:none;font-size:11px;font-weight:600;color:var(--text);cursor:pointer}.ag-rp-modal-backdrop[data-ag-rp-modal-mode="role"] .ag-rp-modal{width:min(480px,96vw)}.ag-rp-action-row{display:flex;flex-wrap:wrap;gap:6px;align-items:center}.ag-rp-users-table{min-width:860px}.ag-rp-field{max-width:none}body.ag-dark .ag-rp-toolbar,body.ag-dark .ag-rp-modal,body.ag-dark .ag-rp-table-wrap{background:#111827;border-color:#334155}body.ag-dark .ag-rp-users-table th{background:#0f172a;color:#94a3b8}body.ag-dark .ag-rp-users-table td{border-color:#334155}body.ag-dark .ag-rp-user-pill strong{color:#f8fafc}body.ag-dark .ag-rp-action-btn{background:#0f172a;border-color:#334155;color:#f8fafc}body.ag-dark .ag-rp-assign-role-form .ag-rp-input,body.ag-dark .ag-rp-assign-role-form .ag-rp-select{background:#0f172a;border-color:#334155;color:#f8fafc}body.ag-dark .ag-rp-assign-role-form .ag-rp-input[readonly]{background:#0f172a}body.ag-dark .ag-rp-assign-role-form .ag-rp-software{background:#0f172a;border-color:#334155}body.ag-dark .ag-rp-assign-role-form .ag-rp-check label{color:#e2e8f0}@media(max-width:600px){.ag-rp-assign-role-form .ag-rp-software-grid{grid-template-columns:1fr}}
.ag-rp-role-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:6px}.ag-rp-role-card-head h2{margin:0}.ag-rp-role-meta{display:grid;gap:4px;color:var(--muted);font-size:11px;font-weight:700}.ag-rp-role-grid.is-lead-single{grid-template-columns:minmax(0,420px)}.ag-rp-matrix-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:12px;min-height:420px}.ag-rp-matrix-layout.is-lead-single{grid-template-columns:minmax(0,1fr)}.ag-rp-matrix-layout.is-lead-single .ag-rp-matrix-roles{display:none}.ag-rp-matrix-roles{display:flex;flex-direction:column;gap:6px;max-height:70vh;overflow:auto;padding:8px;border:1px solid var(--line);border-radius:8px;background:var(--soft)}.ag-rp-matrix-role{border:1px solid transparent;background:transparent;color:var(--text);border-radius:6px;padding:10px;text-align:left;cursor:pointer}.ag-rp-matrix-role strong{display:block;font-size:12px}.ag-rp-matrix-role span{display:block;margin-top:3px;color:var(--muted);font-size:10px;line-height:1.4}.ag-rp-matrix-role.is-active{background:var(--panel);border-color:var(--line);box-shadow:0 1px 0 rgba(23,33,27,.04)}.ag-rp-matrix-detail{border:1px solid var(--line);border-radius:8px;background:var(--panel);min-width:0;max-height:70vh;overflow:auto}.ag-rp-matrix-role-panel{padding:14px}.ag-rp-matrix-role-panel[hidden]{display:none!important}.ag-rp-matrix-detail-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px}.ag-rp-matrix-detail-head strong{display:block;font-size:14px}.ag-rp-matrix-detail-head span{display:block;margin-top:4px;color:var(--muted);font-size:11px;line-height:1.4}.ag-rp-matrix-group-block{margin:0 0 14px;padding:12px;border:1px solid var(--line);border-radius:8px;background:var(--soft)}.ag-rp-matrix-group-block h3{margin:0 0 10px;font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:var(--muted)}.ag-rp-matrix-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid var(--line)}.ag-rp-matrix-group-block .ag-rp-matrix-row:first-of-type{border-top:0;padding-top:0}.ag-rp-matrix-copy{min-width:0;flex:1}.ag-rp-matrix-copy strong{display:block;font-size:12px;color:var(--text)}.ag-rp-matrix-copy code{display:block;margin-top:2px;color:var(--muted);font-size:10px;background:transparent}.ag-rp-matrix-copy span{display:block;margin-top:4px;color:var(--muted);font-size:11px;line-height:1.4}.ag-rp-switch{--ag-sw-w:46px;--ag-sw-h:26px;--ag-sw-pad:3px;width:var(--ag-sw-w);height:var(--ag-sw-h);border:0;border-radius:999px;padding:var(--ag-sw-pad);background:#cbd5e1;cursor:pointer;flex:0 0 auto}.ag-rp-switch span{display:block;width:calc(var(--ag-sw-h) - (var(--ag-sw-pad) * 2));height:calc(var(--ag-sw-h) - (var(--ag-sw-pad) * 2));border-radius:50%;background:#fff;transition:transform .16s ease}.ag-rp-switch.is-on{background:var(--theme-primary,var(--accent))}.ag-rp-switch.is-on span{transform:translateX(calc(var(--ag-sw-w) - var(--ag-sw-h)))}.ag-rp-switch:disabled{opacity:.45;cursor:not-allowed}body.ag-dark .ag-rp-matrix-roles,body.ag-dark .ag-rp-matrix-detail,body.ag-dark .ag-rp-matrix-group-block{background:#111827;border-color:#334155}body.ag-dark .ag-rp-matrix-role.is-active{background:#0f172a;border-color:#64748b}body.ag-dark .ag-rp-matrix-copy strong{color:#f8fafc}@media(max-width:900px){.ag-rp-matrix-layout{grid-template-columns:1fr}.ag-rp-matrix-roles{max-height:180px}}
</style>

<section class="ag-rp-page" data-ag-rp-page data-ag-rp-default-tab="<?= esc($agRpDefaultTab, 'attr') ?>">
    <div class="ag-rp-intro">
        <div>
            <p class="ag-eyebrow"><?= $rolesLeadScoped ? 'LEAD / USER ACCESS' : 'ADMIN / USER ACCESS' ?></p>
            <h1>Roles & Permissions</h1>
        </div>
    </div>

    <?php if (!$permissionTableReady): ?>
        <div class="ag-rp-warning">
            Per-user permission storage is not ready. Apply
            <strong>api_guide_user_permissions_patch.sql</strong> to <strong>api_guide_db</strong>, then reload this page.
        </div>
    <?php endif; ?>

    <?php if ($permissionTableReady && !$developerRoleColumnReady): ?>
        <div class="ag-rp-warning">
            Developer Role storage is not ready. Apply
            <strong>api_guide_developer_roles_patch.sql</strong> to <strong>api_guide_db</strong>, then reload this page.
        </div>
    <?php endif; ?>

    <?php if ($permissionTableReady && $developerRoleColumnReady && !$developerModuleAccessReady): ?>
        <div class="ag-rp-warning">
            Junior Developer software assignment storage is not ready. Apply
            <strong>api_guide_developer_module_access_patch.sql</strong> to <strong>api_guide_db</strong>, then reload this page.
        </div>
    <?php endif; ?>

    <?php if (!$teamLookupReady): ?>
        <div class="ag-rp-warning"><?= esc($teamLookupMessage) ?></div>
    <?php endif; ?>

    <div class="ag-rp-tabs" role="tablist" aria-label="Roles and permissions sections">
        <button
            class="ag-rp-tab<?= $agRpDefaultTab === 'roles' ? ' is-active' : '' ?>"
            type="button"
            role="tab"
            data-ag-rp-tab="roles"
            aria-selected="<?= $agRpDefaultTab === 'roles' ? 'true' : 'false' ?>"
        >Roles</button>
        <button
            class="ag-rp-tab<?= $agRpDefaultTab === 'matrix' ? ' is-active' : '' ?>"
            type="button"
            role="tab"
            data-ag-rp-tab="matrix"
            aria-selected="<?= $agRpDefaultTab === 'matrix' ? 'true' : 'false' ?>"
        >Permission Matrix</button>
        <button
            class="ag-rp-tab<?= $agRpDefaultTab === 'users' ? ' is-active' : '' ?>"
            type="button"
            role="tab"
            data-ag-rp-tab="users"
            aria-selected="<?= $agRpDefaultTab === 'users' ? 'true' : 'false' ?>"
        >User Access</button>
    </div>

    <div
        class="ag-rp-panel"
        data-ag-rp-panel="roles"
        role="tabpanel"
        <?= $agRpDefaultTab === 'roles' ? '' : 'hidden' ?>
    >
        <p class="ag-rp-panel-note">
            <?= $rolesLeadScoped
                ? 'Junior Developer role only. Edit Junior feature defaults in Permission Matrix; assign software in User Access.'
                : 'Protected system roles for API Guide. Permission defaults are managed in Permission Matrix; user assignments stay in User Access.' ?>
        </p>
        <div class="ag-rp-role-grid<?= $rolesLeadScoped ? ' is-lead-single' : '' ?>">
            <?php foreach ($agRpRoleCatalog as $roleCard): ?>
                <?php
                if (!is_array($roleCard)) {
                    continue;
                }
                $roleCount = (int) ($roleCard['user_count'] ?? 0);
                ?>
                <article class="ag-rp-role-card">
                    <div class="ag-rp-role-card-head">
                        <h2><?= esc((string) ($roleCard['name'] ?? '')) ?></h2>
                        <?php if (!empty($roleCard['protected'])): ?>
                            <span class="ag-rp-chip">System</span>
                        <?php endif; ?>
                    </div>
                    <p><?= esc((string) ($roleCard['summary'] ?? '')) ?></p>
                    <div class="ag-rp-role-meta">
                        <span><?= esc((string) $roleCount) ?> user<?= $roleCount === 1 ? '' : 's' ?></span>
                        <span><?= esc((string) ($roleCard['scope'] ?? '—')) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <div
        class="ag-rp-panel"
        data-ag-rp-panel="matrix"
        role="tabpanel"
        <?= $agRpDefaultTab === 'matrix' ? '' : 'hidden' ?>
    >
        <p class="ag-rp-panel-note">
            <?= $rolesLeadScoped
                ? 'Toggle Junior Developer feature permissions, then click Save Matrix. Protected privileges stay locked.'
                : 'Select a role to review and save its default permissions. Admin and Customer defaults are protected system values.' ?>
        </p>
        <div class="ag-rp-matrix-layout<?= $rolesLeadScoped ? ' is-lead-single' : '' ?>" data-ag-rp-matrix>
            <aside class="ag-rp-matrix-roles" data-ag-rp-matrix-roles>
                <?php $matrixIndex = 0; ?>
                <?php foreach ($agRpMatrixRoles as $matrixKey => $roleCard): ?>
                    <?php
                    if ($matrixKey === '') {
                        continue;
                    }
                    $isFirstMatrix = $matrixIndex === 0;
                    $matrixIndex++;
                    $matrixRoleEditable = !empty($roleCard['matrix_editable'])
                        && (!$rolesLeadScoped || $matrixKey === 'junior_developer');
                    ?>
                    <button
                        class="ag-rp-matrix-role<?= $isFirstMatrix ? ' is-active' : '' ?>"
                        type="button"
                        data-ag-rp-matrix-role="<?= esc($matrixKey, 'attr') ?>"
                        data-matrix-editable="<?= $matrixRoleEditable ? '1' : '0' ?>"
                    >
                        <strong><?= esc((string) ($roleCard['name'] ?? $matrixKey)) ?></strong>
                        <span><?= esc((string) ($roleCard['scope'] ?? '')) ?></span>
                    </button>
                <?php endforeach; ?>
            </aside>
            <div class="ag-rp-matrix-detail">
                <?php $matrixDetailIndex = 0; ?>
                <?php foreach ($agRpMatrixRoles as $matrixKey => $roleCard): ?>
                    <?php
                    if ($matrixKey === '') {
                        continue;
                    }
                    $rolePerms = isset($roleCard['permissions']) && is_array($roleCard['permissions'])
                        ? $roleCard['permissions']
                        : array();
                    $roleEditable = !empty($roleCard['matrix_editable'])
                        && (!$rolesLeadScoped || $matrixKey === 'junior_developer');
                    $isFirstDetail = $matrixDetailIndex === 0;
                    $matrixDetailIndex++;
                    ?>
                    <form
                        class="ag-rp-matrix-role-panel"
                        method="post"
                        action="<?= esc($agRpMatrixSaveUrl) ?>"
                        data-ag-rp-matrix-panel="<?= esc($matrixKey, 'attr') ?>"
                        <?= $isFirstDetail ? '' : 'hidden' ?>
                        autocomplete="off"
                    >
                        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                        <input type="hidden" name="role_key" value="<?= esc($matrixKey) ?>">
                        <div class="ag-rp-matrix-detail-head">
                            <div>
                                <strong><?= esc((string) ($roleCard['name'] ?? $matrixKey)) ?></strong>
                                <span><?= esc((string) ($roleCard['summary'] ?? '')) ?></span>
                            </div>
                            <?php if ($roleEditable): ?>
                                <button class="ag-rp-save" type="submit">Save Matrix</button>
                            <?php else: ?>
                                <span class="ag-rp-chip">Protected</span>
                            <?php endif; ?>
                        </div>

                        <?php foreach ($permissionGroups as $groupName => $items): ?>
                            <section class="ag-rp-matrix-group-block">
                                <h3><?= esc($groupName) ?></h3>
                                <?php foreach ($items as $permKey => $definition): ?>
                                    <?php
                                    if ($permKey === 'use_preview' || $permKey === 'edit_module' || $permKey === 'archive_api') {
                                        continue;
                                    }
                                    $allowed = !empty($rolePerms[$permKey]);
                                    $permProtected = !empty($agRpMatrixProtectedKeys[$permKey]);
                                    $toggleEnabled = $roleEditable && !$permProtected;
                                    $desc = isset($agRpPermissionDescriptions[$permKey])
                                        ? (string) $agRpPermissionDescriptions[$permKey]
                                        : (string) ($definition['label'] ?? $permKey);
                                    ?>
                                    <div class="ag-rp-matrix-row">
                                        <div class="ag-rp-matrix-copy">
                                            <strong><?= esc((string) ($definition['label'] ?? $permKey)) ?></strong>
                                            <code><?= esc((string) $permKey) ?></code>
                                            <span><?= esc($desc) ?></span>
                                        </div>
                                        <button
                                            class="ag-rp-switch<?= $allowed ? ' is-on' : '' ?>"
                                            type="button"
                                            data-ag-rp-switch
                                            data-perm-key="<?= esc((string) $permKey, 'attr') ?>"
                                            aria-pressed="<?= $allowed ? 'true' : 'false' ?>"
                                            <?= $toggleEnabled ? '' : 'disabled' ?>
                                        ><span></span></button>
                                        <input
                                            type="hidden"
                                            name="permissions[<?= esc((string) $permKey) ?>]"
                                            value="<?= $allowed ? '1' : '0' ?>"
                                            data-ag-rp-switch-input
                                            data-perm-key="<?= esc((string) $permKey, 'attr') ?>"
                                            <?= $toggleEnabled ? '' : 'disabled' ?>
                                        >
                                    </div>
                                <?php endforeach; ?>
                            </section>
                        <?php endforeach; ?>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div
        class="ag-rp-panel"
        data-ag-rp-panel="users"
        role="tabpanel"
        <?= $agRpDefaultTab === 'users' ? '' : 'hidden' ?>
    >
        <?php
        $softwareAccessStatusReady = !empty($softwareAccessStatusReady);
        $softwareNameById = array();
        foreach ($assignableSoftwareModules as $software) {
            if (!is_array($software)) {
                continue;
            }
            $sid = (int) ($software['id'] ?? 0);
            $sname = trim((string) ($software['name'] ?? ''));
            if ($sid > 0 && $sname !== '') {
                $softwareNameById[$sid] = $sname;
            }
        }

        /**
         * Prefer Factor-verified name from enrichment; fall back to local API Guide name.
         * Never invent a verified identity from a fallback label.
         *
         * @param array $user
         * @return string
         */
        $agRpUserAccessDisplayName = static function (array $user) {
            $resolved = trim((string) ($user['resolved_display_name'] ?? ''));
            if ($resolved !== '') {
                return $resolved;
            }

            $savedName = trim((string) ($user['display_name'] ?? ''));
            if ($savedName !== '') {
                return $savedName;
            }

            $composed = trim(
                (string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? '')
            );

            return $composed !== '' ? $composed : 'User';
        };

        $agRpAssignRoleOptions = array(
            'admin' => 'Admin',
            'lead_developer' => 'Lead Developer',
            'junior_developer' => 'Junior Developer',
            'customer' => 'Customer',
        );
        ?>

        <div class="ag-rp-toolbar">
            <div class="ag-rp-search-wrap">
                <input
                    class="ag-rp-search"
                    type="search"
                    placeholder="Search users, email, role…"
                    data-ag-rp-user-search
                    autocomplete="off"
                >
            </div>
            <div class="ag-rp-toolbar-note">
                <?= $rolesLeadScoped
                    ? 'Junior Developers only · Assign Role'
                    : 'API Guide users · Assign Role' ?>
            </div>
        </div>

        <?php if (empty($apiGuideUsers)): ?>
            <div class="ag-empty-state">No API Guide users have been synchronized yet.</div>
        <?php else: ?>
            <div class="ag-rp-table-wrap">
                <table class="ag-rp-users-table" data-ag-rp-users-table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Software Access</th>
                            <th>Account Status</th>
                            <th>Last Active</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($apiGuideUsers as $user): ?>
                            <?php
                            if (!is_array($user)) {
                                continue;
                            }
                            $userId = (int) ($user['id'] ?? 0);
                            $efactorUserId = (int) ($user['efactor_user_id'] ?? 0);
                            $locked = $efactorUserId === 177;
                            $role = strtolower(trim((string) ($user['role'] ?? 'developer')));
                            if (!isset($roleLabels[$role])) {
                                $role = 'developer';
                            }
                            $rowDeveloperRoleKey = strtolower(trim((string) ($user['developer_role_key'] ?? '')));
                            if (
                                $rolesLeadScoped
                                && !(
                                    $role === 'developer'
                                    && $rowDeveloperRoleKey === 'junior_developer'
                                )
                            ) {
                                continue;
                            }
                            $accountKind = (string) ($user['account_kind'] ?? $role);
                            $teamLink = isset($user['team_link']) && is_array($user['team_link'])
                                ? $user['team_link']
                                : array();
                            $isLinkedEmployee = $accountKind === 'customer_employee'
                                || $accountKind === 'review_employee';
                            $accessStatusLabel = trim((string) ($user['access_status_label'] ?? ''));
                            $accessStatusClass = trim((string) ($user['access_status_class'] ?? ''));
                            if ($accessStatusLabel === '') {
                                $legacyStatus = strtolower(trim((string) ($user['status'] ?? 'active')));
                                $accessStatusLabel = $legacyStatus === 'inactive' ? 'Inactive' : 'Active';
                                $accessStatusClass = $legacyStatus === 'inactive' ? 'is-inactive' : 'is-active';
                            }
                            if ($accessStatusClass === '') {
                                $accessStatusClass = 'is-inactive';
                            }
                            $softwareAccessStatus = strtolower(
                                trim((string) ($user['software_access_status'] ?? 'active'))
                            );
                            if ($softwareAccessStatus !== 'inactive') {
                                $softwareAccessStatus = 'active';
                            }
                            $isReviewAccount = $accountKind === 'review_customer'
                                || $accountKind === 'review_employee';
                            $isCustomerRole = $role === 'customer' && !$isLinkedEmployee;
                            $isDeveloperRole = $role === 'developer';
                            $isAdminRole = $role === 'admin';
                            $developerRoleKey = strtolower(trim((string) ($user['developer_role_key'] ?? '')));
                            $assignableKeys = array('lead_developer', 'junior_developer');
                            $developerRoleUiKey = in_array($developerRoleKey, $assignableKeys, true)
                                ? $developerRoleKey
                                : (
                                    $developerRoleKey === ''
                                        ? 'lead_developer'
                                        : (
                                            in_array(
                                                $developerRoleKey,
                                                array('technical_lead', 'senior_developer', 'api_developer'),
                                                true
                                            )
                                                ? 'lead_developer'
                                                : 'junior_developer'
                                        )
                                );
                            $isJunior = $isDeveloperRole && $developerRoleUiKey === 'junior_developer';
                            $isLead = $isDeveloperRole && $developerRoleUiKey === 'lead_developer';
                            $assignedModuleIds = isset($user['assigned_module_ids']) && is_array($user['assigned_module_ids'])
                                ? $user['assigned_module_ids']
                                : array();
                            $assignedNames = array();
                            foreach ($assignedModuleIds as $assignedId) {
                                $assignedId = (int) $assignedId;
                                if ($assignedId > 0 && isset($softwareNameById[$assignedId])) {
                                    $assignedNames[] = $softwareNameById[$assignedId];
                                }
                            }
                            $chipLabel = $roleLabels[$role];
                            if ($accountKind === 'customer_employee') {
                                $chipLabel = 'Customer Employee';
                            } elseif ($isReviewAccount) {
                                $chipLabel = 'Needs Review';
                            } elseif ($isJunior) {
                                $chipLabel = 'Junior Developer';
                            } elseif ($isLead) {
                                $chipLabel = 'Lead Developer';
                            }
                            $name = $agRpUserAccessDisplayName($user);
                            $initial = strtoupper(substr($name, 0, 1));
                            $email = trim((string) ($user['email'] ?? ''));
                            $emailDisplay = $email !== '' ? $email : '—';
                            $lastActiveRaw = trim((string) ($user['last_seen_at'] ?? ''));
                            $lastActiveDisplay = $lastActiveRaw !== '' ? $lastActiveRaw : '—';

                            $softwareAccessLabel = '—';
                            if ($isLead) {
                                $softwareAccessLabel = 'All Software';
                            } elseif ($isJunior) {
                                $namesText = !empty($assignedNames)
                                    ? implode(', ', $assignedNames)
                                    : 'No software assigned';
                                if ($softwareAccessStatus === 'inactive') {
                                    $softwareAccessLabel = 'Suspended · ' . $namesText;
                                } else {
                                    $softwareAccessLabel = $namesText;
                                }
                            } elseif ($isLinkedEmployee) {
                                $activeSoft = array();
                                if (!empty($teamLink['software_names']) && is_array($teamLink['software_names'])) {
                                    foreach ($teamLink['software_names'] as $sn) {
                                        $sn = trim((string) $sn);
                                        if ($sn !== '') {
                                            $activeSoft[] = $sn;
                                        }
                                    }
                                }
                                $pendingSoft = array();
                                if (!empty($teamLink['software_pending_names']) && is_array($teamLink['software_pending_names'])) {
                                    foreach ($teamLink['software_pending_names'] as $sn) {
                                        $sn = trim((string) $sn);
                                        if ($sn !== '') {
                                            $pendingSoft[] = $sn;
                                        }
                                    }
                                }
                                $identity = strtolower(trim((string) ($teamLink['identity_status'] ?? '')));
                                $confirmedEmployee = ($identity === 'verified' && $efactorUserId > 0);
                                if ($confirmedEmployee && !empty($activeSoft)) {
                                    $softwareAccessLabel = implode(', ', $activeSoft);
                                } elseif (!empty($pendingSoft) || (!empty($activeSoft) && !$confirmedEmployee)) {
                                    $pendingShow = !empty($pendingSoft)
                                        ? $pendingSoft
                                        : $activeSoft;
                                    $softwareAccessLabel = 'Pending · ' . implode(', ', $pendingShow);
                                } else {
                                    $softwareAccessLabel = '—';
                                }
                            }

                            $sensitiveLocked = !$teamLookupReady
                                || $accountKind === 'review_customer'
                                || $accountKind === 'relationship_unavailable';
                            $canManageRow = !$locked
                                && !$isLinkedEmployee
                                && !$isReviewAccount
                                && !$sensitiveLocked
                                && (
                                    ($rolesLeadScoped && $isJunior)
                                    || (!$rolesLeadScoped && ($isDeveloperRole || $isCustomerRole || $isAdminRole))
                                );
                            $canAssignRole = $canManageRow && (
                                ($rolesLeadScoped && $isJunior)
                                || (!$rolesLeadScoped && ($isDeveloperRole || $isCustomerRole || $isAdminRole))
                            );

                            $currentAssignRole = 'customer';
                            if ($isAdminRole) {
                                $currentAssignRole = 'admin';
                            } elseif ($isJunior) {
                                $currentAssignRole = 'junior_developer';
                            } elseif ($isLead || $isDeveloperRole) {
                                $currentAssignRole = 'lead_developer';
                            }

                            $searchBlob = strtolower(
                                $name . ' ' . $email . ' ' . $chipLabel . ' '
                                . $softwareAccessLabel . ' ' . $accessStatusLabel
                            );
                            $openThis = ($openUserId > 0 && $userId === $openUserId);
                            ?>
                            <tr
                                data-ag-rp-user-row
                                data-search="<?= esc($searchBlob, 'attr') ?>"
                                data-user-id="<?= esc((string) $userId) ?>"
                                <?= $openThis ? 'data-ag-rp-open-user="1"' : '' ?>
                            >
                                <td>
                                    <span class="ag-rp-user-pill">
                                        <span class="ag-rp-avatar"><?= esc($initial) ?></span>
                                        <strong><?= esc($name) ?></strong>
                                    </span>
                                </td>
                                <td><?= esc($emailDisplay) ?></td>
                                <td><span class="ag-rp-chip"><?= esc($chipLabel) ?></span></td>
                                <td><?= esc($softwareAccessLabel) ?></td>
                                <td>
                                    <span class="ag-rp-status <?= esc($accessStatusClass, 'attr') ?>">
                                        <?= esc($accessStatusLabel) ?>
                                    </span>
                                </td>
                                <td><?= esc($lastActiveDisplay) ?></td>
                                <td>
                                    <div class="ag-rp-action-row">
                                        <?php if ($canAssignRole): ?>
                                            <button
                                                class="ag-rp-action-btn"
                                                type="button"
                                                data-ag-rp-open-assign="<?= esc((string) $userId) ?>"
                                            >Assign Role</button>
                                        <?php elseif ($locked): ?>
                                            <span class="ag-rp-lock">Protected</span>
                                        <?php else: ?>
                                            <span class="ag-rp-lock">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="ag-empty-state" data-ag-rp-user-empty hidden>No users match the current search.</div>
        <?php endif; ?>

        <div class="ag-rp-modal-backdrop" data-ag-rp-modal hidden>
            <div class="ag-rp-modal" role="dialog" aria-modal="true" aria-labelledby="ag-rp-modal-title">
                <div class="ag-rp-modal-head">
                    <div>
                        <strong id="ag-rp-modal-title" data-ag-rp-modal-title>Assign Access</strong>
                        <span data-ag-rp-modal-subtitle></span>
                    </div>
                    <button class="ag-rp-action-btn" type="button" data-ag-rp-close-modal>Close</button>
                </div>
                <div class="ag-rp-modal-body" data-ag-rp-modal-body></div>
            </div>
        </div>

        <div hidden data-ag-rp-form-store>
            <?php foreach ($apiGuideUsers as $user): ?>
                <?php
                if (!is_array($user)) {
                    continue;
                }
                $userId = (int) ($user['id'] ?? 0);
                $efactorUserId = (int) ($user['efactor_user_id'] ?? 0);
                $locked = $efactorUserId === 177;
                $role = strtolower(trim((string) ($user['role'] ?? 'developer')));
                if (!isset($roleLabels[$role])) {
                    $role = 'developer';
                }
                $storeDeveloperRoleKey = strtolower(trim((string) ($user['developer_role_key'] ?? '')));
                if (
                    $rolesLeadScoped
                    && !(
                        $role === 'developer'
                        && $storeDeveloperRoleKey === 'junior_developer'
                    )
                ) {
                    continue;
                }
                $accountKind = (string) ($user['account_kind'] ?? $role);
                $isLinkedEmployee = $accountKind === 'customer_employee'
                    || $accountKind === 'review_employee';
                $isReviewAccount = $accountKind === 'review_customer'
                    || $accountKind === 'review_employee';
                $isCustomerRole = $role === 'customer' && !$isLinkedEmployee;
                $isDeveloperRole = $role === 'developer';
                $isAdminRole = $role === 'admin';
                $developerRoleKey = strtolower(trim((string) ($user['developer_role_key'] ?? '')));
                $assignableKeys = array('lead_developer', 'junior_developer');
                $developerRoleUiKey = in_array($developerRoleKey, $assignableKeys, true)
                    ? $developerRoleKey
                    : (
                        $developerRoleKey === ''
                            ? 'lead_developer'
                            : (
                                in_array(
                                    $developerRoleKey,
                                    array('technical_lead', 'senior_developer', 'api_developer'),
                                    true
                                )
                                    ? 'lead_developer'
                                    : 'junior_developer'
                            )
                    );
                $isJunior = $isDeveloperRole && $developerRoleUiKey === 'junior_developer';
                $isLead = $isDeveloperRole && $developerRoleUiKey === 'lead_developer';
                $assignedModuleIds = isset($user['assigned_module_ids']) && is_array($user['assigned_module_ids'])
                    ? $user['assigned_module_ids']
                    : array();
                $assignedModuleLookup = array();
                foreach ($assignedModuleIds as $assignedId) {
                    $assignedId = (int) $assignedId;
                    if ($assignedId > 0) {
                        $assignedModuleLookup[$assignedId] = true;
                    }
                }
                $sensitiveLocked = !$teamLookupReady
                    || $accountKind === 'review_customer'
                    || $accountKind === 'relationship_unavailable';
                $name = $agRpUserAccessDisplayName($user);
                $canManageRow = !$locked
                    && !$isLinkedEmployee
                    && !$isReviewAccount
                    && !$sensitiveLocked
                    && (
                        ($rolesLeadScoped && $isJunior)
                        || (!$rolesLeadScoped && ($isDeveloperRole || $isCustomerRole || $isAdminRole))
                    );
                $canAssignRole = $canManageRow && (
                    ($rolesLeadScoped && $isJunior)
                    || (!$rolesLeadScoped && ($isDeveloperRole || $isCustomerRole || $isAdminRole))
                );
                $currentAssignRole = 'customer';
                if ($isAdminRole) {
                    $currentAssignRole = 'admin';
                } elseif ($isJunior) {
                    $currentAssignRole = 'junior_developer';
                } elseif ($isLead || $isDeveloperRole) {
                    $currentAssignRole = 'lead_developer';
                }
                if (!$canAssignRole) {
                    continue;
                }
                ?>
                <div data-ag-rp-form-src="<?= esc((string) $userId) ?>">
                    <form
                        method="post"
                        action="<?= esc(site_url('api-guide/admin/users/' . $userId . '/role')) ?>"
                        autocomplete="off"
                        class="ag-rp-assign-role-form"
                        data-ag-rp-assign-form
                        data-ag-rp-form-kind="role"
                        data-ag-rp-user-label="<?= esc($name, 'attr') ?>"
                        data-ag-rp-lead-scoped="<?= $rolesLeadScoped ? '1' : '0' ?>"
                    >
                        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
                        <div class="ag-rp-field">
                            <label for="ag-assign-user-<?= esc((string) $userId) ?>">User</label>
                            <input
                                id="ag-assign-user-<?= esc((string) $userId) ?>"
                                class="ag-rp-input"
                                type="text"
                                value="<?= esc($name) ?>"
                                readonly
                            >
                        </div>
                        <div class="ag-rp-field">
                            <label for="ag-assign-role-<?= esc((string) $userId) ?>">Role</label>
                            <?php if ($rolesLeadScoped): ?>
                                <input type="hidden" name="assign_role" value="junior_developer">
                                <input
                                    id="ag-assign-role-<?= esc((string) $userId) ?>"
                                    class="ag-rp-input"
                                    type="text"
                                    value="Junior Developer"
                                    readonly
                                >
                            <?php else: ?>
                                <select
                                    class="ag-rp-select"
                                    id="ag-assign-role-<?= esc((string) $userId) ?>"
                                    name="assign_role"
                                    required
                                    autocomplete="off"
                                    data-ag-rp-role-select
                                >
                                    <?php foreach ($agRpAssignRoleOptions as $optKey => $optLabel): ?>
                                        <option
                                            value="<?= esc($optKey) ?>"
                                            <?= $currentAssignRole === $optKey ? 'selected' : '' ?>
                                        ><?= esc($optLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <?php if ($developerModuleAccessReady): ?>
                            <div
                                class="ag-rp-software"
                                data-software-access
                                <?= ($rolesLeadScoped || $currentAssignRole === 'junior_developer') ? '' : 'hidden' ?>
                            >
                                <h3>Software Access</h3>
                                <p class="ag-rp-software-note">
                                    Manage Catalogue shows only the software selected below.
                                    Uncheck a software to remove that assignment.
                                </p>
                                <div class="ag-rp-software-grid">
                                    <?php foreach ($assignableSoftwareModules as $software): ?>
                                        <?php
                                        if (!is_array($software)) {
                                            continue;
                                        }
                                        $softwareId = (int) ($software['id'] ?? 0);
                                        $softwareName = trim((string) ($software['name'] ?? ''));
                                        if ($softwareId <= 0 || $softwareName === '') {
                                            continue;
                                        }
                                        $checked = !empty($assignedModuleLookup[$softwareId]);
                                        ?>
                                        <div class="ag-rp-check">
                                            <input
                                                id="ag-sw-<?= esc((string) $userId) ?>-<?= esc((string) $softwareId) ?>"
                                                type="checkbox"
                                                name="assigned_module_ids[]"
                                                value="<?= esc((string) $softwareId) ?>"
                                                <?= $checked ? 'checked' : '' ?>
                                                data-software-box
                                            >
                                            <label for="ag-sw-<?= esc((string) $userId) ?>-<?= esc((string) $softwareId) ?>">
                                                <?= esc($softwareName) ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="ag-rp-modal-actions">
                            <button class="ag-rp-action-btn" type="button" data-ag-rp-close-modal>Cancel</button>
                            <button class="ag-rp-save" type="submit">Assign Role</button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
window.AG_RP_DEVELOPER_ROLES = <?= json_encode($developerRolePermissionSets) ?>;
window.AG_RP_LEGACY_DEVELOPER = <?= json_encode($legacyDeveloperDefaults) ?>;

(function () {
    'use strict';

    function agRpActivateTab(page, tabKey) {
        var tabs;
        var panels;
        var i;
        var tab;
        var panel;
        var key;

        if (!page || !tabKey) {
            return;
        }

        tabs = page.querySelectorAll('[data-ag-rp-tab]');
        panels = page.querySelectorAll('[data-ag-rp-panel]');

        for (i = 0; i < tabs.length; i += 1) {
            tab = tabs[i];
            key = String(tab.getAttribute('data-ag-rp-tab') || '');
            if (key === tabKey) {
                tab.classList.add('is-active');
                tab.setAttribute('aria-selected', 'true');
            } else {
                tab.classList.remove('is-active');
                tab.setAttribute('aria-selected', 'false');
            }
        }

        for (i = 0; i < panels.length; i += 1) {
            panel = panels[i];
            key = String(panel.getAttribute('data-ag-rp-panel') || '');
            if (key === tabKey) {
                panel.removeAttribute('hidden');
                panel.hidden = false;
            } else {
                panel.setAttribute('hidden', 'hidden');
                panel.hidden = true;
            }
        }
    }

    function agRpSetHidden(el, hide) {
        if (!el) {
            return;
        }
        if (hide) {
            el.setAttribute('hidden', 'hidden');
            el.hidden = true;
        } else {
            el.removeAttribute('hidden');
            el.hidden = false;
        }
    }

    function agRpReturnModalForms(page) {
        var body = page.querySelector('[data-ag-rp-modal-body]');
        var active = page.querySelector('[data-ag-rp-form-src][data-ag-rp-form-active="1"]');
        var node;

        if (!body || !active) {
            if (body) {
                body.innerHTML = '';
            }
            return;
        }

        while (body.firstChild) {
            node = body.firstChild;
            body.removeChild(node);
            active.appendChild(node);
        }
        active.removeAttribute('data-ag-rp-form-active');
    }

    function agRpCloseModal(page) {
        var modal = page.querySelector('[data-ag-rp-modal]');
        agRpReturnModalForms(page);
        if (modal) {
            modal.removeAttribute('data-ag-rp-modal-mode');
        }
        agRpSetHidden(modal, true);
    }

    function agRpSyncJuniorSoftware(form) {
        var block;
        var select;
        var boxes;
        var i;
        var show;
        var leadScoped;

        if (!form) {
            return;
        }

        block = form.querySelector('[data-software-access]');
        if (!block) {
            return;
        }

        leadScoped = String(form.getAttribute('data-ag-rp-lead-scoped') || '') === '1';
        select = form.querySelector('[data-ag-rp-role-select]');
        show = leadScoped;
        if (!leadScoped && select) {
            show = String(select.value || '').toLowerCase() === 'junior_developer';
        }

        agRpSetHidden(block, !show);
        boxes = block.querySelectorAll('[data-software-box]');
        for (i = 0; i < boxes.length; i += 1) {
            boxes[i].disabled = !show;
        }
    }

    function agRpOpenAssign(page, userId) {
        var store = page.querySelector('[data-ag-rp-form-src="' + userId + '"]');
        var modal = page.querySelector('[data-ag-rp-modal]');
        var body = page.querySelector('[data-ag-rp-modal-body]');
        var title = page.querySelector('[data-ag-rp-modal-title]');
        var subtitle = page.querySelector('[data-ag-rp-modal-subtitle]');
        var children = [];
        var i;
        var node;
        var roleForm;
        var userLabel;

        if (!store || !modal || !body) {
            return;
        }

        agRpReturnModalForms(page);
        store.setAttribute('data-ag-rp-form-active', '1');
        modal.setAttribute('data-ag-rp-modal-mode', 'role');

        while (store.firstChild) {
            children.push(store.removeChild(store.firstChild));
        }

        for (i = 0; i < children.length; i += 1) {
            node = children[i];
            body.appendChild(node);
        }

        roleForm = body.querySelector('[data-ag-rp-form-kind="role"]');
        if (title) {
            title.textContent = 'Assign User Role';
        }
        if (subtitle) {
            userLabel = roleForm
                ? String(roleForm.getAttribute('data-ag-rp-user-label') || '')
                : '';
            subtitle.textContent = userLabel;
        }

        agRpSyncJuniorSoftware(roleForm);
        agRpSetHidden(modal, false);
    }

    function agRpSelectMatrixRole(page, roleKey) {
        var buttons;
        var panels;
        var i;
        var btn;
        var panel;
        var key;

        if (!page || !roleKey) {
            return;
        }

        buttons = page.querySelectorAll('[data-ag-rp-matrix-role]');
        panels = page.querySelectorAll('[data-ag-rp-matrix-panel]');

        for (i = 0; i < buttons.length; i += 1) {
            btn = buttons[i];
            key = String(btn.getAttribute('data-ag-rp-matrix-role') || '');
            if (key === roleKey) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
            }
        }

        for (i = 0; i < panels.length; i += 1) {
            panel = panels[i];
            key = String(panel.getAttribute('data-ag-rp-matrix-panel') || '');
            agRpSetHidden(panel, key !== roleKey);
        }
    }

    function agRpToggleSwitch(btn) {
        var key;
        var input;
        var form;
        var on;

        if (!btn || btn.disabled) {
            return;
        }

        key = String(btn.getAttribute('data-perm-key') || '');
        form = btn.closest('form');
        if (!form || key === '') {
            return;
        }

        input = form.querySelector('[data-ag-rp-switch-input][data-perm-key="' + key + '"]');
        on = btn.getAttribute('aria-pressed') !== 'true';
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on) {
            btn.classList.add('is-on');
        } else {
            btn.classList.remove('is-on');
        }
        if (input && !input.disabled) {
            input.value = on ? '1' : '0';
        }
    }

    function agRpFilterUsers(page, query) {
        var rows = page.querySelectorAll('[data-ag-rp-user-row]');
        var empty = page.querySelector('[data-ag-rp-user-empty]');
        var q = String(query || '').toLowerCase().replace(/^\s+|\s+$/g, '');
        var visible = 0;
        var i;
        var row;
        var hay;

        for (i = 0; i < rows.length; i += 1) {
            row = rows[i];
            hay = String(row.getAttribute('data-search') || '');
            if (!q || hay.indexOf(q) !== -1) {
                row.style.display = '';
                visible += 1;
            } else {
                row.style.display = 'none';
            }
        }

        if (empty) {
            agRpSetHidden(empty, visible !== 0 || rows.length === 0);
        }
    }

    function agRpInitPage(page) {
        var search;
        var openRow;

        if (!page || page.getAttribute('data-ag-rp-ready') === '1') {
            return;
        }
        page.setAttribute('data-ag-rp-ready', '1');

        page.addEventListener('click', function (event) {
            var tabBtn = event.target.closest('[data-ag-rp-tab]');
            var openBtn = event.target.closest('[data-ag-rp-open-assign]');
            var closeBtn = event.target.closest('[data-ag-rp-close-modal]');
            var matrixBtn = event.target.closest('[data-ag-rp-matrix-role]');
            var switchBtn = event.target.closest('[data-ag-rp-switch]');
            var backdrop = event.target;

            if (tabBtn && page.contains(tabBtn)) {
                agRpActivateTab(page, String(tabBtn.getAttribute('data-ag-rp-tab') || ''));
                return;
            }

            if (matrixBtn && page.contains(matrixBtn)) {
                agRpSelectMatrixRole(
                    page,
                    String(matrixBtn.getAttribute('data-ag-rp-matrix-role') || '')
                );
                return;
            }

            if (switchBtn && page.contains(switchBtn)) {
                agRpToggleSwitch(switchBtn);
                return;
            }

            if (openBtn && page.contains(openBtn)) {
                agRpOpenAssign(
                    page,
                    String(openBtn.getAttribute('data-ag-rp-open-assign') || '')
                );
                return;
            }

            if (closeBtn && page.contains(closeBtn)) {
                agRpCloseModal(page);
                return;
            }

            if (backdrop && backdrop.getAttribute && backdrop.getAttribute('data-ag-rp-modal') !== null) {
                agRpCloseModal(page);
            }
        });

        page.addEventListener('change', function (event) {
            var select = event.target.closest('[data-ag-rp-role-select]');
            var form;

            if (!select || !page.contains(select)) {
                return;
            }

            form = select.closest('[data-ag-rp-assign-form]');
            agRpSyncJuniorSoftware(form);
        });

        search = page.querySelector('[data-ag-rp-user-search]');
        if (search) {
            search.addEventListener('input', function () {
                agRpFilterUsers(page, search.value);
            });
        }

        agRpActivateTab(
            page,
            String(page.getAttribute('data-ag-rp-default-tab') || 'roles')
        );

        openRow = page.querySelector('[data-ag-rp-open-user="1"]');
        if (openRow) {
            agRpActivateTab(page, 'users');
            agRpOpenAssign(
                page,
                String(openRow.getAttribute('data-user-id') || '')
            );
        }
    }

    Array.prototype.forEach.call(
        document.querySelectorAll('[data-ag-rp-page]'),
        agRpInitPage
    );
}());
</script>


<?php

/*
|--------------------------------------------------------------------------
| Customer Support - Access Control
|--------------------------------------------------------------------------
|
| Build 09 hardening:
| - global system roles are read-only templates
| - brand-specific custom roles can be created / cloned / edited
| - permission and scope mutations are brand-safe
| - application roles remain separate from cs_team_members.role_id
|
| PHP 7.4.33 compatible.
|
*/

$accessControl =
    isset($accessControl)
    && is_array($accessControl)
        ? $accessControl
        : array();

$authorization =
    isset($accessControl['authorization'])
    && is_array($accessControl['authorization'])
        ? $accessControl['authorization']
        : array();

$brandId =
    isset($accessControl['brand_id'])
        ? (int) $accessControl['brand_id']
        : (
            isset($authorization['brand_id'])
                ? (int) $authorization['brand_id']
                : 0
        );

$roles =
    isset($accessControl['roles'])
    && is_array($accessControl['roles'])
        ? $accessControl['roles']
        : array();

$permissions =
    isset($accessControl['permissions'])
    && is_array($accessControl['permissions'])
        ? $accessControl['permissions']
        : array();

$people =
    isset($accessControl['people'])
    && is_array($accessControl['people'])
        ? $accessControl['people']
        : array();

$userRoles =
    isset($accessControl['user_roles'])
    && is_array($accessControl['user_roles'])
        ? $accessControl['user_roles']
        : array();

$rolePermissions =
    isset($accessControl['role_permissions'])
    && is_array($accessControl['role_permissions'])
        ? $accessControl['role_permissions']
        : array();

$roleScopes =
    isset($accessControl['role_scopes'])
    && is_array($accessControl['role_scopes'])
        ? $accessControl['role_scopes']
        : array();

$userScopeGrants =
    isset($accessControl['user_scope_grants'])
    && is_array($accessControl['user_scope_grants'])
        ? $accessControl['user_scope_grants']
        : array();

$teams =
    isset($accessControl['teams'])
    && is_array($accessControl['teams'])
        ? $accessControl['teams']
        : array();


$peopleFilters =
    isset($accessControl['people_filters'])
    && is_array($accessControl['people_filters'])
        ? $accessControl['people_filters']
        : array();

$peoplePagination =
    isset($accessControl['people_pagination'])
    && is_array($accessControl['people_pagination'])
        ? $accessControl['people_pagination']
        : array();

$peopleQuery = isset($peopleFilters['q'])
    ? trim((string) $peopleFilters['q'])
    : '';

$peopleRoleId = isset($peopleFilters['role_id'])
    ? (int) $peopleFilters['role_id']
    : 0;

$peopleTeamId = isset($peopleFilters['team_id'])
    ? (int) $peopleFilters['team_id']
    : 0;

$peopleRoleState = isset($peopleFilters['role_state'])
    ? (string) $peopleFilters['role_state']
    : 'all';

$peoplePage = isset($peoplePagination['page'])
    ? max(1, (int) $peoplePagination['page'])
    : 1;

$peoplePerPage = isset($peoplePagination['per_page'])
    ? (int) $peoplePagination['per_page']
    : 25;

$peopleTotal = isset($peoplePagination['total'])
    ? (int) $peoplePagination['total']
    : count($people);

$peopleTotalPages = isset($peoplePagination['total_pages'])
    ? max(1, (int) $peoplePagination['total_pages'])
    : 1;

$peopleFrom = isset($peoplePagination['from'])
    ? (int) $peoplePagination['from']
    : ($peopleTotal > 0 ? 1 : 0);

$peopleTo = isset($peoplePagination['to'])
    ? (int) $peoplePagination['to']
    : count($people);

$employees =
    isset($accessControl['employees'])
    && is_array($accessControl['employees'])
        ? $accessControl['employees']
        : array();

$employeeFilters =
    isset($accessControl['employee_filters'])
    && is_array($accessControl['employee_filters'])
        ? $accessControl['employee_filters']
        : array();

$employeePagination =
    isset($accessControl['employee_pagination'])
    && is_array($accessControl['employee_pagination'])
        ? $accessControl['employee_pagination']
        : array();

$empQuery = isset($employeeFilters['q']) ? trim((string) $employeeFilters['q']) : '';
$empAccess = isset($employeeFilters['access']) ? (string) $employeeFilters['access'] : 'all';
$empRoleId = isset($employeeFilters['role_id']) ? (int) $employeeFilters['role_id'] : 0;
$empTeamId = isset($employeeFilters['team_id']) ? (int) $employeeFilters['team_id'] : 0;
$empPage = isset($employeePagination['page']) ? max(1, (int) $employeePagination['page']) : 1;
$empPerPage = isset($employeePagination['per_page']) ? (int) $employeePagination['per_page'] : 25;
$empTotal = isset($employeePagination['total']) ? (int) $employeePagination['total'] : count($employees);
$empTotalPages = isset($employeePagination['total_pages']) ? max(1, (int) $employeePagination['total_pages']) : 1;
$empFrom = isset($employeePagination['from']) ? (int) $employeePagination['from'] : ($empTotal > 0 ? 1 : 0);
$empTo = isset($employeePagination['to']) ? (int) $employeePagination['to'] : count($employees);

$sharedFilterParams = function () use (
    $peopleQuery,
    $peopleRoleId,
    $peopleTeamId,
    $peopleRoleState,
    $peoplePerPage,
    $empQuery,
    $empAccess,
    $empRoleId,
    $empTeamId,
    $empPerPage
) {
    $params = array();
    if ($peopleQuery !== '') {
        $params['people_q'] = $peopleQuery;
    }
    if ($peopleRoleId > 0) {
        $params['people_role_id'] = $peopleRoleId;
    }
    if ($peopleTeamId > 0) {
        $params['people_team_id'] = $peopleTeamId;
    }
    if ($peopleRoleState !== 'all') {
        $params['people_role_state'] = $peopleRoleState;
    }
    if ($peoplePerPage !== 25) {
        $params['people_per_page'] = $peoplePerPage;
    }
    if ($empQuery !== '') {
        $params['emp_q'] = $empQuery;
    }
    if ($empAccess !== 'all') {
        $params['emp_access'] = $empAccess;
    }
    if ($empRoleId > 0) {
        $params['emp_role_id'] = $empRoleId;
    }
    if ($empTeamId > 0) {
        $params['emp_team_id'] = $empTeamId;
    }
    if ($empPerPage !== 25) {
        $params['emp_per_page'] = $empPerPage;
    }
    return $params;
};

$peoplePageUrl = function ($targetPage) use (
    $sharedFilterParams,
    $peoplePerPage
) {
    $params = $sharedFilterParams();
    $params['people_page'] = max(1, (int) $targetPage);
    $params['people_per_page'] = $peoplePerPage;

    return site_url('customer-support/access-control/support-users')
        . '?'
        . http_build_query($params)
        . '#people-role-assignments';
};

$empPageUrl = function ($targetPage) use (
    $sharedFilterParams,
    $empPerPage
) {
    $params = $sharedFilterParams();
    $params['emp_page'] = max(1, (int) $targetPage);
    $params['emp_per_page'] = $empPerPage;

    return site_url('customer-support/access-control/support-users')
        . '?'
        . http_build_query($params)
        . '#efactor-employees';
};

$customerSupportSuccess =
    isset($customer_support_success)
        ? $customer_support_success
        : null;

$customerSupportError =
    isset($customer_support_error)
        ? $customer_support_error
        : null;


$authPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array();

$authorizationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($authPermissions['__all__']);

$canManageRoles =
    $authorizationAll
    || !empty($authPermissions['role.manage']);

$canManagePermissions =
    $authorizationAll
    || !empty($authPermissions['permission.manage']);


/*
|--------------------------------------------------------------------------
| Lookup Maps
|--------------------------------------------------------------------------
*/

$permissionMapByRole =
    array();

foreach ($rolePermissions as $row) {

    $roleId =
        isset($row['role_id'])
            ? (int) $row['role_id']
            : 0;

    $permissionId =
        isset($row['permission_id'])
            ? (int) $row['permission_id']
            : 0;

    if ($roleId <= 0 || $permissionId <= 0) {
        continue;
    }

    if (!isset($permissionMapByRole[$roleId])) {
        $permissionMapByRole[$roleId] = array();
    }

    $permissionMapByRole[$roleId][$permissionId] = true;
}


$scopeMapByRole =
    array();

foreach ($roleScopes as $row) {

    $roleId =
        isset($row['role_id'])
            ? (int) $row['role_id']
            : 0;

    if ($roleId <= 0) {
        continue;
    }

    if (!isset($scopeMapByRole[$roleId])) {
        $scopeMapByRole[$roleId] =
            array(
                'scope_type' => '',
                'team_ids' => array()
            );
    }

    $scopeType =
        isset($row['scope_type'])
            ? strtoupper(
                trim(
                    (string) $row['scope_type']
                )
            )
            : '';

    if ($scopeType === 'SELECTED_TEAM') {

        $scopeMapByRole[$roleId]['scope_type'] =
            'SELECTED_TEAMS';

        if (!empty($row['scope_reference_id'])) {

            $scopeMapByRole[$roleId]['team_ids'][] =
                (int) $row['scope_reference_id'];
        }

    } elseif ($scopeType !== '') {

        /*
         * Legacy ALL is intentionally displayed as BRAND.
         * Customer Support authorization is always tenant/brand bounded.
         */
        if ($scopeType === 'ALL') {
            $scopeType = 'BRAND';
        }

        $scopeMapByRole[$roleId]['scope_type'] =
            $scopeType;
    }
}


$userRoleMap =
    array();

foreach ($userRoles as $row) {

    $personId =
        isset($row['person_id'])
            ? (int) $row['person_id']
            : 0;

    if ($personId <= 0) {
        continue;
    }

    if (!isset($userRoleMap[$personId])) {
        $userRoleMap[$personId] = array();
    }

    $userRoleMap[$personId][] = $row;
}


$userTeamGrantMap =
    array();

foreach ($userScopeGrants as $row) {

    $scopeType =
        isset($row['scope_type'])
            ? strtoupper(
                trim(
                    (string) $row['scope_type']
                )
            )
            : '';

    if ($scopeType !== 'SELECTED_TEAM') {
        continue;
    }

    $personId =
        isset($row['person_id'])
            ? (int) $row['person_id']
            : 0;

    $teamId =
        isset($row['scope_reference_id'])
            ? (int) $row['scope_reference_id']
            : 0;

    if ($personId <= 0 || $teamId <= 0) {
        continue;
    }

    if (!isset($userTeamGrantMap[$personId])) {
        $userTeamGrantMap[$personId] = array();
    }

    $userTeamGrantMap[$personId][] = $teamId;
}


$permissionGroups =
    array();

foreach ($permissions as $permission) {

    $key =
        isset($permission['permission_key'])
            ? (string) $permission['permission_key']
            : '';

    $dotPosition =
        strpos($key, '.');

    $group =
        $dotPosition !== false
            ? substr($key, 0, $dotPosition)
            : 'other';

    if (!isset($permissionGroups[$group])) {
        $permissionGroups[$group] = array();
    }

    $permissionGroups[$group][] = $permission;
}

$accessSection = isset($accessControl['section'])
    && $accessControl['section'] === 'role-matrix'
        ? 'role-matrix'
        : 'support-users';
$csAcJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csAcJson !== '' && strpos($csAcJson, 'role-matrix') !== false) {
    $accessSection = 'role-matrix';
}

$supportUsersUrl = site_url('customer-support/access-control/support-users');
$roleMatrixUrl = site_url('customer-support/access-control/role-matrix');

$selectedRoleId = isset($accessControl['selected_role_id'])
    ? (int) $accessControl['selected_role_id']
    : 0;

$roleIds = array();
foreach ($roles as $roleRow) {
    $roleIds[] = (int) $roleRow['id'];
}

if ($selectedRoleId <= 0 || !in_array($selectedRoleId, $roleIds, true)) {
    $selectedRoleId = 0;
    foreach ($roles as $roleRow) {
        if (empty($roleRow['is_system'])) {
            $selectedRoleId = (int) $roleRow['id'];
            break;
        }
    }
    if ($selectedRoleId <= 0 && !empty($roles)) {
        $selectedRoleId = (int) $roles[0]['id'];
    }
}

if (!function_exists('csAccessModuleLabel')) {
    function csAccessModuleLabel($group)
    {
        $labels = array(
            'ticket' => 'Tickets',
            'customer' => 'Customers',
            'company' => 'Customer Companies',
            'team' => 'Teams',
            'email' => 'Email',
            'automation' => 'Automation',
            'sla' => 'SLA Management',
            'kb' => 'Knowledge Base',
            'csat' => 'Customer Satisfaction',
            'analytics' => 'Analytics & Reports',
            'product' => 'Products',
            'admin' => 'Administration',
            'dashboard' => 'Dashboard',
            'role' => 'Roles',
            'permission' => 'Permissions',
            'settings' => 'Settings',
            'notification' => 'Notifications',
            'integration' => 'Integrations',
            'macro' => 'Macros',
            'saved_view' => 'Saved Views',
            'agent_workspace' => 'Agent Workspace',
            'api' => 'API'
        );

        $group = (string) $group;

        return isset($labels[$group])
            ? $labels[$group]
            : ucwords(str_replace('_', ' ', $group));
    }
}

if (!function_exists('csAccessPermissionMatrix')) {
    function csAccessPermissionMatrix(array $permissionGroups, array $currentPermissions, $editable)
    {
        $html = '<div class="cs-ac-table-wrap"><table class="cs-ac-matrix"><thead><tr><th>Module / Feature</th><th>Permissions</th></tr></thead><tbody>';

        foreach ($permissionGroups as $groupName => $groupPermissions) {
            $html .= '<tr><th>' . esc(csAccessModuleLabel($groupName)) . '</th><td><div class="cs-ac-matrix-perms">';

            foreach ($groupPermissions as $permission) {
                $permissionId = (int) $permission['id'];
                $checked = isset($currentPermissions[$permissionId]);
                $name = isset($permission['permission_name']) ? (string) $permission['permission_name'] : '';
                $key = isset($permission['permission_key']) ? (string) $permission['permission_key'] : '';
                $html .= '<label class="cs-ac-matrix-check' . ($editable ? '' : ' is-readonly') . '">';
                $html .= '<input type="checkbox" ' . ($editable ? 'name="permission_ids[]" ' : 'disabled ') . 'value="' . $permissionId . '"' . ($checked ? ' checked' : '') . '>';
                $html .= '<span>' . esc($name) . '<small>' . esc($key) . '</small></span></label>';
            }

            $html .= '</div></td></tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }
}

?>

<style>
.cs-ac-page{width:100%;display:flex;flex-direction:column;gap:16px}
.cs-ac-hero,.cs-ac-card{background:var(--cs-surface);border:1px solid #e4e9f2;border-radius:16px}
.cs-ac-hero{padding:20px;display:flex;justify-content:space-between;gap:18px;align-items:flex-start}
.cs-ac-title{margin:0;color:var(--cs-text);font-size:24px;font-weight:800}
.cs-ac-subtitle{margin:7px 0 0;color:var(--cs-text-muted);font-size:13px;line-height:1.6;max-width:800px}
.cs-ac-badge{display:inline-flex;align-items:center;min-height:27px;padding:0 9px;border-radius:999px;background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-size:12px;font-weight:800;white-space:nowrap}
.cs-ac-badge.warn{background:#fff7ed;color:#c2410c}
.cs-ac-badge.template{background:#f1f5f9;color:#475569}
.cs-ac-badge.custom{background:#ecfdf5;color:#047857}
.cs-ac-alert{padding:11px 13px;border-radius:12px;font-size:13px;font-weight:700}
.cs-ac-alert.success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.cs-ac-alert.error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
.cs-ac-card-head{padding:15px 17px;border-bottom:1px solid #eef1f7;display:flex;align-items:center;justify-content:space-between;gap:12px}
.cs-ac-card-title{margin:0;color:var(--cs-text);font-size:14px;font-weight:800}
.cs-ac-card-sub{margin-top:4px;color:#94a3b8;font-size:12px;line-height:1.5}
.cs-ac-card-body{padding:16px}
.cs-ac-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.cs-ac-form-row{display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:end}
.cs-ac-form-column{display:flex;flex-direction:column;gap:10px}
.cs-ac-field label{display:block;margin-bottom:6px;color:#475569;font-size:12px;font-weight:800}
.cs-ac-field select,.cs-ac-field input,.cs-ac-field textarea{width:100%;min-height:36px;padding:8px 10px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#334155;font-family:inherit;font-size:12.5px;outline:none}
.cs-ac-field textarea{min-height:76px;resize:vertical}
.cs-ac-button{height:36px;padding:0 13px;border:0;border-radius:10px;background:var(--cs-brand);color:#fff;font-family:inherit;font-size:12.5px;font-weight:800;cursor:pointer}
.cs-ac-button[disabled]{opacity:.48;cursor:not-allowed}
.cs-ac-button.secondary{background:var(--cs-surface);color:#334155;border:1px solid #d3dbe8}
.cs-ac-button.danger{background:var(--cs-surface);color:#b91c1c;border:1px solid #fecaca}
.cs-ac-button.small{height:29px;padding:0 9px}
.cs-ac-table-wrap{overflow:auto}
.cs-ac-table{width:100%;border-collapse:collapse;min-width:760px}
.cs-ac-table th,.cs-ac-table td{padding:10px 9px;border-bottom:1px solid #eef1f7;text-align:left;font-size:12px;vertical-align:top}
.cs-ac-table th{color:var(--cs-text-muted);font-weight:800;background:#f8fafc}
.cs-ac-table td{color:#334155}
.cs-ac-role-pill{display:inline-flex;margin:2px 4px 2px 0;padding:4px 7px;border-radius:999px;background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-size:11px;font-weight:800}
.cs-ac-scope{display:inline-flex;padding:4px 7px;border-radius:999px;background:var(--cs-brand-soft);color:var(--cs-brand);font-size:11px;font-weight:800}
.cs-ac-role-card{border:1px solid #e4e9f2;border-radius:12px;overflow:hidden;margin-bottom:13px}
.cs-ac-role-card:last-child{margin-bottom:0}
.cs-ac-role-head{padding:13px 14px;background:#f8fafc;display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
.cs-ac-role-name{font-size:13px;font-weight:800;color:var(--cs-text)}
.cs-ac-role-key{margin-top:3px;color:#94a3b8;font-size:11px}
.cs-ac-role-body{padding:14px}
.cs-ac-permission-groups{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.cs-ac-permission-group{border:1px solid #eef1f7;border-radius:12px;padding:10px}
.cs-ac-permission-group-title{margin-bottom:8px;color:#334155;font-size:12px;font-weight:800;text-transform:capitalize}
.cs-ac-check{display:flex;gap:7px;align-items:flex-start;margin:6px 0;color:#475569;font-size:12px}
.cs-ac-check input{margin-top:2px}
.cs-ac-scope-row{display:grid;grid-template-columns:220px 1fr auto;gap:10px;margin-top:14px;align-items:end;padding-top:14px;border-top:1px solid #eef1f7}
.cs-ac-team-grid{display:flex;flex-wrap:wrap;gap:8px;padding:9px;border:1px solid #eef1f7;border-radius:10px;min-height:38px}
.cs-ac-team-choice{display:inline-flex;gap:5px;align-items:center;font-size:11px;color:#475569}
.cs-ac-bootstrap{padding:15px;border:1px solid #fed7aa;border-radius:12px;background:#fffaf5}
.cs-ac-bootstrap strong{display:block;color:#9a3412;font-size:13px}
.cs-ac-bootstrap p{margin:5px 0 10px;color:#9a3412;font-size:12px;line-height:1.5}
.cs-ac-template-note{padding:11px;border:1px solid #dfe5ee;border-radius:12px;background:#f8fafc;color:var(--cs-text-muted);font-size:12px;line-height:1.55}
.cs-ac-role-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.cs-ac-inline-form{display:flex;gap:8px;align-items:end;flex-wrap:wrap}
.cs-ac-inline-form .cs-ac-field{min-width:220px;flex:1}
.cs-ac-people-tools{display:grid;grid-template-columns:minmax(260px,2fr) repeat(4,minmax(140px,1fr)) auto;gap:8px;align-items:end;margin-bottom:12px;padding:12px;border:1px solid #eef1f7;border-radius:12px;background:#f8fafc}
.cs-ac-people-tools .cs-ac-field{min-width:0}
.cs-ac-people-meta{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin:10px 0;color:var(--cs-text-muted);font-size:12px}
.cs-ac-pagination{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
.cs-ac-page-link{display:inline-flex;min-width:30px;height:30px;align-items:center;justify-content:center;padding:0 9px;border:1px solid #d3dbe8;border-radius:10px;background:var(--cs-surface);color:#334155;text-decoration:none;font-size:12px;font-weight:800}
.cs-ac-page-link.active{background:var(--cs-brand);border-color:var(--cs-brand);color:#fff}
.cs-ac-page-link.disabled{opacity:.45;pointer-events:none}
.cs-ac-empty{padding:24px;text-align:center;color:#94a3b8;font-size:12.5px}
.cs-ac-access{display:inline-flex;padding:4px 7px;border-radius:999px;font-size:11px;font-weight:800}
.cs-ac-access.not-granted{background:#fff7ed;color:#c2410c}
.cs-ac-access.active{background:#ecfdf3;color:#15803d}
.cs-ac-access.inactive{background:#f1f5f9;color:var(--cs-text-muted)}
.cs-ac-access.provisioned{background:#eff6ff;color:#1d4ed8}
.cs-ac-grant-form{display:grid;grid-template-columns:minmax(140px,1fr) minmax(120px,1fr) auto auto;gap:6px;align-items:end}
.cs-ac-grant-form .cs-ac-field label{margin-bottom:4px}
.cs-ac-muted{color:#94a3b8;font-size:11px}
.cs-ac-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.cs-ac-nav-card{display:flex;align-items:center;gap:12px;min-height:84px;padding:14px 16px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);text-decoration:none}
.cs-ac-nav-card strong{display:block;font-size:14px;font-weight:750}
.cs-ac-nav-card span{display:block;margin-top:3px;color:var(--cs-text-muted);font-size:12px;line-height:1.45}
.cs-ac-nav-card.active{border-color:var(--cs-brand);background:var(--cs-brand-soft);box-shadow:inset 0 0 0 1px var(--cs-brand)}
.cs-ac-nav-icon{width:42px;height:42px;display:grid;place-items:center;flex:0 0 42px;border-radius:8px;background:color-mix(in srgb,var(--cs-brand) 12%,var(--cs-surface));color:var(--cs-brand)}
.cs-ac-nav-icon svg{width:20px;height:20px;display:block}
.cs-ac-avatar{width:32px;height:32px;display:inline-grid;place-items:center;border-radius:8px;background:var(--cs-brand-soft);color:var(--cs-brand-strong);font-size:11px;font-weight:750;flex:0 0 32px}
.cs-ac-person{display:flex;align-items:center;gap:10px}
.cs-ac-matrix{width:100%;border-collapse:collapse;min-width:640px}
.cs-ac-matrix th,.cs-ac-matrix td{padding:10px 12px;border-bottom:1px solid var(--cs-border);text-align:left;vertical-align:top}
.cs-ac-matrix thead th{color:var(--cs-text-muted);font-size:12px;font-weight:750;background:var(--cs-surface-2)}
.cs-ac-matrix tbody th{width:190px;color:var(--cs-text);font-size:13px;font-weight:750}
.cs-ac-matrix-perms{display:flex;flex-wrap:wrap;gap:8px}
.cs-ac-matrix-check{display:flex;align-items:flex-start;gap:8px;min-width:180px;max-width:260px;margin:0;padding:6px 8px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);font-size:12px}
.cs-ac-matrix-check input{width:16px;height:16px;margin-top:2px;flex:0 0 16px}
.cs-ac-matrix-check small{display:block;margin-top:2px;color:var(--cs-text-muted);font-size:11px}
.cs-ac-matrix-check.is-readonly{opacity:.85}
.cs-ac-role-picker{display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:14px}
.cs-ac-role-picker .cs-ac-field{min-width:240px;flex:1}
.cs-ac-savebar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}
.cs-ac-modal{position:fixed;inset:0;z-index:40;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.45)}
.cs-ac-modal.open{display:flex}
.cs-ac-modal-card{width:min(640px,100%);max-height:calc(100vh - 32px);overflow:auto;padding:16px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);box-shadow:var(--cs-shadow-sm)}
html[data-cs-theme="dark"] .cs-ac-hero,
html[data-cs-theme="dark"] .cs-ac-card,
html[data-cs-theme="dark"] .cs-ac-field select,
html[data-cs-theme="dark"] .cs-ac-field input,
html[data-cs-theme="dark"] .cs-ac-field textarea,
html[data-cs-theme="dark"] .cs-ac-button.secondary,
html[data-cs-theme="dark"] .cs-ac-button.danger,
html[data-cs-theme="dark"] .cs-ac-page-link,
html[data-cs-theme="dark"] .cs-ac-role-card,
html[data-cs-theme="dark"] .cs-ac-permission-group{background:var(--cs-surface);color:var(--cs-text);border-color:var(--cs-border)}
html[data-cs-theme="dark"] .cs-ac-table th,
html[data-cs-theme="dark"] .cs-ac-role-head,
html[data-cs-theme="dark"] .cs-ac-people-tools,
html[data-cs-theme="dark"] .cs-ac-template-note{background:var(--cs-surface-2);color:var(--cs-text-muted);border-color:var(--cs-border)}
html[data-cs-theme="dark"] .cs-ac-table td,
html[data-cs-theme="dark"] .cs-ac-table th,
html[data-cs-theme="dark"] .cs-ac-card-head,
html[data-cs-theme="dark"] .cs-ac-role-body{border-color:var(--cs-border)}
html[data-cs-theme="dark"] .cs-ac-table td,
html[data-cs-theme="dark"] .cs-ac-field label,
html[data-cs-theme="dark"] .cs-ac-check{color:var(--cs-text)}
@media(max-width:800px){.cs-ac-nav{grid-template-columns:1fr}}
@media(max-width:1100px){.cs-ac-people-tools{grid-template-columns:1fr 1fr 1fr}}
@media(max-width:900px){.cs-ac-people-tools{grid-template-columns:1fr}.cs-ac-grid,.cs-ac-permission-groups{grid-template-columns:1fr}.cs-ac-form-row,.cs-ac-scope-row{grid-template-columns:1fr}.cs-ac-hero{flex-direction:column}}
</style>

<div class="cs-ac-page">

    <?php if (!empty($customerSupportSuccess)): ?>
        <div class="cs-ac-alert success"><?= esc($customerSupportSuccess) ?></div>
    <?php endif; ?>

    <?php if (!empty($customerSupportError)): ?>
        <div class="cs-ac-alert error"><?= esc($customerSupportError) ?></div>
    <?php endif; ?>


    <section class="cs-ac-hero">

        <div>
            <h1 class="cs-ac-title">
                Access Control
            </h1>

            <p class="cs-ac-subtitle">
                Manage E-Factor employees, support roles and permissions.
            </p>
        </div>

        <span class="cs-ac-badge <?= !empty($authorization['compatibility_mode']) ? 'warn' : '' ?>">
            <?= !empty($authorization['compatibility_mode'])
                ? 'Bootstrap Mode'
                : 'RBAC Enforced'
            ?>
        </span>

    </section>

    <nav class="cs-ac-nav" aria-label="Access Control sections">
        <a class="cs-ac-nav-card <?= $accessSection === 'support-users' ? 'active' : '' ?>" href="<?= esc($supportUsersUrl, 'attr') ?>">
            <span class="cs-ac-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            <span><strong>Support Users</strong><span>Manage E-Factor employees, role assignments and access.</span></span>
        </a>
        <a class="cs-ac-nav-card <?= $accessSection === 'role-matrix' ? 'active' : '' ?>" href="<?= esc($roleMatrixUrl . ($selectedRoleId > 0 ? '?role_id=' . $selectedRoleId : ''), 'attr') ?>">
            <span class="cs-ac-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></span>
            <span><strong>Role Matrix</strong><span>Manage role permissions and ticket access scopes.</span></span>
        </a>
    </nav>


    <?php if (!empty($authorization['compatibility_mode'])): ?>

        <section class="cs-ac-card">

            <div class="cs-ac-card-body">

                <div class="cs-ac-bootstrap">

                    <strong>
                        One-time authorization bootstrap required
                    </strong>

                    <p>
                        No active internal application-role assignment exists. Bootstrap the currently logged-in
                        E-Factor user as Owner. After this succeeds, strict RBAC enforcement becomes active
                        for this internal support workspace.
                    </p>

                    <form
                        method="post"
                        action="<?= esc(
                            site_url(
                                'customer-support/access-control/bootstrap-owner'
                            ),
                            'attr'
                        ) ?>"
                    >
                        <?= csrf_field() ?>

                        <button
                            type="submit"
                            class="cs-ac-button"
                        >
                            Bootstrap Current User as Owner
                        </button>
                    </form>

                </div>

            </div>

        </section>

    <?php endif; ?>

    <?php if ($accessSection === 'support-users'): ?>

    <section class="cs-ac-card" id="efactor-employees">

        <div class="cs-ac-card-head">
            <div>
                <h2 class="cs-ac-card-title">Support Users</h2>
                <div class="cs-ac-card-sub">
                    Manage Customer Support access for existing E-Factor employees.
                </div>
            </div>
            <button type="button" class="cs-ac-button" id="csAcOpenAddUser">+ Add Support User</button>
        </div>

        <div class="cs-ac-card-body">

            <form
                method="get"
                action="<?= esc($supportUsersUrl, 'attr') ?>"
                class="cs-ac-people-tools"
            >
                <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">

                <div class="cs-ac-field">
                    <label>Search Employees</label>
                    <input
                        type="search"
                        name="emp_q"
                        value="<?= esc($empQuery, 'attr') ?>"
                        placeholder="Name, email or E-Factor user ID..."
                    >
                </div>

                <div class="cs-ac-field">
                    <label>CS Access</label>
                    <select name="emp_access">
                        <option value="all" <?= $empAccess === 'all' ? 'selected' : '' ?>>All</option>
                        <option value="not_granted" <?= $empAccess === 'not_granted' ? 'selected' : '' ?>>Not Granted</option>
                        <option value="active" <?= $empAccess === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="provisioned" <?= $empAccess === 'provisioned' ? 'selected' : '' ?>>Provisioned</option>
                        <option value="inactive" <?= $empAccess === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Application Role</label>
                    <select name="emp_role_id">
                        <option value="0">All roles</option>
                        <?php foreach ($roles as $filterRole): ?>
                            <option value="<?= (int) $filterRole['id'] ?>" <?= $empRoleId === (int) $filterRole['id'] ? 'selected' : '' ?>>
                                <?= esc($filterRole['role_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Team</label>
                    <select name="emp_team_id">
                        <option value="0">All teams</option>
                        <?php foreach ($teams as $filterTeam): ?>
                            <option value="<?= (int) $filterTeam['id'] ?>" <?= $empTeamId === (int) $filterTeam['id'] ? 'selected' : '' ?>>
                                <?= esc($filterTeam['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Per page</label>
                    <select name="emp_per_page">
                        <?php foreach (array(10, 25, 50, 100) as $size): ?>
                            <option value="<?= (int) $size ?>" <?= $empPerPage === (int) $size ? 'selected' : '' ?>><?= (int) $size ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="cs-ac-button">Filter</button>
            </form>

            <div class="cs-ac-people-meta">
                <div>
                    Showing <?= (int) $empFrom ?>–<?= (int) $empTo ?> of <?= (int) $empTotal ?> eligible E-Factor employees
                </div>
                <div class="cs-ac-pagination">
                    <a class="cs-ac-page-link <?= $empPage <= 1 ? 'disabled' : '' ?>" href="<?= esc($empPageUrl($empPage - 1), 'attr') ?>">Prev</a>
                    <span class="cs-ac-page-link active"><?= (int) $empPage ?> / <?= (int) $empTotalPages ?></span>
                    <a class="cs-ac-page-link <?= $empPage >= $empTotalPages ? 'disabled' : '' ?>" href="<?= esc($empPageUrl($empPage + 1), 'attr') ?>">Next</a>
                </div>
            </div>

            <div class="cs-ac-table-wrap">
                <table class="cs-ac-table" data-cs-module="access" data-cs-server-page="1">
                    <thead>
                        <tr>
                            <th data-cs-col="employee">Employee</th>
                            <th data-cs-col="account">E-Factor Account</th>
                            <th data-cs-col="role">Support Role</th>
                            <th data-cs-col="team">Support Team</th>
                            <th data-cs-col="access">Status</th>
                            <th data-cs-col="active">Last Active</th>
                            <th data-cs-lock="1">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csAcEmployeeRows">
                    <?php if ($csAcJson !== ''): ?>
                        <tr><td colspan="7" class="cs-ac-empty">Loading employees...</td></tr>
                    <?php elseif (empty($employees)): ?>
                        <tr>
                            <td colspan="7" class="cs-ac-empty">No E-Factor employees matched the current search and filters.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($employees as $employee): ?>
                        <?php
                        $csAccess = isset($employee['cs_access']) && is_array($employee['cs_access'])
                            ? $employee['cs_access']
                            : array('status' => 'NOT_GRANTED', 'label' => 'Not Granted', 'role_name' => '', 'team_name' => '', 'person_id' => 0);
                        $accessClass = strtolower(str_replace('_', '-', $csAccess['status']));
                        $initials = '';
                        $parts = preg_split('/\s+/', trim((string) $employee['display_name']));
                        if (is_array($parts)) {
                            foreach ($parts as $part) {
                                if ($part !== '') {
                                    $initials .= strtoupper(substr($part, 0, 1));
                                }
                                if (strlen($initials) >= 2) {
                                    break;
                                }
                            }
                        }
                        if ($initials === '') {
                            $initials = 'EF';
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="cs-ac-person">
                                    <span class="cs-ac-avatar"><?= esc($initials) ?></span>
                                    <span>
                                        <strong><?= esc($employee['display_name']) ?></strong><br>
                                        <span class="cs-ac-muted"><?= esc($employee['designation_name'] !== '' ? $employee['designation_name'] : 'No designation') ?></span>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <?= esc($employee['work_email']) ?><br>
                                <span class="cs-ac-muted">ID <?= esc($employee['factor_user_id']) ?> · <?= esc($employee['account_status']) ?></span>
                                <?php if (!empty($employee['login_disabled'])): ?>
                                    <div class="cs-ac-muted">Login disabled</div>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($csAccess['role_name'] !== '' ? $csAccess['role_name'] : 'Not Assigned') ?></td>
                            <td><?= esc($csAccess['team_name'] !== '' ? $csAccess['team_name'] : 'None') ?></td>
                            <td>
                                <span class="cs-ac-access <?= esc($accessClass, 'attr') ?>"><?= esc($csAccess['label']) ?></span>
                            </td>
                            <td><span class="cs-ac-muted">Not available</span></td>
                            <td>
                                <?php if ($csAccess['status'] === 'NOT_GRANTED' || $csAccess['status'] === 'INACTIVE'): ?>
                                    <form
                                        method="post"
                                        action="<?= esc(site_url('customer-support/access-control/grant-access'), 'attr') ?>"
                                        class="cs-ac-grant-form"
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="factor_user_id" value="<?= esc($employee['factor_user_id'], 'attr') ?>">
                                        <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                                        <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                                        <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                                        <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                                        <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                                        <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">
                                        <input type="hidden" name="emp_q" value="<?= esc($empQuery, 'attr') ?>">
                                        <input type="hidden" name="emp_access" value="<?= esc($empAccess, 'attr') ?>">
                                        <input type="hidden" name="emp_role_id" value="<?= (int) $empRoleId ?>">
                                        <input type="hidden" name="emp_team_id" value="<?= (int) $empTeamId ?>">
                                        <input type="hidden" name="emp_page" value="<?= (int) $empPage ?>">
                                        <input type="hidden" name="emp_per_page" value="<?= (int) $empPerPage ?>">

                                        <div class="cs-ac-field">
                                            <label>Application Role</label>
                                            <select name="role_id" required <?= !$canManageRoles ? 'disabled' : '' ?>>
                                                <option value="">Select role</option>
                                                <?php foreach ($roles as $grantRole): ?>
                                                    <?php if (isset($grantRole['role_key']) && strtolower((string) $grantRole['role_key']) === 'customer') { continue; } ?>
                                                    <option value="<?= (int) $grantRole['id'] ?>"><?= esc($grantRole['role_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="cs-ac-field">
                                            <label>Team (optional)</label>
                                            <select name="team_id" <?= !$canManageRoles ? 'disabled' : '' ?>>
                                                <option value="0">No team</option>
                                                <?php foreach ($teams as $grantTeam): ?>
                                                    <option value="<?= (int) $grantTeam['id'] ?>"><?= esc($grantTeam['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <label class="cs-ac-check" style="margin:0;">
                                            <input type="checkbox" name="assignment_enabled" value="1" <?= !$canManageRoles ? 'disabled' : '' ?>>
                                            Assignment enabled
                                        </label>
                                        <button type="submit" class="cs-ac-button small" <?= !$canManageRoles ? 'disabled' : '' ?>>
                                            Grant Access
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a class="cs-ac-button secondary small" href="#person-<?= (int) $csAccess['person_id'] ?>">Manage Access</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <?php endif; ?>

    <?php if ($accessSection === 'role-matrix'): ?>

        <section class="cs-ac-card">

            <div class="cs-ac-card-head">

                <div>
                    <h2 class="cs-ac-card-title">
                        Create Internal Support Role
                    </h2>

                    <div class="cs-ac-card-sub">
                        Create an internal E-Factor Customer Support application role. Permissions and ticket scope are configured separately.
                    </div>
                </div>

            </div>

            <div class="cs-ac-card-body">

                <form
                    method="post"
                    action="<?= esc(
                        site_url(
                            'customer-support/access-control/roles/create'
                        ),
                        'attr'
                    ) ?>"
                    class="cs-ac-form-column"
                >

                    <?= csrf_field() ?>

                    <div class="cs-ac-field">
                        <label>Role Name</label>
                        <input
                            type="text"
                            name="role_name"
                            maxlength="255"
                            placeholder="Example: L2 Finance Support"
                            required
                            <?= !$canManageRoles ? 'disabled' : '' ?>
                        >
                    </div>

                    <div class="cs-ac-field">
                        <label>Description</label>
                        <textarea
                            name="description"
                            placeholder="Describe this role."
                            <?= !$canManageRoles ? 'disabled' : '' ?>
                        ></textarea>
                    </div>

                    <div>
                        <button
                            type="submit"
                            class="cs-ac-button"
                            <?= !$canManageRoles ? 'disabled' : '' ?>
                        >
                            Create Internal Role
                        </button>
                    </div>

                </form>

            </div>

        </section>

    <?php endif; ?>

    <?php if ($accessSection === 'support-users'): ?>

        <section class="cs-ac-card">

            <div class="cs-ac-card-head">

                <div>
                    <h2 class="cs-ac-card-title">
                        Assign Application Role
                    </h2>

                    <div class="cs-ac-card-sub">
                        Assign an application-access role to an internal E-Factor Customer Support person. This is different from the person's team function.
                        Customer Portal roles are intentionally excluded from this list.
                    </div>
                </div>

            </div>

            <div class="cs-ac-card-body">

                <form
                    method="post"
                    action="<?= esc(
                        site_url(
                            'customer-support/access-control/assign-role'
                        ),
                        'attr'
                    ) ?>"
                    class="cs-ac-form-row"
                >

                    <?= csrf_field() ?>

                    <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                    <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                    <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                    <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                    <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                    <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">

                    <div class="cs-ac-field">

                        <label>Person</label>

                        <select
                            name="person_id"
                            required
                            <?= !$canManageRoles ? 'disabled' : '' ?>
                        >

                            <option value="">
                                Select person
                            </option>

                            <?php foreach ($people as $person): ?>

                                <option value="<?= (int) $person['id'] ?>">
                                    <?= esc($person['display_name']) ?>
                                    <?= !empty($person['work_email'])
                                        ? ' · ' . esc($person['work_email'])
                                        : ''
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="cs-ac-field">

                        <label>Application Role</label>

                        <select
                            name="role_id"
                            required
                            <?= !$canManageRoles ? 'disabled' : '' ?>
                        >

                            <option value="">
                                Select role
                            </option>

                            <?php foreach ($roles as $role): ?>

                                <?php
                                $roleBrand =
                                    isset($role['brand_id'])
                                    && $role['brand_id'] !== null
                                    && $role['brand_id'] !== ''
                                        ? (int) $role['brand_id']
                                        : null;
                                ?>

                                <option value="<?= (int) $role['id'] ?>">
                                    <?= esc($role['role_name']) ?>
                                    <?= $roleBrand === null
                                        ? ' · System'
                                        : ' · Custom'
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <button
                        type="submit"
                        class="cs-ac-button"
                        <?= !$canManageRoles ? 'disabled' : '' ?>
                    >
                        Assign
                    </button>

                </form>

            </div>

        </section>

    <section class="cs-ac-card" id="people-role-assignments">

        <div class="cs-ac-card-head">

            <div>
                    <h2 class="cs-ac-card-title">
                    Assigned Support Access
                </h2>

                <div class="cs-ac-card-sub">
                    People already projected into Customer Support. Application Role controls module access and permissions. Team Function controls the person's function inside a team.
                </div>
            </div>

        </div>


        <div class="cs-ac-card-body">

            <form
                method="get"
                action="<?= esc($supportUsersUrl, 'attr') ?>"
                class="cs-ac-people-tools"
            >
                <input type="hidden" name="emp_q" value="<?= esc($empQuery, 'attr') ?>">
                <input type="hidden" name="emp_access" value="<?= esc($empAccess, 'attr') ?>">
                <input type="hidden" name="emp_role_id" value="<?= (int) $empRoleId ?>">
                <input type="hidden" name="emp_team_id" value="<?= (int) $empTeamId ?>">
                <input type="hidden" name="emp_page" value="<?= (int) $empPage ?>">
                <input type="hidden" name="emp_per_page" value="<?= (int) $empPerPage ?>">

                <div class="cs-ac-field">
                    <label>Search people</label>
                    <input
                        type="search"
                        name="people_q"
                        value="<?= esc($peopleQuery, 'attr') ?>"
                        placeholder="Name, email, Factor ID, ERP ID, employee code, role or team..."
                    >
                </div>

                <div class="cs-ac-field">
                    <label>Application Role</label>
                    <select name="people_role_id">
                        <option value="0">All roles</option>
                        <?php foreach ($roles as $filterRole): ?>
                            <option
                                value="<?= (int) $filterRole['id'] ?>"
                                <?= $peopleRoleId === (int) $filterRole['id'] ? 'selected' : '' ?>
                            >
                                <?= esc($filterRole['role_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Team</label>
                    <select name="people_team_id">
                        <option value="0">All teams</option>
                        <?php foreach ($teams as $filterTeam): ?>
                            <option
                                value="<?= (int) $filterTeam['id'] ?>"
                                <?= $peopleTeamId === (int) $filterTeam['id'] ? 'selected' : '' ?>
                            >
                                <?= esc($filterTeam['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Role Status</label>
                    <select name="people_role_state">
                        <option value="all" <?= $peopleRoleState === 'all' ? 'selected' : '' ?>>All people</option>
                        <option value="with_role" <?= $peopleRoleState === 'with_role' ? 'selected' : '' ?>>With application role</option>
                        <option value="without_role" <?= $peopleRoleState === 'without_role' ? 'selected' : '' ?>>Without application role</option>
                    </select>
                </div>

                <div class="cs-ac-field">
                    <label>Show</label>
                    <select name="people_per_page">
                        <?php foreach (array(10, 25, 50, 100) as $pageSize): ?>
                            <option value="<?= (int) $pageSize ?>" <?= $peoplePerPage === $pageSize ? 'selected' : '' ?>>
                                <?= (int) $pageSize ?> per page
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex;gap:7px;align-items:end;">
                    <button type="submit" class="cs-ac-button">Search</button>
                    <a
                        href="<?= esc($supportUsersUrl . '#people-role-assignments', 'attr') ?>"
                        class="cs-ac-button secondary"
                        style="display:inline-flex;align-items:center;text-decoration:none;"
                    >Reset</a>
                </div>

            </form>

            <div class="cs-ac-people-meta">
                <span>
                    Showing <strong><?= (int) $peopleFrom ?></strong>–<strong><?= (int) $peopleTo ?></strong>
                    of <strong><?= (int) $peopleTotal ?></strong> matching people.
                </span>
                <span>
                    The Assign Application Role person dropdown above uses this current result page.
                </span>
            </div>

            <div class="cs-ac-table-wrap">

            <table class="cs-ac-table">

                <thead>
                    <tr>
                        <th>Person</th>
                        <th>Identity</th>
                        <th>Application Roles</th>
                        <th>Selected Team Grants</th>
                    </tr>
                </thead>

                <tbody id="csAcPeopleRows">

                <?php if ($csAcJson !== ''): ?>
                    <tr><td colspan="4" class="cs-ac-empty">Loading people...</td></tr>
                <?php elseif (empty($people)): ?>
                    <tr>
                        <td colspan="4" class="cs-ac-empty">
                            No people matched the current search and filters.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($people as $person): ?>

                    <?php

                    $personId =
                        (int) $person['id'];

                    $assigned =
                        isset($userRoleMap[$personId])
                            ? $userRoleMap[$personId]
                            : array();

                    $grantedTeamIds =
                        isset($userTeamGrantMap[$personId])
                            ? $userTeamGrantMap[$personId]
                            : array();

                    ?>

                    <tr id="person-<?= (int) $personId ?>">

                        <td>

                            <strong>
                                <?= esc($person['display_name']) ?>
                            </strong>

                            <br>

                            <span style="color:#94a3b8;">
                                <?= esc(
                                    isset($person['designation_name'])
                                        ? $person['designation_name']
                                        : ''
                                ) ?>
                            </span>

                        </td>

                        <td>
                            Factor:
                            <?= esc(
                                isset($person['factor_user_id'])
                                    ? $person['factor_user_id']
                                    : '-'
                            ) ?>
                            <br>
                            ERP:
                            <?= esc(
                                isset($person['erp_user_id'])
                                    ? $person['erp_user_id']
                                    : '-'
                            ) ?>
                        </td>

                        <td>

                            <?php if (empty($assigned)): ?>

                                <span style="color:#94a3b8;">
                                    No application role
                                </span>

                            <?php else: ?>

                                <?php foreach ($assigned as $assignment): ?>

                                    <span class="cs-ac-role-pill">
                                        <?= esc($assignment['role_name']) ?>
                                    </span>

                                    <?php if ($canManageRoles): ?>

                                        <form
                                            method="post"
                                            action="<?= esc(
                                                site_url(
                                                    'customer-support/access-control/user-role/'
                                                    . (int) $assignment['id']
                                                    . '/remove'
                                                ),
                                                'attr'
                                            ) ?>"
                                            style="display:inline;"
                                        >

                                            <?= csrf_field() ?>

                                            <input type="hidden" name="person_id" value="<?= (int) $personId ?>">
                                            <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                                            <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                                            <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                                            <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                                            <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                                            <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">

                                            <button
                                                type="submit"
                                                class="cs-ac-button danger small"
                                            >
                                                Remove
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </td>

                        <td>

                            <form
                                method="post"
                                action="<?= esc(
                                    site_url(
                                        'customer-support/access-control/person/'
                                        . $personId
                                        . '/selected-teams'
                                    ),
                                    'attr'
                                ) ?>"
                            >

                                <?= csrf_field() ?>

                                <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                                <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                                <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                                <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                                <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                                <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">

                                <div class="cs-ac-team-grid">

                                    <?php foreach ($teams as $team): ?>

                                        <?php
                                        $teamId =
                                            (int) $team['id'];
                                        ?>

                                        <label class="cs-ac-team-choice">

                                            <input
                                                type="checkbox"
                                                name="team_ids[]"
                                                value="<?= $teamId ?>"
                                                <?= in_array(
                                                    $teamId,
                                                    $grantedTeamIds,
                                                    true
                                                )
                                                    ? 'checked'
                                                    : ''
                                                ?>
                                                <?= !$canManageRoles ? 'disabled' : '' ?>
                                            >

                                            <?= esc($team['name']) ?>

                                        </label>

                                    <?php endforeach; ?>

                                </div>

                                <?php if ($canManageRoles): ?>

                                    <button
                                        type="submit"
                                        class="cs-ac-button secondary small"
                                        style="margin-top:7px;"
                                    >
                                        Save Grants
                                    </button>

                                <?php endif; ?>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

            </div>

            <?php if ($peopleTotalPages > 1): ?>
                <div class="cs-ac-people-meta" style="margin-bottom:0;">
                    <span>
                        Page <strong><?= (int) $peoplePage ?></strong> of <strong><?= (int) $peopleTotalPages ?></strong>
                    </span>

                    <nav class="cs-ac-pagination" aria-label="People pagination">
                        <a
                            class="cs-ac-page-link <?= $peoplePage <= 1 ? 'disabled' : '' ?>"
                            href="<?= esc($peoplePageUrl(max(1, $peoplePage - 1)), 'attr') ?>"
                        >Previous</a>

                        <?php
                        $pageStart = max(1, $peoplePage - 2);
                        $pageEnd = min($peopleTotalPages, $peoplePage + 2);
                        ?>

                        <?php if ($pageStart > 1): ?>
                            <a class="cs-ac-page-link" href="<?= esc($peoplePageUrl(1), 'attr') ?>">1</a>
                            <?php if ($pageStart > 2): ?>
                                <span style="color:#94a3b8;">…</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($pageNumber = $pageStart; $pageNumber <= $pageEnd; $pageNumber++): ?>
                            <a
                                class="cs-ac-page-link <?= $pageNumber === $peoplePage ? 'active' : '' ?>"
                                href="<?= esc($peoplePageUrl($pageNumber), 'attr') ?>"
                            ><?= (int) $pageNumber ?></a>
                        <?php endfor; ?>

                        <?php if ($pageEnd < $peopleTotalPages): ?>
                            <?php if ($pageEnd < $peopleTotalPages - 1): ?>
                                <span style="color:#94a3b8;">…</span>
                            <?php endif; ?>
                            <a class="cs-ac-page-link" href="<?= esc($peoplePageUrl($peopleTotalPages), 'attr') ?>"><?= (int) $peopleTotalPages ?></a>
                        <?php endif; ?>

                        <a
                            class="cs-ac-page-link <?= $peoplePage >= $peopleTotalPages ? 'disabled' : '' ?>"
                            href="<?= esc($peoplePageUrl(min($peopleTotalPages, $peoplePage + 1)), 'attr') ?>"
                        >Next</a>
                    </nav>
                </div>
            <?php endif; ?>

        </div>

    </section>

    <div class="cs-ac-modal" id="csAcAddUserModal" aria-hidden="true">
        <div class="cs-ac-modal-card" role="dialog" aria-labelledby="csAcAddUserTitle">
            <h2 id="csAcAddUserTitle" class="cs-ac-card-title">Add Support User</h2>
            <p class="cs-ac-card-sub">Grant Customer Support access to an existing E-Factor employee. This does not create an E-Factor account.</p>
            <form method="post" action="<?= esc(site_url('customer-support/access-control/grant-access'), 'attr') ?>" class="cs-ac-form-column" style="margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="people_q" value="<?= esc($peopleQuery, 'attr') ?>">
                <input type="hidden" name="people_role_id" value="<?= (int) $peopleRoleId ?>">
                <input type="hidden" name="people_team_id" value="<?= (int) $peopleTeamId ?>">
                <input type="hidden" name="people_role_state" value="<?= esc($peopleRoleState, 'attr') ?>">
                <input type="hidden" name="people_page" value="<?= (int) $peoplePage ?>">
                <input type="hidden" name="people_per_page" value="<?= (int) $peoplePerPage ?>">
                <input type="hidden" name="emp_q" value="<?= esc($empQuery, 'attr') ?>">
                <input type="hidden" name="emp_access" value="<?= esc($empAccess, 'attr') ?>">
                <input type="hidden" name="emp_role_id" value="<?= (int) $empRoleId ?>">
                <input type="hidden" name="emp_team_id" value="<?= (int) $empTeamId ?>">
                <input type="hidden" name="emp_page" value="<?= (int) $empPage ?>">
                <input type="hidden" name="emp_per_page" value="<?= (int) $empPerPage ?>">
                <div class="cs-ac-field">
                    <label>Employee</label>
                    <select name="factor_user_id" required <?= !$canManageRoles ? 'disabled' : '' ?>>
                        <option value="">Select an employee from this result set</option>
                        <?php foreach ($employees as $modalEmployee): ?>
                            <?php
                            $modalAccess = isset($modalEmployee['cs_access']['status']) ? (string) $modalEmployee['cs_access']['status'] : 'NOT_GRANTED';
                            if ($modalAccess !== 'NOT_GRANTED' && $modalAccess !== 'INACTIVE') {
                                continue;
                            }
                            ?>
                            <option value="<?= esc($modalEmployee['factor_user_id'], 'attr') ?>">
                                <?= esc($modalEmployee['display_name']) ?> · <?= esc($modalEmployee['work_email']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="cs-ac-muted">Use Search Employees to load a different person. Only employees without active support access are listed.</div>
                </div>
                <div class="cs-ac-field">
                    <label>Support Role</label>
                    <select name="role_id" required <?= !$canManageRoles ? 'disabled' : '' ?>>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $grantRole): ?>
                            <?php if (isset($grantRole['role_key']) && strtolower((string) $grantRole['role_key']) === 'customer') { continue; } ?>
                            <option value="<?= (int) $grantRole['id'] ?>"><?= esc($grantRole['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cs-ac-field">
                    <label>Support Team</label>
                    <select name="team_id" <?= !$canManageRoles ? 'disabled' : '' ?>>
                        <option value="0">No team</option>
                        <?php foreach ($teams as $grantTeam): ?>
                            <option value="<?= (int) $grantTeam['id'] ?>"><?= esc($grantTeam['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="cs-ac-check">
                    <input type="checkbox" name="assignment_enabled" value="1" <?= !$canManageRoles ? 'disabled' : '' ?>>
                    Enable team assignment
                </label>
                <div class="cs-ac-savebar">
                    <button type="submit" class="cs-ac-button" <?= !$canManageRoles ? 'disabled' : '' ?>>Save assignment</button>
                    <button type="button" class="cs-ac-button secondary" id="csAcCloseAddUser">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <?php endif; ?>

    <?php if ($accessSection === 'role-matrix'): ?>

    <section class="cs-ac-card" id="role-matrix">

        <div class="cs-ac-card-head">

            <div>
                <h2 class="cs-ac-card-title">
                    Role Matrix
                </h2>

                <div class="cs-ac-card-sub">
                    Configure what each support role can access and manage.
                </div>
            </div>

        </div>


        <div class="cs-ac-card-body">

            <form method="get" action="<?= esc($roleMatrixUrl, 'attr') ?>" class="cs-ac-role-picker" id="csAcRolePicker">
                <div class="cs-ac-field">
                    <label for="csAcRoleSelect">Role</label>
                    <select id="csAcRoleSelect" name="role_id">
                        <?php foreach ($roles as $pickerRole): ?>
                            <option value="<?= (int) $pickerRole['id'] ?>" <?= $selectedRoleId === (int) $pickerRole['id'] ? 'selected' : '' ?>>
                                <?= esc($pickerRole['role_name']) ?>
                                <?= !empty($pickerRole['is_system']) ? ' · Protected' : ' · Custom' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <div id="csAcRoleHost"><?php if ($csAcJson !== ''): ?><div class="cs-ac-empty">Loading role...</div><?php endif; ?>
            <?php if ($csAcJson === ''): foreach ($roles as $role): ?>

                <?php if ((int) $role['id'] !== $selectedRoleId) { continue; } ?>

                <?php

                $roleId =
                    (int) $role['id'];

                $roleBrandId =
                    isset($role['brand_id'])
                    && $role['brand_id'] !== null
                    && $role['brand_id'] !== ''
                        ? (int) $role['brand_id']
                        : null;

                $isSystemRole =
                    !empty($role['is_system']);

                $isInternalCustomRole =
                    !$isSystemRole
                    && $roleBrandId === $brandId;

                $currentPermissions =
                    isset($permissionMapByRole[$roleId])
                        ? $permissionMapByRole[$roleId]
                        : array();

                $scopeInfo =
                    isset($scopeMapByRole[$roleId])
                        ? $scopeMapByRole[$roleId]
                        : array(
                            'scope_type' => '',
                            'team_ids' => array()
                        );

                $currentScope =
                    !empty($scopeInfo['scope_type'])
                        ? $scopeInfo['scope_type']
                        : 'ASSIGNED';

                $currentScopeTeams =
                    isset($scopeInfo['team_ids'])
                        ? $scopeInfo['team_ids']
                        : array();

                ?>


                <article
                    class="cs-ac-role-card"
                    id="role-<?= $roleId ?>"
                >


                    <div class="cs-ac-role-head">

                        <div>

                            <div class="cs-ac-role-name">
                                <?= esc($role['role_name']) ?>
                            </div>

                            <div class="cs-ac-role-key">
                                <?= esc($role['role_key']) ?>
                                ·
                                <?= $isSystemRole
                                    ? 'System role · protected'
                                    : 'Custom internal support role'
                                ?>
                            </div>

                        </div>


                        <div style="display:flex;gap:6px;align-items:center;">

                            <span class="cs-ac-badge <?= $isSystemRole ? 'template' : 'custom' ?>">
                                <?= $isSystemRole
                                    ? 'System Role'
                                    : 'Custom Role'
                                ?>
                            </span>

                            <span class="cs-ac-scope">
                                <?= esc($currentScope) ?>
                            </span>

                        </div>

                    </div>


                    <div class="cs-ac-role-body">


                        <?php if ($isSystemRole): ?>

                            <div class="cs-ac-template-note">
                                This is a protected system role. Its permissions cannot be edited here.
                            </div>

                            <?= csAccessPermissionMatrix($permissionGroups, $currentPermissions, false) ?>

                            <div class="cs-ac-template-note" style="margin-top:12px;">
                                Ticket data scope: <strong><?= esc($currentScope) ?></strong>
                                <?php if ($currentScope === 'SELECTED_TEAMS' && !empty($currentScopeTeams)): ?>
                                    · Selected teams: <?= count($currentScopeTeams) ?>
                                <?php endif; ?>
                            </div>


                        <?php else: ?>


                            <?php if ($isInternalCustomRole && $canManageRoles): ?>

                                <form
                                    method="post"
                                    action="<?= esc(
                                        site_url(
                                            'customer-support/access-control/roles/'
                                            . $roleId
                                            . '/update'
                                        ),
                                        'attr'
                                    ) ?>"
                                    class="cs-ac-form-row"
                                    style="grid-template-columns:1fr 1.5fr auto;"
                                >

                                    <?= csrf_field() ?>

                                    <div class="cs-ac-field">
                                        <label>Role Name</label>
                                        <input
                                            type="text"
                                            name="role_name"
                                            maxlength="255"
                                            value="<?= esc(
                                                $role['role_name'],
                                                'attr'
                                            ) ?>"
                                            required
                                        >
                                    </div>

                                    <div class="cs-ac-field">
                                        <label>Description</label>
                                        <input
                                            type="text"
                                            name="description"
                                            value="<?= esc(
                                                isset($role['description'])
                                                    ? $role['description']
                                                    : '',
                                                'attr'
                                            ) ?>"
                                        >
                                    </div>

                                    <button
                                        type="submit"
                                        class="cs-ac-button secondary"
                                    >
                                        Update Role
                                    </button>

                                </form>

                            <?php endif; ?>


                            <form
                                method="post"
                                action="<?= esc(
                                    site_url(
                                        'customer-support/access-control/roles/'
                                        . $roleId
                                        . '/permissions'
                                    ),
                                    'attr'
                                ) ?>"
                                id="csAcPermissionForm"
                            >

                                <?= csrf_field() ?>

                                <?= csAccessPermissionMatrix($permissionGroups, $currentPermissions, $canManagePermissions) ?>

                                <?php if ($canManagePermissions): ?>

                                    <div class="cs-ac-savebar">
                                        <button type="submit" class="cs-ac-button">Save Permissions</button>
                                        <button type="reset" class="cs-ac-button secondary" id="csAcDiscardPermissions">Discard Changes</button>
                                    </div>

                                <?php endif; ?>

                            </form>


                            <form
                                method="post"
                                action="<?= esc(
                                    site_url(
                                        'customer-support/access-control/roles/'
                                        . $roleId
                                        . '/scope'
                                    ),
                                    'attr'
                                ) ?>"
                                class="cs-ac-scope-row"
                            >

                                <?= csrf_field() ?>

                                <div class="cs-ac-field">

                                    <label>
                                        Ticket Data Scope
                                    </label>

                                    <select
                                        name="scope_type"
                                        onchange="toggleSelectedTeams(this)"
                                        <?= !$canManageRoles ? 'disabled' : '' ?>
                                    >

                                        <?php foreach (
                                            array(
                                                'OWN',
                                                'ASSIGNED',
                                                'TEAM',
                                                'SELECTED_TEAMS',
                                                'BRAND'
                                            )
                                            as $scopeOption
                                        ): ?>

                                            <option
                                                value="<?= esc(
                                                    $scopeOption,
                                                    'attr'
                                                ) ?>"
                                                <?= $currentScope === $scopeOption
                                                    ? 'selected'
                                                    : ''
                                                ?>
                                            >
                                                <?= esc($scopeOption) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>


                                <div
                                    class="cs-ac-field js-selected-teams"
                                    style="<?= $currentScope === 'SELECTED_TEAMS'
                                        ? ''
                                        : 'display:none;'
                                    ?>"
                                >

                                    <label>
                                        Selected Teams
                                    </label>

                                    <div class="cs-ac-team-grid">

                                        <?php foreach ($teams as $team): ?>

                                            <?php
                                            $teamId =
                                                (int) $team['id'];
                                            ?>

                                            <label class="cs-ac-team-choice">

                                                <input
                                                    type="checkbox"
                                                    name="team_ids[]"
                                                    value="<?= $teamId ?>"
                                                    <?= in_array(
                                                        $teamId,
                                                        $currentScopeTeams,
                                                        true
                                                    )
                                                        ? 'checked'
                                                        : ''
                                                    ?>
                                                    <?= !$canManageRoles
                                                        ? 'disabled'
                                                        : ''
                                                    ?>
                                                >

                                                <?= esc($team['name']) ?>

                                            </label>

                                        <?php endforeach; ?>

                                    </div>

                                </div>


                                <?php if ($canManageRoles): ?>

                                    <button
                                        type="submit"
                                        class="cs-ac-button secondary"
                                    >
                                        Save Scope
                                    </button>

                                <?php endif; ?>

                            </form>


                            <?php if ($isInternalCustomRole && $canManageRoles): ?>

                                <div class="cs-ac-role-actions">

                                    <form
                                        method="post"
                                        action="<?= esc(
                                            site_url(
                                                'customer-support/access-control/roles/'
                                                . $roleId
                                                . '/delete'
                                            ),
                                            'attr'
                                        ) ?>"
                                        onsubmit="return confirm('Deactivate this custom role? Remove it from all people first.');"
                                    >

                                        <?= csrf_field() ?>

                                        <button
                                            type="submit"
                                            class="cs-ac-button danger"
                                        >
                                            Deactivate Role
                                        </button>

                                    </form>

                                </div>

                            <?php endif; ?>


                        <?php endif; ?>


                    </div>

                </article>

            <?php endforeach; endif; ?></div>


        </div>

    </section>

    <?php endif; ?>

</div>


<script>

var csAcPermissionDirty = false;

function toggleSelectedTeams(select)
{
    if (!select) {
        return;
    }

    var form = select.closest('form');
    if (!form) {
        return;
    }

    var box = form.querySelector('.js-selected-teams');
    if (!box) {
        return;
    }

    box.style.display = select.value === 'SELECTED_TEAMS' ? '' : 'none';
}

(function () {
    var permissionForm = document.getElementById('csAcPermissionForm');
    var roleSelect = document.getElementById('csAcRoleSelect');
    var addButton = document.getElementById('csAcOpenAddUser');
    var addModal = document.getElementById('csAcAddUserModal');
    var closeAdd = document.getElementById('csAcCloseAddUser');

    if (permissionForm) {
        permissionForm.addEventListener('change', function () {
            csAcPermissionDirty = true;
        });
        permissionForm.addEventListener('reset', function () {
            window.setTimeout(function () { csAcPermissionDirty = false; }, 0);
        });
        permissionForm.addEventListener('submit', function () {
            csAcPermissionDirty = false;
        });
    }

    if (roleSelect) {
        roleSelect.setAttribute('data-current', roleSelect.value);
        roleSelect.addEventListener('change', function () {
            if (csAcPermissionDirty && !window.confirm('Discard unsaved permission changes and switch roles?')) {
                roleSelect.value = roleSelect.getAttribute('data-current');
                return;
            }
            csAcPermissionDirty = false;
            roleSelect.form.submit();
        });
    }

    window.addEventListener('beforeunload', function (event) {
        if (!csAcPermissionDirty) {
            return;
        }
        event.preventDefault();
        event.returnValue = '';
    });

    function setModal(open) {
        if (!addModal) {
            return;
        }
        addModal.classList.toggle('open', open);
        addModal.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    if (addButton) {
        addButton.addEventListener('click', function () { setModal(true); });
    }
    if (closeAdd) {
        closeAdd.addEventListener('click', function () { setModal(false); });
    }
    if (addModal) {
        addModal.addEventListener('click', function (event) {
            if (event.target === addModal) {
                setModal(false);
            }
        });
    }
})();

</script>
<?php if ($csAcJson !== ''): ?>
<div id="csAcCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    var params = new URLSearchParams(window.location.search);
    function initials(name) {
        var parts = String(name || '').trim().split(/\s+/);
        var out = '';
        parts.forEach(function (part) { if (part && out.length < 2) out += part.charAt(0).toUpperCase(); });
        return out || 'EF';
    }
    function fail(message) {
        ['csAcEmployeeRows', 'csAcPeopleRows'].forEach(function (id) {
            var body = document.getElementById(id);
            if (body) body.innerHTML = '<tr><td colspan="7">' + text(message) + '</td></tr>';
        });
        var host = document.getElementById('csAcRoleHost');
        if (host) host.textContent = message;
    }
    fetch(<?= json_encode($csAcJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data || !result.body.data.accessControl) {
                fail((result.body && result.body.message) || 'Unable to load access control.');
                return;
            }
            var data = result.body.data.accessControl;
            var roles = data.roles || [];
            var csrf = document.getElementById('csAcCsrf') ? document.getElementById('csAcCsrf').innerHTML : '';
            var canManage = <?= !empty($canManageRoles) ? 'true' : 'false' ?>;
            function roleOptions(selected) {
                return '<option value="">Select role</option>' + roles.filter(function (role) { return String(role.role_key || '').toLowerCase() !== 'customer'; }).map(function (role) {
                    return '<option value="' + (parseInt(role.id, 10) || 0) + '"' + (String(selected || '') === String(role.id) ? ' selected' : '') + '>' + text(role.role_name || '') + '</option>';
                }).join('');
            }
            function teamOptions() {
                return '<option value="">No team</option>' + (data.teams || []).map(function (team) {
                    return '<option value="' + (parseInt(team.id, 10) || 0) + '">' + text(team.name || team.team_name || '') + '</option>';
                }).join('');
            }
            document.querySelectorAll('select[name="role_id"]').forEach(function (select) {
                if (select.id === 'csAcRoleSelect') return;
                var current = select.value;
                select.innerHTML = roleOptions(current);
            });
            document.querySelectorAll('select[name="team_id"]').forEach(function (select) { select.innerHTML = teamOptions(); });
            var employees = data.employees || [];
            var employeeBody = document.getElementById('csAcEmployeeRows');
            if (employeeBody) {
                employeeBody.innerHTML = employees.length ? employees.map(function (employee) {
                    var access = employee.cs_access || {status: 'NOT_GRANTED', label: 'Not Granted', role_name: '', team_name: ''};
                    var grant = (access.status === 'NOT_GRANTED' || access.status === 'INACTIVE') && canManage
                        ? '<form method="post" action="<?= site_url('customer-support/access-control/grant-access') ?>" class="cs-ac-grant-form">' + csrf + '<input type="hidden" name="factor_user_id" value="' + text(employee.factor_user_id || '') + '"><input type="hidden" name="people_q" value="' + text(params.get('people_q') || '') + '"><input type="hidden" name="people_role_id" value="' + text(params.get('people_role_id') || '') + '"><input type="hidden" name="people_team_id" value="' + text(params.get('people_team_id') || '') + '"><input type="hidden" name="people_role_state" value="' + text(params.get('people_role_state') || '') + '"><input type="hidden" name="people_page" value="' + text(params.get('people_page') || '') + '"><input type="hidden" name="people_per_page" value="' + text(params.get('people_per_page') || '') + '"><input type="hidden" name="emp_q" value="' + text(params.get('emp_q') || '') + '"><input type="hidden" name="emp_access" value="' + text(params.get('emp_access') || '') + '"><input type="hidden" name="emp_role_id" value="' + text(params.get('emp_role_id') || '') + '"><input type="hidden" name="emp_team_id" value="' + text(params.get('emp_team_id') || '') + '"><input type="hidden" name="emp_page" value="' + text(params.get('emp_page') || '') + '"><input type="hidden" name="emp_per_page" value="' + text(params.get('emp_per_page') || '') + '"><select name="role_id" required>' + roleOptions('') + '</select><select name="team_id">' + teamOptions() + '</select><button type="submit" class="cs-ac-button small">Grant access</button></form>'
                        : '';
                    return '<tr><td><div class="cs-ac-person"><span class="cs-ac-avatar">' + initials(employee.display_name) + '</span><span><strong>' + text(employee.display_name || '') + '</strong><br><span class="cs-ac-muted">' + text(employee.designation_name || 'No designation') + '</span></span></div></td><td>' + text(employee.work_email || '') + '<br><span class="cs-ac-muted">ID ' + text(employee.factor_user_id || '') + ' | ' + text(employee.account_status || '') + '</span></td><td>' + text(access.role_name || 'Not Assigned') + '</td><td>' + text(access.team_name || 'None') + '</td><td><span class="cs-ac-access ' + text(String(access.status || '').toLowerCase().replace(/_/g, '-')) + '">' + text(access.label || '') + '</span></td><td><span class="cs-ac-muted">Not available</span></td><td>' + grant + '</td></tr>';
                }).join('') : '<tr><td colspan="7" class="cs-ac-empty">No E-Factor employees matched the current search and filters.</td></tr>';
            }
            var people = data.people || [];
            var userRoles = data.user_roles || [];
            var roleByPerson = {};
            userRoles.forEach(function (row) {
                var id = parseInt(row.person_id || row.user_id, 10) || 0;
                if (!roleByPerson[id]) roleByPerson[id] = [];
                roleByPerson[id].push(row);
            });
            var grantsByPerson = {};
            (data.user_scope_grants || []).forEach(function (row) {
                if (String(row.scope_type || '').toUpperCase() !== 'SELECTED_TEAM') return;
                var id = parseInt(row.person_id, 10) || 0;
                var teamId = parseInt(row.scope_reference_id, 10) || 0;
                if (id > 0 && teamId > 0) {
                    if (!grantsByPerson[id]) grantsByPerson[id] = [];
                    grantsByPerson[id].push(teamId);
                }
            });
            var teamName = {};
            (data.teams || []).forEach(function (team) { teamName[parseInt(team.id, 10) || 0] = team.name || team.team_name || ('Team ' + team.id); });
            var peopleBody = document.getElementById('csAcPeopleRows');
            if (peopleBody) {
                peopleBody.innerHTML = people.length ? people.map(function (person) {
                    var id = parseInt(person.id, 10) || 0;
                    var assigned = roleByPerson[id] || [];
                    var rolesHtml = assigned.length ? assigned.map(function (assignment) {
                        var remove = canManage ? '<form method="post" action="<?= site_url('customer-support/access-control/user-role') ?>/' + (parseInt(assignment.id, 10) || 0) + '/remove">' + csrf + '<button class="cs-ac-button small danger" type="submit">Remove</button></form>' : '';
                        return '<span class="cs-ac-role-pill">' + text(assignment.role_name || '') + '</span>' + remove;
                    }).join(' ') : '<span style="color:#94a3b8">No application role</span>';
                    var grantIds = grantsByPerson[id] || [];
                    var grantHtml = grantIds.length ? grantIds.map(function (teamId) { return '<span class="cs-ac-scope">' + text(teamName[teamId] || ('Team ' + teamId)) + '</span>'; }).join(' ') : '<span style="color:#94a3b8">None</span>';
                    return '<tr id="person-' + id + '"><td><strong>' + text(person.display_name || '') + '</strong><br><span style="color:#94a3b8">' + text(person.designation_name || '') + '</span></td><td>Factor: ' + text(person.factor_user_id || '-') + '<br>ERP: ' + text(person.erp_user_id || '-') + '</td><td>' + rolesHtml + '</td><td>' + grantHtml + '</td></tr>';
                }).join('') : '<tr><td colspan="4" class="cs-ac-empty">No people matched the current search and filters.</td></tr>';
            }
            var picker = document.getElementById('csAcRoleSelect');
            var selected = parseInt(data.selected_role_id, 10) || (roles[0] ? parseInt(roles[0].id, 10) : 0);
            if (picker) {
                picker.innerHTML = roles.map(function (role) {
                    var id = parseInt(role.id, 10) || 0;
                    return '<option value="' + id + '"' + (id === selected ? ' selected' : '') + '>' + text(role.role_name || '') + (parseInt(role.is_system, 10) ? ' | Protected' : ' | Custom') + '</option>';
                }).join('');
            }
            var host = document.getElementById('csAcRoleHost');
            if (host) {
                var role = null;
                roles.forEach(function (row) { if ((parseInt(row.id, 10) || 0) === selected) role = row; });
                if (!role) {
                    host.innerHTML = '<div class="cs-ac-empty">No roles are available.</div>';
                } else {
                    var current = {};
                    (data.role_permissions || []).forEach(function (row) {
                        if ((parseInt(row.role_id, 10) || 0) === selected) current[parseInt(row.permission_id, 10) || 0] = true;
                    });
                    var groups = {};
                    (data.permissions || []).forEach(function (permission) {
                        var key = String(permission.permission_key || '');
                        var group = key.indexOf('.') >= 0 ? key.split('.')[0] : 'other';
                        if (!groups[group]) groups[group] = [];
                        groups[group].push(permission);
                    });
                    var editable = canManage && !parseInt(role.is_system, 10);
                    var matrix = '<div class="cs-ac-table-wrap"><table class="cs-ac-matrix"><thead><tr><th>Module / Feature</th><th>Permissions</th></tr></thead><tbody>';
                    Object.keys(groups).forEach(function (group) {
                        matrix += '<tr><th>' + text(group) + '</th><td><div class="cs-ac-matrix-perms">';
                        groups[group].forEach(function (permission) {
                            var id = parseInt(permission.id, 10) || 0;
                            matrix += '<label class="cs-ac-matrix-check' + (editable ? '' : ' is-readonly') + '"><input type="checkbox" ' + (editable ? 'name="permission_ids[]" ' : 'disabled ') + 'value="' + id + '"' + (current[id] ? ' checked' : '') + '><span>' + text(permission.permission_name || '') + '<small>' + text(permission.permission_key || '') + '</small></span></label>';
                        });
                        matrix += '</div></td></tr>';
                    });
                    matrix += '</tbody></table></div>';
                    var scope = {scope_type: 'ASSIGNED', team_ids: []};
                    (data.role_scopes || []).forEach(function (row) {
                        if ((parseInt(row.role_id, 10) || 0) !== selected) return;
                        var scopeType = String(row.scope_type || '').toUpperCase();
                        if (scopeType === 'SELECTED_TEAM') {
                            scope.scope_type = 'SELECTED_TEAMS';
                            if (row.scope_reference_id) scope.team_ids.push(parseInt(row.scope_reference_id, 10) || 0);
                        } else if (scopeType === 'ALL') {
                            scope.scope_type = 'BRAND';
                        } else if (scopeType !== '') {
                            scope.scope_type = scopeType;
                        }
                    });
                    var scopeOptions = ['OWN', 'ASSIGNED', 'TEAM', 'SELECTED_TEAMS', 'BRAND'].map(function (option) {
                        return '<option value="' + option + '"' + (scope.scope_type === option ? ' selected' : '') + '>' + option + '</option>';
                    }).join('');
                    var teamChecks = (data.teams || []).map(function (team) {
                        var id = parseInt(team.id, 10) || 0;
                        return '<label class="cs-ac-team-choice"><input type="checkbox" name="team_ids[]" value="' + id + '"' + (scope.team_ids.indexOf(id) >= 0 ? ' checked' : '') + (canManage ? '' : ' disabled') + '> ' + text(team.name || team.team_name || '') + '</label>';
                    }).join('');
                    var scopeForm = '<form method="post" action="<?= site_url('customer-support/access-control/roles') ?>/' + selected + '/scope" class="cs-ac-scope-row">' + csrf + '<div class="cs-ac-field"><label>Ticket Data Scope</label><select name="scope_type" onchange="var box=this.form.querySelector(\'.js-selected-teams\'); if(box) box.style.display=this.value===\'SELECTED_TEAMS\'?\'\':\'none\';"' + (canManage ? '' : ' disabled') + '>' + scopeOptions + '</select></div><div class="cs-ac-field js-selected-teams" style="' + (scope.scope_type === 'SELECTED_TEAMS' ? '' : 'display:none;') + '"><label>Selected Teams</label><div class="cs-ac-team-grid">' + teamChecks + '</div></div>' + (canManage ? '<button class="cs-ac-button" type="submit">Save scope</button>' : '') + '</form>';
                    var form = editable
                        ? '<form method="post" action="<?= site_url('customer-support/access-control/roles') ?>/' + selected + '/permissions">' + csrf + matrix + '<div class="cs-ac-savebar"><button class="cs-ac-button" type="submit">Save Permissions</button></div></form>' + scopeForm
                        : matrix + scopeForm;
                    host.innerHTML = '<article class="cs-ac-role-card" id="role-' + selected + '"><div class="cs-ac-role-head"><div><div class="cs-ac-role-name">' + text(role.role_name || '') + '</div><div class="cs-ac-role-key">' + text(role.role_key || '') + (parseInt(role.is_system, 10) ? ' | System role' : ' | Custom internal support role') + '</div></div><span class="cs-ac-scope">' + text(scope.scope_type) + '</span></div><div class="cs-ac-role-body">' + form + '</div></article>';
                }
            }
        })
        .catch(function () { fail('Unable to load access control.'); });
})();
</script>
<?php endif; ?>

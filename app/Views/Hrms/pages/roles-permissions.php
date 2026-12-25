<?php
/**
 * HRMS Roles & Permissions — Enterprise Module
 * PHP 7.4 compatible. Main-content partial only.
 */
if (!function_exists('hrms_rp_e')) {
    function hrms_rp_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('hrms_rp_json')) {
    function hrms_rp_json($value)
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    }
}

$payload = isset($roles_page_payload) && is_array($roles_page_payload) ? $roles_page_payload : array();
$summary = isset($payload['summary']) && is_array($payload['summary']) ? $payload['summary'] : array();
$canManageRoles = !empty($can_manage_roles);
$canAssignRoles = !empty($can_assign_roles);
$canAssignPermissions = !empty($can_assign_permissions);
$canManageOverrides = !empty($can_manage_user_overrides);
$canViewAudit = !empty($can_view_permission_audit);
$canViewUserAccess = ($canAssignRoles || $canManageOverrides);
$baseUrl = site_url('hrms/admin/roles-permissions');
$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>
<section class="hrp-page"
    data-hrp-page
    data-base-url="<?= hrms_rp_e($baseUrl) ?>"
    data-csrf-name="<?= hrms_rp_e($csrfName) ?>"
    data-csrf-hash="<?= hrms_rp_e($csrfHash) ?>"
    data-can-manage-roles="<?= $canManageRoles ? '1' : '0' ?>"
    data-can-assign-roles="<?= $canAssignRoles ? '1' : '0' ?>"
    data-can-assign-permissions="<?= $canAssignPermissions ? '1' : '0' ?>"
    data-can-manage-overrides="<?= $canManageOverrides ? '1' : '0' ?>"
    data-can-view-audit="<?= $canViewAudit ? '1' : '0' ?>"
    data-can-view-user-access="<?= $canViewUserAccess ? '1' : '0' ?>">

    <style>
        .hrp-page {
            --hrp-bg: var(--ems-main-bg);
            --hrp-card: var(--ems-surface);
            --hrp-soft: var(--ems-surface-soft);
            --hrp-control: var(--ems-control-bg);
            --hrp-control-hover: var(--ems-control-hover-bg);
            --hrp-line: var(--ems-border-card);
            --hrp-line-soft: var(--ems-border-light);
            --hrp-control-line: var(--ems-border-control);
            --hrp-focus-line: var(--ems-border-focus);
            --hrp-text: var(--ems-text);
            --hrp-deep: var(--ems-text-deep);
            --hrp-muted: var(--ems-muted);
            --hrp-muted-2: var(--ems-muted-2);
            --hrp-primary: var(--ems-primary);
            --hrp-primary-dark: var(--ems-primary-dark);
            --hrp-primary-soft: var(--ems-primary-soft);
            --hrp-primary-gradient: var(--ems-primary-gradient);
            --hrp-blue: var(--ems-blue);
            --hrp-purple: var(--ems-purple);
            --hrp-danger: var(--ems-red);
            --hrp-warning: var(--ems-orange);
            --hrp-shadow: var(--ems-shadow-card);
            --hrp-shadow-hover: var(--ems-shadow-card-hover);
            --hrp-focus: var(--ems-shadow-focus);
            --hrp-backdrop: var(--ems-backdrop-bg);
            --hrp-radius-chip: 5px;
            --hrp-radius-control: 6px;
            --hrp-radius-card: 8px;
            --hrp-on-primary: var(--ems-on-primary, var(--ems-surface));
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            padding: 0;
            display: grid;
            gap: 14px;
            color: var(--hrp-text);
            font-size: 14px;
            line-height: 1.45;
            font-family: "Outfit", var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
            overflow-x: hidden;
        }
        .hrp-register-search { width: 100%; margin-bottom: 10px; }
        .hrp-confirm { position: fixed; inset: 0; z-index: 14500; display: grid; place-items: center; padding: 16px; background: var(--hrp-backdrop); }
        .hrp-confirm-card { width: min(100%, 420px); padding: 20px; background: var(--hrp-card); border: 1px solid var(--hrp-line); border-radius: 8px; box-shadow: var(--hrp-shadow); }
        .hrp-confirm-card h3 { margin: 0 0 8px; font-size: 18px; color: var(--hrp-deep); }
        .hrp-confirm-card p { color: var(--hrp-muted); margin: 0 0 20px; }
        .hrp-confirm-actions { display: flex; justify-content: flex-end; gap: 8px; }
        .hrp-page *,
        .hrp-page *::before,
        .hrp-page *::after { box-sizing: border-box; }

        .hrp-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            padding: 20px;
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
            box-shadow: var(--hrp-shadow);
        }
        .hrp-hero-icon {
            display: grid;
            place-items: center;
            flex: 0 0 54px;
            width: 54px;
            height: 54px;
            border-radius: var(--hrp-radius-card);
            background: var(--ems-purple-soft);
            color: var(--hrp-purple);
        }
        .hrp-hero-icon svg { width: 27px; height: 27px; }
        .hrp-hero-copy { flex: 1; min-width: 0; }
        .hrp-hero-copy .hrp-subtitle { margin-top: 6px; }
        .hrp-kicker {
            margin-bottom: 4px;
            color: var(--hrp-muted);
            font-size: 11px;
            font-weight: 500;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .hrp-mini-icon {
            display: grid;
            place-items: center;
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            border-radius: var(--hrp-radius-card);
            background: var(--ems-purple-soft);
            color: var(--hrp-purple);
        }
        .hrp-mini-icon svg { width: 19px; height: 19px; }
        .hrp-tone-green { background: var(--ems-green-soft); color: var(--ems-green); }
        .hrp-tone-orange { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .hrp-tone-blue { background: var(--ems-blue-soft); color: var(--ems-blue); }
        .hrp-kicker svg,
        .hrp-btn svg,
        .hrp-card-title svg,
        .hrp-tab svg { width: 16px; height: 16px; }
        .hrp-title {
            margin: 0;
            color: var(--hrp-deep);
            font-size: clamp(22px, 2vw, 25px);
            line-height: 1.2;
            letter-spacing: -.02em;
            font-weight: 600;
        }
        .hrp-subtitle {
            margin: 0;
            color: var(--hrp-muted);
            font-size: 13px;
            max-width: 760px;
            line-height: 1.55;
            font-weight: 400;
        }
        .hrp-head-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .hrp-btn {
            min-height: 38px;
            padding: 9px 12px;
            border-radius: var(--hrp-radius-control);
            border: 1px solid var(--hrp-control-line);
            background: var(--hrp-control);
            color: var(--hrp-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease;
            text-decoration: none;
            white-space: nowrap;
            max-width: 100%;
        }
        .hrp-btn:hover:not(:disabled):not(.hrp-btn-primary) {
            background: var(--hrp-control-hover);
        }
        .hrp-btn:focus-visible,
        .hrp-tab:focus-visible,
        .hrp-input:focus-visible,
        .hrp-select:focus-visible,
        .hrp-textarea:focus-visible {
            outline: 2px solid var(--hrp-blue);
            outline-offset: 2px;
        }
        .hrp-btn:disabled {
            opacity: .55;
            cursor: not-allowed;
            box-shadow: none;
        }
        .hrp-btn-primary {
            background: var(--hrp-primary);
            border-color: var(--hrp-primary);
            color: var(--hrp-on-primary);
        }
        .hrp-btn-primary:hover:not(:disabled) {
            background: var(--hrp-primary);
            border-color: var(--hrp-primary);
        }
        .hrp-btn-danger {
            color: var(--hrp-danger);
            border-color: var(--hrp-line);
        }

        .hrp-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
        }
        @media (min-width: 1100px) {
            .hrp-stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        .hrp-stat {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            min-height: 0;
            border: 1px solid var(--hrp-line);
            background: var(--hrp-card);
            border-radius: var(--hrp-radius-card);
            padding: 14px;
            box-shadow: var(--hrp-shadow);
            text-align: left;
        }
        .hrp-stat-copy { flex: 1; min-width: 0; }
        .hrp-stat-label {
            display: block;
            color: var(--hrp-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.3;
        }
        .hrp-stat-value {
            display: block;
            margin-top: 2px;
            color: var(--hrp-deep);
            font-size: 25px;
            line-height: 1.2;
            font-weight: 600;
        }
        .hrp-stat-note {
            display: block;
            margin-top: 2px;
            color: var(--hrp-muted);
            font-size: 11px;
            line-height: 1.3;
        }

        .hrp-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            overflow-x: auto;
            padding: 7px;
            border: 1px solid var(--hrp-line);
            background: var(--hrp-card);
            border-radius: var(--hrp-radius-card);
            box-shadow: var(--hrp-shadow);
            min-width: 0;
            scrollbar-width: thin;
        }
        .hrp-tab {
            flex: 1 1 0;
            min-width: 0;
            border: 1px solid transparent;
            border-radius: var(--hrp-radius-control);
            background: transparent;
            min-height: 36px;
            padding: 7px 12px;
            color: var(--hrp-muted-2);
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: background .18s ease, color .18s ease, border-color .18s ease;
        }
        .hrp-tab:hover:not(.active) { background: var(--hrp-control-hover); }
        .hrp-tab.active {
            background: var(--hrp-primary);
            border-color: var(--hrp-primary);
            color: var(--hrp-on-primary);
        }

        .hrp-panel { display: none; min-width: 0; }
        .hrp-panel.active { display: block; }
        .hrp-card {
            border: 1px solid var(--hrp-line);
            background: var(--hrp-card);
            border-radius: var(--hrp-radius-card);
            box-shadow: var(--hrp-shadow);
            overflow: hidden;
            min-width: 0;
        }
        .hrp-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 16px;
            border-bottom: 1px solid var(--hrp-line-soft);
            background: var(--hrp-soft);
        }
        .hrp-card-title {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--hrp-deep);
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -.02em;
        }
        .hrp-card-note {
            margin: 4px 0 0;
            color: var(--hrp-muted);
            font-size: 12px;
            line-height: 1.5;
            font-weight: 400;
        }
        .hrp-card-body { padding: 16px; min-width: 0; }

        .hrp-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            max-height: 468px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 2px;
            align-items: stretch;
        }
        .hrp-role-card {
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
            padding: 14px;
            min-width: 0;
            min-height: 168px;
            display: flex;
            flex-direction: column;
        }
        .hrp-role-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .hrp-role-name {
            margin: 0;
            color: var(--hrp-deep);
            font-size: 14px;
            font-weight: 600;
            letter-spacing: -.015em;
        }
        .hrp-role-key,
        .hrp-perm-key {
            color: var(--hrp-muted);
            font-size: 11px;
            margin-top: 3px;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .hrp-perm-key {
            color: var(--hrp-primary-dark);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        .hrp-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 6px;
            border-radius: var(--hrp-radius-chip);
            border: 1px solid var(--hrp-line);
            background: var(--hrp-soft);
            color: var(--hrp-muted-2);
            font-size: 11px;
            font-weight: 500;
            line-height: 1.3;
            white-space: nowrap;
        }
        .hrp-role-desc {
            color: var(--hrp-muted);
            font-size: 12px;
            line-height: 1.5;
            margin: 11px 0;
            min-height: 38px;
            font-weight: 400;
        }
        .hrp-mini {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            color: var(--hrp-muted);
            font-size: 11px;
            margin-top: auto;
        }
        .hrp-row-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 13px;
        }
        .hrp-cell-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .hrp-table-wrap {
            width: 100%;
            max-height: 520px;
            overflow: auto;
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
        }
        .hrp-table {
            width: 100%;
            min-width: 0;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
        }
        .hrp-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--hrp-soft);
            color: var(--hrp-muted);
            font-size: 11px;
            text-align: left;
            padding: 11px 12px;
            text-transform: uppercase;
            letter-spacing: .045em;
            border-bottom: 1px solid var(--hrp-line);
            font-weight: 600;
        }
        .hrp-table td {
            padding: 11px 12px;
            border-bottom: 1px solid var(--hrp-line-soft);
            color: var(--hrp-text);
            font-size: 12px;
            vertical-align: middle;
            overflow-wrap: anywhere;
            word-break: break-word;
            font-weight: 400;
        }
        .hrp-table tr:last-child td { border-bottom: none; }

        .hrp-input,
        .hrp-select,
        .hrp-textarea {
            width: 100%;
            border: 1px solid var(--hrp-control-line);
            border-radius: var(--hrp-radius-control);
            min-height: 38px;
            padding: 0 11px;
            background: var(--hrp-control);
            color: var(--hrp-text);
            outline: none;
            font: inherit;
            font-size: 13px;
            font-weight: 400;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }
        .hrp-textarea {
            padding: 10px 11px;
            min-height: 88px;
            resize: vertical;
        }
        .hrp-input:focus,
        .hrp-select:focus,
        .hrp-textarea:focus {
            background: var(--hrp-card);
            border-color: var(--hrp-focus-line);
            box-shadow: var(--hrp-focus);
        }
        .hrp-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .hrp-field-full { grid-column: 1 / -1; }
        .hrp-label {
            display: block;
            margin: 0 0 6px;
            color: var(--hrp-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .045em;
        }

        .hrp-matrix-layout {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
            gap: 14px;
            align-items: stretch;
            min-width: 0;
        }
        .hrp-matrix-pane {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            height: clamp(560px, calc(100vh - 210px), 720px);
            height: clamp(560px, calc(100dvh - 210px), 720px);
            overflow: hidden;
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
            box-shadow: var(--hrp-shadow);
        }
        .hrp-matrix-pane-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 15px;
            flex-shrink: 0;
            border-bottom: 1px solid var(--hrp-line);
            flex-wrap: wrap;
            background: var(--hrp-card);
        }
        .hrp-matrix-pane-head-main {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }
        .hrp-matrix-pane-head .hrp-mini-icon { margin-top: 1px; }
        .hrp-matrix-pane-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .hrp-matrix-scroll {
            overflow-y: auto;
            overflow-x: hidden;
            min-height: 0;
            flex: 1;
            overscroll-behavior: contain;
            padding: 14px;
            min-width: 0;
        }
        .hrp-side-list {
            display: flex;
            flex-direction: column;
            gap: 9px;
            min-width: 0;
        }
        .hrp-side-item {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
            padding: 11px 12px;
            min-height: 67px;
            text-align: left;
            cursor: pointer;
            color: var(--hrp-text);
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            transition: border-color .18s ease, background .18s ease, box-shadow .18s ease;
        }
        .hrp-side-item:hover:not(.active) { background: var(--hrp-control-hover); }
        .hrp-side-item-copy { flex: 1; min-width: 0; }
        .hrp-side-item strong {
            display: block;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            color: var(--hrp-deep);
            overflow-wrap: anywhere;
        }
        .hrp-side-item .hrp-role-key {
            margin-top: 3px;
            color: var(--hrp-muted);
        }
        .hrp-side-item .hrp-pill { flex-shrink: 0; }
        .hrp-side-item.active {
            border-color: var(--hrp-primary);
            background: var(--hrp-primary-soft);
            box-shadow: inset 0 0 0 1px var(--hrp-primary);
            color: var(--hrp-deep);
        }
        .hrp-perm-stack {
            display: grid;
            gap: 12px;
            align-content: start;
        }
        .hrp-perm-group {
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            overflow: hidden;
            background: var(--hrp-card);
        }
        .hrp-perm-group-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 13px;
            background: var(--hrp-soft);
            border-bottom: 1px solid var(--hrp-line-soft);
        }
        .hrp-perm-group-title {
            margin: 0;
            color: var(--hrp-deep);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .045em;
        }
        .hrp-perm-row {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 11px 13px;
            border-bottom: 1px solid var(--hrp-line-soft);
            cursor: pointer;
        }
        .hrp-perm-row:last-child { border-bottom: none; }
        .hrp-perm-row:hover { background: var(--hrp-soft); }
        .hrp-perm-row strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.35;
            color: var(--hrp-deep);
            overflow-wrap: anywhere;
        }
        .hrp-perm-row .hrp-perm-key { margin-top: 3px; }
        .hrp-perm-row .hrp-card-note { margin-top: 4px; }
        .hrp-perm-row.is-on {
            background: color-mix(in srgb, var(--hrp-primary-soft) 70%, transparent);
        }
        .hrp-check { width: 18px; height: 18px; accent-color: var(--hrp-primary); flex-shrink: 0; }

        .hrp-override-drawer {
            position: fixed;
            inset: 0;
            z-index: 12000;
            display: none;
            place-items: center;
            padding: 16px;
            background: color-mix(in srgb, var(--hrp-text) 28%, transparent);
        }
        .hrp-override-drawer.open { display: grid; }
        .hrp-drawer-backdrop {
            position: absolute;
            inset: 0;
            background: transparent;
        }
        .hrp-drawer-card {
            position: relative;
            z-index: 1;
            width: min(720px, 100%);
            max-height: min(860px, 92vh);
            max-height: min(860px, 92dvh);
            background: var(--hrp-card);
            color: var(--hrp-text);
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            box-shadow: var(--hrp-shadow-hover);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .hrp-role-modal-card { width: min(560px, 100%); max-height: min(720px, 92vh); }
        .hrp-drawer-head {
            padding: 15px;
            border-bottom: 1px solid var(--hrp-line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
            background: var(--hrp-card);
            flex-shrink: 0;
        }
        .hrp-drawer-head-main {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }
        .hrp-drawer-head .hrp-mini-icon {
            margin-top: 2px;
        }
        .hrp-drawer-body {
            padding: 14px;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1;
            min-height: 0;
            display: grid;
            gap: 12px;
            align-content: start;
            overscroll-behavior: contain;
        }
        .hrp-drawer-footer {
            padding: 10px 14px;
            border-top: 1px solid var(--hrp-line);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
            flex-shrink: 0;
            background: var(--hrp-card);
        }
        .hrp-tight-title { margin: 0; font-size: 19px; font-weight: 600; line-height: 1.3; }
        .hrp-tight-note { margin: 4px 0 0; }
        .hrp-override-stack {
            display: grid;
            gap: 10px;
        }
        .hrp-override-group {
            border: 1px solid var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            background: var(--hrp-card);
            overflow: hidden;
        }
        .hrp-override-group-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 12px;
            background: var(--hrp-soft);
            border-bottom: 1px solid var(--hrp-line-soft);
        }
        .hrp-override-group-head h3 {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--hrp-muted);
        }
        .hrp-override-row {
            display: grid;
            grid-template-columns: minmax(0,1fr) minmax(120px,140px);
            gap: 10px;
            align-items: center;
            padding: 11px 12px;
            border-bottom: 1px solid var(--hrp-line-soft);
            min-width: 0;
        }
        .hrp-override-row:last-child { border-bottom: 0; }
        .hrp-override-row strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.35;
            color: var(--hrp-deep);
            overflow-wrap: anywhere;
        }
        .hrp-override-row .hrp-perm-key {
            margin-top: 3px;
            font-size: 11px;
            color: var(--hrp-blue);
            overflow-wrap: anywhere;
        }
        .hrp-override-row .hrp-select {
            width: 100%;
            min-height: 38px;
        }
        .hrp-override-row.is-allow {
            background: color-mix(in srgb, var(--ems-green-soft) 55%, transparent);
        }
        .hrp-override-row.is-deny {
            background: color-mix(in srgb, var(--ems-red) 8%, transparent);
        }

        .hrp-toast-wrap {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 13000;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
        }
        .hrp-toast {
            max-width: 360px;
            border-radius: var(--hrp-radius-control);
            padding: 11px 13px;
            background: var(--hrp-deep);
            color: var(--ems-surface);
            box-shadow: var(--ems-shadow-card-hover);
            opacity: 0;
            transform: translateY(8px);
            transition: .2s ease;
            pointer-events: auto;
            font-size: 13px;
            line-height: 1.45;
            font-weight: 400;
        }
        .hrp-toast.show { opacity: 1; transform: translateY(0); }
        .hrp-toast.success { background: var(--hrp-primary-dark); }
        .hrp-toast.error { background: var(--hrp-danger); }
        .hrp-toast.warning { background: var(--hrp-warning); }
        .hrp-empty {
            padding: 24px;
            text-align: center;
            color: var(--hrp-muted);
            background: var(--hrp-soft);
            border: 1px dashed var(--hrp-line);
            border-radius: var(--hrp-radius-card);
            font-size: 13px;
            font-weight: 400;
        }

        @media (max-width: 1180px) {
            .hrp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hrp-tabs { flex-wrap: nowrap; }
            .hrp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .hrp-tabs { overflow-x: auto; }
            .hrp-tab { flex: 0 0 auto; }
        }
        @media (max-width: 900px) {
            .hrp-matrix-layout { grid-template-columns: 1fr; }
            .hrp-matrix-pane {
                height: auto;
                min-height: 340px;
                max-height: none;
                overflow: visible;
            }
            .hrp-matrix-scroll {
                max-height: 420px;
                overflow: auto;
            }
        }
        @media (max-width: 720px) {
            .hrp-head {
                padding: 15px;
                align-items: flex-start;
            }
            .hrp-hero-icon { flex-basis: 46px; width: 46px; height: 46px; }
            .hrp-hero-icon svg { width: 22px; height: 22px; }
            .hrp-head-actions,
            .hrp-card-head { width: 100%; }
            .hrp-head-actions { justify-content: stretch; }
            .hrp-head-actions .hrp-btn { flex: 1 1 auto; }
            .hrp-card-head {
                flex-direction: column;
                padding: 14px;
            }
            .hrp-card-body { padding: 14px; }
            .hrp-stats,
            .hrp-grid,
            .hrp-form-grid { grid-template-columns: 1fr; }
            .hrp-grid { max-height: 440px; }
            .hrp-field-full { grid-column: auto; }
            .hrp-tab { min-width: max-content; }
            .hrp-table thead { display: none; }
            .hrp-table,
            .hrp-table tbody,
            .hrp-table tr,
            .hrp-table td { display: block; width: 100%; }
            .hrp-table tr {
                border-bottom: 1px solid var(--hrp-line);
                padding: 10px 0;
            }
            .hrp-table tr:last-child { border-bottom: none; }
            .hrp-table td {
                border-bottom: 0;
                padding: 8px 12px;
            }
            .hrp-cell-actions { flex-direction: column; }
            .hrp-cell-actions .hrp-btn { width: 100%; }
            .hrp-override-row { grid-template-columns: 1fr; }
            .hrp-override-drawer { padding: 10px; align-items: end; }
            .hrp-drawer-card,
            .hrp-role-modal-card {
                width: 100%;
                max-height: min(88vh, 860px);
                max-height: min(88dvh, 860px);
                border-radius: var(--hrp-radius-card) var(--hrp-radius-card) 0 0;
            }
            .hrp-drawer-footer {
                padding-bottom: calc(10px + env(safe-area-inset-bottom, 0px));
            }
        }
    </style>

    <div class="hrp-toast-wrap" data-hrp-toast-wrap></div>

    <header class="hrp-head">
        <div class="hrp-hero-icon" aria-hidden="true"><i data-lucide="shield-check"></i></div>
        <div class="hrp-hero-copy">
            <div class="hrp-kicker">HRMS / Admin Access</div>
            <h1 class="hrp-title">Roles & Permissions</h1>
            <p class="hrp-subtitle">Manage HRMS roles, permission matrix, user access, and audit history.</p>
        </div>
        <div class="hrp-head-actions">
            <button type="button" class="hrp-btn" data-hrp-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <?php if ($canManageRoles): ?>
                <button type="button" class="hrp-btn hrp-btn-primary" data-hrp-new-role><i data-lucide="plus"></i> New Role</button>
            <?php endif; ?>
        </div>
    </header>

    <div class="hrp-stats" aria-label="Roles and permissions summary">
        <article class="hrp-stat">
            <span class="hrp-mini-icon" aria-hidden="true"><i data-lucide="badge-check"></i></span>
            <span class="hrp-stat-copy">
                <span class="hrp-stat-label">Active Roles</span>
                <span class="hrp-stat-value" data-stat="roles"><?= (int)($summary['roles'] ?? 0) ?></span>
                <small class="hrp-stat-note">Configured roles</small>
            </span>
        </article>
        <article class="hrp-stat">
            <span class="hrp-mini-icon hrp-tone-green" aria-hidden="true"><i data-lucide="key-round"></i></span>
            <span class="hrp-stat-copy">
                <span class="hrp-stat-label">Permission Keys</span>
                <span class="hrp-stat-value" data-stat="permissions"><?= (int)($summary['permissions'] ?? 0) ?></span>
                <small class="hrp-stat-note">Matrix entries</small>
            </span>
        </article>
        <?php if ($canViewUserAccess): ?>
        <article class="hrp-stat">
            <span class="hrp-mini-icon hrp-tone-orange" aria-hidden="true"><i data-lucide="users"></i></span>
            <span class="hrp-stat-copy">
                <span class="hrp-stat-label">Company Users</span>
                <span class="hrp-stat-value" data-stat="users"><?= (int)($summary['users'] ?? 0) ?></span>
                <small class="hrp-stat-note">With HRMS access</small>
            </span>
        </article>
        <?php endif; ?>
        <?php if ($canViewAudit): ?>
        <article class="hrp-stat">
            <span class="hrp-mini-icon hrp-tone-blue" aria-hidden="true"><i data-lucide="history"></i></span>
            <span class="hrp-stat-copy">
                <span class="hrp-stat-label">Audit Events</span>
                <span class="hrp-stat-value" data-stat="audits"><?= (int)($summary['audits'] ?? 0) ?></span>
                <small class="hrp-stat-note">Logged changes</small>
            </span>
        </article>
        <?php endif; ?>
    </div>

    <nav class="hrp-tabs" role="tablist">
        <button type="button" class="hrp-tab active" data-tab="roles"><i data-lucide="badge-check"></i> Roles</button>
        <button type="button" class="hrp-tab" data-tab="matrix"><i data-lucide="layout-grid"></i> Permission Matrix</button>
        <?php if ($canViewUserAccess): ?>
            <button type="button" class="hrp-tab" data-tab="users"><i data-lucide="users"></i> User Access</button>
        <?php endif; ?>
        <?php if ($canViewAudit): ?>
            <button type="button" class="hrp-tab" data-tab="audit"><i data-lucide="history"></i> Audit Logs</button>
        <?php endif; ?>
    </nav>

    <section class="hrp-panel active" data-panel="roles">
        <div class="hrp-card">
            <div class="hrp-card-head">
                <div><h2 class="hrp-card-title"><i data-lucide="badge-check"></i> Roles</h2><p class="hrp-card-note">System roles are protected. Create custom roles for company-specific access.</p></div>
            </div>
            <div class="hrp-card-body"><input class="hrp-input hrp-register-search" type="search" placeholder="Search roles..." aria-label="Search roles" data-role-search><div class="hrp-grid" data-role-grid></div></div>
        </div>
    </section>

    <section class="hrp-panel" data-panel="matrix">
        <div class="hrp-matrix-layout">
            <aside class="hrp-matrix-pane" aria-label="Role register">
                <div class="hrp-matrix-pane-head">
                    <div class="hrp-matrix-pane-head-main">
                        <span class="hrp-mini-icon" aria-hidden="true"><i data-lucide="badge-check"></i></span>
                        <div>
                            <h2 class="hrp-card-title hrp-tight-title">Roles</h2>
                            <p class="hrp-card-note hrp-tight-note">Pick a role to edit its permission matrix.</p>
                        </div>
                    </div>
                </div>
                <div class="hrp-matrix-scroll">
                    <input class="hrp-input hrp-register-search" type="search" placeholder="Search roles..." aria-label="Search matrix roles" data-matrix-search><div class="hrp-side-list" data-matrix-role-list></div>
                </div>
            </aside>
            <section class="hrp-matrix-pane" aria-label="Permission editor">
                <div class="hrp-matrix-pane-head">
                    <div class="hrp-matrix-pane-head-main">
                        <span class="hrp-mini-icon hrp-tone-blue" aria-hidden="true"><i data-lucide="layout-grid"></i></span>
                        <div>
                            <h2 class="hrp-card-title hrp-tight-title" data-matrix-role-title>Permission Matrix</h2>
                            <p class="hrp-card-note hrp-tight-note" data-matrix-role-note>Select a role, check the permissions it should receive, then save.</p>
                        </div>
                    </div>
                    <div class="hrp-matrix-pane-actions">
                        <?php if ($canAssignPermissions): ?>
                            <button type="button" class="hrp-btn hrp-btn-primary" data-save-role-permissions><i data-lucide="save"></i> Save Matrix</button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="hrp-matrix-scroll">
                    <input class="hrp-input hrp-register-search" type="search" placeholder="Search permissions..." aria-label="Search permissions" data-permission-search><div class="hrp-perm-stack" data-permission-groups></div>
                </div>
            </section>
        </div>
    </section>

    <?php if ($canViewUserAccess): ?>
        <section class="hrp-panel" data-panel="users">
            <div class="hrp-card">
                <div class="hrp-card-head">
                    <div><h2 class="hrp-card-title"><i data-lucide="users"></i> User Role Assignment</h2><p class="hrp-card-note">Assign primary roles and manage user-level permission overrides.</p></div>
                </div>
                <div class="hrp-card-body"><div class="hrp-table-wrap"><table class="hrp-table"><thead><tr><th>User</th><th>Department</th><th>Status</th><th>Primary Role</th><th>Actions</th></tr></thead><tbody data-users-body></tbody></table></div></div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($canViewAudit): ?>
        <section class="hrp-panel" data-panel="audit">
            <div class="hrp-card">
                <div class="hrp-card-head"><div><h2 class="hrp-card-title"><i data-lucide="history"></i> Permission Audit Logs</h2><p class="hrp-card-note">Track who changed roles and permissions.</p></div></div>
                <div class="hrp-card-body"><div class="hrp-table-wrap"><table class="hrp-table"><thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Target</th><th>Note</th></tr></thead><tbody data-audit-body></tbody></table></div></div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($canManageOverrides): ?>
    <div class="hrp-override-drawer" data-override-drawer>
        <div class="hrp-drawer-backdrop" data-close-drawer></div>
        <aside class="hrp-drawer-card" role="dialog" aria-modal="true" aria-labelledby="hrp-override-title">
            <div class="hrp-drawer-head">
                <div class="hrp-drawer-head-main">
                    <span class="hrp-mini-icon" aria-hidden="true"><i data-lucide="sliders-horizontal"></i></span>
                    <div>
                        <h2 class="hrp-card-title hrp-tight-title" id="hrp-override-title">User Permission Overrides</h2>
                        <p class="hrp-card-note hrp-tight-note" data-drawer-user></p>
                    </div>
                </div>
                <button type="button" class="hrp-btn" data-close-drawer aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="hrp-drawer-body"><div class="hrp-override-stack" data-override-list></div></div>
            <div class="hrp-drawer-footer">
                <button type="button" class="hrp-btn" data-close-drawer>Cancel</button>
                <?php if ($canManageOverrides): ?><button type="button" class="hrp-btn hrp-btn-primary" data-save-overrides><i data-lucide="save"></i> Save Overrides</button><?php endif; ?>
            </div>
        </aside>
    </div>
    <?php endif; ?>

    <?php if ($canManageRoles): ?>
    <div class="hrp-override-drawer" data-role-modal>
        <div class="hrp-drawer-backdrop" data-close-role-modal></div>
        <aside class="hrp-drawer-card hrp-role-modal-card" role="dialog" aria-modal="true" aria-labelledby="hrp-role-modal-title">
            <div class="hrp-drawer-head">
                <div class="hrp-drawer-head-main">
                    <span class="hrp-mini-icon hrp-tone-blue" aria-hidden="true"><i data-lucide="badge-plus"></i></span>
                    <div>
                        <h2 class="hrp-card-title hrp-tight-title" id="hrp-role-modal-title"><span data-role-modal-title>New Role</span></h2>
                        <p class="hrp-card-note hrp-tight-note">Create or edit a company custom role.</p>
                    </div>
                </div>
                <button type="button" class="hrp-btn" data-close-role-modal aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="hrp-drawer-body">
                <form data-role-form>
                    <input type="hidden" name="id" value="">
                    <div class="hrp-form-grid">
                        <div class="hrp-field-full"><label class="hrp-label">Role Name</label><input class="hrp-input" name="role_name" maxlength="120" required placeholder="Example: Attendance Supervisor"></div>
                        <div class="hrp-field-full"><label class="hrp-label">Description</label><textarea class="hrp-textarea" name="description" maxlength="500" placeholder="What should this role do?"></textarea></div>
                        <div><label class="hrp-label">Status</label><select class="hrp-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                    </div>
                </form>
            </div>
            <div class="hrp-drawer-footer"><button type="button" class="hrp-btn" data-close-role-modal>Cancel</button><button type="button" class="hrp-btn hrp-btn-primary" data-save-role><i data-lucide="save"></i> Save Role</button></div>
        </aside>
    </div>
    <?php endif; ?>

    <script>
        (function() {
            "use strict";
            var root = document.currentScript ? document.currentScript.closest("[data-hrp-page]") : document.querySelector("[data-hrp-page]");
            if (!root || root.dataset.bound === "1") return;
            root.dataset.bound = "1";

            var state = <?= hrms_rp_json($payload) ?: '{}' ?> || {};
            var baseUrl = root.dataset.baseUrl || "";
            var csrfName = root.dataset.csrfName || "";
            var csrfHash = root.dataset.csrfHash || "";
            var canManageRoles = root.dataset.canManageRoles === "1";
            var canAssignRoles = root.dataset.canAssignRoles === "1";
            var canAssignPermissions = root.dataset.canAssignPermissions === "1";
            var canManageOverrides = root.dataset.canManageOverrides === "1";
            var canViewUserAccess = root.dataset.canViewUserAccess === "1";
            var canViewAudit = root.dataset.canViewAudit === "1";
            var selectedRoleId = null;
            var selectedOverrideUserId = null;
            var copyRoleId = null;
            var confirmOpen = false;
            function confirmRole(message) {
                if (confirmOpen) return Promise.resolve(false);
                confirmOpen = true;
                return new Promise(function(resolve) {
                    var previous = document.activeElement;
                    var layer = document.createElement('div'); layer.className = 'hrp-confirm';
                    layer.innerHTML = '<div class="hrp-confirm-card" role="alertdialog" aria-modal="true" aria-labelledby="hrp-confirm-title"><h3 id="hrp-confirm-title">Disable role?</h3><p data-confirm-text></p><div class="hrp-confirm-actions"><button type="button" class="hrp-btn" data-confirm-no>Cancel</button><button type="button" class="hrp-btn hrp-btn-primary" data-confirm-yes>Disable role</button></div></div>';
                    layer.querySelector('[data-confirm-text]').textContent = message;
                    root.appendChild(layer);
                    var no = layer.querySelector('[data-confirm-no]'), yes = layer.querySelector('[data-confirm-yes]');
                    function finish(value) { document.removeEventListener('keydown', onKey, true); layer.remove(); confirmOpen = false; if (previous && previous.isConnected) previous.focus(); resolve(value); }
                    function onKey(e) { if (e.key === 'Escape') { e.preventDefault(); finish(false); } else if (e.key === 'Tab') { e.preventDefault(); (document.activeElement === no ? yes : no).focus(); } }
                    no.onclick = function(){ finish(false); }; yes.onclick = function(){ finish(true); };
                    layer.addEventListener('click', function(e){ if(e.target===layer) finish(false); });
                    document.addEventListener('keydown', onKey, true); no.focus();
                });
            }
            function scopedUrl(path) {
                var url = baseUrl + path;
                return window.HRMS_ADMIN && window.HRMS_ADMIN.appendAuthQuery ? window.HRMS_ADMIN.appendAuthQuery(url) : url;
            }

            function qs(sel, ctx) { return (ctx || root).querySelector(sel); }
            function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || root).querySelectorAll(sel)); }
            function esc(s) { return String(s == null ? "" : s).replace(/[&<>\"]/g, function(c) { return {"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c]; }); }
            function iconRefresh() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
            function toast(message, type) {
                var wrap = qs("[data-hrp-toast-wrap]");
                if (!wrap) { wrap = document.createElement("div"); wrap.className = "hrp-toast-wrap"; wrap.setAttribute("data-hrp-toast-wrap", ""); root.appendChild(wrap); }
                var el = document.createElement("div");
                el.className = "hrp-toast " + (type || "info");
                el.textContent = message;
                wrap.appendChild(el);
                requestAnimationFrame(function(){ requestAnimationFrame(function(){ el.classList.add("show"); }); });
                setTimeout(function(){ el.classList.remove("show"); setTimeout(function(){ el.remove(); }, 250); }, 3400);
            }
            function headers(json) {
                var h = {"X-Requested-With":"XMLHttpRequest", "Accept":"application/json"};
                if (json) h["Content-Type"] = "application/json";
                if (csrfHash) h["X-CSRF-TOKEN"] = csrfHash;
                return h;
            }
            function postJson(path, payload) {
                payload = payload || {};
                if (csrfName && csrfHash) payload[csrfName] = csrfHash;
                return fetch(scopedUrl(path), {method:"POST", credentials:"same-origin", headers:headers(true), body:JSON.stringify(payload)})
                    .then(function(res){ return res.text().then(function(text){
                        var body = {};
                        try { body = text ? JSON.parse(text) : {}; } catch(e) { body = {success:false,message:"Server returned non-JSON response."}; }
                        if (body.csrf_name && body.csrf_hash) { csrfName = body.csrf_name; csrfHash = body.csrf_hash; }
                        if (!res.ok || body.success === false) throw new Error(body.message || ("HTTP " + res.status));
                        return body;
                    }); });
            }
            function refreshData() {
                return fetch(scopedUrl("/data"), {credentials:"same-origin", headers:headers(false)})
                    .then(function(res){ return res.json(); })
                    .then(function(body){ if (!body.success) throw new Error(body.message || "Unable to refresh."); state = body.data || {}; renderAll(); toast(body.message || "Updated.", "success"); });
            }
            function updateFromResponse(body) { state = body.data || state; renderAll(); toast(body.message || "Saved.", "success"); }

            qsa("[data-tab]").forEach(function(tab){ tab.addEventListener("click", function(){
                qsa("[data-tab]").forEach(function(t){ t.classList.toggle("active", t === tab); });
                qsa("[data-panel]").forEach(function(p){ p.classList.toggle("active", p.dataset.panel === tab.dataset.tab); });
                iconRefresh();
            }); });
            var refreshBtn = qs("[data-hrp-refresh]"); if (refreshBtn) refreshBtn.addEventListener("click", function(){ refreshData().catch(function(e){ toast(e.message, "error"); }); });
            var newRoleBtn = qs("[data-hrp-new-role]"); if (newRoleBtn) newRoleBtn.addEventListener("click", function(){ openRoleModal(null); });

            function renderAll() { renderStats(); renderRoles(); renderMatrix(); if (canViewUserAccess) renderUsers(); if (canViewAudit) renderAudit(); iconRefresh(); }
            function renderStats() {
                var s = state.summary || {};
                ["roles","permissions","users","audits"].forEach(function(k){ var el = qs('[data-stat="' + k + '"]'); if (el) el.textContent = s[k] || 0; });
            }
            function roleById(id) { return (state.roles || []).filter(function(r){ return String(r.id) === String(id); })[0] || null; }
            function permissionGroups() { return state.permissions || []; }
            function flatPermissions() { return state.flat_permissions || []; }
            function rolePerms(id) { return (state.role_permissions && state.role_permissions[String(id)]) ? state.role_permissions[String(id)] : []; }

            function renderRoles() {
                var box = qs("[data-role-grid]"); if (!box) return;
                var query = String((qs("[data-role-search]") || {}).value || "").toLowerCase();
                var roles = (state.roles || []).filter(function(r){return [r.role_name,r.role_key,r.description].join(" ").toLowerCase().indexOf(query)>=0;});
                if (!roles.length) { box.innerHTML = '<div class="hrp-empty">No roles found.</div>'; return; }
                box.innerHTML = roles.map(function(r){
                    var system = Number(r.is_system) === 1;
                    return '<article class="hrp-role-card">'
                        + '<div class="hrp-role-top"><div><h3 class="hrp-role-name">' + esc(r.role_name) + '</h3><div class="hrp-role-key">' + esc(r.role_key) + '</div></div><span class="hrp-pill">' + (system ? 'Shared template' : 'Company role') + '</span></div>'
                        + '<p class="hrp-role-desc">' + esc(r.description || 'No description provided.') + '</p>'
                        + '<div class="hrp-mini"><span>' + (r.user_count || 0) + ' users</span><span>•</span><span>' + (r.permission_count || 0) + ' permissions</span><span>•</span><span>' + esc(r.status || '') + '</span></div>'
                        + '<div class="hrp-row-actions">'
                        + (canManageRoles && !system ? '<button class="hrp-btn" data-edit-role="' + r.id + '"><i data-lucide="pencil"></i> Edit</button>' : '')
                        + (canManageRoles && canAssignPermissions && system ? '<button class="hrp-btn" data-copy-role="' + r.id + '"><i data-lucide="copy"></i> Create company role</button>' : '')
                        + '<button class="hrp-btn" data-open-matrix="' + r.id + '"><i data-lucide="layout-grid"></i> Matrix</button>'
                        + (canManageRoles && !system ? '<button class="hrp-btn hrp-btn-danger" data-disable-role="' + r.id + '"><i data-lucide="trash-2"></i> Disable</button>' : '')
                        + '</div></article>';
                }).join('');
                qsa("[data-edit-role]", box).forEach(function(b){ b.addEventListener("click", function(){ openRoleModal(roleById(b.dataset.editRole)); }); });
                qsa("[data-copy-role]", box).forEach(function(b){ b.addEventListener("click", function(){ openRoleModal(null, roleById(b.dataset.copyRole)); }); });
                qsa("[data-open-matrix]", box).forEach(function(b){ b.addEventListener("click", function(){ selectedRoleId = b.dataset.openMatrix; activateTab("matrix"); renderMatrix(); }); });
                qsa("[data-disable-role]", box).forEach(function(b){ b.addEventListener("click", function(){ confirmRole("This role will become inactive. Assigned roles cannot be disabled.").then(function(ok){ if(ok) postJson("/roles/disable", {role_id:b.dataset.disableRole}).then(updateFromResponse).catch(function(e){ toast(e.message, "error"); }); }); }); });
            }
            function activateTab(name) {
                qsa("[data-tab]").forEach(function(t){ t.classList.toggle("active", t.dataset.tab === name); });
                qsa("[data-panel]").forEach(function(p){ p.classList.toggle("active", p.dataset.panel === name); });
            }
            function renderMatrix() {
                var list = qs("[data-matrix-role-list]"); var groupsBox = qs("[data-permission-groups]"); if (!list || !groupsBox) return;
                var roles = state.roles || [];
                if ((!selectedRoleId || !roleById(selectedRoleId)) && roles.length) selectedRoleId = String(roles[0].id);
                var selectedRole = roleById(selectedRoleId);
                var titleEl = qs("[data-matrix-role-title]");
                var noteEl = qs("[data-matrix-role-note]");
                var locked = !selectedRole || Number(selectedRole.is_system) === 1 || !canAssignPermissions;
                var save = qs("[data-save-role-permissions]"); if(save) save.disabled = locked;
                if (titleEl) titleEl.textContent = selectedRole ? (selectedRole.role_name + " Matrix") : "Permission Matrix";
                if (noteEl) noteEl.textContent = selectedRole
                    ? (Number(selectedRole.is_system)===1 ? "Shared template — read only. Create a company role from the Roles tab to customize." : "Toggle permissions for this company role, then save.")
                    : "Select a role, check the permissions it should receive, then save.";
                var roleQuery = String((qs("[data-matrix-search]") || {}).value || "").toLowerCase();
                list.innerHTML = roles.filter(function(r){return [r.role_name,r.role_key].join(" ").toLowerCase().indexOf(roleQuery)>=0;}).map(function(r){
                    var active = String(r.id) === String(selectedRoleId);
                    var count = rolePerms(r.id).length;
                    return '<button type="button" class="hrp-side-item' + (active ? ' active' : '') + '" data-select-role="' + r.id + '">'
                        + '<span class="hrp-side-item-copy"><strong>' + esc(r.role_name) + '</strong><div class="hrp-role-key">' + esc(r.role_key) + '</div></span>'
                        + '<span class="hrp-pill">' + count + '</span>'
                        + '</button>';
                }).join('') || '<div class="hrp-empty">No roles found.</div>';
                qsa("[data-select-role]", list).forEach(function(b){ b.addEventListener("click", function(){ selectedRoleId = b.dataset.selectRole; renderMatrix(); }); });
                var selected = rolePerms(selectedRoleId);
                var groups = permissionGroups();
                if (!selectedRole) {
                    groupsBox.innerHTML = '<div class="hrp-empty">Select a role to edit its permissions.</div>';
                    return;
                }
                if (!groups.length) {
                    groupsBox.innerHTML = '<div class="hrp-empty">No permission catalog entries found.</div>';
                    return;
                }
                groupsBox.innerHTML = groups.map(function(group){
                    var items = group.items || [];
                    return '<div class="hrp-perm-group"><div class="hrp-perm-group-head"><h3 class="hrp-perm-group-title">' + esc(group.module_name || group.module_key) + '</h3><span class="hrp-pill">' + items.length + '</span></div>'
                        + items.map(function(p){
                            var checked = selected.indexOf(p.permission_key) !== -1;
                            return '<label class="hrp-perm-row' + (checked ? ' is-on' : '') + '"><span><strong>' + esc(p.permission_name) + '</strong><div class="hrp-perm-key">' + esc(p.permission_key) + '</div><div class="hrp-card-note">' + esc(p.description || '') + '</div></span><input class="hrp-check" type="checkbox" data-perm-check value="' + esc(p.permission_key) + '" ' + (checked ? 'checked' : '') + ' ' + (locked ? 'disabled' : '') + '></label>';
                        }).join('')
                        + '</div>';
                }).join('');
                filterPermissionRows();
                qsa("[data-perm-check]", groupsBox).forEach(function(c){
                    c.addEventListener("change", function(){
                        var row = c.closest(".hrp-perm-row");
                        if (row) row.classList.toggle("is-on", !!c.checked);
                    });
                });
            }
            function filterPermissionRows() {
                var query = String((qs("[data-permission-search]") || {}).value || "").toLowerCase();
                qsa(".hrp-perm-group", qs("[data-permission-groups]")).forEach(function(group) {
                    var any = false;
                    qsa(".hrp-perm-row", group).forEach(function(row) { var matches = row.textContent.toLowerCase().indexOf(query)>=0; row.hidden=!matches; row.style.display=matches?"":"none"; any=any||matches; });
                    group.hidden=!any; group.style.display=any?"":"none";
                });
            }
            var roleSearch=qs("[data-role-search]"); if(roleSearch) roleSearch.addEventListener("input",function(){renderRoles();iconRefresh();});
            var matrixSearch=qs("[data-matrix-search]"); if(matrixSearch) matrixSearch.addEventListener("input",function(){
                var query=matrixSearch.value.toLowerCase();
                qsa("[data-select-role]").forEach(function(row){var show=row.textContent.toLowerCase().indexOf(query)>=0;row.style.display=show?"":"none";});
            });
            var permissionSearch=qs("[data-permission-search]"); if(permissionSearch) permissionSearch.addEventListener("input",filterPermissionRows);
            var saveMatrixBtn = qs("[data-save-role-permissions]"); if (saveMatrixBtn) saveMatrixBtn.addEventListener("click", function(){
                if (!selectedRoleId || !roleById(selectedRoleId) || Number(roleById(selectedRoleId).is_system)===1 || !canAssignPermissions) { toast("Select an editable company role.", "warning"); return; }
                var perms = qsa("[data-perm-check]:checked").map(function(c){ return c.value; });
                postJson("/role-permissions/save", {role_id:selectedRoleId, permissions:perms}).then(updateFromResponse).catch(function(e){ toast(e.message, "error"); });
            });

            function renderUsers() {
                var body = qs("[data-users-body]"); if (!body) return;
                var roles = (state.roles || []).filter(function(r){ return r.status === 'active'; });
                var rows = state.users || [];
                if (!rows.length) { body.innerHTML = '<tr><td colspan="5"><div class="hrp-empty">No HRMS users found.</div></td></tr>'; return; }
                body.innerHTML = rows.map(function(u){
                    return '<tr><td>' +
                        // added this for user profile popup //start
                        '<strong class="hrms-user-profile-link" data-hrms-profile-user-id="' + esc(u.id || u.user_id || '') + '" data-hrms-profile-user-name="' + esc(u.display_name || '') + '">' + esc(u.display_name) + '</strong>' +
                        // end
                        '<div class="hrp-role-key">' + esc(u.employee_code || u.work_email || '') + '</div></td><td>' + esc(u.department_name || '—') + '<div class="hrp-role-key">' + esc(u.designation_name || '') + '</div></td><td><span class="hrp-pill">' + esc(u.status || '') + '</span></td><td><select class="hrp-select" data-user-role-select="' + u.id + '" ' + (!canAssignRoles ? 'disabled' : '') + '>' + roles.map(function(r){ return '<option value="' + r.id + '" ' + (String(r.id) === String(u.role_id) ? 'selected' : '') + '>' + esc(r.role_name) + '</option>'; }).join('') + '</select></td><td><div class="hrp-cell-actions">' + (canAssignRoles ? '<button class="hrp-btn" data-save-user-role="' + u.id + '"><i data-lucide="save"></i> Save</button>' : '') + (canManageOverrides ? '<button class="hrp-btn" data-open-overrides="' + u.id + '"><i data-lucide="sliders-horizontal"></i> Overrides</button>' : '') + '</div></td></tr>';
                }).join('');
                qsa("[data-save-user-role]", body).forEach(function(b){ b.addEventListener("click", function(){
                    if (b.disabled) return;
                    var row = b.closest("tr");
                    var sel = row ? row.querySelector("[data-user-role-select]") : null;
                    var roleId = sel ? sel.value : 0;
                    if (!roleId) { toast("Select a primary role.", "warning"); return; }
                    b.disabled = true;
                    b.setAttribute("aria-busy", "true");
                    postJson("/users/assign-role", {user_id:b.dataset.saveUserRole, role_id: roleId})
                        .then(function(body){
                            updateFromResponse(body);
                            if (body && body.message) { /* toast already shown by updateFromResponse */ }
                        })
                        .catch(function(e){ toast(e.message, "error"); })
                        .then(function(){ b.disabled = false; b.removeAttribute("aria-busy"); iconRefresh(); });
                }); });
                qsa("[data-open-overrides]", body).forEach(function(b){ b.addEventListener("click", function(){ openOverrides(b.dataset.openOverrides); }); });
            }
            function renderAudit() {
                var body = qs("[data-audit-body]"); if (!body) return;
                var logs = state.audit_logs || [];
                if (!logs.length) { body.innerHTML = '<tr><td colspan="5"><div class="hrp-empty">No audit logs yet.</div></td></tr>'; return; }
                body.innerHTML = logs.map(function(l){ var target = l.target_user_name || l.target_role_name || l.permission_key || '—'; return '<tr><td>' + esc(l.created_at || '') + '</td><td>' + esc(l.actor_name || 'System') + '</td><td><span class="hrp-pill">' + esc(l.action_key || '') + '</span></td><td>' + esc(target) + '</td><td>' + esc(l.note || '') + '</td></tr>'; }).join('');
            }
            function openOverrides(userId) {
                selectedOverrideUserId = String(userId);
                var user = (state.users || []).filter(function(u){ return String(u.id) === selectedOverrideUserId; })[0] || {};
                var overrides = (state.user_overrides && state.user_overrides[selectedOverrideUserId]) ? state.user_overrides[selectedOverrideUserId] : {};
                var drawer = qs("[data-override-drawer]"); var list = qs("[data-override-list]"); var title = qs("[data-drawer-user]");
                if (title) title.textContent = (user.display_name || 'User') + ' · Inherit uses role default access';
                list.innerHTML = permissionGroups().map(function(group){
                    var items = group.items || [];
                    return '<section class="hrp-override-group"><div class="hrp-override-group-head"><h3>' + esc(group.module_name || group.module_key) + '</h3><span class="hrp-pill">' + items.length + '</span></div>'
                        + items.map(function(p){
                            var val = overrides[p.permission_key] || 'inherit';
                            var rowClass = 'hrp-override-row' + (val === 'allow' ? ' is-allow' : (val === 'deny' ? ' is-deny' : ''));
                            return '<div class="' + rowClass + '"><div><strong>' + esc(p.permission_name) + '</strong><div class="hrp-perm-key">' + esc(p.permission_key) + '</div></div>'
                                + '<select class="hrp-select" data-override-key="' + esc(p.permission_key) + '" ' + (!canManageOverrides ? 'disabled' : '') + '>'
                                + '<option value="inherit"' + (val === 'inherit' ? ' selected' : '') + '>Inherit</option>'
                                + '<option value="allow"' + (val === 'allow' ? ' selected' : '') + '>Allow</option>'
                                + '<option value="deny"' + (val === 'deny' ? ' selected' : '') + '>Deny</option>'
                                + '</select></div>';
                        }).join('')
                        + '</section>';
                }).join('');
                list.querySelectorAll('[data-override-key]').forEach(function(sel){
                    sel.addEventListener('change', function(){
                        var row = sel.closest('.hrp-override-row');
                        if (!row) return;
                        row.classList.toggle('is-allow', sel.value === 'allow');
                        row.classList.toggle('is-deny', sel.value === 'deny');
                    });
                });
                drawer.classList.add("open"); iconRefresh();
            }
            qsa("[data-close-drawer]").forEach(function(b){ b.addEventListener("click", function(){ qs("[data-override-drawer]").classList.remove("open"); }); });
            var saveOverridesBtn = qs("[data-save-overrides]"); if (saveOverridesBtn) saveOverridesBtn.addEventListener("click", function(){ var overrides = {}; qsa("[data-override-key]").forEach(function(s){ overrides[s.dataset.overrideKey] = s.value; }); postJson("/users/permissions/save", {user_id:selectedOverrideUserId, overrides:overrides}).then(function(body){ qs("[data-override-drawer]").classList.remove("open"); updateFromResponse(body); }).catch(function(e){ toast(e.message, "error"); }); });

            function openRoleModal(role, source) {
                var modal = qs("[data-role-modal]"); var form = qs("[data-role-form]"); if (!modal || !form) return;
                form.reset(); copyRoleId=source ? source.id : null;
                form.elements.id.value = role ? role.id : '';
                form.elements.role_name.value = role ? role.role_name : source ? source.role_name + ' - Company' : '';
                form.elements.description.value = role ? (role.description || '') : source ? (source.description || '') : '';
                form.elements.status.value = role ? (role.status || 'active') : 'active';
                form.elements.role_name.disabled = role && Number(role.is_system) === 1;
                var title = qs("[data-role-modal-title]"); if (title) title.textContent = role ? 'Edit Role' : source ? 'Create company role from ' + source.role_name : 'New Role';
                modal.classList.add("open"); iconRefresh();
            }
            qsa("[data-close-role-modal]").forEach(function(b){ b.addEventListener("click", function(){ qs("[data-role-modal]").classList.remove("open"); }); });
            var saveRoleBtn = qs("[data-save-role]"); if (saveRoleBtn) saveRoleBtn.addEventListener("click", function(){ var form = qs("[data-role-form]"); var data = {id:form.elements.id.value, role_name:form.elements.role_name.value, description:form.elements.description.value, status:form.elements.status.value, copy_role_id:copyRoleId}; postJson("/roles/save", data).then(function(body){ qs("[data-role-modal]").classList.remove("open"); updateFromResponse(body); }).catch(function(e){ toast(e.message, "error"); }); });

            renderAll();
        })();
    </script>
</section>

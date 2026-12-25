<?php
$endpoint = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$assignApi = function_exists('site_url') ? site_url('customer-support/api/access-control/user-role/assign') : '';
$changeApi = function_exists('site_url') ? site_url('customer-support/api/access-control/user-role/change') : '';
$revokeApi = function_exists('site_url') ? site_url('customer-support/api/access-control/user-role/remove') : '';
$branchAssignApi = function_exists('site_url') ? site_url('customer-support/api/access-control/branch-access/assign') : '';
$matrixSaveUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/roles-permissions/matrix') : '';
$createRoleUrl = function_exists('site_url') ? site_url('customer-support/access-control/roles/create') : '';
$roleUpdateUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/roles/update') : '';
$roleSuspendUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/roles/suspend') : '';
$roleReactivateUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/roles/reactivate') : '';
$roleArchiveUrl = function_exists('site_url') ? site_url('customer-support/api/access-control/roles/archive') : '';
?>
<section class="cs-rp" id="csRolesPermissions">
    <style>
        .cs-rp {
            color: var(--cs-text);
            font-family: var(--cs-font);
            font-size: 13px;
            line-height: 1.45;
            max-width: 100%;
            overflow-x: hidden;
        }
        .cs-rp *, .cs-rp *::before, .cs-rp *::after { box-sizing: border-box; }
        .cs-rp-page-head { margin-bottom: 14px; }
        .cs-rp-crumb {
            display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
            color: var(--cs-text-subtle); font-size: 12px; margin-bottom: 8px;
        }
        .cs-rp-crumb a { color: var(--cs-text-muted); text-decoration: none; }
        .cs-rp-crumb a:hover { color: var(--cs-brand); }
        .cs-rp-crumb span[aria-hidden] { opacity: .55; }
        .cs-rp-title { margin: 0; font-size: 24px; font-weight: 650; letter-spacing: -.02em; color: var(--cs-text); }
        .cs-rp-sub { margin: 6px 0 0; color: var(--cs-text-muted); max-width: 72ch; font-size: 13px; }

        .cs-rp-notice {
            margin: 14px 0 0; border: 1px solid color-mix(in srgb, var(--cs-brand) 28%, var(--cs-border));
            background: var(--cs-brand-soft); border-radius: 8px; overflow: hidden;
        }
        .cs-rp-notice-toggle {
            width: 100%; display: flex; align-items: flex-start; gap: 10px; text-align: left;
            border: 0; background: transparent; color: inherit; font: inherit; cursor: pointer;
            padding: 11px 14px;
        }
        .cs-rp-notice-toggle:hover { background: color-mix(in srgb, var(--cs-brand-soft-2) 55%, transparent); }
        .cs-rp-notice-ico {
            width: 28px; height: 28px; border-radius: 7px; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--cs-surface); color: var(--cs-brand); border: 1px solid var(--cs-border);
        }
        .cs-rp-notice-ico svg { width: 15px; height: 15px; }
        .cs-rp-notice-copy { flex: 1; min-width: 0; }
        .cs-rp-notice-copy strong { display: block; font-size: 13px; font-weight: 600; color: var(--cs-text); }
        .cs-rp-notice-copy span { display: block; margin-top: 2px; color: var(--cs-text-muted); font-size: 12px; }
        .cs-rp-notice-chev {
            margin-left: auto; color: var(--cs-text-muted); transition: transform .15s var(--cs-ease);
            display: inline-flex; padding-top: 4px;
        }
        .cs-rp-notice.open .cs-rp-notice-chev { transform: rotate(180deg); }
        .cs-rp-notice-body {
            display: none; padding: 0 14px 12px 52px; color: var(--cs-text-muted); font-size: 12px;
        }
        .cs-rp-notice.open .cs-rp-notice-body { display: block; }
        .cs-rp-notice-body ul { margin: 0; padding-left: 18px; }
        .cs-rp-notice-body li { margin: 4px 0; }
        .cs-rp-notice-meta {
            display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;
        }
        .cs-rp-chip {
            display: inline-flex; align-items: center; gap: 5px; border-radius: 6px;
            padding: 3px 8px; font-size: 11px; font-weight: 550;
            border: 1px solid var(--cs-border); background: var(--cs-surface); color: var(--cs-text-muted);
        }
        .cs-rp-chip.ok { color: var(--cs-success); background: var(--cs-success-soft); border-color: color-mix(in srgb, var(--cs-success) 30%, var(--cs-border)); }
        .cs-rp-chip.warn { color: var(--cs-warning); background: var(--cs-warning-soft); border-color: color-mix(in srgb, var(--cs-warning) 30%, var(--cs-border)); }

        .cs-rp-tabs {
            display: flex; gap: 4px; flex-wrap: wrap; margin-top: 16px;
            border-bottom: 1px solid var(--cs-border); padding-bottom: 0;
        }
        .cs-rp-tabs button {
            appearance: none; border: 0; background: transparent; color: var(--cs-text-muted);
            font: inherit; font-weight: 550; padding: 10px 12px; cursor: pointer;
            border-bottom: 2px solid transparent; margin-bottom: -1px;
            display: inline-flex; align-items: center; gap: 7px; border-radius: 6px 6px 0 0;
        }
        .cs-rp-tabs button svg { width: 15px; height: 15px; opacity: .85; }
        .cs-rp-tabs button:hover { color: var(--cs-text); background: var(--cs-surface-2); }
        .cs-rp-tabs button.active {
            color: var(--cs-brand); border-bottom-color: var(--cs-brand); background: transparent;
        }

        .cs-rp-panel { display: none; margin-top: 14px; }
        .cs-rp-panel.active { display: block; }
        .cs-rp-card {
            background: var(--cs-surface); border: 1px solid var(--cs-border);
            border-radius: 8px; padding: 16px; margin-bottom: 12px;
            box-shadow: var(--cs-shadow-xs);
        }
        .cs-rp-card-head {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .cs-rp-card-head h2 { margin: 0; font-size: 16px; font-weight: 650; }
        .cs-rp-card-head p { margin: 4px 0 0; color: var(--cs-text-muted); font-size: 12px; max-width: 70ch; }

        .cs-rp-toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
        .cs-rp-toolbar .grow { flex: 1 1 220px; min-width: 160px; }
        .cs-rp-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
        .cs-rp-field label { font-size: 11px; font-weight: 600; color: var(--cs-text-muted); letter-spacing: .02em; text-transform: uppercase; }
        .cs-rp-input, .cs-rp select, .cs-rp textarea, .cs-rp input[type="text"], .cs-rp input[type="search"], .cs-rp input[type="date"] {
            width: 100%; border: 1px solid var(--cs-border); border-radius: 7px; padding: 8px 10px;
            font: inherit; background: var(--cs-surface); color: var(--cs-text); min-height: 36px;
        }
        .cs-rp-input:focus, .cs-rp select:focus, .cs-rp textarea:focus, .cs-rp input:focus {
            outline: none; border-color: var(--cs-brand); box-shadow: 0 0 0 3px var(--cs-brand-ring);
        }
        .cs-rp-search {
            position: relative;
        }
        .cs-rp-search svg {
            position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
            width: 14px; height: 14px; color: var(--cs-text-subtle); pointer-events: none;
        }
        .cs-rp-search input { padding-left: 32px; }

        .cs-rp-btn {
            appearance: none; border: 1px solid var(--cs-border); background: var(--cs-surface);
            color: var(--cs-text); border-radius: 7px; padding: 7px 11px; font: inherit; font-weight: 550;
            cursor: pointer; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;
            min-height: 36px; line-height: 1;
        }
        .cs-rp-btn svg { width: 14px; height: 14px; flex: 0 0 auto; }
        .cs-rp-btn:hover { background: var(--cs-surface-2); }
        .cs-rp-btn.primary {
            background: var(--cs-brand); border-color: var(--cs-brand); color: #fff;
        }
        .cs-rp-btn.primary:hover { background: var(--cs-brand-strong); border-color: var(--cs-brand-strong); }
        .cs-rp-btn.ghost { background: transparent; }
        .cs-rp-btn.danger { color: var(--cs-danger); border-color: color-mix(in srgb, var(--cs-danger) 35%, var(--cs-border)); }
        .cs-rp-btn.danger:hover { background: var(--cs-danger-soft); }
        .cs-rp-btn:disabled { opacity: .55; cursor: not-allowed; }
        .cs-rp-btn.icon {
            width: 34px; min-width: 34px; padding: 0; justify-content: center;
        }
        .cs-rp [hidden] { display: none !important; }

        .cs-rp-badge {
            display: inline-flex; align-items: center; gap: 5px; border-radius: 6px;
            padding: 2px 7px; font-size: 11px; font-weight: 600;
            border: 1px solid var(--cs-border); background: var(--cs-surface-2); color: var(--cs-text-muted);
        }
        .cs-rp-badge.system { background: var(--cs-brand-soft); border-color: color-mix(in srgb, var(--cs-brand) 35%, var(--cs-border)); color: var(--cs-brand); }
        .cs-rp-badge.custom { background: var(--cs-surface-2); }
        .cs-rp-badge.success { background: var(--cs-success-soft); border-color: color-mix(in srgb, var(--cs-success) 30%, var(--cs-border)); color: var(--cs-success); }
        .cs-rp-badge.danger { background: var(--cs-danger-soft); border-color: color-mix(in srgb, var(--cs-danger) 30%, var(--cs-border)); color: var(--cs-danger); }
        .cs-rp-badge.warn { background: var(--cs-warning-soft); border-color: color-mix(in srgb, var(--cs-warning) 30%, var(--cs-border)); color: var(--cs-warning); }
        .cs-rp-badge.info { background: var(--cs-notify-purple-bg); border-color: color-mix(in srgb, var(--cs-notify-purple) 28%, var(--cs-border)); color: var(--cs-notify-purple); }
        .cs-rp-dot {
            width: 7px; height: 7px; border-radius: 50%; background: var(--cs-success); display: inline-block;
        }
        .cs-rp-dot.off { background: var(--cs-text-subtle); }

        .cs-rp-table-wrap { overflow-x: auto; max-width: 100%; border: 1px solid var(--cs-border); border-radius: 8px; }
        .cs-rp-table { width: 100%; border-collapse: collapse; min-width: 860px; }
        .cs-rp-table th {
            text-align: left; font-size: 11px; font-weight: 650; letter-spacing: .04em; text-transform: uppercase;
            color: var(--cs-text-subtle); padding: 10px 12px; background: var(--cs-surface-2);
            border-bottom: 1px solid var(--cs-border); white-space: nowrap;
        }
        .cs-rp-table td {
            padding: 11px 12px; border-bottom: 1px solid var(--cs-border-soft); vertical-align: middle;
        }
        .cs-rp-table tr:last-child td { border-bottom: 0; }
        .cs-rp-table tr:hover td { background: color-mix(in srgb, var(--cs-surface-2) 70%, transparent); }
        .cs-rp-role-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .cs-rp-role-ico {
            width: 32px; height: 32px; border-radius: 8px; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--cs-brand-soft); color: var(--cs-brand); border: 1px solid color-mix(in srgb, var(--cs-brand) 20%, var(--cs-border));
        }
        .cs-rp-role-ico svg { width: 15px; height: 15px; }
        .cs-rp-role-cell strong { display: block; font-size: 13px; font-weight: 600; }
        .cs-rp-muted { color: var(--cs-text-muted); font-size: 12px; }
        .cs-rp-mono { font-family: var(--cs-font-mono); font-size: 12px; color: var(--cs-text-muted); }
        .cs-rp-actions { display: flex; gap: 4px; flex-wrap: wrap; align-items: center; }
        .cs-rp-menu { position: relative; display: inline-flex; }
        .cs-rp-menu-panel {
            display: none; position: absolute; right: 0; top: calc(100% + 4px); z-index: 20;
            min-width: 180px; background: var(--cs-surface); border: 1px solid var(--cs-border);
            border-radius: 8px; box-shadow: var(--cs-shadow-md); padding: 6px;
        }
        .cs-rp-menu.open .cs-rp-menu-panel { display: block; }
        .cs-rp-menu-panel button {
            width: 100%; appearance: none; border: 0; background: transparent; text-align: left;
            font: inherit; padding: 8px 10px; border-radius: 6px; cursor: pointer; color: var(--cs-text);
        }
        .cs-rp-menu-panel button:hover { background: var(--cs-surface-2); }
        .cs-rp-menu-panel button.danger { color: var(--cs-danger); }

        .cs-rp-inline {
            display: none; margin-top: 12px; padding: 12px; border-radius: 8px;
            border: 1px solid var(--cs-border); background: var(--cs-surface-2);
        }
        .cs-rp-inline.open { display: block; }
        .cs-rp-inline h3 { margin: 0 0 8px; font-size: 14px; }
        .cs-rp-form-grid {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; align-items: end;
        }
        .cs-rp-form-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: end; justify-content: flex-end; }
        .cs-rp-switch-row {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 10px 12px; border: 1px solid var(--cs-border); border-radius: 8px;
            background: var(--cs-surface); margin-top: 10px;
        }
        .cs-rp-switch-row strong { display: block; font-size: 13px; }
        .cs-rp-person {
            display: flex; align-items: center; gap: 10px; min-width: 0;
        }
        .cs-rp-avatar {
            width: 32px; height: 32px; border-radius: 50%; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 700; color: var(--cs-brand); background: var(--cs-brand-soft);
            border: 1px solid color-mix(in srgb, var(--cs-brand) 18%, var(--cs-border));
        }

        .cs-rp-matrix {
            display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 12px;
            align-items: stretch; min-height: 460px; width: 100%; max-width: 100%; overflow-x: hidden;
        }
        .cs-rp-side {
            width: 280px; max-width: 100%;
            border: 1px solid var(--cs-border); border-radius: 8px; background: var(--cs-surface);
            display: flex; flex-direction: column; min-height: 0; max-height: 620px; overflow: hidden;
        }
        .cs-rp-side-search { padding: 10px; border-bottom: 1px solid var(--cs-border); }
        .cs-rp-side-list { overflow: auto; flex: 1; min-height: 0; }
        .cs-rp-side-item {
            width: 100%; border: 0; border-bottom: 1px solid var(--cs-border-soft); border-left: 3px solid transparent;
            background: transparent; padding: 11px 12px; text-align: left; cursor: pointer; color: inherit; font: inherit;
            display: block;
        }
        .cs-rp-side-item:hover { background: var(--cs-surface-2); }
        .cs-rp-side-item.active {
            background: var(--cs-brand-soft); border-left-color: var(--cs-brand); color: var(--cs-text);
        }
        .cs-rp-side-item .top { display: flex; align-items: center; gap: 8px; }
        .cs-rp-side-item strong { display: block; font-size: 13px; font-weight: 600; }
        .cs-rp-side-item .meta { margin-top: 7px; display: flex; gap: 5px; flex-wrap: wrap; }

        .cs-rp-perms {
            border: 1px solid var(--cs-border); border-radius: 8px; background: var(--cs-surface);
            display: flex; flex-direction: column; min-width: 0; max-height: 620px; overflow: hidden;
        }
        .cs-rp-perms-head {
            padding: 14px; border-bottom: 1px solid var(--cs-border);
            display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; flex-wrap: wrap;
        }
        .cs-rp-perms-head h3 { margin: 0; font-size: 15px; font-weight: 650; }
        .cs-rp-owner-banner {
            margin: 10px 14px 0; padding: 10px 12px; border-radius: 7px;
            background: var(--cs-warning-soft); border: 1px solid color-mix(in srgb, var(--cs-warning) 28%, var(--cs-border));
            color: var(--cs-warning); font-size: 12px;
        }
        .cs-rp-owner-banner[hidden] { display: none !important; }
        .cs-rp-perms-tools {
            display: flex; gap: 8px; flex-wrap: wrap; padding: 12px 14px; border-bottom: 1px solid var(--cs-border);
        }
        .cs-rp-perms-body { overflow: auto; flex: 1; min-height: 0; padding: 12px 14px; }
        .cs-rp-group {
            border: 1px solid var(--cs-border); border-radius: 8px; margin-bottom: 10px; overflow: hidden;
            background: var(--cs-surface);
        }
        .cs-rp-group:last-child { margin-bottom: 0; }
        .cs-rp-group-head {
            width: 100%; appearance: none; -webkit-appearance: none; border: 0; background: var(--cs-surface-2); color: inherit;
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 10px 12px; cursor: pointer; font: inherit; font-weight: 650; font-size: 12px;
            text-transform: uppercase; letter-spacing: .04em; min-height: 40px; border-radius: 0;
        }
        .cs-rp-group-head:hover { background: color-mix(in srgb, var(--cs-surface-3) 70%, var(--cs-surface-2)); }
        .cs-rp-group-body { display: none; }
        .cs-rp-group.open .cs-rp-group-body { display: block; }
        .cs-rp-perm-table { width: 100%; min-width: 0; }
        .cs-rp-perm-thead,
        .cs-rp-perm-row {
            display: grid;
            grid-template-columns: minmax(150px, 1.05fr) minmax(160px, 1.55fr) 72px;
            gap: 10px;
            align-items: center;
            min-height: 40px;
            padding: 6px 12px;
            box-sizing: border-box;
        }
        .cs-rp-perm-thead {
            min-height: 32px;
            padding-top: 7px;
            padding-bottom: 7px;
            border-top: 1px solid var(--cs-border-soft);
            background: var(--cs-surface-2);
            color: var(--cs-text-subtle);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .cs-rp-perm-thead span:last-child {
            text-align: right;
            padding-right: 4px;
        }
        .cs-rp-perm-row {
            border-top: 1px solid var(--cs-border-soft);
            background: var(--cs-surface);
        }
        .cs-rp-perm-row:hover { background: color-mix(in srgb, var(--cs-surface-2) 65%, transparent); }
        .cs-rp-perm-name { min-width: 0; }
        .cs-rp-perm-name strong {
            display: inline; font-size: 13px; font-weight: 600; color: var(--cs-text); line-height: 1.3;
        }
        .cs-rp-perm-key {
            margin-top: 1px; color: var(--cs-text-subtle); font-family: var(--cs-font-mono);
            font-size: 11px; word-break: break-word;
        }
        .cs-rp-perm-desc {
            min-width: 0; color: var(--cs-text-muted); font-size: 12px; line-height: 1.35;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .cs-rp-perm-access {
            display: flex; align-items: center; justify-content: flex-end; gap: 6px; min-width: 0;
        }
        /* Beat global :where(.cs-content button){min-height:40px;padding:0 16px} that blobbed toggles */
        .cs-rp button.cs-rp-switch,
        .cs-rp .cs-rp-switch {
            box-sizing: border-box;
            position: relative;
            display: inline-block;
            width: 40px !important;
            min-width: 40px !important;
            max-width: 40px !important;
            height: 22px !important;
            min-height: 22px !important;
            max-height: 22px !important;
            padding: 0 !important;
            margin: 0;
            border: 1px solid var(--cs-border-strong) !important;
            border-radius: 999px !important;
            background: #94a3b8 !important;
            color: transparent !important;
            font-size: 0 !important;
            line-height: 0 !important;
            cursor: pointer;
            flex: 0 0 40px;
            vertical-align: middle;
            overflow: visible;
            box-shadow: none !important;
            transform: none !important;
            transition: background-color .18s var(--cs-ease), border-color .18s var(--cs-ease);
            -webkit-appearance: none;
            appearance: none;
        }
        html[data-cs-theme="dark"] .cs-rp button.cs-rp-switch,
        html[data-cs-theme="dark"] .cs-rp .cs-rp-switch {
            background: #475569 !important;
            border-color: #64748b !important;
        }
        .cs-rp button.cs-rp-switch[aria-checked="true"],
        .cs-rp .cs-rp-switch[aria-checked="true"] {
            background: var(--cs-brand) !important;
            border-color: var(--cs-brand) !important;
        }
        .cs-rp button.cs-rp-switch:disabled,
        .cs-rp .cs-rp-switch:disabled {
            opacity: .58;
            cursor: not-allowed;
        }
        .cs-rp button.cs-rp-switch:focus,
        .cs-rp .cs-rp-switch:focus { outline: none; }
        .cs-rp button.cs-rp-switch:focus-visible,
        .cs-rp .cs-rp-switch:focus-visible {
            outline: 2px solid var(--cs-brand);
            outline-offset: 2px;
            box-shadow: 0 0 0 3px var(--cs-brand-ring) !important;
        }
        .cs-rp button.cs-rp-switch > .cs-rp-switch-thumb,
        .cs-rp .cs-rp-switch > .cs-rp-switch-thumb {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px !important;
            height: 16px !important;
            min-width: 16px !important;
            min-height: 16px !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 1px solid rgba(15, 23, 42, .06) !important;
            border-radius: 50% !important;
            background: #fff !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .28);
            display: block !important;
            pointer-events: none;
            transform: translateX(0);
            transition: transform .18s var(--cs-ease);
            flex: none !important;
        }
        .cs-rp button.cs-rp-switch[aria-checked="true"] > .cs-rp-switch-thumb,
        .cs-rp .cs-rp-switch[aria-checked="true"] > .cs-rp-switch-thumb {
            transform: translateX(18px);
        }
        .cs-rp-required {
            display: inline-flex; align-items: center; gap: 3px; margin-left: 6px;
            font-size: 10px; font-weight: 700; letter-spacing: .03em;
            text-transform: uppercase; color: var(--cs-text-subtle); border: 1px solid var(--cs-border);
            border-radius: 5px; padding: 1px 6px; vertical-align: middle; background: var(--cs-surface-2);
        }
        .cs-rp-required svg { width: 10px; height: 10px; }
        @media (max-width: 900px) {
            .cs-rp-perm-thead,
            .cs-rp-perm-row {
                grid-template-columns: minmax(0, 1fr) 56px;
                gap: 8px;
            }
            .cs-rp-perm-thead span:nth-child(2),
            .cs-rp-perm-desc { display: none; }
        }
        .cs-rp-dirty { color: var(--cs-warning); font-size: 12px; margin-top: 6px; }

        .cs-rp-metrics {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px;
        }
        .cs-rp-metric {
            border: 1px solid var(--cs-border); border-radius: 8px; background: var(--cs-surface);
            padding: 12px 14px;
        }
        .cs-rp-metric span { display: block; font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .04em; color: var(--cs-text-subtle); }
        .cs-rp-metric strong { display: block; margin-top: 4px; font-size: 22px; font-weight: 700; letter-spacing: -.02em; }

        .cs-rp-filters {
            display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; align-items: end;
        }
        .cs-rp-empty {
            padding: 28px 16px; text-align: center; color: var(--cs-text-muted);
            border: 1px dashed var(--cs-border); border-radius: 8px; background: var(--cs-surface-2);
        }
        .cs-rp-feedback { margin-top: 8px; min-height: 1.2em; font-size: 12px; }
        .cs-rp-feedback.ok { color: var(--cs-success); }
        .cs-rp-feedback.warn { color: var(--cs-danger); }
        .cs-rp-toast {
            position: sticky; bottom: 12px; z-index: 30; margin-top: 12px;
            border-radius: 8px; padding: 10px 12px; border: 1px solid var(--cs-border);
            background: var(--cs-surface); box-shadow: var(--cs-shadow-md); display: none;
        }
        .cs-rp-toast.show { display: block; }
        .cs-rp-toast.ok { border-color: color-mix(in srgb, var(--cs-success) 35%, var(--cs-border)); background: var(--cs-success-soft); color: var(--cs-success); }
        .cs-rp-toast.err { border-color: color-mix(in srgb, var(--cs-danger) 35%, var(--cs-border)); background: var(--cs-danger-soft); color: var(--cs-danger); }
        .cs-rp-detail {
            margin-top: 8px; padding: 10px; border-radius: 7px; background: var(--cs-surface-2);
            border: 1px solid var(--cs-border); font-family: var(--cs-font-mono); font-size: 11px;
            white-space: pre-wrap; word-break: break-word; color: var(--cs-text-muted); display: none;
        }
        .cs-rp-detail.open { display: block; }
        .cs-rp-pager { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
        .cs-rp-loading { opacity: .65; pointer-events: none; }

        @media (max-width: 1100px) {
            .cs-rp-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cs-rp-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .cs-rp-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .cs-rp-matrix { grid-template-columns: 1fr; }
            .cs-rp-side, .cs-rp-perms { max-height: 420px; }
            .cs-rp-form-grid { grid-template-columns: 1fr; }
            .cs-rp-filters { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 640px) {
            .cs-rp-metrics { grid-template-columns: 1fr; }
            .cs-rp-filters { grid-template-columns: 1fr; }
            .cs-rp-table { min-width: 720px; }
        }
    </style>

    <header class="cs-rp-page-head">
        <nav class="cs-rp-crumb" aria-label="Breadcrumb">
            <a href="<?= esc(function_exists('site_url') ? site_url('customer-support/access-control') : '#', 'attr') ?>">Access Control</a>
            <span aria-hidden="true">›</span>
            <span>Roles &amp; Permissions</span>
        </nav>
        <h1 class="cs-rp-title">Roles &amp; Permissions</h1>
        <p class="cs-rp-sub">Manage customer support roles and control access to features across your workspace. ERP module grants are not changed here.</p>

        <div class="cs-rp-notice" id="csRpOrgNotice">
            <button type="button" class="cs-rp-notice-toggle" id="csRpOrgToggle" aria-expanded="false">
                <span class="cs-rp-notice-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
                </span>
                <span class="cs-rp-notice-copy">
                    <strong id="csRpOrgSummary">Organization verification status</strong>
                    <span id="csRpOrgHint">Company and branch verification loads with this page.</span>
                </span>
                <span class="cs-rp-notice-chev" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </span>
            </button>
            <div class="cs-rp-notice-body" id="csRpOrgBody"></div>
        </div>

        <div class="cs-rp-tabs" role="tablist" aria-label="Roles and permissions sections">
            <button type="button" class="active" role="tab" aria-selected="true" data-panel="roles">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 20v-.8a4.4 4.4 0 0 1 4.4-4.4h3.2A4.4 4.4 0 0 1 15.5 19.2V20"/><path d="M16.2 5.2a3.2 3.2 0 0 1 0 5.9"/><path d="M20.5 20v-.8a4.4 4.4 0 0 0-2.8-4.1"/></svg>
                Roles
            </button>
            <button type="button" role="tab" aria-selected="false" data-panel="matrix">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                Permission Matrix
            </button>
            <button type="button" role="tab" aria-selected="false" data-panel="access">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.4"/><path d="M5 20v-.8a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v.8"/></svg>
                User Access
            </button>
            <button type="button" role="tab" aria-selected="false" data-panel="audit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3.8h8a2 2 0 0 1 2 2v14.4l-3.2-2-2.8 2-2.8-2-3.2 2V5.8a2 2 0 0 1 2-2Z"/><path d="M9.5 9h5M9.5 12.5h5"/></svg>
                Audit Logs
            </button>
        </div>
    </header>

    <div class="cs-rp-panel active" id="csRpPanel-roles" role="tabpanel">
        <div class="cs-rp-card">
            <div class="cs-rp-card-head">
                <div>
                    <h2>Roles</h2>
                    <p>Create and manage roles to control permissions and access across the customer support workspace.</p>
                </div>
                <button type="button" class="cs-rp-btn primary" id="csRpOpenCreate">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Create custom role
                </button>
            </div>
            <div class="cs-rp-toolbar">
                <div class="cs-rp-search grow">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                    <input type="search" id="csRpRolesSearch" placeholder="Search roles..." aria-label="Search roles">
                </div>
            </div>
            <div class="cs-rp-inline" id="csRpCreateRolePanel">
                <h3>Create custom role</h3>
                <form id="csRpCreateRole" class="cs-rp-form-grid" method="post" action="<?= esc($createRoleUrl, 'attr') ?>">
                    <div class="cs-rp-field"><label for="csRpNewRoleName">Role name</label><input type="text" name="role_name" id="csRpNewRoleName" required placeholder="e.g. Escalation Lead"></div>
                    <div class="cs-rp-field" style="grid-column: span 2;"><label for="csRpNewRoleDesc">Description</label><input type="text" name="description" id="csRpNewRoleDesc" placeholder="What this role can do"></div>
                    <div class="cs-rp-form-actions">
                        <button type="button" class="cs-rp-btn" id="csRpCreateCancel">Cancel</button>
                        <button type="submit" class="cs-rp-btn primary" id="csRpCreateRoleButton">Create role</button>
                    </div>
                </form>
            </div>
            <div class="cs-rp-inline" id="csRpEditRole">
                <h3>Edit role</h3>
                <input type="hidden" id="csRpEditRoleId">
                <div class="cs-rp-form-grid">
                    <div class="cs-rp-field"><label for="csRpEditRoleName">Role name</label><input type="text" id="csRpEditRoleName" placeholder="Role name"></div>
                    <div class="cs-rp-field" style="grid-column: span 2;"><label for="csRpEditRoleDesc">Description</label><input type="text" id="csRpEditRoleDesc" placeholder="Description"></div>
                    <div class="cs-rp-form-actions">
                        <button type="button" class="cs-rp-btn" id="csRpEditRoleCancel">Cancel</button>
                        <button type="button" class="cs-rp-btn primary" id="csRpEditRoleSave">Save role</button>
                    </div>
                </div>
            </div>
            <div class="cs-rp-inline" id="csRpRoleConfirm"></div>
            <div class="cs-rp-table-wrap">
                <table class="cs-rp-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Key</th>
                            <th>Status</th>
                            <th>Type</th>
                            <th>Users</th>
                            <th>Permissions</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csRpRoles"><tr><td colspan="8">Loading roles...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="cs-rp-panel" id="csRpPanel-matrix" role="tabpanel">
        <div class="cs-rp-card">
            <div class="cs-rp-card-head">
                <div>
                    <h2>Permission Matrix</h2>
                    <p>Select a role, review grouped Customer Support permissions, then save changes for this company only.</p>
                    <p class="cs-rp-dirty" id="csRpMatrixDirty" hidden>You have unsaved permission changes.</p>
                </div>
            </div>
            <div class="cs-rp-inline" id="csRpUnsavedConfirm">
                <p>You have unsaved permission changes. Switch roles and discard them?</p>
                <div class="cs-rp-actions" style="margin-top:8px;">
                    <button type="button" class="cs-rp-btn primary" id="csRpDiscardSwitch">Discard and switch</button>
                    <button type="button" class="cs-rp-btn" id="csRpStayRole">Keep editing</button>
                </div>
            </div>
            <div class="cs-rp-matrix">
                <aside class="cs-rp-side" aria-label="Roles">
                    <div class="cs-rp-side-search">
                        <div class="cs-rp-search">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                            <input type="search" id="csRpRoleSearch" placeholder="Search roles..." aria-label="Search roles">
                        </div>
                    </div>
                    <div class="cs-rp-side-list" id="csRpMatrixRoles"></div>
                </aside>
                <div class="cs-rp-perms" aria-label="Permissions for selected role">
                    <div class="cs-rp-perms-head">
                        <div>
                            <h3 id="csRpMatrixRoleTitle">Select a role</h3>
                            <div id="csRpMatrixRoleMeta" class="cs-rp-muted" style="margin-top:4px;"></div>
                            <p class="cs-rp-feedback" id="csRpMatrixNote" style="margin-top:6px;"></p>
                        </div>
                        <button type="button" class="cs-rp-btn primary" id="csRpSaveMatrix">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5 9.2 17 19 7"/></svg>
                            Save Matrix
                        </button>
                    </div>
                    <div class="cs-rp-owner-banner" id="csRpOwnerBanner" hidden>Essential ownership permissions remain protected and cannot be modified. These permissions are required for workspace ownership and will always remain enabled.</div>
                    <div class="cs-rp-perms-tools">
                        <div class="cs-rp-search grow">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                            <input type="search" id="csRpPermSearch" placeholder="Search permissions..." aria-label="Search permissions">
                        </div>
                        <div class="cs-rp-field" style="min-width:180px;">
                            <label for="csRpPermCategory" class="visually-hidden" style="position:absolute;left:-9999px;">Category</label>
                            <select id="csRpPermCategory" aria-label="Filter permission categories">
                                <option value="">All categories</option>
                            </select>
                        </div>
                    </div>
                    <div class="cs-rp-perms-body" id="csRpMatrixPerms"></div>
                </div>
            </div>
            <p class="cs-rp-feedback" id="csRpMatrixFeedback"></p>
        </div>
    </div>

    <div class="cs-rp-panel" id="csRpPanel-access" role="tabpanel">
        <div class="cs-rp-card">
            <div class="cs-rp-card-head">
                <div>
                    <h2>Assign or change user role</h2>
                    <p>One active primary role per person per company-wide or branch scope. ERP application access is not granted here.</p>
                </div>
            </div>
            <form id="csRpAssign" method="post" action="<?= esc($assignApi, 'attr') ?>">
                <div class="cs-rp-form-grid">
                    <div class="cs-rp-field">
                        <label for="csRpPeople">Person</label>
                        <select name="person_id" id="csRpPeople" required></select>
                    </div>
                    <div class="cs-rp-field">
                        <label for="csRpRoleChoices">Role</label>
                        <select name="role_id" id="csRpRoleChoices" required></select>
                    </div>
                    <div class="cs-rp-field">
                        <label for="csRpScope">Scope</label>
                        <select id="csRpScope">
                            <option value="company">Company-wide</option>
                            <option value="branch">Branch</option>
                        </select>
                    </div>
                    <div class="cs-rp-field" id="csRpBranchField">
                        <label for="csRpBranchChoices">Branch</label>
                        <select name="branch_id" id="csRpBranchChoices"></select>
                    </div>
                </div>
                <div class="cs-rp-switch-row" id="csRpBranchAdminRow">
                    <div>
                        <strong>Appoint as Branch Admin</strong>
                        <span class="cs-rp-muted">Give extended permissions to manage this branch when authoritative branch validation is available.</span>
                    </div>
                    <button type="button" class="cs-rp-switch" id="csRpAsBranchAdmin" role="switch" aria-checked="false" aria-label="Appoint as Branch Admin"><span class="cs-rp-switch-thumb"></span></button>
                </div>
                <div class="cs-rp-form-actions" style="margin-top:12px;">
                    <button type="submit" class="cs-rp-btn primary" id="csRpPrimaryAssign">Assign role</button>
                    <button type="button" class="cs-rp-btn" id="csRpChangeButton" hidden>Change role</button>
                </div>
            </form>
            <div class="cs-rp-inline" id="csRpChangeConfirm"></div>
            <p class="cs-rp-feedback" id="csRpAccessHint"></p>
        </div>

        <div class="cs-rp-card">
            <div class="cs-rp-card-head">
                <div>
                    <h2>User Access</h2>
                    <p>Active role assignments for people visible in this workspace.</p>
                </div>
            </div>
            <div class="cs-rp-toolbar">
                <div class="cs-rp-search grow">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                    <input type="search" id="csRpAccessSearch" placeholder="Search users by name, email or role..." aria-label="Search user access">
                </div>
                <div class="cs-rp-field" style="min-width:160px;">
                    <label for="csRpAccessFilter" style="position:absolute;left:-9999px;">Filters</label>
                    <select id="csRpAccessFilter" aria-label="Filter assignments">
                        <option value="">All scopes</option>
                        <option value="company">Company-wide</option>
                        <option value="branch">Branch</option>
                        <option value="conflict">Same-scope conflicts</option>
                    </select>
                </div>
            </div>
            <div class="cs-rp-table-wrap">
                <table class="cs-rp-table">
                    <thead>
                        <tr>
                            <th>Person</th>
                            <th>Current role</th>
                            <th>Scope</th>
                            <th>Branch</th>
                            <th>Assigned on</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csRpAccess"><tr><td colspan="7">Loading user access...</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="cs-rp-panel" id="csRpPanel-audit" role="tabpanel">
        <div class="cs-rp-card">
            <div class="cs-rp-card-head">
                <div>
                    <h2>Audit Logs</h2>
                    <p>Human-readable access events stored for this company. Counts reflect the loaded audit set only.</p>
                </div>
            </div>
            <div class="cs-rp-metrics" id="csRpAuditMetrics"></div>
            <div class="cs-rp-filters">
                <div class="cs-rp-field"><label for="csRpAuditFrom">From</label><input type="date" id="csRpAuditFrom"></div>
                <div class="cs-rp-field"><label for="csRpAuditTo">To</label><input type="date" id="csRpAuditTo"></div>
                <div class="cs-rp-field"><label for="csRpAuditActor">Actor</label><select id="csRpAuditActor"><option value="">All actors</option></select></div>
                <div class="cs-rp-field"><label for="csRpAuditAction">Action type</label><select id="csRpAuditAction"><option value="">All actions</option></select></div>
                <div class="cs-rp-field"><label for="csRpAuditScope">Scope</label><select id="csRpAuditScope"><option value="">All scopes</option></select></div>
                <div class="cs-rp-field">
                    <label for="csRpAuditSearch">Search</label>
                    <div class="cs-rp-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                        <input type="search" id="csRpAuditSearch" placeholder="Search audit logs...">
                    </div>
                </div>
            </div>
            <div class="cs-rp-toolbar" style="margin-top:-4px;">
                <button type="button" class="cs-rp-btn" id="csRpAuditReset">Reset</button>
                <button type="button" class="cs-rp-btn primary" id="csRpAuditApply">Apply filters</button>
            </div>
            <div class="cs-rp-table-wrap">
                <table class="cs-rp-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Scope</th>
                            <th>Result</th>
                            <th>Details</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="csRpAudit"><tr><td colspan="8">Loading audit logs...</td></tr></tbody>
                </table>
            </div>
            <div class="cs-rp-pager">
                <span class="cs-rp-muted" id="csRpAuditPageInfo"></span>
                <div class="cs-rp-actions">
                    <button type="button" class="cs-rp-btn" id="csRpAuditPrev">Previous</button>
                    <button type="button" class="cs-rp-btn" id="csRpAuditNext">Next</button>
                </div>
            </div>
        </div>
    </div>

    <div class="cs-rp-toast" id="csRpMessage" role="status" aria-live="polite"></div>
</section>
<script>
(function () {
    function sameOriginUrl(url) {
        if (!url) return '';
        try {
            var value = String(url);
            if (value.charAt(0) === '/' || value.indexOf('://') === -1) {
                return value;
            }
            var parsed = document.createElement('a');
            parsed.href = value;
            var path = parsed.pathname || '';
            var search = parsed.search || '';
            var here = window.location.pathname || '';
            if (here.indexOf('/index.php/') !== -1 && path.indexOf('/index.php/') === -1 && path.indexOf('/customer-support/') === 0) {
                path = '/index.php' + path;
            }
            return path + search;
        } catch (err) {
            return String(url || '');
        }
    }
    var endpoint = sameOriginUrl(<?= json_encode($endpoint) ?>);
    var assignApi = sameOriginUrl(<?= json_encode($assignApi) ?>);
    var changeApi = sameOriginUrl(<?= json_encode($changeApi) ?>);
    var revokeApi = sameOriginUrl(<?= json_encode($revokeApi) ?>);
    var branchAssignApi = sameOriginUrl(<?= json_encode($branchAssignApi) ?>);
    var createRoleUrl = sameOriginUrl(<?= json_encode($createRoleUrl) ?>);
    var matrixSaveUrl = sameOriginUrl(<?= json_encode($matrixSaveUrl) ?>);
    var roleUpdateUrl = sameOriginUrl(<?= json_encode($roleUpdateUrl) ?>);
    var roleSuspendUrl = sameOriginUrl(<?= json_encode($roleSuspendUrl) ?>);
    var roleReactivateUrl = sameOriginUrl(<?= json_encode($roleReactivateUrl) ?>);
    var roleArchiveUrl = sameOriginUrl(<?= json_encode($roleArchiveUrl) ?>);
    var token = document.querySelector('input[name="rise_csrf_token"]');
    var state = {
        caps: {},
        roles: [],
        groups: [],
        matrix: {},
        assignments: [],
        people: [],
        branches: [],
        audit: [],
        auditView: [],
        peopleById: {},
        peopleByFactor: {},
        selectedRoleId: null,
        dirty: false,
        pendingRoleId: null,
        roleFilter: '',
        rolesListFilter: '',
        permFilter: '',
        permCategory: '',
        accessFilter: '',
        accessSearch: '',
        openGroups: {},
        pendingChange: null,
        auditPage: 1,
        auditPageSize: 20,
        branchAdminOn: false
    };

    function svg(path) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
    }
    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function show(message, ok) {
        var node = document.getElementById('csRpMessage');
        if (!node) return;
        if (!message) { node.className = 'cs-rp-toast'; node.textContent = ''; return; }
        node.className = 'cs-rp-toast show ' + (ok ? 'ok' : 'err');
        node.textContent = message;
        window.clearTimeout(show._t);
        show._t = window.setTimeout(function () { node.className = 'cs-rp-toast'; }, 5000);
    }
    function matrixFeedback(message, ok) {
        var node = document.getElementById('csRpMatrixFeedback');
        if (!node) return;
        node.className = 'cs-rp-feedback ' + (ok ? 'ok' : (message ? 'warn' : ''));
        node.textContent = message || '';
    }
    function csrfValue() {
        if (token && token.value) return token.value;
        if (window.csPersonal && window.csPersonal.csrfHash) return window.csPersonal.csrfHash;
        return '';
    }
    function postForm(url, fields) {
        var body = new FormData();
        Object.keys(fields || {}).forEach(function (key) { body.append(key, fields[key]); });
        var csrf = csrfValue();
        if (csrf) body.append('rise_csrf_token', csrf);
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        }).then(function (res) {
            return res.json().then(function (json) { return { ok: res.ok, body: json }; });
        });
    }
    function fillSelect(select, rows, label, emptyLabel) {
        if (!select) return;
        select.innerHTML = '';
        if (emptyLabel) {
            var blank = document.createElement('option');
            blank.value = '';
            blank.textContent = emptyLabel;
            select.appendChild(blank);
        }
        rows.forEach(function (row) {
            var option = document.createElement('option');
            option.value = row.id;
            option.textContent = label(row);
            select.appendChild(option);
        });
    }
    function roleById(id) {
        for (var i = 0; i < state.roles.length; i++) {
            if (String(state.roles[i].id) === String(id)) return state.roles[i];
        }
        return null;
    }
    function branchName(id) {
        var bid = parseInt(id, 10) || 0;
        if (!bid) return '-';
        for (var i = 0; i < state.branches.length; i++) {
            if (parseInt(state.branches[i].id, 10) === bid) {
                return state.branches[i].name || ('Branch ' + bid);
            }
        }
        return 'Branch ' + bid;
    }
    function initials(name) {
        var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return '?';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
    }
    function activeRolesForAssign() {
        return state.roles.filter(function (role) {
            return String(role.status || 'Active').toLowerCase() === 'active';
        });
    }
    function selectedKeys() {
        return state.matrix[String(state.selectedRoleId)] || state.matrix[state.selectedRoleId] || [];
    }
    function lockedKeysForRole(role) {
        return (role && role.locked_permission_keys) ? role.locked_permission_keys : [];
    }
    function currentCheckedKeys() {
        var switches = document.querySelectorAll('#csRpMatrixPerms button[data-perm-toggle]');
        var keys = [];
        var role = roleById(state.selectedRoleId);
        var locked = lockedKeysForRole(role);
        locked.forEach(function (key) { if (keys.indexOf(key) === -1) keys.push(key); });
        for (var i = 0; i < switches.length; i++) {
            var on = switches[i].getAttribute('aria-checked') === 'true' || switches[i].getAttribute('data-locked') === '1';
            if (on && keys.indexOf(switches[i].value) === -1) keys.push(switches[i].value);
        }
        return keys;
    }
    function sameKeySet(a, b) {
        if (!a || !b || a.length !== b.length) return false;
        var left = a.slice().sort();
        var right = b.slice().sort();
        for (var i = 0; i < left.length; i++) {
            if (String(left[i]) !== String(right[i])) return false;
        }
        return true;
    }
    function setDirty(flag) {
        state.dirty = !!flag;
        var dirty = document.getElementById('csRpMatrixDirty');
        if (dirty) dirty.hidden = !state.dirty;
    }
    function closeConfirm() {
        var box = document.getElementById('csRpUnsavedConfirm');
        if (box) box.classList.remove('open');
        state.pendingRoleId = null;
    }
    function openConfirm(nextRoleId) {
        state.pendingRoleId = nextRoleId;
        var box = document.getElementById('csRpUnsavedConfirm');
        if (box) box.classList.add('open');
    }
    function activateTab(name) {
        document.querySelectorAll('.cs-rp-tabs button').forEach(function (item) {
            var on = item.getAttribute('data-panel') === name;
            item.classList.toggle('active', on);
            item.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.querySelectorAll('.cs-rp-panel').forEach(function (panel) {
            panel.classList.toggle('active', panel.id === 'csRpPanel-' + name);
        });
    }
    function canEditSelectedRole() {
        var role = roleById(state.selectedRoleId);
        if (!role) return false;
        if (!state.caps.can_manage_permissions) return false;
        if (role.matrix_editable === false) return false;
        return true;
    }
    function roleIcon(role) {
        var key = String(role.role_key || '').toLowerCase();
        if (key === 'owner') return svg('<path d="M5 17.5 7.2 8l3.3 4.2L12 6.5l1.5 5.7L16.8 8 19 17.5Z"/><path d="M4.5 17.5h15"/>');
        if (key.indexOf('branch') !== -1) return svg('<path d="M4 20.5V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v14.5"/><path d="M14 10.5h4a2 2 0 0 1 2 2v8"/><path d="M3 20.5h18"/>');
        return svg('<path d="M12 3.2 5.2 6v6.1c0 4.1 2.9 7.7 6.8 8.7 3.9-1 6.8-4.6 6.8-8.7V6L12 3.2Z"/>');
    }
    function closeMenus() {
        document.querySelectorAll('.cs-rp-menu.open').forEach(function (m) { m.classList.remove('open'); });
    }
    function renderRoleTable() {
        var roleBody = document.getElementById('csRpRoles');
        if (!roleBody) return;
        roleBody.innerHTML = '';
        var needle = String(state.rolesListFilter || '').toLowerCase().trim();
        var roles = state.roles.filter(function (role) {
            if (!needle) return true;
            return ((role.role_name || '') + ' ' + (role.role_key || '') + ' ' + (role.description || '')).toLowerCase().indexOf(needle) !== -1;
        });
        if (!roles.length) {
            roleBody.innerHTML = '<tr><td colspan="8"><div class="cs-rp-empty">No roles match this search.</div></td></tr>';
            return;
        }
        roles.forEach(function (role) {
            var granted = (state.matrix[role.id] || []).length || (role.permission_count || 0);
            var users = role.assignment_count || 0;
            var status = String(role.status || 'Active');
            var suspended = status.toLowerCase() === 'inactive';
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td><div class="cs-rp-role-cell"><span class="cs-rp-role-ico">' + roleIcon(role) + '</span><span><strong>'
                + esc(role.role_name || role.role_key) + '</strong></span></div></td>'
                + '<td><span class="cs-rp-mono">' + esc(role.role_key || '') + '</span></td>'
                + '<td><span class="cs-rp-badge ' + (suspended ? 'danger' : 'success') + '"><span class="cs-rp-dot' + (suspended ? ' off' : '') + '"></span>'
                + (suspended ? 'Suspended' : 'Active') + '</span></td>'
                + '<td><span class="cs-rp-badge ' + (role.is_system ? 'system' : 'custom') + '">'
                + (role.is_system ? 'System' : 'Custom') + '</span></td>'
                + '<td>' + users + '</td>'
                + '<td>' + granted + '</td>'
                + '<td><span class="cs-rp-muted">' + esc(role.description || '-') + '</span></td>';
            var actions = document.createElement('td');
            actions.className = 'cs-rp-actions';
            function addBtn(label, title, handler, className, path) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cs-rp-btn' + (className ? ' ' + className : '');
                btn.title = title || label;
                btn.innerHTML = path ? svg(path) + '<span>' + esc(label) + '</span>' : esc(label);
                if (className && className.indexOf('icon') !== -1) btn.innerHTML = svg(path);
                btn.addEventListener('click', handler);
                actions.appendChild(btn);
            }
            addBtn('View', 'View permissions', function () {
                state.selectedRoleId = String(role.id);
                setDirty(false);
                activateTab('matrix');
                renderMatrix();
            }, 'icon', '<path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.6"/>');
            if (role.can_edit) {
                addBtn('Edit', 'Edit role', function () { openEditRole(role); }, 'icon', '<path d="M4 20h4.2L18.8 9.4a2.1 2.1 0 0 0 0-3L17.6 5.2a2.1 2.1 0 0 0-3 0L4 15.8V20Z"/><path d="m13.4 6.8 3.8 3.8"/>');
            }
            var menu = document.createElement('div');
            menu.className = 'cs-rp-menu';
            var more = document.createElement('button');
            more.type = 'button';
            more.className = 'cs-rp-btn icon';
            more.title = 'More actions';
            more.innerHTML = svg('<circle cx="12" cy="5.5" r="1.2" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.2" fill="currentColor" stroke="none"/><circle cx="12" cy="18.5" r="1.2" fill="currentColor" stroke="none"/>');
            var panel = document.createElement('div');
            panel.className = 'cs-rp-menu-panel';
            function addMenu(label, handler, danger) {
                var b = document.createElement('button');
                b.type = 'button';
                b.textContent = label;
                if (danger) b.className = 'danger';
                b.addEventListener('click', function () { closeMenus(); handler(); });
                panel.appendChild(b);
            }
            addMenu('View employees', function () {
                activateTab('access');
                state.accessSearch = role.role_name || role.role_key || '';
                var search = document.getElementById('csRpAccessSearch');
                if (search) search.value = state.accessSearch;
                renderAccess();
                show('Filtered User Access for "' + (role.role_name || role.role_key) + '".', true);
            });
            addMenu('View permissions', function () {
                state.selectedRoleId = String(role.id);
                setDirty(false);
                activateTab('matrix');
                renderMatrix();
            });
            if (role.can_suspend) addMenu('Suspend role', function () { confirmRoleAction('suspend', role); });
            if (role.can_reactivate) addMenu('Reactivate role', function () { confirmRoleAction('reactivate', role); });
            if (role.can_archive) addMenu('Archive role', function () { confirmRoleAction('archive', role); }, true);
            if (!panel.children.length) {
                addMenu('No additional actions', function () {}, false);
                panel.querySelector('button').disabled = true;
            }
            more.addEventListener('click', function (e) {
                e.stopPropagation();
                var open = menu.classList.contains('open');
                closeMenus();
                if (!open) menu.classList.add('open');
            });
            menu.appendChild(more);
            menu.appendChild(panel);
            actions.appendChild(menu);
            tr.appendChild(actions);
            roleBody.appendChild(tr);
        });
    }
    function openEditRole(role) {
        document.getElementById('csRpCreateRolePanel').classList.remove('open');
        var drawer = document.getElementById('csRpEditRole');
        document.getElementById('csRpEditRoleId').value = role.id;
        document.getElementById('csRpEditRoleName').value = role.role_name || '';
        document.getElementById('csRpEditRoleName').disabled = !!role.is_system;
        document.getElementById('csRpEditRoleDesc').value = role.description || '';
        drawer.classList.add('open');
        drawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    function confirmRoleAction(action, role) {
        var box = document.getElementById('csRpRoleConfirm');
        var count = role.assignment_count || 0;
        var message = '';
        if (action === 'suspend') {
            message = 'Suspend "' + (role.role_name || role.role_key) + '" for this company?'
                + (count ? ' ' + count + ' active assignment(s) will stop receiving permissions from this role until reactivation.' : '');
        } else if (action === 'reactivate') {
            message = 'Reactivate "' + (role.role_name || role.role_key) + '" for this company?';
        } else {
            message = 'Archive "' + (role.role_name || role.role_key) + '"?'
                + (count ? ' This role still has ' + count + ' active assignment(s). Reassign or revoke them first if archive is blocked.' : ' Historical rows are preserved.');
        }
        box.className = 'cs-rp-inline open';
        box.innerHTML = '<h3>Confirm</h3><p>' + esc(message) + '</p><div class="cs-rp-actions" style="margin-top:8px;">'
            + '<button type="button" class="cs-rp-btn primary" id="csRpRoleConfirmYes">Confirm</button>'
            + '<button type="button" class="cs-rp-btn" id="csRpRoleConfirmNo">Cancel</button></div>';
        document.getElementById('csRpRoleConfirmYes').addEventListener('click', function () {
            var url = action === 'suspend' ? roleSuspendUrl : (action === 'reactivate' ? roleReactivateUrl : roleArchiveUrl);
            postForm(url, { role_id: role.id }).then(function (result) {
                if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'Role action failed.');
                box.classList.remove('open');
                show((result.body.data && result.body.data.message) || result.body.message || 'Role updated.', true);
                return reload({ selectRoleId: state.selectedRoleId });
            }).catch(function (err) { show(err.message || 'Role action failed.'); });
        });
        document.getElementById('csRpRoleConfirmNo').addEventListener('click', function () { box.classList.remove('open'); });
    }
    function renderMatrixRoles() {
        var list = document.getElementById('csRpMatrixRoles');
        if (!list) return;
        var needle = String(state.roleFilter || '').toLowerCase().trim();
        var roles = state.roles.filter(function (role) {
            if (!needle) return true;
            return ((role.role_name || '') + ' ' + (role.role_key || '')).toLowerCase().indexOf(needle) !== -1;
        });
        if (!roles.length) {
            list.innerHTML = '<div class="cs-rp-empty" style="margin:10px;">No roles match this search.</div>';
            return;
        }
        list.innerHTML = roles.map(function (role) {
            var active = String(role.id) === String(state.selectedRoleId) ? ' active' : '';
            var count = (state.matrix[role.id] || []).length || (role.permission_count || 0);
            var status = String(role.status || 'Active').toLowerCase() === 'inactive' ? 'Suspended' : 'Active';
            return '<button type="button" class="cs-rp-side-item' + active + '" data-select-role="' + esc(role.id) + '">'
                + '<div class="top"><span class="cs-rp-role-ico" style="width:28px;height:28px;">' + roleIcon(role) + '</span>'
                + '<strong>' + esc(role.role_name || role.role_key) + '</strong></div>'
                + '<div class="meta"><span class="cs-rp-badge ' + (role.is_system ? 'system' : 'custom') + '">'
                + (role.is_system ? 'System' : 'Custom') + '</span>'
                + '<span class="cs-rp-badge ' + (status === 'Suspended' ? 'danger' : 'success') + '"><span class="cs-rp-dot'
                + (status === 'Suspended' ? ' off' : '') + '"></span>' + status + '</span>'
                + '<span class="cs-rp-badge">' + count + ' perms</span></div></button>';
        }).join('');
        list.querySelectorAll('[data-select-role]').forEach(function (button) {
            button.addEventListener('click', function () { requestSelectRole(button.getAttribute('data-select-role')); });
        });
    }
    function renderCategoryOptions() {
        var select = document.getElementById('csRpPermCategory');
        if (!select) return;
        var current = state.permCategory || '';
        select.innerHTML = '<option value="">All categories</option>';
        state.groups.forEach(function (group) {
            var opt = document.createElement('option');
            opt.value = group.module_name || group.module_key || '';
            opt.textContent = group.module_name || group.module_key || 'Permissions';
            if (opt.value === current) opt.selected = true;
            select.appendChild(opt);
        });
    }
    function renderMatrixPermissions() {
        var box = document.getElementById('csRpMatrixPerms');
        var note = document.getElementById('csRpMatrixNote');
        var save = document.getElementById('csRpSaveMatrix');
        var title = document.getElementById('csRpMatrixRoleTitle');
        var meta = document.getElementById('csRpMatrixRoleMeta');
        var banner = document.getElementById('csRpOwnerBanner');
        if (!box) return;
        var role = roleById(state.selectedRoleId);
        if (!role) {
            box.innerHTML = '<div class="cs-rp-empty">Select a role to review its permissions.</div>';
            if (note) note.textContent = '';
            if (title) title.textContent = 'Select a role';
            if (meta) meta.innerHTML = '';
            if (save) save.disabled = true;
            if (banner) banner.hidden = true;
            return;
        }
        var editable = canEditSelectedRole();
        var lockedKeys = lockedKeysForRole(role);
        var count = (state.matrix[role.id] || []).length || (role.permission_count || 0);
        var status = String(role.status || 'Active').toLowerCase() === 'inactive' ? 'Suspended' : 'Active';
        if (title) title.textContent = role.role_name || role.role_key || 'Role';
        if (meta) {
            meta.innerHTML = '<span class="cs-rp-badge ' + (role.is_system ? 'system' : 'custom') + '">'
                + (role.is_system ? 'System' : 'Custom') + '</span> '
                + '<span class="cs-rp-badge ' + (status === 'Suspended' ? 'danger' : 'success') + '">' + status + '</span> '
                + '<span class="cs-rp-badge">' + count + ' perms</span>'
                + (role.description ? '<div style="margin-top:6px;">' + esc(role.description) + '</div>' : '');
        }
        if (banner) banner.hidden = !(lockedKeys.length > 0);
        if (note) {
            if (!state.caps.can_manage_permissions) {
                note.textContent = 'Branch Admins may view the matrix. Permission changes require permission.manage and company-wide authority.';
            } else if (!editable) {
                note.textContent = 'Role "' + (role.role_name || role.role_key) + '" is not editable right now.';
            } else if (role.is_system) {
                note.textContent = 'Editing built-in role "' + (role.role_name || role.role_key) + '" for this company only.'
                    + (lockedKeys.length ? ' Essential ownership permissions stay protected.' : '');
            } else {
                note.textContent = 'Editing permissions for "' + (role.role_name || role.role_key) + '". Save updates only this company.';
            }
        }
        if (save) save.disabled = !editable;
        var selected = selectedKeys();
        var needle = String(state.permFilter || '').toLowerCase().trim();
        var category = String(state.permCategory || '');
        if (!state.groups.length) {
            box.innerHTML = '<div class="cs-rp-empty">No Customer Support permissions are available.</div>';
            return;
        }
        var html = '';
        var any = false;
        state.groups.forEach(function (group, index) {
            var groupName = group.module_name || group.module_key || 'Permissions';
            if (category && groupName !== category) return;
            var items = (group.items || []).filter(function (perm) {
                if (!needle) return true;
                return ((perm.permission_name || '') + ' ' + (perm.permission_key || '') + ' ' + (perm.description || '')).toLowerCase().indexOf(needle) !== -1;
            });
            if (!items.length) return;
            any = true;
            var key = group.module_key || ('g' + index);
            var open = state.openGroups[key] !== false && (index === 0 || !!needle || !!category || state.openGroups[key] === true);
            if (state.openGroups[key] === undefined && index === 0) state.openGroups[key] = true;
            html += '<div class="cs-rp-group' + (open ? ' open' : '') + '" data-group="' + esc(key) + '">'
                + '<button type="button" class="cs-rp-group-head" data-toggle-group="' + esc(key) + '">'
                + '<span>' + esc(groupName) + '</span><span class="cs-rp-badge">' + items.length
                + (items.length === 1 ? ' permission' : ' permissions') + '</span></button>'
                + '<div class="cs-rp-group-body"><div class="cs-rp-perm-table">'
                + '<div class="cs-rp-perm-thead" aria-hidden="true"><span>Permission</span><span>Description</span><span>Access</span></div>'
                + items.map(function (perm) {
                    var pkey = perm.permission_key || '';
                    var locked = lockedKeys.indexOf(pkey) !== -1;
                    var on = locked || selected.indexOf(pkey) !== -1;
                    var disabled = !editable || locked;
                    var required = locked
                        ? '<span class="cs-rp-required" title="Essential ownership permission">'
                            + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                            + '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>'
                            + 'Required</span>'
                        : '';
                    return '<div class="cs-rp-perm-row">'
                        + '<div class="cs-rp-perm-name"><strong>' + esc(perm.permission_name || pkey) + '</strong>'
                        + required
                        + '<div class="cs-rp-perm-key">' + esc(pkey) + '</div></div>'
                        + '<div class="cs-rp-perm-desc">' + esc(perm.description || '') + '</div>'
                        + '<div class="cs-rp-perm-access">'
                        + '<button type="button" class="cs-rp-switch" role="switch" data-perm-toggle value="' + esc(pkey) + '"'
                        + ' aria-checked="' + (on ? 'true' : 'false') + '"' + (disabled ? ' disabled' : '')
                        + (locked ? ' data-locked="1"' : '')
                        + ' aria-label="' + esc((perm.permission_name || pkey) + (locked ? ' (required)' : '') + ' permission') + '">'
                        + '<span class="cs-rp-switch-thumb"></span></button></div></div>';
                }).join('') + '</div></div></div>';
        });
        box.innerHTML = any ? html : '<div class="cs-rp-empty">No permissions match this filter.</div>';
        box.querySelectorAll('[data-toggle-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-toggle-group');
                var group = btn.closest('.cs-rp-group');
                if (!group) return;
                var willOpen = !group.classList.contains('open');
                state.openGroups[key] = willOpen;
                group.classList.toggle('open', willOpen);
            });
        });
        function flipToggle(toggle) {
            if (!toggle || toggle.disabled) return;
            var next = toggle.getAttribute('aria-checked') !== 'true';
            toggle.setAttribute('aria-checked', next ? 'true' : 'false');
            setDirty(!sameKeySet(currentCheckedKeys(), selectedKeys()));
            matrixFeedback('', true);
        }
        box.querySelectorAll('[data-perm-toggle]').forEach(function (toggle) {
            toggle.addEventListener('click', function () { flipToggle(toggle); });
            toggle.addEventListener('keydown', function (event) {
                if (event.key === ' ' || event.key === 'Enter') {
                    event.preventDefault();
                    flipToggle(toggle);
                }
            });
        });
    }
    function renderMatrix() {
        if (!state.selectedRoleId && state.roles.length) state.selectedRoleId = String(state.roles[0].id);
        renderMatrixRoles();
        renderCategoryOptions();
        renderMatrixPermissions();
    }
    function requestSelectRole(roleId) {
        if (String(roleId) === String(state.selectedRoleId)) return;
        if (state.dirty) { openConfirm(roleId); return; }
        selectRole(roleId);
    }
    function selectRole(roleId) {
        closeConfirm();
        state.selectedRoleId = String(roleId);
        setDirty(false);
        matrixFeedback('', true);
        renderMatrix();
    }
    function findSameScopeAssignment(personId, branchId) {
        var bid = parseInt(branchId, 10) || 0;
        for (var i = 0; i < state.assignments.length; i++) {
            var row = state.assignments[i];
            if (parseInt(row.person_id, 10) !== parseInt(personId, 10)) continue;
            var rowBranch = parseInt(row.branch_id, 10) || 0;
            if (rowBranch === bid) return row;
        }
        return null;
    }
    function updateAssignPrimaryAction() {
        var person = document.getElementById('csRpPeople');
        var scope = document.getElementById('csRpScope');
        var branch = document.getElementById('csRpBranchChoices');
        var primary = document.getElementById('csRpPrimaryAssign');
        var change = document.getElementById('csRpChangeButton');
        var hint = document.getElementById('csRpAccessHint');
        if (!primary) return;
        var personId = person ? person.value : '';
        var branchId = (scope && scope.value === 'branch' && branch) ? branch.value : '';
        var existing = personId ? findSameScopeAssignment(personId, branchId) : null;
        if (existing) {
            primary.hidden = true;
            if (change) { change.hidden = false; change.className = 'cs-rp-btn primary'; }
            if (hint) hint.textContent = 'This person already has an active role in this scope. Use Change role to replace it.';
        } else {
            primary.hidden = false;
            primary.textContent = 'Assign role';
            if (change) { change.hidden = true; change.className = 'cs-rp-btn'; }
            if (hint) hint.textContent = '';
        }
    }
    function syncScopeUi() {
        var scope = document.getElementById('csRpScope');
        var branchField = document.getElementById('csRpBranchField');
        var branch = document.getElementById('csRpBranchChoices');
        var adminRow = document.getElementById('csRpBranchAdminRow');
        var isBranch = scope && scope.value === 'branch';
        if (branchField) branchField.style.display = isBranch ? '' : 'none';
        if (!isBranch && branch) branch.value = '';
        if (adminRow) adminRow.style.display = isBranch ? '' : 'none';
        if (!isBranch) setBranchAdmin(false);
        updateAssignPrimaryAction();
    }
    function setBranchAdmin(on) {
        state.branchAdminOn = !!on && !!state.caps.can_appoint_branch_admin;
        var btn = document.getElementById('csRpAsBranchAdmin');
        if (btn) {
            btn.setAttribute('aria-checked', state.branchAdminOn ? 'true' : 'false');
            btn.disabled = !state.caps.can_appoint_branch_admin;
        }
    }
    function actorLabel(actorId) {
        if (!actorId) return 'system';
        var byFactor = state.peopleByFactor[String(actorId)];
        if (byFactor) return byFactor.display_name || byFactor.work_email || String(actorId);
        var byId = state.peopleById[String(actorId)];
        if (byId) return byId.display_name || byId.work_email || String(actorId);
        return String(actorId);
    }
    function renderAccess() {
        var accessBody = document.getElementById('csRpAccess');
        accessBody.innerHTML = '';
        var needle = String(state.accessSearch || '').toLowerCase().trim();
        var filter = String(state.accessFilter || '');
        var rows = state.assignments.filter(function (row) {
            if (filter === 'company' && (parseInt(row.branch_id, 10) || 0) > 0) return false;
            if (filter === 'branch' && !(parseInt(row.branch_id, 10) > 0)) return false;
            if (filter === 'conflict' && !row.same_scope_conflict) return false;
            if (!needle) return true;
            return ((row.display_name || '') + ' ' + (row.work_email || '') + ' ' + (row.role_name || '') + ' ' + (row.role_key || '')).toLowerCase().indexOf(needle) !== -1;
        });
        if (!rows.length) {
            accessBody.innerHTML = '<tr><td colspan="7"><div class="cs-rp-empty">No matching role assignments.</div></td></tr>';
            return;
        }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            var scopeLabel = (parseInt(row.branch_id, 10) > 0) ? 'Branch' : 'Company-wide';
            var assignedBy = actorLabel(row.assigned_by_id);
            var when = row.assigned_at || '-';
            tr.innerHTML =
                '<td><div class="cs-rp-person"><span class="cs-rp-avatar">' + esc(initials(row.display_name)) + '</span><span><strong>'
                + esc(row.display_name || ('Person ' + row.person_id)) + '</strong>'
                + (row.work_email ? '<div class="cs-rp-muted">' + esc(row.work_email) + '</div>' : '') + '</span></div></td>'
                + '<td><div class="cs-rp-role-cell"><span class="cs-rp-role-ico" style="width:28px;height:28px;">'
                + roleIcon({ role_key: row.role_key }) + '</span><span><strong>' + esc(row.role_name || row.role_key || '-')
                + '</strong> <span class="cs-rp-badge system">Primary</span></span></div></td>'
                + '<td>' + esc(scopeLabel) + '</td>'
                + '<td>' + esc(branchName(row.branch_id)) + '</td>'
                + '<td><div>' + esc(when) + '</div><div class="cs-rp-muted">by ' + esc(assignedBy) + '</div></td>'
                + '<td>' + (row.same_scope_conflict
                    ? '<span class="cs-rp-badge warn">Conflict</span>'
                    : '<span class="cs-rp-badge success"><span class="cs-rp-dot"></span>Active</span>') + '</td>';
            var action = document.createElement('td');
            action.className = 'cs-rp-actions';
            if (state.caps.can_manage_roles) {
                var change = document.createElement('button');
                change.type = 'button';
                change.className = 'cs-rp-btn';
                change.innerHTML = svg('<path d="M4 20h4.2L18.8 9.4a2.1 2.1 0 0 0 0-3L17.6 5.2a2.1 2.1 0 0 0-3 0L4 15.8V20Z"/>') + '<span>Change role</span>';
                change.addEventListener('click', function () {
                    document.getElementById('csRpPeople').value = row.person_id;
                    var scope = document.getElementById('csRpScope');
                    if (scope) scope.value = (parseInt(row.branch_id, 10) > 0) ? 'branch' : 'company';
                    syncScopeUi();
                    document.getElementById('csRpBranchChoices').value = row.branch_id || '';
                    document.getElementById('csRpRoleChoices').value = row.role_id;
                    updateAssignPrimaryAction();
                    showChangePrompt(row);
                    document.getElementById('csRpAssign').scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                action.appendChild(change);
                if (row.user_role_id) {
                    var revoke = document.createElement('button');
                    revoke.type = 'button';
                    revoke.className = 'cs-rp-btn danger';
                    revoke.innerHTML = svg('<path d="M5 7h14M10 7V5.8A1.8 1.8 0 0 1 11.8 4h.4A1.8 1.8 0 0 1 14 5.8V7M8.5 7l.7 11.2a1.6 1.6 0 0 0 1.6 1.5h2.4a1.6 1.6 0 0 0 1.6-1.5L15.5 7"/>') + '<span>Revoke</span>';
                    revoke.addEventListener('click', function () {
                        var box = document.getElementById('csRpChangeConfirm');
                        box.className = 'cs-rp-inline open';
                        box.innerHTML = '<h3>Revoke assignment</h3><p>Revoke <strong>' + esc(row.role_name || 'role')
                            + '</strong> from <strong>' + esc(row.display_name || 'employee') + '</strong>? ERP access is not changed.</p>'
                            + '<div class="cs-rp-actions" style="margin-top:8px;"><button type="button" class="cs-rp-btn danger" id="csRpRevokeYes">Revoke</button>'
                            + '<button type="button" class="cs-rp-btn" id="csRpRevokeNo">Cancel</button></div>';
                        document.getElementById('csRpRevokeYes').addEventListener('click', function () {
                            postForm(revokeApi, { user_role_id: row.user_role_id }).then(function (result) {
                                if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'Revoke failed.');
                                box.classList.remove('open');
                                show('Local role revoked. ERP access was not changed.', true);
                                return reload({ selectRoleId: state.selectedRoleId });
                            }).catch(function (err) { show(err.message || 'Revoke failed.'); });
                        });
                        document.getElementById('csRpRevokeNo').addEventListener('click', function () { box.classList.remove('open'); });
                    });
                    action.appendChild(revoke);
                }
            } else {
                action.innerHTML = '<span class="cs-rp-muted">Read only</span>';
            }
            tr.appendChild(action);
            accessBody.appendChild(tr);
        });
    }
    function showChangePrompt(current) {
        var box = document.getElementById('csRpChangeConfirm');
        var roleSelect = document.getElementById('csRpRoleChoices');
        var newRoleId = roleSelect ? roleSelect.value : '';
        var newRole = roleById(newRoleId);
        state.pendingChange = {
            person_id: current.person_id,
            branch_id: current.branch_id || 0,
            role_id: newRoleId
        };
        box.className = 'cs-rp-inline open';
        box.innerHTML = '<h3>Change role</h3><p>Change <strong>' + esc(current.display_name || 'employee') + '</strong> from <strong>'
            + esc(current.role_name || 'current role') + '</strong> to <strong>'
            + esc((newRole && newRole.role_name) || 'selected role') + '</strong> in '
            + esc(current.branch_id ? ('branch ' + branchName(current.branch_id)) : 'company-wide')
            + ' scope? The previous same-scope assignment will be deactivated.</p>'
            + '<div class="cs-rp-actions" style="margin-top:8px;"><button type="button" class="cs-rp-btn primary" id="csRpChangeYes">Confirm change</button>'
            + '<button type="button" class="cs-rp-btn" id="csRpChangeNo">Cancel</button></div>';
        document.getElementById('csRpChangeYes').addEventListener('click', function () {
            postForm(changeApi, state.pendingChange).then(function (result) {
                if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'Change failed.');
                box.classList.remove('open');
                show((result.body.data && result.body.data.message) || 'Local role changed.', true);
                return reload({ selectRoleId: state.selectedRoleId });
            }).catch(function (err) { show(err.message || 'Change failed.'); });
        });
        document.getElementById('csRpChangeNo').addEventListener('click', function () {
            box.classList.remove('open');
            state.pendingChange = null;
        });
    }

    function parseJsonSafe(raw) {
        if (!raw) return null;
        if (typeof raw === 'object') return raw;
        try { return JSON.parse(String(raw)); } catch (e) { return null; }
    }
    function sanitizePayload(obj) {
        if (!obj || typeof obj !== 'object') return obj;
        var out = Array.isArray(obj) ? [] : {};
        Object.keys(obj).forEach(function (key) {
            var lower = String(key).toLowerCase();
            if (/(password|token|secret|credential|authorization|cookie|api[_-]?key)/.test(lower)) {
                out[key] = '[redacted]';
                return;
            }
            var val = obj[key];
            out[key] = (val && typeof val === 'object') ? sanitizePayload(val) : val;
        });
        return out;
    }
    function humanizeAction(action) {
        var a = String(action || '');
        var map = {
            'role.created': 'Created Role',
            'role.updated': 'Updated Role',
            'role.suspended': 'Suspended Role',
            'role.reactivated': 'Reactivated Role',
            'role.archived': 'Archived Role',
            'role.permissions_updated': 'Updated Permission',
            'permission.updated': 'Updated Permission',
            'user_role.assigned': 'Assigned Role',
            'user_role.changed': 'Changed Role',
            'user_role.removed': 'Revoked Role',
            'branch_admin.appointed': 'Added Branch Access',
            'branch_admin.assigned': 'Added Branch Access',
            'employee.invited': 'Invited Employee'
        };
        if (map[a]) return map[a];
        return a.replace(/[._]/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }) || 'Access Event';
    }
    function auditScope(row, after, before) {
        var payload = after || before || {};
        if (payload.branch_id) return 'Branch';
        var type = String(row.object_type || '').toLowerCase();
        if (type === 'role' || type === 'permission') return 'Role';
        if (type === 'user_role' || type === 'person' || type === 'invitation') return 'User';
        if (String(row.action || '').indexOf('branch') !== -1) return 'Branch';
        return 'Workspace';
    }
    function auditTarget(row, after, before) {
        var payload = after || before || {};
        if (payload.display_name) return String(payload.display_name);
        if (payload.work_email) return String(payload.work_email);
        if (payload.email) return String(payload.email);
        if (payload.role_name) return String(payload.role_name);
        if (payload.role_key) return String(payload.role_key);
        if (payload.person_id && state.peopleById[String(payload.person_id)]) {
            return state.peopleById[String(payload.person_id)].display_name || ('Person ' + payload.person_id);
        }
        if (payload.branch_id) return branchName(payload.branch_id);
        if (row.object_type && row.object_id) return String(row.object_type) + ' #' + row.object_id;
        return '-';
    }
    function auditResult(row, after, before) {
        var action = String(row.action || '').toLowerCase();
        if (action.indexOf('archiv') !== -1) return { label: 'Archived', cls: 'info' };
        if (action.indexOf('suspend') !== -1 || action.indexOf('remov') !== -1 || action.indexOf('revok') !== -1) return { label: 'Changed', cls: 'info' };
        if (action.indexOf('block') !== -1 || action.indexOf('denied') !== -1) return { label: 'Blocked', cls: 'danger' };
        if (after || before) return { label: 'Changed', cls: 'info' };
        return { label: 'Success', cls: 'success' };
    }
    function auditDescription(row, after, before) {
        var label = humanizeAction(row.action);
        var target = auditTarget(row, after, before);
        var prev = before && (before.role_name || before.role_key || before.status);
        var next = after && (after.role_name || after.role_key || after.status);
        if (prev && next && String(prev) !== String(next)) {
            return label + ': ' + String(prev) + ' -> ' + String(next) + (target !== '-' ? ' (' + target + ')' : '');
        }
        if (target !== '-') return label + ' - ' + target;
        return label;
    }
    function enrichAudit(rows) {
        return (rows || []).map(function (row) {
            var after = sanitizePayload(parseJsonSafe(row.new_values_json));
            var before = sanitizePayload(parseJsonSafe(row.old_values_json));
            var result = auditResult(row, after, before);
            return {
                raw: row,
                when: row.created_at || '',
                actorId: row.actor_person_id || (after && after.actor_id) || '',
                actor: actorLabel(row.actor_person_id || (after && after.actor_id) || ''),
                actionCode: row.action || '',
                actionLabel: humanizeAction(row.action),
                target: auditTarget(row, after, before),
                scope: auditScope(row, after, before),
                result: result,
                summary: auditDescription(row, after, before),
                before: before,
                after: after,
                branchId: (after && after.branch_id) || (before && before.branch_id) || ''
            };
        });
    }
    function renderAuditMetrics(rows) {
        var box = document.getElementById('csRpAuditMetrics');
        if (!box) return;
        var total = rows.length;
        var roleChanges = 0, permChanges = 0, branchActions = 0;
        rows.forEach(function (row) {
            var a = String(row.actionCode || '').toLowerCase();
            if (a.indexOf('role') !== -1 && a.indexOf('permission') === -1) roleChanges++;
            if (a.indexOf('permission') !== -1 || a.indexOf('matrix') !== -1) permChanges++;
            if (a.indexOf('branch') !== -1) branchActions++;
        });
        box.innerHTML =
            '<div class="cs-rp-metric"><span>Total events</span><strong>' + total + '</strong></div>'
            + '<div class="cs-rp-metric"><span>Role changes</span><strong>' + roleChanges + '</strong></div>'
            + '<div class="cs-rp-metric"><span>Permission changes</span><strong>' + permChanges + '</strong></div>'
            + '<div class="cs-rp-metric"><span>Branch actions</span><strong>' + branchActions + '</strong></div>';
    }
    function populateAuditFilters(rows) {
        var actors = {};
        var actions = {};
        var scopes = {};
        rows.forEach(function (row) {
            if (row.actor) actors[row.actor] = true;
            if (row.actionLabel) actions[row.actionLabel] = true;
            if (row.scope) scopes[row.scope] = true;
        });
        function refill(selectId, map, allLabel) {
            var select = document.getElementById(selectId);
            if (!select) return;
            var current = select.value;
            select.innerHTML = '<option value="">' + allLabel + '</option>';
            Object.keys(map).sort().forEach(function (key) {
                var opt = document.createElement('option');
                opt.value = key;
                opt.textContent = key;
                if (key === current) opt.selected = true;
                select.appendChild(opt);
            });
        }
        refill('csRpAuditActor', actors, 'All actors');
        refill('csRpAuditAction', actions, 'All actions');
        refill('csRpAuditScope', scopes, 'All scopes');
    }
    function filteredAudit() {
        var from = document.getElementById('csRpAuditFrom');
        var to = document.getElementById('csRpAuditTo');
        var actor = document.getElementById('csRpAuditActor');
        var action = document.getElementById('csRpAuditAction');
        var scope = document.getElementById('csRpAuditScope');
        var search = document.getElementById('csRpAuditSearch');
        var fromVal = from && from.value ? from.value : '';
        var toVal = to && to.value ? to.value : '';
        var actorVal = actor ? actor.value : '';
        var actionVal = action ? action.value : '';
        var scopeVal = scope ? scope.value : '';
        var needle = search ? String(search.value || '').toLowerCase().trim() : '';
        return state.audit.filter(function (row) {
            if (fromVal && String(row.when || '').slice(0, 10) < fromVal) return false;
            if (toVal && String(row.when || '').slice(0, 10) > toVal) return false;
            if (actorVal && row.actor !== actorVal) return false;
            if (actionVal && row.actionLabel !== actionVal) return false;
            if (scopeVal && row.scope !== scopeVal) return false;
            if (needle) {
                var hay = ((row.summary || '') + ' ' + (row.target || '') + ' ' + (row.actor || '') + ' ' + (row.actionCode || '')).toLowerCase();
                if (hay.indexOf(needle) === -1) return false;
            }
            return true;
        });
    }
    function renderAudit() {
        state.auditView = filteredAudit();
        renderAuditMetrics(state.auditView);
        var body = document.getElementById('csRpAudit');
        var info = document.getElementById('csRpAuditPageInfo');
        var total = state.auditView.length;
        var pages = Math.max(1, Math.ceil(total / state.auditPageSize));
        if (state.auditPage > pages) state.auditPage = pages;
        if (state.auditPage < 1) state.auditPage = 1;
        var start = (state.auditPage - 1) * state.auditPageSize;
        var pageRows = state.auditView.slice(start, start + state.auditPageSize);
        if (info) info.textContent = total ? ('Showing ' + (start + 1) + '-' + (start + pageRows.length) + ' of ' + total) : 'No matching audit rows';
        var auditPrevBtn = document.getElementById('csRpAuditPrev');
        var auditNextBtn = document.getElementById('csRpAuditNext');
        if (auditPrevBtn) auditPrevBtn.disabled = state.auditPage <= 1;
        if (auditNextBtn) auditNextBtn.disabled = state.auditPage >= pages || total === 0;
        if (!body) return;
        body.innerHTML = '';
        if (!pageRows.length) {
            body.innerHTML = '<tr><td colspan="8"><div class="cs-rp-empty">No access audit rows match these filters.</div></td></tr>';
            return;
        }
        pageRows.forEach(function (row, index) {
            var tr = document.createElement('tr');
            var detailId = 'csRpAuditDetail-' + start + '-' + index;
            tr.innerHTML =
                '<td>' + esc(row.when || '-') + '</td>'
                + '<td><div class="cs-rp-person"><span class="cs-rp-avatar">' + esc(initials(row.actor)) + '</span><span><strong>'
                + esc(row.actor || 'system') + '</strong></span></div></td>'
                + '<td><strong>' + esc(row.actionLabel) + '</strong><div class="cs-rp-mono">' + esc(row.actionCode) + '</div></td>'
                + '<td>' + esc(row.target) + '</td>'
                + '<td><span class="cs-rp-badge">' + esc(row.scope) + '</span></td>'
                + '<td><span class="cs-rp-badge ' + esc(row.result.cls) + '">' + esc(row.result.label) + '</span></td>'
                + '<td><span class="cs-rp-muted">' + esc(row.summary) + '</span>'
                + '<div class="cs-rp-detail" id="' + detailId + '"></div></td>';
            var actions = document.createElement('td');
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cs-rp-btn';
            btn.innerHTML = svg('<path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.6"/>') + '<span>View details</span>';
            btn.addEventListener('click', function () {
                var detail = document.getElementById(detailId);
                if (!detail) return;
                if (detail.classList.contains('open')) {
                    detail.classList.remove('open');
                    detail.textContent = '';
                    return;
                }
                detail.classList.add('open');
                detail.textContent = JSON.stringify({
                    action: row.actionCode,
                    object_type: row.raw.object_type || null,
                    object_id: row.raw.object_id || null,
                    previous: row.before,
                    updated: row.after
                }, null, 2);
            });
            actions.appendChild(btn);
            tr.appendChild(actions);
            body.appendChild(tr);
        });
    }
    function renderOrgNotice(org) {
        org = org || {};
        var map = org.company_map || {};
        var workspace = org.workspace || {};
        var blockers = org.blockers || [];
        var caps = org.capabilities || {};
        var summary = document.getElementById('csRpOrgSummary');
        var hint = document.getElementById('csRpOrgHint');
        var body = document.getElementById('csRpOrgBody');
        if (map.verified) {
            if (summary) summary.textContent = 'Company map verified';
            if (hint) hint.textContent = 'Factor brand ' + (map.factor_brand_id || '-') + ' / ERP brand ' + (map.erp_brand_id || '-');
        } else {
            if (summary) summary.textContent = 'Organization verification pending';
            if (hint) hint.textContent = blockers[0] || ('Company map is ' + (map.ownership_status || 'unmapped') + '.');
        }
        if (!body) return;
        var chips = '';
        chips += '<span class="cs-rp-chip">support_brand_id ' + esc(workspace.support_brand_id || '-') + '</span>';
        chips += '<span class="cs-rp-chip ' + (map.verified ? 'ok' : 'warn') + '">ownership ' + esc(map.ownership_status || 'missing') + '</span>';
        chips += '<span class="cs-rp-chip ' + (caps.erp_module_grant ? 'ok' : 'warn') + '">ERP grant API '
            + (caps.erp_module_grant ? 'available' : 'unavailable') + '</span>';
        chips += '<span class="cs-rp-chip ' + (caps.can_appoint_branch_admin ? 'ok' : 'warn') + '">Branch admin appointment '
            + (caps.can_appoint_branch_admin ? 'ready' : 'disabled') + '</span>';
        var list = blockers.length
            ? '<ul>' + blockers.map(function (b) { return '<li>' + esc(b) + '</li>'; }).join('') + '</ul>'
            : '<p>No open organization blockers were reported for this workspace.</p>';
        body.innerHTML = list + '<div class="cs-rp-notice-meta">' + chips + '</div>';
    }
    function draw(data, options) {
        options = options || {};
        state.caps = data.capabilities || {};
        state.roles = data.roles || [];
        state.groups = data.permission_groups || [];
        state.matrix = data.matrix || {};
        state.assignments = data.assignments || [];
        state.people = data.people || [];
        state.branches = data.branches || [];
        state.peopleById = {};
        state.peopleByFactor = {};
        state.people.forEach(function (p) {
            state.peopleById[String(p.id)] = p;
            if (p.factor_user_id) state.peopleByFactor[String(p.factor_user_id)] = p;
        });
        var preferRoleId = options.selectRoleId || state.selectedRoleId;
        if (preferRoleId && roleById(preferRoleId)) state.selectedRoleId = String(preferRoleId);
        else if (!state.selectedRoleId && state.roles.length) state.selectedRoleId = String(state.roles[0].id);
        setDirty(false);
        closeConfirm();
        renderOrgNotice(data.organization_integration || {});

        var createRoleButton = document.getElementById('csRpCreateRoleButton');
        var openCreate = document.getElementById('csRpOpenCreate');
        var canCreate = !!state.caps.can_manage_roles && !!state.caps.company_wide;
        if (createRoleButton) createRoleButton.disabled = !canCreate;
        if (openCreate) openCreate.disabled = !canCreate;
        setBranchAdmin(false);

        function safeRender(label, fn) {
            try {
                fn();
            } catch (err) {
                show((label + ': ' + ((err && err.message) ? err.message : 'render failed')), false);
            }
        }
        safeRender('Roles', renderRoleTable);
        safeRender('Permission Matrix', renderMatrix);
        safeRender('User Access', renderAccess);

        var people = state.people.filter(function (row) { return !!row.factor_user_id; });
        var assignRoles = activeRolesForAssign();
        fillSelect(document.getElementById('csRpPeople'), people, function (row) {
            return (row.display_name || ('Person ' + row.id)) + (row.work_email ? ' (' + row.work_email + ')' : '');
        });
        fillSelect(document.getElementById('csRpRoleChoices'), assignRoles, function (row) { return row.role_name || row.role_key; });
        fillSelect(document.getElementById('csRpBranchChoices'), state.branches, function (row) { return row.name || ('Branch ' + row.id); }, 'Select branch');
        safeRender('User Access scope', syncScopeUi);

        var assignButton = document.getElementById('csRpPrimaryAssign');
        var changeButton = document.getElementById('csRpChangeButton');
        var canAssign = !!state.caps.can_manage_roles && people.length && assignRoles.length;
        if (assignButton) assignButton.disabled = !canAssign;
        if (changeButton) changeButton.disabled = !canAssign;

        state.audit = enrichAudit(data.audit || []);
        populateAuditFilters(state.audit);
        state.auditPage = 1;
        safeRender('Audit Logs', renderAudit);
    }
    function showLoadError(message) {
        var msg = message || 'Unable to load roles and permissions.';
        show(msg, false);
        var roleBody = document.getElementById('csRpRoles');
        if (roleBody) {
            roleBody.innerHTML = '<tr><td colspan="8"><div class="cs-rp-empty">' + esc(msg)
                + '<div style="margin-top:10px;"><button type="button" class="cs-rp-btn primary" id="csRpRetryLoad">Retry</button></div></div></td></tr>';
            var retry = document.getElementById('csRpRetryLoad');
            if (retry) retry.addEventListener('click', function () {
                roleBody.innerHTML = '<tr><td colspan="8">Loading roles...</td></tr>';
                reload().catch(function (err) { showLoadError(err.message || 'Unable to load roles and permissions.'); });
            });
        }
        var accessBody = document.getElementById('csRpAccess');
        if (accessBody && /Loading/i.test(accessBody.textContent || '')) {
            accessBody.innerHTML = '<tr><td colspan="7"><div class="cs-rp-empty">' + esc(msg) + '</div></td></tr>';
        }
        var auditBody = document.getElementById('csRpAudit');
        if (auditBody && /Loading/i.test(auditBody.textContent || '')) {
            auditBody.innerHTML = '<tr><td colspan="8"><div class="cs-rp-empty">' + esc(msg) + '</div></td></tr>';
        }
        var matrixRoles = document.getElementById('csRpMatrixRoles');
        if (matrixRoles && !matrixRoles.children.length) {
            matrixRoles.innerHTML = '<div class="cs-rp-empty" style="margin:10px;">' + esc(msg) + '</div>';
        }
    }
    function reload(options) {
        if (!endpoint) return Promise.reject(new Error('Missing roles endpoint.'));
        var root = document.getElementById('csRolesPermissions');
        if (root) root.classList.add('cs-rp-loading');
        return fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (res) {
                var type = res.headers.get('content-type') || '';
                if (type.indexOf('application/json') === -1) {
                    throw new Error(res.status === 401 || res.status === 403
                        ? 'You do not have permission to view roles and permissions.'
                        : 'Roles API did not return JSON (HTTP ' + res.status + ').');
                }
                return res.json().then(function (body) {
                    return { ok: res.ok, status: res.status, body: body };
                });
            })
            .then(function (result) {
                if (root) root.classList.remove('cs-rp-loading');
                if (!result.body || !result.body.success) {
                    throw new Error((result.body && result.body.message) || 'Unable to load roles and permissions.');
                }
                try {
                    draw(result.body.data || {}, options || {});
                } catch (drawErr) {
                    throw new Error((drawErr && drawErr.message) ? drawErr.message : 'Unable to render roles and permissions.');
                }
                return result.body.data || {};
            })
            .catch(function (err) {
                if (root) root.classList.remove('cs-rp-loading');
                throw err;
            });
    }

    try {
    document.addEventListener('click', function () { closeMenus(); });
    document.querySelectorAll('.cs-rp-tabs button').forEach(function (button) {
        button.addEventListener('click', function () { activateTab(button.getAttribute('data-panel')); });
    });
    var orgToggle = document.getElementById('csRpOrgToggle');
    if (orgToggle) orgToggle.addEventListener('click', function () {
        var notice = document.getElementById('csRpOrgNotice');
        if (!notice) return;
        var open = notice.classList.toggle('open');
        orgToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    var rolesSearch = document.getElementById('csRpRolesSearch');
    if (rolesSearch) rolesSearch.addEventListener('input', function () {
        state.rolesListFilter = rolesSearch.value || '';
        renderRoleTable();
    });
    var roleSearch = document.getElementById('csRpRoleSearch');
    if (roleSearch) roleSearch.addEventListener('input', function () {
        state.roleFilter = roleSearch.value || '';
        renderMatrixRoles();
    });
    var permSearch = document.getElementById('csRpPermSearch');
    if (permSearch) permSearch.addEventListener('input', function () {
        state.permFilter = permSearch.value || '';
        renderMatrixPermissions();
    });
    var permCategory = document.getElementById('csRpPermCategory');
    if (permCategory) permCategory.addEventListener('change', function () {
        state.permCategory = permCategory.value || '';
        renderMatrixPermissions();
    });
    var accessSearch = document.getElementById('csRpAccessSearch');
    if (accessSearch) accessSearch.addEventListener('input', function () {
        state.accessSearch = accessSearch.value || '';
        renderAccess();
    });
    var accessFilter = document.getElementById('csRpAccessFilter');
    if (accessFilter) accessFilter.addEventListener('change', function () {
        state.accessFilter = accessFilter.value || '';
        renderAccess();
    });
    var discard = document.getElementById('csRpDiscardSwitch');
    if (discard) discard.addEventListener('click', function () { if (state.pendingRoleId) selectRole(state.pendingRoleId); });
    var stay = document.getElementById('csRpStayRole');
    if (stay) stay.addEventListener('click', closeConfirm);

    var openCreateBtn = document.getElementById('csRpOpenCreate');
    if (openCreateBtn) openCreateBtn.addEventListener('click', function () {
        document.getElementById('csRpEditRole').classList.remove('open');
        document.getElementById('csRpCreateRolePanel').classList.add('open');
    });
    var createCancelBtn = document.getElementById('csRpCreateCancel');
    if (createCancelBtn) createCancelBtn.addEventListener('click', function () {
        document.getElementById('csRpCreateRolePanel').classList.remove('open');
    });
    var editCancelBtn = document.getElementById('csRpEditRoleCancel');
    if (editCancelBtn) editCancelBtn.addEventListener('click', function () {
        document.getElementById('csRpEditRole').classList.remove('open');
    });
    var editSaveBtn = document.getElementById('csRpEditRoleSave');
    if (editSaveBtn) editSaveBtn.addEventListener('click', function () {
        postForm(roleUpdateUrl, {
            role_id: document.getElementById('csRpEditRoleId').value,
            role_name: document.getElementById('csRpEditRoleName').value,
            description: document.getElementById('csRpEditRoleDesc').value
        }).then(function (result) {
            if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'Update failed.');
            document.getElementById('csRpEditRole').classList.remove('open');
            show((result.body.data && result.body.data.message) || 'Role updated.', true);
            return reload({ selectRoleId: state.selectedRoleId });
        }).catch(function (err) { show(err.message || 'Update failed.'); });
    });

    var saveMatrix = document.getElementById('csRpSaveMatrix');
    if (saveMatrix) saveMatrix.addEventListener('click', function () {
        if (!canEditSelectedRole()) {
            matrixFeedback('This role cannot be edited with your current authority.', false);
            return;
        }
        var body = new FormData();
        body.append('role_id', state.selectedRoleId);
        currentCheckedKeys().forEach(function (key) { body.append('permission_keys[]', key); });
        var csrf = csrfValue();
        if (csrf) body.append('rise_csrf_token', csrf);
        saveMatrix.disabled = true;
        matrixFeedback('Saving permission matrix...', true);
        fetch(matrixSaveUrl, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body
        }).then(function (res) { return res.json().then(function (json) { return { ok: res.ok, body: json }; }); })
            .then(function (result) {
                if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'The matrix was not saved.');
                var savedRoleId = result.body.data && result.body.data.role_id ? result.body.data.role_id : state.selectedRoleId;
                return reload({ selectRoleId: savedRoleId }).then(function () {
                    matrixFeedback('Permission matrix saved and reloaded for this company.', true);
                    show('Permission matrix saved.', true);
                });
            }).catch(function (err) {
                matrixFeedback(err.message || 'The matrix was not saved.', false);
                show(err.message || 'The matrix was not saved.');
            }).then(function () { saveMatrix.disabled = !canEditSelectedRole(); });
    });

    function handleAssign(replace) {
        var person = document.getElementById('csRpPeople');
        var role = document.getElementById('csRpRoleChoices');
        var scope = document.getElementById('csRpScope');
        var branch = document.getElementById('csRpBranchChoices');
        var branchId = (scope && scope.value === 'branch') ? (branch ? branch.value : '') : '';
        if (scope && scope.value === 'branch' && !branchId) {
            show('Select an authorized branch for branch-scoped assignment.');
            return;
        }
        var fields = {
            person_id: person ? person.value : '',
            role_id: role ? role.value : '',
            branch_id: branchId
        };
        var finishLocal = function () {
            if (!(scope && scope.value === 'branch' && state.branchAdminOn)) {
                return Promise.resolve();
            }
            return postForm(branchAssignApi, {
                person_id: fields.person_id,
                branch_id: branchId,
                as_branch_admin: '1'
            }).then(function (result) {
                if (!result.body || !result.body.success) {
                    throw new Error((result.body && result.body.message) || 'Branch Admin appointment failed.');
                }
            });
        };
        var url = replace ? changeApi : assignApi;
        if (replace) fields.replace = '1';
        postForm(url, fields).then(function (result) {
            if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'Role update failed.');
            var data = result.body.data || {};
            if (data.needs_change) {
                showChangePrompt({
                    person_id: fields.person_id,
                    branch_id: fields.branch_id || 0,
                    role_id: fields.role_id,
                    display_name: person && person.options[person.selectedIndex] ? person.options[person.selectedIndex].text : 'employee',
                    role_name: (data.current && data.current.role_name) || 'current role'
                });
                show(data.message || 'Use Change Role to replace the active same-scope assignment.');
                updateAssignPrimaryAction();
                return null;
            }
            return finishLocal().then(function () {
                show(data.message || 'Local role updated. ERP access was not changed.', true);
                return reload({ selectRoleId: state.selectedRoleId });
            });
        }).catch(function (err) { show(err.message || 'Role update failed.'); });
    }

    var assign = document.getElementById('csRpAssign');
    if (assign) assign.addEventListener('submit', function (event) {
        event.preventDefault();
        handleAssign(false);
    });
    var changeButton = document.getElementById('csRpChangeButton');
    if (changeButton) changeButton.addEventListener('click', function () { handleAssign(true); });
    var scopeSelect = document.getElementById('csRpScope');
    if (scopeSelect) scopeSelect.addEventListener('change', syncScopeUi);
    var peopleSelect = document.getElementById('csRpPeople');
    if (peopleSelect) peopleSelect.addEventListener('change', updateAssignPrimaryAction);
    var branchSelect = document.getElementById('csRpBranchChoices');
    if (branchSelect) branchSelect.addEventListener('change', updateAssignPrimaryAction);
    var asAdmin = document.getElementById('csRpAsBranchAdmin');
    if (asAdmin) asAdmin.addEventListener('click', function () {
        if (asAdmin.disabled) return;
        setBranchAdmin(asAdmin.getAttribute('aria-checked') !== 'true');
    });

    var createRole = document.getElementById('csRpCreateRole');
    if (createRole) createRole.addEventListener('submit', function (event) {
        event.preventDefault();
        postForm(createRoleUrl, {
            role_name: document.getElementById('csRpNewRoleName').value,
            description: document.getElementById('csRpNewRoleDesc').value
        }).then(function (result) {
            if (!result.body || !result.body.success) throw new Error((result.body && result.body.message) || 'The role was not created.');
            var roleId = result.body.data && result.body.data.role_id ? result.body.data.role_id : null;
            document.getElementById('csRpNewRoleName').value = '';
            document.getElementById('csRpNewRoleDesc').value = '';
            document.getElementById('csRpCreateRolePanel').classList.remove('open');
            return reload({ selectRoleId: roleId }).then(function () {
                activateTab('matrix');
                show('Custom role created. Configure its permissions, then save.', true);
            });
        }).catch(function (err) { show(err.message || 'The role was not created.'); });
    });

    var auditApply = document.getElementById('csRpAuditApply');
    if (auditApply) auditApply.addEventListener('click', function () {
        state.auditPage = 1;
        renderAudit();
    });
    var auditReset = document.getElementById('csRpAuditReset');
    if (auditReset) auditReset.addEventListener('click', function () {
        ['csRpAuditFrom', 'csRpAuditTo', 'csRpAuditSearch'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = '';
        });
        ['csRpAuditActor', 'csRpAuditAction', 'csRpAuditScope'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.value = '';
        });
        state.auditPage = 1;
        renderAudit();
    });
    var auditPrev = document.getElementById('csRpAuditPrev');
    if (auditPrev) auditPrev.addEventListener('click', function () {
        state.auditPage -= 1;
        renderAudit();
    });
    var auditNext = document.getElementById('csRpAuditNext');
    if (auditNext) auditNext.addEventListener('click', function () {
        state.auditPage += 1;
        renderAudit();
    });

    if (!endpoint) {
        showLoadError('Missing roles endpoint.');
    } else {
        reload().catch(function (err) {
            showLoadError(err.message || 'Unable to load roles and permissions.');
        });
    }
    } catch (bootErr) {
        showLoadError((bootErr && bootErr.message) ? bootErr.message : 'Roles & Permissions failed to initialize.');
    }
})();
</script>

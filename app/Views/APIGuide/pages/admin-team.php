<?php
$edApiBase = function_exists('site_url') ? site_url('api-guide/admin/team') : '/index.php/api-guide/admin/team';
$edAddUrl = function_exists('site_url') ? site_url('api-guide/admin/team/employees/new') : '/index.php/api-guide/admin/team/employees/new';
$edEditBase = function_exists('site_url') ? site_url('api-guide/admin/team/employees') : '/index.php/api-guide/admin/team/employees';
$edAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$edCanDelete = 1;
?>
<section class="fincore-ed-page" data-ed-page data-ed-build="2026-11-04-directory-row-actions" data-can-delete="<?= (int) $edCanDelete ?>">
    <style>
        .fincore-ed-page {
            --ed-card: var(--ux-surface, var(--ag-card, #fff));
            --ed-soft: var(--ux-surface-2, var(--ag-blue-soft, #f8fafc));
            --ed-text: var(--ux-text, var(--ag-text, #0f172a));
            --ed-muted: var(--ux-muted, var(--ag-muted, #64748b));
            --ed-line: var(--ux-border, var(--ag-border, #e2e8f0));
            --ed-primary: var(--theme-primary, var(--ag-blue, #7c3aed));
            --ed-primary-soft: var(--theme-soft-bg, var(--ag-blue-soft, #f3e8ff));
            --ed-on-primary: var(--theme-on-primary, #fff);
            --ed-success: #15803d;
            --ed-warn: #b45309;
            --ed-danger: #b91c1c;
            --ed-info: #1d4ed8;
            --ed-radius: 10px;
            --ed-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px rgba(15, 23, 42, .04);
            max-width: 1440px;
            margin: 0 auto;
            color: var(--ed-text);
            font-family: Outfit, "Segoe UI", sans-serif;
            font-size: 13px;
            line-height: 1.45;
        }
        .fincore-ed-page * { box-sizing: border-box; }
        .ed-shell { display: grid; gap: 12px; }
        .ed-card {
            background: var(--ed-card);
            border: 1px solid var(--ed-line);
            border-radius: var(--ed-radius);
            box-shadow: var(--ed-shadow);
            transition: box-shadow .18s ease, border-color .18s ease;
        }
        .ed-titlebar {
            padding: 14px 16px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ed-badge {
            display: inline-flex;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--ed-primary-soft);
            border: 1px solid color-mix(in srgb, var(--ed-primary) 18%, var(--ed-line));
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--ed-primary);
        }
        .ed-titlebar h1 {
            margin: 6px 0 4px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -.02em;
            line-height: 1.2;
        }
        .ed-titlebar p {
            margin: 0;
            color: var(--ed-muted);
            line-height: 1.4;
            max-width: 62ch;
            font-size: 12.5px;
        }
        .ed-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .ed-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid var(--ed-line);
            background: var(--ed-card);
            color: var(--ed-text);
            cursor: pointer;
            font: inherit;
            font-weight: 650;
            transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease, transform .15s ease;
        }
        .ed-btn:hover:not(:disabled) {
            border-color: color-mix(in srgb, var(--ed-primary) 35%, var(--ed-line));
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .ed-btn-primary {
            background: var(--ed-primary);
            border-color: var(--ed-primary);
            color: var(--ed-on-primary);
        }
        .ed-btn-primary:hover:not(:disabled) {
            filter: brightness(1.05);
            box-shadow: 0 4px 12px color-mix(in srgb, var(--ed-primary) 28%, transparent);
        }
        .ed-btn-danger {
            background: var(--ed-card);
            border-color: color-mix(in srgb, var(--ed-danger) 45%, var(--ed-line));
            color: var(--ed-danger);
        }
        .ed-btn-danger-solid {
            background: var(--ed-danger);
            border-color: var(--ed-danger);
            color: #fff;
        }
        .ed-btn:disabled { opacity: .55; cursor: not-allowed; }
        a.ed-btn { text-decoration: none; }
        .ed-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 8px;
            padding: 0 16px 14px;
        }
        .ed-kpi {
            background: var(--ed-soft);
            border: 1px solid var(--ed-line);
            border-radius: 8px;
            padding: 10px 12px;
            min-height: 64px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 2px;
            border-left: 3px solid var(--ed-line);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .ed-kpi:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(15, 23, 42, .05); }
        .ed-kpi-total { border-left-color: var(--ed-primary); }
        .ed-kpi-active { border-left-color: var(--ed-success); }
        .ed-kpi-verified { border-left-color: #059669; }
        .ed-kpi-needs { border-left-color: var(--ed-warn); }
        .ed-kpi-software { border-left-color: var(--ed-info); }
        .ed-kpi-pending { border-left-color: #7c3aed; }
        .ed-kpi span {
            display: block;
            color: var(--ed-muted);
            font-size: 10.5px;
            font-weight: 650;
            letter-spacing: .02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ed-kpi strong { font-size: 18px; font-weight: 750; letter-spacing: -.02em; line-height: 1.1; }
        .ed-toolbar {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 10px 16px;
            border-bottom: 1px solid var(--ed-line);
            flex-wrap: wrap;
        }
        .ed-toolbar-filters {
            display: flex;
            gap: 8px;
            align-items: center;
            flex: 1 1 auto;
            min-width: 0;
            flex-wrap: wrap;
        }
        .ed-search {
            min-width: 220px;
            flex: 1 1 260px;
            max-width: 380px;
            min-height: 34px;
            padding: 0 12px;
            border: 1px solid var(--ed-line);
            border-radius: 8px;
            background: var(--ed-card);
            color: var(--ed-text);
            font: inherit;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .ed-search:focus,
        .ed-filter:focus {
            outline: none;
            border-color: color-mix(in srgb, var(--ed-primary) 45%, var(--ed-line));
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--ed-primary) 16%, transparent);
        }
        .ed-filter {
            min-height: 34px;
            min-width: 180px;
            padding: 0 10px;
            border: 1px solid var(--ed-line);
            border-radius: 8px;
            background: var(--ed-card);
            color: var(--ed-text);
            font: inherit;
        }
        .ed-count {
            margin-left: auto;
            color: var(--ed-muted);
            font-size: 12px;
            font-weight: 650;
            white-space: nowrap;
        }
        .ed-table-wrap {
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
        }
        .ed-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 1100px;
        }
        .ed-check-cell { width: 40px; }
        .ed-actions-cell { min-width: 280px; width: 1%; white-space: nowrap; }
        .ed-row-actions {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
            justify-content: flex-start;
            max-width: 340px;
        }
        .ed-row-actions .ed-btn {
            min-height: 30px;
            padding: 0 10px;
            font-size: 12px;
            border-radius: 7px;
            white-space: nowrap;
        }
        .ed-row-actions .ed-btn-invite {
            background: var(--ed-primary-soft);
            border-color: color-mix(in srgb, var(--ed-primary) 30%, var(--ed-line));
            color: var(--ed-primary);
        }
        .ed-row-actions .ed-btn-danger {
            min-width: auto;
        }
        .ed-bulkbar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 16px;
            border-bottom: 1px solid var(--ed-line);
            background: color-mix(in srgb, var(--ed-primary) 8%, var(--ed-soft));
        }
        .ed-bulkbar.is-show { display: flex; }
        .ed-id {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12px;
            white-space: nowrap;
        }
        .ed-copy {
            border: 0;
            background: transparent;
            color: var(--ed-primary);
            cursor: pointer;
            font-weight: 650;
            padding: 0 4px;
        }
        .ed-row-btn {
            min-height: 28px;
            padding: 0 10px;
            font-size: 12px;
        }
        .ed-identity-card {
            display: none;
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
            border-radius: 10px;
            padding: 12px;
            margin-top: 10px;
        }
        .ed-identity-card.is-show { display: block; }
        .ed-identity-card.warn {
            border-color: #fed7aa;
            background: #fff7ed;
            color: #9a3412;
        }
        .ed-identity-card dl {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 4px 10px;
            margin: 8px 0 0;
        }
        .ed-identity-card dt { color: var(--ed-muted); font-weight: 650; }
        .ed-identity-card dd { margin: 0; }
        .ed-name {
            cursor: pointer;
            font-weight: 700;
            color: var(--ed-text);
            line-height: 1.25;
            text-decoration: none;
        }
        a.ed-name:hover { color: var(--ed-primary); }
        .ed-table th,
        .ed-table td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--ed-line);
            text-align: left;
            vertical-align: middle;
        }
        .ed-table th {
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--ed-muted);
            background: var(--ed-soft);
            font-weight: 700;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 1;
        }
        .ed-table tbody tr { transition: background .12s ease; }
        .ed-table tbody tr:hover { background: color-mix(in srgb, var(--ed-primary) 4%, var(--ed-card)); }
        .ed-sub { color: var(--ed-muted); font-size: 12px; margin-top: 2px; line-height: 1.3; word-break: break-word; }
        .ed-soft-cell { color: var(--ed-muted); font-size: 12px; max-width: 180px; }
        .ed-pill {
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            min-height: 22px;
            padding: 0 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
            line-height: 1;
        }
        .ed-pill-ok,
        .ed-pill-verified { color: #047857; background: #d1fae5; border-color: #a7f3d0; }
        .ed-pill-pending { color: #92400e; background: #ffedd5; border-color: #fed7aa; }
        .ed-pill-needs { color: #9a3412; background: #ffedd5; border-color: #fdba74; }
        .ed-pill-muted { color: #475569; background: var(--ed-soft); border-color: var(--ed-line); }
        .ed-pill-sent { color: #1d4ed8; background: #dbeafe; border-color: #bfdbfe; }
        .ed-pill-danger,
        .ed-pill-off { color: #b91c1c; background: #fee2e2; border-color: #fecaca; }
        .ed-pill-inactive { color: #64748b; background: var(--ed-soft); border-color: var(--ed-line); }
        .ed-status-stack { display: grid; gap: 4px; justify-items: start; }
        .ed-empty {
            padding: 28px 16px;
            text-align: center;
            color: var(--ed-muted);
        }
        body.ag-dark .ed-pill-verified,
        html.ag-dark .ed-pill-verified { background: rgba(16, 185, 129, .16); color: #6ee7b7; border-color: rgba(16, 185, 129, .28); }
        body.ag-dark .ed-pill-pending,
        body.ag-dark .ed-pill-needs,
        html.ag-dark .ed-pill-pending,
        html.ag-dark .ed-pill-needs { background: rgba(245, 158, 11, .16); color: #fbbf24; border-color: rgba(245, 158, 11, .28); }
        body.ag-dark .ed-pill-sent,
        html.ag-dark .ed-pill-sent { background: rgba(59, 130, 246, .16); color: #93c5fd; border-color: rgba(59, 130, 246, .28); }
        body.ag-dark .ed-pill-danger,
        body.ag-dark .ed-pill-off,
        html.ag-dark .ed-pill-danger,
        html.ag-dark .ed-pill-off { background: rgba(239, 68, 68, .16); color: #fca5a5; border-color: rgba(239, 68, 68, .28); }
        body.ag-dark .ed-bulkbar,
        html.ag-dark .ed-bulkbar { background: color-mix(in srgb, var(--ed-primary) 14%, var(--ed-soft)); }
        body.ag-dark .ed-status.ok,
        html.ag-dark .ed-status.ok { background: rgba(16, 185, 129, .16); color: #6ee7b7; }
        body.ag-dark .ed-status.err,
        html.ag-dark .ed-status.err { background: rgba(239, 68, 68, .16); color: #fca5a5; }
        .ed-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px 20px;
            z-index: 12000;
            overflow: hidden;
        }
        .ed-modal-backdrop.is-open { display: flex; }
        body:has(.ed-modal-backdrop.is-open) { overflow: hidden; }
        .ed-modal {
            display: flex;
            flex-direction: column;
            width: min(780px, calc(100vw - 40px));
            max-height: calc(100vh - 32px);
            min-height: 0;
            overflow: hidden;
            background: var(--ux-surface, var(--ed-card));
            color: var(--ux-text, var(--ed-text));
            border-radius: 8px;
            border: 1px solid var(--ux-border, var(--ed-line));
            box-shadow: var(--ux-shadow-3, 0 24px 60px rgba(15, 23, 42, .25));
        }
        .ed-modal > form {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
        }
        .ed-modal-head {
            flex: 0 0 auto;
            padding: 20px 20px 16px;
            border-bottom: 1px solid var(--ux-border, var(--ed-line));
            background: var(--ux-surface, var(--ed-card));
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: flex-start;
        }
        .ed-modal-head h2 { margin: 0 0 4px; font-size: 18px; font-weight: 700; }
        .ed-modal-head p { margin: 0; color: var(--ux-muted, var(--ed-muted)); font-size: 12.5px; line-height: 1.45; }
        .ed-modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 16px 20px;
            display: grid;
            gap: 16px;
            scrollbar-width: thin;
            scrollbar-color: var(--ux-border-strong, var(--ed-line)) transparent;
        }
        .ed-modal-body::-webkit-scrollbar { width: 9px; }
        .ed-modal-body::-webkit-scrollbar-thumb {
            border: 2px solid transparent;
            border-radius: 999px;
            background: var(--ux-border-strong, var(--ed-line));
            background-clip: padding-box;
        }
        .ed-section {
            border: 1px solid var(--ux-border, var(--ed-line));
            border-radius: 8px;
            padding: 16px;
            background: var(--ux-surface-2, var(--ed-soft));
        }
        .ed-section h3 { margin: 0 0 4px; font-size: 14px; font-weight: 700; }
        .ed-section .ed-hint { margin: 0 0 12px; color: var(--ux-muted, var(--ed-muted)); font-size: 12px; }
        .ed-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .ed-field { display: grid; gap: 6px; min-width: 0; }
        .ed-field.full { grid-column: 1 / -1; }
        .ed-field label { font-size: 12px; font-weight: 650; color: var(--ux-text, var(--ed-text)); }
        .ed-field input:not([type="checkbox"]),
        .ed-field select,
        .ed-field textarea {
            min-height: 38px;
            padding: 0 11px;
            border: 1px solid var(--ux-border, var(--ed-line));
            border-radius: 8px;
            background: var(--ux-surface, var(--ed-card));
            color: var(--ux-text, var(--ed-text));
            width: 100%;
        }
        .ed-field textarea { min-height: 78px; padding: 10px 11px; resize: vertical; }
        .ed-field small { color: var(--ux-muted, var(--ed-muted)); font-size: 11px; }
        .ed-field input[readonly] {
            background: var(--ux-surface-3, var(--ed-soft));
            color: var(--ux-muted, var(--ed-muted));
        }
        #edEmployeeForm #edVerifyBtn { width: 100%; justify-content: center; }
        #edSoftwareList,
        #edEditSoftware {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 14px;
            margin-top: 2px;
        }
        .ed-check {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            min-height: 0;
            margin: 0;
            padding: 10px 12px;
            border: 1px solid var(--ux-border, var(--ed-line));
            border-radius: 6px;
            background: var(--ux-surface, var(--ed-card));
            font-weight: 600;
            cursor: pointer;
        }
        .ed-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            min-height: 18px;
            flex: 0 0 auto;
            margin: 0;
            accent-color: var(--theme-primary, var(--ed-primary));
        }
        .ed-check span {
            min-width: 0;
            line-height: 1.3;
        }
        .ed-check:has(input:checked) {
            border-color: var(--theme-primary, var(--ed-primary));
            background: var(--theme-soft-bg, var(--ed-primary-soft));
        }
        .ed-modal-foot {
            flex: 0 0 auto;
            padding: 14px 20px;
            border-top: 1px solid var(--ux-border, var(--ed-line));
            background: var(--ux-surface, var(--ed-card));
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }
        .ed-modal .ed-btn {
            background: var(--ux-surface, var(--ed-card));
            color: var(--ux-text, var(--ed-text));
            border-color: var(--ux-border, var(--ed-line));
        }
        .ed-modal .ed-btn-primary {
            background: var(--theme-primary, var(--ed-primary));
            border-color: var(--theme-primary, var(--ed-primary));
            color: var(--theme-on-primary, #fff);
        }
        .ed-modal .ed-btn-danger {
            background: var(--ux-surface, var(--ed-card));
            border-color: var(--ed-danger);
            color: var(--ed-danger);
        }
        .ed-modal .ed-btn-danger-solid {
            background: var(--ed-danger);
            border-color: var(--ed-danger);
            color: var(--theme-on-primary, #fff);
        }
        .ed-status {
            margin: 0 16px 12px;
            padding: 8px 12px;
            border-radius: 8px;
            display: none;
            font-weight: 650;
            font-size: 12.5px;
        }
        .ed-status.is-show { display: block; }
        .ed-status.ok { background: #dcfce7; color: var(--ed-success); }
        .ed-status.err { background: #fee2e2; color: var(--ed-danger); }
        .ed-lookup-note {
            display: none;
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #eff6ff;
            color: #1e40af;
            font-size: 12px;
        }
        .ed-lookup-note.is-show { display: block; }
        @media (max-width: 1100px) {
            .ed-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .ed-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ed-grid,
            #edSoftwareList,
            #edEditSoftware { grid-template-columns: 1fr; }
            .ed-titlebar { align-items: flex-start; }
            .ed-count { margin-left: 0; width: 100%; }
        }
        @media (max-width: 720px) {
            .ed-modal-backdrop { padding: 12px 16px; }
            .ed-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
            .ed-kpi { min-height: 58px; padding: 8px 10px; }
            .ed-table { min-width: 0; }
            .ed-table thead { display: none; }
            .ed-table,
            .ed-table tbody,
            .ed-table tr,
            .ed-table td { display: block; width: 100%; }
            .ed-table tr {
                border: 1px solid var(--ed-line);
                border-radius: 10px;
                margin: 0 12px 10px;
                padding: 10px 12px;
                background: var(--ed-card);
            }
            .ed-table td {
                border: 0;
                padding: 4px 0;
                display: flex;
                justify-content: space-between;
                gap: 12px;
                align-items: flex-start;
            }
            .ed-table td.ed-check-cell,
            .ed-table td.ed-emp-cell,
            .ed-table td.ed-actions-cell { display: block; }
            .ed-table td.ed-check-cell { padding-bottom: 6px; }
            .ed-table td.ed-actions-cell { text-align: left; padding-top: 8px; white-space: normal; min-width: 0; }
            .ed-row-actions { max-width: none; }
            .ed-table td[data-label]::before {
                content: attr(data-label);
                color: var(--ed-muted);
                font-size: 10.5px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .04em;
                flex: 0 0 auto;
                padding-top: 4px;
            }
            .ed-table td.ed-emp-cell[data-label]::before,
            .ed-table td.ed-check-cell[data-label]::before,
            .ed-table td.ed-actions-cell[data-label]::before { display: none; }
            .ed-soft-cell { max-width: none; }
        }
    </style>

    <div class="ed-shell">
        <div class="ed-card">
            <div class="ed-titlebar">
                <div>
                    <h1>Employee Directory</h1>
                    <p>Invite Admin team employees, confirm Factor identity, then assign catalogue software. Choose Developer Role and Factor Access Level separately.</p>
                    <span id="edApiStatus" class="visually-hidden" hidden>API Guide access is Viewer.</span>
                </div>
                <div class="ed-actions">
                    <button type="button" class="ed-btn" id="edRefreshBtn" title="Refresh eFactor identity matches">Refresh Identities</button>
                    <button type="button" class="ed-btn" id="edSyncFactorBtn" title="Reload the employee list">Reload List</button>
                    <a class="ed-btn ed-btn-primary" href="<?= esc($edAddUrl) ?>">Add Employee</a>
                </div>
            </div>
            <div class="ed-kpis" id="edKpis">
                <div class="ed-kpi ed-kpi-total"><span>Total Employees</span><strong id="edKpiTotal">0</strong></div>
                <div class="ed-kpi ed-kpi-active"><span>Active</span><strong id="edKpiActive">0</strong></div>
                <div class="ed-kpi ed-kpi-verified"><span>Verified</span><strong id="edKpiVerified">0</strong></div>
                <div class="ed-kpi ed-kpi-needs"><span>Needs Verify</span><strong id="edKpiNeeds">0</strong></div>
                <div class="ed-kpi ed-kpi-software"><span>Software Assigned</span><strong id="edKpiSoftware">0</strong></div>
                <div class="ed-kpi ed-kpi-pending"><span>Pending Invites</span><strong id="edKpiPending">0</strong></div>
            </div>
            <div class="ed-status" id="edPageStatus"></div>
        </div>

        <div class="ed-card">
            <div class="ed-toolbar">
                <div class="ed-toolbar-filters">
                    <input type="search" class="ed-search" id="edSearch" placeholder="Search name, email, Factor ID…">
                    <select class="ed-filter" id="edIdentityFilter" aria-label="Filter by identity">
                        <option value="">All identities</option>
                        <option value="verified">Verified User</option>
                        <option value="needs_verify">Needs to Verify</option>
                        <option value="not_registered">Not Registered</option>
                        <option value="invitation_sent">Invitation Link Sent</option>
                        <option value="invitation_expired">Invitation Expired</option>
                        <option value="never_logged_in">Never Logged In</option>
                        <option value="logged_in">Logged In</option>
                        <option value="api_guide_access_pending">API Guide Access Pending</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <span class="ed-count" id="edCountLabel">0 employees</span>
            </div>
            <div class="ed-bulkbar" id="edBulkBar">
                <strong id="edBulkCount">0 employees selected</strong>
                <div class="ed-actions">
                    <button type="button" class="ed-btn ed-btn-primary" id="edBulkInviteBtn">Invite</button>
                    <button type="button" class="ed-btn" id="edBulkResendBtn">Resend Invite</button>
                    <button type="button" class="ed-btn" id="edBulkClearBtn">Clear</button>
                </div>
            </div>
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead>
                        <tr>
                            <th class="ed-check-cell"><input type="checkbox" id="edSelectAll" aria-label="Select all"></th>
                            <th>Employee</th>
                            <th>Factor ID</th>
                            <th>eFactor Status</th>
                            <th>Last Login</th>
                            <th>Access</th>
                            <th>Software</th>
                            <th>Status</th>
                            <th class="ed-actions-cell">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="edTableBody">
                        <tr><td colspan="9" class="ed-empty">Loading employees…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="edBulkModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Invite Employees</h2>
                    <p id="edBulkModalSummary">0 employees selected</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="bulk">Close</button>
            </div>
            <div class="ed-modal-body" id="edBulkModalBody"></div>
            <div class="ed-modal-foot">
                <button type="button" class="ed-btn" data-ed-close="bulk">Cancel</button>
                <button type="button" class="ed-btn ed-btn-primary" id="edBulkConfirmBtn">Send invitations</button>
            </div>
        </div>
    </div>

    <div class="ed-modal-backdrop" id="edDeleteModal" aria-hidden="true">
        <div class="ed-modal" role="dialog" aria-modal="true">
            <div class="ed-modal-head">
                <div>
                    <h2>Delete Employee?</h2>
                    <p id="edDeleteSummary">This removes the employee from API Guide and revokes their API Guide software access. Their eFactor account is not deleted.</p>
                </div>
                <button type="button" class="ed-btn" data-ed-close="delete">Close</button>
            </div>
            <div class="ed-modal-body" id="edDeleteBody"></div>
            <div class="ed-modal-foot">
                <button type="button" class="ed-btn" data-ed-close="delete">Cancel</button>
                <button type="button" class="ed-btn ed-btn-danger-solid" id="edDeleteConfirmBtn">Delete Employee</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var apiBase = <?= json_encode($edApiBase) ?>;
        var csrfHeaderName = <?= json_encode(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>;
        var csrfHash = <?= json_encode(function_exists('csrf_hash') ? csrf_hash() : '') ?>;
        var editBase = <?= json_encode($edEditBase) ?>;
        var detailsBase = <?= json_encode($edEditBase) ?>;
        var authQuery = <?= json_encode($edAuthQuery) ?>;
        var pageCanDelete = parseInt(String((document.querySelector('[data-ed-page]') || {}).getAttribute('data-can-delete') || '0'), 10) === 1;
        var state = { users: [], software: [], departments: [], summary: {}, verified: false, canInvite: false, selected: {}, identity: null, detailsUser: null, confirming: false, detailsVerified: false, canDelete: pageCanDelete, deleting: false };
        var lookupSeq = 0;

        function typedFactorId() {
            var raw = String((qs('edExternalUserId') || {}).value || '').replace(/[^\d]/g, '');
            return parseInt(raw, 10) || 0;
        }
        function refreshSaveEnabled() {
            var saveBtn = qs('edSaveEmployeeBtn');
            if (!saveBtn) return;
            saveBtn.disabled = false;
        }
        function userKey(u) {
            if (!u) return '';
            var fid = uInt(u.finance_user_id);
            if (fid > 0) return 'f:' + fid;
            var email = String(u.work_email || u.external_email || '').toLowerCase();
            if (email) return 'e:' + email;
            var erp = uInt(u.erp_user_id);
            if (erp > 0) return 'r:' + erp;
            return String(u.display_name || '');
        }
        function clearVerification(keepNote) {
            state.verified = false;
            state.canInvite = false;
            state.identity = null;
            var inviteBtn = qs('edInviteBtn');
            var card = qs('edIdentityCard');
            var note = qs('edLookupNote');
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (card) {
                card.className = 'ed-identity-card';
                card.innerHTML = '';
            }
            if (!keepNote && note) {
                note.className = 'ed-lookup-note';
                note.textContent = '';
            }
            refreshSaveEnabled();
        }

        function qs(id) { return document.getElementById(id); }
        function withAuth(url) {
            if (!authQuery) return url;
            return url + (url.indexOf('?') >= 0 ? '&' : '?') + authQuery;
        }
        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }
        function showStatus(message, ok) {
            var el = qs('edPageStatus');
            if (!el) return;
            el.textContent = message || '';
            el.className = 'ed-status is-show ' + (ok ? 'ok' : 'err');
            if (!message) el.className = 'ed-status';
        }
        function openModal() {
            var el = qs('edEmployeeModal');
            if (!el) return;
            el.classList.add('is-open');
            el.setAttribute('aria-hidden', 'false');
        }
        function closeModal() {
            var el = qs('edEmployeeModal');
            if (!el) return;
            el.classList.remove('is-open');
            el.setAttribute('aria-hidden', 'true');
        }
        function fillSelect(el, items, valueKey, labelKey, emptyLabel) {
            if (!el) return;
            var html = '<option value="">' + esc(emptyLabel || 'Select') + '</option>';
            (items || []).forEach(function (item) {
                if (typeof item === 'string') {
                    html += '<option value="' + esc(item) + '">' + esc(item) + '</option>';
                    return;
                }
                html += '<option value="' + esc(item[valueKey]) + '">' + esc(item[labelKey]) + '</option>';
            });
            el.innerHTML = html;
        }
        function renderKpis() {
            var s = state.summary || {};
            qs('edKpiTotal').textContent = String(s.total_users || 0);
            qs('edKpiActive').textContent = String(s.active_users || 0);
            if (qs('edKpiNeeds')) qs('edKpiNeeds').textContent = String(s.needs_verification || 0);
            if (qs('edKpiSoftware')) qs('edKpiSoftware').textContent = String(s.software_assigned || 0);
            if (qs('edKpiVerified')) qs('edKpiVerified').textContent = String(s.verified_identities || 0);
            if (qs('edKpiPending')) qs('edKpiPending').textContent = String(s.pending_invitations || 0);
        }
        function selectedUsers() {
            return (state.users || []).filter(function (u) {
                return !!state.selected[userKey(u)];
            });
        }
        function renderBulkBar() {
            var selected = selectedUsers();
            var bar = qs('edBulkBar');
            if (!bar) return;
            if (!selected.length) {
                bar.classList.remove('is-show');
                return;
            }
            bar.classList.add('is-show');
            qs('edBulkCount').textContent = selected.length + ' employee' + (selected.length === 1 ? '' : 's') + ' selected';
        }
        function filteredUsers() {
            var q = String((qs('edSearch') || {}).value || '').toLowerCase().trim();
            var filter = String((qs('edIdentityFilter') || {}).value || '');
            return (state.users || []).filter(function (u) {
                var blob = [
                    u.display_name, u.work_email, u.external_email, u.role_title,
                    u.role_names, u.software_names, u.department, u.designation,
                    u.canonical_factor_id, u.main_user_id, u.factor_id_display, u.identity_label, u.identity_status
                ].join(' ').toLowerCase();
                if (q && blob.indexOf(q) < 0) return false;
                if (!filter) return true;
                if (filter === 'active' || filter === 'inactive') {
                    return String(u.status || '').toLowerCase() === filter;
                }
                var identity = String(u.identity_status || '').toLowerCase();
                var invite = String(u.invitation_status || '').toLowerCase();
                var label = String(u.identity_label || '').toLowerCase();
                if (filter === 'verified') return identity === 'verified' || label === 'verified' || label === 'verified user';
                if (filter === 'needs_verify') return identity === 'needs_verify' || label === 'needs to verify' || label === 'pending verification';
                if (filter === 'software_pending') return label === 'software access pending' || label === 'api guide access pending';
                if (filter === 'not_registered') return identity === 'not_registered' || label === 'not registered';
                if (filter === 'invitation_sent') return invite === 'pending' || invite === 'sent' || identity === 'invitation_sent' || label === 'invitation sent' || label === 'invitation link sent';
                if (filter === 'invitation_expired') return invite === 'expired' || identity === 'invitation_expired';
                if (filter === 'never_logged_in') return identity === 'never_logged_in';
                if (filter === 'logged_in') return identity === 'logged_in' || identity === 'verified';
                if (filter === 'finance_access_pending' || filter === 'api_guide_access_pending') return u.access_action === 'grant' || u.access_action === 'membership' || u.access_action === 'blocked';
                return true;
            });
        }
        function formatWhen(value) {
            if (!value || value === '0000-00-00 00:00:00') return '—';
            var d = new Date(String(value).replace(' ', 'T'));
            if (isNaN(d.getTime())) return esc(value);
            return d.toLocaleString();
        }
        function factorCell(u) {
            var mainId = String(u.main_user_id || u.external_user_id || u.factor_id_display || '');
            if (!mainId || mainId === '0' || mainId === '—') return '—';
            var title = 'Factor / Main User ID ' + mainId;
            return '<span class="ed-id" title="' + esc(title) + '">' + esc(mainId) + '</span>' +
                '<button type="button" class="ed-copy" data-copy="' + esc(mainId) + '">Copy</button>';
        }
        function softwareCell(u) {
            var name = u.software_names || 'No software assigned';
            var note = u.software_note ? '<div class="ed-sub">' + esc(u.software_note) + '</div>' : '';
            return esc(name) + note;
        }
        function accessCell(u) {
            var roleMap = {
                lead_developer: 'Lead Developer',
                developer: 'Developer',
                junior_developer: 'Junior Developer'
            };
            var levelMap = {
                operator: 'Operator',
                manager: 'Manager',
                owner: 'Owner',
                viewer: 'Viewer',
                restricted: 'Restricted'
            };
            var role = roleMap[String(u.developer_role_key || '').toLowerCase()] || '';
            var level = levelMap[String(u.factor_access_level || 'viewer').toLowerCase()] || 'Viewer';
            if (role) return role + ' · ' + level;
            return level;
        }
        function renderTable() {
            var rows = filteredUsers();
            var body = qs('edTableBody');
            qs('edCountLabel').textContent = rows.length + ' employee' + (rows.length === 1 ? '' : 's');
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="9" class="ed-empty">No employees yet. Use Add Employee, then Verify eFactor or send an invitation.</td></tr>';
                renderBulkBar();
                return;
            }
            body.innerHTML = rows.map(function (u) {
                var key = userKey(u);
                var checked = state.selected[key] ? ' checked' : '';
                var status = String(u.status || 'active').toLowerCase();
                var statusPill = status === 'active' ? 'ed-pill-ok' : 'ed-pill-inactive';
                var statusLabel = status === 'active' ? 'Active' : 'Inactive';
                var identity = u.identity_label || 'Not Registered';
                var inviteLabel = u.invitation_label || invitationLabelFromStatus(u.invitation_status) || 'Not Sent';
                var memberId = uInt(u.member_id || u.finance_user_id);
                var detailsUrl = memberId > 0 ? (detailsBase + '/' + memberId + '/details') : '#';
                var editUrl = memberId > 0 ? (editBase + '/' + memberId + '/edit') : '#';
                var actions = '<div class="ed-row-actions">';
                if (memberId > 0) {
                    actions += '<a class="ed-btn" href="' + esc(detailsUrl) + '">Details</a>';
                    actions += '<a class="ed-btn" href="' + esc(editUrl) + '">Edit</a>';
                } else {
                    actions += '<button type="button" class="ed-btn" disabled>Details</button>';
                    actions += '<button type="button" class="ed-btn" disabled>Edit</button>';
                }
                if (u.can_authorize_access) {
                    actions += '<button type="button" class="ed-btn ed-btn-primary" data-confirm="' + esc(key) + '">Grant API Guide Access</button>';
                } else if (String(u.api_guide_access_state || '') === 'Active' && memberId > 0) {
                    actions += '<a class="ed-btn" href="' + esc(editUrl) + '">Manage Access</a>';
                } else if (u.can_confirm) {
                    actions += '<button type="button" class="ed-btn ed-btn-primary" data-confirm="' + esc(key) + '">Confirm</button>';
                } else if (u.can_invite) {
                    actions += '<button type="button" class="ed-btn ed-btn-invite" data-invite="' + esc(key) + '">Invite</button>';
                } else if (u.can_resend) {
                    actions += '<button type="button" class="ed-btn ed-btn-invite" data-resend="' + esc(key) + '">Resend Invite</button>';
                }
                if (state.canDelete) {
                    actions += '<button type="button" class="ed-btn ed-btn-danger" data-delete="' + esc(key) + '">Delete</button>';
                }
                actions += '</div>';
                return '<tr>' +
                    '<td class="ed-check-cell"><input type="checkbox" data-select="' + esc(key) + '"' + checked + '></td>' +
                    '<td class="ed-emp-cell" data-label="Employee">' +
                    (memberId > 0
                        ? ('<a class="ed-name" href="' + esc(detailsUrl) + '">' + esc(u.display_name || '—') + '</a>')
                        : ('<div class="ed-name">' + esc(u.display_name || '—') + '</div>')) +
                    '<div class="ed-sub">' + esc(u.work_email || u.external_email || '') + '</div></td>' +
                    '<td data-label="Factor ID">' + factorCell(u) + '</td>' +
                    '<td data-label="eFactor Status"><div class="ed-status-stack"><span class="ed-pill ' + identityPillClass(identity) + '">' + esc(identity) + '</span>' +
                    (u.login_label ? '<div class="ed-sub">' + esc(u.login_label) + '</div>' : '') +
                    (identity === 'Verified User' && u.api_guide_access_state ? '<div class="ed-sub">' + esc(u.api_guide_access_state) + (u.api_guide_access_reason ? ' — ' + esc(u.api_guide_access_reason) : '') + '</div>' : '') +
                    '</div></td>' +
                    '<td data-label="Last Login">' + esc(formatWhen(u.last_login_at)) + '</td>' +
                    '<td data-label="Access">' + esc(accessCell(u)) + '</td>' +
                    '<td class="ed-soft-cell" data-label="Software">' + softwareCell(u) + '</td>' +
                    '<td data-label="Status"><span class="ed-pill ' + statusPill + '">' + esc(statusLabel) + '</span></td>' +
                    '<td class="ed-actions-cell" data-label="Actions">' + actions + '</td>' +
                    '</tr>';
            }).join('');
            renderBulkBar();
        }
        function invitationLabelFromStatus(status) {
            var map = {
                not_sent: 'Not Sent',
                pending: 'Pending',
                sent: 'Sent',
                accepted: 'Accepted',
                failed: 'Failed',
                expired: 'Expired'
            };
            var key = String(status || '').toLowerCase();
            return map[key] || 'Not Sent';
        }
        function identityPillClass(label) {
            var value = String(label || '').toLowerCase();
            if (value === 'verified' || value === 'verified user') return 'ed-pill-verified';
            if (value === 'needs to verify') return 'ed-pill-needs';
            if (value.indexOf('pending') !== -1) return 'ed-pill-pending';
            if (value === 'not registered') return 'ed-pill-muted';
            return 'ed-pill-muted';
        }
        function invitationPillClass(label) {
            var value = String(label || '').toLowerCase();
            if (value === 'sent') return 'ed-pill-sent';
            if (value === 'accepted') return 'ed-pill-verified';
            if (value === 'pending') return 'ed-pill-pending';
            if (value === 'failed' || value === 'expired') return 'ed-pill-danger';
            return 'ed-pill-muted';
        }
        function renderSoftwareList(containerId, selected, disabled) {
            var el = qs(containerId);
            if (!el) return;
            el.innerHTML = softwareChecksHtml(selected || [], !!disabled);
        }
        function softwareChecksHtml(selected, disabled, statusItems) {
            var items = state.software || [];
            if (!items.length) {
                var softwareMessage = String(state.software_message || '').trim();
                return '<p class="ed-sub">' + esc(softwareMessage || 'No entitled software is available to assign.') + '</p>';
            }
            var chosen = {};
            (selected || []).forEach(function (id) { chosen[String(id)] = true; });
            var statusMap = {};
            (statusItems || []).forEach(function (row) {
                if (!row) return;
                var sid = String(row.id || '');
                if (sid) statusMap[sid] = String(row.access_status || 'pending');
            });
            return items.map(function (item) {
                var id = String(item.id || '');
                var st = statusMap[id] || (chosen[id] ? 'pending' : '');
                var badge = '';
                return '<label class="ed-check"><input type="checkbox" value="' + esc(id) + '"' +
                    (chosen[id] ? ' checked' : '') + (disabled ? ' disabled' : '') +
                    '><span>' + esc(item.name || 'Software') +
                    (badge ? ' <small>(' + esc(badge) + ')</small>' : '') +
                    '</span></label>';
            }).join('');
        }
        function selectedSoftwareIds(containerId) {
            var el = qs(containerId);
            if (!el) return [];
            var ids = [];
            el.querySelectorAll('input[type="checkbox"]:checked').forEach(function (box) {
                var id = parseInt(box.value || '0', 10) || 0;
                if (id > 0) ids.push(id);
            });
            return ids;
        }
        function applyLookups() {
            fillSelect(qs('edDepartment'), state.departments, null, null, 'Select department');
            renderSoftwareList('edSoftwareList', [], false);
        }
        function renderApiStatus() {
            var el = qs('edApiStatus');
            if (!el) return;
            el.textContent = 'Invite employee → employee registers or logs into eFactor → Needs to Verify → Confirm Factor ID → employee gets API Guide Viewer access.';
        }
        function findUser(key) {
            key = String(key || '');
            var list = state.users || [];
            for (var i = 0; i < list.length; i++) {
                var u = list[i];
                if (userKey(u) === key) return u;
                if (String(uInt(u.finance_user_id)) === key && uInt(u.finance_user_id) > 0) return u;
                if (String(u.work_email || '').toLowerCase() === key.toLowerCase()) return u;
                if (String(u.erp_user_id || '') === key && uInt(u.erp_user_id) > 0) return u;
            }
            return null;
        }
        function identityCardHtml(data) {
            var user = (data && data.user) || data || {};
            if (data && data.found) {
                return '<strong>✓ eFactor Account Found</strong><dl>' +
                    '<dt>Name</dt><dd>' + esc(user.display_name || user.full_name || '—') + '</dd>' +
                    '<dt>Email</dt><dd>' + esc(user.email || '') + '</dd>' +
                    '<dt>Factor / Main User ID</dt><dd>' + esc(user.main_user_id || user.external_user_id || '—') + '</dd>' +
                    '<dt>Account</dt><dd>' + esc(user.account_status || 'active') + '</dd>' +
                    '<dt>Login</dt><dd>' + esc(user.has_logged_in ? 'Logged In' : 'Never Logged In') + '</dd>' +
                    '<dt>First Login</dt><dd>' + esc(formatWhen(user.first_login_at)) + '</dd>' +
                    '<dt>Last Login</dt><dd>' + esc(formatWhen(user.last_login_at)) + '</dd>' +
                    '<dt>Identity</dt><dd>' + esc(user.identity_status || 'verified') + '</dd></dl>';
            }
            return '<strong>eFactor Account: Not Registered</strong><p>Employee must download and login/register in the eFactor application.</p>';
        }
        function rememberCsrf(res, json) {
            var next = '';
            if (res && res.headers && csrfHeaderName) {
                next = res.headers.get(csrfHeaderName) || '';
            }
            if (!next && json && json.csrf_hash) {
                next = String(json.csrf_hash);
            }
            if (next) {
                csrfHash = next;
                if (typeof window.agCsrfRemember === 'function') {
                    window.agCsrfRemember(next);
                }
            }
        }
        async function api(path, options) {
            var opts = options || {};
            var headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            };
            if (csrfHeaderName && csrfHash) {
                headers[csrfHeaderName] = csrfHash;
            }
            if (opts.headers) {
                Object.keys(opts.headers).forEach(function (key) {
                    headers[key] = opts.headers[key];
                });
            }
            var fetchOpts = { credentials: 'same-origin', headers: headers };
            Object.keys(opts).forEach(function (key) {
                if (key !== 'headers') {
                    fetchOpts[key] = opts[key];
                }
            });
            var res = await fetch(withAuth(apiBase + path), fetchOpts);
            var json = null;
            try { json = await res.json(); } catch (e) { json = null; }
            rememberCsrf(res, json);
            if (!res.ok || !json || json.success === false) {
                var msg = (json && (json.message || (json.data && json.data.message))) || ('Request failed (' + res.status + ')');
                throw new Error(msg);
            }
            return json;
        }
        async function loadData() {
            showStatus('', true);
            try {
                var json = await api('/data');
                var data = json.data || {};
                state.users = data.users || [];
                state.software = data.software || [];
                state.software_message = data.software_message || '';
                state.departments = data.departments || [];
                state.canDelete = parseInt(String(data.can_delete == null ? '1' : data.can_delete), 10) === 1;
                state.summary = data.summary || {};
                state.factor_api = data.factor_api || {};
                renderKpis();
                renderApiStatus();
                applyLookups();
                renderTable();
                try {
                    var notice = sessionStorage.getItem('ag_team_notice');
                    if (notice) {
                        sessionStorage.removeItem('ag_team_notice');
                        showStatus(notice, true);
                    }
                } catch (ignoreNotice) {}
            } catch (err) {
                qs('edTableBody').innerHTML = '<tr><td colspan="9" class="ed-empty">' + esc(err.message) + '</td></tr>';
                showStatus(err.message, false);
            }
        }
        async function lookupFactorUser() {
            var id = typedFactorId();
            var email = String((qs('edEmail') || {}).value || '').trim();
            var phone = String((qs('edPhone') || {}).value || '').trim();
            var name = String((qs('edDisplayName') || {}).value || '').trim();
            var note = qs('edLookupNote');
            var inviteBtn = qs('edInviteBtn');
            var card = qs('edIdentityCard');
            var seq = ++lookupSeq;
            state.verified = false;
            state.canInvite = false;
            state.identity = null;
            if (inviteBtn) inviteBtn.style.display = 'none';
            if (!email && id <= 0 && !phone && !name) {
                note.className = 'ed-lookup-note is-show';
                note.textContent = 'Enter Factor ID, email, full name, or phone, then Verify eFactor.';
                if (card) card.className = 'ed-identity-card';
                return;
            }
            note.className = 'ed-lookup-note is-show';
            note.textContent = 'Verifying eFactor identity…';
            try {
                var json = await api('/verify-factor', {
                    method: 'POST',
                    body: JSON.stringify({
                        external_user_id: id,
                        email: email,
                        phone: phone,
                        name: name
                    })
                });
                if (seq !== lookupSeq) return;
                var data = json.data || {};
                var user = data.user || {};
                var returnedId = parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0;
                if (id > 0 && data.found && returnedId > 0 && returnedId !== id) {
                    data.found = false;
                    data.usable = false;
                    data.can_invite = true;
                    data.message = 'No eFactor account found for Factor / Main User ID ' + id + '.';
                    user = {};
                }
                state.identity = data;
                if (data.found) {
                    if (user.display_name || user.full_name) qs('edDisplayName').value = user.display_name || user.full_name || qs('edDisplayName').value;
                    if (user.email) qs('edEmail').value = user.email;
                    if (user.phone) qs('edPhone').value = user.phone;
                    if (qs('edDesignation') && !qs('edDesignation').value) {
                        qs('edDesignation').value = user.job_title || user.factor_role_title || '';
                    }
                    if (returnedId > 0 && qs('edExternalUserId') && typedFactorId() <= 0) {
                        qs('edExternalUserId').value = String(returnedId);
                    } else if (id > 0 && qs('edExternalUserId')) {
                        qs('edExternalUserId').value = String(id);
                    }
                }
                if (card) {
                    card.className = 'ed-identity-card is-show' + (data.found ? '' : ' warn');
                    card.innerHTML = identityCardHtml(data);
                }
                if (data.found && data.usable) {
                    state.verified = true;
                    if (inviteBtn) inviteBtn.style.display = 'none';
                    note.textContent = data.message || 'eFactor account found.';
                    refreshSaveEnabled();
                } else if (!data.found) {
                    state.verified = true;
                    state.canInvite = true;
                    if (inviteBtn) inviteBtn.style.display = 'inline-flex';
                    note.textContent = (data.message || 'No eFactor account found.') + ' Save the employee now, then send the app invitation.';
                    refreshSaveEnabled();
                } else {
                    note.textContent = data.message || 'eFactor account found but is not usable.';
                    refreshSaveEnabled();
                }
            } catch (err) {
                if (seq !== lookupSeq) return;
                state.verified = false;
                note.textContent = err.message || 'Unable to verify eFactor identity right now.';
                refreshSaveEnabled();
                if (card) {
                    card.className = 'ed-identity-card is-show warn';
                    card.innerHTML = '<strong>Unable to verify eFactor identity right now.</strong><p>Try again / Refresh.</p>';
                }
            }
        }
        async function inviteEmployees(employees, resend) {
            if (!employees.length) throw new Error('Select at least one employee.');
            var path = employees.length === 1
                ? (resend ? '/resend-invitation' : '/send-invitation')
                : '/send-invitations-bulk';
            var body = employees.length === 1
                ? (function () {
                    var fid = uInt(employees[0].member_id || employees[0].finance_user_id);
                    return {
                        member_id: fid,
                        finance_user_id: fid,
                        employee_reference: fid > 0 ? String(fid) : '',
                        email: employees[0].email || employees[0].work_email || employees[0].external_email,
                        display_name: employees[0].display_name || employees[0].name
                    };
                })()
                : { employees: employees.map(function (u) {
                    var fid = uInt(u.member_id || u.finance_user_id);
                    return {
                        member_id: fid,
                        finance_user_id: fid,
                        employee_reference: fid > 0 ? String(fid) : '',
                        name: u.display_name || u.name,
                        email: u.work_email || u.email || u.external_email
                    };
                }), resend: !!resend };
            var json = await api(path, { method: 'POST', body: JSON.stringify(body) });
            var payload = json.data || {};
            if (payload.email_sent === false || (employees.length === 1 && payload.email_sent !== true && !payload.skipped)) {
                throw new Error(payload.message || json.message || 'Invitation email could not be delivered. Use Resend Invitation to try again.');
            }
            if (employees.length > 1 && !(uInt(payload.sent) > 0) && payload.email_sent !== true) {
                throw new Error(payload.message || json.message || 'No invitations were delivered.');
            }
            return json;
        }
        function uInt(value) {
            return parseInt(value || '0', 10) || 0;
        }
        function openNamedModal(id) {
            var el = qs(id);
            if (!el) return;
            el.classList.add('is-open');
            el.setAttribute('aria-hidden', 'false');
        }
        function closeNamedModal(id) {
            var el = qs(id);
            if (!el) return;
            el.classList.remove('is-open');
            el.setAttribute('aria-hidden', 'true');
            if (id === 'edDetailsModal') {
                state.confirming = false;
                state.detailsVerified = false;
            }
            if (id === 'edDeleteModal') {
                state.deleting = false;
            }
        }
        function selectedAttr(current, value) {
            return String(current || '') === String(value) ? ' selected' : '';
        }
        function departmentOptionsHtml(selected) {
            var html = '<option value="">Select department</option>';
            var seen = {};
            (state.departments || []).forEach(function (d) {
                var v = String(d || '');
                if (!v || seen[v]) return;
                seen[v] = true;
                html += '<option value="' + esc(v) + '"' + selectedAttr(selected, v) + '>' + esc(v) + '</option>';
            });
            if (selected && !seen[String(selected)]) {
                html += '<option value="' + esc(selected) + '" selected>' + esc(selected) + '</option>';
            }
            return html;
        }
        function branchOptionsHtml(selected) {
            var html = '<option value="">Select branch</option>';
            (state.branches || []).forEach(function (b) {
                var id = String(b.id || '');
                html += '<option value="' + esc(id) + '"' + selectedAttr(selected, id) + '>' + esc(b.branch_name || ('Branch ' + id)) + '</option>';
            });
            return html;
        }
        function roleOptionsHtml(selected) {
            var html = '<option value="">Select</option>';
            (state.roles || []).forEach(function (r) {
                var id = String(r.id || '');
                html += '<option value="' + esc(id) + '"' + selectedAttr(selected, id) + '>' + esc(r.role_name || ('Role ' + id)) + '</option>';
            });
            return html;
        }
        function accessOptionsHtml(selected) {
            var labels = { viewer: 'Viewer', operator: 'Operator', manager: 'Manager', admin: 'Admin', owner: 'Owner', restricted: 'Restricted' };
            var levels = state.access_levels && state.access_levels.length
                ? state.access_levels
                : ['viewer', 'operator', 'manager', 'admin', 'owner', 'restricted'];
            var html = '';
            levels.forEach(function (level) {
                var v = String(level || '');
                if (!v) return;
                html += '<option value="' + esc(v) + '"' + selectedAttr(selected, v) + '>' + esc(labels[v] || v) + '</option>';
            });
            return html;
        }
        function roleAccessInfo(roleId) {
            return (state.role_access_map && state.role_access_map[String(roleId)]) || null;
        }
        function accessRank(level) {
            var order = { restricted: 0, viewer: 1, operator: 2, manager: 3, admin: 4, owner: 5 };
            return order[String(level || '').toLowerCase()] || 0;
        }
        function defaultAccessForUser(user) {
            var current = String((user && user.access_level) || '').toLowerCase();
            var roleIds = (user && user.role_ids_array) || [];
            var rid = (roleIds && roleIds[0]) || (user && user.role_id) || '';
            var info = roleAccessInfo(rid);
            var min = info ? String(info.minimum_access || 'viewer').toLowerCase() : 'viewer';
            if (!current) return min;
            if (accessRank(current) < accessRank(min)) return min;
            return current;
        }
        function ensureAccessMatchesRole(roleSelectId, accessSelectId) {
            var roleId = parseInt((qs(roleSelectId) && qs(roleSelectId).value) || '0', 10) || 0;
            var accessEl = qs(accessSelectId);
            if (!accessEl) return String((accessEl && accessEl.value) || 'viewer');
            var info = roleAccessInfo(roleId);
            var access = String(accessEl.value || '').toLowerCase();
            var need = info ? String(info.minimum_access || 'viewer').toLowerCase() : 'viewer';
            if (!access || accessRank(access) < accessRank(need)) {
                accessEl.value = need;
                return need;
            }
            return access;
        }
        function renderAccessCompatibility(roleSelectId, accessSelectId, warnId, applyBtnId) {
            ensureAccessMatchesRole(roleSelectId, accessSelectId);
            var warn = qs(warnId);
            var roleId = parseInt((qs(roleSelectId) && qs(roleSelectId).value) || '0', 10) || 0;
            var access = String((qs(accessSelectId) && qs(accessSelectId).value) || '').toLowerCase();
            var info = roleAccessInfo(roleId);
            if (!warn) return true;
            if (!roleId || !access || !info) {
                warn.className = 'ed-lookup-note';
                warn.textContent = '';
                return true;
            }
            var need = String(info.minimum_access || 'viewer').toLowerCase();
            if (accessRank(access) >= accessRank(need)) {
                warn.className = 'ed-lookup-note';
                warn.textContent = '';
                return true;
            }
            warn.className = 'ed-lookup-note is-show';
            warn.textContent = (info.role_name || 'This role') + ' requires at least ' + (info.minimum_access_label || need) + ' access. Access was raised to match the role.';
            if (applyBtnId && qs(applyBtnId)) {
                warn.textContent += ' Suggested: ' + (info.minimum_access_label || need) + '.';
            }
            return true;
        }
        function bindAccessCompatibility(roleSelectId, accessSelectId, warnId) {
            function run() { renderAccessCompatibility(roleSelectId, accessSelectId, warnId); }
            if (qs(roleSelectId)) qs(roleSelectId).onchange = run;
            if (qs(accessSelectId)) qs(accessSelectId).onchange = run;
            run();
        }
        async function showDetails(user, confirming, readOnly) {
            var body = qs('edDetailsBody');
            if (!body || !user) return;
            try {
                var json = await api('/details', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: uInt(user.finance_user_id),
                        erp_user_id: uInt(user.erp_user_id),
                        email: user.work_email || user.external_email || ''
                    })
                });
                var payload = json.data || json;
                var emp = payload.employee || (payload.data && payload.data.employee) || null;
                if (emp) {
                    user = Object.assign({}, user, emp);
                }
            } catch (e) {}
            state.detailsUser = user;
            state.confirming = !!confirming;
            var locked = !!readOnly && !state.confirming;
            var lock = locked ? ' disabled' : '';
            var mainId = (parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0);
            var canLogin = String(user.can_login) !== '0';
            var status = String(user.status || 'active').toLowerCase();
            var roleIds = user.role_ids_array || [];
            var selectedRole = (roleIds && roleIds[0]) || user.role_id || '';
            var titleEl = document.querySelector('#edDetailsModal h2');
            var subEl = document.querySelector('#edDetailsModal .ed-modal-head p');
            var canAssign = !!user.can_assign_software || String(user.identity_status || '').toLowerCase() === 'verified' || String(user.identity_status || '').toLowerCase() === 'api_guide_access_pending';
            var softwareLocked = locked;
            if (titleEl) titleEl.textContent = state.confirming ? 'Confirm Employee' : (locked ? 'Employee details' : 'Edit Employee');
            if (subEl) subEl.textContent = state.confirming
                ? 'Review the Factor identity, then Confirm Employee. Pending software selections activate after confirmation.'
                : (locked
                    ? 'Employee record. Use Edit to change department, designation, or software access.'
                    : 'Save stores software selections until Confirm Employee. Confirmed employees activate on save.');
            body.innerHTML = '<form id="edDetailsForm">' +
                '<div class="ed-section"><h3>Verify eFactor</h3>' +
                '<p class="ed-hint">Verify with Factor ID, email, full name, or phone. Verification alone does not confirm the employee.</p>' +
                '<div class="ed-grid">' +
                '<div class="ed-field"><label for="edEditFactorId">Factor / Main User ID</label>' +
                '<input type="text" id="edEditFactorId" inputmode="numeric" pattern="[0-9]*" autocomplete="off" value="' + esc(mainId > 0 ? String(mainId) : '') + '" placeholder="e.g. 177"' + lock + '></div>' +
                '<div class="ed-field"><label for="edEditPhone">Phone</label>' +
                '<input type="text" id="edEditPhone" name="phone" value="' + esc(user.phone || '') + '" placeholder="Phone number"' + lock + '></div>' +
                '<div class="ed-field full"><label for="edEditName">Full Name *</label>' +
                '<input type="text" id="edEditName" name="display_name" value="' + esc(user.display_name || '') + '" required' + lock + '></div>' +
                '<div class="ed-field full"><label for="edEditEmail">Email *</label>' +
                '<input type="email" id="edEditEmail" name="email" value="' + esc(user.work_email || user.external_email || '') + '" required' + lock + '></div>' +
                (locked ? '' : ('<div class="ed-field full">' +
                '<button type="button" class="ed-btn ed-btn-primary" id="edEditVerifyBtn">Verify eFactor</button>' +
                (user.can_invite || user.can_resend ? ' <button type="button" class="ed-btn" id="edEditInviteBtn">' + (user.can_resend ? 'Resend Invite' : 'Invite') + '</button>' : '') +
                '</div>')) +
                '<div class="ed-field full"><div class="ed-lookup-note" id="edEditLookupNote"></div></div>' +
                '<div class="ed-field full"><div class="ed-identity-card" id="edEditIdentityCard"></div></div>' +
                '</div></div>' +
                '<div class="ed-section"><h3>Work Details</h3>' +
                '<p class="ed-hint">Choose Developer Role and Factor Access Level separately. Eligible software comes from the API Guide catalogue. Software activates after verification, confirmation, and Factor entitlement checks.</p>' +
                '<div class="ed-grid">' +
                '<div class="ed-field"><label for="edEditDepartment">Department</label>' +
                '<select id="edEditDepartment" name="department"' + lock + '>' + departmentOptionsHtml(user.department || '') + '</select></div>' +
                '<div class="ed-field"><label for="edEditDesignation">Designation</label>' +
                '<input type="text" id="edEditDesignation" name="designation" value="' + esc(user.designation || '') + '"' + lock + '></div>' +
                '<div class="ed-field"><label>API Guide Access</label><input type="text" value="Viewer" readonly></div>' +
                '<div class="ed-field"><label for="edEditStatus">Status</label>' +
                '<select id="edEditStatus" name="status"' + lock + '>' +
                '<option value="active"' + selectedAttr(status, 'active') + '>Active</option>' +
                '<option value="inactive"' + selectedAttr(status, 'inactive') + '>Inactive</option>' +
                '</select></div>' +
                '<div class="ed-field full"><label>Software Access</label><div id="edEditSoftware">' +
                (String(user.developer_role_key || '') === 'lead_developer'
                    ? '<p class="ed-hint"><strong>API Guide</strong><br>Full catalogue access</p>'
                    : softwareChecksHtml(user.software_ids || [], softwareLocked, user.software_items || [])) +
                '</div>' +
                (!locked && !canAssign ? '<p class="ed-hint">Selections are stored until Confirm Employee activates them.</p>' : '') +
                '</div></div>' +
                '<div class="ed-section"><h3>Identity status</h3>' +
                '<dl class="ed-identity-card is-show" style="display:grid;">' +
                '<dt>Employee</dt><dd>' + esc(user.display_name || '—') + '</dd>' +
                '<dt>Factor ID</dt><dd>' + esc(mainId > 0 ? String(mainId) : '—') + '</dd>' +
                '<dt>eFactor Status</dt><dd>' + esc(user.identity_label || '—') + '</dd>' +
                '<dt>API Guide Access</dt><dd>' + esc((user.api_guide_access_state || '—') + (user.api_guide_access_reason ? ' — ' + user.api_guide_access_reason : '')) + '</dd>' +
                '<dt>Last Login</dt><dd>' + esc(formatWhen(user.last_login_at)) + '</dd>' +
                '<dt>Phone</dt><dd>' + esc(user.phone || '—') + '</dd>' +
                '<dt>Department</dt><dd>' + esc(user.department || '—') + '</dd>' +
                '<dt>Designation</dt><dd>' + esc(user.designation || '—') + '</dd>' +
                '<dt>Developer Role</dt><dd>' + esc(accessCell(user).split(' · ')[0] || '—') + '</dd>' +
                '<dt>Software Access</dt><dd>' + softwareCell(user) + '</dd>' +
                '<dt>Status</dt><dd>' + esc(user.status || '—') + '</dd>' +
                '</dl></div>' +
                '<div class="ed-field full"><div class="ed-lookup-note" id="edDetailsSaveError"></div></div>' +
                '<div class="ed-modal-foot" style="padding:0;border:0;">' +
                '<button type="button" class="ed-btn" data-ed-close="details">Close</button>' +
                ((!locked && state.canDelete) ? '<button type="button" class="ed-btn ed-btn-danger" id="edDetailsDeleteBtn">Delete Employee</button>' : '') +
                (locked ? '' : (state.confirming
                    ? '<button type="button" class="ed-btn ed-btn-primary" id="edDetailsConfirmBtn">Confirm Employee</button>'
                    : '<button type="submit" class="ed-btn ed-btn-primary" id="edDetailsSaveBtn">Save changes</button>' +
                      (canAssign ? ' <button type="button" class="ed-btn ed-btn-primary" id="edDetailsAssignBtn">Assign Software</button>' : '')
                )) +
                '</div></form>';
            state.detailsVerified = String(user.identity_status || '').toLowerCase() === 'needs_verify' || String(user.identity_status || '').toLowerCase() === 'verified' || String(user.identity_status || '').toLowerCase() === 'api_guide_access_pending';
            bindEditIdentityActions();
            if (qs('edDetailsDeleteBtn')) {
                qs('edDetailsDeleteBtn').onclick = function () {
                    closeNamedModal('edDetailsModal');
                    openDeleteModal(user);
                };
            }
            openNamedModal('edDetailsModal');
            if (qs('edDetailsConfirmBtn')) {
                qs('edDetailsConfirmBtn').onclick = function () { confirmEmployeeAction(); };
            }
            if (qs('edDetailsAssignBtn')) {
                qs('edDetailsAssignBtn').onclick = function () { assignSoftwareAction(); };
            }
            if (state.confirming && qs('edEditVerifyBtn') && (mainId > 0 || String((qs('edEditEmail') || {}).value || '').trim())) {
                setTimeout(function () {
                    if (qs('edEditVerifyBtn')) qs('edEditVerifyBtn').click();
                }, 0);
            }
        }
        function bindEditIdentityActions() {
            if (qs('edEditVerifyBtn')) {
                qs('edEditVerifyBtn').onclick = async function () {
                    var note = qs('edEditLookupNote');
                    var card = qs('edEditIdentityCard');
                    var raw = String((qs('edEditFactorId') || {}).value || '').replace(/[^\d]/g, '');
                    var id = parseInt(raw, 10) || 0;
                    var email = String((qs('edEditEmail') || {}).value || '').trim();
                    var phone = String((qs('edEditPhone') || {}).value || '').trim();
                    var name = String((qs('edEditName') || {}).value || '').trim();
                    var member = state.detailsUser || {};
                    if (!id && !email && !phone && !name) {
                        if (note) {
                            note.className = 'ed-lookup-note is-show';
                            note.textContent = 'Enter a Factor ID, email, full name, or phone, then Verify.';
                        }
                        return;
                    }
                    if (note) {
                        note.className = 'ed-lookup-note is-show';
                        note.textContent = 'Verifying eFactor identity…';
                    }
                    try {
                        var json = await api('/verify-factor', {
                            method: 'POST',
                            body: JSON.stringify({
                                member_id: uInt(member.member_id || member.finance_user_id),
                                finance_user_id: uInt(member.finance_user_id || member.member_id),
                                external_user_id: id,
                                email: email,
                                phone: phone,
                                name: name
                            })
                        });
                        var data = json.data || {};
                        var user = data.user || {};
                        var returnedId = parseInt(user.main_user_id || user.external_user_id || 0, 10) || 0;
                        if (id > 0 && data.found && returnedId > 0 && returnedId !== id) {
                            data.found = false;
                            data.usable = false;
                        }
                        state.detailsVerified = !!(data.found && data.usable && !data.wrong_company);
                        if (data.found && returnedId > 0 && qs('edEditFactorId')) {
                            qs('edEditFactorId').value = String(returnedId);
                        }
                        if (data.found && user.email && qs('edEditEmail')) {
                            qs('edEditEmail').value = user.email;
                        }
                        if (data.found && (user.display_name || user.full_name) && qs('edEditName')) {
                            qs('edEditName').value = user.display_name || user.full_name;
                        }
                        if (data.found && user.phone && qs('edEditPhone')) {
                            qs('edEditPhone').value = user.phone;
                        }
                        if (card) {
                            card.className = 'ed-identity-card is-show' + (data.found && !data.wrong_company ? '' : ' warn');
                            card.innerHTML = identityCardHtml(data);
                        }
                        if (note) {
                            note.textContent = data.found && data.usable
                                ? (state.confirming
                                    ? 'eFactor account found. Click Confirm Employee to link this Factor ID. Software is not assigned yet.'
                                    : 'eFactor account found. Use Confirm Employee when you are ready — this does not assign software.')
                                : (data.message || 'No eFactor account found.');
                        }
                    } catch (err) {
                        state.detailsVerified = false;
                        if (note) note.textContent = err.message || 'Unable to verify right now.';
                    }
                };
            }
            if (qs('edEditInviteBtn')) {
                qs('edEditInviteBtn').onclick = async function () {
                    var user = state.detailsUser;
                    if (!user) return;
                    var btn = qs('edEditInviteBtn');
                    if (btn) btn.disabled = true;
                    try {
                        var json = await inviteEmployees([user], !!user.can_resend);
                        showStatus(json.message || ((json.data || {}).message) || 'Invitation sent.', true);
                        closeNamedModal('edDetailsModal');
                        await loadData();
                    } catch (err) {
                        showStatus(err.message, false);
                        try { await loadData(); } catch (e) {}
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Resend Invite';
                        }
                    }
                };
            }
        }
        function openDeleteModal(user) {
            if (!state.canDelete || !user) {
                showStatus('You do not have permission to delete employees.', false);
                return;
            }
            if (uInt(user.finance_user_id) <= 0 && uInt(user.erp_user_id) <= 0 && uInt(user.external_user_id || user.main_user_id) <= 0 && !String(user.work_email || user.external_email || '').trim()) {
                showStatus('This employee could not be identified for delete.', false);
                return;
            }
            state.detailsUser = user;
            var body = qs('edDeleteBody');
            if (body) {
                body.innerHTML = '<p><strong>' + esc(user.display_name || 'Employee') + '</strong></p>' +
                    '<p class="ed-sub">' + esc(user.work_email || user.external_email || '') + '</p>' +
                    '<p>This removes the employee from API Guide and revokes their API Guide software access.</p>' +
                    '<p>Their eFactor account will not be deleted.</p>';
            }
            openNamedModal('edDeleteModal');
        }
        async function confirmDeleteEmployee() {
            var user = state.detailsUser;
            var btn = qs('edDeleteConfirmBtn');
            if (!state.canDelete || !user) {
                showStatus('You do not have permission to delete employees.', false);
                return;
            }
            if (state.deleting) return;
            state.deleting = true;
            if (btn) btn.disabled = true;
            try {
                var json = await api('/delete-employee', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: uInt(user.finance_user_id),
                        erp_user_id: uInt(user.erp_user_id),
                        external_user_id: uInt(user.external_user_id || user.main_user_id),
                        email: user.work_email || user.external_email || ''
                    })
                });
                closeNamedModal('edDeleteModal');
                showStatus(json.message || 'Employee deleted.', true);
                await loadData();
            } catch (err) {
                showStatus(err.message, false);
            } finally {
                state.deleting = false;
                if (btn) btn.disabled = false;
            }
        }
        async function saveDetails() {
            var user = state.detailsUser;
            var saveErr = qs('edDetailsSaveError');
            if (saveErr) {
                saveErr.className = 'ed-lookup-note';
                saveErr.textContent = '';
            }
            if (!user) {
                var msg = 'This employee cannot be edited yet.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = msg; }
                showStatus(msg, false);
                return;
            }
            if (state.confirming) {
                return confirmEmployeeAction();
            }
            var btn = qs('edDetailsSaveBtn');
            if (btn) btn.disabled = true;
            try {
                var json = await api('/update-employee', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: parseInt(user.finance_user_id || '0', 10) || 0,
                        member_id: parseInt(user.member_id || user.finance_user_id || '0', 10) || 0,
                        display_name: qs('edEditName').value.trim(),
                        email: qs('edEditEmail').value.trim(),
                        phone: qs('edEditPhone').value.trim(),
                        department: qs('edEditDepartment').value,
                        designation: qs('edEditDesignation').value.trim(),
                        access_level: 'viewer',
                        status: qs('edEditStatus').value,
                        software_ids: selectedSoftwareIds('edEditSoftware')
                    })
                });
                closeNamedModal('edDetailsModal');
                showStatus(json.message || 'Employee details saved.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Save failed.';
                }
                showStatus(err.message, false);
            } finally {
                if (btn) btn.disabled = false;
            }
        }
        async function confirmEmployeeAction() {
            var user = state.detailsUser;
            var saveErr = qs('edDetailsSaveError');
            if (!user) return;
            var btn = qs('edDetailsConfirmBtn') || qs('edDetailsSaveBtn');
            if (btn) btn.disabled = true;
            try {
                var json = await api('/confirm-employee', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: uInt(user.finance_user_id || user.member_id),
                        member_id: uInt(user.member_id || user.finance_user_id),
                        external_user_id: parseInt(String((qs('edEditFactorId') || {}).value || user.external_user_id || user.main_user_id || '').replace(/[^\d]/g, ''), 10) || 0
                    })
                });
                closeNamedModal('edDetailsModal');
                showStatus(json.message || 'Employee confirmed.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Confirmation failed.';
                }
                showStatus(err.message, false);
            } finally {
                if (btn) btn.disabled = false;
            }
        }
        async function assignSoftwareAction() {
            var user = state.detailsUser;
            var saveErr = qs('edDetailsSaveError');
            if (!user) return;
            var btn = qs('edDetailsAssignBtn');
            if (btn) btn.disabled = true;
            try {
                var json = await api('/assign-software', {
                    method: 'POST',
                    body: JSON.stringify({
                        finance_user_id: uInt(user.finance_user_id || user.member_id),
                        member_id: uInt(user.member_id || user.finance_user_id),
                        software_ids: selectedSoftwareIds('edEditSoftware')
                    })
                });
                closeNamedModal('edDetailsModal');
                showStatus(json.message || 'Software access updated.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Software assignment failed.';
                }
                showStatus(err.message, false);
            } finally {
                if (btn) btn.disabled = false;
            }
        }
        function openBulkModal(resend) {
            var selected = selectedUsers();
            var inviteable = selected.filter(function (u) {
                return resend ? u.can_resend : (u.can_invite || u.can_resend || (String(u.identity_label) !== 'Verified' && String(u.identity_label) !== 'Verified User'));
            });
            var skipped = selected.length - inviteable.length;
            state.bulkResend = !!resend;
            state.bulkTargets = inviteable;
            qs('edBulkModalSummary').textContent = inviteable.length + ' employees selected' + (skipped ? ('. ' + skipped + ' verified employee skipped.') : '');
            qs('edBulkModalBody').innerHTML = inviteable.map(function (u) {
                return '<div><strong>' + esc(u.display_name || '') + '</strong><div class="ed-sub">' + esc(u.work_email || '') + '</div></div>';
            }).join('') || '<p>No employees to invite.</p>';
            qs('edBulkConfirmBtn').textContent = (resend ? 'Resend ' : 'Send ') + inviteable.length + ' Invitation' + (inviteable.length === 1 ? '' : 's');
            qs('edBulkConfirmBtn').disabled = !inviteable.length;
            openNamedModal('edBulkModal');
        }

        if (qs('edRefreshBtn')) qs('edRefreshBtn').addEventListener('click', async function () {
            var btn = qs('edRefreshBtn');
            btn.disabled = true;
            showStatus('Refreshing eFactor identities…', true);
            try {
                var json = await api('/refresh-from-factor', { method: 'POST', body: JSON.stringify({}) });
                await loadData();
                showStatus(json.message || 'Employee identities refreshed.', true);
            } catch (err) {
                showStatus(err.message || 'Unable to refresh eFactor identities.', false);
            } finally {
                btn.disabled = false;
            }
        });
        if (qs('edSyncFactorBtn')) qs('edSyncFactorBtn').addEventListener('click', async function () {
            var btn = qs('edSyncFactorBtn');
            btn.disabled = true;
            try {
                await loadData();
                showStatus('Directory reloaded.', true);
            } catch (err) {
                showStatus(err.message, false);
            } finally {
                btn.disabled = false;
            }
        });
        if (qs('edSearch')) qs('edSearch').addEventListener('input', renderTable);
        if (qs('edIdentityFilter')) qs('edIdentityFilter').addEventListener('change', renderTable);
        if (qs('edVerifyBtn')) qs('edVerifyBtn').addEventListener('click', lookupFactorUser);
        if (qs('edInviteBtn')) {
            qs('edInviteBtn').addEventListener('click', async function () {
                var btn = qs('edInviteBtn');
                if (btn) btn.disabled = true;
                try {
                    var draft = {
                        member_id: 0,
                        finance_user_id: 0,
                        email: qs('edEmail').value.trim(),
                        work_email: qs('edEmail').value.trim(),
                        display_name: qs('edDisplayName').value.trim(),
                        phone: qs('edPhone').value.trim(),
                        department: qs('edDepartment').value,
                        designation: qs('edDesignation').value.trim(),
                        status: qs('edStatus').value,
                        software_ids: selectedSoftwareIds('edSoftwareList'),
                        external_user_id: typedFactorId()
                    };
                    var json = await api('/send-invitation', {
                        method: 'POST',
                        body: JSON.stringify(draft)
                    });
                    var sent = json.data || {};
                    if (!sent.email_sent) {
                        throw new Error(sent.message || json.message || 'Invitation email could not be delivered.');
                    }
                    showStatus(json.message || sent.message || 'Invitation sent successfully.', true);
                    closeModal();
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e) {}
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }
        document.querySelectorAll('[data-ed-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal();
                closeNamedModal('edDetailsModal');
                closeNamedModal('edBulkModal');
                closeNamedModal('edDeleteModal');
            });
        });
        if (qs('edEmployeeModal')) {
            qs('edEmployeeModal').addEventListener('click', function (e) {
                if (e.target === qs('edEmployeeModal')) closeModal();
            });
        }
        if (qs('edDetailsModal')) {
            qs('edDetailsModal').addEventListener('click', function (e) {
                if (e.target === qs('edDetailsModal')) closeNamedModal('edDetailsModal');
                if (e.target.closest('[data-ed-close="details"]')) closeNamedModal('edDetailsModal');
            });
            qs('edDetailsModal').addEventListener('submit', function (e) {
                if (e.target && e.target.id === 'edDetailsForm') {
                    e.preventDefault();
                    saveDetails();
                }
            });
        }
        if (qs('edBulkModal')) {
            qs('edBulkModal').addEventListener('click', function (e) {
                if (e.target === qs('edBulkModal')) closeNamedModal('edBulkModal');
            });
        }
        if (qs('edDeleteModal')) {
            qs('edDeleteModal').addEventListener('click', function (e) {
                if (e.target === qs('edDeleteModal')) closeNamedModal('edDeleteModal');
            });
        }
        if (qs('edDeleteConfirmBtn')) {
            qs('edDeleteConfirmBtn').addEventListener('click', confirmDeleteEmployee);
        }
        if (qs('edExternalUserId')) qs('edExternalUserId').addEventListener('input', function () {
            lookupSeq += 1;
            clearVerification();
        });
        if (qs('edEmail')) qs('edEmail').addEventListener('input', function () {
            lookupSeq += 1;
            clearVerification();
        });
        if (qs('edDisplayName')) qs('edDisplayName').addEventListener('input', refreshSaveEnabled);
        if (qs('edEmail')) qs('edEmail').addEventListener('input', refreshSaveEnabled);
        if (qs('edEmail')) qs('edEmail').addEventListener('change', refreshSaveEnabled);
        qs('edTableBody').addEventListener('click', async function (e) {
            var copy = e.target.closest('[data-copy]');
            if (copy) {
                var value = copy.getAttribute('data-copy') || '';
                if (navigator.clipboard && value) navigator.clipboard.writeText(value);
                showStatus('Factor / Main User ID copied.', true);
                return;
            }
            var select = e.target.closest('[data-select]');
            if (select) {
                state.selected[select.getAttribute('data-select')] = select.checked;
                renderBulkBar();
                return;
            }
            var confirmBtn = e.target.closest('[data-confirm]');
            if (confirmBtn) {
                var userC = findUser(confirmBtn.getAttribute('data-confirm'));
                if (!userC) return;
                var mid = uInt(userC.member_id || userC.finance_user_id);
                if (mid > 0) {
                    window.location.href = detailsBase + '/' + mid + '/details';
                    return;
                }
                return;
            }
            var deleteBtn = e.target.closest('[data-delete]');
            if (deleteBtn) {
                openDeleteModal(findUser(deleteBtn.getAttribute('data-delete')));
                return;
            }
            var invite = e.target.closest('[data-invite]');
            if (invite) {
                var user = findUser(invite.getAttribute('data-invite'));
                if (!user) return;
                invite.disabled = true;
                try {
                    var json = await inviteEmployees([user], false);
                    showStatus(json.message || ((json.data || {}).message) || 'Invitation sent successfully.', true);
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e2) {}
                } finally {
                    invite.disabled = false;
                }
                return;
            }
            var resend = e.target.closest('[data-resend]');
            if (resend) {
                var userR = findUser(resend.getAttribute('data-resend'));
                if (!userR) return;
                resend.disabled = true;
                try {
                    var jsonR = await inviteEmployees([userR], true);
                    showStatus(jsonR.message || ((jsonR.data || {}).message) || 'Invitation resent.', true);
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e2) {}
                } finally {
                    resend.disabled = false;
                }
            }
        });
        if (qs('edSelectAll')) {
            qs('edSelectAll').addEventListener('change', function () {
                var on = qs('edSelectAll').checked;
                filteredUsers().forEach(function (u) {
                    var key = userKey(u);
                    if (on) state.selected[key] = true;
                    else delete state.selected[key];
                });
                renderTable();
            });
        }
        if (qs('edBulkInviteBtn')) qs('edBulkInviteBtn').addEventListener('click', function () { openBulkModal(false); });
        if (qs('edBulkResendBtn')) qs('edBulkResendBtn').addEventListener('click', function () { openBulkModal(true); });
        if (qs('edBulkClearBtn')) qs('edBulkClearBtn').addEventListener('click', function () {
            state.selected = {};
            if (qs('edSelectAll')) qs('edSelectAll').checked = false;
            renderTable();
        });
        if (qs('edBulkConfirmBtn')) {
            qs('edBulkConfirmBtn').addEventListener('click', async function () {
                var targets = state.bulkTargets || [];
                qs('edBulkConfirmBtn').disabled = true;
                try {
                    var json = await inviteEmployees(targets, !!state.bulkResend);
                    closeNamedModal('edBulkModal');
                    showStatus(json.message || ((json.data || {}).message) || 'Invitations processed.', true);
                    state.selected = {};
                    await loadData();
                } catch (err) {
                    showStatus(err.message, false);
                    try { await loadData(); } catch (e) {}
                } finally {
                    qs('edBulkConfirmBtn').disabled = false;
                }
            });
        }

        if (qs('edEmployeeForm')) qs('edEmployeeForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var name = qs('edDisplayName').value.trim();
            var email = qs('edEmail').value.trim();
            var saveErr = qs('edAddSaveError');
            if (saveErr) { saveErr.className = 'ed-lookup-note'; saveErr.textContent = ''; }
            if (!name || !email) {
                var need = 'Name and email are required to save the employee.';
                if (saveErr) { saveErr.className = 'ed-lookup-note is-show'; saveErr.textContent = need; }
                showStatus(need, false);
                return;
            }
            var btn = qs('edSaveEmployeeBtn');
            if (btn) btn.disabled = true;
            try {
                var payload = {
                    external_user_id: typedFactorId(),
                    display_name: qs('edDisplayName').value.trim(),
                    email: qs('edEmail').value.trim(),
                    phone: qs('edPhone').value.trim(),
                    department: qs('edDepartment').value,
                    designation: qs('edDesignation').value.trim(),
                    access_level: 'viewer',
                    status: qs('edStatus').value,
                    software_ids: selectedSoftwareIds('edSoftwareList')
                };
                var json = await api('/save-employee', { method: 'POST', body: JSON.stringify(payload) });
                closeModal();
                showStatus(json.message || 'Employee saved.', true);
                await loadData();
            } catch (err) {
                if (saveErr) {
                    saveErr.className = 'ed-lookup-note is-show';
                    saveErr.textContent = err.message || 'Employee could not be saved.';
                }
                showStatus(err.message, false);
                if (btn) btn.disabled = false;
            }
        });

        loadData();
    })();
    </script>
</section>

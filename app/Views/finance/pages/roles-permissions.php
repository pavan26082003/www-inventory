<?php
$rpApiBase = function_exists('site_url') ? site_url('finance/roles-permissions') : '/index.php/finance/roles-permissions';
$rpAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="fincore-rp-page" data-rp-page>
    <style>
        .fincore-rp-page {
            --rp-card: var(--erp-surface);
            --rp-card-soft: var(--erp-surface-soft);
            --rp-page-soft: var(--erp-app-bg);
            --rp-text: var(--erp-text);
            --rp-text-soft: var(--erp-text-soft);
            --rp-muted: var(--erp-muted);
            --rp-muted-2: var(--erp-muted-2);
            --rp-line: var(--erp-line);
            --rp-line-strong: var(--erp-line-strong);
            --rp-control-border: var(--erp-control-border);
            --rp-primary: var(--erp-primary-dark);
            --rp-primary-text: var(--erp-action-primary-text);
            --rp-primary-soft: var(--erp-primary-soft);
            --rp-info: var(--erp-info);
            --rp-info-soft: var(--erp-info-soft);
            --rp-success: var(--erp-success);
            --rp-success-soft: var(--erp-success-soft);
            --rp-warning: var(--erp-warning);
            --rp-warning-soft: var(--erp-warning-soft);
            --rp-danger: var(--erp-danger);
            --rp-danger-soft: var(--erp-danger-soft);
            --rp-shadow: var(--erp-shadow-sm);
            --rp-radius-sm: var(--erp-radius-sm);
            --rp-radius-md: var(--erp-radius-md);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--rp-text);
            font-family: var(--inv-font, system-ui, sans-serif);
            font-size: 12px;
        }

        .fincore-rp-page *,
        .fincore-rp-page *::before,
        .fincore-rp-page *::after { box-sizing: border-box; }

        .fincore-rp-page button,
        .fincore-rp-page input,
        .fincore-rp-page select,
        .fincore-rp-page textarea { font: inherit; }

        .rp-shell {
            display: grid;
            gap: 12px;
            width: 100%;
            min-width: 0;
        }

        .rp-card {
            background: var(--rp-card) !important;
            border: 1px solid var(--rp-line) !important;
            border-radius: var(--rp-radius-md) !important;
            box-shadow: var(--rp-shadow) !important;
            color: var(--rp-text) !important;
            min-width: 0;
        }

        .rp-titlebar {
            min-height: 78px;
            padding: 16px 18px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }

        .rp-title-left {
            min-width: 0;
        }

        .rp-badge {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            padding: 3px 8px;
            border-radius: var(--rp-radius-sm);
            background: var(--rp-primary-soft);
            color: var(--rp-text-soft);
            border: 1px solid var(--rp-line);
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .rp-titlebar h1 {
            margin: 8px 0 4px;
            color: var(--rp-text);
            font-size: 24px;
            line-height: 1.1;
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .rp-titlebar p {
            margin: 0;
            color: var(--rp-muted);
            font-size: 12.5px;
            line-height: 1.45;
            font-weight: 500;
        }

        .rp-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }

        .rp-btn,
        .rp-primary,
        .rp-icon {
            border: 1px solid var(--erp-action-secondary-border) !important;
            background: var(--erp-action-secondary-bg) !important;
            color: var(--erp-action-secondary-text) !important;
            min-height: 36px;
            border-radius: var(--rp-radius-sm) !important;
            padding: 0 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            box-shadow: none !important;
            transition: background .16s ease, border-color .16s ease, color .16s ease;
        }

        .rp-primary {
            background: var(--erp-action-primary-bg) !important;
            border-color: var(--erp-action-primary-border) !important;
            color: var(--erp-action-primary-text) !important;
        }

        .rp-primary svg,
        .rp-primary i {
            color: var(--erp-action-primary-text) !important;
            stroke: var(--erp-action-primary-text) !important;
        }

        .rp-btn:hover,
        .rp-icon:hover {
            background: var(--erp-action-hover-bg) !important;
            border-color: var(--rp-line-strong) !important;
            color: var(--rp-text) !important;
        }

        .rp-icon {
            width: 36px;
            padding: 0;
        }

        .rp-btn svg,
        .rp-primary svg,
        .rp-icon svg {
            width: 14px;
            height: 14px;
        }

        .rp-toolbar {
            padding: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .rp-search-wrap {
            flex: 1 1 340px;
            min-width: 250px;
            position: relative;
        }

        .rp-search-wrap svg {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: var(--rp-muted);
            pointer-events: none;
        }

        .rp-search {
            width: 100%;
            height: 38px;
            border: 1px solid var(--rp-control-border) !important;
            border-radius: var(--rp-radius-sm) !important;
            background: var(--rp-card) !important;
            color: var(--rp-text) !important;
            outline: none;
            padding: 0 12px 0 34px;
            font-size: 12px;
            font-weight: 550;
            box-shadow: none !important;
        }

        .rp-toolbar-note {
            flex: 0 0 auto;
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            padding: 0 11px;
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-sm);
            color: var(--rp-muted);
            background: var(--rp-card-soft);
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .rp-users-toolbar {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }

        .rp-field.inline {
            align-items: center;
            display: inline-flex;
            flex-direction: row;
            gap: 8px;
            margin: 0;
        }

        .rp-field.inline span {
            color: var(--rp-muted);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .rp-field.inline .rp-select {
            min-width: 220px;
        }

        .rp-kpi-row {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
        }

        .rp-kpi-row .fc-kpi-card,
        .rp-kpi-row .rp-kpi {
            width: 100%;
            min-height: 88px;
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-md);
            background: var(--rp-card);
            box-shadow: var(--rp-shadow);
            padding: 14px 14px 13px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-align: left;
            cursor: pointer;
            transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease, background .18s ease;
        }

        .rp-kpi-row .fc-kpi-card:hover,
        .rp-kpi-row .rp-kpi:hover {
            border-color: rgba(124, 58, 237, .28);
            box-shadow: 0 10px 24px rgba(124, 58, 237, .08);
            transform: translateY(-1px);
        }

        .rp-kpi-row .fc-kpi-card.is-active,
        .rp-kpi-row .rp-kpi.is-active {
            border-color: rgba(124, 58, 237, .45);
            background: linear-gradient(180deg, rgba(124, 58, 237, .06), rgba(124, 58, 237, .015));
            box-shadow: 0 12px 28px rgba(124, 58, 237, .10);
        }

        .rp-kpi-row .fc-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 40px;
            background: linear-gradient(135deg, rgba(124, 58, 237, .13), rgba(124, 58, 237, .055));
            color: #7c3aed;
        }

        .rp-kpi-row .fc-kpi-icon svg { width: 19px; height: 19px; }

        .rp-kpi-row .fc-kpi-copy {
            min-width: 0;
            display: grid;
            gap: 4px;
        }

        .rp-kpi-row .fc-kpi-copy small {
            color: var(--rp-muted);
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
        }

        .rp-kpi-row .fc-kpi-copy strong {
            color: var(--rp-text);
            font-size: 22px;
            font-weight: 650;
            line-height: 1;
        }

        .rp-kpi-row .fc-kpi-copy .note,
        .rp-kpi-row .fc-kpi-copy .gl-kpi-note {
            color: var(--rp-muted);
            font-size: 11px;
            font-weight: 550;
            line-height: 1.35;
        }

        .rp-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .rp-kpi {
            min-height: 92px;
            padding: 15px 16px;
            display: grid;
            align-content: center;
            gap: 7px;
            position: relative;
            overflow: hidden;
        }

        .rp-kpi::before {
            content: "";
            position: absolute;
            left: 0;
            top: 16px;
            bottom: 16px;
            width: 3px;
            border-radius: 0 var(--rp-radius-sm) var(--rp-radius-sm) 0;
            background: var(--rp-primary);
        }

        .rp-kpi small {
            color: var(--rp-muted);
            font-size: 10.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
        }

        .rp-kpi strong {
            color: var(--rp-text);
            font-size: 24px;
            font-weight: 600;
            line-height: 1;
        }

        .rp-kpi span {
            color: var(--rp-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .rp-panel {
            overflow: hidden;
        }

        .rp-panel-head {
            padding: 14px 16px 12px;
            border-bottom: 1px solid var(--rp-line);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .rp-panel-title strong {
            display: block;
            font-size: 16px;
            color: var(--rp-text);
            font-weight: 600;
        }

        .rp-panel-title span {
            display: block;
            margin-top: 4px;
            color: var(--rp-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .rp-tabs {
            display: flex;
            gap: 6px;
            padding: 6px;
            margin: 0 14px 14px;
            overflow-x: auto;
            background: var(--rp-card);
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-md);
        }

        .rp-tab {
            border: 1px solid transparent;
            background: transparent;
            color: var(--rp-muted);
            border-radius: var(--rp-radius-sm);
            min-height: 34px;
            padding: 0 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .rp-tab.is-active {
            background: var(--erp-sidebar-active-bg) !important;
            color: var(--erp-sidebar-active-text) !important;
            border-color: var(--erp-sidebar-active-bg) !important;
        }

        .rp-body {
            padding: 14px;
        }

        .rp-role-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .rp-role {
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-md);
            background: var(--rp-card);
            padding: 14px;
            min-width: 0;
        }

        .rp-role-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 8px;
        }

        .rp-role h3 {
            margin: 0;
            font-size: 14px;
            line-height: 1.15;
            color: var(--rp-text);
            font-weight: 600;
        }

        .rp-role code {
            display: block;
            margin-top: 4px;
            color: var(--rp-muted);
            font-size: 10.5px;
            background: transparent;
        }

        .rp-role p {
            margin: 0 0 12px;
            min-height: 34px;
            color: var(--rp-text-soft);
            font-size: 11.5px;
            line-height: 1.42;
            font-weight: 500;
        }

        .rp-permission-key {
            color: var(--rp-muted);
            font-size: 10.5px;
            font-weight: 500;
        }

        .rp-chip {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            border-radius: var(--rp-radius-sm);
            padding: 0 8px;
            background: var(--rp-info-soft);
            color: var(--rp-info);
            font-size: 10.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .rp-chip.green { background: var(--rp-success-soft); color: var(--rp-success); }
        .rp-chip.orange { background: var(--rp-warning-soft); color: var(--rp-warning); }
        .rp-chip.red { background: var(--rp-danger-soft); color: var(--rp-danger); }

        .rp-role-meta {
            color: var(--rp-muted);
            font-size: 11px;
            font-weight: 550;
            margin-bottom: 10px;
        }

        .rp-table-wrap {
            width: 100%;
            max-height: min(70vh, 720px);
            overflow: auto;
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-md);
            background: var(--rp-card);
        }

        .rp-table {
            width: 100%;
            min-width: 980px;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--rp-card);
        }

        .rp-table th,
        .rp-table td {
            border-bottom: 1px solid var(--rp-line);
            padding: 11px 10px;
            text-align: left;
            white-space: nowrap;
            vertical-align: middle;
            font-size: 12px;
            font-weight: 550;
        }

        .rp-table th {
            background: var(--rp-card-soft);
            color: var(--rp-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .025em;
            position: sticky;
            top: 0;
            z-index: 3;
            box-shadow: 0 1px 0 var(--rp-line);
        }

        .rp-table th:first-child,
        .rp-table td:first-child {
            position: sticky;
            left: 0;
            z-index: 2;
            background: var(--rp-card);
            min-width: 220px;
            box-shadow: 1px 0 0 var(--rp-line);
        }

        .rp-table th:first-child {
            z-index: 4;
            background: var(--rp-card-soft);
        }

        .rp-module-row td:first-child {
            background: var(--rp-primary-soft);
        }

        .rp-table td {
            color: var(--rp-text-soft);
        }

        .rp-table tr:last-child td {
            border-bottom: 0;
        }

        .rp-module-row td {
            background: var(--rp-primary-soft);
            color: var(--rp-text);
            font-weight: 600;
            letter-spacing: .02em;
        }

        .rp-table td.rp-toggle-cell {
            text-align: center;
            width: 88px;
        }

        .rp-switch {
            --rp-switch-w: 46px;
            --rp-switch-h: 26px;
            --rp-switch-pad: 3px;
            width: var(--rp-switch-w);
            height: var(--rp-switch-h);
            border: 0;
            border-radius: 999px;
            background: #d8dee9;
            padding: var(--rp-switch-pad);
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            cursor: pointer;
            position: relative;
            vertical-align: middle;
            transition: background .22s cubic-bezier(.4, 0, .2, 1), box-shadow .22s ease, transform .12s ease;
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, .08);
        }

        .rp-switch:hover:not(:disabled) {
            background: #c9d2e0;
        }

        .rp-switch:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, .22);
        }

        .rp-switch:active:not(:disabled) {
            transform: scale(.98);
        }

        .rp-switch span {
            width: calc(var(--rp-switch-h) - (var(--rp-switch-pad) * 2));
            height: calc(var(--rp-switch-h) - (var(--rp-switch-pad) * 2));
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, .18);
            transition: transform .22s cubic-bezier(.4, 0, .2, 1), width .22s cubic-bezier(.4, 0, .2, 1);
            pointer-events: none;
        }

        .rp-switch.is-on {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .12);
        }

        .rp-switch.is-on:hover:not(:disabled) {
            background: linear-gradient(135deg, #6d28d9, #5b21b6);
        }

        .rp-switch.is-on span {
            transform: translateX(calc(var(--rp-switch-w) - var(--rp-switch-h)));
        }

        .rp-switch.is-busy {
            opacity: .72;
            cursor: wait;
        }

        .rp-switch.is-busy span {
            animation: rp-switch-pulse .85s ease-in-out infinite;
        }

        @keyframes rp-switch-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(.92); }
        }

        .rp-switch.is-on.is-busy span {
            animation: rp-switch-slide-pulse .85s ease-in-out infinite;
        }

        @keyframes rp-switch-slide-pulse {
            0%, 100% { transform: translateX(calc(var(--rp-switch-w) - var(--rp-switch-h))) scale(1); }
            50% { transform: translateX(calc(var(--rp-switch-w) - var(--rp-switch-h))) scale(.92); }
        }

        .rp-toggle {
            width: 38px;
            height: 22px;
            border: 0;
            border-radius: var(--rp-radius-sm);
            background: var(--rp-line-strong);
            padding: 2px;
            display: inline-flex;
            justify-content: flex-start;
            cursor: pointer;
        }

        .rp-toggle span {
            width: 18px;
            height: 18px;
            border-radius: var(--rp-radius-sm);
            background: var(--rp-card);
            box-shadow: var(--rp-shadow);
        }

        .rp-toggle.is-on {
            background: var(--rp-success);
            justify-content: flex-end;
        }

        .rp-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .rp-avatar {
            width: 30px;
            height: 30px;
            border-radius: var(--rp-radius-sm);
            display: inline-grid;
            place-items: center;
            background: var(--rp-primary);
            color: var(--erp-action-primary-text);
            font-size: 11px;
            font-weight: 600;
        }

        .rp-empty {
            padding: 26px;
            text-align: center;
            color: var(--rp-muted);
            font-weight: 550;
            line-height: 1.5;
        }

        .rp-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 80;
            background: var(--erp-overlay);
            display: grid;
            place-items: center;
            padding: 20px;
        }

        .rp-modal-backdrop[hidden] { display: none !important; }

        .rp-modal {
            width: min(680px, 96vw);
            max-height: 90vh;
            overflow: hidden;
            background: var(--rp-card);
            border: 1px solid var(--rp-line);
            border-radius: var(--rp-radius-md);
            box-shadow: var(--erp-shadow-lg);
            display: flex;
            flex-direction: column;
        }

        .rp-modal-head {
            padding: 14px 16px;
            border-bottom: 1px solid var(--rp-line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .rp-modal-head strong {
            display: block;
            color: var(--rp-text);
            font-size: 15px;
            font-weight: 600;
        }

        .rp-modal-head span {
            display: block;
            margin-top: 4px;
            color: var(--rp-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .rp-modal-body {
            padding: 16px;
            overflow: auto;
        }

        .rp-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .rp-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .rp-field.full { grid-column: 1 / -1; }

        .rp-field label {
            color: var(--rp-muted);
            font-size: 11px;
            font-weight: 600;
        }

        .rp-input,
        .rp-select,
        .rp-textarea {
            width: 100%;
            min-height: 38px;
            border: 1px solid var(--rp-control-border) !important;
            border-radius: var(--rp-radius-sm) !important;
            background: var(--rp-card) !important;
            color: var(--rp-text) !important;
            outline: none;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 550;
            box-shadow: none !important;
        }

        .rp-textarea {
            min-height: 92px;
            resize: vertical;
        }

        .rp-modal-actions {
            margin-top: 14px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .rp-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 100;
            display: none;
            max-width: min(360px, calc(100vw - 44px));
            border: 1px solid var(--rp-line);
            background: var(--rp-card);
            color: var(--rp-text);
            border-radius: var(--rp-radius-md);
            box-shadow: var(--erp-shadow-md);
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 600;
        }

        .rp-toast.is-visible { display: block; }
        .rp-toast.is-success { border-color: rgba(5, 150, 105, .25); background: #ecfdf5; color: #047857; }
        .rp-toast.is-error { border-color: rgba(220, 38, 38, .25); background: #fef2f2; color: #b91c1c; }

        @media (max-width: 1380px) {
            .rp-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 1180px) {
            .rp-kpis,
            .rp-role-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .rp-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 820px) {
            .rp-titlebar,
            .rp-panel-head {
                align-items: flex-start;
                flex-direction: column;
            }

            .rp-actions { justify-content: flex-start; }
            .rp-toolbar { flex-wrap: wrap; }
            .rp-search-wrap { flex-basis: 100%; min-width: 0; }
        }

        @media (max-width: 720px) {
            .rp-kpis,
            .rp-role-grid,
            .rp-form-grid,
            .rp-kpi-row { grid-template-columns: 1fr; }
        }

    </style>

    <div class="rp-toast" data-rp-toast></div>

    <div class="rp-shell">
        <header class="rp-card rp-titlebar">
            <div class="rp-title-left">
                <span class="rp-badge">Access Control</span>
                <h1>Roles &amp; Permissions</h1>
                <p>Central access control for FinCore Finance. Changes here control module visibility, create/edit/delete actions, and approve/reject/post rights across the whole ERP.</p>
            </div>
            <div class="rp-actions">
                <button class="rp-btn" type="button" data-rp-action="refresh"><i data-lucide="refresh-cw"></i>Refresh</button>
                <button class="rp-btn" type="button" data-rp-action="export"><i data-lucide="download"></i>Export</button>
                <button class="rp-primary" type="button" data-rp-action="new-role"><i data-lucide="plus"></i>New Role</button>
            </div>
        </header>

        <div class="rp-card rp-toolbar">
            <div class="rp-search-wrap">
                <i data-lucide="search"></i>
                <input class="rp-search" type="search" placeholder="Search roles, permissions, users..." data-rp-search>
            </div>
            <div class="rp-toolbar-note">Live access control</div>
        </div>

        <div class="rp-kpi-row" data-rp-kpis></div>

        <article class="rp-card rp-panel">
            <div class="rp-panel-head">
                <div class="rp-panel-title">
                    <strong data-rp-panel-title>Roles</strong>
                    <span data-rp-panel-subtitle>System roles are protected. Custom roles can be created for company-specific access.</span>
                </div>
            </div>
            <div class="rp-tabs">
                <button class="rp-tab is-active" type="button" data-rp-tab="roles">Roles</button>
                <button class="rp-tab" type="button" data-rp-tab="matrix">Permission Matrix</button>
                <button class="rp-tab" type="button" data-rp-tab="users">User Access</button>
            </div>
            <div class="rp-body" data-rp-body>
                <div class="rp-empty">Loading database records...</div>
            </div>
        </article>
    </div>

    <div class="rp-modal-backdrop" hidden data-rp-modal>
        <div class="rp-modal" role="dialog" aria-modal="true">
            <div class="rp-modal-head">
                <div>
                    <strong data-rp-modal-title>New Role</strong>
                    <span data-rp-modal-subtitle>Create or update role details.</span>
                </div>
                <button class="rp-icon" type="button" data-rp-action="close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="rp-modal-body" data-rp-modal-body></div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            var root = document.currentScript ? document.currentScript.closest('[data-rp-page]') : document.querySelector('[data-rp-page]');

            if (!root) {
                root = document.querySelector('[data-rp-page]');
            }

            if (!root || root.getAttribute('data-rp-ready') === '1') {
                return;
            }

            root.setAttribute('data-rp-ready', '1');

            var apiBase = <?php echo json_encode($rpApiBase); ?>;
            var authQuery = <?php echo json_encode($rpAuthQuery); ?>;

            var state = {
                tab: 'roles',
                search: '',
                userBranchFilter: 0,
                matrixRoleId: 0,
                data: {
                    summary: {},
                    roles: [],
                    modules: [],
                    users: [],
                    companies: [],
                    branches: []
                },
                editRoleId: 0
            };

            function withAuth(url) {
                if (!authQuery) {
                    return url;
                }

                return url + (url.indexOf('?') === -1 ? '?' : '&') + authQuery;
            }

            function initIcons() {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (s) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]);
                });
            }

            function initials(name) {
                var parts = String(name || 'FC').trim().split(/\s+/);
                return ((parts[0] || 'F').charAt(0) + (parts[1] || parts[0] || 'C').charAt(0)).toUpperCase();
            }

            function request(url, options) {
                options = options || {};
                options.headers = options.headers || {};
                options.headers['X-Requested-With'] = 'XMLHttpRequest';
                options.headers['Accept'] = 'application/json';
                options.credentials = 'same-origin';

                if (options.body && !options.headers['Content-Type']) {
                    options.headers['Content-Type'] = 'application/json';
                }

                return fetch(withAuth(url), options).then(function (response) {
                    return response.text().then(function (text) {
                        var json = null;

                        if (text && String(text).trim() !== '') {
                            try {
                                json = JSON.parse(text);
                            } catch (parseError) {
                                throw new Error('Server returned an invalid response. Check finance routes or PHP error logs.');
                            }
                        }

                        if (!json) {
                            throw new Error('Empty server response (HTTP ' + response.status + '). The API route may be missing.');
                        }

                        if (!response.ok || !json.success) {
                            throw new Error(json.message || 'Request failed.');
                        }

                        return json;
                    });
                });
            }

            function loadData() {
                root.querySelector('[data-rp-body]').innerHTML = '<div class="rp-empty">Loading database records...</div>';
                renderKpisLoading();

                request(apiBase + '/data').then(function (json) {
                    state.data = json.data || state.data;
                    syncSummaryFromData();
                    render();
                }).catch(function (error) {
                    root.querySelector('[data-rp-body]').innerHTML =
                        '<div class="rp-empty">' +
                        '<strong>Database not ready.</strong><br>' +
                        escapeHtml(error.message) +
                        '<br><br>Refresh the page to auto-install the permission catalog, or run <code>finance_db_roles_permissions.sql</code> manually if needed.' +
                        '</div>';
                    toast(error.message);
                });
            }

            function renderKpisLoading() {
                var box = root.querySelector('[data-rp-kpis]');
                if (!box) {
                    return;
                }
                box.innerHTML = Array.from({ length: 6 }).map(function (_, index) {
                    return '<article class="rp-kpi fc-kpi-card" style="opacity:.72"><span class="fc-kpi-icon"><i data-lucide="loader"></i></span><span class="fc-kpi-copy"><small>Loading</small><strong>...</strong><span class="note gl-kpi-note">Card ' + (index + 1) + '</span></span></article>';
                }).join('');
                initIcons();
            }

            function render() {
                renderKpis();
                renderTabs();

                if (state.tab === 'roles') {
                    renderRoles();
                } else if (state.tab === 'matrix') {
                    renderMatrix();
                } else {
                    renderUsers();
                }

                initIcons();
            }

            function countPermissionActions(modules) {
                var total = 0;

                (modules || []).forEach(function (module) {
                    total += (module.permissions || []).length;
                });

                return total;
            }

            function countMatrixGrants(modules) {
                var grants = 0;

                (modules || []).forEach(function (module) {
                    (module.permissions || []).forEach(function (permission) {
                        Object.keys(permission.roles || {}).forEach(function (key) {
                            if (permission.roles[key]) {
                                grants += 1;
                            }
                        });
                    });
                });

                return grants;
            }

            function countAssignedUsers(users) {
                return (users || []).filter(function (user) {
                    return user.role_ids_array && user.role_ids_array.length;
                }).length;
            }

            function syncSummaryFromData() {
                var roles = state.data.roles || [];
                var users = state.data.users || [];
                var modules = state.data.modules || [];
                var systemRoles = 0;
                var customRoles = 0;

                roles.forEach(function (role) {
                    if (Number(role.is_system) === 1) {
                        systemRoles += 1;
                    } else {
                        customRoles += 1;
                    }
                });

                var assignedUsers = countAssignedUsers(users);

                state.data.summary = {
                    active_roles: roles.length,
                    system_roles: systemRoles,
                    custom_roles: customRoles,
                    finance_modules: modules.length,
                    permission_keys: countPermissionActions(modules),
                    company_users: users.length,
                    assigned_users: assignedUsers,
                    unassigned_users: Math.max(0, users.length - assignedUsers),
                    matrix_grants: countMatrixGrants(modules)
                };
            }

            function buildKpis() {
                syncSummaryFromData();

                var summary = state.data.summary || {};
                var roles = state.data.roles || [];
                var users = state.data.users || [];
                var modules = state.data.modules || [];
                var permissionActions = countPermissionActions(modules);
                var matrixGrants = countMatrixGrants(modules);
                var assignedUsers = countAssignedUsers(users);
                var systemRoles = 0;
                var customRoles = 0;

                roles.forEach(function (role) {
                    if (Number(role.is_system) === 1) {
                        systemRoles += 1;
                    } else {
                        customRoles += 1;
                    }
                });

                return [
                    {
                        key: 'roles',
                        label: 'Active Roles',
                        value: String(roles.length),
                        note: systemRoles + ' system · ' + customRoles + ' custom',
                        icon: 'shield',
                        tab: 'roles'
                    },
                    {
                        key: 'modules',
                        label: 'Finance Modules',
                        value: String(modules.length),
                        note: permissionActions + ' permission actions',
                        icon: 'layers',
                        tab: 'matrix'
                    },
                    {
                        key: 'matrix',
                        label: 'Permission Actions',
                        value: String(permissionActions),
                        note: matrixGrants + ' grants enabled',
                        icon: 'grid-3x3',
                        tab: 'matrix'
                    },
                    {
                        key: 'users',
                        label: 'Company Users',
                        value: String(users.length),
                        note: assignedUsers + ' assigned',
                        icon: 'users',
                        tab: 'users'
                    },
                    {
                        key: 'unassigned',
                        label: 'Unassigned Users',
                        value: String(Math.max(0, users.length - assignedUsers)),
                        note: (users.length - assignedUsers) > 0 ? 'Needs role assignment' : 'All users mapped',
                        icon: 'user-x',
                        tab: 'users'
                    },
                    {
                        key: 'grants',
                        label: 'Matrix Grants',
                        value: String(matrixGrants),
                        note: 'Role-permission links',
                        icon: 'key-round',
                        tab: 'matrix'
                    }
                ];
            }

            function renderKpis() {
                var items = buildKpis();
                var box = root.querySelector('[data-rp-kpis]');

                if (!box) {
                    return;
                }

                if (window.FinCoreKpi) {
                    FinCoreKpi.renderRow(box, items, {
                        cardClass: 'rp-kpi fc-kpi-card',
                        limit: 6,
                        noteClass: 'note gl-kpi-note',
                        isActive: function (k) { return state.tab === k.tab; },
                        attrs: function (k) { return 'data-rp-kpi-tab="' + escapeHtml(k.tab) + '"'; },
                        emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                        afterRender: initIcons
                    });
                    return;
                }

                box.innerHTML = items.map(function (item) {
                    return kpi(item.label, item.value, item.note, item.tab);
                }).join('');
            }

            function kpi(label, value, note, tab) {
                return '<button type="button" class="rp-card rp-kpi fc-kpi-card' + (state.tab === tab ? ' is-active' : '') + '" data-rp-kpi-tab="' + escapeHtml(tab || 'roles') + '">' +
                    '<small>' + escapeHtml(label) + '</small>' +
                    '<strong>' + escapeHtml(value) + '</strong>' +
                    '<span class="note">' + escapeHtml(note) + '</span>' +
                '</button>';
            }

            function renderTabs() {
                var roles = state.data.roles || [];
                var modules = state.data.modules || [];
                var permissionActions = countPermissionActions(modules);
                var tabLabels = {
                    roles: 'Roles',
                    matrix: 'Permission Matrix',
                    users: 'User Access'
                };
                var tabCounts = {
                    roles: roles.length,
                    matrix: permissionActions,
                    users: (state.data.users || []).length
                };

                root.querySelectorAll('[data-rp-tab]').forEach(function (btn) {
                    var tab = btn.getAttribute('data-rp-tab');
                    btn.classList.toggle('is-active', tab === state.tab);
                    btn.textContent = tabLabels[tab] + ' (' + (tabCounts[tab] || 0) + ')';
                });
            }

            function usersForTab(applySearch) {
                var users = state.data.users || [];

                if (Number(state.userBranchFilter) > 0) {
                    users = users.filter(function (user) {
                        return Number(user.branch_id) === Number(state.userBranchFilter);
                    });
                }

                return applySearch === false ? users : filtered(users);
            }

            function filtered(list) {
                var q = state.search.toLowerCase();

                if (!q) {
                    return list;
                }

                return list.filter(function (item) {
                    return JSON.stringify(item).toLowerCase().indexOf(q) !== -1;
                });
            }

            function renderRoles() {
                var allRoles = state.data.roles || [];
                var roles = filtered(allRoles);
                var body = root.querySelector('[data-rp-body]');

                root.querySelector('[data-rp-panel-title]').textContent = 'Roles';
                root.querySelector('[data-rp-panel-subtitle]').textContent =
                    'Showing ' + roles.length + ' of ' + allRoles.length + ' active roles. System roles are protected; custom roles can be created for company-specific access.';

                if (!roles.length) {
                    body.innerHTML = '<div class="rp-empty">No roles found.</div>';
                    return;
                }

                body.innerHTML = '<div class="rp-role-grid">' + roles.map(function (role) {
                    return '<article class="rp-role">' +
                        '<div class="rp-role-head">' +
                            '<div><h3>' + escapeHtml(role.role_name) + '</h3><code>' + escapeHtml(role.role_key) + '</code></div>' +
                            '<span class="rp-chip">' + (Number(role.is_system) === 1 ? 'System' : 'Custom') + '</span>' +
                        '</div>' +
                        '<p>' + escapeHtml(role.description || 'No description added.') + '</p>' +
                        '<div class="rp-role-meta">' + escapeHtml(role.user_count || 0) + ' users · ' + escapeHtml(role.permission_count || 0) + ' permissions · ' + escapeHtml(role.status || 'active') + '</div>' +
                        '<div class="rp-actions">' +
                            '<button class="rp-btn" type="button" data-rp-action="edit-role" data-role-id="' + escapeHtml(role.id) + '">Edit</button>' +
                            '<button class="rp-btn" type="button" data-rp-action="matrix-role" data-role-id="' + escapeHtml(role.id) + '">Matrix</button>' +
                            (Number(role.is_system) === 1 ? '' : '<button class="rp-btn" type="button" data-rp-action="delete-role" data-role-id="' + escapeHtml(role.id) + '">Delete</button>') +
                        '</div>' +
                    '</article>';
                }).join('') + '</div>';
            }

            function matrixRoles() {
                var roles = state.data.roles || [];
                if (state.matrixRoleId > 0) {
                    return roles.filter(function (role) { return Number(role.id) === Number(state.matrixRoleId); });
                }
                return roles;
            }

            function patchPermissionState(roleId, permissionId, isAllowed) {
                (state.data.modules || []).forEach(function (module) {
                    (module.permissions || []).forEach(function (permission) {
                        if (Number(permission.id) !== Number(permissionId)) {
                            return;
                        }
                        if (!permission.roles) {
                            permission.roles = {};
                        }
                        permission.roles[String(roleId)] = isAllowed;
                    });
                });

                (state.data.roles || []).forEach(function (role) {
                    if (Number(role.id) !== Number(roleId)) {
                        return;
                    }
                    var count = 0;
                    (state.data.modules || []).forEach(function (module) {
                        (module.permissions || []).forEach(function (permission) {
                            if (permission.roles && permission.roles[String(roleId)]) {
                                count += 1;
                            }
                        });
                    });
                    role.permission_count = count;
                });

                var grants = countMatrixGrants(state.data.modules || []);
                state.data.summary = state.data.summary || {};
                state.data.summary.matrix_grants = grants;
            }

            function branchFilterHtml() {
                var branches = state.data.branches || [];
                var totalUsers = (state.data.users || []).length;

                if (!branches.length) {
                    return '';
                }

                var options = '<option value="0">All branches (' + totalUsers + ')</option>';

                branches.forEach(function (branch) {
                    var branchUserCount = (state.data.users || []).filter(function (user) {
                        return Number(user.branch_id) === Number(branch.id);
                    }).length;
                    var selected = Number(state.userBranchFilter) === Number(branch.id) ? ' selected' : '';
                    options += '<option value="' + escapeHtml(branch.id) + '"' + selected + '>' +
                        escapeHtml(branch.branch_name || ('Branch ' + branch.id)) + ' (' + branchUserCount + ')</option>';
                });

                return '<div class="rp-users-toolbar">' +
                    '<label class="rp-field inline"><span>Branch</span>' +
                    '<select class="rp-select" data-rp-branch-filter>' + options + '</select>' +
                    '</label>' +
                    '<span class="rp-toolbar-note">Role assignment applies company-wide regardless of branch.</span>' +
                '</div>';
            }

            function renderMatrix() {
                var modules = state.data.modules || [];
                var roles = matrixRoles();
                var body = root.querySelector('[data-rp-body]');
                var permissionActions = countPermissionActions(modules);
                var matrixGrants = countMatrixGrants(modules);

                root.querySelector('[data-rp-panel-title]').textContent = 'Permission Matrix';
                root.querySelector('[data-rp-panel-subtitle]').textContent = state.matrixRoleId > 0
                    ? 'Editing permissions for one role (' + roles.length + ' column). Saved changes apply across sidebar, pages, APIs and buttons.'
                    : permissionActions + ' permission actions across ' + modules.length + ' modules · ' + matrixGrants + ' grants enabled · ' + roles.length + ' roles.';

                if (!modules.length || !roles.length) {
                    body.innerHTML = '<div class="rp-empty">No permission matrix found.</div>';
                    return;
                }

                var html = '';

                if (state.matrixRoleId > 0) {
                    var focusRole = (state.data.roles || []).filter(function (role) {
                        return Number(role.id) === Number(state.matrixRoleId);
                    })[0];
                    html += '<div class="rp-toolbar-note" style="margin:0 0 12px;display:inline-flex;">Focused role: <strong style="margin-left:6px;">' + escapeHtml(focusRole ? focusRole.role_name : 'Role') + '</strong> <button class="rp-btn" type="button" data-rp-action="clear-matrix-role" style="margin-left:10px;min-height:30px;">Show all roles</button></div>';
                }

                html += '<div class="rp-table-wrap"><table class="rp-table"><thead><tr><th>Permission</th>';

                roles.forEach(function (role) {
                    html += '<th>' + escapeHtml(role.role_name) + '</th>';
                });

                html += '</tr></thead><tbody>';

                modules.forEach(function (module) {
                    var visiblePerms = filtered(module.permissions || []);

                    if (!visiblePerms.length && state.search) {
                        return;
                    }

                    html += '<tr class="rp-module-row"><td colspan="' + (roles.length + 1) + '">' + escapeHtml(module.module_label) + '</td></tr>';

                    visiblePerms.forEach(function (permission) {
                        html += '<tr><td><strong>' + escapeHtml(permission.permission_name) + '</strong><br><span class="rp-permission-key">' + escapeHtml(permission.permission_key) + '</span></td>';

                        roles.forEach(function (role) {
                            var on = permission.roles && permission.roles[String(role.id)];
                            html += '<td class="rp-toggle-cell"><button class="rp-switch ' + (on ? 'is-on' : '') + '" type="button" aria-pressed="' + (on ? 'true' : 'false') + '" aria-label="' + escapeHtml(role.role_name + ' ' + permission.permission_key) + '" data-rp-action="toggle-permission" data-role-id="' + escapeHtml(role.id) + '" data-permission-id="' + escapeHtml(permission.id) + '" data-allowed="' + (on ? '1' : '0') + '"><span></span></button></td>';
                        });

                        html += '</tr>';
                    });
                });

                html += '</tbody></table></div>';
                body.innerHTML = html;
            }

            function renderUsers() {
                var allUsers = state.data.users || [];
                var users = usersForTab(true);
                var body = root.querySelector('[data-rp-body]');
                var assignedUsers = countAssignedUsers(allUsers);
                var branchNote = Number(state.userBranchFilter) > 0
                    ? ' · filtered by branch'
                    : ' · all branches';

                root.querySelector('[data-rp-panel-title]').textContent = 'User Access';
                root.querySelector('[data-rp-panel-subtitle]').textContent =
                    'Showing ' + users.length + ' of ' + allUsers.length + ' company users' + branchNote +
                    ' · ' + assignedUsers + ' assigned · ' + Math.max(0, allUsers.length - assignedUsers) + ' unassigned.';

                if (!allUsers.length) {
                    body.innerHTML = '<div class="rp-empty">No company users found.</div>';
                    return;
                }

                if (!users.length) {
                    body.innerHTML = branchFilterHtml() + '<div class="rp-empty">No users match the current branch or search filter.</div>';
                    return;
                }

                var html = branchFilterHtml() + '<div class="rp-table-wrap"><table class="rp-table"><thead><tr>' +
                    '<th>User</th><th>Email</th><th>Branch</th><th>Roles</th><th>Login</th><th>Status</th><th>Last Active</th><th>Action</th>' +
                    '</tr></thead><tbody>';

                users.forEach(function (user) {
                    html += '<tr>' +
                        '<td><span class="rp-user-pill"><span class="rp-avatar">' + escapeHtml(initials(user.display_name)) + '</span><strong>' + escapeHtml(user.display_name) + '</strong></span></td>' +
                        '<td>' + escapeHtml(user.external_email || user.work_email || '-') + '</td>' +
                        '<td>' + escapeHtml(user.branch_name || '-') + '</td>' +
                        '<td>' + roleBadge(user.role_names || 'No role') + '</td>' +
                        '<td>' + (Number(user.can_login) === 1 ? '<span class="rp-chip green">Allowed</span>' : '<span class="rp-chip orange">Blocked</span>') + '</td>' +
                        '<td>' + statusChip(user.status || 'active') + '</td>' +
                        '<td>' + escapeHtml(user.last_login_at || '-') + '</td>' +
                        '<td><button class="rp-btn" type="button" data-rp-action="assign-user" data-user-id="' + escapeHtml(user.id) + '">Assign Role</button></td>' +
                    '</tr>';
                });

                html += '</tbody></table></div>';
                body.innerHTML = html;
            }

            function roleBadge(value) {
                return '<span class="rp-chip">' + escapeHtml(value) + '</span>';
            }

            function statusChip(value) {
                var lower = String(value || '').toLowerCase();
                var cls = lower === 'active' ? 'green' : (lower === 'inactive' ? 'red' : 'orange');

                return '<span class="rp-chip ' + cls + '">' + escapeHtml(value) + '</span>';
            }

            function openRoleModal(role) {
                role = role || {};
                state.editRoleId = Number(role.id || 0);

                root.querySelector('[data-rp-modal-title]').textContent = state.editRoleId ? 'Edit Role' : 'New Role';
                root.querySelector('[data-rp-modal-subtitle]').textContent = state.editRoleId ? 'Update role name, status and description.' : 'Create a company-specific finance role.';

                root.querySelector('[data-rp-modal-body]').innerHTML =
                    '<form data-rp-role-form>' +
                        '<div class="rp-form-grid">' +
                            '<div class="rp-field"><label>Role Name</label><input class="rp-input" name="role_name" value="' + escapeHtml(role.role_name || '') + '" required></div>' +
                            '<div class="rp-field"><label>Role Key</label><input class="rp-input" name="role_key" value="' + escapeHtml(role.role_key || '') + '" ' + (state.editRoleId ? 'readonly' : '') + ' placeholder="auto-generated if empty"></div>' +
                            '<div class="rp-field"><label>Status</label><select class="rp-select" name="status"><option value="active" ' + ((role.status || 'active') === 'active' ? 'selected' : '') + '>Active</option><option value="inactive" ' + ((role.status || '') === 'inactive' ? 'selected' : '') + '>Inactive</option></select></div>' +
                            '<div class="rp-field"><label>Type</label><input class="rp-input" value="' + (Number(role.is_system) === 1 ? 'System role' : 'Custom role') + '" readonly></div>' +
                            '<div class="rp-field full"><label>Description</label><textarea class="rp-textarea" name="description">' + escapeHtml(role.description || '') + '</textarea></div>' +
                        '</div>' +
                        '<div class="rp-modal-actions">' +
                            '<button class="rp-btn" type="button" data-rp-action="close-modal">Cancel</button>' +
                            '<button class="rp-primary" type="submit">Save Role</button>' +
                        '</div>' +
                    '</form>';

                root.querySelector('[data-rp-modal]').hidden = false;
            }

            function openAssignModal(userId) {
                var user = (state.data.users || []).filter(function (u) { return Number(u.id) === Number(userId); })[0];
                var roles = state.data.roles || [];

                if (!user) {
                    return;
                }

                var currentRoleId = user.role_ids_array && user.role_ids_array.length ? Number(user.role_ids_array[0]) : 0;

                root.querySelector('[data-rp-modal-title]').textContent = 'Assign User Role';
                root.querySelector('[data-rp-modal-subtitle]').textContent = user.display_name;

                root.querySelector('[data-rp-modal-body]').innerHTML =
                    '<form data-rp-assign-form data-user-id="' + escapeHtml(user.id) + '">' +
                        '<div class="rp-form-grid">' +
                            '<div class="rp-field"><label>User</label><input class="rp-input" value="' + escapeHtml(user.display_name) + '" readonly></div>' +
                            '<div class="rp-field"><label>Branch</label><input class="rp-input" value="' + escapeHtml(user.branch_name || '-') + '" readonly></div>' +
                            '<div class="rp-field full"><label>Role</label><select class="rp-select" name="role_id" required>' +
                                roles.map(function (role) {
                                    return '<option value="' + escapeHtml(role.id) + '" ' + (Number(role.id) === currentRoleId ? 'selected' : '') + '>' + escapeHtml(role.role_name) + '</option>';
                                }).join('') +
                            '</select></div>' +
                        '</div>' +
                        '<div class="rp-modal-actions">' +
                            '<button class="rp-btn" type="button" data-rp-action="close-modal">Cancel</button>' +
                            '<button class="rp-primary" type="submit">Assign Role</button>' +
                        '</div>' +
                    '</form>';

                root.querySelector('[data-rp-modal]').hidden = false;
            }

            function closeModal() {
                root.querySelector('[data-rp-modal]').hidden = true;
            }

            function saveRole(form) {
                var payload = {
                    role_name: form.querySelector('[name="role_name"]').value,
                    role_key: form.querySelector('[name="role_key"]').value,
                    status: form.querySelector('[name="status"]').value,
                    description: form.querySelector('[name="description"]').value
                };

                var url = apiBase + '/role' + (state.editRoleId ? '/' + state.editRoleId : '');

                request(url, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                }).then(function (json) {
                    toast(json.message || 'Role saved.');
                    closeModal();
                    loadData();
                }).catch(function (error) {
                    toast(error.message);
                });
            }

            function assignUser(form) {
                var payload = {
                    user_id: form.getAttribute('data-user-id'),
                    role_id: form.querySelector('[name="role_id"]').value
                };

                request(apiBase + '/user-role', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                }).then(function (json) {
                    toast(json.message || 'User role assigned.');
                    closeModal();
                    loadData();
                }).catch(function (error) {
                    toast(error.message);
                });
            }

            function togglePermission(btn) {
                var isAllowed = btn.getAttribute('data-allowed') !== '1';
                var roleId = btn.getAttribute('data-role-id');
                var permissionId = btn.getAttribute('data-permission-id');
                var payload = {
                    role_id: roleId,
                    permission_id: permissionId,
                    is_allowed: isAllowed ? 1 : 0
                };

                btn.disabled = true;
                btn.classList.add('is-busy');

                request(apiBase + '/permission', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                }).then(function (json) {
                    btn.disabled = false;
                    btn.classList.remove('is-busy');
                    btn.setAttribute('data-allowed', isAllowed ? '1' : '0');
                    btn.setAttribute('aria-pressed', isAllowed ? 'true' : 'false');
                    btn.classList.toggle('is-on', isAllowed);
                    patchPermissionState(roleId, permissionId, isAllowed);
                    syncSummaryFromData();
                    renderKpis();
                    toast(json.message || 'Permission updated.', 'success');
                }).catch(function (error) {
                    btn.disabled = false;
                    btn.classList.remove('is-busy');
                    toast(error.message, 'error');
                });
            }

            function deleteRole(roleId) {
                if (!window.confirm('Delete this custom role?')) {
                    return;
                }

                request(apiBase + '/role/' + roleId + '/delete', {
                    method: 'POST',
                    body: JSON.stringify({})
                }).then(function (json) {
                    toast(json.message || 'Role deleted.');
                    loadData();
                }).catch(function (error) {
                    toast(error.message);
                });
            }

            function exportCsv() {
                var rows = [];

                if (state.tab === 'roles') {
                    rows = [['Role Name', 'Role Key', 'Users', 'Permissions', 'Status']].concat((state.data.roles || []).map(function (r) {
                        return [r.role_name, r.role_key, r.user_count, r.permission_count, r.status];
                    }));
                } else if (state.tab === 'users') {
                    rows = [['User', 'Email', 'Branch', 'Roles', 'Status']].concat((state.data.users || []).map(function (u) {
                        return [u.display_name, u.external_email || u.work_email, u.branch_name, u.role_names, u.status];
                    }));
                } else {
                    rows = [['Module', 'Permission Key', 'Permission Name']];

                    (state.data.modules || []).forEach(function (module) {
                        (module.permissions || []).forEach(function (permission) {
                            rows.push([module.module_label, permission.permission_key, permission.permission_name]);
                        });
                    });
                }

                var csv = rows.map(function (row) {
                    return row.map(function (value) {
                        return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
                    }).join(',');
                }).join('\n');

                var blob = new Blob([csv], { type: 'text/csv' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'roles-permissions-' + state.tab + '.csv';
                document.body.appendChild(a);
                a.click();
                a.remove();

                toast('CSV exported.');
            }

            function toast(message, tone) {
                var el = root.querySelector('[data-rp-toast]');
                el.textContent = message;
                el.classList.remove('is-error', 'is-success');
                if (tone === 'success') {
                    el.classList.add('is-success');
                } else if (tone === 'error') {
                    el.classList.add('is-error');
                }
                el.classList.add('is-visible');

                window.clearTimeout(toast._timer);
                toast._timer = window.setTimeout(function () {
                    el.classList.remove('is-visible');
                }, 2600);
            }

            root.addEventListener('click', function (event) {
                var kpiBtn = event.target.closest('[data-rp-kpi-tab]');
                if (kpiBtn && root.contains(kpiBtn)) {
                    state.tab = kpiBtn.getAttribute('data-rp-kpi-tab') || 'roles';
                    render();
                    return;
                }

                var btn = event.target.closest('[data-rp-action], [data-rp-tab]');

                if (!btn || !root.contains(btn)) {
                    return;
                }

                var tab = btn.getAttribute('data-rp-tab');

                if (tab) {
                    state.tab = tab;
                    render();
                    return;
                }

                var action = btn.getAttribute('data-rp-action');

                if (action === 'refresh') {
                    loadData();
                }

                if (action === 'new-role') {
                    openRoleModal();
                }

                if (action === 'edit-role') {
                    var roleId = Number(btn.getAttribute('data-role-id'));
                    var role = (state.data.roles || []).filter(function (r) { return Number(r.id) === roleId; })[0];
                    openRoleModal(role);
                }

                if (action === 'matrix-role') {
                    state.matrixRoleId = Number(btn.getAttribute('data-role-id') || 0);
                    state.tab = 'matrix';
                    render();
                }

                if (action === 'clear-matrix-role') {
                    state.matrixRoleId = 0;
                    render();
                }

                if (action === 'delete-role') {
                    deleteRole(btn.getAttribute('data-role-id'));
                }

                if (action === 'toggle-permission') {
                    togglePermission(btn);
                }

                if (action === 'assign-user') {
                    openAssignModal(btn.getAttribute('data-user-id'));
                }

                if (action === 'close-modal') {
                    closeModal();
                }

                if (action === 'export') {
                    exportCsv();
                }
            });

            root.addEventListener('submit', function (event) {
                var roleForm = event.target.closest('[data-rp-role-form]');
                var assignForm = event.target.closest('[data-rp-assign-form]');

                if (roleForm) {
                    event.preventDefault();
                    saveRole(roleForm);
                }

                if (assignForm) {
                    event.preventDefault();
                    assignUser(assignForm);
                }
            });

            root.querySelector('[data-rp-search]').addEventListener('input', function (event) {
                state.search = event.target.value || '';
                render();
            });

            root.addEventListener('change', function (event) {
                var branchFilter = event.target.closest('[data-rp-branch-filter]');

                if (!branchFilter || !root.contains(branchFilter)) {
                    return;
                }

                state.userBranchFilter = Number(branchFilter.value || 0);
                render();
            });

            root.querySelector('[data-rp-modal]').addEventListener('click', function (event) {
                if (event.target === root.querySelector('[data-rp-modal]')) {
                    closeModal();
                }
            });

            loadData();
        }());
    </script>
</section>

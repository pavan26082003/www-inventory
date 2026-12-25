<?php
$settingsApiBase = function_exists('site_url') ? site_url('finance/settings') : '/index.php/finance/settings';
$settingsAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
?>
<section class="finance-page fincore-settings-page" data-fincore-settings-page>
    <style>
        /* =========================================================
           Settings page UI - non destructive
           Colors and theme values come from global.css ERP tokens.
        ========================================================= */
        .fincore-settings-page {
            width: 100%;
            min-width: 0;
            color: var(--erp-text);
        }

        .fincore-settings-page * {
            box-sizing: border-box;
        }

        .fincore-settings-page button,
        .fincore-settings-page input,
        .fincore-settings-page select {
            font: inherit;
        }

        .fincore-settings-page button {
            cursor: pointer;
        }

        .set-page-stack {
            display: grid;
            gap: 14px;
            width: 100%;
            min-width: 0;
        }

        .set-header-card,
        .set-card {
            background: var(--erp-surface);
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            box-shadow: var(--erp-shadow-sm);
        }

        .set-header-card {
            min-height: 82px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .set-title {
            min-width: 0;
        }

        .set-title-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 24px;
            padding: 4px 10px;
            margin-bottom: 10px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-sm);
            background: var(--erp-surface-soft);
            color: var(--erp-text-soft);
            font-size: 11px;
            font-weight: 650;
            line-height: 1;
        }

        .set-title strong {
            display: block;
            color: var(--erp-text);
            font-size: 18px;
            font-weight: 650;
            line-height: 1.15;
        }

        .set-title span {
            display: block;
            margin-top: 5px;
            color: var(--erp-muted);
            font-size: 12px;
            font-weight: 550;
        }

        .set-actions {
            display: inline-flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .set-btn,
        .set-primary-btn {
            min-height: 34px;
            border: 1px solid var(--erp-action-secondary-border);
            background: var(--erp-action-secondary-bg);
            color: var(--erp-action-secondary-text);
            border-radius: var(--erp-radius-sm);
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 650;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: 160ms ease;
        }

        .set-btn:hover {
            background: var(--erp-action-hover-bg);
            border-color: var(--erp-line-strong);
        }

        .set-primary-btn {
            background: var(--erp-action-primary-bg);
            border-color: var(--erp-action-primary-border);
            color: var(--erp-action-primary-text);
        }

        .set-primary-btn:hover {
            background: var(--erp-primary-hover);
            border-color: var(--erp-primary-hover);
            color: var(--erp-white);
        }

        .set-btn svg,
        .set-primary-btn svg {
            width: 15px;
            height: 15px;
            stroke: currentColor;
        }

        .set-auto-save-note {
            align-items: center;
            color: var(--erp-primary);
            display: inline-flex;
            font-size: 12px;
            font-weight: 650;
            gap: 6px;
            min-height: 38px;
            padding: 0 4px;
        }

        .set-auto-save-note svg {
            height: 14px;
            width: 14px;
            stroke: currentColor;
        }

        .set-live-preview {
            background: var(--erp-surface-soft);
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            display: grid;
            gap: 10px;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin-top: 14px;
            padding: 14px;
        }

        .set-live-preview-item small {
            color: var(--erp-text-soft);
            display: block;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .set-live-preview-item strong {
            display: block;
            font-size: 14px;
            font-weight: 700;
        }

        @media (max-width: 900px) {
            .set-live-preview {
                grid-template-columns: 1fr;
            }
        }

        .set-tabs {
            display: none !important;
        }

        .set-tab-pill {
            min-height: 30px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-sm);
            background: var(--erp-surface);
            color: var(--erp-text-soft);
            padding: 7px 11px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .set-tab-pill.is-active {
            background: var(--erp-primary-soft);
            border-color: var(--erp-primary-border);
            color: var(--erp-primary);
            font-weight: 650;
        }

        .set-tab-panels {
            display: grid;
            gap: 14px;
            min-width: 0;
        }

        .set-tab-panel {
            display: none;
            min-width: 0;
        }

        .set-tab-panel.is-active {
            display: block;
        }

        .set-tab-pill[data-set-tab] {
            cursor: pointer;
            border: 0;
            font: inherit;
        }

        .set-kpi-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .set-kpi {
            min-height: 78px;
            border: 1px solid var(--erp-line);
            background: linear-gradient(180deg, var(--erp-surface) 0%, var(--erp-surface-soft) 100%);
            border-radius: var(--erp-radius-md);
            padding: 10px;
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr);
            gap: 10px;
            align-items: center;
            text-align: left;
            box-shadow: var(--erp-shadow-sm);
            cursor: pointer;
        }

        .set-kpi:hover {
            border-color: var(--erp-primary-border);
        }

        .set-kpi-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--erp-radius-md);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .set-kpi-icon svg {
            width: 16px;
            height: 16px;
        }

        .set-kpi-icon.blue {
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
        }

        .set-kpi-icon.green {
            background: var(--erp-success-soft);
            color: var(--erp-success);
        }

        .set-kpi-icon.orange {
            background: var(--erp-warning-soft);
            color: var(--erp-warning);
        }

        .set-kpi-icon.red {
            background: var(--erp-danger-soft);
            color: var(--erp-danger);
        }

        .set-kpi-icon.purple {
            background: rgba(124, 58, 237, .10);
            color: #7c3aed;
        }

        .set-kpi small {
            display: block;
            color: var(--erp-muted);
            font-size: 10px;
            font-weight: 650;
            margin-bottom: 4px;
        }

        .set-kpi strong {
            display: block;
            color: var(--erp-text);
            font-size: 14px;
            font-weight: 700;
        }

        .set-kpi > span > span {
            display: block;
            margin-top: 4px;
            color: var(--erp-muted);
            font-size: 10px;
            font-weight: 650;
        }

        .set-charts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }

        .set-chart-card {
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface-soft);
            padding: 14px;
        }

        .set-chart-title strong {
            display: block;
            color: var(--erp-text);
            font-size: 13px;
            font-weight: 650;
        }

        .set-chart-title span {
            display: block;
            margin-top: 4px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 550;
        }

        .set-chart-bars {
            display: grid;
            gap: 9px;
            margin-top: 12px;
        }

        .set-notification-group {
            margin-bottom: 16px;
        }

        .set-notification-group-title {
            margin: 0 0 10px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .set-shell-bridge {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
            padding: 10px 12px;
            border: 1px dashed var(--erp-primary-border);
            border-radius: var(--erp-radius-md);
            background: var(--erp-primary-soft);
            color: var(--erp-text-soft);
            font-size: 11.5px;
            font-weight: 600;
        }

        .set-shell-bridge i {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--erp-success);
            display: inline-block;
        }

        .set-panel {
            padding: 16px;
            min-width: 0;
        }

        .set-panel-title {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--erp-line);
        }

        .set-panel-title strong,
        .set-chart-title strong {
            display: block;
            color: var(--erp-text);
            font-size: 14px;
            font-weight: 650;
        }

        .set-panel-title span,
        .set-chart-title span {
            display: block;
            margin-top: 4px;
            color: var(--erp-muted);
            font-size: 11.5px;
            font-weight: 550;
            line-height: 1.35;
        }

        .set-live-pill {
            min-height: 26px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-sm);
            background: var(--erp-surface-soft);
            color: var(--erp-text-soft);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 4px 9px;
            font-size: 10.5px;
            font-weight: 650;
            white-space: nowrap;
        }

        .set-live-pill i {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--erp-success);
            display: inline-block;
        }

        .set-appearance {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .set-appearance-btn {
            min-height: 62px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--erp-radius-md);
            padding: 12px;
            font-size: 13px;
            font-weight: 650;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            text-align: left;
            transition: 160ms ease;
        }

        .set-appearance-icon {
            width: 34px;
            height: 34px;
            border-radius: var(--erp-radius-md);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
            flex: 0 0 auto;
        }

        .set-appearance-icon svg {
            width: 17px;
            height: 17px;
        }

        .set-appearance-btn small {
            display: block;
            margin-top: 3px;
            color: var(--erp-muted);
            font-size: 10.5px;
            font-weight: 550;
        }

        .set-appearance-btn:hover,
        .set-appearance-btn.is-active {
            border-color: var(--erp-primary-border);
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
        }

        .set-crumb {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 6px;
            color: var(--erp-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .set-appear-studio {
            display: grid;
            gap: 16px;
        }

        .set-appear-block {
            display: grid;
            gap: 12px;
        }

        .set-appear-block h3 {
            margin: 0;
            font-size: 14px;
            font-weight: 650;
            color: var(--erp-text);
        }

        .set-appear-block p {
            margin: 2px 0 0;
            font-size: 12px;
            color: var(--erp-muted);
            line-height: 1.4;
        }

        .set-theme-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .set-theme-card {
            border: 2px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: 12px;
            padding: 10px;
            text-align: left;
            color: var(--erp-text);
            display: grid;
            gap: 8px;
        }

        .set-theme-card.is-active {
            border-color: var(--erp-primary);
            background: var(--erp-primary-soft);
        }

        .set-theme-preview {
            height: 72px;
            border-radius: 8px;
            border: 1px solid var(--erp-line);
            overflow: hidden;
            display: grid;
            grid-template-columns: 22px 1fr;
            background: #f8f9fa;
        }

        .set-theme-preview.dark { background: #111318; border-color: #2d3748; }
        .set-theme-preview.system { background: linear-gradient(90deg, #f8f9fa 50%, #111318 50%); }

        .set-theme-preview i:first-child {
            background: #ffffff;
            border-right: 1px solid #e0e0e0;
        }

        .set-theme-preview.dark i:first-child { background: #090909; border-color: #2d3748; }
        .set-theme-preview.system i:first-child { background: transparent; }

        .set-theme-preview span {
            display: block;
            height: 8px;
            margin: 10px 10px 0;
            border-radius: 4px;
            background: #e0e0e0;
        }

        .set-theme-preview.dark span { background: #2d3748; }
        .set-theme-card strong { font-size: 13px; font-weight: 650; }
        .set-theme-card small { display: block; margin-top: 2px; color: var(--erp-muted); font-size: 11px; font-weight: 500; }

        .set-swatch-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .set-swatch {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid transparent;
            padding: 0;
            position: relative;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.08);
        }

        .set-swatch.is-active {
            box-shadow: 0 0 0 2px var(--erp-surface), 0 0 0 4px var(--erp-primary);
        }

        .set-swatch.is-active::after {
            content: "";
            position: absolute;
            inset: 8px;
            border-radius: 50%;
            background: #fff;
            clip-path: polygon(14% 44%, 0 59%, 40% 96%, 100% 22%, 84% 8%, 38% 68%);
        }

        .set-choice-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .set-choice {
            min-height: 36px;
            padding: 8px 14px;
            border: 1px solid var(--erp-line);
            border-radius: 10px;
            background: var(--erp-surface);
            color: var(--erp-text);
            font-size: 12.5px;
            font-weight: 600;
        }

        .set-choice.is-active {
            border-color: var(--erp-primary);
            background: var(--erp-primary-soft);
            color: var(--erp-primary-dark, var(--erp-primary));
        }

        .set-choice-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .set-choice-grid .set-appear-block { min-width: 0; }

        @media (max-width: 900px) {
            .set-theme-grid,
            .set-choice-grid { grid-template-columns: 1fr; }
        }

        .set-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .set-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .set-field label {
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 650;
        }

        .set-field.full {
            grid-column: 1 / -1;
        }

        .set-select,
        .set-input,
        .set-textarea {
            width: 100%;
            min-height: 38px;
            border: 1px solid var(--erp-control-border);
            border-radius: var(--erp-radius-sm);
            background: var(--erp-surface);
            color: var(--erp-text);
            outline: none;
            padding: 8px 10px;
            font-size: 12px;
            font-weight: 600;
        }

        .set-select:focus,
        .set-input:focus,
        .set-textarea:focus {
            border-color: var(--erp-primary-border);
            box-shadow: 0 0 0 3px var(--erp-primary-soft);
        }



        .set-textarea {
            min-height: 74px;
            resize: vertical;
            line-height: 1.45;
        }

        .set-notification-list {
            display: grid;
            gap: 10px;
        }

        .set-notification-card {
            min-height: 78px;
            border: 1px solid var(--erp-line);
            background: var(--erp-surface);
            border-radius: var(--erp-radius-md);
            padding: 12px;
            display: grid;
            grid-template-columns: 36px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
        }

        .set-notification-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--erp-radius-md);
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .set-notification-icon svg {
            width: 17px;
            height: 17px;
        }

        .set-notification-card strong {
            display: block;
            color: var(--erp-text);
            font-size: 12.5px;
            font-weight: 650;
        }

        .set-notification-card span {
            display: block;
            margin-top: 4px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 550;
            line-height: 1.35;
        }

        .set-toggle {
            position: relative;
            width: 42px;
            height: 24px;
            border: 0;
            border-radius: 999px;
            background: var(--erp-line-strong);
            flex: 0 0 42px;
            padding: 0;
            transition: 160ms ease;
        }

        .set-toggle:after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--erp-white);
            box-shadow: var(--erp-shadow-sm);
            transition: 160ms ease;
        }

        .set-toggle.is-on {
            background: var(--erp-primary);
        }

        .set-toggle.is-on:after {
            left: 21px;
        }

        .set-summary-panel {
            padding: 16px;
        }

        .set-mini-list {
            display: grid;
            gap: 0;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            overflow: hidden;
        }

        .set-mini-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 8px;
            border-bottom: 1px solid var(--erp-line);
            padding: 10px 12px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 600;
            background: var(--erp-surface);
        }

        .set-mini-row:last-child {
            border-bottom: 0;
        }

        .set-mini-row strong {
            color: var(--erp-text);
            font-weight: 650;
            white-space: nowrap;
        }

        .set-info-list {
            display: grid;
            gap: 10px;
        }

        .set-info-item {
            display: grid;
            grid-template-columns: 34px minmax(0, 1fr);
            gap: 10px;
            padding: 12px;
            border: 1px solid var(--erp-line);
            border-radius: var(--erp-radius-md);
            background: var(--erp-surface);
        }

        .set-info-icon {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--erp-radius-md);
            background: var(--erp-info-soft);
            color: var(--erp-info);
        }

        .set-info-icon svg {
            width: 16px;
            height: 16px;
        }

        .set-info-item strong {
            display: block;
            color: var(--erp-text);
            font-size: 12px;
            font-weight: 650;
        }

        .set-info-item span {
            display: block;
            margin-top: 3px;
            color: var(--erp-muted);
            font-size: 11px;
            font-weight: 550;
            line-height: 1.35;
        }

        .set-table-wrap {
            width: 100%;
            overflow-x: auto;
            padding-top: 10px;
        }

        .set-table {
            width: 100%;
            min-width: 760px;
            border-collapse: separate;
            border-spacing: 0;
        }

        .set-table th,
        .set-table td {
            border-bottom: 1px solid var(--erp-line);
            padding: 10px 9px;
            text-align: left;
            font-size: 12px;
            font-weight: 550;
            white-space: nowrap;
            color: var(--erp-text-soft);
        }

        .set-table th {
            background: var(--erp-surface-soft);
            color: var(--erp-muted);
            font-weight: 650;
        }

        .set-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--erp-radius-sm);
            padding: 4px 9px;
            font-size: 10.5px;
            font-weight: 650;
            background: var(--erp-primary-soft);
            color: var(--erp-primary);
        }

        .set-badge.green {
            background: var(--erp-success-soft);
            color: var(--erp-success);
        }

        .set-badge.orange {
            background: var(--erp-warning-soft);
            color: var(--erp-warning);
        }

        .set-badge.red {
            background: var(--erp-danger-soft);
            color: var(--erp-danger);
        }

        .set-empty {
            padding: 18px 14px;
            text-align: center;
            color: var(--erp-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .set-detail {
            display: none;
            margin-top: 14px;
        }

        .set-detail.is-visible {
            display: block;
        }

        .set-detail-inner {
            padding: 16px;
        }

        .set-chart-row {
            display: grid;
            grid-template-columns: 82px minmax(0, 1fr) 48px;
            gap: 8px;
            align-items: center;
            color: var(--erp-text-soft);
            font-size: 11px;
            font-weight: 650;
        }

        .set-bar-track {
            height: 9px;
            border-radius: 999px;
            background: var(--erp-surface-muted);
            overflow: hidden;
        }

        .set-bar-fill {
            display: block;
            height: 100%;
            width: 0;
            max-width: 100%;
            border-radius: inherit;
            background: var(--erp-primary);
        }

        .set-bar-fill.green {
            background: var(--erp-success);
        }

        .set-bar-fill.orange {
            background: var(--erp-warning);
        }

        .set-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 90;
            display: none;
            max-width: min(360px, calc(100vw - 44px));
            border: 1px solid var(--erp-primary-border);
            background: var(--erp-surface);
            color: var(--erp-text);
            border-radius: var(--erp-radius-md);
            box-shadow: var(--erp-shadow-lg);
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 650;
        }

        .set-toast.is-visible {
            display: block;
        }

        @media (max-width: 1080px) {
            .set-kpi-row,
            .set-charts {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .set-header-card,
            .set-panel-title {
                align-items: flex-start;
                flex-direction: column;
            }

            .set-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .set-form,
            .set-appearance {
                grid-template-columns: 1fr;
            }
        }

        .print-designer { display:grid; grid-template-columns:minmax(320px,420px) minmax(0,1fr); gap:16px; min-height:640px; }
        .print-designer-left { background:#fff; border:1px solid var(--line,#e2e8f0); border-radius:12px; padding:14px 16px 20px; overflow:auto; }
        .print-designer-right { background:#f8fafc; border:1px solid var(--line,#e2e8f0); border-radius:12px; overflow:hidden; min-height:620px; }
        .print-top-tabs { display:flex; gap:18px; border-bottom:1px solid #e2e8f0; margin-bottom:12px; }
        .print-top-tab { background:none; border:0; padding:8px 0 10px; font-size:12px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:#94a3b8; cursor:pointer; }
        .print-top-tab.is-active { color:#1d4ed8; border-bottom:2px solid #1d4ed8; }
        .print-sub-tabs { display:flex; gap:14px; margin-bottom:14px; }
        .print-sub-tab { background:none; border:0; padding:0 0 8px; font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; cursor:pointer; }
        .print-sub-tab.is-active { color:#0f172a; border-bottom:2px solid #0f172a; }
        .print-theme-row { display:flex; align-items:center; gap:8px; }
        .print-theme-nav { width:28px; height:64px; border:0; background:#f1f5f9; border-radius:8px; cursor:pointer; color:#475569; font-size:16px; }
        .print-theme-track { display:flex; gap:10px; overflow-x:auto; flex:1; scroll-behavior:smooth; scrollbar-width:none; }
        .print-theme-track::-webkit-scrollbar { display:none; }
        .print-opt input[type="color"] { width:100%; height:36px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; padding:2px; }
        .biz-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:28px 32px; }
        .biz-col h4 { margin:0 0 12px; font-size:15px; font-weight:800; color:#0f172a; }
        .biz-check { display:flex; align-items:flex-start; gap:8px; padding:7px 0; font-size:13px; color:#334155; font-weight:600; cursor:pointer; }
        .biz-check input { margin-top:2px; }
        .biz-check i { display:inline-flex; width:14px; height:14px; border-radius:50%; border:1px solid #94a3b8; color:#64748b; font-size:9px; font-style:normal; align-items:center; justify-content:center; margin-left:4px; }
        .biz-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:6px 0 10px; font-size:13px; color:#475569; }
        .biz-row input[type="number"], .biz-row input[type="text"], .biz-row select { min-height:32px; border:1px solid #e2e8f0; border-radius:8px; padding:4px 8px; }
        .biz-extra { display:flex; align-items:center; gap:8px; padding:8px 0; }
        .biz-extra input[type="text"] { flex:1; min-height:34px; border:1px solid #e2e8f0; border-radius:8px; padding:6px 10px; }
        .biz-switch { display:inline-flex; align-items:center; gap:6px; font-size:12px; color:#64748b; white-space:nowrap; }
        .biz-prefix-box { border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .biz-prefix-box label { font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px; }
        .biz-prefix-box select, .biz-prefix-box input { width:100%; min-height:34px; border:1px solid #e2e8f0; border-radius:8px; padding:6px 8px; }
        .biz-radio { display:flex; align-items:center; gap:8px; font-size:13px; font-weight:700; margin:6px 0; }
        .msg-wrap { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(280px,0.85fr); gap:18px; }
        .msg-channel { display:flex; gap:10px; flex-wrap:wrap; margin:8px 0 14px; }
        .msg-channel-btn { border:1px solid #e2e8f0; background:#fff; border-radius:999px; padding:8px 14px; font-size:13px; font-weight:700; cursor:pointer; }
        .msg-channel-btn.is-active { border-color:#2563eb; color:#2563eb; background:#eff6ff; }
        .msg-auto { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:4px 12px; }
        .msg-edit { border:1px solid #e2e8f0; border-radius:12px; padding:14px; background:#fafbfc; }
        .msg-edit textarea { width:100%; min-height:160px; border:1px solid #e2e8f0; border-radius:8px; padding:10px; font:inherit; }
        .msg-preview { margin-top:12px; background:#dcfce7; border-radius:12px; padding:14px; font-size:13px; color:#166534; white-space:pre-wrap; min-height:140px; }
        .msg-preview small { display:block; color:#64748b; margin-bottom:8px; font-weight:700; }
        @media (max-width: 1100px) { .biz-grid, .msg-wrap, .msg-auto { grid-template-columns:1fr; } }
        .print-theme-card { width:92px; flex:0 0 92px; text-align:center; cursor:pointer; border:2px solid transparent; border-radius:10px; padding:4px; background:none; }
        .print-theme-card.is-active { border-color:#7c3aed; background:#f5f3ff; }
        .print-theme-thumb { height:68px; border-radius:6px; border:1px solid #e2e8f0; background:#fff; position:relative; overflow:hidden; }
        .print-theme-thumb span { display:block; position:absolute; left:8px; right:8px; background:#cbd5e1; }
        .print-theme-thumb .t-head { top:6px; height:8px; }
        .print-theme-thumb .t-title { top:18px; height:6px; width:40%; left:30%; background:#94a3b8; }
        .print-theme-thumb .t-grid { top:30px; height:28px; background:linear-gradient(#e2e8f0,#e2e8f0) 0 0/100% 8px no-repeat, #f8fafc; }
        .print-theme-card[data-theme="gst1"] .t-head { background:#c4b5fd; }
        .print-theme-card[data-theme="gst2"] .t-head { background:#93c5fd; }
        .print-theme-card[data-theme="landscape1"] .t-head { background:#93c5fd; }
        .print-theme-card[data-theme="landscape2"] .t-head { background:#5eead4; }
        .print-theme-card[data-theme="classic"] .t-head { background:#cbd5e1; }
        .print-theme-card[data-theme="compact"] .t-head { background:#94a3b8; }
        .print-theme-card[data-theme="thermal"] .t-head { background:#111827; }
        .print-theme-card small { display:block; margin-top:6px; font-size:10px; color:#475569; font-weight:700; }
        .print-header-title { margin:18px 0 10px; font-size:14px; font-weight:800; color:#0f172a; }
        .print-opt { display:flex; align-items:flex-start; gap:10px; padding:8px 0; border-bottom:1px solid #f1f5f9; }
        .print-opt input[type="checkbox"] { margin-top:4px; }
        .print-opt label { font-size:13px; font-weight:700; color:#334155; }
        .print-opt input[type="text"], .print-opt input[type="email"] { width:100%; margin-top:6px; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; font-size:13px; }
        .print-opt-body { flex:1; }
        .print-color-row { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .print-color-row label { font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px; }
        .print-preview-frame { width:100%; height:100%; min-height:620px; border:0; background:#fff; }
        .print-type-row { display:flex; gap:8px; margin-bottom:12px; }
        .print-type-row select { flex:1; border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; font-size:13px; }
        @media (max-width: 1100px) { .print-designer { grid-template-columns:1fr; } }

        @media (max-width: 620px) {
            .set-kpi-row,
            .set-charts {
                grid-template-columns: 1fr;
            }

            .set-notification-card {
                grid-template-columns: 36px minmax(0, 1fr);
            }

            .set-toggle {
                grid-column: 1 / -1;
                justify-self: end;
            }
        }
    </style>

    <div class="set-toast" data-settings-toast></div>

    <div class="set-page-stack">
        <header class="set-header-card">
            <div class="set-title">
                <span class="set-title-badge" data-i18n="ui.Finance Settings">Finance Settings</span>
                <strong data-i18n="nav.settings">Settings</strong>
                <span data-i18n="ui.Appearance, finance defaults, notifications and saved preferences for the whole finance website.">Appearance, finance defaults, notifications and saved preferences for the whole finance website.</span>
            </div>
            <div class="set-actions">
                <span class="set-auto-save-note"><i data-lucide="zap"></i><span data-i18n="ui.Changes apply instantly">Changes apply instantly</span></span>
                <button class="set-btn" type="button" data-settings-action="reset">
                    <i data-lucide="rotate-ccw"></i><span data-i18n="ui.Reset">Reset</span>
                </button>
            </div>
        </header>

        <nav class="set-card set-tabs" aria-label="Settings sections">
            <button class="set-tab-pill is-active" type="button" data-set-tab="appearance"><i data-lucide="palette"></i><span data-i18n="ui.Appearance">Appearance</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="finance-settings"><i data-lucide="sliders-horizontal"></i><span data-i18n="ui.Finance Settings">Finance Settings</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="templates"><i data-lucide="printer"></i><span>Print</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="transaction"><i data-lucide="receipt"></i><span>Transaction</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="txn-message"><i data-lucide="message-square"></i><span>Transaction Message</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="party"><i data-lucide="users"></i><span>Party</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="item"><i data-lucide="package"></i><span>Item</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="notifications"><i data-lucide="bell"></i><span data-i18n="ui.Notifications">Notifications</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="saved-summary"><i data-lucide="database"></i><span data-i18n="ui.Saved Summary">Saved Summary</span></button>
        </nav>

        <div class="set-tab-panels">
                <section class="set-card set-panel set-tab-panel is-active" data-set-panel="appearance" id="set-appearance-section">
                    <div class="set-crumb">Finance <span>›</span> Settings <span>›</span> Appearance</div>
                    <div class="set-panel-title">
                        <div>
                            <strong data-i18n="ui.Appearance">Appearance</strong>
                            <span>Workspace look, colors, density, and motion. Saved for this finance workspace.</span>
                        </div>
                        <span class="set-live-pill"><i></i>Live preview</span>
                    </div>

                    <div class="set-appear-studio">
                        <div class="set-appear-block">
                            <div>
                                <h3>Theme</h3>
                                <p>Light, dark, or follow the device setting.</p>
                            </div>
                            <div class="set-theme-grid" role="radiogroup" aria-label="Theme">
                                <button class="set-theme-card" type="button" data-appearance="light">
                                    <span class="set-theme-preview light"><i></i><span></span><span></span></span>
                                    <span><strong>Light</strong><small>Bright workspace</small></span>
                                </button>
                                <button class="set-theme-card" type="button" data-appearance="dark">
                                    <span class="set-theme-preview dark"><i></i><span></span><span></span></span>
                                    <span><strong>Dark</strong><small>Low-glare workspace</small></span>
                                </button>
                                <button class="set-theme-card" type="button" data-appearance="system">
                                    <span class="set-theme-preview system"><i></i><span></span><span></span></span>
                                    <span><strong>System</strong><small>Match device setting</small></span>
                                </button>
                            </div>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Accent color</h3>
                                <p>Used for buttons, active nav, and highlights.</p>
                            </div>
                            <div class="set-swatch-row" role="radiogroup" aria-label="Accent color">
                                <button class="set-swatch" type="button" data-accent="slate" style="background:#537D96" title="Slate"></button>
                                <button class="set-swatch" type="button" data-accent="teal" style="background:#3DCAB1" title="Teal"></button>
                                <button class="set-swatch" type="button" data-accent="cyan" style="background:#06b6d4" title="Cyan"></button>
                                <button class="set-swatch" type="button" data-accent="blue" style="background:#2563eb" title="Blue"></button>
                                <button class="set-swatch" type="button" data-accent="indigo" style="background:#4f46e5" title="Indigo"></button>
                                <button class="set-swatch" type="button" data-accent="purple" style="background:#7c3aed" title="Purple"></button>
                                <button class="set-swatch" type="button" data-accent="green" style="background:#22c55e" title="Green"></button>
                                <button class="set-swatch" type="button" data-accent="lime" style="background:#c9e81a" title="Lime"></button>
                                <button class="set-swatch" type="button" data-accent="orange" style="background:#f59e0b" title="Orange"></button>
                                <button class="set-swatch" type="button" data-accent="brown" style="background:#92400e" title="Brown"></button>
                                <button class="set-swatch" type="button" data-accent="gray" style="background:#64748b" title="Gray"></button>
                                <button class="set-swatch" type="button" data-accent="yellow" style="background:#eab308" title="Yellow"></button>
                                <button class="set-swatch" type="button" data-accent="red" style="background:#ef4444" title="Red"></button>
                                <button class="set-swatch" type="button" data-accent="black" style="background:#111827" title="Black"></button>
                            </div>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Density</h3>
                                <p>Control padding and control size across Finance.</p>
                            </div>
                            <div class="set-choice-row">
                                <button class="set-choice" type="button" data-density="compact">Compact</button>
                                <button class="set-choice" type="button" data-density="comfortable">Comfortable</button>
                                <button class="set-choice" type="button" data-density="spacious">Spacious</button>
                            </div>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Corners</h3>
                                <p>Sharp, soft Google-like, or fully rounded.</p>
                            </div>
                            <div class="set-choice-row">
                                <button class="set-choice" type="button" data-radius="sharp">Sharp</button>
                                <button class="set-choice" type="button" data-radius="soft">Soft</button>
                                <button class="set-choice" type="button" data-radius="round">Round</button>
                            </div>
                        </div>

                        <div class="set-choice-grid">
                            <div class="set-appear-block">
                                <div><h3>Motion</h3><p>Animation level for loaders and hovers.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-motion="full">Full</button>
                                    <button class="set-choice" type="button" data-motion="reduced">Reduced</button>
                                </div>
                            </div>
                            <div class="set-appear-block">
                                <div><h3>Top bar</h3><p>Solid or frosted glass header.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-header="solid">Solid</button>
                                    <button class="set-choice" type="button" data-header="glass">Glass</button>
                                </div>
                            </div>
                            <div class="set-appear-block">
                                <div><h3>Contrast</h3><p>Standard or higher-contrast text.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-contrast="standard">Standard</button>
                                    <button class="set-choice" type="button" data-contrast="high">High</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="finance-settings" id="set-defaults-section">
                    <div class="set-panel-title">
                        <div>
                            <strong data-i18n="ui.Finance Settings">Finance Settings</strong>
                            <span data-i18n="ui.Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.">Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.</span>
                        </div>
                    </div>

                    <div class="set-form">
                        <div class="set-field">
                            <label data-i18n="ui.Language">Language</label>
                            <select class="set-select" data-setting-field="language">
                                <option>English (US)</option>
                                <option>English (India)</option>
                                <option>Hindi</option>
                                <option>Telugu</option>
                                <option>Tamil</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label data-i18n="ui.Timezone">Timezone</label>
                            <select class="set-select" data-setting-field="timezone">
                                <option>Asia/Kolkata</option>
                                <option>Asia/Dubai</option>
                                <option>Europe/London</option>
                                <option>America/New_York</option>
                                <option>UTC</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label data-i18n="ui.Date Format">Date Format</label>
                            <select class="set-select" data-setting-field="date_format">
                                <option>May 25, 2026</option>
                                <option>25 May 2026</option>
                                <option>25/05/2026</option>
                                <option>2026-05-25</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label data-i18n="ui.Base Currency">Base Currency</label>
                            <select class="set-select" data-setting-field="currency">
                                <option>INR - Indian Rupee</option>
                                <option>USD - US Dollar</option>
                                <option>AED - UAE Dirham</option>
                                <option>GBP - British Pound</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label data-i18n="ui.Financial Year Start">Financial Year Start</label>
                            <select class="set-select" data-setting-field="financial_year_start">
                                <option>April</option>
                                <option>January</option>
                                <option>July</option>
                                <option>October</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label data-i18n="ui.Posting Mode">Posting Mode</label>
                            <select class="set-select" data-setting-field="posting_mode">
                                <option>Approval first</option>
                                <option>Direct posting</option>
                                <option>Draft then approve</option>
                            </select>
                        </div>
                    </div>

                    <div class="set-shell-bridge"><i></i><span data-i18n="ui.Every option saves automatically and applies across the whole FinCore Finance ERP — no Save button needed.">Every option saves automatically and applies across the whole FinCore Finance ERP — no Save button needed.</span></div>

                    <div class="set-live-preview" data-settings-live-preview>
                        <div class="set-live-preview-item"><small data-i18n="ui.Language">Language</small><strong data-settings-preview="language">—</strong></div>
                        <div class="set-live-preview-item"><small data-i18n="ui.Date & Time">Date &amp; Time</small><strong data-settings-preview="datetime">—</strong></div>
                        <div class="set-live-preview-item"><small data-i18n="ui.Sample Amount">Sample Amount</small><strong data-settings-preview="currency">—</strong></div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="templates" id="set-templates-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Print</strong>
                            <span>Pick a print layout, company header fields, and colors. The invoice on the right updates as you change the theme.</span>
                        </div>
                        <button class="set-primary-btn" type="button" data-tpl-save>Save Print Theme</button>
                    </div>
                    <div class="print-designer" data-print-designer>
                        <div class="print-designer-left">
                            <div class="print-type-row">
                                <select id="printVoucherType">
                                    <option value="sales">Sale</option>
                                    <option value="purchase">Purchase</option>
                                    <option value="payment">Payment</option>
                                    <option value="receipt">Receipt</option>
                                    <option value="journal">Journal</option>
                                    <option value="contra">Contra</option>
                                    <option value="credit_note">Credit Note</option>
                                    <option value="debit_note">Debit Note</option>
                                </select>
                            </div>
                            <div class="print-top-tabs">
                                <button type="button" class="print-top-tab is-active" data-printer="regular">Regular Printer</button>
                                <button type="button" class="print-top-tab" data-printer="thermal">Thermal Printer</button>
                            </div>
                            <div class="print-sub-tabs">
                                <button type="button" class="print-sub-tab is-active" data-print-pane="layout">Change Layout</button>
                                <button type="button" class="print-sub-tab" data-print-pane="colors">Change Colors</button>
                            </div>
                            <div data-print-pane-body="layout">
                                <div class="print-theme-row">
                                    <button type="button" class="print-theme-nav" id="printThemePrev" aria-label="Previous themes">&lt;</button>
                                    <div class="print-theme-track" id="printThemeTrack"></div>
                                    <button type="button" class="print-theme-nav" id="printThemeNext" aria-label="Next themes">&gt;</button>
                                </div>
                                <h4 class="print-header-title">Print Company Info / Header</h4>
                                <div class="print-opt"><input type="checkbox" id="printDefaultPrinter" checked> <div class="print-opt-body"><label for="printDefaultPrinter" id="printDefaultPrinterLabel">Make Regular Printer Default</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printRepeatHeader" checked> <div class="print-opt-body"><label for="printRepeatHeader">Print repeat header in all pages</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowCompany" checked> <div class="print-opt-body"><label for="printShowCompany">Company Name</label><input type="text" id="printCompanyName"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowLogo" checked> <div class="print-opt-body"><label for="printShowLogo">Company Logo</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowAddress" checked> <div class="print-opt-body"><label for="printShowAddress">Address</label><input type="text" id="printCompanyAddress"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowEmail" checked> <div class="print-opt-body"><label for="printShowEmail">Email</label><input type="email" id="printCompanyEmail"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowPhone" checked> <div class="print-opt-body"><label for="printShowPhone">Phone Number</label><input type="text" id="printCompanyPhone"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowGstin" checked> <div class="print-opt-body"><label for="printShowGstin">GSTIN on Sale</label><input type="text" id="printCompanyGstin"></div></div>
                            </div>
                            <div data-print-pane-body="colors" hidden>
                                <div class="print-color-row">
                                    <div><label for="printAccent">Accent / table header</label><input type="color" id="printAccent" value="#6d5cae"></div>
                                    <div><label for="printTitleColor">Title color</label><input type="color" id="printTitleColor" value="#c026d3"></div>
                                </div>
                            </div>
                        </div>
                        <div class="print-designer-right">
                            <iframe id="printPreviewFrame" class="print-preview-frame" title="Print preview"></iframe>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="transaction" id="set-transaction-section">
                    <div class="set-panel-title"><div><strong>Transaction</strong><span>Invoice header, item table, taxes, prefixes, and billing type used on sales and purchase vouchers.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Transaction Header</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.invoice_no"><span>Invoice/Bill No.</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.add_time"><span>Add Time on Transactions</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.cash_sale_default"><span>Cash Sale by default</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.billing_name"><span>Billing Name of Parties</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.customer_po"><span>Customers P.O. Details on Transactions</span></label>
                            <h4 style="margin-top:18px;">More Transaction Features</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.eway_bill"><span>E-way bill no</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.quick_entry"><span>Quick Entry</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.hide_invoice_preview"><span>Do not Show Invoice Preview</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.repeat_invoices"><span>Repeat Invoices</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.barcode_edit"><span>Enable Passcode for transaction edit/delete</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.discount_during_payments"><span>Discount During Payments</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.link_payments"><span>Link Payments to Invoices</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.due_dates"><span>Due Dates and Payment Terms</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Items Table</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.inclusive_tax"><span>Inclusive/Exclusive Tax on Rate(Price/Unit)</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.display_purchase_price"><span>Display Purchase Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.last_5_sale_price"><span>Show last 5 Sale Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.last_5_purchase_price"><span>Show last 5 Purchase Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.free_item_qty"><span>Free Item Quantity</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.count_column"><span>Count</span></label>
                            <h4 style="margin-top:18px;">Transaction Prefixes</h4>
                            <div class="biz-row"><span>Firm</span><input type="text" data-biz-text="transaction.firm" placeholder="Company prefix"></div>
                            <div class="biz-prefix-box">
                                <div><label>Sale</label><input type="text" data-biz-text="transaction.prefix_sale"></div>
                                <div><label>Credit Note</label><input type="text" data-biz-text="transaction.prefix_credit_note"></div>
                                <div><label>Sale Order</label><input type="text" data-biz-text="transaction.prefix_sale_order"></div>
                                <div><label>Purchase Order</label><input type="text" data-biz-text="transaction.prefix_purchase_order"></div>
                                <div><label>Estimate</label><input type="text" data-biz-text="transaction.prefix_estimate"></div>
                                <div><label>Proforma Invoice</label><input type="text" data-biz-text="transaction.prefix_proforma"></div>
                                <div><label>Delivery Challan</label><input type="text" data-biz-text="transaction.prefix_delivery"></div>
                                <div><label>Payment In</label><input type="text" data-biz-text="transaction.prefix_payment_in"></div>
                            </div>
                        </div>
                        <div class="biz-col">
                            <h4>Taxes, Discount &amp; Totals</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.txn_wise_tax"><span>Transaction wise Tax</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.txn_wise_discount"><span>Transaction wise Discount</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.round_off"><span>Round Off Total</span></label>
                            <div class="biz-row">Nearest <select data-biz-text="transaction.round_nearest"><option>1</option><option>0.5</option><option>0.05</option></select> To <select data-biz-text="transaction.round_to"><option>1</option><option>5</option><option>10</option></select></div>
                            <h4 style="margin-top:18px;">Billing Type</h4>
                            <label class="biz-radio"><input type="radio" name="bizBillingType" value="lite" data-biz-radio="transaction.billing_type"> Lite Sale</label>
                            <label class="biz-radio"><input type="radio" name="bizBillingType" value="full" data-biz-radio="transaction.billing_type"> Full Sale</label>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="txn-message" id="set-txn-message-section">
                    <div class="set-panel-title"><div><strong>Transaction Message</strong><span>Choose how invoices are shared and which voucher types send a message automatically.</span></div></div>
                    <div class="msg-wrap">
                        <div>
                            <h4 class="biz-col" style="display:block;margin-bottom:8px;">Select Message Type:</h4>
                            <div class="msg-channel">
                                <button type="button" class="msg-channel-btn is-active" data-msg-channel="app">Send via App</button>
                                <button type="button" class="msg-channel-btn" data-msg-channel="whatsapp">Send via Personal WhatsApp</button>
                            </div>
                            <h4>Message Recipient Settings:</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="message.send_to_party"><span>Send Message to Party</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.send_update"><span>Send Transaction Update Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.copy_to_self"><span>Send Message Copy to Self</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.auto_share_network"><span>Auto Share Invoices on Network</span></label>
                            <h4 style="margin-top:16px;">Message Content:</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="message.include_balance"><span>Party Current Balance in Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.web_invoice_link"><span>Web invoice link in Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.payment_link"><span>Send payment link in Message</span></label>
                            <h4 style="margin-top:16px;">Send Automatic Message for:</h4>
                            <div class="msg-auto">
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sales"><span>Sales</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase"><span>Purchase</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sales_return"><span>Sales Return</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase_return"><span>Purchase Return</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_payment_in"><span>Payment In</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_payment_out"><span>Payment Out</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sale_order"><span>Sale Order</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase_order"><span>Purchase Order</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_estimate"><span>Estimate</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_proforma"><span>Proforma Invoice</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_delivery"><span>Delivery Challan</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_cancelled"><span>Cancelled Invoice</span></label>
                            </div>
                        </div>
                        <div class="msg-edit">
                            <div class="biz-row">Transaction Type:
                                <select data-biz-text="message.txn_type" id="msgTxnType">
                                    <option value="sales">Sales Transaction</option>
                                    <option value="purchase">Purchase Transaction</option>
                                    <option value="payment_in">Payment In</option>
                                    <option value="payment_out">Payment Out</option>
                                </select>
                            </div>
                            <label>Edit Message</label>
                            <textarea data-biz-text="message.body" id="msgBody"></textarea>
                            <input type="text" data-biz-text="message.footer" id="msgFooter" placeholder="Footer" style="width:100%;margin-top:8px;min-height:36px;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;">
                            <div class="msg-preview" id="msgPreview"><small>Message Preview</small><div data-msg-preview-body></div></div>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="party" id="set-party-section">
                    <div class="set-panel-title"><div><strong>Party</strong><span>Party grouping, shipping, payment reminders, extra print fields, and loyalty.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Party Settings</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="party.grouping"><span>Party Grouping</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.shipping_address"><span>Shipping Address</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.manage_status"><span>Manage Party Status</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.payment_reminder"><span>Enable Payment Reminder</span></label>
                            <div class="biz-row">Remind me for payment due in <input type="number" min="1" data-biz-text="party.reminder_days" style="width:72px;"> (days)</div>
                        </div>
                        <div class="biz-col">
                            <h4>Additional fields</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra1"><input type="text" data-biz-text="party.extra1_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra1_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra2"><input type="text" data-biz-text="party.extra2_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra2_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra3"><input type="text" data-biz-text="party.extra3_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra3_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra4"><input type="text" data-biz-text="party.extra4_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra4_print"> Show In Print</label></div>
                        </div>
                        <div class="biz-col">
                            <h4>Enable Loyalty Point</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="party.loyalty"><span>Enable Loyalty Point</span></label>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="item" id="set-item-section">
                    <div class="set-panel-title"><div><strong>Item</strong><span>Stock, units, tax, MRP, serial/batch tracking, and extra item fields on vouchers.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Item Settings</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="item.enable_item"><span>Enable Item</span></label>
                            <div class="biz-row">What do you sell?
                                <select data-biz-text="item.sell_type">
                                    <option value="product_service">Product/Service</option>
                                    <option value="product">Product</option>
                                    <option value="service">Service</option>
                                </select>
                            </div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.barcode"><span>Barcode Scan</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.stock"><span>Stock Maintenance</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.manufacturing"><span>Manufacturing</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.low_stock_dialog"><span>Show Low Stock Dialog</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.items_unit"><span>Items Unit</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.default_unit"><span>Default Unit</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.category"><span>Item Category</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.party_wise_rate"><span>Party Wise Item Rate</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.description"><span>Description</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.item_wise_tax"><span>Item wise Tax</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.item_wise_discount"><span>Item wise Discount</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.update_sale_price"><span>Update Sale Price from Transaction</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Additional Item Fields</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.mrp"><input type="text" data-biz-text="item.mrp_label"></div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.tax_on_mrp"><span>Calculate Tax based on MRP</span></label>
                            <h4 style="margin-top:16px;">Serial No. Tracking</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.serial"><input type="text" data-biz-text="item.serial_label"></div>
                            <h4 style="margin-top:16px;">Batch Tracking</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.batch"><input type="text" data-biz-text="item.batch_label"></div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.exp_date"><span>Exp Date</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.mfg_date"><span>Mfg Date</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.model_no"><span>Model No.</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.size"><span>Size</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Item Custom Fields</h4>
                            <p style="font-size:13px;color:#64748b;">Turn on extra columns here. They appear on item entry and can be printed when enabled for the party extra fields as well.</p>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="notifications" id="set-notifications-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Notifications</strong>
                            <span>Controls the finance notification bell, email alerts, weekly reports and finance alert rules.</span>
                        </div>
                        <span class="set-live-pill"><i></i>Bell sync</span>
                    </div>

                    <div class="set-shell-bridge"><i></i>Notification toggles sync with the topbar bell and finance request alerts across the ERP shell.</div>
                    <div data-settings-notifications></div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="saved-summary" id="set-summary-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Saved Summary</strong>
                            <span>Live preferences stored in finance_db and applied to the whole finance website.</span>
                        </div>
                    </div>

                    <div class="set-kpi-row" data-settings-kpis></div>

                    <div class="set-charts">
                        <div class="set-chart-card">
                            <div class="set-chart-title">
                                <strong>Notification Mix</strong>
                                <span>Enabled vs disabled notification channels.</span>
                            </div>
                            <div class="set-chart-bars" data-settings-notification-chart></div>
                        </div>
                        <div class="set-chart-card">
                            <div class="set-chart-title">
                                <strong>Alert Rule Health</strong>
                                <span>Severity distribution for configured alert rules.</span>
                            </div>
                            <div class="set-chart-bars" data-settings-alert-chart></div>
                        </div>
                    </div>

                    <div class="set-mini-list" data-settings-summary></div>
                    <div class="set-detail set-card" data-settings-detail></div>

                    <div class="set-info-list" style="margin-top:14px;">
                        <div class="set-info-item">
                            <span class="set-info-icon"><i data-lucide="shield-check"></i></span>
                            <div><strong>No accounting data changed</strong><span>Theme and notification changes do not touch vouchers or ledger entries.</span></div>
                        </div>
                        <div class="set-info-item">
                            <span class="set-info-icon"><i data-lucide="refresh-cw"></i></span>
                            <div><strong>Shell sync enabled</strong><span>Saved settings update the current topbar, sidebar theme and notification bell without page reload.</span></div>
                        </div>
                    </div>
                </section>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var root = document.currentScript ? document.currentScript.closest('[data-fincore-settings-page]') : document.querySelector('[data-fincore-settings-page]');
        if (!root || root.getAttribute('data-settings-ready') === '1') {
            return;
        }

        root.setAttribute('data-settings-ready', '1');

        var apiBase = <?php echo json_encode($settingsApiBase); ?>;
        var authQuery = <?php echo json_encode($settingsAuthQuery); ?>;
        var state = { detail_key: '', activeTab: 'appearance' };
        var pageData = { settings: {} };
        var notificationChannelKeys = ['email_notifications', 'system_notifications', 'weekly_reports'];
        var persistTimer = null;
        var persistInFlight = false;
        var persistQueued = false;

        function fieldLabel(key) {
            var labels = {
                language: 'Language',
                timezone: 'Timezone',
                date_format: 'Date format',
                currency: 'Currency',
                financial_year_start: 'Financial year start',
                posting_mode: 'Posting mode',
                appearance: 'Appearance',
                all_notifications: 'Notifications',
                email_notifications: 'Email notifications',
                system_notifications: 'System notifications',
                weekly_reports: 'Weekly reports',
                voucher_approval_alerts: 'Voucher approval alerts',
                trial_balance_mismatch_alert: 'Trial balance alerts',
                tax_due_reminders: 'Tax due reminders',
                payroll_payment_pending_alert: 'Payroll payment alerts'
            };

            return labels[key] || 'Setting';
        }

        function withAuth(url) {
            return authQuery ? url + (url.indexOf('?') === -1 ? '?' : '&') + authQuery : url;
        }

        function esc(value) {
            return String(value === null || value === undefined ? '' : value)
                .replace(/[&<>"']/g, function (s) {
                    return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[s];
                });
        }

        function bool(value) {
            return value === true || value === 1 || value === '1' || value === 'true' || value === 'on' || value === 'yes';
        }

        function req(url, options) {
            options = options || {};
            options.headers = options.headers || {};
            options.headers['X-Requested-With'] = 'XMLHttpRequest';
            options.credentials = 'same-origin';

            if (options.body && !options.headers['Content-Type']) {
                options.headers['Content-Type'] = 'application/json';
            }

            return fetch(withAuth(url), options).then(function (response) {
                return response.text().then(function (text) {
                    var json;

                    try {
                        json = text ? JSON.parse(text) : null;
                    } catch (error) {
                        throw new Error('API did not return JSON: ' + text.slice(0, 160));
                    }

                    if (!response.ok || !json || json.success === false) {
                        throw new Error(json && json.message ? json.message : 'Request failed');
                    }

                    return json;
                });
            });
        }

        function initIcons() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }

        function getShellAppearance() {
            if (window.financeShellGetTheme) {
                return window.financeShellGetTheme() === 'dark' ? 'dark' : 'light';
            }

            if (document.body && document.body.classList.contains('finance-dark-mode')) {
                return 'dark';
            }

            try {
                return localStorage.getItem('erp_theme_mode') === 'dark' || localStorage.getItem('fincore_theme_mode') === 'dark' ? 'dark' : 'light';
            } catch (error) {
                return 'light';
            }
        }

        function applyShellAppearanceToSettings() {
            /* Deprecated: DB settings are source of truth; do not overwrite from shell theme. */
        }

        function notifyShell(options) {
            options = options || {};
            var settings = pageData.settings || {};
            var shellOptions = {
                silent: !!options.silent,
                skipReload: !!options.skipReload
            };

            if (window.financeShellApplySettings) {
                window.financeShellApplySettings(settings, shellOptions);
            } else {
                window.dispatchEvent(new CustomEvent('finance:settings-saved', {
                    detail: {
                        settings: settings,
                        silent: shellOptions.silent,
                        skipReload: shellOptions.skipReload
                    }
                }));
            }
        }

        function mergePagePayload(payload) {
            payload = payload || {};

            if (payload.page && typeof payload.page === 'object') {
                pageData = payload.page;
            }

            if (payload.settings && typeof payload.settings === 'object') {
                pageData.settings = payload.settings;
            } else if (!pageData.settings || typeof pageData.settings !== 'object') {
                pageData.settings = {};
            }
        }

        function syncFormFields() {
            var settings = pageData.settings || {};

            root.querySelectorAll('[data-setting-field]').forEach(function (field) {
                var key = field.getAttribute('data-setting-field');
                var value = settings[key];

                if (value === null || value === undefined || value === '') {
                    return;
                }

                if (field.tagName === 'SELECT') {
                    var hasOption = false;

                    Array.prototype.forEach.call(field.options || [], function (option) {
                        if (String(option.value) === String(value)) {
                            hasOption = true;
                        }
                    });

                    if (!hasOption) {
                        var customOption = document.createElement('option');
                        customOption.value = String(value);
                        customOption.textContent = String(value);
                        field.appendChild(customOption);
                    }
                }

                field.value = String(value);
            });

            syncBusinessFields();

            root.querySelectorAll('[data-appearance]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.appearance || 'light') === button.getAttribute('data-appearance'));
            });
            root.querySelectorAll('[data-accent]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.accent_color || 'slate') === button.getAttribute('data-accent'));
            });
            root.querySelectorAll('[data-density]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.ui_density || 'comfortable') === button.getAttribute('data-density'));
            });
            root.querySelectorAll('[data-radius]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.ui_radius || 'soft') === button.getAttribute('data-radius'));
            });
            root.querySelectorAll('[data-motion]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.ui_motion || 'full') === button.getAttribute('data-motion'));
            });
            root.querySelectorAll('[data-header]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.ui_header || 'solid') === button.getAttribute('data-header'));
            });
            root.querySelectorAll('[data-contrast]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.ui_contrast || 'standard') === button.getAttribute('data-contrast'));
            });
        }

        function applyPageLanguage() {
            var settings = pageData.settings || collect();
            var language = settings.language || 'English (India)';

            if (window.financeShellApplySettings) {
                window.financeShellApplySettings(Object.assign({}, window.financeShellSettings || {}, settings), {
                    silent: false,
                    skipReload: true
                });
            }

            if (window.FinCoreI18n && typeof window.FinCoreI18n.apply === 'function') {
                window.FinCoreI18n.apply(language, document);
            }
        }

        function applyLiveSettings(changedKey, options) {
            options = options || {};
            var payload = collect();

            pageData.settings = payload;

            notifyShell({
                silent: false,
                skipReload: changedKey === 'language' ? false : options.skipReload === true
            });

            applyPageLanguage();
            renderLivePreview();
            renderCharts();

            if (options.autoSave !== false) {
                queuePersist(changedKey, options);
            }
        }

        function queuePersist(changedKey, options) {
            options = options || {};
            clearTimeout(persistTimer);

            persistTimer = setTimeout(function () {
                persistSettings(changedKey, options);
            }, options.delay || 280);
        }

        function persistSettings(changedKey, options) {
            options = options || {};

            if (persistInFlight) {
                persistQueued = true;
                return;
            }

            persistInFlight = true;
            var payload = collect();

            req(apiBase + '/save', {
                method: 'POST',
                body: JSON.stringify(payload)
            })
                .then(function (response) {
                    persistInFlight = false;
                    mergePagePayload(response.data || {});
                    if (window.financeShellClearPendingAppearance) {
                        window.financeShellClearPendingAppearance();
                    }
                    renderLivePreview();
                    renderCharts();
                    renderKpis();
                    notifyShell({ silent: false, skipReload: false });
                    applyPageLanguage();
                    showAutoSaveToast(changedKey);

                    if (persistQueued) {
                        persistQueued = false;
                        queuePersist(changedKey, { delay: 120 });
                    }
                })
                .catch(function (error) {
                    persistInFlight = false;
                    persistQueued = false;
                    notifyShell({ silent: false, skipReload: true });
                    toast('Theme applied on this screen. Could not save yet: ' + error.message);
                });
        }

        function showAutoSaveToast(changedKey) {
            clearTimeout(showAutoSaveToast.timer);
            showAutoSaveToast.key = changedKey;

            showAutoSaveToast.timer = setTimeout(function () {
                toast(fieldLabel(showAutoSaveToast.key) + ' applied across FinCore Finance.');
            }, 120);
        }

        function renderLivePreview() {
            var settings = pageData.settings || collect();
            var languageNode = root.querySelector('[data-settings-preview="language"]');
            var datetimeNode = root.querySelector('[data-settings-preview="datetime"]');
            var currencyNode = root.querySelector('[data-settings-preview="currency"]');

            if (!languageNode && !datetimeNode && !currencyNode) {
                return;
            }

            if (languageNode) {
                languageNode.textContent = settings.language || 'English (India)';
            }

            if (datetimeNode) {
                if (window.FinERP && typeof FinERP.formatDateTime === 'function') {
                    datetimeNode.textContent = FinERP.formatDateTime(new Date());
                } else if (window.FinERP && typeof FinERP.formatDate === 'function') {
                    datetimeNode.textContent = FinERP.formatDate(new Date()) + ' · ' + (settings.timezone || 'Asia/Kolkata');
                } else {
                    datetimeNode.textContent = (settings.date_format || '25 May 2026') + ' · ' + (settings.timezone || 'Asia/Kolkata');
                }
            }

            if (currencyNode) {
                if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                    currencyNode.textContent = FinERP.formatMoney(125000.5);
                } else {
                    currencyNode.textContent = (settings.currency || 'INR - Indian Rupee') + ' · 125,000.50';
                }
            }
        }

        function populateFieldOptions() {
            var options = pageData.options || {};
            var settings = pageData.settings || {};

            Object.keys(options).forEach(function (key) {
                var field = root.querySelector('[data-setting-field="' + key + '"]');

                if (!field || field.tagName !== 'SELECT') {
                    return;
                }

                var values = options[key] || [];
                var current = settings[key];

                field.innerHTML = values.map(function (value) {
                    return '<option value="' + esc(value) + '">' + esc(value) + '</option>';
                }).join('');

                if (current !== null && current !== undefined && current !== '' && values.indexOf(current) === -1) {
                    field.insertAdjacentHTML('beforeend', '<option value="' + esc(current) + '">' + esc(current) + '</option>');
                }
            });

            syncFormFields();
        }

        function switchTab(tabKey) {
            tabKey = String(tabKey || 'appearance');
            state.activeTab = tabKey;

            root.querySelectorAll('[data-set-tab]').forEach(function (button) {
                button.classList.toggle('is-active', button.getAttribute('data-set-tab') === tabKey);
            });

            root.querySelectorAll('[data-set-panel]').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-set-panel') === tabKey);
            });

            initIcons();
            if (tabKey === 'templates') { loadTemplates(); }
            if (tabKey === 'txn-message') { refreshMessagePreview(); }
        }

        function tplApi(path, options) {
            var base = <?php echo json_encode(site_url('finance/accounting-workspace/templates')); ?>;
            options = options || {};
            options.credentials = 'same-origin';
            options.headers = options.headers || {};
            options.headers['X-Requested-With'] = 'XMLHttpRequest';
            options.headers['Accept'] = 'application/json';
            if (options.body && !options.headers['Content-Type']) { options.headers['Content-Type'] = 'application/json'; }
            var q = authQuery ? ((path.indexOf('?') === -1 ? '?' : '&') + authQuery) : '';
            return fetch(base + (path || '') + q, options).then(function (r) { return r.json(); });
        }

        var printPreviewUrl = <?php echo json_encode(site_url('finance/accounting-workspace/templates/preview')); ?>;
        var printState = {
            catalog: [],
            company: {},
            config: { theme: 'gst1', printer: 'regular', header: {}, company: {} },
            bound: false,
            previewTimer: null,
            saveTimer: null
        };

        function printEl(id) {
            return root.querySelector('#' + id);
        }

        function collectPrintPayload() {
            var header = {
                company_name: !!(printEl('printShowCompany') && printEl('printShowCompany').checked),
                logo: !!(printEl('printShowLogo') && printEl('printShowLogo').checked),
                address: !!(printEl('printShowAddress') && printEl('printShowAddress').checked),
                email: !!(printEl('printShowEmail') && printEl('printShowEmail').checked),
                phone: !!(printEl('printShowPhone') && printEl('printShowPhone').checked),
                gstin: !!(printEl('printShowGstin') && printEl('printShowGstin').checked),
                repeat_header: !!(printEl('printRepeatHeader') && printEl('printRepeatHeader').checked)
            };
            var company = {
                name: printEl('printCompanyName') ? printEl('printCompanyName').value : '',
                address: printEl('printCompanyAddress') ? printEl('printCompanyAddress').value : '',
                email: printEl('printCompanyEmail') ? printEl('printCompanyEmail').value : '',
                phone: printEl('printCompanyPhone') ? printEl('printCompanyPhone').value : '',
                gstin: printEl('printCompanyGstin') ? printEl('printCompanyGstin').value : ''
            };
            var theme = printState.config.theme || 'gst1';
            var catalogItem = null;
            (printState.catalog || []).forEach(function (item) {
                if (item.key === theme) { catalogItem = item; }
            });
            return {
                id: printState.savedId || 0,
                is_default: 1,
                voucher_type: printEl('printVoucherType') ? printEl('printVoucherType').value : 'sales',
                theme: theme,
                printer: printState.config.printer || (catalogItem && catalogItem.printer) || 'regular',
                orientation: (catalogItem && catalogItem.orientation) || printState.config.orientation || 'portrait',
                accent: printEl('printAccent') ? printEl('printAccent').value : (printState.config.accent || '#6d5cae'),
                title_color: printEl('printTitleColor') ? printEl('printTitleColor').value : (printState.config.title_color || '#c026d3'),
                default_printer: !!(printEl('printDefaultPrinter') && printEl('printDefaultPrinter').checked),
                header: header,
                company: company
            };
        }

        function visiblePrintThemes() {
            var printer = printState.config.printer || 'regular';
            return (printState.catalog || []).filter(function (item) {
                return (item.printer || 'regular') === printer;
            });
        }

        function renderThemeCards() {
            var track = printEl('printThemeTrack');
            if (!track) { return; }
            var themes = visiblePrintThemes();
            if (!themes.length) { track.innerHTML = ''; return; }
            var current = printState.config.theme;
            if (!themes.some(function (item) { return item.key === current; })) {
                printState.config.theme = themes[0].key;
                current = themes[0].key;
                if (themes[0].accent && printEl('printAccent')) { printEl('printAccent').value = themes[0].accent; }
            }
            track.innerHTML = themes.map(function (item) {
                return '<button type="button" class="print-theme-card' + (item.key === current ? ' is-active' : '') + '" data-theme="' + esc(item.key) + '">' +
                    '<div class="print-theme-thumb"><span class="t-head"></span><span class="t-title"></span><span class="t-grid"></span></div>' +
                    '<small>' + esc(item.name) + '</small></button>';
            }).join('');
            track.querySelectorAll('[data-theme]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var key = btn.getAttribute('data-theme');
                    printState.config.theme = key;
                    themes.forEach(function (item) {
                        if (item.key === key && item.accent && printEl('printAccent')) {
                            printEl('printAccent').value = item.accent;
                        }
                    });
                    renderThemeCards();
                    schedulePrintPreview(true);
                });
            });
        }

        function applyPrintDesigner(data) {
            printState.catalog = data.catalog || [];
            printState.company = data.company || {};
            printState.config = data.config || printState.config;
            printState.savedId = data.saved && data.saved.id ? Number(data.saved.id) : 0;
            var typeEl = printEl('printVoucherType');
            if (typeEl && data.voucher_type) { typeEl.value = data.voucher_type; }
            var header = printState.config.header || {};
            var overlay = printState.config.company || {};
            var company = printState.company || {};
            function setCheck(id, value, fallback) {
                var el = printEl(id);
                if (el) { el.checked = value === undefined ? fallback : !!value; }
            }
            function setVal(id, value) {
                var el = printEl(id);
                if (el) { el.value = value || ''; }
            }
            setCheck('printShowCompany', header.company_name, true);
            setCheck('printShowLogo', header.logo, true);
            setCheck('printShowAddress', header.address, true);
            setCheck('printShowEmail', header.email, true);
            setCheck('printShowPhone', header.phone, true);
            setCheck('printShowGstin', header.gstin, true);
            setCheck('printRepeatHeader', header.repeat_header, true);
            setCheck('printDefaultPrinter', printState.config.default_printer, true);
            setVal('printCompanyName', overlay.name || company.name);
            setVal('printCompanyAddress', overlay.address || company.address);
            setVal('printCompanyEmail', overlay.email || company.email);
            setVal('printCompanyPhone', overlay.phone || company.phone);
            setVal('printCompanyGstin', overlay.gstin || company.gstin);
            if (printEl('printAccent')) { printEl('printAccent').value = printState.config.accent || '#6d5cae'; }
            if (printEl('printTitleColor')) { printEl('printTitleColor').value = printState.config.title_color || '#c026d3'; }
            root.querySelectorAll('.print-top-tab').forEach(function (tab) {
                tab.classList.toggle('is-active', tab.getAttribute('data-printer') === (printState.config.printer || 'regular'));
            });
            var defLabel = printEl('printDefaultPrinterLabel');
            if (defLabel) {
                defLabel.textContent = (printState.config.printer === 'thermal') ? 'Make Thermal Printer Default' : 'Make Regular Printer Default';
            }
            renderThemeCards();
            schedulePrintPreview(false);
        }

        function schedulePrintPreview(autosave) {
            clearTimeout(printState.previewTimer);
            printState.previewTimer = setTimeout(function () { refreshPrintPreview(); }, 180);
            if (autosave) {
                clearTimeout(printState.saveTimer);
                printState.saveTimer = setTimeout(function () { savePrintTheme(true); }, 700);
            }
        }

        function refreshPrintPreview() {
            var frame = printEl('printPreviewFrame');
            if (!frame) { return; }
            var payload = collectPrintPayload();
            var q = authQuery ? ('?' + authQuery) : '';
            fetch(printPreviewUrl + q, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                body: JSON.stringify(payload)
            }).then(function (res) { return res.text(); }).then(function (html) {
                frame.srcdoc = html;
            }).catch(function () {
                frame.srcdoc = '<p style="padding:24px;font-family:sans-serif;color:#64748b;">Preview unavailable.</p>';
            });
        }

        function savePrintTheme(silent) {
            var payload = collectPrintPayload();
            return tplApi('', { method: 'POST', body: JSON.stringify(payload) }).then(function (json) {
                if (json && json.data && json.data.row && json.data.row.id) {
                    printState.savedId = Number(json.data.row.id);
                }
                if (!silent) { toast((json && json.message) || 'Print theme saved.'); }
            }).catch(function (err) {
                if (!silent) { toast(err.message || 'Save failed'); }
            });
        }

        function bindPrintDesigner() {
            if (printState.bound) { return; }
            printState.bound = true;
            root.querySelectorAll('.print-top-tab').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var printer = tab.getAttribute('data-printer') || 'regular';
                    printState.config.printer = printer;
                    if (printer === 'thermal') { printState.config.theme = 'thermal'; }
                    else if (printState.config.theme === 'thermal') { printState.config.theme = 'gst1'; }
                    root.querySelectorAll('.print-top-tab').forEach(function (btn) {
                        btn.classList.toggle('is-active', btn === tab);
                    });
                    var defLabel = printEl('printDefaultPrinterLabel');
                    if (defLabel) {
                        defLabel.textContent = printer === 'thermal' ? 'Make Thermal Printer Default' : 'Make Regular Printer Default';
                    }
                    renderThemeCards();
                    schedulePrintPreview(true);
                });
            });
            root.querySelectorAll('.print-sub-tab').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var pane = tab.getAttribute('data-print-pane');
                    root.querySelectorAll('.print-sub-tab').forEach(function (btn) {
                        btn.classList.toggle('is-active', btn === tab);
                    });
                    root.querySelectorAll('[data-print-pane-body]').forEach(function (body) {
                        body.hidden = body.getAttribute('data-print-pane-body') !== pane;
                    });
                });
            });
            var prev = printEl('printThemePrev');
            var next = printEl('printThemeNext');
            var track = printEl('printThemeTrack');
            if (prev && track) { prev.addEventListener('click', function () { track.scrollBy({ left: -200, behavior: 'smooth' }); }); }
            if (next && track) { next.addEventListener('click', function () { track.scrollBy({ left: 200, behavior: 'smooth' }); }); }
            var typeEl = printEl('printVoucherType');
            if (typeEl) {
                typeEl.addEventListener('change', function () { loadTemplates(); });
            }
            ['printShowCompany', 'printShowLogo', 'printShowAddress', 'printShowEmail', 'printShowPhone', 'printShowGstin', 'printRepeatHeader', 'printDefaultPrinter', 'printAccent', 'printTitleColor'].forEach(function (id) {
                var el = printEl(id);
                if (!el) { return; }
                el.addEventListener('change', function () { schedulePrintPreview(true); });
                el.addEventListener('input', function () { schedulePrintPreview(true); });
            });
            ['printCompanyName', 'printCompanyAddress', 'printCompanyEmail', 'printCompanyPhone', 'printCompanyGstin'].forEach(function (id) {
                var el = printEl(id);
                if (!el) { return; }
                el.addEventListener('input', function () { schedulePrintPreview(true); });
            });
        }

        function loadTemplates() {
            bindPrintDesigner();
            if (!root.querySelector('[data-print-designer]')) { return; }
            var type = printEl('printVoucherType') ? printEl('printVoucherType').value : 'sales';
            tplApi('?type=' + encodeURIComponent(type)).then(function (json) {
                applyPrintDesigner((json && json.data) || {});
            }).catch(function () {
                toast('Unable to load print themes.');
            });
        }

        function load() {
            req(apiBase + '/data?period=all')
                .then(function (json) {
                    pageData = json.data || {};
                    pageData.settings = pageData.settings || {};
                    try {
                        var pendingRaw = window.sessionStorage.getItem('finance_pending_appearance_json');
                        var pending = pendingRaw ? JSON.parse(pendingRaw) : null;
                        if (pending && typeof pending === 'object') {
                            Object.keys(pending).forEach(function (key) {
                                if (pending[key]) {
                                    pageData.settings[key] = pending[key];
                                }
                            });
                        }
                    } catch (e) {}
                    populateFieldOptions();
                    render();
                    notifyShell({ silent: true, skipReload: true });
                    applyPageLanguage();
                })
                .catch(function (error) {
                    toast(error.message);
                });
        }

        function render() {
            renderKpis();
            renderSettings();
            renderNotificationCards();
            renderDetail();
            renderCharts();
            renderLivePreview();
            applyPageLanguage();
            switchTab(state.activeTab || 'appearance');
            initIcons();
        }

        function renderNotificationCards() {
            var target = root.querySelector('[data-settings-notifications]');
            if (!target) {
                return;
            }

            var cards = pageData.notification_cards || [];
            var channels = cards.filter(function (card) {
                return String(card.type || '') === 'notification';
            });
            var alerts = cards.filter(function (card) {
                return String(card.type || '') === 'alert';
            });
            var settings = pageData.settings || {};
            var html = '';

            function cardHtml(card) {
                return '' +
                    '<article class="set-notification-card">' +
                        '<span class="set-notification-icon"><i data-lucide="' + esc(card.icon || 'bell') + '"></i></span>' +
                        '<div><strong>' + esc(card.title || card.key) + '</strong><span>' + esc(card.description || '') + '</span></div>' +
                        '<button class="set-toggle' + (bool(settings[card.key]) || bool(card.enabled) ? ' is-on' : '') + '" type="button" data-toggle="' + esc(card.key) + '" aria-pressed="' + (bool(settings[card.key]) || bool(card.enabled) ? 'true' : 'false') + '" aria-label="Toggle ' + esc(card.title || card.key) + '"></button>' +
                    '</article>';
            }

            if (channels.length) {
                html += '<div class="set-notification-group"><h4 class="set-notification-group-title">Notification Channels</h4><div class="set-notification-list">';
                channels.forEach(function (card) {
                    html += cardHtml(card);
                });
                html += '</div></div>';
            }

            if (alerts.length) {
                html += '<div class="set-notification-group"><h4 class="set-notification-group-title">Finance Alert Rules</h4><div class="set-notification-list">';
                alerts.forEach(function (card) {
                    html += cardHtml(card);
                });
                html += '</div></div>';
            }

            target.innerHTML = html || '<div class="set-empty">No notification settings found.</div>';
        }

        function renderKpis() {
            var rows = pageData.kpis || [];
            var target = root.querySelector('[data-settings-kpis]');

            target.innerHTML = rows.map(function (item) {
                return '' +
                    '<button class="set-kpi" type="button" data-settings-action="kpi-focus" data-key="' + esc(item.key) + '">' +
                        '<span class="set-kpi-icon ' + esc(item.color || 'purple') + '"><i data-lucide="' + esc(item.icon || 'circle') + '"></i></span>' +
                        '<span><small>' + esc(item.label) + '</small><strong>' + esc(item.value) + '</strong><span>' + esc(item.note || '') + '</span></span>' +
                    '</button>';
            }).join('') || '<div class="set-empty set-card">No settings KPI data.</div>';
        }

        function renderSettings() {
            populateFieldOptions();
        }

        function renderDetail() {
            var detail = pageData.detail || {};
            var box = root.querySelector('[data-settings-detail]');

            if (!detail.visible) {
                box.classList.remove('is-visible');
                box.innerHTML = '';
                return;
            }

            var columns = detail.columns || {};
            var keys = Object.keys(columns);
            var html = '';

            html += '<div class="set-detail-inner">';
            html += '<div class="set-panel-title"><div><strong>' + esc(detail.title || 'Details') + '</strong><span>Database rows behind the selected KPI.</span></div></div>';
            html += '<div class="set-table-wrap"><table class="set-table"><thead><tr>';

            keys.forEach(function (key) {
                html += '<th>' + esc(columns[key]) + '</th>';
            });

            html += '</tr></thead><tbody>';

            if (!detail.rows || !detail.rows.length) {
                html += '<tr><td colspan="' + keys.length + '"><div class="set-empty">No detail rows found.</div></td></tr>';
            } else {
                detail.rows.forEach(function (row) {
                    html += '<tr>';
                    keys.forEach(function (key) {
                        html += '<td>' + cell(key, row[key]) + '</td>';
                    });
                    html += '</tr>';
                });
            }

            html += '</tbody></table></div></div>';

            box.innerHTML = html;
            box.classList.add('is-visible');
        }

        function cell(key, value) {
            var check = String(key).toLowerCase();
            var text = String(value === null || value === undefined ? '' : value);
            var cls = '';

            if (check.indexOf('status') !== -1 || check.indexOf('severity') !== -1) {
                var normalized = text.toLowerCase();
                cls = normalized === 'active' || normalized === 'on' || normalized === 'low' ? 'green' : (/high|critical|off/.test(normalized) ? 'red' : 'orange');
                return '<span class="set-badge ' + cls + '">' + esc(text) + '</span>';
            }

            return esc(text);
        }

        function renderCharts() {
            var settings = pageData.settings || {};
            var last = pageData.last_saved_by && pageData.last_saved_by.created_at ? pageData.last_saved_by.created_at : (settings.updated_at || 'Not saved');

            barChart('[data-settings-notification-chart]', pageData.charts && pageData.charts.notification_mix ? pageData.charts.notification_mix : []);
            barChart('[data-settings-alert-chart]', pageData.charts && pageData.charts.alert_health ? pageData.charts.alert_health : []);

            root.querySelector('[data-settings-summary]').innerHTML =
                row('Theme', String(settings.appearance || 'light').toUpperCase()) +
                row('Accent', String(settings.accent_color || 'slate')) +
                row('Density', String(settings.ui_density || 'comfortable')) +
                row('Corners', String(settings.ui_radius || 'soft')) +
                row('Language', settings.language || 'English (India)') +
                row('Timezone', settings.timezone || 'Asia/Kolkata') +
                row('Currency', settings.currency || 'INR') +
                row('Financial Year', settings.financial_year_start || 'April') +
                row('Posting Mode', settings.posting_mode || 'Approval first') +
                row('Topbar Bell', bool(settings.all_notifications) && bool(settings.system_notifications) ? 'Enabled' : 'Disabled') +
                row('Last saved', last);
        }

        function barChart(selector, rows) {
            rows = rows || [];

            var target = root.querySelector(selector);
            var max = 1;

            rows.forEach(function (row) {
                max = Math.max(max, Number(row.value) || 0);
            });

            target.innerHTML = rows.map(function (row, index) {
                var width = Math.round(((Number(row.value) || 0) / max) * 100);
                var cls = index % 3 === 0 ? 'green' : (index % 3 === 1 ? 'orange' : '');

                return '' +
                    '<div class="set-chart-row">' +
                        '<span>' + esc(row.label) + '</span>' +
                        '<span class="set-bar-track"><i class="set-bar-fill ' + cls + '" style="width:' + width + '%"></i></span>' +
                        '<strong>' + esc(row.value) + '</strong>' +
                    '</div>';
            }).join('') || '<div class="set-empty">No chart data.</div>';
        }

        function row(label, value) {
            return '<div class="set-mini-row"><span>' + esc(label) + '</span><strong>' + esc(value) + '</strong></div>';
        }

        function collect() {
            var settings = pageData.settings || {};
            var activeAppearance = root.querySelector('[data-appearance].is-active');
            var activeAccent = root.querySelector('[data-accent].is-active');
            var activeDensity = root.querySelector('[data-density].is-active');
            var activeRadius = root.querySelector('[data-radius].is-active');
            var activeMotion = root.querySelector('[data-motion].is-active');
            var activeHeader = root.querySelector('[data-header].is-active');
            var activeContrast = root.querySelector('[data-contrast].is-active');
            var appearanceValue = activeAppearance ? activeAppearance.getAttribute('data-appearance') : (settings.appearance || getShellAppearance());
            if (appearanceValue !== 'dark' && appearanceValue !== 'system') {
                appearanceValue = 'light';
            }
            var payload = {
                company_id: pageData.company_id || settings.company_id || 0,
                appearance: appearanceValue,
                accent_color: activeAccent ? activeAccent.getAttribute('data-accent') : (settings.accent_color || 'slate'),
                ui_density: activeDensity ? activeDensity.getAttribute('data-density') : (settings.ui_density || 'comfortable'),
                ui_radius: activeRadius ? activeRadius.getAttribute('data-radius') : (settings.ui_radius || 'soft'),
                ui_motion: activeMotion ? activeMotion.getAttribute('data-motion') : (settings.ui_motion || 'full'),
                ui_header: activeHeader ? activeHeader.getAttribute('data-header') : (settings.ui_header || 'solid'),
                ui_contrast: activeContrast ? activeContrast.getAttribute('data-contrast') : (settings.ui_contrast || 'standard')
            };

            root.querySelectorAll('[data-setting-field]').forEach(function (field) {
                payload[field.getAttribute('data-setting-field')] = field.value;
            });

            root.querySelectorAll('[data-toggle]').forEach(function (toggle) {
                payload[toggle.getAttribute('data-toggle')] = toggle.classList.contains('is-on') ? 1 : 0;
            });

            payload.business = collectBusiness();
            return payload;
        }

        function collectBusiness() {
            var biz = ((pageData.settings || {}).business) || {};
            root.querySelectorAll('[data-biz]').forEach(function (el) {
                setBizPath(biz, el.getAttribute('data-biz'), el.checked ? 1 : 0);
            });
            root.querySelectorAll('[data-biz-text]').forEach(function (el) {
                setBizPath(biz, el.getAttribute('data-biz-text'), el.value);
            });
            var radio = root.querySelector('[data-biz-radio]:checked');
            if (radio) {
                setBizPath(biz, radio.getAttribute('data-biz-radio'), radio.value);
            }
            var channelBtn = root.querySelector('.msg-channel-btn.is-active');
            if (channelBtn) {
                setBizPath(biz, 'message.channel', channelBtn.getAttribute('data-msg-channel'));
            }
            return biz;
        }

        function setBizPath(obj, path, value) {
            var parts = String(path || '').split('.');
            if (parts.length < 2) { return; }
            if (!obj[parts[0]] || typeof obj[parts[0]] !== 'object') { obj[parts[0]] = {}; }
            obj[parts[0]][parts[1]] = value;
        }

        function getBizPath(biz, path, fallback) {
            var parts = String(path || '').split('.');
            if (parts.length < 2 || !biz[parts[0]]) { return fallback; }
            var value = biz[parts[0]][parts[1]];
            return value === undefined || value === null ? fallback : value;
        }

        function syncBusinessFields() {
            var biz = ((pageData.settings || {}).business) || {};
            root.querySelectorAll('[data-biz]').forEach(function (el) {
                var value = getBizPath(biz, el.getAttribute('data-biz'), 0);
                el.checked = value === 1 || value === true || value === '1';
            });
            root.querySelectorAll('[data-biz-text]').forEach(function (el) {
                var value = getBizPath(biz, el.getAttribute('data-biz-text'), '');
                el.value = value === undefined || value === null ? '' : String(value);
            });
            root.querySelectorAll('[data-biz-radio]').forEach(function (el) {
                el.checked = String(getBizPath(biz, el.getAttribute('data-biz-radio'), 'full')) === el.value;
            });
            var channel = String(getBizPath(biz, 'message.channel', 'app'));
            root.querySelectorAll('.msg-channel-btn').forEach(function (btn) {
                btn.classList.toggle('is-active', btn.getAttribute('data-msg-channel') === channel);
            });
            refreshMessagePreview();
        }

        function refreshMessagePreview() {
            var box = root.querySelector('[data-msg-preview-body]');
            if (!box) { return; }
            var body = (printEl('msgBody') && printEl('msgBody').value) || '';
            var footer = (printEl('msgFooter') && printEl('msgFooter').value) || '';
            var includeBalance = !!(root.querySelector('[data-biz="message.include_balance"]') && root.querySelector('[data-biz="message.include_balance"]').checked);
            var rendered = body
                .replace(/\{amount\}/g, '792')
                .replace(/\{received\}/g, '300')
                .replace(/\{balance\}/g, '492')
                .replace(/\{total_balance\}/g, includeBalance ? '800' : '492');
            if (footer) { rendered += '\n' + footer; }
            box.textContent = rendered;
        }

        function applySavedSettings(payload, message) {
            mergePagePayload(payload || {});
            populateFieldOptions();
            render();

            var refreshPromise = Promise.resolve();

            if (window.financeShellRefreshSettings) {
                refreshPromise = window.financeShellRefreshSettings();
            }

            return refreshPromise.then(function () {
                notifyShell({ silent: false, skipReload: false });
                applyPageLanguage();
                toast(message || 'Settings saved and applied across finance modules.');
            });
        }

        function save() {
            var payload = collect();
            pageData.settings = payload;

            req(apiBase + '/save', {
                method: 'POST',
                body: JSON.stringify(payload)
            })
                .then(function (response) {
                    return applySavedSettings(response.data || {}, 'Settings saved and applied across finance modules.');
                })
                .catch(function (error) {
                    toast(error.message);
                });
        }

        function reset() {
            if (!confirm('Reset website settings to database defaults?')) {
                return;
            }

            req(apiBase + '/reset', {
                method: 'POST',
                body: JSON.stringify({ company_id: pageData.company_id || 0 })
            })
                .then(function (response) {
                    state.detail_key = '';
                    return applySavedSettings(response.data || {}, 'Settings reset and applied.');
                })
                .catch(function (error) {
                    toast(error.message);
                });
        }

        function toast(message) {
            var element = root.querySelector('[data-settings-toast]');
            element.textContent = message;
            element.classList.add('is-visible');

            clearTimeout(toast.timer);
            toast.timer = setTimeout(function () {
                element.classList.remove('is-visible');
            }, 2500);
        }

        function syncMasterNotificationToggle(changedToggle) {
            var key = changedToggle.getAttribute('data-toggle');

            if (key === 'all_notifications') {
                var on = changedToggle.classList.contains('is-on');

                notificationChannelKeys.forEach(function (childKey) {
                    var button = root.querySelector('[data-toggle="' + childKey + '"]');
                    if (button) {
                        button.classList.toggle('is-on', on);
                        button.setAttribute('aria-pressed', on ? 'true' : 'false');
                    }
                });

                return;
            }

            var selector = notificationChannelKeys.map(function (childKey) {
                return '[data-toggle="' + childKey + '"]';
            }).join(',');

            var allChildrenOn = Array.prototype.every.call(
                root.querySelectorAll(selector),
                function (button) {
                    return button.classList.contains('is-on');
                }
            );

            var master = root.querySelector('[data-toggle="all_notifications"]');
            if (master) {
                master.classList.toggle('is-on', allChildrenOn);
                master.setAttribute('aria-pressed', allChildrenOn ? 'true' : 'false');
            }
        }

        root.addEventListener('click', function (event) {
            var tabButton = event.target.closest('[data-set-tab]');
            if (tabButton && root.contains(tabButton)) {
                event.preventDefault();
                switchTab(tabButton.getAttribute('data-set-tab'));
                return;
            }

            var appearanceButton = event.target.closest('[data-appearance]');
            var accentButton = event.target.closest('[data-accent]');
            var densityButton = event.target.closest('[data-density]');
            var radiusButton = event.target.closest('[data-radius]');
            var motionButton = event.target.closest('[data-motion]');
            var headerButton = event.target.closest('[data-header]');
            var contrastButton = event.target.closest('[data-contrast]');
            var toggleButton = event.target.closest('[data-toggle]');
            var actionButton = event.target.closest('[data-settings-action]');

            if (appearanceButton && root.contains(appearanceButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.appearance = appearanceButton.getAttribute('data-appearance') || 'light';
                if (window.financeShellApplyTheme) {
                    window.financeShellApplyTheme(pageData.settings.appearance);
                }
                renderSettings();
                applyLiveSettings('appearance', { skipReload: true });
                return;
            }

            if (accentButton && root.contains(accentButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.accent_color = accentButton.getAttribute('data-accent') || 'slate';
                renderSettings();
                if (window.financeShellApplySettings) {
                    window.financeShellApplySettings(pageData.settings, { silent: false, skipReload: true });
                }
                applyLiveSettings('accent_color', { skipReload: true });
                return;
            }
            if (densityButton && root.contains(densityButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.ui_density = densityButton.getAttribute('data-density') || 'comfortable';
                renderSettings();
                applyLiveSettings('ui_density', { skipReload: true });
                return;
            }
            if (radiusButton && root.contains(radiusButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.ui_radius = radiusButton.getAttribute('data-radius') || 'soft';
                renderSettings();
                applyLiveSettings('ui_radius', { skipReload: true });
                return;
            }
            if (motionButton && root.contains(motionButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.ui_motion = motionButton.getAttribute('data-motion') || 'full';
                renderSettings();
                applyLiveSettings('ui_motion', { skipReload: true });
                return;
            }
            if (headerButton && root.contains(headerButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.ui_header = headerButton.getAttribute('data-header') || 'solid';
                renderSettings();
                applyLiveSettings('ui_header', { skipReload: true });
                return;
            }
            if (contrastButton && root.contains(contrastButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.ui_contrast = contrastButton.getAttribute('data-contrast') || 'standard';
                renderSettings();
                applyLiveSettings('ui_contrast', { skipReload: true });
                return;
            }

            if (toggleButton && root.contains(toggleButton)) {
                toggleButton.classList.toggle('is-on');
                toggleButton.setAttribute('aria-pressed', toggleButton.classList.contains('is-on') ? 'true' : 'false');

                syncMasterNotificationToggle(toggleButton);
                applyLiveSettings(toggleButton.getAttribute('data-toggle'), { skipReload: true });
                return;
            }

            if (!actionButton || !root.contains(actionButton)) {
                return;
            }

            var action = actionButton.getAttribute('data-settings-action');

            if (action === 'reset') {
                reset();
            }

            if (action === 'kpi-focus') {
                state.detail_key = actionButton.getAttribute('data-key') || '';
                switchTab('saved-summary');

                req(apiBase + '/data?period=all&detail_key=' + encodeURIComponent(state.detail_key))
                    .then(function (json) {
                        pageData = json.data || pageData;
                        applyShellAppearanceToSettings();
                        render();
                        notifyShell({ silent: true, skipReload: true });
                    })
                    .catch(function (error) {
                        toast(error.message);
                    });
            }
        });

        root.addEventListener('change', function (event) {
            if (event.target && event.target.hasAttribute('data-setting-field')) {
                var fieldKey = event.target.getAttribute('data-setting-field');
                applyLiveSettings(fieldKey, { skipReload: fieldKey !== 'language' });

                if (fieldKey === 'language') {
                    applyPageLanguage();
                }
            }
            if (event.target && (event.target.hasAttribute('data-biz') || event.target.hasAttribute('data-biz-text') || event.target.hasAttribute('data-biz-radio'))) {
                refreshMessagePreview();
                applyLiveSettings('business', { skipReload: true });
            }
        });
        root.addEventListener('input', function (event) {
            if (event.target && event.target.hasAttribute('data-biz-text')) {
                refreshMessagePreview();
                applyLiveSettings('business', { skipReload: true, delay: 450 });
            }
        });
        root.querySelectorAll('.msg-channel-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                root.querySelectorAll('.msg-channel-btn').forEach(function (other) {
                    other.classList.toggle('is-active', other === btn);
                });
                applyLiveSettings('business', { skipReload: true });
            });
        });

        window.addEventListener('finance:theme-changed', function (event) {
            var detail = event.detail || {};
            pageData.settings = pageData.settings || {};
            pageData.settings.appearance = detail.appearance === 'dark' || detail.theme === 'dark' ? 'dark' : 'light';
            renderSettings();
            renderCharts();
        });

        window.addEventListener('finance:notifications-changed', function () {
            renderCharts();
        });

        try {
            var view = String(new URLSearchParams(window.location.search).get('view') || '');
            var settingsViews = {
                appearance: 'appearance',
                'finance-settings': 'finance-settings',
                templates: 'templates',
                transaction: 'transaction',
                'txn-message': 'txn-message',
                party: 'party',
                item: 'item',
                notifications: 'notifications',
                'saved-summary': 'saved-summary'
            };
            if (settingsViews[view]) {
                state.activeTab = settingsViews[view];
            }
        } catch (e) {}
        load();
        var saveTpl = root.querySelector('[data-tpl-save]');
        if (saveTpl) {
            saveTpl.addEventListener('click', function () {
                savePrintTheme(false);
            });
        }
    }());
    </script>
</section>

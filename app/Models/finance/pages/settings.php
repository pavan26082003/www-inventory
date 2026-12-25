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
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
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
            <button class="set-tab-pill" type="button" data-set-tab="notifications"><i data-lucide="bell"></i><span data-i18n="ui.Notifications">Notifications</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="saved-summary"><i data-lucide="database"></i><span data-i18n="ui.Saved Summary">Saved Summary</span></button>
        </nav>

        <div class="set-tab-panels">
                <section class="set-card set-panel set-tab-panel is-active" data-set-panel="appearance" id="set-appearance-section">
                    <div class="set-panel-title">
                        <div>
                            <strong data-i18n="ui.Appearance">Appearance</strong>
                            <span data-i18n="ui.Light and dark modes stay synced with the topbar theme control.">Light and dark modes stay synced with the topbar theme control.</span>
                        </div>
                        <span class="set-live-pill"><i></i>Shell sync</span>
                    </div>

                    <div class="set-shell-bridge"><i></i><span data-i18n="ui.Changes here apply instantly to the finance topbar, theme toggle, notification bell, and all finance modules.">Changes here apply instantly to the finance topbar, theme toggle, notification bell, and all finance modules.</span></div>

                    <div class="set-appearance">
                        <button class="set-appearance-btn" type="button" data-appearance="light">
                            <span class="set-appearance-icon"><i data-lucide="sun"></i></span>
                            <span><span data-i18n="ui.Light">Light</span><small data-i18n="ui.Clean professional workspace">Clean professional workspace</small></span>
                        </button>
                        <button class="set-appearance-btn" type="button" data-appearance="dark">
                            <span class="set-appearance-icon"><i data-lucide="moon"></i></span>
                            <span><span data-i18n="ui.Dark">Dark</span><small data-i18n="ui.Low-light finance workspace">Low-light finance workspace</small></span>
                        </button>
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

            root.querySelectorAll('[data-appearance]').forEach(function (button) {
                button.classList.toggle('is-active', String(settings.appearance || 'light') === button.getAttribute('data-appearance'));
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
                    toast('Could not save: ' + error.message);
                    load();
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
        }

        function load() {
            req(apiBase + '/data?period=all')
                .then(function (json) {
                    pageData = json.data || {};
                    pageData.settings = pageData.settings || {};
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
            var payload = {
                company_id: pageData.company_id || settings.company_id || 0,
                appearance: activeAppearance
                    ? (activeAppearance.getAttribute('data-appearance') === 'dark' ? 'dark' : 'light')
                    : (settings.appearance || getShellAppearance())
            };

            root.querySelectorAll('[data-setting-field]').forEach(function (field) {
                payload[field.getAttribute('data-setting-field')] = field.value;
            });

            root.querySelectorAll('[data-toggle]').forEach(function (toggle) {
                payload[toggle.getAttribute('data-toggle')] = toggle.classList.contains('is-on') ? 1 : 0;
            });

            return payload;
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
            var toggleButton = event.target.closest('[data-toggle]');
            var actionButton = event.target.closest('[data-settings-action]');

            if (appearanceButton && root.contains(appearanceButton)) {
                pageData.settings = pageData.settings || {};
                pageData.settings.appearance = appearanceButton.getAttribute('data-appearance') === 'dark' ? 'dark' : 'light';

                if (window.financeShellApplyTheme) {
                    window.financeShellApplyTheme(pageData.settings.appearance);
                }

                renderSettings();
                applyLiveSettings('appearance', { skipReload: true });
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

        load();
    }());
    </script>
</section>

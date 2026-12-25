<?php
/**
 * Settings → Documents & Policies (admin register).
 * PHP 7.4. Included from settings.php when $canUpdateCompany.
 */

$docsApiBase = site_url('hrms/admin/settings/documents');
$branchesDataUrl = site_url('hrms/admin/settings/branches/data');
$departmentsDataUrl = site_url('hrms/admin/departments-data');
$docCategories = \App\Models\HRMS\CompanyDocuments\CompanyDocumentModel::categories();
?>
<div class="hs-docs" data-hs-docs
    data-api-base="<?= hrms_settings_e($docsApiBase) ?>"
    data-branches-url="<?= hrms_settings_e($branchesDataUrl) ?>"
    data-departments-url="<?= hrms_settings_e($departmentsDataUrl) ?>">

    <style>
        .hs-docs { min-width: 0; }
        .hs-docs-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px; }
        .hs-docs-filters { display: flex; flex-wrap: wrap; gap: 8px; flex: 1 1 auto; min-width: 0; }
        .hs-docs-search-wrap { position: relative; flex: 1 1 200px; min-width: 160px; max-width: 320px; }
        .hs-docs-search-wrap svg { position: absolute; left: 10px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--hs-muted); pointer-events: none; }
        .hs-docs-search-wrap .hs-control { padding-left: 34px; width: 100%; }
        .hs-docs-filters .hs-select { min-width: 140px; max-width: 200px; }
        .hs-docs-strip { margin-bottom: 16px; }
        .hs-docs-table-wrap { border: 1px solid var(--hs-border); border-radius: var(--hs-radius); background: var(--hs-surface); overflow: auto; max-height: min(62vh, 640px); }
        .hs-docs-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .hs-docs-table th, .hs-docs-table td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--hs-border-soft, var(--hs-border)); vertical-align: middle; white-space: nowrap; }
        .hs-docs-table th { position: sticky; top: 0; z-index: 2; background: var(--hs-surface2); font-size: 11px; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; color: var(--hs-muted); }
        .hs-docs-table td.hs-docs-name { white-space: normal; min-width: 160px; max-width: 280px; font-weight: 600; }
        .hs-docs-table tr:last-child td { border-bottom: 0; }
        .hs-docs-empty { padding: 28px 16px; text-align: center; color: var(--hs-muted); font-size: 13px; }
        .hs-docs-empty svg { width: 22px; height: 22px; margin-bottom: 8px; color: var(--hs-muted-2, var(--hs-muted)); }
        .hs-doc-chip { display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 5px; font-size: 11px; font-weight: 600; line-height: 1.2; border: 1px solid var(--hs-border); background: var(--hs-surface2); color: var(--hs-text); }
        .hs-doc-chip.is-draft { border-color: var(--hs-warning); background: var(--hs-warning-s); color: var(--hs-warning); }
        .hs-doc-chip.is-published { border-color: var(--hs-success); background: var(--hs-success-s); color: var(--hs-success); }
        .hs-doc-chip.is-archived { color: var(--hs-muted); }
        .hs-doc-chip.is-yes { border-color: var(--hs-info); background: var(--hs-info-s); color: var(--hs-info); }
        .hs-docs-actions { position: relative; }
        .hs-docs-menu-btn { min-height: 32px; padding: 0 10px; }
        .hs-docs-menu { position: absolute; right: 0; top: calc(100% + 4px); z-index: 20; min-width: 196px; padding: 6px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface); box-shadow: var(--hs-shadow); display: none; }
        .hs-docs-menu.is-open { display: block; }
        .hs-docs-menu button { display: flex; align-items: center; gap: 8px; width: 100%; margin: 0; padding: 8px 10px; border: 0; border-radius: 5px; background: transparent; color: var(--hs-text); font: inherit; font-size: 13px; font-weight: 550; text-align: left; cursor: pointer; }
        .hs-docs-menu button:hover { background: var(--hs-surface2); }
        .hs-docs-menu button.is-danger { color: var(--hs-danger); }
        .hs-docs-menu button:disabled { opacity: .45; cursor: not-allowed; }
        .hs-docs-menu button svg { width: 15px; height: 15px; flex-shrink: 0; }
        .hs-docs-modal-layer { position: fixed; inset: 0; z-index: 10060; display: none; align-items: center; justify-content: center; padding: 20px 14px; background: color-mix(in srgb, var(--hs-text) 46%, transparent); }
        .hs-docs-modal-layer.is-open { display: flex; }
        .hs-docs-modal-layer.is-drawer { align-items: stretch; justify-content: flex-end; padding: 0; background: color-mix(in srgb, var(--hs-text) 34%, transparent); }
        .hs-docs-dialog { display: flex; flex-direction: column; width: min(760px, 100%); max-height: min(92vh, 820px); overflow: hidden; background: var(--hs-surface); border: 1px solid var(--hs-border); border-radius: 8px; box-shadow: var(--hs-shadow); }
        .hs-docs-dialog.is-wide { width: min(960px, 100%); }
        .hs-docs-dialog-head, .hs-docs-dialog-foot { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex: 0 0 auto; padding: 14px 18px; }
        .hs-docs-dialog-foot { align-items: center; justify-content: flex-end; border-top: 1px solid var(--hs-border); }
        .hs-docs-dialog-head h3 { margin: 0; font-size: 17px; font-weight: 600; }
        .hs-docs-dialog-head p { margin: 4px 0 0; font-size: 13px; color: var(--hs-muted); }
        .hs-docs-dialog-body { flex: 1 1 auto; min-height: 0; overflow: auto; padding: 0 18px 16px; }

        /* Right drawer — matches Employee Setup Upload Document */
        .hs-docs-drawer {
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
            width: min(540px, 100vw);
            height: 100%;
            max-height: 100vh;
            margin: 0;
            border: 0;
            border-left: 1px solid var(--hs-border);
            border-radius: 0;
            background: var(--hs-surface);
            box-shadow: var(--hs-shadow);
            overflow: hidden;
        }
        .hs-docs-drawer-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 13px 15px;
            border-bottom: 1px solid var(--hs-border);
        }
        .hs-docs-drawer-head h3 {
            margin: 0;
            color: var(--hs-text);
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
        }
        .hs-docs-drawer-head p {
            margin: 3px 0 0;
            color: var(--hs-muted);
            font-size: 11px;
            line-height: 1.45;
        }
        .hs-docs-drawer-close {
            flex: 0 0 auto;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--hs-border);
            border-radius: 6px;
            background: var(--hs-surface);
            color: var(--hs-text);
            cursor: pointer;
        }
        .hs-docs-drawer-close:hover { background: var(--hs-surface2); }
        .hs-docs-drawer-close svg { width: 16px; height: 16px; }
        .hs-docs-drawer-form {
            min-height: 0;
            overflow: hidden;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
        }
        .hs-docs-drawer-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 15px;
            display: grid;
            align-content: start;
            gap: 12px;
        }
        .hs-docs-drawer-foot {
            padding: 12px 15px;
            border-top: 1px solid var(--hs-border);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            background: var(--hs-surface);
        }
        .hs-docs-drawer-foot .hs-btn {
            transform: none;
        }
        .hs-docs-drawer-foot .hs-btn:hover:not(:disabled) {
            transform: none;
        }
        .hs-docs-drawer-foot .hs-btn:not(.hs-btn-primary) {
            border-color: transparent;
            background: transparent;
            color: var(--hs-muted);
        }
        .hs-docs-drawer-foot .hs-btn:not(.hs-btn-primary):hover {
            border-color: transparent;
            background: var(--hs-surface2);
            color: var(--hs-text);
        }
        .hs-docs-drawer-foot .hs-btn-primary {
            min-width: 96px;
            justify-content: center;
        }
        .hs-docs-section-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: var(--hs-text);
        }
        .hs-docs-section-icon {
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: color-mix(in srgb, var(--hs-primary) 14%, transparent);
            color: var(--hs-primary);
            flex: 0 0 auto;
        }
        .hs-docs-section-icon svg { width: 13px; height: 13px; }
        .hs-docs-form-panel {
            border: 1px solid var(--hs-border);
            border-radius: 8px;
            padding: 16px;
            background: var(--hs-surface);
        }
        .hs-docs-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .hs-docs-grid .hs-field-full { grid-column: 1 / -1; }
        .hs-docs-drawer .hs-field {
            min-width: 0;
            display: grid;
            gap: 5px;
            margin: 0;
        }
        .hs-docs-drawer .hs-label {
            display: block;
            margin: 0;
            color: var(--hs-text);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
        }
        .hs-docs-drawer .hs-req { color: var(--hs-danger); font-weight: 600; }
        .hs-docs-drawer .hs-inline-note {
            color: var(--hs-muted);
            font-size: 11px;
            font-weight: 500;
        }
        .hs-docs-drawer .hs-control,
        .hs-docs-drawer .hs-select,
        .hs-docs-drawer textarea.hs-control {
            width: 100%;
            min-height: 39px;
            height: auto;
            padding: 8px 11px;
            border: 1px solid var(--hs-border);
            border-radius: 6px;
            background: var(--hs-surface);
            color: var(--hs-text);
            font: inherit;
            font-size: 12.5px;
            box-shadow: none;
        }
        .hs-docs-drawer textarea.hs-control {
            min-height: 72px;
            resize: vertical;
            line-height: 1.45;
        }
        .hs-docs-drawer .hs-control:focus,
        .hs-docs-drawer .hs-select:focus,
        .hs-docs-drawer textarea.hs-control:focus {
            outline: none;
            border-color: var(--hs-primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--hs-primary) 18%, transparent);
        }
        .hs-docs-drawer .hs-file-row {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 39px;
        }
        .hs-docs-drawer input[type="file"].hs-control {
            padding: 7px 10px;
            font-size: 12px;
        }
        .hs-docs-drawer .hs-ack-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            font-size: 12.5px;
            font-weight: 550;
            color: var(--hs-text);
            cursor: pointer;
        }
        .hs-docs-form-note {
            margin: 0;
            padding: 9px 10px;
            border: 1px solid var(--hs-border);
            border-radius: 6px;
            background: var(--hs-surface2);
            color: var(--hs-muted);
            font-size: 11px;
            line-height: 1.45;
        }
        .hs-docs-inline-note { margin: 0 0 12px; padding: 10px 12px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface2); font-size: 13px; color: var(--hs-muted); line-height: 1.45; }
        .hs-docs-form-error { margin: 0; padding: 8px 10px; border: 1px solid var(--hs-danger); border-radius: 6px; background: var(--hs-danger-s); color: var(--hs-danger); font-size: 12.5px; }
        .hs-docs-form-error:empty { display: none; }
        .hs-docs-confirm { margin-top: 12px; padding: 12px; border: 1px solid var(--hs-warning); border-radius: 6px; background: var(--hs-warning-s); }
        .hs-docs-confirm p { margin: 0 0 10px; font-size: 13px; color: var(--hs-text); line-height: 1.45; }
        .hs-docs-confirm-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .hs-docs-preview-frame { width: 100%; min-height: 420px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface2); }
        .hs-docs-meta-list { display: grid; gap: 8px; margin: 0 0 14px; padding: 0; list-style: none; font-size: 13px; }
        .hs-docs-meta-list li { display: flex; gap: 8px; justify-content: space-between; border-bottom: 1px dashed var(--hs-border-soft, var(--hs-border)); padding-bottom: 6px; }
        .hs-docs-meta-list strong { color: var(--hs-muted); font-weight: 600; }
        .hs-docs-vis-extra[hidden] { display: none; }
        body.hs-docs-lock { overflow: hidden; }
        @media (max-width: 720px) {
            .hs-docs-grid { grid-template-columns: 1fr; }
            .hs-docs-filters .hs-select { flex: 1 1 100%; max-width: none; }
            .hs-docs-drawer { width: 100vw; }
        }
        /* Document register: one contained scrolling surface, no blank status strip. */
        .hs-docs [hidden] { display: none !important; }
        .hs-docs .hs-card-head { padding: 16px 18px; background: var(--hs-surface); }
        .hs-docs .hs-card-head h2 { font-weight: 600; }
        .hs-docs .hs-btn, .hs-docs .hs-control, .hs-docs .hs-select { border-radius: 6px; }
        .hs-docs .hs-card, .hs-docs-table-wrap { border-radius: 8px; }
        .hs-docs .hs-card-body { padding: 16px 18px; }
        .hs-docs-strip { margin-bottom: 12px; }
        .hs-docs-toolbar { margin-bottom: 12px; }
        .hs-docs-search-wrap { max-width: 380px; }
        .hs-docs-table th, .hs-docs-table td { padding: 11px 10px; }
        .hs-docs-table[data-hs-docs-table] td:nth-child(2) { white-space: normal; min-width: 130px; }
        .hs-docs-table[data-hs-docs-table] th:last-child, .hs-docs-table[data-hs-docs-table] td:last-child { text-align: center; }
        .hs-docs-menu-btn { width: 34px; height: 34px; min-height: 34px; padding: 0; justify-content: center; }
        .hs-docs-menu-btn[aria-expanded="true"] { color: var(--hs-primary); background: var(--hs-primary-s); border-color: var(--hs-primary); }
        .hs-docs-menu.hs-docs-menu-portal { position: fixed; z-index: 10055; right: auto; top: auto; width: 218px; min-width: 0; max-width: calc(100vw - 16px); overflow: auto; box-sizing: border-box; box-shadow: var(--hs-shadow-hover, var(--hs-shadow)); font-family: inherit; }
        .hs-docs-menu button:focus-visible { outline: 2px solid var(--hs-primary); outline-offset: -2px; background: var(--hs-surface2); }
        .hs-docs-menu button.is-danger { margin-top: 4px; border-top: 1px solid var(--hs-border); }
        /* Right-side drawer (add / edit / new version / preview / history / acknowledgments). */
        .hs-docs-modal-layer.is-drawer, .hs-docs-modal-layer.is-side { align-items: stretch; justify-content: flex-end; padding: 0; background: color-mix(in srgb, var(--hs-text) 38%, transparent); }
        .hs-docs-drawer, .hs-docs-modal-layer.is-side .hs-docs-dialog { width: min(580px, 100vw); height: 100%; max-height: 100vh; max-height: 100dvh; border: 0; border-left: 1px solid var(--hs-border); border-radius: 0; animation: hs-docs-slide .22s ease-out both; }
        .hs-docs-modal-layer.is-side .hs-docs-dialog, .hs-docs-modal-layer.is-side .hs-docs-dialog.is-wide { width: min(780px, 100vw); }
        @keyframes hs-docs-slide { from { transform: translateX(28px); opacity: .4; } to { transform: none; opacity: 1; } }
        @media (prefers-reduced-motion: reduce) { .hs-docs-drawer, .hs-docs-modal-layer.is-side .hs-docs-dialog { animation: none; } }
        .hs-docs-drawer-head, .hs-docs-drawer-foot { padding: 14px 18px; }
        .hs-docs-drawer-head h3 { font-size: 19px; }
        .hs-docs-drawer-body { padding: 16px 18px; }
        .hs-docs-form-panel { border: 0; padding: 0; }
        .hs-docs-section-icon { border-radius: 6px; }
        .hs-docs-drawer textarea.hs-control { min-height: 58px; }
        .hs-docs-drawer .hs-control[type="file"] { padding: 6px; }
        .hs-docs-drawer input[type="file"]::file-selector-button { padding: 7px 10px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface2); color: var(--hs-text); font: inherit; cursor: pointer; margin-right: 10px; }
        .hs-docs-upload-hint { color: var(--hs-muted); font-size: 12px; overflow-wrap: anywhere; }
        .hs-docs-dialog-head { border-bottom: 1px solid var(--hs-border); }
        .hs-docs-dialog-body { padding-top: 14px; }
        .hs-docs-dialog-head h3 { text-transform: none; letter-spacing: 0; font-weight: 600; }
        .hs-docs-modal-layer.is-side .hs-docs-dialog-head h3 { font-size: 19px; }
        .hs-docs-modal-layer.is-side .hs-docs-dialog-head, .hs-docs-modal-layer.is-side .hs-docs-dialog-foot { padding: 14px 18px; }
        .hs-docs-modal-layer.is-side .hs-docs-dialog-body { padding: 16px 18px; }
        .hs-docs-modal-layer.is-side .hs-docs-preview-frame { height: calc(100dvh - 330px); min-height: 240px; }
        .hs-docs-modal-layer.is-side .hs-docs-table-wrap { max-height: none !important; }
        .hs-docs-preview-frame { display: block; height: min(55vh, 560px); min-height: 200px; }

        /* Attendance-settings-v2 / inventory language: hero header, icon-tile KPIs, careers-style register. */
        .hs-docs .hs-card-head h2 { font-size: 19px; font-weight: 600; letter-spacing: 0; }
        .hs-docs .hs-card-head h2 svg { width: 34px; height: 34px; padding: 8px; border-radius: 8px; background: color-mix(in srgb, var(--hs-primary) 14%, transparent); color: var(--hs-primary); vertical-align: middle; margin-right: 8px; }
        .hs-docs .hs-strip-card { border-radius: 8px; }
        .hs-docs .hs-strip-icon { border-radius: 8px; }
        .hs-docs-table-wrap { max-height: min(68vh, 720px); }
        .hs-docs-table th { padding: 11px 14px; font-size: 10.5px; letter-spacing: .06em; background: var(--hs-surface2); border-bottom: 1px solid var(--hs-border); }
        .hs-docs-table td { padding: 0 14px; height: 68px; font-size: 13px; }
        .hs-docs-table tbody tr:hover td { background: color-mix(in srgb, var(--hs-primary) 4%, var(--hs-surface)); }
        .hs-docs-table td.hs-docs-name { padding: 0 14px; min-width: 240px; max-width: 340px; }
        .hs-docs-doc { display: flex; align-items: center; gap: 11px; min-width: 0; }
        .hs-docs-glyph { flex: 0 0 auto; width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: color-mix(in srgb, var(--hs-primary) 14%, transparent); color: var(--hs-primary); }
        .hs-docs-glyph svg { width: 17px; height: 17px; }
        .hs-docs-cell { display: grid; gap: 2px; min-width: 0; }
        .hs-docs-cell strong { font-size: 13px; font-weight: 600; color: var(--hs-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .hs-docs-cell span { font-size: 11.5px; color: var(--hs-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .hs-docs-table[data-hs-docs-table] td:nth-child(2) { white-space: nowrap; min-width: 0; }
        .hs-docs-table[data-hs-docs-table] td:last-child, .hs-docs-table[data-hs-docs-table] th:last-child { text-align: right; width: 1%; }
        .hs-docs-menu-btn { border-radius: 6px; }
        .hs-docs-menu button.is-danger:hover { background: var(--hs-danger-s); }
        .hs-docs-confirm.is-danger { border-color: var(--hs-danger); background: var(--hs-danger-s); }
        .hs-btn.hs-docs-btn-danger { background: var(--hs-danger); border-color: var(--hs-danger); color: var(--hs-on-primary); }
        .hs-btn.hs-docs-btn-danger:hover:not(:disabled) { background: var(--hs-danger); border-color: var(--hs-danger); filter: brightness(.92); }
        .hs-docs-drawer-form[aria-busy="true"] .hs-btn-primary { cursor: wait; }
        @media (max-width: 720px) {
            .hs-docs .hs-card-head, .hs-docs .hs-card-body { padding: 12px; }
            .hs-docs-drawer { width: 100%; }
            .hs-docs-drawer-head, .hs-docs-drawer-body, .hs-docs-drawer-foot { padding: 12px; }
            .hs-docs-search-wrap { max-width: none; }
        }
    </style>

    <div class="hs-card">
        <div class="hs-card-head">
            <div>
                <h2><i data-lucide="file-text"></i> Company Documents &amp; Policies</h2>
                <p>Publish company policies, handbooks, and guidelines. Control visibility, acknowledgments, and version history.</p>
            </div>
            <div class="hs-actions">
                <button type="button" class="hs-btn hs-btn-primary" data-hs-docs-add>
                    <i data-lucide="plus"></i> Add Document
                </button>
            </div>
        </div>
        <div class="hs-card-body">
            <div class="hs-strip hs-docs-strip" data-hs-docs-summary aria-live="polite">
                <div class="hs-strip-card">
                    <div class="hs-strip-icon"><i data-lucide="check-circle-2"></i></div>
                    <div>
                        <div class="hs-strip-label">Published</div>
                        <div class="hs-strip-value" data-hs-docs-kpi="published">—</div>
                    </div>
                </div>
                <div class="hs-strip-card">
                    <div class="hs-strip-icon"><i data-lucide="file-pen"></i></div>
                    <div>
                        <div class="hs-strip-label">Draft</div>
                        <div class="hs-strip-value" data-hs-docs-kpi="draft">—</div>
                    </div>
                </div>
                <div class="hs-strip-card">
                    <div class="hs-strip-icon"><i data-lucide="clipboard-check"></i></div>
                    <div>
                        <div class="hs-strip-label">Pending Acknowledgments</div>
                        <div class="hs-strip-value" data-hs-docs-kpi="pending_acks">—</div>
                    </div>
                </div>
            </div>

            <div class="hs-docs-toolbar">
                <div class="hs-docs-filters">
                    <div class="hs-docs-search-wrap">
                        <i data-lucide="search"></i>
                        <input type="search" class="hs-control" placeholder="Search documents…" data-hs-docs-search autocomplete="off" aria-label="Search documents">
                    </div>
                    <select class="hs-select" data-hs-docs-filter="category" aria-label="Filter by category">
                        <option value="">All categories</option>
                        <?php foreach ($docCategories as $cat): ?>
                        <option value="<?= hrms_settings_e($cat['key'] ?? '') ?>"><?= hrms_settings_e($cat['label'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="hs-select" data-hs-docs-filter="status" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                <button type="button" class="hs-btn hs-btn-ghost" data-hs-docs-reload>
                    <i data-lucide="refresh-cw"></i> Reload
                </button>
            </div>

            <p class="hs-docs-inline-note" hidden data-hs-docs-status role="status" aria-live="polite"></p>

            <div class="hs-docs-table-wrap" data-hs-docs-table-wrap>
                <table class="hs-docs-table" data-hs-docs-table>
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Version</th>
                            <th>Effective Date</th>
                            <th>Visibility</th>
                            <th>Ack Required</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody data-hs-docs-rows>
                        <tr><td colspan="9" class="hs-docs-empty">Loading documents…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add / Edit (right drawer — Employee Setup document pattern) -->
    <div class="hs-docs-modal-layer is-drawer" data-hs-docs-modal="form" hidden>
        <aside class="hs-docs-drawer" role="dialog" aria-modal="true" aria-labelledby="hs-docs-form-title">
            <div class="hs-docs-drawer-head">
                <div>
                    <h3 id="hs-docs-form-title" data-hs-docs-form-title>Add Document</h3>
                    <p data-hs-docs-form-subtitle>Create a draft policy with metadata and an uploaded file.</p>
                </div>
                <button type="button" class="hs-docs-drawer-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <form class="hs-docs-drawer-form" data-hs-docs-form enctype="multipart/form-data">
                <div class="hs-docs-drawer-body">
                    <p class="hs-docs-form-error" data-hs-docs-form-error role="alert"></p>
                    <input type="hidden" name="document_id" value="">
                    <input type="hidden" name="version_id" value="">

                    <div class="hs-docs-section-title">
                        <span class="hs-docs-section-icon"><i data-lucide="files"></i></span>
                        Document
                    </div>

                    <div class="hs-docs-form-panel">
                        <div class="hs-docs-grid">
                            <div class="hs-field hs-field-full">
                                <label class="hs-label" for="hs-doc-title">Title <span class="hs-req">*</span></label>
                                <input class="hs-control" id="hs-doc-title" name="title" required maxlength="180" placeholder="e.g. Leave Policy">
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-category">Category <span class="hs-req">*</span></label>
                                <select class="hs-select" id="hs-doc-category" name="category" required>
                                    <option value="">Select category</option>
                                    <?php foreach ($docCategories as $cat): ?>
                                    <option value="<?= hrms_settings_e($cat['key'] ?? '') ?>"><?= hrms_settings_e($cat['label'] ?? '') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-version">Version Label <span class="hs-req">*</span></label>
                                <input class="hs-control" id="hs-doc-version" name="version_label" required maxlength="40" placeholder="1.0" value="1.0">
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-effective">Effective Date</label>
                                <input class="hs-control" id="hs-doc-effective" name="effective_date" type="date">
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-visibility">Visibility</label>
                                <select class="hs-select" id="hs-doc-visibility" name="visibility" data-hs-docs-visibility>
                                    <option value="all">All employees</option>
                                    <option value="branch">Branch</option>
                                    <option value="department">Department</option>
                                </select>
                            </div>
                            <div class="hs-field hs-docs-vis-extra" data-hs-docs-branch-wrap hidden>
                                <label class="hs-label" for="hs-doc-branch">Branch Audience</label>
                                <select class="hs-select" id="hs-doc-branch" name="branch_id"><option value="">Select branch</option></select>
                            </div>
                            <div class="hs-field hs-docs-vis-extra" data-hs-docs-dept-wrap hidden>
                                <label class="hs-label" for="hs-doc-dept">Department Audience</label>
                                <select class="hs-select" id="hs-doc-dept" name="department_id"><option value="">Select department</option></select>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-label" for="hs-doc-desc">Description <span class="hs-inline-note">(optional)</span></label>
                                <textarea class="hs-control" id="hs-doc-desc" name="description" rows="2" maxlength="2000" placeholder="Internal summary"></textarea>
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-emp-msg">Employee Message <span class="hs-inline-note">(optional)</span></label>
                                <textarea class="hs-control" id="hs-doc-emp-msg" name="employee_message" rows="2" maxlength="500" placeholder="Shown to employees when published"></textarea>
                            </div>
                            <div class="hs-field">
                                <label class="hs-label" for="hs-doc-change">Change Summary <span class="hs-inline-note">(optional)</span></label>
                                <textarea class="hs-control" id="hs-doc-change" name="change_summary" rows="2" maxlength="2000" placeholder="What changed in this version"></textarea>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-label" for="hs-doc-file">PDF / Word File <span data-hs-docs-file-req class="hs-req">*</span></label>
                                <input class="hs-control" id="hs-doc-file" type="file" name="document_file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                                <small class="hs-docs-upload-hint" data-hs-docs-current-file>PDF or Word · Up to 15 MB</small>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-ack-row">
                                    <input type="checkbox" name="acknowledgment_required" value="1">
                                    <span>Require employee acknowledgment</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <p class="hs-docs-form-note">
                        Drafts stay private until published. Files are stored in the HRMS company-document vault (PDF or Word, up to 15 MB).
                    </p>
                </div>
                <div class="hs-docs-drawer-foot">
                    <button type="button" class="hs-btn" data-hs-docs-close>Cancel</button>
                    <button type="submit" class="hs-btn hs-btn-primary" data-hs-docs-form-save>Save</button>
                </div>
            </form>
        </aside>
    </div>

    <!-- New version (right drawer) -->
    <div class="hs-docs-modal-layer is-drawer" data-hs-docs-modal="version" hidden>
        <aside class="hs-docs-drawer" role="dialog" aria-modal="true" aria-labelledby="hs-docs-version-title">
            <div class="hs-docs-drawer-head">
                <div>
                    <h3 id="hs-docs-version-title">Upload New Version</h3>
                    <p data-hs-docs-version-subtitle>Create a new draft version without changing the published file.</p>
                </div>
                <button type="button" class="hs-docs-drawer-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <form class="hs-docs-drawer-form" data-hs-docs-version-form enctype="multipart/form-data">
                <div class="hs-docs-drawer-body">
                    <p class="hs-docs-form-error" data-hs-docs-version-error role="alert"></p>
                    <input type="hidden" name="document_id" value="">

                    <div class="hs-docs-section-title">
                        <span class="hs-docs-section-icon"><i data-lucide="files"></i></span>
                        Document version
                    </div>

                    <div class="hs-docs-form-panel">
                        <div class="hs-docs-grid">
                            <div class="hs-field">
                                <label class="hs-label">Version Label <span class="hs-req">*</span></label>
                                <input class="hs-control" name="version_label" required maxlength="40" placeholder="2.0">
                            </div>
                            <div class="hs-field">
                                <label class="hs-label">Effective Date</label>
                                <input class="hs-control" name="effective_date" type="date">
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-label">Change Summary <span class="hs-inline-note">(optional)</span></label>
                                <textarea class="hs-control" name="change_summary" rows="2" maxlength="2000" placeholder="What changed in this version"></textarea>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-label">Employee Message <span class="hs-inline-note">(optional)</span></label>
                                <textarea class="hs-control" name="employee_message" rows="2" maxlength="500" placeholder="Shown to employees when published"></textarea>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-label">PDF / Word File <span class="hs-req">*</span></label>
                                <input class="hs-control" type="file" name="document_file" accept=".pdf,.doc,.docx" required>
                            </div>
                            <div class="hs-field hs-field-full">
                                <label class="hs-ack-row">
                                    <input type="checkbox" name="acknowledgment_required" value="1">
                                    <span>Require employee acknowledgment</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <p class="hs-docs-form-note">
                        New versions start as drafts. Publishing notifies the audience and may require fresh acknowledgments.
                    </p>
                </div>
                <div class="hs-docs-drawer-foot">
                    <button type="button" class="hs-btn" data-hs-docs-close>Cancel</button>
                    <button type="submit" class="hs-btn hs-btn-primary">Save</button>
                </div>
            </form>
        </aside>
    </div>

    <!-- Preview -->
    <div class="hs-docs-modal-layer is-side" data-hs-docs-modal="preview" hidden>
        <div class="hs-docs-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="hs-docs-preview-title">
            <div class="hs-docs-dialog-head">
                <div>
                    <h3 id="hs-docs-preview-title" data-hs-docs-preview-title>Document Preview</h3>
                    <p data-hs-docs-preview-meta></p>
                </div>
                <button type="button" class="hs-branch-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="hs-docs-dialog-body">
                <ul class="hs-docs-meta-list" data-hs-docs-preview-details></ul>
                <iframe class="hs-docs-preview-frame" data-hs-docs-preview-frame title="Document preview"></iframe>
                <p class="hs-docs-inline-note" data-hs-docs-preview-fallback hidden>Preview is not available for this file type. Use Open in new tab.</p>
                <div class="hs-actions" style="margin-top:10px;">
                    <a class="hs-btn" data-hs-docs-preview-open target="_blank" rel="noopener">Open in new tab</a>
                </div>
            </div>
            <div class="hs-docs-dialog-foot">
                <button type="button" class="hs-btn hs-btn-primary" data-hs-docs-close>Close</button>
            </div>
        </div>
    </div>

    <!-- Version history -->
    <div class="hs-docs-modal-layer is-side" data-hs-docs-modal="history" hidden>
        <div class="hs-docs-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="hs-docs-history-title">
            <div class="hs-docs-dialog-head">
                <div>
                    <h3 id="hs-docs-history-title">Version History</h3>
                    <p data-hs-docs-history-subtitle></p>
                </div>
                <button type="button" class="hs-branch-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="hs-docs-dialog-body">
                <div class="hs-docs-table-wrap" style="max-height:440px;">
                    <table class="hs-docs-table">
                        <thead>
                            <tr>
                                <th>Version</th>
                                <th>Status</th>
                                <th>Effective</th>
                                <th>Published</th>
                                <th>File</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody data-hs-docs-history-rows></tbody>
                    </table>
                </div>
            </div>
            <div class="hs-docs-dialog-foot">
                <button type="button" class="hs-btn hs-btn-primary" data-hs-docs-close>Close</button>
            </div>
        </div>
    </div>

    <!-- Acknowledgments -->
    <div class="hs-docs-modal-layer is-side" data-hs-docs-modal="acks" hidden>
        <div class="hs-docs-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="hs-docs-acks-title">
            <div class="hs-docs-dialog-head">
                <div>
                    <h3 id="hs-docs-acks-title">Acknowledgments</h3>
                    <p data-hs-docs-acks-subtitle></p>
                </div>
                <div class="hs-actions">
                    <a class="hs-btn hs-btn-ghost" data-hs-docs-acks-export href="#"><i data-lucide="download"></i> Export CSV</a>
                    <button type="button" class="hs-branch-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
                </div>
            </div>
            <div class="hs-docs-dialog-body">
                <div class="hs-docs-table-wrap" style="max-height:440px;">
                    <table class="hs-docs-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Branch</th>
                                <th>Notification</th>
                                <th>Viewed</th>
                                <th>Acknowledgment</th>
                                <th>Acknowledged At</th>
                            </tr>
                        </thead>
                        <tbody data-hs-docs-acks-rows></tbody>
                    </table>
                </div>
            </div>
            <div class="hs-docs-dialog-foot">
                <button type="button" class="hs-btn hs-btn-primary" data-hs-docs-close>Close</button>
            </div>
        </div>
    </div>

    <!-- Confirm (publish / delete) -->
    <div class="hs-docs-modal-layer" data-hs-docs-modal="confirm" hidden>
        <div class="hs-docs-dialog" role="dialog" aria-modal="true" aria-labelledby="hs-docs-confirm-title" style="width:min(480px,100%);">
            <div class="hs-docs-dialog-head">
                <div>
                    <h3 id="hs-docs-confirm-title" data-hs-docs-confirm-title>Confirm action</h3>
                    <p data-hs-docs-confirm-subtitle></p>
                </div>
                <button type="button" class="hs-branch-close" data-hs-docs-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="hs-docs-dialog-body">
                <div class="hs-docs-confirm">
                    <p data-hs-docs-confirm-text></p>
                    <div class="hs-docs-confirm-actions">
                        <button type="button" class="hs-btn" data-hs-docs-close>Cancel</button>
                        <button type="button" class="hs-btn hs-btn-primary" data-hs-docs-confirm-yes>Confirm</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    "use strict";
    var panel = document.getElementById("hs-panel-documents");
    if (!panel) return;
    var root = panel.querySelector("[data-hs-docs]");
    if (!root || root.dataset.docsBound === "1") return;
    root.dataset.docsBound = "1";

    var page = document.querySelector("[data-hs-page]");
    var apiBase = root.dataset.apiBase || "";
    var branchesUrl = root.dataset.branchesUrl || "";
    var departmentsUrl = root.dataset.departmentsUrl || "";
    var csrfName = page ? (page.dataset.csrfName || "") : "";
    var csrfHash = page ? (page.dataset.csrfHash || "") : "";

    var state = {
        loaded: false,
        busy: false,
        documents: [],
        categories: [],
        branches: [],
        departments: [],
        openMenu: null,
        activeDoc: null,
        saving: false,
        loadSequence: 0,
        modalSequence: 0,
        focusReturn: null
    };

    function qs(sel, ctx) { return (ctx || root).querySelector(sel); }
    function qsa(sel, ctx) { return Array.from((ctx || root).querySelectorAll(sel)); }

    function escHtml(v) {
        return String(v == null ? "" : v)
            .replace(/&/g, "&amp;").replace(/</g, "&lt;")
            .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    function toast(message, type) {
        var wrap = page ? page.querySelector("#hsToastWrap") : null;
        type = type || "info";
        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
            window.HRMS_ADMIN.showToast(message, type);
            return;
        }
        if (wrap) {
            var icons = { success: "check-circle", error: "alert-circle", warning: "alert-triangle", info: "info" };
            var t = document.createElement("div");
            t.className = "hs-toast";
            t.dataset.type = type;
            t.innerHTML = '<i data-lucide="' + (icons[type] || "info") + '"></i><span>' + escHtml(message) + "</span>";
            wrap.appendChild(t);
            if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: [t] });
            requestAnimationFrame(function () { requestAnimationFrame(function () { t.classList.add("show"); }); });
            setTimeout(function () { t.classList.remove("show"); setTimeout(function () { t.remove(); }, 280); }, 3600);
            return;
        }
    }

    function refreshCsrf(body) {
        if (!body) return;
        if (body.csrf_name && body.csrf_hash) {
            csrfName = body.csrf_name;
            csrfHash = body.csrf_hash;
        } else if (body.csrf && body.csrf.name && body.csrf.hash) {
            csrfName = body.csrf.name;
            csrfHash = body.csrf.hash;
        }
        if (page) {
            page.dataset.csrfName = csrfName;
            page.dataset.csrfHash = csrfHash;
        }
    }

    function syncCsrf() {
        if (page) { csrfName = page.dataset.csrfName || csrfName; csrfHash = page.dataset.csrfHash || csrfHash; }
    }

    function ajaxHeaders(contentType) {
        syncCsrf();
        var headers = {
            "X-Requested-With": "XMLHttpRequest",
            "Accept": "application/json"
        };
        if (contentType) headers["Content-Type"] = contentType;
        if (csrfHash) headers["X-CSRF-TOKEN"] = csrfHash;
        return headers;
    }

    function fetchJson(url, opts) {
        return fetch(url, opts || {}).then(function (res) {
            return res.text().then(function (text) {
                var body = {};
                try { body = text ? JSON.parse(text) : {}; } catch (e) {
                    body = { success: false, message: "Invalid JSON response." };
                }
                refreshCsrf(body);
                if (!res.ok || !body || body.success !== true) {
                    var err = new Error(body.message || ("HTTP " + res.status));
                    err.body = body;
                    throw err;
                }
                return body;
            });
        });
    }

    function setStatus(msg, isError) {
        var node = qs("[data-hs-docs-status]");
        if (!node) return;
        node.textContent = msg || "";
        node.hidden = !msg;
        node.style.color = isError ? "var(--hs-danger)" : "var(--hs-muted)";
    }

    function fmtDate(v) {
        if (!v) return "—";
        var d = String(v).slice(0, 10);
        return d || "—";
    }

    function fmtDateTime(v) {
        if (!v) return "—";
        var s = String(v).replace("T", " ");
        return s.length > 16 ? s.slice(0, 16) : s;
    }

    function visibilityLabel(doc) {
        var v = doc.visibility || "all";
        if (v === "branch") return "Branch";
        if (v === "department") return "Department";
        return "All employees";
    }

    function statusChip(status) {
        var s = String(status || "").toLowerCase();
        var cls = "hs-doc-chip";
        if (s === "published") cls += " is-published";
        else if (s === "draft") cls += " is-draft";
        else if (s === "archived") cls += " is-archived";
        return '<span class="' + cls + '">' + escHtml(s ? s.charAt(0).toUpperCase() + s.slice(1) : "—") + "</span>";
    }

    function closeMenus(restoreFocus) {
        var active = state.openMenu;
        state.openMenu = null;
        if (!active) return;
        active.menu.classList.remove("is-open", "hs-docs-menu-portal");
        active.menu.removeAttribute("style");
        active.trigger.setAttribute("aria-expanded", "false");
        if (active.wrap.isConnected) active.wrap.appendChild(active.menu);
        else active.menu.remove();
        if (restoreFocus && active.trigger.isConnected) active.trigger.focus();
    }

    function openMenu(trigger, menu) {
        var wrap = trigger.closest(".hs-docs-actions");
        var style = getComputedStyle(root);
        ["--hs-text", "--hs-muted", "--hs-border", "--hs-surface", "--hs-surface2", "--hs-primary", "--hs-danger", "--hs-shadow", "--hs-shadow-hover"].forEach(function (key) {
            menu.style.setProperty(key, style.getPropertyValue(key));
        });
        menu.style.fontFamily = style.fontFamily;
        document.body.appendChild(menu);
        menu.classList.add("is-open", "hs-docs-menu-portal");
        trigger.setAttribute("aria-expanded", "true");
        var r = trigger.getBoundingClientRect();
        state.openMenu = { menu: menu, trigger: trigger, wrap: wrap, top: r.top, left: r.left };
        var vh = document.documentElement.clientHeight;
        var vw = document.documentElement.clientWidth;
        var below = vh - r.bottom - 12;
        var above = r.top - 12;
        var flip = below < menu.offsetHeight && above > below;
        menu.style.maxHeight = Math.max(80, flip ? above : below) + "px";
        menu.style.left = Math.max(8, Math.min(r.right - menu.offsetWidth, vw - menu.offsetWidth - 8)) + "px";
        menu.style.top = Math.max(8, flip ? r.top - menu.offsetHeight - 4 : r.bottom + 4) + "px";
        var first = menu.querySelector("button");
        if (first) first.focus({preventScroll:true});
    }

    function openModal(name) {
        var layer = qs('[data-hs-docs-modal="' + name + '"]');
        if (!layer || state.saving || !root.isConnected) return;
        closeMenus();
        closeModals(true, false);
        state.focusReturn = document.activeElement;
        layer.hidden = false;
        layer.classList.add("is-open");
        document.body.classList.add("hs-docs-lock");
        if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: layer.querySelectorAll("[data-lucide]") });
        var focus = layer.querySelector("input:not([type=hidden])") || layer.querySelector("[data-hs-docs-close]");
        if (focus) focus.focus({preventScroll:true});
        var body = layer.querySelector(".hs-docs-drawer-body, .hs-docs-dialog-body");
        if (body) body.scrollTop = 0;
    }

    function closeModals(force, restoreFocus) {
        if (state.saving && force !== true) return;
        state.modalSequence++;
        qsa("[data-hs-docs-modal]").forEach(function (layer) {
            layer.hidden = true;
            layer.classList.remove("is-open");
        });
        var frame = qs("[data-hs-docs-preview-frame]");
        if (restoreFocus !== false && frame && frame.getAttribute("src")) frame.removeAttribute("src");
        document.body.classList.remove("hs-docs-lock");
        if (restoreFocus !== false && state.focusReturn && state.focusReturn.isConnected) state.focusReturn.focus({preventScroll:true});
        state.focusReturn = null;
    }

    function buildListUrl() {
        var params = new URLSearchParams();
        var q = (qs("[data-hs-docs-search]").value || "").trim();
        var cat = qs('[data-hs-docs-filter="category"]').value || "";
        var st = qs('[data-hs-docs-filter="status"]').value || "";
        if (q) params.set("q", q);
        if (cat) params.set("category", cat);
        if (st) params.set("status", st);
        var qsPart = params.toString();
        return apiBase + "/list" + (qsPart ? "?" + qsPart : "");
    }

    function renderSummary(summary) {
        summary = summary || {};
        qs('[data-hs-docs-kpi="published"]').textContent = String(summary.published != null ? summary.published : 0);
        qs('[data-hs-docs-kpi="draft"]').textContent = String(summary.draft != null ? summary.draft : 0);
        qs('[data-hs-docs-kpi="pending_acks"]').textContent = String(summary.pending_acks != null ? summary.pending_acks : 0);
    }

    function renderTable(rows) {
        closeMenus();
        var tbody = qs("[data-hs-docs-rows]");
        if (!tbody) return;
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="hs-docs-empty"><i data-lucide="inbox"></i><div>No documents match the current filters.</div></td></tr>';
            if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: tbody.querySelectorAll("[data-lucide]") });
            return;
        }
        tbody.innerHTML = rows.map(function (doc) {
            var ack = Number(doc.acknowledgment_required) === 1 ? '<span class="hs-doc-chip is-yes">Yes</span>' : '<span class="hs-doc-chip">No</span>';
            var menu = '';
            var canEdit = String(doc.status) === "draft";
            var canPublish = String(doc.status) !== "archived" && (String(doc.current_version_status) === "draft" || Number(doc.pending_draft_version_id) > 0);
            var canArchive = String(doc.status) !== "archived";
            menu += '<button type="button" data-act="view"><i data-lucide="eye"></i> View</button>';
            if (canEdit) menu += '<button type="button" data-act="edit"><i data-lucide="pencil"></i> Edit Draft</button>';
            if (canPublish) menu += '<button type="button" data-act="publish"><i data-lucide="send"></i> Publish</button>';
            if (canArchive) menu += '<button type="button" data-act="version"><i data-lucide="upload"></i> Upload New Version</button>';
            menu += '<button type="button" data-act="history"><i data-lucide="history"></i> Version History</button>';
            if (String(doc.status) === "published") menu += '<button type="button" data-act="acks"><i data-lucide="clipboard-check"></i> Acknowledgments</button>';
            menu += '<button type="button" class="is-danger" data-act="delete"><i data-lucide="trash-2"></i> Delete</button>';
            return '<tr data-doc-id="' + escHtml(doc.id) + '">' +
                '<td class="hs-docs-name"><div class="hs-docs-doc"><span class="hs-docs-glyph"><i data-lucide="file-text"></i></span>' +
                    '<span class="hs-docs-cell"><strong title="' + escHtml(doc.title) + '">' + escHtml(doc.title) + '</strong><span>' + escHtml(doc.category_label || doc.category || "") + '</span></span></div></td>' +
                '<td>' + escHtml(doc.current_version_label || "—") + '</td>' +
                '<td>' + escHtml(fmtDate(doc.current_effective_date)) + '</td>' +
                '<td>' + escHtml(visibilityLabel(doc)) + '</td>' +
                '<td>' + ack + '</td>' +
                '<td>' + statusChip(doc.status) + '</td>' +
                '<td>' + escHtml(fmtDateTime(doc.updated_at)) + '</td>' +
                '<td class="hs-docs-actions">' +
                    '<button type="button" class="hs-btn hs-docs-menu-btn" data-hs-docs-menu-open aria-label="Document actions" aria-haspopup="true" aria-expanded="false"><i data-lucide="more-horizontal"></i></button>' +
                    '<div class="hs-docs-menu" data-hs-docs-menu data-doc-id="' + escHtml(doc.id) + '">' + menu + "</div>" +
                "</td></tr>";
        }).join("");
        if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: tbody.querySelectorAll("[data-lucide]") });
    }

    function loadAudienceOptions() {
        if (branchesUrl) {
            fetchJson(branchesUrl, { credentials: "same-origin", headers: ajaxHeaders() }).then(function (res) {
                var list = (res.data && res.data.branches) ? res.data.branches : [];
                state.branches = list;
                var sel = qs('[name="branch_id"]');
                if (!sel) return;
                var selected = sel.value;
                sel.innerHTML = '<option value="">Select branch…</option>' + list.map(function (b) {
                    var id = b.branch_id || b.id || "";
                    return '<option value="' + escHtml(id) + '">' + escHtml(b.branch_name || "Branch") + "</option>";
                }).join("");
                if (selected && !Array.from(sel.options).some(function (o) { return o.value === selected; })) sel.add(new Option("Current audience (" + selected + ")", selected));
                sel.value = selected;
            }).catch(function () {});
        }
        if (departmentsUrl) {
            fetchJson(departmentsUrl, { credentials: "same-origin", headers: ajaxHeaders() }).then(function (res) {
                var list = (res.data && res.data.departments) ? res.data.departments : (res.data && res.data.rows ? res.data.rows : []);
                state.departments = Array.isArray(list) ? list : [];
                var sel = qs('[name="department_id"]');
                if (!sel) return;
                var selected = sel.value;
                sel.innerHTML = '<option value="">Select department…</option>' + state.departments.map(function (d) {
                    var id = d.id || d.department_id || "";
                    var name = d.department_name || d.name || "Department";
                    return '<option value="' + escHtml(id) + '">' + escHtml(name) + "</option>";
                }).join("");
                if (selected && !Array.from(sel.options).some(function (o) { return o.value === selected; })) sel.add(new Option("Current audience (" + selected + ")", selected));
                sel.value = selected;
            }).catch(function () {});
        }
    }

    function loadAll() {
        var sequence = ++state.loadSequence;
        state.busy = true;
        setStatus("Loading documents…", false);
        Promise.all([
            fetchJson(buildListUrl(), { credentials: "same-origin", headers: ajaxHeaders() }),
            fetchJson(apiBase + "/summary", { credentials: "same-origin", headers: ajaxHeaders() })
        ]).then(function (pair) {
            if (sequence !== state.loadSequence || !root.isConnected) return;
            var listRes = pair[0];
            var sumRes = pair[1];
            var data = listRes.data || {};
            state.documents = data.documents || [];
            if (data.categories && data.categories.length) state.categories = data.categories;
            renderTable(state.documents);
            renderSummary((sumRes.data && sumRes.data.summary) ? sumRes.data.summary : {});
            setStatus(state.documents.length ? "" : "No documents yet. Use Add Document to create a draft.", false);
            state.loaded = true;
        }).catch(function (e) {
            if (sequence !== state.loadSequence || !root.isConnected) return;
            setStatus(e.message || "Unable to load documents.", true);
            if (!state.loaded) renderTable([]);
        }).finally(function () { if (sequence === state.loadSequence) state.busy = false; });
    }

    function getDocById(id) {
        id = Number(id);
        for (var i = 0; i < state.documents.length; i++) {
            if (Number(state.documents[i].id) === id) return state.documents[i];
        }
        return null;
    }

    function resetForm(form) {
        if (!form) return;
        form.reset();
        form.dataset.saved = "0";
        form.removeAttribute("aria-busy");
        var submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = false;
        var did = form.querySelector('[name="document_id"]');
        var vid = form.querySelector('[name="version_id"]');
        if (did) did.value = "";
        if (vid) vid.value = "";
        var err = form.querySelector("[data-hs-docs-form-error], [data-hs-docs-version-error]");
        if (err) err.textContent = "";
    }

    function toggleVisibilityFields(form) {
        var vis = form.querySelector('[name="visibility"]');
        if (!vis) return;
        var v = vis.value;
        qs("[data-hs-docs-branch-wrap]", form).hidden = v !== "branch";
        qs("[data-hs-docs-dept-wrap]", form).hidden = v !== "department";
        form.elements.branch_id.required = v === "branch";
        form.elements.department_id.required = v === "department";
    }

    function openAddForm() {
        if (state.saving) return;
        var form = qs("[data-hs-docs-form]");
        resetForm(form);
        qs("[data-hs-docs-form-title]").textContent = "Add Document";
        qs("[data-hs-docs-form-subtitle]").textContent = "Create a draft policy with metadata and an uploaded file.";
        var fileReq = qs("[data-hs-docs-file-req]");
        if (fileReq) fileReq.hidden = false;
        var file = form.querySelector('[name="document_file"]');
        if (file) file.required = true;
        var ver = form.querySelector('[name="version_label"]');
        if (ver && !ver.value) ver.value = "1.0";
        qs("[data-hs-docs-form-save]").textContent = "Save draft";
        qs("[data-hs-docs-current-file]").textContent = "PDF or Word · Up to 15 MB";
        toggleVisibilityFields(form);
        openModal("form");
    }

    function openEditForm(doc) {
        var sequence = ++state.modalSequence;
        fetchJson(apiBase + "/" + doc.id, { credentials: "same-origin", headers: ajaxHeaders() }).then(function (res) {
            if (sequence !== state.modalSequence || state.saving || !root.isConnected) return;
            var detail = (res.data && res.data.document) ? res.data.document : doc;
            var form = qs("[data-hs-docs-form]");
            resetForm(form);
            qs("[data-hs-docs-form-title]").textContent = "Edit Draft";
            qs("[data-hs-docs-form-subtitle]").textContent = "Update draft metadata. Leave the file blank to keep the current upload.";
            qs("[data-hs-docs-form-save]").textContent = "Save changes";
            qs("[data-hs-docs-current-file]").textContent = detail.file && detail.file.original_filename ? "Current file: " + detail.file.original_filename + " · Choose a file only to replace it." : "No file attached. Choose a PDF or Word file.";
            form.querySelector('[name="document_id"]').value = detail.id;
            form.querySelector('[name="version_id"]').value = detail.current_version_id || "";
            form.querySelector('[name="title"]').value = detail.title || "";
            form.querySelector('[name="category"]').value = detail.category || "";
            form.querySelector('[name="version_label"]').value = detail.current_version_label || "";
            form.querySelector('[name="effective_date"]').value = fmtDate(detail.current_effective_date) === "—" ? "" : fmtDate(detail.current_effective_date);
            form.querySelector('[name="visibility"]').value = detail.visibility || "all";
            form.querySelector('[name="description"]').value = detail.description || "";
            form.elements.employee_message.value = detail.current_employee_message || "";
            form.elements.change_summary.value = detail.current_change_summary || "";
            var ack = form.querySelector('[name="acknowledgment_required"]');
            if (ack) ack.checked = Number(detail.acknowledgment_required) === 1;
            [["branch_id", detail.branch_id], ["department_id", detail.department_id]].forEach(function (pair) {
                var sel = form.elements[pair[0]];
                if (!pair[1]) return;
                var id = String(pair[1]);
                if (!Array.from(sel.options).some(function (o) { return o.value === id; })) sel.add(new Option("Current audience (" + id + ")", id));
                sel.value = id;
            });
            var fileReq = qs("[data-hs-docs-file-req]");
            if (fileReq) fileReq.hidden = !!(detail.file && detail.file.storage_key);
            var file = form.querySelector('[name="document_file"]');
            if (file) { file.required = !(detail.file && detail.file.storage_key); file.value = ""; }
            toggleVisibilityFields(form);
            openModal("form");
        }).catch(function (e) { toast(e.message || "Unable to load document.", "error"); });
    }

    function submitForm(form, url, errorSelector) {
        if (state.saving || form.dataset.saved === "1" || !form.closest(".hs-docs-modal-layer.is-open")) return;
        var err = qs(errorSelector, form);
        if (err) err.textContent = "";
        if (!form.reportValidity()) return;
        var upload = form.elements.document_file;
        if (upload && upload.files.length) {
            var file = upload.files[0];
            if (!/\.(pdf|docx?)$/i.test(file.name) || !file.size || file.size > 15 * 1024 * 1024) {
                if (err) err.textContent = "Choose a PDF or Word document up to 15 MB.";
                return;
            }
        }
        syncCsrf();
        var fd = new FormData(form);
        var ack = form.elements.acknowledgment_required;
        if (ack) fd.set("acknowledgment_required", ack.checked ? "1" : "0");
        if (csrfName && csrfHash) fd.set(csrfName, csrfHash);
        var btn = form.querySelector('[type="submit"]');
        var label = btn.textContent;
        state.saving = true;
        form.setAttribute("aria-busy", "true");
        var controls = Array.from(form.querySelectorAll("input, select, textarea, button")).filter(function (el) { return !el.disabled; });
        controls.forEach(function (el) { el.disabled = true; });
        btn.textContent = "Saving…";
        var layer = form.closest(".hs-docs-modal-layer");
        var close = layer.querySelector(".hs-docs-drawer-close");
        if (close) close.disabled = true;
        fetchJson(url, { method: "POST", credentials: "same-origin", headers: ajaxHeaders(), body: fd })
            .then(function (res) {
                // The write succeeded. A later UI failure must never re-enable this submission.
                form.dataset.saved = "1";
                closeModals(true);
                form.reset();
                loadAll();
                toast(res.message || "Saved.", res.data && res.data.duplicate ? "info" : "success");
            }, function (e) {
                if (err) { err.textContent = e.message || "Unable to save. Please retry."; err.scrollIntoView({block:"nearest"}); }
            })
            .catch(function () {
                if (form.dataset.saved === "1") { closeModals(true); setStatus("Saved. Reload the register if the new row is not visible.", false); }
            })
            .finally(function () {
                state.saving = false;
                form.removeAttribute("aria-busy");
                controls.forEach(function (el) { el.disabled = false; });
                if (close) close.disabled = false;
                btn.disabled = form.dataset.saved === "1";
                btn.textContent = label;
            });
    }

    function submitDocForm(event) {
        event.preventDefault();
        var form = event.target;
        var docId = (form.elements.document_id.value || "").trim();
        submitForm(form, docId ? apiBase + "/" + docId + "/update" : apiBase + "/create", "[data-hs-docs-form-error]");
    }

    function openVersionForm(doc) {
        var form = qs("[data-hs-docs-version-form]");
        resetForm(form);
        form.querySelector('[name="document_id"]').value = doc.id;
        qs("[data-hs-docs-version-subtitle]").textContent = (doc.title || "Document")
            + " · upload the next draft revision.";
        var ack = form.querySelector('[name="acknowledgment_required"]');
        if (ack) ack.checked = Number(doc.acknowledgment_required) === 1;
        openModal("version");
    }

    function submitVersionForm(event) {
        event.preventDefault();
        var form = event.target;
        submitForm(form, apiBase + "/" + form.elements.document_id.value + "/new-version", "[data-hs-docs-version-error]");
    }

    function openPreview(doc) {
        var sequence = ++state.modalSequence;
        fetchJson(apiBase + "/" + doc.id, { credentials: "same-origin", headers: ajaxHeaders() }).then(function (res) {
            if (sequence !== state.modalSequence || state.saving || !root.isConnected) return;
            var detail = (res.data && res.data.document) ? res.data.document : doc;
            var versionId = detail.current_version_id;
            if (!versionId || !detail.file || !detail.file.storage_key) {
                toast("No file available for preview.", "warning");
                return;
            }
            var fileUrl = apiBase + "/version/" + versionId + "/file";
            qs("[data-hs-docs-preview-title]").textContent = detail.title || "Preview";
            qs("[data-hs-docs-preview-meta]").textContent = (detail.category_label || "") + " · Version " + (detail.current_version_label || "");
            var list = qs("[data-hs-docs-preview-details]");
            list.innerHTML = [
                ["Status", detail.status],
                ["Effective", fmtDate(detail.current_effective_date)],
                ["Visibility", visibilityLabel(detail)],
                ["Ack required", Number(detail.acknowledgment_required) === 1 ? "Yes" : "No"]
            ].map(function (row) {
                return "<li><strong>" + escHtml(row[0]) + "</strong><span>" + escHtml(row[1]) + "</span></li>";
            }).join("");
            var frame = qs("[data-hs-docs-preview-frame]");
            var fallback = qs("[data-hs-docs-preview-fallback]");
            var open = qs("[data-hs-docs-preview-open]");
            if (open) open.href = fileUrl;
            var mime = (detail.file && detail.file.mime_type) ? String(detail.file.mime_type) : "application/pdf";
            if (frame) {
                frame.src = mime.indexOf("pdf") >= 0 ? fileUrl : "about:blank";
                frame.hidden = mime.indexOf("pdf") < 0;
            }
            if (fallback) fallback.hidden = mime.indexOf("pdf") >= 0;
            openModal("preview");
        }).catch(function (e) { toast(e.message || "Unable to open preview.", "error"); });
    }

    function renderHistoryRows(versions, doc) {
        var tbody = qs("[data-hs-docs-history-rows]");
        if (!tbody) return;
        if (!versions.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="hs-docs-empty">No versions found.</td></tr>';
            return;
        }
        tbody.innerHTML = versions.map(function (v) {
            var fileUrl = apiBase + "/version/" + v.id + "/file";
            var actions = (v.storage_key ? '<a class="hs-btn" href="' + escHtml(fileUrl) + '" target="_blank" rel="noopener">Open</a>' : "—");
            return "<tr>" +
                "<td>" + escHtml(v.version_label) + "</td>" +
                "<td>" + statusChip(v.status) + "</td>" +
                "<td>" + escHtml(fmtDate(v.effective_date)) + "</td>" +
                "<td>" + escHtml(fmtDateTime(v.published_at)) + "</td>" +
                "<td>" + escHtml(v.original_filename || "—") + "</td>" +
                "<td>" + actions + "</td></tr>";
        }).join("");
    }

    function openHistory(doc) {
        var sequence = ++state.modalSequence;
        qs("[data-hs-docs-history-subtitle]").textContent = doc.title || "";
        fetchJson(apiBase + "/" + doc.id + "/versions", { credentials: "same-origin", headers: ajaxHeaders() })
            .then(function (res) {
                if (sequence !== state.modalSequence || state.saving || !root.isConnected) return;
                renderHistoryRows((res.data && res.data.versions) ? res.data.versions : [], doc);
                openModal("history");
            })
            .catch(function (e) { toast(e.message || "Unable to load versions.", "error"); });
    }

    function renderAckRows(rows) {
        var tbody = qs("[data-hs-docs-acks-rows]");
        if (!tbody) return;
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="hs-docs-empty">No eligible employees or acknowledgments yet.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(function (r) {
            return "<tr>" +
                "<td>" + escHtml((r.employee_code ? r.employee_code + " · " : "") + (r.employee_name || "")) + "</td>" +
                "<td>" + escHtml(r.branch_name || "—") + "</td>" +
                "<td>" + escHtml(r.notification_status || "—") + "</td>" +
                "<td>" + escHtml(r.viewed_status || "—") + "</td>" +
                "<td>" + escHtml(r.acknowledgment_status || "—") + "</td>" +
                "<td>" + escHtml(fmtDateTime(r.acknowledged_at)) + "</td></tr>";
        }).join("");
    }

    function openAcks(doc) {
        var sequence = ++state.modalSequence;
        state.activeDoc = doc;
        qs("[data-hs-docs-acks-subtitle]").textContent = doc.title || "";
        var exportLink = qs("[data-hs-docs-acks-export]");
        if (exportLink) exportLink.href = apiBase + "/" + doc.id + "/acknowledgments/export";
        fetchJson(apiBase + "/" + doc.id + "/acknowledgments", { credentials: "same-origin", headers: ajaxHeaders() })
            .then(function (res) {
                if (sequence !== state.modalSequence || state.saving || !root.isConnected) return;
                renderAckRows((res.data && res.data.acknowledgments) ? res.data.acknowledgments : []);
                openModal("acks");
            })
            .catch(function (e) { toast(e.message || "Unable to load acknowledgments.", "error"); });
    }

    var confirmHandler = null;
    function openConfirm(title, text, subtitle, onYes, options) {
        options = options || {};
        qs("[data-hs-docs-confirm-title]").textContent = title;
        qs("[data-hs-docs-confirm-text]").textContent = text;
        qs("[data-hs-docs-confirm-subtitle]").textContent = subtitle || "";
        var box = qs(".hs-docs-confirm", qs('[data-hs-docs-modal="confirm"]'));
        var yes = qs("[data-hs-docs-confirm-yes]");
        if (box) box.classList.toggle("is-danger", !!options.danger);
        if (yes) {
            yes.textContent = options.confirmLabel || "Confirm";
            yes.classList.toggle("hs-docs-btn-danger", !!options.danger);
            yes.classList.toggle("hs-btn-primary", !options.danger);
        }
        confirmHandler = onYes;
        openModal("confirm");
    }

    function resolvePublishVersionId(doc) {
        if (Number(doc.pending_draft_version_id) > 0) return Promise.resolve(doc.pending_draft_version_id);
        if (String(doc.current_version_status) === "draft" && doc.current_version_id) {
            return Promise.resolve(doc.current_version_id);
        }
        return fetchJson(apiBase + "/" + doc.id + "/versions", { credentials: "same-origin", headers: ajaxHeaders() })
            .then(function (res) {
                var versions = (res.data && res.data.versions) ? res.data.versions : [];
                for (var i = 0; i < versions.length; i++) {
                    if (String(versions[i].status) === "draft") return versions[i].id;
                }
                throw new Error("No draft version is available to publish.");
            });
    }

    function publishDoc(doc) {
        openConfirm("Publish document", "Publishing will notify eligible employees and may require acknowledgment.", doc.title, function () {
            return resolvePublishVersionId(doc).then(function (versionId) {
            syncCsrf();
            var payload = new URLSearchParams();
            if (versionId) payload.set("version_id", String(versionId));
            if (csrfName && csrfHash) payload.set(csrfName, csrfHash);
            return fetchJson(apiBase + "/" + doc.id + "/publish", {
                method: "POST",
                credentials: "same-origin",
                headers: ajaxHeaders("application/x-www-form-urlencoded"),
                body: payload.toString()
            }).then(function (res) {
                closeModals(true);
                loadAll();
                toast(res.message || "Published.", "success");
            });
            });
        });
    }

    function deleteDoc(doc) {
        var published = String(doc.status) === "published";
        var text = published
            ? "This document is published. Deleting it removes it from every employee, together with all versions, files, notifications, views and acknowledgment records. This cannot be undone."
            : "Deleting removes this document with all its versions and uploaded files. This cannot be undone.";
        openConfirm("Delete document", text, doc.title, function () {
            syncCsrf();
            var payload = new URLSearchParams();
            if (csrfName && csrfHash) payload.set(csrfName, csrfHash);
            return fetchJson(apiBase + "/" + doc.id + "/delete", {
                method: "POST",
                credentials: "same-origin",
                headers: ajaxHeaders("application/x-www-form-urlencoded"),
                body: payload.toString()
            }).then(function (res) {
                closeModals(true);
                loadAll();
                toast(res.message || "Document deleted.", "success");
            });
        }, { danger: true, confirmLabel: "Delete" });
    }

    function handleMenuAction(act, docId) {
        var doc = getDocById(docId);
        if (!doc) return;
        closeMenus();
        if (act === "view") openPreview(doc);
        else if (act === "edit") openEditForm(doc);
        else if (act === "publish") publishDoc(doc);
        else if (act === "version") openVersionForm(doc);
        else if (act === "history") openHistory(doc);
        else if (act === "acks") openAcks(doc);
        else if (act === "delete") deleteDoc(doc);
    }

    function ensureLoaded() {
        if (!state.loaded && !state.busy) loadAll();
    }

    if (page) {
        qsa('[data-hs-tab="documents"]', page).forEach(function (tab) {
            tab.addEventListener("click", ensureLoaded);
        });
    }

    root.addEventListener("click", function (event) {
        if (state.saving) return;
        if (event.target.closest("[data-hs-docs-add]")) { openAddForm(); return; }
        if (event.target.closest("[data-hs-docs-reload]")) { loadAll(); return; }
        if (event.target.closest("[data-hs-docs-close]")) { closeModals(); return; }
        var openBtn = event.target.closest("[data-hs-docs-menu-open]");
        if (openBtn) {
            if (state.openMenu && state.openMenu.trigger === openBtn) { closeMenus(true); return; }
            var wrap = openBtn.closest(".hs-docs-actions");
            var menu = wrap ? wrap.querySelector("[data-hs-docs-menu]") : null;
            if (!menu) return;
            closeMenus();
            openMenu(openBtn, menu);
            return;
        }
        var actBtn = event.target.closest("[data-hs-docs-menu] [data-act]");
        if (actBtn) {
            var menuEl = actBtn.closest("[data-hs-docs-menu]");
            handleMenuAction(actBtn.getAttribute("data-act"), menuEl.getAttribute("data-doc-id"));
            return;
        }
        if (!event.target.closest("[data-hs-docs-menu]")) closeMenus();
        if (event.target.closest("[data-hs-docs-confirm-yes]")) {
            if (typeof confirmHandler === "function" && event.target.closest(".hs-docs-modal-layer.is-open")) {
                var btn = event.target.closest("[data-hs-docs-confirm-yes]");
                btn.disabled = true;
                state.saving = true;
                Promise.resolve().then(confirmHandler).catch(function (e) {
                    toast(e.message || "Action failed.", "error");
                }).finally(function () { state.saving = false; btn.disabled = false; });
            }
        }
    });

    document.addEventListener("click", function (event) {
        if (!state.openMenu) return;
        var active = state.openMenu;
        if (!root.isConnected) { closeMenus(); return; }
        if (active.menu.contains(event.target)) {
            var act = event.target.closest("[data-act]");
            if (act && !state.saving) {
                var id = active.menu.getAttribute("data-doc-id");
                closeMenus(true);
                handleMenuAction(act.getAttribute("data-act"), id);
            }
        } else if (!active.trigger.contains(event.target)) closeMenus();
    });

    document.addEventListener("keydown", function (event) {
        if (!root.isConnected) { closeMenus(); return; }
        if (event.key === "Escape") {
            if (state.openMenu) { closeMenus(true); event.preventDefault(); }
            else if (qs(".hs-docs-modal-layer.is-open")) { closeModals(); event.preventDefault(); }
        }
        if (event.key === "Tab") {
            var layer = qs(".hs-docs-modal-layer.is-open");
            if (layer) {
                var focusable = Array.from(layer.querySelectorAll("button:not(:disabled), input:not(:disabled):not([type=hidden]), select:not(:disabled), textarea:not(:disabled), a[href], iframe")).filter(function (el) { return el.getClientRects().length > 0; });
                if (focusable.length && event.shiftKey && document.activeElement === focusable[0]) { focusable[focusable.length - 1].focus(); event.preventDefault(); }
                else if (focusable.length && !event.shiftKey && document.activeElement === focusable[focusable.length - 1]) { focusable[0].focus(); event.preventDefault(); }
            }
        }
        if (state.openMenu && ["ArrowDown", "ArrowUp", "Home", "End"].indexOf(event.key) !== -1) {
            var buttons = Array.from(state.openMenu.menu.querySelectorAll("button:not(:disabled)"));
            var index = buttons.indexOf(document.activeElement);
            index = event.key === "Home" ? 0 : event.key === "End" ? buttons.length - 1 : (index + (event.key === "ArrowDown" ? 1 : -1) + buttons.length) % buttons.length;
            if (buttons[index]) { buttons[index].focus(); event.preventDefault(); }
        }
    });
    window.addEventListener("resize", function () { closeMenus(); });
    document.addEventListener("scroll", function (event) {
        if (state.openMenu && !state.openMenu.menu.contains(event.target)) {
            var r = state.openMenu.trigger.getBoundingClientRect();
            if (Math.abs(r.top - state.openMenu.top) > 1 || Math.abs(r.left - state.openMenu.left) > 1) closeMenus();
        }
    }, true);
    if (page) qsa("[data-hs-tab]", page).forEach(function (tab) {
        tab.addEventListener("click", function () { closeMenus(); if (tab.dataset.hsTab !== "documents") closeModals(); });
    });

    var searchTimer = null;
    var searchInput = qs("[data-hs-docs-search]");
    if (searchInput) {
        searchInput.addEventListener("input", function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () { if (state.loaded || state.busy) loadAll(); }, 320);
        });
    }
    qsa("[data-hs-docs-filter]").forEach(function (el) {
        el.addEventListener("change", function () { if (state.loaded || state.busy) loadAll(); });
    });

    var mainForm = qs("[data-hs-docs-form]");
    if (mainForm) {
        mainForm.addEventListener("submit", submitDocForm);
        mainForm.addEventListener("change", function (e) {
            if (e.target && e.target.name === "visibility") toggleVisibilityFields(mainForm);
        });
    }
    var versionForm = qs("[data-hs-docs-version-form]");
    if (versionForm) versionForm.addEventListener("submit", submitVersionForm);

    qsa("[data-hs-docs-modal]").forEach(function (layer) {
        layer.addEventListener("click", function (e) {
            if (e.target === layer) closeModals();
        });
    });

    loadAudienceOptions();
    if (panel.classList.contains("active")) ensureLoaded();
    if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: root.querySelectorAll("[data-lucide]") });
})();
</script>
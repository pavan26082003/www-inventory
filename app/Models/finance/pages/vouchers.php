<?php
$voucherRowsUrl = site_url('finance/vouchers/rows');
$voucherShowUrl = site_url('finance/vouchers/show');
$voucherDetailUrl = site_url('finance/vouchers/detail');
$voucherSaveUrl = site_url('finance/vouchers/save');
$voucherDeleteUrl = site_url('finance/vouchers/delete');
$voucherAccountsUrl = site_url('finance/vouchers/accounts');
$voucherPostUrl = site_url('finance/vouchers/post');
$voucherReverseUrl = site_url('finance/vouchers/reverse');
$voucherImportsUrl = site_url('finance/vouchers/imports');
$voucherImportUploadUrl = site_url('finance/vouchers/import-upload');
$voucherImportFileUrl = site_url('finance/vouchers/import-file');
$voucherImportRejectUrl = site_url('finance/vouchers/import-reject');
$financeAuthQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$glPageUrl = site_url('finance/page/general-ledger');
?>
<section class="finance-page fincore-voucher-page" data-voucher-page data-finance-auth-query="<?= esc($financeAuthQuery) ?>" data-gl-page-url="<?= esc($glPageUrl) ?>">
    <style>
        .fincore-voucher-page {
            --vc-card: var(--erp-surface);
            --vc-card-soft: var(--erp-surface-soft);
            --vc-text: var(--erp-text);
            --vc-text-soft: var(--erp-text-soft);
            --vc-muted: var(--erp-muted);
            --vc-muted-2: var(--erp-muted-2);
            --vc-line: var(--erp-line);
            --vc-line-strong: var(--erp-line-strong);
            --vc-control: var(--erp-control-border);
            --vc-primary: var(--erp-action-primary-bg, var(--erp-primary-dark));
            --vc-primary-text: var(--erp-action-primary-text, var(--erp-white));
            --vc-primary-border: var(--erp-action-primary-border, var(--erp-primary-dark));
            --vc-secondary: var(--erp-action-secondary-bg, var(--erp-surface));
            --vc-secondary-text: var(--erp-action-secondary-text, var(--erp-text));
            --vc-secondary-border: var(--erp-action-secondary-border, var(--erp-control-border));
            --vc-hover: var(--erp-action-hover-bg, var(--erp-surface-soft));
            --vc-info: var(--erp-info);
            --vc-info-soft: var(--erp-info-soft);
            --vc-success: var(--erp-success);
            --vc-success-soft: var(--erp-success-soft);
            --vc-warning: var(--erp-warning);
            --vc-warning-soft: var(--erp-warning-soft);
            --vc-danger: var(--erp-danger);
            --vc-danger-soft: var(--erp-danger-soft);
            --vc-violet: var(--erp-violet);
            --vc-violet-soft: var(--erp-violet-soft);
            --vc-radius: var(--erp-radius-md);
            --vc-radius-sm: var(--erp-radius-sm);
            --vc-shadow: var(--erp-shadow-sm);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--vc-text);
            display: grid;
            gap: 12px;
        }
        .fincore-voucher-page *,
        .fincore-voucher-page *::before,
        .fincore-voucher-page *::after { box-sizing: border-box; }
        .fincore-voucher-page button,
        .fincore-voucher-page input,
        .fincore-voucher-page select,
        .fincore-voucher-page textarea { font: inherit; }
        .fincore-voucher-page button { cursor: pointer; }
        .vc-card {
            background: var(--vc-card);
            border: 1px solid var(--vc-line);
            border-radius: var(--vc-radius);
            box-shadow: var(--vc-shadow);
        }
        .vc-title-bar {
            min-height: 72px;
            padding: 16px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .vc-title-copy { min-width: 0; }
        .vc-title-copy strong {
            display: block;
            margin: 0;
            color: var(--vc-text);
            font-size: 18px;
            line-height: 1.15;
            font-weight: 650;
            letter-spacing: -0.02em;
        }
        .vc-title-copy span {
            display: block;
            margin-top: 6px;
            color: var(--vc-muted);
            font-size: 11.5px;
            line-height: 1.35;
            font-weight: 550;
        }
        .vc-top-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }
        .vc-btn,
        .vc-primary-btn,
        .vc-icon-btn {
            border: 1px solid var(--vc-secondary-border);
            background: var(--vc-secondary);
            color: var(--vc-secondary-text);
            border-radius: var(--vc-radius-sm);
            min-height: 34px;
            padding: 8px 11px;
            font-size: 11px;
            line-height: 1;
            font-weight: 650;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            transition: 0.16s ease;
        }
        .vc-btn:hover,
        .vc-icon-btn:hover {
            background: var(--vc-hover);
            border-color: var(--vc-line-strong);
            color: var(--vc-text);
        }
        .vc-primary-btn {
            background: var(--vc-primary);
            border-color: var(--vc-primary-border);
            color: var(--vc-primary-text);
            box-shadow: none;
        }
        .vc-primary-btn:hover { filter: brightness(0.98); }
        .vc-btn svg,
        .vc-primary-btn svg,
        .vc-icon-btn svg,
        .vc-btn i,
        .vc-primary-btn i,
        .vc-icon-btn i {
            width: 14px;
            height: 14px;
            stroke-width: 2.2;
        }
        .vc-primary-btn svg,
        .vc-primary-btn i {
            color: var(--vc-primary-text);
            stroke: currentColor;
        }
        .vc-icon-btn {
            width: 32px;
            height: 32px;
            padding: 0;
        }
        .vc-danger-btn:hover {
            color: var(--vc-danger);
            border-color: var(--vc-danger);
            background: var(--vc-danger-soft);
        }
        .vc-filters {
            display: grid;
            grid-template-columns: minmax(260px, 1.7fr) repeat(4, minmax(130px, 0.75fr));
            gap: 8px;
            align-items: center;
            padding: 10px;
        }
        .vc-search-wrap { position: relative; min-width: 0; }
        .vc-search-wrap i,
        .vc-search-wrap svg {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 15px;
            height: 15px;
            color: var(--vc-muted);
        }
        .vc-search,
        .vc-input,
        .vc-select,
        .vc-textarea {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--vc-control);
            background: var(--vc-card);
            color: var(--vc-text);
            border-radius: var(--vc-radius-sm);
            min-height: 36px;
            padding: 8px 10px;
            font-size: 11.5px;
            line-height: 1.25;
            font-weight: 600;
            outline: none;
        }
        .vc-search { padding-left: 32px; }
        .vc-textarea { min-height: 88px; resize: vertical; line-height: 1.45; }
        .vc-search:focus,
        .vc-input:focus,
        .vc-select:focus,
        .vc-textarea:focus {
            border-color: var(--vc-info);
            box-shadow: 0 0 0 3px var(--vc-info-soft);
        }
        .vc-kpi-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            width: 100%;
            margin-bottom: 14px;
        }
        .vc-kpi {
            min-height: 118px;
            padding: 16px 14px 12px;
            display: grid;
            grid-template-columns: 40px minmax(0, 1fr);
            align-items: start;
            gap: 12px;
            overflow: hidden;
            border: 1px solid rgba(124, 58, 237, .10);
            background: linear-gradient(180deg, rgba(255,255,255,.98) 0%, rgba(250,248,255,.88) 100%);
            border-radius: 18px;
            box-shadow: 0 14px 34px rgba(61, 48, 122, .07);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .vc-kpi:hover { transform: translateY(-2px); border-color: rgba(124, 58, 237, .28); box-shadow: 0 20px 44px rgba(124, 58, 237, .12); }
        .vc-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--vc-violet);
            background: linear-gradient(135deg, rgba(124,58,237,.13), rgba(124,58,237,.055));
        }
        .vc-kpi-icon i,
        .vc-kpi-icon svg { width: 19px; height: 19px; }
        .vc-kpi-copy { min-width: 0; }
        .vc-kpi-copy small {
            display: block;
            color: #34405d;
            font-size: 10px;
            line-height: 1.15;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 7px;
        }
        .vc-kpi-copy strong {
            display: block;
            color: #08132c;
            font-size: 20px;
            line-height: 1.08;
            font-weight: 700;
            letter-spacing: -0.03em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .vc-kpi-copy em {
            display: block;
            margin-top: 8px;
            color: var(--vc-success);
            font-style: normal;
            font-size: 10px;
            font-weight: 650;
        }
        .vc-record-detail { margin-top: 12px; overflow: hidden; display: none; border: 1px solid var(--vc-info); background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .vc-record-detail.is-visible { display: block; animation: vcDetailIn .22s ease; }
        @keyframes vcDetailIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        .vc-record-body { padding: 0 14px 14px; display: grid; gap: 12px; }
        .vc-record-counts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .vc-record-count { border: 1px solid var(--vc-line); border-radius: 14px; background: #fff; padding: 10px 12px; }
        .vc-record-count small { display: block; color: var(--vc-muted); font-size: 9px; font-weight: 650; text-transform: uppercase; }
        .vc-record-count strong { display: block; margin-top: 5px; color: var(--vc-text); font-size: 16px; font-weight: 700; }
        .vc-record-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .vc-record-meta-item { border: 1px solid var(--vc-line); border-radius: 12px; background: #fff; padding: 10px 12px; }
        .vc-record-meta-item small { display: block; color: var(--vc-muted); font-size: 9px; font-weight: 650; text-transform: uppercase; margin-bottom: 4px; }
        .vc-record-meta-item span { display: block; color: var(--vc-text); font-size: 11.5px; font-weight: 650; line-height: 1.35; word-break: break-word; }
        .vc-record-flow { display: grid; gap: 8px; }
        .vc-flow-step { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; gap: 10px; align-items: start; border: 1px solid var(--vc-line); border-radius: 12px; background: #fff; padding: 10px 12px; }
        .vc-flow-step-num { width: 28px; height: 28px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; background: var(--vc-info-soft); color: var(--vc-info); }
        .vc-flow-step.is-done .vc-flow-step-num { background: var(--vc-success-soft); color: var(--vc-success); }
        .vc-flow-step.is-warning .vc-flow-step-num { background: var(--vc-warning-soft); color: var(--vc-warning); }
        .vc-flow-step.is-pending .vc-flow-step-num { background: #f1f5f9; color: #64748b; }
        .vc-flow-step strong { display: block; font-size: 11.5px; font-weight: 700; }
        .vc-flow-step p { margin: 3px 0 0; color: var(--vc-muted); font-size: 10.5px; font-weight: 550; line-height: 1.35; }
        .vc-flow-step time { color: #64748b; font-size: 10px; font-weight: 650; white-space: nowrap; }
        .vc-record-section-title { padding: 0 2px; font-size: 11.5px; font-weight: 700; color: var(--vc-text); }
        .vc-table tbody tr.vc-row-selectable { cursor: pointer; transition: background .15s ease; }
        .vc-table tbody tr.vc-row-selectable:hover { background: rgba(124, 58, 237, .04); }
        .vc-table tbody tr.vc-row-selectable.is-selected { background: var(--vc-violet-soft); box-shadow: inset 3px 0 0 var(--vc-violet); }
        .vc-gl-link { display: inline-flex; align-items: center; gap: 6px; margin-top: 8px; font-size: 11px; font-weight: 650; color: var(--vc-info); text-decoration: none; }
        .vc-detail-panel { display: none !important; }
        .vc-main-panel { overflow: hidden; }
        .vc-panel-head {
            padding: 12px 14px;
            border-bottom: 1px solid var(--vc-line);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .vc-section-title strong {
            display: block;
            color: var(--vc-text);
            font-size: 13px;
            line-height: 1.2;
            font-weight: 650;
        }
        .vc-section-title span {
            display: block;
            margin-top: 4px;
            color: var(--vc-muted);
            font-size: 10.5px;
            line-height: 1.3;
            font-weight: 550;
        }
        .vc-tabs {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
            padding: 10px 14px;
            border-bottom: 1px solid var(--vc-line);
            background: var(--vc-card);
        }
        .vc-tab {
            flex: 0 0 auto;
            border: 1px solid var(--vc-line);
            background: var(--vc-card);
            color: var(--vc-text-soft);
            border-radius: var(--vc-radius-sm);
            min-height: 32px;
            padding: 7px 10px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 10.5px;
            font-weight: 650;
            white-space: nowrap;
            transition: 0.16s ease;
        }
        .vc-tab i,
        .vc-tab svg { width: 14px; height: 14px; }
        .vc-tab:hover,
        .vc-tab.is-active {
            background: var(--vc-info-soft);
            border-color: var(--vc-info);
            color: var(--vc-info);
        }
        .vc-tab small {
            min-width: 18px;
            min-height: 18px;
            padding: 2px 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: var(--vc-card-soft);
            color: inherit;
            font-size: 9px;
            font-weight: 650;
        }
        .vc-table-wrap { width: 100%; overflow-x: auto; padding: 0; }
        .vc-table {
            width: 100%;
            min-width: 900px;
            border-collapse: separate;
            border-spacing: 0;
        }
        .vc-table th,
        .vc-table td {
            border-bottom: 1px solid var(--vc-line);
            padding: 11px 10px;
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
        }
        .vc-table th {
            color: var(--vc-muted);
            background: var(--vc-card-soft);
            font-size: 10px;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: 0.035em;
        }
        .vc-table td {
            color: var(--vc-text);
            font-size: 11.5px;
            font-weight: 550;
        }
        .vc-table tbody tr:hover { background: var(--vc-card-soft); }
        .vc-voucher-no { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
        .vc-voucher-no strong { color: var(--vc-text); font-size: 11.5px; font-weight: 650; }
        .vc-voucher-no span { color: var(--vc-muted); font-size: 9.5px; font-weight: 550; }
        .vc-amount { color: var(--vc-text); font-weight: 650; white-space: nowrap; }
        .vc-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 23px;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 650;
            text-transform: capitalize;
            white-space: nowrap;
            border: 1px solid var(--vc-line);
            background: var(--vc-card-soft);
            color: var(--vc-text-soft);
        }
        .vc-badge.posted { color: var(--vc-success); background: var(--vc-success-soft); border-color: var(--vc-success); }
        .vc-badge.draft { color: var(--vc-warning); background: var(--vc-warning-soft); border-color: var(--vc-warning); }
        .vc-badge.cancelled,
        .vc-badge.rejected,
        .vc-badge.failed,
        .vc-badge.reversed { color: var(--vc-danger); background: var(--vc-danger-soft); border-color: var(--vc-danger); }
        .vc-badge.review_pending,
        .vc-badge.uploaded,
        .vc-badge.extracted { color: var(--vc-info); background: var(--vc-info-soft); border-color: var(--vc-info); }
        .vc-badge.draft_created { color: var(--vc-violet); background: var(--vc-violet-soft); border-color: var(--vc-violet); }
        .vc-row-actions { display: flex; justify-content: flex-end; align-items: center; gap: 6px; }
        .vc-empty {
            padding: 34px 16px;
            text-align: center;
            color: var(--vc-muted);
            font-size: 11.5px;
            font-weight: 600;
        }
        .vc-empty i,
        .vc-empty svg { width: 24px; height: 24px; display: block; margin: 0 auto 10px; color: var(--vc-muted-2); }
        .vc-hidden { display: none !important; }
        .vc-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 70;
            display: grid;
            place-items: center;
            padding: 18px;
            background: var(--erp-overlay);
        }
        .vc-modal-backdrop[hidden] { display: none !important; }
        .vc-modal {
            width: min(980px, 96vw);
            max-height: 90vh;
            overflow: hidden;
            background: var(--vc-card);
            border: 1px solid var(--vc-line);
            border-radius: var(--vc-radius);
            box-shadow: var(--erp-shadow-lg);
            display: flex;
            flex-direction: column;
        }
        .vc-modal-head {
            padding: 14px 16px;
            border-bottom: 1px solid var(--vc-line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
        }
        .vc-modal-head strong { display: block; color: var(--vc-text); font-size: 14px; font-weight: 650; }
        .vc-modal-head span { display: block; margin-top: 4px; color: var(--vc-muted); font-size: 11px; font-weight: 550; }
        .vc-modal-body { padding: 16px; overflow: auto; }
        .vc-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .vc-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
        .vc-field label { color: var(--vc-muted); font-size: 11px; font-weight: 650; }
        .vc-field.full { grid-column: 1 / -1; }
        .vc-normal-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; grid-column: 1 / -1; }
        .vc-journal-box { grid-column: 1 / -1; border: 1px solid var(--vc-line); border-radius: var(--vc-radius); overflow: hidden; background: var(--vc-card); }
        .vc-journal-head { padding: 11px 12px; border-bottom: 1px solid var(--vc-line); background: var(--vc-card-soft); display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .vc-journal-head strong { font-size: 12px; font-weight: 650; color: var(--vc-text); }
        .vc-journal-lines { display: grid; gap: 8px; padding: 12px; }
        .vc-journal-row { display: grid; grid-template-columns: minmax(160px,1.2fr) minmax(150px,1fr) 110px 110px 36px; gap: 8px; align-items: center; }
        .vc-form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
        .vc-import-context {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px;
            border: 1px solid var(--vc-info);
            background: var(--vc-info-soft);
            border-radius: var(--vc-radius);
        }
        .vc-import-context strong { display: block; font-size: 12px; font-weight: 650; color: var(--vc-info); margin-bottom: 3px; }
        .vc-import-context span { display: block; color: var(--vc-muted); font-size: 10.5px; font-weight: 600; word-break: break-word; }
        .vc-import-warning { color: var(--vc-warning) !important; }
        .vc-import-context-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
        .vc-upload-box { grid-column: 1 / -1; border: 1px dashed var(--vc-info); background: var(--vc-info-soft); border-radius: var(--vc-radius); padding: 14px; }
        .vc-upload-note { display: block; margin-top: 8px; color: var(--vc-muted); font-size: 11px; font-weight: 600; }
        .vc-toast {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 90;
            display: none;
            max-width: min(380px, calc(100vw - 44px));
            border: 1px solid var(--vc-info);
            background: var(--vc-card);
            color: var(--vc-text);
            border-radius: var(--vc-radius);
            box-shadow: var(--erp-shadow-lg);
            padding: 11px 13px;
            font-size: 12px;
            font-weight: 650;
        }
        .vc-toast.is-visible { display: block; }
        @media (max-width: 1180px) {
            .vc-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .vc-search-wrap { grid-column: 1 / -1; }
            .vc-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 760px) {
            .vc-title-bar { align-items: flex-start; flex-direction: column; }
            .vc-top-actions { width: 100%; justify-content: flex-start; }
            .vc-filters,
            .vc-kpi-row,
            .vc-form-grid,
            .vc-normal-fields { grid-template-columns: 1fr; }
            .vc-journal-row { grid-template-columns: 1fr; border: 1px solid var(--vc-line); border-radius: var(--vc-radius); padding: 10px; }
            .vc-modal { width: 100%; max-height: 92vh; }
            .vc-btn,
            .vc-primary-btn { width: 100%; }
        }
    </style>


    <div class="vc-toast" data-vc-toast></div>

    <div class="vc-head">
        <div class="vc-title">
            <h1>Vouchers</h1>
            <p>Create, import, draft and post accounting vouchers to the General Ledger.</p>
        </div>
        <div class="vc-top-actions">
            <button class="vc-btn" type="button" data-vc-action="export"><i data-lucide="download"></i> Export</button>
            <button class="vc-btn" type="button" data-vc-action="open-import"><i data-lucide="upload-cloud"></i> Import Voucher</button>
            <button class="vc-primary-btn" type="button" data-vc-action="create"><i data-lucide="plus"></i> Add Voucher</button>
        </div>
    </div>

    <div class="vc-kpi-row" data-vc-kpis></div>

    <div class="vc-filters vc-card">
        <div class="vc-search-wrap"><i data-lucide="search"></i><input class="vc-search" type="search" placeholder="Search voucher no, party, reference, mode, narration..." data-vc-search></div>
        <select class="vc-select" data-vc-filter="status">
            <option value="all">All Status</option>
            <option value="draft">Draft</option>
            <option value="posted">Posted</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <select class="vc-select" data-vc-filter="period">
            <option value="all">All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
        </select>
        <select class="vc-select" data-vc-filter="mode">
            <option value="all">All Modes</option>
            <option value="Cash">Cash</option>
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="UPI">UPI</option>
            <option value="Cheque">Cheque</option>
            <option value="Card">Card</option>
            <option value="Journal">Journal</option>
            <option value="Internal Transfer">Internal Transfer</option>
        </select>
        <select class="vc-select" data-vc-filter="sort">
            <option value="newest">Newest First</option>
            <option value="oldest">Oldest First</option>
            <option value="amount_high">Amount High</option>
            <option value="amount_low">Amount Low</option>
        </select>
    </div>

    <article class="vc-detail-panel vc-hidden" data-vc-detail></article>

    <article class="vc-card vc-main-panel">
        <div class="vc-panel-head">
            <div class="vc-section-title"><strong data-vc-active-title>Payment Vouchers</strong><span data-vc-active-subtitle>Loading from finance database...</span></div>
            <div class="vc-top-actions"><button class="vc-btn" type="button" data-vc-action="clear-filters"><i data-lucide="filter-x"></i> Clear Filters</button></div>
        </div>
        <div class="vc-tabs" data-vc-tabs></div>
        <div class="vc-table-wrap" data-vc-table></div>
        <article class="vc-card vc-record-detail" data-vc-record-detail>
            <div class="vc-panel-head">
                <div class="vc-section-title">
                    <strong data-vc-record-title>Voucher Detail</strong>
                    <span data-vc-record-subtitle>Click a voucher row to see lines and General Ledger posting.</span>
                </div>
                <button class="vc-btn" type="button" data-vc-action="clear-record"><i data-lucide="x"></i>Close</button>
            </div>
            <div class="vc-record-body" data-vc-record-body></div>
        </article>
    </article>

    <div class="vc-modal-backdrop" data-vc-modal hidden>
        <form class="vc-modal" data-vc-form>
            <div class="vc-modal-head">
                <div><strong data-vc-modal-title>Add Payment Voucher</strong><span data-vc-modal-subtitle>Save as draft or post directly to create General Ledger entries.</span></div>
                <button class="vc-icon-btn" type="button" data-vc-action="close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="vc-modal-body">
                <input type="hidden" name="id" value="">
                <input type="hidden" name="voucher_type" value="payment">
                <input type="hidden" name="import_id" value="">
                <input type="hidden" name="source_module" value="">
                <input type="hidden" name="source_type" value="">
                <input type="hidden" name="source_id" value="">

                <div class="vc-form-grid">
                    <div class="vc-import-context vc-hidden" data-vc-import-context>
                        <div>
                            <strong>Imported file attached</strong>
                            <span data-vc-import-name>-</span>
                            <span class="vc-import-warning" data-vc-import-warning></span>
                        </div>
                        <div class="vc-import-context-actions">
                            <a class="vc-btn" href="#" target="_blank" rel="noopener" data-vc-import-open><i data-lucide="external-link"></i> Open File</a>
                            <button class="vc-btn" type="button" data-vc-action="clear-import"><i data-lucide="unlink"></i> Remove Link</button>
                        </div>
                    </div>
                    <div class="vc-field">
                        <label>Voucher Date</label>
                        <input class="vc-input" type="date" name="voucher_date">
                    </div>
                    <div class="vc-field">
                        <label>Status</label>
                        <select class="vc-select" name="status">
                            <option value="draft">Draft</option>
                            <option value="posted">Posted</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="vc-field">
                        <label>Party / Particulars</label>
                        <input class="vc-input" type="text" name="party_name" placeholder="Supplier, customer or adjustment name">
                    </div>
                    <div class="vc-field">
                        <label>Reference No</label>
                        <input class="vc-input" type="text" name="reference_no" placeholder="Bill no, invoice no, ref no">
                    </div>
                    <div class="vc-field full">
                        <label>Payment Mode</label>
                        <select class="vc-select" name="payment_mode">
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="UPI">UPI</option>
                            <option value="Cheque">Cheque</option>
                            <option value="Card">Card</option>
                            <option value="Journal">Journal</option>
                            <option value="Internal Transfer">Internal Transfer</option>
                        </select>
                    </div>

                    <div class="vc-normal-fields" data-vc-normal-fields>
                        <div class="vc-field">
                            <label data-vc-debit-label>Debit Account</label>
                            <input class="vc-input" type="text" name="debit_account_name" list="vcAccountList" placeholder="Select debit account">
                        </div>
                        <div class="vc-field">
                            <label data-vc-credit-label>Credit Account</label>
                            <input class="vc-input" type="text" name="credit_account_name" list="vcAccountList" placeholder="Select credit account">
                        </div>
                        <div class="vc-field full">
                            <label>Amount</label>
                            <input class="vc-input" type="number" name="amount" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>

                    <div class="vc-journal-box vc-hidden" data-vc-journal-fields>
                        <div class="vc-journal-head">
                            <strong>Journal Debit / Credit Lines</strong>
                            <button class="vc-btn" type="button" data-vc-action="add-line"><i data-lucide="plus"></i> Add Line</button>
                        </div>
                        <div class="vc-journal-lines" data-vc-journal-lines></div>
                    </div>

                    <div class="vc-field full">
                        <label>Narration</label>
                        <textarea class="vc-textarea" name="narration" placeholder="Write voucher narration"></textarea>
                    </div>
                </div>

                <datalist id="vcAccountList" data-vc-account-list></datalist>

                <div class="vc-form-actions">
                    <button class="vc-btn" type="button" data-vc-action="reset-form">Reset</button>
                    <button class="vc-btn" type="button" data-vc-action="save-draft"><i data-lucide="save"></i> Save Draft</button>
                    <button class="vc-primary-btn" type="button" data-vc-action="save-post"><i data-lucide="send"></i> Post to General Ledger</button>
                </div>
            </div>
        </form>
    </div>

    <div class="vc-modal-backdrop" data-vc-import-modal hidden>
        <form class="vc-modal" data-vc-import-form enctype="multipart/form-data">
            <div class="vc-modal-head">
                <div><strong>Import Voucher</strong><span>Upload Excel, CSV, PDF, image or document. The voucher form will open directly for human review.</span></div>
                <button class="vc-icon-btn" type="button" data-vc-action="close-import"><i data-lucide="x"></i></button>
            </div>
            <div class="vc-modal-body">
                <div class="vc-form-grid">
                    <div class="vc-field">
                        <label>Import Type</label>
                        <select class="vc-select" name="import_type" required>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                            <option value="pdf">PDF</option>
                            <option value="image">Photo / Image</option>
                            <option value="word">Word Document</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="vc-field">
                        <label>Voucher Type</label>
                        <select class="vc-select" name="voucher_type">
                            <option value="">Auto / Decide Later</option>
                            <option value="payment">Payment Voucher</option>
                            <option value="receipt">Receipt Voucher</option>
                            <option value="journal">Journal Voucher</option>
                            <option value="contra">Contra Voucher</option>
                        </select>
                    </div>
                    <div class="vc-field vc-upload-box">
                        <label>Upload File</label>
                        <input class="vc-input" type="file" name="voucher_file" required accept=".xlsx,.xls,.csv,.pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.txt">
                        <span class="vc-upload-note">Allowed: Excel, CSV, PDF, image, Word and TXT files. Maximum 12 MB.</span>
                    </div>
                    <div class="vc-field full">
                        <label>Import Notes</label>
                        <textarea class="vc-textarea" name="review_notes" placeholder="Example: Vendor payment voucher for June. These notes will be copied into the voucher narration."></textarea>
                    </div>
                </div>
                <div class="vc-form-actions">
                    <button class="vc-btn" type="button" data-vc-action="close-import">Cancel</button>
                    <button class="vc-primary-btn" type="submit"><i data-lucide="upload"></i> Upload & Fill Voucher Form</button>
                </div>
            </div>
        </form>
    </div>


    <script>
    (function () {
        var root = document.currentScript ? document.currentScript.closest('[data-voucher-page]') : document.querySelector('[data-voucher-page]');
        if (!root || root.dataset.voucherReady === '1') return;
        root.dataset.voucherReady = '1';

        var urls = {
            rows: <?php echo json_encode($voucherRowsUrl); ?>,
            show: <?php echo json_encode($voucherShowUrl); ?>,
            detail: <?php echo json_encode($voucherDetailUrl); ?>,
            save: <?php echo json_encode($voucherSaveUrl); ?>,
            del: <?php echo json_encode($voucherDeleteUrl); ?>,
            post: <?php echo json_encode($voucherPostUrl); ?>,
            reverse: <?php echo json_encode($voucherReverseUrl); ?>,
            accounts: <?php echo json_encode($voucherAccountsUrl); ?>,
            imports: <?php echo json_encode($voucherImportsUrl); ?>,
            importUpload: <?php echo json_encode($voucherImportUploadUrl); ?>,
            importFile: <?php echo json_encode($voucherImportFileUrl); ?>,
            importReject: <?php echo json_encode($voucherImportRejectUrl); ?>
        };

        var glPageUrl = root.getAttribute('data-gl-page-url') || '';
        var meta = {
            payment: { title:'Payment Vouchers', modal:'Payment Voucher', icon:'wallet-cards', subtitle:'Money paid to vendors, employees, expenses or other parties.', debit:'Paid To / Expense / Vendor Account', credit:'Cash / Bank Account', mode:'Bank Transfer', flow:'Debit expense/vendor and credit cash or bank.' },
            receipt: { title:'Receipt Vouchers', modal:'Receipt Voucher', icon:'receipt', subtitle:'Money received from customers, income, advances or other parties.', debit:'Cash / Bank Account', credit:'Received From / Customer / Income Account', mode:'UPI', flow:'Debit cash or bank and credit customer/income account.' },
            journal: { title:'Journal Vouchers', modal:'Journal Voucher', icon:'book-open-check', subtitle:'Manual debit and credit adjustments without direct cash movement.', debit:'Debit Account', credit:'Credit Account', mode:'Journal', flow:'Total debit must always equal total credit.' },
            contra: { title:'Contra Vouchers', modal:'Contra Voucher', icon:'repeat-2', subtitle:'Internal cash-to-bank, bank-to-cash or bank-to-bank transfers.', debit:'Transfer To Account', credit:'Transfer From Account', mode:'Internal Transfer', flow:'Debit receiving cash/bank account and credit sending cash/bank account.' }
        };

        var state = { type:'payment', rows:[], accounts:[], editRow:null, selectedRowId:0, counts:{ payment:0, receipt:0, journal:0, contra:0 } };
        var form = root.querySelector('[data-vc-form]');
        var modal = root.querySelector('[data-vc-modal]');
        var importModal = root.querySelector('[data-vc-import-modal]');
        var importForm = root.querySelector('[data-vc-import-form]');
        var journalLines = root.querySelector('[data-vc-journal-lines]');
        var debounceTimer = null;

        function el(selector) { return root.querySelector(selector); }
        function els(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }
        function esc(value) { return String(value === null || value === undefined ? '' : value).replace(/[&<>'"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
        function icon(name) { return '<i data-lucide="' + esc(name) + '"></i>'; }
        function refreshIcons() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
        function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
        function money(value) {
            if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                return FinERP.formatMoney(value, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            }
            var num = Number(value || 0);
            return '₹' + num.toLocaleString('en-IN', { maximumFractionDigits: 2, minimumFractionDigits: 0 });
        }
        function toast(message) { var box = el('[data-vc-toast]'); if (!box) return; box.textContent = message; box.classList.add('is-visible'); window.setTimeout(function(){ box.classList.remove('is-visible'); }, 2600); }

        function apiUrl(base, params) {
            var url = new URL(base, window.location.origin);
            var auth = root.getAttribute('data-finance-auth-query') || '';
            if (auth) {
                var authParams = new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth);
                authParams.forEach(function (value, key) { url.searchParams.set(key, value); });
            }
            Object.keys(params || {}).forEach(function (key) {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    url.searchParams.set(key, params[key]);
                }
            });
            return url.toString();
        }

        function buildModulePageUrl(base, params) {
            var url = new URL(base, window.location.origin);
            var auth = root.getAttribute('data-finance-auth-query') || '';
            if (auth) {
                var authParams = new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth);
                authParams.forEach(function (value, key) { url.searchParams.set(key, value); });
            }
            ['company_id', 'branch_id', 'fiscal_year'].forEach(function (key) {
                var value = new URLSearchParams(window.location.search).get(key);
                if (value) { url.searchParams.set(key, value); }
            });
            Object.keys(params || {}).forEach(function (key) {
                if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
                    url.searchParams.set(key, params[key]);
                }
            });
            return url.toString();
        }

        function readVoucherDeepLink() {
            var params = new URLSearchParams(window.location.search);
            return {
                voucherId: Number(params.get('voucher_id') || 0),
                voucherType: String(params.get('voucher_type') || '').toLowerCase()
            };
        }

        function applyVoucherDeepLink() {
            var link = readVoucherDeepLink();
            if (!link.voucherId) { return Promise.resolve(); }

            function openLinkedVoucher() {
                renderTabs();
                return loadRows().then(function () {
                    loadVoucherDetail(link.voucherId);
                });
            }

            if (['payment', 'receipt', 'journal', 'contra'].indexOf(link.voucherType) >= 0) {
                state.type = link.voucherType;
                return openLinkedVoucher();
            }

            return fetchJson(urls.show + '/' + encodeURIComponent(link.voucherId)).then(function (json) {
                var row = json.data || {};
                if (row.voucher_type) { state.type = row.voucher_type; }
                return openLinkedVoucher();
            }).catch(function () {
                return openLinkedVoucher();
            });
        }

        function fetchJson(url, options, queryParams) {
            options = options || {};
            options.headers = options.headers || {};
            options.headers['X-Requested-With'] = 'XMLHttpRequest';
            options.headers['Accept'] = 'application/json';
            return fetch(apiUrl(url, queryParams || {}), options).then(function (response) {
                return response.text().then(function (text) {
                    var json;
                    try { json = JSON.parse(text); } catch (error) { throw new Error('Server returned invalid JSON. Check controller route or PHP error.'); }
                    var ok = json && (json.success === true || json.status === true);
                    if (!response.ok || !ok) throw new Error(json.message || 'Request failed.');
                    return json;
                });
            });
        }

        function selected(name) { var node = el('[data-vc-filter="' + name + '"]'); return node ? node.value : ''; }
        function searchText() { var node = el('[data-vc-search]'); return node ? node.value.toLowerCase().trim() : ''; }

        function renderTabs() {
            var html = ['payment','receipt','journal','contra'].map(function (type) {
                var m = meta[type];
                return '<button class="vc-tab ' + (state.type === type ? 'is-active' : '') + '" type="button" data-vc-tab="' + type + '">' + icon(m.icon) + '<span>' + esc(m.modal) + '</span><small>' + Number(state.counts[type] || 0) + '</small></button>';
            }).join('');
            el('[data-vc-tabs]').innerHTML = html;
            refreshIcons();
        }

        function renderDetail() {
            var m = meta[state.type];
            el('[data-vc-detail]').innerHTML = '' +
                '<div class="vc-detail-title"><strong>' + esc(m.modal) + '</strong><span>' + esc(m.subtitle) + '</span></div>' +
                '<div class="vc-flow-chip"><span>Debit Side</span><strong>' + esc(m.debit) + '</strong></div>' +
                '<div class="vc-flow-chip"><span>Credit Side</span><strong>' + esc(m.credit) + '</strong></div>' +
                '<div class="vc-flow-chip"><span>Accounting Flow</span><strong>' + esc(m.flow) + '</strong></div>';
        }

        function rowsWithoutStatusFilter() {
            var rows = state.rows.slice();
            var q = searchText();
            var period = selected('period');
            var mode = selected('mode');
            var sort = selected('sort');
            var now = new Date();

            rows = rows.filter(function (row) {
                var hay = [row.voucher_no, row.voucher_date, row.party_name, row.reference_no, row.payment_mode, row.amount, row.status, row.narration].join(' ').toLowerCase();
                if (q && hay.indexOf(q) === -1) return false;
                if (mode !== 'all' && row.payment_mode !== mode) return false;
                if (period !== 'all') {
                    var d = row.voucher_date ? new Date(row.voucher_date + 'T00:00:00') : null;
                    if (!d || isNaN(d.getTime())) return false;
                    if (period === 'today' && d.toDateString() !== now.toDateString()) return false;
                    if (period === 'week') {
                        var weekAgo = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 7);
                        if (d < weekAgo || d > now) return false;
                    }
                    if (period === 'month' && (d.getMonth() !== now.getMonth() || d.getFullYear() !== now.getFullYear())) return false;
                    if (period === 'year' && d.getFullYear() !== now.getFullYear()) return false;
                }
                return true;
            });

            rows.sort(function (a, b) {
                if (sort === 'oldest') return String(a.voucher_date || '').localeCompare(String(b.voucher_date || ''));
                if (sort === 'amount_high') return Number(b.amount || 0) - Number(a.amount || 0);
                if (sort === 'amount_low') return Number(a.amount || 0) - Number(b.amount || 0);
                return String(b.voucher_date || '').localeCompare(String(a.voucher_date || '')) || Number(b.id || 0) - Number(a.id || 0);
            });

            return rows;
        }

        function filteredRows() {
            var rows = state.rows.slice();
            var q = searchText();
            var status = selected('status');
            var period = selected('period');
            var mode = selected('mode');
            var sort = selected('sort');
            var now = new Date();

            rows = rows.filter(function (row) {
                var hay = [row.voucher_no, row.voucher_date, row.party_name, row.reference_no, row.payment_mode, row.amount, row.status, row.narration].join(' ').toLowerCase();
                if (q && hay.indexOf(q) === -1) return false;
                if (status !== 'all' && row.status !== status) return false;
                if (mode !== 'all' && row.payment_mode !== mode) return false;
                if (period !== 'all') {
                    var d = row.voucher_date ? new Date(row.voucher_date + 'T00:00:00') : null;
                    if (!d || isNaN(d.getTime())) return false;
                    if (period === 'today' && d.toDateString() !== now.toDateString()) return false;
                    if (period === 'week') {
                        var weekAgo = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 7);
                        if (d < weekAgo || d > now) return false;
                    }
                    if (period === 'month' && (d.getMonth() !== now.getMonth() || d.getFullYear() !== now.getFullYear())) return false;
                    if (period === 'year' && d.getFullYear() !== now.getFullYear()) return false;
                }
                return true;
            });

            rows.sort(function (a, b) {
                if (sort === 'oldest') return String(a.voucher_date || '').localeCompare(String(b.voucher_date || ''));
                if (sort === 'amount_high') return Number(b.amount || 0) - Number(a.amount || 0);
                if (sort === 'amount_low') return Number(a.amount || 0) - Number(b.amount || 0);
                return String(b.voucher_date || '').localeCompare(String(a.voucher_date || '')) || Number(b.id || 0) - Number(a.id || 0);
            });

            return rows;
        }

        function renderKpis() {
            var statusFilter = selected('status') || 'all';
            var baseRows = rowsWithoutStatusFilter();
            var posted = 0, draft = 0, cancelled = 0, amount = 0;
            baseRows.forEach(function (row) {
                if (row.status === 'posted') posted += 1;
                if (row.status === 'draft') draft += 1;
                if (row.status === 'cancelled') cancelled += 1;
                amount += Number(row.amount || 0);
            });
            var kpis = [
                { key: 'all', label: 'Total Vouchers', value: baseRows.length, note: meta[state.type].modal + ' records', icon: 'files', color: 'purple' },
                { key: 'posted', label: 'Posted', value: posted, note: 'Synced to GL', icon: 'check-circle-2', color: 'green' },
                { key: 'draft', label: 'Draft', value: draft, note: 'Pending posting', icon: 'clock-3', color: 'orange' },
                { key: 'cancelled', label: 'Cancelled', value: cancelled, note: money(amount) + ' total', icon: 'ban', color: 'red' }
            ];
            var host = el('[data-vc-kpis]');
            if (window.FinCoreKpi && host) {
                FinCoreKpi.renderRow(host, kpis, {
                    cardClass: 'vc-kpi fc-kpi-card',
                    isActive: function (k) { return statusFilter === k.key; },
                    attrs: function (k) { return 'data-vc-action="kpi-filter" data-vc-status="' + esc(k.key) + '"'; },
                    emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                    afterRender: refreshIcons
                });
                return;
            }
            host.innerHTML = kpis.map(function (k) {
                return '<button type="button" class="vc-kpi fc-kpi-card' + (statusFilter === k.key ? ' is-active' : '') + '" data-vc-action="kpi-filter" data-vc-status="' + esc(k.key) + '">' +
                    '<span class="vc-kpi-icon fc-kpi-icon ' + esc(k.color) + '">' + icon(k.icon) + '</span>' +
                    '<span class="fc-kpi-copy"><small>' + esc(k.label) + '</small><strong>' + esc(k.value) + '</strong><em>' + esc(k.note) + '</em></span></button>';
            }).join('');
            refreshIcons();
        }

        function glStatusLabel(row) {
            if (row.status === 'posted') return 'In General Ledger';
            if (row.status === 'draft') return 'Not posted';
            if (row.status === 'cancelled') return 'Cancelled';
            return row.status || 'Unknown';
        }

        function vcTableHtml(columns, tableRows) {
            if (!tableRows || !tableRows.length) {
                return '<div class="vc-empty">No records found.</div>';
            }
            var html = '<table class="vc-table"><thead><tr>';
            columns.forEach(function (col) { html += '<th>' + esc(col) + '</th>'; });
            html += '</tr></thead><tbody>';
            tableRows.forEach(function (row) {
                html += '<tr>';
                columns.forEach(function (col) {
                    var val = row[col];
                    if (/debit|credit|amount/i.test(col) && val !== '' && val !== null && val !== undefined) {
                        html += '<td><span class="vc-amount">' + money(val) + '</span></td>';
                    } else if (/status|match/i.test(col)) {
                        html += '<td><span class="vc-badge ' + esc(String(val || '').toLowerCase()) + '">' + esc(val) + '</span></td>';
                    } else {
                        html += '<td>' + esc(val) + '</td>';
                    }
                });
                html += '</tr>';
            });
            html += '</tbody></table>';
            return html;
        }

        function clearVoucherDetail() {
            state.selectedRowId = 0;
            var panel = el('[data-vc-record-detail]');
            if (panel) panel.classList.remove('is-visible');
            var body = el('[data-vc-record-body]');
            if (body) body.innerHTML = '';
            els('.vc-row-selectable.is-selected').forEach(function (row) { row.classList.remove('is-selected'); });
        }

        function loadVoucherDetail(id) {
            id = Number(id || 0);
            if (!id) { clearVoucherDetail(); return; }
            state.selectedRowId = id;
            renderTable();
            var panel = el('[data-vc-record-detail]');
            var body = el('[data-vc-record-body]');
            if (panel) panel.classList.add('is-visible');
            if (body) body.innerHTML = '<div class="vc-empty">' + icon('loader-circle') + 'Loading voucher detail...</div>';
            refreshIcons();
            fetchJson(urls.detail + '/' + encodeURIComponent(id)).then(function (json) {
                renderVoucherDetail(json.data || {});
                window.setTimeout(function () {
                    var row = root.querySelector('[data-vc-row-id="' + state.selectedRowId + '"]');
                    if (row) { row.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
                }, 120);
            }).catch(function (error) {
                if (body) body.innerHTML = '<div class="vc-empty">' + icon('triangle-alert') + esc(error.message) + '</div>';
                refreshIcons();
            });
        }

        function renderVoucherDetail(detail) {
            var panel = el('[data-vc-record-detail]');
            var body = el('[data-vc-record-body]');
            if (!panel || !body || !detail || !detail.title) {
                clearVoucherDetail();
                return;
            }
            el('[data-vc-record-title]').textContent = detail.title || 'Voucher Detail';
            el('[data-vc-record-subtitle]').textContent = detail.subtitle || '';

            var html = '';
            if (detail.counts && detail.counts.length) {
                html += '<div class="vc-record-counts">' + detail.counts.map(function (item) {
                    return '<div class="vc-record-count"><small>' + esc(item.label) + '</small><strong>' + esc(item.value) + '</strong></div>';
                }).join('') + '</div>';
            }
            if (detail.creation_flow && detail.creation_flow.length) {
                html += '<div class="vc-record-section-title">Voucher to General Ledger flow</div><div class="vc-record-flow">' + detail.creation_flow.map(function (step) {
                    var statusClass = 'is-' + (step.status || 'pending');
                    return '<div class="vc-flow-step ' + statusClass + '"><span class="vc-flow-step-num">' + esc(step.step) + '</span><div><strong>' + esc(step.label) + '</strong><p>' + esc(step.detail) + '</p></div><time>' + esc(step.at || '') + '</time></div>';
                }).join('') + '</div>';
            }
            if (detail.meta && detail.meta.length) {
                html += '<div class="vc-record-section-title">Voucher summary</div><div class="vc-record-meta">' + detail.meta.map(function (item) {
                    return '<div class="vc-record-meta-item"><small>' + esc(item.label) + '</small><span>' + esc(item.value) + '</span></div>';
                }).join('') + '</div>';
            }
            if (detail.voucher_lines && detail.voucher_lines.length) {
                html += '<div class="vc-record-section-title">Voucher lines (' + detail.voucher_lines.length + ')</div>';
                html += vcTableHtml(detail.voucher_line_columns || Object.keys(detail.voucher_lines[0] || {}), detail.voucher_lines);
            }
            if (detail.ledger_entries && detail.ledger_entries.length) {
                html += '<div class="vc-record-section-title">General Ledger rows (' + detail.ledger_entries.length + ')</div>';
                html += vcTableHtml(detail.ledger_columns || Object.keys(detail.ledger_entries[0] || {}), detail.ledger_entries);
            }
            if (glPageUrl && detail.voucher_id) {
                var glParams = { tab: 'ledger', voucher_id: detail.voucher_id };
                if (detail.ledger_entry_id) { glParams.record_id = detail.ledger_entry_id; }
                html += '<a class="vc-gl-link" href="' + esc(buildModulePageUrl(glPageUrl, glParams)) + '">' + icon('book-open-check') + ' View in General Ledger</a>';
            }
            body.innerHTML = html;
            panel.classList.add('is-visible');
            refreshIcons();
        }

        function renderTable() {
            var rows = filteredRows();
            el('[data-vc-active-title]').textContent = meta[state.type].title;
            el('[data-vc-active-subtitle]').textContent = rows.length + ' records shown from finance database.';

            if (!rows.length) {
                el('[data-vc-table]').innerHTML = '<div class="vc-empty">' + icon('database') + 'No vouchers found for the selected filters.</div>';
                refreshIcons();
                return;
            }

            el('[data-vc-table]').innerHTML = '' +
                '<table class="vc-table"><thead><tr>' +
                '<th>Voucher</th><th>Date</th><th>Party / Particulars</th><th>Reference</th><th>Mode</th><th>Amount</th><th>Status</th><th>GL</th><th style="text-align:right;">Actions</th>' +
                '</tr></thead><tbody>' + rows.map(function (row) {
                    var rowId = Number(row.id || 0);
                    var glLabel = glStatusLabel(row);
                    var glClass = row.status === 'posted' ? 'posted' : (row.status === 'draft' ? 'draft' : String(row.status || 'draft'));
                    return '<tr class="vc-row-selectable' + (state.selectedRowId === rowId ? ' is-selected' : '') + '" data-vc-row-id="' + rowId + '" tabindex="0" role="button">' +
                        '<td><div class="vc-voucher-no"><strong>' + esc(row.voucher_no || '-') + '</strong><span>' + esc(meta[state.type].modal) + '</span></div></td>' +
                        '<td>' + esc(row.voucher_date || '-') + '</td>' +
                        '<td>' + esc(row.party_name || '-') + '</td>' +
                        '<td>' + esc(row.reference_no || '-') + '</td>' +
                        '<td>' + esc(row.payment_mode || '-') + '</td>' +
                        '<td><span class="vc-amount">' + money(row.amount) + '</span></td>' +
                        '<td><span class="vc-badge ' + esc(row.status || 'draft') + '">' + esc(row.status || 'draft') + '</span></td>' +
                        '<td><span class="vc-badge ' + esc(glClass) + '">' + esc(glLabel) + '</span></td>' +
                        '<td><div class="vc-row-actions">' +
                            (row.status === 'draft' ? '<button class="vc-icon-btn" type="button" title="Post to General Ledger" data-vc-post="' + rowId + '">' + icon('send') + '</button>' : '') +
                            (row.status === 'posted' ? '<button class="vc-icon-btn" type="button" title="Reverse voucher" data-vc-reverse="' + rowId + '">' + icon('undo-2') + '</button>' : '') +
                            (row.status !== 'posted' ? '<button class="vc-icon-btn" type="button" title="Edit" data-vc-edit="' + rowId + '">' + icon('pencil') + '</button>' : '') +
                            (row.status !== 'posted' ? '<button class="vc-icon-btn vc-danger-btn" type="button" title="Delete" data-vc-delete="' + rowId + '">' + icon('trash-2') + '</button>' : '') +
                        '</div></td>' +
                    '</tr>';
                }).join('') + '</tbody></table>';
            refreshIcons();
        }

        function renderAll() { renderTabs(); renderDetail(); renderKpis(); renderTable(); }

        function clearImportContext() {
            var box = el('[data-vc-import-context]');
            if (!box) return;
            box.classList.add('vc-hidden');
            var name = root.querySelector('[data-vc-import-name]');
            var warning = root.querySelector('[data-vc-import-warning]');
            var open = root.querySelector('[data-vc-import-open]');
            if (name) name.textContent = '-';
            if (warning) warning.textContent = '';
            if (open) open.setAttribute('href', '#');
            form.elements.import_id.value = '';
        }

        function setImportContext(importRow, fileUrl, warningText) {
            var box = el('[data-vc-import-context]');
            if (!box || !importRow) return;
            var name = root.querySelector('[data-vc-import-name]');
            var warning = root.querySelector('[data-vc-import-warning]');
            var open = root.querySelector('[data-vc-import-open]');
            var label = (importRow.import_code || 'Import') + ' • ' + (importRow.original_filename || importRow.stored_filename || 'Uploaded file');
            if (name) name.textContent = label;
            if (warning) warning.textContent = warningText || '';
            if (open) open.setAttribute('href', fileUrl || (urls.importFile + '/' + encodeURIComponent(importRow.id || '')));
            box.classList.remove('vc-hidden');
            refreshIcons();
        }

        function applyImportPrefill(prefill) {
            prefill = prefill || {};
            if (prefill.voucher_date) form.elements.voucher_date.value = prefill.voucher_date;
            if (prefill.party_name) form.elements.party_name.value = prefill.party_name;
            if (prefill.reference_no) form.elements.reference_no.value = prefill.reference_no;
            if (prefill.payment_mode) form.elements.payment_mode.value = prefill.payment_mode;
            if (prefill.narration) form.elements.narration.value = prefill.narration;

            if (state.type === 'journal') {
                journalLines.innerHTML = '';
                if (prefill.lines && prefill.lines.length) {
                    prefill.lines.forEach(function (line) { addJournalLine(line); });
                }
                if (!prefill.lines || prefill.lines.length < 2) resetJournalLines();
            } else {
                if (prefill.debit_account_name) form.elements.debit_account_name.value = prefill.debit_account_name;
                if (prefill.credit_account_name) form.elements.credit_account_name.value = prefill.credit_account_name;
                if (prefill.amount) form.elements.amount.value = prefill.amount;
            }
        }

        function openVoucherFormFromImport(result) {
            result = result || {};
            var importRow = result.import || {};
            var prefill = result.prefill || {};
            var suggestedType = prefill.voucher_type && meta[prefill.voucher_type] ? prefill.voucher_type : state.type;

            if (suggestedType !== state.type) {
                state.type = suggestedType;
                resetFilters(false);
                renderTabs();
                renderDetail();
                loadRows();
            }

            openModal();
            form.elements.import_id.value = importRow.id || '';
            form.elements.status.value = 'draft';
            el('[data-vc-modal-title]').textContent = 'Review Imported ' + meta[state.type].modal;
            el('[data-vc-modal-subtitle]').textContent = 'Check the attached file, correct the fields, then save draft or post voucher.';
            applyImportPrefill(prefill);
            if (!form.elements.reference_no.value && importRow.import_code) form.elements.reference_no.value = importRow.import_code;
            if (!form.elements.narration.value) form.elements.narration.value = 'Imported voucher file: ' + (importRow.original_filename || importRow.import_code || 'Uploaded file');
            setImportContext(importRow, result.file_url || '', prefill.warning || '');
            toast('Imported file is attached. Review the form before saving or posting.');
        }

        function loadCounts() {
            ['payment','receipt','journal','contra'].forEach(function (type) {
                fetchJson(urls.rows + '/' + encodeURIComponent(type)).then(function (json) {
                    state.counts[type] = (json.data || []).length;
                    renderTabs();
                }).catch(function () {});
            });
        }

        function loadRows() {
            el('[data-vc-table]').innerHTML = '<div class="vc-empty">' + icon('loader-circle') + 'Loading vouchers...</div>';
            refreshIcons();
            return fetchJson(urls.rows + '/' + encodeURIComponent(state.type)).then(function (json) {
                state.rows = json.data || [];
                state.counts[state.type] = state.rows.length;
                renderAll();
            }).catch(function (error) {
                el('[data-vc-table]').innerHTML = '<div class="vc-empty">' + icon('triangle-alert') + esc(error.message) + '</div>';
                refreshIcons();
            });
        }

        function loadAccounts() {
            return fetchJson(urls.accounts).then(function (json) {
                state.accounts = json.data || [];
                var list = el('[data-vc-account-list]');
                list.innerHTML = state.accounts.map(function (account) {
                    var label = String(account.account_code || '') + (account.account_type ? ' • ' + account.account_type : '');
                    return '<option value="' + esc(account.account_name) + '" data-account-id="' + esc(account.id || '') + '">' + esc(label) + '</option>';
                }).join('');
            }).catch(function (error) { toast(error.message); });
        }

        function findAccountByName(name) {
            name = String(name || '').trim().toLowerCase();
            if (!name) return null;
            for (var i = 0; i < state.accounts.length; i++) {
                if (String(state.accounts[i].account_name || '').trim().toLowerCase() === name) {
                    return state.accounts[i];
                }
            }
            return null;
        }

        function setType(type) {
            if (!meta[type]) type = 'payment';
            state.type = type;
            clearVoucherDetail();
            resetFilters(false);
            renderTabs();
            renderDetail();
            loadRows();
        }

        function openModal(row) {
            state.editRow = row || null;
            resetForm();
            if (row) fillForm(row);
            modal.hidden = false;
            modal.style.display = 'grid';
            refreshIcons();
        }

        function closeModal() {
            modal.hidden = true;
            modal.style.display = 'none';
            state.editRow = null;
        }

        function openImportModal() {
            if (!importModal || !importForm) return;
            importForm.reset();
            importModal.hidden = false;
            importModal.style.display = 'grid';
            refreshIcons();
        }

        function closeImportModal() {
            if (!importModal) return;
            importModal.hidden = true;
            importModal.style.display = 'none';
        }

        function uploadImport() {
            if (!importForm) return;
            var formData = new FormData(importForm);
            fetchJson(urls.importUpload, {
                method:'POST',
                body:formData
            }).then(function (json) {
                closeImportModal();
                openVoucherFormFromImport(json.data || {});
            }).catch(function (error) { toast(error.message); });
        }

        function resetForm() {
            form.reset();
            form.elements.id.value = '';
            form.elements.voucher_type.value = state.type;
            form.elements.import_id.value = '';
            form.elements.source_module.value = '';
            form.elements.source_type.value = '';
            form.elements.source_id.value = '';
            clearImportContext();
            form.elements.voucher_date.value = today();
            form.elements.status.value = 'draft';
            form.elements.payment_mode.value = meta[state.type].mode;
            el('[data-vc-modal-title]').textContent = 'Add ' + meta[state.type].modal;
            el('[data-vc-modal-subtitle]').textContent = meta[state.type].subtitle;
            el('[data-vc-debit-label]').textContent = meta[state.type].debit;
            el('[data-vc-credit-label]').textContent = meta[state.type].credit;
            if (state.type === 'journal') {
                el('[data-vc-normal-fields]').classList.add('vc-hidden');
                el('[data-vc-journal-fields]').classList.remove('vc-hidden');
                resetJournalLines();
            } else {
                el('[data-vc-normal-fields]').classList.remove('vc-hidden');
                el('[data-vc-journal-fields]').classList.add('vc-hidden');
            }
        }

        function addJournalLine(line) {
            line = line || {};
            var row = document.createElement('div');
            row.className = 'vc-journal-row';
            row.innerHTML = '' +
                '<input class="vc-input" type="text" data-line-account list="vcAccountList" placeholder="Account" value="' + esc(line.account_name || '') + '">' +
                '<input class="vc-input" type="text" data-line-description placeholder="Description" value="' + esc(line.description || '') + '">' +
                '<input class="vc-input" type="number" min="0" step="0.01" data-line-debit placeholder="Debit" value="' + esc(line.debit || '') + '">' +
                '<input class="vc-input" type="number" min="0" step="0.01" data-line-credit placeholder="Credit" value="' + esc(line.credit || '') + '">' +
                '<button class="vc-icon-btn vc-danger-btn" type="button" data-vc-action="remove-line">' + icon('x') + '</button>';
            journalLines.appendChild(row);
            refreshIcons();
        }

        function resetJournalLines() { journalLines.innerHTML = ''; addJournalLine(); addJournalLine(); }

        function fillForm(row) {
            el('[data-vc-modal-title]').textContent = 'Edit ' + meta[state.type].modal;
            form.elements.id.value = row.id || '';
            form.elements.voucher_type.value = row.voucher_type || state.type;
            form.elements.import_id.value = row.import_id || '';
            form.elements.source_module.value = row.source_module || '';
            form.elements.source_type.value = row.source_type || '';
            form.elements.source_id.value = row.source_id || '';
            form.elements.voucher_date.value = row.voucher_date || today();
            form.elements.party_name.value = row.party_name || '';
            form.elements.reference_no.value = row.reference_no || '';
            form.elements.payment_mode.value = row.payment_mode || meta[state.type].mode;
            form.elements.status.value = row.status || 'draft';
            form.elements.narration.value = row.narration || '';

            if (state.type === 'journal') {
                journalLines.innerHTML = '';
                (row.lines || []).forEach(function (line) { addJournalLine(line); });
                if (!row.lines || row.lines.length < 2) resetJournalLines();
            } else {
                var debitLine = null, creditLine = null;
                (row.lines || []).forEach(function (line) {
                    if (Number(line.debit || 0) > 0) debitLine = line;
                    if (Number(line.credit || 0) > 0) creditLine = line;
                });
                form.elements.debit_account_name.value = debitLine ? debitLine.account_name : '';
                form.elements.credit_account_name.value = creditLine ? creditLine.account_name : '';
                form.elements.amount.value = row.amount || '';
            }
        }

        function gatherPayload() {
            var payload = {
                id: form.elements.id.value,
                voucher_type: state.type,
                voucher_date: form.elements.voucher_date.value,
                party_name: form.elements.party_name.value,
                reference_no: form.elements.reference_no.value,
                payment_mode: form.elements.payment_mode.value,
                status: form.elements.status.value,
                narration: form.elements.narration.value,
                import_id: form.elements.import_id.value,
                source_module: form.elements.source_module.value,
                source_type: form.elements.source_type.value,
                source_id: form.elements.source_id.value
            };
            if (state.type === 'journal') {
                payload.lines = [];
                els('.vc-journal-row').forEach(function (row) {
                    var accountName = row.querySelector('[data-line-account]').value;
                    var account = findAccountByName(accountName);
                    payload.lines.push({
                        account_id: account ? account.id : '',
                        account_name: accountName,
                        description: row.querySelector('[data-line-description]').value,
                        debit: row.querySelector('[data-line-debit]').value,
                        credit: row.querySelector('[data-line-credit]').value
                    });
                });
            } else {
                var debitAccount = findAccountByName(form.elements.debit_account_name.value);
                var creditAccount = findAccountByName(form.elements.credit_account_name.value);
                payload.debit_account_id = debitAccount ? debitAccount.id : '';
                payload.credit_account_id = creditAccount ? creditAccount.id : '';
                payload.debit_account_name = form.elements.debit_account_name.value;
                payload.credit_account_name = form.elements.credit_account_name.value;
                payload.amount = form.elements.amount.value;
            }
            return payload;
        }

        function saveVoucher(status) {
            form.elements.status.value = status || 'draft';
            return fetchJson(urls.save, {
                method:'POST',
                headers:{ 'Content-Type':'application/json' },
                body:JSON.stringify(gatherPayload())
            }).then(function (json) {
                toast(json.message || (status === 'posted' ? 'Voucher posted to General Ledger.' : 'Voucher saved as draft.'));
                closeModal();
                var savedId = json.data && (json.data.id || json.data.voucher_id) ? Number(json.data.id || json.data.voucher_id) : 0;
                loadRows().then(function () {
                    loadCounts();
                    if (savedId > 0) loadVoucherDetail(savedId);
                });
            }).catch(function (error) { toast(error.message); });
        }

        function editVoucher(id) {
            fetchJson(urls.show + '/' + encodeURIComponent(id)).then(function (json) {
                var row = json.data;
                if (row.voucher_type && row.voucher_type !== state.type) state.type = row.voucher_type;
                openModal(row);
            }).catch(function (error) { toast(error.message); });
        }

        function reverseVoucher(id) {
            var reason = prompt('Reason for reversal (optional):', '');
            if (reason === null) return;
            fetchJson(urls.reverse + '/' + encodeURIComponent(id), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reason: reason })
            }).then(function (json) {
                toast(json.message || 'Voucher reversed.');
                loadRows().then(function () {
                    loadCounts();
                    if (json.data && json.data.reversal_id) loadVoucherDetail(json.data.reversal_id);
                });
            }).catch(function (error) { toast(error.message); });
        }

        function postVoucher(id) {
            if (!confirm('Post this voucher to the General Ledger?')) return;
            fetchJson(urls.post + '/' + encodeURIComponent(id), { method:'POST' }).then(function (json) {
                toast(json.message || 'Voucher posted to General Ledger.');
                loadRows().then(function () {
                    loadCounts();
                    loadVoucherDetail(id);
                });
            }).catch(function (error) { toast(error.message); });
        }

        function deleteVoucher(id) {
            if (!confirm('Delete this voucher?')) return;
            fetchJson(urls.del + '/' + encodeURIComponent(id), { method:'POST' }).then(function (json) {
                toast(json.message || 'Voucher deleted successfully.');
                if (state.selectedRowId === Number(id)) clearVoucherDetail();
                loadRows();
                loadCounts();
            }).catch(function (error) { toast(error.message); });
        }

        function resetFilters(render) {
            var search = el('[data-vc-search]');
            if (search) search.value = '';
            ['status','period','mode'].forEach(function (name) { var node = el('[data-vc-filter="' + name + '"]'); if (node) node.value = 'all'; });
            var sort = el('[data-vc-filter="sort"]'); if (sort) sort.value = 'newest';
            if (render !== false) renderAll();
        }

        function exportCsv() {
            var rows = filteredRows();
            if (!rows.length) { toast('No rows available to export.'); return; }
            var headers = ['voucher_no','voucher_date','party_name','reference_no','payment_mode','amount','status','narration'];
            var csv = headers.join(',') + '\n' + rows.map(function (row) {
                return headers.map(function (key) { return '"' + String(row[key] === null || row[key] === undefined ? '' : row[key]).replace(/"/g, '""') + '"'; }).join(',');
            }).join('\n');
            var blob = new Blob([csv], { type:'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = state.type + '-vouchers.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 500);
        }

        root.addEventListener('click', function (event) {
            var tab = event.target.closest('[data-vc-tab]');
            var action = event.target.closest('[data-vc-action]');
            var edit = event.target.closest('[data-vc-edit]');
            var del = event.target.closest('[data-vc-delete]');
            var post = event.target.closest('[data-vc-post]');
            var reverseBtn = event.target.closest('[data-vc-reverse]');
            var row = event.target.closest('[data-vc-row-id]');
            if (tab) { setType(tab.getAttribute('data-vc-tab')); return; }
            if (edit) { event.stopPropagation(); editVoucher(edit.getAttribute('data-vc-edit')); return; }
            if (del) { event.stopPropagation(); deleteVoucher(del.getAttribute('data-vc-delete')); return; }
            if (post) { event.stopPropagation(); postVoucher(post.getAttribute('data-vc-post')); return; }
            if (reverseBtn) { event.stopPropagation(); reverseVoucher(reverseBtn.getAttribute('data-vc-reverse')); return; }
            if (row && !event.target.closest('.vc-row-actions')) {
                loadVoucherDetail(row.getAttribute('data-vc-row-id'));
                return;
            }
            if (!action) return;

            var name = action.getAttribute('data-vc-action');
            if (name === 'kpi-filter') {
                var statusSel = el('[data-vc-filter="status"]');
                if (statusSel) statusSel.value = action.getAttribute('data-vc-status') || 'all';
                renderAll();
                return;
            }
            if (name === 'create') openModal();
            if (name === 'open-import') openImportModal();
            if (name === 'close-import') closeImportModal();
            if (name === 'close-modal') closeModal();
            if (name === 'refresh') { loadRows(); loadCounts(); }
            if (name === 'clear-filters') resetFilters(true);
            if (name === 'clear-record') clearVoucherDetail();
            if (name === 'reset-form') resetForm();
            if (name === 'clear-import') clearImportContext();
            if (name === 'add-line') addJournalLine();
            if (name === 'save-draft') saveVoucher('draft');
            if (name === 'save-post') saveVoucher('posted');
            if (name === 'remove-line') {
                var journalRow = action.closest('.vc-journal-row');
                if (journalRow && journalLines.querySelectorAll('.vc-journal-row').length > 2) journalRow.parentNode.removeChild(journalRow);
            }
            if (name === 'export') exportCsv();
        });

        root.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            var row = event.target.closest('[data-vc-row-id]');
            if (!row) return;
            event.preventDefault();
            loadVoucherDetail(row.getAttribute('data-vc-row-id'));
        });

        modal.addEventListener('click', function (event) { if (event.target === modal) closeModal(); });
        if (importModal) importModal.addEventListener('click', function (event) { if (event.target === importModal) closeImportModal(); });
        if (form) form.addEventListener('submit', function (event) { event.preventDefault(); saveVoucher('draft'); });
        if (importForm) importForm.addEventListener('submit', function (event) { event.preventDefault(); uploadImport(); });

        els('[data-vc-filter]').forEach(function (node) { node.addEventListener('change', renderAll); });
        el('[data-vc-search]').addEventListener('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(renderAll, 180);
        });

        renderTabs();
        renderDetail();
        loadAccounts().then(function () {
            return loadRows();
        }).then(function () {
            loadCounts();
            return applyVoucherDeepLink();
        });
    }());
    </script>
</section>

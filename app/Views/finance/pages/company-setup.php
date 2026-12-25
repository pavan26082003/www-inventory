<?php
$companyDataUrl = site_url('finance/company-setup/data');
$companySaveUrl = site_url('finance/company-setup/save');
$companyDeleteUrl = site_url('finance/company-setup/delete');
$companyVerifyPartyFactorUrl = site_url('finance/company-setup/parties/verify-factor');
$taxRulesApiBase = site_url('finance/tax-rules');
$authQuery = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>
<section class="finance-page fincore-cs-page fc-company-page" data-finance-module="company-setup" id="fcCompanySetupPage">
    <style>
        .fincore-cs-page {
            --cs-bg: var(--finance-bg, #f6f8fb);
            --cs-card: var(--finance-surface, #ffffff);
            --cs-card-soft: var(--finance-surface-2, #f8fafc);
            --cs-text: var(--finance-text, #162033);
            --cs-muted: var(--finance-muted, #6b7280);
            --cs-line: var(--finance-line, #e5eaf2);
            --cs-purple: var(--erp-primary, #7c3aed);
            --cs-purple-soft: rgba(124, 58, 237, .10);
            --cs-blue: var(--finance-blue, #2563eb);
            --cs-blue-soft: var(--finance-blue-soft, #eff6ff);
            --cs-blue-line: var(--finance-blue-line, #bfdbfe);
            --cs-green: var(--finance-green, #059669);
            --cs-orange: var(--finance-orange, #d97706);
            --cs-red: var(--finance-red, #dc2626);
            --cs-radius-lg: var(--finance-radius-lg, 22px);
            --cs-radius-md: var(--finance-radius-md, 15px);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--cs-text);
        }
        .fincore-cs-page *, .fincore-cs-page *::before, .fincore-cs-page *::after { box-sizing: border-box; }
        .fincore-cs-page button, .fincore-cs-page input, .fincore-cs-page select, .fincore-cs-page textarea { font: inherit; }
        .fincore-cs-page button { cursor: pointer; }

        .cs-card { background: var(--cs-card); border: 1px solid var(--cs-line); border-radius: var(--cs-radius-lg); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .cs-page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 12px; padding: 20px 22px; background: var(--cs-card); border: 1px solid var(--cs-line); border-radius: var(--cs-radius-md); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .cs-page-head h1 { margin: 0 0 4px; font-size: 26px; line-height: 1.1; font-weight: 600; letter-spacing: -0.01em; color: var(--cs-text); }
        .cs-page-head p { margin: 0; font-size: 13.5px; color: var(--cs-muted); line-height: 1.35; }
        .cs-head-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }
        .cs-btn, .cs-primary-btn { border: 1px solid var(--cs-line); background: #fff; color: var(--cs-text); border-radius: 11px; min-height: 36px; padding: 8px 11px; font-size: 11px; font-weight: 650; display: inline-flex; align-items: center; justify-content: center; gap: 7px; white-space: nowrap; transition: 0.18s ease; }
        .cs-btn:hover { background: var(--cs-blue-soft); border-color: var(--cs-blue-line); color: var(--cs-blue); }
        .cs-primary-btn { background: var(--cs-purple); border-color: var(--cs-purple); color: #fff; box-shadow: 0 10px 22px rgba(124, 58, 237, 0.20); }
        .cs-primary-btn:hover:not(:disabled) { transform: translateY(-1px); }
        .cs-primary-btn:disabled, .cs-btn:disabled { opacity: .55; cursor: not-allowed; }
        .cs-btn svg, .cs-primary-btn svg { width: 15px; height: 15px; }

        .cs-kpi-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 188px), 1fr)); gap: 12px; margin-bottom: 14px; width: 100%; }
        .cs-kpi-row .gl-kpi, .cs-kpi-row .fc-kpi-card {
            container-type: inline-size; min-height: 108px; border: 1px solid var(--cs-line); background: #fff;
            border-radius: 12px; padding: 16px 18px 14px; display: flex; flex-direction: column; align-items: flex-start;
            text-align: left; box-shadow: none; width: 100%; cursor: default;
        }
        .cs-kpi-row .gl-kpi:hover, .cs-kpi-row .fc-kpi-card:hover {
            transform: none; border-color: var(--cs-line); box-shadow: none;
        }
        .cs-kpi-row .fc-kpi-icon, .cs-kpi-row .gl-kpi-icon { display: none; }
        .cs-kpi-row small { display: block; color: var(--cs-muted); font-size: clamp(10px, 7cqi, 13px); font-weight: 500; line-height: 1.25; margin-bottom: 8px; letter-spacing: 0; text-transform: none; }
        .cs-kpi-row strong { display: block; color: var(--cs-text); font-size: clamp(18px, 16cqi, 34px); font-weight: 700; line-height: 1.08; letter-spacing: -.03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cs-kpi-row .note, .cs-kpi-row .gl-kpi-note { display: block; margin-top: 8px; color: var(--cs-green); font-size: clamp(10px, 6.4cqi, 12.5px); line-height: 1.25; font-weight: 500; }

        .cs-filters { display: grid; grid-template-columns: minmax(210px, 1.25fr) repeat(3, minmax(118px, 0.72fr)); gap: 8px; align-items: center; margin-bottom: 12px; padding: 10px; background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .cs-custom-dates { display: none; grid-template-columns: repeat(2, minmax(118px, 1fr)); gap: 8px; grid-column: 1 / -1; }
        .cs-custom-dates.is-visible { display: grid; }
        .cs-search, .cs-select, .cs-input, .fc-company-input, .fc-company-select, .fc-company-textarea {
            width: 100%; min-height: 36px; border: 1px solid var(--cs-line); border-radius: 11px; background: #fff; color: var(--cs-text); outline: none; padding: 8px 10px; font-size: 11px; font-weight: 600;
        }
        .cs-search-wrap { position: relative; }
        .cs-search-wrap i { position: absolute; left: 10px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--cs-muted); }
        .cs-search-wrap .cs-search { padding-left: 32px; }

        .cs-loading-line { height: 4px; border-radius: 999px; overflow: hidden; background: #edf2f8; margin-bottom: 12px; }
        .cs-loading-line span { display: block; width: 0; height: 100%; background: var(--cs-purple); transition: width .25s ease; }
        .cs-loading-line.is-loading span { width: 65%; animation: csLoad 1.1s infinite ease-in-out; }
        @keyframes csLoad { 0%{transform:translateX(-100%)} 100%{transform:translateX(165%)} }

        .cs-main-panel { min-width: 0; overflow: hidden; margin-bottom: 12px; }
        .cs-panel-head { padding: 12px 14px 0; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .cs-section-title strong { display: block; color: #061329; font-size: 13px; font-weight: 650; }
        .cs-section-title span { display: block; margin-top: 3px; color: var(--cs-muted); font-size: 11px; font-weight: 550; line-height: 1.3; }
        .cs-tabs { display: flex; gap: 7px; padding: 12px 14px 0; overflow-x: auto; scrollbar-width: thin; }
        .cs-tab, .fc-company-tab {
            flex: 0 0 auto; border: 1px solid var(--cs-line); background: #fff; color: #334155;
            border-radius: 999px; padding: 8px 11px; font-size: 10.5px; font-weight: 650; white-space: nowrap; transition: 0.18s ease;
        }
        .cs-tab:hover, .cs-tab.is-active, .fc-company-tab:hover, .fc-company-tab.is-active { background: var(--cs-purple); border-color: var(--cs-purple); color: #fff; }

        .cs-table-wrap, .fc-company-table-wrap { width: 100%; overflow-x: auto; padding: 12px 14px 0; }
        .cs-table, .fc-company-table { width: 100%; min-width: 920px; border-collapse: separate; border-spacing: 0; }
        .cs-table th, .cs-table td, .fc-company-table th, .fc-company-table td { border-bottom: 1px solid var(--cs-line); padding: 11px 9px; text-align: left; font-size: 12px; font-weight: 550; white-space: nowrap; vertical-align: middle; }
        .cs-table th, .fc-company-table th { position: sticky; top: 0; z-index: 1; color: #475569; background: var(--cs-card-soft); font-weight: 650; text-transform: uppercase; letter-spacing: .04em; font-size: 10.5px; }
        .cs-table td:first-child, .cs-table th:first-child, .fc-company-table td:first-child, .fc-company-table th:first-child { padding-left: 0; }
        .cs-table tbody tr.cs-row-selectable { cursor: pointer; transition: background .15s ease; }
        .cs-table tbody tr.cs-row-selectable:hover td, .fc-company-table tbody tr.cs-row-selectable:hover td { background: rgba(124, 58, 237, .04); }
        .cs-table tbody tr.cs-row-selectable.is-selected td, .fc-company-table tbody tr.cs-row-selectable.is-selected td { background: rgba(124, 58, 237, .08); box-shadow: inset 3px 0 0 var(--cs-purple); }

        .cs-badge, .fc-company-badge { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; padding: 4px 9px; font-size: 10.5px; font-weight: 650; background: var(--cs-blue-soft); color: var(--cs-blue); text-transform: capitalize; }
        .cs-badge.is-green, .fc-company-badge.green { background: #ecfdf5; color: var(--cs-green); }
        .cs-badge.is-orange, .fc-company-badge.orange { background: #fff7ed; color: var(--cs-orange); }
        .cs-badge.is-red, .fc-company-badge.red { background: #fef2f2; color: var(--cs-red); }
        .cs-action-cell, .fc-company-action-cell { display: inline-flex; align-items: center; gap: 6px; }
        .cs-mini-btn, .fc-company-mini-btn { border: 1px solid var(--cs-line); background: #fff; color: var(--cs-text); border-radius: 10px; min-height: 30px; padding: 0 9px; font-size: 11px; font-weight: 650; display: inline-flex; align-items: center; gap: 5px; }
        .cs-mini-btn:hover, .fc-company-mini-btn:hover { background: var(--cs-blue-soft); color: var(--cs-blue); }
        .cs-mini-btn.danger, .fc-company-mini-btn.danger { color: var(--cs-red); background: #fff7f7; }

        .cs-pagination, .fc-company-footer { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px 14px; color: var(--cs-muted); font-size: 11px; font-weight: 600; }
        .cs-empty, .cs-loading, .fc-company-empty, .fc-company-loading { padding: 28px 16px; text-align: center; color: var(--cs-muted); font-size: 12px; font-weight: 600; }

        .fc-company-field { display: flex; flex-direction: column; gap: 5px; }
        .fc-company-field label { color: var(--cs-muted); font-size: 10.5px; font-weight: 650; }
        .fc-company-textarea { height: auto; min-height: 110px; resize: vertical; line-height: 1.45; }
        .fc-company-btn { min-height: 34px; border-radius: 10px; border: 1px solid var(--cs-line); background: #fff; color: var(--cs-text); padding: 0 11px; font-size: 11.5px; font-weight: 650; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .fc-company-btn.primary { background: var(--cs-purple); border-color: var(--cs-purple); color: #fff; }
        .fc-company-btn.danger { color: var(--cs-red); background: #fff7f7; }
        .fc-company-btn:disabled { opacity: .55; cursor: not-allowed; }
        .fc-company-btn:hover:not(:disabled) { background: var(--cs-blue-soft); color: var(--cs-blue); }
        .fc-efactor-panel {
            grid-column: 1 / -1;
            border: 1px solid var(--cs-blue-line);
            background: linear-gradient(180deg, #f8fbff 0%, #fff 100%);
            border-radius: 14px;
            padding: 12px 14px;
            display: grid;
            gap: 10px;
        }
        .fc-efactor-panel strong { display: block; font-size: 12px; color: #0f172a; }
        .fc-efactor-panel .fc-efactor-hint { margin: 0; font-size: 11px; color: var(--cs-muted); line-height: 1.4; font-weight: 550; }
        .fc-efactor-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .fc-efactor-note { font-size: 11.5px; font-weight: 650; line-height: 1.4; min-height: 18px; }
        .fc-efactor-note.is-ok { color: var(--cs-green); }
        .fc-efactor-note.is-err { color: var(--cs-red); }
        .fc-efactor-note.is-warn { color: var(--cs-orange); }
        .fc-efactor-links { display: flex; flex-wrap: wrap; gap: 8px; }
        .fc-efactor-links a {
            display: inline-flex; align-items: center; gap: 6px;
            min-height: 32px; padding: 0 10px; border-radius: 10px;
            border: 1px solid var(--cs-line); background: #fff; color: var(--cs-blue);
            font-size: 11px; font-weight: 650; text-decoration: none;
        }
        .fc-efactor-links a:hover { background: var(--cs-blue-soft); }
        .fc-company-btn.primary:hover:not(:disabled) { background: #6d28d9; color: #fff; }

        .cs-modal-backdrop, .fc-company-modal { position: fixed; inset: 0; z-index: 1000; display: none; align-items: center; justify-content: center; padding: 18px; background: rgba(15, 23, 42, 0.34); }
        .cs-modal-backdrop.is-open, .fc-company-modal.is-open { display: flex; }
        .cs-modal, .fc-company-modal-card { width: min(860px, 96vw); max-height: 92vh; overflow: auto; background: #fff; border-radius: 8px; box-shadow: none; border: 1px solid var(--cs-line); padding: 16px 18px; }
        #fcCompanyModalBody { display: block; min-height: 48px; }
        .fc-company-modal-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 13px; }
        .fc-company-modal-head strong { display: block; font-size: 15px; font-weight: 650; color: var(--cs-text); }
        .fc-company-modal-head span { display: block; margin-top: 3px; color: var(--cs-muted); font-size: 11px; font-weight: 550; }
        .fc-company-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .fc-company-form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
        .fc-company-alert { border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; border-radius: 12px; padding: 10px 12px; font-size: 11.5px; font-weight: 600; margin-bottom: 10px; }
        .fc-company-alert.error { border-color: #fecaca; background: #fff7f7; color: #991b1b; }

        .cs-tax-panel { padding: 12px 14px 14px; display: none; }
        .cs-tax-panel.is-visible { display: block; }
        .cs-fy-panel { padding: 12px 14px 14px; display: none; }
        .cs-fy-panel.is-visible { display: block; }
        .cs-standard-panel.is-hidden { display: none; }
        .cs-tax-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
        .cs-tax-chip { min-height: 58px; border: 1px solid var(--cs-line); background: var(--cs-card-soft); border-radius: 14px; padding: 10px 12px; display: grid; gap: 4px; }
        .cs-tax-chip span { color: var(--cs-muted); font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .cs-tax-chip strong { color: var(--cs-text); font-size: 18px; font-weight: 700; }
        .cs-tax-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
        .cs-tax-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 12px; }
        .cs-tax-form .full { grid-column: 1 / -1; }
        .cs-fy-form { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; gap: 10px; margin-bottom: 12px; align-items: end; }
        .cs-tax-help { border: 1px dashed var(--cs-line); border-radius: 14px; background: var(--cs-card-soft); padding: 12px; color: var(--cs-muted); font-size: 11.5px; font-weight: 550; line-height: 1.55; margin-bottom: 12px; }
        .cs-tax-table-wrap { width: 100%; overflow-x: auto; }
        .cs-tax-table { width: 100%; min-width: 980px; border-collapse: separate; border-spacing: 0; }
        .cs-tax-table th, .cs-tax-table td { border-bottom: 1px solid var(--cs-line); padding: 11px 9px; text-align: left; font-size: 11.5px; font-weight: 550; vertical-align: middle; }
        .cs-tax-table th { color: #475569; background: var(--cs-card-soft); font-weight: 650; text-transform: uppercase; letter-spacing: .04em; font-size: 10.5px; }
        .cs-tax-actions { display: inline-flex; align-items: center; gap: 6px; }

        .fincore-cs-page .cs-kpi-row { grid-template-columns: repeat(auto-fit, minmax(min(100%, 188px), 1fr)) !important; }
        .fincore-cs-page .cs-kpi-row > *:nth-child(n+7) { display: flex !important; }

        @media (max-width: 1100px) { .cs-kpi-row, .fincore-cs-page .cs-kpi-row { grid-template-columns: repeat(auto-fit, minmax(min(100%, 168px), 1fr)) !important; } }
        @media (max-width: 980px) {
            .cs-page-head { flex-direction: column; align-items: stretch; }
            .cs-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cs-search-wrap, .cs-custom-dates { grid-column: 1 / -1; }
        }
        @media (max-width: 620px) {
            .cs-kpi-row, .fincore-cs-page .cs-kpi-row, .cs-filters, .fc-company-form-grid, .cs-fy-form { grid-template-columns: 1fr !important; }
            .cs-kpi-row strong { white-space: normal; }
            .cs-pagination, .fc-company-footer { flex-direction: column; align-items: flex-start; }
            .cs-head-actions { justify-content: stretch; }
            .cs-btn, .cs-primary-btn { width: 100%; }
        }
    </style>

    <div class="cs-page-head gl-page-head fc-company-top">
        <div class="cs-title fc-company-title">
            <h1>Company Setup</h1>
            <p>Manage company profile, GST, branches, finance users, customers & vendors, and tax rules from one place.</p>
        </div>
        <div class="cs-head-actions gl-head-actions">
            <button class="cs-btn gl-btn fc-company-btn" type="button" id="fcCompanyRefreshBtn"><i data-lucide="refresh-cw"></i>Refresh</button>
            <button class="cs-btn gl-btn fc-company-btn" type="button" id="fcCompanyExportBtn"><i data-lucide="download"></i>Export</button>
            <button class="cs-primary-btn gl-primary-btn fc-company-btn primary" type="button" id="fcCompanyCreateBtn"><i data-lucide="plus"></i>Create Record</button>
        </div>
    </div>

    <div class="cs-kpi-row gl-kpi-row fc-company-summary" id="fcCompanySummary"></div>

    <div class="cs-filters cs-card gl-filters gl-card fc-company-toolbar" id="fcCompanyFilters">
        <div class="cs-search-wrap gl-search-wrap">
            <i data-lucide="search"></i>
            <input class="cs-search gl-search fc-company-input fc-company-search" type="search" id="fcCompanySearch" placeholder="Search register, code, name, status...">
        </div>
        <select class="cs-select gl-select fc-company-select" id="fcCompanyPeriod">
            <option value="all">All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
            <option value="custom">Custom Date</option>
        </select>
        <select class="cs-select gl-select fc-company-select" id="fcCompanyStatus">
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="draft">Draft</option>
            <option value="pending">Pending</option>
        </select>
        <select class="cs-select gl-select fc-company-select" id="fcCompanyRegisterFilter" disabled aria-hidden="true">
            <option value="">All Registers</option>
        </select>
        <div class="cs-custom-dates fc-company-custom-date" id="fcCompanyCustomDates">
            <input class="cs-input gl-input fc-company-input" type="date" id="fcCompanyFromDate" aria-label="From date">
            <input class="cs-input gl-input fc-company-input" type="date" id="fcCompanyToDate" aria-label="To date">
        </div>
    </div>

    <div class="cs-loading-line gl-loading-line" id="fcCompanyLoader"><span></span></div>

    <article class="cs-card cs-main-panel gl-card gl-main-panel fc-company-table-card">
        <div class="cs-panel-head gl-panel-head fc-company-table-head">
            <div class="cs-section-title gl-section-title fc-company-table-title">
                <strong id="fcCompanyTableTitle">Company setup</strong>
                <span id="fcCompanyTableMeta">Loading database records</span>
            </div>
            <div class="cs-head-actions gl-head-actions">
                <span class="cs-badge is-green fc-company-pill" id="fcCompanyActiveTabPill">Loading</span>
                <span class="cs-badge fc-company-pill" id="fcCompanyDbPill">finance_db</span>
            </div>
        </div>
        <div class="cs-tabs gl-tabs fc-company-tabs" role="tablist" aria-label="Company setup tabs" id="fcCompanyTabs"></div>

        <div class="cs-tax-panel" id="fcCompanyTaxPanel" data-cs-tax-panel>
            <div class="cs-tax-summary" data-cs-tax-summary></div>
            <div class="cs-tax-toolbar">
                <span class="cs-badge">CGST, SGST, IGST, Cess, TDS, TCS, PF, ESI and Professional Tax — rates from masters, not hardcoded</span>
                <div class="cs-head-actions">
                    <button class="cs-btn gl-btn fc-company-btn" type="button" data-cs-tax-action="reload"><i data-lucide="refresh-cw"></i>Reload Rules</button>
                    <button class="cs-primary-btn gl-primary-btn fc-company-btn primary" type="button" data-cs-tax-action="save"><i data-lucide="save"></i>Save Rule</button>
                </div>
            </div>
            <div class="cs-tax-form fc-company-form-grid" data-cs-tax-form>
                <input type="hidden" data-cs-tax-field="id" value="">
                <div class="fc-company-field"><label>Rule Type</label><select class="fc-company-select" data-cs-tax-field="rule_type"><option value="gst">GST (combined)</option><option value="cgst">CGST</option><option value="sgst">SGST</option><option value="igst">IGST</option><option value="gst_cess">GST Cess</option><option value="tds">TDS</option><option value="tcs">TCS</option><option value="pf">PF</option><option value="esi">ESI</option><option value="professional_tax">Professional Tax</option><option value="other">Other</option></select></div>
                <div class="fc-company-field"><label>Rule Code</label><input class="fc-company-input" data-cs-tax-field="rule_code" placeholder="CGST-9 / IGST-18 / TDS-194C"></div>
                <div class="fc-company-field full"><label>Tax / Rule Name</label><input class="fc-company-input" data-cs-tax-field="rule_name" placeholder="CGST 9% Output"></div>
                <div class="fc-company-field"><label>Module / Usage</label><input class="fc-company-input" data-cs-tax-field="module_key" placeholder="procurement,sales,hrms,payroll"></div>
                <div class="fc-company-field"><label>Calculation Base</label><select class="fc-company-select" data-cs-tax-field="calculation_base"><option value="taxable_amount">Taxable Amount</option><option value="basic_salary">Basic Salary</option><option value="gross_salary">Gross Salary</option><option value="net_payable">Net Payable</option><option value="fixed">Fixed Amount</option><option value="custom">Custom / Source Calculated</option></select></div>
                <div class="fc-company-field"><label>Inclusive / Exclusive</label><select class="fc-company-select" data-cs-tax-field="calculation_mode"><option value="exclusive">Exclusive (tax on top)</option><option value="inclusive">Inclusive (tax in amount)</option></select></div>
                <div class="fc-company-field"><label>Tax Rate %</label><input class="fc-company-input" type="number" step="0.0001" data-cs-tax-field="rate_percent" value="0"></div>
                <div class="fc-company-field"><label>Employee Rate %</label><input class="fc-company-input" type="number" step="0.0001" data-cs-tax-field="employee_rate_percent" value="0"></div>
                <div class="fc-company-field"><label>Employer Rate %</label><input class="fc-company-input" type="number" step="0.0001" data-cs-tax-field="employer_rate_percent" value="0"></div>
                <div class="fc-company-field"><label>Fixed Amount</label><input class="fc-company-input" type="number" step="0.01" data-cs-tax-field="fixed_amount" value="0"></div>
                <div class="fc-company-field"><label>Threshold Amount</label><input class="fc-company-input" type="number" step="0.01" data-cs-tax-field="threshold_amount" value="0"></div>
                <div class="fc-company-field"><label>Max Amount / Ceiling</label><input class="fc-company-input" type="number" step="0.01" data-cs-tax-field="max_amount" value="0"></div>
                <div class="fc-company-field"><label>State / Location</label><input class="fc-company-input" data-cs-tax-field="state_code" placeholder="KA / TS / MH / ALL"></div>
                <div class="fc-company-field"><label>Section Code</label><input class="fc-company-input" data-cs-tax-field="section_code" placeholder="194C / 194J / 206C"></div>
                <div class="fc-company-field"><label>HSN / SAC</label><input class="fc-company-input" data-cs-tax-field="hsn_sac" placeholder="998314 / 8471"></div>
                <div class="fc-company-field"><label>Branch Scope (optional)</label><input class="fc-company-input" type="number" min="0" step="1" data-cs-tax-field="branch_id" placeholder="Blank = company-wide"></div>
                <div class="fc-company-field"><label>Effective From</label><input class="fc-company-input" type="date" data-cs-tax-field="effective_from" value="2026-04-01"></div>
                <div class="fc-company-field"><label>Effective To</label><input class="fc-company-input" type="date" data-cs-tax-field="effective_to"></div>
                <div class="fc-company-field"><label>Input Ledger</label><select class="fc-company-select" data-cs-tax-field="input_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Output Ledger</label><select class="fc-company-select" data-cs-tax-field="output_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Payable Ledger</label><select class="fc-company-select" data-cs-tax-field="payable_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Receivable Ledger</label><select class="fc-company-select" data-cs-tax-field="receivable_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Expense Ledger</label><select class="fc-company-select" data-cs-tax-field="expense_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Deduction Ledger</label><select class="fc-company-select" data-cs-tax-field="deduction_ledger_id" data-cs-tax-ledger-select></select></div>
                <div class="fc-company-field"><label>Status</label><select class="fc-company-select" data-cs-tax-field="status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></div>
                <div class="fc-company-field full"><label>Notes</label><textarea class="fc-company-textarea" data-cs-tax-field="notes" placeholder="Applicability, slabs, validation notes"></textarea></div>
                <div class="fc-company-field full"><div class="cs-head-actions"><button class="cs-primary-btn gl-primary-btn fc-company-btn primary" type="button" data-cs-tax-action="save"><i data-lucide="save"></i>Save Rule</button><button class="cs-btn gl-btn fc-company-btn" type="button" data-cs-tax-action="clear"><i data-lucide="eraser"></i>Clear Form</button></div></div>
            </div>
            <div class="cs-tax-help">HRMS calculates employee PF, ESI, TDS and salary deductions; Finance validates them against these rules and ledger mappings. Procurement/Sales can send GST amounts for validation before voucher posting.</div>
            <div class="cs-tax-table-wrap" data-cs-tax-table><div class="cs-loading">Loading tax and statutory rules...</div></div>
        </div>

        <div class="cs-standard-panel" id="fcCompanyStandardPanel">
        <div class="cs-table-wrap fc-company-table-wrap">
            <table class="cs-table gl-table fc-company-table">
                <thead id="fcCompanyThead"><tr><th>Loading</th></tr></thead>
                <tbody id="fcCompanyTbody"><tr><td><div class="cs-loading fc-company-loading">Loading records from finance_db...</div></td></tr></tbody>
            </table>
        </div>
        <div class="cs-pagination gl-pagination fc-company-footer">
            <span id="fcCompanyPageInfo">Page 1 of 1</span>
            <div class="cs-head-actions">
                <button class="cs-btn gl-btn fc-company-btn" type="button" id="fcCompanyPrevBtn">Previous</button>
                <button class="cs-btn gl-btn fc-company-btn" type="button" id="fcCompanyNextBtn">Next</button>
            </div>
        </div>
        </div>
    </article>

    <div class="cs-modal-backdrop fc-company-modal" id="fcCompanyModal">
        <div class="cs-modal fc-company-modal-card">
            <div class="fc-company-modal-head">
                <div>
                    <strong id="fcCompanyModalTitle">Create record</strong>
                    <span id="fcCompanyModalSubtitle">Saved directly into finance_db</span>
                </div>
                <button class="cs-btn fc-company-btn" type="button" id="fcCompanyModalCloseBtn">Close</button>
            </div>
            <div id="fcCompanyModalBody"></div>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var root = document.getElementById('fcCompanySetupPage');
        if (!root) { return; }

        var endpoints = <?= json_encode(array(
            'data' => $companyDataUrl,
            'save' => $companySaveUrl,
            'remove' => $companyDeleteUrl,
            'verifyPartyFactor' => $companyVerifyPartyFactorUrl,
            'taxRules' => $taxRulesApiBase,
            'auth' => $authQuery,
            'csrfName' => $csrfName,
            'csrfHash' => $csrfHash
        ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

        var state = {
            activeTab: '',
            tabs: [],
            config: {},
            rows: [],
            summary: {},
            options: {},
            page: 1,
            perPage: 10,
            editId: 0,
            loading: false,
            selectedRowId: 0,
            partyFactorVerified: false,
            partyFactorUserId: 0
        };
        var taxState = { rules: [], ledgers: [], summary: {} };

        function byId(id) { return document.getElementById(id); }
        function isTaxTab() {
            return state.activeTab === 'tax_statutory' || state.config.custom_ui === 'tax_statutory';
        }
        function isCustomTab() {
            return isTaxTab();
        }
        function toggleRegisterPanels() {
            var tax = isTaxTab();
            var taxPanel = byId('fcCompanyTaxPanel');
            var standardPanel = byId('fcCompanyStandardPanel');
            var filters = byId('fcCompanyFilters');
            var exportBtn = byId('fcCompanyExportBtn');
            var createBtn = byId('fcCompanyCreateBtn');
            if (taxPanel) { taxPanel.classList.toggle('is-visible', tax); }
            if (standardPanel) { standardPanel.classList.toggle('is-hidden', tax); }
            if (filters) { filters.style.display = tax ? 'none' : ''; }
            if (exportBtn) { exportBtn.style.display = tax ? 'none' : ''; }
            if (createBtn) { createBtn.style.display = tax ? 'none' : ''; }
            if (tax) { loadTaxRules(false); }
        }
        function taxJsonFetch(url, options) {
            return jsonFetch(addAuth(url), options || {});
        }
        function loadTaxRules(showLoader) {
            if (showLoader !== false) { setLoader(true); }
            return taxJsonFetch(endpoints.taxRules + '/data', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (json) {
                    taxState = json.data || taxState;
                    taxState.rules = taxState.rules || [];
                    taxState.ledgers = taxState.ledgers || [];
                    taxState.summary = taxState.summary || {};
                    renderTaxRules();
                    if (isTaxTab()) { renderSummary(); }
                })
                .catch(function (err) {
                    var box = root.querySelector('[data-cs-tax-table]');
                    if (box) { box.innerHTML = '<div class="cs-empty">' + escapeHtml(err.message || 'Unable to load tax rules.') + '</div>'; }
                })
                .finally(function () { if (showLoader !== false) { setLoader(false); } });
        }
        function renderTaxRules() {
            renderTaxSummary();
            populateTaxLedgerSelects();
            renderTaxTable();
            refreshLucide();
        }
        function renderTaxSummary() {
            var target = root.querySelector('[data-cs-tax-summary]');
            if (!target) { return; }
            var summary = taxState.summary || {};
            target.innerHTML = taxChip('Total Rules', summary.total || 0) +
                taxChip('Active', summary.active || 0) +
                taxChip('GST Rules', summary.gst || 0) +
                taxChip('Ledger Mapped', summary.mapped || 0);
        }
        function taxChip(label, value) {
            return '<div class="cs-tax-chip"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value) + '</strong></div>';
        }
        function populateTaxLedgerSelects() {
            var html = '<option value="">Select ledger</option>';
            (taxState.ledgers || []).forEach(function (ledger) {
                html += '<option value="' + escapeHtml(ledger.id) + '">' + escapeHtml((ledger.account_code || '') + ' - ' + (ledger.account_name || '')) + '</option>';
            });
            root.querySelectorAll('[data-cs-tax-ledger-select]').forEach(function (select) {
                var current = select.value;
                select.innerHTML = html;
                if (current) { select.value = current; }
            });
        }
        function renderTaxTable() {
            var target = root.querySelector('[data-cs-tax-table]');
            if (!target) { return; }
            var rows = taxState.rules || [];
            var html = '<table class="cs-tax-table cs-table gl-table"><thead><tr>';
            html += '<th>Rule</th><th>Type</th><th>Module</th><th>Rate</th><th>Mode</th><th>Employee/Employer</th><th>Effective</th><th>Payable Ledger</th><th>Status</th><th>Action</th>';
            html += '</tr></thead><tbody>';
            if (!rows.length) {
                html += '<tr><td colspan="10"><div class="cs-empty">No tax/statutory rules found.</div></td></tr>';
            } else {
                rows.forEach(function (row) {
                    var status = String(row.status || 'active');
                    var statusCls = status === 'active' ? 'green' : (status === 'draft' ? 'orange' : 'red');
                    var typeLabel = String(row.rule_type || '').replace(/_/g, ' ').toUpperCase();
                    var rate = fmtTaxRate(row.rate_percent) + '%';
                    if (String(row.calculation_base || '') === 'fixed') {
                        rate = 'Fixed ₹' + fmtTaxMoney(row.fixed_amount);
                    }
                    var mode = String(row.calculation_mode || 'exclusive');
                    var ee = fmtTaxRate(row.employee_rate_percent) + '% / ' + fmtTaxRate(row.employer_rate_percent) + '%';
                    var effective = escapeHtml(row.effective_from || '-') + (row.effective_to ? '<br><small>to ' + escapeHtml(row.effective_to) + '</small>' : '');
                    html += '<tr>';
                    html += '<td><strong>' + escapeHtml(row.rule_code || '') + '</strong><br><small>' + escapeHtml(row.rule_name || '') + '</small></td>';
                    html += '<td><span class="cs-badge">' + escapeHtml(typeLabel) + '</span></td>';
                    html += '<td>' + escapeHtml(row.module_key || '-') + '</td>';
                    html += '<td>' + rate + '<br><small>' + escapeHtml(row.calculation_base || '') + '</small></td>';
                    html += '<td>' + escapeHtml(mode) + '</td>';
                    html += '<td>' + ee + '</td>';
                    html += '<td>' + effective + '</td>';
                    html += '<td>' + escapeHtml(row.payable_ledger_name || row.output_ledger_name || row.input_ledger_name || '-') + '</td>';
                    html += '<td><span class="cs-badge ' + statusCls + '">' + escapeHtml(status.toUpperCase()) + '</span></td>';
                    html += '<td><span class="cs-tax-actions"><button class="cs-mini-btn fc-company-mini-btn" type="button" data-cs-tax-action="edit" data-id="' + escapeHtml(row.id) + '">Edit</button><button class="cs-mini-btn danger fc-company-mini-btn danger" type="button" data-cs-tax-action="deactivate" data-id="' + escapeHtml(row.id) + '">Deactivate</button></span></td>';
                    html += '</tr>';
                });
            }
            html += '</tbody></table>';
            target.innerHTML = html;
        }
        function fmtTaxRate(value) {
            var num = Number(value || 0);
            if (!isFinite(num)) { num = 0; }
            return String(Math.round(num * 10000) / 10000).replace(/\.0000$/, '').replace(/\.00$/, '');
        }
        function fmtTaxMoney(value) {
            var num = Number(value || 0);
            if (!isFinite(num)) { num = 0; }
            return num.toLocaleString('en-IN', { maximumFractionDigits: 2, minimumFractionDigits: 2 });
        }
        function collectTaxRule() {
            var payload = {};
            root.querySelectorAll('[data-cs-tax-field]').forEach(function (field) {
                payload[field.getAttribute('data-cs-tax-field')] = field.value;
            });
            return payload;
        }
        function clearTaxRuleForm() {
            root.querySelectorAll('[data-cs-tax-field]').forEach(function (field) {
                var key = field.getAttribute('data-cs-tax-field');
                if (key === 'rule_type') { field.value = 'gst'; return; }
                if (key === 'calculation_base') { field.value = 'taxable_amount'; return; }
                if (key === 'calculation_mode') { field.value = 'exclusive'; return; }
                if (key === 'status') { field.value = 'active'; return; }
                if (key === 'effective_from') { field.value = '2026-04-01'; return; }
                if (/rate_percent|fixed_amount|threshold_amount|max_amount/.test(key)) { field.value = '0'; return; }
                field.value = '';
            });
        }
        function fillTaxRuleForm(row) {
            if (!row) { return; }
            root.querySelectorAll('[data-cs-tax-field]').forEach(function (field) {
                var key = field.getAttribute('data-cs-tax-field');
                var value = row[key];
                field.value = value === null || value === undefined ? '' : String(value);
            });
            var panel = byId('fcCompanyTaxPanel');
            if (panel && panel.scrollIntoView) { panel.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        }
        function saveTaxRule() {
            setLoader(true);
            taxJsonFetch(endpoints.taxRules + '/save', {
                method: 'POST',
                headers: apiHeaders(),
                body: JSON.stringify(collectTaxRule())
            })
                .then(function (json) {
                    if (json.data && json.data.rules_data) { taxState = json.data.rules_data; }
                    clearTaxRuleForm();
                    renderTaxRules();
                    if (isTaxTab()) { renderSummary(); }
                })
                .catch(function (err) { notify(err.message || 'Unable to save tax rule.', true); })
                .finally(function () { setLoader(false); });
        }
        function deactivateTaxRule(id) {
            if (!id || !confirm('Deactivate this tax/statutory rule?')) { return; }
            setLoader(true);
            taxJsonFetch(endpoints.taxRules + '/delete/' + encodeURIComponent(id), {
                method: 'POST',
                headers: apiHeaders(),
                body: JSON.stringify({ id: id })
            })
                .then(function (json) {
                    if (json.data && json.data.rules_data) { taxState = json.data.rules_data; }
                    renderTaxRules();
                    if (isTaxTab()) { renderSummary(); }
                })
                .catch(function (err) { notify(err.message || 'Unable to deactivate tax rule.', true); })
                .finally(function () { setLoader(false); });
        }
        function refreshLucide() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
            }
        }
        function setLoader(active) {
            var loader = byId('fcCompanyLoader');
            if (loader) { loader.classList.toggle('is-loading', !!active); }
        }
        function escapeHtml(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (m) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];
            });
        }
        function titleCase(value) {
            return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
        }
        function columnLabel(col) {
            var labels = {
                gstin: 'GSTIN',
                pan_no: 'PAN',
                external_user_id: 'Website User ID',
                branch_id: 'Branch',
                role_title: 'Role Title',
                can_login: 'Can Login',
                financial_year_start: 'FY Start',
                base_currency: 'Currency',
                party_type: 'Type',
                party_code: 'Code',
                party_name: 'Name',
                factor_user_id: 'eFactor ID',
                contact_name: 'Contact',
                billing_address: 'Billing Address',
                payment_terms: 'Payment Terms',
                credit_days: 'Credit Days',
                opening_balance: 'Opening Balance',
                receivable_ledger_id: 'Receivable Ledger',
                payable_ledger_id: 'Payable Ledger'
            };
            return labels[col] || titleCase(col);
        }
        function addAuth(url) {
            if (!endpoints.auth) { return url; }
            return url + (url.indexOf('?') === -1 ? '?' : '&') + endpoints.auth;
        }
        function apiHeaders() {
            var headers = {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
            if (endpoints.csrfHash) { headers['X-CSRF-TOKEN'] = endpoints.csrfHash; }
            return headers;
        }
        function jsonFetch(url, options) {
            return fetch(url, options || {}).then(function (res) {
                return res.text().then(function (text) {
                    var json = null;
                    try {
                        json = text ? JSON.parse(text) : null;
                    } catch (e) {
                        var msg = 'Server returned a non-JSON response.';
                        if (res.status === 404) {
                            msg = 'Finance API route not found. Add the finance/company-setup/data route in app/Config/Routes.php.';
                        }
                        throw new Error(msg);
                    }
                    if (!res.ok) {
                        var err = new Error(json && json.message ? json.message : ('Request failed with HTTP ' + res.status));
                        err.payload = json;
                        err.status = res.status;
                        throw err;
                    }
                    return json;
                });
            });
        }
        function notify(message, isError) {
            if (window.FinERP && typeof window.FinERP.showToast === 'function') {
                window.FinERP.showToast(message, isError ? 'error' : 'info');
                return;
            }
            var html = '<div class="fc-company-alert' + (isError ? ' error' : '') + '">' + escapeHtml(message) + '</div>';
            var body = byId('fcCompanyModalBody');
            if (body) { body.insertAdjacentHTML('afterbegin', html); return; }
            var host = document.getElementById('financeSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'financeSoftToastHost';
                host.className = 'finance-toast-host';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            el.className = 'finance-toast' + (isError ? ' finance-toast-danger' : '');
            el.textContent = String(message || '');
            host.appendChild(el);
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 2800);
        }
        function badge(value) {
            var v = String(value || '').toLowerCase();
            var cls = 'fc-company-badge';
            if (v === 'active' || v === '1' || v === 'yes') { cls += ' green'; }
            else if (v === 'inactive' || v === '0' || v === 'no') { cls += ' red'; }
            else { cls += ' orange'; }
            if (v === '1') { value = 'Yes'; }
            if (v === '0') { value = 'No'; }
            return '<span class="' + cls + '">' + escapeHtml(value || '-') + '</span>';
        }
        function visibleColumns() {
            return Array.isArray(state.config.columns) ? state.config.columns : [];
        }
        function fields() {
            return Array.isArray(state.config.fields) ? state.config.fields : [];
        }
        function getField(name) {
            var fs = fields();
            for (var i = 0; i < fs.length; i++) {
                if (fs[i].name === name) { return fs[i]; }
            }
            return null;
        }
        function optionLabel(field, value) {
            if (!field) { return value; }
            var opts = [];
            if (field.options_key && state.options && Array.isArray(state.options[field.options_key])) {
                opts = state.options[field.options_key];
            } else if (Array.isArray(field.options)) {
                opts = field.options;
            }
            for (var i = 0; i < opts.length; i++) {
                if (String(opts[i].value) === String(value)) { return opts[i].label; }
            }
            return value;
        }

        function loadData() {
            if (state.loading) { return; }
            state.loading = true;
            setLoader(true);
            renderLoading();

            var params = new URLSearchParams();
            if (state.activeTab) { params.set('tab', state.activeTab); }
            params.set('search', byId('fcCompanySearch').value || '');
            params.set('status', byId('fcCompanyStatus').value || 'all');
            params.set('period', byId('fcCompanyPeriod').value || 'all');
            params.set('from_date', byId('fcCompanyFromDate').value || '');
            params.set('to_date', byId('fcCompanyToDate').value || '');

            jsonFetch(addAuth(endpoints.data + '?' + params.toString()), {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (json) {
                    if (!json || !json.success) { throw new Error(json && json.message ? json.message : 'Unable to load records.'); }
                    var data = json.data || {};
                    state.tabs = Array.isArray(data.tabs) ? data.tabs : [];
                    state.activeTab = data.active_tab || '';
                    state.config = data.config || {};
                    state.rows = Array.isArray(data.rows) ? data.rows : [];
                    state.summary = data.summary || {};
                    state.options = data.options || {};
                    state.page = 1;
                    state.selectedRowId = 0;
                    renderAll();
                })
                .catch(function (err) {
                    renderError(err.message || 'Unable to load records from database.');
                })
                .finally(function () { state.loading = false; setLoader(false); });
        }

        function renderLoading() {
            byId('fcCompanyTbody').innerHTML = '<tr><td colspan="99"><div class="cs-loading fc-company-loading">Loading records from finance_db...</div></td></tr>';
        }
        function renderError(message) {
            byId('fcCompanySummary').innerHTML = '<div class="cs-empty">' + escapeHtml(message) + '</div>';
            byId('fcCompanyThead').innerHTML = '<tr><th>Status</th></tr>';
            byId('fcCompanyTbody').innerHTML = '<tr><td><div class="cs-empty fc-company-empty">' + escapeHtml(message) + '</div></td></tr>';
            byId('fcCompanyTableMeta').textContent = 'Database request failed';
            refreshLucide();
        }
        function renderAll() {
            renderTabs();
            toggleRegisterPanels();
            renderSummary();
            if (!isCustomTab()) { renderTable(); }
            byId('fcCompanyActiveTabPill').textContent = state.config.label || 'Company Setup';
            byId('fcCompanyDbPill').textContent = state.summary.table_name ? state.summary.table_name : 'finance_db';
            byId('fcCompanyCreateBtn').disabled = !state.config.allow_create;
            if (isTaxTab()) {
                byId('fcCompanyTableTitle').textContent = state.config.title || 'Tax & statutory rules';
                byId('fcCompanyTableMeta').textContent = 'GST, TDS, PF, ESI and Professional Tax configuration';
            }
            refreshLucide();
        }
        function renderTabs() {
            if (!state.tabs.length) {
                byId('fcCompanyTabs').innerHTML = '<div class="cs-empty fc-company-empty">No DB-backed setup tabs are available.</div>';
                return;
            }
            byId('fcCompanyTabs').innerHTML = state.tabs.map(function (tab) {
                var active = tab.key === state.activeTab ? ' is-active' : '';
                return '<button class="cs-tab gl-tab fc-company-tab' + active + '" type="button" data-tab="' + escapeHtml(tab.key) + '">' + escapeHtml(tab.label) + '</button>';
            }).join('');
        }
        function buildKpis() {
            if (isTaxTab()) {
                var ts = taxState.summary || {};
                return [
                    { key: 'total', label: 'Total Rules', value: String(ts.total || 0), note: 'Configured tax rules', icon: 'receipt-text' },
                    { key: 'active', label: 'Active Rules', value: String(ts.active || 0), note: 'Currently applied', icon: 'check-circle-2' },
                    { key: 'gst', label: 'GST Rules', value: String(ts.gst || 0), note: 'Purchase & sales GST', icon: 'percent' },
                    { key: 'mapped', label: 'Ledger Mapped', value: String(ts.mapped || 0), note: 'Rules with GL mapping', icon: 'book-open' },
                    { key: 'payroll', label: 'Payroll Tax', value: String(ts.payroll || 0), note: 'TDS, PF, ESI, PT rules', icon: 'wallet-cards' },
                    { key: 'modules', label: 'Setup Modules', value: String(state.tabs.length || 0), note: 'Company setup sections', icon: 'layers' }
                ];
            }

            var s = state.summary || {};
            var total = s.total_records || 0;
            var filtered = s.filtered_records != null ? s.filtered_records : (state.rows.length || 0);
            var active = s.active_records || 0;
            var inactive = s.inactive_records || 0;
            var tableName = s.table_name || 'finance_db';
            var tabCount = state.tabs.length || 0;
            return [
                { key: 'total', label: 'Total Records', value: String(total), note: 'All rows in register', icon: 'database' },
                { key: 'filtered', label: 'Filtered View', value: String(filtered), note: 'Matching current filters', icon: 'filter' },
                { key: 'active', label: 'Active Records', value: String(active), note: active > 0 ? 'Live master records' : 'No active rows', icon: 'check-circle-2' },
                { key: 'inactive', label: 'Inactive Records', value: String(inactive), note: inactive > 0 ? 'Deactivated rows' : 'None inactive', icon: 'x-circle' },
                { key: 'register', label: 'Active Register', value: (state.config.label || 'Company').replace(/ Register$/i, ''), note: tableName, icon: 'building-2' },
                { key: 'tabs', label: 'Company Modules', value: String(tabCount), note: tabCount + ' setup section' + (tabCount === 1 ? '' : 's'), icon: 'layers' }
            ];
        }
        function renderSummary() {
            var box = byId('fcCompanySummary');
            var kpis = buildKpis();
            if (window.FinCoreKpi) {
                FinCoreKpi.renderRow(box, kpis, {
                    cardClass: 'gl-kpi fc-kpi-card',
                    limit: 6,
                    noteClass: 'note gl-kpi-note',
                    afterRender: refreshLucide
                });
                return;
            }
            box.innerHTML = kpis.map(function (k) {
                return '<article class="gl-kpi fc-kpi-card">' +
                    '<span class="fc-kpi-icon gl-kpi-icon"><i data-lucide="' + escapeHtml(k.icon) + '"></i></span>' +
                    '<span class="fc-kpi-copy gl-kpi-copy"><small>' + escapeHtml(k.label) + '</small><strong>' + escapeHtml(k.value) + '</strong><span class="note gl-kpi-note">' + escapeHtml(k.note) + '</span></span>' +
                    '</article>';
            }).join('');
            refreshLucide();
        }
        function renderTable() {
            var cols = visibleColumns();
            byId('fcCompanyTableTitle').textContent = state.config.title || 'Company setup';
            byId('fcCompanyTableMeta').textContent = (state.summary.table_name || 'finance_db') + ' • ' + state.rows.length + ' loaded row(s)';

            if (!cols.length) {
                byId('fcCompanyThead').innerHTML = '<tr><th>Status</th></tr>';
                byId('fcCompanyTbody').innerHTML = '<tr><td><div class="cs-empty fc-company-empty">No configured columns for this register.</div></td></tr>';
                return;
            }

            byId('fcCompanyThead').innerHTML = '<tr>' + cols.map(function (col) { return '<th>' + escapeHtml(columnLabel(col)) + '</th>'; }).join('') + '<th>Actions</th></tr>';

            if (!state.rows.length) {
                byId('fcCompanyTbody').innerHTML = '<tr><td colspan="' + (cols.length + 1) + '"><div class="cs-empty fc-company-empty">No database records found for this register/filter.</div></td></tr>';
                byId('fcCompanyPageInfo').textContent = 'Page 1 of 1';
                return;
            }

            var totalPages = Math.max(1, Math.ceil(state.rows.length / state.perPage));
            state.page = Math.min(Math.max(1, state.page), totalPages);
            var start = (state.page - 1) * state.perPage;
            var pageRows = state.rows.slice(start, start + state.perPage);

            byId('fcCompanyTbody').innerHTML = pageRows.map(function (row) {
                var cells = cols.map(function (col) {
                    var val = row[col];
                    var field = getField(col);
                    if (col === 'status' || col === 'can_login' || col === 'is_system') { return '<td>' + badge(val) + '</td>'; }
                    if (field && field.type === 'select') { val = optionLabel(field, val); }
                    return '<td>' + escapeHtml(val == null || val === '' ? '-' : val) + '</td>';
                }).join('');
                var id = row.id || 0;
                var canDelete = state.config.allow_delete ? 1 : 0;
                var selected = String(state.selectedRowId) === String(id) ? ' is-selected' : '';
                var actions = '<td><div class="cs-action-cell fc-company-action-cell"><button class="cs-mini-btn fc-company-mini-btn" type="button" data-edit-row="' + escapeHtml(id) + '">Edit</button>';
                if (canDelete) { actions += '<button class="cs-mini-btn danger fc-company-mini-btn danger" type="button" data-delete-row="' + escapeHtml(id) + '">Deactivate</button>'; }
                actions += '</div></td>';
                return '<tr class="cs-row-selectable' + selected + '" data-row-id="' + escapeHtml(id) + '">' + cells + actions + '</tr>';
            }).join('');

            byId('fcCompanyPageInfo').textContent = 'Page ' + state.page + ' of ' + totalPages + ' • ' + state.rows.length + ' record(s)';
        }

        function fieldInput(field, record) {
            var name = field.name;
            var label = field.label || titleCase(name);
            var value = record && record[name] != null ? record[name] : '';
            var required = field.required ? ' required' : '';
            var html = '<div class="fc-company-field"><label>' + escapeHtml(label) + '</label>';
            var opts = [];

            if (field.options_key && state.options && Array.isArray(state.options[field.options_key])) { opts = state.options[field.options_key]; }
            else if (Array.isArray(field.options)) { opts = field.options; }

            if (field.type === 'select') {
                html += '<select class="fc-company-select" name="' + escapeHtml(name) + '"' + required + '>';
                if (!field.required) { html += '<option value="">Not selected</option>'; }
                html += opts.map(function (opt) {
                    return '<option value="' + escapeHtml(opt.value) + '"' + (String(opt.value) === String(value) ? ' selected' : '') + '>' + escapeHtml(opt.label) + '</option>';
                }).join('') + '</select>';
            } else if (field.type === 'textarea') {
                html += '<textarea class="fc-company-textarea" name="' + escapeHtml(name) + '"' + required + '>' + escapeHtml(value) + '</textarea>';
            } else {
                html += '<input class="fc-company-input" type="' + escapeHtml(field.type || 'text') + '" name="' + escapeHtml(name) + '" value="' + escapeHtml(value) + '"' + required + '>';
            }
            return html + '</div>';
        }
        function isPartiesTab() {
            return state.activeTab === 'parties';
        }
        function defaultRegisterUrls(partyType) {
            var dash = 'https://efactor.tech/index.php/signin?redirect=' + encodeURIComponent('https://efactor.tech/index.php/dashboard');
            var vendor = 'https://efactor.tech/index.php/signin?redirect=' + encodeURIComponent('https://efactor.tech/index.php/items/vendor');
            partyType = String(partyType || 'customer').toLowerCase();
            if (partyType === 'vendor') {
                return { links: [{ label: 'Register as Vendor on eFactor', url: vendor, kind: 'vendor' }], primary: vendor };
            }
            if (partyType === 'both') {
                return {
                    links: [
                        { label: 'Register as Customer (Dashboard)', url: dash, kind: 'customer' },
                        { label: 'Register as Vendor', url: vendor, kind: 'vendor' }
                    ],
                    primary: vendor
                };
            }
            return { links: [{ label: 'Register on eFactor', url: dash, kind: 'customer' }], primary: dash };
        }
        function renderRegisterLinks(urls) {
            var links = (urls && Array.isArray(urls.links)) ? urls.links : defaultRegisterUrls('customer').links;
            if (!links.length) { return ''; }
            return '<div class="fc-efactor-links">' + links.map(function (link) {
                return '<a href="' + escapeHtml(link.url) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(link.label || 'Register on eFactor') + '</a>';
            }).join('') + '</div>';
        }
        function setPartyFactorNote(message, kind) {
            var note = byId('fcPartyFactorNote');
            var box = byId('fcPartyFactorRegister');
            if (!note) { return; }
            note.className = 'fc-efactor-note' + (kind ? (' is-' + kind) : '');
            note.textContent = message || '';
            if (box && kind !== 'warn' && kind !== 'err') {
                // keep register links when warning/error from not-found
            }
        }
        function syncPartySaveButton() {
            var btn = byId('fcCompanySaveBtn');
            if (!btn || !isPartiesTab()) { return; }
            var existingFactor = parseInt(String(state.partyFactorUserId || 0), 10) || 0;
            var input = document.querySelector('#fcCompanyForm [name="factor_user_id"]');
            var current = input ? (parseInt(String(input.value || ''), 10) || 0) : 0;
            var ok = false;
            if (state.editId > 0) {
                // Edit: allow if already linked and unchanged, newly verified, or legacy (no factor yet)
                ok = (existingFactor <= 0 && current <= 0)
                    || (state.partyFactorVerified && current > 0)
                    || (existingFactor > 0 && current === existingFactor);
            } else {
                ok = !!state.partyFactorVerified && current > 0;
            }
            btn.disabled = !ok;
        }
        function partyFactorPanelHtml(record) {
            var factorId = record && record.factor_user_id ? record.factor_user_id : '';
            var partyType = record && record.party_type ? record.party_type : 'customer';
            var urls = defaultRegisterUrls(partyType);
            return '<div class="fc-efactor-panel" id="fcPartyFactorPanel">' +
                '<div><strong>eFactor verification</strong>' +
                '<p class="fc-efactor-hint">Verify the contact in eFactor before saving. If they are not registered, open eFactor to sign in / create an account, then verify again.</p></div>' +
                '<div class="fc-efactor-actions">' +
                '<button type="button" class="fc-company-btn primary" id="fcPartyVerifyFactorBtn">Verify eFactor</button>' +
                '</div>' +
                '<div class="fc-efactor-note" id="fcPartyFactorNote">' +
                    (factorId ? ('Linked eFactor user #' + escapeHtml(factorId) + '. Re-verify if you change the ID.') : 'Enter eFactor User ID (and optional email/phone), then Verify.') +
                '</div>' +
                '<div id="fcPartyFactorRegister">' + renderRegisterLinks(urls) + '</div>' +
                '</div>';
        }
        function buildFormHtml(record) {
            var grid = fields().map(function (f) { return fieldInput(f, record || {}); }).join('');
            if (isPartiesTab()) {
                grid = partyFactorPanelHtml(record || {}) + grid;
            }
            var saveLabel = state.editId > 0 ? 'Update DB' : 'Save to DB';
            var hasFactor = !!(record && parseInt(String(record.factor_user_id || 0), 10) > 0);
            var saveDisabled = isPartiesTab() && state.editId <= 0 && !hasFactor ? ' disabled' : '';
            // New parties require verify; legacy edits without Factor stay editable until they choose to link.
            return '<form id="fcCompanyForm"><div class="fc-company-form-grid">' + grid +
                '</div><div class="fc-company-form-actions">' +
                '<button class="fc-company-btn" type="button" id="fcCompanyCancelFormBtn">Cancel</button>' +
                '<button class="fc-company-btn primary" type="submit" id="fcCompanySaveBtn"' + saveDisabled + '>' + saveLabel + '</button>' +
                '</div></form>';
        }
        function verifyPartyFactor() {
            if (!isPartiesTab()) { return; }
            var form = byId('fcCompanyForm');
            if (!form) { return; }
            var factorInput = form.querySelector('[name="factor_user_id"]');
            var emailInput = form.querySelector('[name="email"]');
            var phoneInput = form.querySelector('[name="phone"]');
            var typeInput = form.querySelector('[name="party_type"]');
            var factorId = factorInput ? (parseInt(String(factorInput.value || ''), 10) || 0) : 0;
            var partyType = typeInput ? String(typeInput.value || 'customer') : 'customer';
            var note = byId('fcPartyFactorNote');
            var regBox = byId('fcPartyFactorRegister');
            var btn = byId('fcPartyVerifyFactorBtn');

            if (factorId <= 0 && !(emailInput && String(emailInput.value || '').trim())) {
                state.partyFactorVerified = false;
                setPartyFactorNote('Enter eFactor User ID or email, then Verify.', 'err');
                if (regBox) { regBox.innerHTML = renderRegisterLinks(defaultRegisterUrls(partyType)); }
                syncPartySaveButton();
                return;
            }

            if (note) {
                note.className = 'fc-efactor-note is-warn';
                note.textContent = 'Verifying eFactor user…';
            }
            if (btn) { btn.disabled = true; }

            var payload = {
                factor_user_id: factorId,
                email: emailInput ? String(emailInput.value || '').trim() : '',
                phone: phoneInput ? String(phoneInput.value || '').trim() : '',
                party_type: partyType,
                party_id: state.editId || 0
            };
            if (endpoints.csrfName && endpoints.csrfHash) { payload[endpoints.csrfName] = endpoints.csrfHash; }

            jsonFetch(addAuth(endpoints.verifyPartyFactor), {
                method: 'POST',
                headers: apiHeaders(),
                body: JSON.stringify(payload)
            })
                .then(function (json) {
                    var data = (json && json.data) ? json.data : (json || {});
                    var urls = data.register_urls || defaultRegisterUrls(partyType);
                    if (regBox) { regBox.innerHTML = renderRegisterLinks(urls); }

                    if (!json || !json.success || !data.found || !data.usable) {
                        state.partyFactorVerified = false;
                        var msg = (json && json.message) ? json.message : (data.message || 'eFactor user not found.');
                        if (data.needs_registration) {
                            msg = 'Not registered in eFactor. Ask them to register, then Verify again.';
                            setPartyFactorNote(msg, 'warn');
                        } else {
                            setPartyFactorNote(msg, 'err');
                        }
                        syncPartySaveButton();
                        return;
                    }

                    state.partyFactorVerified = true;
                    var verifiedId = parseInt(String(data.factor_user_id || factorId), 10) || factorId;
                    state.partyFactorUserId = verifiedId;
                    if (factorInput) { factorInput.value = String(verifiedId); }

                    var suggested = data.suggested || {};
                    function fillIfEmpty(name, value) {
                        var el = form.querySelector('[name="' + name + '"]');
                        if (!el || !value) { return; }
                        if (String(el.value || '').trim() === '') { el.value = value; }
                    }
                    fillIfEmpty('party_name', suggested.party_name || '');
                    fillIfEmpty('contact_name', suggested.contact_name || '');
                    fillIfEmpty('email', suggested.email || '');
                    fillIfEmpty('phone', suggested.phone || '');

                    setPartyFactorNote('Verified eFactor user #' + verifiedId + '.', 'ok');
                    syncPartySaveButton();
                })
                .catch(function (err) {
                    state.partyFactorVerified = false;
                    var payload = err && err.payload ? err.payload : null;
                    var data = payload && payload.data ? payload.data : {};
                    var urls = data.register_urls || defaultRegisterUrls(partyType);
                    if (regBox) { regBox.innerHTML = renderRegisterLinks(urls); }
                    var msg = err && err.message ? err.message : 'Factor verification failed.';
                    if (data.needs_registration || /not found|not registered|No matching/i.test(msg)) {
                        setPartyFactorNote('Not registered in eFactor. Use Register below, then Verify again.', 'warn');
                    } else {
                        setPartyFactorNote(msg, 'err');
                    }
                    syncPartySaveButton();
                })
                .finally(function () {
                    if (btn) { btn.disabled = false; }
                });
        }
        function openModal(title, subtitle, html) {
            byId('fcCompanyModalTitle').textContent = title;
            byId('fcCompanyModalSubtitle').textContent = subtitle;
            byId('fcCompanyModalBody').innerHTML = html;
            byId('fcCompanyModal').classList.add('is-open');
        }
        function closeModal() {
            byId('fcCompanyModal').classList.remove('is-open');
            state.partyFactorVerified = false;
            state.partyFactorUserId = 0;
        }
        function openCreate() {
            if (!state.config.allow_create) { return; }
            state.editId = 0;
            state.partyFactorVerified = false;
            state.partyFactorUserId = 0;
            var subtitle = isPartiesTab()
                ? 'Verify eFactor first. Unregistered contacts should register on eFactor, then come back and Verify.'
                : ('This will insert a new row in ' + (state.summary.table_name || 'finance_db') + '.');
            openModal('Create ' + (state.config.label || 'record'), subtitle, buildFormHtml({}));
            syncPartySaveButton();
        }
        function openEdit(id) {
            var record = null;
            for (var i = 0; i < state.rows.length; i++) {
                if (String(state.rows[i].id) === String(id)) { record = state.rows[i]; break; }
            }
            if (!record) { return; }
            state.editId = parseInt(id, 10) || 0;
            state.partyFactorUserId = parseInt(String(record.factor_user_id || 0), 10) || 0;
            state.partyFactorVerified = state.partyFactorUserId > 0;
            var subtitle = isPartiesTab()
                ? 'Linked eFactor ID stays unless you change it — re-verify after changing Factor ID.'
                : ('This will update row #' + state.editId + ' in ' + (state.summary.table_name || 'finance_db') + '.');
            openModal('Edit ' + (state.config.label || 'record'), subtitle, buildFormHtml(record));
            syncPartySaveButton();
        }
        function saveForm(e) {
            e.preventDefault();
            var form = e.target;
            var payload = {id: state.editId, tab: state.activeTab};
            fields().forEach(function (field) {
                var input = form.querySelector('[name="' + field.name.replace(/"/g, '\\"') + '"]');
                payload[field.name] = input ? input.value : '';
            });
            if (endpoints.csrfName && endpoints.csrfHash) { payload[endpoints.csrfName] = endpoints.csrfHash; }

            if (isPartiesTab()) {
                var factorId = parseInt(String(payload.factor_user_id || ''), 10) || 0;
                var existingFactor = parseInt(String(state.partyFactorUserId || 0), 10) || 0;
                if (state.editId <= 0) {
                    if (factorId <= 0) {
                        notify('Verify an eFactor user before saving this customer/vendor.', true);
                        return;
                    }
                    if (!state.partyFactorVerified) {
                        notify('Click Verify eFactor before saving.', true);
                        return;
                    }
                } else if (factorId > 0 && factorId !== existingFactor && !state.partyFactorVerified) {
                    notify('Click Verify eFactor after changing the Factor User ID.', true);
                    return;
                }
            }

            jsonFetch(addAuth(endpoints.save + '/' + encodeURIComponent(state.activeTab)), {
                method: 'POST',
                headers: apiHeaders(),
                body: JSON.stringify(payload)
            })
                .then(function (json) {
                    if (!json || !json.success) { throw new Error(json && json.message ? json.message : 'Save failed.'); }
                    closeModal();
                    loadData();
                })
                .catch(function (err) { notify(err.message || 'Save failed.', true); });
        }
        function deleteRow(id) {
            if (!confirm('Deactivate this database record?')) { return; }
            var payload = {id: id, tab: state.activeTab};
            if (endpoints.csrfName && endpoints.csrfHash) { payload[endpoints.csrfName] = endpoints.csrfHash; }
            jsonFetch(addAuth(endpoints.remove + '/' + encodeURIComponent(state.activeTab) + '/' + encodeURIComponent(id)), {
                method: 'POST',
                headers: apiHeaders(),
                body: JSON.stringify(payload)
            })
                .then(function (json) {
                    if (!json || !json.success) { throw new Error(json && json.message ? json.message : 'Delete failed.'); }
                    loadData();
                })
                .catch(function (err) { notify(err.message || 'Unable to deactivate record.', true); });
        }
        function exportCsv() {
            var cols = visibleColumns();
            var csv = cols.map(columnLabel).join(',') + '\n' + state.rows.map(function (row) {
                return cols.map(function (col) {
                    var val = row[col] == null ? '' : String(row[col]);
                    return '"' + val.replace(/"/g, '""') + '"';
                }).join(',');
            }).join('\n');
            var blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = (state.activeTab || 'company-setup') + '-db-export.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
        }
        function bindEvents() {
            root.addEventListener('click', function (e) {
                var taxBtn = e.target.closest('[data-cs-tax-action]');
                if (taxBtn) {
                    var taxAction = taxBtn.getAttribute('data-cs-tax-action');
                    var taxId = taxBtn.getAttribute('data-id') || '';
                    if (taxAction === 'save') { saveTaxRule(); return; }
                    if (taxAction === 'clear') { clearTaxRuleForm(); return; }
                    if (taxAction === 'reload') { loadTaxRules(true); return; }
                    if (taxAction === 'edit') {
                        (taxState.rules || []).forEach(function (row) {
                            if (String(row.id) === String(taxId)) { fillTaxRuleForm(row); }
                        });
                        return;
                    }
                    if (taxAction === 'deactivate') { deactivateTaxRule(taxId); return; }
                }
                var tabBtn = e.target.closest('.fc-company-tab');
                if (tabBtn) { state.activeTab = tabBtn.getAttribute('data-tab') || ''; loadData(); return; }
                var row = e.target.closest('tr.cs-row-selectable');
                if (row && !e.target.closest('[data-edit-row]') && !e.target.closest('[data-delete-row]')) {
                    state.selectedRowId = row.getAttribute('data-row-id') || 0;
                    renderTable();
                    return;
                }
                var editBtn = e.target.closest('[data-edit-row]');
                if (editBtn) { openEdit(editBtn.getAttribute('data-edit-row')); return; }
                var deleteBtn = e.target.closest('[data-delete-row]');
                if (deleteBtn) { deleteRow(deleteBtn.getAttribute('data-delete-row')); return; }
                if (e.target.id === 'fcCompanyCreateBtn' || e.target.closest('#fcCompanyCreateBtn')) { openCreate(); return; }
                if (e.target.id === 'fcCompanyRefreshBtn' || e.target.closest('#fcCompanyRefreshBtn')) {
                    if (isTaxTab()) { loadTaxRules(true); }
                    else { loadData(); }
                    return;
                }
                if (e.target.id === 'fcCompanyExportBtn' || e.target.closest('#fcCompanyExportBtn')) { exportCsv(); return; }
                if (e.target.id === 'fcCompanyPrevBtn' || e.target.closest('#fcCompanyPrevBtn')) { state.page = Math.max(1, state.page - 1); renderTable(); return; }
                if (e.target.id === 'fcCompanyNextBtn' || e.target.closest('#fcCompanyNextBtn')) { state.page += 1; renderTable(); return; }
                if (e.target.id === 'fcCompanyModalCloseBtn' || e.target.id === 'fcCompanyCancelFormBtn') { closeModal(); return; }
                if (e.target.id === 'fcPartyVerifyFactorBtn' || e.target.closest('#fcPartyVerifyFactorBtn')) {
                    verifyPartyFactor();
                    return;
                }
            });
            root.addEventListener('submit', function (e) {
                if (e.target && e.target.id === 'fcCompanyForm') { saveForm(e); return; }
            });
            root.addEventListener('change', function (e) {
                if (!isPartiesTab()) { return; }
                if (!e.target || !e.target.name) { return; }
                if (e.target.name === 'party_type') {
                    var regBox = byId('fcPartyFactorRegister');
                    if (regBox) { regBox.innerHTML = renderRegisterLinks(defaultRegisterUrls(e.target.value)); }
                }
                if (e.target.name === 'factor_user_id' || e.target.name === 'email' || e.target.name === 'phone') {
                    var current = parseInt(String((document.querySelector('#fcCompanyForm [name="factor_user_id"]') || {}).value || ''), 10) || 0;
                    if (current !== state.partyFactorUserId) {
                        state.partyFactorVerified = false;
                    }
                    syncPartySaveButton();
                }
            });
            root.addEventListener('input', function (e) {
                if (!isPartiesTab() || !e.target || e.target.name !== 'factor_user_id') { return; }
                var current = parseInt(String(e.target.value || ''), 10) || 0;
                if (current !== state.partyFactorUserId) {
                    state.partyFactorVerified = false;
                }
                syncPartySaveButton();
            });
            ['fcCompanySearch', 'fcCompanyStatus', 'fcCompanyPeriod', 'fcCompanyFromDate', 'fcCompanyToDate'].forEach(function (id) {
                var el = byId(id);
                if (!el) { return; }
                var eventName = id === 'fcCompanySearch' ? 'input' : 'change';
                el.addEventListener(eventName, function () {
                    if (id === 'fcCompanyPeriod') {
                        var customBox = byId('fcCompanyCustomDates');
                        if (customBox) { customBox.classList.toggle('is-visible', el.value === 'custom'); }
                    }
                    clearTimeout(el._fcTimer);
                    el._fcTimer = setTimeout(loadData, eventName === 'input' ? 260 : 0);
                });
            });
            var modal = byId('fcCompanyModal');
            modal.addEventListener('click', function (e) { if (e.target === modal) { closeModal(); } });
        }

        refreshLucide();
        bindEvents();
        loadData();
    }());
    </script>
</section>
<style>
/* =========================================================
   FINAL NON-DESTRUCTIVE FINANCE UI SKIN
   Reference UI styling only. No JS hooks/IDs/data-attrs removed.
   All visible colors use global.css variables.
========================================================= */
.finance-page,
.fin-reports-page,
.fin-requests-page {
    color: var(--erp-text) !important;
    font-family: var(--inv-font, system-ui, sans-serif) !important;
}
.finance-page *,
.fin-reports-page *,
.fin-requests-page * { box-sizing: border-box; }
.finance-page :where(h1,h2,h3),
.fin-reports-page :where(h1,h2,h3),
.fin-requests-page :where(h1,h2,h3),
.finance-page :where(.gl-section-title strong,.vc-section-title strong,.ap-section-title strong,.ar-section-title strong,.bc-section-head strong,.inv-section-head strong,.as-section-head strong,.tx-section-head strong,.pay-section-head strong,.fr-card-title,.dash-card-head strong) {
    color: var(--erp-text) !important;
    font-weight: 600 !important;
    letter-spacing: -0.01em !important;
}
.finance-page :where(.dash-hero,.fc-company-top,.fc-master-header,.gl-page-head,.cs-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
.fin-reports-page :where(.fr-hero,.fin-reports-hero,.fin-reports-head),
.fin-requests-page :where(.fr-hero,.fin-requests-head) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 18px 20px !important;
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 16px !important;
    margin-bottom: 14px !important;
}
.finance-page :where(.dash-hero h1,.fc-company-title h1,.gl-page-head h1,.vc-title h1,.ap-title h1,.ar-title h1,.bc-title h1,.inv-title h1,.as-title h1,.tx-title h1,.pay-title h1,.fr-title h1,.set-title h1,.rp-title h1,.fin-reports-title h1,.fin-requests-title h1),
.fin-reports-page :where(h1),
.fin-requests-page :where(h1) {
    margin: 6px 0 4px !important;
    font-size: 25px !important;
    line-height: 1.12 !important;
    font-weight: 600 !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.dash-hero p,.fc-company-title p,.gl-page-head p,.vc-title p,.ap-title p,.ar-title p,.bc-title p,.inv-title p,.as-title p,.tx-title p,.pay-title p,.fr-title p,.set-title p,.rp-title p,.fin-reports-title p,.fin-requests-title p),
.fin-reports-page :where(p),
.fin-requests-page :where(p) {
    color: var(--erp-muted) !important;
    font-weight: 450 !important;
}
.finance-page :where(.gl-card,.vc-card,.ap-card,.ar-card,.bc-card,.inv-card,.as-card,.tx-card,.pay-card,.dash-card,.fr-card,.set-card,.rp-card,.fc-company-summary-card,.fc-company-toolbar,.fc-company-tabs,.fc-company-table-card,.fc-master-toolbar,.fc-master-nav,.fc-master-list,.fc-master-detail,.bc-main-card,.inv-main-card,.as-main-card,.tx-main-card,.pay-main-card),
.fin-reports-page :where(.fr-card,.fr-filter-card,.fin-report-card),
.fin-requests-page :where(.fr-card,.fin-request-card) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.gl-btn,.vc-btn,.ap-btn,.ar-btn,.bc-btn,.inv-btn,.as-btn,.tx-btn,.pay-btn,.dash-btn,.fr-btn,.set-btn,.rp-btn,.fc-company-btn,.cs-btn,.cs-primary-btn,.gl-icon-btn,.vc-icon-btn,.ap-icon-btn,.ar-icon-btn,.bc-icon-btn,.inv-icon-btn,.as-icon-btn,.tx-icon-btn,.pay-icon-btn),
.fin-reports-page :where(button,a,.fr-btn),
.fin-requests-page :where(button,a,.fr-btn) {
    background: var(--erp-action-secondary-bg, var(--erp-surface)) !important;
    color: var(--erp-action-secondary-text, var(--erp-text)) !important;
    border: 1px solid var(--erp-action-secondary-border, var(--erp-control-border)) !important;
    border-radius: var(--erp-radius-sm) !important;
    box-shadow: none !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-primary-btn,.vc-primary-btn,.ap-primary-btn,.ar-primary-btn,.bc-primary-btn,.inv-primary-btn,.as-primary-btn,.tx-primary-btn,.pay-primary-btn,.dash-primary-btn,.fr-btn.primary,.fr-btn-primary,.set-primary-btn,.rp-primary,.fc-company-btn.primary,.cs-primary-btn),
.fin-reports-page :where(.primary,.fr-btn-primary),
.fin-requests-page :where(.primary,.fr-btn-primary) {
    background: var(--erp-action-primary-bg, var(--erp-primary-dark)) !important;
    color: var(--erp-action-primary-text, var(--erp-white)) !important;
    border-color: var(--erp-action-primary-border, var(--erp-primary-dark)) !important;
    box-shadow: none !important;
}
.finance-page :where(.gl-primary-btn,.vc-primary-btn,.ap-primary-btn,.ar-primary-btn,.bc-primary-btn,.inv-primary-btn,.as-primary-btn,.tx-primary-btn,.pay-primary-btn,.dash-primary-btn,.fr-btn.primary,.fr-btn-primary,.set-primary-btn,.rp-primary,.fc-company-btn.primary) :where(svg,i),
.fin-reports-page :where(.primary,.fr-btn-primary) :where(svg,i),
.fin-requests-page :where(.primary,.fr-btn-primary) :where(svg,i) {
    color: var(--erp-action-primary-text, var(--erp-white)) !important;
    stroke: var(--erp-action-primary-text, var(--erp-white)) !important;
}
.finance-page :where(.gl-btn,.vc-btn,.ap-btn,.ar-btn,.bc-btn,.inv-btn,.as-btn,.tx-btn,.pay-btn,.dash-btn,.fr-btn,.set-btn,.rp-btn,.fc-company-btn):hover,
.fin-reports-page :where(button,a,.fr-btn):hover,
.fin-requests-page :where(button,a,.fr-btn):hover {
    background: var(--erp-action-hover-bg, var(--erp-surface-soft)) !important;
    color: var(--erp-text) !important;
    border-color: var(--erp-line-strong) !important;
    transform: none !important;
}
.finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters,.dash-toolbar,.fc-company-toolbar,.cs-filters,.fc-master-toolbar),
.fin-reports-page :where(.fr-filter-card,.fin-reports-toolbar),
.fin-requests-page :where(.fr-filter-card,.fin-requests-toolbar) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 10px !important;
    gap: 8px !important;
    margin-bottom: 12px !important;
}
.finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters) {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: nowrap !important;
}
.finance-page :where(.gl-search-wrap,.vc-search-wrap,.ap-search-wrap,.ar-search-wrap,.bc-search-wrap,.inv-search-wrap,.as-search-wrap,.tx-search-wrap,.pay-search-wrap) {
    flex: 1 1 320px !important;
    min-width: 240px !important;
}
.finance-page :where(.gl-select,.vc-select,.ap-select,.ar-select,.bc-select,.inv-select,.as-select,.tx-select,.pay-select) {
    flex: 0 0 138px !important;
}
.finance-page :where(input,select,textarea,.gl-search,.gl-select,.gl-input,.vc-search,.vc-select,.vc-input,.vc-textarea,.ap-search,.ap-select,.ap-input,.ar-search,.ar-select,.ar-input,.bc-search,.bc-select,.bc-input,.bc-textarea,.inv-search,.inv-select,.inv-input,.inv-textarea,.as-search,.as-select,.as-input,.tx-search,.tx-select,.tx-input,.pay-search,.pay-select,.pay-input,.dash-select,.dash-input,.fr-select,.fr-input,.fc-company-input,.fc-company-select,.fc-company-textarea),
.fin-reports-page :where(input,select,textarea),
.fin-requests-page :where(input,select,textarea) {
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm) !important;
    box-shadow: none !important;
    font-weight: 550 !important;
}
.finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row,.fc-company-summary,.cs-kpi-row),
.fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
.fin-requests-page :where(.fr-kpis,.fin-requests-kpis) {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 12px !important;
}
.finance-page :where(.gl-kpi,.vc-kpi,.ap-kpi,.ar-kpi,.bc-kpi,.inv-kpi,.as-kpi,.tx-kpi,.pay-kpi,.dash-kpi-card,.fc-company-summary-card),
.fin-reports-page :where(.fin-report-kpi-card,.fr-kpi),
.fin-requests-page :where(.fr-kpi,.fin-request-kpi) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.gl-kpi::after,.vc-kpi::after,.ap-kpi::after,.ar-kpi::after,.bc-kpi::after,.inv-kpi::after,.as-kpi::after,.tx-kpi::after,.pay-kpi::after) { display: none !important; }
.finance-page :where(.gl-kpi strong,.vc-kpi strong,.ap-kpi-value,.ar-kpi-value,.bc-kpi-value,.inv-kpi-value,.as-kpi-value,.tx-kpi-value,.pay-kpi-value,.dash-kpi-card strong),
.fin-reports-page :where(.fin-report-kpi-value,.fr-kpi strong),
.fin-requests-page :where(.fr-kpi strong) {
    color: var(--erp-text) !important;
    font-weight: 600 !important;
}
.fincore-cs-page :where(.cs-kpi-row,.fc-company-summary,.gl-kpi-row) {
    display: grid !important;
    grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 14px !important;
}
.fincore-cs-page :where(.cs-kpi-row,.fc-company-summary,.gl-kpi-row) > *:nth-child(n+7) { display: none !important; }
.finance-page :where(.gl-tabs,.vc-tabs,.ap-tabs,.ar-tabs,.bc-tabs,.inv-tabs,.as-tabs,.tx-tabs,.pay-tabs,.fr-tabs,.fc-company-tabs,.cs-tabs,.fc-master-nav),
.fin-reports-page :where(.fr-tabs),
.fin-requests-page :where(.fr-tabs) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    padding: 6px !important;
    gap: 6px !important;
}
.finance-page :where(.gl-tab,.vc-tab,.ap-tab,.ar-tab,.bc-tab,.inv-tab,.as-tab,.tx-tab,.pay-tab,.fr-tab,.fc-company-tab,.cs-tab,.fc-master-nav-item),
.fin-reports-page :where(.fr-tab),
.fin-requests-page :where(.fr-tab) {
    background: transparent !important;
    color: var(--erp-muted) !important;
    border: 1px solid transparent !important;
    border-radius: var(--erp-radius-sm) !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active,.cs-tab.is-active,.fc-master-nav-item.is-active),
.fin-reports-page :where(.fr-tab.is-active),
.fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-primary-dark) !important;
    color: var(--erp-white) !important;
    border-color: var(--erp-primary-dark) !important;
}
html[data-theme="dark"] .finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active,.cs-tab.is-active,.fc-master-nav-item.is-active),
html[data-theme="dark"] .fin-reports-page :where(.fr-tab.is-active),
html[data-theme="dark"] .fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-white) !important;
    color: var(--erp-black) !important;
    border-color: var(--erp-white) !important;
}
.finance-page :where(.gl-table-wrap,.vc-table-wrap,.ap-table-wrap,.ar-table-wrap,.bc-table-wrap,.inv-table-wrap,.as-table-wrap,.tx-table-wrap,.pay-table-wrap,.fr-table-wrap,.fc-company-table-wrap,.fc-master-list-table),
.fin-reports-page :where(.fr-table-wrap),
.fin-requests-page :where(.fr-table-wrap) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    overflow: auto !important;
}
.finance-page :where(table,.gl-table,.vc-table,.ap-table,.ar-table,.bc-table,.inv-table,.as-table,.tx-table,.pay-table,.fr-table,.fc-company-table),
.fin-reports-page :where(table),
.fin-requests-page :where(table) {
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border-collapse: collapse !important;
}
.finance-page :where(th,.gl-table th,.vc-table th,.ap-table th,.ar-table th,.bc-table th,.inv-table th,.as-table th,.tx-table th,.pay-table th,.fr-table th,.fc-company-table th),
.fin-reports-page :where(th),
.fin-requests-page :where(th) {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    border-bottom: 1px solid var(--erp-line) !important;
    font-weight: 600 !important;
}
.finance-page :where(td,.gl-table td,.vc-table td,.ap-table td,.ar-table td,.bc-table td,.inv-table td,.as-table td,.tx-table td,.pay-table td,.fr-table td,.fc-company-table td),
.fin-reports-page :where(td),
.fin-requests-page :where(td) {
    color: var(--erp-text-soft) !important;
    border-bottom: 1px solid var(--erp-line) !important;
    font-weight: 450 !important;
}
.finance-page :where(.bc-status-strip,.inv-status-strip) {
    height: 0 !important;
    min-height: 0 !important;
    opacity: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
}
.finance-page :where(.vc-detail-panel) {
    display: none !important;
}
@media (max-width: 1100px) {
    .finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row),
    .fincore-cs-page :where(.cs-kpi-row,.fc-company-summary) { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters) { flex-wrap: wrap !important; }
    .finance-page :where(.gl-search-wrap,.vc-search-wrap,.ap-search-wrap,.ar-search-wrap,.bc-search-wrap,.inv-search-wrap,.as-search-wrap,.tx-search-wrap,.pay-search-wrap,.gl-select,.vc-select,.ap-select,.ar-select,.bc-select,.inv-select,.as-select,.tx-select,.pay-select) { flex: 1 1 180px !important; }
}
@media (max-width: 640px) {
    .finance-page :where(.dash-hero,.fc-company-top,.fc-master-header,.gl-page-head,.cs-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
    .fin-reports-page :where(.fr-hero,.fin-reports-hero,.fin-reports-head),
    .fin-requests-page :where(.fr-hero,.fin-requests-head) { flex-direction: column !important; align-items: stretch !important; }
    .finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row),
    .fincore-cs-page :where(.cs-kpi-row,.fc-company-summary),
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: 1fr !important; }
}
</style>


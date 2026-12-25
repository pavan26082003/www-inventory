<section
    class="finance-page fincore-gl-page"
    data-gl-ledger-page
    data-gl-api-data="<?= esc(site_url('finance/general-ledger/data')) ?>"
    data-gl-api-save="<?= esc(site_url('finance/general-ledger/save')) ?>"
    data-gl-api-delete="<?= esc(site_url('finance/general-ledger/delete')) ?>"
    data-gl-api-duplicate="<?= esc(site_url('finance/general-ledger/duplicate')) ?>"
    data-gl-api-record-detail="<?= esc(site_url('finance/general-ledger/record-detail')) ?>"
    data-gl-api-sync-ledger="<?= esc(site_url('finance/general-ledger/sync-ledger')) ?>"
    data-finance-auth-query="<?= esc($finance_auth_query ?? '') ?>"
    data-vouchers-page-url="<?= esc(site_url('finance/page/vouchers')) ?>"
>
    <style>
        .fincore-gl-page {
            --gl-bg: var(--finance-bg, #f6f8fb);
            --gl-card: var(--finance-surface, #ffffff);
            --gl-card-soft: var(--finance-surface-2, #f8fafc);
            --gl-text: var(--finance-text, #162033);
            --gl-muted: var(--finance-muted, #6b7280);
            --gl-line: var(--finance-line, #e5eaf2);
            --gl-blue: var(--finance-blue, #2563eb);
            --gl-blue-soft: var(--finance-blue-soft, #eff6ff);
            --gl-blue-line: var(--finance-blue-line, #bfdbfe);
            --gl-green: var(--finance-green, #059669);
            --gl-orange: var(--finance-orange, #d97706);
            --gl-red: var(--finance-red, #dc2626);
            --gl-radius-lg: var(--finance-radius-lg, 22px);
            --gl-radius-md: var(--finance-radius-md, 15px);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--gl-text);
        }
        .fincore-gl-page *, .fincore-gl-page *::before, .fincore-gl-page *::after { box-sizing: border-box; }
        .fincore-gl-page button, .fincore-gl-page input, .fincore-gl-page select, .fincore-gl-page textarea { font: inherit; }
        .fincore-gl-page button { cursor: pointer; }
        .gl-card { background: var(--gl-card); border: 1px solid var(--gl-line); border-radius: var(--gl-radius-lg); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .gl-page-head { display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-bottom: 12px; }
        .gl-head-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
        .gl-btn, .gl-primary-btn, .gl-icon-btn { border: 1px solid var(--gl-line); background: #fff; color: var(--gl-text); border-radius: 11px; min-height: 36px; padding: 8px 11px; font-size: 11px; font-weight: 650; display: inline-flex; align-items: center; justify-content: center; gap: 7px; white-space: nowrap; transition: 0.18s ease; }
        .gl-btn:hover, .gl-icon-btn:hover { background: var(--gl-blue-soft); border-color: var(--gl-blue-line); color: var(--gl-blue); }
        .gl-primary-btn { background: var(--gl-blue); border-color: var(--gl-blue); color: #fff; box-shadow: 0 10px 22px rgba(37, 99, 235, 0.20); }
        .gl-primary-btn:hover { transform: translateY(-1px); }
        .gl-icon-btn { width: 34px; height: 34px; padding: 0; border-radius: 10px; }
        .gl-btn svg, .gl-primary-btn svg, .gl-icon-btn svg { width: 15px; height: 15px; }
        .gl-filters { display: grid; grid-template-columns: minmax(210px, 1.25fr) repeat(4, minmax(118px, 0.72fr)); gap: 8px; align-items: center; margin-bottom: 12px; padding: 10px; background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .gl-custom-dates { display: none; grid-template-columns: repeat(2, minmax(118px, 1fr)); gap: 8px; }
        .gl-custom-dates.is-visible { display: grid; }
        .gl-search, .gl-select, .gl-input, .gl-textarea { width: 100%; min-height: 36px; border: 1px solid var(--gl-line); border-radius: 11px; background: #fff; color: var(--gl-text); outline: none; padding: 8px 10px; font-size: 11px; font-weight: 600; }
        .gl-search-wrap { position: relative; }
        .gl-search-wrap i { position: absolute; left: 10px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--gl-muted); }
        .gl-search-wrap .gl-search { padding-left: 32px; }
        .gl-loading-line { height: 4px; border-radius: 999px; overflow: hidden; background: #edf2f8; margin-bottom: 12px; }
        .gl-loading-line span { display: block; width: 0; height: 100%; background: var(--gl-blue); transition: width .25s ease; }
        .gl-loading-line.is-loading span { width: 65%; animation: glLoad 1.1s infinite ease-in-out; }
        .gl-warning { margin: -4px 0 12px; border: 1px solid #fed7aa; background: #fff7ed; color: #9a3412; border-radius: 14px; padding: 10px 12px; font-size: 11.5px; font-weight: 650; line-height: 1.4; }
        .gl-warning[hidden] { display: none; }
        @keyframes glLoad { 0%{transform:translateX(-100%)} 100%{transform:translateX(165%)} }
        .gl-kpi-row { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; width: 100%; }
        .gl-kpi {
            min-height: 118px; border: 1px solid rgba(124, 58, 237, .10); background: linear-gradient(180deg, rgba(255,255,255,.98) 0%, rgba(250,248,255,.88) 100%);
            border-radius: 18px; padding: 16px 14px 12px; display: grid; grid-template-columns: 40px minmax(0, 1fr); gap: 12px; align-items: start;
            text-align: left; box-shadow: 0 14px 34px rgba(61, 48, 122, .07); transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease, background .2s ease;
        }
        .gl-kpi:hover, .gl-kpi.is-active {
            transform: translateY(-2px); border-color: rgba(124, 58, 237, .28);
            box-shadow: 0 20px 44px rgba(124, 58, 237, .12); background: linear-gradient(180deg, #ffffff 0%, #f5f3ff 100%);
        }
        .gl-kpi-icon { width: 40px; height: 40px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, rgba(124,58,237,.13), rgba(124,58,237,.055)); }
        .gl-kpi-icon svg { width: 19px; height: 19px; }
        .gl-kpi-icon.blue { color: var(--gl-blue); }
        .gl-kpi-icon.green { color: var(--gl-green); background: linear-gradient(135deg, rgba(5,150,105,.12), rgba(5,150,105,.04)); }
        .gl-kpi-icon.orange { color: var(--gl-orange); background: linear-gradient(135deg, rgba(217,119,6,.14), rgba(217,119,6,.05)); }
        .gl-kpi-icon.red { color: var(--gl-red); background: linear-gradient(135deg, rgba(220,38,38,.12), rgba(220,38,38,.04)); }
        .gl-kpi-copy { min-width: 0; }
        .gl-kpi small { display: block; color: #34405d; font-size: 10px; font-weight: 700; line-height: 1.15; margin-bottom: 7px; letter-spacing: .04em; text-transform: uppercase; }
        .gl-kpi strong { display: block; color: #08132c; font-size: 20px; font-weight: 700; line-height: 1.08; letter-spacing: -.03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gl-kpi-note { display: block; margin-top: 8px; color: var(--gl-green); font-size: 10px; line-height: 1.2; font-weight: 650; }
        .gl-kpi-note.is-warn { color: var(--gl-orange); }
        .gl-kpi-note.is-bad { color: var(--gl-red); }
        .gl-workspace-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; align-items: start; }
        .gl-main-panel { min-width: 0; overflow: hidden; }
        .gl-panel-head, .gl-detail-head { padding: 12px 14px 0; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .gl-section-title strong, .gl-side-title strong { display: block; color: #061329; font-size: 13px; font-weight: 650; }
        .gl-section-title span, .gl-side-title span { display: block; margin-top: 3px; color: var(--gl-muted); font-size: 11px; font-weight: 550; line-height: 1.3; }
        .gl-tabs { display: none !important; }
        .gl-tab { flex: 0 0 auto; border: 1px solid var(--gl-line); background: #fff; color: #334155; border-radius: 999px; padding: 8px 11px; font-size: 10.5px; font-weight: 650; white-space: nowrap; transition: 0.18s ease; }
        .gl-tab:hover, .gl-tab.is-active { background: var(--gl-blue-soft); border-color: var(--gl-blue-line); color: var(--gl-blue); }
        .gl-table-wrap { width: 100%; overflow-x: auto; padding: 12px 14px 0; }
        .gl-table { width: 100%; min-width: 980px; border-collapse: separate; border-spacing: 0; }
        .gl-table th, .gl-table td { border-bottom: 1px solid var(--gl-line); padding: 11px 9px; text-align: left; font-size: 12px; font-weight: 550; white-space: nowrap; vertical-align: middle; }
        .gl-table th { position: sticky; top: 0; z-index: 1; color: #475569; background: var(--gl-card-soft); font-weight: 650; }
        .gl-table td:first-child, .gl-table th:first-child { padding-left: 0; }
        .gl-table-actions { display: inline-flex; align-items: center; gap: 6px; }
        .gl-badge { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; padding: 4px 9px; font-size: 10.5px; font-weight: 650; background: var(--gl-blue-soft); color: var(--gl-blue); }
        .gl-badge.is-green { background: #ecfdf5; color: var(--gl-green); }
        .gl-badge.is-orange { background: #fff7ed; color: var(--gl-orange); }
        .gl-badge.is-red { background: #fef2f2; color: var(--gl-red); }
        .gl-badge.is-muted { background: #f1f5f9; color: #64748b; }
        .gl-pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px 14px; color: var(--gl-muted); font-size: 11px; font-weight: 600; }
        .gl-bottom-analytics { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; min-width: 0; }
        .gl-side-card { padding: 14px; overflow: hidden; }
        .gl-balance-box { display: grid; gap: 8px; margin-top: 12px; }
        .gl-balance-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; align-items: center; border-bottom: 1px solid #e8eef7; padding-bottom: 8px; color: #334155; font-size: 11px; font-weight: 600; }
        .gl-balance-row:last-child { border-bottom: 0; padding-bottom: 0; }
        .gl-balance-row strong { color: #061329; font-weight: 650; white-space: nowrap; }
        .gl-mini-chart { display: flex; align-items: flex-end; gap: 8px; height: 112px; margin-top: 16px; padding: 0 4px 4px; border-bottom: 1px solid var(--gl-line); }
        .gl-mini-bar { flex: 1; min-width: 18px; border-radius: 9px 9px 0 0; background: linear-gradient(180deg, #60a5fa, #2563eb); position: relative; }
        .gl-mini-bar span { position: absolute; left: 50%; bottom: -22px; transform: translateX(-50%); color: var(--gl-muted); font-size: 9px; font-weight: 650; white-space: nowrap; }
        .gl-posting-preview { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 12px; }
        .gl-mini-metric { border: 1px solid var(--gl-line); border-radius: 14px; background: var(--gl-card-soft); padding: 10px; min-width: 0; }
        .gl-mini-metric small { display: block; color: var(--gl-muted); font-size: 9px; font-weight: 650; }
        .gl-mini-metric strong { display: block; margin-top: 5px; color: #061329; font-size: 12px; font-weight: 650; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .gl-detail-card { margin-bottom: 12px; overflow: hidden; display: none; }
        .gl-detail-card.is-visible { display: block; }
        .gl-record-detail { margin: 0 14px 14px; overflow: hidden; display: none; border: 1px solid var(--gl-blue-line); background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .gl-record-detail.is-visible { display: block; animation: glDetailIn .22s ease; }
        @keyframes glDetailIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        .gl-record-body { padding: 0 14px 14px; display: grid; gap: 12px; }
        .gl-record-counts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .gl-record-count { border: 1px solid var(--gl-line); border-radius: 14px; background: #fff; padding: 10px 12px; }
        .gl-record-count small { display: block; color: var(--gl-muted); font-size: 9px; font-weight: 650; text-transform: uppercase; letter-spacing: .03em; }
        .gl-record-count strong { display: block; margin-top: 5px; color: #061329; font-size: 16px; font-weight: 700; }
        .gl-record-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .gl-record-meta-item { border: 1px solid var(--gl-line); border-radius: 12px; background: #fff; padding: 10px 12px; min-width: 0; }
        .gl-record-meta-item small { display: block; color: var(--gl-muted); font-size: 9px; font-weight: 650; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 4px; }
        .gl-record-meta-item span { display: block; color: #061329; font-size: 11.5px; font-weight: 650; line-height: 1.35; word-break: break-word; }
        .gl-record-flow { display: grid; gap: 8px; }
        .gl-flow-step { display: grid; grid-template-columns: 28px minmax(0, 1fr) auto; gap: 10px; align-items: start; border: 1px solid var(--gl-line); border-radius: 12px; background: #fff; padding: 10px 12px; }
        .gl-flow-step-num { width: 28px; height: 28px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; background: var(--gl-blue-soft); color: var(--gl-blue); }
        .gl-flow-step.is-done .gl-flow-step-num { background: #ecfdf5; color: var(--gl-green); }
        .gl-flow-step.is-warning .gl-flow-step-num { background: #fff7ed; color: var(--gl-orange); }
        .gl-flow-step.is-pending .gl-flow-step-num { background: #f1f5f9; color: #64748b; }
        .gl-flow-step strong { display: block; color: #061329; font-size: 11.5px; font-weight: 700; }
        .gl-flow-step p { margin: 3px 0 0; color: var(--gl-muted); font-size: 10.5px; font-weight: 550; line-height: 1.35; }
        .gl-flow-step time { color: #64748b; font-size: 10px; font-weight: 650; white-space: nowrap; }
        .gl-record-section-title { padding: 0 2px; color: #061329; font-size: 11.5px; font-weight: 700; }
        .gl-voucher-link { display: inline-flex; align-items: center; gap: 6px; margin-top: 4px; font-size: 11px; font-weight: 650; color: var(--gl-info, #2563eb); text-decoration: none; }
        .gl-voucher-link:hover { text-decoration: underline; }
        .gl-table tbody tr.gl-row-selectable { cursor: pointer; transition: background .15s ease; }
        .gl-table tbody tr.gl-row-selectable:hover { background: rgba(37, 99, 235, .04); }
        .gl-table tbody tr.gl-row-selectable.is-selected { background: var(--gl-blue-soft); box-shadow: inset 3px 0 0 var(--gl-blue); }
        .gl-empty { width: 100%; min-height: 72px; display: flex; align-items: center; justify-content: center; text-align: center; color: var(--gl-muted); font-size: 12px; font-weight: 600; }
        .gl-toast { position: fixed; right: 24px; bottom: 24px; z-index: 80; min-width: 250px; max-width: 420px; transform: translateY(18px); opacity: 0; pointer-events: none; border: 1px solid var(--gl-blue-line); background: #fff; color: var(--gl-text); box-shadow: 0 18px 36px rgba(15, 23, 42, 0.16); border-radius: 16px; padding: 12px 14px; font-size: 12px; font-weight: 650; transition: .2s ease; }
        .gl-toast.is-visible { opacity: 1; transform: translateY(0); }
        .gl-toast.is-error { border-color: #fecaca; color: #991b1b; }
        .gl-modal-backdrop { position: fixed; inset: 0; z-index: 70; background: rgba(15, 23, 42, 0.34); display: flex; align-items: center; justify-content: center; padding: 18px; }
        .gl-modal-backdrop[hidden] { display: none; }
        .gl-modal { width: min(920px, 100%); max-height: 92vh; overflow: hidden; background: #fff; border-radius: 22px; box-shadow: 0 26px 90px rgba(15, 23, 42, 0.28); border: 1px solid var(--gl-line); display: flex; flex-direction: column; }
        .gl-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--gl-line); }
        .gl-modal-head strong { display: block; font-size: 15px; font-weight: 650; color: #061329; }
        .gl-modal-head span { display: block; margin-top: 4px; font-size: 11px; font-weight: 550; color: var(--gl-muted); }
        .gl-modal-body { padding: 16px 18px; overflow: auto; }
        .gl-form-grid { display: flex; flex-direction: column; gap: 14px; }
        .gl-form-section { display: flex; flex-direction: column; gap: 8px; }
        .gl-form-section-title { margin: 0; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; padding-bottom: 2px; border-bottom: 1px solid var(--gl-line, #e5eaf2); }
        .gl-form-section-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 14px; }
        .gl-field { min-width: 0; }
        .gl-field--full { grid-column: 1 / -1; }
        .gl-field label { display: block; margin: 0 0 5px; color: #475569; font-size: 10.5px; font-weight: 650; }
        .gl-field .gl-input, .gl-field .gl-select { width: 100%; box-sizing: border-box; }
        .gl-form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
        .gl-is-hidden, button.gl-is-hidden, .gl-btn.gl-is-hidden, .gl-primary-btn.gl-is-hidden { display: none !important; }
        @media (max-width: 1100px) { .gl-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)); } .gl-bottom-analytics { grid-template-columns: 1fr; } }
        @media (max-width: 980px) { .gl-page-head { justify-content: flex-start; } .gl-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } .gl-search-wrap, .gl-custom-dates { grid-column: 1 / -1; } .gl-posting-preview { grid-template-columns: 1fr; } }
        @media (max-width: 620px) { .gl-kpi-row, .gl-filters, .gl-form-section-fields { grid-template-columns: 1fr; } .gl-kpi strong { white-space: normal; } .gl-pagination { align-items: flex-start; flex-direction: column; } .gl-page-head, .gl-head-actions { justify-content: stretch; } .gl-btn, .gl-primary-btn { width: 100%; } }
    

/* =========================================================
   THEMEFORGE FINANCE PAGE OVERRIDES
   Match ThemeForge UI. Colors must come from global.css tokens.
========================================================= */
.finance-page,
.fin-reports-page,
.fin-requests-page {
    color: var(--erp-text) !important;
    font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
}
.finance-page *, .fin-reports-page *, .fin-requests-page * { box-sizing: border-box; }
.finance-page h1, .finance-page h2, .finance-page h3,
.fin-reports-page h1, .fin-reports-page h2, .fin-reports-page h3,
.fin-requests-page h1, .fin-requests-page h2, .fin-requests-page h3 { font-weight: 600 !important; letter-spacing: -0.01em !important; color: var(--erp-text) !important; }

/* Header/title cards */
.dash-hero,
.fc-company-top,
.gl-page-head,
.vc-head,
.ap-head,
.ar-head,
.bc-head,
.as-head,
.inv-head,
.tx-head,
.pay-head,
.fr-hero,
.set-hero,
.rp-hero,
.fin-reports-hero,
.fin-reports-head {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 20px 22px !important;
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 16px !important;
    margin-bottom: 14px !important;
}
.dash-hero h1,
.fc-company-title h1,
.gl-page-head h1,
.vc-title h1,
.ap-title h1,
.ar-title h1,
.bc-title h1,
.as-title h1,
.inv-title h1,
.tx-title h1,
.pay-title h1,
.fr-hero h1,
.set-title h1,
.rp-title h1,
.fin-reports-hero h1,
.fin-reports-head h1,
.fin-reports-title h1 {
    margin: 8px 0 4px !important;
    font-size: 26px !important;
    line-height: 1.1 !important;
    font-weight: 600 !important;
    color: var(--erp-text) !important;
}
.dash-hero p,
.fc-company-title p,
.gl-page-head p,
.vc-title p,
.ap-title p,
.ar-title p,
.bc-title p,
.as-title p,
.inv-title p,
.tx-title p,
.pay-title p,
.fr-hero p,
.set-title p,
.rp-title p,
.fin-reports-hero p,
.fin-reports-title p {
    margin: 0 !important;
    font-size: 13.5px !important;
    color: var(--erp-muted) !important;
    font-weight: 400 !important;
}

/* Badges/pills */
.dash-pill, .fc-company-pill, .gl-badge, .vc-badge, .ap-badge, .ar-badge,
.bc-badge, .as-badge, .inv-badge, .tx-badge, .pay-badge, .fr-badge,
.set-badge, .rp-badge, .fin-reports-badge, .fin-report-badge,
[class*="badge"], [class*="pill"] {
    border-radius: 999px !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    padding: 2px 8px !important;
    border: 1px solid var(--erp-primary-border) !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
}

/* Action buttons */
.dash-btn, .dash-primary-btn,
.fc-company-btn,
.gl-btn, .gl-primary-btn,
.vc-btn, .vc-primary,
.ap-btn, .ap-primary,
.ar-btn, .ar-primary,
.bc-btn, .bc-primary,
.as-btn, .as-primary,
.inv-btn, .inv-primary,
.tx-btn, .tx-primary,
.pay-btn, .pay-primary,
.fr-btn, .fr-primary,
.set-btn, .set-primary,
.rp-btn, .rp-primary,
.fin-report-btn,
button[class*="btn"], a[class*="btn"] {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    min-height: 34px !important;
    padding: 7px 12px !important;
    border-radius: var(--erp-radius-sm) !important;
    border: 1px solid var(--erp-control-border) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    font-size: 13px !important;
    font-weight: 550 !important;
    box-shadow: none !important;
}
.dash-primary-btn, .gl-primary-btn, .vc-primary, .ap-primary, .ar-primary, .bc-primary,
.as-primary, .inv-primary, .tx-primary, .pay-primary, .fr-primary, .set-primary, .rp-primary,
button[class*="primary"], a[class*="primary"] {
    background: var(--erp-primary) !important;
    color: var(--erp-primary-foreground) !important;
    border-color: var(--erp-primary) !important;
}
button[class*="btn"]:hover, a[class*="btn"]:hover { background: var(--erp-surface-hover) !important; }
button[class*="primary"]:hover, a[class*="primary"]:hover { background: var(--erp-primary-hover) !important; border-color: var(--erp-primary-hover) !important; }
button svg, a svg { width: 16px !important; height: 16px !important; }

/* KPI cards: ThemeForge style, one row desktop, max five visible. */
.dash-kpi-row,
.gl-kpi-row,
.vc-kpi-row,
.ap-kpi-row,
.ar-kpi-row,
.bc-kpi-row,
.as-kpi-row,
.inv-kpi-row,
.tx-kpi-row,
.pay-kpi-row,
.fin-reports-kpis {
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin: 0 0 14px !important;
    width: 100% !important;
}
.dash-kpi-row > *:nth-child(n+6),
.gl-kpi-row > *:nth-child(n+6),
.vc-kpi-row > *:nth-child(n+6),
.ap-kpi-row > *:nth-child(n+6),
.ar-kpi-row > *:nth-child(n+6),
.bc-kpi-row > *:nth-child(n+6),
.as-kpi-row > *:nth-child(n+6),
.inv-kpi-row > *:nth-child(n+6),
.tx-kpi-row > *:nth-child(n+6),
.pay-kpi-row > *:nth-child(n+6),
.fin-reports-kpis > *:nth-child(n+6) { display: none !important; }
.dash-kpi-card,
.gl-kpi,
.vc-kpi,
.ap-kpi,
.ar-kpi,
.bc-kpi,
.as-kpi,
.inv-kpi,
.tx-kpi,
.pay-kpi,
.fin-report-kpi-card {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    min-height: 96px !important;
    padding: 14px !important;
    display: grid !important;
    grid-template-columns: 36px minmax(0, 1fr) !important;
    gap: 12px !important;
    align-items: start !important;
    overflow: hidden !important;
    text-align: left !important;
}
.vc-kpi::after, .fin-report-kpi-card::after { display: none !important; }
.dash-kpi-icon, .gl-kpi-icon, .vc-kpi span i, .ap-kpi-icon, .ar-kpi-icon,
.bc-kpi-icon, .as-kpi-icon, .inv-kpi-icon, .tx-kpi-icon, .pay-kpi-icon, .fin-report-kpi-icon {
    width: 36px !important;
    height: 36px !important;
    border-radius: var(--erp-radius-sm) !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
    flex: 0 0 36px !important;
}
.dash-kpi-icon svg, .gl-kpi-icon svg, .ap-kpi-icon svg, .ar-kpi-icon svg,
.bc-kpi-icon svg, .as-kpi-icon svg, .inv-kpi-icon svg, .tx-kpi-icon svg, .pay-kpi-icon svg, .fin-report-kpi-icon svg { width: 18px !important; height: 18px !important; }
.dash-kpi-card small, .gl-kpi small, .vc-kpi span, .ap-kpi small, .ar-kpi small,
.bc-kpi-title, .as-kpi-title, .inv-kpi-title, .tx-kpi-title, .pay-kpi small, .fin-report-kpi-label {
    display: block !important;
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    line-height: 1.2 !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: .04em !important;
    margin: 0 0 4px !important;
}
.dash-kpi-card strong, .gl-kpi strong, .vc-kpi strong, .ap-kpi strong, .ar-kpi strong,
.bc-kpi-value, .as-kpi-value, .inv-kpi-value, .tx-kpi-value, .pay-kpi strong, .fin-report-kpi-value {
    display: block !important;
    color: var(--erp-text) !important;
    font-size: 22px !important;
    line-height: 1.05 !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    margin: 0 !important;
}
.dash-kpi-card span.note, .gl-kpi span span, .vc-kpi small, .ap-kpi span, .ar-kpi span,
.bc-kpi-note, .as-kpi-note, .inv-kpi-note, .tx-kpi-note, .pay-kpi span, .fin-report-kpi-change {
    display: block !important;
    color: var(--erp-muted) !important;
    font-size: 12px !important;
    font-weight: 400 !important;
    line-height: 1.3 !important;
    margin-top: 2px !important;
    background: transparent !important;
    border: 0 !important;
    padding: 0 !important;
}

/* Cards / sections / charts */
.dash-card, .fc-company-table-card, .gl-card, .gl-detail-card, .gl-side-card,
.vc-card, .ap-card, .ar-card, .ar-analytics-card, .bc-card, .bc-main-card,
.as-card, .as-main-card, .inv-card, .inv-main-card, .tx-card, .tx-main-card,
.pay-card, .pay-chart-card, .fr-card, .fr-table-card, .fin-report-chart-card,
.fin-report-card, .set-card, .set-notification-card, .rp-card, .rp-tabs-card {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    overflow: hidden !important;
}
.dash-card-head, .fc-company-table-head, .gl-panel-head, .ap-panel-head, .ar-panel-head,
.bc-section-head, .as-section-head, .inv-section-head, .tx-section-head, .pay-panel-head,
.fr-table-head, .fin-report-section-head, .set-section-head, .rp-panel-head, .rp-role-head {
    border-bottom: 1px solid var(--erp-line) !important;
    background: var(--erp-surface) !important;
    padding: 14px 16px !important;
}
.dash-card-head strong, .fc-company-table-title strong, .gl-panel-head strong,
.ap-panel-head strong, .ar-panel-head strong, .bc-section-head strong, .as-section-head strong,
.inv-section-head strong, .tx-section-head strong, .pay-panel-head strong, .fr-table-head strong,
.fin-report-section-head strong, .set-section-head strong, .rp-panel-head strong {
    color: var(--erp-text) !important;
    font-size: 15px !important;
    font-weight: 600 !important;
}

/* Tabs */
.fc-company-tabs, .gl-tabs, .vc-tabs, .ap-tabs, .ar-tabs, .bc-tabs, .as-tabs,
.inv-tabs, .tx-tabs, .pay-tabs, .fr-tabs, .fr-table-tabs, .rp-tabs, .set-tabs {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 6px !important;
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
    overflow-x: auto !important;
    margin-bottom: 12px !important;
}
.gl-main-panel .gl-tabs[data-gl-tabs] {
    display: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
    height: 0 !important;
    overflow: hidden !important;
}
.fc-company-tabs button, .gl-tab, .vc-tab, .ap-tab, .ar-tab, .bc-tab, .as-tab,
.inv-tab, .tx-tab, .pay-tab, .fr-tab, .rp-tab, .set-tab,
button[class*="tab"] {
    padding: 6px 12px !important;
    border-radius: var(--erp-radius-sm) !important;
    border: 1px solid transparent !important;
    background: transparent !important;
    color: var(--erp-muted) !important;
    font-size: 13px !important;
    font-weight: 550 !important;
    white-space: nowrap !important;
    box-shadow: none !important;
}
.fc-company-tabs button.is-active, .gl-tab.is-active, .vc-tab.is-active, .ap-tab.is-active, .ar-tab.is-active,
.bc-tab.is-active, .as-tab.is-active, .inv-tab.is-active, .tx-tab.is-active, .pay-tab.is-active,
.fr-tab.is-active, .rp-tab.is-active, .set-tab.is-active,
button[class*="tab"].is-active,
button[class*="tab"][aria-selected="true"] {
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
    border-color: var(--erp-primary-border) !important;
}

/* Filter/search bars */
.dash-toolbar, .fc-company-toolbar, .gl-filters, .vc-filters, .ap-filters, .ar-filters,
.bc-filters, .bc-toolbar, .as-filters, .as-toolbar, .inv-filters, .inv-toolbar,
.tx-filters, .tx-toolbar, .pay-filters, .pay-toolbar, .fr-filter-card, .set-toolbar {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    padding: 12px !important;
    margin-bottom: 12px !important;
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 8px !important;
}
input, select, textarea,
.fc-company-input, .fc-company-select, .gl-input, .gl-select, .vc-field, .ap-field, .ar-field,
.bc-field, .as-field, .inv-field, .tx-field, .pay-field, .fr-field, .set-input, .set-select {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm) !important;
    color: var(--erp-text) !important;
    font-size: 13px !important;
    min-height: 34px !important;
    padding: 7px 10px !important;
    outline: none !important;
}
input:focus, select:focus, textarea:focus { border-color: var(--erp-primary) !important; box-shadow: 0 0 0 3px var(--erp-primary-soft) !important; }

/* Tables */
.dash-table-wrap, .fc-company-table-wrap, .gl-table-wrap, .vc-table-wrap, .ap-table-wrap,
.ar-table-wrap, .bc-table-wrap, .as-table-wrap, .inv-table-wrap, .tx-table-wrap,
.pay-table-wrap, .fr-table-wrap, .fin-report-table-wrap, .rp-table-wrap, .set-table-wrap {
    width: 100% !important;
    overflow-x: auto !important;
    border: 0 !important;
    padding: 0 !important;
}
.dash-table, .fc-company-table, .gl-table, .vc-table, .ap-table, .ar-table,
.bc-table, .as-table, .inv-table, .tx-table, .pay-table, .fr-table,
.fin-report-main-table, .fin-report-mini-table, .rp-table, .set-table,
table[class*="table"] {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
    font-size: 13px !important;
}
.dash-table th, .fc-company-table th, .gl-table th, .vc-table th, .ap-table th, .ar-table th,
.bc-table th, .as-table th, .inv-table th, .tx-table th, .pay-table th, .fr-table th,
.fin-report-main-table th, .fin-report-mini-table th, .rp-table th, .set-table th,
table[class*="table"] th {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    text-transform: uppercase !important;
    letter-spacing: .04em !important;
    text-align: left !important;
    padding: 10px 14px !important;
    border-bottom: 1px solid var(--erp-line) !important;
    white-space: nowrap !important;
}
.dash-table td, .fc-company-table td, .gl-table td, .vc-table td, .ap-table td, .ar-table td,
.bc-table td, .as-table td, .inv-table td, .tx-table td, .pay-table td, .fr-table td,
.fin-report-main-table td, .fin-report-mini-table td, .rp-table td, .set-table td,
table[class*="table"] td {
    color: var(--erp-text) !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    padding: 12px 14px !important;
    border-bottom: 1px solid var(--erp-line) !important;
    background: transparent !important;
}
table[class*="table"] tr:hover td { background: var(--erp-surface-hover) !important; }

/* Status chips */
[class*="chip"], [class*="status"], [class*="badge"] {
    border-radius: 999px !important;
    font-weight: 550 !important;
}

/* Charts should be optional, compact and theme-driven. */
.dash-chart-area, .bc-chart, .as-chart, .inv-chart, .tx-chart, .pay-chart-bars,
.fin-report-chart-body {
    background: var(--erp-surface) !important;
    border-color: var(--erp-line) !important;
    color: var(--erp-text) !important;
}
.dash-chart-area *, .bc-chart *, .as-chart *, .inv-chart *, .tx-chart *, .pay-chart-bars *, .fin-report-chart-body * { color: inherit; }

/* No KPI/dashboard cards on config/setup-only pages. */
.fincore-settings-page .set-kpi-row,
.fincore-rp-page .rp-kpis,
.fc-company-page .fc-company-summary { display: none !important; }

@media (max-width: 1280px) {
  .dash-kpi-row, .gl-kpi-row, .vc-kpi-row, .ap-kpi-row, .ar-kpi-row, .bc-kpi-row,
  .as-kpi-row, .inv-kpi-row, .tx-kpi-row, .pay-kpi-row, .fin-reports-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 760px) {
  .dash-hero, .fc-company-top, .gl-page-head, .vc-head, .ap-head, .ar-head, .bc-head,
  .as-head, .inv-head, .tx-head, .pay-head, .fr-hero, .set-hero, .rp-hero,
  .fin-reports-hero, .fin-reports-head { flex-direction: column !important; align-items: stretch !important; padding: 16px !important; }
  .dash-kpi-row, .gl-kpi-row, .vc-kpi-row, .ap-kpi-row, .ar-kpi-row, .bc-kpi-row,
  .as-kpi-row, .inv-kpi-row, .tx-kpi-row, .pay-kpi-row, .fin-reports-kpis { grid-template-columns: 1fr !important; }
  .dash-hero h1, .fc-company-title h1, .gl-page-head h1, .vc-title h1, .ap-title h1,
  .ar-title h1, .bc-title h1, .as-title h1, .inv-title h1, .tx-title h1, .pay-title h1,
  .fr-hero h1, .set-title h1, .rp-title h1, .fin-reports-hero h1 { font-size: 22px !important; }
  button[class*="btn"], a[class*="btn"] { width: 100%; }
}



/* =========================================================
   COMPANY SETUP PATTERN FIX
   Header -> KPI row -> search/action bar -> table -> charts.
   Visible colors come from global.css variables only.
========================================================= */
.fincore-gl-page,
.fincore-voucher-page,
.fincore-ap-page,
.fincore-ar-page,
.fincore-bc-page,
.fincore-assets-db-page,
.fincore-inv-page,
.fincore-budget-db-page,
.fincore-tax-page,
.fincore-payroll-page {
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
    color: var(--erp-text) !important;
    font-family: var(--inv-font, var(--erp-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif)) !important;
}

.gl-page-head,
.vc-head,
.ap-head,
.ar-head,
.bc-head,
.as-head,
.inv-head,
.tx-head,
.pay-head {
    order: 1 !important;
    margin: 0 !important;
    padding: 20px 18px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 14px !important;
}

.gl-title,
.vc-title,
.ap-title,
.ar-title,
.bc-title,
.as-title,
.inv-title,
.tx-title,
.pay-title { min-width: 0 !important; }

.gl-title h1,
.vc-title h1,
.ap-title h1,
.ar-title h1,
.bc-title h1,
.as-title h1,
.inv-title h1,
.tx-title h1,
.pay-title h1 {
    margin: 0 !important;
    color: var(--erp-text) !important;
    font-size: 20px !important;
    line-height: 1.15 !important;
    font-weight: 600 !important;
    letter-spacing: -0.02em !important;
}

.gl-title p,
.vc-title p,
.ap-title p,
.ar-title p,
.bc-title p,
.as-title p,
.inv-title p,
.tx-title p,
.pay-title p {
    margin: 4px 0 0 !important;
    color: var(--erp-muted) !important;
    font-size: 11.5px !important;
    line-height: 1.35 !important;
    font-weight: 550 !important;
}

.gl-head-actions,
.vc-top-actions,
.ap-top-actions,
.ar-page-actions,
.bc-toolbar,
.as-toolbar,
.inv-toolbar,
.tx-toolbar,
.pay-toolbar {
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
    margin: 0 !important;
}

.gl-btn, .gl-primary-btn,
.vc-btn, .vc-primary-btn,
.ap-btn, .ap-primary-btn,
.ar-btn, .ar-primary-btn,
.bc-btn, .bc-primary-btn,
.as-btn, .as-primary-btn,
.inv-btn, .inv-primary-btn,
.tx-btn, .tx-primary-btn,
.pay-btn, .pay-primary-btn,
.gl-icon-btn,
.vc-icon-btn,
.ap-icon-btn,
.ar-icon-btn,
.bc-icon-btn,
.as-icon-btn,
.inv-icon-btn,
.tx-icon-btn,
.pay-icon-btn {
    min-height: 34px !important;
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    border: 1px solid var(--erp-control-border) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    box-shadow: none !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    padding: 0 11px !important;
}

.gl-primary-btn,
.vc-primary-btn,
.ap-primary-btn,
.ar-primary-btn,
.bc-primary-btn,
.as-primary-btn,
.inv-primary-btn,
.tx-primary-btn,
.pay-primary-btn {
    background: var(--erp-primary) !important;
    border-color: var(--erp-primary) !important;
    color: var(--erp-surface) !important;
}

.gl-btn:hover, .vc-btn:hover, .ap-btn:hover, .ar-btn:hover, .bc-btn:hover,
.as-btn:hover, .inv-btn:hover, .tx-btn:hover, .pay-btn:hover {
    background: var(--erp-surface-hover, var(--erp-primary-soft)) !important;
    border-color: var(--erp-line-strong) !important;
}

.gl-kpi-row,
.vc-kpi-row,
.ap-kpi-row,
.ar-kpi-row,
.bc-kpi-row,
.as-kpi-row,
.inv-kpi-row,
.tx-kpi-row,
.pay-kpi-row {
    order: 2 !important;
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    gap: 10px !important;
    width: 100% !important;
    margin: 0 !important;
}
.gl-kpi-row > *:nth-child(n+6),
.vc-kpi-row > *:nth-child(n+6),
.ap-kpi-row > *:nth-child(n+6),
.ar-kpi-row > *:nth-child(n+6),
.bc-kpi-row > *:nth-child(n+6),
.as-kpi-row > *:nth-child(n+6),
.inv-kpi-row > *:nth-child(n+6),
.tx-kpi-row > *:nth-child(n+6),
.pay-kpi-row > *:nth-child(n+6) { display: none !important; }

.gl-kpi,
.vc-kpi,
.ap-kpi,
.ar-kpi,
.bc-kpi,
.as-kpi,
.inv-kpi,
.tx-kpi,
.pay-kpi {
    min-height: 88px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
    padding: 12px !important;
    overflow: hidden !important;
}

.gl-kpi small,
.vc-kpi span,
.ap-kpi small,
.ar-kpi small,
.bc-kpi-title,
.as-kpi-title,
.inv-kpi-title,
.tx-kpi-title,
.pay-kpi small {
    color: var(--erp-muted) !important;
    font-size: 10px !important;
    font-weight: 600 !important;
    line-height: 1.15 !important;
    text-transform: uppercase !important;
    letter-spacing: .03em !important;
}

.gl-kpi strong,
.vc-kpi strong,
.ap-kpi strong,
.ar-kpi strong,
.bc-kpi-value,
.as-kpi-value,
.inv-kpi-value,
.tx-kpi-value,
.pay-kpi strong {
    color: var(--erp-text) !important;
    font-size: 19px !important;
    font-weight: 600 !important;
    line-height: 1.1 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

.gl-kpi span,
.vc-kpi small,
.ap-kpi span,
.ar-kpi span,
.bc-kpi-note,
.as-kpi-note,
.inv-kpi-note,
.tx-kpi-note,
.pay-kpi span {
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
    line-height: 1.25 !important;
}

.gl-kpi-icon,
.ap-kpi-icon,
.ar-kpi-icon,
.bc-kpi-icon,
.as-kpi-icon,
.inv-kpi-icon,
.tx-kpi-icon,
.pay-kpi-icon,
.vc-kpi span i {
    width: 32px !important;
    height: 32px !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    background: var(--erp-primary-soft) !important;
    color: var(--erp-primary) !important;
}

.gl-filters,
.vc-filters,
.ap-filters,
.ar-filters,
.bc-filters,
.as-filters,
.inv-filters,
.tx-filters,
.pay-filters,
.gl-custom-dates,
.ap-date-range,
.ar-custom-dates,
.bc-custom-dates,
.as-custom-dates,
.inv-custom-dates,
.tx-custom-dates,
.pay-custom-dates {
    order: 3 !important;
    margin: 0 !important;
    padding: 12px !important;
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
}

.gl-filters,
.vc-filters,
.ap-filters,
.ar-filters,
.bc-filters,
.as-filters,
.inv-filters,
.tx-filters,
.pay-filters {
    grid-template-columns: minmax(220px, 1.4fr) repeat(auto-fit, minmax(138px, 1fr)) !important;
    gap: 8px !important;
    align-items: end !important;
}

.gl-search,
.gl-select,
.gl-input,
.vc-search,
.vc-select,
.vc-input,
.ap-search,
.ap-select,
.ap-input,
.ar-search,
.ar-select,
.ar-input,
.bc-search,
.bc-select,
.bc-input,
.as-search,
.as-select,
.as-input,
.inv-search,
.inv-select,
.inv-input,
.tx-search,
.tx-select,
.tx-input,
.pay-search,
.pay-select,
.pay-input {
    min-height: 34px !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-control-border) !important;
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    font-size: 11.5px !important;
    font-weight: 550 !important;
}

.gl-card,
.vc-card,
.ap-card,
.ar-card,
.bc-card,
.as-card,
.inv-card,
.tx-card,
.pay-card {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    box-shadow: var(--erp-shadow-sm, var(--inv-shadow-sm)) !important;
}

.gl-workspace-grid,
.vc-main-panel,
.ap-main-panel,
.ar-main-panel,
.bc-main-card,
.as-main-card,
.inv-main-card,
.bc-main-card,
.tx-main-card,
.pay-main-panel {
    order: 4 !important;
    margin: 0 !important;
}

.gl-bottom-analytics,
.ap-analytics-bottom,
.ar-bottom-grid,
.bc-charts,
.as-charts,
.inv-charts,
.tx-charts,
.pay-charts {
    order: 5 !important;
    margin-top: 0 !important;
}

.gl-panel-head,
.vc-panel-head,
.ap-panel-head,
.ar-panel-head,
.bc-section-head,
.as-section-head,
.inv-section-head,
.tx-section-head,
.pay-panel-head {
    padding: 14px 14px 10px !important;
    border-bottom: 1px solid var(--erp-line) !important;
}

.gl-section-title strong,
.vc-section-title strong,
.ap-section-title strong,
.ar-section-title strong,
.bc-section-head strong,
.as-section-head strong,
.inv-section-head strong,
.tx-section-head strong,
.pay-section-title strong,
.bc-chart-title,
.as-chart-title,
.inv-chart-title,
.tx-chart-title,
.pay-chart-title strong {
    color: var(--erp-text) !important;
    font-size: 14px !important;
    font-weight: 600 !important;
}

.gl-section-title span,
.vc-section-title span,
.ap-section-title span,
.ar-section-title span,
.bc-section-head span,
.as-section-head span,
.inv-section-head span,
.tx-section-head span,
.pay-section-title span,
.pay-chart-title span {
    color: var(--erp-muted) !important;
    font-size: 11px !important;
    font-weight: 550 !important;
}

.gl-tabs,
.vc-tabs,
.ap-tabs,
.ar-tabs,
.bc-tabs,
.as-tabs,
.inv-tabs,
.tx-tabs,
.pay-tabs {
    background: var(--erp-surface) !important;
    border-top: 0 !important;
    border-bottom: 1px solid var(--erp-line) !important;
    padding: 8px 12px !important;
    gap: 7px !important;
}

.gl-tab,
.vc-tab,
.ap-tab,
.ar-tab,
.bc-tab,
.as-tab,
.inv-tab,
.tx-tab,
.pay-tab {
    border-radius: var(--erp-radius-sm, var(--inv-radius-sm, 6px)) !important;
    border: 1px solid var(--erp-line) !important;
    background: var(--erp-surface) !important;
    color: var(--erp-text-soft) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 7px 10px !important;
}

.gl-tab.is-active,
.vc-tab.is-active,
.ap-tab.is-active,
.ar-tab.is-active,
.bc-tab.is-active,
.as-tab.is-active,
.inv-tab.is-active,
.tx-tab.is-active,
.pay-tab.is-active {
    background: var(--erp-primary-soft) !important;
    border-color: var(--erp-primary-border) !important;
    color: var(--erp-primary) !important;
}

.gl-table-wrap,
.vc-table-wrap,
.ap-table-wrap,
.ar-table-wrap,
.bc-table-wrap,
.as-table-wrap,
.inv-table-wrap,
.tx-table-wrap,
.pay-table-wrap {
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md, var(--inv-radius-md, 8px)) !important;
    overflow-x: auto !important;
}

.gl-table th, .vc-table th, .ap-table th, .ar-table th, .bc-table th, .as-table th, .inv-table th, .tx-table th, .pay-table th {
    background: var(--erp-surface-soft) !important;
    color: var(--erp-muted) !important;
    font-size: 10.5px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: .03em !important;
}

.gl-table td, .vc-table td, .ap-table td, .ar-table td, .bc-table td, .as-table td, .inv-table td, .tx-table td, .pay-table td {
    color: var(--erp-text-soft) !important;
    font-size: 11.5px !important;
    font-weight: 550 !important;
    border-bottom: 1px solid var(--erp-line) !important;
}

.gl-empty,
.vc-empty,
.ap-empty,
.ar-empty,
.bc-empty,
.as-empty,
.inv-empty,
.tx-empty,
.pay-empty {
    color: var(--erp-muted) !important;
    background: var(--erp-surface) !important;
}

@media (max-width: 1280px) {
    .gl-kpi-row,
    .vc-kpi-row,
    .ap-kpi-row,
    .ar-kpi-row,
    .bc-kpi-row,
    .as-kpi-row,
    .inv-kpi-row,
    .tx-kpi-row,
    .pay-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
}
@media (max-width: 760px) {
    .gl-page-head,
    .vc-head,
    .ap-head,
    .ar-head,
    .bc-head,
    .as-head,
    .inv-head,
    .tx-head,
    .pay-head { flex-direction: column !important; align-items: stretch !important; }
    .gl-head-actions,
    .vc-top-actions,
    .ap-top-actions,
    .ar-page-actions,
    .bc-toolbar,
    .as-toolbar,
    .inv-toolbar,
    .tx-toolbar,
    .pay-toolbar { justify-content: flex-start !important; }
    .gl-kpi-row,
    .vc-kpi-row,
    .ap-kpi-row,
    .ar-kpi-row,
    .bc-kpi-row,
    .as-kpi-row,
    .inv-kpi-row,
    .tx-kpi-row,
    .pay-kpi-row,
    .gl-filters,
    .vc-filters,
    .ap-filters,
    .ar-filters,
    .bc-filters,
    .as-filters,
    .inv-filters,
    .tx-filters,
    .pay-filters { grid-template-columns: 1fr !important; }
}



/* FINAL FILTER BAR STANDARD: search + period + status only */
.gl-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.gl-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.gl-filters .gl-select { flex: 0 0 160px !important; }
.gl-filters .gl-search, .gl-filters .gl-select, .gl-filters .gl-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
.gl-custom-dates { flex: 0 0 320px !important; }
@media (max-width: 900px) { .gl-filters { flex-wrap: wrap !important; } .gl-search-wrap, .gl-filters .gl-select, .gl-custom-dates { flex: 1 1 100% !important; min-width: 0 !important; } }

/* General Ledger — polished KPI cards */
.fincore-gl-page .gl-kpi-row {
    grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
    gap: 12px !important;
    margin-bottom: 14px !important;
}
.fincore-gl-page .gl-kpi-row > *:nth-child(n+6) {
    display: grid !important;
}
.fincore-gl-page .gl-kpi {
    min-height: 118px !important;
    border-radius: 18px !important;
    padding: 16px 14px 12px !important;
    grid-template-columns: 40px minmax(0, 1fr) !important;
    border: 1px solid rgba(124, 58, 237, .10) !important;
    background: linear-gradient(180deg, rgba(255,255,255,.98) 0%, rgba(250,248,255,.88) 100%) !important;
    box-shadow: 0 14px 34px rgba(61, 48, 122, .07) !important;
}
.fincore-gl-page .gl-kpi:hover,
.fincore-gl-page .gl-kpi.is-active {
    transform: translateY(-2px) !important;
    border-color: rgba(124, 58, 237, .28) !important;
    box-shadow: 0 20px 44px rgba(124, 58, 237, .12) !important;
}
.fincore-gl-page .gl-kpi-icon {
    width: 40px !important;
    height: 40px !important;
    border-radius: 14px !important;
}
.fincore-gl-page .gl-kpi strong {
    font-size: 20px !important;
    font-weight: 700 !important;
}
.fincore-gl-page .gl-kpi small {
    font-size: 10px !important;
    letter-spacing: .04em !important;
    text-transform: uppercase !important;
}
@media (max-width: 1280px) {
    .fincore-gl-page .gl-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
    .gl-record-meta, .gl-record-counts { grid-template-columns: 1fr !important; }
}
@media (max-width: 760px) {
    .fincore-gl-page .gl-kpi-row { grid-template-columns: 1fr !important; }
    .fincore-gl-page .gl-kpi strong { white-space: normal !important; }
}
</style>

    <div class="gl-toast" data-gl-toast></div>

    <div class="gl-card" style="padding:12px 16px;margin-bottom:12px;">
        <strong>Chart of Accounts</strong>
        <p style="margin:4px 0 0;color:var(--gl-muted);font-size:12px;">Create Groups and Ledgers from Accounting (F4–F9 voucher workspace). Account Type is derived from <em>Under</em>. This page remains the detailed ledger register.</p>
    </div>

    <div class="gl-page-head">
        <div class="gl-title">
            <h1>General Ledger</h1>
            <p>Ledger entries, chart of accounts, voucher status and posting checks.</p>
        </div>
        <div class="gl-head-actions">
            <button class="gl-btn" type="button" data-gl-action="sync-ledger" hidden><i data-lucide="refresh-ccw"></i>Sync Vouchers to Ledger</button>
            <button class="gl-btn" type="button" data-gl-action="export"><i data-lucide="download"></i>Export</button>
            <button class="gl-primary-btn" type="button" data-gl-action="create"><i data-lucide="plus"></i>Create Ledger</button>
        </div>
    </div>

    <div class="gl-kpi-row" data-gl-kpis></div>

<div class="gl-filters gl-card">
        <div class="gl-search-wrap">
            <i data-lucide="search"></i>
            <input class="gl-search" type="search" placeholder="Search account, voucher, narration, status..." data-gl-search>
        </div>
        <select class="gl-select" data-gl-filter="period">
            <option value="all" selected>All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
            <option value="custom">Custom Date</option>
        </select>
        <select class="gl-select" data-gl-filter="status">
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="draft">Draft</option>
            <option value="posted">Posted</option>
            <option value="approved">Approved</option>
            <option value="balanced">Balanced</option>
            <option value="review">Review</option>
            <option value="difference">Difference</option>
            <option value="inactive">Inactive</option>
        </select>
        <select class="gl-select" data-gl-filter="account_group" data-gl-filter-group-wrap>
            <option value="">All Groups</option>
        </select>
        <div class="gl-custom-dates" data-gl-custom-dates>
            <input class="gl-input" type="date" data-gl-filter="from_date" aria-label="From date">
            <input class="gl-input" type="date" data-gl-filter="to_date" aria-label="To date">
        </div>
    </div>

    <div class="gl-loading-line" data-gl-loader><span></span></div>
    <div class="gl-warning" hidden data-gl-warning></div>

    <article class="gl-card gl-detail-card" data-gl-detail-card>
        <div class="gl-detail-head">
            <div class="gl-section-title">
                <strong data-gl-detail-title>KPI Detail</strong>
                <span data-gl-detail-subtitle>Detailed records behind the selected KPI.</span>
            </div>
            <button class="gl-btn" type="button" data-gl-action="clear-detail"><i data-lucide="x"></i>Close detail</button>
        </div>
        <div data-gl-detail-table></div>
    </article>

    <div class="gl-workspace-grid">
        <article class="gl-card gl-main-panel">
            <div class="gl-panel-head">
                <div class="gl-section-title">
                    <strong data-gl-active-title>Chart of Accounts</strong>
                    <span data-gl-active-subtitle>Structured ledger master used by journal and voucher posting.</span>
                </div>
                <div class="gl-head-actions">
                    <button class="gl-btn" type="button" data-gl-action="refresh"><i data-lucide="refresh-cw"></i>Refresh</button>
                </div>
            </div>
            <div class="gl-tabs" data-gl-tabs hidden></div>
            <div data-gl-table></div>
            <article class="gl-card gl-record-detail" data-gl-record-detail>
                <div class="gl-detail-head">
                    <div class="gl-section-title">
                        <strong data-gl-record-title>Record Detail</strong>
                        <span data-gl-record-subtitle>Select a table row to inspect how the ledger entry was created.</span>
                    </div>
                    <button class="gl-btn" type="button" data-gl-action="clear-record"><i data-lucide="x"></i>Close</button>
                </div>
                <div class="gl-record-body" data-gl-record-body></div>
            </article>
        </article>

        <section class="gl-bottom-analytics">
            <article class="gl-card gl-side-card">
                <div class="gl-side-title">
                    <strong>Posting Health</strong>
                    <span>Debit and credit control for the active ledger period.</span>
                </div>
                <div class="gl-posting-preview" data-gl-posting-health></div>
            </article>
            <article class="gl-card gl-side-card">
                <div class="gl-side-title">
                    <strong>Account Type Mix</strong>
                    <span>Chart of accounts grouped by account classification.</span>
                </div>
                <div class="gl-mini-chart" data-gl-type-chart></div>
            </article>
            <article class="gl-card gl-side-card">
                <div class="gl-side-title">
                    <strong>Ledger Quick Summary</strong>
                    <span>Live control numbers from database records.</span>
                </div>
                <div class="gl-balance-box" data-gl-summary></div>
            </article>
        </section>
    </div>

    <div class="gl-modal-backdrop" hidden data-gl-modal>
        <div class="gl-modal" role="dialog" aria-modal="true">
            <div class="gl-modal-head">
                <div>
                    <span class="req-eyebrow">General Ledger</span>
                    <strong data-gl-modal-title>Add Record</strong>
                    <span data-gl-modal-subtitle>Records are saved directly into finance_db.</span>
                </div>
                <button class="gl-icon-btn" type="button" data-gl-action="close-modal" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gl-modal-body">
                <form data-gl-form>
                    <div class="gl-form-grid" data-gl-form-grid></div>
                    <div class="gl-form-actions">
                        <button class="gl-btn" type="button" data-gl-action="close-modal">Cancel</button>
                        <button class="gl-primary-btn" type="submit">Save Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            var root = document.currentScript ? document.currentScript.closest('[data-gl-ledger-page]') : document.querySelector('[data-gl-ledger-page]');
            if (!root || root.getAttribute('data-gl-ready') === '1') { return; }
            root.setAttribute('data-gl-ready', '1');

            var state = {
                tab: 'ledger', search: '', company_id: 0, branch_id: 0, period: 'all', status: 'all',
                account_group: '', from_date: '', to_date: '', page: 1, editId: 0, modalMode: 'create', detail_key: '', selectedRowId: 0,
                voucher_id: 0
            };
            var tabs = {};
            var rows = [];
            var pagination = { page: 1, per_page: 8, total: 0, total_pages: 1 };
            var lastData = {};
            var requestTimer = null;
            var readOnlyTabs = { ledger: true, trial_balance: true, vouchers: true, audit_logs: true };
            var glTabKeys = ['groups', 'chart', 'parties', 'openings', 'ledger', 'voucher_status', 'control_recon', 'posting_check'];
            var glDeepLinkApplied = false;

            function bootstrapContext() {
                try {
                    if (window.financeShellContext && window.financeShellContext.company && window.financeShellContext.company.id) {
                        state.company_id = Number(window.financeShellContext.company.id) || state.company_id;
                    }
                } catch (e) {}
                try {
                    var params = new URLSearchParams(window.location.search);
                    var urlCompany = Number(params.get('company_id') || 0);
                    if (urlCompany > 0) { state.company_id = urlCompany; }
                } catch (e2) {}
                // General Ledger loads all branches by default. Shell branch was hiding rows with null branch_id.
                state.branch_id = 0;
            }

            function resolveCompanyId() {
                if (state.company_id > 0) { return state.company_id; }
                bootstrapContext();
                return state.company_id || 0;
            }

            function clearGlDeepLinkParams() {
                try {
                    var url = new URL(window.location.href);
                    ['tab', 'record_id', 'voucher_id', 'voucher_type'].forEach(function (key) {
                        url.searchParams.delete(key);
                    });
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            }

            function escapeHtml(v) {
                return String(v == null ? '' : v).replace(/[&<>"']/g, function (s) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]);
                });
            }

            function numeric(v) { return Number(String(v == null ? 0 : v).replace(/[^0-9.-]/g, '')) || 0; }
            function money(v) {
                if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                    return FinERP.formatMoney(v);
                }
                return '₹' + numeric(v).toLocaleString('en-IN', { maximumFractionDigits: 2 });
            }
            function currentConfig() { return tabs[state.tab] || { title: 'Chart of Accounts', subtitle: '', columns: [], fields: [], allow_create: 0, allow_import: 0, primary_action: 'Add Record' }; }
            function tabAllowsCreate() { return !!(currentConfig().allow_create); }
            function tabAllowsRowActions() { return state.tab === 'chart' || state.tab === 'groups' || state.tab === 'parties' || state.tab === 'openings'; }
            function initIcons() { if (window.lucide) { window.lucide.createIcons(); } }

            function apiUrl(base, params) {
                var url = new URL(base, window.location.origin);
                var auth = root.getAttribute('data-finance-auth-query') || '';
                if (auth) {
                    var authParams = new URLSearchParams(auth.charAt(0) === '?' ? auth.slice(1) : auth);
                    authParams.forEach(function (value, key) { url.searchParams.set(key, value); });
                }
                Object.keys(params || {}).forEach(function (key) {
                    var val = params[key];
                    if (val === null || val === undefined) { return; }
                    if (key === 'branch_id' || key === 'company_id') {
                        url.searchParams.set(key, String(val));
                        return;
                    }
                    if (val !== '') {
                        url.searchParams.set(key, val);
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

            function readGlDeepLink() {
                var params = new URLSearchParams(window.location.search);
                return {
                    tab: String(params.get('tab') || '').trim(),
                    recordId: Number(params.get('record_id') || 0),
                    voucherId: Number(params.get('voucher_id') || 0),
                    voucherType: String(params.get('voucher_type') || '').toLowerCase()
                };
            }

            function applyInitialGlDeepLink() {
                if (glDeepLinkApplied) { return; }
                glDeepLinkApplied = true;

                var link = readGlDeepLink();
                if (!link.tab && !link.recordId && !link.voucherId) { return; }

                if (link.recordId > 0) {
                    loadRecordDetail(link.recordId);
                    window.setTimeout(function () {
                        var row = root.querySelector('[data-gl-row-id="' + state.selectedRowId + '"]');
                        if (row) { row.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
                    }, 120);
                    clearGlDeepLinkParams();
                    return;
                }

                if (link.voucherId > 0 && state.tab === 'ledger' && rows.length) {
                    var match = null;
                    rows.forEach(function (row) {
                        if (!match && Number(row._voucher_id || 0) === link.voucherId) {
                            match = row;
                        }
                    });
                    if (match) {
                        loadRecordDetail(Number(match.id || match._id || 0));
                        window.setTimeout(function () {
                            var rowEl = root.querySelector('[data-gl-row-id="' + state.selectedRowId + '"]');
                            if (rowEl) { rowEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
                        }, 120);
                    }
                }

                clearGlDeepLinkParams();
            }

            function apiPost(base, payload) {
                return fetch(apiUrl(base, {}), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: JSON.stringify(payload || {})
                }).then(parseJsonResponse);
            }

            function parseJsonResponse(response) {
                return response.text().then(function (text) {
                    var json = null;
                    try { json = text ? JSON.parse(text) : null; } catch (e) {}
                    if (!response.ok || !json) {
                        throw new Error((json && json.message) ? json.message : ('Request failed with status ' + response.status));
                    }
                    if (json.success === false) { throw new Error(json.message || 'Request failed.'); }
                    return json;
                });
            }

            function setLoading(on) {
                var loader = root.querySelector('[data-gl-loader]');
                if (loader) { loader.classList.toggle('is-loading', !!on); }
            }

            function loadData() {
                setLoading(true);
                var dataUrl = root.getAttribute('data-gl-api-data');
                var requestParams = {
                    tab: state.tab,
                    search: state.search,
                    company_id: resolveCompanyId(),
                    branch_id: state.branch_id,
                    period: state.period || 'all',
                    status: state.status || 'all',
                    from_date: state.period === 'custom' ? state.from_date : '',
                    to_date: state.period === 'custom' ? state.to_date : '',
                    page: state.page,
                    per_page: pagination.per_page || 8,
                    detail_key: state.detail_key
                };
                try {
                    var fy = new URLSearchParams(window.location.search).get('fiscal_year');
                    if (!fy && window.financeShellContext) {
                        fy = String(window.financeShellContext.active_fiscal_year || '');
                    }
                    if (fy) { requestParams.fiscal_year = fy; }
                } catch (eFy) {}
                if (state.tab === 'ledger' && state.voucher_id > 0) {
                    requestParams.voucher_id = state.voucher_id;
                }
                if (state.tab === 'ledger' && state.account_group) {
                    requestParams.account_group = state.account_group;
                }
                return fetch(apiUrl(dataUrl, requestParams), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(parseJsonResponse)
                    .then(function (json) {
                        lastData = json.data || json || {};
                        if (lastData.active_tab) { state.tab = lastData.active_tab; }
                        tabs = lastData.tabs || tabs;
                        rows = Array.isArray(lastData.rows) ? lastData.rows : ((lastData.rows && lastData.rows[state.tab]) ? lastData.rows[state.tab] : []);
                        pagination = lastData.pagination || pagination;
                        if (!state.company_id && lastData.company_id) {
                            state.company_id = Number(lastData.company_id) || 0;
                        }
                        renderAll();
                        applyInitialGlDeepLink();
                    })
                    .catch(function (err) {
                        renderError(err.message || 'Unable to load General Ledger data.');
                        toast(err.message || 'Unable to load General Ledger data.', true);
                    })
                    .then(function () { setLoading(false); });
            }

            function debounceLoad() {
                window.clearTimeout(requestTimer);
                requestTimer = window.setTimeout(loadData, 260);
            }

            function renderAll() {
                fillFilterOptions();
                syncCustomDates();
                syncFilterVisibility();
                renderTabs();
                renderKpis(lastData.kpis || [], lastData.detail || {});
                renderWarning(lastData.data_warning || '');
                renderDetail(lastData.detail || {});
                renderTable();
                renderAnalytics(lastData.analytics || {});
                syncReadOnlyActions();
                var cfg = currentConfig();
                root.querySelector('[data-gl-active-title]').textContent = cfg.title || '';
                root.querySelector('[data-gl-active-subtitle]').textContent = cfg.subtitle || '';
                initIcons();
            }

            function syncFilterVisibility() {
                var groupWrap = root.querySelector('[data-gl-filter-group-wrap]');
                if (groupWrap) {
                    groupWrap.style.display = state.tab === 'ledger' ? '' : 'none';
                }
            }

            function fillFilterOptions() {
                var companySelect = root.querySelector('[data-gl-filter="company_id"]');
                var branchSelect = root.querySelector('[data-gl-filter="branch_id"]');
                if (companySelect && !companySelect.getAttribute('data-filled')) {
                    var companies = lastData.companies || [];
                    companySelect.innerHTML = companies.length ? companies.map(function (c) {
                        return '<option value="' + escapeHtml(c.id) + '">' + escapeHtml(c.company_name || c.company_code || 'Company') + '</option>';
                    }).join('') : '<option value="0">No company found</option>';
                    if (!state.company_id && lastData.company_id) { state.company_id = Number(lastData.company_id) || 0; }
                    if (!state.company_id && companies[0] && companies[0].id) { state.company_id = Number(companies[0].id) || 0; }
                    companySelect.value = String(state.company_id || (companies[0] ? companies[0].id : 0));
                    companySelect.setAttribute('data-filled', '1');
                }
                if (branchSelect) {
                    var current = String(state.branch_id || 0);
                    var branches = lastData.branches || [];
                    branchSelect.innerHTML = '<option value="0">All Branches</option>' + branches.map(function (b) {
                        return '<option value="' + escapeHtml(b.id) + '">' + escapeHtml(b.branch_name || b.branch_code || 'Branch') + '</option>';
                    }).join('');
                    branchSelect.value = current;
                }
                var groupSelect = root.querySelector('[data-gl-filter="account_group"]');
                if (groupSelect) {
                    var selectedGroup = String(state.account_group || '');
                    var groups = lastData.account_groups || [];
                    groupSelect.innerHTML = '<option value="">All Groups</option>' + groups.map(function (group) {
                        return '<option value="' + escapeHtml(group) + '">' + escapeHtml(group) + '</option>';
                    }).join('');
                    groupSelect.value = selectedGroup;
                }
                var periodSelect = root.querySelector('[data-gl-filter="period"]');
                if (periodSelect) { periodSelect.value = String(state.period || 'all'); }
                var statusSelect = root.querySelector('[data-gl-filter="status"]');
                if (statusSelect) { statusSelect.value = String(state.status || 'all'); }
            }

            function syncCustomDates() {
                var box = root.querySelector('[data-gl-custom-dates]');
                if (box) { box.classList.toggle('is-visible', state.period === 'custom'); }
                if (state.period !== 'custom') {
                    state.from_date = '';
                    state.to_date = '';
                    return;
                }
                var from = root.querySelector('[data-gl-filter="from_date"]');
                var to = root.querySelector('[data-gl-filter="to_date"]');
                if (from && !from.value && lastData.filters && lastData.filters.from_date) { from.value = lastData.filters.from_date; }
                if (to && !to.value && lastData.filters && lastData.filters.to_date) { to.value = lastData.filters.to_date; }
            }

            function renderTabs() {
                var host = root.querySelector('[data-gl-tabs]');
                if (host) {
                    host.innerHTML = '';
                    host.hidden = true;
                }
            }

        function renderKpis(kpis, detail) {
            var box = root.querySelector('[data-gl-kpis]');
            if (window.FinCoreKpi) {
                FinCoreKpi.renderRow(box, kpis || [], {
                    cardClass: 'gl-kpi fc-kpi-card',
                    isActive: function (k) { return state.detail_key === k.key; },
                    detail: (detail && state.detail_key) ? detail : null,
                    attrs: function (k) {
                        return 'data-gl-action="kpi-detail" data-gl-kpi="' + escapeHtml(k.key) + '" data-gl-kpi-tab="' + escapeHtml(k.tab || '') + '"';
                    },
                    valueHtml: function (k) { return escapeHtml(k.value); },
                    noteHtml: function (k) {
                        var note = String(k.note || '');
                        if (!note) { return ''; }
                        var cls = 'note gl-kpi-note';
                        if (/issue|diff|unmapped|not matched|draft/i.test(note)) {
                            cls += /draft/i.test(note) ? ' is-warn' : ' is-bad';
                        }
                        return '<span class="' + cls + '">' + escapeHtml(note) + '</span>';
                    },
                    emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                    afterRender: function () { if (window.lucide) window.lucide.createIcons(); }
                });
                return;
            }
            box.innerHTML = (kpis || []).map(function (k) {
                    var noteClass = 'gl-kpi-note';
                    if (/issue|diff|unmapped|not matched|draft/i.test(String(k.note || ''))) {
                        noteClass += /draft/i.test(String(k.note || '')) ? ' is-warn' : ' is-bad';
                    }
                    return '<button class="gl-kpi ' + (state.detail_key === k.key ? 'is-active' : '') + '" type="button" data-gl-action="kpi-detail" data-gl-kpi="' + escapeHtml(k.key) + '" data-gl-kpi-tab="' + escapeHtml(k.tab || '') + '">' +
                        '<span class="gl-kpi-icon ' + escapeHtml(k.color || 'blue') + '"><i data-lucide="' + escapeHtml(k.icon || 'bar-chart-3') + '"></i></span>' +
                        '<span class="gl-kpi-copy"><small>' + escapeHtml(k.label) + '</small><strong>' + escapeHtml(k.value) + '</strong><span class="' + noteClass + '">' + escapeHtml(k.note) + '</span></span>' +
                    '</button>';
                }).join('') || '<div class="gl-empty">No KPI data found.</div>';
            }

            function syncReadOnlyActions() {
                var canCreatePerm = !(window.FinCorePermissions && typeof window.FinCorePermissions.can === 'function')
                    || window.FinCorePermissions.can('general-ledger', 'create');
                var canCreate = tabAllowsCreate() && canCreatePerm;
                var createBtn = root.querySelector('[data-gl-action="create"]');
                var syncBtn = root.querySelector('[data-gl-action="sync-ledger"]');
                if (createBtn) {
                    createBtn.classList.toggle('gl-is-hidden', !canCreate);
                    createBtn.style.display = '';
                    var label = currentConfig().primary_action || 'Add Record';
                    createBtn.innerHTML = '<i data-lucide="plus"></i>' + escapeHtml(label);
                }
                if (syncBtn) {
                    var missing = Number((lastData.diagnostics && lastData.diagnostics.posted_vouchers_without_ledger) || 0);
                    syncBtn.hidden = !(missing > 0 && canCreatePerm);
                    syncBtn.innerHTML = '<i data-lucide="refresh-ccw"></i>Sync Vouchers to Ledger (' + missing + ')';
                }
            }

            function renderWarning(message) {
                var box = root.querySelector('[data-gl-warning]');
                if (!box) { return; }
                message = String(message || '');
                if (message === '') { box.hidden = true; box.textContent = ''; return; }
                box.hidden = false;
                box.textContent = message;
            }

            function renderDetail(detail) {
                var card = root.querySelector('[data-gl-detail-card]');
                if (card) {
                    card.classList.remove('is-visible');
                    var table = root.querySelector('[data-gl-detail-table]');
                    if (table) { table.innerHTML = ''; }
                }
            }

            function renderTable() {
                var cfg = currentConfig();
                root.querySelector('[data-gl-table]').innerHTML = tableHtml(cfg.columns || [], rows || [], tabAllowsRowActions()) +
                    '<div class="gl-pagination"><span>Showing ' + rows.length + ' of ' + (pagination.total || 0) + ' records • Page ' + (pagination.page || 1) + ' of ' + (pagination.total_pages || 1) + '</span>' +
                    '<div class="gl-head-actions"><button class="gl-btn" type="button" data-gl-action="prev">Previous</button><button class="gl-btn" type="button" data-gl-action="next">Next</button></div></div>';
                if (state.selectedRowId > 0) {
                    var selected = root.querySelector('[data-gl-row-id="' + state.selectedRowId + '"]');
                    if (selected) { selected.classList.add('is-selected'); }
                }
            }

            function clearRecordDetail() {
                state.selectedRowId = 0;
                var panel = root.querySelector('[data-gl-record-detail]');
                if (panel) { panel.classList.remove('is-visible'); }
                if (root.querySelector('[data-gl-record-body]')) {
                    root.querySelector('[data-gl-record-body]').innerHTML = '';
                }
                Array.prototype.forEach.call(root.querySelectorAll('.gl-row-selectable.is-selected'), function (row) {
                    row.classList.remove('is-selected');
                });
            }

            function loadRecordDetail(id) {
                var detailUrl = root.getAttribute('data-gl-api-record-detail');
                if (!detailUrl || !id) { return; }
                state.selectedRowId = Number(id) || 0;
                renderTable();
                var panel = root.querySelector('[data-gl-record-detail]');
                var body = root.querySelector('[data-gl-record-body]');
                if (panel) { panel.classList.add('is-visible'); }
                if (body) {
                    body.innerHTML = '<div class="gl-empty">Loading record detail...</div>';
                }
                fetch(apiUrl(detailUrl, { tab: state.tab, id: id, company_id: state.company_id || 0 }), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                    .then(parseJsonResponse)
                    .then(function (json) {
                        renderRecordDetail(json.data || json || {});
                    })
                    .catch(function (err) {
                        if (body) {
                            body.innerHTML = '<div class="gl-empty">' + escapeHtml(err.message || 'Unable to load record detail.') + '</div>';
                        }
                        toast(err.message || 'Unable to load record detail.', true);
                    });
            }

            function renderRecordDetail(detail) {
                var panel = root.querySelector('[data-gl-record-detail]');
                var body = root.querySelector('[data-gl-record-body]');
                if (!panel || !body || !detail || !detail.title) {
                    clearRecordDetail();
                    return;
                }

                root.querySelector('[data-gl-record-title]').textContent = detail.title || 'Record Detail';
                root.querySelector('[data-gl-record-subtitle]').textContent = detail.subtitle || '';

                var html = '';
                if (detail.counts && detail.counts.length) {
                    html += '<div class="gl-record-counts">' + detail.counts.map(function (item) {
                        return '<div class="gl-record-count"><small>' + escapeHtml(item.label) + '</small><strong>' + escapeHtml(item.value) + '</strong></div>';
                    }).join('') + '</div>';
                }

                if (detail.creation_flow && detail.creation_flow.length) {
                    html += '<div class="gl-record-section-title">How this ledger was created</div><div class="gl-record-flow">' + detail.creation_flow.map(function (step) {
                        var statusClass = 'is-' + (step.status || 'pending');
                        return '<div class="gl-flow-step ' + statusClass + '"><span class="gl-flow-step-num">' + escapeHtml(step.step) + '</span><div><strong>' + escapeHtml(step.label) + '</strong><p>' + escapeHtml(step.detail) + '</p></div><time>' + escapeHtml(step.at || '') + '</time></div>';
                    }).join('') + '</div>';
                }

                if (detail.meta && detail.meta.length) {
                    html += '<div class="gl-record-section-title">Record summary</div><div class="gl-record-meta">' + detail.meta.map(function (item) {
                        return '<div class="gl-record-meta-item"><small>' + escapeHtml(item.label) + '</small><span>' + escapeHtml(item.value) + '</span></div>';
                    }).join('') + '</div>';
                }

                if (detail.voucher_lines && detail.voucher_lines.length) {
                    html += '<div class="gl-record-section-title">Voucher lines (' + detail.voucher_lines.length + ')</div>';
                    html += tableHtml(detail.voucher_line_columns || Object.keys(detail.voucher_lines[0] || {}), detail.voucher_lines, false);
                }

                if (detail.ledger_entries && detail.ledger_entries.length) {
                    html += '<div class="gl-record-section-title">GL ledger rows (' + detail.ledger_entries.length + ')</div>';
                    html += tableHtml(detail.ledger_columns || Object.keys(detail.ledger_entries[0] || {}), detail.ledger_entries, false);
                }

                var voucherId = Number(detail.voucher_id || (detail.voucher && detail.voucher.id) || (detail.record && detail.record.id) || 0);
                var vouchersUrl = root.getAttribute('data-vouchers-page-url') || '';
                if (voucherId > 0 && vouchersUrl) {
                    var voucherType = String((detail.voucher && detail.voucher.voucher_type) || detail.voucher_type || '').toLowerCase();
                    var voucherParams = { voucher_id: voucherId };
                    if (voucherType) { voucherParams.voucher_type = voucherType; }
                    html += '<a class="gl-voucher-link" href="' + escapeHtml(buildModulePageUrl(vouchersUrl, voucherParams)) + '"><i data-lucide="receipt"></i> View source voucher</a>';
                }

                body.innerHTML = html;
                panel.classList.add('is-visible');
                initIcons();
            }

            function tableHtml(columns, tableRows, actions) {
                var html = '<div class="gl-table-wrap"><table class="gl-table"><thead><tr>';
                columns.forEach(function (col) { html += '<th>' + escapeHtml(col) + '</th>'; });
                if (actions) { html += '<th>Action</th>'; }
                html += '</tr></thead><tbody>';
                if (!tableRows.length) {
                    html += '<tr><td colspan="' + (columns.length + (actions ? 1 : 0)) + '"><div class="gl-empty">No database records found for the selected filters.</div></td></tr>';
                } else {
                    tableRows.forEach(function (row) {
                        var rowId = Number(row.id || row._id || 0);
                        html += '<tr class="gl-row-selectable" data-gl-row-id="' + escapeHtml(rowId) + '" tabindex="0" role="button" aria-label="View record detail">';
                        columns.forEach(function (col) { html += '<td>' + cellHtml(col, row[col]) + '</td>'; });
                        if (actions) {
                            html += '<td><span class="gl-table-actions">' +
                                '<button class="gl-icon-btn" type="button" title="Edit" data-gl-action="edit" data-gl-id="' + escapeHtml(row.id || row._id || 0) + '"><i data-lucide="pencil"></i></button>' +
                                '<button class="gl-icon-btn" type="button" title="Duplicate" data-gl-action="duplicate" data-gl-id="' + escapeHtml(row.id || row._id || 0) + '"><i data-lucide="copy"></i></button>' +
                                '<button class="gl-icon-btn" type="button" title="Delete" data-gl-action="delete" data-gl-id="' + escapeHtml(row.id || row._id || 0) + '"><i data-lucide="trash-2"></i></button>' +
                            '</span></td>';
                        }
                        html += '</tr>';
                    });
                }
                html += '</tbody></table></div>';
                return html;
            }

            function cellHtml(col, value) {
                if (/status|result/i.test(col)) { return '<span class="gl-badge ' + badgeClass(value) + '">' + escapeHtml(value) + '</span>'; }
                if (/amount|balance|debit|credit|value|opening|transaction|difference/i.test(col)) { return escapeHtml(money(value)); }
                return escapeHtml(value);
            }

            function badgeClass(v) {
                v = String(v || '').toLowerCase();
                if (/active|posted|approved|balanced/.test(v)) { return 'is-green'; }
                if (/draft|review/.test(v)) { return 'is-orange'; }
                if (/inactive|difference|failed/.test(v)) { return 'is-red'; }
                return 'is-muted';
            }

            function renderAnalytics(analytics) {
                var health = analytics.posting_health || [];
                root.querySelector('[data-gl-posting-health]').innerHTML = health.map(function (m) {
                    return '<div class="gl-mini-metric"><small>' + escapeHtml(m.label) + '</small><strong>' + escapeHtml(m.value) + '</strong></div>';
                }).join('') || '<div class="gl-empty">No posting health data.</div>';

                var summary = analytics.summary || [];
                root.querySelector('[data-gl-summary]').innerHTML = summary.map(function (m) {
                    return '<div class="gl-balance-row"><span>' + escapeHtml(m.label) + '</span><strong>' + escapeHtml(m.value) + '</strong></div>';
                }).join('') || '<div class="gl-empty">No summary data.</div>';

                var mix = analytics.type_mix || [];
                var max = mix.reduce(function (m, r) { return Math.max(m, Number(r.value || 0)); }, 1);
                root.querySelector('[data-gl-type-chart]').innerHTML = mix.map(function (r) {
                    var h = Math.max(18, Math.round((Number(r.value || 0) / max) * 96));
                    return '<div class="gl-mini-bar" style="height:' + h + 'px"><span>' + escapeHtml(String(r.label || '').slice(0, 5)) + '</span></div>';
                }).join('') || '<div class="gl-empty">No account type data.</div>';
            }

            function renderError(message) {
                root.querySelector('[data-gl-table]').innerHTML = '<div class="gl-empty">' + escapeHtml(message) + '</div>';
            }

            function openModal(mode, id) {
                var cfg = currentConfig();
                var modal = root.querySelector('[data-gl-modal]');
                var form = root.querySelector('[data-gl-form]');
                var row = {};
                if (mode === 'edit') {
                    rows.some(function (item) {
                        if (Number(item.id || item._id) === Number(id)) {
                            row = item;
                            return true;
                        }
                        return false;
                    });
                }
                if (!row['Group Name'] && row['Parent Account']) { row['Group Name'] = row['Parent Account']; }
                if (!row['Group Name'] && row['Group']) { row['Group Name'] = row['Group']; }
                state.modalMode = mode || 'create';
                state.editId = mode === 'edit' ? Number(id || 0) : 0;
                form.hidden = false;
                var actionLabel = cfg.primary_action || ('Add ' + (cfg.title || 'Record'));
                root.querySelector('[data-gl-modal-title]').textContent = state.modalMode === 'edit' ? ('Edit ' + (cfg.title || 'Record')) : actionLabel;
                root.querySelector('[data-gl-modal-subtitle]').textContent = state.tab === 'groups'
                    ? 'Name and Under is enough. Account type is derived from the parent group.'
                    : (state.tab === 'parties'
                        ? 'Create the party name under Sundry Creditors or Sundry Debtors. Vouchers will pick this name, not the group.'
                        : 'Name and Under is enough. Internal classifications are derived from the group.');
                root.querySelector('[data-gl-form-grid]').innerHTML = buildFormHtml(cfg.fields || [], row);
                bindLedgerGroupTypeDerivation();
                modal.hidden = false;
                initIcons();
            }

            function buildFormHtml(fields, row) {
                var sections = [];
                var current = null;
                fields.forEach(function (field) {
                    var key = field.section || '';
                    if (!current || current.key !== key) {
                        current = { key: key, fields: [] };
                        sections.push(current);
                    }
                    current.fields.push(field);
                });
                return sections.map(function (sec) {
                    var title = sec.key
                        ? '<div class="gl-form-section-title">' + escapeHtml(sec.key) + '</div>'
                        : '';
                    var body = sec.fields.map(function (field) {
                        var value = row[field.name];
                        if (value === undefined && field.name === 'Group Name') {
                            value = row['Parent Account'] || row['Group'] || '';
                        }
                        if (value === undefined && field.name === 'Parent Account') {
                            value = row['Group Name'] || row['Group'] || '';
                        }
                        if ((field.name === 'Account Type' || field.name === 'Opening Type') && value) {
                            value = String(value).charAt(0).toUpperCase() + String(value).slice(1).toLowerCase();
                        }
                        return fieldHtml(field, value);
                    }).join('');
                    return '<div class="gl-form-section">' + title + '<div class="gl-form-section-fields">' + body + '</div></div>';
                }).join('');
            }

            function bindLedgerGroupTypeDerivation() {
                var typeInput = root.querySelector('[name="Account Type"]');
                if (!typeInput) return;
                // Parent Group (groups form) → Parent Account (chart) → Group Name (create ledger)
                var groupInput = root.querySelector('[name="Parent Group"]')
                    || root.querySelector('[name="Parent Account"]')
                    || root.querySelector('[name="Group Name"]');
                if (!groupInput) return;
                var apply = function () {
                    var name = String(groupInput.value || '').trim().toLowerCase();
                    if (!name) return;
                    var meta = lastData.account_groups_meta || [];
                    var found = null;
                    meta.forEach(function (g) {
                        if (String(g.group_name || '').trim().toLowerCase() === name) found = g;
                    });
                    if (found && found.account_type) {
                        var t = String(found.account_type);
                        var pretty = t.charAt(0).toUpperCase() + t.slice(1).toLowerCase();
                        // Ledger Account Type is always derived; Groups inherit type from Parent Group when set.
                        typeInput.value = pretty;
                    }
                };
                groupInput.addEventListener('change', apply);
                groupInput.addEventListener('blur', apply);
                apply();
            }

            function fieldHtml(field, value) {
                var id = 'gl-field-' + field.name.replace(/[^a-zA-Z0-9_-]/g, '-');
                var full = (field.name === 'Description') ? ' gl-field--full' : '';
                var html = '<div class="gl-field' + full + '"><label for="' + escapeHtml(id) + '">' + escapeHtml(field.name) + (field.readonly ? ' <span style="color:#94a3b8;font-weight:500">(auto)</span>' : '') + '</label>';
                if (field.type === 'select') {
                    html += '<select class="gl-select" id="' + escapeHtml(id) + '" name="' + escapeHtml(field.name) + '"' + (field.readonly ? ' disabled' : '') + '>';
                    (field.options || []).forEach(function (option) {
                        html += '<option value="' + escapeHtml(option) + '" ' + (String(value || '').toLowerCase() === String(option).toLowerCase() ? 'selected' : '') + '>' + escapeHtml(option) + '</option>';
                    });
                    html += '</select>';
                    if (field.readonly) {
                        html += '<input type="hidden" name="' + escapeHtml(field.name) + '" value="' + escapeHtml(value || '') + '">';
                    }
                } else if (field.type === 'group') {
                    var listId = 'gl-group-list-' + id;
                    html += '<input class="gl-input" id="' + escapeHtml(id) + '" name="' + escapeHtml(field.name) + '" list="' + escapeHtml(listId) + '" type="text" value="' + escapeHtml(value || '') + '" placeholder="' + escapeHtml(field.placeholder || '') + '">';
                    html += '<datalist id="' + escapeHtml(listId) + '">';
                    (lastData.account_groups || []).forEach(function (group) {
                        html += '<option value="' + escapeHtml(group) + '"></option>';
                    });
                    html += '</datalist>';
                } else {
                    if (field.type === 'date' && !value) { value = new Date().toISOString().slice(0, 10); }
                    html += '<input class="gl-input" id="' + escapeHtml(id) + '" name="' + escapeHtml(field.name) + '" type="' + escapeHtml(field.type || 'text') + '" value="' + escapeHtml(value || '') + '" placeholder="' + escapeHtml(field.placeholder || '') + '"' + (field.readonly ? ' readonly' : '') + '>';
                }
                html += '</div>';
                return html;
            }

            function closeModal() { root.querySelector('[data-gl-modal]').hidden = true; }

            function saveForm(form) {
                var payload = {};
                form.querySelectorAll('[name]').forEach(function (input) { payload[input.name] = input.value; });
                if (state.editId) { payload.id = state.editId; }
                payload.company_id = resolveCompanyId() || 0;
                payload.branch_id = state.branch_id || 0;
                if (state.tab !== 'groups' && state.tab !== 'parties' && payload['Group Name'] && !payload['Parent Account']) {
                    payload['Parent Account'] = payload['Group Name'];
                }
                var saveTab = state.tab === 'ledger' ? 'ledger' : state.tab;
                apiPost(root.getAttribute('data-gl-api-save') + '/' + saveTab, payload)
                    .then(function (json) { closeModal(); toast(json.message || 'Saved.'); loadData(); })
                    .catch(function (err) { toast(err.message || 'Save failed.', true); });
            }

            function syncLedgerFromVouchers() {
                var syncUrl = root.getAttribute('data-gl-api-sync-ledger');
                if (!syncUrl) { return; }
                setLoading(true);
                apiPost(syncUrl, { company_id: resolveCompanyId() || 0 })
                    .then(function (json) {
                        toast(json.message || 'Ledger sync completed.');
                        loadData();
                    })
                    .catch(function (err) {
                        toast(err.message || 'Ledger sync failed.', true);
                        setLoading(false);
                    });
            }

            function exportCsv() {
                var cfg = currentConfig();
                var csv = [(cfg.columns || []).join(',')].concat((rows || []).map(function (row) {
                    return (cfg.columns || []).map(function (col) { return '"' + String(row[col] == null ? '' : row[col]).replace(/"/g, '""') + '"'; }).join(',');
                })).join('\n');
                var blob = new Blob([csv], { type: 'text/csv' });
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'general-ledger-' + state.tab + '.csv';
                document.body.appendChild(a); a.click(); a.remove();
                toast('CSV exported for current database records.');
            }

            function duplicateRow(id) {
                apiPost(root.getAttribute('data-gl-api-duplicate') + '/' + state.tab + '/' + id, { company_id: state.company_id || 0 })
                    .then(function (json) { toast(json.message || 'Duplicated.'); loadData(); })
                    .catch(function (err) { toast(err.message || 'Duplicate failed.', true); });
            }

            function deleteRow(id) {
                if (!window.confirm('Delete this General Ledger record from database?')) { return; }
                apiPost(root.getAttribute('data-gl-api-delete') + '/' + state.tab + '/' + id, { company_id: state.company_id || 0 })
                    .then(function (json) { toast(json.message || 'Deleted.'); loadData(); })
                    .catch(function (err) { toast(err.message || 'Delete failed.', true); });
            }

            function toast(message, isError) {
                var el = root.querySelector('[data-gl-toast]');
                el.textContent = message;
                el.classList.toggle('is-error', !!isError);
                el.classList.add('is-visible');
                window.clearTimeout(toast._t);
                toast._t = window.setTimeout(function () { el.classList.remove('is-visible'); }, 2600);
            }

            root.addEventListener('click', function (event) {
                var row = event.target.closest('[data-gl-row-id]');
                if (row && root.contains(row) && !event.target.closest('.gl-table-actions, [data-gl-action]')) {
                    loadRecordDetail(Number(row.getAttribute('data-gl-row-id') || 0));
                    return;
                }

                var btn = event.target.closest('[data-gl-action], [data-gl-tab]');
                if (!btn || !root.contains(btn)) { return; }
                var tab = btn.getAttribute('data-gl-tab');
                if (tab) {
                    state.tab = tab;
                    state.page = 1;
                    state.detail_key = '';
                    if (tab !== 'ledger') {
                        state.voucher_id = 0;
                        state.account_group = '';
                    }
                    clearRecordDetail();
                    loadData();
                    return;
                }
                var action = btn.getAttribute('data-gl-action');
                if (action === 'create') { openModal('create'); }
                if (action === 'edit') { openModal('edit', Number(btn.getAttribute('data-gl-id'))); }
                if (action === 'duplicate') { duplicateRow(Number(btn.getAttribute('data-gl-id'))); }
                if (action === 'delete') { deleteRow(Number(btn.getAttribute('data-gl-id'))); }
                if (action === 'close-modal') { closeModal(); }
                if (action === 'prev') { state.page = Math.max(1, state.page - 1); clearRecordDetail(); loadData(); }
                if (action === 'next') { state.page = Math.min((pagination.total_pages || 1), state.page + 1); clearRecordDetail(); loadData(); }
                if (action === 'refresh') { loadData(); }
                if (action === 'export') { exportCsv(); }
                if (action === 'sync-ledger') { syncLedgerFromVouchers(); }
                if (action === 'clear-detail') { state.detail_key = ''; loadData(); }
                if (action === 'clear-record') { clearRecordDetail(); }
                if (action === 'kpi-detail') {
                    var kpiKey = btn.getAttribute('data-gl-kpi') || '';
                    state.detail_key = state.detail_key === kpiKey ? '' : kpiKey;
                    var kpiTab = btn.getAttribute('data-gl-kpi-tab');
                    if (kpiTab) { state.tab = kpiTab; }
                    if (kpiTab && kpiTab !== 'ledger') { state.voucher_id = 0; }
                    state.page = 1;
                    clearRecordDetail();
                    loadData();
                }
            });

            root.addEventListener('change', function (event) {
                var filter = event.target.getAttribute('data-gl-filter');
                if (!filter) { return; }
                if (filter === 'company_id') { state.company_id = Number(event.target.value || 0); }
                else if (filter === 'branch_id') { state.branch_id = Number(event.target.value || 0); }
                else if (filter === 'account_group') { state.account_group = event.target.value || ''; }
                else { state[filter] = event.target.value || ''; }
                if (filter === 'period') { syncCustomDates(); }
                state.page = 1;
                debounceLoad();
            });

            var searchInput = root.querySelector('[data-gl-search]');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    state.search = searchInput.value || '';
                    state.page = 1;
                    debounceLoad();
                });
            }

            var form = root.querySelector('[data-gl-form]');
            if (form) {
                form.addEventListener('submit', function (event) { event.preventDefault(); saveForm(form); });
            }

            bootstrapContext();

            var initialGlLink = readGlDeepLink();
            if (initialGlLink.tab && glTabKeys.indexOf(initialGlLink.tab) >= 0) {
                state.tab = initialGlLink.tab;
            }
            if (initialGlLink.voucherId > 0 && state.tab === 'ledger') {
                state.voucher_id = initialGlLink.voucherId;
            }

            window.addEventListener('finance:context-changed', function () {
                bootstrapContext();
                state.page = 1;
                state.detail_key = '';
                state.voucher_id = 0;
                state.branch_id = 0;
                clearRecordDetail();
                var companySelect = root.querySelector('[data-gl-filter="company_id"]');
                if (companySelect) {
                    companySelect.removeAttribute('data-filled');
                }
                loadData();
            });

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
.finance-page :where(.dash-hero,.fc-company-top,.gl-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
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
.finance-page :where(.gl-card,.vc-card,.ap-card,.ar-card,.bc-card,.inv-card,.as-card,.tx-card,.pay-card,.dash-card,.fr-card,.set-card,.rp-card,.fc-company-summary-card,.fc-company-toolbar,.fc-company-tabs,.fc-company-table-card,.bc-main-card,.inv-main-card,.as-main-card,.tx-main-card,.pay-main-card),
.fin-reports-page :where(.fr-card,.fr-filter-card,.fin-report-card),
.fin-requests-page :where(.fr-card,.fin-request-card) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    box-shadow: var(--erp-shadow-sm) !important;
    color: var(--erp-text) !important;
}
.finance-page :where(.gl-btn,.vc-btn,.ap-btn,.ar-btn,.bc-btn,.inv-btn,.as-btn,.tx-btn,.pay-btn,.dash-btn,.fr-btn,.set-btn,.rp-btn,.fc-company-btn,.gl-icon-btn,.vc-icon-btn,.ap-icon-btn,.ar-icon-btn,.bc-icon-btn,.inv-icon-btn,.as-icon-btn,.tx-icon-btn,.pay-icon-btn),
.fin-reports-page :where(button,a,.fr-btn),
.fin-requests-page :where(button,a,.fr-btn) {
    background: var(--erp-action-secondary-bg, var(--erp-surface)) !important;
    color: var(--erp-action-secondary-text, var(--erp-text)) !important;
    border: 1px solid var(--erp-action-secondary-border, var(--erp-control-border)) !important;
    border-radius: var(--erp-radius-sm) !important;
    box-shadow: none !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-primary-btn,.vc-primary-btn,.ap-primary-btn,.ar-primary-btn,.bc-primary-btn,.inv-primary-btn,.as-primary-btn,.tx-primary-btn,.pay-primary-btn,.dash-primary-btn,.fr-btn.primary,.fr-btn-primary,.set-primary-btn,.rp-primary,.fc-company-btn.primary),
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
.finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters,.dash-toolbar,.fc-company-toolbar),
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
.finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row,.fc-company-summary),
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
.finance-page :where(.gl-tabs,.vc-tabs,.ap-tabs,.ar-tabs,.bc-tabs,.inv-tabs,.as-tabs,.tx-tabs,.pay-tabs,.fr-tabs,.fc-company-tabs),
.fin-reports-page :where(.fr-tabs),
.fin-requests-page :where(.fr-tabs) {
    background: var(--erp-surface) !important;
    border: 1px solid var(--erp-line) !important;
    border-radius: var(--erp-radius-md) !important;
    padding: 6px !important;
    gap: 6px !important;
}
.finance-page :where(.gl-tab,.vc-tab,.ap-tab,.ar-tab,.bc-tab,.inv-tab,.as-tab,.tx-tab,.pay-tab,.fr-tab,.fc-company-tab),
.fin-reports-page :where(.fr-tab),
.fin-requests-page :where(.fr-tab) {
    background: transparent !important;
    color: var(--erp-muted) !important;
    border: 1px solid transparent !important;
    border-radius: var(--erp-radius-sm) !important;
    font-weight: 600 !important;
}
.finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active),
.fin-reports-page :where(.fr-tab.is-active),
.fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-primary-dark) !important;
    color: var(--erp-white) !important;
    border-color: var(--erp-primary-dark) !important;
}
html[data-theme="dark"] .finance-page :where(.gl-tab.is-active,.vc-tab.is-active,.ap-tab.is-active,.ar-tab.is-active,.bc-tab.is-active,.inv-tab.is-active,.as-tab.is-active,.tx-tab.is-active,.pay-tab.is-active,.fr-tab.is-active,.fc-company-tab.is-active),
html[data-theme="dark"] .fin-reports-page :where(.fr-tab.is-active),
html[data-theme="dark"] .fin-requests-page :where(.fr-tab.is-active) {
    background: var(--erp-white) !important;
    color: var(--erp-black) !important;
    border-color: var(--erp-white) !important;
}
.finance-page :where(.gl-table-wrap,.vc-table-wrap,.ap-table-wrap,.ar-table-wrap,.bc-table-wrap,.inv-table-wrap,.as-table-wrap,.tx-table-wrap,.pay-table-wrap,.fr-table-wrap,.fc-company-table-wrap),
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
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
    .finance-page :where(.gl-filters,.vc-filters,.ap-filters,.ar-filters,.bc-filters,.inv-filters,.as-filters,.tx-filters,.pay-filters) { flex-wrap: wrap !important; }
    .finance-page :where(.gl-search-wrap,.vc-search-wrap,.ap-search-wrap,.ar-search-wrap,.bc-search-wrap,.inv-search-wrap,.as-search-wrap,.tx-search-wrap,.pay-search-wrap,.gl-select,.vc-select,.ap-select,.ar-select,.bc-select,.inv-select,.as-select,.tx-select,.pay-select) { flex: 1 1 180px !important; }
}
@media (max-width: 640px) {
    .finance-page :where(.dash-hero,.fc-company-top,.gl-page-head,.vc-head,.ap-head,.ar-head,.bc-head,.inv-head,.as-head,.tx-head,.pay-head,.fr-hero,.set-hero,.rp-hero,.fin-reports-hero,.fin-reports-head,.fin-requests-head),
    .fin-reports-page :where(.fr-hero,.fin-reports-hero,.fin-reports-head),
    .fin-requests-page :where(.fr-hero,.fin-requests-head) { flex-direction: column !important; align-items: stretch !important; }
    .finance-page :where(.gl-kpi-row,.vc-kpi-row,.ap-kpi-row,.ar-kpi-row,.bc-kpi-row,.inv-kpi-row,.as-kpi-row,.tx-kpi-row,.pay-kpi-row,.dash-kpi-row),
    .fin-reports-page :where(.fin-reports-kpis,.fr-kpis),
    .fin-requests-page :where(.fr-kpis,.fin-requests-kpis) { grid-template-columns: 1fr !important; }
}
</style>


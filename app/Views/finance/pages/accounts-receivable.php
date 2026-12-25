<section class="finance-page fincore-ar-page" data-ar-page>
    <style>
        .fincore-ar-page {
            --ar-bg: var(--finance-bg, #f6f8fb);
            --ar-card: var(--finance-surface, #ffffff);
            --ar-card-soft: var(--finance-surface-2, #f8fafc);
            --ar-text: var(--finance-text, #162033);
            --ar-muted: var(--finance-muted, #6b7280);
            --ar-line: var(--finance-line, #e5eaf2);
            --ar-blue: var(--finance-blue, #2563eb);
            --ar-blue-soft: var(--finance-blue-soft, #eff6ff);
            --ar-blue-line: var(--finance-blue-line, #bfdbfe);
            --ar-green: var(--finance-green, #059669);
            --ar-orange: var(--finance-orange, #d97706);
            --ar-red: var(--finance-red, #dc2626);
            --ar-shadow: var(--finance-shadow, 0 18px 45px rgba(15, 23, 42, 0.08));
            --ar-radius-lg: var(--finance-radius-lg, 24px);
            --ar-radius-md: var(--finance-radius-md, 16px);
            width: 100%;
            max-width: none;
            min-width: 0;
            color: var(--ar-text);
        }
        .fincore-ar-page *, .fincore-ar-page *::before, .fincore-ar-page *::after { box-sizing: border-box; }
        .fincore-ar-page button, .fincore-ar-page input, .fincore-ar-page select, .fincore-ar-page textarea { font: inherit; }
        .fincore-ar-page button { cursor: pointer; }
        .ar-card { background: var(--ar-card); border: 1px solid var(--ar-line); border-radius: var(--ar-radius-lg); box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .ar-page-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .ar-btn, .ar-primary-btn, .ar-icon-btn { border: 1px solid var(--ar-line); background: #fff; color: var(--ar-text); border-radius: 11px; min-height: 36px; padding: 8px 11px; font-size: 11px; font-weight: 650; display: inline-flex; align-items: center; justify-content: center; gap: 7px; white-space: nowrap; transition: 0.18s ease; }
        .ar-btn:hover, .ar-icon-btn:hover { background: var(--ar-blue-soft); border-color: var(--ar-blue-line); color: var(--ar-blue); }
        .ar-primary-btn { background: var(--ar-blue); border-color: var(--ar-blue); color: #fff; box-shadow: 0 10px 22px rgba(37, 99, 235, 0.20); }
        .ar-primary-btn:hover { transform: translateY(-1px); }
        .ar-icon-btn { width: 34px; height: 34px; padding: 0; border-radius: 10px; }
        .ar-btn svg, .ar-primary-btn svg, .ar-icon-btn svg { width: 15px; height: 15px; }
        .ar-filters { display: grid; grid-template-columns: minmax(230px, 1.2fr) repeat(5, minmax(128px, 0.72fr)); gap: 8px; align-items: center; margin-bottom: 8px; padding: 10px; background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .ar-custom-dates { display: none; grid-template-columns: repeat(2, minmax(150px, 1fr)); gap: 8px; margin: 0 0 12px; padding: 10px; background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); }
        .ar-custom-dates.is-visible { display: grid; }
        .ar-search, .ar-select, .ar-input, .ar-textarea { width: 100%; min-height: 36px; border: 1px solid var(--ar-line); border-radius: 11px; background: #fff; color: var(--ar-text); outline: none; padding: 8px 10px; font-size: 11px; font-weight: 600; }
        .ar-search-wrap { position: relative; }
        .ar-search-wrap i { position: absolute; left: 10px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--ar-muted); }
        .ar-search-wrap .ar-search { padding-left: 32px; }
        .ar-kpi-row { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; width: 100%; }
        .ar-kpi { min-height: 78px; border: 1px solid var(--ar-line); background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); border-radius: 14px; padding: 9px; display: grid; grid-template-columns: 30px minmax(0, 1fr); gap: 8px; align-items: center; text-align: left; box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05); }
        .ar-kpi:hover, .ar-kpi.is-active { border-color: rgba(37, 99, 235, 0.35); transform: translateY(-1px); }
        .ar-kpi-icon { width: 30px; height: 30px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; }
        .ar-kpi-icon svg { width: 15px; height: 15px; }
        .ar-kpi-icon.blue { background: var(--ar-blue-soft); color: var(--ar-blue); }
        .ar-kpi-icon.green { background: rgba(5, 150, 105, 0.10); color: var(--ar-green); }
        .ar-kpi-icon.orange { background: rgba(217, 119, 6, 0.12); color: var(--ar-orange); }
        .ar-kpi-icon.red { background: rgba(220, 38, 38, 0.10); color: var(--ar-red); }
        .ar-kpi small { display: block; color: var(--ar-muted); font-size: 9px; line-height: 1.15; font-weight: 650; margin-bottom: 3px; }
        .ar-kpi strong { display: block; color: var(--ar-text); font-size: 15px; line-height: 1.1; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ar-kpi span.note, .ar-kpi .note { display: block; color: var(--ar-muted); font-size: 8px; line-height: 1.25; font-weight: 600; margin-top: 4px; }
        .ar-main-panel { min-width: 0; padding: 10px; margin-bottom: 12px; }
        .ar-panel-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
        .ar-section-title strong { display: block; color: var(--ar-text); font-size: 13px; font-weight: 700; line-height: 1.15; }
        .ar-section-title span { display: block; color: var(--ar-muted); font-size: 10px; font-weight: 600; margin-top: 4px; }
        .ar-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .ar-tab { border: 1px solid var(--ar-line); background: #fff; color: var(--ar-text); border-radius: 999px; padding: 7px 11px; font-size: 11px; font-weight: 650; }
        .ar-tab.is-active { background: var(--ar-blue-soft); color: var(--ar-blue); border-color: var(--ar-blue-line); }
        .ar-table-wrap { overflow-x: auto; border: 1px solid var(--ar-line); border-radius: 14px; }
        .ar-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 980px; }
        .ar-table th, .ar-table td { border-bottom: 1px solid var(--ar-line); padding: 10px 9px; text-align: left; font-size: 10px; font-weight: 650; vertical-align: middle; }
        .ar-table th { background: #f8fafc; color: var(--ar-text); font-size: 10px; font-weight: 750; white-space: nowrap; }
        .ar-table td { color: #334155; }
        .ar-table tr:last-child td { border-bottom: 0; }
        .ar-empty { padding: 34px 16px; text-align: center; color: var(--ar-muted); font-size: 11px; font-weight: 650; }
        .ar-badge { display: inline-flex; align-items: center; justify-content: center; min-height: 22px; padding: 4px 8px; border-radius: 999px; font-size: 9px; font-weight: 750; white-space: nowrap; }
        .ar-badge.is-green { background: rgba(5, 150, 105, 0.10); color: var(--ar-green); }
        .ar-badge.is-orange { background: rgba(217, 119, 6, 0.12); color: var(--ar-orange); }
        .ar-badge.is-red { background: rgba(220, 38, 38, 0.10); color: var(--ar-red); }
        .ar-badge.is-muted { background: #f1f5f9; color: #64748b; }
        .ar-table-actions { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap; }
        .ar-table th:last-child,
        .ar-table td:last-child { min-width: 168px; text-align: right; white-space: nowrap; vertical-align: middle; }
        .ar-table-actions .ar-icon-btn {
            width: 34px;
            height: 34px;
            min-width: 34px;
            min-height: 34px;
            padding: 0;
            flex: 0 0 34px;
            border-radius: 10px;
            background: #fff;
            border: 1px solid var(--ar-line);
            color: #334155;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        }
        .ar-table-actions .ar-icon-btn:hover {
            background: var(--ar-blue-soft);
            border-color: var(--ar-blue-line);
            color: var(--ar-blue);
        }
        .ar-table-actions .ar-icon-btn svg,
        .ar-table-actions .ar-icon-btn i svg {
            width: 16px;
            height: 16px;
            stroke: currentColor;
        }
        .ar-table-actions .ar-icon-btn[data-gl-post] {
            color: var(--ar-green);
            border-color: rgba(5, 150, 105, 0.28);
            background: rgba(5, 150, 105, 0.08);
        }
        .ar-table-actions .ar-icon-btn[data-gl-post]:hover {
            color: #047857;
            background: rgba(5, 150, 105, 0.14);
            border-color: rgba(5, 150, 105, 0.4);
        }
        .ar-table-actions .ar-icon-btn[data-ar-action="delete"] {
            color: var(--ar-red);
        }
        .ar-table-actions .ar-icon-btn[data-ar-action="delete"]:hover {
            background: rgba(220, 38, 38, 0.08);
            border-color: rgba(220, 38, 38, 0.28);
            color: #b91c1c;
        }
        .ar-pagination { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-top: 10px; color: var(--ar-muted); font-size: 10px; font-weight: 650; }
        .ar-detail-panel { margin-bottom: 12px; padding: 10px; display: none; }
        .ar-detail-panel.is-visible { display: block; }
        .ar-bottom-grid { display: grid; grid-template-columns: 1.05fr 1.25fr 1fr; gap: 12px; align-items: stretch; margin-top: 12px; }
        .ar-analytics-card { padding: 12px; min-width: 0; }
        .ar-side-title strong { display: block; font-size: 12px; font-weight: 750; color: var(--ar-text); }
        .ar-side-title span { display: block; margin-top: 3px; font-size: 10px; font-weight: 600; color: var(--ar-muted); }
        .ar-mini-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin-top: 12px; }
        .ar-mini { border: 1px solid var(--ar-line); border-radius: 13px; padding: 9px; background: var(--ar-card-soft); }
        .ar-mini small { display: block; color: var(--ar-muted); font-size: 9px; font-weight: 650; }
        .ar-mini strong { display: block; margin-top: 5px; color: var(--ar-text); font-size: 12px; font-weight: 750; }
        .ar-aging-chart { margin-top: 12px; display: grid; gap: 8px; }
        .ar-bar-row { display: grid; grid-template-columns: 52px minmax(0, 1fr) 90px; gap: 8px; align-items: center; font-size: 10px; font-weight: 650; color: var(--ar-muted); }
        .ar-bar-track { height: 8px; border-radius: 999px; background: #eef2f7; overflow: hidden; }
        .ar-bar-fill { height: 100%; border-radius: 999px; background: var(--ar-blue); min-width: 4px; }
        .ar-customer-list { display: grid; gap: 7px; margin-top: 12px; }
        .ar-customer-item { display: flex; justify-content: space-between; gap: 10px; align-items: center; border-bottom: 1px solid var(--ar-line); padding-bottom: 7px; font-size: 10px; font-weight: 650; }
        .ar-customer-item:last-child { border-bottom: 0; padding-bottom: 0; }
        .ar-modal-backdrop { position: fixed; inset: 0; z-index: 9000; background: rgba(15, 23, 42, 0.45); display: flex; align-items: center; justify-content: center; padding: 18px; }
        .ar-modal-backdrop[hidden] { display: none; }
        .ar-modal { width: min(780px, 96vw); max-height: 88vh; overflow: auto; background: #fff; border-radius: 22px; box-shadow: var(--ar-shadow); border: 1px solid var(--ar-line); }
        .ar-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 16px; border-bottom: 1px solid var(--ar-line); }
        .ar-modal-head strong { display: block; font-size: 14px; font-weight: 750; }
        .ar-modal-head span { display: block; color: var(--ar-muted); font-size: 10px; margin-top: 4px; font-weight: 600; }
        .ar-modal-body { padding: 16px; }
        .ar-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .ar-field label { display: block; margin-bottom: 5px; color: var(--ar-muted); font-size: 10px; font-weight: 750; }
        .ar-field.full { grid-column: 1 / -1; }
        .ar-textarea { min-height: 120px; resize: vertical; }
        .ar-form-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
        .ar-import-help { border: 1px dashed var(--ar-blue-line); background: var(--ar-blue-soft); color: var(--ar-blue); border-radius: 14px; padding: 10px; font-size: 11px; font-weight: 650; margin-bottom: 10px; }
        .ar-toast { position: fixed; right: 22px; bottom: 22px; z-index: 9999; background: #0f172a; color: #fff; border-radius: 14px; padding: 10px 13px; font-size: 11px; font-weight: 650; transform: translateY(20px); opacity: 0; pointer-events: none; transition: 0.2s ease; }
        .ar-toast.is-visible { transform: translateY(0); opacity: 1; }
        .ar-loading { opacity: .65; pointer-events: none; }
        @media (max-width: 1120px) { .ar-kpi-row { grid-template-columns: repeat(3, minmax(0, 1fr)); } .ar-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ar-bottom-grid { grid-template-columns: 1fr; } }
        @media (max-width: 760px) { .ar-kpi-row, .ar-filters, .ar-form-grid, .ar-mini-metrics, .ar-custom-dates { grid-template-columns: 1fr; } .ar-page-actions { justify-content: flex-start; } .ar-pagination { align-items: flex-start; flex-direction: column; } }
    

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
.dash-kpi-card span.note, .gl-kpi span span, .vc-kpi small, .ap-kpi .note, .ap-kpi span.note, .ar-kpi .note, .ar-kpi span.note,
.bc-kpi-note, .as-kpi-note, .inv-kpi-note, .tx-kpi-note, .pay-kpi .note, .pay-kpi span.note, .fin-report-kpi-change {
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
.fc-company-input, .fc-company-select, .gl-field, .vc-field, .ap-field, .ar-field,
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
.ap-kpi .note,
.ap-kpi span.note,
.ar-kpi .note,
.ar-kpi span.note,
.bc-kpi-note,
.as-kpi-note,
.inv-kpi-note,
.tx-kpi-note,
.pay-kpi .note,
.pay-kpi span.note {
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



/* FINAL FILTER BAR STANDARD: search + period + status + priority */
.ar-filters { display: flex !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; padding: 10px !important; margin: 0 0 14px !important; background: var(--erp-surface) !important; border: 1px solid var(--erp-line) !important; border-radius: var(--erp-radius-md) !important; box-shadow: var(--erp-shadow-sm) !important; }
.ar-search-wrap { flex: 1 1 360px !important; min-width: 260px !important; }
.ar-filters .ar-select { flex: 0 0 160px !important; }
.ar-filters .ar-search, .ar-filters .ar-select, .ar-filters .ar-input { min-height: 38px !important; border-radius: var(--erp-radius-sm) !important; border: 1px solid var(--erp-control-border) !important; background: var(--erp-surface) !important; color: var(--erp-text) !important; font-weight: 600 !important; }
@media (max-width: 980px) { .ar-filters { flex-wrap: wrap !important; } .ar-search-wrap, .ar-filters .ar-select { flex: 1 1 100% !important; min-width: 0 !important; } }
</style>

    <div class="ar-toast" data-ar-toast></div>

    

    <div class="ar-head">
        <div class="ar-title">
            <h1>Accounts Receivable</h1>
            <p>Customer invoices, receipts, sales orders and receivable ledger.</p>
        </div>
        <div class="ar-page-actions">
        <button class="ar-btn" type="button" data-ar-action="import"><i data-lucide="upload"></i>Import</button>
        <button class="ar-btn" type="button" data-ar-action="export"><i data-lucide="download"></i>Export</button>
        <button class="ar-primary-btn" type="button" data-ar-action="create"><i data-lucide="plus"></i>Add Record</button>
    </div>
    </div>

    <div class="ar-kpi-row" data-ar-kpis></div>

<div class="ar-filters ar-card">
        <div class="ar-search-wrap"><i data-lucide="search"></i><input class="ar-search" type="search" placeholder="Search customer, invoice, receipt, reference, status..." data-ar-search></div>
        <select class="ar-select" data-ar-filter="period">
            <option value="all">All Periods</option><option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="year">This Year</option><option value="custom">Custom Date</option>
        </select>
        <select class="ar-select" data-ar-filter="status"><option value="all">All Status</option></select>
        <select class="ar-select" data-ar-filter="priority"><option value="all">All Priority</option><option value="Critical">Critical</option><option value="High">High</option><option value="Normal">Normal</option><option value="Low">Low</option></select>
    </div>

    <div class="ar-custom-dates ar-card" data-ar-custom-dates>
        <input class="ar-input" type="date" data-ar-filter="from_date" aria-label="From date">
        <input class="ar-input" type="date" data-ar-filter="to_date" aria-label="To date">
    </div>

    <article class="ar-card ar-detail-panel" data-ar-detail></article>

    <article class="ar-card ar-main-panel">
        <div class="ar-panel-head">
            <div class="ar-section-title"><strong data-ar-active-title>Sales Orders</strong><span data-ar-active-subtitle>Loading database records...</span></div>
            <button class="ar-btn" type="button" data-ar-action="refresh"><i data-lucide="refresh-cw"></i>Refresh</button>
        </div>
        <div class="ar-tabs" data-ar-tabs></div>
        <div data-ar-table></div>
    </article>

    <section class="ar-bottom-grid">
        <article class="ar-card ar-analytics-card"><div class="ar-side-title"><strong>Receivable Health</strong><span>Immediate control view for open customer exposure.</span></div><div class="ar-mini-metrics" data-ar-health></div></article>
        <article class="ar-card ar-analytics-card"><div class="ar-side-title"><strong>Ageing Buckets</strong><span>Open balance grouped by due-day risk.</span></div><div class="ar-aging-chart" data-ar-aging></div></article>
        <article class="ar-card ar-analytics-card"><div class="ar-side-title"><strong>Top Customer Exposure</strong><span>Largest uncollected balances from receivable records.</span></div><div class="ar-customer-list" data-ar-customers></div></article>
    </section>

    <div class="ar-modal-backdrop" hidden data-ar-modal>
        <div class="ar-modal" role="dialog" aria-modal="true">
            <div class="ar-modal-head"><div><span class="req-eyebrow">Accounts Receivable</span><strong data-ar-modal-title>Add Record</strong><span data-ar-modal-subtitle>Saved directly into finance_db.</span></div><button class="ar-icon-btn" type="button" data-ar-action="close-modal" aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="ar-modal-body">
                <form data-ar-form><input type="hidden" name="id" data-ar-id><div class="ar-form-grid" data-ar-form-grid></div><div class="ar-form-actions"><button class="ar-btn" type="button" data-ar-action="close-modal">Cancel</button><button class="ar-primary-btn" type="submit">Save Record</button></div></form>
                <div hidden data-ar-import-box><div class="ar-import-help">Paste CSV data with the first row as column names. Example: invoice_number,customer_name,invoice_date,due_date,total_amount,received_amount,balance_due,invoice_status</div><textarea class="ar-textarea" data-ar-csv placeholder="invoice_number,customer_name,invoice_date,due_date,total_amount,received_amount,balance_due,invoice_status"></textarea><div class="ar-form-actions"><button class="ar-btn" type="button" data-ar-action="close-modal">Cancel</button><button class="ar-primary-btn" type="button" data-ar-action="save-import">Import CSV</button></div></div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';
            var root = document.currentScript ? document.currentScript.closest('[data-ar-page]') : document.querySelector('[data-ar-page]');
            if (!root || root.getAttribute('data-ar-ready') === '1') { return; }
            root.setAttribute('data-ar-ready', '1');

            var state = { tab: 'so', search: '', company_id: 1, branch_id: 0, period: 'all', status: 'all', priority: 'all', from_date: '', to_date: '', page: 1, per_page: 8, detail_key: '', editRow: null };
            var cache = { tabs: {}, rows: [], companies: [], branches: [], pagination: { page: 1, total: 0, total_pages: 1 }, statusOptions: [] };

            function apiUrl(path) {
                var p = window.location.pathname;
                var idx = p.indexOf('/finance');
                var base = idx >= 0 ? p.substring(0, idx) : p.replace(/\/[^\/]*$/, '');
                return window.location.origin + base + '/finance/accounts-receivable' + path;
            }
            function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (s) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]); }); }
            function icon(name) { return '<i data-lucide="' + esc(name || 'circle') + '"></i>'; }
            function badgeClass(v) { v = String(v || '').toLowerCase(); if (/received|approved|closed|reconciled/.test(v)) return 'is-green'; if (/draft|pending|partial|open/.test(v)) return 'is-orange'; if (/overdue|failed|critical/.test(v)) return 'is-red'; return 'is-muted'; }
            function qs() { var p = new URLSearchParams(); ['tab','search','company_id','branch_id','period','status','priority','from_date','to_date','page','per_page','detail_key'].forEach(function (k) { p.set(k, state[k] == null ? '' : state[k]); }); return p.toString(); }
            function toast(message) { var el = root.querySelector('[data-ar-toast]'); el.textContent = message; el.classList.add('is-visible'); window.clearTimeout(toast._t); toast._t = window.setTimeout(function () { el.classList.remove('is-visible'); }, 2400); }
            function refreshIcons() { if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); } }

            function loadData() {
                root.classList.add('ar-loading');
                return fetch(apiUrl('/data?' + qs()), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (json) {
                        if (!json || !json.success) { throw new Error((json && json.message) || 'Unable to load Accounts Receivable data.'); }
                        var data = json.data || {};
                        cache.tabs = data.tabs || {};
                        cache.rows = data.rows || [];
                        cache.companies = data.companies || [];
                        cache.branches = data.branches || [];
                        cache.pagination = data.pagination || { page: 1, total: 0, total_pages: 1 };
                        renderAll(data);
                    })
                    .catch(function (e) { renderError(e.message || String(e)); })
                    .finally(function () { root.classList.remove('ar-loading'); refreshIcons(); });
            }

            function renderAll(data) {
                renderFilters(data);
                renderKpis(data.kpis || [], data.detail || {});
                renderDetail(data.detail || {});
                renderTabs(data.tabs || {});
                renderTable(data);
                renderAnalytics(data.analytics || {});
                toggleCustomDates();
                refreshIcons();
            }

            function renderFilters(data) {
                var company = root.querySelector('[data-ar-filter="company_id"]');
                var branch = root.querySelector('[data-ar-filter="branch_id"]');
                if (company) {
                    company.innerHTML = (data.companies || []).map(function (c) { return '<option value="' + esc(c.id) + '">' + esc(c.company_name || ('Company #' + c.id)) + '</option>'; }).join('');
                    company.value = String(state.company_id || ((data.companies && data.companies[0] && data.companies[0].id) || 1));
                }
                if (branch) {
                    branch.innerHTML = '<option value="0">All Branches</option>' + (data.branches || []).map(function (b) { return '<option value="' + esc(b.id) + '">' + esc(b.branch_name || ('Branch #' + b.id)) + '</option>'; }).join('');
                    branch.value = String(state.branch_id || 0);
                }
                var status = root.querySelector('[data-ar-filter="status"]');
                var cfg = (data.tabs || {})[state.tab] || {};
                var opts = cfg.status_options || [];
                if (status) {
                    status.innerHTML = '<option value="all">All Status</option>' + opts.map(function (s) { return '<option value="' + esc(s) + '">' + esc(s) + '</option>'; }).join('');
                    status.value = state.status || 'all';
                }
                ['period','priority','from_date','to_date'].forEach(function (k) { var el = root.querySelector('[data-ar-filter="' + k + '"]'); if (el) el.value = state[k] || (k === 'period' || k === 'priority' ? 'all' : ''); });
                var title = root.querySelector('[data-ar-active-title]');
                var sub = root.querySelector('[data-ar-active-subtitle]');
                if (title) title.textContent = cfg.title || 'Accounts Receivable';
                if (sub) sub.textContent = cfg.subtitle || 'Database records';
            }

            function renderKpis(kpis, detail) {
                var box = root.querySelector('[data-ar-kpis]');
                if (window.FinCoreKpi) {
                    FinCoreKpi.renderRow(box, kpis, {
                        cardClass: 'ar-kpi fc-kpi-card',
                        isActive: function (k) { return state.detail_key === k.key; },
                        detail: (detail && state.detail_key) ? detail : null,
                        attrs: function (k) { return 'data-ar-kpi="' + esc(k.key) + '"'; },
                        emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                        afterRender: function () { if (window.lucide) window.lucide.createIcons(); }
                    });
                    return;
                }
                box.innerHTML = kpis.map(function (k) {
                    return '<button class="ar-kpi ' + (state.detail_key === k.key ? 'is-active' : '') + '" type="button" data-ar-kpi="' + esc(k.key) + '"><span class="ar-kpi-icon ' + esc(k.color || 'blue') + '">' + icon(k.icon || 'circle') + '</span><span><small>' + esc(k.label) + '</small><strong>' + esc(k.value) + '</strong><span>' + esc(k.note || 'Click for details') + '</span></span></button>';
                }).join('');
            }

            function renderDetail(detail) {
                var box = root.querySelector('[data-ar-detail]');
                if (box) { box.classList.remove('is-visible'); box.innerHTML = ''; }
            }

            function renderTabs(tabs) {
                var box = root.querySelector('[data-ar-tabs]');
                box.innerHTML = Object.keys(tabs).map(function (key) { return '<button class="ar-tab ' + (key === state.tab ? 'is-active' : '') + '" type="button" data-ar-tab="' + esc(key) + '">' + esc(tabs[key].title || key) + '</button>'; }).join('');
            }

            function renderTable(data) {
                var cfg = (data.tabs || {})[state.tab] || {};
                var box = root.querySelector('[data-ar-table]');
                box.innerHTML = tableHtml(cfg.columns || [], data.rows || [], true) + paginationHtml(data.pagination || {});
            }
            function tableHtml(columns, rows, actions) {
                if (!rows.length) { return '<div class="ar-empty">No database records found for the selected filters.</div>'; }
                var h = '<div class="ar-table-wrap"><table class="ar-table"><thead><tr>' + columns.map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + (actions ? '<th>Action</th>' : '') + '</tr></thead><tbody>';
                h += rows.map(function (row) {
                    var vals = row.values || {};
                    return '<tr>' + columns.map(function (c) { var v = vals[c] == null ? '' : vals[c]; if (/status|priority/i.test(c)) return '<td><span class="ar-badge ' + badgeClass(v) + '">' + esc(v) + '</span></td>'; return '<td>' + esc(v) + '</td>'; }).join('') + (actions ? '<td><span class="ar-table-actions"><button class="ar-icon-btn" type="button" title="Edit" data-ar-action="edit" data-ar-id="' + esc(row.id) + '">' + icon('pencil') + '</button>' + (window.FinCoreSubLedgerGl ? FinCoreSubLedgerGl.renderActionButton('accounts-receivable', state.tab, row.id, ((row.raw || row._raw || {}).gl_posting_status)) : '') + '<button class="ar-icon-btn" type="button" title="Duplicate" data-ar-action="duplicate" data-ar-id="' + esc(row.id) + '">' + icon('copy') + '</button><button class="ar-icon-btn" type="button" title="Delete" data-ar-action="delete" data-ar-id="' + esc(row.id) + '">' + icon('trash-2') + '</button></span></td>' : '') + '</tr>';
                }).join('');
                return h + '</tbody></table></div>';
            }
            function paginationHtml(p) {
                return '<div class="ar-pagination"><span>Showing ' + esc(cache.rows.length) + ' of ' + esc(p.total || 0) + ' records · Page ' + esc(p.page || 1) + ' of ' + esc(p.total_pages || 1) + '</span><span><button class="ar-btn" type="button" data-ar-action="prev">Previous</button> <button class="ar-btn" type="button" data-ar-action="next">Next</button></span></div>';
            }

            function renderAnalytics(a) {
                root.querySelector('[data-ar-health]').innerHTML = (a.health || []).map(function (m) { return '<div class="ar-mini"><small>' + esc(m.label) + '</small><strong>' + esc(m.value) + '</strong></div>'; }).join('') || '<div class="ar-empty">No health data.</div>';
                var aging = a.aging || []; var max = 0; aging.forEach(function (b) { max = Math.max(max, Number(b.value || 0)); });
                root.querySelector('[data-ar-aging]').innerHTML = aging.map(function (b) { var pct = max > 0 ? Math.max(4, Math.round((Number(b.value || 0) / max) * 100)) : 0; return '<div class="ar-bar-row"><span>' + esc(b.label) + '</span><span class="ar-bar-track"><span class="ar-bar-fill" style="width:' + pct + '%"></span></span><strong>' + esc(b.display) + '</strong></div>'; }).join('') || '<div class="ar-empty">No ageing data.</div>';
                root.querySelector('[data-ar-customers]').innerHTML = (a.customers || []).map(function (c) { return '<div class="ar-customer-item"><span>' + esc(c.name) + '</span><strong>' + esc(c.value) + '</strong></div>'; }).join('') || '<div class="ar-empty">No customer exposure.</div>';
            }

            function renderError(message) { root.querySelector('[data-ar-table]').innerHTML = '<div class="ar-empty">' + esc(message) + '</div>'; toast(message); }
            function toggleCustomDates() { var box = root.querySelector('[data-ar-custom-dates]'); if (box) box.classList.toggle('is-visible', state.period === 'custom'); }

            function openModal(mode, rowId) {
                var modal = root.querySelector('[data-ar-modal]');
                var form = root.querySelector('[data-ar-form]');
                var importBox = root.querySelector('[data-ar-import-box]');
                var cfg = cache.tabs[state.tab] || {};
                form.hidden = false; importBox.hidden = true; form.reset(); state.editRow = null;
                var row = null;
                if (mode === 'edit') { row = cache.rows.filter(function (r) { return String(r.id) === String(rowId); })[0] || null; state.editRow = row; }
                root.querySelector('[data-ar-modal-title]').textContent = mode === 'edit' ? 'Edit ' + (cfg.title || 'Record') : 'Add ' + (cfg.title || 'Record');
                root.querySelector('[data-ar-modal-subtitle]').textContent = 'Saved directly into finance_db.';
                root.querySelector('[data-ar-id]').value = row ? row.id : '';
                var raw = row && row._raw ? row._raw : {};
                root.querySelector('[data-ar-form-grid]').innerHTML = (cfg.fields || []).map(function (f) {
                    var value = raw[f.name] == null ? '' : raw[f.name];
                    var full = f.type === 'textarea' ? ' full' : '';
                    if (f.type === 'select') { return '<div class="ar-field' + full + '"><label>' + esc(f.label || f.name) + '</label><select class="ar-select" name="' + esc(f.name) + '">' + (f.options || []).map(function (o) { return '<option value="' + esc(o) + '" ' + (String(value) === String(o) ? 'selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select></div>'; }
                    if (f.type === 'textarea') { return '<div class="ar-field full"><label>' + esc(f.label || f.name) + '</label><textarea class="ar-textarea" name="' + esc(f.name) + '" placeholder="' + esc(f.placeholder || '') + '">' + esc(value) + '</textarea></div>'; }
                    return '<div class="ar-field' + full + '"><label>' + esc(f.label || f.name) + '</label><input class="ar-input" name="' + esc(f.name) + '" type="' + esc(f.type || 'text') + '" value="' + esc(value) + '" placeholder="' + esc(f.placeholder || '') + '"></div>';
                }).join('');
                modal.hidden = false; refreshIcons();
            }
            function openImportModal() { var modal = root.querySelector('[data-ar-modal]'); root.querySelector('[data-ar-form]').hidden = true; root.querySelector('[data-ar-import-box]').hidden = false; root.querySelector('[data-ar-modal-title]').textContent = 'Import ' + ((cache.tabs[state.tab] || {}).title || 'Records'); root.querySelector('[data-ar-modal-subtitle]').textContent = 'CSV rows are inserted into finance_db.'; root.querySelector('[data-ar-csv]').value = ''; modal.hidden = false; }
            function closeModal() { root.querySelector('[data-ar-modal]').hidden = true; }

            function saveForm(form) {
                var fd = new FormData(form); var payload = { company_id: state.company_id };
                fd.forEach(function (v, k) { payload[k] = v; });
                if (!payload.branch_id && state.branch_id > 0) payload.branch_id = state.branch_id;
                fetch(apiUrl('/save/' + encodeURIComponent(state.tab)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                    .then(function (r) { return r.json(); }).then(function (json) { if (!json.success) throw new Error(json.message || 'Save failed'); closeModal(); toast('Record saved.'); return loadData(); }).catch(function (e) { toast(e.message || String(e)); });
            }
            function postAction(action, id) {
                if (action === 'delete' && !window.confirm('Delete this Accounts Receivable record?')) return;
                fetch(apiUrl('/' + action + '/' + encodeURIComponent(state.tab) + '/' + encodeURIComponent(id) + '?company_id=' + encodeURIComponent(state.company_id)), { method: 'POST', headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); }).then(function (json) { if (!json.success) throw new Error(json.message || action + ' failed'); toast(action === 'delete' ? 'Record deleted.' : 'Record duplicated.'); return loadData(); }).catch(function (e) { toast(e.message || String(e)); });
            }
            function saveImport() {
                var payload = { company_id: state.company_id, csv_text: root.querySelector('[data-ar-csv]').value || '' };
                fetch(apiUrl('/import/' + encodeURIComponent(state.tab)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                    .then(function (r) { return r.json(); }).then(function (json) { if (!json.success) throw new Error(json.message || 'Import failed'); closeModal(); toast(json.message || 'Records imported.'); return loadData(); }).catch(function (e) { toast(e.message || String(e)); });
            }
            function exportCsv() {
                var cfg = cache.tabs[state.tab] || {}; var cols = cfg.columns || [];
                var lines = [cols.join(',')].concat(cache.rows.map(function (row) { var vals = row.values || {}; return cols.map(function (c) { return '"' + String(vals[c] == null ? '' : vals[c]).replace(/"/g, '""') + '"'; }).join(','); }));
                var blob = new Blob([lines.join('\n')], { type: 'text/csv' }); var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'accounts-receivable-' + state.tab + '.csv'; document.body.appendChild(a); a.click(); a.remove(); toast('CSV exported.');
            }

            root.addEventListener('click', function (event) {
                var tabBtn = event.target.closest('[data-ar-tab]');
                if (tabBtn && root.contains(tabBtn)) { state.tab = tabBtn.getAttribute('data-ar-tab') || 'so'; state.status = 'all'; state.page = 1; state.detail_key = ''; loadData(); return; }
                var kpiBtn = event.target.closest('[data-ar-kpi]');
                if (kpiBtn && root.contains(kpiBtn)) {
                    var kpiKey = kpiBtn.getAttribute('data-ar-kpi') || '';
                    state.detail_key = state.detail_key === kpiKey ? '' : kpiKey;
                    loadData();
                    return;
                }
                var btn = event.target.closest('[data-ar-action]');
                if (!btn || !root.contains(btn)) return;
                var action = btn.getAttribute('data-ar-action'); var id = btn.getAttribute('data-ar-id');
                if (action === 'create') openModal('create');
                if (action === 'edit') openModal('edit', id);
                if (action === 'duplicate' || action === 'delete') postAction(action, id);
                if (action === 'close-modal') closeModal();
                if (action === 'refresh') loadData();
                if (action === 'import') openImportModal();
                if (action === 'save-import') saveImport();
                if (action === 'export') exportCsv();
                if (action === 'clear-detail') { state.detail_key = ''; loadData(); }
                if (action === 'prev') { state.page = Math.max(1, state.page - 1); loadData(); }
                if (action === 'next') { state.page = Math.min((cache.pagination && cache.pagination.total_pages) || state.page + 1, state.page + 1); loadData(); }
            });
            root.addEventListener('change', function (event) { var k = event.target.getAttribute('data-ar-filter'); if (!k) return; state[k] = event.target.value; if (k === 'company_id') { state.branch_id = 0; } state.page = 1; if (k === 'period') toggleCustomDates(); loadData(); });
            var search = root.querySelector('[data-ar-search]');
            if (search) { var t; search.addEventListener('input', function () { window.clearTimeout(t); t = window.setTimeout(function () { state.search = search.value || ''; state.page = 1; loadData(); }, 280); }); }
            var form = root.querySelector('[data-ar-form]'); if (form) form.addEventListener('submit', function (e) { e.preventDefault(); saveForm(form); });
            var modal = root.querySelector('[data-ar-modal]'); if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
            if (window.FinCoreSubLedgerGl) { FinCoreSubLedgerGl.bind(root, 'accounts-receivable', function () { return state.tab; }, loadData); }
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

/* AR table row actions — override global theme padding/contrast so icons stay visible */
.fincore-ar-page .ar-table-actions .ar-icon-btn {
    width: 34px !important;
    height: 34px !important;
    min-width: 34px !important;
    min-height: 34px !important;
    padding: 0 !important;
    flex: 0 0 34px;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 10px !important;
    border: 1px solid var(--ar-line, #e5eaf2) !important;
    background: #ffffff !important;
    color: #334155 !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
}
.fincore-ar-page .ar-table-actions .ar-icon-btn:hover {
    background: var(--ar-blue-soft, #eff6ff) !important;
    border-color: var(--ar-blue-line, #bfdbfe) !important;
    color: var(--ar-blue, #2563eb) !important;
    transform: none !important;
}
.fincore-ar-page .ar-table-actions .ar-icon-btn svg,
.fincore-ar-page .ar-table-actions .ar-icon-btn i,
.fincore-ar-page .ar-table-actions .ar-icon-btn i svg {
    width: 16px !important;
    height: 16px !important;
    stroke: currentColor !important;
    color: inherit !important;
}
.fincore-ar-page .ar-table-actions .ar-icon-btn[data-gl-post] {
    color: var(--ar-green, #059669) !important;
    border-color: rgba(5, 150, 105, 0.28) !important;
    background: rgba(5, 150, 105, 0.08) !important;
}
.fincore-ar-page .ar-table-actions .ar-icon-btn[data-ar-action="delete"] {
    color: var(--ar-red, #dc2626) !important;
}
.fincore-ar-page .ar-table-actions .ar-icon-btn[data-ar-action="delete"]:hover {
    background: rgba(220, 38, 38, 0.08) !important;
    border-color: rgba(220, 38, 38, 0.28) !important;
    color: #b91c1c !important;
}
.fincore-ar-page .ar-table th:last-child,
.fincore-ar-page .ar-table td:last-child {
    min-width: 168px !important;
    text-align: right !important;
    white-space: nowrap !important;
}
</style>


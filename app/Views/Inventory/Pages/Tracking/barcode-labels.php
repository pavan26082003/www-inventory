<?php
$listUrl = site_url('api/v1/inventory/tracking/barcode-labels');
$saveUrl = site_url('api/v1/inventory/tracking/barcode-labels/save');
$toggleUrl = site_url('api/v1/inventory/tracking/barcode-labels/toggle');
$printUrl = site_url('api/v1/inventory/tracking/barcode-labels/print');
?>
<section class="bl-page barcode-labels-page" id="barcodeLabelsPage" data-page="barcode-labels">
  <style>
    .bl-page,
    .bl-page * { box-sizing: border-box; }

    .bl-page {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      color: var(--inv-text, #0f172a);
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .bl-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      min-width: 0;
    }

    .bl-title-wrap { min-width: 0; }

    .bl-kicker {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 5px 9px;
      border-radius: 7px;
      background: rgba(8, 145, 178, .10);
      color: var(--inv-cyan, #0891b2);
      font-size: 12px;
      font-weight: 750;
      margin-bottom: 8px;
    }

    .bl-title {
      margin: 0;
      font-size: 24px;
      line-height: 1.12;
      font-weight: 750;
      letter-spacing: -.035em;
      color: var(--inv-text, #0f172a);
    }

    .bl-subtitle {
      margin: 7px 0 0;
      color: var(--inv-muted, #64748b);
      font-size: 13px;
      line-height: 1.45;
      font-weight: 550;
    }

    .bl-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
      flex-wrap: wrap;
    }

    .bl-btn {
      height: 38px;
      border: 1px solid var(--inv-control-border, var(--inv-border, #d8e0ea));
      border-radius: 7px;
      background: var(--inv-card, #fff);
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 700;
      padding: 0 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      white-space: nowrap;
      cursor: pointer;
      transition: .16s ease;
    }

    .bl-btn:hover {
      background: var(--inv-surface, #f8fafc);
      border-color: var(--inv-border-strong, #bfcbda);
    }

    .bl-btn.primary {
      background: var(--inv-primary, #334155);
      border-color: var(--inv-primary, #334155);
      color: #fff;
      box-shadow: 0 8px 20px rgba(15, 23, 42, .12);
    }

    .bl-btn.primary:hover {
      background: var(--inv-primary-strong, #1f2937);
      border-color: var(--inv-primary-strong, #1f2937);
    }

    .bl-btn:disabled { opacity: .55; cursor: not-allowed; }

    .bl-btn svg,
    .bl-icon-btn svg { width: 15px; height: 15px; flex: 0 0 auto; }

    .bl-icon-btn {
      width: 32px;
      height: 32px;
      padding: 0;
      border-radius: 7px;
      border: 1px solid var(--inv-control-border, var(--inv-border, #d8e0ea));
      background: var(--inv-card, #fff);
      color: var(--inv-muted, #64748b);
      display: inline-grid;
      place-items: center;
      cursor: pointer;
      transition: .16s ease;
    }

    .bl-icon-btn:hover {
      background: var(--inv-surface, #f8fafc);
      color: var(--inv-text, #0f172a);
      border-color: var(--inv-border-strong, #bfcbda);
    }

    .bl-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }

    .bl-kpi {
      min-width: 0;
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      border-radius: 8px;
      box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
      padding: 14px 16px;
      display: flex;
      align-items: center;
      gap: 13px;
    }

    .bl-kpi-ico {
      width: 42px;
      height: 42px;
      border-radius: 8px;
      display: grid;
      place-items: center;
      flex: 0 0 auto;
    }

    .bl-kpi-ico svg { width: 19px; height: 19px; }

    .tone-blue { background: rgba(59, 130, 246, .11); color: #1d4ed8; }
    .tone-green { background: rgba(16, 185, 129, .12); color: #047857; }
    .tone-amber { background: rgba(245, 158, 11, .12); color: #b45309; }
    .tone-violet { background: rgba(139, 92, 246, .12); color: #6d28d9; }
    .tone-slate { background: rgba(100, 116, 139, .13); color: #475569; }

    .bl-kpi small {
      display: block;
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .035em;
    }

    .bl-kpi strong {
      display: block;
      margin-top: 8px;
      color: var(--inv-text, #0f172a);
      font-size: 24px;
      line-height: 1;
      font-weight: 750;
      letter-spacing: -.035em;
    }

    .bl-kpi span {
      display: block;
      margin-top: 8px;
      color: var(--inv-muted, #64748b);
      font-size: 12px;
      font-weight: 550;
      line-height: 1.35;
    }

    .bl-workspace {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 340px;
      gap: 14px;
      align-items: start;
      min-width: 0;
    }

    .bl-card {
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      border-radius: 8px;
      box-shadow: 0 8px 24px rgba(15, 23, 42, .04);
      overflow: hidden;
      min-width: 0;
    }

    .bl-card-head {
      min-height: 66px;
      padding: 15px 18px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    .bl-card-title {
      margin: 0;
      font-size: 15px;
      font-weight: 750;
      color: var(--inv-text, #0f172a);
    }

    .bl-card-subtitle {
      margin: 4px 0 0;
      color: var(--inv-muted, #64748b);
      font-size: 12px;
      font-weight: 550;
      line-height: 1.4;
    }

    .bl-count-pill {
      display: inline-flex;
      align-items: center;
      border-radius: 7px;
      background: var(--inv-primary-soft, rgba(51, 65, 85, .08));
      color: var(--inv-primary, #334155);
      padding: 5px 9px;
      font-size: 12px;
      font-weight: 800;
      white-space: nowrap;
    }

    .bl-toolbar {
      padding: 13px 14px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-surface, #f8fafc);
      display: grid;
      grid-template-columns: minmax(210px, 1fr) minmax(125px, 150px) minmax(125px, 150px) minmax(130px, 150px) auto;
      gap: 10px;
      align-items: center;
    }

    .bl-search { position: relative; min-width: 0; }

    .bl-search svg {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      width: 16px;
      height: 16px;
      color: var(--inv-muted, #64748b);
    }

    .bl-input,
    .bl-select,
    .bl-textarea {
      width: 100%;
      min-width: 0;
      border: 1px solid var(--inv-control-border, var(--inv-border, #d8e0ea));
      background: var(--inv-card, #fff);
      color: var(--inv-text, #0f172a);
      border-radius: 7px;
      min-height: 38px;
      padding: 8px 10px;
      font-size: 13px;
      font-weight: 600;
      outline: none;
    }

    .bl-search .bl-input { padding-left: 36px; }
    .bl-textarea { min-height: 76px; resize: vertical; }

    .bl-input:focus,
    .bl-select:focus,
    .bl-textarea:focus {
      border-color: var(--inv-primary, #334155);
      box-shadow: 0 0 0 3px var(--inv-primary-soft, rgba(51, 65, 85, .12));
    }

    .bl-table-wrap {
      width: 100%;
      max-width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .bl-table {
      width: 100%;
      min-width: 820px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .bl-table th,
    .bl-table td {
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      padding: 11px 14px;
      text-align: left;
      vertical-align: middle;
    }

    .bl-table th {
      background: var(--inv-surface, #f8fafc);
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .045em;
      white-space: nowrap;
    }

    .bl-table td {
      font-size: 13px;
      color: var(--inv-text-soft, #334155);
      font-weight: 550;
    }

    .bl-table tr:last-child td { border-bottom: 0; }

    .bl-main strong {
      display: block;
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 800;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .bl-main small {
      display: block;
      margin-top: 3px;
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .bl-mono {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 12px;
      white-space: nowrap;
      color: var(--inv-text, #0f172a);
      font-weight: 750;
    }

    .bl-num { text-align: right !important; font-variant-numeric: tabular-nums; }

    .bl-chip {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 23px;
      border-radius: 7px;
      padding: 3px 8px;
      font-size: 11px;
      font-weight: 800;
      white-space: nowrap;
    }

    .chip-green { background: rgba(16, 185, 129, .12); color: #047857; }
    .chip-red { background: rgba(239, 68, 68, .10); color: #b91c1c; }
    .chip-amber { background: rgba(245, 158, 11, .13); color: #b45309; }
    .chip-blue { background: rgba(59, 130, 246, .12); color: #1d4ed8; }
    .chip-violet { background: rgba(139, 92, 246, .12); color: #6d28d9; }
    .chip-slate { background: rgba(100, 116, 139, .13); color: #475569; }

    .bl-actions-cell {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 6px;
      white-space: nowrap;
    }

    .bl-empty {
      padding: 28px;
      text-align: center;
      color: var(--inv-muted, #64748b);
      font-size: 13px;
      font-weight: 600;
    }

    .bl-footer {
      padding: 11px 14px;
      border-top: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      color: var(--inv-muted, #64748b);
      font-size: 12px;
      font-weight: 650;
    }

    .bl-preview-card { position: sticky; top: 12px; }

    .bl-preview-body { padding: 16px; display: flex; flex-direction: column; gap: 12px; }

    .bl-label-paper {
      border: 2px dashed var(--inv-border-strong, #bfcbda);
      border-radius: 10px;
      background: var(--inv-surface, #f8fafc);
      padding: 16px;
      min-height: 174px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }

    .bl-preview-inner {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 9px;
    }

    .bl-barcode-lines {
      width: 168px;
      max-width: 100%;
      height: 56px;
      border-radius: 5px;
      background: repeating-linear-gradient(90deg,
        var(--inv-text, #0f172a) 0 2px,
        transparent 2px 5px,
        var(--inv-text, #0f172a) 5px 6px,
        transparent 6px 10px,
        var(--inv-text, #0f172a) 10px 13px,
        transparent 13px 16px);
      opacity: .88;
    }

    .bl-preview-code {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      color: var(--inv-text, #0f172a);
      font-size: 12px;
      font-weight: 800;
      max-width: 100%;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .bl-preview-title {
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-weight: 650;
      max-width: 100%;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .bl-preview-fields { display: grid; gap: 10px; }

    .bl-preview-hint {
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 8px;
      background: var(--inv-surface, #f8fafc);
      padding: 10px 11px;
      color: var(--inv-muted, #64748b);
      font-size: 12px;
      font-weight: 600;
      line-height: 1.45;
    }

    .bl-drawer-overlay,
    .bl-modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, .48);
      opacity: 0;
      pointer-events: none;
      transition: .2s ease;
      z-index: 1500;
    }

    .bl-drawer-overlay.open,
    .bl-modal-overlay.open {
      opacity: 1;
      pointer-events: auto;
    }

    .bl-drawer {
      position: fixed;
      top: 0;
      right: 0;
      bottom: 0;
      width: min(520px, 100vw);
      background: var(--inv-card, #fff);
      border-left: 1px solid var(--inv-border, #d8e0ea);
      box-shadow: -18px 0 40px rgba(15, 23, 42, .16);
      transform: translateX(104%);
      transition: .22s ease;
      display: flex;
      flex-direction: column;
    }

    .bl-drawer-overlay.open .bl-drawer { transform: translateX(0); }

    .bl-drawer-head {
      padding: 17px 18px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }

    .bl-drawer-head h3 { margin: 0; color: var(--inv-text, #0f172a); font-size: 17px; font-weight: 750; }
    .bl-drawer-head p { margin: 4px 0 0; color: var(--inv-muted, #64748b); font-size: 12px; font-weight: 550; }

    .bl-drawer-body {
      padding: 16px 18px;
      overflow: auto;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .bl-kv-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
    }

    .bl-kv {
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 8px;
      padding: 10px 11px;
      background: var(--inv-surface, #f8fafc);
      min-width: 0;
    }

    .bl-kv span {
      display: block;
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      margin-bottom: 5px;
    }

    .bl-kv strong {
      display: block;
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 750;
      word-break: break-word;
    }

    .bl-modal {
      position: absolute;
      left: 50%;
      top: 50%;
      transform: translate(-50%, -48%);
      width: min(680px, calc(100vw - 24px));
      max-height: calc(100vh - 40px);
      overflow: hidden;
      border-radius: 10px;
      background: var(--inv-card, #fff);
      box-shadow: 0 18px 55px rgba(15, 23, 42, .22);
      display: flex;
      flex-direction: column;
    }

    .bl-modal-head {
      padding: 16px 18px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }

    .bl-modal-head h3 { margin: 0; font-size: 17px; font-weight: 750; }

    .bl-modal-body {
      padding: 16px 18px;
      overflow: auto;
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .bl-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .bl-field span { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .035em; color: var(--inv-muted, #64748b); }
    .bl-span-2 { grid-column: 1 / -1; }

    .bl-modal-foot {
      padding: 13px 18px;
      border-top: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      justify-content: flex-end;
      gap: 8px;
    }

    .bl-toast {
      position: fixed;
      right: 20px;
      bottom: 20px;
      z-index: 1800;
      min-width: 260px;
      max-width: 420px;
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      box-shadow: 0 16px 40px rgba(15, 23, 42, .18);
      border-radius: 8px;
      padding: 12px 14px;
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 700;
      opacity: 0;
      transform: translateY(8px);
      pointer-events: none;
      transition: .18s ease;
    }

    .bl-toast.show { opacity: 1; transform: translateY(0); }
    .bl-toast.bad { border-color: rgba(239, 68, 68, .35); }
    .bl-toast.warn { border-color: rgba(245, 158, 11, .38); }

    @media (max-width: 1240px) {
      .bl-workspace { grid-template-columns: 1fr; }
      .bl-preview-card { position: relative; top: auto; }
      .bl-toolbar { grid-template-columns: 1fr 1fr 1fr; }
    }

    @media (max-width: 760px) {
      .bl-head { flex-direction: column; }
      .bl-actions { width: 100%; justify-content: flex-start; }
      .bl-kpis,
      .bl-toolbar,
      .bl-modal-body,
      .bl-kv-grid { grid-template-columns: 1fr; }
      .bl-span-2 { grid-column: auto; }
      .bl-footer { flex-direction: column; align-items: flex-start; }
    }
  </style>

  <header class="bl-head">
    <div class="bl-title-wrap">
      <span class="bl-kicker"><i data-lucide="barcode"></i> Tracking</span>
      <h1 class="bl-title">Barcode Labels</h1>
      <p class="bl-subtitle">Generate and print barcode labels for items, bins, batches, and serialized stock.</p>
    </div>
    <div class="bl-actions">
      <button class="bl-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button class="bl-btn" type="button" data-export><i data-lucide="download"></i> Export</button>
      <button class="bl-btn primary" type="button" data-open-modal><i data-lucide="plus"></i> Generate Label</button>
    </div>
  </header>

  <section class="bl-kpis">
    <article class="bl-kpi"><span class="bl-kpi-ico tone-slate"><i data-lucide="barcode"></i></span><div><small>Labels Generated</small><strong data-kpi-total>0</strong><span data-kpi-scope>Branch unavailable</span></div></article>
    <article class="bl-kpi"><span class="bl-kpi-ico tone-amber"><i data-lucide="clock"></i></span><div><small>Pending Print</small><strong data-kpi-pending>0</strong><span>Labels waiting for print.</span></div></article>
    <article class="bl-kpi"><span class="bl-kpi-ico tone-blue"><i data-lucide="printer"></i></span><div><small>Printed Total</small><strong data-kpi-prints>0</strong><span>Lifetime print count.</span></div></article>
    <article class="bl-kpi"><span class="bl-kpi-ico tone-violet"><i data-lucide="file-text"></i></span><div><small>Templates</small><strong data-kpi-templates>0</strong><span>Active label templates.</span></div></article>
  </section>

  <section class="bl-workspace">
    <article class="bl-card bl-queue-card">
      <div class="bl-card-head">
        <div>
          <h2 class="bl-card-title">Labels queue</h2>
          <p class="bl-card-subtitle">Brand-safe label queue with branch, type, item, and status filters.</p>
        </div>
        <span class="bl-count-pill" data-row-count>0 labels</span>
      </div>
      <div class="bl-toolbar">
        <div class="bl-search"><i data-lucide="search"></i><input class="bl-input" data-search placeholder="Search barcode, item, batch, serial..."></div>
        <select class="bl-select" data-filter-branch><option value="0">Branch unavailable</option></select>
        <select class="bl-select" data-filter-type><option value="all">All types</option></select>
        <select class="bl-select" data-filter-item><option value="0">All items</option></select>
        <button class="bl-btn" type="button" data-clear><i data-lucide="x"></i> Clear</button>
      </div>
      <div class="bl-table-wrap">
        <table class="bl-table">
          <colgroup>
            <col style="width:18%">
            <col style="width:18%">
            <col style="width:27%">
            <col style="width:10%">
            <col style="width:13%">
            <col style="width:14%">
          </colgroup>
          <thead>
            <tr>
              <th>Template</th>
              <th>Code</th>
              <th>Description</th>
              <th class="bl-num">Printed</th>
              <th>Status</th>
              <th class="bl-num">Action</th>
            </tr>
          </thead>
          <tbody data-body><tr><td colspan="6" class="bl-empty">Loading barcode labels...</td></tr></tbody>
        </table>
      </div>
      <div class="bl-footer"><span data-footer-left>Loading...</span><span data-footer-right>Inventory traceability</span></div>
    </article>

    <aside class="bl-card bl-preview-card">
      <div class="bl-card-head">
        <div>
          <h2 class="bl-card-title">Label preview</h2>
          <p class="bl-card-subtitle" data-preview-template>STD-ITEM-50x30</p>
        </div>
        <span class="bl-count-pill" data-preview-type>Preview</span>
      </div>
      <div class="bl-preview-body">
        <div class="bl-label-paper">
          <div class="bl-preview-inner">
            <div class="bl-barcode-lines"></div>
            <div class="bl-preview-code" data-preview-code>Scan-ready label</div>
            <div class="bl-preview-title" data-preview-title>Select a label from the queue</div>
          </div>
        </div>
        <div class="bl-preview-fields">
          <label class="bl-field"><span>Preview Label</span><select class="bl-select" data-preview-select><option value="">No label selected</option></select></label>
          <button class="bl-btn" type="button" data-preview-print><i data-lucide="printer"></i> Print preview</button>
        </div>
        <div class="bl-preview-hint">This preview follows the Lovable reference layout. Printing updates only the barcode print count; it does not change stock quantity.</div>
      </div>
    </aside>
  </section>

  <div class="bl-drawer-overlay" data-drawer-overlay>
    <aside class="bl-drawer" role="dialog" aria-modal="true">
      <div class="bl-drawer-head"><div><h3 data-drawer-title>Barcode label</h3><p data-drawer-subtitle>Preview</p></div><button class="bl-icon-btn" type="button" data-close-drawer><i data-lucide="x"></i></button></div>
      <div class="bl-drawer-body" data-drawer-body></div>
    </aside>
  </div>

  <div class="bl-modal-overlay" data-modal-overlay>
    <div class="bl-modal" role="dialog" aria-modal="true">
      <div class="bl-modal-head"><h3 data-modal-title>Generate Label</h3><button class="bl-icon-btn" type="button" data-close-modal><i data-lucide="x"></i></button></div>
      <div class="bl-modal-body">
        <input type="hidden" data-form-id>
        <label class="bl-field"><span>Label Type</span><select class="bl-select" data-form-type></select></label>
        <label class="bl-field"><span>Status</span><select class="bl-select" data-form-status><option value="active">Active</option><option value="pending">Pending</option><option value="archived">Archived</option></select></label>
        <label class="bl-field bl-ref bl-ref-item bl-span-2"><span>Item</span><select class="bl-select" data-form-item></select></label>
        <label class="bl-field bl-ref bl-ref-batch bl-span-2"><span>Batch</span><select class="bl-select" data-form-batch></select></label>
        <label class="bl-field bl-ref bl-ref-serial bl-span-2"><span>Serial</span><select class="bl-select" data-form-serial></select></label>
        <label class="bl-field bl-ref bl-ref-warehouse"><span>Warehouse</span><select class="bl-select" data-form-warehouse></select></label>
        <label class="bl-field bl-ref bl-ref-location"><span>Location / Bin</span><select class="bl-select" data-form-location></select></label>
        <label class="bl-field"><span>Label Template</span><input class="bl-input" data-form-template placeholder="STD-ITEM-50x30"></label>
        <label class="bl-field"><span>Barcode Value</span><input class="bl-input" data-form-value placeholder="Auto if empty"></label>
      </div>
      <div class="bl-modal-foot"><button class="bl-btn" type="button" data-close-modal>Cancel</button><button class="bl-btn primary" type="button" data-save><i data-lucide="check"></i> Generate</button></div>
    </div>
  </div>

  <div class="bl-toast" data-toast></div>

  <script>
    (function() {
      var root = document.getElementById('barcodeLabelsPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var listUrl = <?= json_encode($listUrl); ?>;
      var saveUrl = <?= json_encode($saveUrl); ?>;
      var toggleUrl = <?= json_encode($toggleUrl); ?>;
      var printUrl = <?= json_encode($printUrl); ?>;
      var state = {
        rows: [],
        summary: {},
        dropdowns: { items: [], batches: [], serials: [], warehouses: [], locations: [], branches: [], types: [], statuses: [] },
        filters: { stock_branch_id: '0', type: 'all', item_id: '0', status: 'all', search: '' },
        previewId: ''
      };

      function qs(sel) { return root.querySelector(sel); }
      function qsa(sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }
      function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function(c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; }); }
      function num(v) { return Number(v || 0).toLocaleString(undefined, { maximumFractionDigits: 4 }); }
      function title(v) { return String(v || '').replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); }); }
      function itemText(i) { return (i.item_code || i.sku || ('#' + i.id)) + ' · ' + (i.item_name || 'Item'); }
      function whText(w) { return (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse'); }
      function locText(l) { return (l.location_code ? l.location_code + ' · ' : '') + (l.location_name || l.bin_name || 'Location'); }
      function batchText(b) { return (b.batch_no || ('#' + b.id)) + ' · ' + (b.item_name || b.item_code || 'Batch'); }
      function serialText(s) { return (s.serial_no || ('#' + s.id)) + ' · ' + (s.item_name || s.item_code || 'Serial'); }
      function withContext(url, extra) { var p = new URLSearchParams(window.location.search || ''); p.set('page', 'barcode-labels'); if (extra) { Object.keys(extra).forEach(function(k) { if (extra[k] !== undefined && extra[k] !== null && extra[k] !== '') p.set(k, extra[k]); }); } return url + '?' + p.toString(); }
      function requestJson(url, options) { return fetch(url, Object.assign({ headers: { 'X-Requested-With': 'XMLHttpRequest' } }, options || {})).then(function(res) { return res.json().catch(function() { return {}; }).then(function(json) { if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
      function toast(msg, tone) { var el = qs('[data-toast]'); if (!el) return; el.textContent = msg; el.className = 'bl-toast show ' + (tone || ''); clearTimeout(toast.t); toast.t = setTimeout(function() { el.className = 'bl-toast'; }, 3800); }
      function reset(sel, label) { var s = qs(sel); if (!s) return; while (s.firstChild) s.removeChild(s.firstChild); var o = document.createElement('option'); o.value = ''; o.textContent = label || 'Select'; s.appendChild(o); }
      function opt(sel, value, label, selected) { var s = qs(sel); if (!s) return; var o = document.createElement('option'); o.value = String(value); o.textContent = label; if (String(selected) === String(value)) o.selected = true; s.appendChild(o); }
      function chip(status) { status = String(status || '').toLowerCase(); if (status === 'active' || status === 'printed') return 'chip-green'; if (status === 'pending') return 'chip-amber'; if (status === 'archived' || status === 'blocked') return 'chip-red'; return 'chip-slate'; }
      function typeChip(type) { type = String(type || '').toLowerCase(); if (type === 'item') return 'chip-blue'; if (type === 'batch') return 'chip-violet'; if (type === 'serial') return 'chip-green'; if (type === 'warehouse' || type === 'location') return 'chip-amber'; return 'chip-slate'; }

      function fillDropdowns() {
        var oldBranch = qs('[data-filter-branch]') ? qs('[data-filter-branch]').value : state.filters.stock_branch_id;
        var oldType = qs('[data-filter-type]') ? qs('[data-filter-type]').value : state.filters.type;
        var oldItem = qs('[data-filter-item]') ? qs('[data-filter-item]').value : state.filters.item_id;
        reset('[data-filter-branch]', 'Branch unavailable');
        (state.dropdowns.branches || []).forEach(function(b) { opt('[data-filter-branch]', b.id, b.branch_name || ('Branch #' + b.id), oldBranch); });
        reset('[data-filter-type]', 'All types');
        var types = (state.dropdowns.types && state.dropdowns.types.length) ? state.dropdowns.types : ['item', 'batch', 'serial', 'warehouse', 'location'];
        types.forEach(function(t) { opt('[data-filter-type]', t, title(t), oldType); });
        reset('[data-filter-item]', 'All items');
        (state.dropdowns.items || []).forEach(function(i) { opt('[data-filter-item]', i.id, itemText(i), oldItem); });

        fillFormDropdowns();
      }

      function fillFormDropdowns() {
        var oldType = qs('[data-form-type]') ? qs('[data-form-type]').value : 'item';
        var types = (state.dropdowns.types && state.dropdowns.types.length) ? state.dropdowns.types : ['item', 'batch', 'serial', 'warehouse', 'location'];
        reset('[data-form-type]', 'Select type'); types.forEach(function(t) { opt('[data-form-type]', t, title(t), oldType); });
        reset('[data-form-item]', 'Select item'); (state.dropdowns.items || []).forEach(function(x) { opt('[data-form-item]', x.id, itemText(x)); });
        reset('[data-form-batch]', 'Select batch'); (state.dropdowns.batches || []).forEach(function(x) { opt('[data-form-batch]', x.id, batchText(x)); });
        reset('[data-form-serial]', 'Select serial'); (state.dropdowns.serials || []).forEach(function(x) { opt('[data-form-serial]', x.id, serialText(x)); });
        reset('[data-form-warehouse]', 'Select warehouse'); (state.dropdowns.warehouses || []).forEach(function(x) { opt('[data-form-warehouse]', x.id, whText(x)); });
        reset('[data-form-location]', 'Select location'); (state.dropdowns.locations || []).forEach(function(x) { opt('[data-form-location]', x.id, locText(x)); });
        updateRefFields();
      }

      function updateRefFields() {
        var type = (qs('[data-form-type]') || {}).value || 'item';
        qsa('.bl-ref').forEach(function(el) { el.style.display = 'none'; });
        if (type === 'item') qs('.bl-ref-item').style.display = 'flex';
        if (type === 'batch') { qs('.bl-ref-item').style.display = 'flex'; qs('.bl-ref-batch').style.display = 'flex'; }
        if (type === 'serial') { qs('.bl-ref-item').style.display = 'flex'; qs('.bl-ref-batch').style.display = 'flex'; qs('.bl-ref-serial').style.display = 'flex'; }
        if (type === 'warehouse') qs('.bl-ref-warehouse').style.display = 'flex';
        if (type === 'location') { qs('.bl-ref-warehouse').style.display = 'flex'; qs('.bl-ref-location').style.display = 'flex'; }
      }

      function findRow(id) { return state.rows.find(function(r) { return String(r.id) === String(id); }) || null; }

      function renderKpis() {
        var s = state.summary || {};
        var templates = {};
        state.rows.forEach(function(r) { if (r.label_template) templates[String(r.label_template)] = true; });
        qs('[data-kpi-total]').textContent = num(s.total_labels || state.rows.length || 0);
        qs('[data-kpi-pending]').textContent = num(s.pending_print || 0);
        qs('[data-kpi-prints]').textContent = num(s.total_prints || 0);
        qs('[data-kpi-templates]').textContent = num(Object.keys(templates).length || 0);
        qs('[data-kpi-scope]').textContent = s.scope_label || 'Branch unavailable';
      }

      function renderPreview(row) {
        row = row || (state.previewId ? findRow(state.previewId) : null) || state.rows[0] || null;
        var code = row ? (row.barcode_value || row.target_code || 'Barcode') : 'Scan-ready label';
        var titleText = row ? (row.target_label || row.target_code || 'Inventory label') : 'Select a label from the queue';
        var template = row ? (row.label_template || 'STD-ITEM-50x30') : 'STD-ITEM-50x30';
        var type = row ? title(row.tag_type || 'label') : 'Preview';
        state.previewId = row ? String(row.id) : '';
        if (qs('[data-preview-select]')) qs('[data-preview-select]').value = state.previewId;
        qs('[data-preview-code]').textContent = code;
        qs('[data-preview-title]').textContent = titleText;
        qs('[data-preview-template]').textContent = template;
        qs('[data-preview-type]').textContent = type;
      }

      function renderPreviewSelect() {
        var sel = qs('[data-preview-select]');
        if (!sel) return;
        while (sel.firstChild) sel.removeChild(sel.firstChild);
        if (!state.rows.length) { var o = document.createElement('option'); o.value = ''; o.textContent = 'No label selected'; sel.appendChild(o); renderPreview(null); return; }
        state.rows.forEach(function(r, index) { var o = document.createElement('option'); o.value = String(r.id); o.textContent = (r.barcode_value || r.target_code || ('Label #' + r.id)) + ' · ' + (r.target_label || title(r.tag_type)); if ((!state.previewId && index === 0) || String(state.previewId) === String(r.id)) o.selected = true; sel.appendChild(o); });
        renderPreview(findRow(sel.value));
      }

      function renderTable() {
        var body = qs('[data-body]');
        if (!body) return;
        qs('[data-row-count]').textContent = state.rows.length + ' labels';
        qs('[data-footer-left]').textContent = 'Showing ' + state.rows.length + ' barcode label rows';
        qs('[data-footer-right]').textContent = (state.summary && state.summary.scope_label) || 'Branch unavailable';
        if (!state.rows.length) {
          body.innerHTML = '<tr><td colspan="6" class="bl-empty">No barcode labels found for the current filters.</td></tr>';
          renderPreviewSelect();
          return;
        }
        body.innerHTML = state.rows.map(function(r) {
          return '<tr data-id="' + esc(r.id) + '">'
            + '<td><span class="bl-mono">' + esc(r.label_template || 'STD-ITEM-50x30') + '</span><div class="bl-main"><small>' + esc(title(r.tag_type || 'label')) + '</small></div></td>'
            + '<td><div class="bl-main"><strong>' + esc(r.barcode_value || r.target_code || '') + '</strong><small>' + esc(r.branch_scope_label || 'Branch unavailable') + '</small></div></td>'
            + '<td><div class="bl-main"><strong>' + esc(r.target_label || 'Target') + '</strong><small>' + esc(r.target_code || '') + '</small></div></td>'
            + '<td class="bl-num">' + num(r.print_count || 0) + '</td>'
            + '<td><span class="bl-chip ' + chip(r.status) + '">' + esc(title(r.status || 'active')) + '</span></td>'
            + '<td><div class="bl-actions-cell"><button class="bl-icon-btn" type="button" title="Preview" data-view="' + esc(r.id) + '"><i data-lucide="eye"></i></button><button class="bl-icon-btn" type="button" title="Edit" data-edit="' + esc(r.id) + '"><i data-lucide="pencil"></i></button><button class="bl-icon-btn" type="button" title="Print" data-print="' + esc(r.id) + '"><i data-lucide="printer"></i></button><button class="bl-icon-btn" type="button" title="Archive" data-archive="' + esc(r.id) + '"><i data-lucide="archive"></i></button></div></td>'
            + '</tr>';
        }).join('');
        renderPreviewSelect();
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
      }

      function openDrawer(row) {
        if (!row) return;
        renderPreview(row);
        qs('[data-drawer-title]').textContent = row.barcode_value || 'Barcode label';
        qs('[data-drawer-subtitle]').textContent = title(row.tag_type) + ' · ' + (row.target_label || 'Target');
        qs('[data-drawer-body]').innerHTML = '<div class="bl-label-paper"><div class="bl-preview-inner"><div class="bl-barcode-lines"></div><div class="bl-preview-code">' + esc(row.barcode_value || '') + '</div><div class="bl-preview-title">' + esc(row.target_label || '') + '</div></div></div>'
          + '<div class="bl-kv-grid"><div class="bl-kv"><span>Type</span><strong>' + esc(title(row.tag_type)) + '</strong></div><div class="bl-kv"><span>Template</span><strong>' + esc(row.label_template || 'STD-ITEM-50x30') + '</strong></div><div class="bl-kv"><span>Target</span><strong>' + esc(row.target_label || '') + '</strong></div><div class="bl-kv"><span>Target Code</span><strong>' + esc(row.target_code || '') + '</strong></div><div class="bl-kv"><span>Print Count</span><strong>' + esc(row.print_count || 0) + '</strong></div><div class="bl-kv"><span>Branch Scope</span><strong>' + esc(row.branch_scope_label || 'Branch unavailable') + '</strong></div><div class="bl-kv"><span>Created</span><strong>' + esc(row.created_at || '') + '</strong></div><div class="bl-kv"><span>Updated</span><strong>' + esc(row.updated_at || '') + '</strong></div></div>';
        qs('[data-drawer-overlay]').classList.add('open');
      }

      function closeDrawer() { qs('[data-drawer-overlay]').classList.remove('open'); }

      function openModal(row) {
        fillFormDropdowns();
        qs('[data-modal-title]').textContent = row ? 'Edit Barcode Label' : 'Generate Label';
        qs('[data-form-id]').value = row ? row.id : '';
        qs('[data-form-type]').value = row ? row.tag_type : 'item';
        qs('[data-form-status]').value = row ? row.status : 'active';
        qs('[data-form-item]').value = row && row.item_id ? row.item_id : '';
        qs('[data-form-batch]').value = row && row.batch_id ? row.batch_id : '';
        qs('[data-form-serial]').value = row && row.serial_id ? row.serial_id : '';
        qs('[data-form-warehouse]').value = row && row.warehouse_id ? row.warehouse_id : '';
        qs('[data-form-location]').value = row && row.location_id ? row.location_id : '';
        qs('[data-form-template]').value = row ? (row.label_template || '') : 'STD-ITEM-50x30';
        qs('[data-form-value]').value = row ? (row.barcode_value || '') : '';
        updateRefFields();
        qs('[data-modal-overlay]').classList.add('open');
      }

      function closeModal() { qs('[data-modal-overlay]').classList.remove('open'); }

      function loadData() {
        return requestJson(withContext(listUrl, state.filters)).then(function(json) {
          var data = json.data || {};
          state.summary = data.summary || {};
          state.dropdowns = Object.assign(state.dropdowns, data.dropdowns || {});
          state.rows = Array.isArray(data.rows) ? data.rows : [];
          if (state.previewId && !findRow(state.previewId)) state.previewId = '';
          fillDropdowns();
          renderKpis();
          renderTable();
          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        }).catch(function(err) { console.error(err); toast(err.message || 'Unable to load barcode labels.', 'bad'); });
      }

      function saveLabel() {
        var payload = {
          id: qs('[data-form-id]').value || 0,
          tag_type: qs('[data-form-type]').value || 'item',
          status: qs('[data-form-status]').value || 'active',
          item_id: qs('[data-form-item]').value || 0,
          batch_id: qs('[data-form-batch]').value || 0,
          serial_id: qs('[data-form-serial]').value || 0,
          warehouse_id: qs('[data-form-warehouse]').value || 0,
          location_id: qs('[data-form-location]').value || 0,
          label_template: qs('[data-form-template]').value || '',
          barcode_value: qs('[data-form-value]').value || ''
        };
        return requestJson(withContext(saveUrl), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(payload) }).then(function(json) { toast(json.message || 'Barcode label saved.'); closeModal(); return loadData(); }).catch(function(err) { toast(err.message || 'Unable to save barcode label.', 'bad'); });
      }

      function setStatus(id, status) {
        return requestJson(withContext(toggleUrl), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ id: id, status: status }) }).then(function(json) { toast(json.message || 'Barcode status updated.'); return loadData(); }).catch(function(err) { toast(err.message || 'Unable to update barcode status.', 'bad'); });
      }

      function printLabel(id) {
        return requestJson(withContext(printUrl), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ id: id }) }).then(function(json) { toast(json.message || 'Print count updated.'); return loadData(); }).catch(function(err) { toast(err.message || 'Unable to update print count.', 'bad'); });
      }

      function exportCsv() {
        var lines = [['Barcode', 'Type', 'Target', 'Target Code', 'Template', 'Prints', 'Status', 'Branch Scope']];
        state.rows.forEach(function(r) { lines.push([r.barcode_value, r.tag_type, r.target_label, r.target_code, r.label_template, r.print_count, r.status, r.branch_scope_label]); });
        var csv = lines.map(function(row) { return row.map(function(c) { return '"' + String(c == null ? '' : c).replace(/"/g, '""') + '"'; }).join(','); }).join('\n');
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        a.download = 'inventory-barcode-labels.csv';
        a.click();
        URL.revokeObjectURL(a.href);
      }

      root.addEventListener('change', function(e) {
        var t = e.target;
        if (t.matches('[data-filter-branch]')) { state.filters.stock_branch_id = t.value || '0'; loadData(); return; }
        if (t.matches('[data-filter-type]')) { state.filters.type = t.value || 'all'; loadData(); return; }
        if (t.matches('[data-filter-item]')) { state.filters.item_id = t.value || '0'; loadData(); return; }
        if (t.matches('[data-form-type]')) { updateRefFields(); return; }
        if (t.matches('[data-preview-select]')) { renderPreview(findRow(t.value)); return; }
      });

      root.addEventListener('input', function(e) {
        var t = e.target;
        if (t.matches('[data-search]')) { clearTimeout(root._blSearchTimer); root._blSearchTimer = setTimeout(function() { state.filters.search = t.value || ''; loadData(); }, 250); }
      });

      root.addEventListener('click', function(e) {
        var b = e.target.closest('button');
        if (!b) return;
        if (b.matches('[data-refresh]')) { loadData(); return; }
        if (b.matches('[data-export]')) { exportCsv(); return; }
        if (b.matches('[data-open-modal]')) { openModal(null); return; }
        if (b.matches('[data-close-modal]')) { closeModal(); return; }
        if (b.matches('[data-save]')) { saveLabel(); return; }
        if (b.matches('[data-close-drawer]')) { closeDrawer(); return; }
        if (b.matches('[data-clear]')) { state.filters = { stock_branch_id: '0', type: 'all', item_id: '0', status: 'all', search: '' }; qs('[data-search]').value = ''; loadData(); return; }
        if (b.matches('[data-preview-print]')) { if (!state.previewId) { toast('Select a label to print.', 'warn'); return; } printLabel(state.previewId); return; }
        var id = b.getAttribute('data-view'); if (id) { openDrawer(findRow(id)); return; }
        id = b.getAttribute('data-edit'); if (id) { openModal(findRow(id)); return; }
        id = b.getAttribute('data-print'); if (id) { renderPreview(findRow(id)); printLabel(id); return; }
        id = b.getAttribute('data-archive'); if (id) { if (confirm('Archive this barcode label?')) setStatus(id, 'archived'); return; }
      });

      qs('[data-drawer-overlay]').addEventListener('click', function(e) { if (e.target === this) closeDrawer(); });
      qs('[data-modal-overlay]').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
      loadData();
    })();
  </script>
</section>

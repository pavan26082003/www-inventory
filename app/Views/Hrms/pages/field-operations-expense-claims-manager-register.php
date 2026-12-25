<?php
/**
 * Field Operations — manager Expense Claims (Codes & Labels visual language).
 */
$managerClaimsConfig = array(
    'endpoints' => $claimEndpoints,
    'csrf' => $claimConfig['csrf'],
    'mode' => 'manager',
);
$claimsCssPath = FCPATH . 'HRMS_Assets/css/field-operations-v1-claims-register.css';
$claimsJsPath = FCPATH . 'HRMS_Assets/js/field-operations-v1-claims-register.js';
?>
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-v1-claims-register.css')); ?>?v=<?= is_file($claimsCssPath) ? (int) filemtime($claimsCssPath) : 20261119; ?>">
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-claims-v2.css')); ?>?v=<?= is_file(FCPATH . 'HRMS_Assets/css/field-operations-claims-v2.css') ? (int) filemtime(FCPATH . 'HRMS_Assets/css/field-operations-claims-v2.css') : 20261214; ?>">
<section class="foec-page foec-icl" data-foecr-root data-foecr-mode="manager">
  <div class="foec-error" data-foecr-error role="alert" hidden>
    <i data-lucide="alert-circle"></i>
    <span data-foecr-error-message>Unable to load claims.</span>
    <button type="button" class="foec-icl-btn" data-foecr-retry>Retry</button>
  </div>

  <header class="foec-icl-hero">
    <div class="foec-icl-hero-copy">
      <span class="foec-icl-hero-icon"><i data-lucide="wallet-cards"></i></span>
      <div>
        <div class="foec-icl-kicker">Field Operations / Expense Claims</div>
        <div class="foec-icl-title-row">
          <h1>Expense Claims</h1>
          <span class="foec-icl-chip info"><i data-lucide="circle"></i> Manager review</span>
        </div>
        <p>Review submitted field expenses and receipts. Mark Done, Return, or Reject.</p>
      </div>
    </div>
    <div class="foec-icl-hero-actions">
      <button type="button" class="foec-icl-btn" data-foecr-refresh aria-label="Refresh claims"><i data-lucide="refresh-cw"></i><span class="foec-refresh-label">Refresh</span></button>
    </div>
  </header>

  <section class="foec-icl-metrics" data-foecr-kpis aria-label="Claim summary">
    <button type="button" class="foec-icl-metric" data-foecr-kpi="submitted">
      <span class="foec-icl-metric-icon amber"><i data-lucide="clock-3"></i></span>
      <div><span>Pending Review</span><strong data-foecr-kpi-val="submitted">—</strong><small>Awaiting action</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foecr-kpi="done">
      <span class="foec-icl-metric-icon green"><i data-lucide="check-circle"></i></span>
      <div><span>Done</span><strong data-foecr-kpi-val="done">—</strong><small>Review closed</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foecr-kpi="returned">
      <span class="foec-icl-metric-icon blue"><i data-lucide="rotate-ccw"></i></span>
      <div><span>Returned</span><strong data-foecr-kpi-val="returned">—</strong><small>Sent back</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foecr-kpi="">
      <span class="foec-icl-metric-icon purple"><i data-lucide="receipt"></i></span>
      <div><span>Total Claims</span><strong data-foecr-kpi-val="total">—</strong><small>All statuses</small></div>
    </button>
  </section>


  <nav class="foec-icl-tabs" data-foecr-tabs role="tablist" aria-label="Claims status">
    <button type="button" data-foecr-tab="" data-foecr-tab-label="All" role="tab">All</button>
    <button type="button" class="active" data-foecr-tab="submitted" data-foecr-tab-label="Pending" role="tab">Pending</button>
    <button type="button" data-foecr-tab="done" data-foecr-tab-label="Done" role="tab">Done</button>
    <button type="button" data-foecr-tab="returned" data-foecr-tab-label="Returned" role="tab">Returned</button>
    <button type="button" data-foecr-tab="rejected" data-foecr-tab-label="Rejected" role="tab">Rejected</button>
  </nav>

  <section class="foec-log-workspace" data-foecr-workspace>
    <article class="foec-log-panel foec-inbox-panel">
      <header class="foec-log-head">
        <div>
          <h3><i data-lucide="inbox"></i> <span data-foecr-list-title>Pending</span></h3>
          <p>Claims inbox — select a claim to review expenses and receipts.</p>
        </div>
        <span class="foec-icl-count"><span data-foecr-total>0</span> shown</span>
      </header>
      <div class="foec-icl-toolbar manager">
    <label class="foec-icl-search"><i data-lucide="search"></i><input type="search" placeholder="Claim, employee…" aria-label="Search claims" data-foecr-search autocomplete="off"></label>
    <button type="button" class="foec-icl-btn foec-mobile-control" data-foecr-search-submit aria-label="Search claims"><i data-lucide="search"></i></button>
    <button type="button" class="foec-icl-btn foec-mobile-control" data-foecr-toggle-filters aria-expanded="false" aria-controls="foec-manager-filters"><i data-lucide="sliders-horizontal"></i> Filters</button>
    <div class="foec-manager-filters" id="foec-manager-filters">
    <select data-foecr-status aria-label="Status">
      <option value="">All</option>
      <option value="submitted" selected>Pending review</option>
      <option value="done">Done</option>
      <option value="returned">Returned</option>
      <option value="rejected">Rejected</option>
      <option value="draft">Draft</option>
    </select>
    <select data-foecr-employee aria-label="Employee"><option value="">All employees</option></select>
    <input type="date" data-foecr-from-date aria-label="From date">
    <input type="date" data-foecr-to-date aria-label="To date">
    <select data-foecr-category aria-label="Category">
      <option value="">All categories</option>
      <option value="travel">Travel</option>
      <option value="fuel">Fuel</option>
      <option value="food">Food / Meals</option>
      <option value="accommodation">Accommodation</option>
      <option value="parking_toll">Parking / Toll</option>
      <option value="client_expense">Client Expense</option>
      <option value="other">Other</option>
    </select>
    <div class="foec-icl-toolbar-actions">
      <button type="button" class="foec-icl-btn" data-foecr-clear><i data-lucide="x"></i> Clear</button>
      <button type="button" class="foec-icl-btn primary" data-foecr-apply><i data-lucide="filter"></i> Apply</button>
    </div>
    </div>
  </div>
      <div class="foec-log-body">
        <div class="foec-list" data-foecr-list>
          <div class="foec-loading">Loading authorized expense claims…</div>
        </div>
      </div>
    </article>
    <aside class="foec-log-panel foec-detail-panel">
      <header class="foec-log-head">
        <div>
          <button type="button" class="foec-icl-btn foec-mobile-control foec-back-claims" data-foecr-back><i data-lucide="arrow-left"></i> Back to claims</button>
          <h3 tabindex="-1" data-foecr-detail-heading><i data-lucide="file-search"></i> Claim detail</h3>
          <p data-foecr-detail-note>Select a claim to review</p>
        </div>
      </header>
      <div class="foec-log-body" data-foecr-detail>
        <div class="foec-empty">
          <i data-lucide="mouse-pointer-click"></i>
          <strong>No claim selected</strong>
          Choose a claim from the list to review expenses and receipts.
        </div>
      </div>
    </aside>
  </section>

  <dialog class="foec-receipt-dialog" data-foecr-receipt-dialog aria-labelledby="foec-receipt-title">
    <header><h3 id="foec-receipt-title">Receipt preview</h3><button type="button" class="foec-icl-btn" data-foecr-close-receipt aria-label="Close receipt preview">Close</button></header>
    <div class="foec-receipt-body"><img data-foecr-receipt-image alt="Expense receipt"><p data-foecr-receipt-error hidden>Preview unavailable. Use Open original to view the file.</p></div>
    <footer><a class="foec-icl-btn" data-foecr-receipt-original target="_blank" rel="noopener noreferrer">Open original</a></footer>
  </dialog>
  <div class="foec-toast" data-foecr-toast role="status" aria-live="polite" hidden></div>
  <script type="application/json" data-foecr-config><?= json_encode($managerClaimsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
</section>
<script src="<?= esc(base_url('HRMS_Assets/js/field-operations-v1-claims-register.js')); ?>?v=<?= is_file($claimsJsPath) ? (int) filemtime($claimsJsPath) : 20261119; ?>"></script>

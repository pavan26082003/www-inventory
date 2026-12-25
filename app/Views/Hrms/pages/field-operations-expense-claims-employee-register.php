<?php
/**
 * Field Operations — employee My Claims (Codes & Labels visual language).
 */
$employeeClaimsConfig = array(
    'endpoints' => $claimEndpoints,
    'csrf' => $claimConfig['csrf'],
    'mode' => 'employee',
    'today' => $claimConfig['today'],
);
$claimsCssPath = FCPATH . 'HRMS_Assets/css/field-operations-v1-claims-register.css';
$claimsJsPath = FCPATH . 'HRMS_Assets/js/field-operations-v1-claims-employee.js';
?>
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-v1-claims-register.css')); ?>?v=<?= is_file($claimsCssPath) ? (int) filemtime($claimsCssPath) : 20261119; ?>">
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-employee-mobile.css')); ?>?v=20261203webview1">
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-claims-v2.css')); ?>?v=<?= is_file(FCPATH . 'HRMS_Assets/css/field-operations-claims-v2.css') ? (int) filemtime(FCPATH . 'HRMS_Assets/css/field-operations-claims-v2.css') : 20261214; ?>">
<section class="foec-page foec-icl" data-foece-root data-foece-mode="employee">
  <div class="foec-error" data-foece-error role="alert" hidden>
    <i data-lucide="alert-circle"></i>
    <span data-foece-error-message>Unable to load claims.</span>
    <button type="button" class="foec-icl-btn" data-foece-retry>Retry</button>
  </div>

  <header class="foec-icl-hero">
    <div class="foec-icl-hero-copy">
      <span class="foec-icl-hero-icon"><i data-lucide="receipt"></i></span>
      <div>
        <div class="foec-icl-kicker">Field Operations / My Claims</div>
        <div class="foec-icl-title-row">
          <h1>My Claims</h1>
          <span class="foec-icl-chip amber"><i data-lucide="circle"></i> Employee</span>
        </div>
        <p>Add expenses, attach bills, and track manager review status.</p>
      </div>
    </div>
    <div class="foec-icl-hero-actions">
      <button type="button" class="foec-icl-btn" data-foece-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button type="button" class="foec-icl-btn primary" data-foece-new><i data-lucide="plus"></i> Add Expense</button>
    </div>
  </header>

  <section class="foec-icl-metrics" data-foece-kpis aria-label="My claims summary">
    <button type="button" class="foec-icl-metric" data-foece-kpi="draft">
      <span class="foec-icl-metric-icon blue"><i data-lucide="file-edit"></i></span>
      <div><span>Draft</span><strong data-foece-kpi-val="draft">—</strong><small>Not yet submitted</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foece-kpi="submitted">
      <span class="foec-icl-metric-icon amber"><i data-lucide="send"></i></span>
      <div><span>Submitted</span><strong data-foece-kpi-val="submitted">—</strong><small>With manager</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foece-kpi="returned">
      <span class="foec-icl-metric-icon purple"><i data-lucide="rotate-ccw"></i></span>
      <div><span>Returned</span><strong data-foece-kpi-val="returned">—</strong><small>Needs correction</small></div>
    </button>
    <button type="button" class="foec-icl-metric" data-foece-kpi="done">
      <span class="foec-icl-metric-icon green"><i data-lucide="check-circle"></i></span>
      <div><span>Done</span><strong data-foece-kpi-val="done">—</strong><small>Review closed</small></div>
    </button>
  </section>


  <nav class="foec-icl-tabs" data-foece-tabs role="tablist" aria-label="My claims status">
    <button type="button" class="active" data-foece-tab="" data-foece-tab-label="All" role="tab">All</button>
    <button type="button" data-foece-tab="draft" data-foece-tab-label="Draft" role="tab">Draft</button>
    <button type="button" data-foece-tab="submitted" data-foece-tab-label="Submitted" role="tab">Submitted</button>
    <button type="button" data-foece-tab="returned" data-foece-tab-label="Returned" role="tab">Returned</button>
    <button type="button" data-foece-tab="done" data-foece-tab-label="Done" role="tab">Done</button>
    <button type="button" data-foece-tab="rejected" data-foece-tab-label="Rejected" role="tab">Rejected</button>
  </nav>

  <section class="foec-log-workspace" data-foece-workspace>
    <article class="foec-log-panel foece-inbox">
      <header class="foec-log-head">
        <div>
          <h3><i data-lucide="list"></i> <span data-foece-list-title>All</span></h3>
          <p>Your expense claims — open one to view details or submit.</p>
        </div>
        <span class="foec-icl-count"><span data-foece-total>0</span> shown</span>
      </header>
      <div class="foec-icl-toolbar employee">
    <label class="foec-icl-search"><i data-lucide="search"></i><input type="search" placeholder="Claim ID or purpose…" data-foece-search autocomplete="off"></label>
    <button type="button" class="foec-icl-btn foece-mobile-control" data-foece-search-submit aria-label="Search claims"><i data-lucide="search"></i></button>
    <button type="button" class="foec-icl-btn foece-mobile-control" data-foece-toggle-filters aria-expanded="false"><i data-lucide="sliders-horizontal"></i> Filters</button>
    <div class="foece-filters">
    <select data-foece-status aria-label="Status">
      <option value="">All</option>
      <option value="draft">Draft</option>
      <option value="submitted">Submitted</option>
      <option value="returned">Returned</option>
      <option value="done">Done</option>
      <option value="rejected">Rejected</option>
    </select>
    <input type="date" data-foece-from-date aria-label="From date">
    <input type="date" data-foece-to-date aria-label="To date">
    <select data-foece-category aria-label="Category">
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
      <button type="button" class="foec-icl-btn" data-foece-clear><i data-lucide="x"></i> Clear</button>
      <button type="button" class="foec-icl-btn primary" data-foece-apply><i data-lucide="filter"></i> Apply</button>
    </div>
    </div>
  </div>
      <div class="foec-log-body">
        <div class="foec-list" data-foece-list>
          <div class="foec-loading">Loading your expense claims…</div>
        </div>
      </div>
    </article>
    <aside class="foec-log-panel foece-detail-panel">
      <header class="foec-log-head">
        <div>
          <button type="button" class="foec-icl-btn foece-mobile-control" data-foece-back><i data-lucide="arrow-left"></i> Back to claims</button>
          <h3><i data-lucide="file-search"></i> Claim detail</h3>
          <p data-foece-detail-note>Select a claim to view</p>
        </div>
      </header>
      <div class="foec-log-body" data-foece-detail>
        <div class="foec-empty">
          <i data-lucide="mouse-pointer-click"></i>
          <strong>No claim selected</strong>
          Choose a claim from the list, or add a new expense.
        </div>
      </div>
    </aside>
  </section>

  <div class="foec-modal" data-foece-modal="quick" aria-hidden="true">
    <div class="foec-dialog" role="dialog" aria-modal="true" aria-labelledby="foece-quick-title">
      <div class="foec-dialog-head">
        <div>
          <div class="foec-icl-kicker">New Expense</div>
          <h3 id="foece-quick-title">Add expense &amp; receipt</h3>
          <p>One form. Submit directly to your manager.</p>
        </div>
        <button type="button" class="foec-icl-btn" data-foece-close aria-label="Close"><i data-lucide="x"></i></button>
      </div>
      <form data-foece-quick-form enctype="multipart/form-data">
        <div class="foec-dialog-body">
          <div class="foec-form">
            <label class="foec-field"><span>Expense date *</span><input type="date" name="expense_date" value="<?= esc($claimConfig['today']); ?>" required></label>
            <label class="foec-field"><span>Category *</span>
              <select name="category" required>
                <option value="travel">Travel / Transport</option>
                <option value="fuel">Fuel</option>
                <option value="food">Food / Meals</option>
                <option value="accommodation">Accommodation</option>
                <option value="parking_toll">Parking / Toll</option>
                <option value="client_expense">Client Expense</option>
                <option value="other">Other</option>
              </select>
            </label>
            <label class="foec-field"><span>Amount (₹) *</span><input name="amount" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" required></label>
            <label class="foec-field"><span>Related field work</span><select name="assignment_id" data-foece-quick-assignment><option value="">Not linked</option></select></label>
            <label class="foec-field full"><span>Expense details *</span><textarea name="description" maxlength="500" placeholder="Example: Auto fare to customer site" required></textarea></label>
            <label class="foec-field full"><span>Bills or receipts *</span>
              <input type="file" name="proofs[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required>
              <div class="foec-file-preview">Up to five JPG, PNG, WEBP or PDF files, 10 MB each.</div>
              <div class="foec-file-preview" data-foece-quick-files>No receipt selected</div>
            </label>
          </div>
        </div>
        <div class="foec-quick-message" data-foece-quick-message role="status" aria-live="polite"></div>
        <div class="foec-dialog-foot">
          <button type="button" class="foec-icl-btn" data-foece-close>Cancel</button>
          <button class="foec-icl-btn primary" type="submit" data-foece-quick-submit><i data-lucide="send"></i> Submit to Manager</button>
        </div>
      </form>
    </div>
  </div>

  <div class="foec-modal" data-foece-modal="expense" aria-hidden="true">
    <div class="foec-dialog" role="dialog" aria-modal="true" aria-label="Add expense">
      <div class="foec-dialog-head">
        <div>
          <div class="foec-icl-kicker">Draft / Returned</div>
          <h3>Add expense &amp; proof</h3>
          <p>Attach a receipt for each expense before submitting.</p>
        </div>
        <button type="button" class="foec-icl-btn" data-foece-close aria-label="Close"><i data-lucide="x"></i></button>
      </div>
      <form data-foece-expense-form enctype="multipart/form-data">
        <input type="hidden" name="claim_id" data-foece-expense-claim>
        <div class="foec-dialog-body">
          <div class="foec-form">
            <label class="foec-field"><span>Expense date *</span><input type="date" name="expense_date" value="<?= esc($claimConfig['today']); ?>" required></label>
            <label class="foec-field"><span>Category *</span>
              <select name="category" required>
                <option value="travel">Travel</option>
                <option value="fuel">Fuel</option>
                <option value="food">Food / Meals</option>
                <option value="accommodation">Accommodation</option>
                <option value="parking_toll">Parking / Toll</option>
                <option value="client_expense">Client Expense</option>
                <option value="other">Other</option>
              </select>
            </label>
            <label class="foec-field"><span>Amount (INR) *</span><input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" required></label>
            <label class="foec-field"><span>Related field work</span><select name="assignment_id" data-foece-assignment><option value="">Not linked</option></select></label>
            <label class="foec-field full"><span>Description</span><input name="description" maxlength="500" placeholder="What was this expense for?"></label>
            <label class="foec-field full"><span>Bill / receipt / proof *</span><input type="file" name="proofs[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required></label>
          </div>
        </div>
        <div class="foec-quick-message" data-foece-expense-message role="alert" aria-live="assertive"></div>
        <div class="foec-dialog-foot">
          <button type="button" class="foec-icl-btn" data-foece-close>Cancel</button>
          <button class="foec-icl-btn primary" type="submit" data-foece-expense-submit><i data-lucide="plus"></i> Add Expense</button>
        </div>
      </form>
    </div>
  </div>

  <div class="foec-toast" data-foece-toast role="status" aria-live="polite" hidden></div>
  <script type="application/json" data-foece-config><?= json_encode($employeeClaimsConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
</section>
<script src="<?= esc(base_url('HRMS_Assets/js/field-operations-v1-claims-employee.js')); ?>?v=<?= is_file($claimsJsPath) ? (int) filemtime($claimsJsPath) : 20261119; ?>"></script>

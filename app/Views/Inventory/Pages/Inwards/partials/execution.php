<div class="inwv2-receipt">
  <header class="inwv2-receipt-hero">
    <div class="inwv2-receipt-top">
      <div class="inwv2-receipt-identity">
        <span class="inwv2-receipt-icon"><i data-lucide="package-plus"></i></span>
        <div class="inwv2-receipt-copy">
          <span class="inwv2-kicker">Inventory / Inwards</span>
          <div class="inwv2-receipt-title">
            <h2 id="inwv2DocTitle">Receipt</h2>
            <span class="inwv2-pill" id="inwv2DocStatus">Draft</span>
          </div>
          <p id="inwv2DocRef">—</p>
        </div>
      </div>
      <div class="inwv2-receipt-actions">
        <button type="button" class="inwv2-btn" data-action="back"><i data-lucide="arrow-left"></i> All Inwards</button>
        <button type="button" class="inwv2-btn primary" id="inwv2Claim" data-action="claim" hidden><i data-lucide="play"></i> Claim &amp; Start Receiving</button>
        <button type="button" class="inwv2-btn primary" id="inwv2Submit" data-action="submit" hidden><i data-lucide="send"></i> Submit for Manager Review</button>
      </div>
    </div>
    <div class="inwv2-stage" id="inwv2Stage" aria-label="Receiving stage">
      <span data-step="prepare"><b>1</b><em>Prepare</em><small>Expected receipt</small></span>
      <span data-step="receive"><b>2</b><em>Receive &amp; Verify</em><small>Quantities and damage</small></span>
      <span data-step="review"><b>3</b><em>Manager Review</em><small>Approve and post stock</small></span>
    </div>
  </header>

  <div class="inwv2-receipt-kpis" aria-label="Receipt quantities">
    <article class="inwv2-receipt-kpi">
      <span class="inwv2-receipt-kpi-icon"><i data-lucide="package"></i></span>
      <div><span>Expected Quantity</span><strong id="inwv2KpiExpected">—</strong><small id="inwv2KpiExpectedHint">On this receipt</small></div>
    </article>
    <article class="inwv2-receipt-kpi green">
      <span class="inwv2-receipt-kpi-icon"><i data-lucide="package-check"></i></span>
      <div><span>Accepted Quantity</span><strong id="inwv2KpiAccepted">—</strong><small id="inwv2KpiAcceptedHint">Saved, not posted yet</small></div>
    </article>
    <article class="inwv2-receipt-kpi orange">
      <span class="inwv2-receipt-kpi-icon"><i data-lucide="shield-alert"></i></span>
      <div><span>Rejected Quantity</span><strong id="inwv2KpiRejected">—</strong><small id="inwv2KpiRejectedHint">Outside available stock</small></div>
    </article>
    <article class="inwv2-receipt-kpi purple">
      <span class="inwv2-receipt-kpi-icon"><i data-lucide="boxes"></i></span>
      <div><span>Receipt Lines</span><strong id="inwv2KpiItems">—</strong><small id="inwv2KpiItemsHint">Items to receive</small></div>
    </article>
  </div>

  <nav class="inwv2-receipt-tabs" aria-label="Receipt workspace">
    <button type="button" class="inwv2-receipt-tab is-active" data-detail-tab="overview" role="tab" aria-selected="true">
      <span class="inwv2-receipt-tab-icon"><i data-lucide="file-text"></i></span>
      <span class="inwv2-receipt-tab-copy"><strong>Overview</strong><small>Receipt profile</small></span>
    </button>
    <button type="button" class="inwv2-receipt-tab" data-detail-tab="receive" role="tab" aria-selected="false">
      <span class="inwv2-receipt-tab-icon"><i data-lucide="scan-barcode"></i></span>
      <span class="inwv2-receipt-tab-copy"><strong>Receive</strong><small>Scan and save</small></span>
    </button>
    <?php if (!empty($inwards_manager)): ?>
    <button type="button" class="inwv2-receipt-tab" data-detail-tab="review" role="tab" aria-selected="false">
      <span class="inwv2-receipt-tab-icon"><i data-lucide="shield-check"></i></span>
      <span class="inwv2-receipt-tab-copy"><strong>Review</strong><small>Approve and post</small></span>
    </button>
    <?php endif; ?>
    <button type="button" class="inwv2-receipt-tab" data-detail-tab="activity" role="tab" aria-selected="false">
      <span class="inwv2-receipt-tab-icon"><i data-lucide="history"></i></span>
      <span class="inwv2-receipt-tab-copy"><strong>Activity</strong><small>History</small></span>
    </button>
  </nav>

  <div class="inwv2-receipt-panel" data-detail-panel="overview">
    <div class="inwv2-panel-head">
      <div>
        <h3>Receipt Overview</h3>
        <div id="inwv2TaskBanner" class="inwv2-task-banner" aria-live="polite"></div>
      </div>
    </div>
    <section class="inwv2-detail-section">
      <div class="inwv2-detail-section-head">
        <span class="inwv2-detail-section-icon"><i data-lucide="file-text"></i></span>
        <div><h4>Expected Receipt</h4><p>Reference, warehouse and assignment</p></div>
      </div>
      <div class="inwv2-fact-grid" id="inwv2DocFacts"></div>
    </section>
  </div>

  <div class="inwv2-receipt-panel" data-detail-panel="receive" hidden>
    <div class="inwv2-panel-head">
      <div>
        <h3>Receive &amp; Verify Goods</h3>
        <p>Save accepted and rejected quantities first. Damage details appear only after a rejected quantity is saved, and rejected goods never enter available stock.</p>
      </div>
    </div>
    <div class="inwv2-panel-body">
      <div id="inwv2ReceiptLines" class="inwv2-receive-lines"></div>
    </div>
  </div>

  <?php if (!empty($inwards_manager)): ?>
  <div class="inwv2-receipt-panel" data-detail-panel="review" hidden>
    <div class="inwv2-panel-head">
      <div>
        <h3>Manager Review &amp; Stock Posting</h3>
        <p id="inwv2DocPostedInfo">Manager confirmation is required before posting stock.</p>
      </div>
      <button type="button" class="inwv2-btn success" id="inwv2Confirm" data-action="confirm"><i data-lucide="check-check"></i> Confirm Receipt &amp; Post Stock</button>
    </div>
    <div class="inwv2-panel-body">
      <div class="inwv2-card" id="inwv2ManagerControls" hidden>
        <div class="inwv2-detail-section-head">
          <span class="inwv2-detail-section-icon orange"><i data-lucide="user-cog"></i></span>
          <div><h4>Manager Controls</h4><p>Assign a receiving task or cancel a draft</p></div>
        </div>
        <div class="inwv2-manager-actions">
          <select id="inwv2Assignee" class="inwv2-select"><option value="">Select employee</option></select>
          <button type="button" class="inwv2-btn" data-action="assign">Assign Employee</button>
          <button type="button" class="inwv2-btn" id="inwv2Release" data-action="release"><i data-lucide="unlock"></i> Release to Queue</button>
          <button type="button" class="inwv2-btn danger-outline" data-action="cancel">Cancel Receipt</button>
        </div>
        <div class="inwv2-review-panel" id="inwv2ReviewPanel" hidden>
          <label for="inwv2ReviewNote">Manager note (required when returning for correction)</label>
          <textarea id="inwv2ReviewNote" rows="2" maxlength="500" placeholder="Reason, discrepancy, or instructions for the operator..."></textarea>
          <div class="inwv2-review-buttons">
            <button type="button" class="inwv2-btn" data-action="return-review"><i data-lucide="undo-2"></i> Return for Correction</button>
            <button type="button" class="inwv2-btn success" data-action="approve-review"><i data-lucide="check"></i> Approve Receiving</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="inwv2-receipt-panel" data-detail-panel="activity" hidden>
    <div class="inwv2-panel-head">
      <div>
        <h3>Activity</h3>
        <p>Receiving task events and confirmed stock vouchers for this receipt.</p>
      </div>
    </div>
    <div class="inwv2-panel-body inwv2-activity-stack">
      <section class="inwv2-detail-section">
        <div class="inwv2-detail-section-head">
          <span class="inwv2-detail-section-icon"><i data-lucide="list-checks"></i></span>
          <div><h4>Receiving Task History</h4><p>Claim, submit, review and correction events</p></div>
        </div>
        <div id="inwv2TaskHistory" class="inwv2-history-body" aria-live="polite"></div>
      </section>
      <section class="inwv2-detail-section">
        <div class="inwv2-detail-section-head">
          <span class="inwv2-detail-section-icon green"><i data-lucide="receipt"></i></span>
          <div><h4>Stock Postings</h4><p>Accepted quantity vouchers only</p></div>
        </div>
        <div id="inwv2PostingHistory" class="inwv2-history-body" aria-live="polite"></div>
      </section>
    </div>
  </div>
</div>

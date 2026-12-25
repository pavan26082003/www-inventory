<div class="outv2-receipt">
  <header class="outv2-receipt-hero">
    <div class="outv2-receipt-top">
      <div class="outv2-receipt-identity">
        <span class="outv2-receipt-icon"><i data-lucide="package-minus"></i></span>
        <div class="outv2-receipt-copy">
          <span class="outv2-kicker">Inventory / Outwards</span>
          <div class="outv2-receipt-title">
            <h2 id="outv2DocTitle">Outward</h2>
            <span class="outv2-pill" id="outv2DocStatus">Draft</span>
          </div>
          <p id="outv2DocRef">—</p>
        </div>
      </div>
      <div class="outv2-receipt-actions">
        <button type="button" class="outv2-btn" data-action="back"><i data-lucide="arrow-left"></i> All Outwards</button>
        <button type="button" class="outv2-btn primary" id="outv2Claim" data-action="claim" hidden><i data-lucide="play"></i> Claim &amp; Start Picking</button>
        <button type="button" class="outv2-btn primary" id="outv2Submit" data-action="submit" hidden><i data-lucide="send"></i> Submit for Manager Review</button>
      </div>
    </div>
    <div class="outv2-stage" id="outv2Stage" aria-label="Issue stage">
      <span data-step="prepare"><b>1</b><em>Prepare</em><small>Claim the task</small></span>
      <span data-step="pick"><b>2</b><em>Pick Goods</em><small>Reserve quantities</small></span>
      <span data-step="review"><b>3</b><em>Manager Review</em><small>Approve the pick</small></span>
      <span data-step="issue"><b>4</b><em>Confirm Issue</em><small>Hand over and post</small></span>
    </div>
  </header>

  <div class="outv2-receipt-kpis" aria-label="Issue quantities">
    <article class="outv2-receipt-kpi">
      <span class="outv2-receipt-kpi-icon"><i data-lucide="package"></i></span>
      <div><span>Planned Quantity</span><strong id="outv2KpiPlanned">—</strong><small id="outv2KpiPlannedHint">Approved to issue</small></div>
    </article>
    <article class="outv2-receipt-kpi green">
      <span class="outv2-receipt-kpi-icon"><i data-lucide="package-search"></i></span>
      <div><span>Picked Quantity</span><strong id="outv2KpiPicked">—</strong><small id="outv2KpiPickedHint">Reserved, not deducted</small></div>
    </article>
    <article class="outv2-receipt-kpi orange">
      <span class="outv2-receipt-kpi-icon"><i data-lucide="package-minus"></i></span>
      <div><span>Remaining</span><strong id="outv2KpiRemain">—</strong><small id="outv2KpiRemainHint">Still to pick</small></div>
    </article>
    <article class="outv2-receipt-kpi purple">
      <span class="outv2-receipt-kpi-icon"><i data-lucide="boxes"></i></span>
      <div><span>Issue Lines</span><strong id="outv2KpiLines">—</strong><small id="outv2KpiLinesHint">Items on this outward</small></div>
    </article>
  </div>

  <nav class="outv2-receipt-tabs" aria-label="Outward workspace">
    <button type="button" class="outv2-receipt-tab is-active" data-detail-tab="overview" role="tab" aria-selected="true">
      <span class="outv2-receipt-tab-icon"><i data-lucide="file-text"></i></span>
      <span class="outv2-receipt-tab-copy"><strong>Overview</strong><small>Issue profile</small></span>
    </button>
    <button type="button" class="outv2-receipt-tab" data-detail-tab="pick" role="tab" aria-selected="false">
      <span class="outv2-receipt-tab-icon"><i data-lucide="scan-barcode"></i></span>
      <span class="outv2-receipt-tab-copy"><strong>Pick</strong><small>Locations and qty</small></span>
    </button>
    <?php if (!empty($manager)): ?>
    <button type="button" class="outv2-receipt-tab" data-detail-tab="review" role="tab" aria-selected="false">
      <span class="outv2-receipt-tab-icon"><i data-lucide="shield-check"></i></span>
      <span class="outv2-receipt-tab-copy"><strong>Review</strong><small>Approve and issue</small></span>
    </button>
    <?php endif; ?>
    <button type="button" class="outv2-receipt-tab" data-detail-tab="activity" role="tab" aria-selected="false">
      <span class="outv2-receipt-tab-icon"><i data-lucide="history"></i></span>
      <span class="outv2-receipt-tab-copy"><strong>Activity</strong><small>History</small></span>
    </button>
  </nav>

  <div class="outv2-receipt-panel" data-detail-panel="overview">
    <div class="outv2-panel-head">
      <div>
        <h3>Issue Overview</h3>
        <div id="outv2TaskStatus" class="outv2-task-banner" aria-live="polite"></div>
      </div>
    </div>
    <section class="outv2-detail-section">
      <div class="outv2-detail-section-head">
        <span class="outv2-detail-section-icon"><i data-lucide="file-text"></i></span>
        <div><h4>Source Information</h4><p>Request, warehouse and assignment</p></div>
      </div>
      <div class="outv2-fact-grid" id="outv2SourceDetails"></div>
    </section>
  </div>

  <div class="outv2-receipt-panel" data-detail-panel="pick" hidden>
    <div class="outv2-panel-head">
      <div>
        <h3>Pick Goods</h3>
        <p>Choose a stock-holding location and save the quantity. Picking reserves stock and does not deduct it.</p>
      </div>
    </div>
    <div class="outv2-panel-body">
      <div id="outv2PickLines" class="outv2-pick-lines"></div>
      <label id="outv2PickNoteWrap" class="outv2-review-label" hidden>Picking notes (optional)
        <textarea id="outv2PickNote" rows="2" maxlength="500" placeholder="Shortage, substitution or operator notes"></textarea>
      </label>
    </div>
  </div>

  <?php if (!empty($manager)): ?>
  <div class="outv2-receipt-panel" data-detail-panel="review" hidden>
    <div class="outv2-panel-head">
      <div>
        <h3>Manager Review &amp; Issue</h3>
        <p id="outv2PostedInfo">Manager approval is required before stock is deducted.</p>
      </div>
    </div>
    <div class="outv2-panel-body">
      <div class="outv2-card" id="outv2ManagerActions" hidden>
        <div class="outv2-detail-section-head">
          <span class="outv2-detail-section-icon orange"><i data-lucide="user-cog"></i></span>
          <div><h4>Manager Controls</h4><p>Assign the pick or cancel an unposted outward</p></div>
        </div>
        <div class="outv2-manager-actions">
          <select id="outv2Assignee" class="outv2-select"><option value="">Select employee</option></select>
          <button class="outv2-btn" data-action="assign" type="button" id="outv2Assign">Assign Employee</button>
          <button class="outv2-btn" data-action="release" type="button" id="outv2ReleaseManager" hidden>Release to Queue</button>
          <button class="outv2-btn danger-outline" data-action="cancel" type="button">Cancel Outward</button>
        </div>
        <div id="outv2ReviewControls" class="outv2-review-panel" hidden>
          <label class="outv2-review-label" for="outv2ReviewReleaseType">Release type (required for approval)</label>
          <select id="outv2ReviewReleaseType" class="outv2-select"><option value="">Select release type</option><option value="internal">Internal issue — goods stay within premises</option><option value="external">External movement — Challan &amp; Gate Pass required</option></select>
          <label class="outv2-review-label" for="outv2ReviewNote">Review note (required when returning for correction)</label>
          <textarea id="outv2ReviewNote" rows="2" maxlength="500" placeholder="Reason, shortage, or instructions for the operator"></textarea>
          <p id="outv2PartialHint" class="outv2-review-label" hidden>This pick is short of the planned quantity. Partial approval needs the checkbox and a reason.</p>
          <label class="outv2-check"><input id="outv2AllowPartial" type="checkbox"> Approve a partial pick</label>
          <div class="outv2-review-buttons">
            <button class="outv2-btn danger-outline" type="button" data-action="review-return"><i data-lucide="undo-2"></i> Return for Correction</button>
            <button class="outv2-btn success" type="button" data-action="review-approve"><i data-lucide="check"></i> Approve Picking</button>
          </div>
        </div>
      </div>
      <form id="outv2HandoverForm" class="outv2-handover">
        <div class="outv2-detail-section-head">
          <span class="outv2-detail-section-icon green"><i data-lucide="handshake"></i></span>
          <div><h4>Release Goods</h4><p id="outv2ReleaseTypeInfo">Manager approval determines the release path.</p></div>
        </div>
        <div id="outv2Classify" class="outv2-fields" hidden>
          <label>Release type <select id="outv2ClassifyReleaseType" class="outv2-select"><option value="">Select release type</option><option value="internal">Internal issue — goods stay within premises</option><option value="external">External movement — Challan &amp; Gate Pass required</option></select></label>
          <button type="button" class="outv2-btn primary" data-action="classify-release">Save Release Type</button>
        </div>
        <div class="outv2-fields" id="outv2InternalFields" hidden>
          <label>Receiver <input id="outv2Receiver" name="receiver_name" maxlength="160" required placeholder="Person receiving goods"></label>
          <label>Destination <input id="outv2Destination" name="destination" maxlength="200" required placeholder="Department / destination"></label>
          <label class="outv2-span-two">Remarks (optional) <textarea id="outv2Remarks" name="remarks" maxlength="3000" rows="2" placeholder="Notes about the handover"></textarea></label>
        </div>
        <div class="outv2-detail-actions">
          <button type="button" id="outv2RetrySync" data-action="retry-sync" class="outv2-btn" hidden><i data-lucide="refresh-ccw"></i> Retry Request Sync</button>
          <button type="button" id="outv2OpenLogistics" class="outv2-btn" hidden>Hand over in Logistics</button>
          <button type="submit" id="outv2Confirm" class="outv2-btn success"><i data-lucide="check-check"></i> Confirm Approved Issue</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="outv2-receipt-panel" data-detail-panel="activity" hidden>
    <div class="outv2-panel-head">
      <div>
        <h3>Activity</h3>
        <p>Claim, pick, review and stock-issue events for this outward.</p>
      </div>
    </div>
    <div class="outv2-panel-body">
      <section class="outv2-detail-section">
        <div class="outv2-detail-section-head">
          <span class="outv2-detail-section-icon"><i data-lucide="list-checks"></i></span>
          <div><h4>Task History</h4><p>Assignment, submission, review and issue</p></div>
        </div>
        <div id="outv2TaskHistory" class="outv2-history-body" aria-live="polite"></div>
      </section>
    </div>
  </div>
</div>

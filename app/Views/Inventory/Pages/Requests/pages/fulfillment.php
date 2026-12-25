<?php /** Requests V2 / Fulfillment Queue. View is isolated; API behavior comes from the shared Requests controller. */ ?>
<section class="src-card src-request-queue src-queue-fulfillment" data-request-queue="fulfillment">
  <div class="src-queue-intro">
    <div>
      <span class="src-section-kicker">REQUESTS / FULFILLMENT QUEUE</span>
      <h2>Fulfillment Queue</h2>
      <p>Manage approved demand, shortages and physical issue handoffs.</p>
    </div>
    <div class="src-queue-intro-right"><span class="src-queue-count" data-list-count>0 requests</span></div>
  </div>
  <div class="src-toolbar src-operations-toolbar">
    <label class="src-filter-search"><i data-lucide="search" aria-hidden="true"></i><input class="src-input" type="search" data-request-search placeholder="Search approved demand" aria-label="Search requests"></label>
    <select class="src-select" data-request-status aria-label="Filter request status">
      <option value="">All statuses</option>
      <option value="submitted">Submitted</option><option value="under_review">Under review</option><option value="pending_approval">Pending approval</option>
      <option value="approved">Approved</option><option value="in_progress">In progress</option><option value="partially_fulfilled">Partially fulfilled</option>
      <option value="shortage">Shortage</option><option value="completed">Completed</option>
    </select>
    <button class="src-btn" type="button" data-reload-list><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
  </div>
  <div class="src-table-wrap src-operations-table-wrap" role="region" aria-label="Fulfillment Queue results" tabindex="0">
    <table class="src-table src-operations-table"><thead><tr>
      <th scope="col">Request</th><th scope="col">Source / Department</th><th scope="col">Approval</th>
      <th scope="col">Stock Availability</th><th scope="col">Fulfillment</th><th scope="col">Required By</th><th scope="col">Action</th>
    </tr></thead><tbody data-request-rows></tbody></table>
  </div>
  <footer class="src-queue-footer"><span data-visible-count>Showing 0 requests</span><span>Stock is deducted only after Outwards confirms handover.</span></footer>
</section>

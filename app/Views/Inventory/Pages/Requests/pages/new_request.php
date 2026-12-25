<?php /** Requests V2 / New Request: markup only. Operational logic lives in requests-v2/main.js. */ ?>
<div class="src-request-builder">
 <section class="src-card src-add-panel src-operations-new-panel">
  <div class="src-builder-section-head">
   <div>
    <span class="src-section-kicker">STEP 01 / SELECT ITEMS</span>
    <h3>
     Add items to your request
    </h3>
    <p>
     Search by name, SKU or item code. Out-of-stock items can also be requested.
    </p>
   </div>
   <button class="src-btn" data-catalog-toggle="" type="button">
    <i data-lucide="list-filter">
    </i>
    <span data-catalog-toggle-label="">
     Browse all items
    </span>
   </button>
  </div>
  <div class="src-builder-search">
   <div class="src-search-wrap">
    <i data-lucide="search">
    </i>
    <input aria-label="Search inventory items" autocomplete="off" class="src-input" data-item-search="" placeholder="Search item name, SKU, code or category..." type="search"/>
   </div>
   <select aria-label="Item category" class="src-select" data-category-filter="">
    <option value="all">
     All categories
    </option>
   </select>
   <select aria-label="Stock availability" class="src-select" data-availability-filter="">
    <option value="all">
     All stock
    </option>
    <option value="in">
     In stock
    </option>
    <option value="low">
     Low stock
    </option>
    <option value="out">
     Out of stock
    </option>
   </select>
   <button class="src-btn" data-clear-item-filters="" type="button">
    Clear
   </button>
  </div>
  <div class="src-builder-catalog-head">
   <strong data-catalog-title="">
    Quick add items
   </strong>
   <span data-result-count="">
    Loading items…
   </span>
  </div>
  <div class="src-builder-catalog" data-item-results="">
  </div>
 </section>
 <section class="src-card src-builder-cart src-operations-cart">
  <div class="src-builder-section-head src-builder-cart-heading">
   <div class="src-cart-heading">
    <span class="src-cart-head-icon">
     <i data-lucide="shopping-cart">
     </i>
    </span>
    <div>
     <span class="src-section-kicker">STEP 02 / REVIEW QUANTITIES</span>
     <h3>
      Request Cart
      <span class="src-chip src-cart-count" data-cart-count="">
       0 items
      </span>
     </h3>
     <p>
      Enter requested quantities. Availability is checked against current Inventory stock.
     </p>
    </div>
   </div>
   <button class="src-btn" data-clear-cart="" type="button">
    <i data-lucide="trash-2">
    </i>
    Clear cart
   </button>
  </div>
  <div aria-label="Request cart items" class="src-builder-cart-table-wrap" data-cart="" role="region" tabindex="0">
  </div>
  <div class="src-cart-scroll-notice" data-cart-scroll-notice="" hidden="">
   <i data-lucide="mouse-pointer-2">
   </i>
   <span>
    Showing 6 of
    <strong data-cart-scroll-total="">
     0
    </strong>
    items. Scroll inside the cart to view more.
   </span>
  </div>
  <div class="src-builder-cart-bottom">
   <span>
    Stock availability is indicative and will be confirmed during fulfillment.
   </span>
   <div>
    <span>
     Item lines
     <strong data-cart-lines="">
      0
     </strong>
    </span>
    <span>
     Quantity
     <strong data-cart-total="">
      0
     </strong>
    </span>
    <span>
     Shortage
     <strong class="src-short-qty" data-cart-shortage="">
      0
     </strong>
    </span>
   </div>
  </div>
 </section>
 <div class="src-builder-bottom">
  <section class="src-card src-builder-details">
   <div class="src-builder-section-head">
    <div>
     <h3>
      Request Details
     </h3>
     <p>
      Specify where and why the materials are required.
     </p>
    </div>
   </div>
   <div class="src-request-context">
    <i data-lucide="user-round">
    </i>
    <span>
     Requested by
     <strong data-requested-by="">
      Current user
     </strong>
    </span>
   </div>
   <form class="src-form src-builder-form" data-request-form="" id="srcBuilderRequestForm">
    <label>
     <span>
      Requested for / department
     </span>
     <input autocomplete="organization-title" class="src-input" maxlength="160" name="department_label" placeholder="e.g. Production"/>
    </label>
    <label>
     <span>
      Required date
     </span>
     <input class="src-input" min="" name="required_date" type="date"/>
    </label>
    <label class="full">
     <span>
      Purpose / notes
      <b aria-hidden="true">
       *
      </b>
     </span>
     <textarea class="src-textarea" maxlength="500" name="purpose" placeholder="Describe what these materials will be used for" required="" rows="4"></textarea>
    </label>
   </form>
  </section>
  <section class="src-card src-builder-review">
   <div class="src-builder-section-head">
    <div>
     <h3>
      Stock Availability Summary
     </h3>
     <p>
      Calculated from the items in your request cart.
     </p>
    </div>
   </div>
   <div class="src-builder-metrics">
    <div>
     <small>
      Items covered
     </small>
     <strong data-metric-covered="">
      0
     </strong>
    </div>
    <div>
     <small>
      Items with shortages
     </small>
     <strong data-metric-short-items="">
      0
     </strong>
    </div>
    <div>
     <small>
      Requested quantity
     </small>
     <strong data-metric-requested="">
      0
     </strong>
    </div>
    <div>
     <small>
      Shortage quantity
     </small>
     <strong data-metric-short-qty="">
      0
     </strong>
    </div>
   </div>
   <div class="src-shortage-message" data-shortage-message="">
    <i data-lucide="info">
    </i>
    <span>
     Add items to see the availability summary.
    </span>
   </div>
   <div class="src-builder-actions">
    <button class="src-btn" data-open-my-requests="" type="button">
     <i data-lucide="clipboard-list">
     </i>
     My Requests
    </button>
    <button class="src-btn primary src-submit" data-submit-request="" disabled="" form="srcBuilderRequestForm" type="submit">
     <i data-lucide="send">
     </i>
     Submit Request
    </button>
   </div>
  </section>
 </div>
</div>


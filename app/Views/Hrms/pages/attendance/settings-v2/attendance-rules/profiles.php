<?php
// Employee Attendance Setup (Update 3B). Workspace key remains "profiles" for nav compatibility.
$av2Definition = array(
    'key' => 'profiles',
    'title' => 'Employee Attendance Setup',
    'description' => 'Configure attendance modes, shifts and policies per employee.',
    'icon' => 'users',
    'sections' => array(),
    'records' => array(),
    'live' => true,
    'employee_setup' => true,
);
?>
<section class="av2-workspace av2-employee-setup" data-av2-workspace="profiles" data-av2-employee-setup="1" hidden>
  <script type="application/json" class="av2-definition"><?= json_encode($av2Definition, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <div class="av2-eas-kpis" data-eas-summary aria-label="Attendance mode summary"></div>
  <div class="av2-split av2-eas-split">
    <section class="av2-panel av2-register" aria-label="Employee register">
      <div class="av2-panel-header">
        <div class="av2-grow">
          <h2>Employees</h2>
          <p data-eas-total>Loading authorized employees…</p>
        </div>
        <div class="av2-actions">
          <button type="button" class="av2-btn" data-eas-presets>Manage Presets</button>
          <button type="button" class="av2-btn is-primary" data-eas-bulk disabled>Bulk Assign</button>
        </div>
      </div>
      <div class="av2-filters av2-eas-filters">
        <input type="search" data-eas-q placeholder="Search employees…" aria-label="Search employees">
        <details class="av2-eas-filter-details"><summary><i data-lucide="list-filter"></i> Filters</summary><div class="av2-eas-filter-grid">
        <select data-eas-status aria-label="Employee status">
          <option value="active">Active</option>
          <option value="all">All statuses</option>
          <option value="inactive">Inactive</option>
        </select>
        <select data-eas-mode-filter aria-label="Attendance mode filter">
          <option value="">All modes</option>
          <option value="office">Office</option>
          <option value="field">Field</option>
          <option value="remote">Work From Home</option>
          <option value="hybrid">Hybrid</option>
        </select>
        <select data-eas-config-filter aria-label="Configuration status">
          <option value="">All configurations</option>
          <option value="configured">Configured</option>
          <option value="needs_configuration">Needs configuration</option>
        </select>
        <select data-eas-branch aria-label="Branch filter"><option value="">All branches</option></select>
        <select data-eas-department aria-label="Department filter"><option value="">All departments</option></select>
        </div></details>
      </div>
      <div class="av2-eas-selectbar">
        <label class="av2-check"><input type="checkbox" data-eas-select-page> Select page</label>
        <span class="av2-muted" data-eas-selected-count>0 selected</span>
      </div>
      <div class="av2-scroll av2-list" data-erp-scroll="compact" data-eas-list tabindex="0" aria-label="Employee list"></div>
      <div class="av2-footer">
        <button type="button" class="av2-btn" data-eas-prev>Previous</button>
        <span data-eas-page-label>Page 1</span>
        <button type="button" class="av2-btn" data-eas-next>Next</button>
      </div>
    </section>
    <section class="av2-panel av2-editor" aria-label="Employee configuration" data-eas-editor>
      <div class="av2-empty av2-eas-empty" data-eas-empty>
        <i data-lucide="loader-circle"></i>
        <strong>Opening employee configuration</strong>
        <p>The first employee in the list is selected automatically.</p>
      </div>
    </section>
  </div>
  <div class="av2-eas-sub" data-eas-sub hidden>
    <div class="av2-card av2-eas-sub-head">
      <button type="button" class="av2-btn" data-eas-sub-back><i data-lucide="arrow-left" aria-hidden="true"></i> Employees</button>
      <span class="av2-icon" data-eas-sub-icon aria-hidden="true"></span>
      <div class="av2-grow">
        <span class="av2-kicker">ATTENDANCE SETTINGS / EMPLOYEE SETUP</span>
        <h2 data-eas-sub-title></h2>
        <p data-eas-sub-desc></p>
      </div>
    </div>
    <div class="av2-split av2-eas-sub-split">
      <section class="av2-panel av2-eas-sub-left" aria-label="List">
        <div class="av2-panel-header">
          <div class="av2-grow">
            <h2 data-eas-left-title></h2>
            <p data-eas-left-desc></p>
          </div>
          <div class="av2-actions" data-eas-left-actions></div>
        </div>
        <div class="av2-filters av2-eas-sub-filters" data-eas-left-filters></div>
        <div class="av2-scroll av2-list" data-erp-scroll="compact" data-eas-left-list tabindex="0"></div>
        <div class="av2-footer" data-eas-left-foot></div>
      </section>
      <section class="av2-panel av2-eas-sub-right" aria-label="Details">
        <div class="av2-panel-header">
          <span class="av2-mini-icon" data-eas-right-icon aria-hidden="true"></span>
          <div class="av2-grow">
            <h2 data-eas-right-title></h2>
            <p data-eas-right-desc></p>
          </div>
          <div class="av2-actions" data-eas-right-actions></div>
        </div>
        <div class="av2-eas-sub-note" data-eas-sub-note role="status" aria-live="polite" hidden></div>
        <div class="av2-scroll" data-erp-scroll="compact" data-eas-right-body tabindex="0"></div>
        <div class="av2-footer"><span data-eas-right-foot></span></div>
      </section>
    </div>
  </div>
</section>

<?php
/**
 * Work Hive — employee transition queue
 * File: app/Views/Hrms/pages/work-hive.php
 * CSS + JS are inlined in this view (no separate page assets).
 */

if (!function_exists('wh_esc')) {
    function wh_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$period = $period ?? date('Y-m');
$summary = is_array($summary ?? null) ? $summary : [];
$rows = is_array($rows ?? null) ? $rows : [];
$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$tables_ready = !empty($tables_ready);
$last_sync = is_array($last_sync ?? null) ? $last_sync : [];
$lookups = is_array($lookups ?? null) ? $lookups : [];
$employees = is_array($lookups['employees'] ?? null) ? $lookups['employees'] : [];
$designations = is_array($lookups['designations'] ?? null) ? $lookups['designations'] : [];
?>

<style>
/* Work Hive — page-specific (shared layout in hrms.css .erp-page) */

.ems-page-work-hive {
  font-family: "Outfit", var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
  overflow-x: hidden;
}


.ems-page-work-hive .wh-hero-actions {
  display: flex;
  align-items: flex-end;
  justify-content: flex-start;
  gap: 0.625rem;
  flex-wrap: wrap;
}

.ems-page-work-hive .wh-hero-actions .erp-btn {
  min-height: 2.875rem;
  height: 2.875rem;
  align-self: flex-end;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  white-space: nowrap;
}

.ems-page-work-hive .wh-period-field {
  min-width: 12.75rem;
  margin: 0;
  display: grid;
  gap: 0.375rem;
  align-self: flex-end;
}

.ems-page-work-hive .wh-period-field .erp-input {
  min-height: 2.875rem;
  height: 2.875rem;
}

.ems-page-work-hive .wh-period-field label {
  font-size: 0.6875rem;
  color: var(--ems-muted);
}

.ems-page-work-hive .wh-queue-card {
  padding: 0;
  overflow: hidden;
}

.ems-page-work-hive .wh-table-wrap {
  max-height: 29rem;
  overflow: auto;
}

.ems-page-work-hive .wh-table {
  min-width: 980px;
}

.ems-page-work-hive .wh-source-chip {
  text-transform: none;
}

.ems-page-work-hive .wh-manual-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.875rem;
}

.ems-page-work-hive .wh-manual-grid .wide,
.ems-page-work-hive .wh-manual-help {
  grid-column: 1 / -1;
}

.ems-page-work-hive .wh-manual-help {
  border: 1px solid var(--ems-border-light);
  border-radius: var(--ems-radius-md);
  background: var(--ems-surface-soft);
  padding: 0.75rem;
  color: var(--ems-muted);
  font-size: 0.8125rem;
  font-weight: 500;
  line-height: 1.5;
}

.ems-page-work-hive .wh-manual-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.625rem;
  flex-wrap: wrap;
}

.ems-page-work-hive .wh-type-filters {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.ems-page-work-hive .wh-type {
  height: 1.875rem;
  padding: 0 0.625rem;
  border-radius: 5px;
  border: 1px solid var(--ems-border-control);
  background: var(--ems-surface);
  color: var(--ems-muted);
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
}

.ems-page-work-hive .wh-type.active {
  background: var(--ems-primary-soft);
  border-color: transparent;
  color: var(--ems-blue);
}

.ems-page-work-hive .wh-row-actions {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.ems-page-work-hive .wh-drawer-loading {
  padding: 2rem 0;
  text-align: center;
  color: var(--ems-muted);
  font-weight: 600;
}

.ems-page-work-hive .wh-drawer-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.875rem;
}

.ems-page-work-hive .wh-drawer-section {
  border: 1px solid var(--ems-border-card);
  border-radius: var(--ems-radius-md);
  background: var(--ems-surface-soft);
  padding: 0.875rem;
}

.ems-page-work-hive .wh-drawer-section h4 {
  margin: 0 0 0.625rem;
  font-size: 0.6875rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--ems-muted);
  font-weight: 600;
}

.ems-page-work-hive .wh-drawer-muted,
.ems-page-work-hive .wh-drawer-note {
  margin: 0.25rem 0 0;
  color: var(--ems-muted);
  font-size: 0.8125rem;
  font-weight: 500;
  line-height: 1.5;
}

.ems-page-work-hive .wh-kv,
.ems-page-work-hive .wh-metric {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.35rem 0;
  font-size: 0.8125rem;
  font-weight: 500;
}

.ems-page-work-hive .wh-kv span,
.ems-page-work-hive .wh-metric span {
  color: var(--ems-muted);
}

.ems-page-work-hive .wh-score-grid,
.ems-page-work-hive .wh-metric-grid,
.ems-page-work-hive .wh-preview-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.625rem;
}

.ems-page-work-hive .wh-score-card,
.ems-page-work-hive .wh-preview-card {
  border: 1px solid var(--ems-border-light);
  border-radius: var(--ems-radius-sm);
  background: var(--ems-surface);
  padding: 0.625rem;
}

.ems-page-work-hive .wh-score-card span,
.ems-page-work-hive .wh-preview-card span {
  display: block;
  font-size: 0.6875rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--ems-muted);
  font-weight: 600;
}

.ems-page-work-hive .wh-score-card strong,
.ems-page-work-hive .wh-preview-card strong {
  display: block;
  margin-top: 0.25rem;
  font-size: 1.125rem;
  font-weight: 600;
  color: var(--ems-text-deep);
}

.ems-page-work-hive .wh-score-card.accent,
.ems-page-work-hive .wh-preview-card.accent {
  border-color: transparent;
  background: var(--ems-primary-soft);
}

.ems-page-work-hive .wh-preview-grid {
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
}

.ems-page-work-hive .wh-preview-arrow {
  color: var(--ems-muted);
  font-weight: 600;
}

.ems-page-work-hive .wh-rule-list {
  list-style: none;
  margin: 0.625rem 0 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
}

.ems-page-work-hive .wh-rule-item {
  display: flex;
  gap: 0.625rem;
  align-items: flex-start;
  padding: 0.625rem;
  border-radius: var(--ems-radius-sm);
  background: var(--ems-surface);
  border: 1px solid var(--ems-border-light);
}

.ems-page-work-hive .wh-rule-item.met {
  border-color: transparent;
  background: var(--ems-success-soft);
}

.ems-page-work-hive .wh-rule-item.miss {
  border-color: transparent;
  background: var(--ems-danger-soft);
}

.ems-page-work-hive .wh-rule-status {
  width: 1.25rem;
  height: 1.25rem;
  border-radius: var(--ems-radius-sm);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 600;
}

.ems-page-work-hive .wh-field {
  display: grid;
  gap: 0.35rem;
  margin-top: 0.625rem;
}

.ems-page-work-hive .wh-field span {
  font-size: 0.75rem;
  font-weight: 500;
  color: var(--ems-muted);
}

.ems-page-work-hive .wh-field input,
.ems-page-work-hive .wh-field select {
  min-height: 2.375rem;
  border: 1px solid var(--ems-border-control);
  border-radius: var(--ems-radius-sm);
  background: var(--ems-control-bg);
  color: var(--ems-text-deep);
  padding: 0 0.75rem;
  font-size: 0.8125rem;
  font-weight: 500;
}

@media (max-width: 768px) {
  .ems-page-work-hive .wh-hero-actions {
    width: 100%;
    gap: 0.5rem;
  }

  .ems-page-work-hive .wh-hero-actions .erp-btn,
  .ems-page-work-hive .wh-period-field {
    flex: 1 1 100%;
    width: 100%;
  }

  .ems-page-work-hive .wh-drawer-grid,
  .ems-page-work-hive .wh-score-grid,
  .ems-page-work-hive .wh-metric-grid,
  .ems-page-work-hive .wh-preview-grid,
  .ems-page-work-hive .wh-manual-grid {
    grid-template-columns: 1fr;
  }
  .ems-page-work-hive .wh-table-wrap {
    max-height: 32rem;
  }
}
</style>

<section
    class="erp-page ems-page-work-hive"
    data-work-hive-page
    data-period="<?= wh_esc($period); ?>"
    data-endpoints="<?= wh_esc(json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>"
>
    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">HR transitions</span>
            <h2 class="erp-page-title">Work Hive</h2>
            <p class="erp-page-desc" data-wh-period-desc>
                Sync employee work progress from the demo Work Hive API, review suggested HR transitions,
                and apply confirmations, intern conversions, or promotions.
                <?php if (!empty($last_sync['created_at'])): ?>
                    Last sync: <?= wh_esc($last_sync['created_at']); ?>.
                <?php endif; ?>
            </p>
        </div>
        <div class="erp-page-actions wh-hero-actions">
            <div class="erp-field wh-period-field">
                <label for="wh-period-input">Sync period</label>
                <input class="erp-input" id="wh-period-input" type="month" data-wh-period-input value="<?= wh_esc($period); ?>">
            </div>
            <a href="#performance-rules" class="erp-btn"><i data-lucide="sliders-horizontal"></i> Rules</a>
            <button type="button" class="erp-btn" data-wh-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="erp-btn" data-wh-manual-open><i data-lucide="user-round-plus"></i> Manual Transition</button>
            <button type="button" class="erp-btn primary" data-wh-sync><i data-lucide="cloud-download"></i> Sync Now</button>
        </div>
    </header>

    <?php if (!$tables_ready): ?>
        <div class="erp-alert" data-wh-alert>
            Work Hive tables are missing. Run <code>database/hrms_work_hive_schema.sql</code> on <code>hrms_db</code>.
        </div>
    <?php else: ?>
        <div class="erp-alert" data-wh-alert hidden></div>
    <?php endif; ?>

    <div class="erp-kpi-grid" data-wh-summary>
        <article class="erp-kpi"><span class="erp-kpi-label">Pending</span><span class="erp-kpi-value"><?= wh_esc($summary['pending'] ?? 0); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Manual requests</span><span class="erp-kpi-value"><?= wh_esc($summary['manual'] ?? 0); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">System suggestions</span><span class="erp-kpi-value"><?= wh_esc($summary['system'] ?? 0); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Intern conversions</span><span class="erp-kpi-value"><?= wh_esc($summary['intern'] ?? 0); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Probation actions</span><span class="erp-kpi-value"><?= wh_esc($summary['probation'] ?? 0); ?></span></article>
        <article class="erp-kpi"><span class="erp-kpi-label">Promotions</span><span class="erp-kpi-value"><?= wh_esc($summary['promotion'] ?? 0); ?></span></article>
    </div>

    <div class="erp-tabs">
        <button type="button" class="erp-tab active" data-wh-tab="pending">Due Now</button>
        <button type="button" class="erp-tab" data-wh-tab="manual">Manual Requests</button>
        <button type="button" class="erp-tab" data-wh-tab="system">System Suggestions</button>
        <button type="button" class="erp-tab" data-wh-tab="snapshots">Snapshots</button>
        <button type="button" class="erp-tab" data-wh-tab="applied">Applied</button>
        <button type="button" class="erp-tab" data-wh-tab="rejected">Rejected</button>
        <button type="button" class="erp-tab" data-wh-tab="all">All</button>
    </div>

    <div class="wh-type-filters" data-wh-type-filters>
        <button type="button" class="wh-type active" data-wh-type="">All types</button>
        <button type="button" class="wh-type" data-wh-type="intern_to_fulltime">Intern</button>
        <button type="button" class="wh-type" data-wh-type="probation_confirm">Probation confirm</button>
        <button type="button" class="wh-type" data-wh-type="probation_extend">Probation extend</button>
        <button type="button" class="wh-type" data-wh-type="promotion">Promotion</button>
    </div>

    <div class="erp-card wh-queue-card">
        <div class="erp-table-wrap wh-table-wrap">
            <table class="erp-table wh-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Stage</th>
                        <th>Suggested action</th>
                        <th>Source</th>
                        <th>Work</th>
                        <th>Attendance</th>
                        <th>Combined</th>
                        <th>Details</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody data-wh-tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="9">
                                <div class="erp-empty">No queue items yet. Click <strong>Sync Now</strong> to pull demo Work Hive metrics.</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <tr data-wh-row="<?= (int) ($row['id'] ?? 0); ?>">
                                <td>
                                    <strong><?= wh_esc($row['display_name'] ?? 'Employee'); ?></strong><br>
                                    <small><?= wh_esc($row['employee_code'] ?? ''); ?></small>
                                </td>
                                <td><span class="erp-chip slate"><?= wh_esc($row['employment_stage'] ?? ''); ?></span></td>
                                <td><span class="erp-chip blue"><?= wh_esc(str_replace('_', ' ', $row['transition_type'] ?? '')); ?></span></td>
                                <td><span class="erp-chip <?= (($row['source_type'] ?? '') === 'manual_hr') ? 'violet' : ((($row['source_type'] ?? '') === 'manager_request') ? 'amber' : 'slate'); ?> wh-source-chip"><?= wh_esc($row['source_label'] ?? 'System'); ?></span></td>
                                <td><?= wh_esc(number_format((float) ($row['work_score'] ?? 0), 1)); ?></td>
                                <td><?= wh_esc(number_format((float) ($row['attendance_score'] ?? 0), 1)); ?></td>
                                <td><strong><?= wh_esc(number_format((float) ($row['combined_score'] ?? 0), 1)); ?></strong></td>
                                <td>
                                    <button type="button" class="erp-btn ghost" data-wh-detail="<?= (int) ($row['id'] ?? 0); ?>">
                                        <i data-lucide="panel-right-open"></i> View
                                    </button>
                                </td>
                                <td>
                                    <?php if (($row['status'] ?? '') === 'pending'): ?>
                                        <div class="wh-row-actions">
                                            <button type="button" class="erp-btn primary" data-wh-approve="<?= (int) ($row['id'] ?? 0); ?>">Approve</button>
                                            <button type="button" class="erp-btn" data-wh-reject="<?= (int) ($row['id'] ?? 0); ?>">Reject</button>
                                        </div>
                                    <?php else: ?>
                                        <span class="erp-chip slate"><?= wh_esc($row['status'] ?? ''); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="erp-drawer-overlay" data-wh-drawer-overlay hidden>
        <div class="erp-drawer" data-wh-drawer role="dialog" aria-modal="true" aria-labelledby="wh-drawer-title">
            <div class="erp-drawer-head">
                <div>
                    <h3 id="wh-drawer-title" data-wh-drawer-title>Transition details</h3>
                    <p class="wh-drawer-muted" data-wh-drawer-subtitle></p>
                </div>
                <button type="button" class="erp-icon-btn" data-wh-drawer-close aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="erp-drawer-body" data-wh-drawer-body></div>
            <div class="erp-drawer-foot" data-wh-drawer-foot hidden>
                <button type="button" class="erp-btn" data-wh-drawer-reject>Reject</button>
                <button type="button" class="erp-btn primary" data-wh-drawer-approve>Approve &amp; Apply</button>
            </div>
        </div>
    </div>

    <div class="erp-modal-overlay" data-wh-modal-overlay hidden>
        <div class="erp-modal" role="dialog" aria-modal="true" aria-labelledby="wh-modal-title">
            <div class="erp-modal-head">
                <h3 id="wh-modal-title" data-wh-modal-title>Confirm action</h3>
            </div>
            <div class="erp-modal-body">
                <p class="wh-drawer-muted" data-wh-modal-message></p>
                <div class="erp-field" data-wh-modal-notes-wrap hidden>
                    <label for="wh-modal-notes">Rejection note (optional)</label>
                    <textarea class="erp-textarea" id="wh-modal-notes" data-wh-modal-notes rows="3" placeholder="Reason for rejection"></textarea>
                </div>
            </div>
            <div class="erp-modal-foot">
                <button type="button" class="erp-btn" data-wh-modal-cancel>Cancel</button>
                <button type="button" class="erp-btn primary" data-wh-modal-confirm>Confirm</button>
            </div>
        </div>
    </div>

    <div class="erp-modal-overlay" data-wh-manual-overlay hidden>
        <div class="erp-modal" role="dialog" aria-modal="true" aria-labelledby="wh-manual-title">
            <div class="erp-modal-head">
                <h3 id="wh-manual-title">Manual transition request</h3>
                <button type="button" class="erp-icon-btn" data-wh-manual-close aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div class="erp-modal-body">
                <div class="wh-manual-help">
                    Create a controlled HR transition without waiting for WorkHive sync. It will be added to the same queue and must still be reviewed/applied.
                </div>
                <div class="wh-manual-grid">
                    <label class="erp-field wide">
                        <span>Employee</span>
                        <select class="erp-select" data-wh-manual-employee>
                            <option value="">Select employee</option>
                            <?php foreach ($employees as $employee): ?>
                                <option value="<?= (int) ($employee['id'] ?? 0); ?>">
                                    <?= wh_esc(($employee['display_name'] ?? 'Employee') . ' · ' . ($employee['employee_code'] ?? '') . ' · ' . ($employee['employment_stage'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="erp-field">
                        <span>Transition type</span>
                        <select class="erp-select" data-wh-manual-type>
                            <option value="">Select type</option>
                            <option value="intern_to_fulltime">Intern → Full-time / Probation</option>
                            <option value="probation_confirm">Probation → Confirmed</option>
                            <option value="probation_extend">Probation → Extended</option>
                            <option value="promotion">Promotion</option>
                        </select>
                    </label>
                    <label class="erp-field">
                        <span>Effective date</span>
                        <input class="erp-input" type="date" data-wh-manual-effective value="<?= wh_esc(date('Y-m-d')); ?>">
                    </label>
                    <label class="erp-field" data-wh-manual-extra="intern_to_fulltime" hidden>
                        <span>Probation months</span>
                        <input class="erp-input" type="number" min="1" max="24" value="6" data-wh-manual-probation-months>
                    </label>
                    <label class="erp-field" data-wh-manual-extra="probation_extend" hidden>
                        <span>Extended until</span>
                        <input class="erp-input" type="date" data-wh-manual-extended-until>
                    </label>
                    <label class="erp-field" data-wh-manual-extra="promotion" hidden>
                        <span>New designation</span>
                        <select class="erp-select" data-wh-manual-designation>
                            <option value="">No designation change</option>
                            <?php foreach ($designations as $designation): ?>
                                <option value="<?= (int) ($designation['id'] ?? 0); ?>"><?= wh_esc($designation['label'] ?? 'Designation'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="erp-field" data-wh-manual-extra="promotion" hidden>
                        <span>New monthly gross</span>
                        <input class="erp-input" type="number" min="0" step="0.01" placeholder="Optional" data-wh-manual-salary>
                    </label>
                    <label class="erp-field wide">
                        <span>Reason</span>
                        <input class="erp-input" type="text" maxlength="500" placeholder="Example: Probation review completed by HR" data-wh-manual-reason>
                    </label>
                    <label class="erp-field wide">
                        <span>Notes</span>
                        <textarea class="erp-textarea" rows="3" placeholder="Optional internal notes" data-wh-manual-notes></textarea>
                    </label>
                </div>
            </div>
            <div class="erp-modal-foot wh-manual-actions">
                <button type="button" class="erp-btn" data-wh-manual-cancel>Cancel</button>
                <button type="button" class="erp-btn primary" data-wh-manual-submit>Create Request</button>
            </div>
        </div>
    </div>


    <div class="erp-toast" data-wh-toast aria-live="polite"></div>
</section>

<script>
(function () {
  "use strict";

  var root = document.querySelector("[data-work-hive-page]");
  if (!root || root.dataset.ready === "1") return;
  root.dataset.ready = "1";

  var endpoints = {};
  try {
    endpoints = JSON.parse(root.getAttribute("data-endpoints") || "{}");
  } catch (e) {
    endpoints = {};
  }

  function readPeriodFromUrl() {
    var params = new URLSearchParams(window.location.search || "");
    var period = params.get("period") || "";
    if (/^\d{4}-\d{2}$/.test(period)) {
      return period;
    }
    return root.getAttribute("data-period") || "";
  }

  function writePeriodToUrl(period) {
    var params = new URLSearchParams(window.location.search || "");
    if (period) {
      params.set("period", period);
    } else {
      params.delete("period");
    }
    var query = params.toString();
    var nextUrl = window.location.pathname + (query ? "?" + query : "") + "#work-hive";
    window.history.replaceState(null, "", nextUrl);
  }

  var state = {
    period: readPeriodFromUrl(),
    tab: "pending",
    status: "pending",
    transitionType: "",
    sourceType: "",
    excludeSnapshots: true,
    typeFilter: "",
    activeQueueId: 0,
    detail: null,
    modalAction: null,
    modalQueueId: 0,
    modalPayload: null,
    manualOpen: false
  };

  var els = {
    syncBtn: root.querySelector("[data-wh-sync]"),
    refreshBtn: root.querySelector("[data-wh-refresh]"),
    tbody: root.querySelector("[data-wh-tbody]"),
    summary: root.querySelector("[data-wh-summary]"),
    tabs: root.querySelectorAll("[data-wh-tab]"),
    typeFilters: root.querySelectorAll("[data-wh-type]"),
    typeFilterWrap: root.querySelector("[data-wh-type-filters]"),
    toast: root.querySelector("[data-wh-toast]"),
    alert: root.querySelector("[data-wh-alert]"),
    drawerOverlay: root.querySelector("[data-wh-drawer-overlay]"),
    drawerTitle: root.querySelector("[data-wh-drawer-title]"),
    drawerSubtitle: root.querySelector("[data-wh-drawer-subtitle]"),
    drawerBody: root.querySelector("[data-wh-drawer-body]"),
    drawerFoot: root.querySelector("[data-wh-drawer-foot]"),
    drawerApprove: root.querySelector("[data-wh-drawer-approve]"),
    drawerReject: root.querySelector("[data-wh-drawer-reject]"),
    modalOverlay: root.querySelector("[data-wh-modal-overlay]"),
    modalTitle: root.querySelector("[data-wh-modal-title]"),
    modalMessage: root.querySelector("[data-wh-modal-message]"),
    modalNotesWrap: root.querySelector("[data-wh-modal-notes-wrap]"),
    modalNotes: root.querySelector("[data-wh-modal-notes]"),
    modalCancel: root.querySelector("[data-wh-modal-cancel]"),
    modalConfirm: root.querySelector("[data-wh-modal-confirm]"),
    periodInput: root.querySelector("[data-wh-period-input]"),
    manualOpenBtn: root.querySelector("[data-wh-manual-open]"),
    manualOverlay: root.querySelector("[data-wh-manual-overlay]"),
    manualEmployee: root.querySelector("[data-wh-manual-employee]"),
    manualType: root.querySelector("[data-wh-manual-type]"),
    manualEffective: root.querySelector("[data-wh-manual-effective]"),
    manualReason: root.querySelector("[data-wh-manual-reason]"),
    manualNotes: root.querySelector("[data-wh-manual-notes]"),
    manualProbationMonths: root.querySelector("[data-wh-manual-probation-months]"),
    manualExtendedUntil: root.querySelector("[data-wh-manual-extended-until]"),
    manualDesignation: root.querySelector("[data-wh-manual-designation]"),
    manualSalary: root.querySelector("[data-wh-manual-salary]"),
    manualSubmit: root.querySelector("[data-wh-manual-submit]")
  };

  function applyPeriod(period, reload) {
    state.period = period || "";
    root.setAttribute("data-period", state.period);
    if (els.periodInput) els.periodInput.value = state.period;
    writePeriodToUrl(state.period);
    if (reload) loadQueue();
  }

  function toast(message, isError) {
    if (!els.toast) return;
    els.toast.textContent = message || "";
    els.toast.classList.toggle("error", !!isError);
    els.toast.classList.add("show");
    clearTimeout(root.__whToastTimer);
    root.__whToastTimer = setTimeout(function () {
      els.toast.classList.remove("show");
    }, 2800);
  }

  function esc(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function num(value, decimals) {
    var n = parseFloat(value);
    if (isNaN(n)) return "0";
    return n.toFixed(typeof decimals === "number" ? decimals : 1);
  }

  function chipClass(type) {
    if (String(type || "").indexOf("probation") === 0) return "amber";
    if (type === "intern_to_fulltime") return "violet";
    if (type === "promotion") return "blue";
    if (type === "appraisal_snapshot") return "slate";
    return "emerald";
  }

  function labelType(type) {
    return String(type || "").replace(/_/g, " ");
  }

  function sourceLabel(sourceType) {
    if (sourceType === "manual_hr") return "Manual HR";
    if (sourceType === "manager_request") return "Manager Request";
    return "System";
  }

  function sourceChipClass(sourceType) {
    if (sourceType === "manual_hr") return "violet";
    if (sourceType === "manager_request") return "amber";
    return "slate";
  }

  function setButtonLoading(btn, loading) {
    if (!btn) return;
    btn.disabled = !!loading;
    if (!btn.dataset.originalHtml) btn.dataset.originalHtml = btn.innerHTML;
    btn.innerHTML = loading ? "Loading..." : btn.dataset.originalHtml;
    if (window.lucide) window.lucide.createIcons();
  }

  function openModal(action, queueId, message, payload) {
    state.modalAction = action;
    state.modalQueueId = queueId;
    state.modalPayload = payload || null;
    if (els.modalTitle) {
      els.modalTitle.textContent = action === "reject" ? "Reject transition" : "Apply transition";
    }
    if (els.modalMessage) els.modalMessage.textContent = message || "";
    if (els.modalNotesWrap) els.modalNotesWrap.hidden = action !== "reject";
    if (els.modalNotes) els.modalNotes.value = "";
    if (els.modalConfirm) {
      els.modalConfirm.textContent = action === "reject" ? "Reject" : "Apply";
      els.modalConfirm.classList.toggle("primary", action === "approve");
    }
    if (els.modalOverlay) els.modalOverlay.hidden = false;
    if (action === "reject" && els.modalNotes) {
      setTimeout(function () { els.modalNotes.focus(); }, 50);
    }
  }

  function closeModal() {
    state.modalAction = null;
    state.modalQueueId = 0;
    state.modalPayload = null;
    if (els.modalOverlay) els.modalOverlay.hidden = true;
  }

  function request(url, method, data) {
    var options = {
      method: method || "GET",
      credentials: "same-origin",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json"
      }
    };

    if (method === "POST") {
      options.headers["Content-Type"] = "application/x-www-form-urlencoded";
      options.body = new URLSearchParams(data || {}).toString();
    } else if (data) {
      url += (url.indexOf("?") >= 0 ? "&" : "?") + new URLSearchParams(data).toString();
    }

    return fetch(url, options).then(function (res) {
      return res.text().then(function (text) {
        var json = {};
        try { json = JSON.parse(text || "{}"); } catch (err) { throw new Error(text || "Invalid response"); }
        if (!res.ok || json.success === false) throw new Error(json.message || "Request failed");
        return json;
      });
    });
  }

  function renderSummary(summary) {
    if (!els.summary) return;
    summary = summary || {};
    els.summary.innerHTML =
      '<article class="erp-kpi"><span class="erp-kpi-label">Pending</span><span class="erp-kpi-value">' + esc(summary.pending || 0) + "</span></article>" +
      '<article class="erp-kpi"><span class="erp-kpi-label">Manual requests</span><span class="erp-kpi-value">' + esc(summary.manual || 0) + "</span></article>" +
      '<article class="erp-kpi"><span class="erp-kpi-label">System suggestions</span><span class="erp-kpi-value">' + esc(summary.system || 0) + "</span></article>" +
      '<article class="erp-kpi"><span class="erp-kpi-label">Intern conversions</span><span class="erp-kpi-value">' + esc(summary.intern || 0) + "</span></article>" +
      '<article class="erp-kpi"><span class="erp-kpi-label">Probation actions</span><span class="erp-kpi-value">' + esc(summary.probation || 0) + "</span></article>" +
      '<article class="erp-kpi"><span class="erp-kpi-label">Promotions</span><span class="erp-kpi-value">' + esc(summary.promotion || 0) + "</span></article>";
  }

  function renderRows(rows) {
    if (!els.tbody) return;
    if (!rows || !rows.length) {
      els.tbody.innerHTML = '<tr><td colspan="9"><div class="erp-empty">No queue items for this filter. Create a manual request or run sync to pull Work Hive metrics.</div></td></tr>';
      return;
    }

    els.tbody.innerHTML = rows.map(function (row) {
      var canAct = String(row.status || "") === "pending";
      var actions = canAct
        ? '<div class="wh-row-actions"><button type="button" class="erp-btn primary" data-wh-approve="' + esc(row.id) + '">Approve</button><button type="button" class="erp-btn" data-wh-reject="' + esc(row.id) + '">Reject</button></div>'
        : '<span class="erp-chip slate">' + esc(row.status || "") + "</span>";

      return '<tr data-wh-row="' + esc(row.id) + '">' +
        "<td><strong>" + esc(row.display_name || "Employee") + "</strong><br><small>" + esc(row.employee_code || "") + "</small></td>" +
        '<td><span class="erp-chip slate">' + esc(row.employment_stage || "") + "</span></td>" +
        '<td><span class="erp-chip ' + chipClass(row.transition_type) + '">' + esc(labelType(row.transition_type)) + "</span></td>" +
        '<td><span class="erp-chip ' + sourceChipClass(row.source_type) + ' wh-source-chip">' + esc(row.source_label || sourceLabel(row.source_type)) + "</span></td>" +
        "<td>" + num(row.work_score, 1) + "</td><td>" + num(row.attendance_score, 1) + "</td>" +
        "<td><strong>" + num(row.combined_score, 1) + "</strong></td>" +
        '<td><button type="button" class="erp-btn ghost" data-wh-detail="' + esc(row.id) + '"><i data-lucide="panel-right-open"></i> View</button></td>' +
        "<td>" + actions + "</td></tr>";
    }).join("");

    if (window.lucide) window.lucide.createIcons();
  }

  function queueParams() {
    var params = {
      period: state.period,
      status: state.status,
      transition_type: state.transitionType,
      source_type: state.sourceType,
      exclude_snapshots: state.excludeSnapshots ? 1 : 0
    };
    if (state.typeFilter) {
      params.transition_type = state.typeFilter;
      params.exclude_snapshots = 0;
    }
    return params;
  }

  function loadQueue() {
    if (!endpoints.queue_data) return Promise.resolve();
    return request(endpoints.queue_data, "GET", queueParams()).then(function (res) {
      var data = res.data || {};
      renderSummary(data.summary || {});
      renderRows(data.rows || []);
      if (els.alert && data.tables_ready === false) {
        els.alert.hidden = false;
        els.alert.textContent = "Work Hive tables are missing. Run database/hrms_work_hive_schema.sql on hrms_db.";
      } else if (els.alert) {
        els.alert.hidden = true;
      }
    }).catch(function (err) {
      toast(err.message || "Unable to load queue", true);
    });
  }

  function syncNow() {
    if (!endpoints.sync) return;
    setButtonLoading(els.syncBtn, true);
    request(endpoints.sync, "POST", { period: state.period })
      .then(function (res) { toast(res.message || "Synced"); return loadQueue(); })
      .catch(function (err) { toast(err.message || "Sync failed", true); })
      .finally(function () { setButtonLoading(els.syncBtn, false); });
  }

  function closeDrawer() {
    if (!els.drawerOverlay) return;
    els.drawerOverlay.hidden = true;
    els.drawerOverlay.classList.remove("open");
    state.activeQueueId = 0;
    state.detail = null;
  }

  function openDrawer() {
    if (!els.drawerOverlay) return;
    els.drawerOverlay.hidden = false;
    requestAnimationFrame(function () { els.drawerOverlay.classList.add("open"); });
    if (window.lucide) window.lucide.createIcons();
  }

  function renderRuleList(rules) {
    if (!rules || !rules.length) return '<div class="wh-drawer-muted">No rule breakdown available.</div>';
    return '<ul class="wh-rule-list">' + rules.map(function (rule) {
      var met = !!rule.met;
      return '<li class="wh-rule-item ' + (met ? "met" : "miss") + '"><span class="wh-rule-status">' + (met ? "\u2713" : "\u2715") + "</span><div><strong>" + esc(rule.label || "Rule") + "</strong><div class=\"wh-drawer-muted\">Actual: " + esc(rule.actual) + " \u00b7 Required: " + esc(rule.required) + "</div></div></li>";
    }).join("") + "</ul>";
  }

  function renderPromotionFields(detail) {
    var designations = ((detail.lookups || {}).designations || []);
    var options = designations.map(function (item) {
      return '<option value="' + esc(item.id) + '">' + esc(item.label || item.designation_name || "Designation") + "</option>";
    }).join("");
    return '<div class="wh-drawer-section"><h4>Promotion inputs</h4>' +
      '<label class="wh-field"><span>New designation</span><select data-wh-promotion-designation><option value="">Select designation</option>' + options + "</select></label>" +
      '<label class="wh-field"><span>New monthly gross (optional)</span><input type="number" min="0" step="0.01" placeholder="e.g. 45000" data-wh-promotion-salary></label></div>';
  }

  function renderDrawer(detail) {
    if (!detail || !els.drawerBody) return;
    var queue = detail.queue || {};
    var employee = detail.employee || {};
    var scores = detail.scores || {};
    var metrics = detail.work_metrics || {};
    var preview = detail.apply_preview || {};
    var isPending = String(queue.status || "") === "pending";
    var transitionType = String(queue.transition_type || "");
    var before = preview.before || {};
    var after = preview.after || {};

    if (els.drawerTitle) els.drawerTitle.textContent = employee.display_name || "Transition details";
    if (els.drawerSubtitle) {
      els.drawerSubtitle.textContent = (employee.employee_code || "") + " \u00b7 " + labelType(transitionType) + (employee.designation_name ? " \u00b7 " + employee.designation_name : "");
    }

    els.drawerBody.innerHTML =
      '<div class="wh-drawer-grid"><div class="wh-drawer-section"><h4>Employee snapshot</h4>' +
      '<div class="wh-kv"><span>Stage</span><strong>' + esc(employee.employment_stage || "\u2014") + "</strong></div>" +
      '<div class="wh-kv"><span>Type</span><strong>' + esc(employee.employment_type || "\u2014") + "</strong></div>" +
      '<div class="wh-kv"><span>Department</span><strong>' + esc(employee.department_name || "\u2014") + "</strong></div>" +
      '<div class="wh-kv"><span>Branch</span><strong>' + esc(employee.branch_name || "\u2014") + "</strong></div>" +
      '<div class="wh-kv"><span>Joining</span><strong>' + esc(employee.joining_date || "\u2014") + "</strong></div>" +
      '<div class="wh-kv"><span>Tenure</span><strong>' + esc(employee.tenure_months || 0) + " months</strong></div></div>" +
      '<div class="wh-drawer-section"><h4>Scores</h4><div class="wh-score-grid">' +
      '<div class="wh-score-card"><span>Work</span><strong>' + num(scores.work_score, 1) + "</strong></div>" +
      '<div class="wh-score-card"><span>Attendance</span><strong>' + num(scores.attendance_score, 1) + "</strong></div>" +
      '<div class="wh-score-card accent"><span>Combined</span><strong>' + num(scores.combined_score, 1) + "</strong></div></div>" +
      '<p class="wh-drawer-muted">Combined = ' + num((scores.work_weight || 0.6) * 100, 0) + "% work + " + num((scores.attendance_weight || 0.4) * 100, 0) + "% attendance</p></div></div>" +
      '<div class="wh-drawer-section"><h4>Why this request</h4><p class="wh-drawer-note">' + esc(queue.reason_text || "\u2014") + "</p>" + renderRuleList(detail.rule_explanation || []) + "</div>" +
      '<div class="wh-drawer-section"><h4>Work Hive metrics</h4><div class="wh-metric-grid">' +
      '<div class="wh-metric"><span>Tasks</span><strong>' + esc(metrics.tasks_completed || 0) + "/" + esc(metrics.tasks_assigned || 0) + "</strong></div>" +
      '<div class="wh-metric"><span>Overdue</span><strong>' + esc(metrics.tasks_overdue || 0) + "</strong></div>" +
      '<div class="wh-metric"><span>Tickets closed</span><strong>' + esc(metrics.tickets_closed || 0) + "/" + esc(metrics.tickets_assigned || 0) + "</strong></div>" +
      '<div class="wh-metric"><span>Manager rating</span><strong>' + num(metrics.manager_rating, 1) + "/5</strong></div></div></div>" +
      '<div class="wh-drawer-section"><h4>Apply preview</h4><div class="wh-preview-grid">' +
      '<div class="wh-preview-card"><span>Before</span><strong>' + esc(before.employment_stage || "\u2014") + "</strong><small>" + esc(before.designation || "") + "</small></div>" +
      '<div class="wh-preview-arrow">\u2192</div>' +
      '<div class="wh-preview-card accent"><span>After</span><strong>' + esc(after.employment_stage || before.employment_stage || "\u2014") + "</strong><small>" + esc(after.designation || before.designation || "") + "</small></div></div>" +
      ((preview.notes || []).map(function (note) { return '<p class="wh-drawer-muted">' + esc(note) + "</p>"; }).join("") || "") +
      (transitionType === "promotion" && isPending ? renderPromotionFields(detail) : "") + "</div>";

    if (els.drawerFoot) els.drawerFoot.hidden = !isPending;
    if (window.lucide) window.lucide.createIcons();
  }

  function loadDetail(queueId) {
    if (!endpoints.queue_detail || !queueId) return;
    state.activeQueueId = queueId;
    if (els.drawerBody) els.drawerBody.innerHTML = '<div class="wh-drawer-loading">Loading details...</div>';
    openDrawer();
    request(endpoints.queue_detail, "GET", { queue_id: queueId })
      .then(function (res) { state.detail = res.data || null; renderDrawer(state.detail); })
      .catch(function (err) { closeDrawer(); toast(err.message || "Unable to load details", true); });
  }

  function approve(queueId, extraPayload) {
    if (!endpoints.approve) return Promise.resolve();
    var payload = Object.assign({ queue_id: queueId }, extraPayload || {});
    return request(endpoints.approve, "POST", payload)
      .then(function (res) { toast(res.message || "Applied"); closeDrawer(); return loadQueue(); })
      .catch(function (err) { toast(err.message || "Approve failed", true); });
  }

  function reject(queueId, notes) {
    if (!endpoints.reject) return Promise.resolve();
    return request(endpoints.reject, "POST", { queue_id: queueId, review_notes: notes || "" })
      .then(function (res) { toast(res.message || "Rejected"); closeDrawer(); return loadQueue(); })
      .catch(function (err) { toast(err.message || "Reject failed", true); });
  }

  function promptApprove(queueId) {
    openModal("approve", queueId, "Apply this transition to the employee record? This will update HRMS employee data.");
  }

  function promptReject(queueId) {
    openModal("reject", queueId, "Reject this transition request. You can add an optional note for the audit trail.");
  }

  function buildPromotionPayload() {
    var payload = {};
    var transitionType = String(((state.detail || {}).queue || {}).transition_type || "");
    if (transitionType === "promotion" && els.drawerBody) {
      var designationEl = els.drawerBody.querySelector("[data-wh-promotion-designation]");
      var salaryEl = els.drawerBody.querySelector("[data-wh-promotion-salary]");
      var designationId = designationEl ? parseInt(designationEl.value, 10) : 0;
      var salary = salaryEl ? parseFloat(salaryEl.value) : 0;
      if (!designationId) {
        toast("Select a new designation for promotion.", true);
        return null;
      }
      payload.new_designation_id = designationId;
      if (!isNaN(salary) && salary > 0) payload.new_monthly_gross = salary;
    }
    return payload;
  }

  function approveFromDrawer() {
    if (!state.activeQueueId) return;
    var payload = buildPromotionPayload();
    if (payload === null) return;
    openModal(
      "approve",
      state.activeQueueId,
      "Apply this transition to the employee record? This will update HRMS employee data.",
      payload
    );
  }

  function applyTab(tab) {
    state.tab = tab;
    state.typeFilter = "";
    state.sourceType = "";

    if (tab === "snapshots") {
      state.status = "pending";
      state.transitionType = "appraisal_snapshot";
      state.excludeSnapshots = false;
    } else if (tab === "manual") {
      state.status = "pending";
      state.transitionType = "";
      state.sourceType = "manual_hr";
      state.excludeSnapshots = true;
    } else if (tab === "system") {
      state.status = "pending";
      state.transitionType = "";
      state.sourceType = "system";
      state.excludeSnapshots = true;
    } else if (tab === "all") {
      state.status = "all";
      state.transitionType = "";
      state.excludeSnapshots = false;
    } else {
      state.status = tab;
      state.transitionType = "";
      state.excludeSnapshots = tab === "pending";
    }

    els.tabs.forEach(function (item) { item.classList.toggle("active", item.getAttribute("data-wh-tab") === tab); });
    els.typeFilters.forEach(function (item) { item.classList.toggle("active", item.getAttribute("data-wh-type") === ""); });
    if (els.typeFilterWrap) els.typeFilterWrap.hidden = tab === "snapshots";
    loadQueue();
  }

  function openManualModal() {
    if (!els.manualOverlay) return;
    els.manualOverlay.hidden = false;
    state.manualOpen = true;
    refreshManualFields();
    setTimeout(function () {
      if (els.manualEmployee) els.manualEmployee.focus();
    }, 50);
    if (window.lucide) window.lucide.createIcons();
  }

  function closeManualModal() {
    if (!els.manualOverlay) return;
    els.manualOverlay.hidden = true;
    state.manualOpen = false;
  }

  function refreshManualFields() {
    var type = els.manualType ? els.manualType.value : "";
    root.querySelectorAll("[data-wh-manual-extra]").forEach(function (item) {
      item.hidden = item.getAttribute("data-wh-manual-extra") !== type;
    });
  }

  function submitManualTransition() {
    if (!endpoints.manual_create || !els.manualSubmit) return;
    var type = els.manualType ? els.manualType.value : "";
    var payload = {
      user_id: els.manualEmployee ? els.manualEmployee.value : "",
      transition_type: type,
      effective_date: els.manualEffective ? els.manualEffective.value : "",
      reason: els.manualReason ? els.manualReason.value : "",
      notes: els.manualNotes ? els.manualNotes.value : ""
    };

    if (type === "intern_to_fulltime" && els.manualProbationMonths) {
      payload.probation_months = els.manualProbationMonths.value;
    }
    if (type === "probation_extend" && els.manualExtendedUntil) {
      payload.extended_until = els.manualExtendedUntil.value;
    }
    if (type === "promotion") {
      if (els.manualDesignation) payload.new_designation_id = els.manualDesignation.value;
      if (els.manualSalary) payload.new_monthly_gross = els.manualSalary.value;
    }

    if (!payload.user_id) { toast("Select an employee.", true); return; }
    if (!payload.transition_type) { toast("Select transition type.", true); return; }
    if (!payload.effective_date) { toast("Select effective date.", true); return; }
    if (!payload.reason) { toast("Enter a reason for this manual transition.", true); return; }

    setButtonLoading(els.manualSubmit, true);
    request(endpoints.manual_create, "POST", payload)
      .then(function (res) {
        toast(res.message || "Manual transition created");
        closeManualModal();
        applyTab("manual");
      })
      .catch(function (err) { toast(err.message || "Unable to create manual transition", true); })
      .finally(function () { setButtonLoading(els.manualSubmit, false); });
  }

  if (els.syncBtn) els.syncBtn.addEventListener("click", syncNow);
  if (els.refreshBtn) els.refreshBtn.addEventListener("click", loadQueue);
  if (els.manualOpenBtn) els.manualOpenBtn.addEventListener("click", openManualModal);
  if (els.manualType) els.manualType.addEventListener("change", refreshManualFields);
  if (els.manualSubmit) els.manualSubmit.addEventListener("click", submitManualTransition);
  root.querySelectorAll("[data-wh-manual-close], [data-wh-manual-cancel]").forEach(function (btn) {
    btn.addEventListener("click", closeManualModal);
  });
  if (els.manualOverlay) {
    els.manualOverlay.addEventListener("click", function (event) {
      if (event.target === els.manualOverlay) closeManualModal();
    });
  }
  if (els.periodInput) {
    els.periodInput.addEventListener("change", function () {
      applyPeriod(els.periodInput.value || "", true);
    });
  }
  els.tabs.forEach(function (tab) {
    tab.addEventListener("click", function () { applyTab(tab.getAttribute("data-wh-tab") || "pending"); });
  });
  els.typeFilters.forEach(function (btn) {
    btn.addEventListener("click", function () {
      state.typeFilter = btn.getAttribute("data-wh-type") || "";
      els.typeFilters.forEach(function (item) { item.classList.toggle("active", item === btn); });
      loadQueue();
    });
  });
  if (els.drawerOverlay) {
    els.drawerOverlay.addEventListener("click", function (event) {
      if (event.target === els.drawerOverlay) closeDrawer();
    });
  }
  root.querySelectorAll("[data-wh-drawer-close]").forEach(function (btn) {
    btn.addEventListener("click", closeDrawer);
  });
  if (els.drawerApprove) els.drawerApprove.addEventListener("click", approveFromDrawer);
  if (els.drawerReject) els.drawerReject.addEventListener("click", function () {
    if (state.activeQueueId) promptReject(state.activeQueueId);
  });
  if (els.modalCancel) els.modalCancel.addEventListener("click", closeModal);
  if (els.modalOverlay) {
    els.modalOverlay.addEventListener("click", function (event) {
      if (event.target === els.modalOverlay) closeModal();
    });
  }
  if (els.modalConfirm) {
    els.modalConfirm.addEventListener("click", function () {
      var queueId = state.modalQueueId;
      var action = state.modalAction;
      var payload = state.modalPayload;
      var notes = els.modalNotes ? els.modalNotes.value : "";
      closeModal();
      if (!queueId) return;
      if (action === "approve") {
        approve(queueId, payload);
      } else if (action === "reject") {
        reject(queueId, notes);
      }
    });
  }
  root.addEventListener("click", function (event) {
    var detailBtn = event.target.closest("[data-wh-detail]");
    if (detailBtn) { loadDetail(detailBtn.getAttribute("data-wh-detail")); return; }
    var row = event.target.closest("[data-wh-row]");
    if (row && !event.target.closest("button")) { loadDetail(row.getAttribute("data-wh-row")); return; }
    var approveBtn = event.target.closest("[data-wh-approve]");
    if (approveBtn) { promptApprove(approveBtn.getAttribute("data-wh-approve")); return; }
    var rejectBtn = event.target.closest("[data-wh-reject]");
    if (rejectBtn) promptReject(rejectBtn.getAttribute("data-wh-reject"));
  });
  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
      if (els.manualOverlay && !els.manualOverlay.hidden) closeManualModal();
      else if (els.modalOverlay && !els.modalOverlay.hidden) closeModal();
      else if (els.drawerOverlay && !els.drawerOverlay.hidden) closeDrawer();
    }
  });

  applyPeriod(state.period, false);
  loadQueue();
  if (window.lucide) window.lucide.createIcons();
})();
</script>

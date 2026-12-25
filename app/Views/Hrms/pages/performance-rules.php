<?php
/**
 * Performance rules — Work Hive + Appraisals scoring configuration
 */

if (!function_exists('pr_esc')) {
    function pr_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$rules = is_array($rules ?? null) ? $rules : [];
$defaults = is_array($defaults ?? null) ? $defaults : [];
$periodTypeOptions = is_array($period_type_options ?? null) ? $period_type_options : [];
$tablesReady = !empty($tables_ready);
$endpoints = is_array($endpoints ?? null) ? $endpoints : [];
$workPct = (int) round(((float) ($rules['work_weight'] ?? 0.6)) * 100);
$attPct = (int) round(((float) ($rules['attendance_weight'] ?? 0.4)) * 100);
?>

<section
    class="erp-page performance-rules-page"
    data-performance-rules-page
    data-endpoints="<?= pr_esc(json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>"
>
    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Settings</span>
            <h2 class="erp-page-title">Performance Rules</h2>
            <p class="erp-page-desc">
                Configure combined scoring weights and Work Hive transition thresholds.
                Combined score = <?= (int) $workPct; ?>% work + <?= (int) $attPct; ?>% attendance (when synced).
            </p>
        </div>
        <div class="erp-page-actions">
            <a href="#work-hive" class="erp-btn"><i data-lucide="hexagon"></i> Work Hive</a>
            <a href="#appraisals" class="erp-btn"><i data-lucide="trophy"></i> Appraisals</a>
        </div>
    </header>

    <?php if (!$tablesReady): ?>
        <div class="erp-alert">
            Performance rules table is missing. Run <code>database/hrms_performance_rules_schema.sql</code> on <code>hrms_db</code>.
        </div>
    <?php endif; ?>

    <form class="erp-card" data-pr-form>
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="scale"></i> Combined score weights</h3>
                <p class="erp-card-note">Values are normalised to total 100% on save. Used by Work Hive sync and Appraisals leaderboard.</p>
            </div>
        </div>

        <div class="erp-toolbar" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
            <div class="erp-field">
                <label for="pr-work-weight">Work weight (%)</label>
                <input class="erp-input" id="pr-work-weight" name="work_weight_pct" type="number" min="0" max="100" step="1" value="<?= pr_esc($workPct); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-att-weight">Attendance weight (%)</label>
                <input class="erp-input" id="pr-att-weight" name="attendance_weight_pct" type="number" min="0" max="100" step="1" value="<?= pr_esc($attPct); ?>">
            </div>
        </div>

        <div class="erp-card-head" style="margin-top:1rem;">
            <div>
                <h3 class="erp-card-title"><i data-lucide="git-branch"></i> Work Hive transition thresholds</h3>
                <p class="erp-card-note">Applied when HR clicks Sync on Work Hive for the selected month.</p>
            </div>
        </div>

        <div class="erp-toolbar" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="erp-field">
                <label for="pr-intern-min">Intern conversion min combined</label>
                <input class="erp-input" id="pr-intern-min" name="intern_conversion_min_combined" type="number" min="0" max="100" step="0.1" value="<?= pr_esc($rules['intern_conversion_min_combined'] ?? 70); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-prob-confirm">Probation confirm min combined</label>
                <input class="erp-input" id="pr-prob-confirm" name="probation_confirm_min_combined" type="number" min="0" max="100" step="0.1" value="<?= pr_esc($rules['probation_confirm_min_combined'] ?? 65); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-prob-extend">Probation extend below</label>
                <input class="erp-input" id="pr-prob-extend" name="probation_extend_below" type="number" min="0" max="100" step="0.1" value="<?= pr_esc($rules['probation_extend_below'] ?? 55); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-promotion">Promotion min combined</label>
                <input class="erp-input" id="pr-promotion" name="promotion_min_combined" type="number" min="0" max="100" step="0.1" value="<?= pr_esc($rules['promotion_min_combined'] ?? 80); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-prob-days">Probation due window (days)</label>
                <input class="erp-input" id="pr-prob-days" name="probation_due_days" type="number" min="1" max="90" step="1" value="<?= pr_esc($rules['probation_due_days'] ?? 14); ?>">
            </div>
            <div class="erp-field">
                <label for="pr-intern-months">Intern min tenure (months)</label>
                <input class="erp-input" id="pr-intern-months" name="intern_min_months" type="number" min="1" max="36" step="1" value="<?= pr_esc($rules['intern_min_months'] ?? 3); ?>">
            </div>
        </div>

        <div class="erp-card-head" style="margin-top:1rem;">
            <div>
                <h3 class="erp-card-title"><i data-lucide="calendar-range"></i> Appraisals default cycle</h3>
                <p class="erp-card-note">Used when opening Appraisals without filter query params.</p>
            </div>
        </div>

        <div class="erp-toolbar" style="grid-template-columns: minmax(0, 280px);">
            <div class="erp-field">
                <label for="pr-default-period">Default period type</label>
                <select class="erp-select" id="pr-default-period" name="default_appraisal_period_type">
                    <?php foreach ($periodTypeOptions as $value => $label): ?>
                        <option value="<?= pr_esc($value); ?>" <?= (($rules['default_appraisal_period_type'] ?? 'monthly') === $value) ? 'selected' : ''; ?>><?= pr_esc($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="erp-page-actions" style="justify-content:flex-end;margin-top:1rem;">
            <button type="button" class="erp-btn" data-pr-reset>Reset to defaults</button>
            <button type="submit" class="erp-btn primary" data-pr-save><i data-lucide="save"></i> Save rules</button>
        </div>
    </form>

    <div class="erp-toast" data-pr-toast aria-live="polite"></div>
</section>

<script>
(function () {
  "use strict";

  var root = document.querySelector("[data-performance-rules-page]");
  if (!root || root.dataset.ready === "1") return;
  root.dataset.ready = "1";

  var endpoints = {};
  try {
    endpoints = JSON.parse(root.getAttribute("data-endpoints") || "{}");
  } catch (e) {
    endpoints = {};
  }

  var form = root.querySelector("[data-pr-form]");
  var toastEl = root.querySelector("[data-pr-toast]");
  var saveBtn = root.querySelector("[data-pr-save]");
  var resetBtn = root.querySelector("[data-pr-reset]");

  function toast(message, isError) {
    if (!toastEl) return;
    toastEl.textContent = message || "";
    toastEl.classList.toggle("error", !!isError);
    toastEl.classList.add("show");
    clearTimeout(root.__prToastTimer);
    root.__prToastTimer = setTimeout(function () {
      toastEl.classList.remove("show");
    }, 2800);
  }

  function collectPayload() {
    var workPct = parseFloat((root.querySelector('[name="work_weight_pct"]') || {}).value || "60");
    var attPct = parseFloat((root.querySelector('[name="attendance_weight_pct"]') || {}).value || "40");
    var sum = workPct + attPct;
    if (sum <= 0) {
      workPct = 60;
      attPct = 40;
      sum = 100;
    }

    return {
      work_weight: workPct / sum,
      attendance_weight: attPct / sum,
      intern_conversion_min_combined: (root.querySelector('[name="intern_conversion_min_combined"]') || {}).value,
      probation_confirm_min_combined: (root.querySelector('[name="probation_confirm_min_combined"]') || {}).value,
      probation_extend_below: (root.querySelector('[name="probation_extend_below"]') || {}).value,
      promotion_min_combined: (root.querySelector('[name="promotion_min_combined"]') || {}).value,
      probation_due_days: (root.querySelector('[name="probation_due_days"]') || {}).value,
      intern_min_months: (root.querySelector('[name="intern_min_months"]') || {}).value,
      default_appraisal_period_type: (root.querySelector('[name="default_appraisal_period_type"]') || {}).value
    };
  }

  function saveRules(event) {
    if (event) event.preventDefault();
    if (!endpoints.save) return;

    if (saveBtn) {
      saveBtn.disabled = true;
      saveBtn.textContent = "Saving...";
    }

    fetch(endpoints.save, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json"
      },
      body: JSON.stringify(collectPayload())
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (!json || json.success === false) throw new Error((json && json.message) || "Save failed");
        toast(json.message || "Performance rules saved.");
        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
          window.HRMS_ADMIN.renderCurrentRoute();
        }
      })
      .catch(function (err) { toast(err.message || "Save failed", true); })
      .finally(function () {
        if (saveBtn) {
          saveBtn.disabled = false;
          saveBtn.innerHTML = '<i data-lucide="save"></i> Save rules';
          if (window.lucide) window.lucide.createIcons();
        }
      });
  }

  if (form) form.addEventListener("submit", saveRules);
  if (resetBtn) {
    resetBtn.addEventListener("click", function () {
      var work = root.querySelector('[name="work_weight_pct"]');
      var att = root.querySelector('[name="attendance_weight_pct"]');
      if (work) work.value = "60";
      if (att) att.value = "40";
      var fields = [
        ["intern_conversion_min_combined", "70"],
        ["probation_confirm_min_combined", "65"],
        ["probation_extend_below", "55"],
        ["promotion_min_combined", "80"],
        ["probation_due_days", "14"],
        ["intern_min_months", "3"]
      ];
      fields.forEach(function (pair) {
        var el = root.querySelector('[name="' + pair[0] + '"]');
        if (el) el.value = pair[1];
      });
      var period = root.querySelector('[name="default_appraisal_period_type"]');
      if (period) period.value = "monthly";
    });
  }

  if (window.lucide) window.lucide.createIcons();
})();
</script>

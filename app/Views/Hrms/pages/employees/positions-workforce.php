<?php
/**
 * Positions & Workforce — premium operational workspace over V1 services.
 * Recruitment remains on the legacy source until an explicit later cutover.
 */
if (!function_exists('esc')) {
    function esc($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
$source_label = isset($source_label) ? (string) $source_label : '';
$positions = isset($positions) && is_array($positions) ? $positions : array();
$vacancies = isset($vacancies) && is_array($vacancies) ? $vacancies : array();
$org_units = isset($org_units) && is_array($org_units) ? $org_units : array();
$designations = isset($designations) && is_array($designations) ? $designations : array();
$parity = isset($parity) && is_array($parity) ? $parity : array();
$bootstrap = isset($bootstrap) && is_array($bootstrap) ? $bootstrap : array();
$recruitment_link = isset($recruitment_link) && is_array($recruitment_link) ? $recruitment_link : array();
$api_base = isset($api_base) ? (string) $api_base : (function_exists('site_url') ? site_url('hrms/admin/employees/positions-workforce') : '/hrms/admin/employees/positions-workforce');
$recHash = isset($recruitment_link['hash']) ? (string) $recruitment_link['hash'] : 'recruitment-hiring-jobs';
$counts = isset($bootstrap['counts']) && is_array($bootstrap['counts']) ? $bootstrap['counts'] : array();
$authority = isset($authority) && is_array($authority) ? $authority : array();
$authority_banner = isset($authority_banner) ? (string) $authority_banner : (string) ($authority['banner'] ?? 'Position workforce is in reconciliation mode.');
$readiness = isset($readiness) && is_array($readiness) ? $readiness : (isset($authority['readiness']) && is_array($authority['readiness']) ? $authority['readiness'] : array());
$parity_view = isset($parity_view) && is_array($parity_view) ? $parity_view : array();
$mapping_issues = isset($mapping_issues) && is_array($mapping_issues) ? $mapping_issues : array();
$positions_list_json = htmlspecialchars(json_encode(array_map(function ($p) {
    return array('id' => (int) ($p['id'] ?? 0), 'label' => trim((string) (($p['position_code'] ?? '') . ' — ' . ($p['position_name'] ?? ''))));
}, $positions)), ENT_QUOTES, 'UTF-8');
$authorityKey = (string) ($authority['authority_source'] ?? 'legacy_headcount');
$isPositionsAuthority = $authorityKey === 'positions';
$readinessStatus = strtoupper((string) ($readiness['status'] ?? 'NOT_READY'));
$positionCount = count($positions);
$approvedTotal = (int) ($parity['new_approved_seats'] ?? 0);
$filledTotal = (int) ($parity['current_filled'] ?? 0);
$vacantTotal = (int) ($parity['current_vacant'] ?? 0);
$fillRate = $approvedTotal > 0 ? (int) round(($filledTotal / $approvedTotal) * 100) : 0;
$initialPositionId = !empty($positions) && is_array($positions[0]) ? (int) ($positions[0]['id'] ?? 0) : 0;
$mappingIssueCount = count($mapping_issues);
$employee_readiness = isset($readiness['employee_readiness']) && is_array($readiness['employee_readiness'])
    ? $readiness['employee_readiness']
    : array();
$employee_readiness_rows = isset($employee_readiness['employees']) && is_array($employee_readiness['employees'])
    ? $employee_readiness['employees']
    : array();
$employee_readiness_summary = isset($employee_readiness['summary']) && is_array($employee_readiness['summary'])
    ? $employee_readiness['summary']
    : array();
$employee_readiness_recruitment_blockers = isset($employee_readiness['recruitment_blockers']) && is_array($employee_readiness['recruitment_blockers'])
    ? $employee_readiness['recruitment_blockers']
    : array();
$plans = isset($plans) && is_array($plans) ? $plans : array();
$activePlanCount = 0;
foreach ($plans as $planRow) {
    if (!is_array($planRow)) {
        continue;
    }
    if ((string) ($planRow['status'] ?? '') === 'active') {
        $activePlanCount++;
    }
}
$overviewPositions = $positions;
usort($overviewPositions, function ($a, $b) {
    $va = (int) (is_array($a) ? ($a['vacant_count'] ?? 0) : 0);
    $vb = (int) (is_array($b) ? ($b['vacant_count'] ?? 0) : 0);
    if ($va === $vb) {
        $na = (string) (is_array($a) ? ($a['position_name'] ?? '') : '');
        $nb = (string) (is_array($b) ? ($b['position_name'] ?? '') : '');
        return strcasecmp($na, $nb);
    }
    return $vb - $va;
});
$orgUnitGroups = array(
    'department' => array('label' => 'Departments (preferred)', 'rows' => array()),
    'division' => array('label' => 'Divisions', 'rows' => array()),
    'other' => array('label' => 'Other units', 'rows' => array()),
);
foreach ($org_units as $ou) {
    if (!is_array($ou)) {
        continue;
    }
    $type = strtolower((string) ($ou['unit_type'] ?? ''));
    if ($type === 'department') {
        $orgUnitGroups['department']['rows'][] = $ou;
    } elseif ($type === 'division') {
        $orgUnitGroups['division']['rows'][] = $ou;
    } else {
        $orgUnitGroups['other']['rows'][] = $ou;
    }
}
$recruitmentBannerHint = $isPositionsAuthority
    ? 'Approved seats and vacancies are the workforce capacity model. Recruitment continues on its existing planning source until its separate cutover is approved.'
    : 'Positions and approved seats are the workforce capacity model. Recruitment still uses its existing headcount planning source during the migration period.';
?>
<section class="erp-page employees-workforce-page" data-api-base="<?= esc($api_base) ?>" data-positions="<?= $positions_list_json ?>" data-initial-position="<?= $initialPositionId ?>">
  <header class="erp-page-hero wf-header">
    <div class="erp-page-hero-copy wf-title-wrap">
      <span class="wf-title-icon"><i data-lucide="briefcase-business"></i></span>
      <div class="wf-title-copy">
        <span class="erp-page-eyebrow">Employees</span>
        <h1 class="erp-page-title">Positions &amp; Workforce</h1>
        <p class="erp-page-desc">Manage organizational roles, approved workforce capacity, seat occupancy, and the vacancies created when approved seats are unfilled.</p>
      </div>
    </div>
    <div class="erp-page-actions wf-header-actions">
      <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfReloadBtn"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
      <button type="button" class="erp-btn primary wf-btn wf-btn-primary" id="wfAddPositionBtn"><i data-lucide="plus"></i><span>Add position</span></button>
    </div>
  </header>

  <section class="erp-kpi-grid wf-kpis" aria-label="Workforce summary">
    <article class="erp-kpi wf-kpi"><div class="wf-kpi-copy"><span class="erp-kpi-label">Positions</span><strong class="erp-kpi-value"><?= $positionCount ?></strong><span class="erp-kpi-note wf-kpi-note">Approved organizational roles</span></div><span class="wf-kpi-icon purple"><i data-lucide="briefcase"></i></span></article>
    <article class="erp-kpi wf-kpi"><div class="wf-kpi-copy"><span class="erp-kpi-label">Approved seats</span><strong class="erp-kpi-value"><?= $approvedTotal ?></strong><span class="erp-kpi-note wf-kpi-note">Authorized workforce capacity</span></div><span class="wf-kpi-icon blue"><i data-lucide="armchair"></i></span></article>
    <article class="erp-kpi wf-kpi"><div class="wf-kpi-copy"><span class="erp-kpi-label">Filled</span><strong class="erp-kpi-value"><?= $filledTotal ?></strong><span class="erp-kpi-note wf-kpi-note"><?= $fillRate ?>% current fill rate</span></div><span class="wf-kpi-icon green"><i data-lucide="user-check"></i></span></article>
    <article class="erp-kpi wf-kpi"><div class="wf-kpi-copy"><span class="erp-kpi-label">Vacant</span><strong class="erp-kpi-value"><?= $vacantTotal ?></strong><span class="erp-kpi-note wf-kpi-note">Approved seats without an occupant</span></div><span class="wf-kpi-icon orange"><i data-lucide="user-round-plus"></i></span></article>
  </section>

  <section class="erp-card wf-foundation-strip" aria-label="Workforce model">
    <div class="wf-foundation-main">
      <span class="wf-foundation-icon"><i data-lucide="workflow"></i></span>
      <div>
        <strong>Workforce capacity is anchored to Organization</strong>
        <span>Organization unit → Position → Approved seat → Employee assignment. An approved seat with no active employee assignment becomes a vacancy automatically.</span>
      </div>
    </div>
    <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfOpenOrganizationBtn"><i data-lucide="network"></i><span>Open Organization</span></button>
  </section>

  <section class="wf-shell">
    <nav class="erp-tabs wf-tabs" role="tablist" aria-label="Positions and workforce sections">
      <button type="button" class="erp-tab wf-tab is-active" data-tab="overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></button>
      <button type="button" class="erp-tab wf-tab" data-tab="positions"><i data-lucide="briefcase"></i><span>Positions</span></button>
      <button type="button" class="erp-tab wf-tab" data-tab="seats"><i data-lucide="rows-3"></i><span>Headcount &amp; Seats</span></button>
      <button type="button" class="erp-tab wf-tab" data-tab="vacancies"><i data-lucide="user-round-search"></i><span>Vacancies</span></button>
    </nav>

    <section class="wf-panel is-active" data-panel="overview">
      <div class="wf-overview-layout">
        <article class="erp-card wf-overview-main">
          <div class="wf-panel-head">
            <div><h3>Workforce by position</h3><p>Positions with open seats appear first. Select a position to review its approved capacity, filled seats, and current vacancies.</p></div>
            <div class="wf-panel-head-actions">
              <button type="button" class="erp-btn wf-btn wf-btn-secondary" data-go-tab="vacancies"><i data-lucide="user-round-search"></i><span>View vacancies</span></button>
              <button type="button" class="erp-btn wf-btn wf-btn-secondary" data-go-tab="positions"><i data-lucide="briefcase"></i><span>Manage positions</span></button>
            </div>
          </div>
          <div class="wf-overview-list" id="wfOverviewPositions">
            <?php if (empty($overviewPositions)): ?>
              <div class="wf-empty-compact"><i data-lucide="briefcase"></i><strong>No approved positions yet</strong><span>Create the first position after the organization structure is ready.</span></div>
            <?php else: foreach ($overviewPositions as $p): if (!is_array($p)) continue; $ovVacant = (int) ($p['vacant_count'] ?? 0); ?>
              <button type="button" class="wf-overview-row<?= $ovVacant > 0 ? ' has-vacancy' : '' ?>" data-overview-position="<?= (int) ($p['id'] ?? 0) ?>">
                <span class="wf-overview-position"><strong><?= esc($p['position_name'] ?? '') ?></strong><small><?= esc(($p['position_code'] ?? '') . ' · ' . ($p['org_unit_name'] ?? 'Unassigned unit')) ?></small></span>
                <span class="wf-overview-numbers"><span><small>Approved</small><strong><?= (int) ($p['approved_headcount'] ?? 0) ?></strong></span><span><small>Filled</small><strong><?= (int) ($p['filled_count'] ?? 0) ?></strong></span><span class="<?= $ovVacant > 0 ? 'is-vacant' : '' ?>"><small>Vacant</small><strong><?= $ovVacant ?></strong></span></span>
                <i data-lucide="chevron-right"></i>
              </button>
            <?php endforeach; endif; ?>
          </div>
        </article>

        <aside class="wf-overview-side">
          <article class="erp-card wf-side-card">
            <div class="wf-card-head"><span class="wf-card-icon"><i data-lucide="circle-gauge"></i></span><div><h3>Capacity health</h3><p>Current workforce capacity at a glance.</p></div></div>
            <div class="wf-metric-row"><span>Approved capacity</span><strong id="wfKpiApproved"><?= $approvedTotal ?></strong></div>
            <div class="wf-metric-row"><span>Filled seats</span><strong id="wfKpiFilled"><?= $filledTotal ?></strong></div>
            <div class="wf-metric-row"><span>Current vacancies</span><strong id="wfKpiVacant"><?= $vacantTotal ?></strong></div>
            <div class="wf-metric-row"><span>Positions</span><strong><?= $positionCount ?></strong></div>
            <div class="wf-metric-row"><span>Fill rate</span><strong id="wfKpiFillRate"><?= $fillRate ?>%</strong></div>
          </article>

          <article class="erp-card wf-side-card wf-model-card">
            <div class="wf-card-head"><span class="wf-card-icon"><i data-lucide="route"></i></span><div><h3>How workforce capacity works</h3><p>The normal workflow is intentionally simple.</p></div></div>
            <ol class="wf-howto-list">
              <li><strong>Position</strong> defines a role inside an organization unit.</li>
              <li><strong>Approved headcount</strong> determines how many seats that role may have.</li>
              <li><strong>Employee assignment</strong> fills a seat; an unoccupied approved seat is a vacancy.</li>
            </ol>
            <div class="wf-rule-flow"><span>Organization</span><i data-lucide="chevron-right"></i><span>Position</span><i data-lucide="chevron-right"></i><span>Seat</span><i data-lucide="chevron-right"></i><span>Vacancy</span></div>
            <button type="button" class="wf-btn wf-btn-secondary wf-full-btn" data-go-tab="seats"><i data-lucide="rows-3"></i><span>Manage headcount &amp; seats</span></button>
          </article>

          <?php if ($mappingIssueCount > 0 || $readinessStatus !== 'READY'): ?>
          <article class="erp-card wf-side-card wf-attention-card">
            <div class="wf-card-head"><span class="wf-card-icon"><i data-lucide="triangle-alert"></i></span><div><h3>Needs attention</h3><p>Data or migration issues that need administrator review.</p></div></div>
            <div class="wf-metric-row"><span>Readiness</span><strong><?= esc($readiness['status'] ?? '—') ?></strong></div>
            <div class="wf-metric-row"><span>Blockers</span><strong><?= (int) ($readiness['blocker_count'] ?? 0) ?></strong></div>
            <div class="wf-metric-row"><span>Mapping issues</span><strong><?= $mappingIssueCount ?></strong></div>
            <button type="button" class="wf-text-btn" data-open-admin="readiness">Review data readiness <i data-lucide="arrow-right"></i></button>
          </article>
          <?php endif; ?>
        </aside>
      </div>
    </section>

    <section class="wf-panel" data-panel="positions" hidden>
      <div class="wf-panel-head"><div><h3>Positions</h3><p>Approved organizational roles. Select a position to inspect capacity, reporting, and placement without opening an edit form.</p></div><span class="wf-count-label" id="wfPositionCount"><?= count($positions) ?> position<?= count($positions)===1?'':'s' ?></span></div>
      <div class="wf-position-workspace">
        <section class="erp-card wf-position-list-card">
          <div class="wf-toolbar">
            <label class="wf-search"><i data-lucide="search"></i><input type="search" id="wfPosSearch" placeholder="Search position, code, org unit, or designation"></label>
            <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfPosRefresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
          </div>
          <div class="erp-table-wrap table-wrap wf-position-table-wrap"><table class="erp-table data-table" id="wfPositionsTable"><thead><tr><th>Position</th><th>Org Unit</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody id="wfPositionsBody">
          <?php if (empty($positions)): ?><tr><td colspan="5" class="empty-state">No positions yet. Add a position after the organization structure is ready.</td></tr>
          <?php else: foreach ($positions as $p): if (!is_array($p)) continue; $status=(string)($p['status']??'active'); ?>
            <tr data-id="<?= (int)($p['id']??0) ?>"><td><strong><?= esc($p['position_name']??'') ?></strong><div class="muted"><?= esc(($p['position_code']??'') . (($p['designation_name']??'')!=='' ? ' · '.($p['designation_name']??'') : '')) ?></div></td><td><?= esc($p['org_unit_name']??'—') ?></td><td><strong><?= (int)($p['filled_count']??0) ?>/<?= (int)($p['approved_headcount']??0) ?></strong><div class="muted"><?= (int)($p['vacant_count']??0) ?> vacant</div></td><td><span class="wf-chip <?= $status==='active'?'is-ready':'is-neutral' ?>"><?= esc($status) ?></span></td><td class="row-actions"><button type="button" data-act="view">View</button><button type="button" data-act="edit">Edit</button><button type="button" data-act="seats">Seats</button></td></tr>
          <?php endforeach; endif; ?></tbody></table></div>
        </section>

        <aside class="erp-card wf-position-inspector" id="wfPositionInspector" data-position-id="">
          <div class="wf-inspector-empty" id="wfInspectorEmpty"><i data-lucide="panel-right-open"></i><strong>Select a position</strong><span>Choose a row to review its organization placement, capacity, reporting line, and available actions.</span></div>
          <div class="wf-inspector-content" id="wfInspectorContent" hidden>
            <div class="wf-inspector-head"><div><span>Selected position</span><h3 id="wfInspectorName">—</h3><p id="wfInspectorCode">—</p></div><span class="wf-chip is-neutral" id="wfInspectorStatus">—</span></div>
            <div class="wf-inspector-kpis"><div><small>Approved</small><strong id="wfInspectorApproved">0</strong></div><div><small>Filled</small><strong id="wfInspectorFilled">0</strong></div><div><small>Vacant</small><strong id="wfInspectorVacant">0</strong></div></div>
            <div class="wf-inspector-section"><h4>Organization placement</h4><dl class="wf-detail-list"><div><dt>Org Unit</dt><dd id="wfInspectorOrg">—</dd></div><div><dt>Designation</dt><dd id="wfInspectorDesig">—</dd></div><div><dt>Reports To</dt><dd id="wfInspectorReports">—</dd></div><div><dt>Branch</dt><dd id="wfInspectorBranch">—</dd></div></dl></div>
            <div class="wf-inspector-section"><h4>Position details</h4><dl class="wf-detail-list"><div><dt>Employment Type</dt><dd id="wfInspectorEmployment">—</dd></div><div><dt>Level / Grade</dt><dd id="wfInspectorGrade">—</dd></div><div class="is-wide"><dt>Description</dt><dd id="wfInspectorDescription">—</dd></div></dl></div>
            <div class="wf-inspector-actions">
              <button type="button" class="erp-btn primary wf-btn wf-btn-primary" id="wfInspectorAddVacancy"><i data-lucide="user-round-plus"></i><span>Add approved seat</span></button>
              <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfInspectorSeats"><i data-lucide="rows-3"></i><span>Manage seats</span></button>
              <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfInspectorStatusBtn"><i data-lucide="snowflake"></i><span>Freeze</span></button>
              <button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfInspectorEdit"><i data-lucide="pencil"></i><span>Edit position</span></button>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <section class="wf-panel" data-panel="seats" hidden>
      <div class="wf-panel-head"><div><h3>Headcount &amp; Seats</h3><p>Approved headcount is the authorized capacity for a position. HRMS represents each approved slot as an individual seat so occupancy and vacancies remain explicit.</p></div></div>
      <div class="wf-vacancy-note"><i data-lucide="info"></i><span><strong>Headcount rule:</strong> increase approved headcount only after the additional capacity is authorized. HRMS creates the required seat automatically; it remains vacant until an employee is assigned.</span></div>
      <div class="wf-toolbar wf-toolbar-wrap">
        <label class="wf-control"><span>Position</span><select id="wfSeatPosition"><option value="">Select position…</option><?php foreach($positions as $p): if(!is_array($p))continue; ?><option value="<?= (int)($p['id']??0) ?>"><?= esc(($p['position_code']??'').' — '.($p['position_name']??'')) ?></option><?php endforeach; ?></select></label>
        <label class="wf-control wf-small-control"><span>Approved headcount</span><input type="number" id="wfApprovedInput" min="0" value="0"></label>
        <button type="button" class="wf-btn wf-btn-secondary wf-align-end" id="wfAddOneVacancy"><i data-lucide="user-round-plus"></i><span>Add approved seat</span></button>
        <button type="button" class="wf-btn wf-btn-primary wf-align-end" id="wfAdjustHeadcount"><i data-lucide="sliders-horizontal"></i><span>Apply headcount</span></button>
      </div>
      <div id="wfSeatSummary" class="wf-seat-summary"></div>
      <div class="erp-table-wrap table-wrap"><table class="erp-table data-table"><thead><tr><th>Seat Code</th><th>Employee</th><th>Occupancy</th><th>Control Status</th><th>Actions</th></tr></thead><tbody id="wfSeatsBody"><tr><td colspan="5" class="empty-state">Select a position to load its seats.</td></tr></tbody></table></div>
    </section>

    <section class="wf-panel" data-panel="vacancies" hidden>
      <div class="wf-panel-head">
        <div><h3>Vacancies</h3><p>Approved seats that currently have no active primary employee assignment. Vacancies are derived from seat occupancy; they are not maintained as a separate headcount record.</p></div>
        <div class="wf-panel-head-actions">
          <span class="wf-count-label" id="wfVacancyCount"><?= count($vacancies) ?> current vacanc<?= count($vacancies)===1?'y':'ies' ?></span>
          <button type="button" class="erp-btn primary wf-btn wf-btn-primary" id="wfVacanciesCreateBtn"><i data-lucide="user-round-plus"></i><span>Add approved seat</span></button>
        </div>
      </div>
      <div class="wf-vacancy-note"><i data-lucide="info"></i><span>These vacancies are operational workforce gaps. Recruitment continues on its existing planning source during the current transition; migration controls are kept under Advanced workforce administration.</span></div>
      <div class="erp-table-wrap table-wrap wf-vacancy-table-wrap"><table class="erp-table data-table"><thead><tr><th>Seat</th><th>Position</th><th>Control Status</th><th>Effective From</th><th>Actions</th></tr></thead><tbody id="wfVacanciesBody"><?php if(empty($vacancies)): ?><tr><td colspan="5" class="empty-state wf-empty-action"><div class="wf-empty-compact"><i data-lucide="user-round-search"></i><strong>No vacant seats yet</strong><span>Every approved seat is currently filled. Add approved capacity to a position; every new unoccupied seat appears here automatically.</span><button type="button" class="erp-btn primary wf-btn wf-btn-primary" data-create-vacancy-inline><i data-lucide="user-round-plus"></i><span>Add approved seat</span></button></div></td></tr><?php else: foreach($vacancies as $v): if(!is_array($v))continue; ?><tr><td><strong><?= esc($v['seat_code']??'') ?></strong></td><td><?= esc(($v['position_code']??'').' — '.($v['position_name']??'')) ?></td><td><span class="wf-chip is-neutral"><?= esc($v['control_status']??'') ?></span></td><td><?= esc($v['effective_from']??'—') ?></td><td class="row-actions"><?php if(!empty($v['position_id'])): ?><button type="button" data-vacancy-seats="<?= (int)$v['position_id'] ?>">Manage seats</button><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
    </section>


  </section>

  <details class="wf-admin-tools">
    <summary><span class="wf-admin-summary-icon"><i data-lucide="shield-cog"></i></span><span><strong>Advanced workforce administration</strong><small>Migration and data-quality tools for administrators. Routine position and headcount work stays above.</small></span><i data-lucide="chevron-down" class="wf-admin-chevron"></i></summary>
    <section class="wf-admin-body">
      <div class="wf-subtabs" role="tablist" aria-label="Advanced workforce administration"><button type="button" class="wf-subtab is-active" data-sub="readiness">Employee Readiness</button><button type="button" class="wf-subtab" data-sub="recon">Reconciliation</button><button type="button" class="wf-subtab" data-sub="mapping">Mapping Issues</button><button type="button" class="wf-subtab" data-sub="authority">Authority Status</button><button type="button" class="wf-subtab" data-sub="bootstrap">Bootstrap Classes</button></div>
      <section class="wf-subpanel is-active" data-subpanel="readiness">
      <div class="wf-panel-head"><div><h3>Employee Master readiness</h3><p>Read-only classification of verified identities, organization placement, positions, seats, and legacy cleanup dependencies.</p></div><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfReadinessRefresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button></div>
      <div class="wf-readiness-kpis" id="wfReadinessKpis">
        <article title="Employee accounts that are currently employed and are not seeded demo/test data."><small>Approved real active employees</small><strong data-readiness-kpi="approved_active_employees"><?= (int)($employee_readiness_summary['approved_active_employees']??0) ?></strong></article>
        <article title="Approved active employees with a complete eFactor and ERP identity link."><small>Verified active identities</small><strong data-readiness-kpi="verified_active_identities"><?= (int)($employee_readiness_summary['verified_active_identities']??0) ?></strong></article>
        <article title="Active primary Employee Position Assignments held by approved active employees."><small>Authoritative assignments</small><strong data-readiness-kpi="authoritative_assignments"><?= (int)($employee_readiness_summary['authoritative_assignments']??0) ?></strong></article>
        <article title="Approved active employees with a verified identity and exactly one valid active primary seat."><small>Ready</small><strong data-readiness-kpi="ready_employees"><?= (int)($employee_readiness_summary['ready_employees']??0) ?></strong></article>
        <article title="Approved active employees with no approved organization unit, or mapped through an inactive unit."><small>Requiring organization mapping</small><strong data-readiness-kpi="organization_mapping_required"><?= (int)($employee_readiness_summary['organization_mapping_required']??0) ?></strong></article>
        <article title="Approved active employees with a clean organization mapping but no approved seat."><small>Requiring position / seat</small><strong data-readiness-kpi="position_seat_required"><?= (int)($employee_readiness_summary['position_seat_required']??0) ?></strong></article>
        <article title="Approved active employees held for an explicit owner decision."><small>Manual review</small><strong data-readiness-kpi="manual_review"><?= (int)($employee_readiness_summary['manual_review']??0) ?></strong></article>
        <article title="Seeded demo/test records. Excluded from every workforce KPI."><small>Quarantined demo / test</small><strong data-readiness-kpi="quarantined_demo_test"><?= (int)($employee_readiness_summary['quarantined_demo_test']??0) ?></strong></article>
        <article title="One eFactor or ERP identity linked to more than one HRMS record."><small>Identity conflicts</small><strong data-readiness-kpi="identity_conflicts"><?= (int)($employee_readiness_summary['identity_conflicts']??0) ?></strong></article>
        <article title="Active approved seats under an active position and active unit with no occupant."><small>Vacant approved seats</small><strong data-readiness-kpi="vacant_approved_seats"><?= (int)($employee_readiness_summary['vacant_approved_seats']??0) ?></strong></article>
        <article title="Conditions that still block Recruitment from consuming seat vacancies."><small>Recruitment blockers</small><strong data-readiness-kpi="recruitment_blocker_count"><?= count($employee_readiness_recruitment_blockers) ?></strong></article>
      </div>
      <div class="wf-toolbar wf-readiness-toolbar">
        <label class="wf-search"><i data-lucide="search"></i><input type="search" id="wfReadinessSearch" placeholder="Search employee, code, department, position…"></label>
        <label class="wf-control wf-small-control"><span>Scope</span><select id="wfReadinessScope"><option value="active_workforce" selected>Active workforce</option><option value="all">All records</option></select></label>
        <label class="wf-control wf-small-control"><span>Classification</span><select id="wfReadinessClass"><option value="">All classifications</option><option value="ready">Ready</option><option value="mapping_required">Mapping Required</option><option value="seat_required">Seat Required</option><option value="manual_review">Manual Review</option><option value="identity_conflict">Identity Conflict</option><option value="demo_test">Demo / Test</option><option value="historical">Historical</option><option value="non_employee">Administrative Account</option></select></label>
        <span class="wf-count-label" id="wfReadinessCount"><?= count($employee_readiness_rows) ?> record<?= count($employee_readiness_rows)===1?'':'s' ?></span>
      </div>
      <?php if (!empty($employee_readiness_recruitment_blockers)): ?>
      <div class="wf-vacancy-note wf-readiness-recruitment" id="wfReadinessRecruitment"><i data-lucide="git-pull-request-closed"></i><span><strong>Recruitment integration blockers:</strong> <?= esc(implode(' ', array_map(function ($b) { return is_array($b) ? (string) ($b['message'] ?? '') : ''; }, $employee_readiness_recruitment_blockers))) ?></span></div>
      <?php endif; ?>
      <div class="wf-vacancy-note"><i data-lucide="shield-alert"></i><span>This table does not delete, deactivate, or auto-assign employees. Use it to approve the real workforce before applying the guarded legacy cleanup SQL.</span></div>
      <div class="table-wrap wf-readiness-table-wrap"><table class="data-table"><thead><tr><th>Employee</th><th>Identity</th><th>Compatibility mirror</th><th>Authoritative assignment</th><th>Classification</th><th>Recommended action</th></tr></thead><tbody id="wfReadinessBody"><?php if(empty($employee_readiness_rows)): ?><tr><td colspan="6" class="empty-state">No employee readiness data is available.</td></tr><?php else: foreach($employee_readiness_rows as $er): if(!is_array($er))continue; $cls=(string)($er['classification']??'MANUAL_REVIEW'); $grp=(string)($er['filter_group']??'manual_review'); $chip=$cls==='READY'?'is-ready':(in_array($cls,array('DEMO_TEST','HISTORICAL','NON_EMPLOYEE'),true)?'is-neutral':'is-warning'); ?><tr data-readiness-class="<?= esc($cls) ?>" data-readiness-group="<?= esc($grp) ?>" data-readiness-workforce="<?= !empty($er['in_active_workforce'])?'1':'0' ?>" data-readiness-search="<?= esc(strtolower(trim((string)($er['employee_name']??'').' '.(string)($er['employee_code']??'').' '.(string)($er['legacy_department']??'').' '.(string)($er['legacy_designation']??'').' '.(string)($er['org_unit_name']??'').' '.(string)($er['position_name']??'')))) ?>"><td><strong><?= esc($er['employee_name']??'') ?></strong><div class="muted">#<?= (int)($er['employee_id']??0) ?> · <?= esc($er['employee_code']??'') ?> · <?= esc($er['employment_status']??'') ?></div></td><td><span class="wf-chip <?= ($er['identity_status']??'')==='verified'?'is-ready':'is-warning' ?>"><?= esc($er['identity_status']??'') ?></span><div class="muted">ERP <?= (int)($er['erp_user_id']??0) ?> · eFactor <?= (int)($er['factor_user_id']??0) ?></div></td><td><strong class="<?= !empty($er['legacy_department_is_historical'])?'wf-legacy-historical':'' ?>"><?= esc($er['legacy_department']??'Not Assigned') ?></strong><div class="muted"><?= esc($er['legacy_designation']??'Not Assigned') ?></div></td><td><strong><?= esc($er['position_name']??'Position not assigned') ?></strong><div class="muted"><?= esc(($er['org_unit_name']??'Organization unit not assigned').' · '.($er['seat_code']??'Seat not assigned')) ?></div></td><td><span class="wf-chip <?= esc($chip) ?>"><?= esc(str_replace('_',' ',strtolower($cls))) ?></span><div class="muted"><?= esc($er['message']??'') ?></div></td><td><?= esc($er['recommended_action']??'') ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
      </section>
      <div class="wf-subpanel" data-subpanel="recon" hidden><div class="wf-admin-panel-head"><div><h4>Legacy vs position reconciliation</h4><p>Technical parity view used before any future authority cutover.</p></div><div class="wf-control-actions"><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfBootstrapBtn"><i data-lucide="list-checks"></i><span>Run mapping review</span></button><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfReconRefresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button></div></div><div class="erp-table-wrap table-wrap"><table class="erp-table data-table"><thead><tr><th>Position / Group</th><th>Legacy Plan</th><th>New Approved</th><th>Filled</th><th>Vacant</th><th>Difference</th><th>Status</th></tr></thead><tbody id="wfReconBody"><?php if(empty($parity_view)): ?><tr><td colspan="7" class="empty-state">No reconciliation rows yet.</td></tr><?php else: foreach(array_slice($parity_view,0,200) as $pv): if(!is_array($pv))continue; ?><tr><td><?= esc($pv['position_group']??'') ?></td><td><?= $pv['legacy_plan']===null?'—':(int)$pv['legacy_plan'] ?></td><td><?= (int)($pv['new_approved']??0) ?></td><td><?= (int)($pv['filled']??0) ?></td><td><?= (int)($pv['vacant']??0) ?></td><td><?= $pv['difference']===null?'—':(int)$pv['difference'] ?></td><td><span class="wf-chip is-neutral"><?= esc($pv['status']??'') ?></span></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
      <div class="wf-subpanel" data-subpanel="mapping" hidden><div class="wf-mini-kpis" id="wfMigCounts"><?php foreach(array('AUTO_MAPPED','NEEDS_REVIEW','AMBIGUOUS','OVER_CAPACITY','NO_POSITION_MATCH','SKIPPED') as $k): ?><div><span><?= esc(str_replace('_',' ',$k)) ?></span><strong data-c="<?= esc($k) ?>"><?= (int)($counts[$k]??0) ?></strong></div><?php endforeach; ?></div><div class="erp-table-wrap table-wrap"><table class="erp-table data-table"><thead><tr><th>Class</th><th>Employee</th><th>Position</th><th>Message</th><th>Actions</th></tr></thead><tbody id="wfMappingBody"><?php if(empty($mapping_issues)): ?><tr><td colspan="5" class="empty-state">No mapping issues.</td></tr><?php else: foreach(array_slice($mapping_issues,0,100) as $mi): if(!is_array($mi))continue; ?><tr data-employee="<?= (int)($mi['employee_id']??0) ?>" data-position="<?= (int)($mi['position_id']??0) ?>"><td><?= esc($mi['classification']??'') ?></td><td><?= esc(($mi['employee_name']??'')!==''?$mi['employee_name']:($mi['employee_id']??'—')) ?></td><td><?= esc($mi['position_id']??'—') ?></td><td><?= esc($mi['message']??'') ?></td><td class="row-actions"><?php if(!empty($mi['resolvable'])&&!empty($mi['employee_id'])): ?><button type="button" data-map-act="map">Map</button><button type="button" data-map-act="exclude">Exclude</button><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
      <div class="wf-subpanel" data-subpanel="authority" hidden><div class="wf-authority-box" id="wfAuthorityBox"><div class="wf-authority-grid"><div><span>Authority</span><strong id="wfAuthSource"><?= esc($authority['authority_label']??'Legacy Headcount') ?></strong><code id="wfAuthKey"><?= esc($authority['authority_source']??'legacy_headcount') ?></code></div><div><span>Readiness</span><strong id="wfAuthReady"><?= esc($readiness['status']??'—') ?></strong><small><?= (int)($readiness['blocker_count']??0) ?> blocker(s)</small></div></div><ul id="wfAuthBlockers" class="wf-blocker-list"><?php $blockers=isset($readiness['blockers'])&&is_array($readiness['blockers'])?$readiness['blockers']:array(); if(empty($blockers)): ?><li>No blockers.</li><?php else: foreach(array_slice($blockers,0,50) as $b): if(!is_array($b))continue; ?><li><code><?= esc($b['code']??'') ?></code> <?= esc($b['message']??'') ?></li><?php endforeach; endif; ?></ul><p class="wf-admin-note"><?= esc($authority['recruitment_note']??'Recruitment Workforce continues using legacy headcount plans.') ?></p><div class="wf-authority-controls"><label class="wf-control"><span>Mandatory reason</span><input type="text" id="wfAuthReason" maxlength="500" placeholder="Why is this authority changing?"></label><label class="wf-confirm"><input type="checkbox" id="wfAuthConfirm"><span>I confirm this privileged workforce authority change.</span></label><div class="wf-control-actions"><button type="button" class="erp-btn primary wf-btn wf-btn-primary" id="wfActivateAuthority">Activate Positions Authority</button><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfRollbackAuthority">Rollback to Legacy</button><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfAuthRefresh">Refresh</button></div></div></div></div>
      <div class="wf-subpanel" data-subpanel="bootstrap" hidden><div class="erp-table-wrap table-wrap"><table class="erp-table data-table"><thead><tr><th>Class</th><th>Source</th><th>Employee</th><th>Position</th><th>Message</th></tr></thead><tbody id="wfMigBody"><?php $rows=isset($bootstrap['rows'])&&is_array($bootstrap['rows'])?$bootstrap['rows']:array(); if(empty($rows)): ?><tr><td colspan="5" class="empty-state">No migration review rows yet.</td></tr><?php else: foreach(array_slice($rows,0,100) as $r): if(!is_array($r))continue; ?><tr><td><?= esc($r['classification']??'') ?></td><td><?= esc(($r['source_type']??'').' #'.($r['source_id']??'')) ?></td><td><?= esc($r['employee_id']??'—') ?></td><td><?= esc($r['position_id']??'—') ?></td><td><?= esc($r['message']??'') ?></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
    </section>
  </details>

  <div class="status-line" id="wfStatus" aria-live="polite"></div>

  <div class="wf-action-backdrop" id="wfActionBackdrop" hidden></div>
  <section class="wf-action-modal" id="wfActionModal" hidden role="dialog" aria-modal="true" aria-labelledby="wfActionTitle">
    <div class="wf-action-head"><div><span>Workforce administration</span><h3 id="wfActionTitle">Confirm action</h3></div><button type="button" class="wf-icon-btn" id="wfActionClose" aria-label="Close"><i data-lucide="x"></i></button></div>
    <div class="wf-action-body"><p id="wfActionMessage"></p><label class="wf-control" id="wfActionPositionWrap" hidden><span>Position</span><select id="wfActionPosition"><option value="">Select position…</option></select></label><label class="wf-control" id="wfActionReasonWrap" hidden><span>Reason</span><textarea id="wfActionReason" rows="3" maxlength="500" placeholder="Enter the required reason"></textarea></label></div>
    <div class="wf-action-actions"><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfActionCancel">Cancel</button><button type="button" class="erp-btn primary wf-btn wf-btn-primary" id="wfActionConfirm"><span>Confirm</span></button></div>
  </section>

  <div class="wf-drawer-backdrop" id="wfDrawerBackdrop" hidden></div>
  <aside class="wf-drawer" id="wfDrawer" hidden role="dialog" aria-modal="true" aria-hidden="true" aria-label="Position editor">
    <div class="wf-drawer-header"><div><span>Position workspace</span><h3 id="wfDrawerTitle">Position</h3></div><button type="button" class="wf-icon-btn" id="wfDrawerClose" aria-label="Close"><i data-lucide="x"></i></button></div>
    <form id="wfDrawerForm" class="wf-drawer-form">
      <input type="hidden" id="wfPosId" value="">
      <div class="wf-form-section"><h4>Position details</h4><div class="wf-form-grid"><label class="wf-control"><span>Code</span><input type="text" id="wfPosCode" required maxlength="80"></label><label class="wf-control"><span>Name</span><input type="text" id="wfPosName" required maxlength="180"></label></div></div>
      <div class="wf-form-section"><h4>Organization placement</h4><label class="wf-control"><span>Org Unit</span><select id="wfPosOrg" required><option value="">Select department…</option><?php foreach ($orgUnitGroups as $group): if (empty($group['rows'])) continue; ?><optgroup label="<?= esc($group['label']) ?>"><?php foreach ($group['rows'] as $ou): ?><option value="<?= (int)($ou['id']??0) ?>" data-unit-type="<?= esc($ou['unit_type']??'') ?>"><?= esc(($ou['code']??'').' — '.($ou['name']??'')) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label><label class="wf-control"><span>Designation</span><select id="wfPosDesig"><option value="">(none)</option><?php foreach($designations as $d):if(!is_array($d))continue;$dLabel=trim((string)($d['designation_name']??($d['name']??'')));$dCode=trim((string)($d['designation_code']??''));?><option value="<?= (int)($d['id']??0) ?>"><?= esc($dCode!==''?($dCode.' — '.$dLabel):$dLabel) ?></option><?php endforeach; ?></select></label><label class="wf-control"><span>Reports to position</span><select id="wfPosReports"><option value="">No reporting position</option><?php foreach($positions as $rp):if(!is_array($rp))continue;?><option value="<?= (int)($rp['id']??0) ?>"><?= esc(($rp['position_code']??'').' — '.($rp['position_name']??'')) ?></option><?php endforeach; ?></select></label></div>
      <div class="wf-form-section"><h4>Capacity &amp; status</h4><div class="wf-form-grid"><label class="wf-control"><span>Approved headcount</span><input type="number" id="wfPosApproved" min="0" value="1"></label><label class="wf-control"><span>Status</span><select id="wfPosStatus"><option value="active">Active</option><option value="frozen">Frozen</option><option value="inactive">Inactive</option></select></label></div><label class="wf-control"><span>Description</span><textarea id="wfPosDesc" rows="3"></textarea></label></div>
      <div class="wf-drawer-actions"><button type="button" class="erp-btn wf-btn wf-btn-secondary" id="wfDrawerCancel">Cancel</button><button type="submit" class="erp-btn primary wf-btn wf-btn-primary"><i data-lucide="save"></i><span>Save position</span></button></div>
    </form>
  </aside>
</section>

<style>
.employees-workforce-page{--wf-accent:var(--ems-purple);--wf-accent-soft:var(--ems-purple-soft);max-width:100%;overflow-x:hidden;color:var(--ems-text)}.employees-workforce-page *,.employees-workforce-page *::before,.employees-workforce-page *::after{box-sizing:border-box}.employees-workforce-page button,.employees-workforce-page input,.employees-workforce-page select,.employees-workforce-page textarea{font:inherit}
.employees-workforce-page .wf-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:13px}.employees-workforce-page .wf-title-wrap{display:flex;align-items:flex-start;gap:12px;min-width:0}.employees-workforce-page .wf-title-icon{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:8px;background:var(--wf-accent-soft);color:var(--wf-accent);border:1px solid var(--ems-border-light)}.employees-workforce-page .wf-title-icon svg{width:18px;height:18px}.employees-workforce-page .wf-eyebrow{font-size:12.5px;color:var(--ems-muted)}.employees-workforce-page .wf-header h2{margin:2px 0 0;font-size:24px;line-height:1.15;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-header p{margin:5px 0 0;max-width:760px;font-size:13px;line-height:1.5;color:var(--ems-muted)}.employees-workforce-page .wf-header-actions{display:flex;gap:8px;flex-wrap:wrap}
.employees-workforce-page .wf-btn{min-height:36px;padding:0 12px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-text);display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none;cursor:pointer;font-size:12.5px;font-weight:500}.employees-workforce-page .wf-btn svg{width:15px;height:15px}.employees-workforce-page .wf-btn:hover{background:var(--ems-control-hover-bg)}.employees-workforce-page .wf-btn-primary{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-surface)}.employees-workforce-page .wf-btn-primary:hover{background:var(--ems-primary-dark);border-color:var(--ems-primary-dark)}
.employees-workforce-page .wf-source-strip{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 11px;margin-bottom:10px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft)}.employees-workforce-page .wf-source-main{display:flex;align-items:center;gap:9px;min-width:0}.employees-workforce-page .wf-source-icon{width:32px;height:32px;flex:0 0 32px;display:grid;place-items:center;border-radius:6px;background:var(--wf-accent-soft);color:var(--wf-accent)}.employees-workforce-page .wf-source-icon svg{width:15px;height:15px}.employees-workforce-page .wf-source-main small,.employees-workforce-page .wf-source-meta span{display:block;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-source-main strong{font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-source-main>div>span{margin-left:6px;font-size:11.5px;color:var(--ems-muted)}.employees-workforce-page .wf-source-hint{display:block;margin:4px 0 0;font-size:11px;font-style:normal;line-height:1.45;color:var(--ems-muted)}.employees-workforce-page .wf-source-meta{text-align:right}
.employees-workforce-page .wf-chip{min-height:22px;padding:0 7px;border-radius:5px;display:inline-flex;align-items:center;border:1px solid var(--ems-border-light);background:var(--ems-surface-soft);font-size:11.5px;font-weight:500;text-transform:capitalize;white-space:nowrap}.employees-workforce-page .wf-chip.is-ready{background:var(--ems-success-soft);color:var(--ems-green)}.employees-workforce-page .wf-chip.is-warning{background:var(--ems-warning-soft);color:var(--ems-orange)}.employees-workforce-page .wf-chip.is-neutral{background:var(--ems-slate-soft);color:var(--ems-muted)}
.employees-workforce-page .wf-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px}.employees-workforce-page .wf-kpis article{min-width:0;display:flex;align-items:center;gap:10px;padding:11px 12px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}.employees-workforce-page .wf-kpi-icon{width:32px;height:32px;flex:0 0 32px;display:grid;place-items:center;border-radius:6px;background:var(--wf-accent-soft);color:var(--wf-accent)}.employees-workforce-page .wf-kpi-icon svg{width:15px;height:15px}.employees-workforce-page .wf-kpis small{display:block;font-size:11.5px;color:var(--ems-muted)}.employees-workforce-page .wf-kpis strong{display:block;margin-top:1px;font-size:17px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-kpis article>div>span{display:block;margin-top:2px;font-size:11.5px;color:var(--ems-muted-2);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.employees-workforce-page .wf-shell{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}.employees-workforce-page .wf-tabs{display:flex;gap:4px;padding:8px 10px 0;border-bottom:1px solid var(--ems-border-light);overflow-x:auto}.employees-workforce-page .wf-tab{min-height:36px;padding:0 11px;display:inline-flex;align-items:center;gap:6px;border:0;border-bottom:2px solid transparent;background:transparent;color:var(--ems-muted);cursor:pointer;font-size:12.5px;font-weight:500;white-space:nowrap}.employees-workforce-page .wf-tab svg{width:15px;height:15px}.employees-workforce-page .wf-tab.is-active{color:var(--wf-accent);border-bottom-color:var(--wf-accent)}.employees-workforce-page .wf-panel{min-height:420px;padding:13px}.employees-workforce-page .wf-panel[hidden]{display:none}
.employees-workforce-page .wf-overview-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.employees-workforce-page .wf-overview-card{min-height:210px;padding:12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface)}.employees-workforce-page .wf-overview-card-wide{grid-column:1/-1;min-height:0}.employees-workforce-page .wf-card-head{display:flex;align-items:flex-start;gap:9px;padding-bottom:9px;border-bottom:1px solid var(--ems-border-light);margin-bottom:6px}.employees-workforce-page .wf-card-icon{width:30px;height:30px;flex:0 0 30px;display:grid;place-items:center;border-radius:6px;background:var(--wf-accent-soft);color:var(--wf-accent)}.employees-workforce-page .wf-card-icon svg{width:14px;height:14px}.employees-workforce-page .wf-card-head h3{margin:0;font-size:13px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-card-head p{margin:3px 0 0;font-size:11.5px;line-height:1.45;color:var(--ems-muted)}.employees-workforce-page .wf-metric-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px solid var(--ems-border-light);font-size:12.5px}.employees-workforce-page .wf-metric-row:last-of-type{border-bottom:0}.employees-workforce-page .wf-metric-row span{color:var(--ems-muted)}.employees-workforce-page .wf-metric-row strong{font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-text-btn{margin-top:8px;padding:0;border:0;background:transparent;color:var(--wf-accent);display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:500;cursor:pointer}.employees-workforce-page .wf-text-btn svg{width:13px;height:13px}.employees-workforce-page .wf-rule-flow{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:10px 0}.employees-workforce-page .wf-rule-flow span{padding:5px 7px;border-radius:5px;background:var(--wf-accent-soft);color:var(--wf-accent);font-size:11.5px;font-weight:500}.employees-workforce-page .wf-rule-flow span.is-muted{background:var(--ems-surface-soft);color:var(--ems-muted)}.employees-workforce-page .wf-rule-flow svg{width:12px;height:12px;color:var(--ems-muted)}.employees-workforce-page .wf-link-card{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 10px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);text-decoration:none;color:var(--ems-text)}.employees-workforce-page .wf-link-card strong{display:block;font-size:12.5px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-link-card small{display:block;margin-top:2px;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-link-card svg{width:15px;height:15px;color:var(--wf-accent)}
.employees-workforce-page .wf-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:10px;border-bottom:1px solid var(--ems-border-light);margin-bottom:10px}.employees-workforce-page .wf-panel-head-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}.employees-workforce-page .wf-panel-head h3{margin:0;font-size:15px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-panel-head p{margin:4px 0 0;max-width:720px;font-size:11.5px;line-height:1.5;color:var(--ems-muted)}.employees-workforce-page .wf-howto-list{margin:8px 0 0;padding-left:18px;font-size:11.5px;line-height:1.55;color:var(--ems-muted)}.employees-workforce-page .wf-howto-list li{margin:0 0 6px}.employees-workforce-page .wf-howto-list strong{color:var(--ems-text-deep)}.employees-workforce-page .wf-full-btn{margin-top:10px;width:100%}.employees-workforce-page .wf-overview-row.has-vacancy .wf-overview-numbers>span.is-vacant{border-color:var(--ems-orange);background:var(--ems-warning-soft)}.employees-workforce-page .wf-overview-row.has-vacancy .wf-overview-numbers>span.is-vacant strong{color:var(--ems-orange)}.employees-workforce-page .wf-empty-action{height:auto!important;padding:18px!important}.employees-workforce-page .wf-empty-action .wf-empty-compact{min-height:0;padding:8px}.employees-workforce-page .wf-empty-action .wf-btn{margin-top:12px}.employees-workforce-page .wf-count-label{font-size:11.5px;color:var(--ems-muted);white-space:nowrap}.employees-workforce-page .wf-toolbar{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:9px}.employees-workforce-page .wf-toolbar-wrap{justify-content:flex-start;align-items:flex-end;flex-wrap:wrap}.employees-workforce-page .wf-search{height:34px;min-width:250px;max-width:430px;flex:1;display:flex;align-items:center;gap:7px;padding:0 9px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg)}.employees-workforce-page .wf-search svg{width:14px;height:14px;color:var(--ems-muted)}.employees-workforce-page .wf-search input{width:100%;border:0;outline:0;background:transparent;color:var(--ems-text);font-size:12.5px}.employees-workforce-page .wf-control{display:grid;gap:4px;min-width:230px;font-size:11.5px;color:var(--ems-muted)}.employees-workforce-page .wf-small-control{min-width:150px}.employees-workforce-page .wf-control input,.employees-workforce-page .wf-control select,.employees-workforce-page .wf-control textarea{width:100%;min-height:36px;padding:7px 9px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);outline:0;font-size:12.5px}.employees-workforce-page .wf-control input:focus,.employees-workforce-page .wf-control select:focus,.employees-workforce-page .wf-control textarea:focus{border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus)}.employees-workforce-page .wf-align-end{align-self:flex-end}
.employees-workforce-page .table-wrap{width:100%;max-height:390px;overflow:auto;border:1px solid var(--ems-border-light);border-radius:8px}.employees-workforce-page .data-table{width:100%;border-collapse:collapse;min-width:760px}.employees-workforce-page .data-table th{position:sticky;top:0;z-index:1;padding:9px 10px;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border-light);text-align:left;font-size:10.5px;font-weight:600;color:var(--ems-muted);letter-spacing:.02em}.employees-workforce-page .data-table td{padding:9px 10px;border-bottom:1px solid var(--ems-border-light);font-size:12.5px;color:var(--ems-text);vertical-align:middle}.employees-workforce-page .data-table tr:last-child td{border-bottom:0}.employees-workforce-page .data-table tbody tr:hover{background:var(--ems-control-hover-bg)}.employees-workforce-page .data-table td strong{font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .muted{margin-top:2px;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .row-actions{display:flex;gap:4px;flex-wrap:wrap}.employees-workforce-page .row-actions button{min-height:26px;padding:0 7px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-text);font-size:10.5px;cursor:pointer}.employees-workforce-page .row-actions button:hover{background:var(--ems-control-hover-bg)}.employees-workforce-page .empty-state{height:180px;text-align:center;color:var(--ems-muted)!important}.employees-workforce-page .wf-seat-summary{min-height:28px;margin:0 0 8px;padding:7px 9px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);font-size:11.5px;color:var(--ems-muted)}
.employees-workforce-page .wf-admin-tools{margin-top:12px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}.employees-workforce-page .wf-admin-tools>summary{display:grid;grid-template-columns:32px minmax(0,1fr) 16px;align-items:center;gap:9px;padding:10px 12px;cursor:pointer;list-style:none}.employees-workforce-page .wf-admin-tools>summary::-webkit-details-marker{display:none}.employees-workforce-page .wf-admin-summary-icon{width:32px;height:32px;display:grid;place-items:center;border-radius:6px;background:var(--ems-surface-soft);color:var(--wf-accent)}.employees-workforce-page .wf-admin-summary-icon svg{width:15px;height:15px}.employees-workforce-page .wf-admin-tools>summary strong{display:block;font-size:12.5px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-admin-tools>summary small{display:block;margin-top:2px;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-admin-chevron{width:14px;height:14px;color:var(--ems-muted)}.employees-workforce-page .wf-admin-tools[open] .wf-admin-chevron{transform:rotate(180deg)}.employees-workforce-page .wf-admin-body{padding:11px;border-top:1px solid var(--ems-border-light)}.employees-workforce-page .wf-subtabs{display:flex;gap:5px;flex-wrap:wrap;margin-bottom:9px}.employees-workforce-page .wf-subtab{min-height:30px;padding:0 9px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-text);font-size:11.5px;cursor:pointer}.employees-workforce-page .wf-subtab.is-active{border-color:var(--wf-accent);background:var(--wf-accent-soft);color:var(--wf-accent)}.employees-workforce-page .wf-admin-panel-head{display:flex;justify-content:space-between;gap:10px;align-items:flex-start;margin-bottom:8px}.employees-workforce-page .wf-admin-panel-head h4{margin:0;font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-admin-panel-head p{margin:3px 0 0;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-mini-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;margin-bottom:8px}.employees-workforce-page .wf-mini-kpis div{padding:8px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}.employees-workforce-page .wf-mini-kpis span{display:block;font-size:10px;color:var(--ems-muted)}.employees-workforce-page .wf-mini-kpis strong{display:block;margin-top:2px;font-size:14px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-authority-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.employees-workforce-page .wf-authority-grid>div{padding:9px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}.employees-workforce-page .wf-authority-grid span,.employees-workforce-page .wf-authority-grid small{display:block;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-authority-grid strong{display:block;margin:2px 0;font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-authority-grid code{font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-blocker-list{max-height:170px;overflow:auto;margin:8px 0;padding:8px 8px 8px 24px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-admin-note{font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-authority-controls{display:grid;gap:8px}.employees-workforce-page .wf-confirm{display:flex;align-items:center;gap:7px;font-size:11.5px;color:var(--ems-muted)}.employees-workforce-page .wf-control-actions{display:flex;gap:6px;flex-wrap:wrap}.employees-workforce-page .status-line{min-height:18px;margin-top:7px;font-size:11.5px;color:var(--ems-muted)}
.employees-workforce-page .wf-drawer-backdrop{position:fixed;inset:0;background:var(--ems-backdrop-bg);z-index:var(--ems-drawer-z)}.employees-workforce-page .wf-drawer[hidden],.employees-workforce-page .wf-drawer-backdrop[hidden]{display:none!important}.employees-workforce-page .wf-drawer{position:fixed;top:0;right:0;width:min(410px,100%);height:100vh;height:100dvh;max-height:100vh;max-height:100dvh;z-index:calc(var(--ems-drawer-z) + 1);display:flex;flex-direction:column;background:var(--ems-surface);border-left:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-sidebar-mobile);overflow:hidden}.employees-workforce-page .wf-drawer-header{flex:0 0 auto;display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:14px;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface)}.employees-workforce-page .wf-drawer-header span{font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-drawer-header h3{margin:2px 0 0;font-size:17px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-icon-btn{width:32px;height:32px;display:grid;place-items:center;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-muted);cursor:pointer}.employees-workforce-page .wf-icon-btn svg{width:15px;height:15px}.employees-workforce-page .wf-drawer-form{flex:1 1 auto;min-height:0;display:flex;flex-direction:column;gap:11px;padding:13px;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;scrollbar-gutter:stable}.employees-workforce-page .wf-form-section{display:grid;gap:8px;padding-bottom:11px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-form-section:last-of-type{border-bottom:0}.employees-workforce-page .wf-form-section h4{margin:0;font-size:12.5px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.employees-workforce-page .wf-drawer .wf-control{min-width:0}.employees-workforce-page .wf-drawer-actions{position:sticky;bottom:-13px;z-index:2;display:flex;justify-content:flex-end;gap:7px;margin-top:auto;padding:10px 0 13px;background:var(--ems-surface);border-top:1px solid var(--ems-border-light)}
.employees-workforce-page .wf-action-backdrop{position:fixed;inset:0;background:var(--ems-backdrop-bg);z-index:var(--ems-drawer-z)}.employees-workforce-page .wf-action-modal{position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:calc(var(--ems-drawer-z) + 1);width:min(430px,calc(100% - 24px));border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-sidebar-mobile);overflow:hidden}.employees-workforce-page .wf-action-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:13px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-action-head span{font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-action-head h3{margin:2px 0 0;font-size:16px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-action-body{display:grid;gap:10px;padding:13px}.employees-workforce-page .wf-action-body p{margin:0;font-size:12.5px;line-height:1.5;color:var(--ems-muted)}.employees-workforce-page .wf-action-actions{display:flex;justify-content:flex-end;gap:7px;padding:10px 13px;border-top:1px solid var(--ems-border-light);background:var(--ems-surface-soft)}

.employees-workforce-page .wf-source-action{margin:0;flex:0 0 auto}.employees-workforce-page .wf-overview-layout{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(280px,.75fr);gap:12px}.employees-workforce-page .wf-overview-main,.employees-workforce-page .wf-side-card,.employees-workforce-page .wf-position-list-card,.employees-workforce-page .wf-position-inspector{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface)}.employees-workforce-page .wf-overview-main{min-width:0;padding:12px}.employees-workforce-page .wf-overview-side{display:grid;gap:10px;align-content:start}.employees-workforce-page .wf-side-card{padding:11px}.employees-workforce-page .wf-side-note{margin:8px 0 0;font-size:11.5px;line-height:1.5;color:var(--ems-muted)}.employees-workforce-page .wf-attention-card{background:var(--ems-warning-soft)}.employees-workforce-page .wf-overview-list{display:grid;max-height:390px;overflow:auto;scrollbar-gutter:stable}.employees-workforce-page .wf-overview-row{width:100%;display:grid;grid-template-columns:minmax(0,1fr) auto 16px;align-items:center;gap:12px;padding:10px 8px;border:0;border-bottom:1px solid var(--ems-border-light);background:transparent;text-align:left;cursor:pointer;color:inherit}.employees-workforce-page .wf-overview-row:last-child{border-bottom:0}.employees-workforce-page .wf-overview-row:hover{background:var(--ems-control-hover-bg)}.employees-workforce-page .wf-overview-row>svg{width:14px;height:14px;color:var(--ems-muted)}.employees-workforce-page .wf-overview-position{min-width:0}.employees-workforce-page .wf-overview-position strong{display:block;font-size:12.5px;font-weight:600;color:var(--ems-text-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.employees-workforce-page .wf-overview-position small{display:block;margin-top:2px;font-size:10.5px;color:var(--ems-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.employees-workforce-page .wf-overview-numbers{display:grid;grid-template-columns:repeat(3,64px);gap:5px}.employees-workforce-page .wf-overview-numbers>span{padding:6px 7px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);text-align:center}.employees-workforce-page .wf-overview-numbers small{display:block;font-size:10px;color:var(--ems-muted)}.employees-workforce-page .wf-overview-numbers strong{display:block;margin-top:1px;font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-empty-compact{min-height:180px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:20px;color:var(--ems-muted)}.employees-workforce-page .wf-empty-compact svg{width:22px;height:22px;margin-bottom:8px;color:var(--wf-accent)}.employees-workforce-page .wf-empty-compact strong{font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-empty-compact span{margin-top:4px;font-size:11.5px;max-width:340px;line-height:1.5}
.employees-workforce-page .wf-position-workspace{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(300px,.7fr);gap:12px;min-height:470px}.employees-workforce-page .wf-position-list-card{min-width:0;overflow:hidden;display:flex;flex-direction:column}.employees-workforce-page .wf-position-list-card .wf-toolbar{margin:0;padding:10px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-position-table-wrap{max-height:430px;overflow:auto;scrollbar-gutter:stable}.employees-workforce-page #wfPositionsBody tr{cursor:pointer}.employees-workforce-page #wfPositionsBody tr.is-selected{background:var(--wf-accent-soft)}.employees-workforce-page .wf-position-inspector{min-width:0;overflow:hidden;align-self:start;position:sticky;top:8px}.employees-workforce-page .wf-inspector-empty{min-height:310px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:24px;color:var(--ems-muted)}.employees-workforce-page .wf-inspector-empty svg{width:24px;height:24px;color:var(--wf-accent);margin-bottom:8px}.employees-workforce-page .wf-inspector-empty strong{font-size:12px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-inspector-empty span{max-width:260px;margin-top:4px;font-size:11.5px;line-height:1.5}.employees-workforce-page .wf-inspector-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-inspector-head>div{min-width:0}.employees-workforce-page .wf-inspector-head>div>span{display:block;font-size:10px;color:var(--ems-muted);text-transform:uppercase;letter-spacing:.04em}.employees-workforce-page .wf-inspector-head h3{margin:2px 0 0;font-size:15px;font-weight:600;color:var(--ems-text-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.employees-workforce-page .wf-inspector-head p{margin:2px 0 0;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-inspector-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;padding:10px 12px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-inspector-kpis div{padding:7px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}.employees-workforce-page .wf-inspector-kpis small{display:block;font-size:10px;color:var(--ems-muted)}.employees-workforce-page .wf-inspector-kpis strong{display:block;margin-top:1px;font-size:14px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-inspector-section{padding:10px 12px;border-bottom:1px solid var(--ems-border-light)}.employees-workforce-page .wf-inspector-section h4{margin:0 0 8px;font-size:11.5px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-detail-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 10px;margin:0}.employees-workforce-page .wf-detail-list div{min-width:0}.employees-workforce-page .wf-detail-list .is-wide{grid-column:1/-1}.employees-workforce-page .wf-detail-list dt{font-size:10px;color:var(--ems-muted)}.employees-workforce-page .wf-detail-list dd{margin:2px 0 0;font-size:11.5px;color:var(--ems-text-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.employees-workforce-page .wf-detail-list .is-wide dd{white-space:normal;line-height:1.45}.employees-workforce-page .wf-inspector-actions{display:flex;gap:6px;flex-wrap:wrap;padding:10px 12px}.employees-workforce-page .wf-inspector-actions .wf-btn{flex:1 1 auto}.employees-workforce-page .wf-vacancy-note{display:flex;align-items:flex-start;gap:8px;padding:9px 10px;margin-bottom:9px;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);font-size:11.5px;line-height:1.45;color:var(--ems-muted)}.employees-workforce-page .wf-vacancy-note svg{width:14px;height:14px;flex:0 0 14px;color:var(--wf-accent);margin-top:1px}.employees-workforce-page .wf-vacancy-table-wrap{max-height:420px;overflow:auto}
@media(max-width:1050px){.employees-workforce-page .wf-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.employees-workforce-page .wf-mini-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.employees-workforce-page .wf-overview-layout,.employees-workforce-page .wf-position-workspace{grid-template-columns:1fr}.employees-workforce-page .wf-position-inspector{position:static}.employees-workforce-page .wf-overview-side{grid-template-columns:repeat(2,minmax(0,1fr))}.employees-workforce-page .wf-attention-card{grid-column:1/-1}}
.employees-workforce-page .wf-readiness-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(132px,1fr));gap:8px;margin-bottom:10px}.employees-workforce-page .wf-legacy-historical{color:var(--ems-muted);font-style:italic;font-weight:500}.employees-workforce-page .wf-readiness-recruitment{margin-bottom:10px}.employees-workforce-page .wf-readiness-kpis article{padding:9px 10px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}.employees-workforce-page .wf-readiness-kpis small{display:block;font-size:10.5px;color:var(--ems-muted)}.employees-workforce-page .wf-readiness-kpis strong{display:block;margin-top:2px;font-size:17px;font-weight:600;color:var(--ems-text-deep)}.employees-workforce-page .wf-readiness-toolbar{margin:0 0 10px}.employees-workforce-page .wf-readiness-toolbar .wf-count-label{margin-left:auto}.employees-workforce-page .wf-readiness-table-wrap{max-height:500px;overflow:auto;scrollbar-gutter:stable}.employees-workforce-page .wf-readiness-table-wrap td{vertical-align:top}.employees-workforce-page .wf-readiness-table-wrap td:last-child{min-width:220px;white-space:normal;line-height:1.45}
@media(max-width:1050px){.employees-workforce-page .wf-readiness-kpis{grid-template-columns:repeat(auto-fit,minmax(118px,1fr))}}
@media(max-width:760px){.employees-workforce-page .wf-header{flex-direction:column}.employees-workforce-page .wf-source-action{width:100%;justify-content:flex-start}.employees-workforce-page .wf-overview-side{grid-template-columns:1fr}.employees-workforce-page .wf-overview-row{grid-template-columns:minmax(0,1fr) 16px}.employees-workforce-page .wf-overview-numbers{grid-column:1/-1;grid-row:2;grid-template-columns:repeat(3,minmax(0,1fr))}.employees-workforce-page .wf-overview-row>svg{grid-column:2;grid-row:1}.employees-workforce-page .wf-detail-list{grid-template-columns:1fr}.employees-workforce-page .wf-source-strip{align-items:flex-start;flex-direction:column}.employees-workforce-page .wf-source-meta{text-align:left}.employees-workforce-page .wf-kpis,.employees-workforce-page .wf-overview-grid{grid-template-columns:1fr}.employees-workforce-page .wf-overview-card-wide{grid-column:auto}.employees-workforce-page .wf-toolbar{align-items:stretch;flex-direction:column}.employees-workforce-page .wf-search{min-width:0;max-width:none}.employees-workforce-page .wf-toolbar-wrap{align-items:stretch}.employees-workforce-page .wf-control{min-width:0}.employees-workforce-page .wf-align-end{align-self:stretch}.employees-workforce-page .wf-form-grid,.employees-workforce-page .wf-authority-grid{grid-template-columns:1fr}.employees-workforce-page .wf-mini-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.employees-workforce-page .wf-readiness-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.employees-workforce-page .wf-readiness-toolbar .wf-count-label{margin-left:0}.employees-workforce-page .wf-panel{padding:10px}}


/* --------------------------------------------------------------------------
   Positions & Workforce V8
   Operational UI aligned with the Employee Organization workspace.
   Shared HRMS tokens remain authoritative; this block is intentionally scoped
   to this page so the redesign cannot regress neighboring HRMS views.
   -------------------------------------------------------------------------- */
.employees-workforce-page {
    width: 100%;
    max-width: 1440px;
    min-width: 0;
    margin: 0 auto;
    display: grid;
    gap: 1rem;
    overflow-x: clip;
    color: var(--ems-text);
    font-family: "Outfit", sans-serif;
}
.employees-workforce-page i[data-lucide],
.employees-workforce-page svg {
    width: 16px;
    height: 16px;
    stroke-width: 2;
    flex: 0 0 auto;
}

/* Organization-style workforce foundation */
.employees-workforce-page .wf-foundation-strip {
    min-height: 3.6rem;
    padding: .7rem .8rem;
    border: 1px solid var(--ems-green);
    border-radius: 8px;
    background: var(--ems-green-soft);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .85rem;
}
.employees-workforce-page .wf-foundation-main {
    display: flex;
    align-items: flex-start;
    gap: .65rem;
    min-width: 0;
}
.employees-workforce-page .wf-foundation-icon {
    width: 2rem;
    height: 2rem;
    flex: 0 0 2rem;
    border-radius: 6px;
    display: grid;
    place-items: center;
    color: var(--ems-green);
    background: var(--ems-surface);
}
.employees-workforce-page .wf-foundation-main strong {
    display: block;
    color: var(--ems-text-deep);
    font-size: .76rem;
    font-weight: 600;
    line-height: 1.3;
}
.employees-workforce-page .wf-foundation-main span {
    display: block;
    margin-top: .15rem;
    color: var(--ems-muted);
    font-size: .7rem;
    font-weight: 500;
    line-height: 1.45;
}

/* Page header */
.employees-workforce-page .wf-header {
    margin: 0;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}
.employees-workforce-page .wf-title-wrap {
    display: flex;
    align-items: flex-start;
    gap: .875rem;
    max-width: 54rem;
}
.employees-workforce-page .wf-title-icon {
    width: 2.75rem;
    height: 2.75rem;
    flex: 0 0 2.75rem;
    border: 0;
    border-radius: 8px;
    background: var(--ems-purple-soft);
    color: var(--ems-purple);
}
.employees-workforce-page .wf-title-icon svg { width: 20px; height: 20px; }
.employees-workforce-page .wf-title-copy { display: grid; gap: .28rem; }
.employees-workforce-page .wf-eyebrow {
    color: var(--ems-muted);
    font-size: .68rem;
    font-weight: 600;
    letter-spacing: .035em;
    text-transform: uppercase;
}
.employees-workforce-page .wf-header h2 {
    margin: 0;
    color: var(--ems-text-deep);
    font-size: clamp(1.25rem, 2vw, 1.55rem);
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -.02em;
}
.employees-workforce-page .wf-header p {
    margin: 0;
    max-width: 50rem;
    color: var(--ems-muted);
    font-size: .79rem;
    font-weight: 500;
    line-height: 1.5;
}
.employees-workforce-page .wf-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: .5rem;
    flex-wrap: wrap;
}
.employees-workforce-page .wf-btn {
    min-height: 36px;
    padding: 0 .75rem;
    border: 1px solid var(--ems-border-control);
    border-radius: 6px;
    background: var(--ems-control-bg);
    color: var(--ems-text-control);
    font-size: .78rem;
    font-weight: 500;
    line-height: 1;
    transition: border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease;
}
.employees-workforce-page .wf-btn:hover {
    border-color: var(--ems-border-control-hover);
    background: var(--ems-control-hover-bg);
    color: var(--ems-text-deep);
}
.employees-workforce-page .wf-btn:focus-visible,
.employees-workforce-page .wf-tab:focus-visible,
.employees-workforce-page .wf-subtab:focus-visible,
.employees-workforce-page .wf-overview-row:focus-visible,
.employees-workforce-page .row-actions button:focus-visible {
    outline: 0;
    border-color: var(--ems-border-focus);
    box-shadow: var(--ems-shadow-focus);
}
.employees-workforce-page .wf-btn-primary {
    border-color: var(--ems-primary);
    background: var(--ems-primary);
    color: var(--ems-surface);
}
.employees-workforce-page .wf-btn-primary:hover {
    border-color: var(--ems-primary-dark);
    background: var(--ems-primary-dark);
    color: var(--ems-surface);
}

/* Transition notice: visible, but deliberately secondary to normal workforce work. */
.employees-workforce-page .wf-source-strip {
    margin: 0;
    padding: .72rem .85rem;
    border: 1px solid var(--ems-border-card);
    border-radius: 8px;
    background: var(--ems-surface);
    box-shadow: none;
}
.employees-workforce-page .wf-source-strip.is-transition-source {
    border-left: 3px solid var(--ems-orange);
}
.employees-workforce-page .wf-source-strip.is-position-source {
    border-left: 3px solid var(--ems-green);
}
.employees-workforce-page .wf-source-main { align-items: flex-start; gap: .7rem; }
.employees-workforce-page .wf-source-icon {
    width: 2.15rem;
    height: 2.15rem;
    flex: 0 0 2.15rem;
    border-radius: 8px;
    background: var(--ems-orange-soft);
    color: var(--ems-orange);
}
.employees-workforce-page .is-position-source .wf-source-icon {
    background: var(--ems-green-soft);
    color: var(--ems-green);
}
.employees-workforce-page .wf-source-copy { display: grid; gap: .22rem; }
.employees-workforce-page .wf-source-title {
    display: flex;
    align-items: baseline;
    gap: .45rem;
    flex-wrap: wrap;
}
.employees-workforce-page .wf-source-title small {
    color: var(--ems-muted);
    font-size: .68rem;
    font-weight: 600;
    letter-spacing: .025em;
    text-transform: uppercase;
}
.employees-workforce-page .wf-source-title strong {
    color: var(--ems-text-deep);
    font-size: .77rem;
    font-weight: 600;
}
.employees-workforce-page .wf-source-main > div > span,
.employees-workforce-page .wf-source-hint {
    margin: 0;
    color: var(--ems-muted);
    font-size: .72rem;
    line-height: 1.45;
}
.employees-workforce-page .wf-source-hint { color: var(--ems-muted-2); }
.employees-workforce-page .wf-source-action {
    margin: 0;
    min-height: 32px;
    align-self: center;
    white-space: nowrap;
    color: var(--ems-purple);
}

/* KPI language matches Organization: compact card, colored semantic icon. */
.employees-workforce-page .wf-kpis {
    margin: 0;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .75rem;
}
.employees-workforce-page .wf-kpis .wf-kpi {
    min-height: 5.4rem;
    padding: .8rem .9rem;
    border: 1px solid var(--ems-border-card);
    border-radius: 8px;
    background: var(--ems-surface);
    box-shadow: var(--ems-shadow-card);
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-rows: auto auto;
    gap: .42rem .7rem;
    align-items: start;
}
.employees-workforce-page .wf-kpi-copy { display: grid; gap: .34rem; }
.employees-workforce-page .wf-kpis .wf-kpi-copy small {
    color: var(--ems-muted);
    font-size: .67rem;
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.employees-workforce-page .wf-kpis .wf-kpi-copy strong {
    margin: 0;
    color: var(--ems-text-deep);
    font-size: 1.42rem;
    font-weight: 600;
    line-height: 1;
    letter-spacing: -.03em;
}
.employees-workforce-page .wf-kpi-note {
    grid-column: 1 / -1;
    margin: 0;
    color: var(--ems-muted);
    font-size: .7rem;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.employees-workforce-page .wf-kpi-icon {
    width: 2.1rem;
    height: 2.1rem;
    flex: 0 0 2.1rem;
    border-radius: 8px;
}
.employees-workforce-page .wf-kpi-icon.purple { color: var(--ems-purple); background: var(--ems-purple-soft); }
.employees-workforce-page .wf-kpi-icon.blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
.employees-workforce-page .wf-kpi-icon.green { color: var(--ems-green); background: var(--ems-green-soft); }
.employees-workforce-page .wf-kpi-icon.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }

/* Operational workspace */
.employees-workforce-page .wf-shell {
    margin: 0;
    border: 1px solid var(--ems-border-card);
    border-radius: 8px;
    background: var(--ems-surface);
    box-shadow: var(--ems-shadow-card);
    overflow: hidden;
}
.employees-workforce-page .wf-tabs {
    min-height: 44px;
    padding: 0 .75rem;
    gap: .2rem;
    align-items: flex-end;
    border-bottom: 1px solid var(--ems-border-light);
    background: var(--ems-surface);
}
.employees-workforce-page .wf-tab {
    min-height: 43px;
    padding: 0 .72rem;
    border-bottom-width: 2px;
    color: var(--ems-muted);
    font-size: .77rem;
}
.employees-workforce-page .wf-tab:hover { color: var(--ems-text-deep); background: var(--ems-control-hover-bg); }
.employees-workforce-page .wf-tab.is-active {
    color: var(--ems-purple);
    border-bottom-color: var(--ems-purple);
    background: transparent;
}
.employees-workforce-page .wf-panel {
    min-height: 0;
    padding: .85rem;
}
.employees-workforce-page .wf-panel-head {
    margin-bottom: .75rem;
    padding-bottom: .7rem;
}
.employees-workforce-page .wf-panel-head h3 {
    font-size: .92rem;
    font-weight: 600;
}
.employees-workforce-page .wf-panel-head p {
    margin-top: .22rem;
    font-size: .72rem;
    line-height: 1.5;
}
.employees-workforce-page .wf-count-label {
    padding: .25rem .45rem;
    border: 1px solid var(--ems-border-light);
    border-radius: 5px;
    background: var(--ems-surface-soft);
    font-size: .67rem;
    font-weight: 500;
}

/* Overview */
.employees-workforce-page .wf-overview-layout {
    grid-template-columns: minmax(0, 1.65fr) minmax(285px, .72fr);
    gap: .75rem;
}
.employees-workforce-page .wf-overview-main,
.employees-workforce-page .wf-side-card,
.employees-workforce-page .wf-position-list-card,
.employees-workforce-page .wf-position-inspector {
    border-color: var(--ems-border-card);
    background: var(--ems-surface);
}
.employees-workforce-page .wf-overview-main { padding: .8rem; }
.employees-workforce-page .wf-overview-side { gap: .75rem; }
.employees-workforce-page .wf-side-card { padding: .75rem; }
.employees-workforce-page .wf-card-head {
    margin-bottom: .35rem;
    padding-bottom: .65rem;
    gap: .65rem;
}
.employees-workforce-page .wf-card-icon {
    width: 2rem;
    height: 2rem;
    flex: 0 0 2rem;
    border-radius: 8px;
    background: var(--ems-blue-soft);
    color: var(--ems-blue);
}
.employees-workforce-page .wf-model-card .wf-card-icon {
    background: var(--ems-purple-soft);
    color: var(--ems-purple);
}
.employees-workforce-page .wf-attention-card .wf-card-icon {
    background: var(--ems-orange-soft);
    color: var(--ems-orange);
}
.employees-workforce-page .wf-card-head h3 { font-size: .78rem; }
.employees-workforce-page .wf-card-head p { font-size: .69rem; }
.employees-workforce-page .wf-overview-list {
    max-height: 390px;
    overflow: auto;
    scrollbar-gutter: stable;
}
.employees-workforce-page .wf-overview-row {
    min-height: 54px;
    padding: .62rem .55rem;
    border-radius: 0;
}
.employees-workforce-page .wf-overview-row:hover { background: var(--ems-control-hover-bg); }
.employees-workforce-page .wf-overview-position strong { font-size: .77rem; }
.employees-workforce-page .wf-overview-position small { font-size: .68rem; }
.employees-workforce-page .wf-overview-numbers { grid-template-columns: repeat(3, 62px); }
.employees-workforce-page .wf-overview-numbers > span {
    padding: .34rem .42rem;
    border-radius: 6px;
}
.employees-workforce-page .wf-overview-numbers small { font-size: .62rem; }
.employees-workforce-page .wf-overview-numbers strong { font-size: .75rem; }
.employees-workforce-page .wf-metric-row {
    padding: .46rem 0;
    font-size: .74rem;
}
.employees-workforce-page .wf-howto-list {
    margin-top: .55rem;
    padding-left: 1.05rem;
    font-size: .7rem;
    line-height: 1.5;
}
.employees-workforce-page .wf-howto-list li { margin-bottom: .42rem; }
.employees-workforce-page .wf-rule-flow {
    padding: .55rem 0 .25rem;
    gap: .3rem;
}
.employees-workforce-page .wf-rule-flow span {
    padding: .28rem .42rem;
    background: var(--ems-purple-soft);
    color: var(--ems-purple);
    font-size: .66rem;
}
.employees-workforce-page .wf-full-btn { margin-top: .65rem; }
.employees-workforce-page .wf-attention-card {
    border-color: var(--ems-orange);
    background: var(--ems-warning-soft);
}

/* Position list + inspector */
.employees-workforce-page .wf-position-workspace {
    min-height: 0;
    grid-template-columns: minmax(0, 1.55fr) minmax(310px, .72fr);
    gap: .75rem;
}
.employees-workforce-page .wf-position-list-card,
.employees-workforce-page .wf-position-inspector { border-radius: 8px; }
.employees-workforce-page .wf-position-list-card .wf-toolbar {
    padding: .65rem;
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-search {
    min-height: 36px;
    border-radius: 6px;
    background: var(--ems-control-bg);
}
.employees-workforce-page .wf-position-table-wrap { max-height: 470px; }
.employees-workforce-page .data-table th {
    padding: .55rem .65rem;
    background: var(--ems-surface-soft);
    color: var(--ems-muted);
    font-size: .66rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .035em;
}
.employees-workforce-page .data-table td {
    padding: .58rem .65rem;
    font-size: .75rem;
}
.employees-workforce-page #wfPositionsBody tr.is-selected {
    background: var(--ems-purple-soft);
    box-shadow: inset 3px 0 0 var(--ems-purple);
}
.employees-workforce-page .row-actions button {
    min-height: 28px;
    padding: 0 .5rem;
    border-radius: 6px;
    background: var(--ems-control-bg);
    color: var(--ems-text-control);
}
.employees-workforce-page .wf-position-inspector {
    top: .75rem;
    border-color: var(--ems-border-card);
}
.employees-workforce-page .wf-inspector-head {
    padding: .8rem;
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-inspector-head > div > span,
.employees-workforce-page .wf-inspector-kpis small,
.employees-workforce-page .wf-detail-list dt { font-size: .65rem; }
.employees-workforce-page .wf-inspector-head h3 { font-size: .94rem; }
.employees-workforce-page .wf-inspector-kpis { padding: .65rem .8rem; }
.employees-workforce-page .wf-inspector-kpis div { border-radius: 6px; }
.employees-workforce-page .wf-inspector-section { padding: .72rem .8rem; }
.employees-workforce-page .wf-inspector-section h4 { font-size: .73rem; }
.employees-workforce-page .wf-detail-list dd { font-size: .72rem; }
.employees-workforce-page .wf-inspector-actions { padding: .72rem .8rem; }

/* Headcount and vacancies */
.employees-workforce-page .wf-vacancy-note,
.employees-workforce-page .wf-seat-summary {
    border-color: var(--ems-border-card);
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-vacancy-note {
    padding: .58rem .68rem;
    font-size: .71rem;
}
.employees-workforce-page .wf-vacancy-note svg { color: var(--ems-blue); }
.employees-workforce-page .wf-toolbar-wrap {
    padding: .7rem;
    border: 1px solid var(--ems-border-card);
    border-radius: 8px;
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-control { gap: .28rem; font-size: .7rem; }
.employees-workforce-page .wf-control > span { font-weight: 500; }
.employees-workforce-page .wf-control input,
.employees-workforce-page .wf-control select,
.employees-workforce-page .wf-control textarea {
    min-height: 36px;
    border-radius: 6px;
    background: var(--ems-control-bg);
    font-size: .76rem;
}

/* Advanced tooling is a separate admin workspace, not a normal HR tab. */
.employees-workforce-page .wf-admin-tools {
    margin: 0;
    border-color: var(--ems-border-card);
    box-shadow: none;
}
.employees-workforce-page .wf-admin-tools > summary {
    min-height: 56px;
    padding: .7rem .8rem;
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-admin-summary-icon {
    border-radius: 8px;
    background: var(--ems-slate-soft);
    color: var(--ems-muted);
}
.employees-workforce-page .wf-admin-tools > summary strong { font-size: .77rem; }
.employees-workforce-page .wf-admin-tools > summary small { font-size: .68rem; }
.employees-workforce-page .wf-admin-body { padding: .8rem; }
.employees-workforce-page .wf-subtabs {
    margin-bottom: .75rem;
    padding-bottom: .6rem;
    border-bottom: 1px solid var(--ems-border-light);
}
.employees-workforce-page .wf-subtab {
    min-height: 32px;
    padding: 0 .62rem;
    border-radius: 6px;
    font-size: .7rem;
}
.employees-workforce-page .wf-subtab.is-active {
    border-color: var(--ems-purple);
    background: var(--ems-purple-soft);
    color: var(--ems-purple);
}
.employees-workforce-page .wf-subpanel[hidden] { display: none; }
.employees-workforce-page .wf-readiness-kpis {
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: .5rem;
}
.employees-workforce-page .wf-readiness-kpis article {
    min-height: 62px;
    padding: .55rem .65rem;
    border-color: var(--ems-border-card);
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-readiness-kpis small { font-size: .66rem; }
.employees-workforce-page .wf-readiness-kpis strong { font-size: 1.02rem; }

/* Drawers / action modal */
.employees-workforce-page .wf-drawer { width: min(430px, 100%); }
.employees-workforce-page .wf-drawer-header,
.employees-workforce-page .wf-action-head {
    background: var(--ems-surface-soft);
}
.employees-workforce-page .wf-drawer-header h3,
.employees-workforce-page .wf-action-head h3 { font-size: .98rem; }
.employees-workforce-page .wf-form-section h4 { font-size: .75rem; }
.employees-workforce-page .wf-action-modal { border-radius: 8px; }

@media (max-width: 1050px) {
    .employees-workforce-page .wf-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .employees-workforce-page .wf-overview-layout,
    .employees-workforce-page .wf-position-workspace { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-position-inspector { position: static; }
    .employees-workforce-page .wf-overview-side { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .employees-workforce-page .wf-attention-card { grid-column: 1 / -1; }
}
@media (max-width: 760px) {
    .employees-workforce-page { gap: .75rem; }
    .employees-workforce-page .wf-header { flex-direction: column; }
    .employees-workforce-page .wf-header-actions { width: 100%; justify-content: flex-start; }
    .employees-workforce-page .wf-header-actions .wf-btn { flex: 1 1 auto; }
    .employees-workforce-page .wf-source-strip { align-items: flex-start; flex-direction: column; }
    .employees-workforce-page .wf-source-action { width: 100%; justify-content: flex-start; }
    .employees-workforce-page .wf-kpis { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-overview-side { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-tabs { padding: 0 .45rem; overflow-x: auto; }
    .employees-workforce-page .wf-panel { padding: .65rem; }
    .employees-workforce-page .wf-overview-row { grid-template-columns: minmax(0, 1fr) 16px; }
    .employees-workforce-page .wf-overview-numbers {
        grid-column: 1 / -1;
        grid-row: 2;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .employees-workforce-page .wf-overview-row > svg { grid-column: 2; grid-row: 1; }
    .employees-workforce-page .wf-toolbar,
    .employees-workforce-page .wf-toolbar-wrap { align-items: stretch; flex-direction: column; }
    .employees-workforce-page .wf-search { min-width: 0; max-width: none; }
    .employees-workforce-page .wf-control { min-width: 0; }
    .employees-workforce-page .wf-align-end { align-self: stretch; }
    .employees-workforce-page .wf-detail-list { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-readiness-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
    .employees-workforce-page .wf-title-icon { width: 2.4rem; height: 2.4rem; flex-basis: 2.4rem; }
    .employees-workforce-page .wf-kpis .wf-kpi { min-height: 4.9rem; }
    .employees-workforce-page .wf-readiness-kpis { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-inspector-kpis { grid-template-columns: 1fr; }
}

@media (max-width: 760px) {
    .employees-workforce-page .wf-foundation-strip { align-items: stretch; flex-direction: column; }
    .employees-workforce-page .wf-foundation-strip > .wf-btn { width: 100%; }
}


/* --------------------------------------------------------------------------
   V8 scale normalization
   Exact page rhythm/typographic metrics are aligned to employees/organization.php.
   This intentionally overrides the older workforce CSS generation above without
   changing global HRMS styles or neighboring pages.
   -------------------------------------------------------------------------- */
.employees-workforce-page {
    width: 100%;
    max-width: 1440px;
    margin: 0 auto;
    min-width: 0;
    display: grid;
    gap: 1rem;
    overflow-x: clip;
    color: var(--ems-text);
    font-family: "Outfit", sans-serif;
    font-weight: 400;
}
.employees-workforce-page *,
.employees-workforce-page *::before,
.employees-workforce-page *::after {
    min-width: 0;
    box-sizing: border-box;
}
.employees-workforce-page i[data-lucide],
.employees-workforce-page svg {
    width: 16px;
    height: 16px;
    stroke-width: 2;
    flex: 0 0 auto;
}

/* Header matches Organization exactly: icon, title, subtitle and action scale. */
.employees-workforce-page .wf-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin: 0;
    flex-wrap: wrap;
}
.employees-workforce-page .wf-title-wrap {
    display: flex;
    align-items: flex-start;
    gap: .875rem;
    max-width: 52rem;
}
.employees-workforce-page .wf-title-icon {
    width: 2.75rem;
    height: 2.75rem;
    flex: 0 0 2.75rem;
    border: 0;
    border-radius: 8px;
    display: grid;
    place-items: center;
    color: var(--ems-purple);
    background: var(--ems-purple-soft);
}
.employees-workforce-page .wf-title-icon svg { width: 20px; height: 20px; }
.employees-workforce-page .wf-title-copy { display: grid; gap: .3rem; }
.employees-workforce-page .wf-eyebrow { display: none; }
.employees-workforce-page .wf-header h2 {
    margin: 0;
    color: var(--ems-text-deep);
    font-size: clamp(1.25rem, 2vw, 1.55rem);
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -.02em;
}
.employees-workforce-page .wf-header p {
    margin: 0;
    max-width: 48rem;
    color: var(--ems-muted);
    font-size: .79rem;
    font-weight: 500;
    line-height: 1.5;
}
.employees-workforce-page .wf-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: .5rem;
    flex-wrap: wrap;
}
.employees-workforce-page .wf-btn {
    min-height: 36px;
    padding: 0 .75rem;
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 500;
    line-height: 1;
}

/* KPIs use the exact Organization card scale. */
.employees-workforce-page .wf-kpis {
    margin: 0;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: .75rem;
}
.employees-workforce-page .wf-kpis .wf-kpi {
    min-height: 5.4rem;
    padding: .8rem .9rem;
    border: 1px solid var(--ems-border-card);
    border-radius: 8px;
    background: var(--ems-surface);
    box-shadow: var(--ems-shadow-card);
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    grid-template-rows: auto auto;
    gap: .42rem .7rem;
    align-items: start;
}
.employees-workforce-page .wf-kpi-copy { display: grid; gap: .35rem; }
.employees-workforce-page .wf-kpis .wf-kpi-copy small {
    color: var(--ems-muted);
    font-size: .67rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
    line-height: 1.2;
}
.employees-workforce-page .wf-kpis .wf-kpi-copy strong {
    margin: 0;
    color: var(--ems-text-deep);
    font-size: 1.42rem;
    font-weight: 600;
    line-height: 1;
    letter-spacing: -.03em;
}
.employees-workforce-page .wf-kpi-note {
    grid-column: 1 / -1;
    margin: 0;
    color: var(--ems-muted);
    font-size: .7rem;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.employees-workforce-page .wf-kpi-icon {
    width: 2.1rem;
    height: 2.1rem;
    flex: 0 0 2.1rem;
    border-radius: 8px;
    display: grid;
    place-items: center;
}

/* Foundation strip is the workforce equivalent of Organization's health strip. */
.employees-workforce-page .wf-foundation-strip {
    min-height: 3.6rem;
    padding: .72rem .85rem;
    margin: 0;
    border: 1px solid var(--ems-green);
    border-radius: 8px;
    background: var(--ems-success-soft);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .85rem;
}
.employees-workforce-page .wf-foundation-main {
    display: flex;
    align-items: flex-start;
    gap: .65rem;
}
.employees-workforce-page .wf-foundation-icon {
    width: 2rem;
    height: 2rem;
    flex: 0 0 2rem;
    border-radius: 8px;
    display: grid;
    place-items: center;
    color: var(--ems-green);
    background: var(--ems-surface);
}
.employees-workforce-page .wf-foundation-main strong {
    display: block;
    margin: 0 0 .15rem;
    color: var(--ems-text-deep);
    font-size: .8rem;
    font-weight: 600;
    line-height: 1.3;
}
.employees-workforce-page .wf-foundation-main span {
    display: block;
    margin: 0;
    color: var(--ems-muted);
    font-size: .72rem;
    font-weight: 500;
    line-height: 1.45;
}

/* Normalize workspace hierarchy to Organization's card typography. */
.employees-workforce-page .wf-shell {
    margin: 0;
    border-radius: 8px;
}
.employees-workforce-page .wf-tabs {
    min-height: 46px;
    padding: 6px;
    gap: 6px;
    align-items: center;
    border: 1px solid var(--ems-border-card);
    border-bottom: 1px solid var(--ems-border-card);
    border-radius: 8px 8px 0 0;
    background: var(--ems-surface);
}
.employees-workforce-page .wf-tab {
    min-height: 34px;
    padding: 0 .75rem;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--ems-muted);
    font-size: .78rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .4rem;
}
.employees-workforce-page .wf-tab:hover {
    background: var(--ems-control-hover-bg);
    color: var(--ems-text-deep);
}
.employees-workforce-page .wf-tab.is-active {
    border: 0;
    background: var(--ems-primary-gradient);
    color: var(--ems-surface);
}
.employees-workforce-page .wf-panel { padding: .85rem; }
.employees-workforce-page .wf-panel-head {
    margin-bottom: .75rem;
    padding-bottom: .7rem;
}
.employees-workforce-page .wf-panel-head h3,
.employees-workforce-page .wf-card-head h3 {
    margin: 0;
    color: var(--ems-text-deep);
    font-size: .86rem;
    font-weight: 600;
    line-height: 1.2;
}
.employees-workforce-page .wf-panel-head p,
.employees-workforce-page .wf-card-head p {
    margin: .15rem 0 0;
    color: var(--ems-muted);
    font-size: .69rem;
    font-weight: 500;
    line-height: 1.35;
}
.employees-workforce-page .wf-card-icon {
    width: 2rem;
    height: 2rem;
    flex: 0 0 2rem;
    border-radius: 8px;
}
.employees-workforce-page .wf-metric-row {
    padding: .46rem 0;
    font-size: .72rem;
}
.employees-workforce-page .wf-overview-row {
    min-height: 52px;
    padding: .58rem .55rem;
}
.employees-workforce-page .wf-overview-position strong { font-size: .75rem; }
.employees-workforce-page .wf-overview-position small { font-size: .67rem; }
.employees-workforce-page .wf-overview-numbers small { font-size: .62rem; }
.employees-workforce-page .wf-overview-numbers strong { font-size: .74rem; }
.employees-workforce-page .data-table th { font-size: .66rem; }
.employees-workforce-page .data-table td { font-size: .72rem; }

@media (max-width: 1050px) {
    .employees-workforce-page .wf-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 760px) {
    .employees-workforce-page { gap: .75rem; }
    .employees-workforce-page .wf-header { flex-direction: column; }
    .employees-workforce-page .wf-header-actions { width: 100%; justify-content: flex-start; }
    .employees-workforce-page .wf-kpis { grid-template-columns: 1fr; }
    .employees-workforce-page .wf-foundation-strip { align-items: stretch; flex-direction: column; }
    .employees-workforce-page .wf-foundation-strip > .wf-btn { width: 100%; }
    .employees-workforce-page .wf-tabs { overflow-x: auto; flex-wrap: nowrap; }
}

/* V9 layout tightening + inspector cleanup */
.employees-workforce-page .wf-panel {
    min-height: 0;
}
.employees-workforce-page .wf-overview-layout,
.employees-workforce-page .wf-position-workspace {
    align-items: start;
}
.employees-workforce-page .wf-overview-main,
.employees-workforce-page .wf-position-list-card,
.employees-workforce-page .wf-position-inspector {
    align-self: start;
}
.employees-workforce-page .wf-overview-list {
    max-height: 460px;
}
.employees-workforce-page .wf-position-workspace {
    grid-template-columns: minmax(0, 1fr);
    min-height: 0;
}
.employees-workforce-page .wf-position-list-card {
    width: 100%;
}
.employees-workforce-page .wf-position-inspector {
    display: none;
    position: static;
    top: auto;
}
.employees-workforce-page .wf-position-workspace.has-selection {
    grid-template-columns: minmax(0, 1.72fr) minmax(320px, .76fr);
}
.employees-workforce-page .wf-position-workspace.has-selection .wf-position-inspector {
    display: block;
}
.employees-workforce-page .wf-position-table-wrap {
    max-height: 520px;
}
.employees-workforce-page .wf-inspector-empty {
    min-height: 220px;
}
.employees-workforce-page .wf-inspector-actions .wf-btn {
    flex: 1 1 calc(50% - 6px);
}
.employees-workforce-page .wf-detail-list dd {
    white-space: normal;
}
.employees-workforce-page .wf-tabs {
    overflow-x: auto;
    scrollbar-width: thin;
}
 (max-width: 1180px) {
    .employees-workforce-page .wf-position-workspace.has-selection {
        grid-template-columns: 1fr;
    }
    .employees-workforce-page .wf-position-inspector {
        display: block;
    }
}

/* V10 — Appraisals workspace scale is the visual reference for this page. */
.employees-workforce-page{gap:1rem}
.employees-workforce-page .wf-header{padding:1.125rem 1.25rem}
.employees-workforce-page .wf-title-wrap{display:flex;align-items:flex-start;gap:.875rem}
.employees-workforce-page .wf-title-icon{width:2.75rem;height:2.75rem;flex:0 0 2.75rem;border-radius:8px;display:grid;place-items:center;background:var(--ems-purple-soft);color:var(--ems-purple)}
.employees-workforce-page .wf-title-icon svg{width:18px;height:18px}
.employees-workforce-page .wf-title-copy{display:grid;gap:.2rem}
.employees-workforce-page .wf-header-actions{align-self:center}
.employees-workforce-page .wf-btn{min-height:2.5rem;padding:0 .875rem;border-radius:var(--ems-radius-sm);font-size:.8125rem;font-weight:600}
.employees-workforce-page .wf-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:.875rem}
.employees-workforce-page .wf-kpi{min-height:5.95rem;padding:.9rem 1rem;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:.4rem .7rem}
.employees-workforce-page .wf-kpi-copy{display:grid;gap:.25rem}
.employees-workforce-page .wf-kpi-icon{width:2.25rem;height:2.25rem;flex:0 0 2.25rem;border-radius:8px}
.employees-workforce-page .wf-kpi-icon svg{width:16px;height:16px}
.employees-workforce-page .wf-kpi-note{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.employees-workforce-page .wf-foundation-strip{min-height:0;margin:0;padding:.9rem 1rem;box-shadow:var(--ems-shadow-card);gap:1rem}
.employees-workforce-page .wf-foundation-main{gap:.75rem}
.employees-workforce-page .wf-foundation-icon{width:2.25rem;height:2.25rem;flex:0 0 2.25rem;border-radius:8px}
.employees-workforce-page .wf-foundation-main strong{font-size:.84rem;font-weight:650}
.employees-workforce-page .wf-foundation-main span{font-size:.74rem;line-height:1.45}
.employees-workforce-page .wf-shell{display:grid;gap:1rem;border:0;background:transparent;box-shadow:none;overflow:visible}
.employees-workforce-page .wf-tabs{min-height:0;padding:.25rem;gap:.25rem;border:1px solid var(--ems-border-card);border-radius:var(--ems-radius-sm);background:var(--ems-surface-soft);box-shadow:none}
.employees-workforce-page .wf-tab{height:2rem;min-height:2rem;padding:0 .75rem;border:0;border-radius:5px;font-size:.8125rem;font-weight:600;background:transparent;color:var(--ems-muted)}
.employees-workforce-page .wf-tab.is-active{background:var(--ems-surface);color:var(--ems-text-deep);box-shadow:var(--ems-shadow-card)}
.employees-workforce-page .wf-panel{padding:0;min-height:0}
.employees-workforce-page .wf-panel-head{margin:0 0 .875rem;padding:0 0 .875rem}
.employees-workforce-page .wf-panel-head h3,.employees-workforce-page .wf-card-head h3{font-size:.875rem;font-weight:600}
.employees-workforce-page .wf-panel-head p,.employees-workforce-page .wf-card-head p{font-size:.75rem;line-height:1.5}
.employees-workforce-page .wf-overview-layout{grid-template-columns:minmax(0,1.12fr) minmax(300px,.88fr);gap:1rem}
.employees-workforce-page .wf-overview-main,.employees-workforce-page .wf-side-card,.employees-workforce-page .wf-position-list-card,.employees-workforce-page .wf-position-inspector{padding:1rem 1.125rem;border-radius:var(--ems-radius-md)}
.employees-workforce-page .wf-overview-side{gap:1rem}
.employees-workforce-page .wf-side-card{display:block}
.employees-workforce-page .wf-card-head{margin-bottom:.75rem}
.employees-workforce-page .wf-card-icon{width:2.25rem;height:2.25rem;flex:0 0 2.25rem}
.employees-workforce-page .wf-metric-row{padding:.55rem 0;font-size:.8125rem}
.employees-workforce-page .wf-howto-list{font-size:.75rem;line-height:1.5}
.employees-workforce-page .wf-overview-list{max-height:28rem}
.employees-workforce-page .wf-overview-row{min-height:3.75rem;padding:.7rem .65rem;gap:.8rem}
.employees-workforce-page .wf-overview-position strong{font-size:.8125rem;font-weight:600}
.employees-workforce-page .wf-overview-position small{font-size:.75rem}
.employees-workforce-page .wf-overview-numbers{grid-template-columns:repeat(3,72px);gap:.4rem}
.employees-workforce-page .wf-overview-numbers>span{padding:.45rem .5rem}
.employees-workforce-page .wf-overview-numbers small{font-size:.6875rem}
.employees-workforce-page .wf-overview-numbers strong{font-size:.8125rem}
.employees-workforce-page .wf-position-workspace{gap:1rem}
.employees-workforce-page .wf-position-list-card{padding:0;overflow:hidden}
.employees-workforce-page .wf-position-list-card .wf-toolbar{padding:.875rem 1rem;margin:0}
.employees-workforce-page .wf-search{height:2.5rem;min-height:2.5rem;max-width:34rem;padding:0 .75rem}
.employees-workforce-page .wf-search input{font-size:.8125rem}
.employees-workforce-page .wf-control{font-size:.75rem}
.employees-workforce-page .wf-control input,.employees-workforce-page .wf-control select,.employees-workforce-page .wf-control textarea{min-height:2.5rem;padding:.625rem .75rem;font-size:.8125rem}
.employees-workforce-page .wf-position-table-wrap{max-height:32rem}
.employees-workforce-page .data-table th,.employees-workforce-page .erp-table th{font-size:.6875rem;padding:.75rem}
.employees-workforce-page .data-table td,.employees-workforce-page .erp-table td{font-size:.8125rem;padding:.75rem}
.employees-workforce-page .data-table .muted{font-size:.75rem}
.employees-workforce-page .row-actions button{min-height:2rem;padding:0 .65rem;border-radius:var(--ems-radius-sm);font-size:.75rem;font-weight:600}
.employees-workforce-page .wf-position-inspector{padding:0;overflow:hidden}
.employees-workforce-page .wf-inspector-head{padding:1rem 1.125rem}
.employees-workforce-page .wf-inspector-head h3{font-size:1rem}
.employees-workforce-page .wf-inspector-head p{font-size:.75rem}
.employees-workforce-page .wf-inspector-head>div>span{font-size:.6875rem}
.employees-workforce-page .wf-inspector-kpis{gap:.5rem;padding:.875rem 1rem}
.employees-workforce-page .wf-inspector-kpis div{padding:.65rem}
.employees-workforce-page .wf-inspector-kpis small{font-size:.6875rem}
.employees-workforce-page .wf-inspector-kpis strong{font-size:.92rem}
.employees-workforce-page .wf-inspector-section{padding:.875rem 1.125rem}
.employees-workforce-page .wf-inspector-section h4{font-size:.8125rem}
.employees-workforce-page .wf-detail-list dt{font-size:.6875rem}
.employees-workforce-page .wf-detail-list dd{font-size:.8125rem;line-height:1.45}
.employees-workforce-page .wf-inspector-actions{padding:.875rem 1rem;gap:.5rem}
.employees-workforce-page .wf-vacancy-note{padding:.75rem .875rem;font-size:.75rem;line-height:1.5}
.employees-workforce-page .wf-chip{font-size:.75rem}
.employees-workforce-page .wf-count-label{font-size:.75rem}
@media(max-width:1280px){.employees-workforce-page .wf-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.employees-workforce-page .wf-overview-layout{grid-template-columns:1fr}}
@media(max-width:760px){.employees-workforce-page .wf-header-actions,.employees-workforce-page .wf-header-actions .erp-btn{width:100%}.employees-workforce-page .wf-header-actions .erp-btn{justify-content:center}.employees-workforce-page .wf-kpis{grid-template-columns:1fr}.employees-workforce-page .wf-overview-numbers{grid-template-columns:repeat(3,minmax(0,1fr))}}

</style>
<script>
(function () {
  var root = document.querySelector('.employees-workforce-page');
  if (!root) return;
  var apiBase = root.getAttribute('data-api-base') || '';
  var statusEl = document.getElementById('wfStatus');

  // Drawers are opt-in UI. Force the initial state closed even if a browser/cache
  // restores DOM properties from a prior navigation.
  var initialDrawer = document.getElementById('wfDrawer');
  var initialDrawerBackdrop = document.getElementById('wfDrawerBackdrop');
  if (initialDrawer) {
    initialDrawer.hidden = true;
    initialDrawer.setAttribute('aria-hidden', 'true');
  }
  if (initialDrawerBackdrop) initialDrawerBackdrop.hidden = true;
  var positionsOptions = [];
  try { positionsOptions = JSON.parse(root.getAttribute('data-positions') || '[]') || []; } catch (e) { positionsOptions = []; }
  var initialPositionId = parseInt(root.getAttribute('data-initial-position') || '0', 10) || 0;
  var selectedPositionData = null;
  var actionModal=document.getElementById('wfActionModal'),actionBackdrop=document.getElementById('wfActionBackdrop'),actionTitle=document.getElementById('wfActionTitle'),actionMessage=document.getElementById('wfActionMessage'),actionPositionWrap=document.getElementById('wfActionPositionWrap'),actionPosition=document.getElementById('wfActionPosition'),actionReasonWrap=document.getElementById('wfActionReasonWrap'),actionReason=document.getElementById('wfActionReason'),actionConfirm=document.getElementById('wfActionConfirm'),pendingAction=null;
  function closeActionModal(){pendingAction=null;if(actionModal)actionModal.hidden=true;if(actionBackdrop)actionBackdrop.hidden=true;if(actionReason)actionReason.value='';if(actionPosition)actionPosition.value='';}
  function openActionModal(opts,cb){if(!actionModal)return;pendingAction=cb||null;actionTitle.textContent=opts.title||'Confirm action';actionMessage.textContent=opts.message||'';actionReasonWrap.hidden=!opts.reason;actionPositionWrap.hidden=!opts.position;if(opts.position){actionPosition.innerHTML='<option value="">Select position…</option>'+positionsOptions.map(function(p){return '<option value="'+p.id+'">'+esc(p.label||('Position '+p.id))+'</option>';}).join('');}actionConfirm.textContent=opts.confirmLabel||'Confirm';actionModal.hidden=false;actionBackdrop.hidden=false;if(window.lucide)window.lucide.createIcons();}


  function setStatus(m) { if (statusEl) statusEl.textContent = m || ''; }
  function authUrl(path) {
    var url = apiBase.replace(/\/$/, '') + path;
    try {
      return new URL(url, window.location.origin).toString();
    } catch (e) { return url; }
  }
  function api(method, path, body) {
    var opts = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (body != null) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    return fetch(authUrl(path), opts).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); });
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }

  function humanize(value) {
    return String(value == null || value === '' ? '—' : value).replace(/_/g, ' ').replace(/\b\w/g, function (m) { return m.toUpperCase(); });
  }

  function renderPositionInspector(p) {
    var empty = document.getElementById('wfInspectorEmpty');
    var content = document.getElementById('wfInspectorContent');
    var inspector = document.getElementById('wfPositionInspector');
    var workspace = root.querySelector('.wf-position-workspace');
    if (!p || !p.id || !inspector || !content || !empty) {
      selectedPositionData = null;
      if (workspace) workspace.classList.remove('has-selection');
      if (inspector) inspector.setAttribute('data-position-id', '');
      empty.hidden = false;
      content.hidden = true;
      return;
    }
    selectedPositionData = p;
    if (workspace) workspace.classList.add('has-selection');
    inspector.setAttribute('data-position-id', String(p.id));
    empty.hidden = true;
    content.hidden = false;
    document.getElementById('wfInspectorName').textContent = p.position_name || 'Position';
    document.getElementById('wfInspectorCode').textContent = [p.position_code || '', p.org_unit_name || ''].filter(Boolean).join(' · ') || '—';
    var status = document.getElementById('wfInspectorStatus');
    status.textContent = p.status || '—';
    status.className = 'wf-chip ' + (p.status === 'active' ? 'is-ready' : (p.status === 'frozen' ? 'is-warning' : 'is-neutral'));
    document.getElementById('wfInspectorApproved').textContent = String(p.approved_headcount || 0);
    document.getElementById('wfInspectorFilled').textContent = String(p.filled_count || 0);
    document.getElementById('wfInspectorVacant').textContent = String(p.vacant_count || 0);
    document.getElementById('wfInspectorOrg').textContent = p.org_unit_name || '—';
    document.getElementById('wfInspectorDesig').textContent = p.designation_name || '—';
    document.getElementById('wfInspectorReports').textContent = p.reports_to_name || '—';
    document.getElementById('wfInspectorBranch').textContent = p.branch_name || '—';
    document.getElementById('wfInspectorEmployment').textContent = humanize(p.employment_type);
    document.getElementById('wfInspectorGrade').textContent = [p.level_name || '', p.pay_grade || ''].filter(Boolean).join(' · ') || '—';
    document.getElementById('wfInspectorDescription').textContent = p.description || 'No description added.';
    var statusBtn = document.getElementById('wfInspectorStatusBtn');
    if (statusBtn) {
      var active = p.status === 'active';
      statusBtn.innerHTML = active ? '<i data-lucide="snowflake"></i><span>Freeze</span>' : '<i data-lucide="play"></i><span>Activate</span>';
      statusBtn.setAttribute('data-next-status', active ? 'freeze' : 'activate');
    }
    root.querySelectorAll('#wfPositionsBody tr[data-id]').forEach(function (tr) {
      tr.classList.toggle('is-selected', String(tr.getAttribute('data-id')) === String(p.id));
    });
    if (window.lucide) window.lucide.createIcons();
  }

  function selectPosition(positionId) {
    positionId = parseInt(positionId || '0', 10) || 0;
    if (!positionId) { renderPositionInspector(null); return Promise.resolve(null); }
    return api('GET', '/positions/' + positionId).then(function (res) {
      if (!res.ok) { setStatus((res.json && res.json.message) || 'Position load failed'); return null; }
      var p = res.json && res.json.data && res.json.data.position;
      renderPositionInspector(p || null);
      return p || null;
    });
  }

  function switchTab(name) {
    root.querySelectorAll('.wf-tab').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-tab') === name); });
    root.querySelectorAll('.wf-panel').forEach(function (p) {
      var on = p.getAttribute('data-panel') === name;
      p.classList.toggle('is-active', on);
      if (on) p.removeAttribute('hidden'); else p.setAttribute('hidden', 'hidden');
    });
    if (name === 'vacancies') loadVacancies();
    if (name === 'readiness') loadEmployeeReadiness();
    if (name === 'migration') { loadReconciliation(); loadMapping(); loadAuthority(); loadMigration(); }
  }

  function switchSub(name) {
    root.querySelectorAll('.wf-subtab').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-sub') === name); });
    root.querySelectorAll('.wf-subpanel').forEach(function (p) {
      var on = p.getAttribute('data-subpanel') === name;
      p.classList.toggle('is-active', on);
      if (on) p.removeAttribute('hidden'); else p.setAttribute('hidden', 'hidden');
    });
    if (name === 'readiness') loadEmployeeReadiness();
  }

  function openDrawer(pos) {
    document.getElementById('wfDrawerTitle').textContent = pos && pos.id ? 'Edit Position' : 'Add Position';
    document.getElementById('wfPosId').value = pos && pos.id ? pos.id : '';
    document.getElementById('wfPosCode').value = pos && pos.position_code ? pos.position_code : '';
    document.getElementById('wfPosName').value = pos && pos.position_name ? pos.position_name : '';
    document.getElementById('wfPosOrg').value = pos && pos.org_unit_id ? pos.org_unit_id : '';
    document.getElementById('wfPosDesig').value = pos && pos.designation_id ? pos.designation_id : '';
    document.getElementById('wfPosReports').value = pos && pos.reports_to_position_id ? pos.reports_to_position_id : '';
    document.getElementById('wfPosApproved').value = pos && pos.approved_headcount != null ? pos.approved_headcount : 1;
    document.getElementById('wfPosStatus').value = pos && pos.status ? pos.status : 'active';
    document.getElementById('wfPosDesc').value = pos && pos.description ? pos.description : '';
    var drawer = document.getElementById('wfDrawer');
    var backdrop = document.getElementById('wfDrawerBackdrop');
    drawer.hidden = false;
    drawer.setAttribute('aria-hidden', 'false');
    backdrop.hidden = false;
    window.requestAnimationFrame(function () {
      var firstField = document.getElementById('wfPosCode');
      if (firstField) firstField.focus();
    });
  }
  function closeDrawer() {
    var drawer = document.getElementById('wfDrawer');
    var backdrop = document.getElementById('wfDrawerBackdrop');
    drawer.hidden = true;
    drawer.setAttribute('aria-hidden', 'true');
    backdrop.hidden = true;
  }

  function renderPositions(list) {
    var body = document.getElementById('wfPositionsBody');
    var countLabel = document.getElementById('wfPositionCount');
    if (countLabel) countLabel.textContent = String((list || []).length) + ' position' + ((list || []).length === 1 ? '' : 's');
    if (!list || !list.length) {
      body.innerHTML = '<tr><td colspan="5" class="empty-state">No positions.</td></tr>';
      positionsOptions = [];
      renderPositionInspector(null);
      return;
    }
    positionsOptions = list.map(function (p) {
      return { id: p.id, label: (p.position_code || '') + ' — ' + (p.position_name || '') };
    });
    body.innerHTML = list.map(function (p) {
      var selected = selectedPositionData && String(selectedPositionData.id) === String(p.id) ? ' class="is-selected"' : '';
      var statusClass = p.status === 'active' ? 'is-ready' : (p.status === 'frozen' ? 'is-warning' : 'is-neutral');
      return '<tr data-id="' + p.id + '"' + selected + '><td><strong>' + esc(p.position_name) + '</strong><div class="muted">' + esc((p.position_code || '') + (p.designation_name ? ' · ' + p.designation_name : '')) + '</div></td>' +
        '<td>' + esc(p.org_unit_name || '—') + '</td>' +
        '<td><strong>' + (p.filled_count || 0) + '/' + (p.approved_headcount || 0) + '</strong><div class="muted">' + (p.vacant_count || 0) + ' vacant</div></td>' +
        '<td><span class="wf-chip ' + statusClass + '">' + esc(p.status || '') + '</span></td><td class="row-actions">' +
        '<button type="button" data-act="view">View</button>' +
        '<button type="button" data-act="edit">Edit</button>' +
        '<button type="button" data-act="seats">Seats</button>' +
        '</td></tr>';
    }).join('');
    var sel = document.getElementById('wfSeatPosition');
    var cur = sel.value;
    sel.innerHTML = '<option value="">Select position…</option>' + list.map(function (p) {
      return '<option value="' + p.id + '">' + esc(p.position_code + ' — ' + p.position_name) + '</option>';
    }).join('');
    if (cur) sel.value = cur;
    if (selectedPositionData && !list.some(function (p) { return String(p.id) === String(selectedPositionData.id); })) {
      renderPositionInspector(null);
    }
  }

  function loadPositions() {
    var q = (document.getElementById('wfPosSearch').value || '').trim();
    api('GET', '/positions' + (q ? ('?q=' + encodeURIComponent(q)) : '')).then(function (res) {
      if (!res.ok) { setStatus((res.json && res.json.message) || 'Load failed'); return; }
      renderPositions((res.json.data && res.json.data.positions) || []);
      setStatus('Positions refreshed.');
    });
  }

  function loadSeats(positionId) {
    if (!positionId) {
      document.getElementById('wfSeatsBody').innerHTML = '<tr><td colspan="5" class="empty-state">Select a position.</td></tr>';
      return;
    }
    api('GET', '/positions/' + positionId).then(function (res) {
      if (!res.ok) { setStatus((res.json && res.json.message) || 'Seat load failed'); return; }
      var data = res.json.data || {};
      var p = data.position || {};
      var seats = data.seats || [];
      document.getElementById('wfApprovedInput').value = p.approved_headcount || 0;
      document.getElementById('wfSeatSummary').textContent =
        'Approved ' + (p.approved_headcount || 0) + ' · Filled ' + (p.filled_count || 0) + ' · Vacant ' + (p.vacant_count || 0);
      document.getElementById('wfSeatsBody').innerHTML = seats.length ? seats.map(function (s) {
        return '<tr data-seat="' + s.id + '"><td>' + esc(s.seat_code) + '</td><td>' + esc(s.occupant_display_name || '—') + '</td>' +
          '<td>' + esc(s.occupancy || '') + '</td><td>' + esc(s.control_status || '') + '</td>' +
          '<td class="row-actions">' +
          (s.control_status === 'frozen'
            ? '<button type="button" data-seat-act="active">Activate</button>'
            : '<button type="button" data-seat-act="frozen">Freeze</button>') +
          '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="empty-state">No seats.</td></tr>';
    });
  }

  function loadVacancies() {
    api('GET', '/vacancies').then(function (res) {
      var body = document.getElementById('wfVacanciesBody');
      var list = (res.json && res.json.data && res.json.data.vacancies) || [];
      var countEl = document.getElementById('wfVacancyCount');
      if (countEl) countEl.textContent = String(list.length) + ' current vacanc' + (list.length === 1 ? 'y' : 'ies');
      var kpiVacant = document.getElementById('wfKpiVacant');
      if (kpiVacant) kpiVacant.textContent = String(list.length);
      body.innerHTML = list.length ? list.map(function (v) {
        var pid = v.position_id || 0;
        return '<tr><td><strong>' + esc(v.seat_code || '') + '</strong></td><td>' + esc((v.position_code || '') + ' — ' + (v.position_name || '')) + '</td><td><span class="wf-chip is-neutral">' + esc(v.control_status || '') + '</span></td><td>' + esc(v.effective_from || '—') + '</td><td class="row-actions">' +
          (pid ? '<button type="button" data-vacancy-seats="' + pid + '">Manage seats</button>' : '—') +
          '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="empty-state wf-empty-action"><div class="wf-empty-compact"><i data-lucide="user-round-search"></i><strong>No vacant seats yet</strong><span>Every approved seat is currently filled. Add approved capacity to a position; every new unoccupied seat appears here automatically.</span><button type="button" class="erp-btn primary wf-btn wf-btn-primary" data-create-vacancy-inline><i data-lucide="user-round-plus"></i><span>Add approved seat</span></button></div></td></tr>';
      if (window.lucide) window.lucide.createIcons();
    });
  }

  function bumpHeadcountByOne(positionId, reason) {
    positionId = parseInt(positionId || '0', 10) || 0;
    if (!positionId) {
      setStatus('Select a position first.');
      return Promise.resolve(null);
    }
    return api('GET', '/positions/' + positionId).then(function (res) {
      if (!res.ok) {
        setStatus((res.json && res.json.message) || 'Position load failed');
        return null;
      }
      var p = (res.json && res.json.data && res.json.data.position) || {};
      var current = parseInt(p.approved_headcount || '0', 10) || 0;
      var filled = parseInt(p.filled_count || '0', 10) || 0;
      var next = Math.max(current, filled) + 1;
      return api('POST', '/positions/headcount/' + positionId, {
        approved_headcount: next,
        reason: reason || 'Create vacant seat for hiring capacity'
      }).then(function (adj) {
        setStatus((adj.json && adj.json.message) || (adj.ok ? 'Approved seat added.' : 'Headcount update failed'));
        if (adj.ok) {
          loadSeats(positionId);
          loadPositions();
          loadVacancies();
        }
        return adj;
      });
    });
  }

  function openCreateVacancyFlow(preferredPositionId) {
    preferredPositionId = parseInt(preferredPositionId || '0', 10) || 0;
    if (!positionsOptions.length) {
      setStatus('No positions available. Add a position first.');
      return;
    }
    openActionModal({
      title: 'Add approved seat',
      message: 'Choose a position to open one extra approved seat. The new seat stays vacant until someone is assigned, and it appears on the Vacancies tab.',
      position: true,
      reason: true,
      confirmLabel: 'Add approved seat'
    }, function (values) {
      var id = parseInt(values.position || '0', 10) || 0;
      bumpHeadcountByOne(id, values.reason || 'Add approved workforce seat').then(function (adj) {
        if (!adj || !adj.ok) return;
        document.getElementById('wfSeatPosition').value = String(id);
        switchTab('seats');
        loadSeats(id);
      });
    });
    if (preferredPositionId && actionPosition) {
      actionPosition.value = String(preferredPositionId);
    } else if (selectedPositionData && selectedPositionData.id && actionPosition) {
      actionPosition.value = String(selectedPositionData.id);
    }
  }

  var READINESS_NEUTRAL = ['DEMO_TEST', 'HISTORICAL', 'NON_EMPLOYEE'];

  function readinessChip(classification) {
    if (classification === 'READY') return 'is-ready';
    if (READINESS_NEUTRAL.indexOf(classification) !== -1) return 'is-neutral';
    return 'is-warning';
  }

  function renderEmployeeReadiness(data) {
    data = data || {};
    var summary = data.summary || {};
    var recruitment = data.recruitment_blockers || [];
    root.querySelectorAll('[data-readiness-kpi]').forEach(function (el) {
      var key = el.getAttribute('data-readiness-kpi');
      el.textContent = String(key === 'recruitment_blocker_count' ? recruitment.length : (summary[key] || 0));
    });
    var note = document.getElementById('wfReadinessRecruitment');
    if (note) {
      note.hidden = recruitment.length === 0;
      var text = note.querySelector('span');
      if (text) {
        text.innerHTML = '<strong>Recruitment integration blockers:</strong> ' + esc(recruitment.map(function (b) { return b.message || ''; }).join(' '));
      }
    }
    var body = document.getElementById('wfReadinessBody');
    var rows = data.employees || [];
    if (!body) return;
    body.innerHTML = rows.length ? rows.map(function (r) {
      var classification = r.classification || 'MANUAL_REVIEW';
      var search = [r.employee_name,r.employee_code,r.legacy_department,r.legacy_designation,r.org_unit_name,r.position_name].join(' ').toLowerCase();
      var identityChip = r.identity_status === 'verified' ? 'is-ready' : 'is-warning';
      var legacyClass = r.legacy_department_is_historical ? ' class="wf-legacy-historical"' : '';
      return '<tr data-readiness-class="' + esc(classification) + '" data-readiness-group="' + esc(r.filter_group || 'manual_review') + '" data-readiness-workforce="' + (r.in_active_workforce ? '1' : '0') + '" data-readiness-search="' + esc(search) + '">' +
        '<td><strong>' + esc(r.employee_name || '') + '</strong><div class="muted">#' + (r.employee_id || 0) + ' · ' + esc(r.employee_code || '') + ' · ' + esc(r.employment_status || '') + '</div></td>' +
        '<td><span class="wf-chip ' + identityChip + '">' + esc(r.identity_status || '') + '</span><div class="muted">ERP ' + (r.erp_user_id || 0) + ' · eFactor ' + (r.factor_user_id || 0) + '</div></td>' +
        '<td><strong' + legacyClass + '>' + esc(r.legacy_department || 'Not Assigned') + '</strong><div class="muted">' + esc(r.legacy_designation || 'Not Assigned') + '</div></td>' +
        '<td><strong>' + esc(r.position_name || 'Position not assigned') + '</strong><div class="muted">' + esc((r.org_unit_name || 'Organization unit not assigned') + ' · ' + (r.seat_code || 'Seat not assigned')) + '</div></td>' +
        '<td><span class="wf-chip ' + readinessChip(classification) + '">' + esc(humanize(classification)) + '</span><div class="muted">' + esc(r.message || '') + '</div></td>' +
        '<td>' + esc(r.recommended_action || '') + '</td></tr>';
    }).join('') : '<tr><td colspan="6" class="empty-state">No employee readiness data is available.</td></tr>';
    applyReadinessFilters();
    if (window.lucide) window.lucide.createIcons();
  }

  function applyReadinessFilters() {
    var q = ((document.getElementById('wfReadinessSearch') || {}).value || '').trim().toLowerCase();
    var group = ((document.getElementById('wfReadinessClass') || {}).value || '').trim();
    var scope = ((document.getElementById('wfReadinessScope') || {}).value || 'active_workforce').trim();
    var visible = 0;
    root.querySelectorAll('#wfReadinessBody tr[data-readiness-class]').forEach(function (tr) {
      var matchesGroup = !group || tr.getAttribute('data-readiness-group') === group;
      var matchesSearch = !q || (tr.getAttribute('data-readiness-search') || '').indexOf(q) !== -1;
      // An explicit classification filter always wins so that picking
      // "Historical" or "Demo / Test" is not silently emptied by the scope.
      var matchesScope = scope === 'all' || group !== '' || tr.getAttribute('data-readiness-workforce') === '1';
      var show = matchesGroup && matchesSearch && matchesScope;
      tr.hidden = !show;
      if (show) visible++;
    });
    var count = document.getElementById('wfReadinessCount');
    if (count) count.textContent = String(visible) + ' record' + (visible === 1 ? '' : 's');
  }

  function loadEmployeeReadiness() {
    api('GET', '/readiness').then(function (res) {
      if (!res.ok) { setStatus((res.json && res.json.message) || 'Readiness load failed'); return; }
      var readiness = (res.json && res.json.data) || {};
      renderEmployeeReadiness(readiness.employee_readiness || {});
      setStatus('Employee Master readiness refreshed.');
    });
  }

  function loadMigration() {
    api('GET', '/migration-review').then(function (res) {
      var data = (res.json && res.json.data) || {};
      var counts = data.counts || {};
      root.querySelectorAll('#wfMigCounts [data-c]').forEach(function (el) {
        el.textContent = String(counts[el.getAttribute('data-c')] || 0);
      });
      var rows = data.rows || [];
      document.getElementById('wfMigBody').innerHTML = rows.length ? rows.slice(0, 100).map(function (r) {
        return '<tr><td>' + esc(r.classification) + '</td><td>' + esc((r.source_type || '') + ' #' + (r.source_id || '')) + '</td>' +
          '<td>' + esc(r.employee_id || '—') + '</td><td>' + esc(r.position_id || '—') + '</td><td>' + esc(r.message || '') + '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="empty-state">No migration review rows.</td></tr>';
    });
  }

  function loadReconciliation() {
    api('GET', '/reconciliation').then(function (res) {
      var data = (res.json && res.json.data) || {};
      var rows = data.parity_view || [];
      document.getElementById('wfReconBody').innerHTML = rows.length ? rows.slice(0, 200).map(function (r) {
        return '<tr><td>' + esc(r.position_group || '') + '</td>' +
          '<td>' + (r.legacy_plan == null ? '—' : r.legacy_plan) + '</td>' +
          '<td>' + (r.new_approved || 0) + '</td><td>' + (r.filled || 0) + '</td><td>' + (r.vacant || 0) + '</td>' +
          '<td>' + (r.difference == null ? '—' : r.difference) + '</td><td>' + esc(r.status || '') + '</td></tr>';
      }).join('') : '<tr><td colspan="7" class="empty-state">No reconciliation rows.</td></tr>';
    });
  }

  function loadMapping() {
    api('GET', '/reconciliation').then(function (res) {
      var data = (res.json && res.json.data) || {};
      var issues = data.mapping_issues || [];
      document.getElementById('wfMappingBody').innerHTML = issues.length ? issues.slice(0, 100).map(function (mi) {
        var eid = mi.employee_id || 0;
        var acts = (mi.resolvable && eid)
          ? '<button type="button" data-map-act="map">Map</button> <button type="button" data-map-act="exclude">Exclude</button>'
          : '—';
        return '<tr data-employee="' + eid + '" data-position="' + (mi.position_id || '') + '">' +
          '<td>' + esc(mi.classification || '') + '</td>' +
          '<td>' + esc(mi.employee_name || mi.employee_id || '—') + '</td>' +
          '<td>' + esc(mi.position_id || '—') + '</td>' +
          '<td>' + esc(mi.message || '') + '</td><td class="row-actions">' + acts + '</td></tr>';
      }).join('') : '<tr><td colspan="5" class="empty-state">No mapping issues.</td></tr>';
    });
    loadMigration();
  }

  function applyAuthority(status) {
    if (!status) return;
    var ready = status.readiness || {};
    var authorityLabel = document.getElementById('wfAuthorityLabel');
    var authorityBannerText = document.getElementById('wfAuthorityBannerText');
    var sourceStrip = document.getElementById('wfAuthorityBanner');
    var recruitmentHint = document.getElementById('wfRecruitmentHint');
    if (authorityLabel) authorityLabel.textContent = status.authority_label || '';
    if (authorityBannerText) authorityBannerText.textContent = status.banner || '';
    if (sourceStrip) {
      var positionsAuthority = status.authority_source === 'positions';
      sourceStrip.classList.toggle('is-position-source', positionsAuthority);
      sourceStrip.classList.toggle('is-transition-source', !positionsAuthority);
    }
    if (recruitmentHint && status.recruitment_note) recruitmentHint.textContent = status.recruitment_note;
    document.getElementById('wfAuthSource').textContent = status.authority_label || '';
    document.getElementById('wfAuthKey').textContent = status.authority_source || '';
    document.getElementById('wfAuthReady').textContent = ready.status || '—';
    var blockers = ready.blockers || [];
    document.getElementById('wfAuthBlockers').innerHTML = blockers.length
      ? blockers.slice(0, 50).map(function (b) {
          return '<li><code>' + esc(b.code || '') + '</code> ' + esc(b.message || '') + '</li>';
        }).join('')
      : '<li>No blockers.</li>';
  }

  function loadAuthority() {
    api('GET', '/authority').then(function (res) {
      if (!res.ok) { setStatus((res.json && res.json.message) || 'Authority load failed'); return; }
      applyAuthority((res.json && res.json.data) || {});
    });
  }

  root.querySelectorAll('.wf-tab').forEach(function (b) {
    b.addEventListener('click', function () { switchTab(b.getAttribute('data-tab')); });
  });
  root.querySelectorAll('.wf-subtab').forEach(function (b) {
    b.addEventListener('click', function () { switchSub(b.getAttribute('data-sub')); });
  });
  root.querySelectorAll('[data-go-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () { switchTab(btn.getAttribute('data-go-tab')); });
  });
  root.querySelectorAll('[data-overview-position]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchTab('positions');
      selectPosition(btn.getAttribute('data-overview-position'));
    });
  });
  var wfReloadBtn = document.getElementById('wfReloadBtn');
  if (wfReloadBtn) wfReloadBtn.addEventListener('click', function () {
    loadPositions(); loadVacancies(); loadEmployeeReadiness(); loadAuthority(); setStatus('Workforce data refreshed.');
  });
  var wfOpenOrganizationBtn = document.getElementById('wfOpenOrganizationBtn');
  if (wfOpenOrganizationBtn) wfOpenOrganizationBtn.addEventListener('click', function () {
    window.location.hash = '#employee-organization';
  });
  document.getElementById('wfAddPositionBtn').addEventListener('click', function () { openDrawer(null); });
  ['wfHowToCreateVacancy', 'wfVacanciesCreateBtn'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('click', function () { openCreateVacancyFlow(); });
  });
  document.getElementById('wfDrawerClose').addEventListener('click', closeDrawer);
  var wfDrawerCancel=document.getElementById('wfDrawerCancel'); if(wfDrawerCancel) wfDrawerCancel.addEventListener('click', closeDrawer);
  root.querySelectorAll('[data-open-admin]').forEach(function(btn){btn.addEventListener('click',function(){var details=root.querySelector('.wf-admin-tools');if(details)details.open=true;var target=btn.getAttribute('data-open-admin');switchSub(target==='recon'?'recon':target);if(details&&details.scrollIntoView)details.scrollIntoView({behavior:'smooth',block:'start'});});});
  document.getElementById('wfDrawerBackdrop').addEventListener('click', closeDrawer);
  document.getElementById('wfPosRefresh').addEventListener('click', loadPositions);
  document.getElementById('wfPosSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); loadPositions(); } });
  document.getElementById('wfReconRefresh').addEventListener('click', function () { loadReconciliation(); loadMapping(); loadAuthority(); });
  var readinessRefresh = document.getElementById('wfReadinessRefresh');
  if (readinessRefresh) readinessRefresh.addEventListener('click', loadEmployeeReadiness);
  var readinessSearch = document.getElementById('wfReadinessSearch');
  if (readinessSearch) readinessSearch.addEventListener('input', applyReadinessFilters);
  var readinessClass = document.getElementById('wfReadinessClass');
  if (readinessClass) readinessClass.addEventListener('change', applyReadinessFilters);
  var readinessScope = document.getElementById('wfReadinessScope');
  if (readinessScope) readinessScope.addEventListener('change', applyReadinessFilters);
  // Apply the default "Active workforce" scope to the server-rendered rows.
  applyReadinessFilters();

  document.getElementById('wfPositionsBody').addEventListener('click', function (e) {
    var tr = e.target.closest('tr[data-id]');
    if (!tr) return;
    var id = tr.getAttribute('data-id');
    var btn = e.target.closest('button[data-act]');
    if (!btn) { selectPosition(id); return; }
    var act = btn.getAttribute('data-act');
    if (act === 'view') { selectPosition(id); return; }
    if (act === 'seats') {
      document.getElementById('wfSeatPosition').value = id;
      switchTab('seats');
      loadSeats(id);
      return;
    }
    if (act === 'edit') {
      selectPosition(id).then(function (p) { if (p) openDrawer(p); });
    }
  });

  var wfInspectorEdit = document.getElementById('wfInspectorEdit');
  if (wfInspectorEdit) wfInspectorEdit.addEventListener('click', function () {
    if (selectedPositionData) openDrawer(selectedPositionData);
  });
  var wfInspectorSeats = document.getElementById('wfInspectorSeats');
  if (wfInspectorSeats) wfInspectorSeats.addEventListener('click', function () {
    if (!selectedPositionData) return;
    document.getElementById('wfSeatPosition').value = selectedPositionData.id;
    switchTab('seats');
    loadSeats(selectedPositionData.id);
  });
  var wfInspectorAddVacancy = document.getElementById('wfInspectorAddVacancy');
  if (wfInspectorAddVacancy) wfInspectorAddVacancy.addEventListener('click', function () {
    if (!selectedPositionData) return;
    bumpHeadcountByOne(selectedPositionData.id, 'Inspector: add approved seat').then(function (adj) {
      if (!adj || !adj.ok) return;
      selectPosition(selectedPositionData.id);
      document.getElementById('wfSeatPosition').value = selectedPositionData.id;
    });
  });
  var wfInspectorStatusBtn = document.getElementById('wfInspectorStatusBtn');
  if (wfInspectorStatusBtn) wfInspectorStatusBtn.addEventListener('click', function () {
    if (!selectedPositionData) return;
    var act = wfInspectorStatusBtn.getAttribute('data-next-status') || 'freeze';
    api('POST', '/positions/' + act + '/' + selectedPositionData.id, { reason: 'Position workspace status change' }).then(function (res) {
      setStatus((res.json && res.json.message) || 'Position status updated.');
      if (res.ok) { loadPositions(); selectPosition(selectedPositionData.id); }
    });
  });

  document.getElementById('wfDrawerForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var id = document.getElementById('wfPosId').value;
    var payload = {
      position_code: document.getElementById('wfPosCode').value,
      position_name: document.getElementById('wfPosName').value,
      org_unit_id: document.getElementById('wfPosOrg').value,
      designation_id: document.getElementById('wfPosDesig').value || null,
      reports_to_position_id: document.getElementById('wfPosReports').value || null,
      approved_headcount: parseInt(document.getElementById('wfPosApproved').value || '0', 10),
      status: document.getElementById('wfPosStatus').value,
      description: document.getElementById('wfPosDesc').value
    };
    var req = id ? api('POST', '/positions/update/' + id, payload) : api('POST', '/positions/store', payload);
    req.then(function (res) {
      setStatus((res.json && res.json.message) || (res.ok ? 'Saved' : 'Failed'));
      if (res.ok) { closeDrawer(); loadPositions(); }
    });
  });

  document.getElementById('wfSeatPosition').addEventListener('change', function () {
    loadSeats(this.value);
  });
  var wfAddOneVacancy = document.getElementById('wfAddOneVacancy');
  if (wfAddOneVacancy) wfAddOneVacancy.addEventListener('click', function () {
    var id = document.getElementById('wfSeatPosition').value;
    if (!id) { setStatus('Select a position first.'); return; }
    bumpHeadcountByOne(id, 'Seats tab: add approved seat');
  });
  document.getElementById('wfAdjustHeadcount').addEventListener('click', function () {
    var id = document.getElementById('wfSeatPosition').value;
    if (!id) return;
    var approved = parseInt(document.getElementById('wfApprovedInput').value || '0', 10);
    api('POST', '/positions/headcount/' + id, { approved_headcount: approved, reason: 'UI headcount adjust' }).then(function (res) {
      setStatus((res.json && res.json.message) || 'Headcount update');
      loadSeats(id);
      loadPositions();
      loadVacancies();
    });
  });
  document.getElementById('wfSeatsBody').addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-seat-act]');
    if (!btn) return;
    var tr = btn.closest('tr[data-seat]');
    if (!tr) return;
    api('POST', '/seats/status/' + tr.getAttribute('data-seat'), {
      control_status: btn.getAttribute('data-seat-act'),
      reason: 'UI seat status'
    }).then(function (res) {
      setStatus((res.json && res.json.message) || 'Seat status');
      loadSeats(document.getElementById('wfSeatPosition').value);
      loadVacancies();
    });
  });
  document.getElementById('wfVacanciesBody').addEventListener('click', function (e) {
    var createBtn = e.target.closest('[data-create-vacancy-inline]');
    if (createBtn) { openCreateVacancyFlow(); return; }
    var seatsBtn = e.target.closest('[data-vacancy-seats]');
    if (!seatsBtn) return;
    var pid = seatsBtn.getAttribute('data-vacancy-seats');
    document.getElementById('wfSeatPosition').value = pid;
    switchTab('seats');
    loadSeats(pid);
  });

  document.getElementById('wfMappingBody').addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-map-act]'); if (!btn) return;
    var tr = btn.closest('tr[data-employee]'); if (!tr) return;
    var employeeId = parseInt(tr.getAttribute('data-employee') || '0', 10); if (!employeeId) return;
    var act = btn.getAttribute('data-map-act');
    if (act === 'exclude') {
      openActionModal({title:'Accept workforce exception',message:'Exclude employee #'+employeeId+' from workforce readiness only when the exception is intentional and documented.',reason:true,confirmLabel:'Accept exception'},function(values){api('POST','/reconcile/accept-exception',{employee_id:employeeId,reason:values.reason,exception_type:'unmapped_employee'}).then(function(res){setStatus((res.json&&res.json.message)||'Exception updated');loadMapping();loadReconciliation();loadAuthority();});});
      return;
    }
    if (act === 'map') {
      if (!positionsOptions.length) { setStatus('No positions available to map.'); return; }
      openActionModal({title:'Map employee to position',message:'Choose the approved position for employee #'+employeeId+'. The service will allocate a valid seat and preserve assignment rules.',position:true,reason:true,confirmLabel:'Map employee'},function(values){api('POST','/reconcile/map-employee',{employee_id:employeeId,position_id:parseInt(values.position,10),reason:values.reason}).then(function(res){setStatus((res.json&&res.json.message)||'Mapping updated');loadMapping();loadReconciliation();loadAuthority();loadPositions();});});
    }
  });

  document.getElementById('wfActivateAuthority').addEventListener('click', function () {
    var reason=(document.getElementById('wfAuthReason').value||'').trim(),confirmed=document.getElementById('wfAuthConfirm').checked;
    if(!confirmed){setStatus('Confirmation checkbox required.');return;} if(!reason){setStatus('Mandatory reason required.');return;}
    openActionModal({title:'Activate Positions authority',message:'This changes the workforce authority for the current brand only. Recruitment is not permanently cut over by this action.',confirmLabel:'Activate authority'},function(){api('POST','/authority/activate',{reason:reason,confirmed:true}).then(function(res){setStatus((res.json&&res.json.message)||'Activate');if(res.ok&&res.json.data&&res.json.data.status)applyAuthority(res.json.data.status);else loadAuthority();});});
  });
  document.getElementById('wfRollbackAuthority').addEventListener('click', function () {
    var reason=(document.getElementById('wfAuthReason').value||'').trim(),confirmed=document.getElementById('wfAuthConfirm').checked;
    if(!confirmed){setStatus('Confirmation checkbox required.');return;} if(!reason){setStatus('Mandatory reason required.');return;}
    openActionModal({title:'Rollback workforce authority',message:'Return the current brand to Legacy Headcount authority. This action is audited.',confirmLabel:'Rollback to legacy'},function(){api('POST','/authority/rollback',{reason:reason,confirmed:true}).then(function(res){setStatus((res.json&&res.json.message)||'Rollback');if(res.ok&&res.json.data&&res.json.data.status)applyAuthority(res.json.data.status);else loadAuthority();});});
  });
  document.getElementById('wfAuthRefresh').addEventListener('click', loadAuthority);

  document.getElementById('wfBootstrapBtn').addEventListener('click', function () {
    openActionModal({title:'Review legacy workforce mapping',message:'Run the idempotent bootstrap/review against legacy plans and employees. Recruitment Workforce authority will not change.',confirmLabel:'Run review'},function(){api('POST','/bootstrap',{}).then(function(res){setStatus((res.json&&res.json.message)||'Bootstrap finished');loadPositions();loadMigration();loadReconciliation();loadMapping();loadAuthority();var adminTools=root.querySelector('.wf-admin-tools');if(adminTools)adminTools.open=true;});});
  });
  [document.getElementById('wfActionClose'),document.getElementById('wfActionCancel'),actionBackdrop].forEach(function(el){if(el)el.addEventListener('click',closeActionModal);});
  if(actionConfirm)actionConfirm.addEventListener('click',function(){if(!pendingAction)return;var values={reason:(actionReason&& !actionReasonWrap.hidden)?(actionReason.value||'').trim():'',position:(actionPosition&&!actionPositionWrap.hidden)?actionPosition.value:''};if(!actionReasonWrap.hidden&&!values.reason){setStatus('Mandatory reason required.');return;}if(!actionPositionWrap.hidden&&!values.position){setStatus('Select a position.');return;}var cb=pendingAction;closeActionModal();cb(values);});
})();
</script>

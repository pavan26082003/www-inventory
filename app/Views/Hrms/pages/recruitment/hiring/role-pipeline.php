<?php
/**
 * Recruitment > Hiring > Capacity
 * Role-wise recruitment pipeline backed by Employee Master capacity.
 * Read-only: no headcount mutation is exposed from this page.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('rrp_e')) {
    function rrp_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('rrp_n')) {
    function rrp_n($value) { return max(0, (int) $value); }
}

$pipeline = is_array($role_pipeline ?? null) ? $role_pipeline : array();
$rows = is_array($pipeline['rows'] ?? null) ? $pipeline['rows'] : array();
$summary = is_array($pipeline['summary'] ?? null) ? $pipeline['summary'] : array();
$departments = array();
foreach ($rows as $row) {
    $name = trim((string) ($row['department_name'] ?? ''));
    if ($name !== '' && $name !== 'Not assigned') { $departments[$name] = $name; }
}
natcasesort($departments);
?>
<section class="rrp-page" data-rrp-root>
<style>
.rrp-page{
    --rrp-bg:var(--ems-surface);--rrp-soft:var(--ems-surface-soft);--rrp-control:var(--ems-control-bg);
    --rrp-hover:var(--ems-control-hover-bg);--rrp-text:var(--ems-text);--rrp-deep:var(--ems-text-deep);
    --rrp-muted:var(--ems-muted);--rrp-border:var(--ems-border-card);--rrp-border-soft:var(--ems-border-soft);
    --rrp-border-control:var(--ems-border-control);--rrp-purple:var(--ems-primary);--rrp-green:var(--ems-green);
    --rrp-blue:var(--ems-blue);--rrp-orange:var(--ems-orange);--rrp-red:var(--ems-red);
    display:grid;gap:10px;width:100%;min-width:0;color:var(--rrp-text);
    font-family:var(--ems-font-family,Outfit,system-ui,-apple-system,"Segoe UI",sans-serif)
}
.rrp-page *{box-sizing:border-box;min-width:0}.rrp-page [hidden]{display:none!important}
.rrp-page svg,.rrp-page i[data-lucide]{width:15px;height:15px;stroke-width:2}
.rrp-panel{border:1px solid var(--rrp-border);border-radius:8px;background:var(--rrp-bg);box-shadow:var(--ems-shadow-card);overflow:hidden}
.rrp-panel-head{padding:12px 13px 10px;border-bottom:1px solid var(--rrp-border-soft);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.rrp-panel-title{display:flex;align-items:flex-start;gap:9px}.rrp-panel-icon{width:31px;height:31px;border-radius:7px;display:grid;place-items:center;color:var(--rrp-purple);background:var(--ems-primary-soft);flex:0 0 auto}
.rrp-panel-head h2{margin:0;color:var(--rrp-deep);font-size:13.5px;font-weight:650;line-height:1.2}.rrp-panel-head p{margin:3px 0 0;color:var(--rrp-muted);font-size:11.5px;line-height:1.4}
.rrp-source{display:inline-flex;align-items:center;gap:5px;color:var(--rrp-muted);font-size:10.5px;white-space:nowrap}.rrp-source strong{color:var(--rrp-deep);font-weight:600}
.rrp-toolbar{padding:9px 10px;border-bottom:1px solid var(--rrp-border-soft);display:grid;grid-template-columns:minmax(280px,1fr) minmax(170px,220px) minmax(155px,190px);gap:8px;background:var(--rrp-bg)}
.rrp-search{height:36px;display:flex;align-items:center;gap:7px;padding:0 10px;border:1px solid var(--rrp-border-control);border-radius:6px;background:var(--rrp-control);color:var(--rrp-muted)}
.rrp-search input{width:100%;border:0;outline:0;background:transparent;color:var(--rrp-deep);font:500 12px/1 var(--ems-font-family,Outfit,system-ui)}
.rrp-search input::placeholder{color:var(--rrp-muted)}
.rrp-select{height:36px;border:1px solid var(--rrp-border-control);border-radius:6px;background:var(--rrp-control);color:var(--rrp-deep);padding:0 30px 0 10px;font:500 12px/1 var(--ems-font-family,Outfit,system-ui);outline:0}
.rrp-search:focus-within,.rrp-select:focus{border-color:var(--ems-border-control-hover);box-shadow:var(--ems-shadow-focus)}
.rrp-table-wrap{width:100%;overflow-x:auto;scrollbar-width:thin}.rrp-table{width:100%;min-width:1180px;border-collapse:separate;border-spacing:0;table-layout:fixed}
.rrp-table th{height:38px;padding:0 9px;border-bottom:1px solid var(--rrp-border-soft);background:var(--rrp-soft);color:var(--rrp-muted);font-size:9.5px;font-weight:650;text-transform:uppercase;letter-spacing:.035em;text-align:center;white-space:nowrap}
.rrp-table th:first-child,.rrp-table th:nth-child(2){text-align:left}.rrp-table td{height:62px;padding:8px 9px;border-bottom:1px solid var(--rrp-border-soft);vertical-align:middle;text-align:center;color:var(--rrp-deep);font-size:11.5px}
.rrp-table tbody tr:last-child td{border-bottom:0}.rrp-table tbody tr:hover{background:var(--rrp-soft)}
.rrp-col-role{width:245px}.rrp-col-capacity{width:170px}.rrp-col-openings{width:100px}.rrp-col-stage{width:82px}
.rrp-role{text-align:left;display:grid;gap:4px}.rrp-role-top{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.rrp-role strong{font-size:12.5px;font-weight:650;color:var(--rrp-deep);line-height:1.2}.rrp-role-meta{color:var(--rrp-muted);font-size:10.5px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rrp-state{display:inline-flex;align-items:center;gap:5px;min-height:20px;padding:2px 7px;border-radius:5px;font-size:9.5px;font-weight:650;white-space:nowrap}.rrp-state:before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}.rrp-state.recruiting{color:var(--rrp-blue);background:color-mix(in srgb,var(--rrp-blue) 10%,var(--rrp-bg))}.rrp-state.needs_opening{color:var(--rrp-orange);background:color-mix(in srgb,var(--rrp-orange) 11%,var(--rrp-bg))}.rrp-state.joining{color:var(--rrp-green);background:color-mix(in srgb,var(--rrp-green) 10%,var(--rrp-bg))}.rrp-state.covered{color:var(--rrp-muted);background:var(--rrp-soft)}
.rrp-capacity{text-align:left;display:grid;gap:3px}.rrp-cap-line{display:flex;align-items:center;gap:7px;white-space:nowrap}.rrp-cap-line span{color:var(--rrp-muted);font-size:9.5px;min-width:49px}.rrp-cap-line strong{color:var(--rrp-deep);font-size:11px;font-weight:650}.rrp-cap-line.available strong{color:var(--rrp-orange)}
.rrp-openings{display:grid;justify-items:center;gap:2px}.rrp-openings strong{font-size:14px;font-weight:700;color:var(--rrp-deep);line-height:1}.rrp-openings small{font-size:9.5px;color:var(--rrp-muted);white-space:nowrap}.rrp-openings .remaining{color:var(--rrp-orange)}
.rrp-stage-number{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:26px;padding:0 6px;border-radius:5px;color:var(--rrp-deep);font-size:11.5px;font-weight:650;background:transparent}.rrp-stage-number.active{background:var(--rrp-soft)}.rrp-stage-number.shortlist{color:var(--rrp-blue)}.rrp-stage-number.interview{color:var(--rrp-orange)}.rrp-stage-number.selected,.rrp-stage-number.offer,.rrp-stage-number.joining,.rrp-stage-number.hired{color:var(--rrp-green)}
.rrp-empty{padding:42px 18px;text-align:center;color:var(--rrp-muted);font-size:12px}.rrp-empty span{display:grid;place-items:center;width:38px;height:38px;margin:0 auto 8px;border-radius:8px;background:var(--rrp-soft)}.rrp-empty strong{display:block;color:var(--rrp-deep);font-size:13px;margin-bottom:3px}
.rrp-foot{padding:9px 12px;border-top:1px solid var(--rrp-border-soft);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;color:var(--rrp-muted);font-size:10.5px}.rrp-foot strong{color:var(--rrp-deep);font-weight:600}
@media(max-width:850px){.rrp-toolbar{grid-template-columns:1fr 1fr}.rrp-search{grid-column:1/-1}}
@media(max-width:580px){.rrp-toolbar{grid-template-columns:1fr}.rrp-search{grid-column:auto}.rrp-source{width:100%}}
</style>

<section class="rrp-panel">
    <header class="rrp-panel-head">
        <div class="rrp-panel-title">
            <span class="rrp-panel-icon"><i data-lucide="git-pull-request-arrow"></i></span>
            <div>
                <h2>Hiring by Role</h2>
                <p>See Employee Master capacity and the live candidate pipeline for every role currently being hired.</p>
            </div>
        </div>
        <span class="rrp-source"><i data-lucide="database"></i><strong>Capacity:</strong> Employee Master &nbsp;·&nbsp; <strong>Pipeline:</strong> Recruitment</span>
    </header>

    <div class="rrp-toolbar">
        <label class="rrp-search"><i data-lucide="search"></i><input type="search" data-rrp-search placeholder="Search role, department, branch or job code..."></label>
        <select class="rrp-select" data-rrp-department>
            <option value="">All Departments</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= rrp_e(strtolower($department)); ?>"><?= rrp_e($department); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="rrp-select" data-rrp-state>
            <option value="">All Hiring States</option>
            <option value="recruiting">Recruiting</option>
            <option value="needs_opening">Needs Opening</option>
            <option value="joining">Joining</option>
            <option value="covered">Covered</option>
        </select>
    </div>

    <div class="rrp-table-wrap">
        <table class="rrp-table">
            <thead>
                <tr>
                    <th class="rrp-col-role">Role</th>
                    <th class="rrp-col-capacity">Employee Master Capacity</th>
                    <th class="rrp-col-openings">Openings</th>
                    <th class="rrp-col-stage">Applied</th>
                    <th class="rrp-col-stage">Screening</th>
                    <th class="rrp-col-stage">Shortlisted</th>
                    <th class="rrp-col-stage">Interview</th>
                    <th class="rrp-col-stage">Selected</th>
                    <th class="rrp-col-stage">Offer</th>
                    <th class="rrp-col-stage">Joining</th>
                    <th class="rrp-col-stage">Hired</th>
                </tr>
            </thead>
            <tbody data-rrp-body>
            <?php foreach ($rows as $row):
                $jobCodes = array_values(array_filter((array) ($row['job_codes'] ?? array())));
                $searchText = strtolower(implode(' ', array(
                    $row['role_name'] ?? '', $row['department_name'] ?? '', $row['branch_name'] ?? '',
                    implode(' ', $jobCodes), implode(' ', (array) ($row['job_titles'] ?? array()))
                )));
                $state = (string) ($row['hiring_state'] ?? 'covered');
                $stateClass = in_array($state, array('recruiting','needs_opening','joining','covered'), true) ? $state : 'covered';
                $applications = rrp_n($row['applications_total'] ?? 0);
            ?>
                <tr data-rrp-row data-search="<?= rrp_e($searchText); ?>" data-department="<?= rrp_e(strtolower((string) ($row['department_name'] ?? ''))); ?>" data-state="<?= rrp_e($stateClass); ?>">
                    <td>
                        <div class="rrp-role">
                            <div class="rrp-role-top">
                                <strong><?= rrp_e($row['role_name'] ?? 'Hiring role'); ?></strong>
                                <span class="rrp-state <?= rrp_e($stateClass); ?>"><?= rrp_e($row['hiring_state_label'] ?? 'Covered'); ?></span>
                            </div>
                            <div class="rrp-role-meta">
                                <?= rrp_e($row['department_name'] ?? 'Not assigned'); ?> · <?= rrp_e($row['branch_name'] ?? 'Company-wide'); ?> · <?= rrp_e($row['employment_type_label'] ?? 'Full Time'); ?>
                                <?php if (!empty($jobCodes)): ?> · <?= rrp_e(implode(', ', array_slice($jobCodes, 0, 2))); ?><?= count($jobCodes) > 2 ? ' +' . (count($jobCodes) - 2) : ''; ?><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="rrp-capacity">
                            <div class="rrp-cap-line"><span>Approved</span><strong><?= rrp_n($row['approved_headcount'] ?? 0); ?></strong></div>
                            <div class="rrp-cap-line"><span>Current</span><strong><?= rrp_n($row['current_employees'] ?? 0); ?></strong></div>
                            <div class="rrp-cap-line available"><span>Available</span><strong><?= rrp_n($row['available_vacancy'] ?? 0); ?></strong></div>
                        </div>
                    </td>
                    <td><div class="rrp-openings"><strong><?= rrp_n($row['openings'] ?? 0); ?></strong><small><span class="remaining"><?= rrp_n($row['to_fill'] ?? 0); ?></span> to fill · <?= rrp_n($row['active_jobs'] ?? 0); ?> job<?= rrp_n($row['active_jobs'] ?? 0) === 1 ? '' : 's'; ?></small></div></td>
                    <td><span class="rrp-stage-number<?= $applications > 0 ? ' active' : ''; ?>" title="Total applications received for active job openings"><?= $applications; ?></span></td>
                    <td><span class="rrp-stage-number<?= rrp_n($row['screening'] ?? 0) > 0 ? ' active' : ''; ?>" title="Screening includes screening and assessment stages"><?= rrp_n($row['screening'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number shortlist<?= rrp_n($row['shortlisted'] ?? 0) > 0 ? ' active' : ''; ?>"><?= rrp_n($row['shortlisted'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number interview<?= rrp_n($row['interview'] ?? 0) > 0 ? ' active' : ''; ?>" title="Interview includes scheduled, completed and final-review stages"><?= rrp_n($row['interview'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number selected<?= rrp_n($row['selected'] ?? 0) > 0 ? ' active' : ''; ?>"><?= rrp_n($row['selected'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number offer<?= rrp_n($row['offer'] ?? 0) > 0 ? ' active' : ''; ?>"><?= rrp_n($row['offer'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number joining<?= rrp_n($row['joining'] ?? 0) > 0 ? ' active' : ''; ?>"><?= rrp_n($row['joining'] ?? 0); ?></span></td>
                    <td><span class="rrp-stage-number hired<?= rrp_n($row['hired'] ?? 0) > 0 ? ' active' : ''; ?>"><?= rrp_n($row['hired'] ?? 0); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="rrp-empty" data-rrp-empty<?= !empty($rows) ? ' hidden' : ''; ?>>
            <span><i data-lucide="briefcase-business"></i></span>
            <strong>No hiring roles to show</strong>
            Roles will appear here when a designation has available approved capacity or an active job opening.
        </div>
    </div>
    <footer class="rrp-foot">
        <span data-rrp-count><?= count($rows); ?> role<?= count($rows) === 1 ? '' : 's'; ?> shown</span>
        <span><strong>Applied</strong> is total applications received. Other columns show candidates currently in that stage.</span>
    </footer>
</section>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-rrp-root]');if(!root||root.dataset.ready==='1')return;root.dataset.ready='1';
var search=root.querySelector('[data-rrp-search]'),dept=root.querySelector('[data-rrp-department]'),state=root.querySelector('[data-rrp-state]');
var rows=Array.prototype.slice.call(root.querySelectorAll('[data-rrp-row]')),empty=root.querySelector('[data-rrp-empty]'),count=root.querySelector('[data-rrp-count]');
function apply(){var q=String(search&&search.value||'').trim().toLowerCase(),d=String(dept&&dept.value||''),s=String(state&&state.value||'');var shown=0;rows.forEach(function(row){var ok=(!q||String(row.dataset.search||'').indexOf(q)>=0)&&(!d||row.dataset.department===d)&&(!s||row.dataset.state===s);row.hidden=!ok;if(ok)shown++;});if(empty)empty.hidden=shown>0;if(count)count.textContent=shown+' role'+(shown===1?'':'s')+' shown';}
if(search)search.addEventListener('input',apply);if(dept)dept.addEventListener('change',apply);if(state)state.addEventListener('change',apply);
if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();
})();
</script>
</section>

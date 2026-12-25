<?php
$types = ['Task', 'Sub-task', 'Story', 'Bug', 'Feature', 'Issue', 'Change Request', 'Risk Action', 'Meeting Action', 'Checklist Item'];
$statuses = ['To Do', 'In Progress', 'Review', 'Blocked', 'At Risk', 'Open', 'Done'];
$priorities = ['Critical', 'High', 'Normal', 'Low'];
?>
<section class="pm-ui-page pm-work-items-page pm-work-redesign-page" data-pm-page-root="work-items" data-pm-dynamic-page="work-items">
    <header class="pm-work-command-head">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Work</span><i data-lucide="chevron-right"></i><strong>All Work</strong>
        </nav>
        <div class="pm-work-command-row">
            <div>
                <h1 class="pm-ui-title">All Work</h1>
                <p class="pm-ui-subtitle">Track and manage every Work Item you can access across projects.</p>
            </div>
            <div class="pm-actions">
                <button class="pm-btn" type="button" data-pm-action="open-template-preview"><i data-lucide="settings-2"></i> Type rules</button>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> New Work Item</button>
            </div>
        </div>
        <nav class="pm-work-local-tabs" aria-label="Work views">
            <button type="button" data-pm-page="my-project-work"><i data-lucide="circle-check-big"></i> My Work</button>
            <button type="button" class="pm-is-active" data-pm-page="work-items" aria-current="page"><i data-lucide="list-filter"></i> All Work</button>
            <button type="button" data-pm-page="board"><i data-lucide="columns-3"></i> Board</button>
        </nav>
    </header>

    <div class="pm-work-kpi-strip" aria-label="Work summary">
        <div class="pm-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-blue"><i data-lucide="boxes"></i></span><div><small>Total items</small><strong data-pm-work-total>0</strong><span>Across accessible projects</span></div></div>
        <div class="pm-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-blue"><i data-lucide="activity"></i></span><div><small>In progress</small><strong data-pm-work-progress-count>0</strong><span>Active execution</span></div></div>
        <div class="pm-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-orange"><i data-lucide="scan-eye"></i></span><div><small>In review</small><strong data-pm-work-review-count>0</strong><span>Review or verification</span></div></div>
        <div class="pm-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-red"><i data-lucide="octagon-alert"></i></span><div><small>Blocked</small><strong data-pm-work-blocked-count>0</strong><span>Needs intervention</span></div></div>
        <div class="pm-work-kpi-cell"><span class="pm-work-kpi-icon pm-tone-green"><i data-lucide="circle-check-big"></i></span><div><small>Done</small><strong data-pm-work-done-count>0</strong><span>Terminal workflow state</span></div></div>
    </div>

    <div class="pm-work-all-layout">
        <main class="pm-work-all-main">
            <div class="pm-work-filter-surface pm-page-filter-toolbar">
                <div class="pm-field pm-work-search-field"><label>Search</label><div class="pm-input-with-icon"><i data-lucide="search"></i><input type="search" placeholder="Search work items..." data-pm-local-filter="work-text"></div></div>
                <div class="pm-field"><label>Project</label><select data-pm-local-filter="work-project"><option value="">All projects</option></select></div>
                <div class="pm-field"><label>Assignee</label><select data-pm-local-filter="work-owner"><option value="">All assignees</option></select></div>
                <div class="pm-field"><label>Status</label><select data-pm-local-filter="work-status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option><?= esc($status) ?></option><?php endforeach; ?></select></div>
                <div class="pm-field"><label>Priority</label><select data-pm-local-filter="work-priority"><option value="">All priorities</option><?php foreach ($priorities as $priority): ?><option><?= esc($priority) ?></option><?php endforeach; ?></select></div>
                <div class="pm-field"><label>Type</label><select data-pm-local-filter="work-type"><option value="">All types</option><?php foreach ($types as $type): ?><option><?= esc($type) ?></option><?php endforeach; ?></select></div>
                <div class="pm-ui-filter-actions"><button class="pm-btn" type="button" data-pm-filter-reset="work-items"><i data-lucide="rotate-ccw"></i> Reset</button></div>
            </div>

            <section class="pm-work-table-panel">
                <div class="pm-work-table-wrap">
                    <table class="pm-work-table">
                        <thead><tr><th class="pm-work-check-col"><input type="checkbox" aria-label="Select all work items"></th><th>Work item</th><th>Project</th><th>Assignee</th><th>Status</th><th>Due date</th><th>Priority</th><th>Labels</th><th aria-label="Actions"></th></tr></thead>
                        <tbody data-pm-work-table aria-live="polite"></tbody>
                    </table>
                </div>
                <div class="pm-ui-empty" data-pm-work-empty>
                    <i data-lucide="list-plus"></i><strong>No work items yet</strong><span>Create Work Items inside an accessible project to start execution.</span>
                    <button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> Create Work Item</button>
                </div>
                <div class="pm-ui-empty" data-pm-work-no-results hidden>No Work Items match the current filters.</div>
                <footer class="pm-work-table-footer"><span><strong data-pm-visible-work-count>0</strong> visible Work Items</span><button type="button" class="pm-link-btn" data-pm-page="board">Open execution board <i data-lucide="arrow-right"></i></button></footer>
            </section>
        </main>

        <aside class="pm-work-all-side">
            <section class="pm-work-side-card" data-pm-saved-views="work-items">
                <div class="pm-work-side-head"><div><i data-lucide="bookmark"></i><strong>Saved views</strong></div></div>
                <p>Keep frequently used Work filters ready for one-click access.</p>
                <div class="pm-field"><label>Saved view</label><select class="pm-saved-view-select" data-pm-saved-view-select aria-label="Saved work item views"><option value="">Select a saved view</option></select></div>
                <div class="pm-work-side-actions">
                    <button class="pm-btn pm-btn-primary" type="button" data-pm-saved-view-save><i data-lucide="bookmark-plus"></i> Save view</button>
                    <button class="pm-btn" type="button" data-pm-saved-view-update disabled>Update</button>
                    <button class="pm-btn pm-btn-ghost" type="button" data-pm-saved-view-delete disabled>Delete</button>
                </div>
            </section>
            <section class="pm-work-side-card">
                <div class="pm-work-side-head"><div><i data-lucide="workflow"></i><strong>Execution rules</strong></div></div>
                <div class="pm-work-rule-row"><span class="pm-ui-dot red"></span><div><strong>Blocked work</strong><small>Movement requires a blocker/rework reason.</small></div></div>
                <div class="pm-work-rule-row"><span class="pm-ui-dot green"></span><div><strong>Completion</strong><small>Final-state movement follows the project workflow and completion controls.</small></div></div>
                <div class="pm-work-rule-row"><span class="pm-ui-dot cyan"></span><div><strong>Project ownership</strong><small>Types, statuses and permissions remain project-configured.</small></div></div>
            </section>
        </aside>
    </div>
</section>

<style>
.pm-work-items-page{display:grid;gap:16px}.pm-work-command-head{display:grid;gap:10px}.pm-work-command-row{display:flex;align-items:flex-end;justify-content:space-between;gap:20px}.pm-work-command-row .pm-ui-title{margin:0}.pm-work-local-tabs{display:inline-grid;grid-template-columns:repeat(3,minmax(130px,1fr));align-self:start;width:min(440px,100%);border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);overflow:hidden}.pm-work-local-tabs button{min-height:40px;padding:0 14px;border:0;border-right:1px solid var(--pm-border-soft);background:transparent;color:var(--pm-text-muted);font:inherit;font-size:13px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}.pm-work-local-tabs button:last-child{border-right:0}.pm-work-local-tabs button.pm-is-active{background:var(--pm-primary-soft);color:var(--pm-primary);box-shadow:inset 0 -2px 0 var(--pm-primary)}.pm-work-local-tabs svg{width:15px;height:15px}.pm-work-kpi-strip{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden}.pm-work-kpi-cell{min-width:0;padding:13px 14px;display:grid;grid-template-columns:30px minmax(0,1fr);gap:10px;align-items:start;border-right:1px solid var(--pm-border-soft)}.pm-work-kpi-cell:last-child{border-right:0}.pm-work-kpi-cell small{display:block;color:var(--pm-text-muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.pm-work-kpi-cell strong{display:block;margin-top:5px;color:var(--pm-text);font-size:24px;line-height:1;font-weight:700}.pm-work-kpi-cell div>span{display:block;margin-top:5px;color:var(--pm-text-soft);font-size:11px}.pm-work-kpi-icon{width:28px;height:28px;border-radius:6px;display:grid;place-items:center;background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-work-kpi-icon svg{width:15px;height:15px}.pm-work-kpi-icon.pm-tone-orange{background:var(--pm-warning-soft);color:var(--pm-warning)}.pm-work-kpi-icon.pm-tone-red{background:var(--pm-danger-soft);color:var(--pm-danger)}.pm-work-kpi-icon.pm-tone-green{background:var(--pm-success-soft);color:var(--pm-success)}.pm-work-all-layout{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:14px;align-items:start}.pm-work-all-main{display:grid;gap:12px;min-width:0}.pm-work-filter-surface{display:grid;grid-template-columns:minmax(210px,1.3fr) repeat(5,minmax(120px,.72fr)) auto;gap:10px;align-items:end;padding:12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface)}.pm-work-filter-surface .pm-field{margin:0}.pm-input-with-icon{position:relative}.pm-input-with-icon>svg{position:absolute;left:11px;top:50%;width:15px;height:15px;transform:translateY(-50%);color:var(--pm-text-soft);pointer-events:none}.pm-input-with-icon input{padding-left:34px}.pm-work-table-panel,.pm-work-side-card{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);box-shadow:var(--pm-shadow-sm)}.pm-work-table-panel{overflow:hidden}.pm-work-table-wrap{overflow:auto}.pm-work-table{width:100%;min-width:980px;border-collapse:collapse}.pm-work-table th{padding:10px 12px;text-align:left;border-bottom:1px solid var(--pm-border);background:var(--pm-surface-soft);color:var(--pm-text-soft);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.045em;white-space:nowrap}.pm-work-table td{padding:10px 12px;border-bottom:1px solid var(--pm-border-soft);color:var(--pm-text);font-size:12px;vertical-align:middle}.pm-work-table tbody tr{cursor:pointer;transition:background .14s ease}.pm-work-table tbody tr:hover{background:var(--pm-surface-soft)}.pm-work-check-col{width:38px}.pm-work-table-item{display:grid;gap:2px;min-width:210px}.pm-work-table-item strong{font-size:12px;line-height:1.35}.pm-work-table-item small{color:var(--pm-text-muted);line-height:1.3}.pm-work-table-code{color:var(--pm-primary);font-size:11px;font-weight:700}.pm-work-table-person{display:flex;align-items:center;gap:7px;white-space:nowrap}.pm-work-table-avatar{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;background:var(--pm-primary-soft);color:var(--pm-primary);font-size:10px;font-weight:700}.pm-work-due-stack{display:grid;gap:2px;white-space:nowrap}.pm-work-due-stack small{font-size:10px}.pm-work-due-overdue{color:var(--pm-danger)}.pm-work-table-labels{display:flex;gap:4px;flex-wrap:wrap;max-width:150px}.pm-work-table-more{width:30px;height:30px;border:0;border-radius:6px;background:transparent;color:var(--pm-text-muted);display:grid;place-items:center;cursor:pointer}.pm-work-table-more:hover{background:var(--pm-primary-soft);color:var(--pm-primary)}.pm-work-table-footer{min-height:46px;padding:0 12px;display:flex;align-items:center;justify-content:space-between;gap:12px;color:var(--pm-text-muted);font-size:12px}.pm-work-all-side{display:grid;gap:12px}.pm-work-side-card{padding:14px}.pm-work-side-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}.pm-work-side-head>div{display:flex;align-items:center;gap:8px}.pm-work-side-head svg{width:16px;height:16px;color:var(--pm-primary)}.pm-work-side-card>p{margin:0 0 12px;color:var(--pm-text-muted);font-size:12px;line-height:1.45}.pm-work-side-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}.pm-work-side-actions .pm-btn-primary{grid-column:1/-1}.pm-work-rule-row{display:grid;grid-template-columns:10px minmax(0,1fr);gap:8px;padding:10px 0;border-top:1px solid var(--pm-border-soft)}.pm-work-rule-row:first-of-type{border-top:0}.pm-work-rule-row strong{font-size:12px}.pm-work-rule-row small{display:block;margin-top:2px;color:var(--pm-text-muted);font-size:11px;line-height:1.4}@media(max-width:1280px){.pm-work-all-layout{grid-template-columns:1fr}.pm-work-all-side{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}}@media(max-width:900px){.pm-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-kpi-cell{border-bottom:1px solid var(--pm-border-soft)}.pm-work-command-row{align-items:flex-start;flex-direction:column}.pm-work-all-side{grid-template-columns:1fr}}@media(max-width:680px){.pm-work-filter-surface{grid-template-columns:1fr}.pm-work-kpi-strip{grid-template-columns:1fr}.pm-work-kpi-cell{border-right:0}.pm-work-local-tabs{width:100%}.pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.pm-work-command-row .pm-btn{justify-content:center}}

/* Phase 1 responsive alignment correction */

.pm-work-items-page{min-width:0;max-width:100%;container-type:inline-size}.pm-work-items-page>*{min-width:0}.pm-work-all-layout,.pm-work-all-main,.pm-work-all-side,.pm-work-filter-surface,.pm-work-table-panel,.pm-work-table-wrap{min-width:0;max-width:100%}.pm-work-filter-surface>*{min-width:0}.pm-work-filter-surface input,.pm-work-filter-surface select{width:100%;min-width:0}.pm-work-table-wrap{overflow-x:auto;overscroll-behavior-inline:contain}.pm-work-table{table-layout:auto}
@container (max-width:1450px){.pm-work-all-layout{grid-template-columns:1fr}.pm-work-all-side{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-filter-surface{grid-template-columns:repeat(4,minmax(0,1fr))}.pm-work-filter-surface .pm-ui-filter-actions{grid-column:auto;justify-content:flex-end}.pm-work-table{min-width:900px}}
@container (max-width:1120px){.pm-work-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}.pm-work-kpi-strip{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-kpi-cell:nth-child(3){border-right:0}.pm-work-kpi-cell:nth-child(-n+3){border-bottom:1px solid var(--pm-border-soft)}}
@container (max-width:820px){.pm-work-all-side{grid-template-columns:1fr}.pm-work-filter-surface{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-kpi-cell:nth-child(3){border-right:1px solid var(--pm-border-soft)}.pm-work-kpi-cell:nth-child(odd){border-right:1px solid var(--pm-border-soft)}.pm-work-kpi-cell:nth-child(even){border-right:0}.pm-work-table{min-width:820px}}
@container (max-width:560px){.pm-work-filter-surface,.pm-work-kpi-strip{grid-template-columns:1fr}.pm-work-kpi-cell{border-right:0!important}.pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-local-tabs button{padding-inline:8px}.pm-work-command-row .pm-actions{width:100%;grid-template-columns:1fr 1fr}}

</style>

<style>
/* All Work adaptive density and proportional scaling. */
.pm-work-items-page{--pm-work-gap:clamp(10px,1cqi,16px);--pm-work-pad:clamp(10px,.9cqi,14px);--pm-work-control:clamp(34px,3.1cqi,40px);gap:var(--pm-work-gap)}
.pm-work-items-page .pm-work-command-head{gap:clamp(7px,.65cqi,10px)}
.pm-work-items-page .pm-ui-title{font-size:clamp(24px,2.15cqi,32px);line-height:1.08}
.pm-work-items-page .pm-ui-subtitle{font-size:clamp(11px,.9cqi,13px);line-height:1.35}
.pm-work-items-page .pm-work-command-row{gap:clamp(10px,1.2cqi,20px)}
.pm-work-items-page .pm-work-local-tabs{width:min(clamp(360px,33cqi,440px),100%)}
.pm-work-items-page .pm-work-local-tabs button{min-height:var(--pm-work-control);font-size:clamp(11px,.9cqi,13px);padding-inline:clamp(8px,.9cqi,14px)}
.pm-work-items-page .pm-work-kpi-cell{padding:clamp(10px,.9cqi,13px) clamp(10px,.95cqi,14px);grid-template-columns:clamp(26px,2.05cqi,30px) minmax(0,1fr);gap:clamp(7px,.65cqi,10px)}
.pm-work-items-page .pm-work-kpi-cell strong{font-size:clamp(20px,1.85cqi,24px)}
.pm-work-items-page .pm-work-kpi-cell small,.pm-work-items-page .pm-work-kpi-cell div>span{font-size:clamp(9px,.76cqi,11px)}
.pm-work-items-page .pm-work-all-layout{grid-template-columns:minmax(0,1fr) clamp(250px,20cqi,290px);gap:clamp(10px,.9cqi,14px)}
.pm-work-items-page .pm-work-all-main,.pm-work-items-page .pm-work-all-side{gap:clamp(9px,.78cqi,12px)}
.pm-work-items-page .pm-work-filter-surface{gap:clamp(7px,.68cqi,10px);padding:var(--pm-work-pad);grid-template-columns:minmax(180px,1.25fr) repeat(5,minmax(100px,.72fr)) auto}
.pm-work-items-page .pm-work-filter-surface input,.pm-work-items-page .pm-work-filter-surface select,.pm-work-items-page .pm-work-filter-surface .pm-btn{min-height:var(--pm-work-control);font-size:clamp(11px,.88cqi,13px)}
.pm-work-items-page .pm-work-table{min-width:clamp(780px,72cqi,980px)}
.pm-work-items-page .pm-work-table th{padding:clamp(8px,.7cqi,10px) clamp(9px,.85cqi,12px);font-size:clamp(9px,.68cqi,10px)}
.pm-work-items-page .pm-work-table td{padding:clamp(8px,.7cqi,10px) clamp(9px,.85cqi,12px);font-size:clamp(11px,.84cqi,12px)}
.pm-work-items-page .pm-work-table-item{min-width:clamp(180px,16cqi,210px)}
.pm-work-items-page .pm-work-table-item strong{font-size:clamp(11px,.84cqi,12px)}
.pm-work-items-page .pm-work-side-card{padding:clamp(11px,.95cqi,14px)}
@container (max-width:1500px){.pm-work-items-page .pm-work-all-layout{grid-template-columns:1fr}.pm-work-items-page .pm-work-all-side{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(4,minmax(0,1fr))}.pm-work-items-page .pm-work-filter-surface .pm-ui-filter-actions{grid-column:auto;justify-content:flex-end}}
@container (max-width:1180px){.pm-work-items-page .pm-work-kpi-strip{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-items-page .pm-work-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}.pm-work-items-page .pm-work-table{min-width:860px}}
@container (max-width:860px){.pm-work-items-page .pm-work-all-side{grid-template-columns:1fr}.pm-work-items-page .pm-work-kpi-strip,.pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-items-page .pm-work-command-row{align-items:flex-start;flex-direction:column}.pm-work-items-page .pm-work-table{min-width:780px}}
@container (max-width:560px){.pm-work-items-page .pm-work-kpi-strip,.pm-work-items-page .pm-work-filter-surface{grid-template-columns:1fr}.pm-work-items-page .pm-work-local-tabs{width:100%;grid-template-columns:repeat(3,minmax(0,1fr))}.pm-work-items-page .pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr}.pm-work-items-page .pm-work-table{min-width:720px}}
</style>
<style>
/* Selected Work design lock — All Work */
.pm-work-items-page{width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;container-type:inline-size}
.pm-work-items-page .pm-work-command-head{display:grid;gap:12px}
.pm-work-items-page .pm-work-command-row{align-items:center}
.pm-work-items-page .pm-ui-title{font-size:30px;line-height:1.08;letter-spacing:-.02em}
.pm-work-items-page .pm-ui-subtitle{margin-top:4px;font-size:13px}
.pm-work-items-page .pm-actions .pm-btn{min-height:40px;padding-inline:15px}
.pm-work-items-page .pm-work-local-tabs{width:430px;min-height:40px}
.pm-work-items-page .pm-work-local-tabs button{min-height:40px;font-size:13px}
.pm-work-items-page .pm-work-kpi-strip{min-height:104px}
.pm-work-items-page .pm-work-kpi-cell{padding:15px 16px;grid-template-columns:30px minmax(0,1fr)}
.pm-work-items-page .pm-work-kpi-cell strong{font-size:27px;margin-top:8px}
.pm-work-items-page .pm-work-kpi-cell small{font-size:10px}
.pm-work-items-page .pm-work-kpi-cell div>span{font-size:11px}
.pm-work-items-page .pm-work-all-layout{grid-template-columns:minmax(0,1fr) 282px;gap:16px;align-items:start}
.pm-work-items-page .pm-work-all-main{min-width:0;display:grid;gap:14px}
.pm-work-items-page .pm-work-all-side{display:grid;grid-template-columns:1fr;gap:12px;align-content:start}
.pm-work-items-page .pm-work-filter-surface{grid-template-columns:minmax(170px,1.3fr) repeat(5,minmax(100px,.78fr)) auto;gap:8px;padding:11px 12px}
.pm-work-items-page .pm-work-filter-surface label{font-size:9px}
.pm-work-items-page .pm-work-filter-surface input,.pm-work-items-page .pm-work-filter-surface select,.pm-work-items-page .pm-work-filter-surface .pm-btn{min-height:36px;font-size:11px}
.pm-work-items-page .pm-work-table-panel{box-shadow:none}
.pm-work-items-page .pm-work-table-wrap{overflow:auto;overscroll-behavior-inline:contain}
.pm-work-items-page .pm-work-table{min-width:900px}
.pm-work-items-page .pm-work-table th{padding:9px 10px;font-size:9px}
.pm-work-items-page .pm-work-table td{padding:9px 10px;font-size:11px}
.pm-work-items-page .pm-work-table-item{min-width:220px}
.pm-work-items-page .pm-work-table-item strong{font-size:11px}
.pm-work-items-page .pm-work-table-item small{font-size:9px}
.pm-work-items-page .pm-work-side-card{padding:14px;box-shadow:none}
.pm-work-items-page .pm-work-side-head strong{font-size:14px}
.pm-work-items-page .pm-work-side-card p,.pm-work-items-page .pm-work-rule-row small{font-size:10px}
@container (max-width:1180px){
  .pm-work-items-page .pm-work-all-layout{grid-template-columns:1fr}
  .pm-work-items-page .pm-work-all-side{grid-template-columns:repeat(2,minmax(0,1fr))}
  .pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(4,minmax(0,1fr))}
}
@container (max-width:900px){
  .pm-work-items-page .pm-work-command-row{align-items:flex-start;flex-direction:column}
  .pm-work-items-page .pm-work-kpi-strip{grid-template-columns:repeat(3,minmax(0,1fr))}
  .pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(3,minmax(0,1fr))}
  .pm-work-items-page .pm-work-filter-surface .pm-ui-filter-actions{grid-column:1/-1;justify-content:flex-start}
}
@container (max-width:680px){
  .pm-work-items-page .pm-ui-title{font-size:26px}
  .pm-work-items-page .pm-work-local-tabs{width:100%}
  .pm-work-items-page .pm-work-all-side{grid-template-columns:1fr}
  .pm-work-items-page .pm-work-kpi-strip,.pm-work-items-page .pm-work-filter-surface{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container (max-width:460px){
  .pm-work-items-page .pm-work-kpi-strip,.pm-work-items-page .pm-work-filter-surface{grid-template-columns:1fr}
  .pm-work-items-page .pm-work-command-row .pm-actions{width:100%;display:grid;grid-template-columns:1fr}
}
</style>

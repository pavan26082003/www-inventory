<?php
/**
 * Employee Relations — simplified single-owner workflow.
 * PHP 7.4 compatible. Page-specific CSS/JS intentionally co-located.
 */
if (!function_exists('hrms_er_e')) {
    function hrms_er_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$endpoints = (isset($endpoints) && is_array($endpoints)) ? $endpoints : array();
$erEp = function ($key, $fallbackPath) use ($endpoints) {
    if (isset($endpoints[$key]) && trim((string) $endpoints[$key]) !== '') {
        return (string) $endpoints[$key];
    }
    return site_url($fallbackPath);
};
$activePage = isset($active_page) ? (string) $active_page : 'hr-cases-overview';
?>
<section class="er-simple"
    data-initial-route="<?= hrms_er_e($activePage) ?>"
    data-ep-cases="<?= hrms_er_e($erEp('cases', 'hrms/admin/hr-cases/cases')) ?>"
    data-ep-people="<?= hrms_er_e($erEp('people', 'hrms/admin/hr-cases/people')) ?>"
    data-ep-case="<?= hrms_er_e($erEp('case', 'hrms/admin/hr-cases/cases')) ?>"
    data-ep-dashboard="<?= hrms_er_e($erEp('dashboard', 'hrms/admin/hr-cases/dashboard')) ?>"
    data-ep-types="<?= hrms_er_e($erEp('types', 'hrms/admin/hr-cases/types')) ?>"
    data-ep-capabilities="<?= hrms_er_e($erEp('capabilities', 'hrms/admin/hr-cases/capabilities')) ?>"
    data-ep-audit="<?= hrms_er_e($erEp('audit', 'hrms/admin/hr-cases/audit')) ?>"
    data-ep-create="<?= hrms_er_e($erEp('create', 'hrms/admin/hr-cases/cases/create')) ?>"
    data-ep-start-review="<?= hrms_er_e($erEp('start_review', 'hrms/admin/hr-cases/cases/start-review')) ?>"
    data-ep-participant-add="<?= hrms_er_e($erEp('participant_add', 'hrms/admin/hr-cases/cases/participants/add')) ?>"
    data-ep-transition="<?= hrms_er_e($erEp('transition', 'hrms/admin/hr-cases/cases/transition')) ?>"
    data-ep-evidence="<?= hrms_er_e($erEp('evidence', 'hrms/admin/hr-cases/cases/evidence/add')) ?>"
    data-ep-evidence-file="<?= hrms_er_e($erEp('evidence_file', 'hrms/admin/hr-cases/cases/evidence')) ?>"
    data-ep-statement-request="<?= hrms_er_e($erEp('statement_request', 'hrms/admin/hr-cases/cases/statements/request')) ?>"
    data-ep-statement-record="<?= hrms_er_e($erEp('statement_record', 'hrms/admin/hr-cases/cases/statements/record')) ?>"
    data-ep-statement-detail="<?= hrms_er_e($erEp('statement_detail', 'hrms/admin/hr-cases/cases/statements/detail')) ?>"
    data-ep-statement-submit="<?= hrms_er_e($erEp('statement_submit', 'hrms/admin/hr-cases/cases/statements/submit')) ?>"
    data-ep-findings="<?= hrms_er_e($erEp('findings', 'hrms/admin/hr-cases/cases/findings/record')) ?>"
    data-ep-decisions="<?= hrms_er_e($erEp('decisions', 'hrms/admin/hr-cases/cases/decisions/save')) ?>"
    data-ep-decision-finalize="<?= hrms_er_e($erEp('decision_finalize', 'hrms/admin/hr-cases/cases/decisions/finalize')) ?>"
    data-ep-actions="<?= hrms_er_e($erEp('actions', 'hrms/admin/hr-cases/cases/actions/add')) ?>"
    data-ep-action-update="<?= hrms_er_e($erEp('action_update', 'hrms/admin/hr-cases/cases/actions/update')) ?>"
    data-ep-warning-issue="<?= hrms_er_e($erEp('warning_issue', 'hrms/admin/hr-cases/cases/actions/warning/issue')) ?>"
    data-ep-warning-receipt="<?= hrms_er_e($erEp('warning_receipt', 'hrms/admin/hr-cases/cases/actions/warning/receipt')) ?>"
    data-ep-warning-ack="<?= hrms_er_e($erEp('warning_acknowledge', 'hrms/admin/hr-cases/cases/actions/warning/acknowledge')) ?>"
    data-ep-contact="<?= hrms_er_e($erEp('contact', 'hrms/admin/hr-cases/cases/contact-attempts/add')) ?>"
    data-ep-refer-pip="<?= hrms_er_e($erEp('refer_pip', 'hrms/admin/hr-cases/cases/refer/pip')) ?>"
    data-ep-refer-exit="<?= hrms_er_e($erEp('refer_exit', 'hrms/admin/hr-cases/cases/refer/exit')) ?>">

<style>
.er-simple{
    --er-surface:var(--ems-surface);
    --er-surface-soft:var(--ems-surface-soft);
    --er-control:var(--ems-control-bg);
    --er-control-hover:var(--ems-control-hover-bg);
    --er-text:var(--ems-text);
    --er-text-deep:var(--ems-text-deep);
    --er-muted:var(--ems-muted);
    --er-border:var(--ems-border-card);
    --er-border-light:var(--ems-border-light);
    --er-border-control:var(--ems-border-control);
    --er-border-hover:var(--ems-border-control-hover);
    --er-border-focus:var(--ems-border-focus);
    --er-primary:var(--ems-primary);
    --er-primary-soft:var(--ems-primary-soft);
    --er-on-primary:var(--ems-on-primary,var(--ems-surface));
    --er-success:var(--ems-green);
    --er-success-soft:var(--ems-green-soft);
    --er-warning:var(--ems-orange);
    --er-warning-soft:var(--ems-orange-soft);
    --er-danger:var(--ems-red);
    --er-danger-soft:var(--ems-red-soft);
    --er-info:var(--ems-blue);
    --er-info-soft:var(--ems-blue-soft);
    --er-focus:var(--ems-shadow-focus);
    --er-backdrop:var(--ems-backdrop,var(--ems-backdrop-bg));
    display:grid;gap:1rem;min-width:0;width:100%;color:var(--er-text);overflow-x:clip;
    font-family:"Outfit",var(--ems-font,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif);
}
.er-simple,.er-simple *{box-sizing:border-box}
.er-simple [hidden]{display:none!important}
.er-simple button,.er-simple input,.er-simple select,.er-simple textarea{font:inherit}
.er-simple :focus-visible{outline:none;box-shadow:var(--er-focus)}

/* Stacked hero — Payroll Overview payov-hero */
.er-head{
    display:grid;grid-template-columns:1fr;align-items:start;gap:1rem;min-width:0;
    padding:1.125rem 1.25rem;border:1px solid var(--er-border);border-radius:8px;
    background:var(--er-surface);box-shadow:none;
}
.er-simple.er-case-open>.er-head{display:none}
.er-head-top{min-width:0}
.er-head-copy{display:flex;align-items:flex-start;gap:.875rem;min-width:0}
.er-head-copy>div{min-width:0}
.er-head-icon{
    width:2.25rem;height:2.25rem;flex:0 0 2.25rem;display:grid;place-items:center;
    border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface-soft);color:var(--er-info);
}
.er-head-icon svg{width:.95rem;height:.95rem}
.er-eyebrow{
    display:block;margin:0 0 .15rem;color:var(--er-muted);font-size:.6875rem;font-weight:600;
    letter-spacing:.04em;text-transform:uppercase;
}
.er-title{
    margin:0;color:var(--er-text-deep);font-size:1.5rem;line-height:1.15;font-weight:600;letter-spacing:-.02em;
}
.er-subtitle{
    max-width:52rem;margin:.35rem 0 0;color:var(--er-muted);font-size:.8125rem;font-weight:500;line-height:1.45;
}
.er-head-actions,.er-inline-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.er-head-actions{width:100%;justify-content:flex-start}

/* Buttons */
.er-btn{
    min-height:2.5rem;padding:0 .85rem;border:1px solid var(--er-border-control);border-radius:6px;
    background:var(--er-control);color:var(--er-text-deep);display:inline-flex;align-items:center;justify-content:center;
    gap:.42rem;font-size:.8125rem;font-weight:600;cursor:pointer;white-space:nowrap;box-shadow:none;
}
.er-btn:hover{background:var(--er-control-hover)}
.er-btn.primary{background:var(--er-primary);color:var(--er-on-primary);border-color:var(--er-primary)}
.er-btn.primary:hover{filter:brightness(.96)}
.er-btn.danger{background:var(--er-danger-soft);color:var(--er-danger);border-color:var(--er-danger)}
.er-btn.subtle{background:var(--er-control)}
.er-btn:disabled{opacity:.45;cursor:not-allowed}
.er-btn svg{width:.95rem;height:.95rem}
.er-icon-btn{
    width:2.35rem;height:2.35rem;border:1px solid var(--er-border-control);border-radius:6px;
    background:var(--er-control);color:var(--er-text-deep);display:grid;place-items:center;cursor:pointer;
}
.er-icon-btn:hover{background:var(--er-control-hover)}
.er-icon-btn svg{width:.95rem;height:.95rem}
.er-mini{
    min-height:2rem;padding:0 .55rem;border:1px solid var(--er-border-control);border-radius:6px;
    background:var(--er-control);color:var(--er-text-deep);font-size:.62rem;font-weight:600;cursor:pointer;
    display:inline-flex;align-items:center;gap:.3rem;
}
.er-mini:hover{background:var(--er-control-hover)}
.er-mini.primary{background:var(--er-primary);color:var(--er-on-primary);border-color:var(--er-primary)}
.er-mini.danger{background:var(--er-danger-soft);color:var(--er-danger);border-color:transparent}

/* Panels / cards — radius 8, 1px border, no heavy shadow */
.er-panel{
    min-width:0;background:var(--er-surface);border:1px solid var(--er-border);border-radius:8px;
    box-shadow:none;overflow:hidden;
}
.er-panel-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem;
    min-height:3.35rem;padding:.72rem .85rem;border-bottom:1px solid var(--er-border-light);flex-wrap:wrap;
}
.er-panel-head h2,.er-panel-head h3{margin:0;color:var(--er-text-deep);font-size:.8125rem;font-weight:600}
.er-panel-head p{margin:.06rem 0 0;color:var(--er-muted);font-size:.6875rem;line-height:1.35}
.er-panel-body{padding:.85rem;min-width:0}

/* KPIs — pp-kpi */
.er-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.75rem}
.er-kpi{
    position:relative;min-height:5.8rem;padding:.875rem 1rem;border:1px solid var(--er-border);
    border-radius:8px;background:var(--er-surface);min-width:0;box-shadow:none;
}
.er-kpi>div:first-child{min-width:0;display:grid;gap:.12rem;padding-right:2.5rem}
.er-kpi-label{
    color:var(--er-muted);font-size:.6875rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em;
}
.er-kpi-value{color:var(--er-text-deep);font-size:1.375rem;font-weight:600;line-height:1.12}
.er-kpi-note{color:var(--er-muted);font-size:.75rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-kpi-icon{
    position:absolute;top:.875rem;right:.875rem;width:2.125rem;height:2.125rem;display:grid;place-items:center;
    border-radius:8px;background:var(--er-info-soft);color:var(--er-info);
}
.er-kpi-icon svg{width:.95rem;height:.95rem}
.er-kpi-icon.blue{background:var(--er-info-soft);color:var(--er-info)}
.er-kpi-icon.green{background:var(--er-success-soft);color:var(--er-success)}
.er-kpi-icon.orange{background:var(--er-warning-soft);color:var(--er-warning)}
.er-kpi-icon.red{background:var(--er-danger-soft);color:var(--er-danger)}
.er-kpi.danger .er-kpi-icon{background:var(--er-danger-soft);color:var(--er-danger)}
.er-kpi.warn .er-kpi-icon{background:var(--er-warning-soft);color:var(--er-warning)}
.er-kpi.success .er-kpi-icon{background:var(--er-success-soft);color:var(--er-success)}
.er-kpi.info .er-kpi-icon{background:var(--er-info-soft);color:var(--er-info)}

.er-grid-2{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(280px,.65fr);gap:1rem;min-width:0}
.er-stack{display:grid;gap:.65rem;min-width:0}

/* Lists */
.er-list{display:grid;min-width:0}
.er-list-row{
    display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.65rem;padding:.7rem .85rem;
    border-bottom:1px solid var(--er-border-light);cursor:pointer;background:var(--er-surface);min-width:0;
}
.er-list-row:last-child{border-bottom:0}
.er-list-row:hover{background:var(--er-control-hover)}
.er-list-row.selected{background:var(--er-primary-soft);box-shadow:inset 3px 0 0 var(--er-primary)}
.er-list-row h4{margin:0;color:var(--er-text-deep);font-size:.75rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-list-row p{margin:.25rem 0 0;color:var(--er-muted);font-size:.65rem;line-height:1.35;display:flex;gap:.35rem;flex-wrap:wrap}
.er-list-right{text-align:right;min-width:6.5rem}
.er-list-right small{display:block;margin-top:.3rem;color:var(--er-muted);font-size:.6rem}

/* Chips — semantic only */
.er-chip{
    display:inline-flex;align-items:center;gap:.28rem;min-height:1.55rem;padding:0 .45rem;
    border:1px solid var(--er-border-light);border-radius:5px;background:var(--er-surface-soft);
    color:var(--er-muted);font-size:.63rem;font-weight:600;line-height:1;white-space:nowrap;
}
.er-chip.success{background:var(--er-success-soft);color:var(--er-success);border-color:transparent}
.er-chip.warn{background:var(--er-warning-soft);color:var(--er-warning);border-color:transparent}
.er-chip.danger{background:var(--er-danger-soft);color:var(--er-danger);border-color:transparent}
.er-chip.info{background:var(--er-info-soft);color:var(--er-info);border-color:transparent}
.er-chip.muted{background:var(--er-surface-soft);color:var(--er-muted);border-color:var(--er-border-light)}
.er-chip.primary{background:var(--er-primary-soft);color:var(--er-primary);border-color:transparent}

.er-empty{padding:1.5rem 1rem;text-align:center;color:var(--er-muted);font-size:.75rem}
.er-empty svg{display:block;width:1.4rem;height:1.4rem;margin:0 auto .5rem}
.er-empty strong{display:block;color:var(--er-text-deep);font-size:.8125rem;margin-bottom:.2rem}

/* Workbench */
.er-workbench{display:grid;grid-template-columns:minmax(320px,390px) minmax(0,1fr);gap:1rem;min-width:0}
.er-workbench-pane{
    min-width:0;max-height:min(690px,calc(100vh - 248px));overflow:auto;overflow-x:hidden;
    scrollbar-width:thin;scrollbar-color:var(--er-border-hover) transparent;
}
.er-preview{padding:.85rem;display:grid;gap:.75rem}
.er-preview-hero{display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start;flex-wrap:wrap}
.er-preview-hero h2{margin:0;color:var(--er-text-deep);font-size:1.05rem;font-weight:600;letter-spacing:-.02em}
.er-preview-hero p{margin:.25rem 0 0;color:var(--er-muted);font-size:.7rem}
.er-meta-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
.er-meta{padding:.55rem .65rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface-soft);min-width:0}
.er-meta span{display:block;color:var(--er-muted);font-size:.58rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.er-meta strong{display:block;margin-top:.2rem;color:var(--er-text-deep);font-size:.7rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-next{
    padding:.825rem 1rem;border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);
}
.er-next span{display:block;color:var(--er-primary);font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.er-next strong{display:block;margin-top:.2rem;color:var(--er-text-deep);font-size:.8125rem;font-weight:600;line-height:1.25}

/* Stage filter tabs + case tabs — pp-tab active fill */
.er-stage-tabs,.er-tabs{
    display:flex;align-items:center;gap:.35rem;min-height:3.35rem;padding:.42rem;
    overflow:auto;scrollbar-width:none;flex-wrap:wrap;
}
.er-stage-tabs::-webkit-scrollbar,.er-tabs::-webkit-scrollbar{display:none}
.er-tabs{border-bottom:1px solid var(--er-border-light);background:var(--er-surface);border-radius:8px 8px 0 0}
.er-stage-btn,.er-tab{
    min-height:2.25rem;padding:0 .8rem;border:1px solid transparent;border-radius:6px;
    background:transparent;color:var(--er-muted);font-size:.8125rem;font-weight:500;cursor:pointer;white-space:nowrap;
    display:inline-flex;align-items:center;gap:.45rem;
}
.er-stage-btn:hover,.er-tab:hover{background:var(--er-control-hover);color:var(--er-text-deep)}
.er-stage-btn.active,.er-tab.active{
    border-color:var(--er-primary);background:var(--er-primary);color:var(--er-on-primary);
}

.er-filterbar{display:grid;grid-template-columns:minmax(180px,1fr) 150px auto;gap:.55rem;align-items:end}
.er-input,.er-select,.er-textarea{
    width:100%;border:1px solid var(--er-border-control);border-radius:6px;background:var(--er-control);
    color:var(--er-text-deep);font-size:.75rem;font-weight:500;outline:none;
}
.er-input,.er-select{height:2.4rem;min-height:2.4rem;padding:0 .65rem}
.er-textarea{min-height:5.5rem;padding:.65rem;resize:vertical;line-height:1.45}
.er-input:focus,.er-select:focus,.er-textarea:focus{background:var(--er-surface);border-color:var(--er-border-focus);box-shadow:var(--er-focus)}
.er-form{display:grid;gap:.65rem}
.er-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.er-field{display:grid;gap:.3rem;min-width:0}
.er-field.full{grid-column:1/-1}
.er-label{color:var(--er-muted);font-size:.61rem;font-weight:500}
.er-help{color:var(--er-muted);font-size:.65rem;line-height:1.4}
.er-check{display:flex;gap:.5rem;align-items:flex-start;color:var(--er-muted);font-size:.7rem}
.er-check input{margin-top:.15rem}

/* Case workspace */
.er-case-head{display:grid;gap:.75rem}
.er-case-top{display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start;flex-wrap:wrap}
.er-back{
    padding:0;border:0;background:transparent;color:var(--er-muted);font-size:.7rem;font-weight:600;
    display:inline-flex;align-items:center;gap:.35rem;cursor:pointer;
}
.er-back:hover{color:var(--er-primary)}
.er-back svg{width:.8rem;height:.8rem}
.er-case-title{margin:.3rem 0 0;color:var(--er-text-deep);font-size:1.25rem;font-weight:600;letter-spacing:-.02em;line-height:1.2}
.er-case-sub{margin:.25rem 0 0;color:var(--er-muted);font-size:.7rem;display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}

/* Progress strip — pp-flow */
.er-flow{
    padding:.55rem;border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.45rem;
}
.er-flow-step{
    min-width:0;min-height:3.55rem;padding:.65rem .75rem;border:1px solid transparent;border-radius:6px;
    display:flex;align-items:center;gap:.6rem;color:var(--er-muted);background:transparent;
}
.er-flow-step .n{
    width:1.75rem;height:1.75rem;flex:0 0 1.75rem;border:1px solid var(--er-border-light);border-radius:5px;
    display:grid;place-items:center;background:var(--er-surface-soft);font-size:.6875rem;font-weight:600;color:inherit;
}
.er-flow-step strong{display:block;color:inherit;font-size:.75rem;font-weight:600;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-flow-step small{display:block;margin-top:.08rem;font-size:.65rem;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-flow-step.done{color:var(--er-success)}
.er-flow-step.active{border-color:var(--er-primary);background:var(--er-primary-soft);color:var(--er-primary)}
.er-flow-step.hold{border-color:var(--er-warning);background:var(--er-warning-soft);color:var(--er-warning)}

.er-case-body{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:1rem;align-items:start;min-width:0}
.er-side{position:sticky;top:.5rem;display:grid;gap:.65rem;min-width:0}
.er-side .er-panel{box-shadow:none}
.er-side-list{display:grid;gap:.5rem}
.er-side-row{
    display:flex;justify-content:space-between;gap:.65rem;padding-bottom:.45rem;
    border-bottom:1px solid var(--er-border-light);font-size:.7rem;
}
.er-side-row:last-child{border-bottom:0;padding-bottom:0}
.er-side-row span{color:var(--er-muted)}
.er-side-row strong{color:var(--er-text-deep);font-weight:600;text-align:right;max-width:60%}

.er-section{display:grid;gap:.65rem}
.er-section-title{display:flex;justify-content:space-between;align-items:flex-start;gap:.65rem}
.er-section-title h3{margin:0;color:var(--er-text-deep);font-size:.8125rem;font-weight:600}
.er-section-title p{margin:.2rem 0 0;color:var(--er-muted);font-size:.65rem;line-height:1.4}
.er-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}
.er-info{padding:.55rem .65rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface-soft);min-width:0}
.er-info span{display:block;color:var(--er-muted);font-size:.58rem;text-transform:uppercase;letter-spacing:.04em;font-weight:600}
.er-info strong,.er-info p{display:block;margin:.2rem 0 0;color:var(--er-text-deep);font-size:.7rem;line-height:1.4;font-weight:600}
.er-info p{font-weight:500;white-space:normal}
.er-info.full{grid-column:1/-1}

.er-material-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
.er-material{border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface);min-width:0;overflow:hidden}
.er-material-head{display:flex;justify-content:space-between;gap:.5rem;align-items:center;padding:.55rem .65rem;border-bottom:1px solid var(--er-border-light)}
.er-material-head strong{color:var(--er-text-deep);font-size:.7rem;font-weight:600}
.er-material-head span{color:var(--er-muted);font-size:.65rem}
.er-material-list{max-height:13rem;overflow:auto}
.er-material-row{padding:.5rem .65rem;border-bottom:1px solid var(--er-border-light);font-size:.7rem}
.er-material-row:last-child{border-bottom:0}
.er-material-row strong{display:block;color:var(--er-text-deep);font-weight:600}
.er-material-row span{display:block;margin-top:.15rem;color:var(--er-muted);line-height:1.35}
.er-material-row a{color:var(--er-primary);text-decoration:none}

.er-finding,.er-decision-card,.er-readiness{
    padding:.75rem .8rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface-soft);
}
.er-finding strong,.er-decision-card strong{color:var(--er-text-deep);font-size:.75rem;font-weight:600}
.er-finding p,.er-decision-card p{margin:.3rem 0 0;color:var(--er-muted);font-size:.7rem;line-height:1.45}

/* Readiness — compact checklist, semantic marks only */
.er-readiness-list{display:grid;gap:.4rem;margin-top:.55rem}
.er-ready-row{display:flex;gap:.5rem;align-items:flex-start;font-size:.7rem;color:var(--er-text-deep)}
.er-ready-mark,.er-ready-dot{
    width:1.15rem;height:1.15rem;border-radius:50%;display:grid;place-items:center;
    background:var(--er-control);color:var(--er-muted);flex:0 0 1.15rem;border:1px solid var(--er-border-light);
}
.er-ready-mark.ok,.er-ready-row.ok .er-ready-dot,.er-ready-row.ok .er-ready-mark{background:var(--er-success-soft);color:var(--er-success);border-color:transparent}
.er-ready-mark.bad,.er-ready-row.bad .er-ready-dot,.er-ready-row.bad .er-ready-mark{background:var(--er-danger-soft);color:var(--er-danger);border-color:transparent}
.er-ready-mark svg,.er-ready-dot svg{width:.65rem;height:.65rem}

.er-actions-list{display:grid;gap:.5rem}
.er-action-card{
    padding:.65rem .75rem;border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);
    display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.65rem;align-items:start;
}
.er-action-card h4{margin:0;color:var(--er-text-deep);font-size:.75rem;font-weight:600}
.er-action-card p{margin:.25rem 0 0;color:var(--er-muted);font-size:.65rem;line-height:1.4}
.er-action-controls{display:flex;gap:.35rem;flex-wrap:wrap;justify-content:flex-end}

.er-timeline{display:grid;gap:0}
.er-event{position:relative;padding:0 0 .85rem 1.5rem}
.er-event:before{content:"";position:absolute;left:.45rem;top:1.1rem;bottom:-.15rem;width:1px;background:var(--er-border-light)}
.er-event:last-child:before{display:none}
.er-event-dot{
    position:absolute;left:0;top:.15rem;width:.95rem;height:.95rem;border-radius:50%;
    border:3px solid var(--er-surface);background:var(--er-primary);box-shadow:0 0 0 1px var(--er-border);
}
.er-event strong{display:block;color:var(--er-text-deep);font-size:.7rem;font-weight:600}
.er-event p{margin:.15rem 0 0;color:var(--er-muted);font-size:.65rem;line-height:1.4}
.er-event small{display:block;margin-top:.2rem;color:var(--er-muted);font-size:.6rem}

.er-settings-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:1rem}
.er-type-row{padding:.55rem 0;border-bottom:1px solid var(--er-border-light);display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.5rem}
.er-type-row:last-child{border-bottom:0}
.er-type-row strong{display:block;color:var(--er-text-deep);font-size:.75rem}
.er-type-row span{display:block;margin-top:.15rem;color:var(--er-muted);font-size:.65rem}
.er-audit-list{max-height:35rem;overflow:auto}

/* Modals compact */
.er-modal-wrap{
    position:fixed;inset:0;z-index:1500;display:none;align-items:center;justify-content:center;
    padding:1rem;background:var(--er-backdrop);
}
.er-modal-wrap.show{display:flex}
.er-modal{
    width:min(40rem,100%);max-height:min(46rem,calc(100vh - 2rem));overflow:auto;
    background:var(--er-surface);border:1px solid var(--er-border);border-radius:8px;box-shadow:none;
}
.er-modal-head{
    display:flex;justify-content:space-between;gap:.65rem;align-items:center;
    padding:.7rem .85rem;border-bottom:1px solid var(--er-border-light);
    position:sticky;top:0;background:var(--er-surface);z-index:2;
}
.er-modal-head h3{margin:0;color:var(--er-text-deep);font-size:.875rem;font-weight:600}
.er-modal-body{padding:.85rem}
.er-modal-foot{
    display:flex;justify-content:flex-end;gap:.45rem;padding:.65rem .85rem;
    border-top:1px solid var(--er-border-light);position:sticky;bottom:0;background:var(--er-surface);
}
.er-modal-foot .er-btn.primary{visibility:visible;opacity:1}

.er-person{position:relative}
.er-person-results{
    position:absolute;left:0;right:0;top:calc(100% + .25rem);z-index:20;max-height:12rem;overflow:auto;
    border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);padding:.25rem;
}
.er-person-option{width:100%;padding:.45rem .5rem;border:0;border-radius:6px;background:transparent;color:var(--er-text);text-align:left;cursor:pointer}
.er-person-option:hover{background:var(--er-control-hover)}
.er-person-option strong{display:block;color:var(--er-text-deep);font-size:.7rem}
.er-person-option span{display:block;margin-top:.1rem;color:var(--er-muted);font-size:.6rem}

.er-toast{
    position:fixed;right:1.1rem;bottom:1.1rem;z-index:1700;display:none;max-width:min(26rem,calc(100vw - 2rem));
    padding:.7rem .8rem;border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);
    color:var(--er-text-deep);font-size:.7rem;font-weight:600;box-shadow:none;
}
.er-toast.show{display:block}
.er-toast.error{background:var(--er-danger-soft);color:var(--er-danger);border-color:transparent}
.er-toast.success{background:var(--er-success-soft);color:var(--er-success);border-color:transparent}

.er-loading{padding:2.5rem 1rem;text-align:center;color:var(--er-muted);font-size:.75rem}
.er-spinner{
    width:1.35rem;height:1.35rem;border:2px solid var(--er-border-light);border-top-color:var(--er-primary);
    border-radius:50%;margin:0 auto .5rem;animation:erSpin .7s linear infinite;
}
@keyframes erSpin{to{transform:rotate(360deg)}}

/* Review shell */
.er-review-shell{border:1px solid var(--er-border);border-radius:8px;background:var(--er-surface);overflow:hidden}
.er-review-head{
    display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;
    padding:.75rem .85rem;border-bottom:1px solid var(--er-border-light);
}
.er-review-head h2{margin:0;color:var(--er-text-deep);font-size:.9rem;font-weight:600}
.er-review-head p{margin:.25rem 0 0;color:var(--er-muted);font-size:.7rem;line-height:1.4}
.er-review-list{display:grid}
.er-review-row{
    display:grid;grid-template-columns:2.25rem minmax(0,1fr) auto;gap:.65rem;align-items:center;
    min-height:3.75rem;padding:.55rem .75rem;border-bottom:1px solid var(--er-border-light);background:var(--er-surface);
}
.er-review-row:last-child{border-bottom:0}
.er-review-row:hover{background:var(--er-control-hover)}
.er-review-icon{
    width:2rem;height:2rem;border-radius:8px;background:var(--er-info-soft);color:var(--er-info);
    display:grid;place-items:center;
}
.er-review-icon svg{width:.9rem;height:.9rem}
.er-review-main{min-width:0}
.er-review-main strong{display:block;color:var(--er-text-deep);font-size:.75rem;font-weight:600}
.er-review-main span{display:block;margin-top:.15rem;color:var(--er-muted);font-size:.65rem;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.er-review-actions{display:flex;align-items:center;justify-content:flex-end;gap:.35rem;flex-wrap:wrap}
.er-review-count{
    min-width:1.7rem;height:1.5rem;padding:0 .4rem;border:1px solid var(--er-border-light);border-radius:5px;
    background:var(--er-control);color:var(--er-muted);display:grid;place-items:center;font-size:.65rem;font-weight:600;
}
.er-review-open{
    width:1.9rem;height:1.9rem;border:1px solid transparent;border-radius:6px;background:transparent;
    color:var(--er-muted);display:grid;place-items:center;cursor:pointer;
}
.er-review-open:hover{background:var(--er-control);color:var(--er-text-deep);border-color:var(--er-border-control)}
.er-review-open svg{width:.85rem;height:.85rem}
.er-review-start{margin:.75rem}
.er-finding-row .er-review-icon{background:var(--er-primary-soft);color:var(--er-primary)}
.er-finding-row.ready .er-review-icon{background:var(--er-success-soft);color:var(--er-success)}

.er-decision-flow{display:grid;gap:.75rem}
.er-decision-banner{
    padding:.65rem .75rem;border:1px solid color-mix(in srgb,var(--er-success) 20%,var(--er-border));
    border-radius:8px;background:var(--er-success-soft);
}
.er-decision-banner span{display:block;color:var(--er-success);font-size:.6rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.er-decision-banner strong{display:block;margin-top:.2rem;color:var(--er-text-deep);font-size:.75rem}
.er-action-summary{
    display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.65rem;align-items:center;
    padding:.65rem .75rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface);
}
.er-action-summary strong{font-size:.75rem;color:var(--er-text-deep)}
.er-action-summary p{margin:.15rem 0 0;font-size:.65rem;color:var(--er-muted)}
.er-action-status{min-width:4.8rem;text-align:right}
.er-review-detail-list{display:grid;gap:.5rem}
.er-review-detail-item{padding:.55rem .65rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface-soft)}
.er-review-detail-item strong{display:block;color:var(--er-text-deep);font-size:.7rem}
.er-review-detail-item span,.er-review-detail-item p{display:block;margin:.15rem 0 0;color:var(--er-muted);font-size:.65rem;line-height:1.4}
.er-review-detail-item a{color:var(--er-primary);text-decoration:none}
.er-spaced-top{margin-top:.5rem}.er-section-gap{margin-top:.65rem}
.er-statement-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem;margin-top:.5rem}
.er-statement-meta span{display:block;color:var(--er-muted);font-size:.65rem;line-height:1.35}
.er-statement-meta strong{display:block;margin:0 0 .1rem;color:var(--er-text-deep);font-size:.58rem;text-transform:uppercase;letter-spacing:.04em}
.er-manual-person{padding:.55rem .65rem;border:1px solid var(--er-border-light);border-radius:8px;background:var(--er-surface-soft)}

/* Legacy aliases kept so older markup still lays out */
.er-progress{display:contents}
.er-step{display:contents}

@media(max-width:1180px){
    .er-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
    .er-case-body{grid-template-columns:1fr}
    .er-side{position:static;grid-template-columns:repeat(2,minmax(0,1fr))}
    .er-material-grid{grid-template-columns:1fr 1fr}
    .er-settings-grid{grid-template-columns:1fr}
}
@media(max-width:900px){
    .er-flow{grid-template-columns:1fr}
    .er-flow-step{min-height:2.75rem}
    .er-workbench{grid-template-columns:1fr}
    .er-workbench-pane{max-height:none}
    .er-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .er-grid-2{grid-template-columns:1fr}
    .er-meta-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .er-material-grid{grid-template-columns:1fr}
    .er-side{grid-template-columns:1fr}
    .er-filterbar{grid-template-columns:1fr}
    .er-form-grid,.er-info-grid{grid-template-columns:1fr}
    .er-info.full{grid-column:auto}
    .er-review-row{grid-template-columns:2rem minmax(0,1fr)}
    .er-review-actions{grid-column:2;justify-content:flex-start}
    .er-statement-meta{grid-template-columns:1fr}
}
@media(max-width:700px){
    .er-kpis{grid-template-columns:1fr}
    .er-meta-grid{grid-template-columns:1fr}
    .er-head-actions .er-btn{flex:1}
    .er-action-card{grid-template-columns:1fr}
    .er-action-controls{justify-content:flex-start}
    .er-modal-wrap{padding:.5rem}
    .er-case-title{font-size:1.1rem}
}
</style>

<header class="er-head">
    <div class="er-head-top">
        <div class="er-head-copy">
            <div class="er-head-icon"><i data-lucide="shield-check"></i></div>
            <div>
                <span class="er-eyebrow" data-er-eyebrow>EMPLOYEE RELATIONS</span>
                <h1 class="er-title" data-er-title>Employee Relations</h1>
                <p class="er-subtitle" data-er-subtitle>Manage HR-owned employee relations cases from review through closure.</p>
            </div>
        </div>
    </div>
    <div class="er-head-actions">
        <button class="er-btn subtle" type="button" data-er-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
        <button class="er-btn primary" type="button" data-er-new hidden><i data-lucide="plus"></i>New ER Case</button>
    </div>
</header>

<div data-er-content><div class="er-loading"><div class="er-spinner"></div>Loading Employee Relations…</div></div>

<div class="er-modal-wrap" data-er-modal aria-hidden="true">
    <div class="er-modal" role="dialog" aria-modal="true" aria-labelledby="er-modal-title">
        <div class="er-modal-head"><h3 id="er-modal-title" data-er-modal-title></h3><button type="button" class="er-icon-btn" data-er-modal-close><i data-lucide="x"></i></button></div>
        <div class="er-modal-body" data-er-modal-body></div>
        <div class="er-modal-foot" data-er-modal-foot></div>
    </div>
</div>
<div class="er-toast" data-er-toast></div>

<script>
(function(){
'use strict';
var root=document.currentScript&&document.currentScript.closest?document.currentScript.closest('.er-simple'):document.querySelector('.er-simple');
if(!root){return;}
var E={
 cases:root.getAttribute('data-ep-cases')||'',people:root.getAttribute('data-ep-people')||'',caseBase:root.getAttribute('data-ep-case')||'',dashboard:root.getAttribute('data-ep-dashboard')||'',types:root.getAttribute('data-ep-types')||'',capabilities:root.getAttribute('data-ep-capabilities')||'',audit:root.getAttribute('data-ep-audit')||'',create:root.getAttribute('data-ep-create')||'',startReview:root.getAttribute('data-ep-start-review')||'',participantAdd:root.getAttribute('data-ep-participant-add')||'',transition:root.getAttribute('data-ep-transition')||'',evidence:root.getAttribute('data-ep-evidence')||'',evidenceFile:root.getAttribute('data-ep-evidence-file')||'',statementRequest:root.getAttribute('data-ep-statement-request')||'',statementRecord:root.getAttribute('data-ep-statement-record')||'',statementDetail:root.getAttribute('data-ep-statement-detail')||'',statementSubmit:root.getAttribute('data-ep-statement-submit')||'',findings:root.getAttribute('data-ep-findings')||'',decisions:root.getAttribute('data-ep-decisions')||'',decisionFinalize:root.getAttribute('data-ep-decision-finalize')||'',actions:root.getAttribute('data-ep-actions')||'',actionUpdate:root.getAttribute('data-ep-action-update')||'',warningIssue:root.getAttribute('data-ep-warning-issue')||'',warningReceipt:root.getAttribute('data-ep-warning-receipt')||'',warningAck:root.getAttribute('data-ep-warning-ack')||'',contact:root.getAttribute('data-ep-contact')||'',referPip:root.getAttribute('data-ep-refer-pip')||'',referExit:root.getAttribute('data-ep-refer-exit')||''
};
var state={route:normalizeRoute(root.getAttribute('data-initial-route')||'hr-cases-overview'),caps:{},types:[],vocab:{findings:[],decisions:[],actions:[]},rows:[],selectedId:0,workspace:null,fullCase:false,caseTab:'review',stage:'all',search:'',severity:'',busy:false};
var content=root.querySelector('[data-er-content]'),titleEl=root.querySelector('[data-er-title]'),subEl=root.querySelector('[data-er-subtitle]'),newBtn=root.querySelector('[data-er-new]'),refreshBtn=root.querySelector('[data-er-refresh]'),modal=root.querySelector('[data-er-modal]'),modalTitle=root.querySelector('[data-er-modal-title]'),modalBody=root.querySelector('[data-er-modal-body]'),modalFoot=root.querySelector('[data-er-modal-foot]'),toastEl=root.querySelector('[data-er-toast]'),lastModalFocus=null;
function normalizeRoute(r){if(['hr-cases-investigations','hr-cases-decisions','hr-cases-my-actions','hr-cases-my','hr-cases-manager','hr-cases-inbox'].indexOf(r)>=0){return 'hr-cases-cases';}if(['hr-cases-settings','hr-cases-audit','hr-cases-administration'].indexOf(r)>=0){return 'hr-cases-administration';}return r==='hr-cases-overview'?'hr-cases-overview':'hr-cases-cases';}
function esc(v){return String(v==null?'':v).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c];});}
function human(v){return String(v||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();});}
function fmtDate(v){if(!v){return '—';}var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime())){return esc(v);}return d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'});}
function fmtDateTime(v){if(!v){return '—';}var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime())){return esc(v);}return d.toLocaleString(undefined,{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});}
function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function'){window.lucide.createIcons({attrs:{'stroke-width':1.8}});}}
function toast(msg,type){toastEl.textContent=msg||'';toastEl.className='er-toast show '+(type||'');clearTimeout(toastEl._t);toastEl._t=setTimeout(function(){toastEl.className='er-toast';},3500);}
function setBusy(v){state.busy=!!v;refreshBtn.disabled=state.busy;}
async function request(url,opts){opts=opts||{};opts.credentials='same-origin';opts.headers=Object.assign({'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},opts.headers||{});var res=await fetch(url,opts);var text=await res.text();var json={};try{json=text?JSON.parse(text):{};}catch(e){throw new Error('Unexpected server response.');}if(!res.ok||json.success===false){throw new Error(json.message||('Request failed ('+res.status+').'));}return json.data||{};}
function get(url,params){var q=new URLSearchParams();Object.keys(params||{}).forEach(function(k){if(params[k]!==''&&params[k]!=null){q.set(k,params[k]);}});return request(url+(q.toString()?(url.indexOf('?')>=0?'&':'?')+q.toString():''));}
function post(url,payload){return request(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload||{})});}
function stageOf(status){status=String(status||'');if(['draft','submitted','triage','assigned','investigation','awaiting_response'].indexOf(status)>=0)return 'review';if(['decision_pending','action_pending','resolved'].indexOf(status)>=0)return 'resolution';if(status==='closed')return 'closed';if(status==='on_hold')return 'hold';if(status==='cancelled')return 'cancelled';return 'review';}
function stageLabel(status){var s=stageOf(status);return {review:'Review',resolution:'Resolution',closed:'Closed',hold:'On Hold',cancelled:'Cancelled'}[s]||human(status);}
function stageChip(status){var s=stageOf(status),tone=s==='closed'?'success':s==='hold'?'warn':s==='cancelled'?'danger':'muted';return '<span class="er-chip '+tone+'">'+esc(stageLabel(status))+'</span>';}
function currentFinding(w){var rows=(w&&w.findings)||[];for(var i=0;i<rows.length;i++){if(Number(rows[i].is_current)===1)return rows[i];}return rows[0]||null;}
function currentDecision(w){var rows=(w&&w.decisions)||[];for(var i=0;i<rows.length;i++){if(String(rows[i].status)==='finalized')return rows[i];}return rows[0]||null;}
function linkExists(w,type,role){return ((w&&w.links)||[]).some(function(x){return String(x.linked_entity_type)===type&&(!role||String(x.link_role)===role);});}
function canWork(){return !!(state.caps.can_manage||state.caps.can_triage||state.caps.can_investigate||state.caps.can_decide);}
function isSelfOnly(){return String(state.caps.scope_mode||'')==='self'&&!canWork();}
function setHeader(){root.classList.toggle('er-case-open',!!state.fullCase);var eyebrowEl=root.querySelector('[data-er-eyebrow]');if(eyebrowEl){eyebrowEl.textContent='EMPLOYEE RELATIONS';}var meta=state.route==='hr-cases-overview'?['Employee Relations','Manage HR-owned employee relations cases from review through closure.']:state.route==='hr-cases-administration'?['ER Settings','Case types and audit history for Employee Relations.']:isSelfOnly()?['My ER Actions','Only actions Employee Relations has explicitly requested from you.']:['ER Cases','Search, triage and open the single-owner case workspace.'];titleEl.textContent=meta[0];subEl.textContent=meta[1];newBtn.hidden=!(state.caps.can_manage||state.caps.can_triage)||isSelfOnly();}
function loading(){content.innerHTML='<div class="er-loading"><div class="er-spinner"></div>Loading…</div>';}
async function init(){try{setBusy(true);var r=await Promise.all([request(E.capabilities),request(E.types)]);state.caps=(r[0].capabilities||{});state.types=r[1].types||[];state.vocab=r[1].vocabularies||state.vocab;setHeader();await renderRoute();}catch(e){content.innerHTML='<div class="er-panel"><div class="er-empty"><strong>Employee Relations could not load</strong>'+esc(e.message)+'</div></div>';toast(e.message,'error');}finally{setBusy(false);icons();}}
async function renderRoute(){setHeader();if(state.fullCase&&state.selectedId){await loadWorkspace(state.selectedId);renderCase();return;}if(state.route==='hr-cases-overview'){await renderOverview();}else if(state.route==='hr-cases-administration'){await renderSettings();}else{await renderCases();}icons();}
async function renderOverview(){loading();var results=await Promise.all([request(E.dashboard),get(E.cases,{queue:'attention',per_page:8}),get(E.cases,{per_page:8})]);var d=results[0].dashboard||{},attention=results[1].rows||[],recent=results[2].rows||[];content.innerHTML='<div class="er-kpis">'+kpi('folder-open',d.open_cases||0,'Open Cases','')+kpi('circle-alert',d.overdue_cases||0,'Needs Attention','danger')+kpi('search-check',d.review_cases||0,'Review','')+kpi('circle-check-big',(Number(d.decision_pending||0)+Number(d.action_pending||0)),'Resolution','info')+kpi('pause-circle',d.on_hold_cases||0,'On Hold','')+'</div><div class="er-grid-2"><section class="er-panel"><div class="er-panel-head"><div><h2>Needs Attention</h2><p>Open cases that need HR review, resolution, response or an overdue action.</p></div><button class="er-btn subtle" data-go-cases>View all cases</button></div><div class="er-list">'+rowsHtml(attention)+'</div></section><section class="er-panel"><div class="er-panel-head"><div><h2>Recent Cases</h2><p>Latest Employee Relations activity.</p></div></div><div class="er-list">'+rowsHtml(recent)+'</div></section></div>';
}
function kpi(icon,n,label,tone,note){var iconTone=tone==='danger'?'red':tone==='warn'?'orange':tone==='success'?'green':tone==='info'?'blue':'blue';return '<div class="er-kpi '+(tone||'')+'"><div><span class="er-kpi-label">'+esc(label)+'</span><strong class="er-kpi-value">'+Number(n||0)+'</strong>'+(note?'<span class="er-kpi-note">'+esc(note)+'</span>':'')+'</div><div class="er-kpi-icon '+iconTone+'"><i data-lucide="'+icon+'"></i></div></div>';}
function rowsHtml(rows){if(!rows.length)return '<div class="er-empty"><i data-lucide="inbox"></i><strong>No cases here</strong>Nothing currently needs attention.</div>';return rows.map(function(r){return '<div class="er-list-row" data-open-case="'+Number(r.id||0)+'"><div><h4>'+esc(r.case_number||'ER Case')+' · '+esc(r.title||'Untitled')+'</h4><p><span>'+esc(r.affected_name||r.subject_name||'Employee Relations case')+'</span><span>•</span><span>'+esc(r.next_action||'Review case')+'</span></p></div><div class="er-list-right">'+stageChip(r.status)+'<small>'+fmtDate(r.current_action_due_at||r.due_at)+'</small></div></div>';}).join('');}
async function renderCases(){loading();var params={per_page:100};if(state.search)params.search=state.search;if(state.severity)params.severity=state.severity;if(isSelfOnly()){params.view='self';params.queue='self_actions';}var data=await get(E.cases,params);state.rows=data.rows||[];var filtered=state.rows.filter(function(r){return state.stage==='all'||stageOf(r.status)===state.stage;});if(state.selectedId&&!filtered.some(function(r){return Number(r.id)===Number(state.selectedId);})){state.selectedId=0;state.workspace=null;}if(!state.selectedId&&filtered.length)state.selectedId=Number(filtered[0].id||0);content.innerHTML='<div class="er-panel"><div class="er-panel-head"><div class="er-stage-tabs">'+stageButtons()+'</div><div class="er-filterbar"><input class="er-input" placeholder="Search case number or title" value="'+esc(state.search)+'" data-case-search><select class="er-select" data-case-severity><option value="">All severity</option>'+['low','medium','high','critical'].map(function(x){return '<option value="'+x+'" '+(state.severity===x?'selected':'')+'>'+human(x)+'</option>';}).join('')+'</select><span class="er-chip">'+filtered.length+' cases</span></div></div></div><div class="er-workbench"><section class="er-panel er-workbench-pane er-workbench-left"><div class="er-list">'+caseQueue(filtered)+'</div></section><section class="er-panel er-workbench-pane" data-case-preview>'+(filtered.length?'<div class="er-loading"><div class="er-spinner"></div>Loading case…</div>':'<div class="er-empty"><i data-lucide="inbox"></i><strong>No actions waiting</strong>Employee Relations has not requested anything from you.</div>')+'</section></div>';
if(state.selectedId){await loadWorkspace(state.selectedId);renderPreview();}icons();}
function stageButtons(){var tabs=[['all','All'],['review','Review'],['resolution','Resolution'],['closed','Closed'],['hold','On Hold']];return tabs.map(function(t){return '<button class="er-stage-btn '+(state.stage===t[0]?'active':'')+'" data-stage="'+t[0]+'">'+t[1]+'</button>';}).join('');}
function caseQueue(rows){if(!rows.length)return '<div class="er-empty"><i data-lucide="search-x"></i><strong>No matching cases</strong>Try another stage or filter.</div>';return rows.map(function(r){var selected=Number(r.id)===Number(state.selectedId);return '<div class="er-list-row '+(selected?'selected':'')+'" data-select-case="'+Number(r.id)+'"><div><h4>'+esc(r.case_number)+' · '+esc(r.title||'Untitled')+'</h4><p><span>'+esc(r.affected_name||r.subject_name||'No employee selected')+'</span><span>•</span><span>'+esc(r.case_type_key?human(r.case_type_key):'ER Case')+'</span></p><p><span>'+esc(r.next_action||'Review case')+'</span></p></div><div class="er-list-right">'+stageChip(r.status)+'<small>'+fmtDate(r.current_action_due_at||r.due_at)+'</small></div></div>';}).join('');}
async function loadWorkspace(id){var data=await request(E.caseBase+'/'+Number(id));state.workspace=data.workspace||{};state.selectedId=Number(id);}
function renderPreview(){var box=content.querySelector('[data-case-preview]');if(!box||!state.workspace)return;var w=state.workspace,c=w.case||{},read=w.readiness||{};box.innerHTML='<div class="er-preview"><div class="er-preview-hero"><div><div class="er-inline-actions">'+stageChip(c.status)+'<span class="er-chip">'+esc(human(c.severity||'medium'))+'</span><span class="er-chip">'+esc(human(c.confidentiality||'restricted'))+'</span></div><h2>'+esc(c.case_number||'ER Case')+' · '+esc(c.title||'Untitled')+'</h2><p>'+esc(c.affected_name||c.subject_name||'Employee Relations case')+'</p></div><div class="er-inline-actions">'+(isIntake(c.status)&&state.caps.can_triage?'<button class="er-btn primary" data-start-review="'+Number(c.id)+'"><i data-lucide="play"></i>Start Review</button>':'')+'<button class="er-btn primary" data-full-case="'+Number(c.id)+'">Open Case</button></div></div><div class="er-meta-grid">'+meta('Owner',c.owner_name||'Unassigned')+meta('Due',fmtDate(c.current_action_due_at||c.due_at))+meta('Case Type',human(c.case_type_key||'ER Case'))+meta('Affected',c.affected_name||'—')+meta('Subject',c.subject_name||'—')+meta('Priority',human(c.priority||'normal'))+'</div><div class="er-next"><span>Next Action</span><strong>'+esc(c.next_action||'Review case')+'</strong></div>'+previewReadiness(read,c)+'</div>';icons();}
function meta(label,value){return '<div class="er-meta"><span>'+esc(label)+'</span><strong>'+esc(value||'—')+'</strong></div>';}
function previewReadiness(r,c){if(!r||!Object.keys(r).length)return '';var text=r.work_ready?'Ready for closure':'Still has required work';return '<div class="er-info-grid"><div class="er-info"><span>Resolution readiness</span><strong>'+esc(text)+'</strong></div><div class="er-info"><span>Open actions</span><strong>'+Number((r.actions&&r.actions.pending||0)+(r.actions&&r.actions.in_progress||0))+'</strong></div></div>';}
function isIntake(status){return ['draft','submitted','triage','assigned'].indexOf(String(status||''))>=0;}
function progressHtml(c){var s=stageOf(c.status),idx={review:0,resolution:1,closed:2,hold:0,cancelled:0}[s]||0,onHold=String(c.status||'')==='on_hold',labels=[['Review','Understand facts & finding'],['Resolution','Decision & required actions'],['Closed','Case completed']];return '<div class="er-flow">'+labels.map(function(x,i){var cls=i<idx?'done':(i===idx?'active':'');if(onHold&&i===idx){cls=(cls?cls+' ':'')+'hold';}return '<div class="er-flow-step '+cls+'"><div class="n">'+(i<idx?'✓':(i+1))+'</div><div><strong>'+x[0]+'</strong><small>'+x[1]+'</small></div></div>';}).join('')+'</div>';}
function renderCase(){if(isSelfOnly()){renderSelfCase();return;}var w=state.workspace||{},c=w.case||{};setHeader();content.innerHTML='<div class="er-case-head"><div class="er-case-top"><div><button class="er-back" data-back-cases><i data-lucide="arrow-left"></i>Back to ER Cases</button><h2 class="er-case-title">'+esc(c.case_number||'ER Case')+' · '+esc(c.title||'Untitled')+'</h2><p class="er-case-sub"><span>'+esc(c.affected_name||c.subject_name||'Employee Relations')+'</span><span>•</span><span>'+esc(human(c.case_type_key||'ER Case'))+'</span><span>•</span><span>'+esc(human(c.severity||'medium'))+'</span></p></div><div class="er-inline-actions">'+stageChip(c.status)+(c.status==='on_hold'?'<button class="er-btn" data-resume-case><i data-lucide="play"></i>Resume</button>':canWork()&&!['closed','cancelled','resolved'].includes(String(c.status))?'<button class="er-btn subtle" data-hold-case><i data-lucide="pause"></i>Hold</button>':'')+'</div></div>'+progressHtml(c)+'<div class="er-tabs">'+[['review','Review'],['resolution','Resolution'],['timeline','Timeline']].map(function(t){return '<button class="er-tab '+(state.caseTab===t[0]?'active':'')+'" data-case-tab="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div></div><div class="er-case-body"><main data-case-tab-content></main><aside class="er-side">'+contextRail(w)+'</aside></div>';
renderCaseTab();icons();}
function renderSelfCase(){var w=state.workspace||{},c=w.case||{},statements=w.statements||[],actions=w.actions||[];setHeader();content.innerHTML='<div class="er-case-head"><div class="er-case-top"><div><button class="er-back" data-back-cases><i data-lucide="arrow-left"></i>Back to My ER Actions</button><h2 class="er-case-title">'+esc(c.case_number||'Employee Relations')+'</h2><p class="er-case-sub">Only actions explicitly requested from you are shown here.</p></div>'+stageChip(c.status)+'</div></div><section class="er-panel"><div class="er-panel-head"><div><h2>My ER Actions</h2><p>Employee Relations details remain confidential; this page shows only your requested response or warning receipt.</p></div></div><div class="er-panel-body er-section"><div class="er-actions-list">'+(statements.filter(function(x){return ['requested','draft'].indexOf(String(x.status))>=0;}).map(function(x){return '<div class="er-action-card"><div><h4>Statement requested</h4><p>'+esc(x.summary||'HR requested a statement from you.')+(x.due_at?' · Due '+fmtDate(x.due_at):'')+'</p></div><div class="er-action-controls"><button class="er-mini primary" data-self-statement="'+Number(x.id)+'">Submit Statement</button></div></div>';}).join(''))+(actions.filter(function(a){return a.disciplinary_notice&&String(a.warning_state)==='issued';}).map(function(a){return '<div class="er-action-card"><div><h4>'+esc(a.action_label||'Disciplinary warning')+'</h4><p>'+esc(a.warning_message||'Please acknowledge receipt of this warning.')+'</p>'+(a.policy_reference?'<p>Policy: '+esc(a.policy_reference)+'</p>':'')+'</div><div class="er-action-controls"><button class="er-mini primary" data-self-warning="'+Number(a.id)+'">Acknowledge Receipt</button></div></div>';}).join(''))+((!statements.some(function(x){return ['requested','draft'].indexOf(String(x.status))>=0;})&&!actions.some(function(a){return a.disciplinary_notice&&String(a.warning_state)==='issued';}))?'<div class="er-empty"><i data-lucide="check-circle-2"></i><strong>No action required</strong>There is nothing Employee Relations needs from you right now.</div>':'')+'</div></div></section>';icons();}
function contextRail(w){var c=w.case||{},r=w.readiness||{};return '<section class="er-panel"><div class="er-panel-head"><div><h3>Case Context</h3></div></div><div class="er-panel-body er-side-list">'+sideRow('Opened',fmtDate(c.opened_at||c.created_at))+sideRow('Owner',c.owner_name||'Unassigned')+sideRow('Priority',human(c.priority||'normal'))+sideRow('Case Type',human(c.case_type_key||'ER Case'))+sideRow('Case ID',c.case_number||'—')+sideRow('Confidentiality',human(c.confidentiality||'restricted'))+'</div></section><section class="er-panel"><div class="er-panel-head"><div><h3>Next Action</h3></div></div><div class="er-panel-body"><div class="er-next"><span>Do this next</span><strong>'+esc(c.next_action||'Review case')+'</strong></div>'+(r.blockers&&r.blockers.length?'<div class="er-readiness-list">'+r.blockers.slice(0,3).map(function(b){return '<div class="er-ready-row"><span class="er-ready-mark bad"><i data-lucide="x"></i></span><span>'+esc(b)+'</span></div>';}).join('')+'</div>':'')+'</div></section>';}
function sideRow(k,v){return '<div class="er-side-row"><span>'+esc(k)+'</span><strong>'+esc(v||'—')+'</strong></div>';}
function renderCaseTab(){var host=content.querySelector('[data-case-tab-content]');if(!host)return;if(state.caseTab==='resolution')host.innerHTML='<div class="er-decision-flow">'+decisionTab()+actionsTab()+'</div>';else if(state.caseTab==='timeline')host.innerHTML=timelineTab();else host.innerHTML=reviewTab();icons();}
function reviewTab(){var w=state.workspace||{},c=w.case||{},f=currentFinding(w),participants=w.participants||[],allEvidence=w.evidence||[],statements=w.statements||[],contacts=w.contact_attempts||[],notes=allEvidence.filter(function(x){return String(x.evidence_type||'')==='note';}),evidence=allEvidence.filter(function(x){return String(x.evidence_type||'')!=='note';}),reviewActive=['investigation','awaiting_response','decision_pending'].indexOf(String(c.status||''))>=0,materialActive=['investigation','awaiting_response'].indexOf(String(c.status||''))>=0;var start=isIntake(c.status)&&state.caps.can_triage?'<div class="er-next er-review-start"><span>Start here</span><strong>Open this case in Review.</strong><div class="er-inline-actions er-spaced-top"><button class="er-btn primary" data-start-review="'+Number(c.id)+'"><i data-lucide="play"></i>Start Review</button></div></div>':'';return '<section class="er-review-shell"><div class="er-review-head"><div><h2>Review — Build the facts</h2><p>Understand the concern, capture only the material HR needs, then record the finding.</p></div><span class="er-chip success">Finding first</span></div>'+start+'<div class="er-review-list">'+reviewRow('summary','file-text','Case summary',c.allegation||c.summary||'What happened, when and where.',1,'')+reviewRow('participants','users','Participants','People involved in this case.',participants.length,state.caps.can_assign&&reviewActive?'<button class="er-mini" data-add-participant>Add person</button>':'')+reviewRow('statements','message-square-text','Statements','HR-recorded participant statements and response outcomes.',statements.length,state.caps.can_investigate&&materialActive?'<button class="er-mini primary" data-record-statement><i data-lucide="plus"></i>Add Statement</button>':'')+reviewRow('evidence','paperclip','Evidence','Documents, emails, files and supporting material.',evidence.length,state.caps.can_evidence&&reviewActive?'<button class="er-mini" data-add-evidence>Add evidence</button>':'')+reviewRow('contacts','phone','Contact attempts','Outreach and follow-up attempts.',contacts.length,state.caps.can_investigate&&materialActive?'<button class="er-mini" data-add-contact>Record</button>':'')+reviewRow('notes','notebook-pen','Investigation notes','HR notes and key details.',notes.length,state.caps.can_evidence&&reviewActive?'<button class="er-mini" data-add-review-note>Add note</button>':'')+reviewRow('finding','flag','Finding',f?(human(f.finding_code)+' · '+(f.finding_summary||'')):'Record HR\'s finding before making a decision.',f?'✓':'—',(state.caps.can_findings&&reviewActive)?'<button class="er-mini primary" data-record-finding>'+(f?'Update':'Record')+'</button>':'',f?'ready':'')+'</div></section>';}
function reviewRow(kind,icon,title,description,count,action,tone){return '<div class="er-review-row '+(kind==='finding'?'er-finding-row ':'')+(tone||'')+'"><div class="er-review-icon"><i data-lucide="'+icon+'"></i></div><div class="er-review-main"><strong>'+esc(title)+'</strong><span>'+esc(description||'')+'</span></div><div class="er-review-actions"><span class="er-review-count">'+esc(count)+'</span>'+action+'<button class="er-review-open" title="View details" data-review-section="'+esc(kind)+'"><i data-lucide="chevron-right"></i></button></div></div>';}
function reviewSectionModal(kind){var w=state.workspace||{},c=w.case||{},f=currentFinding(w),participants=w.participants||[],allEvidence=w.evidence||[],statements=w.statements||[],contacts=w.contact_attempts||[],notes=allEvidence.filter(function(x){return String(x.evidence_type||'')==='note';}),evidence=allEvidence.filter(function(x){return String(x.evidence_type||'')!=='note';}),materialActive=['investigation','awaiting_response'].indexOf(String(c.status||''))>=0,title='',body='',foot='<button class="er-btn" data-er-modal-close>Close</button>';
if(kind==='summary'){title='Case Summary';body='<div class="er-review-detail-list">'+detailItem('Affected employee',c.affected_name||'—')+detailItem('Subject',c.subject_name||'—')+detailItem('Reporter',c.reporter_name||'—')+detailItem('Reported concern',c.allegation||c.summary||'No narrative available.')+'</div>';}
else if(kind==='participants'){title='Participants';body=detailCollection(participants,function(x){return {title:x.participant_name||x.display_name||'Participant',text:human(x.participant_role||'participant')};});if(state.caps.can_assign){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-add-participant>Add Person</button>';}}
else if(kind==='statements'){title='Statements';body=statements.length?'<div class="er-review-detail-list">'+statements.map(function(x){var outcome=x.statement_outcome||x.status||'recorded',recorder=x.recorded_by_name||'Employee Relations';return '<div class="er-review-detail-item"><strong>'+esc(x.participant_name||human(x.statement_type||'statement'))+'</strong><span>'+esc(human(x.participant_role||x.statement_type||'participant'))+' · '+esc(human(outcome))+'</span><div class="er-statement-meta"><span><strong>Capture method</strong>'+esc(human(x.capture_method||'not recorded'))+'</span><span><strong>Recorded by</strong>'+esc(x.source_label||'Participant workflow')+' · '+esc(recorder)+'</span><span><strong>Recorded</strong>'+esc(fmtDateTime(x.recorded_at||x.submitted_at))+'</span><span><strong>Confirmation</strong>'+esc(human(x.confirmation_state||outcome))+'</span></div>'+(x.summary?'<span>'+esc(x.summary)+'</span>':'')+'<div class="er-inline-actions er-spaced-top"><button class="er-mini" data-view-statement="'+Number(x.id)+'">View</button>'+(Number(x.editable)===1&&state.caps.can_investigate&&materialActive?'<button class="er-mini primary" data-edit-statement="'+Number(x.id)+'">Edit</button>':'')+'</div></div>';}).join('')+'</div>':'<div class="er-empty"><strong>No statements or response outcomes recorded yet</strong>HR can record these directly without waiting for participant self-service.</div>';if(state.caps.can_investigate&&materialActive){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-record-statement><i data-lucide="plus"></i>Add Statement</button>';}}
else if(kind==='evidence'){title='Evidence';body=detailCollection(evidence,function(x){var link=Number(x.file_available)===1?'<a target="_blank" href="'+esc(E.evidenceFile+'/'+Number(x.id)+'/file?disposition=inline')+'">Open file</a>':'';return {title:x.title||human(x.evidence_type||'evidence'),text:x.description||x.source_label||human(x.confidentiality||''),html:link};});if(state.caps.can_evidence){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-add-evidence>Add Evidence</button>';}}
else if(kind==='contacts'){title='Contact Attempts';body=detailCollection(contacts,function(x){return {title:human(x.method||'contact')+' · '+human(x.result_code||'recorded'),text:(x.recipient_name||x.recipient_label||'Participant')+(x.notes?' · '+x.notes:'')};});if(state.caps.can_investigate&&materialActive){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-add-contact>Record Contact</button>';}}
else if(kind==='notes'){title='Investigation Notes';body=detailCollection(notes,function(x){return {title:x.title||'HR review note',text:x.description||''};});if(state.caps.can_evidence){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-add-review-note>Add Note</button>';}}
else{title='Finding';body=f?'<div class="er-decision-banner"><span>'+esc(human(f.finding_code))+'</span><strong>'+esc(f.finding_summary||'')+'</strong>'+(f.details?'<p>'+esc(f.details)+'</p>':'')+'</div>':'<div class="er-empty"><strong>No finding recorded yet</strong>Finish the review and record HR\'s finding.</div>';if(state.caps.can_findings){foot='<button class="er-btn" data-er-modal-close>Close</button><button class="er-btn primary" data-record-finding>'+(f?'Update Finding':'Record Finding')+'</button>';}}
openModal(title,body,foot);}
function detailItem(title,text){return '<div class="er-review-detail-item"><strong>'+esc(title)+'</strong><p>'+esc(text||'—')+'</p></div>';}
function detailCollection(rows,map){if(!rows.length)return '<div class="er-empty"><strong>Nothing recorded yet</strong></div>';return '<div class="er-review-detail-list">'+rows.map(function(row){var d=map(row)||{};return '<div class="er-review-detail-item"><strong>'+esc(d.title||'Item')+'</strong>'+(d.text?'<span>'+esc(d.text)+'</span>':'')+(d.html||'')+'</div>';}).join('')+'</div>';}
function reviewNoteModal(){openModal('Add Investigation Note','<form class="er-form" data-review-note-form><div class="er-field"><label class="er-label">Note title</label><input class="er-input" name="title" value="HR review note" required></div><div class="er-field"><label class="er-label">Note</label><textarea class="er-textarea" name="description" required placeholder="Record the relevant observation or key detail."></textarea></div><input type="hidden" name="evidence_type" value="note"><input type="hidden" name="confidentiality" value="restricted"></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-review-note>Save Note</button>');}
function info(k,v){return '<div class="er-info"><span>'+esc(k)+'</span><strong>'+esc(v||'—')+'</strong></div>';}function infoFull(k,v){return '<div class="er-info full"><span>'+esc(k)+'</span><p>'+esc(v||'—')+'</p></div>';}
function materialBox(title,items){return '<div class="er-material"><div class="er-material-head"><strong>'+esc(title)+'</strong><span>'+items.length+'</span></div><div class="er-material-list">'+(items.length?items.map(function(x){return '<div class="er-material-row"><strong>'+esc(x.title)+'</strong><span>'+esc(x.sub||'')+'</span></div>';}).join(''):'<div class="er-material-row"><span>None yet</span></div>')+'</div></div>';}
function materialEvidence(items){return '<div class="er-material"><div class="er-material-head"><strong>Evidence</strong><span>'+items.length+'</span></div><div class="er-material-list">'+(items.length?items.map(function(x){return '<div class="er-material-row"><strong>'+esc(x.title||human(x.evidence_type||'evidence'))+'</strong><span>'+esc(x.description||x.source_label||human(x.confidentiality||''))+'</span>'+(Number(x.file_available)===1?'<span><a target="_blank" href="'+esc(E.evidenceFile+'/'+Number(x.id)+'/file?disposition=inline')+'">Open file</a></span>':'')+'</div>';}).join(''):'<div class="er-material-row"><span>None yet</span></div>')+'</div></div>';}
function decisionTab(){var w=state.workspace||{},f=currentFinding(w),d=currentDecision(w),c=w.case||{};if(!f){return '<section class="er-panel"><div class="er-panel-head"><div><h2>HR Decision</h2><p>Finding comes first. The decision unlocks the actions stage.</p></div></div><div class="er-empty"><i data-lucide="flag"></i><strong>Record the finding first</strong>Return to Review, finish fact-finding and record HR\'s finding.</div></section>';}var finalized=d&&String(d.status)==='finalized';var body='';if(finalized){body='<div class="er-decision-card"><div class="er-inline-actions"><span class="er-chip primary">Decision confirmed</span><span class="er-chip">'+esc(human(d.decision_code))+'</span></div><strong>'+esc(d.decision_summary||'')+'</strong><p>Confirmed '+fmtDateTime(d.decided_at)+'</p></div><div class="er-next"><span>Next</span><strong>Complete the required actions and close the case.</strong></div>';}else if(state.caps.can_decide){body='<form class="er-form er-decision-flow" data-decision-form><div class="er-field"><label class="er-label">Decision type</label><select class="er-select" name="decision_code" required><option value="">Choose decision type</option>'+optionList(state.vocab.decisions,d&&d.decision_code)+'</select></div><div class="er-field"><label class="er-label">Decision summary</label><textarea class="er-textarea" name="decision_summary" placeholder="State the HR decision clearly." required>'+esc(d&&d.decision_summary||'')+'</textarea></div><div class="er-field"><label class="er-label">Justification / notes</label><textarea class="er-textarea" name="decision_notes" placeholder="Optional supporting rationale (stored with the decision summary)."></textarea></div><p class="er-help">Confirming locks this outcome and unlocks required actions. No separate approval step is needed.</p><div><button class="er-btn primary" type="submit"><i data-lucide="gavel"></i>Confirm HR Decision</button></div></form>';}else{body='<div class="er-empty"><i data-lucide="lock-keyhole"></i><strong>Decision access required</strong>You can review the case, but only an authorised HR decision-maker can confirm the outcome.</div>';}return '<section class="er-panel"><div class="er-panel-head"><div><h2>Decision</h2><p>Finding first, decision second. One authorised HR owner confirms the outcome.</p></div></div><div class="er-panel-body er-section"><div class="er-decision-banner"><span>Current finding</span><strong>'+esc(human(f.finding_code))+' · '+esc(f.finding_summary||'')+'</strong></div>'+body+'</div></section>';}
function optionList(items,selected){return (items||[]).map(function(x){return '<option value="'+esc(x.value)+'" '+(String(selected||'')===String(x.value)?'selected':'')+'>'+esc(x.label||human(x.value))+'</option>';}).join('');}
function genericActionOptions(){var dedicated=['pip_referral','separation','termination','dismissal','absconding'];return (state.vocab.actions||[]).filter(function(x){return dedicated.indexOf(String(x.value||''))<0;});}
function actionsTab(){var w=state.workspace||{},c=w.case||{},d=currentDecision(w),actions=w.actions||[],r=w.readiness||{};if(!d||String(d.status)!=='finalized'){return '<section class="er-panel"><div class="er-panel-head"><div><h2>Required Actions</h2><p>Actions unlock only after HR confirms the decision.</p></div></div><div class="er-empty"><i data-lucide="lock-keyhole"></i><strong>Decision required first</strong>Confirm the HR decision, then complete only the follow-up it requires.</div></section>';}var decisionCode=String(d.decision_code||''),needsPip=decisionCode==='pip_referral'||actions.some(function(a){return String(a.action_code)==='pip_referral';}),needsExit=['separation','termination','dismissal','absconding'].indexOf(decisionCode)>=0||actions.some(function(a){return ['separation','termination','dismissal','absconding'].indexOf(String(a.action_code))>=0;});return '<section class="er-panel"><div class="er-panel-head"><div><h2>Required Actions</h2><p>Finish the required work, then resolve and close the case.</p></div><div class="er-inline-actions">'+(state.caps.can_decide?'<button class="er-btn" data-add-action><i data-lucide="plus"></i>Add Action</button>':'')+'</div></div><div class="er-panel-body er-section"><div class="er-decision-banner"><span>Confirmed decision</span><strong>'+esc(human(d.decision_code))+' · '+esc(d.decision_summary||'')+'</strong></div><div class="er-section-title"><div><h3>Required actions</h3><p>Only work created by the confirmed decision belongs here.</p></div></div><div class="er-actions-list">'+(actions.length?actions.map(actionCard).join(''):'<div class="er-empty"><strong>No corrective action required</strong>This decision may be ready for closure once any required referral is complete.</div>')+'</div>'+((needsPip&&!linkExists(w,'pip_referral','pip_referral'))||(needsExit&&!linkExists(w,'exit','exit_referral'))?'<div class="er-section-title"><div><h3>Required referral</h3><p>Complete the referral required by the decision.</p></div><div class="er-inline-actions">'+(needsPip&&state.caps.can_pip_referral&&!linkExists(w,'pip_referral','pip_referral')?'<button class="er-btn" data-refer-pip><i data-lucide="route"></i>Record PIP Referral</button>':'')+(needsExit&&state.caps.can_exit_referral&&!linkExists(w,'exit','exit_referral')?'<button class="er-btn" data-refer-exit><i data-lucide="log-out"></i>Create Exit Referral</button>':'')+'</div></div>':'')+readinessHtml(r,c)+'</div></section>';}
function actionCard(a){var code=String(a.action_code||''),warning=['written_warning','final_warning'].indexOf(code)>=0,canControl=!!state.caps.can_decide,controls='';if(canControl){controls=(warning&&['pending','in_progress'].indexOf(String(a.status))>=0?'<button class="er-mini primary" data-issue-warning="'+Number(a.id)+'">'+(String(a.warning_state)==='issued'?'Finalize Issued Warning':'Issue Warning')+'</button>':'')+(warning&&a.issued_at?'<button class="er-mini" data-warning-receipt="'+Number(a.id)+'">Record Receipt</button>':'')+(!warning&&a.status==='pending'?'<button class="er-mini" data-action-status="'+Number(a.id)+'" data-target="in_progress">Start</button><button class="er-mini primary" data-action-status="'+Number(a.id)+'" data-target="completed">Complete</button>':'')+(!warning&&a.status==='in_progress'?'<button class="er-mini primary" data-action-status="'+Number(a.id)+'" data-target="completed">Complete</button>':'')+(['pending','in_progress'].indexOf(String(a.status))>=0?'<button class="er-mini danger" data-action-status="'+Number(a.id)+'" data-target="cancelled">Cancel</button>':'');}var receipt='';if(warning&&a.issued_at){if(a.receipt_outcome){receipt=' · Receipt '+human(a.receipt_outcome)+(Number(a.receipt_recorded_by_hr||0)===1?' recorded by HR':'');}else if(a.acknowledged_at){receipt=' · Receipt acknowledged '+fmtDateTime(a.acknowledged_at);}else{receipt=' · Receipt outcome optional';}}return '<div class="er-action-card"><div><div class="er-inline-actions"><h4>'+esc(a.action_label||human(code))+'</h4><span class="er-chip '+(a.status==='completed'?'success':a.status==='cancelled'?'danger':'warn')+'">'+esc(human(a.status||'pending'))+'</span></div><p>'+esc(a.notes||'')+(a.due_at?' · Due '+fmtDate(a.due_at):'')+'</p>'+(warning&&a.issued_at?'<p>Warning issued '+fmtDateTime(a.issued_at)+esc(receipt)+'</p>':'')+'</div>'+(controls?'<div class="er-action-controls">'+controls+'</div>':'')+'</div>'; }
function readinessHtml(r,c){if(!r||!Object.keys(r).length)return '';var open=(r.actions&&Number(r.actions.pending||0)+Number(r.actions.in_progress||0))||0;var hasFinding=!!currentFinding(state.workspace||{});var rows=[['Finding recorded',hasFinding],['Decision confirmed',!!(r.decision&&r.decision.finalized)],['Required actions complete',open===0],['Required referrals complete',(!(r.referral_requirements&&r.referral_requirements.pip_required)||!!(r.links&&r.links.pip_referral))&&(!(r.referral_requirements&&r.referral_requirements.exit_required)||!!(r.links&&r.links.exit_referral))]];var canResolve=!!r.work_ready&&String(c.status)==='action_pending'&&!!state.caps.can_decide,canClose=String(c.status)==='resolved'&&!!r.work_ready&&!!state.caps.can_decide;return '<div class="er-readiness"><div class="er-section-title"><div><h3>Closure Readiness</h3><p>Complete the applicable items below.</p></div></div><div class="er-readiness-list">'+rows.map(function(x){return '<div class="er-ready-row"><span class="er-ready-mark '+(x[1]?'ok':'bad')+'"><i data-lucide="'+(x[1]?'check':'x')+'"></i></span><span>'+x[0]+'</span></div>';}).join('')+'</div><div class="er-inline-actions er-section-gap">'+(canResolve?'<button class="er-btn primary" data-resolve-close><i data-lucide="check-circle-2"></i>Resolve & Close Case</button>':'')+(canClose?'<button class="er-btn primary" data-close-case><i data-lucide="archive"></i>Close Case</button>':'')+(String(c.status)==='closed'?'<span class="er-chip success">Case closed</span>':'')+(!state.caps.can_decide&&String(c.status)!=='closed'?'<span class="er-chip muted">HR decision access required to close</span>':'')+'</div></div>';}
function timelineTab(){var events=(state.workspace&&state.workspace.events)||[];return '<section class="er-panel"><div class="er-panel-head"><div><h2>Timeline</h2><p>Audit-friendly history of the case.</p></div></div><div class="er-panel-body"><div class="er-timeline">'+(events.length?events.map(function(e){return '<div class="er-event"><span class="er-event-dot"></span><strong>'+esc(e.event_title||human(e.event_key||'Activity'))+'</strong><p>'+esc(e.description||e.reason||'')+'</p><small>'+fmtDateTime(e.created_at)+(e.actor_display_name?' · '+esc(e.actor_display_name):'')+'</small></div>';}).join(''):'<div class="er-empty"><strong>No activity yet</strong></div>')+'</div></div></section>';}
async function renderSettings(){loading();var aud=[];try{if(state.caps.can_audit){var a=await get(E.audit,{limit:100});aud=a.rows||[];}}catch(e){aud=[];}content.innerHTML='<div class="er-settings-grid"><section class="er-panel"><div class="er-panel-head"><div><h2>Configuration</h2><p>Current Employee Relations case types and simplified operating model.</p></div></div><div class="er-panel-body"><div class="er-next"><span>Operating model</span><strong>Single HR owner</strong></div><div class="er-info-grid er-section-gap">'+info('Decision approval','Not required by default')+info('Investigator assignment','Optional')+info('Manager hand-off','Optional')+info('Employee involvement','Optional; HR records outcomes')+info('External-user dependency','Never required to progress')+'</div><div class="er-section-gap">'+(state.types.length?state.types.map(function(t){return '<div class="er-type-row"><div><strong>'+esc(t.type_label||human(t.type_key))+'</strong><span>'+esc(t.type_key||'')+'</span></div><div>'+stageChip('investigation')+'</div></div>';}).join(''):'<div class="er-empty"><strong>No active case types</strong></div>')+'</div></div></section><section class="er-panel"><div class="er-panel-head"><div><h2>Audit Log</h2><p>Recent Employee Relations activity available to your permission scope.</p></div></div><div class="er-panel-body er-audit-list">'+(aud.length?aud.map(function(e){return '<div class="er-event"><span class="er-event-dot"></span><strong>'+esc(e.event_title||human(e.event_key||'Activity'))+'</strong><p>'+esc(e.description||e.reason||'')+'</p><small>'+fmtDateTime(e.created_at)+' · '+esc(e.case_number||'')+'</small></div>';}).join(''):'<div class="er-empty"><strong>No audit events available</strong></div>')+'</div></section></div>';}
function openModal(title,body,buttons){lastModalFocus=document.activeElement;modalTitle.textContent=title;modalBody.innerHTML=body;modalFoot.innerHTML=buttons||'<button class="er-btn" data-er-modal-close>Close</button>';modal.classList.add('show');modal.setAttribute('aria-hidden','false');icons();bindPersonPickers();setTimeout(function(){var target=modalBody.querySelector('input:not([type="hidden"]),select,textarea,button')||modal.querySelector('[data-er-modal-close]');if(target)target.focus();},0);}
function closeModal(){modal.classList.remove('show');modal.setAttribute('aria-hidden','true');modalBody.innerHTML='';modalFoot.innerHTML='';if(lastModalFocus&&typeof lastModalFocus.focus==='function'){lastModalFocus.focus();}lastModalFocus=null;}
function personPicker(name,label){return '<div class="er-field"><label class="er-label">'+esc(label)+'</label><div class="er-person" data-person-picker><input class="er-input" type="text" placeholder="Search employee" autocomplete="off" data-person-search><input type="hidden" name="'+esc(name)+'" value=""><div class="er-person-results" data-person-results hidden></div></div></div>';}
function bindPersonPickers(){modalBody.querySelectorAll('[data-person-picker]').forEach(function(wrap){var input=wrap.querySelector('[data-person-search]'),hidden=wrap.querySelector('input[type=hidden]'),results=wrap.querySelector('[data-person-results]'),timer;input.addEventListener('input',function(){clearTimeout(timer);hidden.value='';var q=input.value.trim();if(q.length<2){results.hidden=true;return;}timer=setTimeout(async function(){try{var d=await get(E.people,{q:q,limit:12});var rows=d.people||[];results.innerHTML=rows.map(function(p){return '<button type="button" class="er-person-option" data-person-id="'+Number(p.id||0)+'" data-person-name="'+esc(p.display_name||p.name||'Employee')+'"><strong>'+esc(p.display_name||p.name||'Employee')+'</strong><span>'+esc(p.employee_code||'')+'</span></button>';}).join('')||'<div class="er-empty">No employees found</div>';results.hidden=false;}catch(e){results.hidden=true;}} ,220);});results.addEventListener('click',function(ev){var b=ev.target.closest('[data-person-id]');if(!b)return;hidden.value=b.getAttribute('data-person-id');input.value=b.getAttribute('data-person-name');results.hidden=true;});});}
function createCaseModal(){var submitLabel=state.caps.can_triage?'Create ER Case':'Create ER Case';openModal('New ER Case','<form class="er-form" data-create-case-form><div class="er-form-grid"><div class="er-field"><label class="er-label">Case type</label><select class="er-select" name="case_type_key" required><option value="">Choose type</option>'+state.types.map(function(t){return '<option value="'+esc(t.type_key)+'">'+esc(t.type_label||human(t.type_key))+'</option>';}).join('')+'</select></div><div class="er-field"><label class="er-label">Severity</label><select class="er-select" name="severity"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>'+personPicker('primary_affected_user_id','Affected employee')+personPicker('primary_subject_user_id','Subject (optional)')+'<div class="er-field full"><label class="er-label">Title</label><input class="er-input" name="title" required placeholder="Short case title"></div><div class="er-field full"><label class="er-label">Reported concern</label><textarea class="er-textarea" name="allegation" required placeholder="What was reported to HR?"></textarea></div><div class="er-field"><label class="er-label">Confidentiality</label><select class="er-select" name="confidentiality"><option value="restricted" selected>Restricted</option><option value="standard">Standard</option><option value="highly_confidential">Highly confidential</option></select></div><div class="er-field"><label class="er-label">Priority</label><select class="er-select" name="priority"><option value="normal" selected>Normal</option><option value="high">High</option><option value="critical">Critical</option><option value="low">Low</option></select></div></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-create>'+submitLabel+'</button>');}
function recordFindingModal(){var f=currentFinding(state.workspace);openModal(f?'Update Finding':'Record Finding','<form class="er-form" data-finding-form><div class="er-field"><label class="er-label">Finding</label><select class="er-select" name="finding_code" required><option value="">Choose finding</option>'+optionList(state.vocab.findings,f&&f.finding_code)+'</select></div><div class="er-field"><label class="er-label">Finding summary</label><textarea class="er-textarea" name="finding_summary" required>'+esc(f&&f.finding_summary||'')+'</textarea></div><div class="er-field"><label class="er-label">Details (optional)</label><textarea class="er-textarea" name="details">'+esc(f&&f.details||'')+'</textarea></div><label class="er-check"><input type="checkbox" name="no_additional_material_required" value="1"><span>No additional statement/evidence is required for this finding.</span></label><div class="er-field"><label class="er-label">Basis reason (required only when there is no material)</label><textarea class="er-textarea" name="basis_reason" placeholder="Explain the HR basis for deciding without additional material."></textarea></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-finding>Save Finding</button>');}
function participantModal(){openModal('Add Person','<form class="er-form" data-participant-form>'+personPicker('user_id','Employee')+'<div class="er-field"><label class="er-label">Role in case</label><select class="er-select" name="participant_role"><option value="witness">Witness</option><option value="affected">Affected</option><option value="subject">Subject</option><option value="manager">Manager</option><option value="reporter">Reporter</option><option value="other">Other</option></select></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-participant>Add Person</button>');}
function evidenceModal(){openModal('Add Evidence','<form class="er-form" data-evidence-form enctype="multipart/form-data"><div class="er-form-grid"><div class="er-field"><label class="er-label">Type</label><select class="er-select" name="evidence_type"><option value="document">Document</option><option value="note">Note</option><option value="email">Email</option><option value="screenshot">Screenshot</option><option value="audio">Audio</option><option value="video">Video</option><option value="other">Other</option></select></div><div class="er-field"><label class="er-label">Confidentiality</label><select class="er-select" name="confidentiality"><option value="restricted">Restricted</option><option value="standard">Standard</option><option value="highly_confidential">Highly confidential</option></select></div><div class="er-field full"><label class="er-label">Title</label><input class="er-input" name="title" required></div><div class="er-field full"><label class="er-label">Description</label><textarea class="er-textarea" name="description"></textarea></div><div class="er-field full"><label class="er-label">File (optional)</label><input class="er-input" type="file" name="evidence_file"></div></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-evidence>Save Evidence</button>');}
function statementModal(statement){var st=statement||{},editing=Number(st.id||0)>0,ps=(state.workspace&&state.workspace.participants)||[],outcome=st.statement_outcome||st.status||'recorded',capture=st.capture_method||'in_person',confidentiality=st.confidentiality||'restricted';var participantField=editing?'<input type="hidden" name="statement_id" value="'+Number(st.id)+'"><input type="hidden" name="participant_id" value="'+Number(st.participant_id||0)+'"><div class="er-info full"><span>Participant</span><strong>'+esc(st.participant_name||human(st.statement_type||'participant'))+' · '+esc(human(st.participant_role||st.statement_type||'participant'))+'</strong></div>':'<div class="er-field full"><label class="er-label">Participant / person</label><select class="er-select" name="participant_id" data-statement-participant required><option value="">Choose case participant</option>'+ps.map(function(p){return '<option value="'+Number(p.id)+'">'+esc(p.participant_name||p.display_name||'Participant')+' · '+esc(human(p.participant_role||''))+'</option>';}).join('')+'<option value="manual">Person not listed — add manually</option></select></div><div class="er-field full er-manual-person" data-manual-statement-person hidden><div class="er-form-grid"><div class="er-field"><label class="er-label">Person name</label><input class="er-input" name="manual_person_name" data-manual-person-name maxlength="160" placeholder="Full name"></div><div class="er-field"><label class="er-label">Role in case</label><select class="er-select" name="manual_participant_role"><option value="subject">Subject employee</option><option value="reporter">Complainant / reporter</option><option value="witness">Witness</option><option value="manager">Manager</option><option value="affected">Affected employee</option><option value="other">Other participant</option></select></div></div><div class="er-help">This creates a clearly labelled manual case participant; it does not create an Employee Master identity.</div></div>';var outcomes=[['recorded','Recorded by HR'],['confirmed','Confirmed by participant'],['declined','Declined to comment'],['no_response','No response'],['not_required','Not required']],methods=[['in_person','In-person meeting'],['phone','Phone call'],['email','Email'],['message','Message / chat'],['written','Written submission'],['meeting_note','Meeting note'],['video_call','Video call'],['other','Other']],confidentialities=[['restricted','Restricted'],['standard','Standard'],['highly_confidential','Highly confidential']];function choices(rows,current){return rows.map(function(x){return '<option value="'+x[0]+'" '+(String(current)===x[0]?'selected':'')+'>'+esc(x[1])+'</option>';}).join('');}openModal(editing?'Edit HR-Recorded Statement':'Add Statement','<form class="er-form" data-statement-form><div class="er-form-grid">'+participantField+'<div class="er-field"><label class="er-label">Outcome / confirmation</label><select class="er-select" name="statement_outcome" required>'+choices(outcomes,outcome)+'</select></div><div class="er-field"><label class="er-label">Capture method</label><select class="er-select" name="capture_method" required>'+choices(methods,capture)+'</select></div><div class="er-field"><label class="er-label">Confidentiality</label><select class="er-select" name="confidentiality">'+choices(confidentialities,confidentiality)+'</select></div><div class="er-field full"><label class="er-label">Statement / response</label><textarea class="er-textarea" name="body_text" placeholder="Record what the participant said. Leave blank only for declined, no response, or not required.">'+esc(st.body_text||'')+'</textarea></div><div class="er-field full"><label class="er-label">HR summary / context (optional)</label><textarea class="er-textarea" name="summary" placeholder="Example: Captured during an HR meeting on the same day.">'+esc(st.summary||'')+'</textarea></div></div><div class="er-help">The audit trail identifies the authenticated HR user as the recorder. Participant self-service remains optional and is never presented as the source of an HR-recorded statement.</div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-statement>'+(editing?'Save Changes':'Add Statement')+'</button>');var selector=modalBody.querySelector('[data-statement-participant]'),manual=modalBody.querySelector('[data-manual-statement-person]'),manualName=modalBody.querySelector('[data-manual-person-name]');if(selector&&manual&&manualName){selector.addEventListener('change',function(){var show=selector.value==='manual';manual.hidden=!show;manualName.required=show;});}}

function contactModal(){var ps=(state.workspace&&state.workspace.participants)||[];openModal('Record Contact Attempt','<form class="er-form" data-contact-form><div class="er-form-grid"><div class="er-field"><label class="er-label">Participant</label><select class="er-select" name="recipient_participant_id"><option value="">External / other</option>'+ps.map(function(p){return '<option value="'+Number(p.id)+'">'+esc(p.participant_name||p.display_name||'Participant')+'</option>';}).join('')+'</select></div><div class="er-field"><label class="er-label">External recipient</label><input class="er-input" name="recipient_label" placeholder="Use only if no participant selected"></div><div class="er-field"><label class="er-label">Method</label><select class="er-select" name="method"><option value="phone">Phone</option><option value="email">Email</option><option value="in_person">In person</option><option value="message">Message</option><option value="other">Other</option></select></div><div class="er-field"><label class="er-label">Result</label><select class="er-select" name="result_code"><option value="reached">Reached</option><option value="no_response">No response</option><option value="left_message">Left message</option><option value="refused">Refused</option><option value="other">Other</option></select></div><div class="er-field full"><label class="er-label">Notes</label><textarea class="er-textarea" name="notes"></textarea></div></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-contact>Save Contact</button>');}
function addActionModal(){openModal('Add Corrective Action','<form class="er-form" data-action-form><div class="er-field"><label class="er-label">Action</label><select class="er-select" name="action_code" data-action-code required><option value="">Choose action</option>'+optionList(genericActionOptions(),'')+'</select></div><div class="er-field"><label class="er-label">Action label</label><input class="er-input" name="action_label" required></div><div class="er-field"><label class="er-label">Due date (optional)</label><input class="er-input" type="datetime-local" name="due_at"></div><div class="er-field"><label class="er-label">Notes</label><textarea class="er-textarea" name="notes"></textarea></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-action>Add Action</button>');var sel=modalBody.querySelector('[data-action-code]'),label=modalBody.querySelector('[name=action_label]');if(sel&&label){sel.addEventListener('change',function(){var opt=sel.options[sel.selectedIndex];if(opt&&(!label.value||label.dataset.auto==='1')){label.value=opt.text;label.dataset.auto='1';}});label.addEventListener('input',function(){label.dataset.auto='0';});}}
function warningModal(id){openModal('Issue Warning','<form class="er-form" data-warning-form><input type="hidden" name="action_id" value="'+Number(id)+'"><div class="er-field"><label class="er-label">Warning message</label><textarea class="er-textarea" name="warning_message" required></textarea></div><div class="er-field"><label class="er-label">Policy reference (optional)</label><input class="er-input" name="policy_reference"></div><div class="er-help">In the simplified flow, HR completes the corrective action when the warning is issued. Employee acknowledgement remains an optional receipt record.</div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-warning>Issue Warning</button>');}
function warningReceiptModal(id){openModal('Record Warning Receipt Outcome','<form class="er-form" data-warning-receipt-form><input type="hidden" name="action_id" value="'+Number(id)+'"><div class="er-field"><label class="er-label">Receipt outcome</label><select class="er-select" name="receipt_outcome" required><option value="acknowledged">Acknowledged / received</option><option value="documented_delivery">HR documented delivery</option><option value="declined">Declined to acknowledge</option><option value="no_response">No response</option><option value="not_required">Acknowledgement not required</option></select></div><div class="er-field"><label class="er-label">HR note (optional)</label><textarea class="er-textarea" name="receipt_note" placeholder="Record how HR confirmed this outcome."></textarea></div><div class="er-help">This records HR\'s observed receipt outcome. It does not impersonate the employee and it never blocks case progression.</div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-warning-receipt>Save Receipt Outcome</button>');}
function selfStatementModal(id){openModal('Submit Statement','<form class="er-form" data-self-statement-form><input type="hidden" name="statement_id" value="'+Number(id)+'"><div class="er-field"><label class="er-label">Your statement</label><textarea class="er-textarea" name="body_text" required placeholder="Provide the information requested by Employee Relations."></textarea></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-self-statement>Submit Statement</button>');}
function selfWarningModal(id){openModal('Acknowledge Warning Receipt','<form class="er-form" data-self-warning-form><input type="hidden" name="action_id" value="'+Number(id)+'"><div class="er-field"><label class="er-label">Acknowledgement note (optional)</label><textarea class="er-textarea" name="acknowledgement_note" placeholder="Acknowledgement confirms receipt only; it does not mean agreement."></textarea></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-self-warning>Acknowledge Receipt</button>');}
function reasonModal(title,action,placeholder){openModal(title,'<form class="er-form" data-reason-form data-reason-action="'+esc(action)+'"><div class="er-field"><label class="er-label">Reason</label><textarea class="er-textarea" name="reason" required placeholder="'+esc(placeholder||'Enter reason')+'"></textarea></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-reason>Continue</button>');}
function exitReferralModal(){openModal('Create Exit Referral','<form class="er-form" data-exit-form><div class="er-form-grid"><div class="er-field"><label class="er-label">Exit type</label><select class="er-select" name="exit_type"><option value="termination">Termination</option><option value="dismissal">Dismissal</option><option value="absconding">Absconding</option></select></div><div class="er-field"><label class="er-label">Last working date</label><input class="er-input" type="date" name="requested_last_working_date" required></div><div class="er-field full"><label class="er-label">HR note</label><textarea class="er-textarea" name="notes"></textarea></div></div></form>','<button class="er-btn" data-er-modal-close>Cancel</button><button class="er-btn primary" data-submit-exit>Create Exit Referral</button>');}
function formObj(form){var fd=new FormData(form),o={};fd.forEach(function(v,k){if(Object.prototype.hasOwnProperty.call(o,k)){if(!Array.isArray(o[k]))o[k]=[o[k]];o[k].push(v);}else{o[k]=v;}});return o;}
async function refreshWorkspace(){await loadWorkspace(state.selectedId);if(state.fullCase)renderCase();else renderPreview();}
root.addEventListener('click',async function(ev){var submit=ev.target.closest('[data-submit-statement]');if(!submit)return;ev.preventDefault();ev.stopImmediatePropagation();if(submit.disabled)return;submit.disabled=true;try{var form=modalBody.querySelector('[data-statement-form]'),sf=formObj(form);if(sf.participant_id==='manual')sf.participant_id=0;sf.case_id=state.selectedId;var editing=Number(sf.statement_id||0)>0;await post(E.statementRecord,sf);closeModal();toast(editing?'Statement changes saved.':'Statement added by HR.','success');await refreshWorkspace();}catch(e){submit.disabled=false;toast(e.message||'Unable to save the statement.','error');}},true);
root.addEventListener('click',async function(ev){var view=ev.target.closest('[data-view-statement]'),edit=ev.target.closest('[data-edit-statement]');if(!view&&!edit)return;ev.preventDefault();ev.stopImmediatePropagation();try{var id=Number((edit||view).getAttribute(edit?'data-edit-statement':'data-view-statement')),sd=await get(E.statementDetail,{case_id:state.selectedId,statement_id:id}),st=sd.statement||{};if(edit){statementModal(st);return;}var canEdit=Number(st.editable)===1&&state.caps.can_investigate&&['investigation','awaiting_response','decision_pending'].indexOf(String((state.workspace&&state.workspace.case&&state.workspace.case.status)||''))>=0;openModal('Statement Detail','<div class="er-review-detail-list">'+detailItem('Participant',(st.participant_name||human(st.statement_type||'statement'))+' · '+human(st.participant_role||st.statement_type||'participant'))+detailItem('Outcome / confirmation',human(st.statement_outcome||st.status||'recorded')+' · '+human(st.confirmation_state||st.statement_outcome||st.status||'recorded'))+detailItem('Capture method',human(st.capture_method||'not recorded'))+detailItem('Recorded by',(st.source_label||'Participant workflow')+(st.recorded_by_name?' · '+st.recorded_by_name:''))+detailItem('Recorded date / time',fmtDateTime(st.recorded_at||st.submitted_at))+detailItem('HR summary',st.summary||'—')+detailItem('Statement / response',st.body_text||'No statement text recorded for this outcome.')+'</div>','<button class="er-btn" data-er-modal-close>Close</button>'+(canEdit?'<button class="er-btn primary" data-edit-statement="'+Number(st.id)+'">Edit Statement</button>':''));}catch(e){toast(e.message||'Unable to load the statement.','error');}},true);
root.addEventListener('click',async function(ev){var t=ev.target.closest('button,[data-open-case],[data-select-case]');if(!t)return;try{
if(t.matches('[data-er-modal-close]')){closeModal();return;}if(t.matches('[data-review-section]')){reviewSectionModal(t.getAttribute('data-review-section'));return;}if(t.matches('[data-add-review-note]')){reviewNoteModal();return;}if(t.matches('[data-er-new]')){createCaseModal();return;}if(t.matches('[data-er-refresh]')){setBusy(true);await renderRoute();setBusy(false);return;}if(t.matches('[data-go-cases]')){state.route='hr-cases-cases';state.fullCase=false;await renderRoute();return;}if(t.matches('[data-open-case]')){state.route='hr-cases-cases';state.selectedId=Number(t.getAttribute('data-open-case'));state.fullCase=true;await renderRoute();return;}if(t.matches('[data-select-case]')){state.selectedId=Number(t.getAttribute('data-select-case'));await loadWorkspace(state.selectedId);content.querySelectorAll('[data-select-case]').forEach(function(x){x.classList.toggle('selected',Number(x.getAttribute('data-select-case'))===state.selectedId);});renderPreview();return;}if(t.matches('[data-full-case]')){state.selectedId=Number(t.getAttribute('data-full-case'));state.fullCase=true;state.caseTab='review';await renderRoute();return;}if(t.matches('[data-back-cases]')){state.fullCase=false;await renderCases();return;}if(t.matches('[data-stage]')){state.stage=t.getAttribute('data-stage');state.selectedId=0;await renderCases();return;}if(t.matches('[data-case-tab]')){state.caseTab=t.getAttribute('data-case-tab');renderCase();return;}if(t.matches('[data-start-review]')){await post(E.startReview,{case_id:Number(t.getAttribute('data-start-review'))});toast('Review started.','success');state.selectedId=Number(t.getAttribute('data-start-review'));await refreshWorkspace();return;}if(t.matches('[data-add-participant]')){participantModal();return;}if(t.matches('[data-add-evidence]')){evidenceModal();return;}if(t.matches('[data-request-statement]')||t.matches('[data-record-statement]')){statementModal();return;}if(t.matches('[data-add-contact]')){contactModal();return;}if(t.matches('[data-record-finding]')){recordFindingModal();return;}if(t.matches('[data-add-action]')){addActionModal();return;}if(t.matches('[data-issue-warning]')){warningModal(Number(t.getAttribute('data-issue-warning')));return;}if(t.matches('[data-warning-receipt]')){warningReceiptModal(Number(t.getAttribute('data-warning-receipt')));return;}if(t.matches('[data-action-status]')){var target=t.getAttribute('data-target');if(target==='cancelled'){reasonModal('Cancel Corrective Action','cancel-action:'+t.getAttribute('data-action-status'),'Why is this action being cancelled?');return;}await post(E.actionUpdate,{case_id:state.selectedId,action_id:Number(t.getAttribute('data-action-status')),target_status:target});toast('Corrective action updated.','success');await refreshWorkspace();return;}if(t.matches('[data-refer-pip]')){await post(E.referPip,{case_id:state.selectedId,notes:'PIP coordination recorded from simplified ER workflow.'});toast('PIP referral recorded.','success');await refreshWorkspace();return;}if(t.matches('[data-refer-exit]')){exitReferralModal();return;}if(t.matches('[data-resolve-close]')){var c=state.workspace.case;var a=await post(E.transition,{case_id:state.selectedId,target_status:'resolved',reason:'HR review, decision and required actions completed.',expected_version:Number(c.version_no||0)});var rc=a.case||{};await post(E.transition,{case_id:state.selectedId,target_status:'closed',reason:'Employee Relations case closed after resolution.',expected_version:Number(rc.version_no||0)});toast('Case resolved and closed.','success');await refreshWorkspace();return;}if(t.matches('[data-close-case]')){await post(E.transition,{case_id:state.selectedId,target_status:'closed',reason:'Employee Relations case closed.',expected_version:Number((state.workspace.case||{}).version_no||0)});toast('Case closed.','success');await refreshWorkspace();return;}if(t.matches('[data-hold-case]')){reasonModal('Put Case On Hold','hold','Why is this case being placed on hold?');return;}if(t.matches('[data-resume-case]')){await post(E.transition,{case_id:state.selectedId,resume:1,reason:'HR review resumed.',expected_version:Number((state.workspace.case||{}).version_no||0)});toast('Case resumed.','success');await refreshWorkspace();return;}if(t.matches('[data-self-statement]')){selfStatementModal(Number(t.getAttribute('data-self-statement')));return;}if(t.matches('[data-self-warning]')){selfWarningModal(Number(t.getAttribute('data-self-warning')));return;}if(t.matches('[data-submit-self-statement]')){var ss=formObj(modalBody.querySelector('[data-self-statement-form]'));ss.case_id=state.selectedId;await post(E.statementSubmit,ss);closeModal();toast('Statement submitted.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-self-warning]')){var sw=formObj(modalBody.querySelector('[data-self-warning-form]'));sw.case_id=state.selectedId;await post(E.warningAck,sw);closeModal();toast('Warning receipt acknowledged.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-create]')){var f=modalBody.querySelector('[data-create-case-form]'),o=formObj(f);var d=await post(E.create,o),c=d.case||{};closeModal();state.route='hr-cases-cases';state.selectedId=Number(c.id||0);state.fullCase=!!c.id;state.caseTab='review';await renderRoute();toast(Number(d.review_started||0)===1?'ER Case created and opened in Review.':'ER Case created.','success');return;}if(t.matches('[data-submit-finding]')){var ff=formObj(modalBody.querySelector('[data-finding-form]'));ff.case_id=state.selectedId;ff.no_additional_material_required=ff.no_additional_material_required?1:0;await post(E.findings,ff);closeModal();state.caseTab='resolution';toast('Finding saved. Continue in Resolution.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-participant]')){var pf=formObj(modalBody.querySelector('[data-participant-form]'));pf.case_id=state.selectedId;if(!Number(pf.user_id||0))throw new Error('Choose an employee.');await post(E.participantAdd,pf);closeModal();toast('Person added.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-review-note]')){var nf=formObj(modalBody.querySelector('[data-review-note-form]'));nf.case_id=state.selectedId;await post(E.evidence,nf);closeModal();toast('Investigation note saved.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-evidence]')){var ef=modalBody.querySelector('[data-evidence-form]'),fd=new FormData(ef);fd.append('case_id',String(state.selectedId));await request(E.evidence,{method:'POST',body:fd});closeModal();toast('Evidence saved.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-contact]')){var cf=formObj(modalBody.querySelector('[data-contact-form]'));cf.case_id=state.selectedId;await post(E.contact,cf);closeModal();toast('Contact attempt recorded.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-action]')){var af=formObj(modalBody.querySelector('[data-action-form]'));af.case_id=state.selectedId;await post(E.actions,af);closeModal();toast('Corrective action added.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-warning]')){var wf=formObj(modalBody.querySelector('[data-warning-form]'));wf.case_id=state.selectedId;await post(E.warningIssue,wf);closeModal();toast('Warning issued.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-warning-receipt]')){var wr=formObj(modalBody.querySelector('[data-warning-receipt-form]'));wr.case_id=state.selectedId;await post(E.warningReceipt,wr);closeModal();toast('Warning receipt outcome recorded by HR.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-exit]')){var xf=formObj(modalBody.querySelector('[data-exit-form]'));xf.case_id=state.selectedId;await post(E.referExit,xf);closeModal();toast('Exit referral created.','success');await refreshWorkspace();return;}if(t.matches('[data-submit-reason]')){var rf=modalBody.querySelector('[data-reason-form]'),ro=formObj(rf),kind=rf.getAttribute('data-reason-action')||'';if(kind==='hold'){await post(E.transition,{case_id:state.selectedId,target_status:'on_hold',reason:ro.reason,expected_version:Number((state.workspace.case||{}).version_no||0)});}else if(kind.indexOf('cancel-action:')===0){await post(E.actionUpdate,{case_id:state.selectedId,action_id:Number(kind.split(':')[1]),target_status:'cancelled',notes:ro.reason});}closeModal();toast('Update saved.','success');await refreshWorkspace();return;}
}catch(e){setBusy(false);toast(e.message||'Unable to complete the action.','error');}});
root.addEventListener('submit',async function(ev){if(ev.target.matches('[data-decision-form]')){ev.preventDefault();try{var o=formObj(ev.target);o.case_id=state.selectedId;var notes=String(o.decision_notes||'').trim();if(notes){o.decision_summary=String(o.decision_summary||'').trim()+(String(o.decision_summary||'').trim()?'\n\n':'')+notes;}delete o.decision_notes;await post(E.decisionFinalize,o);toast('HR decision confirmed. Actions are ready.','success');state.caseTab='resolution';await refreshWorkspace();}catch(e){toast(e.message,'error');}}});
var searchTimer;root.addEventListener('input',function(ev){if(ev.target.matches('[data-case-search]')){clearTimeout(searchTimer);searchTimer=setTimeout(async function(){state.search=ev.target.value.trim();state.selectedId=0;await renderCases();},280);}});root.addEventListener('change',async function(ev){if(ev.target.matches('[data-case-severity]')){state.severity=ev.target.value;state.selectedId=0;await renderCases();}});
modal.addEventListener('click',function(ev){if(ev.target===modal)closeModal();});
document.addEventListener('keydown',function(ev){if(ev.key==='Escape'&&modal.classList.contains('show')){ev.preventDefault();closeModal();}});
init();
})();
</script>
</section>

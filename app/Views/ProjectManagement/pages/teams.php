<section class="pm-ui-page pm-teams-page" data-pm-page-root="teams">
    <style>
        .pm-teams-page{min-width:0}
        .pm-teams-page .pm-teams-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:14px}
        .pm-teams-page .pm-teams-head-copy{max-width:760px}
        .pm-teams-page .pm-teams-actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}
        .pm-teams-page .pm-team-toolbar{display:grid;grid-template-columns:minmax(220px,1.35fr) minmax(150px,.7fr) minmax(150px,.7fr) minmax(150px,.7fr) auto;gap:8px;padding:12px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);margin-bottom:12px}
        .pm-teams-page .pm-team-status-tabs{display:flex;align-items:center;gap:4px;flex-wrap:wrap;margin-bottom:12px}
        .pm-teams-page .pm-team-status-tab{border:0;background:transparent;color:var(--pm-muted);font:inherit;font-size:12px;font-weight:650;padding:7px 10px;border-radius:var(--pm-radius-control);cursor:pointer;display:inline-flex;align-items:center;gap:6px}
        .pm-teams-page .pm-team-status-tab:hover{background:var(--pm-surface-soft);color:var(--pm-text)}
        .pm-teams-page .pm-team-status-tab.pm-is-active{background:var(--pm-primary-soft);color:var(--pm-primary)}
        .pm-teams-page .pm-team-status-count{min-width:20px;height:20px;padding:0 6px;border:1px solid var(--pm-border);border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:10px;background:var(--pm-surface)}
        .pm-teams-page .pm-team-layout{display:grid;grid-template-columns:minmax(340px,430px) minmax(0,1fr);gap:12px;align-items:start;min-width:0}
        .pm-teams-page .pm-team-panel{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden;min-width:0}
        .pm-teams-page .pm-team-directory{position:sticky;top:0}
        .pm-teams-page .pm-team-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 13px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface-soft)}
        .pm-teams-page .pm-team-panel-head h2,.pm-teams-page .pm-team-panel-head h3{margin:0;color:var(--pm-text);font-size:14px;font-weight:700}
        .pm-teams-page .pm-team-panel-head p{margin:3px 0 0;color:var(--pm-muted);font-size:11px}
        .pm-teams-page .pm-team-directory-list{display:grid;max-height:calc(100vh - 310px);overflow:auto;min-height:390px}
        .pm-teams-page .pm-team-directory-row{display:grid;grid-template-columns:38px minmax(0,1fr);gap:10px;padding:11px 12px;border:0;border-bottom:1px solid var(--pm-border);background:var(--pm-surface);text-align:left;font:inherit;cursor:pointer;width:100%;color:var(--pm-text)}
        .pm-teams-page .pm-team-directory-row:hover{background:var(--pm-surface-soft)}
        .pm-teams-page .pm-team-directory-row.pm-is-selected{background:var(--pm-primary-soft);box-shadow:inset 3px 0 0 var(--pm-primary)}
        .pm-teams-page .pm-team-avatar{width:38px;height:38px;border-radius:8px;background:var(--pm-primary-soft);color:var(--pm-primary);display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:750;letter-spacing:.02em;flex:0 0 auto}
        .pm-teams-page .pm-team-avatar.pm-team-avatar-lg{width:44px;height:44px;font-size:14px}
        .pm-teams-page .pm-team-row-main{min-width:0;display:grid;gap:7px}
        .pm-teams-page .pm-team-row-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px}
        .pm-teams-page .pm-team-row-title{min-width:0}
        .pm-teams-page .pm-team-row-title strong{display:block;font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-teams-page .pm-team-row-title small{display:block;color:var(--pm-muted);font-size:11px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-teams-page .pm-team-row-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
        .pm-teams-page .pm-team-row-metric{font-size:10px;color:var(--pm-muted)}
        .pm-teams-page .pm-team-row-metric strong{display:block;font-size:12px;color:var(--pm-text);margin-top:1px;font-weight:700}
        .pm-teams-page .pm-team-row-metric.pm-is-danger strong{color:var(--pm-danger)}
        .pm-teams-page .pm-avatar-stack{display:flex;align-items:center;min-height:22px}
        .pm-teams-page .pm-mini-avatar{width:22px;height:22px;margin-left:-5px;border:2px solid var(--pm-surface);border-radius:50%;background:var(--pm-surface-soft);color:var(--pm-text);display:inline-flex;align-items:center;justify-content:center;font-size:8px;font-weight:750}
        .pm-teams-page .pm-mini-avatar:first-child{margin-left:0}
        .pm-teams-page .pm-mini-avatar.pm-more{background:var(--pm-primary-soft);color:var(--pm-primary)}
        .pm-teams-page .pm-team-workspace{min-height:610px}
        .pm-teams-page .pm-team-workspace-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:14px 16px;border-bottom:1px solid var(--pm-border)}
        .pm-teams-page .pm-team-identity{display:flex;gap:11px;align-items:center;min-width:0}
        .pm-teams-page .pm-team-identity-copy{min-width:0}
        .pm-teams-page .pm-team-identity-line{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
        .pm-teams-page .pm-team-identity-line h2{margin:0;font-size:18px;font-weight:750;color:var(--pm-text)}
        .pm-teams-page .pm-team-identity-copy p{margin:4px 0 0;color:var(--pm-muted);font-size:12px}
        .pm-teams-page .pm-team-head-actions{display:flex;gap:7px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
        .pm-teams-page .pm-team-workspace-tabs{display:flex;align-items:center;gap:2px;padding:0 12px;border-bottom:1px solid var(--pm-border);overflow-x:auto}
        .pm-teams-page .pm-team-workspace-tab{border:0;border-bottom:2px solid transparent;background:transparent;color:var(--pm-muted);font:inherit;font-size:12px;font-weight:650;padding:11px 10px 9px;cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:6px}
        .pm-teams-page .pm-team-workspace-tab:hover{color:var(--pm-text)}
        .pm-teams-page .pm-team-workspace-tab.pm-is-active{color:var(--pm-primary);border-bottom-color:var(--pm-primary)}
        .pm-teams-page .pm-tab-count{min-width:20px;height:18px;padding:0 5px;border-radius:9px;background:var(--pm-surface-soft);color:var(--pm-muted);display:inline-flex;align-items:center;justify-content:center;font-size:10px}
        .pm-teams-page .pm-team-workspace-body{padding:14px;min-height:490px}
        .pm-teams-page .pm-team-overview-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(260px,.8fr);gap:12px}
        .pm-teams-page .pm-team-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;grid-column:1/-1}
        .pm-teams-page .pm-team-stat{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);padding:11px 12px;min-width:0;text-align:left;font:inherit;cursor:pointer}
        .pm-teams-page .pm-team-stat span{display:block;color:var(--pm-muted);font-size:10px;font-weight:650;text-transform:uppercase;letter-spacing:.04em}
        .pm-teams-page .pm-team-stat strong{display:block;margin-top:5px;color:var(--pm-text);font-size:21px;font-weight:750}
        .pm-teams-page .pm-team-stat.pm-is-danger strong{color:var(--pm-danger)}
        .pm-teams-page .pm-team-section{border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden;min-width:0}
        .pm-teams-page .pm-team-section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface-soft)}
        .pm-teams-page .pm-team-section-head strong{font-size:12px;color:var(--pm-text);font-weight:700}
        .pm-teams-page .pm-team-section-head small{font-size:10px;color:var(--pm-muted)}
        .pm-teams-page .pm-team-section-body{padding:11px 12px}
        .pm-teams-page .pm-team-description{font-size:12px;line-height:1.55;color:var(--pm-muted);margin:0}
        .pm-teams-page .pm-work-snapshot{display:grid;gap:8px}
        .pm-teams-page .pm-work-snapshot-row{display:grid;grid-template-columns:minmax(92px,1fr) minmax(80px,2fr) auto;gap:8px;align-items:center;font-size:11px}
        .pm-teams-page .pm-work-snapshot-label{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--pm-text)}
        .pm-teams-page .pm-work-snapshot-bar{height:6px;border-radius:3px;background:var(--pm-surface-soft);overflow:hidden}
        .pm-teams-page .pm-work-snapshot-fill{height:100%;background:var(--pm-primary);border-radius:3px;min-width:2px}
        .pm-teams-page .pm-team-list{display:grid;gap:7px}
        .pm-teams-page .pm-team-list-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;padding:9px 10px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);width:100%;text-align:left;font:inherit;color:inherit}
        .pm-teams-page .pm-team-list-row strong{display:block;color:var(--pm-text);font-size:12px;font-weight:700}
        .pm-teams-page .pm-team-list-row small{display:block;color:var(--pm-muted);font-size:10px;margin-top:2px;line-height:1.35}
        .pm-teams-page .pm-team-inline-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap;justify-content:flex-end}
        .pm-teams-page .pm-team-inline-actions select{min-height:34px;padding:6px 30px 6px 9px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);color:var(--pm-text);font:inherit;font-size:11px}
        .pm-teams-page .pm-team-member-toolbar,.pm-teams-page .pm-team-work-toolbar{display:flex;align-items:flex-end;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px}
        .pm-teams-page .pm-team-member-add{display:flex;gap:7px;align-items:center;flex-wrap:wrap}
        .pm-teams-page .pm-team-member-add select{min-width:220px}
        .pm-teams-page .pm-team-data-table-wrap{overflow:auto;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card)}
        .pm-teams-page .pm-team-data-table{width:100%;border-collapse:collapse;min-width:720px}
        .pm-teams-page .pm-team-data-table th,.pm-teams-page .pm-team-data-table td{padding:10px 11px;border-bottom:1px solid var(--pm-border);text-align:left;vertical-align:middle;font-size:11px}
        .pm-teams-page .pm-team-data-table th{background:var(--pm-surface-soft);color:var(--pm-muted);font-size:10px;text-transform:uppercase;letter-spacing:.04em;font-weight:700}
        .pm-teams-page .pm-team-data-table tbody tr:last-child td{border-bottom:0}
        .pm-teams-page .pm-team-data-table tbody tr[data-team-open-work]{cursor:pointer}
        .pm-teams-page .pm-team-data-table tbody tr[data-team-open-work]:hover td{background:var(--pm-surface-soft)}
        .pm-teams-page .pm-member-cell{display:flex;align-items:center;gap:8px;min-width:160px}
        .pm-teams-page .pm-member-avatar{width:30px;height:30px;border-radius:50%;background:var(--pm-surface-soft);border:1px solid var(--pm-border);display:inline-flex;align-items:center;justify-content:center;font-size:9px;font-weight:750;flex:0 0 auto}
        .pm-teams-page .pm-member-cell strong{display:block;font-size:11px;color:var(--pm-text)}
        .pm-teams-page .pm-member-cell small{display:block;font-size:10px;color:var(--pm-muted);margin-top:1px}
        .pm-teams-page .pm-team-project-assignment{display:grid;gap:9px;padding:10px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface-soft);margin-bottom:10px}
        .pm-teams-page .pm-team-member-picker{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
        .pm-teams-page .pm-team-member-pick{display:flex;align-items:flex-start;gap:7px;padding:7px 8px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface)}
        .pm-teams-page .pm-team-member-pick input{margin-top:2px}
        .pm-teams-page .pm-team-member-pick strong{display:block;color:var(--pm-text);font-size:11px}
        .pm-teams-page .pm-team-member-pick small{display:block;color:var(--pm-muted);font-size:10px;margin-top:1px}
        .pm-teams-page .pm-team-activity{display:grid}
        .pm-teams-page .pm-team-activity-row{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:9px;align-items:start;padding:10px 0;border-bottom:1px solid var(--pm-border)}
        .pm-teams-page .pm-team-activity-row:last-child{border-bottom:0}
        .pm-teams-page .pm-team-activity-icon{width:28px;height:28px;border-radius:50%;background:var(--pm-surface-soft);display:inline-flex;align-items:center;justify-content:center;color:var(--pm-muted)}
        .pm-teams-page .pm-team-activity-copy strong{display:block;font-size:11px;color:var(--pm-text)}
        .pm-teams-page .pm-team-activity-copy small{display:block;font-size:10px;color:var(--pm-muted);margin-top:2px}
        .pm-teams-page .pm-team-activity-time{font-size:10px;color:var(--pm-muted);white-space:nowrap}
        .pm-teams-page .pm-team-form{display:grid;gap:11px;padding:14px}
        .pm-teams-page .pm-team-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}
        .pm-teams-page .pm-team-form[hidden]{display:none}
        .pm-teams-page .pm-team-empty{padding:34px 18px;color:var(--pm-muted);text-align:center;font-size:12px}
        .pm-teams-page .pm-team-empty strong{display:block;color:var(--pm-text);margin-bottom:4px;font-size:13px}
        .pm-teams-page .pm-overdue{color:var(--pm-danger);font-weight:700}
        .pm-teams-page .pm-blocked{color:var(--pm-warning);font-weight:700}
        .pm-teams-page .pm-team-notice{display:flex;align-items:flex-start;gap:9px;padding:10px 11px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface-soft);margin-bottom:10px;color:var(--pm-muted);font-size:11px;line-height:1.45}
        .pm-teams-page .pm-team-notice i{width:16px;height:16px;flex:0 0 auto;margin-top:1px}
        .pm-teams-page .pm-team-notice.pm-is-warning{border-color:color-mix(in srgb,var(--pm-warning) 45%,var(--pm-border));background:color-mix(in srgb,var(--pm-warning) 8%,var(--pm-surface));color:var(--pm-text)}
        .pm-teams-page .pm-team-notice.pm-is-danger{border-color:color-mix(in srgb,var(--pm-danger) 45%,var(--pm-border));background:color-mix(in srgb,var(--pm-danger) 7%,var(--pm-surface));color:var(--pm-text)}
        .pm-teams-page .pm-team-tab-toolbar{display:flex;align-items:flex-end;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:10px;padding:9px 10px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface-soft)}
        .pm-teams-page .pm-team-tab-filters{display:flex;gap:7px;align-items:flex-end;flex-wrap:wrap;min-width:0}
        .pm-teams-page .pm-team-tab-filters .pm-field{min-width:140px;margin:0}
        .pm-teams-page .pm-team-tab-filters .pm-field.pm-grow{min-width:210px;flex:1 1 230px}
        .pm-teams-page .pm-team-tab-summary{font-size:10px;color:var(--pm-muted);white-space:nowrap}
        .pm-teams-page .pm-team-workload{display:flex;align-items:center;gap:7px;min-width:115px}
        .pm-teams-page .pm-team-workload-bar{width:64px;height:6px;border-radius:3px;background:var(--pm-surface-soft);overflow:hidden}
        .pm-teams-page .pm-team-workload-fill{height:100%;background:var(--pm-primary);border-radius:3px}
        .pm-teams-page .pm-team-project-meta{display:flex;gap:5px;align-items:center;flex-wrap:wrap;margin-top:4px}
        .pm-teams-page .pm-team-project-progress{display:flex;align-items:center;gap:7px;min-width:120px}
        .pm-teams-page .pm-team-project-progress-bar{width:68px;height:6px;border-radius:3px;background:var(--pm-surface-soft);overflow:hidden}
        .pm-teams-page .pm-team-project-progress-fill{height:100%;background:var(--pm-primary);border-radius:3px}
        .pm-teams-page .pm-team-activity-day{padding:9px 0 5px;color:var(--pm-muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
        .pm-teams-page .pm-team-empty-actions{display:flex;justify-content:center;gap:7px;flex-wrap:wrap;margin-top:10px}
        .pm-teams-page .pm-team-skeleton{display:grid;gap:10px;padding:16px}
        .pm-teams-page .pm-team-skeleton-line{height:12px;border-radius:4px;background:var(--pm-surface-soft);animation:pmTeamPulse 1.35s ease-in-out infinite}
        .pm-teams-page .pm-team-skeleton-line:nth-child(2){width:82%}.pm-teams-page .pm-team-skeleton-line:nth-child(3){width:64%}.pm-teams-page .pm-team-skeleton-line:nth-child(4){width:92%}
        @keyframes pmTeamPulse{0%,100%{opacity:.55}50%{opacity:1}}
        .pm-teams-page tr[hidden]{display:none}
        @media(max-width:1240px){.pm-teams-page .pm-team-toolbar{grid-template-columns:minmax(220px,1fr) repeat(2,minmax(140px,.7fr));}.pm-teams-page .pm-team-toolbar .pm-field:nth-child(4){display:none}.pm-teams-page .pm-team-layout{grid-template-columns:minmax(320px,390px) minmax(0,1fr)}.pm-teams-page .pm-team-stat-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:980px){.pm-teams-page .pm-team-layout{grid-template-columns:1fr}.pm-teams-page .pm-team-directory{position:relative}.pm-teams-page .pm-team-directory-list{max-height:380px;min-height:0}.pm-teams-page .pm-team-overview-grid{grid-template-columns:1fr}}
        @media(max-width:760px){.pm-teams-page .pm-teams-head{flex-direction:column}.pm-teams-page .pm-teams-actions{justify-content:flex-start}.pm-teams-page .pm-team-toolbar{grid-template-columns:1fr 1fr}.pm-teams-page .pm-team-toolbar .pm-field:nth-child(4){display:block}.pm-teams-page .pm-team-workspace-head{flex-direction:column}.pm-teams-page .pm-team-head-actions{justify-content:flex-start}.pm-teams-page .pm-team-stat-grid,.pm-teams-page .pm-team-form-grid,.pm-teams-page .pm-team-member-picker{grid-template-columns:1fr 1fr}}
        @media(max-width:520px){.pm-teams-page .pm-team-toolbar,.pm-teams-page .pm-team-stat-grid,.pm-teams-page .pm-team-form-grid,.pm-teams-page .pm-team-member-picker{grid-template-columns:1fr}.pm-teams-page .pm-team-row-metrics{grid-template-columns:repeat(3,1fr)}}
    
        /* Teams Phase 3 - Workload & Capacity */
        .pm-team-capacity-toolbar{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:12px;padding:15px 16px;border:1px solid var(--pm-team-line);border-radius:12px;background:linear-gradient(180deg,#fff,#fafbff)}
        .pm-team-capacity-toolbar h3{margin:4px 0 3px;font-size:17px;color:var(--pm-team-ink)}
        .pm-team-capacity-toolbar p{margin:0;max-width:720px;font-size:10px;line-height:1.5;color:var(--pm-team-muted)}
        .pm-team-eyebrow{font-size:8px;letter-spacing:.09em;font-weight:800;color:var(--pm-primary)}
        .pm-team-capacity-week-actions{display:flex;align-items:center;gap:6px;flex:0 0 auto}
        .pm-team-capacity-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin-bottom:12px}
        .pm-team-capacity-summary article{padding:12px 13px;border:1px solid var(--pm-team-line);border-radius:11px;background:#fff;min-width:0}
        .pm-team-capacity-summary article>span{display:block;font-size:8px;letter-spacing:.055em;text-transform:uppercase;font-weight:800;color:var(--pm-team-muted)}
        .pm-team-capacity-summary article>strong{display:block;margin-top:6px;font-size:21px;color:var(--pm-team-ink)}
        .pm-team-capacity-summary article>small{display:block;margin-top:3px;font-size:9px;color:var(--pm-team-muted)}
        .pm-team-capacity-summary article.pm-is-danger{background:#fff7f7;border-color:#f1caca}
        .pm-team-capacity-summary article.pm-is-warning{background:#fffbf2;border-color:#ead7a5}
        .pm-team-capacity-legend{display:flex;flex-wrap:wrap;gap:10px;font-size:8px;color:var(--pm-team-muted)}
        .pm-team-capacity-legend>span{display:flex;align-items:center;gap:4px}
        .pm-capacity-dot{display:inline-block;width:7px;height:7px;border-radius:50%}
        .pm-capacity-available{background:#3b82f6!important}.pm-capacity-balanced{background:#22a06b!important}.pm-capacity-high{background:#d99a24!important}.pm-capacity-overloaded{background:#cf3f4f!important}
        .pm-team-capacity-table-wrap{overflow:auto}
        .pm-team-capacity-table{min-width:900px}
        .pm-team-capacity-member{display:flex;align-items:center;gap:8px;min-width:180px}
        .pm-team-capacity-member>span:last-child{display:flex;flex-direction:column;gap:2px}
        .pm-team-capacity-member strong{font-size:10px;color:var(--pm-team-ink)}
        .pm-team-capacity-member small,.pm-team-capacity-sub{display:block;margin-top:2px;font-size:8px;color:var(--pm-team-muted)}
        .pm-team-capacity-edit{display:flex;align-items:center;gap:4px;min-width:110px}
        .pm-team-capacity-edit input{width:68px;height:30px;border:1px solid var(--pm-team-line);border-radius:7px;padding:0 7px;background:#fff;color:var(--pm-team-ink);font:inherit}
        .pm-team-capacity-edit>span{font-size:9px;color:var(--pm-team-muted)}
        .pm-team-capacity-edit .pm-btn{width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center}
        .pm-team-capacity-util{min-width:160px}
        .pm-team-capacity-util-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px}
        .pm-team-capacity-util-head strong{font-size:10px;color:var(--pm-team-ink)}
        .pm-team-capacity-state{display:inline-flex;align-items:center;padding:3px 6px;border-radius:999px;font-size:8px;font-weight:800;background:#eef3ff;color:#3354a7}
        .pm-team-capacity-state.pm-capacity-balanced{background:#eaf7f0!important;color:#1e7650}.pm-team-capacity-state.pm-capacity-high{background:#fff4d8!important;color:#9a6712}.pm-team-capacity-state.pm-capacity-overloaded{background:#fdecef!important;color:#a8293a}
        .pm-team-capacity-track{display:block;height:7px;border-radius:999px;background:#edf0f3;overflow:hidden}
        .pm-team-capacity-fill{display:block;height:100%;border-radius:999px;transition:width .2s ease}
        .pm-team-capacity-signals{display:block;max-width:240px;line-height:1.4;color:var(--pm-team-muted)}
        .pm-team-capacity-lower{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(280px,.75fr);gap:10px;margin-top:10px}
        .pm-team-capacity-projects{display:flex;flex-direction:column;gap:7px}
        .pm-team-capacity-project{position:relative;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 14px;width:100%;padding:10px 11px;border:1px solid var(--pm-team-line);border-radius:9px;background:#fff;text-align:left;color:inherit;cursor:pointer;overflow:hidden}
        .pm-team-capacity-project:hover{border-color:#b8c5e8;background:#fbfcff}
        .pm-team-capacity-project>span:not(.pm-team-capacity-project-track){display:flex;flex-direction:column;gap:2px}
        .pm-team-capacity-project>span:nth-child(2){text-align:right}
        .pm-team-capacity-project strong{font-size:9px;color:var(--pm-team-ink)}
        .pm-team-capacity-project small{font-size:8px;color:var(--pm-team-muted)}
        .pm-team-capacity-project-track{grid-column:1/-1;display:block;height:4px;border-radius:999px;background:#edf0f3;overflow:hidden}
        .pm-team-capacity-project-track>span{display:block;height:100%;border-radius:999px;background:var(--pm-primary)}
        .pm-team-capacity-work .pm-team-tab-toolbar{margin-top:0}
        .pm-team-capacity-work>.pm-team-section{border:0;box-shadow:none}
        .pm-team-capacity-work>.pm-team-section>.pm-team-section-head{display:none}
        .pm-team-capacity-work>.pm-team-section>.pm-team-section-body{padding:0}
        @media(max-width:1380px){.pm-team-capacity-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.pm-team-capacity-lower{grid-template-columns:1fr}}
        @media(max-width:820px){.pm-team-capacity-toolbar{flex-direction:column}.pm-team-capacity-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pm-team-capacity-week-actions{width:100%}.pm-team-capacity-week-actions .pm-btn:nth-child(2){flex:1}}
        @media(max-width:520px){.pm-team-capacity-summary{grid-template-columns:1fr 1fr}.pm-team-capacity-summary article>strong{font-size:18px}.pm-team-capacity-legend{display:none}}
</style>

    <style>
        /* ================================================================
           Teams — Option A: Modern Card Layout
           Page-scoped UI layer. Keeps existing PMS APIs/workflows intact.
           ================================================================ */
        .pm-teams-page{
            --pm-team-ink:#14171c;
            --pm-team-muted:#697386;
            --pm-team-paper:#f5f7fb;
            --pm-team-panel:#fff;
            --pm-team-line:#dde3ee;
            --pm-team-blue:var(--pm-primary,#3f51b5);
            --pm-team-blue-soft:var(--pm-primary-soft,#eef1ff);
            --pm-team-green:#178a58;
            --pm-team-green-soft:#e9f8f1;
            --pm-team-amber:#b76b00;
            --pm-team-amber-soft:#fff5df;
            --pm-team-red:#c63d45;
            --pm-team-red-soft:#fff0f1;
            --pm-team-shadow:0 10px 30px rgba(29,42,75,.055);
        }
        .pm-teams-page .pm-teams-head{margin-bottom:14px}
        .pm-teams-page .pm-page-title-row{align-items:flex-end}
        .pm-teams-page .pm-teams-head-copy{max-width:820px}
        .pm-teams-page .pm-ui-title{font-size:30px;letter-spacing:-.035em}
        .pm-teams-page .pm-ui-subtitle{max-width:760px}

        .pm-team-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin:0 0 14px}
        .pm-team-kpi{position:relative;min-width:0;padding:14px 14px 13px;border:1px solid var(--pm-team-line);border-radius:12px;background:var(--pm-team-panel);box-shadow:var(--pm-team-shadow);overflow:hidden}
        .pm-team-kpi::after{content:"";position:absolute;right:-18px;bottom:-22px;width:70px;height:70px;border-radius:50%;background:var(--pm-team-blue-soft);opacity:.65}
        .pm-team-kpi-head{display:flex;align-items:center;justify-content:space-between;gap:8px;position:relative;z-index:1}
        .pm-team-kpi-icon{width:34px;height:34px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;background:var(--pm-team-blue-soft);color:var(--pm-team-blue)}
        .pm-team-kpi-icon svg{width:17px;height:17px}
        .pm-team-kpi-label{font-size:10px;line-height:1.2;font-weight:720;letter-spacing:.045em;text-transform:uppercase;color:var(--pm-team-muted)}
        .pm-team-kpi-value{position:relative;z-index:1;display:block;margin-top:9px;font-size:24px;line-height:1;font-weight:780;color:var(--pm-team-ink)}
        .pm-team-kpi-note{position:relative;z-index:1;display:block;margin-top:5px;font-size:10px;color:var(--pm-team-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-team-kpi[data-tone="success"] .pm-team-kpi-icon{background:var(--pm-team-green-soft);color:var(--pm-team-green)}
        .pm-team-kpi[data-tone="warning"] .pm-team-kpi-icon{background:var(--pm-team-amber-soft);color:var(--pm-team-amber)}
        .pm-team-kpi[data-tone="danger"] .pm-team-kpi-icon{background:var(--pm-team-red-soft);color:var(--pm-team-red)}

        .pm-teams-page .pm-team-toolbar{grid-template-columns:minmax(260px,1.45fr) repeat(3,minmax(150px,.72fr)) auto;padding:11px 12px;margin-bottom:10px;border-color:var(--pm-team-line);box-shadow:0 5px 18px rgba(29,42,75,.035)}
        .pm-teams-page .pm-team-status-tabs{padding:2px 0 4px;margin-bottom:10px;border-bottom:1px solid var(--pm-team-line)}
        .pm-teams-page .pm-team-status-tab{border-radius:8px 8px 0 0;padding:8px 11px 9px}
        .pm-teams-page .pm-team-status-tab.pm-is-active{position:relative;background:transparent}
        .pm-teams-page .pm-team-status-tab.pm-is-active::after{content:"";position:absolute;left:8px;right:8px;bottom:-5px;height:2px;border-radius:2px;background:var(--pm-team-blue)}

        .pm-teams-page .pm-team-layout{grid-template-columns:minmax(470px,.92fr) minmax(560px,1.38fr);gap:12px;align-items:stretch}
        .pm-teams-page .pm-team-panel{border-color:var(--pm-team-line);border-radius:13px;box-shadow:var(--pm-team-shadow)}
        .pm-teams-page .pm-team-directory{position:relative;top:auto}
        .pm-teams-page .pm-team-panel-head{padding:13px 14px;background:#fff}
        .pm-teams-page .pm-team-panel-head h2{font-size:15px}
        .pm-teams-page .pm-team-directory-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-content:start;gap:9px;padding:10px;max-height:calc(100vh - 390px);min-height:430px;background:#fafbfe}
        .pm-teams-page .pm-team-directory-row{position:relative;display:flex;flex-direction:column;gap:11px;min-height:182px;padding:13px;border:1px solid var(--pm-team-line);border-radius:11px;background:#fff;box-shadow:0 5px 16px rgba(29,42,75,.025);transition:border-color .18s ease,box-shadow .18s ease,transform .18s ease}
        .pm-teams-page .pm-team-directory-row:hover{background:#fff;border-color:#b8c3df;box-shadow:0 9px 24px rgba(29,42,75,.08);transform:translateY(-1px)}
        .pm-teams-page .pm-team-directory-row.pm-is-selected{background:linear-gradient(180deg,#fff 0%,var(--pm-team-blue-soft) 155%);border-color:var(--pm-team-blue);box-shadow:0 0 0 1px color-mix(in srgb,var(--pm-team-blue) 16%,transparent),0 10px 25px rgba(29,42,75,.08)}
        .pm-teams-page .pm-team-directory-row.pm-is-selected::before{content:"";position:absolute;left:-1px;top:17px;bottom:17px;width:3px;border-radius:0 4px 4px 0;background:var(--pm-team-blue)}
        .pm-team-card-head{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:10px;align-items:center;width:100%}
        .pm-teams-page .pm-team-avatar{width:42px;height:42px;border-radius:11px;font-size:13px}
        .pm-team-card-copy{min-width:0}
        .pm-team-card-name{display:block;color:var(--pm-team-ink);font-size:13px;line-height:1.2;font-weight:760;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-team-card-code{display:block;margin-top:3px;color:var(--pm-team-muted);font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-team-card-lead{display:flex;align-items:center;gap:7px;width:100%;padding-top:2px;color:var(--pm-team-muted);font-size:10px}
        .pm-team-card-lead strong{color:var(--pm-team-ink);font-size:11px;font-weight:670;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-team-card-lead svg{width:14px;height:14px;flex:0 0 auto}
        .pm-team-card-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;width:100%;margin-top:auto}
        .pm-team-card-metric{padding:7px 6px;border:1px solid #edf0f6;border-radius:8px;background:#fbfcfe;text-align:center}
        .pm-team-card-metric span{display:block;font-size:9px;color:var(--pm-team-muted)}
        .pm-team-card-metric strong{display:block;margin-top:2px;font-size:13px;color:var(--pm-team-ink);font-weight:760}
        .pm-team-card-metric.pm-is-danger strong{color:var(--pm-team-red)}
        .pm-team-card-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%}
        .pm-team-card-foot .pm-avatar-stack{min-width:0}
        .pm-team-card-open{display:inline-flex;align-items:center;gap:4px;color:var(--pm-team-blue);font-size:10px;font-weight:700}
        .pm-team-card-open svg{width:13px;height:13px}

        .pm-teams-page .pm-team-workspace{min-height:610px;background:#fff}
        .pm-teams-page .pm-team-workspace-head{padding:14px 15px 13px}
        .pm-teams-page .pm-team-identity{align-items:flex-start}
        .pm-teams-page .pm-team-avatar.pm-team-avatar-lg{width:48px;height:48px;border-radius:12px;font-size:15px}
        .pm-teams-page .pm-team-identity-line h2{font-size:20px;letter-spacing:-.02em}
        .pm-team-workspace-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:5px;color:var(--pm-team-muted);font-size:10px}
        .pm-team-workspace-meta span{display:inline-flex;align-items:center;gap:4px}
        .pm-team-workspace-meta svg{width:13px;height:13px}
        .pm-teams-page .pm-team-head-actions .pm-btn{min-height:36px}
        .pm-teams-page .pm-team-workspace-tabs{padding:0 14px;gap:5px;background:#fff}
        .pm-teams-page .pm-team-workspace-tab{padding:11px 6px 9px}
        .pm-teams-page .pm-team-workspace-body{padding:12px 13px 14px;background:#fafbfe}

        .pm-teams-page .pm-team-overview-grid{grid-template-columns:minmax(0,1.15fr) minmax(250px,.85fr);gap:10px}
        .pm-teams-page .pm-team-stat-grid{grid-template-columns:repeat(5,minmax(0,1fr));gap:7px}
        .pm-teams-page .pm-team-stat{padding:10px 10px;border-radius:10px;background:#fff}
        .pm-teams-page .pm-team-stat strong{font-size:19px}
        .pm-teams-page .pm-team-section{border-color:var(--pm-team-line);border-radius:11px;box-shadow:0 4px 14px rgba(29,42,75,.025)}
        .pm-teams-page .pm-team-section-head{padding:10px 11px;background:#fff}
        .pm-teams-page .pm-team-section-body{padding:10px 11px;background:#fff}
        .pm-team-spotlight{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(210px,.85fr);gap:10px;grid-column:1/-1}
        .pm-team-health-card{display:grid;gap:9px}
        .pm-team-health-line{display:grid;grid-template-columns:minmax(92px,1fr) minmax(90px,2fr) auto;align-items:center;gap:8px;font-size:10px}
        .pm-team-health-track{height:7px;border-radius:999px;background:#eef1f6;overflow:hidden}
        .pm-team-health-fill{display:block;height:100%;border-radius:inherit;background:var(--pm-team-blue)}
        .pm-team-health-number{font-weight:740;color:var(--pm-team-ink)}
        .pm-team-empty{padding:22px 16px}

        .pm-team-workload-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px}
        .pm-team-workload-summary-card{padding:11px;border:1px solid var(--pm-team-line);border-radius:10px;background:#fff}
        .pm-team-workload-summary-card span{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.045em;color:var(--pm-team-muted);font-weight:700}
        .pm-team-workload-summary-card strong{display:block;margin-top:6px;font-size:20px;color:var(--pm-team-ink)}
        .pm-team-workload-people{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:10px}
        .pm-team-workload-person{padding:10px;border:1px solid var(--pm-team-line);border-radius:10px;background:#fff}
        .pm-team-workload-person-head{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .pm-team-workload-person strong{font-size:11px;color:var(--pm-team-ink)}
        .pm-team-workload-person small{font-size:9px;color:var(--pm-team-muted)}
        .pm-team-workload-person .pm-team-workload{margin-top:8px}
        .pm-team-workload-note{margin:0 0 10px;padding:9px 10px;border:1px solid #dce3f5;border-radius:9px;background:#f6f8ff;color:#536078;font-size:10px;line-height:1.45}

        .pm-team-settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .pm-team-setting-card{padding:12px;border:1px solid var(--pm-team-line);border-radius:10px;background:#fff}
        .pm-team-setting-card label{display:block;margin-bottom:4px;font-size:9px;text-transform:uppercase;letter-spacing:.05em;color:var(--pm-team-muted);font-weight:700}
        .pm-team-setting-card strong{display:block;color:var(--pm-team-ink);font-size:12px}
        .pm-team-setting-card p{margin:5px 0 0;color:var(--pm-team-muted);font-size:10px;line-height:1.45}



        /* Teams Phase 2 — premium member management */
        .pm-team-member-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:10px}
        .pm-team-member-summary-card{padding:11px 12px;border:1px solid var(--pm-team-line);border-radius:10px;background:#fff}
        .pm-team-member-summary-card span{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.05em;color:var(--pm-team-muted);font-weight:750}
        .pm-team-member-summary-card strong{display:block;margin-top:5px;font-size:20px;color:var(--pm-team-ink);letter-spacing:-.02em}
        .pm-team-member-summary-card small{display:block;margin-top:2px;font-size:9px;color:var(--pm-team-muted)}
        .pm-team-member-management{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:10px;margin-bottom:10px}
        .pm-team-member-add-panel,.pm-team-member-guidance{padding:11px 12px;border:1px solid var(--pm-team-line);border-radius:10px;background:#fff}
        .pm-team-member-add-panel strong,.pm-team-member-guidance strong{display:block;font-size:11px;color:var(--pm-team-ink)}
        .pm-team-member-add-panel p,.pm-team-member-guidance p{margin:4px 0 9px;font-size:9px;line-height:1.45;color:var(--pm-team-muted)}
        .pm-team-member-add-row{display:flex;gap:7px;align-items:center}
        .pm-team-member-add-row .pm-input{min-width:0;flex:1}
        .pm-team-member-guidance-list{display:grid;gap:6px;margin-top:8px}
        .pm-team-member-guidance-item{display:flex;align-items:flex-start;gap:7px;color:#536078;font-size:9px;line-height:1.4}
        .pm-team-member-guidance-item svg{width:13px;height:13px;flex:0 0 auto;color:var(--pm-team-blue);margin-top:1px}
        .pm-team-member-detail{margin-bottom:10px;border:1px solid #d9e0f2;border-radius:11px;background:linear-gradient(180deg,#fff 0%,#fbfcff 100%);overflow:hidden}
        .pm-team-member-detail-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:12px 13px;border-bottom:1px solid var(--pm-team-line)}
        .pm-team-member-detail-identity{display:flex;align-items:center;gap:10px;min-width:0}
        .pm-team-member-detail-avatar{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;background:#edf1ff;color:var(--pm-team-blue);font-size:13px;font-weight:800;flex:0 0 auto}
        .pm-team-member-detail-identity strong{display:block;color:var(--pm-team-ink);font-size:12px}
        .pm-team-member-detail-identity small{display:block;margin-top:2px;color:var(--pm-team-muted);font-size:9px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pm-team-member-detail-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:11px 13px}
        .pm-team-member-detail-stat{padding:9px;border:1px solid var(--pm-team-line);border-radius:9px;background:#fff}
        .pm-team-member-detail-stat span{display:block;font-size:8px;text-transform:uppercase;letter-spacing:.05em;color:var(--pm-team-muted);font-weight:750}
        .pm-team-member-detail-stat strong{display:block;margin-top:4px;font-size:15px;color:var(--pm-team-ink)}
        .pm-team-member-detail-columns{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:10px;padding:0 13px 12px}
        .pm-team-member-detail-section{padding:10px;border:1px solid var(--pm-team-line);border-radius:9px;background:#fff}
        .pm-team-member-detail-section>strong{display:block;margin-bottom:7px;font-size:10px;color:var(--pm-team-ink)}
        .pm-team-member-projects{display:flex;flex-wrap:wrap;gap:5px}
        .pm-team-member-project-chip{display:inline-flex;align-items:center;gap:4px;padding:5px 7px;border:1px solid #dfe4f1;border-radius:999px;background:#f8f9fc;color:#44506a;font-size:9px;cursor:pointer}
        .pm-team-member-project-chip:hover{border-color:#b8c4ed;color:var(--pm-team-blue)}
        .pm-team-member-project-chip svg{width:11px;height:11px}
        .pm-team-member-work-list{display:grid;gap:6px}
        .pm-team-member-work-item{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;padding:7px 8px;border:1px solid #e6e8ee;border-radius:8px;background:#fcfcfd;cursor:pointer}
        .pm-team-member-work-item:hover{border-color:#cbd4f0;background:#fff}
        .pm-team-member-work-item strong{display:block;font-size:9px;color:var(--pm-team-ink)}
        .pm-team-member-work-item small{display:block;margin-top:2px;font-size:8px;color:var(--pm-team-muted)}
        .pm-team-member-actions{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
        .pm-team-member-name-button{display:flex;align-items:center;gap:8px;padding:0;border:0;background:none;text-align:left;color:inherit;cursor:pointer;max-width:100%}
        .pm-team-member-name-button:hover strong{color:var(--pm-team-blue)}
        .pm-team-project-count{display:inline-flex;align-items:center;gap:5px;font-weight:700;color:var(--pm-team-ink)}
        .pm-team-project-count svg{width:13px;height:13px;color:var(--pm-team-muted)}
        .pm-team-signal{display:inline-flex;align-items:center;gap:5px;padding:5px 7px;border-radius:999px;border:1px solid #dfe4ea;background:#f8fafb;color:#51606f;font-size:9px;font-weight:720;white-space:nowrap}
        .pm-team-signal svg{width:11px;height:11px}
        .pm-team-signal.pm-signal-clear{border-color:#cce9dc;background:#f2fbf7;color:#14734f}
        .pm-team-signal.pm-signal-active{border-color:#d7e1fb;background:#f5f7ff;color:#3653a9}
        .pm-team-signal.pm-signal-risk{border-color:#f3ddb2;background:#fff9ed;color:#9b6509}
        .pm-team-signal.pm-signal-blocked{border-color:#f0c8c8;background:#fff4f4;color:#ad3636}
        .pm-team-member-row-selected{background:#f8f9ff}

        @media(max-width:1100px){
            .pm-team-member-management{grid-template-columns:1fr}
            .pm-team-member-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:720px){
            .pm-team-member-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
            .pm-team-member-detail-columns{grid-template-columns:1fr}
            .pm-team-member-add-row{flex-direction:column;align-items:stretch}
        }

        @media(max-width:1500px){
            .pm-team-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
            .pm-teams-page .pm-team-layout{grid-template-columns:minmax(390px,.8fr) minmax(520px,1.2fr)}
            .pm-teams-page .pm-team-directory-list{grid-template-columns:1fr}
            .pm-teams-page .pm-team-stat-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
        }
        @media(max-width:1180px){
            .pm-teams-page .pm-team-layout{grid-template-columns:1fr}
            .pm-teams-page .pm-team-directory-list{grid-template-columns:repeat(2,minmax(0,1fr));max-height:420px;min-height:0}
            .pm-teams-page .pm-team-workspace{min-height:540px}
        }
        @media(max-width:820px){
            .pm-team-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
            .pm-teams-page .pm-team-directory-list{grid-template-columns:1fr}
            .pm-teams-page .pm-team-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .pm-team-spotlight,.pm-team-workload-people,.pm-team-settings-grid{grid-template-columns:1fr}
            .pm-team-workload-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
        }
        @media(max-width:560px){
            .pm-team-kpis{grid-template-columns:1fr 1fr;gap:7px}
            .pm-team-kpi{padding:11px}
            .pm-team-kpi-value{font-size:20px}
            .pm-teams-page .pm-team-layout{display:block}
            .pm-teams-page .pm-team-directory-list{max-height:none}
            .pm-teams-page .pm-team-workspace{margin-top:10px}
            .pm-teams-page .pm-team-head-actions{width:100%}
            .pm-teams-page .pm-team-head-actions .pm-btn{flex:1}
            .pm-team-workload-summary{grid-template-columns:1fr 1fr}
        }
    </style>


    <div class="pm-teams-head pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Teams</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy pm-teams-head-copy">
                <h1 class="pm-ui-title">Teams</h1>
                <p class="pm-ui-subtitle">Manage delivery teams, members, projects and workload from one focused operational workspace.</p>
            </div>
            <div class="pm-actions pm-teams-actions">
                <button class="pm-btn" type="button" data-team-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
                <button class="pm-btn pm-btn-primary" type="button" data-team-new><i data-lucide="plus"></i> Create Team</button>
            </div>
        </div>
    </div>

    <div class="pm-team-kpis" aria-label="Team intelligence">
        <article class="pm-team-kpi"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Total Teams</span><span class="pm-team-kpi-icon"><i data-lucide="users-round"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="total">0</strong><span class="pm-team-kpi-note">All teams in your PMS scope</span></article>
        <article class="pm-team-kpi" data-tone="success"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Active Teams</span><span class="pm-team-kpi-icon"><i data-lucide="badge-check"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="active">0</strong><span class="pm-team-kpi-note">Currently active</span></article>
        <article class="pm-team-kpi"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Members</span><span class="pm-team-kpi-icon"><i data-lucide="user-round-check"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="members">0</strong><span class="pm-team-kpi-note">Active team memberships</span></article>
        <article class="pm-team-kpi"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Assigned Projects</span><span class="pm-team-kpi-icon"><i data-lucide="briefcase-business"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="projects">0</strong><span class="pm-team-kpi-note">Distinct linked projects</span></article>
        <article class="pm-team-kpi"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Open Work</span><span class="pm-team-kpi-icon"><i data-lucide="list-checks"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="work">0</strong><span class="pm-team-kpi-note">Open Team-owned work</span></article>
        <article class="pm-team-kpi" data-tone="warning"><div class="pm-team-kpi-head"><span class="pm-team-kpi-label">Needs Attention</span><span class="pm-team-kpi-icon"><i data-lucide="triangle-alert"></i></span></div><strong class="pm-team-kpi-value" data-team-kpi="attention">0</strong><span class="pm-team-kpi-note">Overdue work across teams</span></article>
    </div>

    <div class="pm-team-toolbar pm-page-filter-toolbar">
        <div class="pm-field"><label>Search teams</label><input type="search" placeholder="Team, code, lead..." data-team-filter="text"></div>
        <div class="pm-field"><label>Project</label><select data-team-filter="project"><option value="">All projects</option></select></div>
        <div class="pm-field"><label>Team Lead</label><select data-team-filter="lead"><option value="">All leads</option></select></div>
        <div class="pm-field"><label>Status</label><select data-team-filter="status"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
        <button class="pm-btn" type="button" data-team-filter-reset><i data-lucide="rotate-ccw"></i> Reset</button>
    </div>

    <div class="pm-team-status-tabs" data-team-status-tabs>
        <button class="pm-team-status-tab pm-is-active" type="button" data-team-status-scope="all">All Teams <span class="pm-team-status-count" data-team-status-count="all">0</span></button>
        <button class="pm-team-status-tab" type="button" data-team-status-scope="active">Active <span class="pm-team-status-count" data-team-status-count="active">0</span></button>
        <button class="pm-team-status-tab" type="button" data-team-status-scope="inactive">Inactive <span class="pm-team-status-count" data-team-status-count="inactive">0</span></button>
        <button class="pm-team-status-tab" type="button" data-team-status-scope="archived">Archived <span class="pm-team-status-count" data-team-status-count="archived">0</span></button>
    </div>

    <div class="pm-team-layout">
        <section class="pm-team-panel pm-team-directory">
            <div class="pm-team-panel-head">
                <div><h2>Team directory</h2><p>Select a team to review members, projects and delivery health.</p></div>
                <span class="pm-status-chip" data-team-visible>0 teams</span>
            </div>
            <div class="pm-team-directory-list" data-team-directory-list>
                <div class="pm-team-empty">Loading teams…</div>
            </div>
        </section>

        <section class="pm-team-panel pm-team-workspace">
            <div data-team-workspace>
                <div class="pm-team-empty"><strong>Select a Team</strong>Choose a team from the directory to open its workspace.</div>
            </div>

            <form class="pm-team-form" data-team-form hidden>
                <input type="hidden" data-team-form-id>
                <div class="pm-team-form-grid">
                    <div class="pm-field"><label>Team Name</label><input type="text" maxlength="160" data-team-form-name required></div>
                    <div class="pm-field"><label>Team Code</label><input type="text" maxlength="60" data-team-form-code placeholder="Auto-generated if blank"></div>
                    <div class="pm-field"><label>Team Lead</label><select data-team-form-lead></select></div>
                    <div class="pm-field" data-team-status-field hidden><label>Status</label><select data-team-form-status><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
                <div class="pm-field"><label>Description</label><textarea rows="4" data-team-form-description placeholder="What is this team responsible for?"></textarea></div>
                <div class="pm-actions"><button class="pm-btn pm-btn-primary" type="submit"><i data-lucide="save"></i> Save Team</button><button class="pm-btn" type="button" data-team-form-cancel>Cancel</button></div>
            </form>
        </section>
    </div>

    <script>
    (function(){
        var root=document.querySelector('[data-pm-page-root="teams"]');
        if(!root||root.dataset.teamReady==='1')return;
        root.dataset.teamReady='1';
        var PM=window.ProjectManagement||{};
        if(typeof PM.apiGet!=='function'||typeof PM.apiPost!=='function')return;
        var state={teams:[],users:[],projects:[],roles:[],canManage:false,selectedId:0,detail:null,tab:'overview',statusScope:'all',selectedMemberId:0,capacityWeek:'',capacityLoading:false};
        function q(s){return root.querySelector(s)}
        function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s))}
        function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
        function toast(t,m,type){if(PM.showToast)PM.showToast(t,m,type||'success')}
        function icons(){if(PM.initLucide)PM.initLucide();else if(window.lucide)window.lucide.createIcons()}
        function initials(name){var parts=String(name||'Team').trim().split(/\s+/).filter(Boolean);return ((parts[0]||'T').charAt(0)+(parts.length>1?parts[parts.length-1].charAt(0):'')).toUpperCase()}
        function fmtDate(v){if(!v)return 'Not set';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return String(v);return d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'})}
        function timeAgo(v){if(!v)return '';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return fmtDate(v);var sec=Math.max(0,Math.floor((Date.now()-d.getTime())/1000));if(sec<60)return 'just now';if(sec<3600)return Math.floor(sec/60)+'m ago';if(sec<86400)return Math.floor(sec/3600)+'h ago';if(sec<604800)return Math.floor(sec/86400)+'d ago';return fmtDate(v)}
        function statusClass(status){status=String(status||'').toLowerCase();if(status==='active'||status==='healthy'||status==='completed')return 'pm-status-success';if(status==='inactive'||status==='archived'||status==='cancelled')return 'pm-status-muted';if(status.indexOf('risk')!==-1||status.indexOf('blocked')!==-1)return 'pm-status-warning';return ''}
        function selected(){return state.teams.find(function(t){return Number(t.id)===Number(state.selectedId)})||null}
        function selectedDetailTeam(){return state.detail&&state.detail.team?state.detail.team:selected()}
        function setUrlState(){if(typeof URL==='undefined'||!window.history||!window.history.replaceState)return;var url=new URL(window.location.href);if(state.selectedId)url.searchParams.set('pm_team_workspace_id',String(state.selectedId));else url.searchParams.delete('pm_team_workspace_id');if(state.tab&&state.tab!=='overview')url.searchParams.set('pm_team_tab',state.tab);else url.searchParams.delete('pm_team_tab');window.history.replaceState({},'',url.toString())}
        function openMessagesFor(type,id){if(!id||!PM.canOpenPage||!PM.canOpenPage('messages')){toast('Messages unavailable','Your PMS access does not allow Messages.','warning');return}var url=new URL(window.location.href);url.searchParams.delete('pm_team_id');url.searchParams.delete('pm_project_id');url.searchParams.set(type==='project'?'pm_project_id':'pm_team_id',String(id));url.hash='messages';window.location.href=url.toString()}
        function openProject(projectId){if(!projectId)return;var url=new URL(window.location.href);url.searchParams.set('project_id',String(projectId));url.hash='projects';window.location.href=url.toString()}
        function userOptions(selectedId){return '<option value="">No Team Lead</option>'+state.users.map(function(u){return '<option value="'+esc(u.user_id)+'"'+(String(u.user_id)===String(selectedId||'')?' selected':'')+'>'+esc(u.display_name+(u.email?' · '+u.email:''))+'</option>'}).join('')}
        function roleOptions(selectedId){var rs=state.roles.filter(function(r){return String(r.role_key||'').toLowerCase()!=='project_owner'});return '<option value="">Contributor (default)</option>'+rs.map(function(r){return '<option value="'+esc(r.id)+'"'+(String(r.id)===String(selectedId||'')?' selected':'')+'>'+esc(r.role_name||'Project Role')+'</option>'}).join('')}
        function projectOptions(selectedId){return '<option value="">Select project</option>'+state.projects.map(function(p){return '<option value="'+esc(p.id)+'"'+(String(p.id)===String(selectedId||'')?' selected':'')+'>'+esc((p.code||p.project_code||'')+' · '+(p.title||p.name||'Project'))+'</option>'}).join('')}
        function filterProjectOptions(){var select=q('[data-team-filter="project"]');if(!select)return;var current=select.value;select.innerHTML='<option value="">All projects</option>'+state.projects.map(function(p){return '<option value="'+esc(p.id)+'">'+esc((p.code||p.project_code||'')+' · '+(p.title||p.name||'Project'))+'</option>'}).join('');select.value=current}
        function filterLeadOptions(){var select=q('[data-team-filter="lead"]');if(!select)return;var current=select.value;var leads={};state.teams.forEach(function(t){if(Number(t.lead_user_id)>0)leads[String(t.lead_user_id)]=t.lead_name||('User '+t.lead_user_id)});select.innerHTML='<option value="">All leads</option>'+Object.keys(leads).sort(function(a,b){return String(leads[a]).localeCompare(String(leads[b]))}).map(function(id){return '<option value="'+esc(id)+'">'+esc(leads[id])+'</option>'}).join('');select.value=current}
        function assignmentForProject(projectId){var projects=(state.detail&&state.detail.projects)||[];return projects.find(function(p){return Number(p.project_id)===Number(projectId)})||null}
        function memberPickerHtml(members,selectedIds){members=members||[];selectedIds=(selectedIds||[]).map(String);if(!members.length)return '<div class="pm-team-empty">Add Team members before assigning this Team to a project.</div>';return '<div class="pm-team-member-picker">'+members.map(function(m){var checked=!selectedIds.length||selectedIds.indexOf(String(m.user_id))!==-1;return '<label class="pm-team-member-pick"><input type="checkbox" data-team-project-member value="'+esc(m.user_id)+'"'+(checked?' checked':'')+'><span><strong>'+esc(m.display_name||'ERP User')+'</strong><small>'+esc((m.team_member_role==='lead'?'Team Lead · ':'')+(m.email||'ERP user'))+'</small></span></label>'}).join('')+'</div>'}
        function syncProjectAssignmentEditor(){if(!state.detail)return;var project=q('[data-team-project]'),role=q('[data-team-project-role]'),host=q('[data-team-project-members]');if(!project||!host)return;var current=assignmentForProject(project.value);if(role)role.innerHTML=roleOptions(current?current.default_project_role_id:'');host.innerHTML=memberPickerHtml(state.detail.members||[],current?(current.selected_member_user_ids||[]):[]);icons()}
        function avatarStack(t){var members=Array.isArray(t.member_preview)?t.member_preview:[];var html=members.map(function(m){return '<span class="pm-mini-avatar" title="'+esc(m.display_name||'ERP User')+'">'+esc(initials(m.display_name))+'</span>'}).join('');var more=Math.max(0,Number(t.member_count||0)-members.length);if(more)html+='<span class="pm-mini-avatar pm-more">+'+more+'</span>';return html||'<span class="pm-mini-avatar">—</span>'}
        function updateKpis(){
            var projects={},members=0,open=0,attention=0,active=0;
            state.teams.forEach(function(t){
                if(String(t.status||'').toLowerCase()==='active')active++;
                members+=Number(t.member_count||0);
                open+=Number(t.open_work_count||0);
                attention+=Number(t.overdue_work_count||0);
                (Array.isArray(t.project_ids)?t.project_ids:[]).forEach(function(id){if(Number(id)>0)projects[String(id)]=true});
            });
            var values={total:state.teams.length,active:active,members:members,projects:Object.keys(projects).length,work:open,attention:attention};
            Object.keys(values).forEach(function(key){var node=q('[data-team-kpi="'+key+'"]');if(node)node.textContent=values[key]});
        }
        function updateStatusCounts(){['all','active','inactive','archived'].forEach(function(key){var node=q('[data-team-status-count="'+key+'"]');if(!node)return;node.textContent=key==='all'?state.teams.length:state.teams.filter(function(t){return String(t.status||'').toLowerCase()===key}).length})}
        function filteredTeams(){var text=(q('[data-team-filter="text"]').value||'').trim().toLowerCase();var status=(q('[data-team-filter="status"]').value||'').toLowerCase();var project=q('[data-team-filter="project"]').value||'';var lead=q('[data-team-filter="lead"]').value||'';return state.teams.filter(function(t){var hay=((t.team_name||'')+' '+(t.team_code||'')+' '+(t.lead_name||'')).toLowerCase();var scopeOk=state.statusScope==='all'||String(t.status||'').toLowerCase()===state.statusScope;var statusOk=!status||String(t.status||'').toLowerCase()===status;var projectOk=!project||(Array.isArray(t.project_ids)&&t.project_ids.map(String).indexOf(String(project))!==-1);var leadOk=!lead||String(t.lead_user_id||'')===String(lead);return scopeOk&&statusOk&&projectOk&&leadOk&&(!text||hay.indexOf(text)!==-1)})}
        function renderDirectory(){
            var rows=filteredTeams(),host=q('[data-team-directory-list]');
            q('[data-team-visible]').textContent=rows.length+' team'+(rows.length===1?'':'s');
            host.innerHTML=rows.length?rows.map(function(t){
                var overdue=Number(t.overdue_work_count||0),projects=Number(t.project_count||0),work=Number(t.open_work_count||0);
                return '<button type="button" class="pm-team-directory-row '+(Number(t.id)===Number(state.selectedId)?'pm-is-selected':'')+'" data-team-row="'+esc(t.id)+'">'
                    +'<span class="pm-team-card-head"><span class="pm-team-avatar">'+esc(initials(t.team_name))+'</span><span class="pm-team-card-copy"><strong class="pm-team-card-name">'+esc(t.team_name||'Team')+'</strong><small class="pm-team-card-code">'+esc(t.team_code||'No team code')+'</small></span><span class="pm-status-chip '+statusClass(t.status)+'">'+esc(t.status||'active')+'</span></span>'
                    +'<span class="pm-team-card-lead"><i data-lucide="crown"></i><span>Lead</span><strong>'+esc(t.lead_name||'Not assigned')+'</strong></span>'
                    +'<span class="pm-team-card-metrics"><span class="pm-team-card-metric"><span>Members</span><strong>'+Number(t.member_count||0)+'</strong></span><span class="pm-team-card-metric"><span>Projects</span><strong>'+projects+'</strong></span><span class="pm-team-card-metric '+(overdue>0?'pm-is-danger':'')+'"><span>'+(overdue>0?'Overdue':'Open Work')+'</span><strong>'+(overdue>0?overdue:work)+'</strong></span></span>'
                    +'<span class="pm-team-card-foot"><span class="pm-avatar-stack">'+avatarStack(t)+'</span><span class="pm-team-card-open">Open workspace <i data-lucide="arrow-up-right"></i></span></span>'
                    +'</button>';
            }).join(''):'<div class="pm-team-empty"><strong>No teams found</strong>Change the filters or create a new Team.</div>';
            icons();
        }
        function teamTabsHtml(d){var members=(d.members||[]).length,projects=(d.projects||[]).length,work=(d.work_items||[]).length,activity=(d.activity||[]).length;return '<div class="pm-team-workspace-tabs">'+[['overview','Overview',''],['members','Members',members],['projects','Projects',projects],['work','Workload',work],['activity','Activity',activity],['settings','Settings','']].map(function(tab){return '<button type="button" class="pm-team-workspace-tab '+(state.tab===tab[0]?'pm-is-active':'')+'" data-team-tab="'+tab[0]+'">'+tab[1]+(tab[2]!==''?'<span class="pm-tab-count">'+tab[2]+'</span>':'')+'</button>'}).join('')+'</div>'}
        function workSnapshotHtml(stats){stats=stats||{};var counts=Array.isArray(stats.status_counts)?stats.status_counts:[];var total=Number(stats.open_work_count||0);if(!counts.length)return '<div class="pm-team-empty">No active Team-assigned work.</div>';return '<div class="pm-work-snapshot">'+counts.slice(0,6).map(function(x){var count=Number(x.count||0),pct=total?Math.max(4,Math.round((count/total)*100)):0;return '<div class="pm-work-snapshot-row"><span class="pm-work-snapshot-label">'+esc(x.label||'Status')+'</span><span class="pm-work-snapshot-bar"><span class="pm-work-snapshot-fill" style="width:'+pct+'%"></span></span><strong>'+count+'</strong></div>'}).join('')+'</div>'}
        function activityPreviewHtml(rows,limit){rows=Array.isArray(rows)?rows:[];rows=rows.slice(0,limit||5);if(!rows.length)return '<div class="pm-team-empty">No Team activity recorded yet.</div>';return '<div class="pm-team-activity">'+rows.map(function(a){return '<div class="pm-team-activity-row"><span class="pm-team-activity-icon"><i data-lucide="activity"></i></span><span class="pm-team-activity-copy"><strong>'+esc(a.message||'Team activity')+'</strong><small>'+esc(a.actor_name||'PMS')+'</small></span><span class="pm-team-activity-time">'+esc(timeAgo(a.created_at))+'</span></div>'}).join('')+'</div>'}
        function teamStateNotice(t,stats){var status=String(t.status||'active').toLowerCase(),overdue=Number(stats.overdue_work_count||0),blocked=Number(stats.blocked_work_count||0);if(status==='archived')return '<div class="pm-team-notice pm-is-warning"><i data-lucide="archive"></i><span><strong>Archived Team.</strong> Membership and project history remain available, but Team management actions are read-only.</span></div>';if(status==='inactive')return '<div class="pm-team-notice pm-is-warning"><i data-lucide="pause-circle"></i><span><strong>Inactive Team.</strong> Existing records remain visible. Reactivate the Team before assigning it to new projects.</span></div>';if(overdue>0||blocked>0)return '<div class="pm-team-notice '+(overdue>0?'pm-is-danger':'pm-is-warning')+'"><i data-lucide="triangle-alert"></i><span><strong>Delivery attention:</strong> '+overdue+' overdue and '+blocked+' blocked Team work item'+((overdue+blocked)===1?'':'s')+' need review.</span></div>';return ''}
        function memberLoadHtml(m,maxOpen){var open=Number(m.open_work_count||0),pct=maxOpen?Math.round((open/maxOpen)*100):0;return '<div class="pm-team-workload"><span>'+open+'</span><span class="pm-team-workload-bar" title="Relative open workload"><span class="pm-team-workload-fill" style="width:'+Math.max(open?8:0,pct)+'%"></span></span></div>'}
        function overviewHtml(d){
            var t=d.team||{},stats=d.work_stats||{},members=d.members||[],projects=d.projects||[],milestones=d.upcoming_milestones||[],activity=d.activity||[];
            var topMembers=members.slice().sort(function(a,b){return Number(b.open_work_count||0)-Number(a.open_work_count||0)}).slice(0,5);
            var maxOpen=topMembers.reduce(function(max,m){return Math.max(max,Number(m.open_work_count||0))},0);
            var open=Number(stats.open_work_count||0),overdue=Number(stats.overdue_work_count||0),blocked=Number(stats.blocked_work_count||0),dueSoon=Number(stats.due_soon_work_count||0);
            var clear=Math.max(0,open-overdue-blocked),healthy=open?Math.max(0,Math.min(100,Math.round((clear/open)*100))):100;
            return teamStateNotice(t,stats)
                +'<div class="pm-team-overview-grid">'
                +'<div class="pm-team-stat-grid"><button class="pm-team-stat" type="button" data-team-tab="members"><span>Members</span><strong>'+members.length+'</strong></button><button class="pm-team-stat" type="button" data-team-tab="projects"><span>Projects</span><strong>'+projects.length+'</strong></button><button class="pm-team-stat" type="button" data-team-tab="work"><span>Open Work</span><strong>'+open+'</strong></button><button class="pm-team-stat '+(overdue>0?'pm-is-danger':'')+'" type="button" data-team-tab="work"><span>Overdue</span><strong>'+overdue+'</strong></button><button class="pm-team-stat" type="button" data-team-tab="activity"><span>Recent Events</span><strong>'+activity.length+'</strong></button></div>'
                +'<div class="pm-team-spotlight"><section class="pm-team-section"><div class="pm-team-section-head"><strong>Team performance</strong><small>Current delivery signals</small></div><div class="pm-team-section-body"><div class="pm-team-health-card"><div class="pm-team-health-line"><span>Healthy workload</span><span class="pm-team-health-track"><span class="pm-team-health-fill" style="width:'+healthy+'%"></span></span><span class="pm-team-health-number">'+healthy+'%</span></div><div class="pm-team-health-line"><span>Due soon</span><span class="pm-team-health-track"><span class="pm-team-health-fill" style="width:'+(open?Math.min(100,Math.round((dueSoon/open)*100)):0)+'%"></span></span><span class="pm-team-health-number">'+dueSoon+'</span></div><div class="pm-team-health-line"><span>Blocked</span><span class="pm-team-health-track"><span class="pm-team-health-fill" style="width:'+(open?Math.min(100,Math.round((blocked/open)*100)):0)+'%"></span></span><span class="pm-team-health-number">'+blocked+'</span></div></div></div></section><section class="pm-team-section"><div class="pm-team-section-head"><strong>Team context</strong><small>'+esc(t.team_code||'')+'</small></div><div class="pm-team-section-body"><p class="pm-team-description">'+esc(t.description||'No team description has been added yet.')+'</p><div class="pm-team-list" style="margin-top:9px"><div class="pm-team-list-row"><div><strong>Team Lead</strong><small>'+esc(t.lead_name||'Not assigned')+'</small></div></div><div class="pm-team-list-row"><div><strong>Delivery attention</strong><small>'+overdue+' overdue · '+blocked+' blocked · '+dueSoon+' due soon</small></div></div></div></div></section></div>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><strong>Work snapshot</strong><button class="pm-btn" type="button" data-team-tab="work">Open workload</button></div><div class="pm-team-section-body">'+workSnapshotHtml(stats)+'</div></section>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><strong>Upcoming milestones</strong><small>'+milestones.length+' visible</small></div><div class="pm-team-section-body"><div class="pm-team-list">'+(milestones.length?milestones.map(function(m){return '<button type="button" class="pm-team-list-row" data-team-open-project="'+esc(m.project_id)+'"><div><strong>'+esc(m.title||'Milestone')+'</strong><small>'+esc((m.project_code||'')+' · Due '+fmtDate(m.due_date)+' · '+Number(m.progress||0)+'%')+'</small></div><span class="pm-status-chip '+statusClass(m.health)+'">'+esc(m.health||m.status||'planned')+'</span></button>'}).join(''):'<div class="pm-team-empty">No upcoming milestones across this Team\'s accessible projects.</div>')+'</div></div></section>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><strong>Member workload</strong><button class="pm-btn" type="button" data-team-tab="members">View members</button></div><div class="pm-team-section-body"><div class="pm-team-list">'+(topMembers.length?topMembers.map(function(m){return '<div class="pm-team-list-row"><div><strong>'+esc(m.display_name||'ERP User')+'</strong><small>'+Number(m.overdue_work_count||0)+' overdue · '+Number(m.blocked_work_count||0)+' blocked</small></div>'+memberLoadHtml(m,maxOpen)+'</div>'}).join(''):'<div class="pm-team-empty">No active Team members.</div>')+'</div></div></section>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><strong>Recent activity</strong><button class="pm-btn" type="button" data-team-tab="activity">View all</button></div><div class="pm-team-section-body">'+activityPreviewHtml(activity,5)+'</div></section>'
                +'</div>';
        }
        function memberProjects(d,userId){var projects=d.projects||[];return projects.filter(function(p){return (p.selected_member_user_ids||[]).map(Number).indexOf(Number(userId))!==-1})}
        function memberWorkItems(d,userId){return (d.work_items||[]).filter(function(w){return Number(w.owner_user_id||0)===Number(userId||0)})}
        function memberSignal(m){var blocked=Number(m.blocked_work_count||0),overdue=Number(m.overdue_work_count||0),open=Number(m.open_work_count||0);if(blocked>0)return {key:'blocked',label:'Blocked',icon:'ban'};if(overdue>0)return {key:'risk',label:'Needs attention',icon:'triangle-alert'};if(open>0)return {key:'active',label:'Active delivery',icon:'activity'};return {key:'clear',label:'Clear',icon:'circle-check'} }
        function memberDetailHtml(d,member,can){if(!member)return '';var projects=memberProjects(d,member.user_id),work=memberWorkItems(d,member.user_id),signal=memberSignal(member),lead=String(member.team_member_role||'').toLowerCase()==='lead';return '<div class="pm-team-member-detail"><div class="pm-team-member-detail-head"><div class="pm-team-member-detail-identity"><span class="pm-team-member-detail-avatar">'+esc(initials(member.display_name))+'</span><div><strong>'+esc(member.display_name||'ERP User')+'</strong><small>'+esc(member.email||'No email')+'</small></div><span class="pm-status-chip '+(lead?'pm-status-success':'')+'">'+(lead?'Team Lead':'Member')+'</span><span class="pm-team-signal pm-signal-'+signal.key+'"><i data-lucide="'+signal.icon+'"></i>'+signal.label+'</span></div><button class="pm-btn" type="button" data-team-member-close title="Close member details"><i data-lucide="x"></i></button></div><div class="pm-team-member-detail-grid"><div class="pm-team-member-detail-stat"><span>Assigned Projects</span><strong>'+projects.length+'</strong></div><div class="pm-team-member-detail-stat"><span>Open Work</span><strong>'+Number(member.open_work_count||0)+'</strong></div><div class="pm-team-member-detail-stat"><span>Overdue</span><strong>'+Number(member.overdue_work_count||0)+'</strong></div><div class="pm-team-member-detail-stat"><span>Blocked</span><strong>'+Number(member.blocked_work_count||0)+'</strong></div></div><div class="pm-team-member-detail-columns"><div class="pm-team-member-detail-section"><strong>Project participation</strong><div class="pm-team-member-projects">'+(projects.length?projects.map(function(p){return '<button class="pm-team-member-project-chip" type="button" data-team-open-project="'+esc(p.project_id)+'"><i data-lucide="briefcase-business"></i>'+esc((p.project_code||'')+' '+(p.project_title||'Project'))+'</button>'}).join(''):'<span class="pm-ui-panel-note">This member is not currently selected on a Team project.</span>')+'</div>'+(can?'<div class="pm-team-member-actions">'+(!lead?'<button class="pm-btn" type="button" data-team-set-lead="'+esc(member.user_id)+'"><i data-lucide="crown"></i> Make Team Lead</button><button class="pm-btn" type="button" data-team-remove-member="'+esc(member.id)+'"><i data-lucide="user-minus"></i> Remove Member</button>':'<span class="pm-ui-panel-note">Change the Team Lead before removing this member.</span>')+'</div>':'')+'</div><div class="pm-team-member-detail-section"><strong>Active assigned work</strong><div class="pm-team-member-work-list">'+(work.length?work.slice(0,6).map(function(w){return '<button class="pm-team-member-work-item" type="button" data-team-open-work data-work-id="'+esc(w.id)+'" data-work-project-id="'+esc(w.project_id)+'" data-work-code="'+esc(w.item_code||'WI')+'" data-work-title="'+esc(w.title||'Work Item')+'" data-work-type="'+esc(w.work_type||'Task')+'" data-work-project="'+esc(w.project_title||'Project')+'" data-work-status="'+esc(w.status||'To Do')+'" data-work-priority="'+esc(w.priority||'Normal')+'" data-work-owner="'+esc(w.owner_name||member.display_name||'ERP User')+'" data-work-owner-user-id="'+esc(w.owner_user_id||member.user_id)+'" data-work-team-id="'+esc(state.selectedId)+'" data-work-team="'+esc((d.team||{}).team_name||'Team')+'" data-work-due="'+esc(w.due_date||'Not set')+'"><span><strong>'+esc((w.item_code||'WI')+' · '+(w.title||'Work Item'))+'</strong><small>'+esc((w.project_code||'')+' · '+(w.project_title||'Project'))+'</small></span><span class="pm-status-chip '+(Number(w.is_blocked||0)?'pm-status-warning':'')+'">'+esc(w.status||'Open')+'</span></button>'}).join(''):'<span class="pm-ui-panel-note">No active Team work is assigned to this member.</span>')+'</div></div></div></div>'}
        function membersHtml(d){var members=d.members||[],can=!!d.can_manage&&state.canManage&&String((d.team||{}).status||'').toLowerCase()!=='archived';var available=state.users.filter(function(u){return !members.some(function(m){return Number(m.user_id)===Number(u.user_id)})});var maxOpen=members.reduce(function(max,m){return Math.max(max,Number(m.open_work_count||0))},0);var leads=members.filter(function(m){return String(m.team_member_role||'').toLowerCase()==='lead'}).length;var assigned=members.filter(function(m){return memberProjects(d,m.user_id).length>0}).length;var attention=members.filter(function(m){return Number(m.overdue_work_count||0)>0||Number(m.blocked_work_count||0)>0}).length;var selectedMember=members.find(function(m){return Number(m.user_id)===Number(state.selectedMemberId)})||null;if(state.selectedMemberId&&!selectedMember)state.selectedMemberId=0;return '<div class="pm-team-member-summary"><div class="pm-team-member-summary-card"><span>Total Members</span><strong>'+members.length+'</strong><small>Active Team memberships</small></div><div class="pm-team-member-summary-card"><span>Team Leads</span><strong>'+leads+'</strong><small>Current delivery owners</small></div><div class="pm-team-member-summary-card"><span>On Projects</span><strong>'+assigned+'</strong><small>Selected on Team projects</small></div><div class="pm-team-member-summary-card"><span>Needs Attention</span><strong>'+attention+'</strong><small>Overdue or blocked work</small></div></div><div class="pm-team-member-management">'+(can?'<div class="pm-team-member-add-panel"><strong>Add a Team member</strong><p>Choose an active ERP user with PMS access. Their identity remains owned by ERP; PMS stores only Team membership.</p><div class="pm-team-member-add-row"><select class="pm-input" data-team-add-user><option value="">Select ERP user</option>'+available.map(function(u){return '<option value="'+esc(u.user_id)+'">'+esc(u.display_name+(u.email?' · '+u.email:''))+'</option>'}).join('')+'</select><button class="pm-btn pm-btn-primary" type="button" data-team-add-member><i data-lucide="user-plus"></i> Add Member</button></div></div>':'<div class="pm-team-member-add-panel"><strong>Team membership</strong><p>You can review this Team roster, but your PMS role does not allow membership changes.</p></div>')+'<div class="pm-team-member-guidance"><strong>Membership rules</strong><div class="pm-team-member-guidance-list"><span class="pm-team-member-guidance-item"><i data-lucide="shield-check"></i>ERP remains the identity source.</span><span class="pm-team-member-guidance-item"><i data-lucide="briefcase-business"></i>Project participation is managed separately per Team project.</span><span class="pm-team-member-guidance-item"><i data-lucide="history"></i>Removing a member preserves delivery history.</span></div></div></div>'+memberDetailHtml(d,selectedMember,can)+'<div class="pm-team-tab-toolbar"><div class="pm-team-tab-filters"><div class="pm-field pm-grow"><label>Search members</label><input type="search" placeholder="Name, email or project..." data-team-tab-filter="member-search"></div><div class="pm-field"><label>Team role</label><select data-team-tab-filter="member-role"><option value="">All roles</option><option value="lead">Team Lead</option><option value="member">Member</option></select></div><div class="pm-field"><label>Delivery signal</label><select data-team-tab-filter="member-risk"><option value="">All members</option><option value="overdue">Needs attention</option><option value="blocked">Blocked work</option><option value="clear">Clear</option></select></div></div><span class="pm-team-tab-summary" data-team-tab-visible>'+members.length+' members</span></div><div class="pm-team-data-table-wrap"><table class="pm-team-data-table"><thead><tr><th>Member</th><th>Team Role</th><th>Projects</th><th>Open Work</th><th>Delivery Signal</th><th>Actions</th></tr></thead><tbody>'+(members.length?members.map(function(m){var lead=String(m.team_member_role||'').toLowerCase()==='lead',risks=[];if(Number(m.overdue_work_count||0)>0)risks.push('overdue');if(Number(m.blocked_work_count||0)>0)risks.push('blocked');if(!risks.length)risks.push('clear');var risk=risks.join(' '),projects=memberProjects(d,m.user_id),signal=memberSignal(m),projectSearch=projects.map(function(p){return (p.project_code||'')+' '+(p.project_title||'')}).join(' ');return '<tr class="'+(Number(state.selectedMemberId)===Number(m.user_id)?'pm-team-member-row-selected':'')+'" data-team-member-row data-search="'+esc(((m.display_name||'')+' '+(m.email||'')+' '+projectSearch).toLowerCase())+'" data-role="'+(lead?'lead':'member')+'" data-risk="'+risk+'"><td><button class="pm-team-member-name-button" type="button" data-team-member-open="'+esc(m.user_id)+'"><span class="pm-member-avatar">'+esc(initials(m.display_name))+'</span><span><strong>'+esc(m.display_name||'ERP User')+'</strong><small>'+esc(m.email||'No email')+'</small></span></button></td><td><span class="pm-status-chip '+(lead?'pm-status-success':'')+'">'+(lead?'Team Lead':'Member')+'</span></td><td><span class="pm-team-project-count"><i data-lucide="briefcase-business"></i>'+projects.length+'</span></td><td>'+memberLoadHtml(m,maxOpen)+'</td><td><span class="pm-team-signal pm-signal-'+signal.key+'"><i data-lucide="'+signal.icon+'"></i>'+signal.label+'</span></td><td><div class="pm-team-inline-actions"><button class="pm-btn" type="button" data-team-member-open="'+esc(m.user_id)+'" title="View member details"><i data-lucide="panel-right-open"></i></button>'+(can&&!lead?'<button class="pm-btn" type="button" data-team-set-lead="'+esc(m.user_id)+'" title="Make Team Lead"><i data-lucide="crown"></i></button><button class="pm-btn" type="button" data-team-remove-member="'+esc(m.id)+'" title="Remove member"><i data-lucide="user-minus"></i></button>':'')+'</div></td></tr>'}).join(''):'<tr><td colspan="6"><div class="pm-team-empty">No active Team members.</div></td></tr>')+'</tbody></table></div>'}
        function projectsHtml(d){var projects=d.projects||[],members=d.members||[],status=String((d.team||{}).status||'').toLowerCase(),canManage=!!d.can_manage&&state.canManage&&status!=='archived',canAssignScope=!!d.can_assign_projects,canAssign=canAssignScope&&status==='active';var statuses={};projects.forEach(function(p){if(p.project_status)statuses[String(p.project_status)]=true});return (!canAssign&&canAssignScope?'<div class="pm-team-notice pm-is-warning"><i data-lucide="circle-pause"></i><span>Only active Teams can be assigned or updated on projects. Reactivate this Team from Edit before changing project participation.</span></div>':'')+(canAssign?'<div class="pm-team-project-assignment"><div class="pm-team-inline-actions" style="justify-content:flex-start"><select class="pm-input" data-team-project style="min-width:210px">'+projectOptions('')+'</select><select class="pm-input" data-team-project-role style="min-width:170px">'+roleOptions('')+'</select><button class="pm-btn pm-btn-primary" type="button" data-team-assign-project><i data-lucide="folder-plus"></i> Assign / Update</button></div><div><small class="pm-ui-panel-note">Choose which current Team members participate in this project. Existing work/history is never deleted when the selection changes.</small><div data-team-project-members>'+memberPickerHtml(members,[])+'</div></div></div>':'')+'<div class="pm-team-tab-toolbar"><div class="pm-team-tab-filters"><div class="pm-field pm-grow"><label>Search projects</label><input type="search" placeholder="Project, code, owner..." data-team-tab-filter="project-search"></div><div class="pm-field"><label>Project status</label><select data-team-tab-filter="project-status"><option value="">All statuses</option>'+Object.keys(statuses).sort().map(function(x){return '<option value="'+esc(x.toLowerCase())+'">'+esc(x)+'</option>'}).join('')+'</select></div></div><span class="pm-team-tab-summary" data-team-tab-visible>'+projects.length+' projects</span></div><div class="pm-team-data-table-wrap"><table class="pm-team-data-table"><thead><tr><th>Project</th><th>Status</th><th>Role</th><th>Members</th><th>Progress</th><th>Due</th><th>Actions</th></tr></thead><tbody>'+(projects.length?projects.map(function(p){var ps=String(p.project_status||'active'),health=String(p.project_health||'');return '<tr data-team-project-row data-search="'+esc(((p.project_title||'')+' '+(p.project_code||'')+' '+(p.project_owner_name||'')).toLowerCase())+'" data-status="'+esc(ps.toLowerCase())+'"><td><strong>'+esc(p.project_title||'Project')+'</strong><br><small>'+esc((p.project_code||'')+(p.project_owner_name?' · '+p.project_owner_name:''))+'</small><div class="pm-team-project-meta">'+(health?'<span class="pm-status-chip '+statusClass(health)+'">'+esc(health)+'</span>':'')+(p.project_priority?'<span class="pm-status-chip">'+esc(p.project_priority)+'</span>':'')+'</div></td><td><span class="pm-status-chip '+statusClass(ps)+'">'+esc(ps)+'</span></td><td>'+esc(p.default_project_role_name||'Project Member')+'<br><small>'+Number(p.allocation_percent||100)+'% Team allocation</small></td><td>'+Number(p.selected_member_count||0)+'</td><td><div class="pm-team-project-progress"><span>'+Number(p.project_progress||0)+'%</span><span class="pm-team-project-progress-bar"><span class="pm-team-project-progress-fill" style="width:'+Math.min(100,Math.max(0,Number(p.project_progress||0)))+'%"></span></span></div></td><td>'+esc(fmtDate(p.project_due_date))+'</td><td><div class="pm-team-inline-actions" style="justify-content:flex-start"><button class="pm-btn" type="button" data-team-open-project="'+esc(p.project_id)+'"><i data-lucide="external-link"></i> Open</button><button class="pm-btn" type="button" data-team-message-project="'+esc(p.project_id)+'"><i data-lucide="message-square"></i> Channel</button>'+(canAssign?'<button class="pm-btn" type="button" data-team-edit-project="'+esc(p.project_id)+'" title="Edit Team assignment"><i data-lucide="pencil"></i></button><button class="pm-btn" type="button" data-team-remove-project="'+esc(p.project_id)+'" title="Remove Team from project"><i data-lucide="unlink"></i></button>':'')+'</div></td></tr>'}).join(''):'<tr><td colspan="7"><div class="pm-team-empty">This Team is not assigned to any accessible project.</div></td></tr>')+'</tbody></table></div>'}
        function workHtml(d){var work=d.work_items||[],projects={},statuses={},priorities={},assignees={};work.forEach(function(w){projects[String(w.project_id)]=(w.project_code||'')+' · '+(w.project_title||'Project');if(w.status)statuses[String(w.status)]=true;if(w.priority)priorities[String(w.priority)]=true;if(Number(w.owner_user_id)>0)assignees[String(w.owner_user_id)]=w.owner_name||('User '+w.owner_user_id)});return '<div class="pm-team-work-toolbar"><div><strong>Active Team work</strong><div class="pm-ui-panel-note">Only active work explicitly assigned to this Team and visible in your project scope is shown.</div></div><span class="pm-status-chip">'+work.length+' active item'+(work.length===1?'':'s')+'</span></div><div class="pm-team-tab-toolbar"><div class="pm-team-tab-filters"><div class="pm-field pm-grow"><label>Search work</label><input type="search" placeholder="Code, title, project, assignee..." data-team-tab-filter="work-search"></div><div class="pm-field"><label>Project</label><select data-team-tab-filter="work-project"><option value="">All projects</option>'+Object.keys(projects).map(function(id){return '<option value="'+esc(id)+'">'+esc(projects[id])+'</option>'}).join('')+'</select></div><div class="pm-field"><label>Status</label><select data-team-tab-filter="work-status"><option value="">All statuses</option>'+Object.keys(statuses).sort().map(function(x){return '<option value="'+esc(x.toLowerCase())+'">'+esc(x)+'</option>'}).join('')+'</select></div><div class="pm-field"><label>Priority</label><select data-team-tab-filter="work-priority"><option value="">All priorities</option>'+Object.keys(priorities).sort().map(function(x){return '<option value="'+esc(x.toLowerCase())+'">'+esc(x)+'</option>'}).join('')+'</select></div><div class="pm-field"><label>Assignee</label><select data-team-tab-filter="work-assignee"><option value="">All assignees</option><option value="unassigned">Unassigned</option>'+Object.keys(assignees).map(function(id){return '<option value="'+esc(id)+'">'+esc(assignees[id])+'</option>'}).join('')+'</select></div><div class="pm-field"><label>Attention</label><select data-team-tab-filter="work-risk"><option value="">All work</option><option value="overdue">Overdue</option><option value="blocked">Blocked / rework</option><option value="due-soon">Due in 7 days</option></select></div></div><span class="pm-team-tab-summary" data-team-tab-visible>'+work.length+' items</span></div><div class="pm-team-data-table-wrap"><table class="pm-team-data-table"><thead><tr><th>Work Item</th><th>Project</th><th>Status</th><th>Assignee</th><th>Due</th><th>Priority</th></tr></thead><tbody>'+(work.length?work.map(function(w){var risks=[];if(Number(w.is_overdue||0))risks.push('overdue');if(Number(w.is_blocked||0))risks.push('blocked');if(Number(w.is_due_soon||0))risks.push('due-soon');var risk=risks.join(' ');return '<tr data-team-open-work data-team-work-row data-search="'+esc(((w.item_code||'')+' '+(w.title||'')+' '+(w.project_title||'')+' '+(w.owner_name||'')).toLowerCase())+'" data-project="'+esc(w.project_id)+'" data-status="'+esc(String(w.status||'').toLowerCase())+'" data-priority="'+esc(String(w.priority||'').toLowerCase())+'" data-assignee="'+esc(Number(w.owner_user_id)>0?w.owner_user_id:'unassigned')+'" data-risk="'+risk+'" data-work-id="'+esc(w.id)+'" data-work-project-id="'+esc(w.project_id)+'" data-work-code="'+esc(w.item_code||'WI')+'" data-work-title="'+esc(w.title||'Work Item')+'" data-work-type="'+esc(w.work_type||'Task')+'" data-work-project="'+esc(w.project_title||'Project')+'" data-work-status="'+esc(w.status||'To Do')+'" data-work-priority="'+esc(w.priority||'Normal')+'" data-work-owner="'+esc(w.owner_name||'Unassigned')+'" data-work-owner-user-id="'+esc(w.owner_user_id||'')+'" data-work-team-id="'+esc(state.selectedId)+'" data-work-team="'+esc((d.team||{}).team_name||'Team')+'" data-work-due="'+esc(w.due_date||'Not set')+'"><td><strong>'+esc(w.item_code||'WI')+'</strong><br><small>'+esc(w.title||'Work Item')+'</small></td><td>'+esc((w.project_code||'')+' · '+(w.project_title||'Project'))+'</td><td><span class="pm-status-chip '+(Number(w.is_blocked||0)?'pm-status-warning':'')+'">'+esc(w.status||'To Do')+'</span></td><td>'+esc(w.owner_name||'Unassigned')+'</td><td class="'+(Number(w.is_overdue||0)?'pm-overdue':'')+'">'+esc(fmtDate(w.due_date))+'</td><td>'+esc(w.priority||'Normal')+'</td></tr>'}).join(''):'<tr><td colspan="6"><div class="pm-team-empty">No active work is currently assigned to this Team.</div></td></tr>')+'</tbody></table></div>'}
        function fmtHours(value){var n=Number(value||0);if(!isFinite(n))n=0;return (Math.round(n*10)/10).toFixed((Math.round(n*10)%10)?1:0)+'h'}
        function capacityStatusClass(key){key=String(key||'available').toLowerCase();if(key==='overloaded')return 'pm-capacity-overloaded';if(key==='high')return 'pm-capacity-high';if(key==='balanced')return 'pm-capacity-balanced';return 'pm-capacity-available'}
        function capacityWeekLabel(start,end){if(!start)return 'Current week';var a=new Date(start+'T12:00:00'),b=end?new Date(end+'T12:00:00'):null;if(isNaN(a.getTime()))return start;var left=a.toLocaleDateString(undefined,{day:'2-digit',month:'short'}),right=b&&!isNaN(b.getTime())?b.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'}):'';return left+(right?' – '+right:'')}
        function shiftCapacityWeek(week,days){var d=week?new Date(week+'T12:00:00'):new Date();if(isNaN(d.getTime()))d=new Date();d.setDate(d.getDate()+Number(days||0));return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')}
        function loadCapacityWeek(week){if(!state.selectedId||state.capacityLoading)return;state.capacityLoading=true;var target=week||'';PM.apiGet('teams/'+encodeURIComponent(state.selectedId)+'/capacity'+(target?'?week='+encodeURIComponent(target):'')).then(function(capacity){if(!state.detail)return;state.detail.capacity=capacity||{};state.capacityWeek=(capacity&&capacity.week_start)||target||'';state.capacityLoading=false;renderWorkspace()}).catch(function(err){state.capacityLoading=false;toast('Capacity unavailable',err.message||'Unable to load Team capacity.','danger')})}
        function workloadHtml(d){
            var cap=d.capacity||{},summary=cap.summary||{},members=Array.isArray(cap.members)?cap.members:[],projects=Array.isArray(cap.project_distribution)?cap.project_distribution:[];
            var stats=d.work_stats||{},open=Number(stats.open_work_count||0),overdue=Number(stats.overdue_work_count||0),blocked=Number(stats.blocked_work_count||0),dueSoon=Number(stats.due_soon_work_count||0);
            var can=!!cap.can_manage&&!!d.can_manage&&state.canManage&&String((d.team||{}).status||'').toLowerCase()!=='archived';
            var persistence=Number(cap.persistence_available||0)===1;
            var teamUtil=Number(summary.utilization_percent||0),totalCap=Number(summary.total_capacity_hours||0),allocated=Number(summary.allocated_hours||0),available=Number(summary.available_hours||0),overloaded=Number(summary.overloaded_members||0),high=Number(summary.high_members||0),unscheduled=Number(summary.unscheduled_work_count||0),unestimated=Number(summary.unestimated_work_count||0);
            var weekStart=cap.week_start||state.capacityWeek||'',weekEnd=cap.week_end||'';
            var memberRows=members.length?members.map(function(m){var util=Number(m.utilization_percent||0),statusKey=String(m.capacity_status||'available'),statusLabel=m.capacity_status_label||'Available',signals=[];if(Number(m.carryover_work_count||0)>0)signals.push(Number(m.carryover_work_count||0)+' carryover');if(Number(m.unscheduled_work_count||0)>0)signals.push(Number(m.unscheduled_work_count||0)+' unscheduled');if(Number(m.unestimated_work_count||0)>0)signals.push(Number(m.unestimated_work_count||0)+' unestimated');if(Number(m.blocked_work_count||0)>0)signals.push(Number(m.blocked_work_count||0)+' blocked');return '<tr><td><span class="pm-team-capacity-member"><span class="pm-member-avatar">'+esc(initials(m.display_name))+'</span><span><strong>'+esc(m.display_name||'ERP User')+'</strong><small>'+esc(String(m.team_member_role||'').toLowerCase()==='lead'?'Team Lead':'Member')+'</small></span></span></td><td>'+(can?'<div class="pm-team-capacity-edit"><input type="number" min="0" max="168" step="0.5" value="'+esc(Number(m.capacity_hours||0))+'" data-team-capacity-hours="'+esc(m.user_id)+'" aria-label="Weekly capacity hours for '+esc(m.display_name||'member')+'"><span>h</span><button class="pm-btn" type="button" data-team-capacity-save="'+esc(m.user_id)+'" title="Save weekly capacity"><i data-lucide="save"></i></button></div>':'<strong>'+fmtHours(m.capacity_hours)+'</strong>')+'</td><td><strong>'+fmtHours(m.allocated_hours)+'</strong><small class="pm-team-capacity-sub">'+Number(m.scheduled_work_count||0)+' scheduled items</small></td><td><strong>'+fmtHours(m.available_hours)+'</strong></td><td><div class="pm-team-capacity-util"><div class="pm-team-capacity-util-head"><strong>'+Math.round(util*10)/10+'%</strong><span class="pm-team-capacity-state '+capacityStatusClass(statusKey)+'">'+esc(statusLabel)+'</span></div><span class="pm-team-capacity-track"><span class="pm-team-capacity-fill '+capacityStatusClass(statusKey)+'" style="width:'+Math.min(100,Math.max(0,util))+'%"></span></span></div></td><td><small class="pm-team-capacity-signals">'+esc(signals.length?signals.join(' · '):'No planning exceptions')+'</small></td></tr>'}).join(''):'<tr><td colspan="6"><div class="pm-team-empty">No active Team members are available for capacity planning.</div></td></tr>';
            var projectRows=projects.length?projects.map(function(p){return '<button class="pm-team-capacity-project" type="button" data-team-open-project="'+esc(p.project_id)+'"><span><strong>'+esc((p.project_code||'')+' · '+(p.project_title||'Project'))+'</strong><small>'+Number(p.work_item_count||0)+' scheduled work items</small></span><span><strong>'+fmtHours(p.allocated_hours)+'</strong><small>'+Number(p.allocation_percent||0)+'% of planned load</small></span><span class="pm-team-capacity-project-track"><span style="width:'+Math.min(100,Math.max(2,Number(p.allocation_percent||0)))+'%"></span></span></button>'}).join(''):'<div class="pm-team-empty">No scheduled estimated Team work falls in this week yet.</div>';
            return '<div class="pm-team-capacity-toolbar"><div><span class="pm-team-eyebrow">PLANNING WINDOW</span><h3>'+esc(capacityWeekLabel(weekStart,weekEnd))+'</h3><p>Planned allocation uses active Team work estimates and schedule dates. Timesheets will add actual utilization later.</p></div><div class="pm-team-capacity-week-actions"><button class="pm-btn" type="button" data-team-capacity-shift="-7" title="Previous week"><i data-lucide="chevron-left"></i></button><button class="pm-btn" type="button" data-team-capacity-current>Current week</button><button class="pm-btn" type="button" data-team-capacity-shift="7" title="Next week"><i data-lucide="chevron-right"></i></button></div></div>'
                +(!persistence?'<div class="pm-team-notice pm-is-warning"><i data-lucide="database"></i><span><strong>Capacity persistence is not installed yet.</strong> Weekly hours cannot be saved until <code>PMS_Teams_Phase3_Workload_Capacity_Patch.sql</code> is applied. Unset capacity is shown as Not set (no invented default).</span></div>':'')
                +(persistence&&Number(summary.capacity_unset_members||0)>0?'<div class="pm-team-notice"><i data-lucide="info"></i><span><strong>'+Number(summary.capacity_unset_members||0)+' member(s) have no capacity set</strong> for this planning week. Enter 0–168 hours explicitly; PMS does not invent a default.</span></div>':'')
                +'<div class="pm-team-capacity-summary"><article><span>Total capacity</span><strong>'+fmtHours(totalCap)+'</strong><small>'+Number(summary.member_count||0)+' active members</small></article><article><span>Planned allocation</span><strong>'+fmtHours(allocated)+'</strong><small>'+Math.round(teamUtil*10)/10+'% utilized</small></article><article><span>Remaining</span><strong>'+fmtHours(available)+'</strong><small>Before over-allocation</small></article><article class="'+(overloaded?'pm-is-danger':'')+'"><span>Overloaded</span><strong>'+overloaded+'</strong><small>'+high+' high-utilization members</small></article><article class="'+((unscheduled+unestimated)>0?'pm-is-warning':'')+'"><span>Planning gaps</span><strong>'+(unscheduled+unestimated)+'</strong><small>'+unscheduled+' unscheduled · '+unestimated+' unestimated</small></article></div>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><div><strong>Member capacity</strong><small>Weekly planned load by person</small></div><span class="pm-team-capacity-legend"><span><i class="pm-capacity-dot pm-capacity-available"></i>Available</span><span><i class="pm-capacity-dot pm-capacity-balanced"></i>Balanced</span><span><i class="pm-capacity-dot pm-capacity-high"></i>High</span><span><i class="pm-capacity-dot pm-capacity-overloaded"></i>Overloaded</span></span></div><div class="pm-team-section-body pm-team-capacity-table-wrap"><table class="pm-team-data-table pm-team-capacity-table"><thead><tr><th>Member</th><th>Weekly Capacity</th><th>Planned</th><th>Remaining</th><th>Utilization</th><th>Planning Signals</th></tr></thead><tbody>'+memberRows+'</tbody></table></div></section>'
                +'<div class="pm-team-capacity-lower"><section class="pm-team-section"><div class="pm-team-section-head"><div><strong>Project distribution</strong><small>Where this week\'s planned hours are going</small></div></div><div class="pm-team-section-body"><div class="pm-team-capacity-projects">'+projectRows+'</div></div></section><section class="pm-team-section"><div class="pm-team-section-head"><div><strong>Delivery signals</strong><small>Operational work requiring attention</small></div></div><div class="pm-team-section-body"><div class="pm-team-workload-summary"><div class="pm-team-workload-summary-card"><span>Open work</span><strong>'+open+'</strong></div><div class="pm-team-workload-summary-card"><span>Overdue</span><strong>'+overdue+'</strong></div><div class="pm-team-workload-summary-card"><span>Blocked</span><strong>'+blocked+'</strong></div><div class="pm-team-workload-summary-card"><span>Due soon</span><strong>'+dueSoon+'</strong></div></div><p class="pm-team-workload-note">Capacity only counts time-based estimates (<strong>minutes, hours, days or weeks</strong>). Story points stay separate and are never silently converted into hours.</p></div></section></div>'
                +'<section class="pm-team-section"><div class="pm-team-section-head"><div><strong>Active Team work</strong><small>Operational detail behind the capacity signals</small></div></div><div class="pm-team-section-body pm-team-capacity-work">'+workHtml(d)+'</div></section>';
        }

        function settingsHtml(d){
            var t=d.team||{},can=!!d.can_manage&&state.canManage&&String(t.status||'').toLowerCase()!=='archived';
            return '<section class="pm-team-section"><div class="pm-team-section-head"><strong>Team settings</strong><small>Current operational configuration</small></div><div class="pm-team-section-body"><div class="pm-team-settings-grid"><div class="pm-team-setting-card"><label>Team name</label><strong>'+esc(t.team_name||'Team')+'</strong><p>The display name used across PMS collaboration and project assignment.</p></div><div class="pm-team-setting-card"><label>Team code</label><strong>'+esc(t.team_code||'Not set')+'</strong><p>Stable identifier used for Team references.</p></div><div class="pm-team-setting-card"><label>Team lead</label><strong>'+esc(t.lead_name||'Not assigned')+'</strong><p>Primary delivery owner for this Team.</p></div><div class="pm-team-setting-card"><label>Status</label><strong>'+esc(t.status||'active')+'</strong><p>Inactive and archived Teams retain history but cannot receive new assignments.</p></div><div class="pm-team-setting-card" style="grid-column:1/-1"><label>Description</label><strong>Team purpose</strong><p>'+esc(t.description||'No description has been added yet.')+'</p></div></div>'+(can?'<div class="pm-actions" style="margin-top:12px"><button class="pm-btn pm-btn-primary" type="button" data-team-edit><i data-lucide="pencil"></i> Edit Team</button></div>':'')+'</div></section>';
        }
        function activityDayLabel(value){if(!value)return 'Earlier';var d=new Date(String(value).replace(' ','T'));if(isNaN(d.getTime()))return 'Earlier';var now=new Date(),today=new Date(now.getFullYear(),now.getMonth(),now.getDate()),day=new Date(d.getFullYear(),d.getMonth(),d.getDate()),diff=Math.round((today-day)/86400000);if(diff===0)return 'Today';if(diff===1)return 'Yesterday';return d.toLocaleDateString(undefined,{day:'2-digit',month:'short',year:'numeric'})}
        function activityTypeLabel(key){key=String(key||'activity').replace(/_/g,' ');return key.replace(/\b\w/g,function(c){return c.toUpperCase()})}
        function activityHtml(d){var activity=d.activity||[],types={};activity.forEach(function(a){if(a.action_key)types[String(a.action_key)]=activityTypeLabel(a.action_key)});var lastDay='';var rows=activity.map(function(a){var day=activityDayLabel(a.created_at),head=day!==lastDay?'<div class="pm-team-activity-day">'+esc(day)+'</div>':'';lastDay=day;return head+'<div class="pm-team-activity-row" data-team-activity-row data-search="'+esc(((a.message||'')+' '+(a.actor_name||'')+' '+(a.action_key||'')).toLowerCase())+'" data-type="'+esc(String(a.action_key||'').toLowerCase())+'"><span class="pm-team-activity-icon"><i data-lucide="activity"></i></span><span class="pm-team-activity-copy"><strong>'+esc(a.message||'Team activity')+'</strong><small>'+esc((a.actor_name||'PMS')+' · '+activityTypeLabel(a.action_key))+'</small></span><span class="pm-team-activity-time">'+esc(timeAgo(a.created_at))+'</span></div>'}).join('');return '<div class="pm-team-tab-toolbar"><div class="pm-team-tab-filters"><div class="pm-field pm-grow"><label>Search activity</label><input type="search" placeholder="Event, user, action..." data-team-tab-filter="activity-search"></div><div class="pm-field"><label>Event type</label><select data-team-tab-filter="activity-type"><option value="">All events</option>'+Object.keys(types).sort().map(function(key){return '<option value="'+esc(key.toLowerCase())+'">'+esc(types[key])+'</option>'}).join('')+'</select></div></div><span class="pm-team-tab-summary" data-team-tab-visible>'+activity.length+' events</span></div><section class="pm-team-section"><div class="pm-team-section-head"><strong>Team activity</strong><small>Team, membership and project-assignment events</small></div><div class="pm-team-section-body">'+(activity.length?'<div class="pm-team-activity">'+rows+'</div>':'<div class="pm-team-empty">No Team activity recorded yet.</div>')+'</div></section>'}
        function tabBodyHtml(d){if(state.tab==='members')return membersHtml(d);if(state.tab==='projects')return projectsHtml(d);if(state.tab==='work')return workloadHtml(d);if(state.tab==='activity')return activityHtml(d);if(state.tab==='settings')return settingsHtml(d);return overviewHtml(d)}
        function filterValue(name){var el=q('[data-team-tab-filter="'+name+'"]');return el?String(el.value||'').trim().toLowerCase():''}
        function applyTabFilters(){var rows=[],query='',visible=0;if(state.tab==='members'){rows=qa('[data-team-member-row]');query=filterValue('member-search');var role=filterValue('member-role'),risk=filterValue('member-risk');rows.forEach(function(r){var ok=(!query||String(r.dataset.search||'').indexOf(query)!==-1)&&(!role||r.dataset.role===role)&&(!risk||String(r.dataset.risk||'').split(/\s+/).indexOf(risk)!==-1);r.hidden=!ok;if(ok)visible++})}else if(state.tab==='projects'){rows=qa('[data-team-project-row]');query=filterValue('project-search');var ps=filterValue('project-status');rows.forEach(function(r){var ok=(!query||String(r.dataset.search||'').indexOf(query)!==-1)&&(!ps||r.dataset.status===ps);r.hidden=!ok;if(ok)visible++})}else if(state.tab==='work'){rows=qa('[data-team-work-row]');query=filterValue('work-search');var project=filterValue('work-project'),status=filterValue('work-status'),priority=filterValue('work-priority'),assignee=filterValue('work-assignee'),risk=filterValue('work-risk');rows.forEach(function(r){var ok=(!query||String(r.dataset.search||'').indexOf(query)!==-1)&&(!project||r.dataset.project===project)&&(!status||r.dataset.status===status)&&(!priority||r.dataset.priority===priority)&&(!assignee||r.dataset.assignee===assignee)&&(!risk||String(r.dataset.risk||'').split(/\s+/).indexOf(risk)!==-1);r.hidden=!ok;if(ok)visible++})}else if(state.tab==='activity'){rows=qa('[data-team-activity-row]');query=filterValue('activity-search');var type=filterValue('activity-type');rows.forEach(function(r){var ok=(!query||String(r.dataset.search||'').indexOf(query)!==-1)&&(!type||r.dataset.type===type);r.hidden=!ok;if(ok)visible++});qa('.pm-team-activity-day').forEach(function(day){var next=day.nextElementSibling,has=false;while(next&&!next.classList.contains('pm-team-activity-day')){if(next.matches('[data-team-activity-row]')&&!next.hidden){has=true;break}next=next.nextElementSibling}day.hidden=!has})}var summary=q('[data-team-tab-visible]');if(summary&&rows.length)summary.textContent=visible+' of '+rows.length+(state.tab==='members'?' members':state.tab==='projects'?' projects':state.tab==='work'?' items':' events')}
        function workspaceHtml(d){
            var t=d.team||{},members=d.members||[],projects=d.projects||[],stats=d.work_stats||{};
            var can=!!d.can_manage&&state.canManage,canEdit=can&&String(t.status||'').toLowerCase()!=='archived';
            return '<div class="pm-team-workspace-head"><div class="pm-team-identity"><span class="pm-team-avatar pm-team-avatar-lg">'+esc(initials(t.team_name))+'</span><div class="pm-team-identity-copy"><div class="pm-team-identity-line"><h2>'+esc(t.team_name||'Team')+'</h2><span class="pm-status-chip '+statusClass(t.status)+'">'+esc(t.status||'active')+'</span></div><div class="pm-team-workspace-meta"><span><i data-lucide="crown"></i>'+esc(t.lead_name||'No Team Lead')+'</span><span><i data-lucide="users-round"></i>'+members.length+' members</span><span><i data-lucide="briefcase-business"></i>'+projects.length+' projects</span><span><i data-lucide="list-checks"></i>'+Number(stats.open_work_count||0)+' open work</span></div></div></div><div class="pm-team-head-actions">'
                +(PM.canOpenPage&&PM.canOpenPage('messages')?'<button class="pm-btn pm-btn-primary" type="button" data-team-message><i data-lucide="message-square"></i> Message Team</button>':'')
                +(canEdit?'<button class="pm-btn" type="button" data-team-edit><i data-lucide="pencil"></i> Edit Team</button>':'')
                +(can&&String(t.status||'').toLowerCase()!=='archived'?'<button class="pm-btn" type="button" data-team-archive title="Archive Team"><i data-lucide="archive"></i></button>':'')
                +'</div></div>'+teamTabsHtml(d)+'<div class="pm-team-workspace-body">'+tabBodyHtml(d)+'</div>';
        }
        function renderWorkspace(){var host=q('[data-team-workspace]');if(!state.selectedId){host.hidden=false;q('[data-team-form]').hidden=true;host.innerHTML='<div class="pm-team-empty"><strong>Select a Team</strong>Choose a team from the directory to open its workspace.</div>';return}if(!state.detail){host.hidden=false;q('[data-team-form]').hidden=true;host.innerHTML='<div class="pm-team-skeleton" aria-label="Loading Team workspace"><div class="pm-team-skeleton-line"></div><div class="pm-team-skeleton-line"></div><div class="pm-team-skeleton-line"></div><div class="pm-team-skeleton-line"></div></div>';return}host.hidden=false;q('[data-team-form]').hidden=true;host.innerHTML=workspaceHtml(state.detail);if(state.tab==='projects')syncProjectAssignmentEditor();applyTabFilters();icons()}
        function loadDetail(id){state.selectedId=Number(id)||0;state.detail=null;state.capacityWeek='';setUrlState();renderDirectory();renderWorkspace();if(!state.selectedId)return;PM.apiGet('teams/'+encodeURIComponent(state.selectedId)).then(function(d){if(Number(state.selectedId)!==Number(id))return;state.detail=d||{};state.capacityWeek=(state.detail.capacity&&state.detail.capacity.week_start)||'';renderWorkspace()}).catch(function(e){toast('Team unavailable',e.message||'Unable to load Team.','danger');q('[data-team-workspace]').innerHTML='<div class="pm-team-empty"><strong>Team unavailable</strong>'+esc(e.message||'Unable to load Team.')+'<div class="pm-team-empty-actions"><button class="pm-btn" type="button" data-team-retry><i data-lucide="refresh-cw"></i> Retry</button></div></div>';icons()})}
        function load(){PM.apiGet('teams/data?include_archived=1').then(function(d){state.teams=d.teams||[];state.users=d.directory_users||[];state.projects=d.projects||[];state.roles=d.project_roles||[];state.canManage=!!d.can_manage;filterProjectOptions();filterLeadOptions();updateStatusCounts();updateKpis();renderDirectory();q('[data-team-new]').hidden=!state.canManage;var exists=state.selectedId&&state.teams.some(function(t){return Number(t.id)===Number(state.selectedId)});if(exists)loadDetail(state.selectedId);else if(state.teams.length)loadDetail(state.teams[0].id);else{state.selectedId=0;state.detail=null;renderWorkspace()}icons()}).catch(function(e){q('[data-team-directory-list]').innerHTML='<div class="pm-team-empty"><strong>Teams unavailable</strong>'+esc(e.message||'Unable to load Teams.')+'<div class="pm-team-empty-actions"><button class="pm-btn" type="button" data-team-refresh><i data-lucide="refresh-cw"></i> Retry</button></div></div>';toast('Teams unavailable',e.message||'Unable to load Teams.','danger');icons()})}
        function openForm(team){var host=q('[data-team-workspace]'),form=q('[data-team-form]');host.hidden=true;form.hidden=false;var save=form.querySelector('button[type="submit"]');if(save)save.disabled=false;q('[data-team-form-id]').value=team?team.id:'';q('[data-team-form-name]').value=team?team.team_name:'';q('[data-team-form-code]').value=team?team.team_code:'';q('[data-team-form-code]').readOnly=!!team;q('[data-team-form-lead]').innerHTML=userOptions(team?team.lead_user_id:'');q('[data-team-form-description]').value=team?(team.description||''):'';q('[data-team-status-field]').hidden=!team;q('[data-team-form-status]').value=team?(team.status||'active'):'active';icons()}
        function closeForm(){q('[data-team-form]').hidden=true;q('[data-team-workspace]').hidden=false;renderWorkspace()}
        function clearFilters(){q('[data-team-filter="text"]').value='';q('[data-team-filter="project"]').value='';q('[data-team-filter="lead"]').value='';q('[data-team-filter="status"]').value='';state.statusScope='all';qa('[data-team-status-scope]').forEach(function(b){b.classList.toggle('pm-is-active',b.getAttribute('data-team-status-scope')==='all')});renderDirectory()}
        root.addEventListener('click',function(e){
            var row=e.target.closest('[data-team-row]');if(row){loadDetail(row.getAttribute('data-team-row'));return}
            var scope=e.target.closest('[data-team-status-scope]');if(scope){state.statusScope=scope.getAttribute('data-team-status-scope')||'all';qa('[data-team-status-scope]').forEach(function(b){b.classList.toggle('pm-is-active',b===scope)});renderDirectory();return}
            var tab=e.target.closest('[data-team-tab]');if(tab){state.tab=tab.getAttribute('data-team-tab')||'overview';setUrlState();renderWorkspace();return}
            if(e.target.closest('[data-team-message]')){openMessagesFor('team',state.selectedId);return}
            var mp=e.target.closest('[data-team-message-project]');if(mp){openMessagesFor('project',Number(mp.getAttribute('data-team-message-project')||0));return}
            var op=e.target.closest('[data-team-open-project]');if(op){openProject(Number(op.getAttribute('data-team-open-project')||0));return}
            var work=e.target.closest('[data-team-open-work]');if(work&&typeof PM.openWorkItemDetail==='function'){PM.openWorkItemDetail(work);return}
            var memberOpen=e.target.closest('[data-team-member-open]');if(memberOpen){state.selectedMemberId=Number(memberOpen.getAttribute('data-team-member-open')||0);state.tab='members';setUrlState();renderWorkspace();return}
            if(e.target.closest('[data-team-member-close]')){state.selectedMemberId=0;renderWorkspace();return}
            if(e.target.closest('[data-team-refresh]')){load();return}
            var capShift=e.target.closest('[data-team-capacity-shift]');if(capShift){var shift=Number(capShift.getAttribute('data-team-capacity-shift')||0);loadCapacityWeek(shiftCapacityWeek(state.capacityWeek||'',shift));return}
            if(e.target.closest('[data-team-capacity-current]')){loadCapacityWeek('');return}
            var capSave=e.target.closest('[data-team-capacity-save]');if(capSave){var capUser=Number(capSave.getAttribute('data-team-capacity-save')||0),capInput=q('[data-team-capacity-hours="'+capUser+'"]');if(!capUser||!capInput)return;var capHours=String(capInput.value||'').trim();if(capHours===''||isNaN(Number(capHours))||Number(capHours)<0||Number(capHours)>168){toast('Invalid capacity','Enter weekly capacity between 0 and 168 hours.','warning');return}capSave.disabled=true;PM.apiPost('teams/'+state.selectedId+'/members/'+capUser+'/capacity',{week_start:state.capacityWeek||'',capacity_hours:capHours}).then(function(capacity){if(state.detail){state.detail.capacity=capacity||state.detail.capacity;state.capacityWeek=(capacity&&capacity.week_start)||state.capacityWeek}toast('Capacity updated','Weekly capacity was saved for this planning week.','success');renderWorkspace()}).catch(function(err){capSave.disabled=false;toast('Capacity not updated',err.message||'Unable to save weekly capacity.','danger')});return}
            if(e.target.closest('[data-team-retry]')){loadDetail(state.selectedId);return}
            if(e.target.closest('[data-team-new]')){openForm(null);return}
            if(e.target.closest('[data-team-edit]')){openForm(selectedDetailTeam());return}
            if(e.target.closest('[data-team-form-cancel]')){closeForm();return}
            var add=e.target.closest('[data-team-add-member]');if(add){var sel=q('[data-team-add-user]'),uid=sel?sel.value:'';if(!uid){toast('Select a user','Choose an ERP user first.','warning');return}add.disabled=true;PM.apiPost('teams/'+state.selectedId+'/members/store',{user_id:uid}).then(function(d){state.detail=d||state.detail;toast('Member added','ERP user added to Team.','success');load()}).catch(function(err){add.disabled=false;toast('Member not added',err.message||'Unable to add Team member.','danger')});return}
            var rm=e.target.closest('[data-team-remove-member]');if(rm){if(!window.confirm('Remove this member from the Team? Existing project/work history will remain.'))return;PM.apiPost('teams/members/remove/'+rm.getAttribute('data-team-remove-member'),{}).then(function(d){state.detail=d||state.detail;toast('Member removed','Team membership removed.','success');load()}).catch(function(err){toast('Member not removed',err.message||'Unable to remove Team member.','danger')});return}
            var lead=e.target.closest('[data-team-set-lead]');if(lead){var leadId=Number(lead.getAttribute('data-team-set-lead')||0),member=(state.detail&&state.detail.members||[]).find(function(m){return Number(m.user_id)===leadId});if(!leadId)return;if(!window.confirm('Make '+((member&&member.display_name)||'this member')+' the Team Lead?'))return;lead.disabled=true;PM.apiPost('teams/update/'+state.selectedId,{lead_user_id:leadId}).then(function(d){state.detail=d||state.detail;toast('Team Lead updated',((member&&member.display_name)||'Selected member')+' is now the Team Lead.','success');load()}).catch(function(err){lead.disabled=false;toast('Team Lead not updated',err.message||'Unable to change Team Lead.','danger')});return}
            var ep=e.target.closest('[data-team-edit-project]');if(ep){state.tab='projects';renderWorkspace();var ps=q('[data-team-project]');if(ps){ps.value=ep.getAttribute('data-team-edit-project')||'';syncProjectAssignmentEditor();ps.scrollIntoView({behavior:'smooth',block:'nearest'})}return}
            var ap=e.target.closest('[data-team-assign-project]');if(ap){var ps=q('[data-team-project]'),rs=q('[data-team-project-role]');if(!ps||!ps.value){toast('Select a project','Choose a project first.','warning');return}var memberIds=qa('[data-team-project-member]:checked').map(function(node){return node.value}).filter(Boolean);if(!memberIds.length){toast('Select Team members','Choose at least one Team member for this project.','warning');return}ap.disabled=true;PM.apiPost('teams/'+state.selectedId+'/projects/assign',{project_id:ps.value,project_role_id:rs?rs.value:'',allocation_percent:100,member_user_ids:memberIds}).then(function(){toast('Team assignment saved','Selected Team members are linked to the project.','success');load()}).catch(function(err){ap.disabled=false;toast('Team not assigned',err.message||'Unable to assign Team.','danger')});return}
            var rp=e.target.closest('[data-team-remove-project]');if(rp){if(!window.confirm('Remove this Team link from the project? Project members and work history will remain.'))return;PM.apiPost('teams/'+state.selectedId+'/projects/remove',{project_id:rp.getAttribute('data-team-remove-project')}).then(function(){toast('Team removed from project','Historical member/work records were preserved.','success');load()}).catch(function(err){toast('Team not removed',err.message||'Unable to remove Team from project.','danger')});return}
            if(e.target.closest('[data-team-archive]')){var t=selectedDetailTeam();if(!t||!window.confirm('Archive '+t.team_name+'? Project/member history will be preserved.'))return;PM.apiPost('teams/archive/'+state.selectedId,{}).then(function(){toast('Team archived','Team archived without deleting history.','success');state.selectedId=0;load()}).catch(function(err){toast('Team not archived',err.message||'Unable to archive Team.','danger')});return}
            if(e.target.closest('[data-team-filter-reset]')){clearFilters();return}
        });
        root.addEventListener('input',function(e){if(e.target.matches('[data-team-filter]'))renderDirectory();if(e.target.matches('[data-team-tab-filter]'))applyTabFilters()});
        root.addEventListener('change',function(e){if(e.target.matches('[data-team-filter]'))renderDirectory();if(e.target.matches('[data-team-project]'))syncProjectAssignmentEditor();if(e.target.matches('[data-team-tab-filter]'))applyTabFilters()});
        q('[data-team-form]').addEventListener('submit',function(e){e.preventDefault();var id=q('[data-team-form-id]').value,name=q('[data-team-form-name]').value.trim();if(!name){toast('Team name required','Enter a Team name.','warning');return}var payload={team_name:name,team_code:q('[data-team-form-code]').value.trim(),lead_user_id:q('[data-team-form-lead]').value,description:q('[data-team-form-description]').value.trim()};if(id)payload.status=q('[data-team-form-status]').value;var button=e.currentTarget.querySelector('button[type="submit"]');button.disabled=true;PM.apiPost(id?'teams/update/'+id:'teams/store',payload).then(function(d){var team=(d.team||{});toast(id?'Team updated':'Team created',name+' was saved.','success');closeForm();state.selectedId=team.id||id||0;state.tab='overview';load()}).catch(function(err){button.disabled=false;toast('Team not saved',err.message||'Unable to save Team.','danger')})});
        if(typeof URL!=='undefined'){var params=new URL(window.location.href).searchParams;state.selectedId=Number(params.get('pm_team_workspace_id')||0);var tab=params.get('pm_team_tab')||'overview';if(['overview','members','projects','work','activity','settings'].indexOf(tab)!==-1)state.tab=tab}
        load();
    }());
    </script>
</section>

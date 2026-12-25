<?php if (!function_exists('tmov_e')) { function tmov_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="tmov-page" data-talent-overview data-endpoint="<?= site_url('hrms/admin/talent/overview') ?>">
<style>
/* ── Token aliases ─────────────────────────────────────── */
.tmov-page {
  --tmov-bg:             var(--ems-surface);
  --tmov-soft:           var(--ems-surface-soft);
  --tmov-hover:          var(--ems-control-hover-bg);
  --tmov-text:           var(--ems-text);
  --tmov-deep:           var(--ems-text-deep);
  --tmov-muted:          var(--ems-muted);
  --tmov-border:         var(--ems-border-card);
  --tmov-border-soft:    var(--ems-border-soft);
  --tmov-border-control: var(--ems-border-control);
  --tmov-primary:        var(--ems-primary);
  --tmov-primary-soft:   var(--ems-primary-soft);
  --tmov-shadow:         var(--ems-shadow-card);
  --tmov-shadow-hover:   var(--ems-shadow-card-hover);
  --tmov-radius:         var(--ems-radius-lg);
  --tmov-radius-sm:      var(--ems-radius-md);
  --tmov-radius-xs:      var(--ems-radius-sm);

  display: grid;
  gap: 20px;
  min-width: 0;
  color: var(--tmov-text);
}
.tmov-page * { box-sizing: border-box; }

/* ── Sub-navigation ────────────────────────────────────── */
.tmov-subnav {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 5px;
  border: 1px solid var(--tmov-border);
  border-radius: var(--ems-radius-xl);
  background: var(--tmov-soft);
  overflow: auto;
  scrollbar-width: none;
}
.tmov-subnav::-webkit-scrollbar { display: none; }

.tmov-subnav a {
  height: 34px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0 12px;
  border-radius: var(--ems-radius-md);
  color: var(--tmov-muted);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  text-decoration: none;
  flex: 0 0 auto;
  transition: background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
}
.tmov-subnav a:hover { background: var(--tmov-hover); color: var(--tmov-deep); }
.tmov-subnav a.active { background: var(--tmov-bg); color: var(--tmov-primary); box-shadow: var(--tmov-shadow); }

/* FIX: lucide <i> tags render as inline — force them to be
   proper block/flex children so they don't add mystery height */
.tmov-subnav svg,
.tmov-subnav i {
  width: 14px;
  height: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  line-height: 1;
}
.tmov-subnav i svg { width: 14px; height: 14px; }

/* ── Page header ───────────────────────────────────────── */
.tmov-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.tmov-title {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}
.tmov-title-icon {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  border-radius: var(--tmov-radius-sm);
  color: var(--tmov-primary);
  background: var(--tmov-primary-soft);
  flex: 0 0 auto;
}
/* FIX: lucide injects an svg inside the <i>; target both */
.tmov-title-icon i,
.tmov-title-icon svg {
  width: 19px;
  height: 19px;
  display: flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
}
.tmov-title-icon i svg { width: 19px; height: 19px; }
.tmov-title h1 {
  margin: 0;
  color: var(--tmov-deep);
  font-size: clamp(20px, 2vw, 28px);
  line-height: 1.05;
  font-weight: 700;
  letter-spacing: -0.04em;
}
.tmov-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  flex-wrap: wrap;
}

/* ── Buttons ───────────────────────────────────────────── */
.tmov-btn {
  min-height: 36px;
  border: 1px solid var(--tmov-border-control);
  border-radius: var(--tmov-radius-sm);
  background: var(--tmov-bg);
  color: var(--tmov-deep);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 0 14px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  white-space: nowrap;
  transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
}
.tmov-btn:hover {
  background: var(--tmov-hover);
  border-color: var(--ems-border-control-hover);
  transform: translateY(-1px);
}
.tmov-btn i,
.tmov-btn svg {
  width: 14px;
  height: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  line-height: 1;
}
.tmov-btn i svg { width: 14px; height: 14px; }

/* ── Panel ─────────────────────────────────────────────── */
.tmov-panel {
  min-width: 0;
  overflow: hidden;
  background: var(--tmov-bg);
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius);
  box-shadow: var(--tmov-shadow);
  padding: 20px;
  margin: 6px;
}
.tmov-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--tmov-border-soft);
}
.tmov-panel-head h2 {
  margin: 0;
  color: var(--tmov-deep);
  font-size: 13.5px;
  line-height: 1.2;
  font-weight: 700;
  letter-spacing: -0.02em;
}
.tmov-panel-head a {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--tmov-primary);
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}
.tmov-panel-head a i,
.tmov-panel-head a svg {
  width: 13px;
  height: 13px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex: 0 0 auto;
  line-height: 1;
}
.tmov-panel-head a i svg { width: 13px; height: 13px; }

/* ── Layouts / grids ───────────────────────────────────── */
/*
  FIX: Removed hardcoded minmax(320px) from the right column.
  At Windows 125% scale, a 1920px monitor reports ~1536px CSS px.
  Subtract the 280px sidebar → ~1256px content area.
  The old minmax(320px) forced a layout wrap prematurely.
  Using fr-only columns + a lower breakpoint (1100px) fixes this
  for all common zoom/DPI combinations.
*/
.tmov-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
  gap: 16px;
  align-items: start;
}

/* Action queue: flexible auto-fit — works at any width */
.tmov-action-grid {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
}

/* Stat cards grid: 2 per row in the "Today & Upcoming" panel */
.tmov-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

/* ── Stat card ─────────────────────────────────────────── */
.tmov-card {
  min-width: 0;
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius);
  background: var(--tmov-bg);
  box-shadow: var(--tmov-shadow);
  padding: 16px;
  transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
a.tmov-card { display: block; color: inherit; text-decoration: none; }
a.tmov-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--tmov-shadow-hover);
  border-color: var(--ems-border-control-hover);
}
.tmov-card.soft { background: var(--tmov-soft); box-shadow: none; }

/* ── Action card (the "Action Needed" row) ─────────────── */
.tmov-action-card {
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius);
  background: var(--tmov-soft);
  padding: 14px 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  color: inherit;
  text-decoration: none;
  cursor: pointer;
  transition: background 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
}
.tmov-action-card:hover {
  background: var(--tmov-bg);
  border-color: var(--ems-border-control-hover);
  box-shadow: var(--tmov-shadow);
  transform: translateY(-1px);
}
.tmov-action-info {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
}
.tmov-action-info > div { min-width: 0; }
.tmov-action-info strong {
  display: block;
  color: var(--tmov-deep);
  font-size: 12.5px;
  font-weight: 600;
  line-height: 1.3;
}
.tmov-action-info span {
  display: block;
  margin-top: 2px;
  color: var(--tmov-muted);
  font-size: 11px;
  font-weight: 500;
  line-height: 1.3;
  display: flex;
  justify-content: center;
}

/* ── Badge (number in action cards) & Icon ─────────────── */
/*
  FIX: The badge is a pure number rendered as text inside a span.
  Using display:grid + place-items:center ensures the number is
  perfectly centered regardless of font metrics. The <i> from
  lucide becomes a flex wrapper around the injected <svg>.
*/
.tmov-badge,
.tmov-icon {
  width: 38px;
  height: 38px;
  border-radius: var(--tmov-radius-xs);
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  color: var(--c, var(--tmov-primary));
  background: color-mix(in srgb, var(--c, var(--tmov-primary)) 13%, var(--tmov-bg));
}
/* Badge = just a number */
.tmov-badge {
  font-size: 13px;
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.02em;
}
/* Icon = lucide <i> wrapper → injected <svg> */
.tmov-icon i,
.tmov-icon svg {
  width: 17px;
  height: 17px;
  display: flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
}
.tmov-icon i svg { width: 17px; height: 17px; display: block; }

/* ── Mini stat (Today & Upcoming + Hiring sub-cards) ───── */
/*
  FIX: align-items:flex-start so the icon sits at the top
  matching the number, not in the vertical center of a tall card.
  The icon itself is centered within its own 38×38 box.
*/
.tmov-mini-stat {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  min-height: 80px;
}
.tmov-mini-stat > div { min-width: 0; }
.tmov-mini-stat strong {
  display: block;
  color: var(--tmov-deep);
  font-size: 26px;
  line-height: 1;
  font-weight: 700;
  letter-spacing: -0.05em;
}
.tmov-mini-stat span {
  display: block;
  margin-top: 6px;
  color: var(--tmov-deep);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.3;
  display: flex;
  justify-content: center;
}
.tmov-mini-stat small {
  display: block;
  margin-top: 3px;
  color: var(--tmov-muted);
  font-size: 11px;
  font-weight: 500;
  line-height: 1.3;
}

/* ── Hiring progress block ─────────────────────────────── */
.tmov-progress-box { display: grid; gap: 14px; }
.tmov-progress-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
}
.tmov-progress-head strong {
  color: var(--tmov-deep);
  font-size: 24px;
  font-weight: 700;
  line-height: 1;
  letter-spacing: -0.045em;
}
.tmov-progress-head > div > span {
  display: block;
  margin-top: 4px;
  color: var(--tmov-muted);
  font-size: 11px;
  font-weight: 600;
}
.tmov-progress-head > span {
  color: var(--tmov-muted);
  font-size: 11.5px;
  font-weight: 600;
  padding-bottom: 2px;
}
.tmov-bar {
  height: 7px;
  border-radius: 999px;
  background: var(--tmov-soft);
  border: 1px solid var(--tmov-border-soft);
  overflow: hidden;
}
.tmov-bar i {
  display: block;
  height: 100%;
  width: 0;
  background: var(--c, var(--ems-primary));
  border-radius: inherit;
  transition: width 0.6s ease;
}

/* ── Bottleneck list ───────────────────────────────────── */
.tmov-bottleneck-list { display: grid; gap: 8px; }
.tmov-bottleneck {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius-sm);
  background: var(--tmov-soft);
  padding: 11px 14px;
  color: inherit;
  text-decoration: none;
  transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease;
}
.tmov-bottleneck:hover {
  background: var(--tmov-bg);
  border-color: var(--ems-border-control-hover);
  transform: translateY(-1px);
}
.tmov-bottleneck > div {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
}
.tmov-bottleneck strong {
  display: block;
  color: var(--tmov-deep);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.3;
}
.tmov-bottleneck section span {
  display: block;
  margin-top: 2px;
  color: var(--tmov-muted);
  font-size: 11px;
  font-weight: 500;
  line-height: 1.3;
}

/* ── Recent activity list ──────────────────────────────── */
.tmov-list { display: grid; gap: 8px; }
.tmov-activity {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px;
  align-items: center;
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius-sm);
  background: var(--tmov-soft);
  padding: 11px 14px;
}
.tmov-activity strong {
  display: block;
  color: var(--tmov-deep);
  font-size: 12px;
  font-weight: 600;
  line-height: 1.35;
  word-break: break-word;
}
.tmov-activity > div > span {
  display: block;
  margin-top: 3px;
  color: var(--tmov-muted);
  font-size: 11px;
  font-weight: 500;
  line-height: 1.35;
}

/* ── Chip ──────────────────────────────────────────────── */
.tmov-chip {
  min-height: 22px;
  padding: 3px 9px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--c, var(--tmov-primary)) 12%, var(--tmov-bg));
  color: var(--c, var(--tmov-primary));
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 10.5px;
  font-weight: 700;
  text-transform: capitalize;
  white-space: nowrap;
  flex: 0 0 auto;
}
.tmov-chip.green  { --c: var(--ems-green); }
.tmov-chip.orange { --c: var(--ems-orange); }
.tmov-chip.red    { --c: var(--ems-red); }
.tmov-chip.blue   { --c: var(--ems-blue); }
.tmov-chip.purple { --c: var(--ems-purple); }
.tmov-chip.muted  { --c: var(--tmov-muted); }

/* ── Empty / loading states ────────────────────────────── */
.tmov-empty {
  border: 1px dashed var(--tmov-border);
  border-radius: var(--tmov-radius);
  background: var(--tmov-soft);
  padding: 18px;
  color: var(--tmov-muted);
  font-size: 12.5px;
  font-weight: 500;
  text-align: center;
}
.tmov-loading {
  display: grid;
  place-items: center;
  min-height: 260px;
  border: 1px solid var(--tmov-border);
  border-radius: var(--tmov-radius);
  background: var(--tmov-bg);
  box-shadow: var(--tmov-shadow);
  color: var(--tmov-muted);
  font-size: 13px;
  font-weight: 600;
}

/* ── Responsive ────────────────────────────────────────── */
/*
  FIX for Windows 125% scale:
  At 125% DPI on a 1920px screen the browser CSS viewport is
  1536px. Subtract 280px sidebar = 1256px. The old 1280px
  breakpoint would instantly trigger and stack the panels.
  New breakpoint is 1100px which gives real stacking only
  when space is genuinely insufficient.
*/
@media (max-width: 1100px) {
  .tmov-layout { grid-template-columns: 1fr; }
}
@media (max-width: 860px) {
  .tmov-panel   { padding: 16px; }
  .tmov-subnav a { height: 32px; padding: 0 10px; font-size: 11.5px; }
}
@media (max-width: 680px) {
  .tmov-actions, .tmov-btn { width: 100%; }
  .tmov-head    { align-items: flex-start; }
  .tmov-action-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
  .tmov-page    { gap: 14px; }
  .tmov-title h1 { font-size: 20px; }
  .tmov-grid    { grid-template-columns: 1fr; }
  .tmov-head    { display: grid; }
  .tmov-panel,
  .tmov-card    { border-radius: var(--tmov-radius-sm); }
  .tmov-activity { grid-template-columns: 1fr; }
  .tmov-action-card { align-items: flex-start; }
  .tmov-action-info { align-items: flex-start; }
}
</style>

<nav class="tmov-subnav" aria-label="Talent Management navigation">
  <a class="active" href="#talent-overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></a>
  <a href="#talent-hiring-requests"><i data-lucide="send"></i><span>Hiring</span></a>
  <a href="#talent-job-openings"><i data-lucide="briefcase-business"></i><span>Jobs</span></a>
  <a href="#talent-candidates"><i data-lucide="users"></i><span>Candidates</span></a>
  <a href="#talent-interviews"><i data-lucide="calendar-days"></i><span>Interviews</span></a>
  <a href="#talent-offers"><i data-lucide="file-check-2"></i><span>Offers</span></a>
  <a href="#talent-onboarding"><i data-lucide="user-plus"></i><span>Onboarding</span></a>
  <!-- <a href="#talent-employee-sync"><i data-lucide="badge-check"></i><span>Employee Setup</span></a> -->
  <a href="#talent-public-forms"><i data-lucide="link"></i><span>Forms</span></a>
  <a href="#talent-exit-management"><i data-lucide="log-out"></i><span>Exit</span></a>
</nav>

<header class="tmov-head">
  <div class="tmov-title">
    <span class="tmov-title-icon"><i data-lucide="sparkles"></i></span>
    <h1>Talent Management</h1>
  </div>
  <div class="tmov-actions">
    <button type="button" class="tmov-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</header>

<div data-overview-body>
  <div class="tmov-loading">Loading Talent overview...</div>
</div>

<script>
(function(){
  'use strict';

  var root = document.querySelector('[data-talent-overview]');
  if (!root || root.dataset.ready === '1') return;
  root.dataset.ready = '1';

  var endpoint = root.getAttribute('data-endpoint') || '';
  var body = root.querySelector('[data-overview-body]');
  var refreshBtn = root.querySelector('[data-refresh]');

  if (refreshBtn) refreshBtn.addEventListener('click', load);
  load();

  function load(){
    setLoading();
    fetch(endpoint, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(function(res){ return res.text().then(function(text){
      var json = null;
      try { json = text ? JSON.parse(text) : null; } catch(e) { json = null; }
      if (!res.ok || !json || json.success === false) {
        throw new Error((json && json.message) || ('Overview request failed with status ' + res.status));
      }
      return json.data || json;
    }); })
    .then(render)
    .catch(function(error){ setError(error && error.message ? error.message : 'Unable to load Talent overview.'); });
  }

  function render(data){
    data = data || {};
    var cards = data.cards || {};
    var actions = data.action_needed || buildFallbackActions(cards);
    var upcoming = data.upcoming || {};
    var hiring = data.hiring_progress || buildFallbackHiring(cards);
    var bottlenecks = data.bottlenecks || {};
    var activity = Array.isArray(data.recent_activity) ? data.recent_activity : [];
    var recentItems = Array.isArray(data.recent_items) ? data.recent_items : [];
    var html = '';

    html += '<section class="tmov-panel"><div class="tmov-panel-head"><h2>Action Needed</h2></div>';
    html += renderActionQueue(actions, cards);
    html += '</section>';

    html += '<section class="tmov-layout">';
    html += '<div class="tmov-panel"><div class="tmov-panel-head"><h2>Today & Upcoming</h2></div>';
    html += renderUpcoming(upcoming);
    html += '</div>';
    html += '<div class="tmov-panel"><div class="tmov-panel-head"><h2>Hiring Progress</h2><a href="#talent-job-openings">Open jobs <i data-lucide="arrow-right"></i></a></div>';
    html += renderHiringProgress(hiring);
    html += '</div>';
    html += '</section>';

    html += '<section class="tmov-layout">';
    html += '<div class="tmov-panel"><div class="tmov-panel-head"><h2>Bottlenecks</h2></div>';
    html += renderBottlenecks(bottlenecks);
    html += '</div>';
    html += '<div class="tmov-panel"><div class="tmov-panel-head"><h2>Recent Activity</h2><span class="tmov-chip muted">'+esc(activity.length || recentItems.length)+'</span></div>';
    html += renderRecent(activity, recentItems);
    html += '</div>';
    html += '</section>';

    body.innerHTML = html;
    refreshIcons();
  }

  function renderActionQueue(actions, cards){
    var rows = [
      {key:'hiring_approval', label:'Hiring approval', note:'Requests waiting review', route:'talent-hiring-requests', color:'var(--ems-orange)'},
      {key:'new_submissions', label:'Form submissions', note:'Candidate/employee forms to review', route:'talent-public-forms', color:'var(--ems-blue)'},
      {key:'offer_followups', label:'Offer follow-up', note:'Offers waiting response', route:'talent-offers', color:'var(--ems-yellow)'},
      {key:'delayed_onboarding', label:'Delayed onboarding', note:'Joining preparation is late', route:'talent-onboarding', color:'var(--ems-green)'},
      {key:'failed_sync', label:'Failed sync', note:'Main user creation needs retry', route:'talent-employee-sync', color:'var(--ems-purple)'},
      {key:'exit_clearance', label:'Exit clearance', note:'Clearance or settlement pending', route:'talent-exit-management', color:'var(--ems-red)'},
      {key:'rehire_review', label:'Rehire review', note:'Former employee candidates', route:'talent-candidates', color:'var(--ems-orange)'}
    ].map(function(item){ item.count = value(actions[item.key]); return item; }).filter(function(item){ return item.count > 0; });

    if (!rows.length && value(cards.active_candidates) > 0) {
      rows.push({label:'Candidate review', note:'Active candidates in progress', count:value(cards.active_candidates), route:'talent-candidates', color:'var(--ems-primary)'});
    }

    if (!rows.length) return '<div class="tmov-empty">No pending Talent actions right now.</div>';

    return '<div class="tmov-action-grid">' + rows.slice(0, 7).map(function(item){
      return '<a class="tmov-action-card" href="#'+escAttr(item.route)+'">'
        + '<div class="tmov-action-info">'
        + '<span class="tmov-badge" style="--c:'+escAttr(item.color)+'">'+esc(item.count)+'</span>'
        + '<div><strong>'+esc(item.label)+'</strong><span>'+esc(item.note)+'</span></div>'
        + '</div>'
        + '</a>';
    }).join('') + '</div>';
  }

  function renderUpcoming(upcoming){
    var items = [
      {label:'Interviews today', note:'Scheduled for today', count:value(upcoming.interviews_today), route:'talent-interviews', icon:'calendar-days', color:'var(--ems-blue)'},
      {label:'Interviews next 7 days', note:'Upcoming schedule', count:value(upcoming.interviews_next_7_days), route:'talent-interviews', icon:'calendar-clock', color:'var(--ems-cyan)'},
      {label:'Joining this week', note:'Candidates expected to join', count:value(upcoming.joining_this_week), route:'talent-onboarding', icon:'user-plus', color:'var(--ems-green)'},
      {label:'Offers waiting', note:'Sent offers awaiting response', count:value(upcoming.offers_waiting), route:'talent-offers', icon:'file-check-2', color:'var(--ems-yellow)'},
      {label:'Form submissions', note:'Waiting for HR review', count:value(upcoming.form_submissions), route:'talent-public-forms', icon:'clipboard-list', color:'var(--ems-purple)'},
      {label:'Exit dates this week', note:'Approved last working dates', count:value(upcoming.exits_this_week), route:'talent-exit-management', icon:'log-out', color:'var(--ems-red)'}
    ];

    return '<div class="tmov-grid">' + items.map(function(item){
      return '<a class="tmov-card" href="#'+escAttr(item.route)+'">'
        + '<div class="tmov-mini-stat">'
        + '<div><strong>'+esc(item.count)+'</strong><span>'+esc(item.label)+'</span><small>'+esc(item.note)+'</small></div>'
        + '<span class="tmov-icon" style="--c:'+escAttr(item.color)+'"><i data-lucide="'+escAttr(item.icon)+'"></i></span>'
        + '</div>'
        + '</a>';
    }).join('') + '</div>';
  }

  function renderHiringProgress(hiring){
    var total = value(hiring.total_openings);
    var hired = value(hiring.hired_count);
    var remaining = value(hiring.remaining_openings);
    var risk = value(hiring.jobs_at_risk);
    var pct = total > 0 ? Math.min(100, Math.round((hired / total) * 100)) : 0;

    return '<div class="tmov-progress-box">'
      + '<div class="tmov-progress-head"><div><strong>'+esc(pct)+'%</strong><span>Fulfilled vacancies</span></div><span>'+esc(hired)+' hired / '+esc(total)+' openings</span></div>'
      + '<div class="tmov-bar" style="--c:var(--ems-primary)"><i style="width:'+escAttr(pct)+'%"></i></div>'
      + '<div class="tmov-grid">'
      + miniProgressCard('Total Openings', total, 'briefcase-business', 'var(--ems-blue)', 'talent-job-openings')
      + miniProgressCard('Hired', hired, 'badge-check', 'var(--ems-green)', 'talent-candidates')
      + miniProgressCard('Remaining', remaining, 'target', 'var(--ems-orange)', 'talent-job-openings')
      + miniProgressCard('Jobs at Risk', risk, 'triangle-alert', 'var(--ems-red)', 'talent-job-openings')
      + '</div>'
      + '</div>';
  }

  function miniProgressCard(label, count, icon, color, route){
    return '<a class="tmov-card soft" href="#'+escAttr(route)+'">'
      + '<div class="tmov-mini-stat">'
      + '<div><strong>'+esc(count)+'</strong><span>'+esc(label)+'</span></div>'
      + '<span class="tmov-icon" style="--c:'+escAttr(color)+'"><i data-lucide="'+escAttr(icon)+'"></i></span>'
      + '</div>'
      + '</a>';
  }

  function renderBottlenecks(bottlenecks){
    var items = [
      {label:'Screening stuck', note:'New/screening candidates older than 7 days', count:value(bottlenecks.screening_stale), route:'talent-candidates', icon:'timer', color:'var(--ems-orange)'},
      {label:'Offer follow-up overdue', note:'Sent offers older than 3 days', count:value(bottlenecks.offer_followup_overdue), route:'talent-offers', icon:'mail-warning', color:'var(--ems-yellow)'},
      {label:'Onboarding delayed', note:'Joining date passed, not completed', count:value(bottlenecks.onboarding_delayed), route:'talent-onboarding', icon:'user-plus', color:'var(--ems-green)'},
      {label:'User sync failed', note:'Main website user needs retry', count:value(bottlenecks.employee_sync_failed), route:'talent-employee-sync', icon:'refresh-cw-off', color:'var(--ems-purple)'},
      {label:'Exit clearance pending', note:'Clearance or final settlement open', count:value(bottlenecks.exit_clearance_pending), route:'talent-exit-management', icon:'log-out', color:'var(--ems-red)'}
    ].filter(function(item){ return item.count > 0; });

    if (!items.length) return '<div class="tmov-empty">No Talent bottlenecks detected.</div>';

    return '<div class="tmov-bottleneck-list">' + items.map(function(item){
      return '<a class="tmov-bottleneck" href="#'+escAttr(item.route)+'">'
        + '<div><span class="tmov-icon" style="--c:'+escAttr(item.color)+'"><i data-lucide="'+escAttr(item.icon)+'"></i></span>'
        + '<section><strong>'+esc(item.label)+'</strong><span>'+esc(item.note)+'</span></section></div>'
        + '<span class="tmov-chip" style="--c:'+escAttr(item.color)+'">'+esc(item.count)+'</span>'
        + '</a>';
    }).join('') + '</div>';
  }

  function renderRecent(activity, recentItems){
    var rows = [];

    if (activity.length) {
      rows = activity.map(function(item){
        return { title:item.title || item.action_key || 'Talent activity', note:item.description || item.entity_type || '', status:item.action_key || '', date:item.created_at || '' };
      });
    } else if (recentItems.length) {
      rows = recentItems.map(function(item){
        return { title:item.title || 'Talent item', note:label(item.item_type || ''), status:item.status || '', date:item.created_at || '' };
      });
    }

    if (!rows.length) return '<div class="tmov-empty">No recent Talent activity yet.</div>';

    return '<div class="tmov-list">' + rows.slice(0, 8).map(function(row){
      return '<article class="tmov-activity">'
        + '<div><strong>'+esc(row.title)+'</strong><span>'+esc(row.note || row.date || '')+'</span></div>'
        + '<span class="tmov-chip '+chipClass(row.status)+'">'+esc(label(row.status || 'updated'))+'</span>'
        + '</article>';
    }).join('') + '</div>';
  }

  function buildFallbackActions(cards){
    return {
      hiring_approval:value(cards.hiring_pending),
      new_submissions:0,
      offer_followups:0,
      delayed_onboarding:0,
      failed_sync:0,
      exit_clearance:value(cards.exit_in_process),
      rehire_review:value(cards.rehire_candidates)
    };
  }

  function buildFallbackHiring(cards){
    return {
      total_openings:value(cards.open_jobs),
      hired_count:0,
      remaining_openings:value(cards.open_jobs),
      jobs_at_risk:0
    };
  }

  function setLoading(){ body.innerHTML = '<div class="tmov-loading">Loading Talent overview...</div>'; }
  function setError(message){ body.innerHTML = '<div class="tmov-empty">'+esc(message)+'</div>'; refreshIcons(); }
  function value(v){ var n = parseInt(v, 10); return isNaN(n) ? 0 : n; }
  function label(v){ return String(v == null ? '' : v).replace(/_/g, ' ').replace(/\b\w/g, function(c){ return c.toUpperCase(); }); }
  function chipClass(status){
    status = String(status || '').toLowerCase();
    if (status.indexOf('reject') !== -1 || status.indexOf('fail') !== -1 || status.indexOf('exit') !== -1) return 'red';
    if (status.indexOf('approved') !== -1 || status.indexOf('accepted') !== -1 || status.indexOf('completed') !== -1 || status.indexOf('hired') !== -1) return 'green';
    if (status.indexOf('interview') !== -1 || status.indexOf('pending') !== -1 || status.indexOf('submitted') !== -1 || status.indexOf('review') !== -1) return 'orange';
    if (status.indexOf('candidate') !== -1 || status.indexOf('form') !== -1) return 'blue';
    return 'muted';
  }
  function refreshIcons(){ if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
  function esc(v){ return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
  function escAttr(v){ return esc(v).replace(/`/g, '&#096;'); }
})();
</script>
</section>
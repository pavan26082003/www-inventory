<?php
/**
 * My Interviews (employee self-service for interviewers).
 * Access is by interview-panel assignment; the API never exposes candidate contact or pay details. PHP 7.4 compatible.
 */
?>
<section class="myiv" id="myiv"
    data-list="<?= site_url('hrms/employee/recruitment/my-interviews') ?>"
    data-detail="<?= site_url('hrms/employee/recruitment/my-interviews/detail') ?>"
    data-resume="<?= site_url('hrms/employee/recruitment/my-interviews/resume') ?>"
    data-scorecard="<?= site_url('hrms/employee/recruitment/my-interviews/scorecard') ?>">
<style>
#myiv{display:grid;gap:14px;min-width:0;color:var(--ems-text);font-family:inherit}
#myiv *{box-sizing:border-box;min-width:0}
#myiv [hidden]{display:none!important}
#myiv .mi-card{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
#myiv .mi-head{display:flex;align-items:center;gap:16px;padding:20px}
#myiv .mi-head-ico{width:54px;height:54px;flex:0 0 54px;display:grid;place-items:center;border-radius:8px;background:var(--ems-primary-soft);color:var(--ems-text-deep)}
#myiv .mi-head-ico svg{width:26px;height:26px}
#myiv .mi-kicker{display:block;margin-bottom:4px;font-size:11px;font-weight:500;letter-spacing:.06em;text-transform:uppercase;color:var(--ems-muted)}
#myiv h1{margin:0;font-size:25px;line-height:1.2;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-head p{margin:6px 0 0;font-size:13px;line-height:1.5;color:var(--ems-muted);max-width:80ch}
#myiv .mi-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
#myiv .mi-kpi{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
#myiv .mi-kpi-ico{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;align-self:center;border-radius:8px;background:var(--ems-surface-soft);border:1px solid var(--ems-border-soft);color:var(--ems-text-soft)}
#myiv .mi-kpi-ico svg{width:19px;height:19px}
#myiv .mi-kpi-ico.is-blue{background:var(--ems-blue-soft);border-color:transparent;color:var(--ems-blue)}
#myiv .mi-kpi-ico.is-orange{background:var(--ems-orange-soft);border-color:transparent;color:var(--ems-orange)}
#myiv .mi-kpi-ico.is-green{background:var(--ems-green-soft);border-color:transparent;color:var(--ems-green)}
#myiv .mi-kpi > div > span{display:block;font-size:12px;font-weight:500;color:var(--ems-muted)}
#myiv .mi-kpi > div > strong{display:block;font-size:24px;line-height:1.2;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-panel{display:flex;flex-direction:column;overflow:hidden}
#myiv .mi-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:10px 12px;border-bottom:1px solid var(--ems-border-light)}
#myiv .mi-tab{min-height:34px;padding:0 12px;display:inline-flex;align-items:center;gap:8px;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ems-text-soft);font:inherit;font-size:13px;font-weight:500;cursor:pointer}
#myiv .mi-tab:hover{background:var(--ems-surface-soft);color:var(--ems-text-deep)}
#myiv .mi-tab.is-active{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}
#myiv .mi-tab b{font-weight:500;font-size:11px;min-width:20px;height:20px;padding:0 5px;display:inline-grid;place-items:center;border-radius:5px;background:var(--ems-surface-soft);color:var(--ems-text-soft)}
#myiv .mi-tab.is-active b{background:transparent;color:inherit;box-shadow:inset 0 0 0 1px currentColor}
#myiv .mi-list{display:grid;gap:10px;padding:14px;max-height:clamp(380px,calc(100dvh - 330px),720px);overflow-y:auto;scrollbar-width:thin;scrollbar-color:var(--ems-border-control) transparent}
#myiv .mi-row{display:grid;grid-template-columns:44px minmax(0,1.3fr) minmax(0,1fr) auto auto;align-items:center;gap:6px 16px;padding:14px 16px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);text-align:left;font:inherit;color:inherit;cursor:pointer;width:100%}
#myiv .mi-row:hover{border-color:var(--ems-primary);background:var(--ems-surface-soft)}
#myiv .mi-av{width:44px;height:44px;display:grid;place-items:center;border-radius:8px;background:var(--ems-primary-soft);color:var(--ems-text-deep);font-size:15px;font-weight:600}
#myiv .mi-row strong{display:block;font-size:14px;font-weight:600;color:var(--ems-text-deep);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#myiv .mi-row small{display:block;margin-top:2px;font-size:12px;color:var(--ems-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#myiv .mi-when strong{font-weight:500}
#myiv .mi-chip{display:inline-flex;align-items:center;min-height:24px;padding:0 9px;border-radius:5px;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);color:var(--ems-text-soft);font-size:12px;font-weight:500;white-space:nowrap}
#myiv .mi-chip.is-green{background:var(--ems-green-soft);border-color:transparent;color:var(--ems-green)}
#myiv .mi-chip.is-orange{background:var(--ems-orange-soft);border-color:transparent;color:var(--ems-orange)}
#myiv .mi-chip.is-red{background:var(--ems-red-soft);border-color:transparent;color:var(--ems-red)}
#myiv .mi-chip.is-blue{background:var(--ems-blue-soft);border-color:transparent;color:var(--ems-blue)}
#myiv .mi-go{display:inline-flex;align-items:center;gap:6px;min-height:34px;padding:0 12px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);font-size:13px;font-weight:500;white-space:nowrap}
#myiv .mi-row:hover .mi-go{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}
#myiv .mi-go svg{width:15px;height:15px}
#myiv .mi-empty{display:grid;justify-items:center;gap:8px;padding:44px 20px;text-align:center;color:var(--ems-muted)}
#myiv .mi-empty h3{margin:0;font-size:16px;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-empty p{margin:0;font-size:13px;max-width:46ch}
#myiv .mi-foot{padding:10px 16px;border-top:1px solid var(--ems-border-light);font-size:12px;color:var(--ems-muted)}
#myiv .mi-shade{position:fixed;inset:0;z-index:1350;display:flex;justify-content:flex-end;background:var(--ems-overlay)}
#myiv .mi-drawer{width:min(620px,100%);height:100%;display:flex;flex-direction:column;background:var(--ems-surface);border-left:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-card)}
#myiv .mi-d-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--ems-border-light)}
#myiv .mi-d-head h2{margin:0;font-size:18px;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-d-head p{margin:3px 0 0;font-size:12px;color:var(--ems-muted)}
#myiv .mi-d-body{flex:1;min-height:0;overflow-y:auto;display:grid;align-content:start;gap:0}
#myiv .mi-sec{padding:16px;border-bottom:1px solid var(--ems-border-light);display:grid;gap:12px}
#myiv .mi-sec-head{display:flex;align-items:center;gap:10px}
#myiv .mi-num{width:25px;height:25px;flex:0 0 25px;display:grid;place-items:center;border-radius:5px;background:var(--ems-primary-soft);color:var(--ems-text-deep);font-size:12px;font-weight:500}
#myiv .mi-sec-head h3{margin:0;font-size:14px;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-kv{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px}
#myiv .mi-kv div span{display:block;font-size:11px;font-weight:500;letter-spacing:.04em;text-transform:uppercase;color:var(--ems-muted)}
#myiv .mi-kv div strong{display:block;margin-top:2px;font-size:13px;font-weight:500;color:var(--ems-text-deep);overflow-wrap:anywhere}
#myiv .mi-kv .is-full{grid-column:1/-1}
#myiv .mi-text{font-size:13px;line-height:1.6;color:var(--ems-text-soft);white-space:pre-wrap;overflow-wrap:anywhere;max-height:180px;overflow-y:auto}
#myiv .mi-panel-list{display:flex;flex-wrap:wrap;gap:6px}
#myiv .mi-actions{display:flex;flex-wrap:wrap;gap:8px}
#myiv .mi-btn{min-height:38px;padding:0 14px;display:inline-flex;align-items:center;justify-content:center;gap:8px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);font:inherit;font-size:13px;font-weight:500;text-decoration:none;cursor:pointer}
#myiv .mi-btn:hover{border-color:var(--ems-border-control-hover);background:var(--ems-surface-soft)}
#myiv .mi-btn.is-primary{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}
#myiv .mi-btn:disabled{opacity:.55;cursor:wait}
#myiv .mi-btn svg{width:16px;height:16px}
#myiv .mi-scores{display:grid;gap:8px}
#myiv .mi-score{display:grid;grid-template-columns:minmax(0,1fr) 110px;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
#myiv .mi-score strong{display:block;font-size:13px;font-weight:500;color:var(--ems-text-deep)}
#myiv .mi-score small{display:block;font-size:12px;color:var(--ems-muted)}
#myiv .mi-field{display:grid;gap:5px;font-size:12px;font-weight:500;color:var(--ems-text-soft)}
#myiv .mi-control{width:100%;min-height:38px;padding:0 10px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);font:inherit;font-size:13px}
#myiv textarea.mi-control{min-height:84px;padding:9px 10px;resize:vertical;line-height:1.5}
#myiv .mi-control:focus{outline:0;border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-focus)}
#myiv .mi-avg{display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--ems-border-light);border-radius:8px}
#myiv .mi-avg strong{font-size:24px;font-weight:600;color:var(--ems-text-deep)}
#myiv .mi-avg span{font-size:12px;color:var(--ems-muted)}
#myiv .mi-note{display:flex;gap:10px;padding:9px 12px;border-radius:6px;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);font-size:12px;color:var(--ems-text-soft)}
#myiv .mi-note svg{width:15px;height:15px;flex:0 0 15px;margin-top:2px;color:var(--ems-muted)}
#myiv .mi-d-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-top:1px solid var(--ems-border-light)}
#myiv .mi-error{font-size:12px;font-weight:500;color:var(--ems-red)}
#myiv .mi-toast{position:fixed;right:18px;bottom:18px;z-index:1400;max-width:360px;padding:10px 14px;border-radius:8px;background:var(--ems-text-deep);color:var(--ems-surface);font-size:13px;opacity:0;pointer-events:none;transition:opacity .2s}
#myiv .mi-toast.show{opacity:1}
@media(max-width:1100px){#myiv .mi-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}#myiv .mi-row{grid-template-columns:44px minmax(0,1fr) auto}#myiv .mi-row .mi-when,#myiv .mi-row .mi-status{grid-column:2/-1}}
@media(max-width:680px){#myiv .mi-head{padding:14px;gap:12px}#myiv .mi-head-ico{width:44px;height:44px;flex-basis:44px}#myiv .mi-kv{grid-template-columns:1fr}#myiv .mi-score{grid-template-columns:1fr}#myiv .mi-tabs{flex-wrap:nowrap;overflow-x:auto}#myiv .mi-tab{flex:0 0 auto}}
</style>

<header class="mi-card mi-head">
  <div class="mi-head-ico"><i data-lucide="calendar-check"></i></div>
  <div>
    <span class="mi-kicker">HRMS / Recruitment</span>
    <h1>My Interviews</h1>
    <p>Interviews you are assigned to conduct. Review the candidate summary, join the interview and submit your independent feedback here.</p>
  </div>
</header>

<div class="mi-kpis" aria-label="Interview summary">
  <div class="mi-kpi"><span class="mi-kpi-ico is-blue"><i data-lucide="calendar-clock"></i></span><div><span>Upcoming</span><strong data-k="upcoming">0</strong></div></div>
  <div class="mi-kpi"><span class="mi-kpi-ico is-orange"><i data-lucide="message-square-text"></i></span><div><span>Feedback pending</span><strong data-k="pending">0</strong></div></div>
  <div class="mi-kpi"><span class="mi-kpi-ico is-green"><i data-lucide="check-circle-2"></i></span><div><span>Feedback submitted</span><strong data-k="done">0</strong></div></div>
  <div class="mi-kpi"><span class="mi-kpi-ico"><i data-lucide="users"></i></span><div><span>Total assigned</span><strong data-k="all">0</strong></div></div>
</div>

<section class="mi-card mi-panel" aria-label="Assigned interviews">
  <div class="mi-tabs" role="tablist">
    <button class="mi-tab is-active" type="button" role="tab" data-tab="upcoming">Upcoming <b data-tc="upcoming">0</b></button>
    <button class="mi-tab" type="button" role="tab" data-tab="pending">Needs my feedback <b data-tc="pending">0</b></button>
    <button class="mi-tab" type="button" role="tab" data-tab="done">Completed <b data-tc="done">0</b></button>
    <button class="mi-tab" type="button" role="tab" data-tab="all">All <b data-tc="all">0</b></button>
  </div>
  <div class="mi-list" data-list><div class="mi-empty"><p>Loading your interviews…</p></div></div>
  <div class="mi-foot" data-foot></div>
</section>

<div class="mi-shade" data-shade hidden>
  <aside class="mi-drawer" role="dialog" aria-modal="true" aria-labelledby="miTitle">
    <div class="mi-d-head"><div><h2 id="miTitle" data-d-title>Interview</h2><p data-d-sub></p></div><button type="button" class="mi-btn" data-close>Close</button></div>
    <div class="mi-d-body" data-d-body></div>
    <div class="mi-d-foot" data-d-foot hidden><span class="mi-error" data-error role="alert"></span><button type="button" class="mi-btn is-primary" data-submit><i data-lucide="send"></i>Submit feedback</button></div>
  </aside>
</div>
<div class="mi-toast" data-toast role="status" aria-live="polite"></div>

<script>
(function () {
  'use strict';
  var root = document.getElementById('myiv');
  if (!root || root.dataset.ready === '1') return;
  root.dataset.ready = '1';
  var $ = function (s) { return root.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var rows = [], tab = 'upcoming', current = null, busy = false, toastTimer = 0;
  var COMP = [
    ['role_knowledge', 'Role knowledge', 'Understanding of the work, domain and responsibilities.'],
    ['relevant_experience', 'Relevant experience', 'Depth and relevance of previous experience.'],
    ['communication', 'Communication', 'Clarity, listening and ability to explain.'],
    ['problem_solving', 'Problem solving', 'Judgement, reasoning and practical approach.'],
    ['professionalism', 'Professionalism', 'Preparedness, ownership and professional conduct.'],
    ['role_fit', 'Overall role fit', 'Suitability for this role and team context.']
  ];
  var REC = { strong_yes: 'Strongly recommend', yes: 'Recommend', hold: 'Consider / mixed', no: 'Do not recommend', strong_no: 'Strongly do not recommend' };
  var MODE = { online: 'Online', offline: 'In person', phone: 'Phone' };

  function req(url, opt) {
    return fetch(url, opt).then(function (r) { return r.json().then(function (b) { if (!r.ok || b.success === false) throw new Error(b.message || 'Request failed.'); return b; }, function () { throw new Error('The server returned an unreadable response.'); }); });
  }
  function get(url) { return req(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); }
  function post(url, data) { return req(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(data) }); }
  function toast(m) { var t = $('[data-toast]'); t.textContent = m; t.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove('show'); }, 3500); }
  function icons() { if (window.lucide && lucide.createIcons) lucide.createIcons(); }
  function parse(s) { if (!s) return null; var d = new Date(String(s).replace(' ', 'T')); return isNaN(d.getTime()) ? null : d; }
  function fmt(s, tz) {
    var d = parse(s); if (!d) return '—';
    return d.toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + (tz ? ' (' + tz + ')' : '');
  }
  function initials(n) { var p = String(n || '?').trim().split(/\s+/); return ((p[0] || '?').charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase(); }
  function open(r) { return r.status === 'scheduled' || r.status === 'rescheduled'; }
  function submitted(r) { return Number(r.my_scorecard_submitted) > 0; }
  function isPast(r) { var d = parse(r.interview_end_at || r.interview_at); return d ? d.getTime() <= Date.now() : false; }
  function bucket(r) {
    if (submitted(r) || r.status === 'completed') return 'done';
    if (open(r) && isPast(r)) return 'pending';
    if (open(r)) return 'upcoming';
    return 'other';
  }
  function chip(r) {
    var b = bucket(r);
    if (r.status === 'cancelled') return '<span class="mi-chip is-red">Cancelled</span>';
    if (b === 'done') return '<span class="mi-chip is-green">Feedback submitted</span>';
    if (b === 'pending') return '<span class="mi-chip is-orange">Feedback due</span>';
    if (r.status === 'rescheduled') return '<span class="mi-chip is-blue">Rescheduled</span>';
    return '<span class="mi-chip is-blue">Scheduled</span>';
  }
  function counts() {
    var c = { upcoming: 0, pending: 0, done: 0, all: rows.length };
    rows.forEach(function (r) { var b = bucket(r); if (c[b] !== undefined) c[b]++; });
    return c;
  }
  function render() {
    var c = counts();
    ['upcoming', 'pending', 'done', 'all'].forEach(function (k) {
      var kp = $('[data-k="' + k + '"]'); if (kp) kp.textContent = c[k];
      var tc = $('[data-tc="' + k + '"]'); if (tc) tc.textContent = c[k];
    });
    $$('[data-tab]').forEach(function (b) { var on = b.dataset.tab === tab; b.classList.toggle('is-active', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
    var list = rows.filter(function (r) { return tab === 'all' ? true : bucket(r) === tab; });
    var box = $('[data-list]');
    if (!list.length) {
      var msg = { upcoming: 'No upcoming interviews', pending: 'No feedback is waiting for you', done: 'No completed interviews yet', all: 'No interviews are assigned to you' }[tab];
      box.innerHTML = '<div class="mi-empty"><i data-lucide="calendar-check"></i><h3>' + esc(msg) + '</h3><p>When HR assigns you as an interviewer it will appear here and you will also receive an email.</p></div>';
    } else {
      box.innerHTML = list.map(function (r) {
        return '<button type="button" class="mi-row" data-open="' + esc(r.id) + '">'
          + '<span class="mi-av">' + esc(initials(r.candidate_name)) + '</span>'
          + '<span><strong>' + esc(r.candidate_name || 'Candidate') + '</strong><small>' + esc(r.job_title || 'Role') + (r.department_name ? ' · ' + esc(r.department_name) : '') + '</small></span>'
          + '<span class="mi-when"><strong>' + esc(fmt(r.interview_at, '')) + '</strong><small>' + esc(r.round_name || 'Interview') + ' · ' + esc(MODE[r.mode] || r.mode || '') + '</small></span>'
          + '<span class="mi-status">' + chip(r) + '</span>'
          + '<span class="mi-go">Open<i data-lucide="arrow-right"></i></span></button>';
      }).join('');
    }
    $('[data-foot]').textContent = 'Showing ' + list.length + ' of ' + rows.length + ' assigned interview' + (rows.length === 1 ? '' : 's');
    icons();
  }
  function load() {
    return get(root.dataset.list).then(function (b) { rows = (b.data && b.data.rows) || b.rows || []; render(); })
      .catch(function (e) { $('[data-list]').innerHTML = '<div class="mi-empty"><h3>Could not load interviews</h3><p>' + esc(e.message) + '</p></div>'; });
  }
  function kv(label, val, full) { return '<div' + (full ? ' class="is-full"' : '') + '><span>' + esc(label) + '</span><strong>' + esc(val || '—') + '</strong></div>'; }
  function sec(n, title, inner) { return '<section class="mi-sec"><div class="mi-sec-head"><span class="mi-num">' + n + '</span><h3>' + esc(title) + '</h3></div>' + inner + '</section>'; }
  function drawer(r) {
    current = r;
    var join = '';
    if (r.mode === 'online' && /^https:\/\//i.test(r.meeting_link || '')) join = '<a class="mi-btn is-primary" target="_blank" rel="noopener" href="' + esc(r.meeting_link) + '"><i data-lucide="video"></i>Join meeting</a>';
    var sec1 = '<div class="mi-kv">' + kv('Round', r.round_name) + kv('Status', ({ scheduled: 'Scheduled', rescheduled: 'Rescheduled', completed: 'Completed', cancelled: 'Cancelled', no_show: 'No show' })[r.status] || r.status)
      + kv('Starts', fmt(r.interview_at, r.timezone)) + kv('Ends', fmt(r.interview_end_at, r.timezone)) + kv('Mode', MODE[r.mode] || r.mode)
      + kv(r.mode === 'online' ? 'Meeting link' : 'Location / call details', r.mode === 'online' ? r.meeting_link : r.location, true) + '</div>'
      + (join ? '<div class="mi-actions">' + join + '</div>' : '');
    var exp = r.total_experience_years != null && r.total_experience_years !== '' ? r.total_experience_years + ' years' : '';
    var sec2 = '<div class="mi-kv">' + kv('Candidate', r.candidate_name) + kv('Location', r.candidate_city) + kv('Current company', r.current_company) + kv('Current role', r.current_designation)
      + kv('Experience', exp) + kv('Notice period', r.notice_period_days != null && r.notice_period_days !== '' ? r.notice_period_days + ' days' : '') + '</div>'
      + (Number(r.resume_document_id) > 0 ? '<div class="mi-actions"><a class="mi-btn" target="_blank" rel="noopener" href="' + esc(root.dataset.resume + '?id=' + encodeURIComponent(r.id)) + '"><i data-lucide="file-text"></i>View resume</a></div>' : '<div class="mi-note"><i data-lucide="info"></i><span>No resume is attached to this application.</span></div>');
    var sec3 = '<div class="mi-kv">' + kv('Role', r.job_title) + kv('Department', r.department_name) + '</div>'
      + (r.job_description ? '<div class="mi-text">' + esc(r.job_description) + '</div>' : '') + (r.requirements ? '<div><span class="mi-chip">Requirements</span></div><div class="mi-text">' + esc(r.requirements) + '</div>' : '');
    var panel = (r.panel || []).map(function (p) { return '<span class="mi-chip' + (p.is_me ? ' is-blue' : '') + '">' + esc(p.display_name || 'Interviewer') + (p.is_me ? ' (you)' : '') + (p.status === 'submitted' ? ' · done' : '') + '</span>'; }).join('');
    var sec4 = '<div class="mi-panel-list">' + (panel || '<span class="mi-chip">No panel members</span>') + '</div>';
    var sec5;
    if (r.can_submit) {
      sec5 = '<div class="mi-note"><i data-lucide="shield-check"></i><span>Your feedback is independent. It is locked after you submit and other interviewers cannot see it until everyone has submitted.</span></div><div class="mi-scores">'
        + COMP.map(function (c) { return '<div class="mi-score"><div><strong>' + esc(c[1]) + '</strong><small>' + esc(c[2]) + '</small></div><select class="mi-control" data-comp="' + c[0] + '" required><option value="">Score</option><option value="1">1 - Poor</option><option value="2">2 - Fair</option><option value="3">3 - Good</option><option value="4">4 - Very good</option><option value="5">5 - Excellent</option></select></div>'; }).join('')
        + '</div><div class="mi-avg"><strong data-avg>—</strong><span>Average score / 5 (calculated)</span></div>'
        + '<label class="mi-field">Recommendation *<select class="mi-control" data-rec required><option value="">Choose recommendation</option>' + Object.keys(REC).map(function (k) { return '<option value="' + k + '">' + esc(REC[k]) + '</option>'; }).join('') + '</select></label>'
        + '<label class="mi-field">Strengths<textarea class="mi-control" data-strengths maxlength="2000"></textarea></label>'
        + '<label class="mi-field">Concerns<textarea class="mi-control" data-concerns maxlength="2000"></textarea></label>'
        + '<label class="mi-field">Additional comments<textarea class="mi-control" data-comments maxlength="2000"></textarea></label>';
    } else if (r.my_scorecard && r.my_scorecard.status === 'submitted') {
      var sc = {}; try { sc = JSON.parse(r.my_scorecard.competency_scores_json || '{}') || {}; } catch (e) { sc = {}; }
      sec5 = '<div class="mi-note"><i data-lucide="lock"></i><span>Submitted ' + esc(fmt(r.my_scorecard.submitted_at, '')) + '. This feedback is locked.</span></div><div class="mi-kv">'
        + kv('Overall rating', r.my_scorecard.overall_rating + ' / 5') + kv('Recommendation', REC[r.my_scorecard.recommendation] || r.my_scorecard.recommendation)
        + COMP.map(function (c) { return kv(c[1], sc[c[0]] != null ? sc[c[0]] + ' / 5' : '—'); }).join('')
        + kv('Strengths', r.my_scorecard.strengths, true) + kv('Concerns', r.my_scorecard.concerns, true) + kv('Comments', r.my_scorecard.comments, true) + '</div>';
    } else {
      sec5 = '<div class="mi-note"><i data-lucide="info"></i><span>Feedback is not open for this interview (' + esc(r.status) + ').</span></div>';
    }
    $('[data-d-title]').textContent = r.candidate_name || 'Interview';
    $('[data-d-sub]').textContent = (r.job_title || 'Role') + ' · ' + (r.round_name || 'Interview');
    $('[data-d-body]').innerHTML = sec(1, 'Interview', sec1) + sec(2, 'Candidate summary', sec2) + sec(3, 'About the role', sec3) + sec(4, 'Interview panel', sec4) + sec(5, 'Your feedback', sec5);
    $('[data-d-foot]').hidden = !r.can_submit;
    $('[data-error]').textContent = '';
    $('[data-shade]').hidden = false;
    document.body.style.overflow = 'hidden';
    $$('[data-comp]').forEach(function (s) { s.addEventListener('change', avg); });
    icons();
  }
  function avg() {
    var v = $$('[data-comp]').map(function (s) { return parseFloat(s.value); }).filter(isFinite);
    $('[data-avg]').textContent = v.length === COMP.length ? (v.reduce(function (a, b) { return a + b; }, 0) / v.length).toFixed(1) : '—';
  }
  function closeDrawer() { $('[data-shade]').hidden = true; document.body.style.overflow = ''; current = null; }
  function openById(id) {
    $('[data-d-body]').innerHTML = '<div class="mi-empty"><p>Loading…</p></div>'; $('[data-d-foot]').hidden = true; $('[data-d-title]').textContent = 'Interview'; $('[data-d-sub]').textContent = ''; $('[data-shade]').hidden = false;
    get(root.dataset.detail + '?id=' + encodeURIComponent(id)).then(function (b) { drawer((b.data && b.data.row) || b.row); }).catch(function (e) { closeDrawer(); toast(e.message); });
  }
  function submit() {
    if (busy || !current) return;
    var err = $('[data-error]'), scores = {}, ok = true;
    $$('[data-comp]').forEach(function (s) { var n = parseFloat(s.value); if (!isFinite(n) || n < 1 || n > 5) ok = false; else scores[s.dataset.comp] = n; });
    if (!ok) { err.textContent = 'Score every competency before submitting.'; return; }
    if (!$('[data-rec]').value) { err.textContent = 'Choose your recommendation.'; return; }
    var vals = Object.keys(scores).map(function (k) { return scores[k]; }), overall = vals.reduce(function (a, b) { return a + b; }, 0) / vals.length;
    var btn = $('[data-submit]'); busy = true; btn.disabled = true; err.textContent = '';
    post(root.dataset.scorecard, { interview_id: current.id, overall_rating: Math.round(overall * 10) / 10, recommendation: $('[data-rec]').value, strengths: $('[data-strengths]').value, concerns: $('[data-concerns]').value, comments: $('[data-comments]').value, competency_scores: scores })
      .then(function () { toast('Feedback submitted and locked.'); var id = current.id; return load().then(function () { openById(id); }); })
      .catch(function (e) { err.textContent = e.message; })
      .then(function () { busy = false; btn.disabled = false; });
  }
  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab]'); if (t) { tab = t.dataset.tab; render(); return; }
    var o = e.target.closest('[data-open]'); if (o) { openById(o.dataset.open); return; }
    if (e.target.closest('[data-close]') || e.target === $('[data-shade]')) { closeDrawer(); return; }
    if (e.target.closest('[data-submit]')) submit();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !$('[data-shade]').hidden) closeDrawer(); });
  load().then(function () {
    var c = counts();
    if (!c.upcoming && c.pending) tab = 'pending'; else if (!c.upcoming && !c.pending && c.done) tab = 'done';
    render();
  });
})();
</script>
</section>

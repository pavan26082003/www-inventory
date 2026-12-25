/* PMS Appraisals - role/assignment-scoped full page reviewer workflow. */
(function (window, document) {
  'use strict';
  var root = document.querySelector('[data-performance-v1][data-initial-section="reviewer-task"]');
  if (!root || root.dataset.pageReady === '1') return;

  // The HRMS partial loader creates external script elements dynamically. Their
  // network completion order isn't guaranteed, so this page must not give up
  // permanently when reviewer-task.js executes before performance-common.js.
  function initialize() {
    if (!root.isConnected || root.dataset.pageReady === '1') return root.dataset.pageReady === '1';
    var P = window.HRMSPerformance;
    if (!P || typeof P.create !== 'function') return false;
    start(P);
    return true;
  }

  function start(P) {
    var app = P.create(root);
    root.dataset.pageReady = '1';
  var content = app.content;
  var task = null;
  var pending = false;
  var saveSuccess = false;
  function writable(t) { return t && (t.status === 'pending' || t.status === 'clarification_requested'); }
  function scale(t) {
    var n = Number(t.rating_scale_max);
    return isFinite(n) && n > 0 && n <= 100 ? n : null;
  }
  function taskLabel(t) {
    var key = String(t.component_key || '');
    if (key === 'learning') return 'Learning / New Skills';
    if (key === 'team_cooperation') return 'Peer Review';
    if (key === 'manager_rating') return 'HOD Review';
    return P.label(t.reviewer_type) + ' Review';
  }
  function taskAnswers(t) {
    var map = {};
    (t.answers || []).forEach(function (answer) { map[Number(answer.question_id)] = answer; });
    return map;
  }
  function fmt(n) { return String(Number(n.toFixed(2))); }
  function render() {
    if (!task) return;
    var t = task, max = scale(t), editable = writable(t), answers = taskAnswers(t);
    var qs = Array.isArray(t.questions) ? t.questions : [];
    var required = qs.filter(function (q) { return String(q.question_type || 'rating') === 'rating'; }).length;
    var savedScale = max === null ? 'Unavailable' : fmt(max);
    var statusText = t.status === 'submitted' ? 'Submitted' : t.status === 'clarification_requested' ? 'Needs clarification' : 'Awaiting review';
    var head = '<header class="pv-rt-header"><div class="pv-rt-header-main"><span class="pv-rt-heading-icon">' + P.icon('clipboard-check') + '</span><div>' +
      '<small>PERFORMANCE / APPRAISAL REVIEWS</small><h1>' + P.esc(taskLabel(t)) + '</h1><p>Review the assigned employee and complete your evaluation.</p></div></div>' +
      '<button class="pv-btn" type="button" data-pv-route="performance-appraisals">' + P.icon('arrow-left') + ' Back to Appraisals</button></header>';
    var identity = '<section class="pv-card pv-rt-context"><div class="pv-rt-context-name"><span class="pv-avatar">' + P.esc((t.employee_name || 'Employee').split(/\s+/).slice(0,2).map(function(x){return x.charAt(0)}).join('').toUpperCase()) +
      '</span><div><strong>' + P.esc(t.employee_name || 'Employee') + '</strong><small>' + P.esc(t.employee_code || 'Employee') + '</small></div></div>' +
      '<div><span>Department</span><strong>' + P.esc(t.department_name || 'Not assigned') + '</strong></div>' +
      '<div><span>Review type</span><strong>' + P.esc(taskLabel(t)) + '</strong></div>' +
      '<div><span>Evaluation period</span><strong>' + P.esc(t.evaluation_from || '—') + ' to ' + P.esc(t.evaluation_to || '—') + '</strong></div>' +
      '<div><span>Due date</span><strong>' + P.esc(t.due_date || 'Not specified') + '</strong></div></section>';
    var sections = qs.map(function (q, i) {
      var id = Number(q.id) || 0, type = String(q.question_type || 'rating'), rating = type === 'rating';
      var answer = answers[id] || {};
      var value = rating ? answer.rating : answer.answer_text;
      var fixed = value == null ? '' : String(value);
      var control = rating ? '<div class="pv-rt-rating-field"><label for="pv-rt-' + id + '">Your rating <span>0 to ' + P.esc(savedScale) + '</span></label>' +
        '<div class="pv-rt-rating-input"><input class="pv-input" id="pv-rt-' + id + '" type="number" data-rt-rating="' + id + '" min="0" max="' + P.esc(max || 0) + '" step="0.01" inputmode="decimal" value="' + P.esc(fixed) + '" placeholder="Enter score" ' + (editable && max ? '' : 'disabled') + ' aria-label="Rating out of ' + P.esc(savedScale) + '">' +
        '<span class="pv-rt-rating-max">/ ' + P.esc(savedScale) + '</span></div><div class="pv-rt-rating-track" aria-hidden="true"><span data-rt-meter="' + id + '"></span></div><small>Use the saved appraisal scale, with up to 2 decimal places.</small></div>' : '';
      var comment = '<div class="pv-rt-answer"><label class="pv-rt-comment" for="pv-rt-note-' + id + '">' + (rating ? 'Evidence / comments <span>Optional</span>' : 'Written response <span>Optional</span>') + '</label>' +
        '<textarea class="pv-input" id="pv-rt-note-' + id + '" data-rt-comment="' + id + '" rows="3" placeholder="' + (rating ? 'Add specific examples supporting your rating…' : 'Write your observation or recommendation…') + '" ' + (editable ? '' : 'disabled') + '>' + P.esc(rating ? (answer.answer_text || '') : fixed) + '</textarea></div>';
      return '<article class="pv-rt-question" data-rt-question="' + id + '" data-rt-type="' + P.esc(type) + '"><div class="pv-rt-question-title"><span class="pv-rt-index">' + (i + 1) + '</span><div><small>QUESTION ' + (i+1) + ' OF ' + qs.length + '</small><h3>' + P.esc(q.question_text || 'Reviewer question') + '</h3></div><span class="pv-rt-kind">' + (rating ? 'Rating required' : 'Written response') + '</span></div><div class="pv-rt-question-fields">' + control + comment + '</div><p class="pv-rt-field-error" data-rt-question-error="' + id + '" hidden></p></article>';
    }).join('');
    var blocked = !max || !required || !qs.length;
    var explanation = !max ? 'This review has no valid saved rating scale. Contact HR before completing it.' :
      !required ? 'This reviewer assignment has no rating questions. Contact HR to correct its template.' : '';
    var footerDescription = t.status === 'submitted' ? 'Submitted reviews are read-only.' :
      t.status === 'clarification_requested' ? 'Review any requested clarification before resubmitting.' :
      'Ratings are submitted together. This page does not save drafts to the server.';
    var footer = '<div class="pv-rt-actions"><div class="pv-rt-progress"><strong data-rt-progress>0 / ' + required + ' required ratings</strong><small>' + P.esc(footerDescription) + '</small></div><div class="pv-rt-action-buttons">' +
      '<button class="pv-btn" type="button" data-pv-route="performance-appraisals">' + (editable ? 'Cancel' : 'Back to Review Requests') + '</button>' +
      (editable && !blocked ? '<button type="submit" class="pv-btn primary" data-rt-submit>' + P.icon('send') + ' Submit Review</button>' : '') + '</div></div>';
    content.innerHTML = '<div class="pv-rt-page">' + head + identity +
      '<div class="pv-rt-section-title"><div><h2>Evaluation questions</h2><p>' + P.esc(t.appraisal_name || 'Appraisal') + ' · ' + qs.length + ' questions · ' + required + ' required ratings</p></div>' +
      '<div class="pv-rt-section-tools"><span class="pv-rt-scale">Rating maximum <strong>' + P.esc(savedScale) + '</strong></span><span class="pv-rt-status">' + P.chip(t.status, P.tone(t.status)) + '</span></div></div>' +
      '<div class="pv-rt-overview"><div class="pv-rt-overview-top"><strong data-rt-answered>0 of ' + qs.length + ' questions answered</strong><span>' + P.esc(statusText) + '</span></div><div class="pv-rt-overview-meter" aria-hidden="true"><span data-rt-overview-meter></span></div></div>' +
      (blocked ? '<div class="pv-rt-message error" role="status">' + P.esc(explanation) + '</div>' : '') +
      (saveSuccess ? '<div class="pv-rt-message success" role="status">Review submitted successfully. You can return to Review Requests.</div>' : '') +
      '<div class="pv-rt-message" data-rt-error role="status" aria-live="polite" hidden></div><form data-rt-form novalidate>' +
      (sections || '<div class="pv-card pv-rt-empty">No reviewer questions are configured for this assignment.</div>') + footer + '</form></div>';
    updateProgress(); P.lucide();
  }
  function updateProgress() {
    if (!task) return;
    var max = scale(task), nodes = content.querySelectorAll('[data-rt-rating]'), completed = 0, answered = 0;
    nodes.forEach(function (el) {
      var val = el.value.trim(), n = Number(val);
      var ok = val !== '' && isFinite(n) && max !== null && n >= 0 && n <= max && /^\d+(?:\.\d{1,2})?$/.test(val);
      if (ok) completed++;
      if (ok) answered++;
      var meter = content.querySelector('[data-rt-meter="' + el.dataset.rtRating + '"]');
      if (meter) meter.style.width = ok ? Math.max(0, Math.min(100, n / max * 100)) + '%' : '0%';
      var e = content.querySelector('[data-rt-question-error="' + el.dataset.rtRating + '"]');
      if (e && !e.hidden && ok) e.hidden = true;
    });
    content.querySelectorAll('[data-rt-question]:not([data-rt-type="rating"]) [data-rt-comment]').forEach(function(el){if(el.value.trim())answered++});
    var badge = content.querySelector('[data-rt-progress]');
    if (badge) badge.textContent = completed + ' / ' + nodes.length + ' required ratings completed';
    var count = content.querySelector('[data-rt-answered]');
    var all = (task.questions || []).length;
    if (count) count.textContent = answered + ' of ' + all + ' questions answered';
    var bar = content.querySelector('[data-rt-overview-meter]');
    if (bar) bar.style.width = (all ? (100*answered/all) : 0) + '%';
  }
  function feedback(message, kind) {
    var el = content.querySelector('[data-rt-error]');
    if (!el) return;
    el.className = 'pv-rt-message ' + (kind || 'error');
    el.textContent = message || '';
    el.hidden = !message;
    if (message) el.scrollIntoView({block:'nearest',behavior:'smooth'});
  }
  function collect() {
    var max = scale(task), errors = 0, rows = [];
    (task.questions || []).forEach(function (q) {
      var id = Number(q.id || 0), type = String(q.question_type || 'rating');
      var ratingEl = content.querySelector('[data-rt-rating="' + id + '"]');
      var noteEl = content.querySelector('[data-rt-comment="' + id + '"]');
      var rating = ratingEl ? ratingEl.value.trim() : null;
      var comment = noteEl ? noteEl.value.trim() : '';
      var error = content.querySelector('[data-rt-question-error="' + id + '"]');
      if (type === 'rating') {
        var num = Number(rating);
        var valid = rating !== '' && isFinite(num) && max !== null && num >= 0 && num <= max && /^\d+(?:\.\d{1,2})?$/.test(rating);
        if (!valid) {
          errors++;
          if (error) { error.textContent = 'Enter a rating between 0 and ' + max + ' with up to two decimal places.'; error.hidden = false; }
          if (ratingEl) ratingEl.setAttribute('aria-invalid', 'true');
        } else if (ratingEl) { ratingEl.removeAttribute('aria-invalid'); if (error) error.hidden = true; }
      }
      rows.push({question_id:id, rating:type === 'rating' ? rating : null, answer_text:comment});
    });
    return {answers:rows, errors:errors};
  }
  content.addEventListener('input', function (event) {
    if (event.target.matches('[data-rt-rating]')) { event.target.removeAttribute('aria-invalid'); updateProgress(); feedback(''); } else if (event.target.matches('[data-rt-comment]')) { updateProgress(); }
  });
  content.addEventListener('submit', function (event) {
    var form = event.target.closest('[data-rt-form]');
    if (!form) return;
    event.preventDefault();
    if (!task || !writable(task) || pending || saveSuccess) return;
    var values = collect();
    if (values.errors) { feedback('Complete all required ratings before submitting this review.'); return; }
    pending = true;
    var submit = content.querySelector('[data-rt-submit]');
    if (submit) { submit.disabled = true; submit.textContent = 'Submitting…'; }
    app.request('/reviewer-tasks/' + Number(task.id) + '/submit', {method:'POST', body:{answers: values.answers}}).then(function (result) {
      saveSuccess = true;
      task = result.task || Object.assign({}, task, {status:'submitted'});
      render();
    }).catch(function (error) {
      feedback(error && error.message ? error.message : 'Unable to submit this review.');
      if (submit) { submit.disabled = false; submit.textContent = 'Submit Review'; }
    }).finally(function () { pending = false; });
  });
  // Bootstrap and reviewer data are independent GETs. Running them in
  // parallel removes the extra network round trip on every first navigation;
  // access checks still run after both responses arrive (and on the server).
  var attempt = 0;
  function load() {
    var id = Number(root.dataset.initialDetailId || 0);
    if (!id) { showLoadError('No reviewer task was selected.'); return; }
    var requestNumber = ++attempt;
    task = null;
    saveSuccess = false;
    content.innerHTML = window.hrmsLoadingHtml
      ? window.hrmsLoadingHtml('page', 'Loading assigned review')
      : '<div class="pv-card pv-rt-loading" role="status">Loading assigned review…</div>';
    var loadTimer;
    var deadline = new Promise(function (_, reject) {
      loadTimer = window.setTimeout(function () {
        reject(new Error('The review is taking too long to load. Please try again.'));
      }, 16000);
    });
    Promise.race([Promise.all([app.request('/bootstrap?readiness=0'), app.request('/reviewer-tasks/' + id)]), deadline]).then(function (results) {
      if (!root.isConnected || requestNumber !== attempt) return;
      var boot = results[0] || {}, response = results[1] || {};
      if (!boot.foundation || !boot.foundation.ready) {
        throw new Error('Performance PMS setup is incomplete. Contact HR or your administrator.');
      }
      var actor = Number(boot.actor_employee_id) || 0;
      var assigned = response.task || null;
      if (!actor || !assigned || Number(assigned.reviewer_employee_id) !== actor || Number(assigned.employee_id) === actor) {
        throw new Error('This review is not assigned to your account.');
      }
      app.state.bootstrap = boot;
      app.state.actor = actor;
      app.state.role = boot.role || 'employee';
      app.state.experienceRole = boot.experience_role || 'employee';
      task = assigned;
      render();
    }).catch(function (error) {
      if (!root.isConnected || requestNumber !== attempt) return;
      showLoadError(error && error.message ? error.message : 'Unable to load the assigned review.');
    }).finally(function () { window.clearTimeout(loadTimer); });
  }
  function showLoadError(message) {
    content.innerHTML = '<div class="pv-card pv-rt-load-error" role="alert"><h2>Review could not be loaded</h2>' +
      '<p>' + P.esc(message) + '</p><div class="pv-rt-load-actions">' +
      '<button class="pv-btn primary" type="button" data-rt-retry>Retry loading</button>' +
      '<button class="pv-btn" type="button" data-pv-route="performance-appraisals">Back to Appraisals</button></div></div>';
  }
  content.addEventListener('click', function (event) {
    if (event.target.closest('[data-rt-retry]')) { event.preventDefault(); load(); }
  });
  load();
  } // end start()

  if (initialize()) return;
  var dependency = document.querySelector('script[src*="/performance-common.js"]');
  var started = Date.now();
  // Normally the helper's load event resolves this immediately. The bounded
  // fallback also covers cached/injected scripts whose load already fired.
  if (dependency) dependency.addEventListener('load', initialize, {once: true});
  root.addEventListener('click', function (event) {
    if (!event.target.closest('[data-rt-dependency-retry]')) return;
    event.preventDefault();
    if (initialize()) return;
    if (!dependency || !dependency.src) return;
    var retry = document.createElement('script');
    retry.src = dependency.src;
    retry.onload = initialize;
    document.head.appendChild(retry);
  });
  (function waitForDependency() {
    if (!root.isConnected || initialize()) return;
    if (Date.now() - started >= 12000) {
      var content = root.querySelector('[data-pv-content]');
      if (content) content.innerHTML = '<div class="pv-card pv-rt-load-error" role="alert"><h2>Unable to initialize review</h2>' +
        '<p>A required PMS script could not be loaded. Retry without leaving this page.</p>' +
        '<button type="button" class="pv-btn primary" data-rt-dependency-retry>Retry loading</button></div>';
      return;
    }
    window.setTimeout(waitForDependency, 100);
  })();
})(window, document);

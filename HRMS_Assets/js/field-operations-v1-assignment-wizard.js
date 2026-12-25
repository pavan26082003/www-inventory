/* Field Operations V1 — map-first New Assignment composer.
 * Reuses existing Leaflet picker + authorized data-fieldops-form="assignment" save handler.
 * Responsive wizard steps over one existing form; no new backend contract. */
(function (window, document) {
  'use strict';
  function init(shell) {
    if (!shell || shell.dataset.foaInitialized === '1') return;
    shell.dataset.foaInitialized = '1';
    var form = shell.querySelector('[data-foa-form]');
    if (!form) return;
    var root = shell.closest('[data-field-ops-page]');
    var cfg = {};
    try { cfg = JSON.parse(root.getAttribute('data-field-ops-config') || '{}'); } catch (ignore) {}
    var ctx = cfg.context || {};
    var draftKey = ['hrms_fo_v1_map_composer', ctx.brand_id || 'brand', ctx.branch_id || 'branch', ctx.hrms_user_id || 'user'].join('_');
    var compose = shell.querySelector('[data-foa-compose]');
    var reviewPanel = shell.querySelector('[data-foa-review]');
    var help = shell.querySelector('[data-foa-help]');
    var back = shell.querySelector('[data-foa-back]');
    var next = shell.querySelector('[data-foa-next]');
    var submit = shell.querySelector('[data-foa-submit]');
    var errors = shell.querySelector('[data-foa-errors]');
    var draftState = shell.querySelector('[data-foa-draft-state]');
    var cancel = shell.querySelector('[data-foa-cancel]');
    var reviewMode = false;
    var mobileBreakpoint = window.matchMedia ? window.matchMedia('(max-width:780px)') : null;
    var stage = 'details';
    var stepper = shell.querySelector('[data-foa-stepper]');
    var desktopHeading = root && root.querySelector('.fo-work-head');
    var stepperHome = stepper && stepper.parentNode;
    var stepperAnchor = stepper && stepper.nextSibling;
    var stageHints = {details:'Work, people and destination',schedule:'Visit timing and requirements',review:'Confirm and create assignment'};
    function positionStepper() {
      if (!stepper || !desktopHeading || !stepperHome) return;
      if (!isMobile()) {
        if (stepper.parentNode !== desktopHeading) desktopHeading.appendChild(stepper);
        desktopHeading.classList.add('foa-integrated-head');
      } else {
        desktopHeading.classList.remove('foa-integrated-head');
        if (stepper.parentNode !== stepperHome) stepperHome.insertBefore(stepper, stepperAnchor);
      }
    }
    var stageTitle = shell.querySelector('[data-foa-stage-title]');
    var stageDescription = shell.querySelector('[data-foa-stage-description]');
    var stageLabels = {details:'Assignment Details',destination:'Select Destination',schedule:'Schedule & Rules',review:'Review & Assign'};
    function isMobile() { return mobileBreakpoint ? mobileBreakpoint.matches : window.innerWidth <= 780; }
    function steps() { return isMobile() ? ['details','destination','schedule','review'] : ['details','schedule','review']; }
    function showStage(target, options) {
      options = options || {};
      if (!isMobile() && target === 'destination') target = 'details';
      stage = target; reviewMode = stage === 'review';
      var list = steps(), index = list.indexOf(stage);
      compose.dataset.foaStage = stage;
      compose.classList.toggle('foa-phone',isMobile());
      compose.hidden = reviewMode; reviewPanel.hidden = !reviewMode;
      if (reviewMode) review();
      Array.prototype.forEach.call(compose.querySelectorAll('[data-foa-part]'),function(part){
        var key=part.dataset.foaPart;
        part.hidden = !(stage === 'details' && (key === 'work' || key === 'people' || (!isMobile() && key === 'site')) || stage === 'destination' && key === 'site' || stage === 'schedule' && (key === 'schedule' || key === 'rules'));
      });
      var map = compose.querySelector('.foa-map-column');
      map.hidden = !(stage === 'destination' || stage === 'details' && !isMobile());
      if (stageTitle) stageTitle.textContent = stage === 'destination' ? 'Destination Details' : stageLabels[stage];
      if (stageDescription) stageDescription.textContent = stage === 'schedule' ? 'Set visit dates, times and work requirements.' : stage === 'destination' ? 'Confirm the site and address after placing the pin.' : 'Set the work information and employee.';
      back.hidden = index <= 0; next.hidden = reviewMode; submit.hidden = !reviewMode;
      if (cancel) cancel.hidden = index > 0;
      next.firstChild.nodeValue = stage === 'destination' ? 'Confirm Destination ' : 'Next ';
      if (help) help.textContent = 'Step ' + (index+1) + ' of ' + list.length + ' · ' + stageLabels[stage];
      if (stepper) {
        positionStepper();
        stepper.replaceChildren();
        var status = document.createElement('span'); status.className='foa-step-caption'; status.textContent='Step '+(index+1)+' of '+list.length+' · '+stageLabels[stage]; status.setAttribute('aria-live','polite'); stepper.appendChild(status);
        list.forEach(function(key,i){
          var item=document.createElement('div'); item.className='foa-step'+(i===index?' is-current':i<index?' is-complete':'');
          if(i===index) item.setAttribute('aria-current','step');
          var num=document.createElement('span'); num.textContent=String(i+1); var name=document.createElement('strong'); name.textContent=stageLabels[key]; if (!isMobile()) { var copy=document.createElement('div'); var hint=document.createElement('small'); hint.textContent=stageHints[key] || ''; copy.append(name,hint); item.append(num,copy); } else { item.append(num,name); } stepper.appendChild(item);
        });
      }
      if (!options.keepError) hideError();
      if (!options.noScroll) {
        var detailScroll=compose.querySelector('.foa-detail-scroll'); if(detailScroll) detailScroll.scrollTop=0;
        reviewPanel.scrollTop=0; scrollToComposer();
      }
      if (!map.hidden && root) window.setTimeout(function(){if(!map.hidden && shell.isConnected) root.dispatchEvent(new CustomEvent('foa:destination-visible'));},100);
      if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }
    function viewportUpdate() { if (!shell.isConnected) { if(mobileBreakpoint && mobileBreakpoint.removeEventListener) mobileBreakpoint.removeEventListener('change',viewportUpdate); else window.removeEventListener('resize',viewportUpdate); return; } showStage(stage,{noScroll:true,keepError:true}); }
    if (mobileBreakpoint && mobileBreakpoint.addEventListener) mobileBreakpoint.addEventListener('change',viewportUpdate);
    else window.addEventListener('resize',viewportUpdate);
    function field(name) { return form.querySelector('[name="' + name + '"]'); }
    function value(name) { var el = field(name); return el ? String(el.value || '').trim() : ''; }
    function label(name, fallback) { var el = field(name); return el && el.selectedOptions && el.selectedOptions[0] ? el.selectedOptions[0].textContent.trim() : (fallback || ''); }
    function hideError() { if (errors) { errors.hidden = true; errors.textContent = ''; } form.querySelectorAll('[data-foa-invalid]').forEach(function(el){ el.removeAttribute('data-foa-invalid'); el.removeAttribute('aria-invalid'); }); }
    function fail(message, el) {
      if (errors) { errors.textContent = message; errors.hidden = false; }
      if (el) { var details = el.closest('details'); if (details) details.open = true; }
      var part = el && el.closest('[data-foa-part]');
      var key = part && part.dataset.foaPart;
      var target = key === 'schedule' || key === 'rules' ? 'schedule' : key === 'site' || (el && el.hasAttribute('data-fieldops-location-query')) ? 'destination' : 'details';
      showStage(target,{keepError:true,noScroll:true});
      if (el) { el.setAttribute('data-foa-invalid',''); el.setAttribute('aria-invalid','true'); }
      if (el && el.focus) { try { el.focus({preventScroll:false}); } catch (ignore) { el.focus(); } }
      return false;
    }
    function validate(part) {
      hideError();
      if (!part || part === "details") {
      if (!value('title')) return fail('Enter an assignment title.', field('title'));
      if (!value('employee_user_id')) return fail('Select an eligible field employee.', field('employee_user_id'));
      }
      if (!part || part === 'destination') {
      if (!value('site_name') || /^(pinned destination|selected destination|current location)$/i.test(value('site_name'))) return fail('Enter a descriptive site name rather than the generic map-pin label.', field('site_name'));
      var lat = Number(value('destination_lat')), lng = Number(value('destination_lng'));
      if (!value('destination_lat') || !value('destination_lng') || !Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
        return fail('Select the destination using a location result or by placing a pin on the map.', form.querySelector('[data-fieldops-location-query]'));
      }
      if (!value('destination_address') || /^(pinned destination|selected destination|current location)$/i.test(value('destination_address'))) return fail('Confirm the destination address or a useful site entry description.', field('destination_address'));
      }
      if (!part || part === 'schedule') {
      var startDate = value('assignment_date'), endDate = value('assignment_end_date');
      if (!startDate || !endDate) return fail('Choose the start and end dates.', field('assignment_date'));
      if (endDate < startDate) return fail('End date cannot be earlier than the start date.', field('assignment_end_date'));
      var startTime = (form.querySelector('[data-foa-start-time]') || {}).value || '';
      var endTime = (form.querySelector('[data-foa-end-time]') || {}).value || '';
      if (!startTime || !endTime || (startDate === endDate && endTime <= startTime)) return fail('Choose a valid start and end time.', form.querySelector('[data-foa-end-time]'));
      var radius = Number(value('destination_radius_meters'));
      if (!Number.isFinite(radius) || radius < 10 || radius > 5000) return fail('Geofence radius must be between 10 and 5000 metres.', field('destination_radius_meters'));
      }
      return true;
    }
    function review() {
      var grid = shell.querySelector('[data-foa-review-grid]');
      if (!grid) return;
      var timeStart = (form.querySelector('[data-foa-start-time]') || {}).value || '';
      var timeEnd = (form.querySelector('[data-foa-end-time]') || {}).value || '';
      var policies = ['tracking_required','proof_required','geofence_required','manager_review_required'].filter(function (n) { return (field(n) || {}).checked; }).map(function (n) { return n.replace(/_required/g, '').replace(/_/g, ' '); }).join(' · ');
      var rows = [
        ['Assignment', value('title')], ['Work Type', label('work_type_id', 'General')], ['Priority', label('priority', 'Medium')],
        ['Employee', label('employee_user_id', 'Not selected')], ['Reviewing Manager', label('manager_user_id', 'Existing HRMS policy')],
        ['Client', value('client_name') || 'Not specified'], ['Site', value('site_name')],
        ['Destination Address', value('destination_address')], ['Map Coordinates', value('destination_lat') + ', ' + value('destination_lng')],
        ['Schedule', startDateLabel(value('assignment_date')) + ' ' + timeStart + ' → ' + startDateLabel(value('assignment_end_date')) + ' ' + timeEnd],
        ['Execution Policies', policies || 'No optional requirements'], ['Instructions', value('instructions') || 'Not provided'], ['Checklist', value('checklist') || 'Not provided']
      ];
      grid.replaceChildren();
      rows.forEach(function (entry) {
        var box = document.createElement('div'); box.className = 'foa-review-item';
        var key = document.createElement('span'); key.textContent = entry[0];
        var data = document.createElement('strong'); data.textContent = entry[1];
        box.appendChild(key); box.appendChild(data); grid.appendChild(box);
      });
    }
    function startDateLabel(s) { return String(s || 'Not scheduled'); }
    function advance() {
      if(stage === 'details') {
        if(!validate('details')) return;
        if(isMobile()) { showStage('destination'); return; }
        if(!validate('destination')) return;
        showStage('schedule'); return;
      }
      if(stage === 'destination') { if(validate('destination')) showStage('schedule'); return; }
      if(stage === 'schedule' && validate()) showStage('review');
    }
    function previous() { var list=steps(); var i=list.indexOf(stage); if(i>0) showStage(list[i-1]); }
    function scrollToComposer() { try { if (isMobile()) { shell.scrollIntoView({behavior:'smooth',block:'nearest'}); } else { var heading = root && root.querySelector('.fo-work-head'); (heading || shell).scrollIntoView({behavior:'auto',block:'start'}); } } catch (ignore) {} }
    function prepareDates() {
      var start = value('assignment_date'), end = value('assignment_end_date');
      field('assignment_start_date').value = start;
      field('expected_start_at').value = start + ' ' + form.querySelector('[data-foa-start-time]').value + ':00';
      field('expected_end_at').value = end + ' ' + form.querySelector('[data-foa-end-time]').value + ':00';
    }
    function saveLocalDraft() {
      var fields = {};
      Array.prototype.forEach.call(form.elements,function (el) { if (el.name && el.name !== 'assignment_source') fields[el.name] = el.type === 'checkbox' ? el.checked : el.value; });
      fields.__start_time = form.querySelector('[data-foa-start-time]').value;
      fields.__end_time = form.querySelector('[data-foa-end-time]').value;
      try { window.sessionStorage.setItem(draftKey,JSON.stringify({fields:fields})); if (draftState) draftState.textContent='Saved in this browser tab'; }
      catch (ignore) { if (draftState) draftState.textContent='Draft storage unavailable'; }
    }
    function restoreLocalDraft() {
      try {
        var raw = window.sessionStorage.getItem(draftKey); if (!raw) return;
        var data = JSON.parse(raw); if (!data || !data.fields) return;
        Object.keys(data.fields).forEach(function (name) {
          if (name === '__start_time' || name === '__end_time') return;
          var el = field(name); if (!el || name === 'assignment_source') return;
          // Never restore a stale employee that is no longer authorized/eligible in this session.
          if (name === 'employee_user_id' && !Array.prototype.some.call(el.options || [],function (opt) {return opt.value === String(data.fields[name]);})) return;
          if (el.type === 'checkbox') el.checked = Boolean(data.fields[name]); else el.value = String(data.fields[name] == null ? '' : data.fields[name]);
        });
        form.querySelector('[data-foa-start-time]').value = data.fields.__start_time || '09:00';
        form.querySelector('[data-foa-end-time]').value = data.fields.__end_time || '17:00';
        if (draftState) draftState.textContent = 'Local draft restored';
        if (root) window.setTimeout(function () { root.dispatchEvent(new CustomEvent('foa:destination-visible')); },100);
      } catch (ignore) {}
    }
    next.addEventListener('click', advance);
    back.addEventListener('click', previous);
    shell.querySelector('[data-foa-save-draft]').addEventListener('click',saveLocalDraft);
    form.addEventListener('submit',function (event) {
      if (!reviewMode) { event.preventDefault(); event.stopImmediatePropagation(); advance(); return; }
      if (!validate()) { event.preventDefault(); event.stopImmediatePropagation(); return; }
      prepareDates();
      // Existing V1 submit handler sends the payload. Do not disable submit before it runs.
      if (submit) submit.disabled = true;
      window.setTimeout(function () { if (submit && shell.isConnected) submit.disabled = false; },4500);
    },true);
    form.addEventListener('foa:assignment-saved',function () { try { window.sessionStorage.removeItem(draftKey); } catch (ignore) {} if (draftState) draftState.textContent='Assignment created'; });
    // Reuse existing V1 search, keeping suggestions as an overlay instead of a layout column.
    var results = shell.querySelector('[data-fieldops-location-results]');
    var searchInput = shell.querySelector('[data-fieldops-location-query]');
    var searchButton = shell.querySelector('[data-fieldops-location-search]');
    function updateResults() {
      if (!results) return;
      // Hide an untouched empty placeholder, but show API search results, loading, and errors.
      var text = String(results.textContent || '');
      var isInitial = text.indexOf('Search for a destination to see matching places.') !== -1;
      results.classList.toggle('is-visible',!isInitial && !!text.trim());
    }
    if (results && window.MutationObserver) new MutationObserver(updateResults).observe(results,{childList:true,subtree:true});
    if (searchInput && searchButton) searchInput.addEventListener('keydown',function (event) {
      if (event.key === 'Enter') { event.preventDefault(); searchButton.click(); }
    });
    shell.addEventListener('click',function (event) {
      if (event.target.closest && event.target.closest('[data-fieldops-location-result]')) {
        window.setTimeout(function () { if (results) results.classList.remove('is-visible'); },0);
      }
    });
    restoreLocalDraft();
    showStage('details',{noScroll:true});
  }
  function run() { document.querySelectorAll('[data-foa-composer]').forEach(init); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',run); else run();
})(window,document);

/* Employee Attendance Setup — Update 3B (workspace key: profiles) */
(function (global) {
  'use strict';
  var api = {};
  var root, live, node, busy = false, employeeRequest = 0, registerRequest = 0, effectiveRequest = 0;
  var baseline = null, pending = null;
  var state = {
    page: 1,
    perPage: 25,
    totalPages: 1,
    total: 0,
    summary: {},
    employees: [],
    selectedId: null,
    selectedIds: {},
    selectedInfo: {},
    draft: null,
    dirty: false,
    tab: 'configuration',
    q: '',
    status: 'active',
    mode: '',
    config: '',
    branch: '',
    department: '',
    modeFilterCard: ''
  };

  function $(sel, parent) { return (parent || node || root).querySelector(sel); }
  function el(tag, cls, txt) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (txt !== undefined) n.textContent = String(txt);
    return n;
  }
  function add(parent) {
    for (var i = 1; i < arguments.length; i++) if (arguments[i]) parent.appendChild(arguments[i]);
    return parent;
  }
  function icon(name) {
    var n = el('i');
    n.setAttribute('data-lucide', name);
    n.setAttribute('aria-hidden', 'true');
    return n;
  }
  function sectionChevron(){var i=icon('chevron-down');i.className='av2-chevron';return i;}
  function icons() {
    if (global.lucide && global.lucide.createIcons) global.lucide.createIcons();
    if (global.HRMSErpScrollbars) {
      global.HRMSErpScrollbars.scan(node || root);
      global.HRMSErpScrollbars.refresh();
    }
  }
  function endpoint(key) { return (live.endpoints && live.endpoints[key]) || ''; }
  function message(text, isError) {
    var n = root.querySelector('.av2-feedback');
    if (!n) return;
    n.hidden = !text;
    n.textContent = text || '';
    n.classList.toggle('is-error', !!isError);
  }
  function modeMeta(mode) {
    return ({
      office: { label: 'Office', icon: 'building-2', tone: 'blue' },
      field: { label: 'Field', icon: 'map-pin', tone: 'green' },
      remote: { label: 'Work From Home', icon: 'house', tone: 'purple' },
      hybrid: { label: 'Hybrid', icon: 'laptop', tone: 'orange' }
    })[mode] || { label: 'Office', icon: 'building-2', tone: 'blue' };
  }
  function canManage() { return !!live.manage; }
  function csrfHeaders() {
    var token = document.querySelector('meta[name="csrf-token"]');
    var headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
    if (token) headers['X-CSRF-TOKEN'] = token.getAttribute('content') || '';
    return headers;
  }
  function req(url, options) {
    options = options || {};
    var init = {
      method: options.method || 'GET',
      credentials: 'same-origin',
      headers: csrfHeaders()
    };
    if (options.body) {
      init.headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(options.body);
    }
    return fetch(url, init).then(function (res) {
      return res.json().then(function (json) {
        if (!res.ok || (json && json.success === false)) {
          throw new Error((json && (json.message || json.error)) || ('Request failed (' + res.status + ')'));
        }
        return json.data !== undefined ? json.data : json;
      });
    });
  }
  function qs(params) {
    return Object.keys(params).filter(function (k) {
      return params[k] !== '' && params[k] !== null && params[k] !== undefined;
    }).map(function (k) {
      return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    }).join('&');
  }

  function fillLookups() {
    var branch = $('[data-eas-branch]');
    var dept = $('[data-eas-department]');
    if (!branch || branch.options.length > 1) return;
    (live.branches || []).forEach(function (b) {
      if (!b.value) return;
      var option=el('option','',b.label);option.value=b.value;branch.appendChild(option);
    });
    (live.departments || []).forEach(function (d) {
      if (!d.value) return;
      var o = el('option', '', d.label);
      o.value = d.value;
      dept.appendChild(o);
    });
  }

  function renderSummary() {
    var host = $('[data-eas-summary]');
    if (!host) return;
    var s = state.summary || {};
    var cards = [
      { key: '', label: 'Total Employees', value: s.total || 0, icon: 'users', tone: 'purple' },
      { key: 'office', label: 'Office', value: s.office || 0, icon: 'building-2', tone: 'blue' },
      { key: 'field', label: 'Field', value: s.field || 0, icon: 'map-pin', tone: 'green' },
      { key: 'remote', label: 'Work From Home', value: s.remote || 0, icon: 'house', tone: 'purple' },
      { key: 'hybrid', label: 'Hybrid', value: s.hybrid || 0, icon: 'laptop', tone: 'orange' },
      { key: 'needs', label: 'Needs Configuration', value: s.needs_configuration || 0, icon: 'triangle-alert', tone: 'orange' }
    ];
    host.replaceChildren();
    cards.forEach(function (c) {
      var b = el('button', 'av2-card av2-kpi av2-eas-kpi' + (((c.key === 'needs' ? state.config === 'needs_configuration' && !state.mode : c.key ? state.mode === c.key && !state.config : !state.mode && !state.config)) ? ' is-active' : ''));
      b.type = 'button';
      add(b, add(el('span', 'av2-icon av2-tone-' + c.tone), icon(c.icon)), add(el('span', 'av2-grow'), el('span', 'av2-muted', c.label), el('strong', '', String(c.value))));
      b.addEventListener('click', function () {
        state.modeFilterCard = c.key;
        state.mode = (c.key && c.key !== 'needs') ? c.key : '';
        state.config = c.key === 'needs' ? 'needs_configuration' : '';
        state.page = 1;
        $('[data-eas-mode-filter]').value = state.mode;
        $('[data-eas-config-filter]').value = state.config;
        loadRegister();
      });
      host.appendChild(b);
    });
  }

  function renderList() {
    var list = $('[data-eas-list]');
    var total = $('[data-eas-total]');
    var pageLabel = $('[data-eas-page-label]');
    var selectedCount = $('[data-eas-selected-count]');
    var bulk = $('[data-eas-bulk]');
    var pageCheck=$('[data-eas-select-page]');if(pageCheck){pageCheck.checked=state.employees.length>0&&state.employees.every(function(e){return !!state.selectedIds[e.id];});pageCheck.indeterminate=!pageCheck.checked&&state.employees.some(function(e){return !!state.selectedIds[e.id];});}
    $('[data-eas-prev]').disabled=state.page<=1; $('[data-eas-next]').disabled=state.page>=state.totalPages;
    if (total) total.textContent = state.total + ' employee' + (state.total === 1 ? '' : 's');
    if (pageLabel) pageLabel.textContent = 'Page ' + state.page + ' of ' + state.totalPages;
    if (selectedCount) selectedCount.textContent = Object.keys(state.selectedIds).length + ' selected';
    if (bulk) {
      bulk.disabled = !canManage() || Object.keys(state.selectedIds).length === 0;
      bulk.title = bulk.disabled && canManage() ? 'Tick one or more employees first' : '';
    }
    list.replaceChildren();
    if (!state.employees.length) {
      add(list, add(el('div', 'av2-empty'), icon('users'), el('p', '', 'No employees match the current filters.')));
      icons();
      return;
    }
    state.employees.forEach(function (emp) {
      var meta = modeMeta(emp.attendance_mode);
      var row = el('div', 'av2-record av2-eas-emp' + (String(state.selectedId) === String(emp.id) ? ' is-active' : ''));
      var check = el('input');
      check.type = 'checkbox';
      check.checked = !!state.selectedIds[emp.id];
      check.addEventListener('click', function (e) { e.stopPropagation(); });
      check.addEventListener('change', function () {
        if (check.checked) rememberSelected(emp);
        else forgetSelected(emp.id);
        renderList();
      });
      var body = el('button', 'av2-eas-emp-main');
      body.type = 'button';
      add(body,
        el('span', 'av2-mini-icon av2-eas-avatar', initials(emp.display_name)),
        add(el('span', 'av2-record-copy'),
          el('strong', '', emp.display_name || 'Employee'),
          el('small', '', [emp.employee_code, emp.department_name, branchLabel(emp.branch_id)].filter(Boolean).join(' · ')),
          el('small', 'av2-record-summary', emp.shift_name || 'Shift not resolved')
        )
      );
      body.addEventListener('click', function () { selectEmployee(emp.id); });
      var chip = el('span', 'av2-chip av2-tone-' + meta.tone, meta.label);
      if (emp.status !== 'active') chip.textContent += ' · ' + (emp.status || 'Inactive');
      if (emp.needs_configuration) { chip.title='Needs configuration'; chip.textContent += ' · Review'; }
      add(row, check, body, chip);
      list.appendChild(row);
    });
    icons();
  }

  function rememberSelected(emp) {
    state.selectedIds[emp.id] = true;
    state.selectedInfo[emp.id] = {
      name: emp.display_name || '',
      code: emp.employee_code || '',
      meta: [emp.department_name, branchLabel(emp.branch_id)].filter(Boolean).join(' · '),
      mode: emp.attendance_mode
    };
  }
  function forgetSelected(id) { delete state.selectedIds[id]; delete state.selectedInfo[id]; }
  function initials(name) { return String(name || 'Employee').trim().split(/\s+/).slice(0,2).map(function(x){return x.charAt(0).toUpperCase();}).join(''); }
  function branchLabel(id) { var b=(live.branches || []).find(function(x){return String(x.value)===String(id);}); return b ? b.label : ''; }
  function field(label, control, wide) {
    var wrap = el('label', 'av2-field' + (wide ? ' is-wide' : ''));
    add(wrap, el('span', '', label), control);
    return wrap;
  }
  function input(type, value) {
    var i = el('input');
    i.type = type || 'text';
    if (value !== undefined && value !== null) i.value = value;
    return i;
  }
  function select(options, value) {
    var s = el('select');
    (options || []).forEach(function (o) {
      var opt = el('option', '', typeof o === 'object' ? o.label : o);
      opt.value = typeof o === 'object' ? o.value : o;
      if (String(opt.value) === String(value)) opt.selected = true;
      s.appendChild(opt);
    });
    return s;
  }
  function check(label, checked) {
    var wrap = el('label', 'av2-check');
    var c = el('input');
    c.type = 'checkbox';
    c.checked = !!checked;
    add(wrap, c, el('span', '', label));
    wrap._input = c;
    return wrap;
  }

  function renderEditor() {
    var editor = $('[data-eas-editor]');
    if (!editor) return;
    if (!state.draft) {
      var empty = el('div', 'av2-empty av2-eas-empty');
      if (state.employees.length) {
        add(empty, icon('loader-circle'), el('strong', '', 'Opening employee configuration'), el('p', '', 'Loading ' + (state.employees[0].display_name || 'the first employee') + ' so this panel is never blank.'));
      } else {
        add(empty, icon('users'), el('strong', '', 'No employees match these filters'), el('p', '', 'Adjust search or filters, or clear the mode summary cards to see the full register.'));
      }
      editor.replaceChildren(empty);
      icons();
      return;
    }
    var d = state.draft;
    var emp = d.employee || {};
    var ed = d.editable || {};
    var mode = d.attendance_mode || 'office';
    editor.replaceChildren();

    var header = el('div', 'av2-panel-header');
    var meta = modeMeta(mode);
    add(header,
      add(el('div', 'av2-grow'),
        add(el('div', 'av2-eas-emp-head'),
          add(el('span', 'av2-mini-icon av2-tone-' + meta.tone), icon(meta.icon)),
          add(el('div', ''),
            el('h2', '', emp.display_name || 'Employee'),
            el('p', '', [emp.employee_code, emp.status, modeMeta(mode).label].filter(Boolean).join(' · '))
          )
        )
      )
    );
    var actions = el('div', 'av2-actions');
    var back = el('button', 'av2-btn av2-mobile-back');
    back.type = 'button';
    add(back, icon('arrow-left'), document.createTextNode('Back'));
    back.addEventListener('click', async function () {
      if (busy || (state.dirty && !await root.av2Confirm('Discard unsaved changes?'))) return;
      employeeRequest++; pending = baseline = null; state.dirty = false;
      root.classList.remove('is-editor');
      // Mobile: return to the list. Desktop keeps a selected employee so the panel is not blank.
      if (window.matchMedia && window.matchMedia('(max-width: 767px)').matches) {
        state.selectedId = null;
        state.draft = null;
        renderEditor();
        renderList();
        return;
      }
      renderList();
    });
    var cancel = el('button', 'av2-btn');
    cancel.type = 'button';
    cancel.textContent = 'Cancel';
    cancel.addEventListener('click', async function () {
      if (busy || (state.dirty && !await root.av2Confirm('Discard unsaved changes?'))) return;
      state.dirty = false; pending = baseline = null; selectEmployee(emp.id);
    });
    var save = el('button', 'av2-btn is-primary');
    save.type = 'button';
    save.textContent = 'Save'; save.dataset.easSave = '1';
    save.disabled = !canManage() || busy || !state.dirty || state.tab !== 'configuration';
    save.addEventListener('click', saveConfiguration);
    add(actions, back, cancel);
    if (canManage() && state.tab === 'configuration') add(actions, save);
    add(header, actions);
    editor.appendChild(header);

    var tabs = el('div', 'av2-eas-tabs');
    [['configuration', 'Configuration'], ['effective', 'Effective Setup'], ['history', 'History']].forEach(function (t) {
      var b = el('button', 'av2-tab' + (state.tab === t[0] ? ' is-active' : ''));
      b.type = 'button';
      b.textContent = t[1];
      b.addEventListener('click', function () {
        if (busy || state.tab === t[0]) return;
        if (state.tab === 'configuration') pending = collectForm();
        state.tab = t[0];
        renderEditor();
      });
      tabs.appendChild(b);
    });
    editor.appendChild(tabs);

    var scroll = el('div', 'av2-scroll');
    scroll.setAttribute('data-erp-scroll', 'compact');
    if (state.tab === 'configuration') {
      var form = renderConfigurationForm(d, ed, mode); scroll.appendChild(form);
      if (!baseline) baseline = collectForm(form);
      if (pending) { Array.from(form.querySelectorAll('[data-eas-field]')).forEach(function(n){var k=n.dataset.easField;if(!Object.prototype.hasOwnProperty.call(pending,k))return;if(n.type==='checkbox')n.checked=!!Number(pending[k]);else n.value=pending[k];}); }
      if(form._refresh) form._refresh();
    }
    else if (state.tab === 'effective') scroll.appendChild(el('div', 'av2-eas-effective', 'Loading effective setup…'));
    else scroll.appendChild(el('div', 'av2-eas-history', 'Loading history…'));
    editor.appendChild(scroll);
    editor.appendChild(add(el('div', 'av2-footer'), el('span', '', state.dirty ? 'Unsaved changes' : 'Saved configuration')));
    icons();
    if (state.tab === 'effective') loadEffective();
    if (state.tab === 'history') loadHistory();
  }

  function renderConfigurationForm(d, ed, mode) {
    var form = el('div', 'av2-form');
    form.dataset.easForm = '1';

    var modeSection = el('details', 'av2-section');
    modeSection.open = true;
    add(modeSection, add(el('summary', ''), el('span', 'av2-number', '1'), el('span', '', 'Attendance Mode & Preset'), sectionChevron()));
    var modeFields = el('div', 'av2-fields');
    var modeSelect = select([
      { value: 'office', label: 'Office' },
      { value: 'field', label: 'Field' },
      { value: 'remote', label: 'Work From Home' },
      { value: 'hybrid', label: 'Hybrid' }
    ], mode);
    modeSelect.dataset.easField = 'attendance_mode';
    modeSelect.hidden = true;
    var modeCards = el('div', 'av2-eas-modecards');
    ['office','field','remote','hybrid'].forEach(function(key){var m=modeMeta(key), b=el('button','av2-btn av2-eas-mode'); b.type='button'; b.dataset.mode=key; add(b,icon(m.icon),el('span','',m.label)); b.onclick=function(){if(!canManage())return;modeSelect.value=key; modeSelect.dispatchEvent(new Event('change',{bubbles:true}));}; modeCards.appendChild(b);});
    add(modeFields, field('Attendance mode',add(el('div',''), modeSelect, modeCards),true));
    var presetOpts = [{ value: '', label: 'Keep current settings' }].concat((d.lookups.presets || []).filter(function (p) {
      return p.status === 'active';
    }).map(function (p) {
      return { value: String(p.id), label: p.preset_name + ' · ' + modeMeta(p.attendance_mode).label };
    }));
    var presetSelect = select(presetOpts, '');
    presetSelect.dataset.easField = 'preset_id';
    add(modeFields, field('Apply preset', presetSelect,true));
    if(ed.preset_id) add(modeFields,el('p','av2-muted is-wide','Current preset snapshot retained unless explicitly replaced.'));
    modeSection.appendChild(modeFields);
    form.appendChild(modeSection);

    var schedule = el('details', 'av2-section');
    schedule.open = true;
    add(schedule, add(el('summary', ''), el('span', 'av2-number', '2'), el('span', '', 'Work Schedule'), sectionChevron()));
    var scheduleFields = el('div', 'av2-fields');
    var inheritShift = check('Inherit applicable shift', !!ed.inherit_shift);
    inheritShift._input.dataset.easField = 'inherit_shift';
    // Inheritance is represented in the assignment selector.
    inheritShift.hidden = true;
    var shiftOpts = [{ value: '', label: 'Select shift' }].concat((d.lookups.shifts || []).filter(function (s) {
      return s.status === 'active';
    }).map(function (s) {
      return { value: String(s.id), label: s.shift_name + ' · ' + String(s.start_time || '').slice(0, 5) + '–' + String(s.end_time || '').slice(0, 5) };
    }));
    var shiftSelect = select([{value:'inherit',label:'Inherit applicable shift'}].concat(shiftOpts.slice(1)), ed.inherit_shift ? 'inherit' : (ed.shift_id || 'inherit'));
    shiftSelect.dataset.easField = 'shift_id';
    add(scheduleFields, field('Shift assignment', shiftSelect, true), inheritShift);
    var inheritWeekly = check('Inherit weekly off policy', !!ed.inherit_weekly_off);
    inheritWeekly._input.dataset.easField = 'inherit_weekly_off';
    // Inheritance is represented in the assignment selector.
    inheritWeekly.hidden = true;
    var weeklyOpts = [{ value: '', label: 'Select weekly off policy' }].concat((d.lookups.weekly_off_policies || []).map(function (p) {
      return { value: String(p.id), label: p.name };
    }));
    var weeklySelect = select([{value:'inherit',label:'Inherit applicable policy'}].concat(weeklyOpts.slice(1)), ed.inherit_weekly_off ? 'inherit' : (ed.weekly_off_rule_id || 'inherit'));
    weeklySelect.dataset.easField = 'weekly_off_rule_id';
    add(scheduleFields, field('Weekly off policy', weeklySelect, true), inheritWeekly);
    var cal = d.calendar || {};
    add(scheduleFields, field('Holiday calendar', el('div', 'av2-muted', (cal.status || 'working_day') + ' · ' + (cal.source || 'resolved by company/branch/department')), true));
    schedule.appendChild(scheduleFields);
    form.appendChild(schedule);

    var policy = el('details', 'av2-section');
    policy.open = false;
    add(policy, add(el('summary', ''), el('span', 'av2-number', '3'), el('span', '', 'Attendance Policy'), sectionChevron()));
    var policyFields = el('div', 'av2-fields');
    var inheritPolicy = check('Inherit applicable attendance policy', !!ed.inherit_policy);
    inheritPolicy._input.dataset.easField = 'inherit_policy';
    // Inheritance is represented in the assignment selector.
    inheritPolicy.hidden = true;
    var policyOpts = [{ value: '', label: 'Select attendance policy' }].concat((d.lookups.policies || []).map(function (p) {
      return { value: String(p.id), label: p.name };
    }));
    var policySelect = select([{value:'inherit',label:'Inherit applicable policy'}].concat(policyOpts.slice(1)), ed.inherit_policy ? 'inherit' : (ed.policy_rule_id || 'inherit'));
    policySelect.dataset.easField = 'policy_rule_id';
    add(policyFields, field('Attendance policy', policySelect, true), inheritPolicy);
    var preview = el('div','av2-preview');
    function formatMinutes(v){if(v===null||v===undefined||v==='')return '—';var n=Number(v);return (n>=60?Math.floor(n/60)+'h ':'')+(n%60||n===0?n%60+'m':'');}
    function refreshPreview(){var ap=d.attendance_policy||{}, row=(d.lookups.policies||[]).find(function(x){return String(x.id)===policySelect.value;});var cfg=row?row.config||{}:ap.config||{};preview.textContent=(policySelect.value==='inherit'&&!ed.inherit_policy?'Current policy (inherited result after save may differ): ':'')+'Present '+formatMinutes(cfg.minimum_full_day_minutes)+' · Half day '+formatMinutes(cfg.minimum_half_day_minutes)+' · Late grace '+formatMinutes(cfg.grace_minutes)+' · Early grace '+formatMinutes(cfg.early_exit_grace_minutes);}
    add(policyFields,field('Policy preview',preview,true));refreshPreview();
    policy.appendChild(policyFields);
    form.appendChild(policy);

    var reqs = el('details', 'av2-section');
    reqs.open = false;
    add(reqs, add(el('summary', ''), el('span', 'av2-number', '4'), el('span', '', 'Attendance Requirements'), sectionChevron()));
    var reqFields = el('div', 'av2-fields');
    function addCheck(key, label, val) {
      var c = check(label, val);
      c._input.dataset.easField = key;
      c.classList.add('av2-eas-setting'); add(reqFields, c);
    }
    addCheck('evidence_enabled', 'Enforce configured evidence', ed.evidence_enabled);
    addCheck('location_required', 'Require GPS location capture', ed.location_required);
    var accuracy = input('number', ed.maximum_accuracy_meters || 150);
    accuracy.min = '20'; accuracy.max = '1000'; accuracy.dataset.easField = 'maximum_accuracy_meters';
    add(reqFields, field('Maximum GPS accuracy (meters)', accuracy));
    addCheck('check_in_photo_required', 'Require check-in photograph', ed.check_in_photo_required);
    addCheck('check_out_photo_required', 'Require checkout photograph', ed.check_out_photo_required);
    addCheck('requires_manager_review', 'Manager review required', ed.requires_manager_review);
    addCheck('multiple_sessions', 'Allow multiple attendance sessions', ed.multiple_sessions);
    addCheck('allow_remote_without_request', 'Allow Hybrid remote attendance without approved WFH', ed.allow_remote_without_request);
    reqs.appendChild(reqFields);
    form.appendChild(reqs);

    var dates = el('details', 'av2-section');
    dates.open = false;
    add(dates, add(el('summary', ''), el('span', 'av2-number', '5'), el('span', '', 'Effective Dates & Notes'), sectionChevron()));
    var dateFields = el('div', 'av2-fields');
    var from = input('date', live.today); from.min = live.today;
    from.dataset.easField = 'effective_from';
    var to = input('date', ''); to.min = live.today;
    to.dataset.easField = 'effective_to';
    var notes = el('textarea');
    notes.dataset.easField = 'notes';
    notes.value = '';
    add(dateFields, field('Effective from', from), field('Effective to', to), field('Change reason / notes', notes, true));
    dates.appendChild(dateFields);
    form.appendChild(dates);

    form._refresh = function(){
      Array.from(modeCards.children).forEach(function(b){var active=b.dataset.mode===modeSelect.value;b.classList.toggle('is-active',active);b.setAttribute('aria-pressed',String(active));});
      [[shiftSelect,inheritShift],[weeklySelect,inheritWeekly],[policySelect,inheritPolicy]].forEach(function(x){x[1]._input.checked=x[0].value==='inherit';});
      refreshPreview();
      var remote=form.querySelector('[data-eas-field="allow_remote_without_request"]'); if(remote) remote.parentNode.hidden=modeSelect.value!=='hybrid';
    };
    function onEdit(){form._refresh();pending=collectForm(form); state.dirty=JSON.stringify(pending)!==JSON.stringify(baseline);var save=$('[data-eas-save]');if(save)save.disabled=!canManage()||busy||!state.dirty;var footer=$('[data-eas-editor] .av2-footer span');if(footer)footer.textContent=state.dirty?'Unsaved changes':'Saved configuration';}
    form._refresh(); form.addEventListener('change',onEdit); form.addEventListener('input',onEdit);
    if(!canManage()) Array.from(form.querySelectorAll('input,select,textarea,button')).forEach(function(n){n.disabled=true;});
    return form;
  }

  function collectForm(form) {
    form = form || $('[data-eas-form]');
    var out = { user_id: state.selectedId };
    if (!form) return out;
    Array.from(form.querySelectorAll('[data-eas-field]')).forEach(function (n) {
      var key = n.dataset.easField;
      if (n.type === 'checkbox') out[key] = n.checked ? 1 : 0;
      else out[key] = n.value;
    });
    return out;
  }

  async function saveConfiguration() {
    if (!canManage() || busy || !state.dirty || state.tab!=='configuration' || !baseline) return;
    var current=collectForm(), payload={user_id:state.selectedId};
    Object.keys(current).forEach(function(k){if(current[k]!==baseline[k])payload[k]=current[k];});
    ['shift','policy','weekly_off'].forEach(function(k){var id={shift:'shift_id',policy:'policy_rule_id',weekly_off:'weekly_off_rule_id'}[k];if(Object.prototype.hasOwnProperty.call(payload,id)){payload['inherit_'+k]=current['inherit_'+k]; if(current[id]==='inherit')delete payload[id];}});
    if(payload.preset_id && !await root.av2Confirm('Apply this preset? Its mode and evidence settings will replace the current settings.'))return;
    payload.effective_from=current.effective_from; if(current.effective_to)payload.effective_to=current.effective_to;
    if(Object.keys(payload).every(function(k){return ['user_id','effective_from','effective_to','notes'].indexOf(k)>=0;})){message('Select a configuration to change.',true);return;}
    if(current.effective_from<live.today || (current.effective_to && current.effective_to<current.effective_from)){message('Choose valid effective dates.',true);return;}
    busy = true;
    message('Saving employee attendance configuration…');
    req(endpoint('employeeSetupSave'), { method: 'POST', body: payload }).then(function () {
      busy = false;
      state.dirty = false; pending=baseline=null;
      message('Employee attendance configuration saved.');
      return Promise.all([loadRegister(false), selectEmployee(state.selectedId)]);
    }).catch(function (err) {
      busy = false;
      message(err.message || 'Save failed.', true);
    });
  }

  function sourceLabel(raw) {
    var key = String(raw || '').toLowerCase().replace(/\s+/g, '_');
    return ({
      default_office: 'Company default',
      employee_profile: 'Employee assignment',
      employee_assignment: 'Employee assignment',
      attendance_profile: 'Attendance profile',
      company_default: 'Company default',
      company: 'Company',
      branch: 'Branch',
      department: 'Department',
      designation: 'Designation',
      employee: 'Employee',
      default: 'System default',
      assigned_shift: 'Assigned shift',
      not_assigned: 'Not assigned'
    })[key] || (String(raw || 'Resolved').indexOf('_') >= 0 ? String(raw).replace(/_/g, ' ') : String(raw || 'Resolved'));
  }
  function calendarLabel(status) {
    var key = String(status || 'working_day').toLowerCase();
    return ({ working_day: 'Working day', holiday: 'Holiday', weekly_off: 'Weekly off', special_working_day: 'Special working day' })[key] || String(status || '').replace(/_/g, ' ');
  }
  function loadEffective() {
    var host = $('.av2-eas-effective');
    if (!host || !state.selectedId) return;
    var toolbar = el('div', 'av2-eas-effective-toolbar');
    var dateInput = input('date', state.effectiveDate || live.today);
    dateInput.setAttribute('aria-label', 'Attendance date');
    dateInput.addEventListener('change', function () {
      state.effectiveDate = dateInput.value;
      fetchEffective(dateInput.value);
    });
    add(toolbar,
      add(el('div', 'av2-eas-effective-intro'),
        el('strong', '', 'Resolved for date'),
        el('p', '', 'Read-only view of the attendance rules that apply on the selected day.')
      ),
      field('Attendance date', dateInput)
    );
    var body = el('div', 'av2-eas-effective-body');
    add(body, el('p', 'av2-muted', 'Loading effective setup…'));
    host.replaceChildren(toolbar, body);
    fetchEffective(dateInput.value);
  }
  function fetchEffective(date) {
    var body = $('.av2-eas-effective-body');
    if (!body) return;
    var ticket = ++effectiveRequest;
    var url = (endpoint('effectiveAttendanceSetup') || endpoint('employeeSetupGet')) + '?' + qs({ user_id: state.selectedId, date: date });
    req(url).then(function (data) {
      if (ticket !== effectiveRequest) return;
      var profile = data.special_profile || {};
      var shift = data.shift || {};
      var weekly = data.weekly_off_policy || {};
      var policy = data.attendance_policy || {};
      var calendar = data.calendar || {};
      var cfg = policy.config || {};
      var rows = [
        { label: 'Attendance Mode', value: modeMeta(data.attendance_mode || 'office').label, source: sourceLabel(data.mode_source), icon: modeMeta(data.attendance_mode || 'office').icon, tone: modeMeta(data.attendance_mode || 'office').tone },
        { label: 'Shift', value: shift.name || 'Not assigned', source: sourceLabel(shift.source || shift.source_name || shift.source_scope), detail: [shift.start_time, shift.end_time].filter(Boolean).map(function (t) { return String(t).slice(0, 5); }).join(' – '), icon: 'clock', tone: 'blue' },
        { label: 'Weekly Off', value: weekly.name || 'Inherited default', source: sourceLabel(weekly.scope_name || weekly.scope), icon: 'calendar-days', tone: 'purple' },
        { label: 'Attendance Policy', value: policy.name || 'Inherited default', source: sourceLabel(policy.scope_name || policy.scope), detail: 'Present ' + (cfg.minimum_full_day_minutes || '—') + 'm · Half ' + (cfg.minimum_half_day_minutes || '—') + 'm · Late grace ' + (cfg.grace_minutes || 0) + 'm', icon: 'fingerprint', tone: 'green' },
        { label: 'Calendar', value: calendarLabel(calendar.status), source: sourceLabel(calendar.source), icon: 'calendar-check', tone: 'orange' },
        { label: 'GPS evidence', value: profile.location_required ? 'Required' : 'Optional', source: 'Attendance profile', icon: 'map-pin', tone: 'green' },
        { label: 'Multiple sessions', value: profile.multiple_sessions ? 'Enabled' : 'Disabled', source: 'Attendance profile', icon: 'layers', tone: 'blue' }
      ];
      var wrap = el('div', 'av2-eas-effective-stack');
      var head = el('div', 'av2-eas-table-head');
      add(head, el('span', '', 'Configuration'), el('span', '', 'Effective value'), el('span', '', 'Source'));
      var table = el('div', 'av2-eas-table');
      table.appendChild(head);
      rows.forEach(function (r) {
        var row = el('div', 'av2-eas-table-row');
        add(row,
          add(el('div', 'av2-eas-eff-label'), add(el('span', 'av2-mini-icon av2-tone-' + (r.tone || 'purple')), icon(r.icon || 'circle')), el('strong', '', r.label)),
          add(el('div', 'av2-eas-eff-value'), el('span', '', r.value || '—'), r.detail ? el('small', '', r.detail) : null),
          el('span', 'av2-chip', r.source || 'Resolved')
        );
        table.appendChild(row);
      });
      wrap.appendChild(table);
      var warnings = data.warnings || [];
      if (warnings.length) {
        var note = el('div', 'av2-eas-callout');
        add(note, add(el('span', 'av2-mini-icon av2-tone-orange'), icon('info')), add(el('div', 'av2-grow'), el('strong', '', 'Compatibility notes'), el('p', '', warnings.join(' '))));
        wrap.appendChild(note);
      }
      if (data.needs_configuration) {
        var alert = el('div', 'av2-eas-callout is-warning');
        add(alert, add(el('span', 'av2-mini-icon av2-tone-orange'), icon('triangle-alert')), add(el('div', 'av2-grow'), el('strong', '', 'Needs configuration'), el('p', '', 'A required shift or policy could not be fully resolved for this date.')));
        wrap.appendChild(alert);
      }
      body.replaceChildren(wrap);
      icons();
    }).catch(function (err) {
      if (ticket === effectiveRequest) {
        body.replaceChildren(add(el('div', 'av2-eas-callout is-warning'), add(el('span', 'av2-mini-icon av2-tone-orange'), icon('triangle-alert')), el('p', '', err.message || 'Unable to load effective setup.')));
        icons();
      }
    });
  }

  function loadHistory() {
    var host = $('.av2-eas-history');
    if (!host || !state.selectedId) return;
    host.replaceChildren(el('p', 'av2-muted', 'Loading configuration history…'));
    req(endpoint('employeeSetupHistory') + '?' + qs({ user_id: state.selectedId })).then(function (data) {
      var rows = data.history || [];
      host.replaceChildren();
      if (!rows.length) {
        add(host, add(el('div', 'av2-empty av2-eas-empty'), icon('history'), el('strong', '', 'No history yet'), el('p', '', 'Saved attendance configuration changes for this employee will appear here.')));
        icons();
        return;
      }
      add(host, el('p', 'av2-muted', 'Chronological attendance configuration changes. Current, historical and future rows are labelled.'));
      rows.forEach(function (r) {
        var title = r.attendance_mode ? modeMeta(r.attendance_mode).label : (r.name || r.kind || 'Configuration change');
        var kind = String(r.kind || 'change').replace(/_/g, ' ');
        add(host, add(el('div', 'av2-assignment-row av2-eas-history-row'),
          add(el('div', 'av2-grow'),
            el('strong', '', title),
            el('p', '', kind + ' · ' + (r.effective_from || '') + ' → ' + (r.effective_to || 'Open-ended')),
            r.notes ? el('small', '', r.notes) : null
          ),
          el('span', 'av2-chip' + (r.timing === 'current' ? ' is-active' : ''), r.timing || r.status || '')
        ));
      });
      icons();
    }).catch(function (err) {
      host.replaceChildren(add(el('div', 'av2-eas-callout is-warning'), add(el('span', 'av2-mini-icon av2-tone-orange'), icon('triangle-alert')), el('p', '', err.message || 'Unable to load history.')));
      icons();
    });
  }

  async function selectEmployee(id) {
    if (busy || (state.dirty && !await root.av2Confirm('Discard unsaved changes?'))) return Promise.resolve();
    var ticket=++employeeRequest; effectiveRequest++; pending=baseline=null; state.draft=null;
    state.selectedId = id;
    state.tab = 'configuration';
    state.dirty = false;
    root.classList.add('is-editor');
    renderList(); renderEditor();
    return req(endpoint('employeeSetupGet') + '?' + qs({ user_id: id, date: live.today })).then(function (data) {
      if(ticket!==employeeRequest)return;
      state.draft = data;
      renderEditor();
    }).catch(function (err) {
      if(ticket!==employeeRequest)return;
      message(err.message || 'Unable to load employee.', true);
      state.draft = null;
      renderEditor();
    });
  }

  function loadRegister(resetSelection) {
    if (resetSelection) { state.selectedIds = {}; state.selectedInfo = {}; }
    var ticket=++registerRequest;
    var params = {
      page: state.page,
      per_page: state.perPage,
      q: state.q,
      status: state.status,
      attendance_mode: state.mode,
      config_status: state.config,
      branch_id: state.branch,
      department_id: state.department,
      date: live.today
    };
    return req(endpoint('employeeSetupRegister') + '?' + qs(params)).then(function (data) {
      if(ticket!==registerRequest)return;
      state.employees = data.employees || [];
      state.summary = data.summary || {};
      state.total = data.total || 0;
      state.totalPages = data.total_pages || 1;
      state.page = data.page || 1;
      renderSummary();
      renderList();
      return ensureDefaultEmployee();
    }).catch(function (err) {
      if(ticket!==registerRequest)return;
      message(err.message || 'Unable to load employees.', true);
    });
  }

  /** Keep the right panel useful: auto-open the first visible employee when none is selected. */
  function ensureDefaultEmployee() {
    if (state.dirty) return Promise.resolve();
    var stillVisible = state.selectedId && state.draft && state.employees.some(function (emp) {
      return String(emp.id) === String(state.selectedId);
    });
    if (stillVisible) {
      root.classList.add('is-editor');
      renderList();
      return Promise.resolve();
    }
    if (!state.employees.length) {
      state.selectedId = null;
      state.draft = null;
      root.classList.remove('is-editor');
      renderEditor();
      return Promise.resolve();
    }
    // Desktop and first paint: always keep an employee open so the right panel is not blank.
    return selectEmployee(state.employees[0].id);
  }

  /* ==========================================================================
     Sub-pages: Bulk Assign and Manage Presets.
     Same two-panel language as Request Center "Create Request": a list on the
     left, a numbered-section form on the right, actions in the form header.
     ========================================================================== */
  var sub = {
    kind: '', dirty: false, applied: false, result: null, resultMap: {}, retryIds: null,
    lookups: null, lookupsError: '', lookupTicket: 0, bulk: null,
    bulkQ: '',
    presets: [], presetsLoaded: false, presetsError: '', presetQ: '', presetStatus: 'all',
    presetId: 0, pf: null, presetsChanged: false
  };
  var FIELD_LABELS = {
    attendance_mode: 'Mode', preset_id: 'Preset', shift_id: 'Shift', weekly_off_rule_id: 'Weekly off', policy_rule_id: 'Policy',
    multiple_sessions: 'Multiple sessions', evidence_enabled: 'Evidence', location_required: 'GPS', check_in_photo_required: 'Check-in photo',
    check_out_photo_required: 'Checkout photo', requires_manager_review: 'Manager review', allow_remote_without_request: 'Hybrid remote',
    maximum_accuracy_meters: 'GPS accuracy', inherit_shift: 'Shift', inherit_policy: 'Policy', inherit_weekly_off: 'Weekly off'
  };
  var REQUIREMENT_FIELDS = [
    ['evidence_enabled', 'Evidence enforcement'],
    ['location_required', 'GPS required'],
    ['check_in_photo_required', 'Check-in photo'],
    ['check_out_photo_required', 'Checkout photo'],
    ['requires_manager_review', 'Manager review'],
    ['multiple_sessions', 'Multiple sessions'],
    ['allow_remote_without_request', 'Hybrid remote without approved WFH']
  ];

  function subNode() { return $('[data-eas-sub]'); }
  function sp(sel) { return subNode().querySelector(sel); }
  function subNote(text, tone) {
    var n = sp('[data-eas-sub-note]');
    if (!n) return;
    n.hidden = !text;
    n.textContent = text || '';
    n.className = 'av2-eas-sub-note' + (tone ? ' is-' + tone : '');
  }
  function setHeads(cfg) {
    sp('[data-eas-sub-icon]').replaceChildren(icon(cfg.icon));
    sp('[data-eas-sub-title]').textContent = cfg.title;
    sp('[data-eas-sub-desc]').textContent = cfg.desc;
    sp('[data-eas-left-title]').textContent = cfg.leftTitle;
    sp('[data-eas-left-desc]').textContent = cfg.leftDesc || '';
  }
  function setRightHead(iconName, tone, title, desc) {
    var ic = sp('[data-eas-right-icon]');
    ic.className = 'av2-mini-icon av2-tone-' + tone;
    ic.replaceChildren(icon(iconName));
    sp('[data-eas-right-title]').textContent = title;
    sp('[data-eas-right-desc]').textContent = desc || '';
  }
  function setFoot(text) { var f = sp('[data-eas-right-foot]'); if (f) f.textContent = text || ''; }
  function mkBtn(label, cls, iconName, onClick) {
    var b = el('button', 'av2-btn' + (cls ? ' ' + cls : ''));
    b.type = 'button';
    if (iconName) b.appendChild(icon(iconName));
    b.appendChild(document.createTextNode(label));
    if (onClick) b.addEventListener('click', onClick);
    return b;
  }
  function section(num, title, desc) {
    var s = el('section', 'av2-eas-sec');
    var head = el('div', 'av2-eas-sec-head');
    add(head, el('span', 'av2-number', num), add(el('div', 'av2-grow'), el('h3', '', title), desc ? el('p', '', desc) : null));
    var body = el('div', 'av2-fields');
    add(s, head, body);
    return { root: s, body: body };
  }
  function segmented(options, onPick) {
    var wrap = el('div', 'av2-eas-segs');
    var buttons = options.map(function (o) {
      var b = el('button', 'av2-btn av2-eas-seg');
      b.type = 'button';
      b.dataset.value = o.value;
      if (o.icon) b.appendChild(icon(o.icon));
      b.appendChild(el('span', '', o.label));
      b.addEventListener('click', function () { if (!b.disabled) onPick(o.value); });
      wrap.appendChild(b);
      return b;
    });
    wrap.setValue = function (v) {
      buttons.forEach(function (b) { var on = b.dataset.value === v; b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', String(on)); });
    };
    wrap.setDisabled = function (d) { buttons.forEach(function (b) { b.disabled = d; }); };
    return wrap;
  }
  function statusChip(status) {
    var map = { updated: ['Updated', 'is-active'], will_update: ['Will update', 'is-default'], unchanged: ['No change', ''], skipped: ['Skipped', ''], failed: ['Failed', 'is-bad'] };
    var m = map[status] || [String(status || ''), ''];
    return el('span', 'av2-chip' + (m[1] ? ' ' + m[1] : ''), m[0]);
  }

  function openSub(kind) {
    if (busy || !canManage()) return;
    if (kind === 'bulk' && !Object.keys(state.selectedIds).length) return;
    sub.kind = kind; sub.dirty = false; sub.applied = false; sub.result = null; sub.resultMap = {}; sub.retryIds = null;
    sub.bulkQ = ''; sub.presetsChanged = false;
    node.classList.add('is-sub');
    subNode().hidden = false;
    subNote('');
    if (kind === 'bulk') buildBulk(); else buildPresets();
    icons();
    try { subNode().scrollIntoView({ block: 'nearest' }); } catch (e) { /* ignore */ }
  }

  async function closeSub(force) {
    if (busy || !sub.kind) return !sub.kind;
    if (!force && sub.dirty && !sub.applied && !await root.av2Confirm('Discard unsaved changes?')) return false;
    var wasApplied = sub.applied, presetsChanged = sub.presetsChanged;
    sub.kind = ''; sub.dirty = false; sub.bulk = null; sub.pf = null;
    subNode().hidden = true;
    node.classList.remove('is-sub');
    subNote('');
    if (wasApplied) { state.selectedIds = {}; state.selectedInfo = {}; message('Bulk assignment finished.'); }
    renderList();
    if (presetsChanged && state.selectedId && !state.dirty) selectEmployee(state.selectedId);
    icons();
    return true;
  }

  function resetSubSkeleton() {
    sp('[data-eas-left-actions]').replaceChildren();
    sp('[data-eas-left-filters]').replaceChildren();
    sp('[data-eas-left-list]').replaceChildren();
    sp('[data-eas-left-foot]').replaceChildren();
    sp('[data-eas-right-actions]').replaceChildren();
    sp('[data-eas-right-body]').replaceChildren();
    setFoot('');
  }

  /* ------------------------------ Bulk Assign ------------------------------ */
  function selectedIdList() { return Object.keys(state.selectedIds); }

  function buildBulk() {
    resetSubSkeleton();
    setHeads({
      icon: 'users', title: 'Bulk Assign',
      desc: 'Change attendance setup for many employees in one go. Anything left on Keep existing is not touched.',
      leftTitle: 'Selected employees', leftDesc: ''
    });
    setRightHead('sliders-horizontal', 'purple', 'Assignment settings', 'Choose what to change for the selected employees.');

    var search = el('input');
    search.type = 'search'; search.placeholder = 'Search selected employees…'; search.setAttribute('aria-label', 'Search selected employees');
    search.addEventListener('input', function () { sub.bulkQ = search.value.trim().toLowerCase(); renderBulkLeft(); });
    sp('[data-eas-left-filters]').appendChild(search);
    sp('[data-eas-left-filters]').classList.add('is-single');

    var clear = mkBtn('Clear all', '', 'x', async function () {
      if (busy) return;
      if (!sub.applied && !await root.av2Confirm('Clear the selection and go back to the employee list?')) return;
      state.selectedIds = {}; state.selectedInfo = {};
      closeSub(true);
    });
    clear.dataset.easClear = '1';
    sp('[data-eas-left-actions]').appendChild(clear);

    buildBulkForm();
    renderBulkLeft();
    renderBulkActions();
    loadBulkLookups();
  }

  function renderBulkLeft() {
    var list = sp('[data-eas-left-list]');
    var ids = selectedIdList();
    sp('[data-eas-left-desc]').textContent = ids.length + ' employee' + (ids.length === 1 ? '' : 's') + ' will be changed';
    var foot = sp('[data-eas-left-foot]');
    foot.replaceChildren(el('span', '', 'Selection includes every page you ticked.'));
    list.replaceChildren();
    var q = sub.bulkQ;
    var shown = ids.filter(function (id) {
      if (!q) return true;
      var info = state.selectedInfo[id] || {};
      return [info.name, info.code, info.meta].join(' ').toLowerCase().indexOf(q) >= 0;
    });
    if (!ids.length) {
      add(list, add(el('div', 'av2-empty'), icon('users'), el('strong', '', 'No employees selected'), el('p', '', 'Go back and tick the employees you want to change.')));
      icons();
      return;
    }
    if (!shown.length) {
      add(list, add(el('div', 'av2-empty'), icon('search'), el('p', '', 'No selected employee matches this search.')));
      icons();
      return;
    }
    shown.forEach(function (id) {
      var info = state.selectedInfo[id] || {};
      var res = sub.resultMap[id];
      var row = el('div', 'av2-record av2-eas-sel');
      var meta = modeMeta(info.mode);
      var copy = add(el('span', 'av2-record-copy'),
        el('strong', '', info.name || ('Employee ' + id)),
        el('small', '', [info.code, info.meta].filter(Boolean).join(' · ') || meta.label)
      );
      if (res && res.reason) copy.appendChild(el('small', 'av2-error', res.reason === 'unauthorized' ? 'Not part of this organization' : res.reason));
      var right = el('span', 'av2-eas-sel-end');
      if (res) right.appendChild(statusChip(res.status));
      else right.appendChild(el('span', 'av2-chip av2-tone-' + meta.tone, meta.label));
      var rm = el('button', 'av2-eas-sel-remove');
      rm.type = 'button'; rm.title = 'Remove from selection'; rm.setAttribute('aria-label', 'Remove ' + (info.name || 'employee') + ' from selection');
      rm.appendChild(icon('x'));
      rm.disabled = busy || sub.applied;
      rm.addEventListener('click', function () {
        delete state.selectedIds[id]; delete state.selectedInfo[id];
        sub.dirty = true;
        renderBulkLeft(); renderBulkActions();
      });
      add(row, el('span', 'av2-mini-icon av2-eas-avatar', initials(info.name)), copy, add(right, rm));
      list.appendChild(row);
    });
    icons();
  }

  function triState(key, label, wide) {
    var s = select([{ value: 'keep_existing', label: 'Keep existing' }, { value: '1', label: 'Enabled' }, { value: '0', label: 'Disabled' }], 'keep_existing');
    s.dataset.bulkField = key;
    var f = field(label, s, wide);
    f._input = s;
    return f;
  }

  function buildBulkForm() {
    var body = sp('[data-eas-right-body]');
    var form = el('div', 'av2-form av2-eas-subform');
    form.dataset.easBulkForm = '1';
    var refs = { form: form, fields: {}, results: el('div', 'av2-eas-result-host'), modeSegs: null, reqNote: null };
    sub.bulk = refs;
    function reg(key, n) { n.dataset.bulkField = key; refs.fields[key] = n; return n; }

    // 1 — setup
    var s1 = section('1', 'Attendance setup', 'Mode, preset and the schedule rules to assign.');
    var modeSelect = reg('attendance_mode', select([
      { value: 'keep_existing', label: 'Keep existing' }, { value: 'office', label: 'Office' }, { value: 'field', label: 'Field' },
      { value: 'remote', label: 'Work From Home' }, { value: 'hybrid', label: 'Hybrid' }
    ], 'keep_existing'));
    modeSelect.hidden = true;
    refs.modeSegs = segmented([
      { value: 'keep_existing', label: 'Keep existing', icon: 'minus' },
      { value: 'office', label: 'Office', icon: 'building-2' },
      { value: 'field', label: 'Field', icon: 'map-pin' },
      { value: 'remote', label: 'Work From Home', icon: 'house' },
      { value: 'hybrid', label: 'Hybrid', icon: 'laptop' }
    ], function (v) { modeSelect.value = v; modeSelect.dispatchEvent(new Event('change', { bubbles: true })); });
    add(s1.body, field('Attendance mode', add(el('div', ''), modeSelect, refs.modeSegs), true));
    var presetSel = reg('preset_id', select([{ value: 'keep_existing', label: 'Keep existing' }], 'keep_existing'));
    var shiftSel = reg('shift_id', select([{ value: 'keep_existing', label: 'Keep existing' }], 'keep_existing'));
    var weeklySel = reg('weekly_off_rule_id', select([{ value: 'keep_existing', label: 'Keep existing' }], 'keep_existing'));
    var policySel = reg('policy_rule_id', select([{ value: 'keep_existing', label: 'Keep existing' }], 'keep_existing'));
    [presetSel, shiftSel, weeklySel, policySel].forEach(function (n) { n.disabled = true; });
    add(s1.body, field('Apply preset', presetSel, true));
    refs.presetHelp = el('p', 'av2-eas-help is-wide', 'A preset sets the mode and all attendance requirements below. Pick Keep existing to set them yourself.');
    s1.body.appendChild(refs.presetHelp);
    add(s1.body, field('Shift', shiftSel), field('Weekly off policy', weeklySel), field('Attendance policy', policySel, true));
    refs.sec1 = s1;

    // 2 — requirements
    var s2 = section('2', 'Attendance requirements', 'Turn requirements on or off for everyone selected.');
    REQUIREMENT_FIELDS.forEach(function (r) {
      var f = triState(r[0], r[1]);
      refs.fields[r[0]] = f._input;
      s2.body.appendChild(f);
    });
    var acc = input('number', '');
    acc.min = '20'; acc.max = '1000'; acc.placeholder = 'Keep existing';
    reg('maximum_accuracy_meters', acc);
    add(s2.body, field('GPS accuracy limit (meters)', acc));
    refs.reqNote = el('p', 'av2-eas-help is-wide', 'These settings come from the selected preset.');
    refs.reqNote.hidden = true;
    s2.body.appendChild(refs.reqNote);
    refs.sec2 = s2;

    // 3 — dates
    var s3 = section('3', 'Effective dates & reason', 'When the change starts and why it is being made.');
    var from = input('date', live.today); from.min = live.today; reg('effective_from', from);
    var to = input('date', ''); to.min = live.today; reg('effective_to', to);
    var notes = el('textarea'); notes.placeholder = 'Optional — shown in each employee\'s history'; reg('notes', notes);
    add(s3.body, field('Effective from', from), field('Effective to (optional)', to), field('Change reason', notes, true));

    add(form, s1.root, s2.root, s3.root);
    body.replaceChildren(refs.results, form);

    function onEdit(e) {
      if (sub.applied) return;
      sub.dirty = true;
      if (sub.result && sub.result.preview) { sub.result = null; sub.resultMap = {}; renderBulkResult(); renderBulkLeft(); }
      subNote('');
      refreshBulk();
    }
    form.addEventListener('change', onEdit);
    form.addEventListener('input', onEdit);
    refreshBulk();
  }

  function refreshBulk() {
    var r = sub.bulk;
    if (!r) return;
    var hasPreset = r.fields.preset_id.value !== 'keep_existing';
    r.modeSegs.setValue(r.fields.attendance_mode.value);
    r.modeSegs.setDisabled(hasPreset || sub.applied);
    REQUIREMENT_FIELDS.forEach(function (x) { r.fields[x[0]].disabled = hasPreset || sub.applied; });
    r.fields.maximum_accuracy_meters.disabled = hasPreset || sub.applied;
    r.reqNote.hidden = !hasPreset;
    r.presetHelp.hidden = hasPreset;
    if (hasPreset) {
      r.fields.attendance_mode.value = 'keep_existing';
      r.modeSegs.setValue('keep_existing');
    }
    ['preset_id', 'shift_id', 'weekly_off_rule_id', 'policy_rule_id', 'effective_from', 'effective_to', 'notes'].forEach(function (k) {
      if (sub.applied) r.fields[k].disabled = true;
    });
  }

  function loadBulkLookups() {
    var r = sub.bulk;
    var first = selectedIdList()[0];
    if (!r || !first) return;
    var ticket = ++sub.lookupTicket;
    sub.lookupsError = '';
    req(endpoint('employeeSetupGet') + '?' + qs({ user_id: first, date: live.today })).then(function (d) {
      if (ticket !== sub.lookupTicket || sub.kind !== 'bulk' || !sub.bulk) return;
      var l = d.lookups || {};
      function fill(key, rows, labelKey, withInherit) {
        var n = sub.bulk.fields[key];
        n.replaceChildren();
        var o = el('option', '', 'Keep existing'); o.value = 'keep_existing'; n.appendChild(o);
        if (withInherit) { o = el('option', '', 'Reset to inherited'); o.value = 'inherit'; n.appendChild(o); }
        (rows || []).filter(function (v) { return !v.status || v.status === 'active'; }).forEach(function (v) {
          var label = v[labelKey] || v.name || ('#' + v.id);
          if (key === 'shift_id' && v.start_time) label += ' · ' + String(v.start_time).slice(0, 5) + '–' + String(v.end_time || '').slice(0, 5);
          if (key === 'preset_id') label += ' · ' + modeMeta(v.attendance_mode).label;
          o = el('option', '', label); o.value = String(v.id); n.appendChild(o);
        });
        n.value = 'keep_existing';
        n.disabled = false;
      }
      fill('shift_id', l.shifts, 'shift_name', true);
      fill('weekly_off_rule_id', l.weekly_off_policies, 'name', true);
      fill('policy_rule_id', l.policies, 'name', true);
      fill('preset_id', l.presets, 'preset_name', false);
      refreshBulk();
    }).catch(function (err) {
      if (ticket !== sub.lookupTicket || sub.kind !== 'bulk') return;
      sub.lookupsError = err.message || 'Unable to load options.';
      subNote('Could not load shifts, policies and presets (' + sub.lookupsError + '). You can still change mode, requirements and dates, or go back and try again.', 'error');
    });
  }

  function renderBulkActions() {
    var host = sp('[data-eas-right-actions]');
    host.replaceChildren();
    var ids = selectedIdList();
    if (sub.applied) {
      var failedIds = sub.retryIds || [];
      if (failedIds.length) host.appendChild(mkBtn('Retry failed (' + failedIds.length + ')', '', 'rotate-cw', function () { runBulk(false); }));
      host.appendChild(mkBtn('Done', 'is-primary', 'check', function () { closeSub(true); }));
      setFoot(failedIds.length ? 'Some employees failed. Fix the cause and retry only those.' : 'Assignment finished.');
      icons();
      return;
    }
    var reset = mkBtn('Reset', '', 'rotate-ccw', function () {
      if (busy) return;
      buildBulkForm(); sub.dirty = false; sub.result = null; sub.resultMap = {}; renderBulkLeft(); subNote('');
      loadBulkLookups();
    });
    var preview = mkBtn('Preview', '', 'eye', function () { runBulk(true); });
    var apply = mkBtn('Apply to ' + ids.length, 'is-primary', 'check', function () { runBulk(false); });
    apply.dataset.easApply = '1';
    preview.disabled = apply.disabled = !ids.length || busy;
    add(host, reset, preview, apply);
    setFoot(ids.length ? 'Nothing is saved until you press Apply.' : 'No employees selected.');
    icons();
  }

  function bulkPayloadFields() {
    var r = sub.bulk, out = {};
    var hasPreset = r.fields.preset_id.value !== 'keep_existing';
    Object.keys(r.fields).forEach(function (k) {
      if (hasPreset && (k === 'attendance_mode' || k === 'maximum_accuracy_meters' || REQUIREMENT_FIELDS.some(function (x) { return x[0] === k; }))) return;
      out[k] = r.fields[k].value;
    });
    return out;
  }

  function validateBulk(ids, fields) {
    if (!ids.length) return 'Select at least one employee.';
    var meaningful = Object.keys(fields).some(function (k) {
      if (k === 'effective_from' || k === 'effective_to' || k === 'notes') return false;
      return fields[k] !== '' && fields[k] !== 'keep_existing';
    });
    if (!meaningful) return 'Choose at least one thing to change. Everything is still on Keep existing.';
    if (!fields.effective_from) return 'Choose the date the change starts.';
    if (fields.effective_from < live.today) return 'The start date cannot be in the past.';
    if (fields.effective_to && fields.effective_to < fields.effective_from) return 'The end date must be on or after the start date.';
    if (fields.maximum_accuracy_meters !== undefined && fields.maximum_accuracy_meters !== '') {
      var acc = Number(fields.maximum_accuracy_meters);
      if (!isFinite(acc) || acc < 20 || acc > 1000) return 'GPS accuracy limit must be between 20 and 1000 meters.';
    }
    return '';
  }

  function setBulkBusy(on) {
    var host = sp('[data-eas-right-actions]');
    Array.from(host.querySelectorAll('button')).forEach(function (b) { b.disabled = on; });
    var clear = sp('[data-eas-clear]'); if (clear) clear.disabled = on;
    Array.from(sp('[data-eas-left-list]').querySelectorAll('.av2-eas-sel-remove')).forEach(function (b) { b.disabled = on || sub.applied; });
  }

  async function runBulk(preview) {
    if (busy || !canManage() || !sub.bulk) return;
    var ids = (!preview && sub.retryIds && sub.retryIds.length) ? sub.retryIds.slice() : selectedIdList().map(Number);
    var fields = bulkPayloadFields();
    var problem = validateBulk(ids, fields);
    if (problem) { subNote(problem, 'error'); return; }
    if (!preview && !await root.av2Confirm('Apply these changes to ' + ids.length + ' employee' + (ids.length === 1 ? '' : 's') + '?')) return;
    busy = true; setBulkBusy(true);
    subNote(preview ? 'Checking the selected employees…' : 'Applying changes…');
    req(endpoint(preview ? 'employeeSetupBulkPreview' : 'employeeSetupBulkApply'), { method: 'POST', body: { user_ids: ids, fields: fields } }).then(function (data) {
      busy = false;
      sub.result = data;
      (data.rows || []).forEach(function (row) { sub.resultMap[row.user_id] = row; });
      if (!preview) {
        sub.applied = true; sub.dirty = false;
        sub.retryIds = (data.rows || []).filter(function (x) { return x.status === 'failed'; }).map(function (x) { return Number(x.user_id); });
        loadRegister(false);
        if (state.selectedId && !state.dirty) selectEmployee(state.selectedId);
      }
      var tone = (data.failed ? 'error' : 'success');
      subNote(preview
        ? 'Preview ready. Nothing has been saved yet.'
        : ((data.updated || 0) + ' updated, ' + (data.unchanged || 0) + ' unchanged, ' + (data.skipped || 0) + ' skipped, ' + (data.failed || 0) + ' failed.'), preview ? '' : tone);
      setBulkBusy(false);
      renderBulkResult();
      renderBulkLeft();
      refreshBulk();
      renderBulkActions();
      icons();
    }).catch(function (err) {
      busy = false; setBulkBusy(false);
      subNote(err.message || 'Bulk assignment failed.', 'error');
    });
  }

  function renderBulkResult() {
    var host = sub.bulk && sub.bulk.results;
    if (!host) return;
    host.replaceChildren();
    var d = sub.result;
    if (!d) return;
    var card = el('div', 'av2-eas-result' + (d.failed ? ' has-failed' : ''));
    var title = d.preview ? 'Preview — nothing saved yet' : 'Assignment result';
    var sum = el('div', 'av2-eas-result-sum');
    [['updated', d.preview ? 'Will update' : 'Updated'], ['unchanged', 'No change'], ['skipped', 'Skipped'], ['failed', 'Failed']].forEach(function (x) {
      add(sum, add(el('span', 'av2-eas-result-stat' + (x[0] === 'failed' && d[x[0]] ? ' is-bad' : '')), el('strong', '', String(d[x[0]] || 0)), el('small', '', x[1])));
    });
    add(card, el('h3', '', title), sum);
    if (d.preview) add(card, el('p', '', 'Preview lists what would change. Shift, policy and date rules are checked for each employee when you apply.'));
    var rows = (d.rows || []).filter(function (x) { return x.status !== 'unchanged' || d.preview; });
    if (rows.length) {
      var list = el('div', 'av2-eas-result-list');
      rows.forEach(function (x) {
        var info = state.selectedInfo[x.user_id] || {};
        var detail = x.reason ? (x.reason === 'unauthorized' ? 'Not part of this organization' : x.reason)
          : (x.fields || []).map(function (f) { return FIELD_LABELS[f] || f.replace(/_/g, ' '); }).filter(function (v, i, a) { return a.indexOf(v) === i; }).join(', ');
        add(list, add(el('div', 'av2-eas-result-row'),
          add(el('div', 'av2-grow'), el('strong', '', info.name || ('Employee ' + x.user_id)), detail ? el('small', x.status === 'failed' ? 'av2-error' : '', detail) : null),
          statusChip(x.status)));
      });
      card.appendChild(list);
    }
    host.appendChild(card);
    try { card.scrollIntoView({ block: 'nearest' }); } catch (e) { /* ignore */ }
  }

  /* ----------------------------- Manage Presets ---------------------------- */
  function buildPresets() {
    resetSubSkeleton();
    setHeads({
      icon: 'layers', title: 'Manage Presets',
      desc: 'Reusable attendance setups. Applying a preset copies its settings onto an employee; later edits never change employees who already have it.',
      leftTitle: 'Attendance presets', leftDesc: 'Loading…'
    });
    var newBtn = mkBtn('New preset', 'is-primary', 'plus', function () { selectPreset(0); });
    sp('[data-eas-left-actions]').appendChild(newBtn);
    var filters = sp('[data-eas-left-filters]');
    filters.classList.remove('is-single');
    var search = el('input');
    search.type = 'search'; search.placeholder = 'Search presets…'; search.setAttribute('aria-label', 'Search presets');
    search.addEventListener('input', function () { sub.presetQ = search.value.trim().toLowerCase(); renderPresetLeft(); });
    var st = select([{ value: 'all', label: 'All statuses' }, { value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }, { value: 'archived', label: 'Archived' }], sub.presetStatus);
    st.setAttribute('aria-label', 'Preset status');
    st.addEventListener('change', function () { sub.presetStatus = st.value; renderPresetLeft(); });
    add(filters, search, st);
    sub.presetQ = ''; sub.presetStatus = 'all'; sub.presetId = 0; sub.presets = []; sub.presetsLoaded = false; sub.presetsError = '';
    sp('[data-eas-right-body]').replaceChildren(el('p', 'av2-muted', 'Loading presets…'));
    loadPresets(null);
  }

  function loadPresets(selectId) {
    return req(endpoint('attendancePresetsList')).then(function (data) {
      if (sub.kind !== 'presets') return;
      sub.presets = data.presets || [];
      sub.presetsLoaded = true; sub.presetsError = '';
      var want = selectId;
      if (want === null || want === undefined) want = sub.presetId;
      var exists = sub.presets.some(function (p) { return Number(p.id) === Number(want); });
      renderPresetLeft();
      if (exists) selectPreset(Number(want), true);
      else if (sub.presets.length && (selectId === null || selectId === undefined)) selectPreset(Number(sub.presets[0].id), true);
      else selectPreset(0, true);
    }).catch(function (err) {
      if (sub.kind !== 'presets') return;
      sub.presetsError = err.message || 'Unable to load presets.';
      sp('[data-eas-left-desc]').textContent = 'Could not load';
      var list = sp('[data-eas-left-list]');
      list.replaceChildren();
      var retry = mkBtn('Try again', '', 'rotate-cw', function () { loadPresets(null); });
      add(list, add(el('div', 'av2-empty'), icon('triangle-alert'), el('strong', '', 'Presets could not be loaded'), el('p', '', sub.presetsError), retry));
      sp('[data-eas-right-body]').replaceChildren();
      icons();
    });
  }

  function presetById(id) { return sub.presets.find(function (p) { return Number(p.id) === Number(id); }) || null; }

  function renderPresetLeft() {
    var list = sp('[data-eas-left-list]');
    var total = sub.presets.length;
    sp('[data-eas-left-desc]').textContent = total + ' preset' + (total === 1 ? '' : 's');
    var rows = sub.presets.filter(function (p) {
      if (sub.presetStatus !== 'all' && p.status !== sub.presetStatus) return false;
      if (sub.presetQ && String(p.preset_name || '').toLowerCase().indexOf(sub.presetQ) < 0) return false;
      return true;
    });
    list.replaceChildren();
    if (!total) {
      add(list, add(el('div', 'av2-empty'), icon('layers'), el('strong', '', 'No presets yet'), el('p', '', 'Create a preset to reuse the same attendance setup for many employees.')));
    } else if (!rows.length) {
      add(list, add(el('div', 'av2-empty'), icon('search'), el('p', '', 'No preset matches these filters.')));
    }
    rows.forEach(function (p) {
      var meta = modeMeta(p.attendance_mode);
      var row = el('button', 'av2-record av2-eas-preset' + (Number(p.id) === Number(sub.presetId) ? ' is-active' : ''));
      row.type = 'button';
      var chip = el('span', 'av2-chip' + (p.status === 'active' ? ' is-active' : ''), String(p.status || '').replace(/^./, function (c) { return c.toUpperCase(); }));
      add(row,
        add(el('span', 'av2-mini-icon av2-tone-' + meta.tone), icon(meta.icon)),
        add(el('span', 'av2-record-copy'), el('strong', '', p.preset_name), el('small', '', meta.label + ' · version ' + (p.preset_version || 1))),
        chip);
      row.addEventListener('click', function () {
        selectPreset(Number(p.id)).then(function () {
          if (window.matchMedia && window.matchMedia('(max-width: 1100px)').matches) {
            try { sp('.av2-eas-sub-right').scrollIntoView({ block: 'start', behavior: 'smooth' }); } catch (e) { /* ignore */ }
          }
        });
      });
      list.appendChild(row);
    });
    sp('[data-eas-left-foot]').replaceChildren(el('span', '', 'Only Active presets can be applied to employees.'));
    icons();
  }

  async function selectPreset(id, force) {
    if (busy) return;
    if (!force && sub.dirty && !await root.av2Confirm('Discard unsaved changes to this preset?')) return;
    sub.presetId = Number(id) || 0;
    sub.dirty = false;
    subNote('');
    renderPresetLeft();
    buildPresetForm();
  }

  function buildPresetForm() {
    var p = sub.presetId ? presetById(sub.presetId) : null;
    var cfg = (p && p.config) || {};
    var body = sp('[data-eas-right-body]');
    var pf = { mode: p ? p.attendance_mode : 'office', checks: {} };
    sub.pf = pf;
    var meta = modeMeta(pf.mode);
    setRightHead(p ? meta.icon : 'plus', p ? meta.tone : 'purple', p ? p.preset_name : 'New preset', p ? ('Version ' + (p.preset_version || 1) + ' · ' + String(p.status || '')) : 'Name it, choose a mode and the requirements it should set.');

    var form = el('div', 'av2-form av2-eas-subform');
    form.dataset.easPresetForm = '1';

    var s1 = section('1', 'Preset details', 'How this preset is named and when it can be used.');
    pf.name = input('text', p ? p.preset_name : ''); pf.name.maxLength = 180; pf.name.placeholder = 'e.g. Field staff — GPS and photo';
    pf.status = select([{ value: 'active', label: 'Active — can be applied' }, { value: 'inactive', label: 'Inactive — hidden from assignment' }, { value: 'archived', label: 'Archived — kept for history' }], p ? p.status : 'active');
    pf.modeSegs = segmented([
      { value: 'office', label: 'Office', icon: 'building-2' }, { value: 'field', label: 'Field', icon: 'map-pin' },
      { value: 'remote', label: 'Work From Home', icon: 'house' }, { value: 'hybrid', label: 'Hybrid', icon: 'laptop' }
    ], function (v) { pf.mode = v; pf.modeSegs.setValue(v); refreshPresetForm(); markPresetDirty(); });
    pf.notes = el('textarea'); pf.notes.value = (p && p.notes) || ''; pf.notes.placeholder = 'Optional — who should use this preset';
    pf.nameField = field('Preset name', pf.name, true);
    pf.nameError = el('span', 'av2-error', 'Enter a preset name.'); pf.nameError.hidden = true; pf.nameField.appendChild(pf.nameError);
    add(s1.body, pf.nameField, field('Attendance mode', pf.modeSegs, true), field('Status', pf.status, true), field('Notes', pf.notes, true));

    var s2 = section('2', 'Attendance requirements', 'What employees using this preset must do when marking attendance.');
    var map = { evidence_enabled: 'v2_evidence_enabled', location_required: 'v2_location_required', check_in_photo_required: 'v2_check_in_photo', check_out_photo_required: 'v2_check_out_photo', multiple_sessions: 'v2_multiple_sessions', requires_manager_review: 'requires_manager_review', allow_remote_without_request: 'allow_remote_without_request' };
    REQUIREMENT_FIELDS.forEach(function (r) {
      var c = check(r[1], !!Number(cfg[map[r[0]]]));
      c.classList.add('av2-eas-setting');
      pf.checks[r[0]] = c;
      s2.body.appendChild(c);
    });
    s2.body.appendChild((function () { var n = el('p', 'av2-eas-help is-wide', 'Hybrid remote attendance without an approved Work From Home request applies to Hybrid presets only.'); pf.remoteHelp = n; return n; })());

    var s3 = section('3', 'GPS accuracy', 'How precise a location must be to be accepted.');
    pf.accuracy = input('number', cfg.v2_maximum_accuracy_meters || 150); pf.accuracy.min = '20'; pf.accuracy.max = '1000';
    add(s3.body, field('Maximum GPS accuracy (meters)', pf.accuracy), el('p', 'av2-eas-help', 'Between 20 and 1000. Lower is stricter. Only used when GPS is required.'));

    add(form, s1.root, s2.root, s3.root);
    body.replaceChildren(form);
    pf.modeSegs.setValue(pf.mode);
    form.addEventListener('input', markPresetDirty);
    form.addEventListener('change', markPresetDirty);
    pf.name.addEventListener('input', function () { pf.nameField.classList.remove('is-invalid'); pf.nameError.hidden = true; });
    if (!canManage()) Array.from(form.querySelectorAll('input,select,textarea,button')).forEach(function (n) { n.disabled = true; });
    refreshPresetForm();
    renderPresetActions();
    setFoot(p ? 'Saving creates version ' + ((p.preset_version || 1) + 1) + '. Employees keep the settings they already have.' : 'Saved presets appear in the list on the left.');
    icons();
  }

  function markPresetDirty() { sub.dirty = true; subNote(''); setFoot('Unsaved changes'); }

  function refreshPresetForm() {
    var pf = sub.pf;
    if (!pf) return;
    var hybrid = pf.mode === 'hybrid';
    pf.checks.allow_remote_without_request.hidden = !hybrid;
    pf.remoteHelp.hidden = !hybrid;
  }

  function renderPresetActions() {
    var host = sp('[data-eas-right-actions]');
    host.replaceChildren();
    var p = sub.presetId ? presetById(sub.presetId) : null;
    if (p) host.appendChild(mkBtn('Duplicate', '', 'copy', duplicatePresetNow));
    host.appendChild(mkBtn('Reset', '', 'rotate-ccw', async function () {
      if (busy) return;
      if (sub.dirty && !await root.av2Confirm('Discard unsaved changes to this preset?')) return;
      selectPreset(sub.presetId, true);
    }));
    var save = mkBtn(p ? 'Save changes' : 'Create preset', 'is-primary', 'save', savePresetNow);
    save.disabled = !canManage();
    host.appendChild(save);
  }

  function savePresetNow() {
    var pf = sub.pf;
    if (!pf || busy || !canManage()) return;
    var name = pf.name.value.trim();
    var bad = '';
    if (!name) bad = 'Enter a preset name.';
    else if (sub.presets.some(function (x) { return Number(x.id) !== sub.presetId && String(x.preset_name || '').trim().toLowerCase() === name.toLowerCase(); })) bad = 'A preset with this name already exists. Choose a different name.';
    if (bad) {
      pf.nameField.classList.add('is-invalid'); pf.nameError.textContent = bad; pf.nameError.hidden = false;
      subNote(bad, 'error'); pf.name.focus();
      return;
    }
    var acc = Number(pf.accuracy.value);
    if (!isFinite(acc) || acc < 20 || acc > 1000) { subNote('GPS accuracy limit must be between 20 and 1000 meters.', 'error'); pf.accuracy.focus(); return; }
    var payload = {
      preset_name: name, attendance_mode: pf.mode, status: pf.status.value, notes: pf.notes.value.trim(),
      maximum_accuracy_meters: Math.round(acc)
    };
    REQUIREMENT_FIELDS.forEach(function (r) { payload[r[0]] = pf.checks[r[0]]._input.checked ? 1 : 0; });
    if (pf.mode !== 'hybrid') payload.allow_remote_without_request = 0;
    var existing = sub.presetId ? presetById(sub.presetId) : null;
    if (existing) { payload.id = existing.id; payload.preset_code = existing.preset_code || ''; }
    busy = true;
    subNote('Saving preset…');
    var buttons = Array.from(sp('[data-eas-right-actions]').querySelectorAll('button'));
    buttons.forEach(function (b) { b.disabled = true; });
    req(endpoint('attendancePresetsStore'), { method: 'POST', body: payload }).then(function (data) {
      busy = false; sub.dirty = false; sub.presetsChanged = true;
      var id = Number((data && data.id) || sub.presetId) || 0;
      return loadPresets(id).then(function () { subNote('Preset saved.', 'success'); });
    }).catch(function (err) {
      busy = false;
      buttons.forEach(function (b) { b.disabled = false; });
      subNote(err.message || 'Unable to save preset.', 'error');
    });
  }

  async function duplicatePresetNow() {
    if (busy || !canManage() || !sub.presetId) return;
    if (sub.dirty && !await root.av2Confirm('Duplicate the saved version? Your unsaved changes will not be copied.')) return;
    busy = true;
    subNote('Duplicating preset…');
    req(endpoint('attendancePresetsDuplicateBase') + '/' + sub.presetId, { method: 'POST', body: {} }).then(function (data) {
      busy = false; sub.dirty = false; sub.presetsChanged = true;
      return loadPresets(Number(data && data.id) || null).then(function () { subNote('Preset duplicated. Rename it and save.', 'success'); });
    }).catch(function (err) {
      busy = false;
      subNote(err.message || 'Unable to duplicate preset.', 'error');
    });
  }

  function bind() {
    fillLookups();
    $('[data-eas-q]').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        state.q = e.target.value.trim();
        state.page = 1;
        loadRegister();
      }
    });
    $('[data-eas-q]').addEventListener('change', function (e) {
      state.q = e.target.value.trim();
      state.page = 1;
      loadRegister();
    });
    ['status', 'mode-filter', 'config-filter', 'branch', 'department'].forEach(function (key) {
      var n = $('[data-eas-' + key + ']');
      if (!n) return;
      n.addEventListener('change', function () {
        if (key === 'status') state.status = n.value;
        if (key === 'mode-filter') { state.mode = n.value; state.modeFilterCard = n.value; }
        if (key === 'config-filter') state.config = n.value;
        if (key === 'branch') state.branch = n.value;
        if (key === 'department') state.department = n.value;
        state.page = 1;
        loadRegister();
      });
    });
    $('[data-eas-prev]').addEventListener('click', function () {
      if (state.page <= 1) return;
      state.page -= 1;
      loadRegister();
    });
    $('[data-eas-next]').addEventListener('click', function () {
      if (state.page >= state.totalPages) return;
      state.page += 1;
      loadRegister();
    });
    $('[data-eas-select-page]').addEventListener('change', function (e) {
      state.employees.forEach(function (emp) {
        if (e.target.checked) rememberSelected(emp);
        else forgetSelected(emp.id);
      });
      renderList();
    });
    $('[data-eas-bulk]').addEventListener('click', async function () {
      if (state.dirty && !await root.av2Confirm('Discard unsaved changes?')) return;
      if (state.dirty) { state.dirty = false; pending = baseline = null; }
      openSub('bulk');
    });
    $('[data-eas-presets]').addEventListener('click', async function () {
      if (state.dirty && !await root.av2Confirm('Discard unsaved changes?')) return;
      if (state.dirty) { state.dirty = false; pending = baseline = null; }
      openSub('presets');
    });
    $('[data-eas-sub-back]').addEventListener('click', function () { closeSub(false); });
  }

  api.mount = function (av2Root, liveConfig, workspaceNode) {
    root = av2Root;
    live = liveConfig || {};
    node = workspaceNode;
    bind();
    loadRegister();
  };
  api.render = function () {
    if (!node) return;
    node.hidden = false;
    renderSummary();
    renderList();
    if (state.draft) {
      renderEditor();
      icons();
      return;
    }
    renderEditor();
    if (state.employees.length) {
      ensureDefaultEmployee().then(function () { icons(); });
      return;
    }
    if (!state.summary || state.summary.total === undefined) {
      loadRegister();
      return;
    }
    icons();
  };
  api.isBusy=function(){return busy;};
  api.discard=function(){state.dirty=false;pending=baseline=null;if(sub.kind){sub.dirty=false;closeSub(true);}if(state.draft)renderEditor();};
  api.isDirty = function () { return !!state.dirty || !!(sub.kind && sub.dirty && !sub.applied); };
  global.HRMSEmployeeAttendanceSetup = api;
})(window);

(function (window, document) {
    'use strict';

    if (window.HRMSPerformance) {
        return;
    }

    var routes = {
        overview: 'performance-overview',
        objectives: 'performance-objectives',
        team: 'performance-team',
        reviews: 'performance-appraisals',
        workbench: 'performance-workbench',
        settings: 'performance-settings'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character];
        });
    }

    function unwrap(payload) {
        return payload && payload.data && typeof payload.data === 'object' ? payload.data : payload;
    }

    function label(value) {
        return String(value || '—').replace(/_/g, ' ').replace(/\b\w/g, function (character) {
            return character.toUpperCase();
        });
    }

    function icon(name) {
        return '<i data-lucide="' + escapeHtml(name) + '"></i>';
    }

    function refreshIcons() {
        if (window.lucide && window.lucide.createIcons) {
            window.lucide.createIcons({attrs: {'stroke-width': 1.8}});
        }
    }

    function tone(value) {
        value = String(value || '').toLowerCase();
        if (/completed|finalized|approved|verified|active|outstanding|exceeds/.test(value)) return 'good';
        if (/overdue|rejected|cancelled|unsatisfactory|failed/.test(value)) return 'bad';
        if (/pending|review|attention|adjusted|returned|probation|pip/.test(value)) return 'warn';
        return '';
    }

    function chip(text, className) {
        return '<span class="pv-chip ' + escapeHtml(className || '') + '">' + escapeHtml(label(text)) + '</span>';
    }

    function empty(message) {
        return '<div class="pv-empty">' + escapeHtml(message) + '</div>';
    }

    function person(employee) {
        employee = employee || {};
        var name = employee.display_name || employee.employee_name || 'Employee';
        var initials = name.split(/\s+/).slice(0, 2).map(function (part) {
            return part.charAt(0);
        }).join('').toUpperCase();
        return '<div class="pv-person"><span class="pv-avatar">' + escapeHtml(initials) + '</span><span><strong>' +
            escapeHtml(name) + '</strong><small>' + escapeHtml(employee.designation_name || employee.employee_code || 'Employee') +
            '</small></span></div>';
    }

    function progress(value) {
        if (value == null || value === '') {
            return '<div class="pv-progress-empty"><strong>Not Yet Evaluated</strong><small>No verified performance data</small></div>';
        }
        var numeric = Number(value);
        if (!isFinite(numeric)) return '<div class="pv-progress-empty"><strong>Not Yet Evaluated</strong></div>';
        numeric = Math.max(0, Math.min(100, numeric));
        return '<div><strong>' + numeric.toFixed(1) + '%</strong><progress class="pv-progress" max="100" value="' + numeric + '"></progress></div>';
    }

    function cards(items) {
        return '<div class="pv-grid kpis">' + items.map(function (item) {
            return '<section class="pv-card pv-kpi"><span class="pv-icon">' + icon(item[0]) + '</span><div><span>' +
                escapeHtml(item[1]) + '</span><strong>' + escapeHtml(item[2]) + '</strong><small>' +
                escapeHtml(item[3] || '') + '</small></div></section>';
        }).join('') + '</div>';
    }

    function hero(title, description, options) {
        options = options || {};
        var actions = options.actions || '';
        if (options.refresh !== false) {
            actions += '<button class="pv-btn" type="button" data-pv-refresh>' + icon('refresh-cw') + ' Refresh</button>';
        }
        return '<section class="pv-performance-hero"><div class="pv-performance-hero-main"><span class="pv-performance-hero-icon">' +
            icon(options.icon || 'chart-no-axes-combined') + '</span><div class="pv-performance-hero-copy"><span class="pv-performance-hero-eyebrow">HRMS / PERFORMANCE</span><h1>' +
            escapeHtml(title) + '</h1><p>' + escapeHtml(description) + '</p></div></div><div class="pv-performance-hero-actions">' + actions + '</div></section>';
    }

    function create(root) {
        var content = root.querySelector('[data-pv-content]');
        var apiBase = String(root.dataset.apiBase || '').replace(/\/$/, '');
        var context = {
            root: root,
            content: content,
            apiBase: apiBase,
            state: {
                role: 'employee',
                experienceRole: 'employee',
                canManageSettings: false,
                canManageWorkbench: false,
                actor: 0,
                bootstrap: null
            }
        };

        context.request = function (path, options) {
            options = options || {};
            var headers = {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'};
            var body = options.body || null;
            if (body && typeof body === 'object') {
                if (root.dataset.csrfName && root.dataset.csrfHash) body[root.dataset.csrfName] = root.dataset.csrfHash;
                headers['Content-Type'] = 'application/json';
                if (root.dataset.csrfHash) headers['X-CSRF-TOKEN'] = root.dataset.csrfHash;
                body = JSON.stringify(body);
            }
            return fetch(apiBase + path, {
                method: options.method || 'GET',
                credentials: 'same-origin',
                headers: headers,
                body: body
            }).then(function (response) {
                return response.text().then(function (text) {
                    var payload = {};
                    try { payload = text ? JSON.parse(text) : {}; }
                    catch (error) { throw new Error('The server returned an invalid response.'); }
                    if (!response.ok || payload.success === false) throw new Error(payload.message || ('Request failed (' + response.status + ')'));
                    if (payload.csrf_hash) root.dataset.csrfHash = payload.csrf_hash;
                    return unwrap(payload);
                });
            });
        };

        var modal = root.querySelector('[data-pv-modal]');
        var modalForm = root.querySelector('[data-pv-form]');
        var modalFields = root.querySelector('[data-pv-fields]');
        var modalSubmit = root.querySelector('[data-pv-submit]');
        var submitHandler = null;

        function fieldMarkup(field) {
            var classes = 'pv-field' + (field.full ? ' full' : '');
            var required = field.required ? ' required' : '';
            if (field.type === 'textarea') {
                return '<label class="' + classes + '"><span>' + escapeHtml(field.label) + '</span><textarea class="pv-input" name="' +
                    escapeHtml(field.name) + '"' + required + '>' + escapeHtml(field.value || '') + '</textarea></label>';
            }
            if (field.type === 'select') {
                return '<label class="' + classes + '"><span>' + escapeHtml(field.label) + '</span><select class="pv-input" name="' +
                    escapeHtml(field.name) + '"' + required + '>' + (field.options || '') + '</select></label>';
            }
            return '<label class="' + classes + '"><span>' + escapeHtml(field.label) + '</span><input class="pv-input" type="' +
                escapeHtml(field.type || 'text') + '" name="' + escapeHtml(field.name) + '" value="' + escapeHtml(field.value || '') + '"' + required + '></label>';
        }

        context.closeModal = function () {
            if (!modal) return;
            modal.classList.remove('open');
            modal.setAttribute('aria-hidden', 'true');
            submitHandler = null;
            if (modalForm) modalForm.reset();
            if (modalSubmit) modalSubmit.disabled = false;
        };

        context.openModal = function (title, fields, onSubmit, submitLabel) {
            if (!modal || !modalFields || !modalSubmit) return;
            root.querySelector('[data-pv-modal-title]').textContent = title;
            modalFields.innerHTML = '<div class="pv-form">' + fields.map(fieldMarkup).join('') + '</div>';
            modalSubmit.textContent = submitLabel || 'Save';
            submitHandler = onSubmit;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            refreshIcons();
            var first = modalFields.querySelector('input,select,textarea');
            if (first) first.focus();
        };

        context.openCustomModal = function (title, html, onSubmit, submitLabel) {
            if (!modal || !modalFields || !modalSubmit) return;
            root.querySelector('[data-pv-modal-title]').textContent = title;
            modalFields.innerHTML = html;
            modalSubmit.textContent = submitLabel || 'Save';
            submitHandler = onSubmit;
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            refreshIcons();
            var first = modalFields.querySelector('input,select,textarea');
            if (first) first.focus();
        };

        var alertLayer = root.querySelector('[data-pv-alert-layer]');
        var alertBody = root.querySelector('[data-pv-alert-body]');
        var alertTitle = root.querySelector('[data-pv-alert-title]');
        var alertResolver = null;
        function closeAlert() {
            if (!alertLayer) return;
            alertLayer.classList.remove('open');
            alertLayer.setAttribute('aria-hidden', 'true');
            var resolver = alertResolver;
            alertResolver = null;
            if (resolver) resolver();
        }
        context.notify = function (message, kind, title) {
            kind = kind || 'info';
            if (!alertLayer || !alertBody) {
                window.console && console.warn(message);
                return Promise.resolve();
            }
            alertLayer.dataset.kind = kind;
            if (alertTitle) alertTitle.textContent = title || (kind === 'error' ? 'Something needs attention' : kind === 'warn' ? 'Please review' : kind === 'success' ? 'Done' : 'Notice');
            alertBody.textContent = String(message == null ? '' : message);
            alertLayer.classList.add('open');
            alertLayer.setAttribute('aria-hidden', 'false');
            refreshIcons();
            return new Promise(function (resolve) { alertResolver = resolve; });
        };
        if (alertLayer) {
            alertLayer.addEventListener('click', function (event) {
                if (event.target.closest('[data-pv-alert-ok], [data-pv-alert-close]')) closeAlert();
            });
        }

        if (modalForm) {
            modalForm.addEventListener('submit', function (event) {
                event.preventDefault();
                if (typeof submitHandler !== 'function') return;
                var values = {};
                new FormData(modalForm).forEach(function (value, key) { values[key] = value; });
                modalFields.querySelectorAll('[data-decision-sync]').forEach(function (el) {
                    if (el.name) values[el.name] = el.value;
                });
                modalSubmit.disabled = true;
                Promise.resolve(submitHandler(values)).catch(function (error) {
                    context.notify(error && error.message ? error.message : error, 'error');
                }).finally(function () {
                    modalSubmit.disabled = false;
                });
            });
            root.addEventListener('click', function (event) {
                if (event.target.closest('[data-pv-close]')) context.closeModal();
            });
        }

        context.showError = function (error) {
            content.innerHTML = '<div class="pv-card pv-error"><strong>Unable to load Performance</strong><p>' +
                escapeHtml(error && error.message ? error.message : error) + '</p></div>';
            refreshIcons();
        };

        context.render = function () {
            if (typeof context.pageRenderer !== 'function') return Promise.resolve();
            content.innerHTML = window.hrmsLoadingHtml ? hrmsLoadingHtml('page', 'Loading') : '';
            return Promise.resolve(context.pageRenderer(context)).then(refreshIcons).catch(context.showError);
        };

        context.boot = function (renderer) {
            context.pageRenderer = renderer;
            content.innerHTML = window.hrmsLoadingHtml ? hrmsLoadingHtml('page', 'Loading Performance workspace') : '';
            // These isolated pages never read framework launch readiness; skip that server-side scan.
            return context.request('/bootstrap?readiness=0').then(function (data) {
                context.state.bootstrap = data;
                context.state.role = data.role || 'employee';
                context.state.experienceRole = data.experience_role || (context.state.role === 'employee' ? 'employee' : 'manager');
                context.state.canManageSettings = !!data.can_manage_settings;
                context.state.canManageWorkbench = !!data.can_manage_workbench;
                context.state.actor = Number(data.actor_employee_id) || 0;
                if (!data.foundation || !data.foundation.ready) {
                    throw new Error('Performance PMS database installation is incomplete. Apply the current Performance/PMS database setup before opening this workspace.');
                }
                return context.render();
            }).catch(context.showError);
        };

        root.addEventListener('click', function (event) {
            var routeControl = event.target.closest('[data-pv-route]');
            if (routeControl) {
                event.preventDefault();
                window.location.hash = routeControl.dataset.pvRoute;
                return;
            }
            var sectionControl = event.target.closest('[data-pv-section]');
            if (sectionControl && routes[sectionControl.dataset.pvSection]) {
                event.preventDefault();
                window.location.hash = routes[sectionControl.dataset.pvSection];
                return;
            }
            if (event.target.closest('[data-pv-refresh]')) {
                event.preventDefault();
                context.render();
            }
        });

        return context;
    }

    window.HRMSPerformance = {
        create: create,
        esc: escapeHtml,
        label: label,
        icon: icon,
        lucide: refreshIcons,
        tone: tone,
        chip: chip,
        empty: empty,
        person: person,
        progress: progress,
        cards: cards,
        hero: hero,
        money: function (value) {
            var n = Number(value);
            if (!isFinite(n)) return '—';
            return '₹' + n.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    };
})(window, document);

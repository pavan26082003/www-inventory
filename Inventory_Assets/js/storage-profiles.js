(function () {
    'use strict';

    var root = document.getElementById('inventoryStorageProfiles');
    if (!root || root.dataset.initialized === '1') {
        return;
    }
    root.dataset.initialized = '1';

    var canProfileManage = root.dataset.canProfileManage === '1';
    var canAssign = root.dataset.canAssign === '1';
    var canConfirm = root.dataset.canConfirm === '1';
    var canOverride = root.dataset.canOverride === '1';
    var state = {
        workspace: null,
        profiles: [],
        assignments: [],
        coverage: [],
        profilePage: 1,
        coveragePage: 1,
        profilePagination: null,
        coveragePagination: null,
        activeTab: 'profiles',
        busy: false,
        toastTimer: null
    };

    function qs(selector, context) {
        return (context || root).querySelector(selector);
    }

    function qsa(selector, context) {
        return Array.prototype.slice.call((context || root).querySelectorAll(selector));
    }

    function icons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function nice(value) {
        return String(value || '')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function bool(value) {
        return value === true || value === 1 || value === '1' || value === 'true' || value === 'on';
    }

    function number(value) {
        var parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function queryUrl(url, params) {
        var query = new URLSearchParams();
        Object.keys(params || {}).forEach(function (key) {
            var value = params[key];
            if (value !== '' && value !== null && value !== undefined) {
                query.set(key, String(value));
            }
        });
        var separator = url.indexOf('?') >= 0 ? '&' : '?';
        return query.toString() ? url + separator + query.toString() : url;
    }

    function request(url, options) {
        options = options || {};
        var fetchOptions = {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        if (options.body !== undefined) {
            fetchOptions.headers['Content-Type'] = 'application/json';
            fetchOptions.body = JSON.stringify(options.body);
        }
        return fetch(url, fetchOptions).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (!response.ok || json.success === false) {
                    throw new Error(json.message || ('Request failed with status ' + response.status));
                }
                return json.data !== undefined ? json.data : json;
            });
        });
    }

    function setBusy(value) {
        state.busy = value;
        qsa('button, input, select, textarea').forEach(function (control) {
            if (control.dataset.closeModal !== undefined) {
                return;
            }
            if (value) {
                control.dataset.disabledBeforeBusy = control.disabled ? '1' : '0';
                control.disabled = true;
                return;
            }
            control.disabled = control.dataset.disabledBeforeBusy === '1';
            delete control.dataset.disabledBeforeBusy;
        });
    }

    function showAlert(message, type) {
        var alert = qs('[data-alert]');
        if (!alert) return;
        alert.textContent = message || '';
        alert.className = 'isp-alert' + (type ? ' is-' + type : '');
        alert.hidden = !message;
    }

    function showFeedback(selector, message, type) {
        var element = qs(selector);
        if (!element) return;
        element.textContent = message || '';
        element.className = 'isp-form-feedback' + (type ? ' is-' + type : '');
        element.hidden = !message;
    }

    function toast(message, type) {
        var element = qs('[data-toast]');
        if (!element) return;
        window.clearTimeout(state.toastTimer);
        element.innerHTML = '<i data-lucide="' + (type === 'error' ? 'triangle-alert' : 'circle-check') + '"></i><span>' + esc(message) + '</span>';
        element.className = 'isp-toast is-visible' + (type ? ' is-' + type : '');
        icons();
        state.toastTimer = window.setTimeout(function () {
            element.className = 'isp-toast';
        }, 3600);
    }

    function loadingState(message) {
        return '<div class="isp-state"><div><i data-lucide="loader-circle"></i><strong>Loading</strong><span>' + esc(message || 'Preparing workspace…') + '</span></div></div>';
    }

    function emptyState(title, message, icon) {
        return '<div class="isp-empty"><div><i data-lucide="' + esc(icon || 'inbox') + '"></i><strong>' + esc(title) + '</strong><span>' + esc(message) + '</span></div></div>';
    }

    function chip(value, label) {
        var key = String(value || 'neutral').replace(/_/g, '-');
        return '<span class="isp-chip is-' + esc(key) + '">' + esc(label || nice(value)) + '</span>';
    }

    function setTab(tab) {
        state.activeTab = tab;
        qsa('[data-tab]').forEach(function (button) {
            var active = button.dataset.tab === tab;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        qsa('[data-panel]').forEach(function (panel) {
            var active = panel.dataset.panel === tab;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });
        if (tab === 'assignments' && state.assignments.length === 0) {
            loadAssignments();
        }
        if (tab === 'coverage' && state.coverage.length === 0) {
            loadCoverage();
        }
        icons();
    }

    function renderKpis() {
        var host = qs('[data-kpis]');
        if (!host || !state.workspace) return;
        var summary = state.workspace.summary || {};
        var confirmedTopRules = number(summary.inherited_item_count) + number(summary.override_item_count);
        var cards = [
            ['Reusable profiles', summary.profile_count, summary.active_profile_count + ' active · ' + summary.draft_profile_count + ' draft', 'primary'],
            ['Active assignments', summary.active_assignment_count, summary.confirmed_assignment_count + ' confirmed · ' + summary.provisional_assignment_count + ' provisional', 'info'],
            ['Confirmed top rules', confirmedTopRules, summary.override_item_count + ' item overrides included', 'success'],
            ['Needs confirmation', summary.review_required_item_count, 'Provisional top rules are not enforced', 'warning'],
            ['Unassigned items', summary.unassigned_item_count, 'Remain flexible until configured', 'neutral']
        ];
        host.innerHTML = cards.map(function (card) {
            return '<article class="isp-kpi is-' + card[3] + '"><span>' + esc(card[0]) + '</span><strong>' + esc(card[1]) + '</strong><small>' + esc(card[2]) + '</small></article>';
        }).join('');
    }

    function populateLocationTypes() {
        var types = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns.location_types || [] : [];
        qsa('[data-profile-preferred], [data-override-preferred]').forEach(function (select) {
            var selected = select.value;
            select.innerHTML = '<option value="">No preference</option>' + types.map(function (type) {
                return '<option value="' + esc(type) + '">' + esc(nice(type)) + '</option>';
            }).join('');
            select.value = selected;
        });
        qsa('[data-profile-location-types], [data-override-location-types]').forEach(function (select) {
            var selected = Array.prototype.slice.call(select.selectedOptions || []).map(function (option) { return option.value; });
            select.innerHTML = types.map(function (type) {
                return '<option value="' + esc(type) + '">' + esc(nice(type)) + '</option>';
            }).join('');
            Array.prototype.slice.call(select.options).forEach(function (option) {
                option.selected = selected.indexOf(option.value) >= 0;
            });
        });
    }

    function loadWorkspace() {
        showAlert('', '');
        return request(root.dataset.workspaceUrl).then(function (data) {
            state.workspace = data;
            renderKpis();
            populateLocationTypes();
            return data;
        }).catch(function (error) {
            showAlert(error.message, 'error');
            throw error;
        });
    }

    function renderProfiles() {
        var host = qs('[data-profile-list]');
        var paginationHost = qs('[data-profile-pagination]');
        if (!host) return;
        if (!state.profiles.length) {
            host.innerHTML = emptyState('No profiles found', 'Create a reusable profile or prepare the draft starter set.', 'layers-3');
            if (paginationHost) paginationHost.innerHTML = '';
            icons();
            return;
        }
        var rows = state.profiles.map(function (row) {
            var requirements = [];
            if (bool(row.requires_secure_storage)) requirements.push('Secure');
            if (bool(row.requires_cold_storage)) requirements.push('Cold');
            if (bool(row.requires_hazardous_storage)) requirements.push('Hazardous');
            if (bool(row.requires_floor_space)) requirements.push('Floor');
            if (bool(row.requires_pallet)) requirements.push('Pallet');
            if (bool(row.lot_separation_required)) requirements.push('Lot separation');
            if (bool(row.serial_separation_required)) requirements.push('Serial separation');
            var allowed = (row.allowed_location_types || []).slice(0, 4).map(function (type) {
                return chip('neutral', nice(type));
            }).join('');
            if ((row.allowed_location_types || []).length > 4) {
                allowed += chip('neutral', '+' + ((row.allowed_location_types || []).length - 4));
            }
            var actions = '';
            if (canProfileManage) {
                actions = '<div class="isp-cell-actions">' +
                    '<button class="isp-link-btn" type="button" data-edit-profile="' + row.id + '">Edit</button>' +
                    (row.status === 'active'
                        ? '<button class="isp-link-btn" type="button" data-profile-status="inactive" data-profile-id="' + row.id + '">Deactivate</button>'
                        : row.status !== 'archived'
                            ? '<button class="isp-link-btn" type="button" data-profile-status="active" data-profile-id="' + row.id + '">Activate</button>'
                            : '') +
                    '</div>';
            }
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.profile_name) + '</strong><small>' + esc(row.profile_code) + '</small></div></td>' +
                '<td>' + chip(row.status) + '</td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(nice(row.storage_mode)) + '</span><small>' + esc(row.preferred_location_type ? nice(row.preferred_location_type) : 'No preference') + '</small></div></td>' +
                '<td><div class="isp-chip-row">' + (allowed || '<span class="isp-muted">Any suitable type</span>') + '</div></td>' +
                '<td>' + esc(requirements.join(', ') || 'No restrictive flags') + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.active_assignment_count) + '</strong><small>' + esc(row.confirmed_assignment_count) + ' confirmed · ' + esc(row.provisional_assignment_count) + ' provisional</small></div></td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Profile</th><th>Status</th><th>Mode</th><th>Allowed locations</th><th>Requirements</th><th>Assignments</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        renderPagination(paginationHost, state.profilePagination, 'profile');
        icons();
    }

    function renderPagination(host, pagination, type) {
        if (!host || !pagination || pagination.total <= pagination.limit) {
            if (host) host.innerHTML = pagination ? '<span>' + esc(pagination.total) + ' records</span>' : '';
            return;
        }
        host.innerHTML = '<span>Page ' + esc(pagination.page) + ' of ' + esc(pagination.pages) + ' · ' + esc(pagination.total) + ' records</span>' +
            '<div class="isp-pagination-actions">' +
            '<button class="isp-btn" type="button" data-page-type="' + type + '" data-page-direction="prev"' + (pagination.page <= 1 ? ' disabled' : '') + '>Previous</button>' +
            '<button class="isp-btn" type="button" data-page-type="' + type + '" data-page-direction="next"' + (pagination.page >= pagination.pages ? ' disabled' : '') + '>Next</button>' +
            '</div>';
    }

    function loadProfiles() {
        var host = qs('[data-profile-list]');
        if (host) host.innerHTML = loadingState('Loading reusable profiles…');
        icons();
        var params = {
            search: (qs('[data-profile-search]') || {}).value || '',
            status: (qs('[data-profile-status-filter]') || {}).value || '',
            page: state.profilePage,
            limit: 25
        };
        return request(queryUrl(root.dataset.profilesUrl, params)).then(function (data) {
            state.profiles = data.rows || [];
            state.profilePagination = data.pagination || null;
            renderProfiles();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Profiles could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function openModal(name) {
        var modal = qs('[data-modal="' + name + '"]');
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('inv-modal-open');
        icons();
    }

    function closeModal(name) {
        var modal = qs('[data-modal="' + name + '"]');
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (!qs('.isp-backdrop.is-open')) {
            document.body.classList.remove('inv-modal-open');
        }
    }

    function setFormValue(form, name, value) {
        var field = form.elements[name];
        if (!field) return;
        if (field instanceof RadioNodeList) {
            Array.prototype.forEach.call(field, function (control) {
                control.checked = String(control.value) === String(value);
            });
            return;
        }
        if (field.type === 'checkbox') {
            field.checked = bool(value);
            return;
        }
        if (field.multiple) {
            var values = Array.isArray(value) ? value.map(String) : [];
            Array.prototype.slice.call(field.options).forEach(function (option) {
                option.selected = values.indexOf(String(option.value)) >= 0;
            });
            return;
        }
        field.value = value === null || value === undefined ? '' : String(value);
    }

    function serializeForm(form) {
        var payload = {};
        Array.prototype.slice.call(form.elements).forEach(function (field) {
            if (!field.name || field.disabled) return;
            if (field.type === 'checkbox') {
                payload[field.name] = field.checked ? 1 : 0;
            } else if (field.multiple) {
                payload[field.name] = Array.prototype.slice.call(field.selectedOptions).map(function (option) { return option.value; });
            } else {
                payload[field.name] = field.value;
            }
        });
        return payload;
    }

    function openProfile(row) {
        var form = qs('[data-profile-form]');
        if (!form) return;
        form.reset();
        setFormValue(form, 'stackable', 1);
        showFeedback('[data-profile-feedback]', '', '');
        qs('[data-profile-modal-title]').textContent = row ? 'Edit storage profile' : 'New storage profile';
        if (row) {
            Object.keys(row).forEach(function (key) {
                setFormValue(form, key, row[key]);
            });
        } else {
            setFormValue(form, 'status', 'draft');
            setFormValue(form, 'storage_mode', 'flexible');
        }
        openModal('profile');
    }

    function saveProfile(event) {
        event.preventDefault();
        if (!canProfileManage || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        setBusy(true);
        showFeedback('[data-profile-feedback]', 'Saving storage profile…', '');
        request(root.dataset.profileSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('profile');
            toast('Storage profile saved.', 'success');
            return Promise.all([loadWorkspace(), loadProfiles(), loadAssignments()]);
        }).catch(function (error) {
            showFeedback('[data-profile-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function changeProfileStatus(id, status) {
        if (!canProfileManage || state.busy) return;
        setBusy(true);
        request(root.dataset.profileStatusUrl, { method: 'POST', body: { id: id, status: status } }).then(function () {
            toast('Storage profile status updated.', 'success');
            return Promise.all([loadWorkspace(), loadProfiles(), loadAssignments(), loadCoverage()]);
        }).catch(function (error) {
            toast(error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function createRecommended() {
        if (!canProfileManage || state.busy) return;
        if (!window.confirm('Prepare the reviewed starter set as draft profiles? No assignments will be created.')) return;
        setBusy(true);
        request(root.dataset.recommendedUrl, { method: 'POST', body: {} }).then(function (data) {
            toast((data.created || 0) + ' draft starter profiles created.', 'success');
            return Promise.all([loadWorkspace(), loadProfiles()]);
        }).catch(function (error) {
            toast(error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function scopeOptions(type, selectedId) {
        var dropdowns = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns : {};
        var rows = [];
        if (type === 'category') rows = dropdowns.categories || [];
        if (type === 'template') rows = dropdowns.templates || [];
        if (type === 'family') rows = dropdowns.families || [];
        if (type === 'item') rows = dropdowns.items || [];
        if (type === 'company') {
            return '<option value="0">Company default</option>';
        }
        var html = '<option value="">Select ' + esc(type) + '</option>';
        html += rows.map(function (row) {
            var count = row.item_count !== undefined ? row.item_count : row.direct_item_count;
            var suffix = row.sku ? row.sku : row.code;
            if (count !== undefined) suffix += ' · ' + count + ' items';
            return '<option value="' + esc(row.id) + '"' + (String(row.id) === String(selectedId || '') ? ' selected' : '') + '>' + esc(row.name) + (suffix ? ' · ' + esc(suffix) : '') + '</option>';
        }).join('');
        return html;
    }

    function updateAssignmentScope(selectedId) {
        var form = qs('[data-assignment-form]');
        if (!form) return;
        var type = form.elements.scope_type.value || 'company';
        var scopeSelect = qs('[data-assignment-scope-id]', form);
        scopeSelect.innerHTML = scopeOptions(type, selectedId);
        scopeSelect.disabled = type === 'company';
        var descendants = qs('[data-descendants-field]', form);
        descendants.hidden = type !== 'category';
        if (type !== 'category') {
            form.elements.include_descendants.checked = false;
        }
    }

    function activeProfileOptions(selectedId) {
        var profiles = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns.profiles || [] : [];
        var active = profiles.filter(function (profile) { return profile.status === 'active'; });
        return '<option value="">Select active profile</option>' + active.map(function (profile) {
            return '<option value="' + esc(profile.id) + '"' + (String(profile.id) === String(selectedId || '') ? ' selected' : '') + '>' + esc(profile.profile_name) + ' · ' + esc(profile.profile_code) + '</option>';
        }).join('');
    }

    function openAssignment(row) {
        var form = qs('[data-assignment-form]');
        if (!form) return;
        form.reset();
        showFeedback('[data-assignment-feedback]', '', '');
        qs('[data-assignment-preview]').innerHTML = '<div class="isp-empty-inline"><i data-lucide="scan-search"></i><span>Preview the assignment to see affected items and existing overrides.</span></div>';
        qs('[data-assignment-modal-title]').textContent = row ? 'Edit storage-profile assignment' : 'Assign storage profile';
        qs('[data-assignment-profile]').innerHTML = activeProfileOptions(row ? row.profile_id : '');
        if (row) {
            setFormValue(form, 'id', row.id);
            setFormValue(form, 'profile_id', row.profile_id);
            setFormValue(form, 'scope_type', row.scope_type);
            updateAssignmentScope(row.scope_id);
            setFormValue(form, 'scope_id', row.scope_id);
            setFormValue(form, 'include_descendants', row.include_descendants);
            setFormValue(form, 'assignment_state', row.assignment_state);
            setFormValue(form, 'priority', row.priority);
            setFormValue(form, 'effective_from', row.effective_from);
            setFormValue(form, 'effective_to', row.effective_to);
            setFormValue(form, 'notes', row.notes);
        } else {
            setFormValue(form, 'scope_type', 'company');
            setFormValue(form, 'assignment_state', 'provisional');
            setFormValue(form, 'priority', 100);
            updateAssignmentScope(0);
        }
        openModal('assignment');
        icons();
    }

    function renderAssignmentPreview(data) {
        var host = qs('[data-assignment-preview]');
        if (!host) return;
        var summary = data.summary || {};
        var sample = data.sample_items || [];
        var existing = data.existing_assignment || {};
        host.innerHTML = '<div class="isp-preview-grid">' +
            '<div class="isp-preview-metric"><span>Scope items</span><strong>' + esc(summary.total_items || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Eligible</span><strong>' + esc(summary.eligible_without_item_override || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Item overrides</span><strong>' + esc(summary.item_override_count || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Currently unassigned</span><strong>' + esc(summary.currently_unassigned_count || 0) + '</strong></div>' +
            '</div>' +
            (existing.id ? '<div class="isp-preview-note">This replaces the current scope assignment: ' + esc(existing.profile_name || existing.profile_code || 'Existing profile') + '.</div>' : '') +
            '<div class="isp-preview-note">' + esc(data.notice || '') + '</div>' +
            (sample.length ? '<div class="isp-sample-list">' + sample.map(function (item) {
                return '<div class="isp-sample-item"><span><strong>' + esc(item.item_name) + '</strong><br><span class="isp-muted">' + esc(item.sku || item.item_code) + '</span></span>' + chip(item.storage_profile_status || 'unassigned') + '</div>';
            }).join('') + '</div>' : '');
        icons();
    }

    function previewAssignment() {
        if (!canAssign || state.busy) return Promise.resolve();
        var form = qs('[data-assignment-form]');
        var payload = serializeForm(form);
        showFeedback('[data-assignment-feedback]', 'Calculating affected items…', '');
        return request(root.dataset.assignmentPreviewUrl, { method: 'POST', body: payload }).then(function (data) {
            renderAssignmentPreview(data);
            showFeedback('[data-assignment-feedback]', '', '');
            return data;
        }).catch(function (error) {
            showFeedback('[data-assignment-feedback]', error.message, 'error');
            throw error;
        });
    }

    function saveAssignment(event) {
        event.preventDefault();
        if (!canAssign || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        if (payload.assignment_state === 'confirmed' && !canConfirm) {
            showFeedback('[data-assignment-feedback]', 'Confirmation permission is required.', 'error');
            return;
        }
        setBusy(true);
        showFeedback('[data-assignment-feedback]', 'Saving assignment…', '');
        request(root.dataset.assignmentSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('assignment');
            toast('Storage-profile assignment saved.', 'success');
            return Promise.all([loadWorkspace(), loadAssignments(), loadCoverage(), loadProfiles()]);
        }).catch(function (error) {
            showFeedback('[data-assignment-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function renderAssignments() {
        var host = qs('[data-assignment-list]');
        if (!host) return;
        if (!state.assignments.length) {
            host.innerHTML = emptyState('No active assignments', 'Assign an active reusable profile to a company, category, template, family or item.', 'git-branch');
            icons();
            return;
        }
        var rows = state.assignments.map(function (row) {
            var actions = '';
            if (canAssign) {
                actions = '<div class="isp-cell-actions"><button class="isp-link-btn" type="button" data-edit-assignment="' + row.id + '">Edit</button><button class="isp-link-btn" type="button" data-assignment-status="inactive" data-assignment-id="' + row.id + '">Deactivate</button></div>';
            }
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.profile_name) + '</strong><small>' + esc(row.profile_code) + '</small></div></td>' +
                '<td>' + chip(row.scope_type) + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.scope_label) + '</strong><small>' + (bool(row.include_descendants) ? 'Includes child categories' : 'Exact scope') + '</small></div></td>' +
                '<td>' + chip(row.assignment_state) + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.affected_item_count) + '</strong><small>stockable items in scope</small></div></td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(row.effective_from || 'Immediate') + '</span><small>' + esc(row.effective_to ? 'Until ' + row.effective_to : 'No end date') + '</small></div></td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Profile</th><th>Scope</th><th>Assigned to</th><th>Review state</th><th>Scope size</th><th>Effective period</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        icons();
    }

    function loadAssignments() {
        var host = qs('[data-assignment-list]');
        if (host) host.innerHTML = loadingState('Loading scoped assignments…');
        icons();
        var params = {
            search: (qs('[data-assignment-search]') || {}).value || '',
            scope_type: (qs('[data-assignment-scope-filter]') || {}).value || '',
            assignment_state: (qs('[data-assignment-state-filter]') || {}).value || '',
            status: 'active'
        };
        return request(queryUrl(root.dataset.assignmentsUrl, params)).then(function (data) {
            state.assignments = data.rows || [];
            renderAssignments();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Assignments could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function changeAssignmentStatus(id, status) {
        if (!canAssign || state.busy) return;
        setBusy(true);
        request(root.dataset.assignmentStatusUrl, { method: 'POST', body: { id: id, status: status } }).then(function () {
            toast('Assignment status updated.', 'success');
            return Promise.all([loadWorkspace(), loadAssignments(), loadCoverage(), loadProfiles()]);
        }).catch(function (error) {
            toast(error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function sourceLabel(row) {
        if (!row.effective_profile_source) return 'Unassigned';
        if (row.effective_profile_source === 'item_override') return 'Item override';
        return nice(row.effective_profile_source);
    }

    function renderCoverage() {
        var host = qs('[data-coverage-list]');
        var paginationHost = qs('[data-coverage-pagination]');
        if (!host) return;
        if (!state.coverage.length) {
            host.innerHTML = emptyState('No matching items', 'Adjust the search or coverage-state filter.', 'package-search');
            if (paginationHost) paginationHost.innerHTML = '';
            icons();
            return;
        }
        var rows = state.coverage.map(function (row) {
            var requirements = [];
            if (bool(row.requires_secure_storage)) requirements.push('Secure');
            if (bool(row.requires_cold_storage)) requirements.push('Cold');
            if (bool(row.requires_hazardous_storage)) requirements.push('Hazardous');
            if (bool(row.requires_floor_space)) requirements.push('Floor');
            if (bool(row.requires_pallet)) requirements.push('Pallet');
            if (bool(row.lot_separation_required)) requirements.push('Lot separation');
            if (bool(row.serial_separation_required)) requirements.push('Serial separation');
            var profileDetail = row.effective_profile_code || '';
            if (row.assignment_state === 'provisional') {
                profileDetail += (profileDetail ? ' · ' : '') + 'Pending confirmation';
                if (row.operational_profile_name) {
                    profileDetail += ' · Current fallback: ' + row.operational_profile_name;
                } else {
                    profileDetail += ' · No confirmed fallback';
                }
            }
            var profile = row.effective_profile_name
                ? '<div class="isp-cell-stack"><strong>' + esc(row.effective_profile_name) + '</strong><small>' + esc(profileDetail) + '</small></div>'
                : '<span class="isp-muted">Flexible / no assigned profile</span>';
            var actions = canOverride
                ? '<div class="isp-cell-actions"><button class="isp-link-btn" type="button" data-item-override="' + row.item_id + '">' + (row.storage_profile_status === 'item_override' ? 'Edit override' : 'Add override') + '</button></div>'
                : '';
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.item_name) + '</strong><small>' + esc(row.sku || row.item_code) + '</small></div></td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(row.category_name || 'No category') + '</span><small>' + esc(row.family_name || row.template_name || '') + '</small></div></td>' +
                '<td>' + profile + '</td>' +
                '<td>' + chip(row.storage_profile_status || 'unassigned') + '</td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(sourceLabel(row)) + '</span><small>' + esc(row.assignment_state ? nice(row.assignment_state) : '') + '</small></div></td>' +
                '<td>' + esc(requirements.join(', ') || 'No restrictive flags') + '</td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Item</th><th>Classification</th><th>Effective profile</th><th>Coverage</th><th>Source</th><th>Requirements</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        renderPagination(paginationHost, state.coveragePagination, 'coverage');
        icons();
    }

    function loadCoverage() {
        var host = qs('[data-coverage-list]');
        if (host) host.innerHTML = loadingState('Resolving effective storage profiles…');
        icons();
        var params = {
            search: (qs('[data-coverage-search]') || {}).value || '',
            storage_profile_status: (qs('[data-coverage-status-filter]') || {}).value || '',
            page: state.coveragePage,
            limit: 25
        };
        return request(queryUrl(root.dataset.coverageUrl, params)).then(function (data) {
            state.coverage = data.rows || [];
            state.coveragePagination = data.pagination || null;
            renderCoverage();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Coverage could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function openOverride(row) {
        var form = qs('[data-override-form]');
        if (!form) return;
        form.reset();
        setFormValue(form, 'stackable', 1);
        showFeedback('[data-override-feedback]', '', '');
        setFormValue(form, 'item_id', row.item_id);
        setFormValue(form, 'storage_mode', row.storage_mode || 'flexible');
        setFormValue(form, 'preferred_location_type', row.preferred_location_type || '');
        setFormValue(form, 'allowed_location_types', row.allowed_location_types || []);
        setFormValue(form, 'requires_secure_storage', row.requires_secure_storage);
        setFormValue(form, 'requires_cold_storage', row.requires_cold_storage);
        setFormValue(form, 'requires_hazardous_storage', row.requires_hazardous_storage);
        setFormValue(form, 'requires_floor_space', row.requires_floor_space);
        setFormValue(form, 'requires_pallet', row.requires_pallet);
        setFormValue(form, 'stackable', row.stackable);
        setFormValue(form, 'lot_separation_required', row.lot_separation_required);
        setFormValue(form, 'serial_separation_required', row.serial_separation_required);
        setFormValue(form, 'maximum_stack_height', row.maximum_stack_height);
        setFormValue(form, 'unit_weight', row.unit_weight);
        setFormValue(form, 'unit_volume', row.unit_volume);
        qs('[data-override-item]').textContent = row.item_name + ' · ' + (row.sku || row.item_code);
        var clearButton = qs('[data-action="clear-override"]');
        clearButton.hidden = row.storage_profile_status !== 'item_override';
        clearButton.dataset.itemId = row.item_id;
        openModal('override');
    }

    function saveOverride(event) {
        event.preventDefault();
        if (!canOverride || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        setBusy(true);
        showFeedback('[data-override-feedback]', 'Saving item override…', '');
        request(root.dataset.overrideSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('override');
            toast('Item storage override saved.', 'success');
            return Promise.all([loadWorkspace(), loadCoverage()]);
        }).catch(function (error) {
            showFeedback('[data-override-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function clearOverride(itemId) {
        if (!canOverride || state.busy || !itemId) return;
        if (!window.confirm('Clear this item-specific override and return to inherited profile resolution?')) return;
        setBusy(true);
        request(root.dataset.overrideClearUrl, { method: 'POST', body: { item_id: itemId } }).then(function () {
            closeModal('override');
            toast('Item override cleared.', 'success');
            return Promise.all([loadWorkspace(), loadCoverage()]);
        }).catch(function (error) {
            showFeedback('[data-override-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function debounce(callback, delay) {
        var timer = null;
        return function () {
            var args = arguments;
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { callback.apply(null, args); }, delay || 280);
        };
    }

    root.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button || !root.contains(button)) return;

        if (button.dataset.tab) {
            setTab(button.dataset.tab);
            return;
        }
        if (button.dataset.closeModal !== undefined) {
            closeModal(button.dataset.closeModal);
            return;
        }
        if (button.dataset.action === 'refresh') {
            Promise.all([loadWorkspace(), loadProfiles(), loadAssignments(), loadCoverage()]).then(function () {
                toast('Storage profile workspace refreshed.', 'success');
            });
            return;
        }
        if (button.dataset.action === 'recommended') {
            createRecommended();
            return;
        }
        if (button.dataset.action === 'add-profile') {
            openProfile(null);
            return;
        }
        if (button.dataset.editProfile) {
            var profile = state.profiles.find(function (row) { return String(row.id) === String(button.dataset.editProfile); });
            if (profile) openProfile(profile);
            return;
        }
        if (button.dataset.profileStatus) {
            changeProfileStatus(button.dataset.profileId, button.dataset.profileStatus);
            return;
        }
        if (button.dataset.action === 'add-assignment') {
            openAssignment(null);
            return;
        }
        if (button.dataset.editAssignment) {
            var assignment = state.assignments.find(function (row) { return String(row.id) === String(button.dataset.editAssignment); });
            if (assignment) openAssignment(assignment);
            return;
        }
        if (button.dataset.assignmentStatus) {
            changeAssignmentStatus(button.dataset.assignmentId, button.dataset.assignmentStatus);
            return;
        }
        if (button.dataset.action === 'preview-assignment') {
            previewAssignment();
            return;
        }
        if (button.dataset.itemOverride) {
            var item = state.coverage.find(function (row) { return String(row.item_id) === String(button.dataset.itemOverride); });
            if (item) openOverride(item);
            return;
        }
        if (button.dataset.action === 'clear-override') {
            clearOverride(button.dataset.itemId);
            return;
        }
        if (button.dataset.pageType) {
            var direction = button.dataset.pageDirection === 'next' ? 1 : -1;
            if (button.dataset.pageType === 'profile') {
                state.profilePage = Math.max(1, state.profilePage + direction);
                loadProfiles();
            } else {
                state.coveragePage = Math.max(1, state.coveragePage + direction);
                loadCoverage();
            }
        }
    });

    qsa('.isp-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                closeModal(backdrop.dataset.modal);
            }
        });
    });

    var profileForm = qs('[data-profile-form]');
    if (profileForm) profileForm.addEventListener('submit', saveProfile);
    var assignmentForm = qs('[data-assignment-form]');
    if (assignmentForm) assignmentForm.addEventListener('submit', saveAssignment);
    var overrideForm = qs('[data-override-form]');
    if (overrideForm) overrideForm.addEventListener('submit', saveOverride);

    var assignmentScope = qs('[data-assignment-scope]');
    if (assignmentScope) assignmentScope.addEventListener('change', function () { updateAssignmentScope(''); });

    var profileSearch = qs('[data-profile-search]');
    if (profileSearch) profileSearch.addEventListener('input', debounce(function () { state.profilePage = 1; loadProfiles(); }, 300));
    var profileStatus = qs('[data-profile-status-filter]');
    if (profileStatus) profileStatus.addEventListener('change', function () { state.profilePage = 1; loadProfiles(); });
    var assignmentSearch = qs('[data-assignment-search]');
    if (assignmentSearch) assignmentSearch.addEventListener('input', debounce(loadAssignments, 300));
    var assignmentScopeFilter = qs('[data-assignment-scope-filter]');
    if (assignmentScopeFilter) assignmentScopeFilter.addEventListener('change', loadAssignments);
    var assignmentStateFilter = qs('[data-assignment-state-filter]');
    if (assignmentStateFilter) assignmentStateFilter.addEventListener('change', loadAssignments);
    var coverageSearch = qs('[data-coverage-search]');
    if (coverageSearch) coverageSearch.addEventListener('input', debounce(function () { state.coveragePage = 1; loadCoverage(); }, 300));
    var coverageStatus = qs('[data-coverage-status-filter]');
    if (coverageStatus) coverageStatus.addEventListener('change', function () { state.coveragePage = 1; loadCoverage(); });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            qsa('.isp-backdrop.is-open').forEach(function (modal) {
                closeModal(modal.dataset.modal);
            });
        }
    });

    Promise.resolve()
        .then(loadWorkspace)
        .then(loadProfiles)
        .catch(function () {})
        .finally(function () { icons(); });
}());

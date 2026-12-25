(function () {
    'use strict';

    var context = window.ProjectManagementContext || {};
    var shell = document.getElementById('pmShell');
    var pageHost = document.getElementById('pmPageHost');
    var globalSearch = document.getElementById('pmGlobalSearch');
    var drawer = document.getElementById('pmDrawer');
    var drawerBackdrop = document.getElementById('pmDrawerBackdrop');
    var modal = document.getElementById('pmModal');
    var modalBackdrop = document.getElementById('pmModalBackdrop');
    var toastHost = document.getElementById('pmToastHost');
    var themeToggle = document.querySelector('[data-pm-theme-toggle]');
    var timePill = document.getElementById('pmTimePill');
    var datePill = document.getElementById('pmDatePill');
    var pageRequestId = 0;
    // Server-rendered title is "<Page> | <Module>"; keep the module half so
    // client-side navigation can rewrite only the page half.
    var moduleTitle = (function () {
        var parts = String(document.title || '').split('|');
        return parts.length > 1 ? parts[parts.length - 1].trim() : 'Project Management';
    }());
    var documentTitleOwned = false;
    var themeChosenThisSession = false;
    // True when the document was served by a dedicated entity route
    // (/project/{id} or /work-item/{id}) rather than the page shell.
    var isDedicatedEntityDocument = !!document.querySelector('[data-pm-project-full-page], [data-pm-work-item-page]');
    var notificationRequestId = 0;
    var notificationPollTimer = null;
    var notificationSummary = { unread: 0, categories: {}, recent: [] };
    var milestonePageState = { items: [], filtered: [], projects: [], selectedId: null };
    var pmsUserPreferences = null;
    var pmsFeatureAvailability = null;
    var modulePermissions = Array.isArray(context.permissions) ? context.permissions.map(function (key) { return String(key || '').trim(); }).filter(Boolean) : [];
    var allowedPages = Array.isArray(context.allowedPages) ? context.allowedPages.map(function (slug) { return String(slug || '').trim(); }).filter(Boolean) : [];
    var navigationGroups = Array.isArray(context.navigationGroups) ? context.navigationGroups : [];
    var actionPermissionMap = {
        'open-new-project': ['project_management.projects.create', 'project_management.projects.manage', 'project_management.admin'],
        'create-project': ['project_management.projects.create', 'project_management.projects.manage', 'project_management.admin'],
        'project-plan-save': ['project_management.projects.update', 'project_management.projects.manage', 'project_management.admin'],
        'project-plan-template-defaults': ['project_management.projects.update', 'project_management.projects.manage', 'project_management.admin'],
        'open-work-item-detail': ['project_management.work_items.view'],
        'open-board': ['project_management.board.view'],
        'open-project-timeline': ['project_management.projects.view', 'project_management.work_items.view', 'project_management.milestones.view', 'project_management.agile.view', 'project_management.releases.view'],
        'open-people': ['project_management.people.view'],
        'profile-settings': ['project_management.settings.view', 'project_management.settings.manage'],
        'create-work-item': ['project_management.work_items.create'],
        'create-work-item-save': ['project_management.work_items.create'],
        'save-work-item-update': ['project_management.work_items.update'],
        'save-work-item-details': ['project_management.work_items.update'],
        'archive-work-item': ['project_management.work_items.update'],
        'add-checklist-row': ['project_management.work_items.update'],
        'add-criteria-row': ['project_management.work_items.update'],
        'add-dod-row': ['project_management.work_items.update'],
        'board-move': ['project_management.board.move'],
        'add-milestone': ['project_management.milestones.manage'],
        'create-milestone-save': ['project_management.milestones.manage'],
        'save-milestone-update': ['project_management.milestones.manage'],
        'create-meeting': ['project_management.meetings.manage'],
        'create-meeting-save': ['project_management.meetings.manage'],
        'add-action-item': ['project_management.meetings.manage'],
        'save-meeting-action': ['project_management.meetings.manage'],
        'edit-meeting-action': ['project_management.meetings.manage'],
        'meeting-action-done': ['project_management.meetings.manage'],
        'meeting-action-reopen': ['project_management.meetings.manage'],
        'convert-action-item': ['project_management.meetings.manage'],
        'log-timesheet': ['project_management.timesheets.log'],
        'save-timesheet': ['project_management.timesheets.log'],
        'add-time-log-inline': ['project_management.timesheets.log'],
        'upload-document': ['project_management.documents.upload'],
        'document-upload-save': ['project_management.documents.upload'],
        'upload-document-version': ['project_management.documents.upload'],
        'document-version-save': ['project_management.documents.upload'],
        'add-attachment-inline': ['project_management.documents.upload'],
        'download-document': ['project_management.documents.view'],
        'add-project-comment': ['project_management.discussions.post'],
        'project-comment-save': ['project_management.discussions.post'],
        'project-comment-inline-save': ['project_management.discussions.post'],
        'project-comment-edit': ['project_management.discussions.post'],
        'project-comment-reply': ['project_management.discussions.post'],
        'project-comment-delete': ['project_management.discussions.post'],
        'add-work-comment-inline': ['project_management.discussions.post'],
        'save-work-comment-inline': ['project_management.discussions.post']
    };

    function hasModulePermission(permissionKeys) {
        var keys = Array.isArray(permissionKeys) ? permissionKeys : [permissionKeys];
        if (modulePermissions.indexOf('*') !== -1) {
            return true;
        }
        return keys.some(function (key) {
            key = String(key || '').trim();
            return key !== '' && modulePermissions.indexOf(key) !== -1;
        });
    }

    function canUseAction(action) {
        var required = actionPermissionMap[String(action || '')];
        return !required || hasModulePermission(required);
    }

    function applyPermissionState(root) {
        root = root || document;
        qsa('[data-pm-action]', root).forEach(function (node) {
            var action = node.getAttribute('data-pm-action') || '';
            if (!canUseAction(action)) {
                node.hidden = true;
                node.setAttribute('aria-hidden', 'true');
                if ('disabled' in node) {
                    node.disabled = true;
                }
            }
        });
    }

    function isFeaturePageEnabled(slug) {
        var featurePageMap = { milestones: 'milestones', meetings: 'meetings', timesheets: 'timesheets', documents: 'documents' };
        var featureKey = featurePageMap[String(slug || '').trim()];
        return !featureKey || !pmsFeatureAvailability || pmsFeatureAvailability[featureKey] !== false;
    }

    function firstAllowedPage() {
        var candidates = allowedPages.length ? allowedPages.slice() : [context.defaultPage || 'dashboard'];
        for (var i = 0; i < candidates.length; i += 1) {
            if (isFeaturePageEnabled(candidates[i])) {
                return candidates[i];
            }
        }
        return '';
    }

    function canOpenPage(slug) {
        slug = String(slug || '').trim();
        var permitted = allowedPages.length === 0 || allowedPages.indexOf(slug) !== -1;
        return permitted && isFeaturePageEnabled(slug);
    }

    function qs(selector, root) {
        return (root || document).querySelector(selector);
    }

    function qsa(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function publicMediaUrl(path) {
        path = String(path || '').trim().replace(/\\/g, '/');
        if (!path) return '';
        if (/^(https?:)?\/\//i.test(path) || path.indexOf('data:') === 0 || path.indexOf('blob:') === 0) return path;
        path = path.replace(/^\/+/, '');
        var siteBase = String(context.siteBaseUrl || '').replace(/\/$/, '');
        var filesBase = String(context.filesBaseUrl || '').replace(/\/$/, '');
        if (path.indexOf('users/') === 0) return (filesBase || (siteBase + '/files')) + '/' + path;
        if (path.indexOf('files/') === 0) return siteBase + '/' + path;
        if (path.indexOf('uploads/') === 0) return siteBase + '/' + path;
        return path;
    }

    function cacheBustMediaUrl(url) {
        url = publicMediaUrl(url);
        if (!url || url.indexOf('data:') === 0 || url.indexOf('blob:') === 0) return url;
        return url + (url.indexOf('?') === -1 ? '?v=' : '&v=') + Date.now();
    }

    function shellInitial(name) {
        var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return 'U';
        return (parts[0].charAt(0) + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : '')).toUpperCase();
    }

    function setTopbarUserAvatar(photo, displayName) {
        var avatar = document.getElementById('pmTopbarUserAvatar');
        if (!avatar) return;
        var initial = shellInitial(displayName || avatar.getAttribute('data-initial') || 'U');
        avatar.setAttribute('data-initial', initial);
        var url = publicMediaUrl(photo);
        if (!url) {
            avatar.innerHTML = '<span class="pm-profile-avatar-initial">' + escapeHtml(initial) + '</span>';
            return;
        }
        avatar.innerHTML = '<img src="' + escapeHtml(cacheBustMediaUrl(url)) + '" alt="' + escapeHtml(displayName || 'User') + ' profile photo">';
        var img = avatar.querySelector('img');
        if (img) img.addEventListener('error', function () {
            avatar.innerHTML = '<span class="pm-profile-avatar-initial">' + escapeHtml(initial) + '</span>';
        }, { once: true });
    }

    function updateShellUser(profile) {
        profile = profile || {};
        var name = String(profile.display_name || profile.name || context.userDisplayName || '').trim();
        var photo = profile.profile_photo_url || profile.profile_photo_path || profile.photo_url || profile.avatar_url || '';
        var nameEl = document.getElementById('pmTopbarUserName');
        if (name && nameEl) nameEl.textContent = name;
        setTopbarUserAvatar(photo || context.userPhotoUrl || '', name || (nameEl ? nameEl.textContent : 'User'));
        if (name) context.userDisplayName = name;
        if (photo) context.userPhotoUrl = publicMediaUrl(photo);
    }

    function setSidebarCompanyLogo(logo, companyName) {
        var mark = document.getElementById('pmSidebarCompanyLogo');
        if (!mark) return;
        var url = publicMediaUrl(logo);
        if (!url) {
            mark.innerHTML = '<i data-lucide="folder-kanban"></i>';
            initLucide();
            return;
        }
        mark.innerHTML = '<img src="' + escapeHtml(cacheBustMediaUrl(url)) + '" alt="' + escapeHtml(companyName || 'Company') + ' logo">';
        var img = mark.querySelector('img');
        if (img) img.addEventListener('error', function () {
            mark.innerHTML = '<i data-lucide="folder-kanban"></i>';
            initLucide();
        }, { once: true });
    }

    function updateShellCompany(company) {
        company = company || {};
        var name = String(company.brand_name || company.name || context.companyName || '').trim();
        var code = String(company.brand_code || company.code || context.companyCode || '').trim();
        var logo = company.logo_url || company.logo_path || context.companyLogoUrl || '';
        var nameEl = document.getElementById('pmSidebarCompanyName');
        var codeEl = document.getElementById('pmSidebarCompanyCode');
        if (nameEl) nameEl.textContent = name || 'Project Management';
        if (codeEl) codeEl.textContent = code || 'Project Management';
        setSidebarCompanyLogo(logo, name || 'Company');
        if (name) context.companyName = name;
        if (code) context.companyCode = code;
        if (logo) context.companyLogoUrl = publicMediaUrl(logo);
    }

    function hydrateShellIdentityFallbacks() {
        var userAvatar = document.getElementById('pmTopbarUserAvatar');
        var userImg = userAvatar ? userAvatar.querySelector('img') : null;
        if (userImg) {
            var fallbackUser = function () { setTopbarUserAvatar('', context.userDisplayName || 'User'); };
            userImg.addEventListener('error', fallbackUser, { once: true });
            if (userImg.complete && !userImg.naturalWidth) fallbackUser();
        }
        var companyMark = document.getElementById('pmSidebarCompanyLogo');
        var companyImg = companyMark ? companyMark.querySelector('img') : null;
        if (companyImg) {
            var fallbackCompany = function () { setSidebarCompanyLogo('', context.companyName || 'Company'); };
            companyImg.addEventListener('error', fallbackCompany, { once: true });
            if (companyImg.complete && !companyImg.naturalWidth) fallbackCompany();
        }
    }

    function customFieldCurrentValue(field, contextData) {
        field = field || {};
        contextData = contextData || {};
        var id = String(field.id || '');
        if (contextData.values && Object.prototype.hasOwnProperty.call(contextData.values, id)) return contextData.values[id];
        if (Object.prototype.hasOwnProperty.call(field, 'value')) return field.value;
        if (Object.prototype.hasOwnProperty.call(field, 'default_value')) return field.default_value;
        return '';
    }

    function customFieldDateTimeLocal(value) {
        value = String(value == null ? '' : value).trim();
        if (!value) return '';
        return value.replace(' ', 'T').slice(0, 16);
    }

    function customFieldOptions(field) {
        return Array.isArray(field && field.options) ? field.options.filter(function (option) {
            return Number(option && option.is_active == null ? 1 : option.is_active) === 1;
        }) : [];
    }

    function customFieldControlHtml(field, contextData, disabled) {
        field = field || {};
        contextData = contextData || {};
        var id = String(field.id || '');
        var type = String(field.field_type || field.type || 'text').toLowerCase();
        var value = customFieldCurrentValue(field, contextData);
        var isReadOnlyField = !!field.read_only || !!field.archived;
        var isDisabled = !!disabled || isReadOnlyField;
        var attr = ' data-pm-custom-field-id="' + escapeHtml(id) + '" data-pm-custom-field-type="' + escapeHtml(type) + '"' + (isReadOnlyField ? ' data-pm-custom-field-readonly="1"' : '') + (isDisabled ? ' disabled' : '');
        var required = Number(field.is_required || field.required || 0) === 1;
        var options = customFieldOptions(field);
        var lookup = contextData.lookup && typeof contextData.lookup === 'object' ? contextData.lookup : {};
        if (type === 'textarea') return '<textarea rows="3"' + attr + '>' + escapeHtml(value == null ? '' : value) + '</textarea>';
        if (type === 'number') return '<input type="number" step="1" value="' + escapeHtml(value == null ? '' : value) + '"' + attr + '>';
        if (type === 'decimal') return '<input type="number" step="any" value="' + escapeHtml(value == null ? '' : value) + '"' + attr + '>';
        if (type === 'date') return '<input type="date" value="' + escapeHtml(value == null ? '' : value) + '"' + attr + '>';
        if (type === 'datetime') return '<input type="datetime-local" value="' + escapeHtml(customFieldDateTimeLocal(value)) + '"' + attr + '>';
        if (type === 'boolean') {
            return '<select' + attr + '><option value="">' + (required ? 'Select Yes / No' : 'Not set') + '</option><option value="1"' + (String(value) === '1' || value === true ? ' selected' : '') + '>Yes</option><option value="0"' + (String(value) === '0' || value === false ? ' selected' : '') + '>No</option></select>';
        }
        if (type === 'select') {
            return '<select' + attr + '><option value="">' + (required ? 'Select an option' : 'Not set') + '</option>' + options.map(function (option) {
                var optionValue = option.value == null ? option.option_value : option.value;
                var optionLabel = option.label == null ? option.option_label : option.label;
                return '<option value="' + escapeHtml(optionValue) + '"' + (String(value == null ? '' : value) === String(optionValue) ? ' selected' : '') + '>' + escapeHtml(optionLabel || optionValue) + '</option>';
            }).join('') + '</select>';
        }
        if (type === 'multi_select') {
            var selected = Array.isArray(value) ? value.map(String) : (value ? String(value).split(/\s*,\s*/) : []);
            return '<select multiple size="' + Math.max(3, Math.min(6, options.length || 3)) + '"' + attr + '>' + options.map(function (option) {
                var optionValue = option.value == null ? option.option_value : option.value;
                var optionLabel = option.label == null ? option.option_label : option.label;
                return '<option value="' + escapeHtml(optionValue) + '"' + (selected.indexOf(String(optionValue)) !== -1 ? ' selected' : '') + '>' + escapeHtml(optionLabel || optionValue) + '</option>';
            }).join('') + '</select>';
        }
        if (type === 'user') {
            return '<select' + attr + '><option value="">' + (required ? 'Select ERP user' : 'Not set') + '</option>' + (Array.isArray(lookup.users) ? lookup.users : []).map(function (user) {
                var meta = [user.department || '', user.designation || ''].filter(Boolean).join(' · ');
                return '<option value="' + escapeHtml(user.id || '') + '"' + (String(value || '') === String(user.id || '') ? ' selected' : '') + '>' + escapeHtml((user.label || 'ERP User') + (meta ? ' — ' + meta : '')) + '</option>';
            }).join('') + '</select>';
        }
        if (type === 'team') {
            return '<select' + attr + '><option value="">' + (required ? 'Select Team' : 'Not set') + '</option>' + (Array.isArray(lookup.teams) ? lookup.teams : []).map(function (team) {
                return '<option value="' + escapeHtml(team.id || '') + '"' + (String(value || '') === String(team.id || '') ? ' selected' : '') + '>' + escapeHtml((team.label || 'Team') + (team.code ? ' · ' + team.code : '')) + '</option>';
            }).join('') + '</select>';
        }
        var inputType = type === 'email' ? 'email' : (type === 'url' ? 'url' : 'text');
        return '<input type="' + inputType + '" value="' + escapeHtml(value == null ? '' : value) + '"' + attr + '>';
    }

    function customFieldsSectionHtml(contextData, disabled, options) {
        contextData = contextData && typeof contextData === 'object' ? contextData : {};
        options = options || {};
        if (contextData.schema_error) {
            return '<div class="pm-ui-note"><strong>Custom fields unavailable</strong><span>' + escapeHtml(contextData.schema_error) + '</span></div>';
        }
        var fields = Array.isArray(contextData.fields) ? contextData.fields : [];
        if (!fields.length) return options.showEmpty ? '<div class="pm-ui-note"><span>No custom fields apply here.</span></div>' : '';
        return '<div class="pm-custom-fields-section" data-pm-custom-fields-section>' + (options.title ? '<div class="pm-ui-section-title"><strong>' + escapeHtml(options.title) + '</strong></div>' : '') + '<div class="pm-drawer-grid-2">' + fields.map(function (field) {
            var required = Number(field.is_required || field.required || 0) === 1;
            var scope = Number(field.project_id || 0) > 0 ? 'Project field' : 'Company field';
            var archived = !!field.archived || Number(field.is_active == null ? 1 : field.is_active) !== 1;
            return '<div class="pm-field' + (String(field.field_type || field.type || '') === 'textarea' ? ' pm-field-full' : '') + '"><label>' + escapeHtml(field.label || field.field_key || 'Custom field') + (required ? ' *' : '') + '</label>' + customFieldControlHtml(field, contextData, disabled) + '<small class="pm-field-hint">' + escapeHtml((field.help_text ? field.help_text + ' · ' : '') + scope + (archived ? ' · Archived (read-only)' : '')) + '</small></div>';
        }).join('') + '</div></div>';
    }

    function collectCustomFieldValues(root) {
        var values = {};
        qsa('[data-pm-custom-field-id]', root || document).forEach(function (node) {
            if (node.disabled || node.getAttribute('data-pm-custom-field-readonly') === '1') return;
            var id = String(node.getAttribute('data-pm-custom-field-id') || '');
            if (!id) return;
            var type = String(node.getAttribute('data-pm-custom-field-type') || 'text').toLowerCase();
            var value;
            if (type === 'multi_select') value = Array.prototype.slice.call(node.options || []).filter(function (option) { return option.selected; }).map(function (option) { return option.value; });
            else if (type === 'boolean') value = node.value === '' ? '' : (node.value === '1' ? 1 : 0);
            else value = node.value;
            values[id] = value;
        });
        return values;
    }

    function customFieldDefinitionOptionsText(field) {
        return customFieldOptions(field).map(function (option) { return option.label || option.value || ''; }).filter(Boolean).join('\n');
    }

    function customFieldDefinitionDefaultText(field) {
        var value = field && Object.prototype.hasOwnProperty.call(field, 'default_value') ? field.default_value : '';
        return Array.isArray(value) ? value.join(', ') : (value == null ? '' : String(value));
    }

    function initLucide() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function currentQueryString() {
        return window.location.search || '';
    }

    function getHashPage() {
        var hash = (window.location.hash || '').replace('#', '').trim();
        return hash || (context.defaultPage || 'dashboard');
    }

    function setActivePage(slug) {
        if (!slug) {
            slug = 'dashboard';
        }

        if (shell) {
            shell.setAttribute('data-pm-active-page', slug);
            shell.classList.remove('pm-sidebar-open');
        }

        // Only sidebar navigation links carry the active state. `data-pm-page`
        // is also used by ordinary in-page buttons (dashboard metric tiles, the
        // notification dropdown's "Open Inbox"), which must not render as the
        // selected navigation item.
        qsa('.pm-nav-link[data-pm-page]').forEach(function (link) {
            var target = String(link.getAttribute('data-pm-page') || '');
            var grouped = String(link.getAttribute('data-pm-nav-pages') || '')
                .split(',')
                .map(function (value) { return value.trim(); })
                .filter(Boolean);
            var active = grouped.length ? grouped.indexOf(slug) !== -1 : target === slug;
            link.classList.toggle('pm-is-active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        qsa('[data-pm-workspace-page]').forEach(function (link) {
            var active = String(link.getAttribute('data-pm-workspace-page') || '') === slug;
            link.classList.toggle('pm-is-active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        if (pageHost) {
            pageHost.classList.toggle('pm-is-wide', slug === 'board');
        }

        // The server already rendered an accurate title for the first page —
        // including the detail-page titles, which have no nav label — so only
        // take over once client-side navigation begins.
        if (documentTitleOwned) {
            setDocumentTitle(pageLabelForSlug(slug));
        }
        documentTitleOwned = true;
    }

    /**
     * Pages are swapped without a document load, so the title the server
     * rendered would otherwise describe the landing page for the whole session.
     */
    function setDocumentTitle(label) {
        label = String(label || '').trim();
        if (!label) return;
        document.title = label + ' | ' + moduleTitle;
    }

    function pageLabelForSlug(slug) {
        slug = String(slug || '').trim();
        if (!slug) return '';

        for (var i = 0; i < navigationGroups.length; i += 1) {
            var group = navigationGroups[i] || {};
            var children = Array.isArray(group.children) ? group.children : [];
            for (var j = 0; j < children.length; j += 1) {
                if (String((children[j] || {}).slug || '') === slug) {
                    return String((children[j] || {}).label || '') || group.label || slug;
                }
            }
            if (String(group.slug || '') === slug) {
                return String(group.label || '') || slug;
            }
        }

        var link = qs('.pm-nav-link[data-pm-page="' + slug.replace(/"/g, '') + '"]');
        if (link) {
            var text = String(link.textContent || '').trim();
            if (text) return text;
        }

        return slug.replace(/[-_]+/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    function navigationGroupForPage(slug) {
        slug = String(slug || '').trim();
        for (var i = 0; i < navigationGroups.length; i += 1) {
            var group = navigationGroups[i] || {};
            var children = Array.isArray(group.children) ? group.children : [];
            for (var j = 0; j < children.length; j += 1) {
                if (String(children[j].slug || '') === slug) {
                    return group;
                }
            }
        }
        return null;
    }

    function renderWorkspaceNavigation(slug) {
        if (!pageHost) return;
        var existing = qs('[data-pm-workspace-switcher]', pageHost);
        if (existing && existing.parentNode) existing.parentNode.removeChild(existing);

        // Dedicated entity pages own their local navigation. Do not prepend the
        // parent Work workspace switcher (My Work / All Work / Board) above a
        // focused Work Item page; it wastes vertical space and duplicates the
        // Work Item's own breadcrumb/subpage navigation.
        var isDedicatedWorkItem = !!qs('[data-pm-work-item-page]', pageHost);
        pageHost.classList.toggle('pm-work-item-host', isDedicatedWorkItem);
        var main = pageHost.closest ? pageHost.closest('.pm-main') : null;
        if (main) main.classList.toggle('pm-work-item-main', isDedicatedWorkItem);
        var ownsWorkNavigation = ['my-project-work', 'work-items', 'board'].indexOf(String(slug || '')) !== -1;
        if (isDedicatedWorkItem || ownsWorkNavigation) {
            initLucide();
            return;
        }

        var group = navigationGroupForPage(slug);
        var children = group && Array.isArray(group.children) ? group.children.filter(function (child) {
            return canOpenPage(String((child || {}).slug || ''));
        }) : [];
        if (!group || children.length <= 1) return;

        var nav = document.createElement('div');
        nav.className = 'pm-workspace-switcher';
        nav.setAttribute('data-pm-workspace-switcher', '1');
        nav.innerHTML = '' +
            '<div class="pm-workspace-switcher-label">' +
                '<span>' + escapeHtml(group.label || 'Workspace') + '</span>' +
                '<small>Switch view</small>' +
            '</div>' +
            '<nav class="pm-workspace-switcher-tabs" aria-label="' + escapeHtml(group.label || 'Workspace') + ' views">' +
                children.map(function (child) {
                    var childSlug = String(child.slug || '');
                    var active = childSlug === slug;
                    return '<button class="pm-workspace-switcher-tab' + (active ? ' pm-is-active' : '') + '" type="button" data-pm-page="' + escapeHtml(childSlug) + '" data-pm-workspace-page="' + escapeHtml(childSlug) + '"' + (active ? ' aria-current="page"' : '') + '>' +
                        '<i data-lucide="' + escapeHtml(child.icon || 'circle') + '"></i>' +
                        '<span>' + escapeHtml(child.label || childSlug) + '</span>' +
                    '</button>';
                }).join('') +
            '</nav>';
        pageHost.insertBefore(nav, pageHost.firstChild);
        initLucide();
    }

    function showPageLoading() {
        if (!pageHost) {
            return;
        }

        pageHost.setAttribute('aria-busy', 'true');
        pageHost.innerHTML = '' +
            '<section class="pm-page-loading" role="status" aria-live="polite">' +
                '<div class="pm-page-loading-box">' +
                    '<div class="pm-spinner" aria-hidden="true"></div>' +
                    '<strong>Loading Project Management page</strong>' +
                    '<span>Loading the latest workspace data.</span>' +
                '</div>' +
            '</section>';
    }

    function showPageError(message, status) {
        if (!pageHost) {
            return;
        }

        var forbidden = Number(status || 0) === 403;
        var unauthorized = Number(status || 0) === 401;
        var fallback = firstAllowedPage();
        var badge = forbidden ? 'Access denied' : (unauthorized ? 'Session required' : 'Page request failed' + (status ? ' · ' + escapeHtml(status) : ''));
        var heading = forbidden ? 'You do not have access to this PMS page' : (unauthorized ? 'Your PMS session is no longer available' : 'Unable to load this page');
        var defaultMessage = forbidden
            ? 'Your ERP module permissions do not allow this page.'
            : (unauthorized ? 'Open Project Management again from the ERP launcher.' : 'The requested PMS page could not be loaded.');

        pageHost.setAttribute('aria-busy', 'false');
        pageHost.innerHTML = '' +
            '<section class="pm-page-error" role="alert">' +
                '<div class="pm-page-error-box">' +
                    '<span class="pm-status-chip pm-status-failed">' + badge + '</span>' +
                    '<h2 class="pm-page-heading">' + escapeHtml(heading) + '</h2>' +
                    '<p class="pm-page-subtitle">' + escapeHtml(message || defaultMessage) + '</p>' +
                    (fallback ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-page="' + escapeHtml(fallback) + '">Open permitted workspace</button>' : '') +
                '</div>' +
            '</section>';
        initLucide();
    }

    var initialPageBootstrapped = false;
    var pageTeardowns = [];

    /**
     * Pages are swapped by replacing pageHost.innerHTML, which destroys the DOM
     * but leaves the previous inline script's timers and document/window
     * listeners alive. A page that starts a poller or binds a global listener
     * must register a teardown here so repeated navigation cannot accumulate
     * duplicate pollers/handlers.
     */
    function registerPageTeardown(fn) {
        if (typeof fn === 'function') {
            pageTeardowns.push(fn);
        }
    }

    function runPageTeardowns() {
        var pending = pageTeardowns;
        pageTeardowns = [];
        pending.forEach(function (fn) {
            try {
                fn();
            } catch (error) {
                if (window.console && console.warn) {
                    console.warn('PMS page teardown failed.', error);
                }
            }
        });
    }

    function executeInlineScripts(root) {
        qsa('script', root).forEach(function (oldScript) {
            var newScript = document.createElement('script');

            Array.prototype.slice.call(oldScript.attributes).forEach(function (attr) {
                newScript.setAttribute(attr.name, attr.value);
            });

            newScript.text = oldScript.text || oldScript.textContent || oldScript.innerHTML || '';
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    }

    /**
     * Re-run the inline scripts of the server-rendered first page.
     *
     * Page scripts guard on `window.ProjectManagement` and return early when it
     * is missing, so their first (pre-bundle) execution is a no-op and this
     * second execution is their only real one. Pages that intentionally run
     * without the shell API guard against double-binding themselves.
     */
    function bootstrapInitialPage() {
        if (!pageHost || initialPageBootstrapped) {
            return;
        }
        initialPageBootstrapped = true;
        executeInlineScripts(pageHost);
    }

    function applySearch() {
        // Phase 14H: the top-bar field is now true PMS Global Search.
        // Page-local filtering is handled only by applyPageLocalFilters().
        return;
    }

    function loadPage(slug, updateHash) {
        slug = slug || 'dashboard';
        // Every path below replaces the page host, so the outgoing page must
        // release its timers and global listeners before anything else runs.
        runPageTeardowns();
        if (!canOpenPage(slug)) {
            showPageError('Your ERP role does not permit access to this Project Management page.', 403);
            return Promise.resolve();
        }
        var requestId = ++pageRequestId;
        var pageUrl = (context.pageUrl || '').replace(/\/$/, '') + '/' + encodeURIComponent(slug) + currentQueryString();

        setActivePage(slug);
        showPageLoading();

        return fetch(pageUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.text().then(function (html) {
                    if (!response.ok) {
                        var message = String(html || '').trim();
                        try {
                            var payload = JSON.parse(message);
                            message = payload && payload.message ? payload.message : message;
                        } catch (ignore) {
                            // HTML/plain-text errors are shown as returned by the server.
                        }
                        var error = new Error(message || 'PMS page request failed.');
                        error.status = response.status;
                        throw error;
                    }
                    return html;
                });
            })
            .then(function (html) {
                if (requestId !== pageRequestId || !pageHost) {
                    return;
                }

                pageHost.innerHTML = html;
                pageHost.setAttribute('aria-busy', 'false');
                pageHost.classList.toggle('pm-is-wide', slug === 'board');
                renderWorkspaceNavigation(slug);
                executeInlineScripts(pageHost);
                applyPermissionState(pageHost);
                initLucide();
                applySearch();
                syncPageData(slug);
                applyUserPagePreferences(slug);
                initSavedViewsForPage(slug);
                maybeOpenDeepLinkedDiscussion(slug);
                maybeOpenMessageDeepLink(slug);
                maybeOpenWorkItemDeepLink(slug);
                maybeOpenSearchEntityDeepLink(slug);
                consumeOneShotDeepLinkParams();

                if (updateHash && window.location.hash !== '#' + slug) {
                    if (window.history && typeof window.history.pushState === 'function') {
                        window.history.pushState({ pmPage: slug }, '', window.location.pathname + window.location.search + '#' + slug);
                    } else {
                        window.location.hash = slug;
                    }
                }
            })
            .catch(function (error) {
                if (requestId !== pageRequestId) {
                    return;
                }

                showPageError(error.message || 'The requested PMS page could not be loaded.', error.status || '');
            });
    }

    function notificationIcon(category) {
        category = String(category || 'updates');
        if (category === 'mentions') return 'at-sign';
        if (category === 'messages') return 'messages-square';
        if (category === 'assignments') return 'clipboard-check';
        if (category === 'reviews') return 'badge-check';
        return 'bell';
    }

    function relativeNotificationTime(value) {
        if (!value) return '';
        var date = new Date(String(value).replace(' ', 'T'));
        if (isNaN(date.getTime())) return String(value);
        var seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (seconds < 60) return 'now';
        if (seconds < 3600) return Math.floor(seconds / 60) + 'm';
        if (seconds < 86400) return Math.floor(seconds / 3600) + 'h';
        if (seconds < 604800) return Math.floor(seconds / 86400) + 'd';
        return date.toLocaleDateString();
    }

    function renderTopbarNotifications(data) {
        notificationSummary = data || { unread: 0, categories: {}, recent: [] };
        var countNode = qs('[data-pm-notification-count]');
        var listNode = qs('[data-pm-notification-list]');
        var unread = Math.max(0, Number(notificationSummary.unread || 0));
        if (countNode) {
            countNode.textContent = unread > 99 ? '99+' : String(unread);
            countNode.hidden = unread <= 0;
        }
        if (!listNode) return;
        var rows = Array.isArray(notificationSummary.recent) ? notificationSummary.recent : [];
        if (!rows.length) {
            listNode.innerHTML = '<div class="pm-notification-item pm-notification-empty" role="status"><span class="pm-notification-icon"><i data-lucide="bell-off"></i></span><span class="pm-notification-body"><strong>No unread PMS notifications</strong><span>Your Inbox is clear.</span></span></div>';
        } else {
            listNode.innerHTML = rows.map(function (n) {
                return '<button class="pm-notification-item is-unread" type="button" data-pm-notification-open data-pm-notification="' + encodeURIComponent(JSON.stringify(n)) + '">' +
                    '<span class="pm-notification-icon"><i data-lucide="' + notificationIcon(n.category) + '"></i></span>' +
                    '<span class="pm-notification-body"><strong>' + escapeHtml(n.title || 'PMS update') + '</strong>' +
                    (n.body ? '<span>' + escapeHtml(n.body) + '</span>' : '') +
                    '<span class="pm-notification-time">' + escapeHtml(relativeNotificationTime(n.created_at)) + '</span></span></button>';
            }).join('');
        }
        initLucide();
    }

    function refreshNotifications(showErrors) {
        var requestId = ++notificationRequestId;
        return apiGet('notifications/summary').then(function (data) {
            if (requestId !== notificationRequestId) return data;
            renderTopbarNotifications(data || {});
            return data;
        }).catch(function (error) {
            if (showErrors) showToast('Notifications unavailable', error.message || 'Unable to load PMS notifications.', 'danger');
            return null;
        });
    }

    /**
     * The unread badge was previously only fetched at shell init and when the
     * bell was opened, so a session left open all day never saw a new mention
     * or assignment appear. Poll on a slow interval, and never while the tab is
     * hidden so a backgrounded tab costs nothing.
     */
    function startNotificationPolling() {
        if (notificationPollTimer) {
            window.clearInterval(notificationPollTimer);
        }
        notificationPollTimer = window.setInterval(function () {
            if (document.hidden) return;
            refreshNotifications(false);
        }, 90000);
    }

    function notificationTargetUrl(notification) {
        notification = notification || {};
        var page = String(notification.target_page || 'dashboard');
        var mode = String(notification.target_mode || 'page');
        if (mode === 'work_item' && Number(notification.context_id || 0) > 0) {
            return workItemFullPageUrl(Number(notification.context_id));
        }
        var url = new URL(window.location.href);
        ['pm_context_type','pm_context_id','pm_context_project_id','pm_comment_id','pm_message_thread_id','pm_message_id','pm_work_item_id'].forEach(function (key) {
            url.searchParams.delete(key);
        });
        if (mode === 'discussion' && notification.context_type && notification.context_id) {
            url.searchParams.set('pm_context_type', String(notification.context_type));
            url.searchParams.set('pm_context_id', String(notification.context_id));
            if (notification.project_id) url.searchParams.set('pm_context_project_id', String(notification.project_id));
            if (notification.context_sub_id) url.searchParams.set('pm_comment_id', String(notification.context_sub_id));
        } else if (mode === 'message_thread' && notification.context_id) {
            url.searchParams.set('pm_message_thread_id', String(notification.context_id));
            if (notification.context_sub_id) url.searchParams.set('pm_message_id', String(notification.context_sub_id));
        } else if (mode === 'work_item' && notification.context_id) {
            url.searchParams.set('pm_work_item_id', String(notification.context_id));
        }
        url.hash = page;
        return url.toString();
    }

    function openNotification(notification) {
        notification = notification || {};
        var id = Number(notification.id || 0);
        var go = function () { window.location.href = notificationTargetUrl(notification); };
        if (id <= 0 || Number(notification.is_read || 0) === 1) {
            go();
            return;
        }
        apiPost('notifications/read/' + encodeURIComponent(id), {}).then(function () {
            refreshNotifications(false);
            go();
        }).catch(function () { go(); });
    }

    function maybeOpenMessageDeepLink(slug) {
        if (slug !== 'messages' || typeof URLSearchParams === 'undefined') return;
        var params = new URLSearchParams(window.location.search || '');
        var threadId = Number(params.get('pm_message_thread_id') || 0);
        var messageId = Number(params.get('pm_message_id') || 0);
        // The Messages page bootstrap reads the same parameters itself. Opening
        // here as well issued a second thread GET, which also marks the thread read.
        if (window.PMSMessagesPage && window.PMSMessagesPage.handlesDeepLink) {
            return;
        }
        if (threadId > 0 && window.PMSMessagesPage && typeof window.PMSMessagesPage.openThread === 'function') {
            window.PMSMessagesPage.openThread(threadId, false, messageId);
        }
    }

    function maybeOpenWorkItemDeepLink(slug) {
        if (slug !== 'work-items' || typeof URLSearchParams === 'undefined') return;
        var params = new URLSearchParams(window.location.search || '');
        var workItemId = Number(params.get('pm_work_item_id') || 0);
        if (workItemId > 0) {
            window.setTimeout(function () { openWorkItemDetail(workItemId); }, 0);
        }
    }

    var lastSearchEntityDeepLink = '';

    function clearSearchDeepLinkParams(url) {
        [
            'pm_context_type','pm_context_id','pm_context_project_id','pm_context_target_page','pm_comment_id',
            'pm_message_thread_id','pm_message_id','pm_work_item_id','pm_milestone_id','pm_meeting_id',
            'pm_meeting_action_id','pm_document_id','pm_timesheet_id','pm_sprint_id','pm_release_id','pm_project_panel',
            'pm_timeline_project_id','pm_timeline_zoom','pm_timeline_anchor','pm_board_project_id'
        ].forEach(function (key) { url.searchParams.delete(key); });
    }

    /**
     * Deep-link parameters describe a single "open this thing" instruction, but
     * they used to stay in the address bar for the rest of the session while
     * every page fetch forwarded the whole query string. The result was that one
     * notification link made every later visit to that page re-open the same
     * record — and for Messages, re-mark the thread as read. Consume them once
     * the openers have acted on them.
     *
     * Only genuinely one-shot keys are consumed here. Page-scoped view state
     * (timeline zoom, board project, project panel, sprint/release focus) is
     * read asynchronously by the page itself and is left alone.
     */
    function consumeOneShotDeepLinkParams() {
        if (typeof URLSearchParams === 'undefined' || !window.history || typeof window.history.replaceState !== 'function') {
            return;
        }

        var url = new URL(window.location.href);
        var before = url.search;
        [
            'pm_context_type', 'pm_context_id', 'pm_context_project_id', 'pm_context_target_page', 'pm_comment_id',
            'pm_message_thread_id', 'pm_message_id', 'pm_work_item_id', 'pm_milestone_id', 'pm_meeting_id',
            'pm_meeting_action_id', 'pm_document_id', 'pm_timesheet_id'
        ].forEach(function (key) { url.searchParams.delete(key); });

        if (url.search !== before) {
            window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
        }
    }

    function openGlobalSearchPage(query) {
        query = String(query || '').trim();
        var url = new URL(window.location.href);
        clearSearchDeepLinkParams(url);
        if (query) url.searchParams.set('pm_search_q', query); else url.searchParams.delete('pm_search_q');
        url.searchParams.delete('pm_search_type');
        url.searchParams.delete('pm_search_page');
        url.hash = 'search';
        if (window.history && typeof window.history.pushState === 'function') {
            window.history.pushState({ pmPage: 'search' }, '', url.pathname + url.search + url.hash);
            loadPage('search', false);
        } else {
            window.location.href = url.toString();
        }
    }

    function openSearchResult(target) {
        target = target && typeof target === 'object' ? target : {};
        var mode = String(target.mode || 'shell');
        var page = String(target.page || 'projects');
        var projectId = Number(target.project_id || 0);
        var params = target.params && typeof target.params === 'object' ? target.params : {};
        var targetWorkItemId = Number(params.pm_work_item_id || target.work_item_id || (mode === 'work_item' ? target.context_id : 0) || 0);
        if (targetWorkItemId > 0) {
            window.location.href = workItemFullPageUrl(targetWorkItemId);
            return;
        }
        if (mode === 'project' && projectId > 0) {
            var projectUrl = new URL(projectFullPageUrl(projectId), window.location.origin);
            Object.keys(params).forEach(function (key) {
                var value = params[key];
                if (value !== null && value !== undefined && String(value) !== '') projectUrl.searchParams.set(key, String(value));
            });
            window.location.href = projectUrl.toString();
            return;
        }
        if (!canOpenPage(page)) {
            showToast('Search result unavailable', 'Your ERP/PMS permissions no longer allow this destination.', 'warning');
            return;
        }
        var url = new URL(window.location.href);
        clearSearchDeepLinkParams(url);
        url.searchParams.delete('pm_search_q');
        url.searchParams.delete('pm_search_type');
        url.searchParams.delete('pm_search_page');
        Object.keys(params).forEach(function (key) {
            var value = params[key];
            if (value !== null && value !== undefined && String(value) !== '') url.searchParams.set(key, String(value));
        });
        url.hash = page;
        lastSearchEntityDeepLink = '';
        if (window.history && typeof window.history.pushState === 'function') {
            window.history.pushState({ pmPage: page }, '', url.pathname + url.search + url.hash);
            loadPage(page, false);
        } else {
            window.location.href = url.toString();
        }
    }

    function maybeOpenSearchEntityDeepLink(slug) {
        if (typeof URLSearchParams === 'undefined') return;
        var params = new URLSearchParams(window.location.search || '');
        var milestoneId = Number(params.get('pm_milestone_id') || 0);
        var meetingId = Number(params.get('pm_meeting_id') || 0);
        var actionId = Number(params.get('pm_meeting_action_id') || 0);
        var key = [slug, milestoneId, meetingId, actionId].join(':');
        if (key === lastSearchEntityDeepLink) return;
        if (slug === 'milestones' && milestoneId > 0) {
            lastSearchEntityDeepLink = key;
            window.setTimeout(function () {
                var source = document.createElement('button');
                source.setAttribute('data-milestone-id', String(milestoneId));
                openMilestoneDetail(source);
            }, 0);
            return;
        }
        if (slug === 'meetings' && meetingId > 0) {
            lastSearchEntityDeepLink = key;
            window.setTimeout(function () {
                var source = document.createElement('button');
                source.setAttribute('data-meeting-id', String(meetingId));
                openMeetingDetailDrawer(source);
            }, 0);
        }
    }

    function savedViewFilterMap(pageKey) {
        if (pageKey === 'projects') {
            return {
                'project-text':'project-text','project-template':'project-template','project-status':'project-status',
                'project-owner':'project-owner','project-priority':'project-priority','project-health':'project-health'
            };
        }
        if (pageKey === 'work-items') {
            return {
                'work-text':'work-text','work-project':'work-project','work-type':'work-type',
                'work-status':'work-status','work-priority':'work-priority','work-owner':'work-owner'
            };
        }
        return {};
    }

    function captureSavedView(pageKey, root) {
        var filters = {};
        if (pageKey === 'projects' || pageKey === 'work-items') {
            var map = savedViewFilterMap(pageKey);
            Object.keys(map).forEach(function (key) {
                var node = qs('[data-pm-local-filter="' + map[key] + '"]', root);
                filters[key] = node ? String(node.value || '') : '';
            });
            var group = pageKey === 'projects' ? 'project-view' : 'work-view';
            var active = qs('[data-pm-local-tab="' + group + '"].pm-is-active', root);
            return { filters: filters, sort: {}, layout_key: active ? String(active.getAttribute('data-pm-target') || '') : '' };
        }
        if (pageKey === 'board') {
            var project = qs('[data-board-project]', root), owner = qs('[data-board-owner]', root), priority = qs('[data-board-priority]', root), search = qs('[data-board-search]', root);
            filters = { project: project ? String(project.value || '') : '', owner: owner ? String(owner.value || '') : '', priority: priority ? String(priority.value || '') : '', search: search ? String(search.value || '') : '' };
            var boardActive = qs('[data-board-view-switch].pm-is-active', root);
            return { filters: filters, sort: {}, layout_key: boardActive ? String(boardActive.getAttribute('data-board-view-switch') || 'kanban') : 'kanban' };
        }
        return { filters: {}, sort: {}, layout_key: '' };
    }

    function applySavedViewToPage(pageKey, root, view) {
        view = view || {};
        var filters = view.filters || {};
        if (pageKey === 'projects' || pageKey === 'work-items') {
            var map = savedViewFilterMap(pageKey);
            var applyValues = function () {
                Object.keys(map).forEach(function (key) {
                    var node = qs('[data-pm-local-filter="' + map[key] + '"]', root);
                    if (node) node.value = filters[key] !== undefined ? String(filters[key] || '') : '';
                });
                if (view.layout_key) {
                    var group = pageKey === 'projects' ? 'project-view' : 'work-view';
                    var tab = qs('[data-pm-local-tab="' + group + '"][data-pm-target="' + String(view.layout_key).replace(/"/g, '\\"') + '"]', root);
                    if (tab) switchLocalTab(tab);
                }
                applyPageLocalFilters(root);
            };
            applyValues();
            // Project/assignee options can arrive just after the page shell.
            window.setTimeout(applyValues, 250);
            return;
        }
        if (pageKey === 'board') {
            root.dispatchEvent(new CustomEvent('pm:apply-saved-view', { detail: { page_key: 'board', filters: filters, layout_key: view.layout_key || 'kanban' } }));
        }
    }

    function initSavedViewsForPage(slug) {
        if (!pageHost || ['projects','work-items','board'].indexOf(slug) === -1) return;
        var root = qs('[data-pm-page-root="' + slug + '"]', pageHost) || pageHost;
        var host = qs('[data-pm-saved-views="' + slug + '"]', root);
        if (!host || host.getAttribute('data-pm-saved-views-ready') === '1') return;
        host.setAttribute('data-pm-saved-views-ready', '1');
        var select = qs('[data-pm-saved-view-select]', host);
        var updateButton = qs('[data-pm-saved-view-update]', host);
        var deleteButton = qs('[data-pm-saved-view-delete]', host);
        var views = [];
        function selectedView() {
            var id = Number(select ? select.value : 0);
            return views.find(function (view) { return Number(view.id || 0) === id; }) || null;
        }
        function syncButtons() {
            var enabled = !!selectedView();
            if (updateButton) updateButton.disabled = !enabled;
            if (deleteButton) deleteButton.disabled = !enabled;
        }
        function loadViews(selectedId) {
            return apiGet('saved-views?page_key=' + encodeURIComponent(slug)).then(function (data) {
                views = Array.isArray(data.views) ? data.views : [];
                if (select) {
                    select.innerHTML = '<option value="">Saved views</option>' + views.map(function (view) {
                        return '<option value="' + escapeHtml(view.id) + '">' + escapeHtml(view.view_name || 'Saved view') + (Number(view.is_default || 0) === 1 ? ' ★' : '') + '</option>';
                    }).join('');
                    if (selectedId && views.some(function (view) { return Number(view.id) === Number(selectedId); })) select.value = String(selectedId);
                }
                syncButtons();
                initLucide();
            }).catch(function (error) {
                showToast('Saved views unavailable', error.message || 'Unable to load saved views.', 'warning');
            });
        }
        if (select) select.addEventListener('change', function () {
            syncButtons();
            var view = selectedView();
            if (view) {
                applySavedViewToPage(slug, root, view);
                showToast('Saved view applied', view.view_name || 'View', 'success');
            }
        });
        var saveButton = qs('[data-pm-saved-view-save]', host);
        if (saveButton) saveButton.addEventListener('click', function () {
            var name = window.prompt('Name this saved view:', '');
            if (!name || !String(name).trim()) return;
            var state = captureSavedView(slug, root);
            apiPost('saved-views/store', { page_key: slug, view_name: String(name).trim(), filters: state.filters, sort: state.sort, layout_key: state.layout_key }).then(function (data) {
                var id = data.view ? data.view.id : 0;
                showToast('Saved view created', String(name).trim(), 'success');
                loadViews(id);
            }).catch(function (error) { showToast('Saved view not created', error.message || 'Unable to save this view.', 'danger'); });
        });
        if (updateButton) updateButton.addEventListener('click', function () {
            var view = selectedView(); if (!view) return;
            var state = captureSavedView(slug, root);
            apiPost('saved-views/update/' + encodeURIComponent(view.id), { page_key: slug, view_name: view.view_name, filters: state.filters, sort: state.sort, layout_key: state.layout_key }).then(function () {
                showToast('Saved view updated', view.view_name, 'success'); loadViews(view.id);
            }).catch(function (error) { showToast('Saved view not updated', error.message || 'Unable to update this view.', 'danger'); });
        });
        if (deleteButton) deleteButton.addEventListener('click', function () {
            var view = selectedView(); if (!view || !window.confirm('Delete saved view "' + view.view_name + '"?')) return;
            apiPost('saved-views/delete/' + encodeURIComponent(view.id), {}).then(function () {
                showToast('Saved view deleted', view.view_name, 'success'); loadViews();
            }).catch(function (error) { showToast('Saved view not deleted', error.message || 'Unable to delete this view.', 'danger'); });
        });
        loadViews();
    }

    function closeDropdowns(exceptDropdown) {
        qsa('.pm-dropdown').forEach(function (dropdown) {
            if (dropdown !== exceptDropdown) {
                dropdown.classList.remove('pm-is-open');
            }
        });
    }

    function updateThemeIcon(theme) {
        if (!themeToggle) {
            return;
        }

        themeToggle.classList.toggle('pm-is-dark', theme === 'dark');
        themeToggle.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        initLucide();
    }

    function setTheme(theme) {
        theme = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('erp_pm_theme', theme);
        updateThemeIcon(theme);
    }

    function initTheme() {
        var saved = localStorage.getItem('erp_pm_theme') || document.documentElement.getAttribute('data-theme') || 'light';
        setTheme(saved === 'dark' ? 'dark' : 'light');
    }

    function applyFeatureAvailability(featureRows) {
        if (Array.isArray(featureRows)) {
            pmsFeatureAvailability = {};
            featureRows.forEach(function (row) { pmsFeatureAvailability[String(row.key || '')] = !!row.enabled; });
        }
        if (!pmsFeatureAvailability) return;
        var pageMap = { milestones: 'milestones', meetings: 'meetings', timesheets: 'timesheets', documents: 'documents' };
        Object.keys(pageMap).forEach(function (slug) {
            var enabled = pmsFeatureAvailability[pageMap[slug]] !== false;
            qsa('[data-pm-page="' + slug + '"]').forEach(function (node) { node.hidden = !enabled; });
            qsa('[data-pm-workspace-page="' + slug + '"]').forEach(function (node) { node.hidden = !enabled; });
        });
        var tabMap = { milestones: 'milestones', meetings: 'meetings', documents: 'documents' };
        Object.keys(tabMap).forEach(function (target) {
            var enabled = pmsFeatureAvailability[tabMap[target]] !== false;
            qsa('[data-pm-local-tab="project-detail"][data-pm-target="' + target + '"]', pageHost || document).forEach(function (node) { node.hidden = !enabled; });
        });
        var currentPage = shell ? String(shell.getAttribute('data-pm-active-page') || '') : getHashPage();
        if (currentPage && !canOpenPage(currentPage)) {
            var fallback = firstAllowedPage();
            if (fallback && fallback !== currentPage) {
                loadPage(fallback, true);
            }
        }
    }

    function applyUserPagePreferences(slug) {
        applyFeatureAvailability();
        if (!pmsUserPreferences) return;
        var density = String(pmsUserPreferences.density || 'comfortable');
        document.documentElement.setAttribute('data-pm-density', density === 'compact' ? 'compact' : 'comfortable');
        if (!pageHost) return;
        if (slug === 'projects') {
            var projectTarget = String(pmsUserPreferences.projects_view || 'cards') === 'table' ? 'project-table' : 'project-cards';
            var projectTab = qs('[data-pm-local-tab="project-view"][data-pm-target="' + projectTarget + '"]', pageHost);
            if (projectTab) switchLocalTab(projectTab);
        }
        if (slug === 'work-items') {
            var workTarget = String(pmsUserPreferences.work_items_view || 'issue_list') === 'backlog' ? 'work-backlog' : 'work-issues';
            var workTab = qs('[data-pm-local-tab="work-view"][data-pm-target="' + workTarget + '"]', pageHost);
            if (workTab) switchLocalTab(workTab);
        }
    }

    function applyUserPreferences(preferences) {
        pmsUserPreferences = preferences || {};
        // settings/data resolves after first paint. If the user has already hit
        // the theme toggle by then, applying the stored preference would undo
        // the click in front of them, so the live choice wins.
        if (!themeChosenThisSession) {
            var themePreference = String(pmsUserPreferences.theme_preference || 'light');
            if (themePreference === 'dark' || themePreference === 'light') {
                setTheme(themePreference);
            } else if (window.matchMedia) {
                setTheme(window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            }
        }
        applyUserPagePreferences(getHashPage());
    }

    function loadUserPreferences() {
        return apiGet('settings/data').then(function (data) {
            applyFeatureAvailability((((data || {}).company || {}).feature_flags) || []);
            applyUserPreferences((data || {}).my_settings || {});
            return pmsUserPreferences;
        }).catch(function () {
            return null;
        });
    }

    function updateTime() {
        if (!timePill) {
            return;
        }

        var now = new Date();
        var timeFormatter = new Intl.DateTimeFormat('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
        var dateFormatter = new Intl.DateTimeFormat('en-IN', {
            timeZone: 'Asia/Kolkata',
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });

        timePill.textContent = timeFormatter.format(now);
        if (datePill) {
            datePill.textContent = dateFormatter.format(now) + ' · IST';
        }
    }

    function showToast(title, message, type) {
        if (!toastHost) {
            return;
        }

        var toast = document.createElement('div');
        toast.className = 'pm-toast' + (type ? ' pm-toast-' + type : '');
        toast.innerHTML = '<strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml(message || '') + '</span>';
        toastHost.appendChild(toast);

        window.setTimeout(function () {
            toast.remove();
        }, 3600);
    }


    function apiUrl(path) {
        var base = (context.apiBaseUrl || context.baseUrl || '').replace(/\/$/, '');
        var cleanPath = String(path || '').replace(/^\//, '');
        var url = base + '/' + cleanPath;
        var auth = context.authQuery || '';
        if (auth) {
            url += (url.indexOf('?') === -1 ? '?' : '&') + auth;
        }
        return url;
    }

    function readCookie(name) {
        name = String(name || '');
        if (!name) return '';
        var prefix = name + '=';
        var parts = String(document.cookie || '').split(';');
        for (var i = 0; i < parts.length; i += 1) {
            var part = parts[i].trim();
            if (part.indexOf(prefix) === 0) {
                try { return decodeURIComponent(part.substring(prefix.length)); } catch (error) { return part.substring(prefix.length); }
            }
        }
        return '';
    }

    function csrfHeaders() {
        var csrf = context.csrf || {};
        var headerName = String(csrf.headerName || 'X-CSRF-TOKEN');
        var token = readCookie(csrf.cookieName || '') || String(csrf.hash || '');
        var headers = {};
        if (headerName && token) headers[headerName] = token;
        return headers;
    }

    function applyCsrfHeaders(headers) {
        headers = headers || {};
        var securityHeaders = csrfHeaders();
        Object.keys(securityHeaders).forEach(function (name) { headers[name] = securityHeaders[name]; });
        return headers;
    }

    function apiRequest(path, options) {
        options = options || {};
        var fetchOptions = {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers: applyCsrfHeaders({
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            })
        };
        if (options.body) {
            fetchOptions.headers['Content-Type'] = 'application/json';
            fetchOptions.body = JSON.stringify(options.body);
        }
        return fetch(apiUrl(path), fetchOptions)
            .then(function (response) {
                return response.json().catch(function () {
                    return {
                        success: false,
                        message: response.redirected
                            ? 'PMS security/session validation redirected this request. Refresh PMS and try again.'
                            : 'Invalid JSON response from PMS backend.'
                    };
                }).then(function (json) {
                    if (!response.ok || !json.success) {
                        var message = json.message || ('PMS request failed with status ' + response.status);
                        var error = new Error(message);
                        error.payload = json;
                        error.status = response.status;
                        throw error;
                    }
                    return json.data || {};
                });
            });
    }

    function apiGet(path) {
        return apiRequest(path, { method: 'GET' });
    }

    function apiPost(path, payload) {
        return apiRequest(path, { method: 'POST', body: payload || {} });
    }

    function apiFormPost(path, formData) {
        return fetch(apiUrl(path), {
            method: 'POST',
            credentials: 'same-origin',
            headers: applyCsrfHeaders({
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }),
            body: formData
        }).then(function (response) {
            return response.json().catch(function () {
                return {
                    success: false,
                    message: response.redirected
                        ? 'PMS security/session validation redirected this request. Refresh PMS and try again.'
                        : 'Invalid JSON response from PMS backend.'
                };
            }).then(function (json) {
                if (!response.ok || !json.success) {
                    var error = new Error(json.message || ('PMS request failed with status ' + response.status));
                    error.payload = json;
                    error.status = response.status;
                    throw error;
                }
                return json.data || {};
            });
        });
    }

    function uniqueValues(items, getter) {
        var values = [];
        (items || []).forEach(function (item) {
            var value = getter(item);
            if (value && values.indexOf(value) === -1) {
                values.push(value);
            }
        });
        return values.sort();
    }

    function setSelectOptions(select, values, firstLabel) {
        if (!select) {
            return;
        }
        var current = select.value || '';
        select.innerHTML = '<option value="">' + escapeHtml(firstLabel || 'All') + '</option>' +
            (values || []).map(function (value) {
                return '<option value="' + escapeHtml(value) + '">' + escapeHtml(value) + '</option>';
            }).join('');
        if (current && values.indexOf(current) !== -1) {
            select.value = current;
        }
    }

    function showBackendErrorState(root, selector, title, message) {
        var node = qs(selector, root);
        if (!node) {
            return;
        }
        node.hidden = false;
        node.innerHTML = '<i data-lucide="cloud-off"></i><strong>' + escapeHtml(title || 'Backend unavailable') + '</strong><span>' + escapeHtml(message || 'Unable to load data from PMS backend.') + '</span>';
    }

    function projectFromApi(row) {
        row = row || {};
        var templateMetaData = row.template_meta || {};
        return {
            id: row.id || '',
            title: row.title || 'Untitled Project',
            code: row.code || row.project_code || 'PM',
            template: row.template || templateMetaData.template_name || 'Internal Company Project',
            templateKey: row.template_key || templateMetaData.template_key || '',
            status: row.status_label || row.status || 'Active',
            health: row.health_label || row.health || 'Healthy',
            priority: row.priority_label || row.priority || 'Normal',
            owner: row.owner || row.owner_name || 'Project Owner',
            ownerUserId: row.owner_user_id || '',
            members: row.members || row.member_count || 0,
            progress: row.progress || 0,
            start: row.start || 'Not set',
            due: row.due || 'Not set',
            startDate: row.start_date || row.startDate || '',
            dueDate: row.due_date || row.dueDate || '',
            open: row.open || row.work_count || 0,
            blocked: row.blocked || row.blocked_count || 0,
            milestones: row.milestones || row.milestone_count || 0,
            meetings: row.meetings || row.meeting_count || 0,
            docs: row.docs || row.document_count || 0,
            next: row.next || row.next_milestone || '',
            summary: row.summary || '',
            features: templateMetaData.features || row.features || [],
            templateMeta: templateMetaData,
            configuration: row.configuration && typeof row.configuration === 'object' ? row.configuration : null,
            _permissions: Array.isArray(row.permissions) ? row.permissions : [],
            _projectStatuses: Array.isArray(row.project_statuses) ? row.project_statuses : [],
            _sectionAccess: row._sectionAccess || row.section_access || {},
            _members: row._members || row.members_list || [],
            _teams: row._teams || row.teams || [],
            _workItems: row._workItems || [],
            _milestones: row._milestones || [],
            _activity: row._activity || [],
            _customFields: row._customFields || row.custom_fields || { fields: [], values: {}, lookup: {} }
        };
    }

    function workItemFromApi(row) {
        row = row || {};
        var typeFields = row.type_fields && typeof row.type_fields === 'object' ? row.type_fields : {};
        return {
            id: row.id || '',
            projectId: row.project_id || row.projectId || '',
            parentId: row.parent_id || row.parentId || '',
            projectMemberId: row.project_member_id || row.member_id || '',
            peopleId: row.people_id || '',
            code: row.code || row.item_code || 'WI',
            title: row.title || 'Untitled Work Item',
            type: row.type || row.work_type || 'Task',
            project: row.project || row.project_title || 'Project',
            projectCode: row.project_code || '',
            template: row.template || 'Internal Company Project',
            templateKey: row.template_key || '',
            status: row.status || 'To Do',
            priority: row.priority || 'Normal',
            owner: row.owner || row.owner_name || '',
            ownerUserId: row.owner_user_id || row.assignee_user_id || '',
            teamId: row.assigned_team_id || row.team_id || '',
            teamName: row.assigned_team_name || row.team_name || '',
            reporter: row.reporter_name || '',
            startDate: row.start_date || '',
            dueDate: row.due_date || '',
            due: row.due || formatDateLabel(row.due_date || '', 'Not set'),
            estimate: row.estimate || row.estimate_text || '',
            remainingEstimate: row.remaining_estimate || row.remaining_estimate_text || '',
            remainingEstimateMinutes: parseInt(row.remaining_estimate_minutes || '0', 10) || 0,
            loggedMinutes: parseInt(row.logged_minutes || '0', 10) || 0,
            logged: row.logged || '0h',
            milestone: row.milestone && typeof row.milestone === 'object' ? row.milestone : null,
            milestoneId: row.milestone_id || '',
            milestoneName: row.milestone_name || row.milestone_title || '',
            labels: Array.isArray(row.labels) ? row.labels : (typeof row.labels === 'string' ? row.labels.split(',').map(function (label) { return label.trim(); }).filter(Boolean) : []),
            watchers: Array.isArray(row.watchers) ? row.watchers : [],
            watcherCount: parseInt(row.watcher_count || row.watchers_count || '0', 10) || 0,
            isWatching: Number(row.is_watching || 0) === 1,
            storyPoints: row.story_points || '',
            severity: row.severity || '',
            environment: row.environment || '',
            acceptanceSummary: row.acceptance_summary || '',
            createdAt: row.created_at || '',
            updatedAt: row.updated_at || '',
            blockedReason: row.blocked_reason || '',
            completionNote: row.completion_note || '',
            reopenReason: row.reopen_reason || '',
            isCompleted: Number(row.is_completed || 0) === 1,
            isCancelled: Number(row.is_cancelled || 0) === 1,
            isTerminal: Number(row.is_terminal || 0) === 1,
            isAssignedToCurrentUser: Number(row.is_assigned_to_current_user || 0) === 1,
            relationshipCount: parseInt(row.relationship_count || '0', 10) || 0,
            activeBlockerCount: parseInt(row.active_blocker_count || '0', 10) || 0,
            relationshipBlocked: Number(row.is_relationship_blocked || 0) === 1,
            typeFields: typeFields,
            summary: row.description || row.summary || '',
            details: row.description || row.details || '',
            chips: workTypeChips(row.type || row.work_type || 'Task')
        };
    }


    function milestoneFromApi(row) {
        row = row || {};
        return {
            id: row.id || '',
            code: row.code || ('M-' + String(row.id || '').padStart(3, '0')),
            projectId: row.project_id || row.projectId || '',
            project: row.project || row.project_title || 'Project',
            projectCode: row.project_code || '',
            title: row.title || row.milestone_title || 'Untitled Milestone',
            description: row.description || '',
            owner: row.owner || row.owner_name || 'Unassigned',
            ownerUserId: row.owner_user_id || '',
            status: row.status || 'planned',
            health: row.health || 'healthy',
            startDate: row.start_date || '',
            dueDate: row.due_date || '',
            due: row.due || formatDateLabel(row.due_date || '', 'Not set'),
            progress: parseInt(row.progress, 10) || 0,
            manualProgress: parseInt(row.manual_progress, 10) || 0,
            progressSource: row.progress_source || 'manual',
            linkedItems: parseInt(row.linked_items, 10) || 0,
            linkedCompletedItems: parseInt(row.linked_completed_items, 10) || 0,
            linkedCancelledItems: parseInt(row.linked_cancelled_items, 10) || 0,
            linkedResolvedItems: parseInt(row.linked_resolved_items, 10) || 0,
            linkedBlockedItems: parseInt(row.linked_blocked_items, 10) || 0,
            linkedOverdueItems: parseInt(row.linked_overdue_items, 10) || 0,
            linkingAvailable: row.linking_available !== false && row.linking_available !== 0,
            storedHealth: row.stored_health || row.health || 'healthy',
            completedAt: row.completed_at || ''
        };
    }

    // ---------------------------------------------------------------------
    // Overlay focus management.
    //
    // The drawer and the modal are rendered as siblings of the page, so without
    // this a keyboard user opening one stays parked behind it: Tab keeps walking
    // the page underneath, and closing the overlay leaves focus nowhere.
    // ---------------------------------------------------------------------
    var FOCUSABLE_SELECTOR = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    var overlayFocusStack = [];

    function focusableWithin(container) {
        return qsa(FOCUSABLE_SELECTOR, container).filter(function (node) {
            return node.offsetWidth > 0 || node.offsetHeight > 0 || node === document.activeElement;
        });
    }

    function trapOverlayFocus(container, event) {
        var focusable = focusableWithin(container);
        if (!focusable.length) {
            event.preventDefault();
            container.focus();
            return;
        }

        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function activateOverlayFocus(container) {
        if (!container) return;

        var entry = {
            container: container,
            restoreTo: document.activeElement,
            onKeydown: function (event) {
                if (event.key === 'Tab') {
                    trapOverlayFocus(container, event);
                }
            }
        };
        overlayFocusStack.push(entry);
        document.addEventListener('keydown', entry.onKeydown, true);

        var focusable = focusableWithin(container);
        var target = focusable.length ? focusable[0] : container;
        if (!container.hasAttribute('tabindex')) {
            container.setAttribute('tabindex', '-1');
        }
        window.setTimeout(function () { try { target.focus(); } catch (ignore) {} }, 0);
    }

    function releaseOverlayFocus(container) {
        for (var i = overlayFocusStack.length - 1; i >= 0; i -= 1) {
            if (overlayFocusStack[i].container !== container) continue;

            var entry = overlayFocusStack.splice(i, 1)[0];
            document.removeEventListener('keydown', entry.onKeydown, true);
            var restoreTo = entry.restoreTo;
            if (restoreTo && typeof restoreTo.focus === 'function' && document.body.contains(restoreTo)) {
                try { restoreTo.focus(); } catch (ignore) {}
            }
            return;
        }
    }

    function anyShellOverlayOpen() {
        return !!((drawer && drawer.classList.contains('pm-is-open'))
            || (modal && modal.classList.contains('pm-is-open')));
    }

    function closeShellOverlays() {
        closeDrawer();
        closeModal();
    }

    function openDrawer(title, bodyHtml) {
        if (!drawer || !drawerBackdrop) {
            return;
        }

        var titleNode = qs('[data-pm-drawer-title]', drawer);
        var bodyNode = qs('[data-pm-drawer-body]', drawer);

        if (titleNode) {
            titleNode.textContent = title || 'Project Management';
        }

        if (bodyNode) {
            bodyNode.innerHTML = bodyHtml || '';
        }

        drawer.classList.toggle('pm-drawer-work-item', String(bodyHtml || '').indexOf('pm-work-detail-focus') !== -1);
        drawer.classList.add('pm-is-open');
        drawerBackdrop.classList.add('pm-is-open');
        drawer.setAttribute('aria-hidden', 'false');
        drawer.setAttribute('role', 'dialog');
        drawer.setAttribute('aria-modal', 'true');
        applyPermissionState(drawer);
        initLucide();
        activateOverlayFocus(drawer);
    }

    function closeDrawer() {
        if (!drawer || !drawerBackdrop || !drawer.classList.contains('pm-is-open')) {
            return;
        }

        drawer.classList.remove('pm-is-open');
        drawerBackdrop.classList.remove('pm-is-open');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.removeAttribute('aria-modal');
        releaseOverlayFocus(drawer);
    }

    function openModal(title, message) {
        if (!modal || !modalBackdrop) {
            return;
        }

        var titleNode = qs('[data-pm-modal-title]', modal);
        var bodyNode = qs('[data-pm-modal-body]', modal);

        if (titleNode) {
            titleNode.textContent = title || 'Project Management';
        }

        if (bodyNode) {
            bodyNode.textContent = message || 'This action is available in the full workflow phase.';
        }

        modal.classList.add('pm-is-open');
        modalBackdrop.classList.add('pm-is-open');
        modal.setAttribute('aria-hidden', 'false');
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        initLucide();
        activateOverlayFocus(modal);
    }

    function closeModal() {
        if (!modal || !modalBackdrop || !modal.classList.contains('pm-is-open')) {
            return;
        }

        modal.classList.remove('pm-is-open');
        modalBackdrop.classList.remove('pm-is-open');
        modal.setAttribute('aria-hidden', 'true');
        modal.removeAttribute('aria-modal');
        releaseOverlayFocus(modal);
    }


    var pmActionDialogState = null;

    function ensurePmActionDialog() {
        var existing = document.getElementById('pmActionDialogBackdrop');
        if (existing) return existing;

        var backdrop = document.createElement('div');
        backdrop.id = 'pmActionDialogBackdrop';
        backdrop.className = 'pm-action-dialog-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        backdrop.innerHTML = '' +
            '<section class="pm-action-dialog" role="dialog" aria-modal="true" aria-labelledby="pmActionDialogTitle">' +
                '<header class="pm-action-dialog-header">' +
                    '<div class="pm-action-dialog-heading">' +
                        '<span class="pm-action-dialog-icon" data-pm-action-dialog-icon><i data-lucide="square-pen"></i></span>' +
                        '<div><h2 id="pmActionDialogTitle" data-pm-action-dialog-title>Project Management</h2><p data-pm-action-dialog-message></p></div>' +
                    '</div>' +
                    '<button type="button" class="pm-icon-button pm-action-dialog-close" data-pm-action-dialog-cancel aria-label="Close"><i data-lucide="x"></i></button>' +
                '</header>' +
                '<form class="pm-action-dialog-form" data-pm-action-dialog-form>' +
                    '<div class="pm-action-dialog-body">' +
                        '<label class="pm-action-dialog-field" data-pm-action-dialog-field>' +
                            '<span data-pm-action-dialog-label>Value</span>' +
                            '<input type="text" data-pm-action-dialog-input>' +
                            '<textarea rows="4" data-pm-action-dialog-textarea></textarea>' +
                            '<small data-pm-action-dialog-helper></small>' +
                            '<small class="pm-action-dialog-error" data-pm-action-dialog-error></small>' +
                        '</label>' +
                        '<div class="pm-action-dialog-warning" data-pm-action-dialog-warning hidden></div>' +
                    '</div>' +
                    '<footer class="pm-action-dialog-footer">' +
                        '<button type="button" class="pm-btn pm-btn-secondary" data-pm-action-dialog-cancel>Cancel</button>' +
                        '<button type="submit" class="pm-btn pm-btn-primary" data-pm-action-dialog-confirm>Continue</button>' +
                    '</footer>' +
                '</form>' +
            '</section>';
        document.body.appendChild(backdrop);
        return backdrop;
    }

    function closePmActionDialog(result) {
        var backdrop = document.getElementById('pmActionDialogBackdrop');
        if (!backdrop || !pmActionDialogState) return;
        var state = pmActionDialogState;
        pmActionDialogState = null;
        backdrop.classList.remove('pm-is-open');
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pm-action-dialog-open');
        if (state.keyHandler) document.removeEventListener('keydown', state.keyHandler, true);
        if (typeof state.resolve === 'function') state.resolve(result || { confirmed: false, value: '' });
    }

    function openPmActionDialog(options) {
        options = options || {};
        if (pmActionDialogState) closePmActionDialog({ confirmed: false, value: '' });
        var backdrop = ensurePmActionDialog();
        var titleNode = qs('[data-pm-action-dialog-title]', backdrop);
        var messageNode = qs('[data-pm-action-dialog-message]', backdrop);
        var iconNode = qs('[data-pm-action-dialog-icon]', backdrop);
        var form = qs('[data-pm-action-dialog-form]', backdrop);
        var field = qs('[data-pm-action-dialog-field]', backdrop);
        var labelNode = qs('[data-pm-action-dialog-label]', backdrop);
        var input = qs('[data-pm-action-dialog-input]', backdrop);
        var textarea = qs('[data-pm-action-dialog-textarea]', backdrop);
        var helperNode = qs('[data-pm-action-dialog-helper]', backdrop);
        var errorNode = qs('[data-pm-action-dialog-error]', backdrop);
        var warningNode = qs('[data-pm-action-dialog-warning]', backdrop);
        var confirmButton = qs('[data-pm-action-dialog-confirm]', backdrop);
        var cancelButtons = qsa('[data-pm-action-dialog-cancel]', backdrop);
        var inputType = String(options.inputType || 'none').toLowerCase();
        var usesTextarea = inputType === 'textarea';
        var usesField = inputType !== 'none';
        var control = usesTextarea ? textarea : input;

        titleNode.textContent = options.title || 'Project Management';
        messageNode.textContent = options.message || '';
        messageNode.hidden = !options.message;
        iconNode.classList.toggle('pm-is-danger', options.tone === 'danger');
        iconNode.classList.toggle('pm-is-warning', options.tone === 'warning');
        iconNode.innerHTML = '<i data-lucide="' + (options.icon || (options.tone === 'danger' ? 'triangle-alert' : 'square-pen')) + '"></i>';
        field.hidden = !usesField;
        input.hidden = usesTextarea;
        textarea.hidden = !usesTextarea;
        labelNode.textContent = options.label || 'Value';
        helperNode.textContent = options.helper || '';
        helperNode.hidden = !options.helper;
        errorNode.textContent = '';
        warningNode.textContent = options.warning || '';
        warningNode.hidden = !options.warning;
        confirmButton.textContent = options.confirmLabel || 'Continue';
        confirmButton.classList.toggle('pm-btn-danger', options.tone === 'danger');
        confirmButton.classList.toggle('pm-btn-primary', options.tone !== 'danger');
        cancelButtons.forEach(function (button) {
            if (button.classList.contains('pm-action-dialog-close')) return;
            button.textContent = options.cancelLabel || 'Cancel';
        });

        input.type = inputType === 'number' ? 'number' : 'text';
        input.readOnly = inputType === 'readonly';
        input.min = options.min !== undefined ? String(options.min) : '';
        input.step = options.step !== undefined ? String(options.step) : '';
        input.placeholder = options.placeholder || '';
        textarea.placeholder = options.placeholder || '';
        input.value = options.value !== undefined ? String(options.value) : '';
        textarea.value = options.value !== undefined ? String(options.value) : '';

        function validate() {
            if (!usesField) return { ok: true, value: '' };
            var value = String(control.value || '').trim();
            if (options.required && !value) return { ok: false, message: options.requiredMessage || (options.label || 'Value') + ' is required.' };
            if (options.minLength && value.length < Number(options.minLength)) return { ok: false, message: options.minLengthMessage || ('Enter at least ' + options.minLength + ' characters.') };
            if (inputType === 'number' && value) {
                var numberValue = parseFloat(value);
                if (!isFinite(numberValue)) return { ok: false, message: 'Enter a valid number.' };
                if (options.min !== undefined && numberValue < Number(options.min)) return { ok: false, message: 'Enter a value of at least ' + options.min + '.' };
            }
            return { ok: true, value: value };
        }

        return new Promise(function (resolve) {
            var keyHandler = function (event) {
                if (!pmActionDialogState) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closePmActionDialog({ confirmed: false, value: '' });
                }
            };
            pmActionDialogState = { resolve: resolve, keyHandler: keyHandler };
            document.addEventListener('keydown', keyHandler, true);
            backdrop.classList.add('pm-is-open');
            backdrop.setAttribute('aria-hidden', 'false');
            document.body.classList.add('pm-action-dialog-open');

            cancelButtons.forEach(function (button) {
                button.onclick = function () { closePmActionDialog({ confirmed: false, value: '' }); };
            });
            backdrop.onclick = function (event) {
                if (event.target === backdrop && options.dismissOnBackdrop !== false) closePmActionDialog({ confirmed: false, value: '' });
            };
            form.onsubmit = function (event) {
                event.preventDefault();
                var result = validate();
                if (!result.ok) {
                    errorNode.textContent = result.message || 'Check this value.';
                    if (control && !control.hidden) control.focus();
                    return;
                }
                closePmActionDialog({ confirmed: true, value: result.value });
            };

            initLucide();
            window.setTimeout(function () {
                if (usesField && control && !control.hidden) {
                    control.focus();
                    if (inputType === 'readonly' || options.selectOnOpen) control.select();
                } else if (confirmButton) {
                    confirmButton.focus();
                }
            }, 30);
        });
    }

    function copyTextFallback(value) {
        var area = document.createElement('textarea');
        area.value = String(value || '');
        area.setAttribute('readonly', 'readonly');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        var copied = false;
        try { copied = document.execCommand('copy'); } catch (ignore) {}
        document.body.removeChild(area);
        return copied;
    }

    function templateMeta(template) {
        var key = template || 'Internal Company Project';
        if (Array.isArray(pmsTemplateConfigCache)) {
            var configured = pmsTemplateConfigCache.find(function (row) {
                return String(row.template_name || row.preset_name || '') === String(key) || String(row.template_key || row.preset_key || '') === String(key);
            });
            if (configured) {
                return {
                    features: Array.isArray(configured.features) ? configured.features : [],
                    board: Array.isArray(configured.workflow_columns) ? configured.workflow_columns : (Array.isArray(configured.board_columns) ? configured.board_columns : ['To Do', 'In Progress', 'Review', 'Done']),
                    workTypes: Array.isArray(configured.work_item_types) ? configured.work_item_types : ['Task', 'Sub-task', 'Issue', 'Change Request', 'Meeting Action'],
                    milestones: Array.isArray(configured.milestone_labels) ? configured.milestone_labels : [],
                    meetingTypes: Array.isArray(configured.meeting_types) ? configured.meeting_types : ['General Meeting', 'Planning Meeting', 'Review Meeting', 'Client/Vendor Meeting', 'Internal Sync']
                };
            }
        }
        // Universal fallback. Domain presets seed configuration but do not select a
        // separate implementation path in the client.
        return {
            features: ['Project Core', 'Work Items', 'Milestones', 'Meetings', 'Documents', 'Timesheets'],
            board: ['To Do', 'In Progress', 'Review', 'Done'],
            workTypes: ['Task', 'Sub-task', 'Issue', 'Change Request', 'Meeting Action'],
            milestones: ['Kickoff', 'Review', 'Delivery', 'Closure'],
            meetingTypes: ['General Meeting', 'Planning Meeting', 'Review Meeting', 'Client/Vendor Meeting', 'Internal Sync']
        };
    }

    function projectRuntimeMeta(project) {
        project = project || {};
        var config = project.configuration && typeof project.configuration === 'object' ? project.configuration : null;
        if (!config) return templateMeta(project.template || project.templateKey || 'Internal Company Project');
        var enabledFeatures = [];
        var flags = config.feature_flags && typeof config.feature_flags === 'object' ? config.feature_flags : {};
        Object.keys(flags).forEach(function (key) {
            if (flags[key]) enabledFeatures.push(String(key).replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }));
        });
        return {
            features: enabledFeatures,
            board: Array.isArray(config.workflow_columns) ? config.workflow_columns : ['To Do', 'In Progress', 'Review', 'Done'],
            workTypes: Array.isArray(config.work_item_types) ? config.work_item_types : ['Task', 'Sub-task', 'Issue', 'Change Request', 'Meeting Action'],
            milestones: project.templateMeta && Array.isArray(project.templateMeta.milestone_labels) ? project.templateMeta.milestone_labels : [],
            meetingTypes: Array.isArray(config.meeting_types) ? config.meeting_types : ['General Meeting', 'Planning Meeting', 'Review Meeting', 'Client/Vendor Meeting', 'Internal Sync'],
            featureFlags: flags,
            sourcePresetName: config.source_preset_name || project.template || 'General Project',
            sourcePresetKey: config.source_preset_key || project.templateKey || ''
        };
    }

    function projectFeatureEnabled(meta, key, fallback) {
        meta = meta || {};
        var flags = meta.featureFlags && typeof meta.featureFlags === 'object' ? meta.featureFlags : null;
        if (!flags || !Object.prototype.hasOwnProperty.call(flags, key)) {
            return fallback !== false;
        }
        return !!flags[key];
    }

    function featureChips(features) {
        return (Array.isArray(features) ? features : []).map(function (feature) {
            return '<span class="pm-status-chip">' + escapeHtml(feature) + '</span>';
        }).join('');
    }

    function statusChipClass(value) {
        value = String(value || '').toLowerCase().replace(/_/g, ' ');
        if (value === 'healthy' || value === 'active' || value === 'completed' || value === 'normal') {
            return 'pm-status-active';
        }
        if (value === 'review' || value === 'at risk' || value === 'high' || value === 'critical') {
            return 'pm-status-warning';
        }
        if (value === 'blocked' || value === 'failed' || value === 'rejected') {
            return 'pm-status-blocked';
        }
        return 'pm-status-info';
    }

    function projectDataFromElement(source) {
        source = source || null;
        var data = source ? source.dataset : {};
        return {
            id: data.projectId || '',
            title: data.projectTitle || 'Untitled Project',
            code: data.projectCode || 'PM',
            template: data.projectTemplate || 'Software / IT',
            status: data.projectStatus || 'Active',
            health: data.projectHealth || 'Healthy',
            priority: data.projectPriority || 'Normal',
            owner: data.projectOwner || 'Project Owner',
            members: data.projectMembers || '0',
            progress: data.projectProgress || '0',
            start: data.projectStart || 'Not set',
            due: data.projectDue || 'Not set',
            open: data.projectOpen || '0',
            blocked: data.projectBlocked || '0',
            milestones: data.projectMilestones || '0',
            meetings: data.projectMeetings || '0',
            docs: data.projectDocs || '0',
            next: data.projectNext || 'Not set',
            summary: data.projectSummary || ''
        };
    }

    function projectSearchText(project) {
        return [project.title, project.code, project.template, project.status, project.health, project.priority, project.owner, project.summary].join(' ');
    }

    function projectDataAttributes(project) {
        return ' data-project-id="' + escapeHtml(project.id || '') + '"' +
            ' data-project-title="' + escapeHtml(project.title) + '"' +
            ' data-project-code="' + escapeHtml(project.code) + '"' +
            ' data-project-template="' + escapeHtml(project.template) + '"' +
            ' data-project-status="' + escapeHtml(project.status) + '"' +
            ' data-project-health="' + escapeHtml(project.health) + '"' +
            ' data-project-priority="' + escapeHtml(project.priority) + '"' +
            ' data-project-owner="' + escapeHtml(project.owner) + '"' +
            ' data-project-members="' + escapeHtml(project.members) + '"' +
            ' data-project-progress="' + escapeHtml(project.progress) + '"' +
            ' data-project-start="' + escapeHtml(project.start) + '"' +
            ' data-project-start-date="' + escapeHtml(project.startDate || '') + '"' +
            ' data-project-due="' + escapeHtml(project.due) + '"' +
            ' data-project-due-date="' + escapeHtml(project.dueDate || '') + '"' +
            ' data-project-open="' + escapeHtml(project.open) + '"' +
            ' data-project-blocked="' + escapeHtml(project.blocked) + '"' +
            ' data-project-milestones="' + escapeHtml(project.milestones) + '"' +
            ' data-project-meetings="' + escapeHtml(project.meetings) + '"' +
            ' data-project-docs="' + escapeHtml(project.docs) + '"' +
            ' data-project-next="' + escapeHtml(project.next) + '"' +
            ' data-project-summary="' + escapeHtml(project.summary) + '"' +
            ' data-pm-search-item data-pm-search-text="' + escapeHtml(projectSearchText(project)) + '" data-pm-action="open-project-page"';
    }


    function projectHasPermission(project, permissionKey) {
        var permissions = project && Array.isArray(project._permissions) ? project._permissions : [];
        return permissions.indexOf(permissionKey) !== -1;
    }

    function projectSectionAllowed(project, sectionKey) {
        var access = project && project._sectionAccess && typeof project._sectionAccess === 'object' ? project._sectionAccess : null;
        if (!access || !Object.prototype.hasOwnProperty.call(access, sectionKey)) {
            return true;
        }
        var value = access[sectionKey];
        return !(value === false || value === 0 || value === '0' || value === null);
    }

    function workTypeChipClass(value) {
        value = String(value || '').toLowerCase();
        if (value === 'bug') {
            return 'pm-status-blocked';
        }
        if (value === 'story' || value === 'feature') {
            return 'pm-status-info';
        }
        if (value === 'issue' || value === 'risk action' || value === 'meeting action') {
            return 'pm-status-warning';
        }
        return '';
    }

    function workItemDataFromElement(source) {
        source = source || null;
        var data = source ? source.dataset : {};
        var chips = String(data.workChips || 'Checklist|Owner|Due date|Comments').split('|').filter(Boolean);
        return {
            id: data.workId || '',
            projectId: data.workProjectId || '',
            code: data.workCode || 'WI',
            title: data.workTitle || 'Build project dashboard shell',
            type: data.workType || 'Task',
            project: data.workProject || 'Project',
            status: data.workStatus || 'To Do',
            priority: data.workPriority || 'Normal',
            owner: data.workOwner || 'Project Manager',
            ownerUserId: data.workOwnerUserId || '',
            teamId: data.workTeamId || '',
            teamName: data.workTeam || '',
            projectMemberId: data.workProjectMemberId || '',
            peopleId: data.workPeopleId || '',
            due: data.workDue || 'Not set',
            estimate: data.workEstimate || '2h',
            logged: data.workLogged || '0h',
            template: data.workTemplate || 'Internal Company Project',
            summary: data.workSummary || '',
            details: data.workDetails || '',
            chips: chips
        };
    }

    function workDependencyBadge(item) {
        item = item || {};
        var count = parseInt(item.activeBlockerCount || '0', 10) || 0;
        if (!item.relationshipBlocked && count <= 0) return '';
        return '<span class="pm-status-chip pm-status-warning"><i data-lucide="git-branch"></i> ' + escapeHtml(String(count || 1)) + ' blocker' + ((count || 1) === 1 ? '' : 's') + '</span>';
    }

    function workAssignmentLabel(item) {
        item = item || {};
        var owner = item.owner || 'Unassigned';
        return item.teamName ? (item.teamName + (item.owner ? ' · ' + item.owner : '')) : owner;
    }

    function workItemSearchText(item) {
        return [item.code, item.title, item.type, item.project, item.status, item.priority, item.teamName, item.owner, item.template, item.summary, item.details].join(' ');
    }

    function workItemDataAttributes(item) {
        return ' data-work-id="' + escapeHtml(item.id || '') + '"' +
            ' data-work-code="' + escapeHtml(item.code) + '"' +
            ' data-work-title="' + escapeHtml(item.title) + '"' +
            ' data-work-type="' + escapeHtml(item.type) + '"' +
            ' data-work-project="' + escapeHtml(item.project) + '"' +
            ' data-work-status="' + escapeHtml(item.status) + '"' +
            ' data-work-priority="' + escapeHtml(item.priority) + '"' +
            ' data-work-owner="' + escapeHtml(item.owner) + '"' +
            ' data-work-owner-user-id="' + escapeHtml(item.ownerUserId || '') + '"' +
            ' data-work-team-id="' + escapeHtml(item.teamId || '') + '"' +
            ' data-work-team="' + escapeHtml(item.teamName || '') + '"' +
            ' data-work-project-member-id="' + escapeHtml(item.projectMemberId || '') + '"' +
            ' data-work-people-id="' + escapeHtml(item.peopleId || '') + '"' +
            ' data-work-due="' + escapeHtml(item.due) + '"' +
            ' data-work-estimate="' + escapeHtml(item.estimate) + '"' +
            ' data-work-logged="' + escapeHtml(item.logged) + '"' +
            ' data-work-template="' + escapeHtml(item.template) + '"' +
            ' data-work-summary="' + escapeHtml(item.summary) + '"' +
            ' data-work-details="' + escapeHtml(item.details) + '"' +
            ' data-work-chips="' + escapeHtml((item.chips || []).join('|')) + '"' +
            ' data-pm-search-item data-pm-search-text="' + escapeHtml(workItemSearchText(item)) + '" data-pm-action="open-work-item-detail"';
    }

    function setChipTone(node, value) {
        if (!node) {
            return;
        }
        node.classList.remove('pm-status-active', 'pm-status-approved', 'pm-status-pending', 'pm-status-warning', 'pm-status-blocked', 'pm-status-failed', 'pm-status-rejected', 'pm-status-info');
        var tone = statusChipClass(value);
        if (tone) {
            node.classList.add(tone);
        }
        node.textContent = value || 'Not set';
    }

    function workItemTableRowHtml(item) {
        var owner = item.owner || 'Unassigned';
        var labels = Array.isArray(item.labels) && item.labels.length ? item.labels.slice(0, 2) : [item.type || 'Work'];
        var dueStatus = '';
        var dueLabel = item.due || 'Not set';
        if (item.dueDate && universalWorkStatusCategory(item.status) !== 'done') {
            var dueDate = new Date(String(item.dueDate).slice(0, 10) + 'T00:00:00');
            var today = new Date(); today.setHours(0, 0, 0, 0);
            if (!isNaN(dueDate.getTime())) {
                if (dueDate < today) dueStatus = '<small class="pm-work-due-overdue">Overdue</small>';
                else if (dueDate.getTime() === today.getTime()) dueStatus = '<small class="pm-work-due-today">Due today</small>';
            }
        }
        return '' +
            '<tr' + workItemDataAttributes(item) + '>' +
                '<td class="pm-work-check-col"><input type="checkbox" aria-label="Select ' + escapeHtml(item.code) + '" onclick="event.stopPropagation()"></td>' +
                '<td><div class="pm-work-table-item"><span class="pm-work-table-code">' + escapeHtml(item.code) + '</span><strong>' + escapeHtml(item.title) + '</strong><small>' + escapeHtml(item.summary || item.type || 'Work Item') + '</small></div></td>' +
                '<td>' + escapeHtml(item.project) + '</td>' +
                '<td><span class="pm-work-table-person"><span class="pm-work-table-avatar">' + escapeHtml(initials(owner)) + '</span><span>' + escapeHtml(owner) + '</span></span></td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(item.status) + '" data-work-field="status">' + escapeHtml(item.status) + '</span></td>' +
                '<td><span class="pm-work-due-stack"><span>' + escapeHtml(dueLabel) + '</span>' + dueStatus + '</span></td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(item.priority) + '" data-work-field="priority">' + escapeHtml(item.priority) + '</span></td>' +
                '<td><span class="pm-work-table-labels">' + labels.map(function (label) { return '<span class="pm-status-chip ' + workTypeChipClass(label) + '">' + escapeHtml(label) + '</span>'; }).join('') + '</span></td>' +
                '<td><button class="pm-work-table-more" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" aria-label="Open ' + escapeHtml(item.code) + '" onclick="event.stopPropagation()"><i data-lucide="ellipsis"></i></button></td>' +
            '</tr>';
    }

    function workItemCardHtml(item) {
        return '' +
            '<button class="pm-issue-row" type="button"' + workItemDataAttributes(item) + '>' +
                '<span class="pm-issue-type-mark ' + workTypeChipClass(item.type) + '">' + escapeHtml(String(item.type || 'T').charAt(0).toUpperCase()) + '</span>' +
                '<span class="pm-issue-row-main"><span class="pm-project-code">' + escapeHtml(item.code) + '</span><strong>' + escapeHtml(item.title) + '</strong><small>' + escapeHtml(item.summary) + '</small></span>' +
                '<span class="pm-issue-row-meta"><span class="pm-status-chip ' + workTypeChipClass(item.type) + '">' + escapeHtml(item.type) + '</span><span class="pm-status-chip ' + statusChipClass(item.status) + '" data-work-field="status">' + escapeHtml(item.status) + '</span><span class="pm-status-chip ' + statusChipClass(item.priority) + '" data-work-field="priority">' + escapeHtml(item.priority) + '</span>' + workDependencyBadge(item) + '</span>' +
                '<span class="pm-issue-row-side"><span data-work-field="owner">' + escapeHtml(workAssignmentLabel(item)) + '</span><small>' + escapeHtml(item.project) + ' · Due ' + escapeHtml(item.due) + '</small></span>' +
            '</button>';
    }

    function workItemBacklogCardHtml(item) {
        return '' +
            '<button class="pm-issue-mini-card" type="button"' + workItemDataAttributes(item) + '>' +
                '<span class="pm-project-code">' + escapeHtml(item.code) + '</span>' +
                '<strong>' + escapeHtml(item.title) + '</strong>' +
                '<span><span class="pm-status-chip ' + workTypeChipClass(item.type) + '">' + escapeHtml(item.type) + '</span><span class="pm-status-chip ' + statusChipClass(item.priority) + '">' + escapeHtml(item.priority) + '</span>' + workDependencyBadge(item) + '</span>' +
            '</button>';
    }

    function currentWorkItemsFromDom(root) {
        root = root || pageHost || document;
        var seen = {};
        return qsa('[data-pm-work-cards] [data-work-code]', root).map(function (node) {
            return workItemDataFromElement(node);
        }).filter(function (item) {
            if (seen[item.code]) {
                return false;
            }
            seen[item.code] = true;
            return true;
        });
    }

    function universalWorkStatusCategory(status) {
        var value = String(status || '').trim().toLowerCase();
        if (!value) return 'ready';
        if (/done|completed|closed|released|deployed|delivered|accepted|verified|sign[ -]?off/.test(value)) return 'done';
        if (/blocked|rework|exception|at risk|risk/.test(value)) return 'blocked';
        if (/review|qa|quality|inspection|approval|testing|test|verify|validation/.test(value)) return 'review';
        if (/in progress|development|production|site work|execution|install|implementation|working|active/.test(value)) return 'progress';
        return 'ready';
    }

    function renderWorkBacklog(items, root) {
        root = root || pageHost || document;
        var target = qs('[data-pm-work-backlog]', root);
        if (!target) {
            return;
        }
        var lanes = [
            { label: 'Ready / Planned', category: 'ready' },
            { label: 'In Execution', category: 'progress' },
            { label: 'Review / Verification', category: 'review' },
            { label: 'Blocked / Rework', category: 'blocked' },
            { label: 'Completed', category: 'done' }
        ];
        target.innerHTML = lanes.map(function (lane) {
            var laneItems = (items || []).filter(function (item) { return universalWorkStatusCategory(item.status) === lane.category; });
            return '' +
                '<section class="pm-issue-lane">' +
                    '<div class="pm-issue-lane-head"><strong>' + escapeHtml(lane.label) + '</strong><span>' + laneItems.length + '</span></div>' +
                    '<div class="pm-issue-lane-body">' +
                        (laneItems.length ? laneItems.map(workItemBacklogCardHtml).join('') : '<div class="pm-ui-empty pm-issue-empty">No work items here.</div>') +
                    '</div>' +
                '</section>';
        }).join('');
    }

    function updateWorkCounts(root) {
        root = root || pageHost || document;
        var cards = qsa('[data-pm-work-cards] [data-work-code]', root);
        var tableRows = qsa('[data-pm-work-table] [data-work-code]', root);
        var countSource = cards.length ? cards : tableRows;
        var visible = countSource.filter(function (item) {
            return !item.classList.contains('pm-ui-hidden') && !item.classList.contains('pm-is-hidden-by-search');
        });
        var countByCategory = function (category) {
            return countSource.filter(function (item) {
                return universalWorkStatusCategory(item.getAttribute('data-work-status') || '') === category;
            }).length;
        };
        qsa('[data-pm-work-total]', root).forEach(function (node) { node.textContent = String(countSource.length); });
        qsa('[data-pm-visible-work-count]', root).forEach(function (node) { node.textContent = String(visible.length); });
        qsa('[data-pm-work-todo-count]', root).forEach(function (node) { node.textContent = String(countByCategory('ready')); });
        qsa('[data-pm-work-progress-count]', root).forEach(function (node) { node.textContent = String(countByCategory('progress')); });
        qsa('[data-pm-work-review-count]', root).forEach(function (node) { node.textContent = String(countByCategory('review')); });
        qsa('[data-pm-work-blocked-count]', root).forEach(function (node) { node.textContent = String(countByCategory('blocked')); });
        qsa('[data-pm-work-done-count]', root).forEach(function (node) { node.textContent = String(countByCategory('done')); });
        qsa('[data-pm-work-empty]', root).forEach(function (state) { state.hidden = countSource.length > 0; });
        qsa('[data-pm-work-no-results]', root).forEach(function (state) { state.hidden = countSource.length === 0 || visible.length > 0; });
    }

    function projectDrawerBody() {
        var template = 'Internal Company Project';
        var meta = templateMeta(template);
        return '' +
            '<div class="pm-wizard" data-pm-wizard="new-project" data-step="1" data-selected-template="' + escapeHtml(template) + '">' +
                '<div class="pm-wizard-steps">' +
                    '<button class="pm-wizard-step pm-is-active" type="button" data-pm-wizard-step="1"><span>1</span>Basic Info</button>' +
                    '<button class="pm-wizard-step" type="button" data-pm-wizard-step="2"><span>2</span>Preset</button>' +
                    '<button class="pm-wizard-step" type="button" data-pm-wizard-step="3"><span>3</span>Preview</button>' +
                    '<button class="pm-wizard-step" type="button" data-pm-wizard-step="4"><span>4</span>Team</button>' +
                    '<button class="pm-wizard-step" type="button" data-pm-wizard-step="5"><span>5</span>Review</button>' +
                '</div>' +
                '<div class="pm-wizard-panel pm-is-active" data-pm-wizard-panel="1">' +
                    '<div class="pm-drawer-form">' +
                        '<div class="pm-field"><label>Project Name *</label><input type="text" placeholder="Enter project name" data-pm-new-project-name></div>' +
                        '<div class="pm-field"><label>Project Code</label><input type="text" placeholder="Leave blank to auto-generate" data-pm-new-project-code><small class="pm-field-hint">PMS generates a unique code when left blank.</small></div>' +
                        '<div class="pm-field"><label>Project Owner *</label><select data-pm-new-project-owner><option value="">Loading verified people...</option></select><small class="pm-field-hint">Owner must be an ERP/eFactor user available in PMS People.</small></div>' +
                        '<div class="pm-field"><label>Priority</label><select data-pm-new-project-priority><option selected>Normal</option><option>High</option><option>Critical</option><option>Low</option></select></div>' +
                        '<div class="pm-field"><label>Start Date</label><input type="date" data-pm-new-project-start></div>' +
                        '<div class="pm-field"><label>Due Date</label><input type="date" data-pm-new-project-due></div>' +
                        '<div class="pm-field pm-field-full"><label>Summary</label><textarea rows="4" data-pm-new-project-summary placeholder="Purpose, scope and expected outcome"></textarea></div>' +
                        '<div class="pm-field pm-field-full" data-pm-new-project-custom-fields><div class="pm-ui-note"><span>Loading company custom fields…</span></div></div>' +
                    '</div>' +
                '</div>' +
                '<div class="pm-wizard-panel" data-pm-wizard-panel="2">' +
                    '<div class="pm-template-picker"><div class="pm-ui-empty-state"><i data-lucide="loader-circle"></i><strong>Loading project presets</strong><span>Presets are starting configurations only; every created project owns its configuration.</span></div></div>' +
                '</div>' +
                '<div class="pm-wizard-panel" data-pm-wizard-panel="3">' +
                    '<div class="pm-template-preview-stack">' +
                        '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Enabled features</h3><p class="pm-ui-panel-note">A preset only seeds the starting project configuration. The project owns its workflow after creation.</p></div><span class="pm-status-chip pm-status-info" data-pm-selected-template-label>' + escapeHtml(template) + '</span></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row" data-pm-template-features>' + featureChips(meta.features) + '</div></div></div>' +
                        '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Default board columns</h3><p class="pm-ui-panel-note">These become the starting workflow columns.</p></div></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row" data-pm-template-board>' + featureChips(meta.board) + '</div></div></div>' +
                        '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Work item types</h3><p class="pm-ui-panel-note">These work types become the project&#039;s starting configuration.</p></div></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row" data-pm-template-work-types>' + featureChips(meta.workTypes) + '</div></div></div>' +
                        '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting types</h3><p class="pm-ui-panel-note">These labels use the same universal PMS meeting engine.</p></div></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row" data-pm-template-meetings>' + featureChips(meta.meetingTypes) + '</div></div></div>' +
                        '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Recommended milestones</h3><p class="pm-ui-panel-note">Use these as planning guidance after project creation.</p></div></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row" data-pm-template-milestones>' + featureChips(meta.milestones) + '</div></div></div>' +
                    '</div>' +
                '</div>' +
                '<div class="pm-wizard-panel" data-pm-wizard-panel="4">' +
                    '<div class="pm-drawer-form">' +
                        '<div class="pm-field"><label>Project Manager</label><select data-pm-new-project-manager><option value="">Optional</option></select></div>' +
                        '<div class="pm-field"><label>Reviewer</label><select data-pm-new-project-reviewer><option value="">Optional</option></select></div>' +
                        '<div class="pm-field pm-field-full"><label>Initial Contributors</label><select multiple size="6" data-pm-new-project-contributors><option value="">Loading verified people...</option></select><small class="pm-field-hint">Ctrl/Cmd-click to choose multiple people. Roles can be refined in the Members tab after creation.</small></div>' +
                        '<div class="pm-project-access-note pm-field-full"><i data-lucide="shield-check"></i><span>Only real PMS People / ERP users are added. Project Owner receives Full Access; manager gets Manage Work; reviewer gets Review Only; contributors get Contribute.</span></div>' +
                    '</div>' +
                '</div>' +
                '<div class="pm-wizard-panel" data-pm-wizard-panel="5">' +
                    '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Review and create</h3><p class="pm-ui-panel-note">This project and its initial memberships will be saved to the PMS database.</p></div><span class="pm-status-chip pm-status-active">Ready</span></div><div class="pm-ui-panel-body"><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title" data-pm-review-project-name>Untitled Project</div><div class="pm-ui-row-sub">Project basics captured.</div></div></div><div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">Starting preset selected</div><div class="pm-ui-row-sub" data-pm-review-template>' + escapeHtml(template) + '</div></div></div><div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">Initial team</div><div class="pm-ui-row-sub" data-pm-review-team>Owner required · additional members optional</div></div></div></div></div></div>' +
                '</div>' +
                '<div class="pm-wizard-foot"><button class="pm-btn" type="button" data-pm-wizard-prev>Previous</button><button class="pm-btn pm-btn-primary" type="button" data-pm-wizard-next>Next</button><button class="pm-btn pm-btn-primary pm-wizard-create" type="button" data-pm-action="create-project">Create Project</button></div>' +
            '</div>';
    }

    function wizardPersonOption(person, selected) {
        person = person || {};
        var name = person.display_name || person.name || 'Employee';
        var meta = [person.employee_code || '', person.department_name || '', person.designation_name || ''].filter(Boolean).join(' · ');
        return '<option value="' + escapeHtml(person.people_id || person.id || '') + '" data-user-id="' + escapeHtml(person.erp_user_id || person.user_id || '') + '" data-person-name="' + escapeHtml(name) + '" data-person-email="' + escapeHtml(person.work_email || person.email || '') + '"' + (selected ? ' selected' : '') + '>' + escapeHtml(name + (meta ? ' — ' + meta : '')) + '</option>';
    }

    function populateNewProjectPeople(wizard, people) {
        people = Array.isArray(people) ? people : [];
        var owner = qs('[data-pm-new-project-owner]', wizard);
        var manager = qs('[data-pm-new-project-manager]', wizard);
        var reviewer = qs('[data-pm-new-project-reviewer]', wizard);
        var contributors = qs('[data-pm-new-project-contributors]', wizard);
        var currentUserId = String(context.userId || '');
        var currentPerson = people.find(function (person) {
            return currentUserId && String(person.erp_user_id || person.user_id || '') === currentUserId;
        });

        if (owner) {
            owner.innerHTML = '<option value="">Select project owner</option>' + people.map(function (person) {
                return wizardPersonOption(person, currentPerson && String(person.people_id || person.id || '') === String(currentPerson.people_id || currentPerson.id || ''));
            }).join('');
            owner.disabled = !people.length;
        }
        if (manager) {
            manager.innerHTML = '<option value="">No initial project manager</option>' + people.map(function (person) { return wizardPersonOption(person, false); }).join('');
            manager.disabled = !people.length;
        }
        if (reviewer) {
            reviewer.innerHTML = '<option value="">No initial reviewer</option>' + people.map(function (person) { return wizardPersonOption(person, false); }).join('');
            reviewer.disabled = !people.length;
        }
        if (contributors) {
            contributors.innerHTML = people.length ? people.map(function (person) { return wizardPersonOption(person, false); }).join('') : '<option value="">No verified people available</option>';
            contributors.disabled = !people.length;
        }
        updateNewProjectReview(wizard);
    }

    function hydrateWizardTemplates(wizard, templates, preferredTemplateKey) {
        templates = Array.isArray(templates) ? templates : [];
        pmsTemplateConfigCache = templates.slice();
        var picker = wizard ? qs('.pm-template-picker', wizard) : null;
        if (!picker) return;
        if (!templates.length) {
            picker.innerHTML = '<div class="pm-ui-empty">No project presets are enabled for this company. Ask a PMS administrator to enable at least one preset in Settings.</div>';
            return;
        }
        var preferredExists = templates.some(function (template) { return preferredTemplateKey && String(template.template_key || '') === String(preferredTemplateKey); });
        picker.innerHTML = templates.map(function (template, index) {
            var name = template.template_name || template.label || template.template_key || 'Project Preset';
            var summary = template.summary || (Array.isArray(template.work_item_types) ? template.work_item_types.slice(0, 3).join(', ') : 'Configured company preset');
            var selected = preferredExists ? String(template.template_key || '') === String(preferredTemplateKey) : index === 0;
            return '<button class="pm-template-pick' + (selected ? ' pm-is-selected' : '') + '" type="button" data-pm-wizard-template="' + escapeHtml(name) + '" data-pm-wizard-template-key="' + escapeHtml(template.template_key || '') + '"><strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(summary) + '</span></button>';
        }).join('');
        var first = qs('[data-pm-wizard-template].pm-is-selected', picker) || qs('[data-pm-wizard-template]', picker);
        if (first) selectWizardTemplate(first, true);
    }

    function hydrateNewProjectWizard(root) {
        var wizard = qs('[data-pm-wizard="new-project"]', root || drawer || document);
        if (!wizard) return;

        var peoplePromise = projectPeopleCache ? Promise.resolve({ people: projectPeopleCache }) : apiGet('people/data?limit=250&status=active');
        var templatePromise = pmsTemplateConfigCache ? Promise.resolve({ templates: pmsTemplateConfigCache, company_defaults: pmsCompanyDefaultsCache || {} }) : apiGet('lookups');
        var customFieldPromise = apiGet('custom-fields/context?entity_type=project&entity_id=0&project_id=0');

        Promise.all([peoplePromise, templatePromise, customFieldPromise]).then(function (results) {
            projectPeopleCache = results[0].people || projectPeopleCache || [];
            populateNewProjectPeople(wizard, projectPeopleCache);
            var defaults = results[1].company_defaults || {};
            pmsCompanyDefaultsCache = defaults;
            hydrateWizardTemplates(wizard, results[1].templates || pmsTemplateConfigCache || [], defaults.default_template_key || '');
            var prioritySelect = qs('[data-pm-new-project-priority]', wizard);
            if (prioritySelect && defaults.default_priority) {
                Array.prototype.slice.call(prioritySelect.options).forEach(function (option) {
                    option.selected = String(option.value || option.textContent || '').toLowerCase() === String(defaults.default_priority || '').toLowerCase();
                });
            }
            var codeInput = qs('[data-pm-new-project-code]', wizard);
            if (codeInput && defaults.project_code_prefix) codeInput.setAttribute('placeholder', 'Leave blank for ' + String(defaults.project_code_prefix).toUpperCase() + ' auto-numbering');
            var customHost = qs('[data-pm-new-project-custom-fields]', wizard);
            if (customHost) customHost.innerHTML = customFieldsSectionHtml(results[2] || {}, false, { title: 'Custom fields' });
            wizard._pmsCustomFieldContext = results[2] || {};
            if (!projectPeopleCache.length) {
                showToast('No PMS people found', 'Add or sync ERP/eFactor users in People / Users before creating a project.', 'warning');
            }
        }).catch(function (error) {
            if (!projectPeopleCache) populateNewProjectPeople(wizard, []);
            var customHost = qs('[data-pm-new-project-custom-fields]', wizard);
            if (customHost) customHost.innerHTML = '<div class="pm-ui-note"><strong>Custom fields unavailable</strong><span>' + escapeHtml(error.message || 'Unable to load custom fields.') + '</span></div>';
            showToast('Project setup data not loaded', error.message || 'Unable to load company presets, custom fields, or verified PMS people.', 'danger');
        });
    }

    function selectedWizardPerson(select) {
        if (!select || !select.value) {
            return null;
        }
        var option = select.options[select.selectedIndex];
        return {
            people_id: select.value,
            user_id: option ? (option.getAttribute('data-user-id') || '') : '',
            display_name: option ? (option.getAttribute('data-person-name') || option.textContent || '') : '',
            email: option ? (option.getAttribute('data-person-email') || '') : ''
        };
    }

    function selectedWizardPeople(select) {
        if (!select) {
            return [];
        }
        return Array.prototype.slice.call(select.options).filter(function (option) {
            return option.selected && option.value;
        }).map(function (option) {
            return {
                people_id: option.value,
                user_id: option.getAttribute('data-user-id') || '',
                display_name: option.getAttribute('data-person-name') || option.textContent || '',
                email: option.getAttribute('data-person-email') || ''
            };
        });
    }

    function updateNewProjectReview(wizard) {
        wizard = wizard || qs('[data-pm-wizard="new-project"]', drawer || document);
        if (!wizard) {
            return;
        }
        var owner = selectedWizardPerson(qs('[data-pm-new-project-owner]', wizard));
        var manager = selectedWizardPerson(qs('[data-pm-new-project-manager]', wizard));
        var reviewer = selectedWizardPerson(qs('[data-pm-new-project-reviewer]', wizard));
        var contributors = selectedWizardPeople(qs('[data-pm-new-project-contributors]', wizard));
        var names = [];
        if (owner) { names.push('Owner: ' + owner.display_name); }
        if (manager && (!owner || manager.people_id !== owner.people_id)) { names.push('Manager: ' + manager.display_name); }
        if (reviewer && (!owner || reviewer.people_id !== owner.people_id)) { names.push('Reviewer: ' + reviewer.display_name); }
        if (contributors.length) { names.push(contributors.length + ' contributor' + (contributors.length === 1 ? '' : 's')); }
        qsa('[data-pm-review-team]', wizard).forEach(function (node) {
            node.textContent = names.length ? names.join(' · ') : 'Owner required · additional members optional';
        });
    }

    function workItemDrawerBody() {
        return '' +
            '<form class="pm-drawer-form pm-work-create-form" data-pm-work-create-form>' +
                '<div class="pm-drawer-grid-2">' +
                    '<div class="pm-field"><label>Project</label><select data-pm-work-create-project><option value="">Loading backend projects...</option></select><small class="pm-field-hint">Choose a saved project first so workflow and assignees come from that project.</small></div>' +
                    '<div class="pm-field"><label>Work Item Type</label><select data-pm-work-type-select data-pm-work-create-type><option>Task</option></select></div>' +
                '</div>' +
                '<div class="pm-field"><label>Title</label><input type="text" placeholder="Example: Build project dashboard shell" data-pm-work-create-title required></div>' +
                '<div class="pm-drawer-grid-2">' +
                    '<div class="pm-field"><label>Status</label><select data-pm-work-create-status><option>To Do</option></select></div>' +
                    '<div class="pm-field"><label>Priority</label><select data-pm-work-create-priority><option>Normal</option><option>High</option><option>Critical</option><option>Low</option></select></div>' +
                '</div>' +
                '<div class="pm-drawer-grid-2">' +
                    '<div class="pm-field"><label>Assigned Team</label><select data-pm-work-create-team disabled><option value="">Select project first</option></select><small class="pm-field-hint">Optional. Only Teams already assigned to the project are available.</small></div>' +
                    '<div class="pm-field"><label>Responsible Individual</label><select data-pm-work-create-owner data-pm-work-assignee-select disabled><option value="">Select project first</option></select><small class="pm-field-hint" data-pm-work-assignee-hint>Optional. If a Team is selected, this person must be one of that Team\'s selected project members.</small></div>' +
                '</div>' +
                '<div class="pm-field"><label>Parent Work Item</label><select data-pm-work-create-parent disabled><option value="">No parent</option></select><small class="pm-field-hint">Required for Sub-task. Parent must belong to the same project.</small></div>' +
                '<div class="pm-drawer-grid-2">' +
                    '<div class="pm-field"><label>Start Date</label><input type="date" data-pm-work-create-start></div>' +
                    '<div class="pm-field"><label>Due Date</label><input type="date" data-pm-work-create-due></div>' +
                '</div>' +
                '<div class="pm-drawer-grid-2">' +
                    '<div class="pm-field"><label>Estimate</label><input type="text" placeholder="Example: 4h" data-pm-work-create-estimate></div>' +
                    '<div class="pm-field"><label>Project Configuration</label><input type="text" value="Select project first" data-pm-work-create-template readonly></div>' +
                '</div>' +
                '<div class="pm-dynamic-fields" data-pm-dynamic-work-fields>' + workTypeFieldInputs('Task', {}) + '</div>' +
                '<div data-pm-work-create-custom-fields><div class="pm-ui-note"><span>Select a project to load custom fields.</span></div></div>' +
                '<div class="pm-field"><label>Description / Notes</label><textarea rows="4" placeholder="Add the project execution details for this work item" data-pm-work-create-summary></textarea></div>' +
                '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item-save">Create Work Item</button>' +
            '</form>';
    }

    function timesheetDrawerBody(source) {
        var detail = source ? source.closest('[data-work-detail-id]') : null;
        var preferredProjectId = detail ? (detail.getAttribute('data-work-detail-project-id') || '') : '';
        var preferredWorkItemId = detail ? (detail.getAttribute('data-work-detail-id') || '') : '';
        var today = new Date();
        var todayValue = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        return '' +
            '<form class="pm-drawer-form" data-pm-timesheet-form data-preferred-project="' + escapeHtml(preferredProjectId) + '" data-preferred-work-item="' + escapeHtml(preferredWorkItemId) + '">' +
                '<div class="pm-field"><label>Project *</label><select data-pm-timesheet-project><option value="">Loading backend projects...</option></select></div>' +
                '<div class="pm-field"><label>Work Item</label><select data-pm-timesheet-work-item disabled><option value="">Select project first</option></select><small class="pm-field-hint">Optional, but recommended so the same log appears inside the Work Item Time Logs tab.</small></div>' +
                '<div class="pm-field"><label>Project Member *</label><select data-pm-timesheet-member disabled><option value="">Select project first</option></select><small class="pm-field-hint">Time can only be logged for active members of the selected project.</small></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Work Date *</label><input type="date" max="' + escapeHtml(todayValue) + '" value="' + escapeHtml(todayValue) + '" data-pm-timesheet-date></div><div class="pm-field"><label>Hours *</label><input type="number" min="0.01" max="24" step="0.25" placeholder="2.5" data-pm-timesheet-hours></div></div>' +
                '<div class="pm-field"><label>Save As</label><select data-pm-timesheet-status><option value="draft">Draft</option><option value="submitted">Submit for Review</option></select></div>' +
                '<div class="pm-field"><label>Work Summary</label><textarea rows="4" placeholder="What project work was completed?" data-pm-timesheet-notes></textarea></div>' +
                '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="save-timesheet"><i data-lucide="save"></i> Save Time</button>' +
            '</form>';
    }

    function hydrateTimesheetDrawer(form) {
        if (!form) return Promise.resolve();
        var projectSelect = qs('[data-pm-timesheet-project]', form);
        var preferredProjectId = form.getAttribute('data-preferred-project') || '';
        function applyProjects(projects) {
            projects = Array.isArray(projects) ? projects : [];
            projectSelect.innerHTML = '<option value="">Select project</option>' + projects.map(function (project) {
                var id = project.id || project.project_id || '';
                var title = project.title || project.name || 'Untitled Project';
                var code = project.code || project.project_code || '';
                return '<option value="' + escapeHtml(id) + '"' + (preferredProjectId && String(preferredProjectId) === String(id) ? ' selected' : '') + '>' + escapeHtml(title + (code ? ' · ' + code : '')) + '</option>';
            }).join('');
            projectSelect.disabled = !projects.length;
            return hydrateTimesheetProjectContext(form);
        }
        if (workProjectCache) return Promise.resolve(applyProjects(workProjectCache));
        return apiGet('projects/data?limit=200').then(function (data) {
            workProjectCache = (data.projects || []).map(projectFromApi);
            return applyProjects(workProjectCache);
        }).catch(function (error) {
            projectSelect.innerHTML = '<option value="">Projects could not be loaded</option>';
            projectSelect.disabled = true;
            showToast('Projects not loaded', error.message || 'Unable to load projects for time logging.', 'danger');
        });
    }

    function hydrateTimesheetProjectContext(form) {
        if (!form) return Promise.resolve();
        var projectSelect = qs('[data-pm-timesheet-project]', form);
        var workSelect = qs('[data-pm-timesheet-work-item]', form);
        var memberSelect = qs('[data-pm-timesheet-member]', form);
        var projectId = projectSelect ? projectSelect.value : '';
        var preferredWorkItemId = form.getAttribute('data-preferred-work-item') || '';
        if (!projectId) {
            if (workSelect) { workSelect.innerHTML = '<option value="">Select project first</option>'; workSelect.disabled = true; }
            if (memberSelect) { memberSelect.innerHTML = '<option value="">Select project first</option>'; memberSelect.disabled = true; }
            return Promise.resolve();
        }
        if (workSelect) { workSelect.innerHTML = '<option value="">Loading work items...</option>'; workSelect.disabled = true; }
        if (memberSelect) { memberSelect.innerHTML = '<option value="">Loading project members...</option>'; memberSelect.disabled = true; }
        return Promise.all([fetchProjectMembers(projectId), fetchProjectWorkItems(projectId)]).then(function (results) {
            var members = results[0] || [];
            var items = results[1] || [];
            if (memberSelect) {
                var ownMembers = members.filter(function (member) {
                    var userId = member.user_id || '';
                    return context.userId && String(context.userId) === String(userId);
                });
                if (ownMembers.length) {
                    memberSelect.innerHTML = ownMembers.map(function (member) {
                        var memberId = member.id || member.project_member_id || member.member_id || '';
                        var userId = member.user_id || '';
                        var name = member.display_name || member.name || 'Project Member';
                        return '<option value="' + escapeHtml(memberId) + '" data-user-id="' + escapeHtml(userId) + '" data-member-name="' + escapeHtml(name) + '" selected>' + escapeHtml(name + (member.role_name ? ' · ' + member.role_name : '')) + '</option>';
                    }).join('');
                    memberSelect.disabled = false;
                } else {
                    memberSelect.innerHTML = '<option value="">You are not an active member of this project</option>';
                    memberSelect.disabled = true;
                }
            }
            if (workSelect) {
                workSelect.innerHTML = '<option value="">No work item / project-level time</option>' + items.map(function (item) {
                    var id = item.id || item.work_item_id || '';
                    var code = item.code || item.item_code || 'WI';
                    return '<option value="' + escapeHtml(id) + '"' + (preferredWorkItemId && String(preferredWorkItemId) === String(id) ? ' selected' : '') + '>' + escapeHtml(code + ' · ' + (item.title || 'Work item')) + '</option>';
                }).join('');
                workSelect.disabled = false;
            }
        }).catch(function (error) {
            if (workSelect) { workSelect.innerHTML = '<option value="">Work items unavailable</option>'; workSelect.disabled = true; }
            if (memberSelect) { memberSelect.innerHTML = '<option value="">Project members unavailable</option>'; memberSelect.disabled = true; }
            showToast('Project context not loaded', error.message || 'Unable to load members/work items.', 'danger');
        });
    }

    function saveTimesheetFromDrawer(source) {
        var form = source ? source.closest('[data-pm-timesheet-form]') : null;
        if (!form) return;
        var projectSelect = qs('[data-pm-timesheet-project]', form);
        var memberSelect = qs('[data-pm-timesheet-member]', form);
        var memberOption = memberSelect && memberSelect.options ? memberSelect.options[memberSelect.selectedIndex] : null;
        var projectId = projectSelect ? projectSelect.value : '';
        var workItemId = (qs('[data-pm-timesheet-work-item]', form) || {}).value || '';
        var projectMemberId = memberSelect ? memberSelect.value : '';
        var hours = parseFloat((qs('[data-pm-timesheet-hours]', form) || {}).value || '0');
        var workDate = (qs('[data-pm-timesheet-date]', form) || {}).value || '';
        var status = (qs('[data-pm-timesheet-status]', form) || {}).value || 'draft';
        var notes = (qs('[data-pm-timesheet-notes]', form) || {}).value || '';
        if (!projectId || !projectMemberId || !hours || hours <= 0) {
            showToast('Time not saved', 'Project, your active project membership and positive hours are required.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('timesheets/store', {
            project_id: projectId,
            work_item_id: workItemId || null,
            project_member_id: projectMemberId,
            user_id: memberOption ? (memberOption.getAttribute('data-user-id') || null) : null,
            display_name: memberOption ? (memberOption.getAttribute('data-member-name') || '') : '',
            work_date: workDate,
            hours: hours,
            notes: notes,
            status: status
        }).then(function () {
            closeDrawer();
            if (workItemId) refreshOpenWorkItemDetail(workItemId);
            showToast(status === 'submitted' ? 'Time submitted' : 'Time saved', hours + 'h ' + (status === 'submitted' ? 'submitted for review.' : 'saved as draft.'), 'success');
            if (getHashPage() === 'timesheets') loadPage('timesheets', false);
        }).catch(function (error) {
            showToast('Time not saved', error.message || 'Unable to save time.', 'danger');
        }).finally(function () {
            source.disabled = false;
        });
    }

    function milestoneDrawerBody(source) {
        var projectRoot = source ? source.closest('[data-pm-project-full-page]') : null;
        var currentProjectId = projectRoot ? (projectRoot.getAttribute('data-project-detail-id') || '') : '';
        var currentProjectTitle = projectRoot ? ((qs('.pm-ui-title', projectRoot) || {}).textContent || 'Current Project') : '';
        var projectSelect = '';
        if (currentProjectId) {
            projectSelect = '<select data-pm-ms-project data-preferred-project="' + escapeHtml(currentProjectId) + '" data-locked-project="1"><option value="' + escapeHtml(currentProjectId) + '">' + escapeHtml(currentProjectTitle || 'Current Project') + '</option></select>';
        } else {
            projectSelect = '<select data-pm-ms-project><option value="">Loading backend projects...</option></select>';
        }
        return '' +
            '<form class="pm-drawer-form" data-pm-milestone-create-form>' +
                '<div class="pm-field"><label>Milestone Name *</label><input type="text" placeholder="Example: Design approval" data-pm-ms-title required></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Project *</label>' + projectSelect + '</div><div class="pm-field"><label>Owner</label><select data-pm-ms-owner-user disabled><option value="">Select project first</option></select></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Start Date</label><input type="date" data-pm-ms-start></div><div class="pm-field"><label>Due Date</label><input type="date" data-pm-ms-due></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Status</label><select data-pm-ms-status><option value="planned">Planned</option><option value="in_progress">In Progress</option><option value="at_risk">At Risk</option><option value="delayed">Delayed</option><option value="completed">Completed</option></select></div><div class="pm-field"><label>Health</label><select data-pm-ms-health><option value="healthy">Healthy</option><option value="at_risk">At Risk</option><option value="delayed">Delayed</option><option value="blocked">Blocked</option></select></div></div>' +
                '<div class="pm-field"><label>Manual Progress %</label><input type="number" min="0" max="100" value="0" data-pm-ms-progress><small class="pm-ui-panel-note">If work items are linked, displayed progress is calculated automatically from completed linked work.</small></div>' +
                '<div class="pm-field"><label>Description / Completion Criteria</label><textarea rows="4" placeholder="What defines milestone completion?" data-pm-ms-description></textarea></div>' +
                '<div class="pm-field"><label>Linked Work Items</label><div class="pm-ms-link-picker" data-pm-ms-work-items><span class="pm-ui-panel-note">Select a project to load its work items.</span></div></div>' +
                '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-milestone-save"><i data-lucide="save"></i> Create Milestone</button>' +
            '</form>';
    }

    function populateMilestoneProjectSelect(select, projects, preferredProjectId) {
        if (!select || select.getAttribute('data-locked-project') === '1') {
            return;
        }
        projects = Array.isArray(projects) ? projects : [];
        preferredProjectId = preferredProjectId || select.getAttribute('data-preferred-project') || select.value || '';
        if (!projects.length) {
            select.innerHTML = '<option value="">No backend projects found</option>';
            select.disabled = true;
            return;
        }
        select.innerHTML = '<option value="">Select project</option>' + projects.map(function (project) {
            var id = project.id || project.project_id || '';
            var title = project.title || project.name || 'Untitled Project';
            var code = project.code || project.project_code || '';
            var selected = preferredProjectId && String(preferredProjectId) === String(id) ? ' selected' : '';
            return '<option value="' + escapeHtml(id) + '"' + selected + '>' + escapeHtml(title + (code ? ' · ' + code : '')) + '</option>';
        }).join('');
        select.disabled = false;
    }

    function hydrateMilestoneProjectSelects(root, preferredProjectId) {
        root = root || drawer || document;
        var allSelects = qsa('[data-pm-ms-project]', root);
        allSelects.filter(function (select) { return select.getAttribute('data-locked-project') === '1'; }).forEach(function (select) {
            hydrateMilestoneProjectContext(select.closest('[data-pm-milestone-create-form]'));
        });
        var selects = allSelects.filter(function (select) {
            return select.getAttribute('data-locked-project') !== '1';
        });
        if (!selects.length) {
            return;
        }
        function applyProjects(projects) {
            selects.forEach(function (select) {
                populateMilestoneProjectSelect(select, projects, preferredProjectId);
                if (select.value) hydrateMilestoneProjectContext(select.closest('[data-pm-milestone-create-form]'));
            });
        }
        if (workProjectCache) {
            applyProjects(workProjectCache);
            return;
        }
        apiGet('projects/data')
            .then(function (data) {
                workProjectCache = (data.projects || []).map(projectFromApi);
                applyProjects(workProjectCache);
            })
            .catch(function (error) {
                selects.forEach(function (select) {
                    select.innerHTML = '<option value="">Projects could not be loaded</option>';
                    select.disabled = true;
                });
                showToast('Projects not loaded', error.message || 'Unable to load backend projects for milestone creation.', 'danger');
            });
    }

    function hydrateMilestoneProjectContext(form) {
        if (!form) return Promise.resolve();
        var projectSelect = qs('[data-pm-ms-project]', form);
        var ownerSelect = qs('[data-pm-ms-owner-user]', form);
        var workHost = qs('[data-pm-ms-work-items]', form);
        var projectId = projectSelect ? projectSelect.value : '';
        if (!projectId) {
            if (ownerSelect) {
                ownerSelect.innerHTML = '<option value="">Select project first</option>';
                ownerSelect.disabled = true;
            }
            if (workHost) workHost.innerHTML = '<span class="pm-ui-panel-note">Select a project to load its work items.</span>';
            return Promise.resolve();
        }
        if (ownerSelect) {
            ownerSelect.innerHTML = '<option value="">Loading project members...</option>';
            ownerSelect.disabled = true;
        }
        if (workHost) workHost.innerHTML = '<span class="pm-ui-panel-note">Loading project work items...</span>';
        return apiGet('projects/' + encodeURIComponent(projectId))
            .then(function (data) {
                var members = Array.isArray(data.members) ? data.members : [];
                var workItems = Array.isArray(data.work_items) ? data.work_items : [];
                if (ownerSelect) {
                    ownerSelect.innerHTML = '<option value="">Unassigned</option>' + members.map(function (member) {
                        var userId = member.user_id || '';
                        var name = member.display_name || member.name || 'Project Member';
                        return '<option value="' + escapeHtml(userId) + '" data-owner-name="' + escapeHtml(name) + '">' + escapeHtml(name + (member.role_name ? ' · ' + member.role_name : '')) + '</option>';
                    }).join('');
                    ownerSelect.disabled = false;
                }
                if (workHost) {
                    workHost.innerHTML = workItems.length ? workItems.map(function (item) {
                        var id = item.id || item.work_item_id || '';
                        var code = item.item_code || item.code || '';
                        var title = item.title || 'Work Item';
                        var status = item.status || '';
                        return '<label class="pm-ms-link-option"><input type="checkbox" value="' + escapeHtml(id) + '" data-pm-ms-work-link><span><strong>' + escapeHtml((code ? code + ' · ' : '') + title) + '</strong><small>' + escapeHtml(status || 'No status') + '</small></span></label>';
                    }).join('') : '<span class="pm-ui-panel-note">This project has no work items yet.</span>';
                }
                initLucide();
            })
            .catch(function (error) {
                if (ownerSelect) {
                    ownerSelect.innerHTML = '<option value="">Members unavailable</option>';
                    ownerSelect.disabled = true;
                }
                if (workHost) workHost.innerHTML = '<span class="pm-ui-panel-note">Work items could not be loaded.</span>';
                showToast('Project context unavailable', error.message || 'Unable to load project members and work items.', 'danger');
            });
    }

    function meetingTypeChoices(configuredTypes, currentValue) {
        var types = Array.isArray(configuredTypes) && configuredTypes.length ? configuredTypes.slice() : ['General Meeting', 'Planning Meeting', 'Review Meeting', 'Client/Vendor Meeting', 'Internal Sync'];
        if (currentValue && types.indexOf(currentValue) === -1) types.push(currentValue);
        return types;
    }

    function meetingDateTimeLocal(value) {
        value = String(value || '').trim();
        if (!value) return '';
        return value.replace(' ', 'T').slice(0, 16);
    }

    function meetingDrawerBody(preferredProjectId, detail) {
        detail = detail || {};
        var meeting = detail.meeting || {};
        var editing = !!meeting.id;
        var currentType = meeting.meeting_type || 'General Meeting';
        var currentStatus = String(meeting.status || 'scheduled').toLowerCase();
        var types = meetingTypeChoices((detail.configuration || {}).meeting_types || [], currentType);
        var statuses = [
            ['scheduled', 'Scheduled'], ['in_progress', 'In Progress'], ['completed', 'Completed'], ['follow_up_due', 'Follow-up Due'], ['cancelled', 'Cancelled']
        ];
        return '' +
            '<form class="pm-drawer-form" data-pm-meeting-create-form data-meeting-id="' + escapeHtml(meeting.id || '') + '">' +
                '<input type="hidden" data-pm-meeting-id value="' + escapeHtml(meeting.id || '') + '">' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Meeting Title *</label><input type="text" placeholder="Example: Milestone review meeting" data-pm-meeting-title value="' + escapeHtml(meeting.title || '') + '"></div>' +
                '<div class="pm-field"><label>Project *</label><select data-pm-meeting-project data-preferred-project="' + escapeHtml(preferredProjectId || meeting.project_id || '') + '"><option value="">Loading projects...</option></select><small class="pm-field-hint">Attendees are limited to active project members.</small></div></div>' +
                '<div class="pm-drawer-grid-3"><div class="pm-field"><label>Meeting Type</label><select data-pm-meeting-type>' + types.map(function (type) { return '<option' + (type === currentType ? ' selected' : '') + '>' + escapeHtml(type) + '</option>'; }).join('') + '</select></div>' +
                '<div class="pm-field"><label>Status</label><select data-pm-meeting-status>' + statuses.map(function (entry) { return '<option value="' + entry[0] + '"' + (entry[0] === currentStatus ? ' selected' : '') + '>' + entry[1] + '</option>'; }).join('') + '</select></div>' +
                '<div class="pm-field"><label>Duration</label><select data-pm-meeting-duration>' + [15,30,45,60,90,120].map(function (mins) { return '<option value="' + mins + '"' + (Number(meeting.duration_minutes || 30) === mins ? ' selected' : '') + '>' + mins + ' mins</option>'; }).join('') + '</select></div></div>' +
                '<div class="pm-field"><label>Date & Time</label><input type="datetime-local" data-pm-meeting-scheduled value="' + escapeHtml(meetingDateTimeLocal(meeting.scheduled_at)) + '"></div>' +
                '<div data-pm-meeting-agile-context data-current-sprint-id="' + escapeHtml(meeting.sprint_id || (detail.sprint || {}).id || '') + '"></div>' +
                '<div class="pm-field"><label>Attendees</label><div class="pm-meeting-member-picker" data-pm-meeting-attendees><span class="pm-ui-panel-note">Choose a project to load members.</span></div></div>' +
                '<div class="pm-field"><label>Agenda</label><textarea rows="4" placeholder="Topics, goals, risks and decisions to discuss" data-pm-meeting-agenda>' + escapeHtml(meeting.agenda || '') + '</textarea></div>' +
                '<div class="pm-field"><label>Minutes / Notes</label><textarea rows="4" placeholder="Capture discussion notes and outcomes after the meeting" data-pm-meeting-minutes>' + escapeHtml(meeting.minutes || '') + '</textarea></div>' +
                '<div class="pm-field"><label>Decisions</label><textarea rows="3" placeholder="Record decisions, approvals or agreed direction" data-pm-meeting-decisions>' + escapeHtml(meeting.decisions || '') + '</textarea></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-meeting-save"><i data-lucide="save"></i> ' + (editing ? 'Update Meeting' : 'Save Meeting') + '</button></div>' +
            '</form>';
    }

    function meetingAttendeeMemberIds(detail) {
        detail = detail || {};
        var attendees = Array.isArray(detail.attendees) ? detail.attendees : [];
        var members = Array.isArray(detail.members) ? detail.members : [];
        var selected = [];
        attendees.forEach(function (attendee) {
            var match = members.find(function (member) {
                var memberUser = Number(member.user_id || 0);
                var attendeeUser = Number(attendee.user_id || 0);
                if (memberUser > 0 && attendeeUser > 0 && memberUser === attendeeUser) return true;
                return String(member.display_name || '').toLowerCase() === String(attendee.display_name || '').toLowerCase();
            });
            if (match) {
                var id = match.project_member_id || match.member_id || match.id;
                if (id && selected.indexOf(String(id)) === -1) selected.push(String(id));
            }
        });
        return selected;
    }

    function renderMeetingAttendeePicker(form, members, selectedIds) {
        var host = qs('[data-pm-meeting-attendees]', form);
        if (!host) return;
        members = Array.isArray(members) ? members : [];
        selectedIds = (selectedIds || []).map(String);
        if (!members.length) {
            host.innerHTML = '<span class="pm-ui-panel-note">No active members are available for this project.</span>';
            return;
        }
        host.innerHTML = members.map(function (member) {
            var id = member.project_member_id || member.member_id || member.id || '';
            var checked = selectedIds.indexOf(String(id)) !== -1 ? ' checked' : '';
            var meta = [member.role_name || 'Member', member.designation_name || ''].filter(Boolean).join(' · ');
            return '<label class="pm-meeting-member-option"><input type="checkbox" value="' + escapeHtml(id) + '" data-pm-meeting-attendee' + checked + '><span><strong>' + escapeHtml(member.display_name || 'Project Member') + '</strong><small>' + escapeHtml(meta) + '</small></span></label>';
        }).join('');
    }

    function configureMeetingTypes(form, currentValue, configuredTypes) {
        if (!form) return;
        var typeSelect = qs('[data-pm-meeting-type]', form);
        if (!typeSelect) return;
        var old = currentValue || typeSelect.value || '';
        var types = meetingTypeChoices(configuredTypes || [], old);
        typeSelect.innerHTML = types.map(function (type) { return '<option' + (type === old ? ' selected' : '') + '>' + escapeHtml(type) + '</option>'; }).join('');
    }

    function isAgileCeremonyMeetingType(type) {
        return ['Sprint Planning','Daily Standup','Backlog Refinement','Sprint Review','Retrospective'].indexOf(String(type || '')) !== -1;
    }

    function ceremonyField(label, key, value, placeholder) {
        return '<div class="pm-field"><label>' + escapeHtml(label) + '</label><textarea rows="3" data-pm-ceremony-field="' + escapeHtml(key) + '" placeholder="' + escapeHtml(placeholder || '') + '">' + escapeHtml(value || '') + '</textarea></div>';
    }

    function renderMeetingAgileContext(form, agileData, detail) {
        if (!form) return;
        var host = qs('[data-pm-meeting-agile-context]', form);
        if (!host) return;
        agileData = agileData || null; detail = detail || form._pmsMeetingDetail || {};
        var type = (qs('[data-pm-meeting-type]', form) || {}).value || '';
        if (!isAgileCeremonyMeetingType(type)) { host.innerHTML = ''; return; }
        if (!agileData) { host.innerHTML = '<div class="pm-ui-note"><strong>Agile ceremony</strong><span>Enable Agile / Scrum for this project to use this meeting type.</span></div>'; return; }
        var currentSprint = String((detail.meeting || {}).sprint_id || (detail.sprint || {}).id || host.getAttribute('data-current-sprint-id') || '');
        var data = detail.ceremony_data || (detail.meeting || {}).ceremony_data || {};
        var sprints = Array.isArray(agileData.sprints) ? agileData.sprints : [];
        var options = '<option value="">' + (type === 'Backlog Refinement' ? 'No sprint / Product Backlog' : 'Select sprint') + '</option>' + sprints.map(function (sp) { return '<option value="' + escapeHtml(sp.id) + '"' + (String(sp.id) === currentSprint ? ' selected' : '') + '>' + escapeHtml(sp.sprint_name) + ' · ' + escapeHtml(sp.status) + '</option>'; }).join('');
        var extra = '';
        if (type === 'Sprint Planning') extra = ceremonyField('Planning Notes','planning_notes',data.planning_notes,'Scope, goal and planning decisions') + ceremonyField('Capacity / Commitment Notes','capacity_notes',data.capacity_notes,'Availability, constraints or commitment notes');
        if (type === 'Daily Standup') extra = ceremonyField('Yesterday / Completed','yesterday',data.yesterday,'What was completed since the previous standup?') + ceremonyField('Today / Plan','today',data.today,'What is planned next?') + ceremonyField('Blockers','blockers',data.blockers,'Current blockers or dependencies');
        if (type === 'Backlog Refinement') extra = ceremonyField('Refinement Notes','refinement_notes',data.refinement_notes,'Clarifications, estimates and priority changes') + ceremonyField('Stories to Clarify','stories_to_clarify',data.stories_to_clarify,'Items requiring more refinement');
        if (type === 'Sprint Review') extra = ceremonyField('Demo / Delivered','demo_notes',data.demo_notes,'What was demonstrated or delivered?') + ceremonyField('Stakeholder Feedback','stakeholder_feedback',data.stakeholder_feedback,'Feedback, acceptance or follow-up');
        if (type === 'Retrospective') extra = ceremonyField('What Went Well','went_well',data.went_well,'Practices or outcomes to continue') + ceremonyField("What Didn't Go Well",'didnt_go_well',data.didnt_go_well,'Problems, friction or missed expectations') + ceremonyField('Improvements / Actions','improvements',data.improvements,'Start / stop / continue or improvement actions');
        host.innerHTML = '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Agile Ceremony</h3><p class="pm-ui-panel-note">This still uses the common PMS Meetings engine; Sprint context only adds structured Agile notes.</p></div><span class="pm-status-chip pm-status-info">' + escapeHtml(type) + '</span></div><div class="pm-ui-panel-body"><div class="pm-field"><label>Linked Sprint' + (type === 'Backlog Refinement' ? ' (optional)' : ' *') + '</label><select data-pm-meeting-sprint>' + options + '</select></div>' + extra + '</div></div>';
    }

    function hydrateMeetingProjectContext(form, selectedIds, detail) {
        if (!form) return Promise.resolve([]);
        var projectSelect = qs('[data-pm-meeting-project]', form);
        var projectId = currentProjectIdFromSelect(projectSelect);
        detail = detail || form._pmsMeetingDetail || {};
        form._pmsMeetingDetail = detail;
        if (!projectId) {
            configureMeetingTypes(form, '', []);
            renderMeetingAttendeePicker(form, [], []);
            renderMeetingAgileContext(form, null, detail);
            return Promise.resolve([]);
        }
        return Promise.all([fetchProjectMembers(projectId), apiGet('projects/' + encodeURIComponent(projectId))])
            .then(function (results) {
                var members = results[0] || [];
                var projectDetail = results[1] || {};
                var config = projectDetail.configuration || {};
                configureMeetingTypes(form, '', config.meeting_types || []);
                renderMeetingAttendeePicker(form, members, selectedIds || []);
                if (config.feature_flags && config.feature_flags.agile_scrum) {
                    return apiGet('projects/' + encodeURIComponent(projectId) + '/agile/data').then(function (agile) { form._pmsAgileData = agile; renderMeetingAgileContext(form, agile, detail); return members; }).catch(function () { form._pmsAgileData = null; renderMeetingAgileContext(form, null, detail); return members; });
                }
                form._pmsAgileData = null; renderMeetingAgileContext(form, null, detail); return members;
            })
            .catch(function (error) {
                configureMeetingTypes(form, '', []);
                renderMeetingAttendeePicker(form, [], []);
                renderMeetingAgileContext(form, null, detail);
                showToast('Project context not loaded', error.message || 'Unable to load project members/configuration.', 'danger');
                return [];
            });
    }

    function hydrateMeetingProjectSelect(form, preferredProjectId, selectedAttendeeIds, lockProject, detail) {
        if (!form) return;
        var select = qs('[data-pm-meeting-project]', form);
        if (!select) return;
        function apply(projects) {
            populateWorkProjectSelect(select, projects, preferredProjectId || select.value);
            if (lockProject) select.disabled = true;
            hydrateMeetingProjectContext(form, selectedAttendeeIds || [], detail || {});
        }
        if (workProjectCache) {
            apply(workProjectCache);
            return;
        }
        apiGet('projects/data')
            .then(function (data) {
                workProjectCache = (data.projects || []).map(projectFromApi);
                apply(workProjectCache);
            })
            .catch(function (error) {
                select.innerHTML = '<option value="">Projects could not be loaded</option>';
                showToast('Projects not loaded', error.message || 'Unable to load backend projects.', 'danger');
            });
    }

    function openMeetingEditor(detail, preferredProjectId) {
        detail = detail || {};
        var meeting = detail.meeting || {};
        openDrawer(meeting.id ? 'Edit Project Meeting' : 'Project Meeting', meetingDrawerBody(preferredProjectId || meeting.project_id || '', detail));
        var form = qs('[data-pm-meeting-create-form]', drawer || document);
        if (form) form._pmsMeetingDetail = detail;
        hydrateMeetingProjectSelect(form, preferredProjectId || meeting.project_id || '', meetingAttendeeMemberIds(detail), !!meeting.id, detail);
    }

    function openCreateMeeting(source) {
        var meetingId = source ? (source.getAttribute('data-meeting-id') || '') : '';
        if (meetingId) {
            apiGet('meetings/' + encodeURIComponent(meetingId))
                .then(function (detail) { openMeetingEditor(detail, detail.meeting ? detail.meeting.project_id : ''); })
                .catch(function (error) { showToast('Meeting not loaded', error.message || 'Unable to load meeting details.', 'danger'); });
            return;
        }
        var projectScope = source ? source.closest('[data-pm-project-full-page]') : null;
        var projectId = projectScope ? projectScope.getAttribute('data-project-detail-id') : '';
        var preferredType = source ? (source.getAttribute('data-meeting-type') || '') : '';
        var preferredSprint = source ? (source.getAttribute('data-sprint-id') || '') : '';
        var prefill = preferredType ? { meeting: { meeting_type: preferredType, sprint_id: preferredSprint } } : {};
        openMeetingEditor(prefill, projectId);
    }

    function refreshMeetingSurfaces() {
        if (qs('[data-pm-page-root="meetings"]', pageHost || document)) {
            loadPage('meetings', true);
            return;
        }
        var fullProject = qs('[data-pm-project-full-page]', pageHost || document);
        if (fullProject) {
            loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), 'meetings');
        }
    }

    function createMeeting(source) {
        var form = source ? source.closest('[data-pm-meeting-create-form]') : null;
        if (!form) {
            showToast('Meeting form missing', 'The meeting form was not available.', 'danger');
            return;
        }
        var projectNode = qs('[data-pm-meeting-project]', form);
        var titleNode = qs('[data-pm-meeting-title]', form);
        var meetingId = (qs('[data-pm-meeting-id]', form) || {}).value || '';
        var attendeeIds = qsa('[data-pm-meeting-attendee]:checked', form).map(function (node) { return node.value; });
        var payload = {
            project_id: projectNode ? currentProjectIdFromSelect(projectNode) : '',
            title: titleNode ? titleNode.value.trim() : '',
            meeting_type: (qs('[data-pm-meeting-type]', form) || {}).value || 'General Meeting',
            scheduled_at: (qs('[data-pm-meeting-scheduled]', form) || {}).value || '',
            duration_minutes: (qs('[data-pm-meeting-duration]', form) || {}).value || 30,
            status: (qs('[data-pm-meeting-status]', form) || {}).value || 'scheduled',
            agenda: (qs('[data-pm-meeting-agenda]', form) || {}).value || '',
            minutes: (qs('[data-pm-meeting-minutes]', form) || {}).value || '',
            decisions: (qs('[data-pm-meeting-decisions]', form) || {}).value || '',
            attendee_member_ids: attendeeIds,
            sprint_id: (qs('[data-pm-meeting-sprint]', form) || {}).value || '',
            ceremony_data: {}
        };
        qsa('[data-pm-ceremony-field]', form).forEach(function (node) { payload.ceremony_data[node.getAttribute('data-pm-ceremony-field')] = node.value || ''; });
        if (!payload.project_id || !payload.title) {
            showToast('Meeting required', 'Choose a project and enter a meeting title.', 'warning');
            return;
        }
        var path = meetingId ? ('meetings/update/' + encodeURIComponent(meetingId)) : 'meetings/store';
        apiPost(path, payload)
            .then(function () {
                closeDrawer();
                showToast(meetingId ? 'Meeting updated' : 'Meeting created', meetingId ? 'Meeting changes were saved.' : 'Meeting was saved in PMS backend.', 'success');
                refreshMeetingSurfaces();
            })
            .catch(function (error) {
                showToast('Unable to save meeting', error.message || 'Backend rejected the meeting.', 'danger');
            });
    }

    function meetingActionDrawerBody(detail, action) {
        detail = detail || {};
        action = action || {};
        var meeting = detail.meeting || {};
        var members = Array.isArray(detail.members) ? detail.members : [];
        var ownerUserId = Number(action.owner_user_id || 0);
        var ownerName = String(action.owner_name || '');
        var ownerOptions = '<option value="">Unassigned</option>' + members.map(function (member) {
            var memberId = member.project_member_id || member.member_id || member.id || '';
            var selected = (ownerUserId && Number(member.user_id || 0) === ownerUserId) || (!ownerUserId && ownerName && String(member.display_name || '') === ownerName) ? ' selected' : '';
            return '<option value="' + escapeHtml(memberId) + '" data-user-id="' + escapeHtml(member.user_id || '') + '"' + selected + '>' + escapeHtml(member.display_name || 'Project Member') + ' · ' + escapeHtml(member.role_name || 'Member') + '</option>';
        }).join('');
        return '' +
            '<form class="pm-drawer-form" data-pm-meeting-action-form data-meeting-id="' + escapeHtml(meeting.id || '') + '" data-action-id="' + escapeHtml(action.id || '') + '">' +
                '<div class="pm-ui-panel pm-meeting-action-context"><span class="pm-page-eyebrow"><i data-lucide="calendar-check"></i> Source meeting</span><strong>' + escapeHtml(meeting.title || 'Project Meeting') + '</strong><small>' + escapeHtml(meeting.project_title || 'Project') + '</small></div>' +
                '<div class="pm-field"><label>Action Item *</label><input type="text" placeholder="Example: Prepare revised rollout plan" data-pm-meeting-action-title value="' + escapeHtml(action.title || '') + '"></div>' +
                '<div class="pm-field"><label>Description</label><textarea rows="3" placeholder="Decision context, expected outcome or follow-up detail" data-pm-meeting-action-description>' + escapeHtml(action.description || '') + '</textarea></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Owner</label><select data-pm-meeting-action-owner>' + ownerOptions + '</select></div>' +
                '<div class="pm-field"><label>Due Date</label><input type="date" data-pm-meeting-action-due value="' + escapeHtml(action.due_date || '') + '"></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Priority</label><select data-pm-meeting-action-priority>' + ['Critical','High','Normal','Low'].map(function (p) { return '<option value="' + p.toLowerCase() + '"' + (String(action.priority || 'normal').toLowerCase() === p.toLowerCase() ? ' selected' : '') + '>' + p + '</option>'; }).join('') + '</select></div>' +
                '<div class="pm-field"><label>Status</label><select data-pm-meeting-action-status>' + [['open','Open'],['in_progress','In Progress'],['done','Done'],['cancelled','Cancelled']].map(function (entry) { return '<option value="' + entry[0] + '"' + (String(action.status || 'open') === entry[0] ? ' selected' : '') + '>' + entry[1] + '</option>'; }).join('') + '</select></div></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="save-meeting-action"><i data-lucide="save"></i> ' + (action.id ? 'Update Action' : 'Save Action') + '</button></div>' +
            '</form>';
    }

    function openMeetingActionDrawer(source) {
        var meetingId = source ? (source.getAttribute('data-meeting-id') || ((source.closest('[data-meeting-id]') || {}).getAttribute ? source.closest('[data-meeting-id]').getAttribute('data-meeting-id') : '')) : '';
        var actionId = source ? (source.getAttribute('data-action-id') || '') : '';
        if (!meetingId) {
            showToast('Select a meeting', 'Open a meeting before adding an action item.', 'warning');
            return;
        }
        apiGet('meetings/' + encodeURIComponent(meetingId))
            .then(function (detail) {
                var action = {};
                if (actionId) {
                    action = (detail.actions || []).find(function (row) { return String(row.id) === String(actionId); }) || {};
                }
                openDrawer(action.id ? 'Edit Meeting Action' : 'Meeting Action Item', meetingActionDrawerBody(detail, action));
            })
            .catch(function (error) { showToast('Meeting not loaded', error.message || 'Unable to load meeting context.', 'danger'); });
    }

    function saveMeetingAction(source) {
        var form = source ? source.closest('[data-pm-meeting-action-form]') : null;
        if (!form) return;
        var meetingId = form.getAttribute('data-meeting-id') || '';
        var actionId = form.getAttribute('data-action-id') || '';
        var owner = qs('[data-pm-meeting-action-owner]', form);
        var payload = {
            meeting_id: meetingId,
            title: ((qs('[data-pm-meeting-action-title]', form) || {}).value || '').trim(),
            description: (qs('[data-pm-meeting-action-description]', form) || {}).value || '',
            project_member_id: owner ? owner.value : '',
            clear_assignee: owner ? !owner.value : true,
            due_date: (qs('[data-pm-meeting-action-due]', form) || {}).value || '',
            priority: (qs('[data-pm-meeting-action-priority]', form) || {}).value || 'normal',
            status: (qs('[data-pm-meeting-action-status]', form) || {}).value || 'open'
        };
        if (!payload.title) {
            showToast('Action title required', 'Enter the follow-up action before saving.', 'warning');
            return;
        }
        var path = actionId ? ('meetings/action-items/update/' + encodeURIComponent(actionId)) : 'meetings/action-items/store';
        apiPost(path, payload)
            .then(function () {
                closeDrawer();
                showToast(actionId ? 'Action updated' : 'Action created', 'Meeting follow-up was saved.', 'success');
                refreshMeetingSurfaces();
            })
            .catch(function (error) { showToast('Unable to save action', error.message || 'Backend rejected the action item.', 'danger'); });
    }

    function convertMeetingAction(source) {
        var actionId = source ? (source.getAttribute('data-action-id') || '') : '';
        if (!actionId) {
            showToast('Action missing', 'Select a real meeting action to convert.', 'warning');
            return;
        }
        apiPost('meetings/action-items/convert/' + encodeURIComponent(actionId), {})
            .then(function (data) {
                showToast('Action converted', 'Work item ' + (data.work_item_id ? '#' + data.work_item_id : '') + ' was created and linked to the meeting action.', 'success');
                refreshMeetingSurfaces();
            })
            .catch(function (error) { showToast('Conversion failed', error.message || 'Unable to convert meeting action.', 'danger'); });
    }

    function updateMeetingActionStatus(source, status) {
        var actionId = source ? (source.getAttribute('data-action-id') || '') : '';
        if (!actionId) return;
        apiPost('meetings/action-items/update/' + encodeURIComponent(actionId), { status: status })
            .then(function () { showToast('Action updated', 'Action status was saved.', 'success'); refreshMeetingSurfaces(); })
            .catch(function (error) { showToast('Action update failed', error.message || 'Unable to update action status.', 'danger'); });
    }

    function meetingCeremonyDetailHtml(detail) {
        detail = detail || {};
        var meeting = detail.meeting || {}, type = meeting.meeting_type || '', sprint = detail.sprint || {}, data = detail.ceremony_data || meeting.ceremony_data || {};
        if (!isAgileCeremonyMeetingType(type)) return '';
        var labels = {planning_notes:'Planning Notes',capacity_notes:'Capacity / Commitment',yesterday:'Yesterday / Completed',today:'Today / Plan',blockers:'Blockers',refinement_notes:'Refinement Notes',stories_to_clarify:'Stories to Clarify',demo_notes:'Demo / Delivered',stakeholder_feedback:'Stakeholder Feedback',went_well:'What Went Well',didnt_go_well:"What Didn't Go Well",improvements:'Improvements / Actions'};
        var rows = Object.keys(labels).filter(function (key) { return String(data[key] || '').trim() !== ''; }).map(function (key) { return '<div class="pm-field"><label>' + escapeHtml(labels[key]) + '</label><div class="pm-ui-panel-note">' + escapeHtml(data[key]) + '</div></div>'; }).join('');
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Agile Ceremony</h3><p class="pm-ui-panel-note">Structured ceremony context stored on the common meeting record.</p></div><span class="pm-status-chip pm-status-info">' + escapeHtml(type) + '</span></div><div class="pm-ui-panel-body"><div class="pm-field"><label>Linked Sprint</label><div class="pm-ui-panel-note">' + escapeHtml(sprint.sprint_name || (meeting.sprint_id ? 'Sprint #' + meeting.sprint_id : 'Product Backlog')) + '</div></div>' + (rows || '<div class="pm-ui-panel-note">No structured ceremony notes captured yet.</div>') + '</div></div>';
    }

    function meetingDetailDrawerBody(detail) {
        detail = detail || {};
        var meeting = detail.meeting || {};
        var attendees = Array.isArray(detail.attendees) ? detail.attendees : [];
        var actions = Array.isArray(detail.actions) ? detail.actions : [];
        var documents = Array.isArray(detail.documents) ? detail.documents : [];
        var attendeeHtml = attendees.length ? attendees.map(function (a) { return '<span class="pm-status-chip">' + escapeHtml(a.display_name || 'Attendee') + '</span>'; }).join('') : '<span class="pm-ui-panel-note">No attendees selected.</span>';
        var actionHtml = actions.length ? actions.map(function (a) {
            var linked = Number(a.work_item_id || 0) > 0;
            return '<div class="pm-ui-row" data-meeting-action-row="' + escapeHtml(a.id || '') + '"><span class="pm-ui-dot ' + (linked ? 'green' : 'cyan') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml(a.title || 'Action') + '</div><div class="pm-ui-row-sub">' + escapeHtml((a.owner_name || 'Unassigned') + ' · ' + (a.due_date || 'No due date') + ' · ' + String(a.status || 'open').replace(/_/g, ' ')) + '</div></div>' + (linked ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(a.work_item_id) + '">' + escapeHtml(a.work_item_code || 'Open Work') + '</button>' : '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="convert-action-item" data-action-id="' + escapeHtml(a.id) + '">Convert</button>') + '</div>';
        }).join('') : '<div class="pm-project-empty-hint"><i data-lucide="list-checks"></i><strong>No action items yet.</strong><span>Capture follow-up work from this meeting.</span></div>';
        return '<div class="pm-drawer-form" data-meeting-id="' + escapeHtml(meeting.id || '') + '">' +
            '<div class="pm-ui-chip-row"><span class="pm-status-chip ' + statusChipClass(meeting.status) + '">' + escapeHtml(String(meeting.status || 'scheduled').replace(/_/g, ' ')) + '</span><span class="pm-status-chip">' + escapeHtml(meeting.meeting_type || 'Meeting') + '</span></div>' +
            '<div class="pm-ui-panel"><h3>' + escapeHtml(meeting.title || 'Project Meeting') + '</h3><p class="pm-ui-panel-note">' + escapeHtml(meeting.project_title || 'Project') + ' · ' + escapeHtml(projectMeetingDateText(meeting)) + '</p></div>' +
            '<div class="pm-field"><label>Attendees</label><div class="pm-ui-chip-row">' + attendeeHtml + '</div></div>' +
            '<div class="pm-field"><label>Agenda</label><div class="pm-ui-panel-note">' + escapeHtml(meeting.agenda || 'Agenda not added yet.') + '</div></div>' +
            '<div class="pm-field"><label>Minutes</label><div class="pm-ui-panel-note">' + escapeHtml(meeting.minutes || 'Minutes not captured yet.') + '</div></div>' +
            '<div class="pm-field"><label>Decisions</label><div class="pm-ui-panel-note">' + escapeHtml(meeting.decisions || 'No decisions recorded yet.') + '</div></div>' + meetingCeremonyDetailHtml(detail) +
            '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Documents</h3><p class="pm-ui-panel-note">Files linked to this meeting.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="upload-document" data-document-project-id="' + escapeHtml(meeting.project_id || '') + '" data-document-link-type="meeting" data-document-link-id="' + escapeHtml(meeting.id || '') + '"><i data-lucide="paperclip"></i> Attach</button></div><div class="pm-ui-scroll-list">' + workDocumentHtml(documents) + '</div></div>' +
            '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Action items</h3><p class="pm-ui-panel-note">Meeting follow-up linked to project execution.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-action-item" data-meeting-id="' + escapeHtml(meeting.id || '') + '">Add</button></div><div class="pm-ui-scroll-list">' + actionHtml + '</div></div>' +
            '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Close</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-meeting" data-meeting-id="' + escapeHtml(meeting.id || '') + '"><i data-lucide="edit-3"></i> Edit Meeting</button></div>' +
        '</div>';
    }

    function openMeetingDetailDrawer(source) {
        var meetingId = source ? (source.getAttribute('data-meeting-id') || '') : '';
        if (!meetingId) return;
        apiGet('meetings/' + encodeURIComponent(meetingId))
            .then(function (detail) {
                openDrawer('Meeting Details', meetingDetailDrawerBody(detail));
                if (typeof URLSearchParams !== 'undefined') {
                    var actionId = Number(new URLSearchParams(window.location.search || '').get('pm_meeting_action_id') || 0);
                    if (actionId > 0 && drawer) {
                        window.setTimeout(function () {
                            var row = qs('[data-meeting-action-row="' + actionId + '"]', drawer);
                            if (row) {
                                row.classList.add('pm-is-search-deep-linked');
                                row.scrollIntoView({ block: 'center', behavior: 'smooth' });
                            }
                        }, 20);
                    }
                }
            })
            .catch(function (error) { showToast('Meeting not loaded', error.message || 'Unable to load meeting details.', 'danger'); });
    }

    function projectIdFromSource(source) {
        if (!source) return '';
        var direct = source.getAttribute('data-project-id') || source.getAttribute('data-document-project-id') || '';
        if (direct) return direct;
        var full = source.closest('[data-pm-project-full-page]');
        if (full) return full.getAttribute('data-project-detail-id') || '';
        var detail = source.closest('[data-project-detail-id]');
        if (detail) return detail.getAttribute('data-project-detail-id') || '';
        return '';
    }

    function commentTypeOptions(current) {
        current = String(current || 'comment').toLowerCase();
        return ['comment', 'update', 'decision', 'blocker', 'question'].map(function (type) {
            var label = type.charAt(0).toUpperCase() + type.slice(1);
            return '<option value="' + type + '"' + (current === type ? ' selected' : '') + '>' + label + '</option>';
        }).join('');
    }

    function commentDrawerBody(projectId, options) {
        options = options || {};
        var mode = options.mode || 'create';
        var commentId = options.commentId || '';
        var parentId = options.parentId || '';
        var body = options.body || '';
        var type = options.type || 'comment';
        var heading = mode === 'edit' ? 'Edit project discussion' : (mode === 'reply' ? 'Reply to discussion' : 'Add project discussion');
        var button = mode === 'edit' ? 'Save Changes' : (mode === 'reply' ? 'Post Reply' : 'Post Update');
        return '' +
            '<form class="pm-drawer-form" data-pm-project-comment-form data-project-id="' + escapeHtml(projectId || '') + '" data-comment-mode="' + escapeHtml(mode) + '" data-comment-id="' + escapeHtml(commentId) + '" data-parent-comment-id="' + escapeHtml(parentId) + '">' +
                '<div class="pm-ui-panel"><h3>' + escapeHtml(heading) + '</h3><p class="pm-ui-panel-note">Keep project decisions, blockers and delivery updates in project context.</p></div>' +
                '<div class="pm-field"><label>Post Type</label><select data-pm-project-comment-type>' + commentTypeOptions(type) + '</select></div>' +
                '<div class="pm-field"><label>Message</label><textarea rows="6" maxlength="8000" data-pm-project-comment-body placeholder="Write a concise project update, decision, blocker, question, or discussion note">' + escapeHtml(body) + '</textarea><small class="pm-field-hint">Visible to active members of this project.</small></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="project-comment-save"><i data-lucide="send"></i> ' + button + '</button></div>' +
            '</form>';
    }

    function openProjectCommentDrawer(source, options) {
        options = options || {};
        var projectId = options.projectId || projectIdFromSource(source);
        if (!projectId) {
            showToast('Project required', 'Open a project before posting a project discussion.', 'warning');
            return;
        }
        openDrawer(options.mode === 'edit' ? 'Edit Discussion' : (options.mode === 'reply' ? 'Reply' : 'Project Discussion'), commentDrawerBody(projectId, options));
    }

    function saveProjectComment(source) {
        var form = source ? source.closest('[data-pm-project-comment-form]') : null;
        if (!form) return;
        var projectId = form.getAttribute('data-project-id') || '';
        var mode = form.getAttribute('data-comment-mode') || 'create';
        var commentId = form.getAttribute('data-comment-id') || '';
        var parentId = form.getAttribute('data-parent-comment-id') || '';
        var typeNode = qs('[data-pm-project-comment-type]', form);
        var bodyNode = qs('[data-pm-project-comment-body]', form);
        var body = bodyNode ? bodyNode.value.trim() : '';
        if (!projectId || !body) {
            showToast('Message required', 'Enter a project discussion message.', 'warning');
            return;
        }
        var payload = {
            object_type: 'project',
            object_id: projectId,
            project_id: projectId,
            comment_type: typeNode ? typeNode.value : 'comment',
            body: body
        };
        if (parentId) payload.parent_comment_id = parentId;
        var path = mode === 'edit' && commentId ? 'comments/update/' + encodeURIComponent(commentId) : 'comments/store';
        source.disabled = true;
        apiPost(path, payload)
            .then(function () {
                closeDrawer();
                showToast(mode === 'edit' ? 'Discussion updated' : (mode === 'reply' ? 'Reply posted' : 'Discussion posted'), 'Project communication was saved.', 'success');
                refreshOpenProjectDetail(projectId, 'activity');
            })
            .catch(function (error) {
                showToast('Discussion not saved', error.message || 'Unable to save project communication.', 'danger');
            })
            .finally(function () { source.disabled = false; });
    }

    function postInlineProjectDiscussion(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') || '' : '';
        var composer = source ? source.closest('[data-pm-project-discussion-composer]') : null;
        var bodyNode = composer ? qs('[data-pm-discussion-body]', composer) : null;
        var typeNode = composer ? qs('[data-pm-discussion-type]', composer) : null;
        var body = bodyNode ? bodyNode.value.trim() : '';
        if (!projectId || !body) {
            showToast('Message required', 'Enter a discussion message before posting.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('comments/store', {
            object_type: 'project', object_id: projectId, project_id: projectId,
            comment_type: typeNode ? typeNode.value : 'comment', body: body
        }).then(function () {
            showToast('Discussion posted', 'Your project update is now visible to the team.', 'success');
            refreshOpenProjectDetail(projectId, 'activity');
        }).catch(function (error) {
            showToast('Discussion not posted', error.message || 'Unable to post the project update.', 'danger');
        }).finally(function () { source.disabled = false; });
    }

    function editProjectDiscussion(source) {
        var row = source ? source.closest('[data-pm-discussion-id]') : null;
        if (!row) return;
        openProjectCommentDrawer(source, {
            projectId: row.getAttribute('data-project-id') || projectIdFromSource(source),
            mode: 'edit',
            commentId: row.getAttribute('data-pm-discussion-id') || '',
            type: row.getAttribute('data-comment-type') || 'comment',
            body: row.getAttribute('data-comment-body') || ''
        });
    }

    function replyProjectDiscussion(source) {
        var row = source ? source.closest('[data-pm-discussion-id]') : null;
        if (!row) return;
        openProjectCommentDrawer(source, {
            projectId: row.getAttribute('data-project-id') || projectIdFromSource(source),
            mode: 'reply',
            parentId: row.getAttribute('data-pm-discussion-id') || '',
            type: 'comment'
        });
    }

    function deleteProjectDiscussion(source) {
        var row = source ? source.closest('[data-pm-discussion-id]') : null;
        var commentId = row ? row.getAttribute('data-pm-discussion-id') || '' : '';
        var projectId = row ? row.getAttribute('data-project-id') || projectIdFromSource(source) : '';
        if (!commentId || !projectId) return;
        if (!window.confirm('Remove this project discussion post?')) return;
        source.disabled = true;
        apiPost('comments/delete/' + encodeURIComponent(commentId), {})
            .then(function () {
                showToast('Discussion removed', 'The discussion post was removed from the project.', 'success');
                refreshOpenProjectDetail(projectId, 'activity');
            })
            .catch(function (error) {
                showToast('Discussion not removed', error.message || 'Unable to remove this discussion post.', 'danger');
            })
            .finally(function () { source.disabled = false; });
    }

    function setProjectDiscussionThreadStatus(source, status) {
        var row = source ? source.closest('[data-pm-discussion-id]') : null;
        var commentId = row ? row.getAttribute('data-pm-discussion-id') || '' : '';
        var projectId = row ? row.getAttribute('data-project-id') || projectIdFromSource(source) : '';
        if (!commentId || !projectId) return;
        source.disabled = true;
        apiPost('comments/thread-status/' + encodeURIComponent(commentId), { status: status })
            .then(function () {
                showToast(status === 'resolved' ? 'Thread resolved' : 'Thread reopened', status === 'resolved' ? 'This project discussion is now closed to replies.' : 'Replies can be added to this project discussion again.', 'success');
                refreshOpenProjectDetail(projectId, 'activity');
            })
            .catch(function (error) {
                showToast('Thread not updated', error.message || 'Unable to change discussion thread status.', 'danger');
            })
            .finally(function () { source.disabled = false; });
    }

    var activeContextDiscussion = null;
    var lastOpenedDiscussionDeepLink = '';

    function contextDiscussionMeta(type) {
        type = String(type || '').toLowerCase();
        var map = {
            project: { label: 'Project', icon: 'folder-kanban' },
            work_item: { label: 'Work Item', icon: 'list-checks' },
            milestone: { label: 'Milestone', icon: 'flag' },
            meeting: { label: 'Meeting', icon: 'calendar-days' },
            meeting_action: { label: 'Meeting Action', icon: 'list-todo' },
            sprint: { label: 'Sprint', icon: 'calendar-range' },
            release: { label: 'Release', icon: 'package-check' },
            document: { label: 'Document', icon: 'file-text' },
            timesheet: { label: 'Timesheet', icon: 'timer' }
        };
        return map[type] || { label: 'Context', icon: 'messages-square' };
    }

    function formatContextFileSize(bytes) {
        bytes = Math.max(0, Number(bytes || 0));
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(bytes < 10240 ? 1 : 0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(bytes < 10 * 1024 * 1024 ? 1 : 0) + ' MB';
    }

    function contextMentionables(data) {
        data = data || {};
        var source = data.mentionables || {};
        var items = [];
        (Array.isArray(source.users) ? source.users : []).forEach(function (item) {
            items.push({ type: 'user', id: String(item.id || ''), name: String(item.name || ''), detail: String(item.detail || item.email || 'Project Member') });
        });
        (Array.isArray(source.teams) ? source.teams : []).forEach(function (item) {
            items.push({ type: 'team', id: String(item.id || ''), name: String(item.name || ''), detail: String(item.detail || 'Project Team') });
        });
        return items.filter(function (item) { return item.id && item.name; });
    }

    function normalizeContextMentionTargets(targets) {
        var seen = {};
        var result = [];
        (Array.isArray(targets) ? targets : []).forEach(function (item) {
            if (!item) return;
            var type = String(item.type || '').toLowerCase();
            var id = String(item.id || '');
            var name = String(item.name || '');
            if ((type !== 'user' && type !== 'team') || !id || !name) return;
            var key = type + ':' + id;
            if (seen[key]) return;
            seen[key] = true;
            result.push({ type: type, id: id, name: name, key: key });
        });
        return result;
    }

    function contextMentionTargetsFromForm(form) {
        var input = qs('[data-pm-context-comment-mentions]', form);
        if (!input) return [];
        try {
            return normalizeContextMentionTargets(JSON.parse(input.value || '[]'));
        } catch (ignore) {
            return [];
        }
    }

    function contextMentionChipsHtml(targets) {
        targets = normalizeContextMentionTargets(targets);
        if (!targets.length) return '';
        return targets.map(function (item) {
            return '<span class="pm-context-mention-chip ' + (item.type === 'team' ? 'pm-is-team' : '') + '"><i data-lucide="' + (item.type === 'team' ? 'users' : 'user') + '"></i>@' + escapeHtml(item.name) + '<button type="button" data-pm-action="context-mention-remove" data-mention-key="' + escapeHtml(item.key) + '" aria-label="Remove mention"><i data-lucide="x"></i></button></span>';
        }).join('');
    }

    function setContextMentionTargets(form, targets) {
        var normalized = normalizeContextMentionTargets(targets);
        var input = qs('[data-pm-context-comment-mentions]', form);
        if (input) input.value = JSON.stringify(normalized);
        var chips = qs('[data-pm-context-mention-chips]', form);
        if (chips) chips.innerHTML = contextMentionChipsHtml(normalized);
        initLucide();
    }

    function renderContextMentionSuggestions(textarea) {
        var form = textarea ? textarea.closest('[data-pm-context-comment-form]') : null;
        var menu = form ? qs('[data-pm-context-mention-menu]', form) : null;
        if (!form || !menu || !activeContextDiscussion) return;
        var caret = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
        var before = textarea.value.slice(0, caret);
        var match = before.match(/@([^@\n]{0,40})$/);
        if (!match) {
            menu.hidden = true;
            menu.innerHTML = '';
            return;
        }
        var query = String(match[1] || '').trim().toLowerCase();
        var start = caret - match[0].length;
        var selected = {};
        contextMentionTargetsFromForm(form).forEach(function (item) { selected[item.key] = true; });
        var items = contextMentionables(activeContextDiscussion.data).filter(function (item) {
            var haystack = (item.name + ' ' + item.detail).toLowerCase();
            return !selected[item.type + ':' + item.id] && (!query || haystack.indexOf(query) !== -1);
        }).slice(0, 8);
        if (!items.length) {
            menu.hidden = true;
            menu.innerHTML = '';
            return;
        }
        menu.innerHTML = items.map(function (item) {
            return '<button type="button" class="pm-context-mention-option" data-pm-action="context-mention-select" data-mention-type="' + escapeHtml(item.type) + '" data-mention-id="' + escapeHtml(item.id) + '" data-mention-name="' + escapeHtml(item.name) + '" data-mention-start="' + start + '" data-mention-end="' + caret + '"><span><i data-lucide="' + (item.type === 'team' ? 'users' : 'user') + '"></i></span><div><strong>' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(item.detail) + '</small></div><em>' + (item.type === 'team' ? 'Team' : 'User') + '</em></button>';
        }).join('');
        menu.hidden = false;
        initLucide();
    }

    function insertContextMention(source) {
        var form = source ? source.closest('[data-pm-context-comment-form]') : null;
        var textarea = form ? qs('[data-pm-context-comment-body]', form) : null;
        if (!form || !textarea) return;
        var type = source.getAttribute('data-mention-type') || '';
        var id = source.getAttribute('data-mention-id') || '';
        var name = source.getAttribute('data-mention-name') || '';
        var start = Math.max(0, parseInt(source.getAttribute('data-mention-start') || '0', 10) || 0);
        var end = Math.max(start, parseInt(source.getAttribute('data-mention-end') || String(start), 10) || start);
        var marker = '@' + name;
        textarea.value = textarea.value.slice(0, start) + marker + ' ' + textarea.value.slice(end);
        var caret = start + marker.length + 1;
        textarea.focus();
        if (typeof textarea.setSelectionRange === 'function') textarea.setSelectionRange(caret, caret);
        var targets = contextMentionTargetsFromForm(form);
        targets.push({ type: type, id: id, name: name, key: type + ':' + id });
        setContextMentionTargets(form, targets);
        var menu = qs('[data-pm-context-mention-menu]', form);
        if (menu) { menu.hidden = true; menu.innerHTML = ''; }
    }

    function removeContextMention(source) {
        var form = source ? source.closest('[data-pm-context-comment-form]') : null;
        var textarea = form ? qs('[data-pm-context-comment-body]', form) : null;
        if (!form) return;
        var key = source.getAttribute('data-mention-key') || '';
        var targets = contextMentionTargetsFromForm(form);
        var removed = null;
        targets = targets.filter(function (item) {
            if (item.key === key) { removed = item; return false; }
            return true;
        });
        setContextMentionTargets(form, targets);
        if (textarea && removed) {
            var marker = '@' + removed.name;
            var index = textarea.value.indexOf(marker);
            if (index !== -1) textarea.value = textarea.value.slice(0, index) + textarea.value.slice(index + marker.length).replace(/^\s/, '');
        }
    }

    function contextCommentBodyHtml(item) {
        var html = escapeHtml(item && item.body || '').replace(/\n/g, '<br>');
        var mentions = normalizeContextMentionTargets(item && item.mentions || []).sort(function (a, b) { return b.name.length - a.name.length; });
        mentions.forEach(function (mention) {
            var marker = escapeHtml('@' + mention.name);
            var replacement = '<span class="pm-context-mention ' + (mention.type === 'team' ? 'pm-is-team' : '') + '">' + marker + '</span>';
            html = html.split(marker).join(replacement);
        });
        return html;
    }

    function contextCommentAttachmentsHtml(item) {
        var attachments = Array.isArray(item && item.attachments) ? item.attachments : [];
        if (!attachments.length) return '';
        return '<div class="pm-context-attachments">' + attachments.map(function (attachment) {
            return '<button type="button" class="pm-context-attachment" data-pm-action="context-attachment-download" data-attachment-id="' + escapeHtml(attachment.id || '') + '"><i data-lucide="paperclip"></i><span><strong>' + escapeHtml(attachment.original_file_name || 'Attachment') + '</strong><small>' + escapeHtml(formatContextFileSize(attachment.file_size)) + '</small></span><i data-lucide="download"></i></button>';
        }).join('') + '</div>';
    }

    function contextDiscussionRows(comments) {
        comments = Array.isArray(comments) ? comments : [];
        if (!comments.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="messages-square"></i><strong>No discussion yet.</strong><span>Start a contextual discussion for this record.</span></div>';
        }
        var byParent = {};
        comments.forEach(function (item) {
            var parent = item.parent_comment_id ? String(item.parent_comment_id) : 'root';
            if (!byParent[parent]) byParent[parent] = [];
            byParent[parent].push(item);
        });
        var roots = (byParent.root || []).slice().reverse();
        function renderNode(item, depth) {
            depth = depth || 0;
            var meta = discussionTypeMeta(item.comment_type);
            var resolved = Number(item.is_resolved || 0) === 1;
            var actions = '<button class="pm-link-btn" type="button" data-pm-action="share-context-message" data-context-type="comment" data-context-id="' + escapeHtml(item.id || '') + '"><i data-lucide="send"></i> Share</button><button class="pm-link-btn" type="button" data-pm-action="context-comment-copy-link"><i data-lucide="link-2"></i> Copy link</button>';
            if (Number(item.can_reply || 0) === 1) {
                actions += '<button class="pm-link-btn" type="button" data-pm-action="context-comment-reply"><i data-lucide="reply"></i> Reply</button>';
            }
            if (Number(item.can_edit || 0) === 1) {
                actions += '<button class="pm-link-btn" type="button" data-pm-action="context-comment-edit"><i data-lucide="pencil"></i> Edit</button>';
            }
            if (Number(item.can_delete || 0) === 1) {
                actions += '<button class="pm-link-btn pm-link-danger" type="button" data-pm-action="context-comment-delete"><i data-lucide="trash-2"></i> Remove</button>';
            }
            if (Number(item.can_resolve || 0) === 1) {
                actions += '<button class="pm-link-btn" type="button" data-pm-action="' + (resolved ? 'context-thread-reopen' : 'context-thread-resolve') + '"><i data-lucide="' + (resolved ? 'rotate-ccw' : 'check-circle-2') + '"></i> ' + (resolved ? 'Reopen' : 'Resolve') + '</button>';
            }
            var children = byParent[String(item.id || '')] || [];
            var childHtml = depth < 4 ? children.map(function (child) { return renderNode(child, depth + 1); }).join('') : '';
            var stateChips = '';
            if (Number(item.is_unread || 0) === 1) stateChips += '<span class="pm-status-chip pm-status-info"><i data-lucide="circle-dot"></i> Unread</span>';
            if (Number(item.is_mentioned || 0) === 1) stateChips += '<span class="pm-status-chip pm-status-warning"><i data-lucide="at-sign"></i> Mentioned</span>';
            return '<article id="pm-comment-' + escapeHtml(item.id || '') + '" class="pm-context-comment' + (depth ? ' pm-context-comment-reply' : '') + (resolved && !depth ? ' pm-is-resolved' : '') + (Number(item.is_unread || 0) === 1 ? ' pm-is-unread' : '') + '" data-pm-context-comment-id="' + escapeHtml(item.id || '') + '" data-comment-type="' + escapeHtml(item.comment_type || 'comment') + '" data-comment-body="' + escapeHtml(item.body || '') + '">' +
                '<div class="pm-context-comment-head"><div class="pm-discussion-author"><span class="pm-discussion-avatar">' + escapeHtml(String(item.created_by_name || 'P').charAt(0).toUpperCase()) + '</span><div><strong>' + escapeHtml(item.created_by_name || 'Project Member') + '</strong><span>' + escapeHtml(item.created_at || '') + (item.is_edited ? ' · edited' : '') + '</span></div></div><div class="pm-ui-chip-row">' + stateChips + '<span class="pm-status-chip ' + meta.cls + '"><i data-lucide="' + meta.icon + '"></i> ' + meta.label + '</span>' + (resolved && !depth ? '<span class="pm-status-chip pm-status-active"><i data-lucide="check-circle-2"></i> Resolved</span>' : '') + '</div></div>' +
                '<div class="pm-context-comment-body">' + contextCommentBodyHtml(item) + '</div>' +
                contextCommentAttachmentsHtml(item) +
                (actions ? '<div class="pm-context-comment-actions">' + actions + '</div>' : '') +
                (childHtml ? '<div class="pm-context-comment-replies">' + childHtml + '</div>' : '') +
            '</article>';
        }
        return roots.map(function (item) { return renderNode(item, 0); }).join('');
    }

    function contextDiscussionComposer(contextData, options) {
        contextData = contextData || {};
        options = options || {};
        if (Number(contextData.feature_enabled || 0) !== 1 && options.mode !== 'edit') {
            return '<div class="pm-ui-note"><strong>Project discussions disabled</strong><span>Existing discussion remains readable, but new posts are disabled by this project configuration.</span></div>';
        }
        if (Number(contextData.can_post || 0) !== 1 && options.mode !== 'edit') {
            return '<div class="pm-ui-note"><strong>Read only</strong><span>You can view this discussion, but your project role does not allow posting.</span></div>';
        }
        var mode = options.mode || 'create';
        var type = options.type || 'comment';
        var body = options.body || '';
        var parentId = options.parentId || '';
        var commentId = options.commentId || '';
        var mentions = normalizeContextMentionTargets(options.mentions || []);
        var label = mode === 'edit' ? 'Save Changes' : (mode === 'reply' ? 'Post Reply' : 'Post');
        var helper = mode === 'reply' ? 'Replying inside this discussion thread.' : (mode === 'edit' ? 'Editing your existing discussion post.' : 'This discussion stays attached to the original PMS record.');
        return '<form class="pm-context-composer" data-pm-context-comment-form data-comment-mode="' + escapeHtml(mode) + '" data-comment-id="' + escapeHtml(commentId) + '" data-parent-comment-id="' + escapeHtml(parentId) + '">' +
            '<input type="hidden" data-pm-context-comment-mentions value="' + escapeHtml(JSON.stringify(mentions)) + '">' +
            '<div class="pm-context-composer-head"><select data-pm-context-comment-type>' + commentTypeOptions(type) + '</select><span>' + escapeHtml(helper) + '</span></div>' +
            '<div class="pm-context-composer-editor"><textarea rows="4" maxlength="8000" data-pm-context-comment-body placeholder="Write a comment. Type @ to mention a project member or team.">' + escapeHtml(body) + '</textarea><div class="pm-context-mention-menu" data-pm-context-mention-menu hidden></div></div>' +
            '<div class="pm-context-mention-chips" data-pm-context-mention-chips>' + contextMentionChipsHtml(mentions) + '</div>' +
            '<div class="pm-context-composer-tools"><label class="pm-context-attachment-picker"><i data-lucide="paperclip"></i><span>Add attachments</span><input type="file" multiple data-pm-context-comment-files accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.md,.png,.jpg,.jpeg,.webp"></label><span>Up to 5 files · 10 MB each. Type <strong>@</strong> for mentions.</span></div>' +
            '<div class="pm-context-composer-actions">' + (mode !== 'create' ? '<button class="pm-btn" type="button" data-pm-action="context-comment-cancel-edit">Cancel</button>' : '<span class="pm-ui-panel-note">Visible to project members with discussion access.</span>') + '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="context-comment-save"><i data-lucide="send"></i> ' + label + '</button></div>' +
        '</form>';
    }

    function contextDiscussionDrawerBody(data, composerOptions) {
        data = data || {};
        var ctx = data.context || {};
        var readState = data.read_state || {};
        var meta = contextDiscussionMeta(ctx.object_type);
        var title = ctx.title || meta.label;
        var code = ctx.code ? '<span class="pm-status-chip">' + escapeHtml(ctx.code) + '</span>' : '';
        var readChips = '';
        if (Number(readState.unread_count || 0) > 0) readChips += '<span class="pm-status-chip pm-status-info">' + escapeHtml(readState.unread_count) + ' unread</span>';
        if (Number(readState.unread_mention_count || 0) > 0) readChips += '<span class="pm-status-chip pm-status-warning"><i data-lucide="at-sign"></i> ' + escapeHtml(readState.unread_mention_count) + ' mention' + (Number(readState.unread_mention_count) === 1 ? '' : 's') + '</span>';
        return '<section class="pm-context-discussion" data-pm-context-discussion data-context-type="' + escapeHtml(ctx.object_type || '') + '" data-context-id="' + escapeHtml(ctx.object_id || '') + '" data-project-id="' + escapeHtml(ctx.project_id || '') + '">' +
            '<div class="pm-context-discussion-source"><span class="pm-context-discussion-icon"><i data-lucide="' + meta.icon + '"></i></span><div><span class="pm-page-eyebrow">' + escapeHtml(meta.label) + ' discussion</span><h3>' + escapeHtml(title) + '</h3><p>' + escapeHtml((ctx.project_code ? ctx.project_code + ' · ' : '') + (ctx.project_title || 'Project') + (ctx.subtitle ? ' · ' + ctx.subtitle : '')) + '</p></div><div class="pm-ui-chip-row">' + readChips + code + '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="share-context-message" data-context-type="' + escapeHtml(ctx.object_type || '') + '" data-context-id="' + escapeHtml(ctx.object_id || '') + '"><i data-lucide="send"></i> Share to Messages</button><button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="context-copy-link"><i data-lucide="link-2"></i> Copy context link</button><button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="context-comment-refresh"><i data-lucide="refresh-cw"></i> Refresh</button></div></div>' +
            contextDiscussionComposer(ctx, composerOptions || {}) +
            '<div class="pm-context-discussion-list">' + contextDiscussionRows(data.comments || []) + '</div>' +
        '</section>';
    }

    function focusContextComment(commentId) {
        commentId = String(commentId || '');
        if (!commentId) return;
        window.setTimeout(function () {
            var row = document.getElementById('pm-comment-' + commentId);
            if (!row) return;
            row.classList.add('pm-is-deep-linked');
            if (typeof row.scrollIntoView === 'function') row.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }, 80);
    }

    function markContextDiscussionRead(objectType, objectId) {
        if (!objectType || !objectId) return;
        apiPost('comments/read', { object_type: objectType, object_id: objectId }).then(function (data) {
            if (activeContextDiscussion && activeContextDiscussion.objectType === objectType && String(activeContextDiscussion.objectId) === String(objectId)) {
                activeContextDiscussion.data.read_state = data.read_state || activeContextDiscussion.data.read_state || {};
            }
        }).catch(function () {
            // Read-state is supportive collaboration metadata; it must never block discussion access.
        });
    }

    function loadContextDiscussion(objectType, objectId, composerOptions) {
        objectType = String(objectType || '').toLowerCase();
        objectId = String(objectId || '');
        composerOptions = composerOptions || {};
        if (!objectType || !objectId) {
            return Promise.reject(new Error('Discussion context is required.'));
        }
        return apiGet('comments/data?object_type=' + encodeURIComponent(objectType) + '&object_id=' + encodeURIComponent(objectId)).then(function (data) {
            activeContextDiscussion = { objectType: objectType, objectId: objectId, data: data || {} };
            openDrawer('Context Discussion', contextDiscussionDrawerBody(data || {}, composerOptions));
            if (composerOptions.focusCommentId) focusContextComment(composerOptions.focusCommentId);
            markContextDiscussionRead(objectType, objectId);
            return data || {};
        });
    }

    function openContextDiscussion(source) {
        var node = source ? (source.closest('[data-context-type][data-context-id]') || source) : null;
        var objectType = node && node.getAttribute ? (node.getAttribute('data-context-type') || '') : '';
        var objectId = node && node.getAttribute ? (node.getAttribute('data-context-id') || '') : '';
        if (!objectType || !objectId) {
            showToast('Discussion unavailable', 'The selected PMS record does not expose a discussion context.', 'warning');
            return;
        }
        openDrawer('Context Discussion', '<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Loading discussion</strong><span>Retrieving the latest contextual discussion.</span></div>');
        loadContextDiscussion(objectType, objectId, {}).catch(function (error) {
            openDrawer('Context Discussion', '<div class="pm-project-empty-hint"><i data-lucide="triangle-alert"></i><strong>Discussion unavailable</strong><span>' + escapeHtml(error.message || 'Unable to load this discussion.') + '</span></div>');
        });
    }

    function openProjectContextDiscussion(source) {
        var projectId = projectIdFromSource(source);
        if (!projectId) {
            showToast('Project required', 'Open a project before starting a project discussion.', 'warning');
            return;
        }
        openDrawer('Project Discussion', '<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Loading discussion</strong><span>Retrieving the latest project discussion.</span></div>');
        loadContextDiscussion('project', projectId, {}).catch(function (error) {
            openDrawer('Project Discussion', '<div class="pm-project-empty-hint"><i data-lucide="triangle-alert"></i><strong>Discussion unavailable</strong><span>' + escapeHtml(error.message || 'Unable to load this project discussion.') + '</span></div>');
        });
    }

    function refreshContextDiscussion(composerOptions) {
        if (!activeContextDiscussion) return Promise.resolve();
        return loadContextDiscussion(activeContextDiscussion.objectType, activeContextDiscussion.objectId, composerOptions || {});
    }

    function uploadContextCommentFiles(commentId, files) {
        files = Array.prototype.slice.call(files || []);
        var report = { uploaded: 0, failed: [] };
        var chain = Promise.resolve();
        files.forEach(function (file) {
            chain = chain.then(function () {
                var data = new FormData();
                data.append('file', file);
                return apiFormPost('comments/attachments/upload/' + encodeURIComponent(commentId), data).then(function () {
                    report.uploaded += 1;
                }).catch(function (error) {
                    report.failed.push((file && file.name ? file.name + ': ' : '') + (error.message || 'Upload failed'));
                });
            });
        });
        return chain.then(function () { return report; });
    }

    function saveContextComment(source) {
        var root = source ? source.closest('[data-pm-context-discussion]') : null;
        var form = source ? source.closest('[data-pm-context-comment-form]') : null;
        if (!root || !form) return;
        var objectType = root.getAttribute('data-context-type') || '';
        var objectId = root.getAttribute('data-context-id') || '';
        var projectId = root.getAttribute('data-project-id') || '';
        var mode = form.getAttribute('data-comment-mode') || 'create';
        var commentId = form.getAttribute('data-comment-id') || '';
        var parentId = form.getAttribute('data-parent-comment-id') || '';
        var bodyNode = qs('[data-pm-context-comment-body]', form);
        var typeNode = qs('[data-pm-context-comment-type]', form);
        var fileNode = qs('[data-pm-context-comment-files]', form);
        var files = fileNode && fileNode.files ? Array.prototype.slice.call(fileNode.files) : [];
        var body = bodyNode ? bodyNode.value.trim() : '';
        if (!body) {
            showToast('Message required', 'Enter a discussion message before posting.', 'warning');
            return;
        }
        if (files.length > 5) {
            showToast('Too many attachments', 'Attach up to 5 files to one discussion post.', 'warning');
            return;
        }
        var payload = {
            object_type: objectType,
            object_id: objectId,
            project_id: projectId,
            comment_type: typeNode ? typeNode.value : 'comment',
            body: body,
            mentions: contextMentionTargetsFromForm(form)
        };
        if (parentId) payload.parent_comment_id = parentId;
        var path = mode === 'edit' && commentId ? 'comments/update/' + encodeURIComponent(commentId) : 'comments/store';
        source.disabled = true;
        apiPost(path, payload).then(function (data) {
            var savedCommentId = String(data.comment_id || commentId || '');
            if (!savedCommentId || !files.length) return { data: data, attachmentReport: { uploaded: 0, failed: [] } };
            return uploadContextCommentFiles(savedCommentId, files).then(function (report) { return { data: data, attachmentReport: report }; });
        }).then(function (result) {
            var report = result.attachmentReport || { uploaded: 0, failed: [] };
            if (report.failed.length) {
                showToast('Comment saved; some files failed', report.failed.join(' · '), 'warning');
            } else {
                var detail = report.uploaded ? (' ' + report.uploaded + ' attachment' + (report.uploaded === 1 ? '' : 's') + ' uploaded.') : '';
                showToast(mode === 'edit' ? 'Discussion updated' : (mode === 'reply' ? 'Reply posted' : 'Discussion posted'), 'The contextual discussion was saved.' + detail, 'success');
            }
            return refreshContextDiscussion({});
        }).catch(function (error) {
            showToast('Discussion not saved', error.message || 'Unable to save this discussion.', 'danger');
        }).finally(function () { source.disabled = false; });
    }

    function findActiveContextComment(commentId) {
        var comments = activeContextDiscussion && activeContextDiscussion.data && Array.isArray(activeContextDiscussion.data.comments) ? activeContextDiscussion.data.comments : [];
        for (var i = 0; i < comments.length; i += 1) {
            if (String(comments[i].id || '') === String(commentId || '')) return comments[i];
        }
        return null;
    }

    function editContextComment(source) {
        var row = source ? source.closest('[data-pm-context-comment-id]') : null;
        if (!row) return;
        var commentId = row.getAttribute('data-pm-context-comment-id') || '';
        var item = findActiveContextComment(commentId) || {};
        refreshContextDiscussion({ mode: 'edit', commentId: commentId, type: row.getAttribute('data-comment-type') || 'comment', body: row.getAttribute('data-comment-body') || '', mentions: item.mentions || [] });
    }

    function replyContextComment(source) {
        var row = source ? source.closest('[data-pm-context-comment-id]') : null;
        if (!row) return;
        refreshContextDiscussion({ mode: 'reply', parentId: row.getAttribute('data-pm-context-comment-id') || '', type: 'comment', mentions: [] });
    }

    function deleteContextComment(source) {
        var row = source ? source.closest('[data-pm-context-comment-id]') : null;
        var commentId = row ? row.getAttribute('data-pm-context-comment-id') || '' : '';
        if (!commentId) return;
        if (!window.confirm('Remove this discussion post?')) return;
        source.disabled = true;
        apiPost('comments/delete/' + encodeURIComponent(commentId), {}).then(function () {
            showToast('Discussion removed', 'The discussion post was removed.', 'success');
            return refreshContextDiscussion({});
        }).catch(function (error) {
            showToast('Discussion not removed', error.message || 'Unable to remove this post.', 'danger');
        }).finally(function () { source.disabled = false; });
    }

    function setContextThreadStatus(source, status) {
        var row = source ? source.closest('[data-pm-context-comment-id]') : null;
        var commentId = row ? row.getAttribute('data-pm-context-comment-id') || '' : '';
        if (!commentId) return;
        source.disabled = true;
        apiPost('comments/thread-status/' + encodeURIComponent(commentId), { status: status }).then(function () {
            showToast(status === 'resolved' ? 'Thread resolved' : 'Thread reopened', status === 'resolved' ? 'This discussion thread is now closed to replies.' : 'Replies can be added to this discussion again.', 'success');
            return refreshContextDiscussion({});
        }).catch(function (error) {
            showToast('Thread not updated', error.message || 'Unable to change thread status.', 'danger');
        }).finally(function () { source.disabled = false; });
    }

    function buildContextDiscussionLink(ctx, commentId) {
        ctx = ctx || {};
        var base = context.baseUrl || window.location.pathname;
        var url;
        try {
            url = new URL(base, window.location.href);
        } catch (ignore) {
            return window.location.href;
        }
        var currentParams = new URLSearchParams(window.location.search || '');
        currentParams.forEach(function (value, key) {
            if (key.indexOf('pm_context_') !== 0 && key !== 'pm_comment_id') url.searchParams.set(key, value);
        });
        url.searchParams.set('pm_context_type', String(ctx.object_type || ''));
        url.searchParams.set('pm_context_id', String(ctx.object_id || ''));
        if (ctx.project_id) url.searchParams.set('pm_context_project_id', String(ctx.project_id));
        if (commentId) url.searchParams.set('pm_comment_id', String(commentId));
        else url.searchParams.delete('pm_comment_id');
        url.hash = String(ctx.page || getHashPage() || 'projects');
        return url.toString();
    }

    function copyTextToClipboard(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            try {
                var textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', 'readonly');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                var ok = document.execCommand('copy');
                document.body.removeChild(textarea);
                if (ok) resolve(); else reject(new Error('Copy failed.'));
            } catch (error) { reject(error); }
        });
    }

    function copyContextDiscussionLink(source, commentId) {
        if (!activeContextDiscussion || !activeContextDiscussion.data) return;
        var ctx = activeContextDiscussion.data.context || {};
        var link = buildContextDiscussionLink(ctx, commentId || '');
        copyTextToClipboard(link).then(function () {
            showToast(commentId ? 'Comment link copied' : 'Context link copied', 'The exact PMS context link is ready to share.', 'success');
        }).catch(function () {
            showToast('Copy failed', 'Unable to copy the context link in this browser.', 'warning');
        });
    }

    function collaborationShareDestinationOptions(data) {
        data = data || {};
        var groups = [];
        var users = Array.isArray(data.users) ? data.users : [];
        var teams = Array.isArray(data.team_channels) ? data.team_channels : [];
        var projects = Array.isArray(data.project_channels) ? data.project_channels : [];
        if (users.length) {
            groups.push('<optgroup label="Direct Messages">' + users.map(function (user) {
                return '<option value="direct_user:' + escapeHtml(user.user_id || '') + '">' + escapeHtml(user.display_name || 'ERP User') + (user.email ? ' · ' + escapeHtml(user.email) : '') + '</option>';
            }).join('') + '</optgroup>');
        }
        if (teams.length) {
            groups.push('<optgroup label="Team Channels">' + teams.map(function (team) {
                return '<option value="team:' + escapeHtml(team.source_id || '') + '">' + escapeHtml(team.title || 'Team') + (team.code ? ' · ' + escapeHtml(team.code) : '') + '</option>';
            }).join('') + '</optgroup>');
        }
        if (projects.length) {
            groups.push('<optgroup label="Project Channels">' + projects.map(function (project) {
                return '<option value="project:' + escapeHtml(project.source_id || '') + '">' + escapeHtml(project.title || 'Project') + (project.code ? ' · ' + escapeHtml(project.code) : '') + '</option>';
            }).join('') + '</optgroup>');
        }
        return groups.join('');
    }

    function openShareContextToMessages(sourceOrType, contextId) {
        var contextType = '';
        if (sourceOrType && typeof sourceOrType === 'object' && sourceOrType.getAttribute) {
            contextType = sourceOrType.getAttribute('data-context-type') || '';
            contextId = sourceOrType.getAttribute('data-context-id') || '';
        } else {
            contextType = String(sourceOrType || '');
        }
        contextId = String(contextId || '');
        if (!contextType || !contextId) {
            showToast('Context required', 'Choose a saved PMS record before sharing it to Messages.', 'warning');
            return;
        }
        openDrawer('Share to Messages', '<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Preparing PMS context</strong><span>Loading message destinations and the current record reference.</span></div>');
        Promise.all([
            apiGet('collaboration/context?context_type=' + encodeURIComponent(contextType) + '&context_id=' + encodeURIComponent(contextId)),
            apiGet('collaboration/share-options')
        ]).then(function (results) {
            var ctx = results[0] && results[0].context ? results[0].context : {};
            var destinations = collaborationShareDestinationOptions(results[1] || {});
            if (!destinations) {
                openDrawer('Share to Messages', '<div class="pm-project-empty-hint"><i data-lucide="message-square-off"></i><strong>No destinations available</strong><span>You need another PMS user, Team channel or Project channel before sharing this context.</span></div>');
                return;
            }
            var code = ctx.code ? '<span class="pm-status-chip">' + escapeHtml(ctx.code) + '</span>' : '';
            openDrawer('Share to Messages', '<form class="pm-drawer-form" data-pm-share-context-form data-context-type="' + escapeHtml(contextType) + '" data-context-id="' + escapeHtml(contextId) + '">' +
                '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><span class="pm-page-eyebrow">PMS context</span><h3 class="pm-ui-panel-title">' + escapeHtml(ctx.title || 'PMS record') + '</h3><p class="pm-ui-panel-note">' + escapeHtml((ctx.project_code ? ctx.project_code + ' · ' : '') + (ctx.project_title || 'Project') + (ctx.subtitle ? ' · ' + ctx.subtitle : '')) + '</p></div>' + code + '</div></section>' +
                '<div class="pm-field"><label>Send to</label><select data-pm-share-destination required><option value="">Choose a conversation…</option>' + destinations + '</select><small class="pm-field-hint">Direct users come from ERP PMS access. Team and Project channels follow current PMS membership.</small></div>' +
                '<div class="pm-field"><label>Optional note</label><textarea rows="3" maxlength="2000" data-pm-share-note placeholder="Add a short note for the conversation"></textarea></div>' +
                '<div class="pm-ui-note"><strong>Source of truth stays here</strong><span>The message stores a canonical reference. Recipients without access to the original PMS record see a restricted-context card.</span></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="share-context-message-save"><i data-lucide="send"></i> Share</button></div>' +
            '</form>');
        }).catch(function (error) {
            openDrawer('Share to Messages', '<div class="pm-project-empty-hint"><i data-lucide="triangle-alert"></i><strong>Context unavailable</strong><span>' + escapeHtml(error.message || 'Unable to prepare this PMS context for sharing.') + '</span></div>');
        });
    }

    function saveShareContextToMessages(source) {
        var form = source ? source.closest('[data-pm-share-context-form]') : null;
        if (!form) return;
        var select = qs('[data-pm-share-destination]', form);
        var value = select ? String(select.value || '') : '';
        var parts = value.split(':');
        var destinationType = parts[0] || '';
        var destinationId = parts[1] || '';
        if (!destinationType || !destinationId) {
            showToast('Destination required', 'Choose a Direct Message, Team channel or Project channel.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('collaboration/share', {
            context_type: form.getAttribute('data-context-type') || '',
            context_id: form.getAttribute('data-context-id') || '',
            destination_type: destinationType,
            destination_id: destinationId,
            note: (qs('[data-pm-share-note]', form) || {}).value || ''
        }).then(function () {
            closeDrawer();
            showToast('Shared to Messages', 'The PMS context was linked to the selected conversation.', 'success');
        }).catch(function (error) {
            source.disabled = false;
            showToast('Context not shared', error.message || 'Unable to share this PMS context.', 'danger');
        });
    }

    function maybeOpenDeepLinkedDiscussion(slug) {
        if (typeof URLSearchParams === 'undefined') return;
        var params = new URLSearchParams(window.location.search || '');
        var objectType = params.get('pm_context_type') || '';
        var objectId = params.get('pm_context_id') || '';
        var commentId = params.get('pm_comment_id') || '';
        if (!objectType || !objectId) return;
        var targetPage = String(window.location.hash || '').replace(/^#/, '') || slug || '';
        if (slug && targetPage && slug !== targetPage) return;
        var key = objectType + ':' + objectId + ':' + commentId + ':' + targetPage;
        if (lastOpenedDiscussionDeepLink === key) return;
        lastOpenedDiscussionDeepLink = key;
        openDrawer('Context Discussion', '<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Opening shared context</strong><span>Loading the exact PMS discussion reference.</span></div>');
        loadContextDiscussion(objectType, objectId, { focusCommentId: commentId }).catch(function (error) {
            openDrawer('Context Discussion', '<div class="pm-project-empty-hint"><i data-lucide="triangle-alert"></i><strong>Shared context unavailable</strong><span>' + escapeHtml(error.message || 'Unable to open this shared PMS context.') + '</span></div>');
        });
    }

    function documentDrawerBody(prefill) {
        prefill = prefill || {};
        return '' +
            '<form class="pm-drawer-form" data-pm-document-form data-prefill-project-id="' + escapeHtml(prefill.projectId || '') + '" data-prefill-link-type="' + escapeHtml(prefill.linkType || '') + '" data-prefill-link-id="' + escapeHtml(prefill.linkId || '') + '">' +
                '<div class="pm-field"><label>Document Title</label><input type="text" data-pm-document-title placeholder="Example: Site handover checklist" required></div>' +
                '<div class="pm-field"><label>Project</label><select data-pm-document-project required><option value="">Loading projects...</option></select></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Document Type</label><select data-pm-document-type><option>Project Document</option><option>Design</option><option>Specification</option><option>Meeting Notes</option><option>Checklist</option><option>Sign-off</option><option>Report</option><option>Drawing</option><option>Approval</option><option>Other</option></select></div><div class="pm-field"><label>Status</label><select data-pm-document-status><option value="draft">Draft</option><option value="review">Review</option><option value="approved">Approved</option></select></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Link To</label><select data-pm-document-link-type><option value="project">Project only</option><option value="work_item">Work Item</option><option value="milestone">Milestone</option><option value="meeting">Meeting</option></select></div><div class="pm-field"><label>Linked Record</label><select data-pm-document-link-target disabled><option value="">Project only</option></select></div></div>' +
                '<div class="pm-field"><label>Notes</label><textarea rows="3" data-pm-document-notes placeholder="Purpose, approval context, or version note"></textarea></div>' +
                '<div class="pm-field"><label>File</label><input type="file" data-pm-document-file accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.md,.png,.jpg,.jpeg,.webp" required><small class="pm-field-hint">Maximum 25 MB. Files are stored privately and downloaded through PMS access control.</small></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="document-upload-save"><i data-lucide="upload"></i> Upload Document</button></div>' +
            '</form>';
    }

    function documentVersionDrawerBody(documentId, title) {
        return '' +
            '<form class="pm-drawer-form" data-pm-document-version-form data-document-id="' + escapeHtml(documentId || '') + '">' +
                '<div class="pm-ui-panel"><h3>' + escapeHtml(title || 'Document') + '</h3><p class="pm-ui-panel-note">Upload a new file version. The previous version remains available in version history.</p></div>' +
                '<div class="pm-field"><label>Version Status</label><select data-pm-document-status><option value="draft">Draft</option><option value="review">Review</option><option value="approved">Approved</option></select></div>' +
                '<div class="pm-field"><label>Version Note</label><textarea rows="3" data-pm-document-notes placeholder="What changed in this version?"></textarea></div>' +
                '<div class="pm-field"><label>New File</label><input type="file" data-pm-document-file accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.md,.png,.jpg,.jpeg,.webp" required></div>' +
                '<div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="document-version-save"><i data-lucide="file-up"></i> Upload New Version</button></div>' +
            '</form>';
    }

    function documentUploadPrefill(source) {
        var prefill = { projectId: '', linkType: 'project', linkId: '' };
        if (source && source.getAttribute('data-document-project-id')) {
            prefill.projectId = source.getAttribute('data-document-project-id') || '';
            prefill.linkType = source.getAttribute('data-document-link-type') || 'project';
            prefill.linkId = source.getAttribute('data-document-link-id') || '';
            return prefill;
        }
        var work = source ? source.closest('[data-work-detail-id]') : null;
        if (work) {
            prefill.projectId = work.getAttribute('data-work-detail-project-id') || '';
            prefill.linkType = 'work_item';
            prefill.linkId = work.getAttribute('data-work-detail-id') || '';
            return prefill;
        }
        var fullProject = source ? source.closest('[data-pm-project-full-page]') : null;
        if (fullProject) {
            prefill.projectId = fullProject.getAttribute('data-project-detail-id') || '';
        }
        return prefill;
    }

    function setDocumentSelectOptions(select, rows, valueKey, labelFn, placeholder) {
        if (!select) return;
        var current = select.value || '';
        select.innerHTML = '<option value="">' + escapeHtml(placeholder || 'Select') + '</option>' + (rows || []).map(function (row) {
            var value = row[valueKey] || '';
            return '<option value="' + escapeHtml(value) + '">' + escapeHtml(labelFn(row)) + '</option>';
        }).join('');
        if (current) select.value = current;
    }

    function hydrateDocumentLinkTarget(form) {
        if (!form) return Promise.resolve();
        var projectSelect = qs('[data-pm-document-project]', form);
        var typeSelect = qs('[data-pm-document-link-type]', form);
        var targetSelect = qs('[data-pm-document-link-target]', form);
        var projectId = projectSelect ? projectSelect.value : '';
        var linkType = typeSelect ? typeSelect.value : 'project';
        if (!targetSelect) return Promise.resolve();
        if (!projectId || linkType === 'project') {
            targetSelect.disabled = true;
            targetSelect.innerHTML = '<option value="">Project only</option>';
            return Promise.resolve();
        }
        targetSelect.disabled = true;
        targetSelect.innerHTML = '<option value="">Loading...</option>';
        var endpoint = linkType === 'work_item' ? 'work-items/data?project_id=' + encodeURIComponent(projectId) + '&limit=250'
            : (linkType === 'milestone' ? 'milestones/data?project_id=' + encodeURIComponent(projectId) + '&limit=250'
            : 'meetings/data?project_id=' + encodeURIComponent(projectId) + '&limit=250');
        return apiGet(endpoint).then(function (data) {
            var rows = linkType === 'work_item' ? (data.work_items || []) : (linkType === 'milestone' ? (data.milestones || []) : (data.meetings || []));
            setDocumentSelectOptions(targetSelect, rows, 'id', function (row) {
                if (linkType === 'work_item') return (row.item_code || row.code || 'Work') + ' · ' + (row.title || 'Work Item');
                return row.title || (linkType === 'milestone' ? 'Milestone' : 'Meeting');
            }, 'Select linked record');
            targetSelect.disabled = false;
            var prefillId = form.getAttribute('data-prefill-link-id') || '';
            if (prefillId) {
                targetSelect.value = prefillId;
                form.setAttribute('data-prefill-link-id', '');
            }
        }).catch(function (error) {
            targetSelect.innerHTML = '<option value="">Unable to load records</option>';
            showToast('Linked records unavailable', error.message || 'Unable to load project records.', 'danger');
        });
    }

    function hydrateDocumentDrawer(form, prefill) {
        if (!form) return;
        prefill = prefill || {};
        apiGet('projects/data?limit=250').then(function (data) {
            var projects = data.projects || [];
            var select = qs('[data-pm-document-project]', form);
            setDocumentSelectOptions(select, projects, 'id', function (row) { return (row.project_code || row.code || 'PM') + ' · ' + (row.title || 'Project'); }, 'Select project');
            var projectId = prefill.projectId || form.getAttribute('data-prefill-project-id') || '';
            if (projectId) {
                select.value = projectId;
                if (select.value === projectId) select.disabled = true;
            }
            var linkType = prefill.linkType || form.getAttribute('data-prefill-link-type') || 'project';
            var typeSelect = qs('[data-pm-document-link-type]', form);
            if (typeSelect) typeSelect.value = linkType;
            return hydrateDocumentLinkTarget(form);
        }).catch(function (error) {
            showToast('Projects unavailable', error.message || 'Unable to load projects for document upload.', 'danger');
        });
    }

    function openDocumentUploadDrawer(source) {
        var prefill = documentUploadPrefill(source);
        openDrawer('Attach Document', documentDrawerBody(prefill));
        hydrateDocumentDrawer(qs('[data-pm-document-form]', drawer), prefill);
    }

    function collectDocumentUploadForm(form) {
        var data = new FormData();
        var project = qs('[data-pm-document-project]', form);
        var type = qs('[data-pm-document-type]', form);
        var status = qs('[data-pm-document-status]', form);
        var linkType = qs('[data-pm-document-link-type]', form);
        var target = qs('[data-pm-document-link-target]', form);
        var file = qs('[data-pm-document-file]', form);
        data.append('document_title', (qs('[data-pm-document-title]', form) || {}).value || '');
        data.append('project_id', project ? project.value : '');
        data.append('document_type', type ? type.value : 'Project Document');
        data.append('status', status ? status.value : 'draft');
        data.append('notes', (qs('[data-pm-document-notes]', form) || {}).value || '');
        if (linkType && target && target.value) {
            if (linkType.value === 'work_item') data.append('work_item_id', target.value);
            if (linkType.value === 'milestone') data.append('milestone_id', target.value);
            if (linkType.value === 'meeting') data.append('meeting_id', target.value);
        }
        if (file && file.files && file.files[0]) data.append('file', file.files[0]);
        return data;
    }

    function saveDocumentUpload(source) {
        var form = source ? source.closest('[data-pm-document-form]') : null;
        if (!form) return;
        var title = (qs('[data-pm-document-title]', form) || {}).value || '';
        var projectId = (qs('[data-pm-document-project]', form) || {}).value || '';
        var file = qs('[data-pm-document-file]', form);
        if (!title.trim() || !projectId || !file || !file.files || !file.files[0]) {
            showToast('Document not uploaded', 'Document title, project, and file are required.', 'danger');
            return;
        }
        source.disabled = true;
        apiFormPost('documents/store', collectDocumentUploadForm(form)).then(function (data) {
            closeDrawer();
            showToast('Document uploaded', 'The file and document metadata were saved to PMS.', 'success');
            document.dispatchEvent(new CustomEvent('pm:document-changed', { detail: { documentId: data.document_id || '', projectId: projectId } }));
            if (qs('[data-pm-page-root="documents"]', pageHost || document) && window.PMSDocumentsPage && typeof window.PMSDocumentsPage.reload === 'function') {
                window.PMSDocumentsPage.reload(data.document_id || '');
            }
            var fullProject = qs('[data-pm-project-full-page][data-project-detail-id="' + cssEscape(projectId) + '"]', pageHost || document);
            if (fullProject) loadFullProjectPage(projectId, 'documents');
            var workId = form.getAttribute('data-prefill-link-type') === 'work_item' ? form.getAttribute('data-prefill-link-id') : '';
            if (!workId && data.document && data.document.work_item_id) workId = data.document.work_item_id;
            if (workId && !fullProject) {
                apiGet('work-items/' + encodeURIComponent(workId)).then(function (detail) {
                    var workDetail = normalizeWorkItemDetailPayload(detail);
                    openDrawer('Work Item Details', workItemDetailBody(workDetail));
                    hydrateWorkDetailAssignees(drawer || document, workDetail);
                    hydrateWorkDetailTeams(drawer || document, workDetail);
                }).catch(function () {});
            }
        }).catch(function (error) {
            source.disabled = false;
            showToast('Document not uploaded', error.message || 'The file could not be saved.', 'danger');
        });
    }

    function saveDocumentVersion(source) {
        var form = source ? source.closest('[data-pm-document-version-form]') : null;
        if (!form) return;
        var documentId = form.getAttribute('data-document-id') || '';
        var file = qs('[data-pm-document-file]', form);
        if (!documentId || !file || !file.files || !file.files[0]) {
            showToast('Version not uploaded', 'Choose a file for the new version.', 'danger');
            return;
        }
        var data = new FormData();
        data.append('status', (qs('[data-pm-document-status]', form) || {}).value || 'draft');
        data.append('notes', (qs('[data-pm-document-notes]', form) || {}).value || '');
        data.append('file', file.files[0]);
        source.disabled = true;
        apiFormPost('documents/version/' + encodeURIComponent(documentId), data).then(function (result) {
            closeDrawer();
            showToast('New version uploaded', 'Version ' + (result.version_no || '') + ' is now the current document.', 'success');
            document.dispatchEvent(new CustomEvent('pm:document-changed', { detail: { documentId: result.document_id || documentId } }));
            if (qs('[data-pm-page-root="documents"]', pageHost || document) && window.PMSDocumentsPage && typeof window.PMSDocumentsPage.reload === 'function') {
                window.PMSDocumentsPage.reload(result.document_id || documentId);
            }
        }).catch(function (error) {
            source.disabled = false;
            showToast('Version not uploaded', error.message || 'Unable to upload the new version.', 'danger');
        });
    }

    function workDocumentHtml(items) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="paperclip"></i><span>No documents are linked to this work item yet.</span></div>';
        }
        return items.map(function (doc) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot purple"></span><div><div class="pm-ui-row-title">' + escapeHtml(doc.document_title || doc.title || 'Document') + '</div><div class="pm-ui-row-sub">' + escapeHtml((doc.document_type || 'Document') + ' · v' + (doc.version_no || 1) + ' · ' + (doc.original_file_name || 'file')) + '</div></div><div class="pm-actions"><span class="pm-status-chip ' + statusChipClass(doc.status) + '">' + escapeHtml(String(doc.status || 'draft').replace(/_/g, ' ')) + '</span><button class="pm-btn pm-btn-soft" type="button" data-pm-action="download-document" data-document-id="' + escapeHtml(doc.id || '') + '"><i data-lucide="download"></i> Download</button></div></div>';
        }).join('');
    }



    var projectPeopleCache = null;
    var projectRoleCatalogCache = null;
    var pmsTemplateConfigCache = null;
    var pmsCompanyDefaultsCache = null;
    var workProjectCache = null;
    var workProjectMembersCache = {};
    var workProjectTeamsCache = {};
    var workProjectItemsCache = {};
    var workProjectConfigCache = {};
    var workProjectConfigPromiseCache = {};

    function fallbackProjectRoles() {
        return [
            { id: '', role_name: 'Project Owner', default_access_level: 'full' },
            { id: '', role_name: 'Project Manager', default_access_level: 'manage_work' },
            { id: '', role_name: 'Team Lead', default_access_level: 'manage_work' },
            { id: '', role_name: 'Contributor', default_access_level: 'contribute' },
            { id: '', role_name: 'Reviewer', default_access_level: 'review_only' },
            { id: '', role_name: 'Viewer', default_access_level: 'view_only' }
        ];
    }

    function memberRoleOptions(selectedId, selectedName) {
        var roles = Array.isArray(projectRoleCatalogCache) ? projectRoleCatalogCache : fallbackProjectRoles();
        selectedName = String(selectedName || 'Contributor');
        selectedId = String(selectedId || '');
        return roles.filter(function (role) { return String(role.status || 'active') === 'active'; }).map(function (role) {
            var id = String(role.id || '');
            var name = String(role.role_name || role.name || 'Project Role');
            var selected = (selectedId && id === selectedId) || (!selectedId && name === selectedName);
            return '<option value="' + escapeHtml(id || name) + '" data-role-id="' + escapeHtml(id) + '" data-role-name="' + escapeHtml(name) + '" data-role-access="' + escapeHtml(role.default_access_level || 'contribute') + '"' + (selected ? ' selected' : '') + '>' + escapeHtml(name) + '</option>';
        }).join('');
    }

    function selectedProjectRole(select) {
        if (!select || select.selectedIndex < 0) return { id: '', name: 'Contributor', access: 'contribute' };
        var option = select.options[select.selectedIndex];
        return {
            id: option.getAttribute('data-role-id') || '',
            name: option.getAttribute('data-role-name') || option.textContent || 'Contributor',
            access: option.getAttribute('data-role-access') || 'contribute'
        };
    }

    function syncProjectRoleAccess(select) {
        if (!select) return;
        var role = selectedProjectRole(select);
        var scope = select.closest('[data-pm-project-member-row]') || select.closest('.pm-project-member-form');
        var access = scope ? (qs('[data-member-access]', scope) || qs('[data-pm-project-member-access]', scope)) : null;
        if (access) access.value = role.access;
    }

    function populateProjectRoleSelect(select) {
        if (!select) return;
        var selectedId = select.getAttribute('data-selected-role-id') || '';
        var selectedName = select.getAttribute('data-selected-role-name') || '';
        var current = selectedProjectRole(select);
        if (!selectedId && current.id) selectedId = current.id;
        if (!selectedName && current.name) selectedName = current.name;
        select.innerHTML = memberRoleOptions(selectedId, selectedName);
        if (!select.options.length) {
            select.innerHTML = '<option value="">Project roles unavailable</option>';
            select.disabled = true;
            return;
        }
        select.disabled = false;
        syncProjectRoleAccess(select);
    }

    function hydrateProjectRoleSelects(root) {
        root = root || drawer || document;
        var selects = qsa('[data-member-role], [data-pm-project-member-role]', root);
        if (!selects.length) return;
        if (projectRoleCatalogCache) {
            selects.forEach(populateProjectRoleSelect);
            return;
        }
        apiGet('lookups').then(function (data) {
            projectRoleCatalogCache = Array.isArray(data.project_roles) ? data.project_roles : [];
            selects.forEach(populateProjectRoleSelect);
        }).catch(function (error) {
            projectRoleCatalogCache = [];
            selects.forEach(populateProjectRoleSelect);
            showToast('Project roles not loaded', error.message || 'Project member changes are unavailable until the role catalog can be loaded.', 'danger');
        });
    }

    function memberAccessOptions(selected) {
        var levels = [
            ['full', 'Full Access'],
            ['manage_work', 'Manage Work'],
            ['contribute', 'Contribute'],
            ['review_only', 'Review Only'],
            ['view_only', 'View Only']
        ];
        selected = String(selected || 'contribute');
        return levels.map(function (level) {
            return '<option value="' + escapeHtml(level[0]) + '"' + (selected === level[0] ? ' selected' : '') + '>' + escapeHtml(level[1]) + '</option>';
        }).join('');
    }

    function memberAccessLabel(value) {
        var labels = {
            full: 'Full Access',
            manage_work: 'Manage Work',
            contribute: 'Contribute',
            review_only: 'Review Only',
            view_only: 'View Only'
        };
        return labels[String(value || 'contribute')] || value || 'Contribute';
    }

    function projectMemberCanManage(project) {
        return projectHasPermission(project, 'members.manage');
    }

    function projectMemberRowHtml(member, project) {
        member = member || {};
        project = project || {};
        var name = member.display_name || member.name || 'Project Member';
        var initials = name.split(/\s+/).map(function (part) { return part.charAt(0); }).join('').substring(0, 2).toUpperCase() || 'PM';
        var department = member.department_name || member.department || 'No department';
        var designation = member.designation_name || member.designation || 'No designation';
        var teamNames = Array.isArray(member.team_names) ? member.team_names.filter(Boolean) : [];
        var teamMeta = teamNames.length ? ' · Teams: ' + teamNames.join(', ') : '';
        var memberId = member.id || '';
        var roleName = member.role_name || member.role || 'Contributor';
        var roleKey = String(member.role_key || '').toLowerCase();
        var isOwner = roleKey === 'project_owner' || String(roleName).toLowerCase() === 'project owner';
        var isSelf = String(member.user_id || '') !== '' && String(member.user_id || '') === String(context.userId || '');
        var canManage = projectMemberCanManage(project);
        var canEditRow = canManage && !isOwner && !isSelf;
        var roleControl = canEditRow
            ? '<select data-member-role data-selected-role-id="' + escapeHtml(member.project_role_id || '') + '" data-selected-role-name="' + escapeHtml(roleName) + '" aria-label="Project role for ' + escapeHtml(name) + '">' + memberRoleOptions(member.project_role_id || '', roleName) + '</select>'
            : '<span class="pm-status-chip pm-status-info" title="Project Role controls project permissions">' + escapeHtml(roleName) + '</span>';
        var allocationValue = member.allocation_percent == null ? 100 : member.allocation_percent;
        var accessLabel = memberAccessLabel(isOwner ? 'full' : (member.access_level || 'contribute'));
        var badges = '';
        if (isOwner) badges += '<span class="pm-status-chip pm-status-info">Current Owner</span>';
        if (isSelf) badges += '<span class="pm-status-chip">You</span>';
        if (!member.can_login) badges += '<span class="pm-status-chip pm-status-warning">No Login</span>';
        return '' +
            '<div class="pm-project-member-row" data-pm-project-member-row data-member-id="' + escapeHtml(memberId) + '" data-people-id="' + escapeHtml(member.people_id || '') + '" data-user-id="' + escapeHtml(member.user_id || '') + '">' +
                '<div class="pm-project-member-avatar">' + escapeHtml(initials) + '</div>' +
                '<div class="pm-project-member-main">' +
                    '<div class="pm-project-member-name-line"><strong>' + escapeHtml(name) + '</strong>' + badges + '</div>' +
                    '<span>' + escapeHtml(department) + ' · ' + escapeHtml(designation) + escapeHtml(teamMeta) + '</span>' +
                    '<small>' + escapeHtml(member.email || member.employee_code || 'ERP/eFactor user') + '</small>' +
                    '<small class="pm-project-member-access-meta">Access: ' + escapeHtml(accessLabel) + '</small>' +
                '</div>' +
                '<div class="pm-project-member-controls">' +
                    '<div class="pm-project-member-control"><span class="pm-project-member-control-label">Project role</span>' + roleControl + '</div>' +
                    '<div class="pm-project-member-control"><span class="pm-project-member-control-label">Project allocation</span>' +
                        (canEditRow ? '<div class="pm-project-allocation-input"><input type="number" min="0" max="100" value="' + escapeHtml(allocationValue) + '" data-member-allocation aria-label="Project allocation percent for ' + escapeHtml(name) + '"><span>%</span></div>' : '<strong class="pm-project-allocation-value">' + escapeHtml(String(allocationValue)) + '%</strong>') +
                    '</div>' +
                '</div>' +
                '<div class="pm-project-member-actions">' +
                    (canEditRow ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="project-member-save">Save</button><button class="pm-btn pm-btn-danger-soft" type="button" data-pm-action="project-member-remove">Remove</button>' : '') +
                '</div>' +
            '</div>';
    }

    function projectMemberListHtml(members, project) {
        members = Array.isArray(members) ? members : [];
        if (!members.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="users"></i><strong>No members assigned yet.</strong><span>Add verified ERP/eFactor users to make this project assignable.</span></div>';
        }
        return members.map(function (member) { return projectMemberRowHtml(member, project); }).join('');
    }

    function projectMemberSummaryHtml(members, project) {
        members = Array.isArray(members) ? members : [];
        var ownerMember = members.find(function (m) { return String(m.role_key || '').toLowerCase() === 'project_owner' || String(m.role_name || '').toLowerCase() === 'project owner'; });
        var managers = members.filter(function (m) { return String(m.role_key || '').toLowerCase() === 'project_manager' || String(m.role_name || '').toLowerCase() === 'project manager'; }).length;
        var leads = members.filter(function (m) { return String(m.role_key || '').toLowerCase() === 'team_lead' || String(m.role_name || '').toLowerCase() === 'team lead'; }).length;
        var teams = Array.isArray(project._teams) ? project._teams : [];
        var allocation = members.reduce(function (sum, member) { return sum + Math.max(0, Number(member.allocation_percent || 0)); }, 0);
        var averageAllocation = members.length ? Math.round(allocation / members.length) : 0;
        return '' +
            '<div class="pm-ui-mini-grid pm-project-role-grid">' +
                '<div class="pm-ui-mini"><span>Members</span><strong data-pm-project-member-total>' + escapeHtml(String(members.length || project.members || 0)) + '</strong></div>' +
                '<div class="pm-ui-mini"><span>Project Owner</span><strong>' + escapeHtml((ownerMember && ownerMember.display_name) || project.owner || 'Not set') + '</strong></div>' +
                '<div class="pm-ui-mini"><span>Assigned Teams</span><strong>' + escapeHtml(String(teams.length)) + '</strong></div>' +
                '<div class="pm-ui-mini"><span>Avg. Project Allocation</span><strong>' + escapeHtml(String(averageAllocation)) + '%</strong></div>' +
            '</div>';
    }

    function projectTeamAssignmentsHtml(project) {
        var teams = Array.isArray(project._teams) ? project._teams : [];
        var canManage = projectMemberCanManage(project);
        var rows = teams.length ? teams.map(function (team) {
            var selectedCount = Number(team.selected_member_count || 0);
            var totalCount = Number(team.member_count || 0);
            var role = team.default_project_role_name || 'Contributor';
            var meta = selectedCount + ' selected member' + (selectedCount === 1 ? '' : 's') + (totalCount ? ' of ' + totalCount : '') + ' · ' + role;
            return '<div class="pm-project-access-note"><i data-lucide="users"></i><span><strong>' + escapeHtml(team.team_name || 'Team') + '</strong><br>' + escapeHtml(meta) + '</span></div>';
        }).join('') : '<div class="pm-project-access-note"><i data-lucide="users"></i><span>No reusable Team is currently linked to this project.</span></div>';
        return '<div class="pm-project-team-assignment-block"><div class="pm-ui-panel-head"><div><h4 class="pm-ui-panel-title">Assigned Teams</h4><p class="pm-ui-panel-note">Reusable PMS Teams. Only selected Team members become project participants.</p></div>' +
            (canManage ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-page="teams"><i data-lucide="settings-2"></i> Manage Teams</button>' : '') +
            '</div><div class="pm-ui-panel-body">' + rows + '</div></div>';
    }

    function projectMembersPanelHtml(project) {
        var members = Array.isArray(project._members) ? project._members : [];
        var canManage = projectMemberCanManage(project);
        var disabled = project.id && canManage ? '' : ' disabled';
        var note = !project.id
            ? 'Save the project before assigning members.'
            : (canManage ? 'Select a verified ERP/eFactor user and assign a Project Role. The role controls access.' : 'You can view this project team. Member changes require Members Manage permission.');
        return '' +
            '<div class="pm-project-member-layout" data-project-detail-id="' + escapeHtml(project.id || '') + '">' +
                '<div class="pm-ui-panel pm-project-member-list-panel">' +
                    '<div class="pm-ui-panel-head">' +
                        '<div><h3 class="pm-ui-panel-title">Project team</h3><p class="pm-ui-panel-note">Project Roles define member authority. Module permissions remain the ERP/eFactor ceiling.</p></div>' +
                        '<span class="pm-status-chip pm-status-info">' + escapeHtml(String(members.length || project.members || 0)) + ' members</span>' +
                    '</div>' +
                    '<div class="pm-ui-panel-body">' + projectMemberSummaryHtml(members, project) + projectTeamAssignmentsHtml(project) + '<div class="pm-project-member-list" data-pm-project-members-list>' + projectMemberListHtml(members, project) + '</div></div>' +
                '</div>' +
                (canManage ? '<div class="pm-ui-panel pm-project-member-add-panel">' +
                    '<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Add member</h3><p class="pm-ui-panel-note">' + escapeHtml(note) + '</p></div></div>' +
                    '<div class="pm-ui-panel-body">' +
                        '<div class="pm-project-member-form">' +
                            '<div class="pm-field pm-field-full"><label>Person / Employee</label><select data-pm-project-member-person' + disabled + '><option value="">Loading PMS people...</option></select></div>' +
                            '<div class="pm-field pm-field-full"><label>Project Role</label><select data-pm-project-member-role data-selected-role-name="Contributor"' + disabled + '>' + memberRoleOptions('', 'Contributor') + '</select><small class="pm-field-hint">Access is inherited automatically from this Project Role; there is no separate access setting.</small></div>' +
                            '<div class="pm-field pm-field-full"><label>Project Allocation (%)</label><input type="number" min="0" max="100" value="100" data-pm-project-member-allocation' + disabled + '><small class="pm-field-hint">Share of this member\'s weekly working capacity planned for this project. Example: 50% means roughly half of their available project capacity.</small></div>' +
                            '<button class="pm-btn pm-btn-primary pm-field-full" type="button" data-pm-action="project-member-add"' + disabled + '><i data-lucide="user-plus"></i> Add to Project</button>' +
                        '</div>' +
                        '<div class="pm-project-access-note"><i data-lucide="shield-check"></i><span>Only active PMS People linked to a real ERP/eFactor login can be assigned. Project Owner is changed only through Project Settings.</span></div>' +
                    '</div>' +
                '</div>' : '<div class="pm-ui-panel pm-project-member-add-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Member administration</h3><p class="pm-ui-panel-note">Read-only for your current project authority.</p></div></div><div class="pm-ui-panel-body"><div class="pm-project-access-note"><i data-lucide="shield"></i><span>Ask the Project Owner or an authorized manager to add, remove, or change project members.</span></div></div></div>') +
            '</div>';
    }

    function populatePeopleSelect(select, people) {
        if (!select) {
            return;
        }
        people = Array.isArray(people) ? people : [];
        if (!people.length) {
            select.innerHTML = '<option value="">No verified people found</option>';
            return;
        }
        select.innerHTML = '<option value="">Select person</option>' + people.map(function (person) {
            var name = person.display_name || person.name || 'Employee';
            var meta = [person.employee_code || '', person.department_name || '', person.designation_name || ''].filter(Boolean).join(' · ');
            return '<option value="' + escapeHtml(person.people_id || person.id || '') + '">' + escapeHtml(name + (meta ? ' — ' + meta : '')) + '</option>';
        }).join('');
    }

    function hydrateProjectMemberSelects(root) {
        root = root || drawer || document;
        hydrateProjectRoleSelects(root);
        var selects = qsa('[data-pm-project-member-person]', root);
        if (!selects.length) {
            return;
        }
        if (projectPeopleCache) {
            selects.forEach(function (select) { populatePeopleSelect(select, projectPeopleCache); });
            return;
        }
        apiGet('people/data?limit=250&status=active')
            .then(function (data) {
                projectPeopleCache = data.people || [];
                selects.forEach(function (select) { populatePeopleSelect(select, projectPeopleCache); });
            })
            .catch(function (error) {
                selects.forEach(function (select) { select.innerHTML = '<option value="">People could not be loaded</option>'; });
                showToast('People not loaded', error.message || 'Unable to load PMS people directory.', 'danger');
            });
    }

    function memberDisplayLabel(member) {
        member = member || {};
        var name = member.display_name || member.name || 'Project Member';
        var meta = [member.role_name || member.role || '', member.department_name || member.department || '', member.designation_name || member.designation || ''].filter(Boolean).join(' · ');
        return name + (meta ? ' — ' + meta : '');
    }

    function populateWorkProjectSelect(select, projects, preferredProjectId) {
        if (!select) {
            return;
        }
        projects = Array.isArray(projects) ? projects : [];
        if (!projects.length) {
            select.innerHTML = '<option value="">No backend projects found</option>';
            select.disabled = false;
            return;
        }
        select.innerHTML = '<option value="">Select project</option>' + projects.map(function (project) {
            var id = project.id || project.project_id || '';
            var title = project.title || project.name || 'Untitled Project';
            var code = project.code || project.project_code || '';
            var selected = preferredProjectId && String(preferredProjectId) === String(id) ? ' selected' : '';
            return '<option value="' + escapeHtml(id) + '" data-project-id="' + escapeHtml(id) + '" data-project-title="' + escapeHtml(title) + '" data-project-template="' + escapeHtml(project.template || '') + '"' + selected + '>' + escapeHtml(title + (code ? ' · ' + code : '')) + '</option>';
        }).join('');
        select.disabled = false;
    }

    function hydrateWorkProjectSelects(root, preferredProjectId) {
        root = root || drawer || document;
        var selects = qsa('[data-pm-work-create-project]', root);
        if (!selects.length) {
            return;
        }
        if (workProjectCache) {
            selects.forEach(function (select) { populateWorkProjectSelect(select, workProjectCache, preferredProjectId || select.value); });
            selects.forEach(function (select) { var form = select.closest('[data-pm-work-create-form]'); hydrateWorkCreateAssignees(form); hydrateWorkCreateTeams(form); configureWorkCreateForProject(form); });
            return;
        }
        apiGet('projects/data')
            .then(function (data) {
                workProjectCache = (data.projects || []).map(projectFromApi);
                selects.forEach(function (select) { populateWorkProjectSelect(select, workProjectCache, preferredProjectId || select.value); });
                selects.forEach(function (select) { var form = select.closest('[data-pm-work-create-form]'); hydrateWorkCreateAssignees(form); hydrateWorkCreateTeams(form); configureWorkCreateForProject(form); });
            })
            .catch(function (error) {
                selects.forEach(function (select) { select.innerHTML = '<option value="">Projects could not be loaded</option>'; });
                showToast('Projects not loaded', error.message || 'Unable to load backend projects.', 'danger');
            });
    }

    function currentProjectIdFromSelect(select) {
        if (!select) {
            return '';
        }
        var option = select.options[select.selectedIndex];
        return select.value || (option ? option.getAttribute('data-project-id') : '') || '';
    }

    function fetchProjectMembers(projectId) {
        if (!projectId) {
            return Promise.resolve([]);
        }
        if (workProjectMembersCache[projectId]) {
            return Promise.resolve(workProjectMembersCache[projectId]);
        }
        return apiGet('projects/' + encodeURIComponent(projectId) + '/members/data').then(function (data) {
            // Assignment controls use the server-filtered ERP-authoritative list.
            // Fall back to members for backward compatibility with older endpoints.
            var members = data.assignable_members || data.members || [];
            workProjectMembersCache[projectId] = members;
            return members;
        });
    }

    function fetchProjectTeams(projectId) {
        if (!projectId) {
            return Promise.resolve([]);
        }
        if (workProjectTeamsCache[projectId]) {
            return Promise.resolve(workProjectTeamsCache[projectId]);
        }
        return apiGet('projects/' + encodeURIComponent(projectId) + '/teams/data').then(function (data) {
            var teams = data.teams || [];
            workProjectTeamsCache[projectId] = teams;
            return teams;
        });
    }

    function populateWorkTeamSelect(select, teams, selectedTeamId) {
        if (!select) return;
        teams = Array.isArray(teams) ? teams : [];
        select.innerHTML = '<option value="">No Team assignment</option>' + teams.map(function (team) {
            var count = Number(team.selected_member_count || 0);
            var label = (team.team_name || 'Team') + (count ? ' · ' + count + ' selected' : '');
            return '<option value="' + escapeHtml(team.id || '') + '"' + (String(selectedTeamId || '') === String(team.id || '') ? ' selected' : '') + '>' + escapeHtml(label) + '</option>';
        }).join('');
        select.disabled = false;
    }

    function projectTeamSelectedUserIds(teams, teamId) {
        if (!teamId) return [];
        teams = Array.isArray(teams) ? teams : [];
        for (var i = 0; i < teams.length; i++) {
            if (String(teams[i].id || '') === String(teamId)) {
                return (Array.isArray(teams[i].selected_member_user_ids) ? teams[i].selected_member_user_ids : []).map(function (id) { return String(id); });
            }
        }
        return [];
    }

    function membersForSelectedProjectTeam(members, teams, teamId) {
        members = Array.isArray(members) ? members : [];
        if (!teamId) return members;
        var selectedIds = projectTeamSelectedUserIds(teams, teamId);
        if (!selectedIds.length) return [];
        return members.filter(function (member) {
            return selectedIds.indexOf(String(member.user_id || '')) !== -1;
        });
    }

    function refreshWorkCreateAssigneesForTeam(form) {
        if (!form) return;
        var assigneeSelect = qs('[data-pm-work-create-owner]', form);
        var teamSelect = qs('[data-pm-work-create-team]', form);
        if (!assigneeSelect) return;
        var members = form._pmsProjectMembers || [];
        var teams = form._pmsProjectTeams || [];
        var teamId = teamSelect ? teamSelect.value : '';
        populateAssigneeSelect(assigneeSelect, membersForSelectedProjectTeam(members, teams, teamId), {});
        var hint = qs('[data-pm-work-assignee-hint]', assigneeSelect.parentNode || form);
        if (hint && teamId) hint.textContent = 'Only selected members of the assigned Team can be the responsible individual.';
    }

    function refreshWorkDetailAssigneesForTeam(root, item) {
        if (!root) return;
        item = item || root._pmsWorkDetailItem || {};
        var assigneeSelect = qs('[data-work-detail-owner]', root);
        var teamSelect = qs('[data-work-detail-team]', root);
        if (!assigneeSelect) return;
        var members = root._pmsProjectMembers || [];
        var teams = root._pmsProjectTeams || (Array.isArray(item.teams) ? item.teams : []);
        var teamId = teamSelect ? teamSelect.value : (item.teamId || '');
        populateAssigneeSelect(assigneeSelect, membersForSelectedProjectTeam(members, teams, teamId), {
            ownerName: item.owner || '',
            ownerUserId: item.ownerUserId || '',
            projectMemberId: item.projectMemberId || ''
        });
        if (!item.canUpdate || item.isTerminal) assigneeSelect.disabled = true;
        var hint = qs('[data-pm-work-assignee-hint]', assigneeSelect.parentNode || root);
        if (hint && teamId) hint.textContent = 'Only selected members of the assigned Team can be the responsible individual.';
    }

    function hydrateWorkCreateTeams(form) {
        form = form || (drawer ? qs('[data-pm-work-create-form]', drawer) : null);
        if (!form) return;
        var projectSelect = qs('[data-pm-work-create-project]', form);
        var teamSelect = qs('[data-pm-work-create-team]', form);
        var projectId = currentProjectIdFromSelect(projectSelect);
        if (!teamSelect) return;
        if (!projectId) {
            teamSelect.innerHTML = '<option value="">Select project first</option>';
            teamSelect.disabled = true;
            return;
        }
        teamSelect.innerHTML = '<option value="">Loading project Teams...</option>';
        teamSelect.disabled = true;
        fetchProjectTeams(projectId)
            .then(function (teams) {
                form._pmsProjectTeams = teams || [];
                populateWorkTeamSelect(teamSelect, teams, '');
                refreshWorkCreateAssigneesForTeam(form);
            })
            .catch(function (error) {
                teamSelect.innerHTML = '<option value="">Teams could not be loaded</option>';
                showToast('Teams not loaded', error.message || 'Unable to load project Teams.', 'warning');
            });
    }

    function hydrateWorkDetailTeams(root, item) {
        root = root || drawer || document;
        item = item || {};
        var select = qs('[data-work-detail-team]', root);
        if (!select) return;
        var projectId = item.projectId || item.project_id || '';
        if (!projectId) {
            select.innerHTML = '<option value="">No Team assignment</option>';
            return;
        }
        select.innerHTML = '<option value="">Loading project Teams...</option>';
        select.disabled = true;
        var teams = Array.isArray(item.teams) && item.teams.length ? item.teams : null;
        var promise = teams ? Promise.resolve(teams) : fetchProjectTeams(projectId);
        promise.then(function (rows) {
            var detailRoot = select.closest('[data-work-detail-id]') || root;
            detailRoot._pmsProjectTeams = rows || [];
            detailRoot._pmsWorkDetailItem = item;
            populateWorkTeamSelect(select, rows, item.teamId || '');
            refreshWorkDetailAssigneesForTeam(detailRoot, item);
            if (!item.canUpdate || item.isTerminal) select.disabled = true;
        }).catch(function (error) {
            select.innerHTML = '<option value="' + escapeHtml(item.teamId || '') + '">' + escapeHtml(item.teamName || 'No Team assignment') + '</option>';
            select.disabled = !item.canUpdate || !!item.isTerminal;
            showToast('Team list unavailable', error.message || 'Unable to load project Teams.', 'warning');
        });
    }

    function fetchProjectWorkItems(projectId) {
        if (!projectId) {
            return Promise.resolve([]);
        }
        if (workProjectItemsCache[projectId]) {
            return Promise.resolve(workProjectItemsCache[projectId]);
        }
        return apiGet('work-items/data?project_id=' + encodeURIComponent(projectId) + '&limit=250').then(function (data) {
            var items = (data.work_items || []).map(workItemFromApi);
            workProjectItemsCache[projectId] = items;
            return items;
        });
    }

    function fetchProjectConfiguration(projectId) {
        if (!projectId) return Promise.resolve(null);
        if (workProjectConfigCache[projectId]) return Promise.resolve(workProjectConfigCache[projectId]);
        if (workProjectConfigPromiseCache[projectId]) return workProjectConfigPromiseCache[projectId];
        workProjectConfigPromiseCache[projectId] = apiGet('projects/' + encodeURIComponent(projectId)).then(function (data) {
            var config = data && data.configuration && typeof data.configuration === 'object' ? data.configuration : null;
            if (config) workProjectConfigCache[projectId] = config;
            delete workProjectConfigPromiseCache[projectId];
            return config;
        }).catch(function (error) {
            delete workProjectConfigPromiseCache[projectId];
            throw error;
        });
        return workProjectConfigPromiseCache[projectId];
    }

    function populateParentWorkItemSelect(select, items, currentParentId, currentWorkItemId, workType, agileEnabled) {
        if (!select) return;
        items = Array.isArray(items) ? items : [];
        workType = String(workType || 'Task');
        var lower = workType.toLowerCase();
        var field = select.closest('.pm-field'), hint = field ? qs('.pm-field-hint', field) : null;
        if (lower === 'epic') {
            select.innerHTML = '<option value="">Epic is top-level</option>';
            select.disabled = true;
            if (hint) hint.textContent = 'Epics are top-level Agile work items and cannot have a parent.';
            return;
        }
        var relationMode = 'none';
        if (lower === 'sub-task') relationMode = 'execution';
        else if (agileEnabled && ['story','bug','feature'].indexOf(lower) !== -1) relationMode = 'epic';
        else if (agileEnabled && lower === 'task') relationMode = 'agile-parent';

        if (relationMode === 'none') {
            select.innerHTML = '<option value="">Top-level work item</option>';
            select.disabled = true;
            if (hint) hint.textContent = 'Use Sub-task for nested universal work. Agile Stories/Bugs/Features can optionally link to an Epic.';
            return;
        }

        var candidates = items.filter(function (item) {
            if (currentWorkItemId && String(item.id) === String(currentWorkItemId)) return false;
            var type = String(item.type || item.work_type || '').toLowerCase();
            if (relationMode === 'execution') return type !== 'epic' && type !== 'sub-task';
            if (relationMode === 'epic') return type === 'epic';
            if (relationMode === 'agile-parent') return ['story','bug','feature'].indexOf(type) !== -1;
            return false;
        });
        select.disabled = false;
        select.innerHTML = '<option value="">' + (lower === 'sub-task' ? 'Select parent' : 'No parent') + '</option>' + candidates.map(function (item) {
            return '<option value="' + escapeHtml(item.id || '') + '"' + (currentParentId && String(currentParentId) === String(item.id) ? ' selected' : '') + '>' + escapeHtml((item.code || 'WI') + ' · ' + (item.title || 'Work item')) + '</option>';
        }).join('');
        if (hint) {
            if (lower === 'sub-task') hint.textContent = 'Required. Choose an execution work item from this project.';
            else if (relationMode === 'epic') hint.textContent = 'Optional. Agile Stories, Bugs and Features can link only to an Epic.';
            else hint.textContent = 'Optional. Agile Task can be nested under a Story, Bug or Feature.';
        }
    }

    function refreshWorkCreateParentOptions(form) {
        if (!form) return;
        var select = qs('[data-pm-work-create-parent]', form), typeSelect = qs('[data-pm-work-create-type]', form);
        if (!select || !typeSelect) return;
        var meta = currentWorkProjectMeta(form), flags = (meta.configuration || {}).feature_flags || {};
        populateParentWorkItemSelect(select, form._pmsProjectWorkItems || [], select.value || '', '', typeSelect.value || 'Task', !!flags.agile_scrum);
    }

    function currentWorkProjectMeta(form) {
        var select = qs('[data-pm-work-create-project]', form || document);
        var option = select && select.options ? select.options[select.selectedIndex] : null;
        var template = option ? (option.getAttribute('data-project-template') || 'Internal Company Project') : 'Internal Company Project';
        var projectId = currentProjectIdFromSelect(select);
        var config = projectId ? workProjectConfigCache[projectId] : null;
        return { template: template, meta: config ? projectRuntimeMeta({ template: template, configuration: config }) : templateMeta(template), projectId: projectId, configuration: config };
    }

    function hydrateWorkCreateCustomFields(form, projectId) {
        if (!form) return Promise.resolve();
        var host = qs('[data-pm-work-create-custom-fields]', form);
        projectId = String(projectId || '');
        if (!host) return Promise.resolve();
        if (!projectId) {
            form._pmsCustomFieldProjectId = '';
            form._pmsCustomFieldContext = null;
            host.innerHTML = '<div class="pm-ui-note"><span>Select a project to load custom fields.</span></div>';
            return Promise.resolve();
        }
        if (String(form._pmsCustomFieldProjectId || '') === projectId && form._pmsCustomFieldContext) return Promise.resolve(form._pmsCustomFieldContext);
        var requestProjectId = projectId;
        host.innerHTML = '<div class="pm-ui-note"><span>Loading custom fields…</span></div>';
        return apiGet('custom-fields/context?entity_type=work_item&entity_id=0&project_id=' + encodeURIComponent(projectId)).then(function (data) {
            var selected = currentWorkProjectMeta(form).projectId;
            if (String(selected || '') !== String(requestProjectId)) return data;
            form._pmsCustomFieldProjectId = requestProjectId;
            form._pmsCustomFieldContext = data || {};
            host.innerHTML = customFieldsSectionHtml(data || {}, false, { title: 'Custom fields' });
            return data;
        }).catch(function (error) {
            if (String(currentWorkProjectMeta(form).projectId || '') === String(requestProjectId)) {
                form._pmsCustomFieldProjectId = requestProjectId;
                form._pmsCustomFieldContext = null;
                host.innerHTML = '<div class="pm-ui-note"><strong>Custom fields unavailable</strong><span>' + escapeHtml(error.message || 'Unable to load custom fields.') + '</span></div>';
            }
            throw error;
        });
    }

    function configureWorkCreateForProject(form) {
        if (!form) {
            return;
        }
        var contextMeta = currentWorkProjectMeta(form);
        var projectId = contextMeta.projectId;
        var meta = contextMeta.meta || templateMeta('Internal Company Project');
        hydrateWorkCreateCustomFields(form, projectId).catch(function (error) {
            showToast('Custom fields not loaded', error.message || 'Unable to load Work Item custom fields.', 'warning');
        });
        if (projectId && !contextMeta.configuration) {
            fetchProjectConfiguration(projectId).then(function () { configureWorkCreateForProject(form); }).catch(function (error) {
                showToast('Project configuration not loaded', error.message || 'Using preset fallback until the project configuration is available.', 'warning');
            });
        }
        var typeSelect = qs('[data-pm-work-create-type]', form);
        var statusSelect = qs('[data-pm-work-create-status]', form);
        var templateInput = qs('[data-pm-work-create-template]', form);
        var parentSelect = qs('[data-pm-work-create-parent]', form);
        if (templateInput) {
            templateInput.value = projectId ? (contextMeta.configuration ? 'Project-owned configuration' : 'Loading project configuration…') : 'Select project first';
        }
        if (typeSelect) {
            var oldType = typeSelect.value || '';
            var types = (meta.workTypes || ['Task']).slice();
            if (oldType && types.indexOf(oldType) === -1) {
                types.push(oldType);
            }
            typeSelect.innerHTML = types.map(function (type) { return '<option' + (type === oldType ? ' selected' : '') + '>' + escapeHtml(type) + '</option>'; }).join('');
            if (!typeSelect.value && types.length) {
                typeSelect.value = types[0];
            }
            updateWorkTypeFields(typeSelect);
            applyWorkCreatePrefill(form);
        }
        if (statusSelect) {
            var oldStatus = statusSelect.value || '';
            var statuses = (meta.board || ['To Do', 'In Progress', 'Review', 'Done']).slice();
            ['Blocked', 'Rework'].forEach(function (status) {
                if (statuses.indexOf(status) === -1) { statuses.push(status); }
            });
            if (oldStatus && statuses.indexOf(oldStatus) === -1) {
                statuses.push(oldStatus);
            }
            statusSelect.innerHTML = statuses.map(function (status) { return '<option' + (status === oldStatus ? ' selected' : '') + '>' + escapeHtml(status) + '</option>'; }).join('');
            if (!statusSelect.value && statuses.length) {
                statusSelect.value = statuses[0];
            }
        }
        if (!parentSelect) {
            return;
        }
        if (!projectId) {
            parentSelect.innerHTML = '<option value="">Select project first</option>';
            parentSelect.disabled = true;
            return;
        }
        parentSelect.innerHTML = '<option value="">Loading project work items...</option>';
        parentSelect.disabled = true;
        fetchProjectWorkItems(projectId)
            .then(function (items) { form._pmsProjectWorkItems = items || []; refreshWorkCreateParentOptions(form); applyWorkCreatePrefill(form); })
            .catch(function () {
                parentSelect.innerHTML = '<option value="">Parent items unavailable</option>';
                parentSelect.disabled = true;
            });
    }

    function populateAssigneeSelect(select, members, current) {
        if (!select) {
            return;
        }
        current = current || {};
        members = Array.isArray(members) ? members : [];
        if (!members.length) {
            select.innerHTML = '<option value="">No project members yet</option>';
            select.disabled = true;
            var hint = qs('[data-pm-work-assignee-hint]', select.parentNode || document);
            if (hint) {
                hint.textContent = 'Add members to this project before assigning work.';
            }
            return;
        }
        select.disabled = false;
        select.innerHTML = '<option value="">Unassigned</option>' + members.map(function (member) {
            var memberId = member.id || member.project_member_id || member.member_id || '';
            var userId = member.user_id || '';
            var peopleId = member.people_id || '';
            var name = member.display_name || member.name || 'Project Member';
            var selected = '';
            if (current.projectMemberId && String(current.projectMemberId) === String(memberId)) {
                selected = ' selected';
            } else if (!selected && current.ownerUserId && userId && String(current.ownerUserId) === String(userId)) {
                selected = ' selected';
            } else if (!selected && current.ownerName && String(current.ownerName).toLowerCase() === String(name).toLowerCase()) {
                selected = ' selected';
            }
            return '<option value="' + escapeHtml(memberId) + '" data-user-id="' + escapeHtml(userId) + '" data-people-id="' + escapeHtml(peopleId) + '" data-assignee-name="' + escapeHtml(name) + '"' + selected + '>' + escapeHtml(memberDisplayLabel(member)) + '</option>';
        }).join('');
        var selectedOption = select.options[select.selectedIndex];
        if ((!selectedOption || !selectedOption.value) && (current.ownerName || current.ownerUserId)) {
            select.insertAdjacentHTML('afterbegin', '<option value="" selected data-assignee-name="' + escapeHtml(current.ownerName || 'Current assignee') + '">' + escapeHtml((current.ownerName || 'Current assignee') + ' — not currently in project team') + '</option>');
        }
        var hintNode = qs('[data-pm-work-assignee-hint]', select.parentNode || document);
        if (hintNode) {
            hintNode.textContent = 'Only active project members are assignable.';
        }
    }

    function hydrateWorkCreateAssignees(form) {
        form = form || (drawer ? qs('[data-pm-work-create-form]', drawer) : null);
        if (!form) {
            return;
        }
        var projectSelect = qs('[data-pm-work-create-project]', form);
        var assigneeSelect = qs('[data-pm-work-create-owner]', form);
        var projectId = currentProjectIdFromSelect(projectSelect);
        if (!assigneeSelect) {
            return;
        }
        if (!projectId) {
            assigneeSelect.innerHTML = '<option value="">Select project first</option>';
            assigneeSelect.disabled = true;
            return;
        }
        assigneeSelect.innerHTML = '<option value="">Loading project members...</option>';
        assigneeSelect.disabled = true;
        fetchProjectMembers(projectId)
            .then(function (members) {
                form._pmsProjectMembers = members || [];
                refreshWorkCreateAssigneesForTeam(form);
            })
            .catch(function (error) {
                assigneeSelect.innerHTML = '<option value="">Members could not be loaded</option>';
                showToast('Members not loaded', error.message || 'Unable to load project members.', 'danger');
            });
    }

    function hydrateWorkDetailAssignees(root, item) {
        root = root || drawer || document;
        var select = qs('[data-work-detail-owner]', root);
        if (!select) {
            return;
        }
        item = item || {};
        var detail = select.closest('[data-work-detail-project-id]');
        var projectId = detail ? detail.getAttribute('data-work-detail-project-id') : (item.projectId || '');
        if (!projectId) {
            select.innerHTML = '<option value="" data-assignee-name="' + escapeHtml(item.owner || 'Project Manager') + '">' + escapeHtml(item.owner || 'Project Manager') + '</option>';
            return;
        }
        select.innerHTML = '<option value="">Loading project members...</option>';
        select.disabled = true;
        fetchProjectMembers(projectId)
            .then(function (members) {
                var detailRoot = select.closest('[data-work-detail-id]') || root;
                detailRoot._pmsProjectMembers = members || [];
                detailRoot._pmsWorkDetailItem = item;
                refreshWorkDetailAssigneesForTeam(detailRoot, item);
            })
            .catch(function (error) {
                select.innerHTML = '<option value="" data-assignee-name="' + escapeHtml(item.owner || 'Project Manager') + '">' + escapeHtml(item.owner || 'Project Manager') + '</option>';
                select.disabled = false;
                showToast('Assignee list unavailable', error.message || 'Unable to load project members.', 'warning');
            });
    }

    function hydrateWorkDetailHierarchy(root, item) {
        root = root || drawer || document;
        item = item || {};
        var typeSelect = qs('[data-work-edit-type]', root);
        var parentSelect = qs('[data-work-edit-parent]', root);
        if (!typeSelect || !parentSelect) return;
        var config = item.configuration && typeof item.configuration === 'object' ? item.configuration : null;
        var meta = config ? projectRuntimeMeta({ template: item.template || 'Internal Company Project', configuration: config }) : templateMeta(item.template || 'Internal Company Project');
        var types = (meta.workTypes || ['Task']).slice();
        if (item.type && types.indexOf(item.type) === -1) types.push(item.type);
        typeSelect.innerHTML = types.map(function (type) {
            return '<option' + (String(type) === String(item.type) ? ' selected' : '') + '>' + escapeHtml(type) + '</option>';
        }).join('');
        var agileEnabled = !!(config && config.feature_flags && config.feature_flags.agile_scrum);
        var detailForm = typeSelect.closest('[data-work-detail-edit-form]');
        var applyParents = function (items) {
            var list = items || [];
            if (detailForm) detailForm._pmsDetailWorkItems = list;
            populateParentWorkItemSelect(parentSelect, list, item.parentId || '', item.id || '', typeSelect.value || item.type || 'Task', agileEnabled);
        };
        if (!item.projectId) {
            applyParents([]);
            return;
        }
        fetchProjectWorkItems(item.projectId).then(applyParents).catch(function () {
            parentSelect.innerHTML = '<option value="">Parent items unavailable</option>';
            parentSelect.disabled = true;
        });
    }

    function refreshWorkDetailParentOptions(form) {
        if (!form) return;
        var detail = form.closest('[data-work-detail-code]');
        var typeSelect = qs('[data-work-edit-type]', form);
        var parentSelect = qs('[data-work-edit-parent]', form);
        if (!detail || !typeSelect || !parentSelect) return;
        var projectId = detail.getAttribute('data-work-detail-project-id') || '';
        var currentId = detail.getAttribute('data-work-detail-id') || '';
        var config = projectId ? workProjectConfigCache[projectId] : null;
        var agileEnabled = !!(config && config.feature_flags && config.feature_flags.agile_scrum);
        populateParentWorkItemSelect(parentSelect, form._pmsDetailWorkItems || [], parentSelect.value || '', currentId, typeSelect.value || 'Task', agileEnabled);
    }

    function assigneePayloadFromSelect(select) {
        if (!select) {
            return { project_member_id: '', owner_user_id: '', people_id: '', owner_name: '' };
        }
        var option = select.options[select.selectedIndex];
        var explicitName = option ? (option.getAttribute('data-assignee-name') || '') : '';
        return {
            project_member_id: select.value || '',
            owner_user_id: option ? (option.getAttribute('data-user-id') || '') : '',
            people_id: option ? (option.getAttribute('data-people-id') || '') : '',
            owner_name: explicitName || (select.value && option ? (option.textContent || '') : '')
        };
    }

    function applyWorkCreatePrefill(form) {
        if (!form || !form._pmsWorkCreatePrefill) return;
        var prefill = form._pmsWorkCreatePrefill;
        var typeSelect = qs('[data-pm-work-create-type]', form);
        var parentSelect = qs('[data-pm-work-create-parent]', form);
        if (typeSelect && prefill.type) {
            var hasType = Array.prototype.slice.call(typeSelect.options || []).some(function (option) { return String(option.value || option.textContent || '') === String(prefill.type); });
            if (hasType) {
                typeSelect.value = prefill.type;
                updateWorkTypeFields(typeSelect);
            }
        }
        if (parentSelect && prefill.parentId && !parentSelect.disabled) {
            var hasParent = Array.prototype.slice.call(parentSelect.options || []).some(function (option) { return String(option.value || '') === String(prefill.parentId); });
            if (hasParent) parentSelect.value = String(prefill.parentId);
        }
        var title = qs('[data-pm-work-create-title]', form);
        if (title && prefill.focusTitle !== false) {
            setTimeout(function () { try { title.focus(); } catch (ignore) {} }, 0);
        }
    }

    function openCreateWorkItemDrawer(source) {
        var projectId = source && source.getAttribute ? (source.getAttribute('data-project-id') || '') : '';
        var projectScope = source ? source.closest('[data-project-detail-id]') : null;
        if (!projectId && projectScope) {
            projectId = projectScope.getAttribute('data-project-detail-id') || '';
        }
        var parentWorkId = source && source.getAttribute ? (source.getAttribute('data-parent-work-id') || '') : '';
        var preferredType = source && source.getAttribute ? (source.getAttribute('data-work-create-prefill-type') || '') : '';
        var title = parentWorkId ? 'Create Child Work Item' : 'Create Work Item';
        openDrawer(title, workItemDrawerBody());
        var form = qs('[data-pm-work-create-form]', drawer || document);
        if (form && (parentWorkId || preferredType)) {
            form._pmsWorkCreatePrefill = { parentId: parentWorkId, type: preferredType || (parentWorkId ? 'Sub-task' : '') };
        }
        hydrateWorkProjectSelects(drawer || document, projectId);
        if (form) applyWorkCreatePrefill(form);
    }

    function renderProjectDetail(project, title, activePanel) {
        var bodyNode = drawer ? qs('[data-pm-drawer-body]', drawer) : null;
        var titleNode = drawer ? qs('[data-pm-drawer-title]', drawer) : null;
        if (titleNode) {
            titleNode.textContent = title || 'Project Details';
        }
        if (bodyNode) {
            bodyNode.innerHTML = projectDetailBody(project);
            if (activePanel) {
                activateProjectDetailPanel(activePanel, bodyNode);
            }
            initLucide();
            hydrateProjectMemberSelects(bodyNode);
        }
    }

    function activateProjectDetailPanel(panel, root) {
        root = root || drawer || document;
        qsa('[data-pm-local-tab="project-detail"]', root).forEach(function (button) {
            button.classList.toggle('pm-is-active', button.getAttribute('data-pm-target') === panel);
        });
        qsa('[data-pm-local-panel="project-detail"]', root).forEach(function (item) {
            item.classList.toggle('pm-is-active', item.getAttribute('data-pm-panel') === panel);
        });
    }

    function openProjectDetail(source) {
        var project = projectDataFromElement(source);
        openDrawer('Project Details', projectDetailBody(project));
        hydrateProjectMemberSelects(drawer || document);
        if (!project.id) {
            return;
        }
        apiGet('projects/' + encodeURIComponent(project.id))
            .then(function (data) {
                var loaded = projectFromApi(data.project || {});
                loaded._members = data.members || [];
                loaded._teams = data.teams || [];
                loaded._workItems = (data.work_items || []).map(workItemFromApi);
                loaded._milestones = data.milestones || [];
                loaded._meetings = data.meetings || [];
                loaded._documents = data.documents || [];
                loaded._comments = data.comments || [];
                loaded._activity = data.activity || [];
                loaded._permissions = data.permissions || [];
                loaded._projectStatuses = data.project_statuses || [];
                loaded._sectionAccess = data.section_access || loaded._sectionAccess || {};
                renderProjectDetail(loaded, 'Project Details');
            })
            .catch(function (error) {
                showToast('Project details not synced', error.message || 'Unable to load backend project details.', 'warning');
            });
    }

    function refreshOpenProjectDetail(projectId, activePanel) {
        if (!projectId) {
            return;
        }
        apiGet('projects/' + encodeURIComponent(projectId))
            .then(function (data) {
                var loaded = projectFromApi(data.project || {});
                loaded._members = data.members || [];
                loaded._teams = data.teams || [];
                loaded._workItems = (data.work_items || []).map(workItemFromApi);
                loaded._milestones = data.milestones || [];
                loaded._meetings = data.meetings || [];
                loaded._documents = data.documents || [];
                loaded._comments = data.comments || [];
                loaded._activity = data.activity || [];
                loaded._permissions = data.permissions || [];
                loaded._projectStatuses = data.project_statuses || [];
                loaded._sectionAccess = data.section_access || loaded._sectionAccess || {};
                var fullRoot = qs('[data-pm-project-full-page][data-project-detail-id=\"' + cssEscape(projectId) + '\"]');
                if (fullRoot) {
                    renderFullProjectDetail(loaded, activePanel || currentFullProjectPanel(fullRoot) || 'members');
                } else {
                    renderProjectDetail(loaded, 'Project Details', activePanel || 'members');
                }
                updateProjectMemberCount(projectId, loaded._members.length);
            })
            .catch(function (error) {
                showToast('Project refresh failed', error.message || 'Unable to refresh project details.', 'danger');
            });
    }

    function updateProjectMemberCount(projectId, count) {
        if (!projectId) {
            return;
        }
        qsa('[data-project-id="' + cssEscape(projectId) + '"]').forEach(function (node) {
            node.setAttribute('data-project-members', String(count));
            var stats = qsa('.pm-project-stats span', node);
            stats.forEach(function (stat) {
                if ((stat.textContent || '').toLowerCase().indexOf('members') !== -1) {
                    stat.textContent = String(count) + ' members';
                }
            });
        });
    }

    function cssEscape(value) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(String(value));
        }
        return String(value).replace(/"/g, '\\"');
    }

    function addProjectMember(source) {
        var root = source ? source.closest('[data-project-detail-id]') : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!projectId) {
            showToast('Project not saved', 'Load a backend project before adding members.', 'warning');
            return;
        }
        var currentProject = root._pmProject || null;
        if (currentProject && !projectMemberCanManage(currentProject)) {
            showToast('Permission required', 'You do not have permission to manage this project team.', 'warning');
            return;
        }
        var person = qs('[data-pm-project-member-person]', root);
        if (!person || !person.value) {
            showToast('Select person', 'Choose a verified PMS person first.', 'warning');
            return;
        }
        var roleSelect = qs('[data-pm-project-member-role]', root);
        var role = selectedProjectRole(roleSelect);
        var payload = {
            people_id: person.value,
            project_role_id: role.id || 0,
            role_name: role.name,
            allocation_percent: (qs('[data-pm-project-member-allocation]', root) || {}).value || 100
        };
        apiPost('projects/' + encodeURIComponent(projectId) + '/members/store', payload)
            .then(function () {
                showToast('Member added', 'Project team has been updated.', 'success');
                refreshOpenProjectDetail(projectId, 'members');
            })
            .catch(function (error) {
                showToast('Member not added', error.message || 'Unable to add project member.', 'danger');
            });
    }

    function saveProjectMember(source) {
        var row = source ? source.closest('[data-pm-project-member-row]') : null;
        var root = source ? source.closest('[data-project-detail-id]') : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        var memberId = row ? row.getAttribute('data-member-id') : '';
        if (!memberId) {
            return;
        }
        var roleSelect = qs('[data-member-role]', row);
        var role = selectedProjectRole(roleSelect);
        var payload = {
            project_role_id: role.id || 0,
            role_name: role.name,
            allocation_percent: (qs('[data-member-allocation]', row) || {}).value || 100
        };
        apiPost('projects/members/update/' + encodeURIComponent(memberId), payload)
            .then(function () {
                showToast('Member updated', 'Project Role and allocation were saved.', 'success');
                if (projectId) {
                    refreshOpenProjectDetail(projectId, 'members');
                }
            })
            .catch(function (error) {
                showToast('Member update failed', error.message || 'Unable to update member.', 'danger');
            });
    }

    function removeProjectMember(source) {
        var row = source ? source.closest('[data-pm-project-member-row]') : null;
        var root = source ? source.closest('[data-project-detail-id]') : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        var memberId = row ? row.getAttribute('data-member-id') : '';
        if (!memberId) {
            return;
        }
        if (!window.confirm('Remove this member from the project team? Active work, milestones, and meeting actions must be reassigned first.')) {
            return;
        }
        apiPost('projects/members/remove/' + encodeURIComponent(memberId), {})
            .then(function () {
                showToast('Member removed', 'Project team membership was removed.', 'success');
                if (projectId) {
                    refreshOpenProjectDetail(projectId, 'members');
                }
            })
            .catch(function (error) {
                showToast('Member remove failed', error.message || 'Unable to remove member.', 'danger');
            });
    }

    function projectDetailBody(project) {
        project = project || projectDataFromElement(null);
        var meta = projectRuntimeMeta(project);
        var plan = projectPlanData(project, meta);
        var members = Array.isArray(project._members) ? project._members : [];
        var workItems = Array.isArray(project._workItems) ? project._workItems : [];
        var milestones = Array.isArray(project._milestones) ? project._milestones : [];
        var comments = Array.isArray(project._comments) ? project._comments : [];
        var activity = Array.isArray(project._activity) ? project._activity : [];
        var membersAllowed = projectSectionAllowed(project, 'members');
        var workAllowed = projectSectionAllowed(project, 'work_items');
        var milestonesAllowed = projectFeatureEnabled(meta, 'milestones', true) && projectSectionAllowed(project, 'milestones');
        var meetingsAllowed = projectFeatureEnabled(meta, 'meetings', true) && projectSectionAllowed(project, 'meetings');
        var documentsAllowed = projectFeatureEnabled(meta, 'documents', true) && projectSectionAllowed(project, 'documents');
        var canCreateWork = workAllowed && projectHasPermission(project, 'work_items.create');
        var canOpenMessages = canOpenPage('messages');
        var canManageMilestones = milestonesAllowed && projectHasPermission(project, 'milestones.manage');
        var canManageMeetings = meetingsAllowed && projectHasPermission(project, 'meetings.manage');
        var canUploadDocuments = documentsAllowed && projectHasPermission(project, 'documents.upload');
        var canSettings = projectHasPermission(project, 'project.settings') || projectHasPermission(project, 'project.edit') || projectHasPermission(project, 'project.owner.transfer');
        var workRows = workItems.length ? workItems.slice(0, 6).map(function (item) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + (String(item.priority || '').toLowerCase() === 'critical' ? 'red' : 'cyan') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.title || 'Work item') + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.code || '') + ' · ' + (item.type || item.work_type || 'Task') + ' · ' + (item.status || 'To Do')) + '</div></div><span class="pm-status-chip ' + statusChipClass(item.priority || item.status) + '">' + escapeHtml(item.priority || 'Normal') + '</span></div>';
        }).join('') : '<div class="pm-project-empty-hint"><i data-lucide="list-checks"></i><strong>No linked work yet.</strong><span>Create project work items after team setup.</span></div>';
        var milestoneRows = milestones.length ? milestones.slice(0, 6).map(function (item) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.title || item.milestone_title || 'Milestone') + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.status || 'planned') + ' · Due ' + (item.due || item.due_date || 'not set')) + '</div></div></div>';
        }).join('') : '<div class="pm-project-empty-hint"><i data-lucide="flag"></i><strong>No milestones yet.</strong><span>Add a milestone to set the first checkpoint.</span></div>';
        var activityRows = projectDrawerCommunicationRows(project, comments, activity);
        return '' +
            '<div class="pm-project-detail-shell" data-project-detail-id="' + escapeHtml(project.id || '') + '">' +
                '<div class="pm-project-drawer-actions"><button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-project-page"' + (project.id ? '' : ' disabled') + '><i data-lucide="maximize-2"></i> Open Project Workspace</button><span class="pm-ui-panel-note">Use the full page for members, board, milestones, meetings, documents, activity, and settings.</span></div>' +
                '<div class="pm-detail-tabs" data-pm-local-tabs="project-detail">' +
                    '<button class="pm-ui-tab pm-is-active" type="button" data-pm-local-tab="project-detail" data-pm-target="overview">Overview</button>' +
                    '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="plan">Plan</button>' +
                    (membersAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="members">Members</button>' : '') +
                    (workAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="work">Work Items</button>' : '') +
                    (workAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="board">Board</button>' : '') +
                    (milestonesAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="milestones">Milestones</button>' : '') +
                    '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="timeline">Timeline</button>' +
                    (meetingsAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="meetings">Meetings</button>' : '') +
                    (documentsAllowed ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="documents">Documents</button>' : '') +
                    '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="activity">Activity</button>' +
                    (canSettings ? '<button class="pm-ui-tab" type="button" data-pm-local-tab="project-detail" data-pm-target="settings">Settings</button>' : '') +
                '</div>' +
                '<div class="pm-local-panel pm-is-active" data-pm-local-panel="project-detail" data-pm-panel="overview"><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><span class="pm-project-code">' + escapeHtml(project.code) + '</span><h3 class="pm-ui-panel-title">' + escapeHtml(project.title) + '</h3><p class="pm-ui-panel-note">' + escapeHtml(project.summary) + '</p></div><span class="pm-status-chip ' + statusChipClass(project.health) + '">' + escapeHtml(project.health) + '</span></div><div class="pm-ui-panel-body"><div class="pm-ui-mini-grid pm-project-detail-mini"><div class="pm-ui-mini"><span>Starting Preset</span><strong>' + escapeHtml(project.template) + '</strong></div><div class="pm-ui-mini"><span>Progress</span><strong>' + escapeHtml(project.progress) + '%</strong></div><div class="pm-ui-mini"><span>Owner</span><strong>' + escapeHtml(project.owner || 'Not set') + '</strong></div><div class="pm-ui-mini"><span>Priority</span><strong>' + escapeHtml(project.priority) + '</strong></div><div class="pm-ui-mini"><span>Due</span><strong>' + escapeHtml(project.due) + '</strong></div>' + (membersAllowed ? '<div class="pm-ui-mini"><span>Members</span><strong>' + escapeHtml(String(members.length || project.members || 0)) + '</strong></div>' : '') + (workAllowed ? '<div class="pm-ui-mini"><span>Open Work</span><strong>' + escapeHtml(project.open) + '</strong></div><div class="pm-ui-mini"><span>Blocked</span><strong>' + escapeHtml(project.blocked) + '</strong></div>' : '') + '</div><div class="pm-ui-progress" style="--pm-pct:' + escapeHtml(project.progress) + '%"><span></span></div><div class="pm-ui-chip-row">' + featureChips(meta.features) + '</div></div></div></div>' +
                '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="plan"><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project plan</h3><p class="pm-ui-panel-note">High-level scope, timeline, health and delivery rules.</p></div><span class="pm-status-chip ' + statusChipClass(project.status) + '">' + escapeHtml(project.status) + '</span></div><div class="pm-ui-panel-body"><div class="pm-ui-mini-grid"><div class="pm-ui-mini"><span>Start</span><strong>' + escapeHtml(project.start) + '</strong></div><div class="pm-ui-mini"><span>Due</span><strong>' + escapeHtml(project.due) + '</strong></div><div class="pm-ui-mini"><span>Next Milestone</span><strong>' + escapeHtml(project.next) + '</strong></div><div class="pm-ui-mini"><span>Health</span><strong>' + escapeHtml(project.health) + '</strong></div></div><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">Goal</div><div class="pm-ui-row-sub">' + escapeHtml(plan.primary_goal || 'No project goal has been saved yet.') + '</div></div></div><div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">Risk checkpoint</div><div class="pm-ui-row-sub">' + escapeHtml((plan.risks && plan.risks.length ? plan.risks[0] : 'No project risks have been recorded yet.')) + '</div></div></div></div></div></div></div>' +
                (membersAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="members">' + projectMembersPanelHtml(project) + '</div>' : '') +
                (workAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="work"><div class="pm-ui-scroll-list">' + workRows + '</div>' + (canCreateWork ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item">Add Work Item</button>' : '') + '</div>' : '') +
                (workAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="board"><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Default board workflow</h3><p class="pm-ui-panel-note">Project-owned workflow columns.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-board">Open Board</button></div><div class="pm-ui-panel-body"><div class="pm-ui-chip-row">' + featureChips(meta.board) + '</div></div></div></div>' : '') +
                (milestonesAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="milestones"><div class="pm-ui-scroll-list">' + milestoneRows + '<div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">Recommended labels</div><div class="pm-ui-row-sub">' + escapeHtml(meta.milestones.join(', ')) + '</div></div></div></div>' + (canManageMilestones ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-milestone">Add Milestone</button>' : '') + '</div>' : '') +
                '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="timeline"><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project Timeline / Gantt</h3><p class="pm-ui-panel-note">Review Work Items, Milestones, Sprints, Releases and Phase 14F dependency chains on the unified planning timeline.</p></div><button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-project-timeline"><i data-lucide="gantt-chart-square"></i> Open Timeline</button></div><div class="pm-ui-panel-body"><div class="pm-ui-mini-grid"><div class="pm-ui-mini"><span>Start</span><strong>' + escapeHtml(project.start || 'Not set') + '</strong></div><div class="pm-ui-mini"><span>Due</span><strong>' + escapeHtml(project.due || 'Not set') + '</strong></div><div class="pm-ui-mini"><span>Open Work</span><strong>' + escapeHtml(project.open) + '</strong></div><div class="pm-ui-mini"><span>Blocked</span><strong>' + escapeHtml(project.blocked) + '</strong></div></div><p class="pm-ui-panel-note">Scheduling is edited in the source records. The Timeline is read/navigate focused and does not drag dates automatically.</p></div></div></div>' +
                (meetingsAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="meetings"><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">Project review meeting</div><div class="pm-ui-row-sub">' + escapeHtml(project.meetings) + ' meetings · action items can become work items.</div></div>' + (canManageMeetings ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="create-meeting">Open</button>' : '') + '</div></div>' + (canManageMeetings ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-action-item">Add Action Item</button>' : '') + '</div>' : '') +
                (documentsAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="documents"><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot purple"></span><div><div class="pm-ui-row-title">Project document pack</div><div class="pm-ui-row-sub">' + escapeHtml(project.docs) + ' documents linked to project/work/milestones.</div></div>' + (canUploadDocuments ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="upload-document">Attach</button>' : '') + '</div></div></div>' : '') +
                '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="activity"><div class="pm-ui-scroll-list">' + activityRows + '</div></div>' +
                (canSettings ? '<div class="pm-local-panel" data-pm-local-panel="project-detail" data-pm-panel="settings"><div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project settings</h3><p class="pm-ui-panel-note">Lifecycle and project-owned configuration are managed in the full Project Workspace.</p></div><span class="pm-status-chip pm-status-info">' + escapeHtml(project.template) + '</span></div><div class="pm-ui-panel-body"><div class="pm-ui-mini-grid"><div class="pm-ui-mini"><span>Status</span><strong>' + escapeHtml(project.status) + '</strong></div><div class="pm-ui-mini"><span>Priority</span><strong>' + escapeHtml(project.priority) + '</strong></div><div class="pm-ui-mini"><span>Work Types</span><strong>' + escapeHtml(meta.workTypes.length) + '</strong></div></div><div class="pm-ui-chip-row">' + featureChips(meta.workTypes) + '</div><button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-project-page">Open Project Settings</button></div></div></div>' : '') +
            '</div>';
    }

    function workChecklistHtml(items, canEdit) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="list-checks"></i><span>No checklist items yet.</span></div>';
        }
        return items.map(function (entry, index) {
            var text = entry.item_text || entry.text || 'Checklist item';
            var id = entry.id || '';
            var done = Number(entry.is_done || 0) === 1;
            var checked = done ? ' checked' : '';
            var attr = id && canEdit ? ' data-work-checklist-toggle data-checklist-id="' + escapeHtml(id) + '"' : '';
            var required = Number(entry.is_required || entry.required || 0) === 1;
            return '<label class="pm-work-execution-row' + (done ? ' pm-is-complete' : '') + '">' +
                '<span class="pm-work-execution-check"><input type="checkbox"' + checked + attr + (canEdit ? '' : ' disabled') + '></span>' +
                '<span class="pm-work-execution-copy"><strong>' + escapeHtml(text) + '</strong><small>Step ' + escapeHtml(String(index + 1)) + (required ? ' · Required for completion' : '') + '</small></span>' +
                (required ? '<span class="pm-status-chip pm-status-warning">Required</span>' : '') +
            '</label>';
        }).join('');
    }

    function workCriteriaHtml(items, canEdit) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="badge-check"></i><span>No acceptance criteria yet.</span></div>';
        }
        return items.map(function (entry, index) {
            var text = entry.criteria_text || entry.text || 'Acceptance criterion';
            var id = entry.id || '';
            var done = Number(entry.is_done || 0) === 1;
            var checked = done ? ' checked' : '';
            var attr = id && canEdit ? ' data-work-criteria-toggle data-criteria-id="' + escapeHtml(id) + '"' : '';
            var required = Number(entry.is_required || entry.required || 0) === 1;
            return '<label class="pm-work-execution-row' + (done ? ' pm-is-complete' : '') + '">' +
                '<span class="pm-work-execution-check"><input type="checkbox"' + checked + attr + (canEdit ? '' : ' disabled') + '></span>' +
                '<span class="pm-work-execution-copy"><strong>' + escapeHtml(text) + '</strong><small>Criterion ' + escapeHtml(String(index + 1)) + (required ? ' · Required' : '') + '</small></span>' +
                (done ? '<span class="pm-status-chip pm-status-active">Met</span>' : '<span class="pm-status-chip">Open</span>') +
            '</label>';
        }).join('');
    }

    function workDodHtml(items, canEdit) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="badge-check"></i><span>No Definition of Done items yet.</span></div>';
        }
        return items.map(function (entry, index) {
            var text = entry.item_text || entry.text || 'Definition of Done item';
            var id = entry.id || '';
            var done = Number(entry.is_done || 0) === 1;
            var checked = done ? ' checked' : '';
            var attr = id && canEdit ? ' data-work-dod-toggle data-dod-id="' + escapeHtml(id) + '"' : '';
            var required = Number(entry.is_required || entry.required || 0) === 1;
            return '<label class="pm-work-execution-row' + (done ? ' pm-is-complete' : '') + '">' +
                '<span class="pm-work-execution-check"><input type="checkbox"' + checked + attr + (canEdit ? '' : ' disabled') + '></span>' +
                '<span class="pm-work-execution-copy"><strong>' + escapeHtml(text) + '</strong><small>Completion standard ' + escapeHtml(String(index + 1)) + (required ? ' · Required' : '') + '</small></span>' +
                (done ? '<span class="pm-status-chip pm-status-active">Satisfied</span>' : '<span class="pm-status-chip pm-status-warning">Pending</span>') +
            '</label>';
        }).join('');
    }

    function workCommentHtml(items) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="message-square"></i><span>No comments yet.</span></div>';
        }
        return items.map(function (entry) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(entry.created_by_name || 'PMS User') + '</div><div class="pm-ui-row-sub">' + escapeHtml(entry.body || entry.message || '') + '</div></div><span class="pm-status-chip pm-status-info">' + escapeHtml(entry.comment_type || 'Comment') + '</span></div>';
        }).join('');
    }

    function workActivityHtml(items) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="activity"></i><span>No activity recorded yet.</span></div>';
        }
        return items.map(function (entry) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(entry.action_key || 'Activity') + '</div><div class="pm-ui-row-sub">' + escapeHtml(entry.message || '') + '</div></div><span class="pm-status-chip pm-status-active">Activity</span></div>';
        }).join('');
    }

    function workTimeHtml(items, item) {
        items = Array.isArray(items) && items.length ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="timer-off"></i><span>No timesheet entries are linked to this work item yet.</span></div>';
        }
        return items.map(function (entry) {
            var hoursValue = entry.hours != null ? Number(entry.hours) : (entry.minutes ? Number(entry.minutes) / 60 : 0);
            var hours = (Math.round(hoursValue * 100) / 100) + 'h';
            var status = String(entry.status || 'draft').toLowerCase();
            var statusClass = status === 'approved' ? 'pm-status-active' : (status === 'rejected' ? 'pm-status-failed' : (status === 'submitted' ? 'pm-status-warning' : ''));
            var sub = [entry.display_name || '', entry.work_date || '', entry.notes || ''].filter(Boolean).join(' · ');
            return '<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(hours) + '</div><div class="pm-ui-row-sub">' + escapeHtml(sub || 'Project time entry') + '</div></div><span class="pm-status-chip ' + statusClass + '">' + escapeHtml(status.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); })) + '</span></div>';
        }).join('');
    }

    function workStatusOptions(item) {
        item = item || {};
        var meta = item.configuration ? projectRuntimeMeta({ template: item.template || 'Internal Company Project', configuration: item.configuration }) : templateMeta(item.template || 'Internal Company Project');
        var statuses = (meta.board || ['To Do', 'In Progress', 'Review', 'Done']).slice();
        ['Blocked', 'Rework'].forEach(function (status) { if (statuses.indexOf(status) === -1) { statuses.push(status); } });
        if (item.status && statuses.indexOf(item.status) === -1) { statuses.push(item.status); }
        return statuses.map(function (status) {
            return '<option' + (String(status) === String(item.status) ? ' selected' : '') + '>' + escapeHtml(status) + '</option>';
        }).join('');
    }

    function relationshipTypeLabel(type) {
        var labels = {
            blocks: 'Blocks',
            blocked_by: 'Blocked by',
            depends_on: 'Depends on',
            depended_on_by: 'Depended on by',
            related: 'Related to',
            duplicate_of: 'Duplicate of',
            has_duplicate: 'Has duplicate'
        };
        return labels[String(type || '').toLowerCase()] || 'Related';
    }

    function workRelationshipRowHtml(relationship) {
        relationship = relationship || {};
        var linked = relationship.workItem || workItemFromApi(relationship.work_item || {});
        var type = String(relationship.relationship_type || 'related').toLowerCase();
        var label = relationshipTypeLabel(type);
        var tone = (type === 'blocked_by' || type === 'depends_on') ? 'pm-status-warning' : (type === 'blocks' ? 'pm-status-blocked' : (type.indexOf('duplicate') !== -1 ? 'pm-status-failed' : 'pm-status-info'));
        var meta = [];
        if (linked.owner) meta.push(linked.owner);
        if (linked.priority) meta.push(linked.priority);
        if (linked.dueDate) meta.push('Due ' + linked.dueDate);
        return '<div class="pm-ui-row pm-work-relationship-row" data-work-relationship-id="' + escapeHtml(relationship.id || '') + '">' +
            '<span class="pm-ui-dot ' + (type === 'blocks' || type === 'blocked_by' ? 'red' : 'cyan') + '"></span>' +
            '<div class="pm-work-relationship-copy"><div class="pm-ui-row-title">' + escapeHtml((linked.code || 'WI') + ' · ' + (linked.title || 'Work item')) + '</div><div class="pm-ui-row-sub">' + escapeHtml((linked.status || 'Status unavailable') + (meta.length ? ' · ' + meta.join(' · ') : '')) + '</div></div>' +
            '<span class="pm-status-chip ' + tone + '">' + escapeHtml(label) + '</span>' +
            '<div class="pm-actions">' +
                '<button class="pm-btn pm-btn-ghost" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(linked.id || '') + '">Open</button>' +
                (Number(relationship.can_remove || 0) === 1 ? '<button class="pm-btn pm-btn-ghost" type="button" data-pm-action="remove-work-relationship" data-relationship-id="' + escapeHtml(relationship.id || '') + '">Remove</button>' : '') +
            '</div>' +
        '</div>';
    }

    function workRelationshipComposerHtml(item) {
        var candidates = Array.isArray(item.relationshipCandidates) ? item.relationshipCandidates : [];
        if (!item.canManageRelationships || item.isTerminal) return '';
        if (!candidates.length) {
            return '<div class="pm-ui-note"><span>No other work items in this project are available to link.</span></div>';
        }
        var options = candidates.map(function (candidate) {
            return '<option value="' + escapeHtml(candidate.id || '') + '">' + escapeHtml((candidate.code || 'WI') + ' · ' + (candidate.title || 'Work item') + ' · ' + (candidate.status || '')) + '</option>';
        }).join('');
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Add relationship</h3><p class="pm-ui-panel-note">Dependencies stay inside this project. Parent/child hierarchy remains managed from the Details tab so there is only one hierarchy source of truth.</p></div></div><div class="pm-ui-panel-body"><div class="pm-drawer-grid-2"><div class="pm-field"><label>Relationship</label><select data-work-relationship-type><option value="blocks">Blocks</option><option value="blocked_by">Blocked by</option><option value="depends_on">Depends on</option><option value="related">Related to</option><option value="duplicate_of">Duplicate of</option></select></div><div class="pm-field"><label>Target Work Item</label><select data-work-relationship-target><option value="">Select work item</option>' + options + '</select></div></div><button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-work-relationship"><i data-lucide="git-branch-plus"></i> Add Relationship</button></div></div>';
    }

    function workLinkedHtml(item) {
        item = item || {};
        var rows = [];
        var blockers = Array.isArray(item.completionBlockers) ? item.completionBlockers : [];
        if (item.relationshipSchemaError) {
            rows.push('<div class="pm-ui-note"><strong>Relationship schema unavailable</strong><span>' + escapeHtml(item.relationshipSchemaError) + '</span></div>');
        }
        if (blockers.length) {
            rows.push('<div class="pm-ui-note"><strong>Completion blocked</strong><span>' + escapeHtml(String(blockers.length) + ' open dependency blocker' + (blockers.length === 1 ? '' : 's') + ' must be resolved before this work item can complete.') + '</span></div>');
        }
        rows.push('<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.project || 'Project') + '</div><div class="pm-ui-row-sub">Parent project</div></div><span class="pm-status-chip pm-status-info">Project</span></div>');
        if (item.parent && item.parent.id) {
            rows.push('<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.parent.id) + '" data-work-code="' + escapeHtml(item.parent.code) + '" data-work-title="' + escapeHtml(item.parent.title) + '" data-work-project="' + escapeHtml(item.parent.project) + '" data-work-project-id="' + escapeHtml(item.parent.projectId) + '" data-work-type="' + escapeHtml(item.parent.type) + '" data-work-status="' + escapeHtml(item.parent.status) + '" data-work-priority="' + escapeHtml(item.parent.priority) + '" data-work-owner="' + escapeHtml(item.parent.owner) + '"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.parent.code + ' · ' + item.parent.title) + '</div><div class="pm-ui-row-sub">Parent work item · managed from Details</div></div><span class="pm-status-chip">Parent</span></button>');
        }
        (item.children || []).forEach(function (child) {
            rows.push('<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(child.id) + '" data-work-code="' + escapeHtml(child.code) + '" data-work-title="' + escapeHtml(child.title) + '" data-work-project="' + escapeHtml(child.project) + '" data-work-project-id="' + escapeHtml(child.projectId) + '" data-work-type="' + escapeHtml(child.type) + '" data-work-status="' + escapeHtml(child.status) + '" data-work-priority="' + escapeHtml(child.priority) + '" data-work-owner="' + escapeHtml(child.owner) + '"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(child.code + ' · ' + child.title) + '</div><div class="pm-ui-row-sub">Child work item · ' + escapeHtml(child.status) + '</div></div><span class="pm-status-chip">Child</span></button>');
        });
        (item.relationships || []).forEach(function (relationship) { rows.push(workRelationshipRowHtml(relationship)); });
        if (!item.parent && !(item.children || []).length && !(item.relationships || []).length) {
            rows.push('<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="git-branch"></i><span>No work-item dependencies or relationships yet.</span></div>');
        }
        return rows.join('') + workRelationshipComposerHtml(item);
    }

    function workRelationshipsOnlyHtml(item) {
        item = item || {};
        var rows = [];
        var blockers = Array.isArray(item.completionBlockers) ? item.completionBlockers : [];
        if (item.relationshipSchemaError) {
            rows.push('<div class="pm-ui-note"><strong>Relationship schema unavailable</strong><span>' + escapeHtml(item.relationshipSchemaError) + '</span></div>');
        }
        if (blockers.length) {
            rows.push('<div class="pm-ui-note"><strong>Completion blocked</strong><span>' + escapeHtml(String(blockers.length) + ' open dependency blocker' + (blockers.length === 1 ? '' : 's') + ' must be resolved before completion.') + '</span></div>');
        }
        (item.relationships || []).forEach(function (relationship) { rows.push(workRelationshipRowHtml(relationship)); });
        if (!(item.relationships || []).length && !item.relationshipSchemaError) {
            rows.push('<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="git-branch"></i><span>No linked work items or dependencies yet.</span></div>');
        }
        return rows.join('') + workRelationshipComposerHtml(item);
    }

    function workDetailDateLabel(value, fallback) {
        value = String(value || '').trim();
        if (!value) return fallback || 'Not set';
        return value;
    }

    function workDetailInitials(name) {
        var parts = String(name || 'PMS User').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return 'PU';
        return ((parts[0] || '').charAt(0) + (parts.length > 1 ? (parts[parts.length - 1] || '').charAt(0) : '')).toUpperCase();
    }

    function workDetailTimelineHtml(item, mode) {
        item = item || {};
        mode = mode || 'all';
        var rows = [];
        if (mode === 'all' || mode === 'comments') {
            (item.comments || []).forEach(function (entry) {
                rows.push({
                    kind: 'comment',
                    at: entry.created_at || '',
                    html: '<article class="pm-work-activity-entry"><span class="pm-work-activity-avatar">' + escapeHtml(workDetailInitials(entry.created_by_name || 'PMS User')) + '</span><div class="pm-work-activity-content"><div class="pm-work-activity-head"><strong>' + escapeHtml(entry.created_by_name || 'PMS User') + '</strong><span>commented' + (entry.created_at ? ' · ' + escapeHtml(entry.created_at) : '') + '</span></div><div class="pm-work-activity-message">' + escapeHtml(entry.body || entry.message || '').replace(/\n/g, '<br>') + '</div>' + (Number(entry.is_resolved || 0) === 1 ? '<span class="pm-status-chip pm-status-active">Resolved thread</span>' : '') + '</div></article>'
                });
            });
        }
        if (mode === 'all' || mode === 'history') {
            (item.activity || []).forEach(function (entry) {
                rows.push({
                    kind: 'history',
                    at: entry.created_at || '',
                    html: '<article class="pm-work-activity-entry"><span class="pm-work-activity-icon"><i data-lucide="history"></i></span><div class="pm-work-activity-content"><div class="pm-work-activity-head"><strong>' + escapeHtml(entry.actor_name || 'PMS') + '</strong><span>' + escapeHtml(String(entry.action_key || 'Activity').replace(/_/g, ' ')) + (entry.created_at ? ' · ' + escapeHtml(entry.created_at) : '') + '</span></div><div class="pm-work-activity-message">' + escapeHtml(entry.message || 'Work item updated.') + '</div></div></article>'
                });
            });
        }
        if (mode === 'all' || mode === 'time') {
            (item.timeLogs || item.time_logs || []).forEach(function (entry) {
                var hoursValue = entry.hours != null ? Number(entry.hours) : (entry.minutes ? Number(entry.minutes) / 60 : 0);
                var hours = (Math.round(hoursValue * 100) / 100) + 'h';
                rows.push({
                    kind: 'time',
                    at: entry.created_at || entry.work_date || '',
                    html: '<article class="pm-work-activity-entry"><span class="pm-work-activity-icon"><i data-lucide="timer"></i></span><div class="pm-work-activity-content"><div class="pm-work-activity-head"><strong>' + escapeHtml(entry.display_name || 'PMS User') + '</strong><span>logged ' + escapeHtml(hours) + (entry.work_date ? ' · ' + escapeHtml(entry.work_date) : '') + '</span></div><div class="pm-work-activity-message">' + escapeHtml(entry.notes || 'Time logged against this work item.') + '</div></div><span class="pm-status-chip">' + escapeHtml(String(entry.status || 'draft').replace(/_/g, ' ')) + '</span></article>'
                });
            });
        }
        rows.sort(function (a, b) { return String(b.at || '').localeCompare(String(a.at || '')); });
        if (!rows.length) {
            var label = mode === 'comments' ? 'comments' : (mode === 'history' ? 'history' : (mode === 'time' ? 'time logs' : 'activity'));
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="activity"></i><span>No ' + escapeHtml(label) + ' yet.</span></div>';
        }
        return rows.map(function (row) { return row.html; }).join('');
    }

    function workDetailCommentComposerHtml(item, canComment) {
        if (!canComment) {
            return '<div class="pm-ui-note"><span>You can read this discussion, but your project role does not allow new comments.</span></div>';
        }
        return '<div class="pm-work-comment-composer"><span class="pm-work-activity-avatar">' + escapeHtml(workDetailInitials(context.displayName || context.userName || 'You')) + '</span><div class="pm-work-comment-box"><textarea rows="3" maxlength="8000" data-work-comment-body placeholder="Add a comment…"></textarea><div class="pm-work-comment-actions"><span>Use the full discussion for replies, mentions and comment attachments.</span><div class="pm-actions"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-work-comment-inline"><i data-lucide="messages-square"></i> Full discussion</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="save-work-comment-inline"><i data-lucide="send"></i> Comment</button></div></div></div></div>';
    }

    function workItemChecklistDoneCount(items) {
        items = Array.isArray(items) ? items : [];
        return items.filter(function (entry) { return Number(entry && entry.is_done || 0) === 1; }).length;
    }

    function workItemDescriptionExcerpt(value) {
        var text = String(value || '').replace(/\s+/g, ' ').trim();
        if (!text) return 'Add a clear description so the team understands the context, expected outcome and delivery requirements.';
        return text.length > 190 ? text.slice(0, 187) + '…' : text;
    }

    function workItemExecutionDone(items) {
        items = Array.isArray(items) ? items : [];
        return items.filter(function (entry) { return Number(entry && entry.is_done || 0) === 1; }).length;
    }

    function workItemChildCompleted(child) {
        child = child || {};
        if (Number(child.is_completed || 0) === 1) return true;
        var status = String(child.status || '').trim().toLowerCase();
        return /^(done|completed|complete|closed|resolved)$/.test(status);
    }

    function workItemProgressSummaryHtml(label, done, total, note) {
        total = Number(total || 0);
        done = Number(done || 0);
        var percent = total > 0 ? Math.round((done / total) * 100) : 0;
        return '<div class="pm-work-progress-summary">' +
            '<div class="pm-work-progress-summary-head"><div><strong>' + escapeHtml(label || 'Progress') + '</strong><small>' + escapeHtml(note || (total ? (done + ' of ' + total + ' complete') : 'Nothing added yet')) + '</small></div><span>' + escapeHtml(total ? (percent + '%') : '—') + '</span></div>' +
            '<div class="pm-work-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + escapeHtml(String(percent)) + '"><span style="width:' + escapeHtml(String(percent)) + '%"></span></div>' +
        '</div>';
    }

    function workTimeSummaryHtml(item) {
        item = item || {};
        var original = String(item.estimate || '').trim() || 'Not set';
        var logged = String(item.logged || '').trim() || '0h';
        var remaining = String(item.remainingEstimate || '').trim();
        if (!remaining && Number(item.remainingEstimateMinutes || 0) > 0) {
            remaining = Math.round((Number(item.remainingEstimateMinutes || 0) / 60) * 100) / 100 + 'h';
        }
        return '<div class="pm-work-time-summary">' +
            '<div><span>Original estimate</span><strong>' + escapeHtml(original) + '</strong></div>' +
            '<div><span>Logged</span><strong>' + escapeHtml(logged) + '</strong></div>' +
            '<div><span>Remaining</span><strong>' + escapeHtml(remaining || 'Not tracked yet') + '</strong></div>' +
        '</div>';
    }

    function workItemChildrenRowsHtml(item) {
        item = item || {};
        var rows = [];
        if (item.parent && item.parent.id) {
            rows.push('<button class="pm-work-compact-row pm-work-hierarchy-parent" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.parent.id) + '"><span class="pm-work-compact-kind pm-work-compact-kind-parent"><i data-lucide="corner-up-left"></i></span><span class="pm-work-compact-copy"><strong>' + escapeHtml((item.parent.code || 'WI') + ' · ' + (item.parent.title || 'Parent work item')) + '</strong><small>Parent work item</small></span><span class="pm-status-chip">Parent</span></button>');
        }
        (item.children || []).forEach(function (child) {
            var meta = [];
            if (child.owner) meta.push(child.owner);
            if (child.priority) meta.push(child.priority);
            if (child.dueDate) meta.push('Due ' + child.dueDate);
            rows.push('<button class="pm-work-compact-row' + (workItemChildCompleted(child) ? ' pm-is-complete' : '') + '" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(child.id || '') + '">' +
                '<span class="pm-work-compact-kind"><i data-lucide="square-check-big"></i></span>' +
                '<span class="pm-work-compact-copy"><strong>' + escapeHtml((child.code || 'WI') + ' · ' + (child.title || 'Work item')) + '</strong><small>' + escapeHtml(meta.length ? meta.join(' · ') : 'Unassigned') + '</small></span>' +
                '<span class="pm-status-chip ' + statusChipClass(child.status) + '">' + escapeHtml(child.status || 'Open') + '</span>' +
            '</button>');
        });
        if (!rows.length) {
            rows.push('<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="git-fork"></i><span>No parent or child work items yet.</span></div>');
        }
        return rows.join('');
    }

    function workItemSubpageAllowed(target, agileEnabled) {
        var allowed = ['details', 'subtasks', 'checklist', 'criteria', 'attachments', 'activity'];
        if (agileEnabled) allowed.push('dod');
        return allowed.indexOf(String(target || '').trim()) !== -1;
    }

    function workItemCurrentSubpage(agileEnabled) {
        var target = 'details';
        if (typeof URLSearchParams !== 'undefined' && qs('[data-pm-work-item-page]')) {
            try {
                target = new URLSearchParams(window.location.search || '').get('pm_work_tab') || 'details';
            } catch (ignore) {}
        }
        return workItemSubpageAllowed(target, agileEnabled) ? target : 'details';
    }

    function workItemSectionNavButton(target, label, count, active) {
        var icons = { details: 'square-kanban', subtasks: 'list-tree', checklist: 'list-checks', criteria: 'badge-check', dod: 'shield-check', attachments: 'paperclip', activity: 'activity' };
        return '<button class="pm-work-section-nav-item' + (active ? ' pm-is-active' : '') + '" type="button" data-pm-action="switch-work-subpage" data-work-subpage-target="' + escapeHtml(target) + '"><i data-lucide="' + escapeHtml(icons[target] || 'circle') + '"></i><span>' + escapeHtml(label) + '</span>' + (count !== '' && count != null ? '<small>' + escapeHtml(String(count)) + '</small>' : '') + '</button>';
    }

    function workItemSubpagePanel(target, active, body) {
        return '<div class="pm-work-subpage' + (active ? ' pm-is-active' : '') + '" data-work-subpage="' + escapeHtml(target) + '">' + body + '</div>';
    }

    function workItemDetailBody(item) {
        item = item || workItemDataFromElement(null);
        var hasPermissionData = item.permissions && typeof item.permissions === 'object';
        var canUpdate = hasPermissionData ? !!item.canUpdate : false;
        var canMove = hasPermissionData ? !!item.canMove : false;
        var canArchive = hasPermissionData ? !!item.canArchive : false;
        var canComment = hasPermissionData ? !!item.canComment : false;
        var canLogTime = hasPermissionData ? !!item.canLogTime : false;
        var canUploadDocument = hasPermissionData ? !!item.canUploadDocument : false;
        var workflowColumns = item.configuration && Array.isArray(item.configuration.workflow_columns) ? item.configuration.workflow_columns : [];
        var finalColumn = workflowColumns.length ? workflowColumns[workflowColumns.length - 1] : '';
        var isTerminal = item.isTerminal === true || fullBoardIsTerminal(item.status, finalColumn);
        var definitionDisabled = (!canUpdate || isTerminal) ? ' disabled' : '';
        var agileEnabled = !!(item.configuration && item.configuration.feature_flags && item.configuration.feature_flags.agile_scrum);
        var children = Array.isArray(item.children) ? item.children : [];
        var childCount = children.length;
        var childDone = children.filter(workItemChildCompleted).length;
        var relationCount = Array.isArray(item.relationships) ? item.relationships.length : 0;
        var checklist = Array.isArray(item.checklist) ? item.checklist : [];
        var checklistCount = checklist.length;
        var checklistDone = workItemChecklistDoneCount(checklist);
        var criteria = Array.isArray(item.acceptanceCriteria || item.acceptance_criteria) ? (item.acceptanceCriteria || item.acceptance_criteria) : [];
        var criteriaCount = criteria.length;
        var criteriaDone = workItemExecutionDone(criteria);
        var dodItems = Array.isArray(item.definitionOfDone || item.definition_of_done) ? (item.definitionOfDone || item.definition_of_done) : [];
        var dodDone = workItemExecutionDone(dodItems);
        var documentCount = Array.isArray(item.documents) ? item.documents.length : 0;
        var commentCount = Array.isArray(item.comments) ? item.comments.length : 0;
        var timeCount = Array.isArray(item.timeLogs || item.time_logs) ? (item.timeLogs || item.time_logs).length : 0;
        var historyCount = Array.isArray(item.activity) ? item.activity.length : 0;
        var archiveAction = canArchive && (isTerminal || String(item.status || '').toLowerCase() === 'cancelled') ? '<button class="pm-btn pm-btn-danger pm-btn-sm" type="button" data-pm-action="archive-work-item"><i data-lucide="archive"></i> Archive</button>' : '';
        var descriptionExcerpt = workItemDescriptionExcerpt(item.details || '');
        var projectLabel = item.projectCode || item.project || 'Project';
        var statusControl = '<select class="pm-work-status-select pm-work-hero-status" data-work-detail-status' + (!canMove ? ' disabled' : '') + '>' + workStatusOptions(item) + '</select>';
        var saveStatusAction = (canUpdate || canMove) ? '<button class="pm-btn pm-btn-primary pm-btn-sm" type="button" data-pm-action="save-work-item-update"><i data-lucide="check"></i> Save</button>' : '';
        var activeSubpage = workItemCurrentSubpage(agileEnabled);

        var sectionNav = '' +
            workItemSectionNavButton('details', 'Details', '', activeSubpage === 'details') +
            workItemSectionNavButton('subtasks', 'Subtasks', childCount ? (childDone + '/' + childCount) : 0, activeSubpage === 'subtasks') +
            workItemSectionNavButton('checklist', 'Checklist', checklistCount ? (checklistDone + '/' + checklistCount) : 0, activeSubpage === 'checklist') +
            workItemSectionNavButton('criteria', 'Acceptance Criteria', criteriaCount ? (criteriaDone + '/' + criteriaCount) : 0, activeSubpage === 'criteria') +
            (agileEnabled ? workItemSectionNavButton('dod', 'Definition of Done', dodItems.length ? (dodDone + '/' + dodItems.length) : 0, activeSubpage === 'dod') : '') +
            workItemSectionNavButton('attachments', 'Attachments', documentCount, activeSubpage === 'attachments') +
            workItemSectionNavButton('activity', 'Activity', commentCount + historyCount + timeCount, activeSubpage === 'activity');

        var detailsSubpage = '' +
            '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Description</h3><p>Context, requirements, expected result and implementation notes.</p></div>' + (canUpdate && !isTerminal ? '<button class="pm-link-btn" type="button" data-pm-action="save-work-item-details"><i data-lucide="save"></i> Save description</button>' : '') + '</div><textarea class="pm-work-description-input" rows="8" data-work-edit-description' + definitionDisabled + ' placeholder="Add context, requirements, expected outcome, or implementation notes…">' + escapeHtml(item.details || '') + '</textarea></section>' +
            '<section class="pm-work-content-section pm-work-surface-section pm-work-delivery-section"><div class="pm-work-section-head"><div><h3>Delivery snapshot</h3><p>Execution signals calculated from the current Work Item data.</p></div></div><div class="pm-work-delivery-grid">' +
                '<div><span>Status</span><strong>' + escapeHtml(item.status || 'Open') + '</strong></div>' +
                '<div><span>Due date</span><strong>' + escapeHtml(workDetailDateLabel(item.dueDate, 'Not set')) + '</strong></div>' +
                '<div><span>Estimate</span><strong>' + escapeHtml(item.estimate || 'Not set') + '</strong></div>' +
                '<div><span>Logged time</span><strong>' + escapeHtml(item.logged || '0h') + '</strong></div>' +
                '<div><span>Subtasks</span><strong>' + escapeHtml(childCount ? (childDone + '/' + childCount + ' complete') : 'None') + '</strong></div>' +
                '<div><span>Checklist</span><strong>' + escapeHtml(checklistCount ? (checklistDone + '/' + checklistCount + ' complete') : 'None') + '</strong></div>' +
            '</div></section>' +
            '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Linked Work Items</h3><p>Dependencies and relationships that influence delivery.</p></div><span>' + escapeHtml(String(relationCount)) + '</span></div><div class="pm-work-linked-list">' + workRelationshipsOnlyHtml(item) + '</div></section>';

        var subtasksSubpage = '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Subtasks & hierarchy</h3><p>Parent and child work connected to this item.</p></div><div class="pm-actions"><span>' + escapeHtml(String(childCount)) + '</span>' + (canUpdate && !isTerminal ? '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="create-subtask" data-project-id="' + escapeHtml(item.projectId || '') + '" data-parent-work-id="' + escapeHtml(item.id || '') + '" data-work-create-prefill-type="Sub-task"><i data-lucide="plus"></i> Add Child Work</button>' : '') + '</div></div>' + workItemProgressSummaryHtml('Subtask progress', childDone, childCount, childCount ? (childDone + ' of ' + childCount + ' completed') : 'Create child work when this item needs independent ownership or planning.') + '<div class="pm-work-compact-list">' + workItemChildrenRowsHtml(item) + '</div></section>';

        var checklistSubpage = '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Checklist</h3><p>Small execution steps that stay lightweight and do not become separate Work Items.</p></div><span>' + escapeHtml(checklistCount ? (checklistDone + '/' + checklistCount) : '0') + '</span></div>' + workItemProgressSummaryHtml('Checklist progress', checklistDone, checklistCount, checklistCount ? (checklistDone + ' of ' + checklistCount + ' completed') : 'Add small execution steps here; use Subtasks for independently owned work.') + '<div class="pm-work-check-list pm-work-execution-list" data-pm-inline-list="work-checklist">' + workChecklistHtml(checklist, canUpdate && !isTerminal) + '</div>' + (canUpdate && !isTerminal ? '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="add-checklist-row"><i data-lucide="plus"></i> Add checklist item</button>' : '') + '</section>';

        var criteriaSubpage = '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Acceptance Criteria</h3><p>Conditions that define whether this Work Item produced the expected result.</p></div><span>' + escapeHtml(criteriaCount ? (criteriaDone + '/' + criteriaCount) : '0') + '</span></div>' + workItemProgressSummaryHtml('Acceptance readiness', criteriaDone, criteriaCount, criteriaCount ? (criteriaDone + ' of ' + criteriaCount + ' criteria met') : 'Define measurable conditions for acceptable completion.') + '<div class="pm-work-check-list pm-work-execution-list" data-pm-inline-list="work-criteria">' + workCriteriaHtml(criteria, canUpdate && !isTerminal) + '</div>' + (canUpdate && !isTerminal ? '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="add-criteria-row"><i data-lucide="plus"></i> Add criterion</button>' : '') + '</section>';

        var dodSubpage = agileEnabled ? '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Definition of Done</h3><p>Project completion standards that are separate from this item\'s Acceptance Criteria.</p></div><span>' + escapeHtml(dodItems.length ? (dodDone + '/' + dodItems.length) : '0') + '</span></div>' + workItemProgressSummaryHtml('Completion standard', dodDone, dodItems.length, dodItems.length ? (dodDone + ' of ' + dodItems.length + ' standards satisfied') : 'Add the project or type-level standards required before completion.') + '<div class="pm-work-check-list pm-work-execution-list" data-pm-inline-list="work-dod">' + workDodHtml(dodItems, canUpdate && !isTerminal) + '</div>' + (canUpdate && !isTerminal ? '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="add-dod-row"><i data-lucide="plus"></i> Add DoD item</button>' : '') + '</section>' : '';

        var attachmentsSubpage = '<section class="pm-work-content-section pm-work-surface-section"><div class="pm-work-section-head"><div><h3>Attachments</h3><p>Files and evidence linked directly to this Work Item.</p></div><span>' + escapeHtml(String(documentCount)) + '</span></div><div class="pm-ui-scroll-list pm-work-page-file-list" data-pm-inline-list="work-documents">' + workDocumentHtml(item.documents || []) + '</div>' + (canUploadDocument ? '<button class="pm-btn pm-btn-soft pm-btn-sm" type="button" data-pm-action="add-attachment-inline"><i data-lucide="paperclip"></i> Attach document</button>' : '') + '</section>';

        var activitySubpage = '<section class="pm-work-content-section pm-work-surface-section pm-work-activity-section"><div class="pm-work-section-head"><div><h3>Activity</h3><p>Comments, field history and work logs in one chronological record.</p></div><span>' + escapeHtml(String(commentCount + historyCount + timeCount)) + ' events</span></div>' +
            '<div class="pm-detail-tabs pm-work-activity-tabs" data-pm-local-tabs="work-activity"><button class="pm-ui-tab pm-is-active" type="button" data-pm-local-tab="work-activity" data-pm-target="all">All</button><button class="pm-ui-tab" type="button" data-pm-local-tab="work-activity" data-pm-target="comments">Comments <span>' + escapeHtml(String(commentCount)) + '</span></button><button class="pm-ui-tab" type="button" data-pm-local-tab="work-activity" data-pm-target="history">History <span>' + escapeHtml(String(historyCount)) + '</span></button><button class="pm-ui-tab" type="button" data-pm-local-tab="work-activity" data-pm-target="time">Work Log <span>' + escapeHtml(String(timeCount)) + '</span></button></div>' +
            '<div class="pm-local-panel pm-is-active" data-pm-local-panel="work-activity" data-pm-panel="all">' + workDetailCommentComposerHtml(item, canComment) + '<div class="pm-work-activity-list">' + workDetailTimelineHtml(item, 'all') + '</div></div>' +
            '<div class="pm-local-panel" data-pm-local-panel="work-activity" data-pm-panel="comments">' + workDetailCommentComposerHtml(item, canComment) + '<div class="pm-work-activity-list">' + workDetailTimelineHtml(item, 'comments') + '</div></div>' +
            '<div class="pm-local-panel" data-pm-local-panel="work-activity" data-pm-panel="history"><div class="pm-work-activity-list">' + workDetailTimelineHtml(item, 'history') + '</div></div>' +
            '<div class="pm-local-panel" data-pm-local-panel="work-activity" data-pm-panel="time">' + workTimeSummaryHtml(item) + '<div class="pm-work-activity-list">' + workDetailTimelineHtml(item, 'time') + '</div>' + (canLogTime ? '<div class="pm-actions pm-work-log-actions"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-time-log-inline">Quick log</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="log-timesheet">Open Timesheet</button></div>' : '') + '</div>' +
            '</section>';

        return '' +
            '<div class="pm-work-detail pm-work-detail-focus pm-work-detail-page-v2 pm-work-detail-page-v3" data-work-detail-code="' + escapeHtml(item.code) + '" data-work-detail-id="' + escapeHtml(item.id || '') + '" data-work-detail-project-id="' + escapeHtml(item.projectId || item.project_id || '') + '" data-work-detail-current-status="' + escapeHtml(item.status || '') + '" data-work-detail-final-status="' + escapeHtml(finalColumn || '') + '">' +
                '<div class="pm-work-detail-topbar"><div class="pm-work-detail-breadcrumb"><button type="button" class="pm-work-back-link" data-pm-page="work-items"><i data-lucide="arrow-left"></i><span>All Work</span></button><span class="pm-work-breadcrumb-separator"></span><button type="button" class="pm-link-btn" data-pm-action="open-project-page" data-project-id="' + escapeHtml(item.projectId || '') + '">' + escapeHtml(projectLabel) + '</button><i data-lucide="chevron-right"></i><span>' + escapeHtml(item.code || 'Work Item') + '</span></div><div class="pm-actions"><button class="pm-btn pm-btn-soft pm-btn-sm pm-work-copy-link" type="button" data-pm-action="copy-work-item-link" title="Copy Work Item link"><i data-lucide="link"></i><span>Copy link</span></button>' + archiveAction + '</div></div>' +

                '<div class="pm-work-detail-layout" data-work-detail-edit-form>' +
                    '<main class="pm-work-detail-main">' +
                        '<section class="pm-work-hero-card">' +
                            '<div class="pm-work-hero-kicker"><span class="pm-status-chip ' + workTypeChipClass(item.type) + '">' + escapeHtml(item.type || 'Task') + '</span><span class="pm-project-code">' + escapeHtml(item.code || 'WI') + '</span>' + (item.relationshipBlocked ? '<span class="pm-status-chip pm-status-failed"><i data-lucide="ban"></i> Blocked by dependency</span>' : '') + '</div>' +
                            '<div class="pm-work-hero-title-row"><input class="pm-work-title-input" type="text" value="' + escapeHtml(item.title) + '" data-work-edit-title' + definitionDisabled + '><div class="pm-work-hero-status-actions">' + statusControl + saveStatusAction + '</div></div>' +
                            '<p class="pm-work-hero-summary">' + escapeHtml(descriptionExcerpt) + '</p>' +
                            '<div class="pm-work-primary-actions">' +
                                (canUpdate && !isTerminal ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="focus-work-description"><i data-lucide="pencil"></i> Edit</button>' : '') +
                                (canComment ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="switch-work-subpage" data-work-subpage-target="activity" data-work-activity-target="comments"><i data-lucide="message-square"></i> Comment</button>' : '') +
                                (canUploadDocument ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-attachment-inline"><i data-lucide="paperclip"></i> Attach</button>' : '') +
                                (canLogTime ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-time-log-inline"><i data-lucide="timer"></i> Log Time</button>' : '') +
                                '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="share-context-message" data-context-type="work_item" data-context-id="' + escapeHtml(item.id || '') + '"><i data-lucide="share-2"></i> Share</button>' +
                            '</div>' +
                        '</section>' +

                        '<nav class="pm-work-section-nav" aria-label="Work Item sections">' + sectionNav + '</nav>' +
                        '<div class="pm-work-subpage-host">' +
                            workItemSubpagePanel('details', activeSubpage === 'details', detailsSubpage) +
                            workItemSubpagePanel('subtasks', activeSubpage === 'subtasks', subtasksSubpage) +
                            workItemSubpagePanel('checklist', activeSubpage === 'checklist', checklistSubpage) +
                            workItemSubpagePanel('criteria', activeSubpage === 'criteria', criteriaSubpage) +
                            (agileEnabled ? workItemSubpagePanel('dod', activeSubpage === 'dod', dodSubpage) : '') +
                            workItemSubpagePanel('attachments', activeSubpage === 'attachments', attachmentsSubpage) +
                            workItemSubpagePanel('activity', activeSubpage === 'activity', activitySubpage) +
                        '</div>' +
                    '</main>' +

                    '<aside class="pm-work-detail-rail">' +
                        '<section class="pm-work-rail-section pm-work-rail-section-primary"><div class="pm-work-rail-heading"><h3>Details</h3><i data-lucide="settings-2"></i></div><div class="pm-work-detail-fields">' +
                            '<div class="pm-field"><label>Assignee</label><select data-work-detail-owner data-pm-work-assignee-select' + definitionDisabled + '><option value="" data-assignee-name="' + escapeHtml(item.owner) + '">' + escapeHtml(item.owner || 'Unassigned') + '</option></select></div>' +
                            '<div class="pm-field"><label>Team</label><select data-work-detail-team' + definitionDisabled + '><option value="' + escapeHtml(item.teamId || '') + '">' + escapeHtml(item.teamName || 'No Team') + '</option></select></div>' +
                            '<div class="pm-field"><label>Parent</label><select data-work-edit-parent' + definitionDisabled + '><option value="' + escapeHtml(item.parentId || '') + '">' + escapeHtml(item.parent ? ((item.parent.code || 'WI') + ' · ' + (item.parent.title || 'Parent')) : 'None') + '</option></select></div>' +
                            (item.sprint && item.sprint.id ? '<div class="pm-work-readonly-field"><span>Sprint</span><strong>' + escapeHtml(item.sprint.sprint_name || item.sprint.sprint_code || 'Sprint') + '</strong></div>' : '') +
                            (item.release && item.release.id ? '<div class="pm-work-readonly-field"><span>Release</span><strong>' + escapeHtml(item.release.version_label || item.release.release_name || item.release.release_code || 'Release') + '</strong></div>' : '') +
                            ((item.milestone && item.milestone.id) || item.milestoneId || item.milestoneName ? '<div class="pm-work-readonly-field"><span>Milestone</span><strong>' + escapeHtml((item.milestone && (item.milestone.title || item.milestone.milestone_title)) || item.milestoneName || ('Milestone #' + item.milestoneId)) + '</strong></div>' : '') +
                            '<div class="pm-field"><label>Priority</label><select data-work-detail-priority' + definitionDisabled + '><option' + (item.priority === 'Critical' ? ' selected' : '') + '>Critical</option><option' + (item.priority === 'High' ? ' selected' : '') + '>High</option><option' + (item.priority === 'Normal' ? ' selected' : '') + '>Normal</option><option' + (item.priority === 'Low' ? ' selected' : '') + '>Low</option></select></div>' +
                            '<div class="pm-field"><label>Work Item Type</label><select data-work-edit-type data-pm-work-type-select' + definitionDisabled + '><option>' + escapeHtml(item.type) + '</option></select></div>' +
                            '<div class="pm-field"><label>Start Date</label><input type="date" value="' + escapeHtml(item.startDate || '') + '" data-work-edit-start' + definitionDisabled + '></div>' +
                            '<div class="pm-field"><label>Due Date</label><input type="date" value="' + escapeHtml(item.dueDate || '') + '" data-work-edit-due' + definitionDisabled + '></div>' +
                            '<div class="pm-field"><label>Original Estimate</label><input type="text" value="' + escapeHtml(item.estimate || '') + '" data-work-edit-estimate' + definitionDisabled + '></div>' +
                            (item.remainingEstimate || item.remainingEstimateMinutes ? '<div class="pm-work-readonly-field"><span>Remaining Estimate</span><strong>' + escapeHtml(item.remainingEstimate || (Math.round((Number(item.remainingEstimateMinutes || 0) / 60) * 100) / 100 + 'h')) + '</strong></div>' : '') +
                            (item.storyPoints !== '' ? '<div class="pm-work-readonly-field"><span>Story Points</span><strong>' + escapeHtml(item.storyPoints) + '</strong></div>' : '') +
                            (Array.isArray(item.labels) && item.labels.length ? '<div class="pm-work-readonly-field pm-work-label-field"><span>Labels</span><strong>' + item.labels.map(function (label) { return '<span class="pm-status-chip">' + escapeHtml(label) + '</span>'; }).join(' ') + '</strong></div>' : '') +
                            ((item.watcherCount || (item.watchers && item.watchers.length)) ? '<div class="pm-work-readonly-field"><span>Watchers</span><strong>' + escapeHtml(String(item.watcherCount || item.watchers.length)) + '</strong></div>' : '') +
                            '<div class="pm-work-readonly-field"><span>Reporter</span><strong>' + escapeHtml(item.reporter || 'ERP user') + '</strong></div>' +
                            '<div class="pm-work-readonly-field"><span>Logged Time</span><strong>' + escapeHtml(item.logged || '0h') + '</strong></div>' +
                        '</div></section>' +
                        '<section class="pm-work-rail-section"><div class="pm-work-rail-heading"><h3>Type-specific fields</h3></div><div class="pm-dynamic-fields pm-work-rail-dynamic">' + workTypeFieldInputs(item.type, item) + '</div></section>' +
                        '<section class="pm-work-rail-section pm-work-custom-field-section"><div class="pm-work-rail-heading"><h3>Custom fields</h3></div>' + customFieldsSectionHtml(item.customFields || {}, !canUpdate || isTerminal, { title: 'Project fields' }) + '</section>' +
                        '<section class="pm-work-rail-section"><div class="pm-work-rail-heading"><h3>Record</h3></div><div class="pm-work-detail-fields"><div class="pm-work-readonly-field"><span>Created</span><strong>' + escapeHtml(workDetailDateLabel(item.createdAt, 'Not available')) + '</strong></div><div class="pm-work-readonly-field"><span>Updated</span><strong>' + escapeHtml(workDetailDateLabel(item.updatedAt, 'Not available')) + '</strong></div><div class="pm-work-readonly-field"><span>Project</span><strong>' + escapeHtml(item.project || 'Project') + '</strong></div></div></section>' +
                        (canUpdate && !isTerminal ? '<div class="pm-work-rail-save"><button class="pm-btn pm-btn-primary" type="button" data-pm-action="save-work-item-details"><i data-lucide="save"></i> Save Work Item Details</button></div>' : '<div class="pm-ui-note pm-work-rail-readonly"><span>' + (isTerminal ? 'Terminal work is locked. Reopen it to edit details.' : 'This Work Item is read-only for your current project role.') + '</span></div>') +
                    '</aside>' +
                '</div>' +
            '</div>';
    }


    function workItemFullPageUrl(workItemId) {
        var id = Number(workItemId || 0);
        if (id <= 0) return '';
        var base = (context.baseUrl || '').replace(/\/$/, '');
        var auth = context.authQuery || '';
        var url = base + '/work-item/' + encodeURIComponent(id);
        if (auth) url += (url.indexOf('?') === -1 ? '?' : '&') + auth;
        return url;
    }

    function workItemIdFromSource(source) {
        if (typeof source === 'number' || typeof source === 'string') {
            var directId = Number(source || 0);
            return directId > 0 ? directId : 0;
        }
        if (!source) return 0;
        var detail = source.closest ? source.closest('[data-work-detail-id]') : null;
        var raw = source.getAttribute ? (source.getAttribute('data-work-id') || source.getAttribute('data-work-item-id') || '') : '';
        if (!raw && detail) raw = detail.getAttribute('data-work-detail-id') || '';
        var id = Number(raw || 0);
        return id > 0 ? id : 0;
    }

    function renderWorkItemDedicatedPage(root, item) {
        if (!root) return;
        var loading = qs('[data-pm-work-item-page-loading]', root);
        var error = qs('[data-pm-work-item-page-error]', root);
        var content = qs('[data-pm-work-item-page-content]', root);
        if (loading) loading.hidden = true;
        if (error) error.hidden = true;
        if (!content) return;
        content.innerHTML = workItemDetailBody(item);
        content.hidden = false;
        root.setAttribute('data-work-item-id', String(item.id || ''));
        hydrateWorkDetailAssignees(root, item);
        hydrateWorkDetailTeams(root, item);
        hydrateWorkDetailHierarchy(root, item);
        initLucide();
        document.title = (item.code ? item.code + ' · ' : '') + (item.title || 'Work Item') + ' · PMS';
    }

    function loadWorkItemDedicatedPage(workItemId, showErrors) {
        var root = qs('[data-pm-work-item-page]');
        if (!root) return Promise.resolve(null);
        var id = Number(workItemId || root.getAttribute('data-work-item-id') || 0);
        var loading = qs('[data-pm-work-item-page-loading]', root);
        var error = qs('[data-pm-work-item-page-error]', root);
        var content = qs('[data-pm-work-item-page-content]', root);
        if (loading) loading.hidden = false;
        if (error) error.hidden = true;
        if (content) content.hidden = true;
        if (id <= 0) {
            if (loading) loading.hidden = true;
            if (error) {
                error.hidden = false;
                var badMsg = qs('[data-pm-work-item-page-error-message]', error);
                if (badMsg) badMsg.textContent = 'The Work Item id is missing or invalid.';
            }
            return Promise.resolve(null);
        }
        return apiGet('work-items/' + encodeURIComponent(id)).then(function (data) {
            var item = normalizeWorkItemDetailPayload(data);
            renderWorkItemDedicatedPage(root, item);
            return item;
        }).catch(function (err) {
            if (loading) loading.hidden = true;
            if (content) content.hidden = true;
            if (error) {
                error.hidden = false;
                var msg = qs('[data-pm-work-item-page-error-message]', error);
                if (msg) msg.textContent = err.message || 'Unable to load this Work Item.';
            }
            if (showErrors !== false) showToast('Work Item not loaded', err.message || 'Unable to load Work Item details.', 'danger');
            return null;
        });
    }

    function projectFullPageUrl(projectId) {
        var base = (context.baseUrl || '').replace(/\/$/, '');
        var auth = context.authQuery || '';
        var url = base + '/projects/view/' + encodeURIComponent(projectId || '');
        if (auth) {
            url += (url.indexOf('?') === -1 ? '?' : '&') + auth;
        }
        return url;
    }

    function openProjectPage(source) {
        var detailRoot = source ? source.closest('[data-project-detail-id]') : null;
        var projectRoot = source ? source.closest('[data-project-id]') : null;
        var projectId = '';
        if (detailRoot) {
            projectId = detailRoot.getAttribute('data-project-detail-id') || '';
        }
        if (!projectId && projectRoot) {
            projectId = projectRoot.getAttribute('data-project-id') || '';
        }
        if (!projectId && source) {
            projectId = source.getAttribute('data-project-id') || '';
        }
        if (!projectId) {
            showToast('Project not saved', 'Open Project is available for backend projects only.', 'warning');
            return;
        }
        window.location.href = projectFullPageUrl(projectId);
    }

    function openProjectMessageChannel(source) {
        if (!canOpenPage('messages')) {
            showToast('Messages unavailable', 'Your PMS access does not allow Messages.', 'warning');
            return;
        }
        var root = source ? source.closest('[data-pm-project-full-page]') : null;
        var projectId = source ? (source.getAttribute('data-project-id') || '') : '';
        if (!projectId && root) projectId = root.getAttribute('data-project-detail-id') || '';
        if (!projectId) {
            showToast('Project channel unavailable', 'This Project must be saved before its channel can be opened.', 'warning');
            return;
        }
        var url = new URL(window.location.href);
        ['pm_team_id','pm_project_id','pm_message_scope','pm_message_thread_id','pm_message_id'].forEach(function (key) {
            url.searchParams.delete(key);
        });
        url.searchParams.set('pm_project_id', String(projectId));
        url.hash = 'messages';
        window.location.href = url.toString();
    }

    function currentFullProjectPanel(root) {
        root = root || qs('[data-pm-project-full-page]');
        var active = root ? qs('[data-pm-local-tab="project-full"].pm-is-active', root) : null;
        return active ? active.getAttribute('data-pm-target') : '';
    }

    function loadFullProjectPage(projectId, activePanel) {
        var root = qs('[data-pm-project-full-page][data-project-detail-id="' + cssEscape(projectId) + '"]') || qs('[data-pm-project-full-page]');
        if (!root || !projectId) {
            return;
        }
        var loading = qs('[data-pm-project-full-loading]', root);
        var error = qs('[data-pm-project-full-error]', root);
        var content = qs('[data-pm-project-full-content]', root);
        if (loading) { loading.hidden = false; }
        if (error) { error.hidden = true; }
        if (content) { content.hidden = true; }
        apiGet('projects/' + encodeURIComponent(projectId))
            .then(function (data) {
                var project = projectFromApi(data.project || {});
                project.configuration = data.configuration || project.configuration || null;
                project._plan = data.plan || {};
                project._members = data.members || [];
                project._teams = data.teams || [];
                project._workItems = (data.work_items || []).map(workItemFromApi);
                project._milestones = data.milestones || [];
                project._meetings = data.meetings || [];
                project._documents = data.documents || [];
                project._comments = data.comments || [];
                project._activity = data.activity || [];
                project._timesheetSummary = data.timesheet_summary || {};
                project._customFields = data.custom_fields || { fields: [], values: {}, lookup: {} };
                project._permissions = data.permissions || [];
                project._projectStatuses = data.project_statuses || [];
                project._sectionAccess = data.section_access || project._sectionAccess || {};
                project._sectionWarnings = data.section_warnings || {};
                renderFullProjectDetail(project, activePanel || 'overview');
                var warningKeys = Object.keys(project._sectionWarnings || {});
                if (warningKeys.length) {
                    var warningLabels = warningKeys.map(function (key) {
                        return String(key || '').replace(/_/g, ' ');
                    });
                    showToast(
                        'Project opened with warnings',
                        'Unavailable section' + (warningLabels.length === 1 ? ': ' : 's: ') + warningLabels.join(', ') + '. Check the PMS application log before treating those sections as verified.',
                        'warning'
                    );
                }
            })
            .catch(function (err) {
                if (loading) { loading.hidden = true; }
                if (content) { content.hidden = true; }
                if (error) {
                    error.hidden = false;
                    var msg = qs('[data-pm-project-full-error-message]', error);
                    if (msg) { msg.textContent = err.message || 'Unable to load project details.'; }
                }
                showToast('Project not loaded', err.message || 'Unable to load project workspace.', 'danger');
            });
    }

    function renderFullProjectDetail(project, activePanel) {
        var root = qs('[data-pm-project-full-page][data-project-detail-id="' + cssEscape(project.id || '') + '"]') || qs('[data-pm-project-full-page]');
        if (!root) {
            return;
        }
        var loading = qs('[data-pm-project-full-loading]', root);
        var error = qs('[data-pm-project-full-error]', root);
        var content = qs('[data-pm-project-full-content]', root);
        if (loading) { loading.hidden = true; }
        if (error) { error.hidden = true; }
        if (!content) { return; }
        root.setAttribute('data-project-detail-id', project.id || '');
        root.setAttribute('data-project-current-status', project.status || '');
        root._pmsProjectData = project;
        content.innerHTML = projectFullPageBody(project);
        content.hidden = false;
        var crumb = qs('[data-pm-project-full-breadcrumb]', root);
        if (crumb) { crumb.textContent = project.code + ' · ' + project.title; }
        var target = activePanel || 'overview';
        var tab = qs('[data-pm-local-tab="project-full"][data-pm-target="' + cssEscape(target) + '"]', root);
        if (!tab) {
            tab = qs('[data-pm-local-tab="project-full"][data-pm-target="overview"]', root);
        }
        if (tab) {
            switchLocalTab(tab);
        }
        hydrateProjectMemberSelects(root);
        hydrateProjectMilestoneWorkspace(root);
        hydrateProjectCustomFieldDefinitions(root, project);
        initLucide();
        applySearch();
        document.dispatchEvent(new CustomEvent('pm:project-workspace-rendered', { detail: { projectId: project.id || '', project: project } }));
    }

    function updateProjectOverviewAgileSummary(detail) {
        detail = detail || {};
        var projectId = String(detail.projectId || detail.project_id || '');
        var root = projectId ? qs('[data-pm-project-full-page][data-project-detail-id="' + cssEscape(projectId) + '"]') : qs('[data-pm-project-full-page]');
        if (!root) return;
        var agileData = detail.data && typeof detail.data === 'object' ? detail.data : detail;
        var host = qs('[data-pm-project-agile-overview]', root);
        if (!host) return;
        if (detail.error) {
            qsa('strong', host).forEach(function (node) { node.textContent = 'Unavailable'; });
            return;
        }
        var active = agileData.active_sprint && typeof agileData.active_sprint === 'object' ? agileData.active_sprint : {};
        var backlog = agileData.backlog_summary && typeof agileData.backlog_summary === 'object' ? agileData.backlog_summary : {};
        var releases = Array.isArray(agileData.releases) ? agileData.releases : [];
        var release = releases.find(function (item) { return ['in_progress', 'ready'].indexOf(String(item.status || '').toLowerCase()) !== -1; }) || releases.find(function (item) { return String(item.status || '').toLowerCase() === 'planned'; }) || releases[0] || null;
        var sprintNode = qs('[data-pm-project-agile-sprint]', host);
        var progressNode = qs('[data-pm-project-agile-progress]', host);
        var backlogNode = qs('[data-pm-project-agile-backlog]', host);
        var releaseNode = qs('[data-pm-project-agile-release]', host);
        if (sprintNode) sprintNode.textContent = active.sprint_name || active.sprint_code || 'No active sprint';
        if (progressNode) {
            var plannedPoints = Number(active.planned_points || 0);
            var completedPoints = Number(active.completed_points || 0);
            var itemCount = Number(active.item_count || 0);
            var completedItems = Number(active.completed_item_count || 0);
            progressNode.textContent = plannedPoints > 0 ? (completedPoints + ' / ' + plannedPoints + ' pts') : (itemCount > 0 ? (completedItems + ' / ' + itemCount + ' items') : '—');
        }
        if (backlogNode) backlogNode.textContent = String(Number(backlog.items || 0)) + ' items · ' + String(Number(backlog.ready || 0)) + ' ready';
        if (releaseNode) releaseNode.textContent = release ? ((release.version_label ? release.version_label + ' · ' : '') + (release.release_name || release.release_code || 'Release')) : 'No active release';
    }

    document.addEventListener('pm:project-agile-summary', function (event) {
        updateProjectOverviewAgileSummary((event && event.detail) || {});
    });

    function hydrateProjectMilestoneWorkspace(root) {
        root = root || qs('[data-pm-project-full-page]') || document;
        var milestoneRoot = qs('.pm-project-milestone-workspace', root);
        if (!milestoneRoot) {
            return;
        }
        var selected = qs('[data-pm-milestone-row].pm-is-selected', milestoneRoot) || qs('[data-pm-milestone-row]', milestoneRoot);
        var items = milestonePageState.projectItems || [];
        if (!selected || !items.length) {
            setMilestoneDetailEmpty(milestoneRoot, 'No milestones yet', 'Create a project milestone to review details, status, due date, risk, and progress.');
            initLucide();
            return;
        }
        var id = selected.getAttribute('data-milestone-id') || '';
        var item = items.find(function (row) { return String(row.id || '') === String(id); }) || items[0];
        if (item) {
            renderMilestoneDetail(item, milestoneRoot);
        }
    }

    function projectFullPageBody(project) {
        var meta = projectRuntimeMeta(project);
        var plan = projectPlanData(project, meta);
        var members = Array.isArray(project._members) ? project._members : [];
        var workItems = Array.isArray(project._workItems) ? project._workItems : [];
        var milestones = Array.isArray(project._milestones) ? project._milestones : [];
        var meetings = Array.isArray(project._meetings) ? project._meetings : [];
        var documents = Array.isArray(project._documents) ? project._documents : [];
        var comments = Array.isArray(project._comments) ? project._comments : [];
        var activity = Array.isArray(project._activity) ? project._activity : [];
        var agileEnabled = projectFeatureEnabled(meta, 'agile_scrum', false);
        var milestonesEnabled = projectFeatureEnabled(meta, 'milestones', true);
        var meetingsEnabled = projectFeatureEnabled(meta, 'meetings', true);
        var documentsEnabled = projectFeatureEnabled(meta, 'documents', true);
        var discussionsEnabled = projectFeatureEnabled(meta, 'project_discussions', true);
        var membersAllowed = projectSectionAllowed(project, 'members');
        var workAllowed = projectSectionAllowed(project, 'work_items');
        var milestonesAllowed = projectSectionAllowed(project, 'milestones');
        var meetingsAllowed = projectSectionAllowed(project, 'meetings');
        var documentsAllowed = projectSectionAllowed(project, 'documents');
        var discussionsAllowed = projectSectionAllowed(project, 'discussions');
        var timesheetsAllowed = projectSectionAllowed(project, 'timesheets');
        var agileAllowed = projectHasPermission(project, 'agile.view');
        var milestonesVisible = milestonesEnabled && milestonesAllowed;
        var meetingsVisible = meetingsEnabled && meetingsAllowed;
        var documentsVisible = documentsEnabled && documentsAllowed;
        var discussionsVisible = discussionsEnabled && discussionsAllowed;
        var canCreateWork = workAllowed && projectHasPermission(project, 'work_items.create');
        var canOpenMessages = canOpenPage('messages');
        var canEditProject = projectHasPermission(project, 'project.edit');
        var canProjectSettings = projectHasPermission(project, 'project.settings') || canEditProject || projectHasPermission(project, 'project.owner.transfer');
        var canArchive = projectHasPermission(project, 'project.archive') && ['completed', 'cancelled'].indexOf(String(project.status || '').toLowerCase()) !== -1;
        var startLabel = project.start && project.start !== 'Not set' ? project.start : 'Not set';
        var dueLabel = project.due && project.due !== 'Not set' ? project.due : 'Not set';
        return '' +
            '<div class="pm-project-workspace-header">' +
                '<div class="pm-project-workspace-heading">' +
                    '<div class="pm-project-workspace-title-line"><span class="pm-project-code">' + escapeHtml(project.code) + '</span><span class="pm-status-chip ' + statusChipClass(project.status) + '">' + escapeHtml(project.status) + '</span><span class="pm-status-chip ' + statusChipClass(project.health) + '">' + escapeHtml(project.health) + '</span><span class="pm-status-chip ' + statusChipClass(project.priority) + '">' + escapeHtml(project.priority) + '</span></div>' +
                    '<h1 class="pm-ui-title">' + escapeHtml(project.title) + '</h1>' +
                    '<p class="pm-ui-subtitle">' + escapeHtml(project.summary || 'Project workspace for planning, execution, collaboration, and delivery governance.') + '</p>' +
                    '<div class="pm-project-workspace-meta"><span><i data-lucide="user-round"></i><strong>' + escapeHtml(project.owner || 'Owner not set') + '</strong></span><span><i data-lucide="calendar-range"></i>' + escapeHtml(startLabel) + ' → ' + escapeHtml(dueLabel) + '</span>' + (membersAllowed ? '<span><i data-lucide="users"></i>' + escapeHtml(String(members.length || project.members || 0)) + ' members</span>' : '') + (workAllowed ? '<span><i data-lucide="list-checks"></i>' + escapeHtml(String(project.open || workItems.length || 0)) + ' open work</span>' : '') + '</div>' +
                '</div>' +
                '<div class="pm-project-workspace-actions">' +
                    (canEditProject ? '<button class="pm-btn" type="button" data-pm-action="project-workspace-edit"><i data-lucide="pencil"></i> Edit Project</button>' : '') +
                    (canOpenMessages ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-project-channel" data-project-id="' + escapeHtml(project.id || '') + '"><i data-lucide="message-square"></i> Project Channel</button>' : '') +
                    (canCreateWork ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> New Work Item</button>' : '') +
                    '<div class="pm-dropdown pm-project-workspace-more"><button class="pm-btn pm-btn-icon-text" type="button" data-pm-dropdown-toggle="project-workspace-more" aria-label="More project actions"><i data-lucide="ellipsis"></i> More</button><div class="pm-dropdown-menu pm-project-workspace-menu">' +
                        '<button type="button" data-pm-action="project-full-refresh"><i data-lucide="refresh-cw"></i><span>Refresh Workspace</span></button>' +
                        '<button type="button" data-pm-action="open-project-timeline"><i data-lucide="gantt-chart-square"></i><span>Open Full Timeline</span></button>' +
                        (canProjectSettings ? '<button type="button" data-pm-action="project-workspace-edit"><i data-lucide="settings-2"></i><span>Project Settings</span></button>' : '') +
                        (canArchive ? '<button type="button" class="pm-dropdown-danger" data-pm-action="project-archive"><i data-lucide="archive"></i><span>Archive Project</span></button>' : '') +
                    '</div></div>' +
                '</div>' +
            '</div>' +
            '<div class="pm-project-workspace-progress">' +
                '<div><span>Progress</span><strong>' + escapeHtml(project.progress) + '%</strong></div><div class="pm-ui-progress" style="--pm-pct:' + escapeHtml(project.progress) + '%"><span></span></div>' +
                '<div class="pm-project-workspace-pressure">' + (workAllowed ? '<span>Blocked <strong>' + escapeHtml(String(project.blocked || 0)) + '</strong></span>' : '') + (milestonesVisible ? '<span>Milestones <strong>' + escapeHtml(String(milestones.length || project.milestones || 0)) + '</strong></span>' : '') + (meetingsVisible ? '<span>Meetings <strong>' + escapeHtml(String(meetings.length || project.meetings || 0)) + '</strong></span>' : '') + '</div>' +
            '</div>' +
            '<div class="pm-project-full-tabs pm-detail-tabs" data-pm-local-tabs="project-full">' +
                fullProjectTab('overview', 'Overview', true, 'layout-dashboard') +
                (workAllowed ? fullProjectTab('work', 'Work', false, 'list-checks') : '') +
                fullProjectTab('plan', 'Plan & Timeline', false, 'gantt-chart-square') +
                (milestonesVisible ? fullProjectTab('milestones', 'Milestones', false, 'flag') : '') +
                (membersAllowed ? fullProjectTab('members', 'Members', false, 'users') : '') +
                (agileEnabled && agileAllowed ? fullProjectTab('agile', 'Agile', false, 'repeat-2') : '') +
                (meetingsVisible ? fullProjectTab('meetings', 'Meetings', false, 'calendar-days') : '') +
                (documentsVisible ? fullProjectTab('documents', 'Documents', false, 'files') : '') +
                fullProjectTab('activity', 'Activity', false, 'activity') +
                (canProjectSettings ? fullProjectTab('settings', 'Settings', false, 'settings-2') : '') +
            '</div>' +
            '<div class="pm-local-panel pm-is-active" data-pm-local-panel="project-full" data-pm-panel="overview">' + fullProjectOverview(project, meta, plan, workAllowed ? workItems : [], milestonesVisible ? milestones : [], meetingsVisible ? meetings : [], activity) + '</div>' +
            (workAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="work">' + fullProjectWork(project, workItems) + '</div>' : '') +
            '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="plan">' + fullProjectPlanWorkspace(project, meta, plan, membersAllowed ? members : [], discussionsAllowed ? activity : [], workAllowed ? workItems : [], milestonesVisible ? milestones : []) + '</div>' +
            (milestonesVisible ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="milestones">' + fullProjectMilestones(project, milestones, meta) + '</div>' : '') +
            (membersAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="members">' + projectMembersPanelHtml(project) + '</div>' : '') +
            (agileEnabled && agileAllowed ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="agile"><div class="pm-agile-workspace" data-pm-agile-root data-project-id="' + escapeHtml(project.id || '') + '"><div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Loading Agile workspace</strong><span>Preparing epics, backlog and sprint planning.</span></div></div></div>' : '') +
            (meetingsVisible ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="meetings">' + fullProjectMeetings(project, meetings) + '</div>' : '') +
            (documentsVisible ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="documents">' + fullProjectDocuments(project, documents) + '</div>' : '') +
            '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="activity">' + fullProjectActivity(project, activity, discussionsVisible ? comments : [], discussionsVisible) + '</div>' +
            (canProjectSettings ? '<div class="pm-local-panel" data-pm-local-panel="project-full" data-pm-panel="settings">' + fullProjectSettings(project, meta) + '</div>' : '');
    }

    function fullProjectTab(target, label, active, icon) {
        return '<button class="pm-ui-tab' + (active ? ' pm-is-active' : '') + '" type="button" data-pm-local-tab="project-full" data-pm-target="' + escapeHtml(target) + '">' + (icon ? '<i data-lucide="' + escapeHtml(icon) + '"></i>' : '') + '<span>' + escapeHtml(label) + '</span></button>';
    }

    function projectPlanData(project, meta) {
        var plan = project && project._plan && typeof project._plan === 'object' ? project._plan : {};
        var templateName = project && project.template ? project.template : 'project';
        var defaultGoal = 'Deliver the approved project scope using this project’s configured workflow.';
        var defaultCriteria = 'Work completed, milestones closed, documents attached, and key stakeholders updated.';
        var defaultCadence = 'Weekly review for blocked work, milestone delay, and team capacity.';
        var defaultDeliverables = Array.isArray(meta && meta.milestones) && meta.milestones.length ? meta.milestones.slice(0, 5) : ['Approved plan', 'Tracked work items', 'Closed milestones', 'Attached documents'];
        var defaultRisks = ['Scope changes without owner approval', 'Blocked work items exceeding review cadence'];
        var defaultDependencies = Array.isArray(meta && meta.features) && meta.features.length ? meta.features.slice(0, 4) : ['Project members', 'Work item queue', 'Milestone schedule'];
        return {
            scope_summary: plan.scope_summary || (project.summary || 'Define the approved scope, constraints, and delivery boundaries for this project.'),
            primary_goal: plan.primary_goal || defaultGoal,
            success_criteria: plan.success_criteria || defaultCriteria,
            review_cadence: plan.review_cadence || defaultCadence,
            deliverables: normalizePlanList(plan.deliverables, defaultDeliverables),
            risks: normalizePlanList(plan.risks, defaultRisks),
            dependencies: normalizePlanList(plan.dependencies, defaultDependencies),
            assumptions: normalizePlanList(plan.assumptions, ['Required stakeholders are available for reviews', 'Project team has required PMS access']),
            constraints: normalizePlanList(plan.constraints, ['Timeline and team allocation must be reviewed before major scope changes']),
            updated_at: plan.updated_at || ''
        };
    }

    function normalizePlanList(value, fallback) {
        if (Array.isArray(value) && value.length) {
            return value.filter(function (item) { return String(item || '').trim() !== ''; });
        }
        if (typeof value === 'string' && value.trim() !== '') {
            return value.split(/\r?\n/).filter(function (item) { return String(item || '').trim() !== ''; });
        }
        return Array.isArray(fallback) ? fallback : [];
    }

    function planTextAreaValue(items) {
        return normalizePlanList(items, []).join('\n');
    }

    function projectWorkIsBlocked(item) {
        item = item || {};
        return !!(item.relationshipBlocked || Number(item.is_relationship_blocked || 0) === 1 || Number(item.activeBlockerCount || item.active_blocker_count || 0) > 0) || /blocked|rework|exception/i.test(String(item.status || ''));
    }

    function projectDateOnly(value) {
        if (!value) return null;
        var raw = String(value).trim();
        if (!raw) return null;
        var date = new Date((raw.length <= 10 ? raw + 'T00:00:00' : raw.replace(' ', 'T')));
        if (Number.isNaN(date.getTime())) return null;
        date.setHours(0, 0, 0, 0);
        return date;
    }

    function projectWorkDeliveryMetrics(workItems, meta) {
        workItems = Array.isArray(workItems) ? workItems : [];
        var finalColumn = meta && Array.isArray(meta.board) && meta.board.length ? meta.board[meta.board.length - 1] : 'Done';
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var horizon = new Date(today.getTime() + (7 * 86400000));
        var metrics = { total: workItems.length, open: 0, completed: 0, blocked: 0, overdue: 0, dueSoon: 0, unscheduled: 0, critical: 0 };
        workItems.forEach(function (item) {
            var terminal = !!item.isTerminal || fullBoardIsTerminal(item.status, finalColumn);
            var cancelled = !!item.isCancelled || String(item.status || '').trim().toLowerCase() === 'cancelled';
            if (terminal) {
                if (!cancelled) metrics.completed += 1;
                return;
            }
            metrics.open += 1;
            if (projectWorkIsBlocked(item)) metrics.blocked += 1;
            if (String(item.priority || '').toLowerCase() === 'critical') metrics.critical += 1;
            var due = projectDateOnly(item.dueDate || item.due_date || '');
            if (!due) {
                metrics.unscheduled += 1;
            } else if (due < today) {
                metrics.overdue += 1;
            } else if (due <= horizon) {
                metrics.dueSoon += 1;
            }
        });
        return metrics;
    }

    function projectHoursLabel(minutes) {
        minutes = Math.max(0, Number(minutes || 0));
        var hours = minutes / 60;
        if (hours === 0) return '0h';
        return (Math.round(hours * 10) / 10).toLocaleString('en-IN') + 'h';
    }

    function projectUpcomingMeeting(meetings) {
        meetings = Array.isArray(meetings) ? meetings.slice() : [];
        var now = new Date();
        var eligible = meetings.filter(function (meeting) {
            var status = String(meeting.status || '').toLowerCase();
            if (/completed|cancelled/.test(status)) return false;
            var raw = meeting.scheduled_at || meeting.meeting_date || meeting.date || '';
            if (!raw) return false;
            var date = new Date(String(raw).replace(' ', 'T'));
            return !Number.isNaN(date.getTime()) && date >= now;
        });
        eligible.sort(function (a, b) {
            return new Date(String(a.scheduled_at || a.meeting_date || a.date || '').replace(' ', 'T')).getTime() - new Date(String(b.scheduled_at || b.meeting_date || b.date || '').replace(' ', 'T')).getTime();
        });
        return eligible[0] || null;
    }

    function projectUpcomingMilestone(milestones) {
        milestones = Array.isArray(milestones) ? milestones.slice() : [];
        var eligible = milestones.filter(function (milestone) {
            return !/completed|cancelled/i.test(String(milestone.status || ''));
        });
        eligible.sort(function (a, b) {
            var ad = projectDateOnly(a.dueDate || a.due_date || '');
            var bd = projectDateOnly(b.dueDate || b.due_date || '');
            if (!ad && !bd) return 0;
            if (!ad) return 1;
            if (!bd) return -1;
            return ad.getTime() - bd.getTime();
        });
        return eligible[0] || null;
    }

    function projectAttentionRows(project, workItems, meta) {
        workItems = Array.isArray(workItems) ? workItems : [];
        var finalColumn = meta && Array.isArray(meta.board) && meta.board.length ? meta.board[meta.board.length - 1] : 'Done';
        var today = new Date(); today.setHours(0, 0, 0, 0);
        var priorityRank = { critical: 0, high: 1, normal: 2, medium: 2, low: 3 };
        var items = workItems.filter(function (item) {
            if (item.isTerminal || fullBoardIsTerminal(item.status, finalColumn)) return false;
            var due = projectDateOnly(item.dueDate || item.due_date || '');
            return projectWorkIsBlocked(item) || (due && due < today) || /critical|high/i.test(String(item.priority || ''));
        }).sort(function (a, b) {
            var ab = projectWorkIsBlocked(a) ? 0 : 1;
            var bb = projectWorkIsBlocked(b) ? 0 : 1;
            if (ab !== bb) return ab - bb;
            var ad = projectDateOnly(a.dueDate || a.due_date || '');
            var bd = projectDateOnly(b.dueDate || b.due_date || '');
            if (ad && bd && ad.getTime() !== bd.getTime()) return ad.getTime() - bd.getTime();
            if (ad && !bd) return -1;
            if (!ad && bd) return 1;
            var aPriorityKey = String(a.priority || '').toLowerCase();
            var bPriorityKey = String(b.priority || '').toLowerCase();
            var aPriorityRank = Object.prototype.hasOwnProperty.call(priorityRank, aPriorityKey) ? priorityRank[aPriorityKey] : 9;
            var bPriorityRank = Object.prototype.hasOwnProperty.call(priorityRank, bPriorityKey) ? priorityRank[bPriorityKey] : 9;
            return aPriorityRank - bPriorityRank;
        }).slice(0, 6);
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="badge-check"></i><strong>No immediate delivery pressure.</strong><span>No blocked, overdue, critical, or high-priority open work needs attention.</span></div>';
        }
        return items.map(function (item) {
            var due = projectDateOnly(item.dueDate || item.due_date || '');
            var overdue = due && due < today;
            var signal = projectWorkIsBlocked(item) ? 'Blocked' : (overdue ? 'Overdue' : (item.priority || 'Open'));
            return '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" data-work-title="' + escapeHtml(item.title || '') + '" data-work-code="' + escapeHtml(item.code || '') + '" data-work-project="' + escapeHtml(project.title || '') + '" data-work-project-id="' + escapeHtml(project.id || '') + '" data-work-type="' + escapeHtml(item.type || 'Task') + '" data-work-status="' + escapeHtml(item.status || '') + '" data-work-priority="' + escapeHtml(item.priority || '') + '" data-work-owner="' + escapeHtml(item.owner || '') + '"><span class="pm-ui-dot ' + (projectWorkIsBlocked(item) || overdue ? 'red' : 'orange') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml((item.code ? item.code + ' · ' : '') + (item.title || 'Work item')) + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.owner || 'Unassigned') + (item.dueDate ? ' · Due ' + formatDateLabel(item.dueDate, item.dueDate) : ' · No due date')) + '</div></div><span class="pm-status-chip ' + statusChipClass(signal) + '">' + escapeHtml(signal) + '</span></button>';
        }).join('');
    }

    function projectOverviewNavigation(project) {
        var links = [];
        if (projectSectionAllowed(project, 'work_items')) {
            links.push(['work', 'list-checks', 'Work', 'Review project execution']);
        }
        links.push(['plan', 'gantt-chart-square', 'Plan', 'Review dates and dependencies']);
        if (projectSectionAllowed(project, 'members')) {
            links.push(['members', 'users', 'Members', 'Review project access']);
        }
        return '<div class="pm-project-overview-nav">' + links.map(function (link) {
            return '<button type="button" data-pm-action="project-workspace-open-panel" data-project-panel="' + escapeHtml(link[0]) + '"><i data-lucide="' + escapeHtml(link[1]) + '"></i><span><strong>' + escapeHtml(link[2]) + '</strong><small>' + escapeHtml(link[3]) + '</small></span><i data-lucide="chevron-right"></i></button>';
        }).join('') + '</div>';
    }

    function fullProjectOverview(project, meta, plan, workItems, milestones, meetings, activity) {
        var workAllowed = projectSectionAllowed(project, 'work_items');
        var membersAllowed = projectSectionAllowed(project, 'members');
        var milestonesEnabled = projectFeatureEnabled(meta, 'milestones', true) && projectSectionAllowed(project, 'milestones');
        var meetingsEnabled = projectFeatureEnabled(meta, 'meetings', true) && projectSectionAllowed(project, 'meetings');
        var timesheetsAllowed = projectSectionAllowed(project, 'timesheets');
        var agileEnabled = projectFeatureEnabled(meta, 'agile_scrum', false) && projectHasPermission(project, 'agile.view');
        var metrics = projectWorkDeliveryMetrics(workItems, meta);
        // Project rows carry full aggregate counts even when the detail payload intentionally caps work-item rows.
        metrics.open = Math.max(metrics.open, Number(project.open || 0));
        metrics.blocked = Math.max(metrics.blocked, Number(project.blocked || 0));
        var timesheet = project._timesheetSummary && typeof project._timesheetSummary === 'object' ? project._timesheetSummary : {};
        var nextMeeting = meetingsEnabled ? projectUpcomingMeeting(meetings) : null;
        var nextMilestone = milestonesEnabled ? projectUpcomingMilestone(milestones) : null;
        var openMeetingActions = meetingsEnabled ? (Array.isArray(meetings) ? meetings.reduce(function (sum, meeting) { return sum + Number(meeting.open_action_count || 0); }, 0) : 0) : 0;
        var readiness = [
            { icon: 'settings-2', label: 'Project configuration', ready: !!(project.configuration || meta) },
            { icon: 'calendar-range', label: 'Project dates', ready: !!(project.startDate || project.start) && !!(project.dueDate || project.due) }
        ];
        if (membersAllowed) readiness.splice(1, 0, { icon: 'users', label: 'Project members', ready: (Array.isArray(project._members) ? project._members.length : Number(project.members || 0)) > 0 });
        if (workAllowed) readiness.splice(membersAllowed ? 2 : 1, 0, { icon: 'list-checks', label: 'Execution work', ready: metrics.total > 0 });
        if (milestonesEnabled) readiness.push({ icon: 'flag', label: 'Milestones', ready: milestones.length > 0 });
        var readinessHtml = readiness.map(function (row) {
            return '<div class="pm-readiness-item ' + (row.ready ? 'pm-is-ready' : '') + '"><i data-lucide="' + escapeHtml(row.icon) + '"></i><span>' + escapeHtml(row.label) + '</span></div>';
        }).join('');
        var checkpointRows = '';
        if (nextMilestone) {
            checkpointRows += '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="project-workspace-open-panel" data-project-panel="milestones"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(nextMilestone.title || nextMilestone.name || 'Milestone') + '</div><div class="pm-ui-row-sub">Milestone · ' + escapeHtml(nextMilestone.due_date ? ('Due ' + formatDateLabel(nextMilestone.due_date, nextMilestone.due_date)) : 'Date not set') + '</div></div><span class="pm-status-chip ' + statusChipClass(nextMilestone.status) + '">' + escapeHtml(nextMilestone.status || 'Planned') + '</span></button>';
        }
        if (nextMeeting) {
            checkpointRows += '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + escapeHtml(nextMeeting.id || '') + '"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(nextMeeting.title || 'Project meeting') + '</div><div class="pm-ui-row-sub">Meeting · ' + escapeHtml(projectMeetingDateText(nextMeeting)) + '</div></div><span class="pm-status-chip ' + statusChipClass(nextMeeting.status) + '">' + escapeHtml(projectMeetingStatusLabel(nextMeeting.status)) + '</span></button>';
        }
        if (!checkpointRows) checkpointRows = '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="calendar-check"></i><strong>No upcoming checkpoint.</strong><span>Add a milestone or schedule a meeting when the project needs a formal next checkpoint.</span></div>';
        var agilePanel = agileEnabled ? '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Agile pulse</h3><p class="pm-ui-panel-note">Current sprint, backlog and release status from this project.</p></div><button class="pm-link-btn" type="button" data-pm-action="project-workspace-open-panel" data-project-panel="agile">Open Agile</button></div><div class="pm-ui-panel-body"><div class="pm-project-agile-pulse" data-pm-project-agile-overview><div><span>Active sprint</span><strong data-pm-project-agile-sprint>Loading…</strong></div><div><span>Sprint progress</span><strong data-pm-project-agile-progress>—</strong></div><div><span>Backlog</span><strong data-pm-project-agile-backlog>—</strong></div><div><span>Release</span><strong data-pm-project-agile-release>—</strong></div></div></div></div>' : '';
        var kpiHtml = '';
        if (workAllowed) {
            kpiHtml += '<div><span>Open work</span><strong>' + escapeHtml(String(metrics.open)) + '</strong><small>' + escapeHtml(String(metrics.completed)) + ' completed</small></div><div class="' + (metrics.overdue ? 'pm-is-attention' : '') + '"><span>Overdue</span><strong>' + escapeHtml(String(metrics.overdue)) + '</strong><small>Open work past due</small></div><div class="' + (metrics.blocked ? 'pm-is-attention' : '') + '"><span>Blocked</span><strong>' + escapeHtml(String(metrics.blocked)) + '</strong><small>Workflow / dependency blockers</small></div><div><span>Due next 7 days</span><strong>' + escapeHtml(String(metrics.dueSoon)) + '</strong><small>' + escapeHtml(String(metrics.unscheduled)) + ' unscheduled</small></div>';
        }
        if (timesheetsAllowed) kpiHtml += '<div><span>Time logged</span><strong>' + escapeHtml(projectHoursLabel(timesheet.total_minutes || 0)) + '</strong><small>' + escapeHtml(projectHoursLabel(timesheet.this_week_minutes || 0)) + ' this week</small></div>';
        if (meetingsEnabled) kpiHtml += '<div><span>Meeting actions</span><strong>' + escapeHtml(String(openMeetingActions)) + '</strong><small>Open follow-up actions</small></div>';
        var attentionPanel = workAllowed ? '<section class="pm-ui-panel pm-project-overview-attention"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Delivery attention</h3><p class="pm-ui-panel-note">Blocked, overdue and high-priority work that needs action first.</p></div><button class="pm-link-btn" type="button" data-pm-action="project-workspace-open-panel" data-project-panel="work">Open Work</button></div><div class="pm-ui-scroll-list pm-project-full-compact-list">' + projectAttentionRows(project, workItems, meta) + '</div></section>' : '';
        var checkpointPanel = (milestonesEnabled || meetingsEnabled) ? '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Next checkpoint</h3><p class="pm-ui-panel-note">Nearest milestone or scheduled project meeting.</p></div></div><div class="pm-ui-scroll-list pm-project-full-compact-list">' + checkpointRows + '</div></section>' : '';
        return '<div class="pm-project-overview-phase2">' +
            (kpiHtml ? '<div class="pm-project-overview-kpis">' + kpiHtml + '</div>' : '') +
            '<div class="pm-project-overview-main-grid">' + attentionPanel +
            '<aside class="pm-project-overview-side">' + checkpointPanel + '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Delivery readiness</h3><p class="pm-ui-panel-note">Core setup required for clean project execution.</p></div></div><div class="pm-ui-panel-body"><div class="pm-readiness-list">' + readinessHtml + '</div></div></section></aside></div>' +
            '<div class="pm-project-overview-lower-grid"><section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project intent</h3><p class="pm-ui-panel-note">The goal and success definition from the project plan.</p></div><button class="pm-link-btn" type="button" data-pm-action="project-workspace-open-panel" data-project-panel="plan">Open Plan</button></div><div class="pm-ui-panel-body"><div class="pm-project-plan-preview"><div><span class="pm-ui-dot green"></span><div><strong>Primary goal</strong><p>' + escapeHtml(plan.primary_goal || 'Define the primary project goal in Plan & Timeline.') + '</p></div></div><div><span class="pm-ui-dot cyan"></span><div><strong>Success criteria</strong><p>' + escapeHtml(plan.success_criteria || 'Add measurable success criteria to the project plan.') + '</p></div></div></div></div></section>' +
            agilePanel +
            '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Recent activity</h3><p class="pm-ui-panel-note">Latest execution events recorded by PMS.</p></div><button class="pm-link-btn" type="button" data-pm-action="project-workspace-open-panel" data-project-panel="activity">Open Activity</button></div><div class="pm-ui-scroll-list pm-project-full-compact-list">' + fullActivityRows(activity) + '</div></section>' +
            '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Continue working</h3><p class="pm-ui-panel-note">Jump directly to the most-used project workspaces.</p></div></div><div class="pm-ui-panel-body">' + projectOverviewNavigation(project) + '</div></section></div>' +
            ((project._customFields && Array.isArray(project._customFields.fields) && project._customFields.fields.length) ? '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project metadata</h3><p class="pm-ui-panel-note">Company and project-specific custom fields.</p></div></div><div class="pm-ui-panel-body">' + customFieldsSectionHtml(project._customFields, true, {}) + '</div></div>' : '') +
        '</div>';
    }

    function planListRows(items, dot) {
        items = normalizePlanList(items, []);
        if (!items.length) {
            return '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="circle-dashed"></i><span>No items added yet.</span></div>';
        }
        return items.map(function (item) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + escapeHtml(dot || 'cyan') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml(item) + '</div></div></div>';
        }).join('');
    }

    function planReviewSectionCard(number, icon, title, note, controlHtml, tone) {
        return '<div class="pm-plan-review-card ' + (tone ? 'pm-plan-review-card-' + escapeHtml(tone) : '') + '">' +
            '<div class="pm-plan-review-card-head"><span class="pm-plan-review-number">' + escapeHtml(number) + '</span><span class="pm-plan-review-icon"><i data-lucide="' + escapeHtml(icon) + '"></i></span><div><h4>' + escapeHtml(title) + '</h4><p>' + escapeHtml(note) + '</p></div></div>' +
            '<div class="pm-plan-review-card-body">' + controlHtml + '</div>' +
        '</div>';
    }

    function planReviewTextarea(number, icon, title, note, attr, value, placeholder, rows, tone, editable) {
        return planReviewSectionCard(number, icon, title, note,
            '<textarea class="pm-plan-review-textarea" rows="' + escapeHtml(rows || 4) + '" ' + attr + ' data-project-plan-default="' + escapeHtml(value || placeholder || '') + '" placeholder="' + escapeHtml(placeholder || '') + '">' + escapeHtml(value || '') + '</textarea>',
            tone);
    }

    function planReviewListTextarea(number, icon, title, note, attr, list, placeholder, rows, tone, editable) {
        var textValue = planTextAreaValue(list);
        return planReviewSectionCard(number, icon, title, note,
            '<textarea class="pm-plan-review-textarea" rows="' + escapeHtml(rows || 4) + '" ' + attr + ' data-project-plan-default="' + escapeHtml(textValue || placeholder || '') + '" placeholder="' + escapeHtml(placeholder || 'One item per line') + '">' + escapeHtml(textValue || '') + '</textarea>',
            tone);
    }

    function initials(value) {
        var text = String(value || '').trim();
        if (!text) {
            return 'PM';
        }
        return text.split(/\s+/).map(function (part) { return part.charAt(0); }).join('').substring(0, 2).toUpperCase() || 'PM';
    }

    function planReviewOwnerRows(project, members) {
        members = Array.isArray(members) ? members : [];
        var lead = members.find(function (member) {
            return /lead|manager|owner/i.test(String(member.project_role || member.role || ''));
        });
        return '<div class="pm-plan-review-owner-list">' +
            '<div><span class="pm-avatar-mini">' + initials(project.owner || 'PO') + '</span><div><strong>Project Owner</strong><p>' + escapeHtml(project.owner || 'Not assigned') + '</p></div></div>' +
            '<div><span class="pm-avatar-mini">' + initials(lead && (lead.name || lead.display_name || lead.member_name) || 'TL') + '</span><div><strong>Delivery Lead</strong><p>' + escapeHtml((lead && (lead.name || lead.display_name || lead.member_name)) || 'Assign from Members tab') + '</p></div></div>' +
        '</div>';
    }

    function planReviewActivityNote(activity) {
        activity = Array.isArray(activity) ? activity : [];
        var latest = activity.length ? activity[0] : null;
        if (!latest) {
            return '<div class="pm-plan-review-note"><span class="pm-avatar-mini">PM</span><div><strong>No review notes yet</strong><p>Add the first note from the Activity tab or during review.</p></div></div>';
        }
        return '<div class="pm-plan-review-note"><span class="pm-avatar-mini">' + initials(latest.actor_name || 'PM') + '</span><div><strong>' + escapeHtml(latest.message || latest.action_key || 'Project activity') + '</strong><p>' + escapeHtml((latest.actor_name || 'PMS') + ' · ' + (latest.created_at || 'recently')) + '</p></div></div>';
    }

    function planReadinessChecklist(project, plan, members) {
        var hasMembers = Array.isArray(members) && members.length > 0;
        var hasPlan = String(plan.scope_summary || '').trim() !== '' && String(plan.primary_goal || '').trim() !== '';
        var hasRisks = normalizePlanList(plan.risks, []).length > 0;
        var hasDependencies = normalizePlanList(plan.dependencies, []).length > 0;
        var rows = [
            { label: 'Plan sections complete', ready: hasPlan },
            { label: 'Risks reviewed', ready: hasRisks },
            { label: 'Dependencies visible', ready: hasDependencies }
        ];
        if (projectSectionAllowed(project, 'members')) rows.push({ label: 'Project members assigned', ready: hasMembers });
        return rows.map(function (row) {
            return '<div class="pm-plan-readiness-row ' + (row.ready ? 'pm-is-ready' : '') + '"><span><i data-lucide="' + (row.ready ? 'check' : 'circle') + '"></i></span><strong>' + escapeHtml(row.label) + '</strong></div>';
        }).join('');
    }

    function fullProjectPlan(project, meta, plan, members, activity) {
        members = Array.isArray(members) ? members : [];
        activity = Array.isArray(activity) ? activity : [];
        var deliverableCount = normalizePlanList(plan.deliverables, []).length;
        var riskCount = normalizePlanList(plan.risks, []).length;
        var dependencyCount = normalizePlanList(plan.dependencies, []).length;
        var canEditPlan = projectHasPermission(project, 'project.edit');
        var canPostDiscussion = projectFeatureEnabled(meta, 'project_discussions', true) && projectHasPermission(project, 'discussions.post');
        var canViewMembers = projectSectionAllowed(project, 'members');
        var canManageMembers = projectHasPermission(project, 'members.manage');
        var reviewNoteAction = canPostDiscussion ? '<button class="pm-link-btn" type="button" data-pm-action="add-project-comment">Add note</button>' : '';
        var questionAction = canPostDiscussion ? '<button class="pm-link-btn" type="button" data-pm-action="add-project-comment">Post question</button>' : '';
        var questionCopy = canPostDiscussion ? 'Track discussion in Activity until project-level Q&A is added.' : 'Project discussion posting is not available for your current access.';
        var planActions = canEditPlan ? '<div class="pm-actions"><button class="pm-btn" type="button" data-pm-action="project-plan-template-defaults"><i data-lucide="layout-template"></i> Use Preset Defaults</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="project-plan-save"><i data-lucide="save"></i> Save Plan</button></div>' : '<span class="pm-status-chip">Read only</span>';
        return '<div class="pm-plan-review-workspace">' +
            '<div class="pm-plan-review-main">' +
                '<div class="pm-plan-review-toolbar"><div><span class="pm-page-eyebrow"><i data-lucide="clipboard-check"></i> Plan definition</span><h3>Plan details</h3><p>Fill sections to build a clear shared project plan before execution.</p></div>' + planActions + '</div>' +
                '<div class="pm-plan-review-card-grid">' +
                    planReviewTextarea('1', 'target', 'Scope', 'Purpose, boundaries, stakeholders, and what is in or out of scope.', 'data-project-plan-scope', plan.scope_summary, 'Describe project scope, exclusions, and delivery boundaries.', 4, 'blue', canEditPlan) +
                    planReviewTextarea('2', 'flag', 'Goal', 'The main outcome this project must achieve.', 'data-project-plan-goal', plan.primary_goal, 'Define the primary project goal.', 4, 'green', canEditPlan) +
                    planReviewTextarea('3', 'trophy', 'Success Criteria', 'Measurable outcomes used to decide whether the project succeeded.', 'data-project-plan-success', plan.success_criteria, 'Add measurable success criteria.', 4, 'cyan', canEditPlan) +
                    planReviewListTextarea('4', 'package-check', 'Deliverables', 'Outputs the team must complete and hand over.', 'data-project-plan-deliverables', plan.deliverables, 'One deliverable per line.', 5, 'purple', canEditPlan) +
                    planReviewListTextarea('5', 'triangle-alert', 'Risks', 'Known delivery threats that need review or mitigation.', 'data-project-plan-risks', plan.risks, 'One risk per line.', 5, 'orange', canEditPlan) +
                    planReviewListTextarea('6', 'link', 'Dependencies', 'Teams, approvals, systems, or materials this project depends on.', 'data-project-plan-dependencies', plan.dependencies, 'One dependency per line.', 5, 'blue', canEditPlan) +
                    planReviewListTextarea('7', 'cloud', 'Assumptions', 'Planning assumptions that should be validated during execution.', 'data-project-plan-assumptions', plan.assumptions, 'One assumption per line.', 4, 'cyan', canEditPlan) +
                    planReviewListTextarea('8', 'lock-keyhole', 'Constraints', 'Budget, timeline, capacity, compliance, or operational limits.', 'data-project-plan-constraints', plan.constraints, 'One constraint per line.', 4, 'orange', canEditPlan) +
                    '<div class="pm-plan-review-card pm-plan-review-template-card"><div class="pm-plan-review-card-head"><span class="pm-plan-review-number"><i data-lucide="settings-2"></i></span><div><h4>Preset Defaults</h4><p>Starting structure copied from the selected project preset.</p></div></div><div class="pm-plan-template-defaults"><label><input type="checkbox" checked disabled> Default sections</label><label><input type="checkbox" checked disabled> Standard success criteria</label><label><input type="checkbox" checked disabled> Default statuses</label><label><input type="checkbox" checked disabled> Review cadence</label></div><div class="pm-ui-chip-row pm-plan-template-chips">' + featureChips((meta.features || []).slice(0, 5)) + '</div></div>' +
                '</div>' +
                '<div class="pm-plan-review-footer"><span><i data-lucide="info"></i> Starting preset: <strong>' + escapeHtml(project.template || 'Project') + '</strong></span><span>' + escapeHtml(String(deliverableCount)) + ' deliverables</span><span>' + escapeHtml(String(riskCount)) + ' risks</span><span>' + escapeHtml(String(dependencyCount)) + ' dependencies</span></div>' +
            '</div>' +
            '<aside class="pm-plan-review-rail">' +
                '<div class="pm-plan-rail-header"><div><span class="pm-page-eyebrow"><i data-lucide="users-round"></i> Stakeholder Review</span><h3>Review rail</h3></div><span class="pm-status-chip ' + statusChipClass(project.health) + '">' + escapeHtml(project.health || 'On Track') + '</span></div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="message-square"></i> Review Notes</h4>' + reviewNoteAction + '</div>' + planReviewActivityNote(activity) + '</div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="shield-check"></i> Approvals</h4>' + (canViewMembers ? '<button class="pm-link-btn" type="button" data-pm-action="project-workspace-members">Open team</button>' : '') + '</div><div class="pm-plan-approval-row"><span class="pm-avatar-mini">' + initials(project.owner || 'PO') + '</span><div><strong>' + escapeHtml(project.owner || 'Project owner') + '</strong><p>Project owner / governance contact</p></div><span class="pm-status-chip pm-status-info">Owner</span></div></div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="circle-help"></i> Questions</h4>' + questionAction + '</div><div class="pm-plan-question"><strong>Do we have the right capacity for the next milestone?</strong><p>' + escapeHtml(questionCopy) + '</p></div></div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="refresh-cw"></i> Review Cadence</h4>' + (canEditPlan ? '<button class="pm-link-btn" type="button" data-pm-action="project-plan-save">Save</button>' : '') + '</div><div class="pm-field pm-field-compact"><label>Cadence</label><input type="text" value="' + escapeHtml(plan.review_cadence) + '" data-project-plan-cadence placeholder="Weekly / monthly / sprint review"' + (canEditPlan ? '' : ' readonly') + '></div></div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="list-checks"></i> Readiness Checklist</h4><button class="pm-link-btn" type="button" data-pm-action="project-full-refresh">Refresh</button></div><div class="pm-plan-readiness-list">' + planReadinessChecklist(project, plan, members) + '</div></div>' +
                '<div class="pm-plan-rail-card"><div class="pm-plan-rail-card-head"><h4><i data-lucide="users"></i> Owners</h4>' + (canManageMembers ? '<button class="pm-link-btn" type="button" data-pm-action="project-workspace-members">Manage team</button>' : (canViewMembers ? '<button class="pm-link-btn" type="button" data-pm-action="project-workspace-members">View team</button>' : '')) + '</div>' + planReviewOwnerRows(project, members) + '</div>' +
            '</aside>' +
        '</div>';
    }

    function projectScheduleItems(workItems, milestones) {
        var items = [];
        (Array.isArray(workItems) ? workItems : []).forEach(function (item) {
            var date = item.dueDate || item.due_date || '';
            if (!date || date === 'Not set') return;
            items.push({ kind: 'Work', title: item.title || item.code || 'Work item', code: item.code || '', date: date, status: item.status || 'To Do', icon: 'list-checks' });
        });
        (Array.isArray(milestones) ? milestones : []).forEach(function (item) {
            var date = item.dueDate || item.due_date || '';
            if (!date || date === 'Not set') return;
            items.push({ kind: 'Milestone', title: item.title || item.code || 'Milestone', code: item.code || '', date: date, status: item.status || 'Planned', icon: 'flag' });
        });
        items.sort(function (a, b) { return String(a.date).localeCompare(String(b.date)); });
        return items;
    }

    function projectPlanWarningsHtml(project, meta, workItems, milestones) {
        var metrics = projectWorkDeliveryMetrics(workItems, meta);
        var projectStart = projectDateOnly(project.startDate || project.start_date || '');
        var projectDue = projectDateOnly(project.dueDate || project.due_date || '');
        var outsideDates = 0;
        projectScheduleItems(workItems, milestones).forEach(function (item) {
            var date = projectDateOnly(item.date);
            if (!date) return;
            if ((projectStart && date < projectStart) || (projectDue && date > projectDue)) outsideDates += 1;
        });
        var warnings = [];
        if (metrics.overdue > 0) warnings.push({ icon: 'calendar-x-2', tone: 'danger', title: metrics.overdue + ' overdue work item' + (metrics.overdue === 1 ? '' : 's'), note: 'Review dates or delivery ownership before the next project checkpoint.' });
        if (metrics.blocked > 0) warnings.push({ icon: 'octagon-alert', tone: 'danger', title: metrics.blocked + ' blocked work item' + (metrics.blocked === 1 ? '' : 's'), note: 'Resolve blockers or dependency constraints before advancing the schedule.' });
        if (metrics.unscheduled > 0) warnings.push({ icon: 'calendar-off', tone: 'warning', title: metrics.unscheduled + ' unscheduled open item' + (metrics.unscheduled === 1 ? '' : 's'), note: 'Add dates where sequencing or deadline visibility is required.' });
        if (outsideDates > 0) warnings.push({ icon: 'calendar-range', tone: 'warning', title: outsideDates + ' scheduled item' + (outsideDates === 1 ? '' : 's') + ' outside project dates', note: 'Align item dates or update the project start/due boundary.' });
        if (!warnings.length) {
            return '<div class="pm-project-plan-warning-strip pm-is-clear"><div><i data-lucide="badge-check"></i><span><strong>Schedule checks clear</strong><small>No overdue, blocked, unscheduled, or out-of-bound schedule warnings were detected.</small></span></div></div>';
        }
        return '<div class="pm-project-plan-warning-strip">' + warnings.map(function (warning) {
            return '<div class="pm-project-plan-warning pm-is-' + escapeHtml(warning.tone) + '"><i data-lucide="' + escapeHtml(warning.icon) + '"></i><span><strong>' + escapeHtml(warning.title) + '</strong><small>' + escapeHtml(warning.note) + '</small></span></div>';
        }).join('') + '</div>';
    }

    function fullProjectPlanWorkspace(project, meta, plan, members, activity, workItems, milestones) {
        var schedule = projectScheduleItems(workItems, milestones);
        var scheduledWork = (Array.isArray(workItems) ? workItems : []).filter(function (item) { return !!(item.dueDate || item.due_date); }).length;
        var unscheduledWork = Math.max(0, (Array.isArray(workItems) ? workItems.length : 0) - scheduledWork);
        var nextRows = schedule.slice(0, 6).map(function (item) {
            return '<div class="pm-ui-row"><span class="pm-project-plan-schedule-icon"><i data-lucide="' + escapeHtml(item.icon) + '"></i></span><div><div class="pm-ui-row-title">' + escapeHtml((item.code ? item.code + ' · ' : '') + item.title) + '</div><div class="pm-ui-row-sub">' + escapeHtml(item.kind + ' · ' + item.status) + '</div></div><strong class="pm-project-plan-date">' + escapeHtml(formatDateLabel(item.date, item.date)) + '</strong></div>';
        }).join('') || '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="calendar-off"></i><strong>No scheduled items yet.</strong><span>Add due dates to project work or milestones to populate the timeline.</span></div>';
        return '<div class="pm-project-plan-timeline-summary">' +
            '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project schedule</h3><p class="pm-ui-panel-note">Project-level schedule context. The full Timeline remains the canonical dependency/Gantt view.</p></div><button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-project-timeline"><i data-lucide="gantt-chart-square"></i> Open Full Timeline</button></div><div class="pm-ui-panel-body"><div class="pm-project-plan-kpis"><div><span>Start</span><strong>' + escapeHtml(project.start || 'Not set') + '</strong></div><div><span>Due</span><strong>' + escapeHtml(project.due || 'Not set') + '</strong></div><div><span>Scheduled work</span><strong>' + escapeHtml(String(scheduledWork)) + '</strong></div><div><span>Unscheduled work</span><strong>' + escapeHtml(String(unscheduledWork)) + '</strong></div>' + (projectFeatureEnabled(meta, 'milestones', true) ? '<div><span>Milestones</span><strong>' + escapeHtml(String((Array.isArray(milestones) ? milestones.length : 0))) + '</strong></div>' : '') + '</div></div></section>' +
            '<section class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Upcoming schedule</h3><p class="pm-ui-panel-note">Nearest work and milestone dates already saved in PMS.</p></div></div><div class="pm-ui-scroll-list pm-project-plan-schedule-list">' + nextRows + '</div></section>' +
        '</div>' + projectPlanWarningsHtml(project, meta, workItems, milestones) + fullProjectPlan(project, meta, plan, members, activity);
    }

    function applyProjectPlanTemplateDefaults(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
        if (!root) {
            return;
        }
        var applied = 0;
        qsa('[data-project-plan-default]', root).forEach(function (field) {
            if (String(field.value || '').trim() === '') {
                field.value = field.getAttribute('data-project-plan-default') || '';
                applied += 1;
            }
        });
        showToast('Preset defaults checked', applied ? ('Filled ' + applied + ' blank plan section(s).') : 'Existing plan content was kept unchanged.', 'success');
    }

    function projectWorkItemTableRowHtml(item) {
        item = item || {};
        var owner = item.owner || item.owner_name || 'Unassigned';
        var type = item.type || item.work_type || 'Task';
        var dueLabel = item.due || formatDateLabel(item.dueDate || item.due_date || '', 'Not set');
        var dueStatus = '';
        var dueDateValue = item.dueDate || item.due_date || '';
        if (dueDateValue && universalWorkStatusCategory(item.status) !== 'done') {
            var dueDate = new Date(String(dueDateValue).slice(0, 10) + 'T00:00:00');
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            if (!isNaN(dueDate.getTime())) {
                if (dueDate < today) dueStatus = '<small class="pm-work-due-overdue">Overdue</small>';
                else if (dueDate.getTime() === today.getTime()) dueStatus = '<small class="pm-work-due-today">Due today</small>';
            }
        }

        return '' +
            '<tr class="pm-project-work-row"' + workItemDataAttributes(item) + '>' +
                '<td><div class="pm-work-table-item"><span class="pm-work-table-code">' + escapeHtml(item.code || 'WI') + '</span><strong>' + escapeHtml(item.title || 'Untitled work item') + '</strong><small>' + escapeHtml(item.summary || 'No description') + '</small></div></td>' +
                '<td><span class="pm-status-chip ' + workTypeChipClass(type) + '">' + escapeHtml(type) + '</span></td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(item.status) + '" data-work-field="status">' + escapeHtml(item.status || 'To Do') + '</span></td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(item.priority) + '" data-work-field="priority">' + escapeHtml(item.priority || 'Normal') + '</span></td>' +
                '<td><span class="pm-work-table-person"><span class="pm-work-table-avatar">' + escapeHtml(initials(owner)) + '</span><span>' + escapeHtml(owner) + '</span></span></td>' +
                '<td><span class="pm-work-due-stack"><span>' + escapeHtml(dueLabel) + '</span>' + dueStatus + '</span></td>' +
                '<td><button class="pm-work-table-more" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" aria-label="Open ' + escapeHtml(item.code || 'work item') + '" title="Open work item"><i data-lucide="ellipsis"></i></button></td>' +
            '</tr>';
    }

    function fullProjectWork(project, workItems) {
        var canCreateWork = projectHasPermission(project, 'work_items.create');
        var createAction = canCreateWork ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> Create Work Item</button>' : '';
        var boardAction = canOpenPage('board') ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-board"><i data-lucide="columns-3"></i> Open in Board</button>' : '';
        var emptyCopy = canCreateWork ? 'Create the first work item for this project.' : 'No work items are currently available in this project.';
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project work items</h3><p class="pm-ui-panel-note">Work inside this project. Assignees should come from project members.</p></div><div class="pm-project-work-actions">' + boardAction + createAction + '</div></div><div class="pm-table-wrap pm-project-full-table"><table class="pm-ui-table"><thead><tr><th>Work Item</th><th>Type</th><th>Status</th><th>Priority</th><th>Assignee</th><th>Due</th><th>Action</th></tr></thead><tbody>' + (workItems.length ? workItems.map(projectWorkItemTableRowHtml).join('') : '<tr><td colspan="7"><div class="pm-project-empty-hint"><i data-lucide="list-checks"></i><strong>No work items yet.</strong><span>' + escapeHtml(emptyCopy) + '</span></div></td></tr>') + '</tbody></table></div></div>';
    }

    function fullBoardStatusMatches(itemStatus, column) {
        var a = String(itemStatus || '').toLowerCase();
        var b = String(column || '').toLowerCase();
        if (a === b) { return true; }
        if (b === 'review' && /review|qa/.test(a)) { return true; }
        if (b === 'qa review' && /review|qa/.test(a)) { return true; }
        if (b === 'done' && /done|completed|closed/.test(a)) { return true; }
        if (b === 'completed' && /done|completed|closed/.test(a)) { return true; }
        if (b === 'blocked' && /blocked|rework|exception/.test(a)) { return true; }
        return false;
    }

    function fullBoardIsActive(status) {
        return /progress|production|site work|evidence|installation|travel/i.test(String(status || ''));
    }

    function fullBoardIsReview(status) {
        return /review|qa|inspection|quality check|approved/i.test(String(status || ''));
    }

    function fullBoardIsDone(status, finalColumn) {
        if (finalColumn && fullBoardStatusMatches(status, finalColumn)) {
            return true;
        }
        return /done|completed|closed|released|deployed|delivered|accepted|verified|customer[ -]?sign[ -]?off/i.test(String(status || ''));
    }

    function fullBoardIsTerminal(status, finalColumn) {
        return String(status || '').trim().toLowerCase() === 'cancelled' || fullBoardIsDone(status, finalColumn);
    }

    function fullBoardIsBlocked(item) {
        return !!(item && (item.relationshipBlocked || Number(item.is_relationship_blocked || 0) === 1 || Number(item.activeBlockerCount || item.active_blocker_count || 0) > 0)) || /blocked|rework|exception/i.test(String(item.status || '')) || /critical/i.test(String(item.priority || ''));
    }

    function fullProjectBoardCard(project, item) {
        return '<article class="pm-project-board-card" data-project-board-card="' + escapeHtml(item.code || '') + '">' +
            '<div class="pm-project-board-card-head"><div><span class="pm-project-board-code">' + escapeHtml(item.code || 'WI') + '</span><strong>' + escapeHtml(item.title || 'Work item') + '</strong></div><span class="pm-status-chip ' + statusChipClass(item.priority) + '">' + escapeHtml(item.priority || 'Normal') + '</span></div>' +
            '<p>' + escapeHtml(item.summary || item.description || 'No summary added yet.') + '</p>' +
            '<div class="pm-project-board-meta"><span class="pm-status-chip ' + workTypeChipClass(item.type || item.work_type || 'Task') + '">' + escapeHtml(item.type || item.work_type || 'Task') + '</span><span class="pm-status-chip">' + escapeHtml(item.estimate || item.estimate_text || '—') + '</span>' + workDependencyBadge(item) + '</div>' +
            '<div class="pm-project-board-card-foot"><span class="pm-avatar-mini">' + initials(item.owner || item.owner_name || item.assigned_team_name || item.team_name || 'PM') + '</span><small>' + escapeHtml(((item.assigned_team_name || item.team_name) ? ((item.assigned_team_name || item.team_name) + ((item.owner || item.owner_name) ? ' · ' + (item.owner || item.owner_name) : '')) : (item.owner || item.owner_name || 'Unassigned')) + (item.due || item.due_date ? ' · Due ' + (item.due || item.due_date) : '')) + '</small></div>' +
            '<div class="pm-project-board-actions"><button class="pm-board-card-mini-action" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" data-work-title="' + escapeHtml(item.title || '') + '" data-work-code="' + escapeHtml(item.code || '') + '" data-work-project="' + escapeHtml(project.title || '') + '" data-work-project-id="' + escapeHtml(project.id || '') + '" data-work-type="' + escapeHtml(item.type || item.work_type || 'Task') + '" data-work-status="' + escapeHtml(item.status || '') + '" data-work-priority="' + escapeHtml(item.priority || '') + '" data-work-owner="' + escapeHtml(item.owner || item.owner_name || '') + '">Open / Move</button></div>' +
        '</article>';
    }

    function fullProjectBoardListRows(project, items) {
        if (!items.length) {
            return '<tr><td colspan="8"><div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="circle-dashed"></i><span>No work items yet.</span></div></td></tr>';
        }
        return items.map(function (item) {
            return '<tr><td><strong>' + escapeHtml(item.code || 'WI') + '</strong></td><td><div class="pm-project-board-row-title">' + escapeHtml(item.title || 'Work item') + '</div><div class="pm-project-board-row-sub">' + escapeHtml(item.summary || item.description || 'No description') + '</div></td><td><span class="pm-status-chip ' + workTypeChipClass(item.type || item.work_type || 'Task') + '">' + escapeHtml(item.type || item.work_type || 'Task') + '</span></td><td><span class="pm-status-chip ' + statusChipClass(item.status) + '">' + escapeHtml(item.status || 'To Do') + '</span></td><td><span class="pm-status-chip ' + statusChipClass(item.priority) + '">' + escapeHtml(item.priority || 'Normal') + '</span></td><td>' + escapeHtml((item.assigned_team_name || item.team_name) ? ((item.assigned_team_name || item.team_name) + ((item.owner || item.owner_name) ? ' · ' + (item.owner || item.owner_name) : '')) : (item.owner || item.owner_name || 'Unassigned')) + '</td><td>' + escapeHtml(item.due || item.due_date || '—') + '</td><td><button class="pm-board-card-mini-action" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" data-work-title="' + escapeHtml(item.title || '') + '" data-work-code="' + escapeHtml(item.code || '') + '" data-work-project="' + escapeHtml(project.title || '') + '" data-work-project-id="' + escapeHtml(project.id || '') + '" data-work-type="' + escapeHtml(item.type || item.work_type || 'Task') + '" data-work-status="' + escapeHtml(item.status || '') + '" data-work-priority="' + escapeHtml(item.priority || '') + '" data-work-owner="' + escapeHtml(item.owner || item.owner_name || '') + '">Open</button></td></tr>';
        }).join('');
    }

    function fullProjectBoard(project, meta, workItems) {
        var columns = meta.board && meta.board.length ? meta.board : ['To Do', 'In Progress', 'Review', 'Done'];
        var canCreateWork = projectHasPermission(project, 'work_items.create');
        var createAction = canCreateWork ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-work-item"><i data-lucide="plus"></i> New Work Item</button>' : '';
        workItems = Array.isArray(workItems) ? workItems : [];
        var total = workItems.length;
        var backlog = workItems.filter(function (item) { return fullBoardStatusMatches(item.status, columns[0] || 'Backlog'); }).length;
        var active = workItems.filter(function (item) { return fullBoardIsActive(item.status); }).length;
        var review = workItems.filter(function (item) { return fullBoardIsReview(item.status); }).length;
        var finalColumn = columns.length ? columns[columns.length - 1] : '';
        var done = workItems.filter(function (item) { return fullBoardIsDone(item.status, finalColumn); }).length;
        var blocked = workItems.filter(fullBoardIsBlocked).length;
        return '<div class="pm-project-board-workspace" data-project-board-scope="' + escapeHtml(project.id || '') + '">' +
            '<div class="pm-project-board-head"><div><span class="pm-page-eyebrow"><i data-lucide="columns-3"></i> Project Board</span><h3>Dual-view board workspace</h3><p>Kanban for flow, List for detail. This board is scoped only to the current project.</p></div><div class="pm-project-board-actions"><div class="pm-board-view-toggle"><button class="pm-board-view-btn pm-is-active" type="button" data-pm-local-tab="project-board-view" data-pm-target="kanban"><i data-lucide="kanban-square"></i> Kanban View</button><button class="pm-board-view-btn" type="button" data-pm-local-tab="project-board-view" data-pm-target="list"><i data-lucide="list"></i> List View</button></div>' + createAction + '<button class="pm-btn" type="button" data-pm-action="open-board"><i data-lucide="maximize-2"></i> Open Global Board</button></div></div>' +
            '<div class="pm-project-board-stats"><div><span>Total items</span><strong>' + escapeHtml(String(total)) + '</strong></div><div><span>Backlog</span><strong>' + escapeHtml(String(backlog)) + '</strong></div><div><span>Active flow</span><strong>' + escapeHtml(String(active)) + '</strong></div><div><span>Review</span><strong>' + escapeHtml(String(review)) + '</strong></div><div><span>Done</span><strong>' + escapeHtml(String(done)) + '</strong></div><div><span>Blocked / Risk</span><strong>' + escapeHtml(String(blocked)) + '</strong></div></div>' +
            '<div class="pm-project-board-layout"><div class="pm-project-board-main"><div class="pm-local-panel pm-is-active" data-pm-local-panel="project-board-view" data-pm-panel="kanban"><div class="pm-project-board-scroll"><div class="pm-project-full-board">' + columns.map(function (column, index) {
                var items = workItems.filter(function (item) { return fullBoardStatusMatches(item.status, column); });
                return '<section class="pm-project-full-column"><div class="pm-project-full-column-head"><div><strong>' + escapeHtml(column) + '</strong><small>' + escapeHtml((meta.boardNotes && meta.boardNotes[index]) || 'Workflow stage') + '</small></div><span>' + escapeHtml(String(items.length)) + '</span></div>' + (items.length ? items.slice(0, 8).map(function (item) { return fullProjectBoardCard(project, item); }).join('') : '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="circle-dashed"></i><span>No cards</span></div>') + '</section>';
            }).join('') + '</div></div></div>' +
            '<div class="pm-local-panel" data-pm-local-panel="project-board-view" data-pm-panel="list"><div class="pm-project-board-table-wrap"><table class="pm-project-board-table"><thead><tr><th>ID</th><th>Work item</th><th>Type</th><th>Status</th><th>Priority</th><th>Assignee</th><th>Due</th><th>Action</th></tr></thead><tbody>' + fullProjectBoardListRows(project, workItems) + '</tbody></table></div></div></div>' +
            '<aside class="pm-project-board-rail"><div class="pm-project-board-rail-card"><h4>Movement rules</h4><p>Clear notes keep the workflow transparent.</p><div><span class="pm-ui-dot red"></span><strong>Blocked / Rework</strong><small>Reason required before moving.</small></div><div><span class="pm-ui-dot green"></span><strong>Done / Completed</strong><small>Completion note required.</small></div><div><span class="pm-ui-dot purple"></span><strong>Reopen Done</strong><small>Reopen reason required.</small></div></div><div class="pm-project-board-rail-card"><h4>Project workflow</h4><p>' + escapeHtml(columns.join(' → ')) + '</p></div></aside></div>' +
        '</div>';
    }

    function fullProjectMilestones(project, milestones, meta) {
        return renderProjectMilestonesWorkspace(null, project, milestones, meta || {});
    }

    function projectMeetingDateText(item) {
        var raw = item && (item.scheduled_at || item.meeting_date || item.date || '');
        if (!raw) {
            return 'Date not set';
        }
        var parsed = new Date(String(raw).replace(' ', 'T'));
        if (Number.isNaN(parsed.getTime())) {
            return String(raw);
        }
        return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(parsed);
    }

    function projectMeetingStatusLabel(value) {
        return String(value || 'scheduled').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
    }

    function fullProjectMeetingCards(meetings) {
        if (!meetings || !meetings.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="calendar-days"></i><strong>No meetings yet.</strong><span>Schedule a planning review, milestone discussion, or action-item follow-up.</span></div>';
        }
        return meetings.map(function (m, index) {
            var status = m.status || 'scheduled';
            var selected = index === 0 ? ' pm-is-selected' : '';
            return '<button class="pm-project-meeting-card' + selected + '" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + escapeHtml(m.id || '') + '">' +
                '<div><span>' + escapeHtml(m.meeting_type || 'Project Meeting') + '</span><strong>' + escapeHtml(m.title || m.meeting_title || 'Meeting') + '</strong><p>' + escapeHtml(m.agenda || 'Agenda not added yet.') + '</p><div class="pm-project-meeting-meta"><small><i data-lucide="calendar-clock"></i>' + escapeHtml(projectMeetingDateText(m)) + '</small><small><i data-lucide="user"></i>' + escapeHtml(m.created_by_name || m.organizer || 'Organizer') + '</small></div></div>' +
                '<div><span class="pm-status-chip ' + statusChipClass(status) + '">' + escapeHtml(projectMeetingStatusLabel(status)) + '</span><small>' + escapeHtml(String(m.action_count || 0)) + ' actions</small></div>' +
            '</button>';
        }).join('');
    }

    function fullProjectMeetingCalendar(meetings) {
        meetings = Array.isArray(meetings) ? meetings : [];
        if (!meetings.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="calendar-days"></i><strong>No calendar entries</strong><span>Meetings will appear here after scheduling.</span></div>';
        }
        return '<div class="pm-project-meeting-calendar-list">' + meetings.slice(0, 8).map(function (m) {
            return '<button class="pm-project-meeting-agenda-row" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + escapeHtml(m.id || '') + '"><span><i data-lucide="calendar-days"></i></span><div><strong>' + escapeHtml(projectMeetingDateText(m)) + '</strong><small>' + escapeHtml(m.title || 'Meeting') + ' · ' + escapeHtml(projectMeetingStatusLabel(m.status)) + '</small></div></button>';
        }).join('') + '</div>';
    }

    function fullProjectMeetingDetail(meetings, canManage) {
        var m = meetings && meetings.length ? meetings[0] : null;
        if (!m) {
            return '<div class="pm-project-empty-hint"><i data-lucide="calendar-days"></i><strong>Select a meeting</strong><span>Open a meeting to review agenda, minutes, decisions, and actions.</span></div>';
        }
        return '<div class="pm-project-meeting-detail-card"><span class="pm-page-eyebrow"><i data-lucide="calendar-check"></i> Selected meeting</span><h4>' + escapeHtml(m.title || 'Meeting') + '</h4><div class="pm-ui-chip-row"><span class="pm-status-chip ' + statusChipClass(m.status) + '">' + escapeHtml(projectMeetingStatusLabel(m.status)) + '</span><span class="pm-status-chip">' + escapeHtml(m.meeting_type || 'Project Meeting') + '</span></div><div class="pm-project-meeting-detail-grid"><div><span>Date/time</span><strong>' + escapeHtml(projectMeetingDateText(m)) + '</strong></div><div><span>Organizer</span><strong>' + escapeHtml(m.created_by_name || 'Organizer') + '</strong></div><div><span>Actions</span><strong>' + escapeHtml(String(m.action_count || 0)) + '</strong></div><div><span>Attendees</span><strong>' + escapeHtml(String(m.attendee_count || 0)) + '</strong></div></div><section><h5>Agenda</h5><p>' + escapeHtml(m.agenda || 'Agenda not added yet.') + '</p></section><section><h5>Minutes</h5><p>' + escapeHtml(m.minutes || 'Minutes can be added after the meeting.') + '</p></section><section><h5>Decisions</h5><p>' + escapeHtml(m.decisions || 'No decisions recorded yet.') + '</p></section><div class="pm-project-meeting-detail-actions"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="open-meeting-detail" data-meeting-id="' + escapeHtml(m.id || '') + '">Open Details</button>' + (canManage ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-action-item" data-meeting-id="' + escapeHtml(m.id || '') + '">Add Action</button>' : '') + '</div></div>';
    }

    function fullProjectMeetings(project, meetings) {
        meetings = Array.isArray(meetings) ? meetings : [];
        var canManage = projectHasPermission(project, 'meetings.manage');
        var createAction = canManage ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="create-meeting"><i data-lucide="calendar-plus"></i> New Meeting</button>' : '';
        var scheduled = meetings.filter(function (m) { return String(m.status || '').toLowerCase() === 'scheduled'; }).length;
        var completed = meetings.filter(function (m) { return String(m.status || '').toLowerCase() === 'completed'; }).length;
        var followup = meetings.reduce(function (sum, m) { return sum + Number(m.open_action_count || 0); }, 0);
        var firstMeeting = meetings.length ? meetings[0] : null;
        var followupPanel = firstMeeting ? '<section class="pm-ui-panel pm-project-meeting-followup"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Action follow-up</h3><p class="pm-ui-panel-note">Open actions created from this meeting workflow.</p></div>' + (canManage ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-action-item" data-meeting-id="' + escapeHtml(firstMeeting.id || '') + '">Add Action</button>' : '') + '</div><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(String(followup)) + ' open actions</div><div class="pm-ui-row-sub">Review owners, due dates and linked execution from the selected meeting.</div></div></div></div></section>' : '';
        return '<div class="pm-project-meetings-workspace">' +
            '<div class="pm-project-ms-head pm-projects-hero"><div><span class="pm-page-eyebrow"><i data-lucide="calendar-days"></i> Project meetings</span><h3>Meeting register</h3><p>Schedule reviews, capture decisions and turn follow-up into accountable work.</p></div><div class="pm-actions">' + createAction + '</div></div>' +
            '<div class="pm-meeting-kpis pm-project-meeting-kpis"><article class="pm-kpi-card"><div class="pm-kpi-icon"><i data-lucide="calendar-days"></i></div><div><span>Total</span><strong>' + meetings.length + '</strong><small>Project meetings</small></div></article><article class="pm-kpi-card"><div class="pm-kpi-icon info"><i data-lucide="clock"></i></div><div><span>Upcoming</span><strong>' + scheduled + '</strong><small>Scheduled</small></div></article><article class="pm-kpi-card"><div class="pm-kpi-icon success"><i data-lucide="check-circle-2"></i></div><div><span>Completed</span><strong>' + completed + '</strong><small>With outcomes</small></div></article><article class="pm-kpi-card"><div class="pm-kpi-icon warning"><i data-lucide="circle-alert"></i></div><div><span>Open actions</span><strong>' + followup + '</strong><small>Needs follow-up</small></div></article></div>' +
            '<div class="pm-project-meeting-layout"><main class="pm-project-meeting-main"><section class="pm-ui-panel pm-project-meeting-list-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meetings</h3><p class="pm-ui-panel-note">Select a meeting to review its agenda, minutes, decisions and actions.</p></div><span class="pm-status-chip pm-status-info">' + meetings.length + ' total</span></div><div class="pm-project-meeting-list">' + fullProjectMeetingCards(meetings) + '</div></section></main><aside class="pm-project-meeting-rail"><section class="pm-ui-panel pm-project-meeting-detail-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Meeting details</h3><p class="pm-ui-panel-note">Agenda, outcomes and ownership in one place.</p></div></div>' + fullProjectMeetingDetail(meetings, canManage) + '</section>' + followupPanel + '</aside></div>' +
        '</div>';
    }

    function fullProjectDocuments(project, documents) {
        var canUpload = projectHasPermission(project, 'documents.upload');
        var uploadAction = canUpload ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="upload-document"><i data-lucide="upload"></i> Add Document</button>' : '';
        var html = documents && documents.length ? documents.map(function (d) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot purple"></span><div><div class="pm-ui-row-title">' + escapeHtml(d.title || d.document_title || d.original_file_name || 'Document') + '</div><div class="pm-ui-row-sub">' + escapeHtml((d.document_type || d.type || 'Document') + ' · v' + (d.version_no || 1) + ' · ' + (d.linked_to || 'Project')) + '</div></div><div class="pm-actions"><span class="pm-status-chip ' + statusChipClass(d.status) + '">' + escapeHtml(String(d.status || 'draft').replace(/_/g, ' ')) + '</span><button class="pm-btn pm-btn-soft" type="button" data-pm-action="download-document" data-document-id="' + escapeHtml(d.id || '') + '"><i data-lucide="download"></i> Download</button></div></div>';
        }).join('') : '<div class="pm-project-empty-hint"><i data-lucide="files"></i><strong>No documents linked yet.</strong><span>Attach project files or link them to work items, milestones, and meetings.</span></div>';
        return '<div class="pm-ui-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Documents</h3><p class="pm-ui-panel-note">Private PMS project files with version history. DMS synchronization can be added later without changing this workflow.</p></div>' + uploadAction + '</div><div class="pm-ui-scroll-list pm-project-full-list">' + html + '</div></div>';
    }

    function projectUnifiedFeedRows(activity, comments) {
        activity = Array.isArray(activity) ? activity : [];
        comments = Array.isArray(comments) ? comments : [];
        var seq = 0;
        var rows = [];
        comments.forEach(function (item) {
            var meta = discussionTypeMeta(item.comment_type);
            var rawDate = item.created_at || item.updated_at || '';
            var parsed = rawDate ? new Date(String(rawDate).replace(' ', 'T')) : null;
            rows.push({
                order: seq++,
                ts: parsed && !Number.isNaN(parsed.getTime()) ? parsed.getTime() : 0,
                icon: meta.icon || 'message-square',
                title: item.body || meta.label || 'Project discussion',
                sub: (item.created_by_name || 'Project Member') + ' · ' + (rawDate || 'recently'),
                chip: meta.label || 'Discussion',
                chipClass: meta.cls || 'pm-status-info'
            });
        });
        activity.forEach(function (item) {
            var rawDate = item.created_at || '';
            var parsed = rawDate ? new Date(String(rawDate).replace(' ', 'T')) : null;
            var action = String(item.action_key || 'activity').replace(/_/g, ' ');
            rows.push({
                order: seq++,
                ts: parsed && !Number.isNaN(parsed.getTime()) ? parsed.getTime() : 0,
                icon: /work_item/.test(String(item.action_key || '')) ? 'list-checks' : (/milestone/.test(String(item.action_key || '')) ? 'flag' : (/meeting/.test(String(item.action_key || '')) ? 'calendar-days' : (/document/.test(String(item.action_key || '')) ? 'files' : 'activity'))),
                title: item.message || action,
                sub: (item.actor_name || 'PMS') + ' · ' + (rawDate || 'recently'),
                chip: 'System',
                chipClass: 'pm-status-info'
            });
        });
        rows.sort(function (a, b) {
            if (a.ts !== b.ts) return b.ts - a.ts;
            return b.order - a.order;
        });
        if (!rows.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="activity"></i><strong>No project activity yet.</strong><span>Discussion, work changes, meetings, milestones, documents and other execution events will appear here.</span></div>';
        }
        return rows.slice(0, 40).map(function (row) {
            return '<div class="pm-project-unified-feed-row"><span class="pm-project-unified-feed-icon"><i data-lucide="' + escapeHtml(row.icon) + '"></i></span><div><strong>' + escapeHtml(row.title) + '</strong><small>' + escapeHtml(row.sub) + '</small></div><span class="pm-status-chip ' + escapeHtml(row.chipClass) + '">' + escapeHtml(row.chip) + '</span></div>';
        }).join('');
    }

    function fullProjectActivity(project, activity, comments, discussionsEnabled) {
        comments = Array.isArray(comments) ? comments : [];
        activity = Array.isArray(activity) ? activity : [];
        discussionsEnabled = discussionsEnabled !== false;
        var canPostDiscussion = discussionsEnabled && projectHasPermission(project, 'discussions.post');
        var decisions = comments.filter(function (item) { return String(item.comment_type || '').toLowerCase() === 'decision'; }).length;
        var blockers = comments.filter(function (item) { return String(item.comment_type || '').toLowerCase() === 'blocker'; }).length;
        var updates = comments.filter(function (item) { return String(item.comment_type || '').toLowerCase() === 'update'; }).length;
        return '' +
            '<div class="pm-communication-shell" data-pm-project-communication data-project-id="' + escapeHtml(project.id || '') + '">' +
                '<div class="pm-communication-summary' + (discussionsEnabled ? '' : ' pm-communication-summary-activity-only') + '">' +
                    (discussionsEnabled ? '<div class="pm-communication-stat"><span>Discussion</span><strong>' + comments.length + '</strong></div><div class="pm-communication-stat"><span>Updates</span><strong>' + updates + '</strong></div><div class="pm-communication-stat"><span>Decisions</span><strong>' + decisions + '</strong></div><div class="pm-communication-stat"><span>Blocker notes</span><strong>' + blockers + '</strong></div>' : '') +
                    '<div class="pm-communication-stat"><span>Total feed events</span><strong>' + (activity.length + comments.length) + '</strong></div>' +
                '</div>' +
                '<div class="pm-communication-grid' + (discussionsEnabled ? '' : ' pm-communication-grid-activity-only') + '">' +
                    (discussionsEnabled ? '<section class="pm-ui-panel pm-discussion-panel">' +
                        '<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project discussion</h3><p class="pm-ui-panel-note">Updates, decisions, blockers and questions stay attached to this project.</p></div>' + (canPostDiscussion ? '<button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-project-comment" data-project-id="' + escapeHtml(project.id || '') + '"><i data-lucide="message-square-plus"></i> Expanded editor</button>' : '') + '</div>' +
                        (canPostDiscussion ? '<div class="pm-discussion-composer" data-pm-project-discussion-composer>' +
                            '<div class="pm-discussion-composer-head"><select data-pm-discussion-type aria-label="Discussion type">' + commentTypeOptions('update') + '</select><span>Visible to active project members</span></div>' +
                            '<textarea rows="4" maxlength="8000" data-pm-discussion-body placeholder="Post a project update, decision, blocker, question, or team note"></textarea>' +
                            '<div class="pm-discussion-composer-actions"><span class="pm-ui-panel-note">Use Meetings for formal minutes; use discussion for execution communication.</span><button class="pm-btn pm-btn-primary" type="button" data-pm-action="project-comment-inline-save"><i data-lucide="send"></i> Post</button></div>' +
                        '</div>' : '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="eye"></i><span>You can view project discussion, but you do not have permission to post.</span></div>') +
                        '<div class="pm-discussion-list">' + projectDiscussionRows(comments, project.id || '') + '</div>' +
                    '</section>' : '') +
                    '<section class="pm-ui-panel pm-system-activity-panel">' +
                        '<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project feed</h3><p class="pm-ui-panel-note">One chronological stream combining project discussion and automatic PMS events.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="project-full-refresh"><i data-lucide="refresh-cw"></i> Refresh</button></div>' +
                        '<div class="pm-project-unified-feed">' + projectUnifiedFeedRows(activity, comments) + '</div>' +
                    '</section>' +
                '</div>' +
            '</div>';
    }

    function fullProjectSettings(project, meta) {
        var members = Array.isArray(project._members) ? project._members : [];
        var config = project.configuration && typeof project.configuration === 'object' ? project.configuration : {};
        var canEdit = projectHasPermission(project, 'project.edit') || projectHasPermission(project, 'project.settings');
        var canTransfer = projectHasPermission(project, 'project.owner.transfer');
        var canManageCustomFields = projectHasPermission(project, 'project.settings');
        var canArchive = projectHasPermission(project, 'project.archive');
        var ownerOptions = members.filter(function (member) { return member && member.user_id && String(member.status || 'active').toLowerCase() !== 'removed'; }).map(function (member) {
            var selected = String(member.user_id || '') === String(project.ownerUserId || '') ? ' selected' : '';
            return '<option value=\"' + escapeHtml(member.user_id || '') + '\" data-owner-name=\"' + escapeHtml(member.display_name || '') + '\" data-owner-people-id=\"' + escapeHtml(member.people_id || '') + '\"' + selected + '>' + escapeHtml(member.display_name || 'Project Member') + ' · ' + escapeHtml(member.role_name || 'Member') + '</option>';
        }).join('');
        if (!ownerOptions) ownerOptions = '<option value=\"\">No assignable project members</option>';
        var lines = function (items) { return escapeHtml((Array.isArray(items) ? items : []).join('\n')); };
        var sourcePreset = config.source_preset_name || project.template || 'General Project';
        var flags = config.feature_flags && typeof config.feature_flags === 'object' ? config.feature_flags : {};
        var statuses = Array.isArray(project._projectStatuses) && project._projectStatuses.length ? project._projectStatuses.slice() : ['Draft','Planned','Active','On Hold','At Risk','Delayed','Completed','Cancelled'];
        if (project.status && !statuses.some(function(v){ return String(v).toLowerCase() === String(project.status).toLowerCase(); })) statuses.push(project.status);
        var statusOptions = statuses.map(function (status) { return '<option' + selectedOption(project.status, status) + '>' + escapeHtml(status) + '</option>'; }).join('');
        var disabled = canEdit ? '' : ' disabled';
        var ownerDisabled = canTransfer ? '' : ' disabled';
        var capabilityControls = '<div class="pm-project-capability-grid">' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="milestones"' + (projectFeatureEnabled(meta, 'milestones', true) ? ' checked' : '') + disabled + '><span><strong>Milestones</strong><small>Show project milestone planning and delivery checkpoints.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="meetings"' + (projectFeatureEnabled(meta, 'meetings', true) ? ' checked' : '') + disabled + '><span><strong>Meetings</strong><small>Enable project meetings, minutes, decisions, and actions.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="timesheets"' + (projectFeatureEnabled(meta, 'timesheets', true) ? ' checked' : '') + disabled + '><span><strong>Timesheets</strong><small>Allow project time logging and review workflows.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="documents"' + (projectFeatureEnabled(meta, 'documents', true) ? ' checked' : '') + disabled + '><span><strong>Documents</strong><small>Enable project files, versions, and linked attachments.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="project_discussions"' + (projectFeatureEnabled(meta, 'project_discussions', true) ? ' checked' : '') + disabled + '><span><strong>Project Discussions</strong><small>Enable project updates, questions, decisions, and blocker discussions.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="agile_scrum"' + (flags.agile_scrum ? ' checked' : '') + disabled + '><span><strong>Agile / Scrum</strong><small>Enable Epics, Product Backlog, Sprints, Story Points and Agile ceremonies.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="releases"' + (flags.releases ? ' checked' : '') + disabled + '><span><strong>Release Management</strong><small>Plan versions/releases and group completed work into a release.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="bugs"' + (flags.bugs ? ' checked' : '') + disabled + '><span><strong>Bug work type</strong><small>Allow Bug as a project work type.</small></span></label>' +
            '<label class="pm-check-row"><input type="checkbox" data-project-config-feature="story_points"' + (flags.story_points ? ' checked' : '') + disabled + '><span><strong>Story Points</strong><small>Allow relative point estimation on work items.</small></span></label>' +
        '</div>' ;
        var archiveAction = canArchive && ['completed','cancelled'].indexOf(String(project.status || '').toLowerCase()) !== -1 ? '<button class=\"pm-btn pm-btn-danger\" type=\"button\" data-pm-action=\"project-archive\"><i data-lucide=\"archive\"></i> Archive Project</button>' : '';
        return '<div class=\"pm-project-full-grid\">' +
            '<div class=\"pm-ui-panel\"><div class=\"pm-ui-panel-head\"><div><h3 class=\"pm-ui-panel-title\">Project settings</h3><p class=\"pm-ui-panel-note\">Edit project identity, dates and lifecycle. Completion is validated against open project work.</p></div></div><div class=\"pm-ui-panel-body\"><div class=\"pm-drawer-grid-2\"><div class=\"pm-field\"><label>Project Name</label><input type=\"text\" maxlength=\"180\" value=\"' + escapeHtml(project.title || '') + '\" data-project-full-title' + disabled + '></div><div class=\"pm-field\"><label>Project Code</label><input type=\"text\" value=\"' + escapeHtml(project.code || '') + '\" disabled><small class=\"pm-field-hint\">Project code is immutable after creation.</small></div><div class=\"pm-field pm-field-full\"><label>Summary</label><textarea rows=\"3\" data-project-full-summary' + disabled + '>' + escapeHtml(project.summary || '') + '</textarea></div><div class=\"pm-field\"><label>Start Date</label><input type=\"date\" value=\"' + escapeHtml(project.startDate || '') + '\" data-project-full-start' + disabled + '></div><div class=\"pm-field\"><label>Due Date</label><input type=\"date\" value=\"' + escapeHtml(project.dueDate || '') + '\" data-project-full-due' + disabled + '></div></div><div class=\"pm-drawer-grid-3\"><div class=\"pm-field\"><label>Status</label><select data-project-full-status' + disabled + '>' + statusOptions + '</select></div><div class=\"pm-field\"><label>Health</label><select data-project-full-health' + disabled + '><option' + selectedOption(project.health, 'Healthy') + '>Healthy</option><option' + selectedOption(project.health, 'Watch') + '>Watch</option><option' + selectedOption(project.health, 'At Risk') + '>At Risk</option><option' + selectedOption(project.health, 'Blocked') + '>Blocked</option><option' + selectedOption(project.health, 'Delayed') + '>Delayed</option></select></div><div class=\"pm-field\"><label>Priority</label><select data-project-full-priority' + disabled + '><option' + selectedOption(project.priority, 'Critical') + '>Critical</option><option' + selectedOption(project.priority, 'High') + '>High</option><option' + selectedOption(project.priority, 'Normal') + '>Normal</option><option' + selectedOption(project.priority, 'Low') + '>Low</option></select></div><div class=\"pm-field\"><label>Progress %</label><input type=\"number\" min=\"0\" max=\"100\" value=\"' + escapeHtml(project.progress) + '\" data-project-full-progress' + disabled + '></div><div class=\"pm-field pm-field-full\"><label>Project Owner</label><select data-project-full-owner' + ownerDisabled + '>' + ownerOptions + '</select><small class=\"pm-field-hint\">Ownership transfer requires explicit permission and the new owner must already be an active project member.</small></div></div>' + customFieldsSectionHtml(project._customFields || {}, !canEdit, { title: 'Project custom fields' }) + '<div class=\"pm-actions\">' + (canEdit || canTransfer ? '<button class=\"pm-btn pm-btn-primary\" type=\"button\" data-pm-action=\"project-full-save-settings\"><i data-lucide=\"save\"></i> Save Project Settings</button>' : '') + archiveAction + '</div></div></div>' +
            '<div class=\"pm-ui-panel\"><div class=\"pm-ui-panel-head\"><div><h3 class=\"pm-ui-panel-title\">Project configuration</h3><p class=\"pm-ui-panel-note\">This project owns its configuration. Changing the company preset later will not rewrite this project.</p></div><span class=\"pm-status-chip pm-status-info\">Started from ' + escapeHtml(sourcePreset) + '</span></div><div class=\"pm-ui-panel-body\"><div class=\"pm-field\"><label>Workflow columns</label><textarea rows=\"6\" data-project-config-workflow' + disabled + '>' + lines(config.workflow_columns || meta.board) + '</textarea><small class=\"pm-field-hint\">One workflow stage per line.</small></div><div class=\"pm-field\"><label>Work item types</label><textarea rows=\"6\" data-project-config-types' + disabled + '>' + lines(config.work_item_types || meta.workTypes) + '</textarea></div><div class=\"pm-field\"><label>Meeting types</label><textarea rows=\"5\" data-project-config-meetings' + disabled + '>' + lines(config.meeting_types || meta.meetingTypes) + '</textarea></div><div class=\"pm-field\"><label>Optional project capabilities</label>' + capabilityControls + '</div><div class=\"pm-ui-note\"><strong>Configuration isolation</strong><span>These values belong only to this project. Saving them cannot change another project or the company preset.</span></div>' + (canEdit ? '<button class=\"pm-btn pm-btn-primary\" type=\"button\" data-pm-action=\"project-config-save\"><i data-lucide=\"settings-2\"></i> Save Project Configuration</button>' : '') + '</div></div>' +
            '<div class=\"pm-ui-panel\"><div class=\"pm-ui-panel-head\"><div><h3 class=\"pm-ui-panel-title\">Project-specific custom fields</h3><p class=\"pm-ui-panel-note\">Fields defined here apply only to this project. Company fields remain centrally managed in PMS Settings.</p></div>' + (canManageCustomFields ? '<button class=\"pm-btn pm-btn-soft\" type=\"button\" data-pm-action=\"project-custom-field-add\"><i data-lucide=\"plus\"></i> Add Project Field</button>' : '') + '</div><div class=\"pm-ui-panel-body\" data-project-custom-definitions><div class=\"pm-ui-note\"><span>Loading project-specific field definitions…</span></div></div></div>' +
        '</div>';
    }

    function selectedOption(current, value) {
        return String(current || '').toLowerCase() === String(value || '').toLowerCase() ? ' selected' : '';
    }

    function fullWorkRows(items) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="list-checks"></i><strong>No priority work yet.</strong><span>Create work items to start execution.</span></div>';
        }
        return items.map(function (item) {
            return '<button class="pm-ui-row pm-ui-row-button" type="button" data-pm-action="open-work-item-detail" data-work-id="' + escapeHtml(item.id || '') + '" data-work-title="' + escapeHtml(item.title || '') + '" data-work-code="' + escapeHtml(item.code || '') + '" data-work-project="' + escapeHtml(item.project || '') + '" data-work-project-id="' + escapeHtml(item.projectId || item.project_id || '') + '" data-work-type="' + escapeHtml(item.type || item.work_type || 'Task') + '" data-work-status="' + escapeHtml(item.status || '') + '" data-work-priority="' + escapeHtml(item.priority || '') + '" data-work-owner="' + escapeHtml(item.owner || item.owner_name || '') + '"><span class="pm-ui-dot ' + (String(item.priority || '').toLowerCase() === 'critical' ? 'red' : 'cyan') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.title || 'Work item') + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.code || '') + ' · ' + (item.status || 'To Do') + ' · ' + (item.owner || item.owner_name || 'Unassigned')) + '</div></div><span class="pm-status-chip ' + statusChipClass(item.priority || item.status) + '">' + escapeHtml(item.priority || item.status || 'Normal') + '</span></button>';
        }).join('');
    }

    function fullMilestoneRows(milestones, project) {
        milestones = Array.isArray(milestones) ? milestones : [];
        if (!milestones.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="flag"></i><strong>No milestones yet.</strong><span>Add a milestone to set the first checkpoint.</span></div>';
        }
        return milestones.map(function (item) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.title || item.milestone_title || 'Milestone') + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.status || 'planned') + ' · Due ' + (item.due || item.due_date || 'not set')) + '</div></div><span class="pm-status-chip ' + statusChipClass(item.status || 'Planned') + '">' + escapeHtml(item.status || 'Planned') + '</span></div>';
        }).join('');
    }

    function discussionTypeMeta(type) {
        type = String(type || 'comment').toLowerCase();
        var map = {
            comment: { label: 'Comment', icon: 'message-square', cls: '' },
            update: { label: 'Update', icon: 'radio', cls: 'pm-status-info' },
            decision: { label: 'Decision', icon: 'badge-check', cls: 'pm-status-active' },
            blocker: { label: 'Blocker', icon: 'octagon-alert', cls: 'pm-status-warning' },
            question: { label: 'Question', icon: 'circle-help', cls: 'pm-status-pending' }
        };
        return map[type] || map.comment;
    }

    function projectDiscussionRows(comments, projectId) {
        comments = Array.isArray(comments) ? comments : [];
        if (!comments.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="messages-square"></i><strong>No project discussion yet.</strong><span>Post the first update, decision, blocker, or question for this project.</span></div>';
        }
        var byParent = {};
        comments.forEach(function (item) {
            var parent = item.parent_comment_id ? String(item.parent_comment_id) : 'root';
            if (!byParent[parent]) byParent[parent] = [];
            byParent[parent].push(item);
        });
        var roots = (byParent.root || []).slice().reverse();
        function renderNode(item, depth) {
            depth = depth || 0;
            var meta = discussionTypeMeta(item.comment_type);
            var canEdit = Number(item.can_edit || 0) === 1;
            var canDelete = Number(item.can_delete || 0) === 1;
            var canReply = Number(item.can_reply || 0) === 1;
            var canResolve = Number(item.can_resolve || 0) === 1;
            var resolved = Number(item.is_resolved || 0) === 1;
            var actions = (canReply ? '<button class="pm-link-btn" type="button" data-pm-action="project-comment-reply"><i data-lucide="reply"></i> Reply</button>' : '') +
                (canEdit ? '<button class="pm-link-btn" type="button" data-pm-action="project-comment-edit"><i data-lucide="pencil"></i> Edit</button>' : '') +
                (canDelete ? '<button class="pm-link-btn pm-link-danger" type="button" data-pm-action="project-comment-delete"><i data-lucide="trash-2"></i> Remove</button>' : '') +
                (canResolve && !depth ? '<button class="pm-link-btn" type="button" data-pm-action="' + (resolved ? 'project-thread-reopen' : 'project-thread-resolve') + '"><i data-lucide="' + (resolved ? 'rotate-ccw' : 'check-circle-2') + '"></i> ' + (resolved ? 'Reopen' : 'Resolve') + '</button>' : '');
            var children = byParent[String(item.id || '')] || [];
            var childHtml = depth < 3 ? children.map(function (child) { return renderNode(child, depth + 1); }).join('') : '';
            return '<article class="pm-discussion-card' + (depth ? ' pm-discussion-reply' : '') + (resolved && !depth ? ' pm-is-resolved' : '') + '" data-pm-discussion-id="' + escapeHtml(item.id || '') + '" data-project-id="' + escapeHtml(projectId || item.project_id || '') + '" data-comment-type="' + escapeHtml(item.comment_type || 'comment') + '" data-comment-body="' + escapeHtml(item.body || '') + '">' +
                '<div class="pm-discussion-card-head"><div class="pm-discussion-author"><span class="pm-discussion-avatar">' + escapeHtml(String(item.created_by_name || 'P').charAt(0).toUpperCase()) + '</span><div><strong>' + escapeHtml(item.created_by_name || 'Project Member') + '</strong><span>' + escapeHtml(item.created_at || '') + (item.is_edited ? ' · edited' : '') + '</span></div></div><div class="pm-ui-chip-row"><span class="pm-status-chip ' + meta.cls + '"><i data-lucide="' + meta.icon + '"></i> ' + meta.label + '</span>' + (resolved && !depth ? '<span class="pm-status-chip pm-status-active"><i data-lucide="check-circle-2"></i> Resolved</span>' : '') + '</div></div>' +
                '<div class="pm-discussion-body">' + escapeHtml(item.body || '').replace(/\n/g, '<br>') + '</div>' +
                '<div class="pm-discussion-actions">' + actions + '</div>' +
                (childHtml ? '<div class="pm-discussion-replies">' + childHtml + '</div>' : '') +
            '</article>';
        }
        return roots.map(function (item) { return renderNode(item, 0); }).join('');
    }

    function projectDrawerCommunicationRows(project, comments, activity) {
        comments = Array.isArray(comments) ? comments : [];
        activity = Array.isArray(activity) ? activity : [];
        var rows = comments.slice(-4).reverse().map(function (item) {
            var meta = discussionTypeMeta(item.comment_type);
            return '<div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.body || meta.label) + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.created_by_name || 'Project Member') + ' · ' + (item.created_at || 'recently')) + '</div></div><span class="pm-status-chip ' + meta.cls + '">' + meta.label + '</span></div>';
        });
        activity.slice(0, Math.max(0, 6 - rows.length)).forEach(function (item) {
            rows.push('<div class="pm-ui-row"><span class="pm-ui-dot green"></span><div><div class="pm-ui-row-title">' + escapeHtml(item.message || item.action_key || 'Activity') + '</div><div class="pm-ui-row-sub">' + escapeHtml((item.actor_name || 'PMS') + ' · ' + (item.created_at || 'recently')) + '</div></div></div>');
        });
        if (!rows.length) {
            return '<div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">No communication yet</div><div class="pm-ui-row-sub">Project discussion and execution activity will appear here.</div></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="add-project-comment" data-project-id="' + escapeHtml(project.id || '') + '">Comment</button></div>';
        }
        return rows.join('');
    }

    function projectCustomDefinitionsHtml(fields, canEdit) {
        fields = Array.isArray(fields) ? fields : [];
        if (!fields.length) return '<div class="pm-ui-note"><span>No project-specific custom fields yet. Company fields still apply automatically.</span></div>';
        return '<div class="pm-ui-scroll-list">' + fields.map(function (field) {
            var active = Number(field.is_active == null ? 1 : field.is_active) === 1 && !field.archived;
            return '<div class="pm-ui-row"><span class="pm-ui-dot ' + (active ? 'green' : 'orange') + '"></span><div><div class="pm-ui-row-title">' + escapeHtml(field.label || field.field_key || 'Custom field') + '</div><div class="pm-ui-row-sub">' + escapeHtml(String(field.entity_type || '').replace(/_/g, ' ')) + ' · ' + escapeHtml(String(field.field_type || field.type || 'text').replace(/_/g, ' ')) + ' · ' + (Number(field.is_required || field.required || 0) === 1 ? 'Required' : 'Optional') + '</div></div><span class="pm-status-chip ' + (active ? 'pm-status-active' : '') + '">' + (active ? 'Active' : 'Archived') + '</span>' + (canEdit && active ? '<div class="pm-ui-chip-row"><button class="pm-btn pm-btn-soft" type="button" data-pm-action="project-custom-field-edit" data-custom-field-id="' + escapeHtml(field.id || '') + '"><i data-lucide="pencil"></i> Edit</button><button class="pm-btn pm-btn-soft" type="button" data-pm-action="project-custom-field-archive" data-custom-field-id="' + escapeHtml(field.id || '') + '"><i data-lucide="archive"></i> Archive</button></div>' : '') + '</div>';
        }).join('') + '</div><div class="pm-ui-note"><span>Archived definitions remain visible here and any existing entity values are retained.</span></div>';
    }

    function hydrateProjectCustomFieldDefinitions(root, project) {
        root = root || qs('[data-pm-project-full-page]');
        var host = root ? qs('[data-project-custom-definitions]', root) : null;
        if (!host || !project || !project.id) return Promise.resolve();
        var canEdit = projectHasPermission(project, 'project.settings');
        return apiGet('custom-fields?project_id=' + encodeURIComponent(project.id) + '&include_archived=1').then(function (data) {
            var fields = (Array.isArray(data && data.fields) ? data.fields : []).filter(function (field) { return String(field.project_id || '0') === String(project.id); });
            root._pmsProjectCustomDefinitions = fields;
            root._pmsProjectCustomFieldLookup = data && data.lookup ? data.lookup : {};
            host.innerHTML = projectCustomDefinitionsHtml(fields, canEdit);
            initLucide();
            return fields;
        }).catch(function (error) {
            host.innerHTML = '<div class="pm-ui-note"><strong>Custom-field definitions unavailable</strong><span>' + escapeHtml(error.message || 'Unable to load project-specific custom fields.') + '</span></div>';
        });
    }

    function openProjectCustomFieldDefinition(source, existingField) {
        var root = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
        var project = root && root._pmsProjectData ? root._pmsProjectData : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!root || !projectId) return showToast('Project unavailable', 'Open a saved project before managing project-specific custom fields.', 'danger');
        var field = existingField || {};
        var editing = !!field.id;
        var type = field.field_type || field.type || 'text';
        var entity = field.entity_type || 'work_item';
        var types = [['text','Text'],['textarea','Long text'],['number','Number'],['decimal','Decimal'],['date','Date'],['datetime','Date & time'],['boolean','Yes / No'],['select','Single select'],['multi_select','Multi-select'],['user','ERP user'],['team','Team'],['url','URL'],['email','Email']];
        function opt(value, text, selected) { return '<option value="' + escapeHtml(value) + '"' + (String(value) === String(selected) ? ' selected' : '') + '>' + escapeHtml(text) + '</option>'; }
        var body = '<div class="pm-drawer-form" data-project-custom-field-form>' +
            '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Applies to</label><select data-pcf-entity' + (editing ? ' disabled' : '') + '>' + opt('project','Project',entity) + opt('work_item','Work Item',entity) + '</select></div><div class="pm-field"><label>Field type</label><select data-pcf-type' + (editing ? ' disabled' : '') + '>' + types.map(function (item) { return opt(item[0],item[1],type); }).join('') + '</select></div></div>' +
            '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Label *</label><input maxlength="120" value="' + escapeHtml(field.label || '') + '" data-pcf-label></div><div class="pm-field"><label>Key *</label><input maxlength="80" value="' + escapeHtml(field.field_key || field.key || '') + '" data-pcf-key' + (editing ? ' disabled' : '') + '><small class="pm-field-hint">Stable API key; cannot change after creation.</small></div></div>' +
            '<div class="pm-field"><label>Help text</label><input maxlength="255" value="' + escapeHtml(field.help_text || '') + '" data-pcf-help></div>' +
            '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Display order</label><input type="number" min="0" max="10000" value="' + escapeHtml(field.sort_order == null ? 100 : field.sort_order) + '" data-pcf-sort></div><div class="pm-field"><label>Default value</label><input value="' + escapeHtml(customFieldDefinitionDefaultText(field)) + '" data-pcf-default><small class="pm-field-hint">Optional. For user/team fields leave blank unless you know the ERP user/Team id.</small></div></div>' +
            '<div class="pm-field" data-pcf-options-wrap><label>Options</label><textarea rows="5" data-pcf-options placeholder="One option per line">' + escapeHtml(customFieldDefinitionOptionsText(field)) + '</textarea><small class="pm-field-hint">Used only by Single select / Multi-select. Options already used by saved records cannot be removed.</small></div>' +
            '<label class="pm-check-row"><input type="checkbox" data-pcf-required' + (Number(field.is_required || field.required || 0) === 1 ? ' checked' : '') + '><span><strong>Required</strong><small>Project/Work Item saves are rejected until a value exists.</small></span></label>' +
            '<div class="pm-actions"><button class="pm-btn pm-btn-primary" type="button" data-pm-action="project-custom-field-save"><i data-lucide="save"></i> ' + (editing ? 'Save Field' : 'Create Field') + '</button></div>' +
        '</div>';
        openDrawer(editing ? 'Edit Project Custom Field' : 'Add Project Custom Field', body);
        var form = qs('[data-project-custom-field-form]', drawer || document);
        if (!form) return;
        form._pmsProjectRoot = root;
        form._pmsEditingField = field;
        function toggleOptions() { var currentType = (qs('[data-pcf-type]', form) || {}).value || type; var wrap = qs('[data-pcf-options-wrap]', form); if (wrap) wrap.hidden = ['select','multi_select'].indexOf(currentType) === -1; }
        toggleOptions();
        var typeNode = qs('[data-pcf-type]', form); if (typeNode && !editing) typeNode.addEventListener('change', toggleOptions);
        initLucide();
    }

    function saveProjectCustomFieldDefinition(source) {
        var form = source ? source.closest('[data-project-custom-field-form]') : null;
        var root = form && form._pmsProjectRoot ? form._pmsProjectRoot : qs('[data-pm-project-full-page]');
        var field = form && form._pmsEditingField ? form._pmsEditingField : {};
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!form || !projectId) return showToast('Custom field not saved', 'Project custom-field form is unavailable.', 'danger');
        var label = String((qs('[data-pcf-label]', form) || {}).value || '').trim();
        var key = String((qs('[data-pcf-key]', form) || {}).value || '').trim().toLowerCase().replace(/[^a-z0-9_]+/g, '_').replace(/^_+|_+$/g, '');
        var type = String((qs('[data-pcf-type]', form) || {}).value || field.field_type || 'text');
        if (!label || !key) return showToast('Field details required', 'Label and key are required.', 'warning');
        var defaultValue = (qs('[data-pcf-default]', form) || {}).value || '';
        if (type === 'multi_select') defaultValue = String(defaultValue || '').split(/\s*,\s*/).filter(Boolean);
        else if (type === 'boolean' && defaultValue !== '') { if (/^(1|true|yes|on)$/i.test(defaultValue)) defaultValue = 1; else if (/^(0|false|no|off)$/i.test(defaultValue)) defaultValue = 0; }
        var payload = {
            project_id: Number(projectId), entity_type: (qs('[data-pcf-entity]', form) || {}).value || field.entity_type || 'work_item', field_key: key, label: label,
            field_type: type, help_text: (qs('[data-pcf-help]', form) || {}).value || '', sort_order: Number((qs('[data-pcf-sort]', form) || {}).value || 100),
            is_required: (qs('[data-pcf-required]', form) || {}).checked ? 1 : 0, default_value: defaultValue,
            options: String((qs('[data-pcf-options]', form) || {}).value || '').split(/\r?\n/).map(function (value) { return value.trim(); }).filter(Boolean)
        };
        source.disabled = true;
        apiPost(field.id ? 'custom-fields/update/' + encodeURIComponent(field.id) : 'custom-fields/store', payload).then(function () {
            closeDrawer();
            showToast(field.id ? 'Custom field updated' : 'Custom field created', label + ' is ready to use.', 'success');
            loadFullProjectPage(projectId, 'settings');
        }).catch(function (error) {
            source.disabled = false;
            showToast('Custom field not saved', error.message || 'Unable to save project custom field.', 'danger');
        });
    }

    function archiveProjectCustomFieldDefinition(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : null;
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        var fieldId = source ? source.getAttribute('data-custom-field-id') : '';
        var fields = root && Array.isArray(root._pmsProjectCustomDefinitions) ? root._pmsProjectCustomDefinitions : [];
        var field = fields.find(function (item) { return String(item.id || '') === String(fieldId || ''); });
        if (!projectId || !fieldId || !field) return;
        if (!window.confirm('Archive custom field "' + (field.label || field.field_key || 'Field') + '"? Existing values will be retained.')) return;
        source.disabled = true;
        apiPost('custom-fields/archive/' + encodeURIComponent(fieldId), {}).then(function () {
            showToast('Custom field archived', 'Existing values were retained.', 'success');
            loadFullProjectPage(projectId, 'settings');
        }).catch(function (error) {
            source.disabled = false;
            showToast('Custom field not archived', error.message || 'Unable to archive custom field.', 'danger');
        });
    }

    function activityIcon(actionKey, objectType) {
        actionKey = String(actionKey || '').toLowerCase();
        objectType = String(objectType || '').toLowerCase();
        if (actionKey.indexOf('moved') !== -1) return 'move-right';
        if (actionKey.indexOf('document') !== -1) return 'file-text';
        if (actionKey.indexOf('meeting') !== -1) return 'calendar-days';
        if (actionKey.indexOf('timesheet') !== -1) return 'timer';
        if (actionKey.indexOf('milestone') !== -1) return 'flag';
        if (actionKey.indexOf('member') !== -1 || objectType === 'project_member') return 'user-round';
        if (actionKey.indexOf('comment') !== -1 || actionKey.indexOf('posted') !== -1) return 'message-square';
        if (objectType === 'work_item') return 'list-checks';
        return 'activity';
    }

    function fullActivityRows(activity) {
        activity = Array.isArray(activity) ? activity : [];
        if (!activity.length) {
            return '<div class="pm-project-empty-hint"><i data-lucide="activity"></i><strong>No activity yet.</strong><span>Project changes, member updates, comments, and status movements will appear here.</span></div>';
        }
        return activity.map(function (item) {
            var objectLabel = String(item.object_type || 'project').replace(/_/g, ' ');
            return '<div class="pm-activity-entry"><span class="pm-activity-icon"><i data-lucide="' + activityIcon(item.action_key, item.object_type) + '"></i></span><div class="pm-activity-copy"><strong>' + escapeHtml(item.message || item.action_key || 'Activity') + '</strong><span>' + escapeHtml((item.actor_name || 'PMS') + ' · ' + objectLabel + ' · ' + (item.created_at || 'recently')) + '</span></div></div>';
        }).join('');
    }

    function saveFullProjectSettings(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!projectId) return showToast('Project not found', 'Unable to save settings without a project id.', 'danger');
        var ownerSelect = qs('[data-project-full-owner]', root);
        var ownerOption = ownerSelect && ownerSelect.options ? ownerSelect.options[ownerSelect.selectedIndex] : null;
        var title = String((qs('[data-project-full-title]', root) || {}).value || '').trim();
        var startDate = (qs('[data-project-full-start]', root) || {}).value || '';
        var dueDate = (qs('[data-project-full-due]', root) || {}).value || '';
        if (!title) return showToast('Project name required', 'Project name cannot be blank.', 'warning');
        if (startDate && dueDate && dueDate < startDate) return showToast('Check project dates', 'Due Date cannot be before Start Date.', 'warning');
        var payload = { title:title, summary:(qs('[data-project-full-summary]', root)||{}).value||'', start_date:startDate, due_date:dueDate, status:(qs('[data-project-full-status]', root)||{}).value||'', health:(qs('[data-project-full-health]', root)||{}).value||'', priority:(qs('[data-project-full-priority]', root)||{}).value||'', progress:(qs('[data-project-full-progress]', root)||{}).value||0, custom_fields:collectCustomFieldValues(root) };
        if (ownerSelect && !ownerSelect.disabled && ownerSelect.value && ownerOption) { payload.owner_user_id=ownerSelect.value; payload.owner_people_id=ownerOption.getAttribute('data-owner-people-id')||''; payload.owner_name=ownerOption.getAttribute('data-owner-name')||ownerOption.textContent||''; }
        var originalStatus=String(root.getAttribute('data-project-current-status')||'').toLowerCase();
        if (String(payload.status||'').toLowerCase()==='cancelled' && originalStatus!=='cancelled') { var reason=window.prompt('Cancellation reason (required):',''); if(reason===null)return; reason=String(reason||'').trim(); if(reason.length<3)return showToast('Cancellation reason required','Add a short reason before cancelling the project.','warning'); payload.lifecycle_note=reason; }
        source.disabled=true;
        apiPost('projects/update/'+encodeURIComponent(projectId),payload).then(function(){source.disabled=false;showToast('Project updated','Project details and lifecycle were saved.','success');loadFullProjectPage(projectId,'settings');}).catch(function(error){source.disabled=false;showToast('Project update failed',error.message||'Unable to save project settings.','danger');});
    }

    function archiveProjectFromWorkspace(source) {
        var root=source?source.closest('[data-pm-project-full-page]'):qs('[data-pm-project-full-page]'); var projectId=root?root.getAttribute('data-project-detail-id'):''; if(!projectId)return;
        var reason=window.prompt('Archive reason (required). Archived projects leave the active PMS workspace:','Project closed and retained for audit/history.'); if(reason===null)return; reason=String(reason||'').trim(); if(reason.length<3)return showToast('Archive reason required','Add a short archive reason.','warning'); if(!window.confirm('Archive this project? It will be removed from active project lists.'))return;
        source.disabled=true; apiPost('projects/archive/'+encodeURIComponent(projectId),{reason:reason}).then(function(){showToast('Project archived','The project was removed from the active workspace.','success');window.location.href=(context.baseUrl||'').replace(/\/$/,'')+'#projects';}).catch(function(error){source.disabled=false;showToast('Project not archived',error.message||'Unable to archive project.','danger');});
    }

    function projectConfigLines(root, selector) {
        var node = qs(selector, root);
        return String(node && node.value || '').split(/\r?\n/).map(function (value) { return value.trim(); }).filter(Boolean);
    }

    function projectConfigFeatureFlags(root) {
        var flags = {};
        qsa('[data-project-config-feature]', root).forEach(function (node) { flags[node.getAttribute('data-project-config-feature')] = !!node.checked; });
        return flags;
    }

    function saveProjectConfiguration(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!projectId) return showToast('Project not found', 'Unable to save project configuration.', 'danger');
        var payload = {
            workflow_columns: projectConfigLines(root, '[data-project-config-workflow]'),
            work_item_types: projectConfigLines(root, '[data-project-config-types]'),
            meeting_types: projectConfigLines(root, '[data-project-config-meetings]'),
            feature_flags: projectConfigFeatureFlags(root)
        };
        if (payload.workflow_columns.length < 2 || !payload.work_item_types.length || !payload.meeting_types.length) {
            return showToast('Configuration incomplete', 'Keep at least two workflow columns and one work/meeting type.', 'warning');
        }
        source.disabled = true;
        apiPost('projects/' + encodeURIComponent(projectId) + '/configuration/save', payload)
            .then(function () {
                source.disabled = false;
                showToast('Project configuration saved', 'This project now uses its own workflow configuration.', 'success');
                loadFullProjectPage(projectId, 'settings');
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Configuration not saved', error.message || 'Unable to save project configuration.', 'danger');
            });
    }

    function planTextareaList(root, selector) {
        var node = qs(selector, root);
        if (!node) {
            return [];
        }
        return String(node.value || '').split(/\r?\n/).map(function (item) {
            return item.trim();
        }).filter(function (item) {
            return item !== '';
        });
    }

    function saveProjectPlan(source) {
        var root = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
        var projectId = root ? root.getAttribute('data-project-detail-id') : '';
        if (!projectId) {
            showToast('Project not found', 'Unable to save plan without a project id.', 'danger');
            return;
        }
        var payload = {
            scope_summary: (qs('[data-project-plan-scope]', root) || {}).value || '',
            primary_goal: (qs('[data-project-plan-goal]', root) || {}).value || '',
            success_criteria: (qs('[data-project-plan-success]', root) || {}).value || '',
            review_cadence: (qs('[data-project-plan-cadence]', root) || {}).value || '',
            deliverables: planTextareaList(root, '[data-project-plan-deliverables]'),
            risks: planTextareaList(root, '[data-project-plan-risks]'),
            dependencies: planTextareaList(root, '[data-project-plan-dependencies]'),
            assumptions: planTextareaList(root, '[data-project-plan-assumptions]'),
            constraints: planTextareaList(root, '[data-project-plan-constraints]')
        };
        apiPost('projects/' + encodeURIComponent(projectId) + '/plan/save', payload)
            .then(function () {
                showToast('Project plan saved', 'Plan & Timeline was updated.', 'success');
                loadFullProjectPage(projectId, 'plan');
            })
            .catch(function (error) {
                showToast('Plan save failed', error.message || 'Unable to save project plan.', 'danger');
            });
    }

    function templatePreviewBody() {
        return '' +
            '<div class="pm-drawer-form"><div class="pm-ui-note"><strong>Universal PMS presets</strong><span>Presets only provide a starting workflow. Every project uses the same Projects, Work Items, Board, Milestones, Meetings, Timesheets, Documents, Activity and permission engines.</span></div><div class="pm-ui-cards">' +
                '<div class="pm-ui-template-card"><div class="pm-ui-template-title">General Project <span class="pm-status-chip">Universal</span></div><div class="pm-ui-template-features"><span class="pm-status-chip">Tasks</span><span class="pm-status-chip">Review</span><span class="pm-status-chip">Meetings</span><span class="pm-status-chip">Milestones</span></div></div>' +
                '<div class="pm-ui-template-card"><div class="pm-ui-template-title">Software / IT <span class="pm-status-chip pm-status-info">Preset</span></div><div class="pm-ui-template-features"><span class="pm-status-chip">Stories</span><span class="pm-status-chip">Bugs</span><span class="pm-status-chip">QA Review</span><span class="pm-status-chip">Story Points</span></div></div>' +
                '<div class="pm-ui-template-card"><div class="pm-ui-template-title">Manufacturing <span class="pm-status-chip pm-status-warning">Preset</span></div><div class="pm-ui-template-features"><span class="pm-status-chip">Production</span><span class="pm-status-chip">QC</span><span class="pm-status-chip">Rework</span></div></div>' +
                '<div class="pm-ui-template-card"><div class="pm-ui-template-title">Construction / Site <span class="pm-status-chip pm-status-active">Preset</span></div><div class="pm-ui-template-features"><span class="pm-status-chip">Site Work</span><span class="pm-status-chip">Inspection</span><span class="pm-status-chip">Approval</span></div></div>' +
                '<div class="pm-ui-template-card"><div class="pm-ui-template-title">Custom <span class="pm-status-chip">Configurable</span></div><div class="pm-ui-template-features"><span class="pm-status-chip">Workflow</span><span class="pm-status-chip">Work Types</span><span class="pm-status-chip">Meeting Types</span></div></div>' +
            '</div><div class="pm-ui-note"><span>Agile/Scrum is an optional capability pack on the same universal PMS. Epics, Product Backlog, Sprints and optional Release Management use the same Work Item, Board and Meeting engines.</span></div></div>';
    }

    function projectCardHtml(project) {
        var meta = projectRuntimeMeta(project);
        return '' +
            '<button class="pm-ui-template-card pm-project-card" type="button"' + projectDataAttributes(project) + '>' +
                '<div class="pm-project-card-top"><div><span class="pm-project-code">' + escapeHtml(project.code) + '</span><h3 class="pm-project-title">' + escapeHtml(project.title) + '</h3><p class="pm-project-owner">Owner: ' + escapeHtml(project.owner) + ' · Due ' + escapeHtml(project.due) + '</p></div><span class="pm-status-chip ' + statusChipClass(project.health) + '">' + escapeHtml(project.health) + '</span></div>' +
                '<div class="pm-project-card-meta"><span class="pm-status-chip pm-status-info">' + escapeHtml(project.template) + '</span><span class="pm-status-chip ' + statusChipClass(project.priority) + '">' + escapeHtml(project.priority) + '</span><span class="pm-status-chip ' + statusChipClass(project.status) + '">' + escapeHtml(project.status) + '</span></div>' +
                '<div class="pm-ui-progress" style="--pm-pct:' + escapeHtml(project.progress) + '%"><span></span></div>' +
                '<div class="pm-project-stats"><span>' + escapeHtml(project.open) + ' open</span><span>' + escapeHtml(project.blocked) + ' blocked</span><span>' + escapeHtml(project.members) + ' members</span></div>' +
                '<div class="pm-project-next"><span>Next milestone</span><strong>' + escapeHtml(project.next || 'None scheduled') + '</strong></div>' +
                '<div class="pm-ui-chip-row">' + featureChips(meta.features.slice(0, 4)) + '</div>' +
            '</button>';
    }

    function projectTableRowHtml(project) {
        return '' +
            '<tr' + projectDataAttributes(project) + '>' +
                '<td><div class="pm-ui-row-title">' + escapeHtml(project.title) + '</div><div class="pm-ui-row-sub">' + escapeHtml(project.code) + ' · ' + escapeHtml(project.summary) + '</div></td>' +
                '<td><span class="pm-status-chip pm-status-info">' + escapeHtml(project.template) + '</span></td>' +
                '<td>' + escapeHtml(project.status) + '</td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(project.health) + '">' + escapeHtml(project.health) + '</span></td>' +
                '<td><span class="pm-status-chip ' + statusChipClass(project.priority) + '">' + escapeHtml(project.priority) + '</span></td>' +
                '<td>' + escapeHtml(project.progress) + '%</td>' +
                '<td>' + escapeHtml(project.owner) + '</td>' +
                '<td>' + escapeHtml(project.due) + '</td>' +
            '</tr>';
    }

    function formatDateLabel(value, fallback) {
        if (!value) {
            return fallback || 'Not set';
        }
        var date = new Date(value + 'T00:00:00');
        if (Number.isNaN(date.getTime())) {
            return value;
        }
        return new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short' }).format(date);
    }

    function updateProjectCounts(root) {
        root = root || pageHost || document;
        var cards = qsa('[data-pm-project-cards] [data-project-title]', root);
        var visibleCards = cards.filter(function (item) { return !item.classList.contains('pm-ui-hidden') && !item.classList.contains('pm-is-hidden-by-search'); });
        var active = cards.filter(function (item) { return String(item.getAttribute('data-project-status') || '').toLowerCase() === 'active'; }).length;
        var blocked = cards.reduce(function (sum, item) { return sum + (parseInt(item.getAttribute('data-project-blocked') || '0', 10) || 0); }, 0);
        var today = new Date(); today.setHours(0, 0, 0, 0);
        var horizon = new Date(today.getTime() + (7 * 86400000));
        var dueSoon = cards.filter(function (item) {
            var status = String(item.getAttribute('data-project-status') || '').toLowerCase();
            if (['completed', 'cancelled', 'archived'].indexOf(status) !== -1) return false;
            var raw = item.getAttribute('data-project-due-date') || '';
            if (!raw) return false;
            var due = new Date(raw + 'T00:00:00');
            return !Number.isNaN(due.getTime()) && due >= today && due <= horizon;
        }).length;
        qsa('[data-pm-project-count]', root).forEach(function (node) { node.textContent = String(cards.length); });
        qsa('[data-pm-visible-project-count]', root).forEach(function (node) { node.textContent = String(visibleCards.length); });
        qsa('[data-pm-project-active-count]', root).forEach(function (node) { node.textContent = String(active); });
        qsa('[data-pm-project-blocked-count]', root).forEach(function (node) { node.textContent = String(blocked); });
        qsa('[data-pm-project-due-soon-count]', root).forEach(function (node) { node.textContent = String(dueSoon); });
        qsa('[data-pm-project-empty]', root).forEach(function (state) { state.hidden = cards.length > 0; });
        qsa('[data-pm-no-results]', root).forEach(function (state) { state.hidden = cards.length === 0 || visibleCards.length > 0; });
        var tableRows = qsa('[data-pm-project-table] [data-project-title]', root);
        var visibleRows = tableRows.filter(function (item) { return !item.classList.contains('pm-ui-hidden') && !item.classList.contains('pm-is-hidden-by-search'); });
        qsa('[data-pm-project-table-empty]', root).forEach(function (state) { state.hidden = tableRows.length > 0; });
        qsa('[data-pm-table-no-results]', root).forEach(function (state) { state.hidden = tableRows.length === 0 || visibleRows.length > 0; });
    }

    function createProjectFromWizard(source) {
        var wizard = source ? source.closest('[data-pm-wizard="new-project"]') : null;
        if (!wizard) {
            showToast('Unable to create project', 'New Project wizard is not available.', 'danger');
            return;
        }

        var titleNode = qs('[data-pm-new-project-name]', wizard);
        var codeNode = qs('[data-pm-new-project-code]', wizard);
        var priorityNode = qs('[data-pm-new-project-priority]', wizard);
        var startNode = qs('[data-pm-new-project-start]', wizard);
        var dueNode = qs('[data-pm-new-project-due]', wizard);
        var summaryNode = qs('[data-pm-new-project-summary]', wizard);
        var owner = selectedWizardPerson(qs('[data-pm-new-project-owner]', wizard));
        var manager = selectedWizardPerson(qs('[data-pm-new-project-manager]', wizard));
        var reviewer = selectedWizardPerson(qs('[data-pm-new-project-reviewer]', wizard));
        var contributors = selectedWizardPeople(qs('[data-pm-new-project-contributors]', wizard));
        var title = titleNode ? titleNode.value.trim() : '';
        var startDate = startNode ? startNode.value : '';
        var dueDate = dueNode ? dueNode.value : '';

        if (!title) {
            showToast('Project name required', 'Enter a project name before creating the project.', 'warning');
            setWizardStep(wizard, 1);
            if (titleNode) { titleNode.focus(); }
            return;
        }
        if (!owner || !owner.people_id || !owner.user_id) {
            showToast('Project owner required', 'Select a verified ERP/eFactor user as Project Owner.', 'warning');
            setWizardStep(wizard, 1);
            return;
        }
        if (startDate && dueDate && dueDate < startDate) {
            showToast('Check project dates', 'Due Date cannot be before Start Date.', 'warning');
            setWizardStep(wizard, 1);
            return;
        }

        var seen = {};
        seen[String(owner.people_id)] = true;
        var members = [];
        var appendMember = function (person, role, access) {
            if (!person || !person.people_id || seen[String(person.people_id)]) {
                return;
            }
            seen[String(person.people_id)] = true;
            members.push({
                people_id: person.people_id,
                user_id: person.user_id || '',
                display_name: person.display_name || '',
                email: person.email || '',
                role_name: role,
                access_level: access,
                allocation_percent: 100
            });
        };
        appendMember(manager, 'Project Manager', 'manage_work');
        appendMember(reviewer, 'Reviewer', 'review_only');
        contributors.forEach(function (person) { appendMember(person, 'Contributor', 'contribute'); });

        var payload = {
            title: title,
            project_code: codeNode ? codeNode.value.trim() : '',
            template_key: wizard.getAttribute('data-selected-template-key') || '',
            template: wizard.getAttribute('data-selected-template') || 'Internal Company Project',
            priority: priorityNode ? priorityNode.value : 'Normal',
            owner_people_id: owner.people_id,
            owner_user_id: owner.user_id,
            owner_name: owner.display_name,
            owner_email: owner.email || '',
            start_date: startDate,
            due_date: dueDate,
            summary: summaryNode ? summaryNode.value.trim() : '',
            progress: 0,
            members: members,
            custom_fields: collectCustomFieldValues(wizard)
        };

        source.disabled = true;
        apiPost('projects/store', payload)
            .then(function (data) {
                var saved = projectFromApi((data.project || data || {}));
                workProjectCache = null;
                workProjectMembersCache = {};
                workProjectConfigCache = {};
                workProjectConfigPromiseCache = {};
                closeDrawer();
                showToast('Project created', (saved.title || title) + ' and its initial team were saved to PMS.', 'success');
                var projectsRoot = qs('[data-pm-page-root="projects"]', pageHost || document);
                if (projectsRoot) {
                    syncProjectsFromBackend(projectsRoot);
                } else {
                    loadPage('projects', true);
                }
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Project not created', error.message || 'Backend save failed. No local project was created.', 'danger');
            });
    }

    function collectWorkTypeFields(form) {
        var fields = {};
        qsa('[data-pm-type-field]', form || document).forEach(function (node) {
            var key = node.getAttribute('data-pm-type-field') || '';
            if (!key) { return; }
            if (node.type === 'checkbox') {
                fields[key] = node.checked ? 1 : 0;
            } else {
                fields[key] = node.value || '';
            }
        });
        return fields;
    }

    function collectWorkDirectFields(form) {
        var fields = {};
        qsa('[data-pm-direct-field]', form || document).forEach(function (node) {
            var key = node.getAttribute('data-pm-direct-field') || '';
            if (!key) { return; }
            fields[key] = node.type === 'checkbox' ? (node.checked ? 1 : 0) : (node.value || '');
        });
        return fields;
    }

    function textareaLines(node, fieldName) {
        var value = node ? String(node.value || '') : '';
        return value.split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean).map(function (line) {
            var row = {};
            row[fieldName] = line;
            row.is_done = 0;
            return row;
        });
    }

    function createWorkItemFromDrawer(source) {
        var form = source ? source.closest('[data-pm-work-create-form]') : null;
        if (!form) {
            showToast('Unable to create work item', 'Create Work Item form is not available.', 'danger');
            return;
        }
        var typeNode = qs('[data-pm-work-create-type]', form);
        var projectNode = qs('[data-pm-work-create-project]', form);
        var titleNode = qs('[data-pm-work-create-title]', form);
        var statusNode = qs('[data-pm-work-create-status]', form);
        var priorityNode = qs('[data-pm-work-create-priority]', form);
        var ownerNode = qs('[data-pm-work-create-owner]', form);
        var parentNode = qs('[data-pm-work-create-parent]', form);
        var startNode = qs('[data-pm-work-create-start]', form);
        var dueNode = qs('[data-pm-work-create-due]', form);
        var estimateNode = qs('[data-pm-work-create-estimate]', form);
        var summaryNode = qs('[data-pm-work-create-summary]', form);
        var type = typeNode ? typeNode.value : 'Task';
        var title = titleNode ? titleNode.value.trim() : '';
        var projectId = currentProjectIdFromSelect(projectNode);
        if (!projectId) {
            showToast('Project required', 'Choose a saved project before creating work.', 'warning');
            return;
        }
        if (!title) {
            showToast('Title required', 'Enter a work item title.', 'warning');
            if (titleNode) { titleNode.focus(); }
            return;
        }
        if (title.length > 220) {
            showToast('Title too long', 'Work item title cannot exceed 220 characters.', 'warning');
            return;
        }
        if (startNode && dueNode && startNode.value && dueNode.value && dueNode.value < startNode.value) {
            showToast('Check work dates', 'Due Date cannot be before Start Date.', 'warning');
            return;
        }
        var parentId = parentNode ? parentNode.value : '';
        if (type === 'Sub-task' && !parentId) {
            showToast('Parent required', 'A Sub-task must be linked to a parent work item.', 'warning');
            return;
        }
        var assigneePayload = assigneePayloadFromSelect(ownerNode);
        var teamNode = qs('[data-pm-work-create-team]', form);
        var direct = collectWorkDirectFields(form);
        var payload = {
            project_id: projectId,
            parent_id: parentId || '',
            title: title,
            work_type: type,
            status: statusNode ? statusNode.value : 'To Do',
            priority: priorityNode ? priorityNode.value : 'Normal',
            project_member_id: assigneePayload.project_member_id || '',
            owner_user_id: assigneePayload.owner_user_id || '',
            people_id: assigneePayload.people_id || '',
            owner_name: assigneePayload.owner_name || '',
            assigned_team_id: teamNode ? (teamNode.value || '') : '',
            start_date: startNode ? startNode.value : '',
            due_date: dueNode ? dueNode.value : '',
            estimate_text: estimateNode ? estimateNode.value.trim() : '',
            description: summaryNode ? summaryNode.value.trim() : '',
            type_fields: collectWorkTypeFields(form),
            custom_fields: collectCustomFieldValues(form),
            checklist: textareaLines(qs('[data-pm-checklist-starter]', form), 'item_text'),
            acceptance_criteria: textareaLines(qs('[data-pm-criteria-starter]', form), 'criteria_text')
        };
        ['story_points', 'severity', 'environment', 'acceptance_summary'].forEach(function (key) {
            if (direct[key] !== undefined && direct[key] !== '') {
                payload[key] = direct[key];
            }
        });

        source.disabled = true;
        apiPost('work-items/store', payload)
            .then(function (data) {
                var saved = workItemFromApi(data.work_item || data);
                workProjectItemsCache[projectId] = null;
                closeDrawer();
                showToast('Work item created', (saved.code || title) + ' was saved to the project.', 'success');
                var workRoot = qs('[data-pm-page-root="work-items"]', pageHost || document);
                var boardRoot = qs('[data-pm-page-root="board"]', pageHost || document);
                var fullProject = qs('[data-pm-project-full-page]', pageHost || document);
                var dedicatedWork = qs('[data-pm-work-item-page]', pageHost || document);
                if (dedicatedWork) {
                    loadWorkItemDedicatedPage(dedicatedWork.getAttribute('data-work-item-id') || '', false);
                } else if (workRoot) {
                    syncWorkItemsFromBackend(workRoot);
                } else if (boardRoot) {
                    loadPage('board', true);
                } else if (fullProject) {
                    loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), 'work');
                }
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Work item not created', error.message || 'Backend save failed. Nothing was added locally.', 'danger');
            });
    }

    function workTypeChips(type) {
        var map = {
            'Bug': ['Severity', 'Environment', 'Steps', 'Expected/Actual'],
            'Story': ['Persona', 'Business value', 'Points', 'Acceptance criteria'],
            'Feature': ['Feature area', 'Release target', 'Definition of done'],
            'Issue': ['Impact', 'Dependency', 'Decision'],
            'Change Request': ['Impact', 'Reason', 'Approval'],
            'Risk Action': ['Risk level', 'Mitigation', 'Owner'],
            'Meeting Action': ['Meeting', 'Action owner', 'Due date'],
            'Checklist Item': ['Checklist group', 'Verification', 'Sign-off'],
            'Sub-task': ['Parent item', 'Sequence', 'Owner'],
            'Task': ['Checklist', 'Owner', 'Due date', 'Comments']
        };
        return map[type] || map.Task;
    }

    function normalizeWorkItemDetailPayload(data) {
        data = data || {};
        var item = workItemFromApi(data.work_item || data);
        item.configuration = data.configuration && typeof data.configuration === 'object' ? data.configuration : null;
        item.checklist = data.checklist || [];
        item.acceptanceCriteria = data.acceptance_criteria || [];
        item.acceptance_criteria = data.acceptance_criteria || [];
        item.definitionOfDone = data.definition_of_done || [];
        item.definition_of_done = data.definition_of_done || [];
        item.sprint = data.sprint || {};
        item.release = data.release || {};
        item.comments = data.comments || [];
        item.activity = data.activity || [];
        item.timeLogs = data.time_logs || [];
        item.time_logs = data.time_logs || [];
        item.documents = data.documents || [];
        item.parent = data.parent ? workItemFromApi(data.parent) : null;
        item.children = (data.children || []).map(workItemFromApi);
        item.relationships = (Array.isArray(data.relationships) ? data.relationships : []).map(function (relationship) {
            relationship = relationship || {};
            relationship.workItem = workItemFromApi(relationship.work_item || {});
            return relationship;
        });
        item.relationshipSummary = data.relationship_summary && typeof data.relationship_summary === 'object' ? data.relationship_summary : {};
        item.completionBlockers = Array.isArray(data.completion_blockers) ? data.completion_blockers : [];
        item.relationshipCandidates = (data.relationship_candidates || []).map(workItemFromApi);
        item.relationshipSchemaError = data.relationship_schema_error || '';
        item.customFields = data.custom_fields || { fields: [], values: {}, lookup: {} };
        item.teams = data.teams || [];
        item.permissions = data.permissions && typeof data.permissions === 'object' ? data.permissions : {};
        item.canUpdate = Number(item.permissions.can_update || 0) === 1;
        item.canMove = Number(item.permissions.can_move || 0) === 1;
        item.canArchive = Number(item.permissions.can_archive || 0) === 1;
        item.canComment = Number(item.permissions.can_comment || 0) === 1;
        item.canLogTime = Number(item.permissions.can_log_time || 0) === 1;
        item.canUploadDocument = Number(item.permissions.can_upload_document || 0) === 1;
        item.canManageRelationships = Number(item.permissions.can_manage_relationships || 0) === 1;
        return item;
    }

    function openWorkItemDetail(source) {
        var id = workItemIdFromSource(source);
        if (id <= 0) {
            showToast('Work Item unavailable', 'This Work Item has not been saved yet.', 'warning');
            return;
        }
        var url = workItemFullPageUrl(id);
        if (url) window.location.href = url;
    }

    function refreshOpenWorkItemDetail(workItemId) {
        if (!workItemId) return;
        var dedicatedRoot = qs('[data-pm-work-item-page]');
        if (dedicatedRoot && Number(dedicatedRoot.getAttribute('data-work-item-id') || 0) === Number(workItemId)) {
            loadWorkItemDedicatedPage(workItemId, true).then(function (loadedItem) {
                if (!loadedItem) return;
                if (loadedItem.projectId) workProjectItemsCache[loadedItem.projectId] = null;
                document.dispatchEvent(new CustomEvent('pm:work-item-changed', { detail: { id: workItemId, projectId: loadedItem.projectId || '' } }));
            });
            return;
        }
        apiGet('work-items/' + encodeURIComponent(workItemId))
            .then(function (data) {
                var loadedItem = normalizeWorkItemDetailPayload(data);
                if (loadedItem.projectId) { workProjectItemsCache[loadedItem.projectId] = null; }
                openDrawer(loadedItem.code ? (loadedItem.code + ' · Work Item') : 'Work Item', workItemDetailBody(loadedItem));
                hydrateWorkDetailAssignees(drawer || document, loadedItem);
                hydrateWorkDetailTeams(drawer || document, loadedItem);
                hydrateWorkDetailHierarchy(drawer || document, loadedItem);
                syncWorkItemsFromBackend(pageHost || document);
                document.dispatchEvent(new CustomEvent('pm:work-item-changed', { detail: { id: workItemId, projectId: loadedItem.projectId || '' } }));
                initLucide();
            })
            .catch(function (error) {
                showToast('Refresh failed', error.message || 'Could not reload work item detail.', 'warning');
            });
    }

    function currentWorkDetail(source) {
        return source ? source.closest('[data-work-detail-code]') : null;
    }

    function addWorkRelationship(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? (detail.getAttribute('data-work-detail-id') || '') : '';
        var typeSelect = detail ? qs('[data-work-relationship-type]', detail) : null;
        var targetSelect = detail ? qs('[data-work-relationship-target]', detail) : null;
        var relationshipType = typeSelect ? String(typeSelect.value || '') : '';
        var targetId = targetSelect ? String(targetSelect.value || '') : '';
        if (!workItemId || !relationshipType || !targetId) {
            showToast('Relationship not added', 'Choose a relationship type and target work item.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('work-items/' + encodeURIComponent(workItemId) + '/relationships/store', {
            relationship_type: relationshipType,
            target_work_item_id: targetId
        }).then(function () {
            showToast('Relationship added', 'The work-item relationship has been saved.', 'success');
            refreshOpenWorkItemDetail(workItemId);
        }).catch(function (error) {
            source.disabled = false;
            showToast('Relationship not added', error.message || 'Unable to add the work-item relationship.', 'danger');
        });
    }

    function removeWorkRelationship(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? (detail.getAttribute('data-work-detail-id') || '') : '';
        var relationshipId = source ? (source.getAttribute('data-relationship-id') || '') : '';
        if (!workItemId || !relationshipId) return;
        openPmActionDialog({
            title: 'Remove relationship?',
            message: 'This removes only the relationship link. The related Work Item will not be deleted.',
            warning: 'Dependency and completion behavior may change after this relationship is removed.',
            confirmLabel: 'Remove relationship',
            tone: 'danger',
            icon: 'unlink'
        }).then(function (result) {
            if (!result.confirmed) return;
            source.disabled = true;
            apiPost('work-items/' + encodeURIComponent(workItemId) + '/relationships/remove/' + encodeURIComponent(relationshipId), {}).then(function () {
                showToast('Relationship removed', 'The work-item relationship has been removed.', 'success');
                refreshOpenWorkItemDetail(workItemId);
            }).catch(function (error) {
                source.disabled = false;
                showToast('Relationship not removed', error.message || 'Unable to remove the work-item relationship.', 'danger');
            });
        });
    }

    function addChecklistItemFromDetail(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
        if (!workItemId) {
            showToast('Checklist not saved', 'A saved backend work item is required.', 'danger');
            return;
        }
        openPmActionDialog({
            title: 'Add checklist item',
            message: 'Add a small execution step that can be completed inside this Work Item.',
            label: 'Checklist item',
            inputType: 'text',
            placeholder: 'Example: Validate tolerance against approved specification',
            required: true,
            confirmLabel: 'Add item',
            icon: 'list-checks'
        }).then(function (result) {
            if (!result.confirmed) return;
            apiPost('work-items/checklist/add/' + encodeURIComponent(workItemId), { item_text: result.value })
                .then(function () { refreshOpenWorkItemDetail(workItemId); showToast('Checklist added', 'Checklist item saved.', 'success'); })
                .catch(function (error) { showToast('Checklist not saved', error.message || 'Unable to save checklist item.', 'danger'); });
        });
    }

    function addCriteriaFromDetail(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
        if (!workItemId) {
            showToast('Criteria not saved', 'A saved backend work item is required.', 'danger');
            return;
        }
        openPmActionDialog({
            title: 'Add acceptance criterion',
            message: 'Define one measurable condition that must be satisfied for this Work Item to meet the expected outcome.',
            label: 'Criterion',
            inputType: 'textarea',
            placeholder: 'Example: Quality approval includes the documented tolerance note',
            required: true,
            confirmLabel: 'Add criterion',
            icon: 'badge-check'
        }).then(function (result) {
            if (!result.confirmed) return;
            apiPost('work-items/criteria/add/' + encodeURIComponent(workItemId), { criteria_text: result.value })
                .then(function () { refreshOpenWorkItemDetail(workItemId); showToast('Criteria added', 'Acceptance criterion saved.', 'success'); })
                .catch(function (error) { showToast('Criteria not saved', error.message || 'Unable to save acceptance criterion.', 'danger'); });
        });
    }

    function addDodFromDetail(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
        if (!workItemId) return;
        openPmActionDialog({
            title: 'Add completion standard',
            message: 'Add one Definition of Done requirement for this Work Item.',
            label: 'Definition of Done item',
            inputType: 'textarea',
            placeholder: 'Example: Quality review completed and evidence attached',
            required: true,
            confirmLabel: 'Add standard',
            icon: 'circle-check-big'
        }).then(function (result) {
            if (!result.confirmed) return;
            apiPost('work-items/dod/add/' + encodeURIComponent(workItemId), { item_text: result.value })
                .then(function () { refreshOpenWorkItemDetail(workItemId); showToast('Definition of Done updated', 'DoD item saved.', 'success'); })
                .catch(function (error) { showToast('DoD not saved', error.message || 'Unable to save Definition of Done item.', 'danger'); });
        });
    }

    function addCommentFromDetail(source) {
        var detail = source ? source.closest('[data-work-detail-id]') : null;
        var workItemId = detail ? (detail.getAttribute('data-work-detail-id') || '') : '';
        if (!workItemId) {
            showToast('Comment not available', 'Open a saved backend work item before starting a discussion.', 'warning');
            return;
        }
        openDrawer('Context Discussion', '<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Loading work discussion</strong><span>Retrieving the latest work-item discussion.</span></div>');
        loadContextDiscussion('work_item', workItemId, {}).catch(function (error) {
            showToast('Discussion not loaded', error.message || 'Unable to load this work-item discussion.', 'danger');
        });
    }

    function saveWorkCommentInline(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? (detail.getAttribute('data-work-detail-id') || '') : '';
        var projectId = detail ? (detail.getAttribute('data-work-detail-project-id') || '') : '';
        var composer = source && source.closest ? source.closest('.pm-work-comment-composer') : null;
        var textarea = composer ? qs('[data-work-comment-body]', composer) : (detail ? qs('[data-work-comment-body]', detail) : null);
        var body = textarea ? textarea.value.trim() : '';
        if (!workItemId || !projectId) {
            showToast('Comment not saved', 'A saved work item is required before commenting.', 'warning');
            return;
        }
        if (!body) {
            showToast('Comment required', 'Write a comment before posting.', 'warning');
            if (textarea) textarea.focus();
            return;
        }
        source.disabled = true;
        apiPost('comments/store', {
            object_type: 'work_item',
            object_id: workItemId,
            project_id: projectId,
            comment_type: 'comment',
            body: body,
            mentions: []
        }).then(function () {
            source.disabled = false;
            showToast('Comment posted', 'The comment was added to this work item.', 'success');
            refreshOpenWorkItemDetail(workItemId);
        }).catch(function (error) {
            source.disabled = false;
            showToast('Comment not saved', error.message || 'Unable to post this work item comment.', 'danger');
        });
    }

    function addQuickTimeFromDetail(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
        var projectId = detail ? detail.getAttribute('data-work-detail-project-id') : '';
        if (!workItemId || !projectId) {
            showToast('Time not saved', 'A saved backend work item and project are required.', 'danger');
            return;
        }
        openPmActionDialog({
            title: 'Log time',
            message: 'Record time against this Work Item. The entry continues to use the existing PMS Timesheets workflow.',
            label: 'Hours',
            inputType: 'number',
            placeholder: '1.5',
            min: 0.01,
            step: 0.25,
            required: true,
            confirmLabel: 'Log time',
            icon: 'timer'
        }).then(function (result) {
            if (!result.confirmed) return;
            var hours = parseFloat(result.value || '0');
            if (!hours || hours <= 0) return;
            apiPost('timesheets/store', { project_id: projectId, work_item_id: workItemId, hours: hours, notes: 'Quick log from Work Item' })
                .then(function () { refreshOpenWorkItemDetail(workItemId); showToast('Time logged', hours + 'h saved.', 'success'); })
                .catch(function (error) { showToast('Time not saved', error.message || 'Unable to save time log.', 'danger'); });
        });
    }

    function saveWorkItemUpdate(source) {
        var detail = source ? source.closest('[data-work-detail-code]') : null;
        if (!detail) {
            showToast('Update skipped', 'Work item detail panel is not available.', 'warning');
            return;
        }
        var id = detail.getAttribute('data-work-detail-id') || '';
        var code = detail.getAttribute('data-work-detail-code') || 'Work item';
        if (!id) {
            showToast('Work item not saved', 'Only backend work items can be updated.', 'danger');
            return;
        }
        var statusNode = qs('[data-work-detail-status]', detail);
        var priorityNode = qs('[data-work-detail-priority]', detail);
        var ownerNode = qs('[data-work-detail-owner]', detail);
        var teamNode = qs('[data-work-detail-team]', detail);
        var status = statusNode ? statusNode.value : 'To Do';
        var oldStatus = detail.getAttribute('data-work-detail-current-status') || '';
        var priority = priorityNode ? priorityNode.value : 'Normal';
        var assigneePayload = assigneePayloadFromSelect(ownerNode);

        function persistUpdate(movementNote) {
            var payload = { movement_note: movementNote || '' };
            if (statusNode && !statusNode.disabled) payload.status = status;
            if (priorityNode && !priorityNode.disabled) payload.priority = priority;
            if (ownerNode && !ownerNode.disabled) {
                payload.project_member_id = assigneePayload.project_member_id || '';
                payload.owner_user_id = assigneePayload.owner_user_id || '';
                payload.people_id = assigneePayload.people_id || '';
                payload.owner_name = assigneePayload.owner_name || '';
                payload.clear_assignee = assigneePayload.project_member_id ? 0 : 1;
            }
            if (teamNode && !teamNode.disabled) {
                payload.assigned_team_id = teamNode.value || '';
                payload.clear_team_assignment = teamNode.value ? 0 : 1;
            }
            var hasDefinitionUpdate = (priorityNode && !priorityNode.disabled) || (ownerNode && !ownerNode.disabled) || (teamNode && !teamNode.disabled);
            var saveEndpoint = (!hasDefinitionUpdate && statusNode && !statusNode.disabled)
                ? 'work-items/move/' + encodeURIComponent(id)
                : 'work-items/update/' + encodeURIComponent(id);
            source.disabled = true;
            apiPost(saveEndpoint, payload)
                .then(function () {
                    showToast('Work item updated', code + ' was saved in PMS.', 'success');
                    refreshOpenWorkItemDetail(id);
                })
                .catch(function (error) {
                    source.disabled = false;
                    showToast('Update failed', error.message || 'Unable to save work item update.', 'danger');
                });
        }

        if (String(status).toLowerCase() !== String(oldStatus).toLowerCase()) {
            var finalColumn = detail.getAttribute('data-work-detail-final-status') || '';
            var needsBlocked = /blocked|rework|exception/i.test(status);
            var needsDone = fullBoardIsDone(status, finalColumn);
            var needsReopen = fullBoardIsTerminal(oldStatus, finalColumn) && !fullBoardIsTerminal(status, finalColumn);
            if (needsBlocked || needsDone || needsReopen) {
                var label = needsBlocked ? 'Blocked / rework reason' : (needsDone ? 'Completion note' : 'Reopen reason');
                var title = needsBlocked ? 'Explain blocked or rework status' : (needsDone ? 'Complete Work Item' : 'Reopen Work Item');
                var helper = needsBlocked
                    ? 'Explain what is blocking delivery or why rework is required.'
                    : (needsDone ? 'Add the completion note that will be retained with the Work Item history.' : 'Explain why this Work Item is being reopened.');
                openPmActionDialog({
                    title: title,
                    message: code + ' is moving from ' + oldStatus + ' to ' + status + '.',
                    label: label,
                    inputType: 'textarea',
                    placeholder: helper,
                    helper: helper,
                    required: true,
                    minLength: 3,
                    confirmLabel: needsDone ? 'Complete and save' : (needsReopen ? 'Reopen and save' : 'Save status'),
                    tone: needsBlocked ? 'warning' : 'default',
                    icon: needsDone ? 'circle-check-big' : (needsReopen ? 'rotate-ccw' : 'triangle-alert')
                }).then(function (result) {
                    if (!result.confirmed) {
                        if (statusNode) statusNode.value = oldStatus;
                        return;
                    }
                    persistUpdate(result.value);
                });
                return;
            }
        }
        persistUpdate('');
    }

    function saveWorkItemDetails(source) {
        var detail = source ? source.closest('[data-work-detail-code]') : null;
        var edit = source ? source.closest('[data-work-detail-edit-form]') : null;
        var id = detail ? detail.getAttribute('data-work-detail-id') : '';
        if (!detail || !edit || !id) {
            showToast('Details not saved', 'A saved work item is required.', 'danger');
            return;
        }
        var direct = collectWorkDirectFields(edit);
        var typeSelect = qs('[data-work-edit-type]', edit);
        var parentSelect = qs('[data-work-edit-parent]', edit);
        var payload = {
            title: (qs('[data-work-edit-title]', edit) || {}).value || '',
            description: (qs('[data-work-edit-description]', edit) || {}).value || '',
            work_type: typeSelect ? typeSelect.value : '',
            parent_id: parentSelect && !parentSelect.disabled ? (parentSelect.value || '') : '',
            start_date: (qs('[data-work-edit-start]', edit) || {}).value || '',
            due_date: (qs('[data-work-edit-due]', edit) || {}).value || '',
            estimate_text: (qs('[data-work-edit-estimate]', edit) || {}).value || '',
            type_fields: collectWorkTypeFields(edit),
            custom_fields: collectCustomFieldValues(edit)
        };
        ['story_points', 'severity', 'environment', 'acceptance_summary'].forEach(function (key) {
            if (direct[key] !== undefined) {
                payload[key] = direct[key];
            }
        });
        if (!String(payload.title || '').trim()) {
            showToast('Title required', 'Work item title cannot be empty.', 'warning');
            return;
        }
        if (String(payload.title || '').trim().length > 220) {
            showToast('Title too long', 'Work item title cannot exceed 220 characters.', 'warning');
            return;
        }
        if (payload.start_date && payload.due_date && payload.due_date < payload.start_date) {
            showToast('Check work dates', 'Due Date cannot be before Start Date.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('work-items/update/' + encodeURIComponent(id), payload)
            .then(function () {
                showToast('Details saved', 'Work item definition and type fields were updated.', 'success');
                refreshOpenWorkItemDetail(id);
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Details not saved', error.message || 'Unable to save work item details.', 'danger');
            });
    }

    function archiveWorkItemFromDetail(source) {
        var detail = currentWorkDetail(source);
        var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
        var code = detail ? (detail.getAttribute('data-work-detail-code') || 'Work item') : 'Work item';
        if (!workItemId) return;
        openPmActionDialog({
            title: 'Archive ' + code + '?',
            message: 'Archived Work Items are removed from active Work and Board views but retained for audit/history.',
            label: 'Archive reason',
            inputType: 'textarea',
            placeholder: 'Explain why this Work Item is being archived',
            required: true,
            minLength: 3,
            warning: 'This changes the Work Item lifecycle. Make sure the reason is suitable for the audit history.',
            confirmLabel: 'Archive Work Item',
            tone: 'danger',
            icon: 'archive'
        }).then(function (result) {
            if (!result.confirmed) return;
            source.disabled = true;
            apiPost('work-items/archive/' + encodeURIComponent(workItemId), { reason: result.value })
                .then(function () {
                    var dedicatedRoot = qs('[data-pm-work-item-page]');
                    if (!dedicatedRoot) closeDrawer();
                    showToast('Work item archived', code + ' was archived.', 'success');
                    var workRoot = qs('[data-pm-page-root="work-items"]', pageHost || document);
                    var fullProject = qs('[data-pm-project-full-page]', pageHost || document);
                    if (workRoot) syncWorkItemsFromBackend(workRoot);
                    if (fullProject) loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), 'work');
                    document.dispatchEvent(new CustomEvent('pm:work-item-changed', { detail: { id: workItemId, archived: true } }));
                    if (dedicatedRoot) {
                        var projectId = detail ? (detail.getAttribute('data-work-detail-project-id') || '') : '';
                        window.location.href = projectId ? projectFullPageUrl(projectId) : ((context.baseUrl || '').replace(/\/$/, '') + '/#work-items');
                    }
                })
                .catch(function (error) {
                    source.disabled = false;
                    showToast('Archive failed', error.message || 'Unable to archive work item.', 'danger');
                });
        });
    }

    function openMilestoneDetail(source) {
        var id = source ? source.getAttribute('data-milestone-id') : '';
        if (!id) return;
        var root = source.closest('[data-pm-page-root="milestones"]') || source.closest('[data-pm-project-full-page]') || pageHost || document;
        apiGet('milestones/' + encodeURIComponent(id))
            .then(function (detailData) {
                var item = milestoneFromApi(detailData.milestone || {});
                renderMilestoneDetail(item, root, detailData);
            })
            .catch(function (error) {
                showToast('Milestone unavailable', error.message || 'Unable to load milestone details.', 'danger');
            });
    }

    function clearMilestoneFilters(source) {
        var root = source ? source.closest('[data-pm-page-root="milestones"]') : pageHost;
        qsa('[data-pm-milestone-filter]', root || document).forEach(function (node) { node.value = ''; });
        renderMilestonesWorkspace(root || pageHost || document, milestonePageState.items || []);
    }

    function createMilestone(source) {
        var form = source ? source.closest('[data-pm-milestone-create-form]') : null;
        if (!form) return;
        var ownerSelect = qs('[data-pm-ms-owner-user]', form);
        var ownerOption = ownerSelect && ownerSelect.selectedIndex >= 0 ? ownerSelect.options[ownerSelect.selectedIndex] : null;
        var payload = {
            project_id: (qs('[data-pm-ms-project]', form) || {}).value || '',
            title: (qs('[data-pm-ms-title]', form) || {}).value || '',
            status: (qs('[data-pm-ms-status]', form) || {}).value || 'planned',
            health: (qs('[data-pm-ms-health]', form) || {}).value || 'healthy',
            owner_user_id: ownerSelect ? (ownerSelect.value || '') : '',
            owner_name: ownerOption ? (ownerOption.getAttribute('data-owner-name') || '') : '',
            clear_assignee: ownerSelect && !ownerSelect.value ? 1 : 0,
            start_date: (qs('[data-pm-ms-start]', form) || {}).value || '',
            due_date: (qs('[data-pm-ms-due]', form) || {}).value || '',
            progress: (qs('[data-pm-ms-progress]', form) || {}).value || 0,
            description: (qs('[data-pm-ms-description]', form) || {}).value || '',
            work_item_ids: qsa('[data-pm-ms-work-link]:checked', form).map(function (input) { return input.value; })
        };
        if (!payload.project_id || !String(payload.title).trim()) {
            showToast('Milestone required', 'Choose a project and enter a milestone name.', 'warning');
            return;
        }
        if (payload.start_date && payload.due_date && payload.due_date < payload.start_date) {
            showToast('Check milestone dates', 'Due date cannot be before the start date.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('milestones/store', payload)
            .then(function () {
                closeDrawer();
                showToast('Milestone created', 'Milestone and its linked project work were saved.', 'success');
                if (qs('[data-pm-page-root="milestones"]', pageHost || document) && window.PMSMilestonesPage && typeof window.PMSMilestonesPage.reload === 'function') {
                    window.PMSMilestonesPage.reload();
                }
                var fullProject = qs('[data-pm-project-full-page]', pageHost || document);
                if (fullProject) loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), 'milestones');
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Unable to create milestone', error.message || 'Backend rejected the milestone.', 'danger');
            });
    }

    function saveMilestoneUpdate(source) {
        var form = source ? source.closest('[data-pm-milestone-update-form]') : null;
        if (!form) return;
        var id = form.getAttribute('data-milestone-id') || '';
        if (!id) {
            showToast('Milestone not saved', 'Milestone id is missing.', 'warning');
            return;
        }
        var ownerSelect = qs('select[name="owner_user_id"]', form);
        var ownerOption = ownerSelect && ownerSelect.selectedIndex >= 0 ? ownerSelect.options[ownerSelect.selectedIndex] : null;
        var progressInput = qs('input[name="progress"]', form);
        var payload = {
            title: (qs('input[name="title"]', form) || {}).value || '',
            description: (qs('textarea[name="description"]', form) || {}).value || '',
            status: (qs('select[name="status"]', form) || {}).value || '',
            health: (qs('select[name="health"]', form) || {}).value || '',
            start_date: (qs('input[name="start_date"]', form) || {}).value || '',
            due_date: (qs('input[name="due_date"]', form) || {}).value || '',
            owner_user_id: ownerSelect ? (ownerSelect.value || '') : '',
            owner_name: ownerOption ? (ownerOption.getAttribute('data-owner-name') || '') : '',
            clear_assignee: ownerSelect && !ownerSelect.value ? 1 : 0,
            work_item_ids: qsa('[data-pm-ms-update-work-link]:checked', form).map(function (input) { return input.value; })
        };
        if (progressInput && !progressInput.disabled) payload.progress = progressInput.value || 0;
        if (!String(payload.title).trim()) {
            showToast('Milestone name required', 'Enter a milestone name before saving.', 'warning');
            return;
        }
        if (payload.start_date && payload.due_date && payload.due_date < payload.start_date) {
            showToast('Check milestone dates', 'Due date cannot be before the start date.', 'warning');
            return;
        }
        source.disabled = true;
        apiPost('milestones/update/' + encodeURIComponent(id), payload)
            .then(function (data) {
                source.disabled = false;
                showToast('Milestone updated', 'Milestone details and linked work were saved.', 'success');
                if (qs('[data-pm-page-root="milestones"]', pageHost || document) && window.PMSMilestonesPage && typeof window.PMSMilestonesPage.reload === 'function') {
                    window.PMSMilestonesPage.reload(id);
                }
                var fullProject = source.closest('[data-pm-project-full-page]');
                if (fullProject) loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), 'milestones');
            })
            .catch(function (error) {
                source.disabled = false;
                showToast('Unable to update milestone', error.message || 'Backend rejected the update.', 'danger');
            });
    }


    function switchWorkItemSubpage(source, forcedTarget) {
        var detail = currentWorkDetail(source) || qs('.pm-work-detail-page-v3');
        if (!detail) return;
        var target = String(forcedTarget || (source && source.getAttribute('data-work-subpage-target')) || 'details').trim();
        var agileEnabled = !!qs('[data-work-subpage="dod"]', detail);
        if (!workItemSubpageAllowed(target, agileEnabled)) target = 'details';

        qsa('[data-work-subpage]', detail).forEach(function (panel) {
            panel.classList.toggle('pm-is-active', panel.getAttribute('data-work-subpage') === target);
        });
        qsa('.pm-work-section-nav-item', detail).forEach(function (button) {
            button.classList.toggle('pm-is-active', button.getAttribute('data-work-subpage-target') === target);
        });

        if (source && source.getAttribute('data-work-activity-target') && target === 'activity') {
            var activityTarget = source.getAttribute('data-work-activity-target');
            var activityTab = qs('[data-pm-local-tab="work-activity"][data-pm-target="' + activityTarget.replace(/"/g, '') + '"]', detail);
            if (activityTab) activityTab.click();
        }

        if (qs('[data-pm-work-item-page]') && typeof URL !== 'undefined' && window.history && window.history.replaceState) {
            try {
                var currentUrl = new URL(window.location.href);
                if (target && target !== 'details') currentUrl.searchParams.set('pm_work_tab', target);
                else currentUrl.searchParams.delete('pm_work_tab');
                window.history.replaceState({}, '', currentUrl.toString());
            } catch (ignore) {}
        }
        initLucide();
    }

    function scrollWorkItemSection(source) {
        if (!source) return;
        var detail = currentWorkDetail(source);
        if (detail && detail.classList.contains('pm-work-detail-page-v3')) {
            var legacyTarget = String(source.getAttribute('data-work-section-target') || '').trim();
            var mappedTarget = legacyTarget === 'description' ? 'details' : (legacyTarget === 'activity-comments' ? 'activity' : legacyTarget);
            switchWorkItemSubpage(source, mappedTarget);
            if (legacyTarget === 'activity-comments') {
                var commentsTab = qs('[data-pm-local-tab="work-activity"][data-pm-target="comments"]', detail);
                if (commentsTab) commentsTab.click();
            }
            return;
        }
        var target = String(source.getAttribute('data-work-section-target') || '').trim();
        if (!detail || !target) return;
        if (target === 'activity-comments') {
            var oldCommentsTab = qs('[data-pm-local-tab="work-activity"][data-pm-target="comments"]', detail);
            if (oldCommentsTab) oldCommentsTab.click();
        }
        var node = qs('[data-work-section="' + target.replace(/"/g, '') + '"]', detail);
        if (!node && target === 'activity-comments') node = qs('[data-work-section="activity"]', detail);
        if (!node) return;
        node.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function focusWorkDescription(source) {
        var detail = currentWorkDetail(source);
        if (!detail) return;
        if (detail.classList.contains('pm-work-detail-page-v3')) switchWorkItemSubpage(source, 'details');
        var textarea = qs('[data-work-edit-description]', detail);
        if (!textarea) return;
        if (!textarea.disabled) {
            window.setTimeout(function () { textarea.focus(); }, 40);
        }
    }

    function copyWorkItemLink() {
        var value = window.location.href;
        function openCopyPopup() {
            openPmActionDialog({
                title: 'Copy Work Item link',
                message: 'Use this canonical Work Item URL when sharing it outside PMS.',
                label: 'Work Item link',
                inputType: 'readonly',
                value: value,
                confirmLabel: 'Copy link',
                selectOnOpen: true,
                icon: 'link'
            }).then(function (result) {
                if (!result.confirmed) return;
                if (copyTextFallback(value)) showToast('Link copied', 'Work Item link copied to clipboard.', 'success');
                else showToast('Copy the link', 'Select the link in the popup and copy it manually.', 'warning');
            });
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(value).then(function () {
                showToast('Link copied', 'Work Item link copied to clipboard.', 'success');
            }).catch(openCopyPopup);
            return;
        }
        openCopyPopup();
    }

    function handleAction(action, source) {
        switch (action) {
            case 'open-new-project':
                openDrawer('New Project Wizard', projectDrawerBody());
                hydrateNewProjectWizard(drawer || document);
                break;
            case 'open-project-detail':
            case 'open-project-page':
                openProjectPage(source);
                break;
            case 'open-project-channel':
                openProjectMessageChannel(source);
                break;
            case 'project-workspace-edit':
                closeDropdowns();
                var workspaceRoot = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
                var settingsTab = workspaceRoot ? qs('[data-pm-local-tab="project-full"][data-pm-target="settings"]', workspaceRoot) : null;
                if (settingsTab) {
                    switchLocalTab(settingsTab);
                    window.setTimeout(function () { settingsTab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' }); }, 0);
                }
                break;
            case 'project-workspace-members':
                closeDropdowns();
                var membersRoot = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
                var membersTab = membersRoot ? qs('[data-pm-local-tab="project-full"][data-pm-target="members"]', membersRoot) : null;
                if (membersTab) { switchLocalTab(membersTab); }
                break;
            case 'project-workspace-open-panel':
                closeDropdowns();
                var targetPanel = source ? (source.getAttribute('data-project-panel') || '') : '';
                var panelRoot = source ? source.closest('[data-pm-project-full-page]') : qs('[data-pm-project-full-page]');
                var panelTab = panelRoot && targetPanel ? qs('[data-pm-local-tab="project-full"][data-pm-target="' + cssEscape(targetPanel) + '"]', panelRoot) : null;
                if (panelTab) {
                    switchLocalTab(panelTab);
                    window.setTimeout(function () { panelTab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' }); }, 0);
                }
                break;
            case 'project-full-refresh':
                loadFullProjectPage((source.closest('[data-pm-project-full-page]') || {}).getAttribute ? source.closest('[data-pm-project-full-page]').getAttribute('data-project-detail-id') : '', currentFullProjectPanel(source.closest('[data-pm-project-full-page]')) || 'overview');
                break;
            case 'project-full-save-settings':
                saveFullProjectSettings(source);
                break;
            case 'project-archive':
                archiveProjectFromWorkspace(source);
                break;
            case 'project-config-save':
                saveProjectConfiguration(source);
                break;
            case 'project-custom-field-add':
                openProjectCustomFieldDefinition(source, null);
                break;
            case 'project-custom-field-edit':
                var customRoot = source ? source.closest('[data-pm-project-full-page]') : null;
                var customId = source ? source.getAttribute('data-custom-field-id') : '';
                var customDefinitions = customRoot && Array.isArray(customRoot._pmsProjectCustomDefinitions) ? customRoot._pmsProjectCustomDefinitions : [];
                var customDefinition = customDefinitions.find(function (field) { return String(field.id || '') === String(customId || ''); });
                if (customDefinition) openProjectCustomFieldDefinition(source, customDefinition);
                break;
            case 'project-custom-field-save':
                saveProjectCustomFieldDefinition(source);
                break;
            case 'project-custom-field-archive':
                archiveProjectCustomFieldDefinition(source);
                break;
            case 'project-plan-save':
                saveProjectPlan(source);
                break;
            case 'project-plan-template-defaults':
                applyProjectPlanTemplateDefaults(source);
                break;
            case 'project-member-add':
                addProjectMember(source);
                break;
            case 'project-member-save':
                saveProjectMember(source);
                break;
            case 'project-member-remove':
                removeProjectMember(source);
                break;
            case 'open-people':
                closeDrawer();
                loadPage('people', true);
                break;
            case 'switch-work-subpage':
                switchWorkItemSubpage(source);
                break;
            case 'scroll-work-section':
                scrollWorkItemSection(source);
                break;
            case 'focus-work-description':
                focusWorkDescription(source);
                break;
            case 'copy-work-item-link':
                copyWorkItemLink(source);
                break;
            case 'create-work-item':
                openCreateWorkItemDrawer(source);
                break;
            case 'create-subtask':
                openCreateWorkItemDrawer(source);
                break;
            case 'open-work-item-detail':
                openWorkItemDetail(source);
                break;
            case 'create-work-item-save':
                createWorkItemFromDrawer(source);
                break;
            case 'save-work-item-update':
                saveWorkItemUpdate(source);
                break;
            case 'save-work-item-details':
                saveWorkItemDetails(source);
                break;
            case 'archive-work-item':
                archiveWorkItemFromDetail(source);
                break;
            case 'add-work-relationship':
                addWorkRelationship(source);
                break;
            case 'remove-work-relationship':
                removeWorkRelationship(source);
                break;
            case 'add-checklist-row':
                addChecklistItemFromDetail(source);
                break;
            case 'add-criteria-row':
                addCriteriaFromDetail(source);
                break;
            case 'add-dod-row':
                addDodFromDetail(source);
                break;
            case 'add-work-comment-inline':
                addCommentFromDetail(source);
                break;
            case 'save-work-comment-inline':
                saveWorkCommentInline(source);
                break;
            case 'add-attachment-inline':
                openDocumentUploadDrawer(source);
                break;
            case 'add-time-log-inline':
                addQuickTimeFromDetail(source);
                break;
            case 'open-template-preview':
                openDrawer('Project Presets', templatePreviewBody());
                break;
            case 'export-report':
                showToast('Export unavailable', 'Use the active Reports export controls for downloadable report data.', 'warning');
                break;
            case 'log-timesheet':
                openDrawer('Log Timesheet', timesheetDrawerBody(source));
                hydrateTimesheetDrawer(qs('[data-pm-timesheet-form]', drawer || document));
                break;
            case 'save-timesheet':
                saveTimesheetFromDrawer(source);
                break;
            case 'add-milestone':
                openDrawer('New Milestone', milestoneDrawerBody(source));
                hydrateMilestoneProjectSelects(drawer || document, source ? ((source.closest('[data-pm-project-full-page]') || {}).getAttribute ? source.closest('[data-pm-project-full-page]').getAttribute('data-project-detail-id') : '') : '');
                break;
            case 'create-milestone-save':
                createMilestone(source);
                break;
            case 'open-milestone-detail':
            case 'project-ms-select':
                openMilestoneDetail(source);
                break;
            case 'close-milestone-detail':
                // Keep the rail available; selection can be changed from the list/timeline.
                break;
            case 'milestone-clear-filters':
                clearMilestoneFilters(source);
                break;
            case 'save-milestone-update':
                saveMilestoneUpdate(source);
                break;
            case 'export-milestones':
                showToast('Export unavailable', 'Use the Milestones page export control after milestone data has loaded.', 'warning');
                break;
            case 'create-meeting':
                openCreateMeeting(source);
                break;
            case 'create-meeting-save':
                createMeeting(source);
                break;
            case 'add-action-item':
                openMeetingActionDrawer(source);
                break;
            case 'save-meeting-action':
                saveMeetingAction(source);
                break;
            case 'edit-meeting-action':
                openMeetingActionDrawer(source);
                break;
            case 'meeting-action-done':
                updateMeetingActionStatus(source, 'done');
                break;
            case 'meeting-action-reopen':
                updateMeetingActionStatus(source, 'open');
                break;
            case 'convert-action-item':
                convertMeetingAction(source);
                break;
            case 'open-meeting-detail':
                openMeetingDetailDrawer(source);
                break;
            case 'add-project-comment':
                openProjectContextDiscussion(source);
                break;
            case 'project-comment-save':
                saveProjectComment(source);
                break;
            case 'project-comment-inline-save':
                postInlineProjectDiscussion(source);
                break;
            case 'project-comment-edit':
                editProjectDiscussion(source);
                break;
            case 'project-comment-reply':
                replyProjectDiscussion(source);
                break;
            case 'project-comment-delete':
                deleteProjectDiscussion(source);
                break;
            case 'project-thread-resolve':
                setProjectDiscussionThreadStatus(source, 'resolved');
                break;
            case 'project-thread-reopen':
                setProjectDiscussionThreadStatus(source, 'open');
                break;
            case 'open-context-discussion':
                openContextDiscussion(source);
                break;
            case 'share-context-message':
                openShareContextToMessages(source);
                break;
            case 'share-context-message-save':
                saveShareContextToMessages(source);
                break;
            case 'message-convert-work-save':
                if (window.PMSMessagesPage && typeof window.PMSMessagesPage.saveConvertWork === 'function') window.PMSMessagesPage.saveConvertWork(source);
                break;
            case 'message-link-work-save':
                if (window.PMSMessagesPage && typeof window.PMSMessagesPage.saveLinkWork === 'function') window.PMSMessagesPage.saveLinkWork(source);
                break;
            case 'message-add-comment-save':
                if (window.PMSMessagesPage && typeof window.PMSMessagesPage.saveMessageComment === 'function') window.PMSMessagesPage.saveMessageComment(source);
                break;
            case 'context-comment-save':
                saveContextComment(source);
                break;
            case 'context-mention-select':
                insertContextMention(source);
                break;
            case 'context-mention-remove':
                removeContextMention(source);
                break;
            case 'context-copy-link':
                copyContextDiscussionLink(source, '');
                break;
            case 'context-comment-copy-link':
                var contextCommentRow = source.closest('[data-pm-context-comment-id]');
                copyContextDiscussionLink(source, contextCommentRow ? (contextCommentRow.getAttribute('data-pm-context-comment-id') || '') : '');
                break;
            case 'context-attachment-download':
                if (source.getAttribute('data-attachment-id')) {
                    window.location.assign(apiUrl('comments/attachments/download/' + encodeURIComponent(source.getAttribute('data-attachment-id'))));
                }
                break;
            case 'context-comment-edit':
                editContextComment(source);
                break;
            case 'context-comment-reply':
                replyContextComment(source);
                break;
            case 'context-comment-delete':
                deleteContextComment(source);
                break;
            case 'context-thread-resolve':
                setContextThreadStatus(source, 'resolved');
                break;
            case 'context-thread-reopen':
                setContextThreadStatus(source, 'open');
                break;
            case 'context-comment-refresh':
                refreshContextDiscussion({});
                break;
            case 'context-comment-cancel-edit':
                refreshContextDiscussion({});
                break;
            case 'upload-document':
                openDocumentUploadDrawer(source);
                break;
            case 'document-upload-save':
                saveDocumentUpload(source);
                break;
            case 'upload-document-version':
                openDrawer('Upload New Version', documentVersionDrawerBody(source.getAttribute('data-document-id') || '', source.getAttribute('data-document-title') || 'Document'));
                break;
            case 'document-version-save':
                saveDocumentVersion(source);
                break;
            case 'download-document':
                if (source.getAttribute('data-document-id')) {
                    window.location.assign(apiUrl('documents/download/' + encodeURIComponent(source.getAttribute('data-document-id'))));
                }
                break;
            case 'open-board':
                var boardScope = source ? source.closest('[data-project-detail-id]') : null;
                var boardProjectId = boardScope ? Number(boardScope.getAttribute('data-project-detail-id') || 0) : 0;
                if (boardProjectId > 0) {
                    openSearchResult({ mode: 'shell', page: 'board', project_id: boardProjectId, params: { pm_board_project_id: boardProjectId } });
                } else {
                    loadPage('board', true);
                }
                break;
            case 'open-project-timeline':
                var timelineScope = source.closest('[data-project-detail-id]');
                var timelineProjectId = timelineScope ? Number(timelineScope.getAttribute('data-project-detail-id') || 0) : 0;
                if (timelineProjectId > 0) {
                    openSearchResult({ mode: 'shell', page: 'timeline', project_id: timelineProjectId, params: { pm_timeline_project_id: timelineProjectId } });
                } else {
                    loadPage('timeline', true);
                }
                break;
            case 'create-project':
                createProjectFromWizard(source);
                break;
            case 'profile-settings':
                loadPage('settings', true).then(function () {
                    window.setTimeout(function () {
                        var profileTab = document.querySelector('[data-settings-tab="profile"]');
                        if (profileTab) profileTab.click();
                    }, 0);
                });
                break;
            case 'profile-help':
                openModal('Project Management Help', 'PMS core workflows are database-driven. Settings control company configuration; Roles & Permissions control ERP module access and project-scoped roles.');
                break;
            case 'feature-disabled':
            case 'placeholder-action':
                openModal('Planned capability', 'This action belongs to a capability that is not part of the current PMS baseline. Core project workflows remain available.');
                break;
            default:
                if (action) {
                    showToast('Action unavailable', 'This PMS control is not connected to an active workflow.', 'warning');
                }
                break;
        }
    }

    function switchLocalTab(tabButton) {
        var group = tabButton.getAttribute('data-pm-local-tab');
        var target = tabButton.getAttribute('data-pm-target');
        var scope = tabButton.closest('.pm-drawer, .pm-modal-card, .pm-ui-page') || document;
        if (!group || !target) {
            return;
        }
        qsa('[data-pm-local-tab="' + group + '"]', scope).forEach(function (tab) {
            tab.classList.toggle('pm-is-active', tab === tabButton);
        });
        qsa('[data-pm-local-panel="' + group + '"]', scope).forEach(function (panel) {
            panel.classList.toggle('pm-is-active', panel.getAttribute('data-pm-panel') === target);
        });
        // Below about 1024px the tab strip becomes a horizontal scroller. Without
        // this the strip never moves, so activating a later tab leaves the
        // selected tab off-screen and no tab appears active at all.
        var strip = tabButton.closest('[data-pm-local-tabs]');
        if (strip && strip.scrollWidth > strip.clientWidth + 4) {
            var stripBox = strip.getBoundingClientRect();
            var tabBox = tabButton.getBoundingClientRect();
            if (tabBox.left < stripBox.left) {
                strip.scrollLeft -= (stripBox.left - tabBox.left) + 16;
            } else if (tabBox.right > stripBox.right) {
                strip.scrollLeft += (tabBox.right - stripBox.right) + 16;
            }
        }
        if (group === 'project-full' && typeof URL !== 'undefined' && window.history && window.history.replaceState) {
            try {
                var currentUrl = new URL(window.location.href);
                if (target && target !== 'overview') currentUrl.searchParams.set('pm_project_panel', target);
                else currentUrl.searchParams.delete('pm_project_panel');
                window.history.replaceState({}, '', currentUrl.toString());
            } catch (ignore) {}
        }
        initLucide();
    }

    function setWizardStep(wizard, step) {
        step = Math.max(1, Math.min(5, parseInt(step, 10) || 1));
        wizard.setAttribute('data-step', String(step));
        qsa('[data-pm-wizard-step]', wizard).forEach(function (button) {
            button.classList.toggle('pm-is-active', parseInt(button.getAttribute('data-pm-wizard-step'), 10) === step);
        });
        qsa('[data-pm-wizard-panel]', wizard).forEach(function (panel) {
            panel.classList.toggle('pm-is-active', parseInt(panel.getAttribute('data-pm-wizard-panel'), 10) === step);
        });
        qsa('[data-pm-wizard-prev]', wizard).forEach(function (button) {
            button.disabled = step <= 1;
        });
        qsa('[data-pm-wizard-next]', wizard).forEach(function (button) {
            button.hidden = step >= 5;
        });
        qsa('.pm-wizard-create', wizard).forEach(function (button) {
            button.hidden = step < 5;
        });
    }

    function selectWizardTemplate(button, quiet) {
        var wizard = button.closest('[data-pm-wizard]');
        var template = button.getAttribute('data-pm-wizard-template') || 'Internal Company Project';
        if (!wizard) {
            return;
        }
        wizard.setAttribute('data-selected-template', template);
        wizard.setAttribute('data-selected-template-key', button.getAttribute('data-pm-wizard-template-key') || '');
        qsa('[data-pm-wizard-template]', wizard).forEach(function (item) {
            item.classList.toggle('pm-is-selected', item === button);
        });
        qsa('[data-pm-selected-template-label], [data-pm-review-template]', wizard).forEach(function (label) {
            label.textContent = template;
        });
        var meta = templateMeta(template);
        qsa('[data-pm-template-features]', wizard).forEach(function (node) {
            node.innerHTML = featureChips(meta.features);
        });
        qsa('[data-pm-template-board]', wizard).forEach(function (node) {
            node.innerHTML = featureChips(meta.board);
        });
        qsa('[data-pm-template-work-types]', wizard).forEach(function (node) {
            node.innerHTML = featureChips(meta.workTypes);
        });
        qsa('[data-pm-template-meetings]', wizard).forEach(function (node) {
            node.innerHTML = featureChips(meta.meetingTypes);
        });
        qsa('[data-pm-template-milestones]', wizard).forEach(function (node) {
            node.innerHTML = featureChips(meta.milestones);
        });
        if (!quiet) showToast('Preset selected', template + ' will seed this project. Existing projects remain independent.', 'success');
    }

    function workTypeFieldInputs(type, values) {
        type = type || 'Task';
        values = values || {};
        var tf = values.typeFields || values.type_fields || values;
        var value = function (key, fallback) {
            var directMap = {
                severity: values.severity,
                environment: values.environment,
                story_points: values.storyPoints || values.story_points,
                acceptance_summary: values.acceptanceSummary || values.acceptance_summary
            };
            var v = directMap[key];
            if (v === undefined || v === null || v === '') {
                v = tf && tf[key] !== undefined ? tf[key] : fallback;
            }
            return v === undefined || v === null ? '' : String(v);
        };
        var selected = function (current, option) { return String(current || '') === String(option) ? ' selected' : ''; };
        var checked = function (v) { return v === true || v === 1 || String(v).toLowerCase() === 'yes' || String(v) === '1' ? ' checked' : ''; };

        if (type === 'Bug' || /Quality Issue/i.test(type)) {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Severity</label><select data-pm-direct-field="severity"><option' + selected(value('severity', 'High'), 'Critical') + '>Critical</option><option' + selected(value('severity', 'High'), 'High') + '>High</option><option' + selected(value('severity', 'High'), 'Medium') + '>Medium</option><option' + selected(value('severity', 'High'), 'Low') + '>Low</option></select></div><div class="pm-field"><label>Environment</label><input type="text" value="' + escapeHtml(value('environment', '')) + '" placeholder="Browser / device / workstation / version" data-pm-direct-field="environment"></div></div>' +
                '<div class="pm-field"><label>Steps to Reproduce / Observe</label><textarea rows="3" placeholder="Step 1, Step 2, Step 3" data-pm-type-field="steps_to_reproduce">' + escapeHtml(value('steps_to_reproduce', '')) + '</textarea></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Expected Result</label><input type="text" value="' + escapeHtml(value('expected_result', '')) + '" placeholder="What should happen?" data-pm-type-field="expected_result"></div><div class="pm-field"><label>Actual Result</label><input type="text" value="' + escapeHtml(value('actual_result', '')) + '" placeholder="What happened?" data-pm-type-field="actual_result"></div></div>';
        }
        if (type === 'Story') {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Persona</label><input type="text" value="' + escapeHtml(value('persona', '')) + '" placeholder="As a..." data-pm-type-field="persona"></div><div class="pm-field"><label>Story Points</label><select data-pm-direct-field="story_points"><option value="">Unestimated</option>' + [1,2,3,5,8,13,21].map(function (pt) { return '<option value="' + pt + '"' + selected(value('story_points', ''), String(pt)) + '>' + pt + '</option>'; }).join('') + '</select><small class="pm-field-hint">Relative complexity, not hours.</small></div></div>' +
                '<div class="pm-field"><label>Business Value</label><textarea rows="3" placeholder="Why this story matters" data-pm-type-field="business_value">' + escapeHtml(value('business_value', '')) + '</textarea></div>' +
                '<div class="pm-field"><label>Acceptance Summary</label><textarea rows="3" placeholder="High-level definition of acceptable completion" data-pm-direct-field="acceptance_summary">' + escapeHtml(value('acceptance_summary', '')) + '</textarea></div>' +
                '<div class="pm-field"><label>Acceptance Criteria Starter</label><textarea rows="3" placeholder="One criterion per line" data-pm-criteria-starter></textarea></div>';
        }
        if (type === 'Feature' || /Custom Type/i.test(type)) {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Feature Area</label><input type="text" value="' + escapeHtml(value('feature_area', '')) + '" placeholder="Template / Reports / Board" data-pm-type-field="feature_area"></div><div class="pm-field"><label>Release Target</label><input type="text" value="' + escapeHtml(value('release_target', '')) + '" placeholder="Phase / release" data-pm-type-field="release_target"></div></div>' +
                '<div class="pm-field"><label>Delivery Notes</label><textarea rows="3" placeholder="Important completion or rollout notes" data-pm-type-field="delivery_notes">' + escapeHtml(value('delivery_notes', '')) + '</textarea></div>';
        }
        if (type === 'Issue' || /Exception|Service Issue/i.test(type)) {
            return '' +
                '<div class="pm-field"><label>Impact</label><textarea rows="3" placeholder="What is impacted?" data-pm-type-field="impact">' + escapeHtml(value('impact', '')) + '</textarea></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Dependency</label><input type="text" value="' + escapeHtml(value('dependency', '')) + '" placeholder="Vendor / material / decision" data-pm-type-field="dependency"></div><div class="pm-field"><label>Decision Owner</label><input type="text" value="' + escapeHtml(value('decision_owner', '')) + '" placeholder="Who can unblock?" data-pm-type-field="decision_owner"></div></div>';
        }
        if (type === 'Change Request') {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Change Impact</label><select data-pm-type-field="change_impact"><option' + selected(value('change_impact', 'Scope'), 'Scope') + '>Scope</option><option' + selected(value('change_impact', 'Scope'), 'Timeline') + '>Timeline</option><option' + selected(value('change_impact', 'Scope'), 'Cost') + '>Cost</option><option' + selected(value('change_impact', 'Scope'), 'Quality') + '>Quality</option></select></div><div class="pm-field"><label>Approval Needed</label><select data-pm-type-field="approval_needed"><option' + selected(value('approval_needed', 'Yes'), 'Yes') + '>Yes</option><option' + selected(value('approval_needed', 'Yes'), 'No') + '>No</option></select></div></div>' +
                '<div class="pm-field"><label>Reason</label><textarea rows="3" placeholder="Why is this change needed?" data-pm-type-field="change_reason">' + escapeHtml(value('change_reason', '')) + '</textarea></div>';
        }
        if (type === 'Risk Action') {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Risk Level</label><select data-pm-type-field="risk_level"><option' + selected(value('risk_level', 'High'), 'High') + '>High</option><option' + selected(value('risk_level', 'High'), 'Medium') + '>Medium</option><option' + selected(value('risk_level', 'High'), 'Low') + '>Low</option></select></div><div class="pm-field"><label>Mitigation Owner</label><input type="text" value="' + escapeHtml(value('mitigation_owner', '')) + '" placeholder="Owner" data-pm-type-field="mitigation_owner"></div></div>' +
                '<div class="pm-field"><label>Mitigation Plan</label><textarea rows="3" placeholder="How will this risk be reduced?" data-pm-type-field="mitigation_plan">' + escapeHtml(value('mitigation_plan', '')) + '</textarea></div>';
        }
        if (type === 'Meeting Action') {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Meeting</label><input type="text" value="' + escapeHtml(value('meeting', '')) + '" placeholder="Meeting name" data-pm-type-field="meeting"></div><div class="pm-field"><label>Action Context</label><input type="text" value="' + escapeHtml(value('action_context', '')) + '" placeholder="Decision / follow-up" data-pm-type-field="action_context"></div></div>' +
                '<div class="pm-field"><label>Decision / Minutes Link</label><textarea rows="3" placeholder="Meeting decision or note context" data-pm-type-field="meeting_note">' + escapeHtml(value('meeting_note', '')) + '</textarea></div>';
        }
        if (/Site Task|Inspection Item|Material Dependency|Contractor Action/i.test(type)) {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Site Area</label><input type="text" value="' + escapeHtml(value('site_area', '')) + '" data-pm-type-field="site_area"></div><div class="pm-field"><label>Contractor</label><input type="text" value="' + escapeHtml(value('contractor', '')) + '" data-pm-type-field="contractor"></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Material Dependency</label><input type="text" value="' + escapeHtml(value('material_dependency', '')) + '" data-pm-type-field="material_dependency"></div><div class="pm-field"><label><input type="checkbox" data-pm-type-field="inspection_required"' + checked(value('inspection_required', '')) + '> Inspection required</label></div></div>' +
                '<div class="pm-field"><label>Site Note</label><textarea rows="3" data-pm-type-field="site_note">' + escapeHtml(value('site_note', '')) + '</textarea></div>';
        }
        if (/Stage Task|Batch Check|Maintenance Action/i.test(type)) {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Production Stage</label><input type="text" value="' + escapeHtml(value('production_stage', '')) + '" data-pm-type-field="production_stage"></div><div class="pm-field"><label>Workstation</label><input type="text" value="' + escapeHtml(value('workstation', '')) + '" data-pm-type-field="workstation"></div></div>' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Batch / Reference</label><input type="text" value="' + escapeHtml(value('batch_reference', '')) + '" data-pm-type-field="batch_reference"></div><div class="pm-field"><label><input type="checkbox" data-pm-type-field="quality_check_required"' + checked(value('quality_check_required', '')) + '> Quality check required</label></div></div>' +
                '<div class="pm-field"><label><input type="checkbox" data-pm-type-field="rework_flag"' + checked(value('rework_flag', '')) + '> Rework required</label></div>';
        }
        if (type === 'Checklist Item') {
            return '' +
                '<div class="pm-field"><label>Checklist Group</label><input type="text" value="' + escapeHtml(value('checklist_group', '')) + '" placeholder="Inspection / Sign-off / Review" data-pm-type-field="checklist_group"></div>' +
                '<div class="pm-field"><label>Completion Criteria</label><textarea rows="3" placeholder="How will this checklist item be verified?" data-pm-type-field="completion_criteria">' + escapeHtml(value('completion_criteria', '')) + '</textarea></div>';
        }
        if (type === 'Sub-task') {
            return '' +
                '<div class="pm-drawer-grid-2"><div class="pm-field"><label>Sequence</label><input type="number" min="1" value="' + escapeHtml(value('sequence', '')) + '" placeholder="1" data-pm-type-field="sequence"></div><div class="pm-field"><label>Execution Step</label><input type="text" value="' + escapeHtml(value('execution_step', '')) + '" placeholder="Small delivery step" data-pm-type-field="execution_step"></div></div>' +
                '<div class="pm-field"><label>Sub-task Notes</label><textarea rows="3" data-pm-type-field="subtask_notes">' + escapeHtml(value('subtask_notes', '')) + '</textarea></div>';
        }
        return '' +
            '<div class="pm-ui-chip-row"><span class="pm-status-chip">Checklist</span><span class="pm-status-chip">Owner</span><span class="pm-status-chip">Due date</span><span class="pm-status-chip">Comments</span></div>' +
            '<div class="pm-field"><label>Checklist Starter</label><textarea rows="3" placeholder="Add initial checklist items, one per line" data-pm-checklist-starter></textarea></div>' +
            '<div class="pm-field"><label>Execution Notes</label><textarea rows="3" data-pm-type-field="execution_notes">' + escapeHtml(value('execution_notes', '')) + '</textarea></div>';
    }

    function updateWorkTypeFields(select) {
        var form = select.closest('form') || select.closest('[data-work-detail-edit-form]');
        var node = form ? (qs('[data-pm-dynamic-work-fields]', form) || qs('.pm-dynamic-fields', form)) : null;
        var type = select.value || 'Task';
        if (node) {
            node.innerHTML = workTypeFieldInputs(type);
        }
    }

    document.addEventListener('click', function (event) {
        var localTab = event.target.closest('[data-pm-local-tab]');
        if (localTab) {
            event.preventDefault();
            switchLocalTab(localTab);
            return;
        }

        var wizardTemplate = event.target.closest('[data-pm-wizard-template]');
        if (wizardTemplate) {
            event.preventDefault();
            selectWizardTemplate(wizardTemplate);
            return;
        }

        var wizardStepButton = event.target.closest('[data-pm-wizard-step]');
        if (wizardStepButton) {
            event.preventDefault();
            var stepWizard = wizardStepButton.closest('[data-pm-wizard]');
            if (stepWizard) {
                setWizardStep(stepWizard, wizardStepButton.getAttribute('data-pm-wizard-step'));
            }
            return;
        }

        var wizardNext = event.target.closest('[data-pm-wizard-next]');
        if (wizardNext) {
            event.preventDefault();
            var nextWizard = wizardNext.closest('[data-pm-wizard]');
            if (nextWizard) {
                setWizardStep(nextWizard, (parseInt(nextWizard.getAttribute('data-step') || '1', 10) || 1) + 1);
            }
            return;
        }

        var wizardPrev = event.target.closest('[data-pm-wizard-prev]');
        if (wizardPrev) {
            event.preventDefault();
            var prevWizard = wizardPrev.closest('[data-pm-wizard]');
            if (prevWizard) {
                setWizardStep(prevWizard, (parseInt(prevWizard.getAttribute('data-step') || '1', 10) || 1) - 1);
            }
            return;
        }

        var togglePill = event.target.closest('[data-pm-toggle-pill]');
        if (togglePill) {
            event.preventDefault();
            togglePill.classList.toggle('is-on');
            showToast('Feature flag updated', togglePill.textContent.trim() + ' updated for this workspace.', 'success');
            return;
        }

        var resetButton = event.target.closest('[data-pm-filter-reset]');
        if (resetButton) {
            event.preventDefault();
            var root = resetButton.closest('.pm-ui-page') || pageHost || document;
            qsa('[data-pm-local-filter]', root).forEach(function (field) {
                field.value = '';
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
            applySearch();
            showToast('Filters reset', 'Page filters have been cleared.', 'success');
            return;
        }

        var filterShortcut = event.target.closest('[data-pm-local-filter-shortcut]');
        if (filterShortcut) {
            event.preventDefault();
            var filterRoot = filterShortcut.closest('.pm-ui-page') || pageHost || document;
            var filterName = filterShortcut.getAttribute('data-pm-local-filter-shortcut') || '';
            var filterValue = filterShortcut.getAttribute('data-value') || '';
            var filterField = qs('[data-pm-local-filter="' + filterName + '"]', filterRoot);
            if (filterField) {
                filterField.value = filterValue;
                filterField.dispatchEvent(new Event('input', { bubbles: true }));
                filterField.dispatchEvent(new Event('change', { bubbles: true }));
                applyPageLocalFilters(filterRoot);
                applySearch();
                showToast('Workflow filter applied', filterValue ? ('Showing ' + filterValue + ' work items.') : 'Showing all work items.', 'success');
            }
            return;
        }

        var notificationOpen = event.target.closest('[data-pm-notification-open]');
        if (notificationOpen) {
            event.preventDefault();
            var notification = {};
            try { notification = JSON.parse(decodeURIComponent(notificationOpen.getAttribute('data-pm-notification') || '')); } catch (ignore) {}
            openNotification(notification);
            return;
        }

        if (event.target.closest('[data-pm-notifications-read-all]')) {
            event.preventDefault();
            apiPost('notifications/read-all', { category: 'all' }).then(function (data) {
                renderTopbarNotifications((data && data.summary) || { unread: 0, recent: [] });
                if (getHashPage() === 'inbox') loadPage('inbox', false);
            }).catch(function (error) {
                showToast('Notifications not updated', error.message || 'Unable to mark notifications read.', 'danger');
            });
            return;
        }

        var pageLink = event.target.closest('[data-pm-page]');
        if (pageLink) {
            event.preventDefault();
            var targetPage = pageLink.getAttribute('data-pm-page') || 'dashboard';
            if (!canOpenPage(targetPage)) {
                showPageError('Your ERP role does not permit access to this Project Management page.', 403);
                return;
            }
            loadPage(targetPage, true);
            return;
        }

        var actionButton = event.target.closest('[data-pm-action]');
        if (actionButton) {
            event.preventDefault();
            var actionName = actionButton.getAttribute('data-pm-action') || '';
            if (!canUseAction(actionName)) {
                showToast('Permission required', 'Your ERP PMS permissions do not allow this action.', 'warning');
                return;
            }
            handleAction(actionName, actionButton);
            return;
        }

        var dropdownToggle = event.target.closest('[data-pm-dropdown-toggle]');
        if (dropdownToggle) {
            event.preventDefault();
            var dropdown = dropdownToggle.closest('.pm-dropdown');
            if (dropdown) {
                var isOpen = dropdown.classList.contains('pm-is-open');
                closeDropdowns(dropdown);
                dropdown.classList.toggle('pm-is-open', !isOpen);
                if (!isOpen && dropdownToggle.getAttribute('data-pm-dropdown-toggle') === 'notifications') {
                    refreshNotifications(false);
                }
            }
            return;
        }

        if (event.target.closest('[data-pm-sidebar-open]')) {
            event.preventDefault();
            if (shell) {
                shell.classList.add('pm-sidebar-open');
            }
            return;
        }

        if (event.target.closest('[data-pm-sidebar-close]')) {
            event.preventDefault();
            if (shell) {
                shell.classList.remove('pm-sidebar-open');
            }
            return;
        }

        if (event.target.closest('[data-pm-drawer-close]')) {
            event.preventDefault();
            closeDrawer();
            return;
        }

        if (event.target.closest('[data-pm-modal-close]')) {
            event.preventDefault();
            closeModal();
            return;
        }

        if (!event.target.closest('.pm-dropdown')) {
            closeDropdowns();
        }
    });

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && String(event.key || '').toLowerCase() === 'k') {
            event.preventDefault();
            if (globalSearch) {
                globalSearch.focus();
                globalSearch.select();
            }
            return;
        }
        if (event.key === 'Escape') {
            closeDropdowns();
            closeDrawer();
            closeModal();
            if (shell) {
                shell.classList.remove('pm-sidebar-open');
            }
        }
    });

    if (globalSearch) {
        globalSearch.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            openGlobalSearchPage(globalSearch.value);
        });
    }

    function applyPageLocalFilters(root) {
        root = root || pageHost || document;

        var projectText = qs('[data-pm-local-filter="project-text"]', root);
        var projectTemplate = qs('[data-pm-local-filter="project-template"]', root);
        var projectStatus = qs('[data-pm-local-filter="project-status"]', root);
        var projectHealth = qs('[data-pm-local-filter="project-health"]', root);
        var projectOwner = qs('[data-pm-local-filter="project-owner"]', root);
        var projectPriority = qs('[data-pm-local-filter="project-priority"]', root);
        if (projectText || projectTemplate || projectStatus || projectHealth || projectOwner || projectPriority) {
            var text = projectText ? projectText.value.trim().toLowerCase() : '';
            var template = projectTemplate ? projectTemplate.value : '';
            var status = projectStatus ? projectStatus.value : '';
            var health = projectHealth ? projectHealth.value : '';
            var owner = projectOwner ? projectOwner.value : '';
            var priority = projectPriority ? projectPriority.value : '';
            qsa('[data-project-template]', root).forEach(function (item) {
                var itemText = (item.getAttribute('data-pm-search-text') || item.textContent || '').toLowerCase();
                var ok = (!text || itemText.indexOf(text) !== -1) &&
                    (!template || item.getAttribute('data-project-template') === template) &&
                    (!status || item.getAttribute('data-project-status') === status) &&
                    (!health || item.getAttribute('data-project-health') === health) &&
                    (!owner || item.getAttribute('data-project-owner') === owner) &&
                    (!priority || item.getAttribute('data-project-priority') === priority);
                item.classList.toggle('pm-ui-hidden', !ok);
            });
            updateProjectCounts(root);
        }

        var workText = qs('[data-pm-local-filter="work-text"]', root);
        var workStatus = qs('[data-pm-local-filter="work-status"]', root);
        var workType = qs('[data-pm-local-filter="work-type"]', root);
        var workProject = qs('[data-pm-local-filter="work-project"]', root);
        var workPriority = qs('[data-pm-local-filter="work-priority"]', root);
        var workOwner = qs('[data-pm-local-filter="work-owner"]', root);
        if (workText || workStatus || workType || workProject || workPriority || workOwner) {
            var wt = workText ? workText.value.trim().toLowerCase() : '';
            var ws = workStatus ? workStatus.value : '';
            var wty = workType ? workType.value : '';
            var wp = workProject ? workProject.value : '';
            var wpr = workPriority ? workPriority.value : '';
            var wo = workOwner ? workOwner.value : '';
            qsa('[data-work-code]', root).forEach(function (item) {
                var haystack = (item.getAttribute('data-pm-search-text') || item.textContent || '').toLowerCase();
                var ok = (!wt || haystack.indexOf(wt) !== -1) &&
                    (!ws || item.getAttribute('data-work-status') === ws) &&
                    (!wty || item.getAttribute('data-work-type') === wty) &&
                    (!wp || item.getAttribute('data-work-project') === wp) &&
                    (!wpr || item.getAttribute('data-work-priority') === wpr) &&
                    (!wo || item.getAttribute('data-work-owner') === wo);
                item.classList.toggle('pm-ui-hidden', !ok);
            });
            updateWorkCounts(root);
        }

        var docText = qs('[data-pm-local-filter="doc-text"]', root);
        var docType = qs('[data-pm-local-filter="doc-type"]', root);
        var docStatus = qs('[data-pm-local-filter="doc-status"]', root);
        if (docText || docType || docStatus) {
            var dt = docText ? docText.value.trim().toLowerCase() : '';
            var dty = docType ? docType.value : '';
            var ds = docStatus ? docStatus.value : '';
            qsa('[data-doc-type]', root).forEach(function (item) {
                var textValue = (item.getAttribute('data-pm-search-text') || item.textContent || '').toLowerCase();
                var ok = (!dt || textValue.indexOf(dt) !== -1) && (!dty || item.getAttribute('data-doc-type') === dty) && (!ds || item.getAttribute('data-doc-status') === ds);
                item.classList.toggle('pm-ui-hidden', !ok);
            });
        }
    }

    function syncProjectsFromBackend(root) {
        root = root || pageHost || document;
        if (!qs('[data-pm-page-root="projects"]', root)) {
            return;
        }
        var loadingCards = qs('[data-pm-project-cards]', root);
        var loadingTable = qs('[data-pm-project-table]', root);
        qsa('[data-pm-project-empty], [data-pm-no-results]', root).forEach(function (node) { node.hidden = true; });
        if (loadingCards) {
            loadingCards.innerHTML = '<div class="pm-ui-empty" role="status" aria-live="polite"><strong>Loading projects</strong><span>Reading your accessible project portfolio…</span></div>';
        }
        if (loadingTable) {
            loadingTable.innerHTML = '<tr><td colspan="8"><div class="pm-ui-empty" role="status" aria-live="polite"><strong>Loading projects</strong><span>Reading your accessible project portfolio…</span></div></td></tr>';
        }
        apiGet('projects/data')
            .then(function (data) {
                var projects = (data.projects || []).map(projectFromApi);
                var canCreate = Number(data.can_create || 0) === 1;
                qsa('[data-pm-action="open-new-project"]', root).forEach(function (button) { button.hidden = !canCreate; });
                var cards = qs('[data-pm-project-cards]', root);
                var table = qs('[data-pm-project-table]', root);
                if (cards) {
                    cards.innerHTML = projects.map(projectCardHtml).join('');
                }
                if (table) {
                    table.innerHTML = projects.map(projectTableRowHtml).join('');
                }
                setSelectOptions(qs('[data-pm-local-filter="project-owner"]', root), uniqueValues(projects, function (project) { return project.owner; }), 'All owners');
                setSelectOptions(qs('[data-pm-local-filter="project-template"]', root), uniqueValues(projects, function (project) { return project.template; }), 'All starting presets');
                setSelectOptions(qs('[data-pm-local-filter="project-status"]', root), uniqueValues(projects, function (project) { return project.status; }), 'All statuses');
                setSelectOptions(qs('[data-pm-local-filter="project-health"]', root), uniqueValues(projects, function (project) { return project.health; }), 'All health');
                setSelectOptions(qs('[data-pm-local-filter="project-priority"]', root), uniqueValues(projects, function (project) { return project.priority; }), 'All priorities');
                updateProjectCounts(root);
                applyPageLocalFilters(root);
                applySearch();
                initLucide();
            })
            .catch(function (error) {
                var cards = qs('[data-pm-project-cards]', root);
                var table = qs('[data-pm-project-table]', root);
                if (cards) { cards.innerHTML = ''; }
                if (table) { table.innerHTML = ''; }
                updateProjectCounts(root);
                showBackendErrorState(root, '[data-pm-project-empty]', 'Projects could not be loaded', error.message || 'Check PMS database connection and routes.');
                showToast('Projects unavailable', 'Backend data could not be loaded; no local fallback data was substituted.', 'danger');
                initLucide();
            });
    }

    function syncWorkItemsFromBackend(root) {
        root = root || pageHost || document;
        if (!qs('[data-pm-page-root="work-items"]', root)) {
            return;
        }
        var loadingCards = qs('[data-pm-work-cards]', root);
        var loadingTable = qs('[data-pm-work-table]', root);
        qsa('[data-pm-work-empty], [data-pm-work-no-results], [data-pm-no-results]', root).forEach(function (node) { node.hidden = true; });
        if (loadingCards) {
            loadingCards.innerHTML = '<div class="pm-ui-empty" role="status" aria-live="polite"><strong>Loading work items</strong><span>Reading work assigned to your accessible projects…</span></div>';
        }
        if (loadingTable) {
            loadingTable.innerHTML = '<tr><td colspan="9"><div class="pm-ui-empty" role="status" aria-live="polite"><strong>Loading work items</strong><span>Reading work assigned to your accessible projects…</span></div></td></tr>';
        }
        apiGet('work-items/data')
            .then(function (data) {
                var items = (data.work_items || []).map(workItemFromApi);
                var cards = qs('[data-pm-work-cards]', root);
                var table = qs('[data-pm-work-table]', root);
                if (table) {
                    table.innerHTML = items.map(workItemTableRowHtml).join('');
                }
                if (cards) {
                    cards.innerHTML = items.map(workItemCardHtml).join('');
                }
                setSelectOptions(qs('[data-pm-local-filter="work-project"]', root), uniqueValues(items, function (item) { return item.project; }), 'All projects');
                setSelectOptions(qs('[data-pm-local-filter="work-owner"]', root), uniqueValues(items, function (item) { return item.owner; }), 'All assignees');
                setSelectOptions(qs('[data-pm-local-filter="work-type"]', root), uniqueValues(items, function (item) { return item.type; }), 'All work item types');
                setSelectOptions(qs('[data-pm-local-filter="work-status"]', root), uniqueValues(items, function (item) { return item.status; }), 'All statuses');
                setSelectOptions(qs('[data-pm-local-filter="work-priority"]', root), uniqueValues(items, function (item) { return item.priority; }), 'All priorities');
                renderWorkBacklog(items, root);
                updateWorkCounts(root);
                applyPageLocalFilters(root);
                applySearch();
                initLucide();
            })
            .catch(function (error) {
                var cards = qs('[data-pm-work-cards]', root);
                var table = qs('[data-pm-work-table]', root);
                if (cards) { cards.innerHTML = ''; }
                if (table) { table.innerHTML = ''; }
                renderWorkBacklog([], root);
                updateWorkCounts(root);
                showBackendErrorState(root, '[data-pm-work-empty]', 'Work items could not be loaded', error.message || 'Check PMS database connection and routes.');
                showToast('Work items unavailable', 'Backend data could not be loaded; no local fallback data was substituted.', 'danger');
                initLucide();
            });
    }

    function milestoneStatusLabel(status) {
        var value = String(status || '').toLowerCase().replace(/_/g, ' ');
        if (value === 'planned' || value === 'not started') return 'Not Started';
        if (value === 'in progress') return 'In Progress';
        if (value === 'at risk') return 'At Risk';
        if (value === 'delayed') return 'Delayed';
        if (value === 'completed') return 'Completed';
        if (value === 'cancelled') return 'Cancelled';
        return status || 'Planned';
    }

    function milestoneStatusKey(status) {
        return String(status || '').toLowerCase().replace(/_/g, ' ');
    }

    function milestoneHealthLabel(health) {
        var value = String(health || '').toLowerCase().replace(/_/g, ' ');
        if (value === 'at risk') return 'At Risk';
        if (value === 'delayed') return 'Delayed';
        if (value === 'blocked') return 'Blocked';
        return health || 'Healthy';
    }

    function milestoneDaysText(item) {
        if (!item || !item.dueDate) {
            return 'Due date not set';
        }
        var due = new Date(item.dueDate + 'T00:00:00');
        if (Number.isNaN(due.getTime())) {
            return item.due || 'Due date not set';
        }
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var diff = Math.round((due.getTime() - today.getTime()) / 86400000);
        if (diff < 0) return Math.abs(diff) + ' days overdue';
        if (diff === 0) return 'Due today';
        if (diff === 1) return '1 day left';
        return diff + ' days left';
    }

    function milestoneMatchesFilters(item, filters) {
        var search = String(filters.search || '').toLowerCase();
        var haystack = [item.code, item.title, item.project, item.owner, item.status, item.health, item.description].join(' ').toLowerCase();
        if (search && haystack.indexOf(search) === -1) return false;
        if (filters.project && String(item.projectId) !== String(filters.project)) return false;
        if (filters.owner && String(item.owner) !== String(filters.owner)) return false;
        if (filters.status && milestoneStatusKey(item.status) !== milestoneStatusKey(filters.status)) return false;
        if (filters.risk && String(item.health || '').toLowerCase() !== String(filters.risk || '').toLowerCase()) return false;
        if (filters.due) {
            if (!item.dueDate) return false;
            var due = new Date(item.dueDate + 'T00:00:00');
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            var diff = Math.round((due.getTime() - today.getTime()) / 86400000);
            if (filters.due === 'overdue' && diff >= 0) return false;
            if (filters.due === '7' && (diff < 0 || diff > 7)) return false;
            if (filters.due === '30' && (diff < 0 || diff > 30)) return false;
            if (filters.due === 'future' && diff <= 30) return false;
        }
        return true;
    }

    function readMilestoneFilters(root) {
        root = root || pageHost || document;
        var filters = {};
        qsa('[data-pm-milestone-filter]', root).forEach(function (node) {
            filters[node.getAttribute('data-pm-milestone-filter')] = node.value || '';
        });
        return filters;
    }

    function milestoneProgressBar(value) {
        value = Math.max(0, Math.min(100, parseInt(value, 10) || 0));
        return '<div class="pm-milestone-progress"><span style="--pm-ms-progress:' + value + '%"></span></div><strong>' + value + '%</strong>';
    }

    function milestoneRowCard(item, scoped) {
        var riskClass = String(item.health || '').toLowerCase() === 'delayed' ? 'pm-status-blocked' : statusChipClass(item.health || item.status);
        var actionName = scoped ? 'project-ms-select' : 'open-milestone-detail';
        var meta = [];
        if (!scoped) {
            meta.push('<span><i data-lucide="folder-kanban"></i>' + escapeHtml(item.project || 'Project') + '</span>');
        }
        meta.push('<span><i data-lucide="user-round"></i>' + escapeHtml(item.owner || 'Unassigned') + '</span>');
        meta.push('<span><i data-lucide="calendar-days"></i>' + escapeHtml(item.due || 'Not set') + '</span>');
        meta.push('<span><i data-lucide="link-2"></i>' + escapeHtml(String(item.linkedItems || 0)) + ' linked</span>');
        return '' +
            '<article class="pm-milestone-card-row" data-pm-milestone-row data-milestone-id="' + escapeHtml(item.id) + '" data-pm-action="' + actionName + '" data-pm-search-item data-pm-search-text="' + escapeHtml([item.code, item.title, item.project, item.owner, item.status, item.health].join(' ')) + '">' +
                '<div class="pm-milestone-card-main">' +
                    '<div class="pm-milestone-card-top"><span class="pm-project-code">' + escapeHtml(item.code || 'MS') + '</span><span class="pm-status-chip ' + statusChipClass(item.status) + '">' + escapeHtml(milestoneStatusLabel(item.status)) + '</span></div>' +
                    '<h4>' + escapeHtml(item.title || 'Milestone') + '</h4>' +
                    '<p>' + escapeHtml(item.description || 'No description added yet.') + '</p>' +
                    '<div class="pm-milestone-card-meta">' + meta.join('') + '</div>' +
                '</div>' +
                '<div class="pm-milestone-card-side">' +
                    '<div class="pm-milestone-due-box"><span>Due</span><strong>' + escapeHtml(item.due || 'Not set') + '</strong><em>' + escapeHtml(milestoneDaysText(item)) + '</em></div>' +
                    '<div class="pm-milestone-risk-box"><span>Risk</span><strong><span class="pm-status-chip ' + riskClass + '">' + escapeHtml(milestoneHealthLabel(item.health)) + '</span></strong></div>' +
                    '<div class="pm-milestone-row-progress"><span>Progress</span>' + milestoneProgressBar(item.progress) + '</div>' +
                    '<button class="pm-btn pm-btn-sm" type="button" data-pm-action="' + actionName + '" data-milestone-id="' + escapeHtml(item.id) + '">Open</button>' +
                '</div>' +
            '</article>';
    }

    function milestoneTableRow(item) {
        return milestoneRowCard(item, false);
    }

    function renderMilestoneTimeline(items, scoped) {
        items = Array.isArray(items) ? items : [];
        if (!items.length) {
            return '<div class="pm-table-empty">No milestones match the current filters.</div>';
        }
        return items.map(function (item, index) {
            var progress = Math.max(8, Math.min(100, parseInt(item.progress, 10) || 0));
            var actionName = scoped ? 'project-ms-select' : 'open-milestone-detail';
            return '' +
                '<div class="pm-ms-timeline-row" data-pm-milestone-row data-pm-action="' + actionName + '" data-milestone-id="' + escapeHtml(item.id) + '">' +
                    '<div class="pm-ms-timeline-meta"><strong>' + escapeHtml(item.title) + '</strong><span>' + escapeHtml(item.owner || 'Unassigned') + ' · ' + escapeHtml(item.project) + '</span></div>' +
                    '<div class="pm-ms-timeline-track"><span class="pm-ms-timeline-bar ' + escapeHtml(milestoneStatusKey(item.health).replace(/\s+/g, '-')) + '" style="--pm-ms-offset:' + ((index % 5) * 6) + '%; --pm-ms-width:' + progress + '%"></span></div>' +
                    '<div class="pm-ms-timeline-due"><span class="pm-status-chip ' + statusChipClass(item.status) + '">' + escapeHtml(milestoneStatusLabel(item.status)) + '</span><strong>' + escapeHtml(item.due) + '</strong></div>' +
                '</div>';
        }).join('');
    }

    function renderMilestoneDetail(item, root, detailData) {
        root = root || pageHost || document;
        detailData = detailData || {};
        var detail = qs('[data-pm-milestone-detail]', root);
        if (!detail || !item) return;
        milestonePageState.selectedId = String(item.id || '');
        qsa('[data-pm-milestone-row]', root).forEach(function (row) {
            row.classList.toggle('pm-is-selected', String(row.getAttribute('data-milestone-id')) === String(item.id));
        });
        var members = Array.isArray(detailData.members) ? detailData.members : [];
        var projectWork = Array.isArray(detailData.project_work_items) ? detailData.project_work_items : [];
        var documents = Array.isArray(detailData.documents) ? detailData.documents : [];
        var linkingAvailable = detailData.linking_available !== false && item.linkingAvailable !== false;
        var riskClass = String(item.health || '').toLowerCase().replace(/_/g, ' ') === 'delayed' ? 'pm-status-blocked' : statusChipClass(item.health || item.status);
        var ownerOptions = '<option value="">Unassigned</option>' + members.map(function (member) {
            var userId = member.user_id || '';
            var name = member.display_name || member.name || 'Project Member';
            var selected = (item.ownerUserId && String(userId) === String(item.ownerUserId)) || (!item.ownerUserId && name === item.owner) ? ' selected' : '';
            return '<option value="' + escapeHtml(userId) + '" data-owner-name="' + escapeHtml(name) + '"' + selected + '>' + escapeHtml(name + (member.role_name ? ' · ' + member.role_name : '')) + '</option>';
        }).join('');
        var workOptions = linkingAvailable ? (projectWork.length ? projectWork.map(function (work) {
            var id = work.id || work.work_item_id || '';
            var checked = work.is_milestone_linked ? ' checked' : '';
            return '<label class="pm-ms-link-option"><input type="checkbox" value="' + escapeHtml(id) + '" data-pm-ms-update-work-link' + checked + '><span><strong>' + escapeHtml(((work.item_code || work.code || '') ? (work.item_code || work.code) + ' · ' : '') + (work.title || 'Work Item')) + '</strong><small>' + escapeHtml((work.status || 'No status') + (work.owner_name ? ' · ' + work.owner_name : '')) + '</small></span></label>';
        }).join('') : '<span class="pm-ui-panel-note">This project has no work items yet.</span>') : '<span class="pm-ui-panel-note">Run the Phase 3 milestone-link migration to enable linked work.</span>';
        detail.innerHTML = '' +
            '<div class="pm-ui-panel-head pm-milestone-detail-head"><div><span class="pm-page-eyebrow"><i data-lucide="flag"></i> Selected milestone</span><h3 class="pm-ui-panel-title">Milestone details</h3><p class="pm-ui-panel-note">Edit the checkpoint and connect the project work that drives its progress.</p></div><button class="pm-icon-btn" type="button" data-pm-action="close-milestone-detail" aria-label="Close details"><i data-lucide="x"></i></button></div>' +
            '<div class="pm-milestone-detail-body">' +
                '<div class="pm-ms-detail-hero"><span class="pm-project-code">' + escapeHtml(item.code || 'MS') + '</span><h4>' + escapeHtml(item.title || 'Milestone') + '</h4><p>' + escapeHtml(item.description || 'No milestone description added yet.') + '</p><div class="pm-chip-row"><span class="pm-status-chip ' + statusChipClass(item.status) + '">' + escapeHtml(milestoneStatusLabel(item.status)) + '</span><span class="pm-status-chip ' + riskClass + '">' + escapeHtml(milestoneHealthLabel(String(item.health || '').replace(/_/g, ' '))) + '</span></div></div>' +
                '<div class="pm-ms-detail-grid"><div><span>Project</span><strong>' + escapeHtml(item.project || 'Project') + '</strong><em>' + escapeHtml(item.projectCode || '') + '</em></div><div><span>Owner</span><strong>' + escapeHtml(item.owner || 'Unassigned') + '</strong><em>Project member</em></div><div><span>Due date</span><strong>' + escapeHtml(item.due || 'Not set') + '</strong><em>' + escapeHtml(milestoneDaysText(item)) + '</em></div><div><span>Linked work</span><strong>' + escapeHtml(String(item.linkedCompletedItems || 0)) + ' / ' + escapeHtml(String(Math.max(0, (item.linkedItems || 0) - (item.linkedCancelledItems || 0)))) + ' effective scope</strong><em>' + escapeHtml(String(item.linkedCancelledItems || 0)) + ' cancelled · ' + escapeHtml(String(item.linkedBlockedItems || 0)) + ' blocked · ' + escapeHtml(String(item.linkedOverdueItems || 0)) + ' overdue</em></div></div>' +
                '<div class="pm-ms-detail-progress"><div class="pm-ms-progress-head"><span>Progress ' + (item.progressSource === 'linked_work' ? '· calculated from linked work' : '· manual') + '</span><strong>' + escapeHtml(String(item.progress || 0)) + '%</strong></div>' + milestoneProgressBar(item.progress) + '</div>' +
                '<form class="pm-ms-quick-update" data-pm-milestone-update-form data-milestone-id="' + escapeHtml(item.id) + '">' +
                    '<div class="pm-ms-section-title"><i data-lucide="sliders-horizontal"></i><span>Milestone update</span></div>' +
                    '<div class="pm-field"><label>Milestone Name</label><input type="text" name="title" value="' + escapeHtml(item.title || '') + '"></div>' +
                    '<div class="pm-field"><label>Description / Completion Criteria</label><textarea rows="3" name="description">' + escapeHtml(item.description || '') + '</textarea></div>' +
                    '<div class="pm-grid-2"><div class="pm-field"><label>Status</label><select name="status"><option value="planned">Planned</option><option value="in_progress">In Progress</option><option value="at_risk">At Risk</option><option value="delayed">Delayed</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div><div class="pm-field"><label>Health</label><select name="health"><option value="healthy">Healthy</option><option value="at_risk">At Risk</option><option value="delayed">Delayed</option><option value="blocked">Blocked</option></select></div></div>' +
                    '<div class="pm-grid-2"><div class="pm-field"><label>Start date</label><input type="date" name="start_date" value="' + escapeHtml(item.startDate || '') + '"></div><div class="pm-field"><label>Due date</label><input type="date" name="due_date" value="' + escapeHtml(item.dueDate || '') + '"></div></div>' +
                    '<div class="pm-grid-2"><div class="pm-field"><label>Owner</label><select name="owner_user_id">' + ownerOptions + '</select></div><div class="pm-field"><label>Manual Progress %</label><input type="number" min="0" max="100" name="progress" value="' + escapeHtml(String(item.manualProgress || item.progress || 0)) + '"' + (item.linkedItems > 0 ? ' disabled' : '') + '><small class="pm-ui-panel-note">' + (item.linkedItems > 0 ? 'Progress is calculated from linked work.' : 'Used until work items are linked.') + '</small></div></div>' +
                    '<div class="pm-field"><label>Linked Work Items</label><div class="pm-ms-link-picker pm-ms-link-picker-detail">' + workOptions + '</div></div>' +
                    '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="save-milestone-update"><i data-lucide="save"></i> Save Milestone</button>' +
                '</form>' +
                '<div class="pm-ui-panel pm-ms-detail-documents"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Milestone documents</h3><p class="pm-ui-panel-note">Files linked directly to this checkpoint.</p></div><button class="pm-btn pm-btn-soft" type="button" data-pm-action="upload-document" data-document-project-id="' + escapeHtml(item.projectId || item.project_id || '') + '" data-document-link-type="milestone" data-document-link-id="' + escapeHtml(item.id || '') + '"><i data-lucide="paperclip"></i> Attach</button></div><div class="pm-ui-scroll-list">' + workDocumentHtml(documents) + '</div></div>' +
            '</div>';
        var statusSelect = qs('select[name="status"]', detail);
        var healthSelect = qs('select[name="health"]', detail);
        if (statusSelect) statusSelect.value = milestoneStatusKey(item.status).replace(/ /g, '_') || 'planned';
        if (healthSelect) healthSelect.value = String(item.storedHealth || item.health || 'healthy').toLowerCase().replace(/ /g, '_');
        var activityHost = qs('[data-pm-milestone-activity]', root);
        if (activityHost && Array.isArray(detailData.activity)) {
            activityHost.innerHTML = detailData.activity.length ? detailData.activity.map(function (activity) {
                return '<div class="pm-ui-row"><span class="pm-ui-dot cyan"></span><div><div class="pm-ui-row-title">' + escapeHtml(activity.message || 'Milestone updated') + '</div><div class="pm-ui-row-sub">' + escapeHtml((activity.actor_name || 'ERP User') + ' · ' + (activity.created_at || '')) + '</div></div></div>';
            }).join('') : '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="activity"></i><strong>No milestone activity yet</strong><span>Changes to this milestone will appear here.</span></div>';
        }
        initLucide();
    }

    function updateMilestoneSummaries(root, items) {
        root = root || pageHost || document;
        items = Array.isArray(items) ? items : [];
        var counts = { total: items.length, planned: 0, active: 0, risk: 0, delayed: 0, completed: 0 };
        items.forEach(function (item) {
            var status = milestoneStatusKey(item.status);
            var health = String(item.health || '').toLowerCase();
            if (status === 'planned' || status === 'not started') counts.planned += 1;
            if (status === 'in progress') counts.active += 1;
            if (status === 'completed') counts.completed += 1;
            if (status === 'delayed' || health === 'delayed') counts.delayed += 1;
            if (status === 'at risk' || health === 'at risk') counts.risk += 1;
        });
        Object.keys(counts).forEach(function (key) {
            qsa('[data-ms-count="' + key + '"]', root).forEach(function (node) { node.textContent = String(counts[key]); });
        });
        qsa('[data-pm-milestone-visible]', root).forEach(function (node) { node.textContent = items.length + ' visible'; });
    }

    function populateMilestoneFilters(root, items) {
        root = root || pageHost || document;
        var projectSelect = qs('[data-pm-milestone-filter="project"]', root);
        var ownerSelect = qs('[data-pm-milestone-filter="owner"]', root);
        if (projectSelect && projectSelect.options.length <= 1) {
            var projects = [];
            items.forEach(function (item) {
                if (item.projectId && !projects.some(function (row) { return String(row.id) === String(item.projectId); })) {
                    projects.push({ id: item.projectId, title: item.project });
                }
            });
            projects.forEach(function (project) {
                var option = document.createElement('option');
                option.value = project.id;
                option.textContent = project.title;
                projectSelect.appendChild(option);
            });
        }
        if (ownerSelect && ownerSelect.options.length <= 1) {
            var owners = [];
            items.forEach(function (item) {
                if (item.owner && owners.indexOf(item.owner) === -1) owners.push(item.owner);
            });
            owners.sort().forEach(function (owner) {
                var option = document.createElement('option');
                option.value = owner;
                option.textContent = owner;
                ownerSelect.appendChild(option);
            });
        }
    }

    function milestoneEmptyState(title, message, icon) {
        return '' +
            '<div class="pm-project-empty-hint pm-project-empty-hint-compact pm-milestone-empty-state">' +
                '<i data-lucide="' + escapeHtml(icon || 'flag') + '"></i>' +
                '<strong>' + escapeHtml(title || 'No milestones yet') + '</strong>' +
                '<span>' + escapeHtml(message || 'Create the first milestone to start tracking delivery checkpoints.') + '</span>' +
            '</div>';
    }

    function setMilestoneDetailEmpty(root, title, message) {
        var detail = qs('[data-pm-milestone-detail]', root || document);
        if (!detail) {
            return;
        }
        milestonePageState.selectedId = null;
        detail.innerHTML = '' +
            '<div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Milestone details</h3><p class="pm-ui-panel-note">Select a milestone to review ownership, progress, risk, and linked work.</p></div></div>' +
            '<div class="pm-milestone-empty-detail"><i data-lucide="flag"></i><strong>' + escapeHtml(title || 'No milestone selected') + '</strong><span>' + escapeHtml(message || 'Open a milestone from the register or timeline.') + '</span></div>';
    }

    function setMilestoneActivityEmpty(root, message) {
        var activity = qs('[data-pm-milestone-activity]', root || document);
        if (!activity) {
            return;
        }
        activity.innerHTML = '<div class="pm-project-empty-hint pm-project-empty-hint-compact"><i data-lucide="activity"></i><strong>No milestone activity yet</strong><span>' + escapeHtml(message || 'Milestone updates will appear after real milestones are created or changed.') + '</span></div>';
    }

    function renderMilestonesWorkspace(root, items) {
        root = root || pageHost || document;
        items = Array.isArray(items) ? items : [];
        var filters = readMilestoneFilters(root);
        var filtered = items.filter(function (item) { return milestoneMatchesFilters(item, filters); });
        milestonePageState.filtered = filtered;
        updateMilestoneSummaries(root, filtered);
        var table = qs('[data-pm-milestone-table]', root);
        var timeline = qs('[data-pm-milestone-timeline]', root);
        var hasFilters = Object.keys(filters).some(function (key) { return String(filters[key] || '') !== ''; });
        var emptyHtml = items.length ?
            milestoneEmptyState('No milestones match the filters', 'Clear filters or change the search to see more milestones.', 'search') :
            milestoneEmptyState('No milestones yet', 'Create milestones from this page or import optional seed data to preview the tracker.', 'flag');
        if (table) {
            table.innerHTML = filtered.length ? filtered.map(milestoneTableRow).join('') : emptyHtml;
        }
        if (timeline) {
            timeline.innerHTML = filtered.length ? renderMilestoneTimeline(filtered) : (items.length && hasFilters ? milestoneEmptyState('No timeline items match the filters', 'Clear filters to review the full delivery sequence.', 'gantt-chart-square') : milestoneEmptyState('No timeline yet', 'Milestone timeline appears after real milestones exist in the database.', 'gantt-chart-square'));
        }
        var selected = filtered.find(function (item) { return String(item.id) === String(milestonePageState.selectedId); }) || filtered[0];
        if (selected) {
            renderMilestoneDetail(selected, root);
        } else {
            setMilestoneDetailEmpty(root, items.length ? 'No filtered milestone selected' : 'No milestones yet', items.length ? 'Select a visible milestone after changing filters.' : 'Create a milestone to review ownership, due date, risk, progress, and linked work.');
        }
        if (!items.length) {
            setMilestoneActivityEmpty(root, 'Activity will be recorded from backend milestone create/update actions.');
        }
        initLucide();
    }

    function syncMilestonesFromBackend(root) {
        root = root || pageHost || document;
        if (!qs('[data-pm-page-root="milestones"]', root)) {
            return;
        }
        apiGet('milestones/data')
            .then(function (data) {
                var items = (data.milestones || []).map(milestoneFromApi);
                milestonePageState.items = items;
                populateMilestoneFilters(root, items);
                renderMilestonesWorkspace(root, items);
            })
            .catch(function (error) {
                milestonePageState.items = [];
                milestonePageState.filtered = [];
                updateMilestoneSummaries(root, []);
                var message = error.message || 'Backend unavailable';
                var table = qs('[data-pm-milestone-table]', root);
                var timeline = qs('[data-pm-milestone-timeline]', root);
                if (table) {
                    table.innerHTML = milestoneEmptyState('Unable to load milestones', message, 'circle-alert');
                }
                if (timeline) {
                    timeline.innerHTML = milestoneEmptyState('Timeline unavailable', message, 'circle-alert');
                }
                setMilestoneDetailEmpty(root, 'Milestones unavailable', 'Fix the backend/API issue and retry. No local fallback milestones are shown.');
                setMilestoneActivityEmpty(root, 'Activity could not be loaded because the milestone API failed.');
                initLucide();
            });
    }

    function renderProjectMilestonesWorkspace(root, project, milestones, meta) {
        milestones = Array.isArray(milestones) ? milestones.map(milestoneFromApi) : [];
        var filtered = milestones;
        var canManage = projectHasPermission(project, 'milestones.manage');
        var createAction = canManage ? '<button class="pm-btn pm-btn-primary" type="button" data-pm-action="add-milestone"><i data-lucide="plus"></i> New Milestone</button>' : '';
        milestonePageState.items = filtered;
        milestonePageState.filtered = filtered;
        milestonePageState.projectItems = filtered;
        milestonePageState.selectedId = filtered.length ? String(filtered[0].id || '') : null;
        var activeCount = filtered.filter(function (i) { return milestoneStatusKey(i.status) === 'in progress'; }).length;
        var riskCount = filtered.filter(function (i) { return milestoneStatusKey(i.status) === 'at risk' || String(i.health).toLowerCase() === 'at risk'; }).length;
        var doneCount = filtered.filter(function (i) { return milestoneStatusKey(i.status) === 'completed'; }).length;
        var delayedCount = filtered.filter(function (i) { return milestoneStatusKey(i.status) === 'delayed' || String(i.health).toLowerCase() === 'delayed'; }).length;
        var listHtml = filtered.length ? filtered.map(function (item) { return milestoneRowCard(item, true); }).join('') : milestoneEmptyState('No project milestones yet', 'Create the first milestone for this project to begin delivery tracking.', 'flag');
        var detailHtml = filtered.length ?
            '<section class="pm-ui-panel pm-milestone-detail-panel" data-pm-milestone-detail><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Milestone details</h3><p class="pm-ui-panel-note">Select a project milestone.</p></div></div><div class="pm-milestone-empty-detail"><i data-lucide="flag"></i><strong>Select milestone</strong><span>Open a milestone from the list.</span></div></section>' :
            '<section class="pm-ui-panel pm-milestone-detail-panel" data-pm-milestone-detail><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Milestone details</h3><p class="pm-ui-panel-note">Project milestones are loaded from the PMS database.</p></div></div><div class="pm-milestone-empty-detail"><i data-lucide="flag"></i><strong>No milestones yet</strong><span>Create a milestone to review ownership, due date, risk and progress here.</span></div></section>';
        var countsHtml = '' +
            '<div class="pm-milestone-summary-grid pm-project-ms-summary pm-milestone-summary-compact">' +
                '<article class="pm-kpi-card"><div class="pm-kpi-icon"><i data-lucide="flag"></i></div><div><span>Total milestones</span><strong>' + filtered.length + '</strong><small>Project checkpoints</small></div></article>' +
                '<article class="pm-kpi-card"><div class="pm-kpi-icon info"><i data-lucide="activity"></i></div><div><span>In progress</span><strong>' + activeCount + '</strong><small>Currently moving</small></div></article>' +
                '<article class="pm-kpi-card"><div class="pm-kpi-icon warning"><i data-lucide="triangle-alert"></i></div><div><span>At risk</span><strong>' + riskCount + '</strong><small>Needs review</small></div></article>' +
                '<article class="pm-kpi-card"><div class="pm-kpi-icon danger"><i data-lucide="alarm-clock"></i></div><div><span>Delayed</span><strong>' + delayedCount + '</strong><small>Past target</small></div></article>' +
                '<article class="pm-kpi-card"><div class="pm-kpi-icon success"><i data-lucide="check-circle-2"></i></div><div><span>Completed</span><strong>' + doneCount + '</strong><small>Closed</small></div></article>' +
            '</div>';
        return '' +
            '<div class="pm-project-ms-head pm-project-ms-head-clean pm-projects-hero">' +
                '<div><span class="pm-page-eyebrow"><i data-lucide="flag"></i> Project milestones</span><h3>Milestone delivery tracker</h3><p>Project-scoped checkpoints for ownership, due dates, progress and delivery risk.</p></div>' +
                '<div class="pm-actions">' + createAction + '</div>' +
            '</div>' +
            countsHtml +
            '<div class="pm-milestone-workspace pm-project-milestone-workspace pm-milestone-workspace-clean">' +
                '<section class="pm-milestone-main">' +
                    '<div class="pm-ui-panel pm-milestone-list-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project milestone register</h3><p class="pm-ui-panel-note">Select a checkpoint to update status, progress, risk, owner or due date.</p></div><span class="pm-status-chip pm-status-info">' + filtered.length + ' visible</span></div><div class="pm-milestone-row-list">' + listHtml + '</div></div>' +
                '</section>' +
                '<aside class="pm-milestone-rail">' +
                    detailHtml +
                    '<section class="pm-ui-panel pm-milestone-activity-panel"><div class="pm-ui-panel-head"><div><h3 class="pm-ui-panel-title">Project guidance</h3><p class="pm-ui-panel-note">Milestone guidance from this project&#39;s starting preset.</p></div></div><div class="pm-ui-scroll-list"><div class="pm-ui-row"><span class="pm-ui-dot orange"></span><div><div class="pm-ui-row-title">Suggested checkpoints</div><div class="pm-ui-row-sub">' + escapeHtml((meta.milestones || []).join(', ') || 'No preset milestone guidance configured') + '</div></div></div></div></section>' +
                '</aside>' +
            '</div>';
    }

    function syncPageData(slug) {
        var root = pageHost || document;
        if (slug === 'projects' || qs('[data-pm-page-root="projects"]', root)) {
            syncProjectsFromBackend(root);
        }
        if (slug === 'work-items' || qs('[data-pm-page-root="work-items"]', root)) {
            syncWorkItemsFromBackend(root);
        }
        var fullProject = qs('[data-pm-project-full-page]', root);
        if (fullProject) {
            var requestedPanel = '';
            if (typeof URLSearchParams !== 'undefined') requestedPanel = String(new URLSearchParams(window.location.search || '').get('pm_project_panel') || '');
            loadFullProjectPage(fullProject.getAttribute('data-project-detail-id'), requestedPanel || currentFullProjectPanel(fullProject) || 'overview');
        }
    }

    document.addEventListener('input', function (event) {
        if (event.target.matches('[data-pm-context-comment-body]')) {
            renderContextMentionSuggestions(event.target);
        }
        if (event.target.matches('[data-pm-local-filter]')) {
            applyPageLocalFilters(event.target.closest('.pm-ui-page') || pageHost || document);
            applySearch();
        }
        if (event.target.matches('[data-pm-new-project-name]')) {
            var wizard = event.target.closest('[data-pm-wizard]');
            qsa('[data-pm-review-project-name]', wizard || document).forEach(function (node) {
                node.textContent = event.target.value.trim() || 'Untitled Project';
            });
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-member-role], [data-pm-project-member-role]')) {
            syncProjectRoleAccess(event.target);
        }
        if (event.target.matches('[data-pm-document-project], [data-pm-document-link-type]')) {
            var documentForm = event.target.closest('[data-pm-document-form]');
            if (documentForm) hydrateDocumentLinkTarget(documentForm);
        }
        if (event.target.matches('[data-pm-local-filter]')) {
            applyPageLocalFilters(event.target.closest('.pm-ui-page') || pageHost || document);
            applySearch();
        }
        if (event.target.matches('[data-pm-work-type-select]')) {
            updateWorkTypeFields(event.target);
            refreshWorkCreateParentOptions(event.target.closest('[data-pm-work-create-form]'));
        }
        if (event.target.matches('[data-work-edit-type]')) {
            updateWorkTypeFields(event.target);
            refreshWorkDetailParentOptions(event.target.closest('[data-work-detail-edit-form]'));
        }
        if (event.target.matches('[data-pm-work-create-project]')) {
            var workCreateForm = event.target.closest('[data-pm-work-create-form]');
            hydrateWorkCreateAssignees(workCreateForm);
            hydrateWorkCreateTeams(workCreateForm);
            configureWorkCreateForProject(workCreateForm);
        }
        if (event.target.matches('[data-pm-work-create-team]')) {
            refreshWorkCreateAssigneesForTeam(event.target.closest('[data-pm-work-create-form]'));
        }
        if (event.target.matches('[data-work-detail-team]')) {
            var teamDetailRoot = event.target.closest('[data-work-detail-id]');
            if (teamDetailRoot) refreshWorkDetailAssigneesForTeam(teamDetailRoot, teamDetailRoot._pmsWorkDetailItem || {});
        }
        if (event.target.matches('[data-pm-ms-project]')) {
            hydrateMilestoneProjectContext(event.target.closest('[data-pm-milestone-create-form]'));
        }
        if (event.target.matches('[data-pm-meeting-project]')) {
            hydrateMeetingProjectContext(event.target.closest('[data-pm-meeting-create-form]'), [], {});
        }
        if (event.target.matches('[data-pm-meeting-type]')) {
            var meetingForm = event.target.closest('[data-pm-meeting-create-form]');
            renderMeetingAgileContext(meetingForm, meetingForm ? meetingForm._pmsAgileData : null, meetingForm ? (meetingForm._pmsMeetingDetail || {}) : {});
        }
        if (event.target.matches('[data-pm-timesheet-project]')) {
            hydrateTimesheetProjectContext(event.target.closest('[data-pm-timesheet-form]'));
        }
        if (event.target.matches('[data-pm-new-project-owner], [data-pm-new-project-manager], [data-pm-new-project-reviewer], [data-pm-new-project-contributors]')) {
            updateNewProjectReview(event.target.closest('[data-pm-wizard="new-project"]'));
        }
        if (event.target.matches('[data-work-checklist-toggle]')) {
            var detail = event.target.closest('[data-work-detail-id]');
            var workItemId = detail ? detail.getAttribute('data-work-detail-id') : '';
            apiPost('work-items/checklist/toggle/' + encodeURIComponent(event.target.getAttribute('data-checklist-id')), { is_done: event.target.checked ? 1 : 0 })
                .then(function () { if (workItemId) { refreshOpenWorkItemDetail(workItemId); } showToast('Checklist updated', 'Checklist state saved.', 'success'); })
                .catch(function (error) { showToast('Checklist update failed', error.message || 'Unable to update checklist.', 'danger'); });
        }
        if (event.target.matches('[data-work-criteria-toggle]')) {
            var criteriaDetail = event.target.closest('[data-work-detail-id]');
            var criteriaWorkItemId = criteriaDetail ? criteriaDetail.getAttribute('data-work-detail-id') : '';
            apiPost('work-items/criteria/toggle/' + encodeURIComponent(event.target.getAttribute('data-criteria-id')), { is_done: event.target.checked ? 1 : 0 })
                .then(function () { if (criteriaWorkItemId) { refreshOpenWorkItemDetail(criteriaWorkItemId); } showToast('Criteria updated', 'Acceptance criteria state saved.', 'success'); })
                .catch(function (error) { showToast('Criteria update failed', error.message || 'Unable to update acceptance criteria.', 'danger'); });
        }
        if (event.target.matches('[data-work-dod-toggle]')) {
            var dodDetail = event.target.closest('[data-work-detail-id]');
            var dodWorkItemId = dodDetail ? dodDetail.getAttribute('data-work-detail-id') : '';
            apiPost('work-items/dod/toggle/' + encodeURIComponent(event.target.getAttribute('data-dod-id')), { is_done: event.target.checked ? 1 : 0 })
                .then(function () { if (dodWorkItemId) { refreshOpenWorkItemDetail(dodWorkItemId); } showToast('Definition of Done updated', 'DoD state saved.', 'success'); })
                .catch(function (error) { showToast('DoD update failed', error.message || 'Unable to update Definition of Done.', 'danger'); });
        }
    });

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            themeChosenThisSession = true;
            setTheme(current === 'dark' ? 'light' : 'dark');
        });
    }

    /**
     * A history traversal across a fragment change fires `popstate` and then
     * `hashchange`, and both used to call loadPage() — two teardowns, two
     * spinners and two page requests for a single Back press. Coalesce them
     * into one load.
     *
     * The hash-less state of a dedicated entity route (/project/47,
     * /work-item/9) is the server-rendered detail page, not the list page that
     * `context.defaultPage` names, so returning to it reloads the document
     * instead of swapping in the wrong page.
     */
    var historyNavigationTimer = null;

    function handleHistoryNavigation() {
        if (historyNavigationTimer) {
            window.clearTimeout(historyNavigationTimer);
        }
        // An overlay left open across a history move used to float above
        // whichever page loaded next. Dismiss it as part of the move.
        if (anyShellOverlayOpen()) {
            closeShellOverlays();
        }

        historyNavigationTimer = window.setTimeout(function () {
            historyNavigationTimer = null;
            if (isDedicatedEntityDocument && !String(window.location.hash || '').replace('#', '').trim()) {
                window.location.reload();
                return;
            }
            loadPage(getHashPage(), false);
        }, 0);
    }

    window.addEventListener('hashchange', handleHistoryNavigation);
    window.addEventListener('popstate', handleHistoryNavigation);

    window.ProjectManagement = {
        loadPage: loadPage,
        showToast: showToast,
        openDrawer: openDrawer,
        closeDrawer: closeDrawer,
        openModal: openModal,
        closeModal: closeModal,
        applySearch: applySearch,
        initLucide: initLucide,
        apiGet: apiGet,
        apiPost: apiPost,
        apiFormPost: apiFormPost,
        apiRequest: apiRequest,
        csrfHeaders: csrfHeaders,
        syncPageData: syncPageData,
        openWorkItemDetail: openWorkItemDetail,
        workItemFullPageUrl: workItemFullPageUrl,
        loadWorkItemPage: loadWorkItemDedicatedPage,
        openContextDiscussion: openContextDiscussion,
        shareContextToMessages: openShareContextToMessages,
        applyUserPreferences: applyUserPreferences,
        applyFeatureAvailability: applyFeatureAvailability,
        hasModulePermission: hasModulePermission,
        applyPermissionState: applyPermissionState,
        registerPageTeardown: registerPageTeardown,
        apiUrl: apiUrl,
        canOpenPage: canOpenPage,
        refreshNotifications: refreshNotifications,
        openNotification: openNotification,
        openSearchResult: openSearchResult,
        publicMediaUrl: publicMediaUrl,
        updateShellUser: updateShellUser,
        updateShellCompany: updateShellCompany
    };

    initTheme();
    updateTime();
    window.setInterval(updateTime, 30000);
    setActivePage(context.defaultPage || firstAllowedPage() || 'dashboard');
    renderWorkspaceNavigation(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    // The server-rendered first page is printed into the page host BEFORE this
    // bundle loads, so its inline script has already run once against an
    // undefined window.ProjectManagement and bailed out at its own guard. Run it
    // again here, through the same path loadPage() uses, so the landing page
    // bootstraps identically to every page reached by navigation.
    bootstrapInitialPage();
    applyPermissionState(document);
    hydrateShellIdentityFallbacks();
    initLucide();
    applySearch();
    syncPageData(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    initSavedViewsForPage(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    maybeOpenMessageDeepLink(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    maybeOpenWorkItemDeepLink(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    maybeOpenSearchEntityDeepLink(context.defaultPage || getHashPage() || firstAllowedPage() || 'dashboard');
    consumeOneShotDeepLinkParams();
    if (qs('[data-pm-work-item-page]')) loadWorkItemDedicatedPage(null, true);
    refreshNotifications(false);
    startNotificationPolling();

    if (window.location.hash && getHashPage() !== (context.defaultPage || 'dashboard')) {
        loadPage(getHashPage(), false);
    }

    loadUserPreferences().then(function (preferences) {
        if (!preferences) return;
        var landing = String(preferences.default_landing_page || 'dashboard');
        var explicitHash = !!window.location.hash;
        var serverDefault = String(context.defaultPage || 'dashboard');
        if (!explicitHash && serverDefault === 'dashboard' && landing && landing !== 'dashboard' && canOpenPage(landing)) {
            loadPage(landing, true);
        } else {
            applyUserPagePreferences(getHashPage());
        }
    });
}());

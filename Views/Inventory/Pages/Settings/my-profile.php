<section class="inv-settings-page inv-profile-page inv-erp-settings" data-profile-page="1">
    <style>
        .inv-erp-settings,
        .inv-erp-settings * { box-sizing: border-box; }
        .inv-erp-settings { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; color: var(--inv-text); }
        .inv-erp-settings .set-hero { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 16px; }
        .inv-erp-settings .set-eyebrow { display: inline-flex; align-items: center; gap: 7px; min-height: 26px; padding: 4px 9px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-pill, 999px); background: var(--inv-surface); color: var(--inv-muted); font-size: 12px; font-weight: 600; margin-bottom: 8px; }
        .inv-erp-settings .set-eyebrow svg { width: 14px; height: 14px; }
        .inv-erp-settings .set-title { margin: 0; font-size: clamp(20px, 2vw, 24px); line-height: 1.15; font-weight: 600; letter-spacing: -0.02em; color: var(--inv-text); }
        .inv-erp-settings .set-subtitle { margin: 7px 0 0; max-width: 760px; font-size: 14px; line-height: 1.55; font-weight: 500; color: var(--inv-muted); }
        .inv-erp-settings .set-actions { display: flex; gap: 8px; align-items: center; justify-content: flex-end; flex-wrap: wrap; }
        .inv-erp-settings .set-btn { min-height: 38px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text-soft); padding: 8px 12px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 7px; cursor: pointer; text-decoration: none; white-space: nowrap; transition: background var(--inv-transition, .18s ease), border-color var(--inv-transition, .18s ease), transform var(--inv-transition, .18s ease); }
        .inv-erp-settings .set-btn svg { width: 15px; height: 15px; }
        .inv-erp-settings .set-btn:hover:not(:disabled) { background: var(--inv-surface-soft); border-color: var(--inv-border-strong); transform: translateY(-1px); }
        .inv-erp-settings .set-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }
        .inv-erp-settings .set-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-surface); }
        .inv-erp-settings .set-btn.primary:hover:not(:disabled) { background: var(--inv-primary-hover); border-color: var(--inv-primary-hover); }
        .inv-erp-settings .set-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .inv-erp-settings .set-strip-card { min-width: 0; min-height: 82px; display: flex; align-items: center; gap: 12px; padding: 14px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); }
        .inv-erp-settings .set-strip-icon { width: 38px; height: 38px; border-radius: var(--inv-radius-md); display: grid; place-items: center; flex: 0 0 auto; background: var(--inv-slate-soft); color: var(--inv-slate); }
        .inv-erp-settings .set-strip-icon svg { width: 18px; height: 18px; }
        .inv-erp-settings .set-strip-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .inv-erp-settings .set-strip-icon.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .inv-erp-settings .set-strip-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .inv-erp-settings .set-strip-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .inv-erp-settings .set-strip-label { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--inv-muted); }
        .inv-erp-settings .set-strip-value { display: block; margin-top: 4px; font-size: 14px; font-weight: 600; color: var(--inv-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-erp-settings .set-grid { display: grid; grid-template-columns: minmax(0, .95fr) minmax(0, 1.05fr); gap: 16px; align-items: start; }
        .inv-erp-settings .set-card { min-width: 0; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); overflow: hidden; }
        .inv-erp-settings .set-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 15px 16px; border-bottom: 1px solid var(--inv-border); background: var(--inv-surface-soft); }
        .inv-erp-settings .set-card-title { margin: 0; display: inline-flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 600; color: var(--inv-text); }
        .inv-erp-settings .set-card-title svg { width: 17px; height: 17px; color: var(--inv-blue); }
        .inv-erp-settings .set-card-desc { margin: 5px 0 0; color: var(--inv-muted); font-size: 12.5px; line-height: 1.45; font-weight: 500; }
        .inv-erp-settings .set-card-body { padding: 16px; }
        .inv-profile-page .profile-layout { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 16px; align-items: start; }
        .inv-profile-page .profile-avatar-panel { position: sticky; top: 12px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); padding: 16px; text-align: center; min-width: 0; }
        .inv-profile-page .profile-avatar { width: 112px; height: 112px; margin: 0 auto 12px; border-radius: var(--inv-radius-md); display: grid; place-items: center; overflow: hidden; background: var(--inv-primary); color: var(--inv-surface); font-size: 38px; font-weight: 600; letter-spacing: -0.04em; box-shadow: var(--inv-shadow-md); }
        .inv-profile-page .profile-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .inv-profile-page .profile-avatar-panel h3 { margin: 0; color: var(--inv-text); font-size: 14px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-profile-page .profile-avatar-panel p { margin: 5px 0 12px; color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
        .inv-profile-page .photo-note { border: 1px dashed var(--inv-border-strong); border-radius: var(--inv-radius-md); background: var(--inv-surface); color: var(--inv-muted); padding: 10px; font-size: 12px; line-height: 1.45; }
        .inv-profile-page .photo-actions { display: grid; grid-template-columns: 1fr; gap: 8px; margin-top: 10px; }
        .inv-profile-page .photo-actions-row { display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; }
        .inv-profile-page .photo-btn { min-height: 34px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text-soft); padding: 7px 10px; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 6px; cursor: pointer; }
        .inv-profile-page .photo-btn svg { width: 14px; height: 14px; }
        .inv-profile-page .photo-btn:hover:not(:disabled) { background: var(--inv-surface-soft); border-color: var(--inv-border-strong); }
        .inv-profile-page .photo-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-surface); }
        .inv-profile-page .photo-btn:disabled { opacity: .52; cursor: not-allowed; }
        .inv-profile-page .photo-file-name { min-height: 18px; color: var(--inv-muted); font-size: 11.5px; line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-profile-page .photo-input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .inv-profile-page .profile-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 13px; }
        .inv-profile-page .set-field { min-width: 0; }
        .inv-profile-page .set-field.full { grid-column: 1 / -1; }
        .inv-profile-page .set-label { display: flex; align-items: center; gap: 6px; margin: 0 0 7px; font-size: 12px; font-weight: 600; color: var(--inv-text-soft); text-transform: uppercase; letter-spacing: .04em; }
        .inv-profile-page .set-label svg { width: 13px; height: 13px; color: var(--inv-blue); }
        .inv-profile-page .set-input { width: 100%; min-height: 40px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text); outline: none; padding: 8px 11px; font-size: 13px; font-weight: 500; transition: border-color var(--inv-transition, .18s ease), box-shadow var(--inv-transition, .18s ease); }
        .inv-profile-page .set-input:focus { border-color: var(--inv-blue); box-shadow: 0 0 0 3px var(--inv-blue-soft); }
        .inv-profile-page .set-input[readonly] { background: var(--inv-surface-soft); color: var(--inv-muted); }
        .inv-erp-settings .set-stack { display: grid; gap: 10px; }
        .inv-erp-settings .set-info-row { display: grid; grid-template-columns: minmax(110px, .42fr) minmax(0, 1fr); gap: 10px; align-items: start; padding: 11px 0; border-bottom: 1px solid var(--inv-border); }
        .inv-erp-settings .set-info-row:last-child { border-bottom: 0; }
        .inv-erp-settings .set-info-row span { color: var(--inv-muted); font-size: 12px; font-weight: 600; }
        .inv-erp-settings .set-info-row strong { color: var(--inv-text); font-size: 13px; font-weight: 600; text-align: right; overflow-wrap: anywhere; }
        .inv-profile-page .role-list { display: grid; gap: 9px; max-height: 315px; overflow-y: auto; overflow-x: hidden; padding-right: 2px; }
        .inv-profile-page .role-card { border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); padding: 12px; background: var(--inv-surface); display: grid; gap: 4px; }
        .inv-profile-page .role-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .inv-profile-page .role-top strong { min-width: 0; color: var(--inv-text); font-size: 13px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-profile-page .role-card span { color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
        .inv-erp-settings .set-badge { display: inline-flex; align-items: center; justify-content: center; min-height: 24px; padding: 4px 8px; border-radius: var(--inv-radius-sm); font-size: 11.5px; font-weight: 600; white-space: nowrap; background: var(--inv-slate-soft); color: var(--inv-slate); }
        .inv-erp-settings .set-badge.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .inv-erp-settings .set-badge.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .inv-erp-settings .set-badge.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .inv-erp-settings .set-badge.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .inv-erp-settings .set-status { min-height: 28px; display: inline-flex; align-items: center; gap: 7px; color: var(--inv-muted); font-size: 12px; font-weight: 600; }
        @media (max-width: 1120px) { .inv-erp-settings .set-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); } .inv-erp-settings .set-grid, .inv-profile-page .profile-layout { grid-template-columns: 1fr; } .inv-profile-page .profile-avatar-panel { position: static; } }
        @media (max-width: 640px) { .inv-erp-settings .set-strip, .inv-profile-page .profile-form { grid-template-columns: 1fr; } .inv-erp-settings .set-hero { align-items: stretch; } .inv-erp-settings .set-actions { justify-content: flex-start; width: 100%; } .inv-erp-settings .set-info-row { grid-template-columns: 1fr; } .inv-erp-settings .set-info-row strong { text-align: left; } }
    </style>

    <div class="set-hero">
        <div>
            <div class="set-eyebrow"><i data-lucide="user-round-cog"></i> ERP identity</div>
            <h2 class="set-title">My Profile</h2>
            <p class="set-subtitle">Manage your ERP identity used by Inventory. Login password and authentication remain controlled by the main account system.</p>
        </div>
        <div class="set-actions">
            <button class="set-btn" type="button" id="inventoryProfileReload"><i data-lucide="refresh-cw"></i> Reload</button>
            <button class="set-btn primary" type="button" id="inventoryProfileSave"><i data-lucide="save"></i> Save Profile</button>
        </div>
    </div>

    <div class="set-strip" id="inventoryProfileStrip">
        <div class="set-strip-card"><div class="set-strip-icon blue"><i data-lucide="loader-2"></i></div><div><span class="set-strip-label">Loading</span><strong class="set-strip-value">Profile</strong></div></div>
    </div>

    <div class="set-grid">
        <article class="set-card">
            <div class="set-card-head">
                <div>
                    <h3 class="set-card-title"><i data-lucide="id-card"></i> Account details</h3>
                    <p class="set-card-desc">Keep name and contact details clean because all module audit logs use this identity.</p>
                </div>
                <span class="set-badge blue">ERP user</span>
            </div>
            <div class="set-card-body">
                <div class="profile-layout">
                    <aside class="profile-avatar-panel">
                        <div class="profile-avatar" id="inventoryProfileAvatar">--</div>
                        <h3 id="inventoryProfileAvatarName">Inventory User</h3>
                        <p id="inventoryProfileAvatarMeta">Profile photo is read from ERP profile.</p>
                        <div class="photo-note"><strong>Profile picture</strong><br>Choose an image to preview it here, then upload to save it in the ERP profile.</div>
                        <input class="photo-input" id="inventoryProfilePhotoInput" type="file" accept="image/png,image/jpeg,image/webp">
                        <div class="photo-actions">
                            <div class="photo-actions-row">
                                <button class="photo-btn" type="button" id="inventoryProfilePhotoChoose"><i data-lucide="image-plus"></i> Choose</button>
                                <button class="photo-btn primary" type="button" id="inventoryProfilePhotoUpload" disabled><i data-lucide="upload-cloud"></i> Upload</button>
                                <button class="photo-btn" type="button" id="inventoryProfilePhotoClear" disabled><i data-lucide="rotate-ccw"></i> Reset</button>
                            </div>
                            <div class="photo-file-name" id="inventoryProfilePhotoName">JPG, PNG or WEBP · max 3 MB</div>
                        </div>
                    </aside>
                    <form id="inventoryProfileForm" class="profile-form">
                        <div class="set-field full"><label class="set-label"><i data-lucide="user"></i> Display name</label><input class="set-input" name="display_name" required></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="user-round"></i> First name</label><input class="set-input" name="first_name"></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="user-round"></i> Last name</label><input class="set-input" name="last_name"></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="mail"></i> Email</label><input class="set-input" name="email" readonly></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="phone"></i> Phone</label><input class="set-input" name="phone"></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="hash"></i> ERP user ID</label><input class="set-input" name="id" readonly></div>
                        <div class="set-field"><label class="set-label"><i data-lucide="shield-check"></i> Status</label><input class="set-input" name="status" readonly></div>
                    </form>
                </div>
            </div>
        </article>

        <aside class="set-stack">
            <article class="set-card">
                <div class="set-card-head">
                    <div>
                        <h3 class="set-card-title"><i data-lucide="building-2"></i> Current access</h3>
                        <p class="set-card-desc">Active company, branch and dashboard variant for this Inventory session.</p>
                    </div>
                </div>
                <div class="set-card-body" id="inventoryProfileContext"></div>
            </article>
            <article class="set-card">
                <div class="set-card-head">
                    <div>
                        <h3 class="set-card-title"><i data-lucide="key-round"></i> Assigned Inventory roles</h3>
                        <p class="set-card-desc">Roles can differ per brand and branch for the same ERP user.</p>
                    </div>
                </div>
                <div class="set-card-body"><div class="role-list" id="inventoryProfileRoles"></div></div>
            </article>
        </aside>
    </div>

    <div class="set-status" id="inventoryProfileStatus"><i data-lucide="loader-2"></i> Loading profile...</div>

    <script>
    (function () {
        var form = document.getElementById('inventoryProfileForm');
        var statusEl = document.getElementById('inventoryProfileStatus');
        var contextEl = document.getElementById('inventoryProfileContext');
        var rolesEl = document.getElementById('inventoryProfileRoles');
        var stripEl = document.getElementById('inventoryProfileStrip');
        var avatarEl = document.getElementById('inventoryProfileAvatar');
        var avatarNameEl = document.getElementById('inventoryProfileAvatarName');
        var avatarMetaEl = document.getElementById('inventoryProfileAvatarMeta');
        var photoInput = document.getElementById('inventoryProfilePhotoInput');
        var photoChoose = document.getElementById('inventoryProfilePhotoChoose');
        var photoUpload = document.getElementById('inventoryProfilePhotoUpload');
        var photoClear = document.getElementById('inventoryProfilePhotoClear');
        var photoName = document.getElementById('inventoryProfilePhotoName');
        var selectedPhotoFile = null;
        var lastUser = null;
        var baseUrl = '<?= rtrim(base_url(), '/') ?>' + '/';
        var qs = window.location.search || '';
        var profileUrl = '<?= site_url('api/v1/inventory/access/profile') ?>' + qs;
        var saveUrl = '<?= site_url('api/v1/inventory/access/profile/save') ?>' + qs;
        var photoUrl = '<?= site_url('api/v1/inventory/access/profile/photo') ?>' + qs;

        function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; }); }
        function iconize() { if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); } }
        function setStatus(text, icon) { if (statusEl) { statusEl.innerHTML = '<i data-lucide="' + esc(icon || 'info') + '"></i> ' + esc(text); iconize(); } }
        function initials(user) {
            user = user || {};
            var name = user.display_name || ((user.first_name || '') + ' ' + (user.last_name || '')).trim() || user.email || 'IU';
            return name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (part) { return part.charAt(0).toUpperCase(); }).join('') || 'IU';
        }
        function publicPhotoUrl(path) {
            path = String(path || '').trim();
            if (!path) { return ''; }
            if (/^https?:\/\//i.test(path) || path.charAt(0) === '/') { return path; }
            return baseUrl + path.replace(/^\/+/, '');
        }
        function renderAvatar(user, previewUrl) {
            user = user || {};
            if (!avatarEl) { return; }
            var fallback = initials(user);
            var src = previewUrl || publicPhotoUrl(user.profile_photo_url || user.profile_photo_path || '');
            if (src) {
                avatarEl.innerHTML = '<img src="' + esc(src) + '" alt="Profile photo" data-profile-preview="1">';
                var img = avatarEl.querySelector('img');
                if (img) {
                    img.onerror = function () {
                        avatarEl.textContent = fallback;
                    };
                }
            } else {
                avatarEl.textContent = fallback;
            }
        }
        function syncShellAvatar(user) {
            user = user || {};
            var shellAvatar = document.querySelector('.inv-profile-avatar');
            var shellName = document.querySelector('.inv-profile strong');
            var src = publicPhotoUrl(user.profile_photo_url || user.profile_photo_path || '');
            if (shellName) { shellName.textContent = user.display_name || user.email || 'Inventory User'; }
            if (!shellAvatar) { return; }
            if (src) {
                shellAvatar.innerHTML = '<img src="' + esc(src) + '" alt="' + esc(user.display_name || 'Inventory User') + '">';
                var img = shellAvatar.querySelector('img');
                if (img) { img.onerror = function () { shellAvatar.innerHTML = '<span>' + esc(initials(user)) + '</span>'; }; }
            } else {
                shellAvatar.innerHTML = '<span>' + esc(initials(user)) + '</span>';
            }
        }
        function resetPhotoSelection() {
            selectedPhotoFile = null;
            if (photoInput) { photoInput.value = ''; }
            if (photoUpload) { photoUpload.disabled = true; }
            if (photoClear) { photoClear.disabled = true; }
            if (photoName) { photoName.textContent = 'JPG, PNG or WEBP · max 3 MB'; }
            renderAvatar(lastUser || {}, null);
        }
        function fillForm(user) {
            user = user || {};
            lastUser = user;
            ['id','display_name','first_name','last_name','email','phone','status'].forEach(function (name) {
                if (form.elements[name]) { form.elements[name].value = user[name] || ''; }
            });
            if (avatarNameEl) { avatarNameEl.textContent = user.display_name || user.email || 'Inventory User'; }
            if (avatarMetaEl) { avatarMetaEl.textContent = (user.user_type || 'ERP user') + ' · ' + (user.status || 'active'); }
            renderAvatar(user, null);
            syncShellAvatar(user);
        }
        function stripCard(icon, tone, label, value) {
            return '<div class="set-strip-card"><div class="set-strip-icon ' + esc(tone || '') + '"><i data-lucide="' + esc(icon) + '"></i></div><div><span class="set-strip-label">' + esc(label) + '</span><strong class="set-strip-value">' + esc(value || '—') + '</strong></div></div>';
        }
        function renderStrip(data) {
            var user = data.user || {}, ctx = data.current_context || {}, opts = data.context_options || {}, contexts = Array.isArray(opts.contexts) ? opts.contexts : [];
            stripEl.innerHTML = stripCard('hash', 'blue', 'ERP user ID', user.id || '—') + stripCard('building-2', 'emerald', 'Active company', ctx.brand_name || ('Brand #' + (ctx.brand_id || ''))) + stripCard('map-pin', 'amber', 'Active branch', ctx.branch_name || ('Branch #' + (ctx.branch_id || ''))) + stripCard('shuffle', 'violet', 'Switchable contexts', contexts.length || '1');
        }
        function infoRow(label, value) { return '<div class="set-info-row"><span>' + esc(label) + '</span><strong>' + esc(value || '—') + '</strong></div>'; }
        function renderContext(data) {
            var ctx = data.current_context || {};
            contextEl.innerHTML = infoRow('Company / Brand', ctx.brand_name || ('#' + (ctx.brand_id || ''))) + infoRow('Branch', ctx.branch_name || ('#' + (ctx.branch_id || ''))) + infoRow('Access level', ctx.access_level || '—') + infoRow('Dashboard variant', ctx.dashboard_variant || '—') + infoRow('Permission count', Array.isArray(ctx.permissions) ? ctx.permissions.length : '—');
        }
        function renderRoles(roles) {
            roles = Array.isArray(roles) ? roles : [];
            if (!roles.length) { rolesEl.innerHTML = '<div class="role-card"><span>No active Inventory role found for this user.</span></div>'; return; }
            rolesEl.innerHTML = roles.map(function (r) {
                return '<div class="role-card"><div class="role-top"><strong>' + esc(r.role_name || r.role_key || 'Role') + '</strong>' + (parseInt(r.is_primary || 0, 10) ? '<span class="set-badge emerald">Primary</span>' : '<span class="set-badge">Assigned</span>') + '</div><span>' + esc((r.brand_name || 'Brand') + ' / ' + (r.branch_name || 'All branches')) + '</span><span>' + esc(r.module_key || 'inventory') + '</span></div>';
            }).join('');
        }
        function load() {
            setStatus('Loading profile...', 'loader-2');
            fetch(profileUrl, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json.success) { throw new Error(json.message || 'Unable to load profile.'); }
                    fillForm(json.data.user || {}); renderStrip(json.data || {}); renderContext(json.data || {}); renderRoles(json.data.roles || []); setStatus('Profile loaded.', 'check-circle'); iconize();
                })
                .catch(function (e) { setStatus(e.message || 'Unable to load profile.', 'alert-triangle'); });
        }
        function save() {
            var payload = {};
            ['display_name','first_name','last_name','phone'].forEach(function (name) { payload[name] = form.elements[name] ? form.elements[name].value : ''; });
            setStatus('Saving profile...', 'loader-2');
            fetch(saveUrl, {method:'POST', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', body: JSON.stringify(payload)})
                .then(function (r) { return r.json(); })
                .then(function (json) { if (!json.success) { throw new Error(json.message || 'Unable to save profile.'); } fillForm(json.data.user || {}); renderStrip(json.data || {}); renderContext(json.data || {}); renderRoles(json.data.roles || []); setStatus('Profile saved.', 'check-circle'); iconize(); })
                .catch(function (e) { setStatus(e.message || 'Unable to save profile.', 'alert-triangle'); });
        }
        function uploadPhoto() {
            if (!selectedPhotoFile) { setStatus('Choose a profile image first.', 'alert-circle'); return; }
            var data = new FormData();
            data.append('profile_photo', selectedPhotoFile);
            if (photoUpload) { photoUpload.disabled = true; }
            setStatus('Uploading profile photo...', 'loader-2');
            fetch(photoUrl, {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', body: data})
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json.success) { throw new Error(json.message || 'Unable to upload profile photo.'); }
                    fillForm(json.data.user || {}); renderStrip(json.data || {}); renderContext(json.data || {}); renderRoles(json.data.roles || []); resetPhotoSelection(); setStatus('Profile photo uploaded.', 'check-circle'); iconize();
                })
                .catch(function (e) { if (photoUpload && selectedPhotoFile) { photoUpload.disabled = false; } setStatus(e.message || 'Unable to upload profile photo.', 'alert-triangle'); });
        }
        if (photoChoose && photoInput) {
            photoChoose.addEventListener('click', function () { photoInput.click(); });
            photoInput.addEventListener('change', function () {
                var file = photoInput.files && photoInput.files[0] ? photoInput.files[0] : null;
                if (!file) { resetPhotoSelection(); return; }
                if (!/^image\/(jpeg|png|webp)$/i.test(file.type || '')) { setStatus('Only JPG, PNG or WEBP images are allowed.', 'alert-triangle'); resetPhotoSelection(); return; }
                if (file.size > 3 * 1024 * 1024) { setStatus('Profile image must be 3 MB or smaller.', 'alert-triangle'); resetPhotoSelection(); return; }
                selectedPhotoFile = file;
                if (photoName) { photoName.textContent = file.name; }
                if (photoUpload) { photoUpload.disabled = false; }
                if (photoClear) { photoClear.disabled = false; }
                var reader = new FileReader();
                reader.onload = function (event) { renderAvatar(lastUser || {}, event.target.result); };
                reader.readAsDataURL(file);
                setStatus('Preview ready. Click Upload to save this photo.', 'image');
            });
        }
        if (photoUpload) { photoUpload.addEventListener('click', uploadPhoto); }
        if (photoClear) { photoClear.addEventListener('click', resetPhotoSelection); }
        document.getElementById('inventoryProfileReload').addEventListener('click', load);
        document.getElementById('inventoryProfileSave').addEventListener('click', save);
        load(); iconize();
    }());
    </script>
</section>

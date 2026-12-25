<?php
/**
 * Control Center console shell — unified surface for all modules.
 *
 * @var string $ccActiveNav
 * @var string $ccTitle
 * @var string $ccSubtitle
 * @var string $ccActionsHtml
 * @var string $ccBodyHtml
 * @var bool   $ccIsAdmin
 */
$ccActiveNav = isset($ccActiveNav) ? (string) $ccActiveNav : 'overview';
$ccTitle = isset($ccTitle) ? (string) $ccTitle : 'DUDE Control Center';
$ccSubtitle = isset($ccSubtitle) ? (string) $ccSubtitle : '';
$ccActionsHtml = isset($ccActionsHtml) ? (string) $ccActionsHtml : '';
$ccBodyHtml = isset($ccBodyHtml) ? (string) $ccBodyHtml : '';
$ccIsAdmin = !empty($ccIsAdmin);
/* Prefer page-API payload (ccOwnerNavKeys / ownerNavKeys). Never open Model from the view. */
$ccOwnerNavKeys = isset($ccOwnerNavKeys) && is_array($ccOwnerNavKeys)
    ? $ccOwnerNavKeys
    : (isset($ownerNavKeys) && is_array($ownerNavKeys) ? $ownerNavKeys : null);
$loginUser = isset($login_user) ? $login_user : (isset($loginUser) ? $loginUser : null);

if (!$ccIsAdmin && $ccOwnerNavKeys === null) {
    $ccOwnerNavKeys = function_exists('control_center_default_owner_nav_keys')
        ? control_center_default_owner_nav_keys()
        : array('overview', 'brands', 'branches');
}

if (function_exists('control_center_nav_items_for_user')) {
    $navItems = control_center_nav_items_for_user(
        $loginUser ?: (object) array('id' => 0),
        $ccIsAdmin ? null : $ccOwnerNavKeys
    );
} else {
    $navItems = $ccIsAdmin
        ? array(
            array('key' => 'overview', 'label' => 'Overview', 'url' => 'control-center', 'icon' => 'layout'),
            array('key' => 'brands', 'label' => 'Brands', 'url' => 'control-center/brands', 'icon' => 'briefcase'),
            array('key' => 'branches', 'label' => 'Branches', 'url' => 'control-center/branches', 'icon' => 'git-branch'),
            array('key' => 'modules', 'label' => 'Modules', 'url' => 'control-center/modules', 'icon' => 'grid'),
            array('key' => 'access', 'label' => 'Access', 'url' => 'control-center/access', 'icon' => 'key'),
            array('key' => 'subscriptions', 'label' => 'Subscriptions', 'url' => 'control-center/subscriptions', 'icon' => 'package'),
            array('key' => 'roles', 'label' => 'User access', 'url' => 'control-center/roles', 'icon' => 'shield'),
            array('key' => 'ownership', 'label' => 'Ownership', 'url' => 'control-center/ownership', 'icon' => 'repeat'),
            array('key' => 'activity', 'label' => 'Activity', 'url' => 'control-center/activity', 'icon' => 'activity'),
            array('key' => 'settings', 'label' => 'Settings', 'url' => 'control-center/settings', 'icon' => 'settings'),
        )
        : array(
            array('key' => 'overview', 'label' => 'Overview', 'url' => 'control-center', 'icon' => 'layout'),
            array('key' => 'brands', 'label' => 'Brands', 'url' => 'control-center/brands', 'icon' => 'briefcase'),
            array('key' => 'branches', 'label' => 'Branches', 'url' => 'control-center/branches', 'icon' => 'git-branch'),
        );
}
?>
<?php echo view('ControlCenter/_styles'); ?>
<?php echo view('ControlCenter/_loader'); ?>
<script>
window.CCNotify = (function () {
    var host = null;
    var confirmRoot = null;

    function ensureHost() {
        if (host && document.body.contains(host)) { return host; }
        host = document.createElement('div');
        host.className = 'cc-toast-host';
        host.setAttribute('aria-live', 'polite');
        document.body.appendChild(host);
        return host;
    }

    function icon(type) {
        if (type === 'error') {
            return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9 9l6 6M15 9l-6 6"></path></svg>';
        }
        if (type === 'info') {
            return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 8h.01"></path></svg>';
        }
        return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path class="cc-toast-check" d="M8 12.5l2.5 2.5L16 9.5"></path></svg>';
    }

    function toast(message, type) {
        message = String(message || '').replace(/\s+/g, ' ').trim();
        if (!message) { return; }
        type = type || 'success';
        var node = document.createElement('div');
        node.className = 'cc-toast is-' + type;
        node.setAttribute('role', type === 'error' ? 'alert' : 'status');
        node.innerHTML = '<span class="cc-toast-icon">' + icon(type) + '</span><span class="cc-toast-copy"></span><button type="button" class="cc-toast-close" aria-label="Dismiss">×</button>';
        node.querySelector('.cc-toast-copy').textContent = message;
        ensureHost().appendChild(node);
        requestAnimationFrame(function () { node.classList.add('is-in'); });
        var timer = setTimeout(close, type === 'error' ? 5200 : 3200);
        function close() {
            clearTimeout(timer);
            node.classList.remove('is-in');
            setTimeout(function () {
                if (node.parentNode) { node.parentNode.removeChild(node); }
            }, 220);
        }
        node.querySelector('.cc-toast-close').addEventListener('click', close);
    }

    function go(url, message, type) {
        if (message) {
            try {
                sessionStorage.setItem('cc_notify_flash', JSON.stringify({
                    message: String(message),
                    type: type || 'success'
                }));
            } catch (err) {}
        }
        window.location = url || window.location.href;
    }

    function confirmDialog(options) {
        options = options || {};
        return new Promise(function (resolve) {
            var settled = false;
            function finish(ok) {
                if (settled) { return; }
                settled = true;
                if (confirmRoot && confirmRoot.parentNode) {
                    confirmRoot.classList.remove('is-in');
                    setTimeout(function () {
                        if (confirmRoot && confirmRoot.parentNode) { confirmRoot.parentNode.removeChild(confirmRoot); }
                        confirmRoot = null;
                    }, 180);
                }
                document.removeEventListener('keydown', onKey);
                resolve(!!ok);
            }
            function onKey(e) {
                if (e.key === 'Escape') { e.preventDefault(); finish(false); }
            }
            if (confirmRoot && confirmRoot.parentNode) { confirmRoot.parentNode.removeChild(confirmRoot); }
            confirmRoot = document.createElement('div');
            confirmRoot.className = 'cc-confirm';
            confirmRoot.innerHTML = ''
                + '<div class="cc-confirm-card" role="dialog" aria-modal="true">'
                + '<h3 class="cc-confirm-title"></h3>'
                + '<p class="cc-confirm-copy"></p>'
                + '<div class="cc-confirm-actions">'
                + '<button type="button" class="cc-btn cc-btn-ghost" data-cc-confirm="no">Cancel</button>'
                + '<button type="button" class="cc-btn" data-cc-confirm="yes"></button>'
                + '</div></div>';
            confirmRoot.querySelector('.cc-confirm-title').textContent = options.title || 'Please confirm';
            confirmRoot.querySelector('.cc-confirm-copy').textContent = options.message || '';
            var yes = confirmRoot.querySelector('[data-cc-confirm="yes"]');
            yes.textContent = options.confirmText || 'Confirm';
            if (options.tone === 'danger') { yes.className = 'cc-btn cc-btn-danger'; }
            else { yes.className = 'cc-btn cc-btn-primary'; }
            confirmRoot.addEventListener('click', function (e) {
                if (e.target === confirmRoot || e.target.getAttribute('data-cc-confirm') === 'no') { finish(false); }
                if (e.target.getAttribute('data-cc-confirm') === 'yes') { finish(true); }
            });
            document.addEventListener('keydown', onKey);
            document.body.appendChild(confirmRoot);
            requestAnimationFrame(function () { confirmRoot.classList.add('is-in'); });
            yes.focus();
        });
    }

    function consumeFlash() {
        var raw = '';
        try { raw = sessionStorage.getItem('cc_notify_flash') || ''; } catch (err) { raw = ''; }
        if (!raw) { return; }
        try { sessionStorage.removeItem('cc_notify_flash'); } catch (err) {}
        try {
            var data = JSON.parse(raw);
            if (data && data.message) { toast(data.message, data.type || 'success'); }
        } catch (err) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', consumeFlash);
    } else {
        consumeFlash();
    }

    return { toast: toast, go: go, confirm: confirmDialog };
})();
</script>

<div id="page-content" class="page-wrapper clearfix">
    <div class="cc-page">
        <button type="button" class="cc-side-backdrop" id="ccSideBackdrop" hidden aria-label="Close navigation"></button>
        <div class="cc-shell" id="ccShell">
            <aside class="cc-side" id="ccSide" aria-label="Control Center navigation">
                <div class="cc-side-profile" title="<?php echo htmlspecialchars($ccIsAdmin ? 'DUDE Admin' : 'My workspace', ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="cc-side-profile-avatar" aria-hidden="true"><?php echo $ccIsAdmin ? 'DA' : 'ME'; ?></span>
                    <div class="cc-side-profile-copy">
                        <strong><?php echo $ccIsAdmin ? 'DUDE Admin' : 'Workspace'; ?></strong>
                        <span><?php echo $ccIsAdmin ? 'Administrator' : 'Brand owner'; ?></span>
                    </div>
                    <button type="button" class="cc-side-rail-btn cc-side-collapse-btn" id="ccSideCollapse" aria-label="Collapse sidebar" title="Collapse sidebar" aria-pressed="false">
                        <i data-feather="sidebar"></i>
                    </button>
                </div>
                <nav class="cc-side-nav" aria-label="Control Center">
                    <?php
                    $navGroups = array(
                        'Workspace' => array('overview', 'brands', 'branches', 'modules'),
                        'Access' => array('access', 'subscriptions', 'roles', 'ownership'),
                        'System' => array('activity', 'settings'),
                    );
                    $navByKey = array();
                    foreach ($navItems as $item) {
                        $navByKey[$item['key']] = $item;
                    }
                    foreach ($navGroups as $groupLabel => $keys) {
                        $groupItems = array();
                        foreach ($keys as $key) {
                            if (isset($navByKey[$key])) {
                                $groupItems[] = $navByKey[$key];
                            }
                        }
                        if (!$groupItems) {
                            continue;
                        }
                        ?>
                        <div class="cc-side-group">
                            <span class="cc-side-label"><?php echo htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php foreach ($groupItems as $item) {
                                $active = $ccActiveNav === $item['key'] ? 'active' : '';
                                ?>
                                <a class="cc-side-link <?php echo $active; ?>" href="<?php echo get_uri($item['url']); ?>" title="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <i data-feather="<?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                    <span class="cc-side-link-text"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </a>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </nav>
            </aside>

            <div class="cc-main">
                <div class="cc-surface">
                    <div class="cc-ambient" aria-hidden="true">
                        <span class="cc-ambient-beam"></span>
                        <span class="cc-ambient-orb is-a"></span>
                        <span class="cc-ambient-orb is-b"></span>
                        <span class="cc-ambient-orb is-c"></span>
                        <span class="cc-ambient-ring is-a"></span>
                        <span class="cc-ambient-ring is-b"></span>
                        <span class="cc-ambient-grid"></span>
                        <span class="cc-ambient-noise"></span>
                    </div>
                    <div class="cc-shell-top" aria-label="<?php echo htmlspecialchars($ccTitle, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="cc-topbar">
                            <button type="button" class="cc-nav-toggle" id="ccNavToggle" aria-label="Open menu" aria-controls="ccSide" aria-expanded="false">
                                <i data-feather="menu" class="cc-nav-icon-open"></i>
                                <i data-feather="x" class="cc-nav-icon-close" style="display:none;"></i>
                            </button>
                            <div class="cc-topbar-crumb">
                                <i data-feather="home" class="cc-topbar-crumb-home"></i>
                                <span>Control Center</span>
                                <span class="cc-topbar-crumb-sep" aria-hidden="true">/</span>
                                <strong><?php echo htmlspecialchars($ccTitle, ENT_QUOTES, 'UTF-8'); ?></strong>
                            </div>
                            <div class="cc-topbar-tools">
                                <button type="button" class="cc-theme-toggle" id="ccThemeToggle" aria-label="Toggle theme" title="Toggle light / dark">
                                    <i data-feather="moon" class="cc-theme-icon-moon"></i>
                                    <i data-feather="sun" class="cc-theme-icon-sun"></i>
                                </button>
                                <span class="cc-topbar-avatar" aria-hidden="true"><?php echo $ccIsAdmin ? 'DA' : 'ME'; ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="cc-surface-body">
                        <div class="cc-content-container">
                            <header class="cc-page-hero">
                                <div class="cc-page-hero-art" aria-hidden="true">
                                    <svg viewBox="0 0 320 180" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <defs>
                                            <linearGradient id="ccHeroStroke" x1="0" y1="0" x2="320" y2="180" gradientUnits="userSpaceOnUse">
                                                <stop stop-color="currentColor" class="cc-hero-stop-a" stop-opacity="0.55"/>
                                                <stop offset="0.5" stop-color="currentColor" class="cc-hero-stop-b" stop-opacity="0.45"/>
                                                <stop offset="1" stop-color="currentColor" class="cc-hero-stop-c" stop-opacity="0.35"/>
                                            </linearGradient>
                                            <linearGradient id="ccHeroFill" x1="40" y1="20" x2="280" y2="160" gradientUnits="userSpaceOnUse">
                                                <stop stop-color="currentColor" class="cc-hero-stop-b" stop-opacity="0.18"/>
                                                <stop offset="1" stop-color="currentColor" class="cc-hero-stop-a" stop-opacity="0.04"/>
                                            </linearGradient>
                                        </defs>
                                        <path d="M28 128 C68 88, 92 72, 128 86 C164 100, 176 54, 214 48 C252 42, 268 78, 292 64" stroke="url(#ccHeroStroke)" stroke-width="2.5" stroke-linecap="round"/>
                                        <path d="M28 128 C68 88, 92 72, 128 86 C164 100, 176 54, 214 48 C252 42, 268 78, 292 64 L292 148 L28 148 Z" fill="url(#ccHeroFill)"/>
                                        <circle class="cc-hero-dot-a" cx="128" cy="86" r="4.5" fill-opacity="0.7"/>
                                        <circle class="cc-hero-dot-b" cx="214" cy="48" r="5.5" fill-opacity="0.75"/>
                                        <circle class="cc-hero-dot-c" cx="292" cy="64" r="4" fill-opacity="0.7"/>
                                        <rect class="cc-hero-bar-a" x="36" y="34" width="54" height="10" rx="3" fill-opacity="0.12"/>
                                        <rect class="cc-hero-bar-b" x="36" y="50" width="38" height="8" rx="3" fill-opacity="0.12"/>
                                        <path d="M248 112h36M248 122h28M248 132h32" stroke="currentColor" stroke-opacity="0.28" stroke-width="3" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                <div class="cc-page-hero-copy">
                                    <h1 class="cc-page-title"><?php echo htmlspecialchars($ccTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                                    <?php if ($ccSubtitle !== '') { ?>
                                        <p class="cc-page-subtitle"><?php echo htmlspecialchars($ccSubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <?php } ?>
                                </div>
                                <?php if ($ccActionsHtml !== '') { ?>
                                    <div class="cc-actions cc-page-actions"><?php echo $ccActionsHtml; ?></div>
                                <?php } ?>
                            </header>
                            <?php echo $ccBodyHtml; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function ($) {
    var featherTimer = null;
    function refreshIcons() {
        if (!window.feather) { return; }
        if (featherTimer) { clearTimeout(featherTimer); }
        featherTimer = setTimeout(function () {
            try { feather.replace(); } catch (e) {}
        }, 16);
    }
    refreshIcons();

    var $shell = $('#ccShell');
    var $backdrop = $('#ccSideBackdrop');
    var $mobileToggle = $('#ccNavToggle');
    var collapseKey = 'cc_sidebar_collapsed';

    function setSideCollapsed(collapsed) {
        if (window.innerWidth <= 991) {
            return;
        }
        $shell.toggleClass('cc-side-collapsed', !!collapsed);
        try { localStorage.setItem(collapseKey, collapsed ? '1' : '0'); } catch (e) {}
        $('#ccSideCollapse').attr({
            'aria-pressed': collapsed ? 'true' : 'false',
            'aria-label': collapsed ? 'Expand sidebar' : 'Collapse sidebar',
            'title': collapsed ? 'Expand sidebar' : 'Collapse sidebar'
        });
        refreshIcons();
    }

    function setNavOpen(open) {
        $shell.toggleClass('cc-nav-open', !!open);
        $('body').toggleClass('cc-nav-locked', !!open);
        $backdrop.prop('hidden', !open);
        $mobileToggle.attr('aria-expanded', open ? 'true' : 'false');
        $mobileToggle.find('.cc-nav-icon-open').toggle(!open);
        $mobileToggle.find('.cc-nav-icon-close').toggle(!!open);
        refreshIcons();
    }

    try {
        if (localStorage.getItem(collapseKey) === '1' && window.innerWidth > 991) {
            setSideCollapsed(true);
        }
    } catch (e) {}

    $('#ccSideCollapse').on('click', function () {
        if (window.innerWidth <= 991) {
            setNavOpen(!$shell.hasClass('cc-nav-open'));
            return;
        }
        setSideCollapsed(!$shell.hasClass('cc-side-collapsed'));
    });

    $mobileToggle.on('click', function () {
        setNavOpen(!$shell.hasClass('cc-nav-open'));
    });
    $backdrop.on('click', function () { setNavOpen(false); });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') { setNavOpen(false); }
    });
    $(window).on('resize', function () {
        if (window.innerWidth <= 991) {
            $shell.removeClass('cc-side-collapsed');
            setNavOpen(false);
        }
    });

    $('#ccThemeToggle').on('click', function () {
        if (window.CCTheme) { window.CCTheme.toggle(); }
        refreshIcons();
    });

    function openRowModal($row) {
        var $open = $row.find('.cc-row-open-trigger [data-act="ajax-modal"], .cc-brand-open-trigger [data-act="ajax-modal"]').first();
        if ($open.length) {
            $open.trigger('click');
        }
    }
    $(document).on('click', 'tr.cc-row-open, tr.cc-brand-open-row', function (e) {
        if ($(e.target).closest('a, button, .cc-col-actions, input, select, textarea, label').length) {
            return;
        }
        openRowModal($(this));
    });

    var ccDeleteUrls = {
        access: <?php echo json_encode(get_uri('api/v1/control-center/delete-user-access')); ?>,
        module: <?php echo json_encode(get_uri('api/v1/control-center/delete-module')); ?>,
        subscription: <?php echo json_encode(get_uri('api/v1/control-center/subscription-action')); ?>,
        plan: <?php echo json_encode(get_uri('api/v1/control-center/delete-plan')); ?>,
        brand: <?php echo json_encode(get_uri('api/v1/control-center/delete-brand')); ?>,
        branch: <?php echo json_encode(get_uri('api/v1/control-center/delete-branch')); ?>
    };

    function ccDeletePayload(kind, $btn) {
        if (kind === 'module') {
            return { id: $btn.attr('data-id') || '' };
        }
        if (kind === 'plan') {
            return { plan_code: $btn.attr('data-plan') || '' };
        }
        if (kind === 'subscription') {
            return { id: $btn.attr('data-id') || '', action: 'delete' };
        }
        if (kind === 'brand') {
            return { brand_id: $btn.attr('data-brand-id') || $btn.attr('data-id') || '' };
        }
        if (kind === 'branch') {
            return { branch_id: $btn.attr('data-branch-id') || $btn.attr('data-id') || '' };
        }
        return {
            id: $btn.attr('data-id') || '',
            access_id: $btn.attr('data-access-id') || '',
            module_key: $btn.attr('data-module-key') || '',
            user_id: $btn.attr('data-user-id') || '',
            brand_id: $btn.attr('data-brand-id') || '',
            branch_id: $btn.attr('data-branch-id') || '',
            scope: $btn.attr('data-scope') || ''
        };
    }

    $(document).on('click', '[data-cc-delete]', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        if ($btn.prop('disabled') || $btn.attr('data-busy') === '1') {
            return;
        }
        var kind = String($btn.attr('data-cc-delete') || 'access');
        var url = ccDeleteUrls[kind] || ccDeleteUrls.access;
        var title = $btn.attr('data-title') || 'Delete';
        var message = $btn.attr('data-confirm') || 'Delete this record?';
        var ask = (window.CCNotify && window.CCNotify.confirm)
            ? window.CCNotify.confirm({ title: title, message: message, confirmText: 'Delete', tone: 'danger' })
            : Promise.resolve(true);
        ask.then(function (yes) {
            if (!yes) { return; }
            var payload = ccDeletePayload(kind, $btn);
            if (window.ccAttachCsrf) { window.ccAttachCsrf(payload); }
            var label = $.trim($btn.text()) || 'Delete';
            $btn.attr('data-busy', '1').prop('disabled', true).text('Deleting…');
            $.ajax({
                url: url,
                method: 'POST',
                data: payload,
                dataType: 'json'
            }).done(function (res) {
                if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
                if (!res || !res.success) {
                    if (window.CCNotify) {
                        window.CCNotify.toast((res && res.message) ? res.message : 'Delete failed.', 'error');
                    }
                    $btn.attr('data-busy', '0').prop('disabled', false).text(label);
                    return;
                }
                var doneMsg = (res && res.message) ? res.message : 'Deleted.';
                var next = $btn.attr('data-cc-next') || '';
                if (window.CCNotify) {
                    window.CCNotify.go(next || window.location.href, doneMsg, 'success');
                    return;
                }
                if (next) {
                    window.location = next;
                    return;
                }
                window.location.reload();
            }).fail(function (xhr) {
                var msg = 'Delete failed';
                try {
                    var j = JSON.parse(xhr.responseText || '{}');
                    if (j && j.message) {
                        msg = (typeof j.message === 'string') ? j.message : 'Delete failed';
                    }
                } catch (err) {}
                if (window.CCNotify) { window.CCNotify.toast(msg, 'error'); }
                $btn.attr('data-busy', '0').prop('disabled', false).text(label);
            });
        });
    });
    $(document).on('keydown', 'tr.cc-row-open, tr.cc-brand-open-row', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') {
            return;
        }
        if ($(e.target).closest('a, button, .cc-col-actions, input, select, textarea, label').length) {
            return;
        }
        e.preventDefault();
        openRowModal($(this));
    });

    function labelTables() {
        $('body.cc-standalone .cc-table').each(function () {
            var $table = $(this);
            var labels = [];
            $table.find('thead th').each(function () {
                labels.push($.trim($(this).text()));
            });
            $table.find('tbody tr').each(function () {
                $(this).children('td').each(function (i) {
                    if (!this.getAttribute('data-label') && labels[i]) {
                        this.setAttribute('data-label', labels[i]);
                    }
                });
            });
        });
    }
    labelTables();

    // Production-style CSRF helpers for Control Center FormData / serialize posts.
    window.ccCsrfTokenName = function () {
        if (window.AppHelper && AppHelper.csrfTokenName) {
            return String(AppHelper.csrfTokenName);
        }
        var $el = $('input[type="hidden"][name*="csrf"]').first();
        return $el.length ? String($el.attr('name') || '') : '';
    };
    window.ccCsrfTokenValue = function () {
        var name = window.ccCsrfTokenName();
        if (!name) { return ''; }
        if (window.AppHelper && AppHelper.csrfHash) {
            return String(AppHelper.csrfHash);
        }
        var $el = $('input[type="hidden"][name="' + name + '"]').first();
        return $el.length ? String($el.val() || '') : '';
    };
    window.ccAttachCsrf = function (data) {
        var name = window.ccCsrfTokenName();
        var value = window.ccCsrfTokenValue();
        if (!name || !value || data == null) { return data; }
        if (typeof FormData !== 'undefined' && data instanceof FormData) {
            if (typeof data.set === 'function') { data.set(name, value); }
            else { data.append(name, value); }
            return data;
        }
        if (typeof data === 'object') {
            data[name] = value;
        }
        return data;
    };
    window.ccUpdateCsrfFromPayload = function (payload) {
        if (!payload || !payload.csrfHash) { return; }
        var name = window.ccCsrfTokenName();
        if (!name) { return; }
        if (window.AppHelper) { AppHelper.csrfHash = payload.csrfHash; }
        $('input[type="hidden"][name="' + name + '"]').val(payload.csrfHash);
    };

    /* Keep a single CSS scroll on .modal-body (kill app PerfectScrollbar height lock). */
    window.setModalScrollbar = function () {
        var $body = $('#ajaxModalContent').find('.modal-body');
        $body.css({ height: '', maxHeight: '', overflow: '' });
        $body.each(function () {
            if (this._ps_ && typeof this._ps_.destroy === 'function') {
                try { this._ps_.destroy(); } catch (e) {}
                this._ps_ = null;
            }
        });
    };
    $(document).on('shown.bs.modal', '#ajaxModal', function () {
        window.setModalScrollbar();
    });
})(window.jQuery);
</script>

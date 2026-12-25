<?php
/**
 * Control Center design system — tokens, layout, components, forms, modals, responsive.
 * Bundle lives only under app/Views/ControlCenter/styles/ (not assets/css).
 */
$ccStyleDir = APPPATH . 'Views/ControlCenter/styles/';
$ccStyleFiles = array(
    'tokens.php', 'palettes.php', 'layout.php', 'components.php', 'charts.php',
    'textures.php', 'forms.php', 'modals.php', 'motion.php', 'theme-apply.php', 'responsive.php',
    'shell-frame.php',
);
$ccBundlePath = $ccStyleDir . 'control-center.bundle.css';
$ccNeedsRebuild = !is_file($ccBundlePath);
if (!$ccNeedsRebuild) {
    $ccBundleMtime = (int) @filemtime($ccBundlePath);
    foreach ($ccStyleFiles as $ccStyleFile) {
        $ccStylePath = $ccStyleDir . $ccStyleFile;
        if (is_file($ccStylePath) && (int) @filemtime($ccStylePath) > $ccBundleMtime) {
            $ccNeedsRebuild = true;
            break;
        }
    }
}
if ($ccNeedsRebuild) {
    $ccCss = "/* Control Center bundle — auto-built from styles/ */\n";
    foreach ($ccStyleFiles as $ccStyleFile) {
        $ccStylePath = $ccStyleDir . $ccStyleFile;
        if (is_file($ccStylePath)) {
            $ccCss .= "\n/* === " . $ccStyleFile . " === */\n";
            $ccCss .= file_get_contents($ccStylePath);
            $ccCss .= "\n";
        }
    }
    @file_put_contents($ccBundlePath, $ccCss);
}
$ccBundleVer = is_file($ccBundlePath) ? (string) filemtime($ccBundlePath) : (string) time();
$ccBundleUrl = function_exists('get_uri')
    ? (get_uri('control-center/styles-bundle') . '?v=' . rawurlencode($ccBundleVer))
    : '';
?>
<script>
/* Apply saved theme/palette before CSS paints so chrome matches selection immediately. */
(function () {
    try {
        var allowed = ['sapphire', 'teal', 'indigo', 'emerald', 'amber', 'slate', 'ocean'];
        var theme = localStorage.getItem('cc_theme');
        if (theme !== 'dark' && theme !== 'light') {
            theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        var palette = String(localStorage.getItem('cc_palette') || 'emerald').toLowerCase();
        if (allowed.indexOf(palette) === -1) { palette = 'emerald'; }
        var root = document.documentElement;
        root.setAttribute('data-cc-theme', theme);
        root.setAttribute('data-cc-palette', palette);
        allowed.forEach(function (name) { root.classList.remove('cc-palette-' + name); });
        root.classList.add('cc-palette-' + palette);
        if (document.body) {
            document.body.setAttribute('data-cc-theme', theme);
            document.body.setAttribute('data-cc-palette', palette);
        }
    } catch (e) {}
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=JetBrains+Mono:wght@500;600&display=swap">
<?php if ($ccBundleUrl !== '') { ?>
<link rel="stylesheet" href="<?php echo htmlspecialchars($ccBundleUrl, ENT_QUOTES, 'UTF-8'); ?>">
<?php } elseif (is_file($ccBundlePath)) { ?>
<style id="cc-style-bundle"><?php echo file_get_contents($ccBundlePath); ?></style>
<?php } ?>
<script>
(function () {
    try {
        var key = 'cc_theme';
        var paletteKey = 'cc_palette';
        var allowedPalettes = ['sapphire', 'teal', 'indigo', 'emerald', 'amber', 'slate', 'ocean'];
        var saved = localStorage.getItem(key);
        var theme = (saved === 'dark' || saved === 'light')
            ? saved
            : ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light');
        document.documentElement.setAttribute('data-cc-theme', theme);
        var page = document.querySelector('.cc-page');
        if (page) { page.setAttribute('data-cc-theme', theme); }

        function normalizePalette(id) {
            id = String(id || '').toLowerCase();
            return allowedPalettes.indexOf(id) !== -1 ? id : 'emerald';
        }

        var palette = normalizePalette(localStorage.getItem(paletteKey) || 'emerald');
        allowedPalettes.forEach(function (name) {
            document.documentElement.classList.remove('cc-palette-' + name);
        });
        document.documentElement.classList.add('cc-palette-' + palette);
        document.documentElement.setAttribute('data-cc-palette', palette);
        if (page) { page.setAttribute('data-cc-palette', palette); }

        window.CCTheme = {
            get: function () {
                return document.documentElement.getAttribute('data-cc-theme') === 'dark' ? 'dark' : 'light';
            },
            set: function (mode) {
                mode = mode === 'dark' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-cc-theme', mode);
                if (document.body) { document.body.setAttribute('data-cc-theme', mode); }
                var p = document.querySelector('.cc-page');
                if (p) { p.setAttribute('data-cc-theme', mode); }
                try { localStorage.setItem(key, mode); } catch (e) {}
                document.dispatchEvent(new CustomEvent('cc:theme-changed', { detail: { mode: mode } }));
                document.querySelectorAll('[data-cc-mode]').forEach(function (el) {
                    el.classList.toggle('is-active', el.getAttribute('data-cc-mode') === mode);
                });
            },
            toggle: function () {
                this.set(this.get() === 'dark' ? 'light' : 'dark');
            }
        };

        window.CCPalette = {
            list: allowedPalettes.slice(),
            get: function () {
                return normalizePalette(document.documentElement.getAttribute('data-cc-palette') || 'emerald');
            },
            set: function (id) {
                id = normalizePalette(id || 'emerald');
                var root = document.documentElement;
                allowedPalettes.forEach(function (name) {
                    root.classList.remove('cc-palette-' + name);
                });
                root.classList.add('cc-palette-' + id);
                root.setAttribute('data-cc-palette', id);
                var p = document.querySelector('.cc-page');
                if (p) { p.setAttribute('data-cc-palette', id); }
                if (document.body) { document.body.setAttribute('data-cc-palette', id); }
                try { localStorage.setItem(paletteKey, id); } catch (e) {}
                document.dispatchEvent(new CustomEvent('cc:palette-changed', { detail: { palette: id } }));
                document.querySelectorAll('[data-cc-palette-option]').forEach(function (el) {
                    el.classList.toggle('is-active', el.getAttribute('data-cc-palette-option') === id);
                });
            }
        };

        /* Neutralize app setModalScrollbar (perfect-scrollbar + fixed height) on CC pages —
           it fights the single .modal-body flex scroll and recreates double scrollbars. */
        window.setModalScrollbar = function () {
            var $ = window.jQuery;
            if (!$) { return; }
            var $body = $('#ajaxModalContent').find('.modal-body');
            $body.css({ height: '', maxHeight: '', overflow: '' });
            if ($body.length && $body[0]._ps_ && typeof $body[0]._ps_.destroy === 'function') {
                try { $body[0]._ps_.destroy(); } catch (e) {}
            }
            if ($.fn.perfectScrollbar && $body.data('perfectScrollbar')) {
                try { $body.perfectScrollbar('destroy'); } catch (e2) {}
            }
        };

        // Shared ajax-modal opener + mandatory first-branch gate after brand create.
        window.CCOpenAjaxModal = function (opts) {
            opts = opts || {};
            var $ = window.jQuery;
            if (!$ || !opts.url) { return; }
            var data = { ajaxModal: 1 };
            var post = opts.post || {};
            Object.keys(post).forEach(function (key) {
                if (post[key] !== undefined && post[key] !== null) {
                    data[key] = post[key];
                }
            });
            if (opts.title) {
                $('#ajaxModalTitle').html(opts.title);
            }
            $('#ajaxModal .modal-header').removeClass('hide');
            $('#ajaxModal .modal-footer').removeClass('hide');
            if (window.CCModalLoader) { window.CCModalLoader.mount(); }
            $('#ajaxModalContent').html($('#ajaxModalOriginalContent').html());
            $('#ajaxModalContent').find('.original-modal-body').removeClass('original-modal-body').addClass('modal-body');
            if (!$('#ajaxModal').hasClass('show') && !$('#ajaxModal').is(':visible')) {
                $('#ajaxModal').modal('show');
            }
            $('#ajaxModal').find('.modal-dialog').removeClass('mini-modal');
            if (opts.large !== false) {
                $('#ajaxModal').find('.modal-dialog').addClass('custom-modal-lg');
            }
            $.ajax({
                url: opts.url,
                data: data,
                cache: false,
                type: 'POST',
                success: function (response) {
                    $('#ajaxModalContent').html(response);
                    if (typeof feather !== 'undefined' && feather.replace) { feather.replace(); }
                    if (typeof setSummernoteToAll === 'function') { setSummernoteToAll(true); }
                    /* Skip setModalScrollbar — CC uses CSS flex + single .modal-body scroll. */
                    if (typeof opts.onLoaded === 'function') { opts.onLoaded(); }
                }
            });
        };

        window.CCMandatoryBranch = {
            active: false,
            ctx: null,
            start: function (ctx) {
                ctx = ctx || {};
                var brandId = String(ctx.brandId || '').trim();
                if (!brandId) { return; }
                this.active = true;
                this.ctx = ctx;
                var self = this;
                var $ = window.jQuery;
                if ($) {
                    $('#ajaxModal').off('hide.bs.modal.ccMandatory').on('hide.bs.modal.ccMandatory', function (e) {
                        if (!self.active) { return; }
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        return false;
                    });
                    $('#ajaxModal').attr('data-cc-mandatory-branch', '1');
                    $('#ajaxModal .btn-close, #ajaxModal .close').hide();
                }
                window.CCOpenAjaxModal({
                    url: ctx.formUrl || <?php echo json_encode(get_uri('control-center/modal-form-branch')); ?>,
                    title: 'Create first branch',
                    large: true,
                    post: {
                        brand_id: brandId,
                        mandatory: 1
                    }
                });
            },
            complete: function (result) {
                result = result || {};
                this.active = false;
                var $ = window.jQuery;
                if ($) {
                    $('#ajaxModal').off('hide.bs.modal.ccMandatory');
                    $('#ajaxModal').removeAttr('data-cc-mandatory-branch');
                    $('#ajaxModal .btn-close, #ajaxModal .close').show();
                }
                try {
                    localStorage.setItem('cc_workspace_context', JSON.stringify({
                        brand_id: String((this.ctx && this.ctx.brandId) || result.brandId || ''),
                        brand_code: String((this.ctx && this.ctx.brandId) || result.brandId || ''),
                        branch_id: String(result.branchId || result.branch_code || ''),
                        branch_code: String(result.branch_code || result.branchId || ''),
                        updated_at: Date.now()
                    }));
                } catch (err) {}
                var redirect = result.redirect
                    || (this.ctx && this.ctx.redirectAfter)
                    || <?php echo json_encode(get_uri('control-center/branches')); ?>;
                window.location = redirect;
            }
        };
    } catch (e) {}
})();
</script>

<?php
helper('dashboard_theme');

$login_user = $login_user ?? null;
if (!efactor_user_is_platform_admin($login_user)) {
    return;
}

$saved_theme = efactor_get_dashboard_theme();
$theme_catalog = efactor_dashboard_theme_catalog();
$csrf_name = function_exists('csrf_token') ? csrf_token() : '';
$csrf_hash = function_exists('csrf_hash') ? csrf_hash() : '';
$save_url = site_url('dashboard/theme/save');
$reset_url = site_url('dashboard/theme/reset');
?>

<button
    type="button"
    class="ef-theme-fab"
    id="efThemeFab"
    aria-haspopup="dialog"
    aria-controls="efThemeDrawer"
>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
        <path d="M12 3v1M12 20v1M5 12H4M20 12h1M7.05 7.05 6.34 6.34M17.66 17.66l-.71-.71M7.05 16.95l-.71.71M17.66 6.34l-.71.71"></path>
        <circle cx="12" cy="12" r="4.2"></circle>
    </svg>
    Customize Theme
</button>

<div class="ef-theme-backdrop" id="efThemeBackdrop" hidden></div>

<aside
    class="ef-theme-drawer"
    id="efThemeDrawer"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="efThemeTitle"
>
    <header class="ef-theme-header">
        <span class="ef-theme-kicker">ADMIN ONLY</span>
        <h2 id="efThemeTitle">Customize Dashboard</h2>
        <p>Theme. Choose the appearance used across your EFACTOR workspace.</p>
        <button type="button" class="ef-theme-close" id="efThemeClose" aria-label="Close theme customizer">×</button>
    </header>

    <div
        class="ef-theme-body"
        id="efThemeCustomizer"
        data-saved-theme="<?php echo esc($saved_theme); ?>"
        data-save-url="<?php echo esc($save_url); ?>"
        data-reset-url="<?php echo esc($reset_url); ?>"
        data-csrf-name="<?php echo esc($csrf_name); ?>"
        data-csrf-hash="<?php echo esc($csrf_hash); ?>"
    >
        <div class="ef-theme-grid" role="radiogroup" aria-label="Dashboard themes">
            <?php foreach ($theme_catalog as $theme_key => $theme) { ?>
                <button
                    type="button"
                    class="ef-theme-card<?php echo $theme_key === $saved_theme ? ' is-selected' : ''; ?>"
                    role="radio"
                    aria-checked="<?php echo $theme_key === $saved_theme ? 'true' : 'false'; ?>"
                    data-theme-key="<?php echo esc($theme_key); ?>"
                    style="--theme-bg: <?php echo esc($theme['bg']); ?>; --theme-header: <?php echo esc($theme['header']); ?>; --theme-primary: <?php echo esc($theme['primary']); ?>; --theme-card: <?php echo esc($theme['card']); ?>; --theme-text: <?php echo esc($theme['text']); ?>; --theme-muted: <?php echo esc($theme['muted']); ?>; --theme-border: <?php echo esc($theme['border']); ?>;"
                >
                    <div class="ef-theme-card-head">
                        <strong><?php echo esc($theme['name']); ?></strong>
                        <span class="ef-theme-selected-flag" aria-hidden="true">✓ Selected</span>
                    </div>
                    <div class="ef-theme-swatches" aria-hidden="true">
                        <span style="background: <?php echo esc($theme['primary']); ?>"></span>
                        <span style="background: <?php echo esc($theme['bg']); ?>"></span>
                        <span style="background: <?php echo esc($theme['card']); ?>"></span>
                        <span style="background: <?php echo esc($theme['border']); ?>"></span>
                    </div>
                    <div class="ef-theme-mini" aria-hidden="true">
                        <span class="ef-theme-mini-header"></span>
                        <span class="ef-theme-mini-body">
                            <span class="ef-theme-mini-icon"></span>
                            <span class="ef-theme-mini-card">
                                <b></b>
                                <i></i>
                            </span>
                        </span>
                    </div>
                    <small><?php echo esc($theme['description']); ?></small>
                </button>
            <?php } ?>
        </div>
    </div>

    <footer class="ef-theme-footer">
        <button type="button" class="ef-theme-btn" id="efThemeReset">Reset to Default</button>
        <button type="button" class="ef-theme-btn" id="efThemeCancel">Cancel</button>
        <button type="button" class="ef-theme-btn ef-theme-btn-primary" id="efThemeApply">Apply Theme</button>
    </footer>
</aside>

<div class="ef-theme-toast" id="efThemeToast" role="status" aria-live="polite" hidden></div>

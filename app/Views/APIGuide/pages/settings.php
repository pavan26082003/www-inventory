<?php
$agThemeColor = isset($agThemeColor) ? strtolower(trim((string) $agThemeColor)) : '';
$agThemePresets = isset($agThemePresets) && is_array($agThemePresets) ? $agThemePresets : array();
$agThemeDefault = isset($agThemeDefault) ? strtolower(trim((string) $agThemeDefault)) : '#7c3aed';
$agCsrfName = isset($agCsrfName) ? (string) $agCsrfName : 'rise_csrf_token';
$agCsrfHash = isset($agCsrfHash) ? (string) $agCsrfHash : '';

if (!preg_match('/^#[0-9a-f]{6}$/', $agThemeColor)) {
    $agThemeColor = '';
}
if (!preg_match('/^#[0-9a-f]{6}$/', $agThemeDefault)) {
    $agThemeDefault = '#7c3aed';
}

$presetColors = array();
foreach ($agThemePresets as $preset) {
    if (!is_array($preset)) {
        continue;
    }
    $presetColor = strtolower(trim((string) ($preset['color'] ?? '')));
    if (preg_match('/^#[0-9a-f]{6}$/', $presetColor)) {
        $presetColors[$presetColor] = true;
    }
}
$customSelected = $agThemeColor !== '' && !isset($presetColors[$agThemeColor]);
$pickerValue = $agThemeColor !== '' ? $agThemeColor : $agThemeDefault;
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap">

<section class="ag-settings">
    <p class="ag-eyebrow">SETTINGS</p>
    <h1>Settings</h1>
    <p class="ag-settings-lead">Personal appearance for this API Guide account.</p>

    <article
        class="ag-settings-card"
        id="agAccentPicker"
        data-save-url="<?= esc(site_url('api-guide/preferences/theme-color')) ?>"
        data-csrf-name="<?= esc($agCsrfName) ?>"
        data-csrf-hash="<?= esc($agCsrfHash) ?>"
        data-current="<?= esc($agThemeColor) ?>"
        data-default="<?= esc($agThemeDefault) ?>"
    >
        <header class="ag-settings-head">
            <div>
                <h2>Appearance</h2>
                <p>Theme mode and accent color are saved for you only.</p>
            </div>
        </header>

        <div class="ag-settings-block">
            <div>
                <h3>Theme Mode</h3>
                <p>Light and dark stay in step with the header toggle.</p>
            </div>
            <div class="ag-theme-modes" id="agThemeModes" role="radiogroup" aria-label="Theme Mode">
                <label class="ag-theme-mode">
                    <input type="radio" name="ag_theme_mode" value="light">
                    <span class="ag-theme-preview is-light" aria-hidden="true"><i></i><b></b><b></b></span>
                    <span class="ag-theme-mode-copy">
                        <strong>Light</strong>
                        <small>Bright workspace</small>
                    </span>
                </label>
                <label class="ag-theme-mode">
                    <input type="radio" name="ag_theme_mode" value="dark">
                    <span class="ag-theme-preview is-dark" aria-hidden="true"><i></i><b></b><b></b></span>
                    <span class="ag-theme-mode-copy">
                        <strong>Dark</strong>
                        <small>Low-glare workspace</small>
                    </span>
                </label>
            </div>
        </div>

        <div class="ag-settings-block">
            <div>
                <h3>Customize Theme</h3>
                <p>Choose an accent for buttons, links, and the active sidebar item.</p>
            </div>
            <div class="ag-theme-presets" role="list">
                <?php foreach ($agThemePresets as $preset): ?>
                    <?php
                    if (!is_array($preset)) {
                        continue;
                    }
                    $presetColor = strtolower(trim((string) ($preset['color'] ?? '')));
                    $presetLabel = trim((string) ($preset['label'] ?? 'Color'));
                    if (!preg_match('/^#[0-9a-f]{6}$/', $presetColor)) {
                        continue;
                    }
                    $selected = $agThemeColor === $presetColor;
                    ?>
                    <button
                        type="button"
                        class="ag-theme-preset<?= $selected ? ' is-selected' : '' ?>"
                        data-ag-accent="<?= esc($presetColor) ?>"
                        role="listitem"
                        aria-pressed="<?= $selected ? 'true' : 'false' ?>"
                    >
                        <i style="background:<?= esc($presetColor) ?>"></i>
                        <span><?= esc($presetLabel) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ag-settings-tools">
            <label class="ag-settings-custom<?= $customSelected ? ' is-selected' : '' ?>" id="agAccentCustomRow">
                <span>Custom Color</span>
                <input
                    type="color"
                    id="agAccentCustom"
                    value="<?= esc($pickerValue) ?>"
                    aria-label="Custom Color"
                >
            </label>
            <button class="ag-settings-reset" type="button" id="agAccentReset">
                Reset to Default
            </button>
        </div>
        <p class="ag-accent-error" id="agAccentError" hidden></p>
    </article>
</section>

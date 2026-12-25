<?php

/**
 * HRMS Settings — Enterprise View
 *
 * Minimal, professional UI with:
 *  - Company profile + logo upload
 *  - Admin profile + photo upload
 *  - General preferences (theme, language, timezone, date format)
 *  - Notification toggles
 *  - Sound alert selection with live preview
 *  - Accessible, keyboard-friendly, mobile-responsive
 *
 * PHP 7.4 compatible. CodeIgniter 4 helper functions used.
 */

/* ── Helper functions (guarded to allow multiple includes) ── */
if (!function_exists('hrms_settings_get')) {
    function hrms_settings_get($arr, $key, $default = '')
    {
        return (is_array($arr) && array_key_exists($key, $arr)) ? $arr[$key] : $default;
    }
}
if (!function_exists('hrms_settings_e')) {
    function hrms_settings_e($v)
    {
        return esc((string) $v);
    }
}
if (!function_exists('hrms_settings_checked')) {
    function hrms_settings_checked($v)
    {
        return !empty($v) ? 'checked' : '';
    }
}
if (!function_exists('hrms_settings_sel')) {
    function hrms_settings_sel($v, $expected)
    {
        return (string)$v === (string)$expected ? 'selected' : '';
    }
}

/* ── Data extraction ── */
$company = isset($company) && is_array($company) ? $company : [];
$admin   = isset($admin)   && is_array($admin)   ? $admin   : [];
$settings = isset($settings) && is_array($settings) ? $settings : [];

$companyName      = hrms_settings_get($company, 'name', '');
$companyLegal     = hrms_settings_get($company, 'legal_name', '');
$companyCode      = hrms_settings_get($company, 'brand_code', '');
$companyEmail     = hrms_settings_get($company, 'email', '');
$companyPhone     = hrms_settings_get($company, 'phone', '');
$companyAddress   = hrms_settings_get($company, 'address', '');
$companyLogoText  = hrms_settings_get($company, 'logo_text', 'C');
$companyLogoUrl   = hrms_settings_get($company, 'logo_url', '');

$adminFirst       = hrms_settings_get($admin, 'first_name', '');
$adminLast        = hrms_settings_get($admin, 'last_name', '');
$adminDisplay     = hrms_settings_get($admin, 'display_name', '');
$adminEmail       = hrms_settings_get($admin, 'work_email', '');
$adminMobile      = hrms_settings_get($admin, 'mobile', '');
$adminRoleLabel   = hrms_settings_get($admin, 'role_label', 'Admin');
$adminPhotoText   = hrms_settings_get($admin, 'photo_text', 'A');
$adminPhotoUrl    = hrms_settings_get($admin, 'profile_photo_url', '');

$theme            = hrms_settings_get($settings, 'theme', 'light');

/* Neutral Graphite plus Inventory accent choices. Light and dark share one saved key. */
$themePalettes = [
    'neutral-graphite' => ['label' => 'Neutral Graphite', 'hint' => 'Dark mode uses a white accent'],
    'inv-magenta' => ['label' => 'Magenta', 'hint' => 'Inventory accent'],
    'inv-lavender' => ['label' => 'Lavender', 'hint' => 'Inventory accent'],
    'inv-red' => ['label' => 'Red', 'hint' => 'Inventory accent'],
    'inv-indigo' => ['label' => 'Indigo', 'hint' => 'Inventory accent'],
    'inv-midnight' => ['label' => 'Midnight', 'hint' => 'Inventory accent'],
    'inv-coral' => ['label' => 'Coral', 'hint' => 'Inventory accent'],
    'inv-apricot' => ['label' => 'Apricot', 'hint' => 'Inventory accent'],
    'inv-charcoal' => ['label' => 'Charcoal', 'hint' => 'Default theme'],
    'inv-royal' => ['label' => 'Royal', 'hint' => 'Inventory accent'],
    'inv-slate' => ['label' => 'Slate', 'hint' => 'Inventory accent'],
    'inv-teal' => ['label' => 'Teal', 'hint' => 'Inventory accent'],
    'inv-violet' => ['label' => 'Violet', 'hint' => 'Inventory accent'],
    'inv-rose' => ['label' => 'Rose', 'hint' => 'Inventory accent'],
];

$langCode         = hrms_settings_get($settings, 'language_code', 'en-US');
$timezone         = hrms_settings_get($settings, 'timezone', 'Asia/Kolkata');
$dateFormat       = hrms_settings_get($settings, 'date_format', 'MMM DD, YYYY');
$notif            = hrms_settings_get($settings, 'notifications', true);
$emailNotif       = hrms_settings_get($settings, 'email_notifications', true);
$systemNotif      = hrms_settings_get($settings, 'system_notifications', true);
$weeklyReports    = hrms_settings_get($settings, 'weekly_reports', true);
$soundAlerts      = hrms_settings_get($settings, 'sound_alerts', true);
$soundTheme       = hrms_settings_get($settings, 'sound_theme', 'default');
$allowedSoundThemes = ['default', 'soft', 'chime', 'none'];
if (!in_array((string) $soundTheme, $allowedSoundThemes, true)) {
    $soundTheme = 'default';
}

$settingsBase     = site_url('hrms/admin/settings');
$csrfName         = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash         = function_exists('csrf_hash')  ? csrf_hash()  : '';

$canUpdateCompany     = !empty($can_update_company) || !empty($can_update_settings);
$canUpdateProfile     = array_key_exists('can_update_profile', get_defined_vars()) ? !empty($can_update_profile) : true;
$canUpdatePreferences = array_key_exists('can_update_preferences', get_defined_vars()) ? !empty($can_update_preferences) : true;
$defaultSettingsTab   = 'general';
$settingsError        = isset($settings_error) ? (string) $settings_error : '';
$settingsWarning      = isset($settings_warning) ? (string) $settings_warning : '';
?>
<section
    class="hs-page"
    data-hs-page
    data-settings-base="<?= hrms_settings_e($settingsBase) ?>"
    data-csrf-name="<?= hrms_settings_e($csrfName) ?>"
    data-csrf-hash="<?= hrms_settings_e($csrfHash) ?>"
    data-can-update-company="<?= $canUpdateCompany ? '1' : '0' ?>"
    data-can-update-profile="<?= $canUpdateProfile ? '1' : '0' ?>"
    data-can-update-preferences="<?= $canUpdatePreferences ? '1' : '0' ?>">

    <?php if ($settingsError !== ''): ?>
        <div class="hs-alert hs-alert-error">
            <?= hrms_settings_e($settingsError) ?>
        </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════════════════════
     SCOPED STYLES
════════════════════════════════════════════════════════════ -->
    <style>
        /* ── CSS custom properties (cascade from shell theme vars) ─ */
        .hs-page {
            --hs-bg: var(--ems-main-bg, var(--surface-soft));
            --hs-surface: var(--ems-surface, var(--surface));
            --hs-surface2: var(--ems-surface-soft, var(--surface-soft));
            --hs-control: var(--ems-control-bg, var(--hs-surface));
            --hs-control-hover: var(--ems-control-hover-bg, var(--hs-surface2));
            --hs-border: var(--ems-border-card, var(--ems-border, var(--border)));
            --hs-border-soft: var(--ems-border-light, var(--ems-border, var(--border)));
            --hs-text: var(--ems-text, var(--text));
            --hs-text-soft: var(--ems-text-soft, var(--text));
            --hs-muted: var(--ems-muted, var(--muted));
            --hs-muted-2: var(--ems-muted-2, var(--muted-2));
            --hs-primary: var(--ems-primary, var(--primary));
            --hs-primary-h: var(--ems-primary-dark, var(--primary-dark));
            --hs-primary-s: var(--ems-primary-soft, var(--primary-soft));
            --hs-success: var(--ems-emerald, var(--emerald));
            --hs-success-s: var(--ems-emerald-soft, var(--ems-primary-soft, var(--primary-soft)));
            --hs-danger: var(--ems-red, var(--red));
            --hs-danger-s: var(--ems-red-soft, var(--ems-primary-soft, var(--primary-soft)));
            --hs-warning: var(--ems-orange, var(--orange));
            --hs-warning-s: var(--ems-orange-soft, var(--ems-primary-soft, var(--primary-soft)));
            --hs-info: var(--ems-blue, var(--blue));
            --hs-info-s: var(--ems-blue-soft, var(--ems-primary-soft, var(--primary-soft)));
            --hs-on-primary: var(--ems-on-primary, var(--ems-surface, var(--surface)));
            --hs-on-status: var(--ems-surface, var(--surface));
            --hs-radius: var(--ems-radius-md, var(--radius-md));
            --hs-radius-sm: var(--ems-radius-sm, var(--radius-md));
            --hs-shadow: var(--ems-shadow-card, var(--shadow-card));
            --hs-shadow-hover: var(--ems-shadow-card-hover, var(--shadow-card));
            --hs-shadow-focus: var(--ems-shadow-focus);

            width: 100%;
            max-width: 1360px;
            margin: 0 auto;
            padding: clamp(16px, 2.2vw, 32px);
            color: var(--hs-text);
            font-size: 14px;
            line-height: 1.6;
        }

        .hs-page *,
        .hs-page *::before,
        .hs-page *::after {
            box-sizing: border-box;
        }

        .hs-alert {
            margin-bottom: 16px;
            padding: 13px 15px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            color: var(--hs-text);
            font-size: 13px;
            font-weight: 600;
            line-height: 1.5;
        }

        .hs-alert-error {
            border-color: var(--hs-danger);
            background: var(--hs-danger-s);
            color: var(--hs-danger);
        }

        .hs-panel-gap {
            margin-bottom: 18px;
        }

        .hs-sound-label {
            margin: 14px 0 4px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: var(--hs-muted);
        }

        .hs-sound-inline-icon {
            width: 15px;
            height: 15px;
            color: var(--hs-primary);
        }

        .hs-sound-test-btn {
            margin-left: auto;
            min-height: 28px;
            padding: 0 10px;
            font-size: 11px;
        }

        /* ── Header bar ─────────────────────────────────────────── */
        .hs-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .hs-header-left h1 {
            margin: 0;
            font-size: clamp(20px, 2.4vw, 26px);
            font-weight: 700;
            letter-spacing: -.03em;
            color: var(--hs-text);
        }

        .hs-header-left p {
            margin: 4px 0 0;
            font-size: 13px;
            color: var(--hs-muted);
        }

        .hs-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--hs-primary-s);
            color: var(--hs-primary);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .07em;
        }

        .hs-badge svg {
            width: 13px;
            height: 13px;
        }

        /* ── Overview strip ─────────────────────────────────────── */
        .hs-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }

        .hs-strip-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            box-shadow: var(--hs-shadow);
            min-width: 0;
        }

        .hs-strip-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            border-radius: var(--hs-radius-sm);
            background: var(--hs-primary-s);
            color: var(--hs-primary);
        }

        .hs-strip-icon svg {
            width: 18px;
            height: 18px;
        }

        .hs-strip-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--hs-muted);
        }

        .hs-strip-value {
            font-size: 14px;
            font-weight: 600;
            color: var(--hs-text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 180px;
        }

        /* ── Layout tabs ─────────────────────────────────────────── */
        .hs-tabs {
            display: flex;
            gap: 2px;
            border-bottom: 1px solid var(--hs-border);
            margin-bottom: 22px;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .hs-tabs::-webkit-scrollbar {
            display: none;
        }

        .hs-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 16px;
            border: none;
            border-bottom: 2px solid transparent;
            background: none;
            color: var(--hs-muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: color .15s, border-color .15s;
            margin-bottom: -1px;
        }

        .hs-tab svg {
            width: 15px;
            height: 15px;
        }

        .hs-tab:hover {
            color: var(--hs-text);
        }

        .hs-tab.active {
            color: var(--hs-primary);
            border-bottom-color: var(--hs-primary);
        }

        .hs-tab-panel {
            display: none;
        }

        .hs-tab-panel.active {
            display: block;
        }

        /* ── Card ────────────────────────────────────────────────── */
        .hs-card {
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            box-shadow: var(--hs-shadow);
            overflow: hidden;
            margin-bottom: 18px;
        }

        .hs-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 20px 22px;
            border-bottom: 1px solid var(--hs-border);
            background: var(--hs-surface2);
        }

        .hs-card-head h2 {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        .hs-card-head h2 svg {
            width: 18px;
            height: 18px;
            color: var(--hs-primary);
        }

        .hs-card-head p {
            margin: 5px 0 0;
            font-size: 13px;
            color: var(--hs-muted);
        }

        .hs-card-body {
            padding: 22px;
        }

        /* ── Action buttons ──────────────────────────────────────── */
        .hs-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .hs-btn {
            appearance: none;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius-sm);
            min-height: 38px;
            padding: 0 14px;
            background: var(--hs-surface);
            color: var(--hs-text);
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, border-color .15s, transform .12s, opacity .15s;
            white-space: nowrap;
            text-decoration: none;
        }

        .hs-btn svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .hs-btn:hover:not(:disabled) {
            border-color: var(--hs-primary);
            background: var(--hs-primary-s);
            transform: translateY(-1px);
        }

        .hs-btn:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .hs-btn-primary {
            border-color: var(--hs-primary);
            background: var(--hs-primary);
            color: var(--hs-on-primary);
        }

        .hs-btn-primary:hover:not(:disabled) {
            background: var(--hs-primary-h);
            border-color: var(--hs-primary-h);
            color: var(--hs-on-primary);
        }

        .hs-btn-ghost {
            border-color: transparent;
            background: transparent;
        }

        .hs-btn-ghost:hover:not(:disabled) {
            border-color: var(--hs-border);
            background: var(--hs-surface2);
        }

        .hs-btn-danger {
            color: var(--hs-danger);
        }

        .hs-btn-danger:hover:not(:disabled) {
            border-color: var(--hs-danger);
            background: var(--hs-danger-s);
        }



        /* ── Professional read-only company profile ───────────────── */
        .hs-company-readonly {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr);
            gap: clamp(16px, 2vw, 26px);
            align-items: start;
        }

        .hs-company-identity {
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: linear-gradient(180deg, var(--hs-primary-s), var(--hs-surface));
            padding: 22px;
            text-align: center;
        }

        .hs-company-identity .hs-avatar {
            margin-bottom: 16px;
            background: var(--hs-primary);
        }

        .hs-company-name {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -.03em;
            color: var(--hs-text);
        }

        .hs-company-code-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 5px 10px;
            border-radius: 999px;
            background: var(--hs-primary-s);
            color: var(--hs-primary);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .04em;
        }

        .hs-company-subtext {
            margin: 12px 0 0;
            color: var(--hs-muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .hs-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .hs-info-item {
            min-height: 86px;
            padding: 15px 16px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
        }

        .hs-info-item span {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 7px;
            color: var(--hs-muted);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .hs-info-item span svg {
            width: 13px;
            height: 13px;
            color: var(--hs-primary);
        }

        .hs-info-item strong {
            display: block;
            color: var(--hs-text);
            font-size: 14px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .hs-info-item-full {
            grid-column: 1 / -1;
            min-height: 96px;
        }

        /* ── Form layout ─────────────────────────────────────────── */
        .hs-form-layout {
            display: grid;
            grid-template-columns: 260px minmax(0, 1fr);
            gap: clamp(16px, 2vw, 26px);
            align-items: start;
        }

        .hs-upload-panel {
            position: sticky;
            top: 16px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface2);
            padding: 18px;
            text-align: center;
        }

        .hs-avatar {
            width: 110px;
            height: 110px;
            margin: 0 auto 14px;
            border-radius: var(--hs-radius);
            display: grid;
            place-items: center;
            overflow: hidden;
            background: var(--hs-primary);
            color: var(--hs-on-primary);
            font-size: 42px;
            font-weight: 800;
            letter-spacing: -.06em;
            box-shadow: var(--hs-shadow-hover);
        }

        .hs-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .hs-upload-panel h3 {
            margin: 0 0 4px;
            font-size: 14px;
            font-weight: 700;
        }

        .hs-upload-panel p {
            margin: 0 0 14px;
            font-size: 12px;
            color: var(--hs-muted);
            line-height: 1.5;
        }

        .hs-drop {
            border: 1.5px dashed var(--hs-border);
            border-radius: var(--hs-radius);
            padding: 14px 10px;
            background: var(--hs-surface);
            color: var(--hs-muted);
            font-size: 12px;
            transition: border-color .15s, background .15s;
            cursor: pointer;
        }

        .hs-drop.drag-over {
            border-color: var(--hs-primary);
            background: var(--hs-primary-s);
        }

        .hs-drop-icon {
            margin: 0 auto 6px;
            width: 26px;
            height: 26px;
            color: var(--hs-primary);
            opacity: .7;
        }

        .hs-file-name {
            display: block;
            margin-top: 8px;
            font-size: 11px;
            color: var(--hs-muted);
            word-break: break-word;
        }

        /* ── Form grid ───────────────────────────────────────────── */
        .hs-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .hs-field {
            min-width: 0;
        }

        .hs-field-full {
            grid-column: 1 / -1;
        }

        .hs-label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0 0 7px;
            font-size: 12px;
            font-weight: 700;
            color: var(--hs-text);
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        .hs-label svg {
            width: 13px;
            height: 13px;
            color: var(--hs-primary);
        }

        .hs-req {
            color: var(--hs-danger);
            margin-left: 2px;
        }

        .hs-control,
        .hs-select,
        .hs-textarea {
            width: 100%;
            min-height: 42px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius-sm);
            background: var(--hs-surface);
            color: var(--hs-text);
            padding: 0 12px;
            font-size: 14px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
            font-family: inherit;
        }

        .hs-textarea {
            min-height: 100px;
            resize: vertical;
            padding-top: 10px;
            line-height: 1.6;
        }

        .hs-control:focus,
        .hs-select:focus,
        .hs-textarea:focus {
            border-color: var(--hs-primary);
            box-shadow: 0 0 0 3px var(--hs-primary-s);
        }

        .hs-control:disabled,
        .hs-select:disabled,
        .hs-textarea:disabled {
            background: var(--hs-surface2);
            cursor: not-allowed;
            opacity: .75;
        }

        .hs-help {
            margin-top: 5px;
            font-size: 11px;
            color: var(--hs-muted);
            line-height: 1.4;
        }

        /* ── General settings two-col ────────────────────────────── */
        .hs-general-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 380px;
            gap: 18px;
            align-items: start;
        }

        .hs-panel {
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface2);
            padding: 18px;
        }

        .hs-panel h3 {
            margin: 0 0 14px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--hs-muted);
        }

        .hs-select-list {
            display: grid;
            gap: 12px;
        }

        /* ── Theme picker ────────────────────────────────────────── */
        .hs-theme-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 18px;
        }

        .hs-theme-opt {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 60px;
            border: 1.5px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            color: var(--hs-muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .15s, background .15s, color .15s, transform .12s;
        }

        .hs-theme-opt svg {
            width: 17px;
            height: 17px;
        }

        .hs-theme-opt:hover {
            transform: translateY(-1px);
            border-color: var(--hs-primary);
            color: var(--hs-text);
        }

        .hs-theme-opt.active {
            border-color: var(--hs-primary);
            background: var(--hs-primary-s);
            color: var(--hs-primary);
        }

        /* Paired light/dark preview gallery — settings page only. */
        .hs-dark-gallery { margin-bottom: 22px; padding: 18px; border: 1px solid var(--hs-border); border-radius: 8px; background: var(--hs-surface); }
        .hs-dark-gallery-top { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:15px; }
        .hs-dark-gallery-title h3 { margin:0; font-size:15px; font-weight:650; color:var(--hs-text); display:flex; align-items:center; gap:8px; }
        .hs-dark-gallery-title h3 svg { width:18px; height:18px; color:var(--hs-primary); }
        .hs-dark-gallery-title p { font-size:12px; line-height:1.5; margin:4px 0 0; color:var(--hs-muted); }
        .hs-dark-mode-row { display:flex; gap:7px; flex-wrap:wrap; }
        .hs-dark-mode-row .hs-theme-opt { min-height:36px; min-width:88px; padding:0 14px; border-radius:6px; }
        .hs-palette-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr)); gap:12px; }
        .hs-palette-card { display:block; width:100%; min-width:0; appearance:none; border:2px solid var(--hs-border); border-radius:8px; background:var(--hs-surface); padding:7px; color:var(--hs-text); text-align:left; cursor:pointer; transition:border-color .16s, box-shadow .16s, transform .16s; }
        .hs-palette-card:hover { transform:translateY(-2px); border-color:var(--hs-primary); }
        .hs-palette-card:focus-visible { outline:2px solid var(--hs-primary); outline-offset:2px; }
        .hs-palette-card.active { border-color:var(--hs-primary); box-shadow:0 0 0 2px var(--hs-primary-s); }
        .hs-palette-preview { display:flex; gap:5px; width:100%; height:66px; border-radius:6px; overflow:hidden; background:var(--hrms-palette-bg); border:1px solid var(--hrms-palette-border); }
        .hs-palette-preview-pair { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:6px; }
        .hs-palette-variant { display:flex; flex-direction:column; gap:4px; min-width:0; }
        .hs-palette-variant-label { font-size:10px; font-weight:600; color:var(--hs-muted); padding-left:2px; }
        .hs-palette-rail { display:flex; flex-direction:column; gap:4px; width:22%; padding:6px 3px; background:var(--hrms-palette-panel); border-right:1px solid var(--hrms-palette-border); }
        .hs-palette-line { height:5px; border-radius:3px; background:var(--hrms-palette-muted); opacity:.6; }
        .hs-palette-line.accent { background:var(--hrms-palette-accent); opacity:1; }
        .hs-palette-stage { flex:1; display:flex; flex-direction:column; gap:4px; min-width:0; padding:6px 3px 4px 0; }
        .hs-palette-toolbar { height:11px; background:var(--hrms-palette-panel); border-radius:3px; }
        .hs-palette-panels { display:flex; gap:5px; flex:1; }
        .hs-palette-kpi { min-width:0; flex:1; border-radius:4px; background:var(--hrms-palette-panel); border:1px solid var(--hrms-palette-border); display:flex; align-items:flex-end; padding:6px 4px; }
        .hs-palette-kpi i { display:block; background:var(--hrms-palette-accent); width:48%; height:5px; border-radius:3px; }
        .hs-palette-table { height:14px; background:var(--hrms-palette-soft); border-radius:3px; border:1px solid var(--hrms-palette-border); }
        .hs-palette-meta { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:10px 4px 0; }
        .hs-palette-meta strong { font-size:12px; font-weight:650; color:var(--hs-text); }
        .hs-palette-meta svg { height:16px; width:16px; color:var(--hs-primary); visibility:hidden; }
        .hs-palette-card.active .hs-palette-meta svg { visibility:visible; }
        .hs-palette-card small { display:block; padding:2px 4px 5px; font-size:10px; color:var(--hs-muted); line-height:1.4; }
        .hs-dark-gallery-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; border-top:1px solid var(--hs-border); margin-top:16px; padding-top:14px; }
        .hs-dark-selection { display:flex; flex-direction:column; gap:2px; }
        .hs-dark-selection strong { font-size:12px; color:var(--hs-text); }
        .hs-dark-selection span { font-size:11px; color:var(--hs-muted); }
        .hs-dark-actions { display:flex; align-items:center; flex-wrap:wrap; gap:7px; }
        @media(max-width:680px) { .hs-dark-gallery { padding:12px; } .hs-palette-grid {grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px;} .hs-palette-card {padding:5px;} .hs-palette-preview {height:55px;} }
        @media(max-width:390px) { .hs-palette-grid {grid-template-columns:1fr;} }

        /* ── Toggle list ─────────────────────────────────────────── */
        .hs-toggle-list {
            display: grid;
            gap: 8px;
        }

        .hs-toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 14px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            transition: border-color .15s;
        }

        .hs-toggle-row:hover {
            border-color: var(--hs-primary);
        }

        .hs-toggle-meta {
            min-width: 0;
        }

        .hs-toggle-meta strong {
            display: block;
            font-size: 13px;
            font-weight: 600;
        }

        .hs-toggle-meta span {
            display: block;
            font-size: 12px;
            color: var(--hs-muted);
            margin-top: 2px;
        }

        .hs-switch {
            position: relative;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
        }

        .hs-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }

        .hs-slider {
            position: absolute;
            inset: 0;
            border-radius: 999px;
            background: var(--hs-border);
            cursor: pointer;
            transition: background .2s;
        }

        .hs-slider::before {
            content: '';
            position: absolute;
            width: 18px;
            height: 18px;
            left: 3px;
            top: 3px;
            border-radius: 50%;
            background: var(--hs-surface);
            box-shadow: var(--hs-shadow);
            transition: transform .2s;
        }

        .hs-switch input:checked+.hs-slider {
            background: var(--hs-primary);
        }

        .hs-switch input:checked+.hs-slider::before {
            transform: translateX(20px);
        }

        .hs-switch input:focus-visible+.hs-slider {
            outline: 2px solid var(--hs-primary);
            outline-offset: 2px;
        }

        /* ── Sound theme picker ──────────────────────────────────── */
        .hs-sound-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
            gap: 8px;
            margin-top: 12px;
        }

        .hs-sound-opt {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            padding: 12px 8px;
            border: 1.5px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            color: var(--hs-muted);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .15s, background .15s, color .15s;
            text-align: center;
        }

        .hs-sound-opt svg {
            width: 18px;
            height: 18px;
        }

        .hs-sound-opt:hover {
            border-color: var(--hs-primary);
            color: var(--hs-text);
        }

        .hs-sound-opt.active {
            border-color: var(--hs-primary);
            background: var(--hs-primary-s);
            color: var(--hs-primary);
        }

        .hs-sound-preview {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
            padding: 10px 13px;
            border: 1px solid var(--hs-border);
            border-radius: var(--hs-radius);
            background: var(--hs-surface);
            font-size: 12px;
            color: var(--hs-muted);
        }

        .hs-sound-preview-name {
            font-weight: 600;
            color: var(--hs-text);
        }

        /* ── Toast notification ──────────────────────────────────── */
        .hs-toast-wrap {
            position: fixed;
            right: 20px;
            bottom: 20px;
            z-index: 10000;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
        }

        .hs-toast {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            max-width: 340px;
            padding: 13px 15px;
            border-radius: var(--hs-radius);
            background: var(--hs-text);
            color: var(--hs-on-status);
            box-shadow: var(--hs-shadow-hover);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.45;
            opacity: 0;
            transform: translateY(10px) scale(.98);
            transition: opacity .22s ease, transform .22s ease;
            pointer-events: auto;
        }

        .hs-toast.show {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .hs-toast svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .hs-toast[data-type="success"] {
            background: var(--hs-success);
        }

        .hs-toast[data-type="error"] {
            background: var(--hs-danger);
        }

        .hs-toast[data-type="warning"] {
            background: var(--hs-warning);
        }

        .hs-toast[data-type="info"] {
            background: var(--hs-info);
        }

        /* ── Spinner ─────────────────────────────────────────────── */
        @keyframes hs-spin {
            to {
                transform: rotate(360deg);
            }
        }

        .hs-spin {
            animation: hs-spin .7s linear infinite;
        }

        /* ── Responsive ──────────────────────────────────────────── */
        @media (max-width: 1060px) {
            .hs-general-grid {
                grid-template-columns: 1fr;
            }

            .hs-form-layout,
            .hs-company-readonly {
                grid-template-columns: 1fr;
            }

            .hs-upload-panel {
                position: static;
            }

            .hs-strip {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 680px) {
            .hs-form-grid,
            .hs-info-grid {
                grid-template-columns: 1fr;
            }

            .hs-theme-grid {
                grid-template-columns: 1fr 1fr;
            }

            .hs-sound-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .hs-strip {
                grid-template-columns: 1fr;
            }

            .hs-card-head {
                flex-direction: column;
            }
        }

        /* Branches live in Company Settings; no second page or duplicated hero. */
        .hs-branch-card { margin-top: 18px; }
        .hs-branch-list { display: grid; gap: 8px; }
        .hs-branch-row { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 13px 14px; border: 1px solid var(--hs-border); border-radius: 8px; background: var(--hs-surface); }
        .hs-branch-icon { flex: 0 0 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 6px; background: var(--hs-surface2); color: var(--hs-muted); }
        .hs-branch-main { min-width: 0; flex: 1; }
        .hs-branch-name { display: block; font-size: 14px; font-weight: 600; color: var(--hs-text); overflow-wrap: anywhere; }
        .hs-branch-meta { display: block; font-size: 12px; color: var(--hs-muted); overflow-wrap: anywhere; }
        .hs-branch-status { flex-shrink: 0; font-size: 11px; font-weight: 600; color: var(--hs-success); }
        .hs-branch-status.is-inactive { color: var(--hs-warning); }
        .hs-branch-message { font-size: 12px; color: var(--hs-muted); padding-top: 9px; }
        .hs-branch-message.is-error { color: var(--hs-danger); }
        .hs-branch-message.is-ok { color: var(--hs-success); }
        .hs-branch-edit { flex-shrink: 0; }
        .hs-branch-modal,
        .hs-branch-modal *,
        .hs-branch-modal *::before,
        .hs-branch-modal *::after { box-sizing: border-box; }
        .hs-branch-modal {
            --hs-bg: var(--ems-main-bg, var(--surface-soft));
            --hs-surface: var(--ems-surface, var(--surface));
            --hs-surface2: var(--ems-surface-soft, var(--surface-soft));
            --hs-border: var(--ems-border-card, var(--ems-border, var(--border)));
            --hs-text: var(--ems-text, var(--text));
            --hs-muted: var(--ems-muted, var(--muted));
            --hs-primary: var(--ems-primary, var(--primary));
            --hs-primary-h: var(--ems-primary-dark, var(--primary-dark));
            --hs-primary-s: var(--ems-primary-soft, var(--primary-soft));
            --hs-danger: var(--ems-red, var(--red));
            --hs-on-primary: var(--ems-on-primary, #fff);
            --hs-radius-sm: 6px;
            position: fixed;
            inset: 0;
            z-index: 10050;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: color-mix(in srgb, var(--ems-text, #101828) 46%, transparent);
            font-family: "Outfit", var(--ems-font, system-ui, sans-serif);
        }
        .hs-branch-modal.is-open { display: flex; }
        .hs-branch-dialog {
            display: flex;
            flex-direction: column;
            width: min(760px, 100%);
            max-height: min(720px, calc(100vh - 48px));
            overflow: hidden;
            background: var(--hs-surface);
            color: var(--hs-text);
            border: 1px solid var(--hs-border);
            border-radius: 8px;
            box-shadow: var(--ems-shadow-card, 0 16px 40px rgba(16, 24, 40, .16));
        }
        .hs-branch-dialog-head,
        .hs-branch-dialog-foot {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex: 0 0 auto;
            padding: 16px 18px 12px;
        }
        .hs-branch-dialog-foot { align-items: center; justify-content: flex-end; padding: 12px 18px; border-top: 1px solid var(--hs-border); background: var(--hs-surface); }
        .hs-branch-dialog-head h3 { margin: 0; font-size: 18px; font-weight: 650; letter-spacing: -.02em; line-height: 1.25; }
        .hs-branch-dialog-head p { margin: 3px 0 0; color: var(--hs-muted); font-size: 13px; line-height: 1.4; }
        .hs-branch-tabs { display: flex; gap: 2px; flex: 0 0 auto; padding: 0 10px; overflow-x: auto; border-bottom: 1px solid var(--hs-border); scrollbar-width: none; }
        .hs-branch-tabs::-webkit-scrollbar { display: none; }
        .hs-branch-tab { appearance: none; flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; margin: 0; padding: 10px 12px 11px; border: 0; border-bottom: 2px solid transparent; background: transparent; color: var(--hs-muted); font: inherit; font-size: 13px; font-weight: 550; line-height: 1; cursor: pointer; }
        .hs-branch-tab svg { width: 15px; height: 15px; }
        .hs-branch-tab.is-active { color: var(--hs-primary); border-bottom-color: var(--hs-primary); }
        .hs-branch-tab:hover { color: var(--hs-text); }
        .hs-branch-tab.is-active:hover { color: var(--hs-primary); }
        .hs-branch-close {
            flex: 0 0 auto;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--hs-border);
            border-radius: 6px;
            background: var(--hs-surface);
            color: var(--hs-muted);
            cursor: pointer;
        }
        .hs-branch-close:hover { border-color: var(--hs-primary); color: var(--hs-text); background: var(--hs-primary-s); }
        .hs-branch-close svg { width: 16px; height: 16px; }
        .hs-branch-dialog-body { flex: 1 1 auto; min-height: 0; overflow: auto; padding: 16px 18px 8px; }
        .hs-branch-grid { display: grid; gap: 12px; }
        .hs-branch-pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; align-items: start; scroll-margin-top: 8px; }
        .hs-branch-adorn { position: relative; display: block; }
        .hs-branch-adorn > svg { position: absolute; left: 11px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--hs-muted); pointer-events: none; }
        .hs-branch-adorn .hs-control,
        .hs-branch-adorn .hs-select { padding-left: 34px; }
        .hs-branch-combo { display: flex; align-items: stretch; min-height: 40px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface); overflow: hidden; }
        .hs-branch-combo:focus-within { border-color: var(--hs-primary); box-shadow: 0 0 0 3px var(--hs-primary-s); }
        .hs-branch-prefix { display: inline-flex; align-items: center; gap: 5px; flex: 0 0 auto; padding: 0 10px; border-right: 1px solid var(--hs-border); color: var(--hs-text); font-size: 13px; font-weight: 550; }
        .hs-branch-prefix[hidden] { display: none; }
        .hs-branch-prefix svg { width: 14px; height: 14px; color: var(--hs-muted); }
        .hs-branch-combo .hs-control { border: 0; border-radius: 0; box-shadow: none; background: transparent; height: 38px; min-height: 38px; }
        .hs-branch-combo .hs-control:focus { box-shadow: none; }
        .hs-branch-settings { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; margin-top: 4px; padding-top: 12px; border-top: 1px solid var(--hs-border); }
        .hs-branch-settings[hidden] { display: none; }
        .hs-branch-setting { padding: 10px 12px; border: 1px solid var(--hs-border); border-radius: 6px; background: var(--hs-surface2); }
        .hs-branch-setting span { display: block; color: var(--hs-muted); font-size: 11px; font-weight: 600; }
        .hs-branch-setting strong { display: block; margin-top: 3px; font-size: 13px; font-weight: 600; }
        .hs-branch-settings p { grid-column: 1 / -1; margin: 0; color: var(--hs-muted); font-size: 12px; line-height: 1.45; }
        .hs-branch-dialog .hs-branch-label {
            display: block;
            margin: 0 0 6px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
            color: var(--hs-text);
            line-height: 1.3;
        }
        .hs-branch-dialog .hs-req { color: var(--hs-danger); }
        .hs-branch-dialog .hs-control { width: 100%; min-height: 40px; height: 40px; border-radius: 6px; }
        .hs-branch-dialog .hs-branch-combo .hs-control { width: auto; flex: 1 1 auto; min-width: 0; height: 38px; min-height: 38px; border: 0; border-radius: 0; box-shadow: none; background: transparent; }
        .hs-branch-dialog .hs-branch-adorn .hs-select { padding-right: 28px; }
        .hs-branch-dialog .hs-branch-combo .hs-control { width: auto; flex: 1 1 auto; min-width: 0; height: 38px; min-height: 38px; border: 0; border-radius: 0; box-shadow: none; background: transparent; }
        .hs-branch-dialog .hs-branch-adorn .hs-select { padding-right: 28px; }
        .hs-branch-dialog .hs-field-error { display: block; margin-top: 4px; min-height: 0; font-size: 12px; line-height: 1.3; color: var(--hs-danger); }
        .hs-branch-dialog .hs-field-error:empty { display: none; }
        .hs-branch-form-error { margin: 0 0 12px; padding: 8px 10px; border: 1px solid var(--hs-danger); border-radius: 6px; background: color-mix(in srgb, var(--hs-danger) 10%, var(--hs-surface)); font-size: 13px; color: var(--hs-danger); }
        .hs-branch-form-error:empty { display: none; }
        .hs-branch-dialog .hs-btn { transform: none; }
        .hs-branch-dialog .hs-btn:hover:not(:disabled) { transform: none; }
        .hs-branch-dialog-foot .hs-btn:not(.hs-btn-primary) { border-color: transparent; background: transparent; color: var(--hs-muted); }
        .hs-branch-dialog-foot .hs-btn:not(.hs-btn-primary):hover { border-color: transparent; background: var(--hs-surface2); color: var(--hs-text); }
        .hs-branch-dialog-foot .hs-btn-primary { min-width: 124px; justify-content: center; }
        body.hs-branch-lock { overflow: hidden; }
        @media(max-width:600px){
            .hs-branch-row { align-items:flex-start; flex-wrap:wrap; }
            .hs-branch-status, .hs-branch-edit { margin-left:48px; }
            .hs-branch-modal { padding: 12px; }
            .hs-branch-dialog { max-height: calc(100vh - 24px); }
            .hs-branch-pair,
            .hs-branch-settings { grid-template-columns: 1fr; }
            .hs-branch-dialog-foot .hs-btn { flex: 1 1 auto; }
        }
    </style>

    <!-- ═══════════════════════════════════════════════════════════
     TOAST CONTAINER
════════════════════════════════════════════════════════════ -->
    <div class="hs-toast-wrap" id="hsToastWrap" aria-live="polite" aria-atomic="true"></div>

        <!-- ═══════════════════════════════════════════════════════════
         HEADER
    ════════════════════════════════════════════════════════════ -->
        <div class="hs-header">
            <div class="hs-header-left">
                <h1>Settings</h1>
                <p><?= $canUpdateCompany ? 'Manage company profile, preferences, and system configuration.' : 'Manage your profile and system preferences.' ?></p>
            </div>
            <span class="hs-badge">
                <i data-lucide="shield-check"></i>
                <?= hrms_settings_e($adminRoleLabel) ?>
            </span>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
         OVERVIEW STRIP
    ════════════════════════════════════════════════════════════ -->
        <div class="hs-strip">
            <?php if ($canUpdateCompany): ?>
            <div class="hs-strip-card">
                <div class="hs-strip-icon"><i data-lucide="building-2"></i></div>
                <div>
                    <div class="hs-strip-label">Company</div>
                    <div class="hs-strip-value"><?= hrms_settings_e($companyName ?: '—') ?></div>
                </div>
            </div>
            <?php endif; ?>
            <div class="hs-strip-card">
                <div class="hs-strip-icon"><i data-lucide="user-circle"></i></div>
                <div>
                    <div class="hs-strip-label">Administrator</div>
                    <div class="hs-strip-value"><?= hrms_settings_e($adminDisplay ?: '—') ?></div>
                </div>
            </div>
            <div class="hs-strip-card">
                <div class="hs-strip-icon"><i data-lucide="globe-2"></i></div>
                <div>
                    <div class="hs-strip-label">Timezone</div>
                    <div class="hs-strip-value"><?= hrms_settings_e($timezone) ?></div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
         TABS
    ════════════════════════════════════════════════════════════ -->
        <div class="hs-tabs" role="tablist">
            <button class="hs-tab <?= $defaultSettingsTab === 'general' ? 'active' : '' ?>" role="tab" data-hs-tab="general" aria-selected="<?= $defaultSettingsTab === 'general' ? 'true' : 'false' ?>">
                <i data-lucide="sliders-horizontal"></i> Preferences
            </button>
            <?php if ($canUpdateCompany): ?>
            <button class="hs-tab" role="tab" data-hs-tab="documents" aria-selected="false">
                <i data-lucide="file-text"></i> Documents &amp; Policies
            </button>
            <?php endif; ?>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
         TAB: GENERAL PREFERENCES
    ════════════════════════════════════════════════════════════ -->
        <div class="hs-tab-panel <?= $defaultSettingsTab === 'general' ? 'active' : '' ?>" id="hs-panel-general" role="tabpanel">
            <div class="hs-card">
                <div class="hs-card-head">
                    <div>
                        <h2><i data-lucide="sliders-horizontal"></i> System Preferences</h2>
                        <p>Theme, localization, notification, and sound alert settings.</p>
                    </div>
                    <div class="hs-actions">
                        <button class="hs-btn hs-btn-ghost" data-hs-action="reset-general" <?= $canUpdatePreferences ? '' : 'disabled title="Your user cannot update preferences"' ?>>
                            <i data-lucide="rotate-ccw"></i> Reset
                        </button>
                        <button class="hs-btn hs-btn-primary" data-hs-action="save-general" <?= $canUpdatePreferences ? '' : 'disabled title="Your user cannot update preferences"' ?>>
                            <i data-lucide="save"></i> Save Settings
                        </button>
                    </div>
                </div>
                <div class="hs-card-body">
                    <section class="hs-dark-gallery" aria-labelledby="hsDarkThemesHeading">
                        <div class="hs-dark-gallery-top">
                            <div class="hs-dark-gallery-title">
                                <h3 id="hsDarkThemesHeading"><i data-lucide="palette"></i> Appearance &amp; Themes</h3>
                                <p>Charcoal is the default theme. The other choices keep the same layout and change only the accent, using the Inventory colors. Pick one to preview it, then click Save Settings to apply it. Your choice follows the Light and Dark switch.</p>
                            </div>
                            <div class="hs-dark-mode-row" role="group" aria-label="Theme mode">
                                <button class="hs-theme-opt <?= $theme === 'light' ? 'active' : '' ?>"
                                    data-theme-value="light" type="button" aria-pressed="<?= $theme === 'light' ? 'true' : 'false' ?>"><i data-lucide="sun"></i> Light</button>
                                <button class="hs-theme-opt <?= $theme === 'dark' ? 'active' : '' ?>"
                                    data-theme-value="dark" type="button" aria-pressed="<?= $theme === 'dark' ? 'true' : 'false' ?>"><i data-lucide="moon"></i> Dark</button>
                            </div>
                        </div>
                        <div class="hs-palette-grid" role="group" aria-label="Neutral Graphite and Inventory accent themes">
                            <?php foreach ($themePalettes as $paletteKey => $paletteInfo): ?>
                            <button type="button" class="hs-palette-card" data-theme-palette="<?= hrms_settings_e($paletteKey) ?>"
                                aria-pressed="false" aria-label="Preview <?= hrms_settings_e($paletteInfo['label']) ?> theme in the current mode">
                                <span class="hs-palette-preview-pair" aria-hidden="true">
                                    <?php foreach (['light' => 'Light', 'dark' => 'Dark'] as $previewMode => $previewLabel): ?>
                                    <span class="hs-palette-variant">
                                        <span class="hs-palette-variant-label"><?= $previewLabel ?></span>
                                        <span class="hs-palette-preview" data-preview-mode="<?= $previewMode ?>" data-palette="<?= hrms_settings_e($paletteKey) ?>">
                                            <span class="hs-palette-rail"><span class="hs-palette-line"></span><span class="hs-palette-line accent"></span><span class="hs-palette-line"></span><span class="hs-palette-line"></span></span>
                                            <span class="hs-palette-stage"><span class="hs-palette-toolbar"></span><span class="hs-palette-panels"><span class="hs-palette-kpi"><i></i></span><span class="hs-palette-kpi"><i></i></span><span class="hs-palette-kpi"><i></i></span></span><span class="hs-palette-table"></span></span>
                                        </span>
                                    </span>
                                    <?php endforeach; ?>
                                </span>
                                <span class="hs-palette-meta"><strong><?= hrms_settings_e($paletteInfo['label']) ?></strong><i data-lucide="check-circle-2" aria-hidden="true"></i></span>
                                <small><?= hrms_settings_e($paletteInfo['hint']) ?></small>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <div class="hs-dark-gallery-footer">
                            <div class="hs-dark-selection">
                                <strong>Selected: <span data-hs-palette-name>Charcoal</span></strong>
                                <span data-hs-palette-hint>Pick a theme to preview it, then click Save Settings to apply it to both Light and Dark.</span>
                            </div>
                            <div class="hs-dark-actions">
                                <button type="button" class="hs-btn hs-btn-ghost" data-hs-action="reset-dark-palette"><i data-lucide="rotate-ccw"></i> Default Palette</button>
                            </div>
                        </div>
                    </section>
                    <div class="hs-general-grid">
                        <!-- Left col: theme + locale -->
                        <div>
                            <!-- Locale preferences (appearance is the full-width gallery above) -->
                            <div class="hs-panel hs-panel-gap">
                                <h3>Localization</h3>
                                <div class="hs-select-list">
                                    <div class="hs-field">
                                        <label class="hs-label" for="pref_lang">
                                            <i data-lucide="languages"></i> Language
                                        </label>
                                        <select id="pref_lang" class="hs-select" data-setting-select="language">
                                            <option value="en-US" <?= hrms_settings_sel($langCode, 'en-US') ?>>English (US)</option>
                                            <option value="en-IN" <?= hrms_settings_sel($langCode, 'en-IN') ?>>English (IN)</option>
                                            <option value="en-GB" <?= hrms_settings_sel($langCode, 'en-GB') ?>>English (UK)</option>
                                            <option value="hi-IN" <?= hrms_settings_sel($langCode, 'hi-IN') ?>>Hindi / हिंदी</option>
                                            <option value="es-ES" <?= hrms_settings_sel($langCode, 'es-ES') ?>>Español</option>
                                            <option value="fr-FR" <?= hrms_settings_sel($langCode, 'fr-FR') ?>>Français</option>
                                            <option value="de-DE" <?= hrms_settings_sel($langCode, 'de-DE') ?>>Deutsch</option>
                                        </select>
                                    </div>
                                    <div class="hs-field">
                                        <label class="hs-label" for="pref_tz">
                                            <i data-lucide="clock"></i> Timezone
                                        </label>
                                        <select id="pref_tz" class="hs-select" data-setting-select="timezone">
                                            <?php
                                            $tzGroups = [
                                                'Asia'   => ['Asia/Kolkata', 'Asia/Dhaka', 'Asia/Karachi', 'Asia/Dubai', 'Asia/Singapore', 'Asia/Tokyo', 'Asia/Shanghai'],
                                                'Europe' => ['Europe/London', 'Europe/Paris', 'Europe/Berlin', 'Europe/Moscow'],
                                                'America' => ['America/New_York', 'America/Chicago', 'America/Denver', 'America/Los_Angeles', 'America/Toronto'],
                                                'Pacific' => ['Pacific/Auckland', 'Pacific/Sydney'],
                                                'UTC'    => ['UTC'],
                                            ];
                                            foreach ($tzGroups as $group => $zones):
                                            ?>
                                                <optgroup label="<?= hrms_settings_e($group) ?>">
                                                    <?php foreach ($zones as $tz): ?>
                                                        <option value="<?= hrms_settings_e($tz) ?>" <?= hrms_settings_sel($timezone, $tz) ?>>
                                                            <?= hrms_settings_e($tz) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </optgroup>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="hs-field">
                                        <label class="hs-label" for="pref_date">
                                            <i data-lucide="calendar"></i> Date Format
                                        </label>
                                        <select id="pref_date" class="hs-select" data-setting-select="date_format">
                                            <option value="MMM DD, YYYY" <?= hrms_settings_sel($dateFormat, 'MMM DD, YYYY') ?>>May 25, 2026</option>
                                            <option value="DD MMM YYYY" <?= hrms_settings_sel($dateFormat, 'DD MMM YYYY')  ?>>25 May 2026</option>
                                            <option value="YYYY-MM-DD" <?= hrms_settings_sel($dateFormat, 'YYYY-MM-DD')   ?>>2026-05-25</option>
                                            <option value="DD/MM/YYYY" <?= hrms_settings_sel($dateFormat, 'DD/MM/YYYY')   ?>>25/05/2026</option>
                                            <option value="MM/DD/YYYY" <?= hrms_settings_sel($dateFormat, 'MM/DD/YYYY')   ?>>05/25/2026</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Sound alerts -->
                            <div class="hs-panel">
                                <h3>Sound Alerts</h3>
                                <div class="hs-toggle-list">
                                    <div class="hs-toggle-row">
                                        <div class="hs-toggle-meta">
                                            <strong>Enable Sound Alerts</strong>
                                            <span>Play audio feedback for actions, saves, and errors.</span>
                                        </div>
                                        <label class="hs-switch" aria-label="Toggle sound alerts">
                                            <input type="checkbox" data-setting-toggle="sound_alerts"
                                                <?= hrms_settings_checked($soundAlerts) ?>>
                                            <span class="hs-slider"></span>
                                        </label>
                                    </div>
                                </div>

                                <div id="hsSoundThemeSection" style="<?= $soundAlerts ? '' : 'opacity:.45;pointer-events:none' ?>">
                                    <p class="hs-sound-label">Sound Theme</p>
                                    <div class="hs-sound-grid">
                                        <?php
                                        $soundThemes = [
                                            'default' => ['label' => 'Default',  'icon' => 'volume-2'],
                                            'soft'    => ['label' => 'Soft',     'icon' => 'volume-1'],
                                            'chime'   => ['label' => 'Chime',    'icon' => 'music-2'],
                                            'none'    => ['label' => 'Silent',   'icon' => 'volume-x'],
                                        ];
                                        foreach ($soundThemes as $key => $meta):
                                        ?>
                                            <button type="button"
                                                class="hs-sound-opt <?= $soundTheme === $key ? 'active' : '' ?>"
                                                data-sound-theme="<?= hrms_settings_e($key) ?>"
                                                aria-pressed="<?= $soundTheme === $key ? 'true' : 'false' ?>"
                                                title="Preview <?= hrms_settings_e($meta['label']) ?>">
                                                <i data-lucide="<?= hrms_settings_e($meta['icon']) ?>"></i>
                                                <?= hrms_settings_e($meta['label']) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="hs-sound-preview" id="hsSoundPreview">
                                        <i data-lucide="headphones" class="hs-sound-inline-icon"></i>
                                        Current theme:
                                        <span class="hs-sound-preview-name" id="hsSoundPreviewName">
                                            <?= hrms_settings_e($soundThemes[$soundTheme]['label'] ?? 'Default') ?>
                                        </span>
                                        <button type="button" class="hs-btn hs-btn-ghost hs-sound-test-btn" id="hsSoundTestBtn">
                                            <i data-lucide="play"></i> Test
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right col: notifications -->
                        <div class="hs-panel">
                            <h3>Notifications</h3>
                            <div class="hs-toggle-list">
                                <div class="hs-toggle-row">
                                    <div class="hs-toggle-meta">
                                        <strong>All Notifications</strong>
                                        <span>Master toggle for all notification types.</span>
                                    </div>
                                    <label class="hs-switch" aria-label="Toggle notifications">
                                        <input type="checkbox" data-setting-toggle="notifications"
                                            <?= hrms_settings_checked($notif) ?>>
                                        <span class="hs-slider"></span>
                                    </label>
                                </div>
                                <div class="hs-toggle-row">
                                    <div class="hs-toggle-meta">
                                        <strong>Email Notifications</strong>
                                        <span>Payroll summaries, correction alerts, and reports via email.</span>
                                    </div>
                                    <label class="hs-switch" aria-label="Toggle email notifications">
                                        <input type="checkbox" data-setting-toggle="email_notifications"
                                            <?= hrms_settings_checked($emailNotif) ?>>
                                        <span class="hs-slider"></span>
                                    </label>
                                </div>
                                <div class="hs-toggle-row">
                                    <div class="hs-toggle-meta">
                                        <strong>System Notifications</strong>
                                        <span>Real-time in-app alerts for attendance and approvals.</span>
                                    </div>
                                    <label class="hs-switch" aria-label="Toggle system notifications">
                                        <input type="checkbox" data-setting-toggle="system_notifications"
                                            <?= hrms_settings_checked($systemNotif) ?>>
                                        <span class="hs-slider"></span>
                                    </label>
                                </div>
                                <div class="hs-toggle-row">
                                    <div class="hs-toggle-meta">
                                        <strong>Weekly Reports</strong>
                                        <span>Automated weekly attendance and payroll digest.</span>
                                    </div>
                                    <label class="hs-switch" aria-label="Toggle weekly reports">
                                        <input type="checkbox" data-setting-toggle="weekly_reports"
                                            <?= hrms_settings_checked($weeklyReports) ?>>
                                        <span class="hs-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($canUpdateCompany): ?>
        <div class="hs-tab-panel" id="hs-panel-documents" role="tabpanel">
            <?php echo view('Hrms/pages/settings/documents_policies'); ?>
        </div>
        <?php endif; ?>

    <!-- Hidden files helper -->
    <style>
        .hs-hidden-file {
            display: none !important;
        }
    </style>

    <!-- ═══════════════════════════════════════════════════════════
     JAVASCRIPT
════════════════════════════════════════════════════════════ -->
    <script>
        (function() {
            "use strict";

            /* ── DOM refs ─────────────────────────────────────────── */
            var root = document.currentScript ? document.currentScript.closest("[data-hs-page]") : null;
            if (!root) {
                root = document.querySelector("[data-hs-page]");
            }
            var toastWrap = root ? root.querySelector("#hsToastWrap") : null;
            var settingsBase = (root && root.dataset.settingsBase) || "";
            var csrfName = (root && root.dataset.csrfName) || "";
            var csrfHash = (root && root.dataset.csrfHash) || "";
            var canUpdateCompany = !!(root && root.dataset.canUpdateCompany === "1");
            var canUpdateProfile = !!(root && root.dataset.canUpdateProfile === "1");
            var canUpdatePreferences = !!(root && root.dataset.canUpdatePreferences === "1");
            var canUpdate = canUpdateCompany || canUpdateProfile || canUpdatePreferences; // Backward-compatible general flag.

            if (!root) return;

            if (!toastWrap) {
                toastWrap = document.createElement("div");
                toastWrap.id = "hsToastWrap";
                toastWrap.className = "hs-toast-wrap";
                toastWrap.setAttribute("aria-live", "polite");
                toastWrap.setAttribute("aria-atomic", "true");
                root.appendChild(toastWrap);
            }

            if (root.dataset.hsBound === "1") return;
            root.dataset.hsBound = "1";

            var qs = function(sel, ctx) {
                return (ctx || root).querySelector(sel);
            };
            var qsa = function(sel, ctx) {
                return Array.from((ctx || root).querySelectorAll(sel));
            };

            /* ── Editing state ──────────────────────────────────────  */
            var snapshots = {
                company: null,
                admin: null
            };
            var editing = {
                company: false,
                admin: false
            };

            function isEditing(scope) {
                return !!editing[scope];
            }

            function setEditing(scope, on) {
                editing[scope] = !!on;

                // Toggle field disabled state
                qsa("[data-" + scope + "-field]").forEach(function(el) {
                    el.disabled = !on;
                });

                // Toggle buttons
                var saveBtn = qs("[data-hs-action='save-" + scope + "']");
                var cancelBtn = qs("[data-hs-action='cancel-" + scope + "']");
                var editBtn = qs("[data-hs-action='edit-" + scope + "']");

                if (saveBtn) saveBtn.style.display = on ? "" : "none";
                if (cancelBtn) cancelBtn.style.display = on ? "" : "none";
                if (editBtn) editBtn.style.display = on ? "none" : "";
            }

            function snapshotScope(scope) {
                var data = {};
                qsa("[data-" + scope + "-field]").forEach(function(el) {
                    data[el.name] = el.value;
                });
                snapshots[scope] = data;
            }

            function restoreScope(scope) {
                var snap = snapshots[scope];
                if (!snap) return;
                qsa("[data-" + scope + "-field]").forEach(function(el) {
                    if (el.name in snap) el.value = snap[el.name];
                });
                // Reset preview avatar
                if (scope === "company") resetAvatarPreview("[data-company-logo-preview]", "<?= addslashes($companyLogoUrl) ?>", "<?= addslashes($companyLogoText) ?>");
                if (scope === "admin") resetAvatarPreview("[data-admin-photo-preview]", "<?= addslashes($adminPhotoUrl) ?>", "<?= addslashes($adminPhotoText) ?>");
            }

            function resetAvatarPreview(selector, url, letter) {
                var el = qs(selector);
                if (!el) return;
                if (url) {
                    el.innerHTML = '<img src="' + url + '" alt="Avatar">';
                } else {
                    el.textContent = letter;
                }
            }

            /* ── Tabs ───────────────────────────────────────────────── */
            qsa("[data-hs-tab]").forEach(function(tab) {
                tab.addEventListener("click", function() {
                    qsa("[data-hs-tab]").forEach(function(t) {
                        t.classList.toggle("active", t === tab);
                        t.setAttribute("aria-selected", t === tab ? "true" : "false");
                    });
                    var panelId = "hs-panel-" + tab.dataset.hsTab;
                    qsa(".hs-tab-panel").forEach(function(p) {
                        p.classList.toggle("active", p.id === panelId);
                    });
                });
            });

            /* ── Toast ──────────────────────────────────────────────── */
            function toast(message, type, duration) {
                type = type || "info";
                duration = duration || 3600;

                var icons = {
                    success: "check-circle",
                    error: "alert-circle",
                    warning: "alert-triangle",
                    info: "info"
                };

                if (!toastWrap) {
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                        window.HRMS_ADMIN.showToast(message, type);
                        return;
                    }
                    alert(message);
                    return;
                }

                var t = document.createElement("div");
                t.className = "hs-toast";
                t.dataset.type = type;
                t.innerHTML = '<i data-lucide="' + (icons[type] || "info") + '"></i><span>' + escHtml(message) + '</span>';
                toastWrap.appendChild(t);

                if (window.lucide && window.lucide.createIcons) lucide.createIcons({
                    nodes: [t]
                });

                requestAnimationFrame(function() {
                    requestAnimationFrame(function() {
                        t.classList.add("show");
                    });
                });

                // Play sound if enabled
                playSound(type);

                setTimeout(function() {
                    t.classList.remove("show");
                    setTimeout(function() {
                        t.remove();
                    }, 280);
                }, duration);
            }

            /* ── Web Audio sound engine ─────────────────────────────────────
               AudioContext MUST NOT be created at page load — Chrome blocks it
               until a user gesture. We lazy-init inside getAudioCtx() which is
               only ever called from inside user-event handlers (click, change).
            ─────────────────────────────────────────────────────────────── */
            var audioCtx = null;
            var audioPrimed = false;

            // Mark "user has interacted" on the first click or keydown in the page.
            document.addEventListener("click", function() {
                audioPrimed = true;
            }, {
                once: true,
                capture: true
            });
            document.addEventListener("keydown", function() {
                audioPrimed = true;
            }, {
                once: true,
                capture: true
            });
            document.addEventListener("pointerdown", function() {
                audioPrimed = true;
            }, {
                once: true,
                capture: true
            });

            function getAudioCtx() {
                if (!audioPrimed) return null; // no user gesture yet — stay silent
                if (!audioCtx) {
                    try {
                        audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                    } catch (e) {
                        return null;
                    }
                }
                // Resume if the browser auto-suspended (e.g. after tab switch).
                if (audioCtx.state === "suspended") {
                    audioCtx.resume().catch(function() {});
                }
                return audioCtx;
            }

            var SOUND_DEFS = {
                // theme key → { type, events: { success, error, warning, info, select } }
                "default": {
                    success: [{
                        f: 880,
                        d: .08,
                        g: .6
                    }, {
                        f: 1100,
                        d: .12,
                        g: .4
                    }],
                    error: [{
                        f: 220,
                        d: .18,
                        g: .7
                    }, {
                        f: 180,
                        d: .22,
                        g: .5
                    }],
                    warning: [{
                        f: 550,
                        d: .1,
                        g: .5
                    }, {
                        f: 440,
                        d: .14,
                        g: .3
                    }],
                    info: [{
                        f: 660,
                        d: .07,
                        g: .4
                    }],
                    select: [{
                        f: 740,
                        d: .05,
                        g: .3
                    }]
                },
                "soft": {
                    success: [{
                        f: 660,
                        d: .14,
                        g: .3
                    }, {
                        f: 880,
                        d: .18,
                        g: .18
                    }],
                    error: [{
                        f: 300,
                        d: .22,
                        g: .3
                    }],
                    warning: [{
                        f: 440,
                        d: .16,
                        g: .28
                    }],
                    info: [{
                        f: 520,
                        d: .1,
                        g: .22
                    }],
                    select: [{
                        f: 600,
                        d: .06,
                        g: .2
                    }]
                },
                "chime": {
                    success: [{
                        f: 1047,
                        d: .06,
                        g: .5
                    }, {
                        f: 1319,
                        d: .09,
                        g: .4
                    }, {
                        f: 1568,
                        d: .14,
                        g: .3
                    }],
                    error: [{
                        f: 262,
                        d: .22,
                        g: .6
                    }, {
                        f: 233,
                        d: .28,
                        g: .4
                    }],
                    warning: [{
                        f: 698,
                        d: .12,
                        g: .4
                    }, {
                        f: 587,
                        d: .18,
                        g: .3
                    }],
                    info: [{
                        f: 880,
                        d: .1,
                        g: .35
                    }, {
                        f: 1047,
                        d: .14,
                        g: .25
                    }],
                    select: [{
                        f: 1047,
                        d: .05,
                        g: .3
                    }]
                },
                "none": null
            };

            function playSound(event) {
                var soundOn = isSoundEnabled();
                if (!soundOn) return;

                var theme = getCurrentSoundTheme();
                var def = SOUND_DEFS[theme];
                if (!def) return; // "none"

                var notes = def[event] || def["info"];
                if (!notes || !notes.length) return;

                var ctx = getAudioCtx();
                if (!ctx) return;

                var now = ctx.currentTime;
                notes.forEach(function(note, i) {
                    var osc = ctx.createOscillator();
                    var gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = note.type || "sine";
                    osc.frequency.setValueAtTime(note.f, now + i * 0.07);
                    gain.gain.setValueAtTime(note.g, now + i * 0.07);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.07 + note.d + 0.04);
                    osc.start(now + i * 0.07);
                    osc.stop(now + i * 0.07 + note.d + 0.05);
                });
            }

            function isSoundEnabled() {
                var toggle = qs("[data-setting-toggle='sound_alerts']");
                return toggle ? toggle.checked : false;
            }

            function getCurrentSoundTheme() {
                var active = qs(".hs-sound-opt.active");
                return active ? (active.dataset.soundTheme || "default") : "default";
            }

            /* ── Sound UI interactions ──────────────────────────────── */
            qsa("[data-sound-theme]").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    qsa("[data-sound-theme]").forEach(function(b) {
                        b.classList.remove("active");
                        b.setAttribute("aria-pressed", "false");
                    });
                    btn.classList.add("active");
                    btn.setAttribute("aria-pressed", "true");

                    var label = btn.textContent.trim();
                    var previewName = qs("#hsSoundPreviewName");
                    if (previewName) previewName.textContent = label;

                });
            });

            var testBtn = qs("#hsSoundTestBtn");
            if (testBtn) {
                testBtn.addEventListener("click", function() {
                    playSound("success");
                });
            }

            // Sound toggle ↔ sound theme section
            var soundToggle = qs("[data-setting-toggle='sound_alerts']");
            var soundSection = qs("#hsSoundThemeSection");
            if (soundToggle && soundSection) {
                soundToggle.addEventListener("change", function() {
                    soundSection.style.opacity = soundToggle.checked ? "" : ".45";
                    soundSection.style.pointerEvents = soundToggle.checked ? "" : "none";
                });
            }

            /* ── Dropzone setup ─────────────────────────────────────── */
            function setupDropzone(scope) {
                var fileInput = scope === "company" ? qs("[data-company-file]") : qs("[data-admin-file]");
                var preview = scope === "company" ? qs("[data-company-logo-preview]") : qs("[data-admin-photo-preview]");
                var fileName = qs("[data-file-name='" + scope + "']");
                var dropzone = qs("[data-upload-dropzone='" + scope + "']");

                if (!fileInput) return;

                // Click trigger via dropzone
                if (dropzone) {
                    dropzone.addEventListener("click", function() {
                        if (!isEditing(scope)) {
                            toast("Click Edit first before uploading.", "warning");
                            return;
                        }
                        fileInput.click();
                    });
                    dropzone.addEventListener("keydown", function(e) {
                        if (e.key === "Enter" || e.key === " ") {
                            e.preventDefault();
                            dropzone.click();
                        }
                    });
                    dropzone.addEventListener("dragover", function(e) {
                        e.preventDefault();
                        if (isEditing(scope)) dropzone.classList.add("drag-over");
                    });
                    dropzone.addEventListener("dragleave", function() {
                        dropzone.classList.remove("drag-over");
                    });
                    dropzone.addEventListener("drop", function(e) {
                        e.preventDefault();
                        dropzone.classList.remove("drag-over");
                        if (!isEditing(scope)) {
                            toast("Click Edit first before uploading.", "warning");
                            return;
                        }
                        var file = e.dataTransfer && e.dataTransfer.files[0];
                        if (!file || !fileInput) return;
                        var dt = new DataTransfer();
                        dt.items.add(file);
                        fileInput.files = dt.files;
                        onFileSelected(file, fileName, preview, scope);
                    });
                }

                fileInput.addEventListener("change", function() {
                    var file = fileInput.files && fileInput.files[0];
                    if (!file) return;
                    onFileSelected(file, fileName, preview, scope);
                });
            }

            function onFileSelected(file, fileNameEl, previewEl, scope) {
                if (!file) return;

                var allowedTypes = ["image/jpeg", "image/png", "image/webp"];

                if (allowedTypes.indexOf(file.type) === -1) {
                    toast("Only JPG, PNG and WEBP images are allowed.", "error");
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    toast("Image must be less than 2MB.", "error");
                    return;
                }

                if (fileNameEl) fileNameEl.textContent = file.name;
                if (!previewEl) return;

                var reader = new FileReader();
                reader.onload = function(e) {
                    previewEl.innerHTML = '<img src="' + escHtml(e.target.result) + '" alt="' + (scope === "company" ? "Company logo" : "Admin photo") + '">';
                };
                reader.readAsDataURL(file);
            }

            setupDropzone("company");
            setupDropzone("admin");

            /* ── AJAX helpers ───────────────────────────────────────── */
            function fetchJson(url, opts) {
                return fetch(url, opts).then(function(res) {
                    return res.text().then(function(text) {
                        var body = {};

                        try {
                            body = text ? JSON.parse(text) : {};
                        } catch (e) {
                            body = {
                                success: false,
                                message: "Server returned a non-JSON response. Check the PHP error log or controller output."
                            };
                        }

                        refreshCsrf(body);

                        if (!res.ok || body.success === false) {
                            var err = new Error(body.message || ("HTTP " + res.status));
                            err.body = body;
                            throw err;
                        }

                        return body;
                    });
                });
            }

            function csrfHeaders() {
                var h = {};
                if (csrfName && csrfHash) h[csrfName] = csrfHash;
                return h;
            }

            function setLoading(btn, on, label) {
                btn.disabled = on;
                btn.dataset.originalHtml = btn.dataset.originalHtml || btn.innerHTML;
                btn.innerHTML = on ?
                    '<svg class="hs-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><circle cx="12" cy="12" r="10" stroke-opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg> ' + (label || "Saving…") :
                    btn.dataset.originalHtml;
            }

            function refreshCsrf(body) {
                if (body && body.csrf_name && body.csrf_hash) {
                    csrfName = body.csrf_name;
                    csrfHash = body.csrf_hash;
                    root.dataset.csrfName = csrfName;
                    root.dataset.csrfHash = csrfHash;
                } else if (body && body.csrf && body.csrf.name && body.csrf.hash) {
                    csrfName = body.csrf.name;
                    csrfHash = body.csrf.hash;
                    root.dataset.csrfName = csrfName;
                    root.dataset.csrfHash = csrfHash;
                }
            }

            function ajaxHeaders(contentType) {
                var headers = {
                    "X-Requested-With": "XMLHttpRequest",
                    "Accept": "application/json"
                };

                if (contentType) {
                    headers["Content-Type"] = contentType;
                }

                if (csrfHash) {
                    headers["X-CSRF-TOKEN"] = csrfHash;
                }

                return headers;
            }

            /**
             * Build a FormData from ALL named inputs/textareas/selects in a form,
             * including disabled ones (which the native FormData constructor skips).
             */
            function formDataIncludingDisabled(form) {
                var fd = new FormData();
                var els = Array.from(form.querySelectorAll("input[name], textarea[name], select[name]"));
                els.forEach(function(el) {
                    if (el.type === "file") return; // files handled separately
                    if (el.type === "checkbox") {
                        fd.append(el.name, el.checked ? "1" : "");
                        return;
                    }
                    if (el.type === "radio") {
                        if (el.checked) fd.append(el.name, el.value);
                        return;
                    }
                    fd.append(el.name, el.value);
                });
                return fd;
            }

            /* ── Company branches: one location in Settings ────────── */
            var branchCard = qs('[data-hs-branches]');
            function branchNode(tag, className, value) {
                var el = document.createElement(tag);
                if (className) el.className = className;
                if (value !== undefined) el.textContent = String(value);
                return el;
            }
            function branchMessage(value, isError) {
                if (!branchCard) return;
                var node = branchCard.querySelector('[data-hs-branch-status]');
                if (!node) return;
                node.textContent = value || '';
                node.classList.toggle('is-error', !!isError);
                node.classList.toggle('is-ok', !!value && !isError);
            }
            var branchRows = [];
            function branchStatusLabel(status) {
                return status === 'active' ? 'Active' : (status === 'inactive' ? 'Inactive' : (status || 'Unknown'));
            }
            function renderBranches(payload) {
                if (!branchCard) return;
                var holder = branchCard.querySelector('[data-hs-branch-list]');
                if (!holder) return;
                holder.textContent = '';
                branchRows = payload && Array.isArray(payload.branches) ? payload.branches : [];
                if (payload && payload.setup_notice) {
                    holder.appendChild(branchNode('p', 'hs-branch-message', payload.setup_notice));
                }
                if (!branchRows.length && !(payload && payload.setup_notice)) {
                    holder.appendChild(branchNode('p', 'hs-branch-message', 'No Factor branches are available for your companies.'));
                }
                branchRows.forEach(function(branch, index) {
                    var row = branchNode('div', 'hs-branch-row');
                    var icon = branchNode('div', 'hs-branch-icon');
                    var glyph = document.createElement('i');
                    glyph.setAttribute('data-lucide', 'building-2');
                    icon.appendChild(glyph);
                    var content = branchNode('div', 'hs-branch-main');
                    content.appendChild(branchNode('strong', 'hs-branch-name', branch.branch_name || 'Branch'));
                    var meta = [branch.branch_id || branch.branch_code || '', branch.is_head_office ? 'Head Office' : '', branch.location || ''].filter(Boolean).join(' · ');
                    content.appendChild(branchNode('span', 'hs-branch-meta', meta));
                    var state = branchNode('span', 'hs-branch-status' + (branch.status === 'active' ? '' : ' is-inactive'), branchStatusLabel(branch.status));
                    row.appendChild(icon);
                    row.appendChild(content);
                    row.appendChild(state);
                    holder.appendChild(row);
                });
                if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons({nodes: holder.querySelectorAll('[data-lucide]')});
            }
            function branchForm() {
                return document.querySelector('[data-hs-branch-form]');
            }
            function clearBranchErrors() {
                var form = branchForm();
                if (!form) return;
                form.querySelectorAll('[data-error-for]').forEach(function(node) { node.textContent = ''; });
                var summary = form.querySelector('[data-hs-branch-form-error]');
                if (summary) summary.textContent = '';
            }
            function setBranchField(name, value) {
                var form = branchForm();
                if (!form) return;
                var field = form.elements[name];
                if (field) field.value = value == null ? '' : String(value);
            }
            function setBranchTab(name) {
                var form = branchForm();
                if (!form) return;
                form.querySelectorAll('[data-hs-branch-tab]').forEach(function(tab) {
                    var on = tab.getAttribute('data-hs-branch-tab') === name;
                    tab.classList.toggle('is-active', on);
                    tab.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                var settings = form.querySelector('[data-hs-branch-settings]');
                if (settings) settings.hidden = name !== 'settings';
                var panel = form.querySelector('[data-hs-branch-panel="' + name + '"]');
                if (panel && typeof panel.scrollIntoView === 'function') panel.scrollIntoView({block: 'nearest'});
            }
            function presentBranchPhone(value) {
                var form = branchForm();
                if (!form || !form.elements.phone) return;
                var prefix = form.querySelector('[data-hs-phone-prefix]');
                var text = value == null ? '' : String(value).trim();
                if (/^\+91\b/.test(text)) {
                    if (prefix) prefix.hidden = false;
                    form.elements.phone.value = text.replace(/^\+91\s*/, '');
                } else if (text.charAt(0) === '+') {
                    if (prefix) prefix.hidden = true;
                    form.elements.phone.value = text;
                } else {
                    if (prefix) prefix.hidden = false;
                    form.elements.phone.value = text;
                }
            }
            function setBranchCountry(value) {
                var form = branchForm();
                if (!form || !form.elements.country) return;
                var select = form.elements.country;
                var text = value == null ? '' : String(value).trim();
                if (!text) {
                    select.value = '';
                    return;
                }
                var match = '';
                Array.prototype.forEach.call(select.options, function(option) {
                    if (option.value.toLowerCase() === text.toLowerCase()) match = option.value;
                });
                if (!match) {
                    var extra = document.createElement('option');
                    extra.value = text;
                    extra.textContent = text;
                    select.appendChild(extra);
                    match = text;
                }
                select.value = match;
            }
            function openBranchModal(branch) {
                return;
                var editing = !!(branch && branch && branch.branch_id);
                form.querySelector('[data-hs-branch-title]').textContent = editing ? 'Edit Branch' : 'Add Branch';
                var subtitle = form.querySelector('[data-hs-branch-subtitle]');
                if (subtitle) subtitle.textContent = editing ? 'Update this office or work location.' : 'Add an office or work location for this company.';
                setBranchField('erp_branch_id', editing ? branch.erp_branch_id : '');
                setBranchField('branch_name', editing ? branch.branch_name : '');
                setBranchField('branch_code', editing ? branch.branch_code : '');
                setBranchField('email', editing ? branch.email : '');
                presentBranchPhone(editing ? branch.phone : '');
                setBranchField('address_line1', editing ? branch.address_line1 : '');
                setBranchField('address_line2', editing ? branch.address_line2 : '');
                setBranchField('city', editing ? branch.city : '');
                setBranchField('state', editing ? branch.state : '');
                setBranchCountry(editing ? branch.country : 'India');
                setBranchField('pincode', editing ? branch.pincode : '');
                var ho = form.querySelector('[data-hs-branch-ho]');
                var stateLabel = form.querySelector('[data-hs-branch-state]');
                if (ho) ho.textContent = editing && Number(branch.is_head_office) === 1 ? 'Yes' : 'No';
                if (stateLabel) stateLabel.textContent = editing && branch.status && branch.status !== 'active' ? 'Inactive' : 'Active';
                setBranchTab('identity');
                modal.hidden = false;
                modal.classList.add('is-open');
                document.body.classList.add('hs-branch-lock');
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons({nodes: modal.querySelectorAll('[data-lucide]')});
                }
                var name = form.elements.branch_name;
                if (name) name.focus();
            }
            function closeBranchModal() {
                var modal = document.querySelector('[data-hs-branch-modal]');
                if (!modal) return;
                modal.classList.remove('is-open');
                modal.hidden = true;
                document.body.classList.remove('hs-branch-lock');
            }
            function showBranchFieldError(name, message) {
                var form = branchForm();
                if (!form) return;
                var node = form.querySelector('[data-error-for="' + name + '"]');
                if (node) node.textContent = message;
            }
            async function loadBranches() {
                if (!branchCard) return;
                try {
                    var result = await fetchJson(branchCard.dataset.listUrl, {
                        method: 'GET', credentials: 'same-origin', headers: ajaxHeaders()
                    });
                    renderBranches(result.data || {});
                } catch (e) {
                    branchMessage(e.message || 'Unable to load branches.', true);
                }
            }
            if (branchCard) {
                var branchModal = branchCard.querySelector('[data-hs-branch-modal]');
                if (branchModal && branchModal.parentNode !== document.body) document.body.appendChild(branchModal);
                branchCard.addEventListener('click', function(event) {
                    var edit = event.target.closest('[data-hs-branch-edit]');
                    if (edit) {
                        openBranchModal(branchRows[Number(edit.getAttribute('data-hs-branch-edit'))] || null);
                        return;
                    }
                    if (event.target.closest('[data-hs-branch-add]')) openBranchModal(null);
                });
                if (branchModal) branchModal.addEventListener('click', function(event) {
                    var tab = event.target.closest('[data-hs-branch-tab]');
                    if (tab) {
                        setBranchTab(tab.getAttribute('data-hs-branch-tab'));
                        return;
                    }
                    if (event.target.closest('[data-hs-branch-cancel]')) closeBranchModal();
                    if (event.target === branchModal) closeBranchModal();
                });
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') closeBranchModal();
                });
                var form = branchForm();
                if (form) form.addEventListener('submit', async function(event) {
                    event.preventDefault();
                    clearBranchErrors();
                    var name = (form.elements.branch_name.value || '').trim();
                    var code = (form.elements.branch_code.value || '').trim();
                    var valid = true;
                    if (!name) { showBranchFieldError('branch_name', 'Branch name is required.'); valid = false; }
                    if (!code) { showBranchFieldError('branch_code', 'Branch code is required.'); valid = false; }
                    if (!valid) { setBranchTab('identity'); return; }
                    var save = form.querySelector('[data-hs-branch-save]');
                    if (save) save.disabled = true;
                    try {
                        var body = new FormData(form);
                        var phone = form.elements.phone;
                        var prefix = form.querySelector('[data-hs-phone-prefix]');
                        if (phone && prefix && !prefix.hidden) {
                            var rawPhone = (phone.value || '').trim();
                            body.set('phone', rawPhone && rawPhone.charAt(0) !== '+' ? ('+91 ' + rawPhone).slice(0, 50) : rawPhone);
                        }
                        if (csrfName && csrfHash) body.set(csrfName, csrfHash);
                        var result = await fetchJson(branchCard.dataset.saveUrl, {
                            method: 'POST', credentials: 'same-origin', headers: ajaxHeaders(), body: body
                        });
                        renderBranches(result.data || {});
                        closeBranchModal();
                        branchMessage(result.message || 'Branch saved.', false);
                    } catch (e) {
                        var payload = e.body && e.body.data ? e.body.data : {};
                        if (payload.partial && payload.erp_branch_id) {
                            setBranchField('erp_branch_id', payload.erp_branch_id);
                        }
                        var message = e.message || 'The branch could not be saved.';
                        var summary = form.querySelector('[data-hs-branch-form-error]');
                        if (summary) summary.textContent = message;
                        if (/branch code/i.test(message)) showBranchFieldError('branch_code', message);
                        else if (/branch name/i.test(message)) showBranchFieldError('branch_name', message);
                        else if (/email/i.test(message)) showBranchFieldError('email', message);
                        else if (/phone/i.test(message)) showBranchFieldError('phone', message);
                        branchMessage('', false);
                    } finally {
                        if (save) save.disabled = false;
                    }
                });
                loadBranches();
            }

            /* ── Save: company ──────────────────────────────────────── */
            async function saveCompany(btn) {
                if (!canUpdateCompany) {
                    toast("Company profile editing is available only for brand administrators.", "warning");
                    return;
                }
                setLoading(btn, true, "Saving…");
                try {
                    var form = qs("[data-hs-form='company']");
                    var formData = formDataIncludingDisabled(form);
                    var fileInput = qs("[data-company-file]");
                    if (fileInput && fileInput.files && fileInput.files[0]) {
                        formData.set("logo", fileInput.files[0]);
                    }
                    // Append CSRF token
                    if (csrfName && csrfHash) formData.set(csrfName, csrfHash);

                    var endpoint = form.getAttribute("action") || (settingsBase + "/company/save");
                    var result = await fetchJson(endpoint, {
                        method: "POST",
                        credentials: "same-origin",
                        headers: ajaxHeaders(),
                        body: formData
                    });

                    refreshCsrf(result);
                    applyPayload(result.data);
                    setEditing("company", false);
                    toast(result.message || "Company details saved.", "success");
                } catch (e) {
                    toast(e.message || "Failed to save company details.", "error");
                } finally {
                    setLoading(btn, false);
                }
            }

            /* ── Save: admin ────────────────────────────────────────── */
            async function saveAdmin(btn) {
                if (!canUpdateProfile) {
                    toast("Your user cannot update administrator profile settings.", "warning");
                    return;
                }
                setLoading(btn, true, "Saving…");
                try {
                    var form = qs("[data-hs-form='admin']");
                    var formData = formDataIncludingDisabled(form);
                    var fileInput = qs("[data-admin-file]");
                    if (fileInput && fileInput.files && fileInput.files[0]) {
                        formData.set("profile_photo", fileInput.files[0]);
                    }
                    if (csrfName && csrfHash) formData.set(csrfName, csrfHash);

                    var endpoint = form.getAttribute("action") || (settingsBase + "/admin/save");
                    var result = await fetchJson(endpoint, {
                        method: "POST",
                        credentials: "same-origin",
                        headers: ajaxHeaders(),
                        body: formData
                    });

                    refreshCsrf(result);
                    applyPayload(result.data);
                    setEditing("admin", false);
                    toast(result.message || "Admin profile saved.", "success");
                } catch (e) {
                    toast(e.message || "Failed to save admin profile.", "error");
                } finally {
                    setLoading(btn, false);
                }
            }

            /* ── Paired Light / Dark palette preview and persistence ───────── */
            var paletteLabels = <?= json_encode(array_column($themePalettes, 'label'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
            var paletteKeys = <?= json_encode(array_keys($themePalettes), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
            var selectedPalette = window.HRMS_THEME && window.HRMS_THEME.getPalette
                ? window.HRMS_THEME.getPalette() : "inv-charcoal";

            function selectPalette(key, preview) {
                if (paletteKeys.indexOf(key) === -1) key = "inv-charcoal";
                selectedPalette = key;
                qsa("[data-theme-palette]").forEach(function(card) {
                    var active = card.dataset.themePalette === key;
                    card.classList.toggle("active", active);
                    card.setAttribute("aria-pressed", String(active));
                });
                var label = qs("[data-hs-palette-name]");
                if (label) {
                    var pos = paletteKeys.indexOf(key);
                    label.textContent = paletteLabels[pos] || "Neutral Graphite";
                }
                var hint = qs("[data-hs-palette-hint]");
                if (hint) hint.textContent = preview
                    ? "Previewing in " + ((window.HRMS_THEME && window.HRMS_THEME.get) ? window.HRMS_THEME.get() : "light") + " mode. Click Save Settings to apply it."
                    : "Selected theme applies to both Light and Dark modes.";
                if (preview && window.HRMS_THEME && window.HRMS_THEME.previewPalette) {
                    window.HRMS_THEME.previewPalette(key);
                }
            }

            qsa("[data-theme-palette]").forEach(function(card) {
                card.addEventListener("click", function() {
                    if (!window.HRMS_THEME) return;
                    selectPalette(card.dataset.themePalette, true);
                });
            });
            selectPalette(selectedPalette, false);

            /* ── Save: general ──────────────────────────────────────── */
            function collectGeneral() {
                var activeTheme = qs("[data-theme-value].active");
                var activeSound = qs("[data-sound-theme].active");

                var payload = {
                    theme: activeTheme ? activeTheme.dataset.themeValue : "light",
                    language_code: getSelectVal("[data-setting-select='language']"),
                    timezone: getSelectVal("[data-setting-select='timezone']"),
                    date_format: getSelectVal("[data-setting-select='date_format']"),
                    notifications: getToggle("notifications"),
                    email_notifications: getToggle("email_notifications"),
                    system_notifications: getToggle("system_notifications"),
                    weekly_reports: getToggle("weekly_reports"),
                    sound_alerts: getToggle("sound_alerts"),
                    sound_theme: activeSound ? activeSound.dataset.soundTheme : "default",
                };

                if (csrfName && csrfHash) payload[csrfName] = csrfHash;
                return payload;
            }

            function getSelectVal(selector) {
                var el = qs(selector);
                return el ? el.value : "";
            }

            function getToggle(key) {
                var el = qs("[data-setting-toggle='" + key + "']");
                return el ? el.checked : false;
            }

            async function saveGeneral(btn) {
                if (!canUpdatePreferences) {
                    toast("Your user cannot update preferences.", "warning");
                    return;
                }
                setLoading(btn, true, "Saving…");
                try {
                    var payload = collectGeneral();
                    var result = await fetchJson(settingsBase + "/general/save", {
                        method: "POST",
                        credentials: "same-origin",
                        headers: ajaxHeaders("application/json"),
                        body: JSON.stringify(payload)
                    });

                    refreshCsrf(result);
                    applyPayload(result.data);

                    // Commit the picked theme before changing Light/Dark. set() announces a theme
                    // change, and that listener reads the saved palette, so the new palette
                    // has to be stored first or the preview is replaced by the old theme.
                    var paletteToSave = selectedPalette;
                    if (window.HRMS_THEME) {
                        if (window.HRMS_THEME.setPalette) window.HRMS_THEME.setPalette(paletteToSave);
                        if (payload.theme) window.HRMS_THEME.set(payload.theme);
                        selectPalette(window.HRMS_THEME.getPalette ? window.HRMS_THEME.getPalette() : paletteToSave, false);
                    }

                    toast(result.message || "Settings saved.", "success");
                } catch (e) {
                    toast(e.message || "Failed to save settings.", "error");
                } finally {
                    setLoading(btn, false);
                }
            }

            function resetGeneral() {
                if (!canUpdatePreferences) {
                    toast("Your user cannot update preferences.", "warning");
                    return;
                }
                qsa("[data-theme-value]").forEach(function(b) {
                    b.classList.toggle("active", b.dataset.themeValue === "light");
                    b.setAttribute("aria-pressed", b.dataset.themeValue === "light" ? "true" : "false");
                });
                setSelectValue("[data-setting-select='language']", "en-US");
                setSelectValue("[data-setting-select='timezone']", "Asia/Kolkata");
                setSelectValue("[data-setting-select='date_format']", "MMM DD, YYYY");
                setToggleVal("notifications", true);
                setToggleVal("email_notifications", true);
                setToggleVal("system_notifications", true);
                setToggleVal("weekly_reports", true);
                setToggleVal("sound_alerts", true);
                if (window.HRMS_THEME) window.HRMS_THEME.set("light");
                selectPalette("inv-charcoal", true);
                toast("Defaults restored. Click Save Settings to apply.", "info");
            }

            function setSelectValue(sel, val) {
                var el = qs(sel);
                if (el) el.value = val;
            }

            function setToggleVal(key, val) {
                var el = qs("[data-setting-toggle='" + key + "']");
                if (el) el.checked = !!val;
            }

            function setInputValue(id, value) {
                var el = qs("#" + id);
                if (el) {
                    el.value = value || "";
                }
            }

            /* ── Apply server payload ───────────────────────────────── */
            function applyPayload(data) {
                if (!data) return;
                if (data.company) {
                    setInputValue("company_name", data.company.name);
                    setInputValue("company_legal", data.company.legal_name);
                    setInputValue("company_email", data.company.email);
                    setInputValue("company_phone", data.company.phone);
                    setInputValue("company_address", data.company.address);

                    var logoPreview = qs("[data-company-logo-preview]");
                    if (logoPreview) {
                        if (data.company.logo_url) {
                            logoPreview.innerHTML = '<img src="' + escHtml(data.company.logo_url) + '" alt="Company logo">';
                        } else if (data.company.logo_text) {
                            logoPreview.textContent = data.company.logo_text;
                        }
                    }
                }
                if (data.admin) {
                    setInputValue("admin_first", data.admin.first_name);
                    setInputValue("admin_last", data.admin.last_name);
                    setInputValue("admin_display", data.admin.display_name);
                    setInputValue("admin_email", data.admin.work_email);
                    setInputValue("admin_mobile", data.admin.mobile);

                    var photoPreview = qs("[data-admin-photo-preview]");
                    if (photoPreview) {
                        if (data.admin.profile_photo_url) {
                            photoPreview.innerHTML = '<img src="' + escHtml(data.admin.profile_photo_url) + '" alt="Admin photo">';
                        } else if (data.admin.photo_text) {
                            photoPreview.textContent = data.admin.photo_text;
                        }
                    }

                    var topbarPayload = {
                        display_name: data.admin.display_name || data.admin.name || "",
                        role_name: data.admin.role_label || data.admin.role_name || "",
                        profile_photo_url: data.admin.profile_photo_url || ""
                    };

                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.updateTopbarUser === "function") {
                        window.HRMS_ADMIN.updateTopbarUser(topbarPayload);
                    }

                    document.dispatchEvent(new CustomEvent("hrms:admin-profile-updated", {
                        detail: topbarPayload
                    }));
                }
            }

            /* ── Click delegation ───────────────────────────────────── */
            root.addEventListener("click", function(e) {
                var btn = e.target.closest("[data-hs-action]");
                if (!btn || !root.contains(btn)) return;
                e.preventDefault();

                switch (btn.dataset.hsAction) {
                    case "edit-company":
                        if (!canUpdateCompany) {
                            toast("Company profile editing is available only for brand administrators.", "warning");
                            return;
                        }
                        snapshotScope("company");
                        setEditing("company", true);
                        break;
                    case "cancel-company":
                        restoreScope("company");
                        setEditing("company", false);
                        toast("Changes cancelled.", "info");
                        break;
                    case "save-company":
                        saveCompany(btn);
                        break;
                    case "edit-admin":
                        if (!canUpdateProfile) {
                            toast("Your user cannot update administrator profile settings.", "warning");
                            return;
                        }
                        snapshotScope("admin");
                        setEditing("admin", true);
                        break;
                    case "cancel-admin":
                        restoreScope("admin");
                        setEditing("admin", false);
                        toast("Changes cancelled.", "info");
                        break;
                    case "save-admin":
                        saveAdmin(btn);
                        break;
                    case "reset-dark-palette":
                        selectPalette("inv-charcoal", true);
                        break;
                    case "save-general":
                        saveGeneral(btn);
                        break;
                    case "reset-general":
                        resetGeneral();
                        break;
                }
            });

            /* ── Theme buttons ──────────────────────────────────────── */
            qsa("[data-theme-value]").forEach(function (btn) {
  btn.addEventListener("click", function () {
    if (window.HRMS_THEME) {
      window.HRMS_THEME.set(btn.dataset.themeValue);
      // Switching mode drops an unsaved preview; keep showing the theme that is selected.
      if (typeof selectedPalette === "string" && window.HRMS_THEME.getPalette && selectedPalette !== window.HRMS_THEME.getPalette()) {
        window.HRMS_THEME.previewPalette(selectedPalette);
      }
    } else {
      // Fallback if shell JS hasn't loaded yet (shouldn't happen)
      document.body.setAttribute("data-theme", btn.dataset.themeValue || "light");
    }
  });
});
 
// Keep settings buttons visually in sync whenever theme changes
// (from navbar toggle, this page, or any other source)
document.addEventListener("hrms:theme-changed", function (e) {
  var mode = e.detail && e.detail.mode ? e.detail.mode : "light";
  qsa("[data-theme-value]").forEach(function (b) {
    var isActive = b.dataset.themeValue === mode;
    b.classList.toggle("active", isActive);
    b.setAttribute("aria-pressed", isActive ? "true" : "false");
  });
  // Switching mode cancels any uncommitted preview, but retains the saved family.
  if (!(e.detail && e.detail.preview) && window.HRMS_THEME && window.HRMS_THEME.getPalette) {
    selectPalette(window.HRMS_THEME.getPalette(), false);
  }
});
 
// Sync button state on page init (in case theme was set before this page loaded)
(function syncThemeButtonsOnLoad() {
  var current = (window.HRMS_THEME && window.HRMS_THEME.get)
    ? window.HRMS_THEME.get()
    : (document.body.getAttribute("data-theme") || "light");
  qsa("[data-theme-value]").forEach(function (b) {
    var isActive = b.dataset.themeValue === current;
    b.classList.toggle("active", isActive);
    b.setAttribute("aria-pressed", isActive ? "true" : "false");
  });
})();

            /* ── Init ───────────────────────────────────────────────── */
            if (canUpdateCompany) {
                setEditing("company", false);
                snapshotScope("company");
            }
            setEditing("admin", false);
            snapshotScope("admin");

            if (window.lucide && typeof window.lucide.createIcons === "function") {
                lucide.createIcons();
            }

            /* ── Utilities ──────────────────────────────────────────── */
            function escHtml(s) {
                return String(s || "")
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;");
            }

            function capitalize(s) {
                return s ? s.charAt(0).toUpperCase() + s.slice(1) : "";
            }

        })();
    </script>
</section>
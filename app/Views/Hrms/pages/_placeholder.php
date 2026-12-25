<?php

$title = $title ?? "Module";
$description = $description ?? "This module is ready for development.";
$module_key = $module_key ?? "module";
$kicker = $kicker ?? "Module Ready";
$icon = $icon ?? "sparkles";

$esc = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
};
?>

<style>
    .ems-placeholder-page {
        --page-surface: var(--ems-surface, var(--surface, #ffffff));
        --page-surface-soft: var(--ems-surface-soft, var(--surface-soft, #fbfbff));
        --page-text: var(--ems-text, var(--text, #171a3f));
        --page-muted: var(--ems-muted, var(--muted, #8b90ad));
        --page-border: var(--ems-border, var(--border, #eef0fa));
        --page-primary: var(--ems-primary, var(--primary, #5c5af6));
        --page-primary-soft: var(--ems-primary-soft, var(--primary-soft, #f0efff));
        --page-shadow: var(--ems-card-shadow, var(--shadow-card, 0 16px 36px rgba(31, 39, 75, 0.055)));

        min-height: calc(100vh - 150px);
        display: grid;
        place-items: center;
        padding: 24px;
    }

    .ems-placeholder-card {
        width: min(720px, 100%);
        padding: 42px;
        text-align: center;
        background: var(--page-surface);
        border: 1px solid var(--page-border);
        border-radius: var(--ems-radius-xl, var(--radius-xl, 24px));
        box-shadow: var(--page-shadow);
    }

    .ems-placeholder-kicker {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 32px;
        padding: 0 14px;
        color: var(--page-primary);
        background: var(--page-primary-soft);
        border-radius: 999px;
        font-size: 12px;
        font-weight: 900;
    }

    .ems-placeholder-kicker svg {
        width: 15px;
        height: 15px;
    }

    .ems-placeholder-card h2 {
        margin-top: 18px;
        color: var(--page-text);
        font-size: clamp(26px, 4vw, 38px);
        font-weight: 900;
        line-height: 1.08;
        letter-spacing: -0.05em;
    }

    .ems-placeholder-card p {
        max-width: 540px;
        margin: 12px auto 0;
        color: var(--page-muted);
        font-size: 14.5px;
        font-weight: 650;
        line-height: 1.7;
    }

    .ems-placeholder-note {
        margin-top: 22px;
        padding: 14px 16px;
        color: var(--page-muted);
        background: var(--page-surface-soft);
        border: 1px solid var(--page-border);
        border-radius: 14px;
        font-size: 13px;
        font-weight: 720;
        line-height: 1.6;
    }

    @media (max-width: 768px) {
        .ems-placeholder-page {
            min-height: calc(100vh - 120px);
            padding: 16px;
        }

        .ems-placeholder-card {
            padding: 34px 24px;
            border-radius: 22px;
        }
    }
</style>

<section class="ems-placeholder-page" data-module="<?= $esc($module_key); ?>">
    <article class="ems-placeholder-card">
        <span class="ems-placeholder-kicker">
            <i data-lucide="<?= $esc($icon); ?>"></i>
            <?= $esc($kicker); ?>
        </span>

        <h2><?= $esc($title); ?></h2>

        <p><?= $esc($description); ?></p>

        <div class="ems-placeholder-note">
            Routing is connected. This module is ready for UI development.
        </div>
    </article>
</section>
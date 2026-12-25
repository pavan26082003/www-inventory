<?php
$presentation = is_array($presentation ?? null) ? $presentation : array();
$title = (string) ($presentation['title'] ?? 'Access not granted');
$description = (string) ($presentation['description'] ?? '');
$icon = (string) ($presentation['icon'] ?? 'shield-alert');
$action = (string) ($presentation['action'] ?? 'home');
$actionLabel = (string) ($presentation['action_label'] ?? 'Back to E-Factor');
$reference = (string) ($reference ?? '');
$showCompanies = !empty($show_companies);
$signInUrl = (string) ($sign_in_url ?? '');
$homeUrl = (string) ($home_url ?? '');
$retryUrl = (string) ($retry_url ?? '');
$companiesUrl = (string) ($companies_url ?? '');
if ($action === 'companies' && !$showCompanies) {
    $action = 'home';
    $actionLabel = 'Back to E-Factor';
}
$href = $homeUrl;
if ($action === 'signin') {
    $href = $signInUrl;
} elseif ($action === 'retry') {
    $href = $retryUrl;
} elseif ($action === 'companies') {
    $href = $companiesUrl;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script>
        (function () {
            try {
                var mode = localStorage.getItem('hrms_theme_mode');
                mode = mode === 'dark' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', mode);
            } catch (e) {}
        }());
    </script>
    <style>
        .hrms-access {
            --ems-surface: #ffffff;
            --ems-text: #101828;
            --ems-muted: #667085;
            --ems-border-card: #d9dee8;
            --ems-primary: #344054;
            --ems-on-primary: #ffffff;
            --ems-main-bg: #f3f6fa;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--ems-main-bg);
            color: var(--ems-text);
            font-family: "Outfit", var(--ems-font, system-ui, sans-serif);
        }
        html[data-theme="dark"] .hrms-access {
            --ems-surface: #222629;
            --ems-text: #f5f6f7;
            --ems-muted: #acb4bc;
            --ems-border-card: #3c4248;
            --ems-primary: #f5f6f7;
            --ems-on-primary: #131517;
            --ems-main-bg: #131517;
        }
        .hrms-access * { box-sizing: border-box; }
        .hrms-access__card {
            width: min(440px, 100%);
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            padding: 28px 24px;
        }
        .hrms-access__icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: var(--ems-main-bg);
            color: var(--ems-text);
            margin-bottom: 16px;
        }
        .hrms-access__title {
            margin: 0 0 8px;
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.02em;
            line-height: 1.3;
        }
        .hrms-access__copy {
            margin: 0;
            color: var(--ems-muted);
            font-size: 14px;
            font-weight: 400;
            line-height: 1.5;
        }
        .hrms-access__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 20px;
        }
        .hrms-access__btn {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 0 14px;
            border-radius: 6px;
            border: 1px solid var(--ems-primary);
            background: var(--ems-primary);
            color: var(--ems-on-primary);
            font: 500 14px/1 "Outfit", sans-serif;
            text-decoration: none;
        }
        .hrms-access__ref {
            margin: 16px 0 0;
            color: var(--ems-muted);
            font-size: 12px;
        }
        @media (max-width: 640px) {
            .hrms-access { padding: 16px 12px; align-items: flex-start; }
            .hrms-access__card { padding: 22px 16px; }
            .hrms-access__title { font-size: 20px; }
        }
    </style>
</head>
<body class="hrms-access">
    <section class="hrms-access__card" role="alert">
        <div class="hrms-access__icon" aria-hidden="true"><i data-lucide="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i></div>
        <h1 class="hrms-access__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="hrms-access__copy"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($href !== '') { ?>
            <div class="hrms-access__actions">
                <a class="hrms-access__btn" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        <?php } ?>
        <?php if ($reference !== '') { ?>
            <p class="hrms-access__ref">Reference <?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?></p>
        <?php } ?>
    </section>
    <script>
        if (window.lucide && typeof lucide.createIcons === 'function') {
            lucide.createIcons();
        }
    </script>
</body>
</html>

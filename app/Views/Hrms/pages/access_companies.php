<?php
$companies = is_array($companies ?? null) ? $companies : array();
$homeUrl = (string) ($home_url ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change company</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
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
        .hrms-access__title {
            margin: 0 0 8px;
            font-size: 22px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .hrms-access__copy {
            margin: 0 0 16px;
            color: var(--ems-muted);
            font-size: 14px;
            line-height: 1.5;
        }
        .hrms-access__list { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .hrms-access__link {
            display: flex;
            align-items: center;
            min-height: 40px;
            padding: 8px 12px;
            border: 1px solid var(--ems-border-card);
            border-radius: 6px;
            color: var(--ems-text);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }
        .hrms-access__back {
            display: inline-block;
            margin-top: 16px;
            color: var(--ems-muted);
            font-size: 13px;
        }
    </style>
</head>
<body class="hrms-access">
    <section class="hrms-access__card">
        <h1 class="hrms-access__title">Change company</h1>
        <p class="hrms-access__copy">Choose a company your E-Factor account can open.</p>
        <ul class="hrms-access__list">
            <?php foreach ($companies as $company) { ?>
                <li>
                    <a class="hrms-access__link" href="<?= htmlspecialchars((string) ($company['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) ($company['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
        <?php if ($homeUrl !== '') { ?>
            <a class="hrms-access__back" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">Back to E-Factor</a>
        <?php } ?>
    </section>
</body>
</html>

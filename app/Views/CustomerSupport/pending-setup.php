<?php
/**
 * Customer Support — Access Configuration Required
 * Restricted entry state: no operational CS data.
 * PHP 7.4.33 compatible.
 */
$dashboardUrl = isset($dashboardUrl) && is_string($dashboardUrl) && $dashboardUrl !== ''
    ? $dashboardUrl
    : site_url('dashboard');
$signOutUrl = isset($signOutUrl) && is_string($signOutUrl) && $signOutUrl !== ''
    ? $signOutUrl
    : get_uri('signin/sign_out');
$denyCode = isset($denyCode) ? trim((string) $denyCode) : 'LOCAL_ROLE_PENDING';
$denyMessage = isset($denyMessage) ? trim((string) $denyMessage) : '';
if ($denyMessage === '') {
    $denyMessage = 'ERP Customer Support access is present, but local role and branch configuration is incomplete.';
}
?>
<!doctype html>
<html lang="en" data-cs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Customer Support · Access Configuration Required</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('cs_theme');
                if (theme !== 'dark' && theme !== 'light') { theme = 'light'; }
                document.documentElement.setAttribute('data-cs-theme', theme);
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --cs-bg: #f6f8fc; --cs-surface: #fff; --cs-surface-2: #f2f5fa; --cs-border: #e4e9f2;
            --cs-text: #0f172a; --cs-text-muted: #55627a; --cs-text-subtle: #8b96ab;
            --cs-brand: #ea580c; --cs-brand-soft: #ffedd5; --cs-warning: #b45309; --cs-warning-soft: #fef4e6;
            --cs-shadow: 0 18px 50px rgba(30, 41, 59, .08); --cs-radius: 8px;
        }
        html[data-cs-theme="dark"] {
            --cs-bg: #0f172a; --cs-surface: #1e293b; --cs-surface-2: #263449; --cs-border: #334155;
            --cs-text: #f8fafc; --cs-text-muted: #a5b4c7; --cs-text-subtle: #94a3b8;
            --cs-brand: #fb923c; --cs-brand-soft: #3f2e14; --cs-warning: #fbbf24; --cs-warning-soft: #3f2e14;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; font-family: Outfit, Segoe UI, sans-serif; background: var(--cs-bg); color: var(--cs-text); }
        body { min-height: 100dvh; display: flex; flex-direction: column; }
        .cs-top { display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-bottom: 1px solid var(--cs-border); background: var(--cs-surface); }
        .cs-mark { width: 32px; height: 32px; border-radius: 8px; display: grid; place-items: center; background: var(--cs-brand); color: #fff; font-weight: 700; font-size: 12px; }
        .cs-main { flex: 1; display: grid; place-items: center; padding: 28px 16px; }
        .cs-card { width: min(520px, 100%); background: var(--cs-surface); border: 1px solid var(--cs-border); border-radius: var(--cs-radius); box-shadow: var(--cs-shadow); padding: 28px 24px; }
        h1 { margin: 0 0 10px; font-size: 22px; }
        p { margin: 0 0 12px; color: var(--cs-text-muted); line-height: 1.5; font-size: 14px; }
        .cs-code { display: inline-block; margin: 8px 0 14px; padding: 4px 8px; border-radius: 5px; background: var(--cs-warning-soft); color: var(--cs-warning); font-size: 12px; font-weight: 600; letter-spacing: .02em; }
        .cs-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
        .cs-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 13px; }
        .cs-btn-primary { background: var(--cs-brand); color: #fff; }
        .cs-btn-secondary { background: var(--cs-surface-2); color: var(--cs-text); border: 1px solid var(--cs-border); }
        ul { margin: 8px 0 0; padding-left: 18px; color: var(--cs-text-muted); font-size: 13px; line-height: 1.55; }
    </style>
</head>
<body>
<header class="cs-top">
    <div class="cs-mark" aria-hidden="true">CS</div>
    <div><strong>Customer Support</strong><div style="font-size:12px;color:var(--cs-text-subtle);">Access configuration</div></div>
</header>
<main class="cs-main">
    <section class="cs-card" role="status" aria-labelledby="cs-pending-title">
        <h1 id="cs-pending-title">Access Configuration Required</h1>
        <p><?= esc($denyMessage) ?></p>
        <?php if ($denyCode !== ''): ?>
            <div class="cs-code"><?= esc($denyCode) ?></div>
        <?php endif; ?>
        <p>You can sign in, but tickets, employees, branches, and company records stay hidden until a Brand Owner or administrator assigns your Customer Support role and branch scope.</p>
        <ul>
            <li>ERP application access alone does not grant Customer Support roles.</li>
            <li>Ask your Brand Owner to complete Roles &amp; Permissions and User Access.</li>
        </ul>
        <div class="cs-actions">
            <a class="cs-btn cs-btn-primary" href="<?= esc($dashboardUrl) ?>">Back to E-Factor Dashboard</a>
            <a class="cs-btn cs-btn-secondary" href="<?= esc($signOutUrl) ?>">Sign Out</a>
        </div>
    </section>
</main>
</body>
</html>

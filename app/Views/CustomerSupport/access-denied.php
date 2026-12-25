<?php
/**
 * Customer Support — Access Denied (module entry)
 *
 * Standalone page: no internal CS sidebar/navigation.
 * PHP 7.4.33 compatible.
 */
$dashboardUrl = isset($dashboardUrl) && is_string($dashboardUrl) && $dashboardUrl !== ''
    ? $dashboardUrl
    : site_url('dashboard');
$signOutUrl = isset($signOutUrl) && is_string($signOutUrl) && $signOutUrl !== ''
    ? $signOutUrl
    : get_uri('signin/sign_out');
$denyCode = isset($denyCode) ? trim((string) $denyCode) : '';
$denyMessage = isset($denyMessage) ? trim((string) $denyMessage) : '';
$denyDebug = (isset($denyDebug) && is_array($denyDebug)) ? $denyDebug : array(
    'page' => 'customer-support',
    'http_status' => 403,
    'reference' => $denyCode,
    'code' => '',
    'message' => $denyMessage,
    'debug_version' => 'cs-entry-debug-2-view-fallback',
    'note' => 'denyDebug was not passed by the controller. Confirm CustomerSupportBaseController.php was uploaded.',
);
?>
<!doctype html>
<html lang="en" data-cs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Customer Support · Access Unavailable</title>
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('cs_theme');
                if (theme !== 'dark' && theme !== 'light') {
                    theme = 'light';
                }
                document.documentElement.setAttribute('data-cs-theme', theme);
            } catch (e) {}
        })();
    </script>
    <script>
        window.__CS_ENTRY_DEBUG__ = <?= json_encode($denyDebug, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        (function () {
            var report = window.__CS_ENTRY_DEBUG__ || {};
            var line = '[Customer Support] entry debug loaded'
                + (report.debug_version ? ' (' + report.debug_version + ')' : '');
            if (window.console && console.error) {
                console.error(line);
            }
        })();
    </script>
    <style>
        :root {
            --cs-bg: #f6f8fc;
            --cs-surface: #ffffff;
            --cs-surface-2: #f2f5fa;
            --cs-border: #e4e9f2;
            --cs-text: #0f172a;
            --cs-text-muted: #55627a;
            --cs-text-subtle: #8b96ab;
            --cs-brand: #4f46e5;
            --cs-brand-strong: #4338ca;
            --cs-brand-soft: #eef0ff;
            --cs-warning: #b45309;
            --cs-warning-soft: #fef4e6;
            --cs-shadow: 0 18px 50px rgba(30, 41, 59, .08);
            --cs-radius: 8px;
            --cs-focus: 0 0 0 3px var(--cs-brand-ring);
        }
        html[data-cs-theme="dark"] {
            --cs-bg: #0f172a;
            --cs-surface: #1e293b;
            --cs-surface-2: #263449;
            --cs-border: #334155;
            --cs-text: #f8fafc;
            --cs-text-muted: #a5b4c7;
            --cs-text-subtle: #94a3b8;
            --cs-brand: #8b86f7;
            --cs-brand-strong: #a5a1ff;
            --cs-brand-soft: #2a2a54;
            --cs-warning: #fbbf24;
            --cs-warning-soft: #3f2e14;
            --cs-shadow: 0 18px 50px rgba(0, 0, 0, .35);
            --cs-focus: 0 0 0 3px rgba(139, 134, 247, .35);
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            min-height: 100%;
            font-family: Inter, Segoe UI, system-ui, -apple-system, sans-serif;
            background: var(--cs-bg);
            color: var(--cs-text);
            -webkit-font-smoothing: antialiased;
        }
        body {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }
        .cs-denied-top {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 24px;
            border-bottom: 1px solid var(--cs-border);
            background: var(--cs-surface);
        }
        .cs-denied-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--cs-brand), var(--cs-brand));
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .02em;
            flex: 0 0 auto;
        }
        .cs-denied-brand strong {
            display: block;
            font-size: 14px;
            line-height: 1.2;
        }
        .cs-denied-brand span {
            display: block;
            font-size: 12px;
            color: var(--cs-text-muted);
            margin-top: 2px;
        }
        .cs-denied-main {
            flex: 1 1 auto;
            display: grid;
            place-items: center;
            padding: 28px 16px 40px;
        }
        .cs-denied-card {
            width: min(100%, 480px);
            background: var(--cs-surface);
            border: 1px solid var(--cs-border);
            border-radius: var(--cs-radius);
            box-shadow: var(--cs-shadow);
            padding: 28px 26px 24px;
            text-align: center;
        }
        .cs-denied-icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 18px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: var(--cs-warning-soft);
            color: var(--cs-warning);
            border: 1px solid #f3e4c8;
        }
        .cs-denied-icon svg {
            width: 24px;
            height: 24px;
        }
        .cs-denied-card h1 {
            margin: 0 0 10px;
            font-size: clamp(1.25rem, 3.5vw, 1.5rem);
            letter-spacing: -.02em;
            line-height: 1.25;
            font-weight: 750;
        }
        .cs-denied-card p {
            margin: 0;
            color: var(--cs-text-muted);
            font-size: 14px;
            line-height: 1.65;
        }
        .cs-denied-card p + p {
            margin-top: 10px;
        }
        .cs-denied-note {
            margin-top: 14px !important;
            font-size: 12.5px !important;
            color: var(--cs-text-subtle) !important;
        }
        .cs-denied-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 22px;
        }
        .cs-denied-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: var(--cs-radius);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            font-family: inherit;
        }
        .cs-denied-btn:focus-visible {
            outline: none;
            box-shadow: var(--cs-focus);
        }
        .cs-denied-btn-primary {
            background: var(--cs-brand);
            color: #fff;
        }
        .cs-denied-btn-primary:hover {
            background: var(--cs-brand-strong);
            color: #fff;
        }
        .cs-denied-btn-secondary {
            background: var(--cs-surface);
            color: var(--cs-text-muted);
            border-color: var(--cs-border);
        }
        .cs-denied-btn-secondary:hover {
            background: var(--cs-surface-2);
            color: var(--cs-text);
        }
        .cs-denied-help {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid var(--cs-border);
            font-size: 12.5px;
            color: var(--cs-text-subtle);
            line-height: 1.55;
        }
        @media (max-width: 520px) {
            .cs-denied-top { padding: 14px 16px; }
            .cs-denied-card { padding: 24px 18px 20px; }
            .cs-denied-actions { flex-direction: column; }
            .cs-denied-btn { width: 100%; }
        }
        @media (prefers-reduced-motion: no-preference) {
            .cs-denied-card { animation: cs-denied-in .22s ease-out both; }
            @keyframes cs-denied-in {
                from { opacity: 0; transform: translateY(6px); }
                to { opacity: 1; transform: none; }
            }
        }
    </style>
</head>
<body>
    <header class="cs-denied-top">
        <div class="cs-denied-mark" aria-hidden="true">EF</div>
        <div class="cs-denied-brand">
            <strong>E-Factor</strong>
            <span>Customer Support</span>
        </div>
    </header>

    <main class="cs-denied-main">
        <section class="cs-denied-card" role="alert" aria-labelledby="cs-denied-title">
            <div class="cs-denied-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="M12 8v4"></path>
                    <path d="M12 16h.01"></path>
                </svg>
            </div>

            <h1 id="cs-denied-title">Customer Support Access Unavailable</h1>

            <p>
                You are signed in successfully, but this account does not currently
                have access to Customer Support.
            </p>
            <?php if ($denyMessage !== ''): ?>
            <p class="cs-denied-note"><?= esc($denyMessage) ?></p>
            <?php else: ?>
            <p class="cs-denied-note">
                Your account and login session are still active.
            </p>
            <?php endif; ?>
            <?php if ($denyCode !== ''): ?>
            <p class="cs-denied-note" style="font-family:Consolas,monospace;font-size:12px;">Reference: <?= esc($denyCode) ?></p>
            <?php endif; ?>

            <div class="cs-denied-actions">
                <a class="cs-denied-btn cs-denied-btn-primary" href="<?= esc($dashboardUrl) ?>">
                    Back to E-Factor Dashboard
                </a>
                <a class="cs-denied-btn cs-denied-btn-secondary" href="<?= esc($signOutUrl) ?>">
                    Sign Out
                </a>
            </div>

            <div class="cs-denied-help">
                If you believe you should have access, please contact your E-Factor administrator.
            </div>
        </section>
    </main>
    <script>
        (function () {
            var report = window.__CS_ENTRY_DEBUG__ || {};
            if (!window.console) {
                return;
            }
            var summary = '[Customer Support] entry stopped'
                + (report.reference ? ' ' + report.reference : '')
                + (report.message ? ': ' + report.message : '');
            console.error(summary);
            console.group('[Customer Support] entry debug');
            console.log('debug_version', report.debug_version || 'unknown');
            console.log('environment', report.database && report.database.environment ? report.database.environment : '');
            console.log('message', report.message || '');
            console.log('code', report.code || '');
            console.log('exception', report.exception || null);
            console.log('trace', report.trace || []);
            if (report.debug_build_error) {
                console.error('debug_build_error', report.debug_build_error, report.debug_build_file, report.debug_build_line);
            }
            if (report.note) {
                console.warn(report.note);
            }
            if (report.database && report.database.mode) {
                console.log('database_mode', report.database.mode);
            }
            if (report.database && report.database.variables) {
                console.table(report.database.variables);
                var missing = [];
                Object.keys(report.database.variables).forEach(function (key) {
                    var row = report.database.variables[key] || {};
                    if (row.source === 'hardcoded') {
                        return;
                    }
                    if (!row.present || row.empty) {
                        missing.push(key);
                    }
                });
                if (missing.length) {
                    console.error('[Customer Support] missing or empty database settings:', missing.join(', '));
                }
            } else {
                console.warn('[Customer Support] database variable report was not included.');
            }
            console.log('full_report', report);
            console.groupEnd();
        })();
    </script>
</body>
</html>

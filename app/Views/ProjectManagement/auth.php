<?php
/**
 * Retired standalone PMS authentication view.
 *
 * PMS does not own login, passwords, organizations or a separate user master.
 * Authentication is provided by the ERP platform. This view is intentionally
 * non-interactive so an accidental legacy include cannot recreate a local PMS
 * login/setup flow.
 *
 * PHP 7.4 compatible.
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Project Management · ERP authentication required</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;box-sizing:border-box;background:#f8f9fa;color:#202124;font-family:Outfit,system-ui,sans-serif}.pm-auth-retired{width:min(100%,520px);box-sizing:border-box;border:1px solid #e0e0e0;border-radius:8px;background:#fff;padding:24px}.pm-auth-retired h1{margin:0 0 8px;font-size:22px;line-height:1.25}.pm-auth-retired p{margin:0;color:#5f6368;font-size:13px;line-height:1.55}.pm-auth-retired strong{color:#202124}
        @media (prefers-color-scheme:dark){body{background:#111827;color:#f3f4f6}.pm-auth-retired{background:#111827;border-color:#2d3748}.pm-auth-retired h1,.pm-auth-retired strong{color:#f3f4f6}.pm-auth-retired p{color:#aab2bf}}
    </style>
</head>
<body>
    <main class="pm-auth-retired" role="main">
        <h1>ERP authentication required</h1>
        <p><strong>Standalone PMS sign-in and setup are disabled.</strong> Open Project Management from the authenticated ERP platform so PMS can use the ERP user, brand and module-access context.</p>
    </main>
</body>
</html>

<?php
$deniedTitle = isset($deniedTitle) && trim((string) $deniedTitle) !== ''
    ? (string) $deniedTitle
    : 'API Guide access denied';

$deniedMessage = isset($deniedMessage) && trim((string) $deniedMessage) !== ''
    ? (string) $deniedMessage
    : 'Your E-Factor account does not have permission to access this page.';

$deniedDetail = isset($deniedDetail)
    ? trim((string) $deniedDetail)
    : '';

$backUrl = isset($backUrl) && trim((string) $backUrl) !== ''
    ? (string) $backUrl
    : site_url('');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <title><?= esc($deniedTitle) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            background: #ffffff;
            color: #7f1d1d;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        .ag-denied-page {
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 106px 24px 48px;
        }

        .ag-denied-card {
            width: min(1040px, 100%);
            border: 1px solid #fecaca;
            border-radius: 22px;
            background: #fff7f7;
            padding: 32px 30px;
        }

        .ag-denied-card h1 {
            margin: 0 0 18px;
            color: #7f1d1d;
            font-size: clamp(26px, 3vw, 34px);
            line-height: 1.15;
            font-weight: 750;
        }

        .ag-denied-card p {
            margin: 0;
            color: #991b1b;
            font-size: clamp(16px, 1.6vw, 21px);
            line-height: 1.55;
        }

        .ag-denied-detail {
            margin-top: 18px;
            border-radius: 14px;
            background: #ffffff;
            padding: 15px 16px;
            color: #b91c1c;
            font-family: Consolas, "Courier New", monospace;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .ag-denied-actions {
            margin-top: 22px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ag-denied-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 10px;
            border: 1px solid #fecaca;
            background: #ffffff;
            color: #991b1b;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .ag-denied-actions a:hover {
            background: #fef2f2;
        }

        @media (max-width: 640px) {
            .ag-denied-page {
                padding: 40px 14px;
            }

            .ag-denied-card {
                border-radius: 16px;
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
<main class="ag-denied-page">
    <section class="ag-denied-card" role="alert">
        <h1><?= esc($deniedTitle) ?></h1>

        <p><?= esc($deniedMessage) ?></p>

        <?php if ($deniedDetail !== ''): ?>
            <div class="ag-denied-detail">
                <?= esc($deniedDetail) ?>
            </div>
        <?php endif; ?>

        <div class="ag-denied-actions">
            <a href="<?= esc($backUrl) ?>">
                ← Back to E-Factor
            </a>
        </div>
    </section>
</main>
</body>
</html>

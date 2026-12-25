<?php
$shareData = isset($share) && is_array($share) ? $share : null;
$errorMsg = isset($error) ? (string) $error : '';
$doc = ($shareData && isset($shareData['document'])) ? $shareData['document'] : null;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $doc ? esc($doc['title']) : 'Document Share'; ?> — DMS</title>
    <link rel="stylesheet" href="<?= esc(function_exists('base_url') ? base_url('dms_assets/css/dms-global.css') : '/dms_assets/css/dms-global.css'); ?>">
    <style>
    .dms-public-share { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: var(--dms-surface-soft); }
    .dms-public-share-card { width: 100%; max-width: 520px; background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); padding: 24px; }
    .dms-public-share-card h1 { margin: 0 0 8px; font-size: 20px; color: var(--dms-text); }
    .dms-public-share-meta { font-size: 13px; color: var(--dms-text-muted); margin-bottom: 16px; }
    .dms-public-share-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--dms-border-soft); font-size: 13px; }
    .dms-public-share-row strong { color: var(--dms-text); }
    </style>
</head>
<body class="dms-shell-page">
<div class="dms-public-share">
    <div class="dms-public-share-card">
        <?php if ($errorMsg !== ''): ?>
            <h1>Share Unavailable</h1>
            <p class="dms-public-share-meta"><?= esc($errorMsg); ?></p>
        <?php else: ?>
            <h1><?= esc($doc['title'] ?? 'Shared Document'); ?></h1>
            <p class="dms-public-share-meta">Smart ERP Document Center — external share</p>
            <div class="dms-public-share-row"><span>Module</span><strong><?= esc($doc['module'] ?? '—'); ?></strong></div>
            <div class="dms-public-share-row"><span>Permission</span><strong><?= esc($doc['permission'] ?? 'View'); ?></strong></div>
            <div class="dms-public-share-row"><span>File</span><strong><?= esc($doc['file_name'] ?? '—'); ?></strong></div>
            <div class="dms-public-share-row"><span>Status</span><strong><?= esc($doc['status'] ?? '—'); ?></strong></div>
            <?php
            $perm = strtolower((string) ($doc['permission'] ?? 'view'));
            $canDownload = !empty($shareData['download_url']) && (strpos($perm, 'download') !== false || strpos($perm, 'manage') !== false);
            if ($canDownload):
            ?>
                <a class="dms-btn dms-btn-primary dms-mt-md" href="<?= esc($shareData['download_url']); ?>" style="display:inline-block;margin-top:16px;">Download Document</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

<section class="ag-denied">
    <p class="ag-eyebrow">ACCESS CONTROL</p>
    <h1><?= esc($deniedTitle ?? 'Access Denied') ?></h1>
    <p>
        <?= esc(
            $deniedMessage
                ?? 'You do not have permission to access this resource.'
        ) ?>
    </p>
    <?php
    $deniedDetail = isset($deniedDetail) ? trim((string) $deniedDetail) : '';
    ?>
    <?php if ($deniedDetail !== ''): ?>
        <div class="ag-note"><?= esc($deniedDetail) ?></div>
    <?php endif; ?>
    <a href="<?= esc(site_url('api-guide')) ?>">← Back to API Guide</a>
</section>

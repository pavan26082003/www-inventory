<section>
    <p class="ag-eyebrow">NOT FOUND</p>
    <h1>Not Found</h1>
    <p>
        <?= esc(
            $notFoundMessage
                ?? 'The requested API Guide page was not found.'
        ) ?>
    </p>
    <a href="<?= esc(site_url('api-guide')) ?>">← Back to API Guide</a>
</section>

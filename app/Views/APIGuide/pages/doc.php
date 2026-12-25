<?php
/**
 * Documentation page dispatcher.
 *
 * The API Guide shell/controller currently renders this generic `doc.php`
 * for `/api-guide/docs/{slug}`.  The detailed documentation pages live in
 * this same directory, so dispatch the requested `$activeDoc` to its page.
 *
 * PHP 7.4 compatible.
 */

$slug = isset($activeDoc) ? trim((string) $activeDoc) : 'introduction';

$allowedDocs = array(
    'introduction',
    'quick-start',
    'authentication',
    'error-codes',
);

if (!in_array($slug, $allowedDocs, true)) {
    $slug = 'introduction';
}

$docFile = __DIR__ . DIRECTORY_SEPARATOR . $slug . '.php';

if (is_file($docFile)) {
    require $docFile;
    return;
}

// Safe fallback if a documentation file is accidentally missing.
$title = ucwords(str_replace('-', ' ', $slug));
?>
<section>
    <p class="ag-eyebrow">DOCUMENTATION</p>
    <h1><?= esc($title) ?></h1>
    <p class="ag-lead">
        This documentation page is not available yet.
    </p>
    <div class="ag-note">
        Missing page file: <code><?= esc($slug) ?>.php</code>
    </div>
</section>

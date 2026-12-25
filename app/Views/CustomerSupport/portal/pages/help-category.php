<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$category = isset($helpCategory) && is_array($helpCategory) ? $helpCategory : array();
$sections = isset($helpSections) && is_array($helpSections) ? $helpSections : array();
$articles = isset($helpArticles) && is_array($helpArticles) ? $helpArticles : array();
$helpBase = site_url('customer-support/portal/help');
?>
<style>
.help-crumb{color:var(--muted);margin-bottom:10px}
.help-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px;margin:14px 0 22px}
.help-tile,.help-item{display:block;padding:14px;border:1px solid var(--line);border-radius:12px;background:#fff;text-decoration:none;color:inherit}
.help-item{margin-bottom:8px}
.help-empty{color:var(--muted)}
</style>
<div class="help-crumb"><a href="<?= esc($helpBase, 'attr') ?>">Help Center</a></div>
<div id="csPortalHelpCategory"><?php if ($csPortalJson !== ''): ?><div class="help-empty">Loading category...</div><?php else: ?>
<div class="page-head">
    <div>
        <h1><?= esc(isset($category['name']) ? $category['name'] : 'Category') ?></h1>
        <p><?= esc(isset($category['description']) ? $category['description'] : '') ?></p>
    </div>
</div>
<?php if (!empty($sections)): ?>
    <h2 style="font-size:16px;margin:0 0 10px">Sections</h2>
    <div class="help-grid">
        <?php foreach ($sections as $section): ?>
            <a class="help-tile" href="<?= esc($helpBase . '/section/' . rawurlencode($section['slug']), 'attr') ?>">
                <strong><?= esc($section['name']) ?></strong>
                <div style="color:var(--muted);font-size:12px;margin-top:4px"><?= (int) $section['article_count'] ?> article<?= (int) $section['article_count'] === 1 ? '' : 's' ?></div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<h2 style="font-size:16px;margin:0 0 10px">Articles</h2>
<?php if (empty($articles)): ?>
    <div class="help-empty">No published articles in this category.</div>
<?php else: foreach ($articles as $row): ?>
    <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>"><?= esc($row['title']) ?></a>
<?php endforeach; endif; endif; ?></div>

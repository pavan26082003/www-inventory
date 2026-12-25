<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$category = isset($helpCategory) && is_array($helpCategory) ? $helpCategory : array();
$section = isset($helpSection) && is_array($helpSection) ? $helpSection : array();
$articles = isset($helpArticles) && is_array($helpArticles) ? $helpArticles : array();
$helpBase = site_url('customer-support/portal/help');
?>
<style>
.help-crumb{color:var(--muted);margin-bottom:10px}
.help-item{display:block;padding:14px;border:1px solid var(--line);border-radius:12px;background:#fff;text-decoration:none;color:inherit;margin-bottom:8px}
.help-empty{color:var(--muted)}
</style>
<div id="csPortalHelpSection"><?php if ($csPortalJson !== ''): ?><div class="help-empty">Loading section...</div><?php else: ?>
<div class="help-crumb">
    <a href="<?= esc($helpBase, 'attr') ?>">Help Center</a>
    <?php if (!empty($category['slug'])): ?>
        / <a href="<?= esc($helpBase . '/category/' . rawurlencode($category['slug']), 'attr') ?>"><?= esc($category['name']) ?></a>
    <?php endif; ?>
</div>
<div class="page-head">
    <div>
        <h1><?= esc(isset($section['name']) ? $section['name'] : 'Section') ?></h1>
        <p><?= esc(isset($section['description']) ? $section['description'] : '') ?></p>
    </div>
</div>
<?php if (empty($articles)): ?>
    <div class="help-empty">No published articles in this section.</div>
<?php else: foreach ($articles as $row): ?>
    <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>"><?= esc($row['title']) ?></a>
<?php endforeach; endif; endif; ?></div>

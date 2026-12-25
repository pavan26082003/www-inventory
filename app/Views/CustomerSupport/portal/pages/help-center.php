<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$ready = !empty($helpReady) || $csPortalJson !== '';
$categories = isset($helpCategories) && is_array($helpCategories) ? $helpCategories : array();
$popular = isset($helpPopular) && is_array($helpPopular) ? $helpPopular : array();
$recent = isset($helpRecent) && is_array($helpRecent) ? $helpRecent : array();
$featured = isset($helpFeatured) && is_array($helpFeatured) ? $helpFeatured : array();
$helpBase = site_url('customer-support/portal/help');
?>
<style>
.help-search{display:flex;gap:8px;margin-bottom:22px}
.help-search input{flex:1;padding:12px 14px;border:1px solid var(--line);border-radius:12px;font-size:15px}
.help-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-bottom:22px}
.help-tile{display:block;padding:16px;border:1px solid var(--line);border-radius:14px;background:#fff;text-decoration:none;color:inherit}
.help-tile:hover{border-color:#c7d2fe}
.help-tile strong{display:block;margin-bottom:4px}
.help-tile span{color:var(--muted);font-size:12px}
.help-list{display:grid;gap:8px}
.help-item{display:block;padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff;text-decoration:none;color:inherit}
.help-item:hover{border-color:#c7d2fe}
.help-item em{color:var(--muted);font-style:normal;font-size:12px}
.help-cols{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:900px){.help-cols{grid-template-columns:1fr}}
.help-empty{color:var(--muted);padding:18px}
</style>
<div class="page-head">
    <div>
        <h1>Help Center</h1>
        <p>Search published guides or browse by product area.</p>
    </div>
</div>
<?php if (!$ready): ?>
    <div class="card" style="padding:18px">The Help Center is not installed yet.</div>
<?php else: ?>
<form class="help-search" method="get" action="<?= esc($helpBase . '/search', 'attr') ?>">
    <input type="search" name="q" placeholder="Search articles, for example attendance device offline" maxlength="200">
    <button class="btn btn-primary" type="submit">Search</button>
</form>
<div id="csPortalHelpHome"><?php if ($csPortalJson !== ''): ?><div class="help-empty">Loading Help Center...</div><?php else: ?>
<h2 style="margin:0 0 10px;font-size:16px">Categories</h2>
<?php if (empty($categories)): ?>
    <div class="help-empty">No published Help Center categories yet.</div>
<?php else: ?>
<div class="help-grid">
    <?php foreach ($categories as $category): ?>
        <a class="help-tile" href="<?= esc($helpBase . '/category/' . rawurlencode($category['slug']), 'attr') ?>">
            <strong><?= esc($category['name']) ?></strong>
            <span><?= (int) $category['article_count'] ?> article<?= (int) $category['article_count'] === 1 ? '' : 's' ?></span>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="help-cols">
    <div>
        <h2 style="margin:0 0 10px;font-size:16px">Popular</h2>
        <div class="help-list">
            <?php if (empty($popular)): ?>
                <div class="help-empty">No article views yet.</div>
            <?php else: foreach ($popular as $row): ?>
                <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>">
                    <?= esc($row['title']) ?>
                    <div><em><?= (int) $row['view_count'] ?> views</em></div>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div>
        <h2 style="margin:0 0 10px;font-size:16px">Recently updated</h2>
        <div class="help-list">
            <?php if (empty($recent)): ?>
                <div class="help-empty">No published articles yet.</div>
            <?php else: foreach ($recent as $row): ?>
                <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>">
                    <?= esc($row['title']) ?>
                    <div><em><?= esc(!empty($row['updated_at']) ? $row['updated_at'] : '') ?></em></div>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?php if (!empty($featured)): ?>
    <h2 style="margin:22px 0 10px;font-size:16px">Featured</h2>
    <div class="help-list">
        <?php foreach ($featured as $row): ?>
            <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>"><?= esc($row['title']) ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php endif; endif; ?>

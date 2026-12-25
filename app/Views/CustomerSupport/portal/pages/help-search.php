<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$query = isset($helpQuery) ? (string) $helpQuery : '';
$search = isset($helpSearch) && is_array($helpSearch) ? $helpSearch : array();
$rows = isset($search['rows']) && is_array($search['rows']) ? $search['rows'] : array();
$total = isset($search['total']) ? (int) $search['total'] : 0;
$page = isset($search['page']) ? (int) $search['page'] : 1;
$totalPages = isset($search['total_pages']) ? (int) $search['total_pages'] : 0;
$helpBase = site_url('customer-support/portal/help');
?>
<style>
.help-search{display:flex;gap:8px;margin-bottom:18px}
.help-search input{flex:1;padding:12px 14px;border:1px solid var(--line);border-radius:12px;font-size:15px}
.help-item{display:block;padding:14px;border:1px solid var(--line);border-radius:12px;background:#fff;text-decoration:none;color:inherit;margin-bottom:8px}
.help-item:hover{border-color:#c7d2fe}
.help-item p{margin:6px 0 0;color:var(--muted)}
.help-empty{padding:18px;color:var(--muted)}
.help-pager{display:flex;gap:8px;margin-top:14px}
</style>
<div class="page-head">
    <div>
        <h1>Search Help Center</h1>
        <p><a href="<?= esc($helpBase, 'attr') ?>">Back to Help Center</a></p>
    </div>
</div>
<form class="help-search" method="get" action="<?= esc($helpBase . '/search', 'attr') ?>">
    <input type="search" name="q" value="<?= esc($query) ?>" placeholder="Search published articles" maxlength="200">
    <button class="btn btn-primary" type="submit">Search</button>
</form>
<div id="csPortalHelpSearch"><?php if ($csPortalJson !== ''): ?><div class="help-empty">Loading search...</div><?php elseif ($query === ''): ?>
    <div class="help-empty">Enter a search term to find published articles.</div>
<?php elseif ($total === 0): ?>
    <div class="help-empty">No published articles matched “<?= esc($query) ?>”. This search was recorded so we can improve the Help Center.</div>
<?php else: ?>
    <p style="color:var(--muted);margin:0 0 12px"><?= (int) $total ?> result<?= $total === 1 ? '' : 's' ?></p>
    <?php foreach ($rows as $row): ?>
        <a class="help-item" href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>">
            <strong><?= esc($row['title']) ?></strong>
            <?php if (!empty($row['excerpt'])): ?><p><?= esc($row['excerpt']) ?></p><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <?php if ($totalPages > 1): ?>
        <div class="help-pager">
            <?php if ($page > 1): ?>
                <a class="btn btn-light" href="<?= esc($helpBase . '/search?' . http_build_query(array('q' => $query, 'page' => $page - 1)), 'attr') ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-light" href="<?= esc($helpBase . '/search?' . http_build_query(array('q' => $query, 'page' => $page + 1)), 'attr') ?>">Next</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?></div>

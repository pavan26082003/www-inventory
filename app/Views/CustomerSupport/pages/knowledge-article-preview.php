<?php
$article = isset($kbArticle) && is_array($kbArticle) ? $kbArticle : array();
$tags = isset($kbArticleTags) && is_array($kbArticleTags) ? $kbArticleTags : array();
$productsMap = isset($kbArticleProducts) && is_array($kbArticleProducts) ? $kbArticleProducts : array();
$articleId = isset($article['id']) ? (int) $article['id'] : 0;
$products = isset($productsMap[$articleId]) ? $productsMap[$articleId] : array();
$related = isset($kbArticleRelated) && is_array($kbArticleRelated) ? $kbArticleRelated : array();
$canShare = !empty($kbCanShare);
$ticketNumber = isset($kbPreviewTicket) ? (string) $kbPreviewTicket : '';
$sanitizer = new \App\Services\CustomerSupport\KnowledgeContentSanitizer();
$content = $sanitizer->sanitize(isset($article['content']) ? $article['content'] : '');
$can = isset($kbPermissions) && is_array($kbPermissions) ? $kbPermissions : array();
$csKbPreviewJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csKbPreviewJson !== '') {
    $csKbAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csKbPerms = isset($csKbAuth['permissions']) && is_array($csKbAuth['permissions']) ? $csKbAuth['permissions'] : array();
    $csKbAll = !empty($csKbAuth['compatibility_mode']) || !empty($csKbPerms['__all__']);
    $can = array('edit' => $csKbAll || !empty($csKbPerms['kb.edit']));
}
?>
<style>
.cs-kb-wrap{max-width:900px}
.cs-kb-title{margin:0 0 8px;font-size:1.45rem}
.cs-kb-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:18px;margin-bottom:14px}
.cs-kb-meta{color:var(--cs-text-muted);font-size:.86rem;margin-bottom:12px}
.cs-kb-chip{display:inline-block;padding:2px 8px;border-radius:999px;background:var(--cs-brand-soft-2);font-size:.74rem;margin-right:4px}
.cs-kb-body{line-height:1.65}
.cs-kb-body pre{background:#0f172a;color:#e2e8f0;padding:12px;border-radius:10px;overflow:auto}
.cs-kb-btn{display:inline-block;border:0;border-radius:12px;padding:9px 12px;background:var(--cs-brand);color:#fff;text-decoration:none;font-weight:600}
.cs-kb-btn.ghost{background:var(--cs-surface);border:1px solid #cbd5e1;color:#334155}
.cs-kb-alert{padding:10px 12px;border-radius:12px;margin-bottom:12px;background:var(--cs-brand-soft);color:var(--cs-brand-deep)}
</style>
<div class="cs-kb-wrap">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <div>
            <h1 class="cs-kb-title" id="csKbPreviewTitle"><?= $csKbPreviewJson !== '' ? 'Loading article...' : esc(isset($article['title']) ? $article['title'] : 'Article') ?></h1>
            <div class="cs-kb-meta">
                <span class="cs-kb-chip"><?= esc(isset($article['status']) ? $article['status'] : '') ?></span>
                <span class="cs-kb-chip"><?= esc(isset($article['visibility']) ? $article['visibility'] : '') ?></span>
                <?php if (!empty($article['category_name'])): ?><?= esc($article['category_name']) ?><?php endif; ?>
                <?php if (!empty($article['section_name'])): ?> · <?= esc($article['section_name']) ?><?php endif; ?>
            </div>
        </div>
        <div>
            <a class="cs-kb-btn ghost" href="<?= site_url('customer-support/knowledge?tab=articles') ?>">Articles</a>
            <?php if (!empty($can['edit'])): ?>
                <a class="cs-kb-btn ghost" id="csKbPreviewEdit" href="<?= $csKbPreviewJson !== '' ? '#' : site_url('customer-support/knowledge/articles/' . $articleId . '/edit') ?>">Edit</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($ticketNumber === ''): ?>
        <div class="cs-kb-alert">This management preview does not count as an article view.</div>
    <?php else: ?>
        <div class="cs-kb-alert">Opened from ticket <?= esc($ticketNumber) ?>. This agent read is recorded with source TICKET.</div>
    <?php endif; ?>
    <?php if (!$canShare): ?>
        <div class="cs-kb-alert">This article cannot be inserted into a public customer reply.</div>
    <?php endif; ?>
    <div class="cs-kb-card">
        <?php if (!empty($article['summary'])): ?><p><?= esc($article['summary']) ?></p><?php endif; ?>
        <div class="cs-kb-body" id="csKbPreviewBody"><?= $csKbPreviewJson !== '' ? 'Loading article...' : $content ?></div>
        <?php if (!empty($tags) || !empty($products)): ?>
            <div class="cs-kb-meta" style="margin-top:16px">
                <?php foreach ($tags as $tag): ?><span class="cs-kb-chip"><?= esc($tag['name']) ?></span><?php endforeach; ?>
                <?php foreach ($products as $product): ?><span class="cs-kb-chip"><?= esc($product['name']) ?></span><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php if (!empty($related)): ?>
        <div class="cs-kb-card">
            <strong>Related</strong>
            <?php foreach ($related as $row): ?>
                <div><a href="<?= site_url('customer-support/knowledge/articles/' . (int) $row['id'] . '/preview') ?>"><?= esc($row['title']) ?></a></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($csKbPreviewJson !== ''): ?>
<script>
(function () {
    fetch(<?= json_encode($csKbPreviewJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            var title = document.getElementById('csKbPreviewTitle');
            var body = document.getElementById('csKbPreviewBody');
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                if (title) title.textContent = 'Article unavailable';
                if (body) body.textContent = (result.body && result.body.message) ? result.body.message : 'Unable to load this article.';
                return;
            }
            var article = result.body.data.kbArticle || {};
            if (title) title.textContent = article.title || 'Article';
            if (body) body.innerHTML = article.content || '';
            var edit = document.getElementById('csKbPreviewEdit');
            if (edit && article.id) edit.href = <?= json_encode(site_url('customer-support/knowledge/articles')) ?> + '/' + article.id + '/edit';
        })
        .catch(function () {
            var title = document.getElementById('csKbPreviewTitle');
            var body = document.getElementById('csKbPreviewBody');
            if (title) title.textContent = 'Article unavailable';
            if (body) body.textContent = 'Unable to load this article.';
        });
})();
</script>
<?php endif; ?>

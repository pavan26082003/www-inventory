<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$article = isset($helpArticle) && is_array($helpArticle) ? $helpArticle : null;
$related = isset($helpRelated) && is_array($helpRelated) ? $helpRelated : array();
$tags = isset($helpTags) && is_array($helpTags) ? $helpTags : array();
$products = isset($helpProducts) && is_array($helpProducts) ? $helpProducts : array();
$vote = isset($helpVote) && is_array($helpVote) ? $helpVote : null;
$unavailable = !empty($helpUnavailable) || !$article;
$helpBase = site_url('customer-support/portal/help');
$createTicketUrl = site_url('customer-support/portal/tickets/create');
$currentVote = $vote && array_key_exists('is_helpful', $vote) ? (int) $vote['is_helpful'] : null;

$categoryName = ($article && !empty($article['category_name'])) ? (string) $article['category_name'] : '';
$categorySlug = ($article && !empty($article['category_slug'])) ? (string) $article['category_slug'] : '';
$sectionName = ($article && !empty($article['section_name'])) ? (string) $article['section_name'] : '';
$sectionSlug = ($article && !empty($article['section_slug'])) ? (string) $article['section_slug'] : '';
$updatedRaw = '';
if ($article) {
    if (!empty($article['updated_at'])) {
        $updatedRaw = (string) $article['updated_at'];
    } elseif (!empty($article['published_at'])) {
        $updatedRaw = (string) $article['published_at'];
    }
}
$updatedLabel = '';
if ($updatedRaw !== '') {
    $ts = strtotime($updatedRaw);
    if ($ts !== false) {
        $updatedLabel = date('M j, Y', $ts);
    }
}
?>
<style>
.help-article-layout{max-width:860px;margin:0 auto}
.help-crumb{display:flex;flex-wrap:wrap;align-items:center;gap:6px;color:var(--muted);font-size:13px;margin-bottom:18px}
.help-crumb a{color:var(--brand);text-decoration:none;font-weight:600}
.help-crumb a:hover{text-decoration:underline}
.help-crumb .sep{color:#c0c7d4}
.help-article-head{margin-bottom:18px}
.help-article-head h1{margin:0 0 8px;font-size:clamp(1.55rem,2.4vw,2rem);letter-spacing:-.02em;line-height:1.25;color:var(--ink)}
.help-article-summary{margin:0;color:var(--muted);font-size:15px;line-height:1.55;max-width:42rem}
.help-article-meta{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:14px}
.help-chip{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;background:var(--soft);color:#2c49ae;font-size:12px;font-weight:700}
.help-chip-muted{background:#f3f4f6;color:var(--cs-text-muted)}
.help-updated{color:var(--muted);font-size:12px;font-weight:600}
.help-article-surface{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);padding:28px 30px;margin-bottom:18px}
.help-prose{color:#1f2937;font-size:15.5px;line-height:1.75;font-family:Inter,Segoe UI,system-ui,-apple-system,sans-serif}
.help-prose > *:first-child{margin-top:0}
.help-prose > *:last-child{margin-bottom:0}
.help-prose p{margin:0 0 1em}
.help-prose h2{margin:1.5em 0 .55em;font-size:1.25rem;line-height:1.3;letter-spacing:-.01em;color:var(--ink);font-weight:750}
.help-prose h3{margin:1.35em 0 .45em;font-size:1.08rem;line-height:1.35;color:var(--ink);font-weight:700}
.help-prose h4{margin:1.2em 0 .4em;font-size:1rem;color:var(--ink);font-weight:700}
.help-prose ul,.help-prose ol{margin:0 0 1.1em;padding-left:1.35em}
.help-prose li{margin:.35em 0}
.help-prose li::marker{color:var(--cs-text-muted)}
.help-prose a{color:var(--brand);font-weight:600;text-decoration:underline;text-underline-offset:2px}
.help-prose a:hover{color:#2847b7}
.help-prose blockquote{margin:1.1em 0;padding:10px 14px;border-left:3px solid #c7d2fe;background:#f8fafc;color:#475569;border-radius:0 8px 8px 0}
.help-prose hr{border:0;border-top:1px solid var(--line);margin:1.5em 0}
.help-prose strong,.help-prose b{font-weight:700;color:var(--ink)}
.help-prose em,.help-prose i{font-style:italic}
.help-prose img{max-width:100%;height:auto;border-radius:8px;border:1px solid var(--line)}
.help-prose table{width:100%;border-collapse:collapse;margin:1em 0;font-size:14px}
.help-prose th,.help-prose td{border:1px solid var(--line);padding:8px 10px;text-align:left}
.help-prose th{background:#f8fafc;font-weight:700}
.help-prose code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.9em;background:#f1f5f9;color:#0f172a;padding:.12em .38em;border-radius:5px;border:1px solid #e2e8f0}
.help-prose pre{margin:1.1em 0;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;overflow:auto}
.help-prose pre code{background:transparent;border:0;padding:0;font-size:13px;color:#0f172a;display:block;white-space:pre}
.help-feedback-card,.help-support-card,.help-related-card{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);padding:18px 20px;margin-bottom:14px}
.help-feedback-card h2,.help-support-card h2,.help-related-card h2{margin:0 0 6px;font-size:15px;letter-spacing:-.01em}
.help-feedback-card p,.help-support-card p{margin:0;color:var(--muted);font-size:13px;line-height:1.5}
.help-vote-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.help-vote-actions .btn{min-width:96px}
.help-vote-note{margin-top:12px;color:var(--ok);font-size:13px;font-weight:600}
.help-support-card .btn{margin-top:14px}
.help-related-list{display:grid;gap:6px;margin-top:10px}
.help-related-list a{display:block;padding:10px 12px;border:1px solid var(--line);border-radius:10px;text-decoration:none;color:var(--ink);font-weight:600;font-size:13.5px}
.help-related-list a:hover{border-color:#c7d2fe;background:var(--soft);color:#2847b7}
.help-empty-state{background:#fff;border:1px solid var(--line);border-radius:12px;padding:28px;text-align:center}
@media(max-width:900px){
    .help-article-surface{padding:20px 16px}
    .help-support-card .btn{display:flex;width:100%}
    .help-vote-actions .btn{flex:1 1 auto}
}
</style>

<div class="help-article-layout" id="csPortalHelpArticle">
<?php if ($csPortalJson !== ''): ?>
    <div class="help-empty-state"><h1 style="margin:0 0 8px;font-size:1.4rem">Loading article...</h1></div>
<?php elseif ($unavailable): ?>
<?php if ($unavailable): ?>
    <div class="help-crumb">
        <a href="<?= esc($helpBase, 'attr') ?>">Help Center</a>
    </div>
    <div class="help-empty-state">
        <h1 style="margin:0 0 8px;font-size:1.4rem">Article unavailable</h1>
        <p style="margin:0;color:var(--muted)">This article is not available in the Help Center.</p>
        <div style="margin-top:16px">
            <a class="btn btn-light" href="<?= esc($helpBase, 'attr') ?>">Back to Help Center</a>
        </div>
    </div>
<?php else: ?>
    <nav class="help-crumb" aria-label="Help Center breadcrumb">
        <a href="<?= esc($helpBase, 'attr') ?>">Help Center</a>
        <?php if ($categoryName !== '' && $categorySlug !== ''): ?>
            <span class="sep" aria-hidden="true">/</span>
            <a href="<?= esc($helpBase . '/category/' . rawurlencode($categorySlug), 'attr') ?>"><?= esc($categoryName) ?></a>
        <?php endif; ?>
        <?php if ($sectionName !== '' && $sectionSlug !== ''): ?>
            <span class="sep" aria-hidden="true">/</span>
            <a href="<?= esc($helpBase . '/section/' . rawurlencode($sectionSlug), 'attr') ?>"><?= esc($sectionName) ?></a>
        <?php endif; ?>
    </nav>

    <header class="help-article-head">
        <h1><?= esc($article['title']) ?></h1>
        <?php if (!empty($article['summary'])): ?>
            <p class="help-article-summary"><?= esc($article['summary']) ?></p>
        <?php endif; ?>
        <div class="help-article-meta">
            <?php if ($categoryName !== ''): ?>
                <span class="help-chip"><?= esc($categoryName) ?></span>
            <?php endif; ?>
            <?php if ($sectionName !== ''): ?>
                <span class="help-chip"><?= esc($sectionName) ?></span>
            <?php endif; ?>
            <?php foreach ($products as $product): ?>
                <?php $productName = isset($product['name']) ? trim((string) $product['name']) : ''; ?>
                <?php if ($productName !== ''): ?>
                    <span class="help-chip help-chip-muted"><?= esc($productName) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($updatedLabel !== ''): ?>
                <span class="help-updated">Updated <?= esc($updatedLabel) ?></span>
            <?php endif; ?>
        </div>
    </header>

    <article class="help-article-surface">
        <div class="help-prose">
            <?= isset($article['content_html']) ? $article['content_html'] : '' ?>
        </div>
    </article>

    <section class="help-feedback-card" aria-label="Article feedback">
        <h2>Was this article helpful?</h2>
        <?php if ($currentVote !== null): ?>
            <p class="help-vote-note">
                <?= $currentVote === 1 ? 'Thanks for your feedback. You voted Yes.' : 'Thanks for your feedback. You voted No.' ?>
            </p>
        <?php else: ?>
            <p>Your feedback helps us improve these guides.</p>
        <?php endif; ?>
        <form class="help-vote-actions" method="post" action="<?= esc($helpBase . '/article/' . rawurlencode($article['slug']) . '/feedback', 'attr') ?>">
            <?= csrf_field() ?>
            <button class="btn <?= $currentVote === 1 ? 'btn-primary' : 'btn-light' ?>" type="submit" name="vote" value="yes">👍 Yes</button>
            <button class="btn <?= $currentVote === 0 ? 'btn-primary' : 'btn-light' ?>" type="submit" name="vote" value="no">👎 No</button>
        </form>
    </section>

    <section class="help-support-card" aria-label="Need more help">
        <h2>Still need help?</h2>
        <p>If this guide did not solve your issue, our support team can help.</p>
        <a class="btn btn-primary" href="<?= esc($createTicketUrl, 'attr') ?>">Create Support Ticket</a>
    </section>

    <?php if (!empty($related)): ?>
        <section class="help-related-card" aria-label="Related articles">
            <h2>Related articles</h2>
            <div class="help-related-list">
                <?php foreach ($related as $row): ?>
                    <a href="<?= esc($helpBase . '/article/' . rawurlencode($row['slug']), 'attr') ?>"><?= esc($row['title']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</div>

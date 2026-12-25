<?php
/**
 * Build 14 Knowledge Base - internal management page.
 *
 * Tabs: Overview, Articles, Categories, Sections, Analytics.
 * Every figure shown here comes from stored Build 14 activity; nothing is
 * estimated. Actions are rendered only when the role allows them, and the
 * controller checks the same permission again on submit.
 */

$ready = isset($kbReady) ? (bool) $kbReady : false;
$tab = isset($kbTab) ? (string) $kbTab : 'overview';
$can = isset($kbPermissions) && is_array($kbPermissions) ? $kbPermissions : array();
$filters = isset($kbFilters) && is_array($kbFilters) ? $kbFilters : array();
$articles = isset($kbArticles) && is_array($kbArticles) ? $kbArticles : array();
$categories = isset($kbCategories) && is_array($kbCategories) ? $kbCategories : array();
$sections = isset($kbSections) && is_array($kbSections) ? $kbSections : array();
$categoryCounts = isset($kbCategoryCounts) && is_array($kbCategoryCounts) ? $kbCategoryCounts : array();
$sectionCounts = isset($kbSectionCounts) && is_array($kbSectionCounts) ? $kbSectionCounts : array();
$products = isset($kbProducts) && is_array($kbProducts) ? $kbProducts : array();
$authors = isset($kbAuthors) && is_array($kbAuthors) ? $kbAuthors : array();
$overview = isset($kbOverview) && is_array($kbOverview) ? $kbOverview : array();
$overviewLists = isset($kbOverviewLists) && is_array($kbOverviewLists) ? $kbOverviewLists : array();
$analytics = isset($kbAnalytics) && is_array($kbAnalytics) ? $kbAnalytics : array();
$statuses = isset($kbStatuses) && is_array($kbStatuses) ? $kbStatuses : array();
$visibilities = isset($kbVisibilities) && is_array($kbVisibilities) ? $kbVisibilities : array();

$success = isset($customer_support_success) ? $customer_support_success : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error) ? $customer_support_error : session()->getFlashdata('customer_support_error');

$csKbJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csKbJson !== '') {
    $csKbAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csKbPerms = isset($csKbAuth['permissions']) && is_array($csKbAuth['permissions']) ? $csKbAuth['permissions'] : array();
    $csKbAll = !empty($csKbAuth['compatibility_mode']) || !empty($csKbPerms['__all__']);
    $can = array(
        'view' => $csKbAll || !empty($csKbPerms['kb.view']),
        'create' => $csKbAll || !empty($csKbPerms['kb.create']),
        'edit' => $csKbAll || !empty($csKbPerms['kb.edit']),
        'review' => $csKbAll || !empty($csKbPerms['kb.review']),
        'publish' => $csKbAll || !empty($csKbPerms['kb.publish']),
        'archive' => $csKbAll || !empty($csKbPerms['kb.archive']),
        'manage_categories' => $csKbAll || !empty($csKbPerms['kb.manage_categories']),
        'analytics' => $csKbAll || !empty($csKbPerms['kb.analytics'])
    );
    $csKbQuery = parse_url($csKbJson, PHP_URL_QUERY);
    $csKbParams = array();
    if (is_string($csKbQuery)) {
        parse_str($csKbQuery, $csKbParams);
    }
    if (isset($csKbParams['tab']) && in_array($csKbParams['tab'], array('overview', 'articles', 'categories', 'sections', 'analytics'), true)) {
        $tab = $csKbParams['tab'];
    }
}
$allow = function ($key) use ($can) {
    return !empty($can[$key]);
};

$rows = isset($articles['rows']) && is_array($articles['rows']) ? $articles['rows'] : array();
$listPage = isset($articles['page']) ? (int) $articles['page'] : 1;
$listPerPage = isset($articles['per_page']) ? (int) $articles['per_page'] : 25;
$listTotal = isset($articles['total']) ? (int) $articles['total'] : 0;
$listTotalPages = isset($articles['total_pages']) ? (int) $articles['total_pages'] : 0;

$tabs = array(
    'overview' => 'Overview',
    'articles' => 'Articles',
    'categories' => 'Categories',
    'sections' => 'Sections',
    'analytics' => 'Analytics'
);

$num = function ($value) use ($csKbJson) {
    if ($csKbJson !== '') {
        return '...';
    }
    return number_format((int) $value);
};

$metric = function ($key, $default = 0) use ($overview) {
    return isset($overview[$key]) ? $overview[$key] : $default;
};

$statusLabels = array(
    'DRAFT' => 'Draft',
    'IN_REVIEW' => 'In Review',
    'PUBLISHED' => 'Published',
    'ARCHIVED' => 'Archived'
);

$statusChip = function ($status) {
    switch ((string) $status) {
        case 'PUBLISHED':
            return 'ok';
        case 'IN_REVIEW':
            return 'warn';
        case 'ARCHIVED':
            return 'muted';
        default:
            return 'done';
    }
};

/* Article list links keep the current filters. */
$listUrl = function (array $overrides = array()) use ($filters, $listPerPage) {
    $query = array('tab' => 'articles');

    foreach ($filters as $key => $value) {
        if ($value !== '' && $value !== 0 && $value !== null) {
            $query[$key] = $value;
        }
    }

    $query['per_page'] = $listPerPage;
    $query = array_merge($query, $overrides);

    return site_url('customer-support/knowledge?' . http_build_query($query));
};

$tabUrl = function ($key) {
    return site_url('customer-support/knowledge?tab=' . $key);
};

$sectionsByCategory = array();

foreach ($sections as $sectionRow) {
    $sectionsByCategory[(int) $sectionRow['category_id']][] = $sectionRow;
}
?>
<style>
.cs-kb-wrap{max-width:1220px}
.cs-kb-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap}
.cs-kb-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-kb-sub{color:var(--cs-text-muted);font-size:.92rem;margin-top:4px;max-width:760px;line-height:1.5}
.cs-kb-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.cs-kb-tab{display:inline-block;padding:8px 12px;border-radius:999px;background:#dfe5ee;color:#334155;text-decoration:none;font-size:.86rem;font-weight:600}
.cs-kb-tab.active{background:var(--cs-brand);color:#fff}
.cs-kb-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-kb-card h2{margin:0 0 12px;font-size:1.05rem;color:var(--cs-text)}
.cs-kb-grid{display:grid;grid-template-columns:1.3fr .9fr;gap:14px}
@media (max-width:1040px){.cs-kb-grid{grid-template-columns:1fr}}
.cs-kb-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.cs-kb-kpi{border:1px solid #dfe5ee;border-radius:14px;padding:12px 14px;background:#f8fafc}
.cs-kb-kpi span{display:block;font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;color:var(--cs-text-muted)}
.cs-kb-kpi strong{display:block;font-size:1.5rem;color:var(--cs-text);margin-top:4px}
.cs-kb-table{width:100%;border-collapse:collapse;font-size:.88rem}
.cs-kb-table th,.cs-kb-table td{padding:10px 8px;border-bottom:1px solid #dfe5ee;text-align:left;vertical-align:top}
.cs-kb-table th{color:var(--cs-text-muted);font-size:.76rem;text-transform:uppercase;letter-spacing:.04em}
.cs-kb-table-wrap{overflow-x:auto}
.cs-kb-field{margin-bottom:10px}
.cs-kb-field label{display:block;font-size:.82rem;color:var(--cs-text-muted);margin-bottom:4px}
.cs-kb-field input,.cs-kb-field select,.cs-kb-field textarea{width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:12px;font:inherit;background:var(--cs-surface)}
.cs-kb-field textarea{min-height:70px;resize:vertical}
.cs-kb-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.cs-kb-btn{display:inline-block;border:0;border-radius:12px;padding:9px 12px;background:var(--cs-brand);color:#fff;font-weight:600;cursor:pointer;text-decoration:none;font:inherit}
.cs-kb-btn.secondary{background:#dfe5ee;color:var(--cs-text)}
.cs-kb-btn.ghost{background:var(--cs-surface);border:1px solid #cbd5e1;color:#334155}
.cs-kb-btn.small{padding:6px 9px;font-size:.8rem;border-radius:10px}
.cs-kb-alert{padding:10px 12px;border-radius:12px;margin-bottom:12px;font-size:.9rem}
.cs-kb-alert.ok{background:#ecfdf5;color:#065f46}
.cs-kb-alert.err{background:#fef2f2;color:#991b1b}
.cs-kb-alert.info{background:var(--cs-brand-soft);color:var(--cs-brand-deep)}
.cs-kb-help{font-size:.82rem;color:var(--cs-text-muted);line-height:1.55}
.cs-kb-chip{display:inline-block;padding:2px 8px;border-radius:999px;background:#dfe5ee;font-size:.74rem;color:#334155}
.cs-kb-chip.ok{background:#dcfce7;color:#166534}
.cs-kb-chip.warn{background:#fef3c7;color:#92400e}
.cs-kb-chip.bad{background:#fee2e2;color:#991b1b}
.cs-kb-chip.done{background:var(--cs-brand-soft-2);color:var(--cs-brand-deep)}
.cs-kb-chip.muted{background:#dfe5ee;color:#475569}
.cs-kb-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end}
.cs-kb-actions{display:flex;gap:6px;flex-wrap:wrap}
.cs-kb-actions form{display:inline}
.cs-kb-pager{display:flex;gap:8px;align-items:center;margin-top:12px;flex-wrap:wrap}
.cs-kb-pager a{padding:6px 10px;border-radius:10px;background:#dfe5ee;color:#334155;text-decoration:none;font-size:.82rem;font-weight:600}
.cs-kb-pager span{font-size:.82rem;color:var(--cs-text-muted)}
.cs-kb-title-cell strong{display:block;color:var(--cs-text)}
.cs-kb-title-cell small{color:var(--cs-text-muted)}
.cs-kb-empty{padding:14px;color:var(--cs-text-muted);font-size:.9rem}
</style>

<div class="cs-kb-wrap">

    <div class="cs-kb-head">
        <div>
            <h1 class="cs-kb-title">Knowledge Base</h1>
            <div class="cs-kb-sub">
                One article source for agents and the customer Help Center. Public
                published articles appear in the Help Center; internal articles stay
                with the support team and can still be suggested on tickets.
            </div>
        </div>
        <div class="cs-kb-actions">
            <a class="cs-kb-btn ghost" href="<?= site_url('customer-support/portal/help') ?>" target="_blank" rel="noopener">Open Help Center</a>
            <?php if ($allow('create') && $ready): ?>
                <a class="cs-kb-btn" href="<?= site_url('customer-support/knowledge/articles/create') ?>">New Article</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="cs-kb-alert ok"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="cs-kb-alert err"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if (!$ready): ?>
        <div class="cs-kb-alert info">
            Knowledge Base tables are not installed yet. Run
            <code>app/Database/Migrations/build_14_knowledge_base.sql</code>
            against the <code>customer_support</code> database. Every other Customer
            Support feature keeps working until then.
        </div>
    <?php endif; ?>

    <div class="cs-kb-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <?php
            if ($key === 'analytics' && !$allow('analytics')) {
                continue;
            }

            if (
                ($key === 'categories' || $key === 'sections')
                && !$allow('manage_categories')
                && !$allow('edit')
            ) {
                continue;
            }
            ?>
            <a class="cs-kb-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= $tabUrl($key) ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'overview'): ?>

        <div class="cs-kb-card">
            <h2>Knowledge Base Position</h2>
            <div class="cs-kb-kpis">
                <div class="cs-kb-kpi"><span>Published</span><strong><?= $num($metric('published')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Drafts</span><strong><?= $num($metric('drafts')) ?></strong></div>
                <div class="cs-kb-kpi"><span>In Review</span><strong><?= $num($metric('in_review')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Public</span><strong><?= $num($metric('public_articles')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Internal</span><strong><?= $num($metric('internal_articles')) ?></strong></div>
            </div>
            <div class="cs-kb-kpis" style="margin-top:12px">
                <div class="cs-kb-kpi"><span>Article Views</span><strong><?= $num($metric('total_views')) ?></strong></div>
                <div class="cs-kb-kpi">
                    <span>Helpful Rate</span>
                    <strong><?= esc((string) $metric('helpful_percent', 0)) ?>%</strong>
                </div>
                <div class="cs-kb-kpi"><span>Searches</span><strong><?= $num($metric('searches')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Zero-Result</span><strong><?= $num($metric('zero_result_searches')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Used On Tickets</span><strong><?= $num($metric('agent_usage')) ?></strong></div>
            </div>
            <div class="cs-kb-help" style="margin-top:14px">
                Helpful rate is calculated from real customer votes
                (<?= $num($metric('helpful_votes')) ?> helpful,
                <?= $num($metric('not_helpful_votes')) ?> not helpful). Article views
                exclude internal management previews, and agent reads are recorded
                separately from Help Center reads.
            </div>
        </div>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Recently Updated</h2>
                <?php $recent = isset($overviewLists['recent']) && is_array($overviewLists['recent']) ? $overviewLists['recent'] : array(); ?>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbRecent" class="cs-kb-empty">Loading articles...</div>
                <?php elseif (empty($recent)): ?>
                    <div class="cs-kb-empty">No articles yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Article</th><th>Status</th><th>Updated</th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td class="cs-kb-title-cell">
                                    <strong><?= esc($row['title']) ?></strong>
                                    <small>
                                        <?= esc(!empty($row['category_name']) ? $row['category_name'] : 'Uncategorised') ?>
                                        <?php if (!empty($row['section_name'])): ?>
                                            &middot; <?= esc($row['section_name']) ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="cs-kb-chip <?= esc($statusChip($row['status'])) ?>">
                                        <?= esc(isset($statusLabels[$row['status']]) ? $statusLabels[$row['status']] : $row['status']) ?>
                                    </span>
                                    <?php if ((string) $row['visibility'] === 'INTERNAL'): ?>
                                        <span class="cs-kb-chip bad">Internal</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) $row['updated_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="cs-kb-card">
                <h2>Most Viewed</h2>
                <?php $mostViewed = isset($overviewLists['most_viewed']) && is_array($overviewLists['most_viewed']) ? $overviewLists['most_viewed'] : array(); ?>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbMostViewed" class="cs-kb-empty">Loading articles...</div>
                <?php elseif (empty($mostViewed)): ?>
                    <div class="cs-kb-empty">No article views recorded yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Article</th><th>Views</th><th>Helpful</th></tr></thead>
                        <tbody>
                        <?php foreach ($mostViewed as $row): ?>
                            <tr>
                                <td><?= esc($row['title']) ?></td>
                                <td><?= $num($row['view_count']) ?></td>
                                <td><?= $num($row['helpful_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'articles'): ?>

        <div class="cs-kb-card">
            <h2>Filter Articles</h2>
            <form method="get" action="<?= site_url('customer-support/knowledge') ?>">
                <input type="hidden" name="tab" value="articles">
                <div class="cs-kb-filters">
                    <div class="cs-kb-field">
                        <label for="kbSearch">Search</label>
                        <input id="kbSearch" type="text" name="search" value="<?= esc(isset($filters['search']) ? $filters['search'] : '') ?>" placeholder="Title, summary or slug">
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbStatus">Status</label>
                        <select id="kbStatus" name="status">
                            <option value="">All statuses</option>
                            <?php foreach ($statuses as $statusOption): ?>
                                <option value="<?= esc($statusOption) ?>" <?= (isset($filters['status']) && $filters['status'] === $statusOption) ? 'selected' : '' ?>>
                                    <?= esc(isset($statusLabels[$statusOption]) ? $statusLabels[$statusOption] : $statusOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbVisibility">Visibility</label>
                        <select id="kbVisibility" name="visibility">
                            <option value="">All visibility</option>
                            <?php foreach ($visibilities as $visibilityOption): ?>
                                <option value="<?= esc($visibilityOption) ?>" <?= (isset($filters['visibility']) && $filters['visibility'] === $visibilityOption) ? 'selected' : '' ?>>
                                    <?= esc(ucfirst(strtolower($visibilityOption))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbCategory">Category</label>
                        <select id="kbCategory" name="category_id">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $categoryRow): ?>
                                <option value="<?= (int) $categoryRow['id'] ?>" <?= (isset($filters['category_id']) && (int) $filters['category_id'] === (int) $categoryRow['id']) ? 'selected' : '' ?>>
                                    <?= esc($categoryRow['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbSection">Section</label>
                        <select id="kbSection" name="section_id">
                            <option value="">All sections</option>
                            <?php foreach ($sections as $sectionRow): ?>
                                <option value="<?= (int) $sectionRow['id'] ?>" <?= (isset($filters['section_id']) && (int) $filters['section_id'] === (int) $sectionRow['id']) ? 'selected' : '' ?>>
                                    <?= esc((!empty($sectionRow['category_name']) ? $sectionRow['category_name'] . ' / ' : '') . $sectionRow['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbProduct">Product</label>
                        <select id="kbProduct" name="product_id">
                            <option value="">All products</option>
                            <?php foreach ($products as $productRow): ?>
                                <option value="<?= (int) $productRow['id'] ?>" <?= (isset($filters['product_id']) && (int) $filters['product_id'] === (int) $productRow['id']) ? 'selected' : '' ?>>
                                    <?= esc($productRow['product_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbAuthor">Author</label>
                        <select id="kbAuthor" name="author_id">
                            <option value="">All authors</option>
                            <?php foreach ($authors as $authorRow): ?>
                                <option value="<?= esc($authorRow['id']) ?>" <?= (isset($filters['author_id']) && (string) $filters['author_id'] === (string) $authorRow['id']) ? 'selected' : '' ?>>
                                    <?= esc($authorRow['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label for="kbPerPage">Per page</label>
                        <select id="kbPerPage" name="per_page">
                            <?php foreach (array(10, 25, 50, 100) as $sizeOption): ?>
                                <option value="<?= $sizeOption ?>" <?= $listPerPage === $sizeOption ? 'selected' : '' ?>><?= $sizeOption ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-kb-field">
                        <label>&nbsp;</label>
                        <button class="cs-kb-btn" type="submit">Apply</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="cs-kb-card">
            <h2>Articles (<?= $num($listTotal) ?>)</h2>
            <div class="cs-kb-table-wrap">
                <table class="cs-kb-table" data-cs-module="knowledge" data-cs-server-page="1">
                    <thead>
                        <tr>
                            <th data-cs-col="title">Title</th>
                            <th data-cs-col="category">Category / Section</th>
                            <th data-cs-col="products">Products</th>
                            <th data-cs-col="visibility">Visibility</th>
                            <th data-cs-col="status">Status</th>
                            <th data-cs-col="updated">Updated</th>
                            <th data-cs-col="views">Views</th>
                            <th data-cs-lock="1">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csKbArticleRows">
                    <?php if ($csKbJson !== ''): ?>
                        <tr><td colspan="8" class="cs-kb-empty">Loading articles...</td></tr>
                    <?php elseif (empty($rows)): ?>
                        <tr><td colspan="8" class="cs-kb-empty">No articles match these filters.</td></tr>
                    <?php else: foreach ($rows as $row): ?>
                        <?php
                        $articleId = (int) $row['id'];
                        $status = (string) $row['status'];
                        $editUrl = site_url('customer-support/knowledge/articles/' . $articleId . '/edit');
                        $previewUrl = site_url('customer-support/knowledge/articles/' . $articleId . '/preview');
                        ?>
                        <tr>
                            <td class="cs-kb-title-cell">
                                <strong><?= esc($row['title']) ?></strong>
                                <small>
                                    v<?= (int) $row['version_number'] ?>
                                    <?php if (!empty($row['tags'])): ?>
                                        &middot;
                                        <?php $tagNames = array(); foreach ($row['tags'] as $tag) { $tagNames[] = $tag['name']; } ?>
                                        <?= esc(implode(', ', $tagNames)) ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <?= esc(!empty($row['category_name']) ? $row['category_name'] : 'Uncategorised') ?>
                                <?php if (!empty($row['section_name'])): ?>
                                    <br><small style="color:var(--cs-text-muted)"><?= esc($row['section_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (empty($row['products'])): ?>
                                    <span style="color:#94a3b8">-</span>
                                <?php else: foreach ($row['products'] as $product): ?>
                                    <span class="cs-kb-chip"><?= esc($product['name']) ?></span>
                                <?php endforeach; endif; ?>
                            </td>
                            <td>
                                <?php if ((string) $row['visibility'] === 'INTERNAL'): ?>
                                    <span class="cs-kb-chip bad">Internal</span>
                                <?php else: ?>
                                    <span class="cs-kb-chip ok">Public</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cs-kb-chip <?= esc($statusChip($status)) ?>">
                                    <?= esc(isset($statusLabels[$status]) ? $statusLabels[$status] : $status) ?>
                                </span>
                            </td>
                            <td><?= esc((string) $row['updated_at']) ?></td>
                            <td><?= $num($row['view_count']) ?></td>
                            <td>
                                <div class="cs-kb-actions">
                                    <?php if ($allow('edit') || $allow('create') || $allow('view')): ?>
                                        <a class="cs-kb-btn small secondary" href="<?= esc($editUrl, 'attr') ?>">Edit</a>
                                    <?php endif; ?>
                                    <a class="cs-kb-btn small ghost" href="<?= esc($previewUrl, 'attr') ?>">Preview</a>

                                    <?php if ($status === 'DRAFT' && $allow('review')): ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/knowledge/articles/' . $articleId . '/submit-review'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="cs-kb-btn small ghost" type="submit">Submit</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (($status === 'IN_REVIEW' || $status === 'ARCHIVED') && $allow('publish')): ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/knowledge/articles/' . $articleId . '/publish'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="cs-kb-btn small" type="submit">Publish</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'PUBLISHED' && $allow('archive')): ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/knowledge/articles/' . $articleId . '/archive'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="cs-kb-btn small ghost" type="submit">Archive</button>
                                        </form>
                                    <?php endif; ?>

                                    <a class="cs-kb-btn small ghost" href="<?= esc($editUrl . '#kbHistory', 'attr') ?>">History</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($listTotalPages > 1): ?>
                <div class="cs-kb-pager">
                    <?php if ($listPage > 1): ?>
                        <a href="<?= esc($listUrl(array('page' => $listPage - 1)), 'attr') ?>">Previous</a>
                    <?php endif; ?>
                    <span>Page <?= $listPage ?> of <?= $listTotalPages ?> &middot; <?= $num($listTotal) ?> articles</span>
                    <?php if ($listPage < $listTotalPages): ?>
                        <a href="<?= esc($listUrl(array('page' => $listPage + 1)), 'attr') ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'categories'): ?>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Categories</h2>
                <div class="cs-kb-table-wrap">
                    <table class="cs-kb-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Visibility</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th>Articles</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="csKbCategoryRows">
                        <?php if ($csKbJson !== ''): ?>
                            <tr><td colspan="6" class="cs-kb-empty">Loading categories...</td></tr>
                        <?php elseif (empty($categories)): ?>
                            <tr><td colspan="6" class="cs-kb-empty">No categories yet. Create the first one on the right.</td></tr>
                        <?php else: foreach ($categories as $categoryRow): ?>
                            <?php
                            $categoryId = (int) $categoryRow['id'];
                            $counts = isset($categoryCounts[$categoryId]) ? $categoryCounts[$categoryId] : array('total' => 0, 'published' => 0);
                            $isActive = (string) $categoryRow['status'] === 'Active';
                            ?>
                            <tr>
                                <td class="cs-kb-title-cell">
                                    <strong><?= esc($categoryRow['name']) ?></strong>
                                    <small><?= esc($categoryRow['slug']) ?></small>
                                </td>
                                <td>
                                    <?php if ((string) $categoryRow['visibility'] === 'INTERNAL'): ?>
                                        <span class="cs-kb-chip bad">Internal</span>
                                    <?php else: ?>
                                        <span class="cs-kb-chip ok">Public</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="cs-kb-chip <?= $isActive ? 'ok' : 'muted' ?>"><?= esc($categoryRow['status']) ?></span>
                                </td>
                                <td><?= (int) $categoryRow['display_order'] ?></td>
                                <td>
                                    <?= (int) $counts['total'] ?>
                                    <small style="color:var(--cs-text-muted)">(<?= (int) $counts['published'] ?> published)</small>
                                </td>
                                <td>
                                    <div class="cs-kb-actions">
                                        <?php if ($allow('manage_categories')): ?>
                                            <button
                                                class="cs-kb-btn small secondary"
                                                type="button"
                                                data-kb-edit-category
                                                data-id="<?= $categoryId ?>"
                                                data-name="<?= esc($categoryRow['name'], 'attr') ?>"
                                                data-slug="<?= esc($categoryRow['slug'], 'attr') ?>"
                                                data-description="<?= esc((string) $categoryRow['description'], 'attr') ?>"
                                                data-icon="<?= esc((string) $categoryRow['icon'], 'attr') ?>"
                                                data-order="<?= (int) $categoryRow['display_order'] ?>"
                                                data-status="<?= esc($categoryRow['status'], 'attr') ?>"
                                                data-visibility="<?= esc($categoryRow['visibility'], 'attr') ?>"
                                            >Edit</button>
                                            <form method="post" action="<?= esc(site_url('customer-support/knowledge/categories/' . $categoryId . '/status'), 'attr') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="<?= $isActive ? 'Inactive' : 'Active' ?>">
                                                <button class="cs-kb-btn small ghost" type="submit"><?= $isActive ? 'Disable' : 'Enable' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <a class="cs-kb-btn small ghost" href="<?= esc($listUrl(array('category_id' => $categoryId, 'page' => 1)), 'attr') ?>">Articles</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="cs-kb-help" style="margin-top:12px">
                    Categories are never deleted. Disabling one removes it from the Help
                    Center while its articles keep their category and stay editable, so no
                    article is ever orphaned.
                </div>
            </div>

            <?php if ($allow('manage_categories')): ?>
                <div class="cs-kb-card">
                    <h2 id="kbCategoryFormTitle">Create Category</h2>
                    <form method="post" action="<?= site_url('customer-support/knowledge/categories/save') ?>" id="kbCategoryForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="0" id="kbCategoryId">
                        <div class="cs-kb-field">
                            <label for="kbCategoryName">Name</label>
                            <input id="kbCategoryName" type="text" name="name" required maxlength="255" placeholder="HRMS">
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbCategorySlug">Slug (optional)</label>
                            <input id="kbCategorySlug" type="text" name="slug" maxlength="150" placeholder="Generated from the name">
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbCategoryDescription">Description</label>
                            <textarea id="kbCategoryDescription" name="description" maxlength="1000"></textarea>
                        </div>
                        <div class="cs-kb-row">
                            <div class="cs-kb-field">
                                <label for="kbCategoryOrder">Display order</label>
                                <input id="kbCategoryOrder" type="number" name="display_order" value="100" min="0" max="9999">
                            </div>
                            <div class="cs-kb-field">
                                <label for="kbCategoryStatus">Status</label>
                                <select id="kbCategoryStatus" name="status">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="cs-kb-field">
                                <label for="kbCategoryVisibility">Visibility</label>
                                <select id="kbCategoryVisibility" name="visibility">
                                    <option value="PUBLIC">Public</option>
                                    <option value="INTERNAL">Internal</option>
                                </select>
                            </div>
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbCategoryIcon">Icon label (optional)</label>
                            <input id="kbCategoryIcon" type="text" name="icon" maxlength="50" placeholder="e.g. hrms">
                        </div>
                        <button class="cs-kb-btn" type="submit">Save Category</button>
                        <button class="cs-kb-btn secondary" type="button" id="kbCategoryReset">Clear</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'sections'): ?>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Sections</h2>
                <div class="cs-kb-table-wrap">
                    <table class="cs-kb-table">
                        <thead>
                            <tr>
                                <th>Section</th>
                                <th>Category</th>
                                <th>Visibility</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th>Articles</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="csKbSectionRows">
                        <?php if ($csKbJson !== ''): ?>
                            <tr><td colspan="7" class="cs-kb-empty">Loading sections...</td></tr>
                        <?php elseif (empty($sections)): ?>
                            <tr><td colspan="7" class="cs-kb-empty">No sections yet. Create one on the right.</td></tr>
                        <?php else: foreach ($sections as $sectionRow): ?>
                            <?php
                            $sectionId = (int) $sectionRow['id'];
                            $counts = isset($sectionCounts[$sectionId]) ? $sectionCounts[$sectionId] : array('total' => 0, 'published' => 0);
                            $isActive = (string) $sectionRow['status'] === 'Active';
                            ?>
                            <tr>
                                <td class="cs-kb-title-cell">
                                    <strong><?= esc($sectionRow['name']) ?></strong>
                                    <small><?= esc($sectionRow['slug']) ?></small>
                                </td>
                                <td><?= esc(!empty($sectionRow['category_name']) ? $sectionRow['category_name'] : '-') ?></td>
                                <td>
                                    <?php if ((string) $sectionRow['visibility'] === 'INTERNAL'): ?>
                                        <span class="cs-kb-chip bad">Internal</span>
                                    <?php else: ?>
                                        <span class="cs-kb-chip ok">Public</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="cs-kb-chip <?= $isActive ? 'ok' : 'muted' ?>"><?= esc($sectionRow['status']) ?></span></td>
                                <td><?= (int) $sectionRow['display_order'] ?></td>
                                <td>
                                    <?= (int) $counts['total'] ?>
                                    <small style="color:var(--cs-text-muted)">(<?= (int) $counts['published'] ?> published)</small>
                                </td>
                                <td>
                                    <div class="cs-kb-actions">
                                        <?php if ($allow('manage_categories')): ?>
                                            <button
                                                class="cs-kb-btn small secondary"
                                                type="button"
                                                data-kb-edit-section
                                                data-id="<?= $sectionId ?>"
                                                data-category="<?= (int) $sectionRow['category_id'] ?>"
                                                data-name="<?= esc($sectionRow['name'], 'attr') ?>"
                                                data-slug="<?= esc($sectionRow['slug'], 'attr') ?>"
                                                data-description="<?= esc((string) $sectionRow['description'], 'attr') ?>"
                                                data-order="<?= (int) $sectionRow['display_order'] ?>"
                                                data-status="<?= esc($sectionRow['status'], 'attr') ?>"
                                                data-visibility="<?= esc($sectionRow['visibility'], 'attr') ?>"
                                            >Edit</button>
                                            <form method="post" action="<?= esc(site_url('customer-support/knowledge/sections/' . $sectionId . '/status'), 'attr') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="<?= $isActive ? 'Inactive' : 'Active' ?>">
                                                <button class="cs-kb-btn small ghost" type="submit"><?= $isActive ? 'Disable' : 'Enable' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <a class="cs-kb-btn small ghost" href="<?= esc($listUrl(array('section_id' => $sectionId, 'page' => 1)), 'attr') ?>">Articles</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="cs-kb-help" style="margin-top:12px">
                    A section can never be more visible than its category: saving a public
                    section inside an internal category stores it as internal.
                </div>
            </div>

            <?php if ($allow('manage_categories')): ?>
                <div class="cs-kb-card">
                    <h2 id="kbSectionFormTitle">Create Section</h2>
                    <form method="post" action="<?= site_url('customer-support/knowledge/sections/save') ?>" id="kbSectionForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="0" id="kbSectionId">
                        <div class="cs-kb-field">
                            <label for="kbSectionCategory">Category</label>
                            <select id="kbSectionCategory" name="category_id" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $categoryRow): ?>
                                    <option value="<?= (int) $categoryRow['id'] ?>"><?= esc($categoryRow['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbSectionName">Name</label>
                            <input id="kbSectionName" type="text" name="name" required maxlength="255" placeholder="Attendance">
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbSectionSlug">Slug (optional)</label>
                            <input id="kbSectionSlug" type="text" name="slug" maxlength="150" placeholder="Generated from category and name">
                        </div>
                        <div class="cs-kb-field">
                            <label for="kbSectionDescription">Description</label>
                            <textarea id="kbSectionDescription" name="description" maxlength="1000"></textarea>
                        </div>
                        <div class="cs-kb-row">
                            <div class="cs-kb-field">
                                <label for="kbSectionOrder">Display order</label>
                                <input id="kbSectionOrder" type="number" name="display_order" value="100" min="0" max="9999">
                            </div>
                            <div class="cs-kb-field">
                                <label for="kbSectionStatus">Status</label>
                                <select id="kbSectionStatus" name="status">
                                    <option value="Active">Active</option>
                                    <option value="Inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="cs-kb-field">
                                <label for="kbSectionVisibility">Visibility</label>
                                <select id="kbSectionVisibility" name="visibility">
                                    <option value="PUBLIC">Public</option>
                                    <option value="INTERNAL">Internal</option>
                                </select>
                            </div>
                        </div>
                        <button class="cs-kb-btn" type="submit">Save Section</button>
                        <button class="cs-kb-btn secondary" type="button" id="kbSectionReset">Clear</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'analytics' && $allow('analytics')): ?>

        <?php
        $analyticsOverview = isset($analytics['overview']) && is_array($analytics['overview']) ? $analytics['overview'] : array();
        $topArticles = isset($analytics['top_articles']) && is_array($analytics['top_articles']) ? $analytics['top_articles'] : array();
        $mostHelpful = isset($analytics['most_helpful']) && is_array($analytics['most_helpful']) ? $analytics['most_helpful'] : array();
        $topSearches = isset($analytics['top_searches']) && is_array($analytics['top_searches']) ? $analytics['top_searches'] : array();
        $zeroResults = isset($analytics['zero_results']) && is_array($analytics['zero_results']) ? $analytics['zero_results'] : array();
        $zeroTotal = isset($analytics['zero_results_total']) ? (int) $analytics['zero_results_total'] : 0;
        $zeroPage = isset($analytics['zero_page']) ? (int) $analytics['zero_page'] : 1;
        $zeroTotalPages = isset($analytics['zero_total_pages']) ? (int) $analytics['zero_total_pages'] : 0;
        $searchVolume = isset($analytics['search_volume']) && is_array($analytics['search_volume']) ? $analytics['search_volume'] : array();
        $viewsBySource = isset($analytics['views_by_source']) && is_array($analytics['views_by_source']) ? $analytics['views_by_source'] : array();
        $articleUsage = isset($analytics['article_usage']) && is_array($analytics['article_usage']) ? $analytics['article_usage'] : array();
        $productAnalytics = isset($analytics['product_analytics']) && is_array($analytics['product_analytics']) ? $analytics['product_analytics'] : array();
        $analyticsDays = isset($analytics['days']) ? (int) $analytics['days'] : 30;
        $aMetric = function ($key, $default = 0) use ($analyticsOverview) {
            return isset($analyticsOverview[$key]) ? $analyticsOverview[$key] : $default;
        };
        ?>

        <div class="cs-kb-card">
            <h2>Knowledge Base Analytics</h2>
            <div class="cs-kb-kpis">
                <div class="cs-kb-kpi"><span>Published</span><strong><?= $num($aMetric('published')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Public</span><strong><?= $num($aMetric('public_articles')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Internal</span><strong><?= $num($aMetric('internal_articles')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Drafts</span><strong><?= $num($aMetric('drafts')) ?></strong></div>
                <div class="cs-kb-kpi"><span>In Review</span><strong><?= $num($aMetric('in_review')) ?></strong></div>
            </div>
            <div class="cs-kb-kpis" style="margin-top:12px">
                <div class="cs-kb-kpi"><span>Total Views</span><strong><?= $num($aMetric('total_views')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Helpful</span><strong><?= $num($aMetric('helpful_votes')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Not Helpful</span><strong><?= $num($aMetric('not_helpful_votes')) ?></strong></div>
                <div class="cs-kb-kpi"><span>Helpful %</span><strong><?= $csKbJson !== '' ? '...' : esc((string) $aMetric('helpful_percent', 0)) . '%' ?></strong></div>
                <div class="cs-kb-kpi"><span>Zero-Result %</span><strong><?= $csKbJson !== '' ? '...' : esc((string) $aMetric('zero_result_percent', 0)) . '%' ?></strong></div>
            </div>
        </div>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Most Viewed Articles</h2>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbAnTop" class="cs-kb-empty">Loading...</div>
                <?php elseif (empty($topArticles)): ?>
                    <div class="cs-kb-empty">No article views recorded yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Article</th><th>Category</th><th>Views</th><th>Helpful</th></tr></thead>
                        <tbody>
                        <?php foreach ($topArticles as $row): ?>
                            <tr>
                                <td><?= esc($row['title']) ?></td>
                                <td><?= esc(!empty($row['category_name']) ? $row['category_name'] : '-') ?></td>
                                <td><?= $num($row['view_count']) ?></td>
                                <td><?= $num($row['helpful_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="cs-kb-card">
                <h2>Most Helpful Articles</h2>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbAnHelpful" class="cs-kb-empty">Loading...</div>
                <?php elseif (empty($mostHelpful)): ?>
                    <div class="cs-kb-empty">No article has three or more votes yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Article</th><th>Helpful %</th><th>Votes</th></tr></thead>
                        <tbody>
                        <?php foreach ($mostHelpful as $row): ?>
                            <tr>
                                <td><?= esc($row['title']) ?></td>
                                <td><?= esc((string) $row['helpful_percent']) ?>%</td>
                                <td><?= $num((int) $row['helpful_count'] + (int) $row['not_helpful_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="cs-kb-card">
            <h2>Zero-Result Searches</h2>
            <?php if ($csKbJson !== ''): ?>
                <div id="csKbAnZero" class="cs-kb-empty">Loading...</div>
            <?php elseif (empty($zeroResults)): ?>
                <div class="cs-kb-empty">No searches have come back empty. Nothing is missing yet.</div>
            <?php else: ?>
                <table class="cs-kb-table">
                    <thead><tr><th>Search Query</th><th>Search Count</th><th>Last Searched</th><th>Source</th></tr></thead>
                    <tbody>
                    <?php foreach ($zeroResults as $row): ?>
                        <tr>
                            <td><?= esc($row['query_text']) ?></td>
                            <td><?= $num($row['search_count']) ?></td>
                            <td><?= esc((string) $row['last_searched']) ?></td>
                            <td><?= esc((string) $row['sources']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($zeroTotalPages > 1): ?>
                    <div class="cs-kb-pager">
                        <?php if ($zeroPage > 1): ?>
                            <a href="<?= esc(site_url('customer-support/knowledge?tab=analytics&zero_page=' . ($zeroPage - 1)), 'attr') ?>">Previous</a>
                        <?php endif; ?>
                        <span>Page <?= $zeroPage ?> of <?= $zeroTotalPages ?> &middot; <?= $num($zeroTotal) ?> distinct queries</span>
                        <?php if ($zeroPage < $zeroTotalPages): ?>
                            <a href="<?= esc(site_url('customer-support/knowledge?tab=analytics&zero_page=' . ($zeroPage + 1)), 'attr') ?>">Next</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="cs-kb-help" style="margin-top:10px">
                    These are the questions customers and agents asked that the Knowledge
                    Base could not answer. They are the shortlist for new articles.
                </div>
            <?php endif; ?>
        </div>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Top Search Terms</h2>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbAnSearch" class="cs-kb-empty">Loading...</div>
                <?php elseif (empty($topSearches)): ?>
                    <div class="cs-kb-empty">No successful searches recorded yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Query</th><th>Count</th><th>Last Searched</th></tr></thead>
                        <tbody>
                        <?php foreach ($topSearches as $row): ?>
                            <tr>
                                <td><?= esc($row['query_text']) ?></td>
                                <td><?= $num($row['search_count']) ?></td>
                                <td><?= esc((string) $row['last_searched']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="cs-kb-card">
                <h2>Activity By Source (last <?= (int) $analyticsDays ?> days)</h2>
                <table class="cs-kb-table">
                    <thead><tr><th>Source</th><th>Searches</th><th>Zero-Result</th></tr></thead>
                    <tbody id="csKbAnVolume">
                    <?php if ($csKbJson !== ''): ?>
                        <tr><td colspan="3" class="cs-kb-empty">Loading...</td></tr>
                    <?php elseif (empty($searchVolume)): ?>
                        <tr><td colspan="3" class="cs-kb-empty">No searches in this window.</td></tr>
                    <?php else: foreach ($searchVolume as $row): ?>
                        <tr>
                            <td><?= esc(str_replace('_', ' ', (string) $row['source'])) ?></td>
                            <td><?= $num($row['search_count']) ?></td>
                            <td><?= $num($row['zero_count']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
                <table class="cs-kb-table" style="margin-top:12px">
                    <thead><tr><th>Source</th><th>Article Views</th></tr></thead>
                    <tbody id="csKbAnViews">
                    <?php if ($csKbJson !== ''): ?>
                        <tr><td colspan="2" class="cs-kb-empty">Loading...</td></tr>
                    <?php elseif (empty($viewsBySource)): ?>
                        <tr><td colspan="2" class="cs-kb-empty">No article views in this window.</td></tr>
                    <?php else: foreach ($viewsBySource as $row): ?>
                        <tr>
                            <td><?= esc(str_replace('_', ' ', (string) $row['source'])) ?></td>
                            <td><?= $num($row['view_count']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="cs-kb-grid">
            <div class="cs-kb-card">
                <h2>Agent Article Usage On Tickets</h2>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbAnUsage" class="cs-kb-empty">Loading...</div>
                <?php elseif (empty($articleUsage)): ?>
                    <div class="cs-kb-empty">No article has been inserted into a ticket yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Article</th><th>Uses</th><th>Links</th><th>Content</th><th>Tickets</th><th>Last Used</th></tr></thead>
                        <tbody>
                        <?php foreach ($articleUsage as $row): ?>
                            <tr>
                                <td>
                                    <?= esc($row['title']) ?>
                                    <?php if ((string) $row['visibility'] === 'INTERNAL'): ?>
                                        <span class="cs-kb-chip bad">Internal</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $num($row['usage_count']) ?></td>
                                <td><?= $num($row['link_count']) ?></td>
                                <td><?= $num($row['content_count']) ?></td>
                                <td><?= $num($row['ticket_count']) ?></td>
                                <td><?= esc((string) $row['last_used']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="cs-kb-card">
                <h2>Coverage By Product</h2>
                <?php if ($csKbJson !== ''): ?>
                    <div id="csKbAnProducts" class="cs-kb-empty">Loading...</div>
                <?php elseif (empty($productAnalytics)): ?>
                    <div class="cs-kb-empty">No article is associated with a product yet.</div>
                <?php else: ?>
                    <table class="cs-kb-table">
                        <thead><tr><th>Product</th><th>Articles</th><th>Published</th><th>Views</th></tr></thead>
                        <tbody>
                        <?php foreach ($productAnalytics as $row): ?>
                            <tr>
                                <td><?= esc($row['product_name']) ?></td>
                                <td><?= $num($row['article_count']) ?></td>
                                <td><?= $num($row['published_count']) ?></td>
                                <td><?= $num($row['view_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    <?php endif; ?>

</div>

<script>
(function () {
    'use strict';

    /* Category form: reuse one form for create and edit. */
    var categoryForm = document.getElementById('kbCategoryForm');

    if (categoryForm) {
        var fillCategory = function (data) {
            document.getElementById('kbCategoryId').value = data.id || '0';
            document.getElementById('kbCategoryName').value = data.name || '';
            document.getElementById('kbCategorySlug').value = data.slug || '';
            document.getElementById('kbCategoryDescription').value = data.description || '';
            document.getElementById('kbCategoryIcon').value = data.icon || '';
            document.getElementById('kbCategoryOrder').value = data.order || '100';
            document.getElementById('kbCategoryStatus').value = data.status || 'Active';
            document.getElementById('kbCategoryVisibility').value = data.visibility || 'PUBLIC';
            document.getElementById('kbCategoryFormTitle').textContent =
                data.id && data.id !== '0' ? 'Edit Category' : 'Create Category';
        };

        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-kb-edit-category]') : null;
            if (!button || !categoryForm.contains(document.body) && !document.body.contains(button)) return;
            if (!button.hasAttribute('data-kb-edit-category')) return;
            fillCategory({
                id: button.getAttribute('data-id'),
                name: button.getAttribute('data-name'),
                slug: button.getAttribute('data-slug'),
                description: button.getAttribute('data-description'),
                icon: button.getAttribute('data-icon'),
                order: button.getAttribute('data-order'),
                status: button.getAttribute('data-status'),
                visibility: button.getAttribute('data-visibility')
            });
            categoryForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        var categoryReset = document.getElementById('kbCategoryReset');

        if (categoryReset) {
            categoryReset.addEventListener('click', function () {
                fillCategory({ id: '0' });
            });
        }
    }

    /* Section form: same pattern. */
    var sectionForm = document.getElementById('kbSectionForm');

    if (sectionForm) {
        var fillSection = function (data) {
            document.getElementById('kbSectionId').value = data.id || '0';
            document.getElementById('kbSectionCategory').value = data.category || '';
            document.getElementById('kbSectionName').value = data.name || '';
            document.getElementById('kbSectionSlug').value = data.slug || '';
            document.getElementById('kbSectionDescription').value = data.description || '';
            document.getElementById('kbSectionOrder').value = data.order || '100';
            document.getElementById('kbSectionStatus').value = data.status || 'Active';
            document.getElementById('kbSectionVisibility').value = data.visibility || 'PUBLIC';
            document.getElementById('kbSectionFormTitle').textContent =
                data.id && data.id !== '0' ? 'Edit Section' : 'Create Section';
        };

        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-kb-edit-section]') : null;
            if (!button) return;
            fillSection({
                id: button.getAttribute('data-id'),
                category: button.getAttribute('data-category'),
                name: button.getAttribute('data-name'),
                slug: button.getAttribute('data-slug'),
                description: button.getAttribute('data-description'),
                order: button.getAttribute('data-order'),
                status: button.getAttribute('data-status'),
                visibility: button.getAttribute('data-visibility')
            });
            sectionForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        var sectionReset = document.getElementById('kbSectionReset');

        if (sectionReset) {
            sectionReset.addEventListener('click', function () {
                fillSection({ id: '0' });
            });
        }
    }
})();
</script>
<?php if ($csKbJson !== ''): ?>
<div id="csKbCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function num(value) { return Number(value || 0).toLocaleString(); }
    function attr(value) {
        return text(value).replace(/"/g, '&quot;');
    }
    function table(headers, rows) {
        if (!rows.length) return '';
        return '<table class="cs-kb-table"><thead><tr>' + headers.map(function (header) { return '<th>' + text(header) + '</th>'; }).join('') + '</tr></thead><tbody>' + rows.join('') + '</tbody></table>';
    }
    function fillOptions(select, rows, selected, label) {
        if (!select) return;
        var first = select.options.length ? select.options[0].outerHTML : '<option value=""></option>';
        select.innerHTML = first;
        (rows || []).forEach(function (row) {
            var option = document.createElement('option');
            option.value = row.id;
            option.textContent = label(row);
            if (String(selected || '') === String(row.id)) option.selected = true;
            select.appendChild(option);
        });
    }
    function bindKnowledgeRest(data, perms, csrf, num, text) {
        var lists = data.kbOverviewLists || {};
        var recentHost = document.getElementById('csKbRecent');
        if (recentHost) {
            var recent = lists.recent || [];
            recentHost.outerHTML = recent.length ? table(['Article', 'Status', 'Updated'], recent.map(function (row) {
                return '<tr><td class="cs-kb-title-cell"><strong>' + text(row.title || '') + '</strong><small>' + text(row.category_name || 'Uncategorised') + (row.section_name ? ' | ' + text(row.section_name) : '') + '</small></td><td>' + text(row.status || '') + (row.visibility === 'INTERNAL' ? ' <span class="cs-kb-chip bad">Internal</span>' : '') + '</td><td>' + text(row.updated_at || '') + '</td></tr>';
            })) : '<div class="cs-kb-empty">No articles yet.</div>';
        }
        var viewedHost = document.getElementById('csKbMostViewed');
        if (viewedHost) {
            var viewed = lists.most_viewed || [];
            viewedHost.outerHTML = viewed.length ? table(['Article', 'Views', 'Helpful'], viewed.map(function (row) {
                return '<tr><td>' + text(row.title || '') + '</td><td>' + num(row.view_count) + '</td><td>' + num(row.helpful_count) + '</td></tr>';
            })) : '<div class="cs-kb-empty">No article views recorded yet.</div>';
        }
        var filters = data.kbFilters || {};
        fillOptions(document.getElementById('kbCategory'), data.kbCategories || [], filters.category_id, function (row) { return row.name || ''; });
        fillOptions(document.getElementById('kbSection'), data.kbSections || [], filters.section_id, function (row) { return (row.category_name ? row.category_name + ' / ' : '') + (row.name || ''); });
        fillOptions(document.getElementById('kbProduct'), data.kbProducts || [], filters.product_id, function (row) { return row.product_name || row.name || ''; });
        fillOptions(document.getElementById('kbAuthor'), data.kbAuthors || [], filters.author_id, function (row) { return row.label || ''; });
        fillOptions(document.getElementById('kbSectionCategory'), data.kbCategories || [], '', function (row) { return row.name || ''; });
        var sectionBody = document.getElementById('csKbSectionRows');
        if (sectionBody) {
            var sections = data.kbSections || [];
            var counts = data.kbSectionCounts || {};
            var articlesUrl = <?= json_encode(site_url('customer-support/knowledge?tab=articles')) ?>;
            sectionBody.innerHTML = sections.length ? sections.map(function (section) {
                var id = parseInt(section.id, 10) || 0;
                var count = counts[id] || counts[String(id)] || {total: 0, published: 0};
                var active = section.status === 'Active';
                var manage = perms.manage_categories && id > 0
                    ? '<button class="cs-kb-btn small secondary" type="button" data-kb-edit-section data-id="' + id + '" data-category="' + (section.category_id || '') + '" data-name="' + attr(section.name || '') + '" data-slug="' + attr(section.slug || '') + '" data-description="' + attr(section.description || '') + '" data-order="' + (section.display_order || 0) + '" data-status="' + attr(section.status || '') + '" data-visibility="' + attr(section.visibility || '') + '">Edit</button><form method="post" action="<?= site_url('customer-support/knowledge/sections') ?>/' + id + '/status">' + csrf + '<input type="hidden" name="status" value="' + (active ? 'Inactive' : 'Active') + '"><button class="cs-kb-btn small ghost" type="submit">' + (active ? 'Disable' : 'Enable') + '</button></form>'
                    : '';
                return '<tr><td class="cs-kb-title-cell"><strong>' + text(section.name || '') + '</strong><small>' + text(section.slug || '') + '</small></td><td>' + text(section.category_name || '-') + '</td><td>' + (section.visibility === 'INTERNAL' ? '<span class="cs-kb-chip bad">Internal</span>' : '<span class="cs-kb-chip ok">Public</span>') + '</td><td><span class="cs-kb-chip ' + (active ? 'ok' : 'muted') + '">' + text(section.status || '') + '</span></td><td>' + (section.display_order || 0) + '</td><td>' + (count.total || 0) + ' <small style="color:var(--cs-text-muted)">(' + (count.published || 0) + ' published)</small></td><td><div class="cs-kb-actions">' + manage + '<a class="cs-kb-btn small ghost" href="' + articlesUrl + '&section_id=' + id + '&page=1">Articles</a></div></td></tr>';
            }).join('') : '<tr><td colspan="7" class="cs-kb-empty">No sections yet. Create one on the right.</td></tr>';
        }
        var analytics = data.kbAnalytics || {};
        var overview = analytics.overview || {};
        if (document.getElementById('csKbAnTop') || document.getElementById('csKbAnVolume')) {
            var nodes = document.querySelectorAll('.cs-kb-kpi strong');
            var keys = ['published', 'public_articles', 'internal_articles', 'drafts', 'in_review', 'total_views', 'helpful_votes', 'not_helpful_votes'];
            keys.forEach(function (key, index) {
                if (nodes[index]) nodes[index].textContent = num(overview[key]);
            });
            if (nodes[8]) nodes[8].textContent = String(overview.helpful_percent == null ? 0 : overview.helpful_percent) + '%';
            if (nodes[9]) nodes[9].textContent = String(overview.zero_result_percent == null ? 0 : overview.zero_result_percent) + '%';
        }
        function replaceHost(id, html, emptyText) {
            var host = document.getElementById(id);
            if (!host) return;
            host.outerHTML = html || '<div class="cs-kb-empty">' + text(emptyText) + '</div>';
        }
        var top = analytics.top_articles || [];
        replaceHost('csKbAnTop', top.length ? table(['Article', 'Category', 'Views', 'Helpful'], top.map(function (row) {
            return '<tr><td>' + text(row.title || '') + '</td><td>' + text(row.category_name || '-') + '</td><td>' + num(row.view_count) + '</td><td>' + num(row.helpful_count) + '</td></tr>';
        })) : '', 'No article views recorded yet.');
        var helpful = analytics.most_helpful || [];
        replaceHost('csKbAnHelpful', helpful.length ? table(['Article', 'Helpful %', 'Votes'], helpful.map(function (row) {
            return '<tr><td>' + text(row.title || '') + '</td><td>' + text(row.helpful_percent == null ? 0 : row.helpful_percent) + '%</td><td>' + num((parseInt(row.helpful_count, 10) || 0) + (parseInt(row.not_helpful_count, 10) || 0)) + '</td></tr>';
        })) : '', 'No article has three or more votes yet.');
        var zeros = analytics.zero_results || [];
        var zeroHtml = zeros.length ? table(['Search Query', 'Search Count', 'Last Searched', 'Source'], zeros.map(function (row) {
            return '<tr><td>' + text(row.query_text || '') + '</td><td>' + num(row.search_count) + '</td><td>' + text(row.last_searched || '') + '</td><td>' + text(row.sources || '') + '</td></tr>';
        })) : '';
        if (zeros.length && (parseInt(analytics.zero_total_pages, 10) || 0) > 1) {
            var page = parseInt(analytics.zero_page, 10) || 1;
            var pages = parseInt(analytics.zero_total_pages, 10) || 1;
            zeroHtml += '<div class="cs-kb-pager">'
                + (page > 1 ? '<a href="<?= site_url('customer-support/knowledge?tab=analytics&zero_page=') ?>' + (page - 1) + '">Previous</a>' : '')
                + '<span>Page ' + page + ' of ' + pages + ' | ' + num(analytics.zero_results_total) + ' distinct queries</span>'
                + (page < pages ? '<a href="<?= site_url('customer-support/knowledge?tab=analytics&zero_page=') ?>' + (page + 1) + '">Next</a>' : '')
                + '</div>';
        }
        replaceHost('csKbAnZero', zeroHtml, 'No searches have come back empty. Nothing is missing yet.');
        var searches = analytics.top_searches || [];
        replaceHost('csKbAnSearch', searches.length ? table(['Query', 'Count', 'Last Searched'], searches.map(function (row) {
            return '<tr><td>' + text(row.query_text || '') + '</td><td>' + num(row.search_count) + '</td><td>' + text(row.last_searched || '') + '</td></tr>';
        })) : '', 'No successful searches recorded yet.');
        var volume = document.getElementById('csKbAnVolume');
        if (volume) {
            var searchVolume = analytics.search_volume || [];
            volume.innerHTML = searchVolume.length ? searchVolume.map(function (row) {
                return '<tr><td>' + text(String(row.source || '').replace(/_/g, ' ')) + '</td><td>' + num(row.search_count) + '</td><td>' + num(row.zero_count) + '</td></tr>';
            }).join('') : '<tr><td colspan="3" class="cs-kb-empty">No searches in this window.</td></tr>';
        }
        var viewBody = document.getElementById('csKbAnViews');
        if (viewBody) {
            var views = analytics.views_by_source || [];
            viewBody.innerHTML = views.length ? views.map(function (row) {
                return '<tr><td>' + text(String(row.source || '').replace(/_/g, ' ')) + '</td><td>' + num(row.view_count) + '</td></tr>';
            }).join('') : '<tr><td colspan="2" class="cs-kb-empty">No article views in this window.</td></tr>';
        }
        var usage = analytics.article_usage || [];
        replaceHost('csKbAnUsage', usage.length ? table(['Article', 'Uses', 'Links', 'Content', 'Tickets', 'Last Used'], usage.map(function (row) {
            return '<tr><td>' + text(row.title || '') + (row.visibility === 'INTERNAL' ? ' <span class="cs-kb-chip bad">Internal</span>' : '') + '</td><td>' + num(row.usage_count) + '</td><td>' + num(row.link_count) + '</td><td>' + num(row.content_count) + '</td><td>' + num(row.ticket_count) + '</td><td>' + text(row.last_used || '') + '</td></tr>';
        })) : '', 'No article has been inserted into a ticket yet.');
        var products = analytics.product_analytics || [];
        replaceHost('csKbAnProducts', products.length ? table(['Product', 'Articles', 'Published', 'Views'], products.map(function (row) {
            return '<tr><td>' + text(row.product_name || '') + '</td><td>' + num(row.article_count) + '</td><td>' + num(row.published_count) + '</td><td>' + num(row.view_total) + '</td></tr>';
        })) : '', 'No article is associated with a product yet.');
    }
    function fail(message) {
        document.querySelectorAll('.cs-kb-kpi strong').forEach(function (node) { node.textContent = '\u2014'; });
        ['csKbArticleRows', 'csKbCategoryRows'].forEach(function (id) {
            var body = document.getElementById(id);
            if (body) body.innerHTML = '<tr><td colspan="8">' + text(message) + '</td></tr>';
        });
    }
    fetch(<?= json_encode($csKbJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                fail((result.body && result.body.message) || 'Unable to load the Knowledge Base.');
                return;
            }
            var data = result.body.data;
            var overview = data.kbOverview || {};
            var keys = ['published', 'drafts', 'in_review', 'public_articles', 'internal_articles', 'total_views', 'helpful_percent', 'searches', 'zero_result_searches', 'agent_usage'];
            var nodes = document.querySelectorAll('.cs-kb-kpi strong');
            keys.forEach(function (key, index) {
                if (!nodes[index]) return;
                nodes[index].textContent = key === 'helpful_percent' ? String(overview[key] == null ? 0 : overview[key]) + '%' : num(overview[key]);
            });
            var perms = data.kbPermissions || {};
            var rows = ((data.kbArticles || {}).rows) || [];
            var body = document.getElementById('csKbArticleRows');
            var csrf = document.getElementById('csKbCsrf') ? document.getElementById('csKbCsrf').innerHTML : '';
            var base = <?= json_encode(site_url('customer-support/knowledge/articles')) ?>;
            if (body) {
                body.innerHTML = rows.length ? rows.map(function (row) {
                    var id = parseInt(row.id, 10) || 0;
                    var status = row.status || '';
                    var actions = '';
                    if (id > 0) {
                        actions += '<a class="cs-kb-btn small secondary" href="' + base + '/' + id + '/edit">Edit</a>';
                        actions += '<a class="cs-kb-btn small ghost" href="' + base + '/' + id + '/preview">Preview</a>';
                        if (status === 'DRAFT' && perms.review) actions += '<form method="post" action="' + base + '/' + id + '/submit-review">' + csrf + '<button class="cs-kb-btn small ghost" type="submit">Submit</button></form>';
                        if ((status === 'IN_REVIEW' || status === 'ARCHIVED') && perms.publish) actions += '<form method="post" action="' + base + '/' + id + '/publish">' + csrf + '<button class="cs-kb-btn small" type="submit">Publish</button></form>';
                        if (status === 'PUBLISHED' && perms.archive) actions += '<form method="post" action="' + base + '/' + id + '/archive">' + csrf + '<button class="cs-kb-btn small ghost" type="submit">Archive</button></form>';
                        actions += '<a class="cs-kb-btn small ghost" href="' + base + '/' + id + '/edit#kbHistory">History</a>';
                    }
                    var products = (row.products || []).map(function (product) { return '<span class="cs-kb-chip">' + text(product.name || '') + '</span>'; }).join('');
                    return '<tr><td class="cs-kb-title-cell"><strong>' + text(row.title || '') + '</strong></td><td>' + text(row.category_name || 'Uncategorised') + '</td><td>' + (products || '-') + '</td><td>' + text(row.visibility || '') + '</td><td>' + text(status) + '</td><td>' + text(row.updated_at || '') + '</td><td>' + num(row.view_count) + '</td><td><div class="cs-kb-actions">' + actions + '</div></td></tr>';
                }).join('') : '<tr><td colspan="8" class="cs-kb-empty">No articles match these filters.</td></tr>';
            }
            bindKnowledgeRest(data, perms, csrf, num, text);
            var categories = data.kbCategories || [];
            var counts = data.kbCategoryCounts || {};
            var categoryBody = document.getElementById('csKbCategoryRows');
            if (categoryBody) {
                categoryBody.innerHTML = categories.length ? categories.map(function (category) {
                    var id = parseInt(category.id, 10) || 0;
                    var count = counts[id] || counts[String(id)] || {total: 0, published: 0};
                    var active = category.status === 'Active';
                    var manage = perms.manage_categories && id > 0
                        ? '<button class="cs-kb-btn small secondary" type="button" data-kb-edit-category data-id="' + id + '" data-name="' + text(category.name || '') + '" data-slug="' + text(category.slug || '') + '" data-description="' + text(category.description || '') + '" data-icon="' + text(category.icon || '') + '" data-order="' + (category.display_order || 0) + '" data-status="' + text(category.status || '') + '" data-visibility="' + text(category.visibility || '') + '">Edit</button><form method="post" action="<?= site_url('customer-support/knowledge/categories') ?>/' + id + '/status">' + csrf + '<input type="hidden" name="status" value="' + (active ? 'Inactive' : 'Active') + '"><button class="cs-kb-btn small ghost" type="submit">' + (active ? 'Disable' : 'Enable') + '</button></form>'
                        : '';
                    return '<tr><td class="cs-kb-title-cell"><strong>' + text(category.name || '') + '</strong><small>' + text(category.slug || '') + '</small></td><td>' + text(category.visibility || '') + '</td><td>' + text(category.status || '') + '</td><td>' + (category.display_order || 0) + '</td><td>' + (count.total || 0) + '</td><td><div class="cs-kb-actions">' + manage + '</div></td></tr>';
                }).join('') : '<tr><td colspan="6" class="cs-kb-empty">No categories yet. Create the first one on the right.</td></tr>';
            }
        })
        .catch(function () { fail('Unable to load the Knowledge Base.'); });
})();
</script>
<?php endif; ?>

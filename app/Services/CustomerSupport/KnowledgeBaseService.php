<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\KnowledgeArticleModel;
use App\Models\CustomerSupport\KnowledgeCategoryModel;
use App\Models\CustomerSupport\KnowledgeSectionModel;
use App\Models\CustomerSupport\ProductModel;

/**
 * Build 14 Knowledge Base orchestration.
 *
 * Owns the article lifecycle rules that must behave identically wherever they
 * are triggered from (internal UI, ticket panel, macro, automation):
 *
 *   - slug generation and collision handling
 *   - content sanitisation before storage
 *   - version snapshots before a non-draft article is overwritten
 *   - the DRAFT -> IN_REVIEW -> PUBLISHED -> ARCHIVED transitions
 *   - the single decision "may this article be shared with a customer?"
 *
 * Permission checks stay in the controllers, following the existing Customer
 * Support convention (canCustomerSupport / requireCustomerSupportPermission).
 * This service assumes the caller was already authorised, but it still
 * re-checks article state, which is what stops an internal article from
 * reaching a public reply.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeBaseService
{
    /** @var KnowledgeArticleModel */
    protected $articleModel;

    /** @var KnowledgeCategoryModel */
    protected $categoryModel;

    /** @var KnowledgeSectionModel */
    protected $sectionModel;

    /** @var KnowledgeContentSanitizer */
    protected $sanitizer;

    public function __construct()
    {
        $this->articleModel = new KnowledgeArticleModel();
        $this->categoryModel = new KnowledgeCategoryModel();
        $this->sectionModel = new KnowledgeSectionModel();
        $this->sanitizer = new KnowledgeContentSanitizer();
    }

    public function isReady()
    {
        return $this->articleModel->isReady();
    }

    public function sanitizer()
    {
        return $this->sanitizer;
    }

    public function articleModel()
    {
        return $this->articleModel;
    }

    /* ==================================================================
     | Slugs
     |================================================================== */

    /**
     * URL-safe slug base.
     */
    public function slugify($text)
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT', $text);

            if ($converted !== false) {
                $text = $converted;
            }
        }

        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim((string) $text, '-');
        $text = preg_replace('/-{2,}/', '-', (string) $text);

        return substr((string) $text, 0, 150);
    }

    /**
     * Unique slug in the given scope. A duplicate title never overwrites
     * another record: it becomes reset-password-2, reset-password-3 and so on.
     *
     * @param string $type article|category|section
     * @param string $text
     * @param int $ignoreId
     * @param string $fallbackPrefix
     * @return string
     */
    public function uniqueSlug($type, $text, $ignoreId = 0, $fallbackPrefix = 'item')
    {
        $base = $this->slugify($text);

        if ($base === '') {
            $base = $fallbackPrefix . '-' . date('YmdHis');
        }

        $candidate = $base;
        $suffix = 2;

        while ($this->slugTaken($type, $candidate, $ignoreId)) {
            $candidate = substr($base, 0, 150 - (strlen((string) $suffix) + 1))
                . '-' . $suffix;
            $suffix++;

            if ($suffix > 500) {
                $candidate = $base . '-' . substr(md5(uniqid('kb', true)), 0, 8);
                break;
            }
        }

        return $candidate;
    }

    protected function slugTaken($type, $slug, $ignoreId)
    {
        switch ((string) $type) {
            case 'category':
                return $this->categoryModel->slugExists($slug, $ignoreId);

            case 'section':
                return $this->sectionModel->slugExists($slug, $ignoreId);

            case 'article':
            default:
                return $this->articleModel->slugExists($slug, $ignoreId);
        }
    }

    /* ==================================================================
     | Categories and sections
     |================================================================== */

    public function getCategories($activeOnly = false, $publicOnly = false)
    {
        return $this->categoryModel->listCategories($activeOnly, $publicOnly);
    }

    public function getCategoryCounts()
    {
        return $this->categoryModel->articleCounts();
    }

    public function getSections($categoryId = 0, $activeOnly = false, $publicOnly = false)
    {
        return $this->sectionModel->listSections($categoryId, $activeOnly, $publicOnly);
    }

    public function getSectionCounts()
    {
        return $this->sectionModel->articleCounts();
    }

    /**
     * Create or update a category. The slug is generated from the name unless
     * one is supplied, and is only regenerated when the caller asks for it.
     */
    public function saveCategory(array $input, $actorId = null)
    {
        $categoryId = isset($input['id']) ? (int) $input['id'] : 0;
        $name = trim((string) (isset($input['name']) ? $input['name'] : ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Category name is required.');
        }

        $slugSource = trim((string) (isset($input['slug']) ? $input['slug'] : ''));

        if ($slugSource === '') {
            $existing = $categoryId > 0 ? $this->categoryModel->getCategory($categoryId) : null;

            $slugSource = $existing && !empty($existing['slug'])
                ? $existing['slug']
                : $name;
        }

        $input['slug'] = $this->uniqueSlug('category', $slugSource, $categoryId, 'category');

        return $this->categoryModel->saveCategory($input, $actorId);
    }

    public function setCategoryStatus($categoryId, $status, $actorId = null)
    {
        return $this->categoryModel->setStatus($categoryId, $status, $actorId);
    }

    public function saveSection(array $input, $actorId = null)
    {
        $sectionId = isset($input['id']) ? (int) $input['id'] : 0;
        $name = trim((string) (isset($input['name']) ? $input['name'] : ''));
        $categoryId = isset($input['category_id']) ? (int) $input['category_id'] : 0;

        if ($name === '') {
            throw new \InvalidArgumentException('Section name is required.');
        }

        $category = $this->categoryModel->getCategory($categoryId);

        if (!$category) {
            throw new \InvalidArgumentException('Select a valid category for this section.');
        }

        /* A section can never be more visible than its category. */
        if (
            (string) $category['visibility'] === KnowledgeCategoryModel::VISIBILITY_INTERNAL
            && isset($input['visibility'])
            && (string) $input['visibility'] === KnowledgeSectionModel::VISIBILITY_PUBLIC
        ) {
            $input['visibility'] = KnowledgeSectionModel::VISIBILITY_INTERNAL;
        }

        $slugSource = trim((string) (isset($input['slug']) ? $input['slug'] : ''));

        if ($slugSource === '') {
            $existing = $sectionId > 0 ? $this->sectionModel->getSection($sectionId) : null;

            $slugSource = $existing && !empty($existing['slug'])
                ? $existing['slug']
                : $category['name'] . ' ' . $name;
        }

        $input['slug'] = $this->uniqueSlug('section', $slugSource, $sectionId, 'section');

        return $this->sectionModel->saveSection($input, $actorId);
    }

    public function setSectionStatus($sectionId, $status, $actorId = null)
    {
        return $this->sectionModel->setStatus($sectionId, $status, $actorId);
    }

    /* ==================================================================
     | Articles
     |================================================================== */

    /**
     * Management list, decorated with tags and products in two extra queries
     * (no per-row lookups).
     */
    public function listArticles(array $filters = array(), $page = 1, $perPage = 25)
    {
        $result = $this->articleModel->listArticles($filters, $page, $perPage);

        if (empty($result['rows'])) {
            return $result;
        }

        $ids = array();

        foreach ($result['rows'] as $row) {
            $ids[] = (int) $row['id'];
        }

        $tagMap = $this->articleModel->getTagsForArticles($ids);
        $productMap = $this->articleModel->getProductsForArticles($ids);

        foreach ($result['rows'] as $index => $row) {
            $articleId = (int) $row['id'];

            $result['rows'][$index]['tags'] = isset($tagMap[$articleId])
                ? $tagMap[$articleId]
                : array();

            $result['rows'][$index]['products'] = isset($productMap[$articleId])
                ? $productMap[$articleId]
                : array();
        }

        return $result;
    }

    /**
     * Everything the editor needs for one article.
     */
    public function getArticleForEdit($articleId)
    {
        $article = $this->articleModel->getArticle($articleId);

        if (!$article) {
            return null;
        }

        $tags = $this->articleModel->getTagsForArticle($articleId);
        $tagNames = array();

        foreach ($tags as $tag) {
            $tagNames[] = $tag['name'];
        }

        return array(
            'article' => $article,
            'tags' => $tags,
            'tags_text' => implode(', ', $tagNames),
            'product_ids' => $this->articleModel->getProductIdsForArticle($articleId),
            'related_ids' => $this->articleModel->getRelatedIds($articleId),
            'related' => $this->articleModel->getRelatedArticles($articleId, 'internal'),
            'versions' => $this->articleModel->listVersions($articleId)
        );
    }

    public function getArticle($articleId)
    {
        return $this->articleModel->getArticle($articleId);
    }

    /**
     * Create or update an article.
     *
     * A version snapshot of the STORED state is written first whenever the
     * article has ever left DRAFT and its wording changes, so published
     * content is never lost. The stored content is always the sanitised form.
     *
     * @param array $input
     * @param string|null $actorId
     * @return array id, created, version_created
     */
    public function saveArticle(array $input, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 14 Knowledge Base tables are not installed. Run '
                . 'app/Database/Migrations/build_14_knowledge_base.sql first.'
            );
        }

        $articleId = isset($input['id']) ? (int) $input['id'] : 0;
        $title = trim((string) (isset($input['title']) ? $input['title'] : ''));

        if ($title === '') {
            throw new \InvalidArgumentException('Article title is required.');
        }

        $existing = $articleId > 0 ? $this->articleModel->getArticle($articleId) : null;

        if ($articleId > 0 && !$existing) {
            throw new \RuntimeException('Knowledge Base article was not found.');
        }

        $categoryId = !empty($input['category_id']) ? (int) $input['category_id'] : 0;
        $sectionId = !empty($input['section_id']) ? (int) $input['section_id'] : 0;

        $category = $categoryId > 0 ? $this->categoryModel->getCategory($categoryId) : null;

        if ($categoryId > 0 && !$category) {
            throw new \InvalidArgumentException('Select a valid category.');
        }

        if ($sectionId > 0) {
            $section = $this->sectionModel->getSection($sectionId);

            if (!$section) {
                throw new \InvalidArgumentException('Select a valid section.');
            }

            if ($categoryId > 0 && (int) $section['category_id'] !== $categoryId) {
                throw new \InvalidArgumentException(
                    'The selected section does not belong to the selected category.'
                );
            }

            if ($categoryId <= 0) {
                $categoryId = (int) $section['category_id'];
            }
        }

        $visibility = isset($input['visibility'])
            && (string) $input['visibility'] === KnowledgeArticleModel::VISIBILITY_INTERNAL
                ? KnowledgeArticleModel::VISIBILITY_INTERNAL
                : KnowledgeArticleModel::VISIBILITY_PUBLIC;

        /* An article inside an internal category stays internal. */
        if (
            $category
            && (string) $category['visibility'] === KnowledgeCategoryModel::VISIBILITY_INTERNAL
        ) {
            $visibility = KnowledgeArticleModel::VISIBILITY_INTERNAL;
        }

        $content = $this->sanitizer->sanitize(
            isset($input['content']) ? $input['content'] : ''
        );

        $summary = trim((string) (isset($input['summary']) ? $input['summary'] : ''));

        if ($summary === '' && $content !== '') {
            $summary = $this->sanitizer->excerpt($content, 200);
        }

        $slugSource = trim((string) (isset($input['slug']) ? $input['slug'] : ''));

        if ($slugSource === '') {
            $slugSource = $existing && !empty($existing['slug'])
                ? $existing['slug']
                : $title;
        }

        $payload = array(
            'id' => $articleId,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'section_id' => $sectionId > 0 ? $sectionId : null,
            'title' => $title,
            'slug' => $this->uniqueSlug('article', $slugSource, $articleId, 'article'),
            'summary' => $summary,
            'content' => $content,
            'visibility' => $visibility,
            'featured' => !empty($input['featured']) ? 1 : 0,
            'display_order' => isset($input['display_order']) ? (int) $input['display_order'] : 100
        );

        if (isset($input['author_id']) && (string) $input['author_id'] !== '') {
            $payload['author_id'] = (string) $input['author_id'];
        }

        $versionCreated = false;

        if ($existing) {
            $contentChanged = (string) $existing['title'] !== $title
                || (string) $existing['summary'] !== (string) $summary
                || (string) $existing['content'] !== (string) $content;

            $everLeftDraft = (string) $existing['status'] !== KnowledgeArticleModel::STATUS_DRAFT
                || !empty($existing['published_at'])
                || !empty($existing['submitted_at']);

            if ($contentChanged && $everLeftDraft) {
                $this->articleModel->addVersionSnapshot(
                    $existing,
                    isset($input['change_reason']) ? $input['change_reason'] : null,
                    $actorId
                );

                $payload['version_number'] = (int) $existing['version_number'] + 1;
                $versionCreated = true;
            }
        }

        $savedId = $this->articleModel->saveArticle($payload, $actorId);

        if (array_key_exists('tags_text', $input) || array_key_exists('tags', $input)) {
            $this->syncTags(
                $savedId,
                isset($input['tags_text']) ? $input['tags_text'] : $input['tags']
            );
        }

        if (array_key_exists('product_ids', $input)) {
            $this->articleModel->syncProducts(
                $savedId,
                is_array($input['product_ids']) ? $input['product_ids'] : array()
            );
        }

        if (array_key_exists('related_ids', $input)) {
            $this->articleModel->syncRelations(
                $savedId,
                is_array($input['related_ids']) ? $input['related_ids'] : array()
            );
        }

        return array(
            'id' => $savedId,
            'created' => $articleId <= 0,
            'version_created' => $versionCreated
        );
    }

    /**
     * Turn free-text tags into reusable tag rows and link them.
     *
     * @param int $articleId
     * @param string|array $tags
     */
    public function syncTags($articleId, $tags)
    {
        $names = array();

        if (is_array($tags)) {
            $names = $tags;
        } else {
            $names = preg_split('/[,\n]+/', (string) $tags);
        }

        $tagIds = array();

        foreach ((array) $names as $name) {
            $name = trim((string) $name);

            if ($name === '') {
                continue;
            }

            $name = substr($name, 0, 100);
            $slug = $this->slugify($name);

            if ($slug === '') {
                continue;
            }

            $tagId = $this->articleModel->ensureTag($name, $slug);

            if ($tagId > 0) {
                $tagIds[] = $tagId;
            }

            if (count($tagIds) >= 20) {
                break;
            }
        }

        return $this->articleModel->syncTagLinks($articleId, $tagIds);
    }

    /* ==================================================================
     | Publishing workflow
     |================================================================== */

    /**
     * Transitions the workflow allows. Anything else is rejected, so an
     * article can never jump straight from DRAFT to PUBLISHED.
     */
    public static function allowedTransitions()
    {
        return array(
            KnowledgeArticleModel::STATUS_DRAFT => array(
                KnowledgeArticleModel::STATUS_IN_REVIEW
            ),
            KnowledgeArticleModel::STATUS_IN_REVIEW => array(
                KnowledgeArticleModel::STATUS_PUBLISHED,
                KnowledgeArticleModel::STATUS_DRAFT
            ),
            KnowledgeArticleModel::STATUS_PUBLISHED => array(
                KnowledgeArticleModel::STATUS_ARCHIVED,
                KnowledgeArticleModel::STATUS_DRAFT
            ),
            KnowledgeArticleModel::STATUS_ARCHIVED => array(
                KnowledgeArticleModel::STATUS_PUBLISHED,
                KnowledgeArticleModel::STATUS_DRAFT
            )
        );
    }

    /**
     * The permission key each target state needs. Controllers use this so the
     * UI and the server agree on who may do what.
     */
    public static function permissionForTransition($targetStatus)
    {
        switch ((string) $targetStatus) {
            case KnowledgeArticleModel::STATUS_IN_REVIEW:
                return 'kb.review';

            case KnowledgeArticleModel::STATUS_PUBLISHED:
                return 'kb.publish';

            case KnowledgeArticleModel::STATUS_ARCHIVED:
                return 'kb.archive';

            case KnowledgeArticleModel::STATUS_DRAFT:
            default:
                return 'kb.edit';
        }
    }

    /**
     * Move an article through the workflow.
     *
     * @param int $articleId
     * @param string $targetStatus
     * @param string|null $actorId
     * @return array article + status
     */
    public function transition($articleId, $targetStatus, $actorId = null)
    {
        $article = $this->articleModel->getArticle($articleId);

        if (!$article) {
            throw new \RuntimeException('Knowledge Base article was not found.');
        }

        $targetStatus = strtoupper(trim((string) $targetStatus));
        $currentStatus = (string) $article['status'];

        if (!in_array($targetStatus, KnowledgeArticleModel::statuses(), true)) {
            throw new \InvalidArgumentException('Unsupported article status.');
        }

        if ($targetStatus === $currentStatus) {
            return array(
                'article_id' => (int) $article['id'],
                'status' => $currentStatus,
                'changed' => false
            );
        }

        $transitions = self::allowedTransitions();
        $allowed = isset($transitions[$currentStatus]) ? $transitions[$currentStatus] : array();

        if (!in_array($targetStatus, $allowed, true)) {
            throw new \RuntimeException(
                'This article cannot move from ' . $this->statusLabel($currentStatus)
                . ' to ' . $this->statusLabel($targetStatus) . '.'
            );
        }

        if (
            $targetStatus === KnowledgeArticleModel::STATUS_IN_REVIEW
            || $targetStatus === KnowledgeArticleModel::STATUS_PUBLISHED
        ) {
            if (trim((string) $article['content']) === '') {
                throw new \RuntimeException(
                    'Add article content before submitting it for review or publishing it.'
                );
            }
        }

        $now = date('Y-m-d H:i:s');
        $fields = array(
            'status' => $targetStatus,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null
        );

        switch ($targetStatus) {
            case KnowledgeArticleModel::STATUS_IN_REVIEW:
                $fields['submitted_at'] = $now;
                break;

            case KnowledgeArticleModel::STATUS_PUBLISHED:
                $fields['published_at'] = $now;
                $fields['archived_at'] = null;

                if ($currentStatus === KnowledgeArticleModel::STATUS_IN_REVIEW) {
                    $fields['reviewer_id'] = $actorId !== null ? (string) $actorId : null;
                    $fields['reviewed_at'] = $now;
                }
                break;

            case KnowledgeArticleModel::STATUS_ARCHIVED:
                $fields['archived_at'] = $now;
                break;

            case KnowledgeArticleModel::STATUS_DRAFT:
                $fields['submitted_at'] = null;
                break;
        }

        $this->articleModel->updateWorkflow($articleId, $fields);

        if ($targetStatus === KnowledgeArticleModel::STATUS_IN_REVIEW) {
            NotificationService::emit(
                'kb.review_requested',
                '',
                array(
                    'entity_type' => 'kb_article',
                    'entity_id' => (string) $articleId,
                    'article_id' => (int) $articleId,
                    'correlation_key' => 'kb.review:' . $articleId,
                    'message' => 'Article #' . $articleId . ' was submitted for review.'
                )
            );
        } elseif ($targetStatus === KnowledgeArticleModel::STATUS_PUBLISHED) {
            NotificationService::emit(
                'kb.published',
                '',
                array(
                    'entity_type' => 'kb_article',
                    'entity_id' => (string) $articleId,
                    'article_id' => (int) $articleId,
                    'author_factor_user_id' => isset($article['created_by_id']) ? $article['created_by_id'] : null,
                    'correlation_key' => 'kb.published:' . $articleId,
                    'message' => 'Article #' . $articleId . ' was published.'
                )
            );
        }

        return array(
            'article_id' => (int) $article['id'],
            'status' => $targetStatus,
            'previous_status' => $currentStatus,
            'changed' => true
        );
    }

    public function statusLabel($status)
    {
        switch ((string) $status) {
            case KnowledgeArticleModel::STATUS_DRAFT:
                return 'Draft';

            case KnowledgeArticleModel::STATUS_IN_REVIEW:
                return 'In Review';

            case KnowledgeArticleModel::STATUS_PUBLISHED:
                return 'Published';

            case KnowledgeArticleModel::STATUS_ARCHIVED:
                return 'Archived';

            default:
                return (string) $status;
        }
    }

    /* ==================================================================
     | Sharing with customers
     |================================================================== */

    /**
     * Help Center URL for an article. Built with the existing URL helper, so
     * no hostname is ever hard-coded.
     */
    public function helpCenterUrl($slug)
    {
        return site_url('customer-support/portal/help/article/' . rawurlencode((string) $slug));
    }

    public function helpCenterHomeUrl()
    {
        return site_url('customer-support/portal/help');
    }

    public function internalArticleUrl($articleId)
    {
        return site_url('customer-support/knowledge/articles/' . (int) $articleId . '/edit');
    }

    /**
     * The single gate for putting an article in front of a customer.
     *
     * Returns the article ONLY when it is published and public (and its
     * category and section are too, which getPublicArticleById enforces in
     * SQL). Everything else - drafts, in-review, archived and every internal
     * article - comes back as null, so the caller must refuse.
     */
    public function getShareableArticle($articleId)
    {
        return $this->articleModel->getPublicArticleById($articleId);
    }

    public function canShareWithCustomer(array $article)
    {
        if (empty($article['id'])) {
            return false;
        }

        return $this->getShareableArticle((int) $article['id']) !== null;
    }

    /**
     * Plain-text block an agent can insert into a public reply as a link.
     */
    public function buildReplyLinkText(array $article)
    {
        $title = isset($article['title']) ? (string) $article['title'] : 'Knowledge Base article';
        $url = $this->helpCenterUrl(isset($article['slug']) ? $article['slug'] : '');

        return 'Please follow this guide: ' . $title . "\n" . $url;
    }

    /**
     * Plain-text article body an agent can insert into a public reply.
     *
     * Ticket messages are stored and rendered as plain text, so the HTML is
     * flattened here instead of being carried into the conversation.
     */
    public function buildReplyContentText(array $article, $maxLength = 4000)
    {
        $title = isset($article['title']) ? trim((string) $article['title']) : '';
        $summary = isset($article['summary']) ? trim((string) $article['summary']) : '';
        $body = $this->sanitizer->toPlainText(
            isset($article['content']) ? $article['content'] : '',
            (int) $maxLength
        );

        $parts = array();

        if ($title !== '') {
            $parts[] = $title;
        }

        if ($summary !== '' && $summary !== $title) {
            $parts[] = $summary;
        }

        if ($body !== '') {
            $parts[] = $body;
        }

        $parts[] = 'Full guide: ' . $this->helpCenterUrl(
            isset($article['slug']) ? $article['slug'] : ''
        );

        return implode("\n\n", $parts);
    }

    /* ==================================================================
     | Shared helpers
     |================================================================== */

    /**
     * Active products from the EXISTING product master. No product data is
     * duplicated by the Knowledge Base.
     */
    public function getProductOptions()
    {
        $brandId = (int) BrandContext::current()->getBrandId();

        if ($brandId <= 0) {
            return array();
        }

        return (new ProductModel())->getActiveProducts($brandId);
    }

    /**
     * Category and section options for the editor, grouped for a select.
     */
    public function getTaxonomyOptions()
    {
        $categories = $this->categoryModel->listCategories(true, false);
        $sections = $this->sectionModel->listSections(0, true, false);
        $grouped = array();

        foreach ($sections as $section) {
            $grouped[(int) $section['category_id']][] = $section;
        }

        return array(
            'categories' => $categories,
            'sections' => $sections,
            'sections_by_category' => $grouped
        );
    }

    /**
     * Strip anything that could identify a file path or SQL fragment from an
     * exception before it reaches a user-facing flash message. Mirrors the
     * approach already used by SlaWorkerService.
     */
    public function sanitizeMessage($message)
    {
        $message = trim((string) $message);

        if ($message === '') {
            return 'Unexpected Knowledge Base error.';
        }

        if (
            stripos($message, 'SQLSTATE') !== false
            || stripos($message, 'mysqli') !== false
            || stripos($message, 'SELECT ') !== false
            || stripos($message, 'INSERT ') !== false
            || stripos($message, 'UPDATE ') !== false
        ) {
            return 'A database error stopped this Knowledge Base action.';
        }

        $message = preg_replace('#[A-Za-z]:\\\\[^\s]+#', '[path]', $message);
        $message = preg_replace('#/[^\s]*/[^\s]*#', '[path]', (string) $message);

        return substr((string) $message, 0, 300);
    }

    /**
     * Article id from a Build 12 action_value payload.
     */
    public function articleIdFromDecoded(array $decoded)
    {
        if (!empty($decoded['article_id'])) {
            return (int) $decoded['article_id'];
        }

        if (isset($decoded['value']) && is_numeric($decoded['value'])) {
            return (int) $decoded['value'];
        }

        return 0;
    }
}

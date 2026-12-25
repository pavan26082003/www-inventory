<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 14 Knowledge Base article persistence.
 *
 * Owns cs_kb_articles plus its satellite tables:
 *   cs_kb_article_versions      internal history
 *   cs_kb_article_tags          reusable tag master
 *   cs_kb_article_tag_links     article <-> tag
 *   cs_kb_article_relations     manual related articles
 *   cs_kb_article_products      association with EXISTING cs_products rows
 *
 * ONE article source serves agents and the Help Center. Customer access is
 * decided in SQL, never in a view:
 *
 *   publicScope()  status = 'PUBLISHED' AND visibility = 'PUBLIC' AND the
 *                  owning category and section are both Active and PUBLIC
 *
 * Every customer-facing read goes through publicScope(), so a guessed id or
 * slug cannot reach a draft, an archived article or an internal article.
 *
 * List queries never select the content column (Build 14 requirement 58).
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeArticleModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_kb_articles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const STATUS_DRAFT = 'DRAFT';
    const STATUS_IN_REVIEW = 'IN_REVIEW';
    const STATUS_PUBLISHED = 'PUBLISHED';
    const STATUS_ARCHIVED = 'ARCHIVED';

    const VISIBILITY_PUBLIC = 'PUBLIC';
    const VISIBILITY_INTERNAL = 'INTERNAL';

    /** Columns a list query may select. content is deliberately absent. */
    const LIST_COLUMNS = 'a.id, a.title, a.slug, a.summary, a.status, a.visibility,'
        . ' a.category_id, a.section_id, a.author_id, a.reviewer_id, a.featured,'
        . ' a.display_order, a.version_number, a.view_count, a.helpful_count,'
        . ' a.not_helpful_count, a.published_at, a.submitted_at, a.archived_at,'
        . ' a.created_at, a.updated_at, a.created_by_id, a.updated_by_id';

    public function __construct()
    {
        parent::__construct();
    }

    public static function statuses()
    {
        return array(
            self::STATUS_DRAFT,
            self::STATUS_IN_REVIEW,
            self::STATUS_PUBLISHED,
            self::STATUS_ARCHIVED
        );
    }

    public static function visibilities()
    {
        return array(self::VISIBILITY_PUBLIC, self::VISIBILITY_INTERNAL);
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        foreach (array(
            'cs_kb_categories',
            'cs_kb_sections',
            'cs_kb_articles',
            'cs_kb_article_versions',
            'cs_kb_article_tags',
            'cs_kb_article_tag_links',
            'cs_kb_article_relations',
            'cs_kb_article_products'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /* ==================================================================
     | Shared query scopes
     |================================================================== */

    /**
     * Article builder joined to its category and section.
     *
     * @param string $select
     * @return \CodeIgniter\Database\BaseBuilder
     */
    protected function articleBuilder($select = null)
    {
        $builder = $this->db->table('cs_kb_articles a')
            ->select(
                $select !== null
                    ? $select
                    : self::LIST_COLUMNS
                        . ', c.name AS category_name, c.slug AS category_slug,'
                        . ' s.name AS section_name, s.slug AS section_slug',
                false
            )
            ->join('cs_kb_categories c', 'c.id = a.category_id AND c.deleted_at IS NULL', 'left')
            ->join('cs_kb_sections s', 's.id = a.section_id AND s.deleted_at IS NULL', 'left')
            ->where('a.deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('a.workspace_id', $this->brandId())
            ->orWhere('a.workspace_id IS NULL', null, false)
            ->groupEnd();

        return $builder;
    }

    /**
     * The customer-facing boundary. Applied to EVERY Help Center query.
     *
     * @param \CodeIgniter\Database\BaseBuilder $builder
     * @param string $alias
     */
    protected function applyPublicScope($builder, $alias = 'a')
    {
        $builder->where($alias . '.status', self::STATUS_PUBLISHED)
            ->where($alias . '.visibility', self::VISIBILITY_PUBLIC)
            ->where(
                "(c.id IS NULL OR (c.status = 'Active' AND c.visibility = 'PUBLIC'))",
                null,
                false
            )
            ->where(
                "(s.id IS NULL OR (s.status = 'Active' AND s.visibility = 'PUBLIC'))",
                null,
                false
            );

        return $builder;
    }

    /**
     * Agent reading scope: published articles, internal ones only when the
     * caller is allowed to see internal content.
     */
    protected function applyAgentScope($builder, $includeInternal = true, $alias = 'a')
    {
        $builder->where($alias . '.status', self::STATUS_PUBLISHED);

        if (!$includeInternal) {
            $builder->where($alias . '.visibility', self::VISIBILITY_PUBLIC);
        }

        return $builder;
    }

    /* ==================================================================
     | Internal management reads
     |================================================================== */

    /**
     * Paginated management list.
     *
     * @param array $filters search, status, visibility, category_id,
     *                       section_id, product_id, author_id
     * @param int $page
     * @param int $perPage
     * @return array rows + pagination meta
     */
    public function listArticles(array $filters = array(), $page = 1, $perPage = 25)
    {
        $page = max(1, (int) $page);
        $perPage = in_array((int) $perPage, array(10, 25, 50, 100), true)
            ? (int) $perPage
            : 25;

        if (!$this->isReady()) {
            return array(
                'rows' => array(),
                'page' => $page,
                'per_page' => $perPage,
                'total' => 0,
                'total_pages' => 0
            );
        }

        $countBuilder = $this->articleBuilder('a.id');
        $this->applyListFilters($countBuilder, $filters);
        $total = (int) $countBuilder->countAllResults(false);

        $rows = $countBuilder
            ->select(
                self::LIST_COLUMNS
                . ', c.name AS category_name, c.slug AS category_slug,'
                . ' s.name AS section_name, s.slug AS section_slug',
                false
            )
            ->orderBy('a.updated_at', 'DESC')
            ->orderBy('a.id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        return array(
            'rows' => $rows,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0
        );
    }

    /**
     * @param \CodeIgniter\Database\BaseBuilder $builder
     * @param array $filters
     */
    protected function applyListFilters($builder, array $filters)
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        if ($search !== '') {
            $like = $this->db->escapeLikeString(strtolower($search));
            $builder->where(
                "(LOWER(a.title) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(a.summary, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(a.slug) LIKE '%" . $like . "%')",
                null,
                false
            );
        }

        if (
            isset($filters['status'])
            && in_array((string) $filters['status'], self::statuses(), true)
        ) {
            $builder->where('a.status', (string) $filters['status']);
        }

        if (
            isset($filters['visibility'])
            && in_array((string) $filters['visibility'], self::visibilities(), true)
        ) {
            $builder->where('a.visibility', (string) $filters['visibility']);
        }

        if (!empty($filters['category_id'])) {
            $builder->where('a.category_id', (int) $filters['category_id']);
        }

        if (!empty($filters['section_id'])) {
            $builder->where('a.section_id', (int) $filters['section_id']);
        }

        if (!empty($filters['author_id'])) {
            $builder->where('a.author_id', (string) $filters['author_id']);
        }

        if (!empty($filters['product_id'])) {
            $builder->where(
                'EXISTS (SELECT 1 FROM cs_kb_article_products ap'
                . ' WHERE ap.article_id = a.id AND ap.product_id = '
                . (int) $filters['product_id'] . ')',
                null,
                false
            );
        }

        return $builder;
    }

    /**
     * Full internal article row including content. Management use only.
     */
    public function getArticle($articleId)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->articleBuilder(
            'a.*, c.name AS category_name, c.slug AS category_slug,'
            . ' c.visibility AS category_visibility, c.status AS category_status,'
            . ' s.name AS section_name, s.slug AS section_slug,'
            . ' s.visibility AS section_visibility, s.status AS section_status'
        )
            ->where('a.id', $articleId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Published article for an agent (ticket panel, preview, insertion).
     * Returns null for drafts and, when $includeInternal is false, for
     * internal articles.
     */
    public function getPublishedArticleForAgent($articleId, $includeInternal = true)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return null;
        }

        $builder = $this->articleBuilder(
            'a.*, c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug'
        )->where('a.id', $articleId);

        $this->applyAgentScope($builder, $includeInternal);

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /* ==================================================================
     | Help Center reads (public scope only)
     |================================================================== */

    public function getPublicArticleBySlug($slug)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return null;
        }

        $builder = $this->articleBuilder(
            'a.*, c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug'
        )->where('a.slug', $slug);

        $this->applyPublicScope($builder);

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function getPublicArticleById($articleId)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return null;
        }

        $builder = $this->articleBuilder(
            'a.*, c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug'
        )->where('a.id', $articleId);

        $this->applyPublicScope($builder);

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Published public articles, optionally inside one category or section.
     *
     * @param array $filters category_id, section_id, featured
     * @param string $order popular|recent|featured|title
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function listPublicArticles(array $filters = array(), $order = 'recent', $limit = 20, $offset = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        $builder = $this->articleBuilder(
            self::LIST_COLUMNS
            . ', c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug'
        );

        $this->applyPublicScope($builder);

        if (!empty($filters['category_id'])) {
            $builder->where('a.category_id', (int) $filters['category_id']);
        }

        if (!empty($filters['section_id'])) {
            $builder->where('a.section_id', (int) $filters['section_id']);
        }

        if (!empty($filters['featured'])) {
            $builder->where('a.featured', 1);
        }

        if (!empty($filters['exclude_id'])) {
            $builder->where('a.id !=', (int) $filters['exclude_id']);
        }

        switch ((string) $order) {
            case 'popular':
                $builder->orderBy('a.view_count', 'DESC')
                    ->orderBy('a.helpful_count', 'DESC');
                break;

            case 'featured':
                $builder->orderBy('a.featured', 'DESC')
                    ->orderBy('a.display_order', 'ASC')
                    ->orderBy('a.published_at', 'DESC');
                break;

            case 'title':
                $builder->orderBy('a.title', 'ASC');
                break;

            case 'recent':
            default:
                $builder->orderBy('a.updated_at', 'DESC')
                    ->orderBy('a.published_at', 'DESC');
                break;
        }

        return $builder
            ->orderBy('a.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    public function countPublicArticles(array $filters = array())
    {
        if (!$this->isReady()) {
            return 0;
        }

        $builder = $this->articleBuilder('a.id');
        $this->applyPublicScope($builder);

        if (!empty($filters['category_id'])) {
            $builder->where('a.category_id', (int) $filters['category_id']);
        }

        if (!empty($filters['section_id'])) {
            $builder->where('a.section_id', (int) $filters['section_id']);
        }

        return (int) $builder->countAllResults();
    }

    /* ==================================================================
     | Search
     |================================================================== */

    /**
     * Weighted token search.
     *
     * Ranking follows the Build 14 requirement order: an exact title match
     * wins, then title keywords, then tags, then summary, then category /
     * section / product names, then body content. Popularity and helpfulness
     * are bounded secondary signals, so a much-viewed article can never
     * outrank a genuine title match.
     *
     * @param array $tokens lower-cased tokens, already normalised
     * @param array $options exact_query, scope (public|agent),
     *                       include_internal, category_id, section_id,
     *                       product_id, limit, offset
     * @return array rows with relevance_score
     */
    public function searchArticles(array $tokens, array $options = array())
    {
        if (!$this->isReady() || empty($tokens)) {
            return array();
        }

        $tokens = array_slice(array_values($tokens), 0, 6);
        $limit = isset($options['limit']) ? max(1, min(50, (int) $options['limit'])) : 10;
        $offset = isset($options['offset']) ? max(0, (int) $options['offset']) : 0;
        $scope = isset($options['scope']) ? (string) $options['scope'] : 'public';

        $score = array();
        $match = array();

        $exact = isset($options['exact_query']) ? trim(strtolower((string) $options['exact_query'])) : '';

        if ($exact !== '') {
            $score[] = "(CASE WHEN LOWER(a.title) = '"
                . $this->db->escapeString($exact) . "' THEN 120 ELSE 0 END)";
            $score[] = "(CASE WHEN LOWER(a.title) LIKE '%"
                . $this->db->escapeLikeString($exact) . "%' THEN 40 ELSE 0 END)";
        }

        foreach ($tokens as $token) {
            $like = $this->db->escapeLikeString((string) $token);

            $tagExists = "EXISTS (SELECT 1 FROM cs_kb_article_tag_links tl"
                . " INNER JOIN cs_kb_article_tags tg ON tg.id = tl.tag_id"
                . " WHERE tl.article_id = a.id AND LOWER(tg.name) LIKE '%" . $like . "%')";

            $productExists = "EXISTS (SELECT 1 FROM cs_kb_article_products ap"
                . " INNER JOIN cs_products p ON p.id = ap.product_id"
                . " WHERE ap.article_id = a.id AND ("
                . "LOWER(COALESCE(p.product_name, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(p.product_code, '')) LIKE '%" . $like . "%'))";

            $score[] = "(CASE WHEN LOWER(a.title) LIKE '%" . $like . "%' THEN 20 ELSE 0 END)";
            $score[] = '(CASE WHEN ' . $tagExists . ' THEN 12 ELSE 0 END)';
            $score[] = "(CASE WHEN LOWER(COALESCE(a.summary, '')) LIKE '%" . $like . "%' THEN 8 ELSE 0 END)";
            $score[] = '(CASE WHEN ' . $productExists . ' THEN 6 ELSE 0 END)';
            $score[] = "(CASE WHEN LOWER(COALESCE(c.name, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(s.name, '')) LIKE '%" . $like . "%' THEN 5 ELSE 0 END)";
            $score[] = "(CASE WHEN LOWER(COALESCE(a.content, '')) LIKE '%" . $like . "%' THEN 3 ELSE 0 END)";

            $match[] = "(LOWER(a.title) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(a.summary, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(a.content, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(c.name, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(s.name, '')) LIKE '%" . $like . "%'"
                . ' OR ' . $tagExists
                . ' OR ' . $productExists . ')';
        }

        /* Bounded secondary signals. */
        $score[] = '(LEAST(a.view_count, 100) * 0.03)';
        $score[] = '(CASE WHEN (a.helpful_count + a.not_helpful_count) >= 3'
            . ' THEN (a.helpful_count / (a.helpful_count + a.not_helpful_count)) * 4'
            . ' ELSE 0 END)';
        $score[] = '(CASE WHEN a.featured = 1 THEN 2 ELSE 0 END)';

        $builder = $this->articleBuilder(
            self::LIST_COLUMNS
            . ', c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug,'
            . ' (' . implode(' + ', $score) . ') AS relevance_score'
        );

        if ($scope === 'agent') {
            $this->applyAgentScope(
                $builder,
                !empty($options['include_internal'])
            );
        } else {
            $this->applyPublicScope($builder);
        }

        $builder->where('(' . implode(' OR ', $match) . ')', null, false);

        if (!empty($options['category_id'])) {
            $builder->where('a.category_id', (int) $options['category_id']);
        }

        if (!empty($options['section_id'])) {
            $builder->where('a.section_id', (int) $options['section_id']);
        }

        if (!empty($options['product_id'])) {
            $builder->where(
                'EXISTS (SELECT 1 FROM cs_kb_article_products ap2'
                . ' WHERE ap2.article_id = a.id AND ap2.product_id = '
                . (int) $options['product_id'] . ')',
                null,
                false
            );
        }

        if (!empty($options['exclude_id'])) {
            $builder->where('a.id !=', (int) $options['exclude_id']);
        }

        return $builder
            ->orderBy('relevance_score', 'DESC')
            ->orderBy('a.featured', 'DESC')
            ->orderBy('a.view_count', 'DESC')
            ->orderBy('a.updated_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    /**
     * Total matches for a token search, used for pagination and for the
     * result_count stored on the search log.
     */
    public function countSearchArticles(array $tokens, array $options = array())
    {
        if (!$this->isReady() || empty($tokens)) {
            return 0;
        }

        $tokens = array_slice(array_values($tokens), 0, 6);
        $scope = isset($options['scope']) ? (string) $options['scope'] : 'public';
        $match = array();

        foreach ($tokens as $token) {
            $like = $this->db->escapeLikeString((string) $token);

            $match[] = "(LOWER(a.title) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(a.summary, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(a.content, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(c.name, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(s.name, '')) LIKE '%" . $like . "%'"
                . " OR EXISTS (SELECT 1 FROM cs_kb_article_tag_links tl"
                . " INNER JOIN cs_kb_article_tags tg ON tg.id = tl.tag_id"
                . " WHERE tl.article_id = a.id AND LOWER(tg.name) LIKE '%" . $like . "%')"
                . " OR EXISTS (SELECT 1 FROM cs_kb_article_products ap"
                . " INNER JOIN cs_products p ON p.id = ap.product_id"
                . " WHERE ap.article_id = a.id AND ("
                . "LOWER(COALESCE(p.product_name, '')) LIKE '%" . $like . "%'"
                . " OR LOWER(COALESCE(p.product_code, '')) LIKE '%" . $like . "%')))";
        }

        $builder = $this->articleBuilder('a.id');

        if ($scope === 'agent') {
            $this->applyAgentScope($builder, !empty($options['include_internal']));
        } else {
            $this->applyPublicScope($builder);
        }

        $builder->where('(' . implode(' OR ', $match) . ')', null, false);

        if (!empty($options['category_id'])) {
            $builder->where('a.category_id', (int) $options['category_id']);
        }

        if (!empty($options['product_id'])) {
            $builder->where(
                'EXISTS (SELECT 1 FROM cs_kb_article_products ap2'
                . ' WHERE ap2.article_id = a.id AND ap2.product_id = '
                . (int) $options['product_id'] . ')',
                null,
                false
            );
        }

        if (!empty($options['exclude_id'])) {
            $builder->where('a.id !=', (int) $options['exclude_id']);
        }

        return (int) $builder->countAllResults();
    }

    /* ==================================================================
     | Writes
     |================================================================== */

    public function slugExists($slug, $ignoreId = 0)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return false;
        }

        $builder = $this->db->table('cs_kb_articles')
            ->where('slug', $slug)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ((int) $ignoreId > 0) {
            $builder->where('id !=', (int) $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Insert or update the article row itself. Workflow transitions, version
     * snapshots and satellite rows are orchestrated by KnowledgeBaseService.
     *
     * @param array $data
     * @param string|null $actorId
     * @return int article id
     */
    public function saveArticle(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 14 Knowledge Base tables are not installed.'
            );
        }

        $articleId = isset($data['id']) ? (int) $data['id'] : 0;
        $title = trim((string) (isset($data['title']) ? $data['title'] : ''));

        if ($title === '') {
            throw new \InvalidArgumentException('Article title is required.');
        }

        $slug = trim((string) (isset($data['slug']) ? $data['slug'] : ''));

        if ($slug === '') {
            throw new \InvalidArgumentException('Article slug could not be generated.');
        }

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'category_id' => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            'section_id' => !empty($data['section_id']) ? (int) $data['section_id'] : null,
            'title' => substr($title, 0, 255),
            'slug' => substr($slug, 0, 190),
            'summary' => isset($data['summary']) && trim((string) $data['summary']) !== ''
                ? substr(trim((string) $data['summary']), 0, 500)
                : null,
            'content' => isset($data['content']) ? (string) $data['content'] : null,
            'visibility' => in_array(
                isset($data['visibility']) ? (string) $data['visibility'] : '',
                self::visibilities(),
                true
            )
                ? (string) $data['visibility']
                : self::VISIBILITY_PUBLIC,
            'featured' => !empty($data['featured']) ? 1 : 0,
            'display_order' => isset($data['display_order'])
                ? max(0, (int) $data['display_order'])
                : 100,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if (isset($data['status']) && in_array((string) $data['status'], self::statuses(), true)) {
            $payload['status'] = (string) $data['status'];
        }

        if (array_key_exists('version_number', $data)) {
            $payload['version_number'] = max(1, (int) $data['version_number']);
        }

        if ($articleId > 0) {
            if (!$this->getArticle($articleId)) {
                throw new \RuntimeException('Knowledge Base article was not found.');
            }

            $this->db->table('cs_kb_articles')
                ->where('id', $articleId)
                ->update($payload);

            return $articleId;
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();
        $payload['status'] = isset($payload['status']) ? $payload['status'] : self::STATUS_DRAFT;
        $payload['author_id'] = isset($data['author_id']) && (string) $data['author_id'] !== ''
            ? (string) $data['author_id']
            : ($actorId !== null ? (string) $actorId : null);
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;
        $payload['version_number'] = 1;

        $this->db->table('cs_kb_articles')->insert($payload);

        return (int) $this->db->insertID();
    }

    /**
     * Apply a workflow transition. Only whitelisted columns are writable here,
     * so a transition can never quietly rewrite article content.
     */
    public function updateWorkflow($articleId, array $fields)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $allowed = array(
            'status',
            'visibility',
            'reviewer_id',
            'submitted_at',
            'reviewed_at',
            'published_at',
            'archived_at',
            'featured',
            'updated_by_id'
        );

        $payload = array();

        foreach ($allowed as $column) {
            if (array_key_exists($column, $fields)) {
                $payload[$column] = $fields[$column];
            }
        }

        if (empty($payload)) {
            return false;
        }

        $payload['updated_at'] = date('Y-m-d H:i:s');

        return (bool) $this->db->table('cs_kb_articles')
            ->where('id', $articleId)
            ->where('deleted_at IS NULL', null, false)
            ->update($payload);
    }

    /**
     * Bounded counter maintenance for the denormalised article counters.
     */
    public function incrementCounter($articleId, $column, $delta = 1)
    {
        $articleId = (int) $articleId;
        $allowed = array('view_count', 'helpful_count', 'not_helpful_count');

        if ($articleId <= 0 || !in_array((string) $column, $allowed, true)) {
            return false;
        }

        if (!$this->isReady()) {
            return false;
        }

        $delta = (int) $delta;

        if ($delta === 0) {
            return false;
        }

        $expression = $delta > 0
            ? $column . ' + ' . $delta
            : 'GREATEST(CAST(' . $column . ' AS SIGNED) - ' . abs($delta) . ', 0)';

        return (bool) $this->db->table('cs_kb_articles')
            ->set($column, $expression, false)
            ->where('id', $articleId)
            ->update();
    }

    /* ==================================================================
     | Versions (internal only)
     |================================================================== */

    /**
     * Snapshot the CURRENT stored state of an article before it is overwritten.
     */
    public function addVersionSnapshot(array $article, $changeReason = null, $actorId = null)
    {
        if (!$this->isReady() || empty($article['id'])) {
            return 0;
        }

        $versionNumber = isset($article['version_number'])
            ? max(1, (int) $article['version_number'])
            : 1;

        $existing = $this->db->table('cs_kb_article_versions')
            ->where('article_id', (int) $article['id'])
            ->where('version_number', $versionNumber)
            ->countAllResults();

        if ($existing > 0) {
            return 0;
        }

        $this->db->table('cs_kb_article_versions')->insert(
            array(
                'article_id' => (int) $article['id'],
                'version_number' => $versionNumber,
                'title' => isset($article['title']) ? substr((string) $article['title'], 0, 255) : '',
                'summary' => isset($article['summary']) && $article['summary'] !== null
                    ? substr((string) $article['summary'], 0, 500)
                    : null,
                'content' => isset($article['content']) ? (string) $article['content'] : null,
                'status' => isset($article['status']) ? (string) $article['status'] : null,
                'visibility' => isset($article['visibility']) ? (string) $article['visibility'] : null,
                'change_reason' => $changeReason !== null && trim((string) $changeReason) !== ''
                    ? substr(trim((string) $changeReason), 0, 500)
                    : null,
                'changed_by_id' => $actorId !== null ? (string) $actorId : null,
                'created_at' => date('Y-m-d H:i:s')
            )
        );

        return (int) $this->db->insertID();
    }

    public function listVersions($articleId, $limit = 50)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_kb_article_versions')
            ->select(
                'id, article_id, version_number, title, summary, status, visibility,'
                . ' change_reason, changed_by_id, created_at',
                false
            )
            ->where('article_id', $articleId)
            ->orderBy('version_number', 'DESC')
            ->limit(max(1, min(200, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    public function getVersion($versionId, $articleId = 0)
    {
        $versionId = (int) $versionId;

        if ($versionId <= 0 || !$this->isReady()) {
            return null;
        }

        $builder = $this->db->table('cs_kb_article_versions')
            ->where('id', $versionId);

        if ((int) $articleId > 0) {
            $builder->where('article_id', (int) $articleId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /* ==================================================================
     | Tags
     |================================================================== */

    public function listTags($limit = 200)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_kb_article_tags')
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('usage_count', 'DESC')
            ->orderBy('name', 'ASC')
            ->limit(max(1, min(500, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Resolve a tag name to a reusable tag row, creating it once if needed.
     */
    public function ensureTag($name, $slug)
    {
        $name = trim((string) $name);
        $slug = trim((string) $slug);

        if ($name === '' || $slug === '' || !$this->isReady()) {
            return 0;
        }

        $existing = $this->db->table('cs_kb_article_tags')
            ->where('slug', $slug)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($existing) {
            return (int) $existing['id'];
        }

        $this->db->table('cs_kb_article_tags')->insert(
            array(
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'name' => substr($name, 0, 100),
                'slug' => substr($slug, 0, 120),
                'usage_count' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        return (int) $this->db->insertID();
    }

    /**
     * Replace the tag links of one article.
     *
     * @param int $articleId
     * @param array $tagIds
     */
    public function syncTagLinks($articleId, array $tagIds)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $tagIds = array_values(array_unique(array_filter(array_map('intval', $tagIds))));

        $this->db->table('cs_kb_article_tag_links')
            ->where('article_id', $articleId)
            ->delete();

        $now = date('Y-m-d H:i:s');

        foreach ($tagIds as $tagId) {
            $this->db->table('cs_kb_article_tag_links')->insert(
                array(
                    'article_id' => $articleId,
                    'tag_id' => $tagId,
                    'created_at' => $now
                )
            );
        }

        $this->refreshTagUsageCounts();

        return true;
    }

    /**
     * Recompute usage_count from the link table so the number always matches
     * reality, even after an article is deleted.
     */
    protected function refreshTagUsageCounts()
    {
        if (!$this->isReady()) {
            return;
        }

        $this->db->query(
            'UPDATE cs_kb_article_tags t SET t.usage_count = ('
            . ' SELECT COUNT(*) FROM cs_kb_article_tag_links l'
            . ' INNER JOIN cs_kb_articles a ON a.id = l.article_id AND a.deleted_at IS NULL'
            . ' WHERE l.tag_id = t.id)'
        );
    }

    public function getTagsForArticle($articleId)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_kb_article_tag_links l')
            ->select('t.id, t.name, t.slug', false)
            ->join('cs_kb_article_tags t', 't.id = l.tag_id', 'inner')
            ->where('l.article_id', $articleId)
            ->orderBy('t.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Tags for many articles in ONE query (avoids N+1 on list screens).
     *
     * @param array $articleIds
     * @return array article_id => array of tag names
     */
    public function getTagsForArticles(array $articleIds)
    {
        $articleIds = array_values(array_unique(array_filter(array_map('intval', $articleIds))));

        if (empty($articleIds) || !$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_kb_article_tag_links l')
            ->select('l.article_id, t.name, t.slug', false)
            ->join('cs_kb_article_tags t', 't.id = l.tag_id', 'inner')
            ->whereIn('l.article_id', $articleIds)
            ->orderBy('t.name', 'ASC')
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $map[(int) $row['article_id']][] = array(
                'name' => (string) $row['name'],
                'slug' => (string) $row['slug']
            );
        }

        return $map;
    }

    /* ==================================================================
     | Products
     |================================================================== */

    public function syncProducts($articleId, array $productIds)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));

        $this->db->table('cs_kb_article_products')
            ->where('article_id', $articleId)
            ->delete();

        $now = date('Y-m-d H:i:s');

        foreach ($productIds as $productId) {
            $this->db->table('cs_kb_article_products')->insert(
                array(
                    'article_id' => $articleId,
                    'product_id' => $productId,
                    'created_at' => $now
                )
            );
        }

        return true;
    }

    public function getProductIdsForArticle($articleId)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_kb_article_products')
            ->select('product_id')
            ->where('article_id', $articleId)
            ->get()
            ->getResultArray();

        $ids = array();

        foreach ($rows as $row) {
            $ids[] = (int) $row['product_id'];
        }

        return $ids;
    }

    /**
     * Product names for many articles in one query.
     *
     * @param array $articleIds
     * @return array article_id => array(array(id, name, code))
     */
    public function getProductsForArticles(array $articleIds)
    {
        $articleIds = array_values(array_unique(array_filter(array_map('intval', $articleIds))));

        if (empty($articleIds) || !$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_kb_article_products ap')
            ->select('ap.article_id, p.id, p.product_name, p.product_code', false)
            ->join('cs_products p', 'p.id = ap.product_id AND p.deleted_at IS NULL', 'inner')
            ->whereIn('ap.article_id', $articleIds)
            ->orderBy('p.product_name', 'ASC')
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $map[(int) $row['article_id']][] = array(
                'id' => (int) $row['id'],
                'name' => (string) $row['product_name'],
                'code' => (string) $row['product_code']
            );
        }

        return $map;
    }

    /* ==================================================================
     | Related articles
     |================================================================== */

    public function syncRelations($articleId, array $relatedIds)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $relatedIds = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $relatedIds),
                    function ($id) use ($articleId) {
                        return $id > 0 && $id !== $articleId;
                    }
                )
            )
        );

        $this->db->table('cs_kb_article_relations')
            ->where('article_id', $articleId)
            ->delete();

        $order = 1;
        $now = date('Y-m-d H:i:s');

        foreach ($relatedIds as $relatedId) {
            if (!$this->getArticle($relatedId)) {
                continue;
            }

            $this->db->table('cs_kb_article_relations')->insert(
                array(
                    'article_id' => $articleId,
                    'related_article_id' => $relatedId,
                    'display_order' => $order,
                    'created_at' => $now
                )
            );

            $order++;
        }

        return true;
    }

    /**
     * Manually related articles.
     *
     * @param int $articleId
     * @param string $scope public|agent|internal
     * @param bool $includeInternal only used for the agent scope
     * @return array
     */
    public function getRelatedArticles($articleId, $scope = 'public', $includeInternal = true)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_article_relations r')
            ->select(
                'a.id, a.title, a.slug, a.summary, a.status, a.visibility,'
                . ' a.view_count, a.helpful_count, r.display_order,'
                . ' c.name AS category_name, c.slug AS category_slug,'
                . ' s.name AS section_name, s.slug AS section_slug',
                false
            )
            ->join('cs_kb_articles a', 'a.id = r.related_article_id AND a.deleted_at IS NULL', 'inner')
            ->join('cs_kb_categories c', 'c.id = a.category_id AND c.deleted_at IS NULL', 'left')
            ->join('cs_kb_sections s', 's.id = a.section_id AND s.deleted_at IS NULL', 'left')
            ->where('r.article_id', $articleId);

        if ($scope === 'public') {
            $this->applyPublicScope($builder);
        } elseif ($scope === 'agent') {
            $this->applyAgentScope($builder, $includeInternal);
        }

        return $builder
            ->orderBy('r.display_order', 'ASC')
            ->orderBy('a.title', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getRelatedIds($articleId)
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_kb_article_relations')
            ->select('related_article_id')
            ->where('article_id', $articleId)
            ->orderBy('display_order', 'ASC')
            ->get()
            ->getResultArray();

        $ids = array();

        foreach ($rows as $row) {
            $ids[] = (int) $row['related_article_id'];
        }

        return $ids;
    }

    /**
     * Distinct article authors for the author filter, labelled from the
     * existing people directory when a match exists.
     *
     * @return array array(array(id, label))
     */
    public function listAuthors()
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_kb_articles a')
            ->select('DISTINCT a.author_id AS author_id', false)
            ->where('a.deleted_at IS NULL', null, false)
            ->where('a.author_id IS NOT NULL', null, false)
            ->where("a.author_id != ''", null, false)
            ->where('a.workspace_id', $this->brandId())
            ->orderBy('a.author_id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return array();
        }

        $labels = array();

        if ($this->db->tableExists('cs_people')) {
            $ids = array();

            foreach ($rows as $row) {
                $ids[] = (string) $row['author_id'];
            }

            $people = $this->db->table('cs_people')
                ->select('factor_user_id, display_name', false)
                ->whereIn('factor_user_id', $ids)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($people as $person) {
                $labels[(string) $person['factor_user_id']] = (string) $person['display_name'];
            }
        }

        $authors = array();

        foreach ($rows as $row) {
            $authorId = (string) $row['author_id'];

            $authors[] = array(
                'id' => $authorId,
                'label' => isset($labels[$authorId]) ? $labels[$authorId] : $authorId
            );
        }

        return $authors;
    }

    /**
     * Published articles associated with one existing product / module.
     *
     * Used as the fallback for ticket suggestions when the ticket wording
     * matches nothing but the ticket product does.
     *
     * @param int $productId
     * @param string $scope public|agent
     * @param bool $includeInternal
     * @param int $limit
     * @return array
     */
    public function listByProduct($productId, $scope = 'public', $includeInternal = true, $limit = 5)
    {
        $productId = (int) $productId;

        if ($productId <= 0 || !$this->isReady()) {
            return array();
        }

        $builder = $this->articleBuilder(
            self::LIST_COLUMNS
            . ', c.name AS category_name, c.slug AS category_slug,'
            . ' s.name AS section_name, s.slug AS section_slug'
        )->where(
            'EXISTS (SELECT 1 FROM cs_kb_article_products ap'
            . ' WHERE ap.article_id = a.id AND ap.product_id = ' . $productId . ')',
            null,
            false
        );

        if ($scope === 'agent') {
            $this->applyAgentScope($builder, $includeInternal);
        } else {
            $this->applyPublicScope($builder);
        }

        return $builder
            ->orderBy('a.featured', 'DESC')
            ->orderBy('a.view_count', 'DESC')
            ->orderBy('a.updated_at', 'DESC')
            ->limit(max(1, min(50, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Lightweight picker list for the editor (relation selection).
     */
    public function listPickerArticles($excludeId = 0, $limit = 300)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->articleBuilder('a.id, a.title, a.status, a.visibility')
            ->orderBy('a.title', 'ASC')
            ->limit(max(1, min(1000, (int) $limit)));

        if ((int) $excludeId > 0) {
            $builder->where('a.id !=', (int) $excludeId);
        }

        return $builder->get()->getResultArray();
    }
}

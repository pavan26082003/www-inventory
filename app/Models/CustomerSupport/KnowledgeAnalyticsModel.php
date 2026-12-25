<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 14 Knowledge Base activity and analytics persistence.
 *
 * Owns the four measurement tables:
 *   cs_kb_article_views      one row per real read, with its source
 *   cs_kb_article_feedback   Was this helpful?, one row per voter per article
 *   cs_kb_search_logs        every search, including zero-result searches
 *   cs_kb_article_usage      article inserted into a ticket / macro / rule
 *
 * Every figure returned here is aggregated in SQL from those rows or from the
 * counters they maintain on cs_kb_articles. Nothing is estimated.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeAnalyticsModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_kb_article_views';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const SOURCE_HELP_CENTER = 'HELP_CENTER';
    const SOURCE_AGENT = 'AGENT';
    const SOURCE_TICKET = 'TICKET';
    const SOURCE_MACRO = 'MACRO';
    const SOURCE_AUTOMATION = 'AUTOMATION';

    const USAGE_LINK = 'LINK_INSERTED';
    const USAGE_CONTENT = 'CONTENT_INSERTED';

    /** @var KnowledgeArticleModel */
    protected $articleModel;

    public function __construct()
    {
        parent::__construct();
        $this->articleModel = new KnowledgeArticleModel();
    }

    public static function sources()
    {
        return array(
            self::SOURCE_HELP_CENTER,
            self::SOURCE_AGENT,
            self::SOURCE_TICKET,
            self::SOURCE_MACRO,
            self::SOURCE_AUTOMATION
        );
    }

    public static function usageTypes()
    {
        return array(self::USAGE_LINK, self::USAGE_CONTENT);
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        foreach (array(
            'cs_kb_article_views',
            'cs_kb_article_feedback',
            'cs_kb_search_logs',
            'cs_kb_article_usage'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    protected function normalizeSource($source)
    {
        $source = strtoupper(trim((string) $source));

        return in_array($source, self::sources(), true)
            ? $source
            : self::SOURCE_HELP_CENTER;
    }

    /* ==================================================================
     | Writes
     |================================================================== */

    /**
     * Record one real article read.
     *
     * Internal management previews never call this, so editing an article can
     * never inflate its view count.
     *
     * @param int $articleId
     * @param string $source HELP_CENTER | AGENT | TICKET
     * @param array $context customer_id, factor_user_id, ticket_id
     * @return bool
     */
    public function recordView($articleId, $source = self::SOURCE_HELP_CENTER, array $context = array())
    {
        $articleId = (int) $articleId;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $this->db->table('cs_kb_article_views')->insert(
            array(
                'article_id' => $articleId,
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'source' => $this->normalizeSource($source),
                'customer_id' => !empty($context['customer_id']) ? (int) $context['customer_id'] : null,
                'factor_user_id' => isset($context['factor_user_id'])
                    && (string) $context['factor_user_id'] !== ''
                    ? substr((string) $context['factor_user_id'], 0, 100)
                    : null,
                'ticket_id' => !empty($context['ticket_id']) ? (int) $context['ticket_id'] : null,
                'created_at' => date('Y-m-d H:i:s')
            )
        );

        $this->articleModel->incrementCounter($articleId, 'view_count', 1);

        return true;
    }

    /**
     * Store a helpful / not helpful vote.
     *
     * voter_hash carries the identity, so a second vote from the same reader
     * updates the existing row instead of stacking votes. Changing a vote
     * moves the counters, it never double counts.
     *
     * @param int $articleId
     * @param bool $isHelpful
     * @param array $context voter_hash (required), source, customer_id,
     *                       customer_company_id, factor_user_id, comment
     * @return array recorded / changed / vote
     */
    public function saveFeedback($articleId, $isHelpful, array $context = array())
    {
        $articleId = (int) $articleId;
        $isHelpful = $isHelpful ? 1 : 0;
        $voterHash = isset($context['voter_hash']) ? (string) $context['voter_hash'] : '';

        if ($articleId <= 0 || $voterHash === '' || !$this->isReady()) {
            return array('recorded' => false, 'changed' => false, 'vote' => null);
        }

        $existing = $this->db->table('cs_kb_article_feedback')
            ->where('article_id', $articleId)
            ->where('voter_hash', $voterHash)
            ->get()
            ->getRowArray();

        $comment = isset($context['comment']) && trim((string) $context['comment']) !== ''
            ? substr(trim((string) $context['comment']), 0, 500)
            : null;

        if ($existing) {
            if ((int) $existing['is_helpful'] === $isHelpful) {
                return array('recorded' => true, 'changed' => false, 'vote' => $isHelpful);
            }

            $this->db->table('cs_kb_article_feedback')
                ->where('id', (int) $existing['id'])
                ->update(
                    array(
                        'is_helpful' => $isHelpful,
                        'comment' => $comment,
                        'updated_at' => date('Y-m-d H:i:s')
                    )
                );

            if ($isHelpful === 1) {
                $this->articleModel->incrementCounter($articleId, 'helpful_count', 1);
                $this->articleModel->incrementCounter($articleId, 'not_helpful_count', -1);
            } else {
                $this->articleModel->incrementCounter($articleId, 'not_helpful_count', 1);
                $this->articleModel->incrementCounter($articleId, 'helpful_count', -1);
            }

            return array('recorded' => true, 'changed' => true, 'vote' => $isHelpful);
        }

        $this->db->table('cs_kb_article_feedback')->insert(
            array(
                'article_id' => $articleId,
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'is_helpful' => $isHelpful,
                'source' => $this->normalizeSource(
                    isset($context['source']) ? $context['source'] : self::SOURCE_HELP_CENTER
                ),
                'customer_id' => !empty($context['customer_id']) ? (int) $context['customer_id'] : null,
                'customer_company_id' => !empty($context['customer_company_id'])
                    ? (int) $context['customer_company_id']
                    : null,
                'factor_user_id' => isset($context['factor_user_id'])
                    && (string) $context['factor_user_id'] !== ''
                    ? substr((string) $context['factor_user_id'], 0, 100)
                    : null,
                'voter_hash' => substr($voterHash, 0, 64),
                'comment' => $comment,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $this->articleModel->incrementCounter(
            $articleId,
            $isHelpful === 1 ? 'helpful_count' : 'not_helpful_count',
            1
        );

        return array('recorded' => true, 'changed' => true, 'vote' => $isHelpful);
    }

    /**
     * Log one search, including searches that returned nothing.
     *
     * @param array $data query_text, normalized_query, result_count, source,
     *                    customer_id, factor_user_id, ticket_id
     * @return bool
     */
    public function logSearch(array $data)
    {
        $queryText = isset($data['query_text']) ? trim((string) $data['query_text']) : '';

        if ($queryText === '' || !$this->isReady()) {
            return false;
        }

        $normalized = isset($data['normalized_query'])
            ? (string) $data['normalized_query']
            : strtolower($queryText);

        $this->db->table('cs_kb_search_logs')->insert(
            array(
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'query_text' => substr($queryText, 0, 255),
                'normalized_query' => substr($normalized, 0, 255),
                'result_count' => isset($data['result_count']) ? max(0, (int) $data['result_count']) : 0,
                'source' => $this->normalizeSource(
                    isset($data['source']) ? $data['source'] : self::SOURCE_HELP_CENTER
                ),
                'customer_id' => !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
                'factor_user_id' => isset($data['factor_user_id'])
                    && (string) $data['factor_user_id'] !== ''
                    ? substr((string) $data['factor_user_id'], 0, 100)
                    : null,
                'ticket_id' => !empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
                'created_at' => date('Y-m-d H:i:s')
            )
        );

        return true;
    }

    /**
     * Log an article being used on a ticket.
     *
     * @param array $data article_id, ticket_id, ticket_number, person_id,
     *                    factor_user_id, usage_type, source
     * @return bool
     */
    public function logUsage(array $data)
    {
        $articleId = isset($data['article_id']) ? (int) $data['article_id'] : 0;

        if ($articleId <= 0 || !$this->isReady()) {
            return false;
        }

        $usageType = isset($data['usage_type'])
            ? strtoupper(trim((string) $data['usage_type']))
            : self::USAGE_LINK;

        if (!in_array($usageType, self::usageTypes(), true)) {
            $usageType = self::USAGE_LINK;
        }

        $this->db->table('cs_kb_article_usage')->insert(
            array(
                'article_id' => $articleId,
                'support_brand_id' => $this->brandId() > 0 ? $this->brandId() : null,
                'ticket_id' => !empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
                'ticket_number' => isset($data['ticket_number'])
                    && trim((string) $data['ticket_number']) !== ''
                    ? substr(trim((string) $data['ticket_number']), 0, 100)
                    : null,
                'person_id' => !empty($data['person_id']) ? (int) $data['person_id'] : null,
                'factor_user_id' => isset($data['factor_user_id'])
                    && (string) $data['factor_user_id'] !== ''
                    ? substr((string) $data['factor_user_id'], 0, 100)
                    : null,
                'usage_type' => $usageType,
                'source' => $this->normalizeSource(
                    isset($data['source']) ? $data['source'] : self::SOURCE_TICKET
                ),
                'created_at' => date('Y-m-d H:i:s')
            )
        );

        return true;
    }

    /* ==================================================================
     | Aggregate reads
     |================================================================== */

    /**
     * Article counts and measured totals for the Overview tab.
     */
    public function getOverview()
    {
        $empty = array(
            'total_articles' => 0,
            'published' => 0,
            'drafts' => 0,
            'in_review' => 0,
            'archived' => 0,
            'public_articles' => 0,
            'internal_articles' => 0,
            'featured' => 0,
            'total_views' => 0,
            'helpful_votes' => 0,
            'not_helpful_votes' => 0,
            'helpful_percent' => 0.0,
            'searches' => 0,
            'zero_result_searches' => 0,
            'zero_result_percent' => 0.0,
            'agent_usage' => 0
        );

        if (!$this->db->tableExists('cs_kb_articles')) {
            return $empty;
        }

        $row = $this->db->table('cs_kb_articles')
            ->select(
                'COUNT(*) AS total_articles,'
                . " SUM(CASE WHEN status = 'PUBLISHED' THEN 1 ELSE 0 END) AS published_count,"
                . " SUM(CASE WHEN status = 'DRAFT' THEN 1 ELSE 0 END) AS draft_count,"
                . " SUM(CASE WHEN status = 'IN_REVIEW' THEN 1 ELSE 0 END) AS review_count,"
                . " SUM(CASE WHEN status = 'ARCHIVED' THEN 1 ELSE 0 END) AS archived_count,"
                . " SUM(CASE WHEN visibility = 'PUBLIC' THEN 1 ELSE 0 END) AS public_count,"
                . " SUM(CASE WHEN visibility = 'INTERNAL' THEN 1 ELSE 0 END) AS internal_count,"
                . ' SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) AS featured_count,'
                . ' SUM(view_count) AS view_total,'
                . ' SUM(helpful_count) AS helpful_total,'
                . ' SUM(not_helpful_count) AS not_helpful_total',
                false
            )
            ->where('deleted_at IS NULL', null, false)
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        if (!$row) {
            return $empty;
        }

        $helpful = (int) $row['helpful_total'];
        $notHelpful = (int) $row['not_helpful_total'];
        $votes = $helpful + $notHelpful;

        $overview = array(
            'total_articles' => (int) $row['total_articles'],
            'published' => (int) $row['published_count'],
            'drafts' => (int) $row['draft_count'],
            'in_review' => (int) $row['review_count'],
            'archived' => (int) $row['archived_count'],
            'public_articles' => (int) $row['public_count'],
            'internal_articles' => (int) $row['internal_count'],
            'featured' => (int) $row['featured_count'],
            'total_views' => (int) $row['view_total'],
            'helpful_votes' => $helpful,
            'not_helpful_votes' => $notHelpful,
            'helpful_percent' => $votes > 0 ? round(($helpful / $votes) * 100, 1) : 0.0,
            'searches' => 0,
            'zero_result_searches' => 0,
            'zero_result_percent' => 0.0,
            'agent_usage' => 0
        );

        if (!$this->isReady()) {
            return $overview;
        }

        $searchRow = $this->db->table('cs_kb_search_logs')
            ->select(
                'COUNT(*) AS search_total,'
                . ' SUM(CASE WHEN result_count = 0 THEN 1 ELSE 0 END) AS zero_total',
                false
            )
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        if ($searchRow) {
            $searches = (int) $searchRow['search_total'];
            $zero = (int) $searchRow['zero_total'];

            $overview['searches'] = $searches;
            $overview['zero_result_searches'] = $zero;
            $overview['zero_result_percent'] = $searches > 0
                ? round(($zero / $searches) * 100, 1)
                : 0.0;
        }

        $overview['agent_usage'] = (int) $this->db->table('cs_kb_article_usage')
            ->where('workspace_id', $this->brandId())
            ->countAllResults();

        return $overview;
    }

    /**
     * Most viewed published articles.
     */
    public function getTopArticles($limit = 10)
    {
        if (!$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        return $this->db->table('cs_kb_articles a')
            ->select(
                'a.id, a.title, a.slug, a.status, a.visibility, a.view_count,'
                . ' a.helpful_count, a.not_helpful_count, c.name AS category_name',
                false
            )
            ->join('cs_kb_categories c', 'c.id = a.category_id AND c.deleted_at IS NULL', 'left')
            ->where('a.deleted_at IS NULL', null, false)
            ->where('a.workspace_id', $this->brandId())
            ->where('a.view_count >', 0)
            ->orderBy('a.view_count', 'DESC')
            ->orderBy('a.helpful_count', 'DESC')
            ->limit(max(1, min(50, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Highest helpful rate, only for articles with enough votes to mean
     * anything (3 or more).
     */
    public function getMostHelpfulArticles($limit = 10)
    {
        if (!$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        return $this->db->table('cs_kb_articles a')
            ->select(
                'a.id, a.title, a.slug, a.status, a.visibility, a.view_count,'
                . ' a.helpful_count, a.not_helpful_count,'
                . ' ROUND(a.helpful_count / (a.helpful_count + a.not_helpful_count) * 100, 1)'
                . ' AS helpful_percent',
                false
            )
            ->where('a.deleted_at IS NULL', null, false)
            ->where('a.workspace_id', $this->brandId())
            ->where('(a.helpful_count + a.not_helpful_count) >= 3', null, false)
            ->orderBy('helpful_percent', 'DESC')
            ->orderBy('a.helpful_count', 'DESC')
            ->limit(max(1, min(50, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Top search terms that returned at least one result.
     */
    public function getTopSearchTerms($limit = 10, $days = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_search_logs')
            ->select(
                'normalized_query, MAX(query_text) AS query_text,'
                . ' COUNT(*) AS search_count, MAX(created_at) AS last_searched,'
                . ' MAX(result_count) AS best_result_count',
                false
            )
            ->where('workspace_id', $this->brandId())
            ->where('result_count >', 0);

        if ((int) $days > 0) {
            $builder->where(
                'created_at >= DATE_SUB(NOW(), INTERVAL ' . (int) $days . ' DAY)',
                null,
                false
            );
        }

        return $builder
            ->groupBy('normalized_query')
            ->orderBy('search_count', 'DESC')
            ->orderBy('last_searched', 'DESC')
            ->limit(max(1, min(100, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Zero-result searches grouped by query: the missing-content report.
     */
    public function getZeroResultSearches($limit = 25, $offset = 0)
    {
        if (!$this->isReady()) {
            return array('rows' => array(), 'total' => 0);
        }

        $total = (int) $this->db->table('cs_kb_search_logs')
            ->select('DISTINCT normalized_query', false)
            ->where('workspace_id', $this->brandId())
            ->where('result_count', 0)
            ->countAllResults();

        $rows = $this->db->table('cs_kb_search_logs')
            ->select(
                'normalized_query, MAX(query_text) AS query_text,'
                . ' COUNT(*) AS search_count, MAX(created_at) AS last_searched,'
                . " GROUP_CONCAT(DISTINCT source ORDER BY source SEPARATOR ', ') AS sources",
                false
            )
            ->where('workspace_id', $this->brandId())
            ->where('result_count', 0)
            ->groupBy('normalized_query')
            ->orderBy('search_count', 'DESC')
            ->orderBy('last_searched', 'DESC')
            ->limit(max(1, min(200, (int) $limit)), max(0, (int) $offset))
            ->get()
            ->getResultArray();

        return array('rows' => $rows, 'total' => $total);
    }

    /**
     * Search volume by source.
     */
    public function getSearchVolumeBySource($days = 30)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_search_logs')
            ->select(
                'source, COUNT(*) AS search_count,'
                . ' SUM(CASE WHEN result_count = 0 THEN 1 ELSE 0 END) AS zero_count',
                false
            )
            ->where('workspace_id', $this->brandId());

        if ((int) $days > 0) {
            $builder->where(
                'created_at >= DATE_SUB(NOW(), INTERVAL ' . (int) $days . ' DAY)',
                null,
                false
            );
        }

        return $builder
            ->groupBy('source')
            ->orderBy('search_count', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Which articles agents actually use on tickets.
     */
    public function getArticleUsage($limit = 15)
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        return $this->db->table('cs_kb_article_usage u')
            ->select(
                'u.article_id, a.title, a.slug, a.visibility,'
                . ' COUNT(*) AS usage_count,'
                . " SUM(CASE WHEN u.usage_type = 'LINK_INSERTED' THEN 1 ELSE 0 END) AS link_count,"
                . " SUM(CASE WHEN u.usage_type = 'CONTENT_INSERTED' THEN 1 ELSE 0 END) AS content_count,"
                . ' COUNT(DISTINCT u.ticket_id) AS ticket_count,'
                . ' MAX(u.created_at) AS last_used',
                false
            )
            ->join('cs_kb_articles a', 'a.id = u.article_id', 'inner')
            ->where('u.workspace_id', $this->requireWorkspaceId())
            ->groupBy('u.article_id')
            ->orderBy('usage_count', 'DESC')
            ->orderBy('last_used', 'DESC')
            ->limit(max(1, min(100, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * Knowledge Base coverage and reads per existing product / module.
     */
    public function getProductAnalytics($limit = 25)
    {
        if (
            !$this->db->tableExists('cs_kb_article_products')
            || !$this->db->tableExists('cs_products')
        ) {
            return array();
        }

        return $this->db->table('cs_kb_article_products ap')
            ->select(
                'p.id, p.product_name, p.product_code,'
                . ' COUNT(DISTINCT a.id) AS article_count,'
                . " SUM(CASE WHEN a.status = 'PUBLISHED' THEN 1 ELSE 0 END) AS published_count,"
                . ' SUM(a.view_count) AS view_total,'
                . ' SUM(a.helpful_count) AS helpful_total',
                false
            )
            ->join('cs_kb_articles a', 'a.id = ap.article_id AND a.deleted_at IS NULL', 'inner')
            ->join('cs_products p', 'p.id = ap.product_id AND p.deleted_at IS NULL', 'inner')
            ->where('a.workspace_id', $this->brandId())
            ->groupBy('p.id')
            ->orderBy('article_count', 'DESC')
            ->orderBy('view_total', 'DESC')
            ->limit(max(1, min(100, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    /**
     * View totals by source, so agent traffic is never confused with real
     * customer Help Center reads.
     */
    public function getViewsBySource($days = 30)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_article_views')
            ->select('source, COUNT(*) AS view_count', false)
            ->where('workspace_id', $this->brandId());

        if ((int) $days > 0) {
            $builder->where(
                'created_at >= DATE_SUB(NOW(), INTERVAL ' . (int) $days . ' DAY)',
                null,
                false
            );
        }

        return $builder
            ->groupBy('source')
            ->orderBy('view_count', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Existing vote of one reader, so the Help Center can show the current
     * choice without revealing anybody else's vote.
     */
    public function getVoterFeedback($articleId, $voterHash)
    {
        $articleId = (int) $articleId;
        $voterHash = (string) $voterHash;

        if ($articleId <= 0 || $voterHash === '' || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_kb_article_feedback')
            ->select('id, is_helpful, created_at', false)
            ->where('article_id', $articleId)
            ->where('voter_hash', $voterHash)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}

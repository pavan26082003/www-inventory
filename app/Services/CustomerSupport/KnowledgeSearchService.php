<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\KnowledgeAnalyticsModel;
use App\Models\CustomerSupport\KnowledgeArticleModel;

/**
 * Build 14 Knowledge Base search.
 *
 * Turns a raw query into normalised tokens, hands them to the weighted SQL
 * search in KnowledgeArticleModel, and records what was searched for - which
 * is what makes the zero-result report real data rather than guesswork.
 *
 * No external search engine is introduced: the ranking is deliberate SQL
 * scoring so the required order (exact title, title keyword, tag, summary,
 * taxonomy, content) is guaranteed, which a generic relevance score would not
 * give.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeSearchService
{
    const MAX_TOKENS = 6;
    const MIN_TOKEN_LENGTH = 2;

    /**
     * Words that carry no meaning for article matching. They are dropped
     * unless the whole query is made of them.
     */
    const STOPWORDS = array(
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'but', 'by', 'can',
        'cannot', 'do', 'does', 'for', 'from', 'get', 'has', 'have', 'how',
        'i', 'if', 'in', 'is', 'it', 'me', 'my', 'no', 'not', 'of', 'on',
        'or', 'our', 'so', 'that', 'the', 'their', 'then', 'there', 'this',
        'to', 'was', 'we', 'what', 'when', 'where', 'which', 'why', 'will',
        'with', 'you', 'your'
    );

    /** @var KnowledgeArticleModel */
    protected $articleModel;

    /** @var KnowledgeAnalyticsModel */
    protected $analyticsModel;

    /** @var KnowledgeContentSanitizer */
    protected $sanitizer;

    public function __construct()
    {
        $this->articleModel = new KnowledgeArticleModel();
        $this->analyticsModel = new KnowledgeAnalyticsModel();
        $this->sanitizer = new KnowledgeContentSanitizer();
    }

    /**
     * Lower-cased, whitespace-collapsed form used for grouping in reports.
     */
    public function normalize($query)
    {
        $query = (string) $query;
        $query = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $query);
        $query = preg_replace('/\s+/u', ' ', (string) $query);
        $query = trim((string) $query);

        if (function_exists('mb_strtolower')) {
            $query = mb_strtolower($query, 'UTF-8');
        } else {
            $query = strtolower($query);
        }

        return substr($query, 0, 255);
    }

    /**
     * Split a normalised query into search tokens.
     *
     * @param string $normalized
     * @return array
     */
    public function tokenize($normalized)
    {
        $normalized = (string) $normalized;

        if ($normalized === '') {
            return array();
        }

        $raw = preg_split('/[^\p{L}\p{N}_-]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);

        if (!is_array($raw)) {
            $raw = array();
        }

        $kept = array();
        $fallback = array();

        foreach ($raw as $token) {
            $token = trim((string) $token, '-_');

            if ($token === '') {
                continue;
            }

            $length = function_exists('mb_strlen')
                ? mb_strlen($token, 'UTF-8')
                : strlen($token);

            if ($length < self::MIN_TOKEN_LENGTH) {
                continue;
            }

            $fallback[$token] = $token;

            if (in_array($token, self::STOPWORDS, true)) {
                continue;
            }

            $kept[$token] = $token;
        }

        $tokens = !empty($kept) ? $kept : $fallback;

        return array_slice(array_values($tokens), 0, self::MAX_TOKENS);
    }

    /**
     * Run a search.
     *
     * @param string $query
     * @param array $options
     *      scope            public|agent           default public
     *      include_internal bool                   agent scope only
     *      category_id / section_id / product_id / exclude_id
     *      page / per_page  pagination
     *      limit            used instead of pagination when set
     *      log              bool, default true
     *      source           HELP_CENTER|AGENT|TICKET
     *      context          customer_id, factor_user_id, ticket_id
     * @return array
     */
    public function search($query, array $options = array())
    {
        $rawQuery = trim((string) $query);
        $normalized = $this->normalize($rawQuery);
        $tokens = $this->tokenize($normalized);

        $scope = isset($options['scope']) ? (string) $options['scope'] : 'public';
        $perPage = isset($options['per_page']) ? (int) $options['per_page'] : 10;
        $perPage = max(1, min(50, $perPage));
        $page = isset($options['page']) ? max(1, (int) $options['page']) : 1;

        if (isset($options['limit'])) {
            $perPage = max(1, min(50, (int) $options['limit']));
            $page = 1;
        }

        $result = array(
            'query' => $rawQuery,
            'normalized' => $normalized,
            'tokens' => $tokens,
            'rows' => array(),
            'total' => 0,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => 0,
            'logged' => false
        );

        if ($rawQuery === '' || empty($tokens) || !$this->articleModel->isReady()) {
            if ($rawQuery !== '') {
                $result['logged'] = $this->logSearch($rawQuery, $normalized, 0, $options);
            }

            return $result;
        }

        $searchOptions = array(
            'scope' => $scope,
            'include_internal' => !empty($options['include_internal']),
            'exact_query' => $normalized,
            'category_id' => isset($options['category_id']) ? (int) $options['category_id'] : 0,
            'section_id' => isset($options['section_id']) ? (int) $options['section_id'] : 0,
            'product_id' => isset($options['product_id']) ? (int) $options['product_id'] : 0,
            'exclude_id' => isset($options['exclude_id']) ? (int) $options['exclude_id'] : 0,
            'limit' => $perPage,
            'offset' => ($page - 1) * $perPage
        );

        $total = $this->articleModel->countSearchArticles($tokens, $searchOptions);
        $rows = $total > 0
            ? $this->articleModel->searchArticles($tokens, $searchOptions)
            : array();

        $result['rows'] = $this->decorate($rows);
        $result['total'] = $total;
        $result['total_pages'] = $perPage > 0 ? (int) ceil($total / $perPage) : 0;

        if (!isset($options['log']) || $options['log']) {
            $result['logged'] = $this->logSearch($rawQuery, $normalized, $total, $options);
        }

        return $result;
    }

    /**
     * Help Center search: published public articles only, always logged with
     * the HELP_CENTER source.
     */
    public function searchHelpCenter($query, $page = 1, $perPage = 10, array $context = array())
    {
        return $this->search(
            $query,
            array(
                'scope' => 'public',
                'page' => $page,
                'per_page' => $perPage,
                'source' => KnowledgeAnalyticsModel::SOURCE_HELP_CENTER,
                'context' => $context,
                'log' => true
            )
        );
    }

    /**
     * Agent search. Internal articles are included only when the caller says
     * the agent is allowed to see them.
     */
    public function searchForAgent($query, $includeInternal = true, array $options = array())
    {
        $options['scope'] = 'agent';
        $options['include_internal'] = (bool) $includeInternal;

        if (!isset($options['source'])) {
            $options['source'] = KnowledgeAnalyticsModel::SOURCE_AGENT;
        }

        return $this->search($query, $options);
    }

    /**
     * Add the reader-facing extras that list queries deliberately do not
     * select (no content column is loaded here).
     *
     * @param array $rows
     * @return array
     */
    public function decorate(array $rows)
    {
        if (empty($rows)) {
            return array();
        }

        $ids = array();

        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        $tagMap = $this->articleModel->getTagsForArticles($ids);
        $productMap = $this->articleModel->getProductsForArticles($ids);

        foreach ($rows as $index => $row) {
            $articleId = (int) $row['id'];

            $rows[$index]['tags'] = isset($tagMap[$articleId]) ? $tagMap[$articleId] : array();
            $rows[$index]['products'] = isset($productMap[$articleId])
                ? $productMap[$articleId]
                : array();
            $rows[$index]['excerpt'] = isset($row['summary']) && trim((string) $row['summary']) !== ''
                ? $this->sanitizer->excerpt($row['summary'], 200)
                : '';
            $rows[$index]['is_internal'] =
                (string) $row['visibility'] === KnowledgeArticleModel::VISIBILITY_INTERNAL;
            $rows[$index]['help_center_url'] = site_url(
                'customer-support/portal/help/article/' . rawurlencode((string) $row['slug'])
            );
        }

        return $rows;
    }

    /**
     * Persist one search. Failures are swallowed on purpose: analytics must
     * never break a customer search.
     */
    protected function logSearch($rawQuery, $normalized, $resultCount, array $options)
    {
        $context = isset($options['context']) && is_array($options['context'])
            ? $options['context']
            : array();

        try {
            return $this->analyticsModel->logSearch(
                array(
                    'query_text' => $rawQuery,
                    'normalized_query' => $normalized,
                    'result_count' => (int) $resultCount,
                    'source' => isset($options['source'])
                        ? $options['source']
                        : KnowledgeAnalyticsModel::SOURCE_HELP_CENTER,
                    'customer_id' => isset($context['customer_id']) ? $context['customer_id'] : null,
                    'factor_user_id' => isset($context['factor_user_id'])
                        ? $context['factor_user_id']
                        : null,
                    'ticket_id' => isset($context['ticket_id']) ? $context['ticket_id'] : null
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base search log failed: ' . $e->getMessage()
            );

            return false;
        }
    }
}

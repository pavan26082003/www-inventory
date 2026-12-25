<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\KnowledgeAnalyticsModel;
use App\Models\CustomerSupport\KnowledgeArticleModel;

/**
 * Build 14 Knowledge Base analytics and activity recording.
 *
 * Two responsibilities:
 *   1. record real events (views, feedback, article usage on tickets)
 *   2. read them back aggregated for the Overview and Analytics tabs
 *
 * Recording never throws into a page: if an analytics write fails the reader
 * still gets the article, and the failure is logged.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeAnalyticsService
{
    /** @var KnowledgeAnalyticsModel */
    protected $analyticsModel;

    /** @var KnowledgeArticleModel */
    protected $articleModel;

    public function __construct()
    {
        $this->analyticsModel = new KnowledgeAnalyticsModel();
        $this->articleModel = new KnowledgeArticleModel();
    }

    public function isReady()
    {
        return $this->analyticsModel->isReady();
    }

    /* ==================================================================
     | Recording
     |================================================================== */

    /**
     * A customer read a published public article in the Help Center.
     */
    public function recordHelpCenterView($articleId, array $portalContext = array())
    {
        return $this->recordView(
            $articleId,
            KnowledgeAnalyticsModel::SOURCE_HELP_CENTER,
            array(
                'customer_id' => isset($portalContext['customer_id'])
                    ? $portalContext['customer_id']
                    : null,
                'factor_user_id' => isset($portalContext['factor_user_id'])
                    ? $portalContext['factor_user_id']
                    : null
            )
        );
    }

    /**
     * An agent opened an article from the Knowledge Base or from a ticket.
     *
     * Editing an article never calls this, so management activity cannot
     * inflate the reader numbers.
     */
    public function recordAgentView($articleId, $factorUserId = null, $ticketId = null)
    {
        return $this->recordView(
            $articleId,
            $ticketId ? KnowledgeAnalyticsModel::SOURCE_TICKET : KnowledgeAnalyticsModel::SOURCE_AGENT,
            array(
                'factor_user_id' => $factorUserId,
                'ticket_id' => $ticketId
            )
        );
    }

    protected function recordView($articleId, $source, array $context)
    {
        try {
            return $this->analyticsModel->recordView($articleId, $source, $context);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base view log failed: ' . $e->getMessage()
            );

            return false;
        }
    }

    /**
     * One reader's "Was this helpful?" answer.
     *
     * @param int $articleId
     * @param bool $isHelpful
     * @param array $portalContext resolved portal context
     * @return array recorded / changed / vote
     */
    public function submitFeedback($articleId, $isHelpful, array $portalContext = array())
    {
        $voterHash = $this->voterHash($articleId, $portalContext);

        try {
            return $this->analyticsModel->saveFeedback(
                $articleId,
                $isHelpful,
                array(
                    'voter_hash' => $voterHash,
                    'source' => KnowledgeAnalyticsModel::SOURCE_HELP_CENTER,
                    'customer_id' => isset($portalContext['customer_id'])
                        ? $portalContext['customer_id']
                        : null,
                    'customer_company_id' => isset($portalContext['customer_company_id'])
                        ? $portalContext['customer_company_id']
                        : null,
                    'factor_user_id' => isset($portalContext['factor_user_id'])
                        ? $portalContext['factor_user_id']
                        : null
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base feedback failed: ' . $e->getMessage()
            );

            return array('recorded' => false, 'changed' => false, 'vote' => null);
        }
    }

    /**
     * Stable per-reader hash. It identifies a voter well enough to stop repeat
     * voting, and it is one-way, so no vote can be traced back to a customer
     * from the stored data.
     */
    public function voterHash($articleId, array $portalContext = array())
    {
        $identity = '';

        if (!empty($portalContext['identity_mapping_id'])) {
            $identity = 'pid:' . (int) $portalContext['identity_mapping_id'];
        } elseif (!empty($portalContext['customer_id'])) {
            $identity = 'cid:' . (int) $portalContext['customer_id'];
        } elseif (!empty($portalContext['factor_user_id'])) {
            $identity = 'fid:' . (string) $portalContext['factor_user_id'];
        } else {
            $session = session();
            $identity = 'sid:' . ($session !== null ? (string) $session->get('__ci_last_regenerate') : '');

            if ($identity === 'sid:') {
                $identity = 'anon';
            }
        }

        return hash('sha256', 'kb-feedback|' . (int) $articleId . '|' . $identity);
    }

    public function getVoterFeedback($articleId, array $portalContext = array())
    {
        return $this->analyticsModel->getVoterFeedback(
            $articleId,
            $this->voterHash($articleId, $portalContext)
        );
    }

    /**
     * An agent put an article into a ticket.
     *
     * @param array $data article_id, ticket_id, ticket_number, factor_user_id,
     *                    person_id, usage_type, source
     */
    public function recordUsage(array $data)
    {
        try {
            return $this->analyticsModel->logUsage($data);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base usage log failed: ' . $e->getMessage()
            );

            return false;
        }
    }

    /* ==================================================================
     | Reading
     |================================================================== */

    /**
     * Counters for the Overview tab.
     */
    public function getOverview()
    {
        return $this->analyticsModel->getOverview();
    }

    /**
     * Everything the Analytics tab renders.
     *
     * @param array $options zero_page, zero_per_page, days
     * @return array
     */
    public function getAnalytics(array $options = array())
    {
        $zeroPerPage = isset($options['zero_per_page']) ? (int) $options['zero_per_page'] : 20;
        $zeroPerPage = max(5, min(100, $zeroPerPage));
        $zeroPage = isset($options['zero_page']) ? max(1, (int) $options['zero_page']) : 1;
        $days = isset($options['days']) ? max(0, (int) $options['days']) : 30;

        $zero = $this->analyticsModel->getZeroResultSearches(
            $zeroPerPage,
            ($zeroPage - 1) * $zeroPerPage
        );

        return array(
            'overview' => $this->getOverview(),
            'top_articles' => $this->analyticsModel->getTopArticles(10),
            'most_helpful' => $this->analyticsModel->getMostHelpfulArticles(10),
            'top_searches' => $this->analyticsModel->getTopSearchTerms(10, 0),
            'zero_results' => $zero['rows'],
            'zero_results_total' => $zero['total'],
            'zero_page' => $zeroPage,
            'zero_per_page' => $zeroPerPage,
            'zero_total_pages' => $zeroPerPage > 0
                ? (int) ceil($zero['total'] / $zeroPerPage)
                : 0,
            'search_volume' => $this->analyticsModel->getSearchVolumeBySource($days),
            'views_by_source' => $this->analyticsModel->getViewsBySource($days),
            'article_usage' => $this->analyticsModel->getArticleUsage(15),
            'product_analytics' => $this->analyticsModel->getProductAnalytics(25),
            'days' => $days
        );
    }

    /**
     * Recent and most viewed lists for the Overview tab, without loading any
     * article content.
     */
    public function getOverviewLists($limit = 5)
    {
        $limit = max(1, min(20, (int) $limit));

        $recent = $this->articleModel->listArticles(array(), 1, 25);
        $rows = array();

        foreach ($recent['rows'] as $row) {
            if (count($rows) >= $limit) {
                break;
            }

            $rows[] = $row;
        }

        return array(
            'recent' => $rows,
            'most_viewed' => $this->analyticsModel->getTopArticles($limit)
        );
    }
}

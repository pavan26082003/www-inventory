<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\KnowledgeArticleModel;

/**
 * Build 14 article suggestions for agents.
 *
 * Given the context a ticket already carries (subject, description, product,
 * category, subcategory) this service decides which published articles are
 * worth showing on Ticket Detail. All ranking lives here and in the model, so
 * the view only renders what it is handed.
 *
 * Suggestions respect:
 *   - brand scope, through the BrandContext-aware model
 *   - article status: only PUBLISHED articles are ever suggested
 *   - internal permission: INTERNAL articles appear only when the caller says
 *     the agent may see them
 *   - product association, used both as a ranking signal and as the fallback
 *     when the wording matches nothing
 *
 * Automatic suggestions are NOT written to the search log: they are not
 * searches the user typed, and logging them would corrupt the zero-result
 * report. Explicit agent searches from the ticket panel are logged with the
 * TICKET source by the controller.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeSuggestionService
{
    const DEFAULT_LIMIT = 5;

    /** @var KnowledgeArticleModel */
    protected $articleModel;

    /** @var KnowledgeSearchService */
    protected $searchService;

    /** @var KnowledgeBaseService */
    protected $knowledgeService;

    public function __construct()
    {
        $this->articleModel = new KnowledgeArticleModel();
        $this->searchService = new KnowledgeSearchService();
        $this->knowledgeService = new KnowledgeBaseService();
    }

    public function isReady()
    {
        return $this->articleModel->isReady();
    }

    /**
     * Suggested articles for one ticket.
     *
     * @param array $ticket ticket row as produced by TicketService
     * @param array $options include_internal, limit, product_id
     * @return array decorated article rows, best match first
     */
    public function suggestForTicket(array $ticket, array $options = array())
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = isset($options['limit'])
            ? max(1, min(15, (int) $options['limit']))
            : self::DEFAULT_LIMIT;

        $includeInternal = !empty($options['include_internal']);

        $productId = isset($options['product_id']) && (int) $options['product_id'] > 0
            ? (int) $options['product_id']
            : (isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0);

        $tokens = $this->buildTicketTokens($ticket);
        $rows = array();

        if (!empty($tokens)) {
            $rows = $this->articleModel->searchArticles(
                $tokens,
                array(
                    'scope' => 'agent',
                    'include_internal' => $includeInternal,
                    'exact_query' => isset($ticket['subject'])
                        ? $this->searchService->normalize($ticket['subject'])
                        : '',
                    'product_id' => 0,
                    'limit' => $limit
                )
            );
        }

        /* Fall back to the ticket product so a sparse subject still helps. */
        if (count($rows) < $limit && $productId > 0) {
            $seen = array();

            foreach ($rows as $row) {
                $seen[(int) $row['id']] = true;
            }

            $productRows = $this->articleModel->listByProduct(
                $productId,
                'agent',
                $includeInternal,
                $limit
            );

            foreach ($productRows as $row) {
                if (count($rows) >= $limit) {
                    break;
                }

                if (isset($seen[(int) $row['id']])) {
                    continue;
                }

                $row['relevance_score'] = 0;
                $rows[] = $row;
                $seen[(int) $row['id']] = true;
            }
        }

        return $this->decorateForAgent($rows);
    }

    /**
     * Explicit agent search from the ticket panel.
     *
     * @param string $query
     * @param array $options include_internal, limit, ticket context for the log
     * @return array search result array
     */
    public function searchForTicket($query, array $options = array())
    {
        $result = $this->searchService->searchForAgent(
            $query,
            !empty($options['include_internal']),
            array(
                'limit' => isset($options['limit']) ? (int) $options['limit'] : 8,
                'source' => \App\Models\CustomerSupport\KnowledgeAnalyticsModel::SOURCE_TICKET,
                'context' => isset($options['context']) && is_array($options['context'])
                    ? $options['context']
                    : array(),
                'log' => true
            )
        );

        $result['rows'] = $this->decorateForAgent($result['rows']);

        return $result;
    }

    /**
     * Build the token set from everything the ticket already knows.
     *
     * The subject carries the most signal, so it is used for the exact-title
     * comparison as well. Category, subcategory and product name add domain
     * words; only the opening of the description is used, because the tail of
     * a long description is mostly noise.
     */
    protected function buildTicketTokens(array $ticket)
    {
        $parts = array();

        if (!empty($ticket['subject'])) {
            $parts[] = (string) $ticket['subject'];
        }

        if (!empty($ticket['category'])) {
            $parts[] = (string) $ticket['category'];
        }

        if (!empty($ticket['subcategory'])) {
            $parts[] = (string) $ticket['subcategory'];
        }

        if (!empty($ticket['product'])) {
            $parts[] = (string) $ticket['product'];
        }

        if (!empty($ticket['tags']) && is_array($ticket['tags'])) {
            foreach ($ticket['tags'] as $tag) {
                if (is_string($tag)) {
                    $parts[] = $tag;
                } elseif (is_array($tag) && isset($tag['name'])) {
                    $parts[] = (string) $tag['name'];
                }
            }
        }

        if (!empty($ticket['description'])) {
            $parts[] = substr((string) $ticket['description'], 0, 300);
        }

        $normalized = $this->searchService->normalize(implode(' ', $parts));

        return $this->searchService->tokenize($normalized);
    }

    /**
     * Add what the agent panel needs: whether the article may be shared with a
     * customer, its Help Center link and a short excerpt.
     *
     * can_share is computed from the stored article state, and the insert
     * endpoint checks it again server-side. The flag only decides what the UI
     * offers; it is never the security boundary on its own.
     */
    public function decorateForAgent(array $rows)
    {
        if (empty($rows)) {
            return array();
        }

        $rows = $this->searchService->decorate($rows);

        foreach ($rows as $index => $row) {
            $isPublic = (string) $row['visibility'] === KnowledgeArticleModel::VISIBILITY_PUBLIC;
            $isPublished = (string) $row['status'] === KnowledgeArticleModel::STATUS_PUBLISHED;

            $rows[$index]['can_share'] = $isPublic && $isPublished;
            $rows[$index]['share_blocked_reason'] = $isPublic && $isPublished
                ? ''
                : ($isPublic
                    ? 'Only published articles can be sent to a customer.'
                    : 'This is an internal article and cannot be sent to a customer.');
        }

        return $rows;
    }
}

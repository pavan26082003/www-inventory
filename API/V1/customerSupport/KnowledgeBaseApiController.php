<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class KnowledgeBaseApiController extends KnowledgeBaseController
{
    /**
     * @return array
     */
    public static function authors()
    {
        return (new \App\Models\CustomerSupport\KnowledgeArticleModel())->listAuthors();
    }

    /**
     * @param string $ticketNumber
     * @return array|null
     */
    public static function ticketByNumber($ticketNumber)
    {
        return (new \App\Models\CustomerSupport\TicketModel())->getTenantTicketByNumber($ticketNumber, null);
    }

    public function saveArticle()
    {
        $articleId = (int) $this->request->getPost('id');
        $permission = $articleId > 0 ? 'kb.edit' : 'kb.create';

        if (!$this->canCustomerSupport($permission)) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Access denied.');
        }

        if (strtoupper((string) $this->request->getMethod()) !== 'POST') {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Invalid request method.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $productIds = $this->request->getPost('product_ids');
            $relatedIds = $this->request->getPost('related_ids');

            $result = $service->saveArticle(
                array(
                    'id' => $articleId,
                    'title' => $this->request->getPost('title'),
                    'summary' => $this->request->getPost('summary'),
                    'content' => $this->request->getPost('content'),
                    'category_id' => (int) $this->request->getPost('category_id'),
                    'section_id' => (int) $this->request->getPost('section_id'),
                    'visibility' => $this->request->getPost('visibility'),
                    'featured' => $this->request->getPost('featured') ? 1 : 0,
                    'display_order' => (int) $this->request->getPost('display_order'),
                    'tags_text' => (string) $this->request->getPost('tags_text'),
                    'change_reason' => $this->request->getPost('change_reason'),
                    'product_ids' => is_array($productIds) ? $productIds : array(),
                    'related_ids' => is_array($relatedIds) ? $relatedIds : array()
                ),
                $this->actorId()
            );

            $message = $result['created']
                ? 'Article created as a draft.'
                : 'Article saved.';

            if (!empty($result['version_created'])) {
                $message .= ' The previous wording was kept in the version history.';
            }

            return redirect()
                ->to(site_url('customer-support/knowledge/articles/' . (int) $result['id'] . '/edit'))
                ->with('customer_support_success', $message);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base article save error: ' . $e->getMessage()
            );

            $target = $articleId > 0
                ? site_url('customer-support/knowledge/articles/' . $articleId . '/edit')
                : site_url('customer-support/knowledge/articles/create');

            return redirect()->to($target)
                ->withInput()
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    public function submitForReview($articleId)
    {
        return $this->runTransition($articleId, KnowledgeArticleModel::STATUS_IN_REVIEW);
    }

    public function publishArticle($articleId)
    {
        return $this->runTransition($articleId, KnowledgeArticleModel::STATUS_PUBLISHED);
    }

    public function archiveArticle($articleId)
    {
        return $this->runTransition($articleId, KnowledgeArticleModel::STATUS_ARCHIVED);
    }

    public function returnToDraft($articleId)
    {
        return $this->runTransition($articleId, KnowledgeArticleModel::STATUS_DRAFT);
    }

    public function saveCategory()
    {
        if (!$this->canCustomerSupport('kb.manage_categories')) {
            return redirect()->to($this->tabUrl('categories'))
                ->with('customer_support_error', 'Access denied.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $categoryId = $service->saveCategory(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'name' => $this->request->getPost('name'),
                    'slug' => $this->request->getPost('slug'),
                    'description' => $this->request->getPost('description'),
                    'icon' => $this->request->getPost('icon'),
                    'display_order' => (int) $this->request->getPost('display_order'),
                    'status' => $this->request->getPost('status'),
                    'visibility' => $this->request->getPost('visibility')
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('categories'))
                ->with('customer_support_success', 'Category #' . $categoryId . ' saved.');
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base category save error: ' . $e->getMessage()
            );

            return redirect()->to($this->tabUrl('categories'))
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    public function setCategoryStatus($categoryId)
    {
        if (!$this->canCustomerSupport('kb.manage_categories')) {
            return redirect()->to($this->tabUrl('categories'))
                ->with('customer_support_error', 'Access denied.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $status = (string) $this->request->getPost('status');
            $service->setCategoryStatus((int) $categoryId, $status, $this->actorId());

            return redirect()->to($this->tabUrl('categories'))
                ->with(
                    'customer_support_success',
                    $status === KnowledgeCategoryModel::STATUS_ACTIVE
                        ? 'Category enabled.'
                        : 'Category disabled. Its articles keep their category and stay editable.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base category status error: ' . $e->getMessage()
            );

            return redirect()->to($this->tabUrl('categories'))
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    public function saveSection()
    {
        if (!$this->canCustomerSupport('kb.manage_categories')) {
            return redirect()->to($this->tabUrl('sections'))
                ->with('customer_support_error', 'Access denied.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $sectionId = $service->saveSection(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'category_id' => (int) $this->request->getPost('category_id'),
                    'name' => $this->request->getPost('name'),
                    'slug' => $this->request->getPost('slug'),
                    'description' => $this->request->getPost('description'),
                    'display_order' => (int) $this->request->getPost('display_order'),
                    'status' => $this->request->getPost('status'),
                    'visibility' => $this->request->getPost('visibility')
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('sections'))
                ->with('customer_support_success', 'Section #' . $sectionId . ' saved.');
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base section save error: ' . $e->getMessage()
            );

            return redirect()->to($this->tabUrl('sections'))
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    public function setSectionStatus($sectionId)
    {
        if (!$this->canCustomerSupport('kb.manage_categories')) {
            return redirect()->to($this->tabUrl('sections'))
                ->with('customer_support_error', 'Access denied.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $status = (string) $this->request->getPost('status');
            $service->setSectionStatus((int) $sectionId, $status, $this->actorId());

            return redirect()->to($this->tabUrl('sections'))
                ->with(
                    'customer_support_success',
                    $status === KnowledgeCategoryModel::STATUS_ACTIVE
                        ? 'Section enabled.'
                        : 'Section disabled. Its articles keep their section and stay editable.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base section status error: ' . $e->getMessage()
            );

            return redirect()->to($this->tabUrl('sections'))
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    public function searchJson()
    {
        if (!$this->canViewKnowledge()) {
            return $this->jsonResponse(
                array('success' => false, 'message' => 'Access denied.'),
                403
            );
        }

        try {
            $this->requireCustomerSupportBrandId();
        } catch (\Throwable $e) {
            return $this->jsonResponse(
                array('success' => false, 'message' => 'Customer Support workspace is unavailable.'),
                500
            );
        }

        $query = trim((string) $this->request->getGet('q'));
        $ticketNumber = trim((string) $this->request->getGet('ticket'));
        $limit = (int) $this->request->getGet('limit');
        $limit = $limit > 0 ? min(20, $limit) : 8;

        if ($query === '') {
            return $this->jsonResponse(
                array(
                    'success' => true,
                    'query' => '',
                    'total' => 0,
                    'articles' => array()
                )
            );
        }

        try {
            $context = array('factor_user_id' => $this->actorId());

            if ($ticketNumber !== '') {
                $ticket = (new TicketModel())->getTenantTicketByNumber($ticketNumber, null);

                if ($ticket && !empty($ticket['internal_id'])) {
                    $context['ticket_id'] = (int) $ticket['internal_id'];
                }
            }

            $suggestionService = new KnowledgeSuggestionService();

            if ($ticketNumber !== '') {
                $result = $suggestionService->searchForTicket(
                    $query,
                    array(
                        'include_internal' => $this->canCustomerSupport('kb.view'),
                        'limit' => $limit,
                        'context' => $context
                    )
                );
            } else {
                $searchService = new KnowledgeSearchService();
                $result = $searchService->searchForAgent(
                    $query,
                    $this->canCustomerSupport('kb.view'),
                    array(
                        'limit' => $limit,
                        'source' => KnowledgeAnalyticsModel::SOURCE_AGENT,
                        'context' => $context
                    )
                );
                $result['rows'] = $suggestionService->decorateForAgent($result['rows']);
            }

            return $this->jsonResponse(
                array(
                    'success' => true,
                    'query' => $result['query'],
                    'total' => (int) $result['total'],
                    'articles' => $this->shapeArticles($result['rows'], $ticketNumber)
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base search error: ' . $e->getMessage()
            );

            return $this->jsonResponse(
                array('success' => false, 'message' => 'Knowledge Base search failed.'),
                500
            );
        }
    }

    public function insertIntoTicket($ticketNumber)
    {
        if (!$this->canViewKnowledge()) {
            return $this->jsonResponse(
                array('success' => false, 'message' => 'Access denied.'),
                403
            );
        }

        if (!$this->canCustomerSupport('ticket.reply')) {
            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => 'You do not have permission to reply on this ticket.'
                ),
                403
            );
        }

        if (strtoupper((string) $this->request->getMethod()) !== 'POST') {
            return $this->jsonResponse(
                array('success' => false, 'message' => 'Invalid request method.'),
                405
            );
        }

        try {
            $this->requireCustomerSupportTicketAccess($ticketNumber);
        } catch (\Throwable $e) {
            return $this->jsonResponse(
                array('success' => false, 'message' => 'Access denied for this ticket.'),
                403
            );
        }

        $articleId = (int) $this->request->getPost('article_id');
        $mode = strtolower(trim((string) $this->request->getPost('mode')));
        $mode = $mode === 'content' ? 'content' : 'link';

        $service = new KnowledgeBaseService();

        try {
            $article = $service->getArticle($articleId);

            if (!$article) {
                return $this->jsonResponse(
                    array('success' => false, 'message' => 'Knowledge Base article was not found.'),
                    404
                );
            }

            /* The gate: only a published public article may reach a customer. */
            $shareable = $service->getShareableArticle($articleId);

            if (!$shareable) {
                $reason = (string) $article['visibility'] === KnowledgeArticleModel::VISIBILITY_INTERNAL
                    ? 'This is an internal article. It cannot be inserted into a public reply.'
                    : 'Only published public articles can be inserted into a public reply.';

                return $this->jsonResponse(
                    array('success' => false, 'message' => $reason, 'blocked' => true),
                    403
                );
            }

            $text = $mode === 'content'
                ? $service->buildReplyContentText($shareable)
                : $service->buildReplyLinkText($shareable);

            $ticket = (new TicketModel())->getTenantTicketByNumber($ticketNumber, null);

            (new KnowledgeAnalyticsService())->recordUsage(
                array(
                    'article_id' => $articleId,
                    'ticket_id' => $ticket && !empty($ticket['internal_id'])
                        ? (int) $ticket['internal_id']
                        : null,
                    'ticket_number' => $ticketNumber,
                    'factor_user_id' => $this->actorId(),
                    'usage_type' => $mode === 'content'
                        ? KnowledgeAnalyticsModel::USAGE_CONTENT
                        : KnowledgeAnalyticsModel::USAGE_LINK,
                    'source' => KnowledgeAnalyticsModel::SOURCE_TICKET
                )
            );

            return $this->jsonResponse(
                array(
                    'success' => true,
                    'mode' => $mode,
                    'text' => $text,
                    'article' => array(
                        'id' => (int) $shareable['id'],
                        'title' => (string) $shareable['title'],
                        'help_center_url' => $service->helpCenterUrl($shareable['slug'])
                    )
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base insert error: ' . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $service->sanitizeMessage($e->getMessage())
                ),
                500
            );
        }
    }
}

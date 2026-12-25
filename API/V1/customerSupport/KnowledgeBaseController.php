<?php

namespace Api\V1\customerSupport;

use App\Models\CustomerSupport\KnowledgeAnalyticsModel;
use App\Models\CustomerSupport\KnowledgeArticleModel;
use App\Models\CustomerSupport\KnowledgeCategoryModel;
use App\Models\CustomerSupport\TicketModel;
use App\Services\CustomerSupport\KnowledgeAnalyticsService;
use App\Services\CustomerSupport\KnowledgeBaseService;
use App\Services\CustomerSupport\KnowledgeSearchService;
use App\Services\CustomerSupport\KnowledgeSuggestionService;

/**
 * Build 14 Knowledge Base (internal agent side).
 *
 * Uses the existing Customer Support shell, tenant context and RBAC helpers.
 * Categories, sections, articles, tags and product links all live in the
 * cs_kb_* tables; products come from the existing product master.
 *
 * Server-side authorisation is mandatory on every action here. The UI hides
 * what a role may not do, and each action checks the same permission again.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeBaseController extends CustomerSupportBaseController
{
    const TABS = array(
        'overview',
        'articles',
        'categories',
        'sections',
        'analytics'
    );

    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }

        return null;
    }

    protected function tabUrl($tab, array $query = array())
    {
        $params = array_merge(array('tab' => (string) $tab), $query);

        return site_url('customer-support/knowledge?' . http_build_query($params));
    }

    /**
     * Any Knowledge Base permission grants read access to the module.
     */
    protected function canViewKnowledge()
    {
        return $this->canCustomerSupport('kb.view')
            || $this->canCustomerSupport('kb.create')
            || $this->canCustomerSupport('kb.edit')
            || $this->canCustomerSupport('kb.review')
            || $this->canCustomerSupport('kb.publish')
            || $this->canCustomerSupport('kb.archive')
            || $this->canCustomerSupport('kb.manage_categories')
            || $this->canCustomerSupport('kb.analytics');
    }

    protected function permissionFlags()
    {
        return array(
            'view' => $this->canCustomerSupport('kb.view'),
            'create' => $this->canCustomerSupport('kb.create'),
            'edit' => $this->canCustomerSupport('kb.edit'),
            'review' => $this->canCustomerSupport('kb.review'),
            'publish' => $this->canCustomerSupport('kb.publish'),
            'archive' => $this->canCustomerSupport('kb.archive'),
            'manage_categories' => $this->canCustomerSupport('kb.manage_categories'),
            'analytics' => $this->canCustomerSupport('kb.analytics')
        );
    }

    protected function jsonResponse(array $payload, $status = 200)
    {
        return $this->response
            ->setStatusCode((int) $status)
            ->setContentType('application/json')
            ->setJSON($payload);
    }

    protected function shellData(array $pageData, $page, $pageTitle)
    {
        return array_merge(
            $pageData,
            array(
                'page' => (string) $page,
                'pageTitle' => (string) $pageTitle,
                'authorization' => $this->getCustomerSupportAuthorizationContext(),
                'customer_support_success' => session()->getFlashdata('customer_support_success'),
                'customer_support_error' => session()->getFlashdata('customer_support_error')
            )
        );
    }

    /* ==================================================================
     | Knowledge Base page (tabs)
     |================================================================== */

    public function index()
    {
        if (!$this->canViewKnowledge()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        return $this->customerSupportUiResponse(
            $this->shellData($this->pagePayload(), 'knowledge-base', 'Knowledge Base')
        );
    }

    /**
     * Knowledge Base list, taxonomy and analytics for the selected tab.
     *
     * @return array
     */
    public function pagePayload()
    {
        $permissions = $this->permissionFlags();
        $tab = trim((string) $this->request->getGet('tab'));

        if (!in_array($tab, self::TABS, true)) {
            $tab = 'overview';
        }

        if ($tab === 'analytics' && !$permissions['analytics']) {
            $tab = 'overview';
        }

        if (
            ($tab === 'categories' || $tab === 'sections')
            && !$permissions['manage_categories']
            && !$permissions['edit']
        ) {
            $tab = 'overview';
        }

        $knowledgeService = new KnowledgeBaseService();
        $analyticsService = new KnowledgeAnalyticsService();
        $ready = $knowledgeService->isReady() && $analyticsService->isReady();

        $filters = array(
            'search' => trim((string) $this->request->getGet('search')),
            'status' => trim((string) $this->request->getGet('status')),
            'visibility' => trim((string) $this->request->getGet('visibility')),
            'category_id' => (int) $this->request->getGet('category_id'),
            'section_id' => (int) $this->request->getGet('section_id'),
            'product_id' => (int) $this->request->getGet('product_id'),
            'author_id' => trim((string) $this->request->getGet('author_id'))
        );

        $articles = array(
            'rows' => array(),
            'page' => 1,
            'per_page' => 25,
            'total' => 0,
            'total_pages' => 0
        );

        $overview = array();
        $overviewLists = array('recent' => array(), 'most_viewed' => array());
        $analytics = array();
        $categories = array();
        $sections = array();
        $categoryCounts = array();
        $sectionCounts = array();
        $products = array();
        $authors = array();

        if ($ready) {
            try {
                $categories = $knowledgeService->getCategories(false, false);
                $sections = $knowledgeService->getSections(0, false, false);
                $categoryCounts = $knowledgeService->getCategoryCounts();
                $sectionCounts = $knowledgeService->getSectionCounts();
                $products = $knowledgeService->getProductOptions();
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support Knowledge Base taxonomy error: ' . $e->getMessage()
                );
            }

            try {
                $overview = $analyticsService->getOverview();
                $overviewLists = $analyticsService->getOverviewLists(5);
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support Knowledge Base overview error: ' . $e->getMessage()
                );
            }

            if ($tab === 'articles') {
                try {
                    $articles = $knowledgeService->listArticles(
                        $filters,
                        (int) $this->request->getGet('page'),
                        (int) $this->request->getGet('per_page')
                    );
                } catch (\Throwable $e) {
                    log_message(
                        'error',
                        'Customer Support Knowledge Base list error: ' . $e->getMessage()
                    );
                }

                $authors = $this->authorOptions();
            }

            if ($tab === 'analytics' && $permissions['analytics']) {
                try {
                    $analytics = $analyticsService->getAnalytics(
                        array(
                            'zero_page' => (int) $this->request->getGet('zero_page'),
                            'days' => 30
                        )
                    );
                } catch (\Throwable $e) {
                    log_message(
                        'error',
                        'Customer Support Knowledge Base analytics error: ' . $e->getMessage()
                    );
                }
            }
        }

        $pageData = array(
            'kbReady' => $ready,
            'kbTab' => $tab,
            'kbPermissions' => $permissions,
            'kbFilters' => $filters,
            'kbArticles' => $articles,
            'kbCategories' => $categories,
            'kbSections' => $sections,
            'kbCategoryCounts' => $categoryCounts,
            'kbSectionCounts' => $sectionCounts,
            'kbProducts' => $products,
            'kbAuthors' => $authors,
            'kbOverview' => $overview,
            'kbOverviewLists' => $overviewLists,
            'kbAnalytics' => $analytics,
            'kbStatuses' => KnowledgeArticleModel::statuses(),
            'kbVisibilities' => KnowledgeArticleModel::visibilities()
        );

        return $pageData;
    }

    /**
     * Distinct authors of existing articles, for the author filter.
     */
    protected function authorOptions()
    {
        try {
            return \Api\V1\customerSupport\KnowledgeBaseApiController::authors();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base author list error: ' . $e->getMessage()
            );

            return array();
        }
    }

    /* ==================================================================
     | Article editor
     |================================================================== */

    public function createArticle()
    {
        if (!$this->canCustomerSupport('kb.create')) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        $studio = $this->editorPayload(0);
        if ($studio === null) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Knowledge Base is not available.');
        }

        return $this->customerSupportUiResponse(
            $this->shellData($studio, 'knowledge-article-edit', 'New Article')
        );
    }

    public function editArticle($articleId)
    {
        if (
            !$this->canCustomerSupport('kb.edit')
            && !$this->canCustomerSupport('kb.create')
            && !$this->canCustomerSupport('kb.view')
        ) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        $studio = $this->editorPayload((int) $articleId);
        if ($studio === null) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Knowledge Base article was not found.');
        }

        return $this->customerSupportUiResponse(
            $this->shellData(
                $studio,
                'knowledge-article-edit',
                'Edit Article'
            )
        );
    }

    /**
     * Editor data for a new article or one existing article.
     * Returns null when an existing article is not in this workspace.
     *
     * @param int $articleId
     * @return array|null
     */
    public function editorPayload($articleId)
    {
        $service = new KnowledgeBaseService();
        $articleId = (int) $articleId;
        $bundle = null;
        if ($articleId > 0) {
            $bundle = $service->getArticleForEdit($articleId);
            if (!$bundle) {
                return null;
            }
        }

        return $this->editorData($bundle);
    }

    /**
     * @param array|null $bundle output of KnowledgeBaseService::getArticleForEdit
     * @return array
     */
    protected function editorData($bundle)
    {
        $service = new KnowledgeBaseService();
        $permissions = $this->permissionFlags();
        $taxonomy = $service->getTaxonomyOptions();

        $article = $bundle !== null ? $bundle['article'] : null;
        $articleId = $article !== null ? (int) $article['id'] : 0;

        $version = null;
        $versionId = (int) $this->request->getGet('version');

        if ($articleId > 0 && $versionId > 0) {
            $version = $service->articleModel()->getVersion($versionId, $articleId);
        }

        $sanitizer = new \App\Services\CustomerSupport\KnowledgeContentSanitizer();
        if (is_array($article) && isset($article['content'])) {
            $article['content'] = $sanitizer->sanitize($article['content']);
        }
        if (is_array($version) && isset($version['content'])) {
            $version['content'] = $sanitizer->sanitize($version['content']);
        }

        $pageData = array(
            'kbReady' => $service->isReady(),
            'kbPermissions' => $permissions,
            'kbArticle' => $article,
            'kbArticleTagsText' => $bundle !== null ? $bundle['tags_text'] : '',
            'kbArticleProductIds' => $bundle !== null ? $bundle['product_ids'] : array(),
            'kbArticleRelatedIds' => $bundle !== null ? $bundle['related_ids'] : array(),
            'kbArticleRelated' => $bundle !== null ? $bundle['related'] : array(),
            'kbVersions' => $bundle !== null ? $bundle['versions'] : array(),
            'kbVersion' => $version,
            'kbCategories' => $taxonomy['categories'],
            'kbSections' => $taxonomy['sections'],
            'kbSectionsByCategory' => $taxonomy['sections_by_category'],
            'kbProducts' => $service->getProductOptions(),
            'kbPickerArticles' => $service->articleModel()->listPickerArticles($articleId),
            'kbStatuses' => KnowledgeArticleModel::statuses(),
            'kbVisibilities' => KnowledgeArticleModel::visibilities(),
            'kbHelpCenterUrl' => $article !== null
                ? $service->helpCenterUrl($article['slug'])
                : $service->helpCenterHomeUrl()
        );

        return $pageData;
    }


    /* ==================================================================
     | Publishing workflow
     |================================================================== */


    /**
     * One transition path for every workflow action, so the permission rule and
     * the state rule can never drift apart between actions.
     */
    protected function runTransition($articleId, $targetStatus)
    {
        $articleId = (int) $articleId;
        $permission = KnowledgeBaseService::permissionForTransition($targetStatus);
        $redirect = site_url('customer-support/knowledge/articles/' . $articleId . '/edit');

        if (!$this->canCustomerSupport($permission)) {
            return redirect()->to($redirect)
                ->with(
                    'customer_support_error',
                    'Access denied. This action needs the ' . $permission . ' permission.'
                );
        }

        if (strtoupper((string) $this->request->getMethod()) !== 'POST') {
            return redirect()->to($redirect)
                ->with('customer_support_error', 'Invalid request method.');
        }

        $service = new KnowledgeBaseService();

        try {
            $this->requireCustomerSupportBrandId();

            $result = $service->transition($articleId, $targetStatus, $this->actorId());

            if (empty($result['changed'])) {
                return redirect()->to($redirect)
                    ->with(
                        'customer_support_error',
                        'This article is already ' . $service->statusLabel($result['status']) . '.'
                    );
            }

            return redirect()->to($redirect)
                ->with(
                    'customer_support_success',
                    'Article moved to ' . $service->statusLabel($result['status']) . '.'
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Knowledge Base transition error: ' . $e->getMessage()
            );

            return redirect()->to($redirect)
                ->with('customer_support_error', $service->sanitizeMessage($e->getMessage()));
        }
    }

    /* ==================================================================
     | Internal preview
     |================================================================== */

    /**
     * Read-only internal rendering of an article.
     *
     * A plain management preview records nothing, so editing an article can
     * never inflate its view count. Opening it from a ticket (?ticket=NUMBER)
     * is a real agent read and is recorded with the TICKET source.
     */
    public function previewArticle($articleId)
    {
        if (!$this->canViewKnowledge()) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $pageData = $this->previewPayload((int) $articleId);
        if ($pageData === null) {
            return redirect()->to($this->tabUrl('articles'))
                ->with('customer_support_error', 'Knowledge Base article was not found.');
        }

        return $this->customerSupportUiResponse(
            $this->shellData($pageData, 'knowledge-article-preview', 'Article Preview')
        );
    }

    /**
     * Internal preview data. A ticket query records one agent read.
     * Returns null when the article is not in this workspace.
     *
     * @param int $articleId
     * @return array|null
     */
    public function previewPayload($articleId)
    {
        $service = new KnowledgeBaseService();
        $article = $service->getArticle((int) $articleId);

        if (!$article) {
            return null;
        }

        $sanitizer = new \App\Services\CustomerSupport\KnowledgeContentSanitizer();
        if (isset($article['content'])) {
            $article['content'] = $sanitizer->sanitize($article['content']);
        }

        $ticketNumber = trim((string) $this->request->getGet('ticket'));
        $ticketId = null;

        if ($ticketNumber !== '' && $this->canCustomerSupport('ticket.view')) {
            $ticket = \Api\V1\customerSupport\KnowledgeBaseApiController::ticketByNumber($ticketNumber);

            if ($ticket && !empty($ticket['internal_id'])) {
                $ticketId = (int) $ticket['internal_id'];

                (new KnowledgeAnalyticsService())->recordAgentView(
                    (int) $article['id'],
                    $this->actorId(),
                    $ticketId
                );
            }
        }

        $pageData = array(
            'kbPermissions' => $this->permissionFlags(),
            'kbArticle' => $article,
            'kbArticleTags' => $service->articleModel()->getTagsForArticle((int) $article['id']),
            'kbArticleProducts' => $service->articleModel()->getProductsForArticles(
                array((int) $article['id'])
            ),
            'kbArticleRelated' => $service->articleModel()->getRelatedArticles(
                (int) $article['id'],
                'internal'
            ),
            'kbHelpCenterUrl' => $service->helpCenterUrl($article['slug']),
            'kbPreviewTicket' => $ticketNumber !== '' ? $ticketNumber : null,
            'kbCanShare' => $service->getShareableArticle((int) $article['id']) !== null
        );

        return $pageData;
    }

    /* ==================================================================
     | Categories and sections
     |================================================================== */


    /**
     * Enable or disable a category. Categories are never deleted, so articles
     * can never be orphaned.
     */


    /* ==================================================================
     | Agent search + ticket insertion (JSON)
     |================================================================== */

    /**
     * Knowledge search for the Ticket Detail panel and the article picker.
     *
     * Internal articles are returned only when the agent holds kb.view, and
     * every row carries can_share so the UI knows what may go to a customer.
     */

    /**
     * Reduce article rows to exactly what the panel needs. Article content is
     * never included here.
     */
    protected function shapeArticles(array $rows, $ticketNumber = '')
    {
        $shaped = array();

        foreach ($rows as $row) {
            $articleId = (int) $row['id'];
            $previewUrl = site_url(
                'customer-support/knowledge/articles/' . $articleId . '/preview'
                . ($ticketNumber !== '' ? '?ticket=' . rawurlencode($ticketNumber) : '')
            );

            $shaped[] = array(
                'id' => $articleId,
                'title' => (string) $row['title'],
                'excerpt' => isset($row['excerpt']) ? (string) $row['excerpt'] : '',
                'status' => (string) $row['status'],
                'visibility' => (string) $row['visibility'],
                'is_internal' => !empty($row['is_internal']),
                'can_share' => !empty($row['can_share']),
                'share_blocked_reason' => isset($row['share_blocked_reason'])
                    ? (string) $row['share_blocked_reason']
                    : '',
                'category' => isset($row['category_name']) ? (string) $row['category_name'] : '',
                'section' => isset($row['section_name']) ? (string) $row['section_name'] : '',
                'views' => isset($row['view_count']) ? (int) $row['view_count'] : 0,
                'helpful' => isset($row['helpful_count']) ? (int) $row['helpful_count'] : 0,
                'preview_url' => $previewUrl,
                'help_center_url' => isset($row['help_center_url'])
                    ? (string) $row['help_center_url']
                    : ''
            );
        }

        return $shaped;
    }

    /**
     * Return the text an agent asked to insert into a ticket reply, and log the
     * usage.
     *
     * This endpoint is the server-side guard for requirement 38: the text for a
     * public reply is only produced when getShareableArticle() confirms the
     * article is PUBLISHED and PUBLIC (and its category and section are too).
     * An internal article is refused here even if the UI were bypassed.
     */
}

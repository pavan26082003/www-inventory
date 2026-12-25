<?php

namespace Api\V1\customerSupport;

use App\Models\CustomerSupport\KnowledgeArticleModel;
use App\Models\CustomerSupport\KnowledgeCategoryModel;
use App\Models\CustomerSupport\KnowledgeSectionModel;
use App\Services\CustomerSupport\KnowledgeAnalyticsService;
use App\Services\CustomerSupport\KnowledgeBaseService;
use App\Services\CustomerSupport\KnowledgeContentSanitizer;
use App\Services\CustomerSupport\KnowledgeSearchService;

/**
 * Build 14 customer Help Center.
 *
 * Reuses the existing Customer Portal identity and layout. Customers never
 * receive internal KB roles: every query here is published + public, enforced
 * in SQL by the article model. A guessed slug for a draft or INTERNAL article
 * returns the same not-found result as a missing article.
 *
 * PHP 7.4.33 compatible.
 */
class HelpCenterController extends CustomerPortalBaseController
{
    protected function knowledgeService()
    {
        return new KnowledgeBaseService();
    }

    protected function analyticsContext(array $portalContext)
    {
        return array(
            'identity_mapping_id' => isset($portalContext['identity_mapping_id'])
                ? $portalContext['identity_mapping_id']
                : null,
            'customer_id' => isset($portalContext['customer_id'])
                ? $portalContext['customer_id']
                : null,
            'customer_company_id' => isset($portalContext['customer_company_id'])
                ? $portalContext['customer_company_id']
                : null,
            'factor_user_id' => isset($portalContext['factor_user_id'])
                ? $portalContext['factor_user_id']
                : null
        );
    }

    /**
     * Same not-found for missing, internal, draft and archived articles.
     */
    protected function articleNotFound($context)
    {
        return $this->renderPortal(
            'help-article',
            'Article unavailable',
            array(
                'portalContext' => $context,
                'helpReady' => (new KnowledgeBaseService())->isReady(),
                'helpArticle' => null,
                'helpRelated' => array(),
                'helpTags' => array(),
                'helpProducts' => array(),
                'helpVote' => null,
                'helpUnavailable' => true
            )
        );
    }

    protected function portalFailure(\RuntimeException $e)
    {
        if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
            return redirect()->to(site_url('customer-support/portal/select-account'));
        }

        return redirect()->to(site_url('customer-support/portal'))
            ->with('customer_portal_error', $e->getMessage());
    }

    protected function helpCenterDisabled($context)
    {
        if (!\App\Services\CustomerSupport\FeatureFlagService::enabled('kb')
            || !\App\Services\CustomerSupport\FeatureFlagService::enabled('help_center')
        ) {
            return $this->articleNotFound($context);
        }

        return null;
    }

    public function homePayload()
    {
        $context = $this->requirePortalContext();
        if ($this->helpCenterDisabled($context) !== null) {
            return array(
                'portalContext' => $context,
                'helpReady' => false,
                'helpUnavailable' => true,
                'helpCategories' => array(),
                'helpPopular' => array(),
                'helpRecent' => array(),
                'helpFeatured' => array()
            );
        }
        $home = HelpCenterApiController::homeLists();

        return array(
            'portalContext' => $context,
            'helpReady' => $this->knowledgeService()->isReady(),
            'helpUnavailable' => false,
            'helpCategories' => $home['categories'],
            'helpPopular' => $home['popular'],
            'helpRecent' => $home['recent'],
            'helpFeatured' => $home['featured']
        );
    }

    public function searchPayload()
    {
        $context = $this->requirePortalContext();
        if ($this->helpCenterDisabled($context) !== null) {
            return array('helpReady' => false, 'helpUnavailable' => true, 'helpQuery' => '', 'helpSearch' => array('rows' => array(), 'total' => 0));
        }
        $query = trim((string) $this->request->getGet('q'));
        $page = max(1, (int) $this->request->getGet('page'));

        return array(
            'portalContext' => $context,
            'helpReady' => (new KnowledgeBaseService())->isReady(),
            'helpQuery' => $query,
            'helpSearch' => (new KnowledgeSearchService())->searchHelpCenter($query, $page, 10, $this->analyticsContext($context))
        );
    }

    public function categoryPayload($slug)
    {
        $context = $this->requirePortalContext();
        if ($this->helpCenterDisabled($context) !== null) {
            return null;
        }
        $category = HelpCenterApiController::categoryBySlug(trim((string) $slug));
        if (!$category) {
            return null;
        }

        return array(
            'portalContext' => $context,
            'helpReady' => true,
            'helpCategory' => $category,
            'helpSections' => HelpCenterApiController::publicSections((int) $category['id']),
            'helpArticles' => HelpCenterApiController::publicArticles(array('category_id' => (int) $category['id']), 'recent', 50)
        );
    }

    public function sectionPayload($slug)
    {
        $context = $this->requirePortalContext();
        if ($this->helpCenterDisabled($context) !== null) {
            return null;
        }
        $section = HelpCenterApiController::sectionBySlug(trim((string) $slug));
        if (!$section) {
            return null;
        }
        $category = HelpCenterApiController::categoryById((int) $section['category_id']);
        if (
            !$category
            || (string) $category['visibility'] !== KnowledgeCategoryModel::VISIBILITY_PUBLIC
            || (string) $category['status'] !== KnowledgeCategoryModel::STATUS_ACTIVE
        ) {
            return null;
        }

        return array(
            'portalContext' => $context,
            'helpReady' => true,
            'helpCategory' => $category,
            'helpSection' => $section,
            'helpArticles' => HelpCenterApiController::publicArticles(array('section_id' => (int) $section['id']), 'recent', 50)
        );
    }

    public function articlePayload($slug)
    {
        $context = $this->requirePortalContext();
        if ($this->helpCenterDisabled($context) !== null) {
            return array('helpUnavailable' => true, 'helpArticle' => null, 'helpRelated' => array(), 'helpTags' => array(), 'helpProducts' => array(), 'helpVote' => null);
        }
        $article = HelpCenterApiController::articleBySlug(trim((string) $slug));
        if (!$article) {
            return array('helpUnavailable' => true, 'helpArticle' => null, 'helpRelated' => array(), 'helpTags' => array(), 'helpProducts' => array(), 'helpVote' => null);
        }
        $analytics = new KnowledgeAnalyticsService();
        $analytics->recordHelpCenterView((int) $article['id'], $this->analyticsContext($context));
        $article['content_html'] = (new KnowledgeContentSanitizer())->sanitize(isset($article['content']) ? $article['content'] : '');
        $articleModel = new KnowledgeArticleModel();
        $products = $articleModel->getProductsForArticles(array((int) $article['id']));

        return array(
            'portalContext' => $context,
            'helpReady' => true,
            'helpArticle' => $article,
            'helpRelated' => $articleModel->getRelatedArticles((int) $article['id'], 'public'),
            'helpTags' => $articleModel->getTagsForArticle((int) $article['id']),
            'helpProducts' => isset($products[(int) $article['id']]) ? $products[(int) $article['id']] : array(),
            'helpVote' => $analytics->getVoterFeedback((int) $article['id'], $this->analyticsContext($context)),
            'helpUnavailable' => false
        );
    }

    public function index()
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }
            $service = $this->knowledgeService();
            $home = \Api\V1\customerSupport\HelpCenterApiController::homeLists();

            return $this->renderPortal(
                'help-center',
                'Help Center',
                array(
                    'portalContext' => $context,
                    'helpReady' => $service->isReady(),
                    'helpCategories' => $home['categories'],
                    'helpPopular' => $home['popular'],
                    'helpRecent' => $home['recent'],
                    'helpFeatured' => $home['featured']
                )
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }

    public function search()
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }
            $query = trim((string) $this->request->getGet('q'));
            $page = max(1, (int) $this->request->getGet('page'));

            $result = (new KnowledgeSearchService())->searchHelpCenter(
                $query,
                $page,
                10,
                $this->analyticsContext($context)
            );

            return $this->renderPortal(
                'help-search',
                $query !== '' ? 'Search: ' . $query : 'Search Help Center',
                array(
                    'portalContext' => $context,
                    'helpReady' => (new KnowledgeBaseService())->isReady(),
                    'helpQuery' => $query,
                    'helpSearch' => $result
                )
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }

    public function category($slug)
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }
            $slug = trim((string) $slug);
            $category = \Api\V1\customerSupport\HelpCenterApiController::categoryBySlug($slug);

            if (!$category) {
                return redirect()->to(site_url('customer-support/portal/help'))
                    ->with('customer_portal_error', 'That Help Center category is not available.');
            }

            return $this->renderPortal(
                'help-category',
                (string) $category['name'],
                array(
                    'portalContext' => $context,
                    'helpReady' => true,
                    'helpCategory' => $category,
                    'helpSections' => \Api\V1\customerSupport\HelpCenterApiController::publicSections((int) $category['id']),
                    'helpArticles' => \Api\V1\customerSupport\HelpCenterApiController::publicArticles(
                        array('category_id' => (int) $category['id']),
                        'recent',
                        50
                    )
                )
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }

    public function section($slug)
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }
            $slug = trim((string) $slug);
            $section = \Api\V1\customerSupport\HelpCenterApiController::sectionBySlug($slug);

            if (!$section) {
                return redirect()->to(site_url('customer-support/portal/help'))
                    ->with('customer_portal_error', 'That Help Center section is not available.');
            }

            $category = \Api\V1\customerSupport\HelpCenterApiController::categoryById((int) $section['category_id']);

            if (
                !$category
                || (string) $category['visibility'] !== KnowledgeCategoryModel::VISIBILITY_PUBLIC
                || (string) $category['status'] !== KnowledgeCategoryModel::STATUS_ACTIVE
            ) {
                return redirect()->to(site_url('customer-support/portal/help'))
                    ->with('customer_portal_error', 'That Help Center section is not available.');
            }

            $articles = \Api\V1\customerSupport\HelpCenterApiController::publicArticles(
                array('section_id' => (int) $section['id']),
                'recent',
                50
            );

            return $this->renderPortal(
                'help-section',
                (string) $section['name'],
                array(
                    'portalContext' => $context,
                    'helpReady' => true,
                    'helpCategory' => $category,
                    'helpSection' => $section,
                    'helpArticles' => $articles
                )
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }

    public function article($slug)
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }
            $article = \Api\V1\customerSupport\HelpCenterApiController::articleBySlug(trim((string) $slug));

            if (!$article) {
                return $this->articleNotFound($context);
            }

            $analytics = new KnowledgeAnalyticsService();
            $analytics->recordHelpCenterView(
                (int) $article['id'],
                $this->analyticsContext($context)
            );

            $sanitizer = new KnowledgeContentSanitizer();
            $article['content_html'] = $sanitizer->sanitize(
                isset($article['content']) ? $article['content'] : ''
            );

            $articleModel = new KnowledgeArticleModel();
            $related = $articleModel->getRelatedArticles((int) $article['id'], 'public');
            $tags = $articleModel->getTagsForArticle((int) $article['id']);
            $products = $articleModel->getProductsForArticles(array((int) $article['id']));

            return $this->renderPortal(
                'help-article',
                (string) $article['title'],
                array(
                    'portalContext' => $context,
                    'helpReady' => true,
                    'helpArticle' => $article,
                    'helpRelated' => $related,
                    'helpTags' => $tags,
                    'helpProducts' => isset($products[(int) $article['id']])
                        ? $products[(int) $article['id']]
                        : array(),
                    'helpVote' => $analytics->getVoterFeedback(
                        (int) $article['id'],
                        $this->analyticsContext($context)
                    ),
                    'helpUnavailable' => false
                )
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }

}

<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class HelpCenterApiController extends HelpCenterController
{
    /**
     * @return array
     */
    public static function homeLists()
    {
        $articles = new \App\Models\CustomerSupport\KnowledgeArticleModel();
        $categories = new \App\Models\CustomerSupport\KnowledgeCategoryModel();

        return array(
            'categories' => $categories->listPublicCategoriesWithCounts(),
            'popular' => $articles->listPublicArticles(array(), 'popular', 6, 0),
            'recent' => $articles->listPublicArticles(array(), 'recent', 6, 0),
            'featured' => $articles->listPublicArticles(array('featured' => 1), 'featured', 6, 0)
        );
    }

    /**
     * @param string $slug
     * @return array|null
     */
    public static function categoryBySlug($slug)
    {
        return (new \App\Models\CustomerSupport\KnowledgeCategoryModel())->getCategoryBySlug($slug, true);
    }

    /**
     * @param int $categoryId
     * @return array
     */
    public static function publicSections($categoryId)
    {
        return (new \App\Models\CustomerSupport\KnowledgeSectionModel())->listPublicSectionsForCategory((int) $categoryId);
    }

    /**
     * @param array $filters
     * @param string $sort
     * @param int $limit
     * @return array
     */
    public static function publicArticles(array $filters, $sort, $limit)
    {
        return (new \App\Models\CustomerSupport\KnowledgeArticleModel())->listPublicArticles($filters, $sort, $limit, 0);
    }

    /**
     * @param string $slug
     * @return array|null
     */
    public static function sectionBySlug($slug)
    {
        return (new \App\Models\CustomerSupport\KnowledgeSectionModel())->getSectionBySlug($slug, true);
    }

    /**
     * @param int $categoryId
     * @return array|null
     */
    public static function categoryById($categoryId)
    {
        return (new \App\Models\CustomerSupport\KnowledgeCategoryModel())->getCategory((int) $categoryId);
    }

    /**
     * @param string $slug
     * @return array|null
     */
    public static function articleBySlug($slug)
    {
        return (new \App\Models\CustomerSupport\KnowledgeArticleModel())->getPublicArticleBySlug($slug);
    }

    public function feedback($slug)
    {
        try {
            $context = $this->requirePortalContext();
            $blocked = $this->helpCenterDisabled($context);
            if ($blocked !== null) {
                return $blocked;
            }

            if (strtoupper((string) $this->request->getMethod()) !== 'POST') {
                return redirect()->to(site_url('customer-support/portal/help'));
            }

            $article = (new KnowledgeArticleModel())->getPublicArticleBySlug(trim((string) $slug));

            if (!$article) {
                return redirect()->to(site_url('customer-support/portal/help'))
                    ->with('customer_portal_error', 'That article is not available.');
            }

            $vote = strtolower(trim((string) $this->request->getPost('vote')));
            $isHelpful = $vote === 'yes' || $vote === '1' || $vote === 'helpful';

            if ($vote !== 'yes' && $vote !== 'no' && $vote !== '1' && $vote !== '0' && $vote !== 'helpful' && $vote !== 'not_helpful') {
                return redirect()->to(
                    site_url('customer-support/portal/help/article/' . rawurlencode((string) $article['slug']))
                )->with('customer_portal_error', 'Choose Yes or No.');
            }

            if ($vote === 'no' || $vote === '0' || $vote === 'not_helpful') {
                $isHelpful = false;
            }

            $result = (new KnowledgeAnalyticsService())->submitFeedback(
                (int) $article['id'],
                $isHelpful,
                $this->analyticsContext($context)
            );

            $message = !empty($result['recorded'])
                ? ($isHelpful ? 'Thanks — this article was marked helpful.' : 'Thanks — we recorded that this was not helpful.')
                : 'Your feedback could not be saved.';

            return redirect()->to(
                site_url('customer-support/portal/help/article/' . rawurlencode((string) $article['slug']))
            )->with(
                !empty($result['recorded']) ? 'customer_portal_success' : 'customer_portal_error',
                $message
            );
        } catch (\RuntimeException $e) {
            return $this->portalFailure($e);
        }
    }
}

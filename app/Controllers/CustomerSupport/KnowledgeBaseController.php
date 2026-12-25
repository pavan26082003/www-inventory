<?php

namespace App\Controllers\CustomerSupport;

/**
 * Knowledge Base page selection. PHP 7.4.33 compatible.
 */
class KnowledgeBaseController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canOpenKnowledge()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('knowledge-base', 'Knowledge Base', '', array(
            'json' => 'customer-support/api/knowledge'
        ));
    }

    /**
     * @return mixed
     */
    public function create()
    {
        if (!$this->canCustomerSupport('kb.create')) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('knowledge-article-edit', 'Knowledge Article', '', array(
            'json' => 'customer-support/api/knowledge/articles/new'
        ));
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function edit($id)
    {
        if (!$this->canCustomerSupport('kb.edit')
            && !$this->canCustomerSupport('kb.create')
            && !$this->canCustomerSupport('kb.view')
        ) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('knowledge-article-edit', 'Knowledge Article', '', array(
            'json' => 'customer-support/api/knowledge/articles/' . (int) $id . '/editor'
        ));
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function preview($id)
    {
        if (!$this->canOpenKnowledge()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('knowledge-article-preview', 'Knowledge Article', '', array(
            'json' => 'customer-support/api/knowledge/articles/' . (int) $id . '/preview'
        ));
    }

    /**
     * @return bool
     */
    protected function canOpenKnowledge()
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
}

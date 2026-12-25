<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\EmailTemplateCatalog;
use App\Services\CustomerSupport\EmailTemplateService;

/**
 * Email template library and designer. Brand-scoped. PHP 7.4 compatible.
 */
class EmailTemplateController extends CustomerSupportBaseController
{
    protected function service()
    {
        return new EmailTemplateService();
    }

    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (int) $this->login_user->id;
        }
        return null;
    }

    protected function canManage()
    {
        return $this->canCustomerSupport('email.manage');
    }

    public function index()
    {
        if (!$this->canCustomerSupport('email.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }
        $this->requireCustomerSupportBrandId();
        $filters = array(
            'q' => trim((string) $this->request->getGet('q')),
            'event_key' => trim((string) $this->request->getGet('event_key')),
            'status' => trim((string) $this->request->getGet('status')),
            'category' => trim((string) $this->request->getGet('category'))
        );
        if ($filters['category'] === '') {
            $filters['category'] = 'all';
        }

        return $this->shell('email-templates', 'Email Templates', $this->libraryPayload($filters));
    }

    /**
     * @param array $filters
     * @return array
     */
    public function libraryPayload(array $filters)
    {
        return array(
            'templates' => $this->service()->isReady() ? $this->service()->listTemplates($filters) : array(),
            'filters' => $filters,
            'ready' => $this->service()->isReady(),
            'can_manage' => $this->canManage(),
            'catalog' => EmailTemplateCatalog::events(),
            'categories' => EmailTemplateCatalog::categories(),
            'mode' => 'library'
        );
    }

    public function create()
    {
        return $this->editor(0);
    }

    public function edit($id)
    {
        return $this->editor((int) $id);
    }

    protected function editor($id)
    {
        if (!$this->canCustomerSupport('email.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }
        $this->requireCustomerSupportBrandId();
        $studio = $this->editorPayload($id);
        if ($studio === null) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', 'Template was not found for this brand.');
        }

        return $this->shell('email-template-editor', !empty($studio['template']) ? 'Edit Email Template' : 'New Email Template', $studio);
    }

    /**
     * Permitted template, assets, and editor configuration.
     * Returns null when an existing template is outside this brand.
     *
     * @param int $id
     * @return array|null
     */
    public function editorPayload($id)
    {
        $this->requireCustomerSupportBrandId();
        $id = (int) $id;
        $template = null;
        if ($id > 0) {
            $template = $this->service()->find($id);
            if (!$template) {
                return null;
            }
        }
        $assets = array();
        if ($this->service()->isReady()) {
            $assets = $template
                ? $this->service()->assetsForTemplate((int) $template['id'])
                : $this->service()->listDraftAssets($this->actorId());
        }
        $mailboxes = array();
        try {
            $mailboxes = \Api\V1\customerSupport\EmailTemplatesApiController::mailboxChoices();
        } catch (\Throwable $e) {
            $mailboxes = array();
        }

        return array(
            'template' => $template,
            'assets' => $assets,
            'imageLibrary' => $this->service()->isReady() ? $this->service()->libraryImages() : array(),
            'mailboxes' => $mailboxes,
            'ready' => $this->service()->isReady(),
            'mode' => 'editor',
            'editor_mode' => $id > 0 ? 'edit' : 'create',
            'brand' => $this->service()->brandProfile($template ? $template : array()),
            'can_manage' => $this->canManage(),
            'catalog' => EmailTemplateCatalog::events(),
            'categories' => EmailTemplateCatalog::categories()
        );
    }


    protected function postedAssetIds(array $input)
    {
        if (empty($input['asset_ids'])) {
            return array();
        }
        $ids = preg_split('/[^0-9]+/', (string) $input['asset_ids']);
        return is_array($ids) ? $ids : array();
    }

    protected function editorUrl($templateId)
    {
        return $templateId > 0
            ? site_url('customer-support/email/templates/' . $templateId . '/edit')
            : site_url('customer-support/email/templates/new');
    }

    protected function deny()
    {
        return redirect()->to(site_url('customer-support/email/templates'))
            ->with('customer_support_error', 'Access denied.');
    }

    protected function shell($page, $title, array $studio)
    {
        if (!isset($studio['can_manage'])) {
            $studio['can_manage'] = $this->canManage();
        }
        if (!isset($studio['catalog'])) {
            $studio['catalog'] = EmailTemplateCatalog::events();
        }
        if (!isset($studio['categories'])) {
            $studio['categories'] = EmailTemplateCatalog::categories();
        }
        return $this->customerSupportUiResponse( array(
            'page' => $page,
            'pageTitle' => $title,
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => session()->getFlashdata('customer_support_error'),
            'emailTemplateStudio' => $studio
        ));
    }
}

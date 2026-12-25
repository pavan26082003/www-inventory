<?php

namespace App\Controllers\CustomerSupport;

/**
 * Help Center page shell.
 *
 * Published articles are loaded by the Help Center JSON API.
 * PHP 7.4.33 compatible.
 */
class HelpCenterController extends \Api\V1\customerSupport\HelpCenterApiController
{
    public function index()
    {
        return $this->helpShell('help-center', 'Help Center', 'customer-support/api/portal/help');
    }

    public function search()
    {
        return $this->helpShell('help-search', 'Search Help Center', 'customer-support/api/portal/help/search');
    }

    public function category($slug)
    {
        return $this->helpShell(
            'help-category',
            'Help Category',
            'customer-support/api/portal/help/category/' . rawurlencode((string) $slug)
        );
    }

    public function section($slug)
    {
        return $this->helpShell(
            'help-section',
            'Help Section',
            'customer-support/api/portal/help/section/' . rawurlencode((string) $slug)
        );
    }

    public function article($slug)
    {
        return $this->helpShell(
            'help-article',
            'Help Article',
            'customer-support/api/portal/help/article/' . rawurlencode((string) $slug)
        );
    }

    protected function helpShell($page, $title, $endpoint)
    {
        try {
            $query = trim((string) $this->request->getServer('QUERY_STRING'));

            return $this->renderPortal($page, $title, array(
                'portalJsonEndpoint' => site_url($endpoint) . ($query !== '' ? '?' . $query : '')
            ));
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return redirect()->to(site_url('customer-support/portal'))
                ->with('customer_portal_error', $e->getMessage());
        }
    }
}

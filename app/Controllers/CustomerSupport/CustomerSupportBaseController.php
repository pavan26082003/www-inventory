<?php

namespace App\Controllers\CustomerSupport;

/**
 * Feature page controllers use this for access checks and view selection.
 *
 * Session and workspace helpers stay on the existing Customer Support base.
 * This class does not query tickets, products, customers, or other business tables.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportBaseController extends \Api\V1\customerSupport\CustomerSupportBaseController
{
    /**
     * Render one staff page shell.
     *
     * JSON transport puts the dataset URL on the view. The view markup is
     * included immediately. Fragment transport remains only where a page
     * has not yet been bound to structured JSON.
     *
     * @param string $page
     * @param string $title
     * @param string $permission
     * @param array $transport
     * @return mixed
     */
    protected function showStaffPage($page, $title, $permission, array $transport)
    {
        if ($this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/pending-setup'));
        }

        if ($permission !== '' && !$this->canCustomerSupport($permission)) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        $query = (string) $this->request->getUri()->getQuery();
        if (isset($transport['json']) && $transport['json'] !== '') {
            $endpoint = site_url($transport['json']);
            if ($query !== '') {
                $endpoint .= '?' . $query;
            }

            return $this->renderCustomerSupportPage($page, $title, array(
                'csJsonEndpoint' => $endpoint
            ));
        }

        $suffix = isset($transport['fragment']) ? (string) $transport['fragment'] : '';
        $endpoint = site_url('customer-support/api/ui/' . ltrim($suffix, '/'));
        if ($query !== '') {
            $endpoint .= '?' . $query;
        }

        return $this->renderCustomerSupportPage($page, $title, array(
            'csApiEndpoint' => $endpoint
        ));
    }
}

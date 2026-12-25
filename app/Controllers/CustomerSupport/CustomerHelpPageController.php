<?php

namespace App\Controllers\CustomerSupport;

use App\Services\CustomerSupport\CustomerHelpLinkService;

/**
 * Signed public-help page shell.
 *
 * FAQ rows come from the public help JSON API. Submission posts stay on the
 * existing token-scoped endpoints.
 * PHP 7.4.33 compatible.
 */
class CustomerHelpPageController extends \Api\V1\customerSupport\CustomerHelpController
{
    public function home()
    {
        $service = new CustomerHelpLinkService();
        if (!$service->session()) {
            return $this->unavailable();
        }
        $query = trim((string) $this->request->getGet('q'));

        return view('CustomerSupport/public/help', array(
            'articles' => array(),
            'query' => $query,
            'defaultPriority' => 'Medium',
            'notice' => session()->getFlashdata('cs_help_notice'),
            'ticketNumber' => session()->getFlashdata('cs_help_ticket'),
            'publicHelpEndpoint' => site_url('customer-support/api/help/public') . ($query !== '' ? '?q=' . rawurlencode($query) : '')
        ));
    }
}

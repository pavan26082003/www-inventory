<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Services\Crm\Social\SocialConnectionService;

class SalesPublicSocialController extends Controller
{
    public function callback($provider = '')
    {
        $code = (string) $this->request->getGet('code');
        $state = (string) $this->request->getGet('state');
        $error = (string) $this->request->getGet('error');
        if ($error !== '') {
            return $this->response->setBody('The provider declined the connection. Return to CRM Integrations and try again.');
        }
        try {
            (new SocialConnectionService())->finishOAuth((string) $provider, $code, $state);
            return redirect()->to(site_url('sales/admin') . '#crm/integrations');
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(400)->setBody($e->getMessage());
        }
    }
}

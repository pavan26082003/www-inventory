<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Services\Crm\Social\SocialLeadCaptureService;

/**
 * Public campaign lead form. No staff login.
 */
class SalesPublicCampaignLeadController extends Controller
{
    public function show($code = '')
    {
        try {
            $form = (new SocialLeadCaptureService())->view((string) $code, $this->visitorKey());
            return view('Sales/campaign_lead_form', array('form' => $form, 'error' => '', 'done' => false));
        } catch (\Throwable $e) {
            return view('Sales/campaign_lead_form', array(
                'form' => array('campaign' => '', 'theme' => '', 'provider_label' => '', 'code' => ''),
                'error' => $e->getMessage(),
                'done' => false,
            ));
        }
    }

    public function submit($code = '')
    {
        try {
            $result = (new SocialLeadCaptureService())->submit((string) $code, array(
                'name' => $this->request->getPost('name'),
                'phone' => $this->request->getPost('phone'),
                'email' => $this->request->getPost('email'),
                'company' => $this->request->getPost('company'),
                'message' => $this->request->getPost('message'),
            ), $this->visitorKey());
            return view('Sales/campaign_lead_form', array(
                'form' => array('campaign' => '', 'theme' => '', 'provider_label' => '', 'code' => (string) $code),
                'error' => '',
                'done' => true,
                'thanks' => (string) ($result['message'] ?? 'Thank you.'),
            ));
        } catch (\Throwable $e) {
            return view('Sales/campaign_lead_form', array(
                'form' => array(
                    'campaign' => '',
                    'theme' => '',
                    'provider_label' => '',
                    'code' => (string) $code,
                ),
                'error' => $e->getMessage(),
                'done' => false,
            ));
        }
    }

    protected function visitorKey(): string
    {
        return hash('sha256', (string) $this->request->getIPAddress());
    }
}

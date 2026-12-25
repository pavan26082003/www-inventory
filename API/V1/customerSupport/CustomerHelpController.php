<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\CustomerHelpLinkService;
use App\Services\CustomerSupport\SettingsService;
use CodeIgniter\Controller;

/**
 * Public post-sale help. Not a portal or agent login.
 * PHP 7.4.33 compatible.
 */
class CustomerHelpController extends Controller
{
    public function open($token)
    {
        $service = new CustomerHelpLinkService();
        $result = $service->open((string) $token, (string) $this->request->getIPAddress());
        if (empty($result['ok'])) {
            return $this->unavailable();
        }
        return redirect()->to($result['redirect']);
    }

    public function home()
    {
        $service = new CustomerHelpLinkService();
        if (!$service->session()) {
            return $this->unavailable();
        }
        $query = trim((string) $this->request->getGet('q'));
        return view('CustomerSupport/public/help', array(
            'articles' => $query !== '' ? $service->faq($query) : array(),
            'query' => $query,
            'defaultPriority' => (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium'),
            'notice' => session()->getFlashdata('cs_help_notice'),
            'ticketNumber' => session()->getFlashdata('cs_help_ticket')
        ));
    }


    public function publicHelpPayload($request)
    {
        $service = new CustomerHelpLinkService();
        if (!$service->session()) {
            return null;
        }
        $query = trim((string) $request->getGet('q'));

        return array(
            'articles' => $query !== '' ? $service->faq($query) : array(),
            'query' => $query,
            'defaultPriority' => (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium')
        );
    }

    protected function submit($category)
    {
        $service = new CustomerHelpLinkService();
        $result = $service->createHelpTicket(
            $category,
            (string) $this->request->getPost('subject'),
            (string) $this->request->getPost('description'),
            (string) $this->request->getPost('priority'),
            (string) $this->request->getPost('submission_id'),
            false
        );
        if (empty($result['ok'])) {
            if (isset($result['http']) && (int) $result['http'] === 429) {
                session()->setFlashdata('cs_help_notice', $result['message']);
                return redirect()->to(site_url('customer-support/help'));
            }
            return $this->unavailable();
        }
        session()->setFlashdata('cs_help_ticket', $result['ticket_number']);
        session()->setFlashdata('cs_help_notice', 'Your ' . strtolower($category) . ' was sent. Ticket number: ' . $result['ticket_number'] . '.');
        return redirect()->to(site_url('customer-support/help'));
    }

    protected function unavailable()
    {
        return $this->response
            ->setStatusCode(404)
            ->setBody('<!DOCTYPE html><html><body><p>This help link is unavailable or has expired.</p></body></html>');
    }
}

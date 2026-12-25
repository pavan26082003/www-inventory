<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class PortalApiController extends CustomerPortalController
{
    /**
     * @param int $companyId
     * @return array|null
     */
    public static function tenantCompany($companyId)
    {
        return (new \App\Models\CustomerSupport\CustomerCompanyModel())->getTenantCompanyById($companyId);
    }

    public function createTicket()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/portal/tickets/create'));
        }

        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();

            $files = $this->request->getFiles();
            $attachments = isset($files['attachments'])
                ? $files['attachments']
                : array();

            $result = $ticketService->createPortalTicket(
                $context,
                array(
                    'product_id' => (int) $this->request->getPost('product_id'),
                    'subject' => trim((string) $this->request->getPost('subject')),
                    'description' => trim((string) $this->request->getPost('description')),
                    'priority' => trim((string) $this->request->getPost('priority')),
                    'customer_branch_id' => $this->request->getPost('customer_branch_id')
                ),
                $attachments
            );

            if (empty($result['success'])) {
                return redirect()->back()
                    ->withInput()
                    ->with(
                        'customer_portal_error',
                        isset($result['message'])
                            ? $result['message']
                            : 'Ticket could not be created.'
                    );
            }

            if (!empty($result['warning'])) {
                session()->setFlashdata('customer_portal_warning', $result['warning']);
            }

            return redirect()->to(
                site_url(
                    'customer-support/portal/tickets/'
                    . rawurlencode($result['ticket_number'])
                )
            )->with('customer_portal_success', 'Ticket created successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal Create Ticket Error: ' . $e->getMessage());

            return redirect()->back()
                ->withInput()
                ->with('customer_portal_error', 'Ticket could not be created.');
        }
    }

    public function context()
    {
        try {
            $context = $this->requirePortalContext();

            return $this->response->setJSON(
                array(
                    'success' => true,
                    'message' => 'Customer portal identity resolved.',
                    'data' => $this->portalContextForResponse($context)
                )
            );
        } catch (\RuntimeException $e) {
            $statusCode = $e->getMessage() === 'Choose a customer account before opening Customer Support.'
                ? 409
                : 403;

            $payload = array(
                'success' => false,
                'message' => $e->getMessage()
            );

            if ($statusCode === 409) {
                try {
                    $payload['data'] = $this->portalContextService->listAccounts(
                        $this->currentPortalIdentity()
                    );
                } catch (\Throwable $ignored) {
                }
            }

            return $this->response->setStatusCode($statusCode)->setJSON($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal Context Error: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON(
                    array(
                        'success' => false,
                        'message' => 'Customer portal context could not be resolved.'
                    )
                );
        }
    }

    public function accounts()
    {
        try {
            $data = $this->portalContextService->listAccounts(
                $this->currentPortalIdentity()
            );

            return $this->response->setJSON(
                array('success' => true, 'data' => $data)
            );
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON(
                    array(
                        'success' => false,
                        'message' => 'Customer portal accounts could not be loaded.'
                    )
                );
        }
    }

    public function selectAccount()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response
                ->setStatusCode(405)
                ->setJSON(array('success' => false, 'message' => 'POST request required.'));
        }

        try {
            $identityId = (int) $this->request->getPost('identity_id');
            $context = $this->portalContextService->selectAccount(
                $this->currentPortalIdentity(),
                $identityId
            );
            $this->portalContext = $context;

            return $this->response->setJSON(
                array(
                    'success' => true,
                    'message' => 'Customer account selected.',
                    'data' => $this->portalContextForResponse($context)
                )
            );
        } catch (\InvalidArgumentException $e) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON(array('success' => false, 'message' => $e->getMessage()));
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON(
                    array(
                        'success' => false,
                        'message' => 'The selected customer account is not available.'
                    )
                );
        }
    }

    public function submitCsat($ticketId)
    {
        try {
            $context = $this->requirePortalContext();
            $customerId = isset($context['customer_id']) ? (int) $context['customer_id'] : 0;
            $service = new \App\Services\CustomerSupport\CsatService();
            $state = $service->getPortalSurveyState($ticketId, $customerId);

            if (empty($state['can_rate']) || empty($state['survey']['id'])) {
                return redirect()->to(site_url('customer-support/portal/tickets/' . rawurlencode((string) $ticketId)))
                    ->with('customer_portal_error', 'This survey is not available.');
            }

            $result = $service->submitSurvey(
                (int) $state['survey']['id'],
                $customerId,
                (int) $this->request->getPost('rating'),
                (string) $this->request->getPost('comment'),
                'PORTAL'
            );

            $flashKey = !empty($result['success'])
                ? 'customer_portal_success'
                : 'customer_portal_error';
            $message = isset($result['message'])
                ? $result['message']
                : 'Feedback could not be saved.';

            return redirect()->to(site_url('customer-support/portal/tickets/' . rawurlencode((string) $ticketId)))
                ->with($flashKey, $message);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }

    public function companyUserAction($identityId)
    {
        $back = site_url('customer-support/portal/company-users');

        try {
            $context = $this->requirePortalContext();
            $action = strtolower(trim((string) $this->request->getPost('action')));
            $payload = array(
                'access_scope' => (string) $this->request->getPost('access_scope'),
                'branch_ids' => $this->request->getPost('branches')
            );
            if (!is_array($payload['branch_ids'])) {
                $payload['branch_ids'] = array();
            }

            (new \App\Services\CustomerSupport\CustomerPortalCompanyUserService())
                ->apply($context, (int) $identityId, $action, $payload);

            return redirect()->to($back)
                ->with('customer_portal_success', 'Company user access updated.');
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            return redirect()->to($back)
                ->with('customer_portal_error', $e->getMessage());
        }
    }
}

<?php

namespace Api\V1\customerSupport\Tickets;

use Api\V1\customerSupport\Base\CustomerSupportApiController;
use App\Services\CustomerSupport\TicketService;

/**
 * Structured ticket queue data. Ticket mutations stay on the existing action routes.
 * PHP 7.4.33 compatible.
 */
class TicketDataApiController extends CustomerSupportApiController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        $failed = $this->customerSupportInitializationFailure();
        if ($failed) {
            return $failed;
        }

        try {
            if (!$this->canCustomerSupport('ticket.view')) {
                $error = $this->customerSupportPermissionErrorResponse();
                if ($error) {
                    return $error;
                }

                return $this->jsonFail('You do not have permission to view tickets.', 403);
            }

            $this->requireCustomerSupportBrandId();
            $this->releaseCustomerSupportSessionLock();
            $request = $this->request;
            $query = array(
                'q' => trim((string) $request->getGet('q')),
                'status' => trim((string) $request->getGet('status')),
                'priority' => trim((string) $request->getGet('priority')),
                'product' => trim((string) $request->getGet('product')),
                'team' => trim((string) $request->getGet('team')),
                'agent' => trim((string) $request->getGet('agent')),
                'source' => trim((string) $request->getGet('source')),
                'source_module' => trim((string) $request->getGet('source_module')),
                'sort' => trim((string) $request->getGet('sort')),
                'dir' => trim((string) $request->getGet('dir')),
                'page' => (int) $request->getGet('page'),
                'per_page' => (int) $request->getGet('per_page')
            );
            if ($query['per_page'] <= 0) {
                $query['per_page'] = 25;
            }

            $service = new TicketService();
            $page = $service->getTicketPage($query);

            return $this->jsonData(array(
                'persistence_ready' => $service->isReady(),
                'items' => isset($page['tickets']) ? $page['tickets'] : array(),
                'pagination' => array(
                    'page' => isset($page['page']) ? (int) $page['page'] : 1,
                    'per_page' => isset($page['per_page']) ? (int) $page['per_page'] : $query['per_page'],
                    'total' => isset($page['total']) ? (int) $page['total'] : 0,
                    'pages' => isset($page['pages']) ? (int) $page['pages'] : 0
                ),
                'status_counts' => isset($page['status_counts']) ? $page['status_counts'] : array(),
                'filters' => $service->getFilterOptions(),
                'create_options' => $service->getCreateOptions(),
                'query' => $query
            ));
        } catch (\Throwable $e) {
            $this->logCustomerSupportFailure('tickets-index', $e);

            return $this->jsonFail('Unable to load tickets.', 500);
        }
    }

    /**
     * Staff ticket detail dataset. Mutations stay on the existing ticket routes.
     *
     * @param string $ticketNumber
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function detail($ticketNumber)
    {
        if (!$this->canCustomerSupport('ticket.view')) {
            $error = $this->customerSupportPermissionErrorResponse();
            if ($error) {
                return $error;
            }

            return $this->jsonFail('You do not have permission to view tickets.', 403);
        }

        try {
            $legacy = new \Api\V1\customerSupport\CustomerSupportController();
            $legacy->initController($this->request, $this->response, $this->logger);
            $payload = $legacy->ticketDetailPayload($ticketNumber);
            if (!is_array($payload)) {
                return $this->jsonFail('Unable to load this ticket.', 500);
            }

            return $this->jsonData($payload);
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            return $this->jsonFail('Ticket not found.', 404);
        } catch (\Throwable $e) {
            $message = $e->getMessage() === 'Access denied.'
                ? 'Access denied. This ticket is outside your data scope.'
                : 'Unable to load this ticket.';
            $status = $e->getMessage() === 'Access denied.' ? 403 : 500;
            log_message('error', 'Customer Support ticket detail API failed: ' . $e->getMessage());

            return $this->jsonFail($message, $status);
        }
    }
}

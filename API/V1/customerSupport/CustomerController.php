<?php

namespace Api\V1\customerSupport;

use App\Models\CustomerSupport\CustomerModel;
use App\Models\CustomerSupport\CustomerCompanyModel;

class CustomerController extends CustomerSupportBaseController
{
    /**
     * @var CustomerModel
     */
    protected $customerModel;

    /**
     * @var CustomerCompanyModel
     */
    protected $companyModel;

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->customerModel =
            new CustomerModel();

        $this->companyModel =
            new CustomerCompanyModel();
    }

    /**
     * JSON response helper.
     *
     * @param array $data
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonResponse(
        array $data,
        $status = 200
    ) {
        return $this->response
            ->setStatusCode((int) $status)
            ->setContentType('application/json')
            ->setJSON($data);
    }

    /**
     * Customer list page.
     *
     * GET:
     *
     * /customer-support/customers
     */
    public function index()
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }


        try {

            $data = array_merge(array(
                'page' =>
                    'customers',

                'pageTitle' =>
                    'Customers'
            ), $this->listPayload());

            return $this->customerSupportUiResponse(
                
                $data
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Page Error: '
                . $e->getMessage()
            );

            return $this->customerSupportUiResponse(
                
                array(
                    'page' =>
                        'customers',

                    'pageTitle' =>
                        'Customers',

                    'customers' =>
                        array(),

                    'companies' =>
                        array(),

                    'tenant' =>
                        null,


                    'support_brand_id' =>
                        null,

                    'customer_support_error' =>
                        $e->getMessage()
                )
            );
        }
    }

    /**
     * @return array
     */
    public function listPayload()
    {
        $this->requireCustomerSupportBrandId();

        return array(
            'customers' => $this->customerModel->getTenantCustomers(),
            'companies' => $this->companyModel->getTenantCompanies(),
            'support_brand_id' => $this->customerModel->getCurrentBrandId()
        );
    }

    /**
     * Customer detail page.
     *
     * GET:
     *
     * /customer-support/customers/view/{id}
     */
    public function detail($id)
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }


        $payload = $this->detailPayload($id);

        $data = array(
            'page' =>
                'customer-detail',

            'pageTitle' =>
                isset($payload['customer']['name'])
                    ? $payload['customer']['name']
                    : 'Customer',

            'customer' => $payload['customer'],
            'companies' => $payload['companies'],
            'support_brand_id' => $payload['support_brand_id'],
            'portalAccess' => $payload['portalAccess'],
            'canCustomerEdit' => $payload['canCustomerEdit'],
            'canViewTickets' => $payload['canViewTickets'],
            'customerTickets' => $payload['customerTickets'],
            'customerTicketCounts' => $payload['customerTicketCounts'],
            'customerActivities' => $payload['customerActivities'],
            'customerTicketError' => $payload['customerTicketError'],
            'ticketQuery' => $payload['ticketQuery'],
            'ticketStatus' => $payload['ticketStatus'],
            'activeTab' => $payload['activeTab']
        );

        return $this->customerSupportUiResponse(
            
            $data
        );
    }

    /**
     * @param int|string $id
     * @return array
     */
    public function detailPayload($id)
    {
        $this->requireCustomerSupportBrandId();
        $customer = $this->customerModel->getTenantCustomerById($id);
        if (!$customer) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Customer not found.'
            );
        }

        $companies = $this->companyModel->getTenantCompanies();
        $brandId = (int) $this->customerModel->getCurrentBrandId();
        $portalAccess = (new \App\Services\CustomerSupport\CustomerPortalAccessAdminService())
            ->getPageState($brandId, $customer);
        $provisioning = new \App\Services\CustomerSupport\CustomerPortalIdentityProvisioningService();
        $portalAccess['link'] = $provisioning->getLinkState($brandId, $customer);
        if (!empty($portalAccess['identities']) && is_array($portalAccess['identities'])) {
            $portalAccess['identities'] = $provisioning->applyUserLabels($portalAccess['identities']);
        }

        $activeTab = strtolower(trim((string) $this->request->getGet('tab')));
        if (!in_array($activeTab, array('overview', 'tickets', 'portal', 'activity'), true)) {
            $activeTab = 'overview';
        }
        $ticketQuery = trim((string) $this->request->getGet('ticket_q'));
        $ticketStatus = trim((string) $this->request->getGet('ticket_status'));
        if ($ticketQuery !== '' && $activeTab === 'overview' && $this->request->getGet('tab') === null) {
            $activeTab = 'tickets';
        }

        $customerTickets = array();
        $customerTicketCounts = array(
            'All' => 0,
            'New' => 0,
            'Open' => 0,
            'In Progress' => 0,
            'Pending Customer' => 0,
            'Resolved' => 0,
            'Closed' => 0
        );
        $customerActivities = array();
        $customerTicketError = '';
        $canViewTickets = $this->canCustomerSupport('ticket.view');
        if ($canViewTickets) {
            try {
                $scope = $this->authorizationService->getTicketScopeContext();
                $profile = \Api\V1\customerSupport\CustomersApiController::profileTickets(
                    $scope,
                    (int) $customer['id'],
                    $ticketQuery,
                    $ticketStatus
                );
                $customerTicketCounts = $profile['counts'];
                $customerTickets = $profile['tickets'];
                $customerActivities = $profile['activities'];
            } catch (\Throwable $e) {
                log_message('error', 'Customer detail tickets could not be loaded: ' . $e->getMessage());
                $customerTicketError = 'Customer tickets could not be loaded.';
            }
        }

        return array(
            'customer' => $customer,
            'companies' => $companies,
            'support_brand_id' => $brandId,
            'portalAccess' => $portalAccess,
            'canCustomerEdit' => $this->canCustomerSupport('customer.edit'),
            'canViewTickets' => $canViewTickets,
            'customerTickets' => $customerTickets,
            'customerTicketCounts' => $customerTicketCounts,
            'customerActivities' => $customerActivities,
            'customerTicketError' => $customerTicketError,
            'ticketQuery' => $ticketQuery,
            'ticketStatus' => $ticketStatus,
            'activeTab' => $activeTab
        );
    }

    /**
     * Save visibility and customer-branch mappings for an existing portal identity.
     *
     * POST /customer-support/customers/{id}/portal-access
     *
     * @param int $id
     * @return \CodeIgniter\HTTP\RedirectResponse
     */

    /**
     * Link an eligible E-Factor user to this customer.
     *
     * POST /customer-support/customers/{id}/portal-identities/link
     *
     * @param int $id
     * @return \CodeIgniter\HTTP\RedirectResponse
     */

    /**
     * Revoke portal access for one active identity on this customer.
     *
     * POST /customer-support/customers/{customerId}/portal-identities/{identityId}/deactivate
     *
     * @param int $customerId
     * @param int $identityId
     * @return \CodeIgniter\HTTP\RedirectResponse
     */

    /**
     * JSON customer data endpoint.
     *
     * GET:
     *
     * /customer-support/customers/data
     */

    /**
     * Current Customer Support context.
     *
     * GET:
     *
     * /customer-support/customers/context
     */

    /**
     * JSON customer detail endpoint.
     *
     * GET:
     *
     * /customer-support/customers/{id}
     */

    /**
     * Create customer.
     *
     * POST:
     *
     * /customer-support/customers/create
     */

    /**
     * Update customer.
     *
     * POST:
     *
     * /customer-support/customers/{id}/update
     */

    /**
     * Soft delete customer.
     *
     * POST:
     *
     * /customer-support/customers/{id}/delete
     */
}
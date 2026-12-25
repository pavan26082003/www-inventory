<?php

namespace Api\V1\customerSupport;

use App\Models\CustomerSupport\CustomerCompanyModel;

class CustomerCompanyController extends CustomerSupportBaseController
{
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

        $this->companyModel =
            new CustomerCompanyModel();
    }

    /**
     * Return JSON response.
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
     * HTML list page.
     *
     * GET /customer-support/customer-companies/page
     */
    public function page()
    {
        if (!$this->canCustomerSupport('company.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        return $this->customerSupportUiResponse(array_merge(array(
            'page' => 'customer-companies',
            'pageTitle' => 'Customer Companies'
        ), $this->pagePayload()));
    }

    /**
     * @return array
     */
    public function pagePayload()
    {
        $companies = $this->companyModel->getTenantCompanies();

        return array(
            'companies' => $companies,
            'companyCustomerCounts' => $this->customerCounts($companies),
            'companyTicketCounts' => $this->ticketCounts($companies),
            'companyBrandLabels' => $this->brandLabels($companies)
        );
    }

    /**
     * HTML company detail.
     *
     * GET /customer-support/customer-companies/view/{id}
     *
     * @param int $id
     * @return mixed
     */
    public function viewCompany($id)
    {
        if (!$this->canCustomerSupport('company.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $payload = $this->detailPayload($id);

        return $this->customerSupportUiResponse(array_merge(array(
            'page' => 'customer-company-detail',
            'pageTitle' => isset($payload['company']['name']) ? $payload['company']['name'] : 'Customer Company'
        ), $payload));
    }

    /**
     * @param int|string $id
     * @return array
     */
    public function detailPayload($id)
    {
        $this->requireCustomerSupportBrandId();
        $company = $this->companyModel->getTenantCompanyById($id);
        if (!$company) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Customer company was not found.'
            );
        }

        $companyId = (int) $company['id'];
        $customers = array();
        foreach (\Api\V1\customerSupport\CompaniesApiController::tenantCustomers() as $customer) {
            if ((int) $customer['customer_company_id'] === $companyId) {
                $customers[] = $customer;
            }
        }

        return array(
            'company' => $company,
            'companyCustomers' => $customers,
            'companyPortalSummary' => $this->portalSummary($companyId),
            'companyBranches' => $this->branchChoices($company),
            'companyBrandLabels' => $this->brandLabels(array($company))
        );
    }

    /**
     * @param array $companies
     * @return array
     */
    protected function customerCounts(array $companies)
    {
        $wanted = array();
        foreach ($companies as $company) {
            $wanted[(int) $company['id']] = 0;
        }
        foreach (\Api\V1\customerSupport\CompaniesApiController::tenantCustomers() as $customer) {
            $companyId = (int) $customer['customer_company_id'];
            if (isset($wanted[$companyId])) {
                $wanted[$companyId]++;
            }
        }

        return $wanted;
    }

    /**
     * @param array $companies
     * @return array
     */
    protected function ticketCounts(array $companies)
    {
        $wanted = array();
        foreach ($companies as $company) {
            $wanted[(int) $company['id']] = 0;
        }
        if (empty($wanted)) {
            return $wanted;
        }
        $brandId = (int) \App\Services\CustomerSupport\BrandContext::current()->getBrandId();
        $rows = $this->companyModel->db->table('cs_tickets')
            ->select('customer_company_id, COUNT(*) AS total', false)
            ->where('support_brand_id', $brandId)
            ->where('deleted_at', null)
            ->groupBy('customer_company_id')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $companyId = (int) $row['customer_company_id'];
            if (isset($wanted[$companyId])) {
                $wanted[$companyId] = (int) $row['total'];
            }
        }

        return $wanted;
    }

    /**
     * @param array $companies
     * @return array
     */
    protected function brandLabels(array $companies)
    {
        $labels = array();
        $resolver = new \App\Services\CustomerSupport\BrandResolver();
        foreach ($companies as $company) {
            $factorBrandId = isset($company['factor_brand_id']) ? (int) $company['factor_brand_id'] : 0;
            if ($factorBrandId <= 0 || isset($labels[$factorBrandId])) {
                continue;
            }
            $brand = $resolver->getBrandById($factorBrandId);
            $name = ($brand && isset($brand['name'])) ? trim((string) $brand['name']) : '';
            $labels[$factorBrandId] = $name !== '' ? $name . ' (' . $factorBrandId . ')' : (string) $factorBrandId;
        }

        return $labels;
    }

    /**
     * @param int $companyId
     * @return array
     */
    protected function portalSummary($companyId)
    {
        $brandId = (int) $this->companyModel->getCurrentBrandId();
        $rows = \Config\CustomerSupport_Database::ci()->table('cs_customer_portal_identities')
            ->select('status, deleted_at')
            ->where('support_brand_id', $brandId)
            ->where('customer_company_id', (int) $companyId)
            ->get()
            ->getResultArray();
        $active = 0;
        $inactive = 0;
        foreach ($rows as $row) {
            if (!empty($row['deleted_at'])) {
                continue;
            }
            if (strcasecmp((string) $row['status'], 'Active') === 0) {
                $active++;
            } else {
                $inactive++;
            }
        }

        return array('active' => $active, 'inactive' => $inactive);
    }

    /**
     * @param array $company
     * @return array
     */
    protected function branchChoices(array $company)
    {
        $factorBrandId = isset($company['factor_brand_id']) ? (int) $company['factor_brand_id'] : 0;
        if ($factorBrandId <= 0) {
            return array();
        }

        $choices = array();
        foreach ((new \App\Services\CustomerSupport\CustomerBranchResolver())->findByCustomerBrandId($factorBrandId) as $branch) {
            $name = isset($branch['name']) ? trim((string) $branch['name']) : '';
            $code = isset($branch['branch_code']) ? trim((string) $branch['branch_code']) : '';
            $choices[] = array(
                'id' => (int) $branch['id'],
                'label' => ($name !== '' && $code !== '') ? $name . ' (' . $code . ')' : ($name !== '' ? $name : 'Branch / site')
            );
        }

        return $choices;
    }

    /**
     * Show current tenant information.
     *
     * GET:
     *
     * /customer-support/customer-companies/context
     */

    /**
     * List companies belonging to
     * the current tenant.
     *
     * GET:
     *
     * /customer-support/customer-companies
     */

    /**
     * Get one company.
     *
     * GET:
     *
     * /customer-support/customer-companies/(:num)
     */

    /**
     * Create a company.
     *
     * POST:
     *
     * /customer-support/customer-companies/create
     *
     * Expected fields:
     *
     * company_code
     * name
     * email
     * phone
     * website
     * address
     * status
     */

    /**
     * Update a company.
     *
     * POST:
     *
     * /customer-support/customer-companies/(:num)/update
     */

    /**
     * Soft delete a company.
     *
     * POST:
     *
     * /customer-support/customer-companies/(:num)/delete
     */
}
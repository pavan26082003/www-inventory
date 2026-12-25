<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class CustomersApiController extends CustomerController
{
    /**
     * @param array $scope
     * @param int $customerId
     * @param string $query
     * @param string $status
     * @return array
     */
    public static function profileTickets($scope, $customerId, $query, $status)
    {
        return (new \App\Services\CustomerSupport\TicketService())->customerProfile(
            $scope,
            $customerId,
            $query,
            $status
        );
    }

    public function savePortalAccess($id)
    {
        $back = site_url('customer-support/customers/view/' . (int) $id) . '?tab=portal';

        if (!$this->canCustomerSupport('customer.edit')) {
            return redirect()->to($back)
                ->with('customer_support_error', 'Access denied.');
        }

        $admin = new \App\Services\CustomerSupport\CustomerPortalAccessAdminService();

        try {
            $this->requireCustomerSupportBrandId();
            $customer = $this->customerModel->getTenantCustomerById($id);
            if (!$customer) {
                return redirect()->to(site_url('customer-support/customers'))
                    ->with('customer_support_error', 'Customer not found.');
            }

            $branchIds = $this->request->getPost('branches');
            if (!is_array($branchIds)) {
                $branchIds = array();
            }
            $admin->save(
                (int) $this->customerModel->getCurrentBrandId(),
                $customer,
                (int) $this->request->getPost('portal_identity_id'),
                (string) $this->request->getPost('access_scope'),
                $branchIds,
                $this->request->getPost('sync_branches') === '1',
                $this->authorizationService->getCurrentActorId(),
                $this->request->getPost('assigned_customer_role')
            );
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if ($message === '') {
                $message = 'Portal access could not be saved.';
            }
            return redirect()->to($back)
                ->with('customer_support_error', $message);
        }

        return redirect()->to($back)
            ->with('customer_support_success', 'Portal access updated.');
    }

    public function linkPortalIdentity($id)
    {
        $back = site_url('customer-support/customers/view/' . (int) $id) . '?tab=portal';

        if (!$this->canCustomerSupport('customer.edit')) {
            return redirect()->to($back)
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $customer = $this->customerModel->getTenantCustomerById($id);
            if (!$customer) {
                return redirect()->to(site_url('customer-support/customers'))
                    ->with('customer_support_error', 'Customer not found.');
            }

            $result = (new \App\Services\CustomerSupport\CustomerPortalIdentityProvisioningService())
                ->link(
                    (int) $this->customerModel->getCurrentBrandId(),
                    $customer,
                    (int) $this->request->getPost('factor_user_id'),
                    $this->authorizationService->getCurrentActorId()
                );
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if ($message === '') {
                $message = 'Portal identity could not be linked.';
            }
            return redirect()->to($back)
                ->with('customer_support_error', $message);
        }

        if (!empty($result['already_linked'])) {
            return redirect()->to($back)
                ->with('customer_support_error', 'This E-Factor user is already linked to this customer.');
        }

        $message = !empty($result['reactivated'])
            ? 'Portal identity reactivated.'
            : 'Portal identity linked.';

        return redirect()->to($back)
            ->with('customer_support_success', $message);
    }

    public function deactivatePortalIdentity($customerId, $identityId)
    {
        $back = site_url('customer-support/customers/view/' . (int) $customerId) . '?tab=portal';

        if (!$this->canCustomerSupport('customer.edit')) {
            return redirect()->to($back)
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $customer = $this->customerModel->getTenantCustomerById($customerId);
            if (!$customer) {
                return redirect()->to(site_url('customer-support/customers'))
                    ->with('customer_support_error', 'Customer not found.');
            }

            $result = (new \App\Services\CustomerSupport\CustomerPortalIdentityLifecycleService())
                ->deactivate(
                    (int) $this->customerModel->getCurrentBrandId(),
                    $customer,
                    (int) $identityId,
                    $this->authorizationService->getCurrentActorId()
                );
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if ($message === '') {
                $message = 'Portal access could not be deactivated.';
            }
            return redirect()->to($back)
                ->with('customer_support_error', $message);
        }

        if (!empty($result['already_inactive'])) {
            return redirect()->to($back)
                ->with('customer_support_error', 'This portal identity is already inactive.');
        }

        return redirect()->to($back)
            ->with('customer_support_success', 'Portal access deactivated.');
    }

    public function data()
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $this->requireCustomerSupportBrandId();

            $customers =
                $this->customerModel
                    ->getTenantCustomers();

            return $this->jsonResponse(
                array(
                    'success' => true,


                    'support_brand_id' =>
                        $this->customerModel
                            ->getCurrentBrandId(),

                    'count' =>
                        count($customers),

                    'customers' =>
                        $customers
                )
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Data Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }

    public function context()
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $brandId = $this->requireCustomerSupportBrandId();

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'support_brand_id' =>
                        (int) $brandId
                )
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Context Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }

    public function show($id)
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $this->requireCustomerSupportBrandId();

            $customer =
                $this->customerModel
                    ->getTenantCustomerById($id);

            if (!$customer) {

                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer was not found in the current tenant.'
                    ),
                    404
                );
            }

            return $this->jsonResponse(
                array(
                    'success' => true,


                    'support_brand_id' =>
                        $this->customerModel
                            ->getCurrentBrandId(),

                    'customer' =>
                        $customer
                )
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Show Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }

    public function create()
    {
        if (!$this->canCustomerSupport('customer.create')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $this->requireCustomerSupportBrandId();

            $data =
                $this->request->getPost();

            $customerId =
                $this->customerModel
                    ->createCustomer(
                        $data
                    );

            $customer =
                $this->customerModel
                    ->getTenantCustomerById(
                        $customerId
                    );

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer created successfully.',


                    'support_brand_id' =>
                        $this->customerModel
                            ->getCurrentBrandId(),

                    'customer_id' =>
                        $customerId,

                    'customer' =>
                        $customer
                ),
                201
            );

        } catch (\InvalidArgumentException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                422
            );

        } catch (\RuntimeException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                409
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Create Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }

    public function update($id)
    {
        if (!$this->canCustomerSupport('customer.edit')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $this->requireCustomerSupportBrandId();

            $data =
                $this->request->getPost();

            $updated =
                $this->customerModel
                    ->updateCustomer(
                        $id,
                        $data
                    );

            if (!$updated) {

                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer was not found in the current tenant or could not be updated.'
                    ),
                    404
                );
            }

            $customer =
                $this->customerModel
                    ->getTenantCustomerById(
                        $id
                    );

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer updated successfully.',


                    'support_brand_id' =>
                        $this->customerModel
                            ->getCurrentBrandId(),

                    'customer' =>
                        $customer
                )
            );

        } catch (\InvalidArgumentException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                422
            );

        } catch (\RuntimeException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                409
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Update Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }

    public function delete($id)
    {
        if (!$this->canCustomerSupport('customer.delete')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {

            $this->requireCustomerSupportBrandId();

            $deleted =
                $this->customerModel
                    ->deleteCustomer(
                        $id
                    );

            if (!$deleted) {

                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer was not found in the current tenant.'
                    ),
                    404
                );
            }

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer deleted successfully.',


                    'customer_id' =>
                        (int) $id
                )
            );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Customer Delete Error: '
                . $e->getMessage()
            );

            return $this->jsonResponse(
                array(
                    'success' => false,

                    'message' =>
                        $e->getMessage()
                ),
                500
            );
        }
    }
}

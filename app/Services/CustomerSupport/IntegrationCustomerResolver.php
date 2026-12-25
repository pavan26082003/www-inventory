<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\CustomerModel;
use App\Models\CustomerSupport\CustomerPortalIdentityModel;

/**
 * Resolves a module's global customer context to one Customer Support customer.
 * Creates a local company only after a verified HRMS intent. Does not create portal identities.
 * PHP 7.4.33 compatible.
 */
class IntegrationCustomerResolver
{
    /**
     * @param array $input
     * @return array
     */
    public function resolve(array $input, array $verifiedCompany = array())
    {
        unset($input['hrms_verified_onboarding']);
        unset($input['hrms_verified_company_name']);
        unset($input['hrms_verified_factor_brand_id']);
        unset($input['hrms_verified_source_module']);
        $verifiedBrandId = isset($verifiedCompany['factor_brand_id']) ? (int) $verifiedCompany['factor_brand_id'] : 0;
        $verifiedName = isset($verifiedCompany['company_name']) ? trim((string) $verifiedCompany['company_name']) : '';
        $postedBrandId = isset($input['factor_brand_id']) ? (int) $input['factor_brand_id'] : 0;
        if ($verifiedBrandId > 0
            && $verifiedName !== ''
            && $verifiedBrandId === $postedBrandId
            && strtoupper((string) (isset($verifiedCompany['source_module']) ? $verifiedCompany['source_module'] : '')) === 'HRMS'
        ) {
            $input['hrms_verified_onboarding'] = 1;
            $input['hrms_verified_company_name'] = $verifiedName;
            $input['hrms_verified_factor_brand_id'] = $verifiedBrandId;
            $input['hrms_verified_source_module'] = 'HRMS';
        }

        $supportBrandId = (int) BrandContext::current()->getBrandId();
        if ($supportBrandId <= 0) {
            return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
        }

        $moduleAsserted = !empty($input['module_asserted_identity']);
        $factorBrandId = isset($input['factor_brand_id']) ? (int) $input['factor_brand_id'] : 0;
        $factorUserId = $this->factorUserId($input);
        $email = $this->email($input);
        $customerId = isset($input['customer_id']) ? (int) $input['customer_id'] : 0;
        $postedCompanyId = isset($input['customer_company_id']) ? (int) $input['customer_company_id'] : 0;

        if ($customerId > 0) {
            return $this->resolveTrustedCustomer(
                $supportBrandId,
                $customerId,
                $factorBrandId,
                $factorUserId,
                $postedCompanyId,
                $moduleAsserted
            );
        }

        if ($factorBrandId <= 0) {
            return $this->fail(
                'CUSTOMER_CONTEXT_UNRESOLVED',
                $moduleAsserted ? 'A customer factor brand is required.' : ''
            );
        }

        $verifiedName = '';
        if ($moduleAsserted
            && !empty($input['hrms_verified_onboarding'])
            && (int) $input['hrms_verified_factor_brand_id'] === $factorBrandId
            && (string) $input['hrms_verified_source_module'] === 'HRMS'
        ) {
            $verifiedName = trim((string) $input['hrms_verified_company_name']);
        }
        $company = $this->resolveCompany($supportBrandId, $factorBrandId, $moduleAsserted, $verifiedName);
        if (empty($company['ok'])) {
            return $company;
        }

        $companyId = (int) $company['customer_company_id'];
        if ($postedCompanyId > 0 && $postedCompanyId !== $companyId) {
            return $this->fail('CUSTOMER_CONTEXT_MISMATCH');
        }

        if ($factorUserId !== '') {
            if ($moduleAsserted) {
                $name = $this->requesterName($input);
                if ($name === '') {
                    return $this->fail(
                        'CUSTOMER_CONTEXT_UNRESOLVED',
                        'The requesting employee name is required from the calling module.'
                    );
                }
                $employee = array(
                    'factor_user_id' => (int) $factorUserId,
                    'display_name' => $name,
                    'email' => $this->requesterEmail($input)
                );
            } else {
                $employee = (new InternalRequesterResolver())->resolve((int) $factorUserId);
                if (empty($employee['ok'])) {
                    return $this->fail(
                        'CUSTOMER_CONTEXT_UNRESOLVED',
                        'The requesting employee was not found or cannot sign in.'
                    );
                }
                try {
                    $authorized = (new FactorBrandMembershipResolver())->isUserAuthorizedForBrand((int) $factorUserId, $factorBrandId);
                } catch (\Throwable $e) {
                    return $this->fail(
                        'CUSTOMER_CONTEXT_UNRESOLVED',
                        'The requesting employee could not be checked.'
                    );
                }
                if (!$authorized) {
                    return $this->fail(
                        'CUSTOMER_CONTEXT_MISMATCH',
                        'The requesting employee does not belong to the customer company.'
                    );
                }
            }

            $byUser = $this->resolveByFactorUser($supportBrandId, $factorUserId, $factorBrandId, $companyId);
            if (!empty($byUser['ok']) || (isset($byUser['code']) && $byUser['code'] === 'CUSTOMER_CONTEXT_AMBIGUOUS')) {
                return $this->withEmployee($byUser, $employee);
            }

            /*
             * A supplied factor user that does not match a portal identity
             * must not be replaced by another contact that happens to share
             * an email address. Legacy email-only callers omit the user id.
             */
            return $this->withEmployee(
                $this->ensureEmployeeContact($supportBrandId, $companyId, $factorBrandId, $employee),
                $employee
            );
        }

        if ($moduleAsserted) {
            return $this->fail(
                'CUSTOMER_CONTEXT_UNRESOLVED',
                'The requesting employee identity is required from the calling module.'
            );
        }

        if ($email !== '') {
            return $this->resolveByEmail($supportBrandId, $companyId, $factorBrandId, $email);
        }

        return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
    }

    /**
     * @param int $supportBrandId
     * @param int $customerId
     * @param int $factorBrandId
     * @param string $factorUserId
     * @param int $postedCompanyId
     * @return array
     */
    protected function resolveTrustedCustomer($supportBrandId, $customerId, $factorBrandId, $factorUserId, $postedCompanyId, $moduleAsserted = false)
    {
        $customer = (new CustomerModel())->getTenantCustomerById($customerId);
        if (!$customer || !$this->customerIsActive($customer) || (int) $customer['workspace_id'] !== (int) \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId)) {
            return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
        }

        $customerCompanyId = isset($customer['customer_company_id']) ? (int) $customer['customer_company_id'] : 0;
        if ($factorBrandId > 0) {
            $company = $this->resolveCompany($supportBrandId, $factorBrandId, $moduleAsserted);
            if (empty($company['ok'])) {
                return $company;
            }
            if ($customerCompanyId !== (int) $company['customer_company_id']) {
                return $this->fail('CUSTOMER_CONTEXT_MISMATCH');
            }
            if ($postedCompanyId > 0 && $postedCompanyId !== (int) $company['customer_company_id']) {
                return $this->fail('CUSTOMER_CONTEXT_MISMATCH');
            }
        } elseif ($postedCompanyId > 0 && $postedCompanyId !== $customerCompanyId) {
            return $this->fail('CUSTOMER_CONTEXT_MISMATCH');
        }

        if ($factorUserId !== '') {
            $linked = $this->identityCustomerIds($supportBrandId, $factorUserId, $factorBrandId, $customerCompanyId);
            if (!in_array((int) $customer['id'], $linked, true)) {
                return $this->fail('CUSTOMER_CONTEXT_MISMATCH');
            }
        }

        return $this->ok(
            (int) $customer['id'],
            $customerCompanyId,
            $factorBrandId,
            $factorUserId
        );
    }

    /**
     * @param int $supportBrandId
     * @param int $factorBrandId
     * @return array
     */
    protected function resolveCompany($supportBrandId, $factorBrandId, $moduleAsserted = false, $verifiedCompanyName = '')
    {
        if (!$moduleAsserted && !$this->factorBrandExists($factorBrandId)) {
            return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
        }

        $companies = (new CustomerCompanyModel())->db->table('cs_customer_companies')
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId))
            ->where('factor_brand_id', (int) $factorBrandId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();

        if (count($companies) === 0) {
            $verifiedCompanyName = trim((string) $verifiedCompanyName);
            if (!$moduleAsserted || $verifiedCompanyName === '') {
                return $this->fail(
                    'CUSTOMER_CONTEXT_UNRESOLVED',
                    'No Customer Support company is mapped to this factor brand.'
                );
            }
            try {
                $createdId = (new CustomerCompanyModel())->createVerifiedFactorCompany($factorBrandId, $verifiedCompanyName);
            } catch (\Throwable $e) {
                if ($e->getMessage() === 'CUSTOMER_CONTEXT_AMBIGUOUS') {
                    return $this->fail('CUSTOMER_CONTEXT_AMBIGUOUS');
                }
                return $this->fail(
                    'CUSTOMER_CONTEXT_UNRESOLVED',
                    'No Customer Support company is mapped to this factor brand.'
                );
            }
            if ($createdId <= 0) {
                return $this->fail(
                    'CUSTOMER_CONTEXT_UNRESOLVED',
                    'No Customer Support company is mapped to this factor brand.'
                );
            }
            return array(
                'ok' => true,
                'customer_company_id' => $createdId
            );
        }
        if (count($companies) > 1) {
            return $this->fail('CUSTOMER_CONTEXT_AMBIGUOUS');
        }

        return array(
            'ok' => true,
            'customer_company_id' => (int) $companies[0]['id']
        );
    }

    /**
     * @param int $supportBrandId
     * @param string $factorUserId
     * @param int $factorBrandId
     * @param int $companyId
     * @return array
     */
    protected function resolveByFactorUser($supportBrandId, $factorUserId, $factorBrandId, $companyId)
    {
        $ids = $this->identityCustomerIds($supportBrandId, $factorUserId, $factorBrandId, $companyId);
        $valid = array();
        $customers = new CustomerModel();
        foreach ($ids as $id) {
            $customer = $customers->getTenantCustomerById($id);
            if ($customer && $this->customerIsActive($customer) && (int) $customer['workspace_id'] === (int) \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId)
                && (int) $customer['customer_company_id'] === $companyId
            ) {
                $valid[(int) $customer['id']] = (int) $customer['id'];
            }
        }

        if (count($valid) === 1) {
            return $this->ok((int) reset($valid), $companyId, $factorBrandId, $factorUserId);
        }
        if (count($valid) > 1) {
            return $this->fail('CUSTOMER_CONTEXT_AMBIGUOUS');
        }

        return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
    }

    /**
     * @param int $supportBrandId
     * @param int $companyId
     * @param int $factorBrandId
     * @param string $email
     * @return array
     */
    protected function resolveByEmail($supportBrandId, $companyId, $factorBrandId, $email)
    {
        $rows = (new CustomerModel())->db->table('cs_customers')
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId))
            ->where('customer_company_id', $companyId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->where('LOWER(TRIM(email)) = ' . (new CustomerModel())->db->escape($email), null, false)
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $ids[(int) $row['id']] = (int) $row['id'];
        }

        if (count($ids) === 1) {
            return $this->ok((int) reset($ids), $companyId, $factorBrandId, '');
        }
        if (count($ids) > 1) {
            return $this->fail('CUSTOMER_CONTEXT_AMBIGUOUS');
        }

        return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
    }

    /**
     * @param int $supportBrandId
     * @param string $factorUserId
     * @param int $factorBrandId
     * @param int $companyId
     * @return int[]
     */
    protected function identityCustomerIds($supportBrandId, $factorUserId, $factorBrandId, $companyId)
    {
        $builder = (new CustomerPortalIdentityModel())->db->table('cs_customer_portal_identities')
            ->select('customer_id')
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId))
            ->where('factor_user_id', $factorUserId)
            ->where('customer_company_id', $companyId)
            ->where('status', 'Active')
            ->where('deleted_at', null);

        if ($factorBrandId > 0) {
            $builder->where('factor_brand_id', $factorBrandId);
        }

        $rows = $builder->get()->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $ids[(int) $row['customer_id']] = (int) $row['customer_id'];
        }

        return array_values($ids);
    }

    /**
     * @param int $factorBrandId
     * @return bool
     */
    protected function factorBrandExists($factorBrandId)
    {
        try {
            $brand = (new BrandResolver())->getBrandById($factorBrandId);
            return is_array($brand) && !empty($brand['id']) && (int) $brand['id'] === (int) $factorBrandId;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array $customer
     * @return bool
     */
    protected function customerIsActive(array $customer)
    {
        if (!empty($customer['deleted_at'])) {
            return false;
        }
        return isset($customer['status']) && strcasecmp((string) $customer['status'], 'Active') === 0;
    }

    /**
     * @param array $input
     * @return string
     */
    protected function factorUserId(array $input)
    {
        $value = '';
        if (isset($input['factor_user_id']) && trim((string) $input['factor_user_id']) !== '') {
            $value = trim((string) $input['factor_user_id']);
        } elseif (isset($input['customer_factor_user_id'])) {
            $value = trim((string) $input['customer_factor_user_id']);
        }

        if ($value === '' || !preg_match('/^[1-9][0-9]*$/', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * @param array $input
     * @return string
     */
    protected function email(array $input)
    {
        $email = isset($input['customer_email']) ? strtolower(trim((string) $input['customer_email'])) : '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        return $email;
    }

    /**
     * Name supplied by the calling module. Not looked up from E-Factor.
     *
     * @param array $input
     * @return string
     */
    protected function requesterName(array $input)
    {
        $name = isset($input['requester_name']) ? trim((string) $input['requester_name']) : '';
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name);
        if (!is_string($name)) {
            return '';
        }
        if (function_exists('mb_substr')) {
            return trim(mb_substr($name, 0, 120));
        }
        return trim(substr($name, 0, 120));
    }

    /**
     * @param array $input
     * @return string
     */
    protected function requesterEmail(array $input)
    {
        $email = isset($input['requester_email']) ? strtolower(trim((string) $input['requester_email'])) : '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }
        return $email;
    }

    /**
     * @param int $customerId
     * @param int $companyId
     * @param int $factorBrandId
     * @param string $factorUserId
     * @return array
     */
    protected function ok($customerId, $companyId, $factorBrandId, $factorUserId)
    {
        return array(
            'ok' => true,
            'code' => '',
            'message' => '',
            'customer_id' => (int) $customerId,
            'customer_company_id' => (int) $companyId,
            'factor_brand_id' => (int) $factorBrandId,
            'factor_user_id' => (string) $factorUserId,
            'requester_name' => '',
            'requester_email' => ''
        );
    }

    /**
     * Company-scoped support contact for a verified E-Factor employee.
     * Does not create a portal identity, role, brand, or E-Factor user.
     *
     * @param int $supportBrandId
     * @param int $companyId
     * @param int $factorBrandId
     * @param array $employee
     * @return array
     */
    protected function ensureEmployeeContact($supportBrandId, $companyId, $factorBrandId, array $employee)
    {
        $factorUserId = isset($employee['factor_user_id']) ? (int) $employee['factor_user_id'] : 0;
        if ($factorUserId <= 0 || $companyId <= 0) {
            return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
        }

        $code = 'EFU' . $factorUserId . 'B' . (int) $factorBrandId;
        if (strlen($code) > 40) {
            $code = substr($code, 0, 40);
        }

        $customers = new CustomerModel();
        $existing = $customers->findByCustomerCode($code);
        if ($existing) {
            if ((int) $existing['workspace_id'] !== (int) \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($supportBrandId)
                || (int) $existing['customer_company_id'] !== (int) $companyId
                || !$this->customerIsActive($existing)
            ) {
                return $this->fail(
                    'CUSTOMER_CONTEXT_MISMATCH',
                    'The employee contact does not belong to the customer company.'
                );
            }

            return $this->ok((int) $existing['id'], $companyId, $factorBrandId, (string) $factorUserId);
        }

        $email = isset($employee['email']) ? strtolower(trim((string) $employee['email'])) : '';
        if ($email !== '') {
            $sameEmail = $customers->findActiveCustomersByEmail($email);
            if (!empty($sameEmail)) {
                return $this->fail(
                    'CUSTOMER_CONTEXT_AMBIGUOUS',
                    'The employee email already belongs to another Customer Support contact.'
                );
            }
        }

        try {
            $customerId = (int) $customers->createCustomer(array(
                'customer_code' => $code,
                'customer_company_id' => $companyId,
                'name' => isset($employee['display_name']) && trim((string) $employee['display_name']) !== ''
                    ? trim((string) $employee['display_name'])
                    : ('Employee ' . $factorUserId),
                'email' => $email,
                'status' => 'Active'
            ));
        } catch (\Throwable $e) {
            $again = $customers->findByCustomerCode($code);
            if ($again && (int) $again['customer_company_id'] === (int) $companyId && $this->customerIsActive($again)) {
                return $this->ok((int) $again['id'], $companyId, $factorBrandId, (string) $factorUserId);
            }

            return $this->fail(
                'CUSTOMER_CONTEXT_AMBIGUOUS',
                'The employee contact could not be synchronized without matching another customer.'
            );
        }

        if ($customerId <= 0) {
            return $this->fail('CUSTOMER_CONTEXT_UNRESOLVED');
        }

        return $this->ok($customerId, $companyId, $factorBrandId, (string) $factorUserId);
    }

    /**
     * @param array $resolved
     * @param array $employee
     * @return array
     */
    protected function withEmployee(array $resolved, array $employee)
    {
        if (empty($resolved['ok'])) {
            return $resolved;
        }

        $resolved['requester_name'] = isset($employee['display_name']) ? (string) $employee['display_name'] : '';
        $resolved['requester_email'] = isset($employee['email']) ? (string) $employee['email'] : '';
        if (!empty($employee['factor_user_id'])) {
            $resolved['factor_user_id'] = (string) (int) $employee['factor_user_id'];
        }

        return $resolved;
    }

    /**
     * @param string $code
     * @return array
     */
    protected function fail($code, $message = '')
    {
        $message = trim((string) $message);
        if ($message === '') {
            $message = 'The customer context could not be resolved.';
            if ($code === 'CUSTOMER_CONTEXT_AMBIGUOUS') {
                $message = 'The customer context matches more than one Customer Support customer.';
            } elseif ($code === 'CUSTOMER_CONTEXT_MISMATCH') {
                $message = 'The customer context does not match the Customer Support company.';
            }
        }

        return array(
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'customer_id' => 0,
            'customer_company_id' => 0,
            'factor_brand_id' => 0,
            'factor_user_id' => ''
        );
    }
}

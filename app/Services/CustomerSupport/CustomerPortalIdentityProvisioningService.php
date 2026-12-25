<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\CustomerPortalIdentityModel;
use Config\CustomerSupport_Database;

/**
 * Links an eligible E-Factor user to one Customer Support customer.
 *
 * Eligibility comes only from FactorBrandMembershipResolver.
 * Factor tables are read for brand existence and display names.
 * PHP 7.4.33 compatible.
 */
class CustomerPortalIdentityProvisioningService
{
    /** @var CustomerPortalIdentityModel */
    protected $identities;

    /** @var CustomerCompanyModel */
    protected $companies;

    /** @var FactorBrandMembershipResolver */
    protected $membership;

    /** @var BrandResolver */
    protected $brands;

    /** @var bool */
    protected $failBeforeCommit = false;

    public function __construct()
    {
        $this->identities = new CustomerPortalIdentityModel();
        $this->companies = new CustomerCompanyModel();
        $this->membership = new FactorBrandMembershipResolver();
        $this->brands = new BrandResolver();
    }

    /**
     * @param bool $fail
     * @return void
     */
    public function setFailBeforeCommit($fail)
    {
        $this->failBeforeCommit = (bool) $fail;
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @return array
     */
    public function getLinkState($brandId, array $customer)
    {
        $context = $this->inspectCustomer($brandId, $customer);
        if (empty($context['available'])) {
            return array(
                'available' => false,
                'message' => $context['message'],
                'eligible_users' => array(),
                'all_linked' => false
            );
        }

        $eligible = $this->membership->getUsersForBrand($context['factor_brand_id']);
        $activeLinked = $this->activeLinkedUserIds($context['support_brand_id'], $context['customer_id']);
        $pickerIds = array();
        foreach ($eligible as $user) {
            $userId = (int) $user['factor_user_id'];
            if ($userId > 0 && !isset($activeLinked[$userId])) {
                $pickerIds[$userId] = $userId;
            }
        }

        return array(
            'available' => true,
            'message' => '',
            'factor_brand_id' => $context['factor_brand_id'],
            'eligible_users' => $this->displayUsers(array_values($pickerIds)),
            'all_linked' => !empty($eligible) && empty($pickerIds)
        );
    }

    /**
     * @param array $identities
     * @return array
     */
    public function applyUserLabels(array $identities)
    {
        $ids = array();
        foreach ($identities as $identity) {
            $userId = isset($identity['factor_user_id']) ? (int) $identity['factor_user_id'] : 0;
            if ($userId > 0) {
                $ids[$userId] = $userId;
            }
        }
        $labels = $this->displayUsers(array_values($ids));
        $byId = array();
        foreach ($labels as $label) {
            $byId[(int) $label['factor_user_id']] = $label;
        }
        foreach ($identities as $index => $identity) {
            $userId = isset($identity['factor_user_id']) ? (int) $identity['factor_user_id'] : 0;
            $label = isset($byId[$userId]) ? $byId[$userId] : null;
            $identities[$index]['display_name'] = $label ? $label['display_name'] : (string) $userId;
            $identities[$index]['email'] = $label ? $label['email'] : '';
        }

        return $identities;
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @param int $factorUserId
     * @param string|null $actorId
     * @return array
     */
    public function link($brandId, array $customer, $factorUserId, $actorId = null)
    {
        $factorUserId = (int) $factorUserId;
        $context = $this->inspectCustomer($brandId, $customer);
        if (empty($context['available'])) {
            throw new \RuntimeException($context['message']);
        }

        $authorized = false;
        foreach ($this->membership->getUsersForBrand($context['factor_brand_id']) as $user) {
            if ((int) $user['factor_user_id'] === $factorUserId) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            throw new \RuntimeException('This E-Factor user is not eligible for the customer company.');
        }

        $existing = $this->identities->findLogicalIdentity(
            $context['support_brand_id'],
            (string) $factorUserId,
            $context['customer_id']
        );
        if ($existing && $this->isActiveIdentity($existing)) {
            return array(
                'success' => true,
                'already_linked' => true,
                'reactivated' => false,
                'identity_id' => (int) $existing['id'],
                'access_scope' => isset($existing['access_scope']) ? (string) $existing['access_scope'] : 'OWN'
            );
        }
        if ($existing && !$this->integrityMatches($existing, $context)) {
            throw new \RuntimeException('The existing portal identity does not match this customer company.');
        }

        $db = CustomerSupport_Database::ci();
        $db->transBegin();
        try {
            $identityId = $this->identities->upsertIdentity(array(
                'support_brand_id' => $context['support_brand_id'],
                'customer_id' => $context['customer_id'],
                'customer_company_id' => $context['customer_company_id'],
                'factor_user_id' => (string) $factorUserId,
                'factor_brand_id' => $context['factor_brand_id'],
                'access_scope' => 'OWN',
                'updated_by_id' => $actorId,
                'created_by_id' => $actorId
            ));
            $reactivated = $existing ? true : false;
            if ($this->failBeforeCommit) {
                throw new \RuntimeException('Portal identity link was rolled back.');
            }
            $this->writeAudit($context, $identityId, $factorUserId, $actorId, $reactivated);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Portal identity link failed.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return array(
            'success' => true,
            'already_linked' => false,
            'reactivated' => $reactivated,
            'identity_id' => $identityId,
            'access_scope' => 'OWN'
        );
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @return array
     */
    protected function inspectCustomer($brandId, array $customer)
    {
        $brandId = (int) $brandId;
        $customerId = isset($customer['id']) ? (int) $customer['id'] : 0;
        $customerBrandId = isset($customer['workspace_id']) ? (int) $customer['workspace_id'] : 0;
        $companyId = isset($customer['customer_company_id']) ? (int) $customer['customer_company_id'] : 0;
        $unavailable = 'Portal linking is unavailable because this customer company is not linked to an E-Factor brand.';

        if ($brandId <= 0 || $customerId <= 0 || $customerBrandId !== $brandId || $companyId <= 0) {
            return array('available' => false, 'message' => $unavailable);
        }

        $company = $this->companies->getTenantCompanyById($companyId);
        $companyBrandId = ($company && isset($company['support_brand_id'])) ? (int) $company['support_brand_id'] : 0;
        $factorBrandId = ($company && isset($company['factor_brand_id'])) ? (int) $company['factor_brand_id'] : 0;
        if (!$company || $companyBrandId !== $brandId || $factorBrandId <= 0 || !$this->brands->brandExists($factorBrandId)) {
            return array('available' => false, 'message' => $unavailable);
        }

        return array(
            'available' => true,
            'message' => '',
            'support_brand_id' => $brandId,
            'customer_id' => $customerId,
            'customer_company_id' => $companyId,
            'factor_brand_id' => $factorBrandId
        );
    }

    /**
     * @param int $brandId
     * @param int $customerId
     * @return array
     */
    protected function activeLinkedUserIds($brandId, $customerId)
    {
        $linked = array();
        foreach ($this->identities->getIdentitiesForCustomer($brandId, $customerId) as $identity) {
            $userId = isset($identity['factor_user_id']) ? (int) $identity['factor_user_id'] : 0;
            if ($userId > 0) {
                $linked[$userId] = $userId;
            }
        }

        return $linked;
    }

    /**
     * @param array $existing
     * @return bool
     */
    protected function isActiveIdentity(array $existing)
    {
        $status = isset($existing['status']) ? (string) $existing['status'] : '';

        return strcasecmp($status, 'Active') === 0 && empty($existing['deleted_at']);
    }

    /**
     * @param array $existing
     * @param array $context
     * @return bool
     */
    protected function integrityMatches(array $existing, array $context)
    {
        return (int) $existing['customer_company_id'] === (int) $context['customer_company_id']
            && (int) $existing['factor_brand_id'] === (int) $context['factor_brand_id']
            && (int) $existing['customer_id'] === (int) $context['customer_id']
            && (int) $existing['workspace_id'] === (int) $context['support_brand_id'];
    }

    /**
     * Read-only display details for factor user ids already chosen by the resolver.
     *
     * @param array $userIds
     * @return array
     */
    protected function displayUsers(array $userIds)
    {
        $ids = array();
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId > 0) {
                $ids[$userId] = $userId;
            }
        }
        if (empty($ids)) {
            return array();
        }

        $rows = \Config\Database::connect()->query(
            'SELECT id, first_name, last_name, email FROM users WHERE id IN (' . implode(',', $ids) . ')'
        )->getResultArray();
        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $users = array();
        foreach ($ids as $userId) {
            $row = isset($byId[$userId]) ? $byId[$userId] : array();
            $first = isset($row['first_name']) ? trim((string) $row['first_name']) : '';
            $last = isset($row['last_name']) ? trim((string) $row['last_name']) : '';
            $email = isset($row['email']) ? trim((string) $row['email']) : '';
            $name = trim($first . ' ' . $last);
            if ($name === '') {
                $name = $email !== '' ? $email : ('Factor user ' . $userId);
            }
            $users[] = array(
                'factor_user_id' => $userId,
                'display_name' => $name,
                'email' => $email
            );
        }

        return $users;
    }

    /**
     * @param array $context
     * @param int $identityId
     * @param int $factorUserId
     * @param string|null $actorId
     * @param bool $reactivated
     * @return void
     */
    protected function writeAudit(array $context, $identityId, $factorUserId, $actorId, $reactivated)
    {
        $action = $reactivated ? 'portal_identity.reactivated' : 'portal_identity.linked';
        $message = ($reactivated ? 'Portal identity reactivated' : 'Portal identity linked')
            . '. Customer ' . (int) $context['customer_id']
            . '. Factor user ' . (int) $factorUserId
            . '. Company ' . (int) $context['customer_company_id']
            . '. Factor brand ' . (int) $context['factor_brand_id'] . '.';
        $ok = CustomerSupport_Database::ci()->table('cs_activity_logs')->insert(array(
            'support_brand_id' => (int) $context['support_brand_id'],
            'actor_person_id' => null,
            'object_type' => 'customer_portal_identity',
            'object_id' => (int) $identityId,
            'action_key' => $action,
            'message' => $message,
            'metadata_json' => json_encode(array('actor' => (string) $actorId)),
            'created_at' => date('Y-m-d H:i:s')
        ));
        if (!$ok) {
            throw new \RuntimeException('Portal identity audit could not be saved.');
        }
    }
}

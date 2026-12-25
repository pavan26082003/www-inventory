<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * eFactor verification + register redirects for Finance customers/vendors.
 * Links Factor identity onto finance_parties (no Finance login role).
 * PHP 7.4 compatible.
 */
class FinanceEfactorPartyService
{
    const EFACTOR_BASE = 'https://efactor.tech/index.php';

    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceErpUserProvisionService */
    protected $provision;

    public function __construct($db = null, FinanceErpUserProvisionService $provision = null)
    {
        $this->db = $db;
        $this->provision = $provision;
    }

    /** @return \CodeIgniter\Database\BaseConnection */
    protected function db()
    {
        if ($this->db === null) {
            $this->db = Finance_Database::ci();
        }
        return $this->db;
    }

    /** @return FinanceErpUserProvisionService */
    protected function provision()
    {
        if ($this->provision === null) {
            $this->provision = new FinanceErpUserProvisionService();
        }
        return $this->provision;
    }

    /**
     * Sign-in URLs that send the user into eFactor after login/register.
     *
     * @return array{dashboard:string,vendor:string,primary:string,links:array<int,array<string,string>>}
     */
    public function registerUrls(string $partyType = 'customer'): array
    {
        $partyType = strtolower(trim($partyType));
        if (!in_array($partyType, array('customer', 'vendor', 'both'), true)) {
            $partyType = 'customer';
        }

        $dashboardRedirect = self::EFACTOR_BASE . '/dashboard';
        $vendorRedirect = self::EFACTOR_BASE . '/items/vendor';

        $dashboard = self::EFACTOR_BASE . '/signin?redirect=' . rawurlencode($dashboardRedirect);
        $vendor = self::EFACTOR_BASE . '/signin?redirect=' . rawurlencode($vendorRedirect);

        $links = array();
        if ($partyType === 'vendor') {
            $links[] = array('label' => 'Register as Vendor on eFactor', 'url' => $vendor, 'kind' => 'vendor');
            $primary = $vendor;
        } elseif ($partyType === 'both') {
            $links[] = array('label' => 'Register as Customer (Dashboard)', 'url' => $dashboard, 'kind' => 'customer');
            $links[] = array('label' => 'Register as Vendor', 'url' => $vendor, 'kind' => 'vendor');
            $primary = $vendor;
        } else {
            $links[] = array('label' => 'Register on eFactor', 'url' => $dashboard, 'kind' => 'customer');
            $primary = $dashboard;
        }

        return array(
            'dashboard' => $dashboard,
            'vendor' => $vendor,
            'primary' => $primary,
            'party_type' => $partyType,
            'links' => $links,
        );
    }

    /**
     * Verify Factor user and check they are not already linked to another party.
     *
     * @return array<string,mixed>
     */
    public function verifyPartyFactor(int $companyId, int $factorUserId, string $email = '', string $mobile = '', string $partyType = 'customer', int $excludePartyId = 0): array
    {
        $companyId = (int) $companyId;
        $urls = $this->registerUrls($partyType);

        $verify = $this->provision()->verifyFactorUser($factorUserId, $email, $mobile);
        if (empty($verify['success']) || empty($verify['found'])) {
            return array(
                'success' => false,
                'found' => false,
                'usable' => false,
                'needs_registration' => true,
                'message' => (string) ($verify['message'] ?? 'No matching eFactor user found. Ask them to register on eFactor first.'),
                'register_urls' => $urls,
                'user' => null,
            );
        }

        $user = is_array($verify['user'] ?? null) ? $verify['user'] : array();
        $extId = (int) ($user['external_user_id'] ?? $user['id'] ?? $factorUserId);
        $usable = !empty($verify['usable']);

        $duplicate = $this->findPartyByFactorUserId($companyId, $extId, $excludePartyId);
        if (!empty($duplicate['id'])) {
            return array(
                'success' => false,
                'found' => true,
                'usable' => false,
                'needs_registration' => false,
                'duplicate' => true,
                'duplicate_party' => $duplicate,
                'message' => 'This eFactor user is already linked to party '
                    . ((string) ($duplicate['party_code'] ?? '') !== '' ? $duplicate['party_code'] : ('#' . (int) $duplicate['id']))
                    . ' (' . (string) ($duplicate['party_name'] ?? '') . ').',
                'register_urls' => $urls,
                'user' => $user,
                'factor_user_id' => $extId,
            );
        }

        if (!$usable) {
            return array(
                'success' => false,
                'found' => true,
                'usable' => false,
                'needs_registration' => false,
                'message' => (string) ($verify['message'] ?? 'eFactor user found but is inactive or does not match.'),
                'register_urls' => $urls,
                'user' => $user,
                'factor_user_id' => $extId,
            );
        }

        $displayName = trim((string) ($user['display_name'] ?? $user['full_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
        }

        return array(
            'success' => true,
            'found' => true,
            'usable' => true,
            'needs_registration' => false,
            'message' => 'eFactor user verified.',
            'factor_user_id' => $extId,
            'user' => $user,
            'suggested' => array(
                'party_name' => $displayName,
                'contact_name' => $displayName,
                'email' => (string) ($user['email'] ?? $user['work_email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? $user['mobile'] ?? ''),
            ),
            'register_urls' => $urls,
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function findPartyByFactorUserId(int $companyId, int $factorUserId, int $excludePartyId = 0): array
    {
        if ($companyId <= 0 || $factorUserId <= 0 || !$this->db()->tableExists('finance_parties')) {
            return array();
        }
        if (!$this->db()->fieldExists('factor_user_id', 'finance_parties')) {
            return array();
        }

        $builder = $this->db()->table('finance_parties')
            ->where('company_id', $companyId)
            ->where('factor_user_id', $factorUserId);
        if ($excludePartyId > 0) {
            $builder->where('id !=', $excludePartyId);
        }
        if ($this->db()->fieldExists('deleted_at', 'finance_parties')) {
            $builder->where('deleted_at', null);
        }
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        return is_array($row) ? $row : array();
    }
}

<?php

namespace App\Services\Finance;

use App\Services\Factor\FactorModuleLaunchService;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Masters\CompanyService;

/**
 * Authorized Finance context. Launch scope stays separate from the branch filter.
 * All Branches is never replaced with the first branch.
 * PHP 7.4 compatible.
 */
class FinanceContextService
{
    /** @var FinanceFactorApiClient */
    protected $factor;

    public function __construct(FinanceFactorApiClient $factor = null)
    {
        $this->factor = $factor ?: new FinanceFactorApiClient();
    }

    public function build($loginUser, $request = null, $session = null)
    {
        $userId = (int) ($loginUser->id ?? 0);
        $email = strtolower(trim((string) ($loginUser->email ?? '')));
        $first = trim((string) ($loginUser->first_name ?? ''));
        $last = trim((string) ($loginUser->last_name ?? ''));
        $display = trim($first . ' ' . $last);
        if ($display === '') {
            $display = (string) ($loginUser->user_name ?? ($email !== '' ? $email : 'Finance User'));
        }
        $requestedBrand = '';
        $requestedBranch = '';
        $explicitAll = false;
        if ($request) {
            $rawBrand = trim((string) ($request->getGet('brand_id') ?? $request->getGet('factor_brand_id') ?? ''));
            $rawBranch = trim((string) ($request->getGet('branch_id') ?? $request->getGet('factor_branch_id') ?? ''));
            if ($this->isAll($rawBranch)) {
                $explicitAll = true;
                $rawBranch = '';
            }
            if ($rawBrand !== '') {
                $requestedBrand = strtoupper($rawBrand);
            }
            if (!$explicitAll) {
                $requestedBranch = strtoupper($rawBranch);
            }
        }
        if ($session && $requestedBrand === '' && !$explicitAll && $requestedBranch === '') {
            $requestedBrand = strtoupper(trim((string) ($session->get('finance_factor_brand_id') ?: '')));
            $scope = strtolower(trim((string) ($session->get('finance_launch_scope') ?: '')));
            if ($scope === 'all') {
                $explicitAll = true;
            } else {
                $requestedBranch = strtoupper(trim((string) ($session->get('finance_launch_branch_id') ?: '')));
            }
        }
        $launch = (new FactorModuleLaunchService())->fill($userId, array('finance', 'accounting'), $requestedBrand, $explicitAll ? '' : $requestedBranch);
        if ($requestedBrand === '' && !empty($launch['brand_id'])) {
            $requestedBrand = strtoupper((string) $launch['brand_id']);
        }
        if (!$explicitAll && $requestedBranch === '' && (string) ($launch['branch_scope'] ?? '') === 'branch') {
            $requestedBranch = strtoupper(trim((string) ($launch['branch_id'] ?? '')));
        }
        if ($explicitAll) {
            $requestedBranch = '';
        }
        $finance = $this->factor->authorizeEntry($userId, $email, $requestedBrand, $explicitAll || $requestedBranch === '' ? 'all' : $requestedBranch, 'finance');
        $accounting = $this->factor->authorizeEntry($userId, $email, $requestedBrand, $explicitAll || $requestedBranch === '' ? 'all' : $requestedBranch, 'accounting');
        $financeOk = !empty($finance['allowed']);
        $accountingOk = !empty($accounting['allowed']);
        $base = array(
            'can_access' => $financeOk || $accountingOk,
            'user_id' => $userId,
            'email' => $email,
            'display_name' => $display,
            'modules' => array(
                'home' => $financeOk || $accountingOk,
                'finance' => $financeOk,
                'accounting' => $accountingOk,
            ),
        );
        if (!$base['can_access']) {
            $base['deny_reason'] = (string) ($finance['message'] ?? ($accounting['message'] ?? 'Finance is not enabled for this company.'));
            $base['status'] = 'denied';
            return $base;
        }
        $winner = $financeOk ? $finance : $accounting;
        $brandId = strtoupper((string) ($winner['brand_id'] ?? $requestedBrand));
        $company = (new CompanyService())->ensure($brandId, array(
            'brand_name' => (string) ($winner['brand_name'] ?? $brandId),
            'display_name' => (string) ($winner['brand_name'] ?? $brandId),
        ));
        $financeScope = $this->scopeOf($financeOk ? $finance : array());
        $accountingScope = $this->scopeOf($accountingOk ? $accounting : array());
        $branchScope = 'branch';
        $authorized = array();
        if (($financeOk && $financeScope['branch_scope'] === 'all') || ($accountingOk && $accountingScope['branch_scope'] === 'all')) {
            $branchScope = 'all';
        }
        if ($financeOk && $financeScope['branch_id'] !== '') {
            $authorized[$financeScope['branch_id']] = $financeScope['branch_id'];
        }
        if ($accountingOk && $accountingScope['branch_id'] !== '') {
            $authorized[$accountingScope['branch_id']] = $accountingScope['branch_id'];
        }
        $active = '';
        $yearId = 0;
        if ($session) {
            $active = trim((string) ($session->get('finance_active_branch_id') ?: ''));
            $yearId = (int) ($session->get('finance_financial_year_id') ?: 0);
            if ($this->isAll($active)) {
                $active = '';
            }
            if ($branchScope !== 'all' && $active !== '' && !isset($authorized[$active])) {
                $active = '';
            }
            $session->set('finance_factor_brand_id', $brandId);
            $session->set('finance_launch_scope', $branchScope);
            $session->set('finance_launch_branch_id', $branchScope === 'all' ? '' : (string) reset($authorized));
        }
        $owner = !empty($winner['is_current_owner']) || $this->factor->isCurrentOwner($userId, $brandId);
        $branchOptions = $this->branchOptions($userId, $brandId, (int) $company['id'], $branchScope, $authorized, $active);
        if ($branchScope === 'all') {
            foreach ($branchOptions as $option) {
                $authorized[$option['branch_id']] = $option['branch_id'];
            }
        }
        $profile = (new \App\Services\Factor\FactorBrandProfileService())->forUser($userId, $brandId);
        $brandName = (string) ($company['display_name'] ?: $brandId);
        $logo = '';
        if (!empty($profile['ok']) && !empty($profile['brand']) && is_array($profile['brand'])) {
            if ((string) ($profile['brand']['name'] ?? '') !== '') {
                $brandName = (string) $profile['brand']['name'];
            }
            $logo = (string) ($profile['brand']['logo_url'] ?? '');
        }
        $photo = '';
        foreach (array('image', 'avatar', 'profile_image') as $field) {
            if (!empty($loginUser->$field)) {
                $photo = (string) $loginUser->$field;
                break;
            }
        }
        $context = array_merge($base, array(
            'status' => 'active',
            'company_id' => (int) $company['id'],
            'brand_id' => $brandId,
            'brand_name' => $brandName,
            'brand_logo_url' => $logo,
            'profile_photo_url' => $photo,
            'role_name' => $owner ? 'Owner' : 'User',
            'branch_options' => $branchOptions,
            'company' => $company,
            'branch_scope' => $branchScope,
            'authorized_branches' => array_values($authorized),
            'active_branch_id' => $active,
            'launch_scope' => $branchScope,
            'financial_year_id' => $yearId,
            'is_current_owner' => $owner,
            'deny_reason' => '',
        ));
        (new AccessService())->syncActor($context, $owner, $financeScope, $accountingScope);
        $context['abilities'] = (new AccessService())->abilities($context);
        return $context;
    }

    public function rememberFilter($session, $branchId, $yearId)
    {
        if (!$session) {
            return;
        }
        $branchId = trim((string) $branchId);
        if ($this->isAll($branchId)) {
            $branchId = '';
        }
        $session->set('finance_active_branch_id', $branchId);
        if ((int) $yearId > 0) {
            $session->set('finance_financial_year_id', (int) $yearId);
        }
    }

    protected function branchOptions($userId, $brandId, $companyId, $branchScope, array $authorized, $active)
    {
        $options = array();
        $seen = array();
        $model = new \App\Models\Factor\FactorModuleLaunchModel();
        $companies = new \App\Models\Finance\CompanyModel();
        foreach (array('finance', 'accounting') as $app) {
            foreach ($model->scopes((int) $userId, $app, (string) $brandId) as $scope) {
                $id = trim((string) ($scope['branch_id'] ?? ''));
                if ($id === '' || isset($seen[$id])) {
                    continue;
                }
                if ($branchScope !== 'all' && !isset($authorized[$id]) && strcasecmp($id, (string) $active) !== 0) {
                    continue;
                }
                $seen[$id] = true;
                $name = (string) ($scope['branch_name'] ?? $id);
                $options[] = array('branch_id' => $id, 'branch_name' => $name);
                $companies->rememberBranch($companyId, $id, $name, '');
            }
        }
        return $options;
    }

    protected function scopeOf(array $decision)
    {
        if (empty($decision['allowed'])) {
            return array('branch_scope' => 'branch', 'branch_id' => '');
        }
        $scope = (string) ($decision['branch_scope'] ?? 'branch');
        $branch = trim((string) ($decision['branch_id'] ?? ''));
        if ($scope === 'all' || $this->isAll($branch)) {
            return array('branch_scope' => 'all', 'branch_id' => '');
        }
        return array('branch_scope' => 'branch', 'branch_id' => strtoupper($branch));
    }

    protected function isAll($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('all', 'all branches', 'all_branches', 'company', 'company-wide', 'company_wide'), true);
    }
}

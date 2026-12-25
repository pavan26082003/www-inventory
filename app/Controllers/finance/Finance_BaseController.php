<?php

namespace App\Controllers\finance;

use App\Controllers\Security_Controller;
use App\Models\finance\FinanceBaseModel;
use App\Models\finance\FinanceShellModel;
use Config\Finance_Database;
use Config\Database;

/**
 * Finance_BaseController
 *
 * Main website -> FinCore Finance bridge.
 * Example URL: /finance?user_id={main_user_id}&appuser={name}
 *
 * This controller resolves the main website user, stores finance context in session,
 * and gives every Finance controller/page the same company/user/role context.
 *
 * PHP 7.4.33 compatible.
 */
class Finance_BaseController extends Security_Controller
{
    /**
     * Production/live mode: every Finance user must exist in finance_users.
     */
    protected bool $financeDevelopmentMode = false;
    protected bool $financeStrictDbUserMapping = true;

    /**
     * When true, ERP Core (erp_users + finance module access) can enter Finance.
     * Page visibility still follows Finance roles when assigned; otherwise ERP access_level defaults.
     */
    protected bool $financeAllowMainWebsiteUsers = true;
    protected string $financeDefaultMainWebsiteRoleKey = 'employee';

    /**
     * ERP Core bridge: Finance uses erp_db for common identity, brand, branch,
     * module access, roles and permissions. Finance transactions remain in finance_db.
     */
    /** ERP is integration-only; never use ERP users/grants for Finance entry auth. */
    protected bool $financeUseErpCoreContext = false;
    protected string $financeErpDatabaseName = 'erp_db';
    protected string $financeErpModuleKey = 'finance';
    protected $financeErpDb = null;

    /**
     * Fallback values are only used inside access-denied messages when no DB user is resolved.
     */
    protected int $financeDevelopmentExternalUserId = 177;
    protected string $financeDevelopmentUsername = 'Finance Admin';
    protected string $financeDevelopmentEmail = 'finance.admin@example.com';

    /** URL user_id must never override the authenticated session identity. */
    protected bool $financeAllowUrlLoginBridge = false;

    protected string $financeViewFolder = 'finance';
    protected string $financePagesFolder = 'finance/pages';
    protected string $financeDefaultRoute = 'dashboard';

    /**
     * Main Finance shell page -> permission module keys.
     * Keep aliases because older rows may use underscore keys while routes use hyphen keys.
     */
    protected array $financePagePermissionMap = array(
        'dashboard' => array('dashboard', 'finance_dashboard'),
        'company-setup' => array('company-setup', 'company_setup', 'company_masters'),
        'general-ledger' => array('general-ledger', 'general_ledger'),
        'accounts-payable' => array('accounts-payable', 'accounts_payable', 'purchase-payables', 'purchase_payables'),
        'accounts-receivable' => array('accounts-receivable', 'accounts_receivable', 'sales-receivables', 'sales_receivables'),
        'banking-cash' => array('banking-cash', 'banking_cash'),
        'vendor-settlement' => array('vendor-settlement', 'vendor_settlement', 'vendor-return-settlements', 'vendor-credits', 'accounts-payable', 'accounts_payable'),
        'vendor-return-settlements' => array('vendor-settlement', 'vendor_settlement', 'vendor-return-settlements', 'accounts-payable', 'accounts_payable'),
        'vendor-credits' => array('vendor-settlement', 'vendor_settlement', 'vendor-credits', 'accounts-payable', 'accounts_payable'),
        'inventory' => array('inventory', 'inventory-finance', 'inventory_finance'),
        'assets' => array('assets', 'expenses-assets', 'expenses_assets'),
        'budget-controls' => array('budget-controls', 'budget_controls'),
        'tax-management' => array('tax-management', 'tax_management'),
        'payroll-finance' => array('payroll-finance', 'payroll_finance'),
        'financial-reports' => array('financial-reports', 'financial_reports', 'reports'),
        'accounting-controls' => array('accounting-controls', 'accounting_controls', 'settings', 'system-preferences', 'system_preferences'),
        'settings' => array('settings', 'system-preferences', 'system_preferences'),
        'roles-permissions' => array('roles-permissions', 'roles_permissions'),
        'employee-directory' => array('employee-directory', 'employee_directory', 'finance-employees'),
        'vouchers' => array('vouchers', 'journal-voucher', 'journal_voucher', 'general-ledger', 'general_ledger'),
        'requests' => array('requests', 'finance-requests', 'finance_requests'),
    );

    /**
     * Fallback permissions used when a main website user is not yet mapped in finance_users
     * or has no Finance-specific permissions configured. Admin/owner still receives '*'.
     */
    protected array $financeMainRolePermissionDefaults = array(
        'owner' => array('*'),
        'admin' => array('*'),
        'super_admin' => array('*'),
        'company_admin' => array('*'),
        'brand_admin' => array('*'),
        'finance_admin' => array('*'),
        'accountant' => array(
            'dashboard.view', 'finance_dashboard.view',
            'general-ledger.view', 'general_ledger.view', 'general-ledger.create', 'general_ledger.create', 'general-ledger.update', 'general_ledger.update',
            'vouchers.view', 'vouchers.create', 'vouchers.update',
            'accounts-payable.view', 'accounts_payable.view', 'accounts-payable.create', 'accounts_payable.create',
            'vendor-settlement.view', 'vendor_settlement.view', 'vendor-settlement.allocate', 'vendor_settlement.allocate',
            'accounts-receivable.view', 'accounts_receivable.view',
            'banking-cash.view', 'banking_cash.view',
            'tax-management.view', 'tax_management.view',
            'financial-reports.view', 'financial_reports.view', 'reports.view',
            'requests.view', 'finance_requests.view'
        ),
        'finance_manager' => array(
            'dashboard.view', 'finance_dashboard.view',
            'company-setup.view', 'company_setup.view',
            'general-ledger.view', 'general_ledger.view',
            'vouchers.view', 'vouchers.create', 'vouchers.update', 'vouchers.approve',
            'accounts-payable.view', 'accounts_payable.view', 'accounts-payable.create', 'accounts_payable.create',
            'vendor-settlement.view', 'vendor_settlement.view', 'vendor-settlement.allocate', 'vendor_settlement.allocate',
            'vendor-settlement.approve', 'vendor_settlement.approve',
            'accounts-receivable.view', 'accounts_receivable.view',
            'banking-cash.view', 'banking_cash.view',
            'inventory.view', 'inventory-finance.view', 'inventory_finance.view',
            'assets.view', 'budget-controls.view', 'budget_controls.view',
            'tax-management.view', 'tax_management.view',
            'payroll-finance.view', 'payroll_finance.view',
            'financial-reports.view', 'financial_reports.view', 'reports.view',
            'requests.view', 'finance_requests.view', 'requests.update', 'finance_requests.update'
        ),
        'manager' => array(
            'dashboard.view', 'finance_dashboard.view',
            'requests.view', 'finance_requests.view', 'requests.create', 'finance_requests.create',
            'financial-reports.view', 'financial_reports.view', 'reports.view',
            'budget-controls.view', 'budget_controls.view'
        ),
        'employee' => array(
            'dashboard.view', 'finance_dashboard.view',
            'requests.view', 'finance_requests.view', 'requests.create', 'finance_requests.create'
        ),
        'staff' => array(
            'dashboard.view', 'finance_dashboard.view',
            'requests.view', 'finance_requests.view', 'requests.create', 'finance_requests.create'
        ),
        'viewer' => array(
            'dashboard.view', 'finance_dashboard.view',
            'financial-reports.view', 'financial_reports.view', 'reports.view'
        ),
    );

    protected ?array $financeContext = null;
    protected ?FinanceBaseModel $financeBaseModel = null;

    public function __construct()
    {
        parent::__construct();
        if (!class_exists(FinanceBaseModel::class, false)) {
            $financeModelFile = APPPATH . 'Models/finance/FinanceBaseModel.php';
            if (is_file($financeModelFile)) {
                require_once $financeModelFile;
            }
        }
        $this->financeBaseModel = new FinanceBaseModel();
    }

    protected function requireFinanceLogin()
    {
        $context = $this->getFinanceContext();

        if (!empty($context['can_login'])) {
            return true;
        }

        if (!$this->financeDevelopmentMode && (!$this->login_user || empty($this->login_user->id))) {
            app_redirect('signin');
            return false;
        }

        return $this->financeAccessDeniedPage($context);
    }

    protected function requireFinanceAjaxLogin()
    {
        $context = $this->getFinanceContext();

        if (!empty($context['can_login'])) {
            return null;
        }

        $message = trim((string) ($context['access_message'] ?? ''));
        if ($message === '') {
            $message = 'Finance access denied. Please login from the main website first.';
        }

        // Always JSON for AJAX / API clients so frontend fetch().json() does not break.
        if (isset($this->request) && (
            $this->request->isAJAX()
            || stripos((string) $this->request->getHeaderLine('Accept'), 'application/json') !== false
            || stripos((string) $this->request->getHeaderLine('Content-Type'), 'application/json') !== false
        )) {
            return $this->financeJsonError($message, 403);
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody($message);
    }

    protected function getMainWebsiteUserId(): int
    {
        $bridge = $this->getIncomingFinanceBridge();
        return (int) ($bridge['external_user_id'] ?? 0);
    }

    /**
     * Resolve the main website user entering Finance.
     * Priority:
     * 1. URL: ?user_id=...
     * 2. Main website login session: $this->login_user->id
     * 3. Finance bridge session, useful for AJAX/page injection after shell load
     */
    protected function getIncomingFinanceBridge(): array
    {
        $session = $this->financeSession();

        $requestUserId = 0;
        if ($this->financeAllowUrlLoginBridge) {
            $requestUserId = $this->positiveIntFromRequest(array('user_id', 'external_user_id', 'main_user_id', 'app_user_id'));
        }

        $currentLoginUserId = 0;
        if ($this->login_user && !empty($this->login_user->id)) {
            $currentLoginUserId = (int) $this->login_user->id;
        }

        /*
         * Product launcher bridge safety:
         * - Normal card link: ?user_id=current_main_user_id&appuser=current_user_name
         * - If a logged-in main user manually changes user_id, ignore the URL id and keep the real session id.
         * - If there is no main session, still allow the URL bridge so the existing module launcher flow works.
         */
        $bridgeUserMismatch = false;
        if ($currentLoginUserId > 0 && $requestUserId > 0 && $requestUserId !== $currentLoginUserId) {
            $bridgeUserMismatch = true;
            $requestUserId = 0;
        }

        $appUsername = $bridgeUserMismatch ? '' : $this->stringFromRequest(array('appuser', 'appusername', 'username', 'user_name', 'name'));
        $email = $bridgeUserMismatch ? '' : $this->stringFromRequest(array('email', 'user_email', 'external_email'));
        // Numeric operational hints only — never treat Factor BR*/BH* codes as company_id ints.
        $companyId = $this->positiveIntFromRequest(array('company_id', 'tenant_id'));
        $branchId = $this->positiveIntFromRequest(array('local_branch_id'));
        if ($branchId <= 0) {
            $maybeBranch = $this->stringFromRequest(array('branch_id'));
            if ($maybeBranch !== '' && preg_match('/^[0-9]+$/', $maybeBranch)) {
                $branchId = (int) $maybeBranch;
            }
        }
        $factorBrandCode = $this->factorCodeFromRequest(array('factor_brand_id', 'brand_code'));
        $factorBranchCode = $this->factorCodeFromRequest(array('factor_branch_id', 'branch_code'));
        // brand_id query may be Factor code (BR…) or a Factor brands.id surrogate.
        // Never treat Factor brands.id as a local finance company_id.
        $brandParam = $this->stringFromRequest(array('brand_id'));
        if ($brandParam !== '') {
            if (preg_match('/^[0-9]+$/', $brandParam)) {
                $mapped = \App\Services\ERP\CanonicalBrandId::code($brandParam);
                if ($mapped !== '' && $factorBrandCode === '') {
                    $factorBrandCode = $mapped;
                }
            } elseif ($factorBrandCode === '') {
                $factorBrandCode = strtoupper($brandParam);
            }
        }
        if ($factorBrandCode === '') {
            foreach (array('factor_brand_id', 'brand_code') as $numericBrandKey) {
                $raw = $this->stringFromRequest(array($numericBrandKey));
                if ($raw !== '' && preg_match('/^[0-9]+$/', $raw)) {
                    $mapped = \App\Services\ERP\CanonicalBrandId::code($raw);
                    if ($mapped !== '') {
                        $factorBrandCode = $mapped;
                        break;
                    }
                }
            }
        }
        if ($factorBranchCode === '') {
            $branchParam = $this->stringFromRequest(array('branch_id'));
            if ($branchParam !== '' && !preg_match('/^[0-9]+$/', $branchParam)) {
                $factorBranchCode = $branchParam;
            }
        }

        if ($appUsername === '' && $this->login_user) {
            foreach (array('name', 'first_name', 'last_name', 'email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $appUsername = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        }

        if ($email === '' && $this->login_user) {
            foreach (array('email', 'work_email', 'external_email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $email = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        }

        $source = 'none';
        $externalUserId = 0;

        if ($requestUserId > 0) {
            $externalUserId = $requestUserId;
            $source = 'url';
        } elseif ($currentLoginUserId > 0) {
            $externalUserId = $currentLoginUserId;
            $source = $bridgeUserMismatch ? 'main_session_url_user_ignored' : 'main_session';
        } else {
            $externalUserId = (int) ($session->get('finance_external_user_id') ?: 0);
            $source = $externalUserId > 0 ? 'finance_session' : 'none';
        }

        if ($externalUserId > 0) {
            $session->set('finance_external_user_id', $externalUserId);
            $previousExternalUserId = (int) ($session->get('finance_previous_external_user_id') ?: 0);
            if ($previousExternalUserId > 0 && $previousExternalUserId !== $externalUserId) {
                $session->remove('finance_appusername');
                $session->remove('finance_external_email');
                // Company/branch hints belong to the previous identity — do not carry them over.
                $session->remove('finance_company_hint_id');
                $session->remove('finance_branch_hint_id');
            }
            $session->set('finance_previous_external_user_id', $externalUserId);
        } elseif (!$this->financeStrictDbUserMapping && $this->financeDevelopmentMode) {
            $externalUserId = $this->financeDevelopmentExternalUserId;
            $session->set('finance_external_user_id', $externalUserId);
            $source = 'development_fallback';
        } else {
            $session->remove('finance_external_user_id');
        }

        if ($appUsername !== '') {
            if (strpos($appUsername, '@') !== false && $email === '') {
                $email = $appUsername;
            }
            $appUsername = $this->normalizeBridgeDisplayName($appUsername, $email);
            $session->set('finance_appusername', $appUsername);
        } else {
            $appUsername = (string) ($session->get('finance_appusername') ?: $this->financeDevelopmentUsername);
            $appUsername = $this->normalizeBridgeDisplayName($appUsername, $email);
        }

        if ($email !== '') {
            $session->set('finance_external_email', $email);
        } else {
            $email = (string) ($session->get('finance_external_email') ?: $this->financeDevelopmentEmail);
        }

        // Only honor company/branch from THIS request. Sticky session hints caused
        // BluePeak to stick for users whose Finance register default is Acme.
        if ($companyId > 0) {
            $session->set('finance_company_hint_id', $companyId);
        } else {
            $session->remove('finance_company_hint_id');
        }

        if ($branchId > 0) {
            $session->set('finance_branch_hint_id', $branchId);
        } else {
            $session->remove('finance_branch_hint_id');
        }
        if ($factorBrandCode === '' || $factorBranchCode === '') {
            $launch = (new \App\Services\Factor\FactorModuleLaunchService())->fill(
                (int) $externalUserId,
                array('finance'),
                $factorBrandCode,
                $factorBranchCode
            );
            if ($factorBrandCode === '' && !empty($launch['brand_id'])) {
                $factorBrandCode = (string) $launch['brand_id'];
            }
            if ($factorBranchCode === '' && !empty($launch['branch_id'])) {
                $factorBranchCode = (string) $launch['branch_id'];
            }
        }
        if ($factorBrandCode !== '') {
            $session->set('finance_factor_brand_hint', $factorBrandCode);
        } else {
            $session->remove('finance_factor_brand_hint');
        }
        if ($factorBranchCode !== '') {
            $session->set('finance_factor_branch_hint', $factorBranchCode);
        } else {
            $session->remove('finance_factor_branch_hint');
        }

        return array(
            'external_user_id' => (int) $externalUserId,
            'appusername' => (string) $appUsername,
            'external_email' => (string) $email,
            'company_hint_id' => (int) $companyId,
            'branch_hint_id' => (int) $branchId,
            'factor_brand_hint' => (string) $factorBrandCode,
            'factor_branch_hint' => (string) $factorBranchCode,
            'source' => $source,
            'bridge_user_mismatch' => $bridgeUserMismatch ? 1 : 0,
        );
    }

    protected function getFinanceContext(): array
    {
        if (is_array($this->financeContext)) {
            return $this->financeContext;
        }

        $bridge = $this->getIncomingFinanceBridge();
        $externalUserId = (int) ($bridge['external_user_id'] ?? 0);
        $bridgeName = (string) ($bridge['appusername'] ?? $this->financeDevelopmentUsername);
        $bridgeEmail = (string) ($bridge['external_email'] ?? $this->financeDevelopmentEmail);
        $erpContext = $this->loadErpFinanceContext(
            $externalUserId,
            $bridgeEmail,
            (int) ($bridge['company_hint_id'] ?? 0),
            (int) ($bridge['branch_hint_id'] ?? 0)
        );

        if (!empty($erpContext['erp_user'])) {
            $bridgeName = (string) (($erpContext['erp_user']['display_name'] ?? '') ?: $bridgeName);
            $bridgeEmail = (string) (($erpContext['erp_user']['email'] ?? '') ?: (($erpContext['erp_user']['external_email'] ?? '') ?: $bridgeEmail));
        }

        $factorProfile = $this->loadFactorIdentityProfile($externalUserId, $bridgeEmail);
        if (!empty($factorProfile)) {
            if (!empty($factorProfile['display_name'])) {
                $bridgeName = (string) $factorProfile['display_name'];
            }
            if (!empty($factorProfile['email'])) {
                $bridgeEmail = (string) $factorProfile['email'];
            }
        }

        $user = array();
        $roles = array();
        $permissions = array();
        $financeOffboarded = false;
        if ($this->financeBaseModel) {
            $financeOffboarded = $this->financeBaseModel->isFinanceIdentityOffboarded(
                $externalUserId,
                $bridgeEmail,
                (int) ($bridge['company_hint_id'] ?? 0)
            );
        }

        try {
            if ($this->financeBaseModel && !$financeOffboarded) {
                $preferredCompanyId = $this->resolvePreferredFinanceCompanyId(
                    $externalUserId,
                    $bridgeEmail,
                    (int) ($bridge['company_hint_id'] ?? 0),
                    (int) ($erpContext['finance_company_id'] ?? 0)
                );
                $preferredBranchId = $this->resolvePreferredFinanceBranchId(
                    $externalUserId,
                    $bridgeEmail,
                    $preferredCompanyId,
                    (int) ($bridge['branch_hint_id'] ?? 0),
                    (int) ($erpContext['finance_branch_id'] ?? 0)
                );

                if ($externalUserId > 0) {
                    try {
                        $factorSync = new \App\Services\finance\FinanceFactorUserSyncService();
                        $factorSync->syncFromFactor(
                            $externalUserId,
                            $bridgeEmail,
                            $preferredCompanyId > 0 ? $preferredCompanyId : 0,
                            0
                        );
                    } catch (\Throwable $syncError) {
                        log_message('error', 'Finance factor user sync failed: ' . $syncError->getMessage());
                    }
                }

                $user = $this->financeBaseModel->getFinanceUserByExternalId(
                    $externalUserId,
                    $bridgeEmail,
                    $preferredCompanyId
                );
                $user = $this->reconcileFinanceUserWithBridge($user, $externalUserId, $bridgeName, $bridgeEmail);

                if (!empty($user['finance_user_id'])) {
                    $roles = $this->financeBaseModel->getFinanceUserRoles(
                        (int) $user['finance_user_id'],
                        (int) ($user['company_id'] ?? 0)
                    );

                    $permissions = $this->financeBaseModel->getFinanceUserPermissions(
                        (int) $user['finance_user_id'],
                        (int) ($user['company_id'] ?? 0)
                    );

                    $this->financeBaseModel->touchLastLogin((int) $user['finance_user_id']);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance context load failed: ' . $e->getMessage());
        }

        if (!empty($user) && !empty($erpContext['erp_user'])) {
            $user = $this->mergeFinanceUserWithErpContext($user, $erpContext, $bridgeName, $bridgeEmail);
        }

        // Prefer Factor identity fields for display only (never revoke ERP/finance login here).
        if (!empty($user) && !empty($factorProfile)) {
            $user = $this->mergeFactorProfileIntoFinanceUser($user, $factorProfile, $bridgeName, $bridgeEmail);
        }

        $mainWebsiteAccessAllowed = !$financeOffboarded && $this->isMainWebsiteFinanceAccessAllowed($externalUserId, $bridge, $erpContext);

        // ERP Core path: user lives in erp_db with finance module access.
        if (empty($user) && !$financeOffboarded && $this->financeAllowMainWebsiteUsers && $this->isErpFinanceContextUsable($erpContext)) {
            $user = $this->erpFinanceUserFromContext(
                $erpContext,
                $bridgeName,
                $bridgeEmail,
                (int) ($bridge['company_hint_id'] ?? 0),
                (int) ($bridge['branch_hint_id'] ?? 0)
            );
            if (empty($roles)) {
                $roles = $this->getErpFinanceRolesFromContext($erpContext);
            }
            if (empty($permissions)) {
                $permissions = $this->getErpFinancePermissionsFromContext($erpContext);
            }
        }

        // URL / session bridge fallback when ERP row is not present yet.
        if (empty($user) && $this->financeAllowMainWebsiteUsers && $mainWebsiteAccessAllowed) {
            $user = $this->mainWebsiteFinanceUser(
                $externalUserId,
                $bridgeName,
                $bridgeEmail,
                (int) ($bridge['company_hint_id'] ?? 0),
                (int) ($bridge['branch_hint_id'] ?? 0)
            );
            if (empty($roles)) {
                $roles = $this->getMainWebsiteFinanceRoles();
            }
            if (empty($permissions)) {
                $permissions = $this->getFallbackFinancePermissions($roles, (string) ($user['user_type'] ?? 'finance_user'));
            }
        }

        if (empty($user) && !$financeOffboarded && !$this->financeStrictDbUserMapping && $this->financeDevelopmentMode) {
            $user = $this->developmentFinanceUser($externalUserId, $bridgeName, $bridgeEmail, (int) ($bridge['company_hint_id'] ?? 0));
            $roles = array(array('role_key' => 'admin', 'role_name' => 'Finance Admin'));
            $permissions = array('*');
        }

        // Merge ERP roles/permissions when finance_db has no role grants yet.
        if (!empty($erpContext['erp_user']) && !$financeOffboarded) {
            $erpRoles = $this->getErpFinanceRolesFromContext($erpContext);
            $erpPermissions = $this->getErpFinancePermissionsFromContext($erpContext);
            if (empty($roles) && !empty($erpRoles)) {
                $roles = $erpRoles;
            } elseif (!empty($erpRoles)) {
                $roles = $this->mergeFinanceRoleArrays($roles, $erpRoles);
            }
            if (empty($permissions) && !empty($erpPermissions)) {
                $permissions = $erpPermissions;
            } elseif (!empty($erpPermissions)) {
                $permissions = array_values(array_unique(array_merge($permissions, $erpPermissions)));
            }
        }

        if (!empty($user) && empty($roles) && !$financeOffboarded) {
            $roles = $this->getMainWebsiteFinanceRoles();
        }

        $roleKeys = array();
        foreach ($roles as $role) {
            if (!empty($role['role_key'])) {
                $roleKeys[] = (string) $role['role_key'];
            }
        }
        $roleKeys = array_values(array_unique($roleKeys));

        if (empty($permissions) && !empty($user) && !$financeOffboarded) {
            $permissions = $this->getFallbackFinancePermissions($roles, (string) ($user['user_type'] ?? 'finance_user'));
        }

        $primaryRole = $roles[0] ?? array(
            'role_key' => !empty($roleKeys) ? $roleKeys[0] : 'finance_user',
            'role_name' => !empty($roleKeys) ? ucwords(str_replace('_', ' ', $roleKeys[0])) : 'Finance User',
        );

        $visualContext = $this->loadFinanceVisualContext(
            (int) ($user['company_id'] ?? 0),
            (int) ($user['finance_user_id'] ?? 0)
        );

        $resolvedExternalUserId = (int) (($user['external_user_id'] ?? 0) ?: $externalUserId);
        if ($resolvedExternalUserId <= 0 && !empty($user['erp_user_id'])) {
            $resolvedExternalUserId = (int) $user['erp_user_id'];
        }

        $financeDbLoginAllowed = !$financeOffboarded
            && !empty($user)
            && (int) ($user['finance_user_id'] ?? 0) > 0
            && (int) ($user['can_login'] ?? 0) === 1
            && (string) ($user['status'] ?? 'active') === 'active';

        // Strict Factor-first entry: session identity + Factor HTTP APIs + local employee gate.
        // App List brand/branch hints are verified; never invent company_id=1 or trust URL user_id.
        $factorBrandHint = (string) ($bridge['factor_brand_hint'] ?? '');
        $factorBranchHint = (string) ($bridge['factor_branch_hint'] ?? '');
        $identityGate = array(
            'allowed' => false,
            'denial_reason' => 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE',
            'deny_message' => 'Finance identity gate did not run.',
            'factor_brand_id' => '',
            'factor_branch_id' => '',
            'company_id' => 0,
            'branch_id' => 0,
            'control_center_status' => '',
            'correlation_id' => '',
            'authorization_stage' => 'init',
        );
        try {
            $decision = (new \App\Models\Factor\FactorModuleLaunchModel())->decide(
                $resolvedExternalUserId,
                (string) (($user['external_email'] ?? '') ?: (($user['work_email'] ?? '') ?: $bridgeEmail)),
                $factorBrandHint,
                $factorBranchHint,
                array('finance')
            );
            $identityGate['authorization_stage'] = 'factor_module_grant';
            $identityGate['factor_brand_id'] = (string) ($decision['brand_id'] ?? $factorBrandHint);
            $identityGate['factor_branch_id'] = (string) ($decision['branch_id'] ?? $factorBranchHint);
            $identityGate['access_level'] = strtolower((string) ($decision['access_level'] ?? 'viewer'));
            $identityGate['allowed'] = !empty($decision['allowed']);
            $identityGate['denial_reason'] = $identityGate['allowed'] ? '' : (string) ($decision['denial_reason'] ?? 'FINANCE_MODULE_GRANT_MISSING');
            $identityGate['deny_message'] = $identityGate['allowed'] ? '' : (string) ($decision['message'] ?? 'Factor finance grant is not active for this brand.');
        } catch (\Throwable $gateError) {
            log_message('error', 'Finance identity gate failed: ' . $gateError->getMessage());
            $identityGate['deny_message'] = 'Finance access verification unavailable. ' . $gateError->getMessage();
            $identityGate['denial_reason'] = 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE';
            $identityGate['authorization_stage'] = 'exception';
        }

        if (!empty($identityGate['allowed'])) {
            if (!empty($identityGate['company_id'])) {
                $user['company_id'] = (int) $identityGate['company_id'];
            }
            $gateBranchRaw = trim((string) ($identityGate['factor_branch_id'] ?? ($identityGate['branch_id'] ?? '')));
            if ($gateBranchRaw !== '' && ctype_digit($gateBranchRaw)) {
                $user['branch_id'] = (int) $gateBranchRaw;
            }
            $gateBrand = strtoupper(trim((string) ($identityGate['factor_brand_id'] ?? ($identityGate['brand_code'] ?? ''))));
            if ($gateBrand !== '') {
                $user['factor_brand_id'] = $gateBrand;
            }
            if ($gateBranchRaw !== '' && !ctype_digit($gateBranchRaw)) {
                $user['factor_branch_id'] = $gateBranchRaw;
            } elseif (trim((string) ($identityGate['factor_branch_id'] ?? '')) !== '') {
                $user['factor_branch_id'] = trim((string) $identityGate['factor_branch_id']);
            }
            $user['erp_access_level'] = (string) (($identityGate['access_level'] ?? '') ?: ($user['erp_access_level'] ?? ''));
            $user['erp_user_id'] = (int) ($identityGate['erp_user_id'] ?? ($user['erp_user_id'] ?? $resolvedExternalUserId));
            // Reload visual context for resolved company.
            $visualContext = $this->loadFinanceVisualContext(
                (int) ($user['company_id'] ?? 0),
                (int) ($user['finance_user_id'] ?? 0)
            );
        }

        // No silent company/branch switch and no bridge/ERP-only bypass when the gate denies.
        $canLogin = !$financeOffboarded && $financeDbLoginAllowed && !empty($identityGate['allowed']);
        $denialReason = (string) ($identityGate['denial_reason'] ?? '');
        $accessMessage = '';
        if (!$canLogin) {
            if ($financeOffboarded) {
                $accessMessage = 'Finance access denied. This employee is inactive in Finance and ERP Finance access is inactive.';
                $denialReason = $denialReason !== '' ? $denialReason : 'FINANCE_EMPLOYEE_ACCESS_DISABLED';
            } elseif (!empty($identityGate['deny_message'])) {
                $accessMessage = (string) $identityGate['deny_message'];
                if ($denialReason !== '') {
                    $accessMessage .= ' [' . $denialReason . ']';
                }
            } else {
                $accessMessage = $this->buildFinanceAccessDeniedMessage($user, $roles, $permissions, $resolvedExternalUserId);
            }
        }

        $this->financeContext = array(
            'finance_user' => $user,
            'finance_user_id' => (int) ($user['finance_user_id'] ?? 0),
            'user_id' => (int) ($user['finance_user_id'] ?? 0),
            'external_user_id' => $resolvedExternalUserId,
            'company_id' => (int) ($user['company_id'] ?? 0),
            'brand_id' => (int) ($user['company_id'] ?? 0),
            'branch_id' => !empty($user['branch_id']) ? (int) $user['branch_id'] : null,
            'factor_brand_id' => (string) ($user['factor_brand_id'] ?? ($identityGate['factor_brand_id'] ?? '')),
            'factor_branch_id' => (string) ($user['factor_branch_id'] ?? ($identityGate['factor_branch_id'] ?? '')),
            'erp_user_id' => (int) ($user['erp_user_id'] ?? ($identityGate['erp_user_id'] ?? 0)),
            'erp_brand_id' => (string) ($user['factor_brand_id'] ?? ($identityGate['factor_brand_id'] ?? '')),
            'erp_branch_id' => (string) ($user['factor_branch_id'] ?? ($identityGate['factor_branch_id'] ?? '')),
            'erp_access_level' => (string) ($user['erp_access_level'] ?? ''),
            'erp_module_access_status' => (string) ($user['erp_module_access_status'] ?? ''),
            'denial_reason' => $canLogin ? '' : $denialReason,
            'identity_gate' => $identityGate,
            'authorization_stage' => (string) ($identityGate['authorization_stage'] ?? ''),
            'correlation_id' => (string) ($identityGate['correlation_id'] ?? ''),
            'control_center_status' => (string) ($identityGate['control_center_status'] ?? ''),
            'company_name' => (string) ($user['company_name'] ?? 'FinCore ERP'),
            'company_code' => (string) ($user['company_code'] ?? 'FC'),
            'company_logo_path' => (string) ($visualContext['company_logo_path'] ?? ''),
            'profile_photo_path' => (string) (($visualContext['profile_photo_path'] ?? '') ?: ($user['profile_photo_path'] ?? '')),
            'profile_photo_url' => (string) (($visualContext['profile_photo_path'] ?? '') ?: ($user['profile_photo_path'] ?? '')),
            'theme_mode' => (string) ($visualContext['theme_mode'] ?? 'light'),
            'display_name' => (string) ($user['display_name'] ?? $bridgeName),
            'email' => (string) (($user['external_email'] ?? '') ?: (($user['work_email'] ?? '') ?: $bridgeEmail)),
            'user_type' => (string) ($user['user_type'] ?? 'finance_user'),
            'can_login' => $canLogin ? 1 : 0,
            'status' => (string) ($user['status'] ?? 'inactive'),
            'roles' => $roles,
            'role_keys' => $roleKeys,
            'role_key' => (string) ($primaryRole['role_key'] ?? 'finance_user'),
            'role_name' => (string) ($primaryRole['role_name'] ?? 'Finance User'),
            'permissions' => is_array($permissions) ? array_values(array_unique($permissions)) : array(),
            'factor_profile' => $factorProfile,
            'access_message' => $accessMessage,
            'erp_context' => $erpContext,
            'bridge' => $bridge,
        );

        $ownerBrand = (string) ($this->financeContext['factor_brand_id'] ?? '');
        $isFactorOwner = false;
        if ($canLogin && $ownerBrand !== '' && preg_match('/^BR[A-Z0-9]+$/', $ownerBrand)) {
            try {
                $isFactorOwner = (new \App\Services\Factor\FactorOwnershipService())->isCurrentOwner($resolvedExternalUserId, $ownerBrand);
            } catch (\Throwable $e) {
                $isFactorOwner = false;
            }
        }
        if ($isFactorOwner) {
            $this->financeContext['role_key'] = 'owner';
            $this->financeContext['role_name'] = 'Owner';
            $this->financeContext['role_keys'] = array('owner');
            $this->financeContext['permissions'] = array('*');
            $this->financeContext['user_type'] = 'owner';
        }

        return $this->financeContext;
    }

    protected function isMainWebsiteFinanceAccessAllowed(int $externalUserId, array $bridge, array $erpContext = array()): bool
    {
        if ($externalUserId <= 0) {
            return false;
        }

        if ($this->isErpFinanceContextUsable($erpContext)) {
            return true;
        }

        if ($this->login_user && !empty($this->login_user->id) && (int) $this->login_user->id === $externalUserId) {
            return true;
        }

        /*
         * Keep support for your existing product-card bridge where user_id is passed in the URL.
         * Page/action permissions still come from role logic below, so this does not give admin rights.
         */
        return !empty($bridge['source']) && in_array((string) $bridge['source'], array('url', 'finance_session'), true);
    }

    protected function mainWebsiteFinanceUser(int $externalUserId, string $name, string $email, int $companyHintId, int $branchHintId): array
    {
        $displayName = $name !== '' ? $name : $this->readMainWebsiteUserText(array('name', 'first_name', 'last_name', 'username', 'email'), $this->financeDevelopmentUsername);
        $userEmail = $email !== '' ? $email : $this->readMainWebsiteUserText(array('email', 'work_email', 'user_email'), $this->financeDevelopmentEmail);
        $roleKeys = $this->inferMainWebsiteRoleKeys();
        $primaryRole = !empty($roleKeys) ? (string) $roleKeys[0] : $this->financeDefaultMainWebsiteRoleKey;

        return array(
            'finance_user_id' => 0,
            'external_user_id' => $externalUserId,
            'company_id' => $companyHintId > 0 ? $companyHintId : 1,
            'branch_id' => $branchHintId > 0 ? $branchHintId : null,
            'company_name' => 'FinCore ERP',
            'company_code' => 'FC',
            'display_name' => $displayName,
            'external_email' => $userEmail,
            'work_email' => $userEmail,
            'user_type' => $primaryRole,
            'can_login' => 1,
            'status' => 'active',
            'is_main_website_fallback' => 1,
        );
    }

    protected function getMainWebsiteFinanceRoles(): array
    {
        $roles = array();
        foreach ($this->inferMainWebsiteRoleKeys() as $roleKey) {
            $roles[] = array(
                'role_key' => $roleKey,
                'role_name' => ucwords(str_replace('_', ' ', $roleKey)),
            );
        }

        if (empty($roles)) {
            $roles[] = array(
                'role_key' => $this->financeDefaultMainWebsiteRoleKey,
                'role_name' => ucwords(str_replace('_', ' ', $this->financeDefaultMainWebsiteRoleKey)),
            );
        }

        return $roles;
    }

    protected function inferMainWebsiteRoleKeys(): array
    {
        $rawValues = array();

        if ($this->login_user) {
            foreach (array('user_type', 'role_key', 'role', 'role_name', 'account_type', 'type') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $rawValues[] = (string) $this->login_user->{$property};
                }
            }

            foreach (array('is_admin', 'is_owner', 'is_super_admin') as $flag) {
                if (!empty($this->login_user->{$flag})) {
                    $rawValues[] = $flag === 'is_owner' ? 'owner' : 'admin';
                }
            }
        }

        $roleFromRequest = $this->stringFromRequest(array('role', 'role_key', 'user_role', 'app_role'));
        if ($roleFromRequest !== '') {
            $rawValues[] = $roleFromRequest;
        }

        $roleKeys = array();
        foreach ($rawValues as $rawValue) {
            $roleKey = $this->normalizeFinanceRoleKey($rawValue);
            if ($roleKey !== '') {
                $roleKeys[] = $roleKey;
            }
        }

        if (empty($roleKeys)) {
            $roleKeys[] = $this->financeDefaultMainWebsiteRoleKey;
        }

        return array_values(array_unique($roleKeys));
    }

    protected function normalizeFinanceRoleKey(string $rawRole): string
    {
        $role = strtolower(trim($rawRole));
        $role = preg_replace('/[^a-z0-9]+/', '_', $role);
        $role = trim((string) $role, '_');

        if ($role === '') {
            return '';
        }

        $aliases = array(
            'administrator' => 'admin',
            'superadmin' => 'super_admin',
            'super_administrator' => 'super_admin',
            'business_owner' => 'owner',
            'company_owner' => 'owner',
            'brand_owner' => 'owner',
            'finance' => 'accountant',
            'finance_user' => 'accountant',
            'member' => 'employee',
            'user' => 'employee',
            'emp' => 'employee',
            'staff_member' => 'staff',
            'finance_head' => 'finance_manager',
            'accounts_manager' => 'finance_manager',
            'accounting_manager' => 'finance_manager',
            'accounts' => 'accountant',
            'accounting' => 'accountant',
            'operator' => 'accountant',
            'restricted' => 'employee',
            'erp_owner' => 'owner',
            'module_owner' => 'owner',
        );

        return $aliases[$role] ?? $role;
    }

    protected function getFallbackFinancePermissions(array $roles, string $userType = ''): array
    {
        $permissions = array();
        $roleKeys = array();

        foreach ($roles as $role) {
            if (!empty($role['role_key'])) {
                $roleKeys[] = $this->normalizeFinanceRoleKey((string) $role['role_key']);
            }
        }

        if ($userType !== '') {
            $roleKeys[] = $this->normalizeFinanceRoleKey($userType);
        }

        if (empty($roleKeys)) {
            $roleKeys[] = $this->financeDefaultMainWebsiteRoleKey;
        }

        foreach (array_values(array_unique($roleKeys)) as $roleKey) {
            if ($roleKey === '') {
                continue;
            }

            if (isset($this->financeMainRolePermissionDefaults[$roleKey])) {
                $permissions = array_merge($permissions, $this->financeMainRolePermissionDefaults[$roleKey]);
            }
        }

        if (empty($permissions) && isset($this->financeMainRolePermissionDefaults[$this->financeDefaultMainWebsiteRoleKey])) {
            $permissions = $this->financeMainRolePermissionDefaults[$this->financeDefaultMainWebsiteRoleKey];
        }

        return array_values(array_unique($permissions));
    }

    protected function readMainWebsiteUserText(array $properties, string $default = ''): string
    {
        if ($this->login_user) {
            foreach ($properties as $property) {
                if (!empty($this->login_user->{$property})) {
                    $value = trim((string) $this->login_user->{$property});
                    if ($value !== '') {
                        return $value;
                    }
                }
            }
        }

        return $default;
    }

    protected function normalizeBridgeDisplayName(string $appUsername, string $email = ''): string
    {
        $appUsername = trim($appUsername);
        $email = trim($email);

        if ($appUsername !== '' && strpos($appUsername, '@') === false) {
            return $appUsername;
        }

        $source = $appUsername !== '' ? $appUsername : $email;
        if ($source === '' || strpos($source, '@') === false) {
            return $appUsername !== '' ? $appUsername : ($email !== '' ? $email : $this->financeDevelopmentUsername);
        }

        $local = trim(strtok($source, '@'));
        if ($local === '') {
            return $this->financeDevelopmentUsername;
        }

        $local = str_replace(array('.', '_', '-'), ' ', $local);
        $parts = preg_split('/\s+/', $local) ?: array($local);
        $parts = array_values(array_filter(array_map(static function ($part) {
            $part = trim((string) $part);
            return $part === '' ? '' : ucfirst(strtolower($part));
        }, $parts)));

        return !empty($parts) ? implode(' ', $parts) : ucfirst(strtolower($local));
    }

    protected function reconcileFinanceUserWithBridge(array $user, int $externalUserId, string $bridgeName, string $bridgeEmail): array
    {
        $bridgeName = $this->normalizeBridgeDisplayName($bridgeName, $bridgeEmail);
        $bridgeEmail = strtolower(trim($bridgeEmail));

        if ($bridgeEmail !== '' && $this->financeBaseModel) {
            $rowEmail = strtolower(trim((string) (($user['external_email'] ?? '') ?: ($user['work_email'] ?? ''))));
            if ($rowEmail !== '' && $rowEmail !== $bridgeEmail) {
                $byEmail = $this->financeBaseModel->getFinanceUserByExternalId(0, $bridgeEmail);
                if (!empty($byEmail['finance_user_id'])) {
                    return $byEmail;
                }
            } elseif (empty($user) && $bridgeEmail !== '') {
                $byEmail = $this->financeBaseModel->getFinanceUserByExternalId(0, $bridgeEmail);
                if (!empty($byEmail['finance_user_id'])) {
                    return $byEmail;
                }
            }
        }

        if (empty($user)) {
            return $user;
        }

        if ($bridgeEmail !== '') {
            $rowEmail = strtolower(trim((string) (($user['external_email'] ?? '') ?: ($user['work_email'] ?? ''))));
            if ($rowEmail === '' || $rowEmail !== $bridgeEmail) {
                $user['external_email'] = $bridgeEmail;
                $user['work_email'] = $bridgeEmail;
            }
        }

        if ($bridgeName !== '' && $bridgeName !== $this->financeDevelopmentUsername) {
            $rowEmail = strtolower(trim((string) (($user['external_email'] ?? '') ?: ($user['work_email'] ?? ''))));
            if ($bridgeEmail === '' || $rowEmail === '' || $rowEmail === $bridgeEmail) {
                $user['display_name'] = $bridgeName;
            }
        }

        if ($externalUserId > 0) {
            $user['external_user_id'] = $externalUserId;
        }

        return $user;
    }


    /**
     * Connect to ERP Core DB. Finance still uses Finance_Database for accounting tables.
     */
    protected function erpDb()
    {
        if ($this->financeErpDb) {
            return $this->financeErpDb;
        }

        $config = config('Database');
        $connection = array();

        if ($config && isset($config->default)) {
            $connection = (array) $config->default;
        }

        if (empty($connection)) {
            $connection = array(
                'DSN'      => '',
                'hostname' => '127.0.0.1',
                'username' => 'root',
                'password' => 'mysql',
                'database' => $this->financeErpDatabaseName,
                'DBDriver' => 'MySQLi',
                'DBPrefix' => '',
                'pConnect' => false,
                'DBDebug'  => (ENVIRONMENT !== 'production'),
                'charset'  => 'utf8mb4',
                'DBCollat' => 'utf8mb4_unicode_ci',
            );
        }

        $connection['database'] = $this->financeErpDatabaseName;
        $this->financeErpDb = Database::connect($connection, false);

        return $this->financeErpDb;
    }

    protected function loadErpFinanceContext(int $externalUserId, string $email, int $brandHintId = 0, int $branchHintId = 0): array
    {
        $empty = array(
            'erp_user' => array(),
            'brand' => array(),
            'branch' => array(),
            'brand_member' => array(),
            'brand_access' => array(),
            'module_access' => array(),
            'tenant_link' => array(),
            'roles' => array(),
            'permissions' => array(),
            'permission_denies' => array(),
            'brand_id' => 0,
            'branch_id' => 0,
            'finance_company_id' => 0,
            'finance_branch_id' => 0,
            'access_level' => 'restricted',
            'source' => 'none',
        );

        if (!$this->financeUseErpCoreContext || ($externalUserId <= 0 && trim($email) === '')) {
            return $empty;
        }

        try {
            $db = $this->erpDb();

            if (!$db->tableExists('erp_users')) {
                return $empty;
            }

            $userBuilder = $db->table('erp_users')->where('status', 'active');
            $userBuilder->groupStart();
            $hasUserCondition = false;

            if ($externalUserId > 0) {
                $userBuilder->where('external_user_id', $externalUserId);
                $userBuilder->orWhere('id', $externalUserId);
                $hasUserCondition = true;
            }

            $email = trim($email);
            if ($email !== '') {
                if (!$hasUserCondition) {
                    $userBuilder->where('email', $email);
                } else {
                    $userBuilder->orWhere('email', $email);
                }
                $userBuilder->orWhere('external_email', $email);
                $hasUserCondition = true;
            }

            $userBuilder->groupEnd();

            if (!$hasUserCondition) {
                return $empty;
            }

            $erpUser = $userBuilder->orderBy('id', 'ASC')->get()->getRowArray();
            if (!is_array($erpUser) || empty($erpUser['id'])) {
                return $empty;
            }

            $erpUserId = (int) $erpUser['id'];
            $brandAccess = array();
            $brandMember = array();
            $moduleAccess = array();
            $tenantLink = array();
            $brand = array();
            $branch = array();
            $roles = array();
            $permissions = array();
            $permissionDenies = array();

            if ($db->tableExists('erp_user_brand_access')) {
                $brandAccessBuilder = $db->table('erp_user_brand_access')
                    ->where('user_id', $erpUserId)
                    ->where('access_status', 'active');

                if ($brandHintId > 0) {
                    $brandAccessBuilder->where('brand_id', $brandHintId);
                }

                $brandAccessRows = $brandAccessBuilder
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                $brandAccess = $this->selectBestErpFinanceBrandAccess(
                    $brandAccessRows,
                    $brandHintId,
                    $branchHintId,
                    $db,
                    $erpUserId
                );
            }

            $brandId = (int) ($brandAccess['brand_id'] ?? 0);
            $branchId = $branchHintId > 0 ? $branchHintId : (int) ($brandAccess['branch_id'] ?? 0);

            if ($db->tableExists('erp_brand_members')) {
                $memberBuilder = $db->table('erp_brand_members')
                    ->where('user_id', $erpUserId)
                    ->where('member_status', 'active');

                if ($brandId > 0) {
                    $memberBuilder->where('brand_id', $brandId);
                } elseif ($brandHintId > 0) {
                    $memberBuilder->where('brand_id', $brandHintId);
                }

                $memberRows = $memberBuilder->orderBy('id', 'ASC')->get()->getResultArray();
                if ($brandId <= 0 && $brandHintId <= 0 && count($memberRows) > 1) {
                    $memberRows = $this->preferFinanceLinkedBrandMemberRows($memberRows, $db);
                }
                $brandMember = $this->selectBestErpScopedRow($memberRows, $brandId > 0 ? $brandId : $brandHintId, $branchId);

                if ($brandId <= 0 && !empty($brandMember['brand_id'])) {
                    $brandId = (int) $brandMember['brand_id'];
                }
            }

            if ($db->tableExists('erp_user_module_access')) {
                $moduleAccessBuilder = $db->table('erp_user_module_access')
                    ->where('user_id', $erpUserId)
                    ->where('module_key', $this->financeErpModuleKey)
                    ->where('access_status', 'active');

                if ($brandId > 0) {
                    $moduleAccessBuilder->where('brand_id', $brandId);
                } elseif ($brandHintId > 0) {
                    $moduleAccessBuilder->where('brand_id', $brandHintId);
                }

                $moduleAccessRows = $moduleAccessBuilder->orderBy('id', 'ASC')->get()->getResultArray();
                $moduleAccess = $this->selectBestErpScopedRow($moduleAccessRows, $brandId > 0 ? $brandId : $brandHintId, $branchId);

                if ($brandId <= 0 && !empty($moduleAccess['brand_id'])) {
                    $brandId = (int) $moduleAccess['brand_id'];
                }
                if ($branchId <= 0 && !empty($moduleAccess['branch_id'])) {
                    $branchId = (int) $moduleAccess['branch_id'];
                }
            }

            if ($brandId <= 0) {
                return $empty;
            }

            if ($db->tableExists('erp_brands')) {
                $brand = $db->table('erp_brands')
                    ->where('id', $brandId)
                    ->where('status', 'active')
                    ->get()
                    ->getRowArray();

                if (!is_array($brand)) {
                    $brand = array();
                }
            }

            if ($branchId <= 0 && $db->tableExists('erp_branches')) {
                $headBranch = $db->table('erp_branches')
                    ->where('brand_id', $brandId)
                    ->where('status', 'active')
                    ->orderBy('is_head_office', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getRowArray();

                if (is_array($headBranch) && !empty($headBranch['id'])) {
                    $branchId = (int) $headBranch['id'];
                }
            }

            if ($branchId > 0 && $db->tableExists('erp_branches')) {
                $branch = $db->table('erp_branches')
                    ->where('id', $branchId)
                    ->where('brand_id', $brandId)
                    ->where('status', 'active')
                    ->get()
                    ->getRowArray();

                if (!is_array($branch)) {
                    $branch = array();
                }
            }

            if ($db->tableExists('erp_module_tenant_links')) {
                $tenantRows = $db->table('erp_module_tenant_links')
                    ->where('brand_id', $brandId)
                    ->where('module_key', $this->financeErpModuleKey)
                    ->where('status', 'active')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                $tenantLink = $this->selectBestErpScopedRow($tenantRows, $brandId, $branchId);
            }

            if ($db->tableExists('erp_user_roles') && $db->tableExists('erp_roles')) {
                $rolesSql = "
                    SELECT r.role_key, r.role_name, r.module_key, ur.is_primary, ur.branch_id
                    FROM erp_user_roles ur
                    INNER JOIN erp_roles r ON r.id = ur.role_id
                    WHERE ur.user_id = ?
                      AND ur.brand_id = ?
                      AND ur.status = 'active'
                      AND r.status = 'active'
                      AND (ur.module_key = ? OR ur.module_key IS NULL OR r.module_key = ? OR r.module_key IS NULL)
                    ORDER BY ur.is_primary DESC, CASE WHEN (ur.module_key = ? OR r.module_key = ?) THEN 0 ELSE 1 END, ur.id ASC
                ";

                $roles = $db->query($rolesSql, array($erpUserId, $brandId, $this->financeErpModuleKey, $this->financeErpModuleKey, $this->financeErpModuleKey, $this->financeErpModuleKey))
                    ->getResultArray();
            }

            if ($db->tableExists('erp_user_roles') && $db->tableExists('erp_roles') && $db->tableExists('erp_role_permissions') && $db->tableExists('erp_permissions')) {
                $permissionsSql = "
                    SELECT DISTINCT p.permission_key
                    FROM erp_user_roles ur
                    INNER JOIN erp_roles r ON r.id = ur.role_id
                    INNER JOIN erp_role_permissions rp ON rp.role_id = r.id
                    INNER JOIN erp_permissions p ON p.id = rp.permission_id
                    WHERE ur.user_id = ?
                      AND ur.brand_id = ?
                      AND ur.status = 'active'
                      AND r.status = 'active'
                      AND p.status = 'active'
                      AND (ur.module_key = ? OR ur.module_key IS NULL OR r.module_key = ? OR r.module_key IS NULL)
                      AND (p.module_key = ? OR p.permission_key LIKE 'finance.%' OR p.permission_key LIKE 'erp.%')
                ";

                $permissionRows = $db->query($permissionsSql, array($erpUserId, $brandId, $this->financeErpModuleKey, $this->financeErpModuleKey, $this->financeErpModuleKey))
                    ->getResultArray();

                foreach ($permissionRows as $row) {
                    if (!empty($row['permission_key'])) {
                        $permissions[] = (string) $row['permission_key'];
                    }
                }
            }

            if ($db->tableExists('erp_user_permission_overrides') && $db->tableExists('erp_permissions')) {
                $overrideSql = "
                    SELECT p.permission_key, o.allowed
                    FROM erp_user_permission_overrides o
                    INNER JOIN erp_permissions p ON p.id = o.permission_id
                    WHERE o.user_id = ?
                      AND o.brand_id = ?
                      AND p.status = 'active'
                      AND (p.module_key = ? OR p.permission_key LIKE 'finance.%')
                ";

                $overrideRows = $db->query($overrideSql, array($erpUserId, $brandId, $this->financeErpModuleKey))->getResultArray();
                foreach ($overrideRows as $row) {
                    $permissionKey = (string) ($row['permission_key'] ?? '');
                    if ($permissionKey === '') {
                        continue;
                    }

                    if ((int) ($row['allowed'] ?? 0) === 1) {
                        $permissions[] = $permissionKey;
                    } else {
                        $permissionDenies[] = $permissionKey;
                    }
                }
            }

            $accessLevel = (string) ($moduleAccess['access_level'] ?? '');
            if ($accessLevel === '') {
                $accessLevel = (string) ($brandMember['member_type'] ?? ($erpUser['user_type'] ?? 'restricted'));
            }

            $financeCompanyId = $this->positiveIntFromMixed($tenantLink['module_company_id'] ?? null);
            // Never fall back to ERP brand_id — brand ids are not finance_companies ids
            // (e.g. default brand "ProcInv"=2 incorrectly forced BluePeak finance company 2).

            $financeBranchId = $this->positiveIntFromMixed($tenantLink['module_branch_id'] ?? null);
            if ($financeBranchId <= 0) {
                $financeBranchId = 0;
            }

            return array(
                'erp_user' => $erpUser,
                'brand' => $brand,
                'branch' => $branch,
                'brand_member' => $brandMember,
                'brand_access' => $brandAccess,
                'module_access' => $moduleAccess,
                'tenant_link' => $tenantLink,
                'roles' => $roles,
                'permissions' => array_values(array_unique($permissions)),
                'permission_denies' => array_values(array_unique($permissionDenies)),
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'finance_company_id' => $financeCompanyId,
                'finance_branch_id' => $financeBranchId,
                'access_level' => $this->normalizeFinanceRoleKey($accessLevel),
                'source' => !empty($moduleAccess) ? 'erp_module_access' : 'erp_brand_member',
            );
        } catch (\Throwable $e) {
            log_message('error', 'ERP Core Finance context failed: ' . $e->getMessage());
            return $empty;
        }
    }

    protected function selectBestErpScopedRow(array $rows, int $brandId = 0, int $branchId = 0): array
    {
        if (empty($rows)) {
            return array();
        }

        foreach ($rows as $row) {
            if ($brandId > 0 && (int) ($row['brand_id'] ?? 0) === $brandId && $branchId > 0 && (int) ($row['branch_id'] ?? 0) === $branchId) {
                return $row;
            }
        }

        foreach ($rows as $row) {
            if ($brandId > 0 && (int) ($row['brand_id'] ?? 0) === $brandId && empty($row['branch_id'])) {
                return $row;
            }
        }

        foreach ($rows as $row) {
            if ($brandId <= 0 || (int) ($row['brand_id'] ?? 0) === $brandId) {
                return $row;
            }
        }

        return is_array($rows[0] ?? null) ? $rows[0] : array();
    }

    protected function isErpFinanceContextUsable(array $erpContext): bool
    {
        if (empty($erpContext['erp_user']) || empty($erpContext['brand_id'])) {
            return false;
        }

        $erpUser = $erpContext['erp_user'];
        if ((string) ($erpUser['status'] ?? '') !== 'active') {
            return false;
        }

        $moduleAccess = is_array($erpContext['module_access'] ?? null) ? $erpContext['module_access'] : array();
        if (empty($moduleAccess) || (string) ($moduleAccess['access_status'] ?? '') !== 'active') {
            return false;
        }

        return true;
    }

    protected function erpFinanceUserFromContext(array $erpContext, string $fallbackName, string $fallbackEmail, int $brandHintId, int $branchHintId): array
    {
        $erpUser = is_array($erpContext['erp_user'] ?? null) ? $erpContext['erp_user'] : array();
        $brand = is_array($erpContext['brand'] ?? null) ? $erpContext['brand'] : array();
        $branch = is_array($erpContext['branch'] ?? null) ? $erpContext['branch'] : array();
        $moduleAccess = is_array($erpContext['module_access'] ?? null) ? $erpContext['module_access'] : array();

        $displayName = (string) (($erpUser['display_name'] ?? '') ?: trim((string) (($erpUser['first_name'] ?? '') . ' ' . ($erpUser['last_name'] ?? ''))));
        if ($displayName === '') {
            $displayName = $fallbackName !== '' ? $fallbackName : $this->financeDevelopmentUsername;
        }

        $email = (string) (($erpUser['email'] ?? '') ?: (($erpUser['external_email'] ?? '') ?: $fallbackEmail));
        $accessLevel = (string) ($erpContext['access_level'] ?? 'employee');

        return array(
            'finance_user_id' => 0,
            'external_user_id' => (int) (($erpUser['external_user_id'] ?? 0) ?: ($erpUser['id'] ?? 0)),
            'erp_user_id' => (int) ($erpUser['id'] ?? 0),
            'company_id' => (int) (($erpContext['finance_company_id'] ?? 0) ?: ($brandHintId > 0 ? $brandHintId : 1)),
            'branch_id' => !empty($erpContext['finance_branch_id']) ? (int) $erpContext['finance_branch_id'] : ($branchHintId > 0 ? $branchHintId : null),
            'erp_brand_id' => (int) ($erpContext['brand_id'] ?? 0),
            'erp_branch_id' => !empty($erpContext['branch_id']) ? (int) $erpContext['branch_id'] : null,
            'company_name' => (string) (($brand['brand_name'] ?? '') ?: 'FinCore ERP'),
            'company_code' => (string) (($brand['brand_code'] ?? '') ?: 'FC'),
            'branch_name' => (string) ($branch['branch_name'] ?? ''),
            'display_name' => $displayName,
            'external_email' => $email,
            'work_email' => $email,
            'profile_photo_path' => (string) ($erpUser['profile_photo_path'] ?? ''),
            'user_type' => $accessLevel,
            'erp_access_level' => $accessLevel,
            'erp_module_access_status' => (string) ($moduleAccess['access_status'] ?? 'active'),
            'can_login' => 1,
            'status' => 'active',
            'is_erp_core_user' => 1,
            'is_main_website_fallback' => 1,
        );
    }

    protected function mergeFinanceUserWithErpContext(array $user, array $erpContext, string $fallbackName, string $fallbackEmail): array
    {
        $erpUser = is_array($erpContext['erp_user'] ?? null) ? $erpContext['erp_user'] : array();
        $brand = is_array($erpContext['brand'] ?? null) ? $erpContext['brand'] : array();
        $branch = is_array($erpContext['branch'] ?? null) ? $erpContext['branch'] : array();
        $moduleAccess = is_array($erpContext['module_access'] ?? null) ? $erpContext['module_access'] : array();

        $existingCompanyId = (int) ($user['company_id'] ?? 0);
        $existingBranchId = !empty($user['branch_id']) ? (int) $user['branch_id'] : 0;
        $erpFinanceCompanyId = (int) ($erpContext['finance_company_id'] ?? 0);
        $erpFinanceBranchId = (int) ($erpContext['finance_branch_id'] ?? 0);

        $user['erp_user_id'] = (int) ($erpUser['id'] ?? 0);
        $user['erp_brand_id'] = (int) ($erpContext['brand_id'] ?? 0);
        $user['erp_branch_id'] = !empty($erpContext['branch_id']) ? (int) $erpContext['branch_id'] : null;

        // Finance Company Setup register wins over ERP brand for tenant scope/branding.
        if ($existingCompanyId <= 0 && $erpFinanceCompanyId > 0) {
            $user['company_id'] = $erpFinanceCompanyId;
            $user['company_name'] = (string) (($brand['brand_name'] ?? '') ?: ($user['company_name'] ?? 'FinCore ERP'));
            $user['company_code'] = (string) (($brand['brand_code'] ?? '') ?: ($user['company_code'] ?? 'FC'));
        }

        if ($existingBranchId <= 0 && $erpFinanceBranchId > 0) {
            $user['branch_id'] = $erpFinanceBranchId;
            if ((string) ($user['branch_name'] ?? '') === '') {
                $user['branch_name'] = (string) ($branch['branch_name'] ?? '');
            }
        }

        $user['display_name'] = (string) (($erpUser['display_name'] ?? '') ?: (($user['display_name'] ?? '') ?: $fallbackName));
        $user['external_email'] = (string) (($erpUser['external_email'] ?? '') ?: (($user['external_email'] ?? '') ?: $fallbackEmail));
        $user['work_email'] = (string) (($erpUser['email'] ?? '') ?: (($user['work_email'] ?? '') ?: $fallbackEmail));
        $user['profile_photo_path'] = (string) (($erpUser['profile_photo_path'] ?? '') ?: ($user['profile_photo_path'] ?? ''));
        $user['erp_access_level'] = (string) ($erpContext['access_level'] ?? '');
        $user['erp_module_access_status'] = (string) ($moduleAccess['access_status'] ?? '');

        return $user;
    }

    /**
     * Prefer brands that actually map to Finance (tenant link / module access)
     * over a default brand that only covers Procurement/Inventory.
     *
     * @param array<int, array<string, mixed>> $brandAccessRows
     * @param object $db
     */
    protected function selectBestErpFinanceBrandAccess(
        array $brandAccessRows,
        int $brandHintId,
        int $branchHintId,
        $db,
        int $erpUserId
    ): array {
        if (empty($brandAccessRows)) {
            return array();
        }

        if ($brandHintId > 0) {
            $hinted = $this->selectBestErpScopedRow($brandAccessRows, $brandHintId, $branchHintId);
            if (!empty($hinted)) {
                return $hinted;
            }
        }

        $financeBrandIds = array();
        try {
            if ($db->tableExists('erp_user_module_access')) {
                $moduleRows = $db->table('erp_user_module_access')
                    ->select('brand_id')
                    ->where('user_id', $erpUserId)
                    ->where('module_key', $this->financeErpModuleKey)
                    ->where('access_status', 'active')
                    ->get()
                    ->getResultArray();
                foreach ($moduleRows as $row) {
                    $id = (int) ($row['brand_id'] ?? 0);
                    if ($id > 0) {
                        $financeBrandIds[$id] = true;
                    }
                }
            }

            if ($db->tableExists('erp_module_tenant_links')) {
                $tenantRows = $db->table('erp_module_tenant_links')
                    ->select('brand_id')
                    ->where('module_key', $this->financeErpModuleKey)
                    ->where('status', 'active')
                    ->get()
                    ->getResultArray();
                foreach ($tenantRows as $row) {
                    $id = (int) ($row['brand_id'] ?? 0);
                    if ($id > 0) {
                        $financeBrandIds[$id] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'ERP finance brand preference failed: ' . $e->getMessage());
        }

        if (!empty($financeBrandIds)) {
            $financeLinked = array();
            foreach ($brandAccessRows as $row) {
                if (!empty($financeBrandIds[(int) ($row['brand_id'] ?? 0)])) {
                    $financeLinked[] = $row;
                }
            }
            if (!empty($financeLinked)) {
                return $this->selectBestErpScopedRow($financeLinked, 0, $branchHintId);
            }
        }

        return $this->selectBestErpScopedRow($brandAccessRows, $brandHintId, $branchHintId);
    }

    /**
     * @param array<int, array<string, mixed>> $memberRows
     * @param object $db
     * @return array<int, array<string, mixed>>
     */
    protected function preferFinanceLinkedBrandMemberRows(array $memberRows, $db): array
    {
        if (empty($memberRows) || !is_object($db) || !method_exists($db, 'tableExists') || !$db->tableExists('erp_module_tenant_links')) {
            return $memberRows;
        }

        try {
            $tenantRows = $db->table('erp_module_tenant_links')
                ->select('brand_id')
                ->where('module_key', $this->financeErpModuleKey)
                ->where('status', 'active')
                ->get()
                ->getResultArray();

            $financeBrandIds = array();
            foreach ($tenantRows as $row) {
                $id = (int) ($row['brand_id'] ?? 0);
                if ($id > 0) {
                    $financeBrandIds[$id] = true;
                }
            }

            if (empty($financeBrandIds)) {
                return $memberRows;
            }

            $preferred = array();
            foreach ($memberRows as $row) {
                if (!empty($financeBrandIds[(int) ($row['brand_id'] ?? 0)])) {
                    $preferred[] = $row;
                }
            }

            return !empty($preferred) ? $preferred : $memberRows;
        } catch (\Throwable $e) {
            return $memberRows;
        }
    }

    /**
     * Resolve finance_companies.id for the logged-in identity.
     * Explicit URL/session company hint wins when the user is a member.
     * Otherwise the Finance Users register (oldest active membership) wins over ERP brand defaults.
     */
    protected function resolvePreferredFinanceCompanyId(
        int $externalUserId,
        string $email,
        int $companyHintId,
        int $erpFinanceCompanyId
    ): int {
        $memberships = array();
        if ($this->financeBaseModel) {
            $memberships = $this->financeBaseModel->getFinanceUserMemberships($externalUserId, $email);
        }

        $memberCompanyIds = array();
        foreach ($memberships as $row) {
            $id = (int) ($row['company_id'] ?? 0);
            if ($id > 0) {
                $memberCompanyIds[] = $id;
            }
        }
        $memberCompanyIds = array_values(array_unique($memberCompanyIds));

        if ($companyHintId > 0 && (empty($memberCompanyIds) || in_array($companyHintId, $memberCompanyIds, true))) {
            return $companyHintId;
        }

        if (!empty($memberCompanyIds)) {
            return (int) $memberCompanyIds[0];
        }

        if ($erpFinanceCompanyId > 0) {
            return $erpFinanceCompanyId;
        }

        return $companyHintId > 0 ? $companyHintId : 1;
    }

    protected function resolvePreferredFinanceBranchId(
        int $externalUserId,
        string $email,
        int $companyId,
        int $branchHintId,
        int $erpFinanceBranchId
    ): int {
        if ($branchHintId > 0) {
            return $branchHintId;
        }

        if ($this->financeBaseModel && $companyId > 0) {
            $memberships = $this->financeBaseModel->getFinanceUserMemberships($externalUserId, $email);
            foreach ($memberships as $row) {
                if ((int) ($row['company_id'] ?? 0) === $companyId && !empty($row['branch_id'])) {
                    return (int) $row['branch_id'];
                }
            }
        }

        return $erpFinanceBranchId > 0 ? $erpFinanceBranchId : 0;
    }

    protected function getErpFinanceRolesFromContext(array $erpContext): array
    {
        $roles = array();

        foreach ((array) ($erpContext['roles'] ?? array()) as $role) {
            $roleKey = $this->normalizeFinanceRoleKey((string) ($role['role_key'] ?? ''));
            if ($roleKey === '') {
                continue;
            }

            $roles[] = array(
                'role_key' => $roleKey,
                'role_name' => (string) (($role['role_name'] ?? '') ?: ucwords(str_replace('_', ' ', $roleKey))),
                'source' => 'erp_core',
            );
        }

        if (empty($roles)) {
            $accessLevel = $this->normalizeFinanceRoleKey((string) ($erpContext['access_level'] ?? 'employee'));
            if ($accessLevel === '') {
                $accessLevel = 'employee';
            }

            $roles[] = array(
                'role_key' => $accessLevel,
                'role_name' => ucwords(str_replace('_', ' ', $accessLevel)),
                'source' => 'erp_access_level',
            );
        }

        return $this->mergeFinanceRoleArrays(array(), $roles);
    }

    protected function getErpFinancePermissionsFromContext(array $erpContext): array
    {
        $roles = $this->getErpFinanceRolesFromContext($erpContext);
        $permissions = array();

        foreach ((array) ($erpContext['permissions'] ?? array()) as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '') {
                $permissions[] = $permissionKey;
            }
        }

        $accessLevel = $this->normalizeFinanceRoleKey((string) ($erpContext['access_level'] ?? 'employee'));
        if ($accessLevel !== '') {
            $roles[] = array(
                'role_key' => $accessLevel,
                'role_name' => ucwords(str_replace('_', ' ', $accessLevel)),
            );
        }

        $permissions = array_merge($permissions, $this->getFallbackFinancePermissions($roles, $accessLevel));

        foreach ((array) ($erpContext['permission_denies'] ?? array()) as $deniedKey) {
            $deniedKey = trim((string) $deniedKey);
            if ($deniedKey !== '') {
                $permissions = array_values(array_diff($permissions, $this->financePermissionVariants($deniedKey)));
                $permissions = array_values(array_diff($permissions, array($deniedKey)));
            }
        }

        return array_values(array_unique($permissions));
    }

    protected function mergeFinanceRoleArrays(array $left, array $right): array
    {
        $merged = array();
        $seen = array();

        foreach (array_merge($left, $right) as $role) {
            if (!is_array($role)) {
                continue;
            }

            $roleKey = $this->normalizeFinanceRoleKey((string) ($role['role_key'] ?? ''));
            if ($roleKey === '' || isset($seen[$roleKey])) {
                continue;
            }

            $seen[$roleKey] = true;
            $role['role_key'] = $roleKey;
            if (empty($role['role_name'])) {
                $role['role_name'] = ucwords(str_replace('_', ' ', $roleKey));
            }
            $merged[] = $role;
        }

        return $merged;
    }

    protected function financePermissionVariants(string $permissionKey): array
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '') {
            return array();
        }

        $variants = array($permissionKey);
        $underscore = str_replace('-', '_', $permissionKey);
        $hyphen = str_replace('_', '-', $permissionKey);
        $variants[] = $underscore;
        $variants[] = $hyphen;

        if (strpos($permissionKey, 'finance.') !== 0) {
            $variants[] = 'finance.' . $permissionKey;
            $variants[] = 'finance.' . $underscore;
            $variants[] = 'finance.' . $hyphen;
        }

        return array_values(array_unique($variants));
    }

    protected function positiveIntFromMixed($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_numeric($value)) {
            $intValue = (int) $value;
            return $intValue > 0 ? $intValue : 0;
        }

        return 0;
    }

    protected function developmentFinanceUser(int $externalUserId, string $name, string $email, int $companyHintId): array
    {
        return array(
            'finance_user_id' => 1,
            'external_user_id' => $externalUserId > 0 ? $externalUserId : $this->financeDevelopmentExternalUserId,
            'company_id' => $companyHintId > 0 ? $companyHintId : 1,
            'branch_id' => null,
            'company_name' => 'FinCore ERP',
            'company_code' => 'FC',
            'display_name' => $name !== '' ? $name : $this->financeDevelopmentUsername,
            'external_email' => $email !== '' ? $email : $this->financeDevelopmentEmail,
            'work_email' => $email !== '' ? $email : $this->financeDevelopmentEmail,
            'user_type' => 'finance_admin',
            'can_login' => 1,
            'status' => 'active',
        );
    }

    /**
     * Company logo can be stored in finance_company_settings.logo_path.
     * User photo can be stored in finance_user_settings.profile_photo_path.
     */
    protected function loadFinanceVisualContext(int $companyId, int $financeUserId): array
    {
        $data = array(
            'company_logo_path' => '',
            'profile_photo_path' => '',
            'theme_mode' => 'light',
        );

        if ($companyId <= 0) {
            return $data;
        }

        try {
            $db = Finance_Database::ci();

            if ($db->tableExists('finance_company_settings')) {
                $companySettings = $db->table('finance_company_settings')
                    ->where('company_id', $companyId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($companySettings)) {
                    $companyLogoPath = $this->normalizeFinancePublicPath((string) ($companySettings['logo_path'] ?? ''));
                    if ($this->financePublicPathExists($companyLogoPath)) {
                        $data['company_logo_path'] = $companyLogoPath;
                    }

                    $themeMode = trim((string) ($companySettings['theme_mode'] ?? 'light'));
                    if ($themeMode !== '') {
                        $data['theme_mode'] = $themeMode;
                    }
                }
            }

            if ($financeUserId > 0 && $db->tableExists('finance_user_settings')) {
                $userSettings = $db->table('finance_user_settings')
                    ->where('company_id', $companyId)
                    ->where('user_id', $financeUserId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($userSettings)) {
                    $profilePhotoPath = $this->normalizeFinancePublicPath((string) ($userSettings['profile_photo_path'] ?? ''));
                    if ($this->financePublicPathExists($profilePhotoPath)) {
                        $data['profile_photo_path'] = $profilePhotoPath;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance visual context failed: ' . $e->getMessage());
        }

        return $data;
    }

    protected function normalizeFinancePublicPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));

        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }

        $path = ltrim($path, '/');

        if (strpos($path, 'public/uploads/') === 0) {
            $path = substr($path, strlen('public/'));
        }

        if (strpos($path, 'uploads/') !== 0) {
            return '';
        }

        if (strpos($path, '..') !== false) {
            return '';
        }

        return $path;
    }

    protected function financePublicPathExists(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        $filePath = rtrim(FCPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);

        return is_file($filePath);
    }

    protected function getFinanceUserId(): int
    {
        $context = $this->getFinanceContext();
        return (int) ($context['finance_user_id'] ?? 0);
    }

    protected function getFinanceCompanyId(): int
    {
        $context = $this->getFinanceContext();
        return (int) ($context['company_id'] ?? 0);
    }

    protected function getFinanceBranchId(): ?int
    {
        $context = $this->getFinanceContext();
        return !empty($context['branch_id']) ? (int) $context['branch_id'] : null;
    }

    protected function getFinanceUsername(): string
    {
        $context = $this->getFinanceContext();
        return (string) ($context['display_name'] ?? 'Finance Admin');
    }

    protected function getFinancePermissions(): array
    {
        $context = $this->getFinanceContext();
        return is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
    }

    protected function hasFinancePermission(string $permissionKey): bool
    {
        $permissionKey = trim($permissionKey);

        if ($permissionKey === '') {
            return false;
        }

        $permissions = $this->getFinancePermissions();

        if (in_array('*', $permissions, true)) {
            return true;
        }

        foreach ($this->financePermissionVariants($permissionKey) as $variant) {
            if (in_array($variant, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    protected function canAccessFinanceModule(string $moduleKey, string $action = 'view'): bool
    {
        $moduleKey = trim($moduleKey);
        $action = trim($action);

        if ($moduleKey === '') {
            return false;
        }

        if ($this->isFinanceAdminContext() || $this->hasFinancePermission('*')) {
            return true;
        }

        foreach ($this->financeActionAliases($action) as $actionKey) {
            if ($this->hasFinancePermission($moduleKey . '.' . $actionKey)) {
                return true;
            }
        }

        return false;
    }

    protected function financeActionAliases(string $action): array
    {
        $action = trim($action);
        if ($action === '') {
            return array('view');
        }

        $aliases = array($action);

        if ($action === 'edit') {
            $aliases[] = 'update';
        } elseif ($action === 'update') {
            $aliases[] = 'edit';
        }

        return array_values(array_unique($aliases));
    }

    protected function requireFinanceRequestStatusPermission(string $status)
    {
        $status = strtolower(trim($status));

        if ($status === 'approved') {
            return $this->requireFinancePermission('requests', 'approve');
        }

        if ($status === 'rejected') {
            return $this->requireFinancePermission('requests', 'reject');
        }

        if ($status === 'completed' || $status === 'posted') {
            return $this->requireFinancePermission('requests', 'post');
        }

        if ($status === 'in_review') {
            return $this->requireFinancePermission('requests', 'edit');
        }

        return $this->requireFinancePermission('requests', 'edit');
    }

    protected function isFinanceAdminContext(): bool
    {
        $context = $this->getFinanceContext();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();

        return in_array('admin', $roleKeys, true)
            || in_array('super_admin', $roleKeys, true)
            || in_array('finance_admin', $roleKeys, true)
            || $this->hasFinancePermission('*');
    }

    /**
     * Owner/Admin-only offboarding. Finance Manager edit rights are not enough.
     */
    protected function canOffboardDirectoryEmployee(): bool
    {
        if ($this->hasFinancePermission('employee-directory.delete') || $this->hasFinancePermission('*')) {
            return true;
        }
        if ($this->isFinanceAdminContext()) {
            return true;
        }
        $context = $this->getFinanceContext();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $adminKeys = array('owner', 'admin', 'super_admin', 'finance_admin', 'company_admin', 'brand_admin');
        foreach ($roleKeys as $roleKey) {
            if (in_array($this->normalizeFinanceRoleKey((string) $roleKey), $adminKeys, true)) {
                return true;
            }
        }
        $userType = $this->normalizeFinanceRoleKey((string) ($context['user_type'] ?? ''));
        if (in_array($userType, $adminKeys, true)) {
            return true;
        }
        $erpLevel = $this->normalizeFinanceRoleKey((string) ($context['erp_access_level'] ?? $context['access_level'] ?? ''));
        if (in_array($erpLevel, array('owner', 'admin', 'super_admin'), true)) {
            return true;
        }
        $roleName = strtolower((string) ($context['role_name'] ?? ''));
        if (strpos($roleName, 'owner') !== false || preg_match('/\badmin(?:istrator)?\b/', $roleName)) {
            return true;
        }
        return false;
    }

    protected function canAccessFinancePage(string $pageKey, string $action = 'view'): bool
    {
        $pageKey = $this->normalizeFinancePageKey($pageKey);

        if ($this->isFinanceAdminContext() || $this->hasFinancePermission('*')) {
            return true;
        }

        $map = $this->getFinancePagePermissionMap();
        if (!isset($map[$pageKey])) {
            return true;
        }

        foreach ((array) $map[$pageKey] as $moduleKey) {
            if ($this->canAccessFinanceModule((string) $moduleKey, $action)) {
                return true;
            }
        }

        return false;
    }

    protected function getAccessibleFinancePages(): array
    {
        $pages = array();
        foreach (array_keys($this->getFinancePagePermissionMap()) as $pageKey) {
            if ($this->canAccessFinancePage((string) $pageKey, 'view')) {
                $pages[] = (string) $pageKey;
            }
        }

        return $pages;
    }

    protected function resolveFinanceLandingPage($requestedPage = null): string
    {
        $requestedPage = $this->normalizeFinancePageKey($requestedPage ?: $this->financeDefaultRoute);

        if ($this->canAccessFinancePage($requestedPage, 'view')) {
            return $requestedPage;
        }

        if ($this->canAccessFinancePage($this->financeDefaultRoute, 'view')) {
            return $this->financeDefaultRoute;
        }

        $accessiblePages = $this->getAccessibleFinancePages();
        return !empty($accessiblePages) ? (string) $accessiblePages[0] : $this->financeDefaultRoute;
    }

    protected function getFinancePagePermissionMap(): array
    {
        return $this->financePagePermissionMap;
    }

    protected function buildFinanceAuthQuery(array $extra = array()): string
    {
        $context = $this->getFinanceContext();

        $query = array(
            'user_id' => (int) ($context['external_user_id'] ?? 0),
            'appuser' => (string) (
                (!empty($context['email']) ? $context['email'] : null)
                ?? (!empty($context['external_email']) ? $context['external_email'] : null)
                ?? ($context['display_name'] ?? $this->financeDevelopmentUsername)
            ),
        );
        if (!empty($context['email'])) {
            $query['email'] = (string) $context['email'];
        } elseif (!empty($context['external_email'])) {
            $query['email'] = (string) $context['external_email'];
        }

        if (!empty($context['company_id'])) {
            $query['company_id'] = (int) $context['company_id'];
        }

        foreach ($extra as $key => $value) {
            if (is_string($key) && $key !== '') {
                if ($key === 'company_id' && (int) $value > 0) {
                    $query['company_id'] = (int) $value;
                    continue;
                }
                $query[$key] = $value;
            }
        }

        return http_build_query($query);
    }

    protected function requireFinancePermission(string $moduleKey, string $action = 'view')
    {
        if (!$this->canAccessFinanceModule($moduleKey, $action)) {
            if (isset($this->request) && $this->request->isAJAX()) {
                return $this->financeJsonError('Forbidden: your Finance role does not have permission for this action.', 403);
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody('Forbidden: your Finance role does not have permission for this action.');
        }

        return null;
    }

    protected function getFinanceBaseViewData(array $extra = []): array
    {
        $context = $this->getFinanceContext();
        $loginUser = $this->login_user ?? null;

        if (!$loginUser) {
            $loginUser = (object) array(
                'id' => $context['external_user_id'] ?? $this->financeDevelopmentExternalUserId,
                'email' => $context['email'] ?? $this->financeDevelopmentEmail,
                'first_name' => $context['display_name'] ?? $this->financeDevelopmentUsername,
            );
        }

        $requestedPage = $this->request ? $this->request->getGet('module') : null;
        $activeFinancePage = $this->resolveFinanceLandingPage($requestedPage);
        $authQuery = $this->buildFinanceAuthQuery();

        $viewData = array(
            'login_user' => $loginUser,
            'finance_context' => $context,
            'finance_auth_query' => $authQuery,
            'finance_entry_url' => 'finance/main?' . $authQuery,
            'finance_landing_page' => $activeFinancePage,
            'finance_accessible_pages' => $this->getAccessibleFinancePages(),
            'finance_user_id' => $context['finance_user_id'] ?? 0,
            'external_user_id' => $context['external_user_id'] ?? 0,
            'main_user_id' => $context['external_user_id'] ?? 0,
            'company_id' => $context['company_id'] ?? 0,
            'branch_id' => $context['branch_id'] ?? null,
            'company_name' => $context['company_name'] ?? 'FinCore ERP',
            'company_code' => $context['company_code'] ?? 'FC',
            'role_key' => $context['role_key'] ?? '',
            'role_name' => $context['role_name'] ?? '',
            'role_keys' => $context['role_keys'] ?? array(),
            'permissions' => $context['permissions'] ?? array(),
            'appusername' => $context['display_name'] ?? 'Finance Admin',
            'page_title' => 'FinCore Finance & Accounting',
        );

        return array_merge($viewData, $extra);
    }

    protected function normalizeFinancePageKey($page): string
    {
        $page = strtolower(trim((string) $page));
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);
        return $page ?: $this->financeDefaultRoute;
    }

    protected function getSelectedFinanceContext(): array
    {
        $context = $this->getFinanceContext();

        $companyId = (int)($this->request->getGet('company_id') ?: $this->request->getGet('brand_id') ?: $this->request->getGet('tenant_id') ?: 0);
        $branchId = (int)($this->request->getGet('branch_id') ?: 0);
        $fiscalYear = trim((string)($this->request->getGet('fiscal_year') ?: ''));

        $allowedCompanyIds = $this->getFinanceMembershipCompanyIds(
            (int) ($context['external_user_id'] ?? 0),
            (string) ($context['email'] ?? '')
        );

        if ($companyId > 0 && (empty($allowedCompanyIds) || in_array($companyId, $allowedCompanyIds, true))) {
            $context['company_id'] = $companyId;
            $context['brand_id'] = $companyId;
            $context['company_hint_id'] = $companyId;
        } elseif ($companyId > 0 && !empty($allowedCompanyIds)) {
            // Ignore unauthorized company switch (e.g. localStorage/URL forcing BluePeak).
            $companyId = (int) ($context['company_id'] ?? $allowedCompanyIds[0]);
            $context['company_id'] = $companyId;
            $context['brand_id'] = $companyId;
            $context['company_hint_id'] = $companyId;
        }

        if ($branchId > 0) {
            $context['branch_id'] = $branchId;
            $context['erp_branch_id'] = $branchId;
            $context['branch_hint_id'] = $branchId;
        } elseif ($this->request->getGet('branch_id') !== null) {
            $context['branch_id'] = 0;
            $context['branch_hint_id'] = 0;
        }

        if ($fiscalYear !== '') {
            $context['fiscal_year'] = $fiscalYear;
            $context['active_fiscal_year'] = $fiscalYear;
        }

        return $context;
    }

    /**
     * @return int[]
     */
    protected function getFinanceMembershipCompanyIds(int $externalUserId, string $email): array
    {
        if (!$this->financeBaseModel) {
            return array();
        }

        $ids = array();
        foreach ($this->financeBaseModel->getFinanceUserMemberships($externalUserId, $email) as $row) {
            $id = (int) ($row['company_id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    protected function renderFinanceShell(array $viewData = [])
    {
        return view($this->financeViewFolder . '/index', $viewData);
    }

    protected function renderFinanceIndexShell($initialModule = 'dashboard')
    {
        $loginCheck = $this->requireFinanceLogin();
        if ($loginCheck !== true) {
            return $loginCheck;
        }

        $indexViewFile = APPPATH . 'Views/finance/index.php';
        if (!is_file($indexViewFile)) {
            return $this->financeHtmlError('FinCore view file not found: ' . $indexViewFile, 500);
        }

        $context = $this->getSelectedFinanceContext();
        $model = new FinanceShellModel();
        try {
            $shell = $model->getShellData($context);
        } catch (\Throwable $e) {
            log_message('error', 'Finance shell load failed: ' . $e->getMessage());
            return $this->financeHtmlError(
                'Finance cannot start because finance_db is not reachable. ' .
                'Create/import finance_db on this server and verify FINANCE_DB_* (or main DB) credentials. ' .
                'Details: ' . $e->getMessage(),
                500
            );
        }

        $company = $shell['company'] ?? array();
        $user = $shell['user'] ?? array();

        $companyName = $this->sanitizeFinanceCompanyDisplayName((string)($company['company_name'] ?? $context['company_name'] ?? 'FinCore ERP'));
        $companyCode = (string)($company['company_code'] ?? $context['company_code'] ?? 'FC');
        $userName = (string)($context['display_name'] ?? $user['display_name'] ?? 'Finance Admin');
        $roleName = (string)($context['role_name'] ?? $user['role_name'] ?? 'Finance User');
        if (strtolower((string) ($context['role_key'] ?? '')) === 'owner') {
            $roleName = 'Owner';
        }

        $availableCompanies = $shell['available_companies'] ?? array();
        foreach ($availableCompanies as $companyIndex => $companyOption) {
            if (!is_array($companyOption)) {
                continue;
            }
            if (isset($companyOption['name'])) {
                $availableCompanies[$companyIndex]['name'] = $this->sanitizeFinanceCompanyDisplayName($companyOption['name']);
            }
        }
        $factorBrandName = $this->factorBrandDisplayName((string) ($context['factor_brand_id'] ?? ''), (int) ($company['id'] ?? 0));
        if ($factorBrandName !== '') {
            $companyName = $factorBrandName;
            $activeCompanyId = (int) ($company['id'] ?? 0);
            foreach ($availableCompanies as $companyIndex => $companyOption) {
                if (is_array($companyOption) && (int) ($companyOption['id'] ?? 0) === $activeCompanyId) {
                    $availableCompanies[$companyIndex]['name'] = $factorBrandName;
                }
            }
        }
        $factorBranchName = $this->factorBranchDisplayName((string) ($context['factor_branch_id'] ?? ''));
        if ($factorBranchName !== '' && !empty($shell['branches']) && is_array($shell['branches'])) {
            $activeBranchId = trim((string) ($shell['active_branch_id'] ?? $context['factor_branch_id'] ?? ''));
            foreach ($shell['branches'] as $branchIndex => $branchOption) {
                if (!is_array($branchOption)) {
                    continue;
                }
                $optionId = trim((string) ($branchOption['id'] ?? ''));
                if ($activeBranchId === '' || $optionId === $activeBranchId) {
                    $shell['branches'][$branchIndex]['name'] = $factorBranchName;
                    $shell['branches'][$branchIndex]['branch_name'] = $factorBranchName;
                    break;
                }
            }
        }

        $financeShellSettings = array();
        try {
            $settingsModel = new \App\Models\finance\FinanceSettingsModel();
            $financeShellSettings = $settingsModel->getShellSettings((int)($company['id'] ?? ($context['company_id'] ?? 1)));
        } catch (\Throwable $e) {
            $financeShellSettings = array();
        }

        $viewData = $this->getFinanceBaseViewData(array(
            'page_title' => 'FinCore ERP - Finance & Accounting',
            'finance_context' => array_merge($context, array(
                'company_id' => (int)($company['id'] ?? ($context['company_id'] ?? 0)),
                'branch_id' => (int)($shell['active_branch_id'] ?? ($context['branch_id'] ?? 0)),
                'fiscal_year' => (string)($shell['active_fiscal_year'] ?? ($context['fiscal_year'] ?? '')),
            )),
            'company_id' => (int)($company['id'] ?? ($context['company_id'] ?? 0)),
            'branch_id' => (int)($shell['active_branch_id'] ?? ($context['branch_id'] ?? 0)),
            'active_branch_id' => (int)($shell['active_branch_id'] ?? ($context['branch_id'] ?? 0)),
            'fiscal_years' => $shell['fiscal_years'] ?? array(),
            'active_fiscal_year' => (string)($shell['active_fiscal_year'] ?? ($context['fiscal_year'] ?? '')),
            'available_companies' => $availableCompanies,
            'branches' => $shell['branches'] ?? array(),
            'company_name' => $companyName,
            'company_code' => $companyCode,
            'company_brand' => $companyCode,
            'company_email' => (string)($company['email'] ?? ''),
            'company_phone' => (string)($company['phone'] ?? ''),
            'company_website' => '',
            'company_address' => trim((string)(($company['address_line'] ?? '') . "
" . ($company['city'] ?? '') . "
" . ($company['state'] ?? '') . "
" . ($company['country'] ?? ''))),
            'company_tax_id' => (string)(($company['gstin'] ?? '') ?: ($company['pan_no'] ?? '')),
            'company_logo' => (string)($company['logo_url'] ?? ''),
            'companyLogoPath' => (string)($company['logo_path'] ?? ''),
            'companyLogoUrl' => (string)($company['logo_url'] ?? ''),
            'user_name' => $userName,
            'user_role' => $roleName,
            'user_email' => (string)($user['work_email'] ?? $user['external_email'] ?? $context['external_email'] ?? $context['email'] ?? ''),
            'user_phone' => (string)($user['phone'] ?? ''),
            'user_initials' => $this->makeFinanceInitials($userName),
            'external_user_id' => (int)($context['external_user_id'] ?? 0),
            'main_user_id' => (int)($context['external_user_id'] ?? 0),
            'profilePhotoPath' => (string)($user['profile_photo_path'] ?? ''),
            'profilePhotoUrl' => (string)($user['profile_photo_url'] ?? ''),
            'sidebar_modules' => $shell['sidebar_modules'] ?? array(),
            'finance_recent_activity' => $shell['recent_activity'] ?? array(),
            'finance_shell_context' => $shell,
            'finance_context' => $shell,
            'finance_shell_settings' => $financeShellSettings,
            'initial_module' => $initialModule,
        ));

        return $this->renderFinanceShell($viewData);
    }

    protected function makeFinanceInitials($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'FA';
        }

        $parts = preg_split('/\s+/', $name);
        $first = strtoupper(substr((string)($parts[0] ?? 'F'), 0, 1));
        $second = strtoupper(substr((string)($parts[1] ?? ($parts[0] ?? 'A')), 0, 1));

        return $first . $second;
    }

    protected function sanitizeFinanceCompanyDisplayName($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return $name;
        }

        return trim((string) preg_replace('/\s*\(Default\)\s*$/i', '', $name));
    }

    /**
     * The finance company row may still carry a seed name. The signed-in
     * company label follows the Factor brand mapped to that company.
     *
     * @param string $factorBrandId
     * @param int $companyId
     * @return string
     */
    protected function factorBrandDisplayName($factorBrandId, $companyId)
    {
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        if ($factorBrandId === '' && $companyId > 0 && $this->financeBaseModel) {
            $factorBrandId = $this->financeBaseModel->resolveFactorBrandFromCompany((int) $companyId);
        }
        if ($factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return '';
        }
        try {
            $db = \App\Services\Factor\FactorConnection::mysqli();
            $stmt = $db->prepare('SELECT name FROM brands WHERE brand_id = ? AND status = ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $status = 'active';
            $stmt->bind_param('ss', $factorBrandId, $status);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return trim((string) ($row['name'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @param string $factorBranchId
     * @return string
     */
    protected function factorBranchDisplayName($factorBranchId)
    {
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBranchId === '' || !preg_match('/^BH[A-Z0-9]+$/', $factorBranchId)) {
            return '';
        }
        try {
            $db = \App\Services\Factor\FactorConnection::mysqli();
            $stmt = $db->prepare('SELECT branch_name FROM branches WHERE id = ? OR branch_code = ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $stmt->bind_param('ss', $factorBranchId, $factorBranchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return trim((string) ($row['branch_name'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function renderFinancePartial(string $viewFile, array $viewData = [])
    {
        $viewFile = trim((string) $viewFile);

        if ($viewFile === '') {
            return $this->financeHtmlError('Missing Finance view file.', 404);
        }

        $safeViewFile = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $viewFile);
        $safeViewFile = trim((string) $safeViewFile, '/');

        if ($safeViewFile === '' || strpos($safeViewFile, '..') !== false) {
            return $this->financeHtmlError('Invalid Finance view file.', 404);
        }

        $permissionPageKey = explode('/', $safeViewFile)[0] ?? $safeViewFile;
        if (!$this->canAccessFinancePage((string) $permissionPageKey, 'view')) {
            return $this->financeForbiddenPage((string) $permissionPageKey);
        }

        $viewPath = APPPATH . 'Views/' . $this->financePagesFolder . '/' . $safeViewFile . '.php';

        if (!is_file($viewPath)) {
            return $this->financeHtmlError('Finance page view not found: ' . $safeViewFile, 404);
        }

        return view($this->financePagesFolder . '/' . $safeViewFile, $viewData);
    }

    protected function financeJsonSuccess(array $data = [], string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function financeJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = [])
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }

    protected function financeForbiddenPage(string $pageKey)
    {
        $context = $this->getFinanceContext();
        $roleName = (string) ($context['role_name'] ?? 'your role');
        $pageLabel = ucwords(str_replace('-', ' ', $this->normalizeFinancePageKey($pageKey)));

        return $this->response
            ->setStatusCode(403)
            ->setBody(
                "<div style='margin:18px;padding:18px;border:1px solid #fde68a;border-radius:16px;background:#fffbeb;color:#92400e;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                '<h3 style="margin:0 0 8px;font-size:18px;color:#78350f;">Page not available for this role</h3>' .
                '<p style="margin:0;line-height:1.6;">' . htmlspecialchars($pageLabel, ENT_QUOTES, 'UTF-8') . ' is not enabled for ' . htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') . '.</p>' .
                '</div>'
            );
    }

    protected function financeHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<div style='margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</div>'
            );
    }

    protected function financeHtmlException(string $message, \Throwable $e, int $statusCode = 500)
    {
        if ($this->financeDevelopmentMode) {
            $message .= "\n\n" . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine();
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<pre style='white-space:pre-wrap;margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</pre>'
            );
    }

    private function financeAccessDeniedPage(array $context)
    {
        $externalUserId = (int) ($context['external_user_id'] ?? $this->getMainWebsiteUserId());
        $displayName = trim((string) ($context['display_name'] ?? ''));
        $message = trim((string) ($context['access_message'] ?? ''));
        $denialReason = trim((string) ($context['denial_reason'] ?? ''));
        if ($message === '') {
            $message = 'Finance access denied. Your account is not mapped to Finance or no Finance role has been assigned yet.';
        }

        $identityLine = $displayName !== ''
            ? htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') . ' (factor user #' . $externalUserId . ')'
            : 'factor user #' . $externalUserId;
        $factorBrand = htmlspecialchars((string) ($context['factor_brand_id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $factorBranch = htmlspecialchars((string) ($context['factor_branch_id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $stage = htmlspecialchars((string) ($context['authorization_stage'] ?? ''), ENT_QUOTES, 'UTF-8');
        $corr = htmlspecialchars((string) ($context['correlation_id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $reasonHtml = $denialReason !== ''
            ? '<p style="margin:0 0 12px;"><strong>Reason:</strong> <code>' . htmlspecialchars($denialReason, ENT_QUOTES, 'UTF-8') . '</code></p>'
            : '';

        return $this->response
            ->setStatusCode(403)
            ->setBody(
                "<section style='max-width:760px;margin:48px auto;padding:24px;border:1px solid #fecaca;border-radius:18px;background:#fff7f7;color:#7f1d1d;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                '<h2 style="margin:0 0 10px;font-size:22px;">Finance access denied</h2>' .
                $reasonHtml .
                '<p style="margin:0 0 12px;line-height:1.6;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>' .
                '<code style="display:block;background:#fff;padding:12px;border-radius:12px;color:#991b1b;">' . $identityLine .
                ($factorBrand !== '' ? '<br>brand ' . $factorBrand : '') .
                ($factorBranch !== '' ? '<br>branch ' . $factorBranch : '') .
                ($stage !== '' ? '<br>stage ' . $stage : '') .
                ($corr !== '' ? '<br>correlation ' . $corr : '') .
                '</code>' .
                '<p style="margin:12px 0 0;line-height:1.6;">Ask a Finance administrator to verify Factor membership, Factor finance grant (user_module_access), and Finance employee mapping for the selected brand/branch.</p>' .
                '</section>'
            );
    }

    protected function factorCodeFromRequest(array $keys): string
    {
        $value = $this->stringFromRequest($keys);
        if ($value === '') {
            return '';
        }
        // Accept Factor brand/branch codes; reject pure integers (those are local operational ids).
        if (preg_match('/^[0-9]+$/', $value)) {
            return '';
        }
        return strtoupper($value);
    }

    protected function loadFactorIdentityProfile(int $externalUserId, string $email = ''): array
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return array();
        }

        try {
            $api = new \App\Services\finance\FinanceMainUserApiService();
            $result = null;

            if ($externalUserId > 0) {
                $result = $api->userById($externalUserId);
            }

            if ((empty($result['success']) || empty($result['user'])) && trim($email) !== '') {
                $search = $api->users(1, 5, $email, 'active');
                if (!empty($search['success']) && is_array($search['data']['users'] ?? null)) {
                    foreach ($search['data']['users'] as $candidate) {
                        if (!is_array($candidate)) {
                            continue;
                        }
                        $candidateEmail = strtolower(trim((string) ($candidate['email'] ?? '')));
                        if ($candidateEmail === strtolower(trim($email))) {
                            $result = array('success' => true, 'user' => $candidate);
                            break;
                        }
                    }
                }
            }

            if (empty($result['success']) || empty($result['user']) || !is_array($result['user'])) {
                return array();
            }

            $row = $result['user'];
            $fullName = trim((string) ($row['full_name'] ?? ''));
            if ($fullName === '') {
                $fullName = trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
            }

            return array(
                'external_user_id' => (int) ($row['id'] ?? $externalUserId),
                'display_name' => $fullName !== '' ? $fullName : 'Finance User',
                'email' => (string) ($row['email'] ?? $email),
                'phone' => (string) ($row['phone'] ?? ''),
                'job_title' => (string) ($row['job_title'] ?? ''),
                'factor_role_title' => (string) ($row['role_title'] ?? ''),
                'factor_user_type' => (string) ($row['user_type'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
                'image' => (string) ($row['image'] ?? ''),
                'source' => 'universal_main_user_api',
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance factor identity lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function mergeFactorProfileIntoFinanceUser(array $user, array $factorProfile, string $bridgeName, string $bridgeEmail): array
    {
        if (empty($user)) {
            // Do not invent a login-denied finance row from Factor alone.
            return $user;
        }

        if (!empty($factorProfile['display_name'])) {
            $user['display_name'] = (string) $factorProfile['display_name'];
        }
        if (!empty($factorProfile['email'])) {
            $user['external_email'] = (string) $factorProfile['email'];
            $user['work_email'] = (string) $factorProfile['email'];
        }
        if (!empty($factorProfile['phone'])) {
            $user['phone'] = (string) $factorProfile['phone'];
        }
        if (!empty($factorProfile['factor_role_title'])) {
            $user['role_title'] = (string) $factorProfile['factor_role_title'];
        }
        if (!empty($factorProfile['factor_user_type'])) {
            $user['factor_role_hint'] = (string) $factorProfile['factor_user_type'];
        }
        if (!empty($factorProfile['image'])) {
            $user['profile_photo_path'] = (string) $factorProfile['image'];
        }

        return $user;
    }

    protected function buildFinanceAccessDeniedMessage(array $user, array $roles, array $permissions, int $externalUserId): string
    {
        if ($externalUserId <= 0) {
            return 'Finance access denied. A valid main website user_id is required in the Finance entry link.';
        }

        if (empty($user) || (int) ($user['finance_user_id'] ?? 0) <= 0) {
            return 'Finance access denied. Your factor account is recognized, but you are not mapped in finance_users yet.';
        }

        if (empty($roles) && empty($permissions)) {
            return 'Finance access denied. Your profile exists in Finance, but no Finance role or permission has been assigned yet.';
        }

        if ((int) ($user['can_login'] ?? 0) !== 1 || (string) ($user['status'] ?? 'active') !== 'active') {
            return 'Finance access denied. Your Finance user record is inactive or login is disabled.';
        }

        return 'Finance access denied.';
    }

    private function positiveIntFromRequest(array $keys): int
    {
        if (!$this->request) {
            return 0;
        }

        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }

            if ($value !== null && $value !== '') {
                $intValue = filter_var($value, FILTER_VALIDATE_INT);
                if ($intValue !== false && (int) $intValue > 0) {
                    return (int) $intValue;
                }
            }
        }

        return 0;
    }

    private function stringFromRequest(array $keys): string
    {
        if (!$this->request) {
            return '';
        }

        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }

            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }



    public function postingRequestsStatus()
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $db = \Config\Finance_Database::ci();
        $engine = new \App\Services\finance\FinancePostingRequestEngine($db);
        $result = $engine->status($companyId);
        return $this->financeWorkflowJson(!empty($result['success']), (string)($result['message'] ?? 'Posting request status loaded.'), $result, empty($result['success']) ? 500 : 200);
    }

    public function postingRequestsList()
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $db = \Config\Finance_Database::ci();
        $engine = new \App\Services\finance\FinancePostingRequestEngine($db);

        $filters = array('limit' => 200);
        $status = strtolower(trim((string)$this->request->getGet('status')));
        if ($status !== '' && $status !== 'all') { $filters['status'] = $status; }
        $source = strtolower(trim((string)$this->request->getGet('source_module')));
        if ($source !== '' && $source !== 'all') { $filters['source_module'] = $source; }

        $period = strtolower(trim((string)$this->request->getGet('period')));
        $dates = $this->financeWorkflowPeriodDates($period);
        if (!empty($dates['date_from'])) { $filters['date_from'] = $dates['date_from']; }
        if (!empty($dates['date_to'])) { $filters['date_to'] = $dates['date_to']; }

        try {
            $list = $engine->listRequests($companyId, $filters);
            if (empty($list['success'])) {
                return $this->financeWorkflowJson(false, (string)($list['message'] ?? 'Unable to load posting requests.'), $list, 500);
            }

            $rows = isset($list['rows']) && is_array($list['rows']) ? $list['rows'] : array();
            $search = strtolower(trim((string)$this->request->getGet('search')));
            if ($search !== '') {
                $rows = array_values(array_filter($rows, function ($row) use ($search) {
                    $haystack = strtolower(implode(' ', array(
                        (string)($row['source_ref_no'] ?? ''),
                        (string)($row['source_module'] ?? ''),
                        (string)($row['event_type'] ?? ''),
                        (string)($row['party_name'] ?? ''),
                        (string)($row['voucher_no'] ?? ''),
                    )));
                    return strpos($haystack, $search) !== false;
                }));
            }

            $summaryResult = $engine->status($companyId);
            $summary = isset($summaryResult['summary']) && is_array($summaryResult['summary']) ? $summaryResult['summary'] : array();

            return $this->financeWorkflowJson(true, 'Finance posting requests loaded.', array(
                'rows' => $rows,
                'summary' => $summary,
            ));
        } catch (\Throwable $e) {
            return $this->financeWorkflowJson(false, 'Unable to load posting requests: ' . $e->getMessage(), array(), 500);
        }
    }

    public function postingRequestShow($id)
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $db = \Config\Finance_Database::ci();
        $row = $db->table('finance_module_posting_requests')->where('id', (int)$id)->where('company_id', $companyId)->get()->getRowArray();
        if (!$row) {
            return $this->financeWorkflowJson(false, 'Finance posting request not found.', array(), 404);
        }
        $payload = $this->financeWorkflowDecodeJson((string)($row['payload_json'] ?? ''));
        return $this->financeWorkflowJson(true, 'Finance posting request loaded.', array('row' => $row, 'payload' => $payload));
    }

    public function approvePostingRequest($id)
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $engine = new \App\Services\finance\FinancePostingRequestEngine(\Config\Finance_Database::ci());
        $result = $engine->approveRequest($companyId, (int)$id, $userId > 0 ? $userId : null);
        return $this->financeWorkflowJson(!empty($result['success']), (string)($result['message'] ?? 'Posting request approved.'), $result, empty($result['success']) ? 400 : 200);
    }

    public function rejectPostingRequest($id)
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $body = $this->financeWorkflowJsonBody();
        $reason = (string)($body['reason'] ?? $body['message'] ?? 'Rejected from Finance.');
        $engine = new \App\Services\finance\FinancePostingRequestEngine(\Config\Finance_Database::ci());
        $result = $engine->rejectRequest($companyId, (int)$id, $userId > 0 ? $userId : null, $reason);
        return $this->financeWorkflowJson(!empty($result['success']), (string)($result['message'] ?? 'Posting request rejected.'), $result, empty($result['success']) ? 400 : 200);
    }

    public function postPostingRequest($id)
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $engine = new \App\Services\finance\FinancePostingRequestEngine(\Config\Finance_Database::ci());
        $result = $engine->postRequest($companyId, (int)$id, $userId > 0 ? $userId : null);
        return $this->financeWorkflowJson(!empty($result['success']), (string)($result['message'] ?? 'Posting request posted.'), $result, empty($result['success']) ? 400 : 200);
    }

    public function approveAndPostPostingRequest($id)
    {
        $context = $this->getFinanceContext();
        $companyId = (int)($context['company_id'] ?? 1);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $engine = new \App\Services\finance\FinancePostingRequestEngine(\Config\Finance_Database::ci());
        $approve = $engine->approveRequest($companyId, (int)$id, $userId > 0 ? $userId : null);
        if (empty($approve['success'])) {
            return $this->financeWorkflowJson(false, (string)($approve['message'] ?? 'Unable to approve posting request.'), $approve, 400);
        }
        $post = $engine->postRequest($companyId, (int)$id, $userId > 0 ? $userId : null);
        return $this->financeWorkflowJson(!empty($post['success']), (string)($post['message'] ?? 'Posting request approved and posted.'), array('approve' => $approve, 'post' => $post), empty($post['success']) ? 400 : 200);
    }

    public function bankPaymentRequestsList()
    {
        $guard = $this->guardBankPaymentRequests('view');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        $status = strtolower(trim((string)$this->request->getGet('status')));
        $builder = $db->table('finance_bank_payment_requests')->where('company_id', $companyId)->orderBy('id', 'DESC');
        if ($status !== '' && $status !== 'all') { $builder->where('status', $status); }
        $rows = $builder->limit(150)->get()->getResultArray();
        $summaryRows = $db->table('finance_bank_payment_requests')->select('status, COUNT(*) AS count_rows')->where('company_id', $companyId)->groupBy('status')->get()->getResultArray();
        $summary = array('total' => 0, 'draft' => 0, 'ready' => 0, 'sent_to_bank' => 0, 'paid' => 0, 'failed' => 0, 'cancelled' => 0);
        foreach ($summaryRows as $row) {
            $key = strtolower((string)($row['status'] ?? ''));
            $count = (int)($row['count_rows'] ?? 0);
            if (!isset($summary[$key])) { $summary[$key] = 0; }
            $summary[$key] += $count;
            $summary['total'] += $count;
        }
        return $this->financeWorkflowJson(true, 'Bank payment requests loaded.', array('rows' => $rows, 'summary' => $summary));
    }

    public function bankPaymentRequestShow($id)
    {
        $guard = $this->guardBankPaymentRequests('view');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        $row = $db->table('finance_bank_payment_requests')->where('id', (int)$id)->where('company_id', $companyId)->get()->getRowArray();
        if (!$row) { return $this->financeWorkflowJson(false, 'Bank payment request not found.', array(), 404); }
        return $this->financeWorkflowJson(true, 'Bank payment request loaded.', array('row' => $row));
    }

    public function createBankPaymentFromPosting($requestId)
    {
        $guard = $this->guardBankPaymentRequests('edit');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $result = $this->buildBankPaymentFromPosting($companyId, (int)$requestId, $userId, false);
        if (empty($result['success'])) {
            return $this->financeWorkflowJson(false, (string)($result['message'] ?? 'Unable to create bank payment.'), isset($result['data']) && is_array($result['data']) ? $result['data'] : array(), (int)($result['http_status'] ?? 400));
        }
        return $this->financeWorkflowJson(true, (string)($result['message'] ?? 'Bank payment request created.'), array('row' => $result['row'], 'duplicate' => !empty($result['duplicate'])));
    }

    protected function tryAutoCreateBankPaymentFromPosting($companyId, $requestId, $userId)
    {
        $result = $this->buildBankPaymentFromPosting((int)$companyId, (int)$requestId, (int)$userId, true);
        if (empty($result['success'])) {
            return null;
        }
        return array(
            'created' => empty($result['duplicate']),
            'duplicate' => !empty($result['duplicate']),
            'row' => isset($result['row']) ? $result['row'] : null,
        );
    }

    protected function buildBankPaymentFromPosting($companyId, $requestId, $userId, $autoMode = false)
    {
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        $posting = $db->table('finance_module_posting_requests')->where('id', (int)$requestId)->where('company_id', (int)$companyId)->get()->getRowArray();
        if (!$posting) {
            return array('success' => false, 'message' => 'Finance posting request not found.', 'http_status' => 404);
        }
        $status = strtolower((string)($posting['status'] ?? ''));
        if ($status !== 'approved') {
            return array('success' => false, 'message' => 'Approve the posting request before creating bank payment.', 'http_status' => 400, 'data' => array('current_status' => $status));
        }
        if (!$this->financeWorkflowIsPayablePostingEvent((string)($posting['event_type'] ?? ''))) {
            return array('success' => false, 'message' => 'This posting request does not require bank payment.', 'http_status' => 400);
        }
        $existing = $db->table('finance_bank_payment_requests')->where('posting_request_id', (int)$requestId)->where('status !=', 'cancelled')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($existing) {
            return array('success' => true, 'message' => 'Bank payment request already exists.', 'duplicate' => true, 'row' => $existing);
        }
        $payload = $this->financeWorkflowDecodeJson((string)($posting['payload_json'] ?? ''));
        $callbackMeta = $this->financeWorkflowExtractCallbackMeta($db, (int)$companyId, (string)($posting['source_module'] ?? 'finance'), (string)($posting['source_ref_no'] ?? ''), $payload, (int)$requestId);
        $now = date('Y-m-d H:i:s');
        $amount = round((float)($posting['total_amount'] ?? 0), 2);
        if ($amount <= 0) {
            $amount = round((float)($posting['amount'] ?? 0) + (float)($posting['tax_amount'] ?? 0), 2);
        }
        $beneficiaryName = (string)($posting['party_name'] ?? '');
        if ($beneficiaryName === '' && !empty($payload['beneficiary_name'])) {
            $beneficiaryName = (string)$payload['beneficiary_name'];
        }
        $insert = array(
            'company_id' => (int)$companyId,
            'branch_id' => isset($posting['branch_id']) && $posting['branch_id'] !== '' ? (int)$posting['branch_id'] : null,
            'posting_request_id' => (int)$requestId,
            'payment_request_no' => $this->financeWorkflowGenerateBankPaymentNo($db, $companyId),
            'source_module' => (string)($posting['source_module'] ?? 'finance'),
            'source_ref_no' => (string)($posting['source_ref_no'] ?? ('POSTREQ-' . (int)$requestId)),
            'event_type' => (string)($posting['event_type'] ?? ''),
            'payee_type' => (string)($posting['party_type'] ?? 'vendor'),
            'payee_id' => isset($posting['party_id']) && $posting['party_id'] !== '' ? (int)$posting['party_id'] : null,
            'payee_name' => $beneficiaryName !== '' ? $beneficiaryName : 'Payee',
            'amount' => $amount,
            'payment_mode' => (string)($payload['payment_mode'] ?? 'NEFT'),
            'pay_from_account' => (string)($payload['pay_from_account'] ?? $payload['bank_account_ref'] ?? 'Main Bank Account'),
            'beneficiary_account_no' => (string)($payload['beneficiary_account_no'] ?? $payload['account_no'] ?? ''),
            'beneficiary_ifsc' => (string)($payload['beneficiary_ifsc'] ?? $payload['ifsc'] ?? ''),
            'beneficiary_upi' => (string)($payload['beneficiary_upi'] ?? $payload['upi_id'] ?? ''),
            'payment_date' => date('Y-m-d'),
            'due_date' => !empty($payload['due_date']) ? (string)$payload['due_date'] : (string)($posting['event_date'] ?? date('Y-m-d')),
            'status' => 'ready',
            'callback_reference' => $callbackMeta['callback_reference'],
            'callback_url' => $callbackMeta['callback_url'],
            'remarks' => ($autoMode ? 'Auto-created' : 'Created') . ' from Finance posting request #' . (int)$requestId,
            'payload_json' => json_encode(array('posting_request' => $posting, 'source_payload' => $payload)),
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $fields = $db->getFieldNames('finance_bank_payment_requests');
        $filtered = array();
        foreach ($insert as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }
        $ok = $db->table('finance_bank_payment_requests')->insert($filtered);
        if ($ok === false || $db->error()['code']) {
            $error = $db->error();
            return array('success' => false, 'message' => 'Bank payment request create failed. MySQL #' . $error['code'] . ': ' . $error['message'], 'http_status' => 500);
        }
        $id = (int)$db->insertID();
        $row = $db->table('finance_bank_payment_requests')->where('id', $id)->get()->getRowArray();
        return array('success' => true, 'message' => 'Bank payment request created and moved to Banking & Cash queue.', 'row' => $row);
    }

    public function createBankPaymentFromFinanceRequest($requestId)
    {
        $guard = $this->guardBankPaymentRequests('edit');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        if (!$db->tableExists('finance_requests')) {
            return $this->financeWorkflowJson(false, 'Finance requests table is missing.', array(), 404);
        }
        $request = $db->table('finance_requests')->where('id', (int)$requestId)->where('company_id', $companyId)->get()->getRowArray();
        if (!$request) { return $this->financeWorkflowJson(false, 'Finance request not found.', array(), 404); }
        $scope = strtolower((string)($request['request_scope'] ?? ''));
        $bankRequired = (int)($request['bank_required'] ?? 0) === 1;
        $status = strtolower((string)($request['status'] ?? ''));
        if ($scope !== 'external' || !$bankRequired) {
            return $this->financeWorkflowJson(false, 'This finance request does not require a bank payment.', array(), 400);
        }
        if (!in_array($status, array('approved', 'completed'), true)) {
            return $this->financeWorkflowJson(false, 'Approve the finance request before creating bank payment.', array('current_status' => $status), 400);
        }
        $sourceRef = (string)($request['request_code'] ?? ('FINREQ-' . (int)$requestId));
        $existing = $db->table('finance_bank_payment_requests')
            ->where('company_id', $companyId)
            ->where('source_module', (string)($request['source_module'] ?? 'finance'))
            ->where('source_ref_no', $sourceRef)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();
        if ($existing) {
            $this->financeWorkflowSafeUpdateFinanceRequestBankStatus($db, (int)$requestId, (string)($existing['status'] ?? 'ready'));
            return $this->financeWorkflowJson(true, 'Bank payment request already exists.', array('row' => $existing, 'duplicate' => true));
        }
        $now = date('Y-m-d H:i:s');
        $amount = round((float)($request['amount'] ?? 0), 2);
        $requestPayload = $this->financeWorkflowDecodeJson((string)($request['payload_json'] ?? ''));
        $callbackMeta = $this->financeWorkflowExtractCallbackMeta($db, $companyId, (string)($request['source_module'] ?? 'finance'), $sourceRef, $requestPayload);
        $insert = array(
            'company_id' => $companyId,
            'branch_id' => isset($request['branch_id']) && $request['branch_id'] !== '' ? (int)$request['branch_id'] : null,
            'posting_request_id' => null,
            'finance_request_id' => (int)$requestId,
            'payment_request_no' => $this->financeWorkflowGenerateBankPaymentNo($db, $companyId),
            'source_module' => (string)($request['source_module'] ?? 'finance'),
            'source_ref_no' => $sourceRef,
            'event_type' => (string)($request['request_type'] ?? 'bank_payment'),
            'payee_type' => (string)($request['reference_type'] ?? 'payee'),
            'payee_id' => null,
            'payee_name' => (string)($request['beneficiary_name'] ?? $request['title'] ?? 'Payee'),
            'amount' => $amount,
            'payment_mode' => 'NEFT',
            'pay_from_account' => (string)($request['bank_account_ref'] ?? 'Main Bank Account'),
            'beneficiary_account_no' => '',
            'beneficiary_ifsc' => '',
            'beneficiary_upi' => '',
            'payment_date' => date('Y-m-d'),
            'due_date' => !empty($request['due_date']) ? (string)$request['due_date'] : date('Y-m-d'),
            'status' => 'ready',
            'callback_reference' => $callbackMeta['callback_reference'],
            'callback_url' => $callbackMeta['callback_url'],
            'remarks' => 'Created from Finance external/bank request #' . (int)$requestId,
            'payload_json' => json_encode(array('finance_request' => $request)),
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $fields = $db->getFieldNames('finance_bank_payment_requests');
        $filtered = array();
        foreach ($insert as $key => $value) { if (in_array($key, $fields, true)) { $filtered[$key] = $value; } }
        $ok = $db->table('finance_bank_payment_requests')->insert($filtered);
        if ($ok === false || $db->error()['code']) {
            $error = $db->error();
            return $this->financeWorkflowJson(false, 'Bank payment request create failed. MySQL #' . $error['code'] . ': ' . $error['message'], array(), 500);
        }
        $id = (int)$db->insertID();
        $row = $db->table('finance_bank_payment_requests')->where('id', $id)->get()->getRowArray();
        $this->financeWorkflowSafeUpdateFinanceRequestBankStatus($db, (int)$requestId, 'ready');
        return $this->financeWorkflowJson(true, 'Bank payment request created and moved to Banking & Cash queue.', array('row' => $row));
    }

    protected function tryAutoCreateBankPaymentFromFinanceRequest($companyId, $requestId, $userId)
    {
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        if (!$db->tableExists('finance_requests')) {
            return null;
        }
        $request = $db->table('finance_requests')->where('id', (int)$requestId)->where('company_id', (int)$companyId)->get()->getRowArray();
        if (!$request) {
            return null;
        }
        $scope = strtolower((string)($request['request_scope'] ?? ''));
        $bankRequired = (int)($request['bank_required'] ?? 0) === 1;
        $status = strtolower((string)($request['status'] ?? ''));
        $requestType = strtolower(trim((string) ($request['request_type'] ?? '')));
        $isApproveOnly = (
            $requestType === 'procurement_finance_approval'
            || strpos($requestType, 'finance_approval') !== false
            || strpos($requestType, 'purchase_approval') !== false
        );
        // Signal callers not to fall back to voucher-type bank queue heuristics.
        if ($isApproveOnly || !$bankRequired || $scope !== 'external') {
            return array(
                'created' => false,
                'duplicate' => false,
                'skipped' => true,
                'bank_not_required' => true,
                'reason' => $isApproveOnly
                    ? 'Approve-only finance request — bank payment not required.'
                    : 'Finance request does not require bank payment.',
            );
        }
        if (!in_array($status, array('approved', 'completed'), true)) {
            return null;
        }
        $sourceRef = (string)($request['request_code'] ?? ('FINREQ-' . (int)$requestId));
        $existing = $db->table('finance_bank_payment_requests')
            ->where('company_id', (int)$companyId)
            ->where('source_module', (string)($request['source_module'] ?? 'finance'))
            ->where('source_ref_no', $sourceRef)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();
        if ($existing) {
            return array('created' => false, 'duplicate' => true, 'row' => $existing);
        }
        $now = date('Y-m-d H:i:s');
        $amount = round((float)($request['amount'] ?? 0), 2);
        $requestPayload = $this->financeWorkflowDecodeJson((string)($request['payload_json'] ?? ''));
        $callbackMeta = $this->financeWorkflowExtractCallbackMeta($db, $companyId, (string)($request['source_module'] ?? 'finance'), $sourceRef, $requestPayload);
        $insert = array(
            'company_id' => (int)$companyId,
            'branch_id' => isset($request['branch_id']) && $request['branch_id'] !== '' ? (int)$request['branch_id'] : null,
            'posting_request_id' => null,
            'finance_request_id' => (int)$requestId,
            'payment_request_no' => $this->financeWorkflowGenerateBankPaymentNo($db, $companyId),
            'source_module' => (string)($request['source_module'] ?? 'finance'),
            'source_ref_no' => $sourceRef,
            'event_type' => (string)($request['request_type'] ?? 'bank_payment'),
            'payee_type' => (string)($request['reference_type'] ?? 'payee'),
            'payee_id' => null,
            'payee_name' => (string)($request['beneficiary_name'] ?? $request['title'] ?? 'Payee'),
            'amount' => $amount,
            'payment_mode' => 'NEFT',
            'pay_from_account' => (string)($request['bank_account_ref'] ?? 'Main Bank Account'),
            'payment_date' => date('Y-m-d'),
            'due_date' => !empty($request['due_date']) ? (string)$request['due_date'] : date('Y-m-d'),
            'status' => 'ready',
            'callback_reference' => $callbackMeta['callback_reference'],
            'callback_url' => $callbackMeta['callback_url'],
            'remarks' => 'Auto-created from approved Finance request #' . (int)$requestId,
            'payload_json' => json_encode(array('finance_request' => $request)),
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $fields = $db->getFieldNames('finance_bank_payment_requests');
        $filtered = array();
        foreach ($insert as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }
        $ok = $db->table('finance_bank_payment_requests')->insert($filtered);
        if ($ok === false || $db->error()['code']) {
            return null;
        }
        $newId = (int)$db->insertID();
        $row = $db->table('finance_bank_payment_requests')->where('id', $newId)->get()->getRowArray();
        $this->financeWorkflowSafeUpdateFinanceRequestBankStatus($db, (int)$requestId, 'ready');
        return array('created' => true, 'duplicate' => false, 'row' => $row);
    }

    private function financeWorkflowSafeUpdateFinanceRequestBankStatus($db, $requestId, $status)
    {
        try {
            if ($db->tableExists('finance_requests')) {
                $fields = $db->getFieldNames('finance_requests');
                $update = array('updated_at' => date('Y-m-d H:i:s'));
                if (in_array('bank_payment_status', $fields, true)) { $update['bank_payment_status'] = $status; }
                $db->table('finance_requests')->where('id', (int)$requestId)->update($update);
            }
        } catch (\Throwable $e) {
        }
    }

    public function updateBankPaymentRequestStatus($id)
    {
        $guard = $this->guardBankPaymentRequests('edit');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $body = $this->financeWorkflowJsonBody();
        $newStatus = strtolower(trim((string)($body['status'] ?? '')));
        $result = $this->applyBankPaymentStatusChange((int)$id, $companyId, $userId, $newStatus, $body);
        if (empty($result['success'])) {
            return $this->financeWorkflowJson(false, (string)($result['message'] ?? 'Bank payment status update failed.'), isset($result['data']) ? $result['data'] : array(), (int)($result['http_status'] ?? 400));
        }
        return $this->financeWorkflowJson(true, (string)($result['message'] ?? 'Bank payment request updated.'), isset($result['data']) ? $result['data'] : array());
    }

    public function bulkUpdateBankPaymentRequestStatus()
    {
        $guard = $this->guardBankPaymentRequests('edit');
        if ($guard !== null) {
            return $guard;
        }

        $context = $this->getFinanceContext();
        $companyId = $this->resolveWorkflowCompanyId($context);
        $userId = (int)($context['external_user_id'] ?? $context['finance_user_id'] ?? 0);
        $body = $this->financeWorkflowJsonBody();
        $ids = isset($body['ids']) && is_array($body['ids']) ? $body['ids'] : array();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($id) { return $id > 0; })));
        if (empty($ids)) {
            return $this->financeWorkflowJson(false, 'Select at least one bank payment request.', array(), 400);
        }
        $newStatus = strtolower(trim((string)($body['status'] ?? '')));
        $allowed = array('sent_to_bank', 'paid');
        if (!in_array($newStatus, $allowed, true)) {
            return $this->financeWorkflowJson(false, 'Bulk update supports sent_to_bank or paid only.', array('allowed' => $allowed), 400);
        }

        $results = array();
        $succeeded = 0;
        $failed = 0;
        foreach ($ids as $id) {
            $result = $this->applyBankPaymentStatusChange((int)$id, $companyId, $userId, $newStatus, $body);
            $results[] = array(
                'id' => (int)$id,
                'success' => !empty($result['success']),
                'message' => (string)($result['message'] ?? ''),
                'row' => isset($result['data']['row']) ? $result['data']['row'] : null,
                'callback' => isset($result['data']['callback']) ? $result['data']['callback'] : null,
            );
            if (!empty($result['success'])) {
                $succeeded++;
            } else {
                $failed++;
            }
        }

        return $this->financeWorkflowJson(true, 'Bulk bank payment update completed.', array(
            'summary' => array(
                'requested' => count($ids),
                'succeeded' => $succeeded,
                'failed' => $failed,
                'status' => $newStatus,
            ),
            'results' => $results,
        ));
    }

    protected function applyBankPaymentStatusChange($id, $companyId, $userId, $newStatus, array $body)
    {
        $db = \Config\Finance_Database::ci();
        $this->ensureBankPaymentTable($db);
        $allowed = array('ready', 'sent_to_bank', 'paid', 'failed', 'cancelled');
        if (!in_array($newStatus, $allowed, true)) {
            return array('success' => false, 'message' => 'Invalid bank payment status.', 'http_status' => 400, 'data' => array('allowed' => $allowed));
        }
        $row = $db->table('finance_bank_payment_requests')->where('id', (int)$id)->where('company_id', (int)$companyId)->get()->getRowArray();
        if (!$row) {
            return array('success' => false, 'message' => 'Bank payment request not found.', 'http_status' => 404);
        }
        if (strtolower((string)$row['status']) === 'paid') {
            // Already-paid rows can be re-synced safely. This repairs Finance rows
            // that were paid before the ERP Universal response callback completed.
            $callbackResult = $this->financeWorkflowNotifyBankPaymentCallback($row);
            return array(
                'success' => true,
                'message' => 'Bank payment request is already paid. ERP/receipt sync attempted.',
                'data' => array('row' => $row, 'callback' => $callbackResult)
            );
        }
        $update = array('status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s'));
        $autoEmployeeBankMode = !empty($body['use_employee_bank_details']) || !empty($body['auto_pay_from_source_request']);
        $autoPayrollBatchRef = '';
        if ($newStatus === 'paid' && $this->financeWorkflowIsHrmsPayrollPayment($row) && empty($body['bank_reference_no'])) {
            $autoPayrollBatchRef = $this->financeWorkflowGeneratePayrollBatchReference($row);
            $body['bank_reference_no'] = $autoPayrollBatchRef;
            $autoEmployeeBankMode = true;
        }
        if (!empty($body['bank_reference_no'])) { $update['bank_reference_no'] = (string)$body['bank_reference_no']; }
        if (!empty($body['remarks'])) { $update['remarks'] = (string)$body['remarks']; }
        if ($autoEmployeeBankMode && $this->financeWorkflowIsHrmsPayrollPayment($row)) {
            $update['remarks'] = trim((string)($update['remarks'] ?? '') . ' Processed as HRMS salary batch using employee-wise bank details from ERP request.');
        }
        if ($newStatus === 'sent_to_bank') { $update['sent_to_bank_at'] = date('Y-m-d H:i:s'); }
        if ($newStatus === 'failed') { $update['failed_at'] = date('Y-m-d H:i:s'); $update['failure_reason'] = (string)($body['failure_reason'] ?? $body['remarks'] ?? 'Bank payment failed.'); }
        if ($newStatus === 'paid') {
            $paymentRow = $row;
            if (!empty($body['bank_reference_no'])) { $paymentRow['bank_reference_no'] = (string)$body['bank_reference_no']; }
            if ($autoEmployeeBankMode && $this->financeWorkflowIsHrmsPayrollPayment($row)) {
                $paymentRow['uses_employee_bank_details'] = true;
                $paymentRow['bank_batch_reference'] = (string)($body['bank_reference_no'] ?? $autoPayrollBatchRef);
            }
            $voucherResult = $this->financeWorkflowPostBankPaymentVoucher($db, $paymentRow, $userId);
            if (empty($voucherResult['success'])) {
                return array('success' => false, 'message' => (string)($voucherResult['message'] ?? 'Unable to post payment voucher.'), 'http_status' => 500, 'data' => array('accounting_result' => $voucherResult));
            }
            $update['paid_at'] = date('Y-m-d H:i:s');
            $update['voucher_id'] = isset($voucherResult['voucher_id']) ? (int)$voucherResult['voucher_id'] : null;
            $update['voucher_no'] = isset($voucherResult['voucher_no']) ? (string)$voucherResult['voucher_no'] : null;
        }
        $fields = $db->getFieldNames('finance_bank_payment_requests');
        $filtered = array();
        foreach ($update as $key => $value) { if (in_array($key, $fields, true)) { $filtered[$key] = $value; } }
        $ok = $db->table('finance_bank_payment_requests')->where('id', (int)$id)->where('company_id', (int)$companyId)->update($filtered);
        if ($ok === false || $db->error()['code']) {
            $error = $db->error();
            return array('success' => false, 'message' => 'Bank payment status update failed. MySQL #' . $error['code'] . ': ' . $error['message'], 'http_status' => 500);
        }
        $fresh = $db->table('finance_bank_payment_requests')->where('id', (int)$id)->get()->getRowArray();
        $callbackResult = null;
        if ($newStatus === 'paid') {
            $callbackResult = $this->financeWorkflowNotifyBankPaymentCallback($fresh);
        }
        return array(
            'success' => true,
            'message' => $newStatus === 'paid' ? 'Bank payment marked paid and voucher posted.' : 'Bank payment request updated.',
            'data' => array('row' => $fresh, 'callback' => $callbackResult),
        );
    }

    protected function financeWorkflowIsHrmsPayrollPayment(array $row): bool
    {
        $source = strtolower(trim((string)($row['source_module'] ?? '')));
        $event = strtolower(trim((string)($row['event_type'] ?? '')));
        $payee = strtolower(trim((string)($row['payee_name'] ?? '')));
        $sourceRef = strtoupper(trim((string)($row['source_ref_no'] ?? '')));
        $callbackRef = strtoupper(trim((string)($row['callback_reference'] ?? '')));
        if ($source !== 'hrms') {
            return false;
        }
        return strpos($event, 'payroll') !== false
            || strpos($event, 'salary') !== false
            || strpos($payee, 'payroll') !== false
            || strpos($payee, 'salary') !== false
            || strpos($sourceRef, 'HRMS-PAY') !== false
            || strpos($callbackRef, 'HRMS-PAY') !== false;
    }

    protected function financeWorkflowGeneratePayrollBatchReference(array $row): string
    {
        $existing = trim((string)($row['bank_reference_no'] ?? ''));
        if ($existing !== '') {
            return $existing;
        }
        $seed = trim((string)($row['callback_reference'] ?? $row['source_ref_no'] ?? $row['payment_request_no'] ?? $row['id'] ?? ''));
        $seed = preg_replace('/[^A-Z0-9]+/i', '-', strtoupper($seed));
        $seed = trim((string)$seed, '-');
        if ($seed === '') {
            $seed = 'PAYROLL-' . (int)($row['id'] ?? 0);
        }
        return 'SAL-BATCH-' . date('Ymd') . '-' . substr($seed, -24);
    }

    protected function financeWorkflowNotifyBankPaymentCallback(array $paymentRow)
    {
        try {
            $service = new \App\Services\finance\FinanceBankPaymentCallbackService();
            return $service->notifyPaymentStatus($paymentRow, 'bank_payment_paid');
        } catch (\Throwable $e) {
            return array('sent' => false, 'success' => false, 'message' => $e->getMessage());
        }
    }

    protected function financeWorkflowExtractCallbackMeta($db, $companyId, $sourceModule, $sourceRef, array $payload, $postingRequestId = null)
    {
        $reference = '';
        $url = '';
        $candidates = array();
        if (!empty($payload['callback']) && is_array($payload['callback'])) { $candidates[] = $payload['callback']; }
        if (!empty($payload['module_payload']['callback']) && is_array($payload['module_payload']['callback'])) { $candidates[] = $payload['module_payload']['callback']; }
        foreach ($candidates as $callback) {
            if ($reference === '' && !empty($callback['callback_reference'])) { $reference = trim((string)$callback['callback_reference']); }
            if ($url === '' && !empty($callback['callback_url'])) { $url = trim((string)$callback['callback_url']); }
        }

        if (($reference === '' || $url === '') && $db->tableExists('finance_module_inbound_requests')) {
            $inbound = null;
            if ($postingRequestId) {
                $inbound = $db->table('finance_module_inbound_requests')
                    ->where('company_id', (int)$companyId)
                    ->where('posting_request_id', (int)$postingRequestId)
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
            }
            if (!$inbound && $sourceModule !== '' && $sourceRef !== '') {
                $inbound = $db->table('finance_module_inbound_requests')
                    ->where('company_id', (int)$companyId)
                    ->where('source_module', (string)$sourceModule)
                    ->groupStart()
                        ->where('document_no', (string)$sourceRef)
                        ->orWhere('request_no', (string)$sourceRef)
                    ->groupEnd()
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
            }
            if ($inbound) {
                if ($reference === '' && !empty($inbound['callback_reference'])) { $reference = trim((string)$inbound['callback_reference']); }
                if (!empty($inbound['payload_json'])) {
                    $fullPayload = json_decode((string)$inbound['payload_json'], true);
                    if (is_array($fullPayload) && !empty($fullPayload['callback']) && is_array($fullPayload['callback'])) {
                        if ($reference === '' && !empty($fullPayload['callback']['callback_reference'])) { $reference = trim((string)$fullPayload['callback']['callback_reference']); }
                        if ($url === '' && !empty($fullPayload['callback']['callback_url'])) { $url = trim((string)$fullPayload['callback']['callback_url']); }
                    }
                }
            }
        }

        if (($reference === '' || $url === '') && strtolower((string)$sourceModule) === 'hrms' && $db->tableExists('finance_hrms_payroll_payment_requests')) {
            $hrms = $db->table('finance_hrms_payroll_payment_requests')
                ->where('company_id', (int)$companyId)
                ->groupStart()
                    ->where('request_no', (string)$sourceRef)
                    ->orWhere('payroll_run_no', (string)$sourceRef)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if ($hrms) {
                if ($reference === '' && !empty($hrms['callback_reference'])) { $reference = trim((string)$hrms['callback_reference']); }
                if ($url === '' && !empty($hrms['payload_json'])) {
                    $hrmsPayload = json_decode((string)$hrms['payload_json'], true);
                    if (is_array($hrmsPayload) && !empty($hrmsPayload['callback']['callback_url'])) {
                        $url = trim((string)$hrmsPayload['callback']['callback_url']);
                    }
                }
            }
        }

        if ($url === '' && $sourceModule !== '') {
            $service = new \App\Services\finance\FinanceBankPaymentCallbackService();
            $resolved = $service->resolveCallbackMeta(array(
                'company_id' => (int)$companyId,
                'source_module' => (string)$sourceModule,
                'source_ref_no' => (string)$sourceRef,
                'callback_reference' => $reference,
                'callback_url' => $url,
                'payload_json' => json_encode(array('callback' => array('callback_reference' => $reference, 'callback_url' => $url))),
            ));
            if ($url === '' && !empty($resolved['callback_url'])) { $url = (string)$resolved['callback_url']; }
            if ($reference === '' && !empty($resolved['callback_reference'])) { $reference = (string)$resolved['callback_reference']; }
        }

        return array(
            'callback_reference' => $reference !== '' ? $reference : null,
            'callback_url' => $url !== '' ? $url : null,
        );
    }

    private function financeWorkflowPostBankPaymentVoucher($db, array $paymentRow, $userId)
    {
        if (!empty($paymentRow['voucher_id'])) { return array('success' => true, 'voucher_id' => (int)$paymentRow['voucher_id'], 'voucher_no' => (string)($paymentRow['voucher_no'] ?? ''), 'already_posted' => true); }
        $companyId = (int)$paymentRow['company_id'];
        $branchId = isset($paymentRow['branch_id']) && $paymentRow['branch_id'] !== '' ? (int)$paymentRow['branch_id'] : null;
        $amount = round((float)($paymentRow['amount'] ?? 0), 2);
        if ($amount <= 0) { return array('success' => false, 'message' => 'Bank payment amount must be greater than zero.'); }
        $eventType = strtolower((string)($paymentRow['event_type'] ?? ''));
        $debitAccount = $this->financeWorkflowBankDebitAccount($db, $companyId, $eventType);

        $payFromName = trim((string)($paymentRow['pay_from_account'] ?? ''));
        if ($payFromName === '') { $payFromName = 'Main Bank Account'; }
        $bankCode = $this->financeWorkflowAccountCodeFromName('BANK', $payFromName);
        $bankAccount = $this->financeWorkflowEnsureAccount($db, $companyId, $bankCode, $payFromName, 'asset', 'debit');

        if (empty($debitAccount['id']) || empty($bankAccount['id'])) {
            return array('success' => false, 'message' => 'Required ledger account could not be created for bank payment voucher.');
        }

        $engine = new \App\Services\finance\AccountingEngine($db);
        return $engine->postVoucher(array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'voucher_type' => 'payment',
            'voucher_date' => (string)($paymentRow['payment_date'] ?? date('Y-m-d')),
            'reference_no' => (string)($paymentRow['payment_request_no'] ?? ('BANKPAY-' . (int)$paymentRow['id'])),
            'payment_mode' => (string)($paymentRow['payment_mode'] ?? 'NEFT'),
            'narration' => 'Bank payment completed for ' . (string)($paymentRow['payee_name'] ?? 'payee') . '. UTR/Ref: ' . (string)($paymentRow['bank_reference_no'] ?? '') . '. ' . (string)($paymentRow['remarks'] ?? ''),
            'created_by' => $userId > 0 ? (int)$userId : null,
            'source_module' => 'finance',
            'source_type' => 'finance_bank_payment_request',
            'source_id' => (int)$paymentRow['id'],
            'party_name' => (string)($paymentRow['payee_name'] ?? ''),
            'lines' => array(
                array('account_id' => (int)$debitAccount['id'], 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Payable cleared / payment debit'),
                array('account_id' => (int)$bankAccount['id'], 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Bank payment credit from ' . $payFromName),
            ),
        ));
    }

    private function financeWorkflowBankDebitAccount($db, $companyId, $eventType)
    {
        $eventType = strtolower((string)$eventType);
        if (strpos($eventType, 'payroll') !== false || strpos($eventType, 'salary') !== false) { return $this->financeWorkflowEnsureAccount($db, $companyId, 'SAL001', 'Salary Payable', 'liability', 'credit'); }
        if (strpos($eventType, 'tax') !== false || strpos($eventType, 'gst') !== false || strpos($eventType, 'tds') !== false) { return $this->financeWorkflowEnsureAccount($db, $companyId, 'GSTPAY', 'GST Payable', 'liability', 'credit'); }
        if (strpos($eventType, 'refund') !== false) { return $this->financeWorkflowEnsureAccount($db, $companyId, 'CUSTREC', 'Customers Receivables', 'asset', 'debit'); }
        return $this->financeWorkflowEnsureAccount($db, $companyId, 'VEN001', 'Vendor Payables', 'liability', 'credit');
    }

    private function financeWorkflowAccountCodeFromName($prefix, $name)
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]+/i', '', (string)$name));
        if ($clean === '') { $clean = 'ACCOUNT'; }
        $clean = substr($clean, 0, 18);
        return strtoupper((string)$prefix) . '-' . $clean;
    }

    private function financeWorkflowEnsureAccount($db, $companyId, $code, $name, $type, $openingType)
    {
        $account = $db->table('finance_accounts')->where('company_id', (int)$companyId)->groupStart()->where('account_code', (string)$code)->orWhere('account_name', (string)$name)->groupEnd()->get()->getRowArray();
        if ($account) { return $account; }
        $insert = array('company_id' => (int)$companyId, 'branch_id' => null, 'account_code' => (string)$code, 'account_name' => (string)$name, 'account_type' => (string)$type, 'parent_id' => null, 'is_active' => 1, 'opening_balance' => 0.00, 'opening_balance_type' => (string)$openingType, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'));
        $fields = $db->getFieldNames('finance_accounts');
        $filtered = array();
        foreach ($insert as $key => $value) { if (in_array($key, $fields, true)) { $filtered[$key] = $value; } }
        $db->table('finance_accounts')->insert($filtered);
        return $db->table('finance_accounts')->where('id', (int)$db->insertID())->get()->getRowArray();
    }

    private function financeWorkflowIsPayablePostingEvent($eventType): bool
    {
        $eventType = strtolower(trim((string)$eventType));
        return in_array($eventType, array('procurement_vendor_invoice_approved','procurement_vendor_invoice','vendor_invoice','purchase_invoice','vendor_payment','procurement_advance_payment','payroll_payment','salary_disbursement','tax_payment_due','tax_payment','refund_to_customer','customer_refund','asset_purchase_payment','loan_emi_payment','payment'), true);
    }

    private function financeWorkflowGenerateBankPaymentNo($db, $companyId): string
    {
        $prefix = 'BP-' . date('Ymd') . '-';
        $count = (int)$db->table('finance_bank_payment_requests')->where('company_id', (int)$companyId)->like('payment_request_no', $prefix, 'after')->countAllResults();
        return $prefix . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
    }



    /**
     * Payment Receipts / Bank Confirmations JSON API.
     * Safe version: no side effects on the payment queue list, always returns JSON,
     * and backfills receipts from paid bank payments through a contained service.
     */
    public function bankPaymentReceiptsList()
    {
        $guard = $this->guardBankPaymentRequests('view');
        if ($guard !== null) {
            return $guard;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveWorkflowCompanyId($context);
            $service = new \App\Services\finance\FinanceBankPaymentReceiptService(\Config\Finance_Database::ci());
            $result = $service->listReceipts((int)$companyId, array(
                'q' => (string)($this->request->getGet('q') ?: $this->request->getGet('search') ?: ''),
                'type' => (string)($this->request->getGet('type') ?: 'all'),
                'status' => (string)($this->request->getGet('status') ?: 'all'),
                'source_module' => (string)($this->request->getGet('source_module') ?: 'all'),
                'limit' => (int)($this->request->getGet('limit') ?: 300),
            ));
            return $this->financeWorkflowJson(true, 'Payment receipts loaded.', array(
                'rows' => isset($result['rows']) && is_array($result['rows']) ? $result['rows'] : array(),
                'summary' => isset($result['summary']) && is_array($result['summary']) ? $result['summary'] : array(),
            ));
        } catch (\Throwable $e) {
            return $this->financeWorkflowJson(false, 'Payment receipts failed: ' . $e->getMessage(), array(
                'rows' => array(),
                'summary' => array(),
            ), 500);
        }
    }

    /**
     * Manual repair endpoint: rebuild receipt rows from paid bank payments.
     */
    public function syncBankPaymentReceipts()
    {
        $guard = $this->guardBankPaymentRequests('view');
        if ($guard !== null) {
            return $guard;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveWorkflowCompanyId($context);
            $service = new \App\Services\finance\FinanceBankPaymentReceiptService(\Config\Finance_Database::ci());
            $result = $service->syncPaidPayments((int)$companyId, 500);
            return $this->financeWorkflowJson(true, 'Payment receipts synchronized.', $result);
        } catch (\Throwable $e) {
            return $this->financeWorkflowJson(false, 'Payment receipts sync failed: ' . $e->getMessage(), array(), 500);
        }
    }

    protected function resolveWorkflowCompanyId(array $context): int
    {
        $requestCompanyId = (int)($this->request->getGet('company_id') ?: 0);
        if ($requestCompanyId > 0) {
            return $requestCompanyId;
        }
        $companyId = (int)($context['company_id'] ?? 0);
        if ($companyId > 0) {
            return $companyId;
        }
        $brandId = (int)($context['brand_id'] ?? 0);
        if ($brandId > 0) {
            return $brandId;
        }
        return 1;
    }

    protected function ensureBankPaymentTable($db)
    {
        $model = new \App\Models\finance\FinanceBankPaymentModel();
        $model->ensureTable();
    }

    protected function guardBankPaymentRequests(string $action)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        // Background sync only needs view; edit is for mutating payment requests.
        $permission = in_array($action, array('edit', 'post', 'approve'), true) ? 'edit' : 'view';
        $bankCheck = $this->requireFinancePermission('banking-cash', $permission);
        if ($bankCheck !== null) {
            $requestsCheck = $this->requireFinancePermission('requests', $permission);
            if ($requestsCheck !== null) {
                return $bankCheck;
            }
        }

        return null;
    }

    private function financeWorkflowJsonBody(): array
    {
        $json = $this->request ? $this->request->getJSON(true) : null;
        if (is_array($json)) { return $json; }
        $raw = $this->request ? (string)$this->request->getBody() : '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : array();
    }

    private function financeWorkflowDecodeJson($json): array
    {
        $data = json_decode((string)$json, true);
        return is_array($data) ? $data : array();
    }

    private function financeWorkflowPeriodDates($period): array
    {
        $period = strtolower(trim((string)$period));
        $today = date('Y-m-d');
        if ($period === 'today') { return array('date_from' => $today, 'date_to' => $today); }
        if ($period === 'week') { return array('date_from' => date('Y-m-d', strtotime('monday this week')), 'date_to' => date('Y-m-d', strtotime('sunday this week'))); }
        if ($period === 'month') { return array('date_from' => date('Y-m-01'), 'date_to' => date('Y-m-t')); }
        if ($period === 'year') { return array('date_from' => date('Y-01-01'), 'date_to' => date('Y-12-31')); }
        return array();
    }

    private function financeWorkflowJson($ok, $message, array $data = array(), $statusCode = 200)
    {
        return $this->response->setStatusCode((int)$statusCode)->setJSON(array('status' => (bool)$ok, 'success' => (bool)$ok, 'message' => (string)$message, 'data' => $data));
    }

    private function financeSession()
    {
        return \Config\Services::session();
    }
}

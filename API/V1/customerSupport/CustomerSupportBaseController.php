<?php

namespace Api\V1\customerSupport;

use App\Controllers\Security_Controller;
use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\BranchScopeContext;
use App\Services\CustomerSupport\AuthorizationService;
use App\Services\CustomerSupport\SupportWorkspaceService;


/**
 * Customer Support Base Controller
 *
 * Central controller foundation for the Customer Support module.
 *
 * Responsibilities:
 *
 *  - eFactor authentication
 *  - Customer Support tenant resolution
 *  - current brand resolution
 *  - shared Customer Support page rendering
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportBaseController extends Security_Controller
{
    protected $moduleName = 'Customer Support';
    /** @var AuthorizationService */
    protected $authorizationService;

    /** @var SupportWorkspaceService */
    protected $supportWorkspaceService;

    /** @var array|null */
    protected $supportWorkspace;

    /** @var \Throwable|null */
    protected $initializationError = null;

    /** @var \Throwable|null */
    protected $customerSupportPermissionFailure = null;


    /**
     * Constructor.
     */
    public function __construct()
    {
        try {
            parent::__construct();
        } catch (\Throwable $e) {
            $this->initializationError = $e;
            $this->logCustomerSupportFailure('controller-construct', $e);

            return;
        }

        try {
        $this->supportWorkspaceService =
            new SupportWorkspaceService();

        $this->supportWorkspace = null;

        $identity = array(
            'factor_user_id' => '',
            'erp_user_id' => '',
            'email' => '',
            'display_name' => ''
        );

        if (
            isset($this->login_user)
            && isset($this->login_user->id)
        ) {
            $identity['factor_user_id'] =
                (string) $this->login_user->id;
        }

        if (
            isset($this->login_user)
            && isset($this->login_user->email)
        ) {
            $identity['email'] =
                (string) $this->login_user->email;
        }

        if (
            isset($this->login_user)
            && isset($this->login_user->name)
        ) {
            $identity['display_name'] =
                (string) $this->login_user->name;
        }

        $this->authorizationService =
            new AuthorizationService(
                $identity
            );
        } catch (\Throwable $e) {
            $this->initializationError = $e;
            $this->logCustomerSupportFailure('controller-services', $e);
        }
    }

    /**
     * Controlled JSON when startup failed before the action ran.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function customerSupportInitializationFailure()
    {
        if (!$this->initializationError) {
            return null;
        }

        $this->logCustomerSupportFailure('controller-action', $this->initializationError);

        return $this->response->setStatusCode(500)->setJSON(array(
            'success' => false,
            'message' => 'Unable to open Customer Support.'
        ));
    }

    /**
     * @param string $stage
     * @param \Throwable $e
     * @return void
     */
    protected function logCustomerSupportFailure($stage, \Throwable $e)
    {
        $message = preg_replace('/\\s+/', ' ', (string) $e->getMessage());
        if (strlen($message) > 300) {
            $message = substr($message, 0, 300);
        }

        $line = 'CS ' . $stage
            . ' ' . get_class($e)
            . ' ' . $e->getFile()
            . ':' . $e->getLine()
            . ' ' . $message;

        error_log($line);
        $this->writeCustomerSupportDiagnostic($line);
    }

    /**
     * Release the database session lock after identity has been read.
     *
     * Parallel Customer Support requests share one MySQL GET_LOCK.
     * The unread request was returning an empty HTTP 500 while the
     * ticket request still held that lock. Session values stay readable.
     *
     * @return void
     */
    protected function releaseCustomerSupportSessionLock()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    /**
     * @param string $line
     * @return void
     */
    protected function writeCustomerSupportDiagnostic($line)
    {
        $path = dirname(ROOTPATH) . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . 'cs-request.log';
        $directory = dirname($path);
        if (!is_dir($directory) || !is_writable($directory)) {
            return;
        }

        error_log(gmdate('c') . ' ' . $line . PHP_EOL, 3, $path);
    }

    /**
     * Drop byte sequences that JSON encoding rejects.
     *
     * @param mixed $value
     * @return mixed
     */
    protected function customerSupportJsonReady($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->customerSupportJsonReady($item);
            }

            return $value;
        }

        if (!is_string($value) || preg_match('//u', $value)) {
            return $value;
        }

        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }

        return preg_replace('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', '', $value);
    }


    /**
     * Resolve the INTERNAL Factor-authorized Customer Support workspace.
     *
     * Build 52+: never uses a global default desk or numeric support_brand_id.
     * Workspace comes from WorkspaceResolutionService (authenticated Factor user,
     * verified brand_id BR…, authorized branch_id BH…, matching workspace_id).
     *
     * The $preferredBrandId argument is retained for backward compatibility only
     * and is ignored — request brand/workspace must pass Factor authorization.
     *
     * @param int|null $preferredBrandId
     * @return array
     */
    protected function ensureTenant(
        $preferredBrandId = null
    ) {
        // Build 52 cutover: Factor-authorized workspace_id only.
        // Never throws "The default E-Factor Customer Support workspace is incomplete."
        // (that message required retired numeric support_brand_id).
        $workspace = $this->getInternalSupportWorkspace();

        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'No Factor-authorized Customer Support workspace could be resolved.'
            );
        }

        $orgMode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
        if ($orgMode === 'fixture') {
            throw new \RuntimeException(
                'Fixture Customer Support workspaces are not available for application entry.'
            );
        }

        try {
            BrandContext::current()->activate($workspace);
        } catch (\Throwable $e) {
            $ref = \App\Services\CustomerSupport\AccessEntryDiagnostic::newReferenceId();
            \App\Services\CustomerSupport\AccessEntryDiagnostic::record(array(
                'ref' => $ref,
                'stage' => 'brand_context_activate',
                'allowed' => false,
                'code' => 'BRAND_CONTEXT_FAILED',
                'factor_user_id' => (isset($this->login_user) && isset($this->login_user->id))
                    ? (string) $this->login_user->id
                    : '',
                'workspace_id' => $workspaceId,
                'brand_id' => isset($workspace['brand_id']) ? (string) $workspace['brand_id'] : '',
                'ownership_status' => (isset($workspace['company_map']['ownership_status'])
                    ? (string) $workspace['company_map']['ownership_status']
                    : ''),
                'message' => $e->getMessage()
            ));
            if (is_array($workspace)) {
                $workspace['entry'] = isset($workspace['entry']) && is_array($workspace['entry'])
                    ? $workspace['entry']
                    : array();
                $workspace['entry']['code'] = 'BRAND_CONTEXT_FAILED';
                $workspace['entry']['diagnostic_ref'] = $ref;
                $workspace['entry']['message'] = 'Customer Support workspace brand context could not be activated.';
                $this->supportWorkspace = $workspace;
            }
            throw new \RuntimeException(
                'Customer Support workspace brand context could not be activated.'
            );
        }

        $factorUserId = '';
        if (isset($this->login_user) && isset($this->login_user->id)) {
            $factorUserId = (string) $this->login_user->id;
        }

        // Idempotent Owner association / stale Owner removal after Factor ownership checks.
        // Historical desks (no verified BR… map) must not strip local Owner roles.
        if ($this->authorizationService && !empty($workspace['entry']['allowed'])) {
            try {
                if (!empty($workspace['entry']['ensure_owner'])) {
                    $this->authorizationService->ensureVerifiedFactorOwnerAssociation(
                        isset($workspace['entry']['factor_brand_id'])
                            ? (int) $workspace['entry']['factor_brand_id']
                            : 0
                    );
                } elseif (
                    isset($workspace['entry']['path'])
                    && (string) $workspace['entry']['path'] !== 'historical_desk'
                    && (
                        !empty($workspace['entry']['factor_brand_code'])
                        || !empty($workspace['entry']['factor_brand_id'])
                    )
                ) {
                    $this->authorizationService->reconcileStaleOwnerRole();
                }
            } catch (\Throwable $e) {
                if (!empty($workspace['entry']['ensure_owner'])) {
                    log_message(
                        'error',
                        'Customer Support Owner association failed: ' . $e->getMessage()
                    );
                    throw new \RuntimeException(
                        'Customer Support Owner identity could not be associated for this workspace.'
                    );
                }
                log_message('warning', 'CS Owner reconcile: ' . $e->getMessage());
            }
        }

        // Factor-authorized users still need local CS roles before operational access.
        if (!empty($workspace['entry']['requires_local_roles'])
            && isset($workspace['entry']['path'])
            && in_array((string) $workspace['entry']['path'], array('factor_grant', 'erp_grant', 'historical_desk'), true)
            && $this->authorizationService
        ) {
            $context = $this->authorizationService->getCurrentContext(true);
            $hasLocalRole = !empty($context['role_ids']);
            $workspace['entry'] = (new \App\Services\CustomerSupport\ApplicationEntryService())
                ->applyLocalRoleGate($workspace['entry'], $hasLocalRole);
            $this->supportWorkspace = $workspace;
            $this->supportWorkspace['entry'] = $workspace['entry'];
            if (!empty($workspace['entry']['pending_setup'])) {
                $this->supportWorkspace['erp_entry']['pending_setup'] = true;
                $this->supportWorkspace['erp_entry']['allowed'] = false;
                $this->supportWorkspace['erp_entry']['code'] = (string) $workspace['entry']['code'];
                $this->supportWorkspace['erp_entry']['message'] = (string) $workspace['entry']['message'];
            }
        }

        $requestedBranch = null;
        try {
            if (function_exists('service')) {
                $request = service('request');
                if ($request) {
                    $requestedBranch = $request->getGet('branch_id');
                    if ($requestedBranch === null || $requestedBranch === '') {
                        $requestedBranch = $request->getPost('cs_branch_id');
                    }
                }
            }
        } catch (\Throwable $e) {
            $requestedBranch = null;
        }

        try {
            if ($requestedBranch !== null && $requestedBranch !== '') {
                BranchScopeContext::current()->activate($requestedBranch, $factorUserId);
            } else {
                BranchScopeContext::current()->restoreFromSession($factorUserId);
            }
        } catch (\Throwable $e) {
            log_message(
                'warning',
                'Customer Support branch scope activation failed: ' . $e->getMessage()
            );
            BranchScopeContext::current()->activate(null, $factorUserId);
        }

        return $workspace;
    }


    /**
     * Return the configured internal E-Factor support workspace.
     *
     * @return array
     */
    protected function getInternalSupportWorkspace()
    {
        if (is_array($this->supportWorkspace)) {
            return $this->supportWorkspace;
        }

        $factorUserId = '';
        if (isset($this->login_user) && isset($this->login_user->id)) {
            $factorUserId = (string) $this->login_user->id;
        }

        $identity = array(
            'factor_user_id' => $factorUserId,
            'email' => (isset($this->login_user) && isset($this->login_user->email))
                ? (string) $this->login_user->email
                : '',
            'display_name' => (isset($this->login_user) && isset($this->login_user->name))
                ? (string) $this->login_user->name
                : ''
        );

        $requestedBrand = '';
        $requestedWorkspaceId = 0;
        $requestedBranch = '';
        try {
            if (function_exists('service')) {
                $request = service('request');
                if ($request) {
                    $requestedBrand = trim((string) $request->getGet('brand_id'));
                    if ($requestedBrand === '') {
                        $requestedBrand = trim((string) $request->getGet('factor_brand_id'));
                    }
                    if ($requestedBrand === '') {
                        $requestedBrand = trim((string) $request->getGet('factor_brand_code'));
                    }
                    $requestedWorkspaceId = (int) $request->getGet('workspace_id');
                    $requestedBranch = trim((string) $request->getGet('branch_id'));
                    if ($requestedBranch === '') {
                        $requestedBranch = trim((string) $request->getGet('factor_branch_id'));
                    }
                    if ($requestedBranch === '') {
                        $requestedBranch = trim((string) $request->getGet('factor_branch_code'));
                    }
                }
            }
        } catch (\Throwable $e) {
            $requestedBrand = '';
            $requestedWorkspaceId = 0;
            $requestedBranch = '';
        }
        $identity['factor_branch_id'] = $requestedBranch;

        // Factor-authorized workspace resolution — never auto-select Artic Fox via is_default.
        $this->supportWorkspace = (new \App\Services\CustomerSupport\WorkspaceResolutionService())
            ->resolveForFactorUser($factorUserId, $requestedBrand, $requestedWorkspaceId, $identity);

        $entry = isset($this->supportWorkspace['entry']) && is_array($this->supportWorkspace['entry'])
            ? $this->supportWorkspace['entry']
            : (new \App\Services\CustomerSupport\ApplicationEntryService())->decideForWorkspace(
                $this->supportWorkspace,
                $factorUserId,
                $identity
            );

        $diagRef = \App\Services\CustomerSupport\AccessEntryDiagnostic::newReferenceId();
        $map = isset($this->supportWorkspace['company_map']) && is_array($this->supportWorkspace['company_map'])
            ? $this->supportWorkspace['company_map']
            : array();
        $requestedBrand = '';
        $requestedBranch = '';
        try {
            if (function_exists('service')) {
                $request = service('request');
                if ($request) {
                    $requestedBrand = trim((string) $request->getGet('brand_id'));
                    if ($requestedBrand === '') {
                        $requestedBrand = trim((string) $request->getGet('factor_brand_id'));
                    }
                    if ($requestedBrand === '') {
                        $requestedBrand = trim((string) $request->getGet('factor_brand_code'));
                    }
                    $requestedBranch = trim((string) $request->getGet('branch_id'));
                    if ($requestedBranch === '') {
                        $requestedBranch = trim((string) $request->getPost('cs_branch_id'));
                    }
                }
            }
        } catch (\Throwable $e) {
            $requestedBrand = '';
            $requestedBranch = '';
        }

        \App\Services\CustomerSupport\AccessEntryDiagnostic::record(array(
            'ref' => $diagRef,
            'stage' => !empty($entry['failed_stage'])
                ? (string) $entry['failed_stage']
                : (!empty($entry['allowed']) ? 'entry_allowed' : 'entry_denied'),
            'allowed' => !empty($entry['allowed']),
            'code' => isset($entry['code']) ? (string) $entry['code'] : '',
            'factor_user_id' => $factorUserId,
            'requested_brand_id' => $requestedBrand,
            'requested_branch_id' => $requestedBranch,
            'erp_grant' => isset($entry['user_module_access'])
                ? (string) $entry['user_module_access']
                : (isset($entry['outcome']) ? (string) $entry['outcome'] : 'NOT_CHECKED'),
            'workspace_id' => isset($this->supportWorkspace['id']) ? (int) $this->supportWorkspace['id'] : 0,
            'brand_id' => isset($this->supportWorkspace['brand_id'])
                ? (string) $this->supportWorkspace['brand_id']
                : '',
            'ownership_status' => isset($map['ownership_status'])
                ? (string) $map['ownership_status']
                : (isset($entry['ownership_status']) ? (string) $entry['ownership_status'] : ''),
            'path' => isset($entry['path']) ? (string) $entry['path'] : '',
            'message' => isset($entry['message']) ? (string) $entry['message'] : ''
        ));
        $entry['diagnostic_ref'] = $diagRef;

        // Preserve legacy erp_entry shape for existing diagnostics/UI.
        $this->supportWorkspace['entry'] = $entry;
        $this->supportWorkspace['erp_entry'] = array(
            'state' => !empty($entry['path']) ? (string) $entry['path'] : (string) $entry['code'],
            'allowed' => !empty($entry['allowed']),
            'historical_workspace' => !empty($entry['historical_workspace']),
            'pending_setup' => !empty($entry['pending_setup']),
            'outcome' => isset($entry['outcome']) ? (string) $entry['outcome'] : (string) $entry['code'],
            'user_module_access' => isset($entry['user_module_access'])
                ? (string) $entry['user_module_access']
                : 'NOT_CHECKED',
            'message' => isset($entry['message']) ? (string) $entry['message'] : '',
            'code' => isset($entry['code']) ? (string) $entry['code'] : '',
            'diagnostic_ref' => $diagRef
        );

        if (!empty($entry['pending_setup'])) {
            return $this->supportWorkspace;
        }

        if (empty($entry['allowed'])) {
            $denyMessage = isset($entry['message'])
                ? (string) $entry['message']
                : 'Customer Support entry was not authorized for this company.';
            $this->supportWorkspace = null;
            throw new \RuntimeException($denyMessage);
        }

        return $this->supportWorkspace;
    }


    /**
     * Require the active Customer Support workspace id (cs_support_workspaces.id).
     * Legacy name retained: callers historically treated this as the org scope key.
     * After Build 52 this returns workspace_id, never a numeric support_brand_id.
     *
     * @return int
     */
    protected function requireCustomerSupportBrandId()
    {
        return $this->requireCustomerSupportWorkspaceId();
    }

    /**
     * Require the Factor-authorized Customer Support workspace id.
     *
     * @return int
     */
    protected function requireCustomerSupportWorkspaceId()
    {
        $this->ensureTenant();

        $workspaceId = (int) BrandContext::current()->getWorkspaceId();
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'No Factor-authorized Customer Support workspace could be resolved.'
            );
        }

        return $workspaceId;
    }


    /**
     * Get current Customer Support workspace id (legacy getter name).
     *
     * @return int|null
     */
    protected function getCustomerSupportBrandId()
    {
        $this->ensureTenant();

        $workspaceId = (int) BrandContext::current()->getWorkspaceId();

        return $workspaceId > 0 ? $workspaceId : null;
    }


    /**
     * Render a Customer Support page through
     * the shared application shell.
     *
     * @param string $page
     * @param string $pageTitle
     * @param array $data
     * @return mixed
     */
    protected function renderCustomerSupportPage(
        $page,
        $pageTitle,
        array $data = array()
    ) {
        $payload = array_merge(
            array(
                'page' =>
                    $page,

                'pageTitle' =>
                    $pageTitle,

                'authorization' =>
                    $this->getCustomerSupportAuthorizationContext(),

                'supportWorkspace' =>
                    $this->getInternalSupportWorkspace()
            ),
            $data
        );

        return view(
            'CustomerSupport/index',
            $payload
        );
    }

    /**
     * Require a Customer Support permission.
     */
    protected function requireCustomerSupportPermission(
        $permissionKey
    ) {
        $this->requireCustomerSupportBrandId();

        return $this->authorizationService
            ->requirePermission(
                $permissionKey
            );
    }


    /**
     * Check a Customer Support permission.
     */
    protected function canCustomerSupport(
        $permissionKey
    ) {
        $this->customerSupportPermissionFailure = null;

        try {
            $this->ensureTenant();

            return $this->authorizationService
                ->can(
                    $permissionKey
                );

        } catch (\Throwable $e) {
            $this->customerSupportPermissionFailure = $e;
            $this->logCustomerSupportFailure(
                'permission-check:' . $permissionKey,
                $e
            );

            return false;
        }
    }

    /**
     * Authorization could not be decided. This is not a permission denial.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function customerSupportPermissionErrorResponse()
    {
        if (!$this->customerSupportPermissionFailure) {
            return null;
        }

        return $this->response->setStatusCode(500)->setJSON(array(
            'success' => false,
            'message' => 'Customer Support authorization could not be completed.'
        ));
    }


    /**
     * Require ticket visibility under the current data scope.
     */
    protected function requireCustomerSupportTicketAccess(
        $ticketId
    ) {
        $this->requireCustomerSupportPermission(
            'ticket.view'
        );

        if (
            !$this->authorizationService
                ->canAccessTicket(
                    $ticketId
                )
        ) {
            throw new \RuntimeException(
                'Access denied. This ticket is outside your current Customer Support data scope.'
            );
        }

        return true;
    }


    /**
     * Authorization context for page rendering.
     */
    protected function getCustomerSupportAuthorizationContext()
    {
        $this->ensureTenant();

        return $this->authorizationService
            ->getUiContext();
    }

    /**
     * Current authenticated Factor user for Customer Support routing.
     *
     * @return string
     */
    protected function currentFactorUserId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }

        return '';
    }

    /**
     * True when the user has at least one active customer portal identity.
     * Uses existing portal context/identity services only.
     *
     * @return bool
     */
    protected function hasActiveCustomerPortalIdentity()
    {
        $factorUserId = $this->currentFactorUserId();
        if ($factorUserId === '') {
            return false;
        }

        try {
            $accounts = (new \App\Services\CustomerSupport\CustomerPortalContextService())
                ->listAccounts(array('factor_user_id' => $factorUserId));

            return !empty($accounts['accounts']) && is_array($accounts['accounts']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Deny an internal Customer Support URL without creating a redirect loop.
     *
     * Portal-only users are sent once to /customer-support/portal.
     * Internal users keep the sibling fallback when they have that permission.
     *
     * @param string $internalFallbackRoute relative customer-support route, e.g. tickets
     * @param string $fallbackPermission permission required for the fallback route
     * @return \CodeIgniter\HTTP\RedirectResponse|\CodeIgniter\HTTP\ResponseInterface
     */
    protected function denyInternalCustomerSupportAccess($internalFallbackRoute, $fallbackPermission)
    {
        $fallbackPermission = trim((string) $fallbackPermission);
        if ($fallbackPermission !== '' && $this->canCustomerSupport($fallbackPermission)) {
            return redirect()->to(site_url('customer-support/' . ltrim((string) $internalFallbackRoute, '/')))
                ->with('customer_support_error', 'Access denied.');
        }

        if ($this->hasActiveCustomerPortalIdentity()) {
            return redirect()->to(site_url('customer-support/portal'));
        }

        return $this->customerSupportAccessDeniedResponse();
    }

    /**
     * Styled Customer Support access-denied page.
     * Preserves HTTP 403. Does not render the internal CS shell/sidebar.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function customerSupportAccessDeniedResponse($code = '', $message = '')
    {
        $code = trim((string) $code);
        $message = trim((string) $message);
        if ($code === '' && $this->customerSupportPermissionFailure) {
            $code = 'ENTRY_DENIED';
            $message = trim((string) $this->customerSupportPermissionFailure->getMessage());
        }
        if (is_array($this->supportWorkspace) && isset($this->supportWorkspace['entry']['code'])) {
            if ($code === '' || $code === 'ENTRY_DENIED') {
                $code = (string) $this->supportWorkspace['entry']['code'];
            }
            if ($message === '' && !empty($this->supportWorkspace['entry']['message'])) {
                $message = (string) $this->supportWorkspace['entry']['message'];
            }
        }

        $diagRef = '';
        if (is_array($this->supportWorkspace) && !empty($this->supportWorkspace['entry']['diagnostic_ref'])) {
            $diagRef = (string) $this->supportWorkspace['entry']['diagnostic_ref'];
        } elseif (is_array($this->supportWorkspace) && !empty($this->supportWorkspace['erp_entry']['diagnostic_ref'])) {
            $diagRef = (string) $this->supportWorkspace['erp_entry']['diagnostic_ref'];
        }
        if ($diagRef === '') {
            $diagRef = \App\Services\CustomerSupport\AccessEntryDiagnostic::newReferenceId();
            \App\Services\CustomerSupport\AccessEntryDiagnostic::record(array(
                'ref' => $diagRef,
                'stage' => 'access_denied_page',
                'allowed' => false,
                'code' => $code !== '' ? $code : 'ACCESS_DENIED',
                'factor_user_id' => (isset($this->login_user) && isset($this->login_user->id))
                    ? (string) $this->login_user->id
                    : '',
                'message' => $message
            ));
        }

        $reference = $code !== '' ? ($code . ' · ' . $diagRef) : $diagRef;

        $denyDebug = array(
            'page' => 'customer-support',
            'http_status' => 403,
            'reference' => (string) $reference,
            'code' => (string) $code,
            'message' => (string) $message,
            'debug_version' => 'cs-entry-debug-2',
        );
        try {
            $denyDebug = $this->customerSupportDenyDebug($code, $message, $reference);
            $denyDebug['debug_version'] = 'cs-entry-debug-2';
        } catch (\Throwable $e) {
            $denyDebug['debug_build_error'] = $e->getMessage();
            $denyDebug['debug_build_file'] = $e->getFile();
            $denyDebug['debug_build_line'] = $e->getLine();
        }

        $html = view('CustomerSupport/access-denied', array(
            'dashboardUrl' => site_url('dashboard'),
            'signOutUrl' => get_uri('signin/sign_out'),
            'denyCode' => $reference,
            'denyMessage' => $message,
            'denyDebug' => $denyDebug
        ));

        return $this->response
            ->setStatusCode(403)
            ->setBody($html);
    }

    /**
     * Browser-console diagnostic for the access-unavailable page.
     * Reports which database settings exist. It does not include their values.
     *
     * @param string $code
     * @param string $message
     * @param string $reference
     * @return array<string,mixed>
     */
    private function customerSupportDenyDebug($code, $message, $reference)
    {
        $debug = array(
            'page' => 'customer-support',
            'http_status' => 403,
            'reference' => (string) $reference,
            'code' => (string) $code,
            'message' => (string) $message,
            'database' => array(),
            'exception' => null,
            'trace' => array(),
        );
        try {
            $debug['database'] = \Config\CustomerSupport_Database::debugConfiguration();
        } catch (\Throwable $e) {
            $debug['database'] = array(
                'environment' => defined('ENVIRONMENT') ? (string) ENVIRONMENT : 'undefined',
                'error' => $e->getMessage(),
            );
        }
        $failure = $this->customerSupportPermissionFailure;
        if ($failure instanceof \Throwable) {
            $debug['exception'] = array(
                'class' => get_class($failure),
                'message' => $failure->getMessage(),
                'file' => $failure->getFile(),
                'line' => $failure->getLine(),
            );
            $frames = $failure->getTrace();
            $limit = count($frames) > 8 ? 8 : count($frames);
            for ($i = 0; $i < $limit; $i++) {
                $frame = $frames[$i];
                $caller = '';
                if (!empty($frame['class'])) {
                    $caller .= $frame['class'] . (isset($frame['type']) ? $frame['type'] : '::');
                }
                $caller .= isset($frame['function']) ? $frame['function'] : '';
                if (isset($frame['line'])) {
                    $caller .= ':' . $frame['line'];
                }
                $debug['trace'][] = $caller;
            }
        }

        return $debug;
    }

    /**
     * True when ERP grant exists but local CS role/branch setup is incomplete.
     *
     * @return bool
     */
    protected function isCustomerSupportPendingSetup()
    {
        try {
            $this->ensureTenant();
        } catch (\Throwable $e) {
            return false;
        }

        return is_array($this->supportWorkspace)
            && !empty($this->supportWorkspace['entry']['pending_setup']);
    }

    /**
     * Restricted pending-setup page (no operational data).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
     */
    protected function customerSupportPendingSetupResponse()
    {
        $entry = is_array($this->supportWorkspace) && isset($this->supportWorkspace['entry'])
            ? $this->supportWorkspace['entry']
            : array();

        $html = view('CustomerSupport/pending-setup', array(
            'dashboardUrl' => site_url('dashboard'),
            'signOutUrl' => get_uri('signin/sign_out'),
            'denyCode' => isset($entry['code']) ? (string) $entry['code'] : 'LOCAL_ROLE_PENDING',
            'denyMessage' => isset($entry['message'])
                ? (string) $entry['message']
                : 'Local Customer Support role configuration is incomplete.'
        ));

        return $this->response
            ->setStatusCode(200)
            ->setBody($html);
    }

    /**
     * Browser page shells call this. The matching data request uses api/ui.
     *
     * @param array $payload
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function customerSupportUiResponse(array $payload)
    {
        $page = isset($payload['page']) ? (string) $payload['page'] : '';
        if (!preg_match('/^[a-z0-9\-]+$/', $page)) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'The page data could not be prepared.'
            ));
        }

        $view = 'CustomerSupport/pages/' . $page;
        if (!empty($payload['csView'])) {
            $view = (string) $payload['csView'];
        }

        try {
            $html = view($view, $payload);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support UI fragment failed: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'The page data could not be loaded.'
            ));
        }

        return $this->response->setJSON(array(
            'success' => true,
            'page' => $page,
            'html' => $html
        ));
    }

}
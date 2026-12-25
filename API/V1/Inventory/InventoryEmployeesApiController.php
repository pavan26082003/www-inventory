<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Services\Grid\GridIdentitySync;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\Inventory\InventoryEmployeeAccessService;

/**
 * Inventory employee directory and Factor module access.
 * PHP 7.4 compatible.
 */
class InventoryEmployeesApiController extends InventoryBaseController
{
    protected function jsonPayload(): array
    {
        $payload = $this->request->getJSON(true);
        if (is_array($payload)) {
            return $payload;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function requireEmployeeAdmin()
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access'])) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }
        $level = strtolower((string) ($context['access_level'] ?? ''));
        if (!in_array($level, array('owner', 'admin'), true)) {
            return $this->inventoryJsonError('Only an Inventory owner or administrator can manage employees.', 403);
        }
        $brandId = (string) ($context['canonical_brand_id'] ?? '');
        $branchId = (string) ($context['branch_id'] ?? '');
        if ($brandId === '' || $branchId === '') {
            return $this->inventoryJsonError('Choose an authorized company and branch first.', 422);
        }
        return null;
    }

    public function index()
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        $context = $this->getInventoryContext();
        $service = new InventoryEmployeeAccessService();
        return $this->inventoryJsonSuccess(array(
            'employees' => $service->listEmployees((string) $context['canonical_brand_id'], (string) $context['branch_id']),
            'roles' => $service->operationalRoles(),
            'brand_id' => (string) $context['canonical_brand_id'],
            'branch_id' => (string) $context['branch_id'],
        ));
    }

    public function verify()
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        try {
            $context = $this->getInventoryContext();
            $payload = $this->jsonPayload();
            $verified = (new InventoryEmployeeAccessService())->verifyIdentity(
                $payload,
                (string) $context['canonical_brand_id']
            );
            return $this->inventoryJsonSuccess($verified, 'Factor account verified.');
        } catch (\Throwable $e) {
            return $this->inventoryFailure($e, 'employee verify');
        }
    }

    public function store()
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        try {
            $context = $this->getInventoryContext();
            $payload = $this->jsonPayload();
            $employee = (new InventoryEmployeeAccessService())->createEmployee(
                (int) $this->resolveInventoryErpUserId(),
                (string) $context['canonical_brand_id'],
                (string) $context['branch_id'],
                $payload
            );
            return $this->inventoryJsonSuccess(array('employee' => $employee), 'Inventory directory record saved.');
        } catch (\Throwable $e) {
            return $this->inventoryFailure($e, 'employee create');
        }
    }

    /**
     * Link an existing local/no-login record after a fresh Factor identity check.
     */
    public function link($employeeId = 0)
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        try {
            $context = $this->getInventoryContext();
            $employee = (new InventoryEmployeeAccessService())->linkPendingEmployee(
                (int) $this->resolveInventoryErpUserId(),
                (string) $context['canonical_brand_id'],
                (string) $context['branch_id'],
                (int) $employeeId,
                $this->jsonPayload()
            );
            return $this->inventoryJsonSuccess(array('employee' => $employee), 'Existing Factor account linked to Inventory directory user.');
        } catch (\Throwable $e) {
            return $this->inventoryFailure($e, 'employee link');
        }
    }

    public function gridSync()
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        $context = $this->getInventoryContext();
        $brandId = (string) $context['canonical_brand_id'];
        $branchId = (string) $context['branch_id'];
        $actorId = (int) $this->resolveInventoryErpUserId();
        $branches = $this->syncBranches($actorId, $brandId, $branchId);
        if (!$branches) {
            return $this->inventoryJsonError('No authorized Inventory branch is available for synchronization.', 403);
        }
        $payload = $this->jsonPayload();
        GridIdentitySync::beginModule('inventory');
        try {
            $state = GridIdentitySync::scopedBatch(array(
                'platform' => false,
                'brand_id' => $brandId,
                'branches' => $branches,
            ), !empty($payload['reset']));
        } catch (\Throwable $e) {
            return $this->inventoryFailure($e, 'grid sync');
        } finally {
            GridIdentitySync::endModule();
        }
        $state = $this->presentGridSync(is_array($state) ? $state : array());
        return $this->inventoryJsonSuccess($state, $this->gridSyncMessage($state));
    }

    /**
     * The selected branch, or every branch this actor administers in the brand.
     * A company-wide grant does not include another brand.
     *
     * @return array<int,string>
     */
    private function syncBranches($actorId, $brandId, $activeBranch)
    {
        $wide = false;
        $branches = array();
        try {
            $contexts = (new FactorApiV1Client())->contexts((int) $actorId, 'inventory');
        } catch (\Throwable $e) {
            $contexts = array();
        }
        foreach ($contexts as $context) {
            if (!is_array($context) || strcasecmp((string) ($context['brand_id'] ?? ''), (string) $brandId) !== 0) {
                continue;
            }
            if (!in_array(strtolower((string) ($context['access_level'] ?? '')), array('owner', 'admin'), true)) {
                continue;
            }
            $branch = trim((string) ($context['branch_id'] ?? ''));
            if ($branch === '' || preg_match('/^(all|all_branches|company|company-wide|company_wide)$/i', $branch)) {
                $wide = true;
                continue;
            }
            $branches[$branch] = $branch;
        }
        if (!$branches && $activeBranch !== '') {
            $branches[$activeBranch] = $activeBranch;
        }
        if (!$wide && $activeBranch !== '' && isset($branches[$activeBranch])) {
            return array($activeBranch);
        }
        return array_values($branches);
    }

    public function setAccess($employeeId = 0)
    {
        $error = $this->requireEmployeeAdmin();
        if ($error) {
            return $error;
        }
        try {
            $context = $this->getInventoryContext();
            $payload = $this->jsonPayload();
            $roles = isset($payload['roles']) && is_array($payload['roles']) ? $payload['roles'] : array();
            $employee = (new InventoryEmployeeAccessService())->setAccess(
                (int) $this->resolveInventoryErpUserId(),
                (string) $context['canonical_brand_id'],
                (string) $context['branch_id'],
                (int) $employeeId,
                (string) ($payload['access_status'] ?? 'none'),
                $roles
            );
            $message = (string) ($employee['access_status'] ?? '') === 'active'
                ? 'Inventory access is active for this employee.'
                : 'Inventory access was removed for this employee.';
            return $this->inventoryJsonSuccess(array('employee' => $employee), $message);
        } catch (\Throwable $e) {
            return $this->inventoryFailure($e, 'employee access');
        }
    }

    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private function presentGridSync(array $state)
    {
        $updated = (int) ($state['filled'] ?? ($state['synced_this_run'] ?? 0));
        $state['updated_records'] = $updated;
        $state['remaining_records'] = (int) ($state['remaining_missing_rows'] ?? 0);
        $state['unassigned_grids'] = (int) ($state['factor_without_grid'] ?? 0);
        $state['conflict_count'] = (int) ($state['conflict_count'] ?? 0);
        return $state;
    }

    /**
     * @param array<string,mixed> $state
     */
    private function gridSyncMessage(array $state)
    {
        $error = trim((string) ($state['last_error'] ?? ''));
        $job = (string) ($state['job_state'] ?? '');
        $updated = (int) ($state['updated_records'] ?? 0);
        if ($error !== '' || $job === 'failed') {
            return 'Inventory GRID synchronization reported a problem.';
        }
        if ((string) ($state['skipped'] ?? '') === 'busy') {
            return 'Inventory GRID synchronization is already running.';
        }
        if ($updated > 0) {
            return 'Inventory GRID synchronization saved verified GRID IDs.';
        }
        return 'Inventory GRID synchronization batch finished with no new GRID writes.';
    }

    /**
     * @return array<string,int|string>
     */
    private function factorTransportDiagnostic()
    {
        $trace = \App\Services\Factor\FactorUniversalApiClient::trace();
        $last = $trace ? $trace[count($trace) - 1] : array();
        return array(
            'factor_http_status' => (int) ($last['status'] ?? 0),
            'factor_transport' => (int) ($last['curl'] ?? 0),
            'factor_path' => (string) ($last['path'] ?? ''),
        );
    }

    /**
     * @return string
     */
    private function inventoryFailureReference($label, \Throwable $e)
    {
        try {
            $ref = 'INV-' . strtoupper(bin2hex(random_bytes(4)));
        } catch (\Throwable $ignored) {
            $ref = 'INV-' . strtoupper(substr(sha1(uniqid('', true)), 0, 8));
        }
        $transport = $this->factorTransportDiagnostic();
        log_message('error', 'Inventory ' . $label . ' ref=' . $ref
            . ' type=' . get_class($e)
            . ' factor_status=' . $transport['factor_http_status']
            . ' curl=' . $transport['factor_transport']
            . ' path=' . $transport['factor_path']);
        return $ref;
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function inventoryFailure(\Throwable $e, $label)
    {
        if ($e instanceof \InvalidArgumentException) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
        if ($e instanceof \App\Services\Inventory\InventoryAccessDeniedException) {
            return $this->inventoryJsonError($e->getMessage(), 403);
        }
        $ref = $this->inventoryFailureReference($label, $e);
        $message = trim($e->getMessage());
        $factor = $e instanceof \RuntimeException && (
            stripos($message, 'unavailable') !== false
            || stripos($message, 'Factor') !== false
        );
        $transport = $this->factorTransportDiagnostic();
        $debug = $this->inventoryDebug($label, $e, $ref, $transport);
        if (!$factor) {
            $safe = ($e instanceof \RuntimeException && $message !== '' && strlen($message) < 180)
                ? $message
                : 'The request could not be completed.';
            return $this->inventoryJsonError($safe . ' Reference ' . $ref . '.', 500, array(
                'reference' => $ref,
                'debug' => $debug,
            ));
        }
        if ($message === '') {
            $message = 'Factor identity verification is unavailable.';
        }
        return $this->inventoryJsonError(
            $message . ' (HTTP ' . $transport['factor_http_status'] . ', transport ' . $transport['factor_transport'] . '). Reference ' . $ref . '.',
            503,
            array(
                'reference' => $ref,
                'factor_http_status' => $transport['factor_http_status'],
                'factor_transport' => $transport['factor_transport'],
                'debug' => $debug,
            )
        );
    }

    /**
     * Sanitized console diagnostic. No credentials, identifiers, or SQL values.
     *
     * @param string $label
     * @param array<string,int|string> $transport
     * @return array<string,int|string>
     */
    private function inventoryDebug($label, \Throwable $e, $ref, array $transport)
    {
        $safe = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $e->getMessage());
        $safe = preg_replace('/\b\d{6,}\b/', '[number]', (string) $safe);
        $safe = trim(preg_replace('/\s+/', ' ', (string) $safe));
        if (strlen($safe) > 180) {
            $safe = substr($safe, 0, 180);
        }
        return array(
            'stage' => 'InventoryEmployeesApiController::' . $label,
            'class' => get_class($e),
            'file' => basename($e->getFile()),
            'line' => (int) $e->getLine(),
            'message' => $safe === '' ? 'empty' : $safe,
            'reference' => (string) $ref,
            'http' => (int) ($transport['factor_http_status'] ?? 0),
            'curl' => (int) ($transport['factor_transport'] ?? 0),
            'path' => (string) ($transport['factor_path'] ?? ''),
        );
    }
}

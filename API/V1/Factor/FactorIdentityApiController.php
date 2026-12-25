<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorEntryAuthorizationService;
use App\Services\Factor\FactorIdentityVerificationService;
use CodeIgniter\Controller;

/** PHP 7.4.33 compatible. */
class FactorIdentityApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Identity API is reachable.',
            'data' => array('api' => 'factor_identity', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function lookup()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->gridFirstPayload(array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array()));
        $action = strtolower(trim((string) ($payload['action'] ?? 'lookup')));
        $service = new FactorIdentityVerificationService();
        if ($action === 'grid-map') {
            $gridIds = $payload['grid_ids'] ?? array();
            if (is_string($gridIds)) {
                $gridIds = preg_split('/\s*,\s*/', $gridIds, -1, PREG_SPLIT_NO_EMPTY);
            }
            if (!is_array($gridIds)) {
                $gridIds = array();
            }
            $ids = array();
            if ($gridIds) {
                foreach ($gridIds as $gridId) {
                    $resolved = $this->resolveRequestSubject(array('grid_id' => $gridId));
                    if (!empty($resolved['ok']) && (int) $resolved['user_id'] > 0) {
                        $ids[] = (int) $resolved['user_id'];
                    }
                }
            } else {
                return $this->response->setStatusCode(403)->setJSON(array(
                    'success' => false,
                    'message' => 'GRID ID is required. Access is blocked.',
                    'error_code' => 'GRID_REQUIRED',
                    'source' => 'factor_api',
                ));
            }
            if (!$ids || count($ids) > 50) {
                return $this->response->setStatusCode(400)->setJSON(array(
                    'success' => false,
                    'message' => 'grid-map requires 1 to 50 explicit grid ids.',
                    'error_code' => 'INVALID_REQUEST',
                    'source' => 'factor_api',
                ));
            }
            $users = (new \App\Services\Factor\FactorGridIdentity())->mapIds($ids);
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'GRID mappings loaded.',
                'data' => array('users' => $users, 'count' => count($users)),
                'source' => 'factor_api',
                'timestamp' => date('c'),
            ));
        }
        if ($action === 'grid-sync-retry' && strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON(array(
                'success' => false,
                'message' => 'GRID synchronization retry must be a POST from a service credential.',
                'error_code' => 'INVALID_REQUEST',
                'source' => 'factor_api',
            ));
        }
        if ($action === 'grid-sync-status' || $action === 'grid-sync-retry') {
            $state = $action === 'grid-sync-retry'
                ? \App\Services\Grid\GridIdentitySync::tick(true)
                : \App\Services\Grid\GridIdentitySync::status();
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'GRID synchronization status.',
                'data' => array(
                    'result' => (string) ($state['last_result'] ?? ''),
                    'error' => (string) ($state['last_error'] ?? ''),
                    'filled' => (int) ($state['filled'] ?? 0),
                    'waiting' => (int) ($state['waiting'] ?? 0),
                    'last_table' => (string) ($state['last_table'] ?? ''),
                    'enabled_scope' => (string) ($state['enabled_scope'] ?? ''),
                    'employees_total' => (int) ($state['employees_total'] ?? 0),
                    'employees_linked' => (int) ($state['employees_linked'] ?? 0),
                    'employees_unlinked' => (int) ($state['employees_unlinked'] ?? 0),
                    'grid_populated' => (int) ($state['grid_populated'] ?? 0),
                    'grid_missing' => (int) ($state['grid_missing'] ?? 0),
                    'factor_without_grid' => (int) ($state['factor_without_grid'] ?? 0),
                    'failed_users' => (int) ($state['failed_users'] ?? 0),
                    'unresolved_users' => (int) ($state['unresolved_users'] ?? 0),
                    'conflict_count' => (int) ($state['conflict_count'] ?? 0),
                    'remaining' => (int) ($state['remaining_missing_rows'] ?? 0),
                    'last_success_at' => (int) ($state['last_success_at'] ?? 0),
                    'last_failure_at' => (int) ($state['last_failure_at'] ?? 0),
                    'last_failure_reason' => (string) ($state['last_failure_reason'] ?? ''),
                ),
                'source' => 'factor_api',
                'timestamp' => date('c'),
            ));
        }
        $proof = trim((string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        try {
            $claims = FactorActorProof::verifyClaims($proof);
        } catch (\RuntimeException $e) {
            log_message('error', 'Factor identity lookup actor proof configuration unavailable.');
            return $this->response->setStatusCode(503)->setJSON(array(
                'success' => false, 'message' => 'Factor access authentication is unavailable.',
                'error_code' => 'FACTOR_UNAVAILABLE', 'source' => 'factor_api',
            ));
        }
        if ($proof !== '' && empty($claims['user_id'])) {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('AUTHENTICATION_REQUIRED', 'A valid actor proof is required.'));
        }
        $requestedGrid = trim((string) ($payload['grid_id'] ?? ''));
        $requestedEmail = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($requestedGrid === '' && $requestedEmail === '') {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('GRID_REQUIRED', 'GRID ID is required. Access is blocked.'));
        }
        $actorUserId = (int) ($claims['user_id'] ?? 0);
        $bindActor = $actorUserId > 0 && $requestedGrid !== '' && empty($claims['legacy'])
            && strcmp((string) ($claims['grid_id'] ?? ''), $requestedGrid) === 0;
        $data = $service->lookup(
            0,
            $requestedEmail,
            $requestedGrid,
            $bindActor ? $actorUserId : 0,
            $bindActor ? ($claims['grid_id'] ?? null) : null
        );
        $error = (string) ($data['error_code'] ?? '');
        if (in_array($error, array('GRID_REQUIRED', 'GRID_MISMATCH', 'GRID_CONFLICT', 'UNKNOWN_GRID', 'UNKNOWN_USER', 'ACTOR_MISMATCH', 'MALFORMED_GRID'), true)) {
            $status = ($error === 'ACTOR_MISMATCH' || $error === 'GRID_REQUIRED') ? 403 : 422;
            return $this->response->setStatusCode($status)->setJSON(array(
                'success' => false,
                'message' => (string) ($data['message'] ?? 'Factor identity was rejected.'),
                'error_code' => $error,
                'data' => $data,
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => !empty($data['exists']) ? 'eFactor identity loaded.' : 'No eFactor account found.',
            'data' => $data,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    /**
     * Exact registered-account search. Phone is included here.
     * The lookup action accepts user id, email, and GRID ID only.
     */
    public function candidates()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getPost() ?: array());
        $identifier = strtolower(trim((string) ($payload['identifier'] ?? '')));
        $value = trim((string) ($payload['value'] ?? ''));
        $allowed = array('user_id', 'factor_user_id', 'id', 'email', 'grid_id', 'grid', 'mobile', 'phone');
        if (!in_array($identifier, $allowed, true) || $value === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'An identifier type and value are required.',
                'error_code' => 'INVALID_REQUEST',
                'source' => 'factor_api',
            ));
        }
        try {
            $rows = (new FactorIdentityVerificationService())->lookupCandidates($identifier, $value);
        } catch (\Throwable $e) {
            log_message('error', 'Factor identity candidates failed: ' . get_class($e) . ' at ' . basename($e->getFile()) . ':' . (int) $e->getLine());
            return $this->response->setStatusCode(503)->setJSON(array(
                'success' => false,
                'message' => 'Factor identity verification is unavailable.',
                'error_code' => 'LOOKUP_UNAVAILABLE',
                'data' => array('users' => array()),
                'source' => 'factor_api',
            ));
        }
        $users = array();
        foreach ($rows as $row) {
            if (!is_array($row) || (int) ($row['id'] ?? 0) <= 0) {
                continue;
            }
            $users[] = array(
                'id' => (int) $row['id'],
                'first_name' => (string) ($row['first_name'] ?? ''),
                'last_name' => (string) ($row['last_name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'deleted' => (int) ($row['deleted'] ?? 0),
                'disable_login' => (int) ($row['disable_login'] ?? 0),
                'grid_id' => $row['grid_id'] ?? null,
            );
            if (count($users) >= 5) {
                break;
            }
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $users ? 'Factor accounts loaded.' : 'No Factor account found.',
            'data' => array('users' => $users, 'count' => count($users)),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    /**
     * Display names for an actor already allowed into the brand.
     */
    public function labels()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $actorUserId = FactorActorProof::verify((string) ($this->request->getHeaderLine('X-Factor-Actor-Proof') ?? ''));
        if ($actorUserId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'A trusted acting user is required.',
                'error_code' => 'AUTHENTICATION_REQUIRED',
                'data' => null,
                'source' => 'factor_api',
            ));
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $postedUser = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0);
        if ($postedUser > 0 && $postedUser !== $actorUserId) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'The caller cannot act as a different user.',
                'error_code' => 'ACTOR_MISMATCH',
                'data' => null,
                'source' => 'factor_api',
            ));
        }
        $brandId = strtoupper(trim((string) ($payload['brand_id'] ?? '')));
        $moduleKey = strtolower(trim((string) ($payload['module_key'] ?? 'hrms')));
        if ($brandId === '' || $moduleKey === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'Brand and module are required.',
                'error_code' => 'INVALID_REQUEST',
                'data' => null,
                'source' => 'factor_api',
            ));
        }
        $decision = (new FactorEntryAuthorizationService())->decide(
            $actorUserId,
            (string) ($payload['email'] ?? ''),
            $brandId,
            (string) ($payload['branch_id'] ?? ''),
            $moduleKey
        );
        if (empty($decision['allowed'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($decision['message'] ?? 'Factor access was denied.'),
                'error_code' => (string) ($decision['denial_reason'] ?? 'MODULE_ACCESS_DENIED'),
                'data' => array('labels' => array()),
                'source' => 'factor_api',
            ));
        }
        $payload = $this->gridFirstPayload($payload);
        $gridIds = isset($payload['grid_ids']) && is_array($payload['grid_ids']) ? $payload['grid_ids'] : array();
        $unique = array();
        if ($gridIds) {
            foreach ($gridIds as $gridId) {
                $resolved = $this->resolveRequestSubject(array('grid_id' => $gridId));
                if (!empty($resolved['ok']) && (int) $resolved['user_id'] > 0) {
                    $unique[(int) $resolved['user_id']] = (int) $resolved['user_id'];
                }
            }
        } else {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'GRID ID is required. Access is blocked.',
                'error_code' => 'GRID_REQUIRED',
                'data' => array('labels' => array()),
                'source' => 'factor_api',
            ));
        }
        if (count($unique) > 200) {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'A display-name request can include at most 200 users.',
                'error_code' => 'INVALID_REQUEST',
                'data' => array('labels' => array()),
                'source' => 'factor_api',
            ));
        }
        $labels = (new FactorIdentityVerificationService())->displayLabelsForBrand($brandId, array_values($unique), $actorUserId);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Display names loaded.',
            'data' => array(
                'brand_id' => (string) ($decision['brand_id'] ?? $brandId),
                'labels' => $labels,
                'count' => count($labels),
            ),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}

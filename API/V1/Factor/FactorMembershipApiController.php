<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorMembershipVerificationService;
use CodeIgniter\Controller;

/** PHP 7.4.33 compatible. */
class FactorMembershipApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Membership API is reachable.',
            'data' => array('api' => 'factor_membership', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function check()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $service = new FactorMembershipVerificationService();
        $data = $service->check(
            (int) $subject['user_id'],
            (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
            (string) ($payload['branch_id'] ?? $payload['branch_code'] ?? '')
        );
        $data['user_id'] = (int) $subject['user_id'];
        $data['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Membership check complete.',
            'data' => $data,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function listMemberships()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $service = new FactorMembershipVerificationService();
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Memberships loaded.',
            'data' => array(
                'user_id' => $userId,
                'grid_id' => $subject['grid_id'],
                'memberships' => $service->listForUser($userId),
            ),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function branches()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '');
        if (trim($brandId) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id and brand_id are required.',
                'source' => 'factor_api',
            ));
        }
        $result = (new \App\Services\Factor\FactorAuthorizationService())->listAuthorizedBranches($userId, $brandId);
        $result['user_id'] = $userId;
        $result['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => !empty($result['ok']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => $result,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function branchStatus()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getPost() ?: array());
        $brandId = (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? $payload['branch_code'] ?? '');
        if (trim($brandId) === '' || trim($branchId) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'brand_id and branch_id are required.',
                'source' => 'factor_api',
            ));
        }
        $active = (new \App\Services\Factor\FactorAuthorizationService())->branchIsActiveInBrand($brandId, $branchId);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $active ? 'Branch is active.' : 'Branch is not active for this brand.',
            'data' => array('active' => (bool) $active, 'brand_id' => $brandId, 'branch_id' => $branchId),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function company()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getPost() ?: array());
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $brandId = (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '');
        if (trim($brandId) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id and brand_id are required.',
                'source' => 'factor_api',
            ));
        }
        $row = (new \App\Services\Factor\FactorBankService())->membershipFor((int) $subject['user_id'], $brandId);
        $row['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => true,
            'message' => !empty($row['belongs']) ? 'Company membership loaded.' : 'No company membership.',
            'data' => $row,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function authorize()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $actor = \App\Services\Factor\FactorRequestIdentity::resolveActorFromProof((string) ($this->request->getHeaderLine('X-Factor-Actor-Proof') ?? ''));
        if (empty($actor['ok'])) {
            return $this->identityFailure($actor);
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $postedUser = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0);
        if ($postedUser > 0 && $postedUser !== (int) $actor['user_id']) {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('ACTOR_MISMATCH', 'The caller cannot authorize a different user.'));
        }
        if (array_key_exists('grid_id', $payload)) {
            $self = $this->resolveRequestSubject(array(
                'user_id' => (int) $actor['user_id'],
                'grid_id' => $payload['grid_id'],
            ));
            if (empty($self['ok']) || (int) $self['user_id'] !== (int) $actor['user_id']) {
                return $this->identityFailure(empty($self['ok']) ? $self : \App\Services\Factor\FactorRequestIdentity::fail('ACTOR_MISMATCH', 'The caller cannot authorize a different user.'));
            }
        }
        $this->rememberVerifiedGrid($actor);
        $userId = (int) $actor['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        if (trim($brandId) === '' || trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'brand_id and module_key are required.',
                'error_code' => 'INVALID_REQUEST',
                'data' => null,
                'source' => 'factor_api',
            ));
        }
        $result = (new \App\Services\Factor\FactorAuthorizationService())->authorizeModule($userId, $brandId, $branchId, $moduleKey);
        $result['user_id'] = $userId;
        $result['grid_id'] = $actor['grid_id'];
        $allowed = !empty($result['allowed']);
        return $this->response->setStatusCode($allowed ? 200 : 403)->setJSON(array(
            'success' => $allowed,
            'message' => (string) ($result['message'] ?? ''),
            'error_code' => $allowed ? '' : (string) ($result['reason_code'] ?? 'MODULE_ACCESS_DENIED'),
            'data' => $result,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}

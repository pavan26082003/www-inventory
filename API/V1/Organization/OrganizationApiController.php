<?php

namespace Api\V1\Organization;

use App\Controllers\Security_Controller;
use App\Services\ControlCenter\FactorOrganizationReader;
use Config\OrganizationService;

/**
 * Read-only Factor organization API.
 * /api/v1/organization/*
 * Browser calls use the signed-in session. Server calls use the organization token.
 * A user id in the query string is ignored.
 * PHP 7.4 compatible.
 */
class OrganizationApiController extends Security_Controller
{
    /** @var FactorOrganizationReader */
    private $organization;

    public function __construct()
    {
        parent::__construct(false);
        $this->organization = new FactorOrganizationReader();
    }

    public function companies()
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            return $this->error(401, 'unauthenticated', 'Sign in is required.');
        }
        return $this->respond($this->organization->listCompanies($userId));
    }

    public function company($companyId = '')
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            return $this->error(401, 'unauthenticated', 'Sign in is required.');
        }
        return $this->respond($this->organization->getCompany($userId, $companyId));
    }

    public function branches($companyId = '')
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            return $this->error(401, 'unauthenticated', 'Sign in is required.');
        }
        return $this->respond($this->organization->listBranches($userId, $companyId));
    }

    public function branch($branchId = '')
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            return $this->error(401, 'unauthenticated', 'Sign in is required.');
        }
        return $this->respond($this->organization->getBranch($userId, $branchId));
    }

    public function branchMembership($companyId = '', $branchId = '')
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            return $this->error(401, 'unauthenticated', 'Sign in is required.');
        }
        return $this->respond($this->organization->branchBelongsToCompany($userId, $companyId, $branchId));
    }

    /**
     * @return int
     */
    private function sessionUserId()
    {
        if (!isset($this->login_user) || empty($this->login_user->id)) {
            return 0;
        }
        return (int) $this->login_user->id;
    }

    /**
     * Service token and session are separate. Query-string user ids are never accepted.
     *
     * @return int
     */
    private function actorUserId()
    {
        $expected = OrganizationService::token();
        $provided = (string) $this->request->getHeaderLine('X-Factor-Organization-Token');
        if ($expected !== '' && $provided !== '' && hash_equals($expected, $provided)) {
            return (int) $this->request->getHeaderLine('X-Factor-User-Id');
        }
        return $this->sessionUserId();
    }

    /**
     * @param array $result
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function respond(array $result)
    {
        if (empty($result['ok'])) {
            $error = isset($result['error']) && is_array($result['error']) ? $result['error'] : array();
            return $this->error($this->statusForCode((string) ($error['code'] ?? '')), (string) ($error['code'] ?? 'organization_error'), (string) ($error['message'] ?? 'Organization request failed.'));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'data' => $result['data'],
        ));
    }

    /**
     * @param int $status
     * @param string $code
     * @param string $message
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function error($status, $code, $message)
    {
        return $this->response->setStatusCode($status)->setJSON(array(
            'success' => false,
            'error' => array(
                'code' => $code,
                'message' => $message,
            ),
        ));
    }

    /**
     * @param string $code
     * @return int
     */
    private function statusForCode($code)
    {
        if ($code === 'unauthenticated' || $code === 'unverified_user') {
            return 401;
        }
        if ($code === 'company_forbidden' || $code === 'branch_forbidden') {
            return 403;
        }
        if ($code === 'organization_unavailable') {
            return 503;
        }
        return 422;
    }
}

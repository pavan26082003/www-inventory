<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorAttendanceScopeService;
use App\Services\Factor\FactorAuthorizationService;
use CodeIgniter\Controller;

/**
 * API-key reads for Factor authorization and attendance scope.
 * HRMS sends the request. Factor services make the decision.
 * PHP 7.4 compatible.
 */
class FactorDirectoryApiController extends Controller
{
    use FactorApiAuthTrait;

    public function owner()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $subject = $this->directorySubject();
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($this->request->getGet('brand_id') ?? '');
        $auth = new FactorAuthorizationService();
        return $this->ok(array(
            'is_brand_owner' => $auth->isBrandOwner($userId, $brandId),
            'is_control_center_super_admin' => $auth->isControlCenterSuperAdmin($userId),
            'user_id' => $userId,
            'grid_id' => $subject['grid_id'],
        ));
    }

    public function modules()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $subject = $this->directorySubject();
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $auth = new FactorAuthorizationService();
        $data = $auth->listAssignedModules(
            (int) $subject['user_id'],
            (string) ($this->request->getGet('brand_id') ?? '')
        );
        if (is_array($data)) {
            $data['user_id'] = (int) $subject['user_id'];
            $data['grid_id'] = $subject['grid_id'];
        }
        return $this->ok(is_array($data) ? $data : array());
    }

    public function branches()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $subject = $this->directorySubject();
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $auth = new FactorAuthorizationService();
        $data = $auth->listAuthorizedBranches(
            (int) $subject['user_id'],
            (string) ($this->request->getGet('brand_id') ?? '')
        );
        if (is_array($data)) {
            $data['user_id'] = (int) $subject['user_id'];
            $data['grid_id'] = $subject['grid_id'];
        }
        return $this->ok(is_array($data) ? $data : array());
    }

    public function grant()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $subject = $this->directorySubject();
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $auth = new FactorAuthorizationService();
        $row = $auth->authorizeAsGrant(
            (int) $subject['user_id'],
            (string) ($this->request->getGet('brand_id') ?? ''),
            (string) ($this->request->getGet('branch_id') ?? ''),
            (string) ($this->request->getGet('module_key') ?? 'hrms')
        );
        $row = is_array($row) ? $row : array();
        $row['user_id'] = (int) $subject['user_id'];
        $row['grid_id'] = $subject['grid_id'];
        return $this->ok($row);
    }

    public function branchNames()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $auth = new FactorAuthorizationService();
        return $this->ok(array('names' => $auth->branchNamesByIds($this->idList('branch_ids'))));
    }

    public function identities()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $auth = new FactorAuthorizationService();
        $ids = array();
        $gridIds = $this->idList('grid_ids');
        if (!$gridIds) {
            $gridIds = $this->idList('grid_id');
        }
        foreach ($gridIds as $gridId) {
            $resolved = $this->resolveRequestSubject(array('grid_id' => $gridId));
            if (!empty($resolved['ok']) && (int) $resolved['user_id'] > 0) {
                $ids[] = (string) (int) $resolved['user_id'];
            }
        }
        if (!$gridIds) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'GRID ID is required. Access is blocked.',
                'error_code' => 'GRID_REQUIRED',
                'source' => 'factor_api',
            ));
        }
        $rows = $auth->userIdentitiesByIds($ids);
        return $this->ok(array('users' => is_array($rows) ? array_values($rows) : array()));
    }

    public function attendanceScope()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $brand = trim((string) ($this->request->getGet('brand_id') ?? ''));
        $branch = trim((string) ($this->request->getGet('branch_id') ?? ''));
        $service = new FactorAttendanceScopeService();
        try {
            $rows = $service->activePairs($brand !== '' ? $brand : null, $branch !== '' ? $branch : null);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(503)->setJSON(array(
                'success' => false,
                'message' => 'Factor attendance scope is unavailable.',
                'source' => 'factor_api',
            ));
        }
        $pairs = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrand = (string) ($row['brand_id'] ?? '');
            $rowBranch = (string) ($row['branch_id'] ?? '');
            $row['subscribed'] = $service->subscribed($rowBrand, $rowBranch);
            $pairs[] = $row;
        }
        return $this->ok(array('pairs' => $pairs));
    }

    /**
     * @return array<string,mixed>
     */
    private function directorySubject()
    {
        return $this->resolveRequestSubject($this->requestPayload());
    }

    /**
     * @param string $key
     * @return array<int,string>
     */
    private function idList($key)
    {
        $raw = $this->request->getGet($key);
        $items = array();
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $text = trim((string) $raw);
            if ($text !== '') {
                $items = explode(',', $text);
            }
        }
        $out = array();
        foreach ($items as $item) {
            $value = trim((string) $item);
            if ($value === '') {
                continue;
            }
            $out[] = $value;
            if (count($out) >= 40) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function ok(array $data)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor directory loaded.',
            'data' => $data,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}

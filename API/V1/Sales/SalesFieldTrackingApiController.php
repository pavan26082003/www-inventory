<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesFieldTrackingPolicyService;

class SalesFieldTrackingApiController extends SalesBaseController
{
    public function alerts()
    {
        try {
            return $this->salesJsonSuccess((new SalesFieldTrackingPolicyService())->listAlerts($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function acknowledge($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $note = (string) ($payload['note'] ?? $payload['reason'] ?? '');
            return $this->salesJsonSuccess(
                (new SalesFieldTrackingPolicyService())->acknowledge($this->getSalesContext(), (int) $id, $note),
                'Stationary notice acknowledged.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function authorize()
    {
        try {
            $context = $this->getSalesContext();
            $payload = $this->salesPayload();
            $module = strtolower(trim((string) ($payload['source_module'] ?? 'crm')));
            if (!in_array($module, array('crm', 'sales'), true)) {
                throw new \RuntimeException('Sales can only authorize its own tracking sessions.', 403);
            }
            $brand = trim((string) ($context['factor_brand_id'] ?? ''));
            $userId = (int) ($context['user_id'] ?? 0);
            if ($brand === '' || $userId <= 0) {
                throw new \RuntimeException('A Factor brand is required before tracking can be read.', 403);
            }
            $branch = trim((string) ($context['factor_branch_id'] ?? ''));
            $accessScope = strtolower(trim((string) ($context['access_scope'] ?? 'own')));
            $wide = !empty($context['is_admin']) || in_array($accessScope, array('organisation', 'company', 'brand'), true);
            $grantBranch = $branch;
            $scope = 'subjects';
            $subjects = array('factor' => array($userId), 'hrms' => array());
            if ($wide) {
                $scope = 'brand';
                $subjects = array('factor' => array(), 'hrms' => array());
            } elseif ($accessScope === 'team') {
                $subjects['factor'] = $this->salesTeamFactorIds($context, $userId);
            } elseif ($accessScope === 'branch' && $branch !== '') {
                $grantBranch = $branch;
            }
            $grant = (new \App\Libraries\ERPTracking\TrackingAuthorization())->issue(array(
                'source_module' => $module,
                'purpose' => 'field_work',
                'holder_factor_user_id' => $userId,
                'grid_id' => (string) ($context['grid_id'] ?? ''),
                'brand_id' => $brand,
                'branch_id' => $grantBranch,
                'operations' => 'live,read',
                'scope' => $scope,
                'subject_ids' => $subjects,
                'ttl_seconds' => 900,
            ));
            return $this->salesJsonSuccess($grant, 'Tracking authorization issued.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function review($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $note = (string) ($payload['note'] ?? '');
            return $this->salesJsonSuccess(
                (new SalesFieldTrackingPolicyService())->review($this->getSalesContext(), (int) $id, $note),
                'Stationary notice reviewed.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    /**
     * Sales team member ids are Factor user ids. Failure keeps the caller only.
     *
     * @param array<string,mixed> $context
     * @return array<int,int>
     */
    private function salesTeamFactorIds(array $context, int $userId): array
    {
        $ids = $userId > 0 ? array($userId => $userId) : array();
        $teamIds = isset($context['team_ids']) && is_array($context['team_ids']) ? $context['team_ids'] : array();
        $cleanTeams = array();
        foreach ($teamIds as $teamId) {
            $teamId = (int) $teamId;
            if ($teamId > 0) {
                $cleanTeams[] = $teamId;
            }
        }
        if (empty($cleanTeams)) {
            return array_values($ids);
        }
        try {
            $model = new \App\Models\Sales\SalesBaseModel();
            if (!$model->tableExists('sales_team_members')) {
                return array_values($ids);
            }
            $rows = $model->db()->table('sales_team_members')->select('user_id')
                ->whereIn('team_id', $cleanTeams)->where('status', 'active')->get()->getResultArray();
            foreach ($rows as $row) {
                $memberId = (int) ($row['user_id'] ?? 0);
                if ($memberId > 0) {
                    $ids[$memberId] = $memberId;
                }
            }
        } catch (\Throwable $e) {
            return array_values($ids);
        }
        return array_values($ids);
    }
}

<?php

namespace App\Services\CustomerSupport;

/**
 * Resolve Customer Support workspaces from verified Factor brand authorization.
 * Never treats is_default as proof of access for all users.
 * PHP 7.4.33 compatible.
 */
class WorkspaceResolutionService
{
    /** @var SupportWorkspaceService */
    protected $workspaces;

    /** @var SupportWorkspaceModel */
    protected $workspaceModel;

    public function __construct()
    {
        $this->workspaces = new SupportWorkspaceService();
        $this->workspaceModel = new \App\Models\CustomerSupport\SupportWorkspaceModel();
    }

    /**
     * Resolve the workspace a Factor user may enter.
     *
     * Priority:
     * 1) Explicit Factor brand_id request (must be authorized)
     * 2) Session-selected workspace (must still pass Factor entry)
     * 3) Single authorized canonical workspace
     * 4) Otherwise require selection / deny — never force a specific brand via is_default
     *
     * @param int|string $factorUserId
     * @param string $requestedBrandCode BR… or empty
     * @param int $requestedWorkspaceId
     * @param array $identity
     * @return array workspace + entry decision
     */
    public function resolveForFactorUser($factorUserId, $requestedBrandCode = '', $requestedWorkspaceId = 0, array $identity = array())
    {
        unset($requestedWorkspaceId);
        $email = isset($identity['email']) ? (string) $identity['email'] : '';
        $requestedBranch = isset($identity['factor_branch_id']) ? (string) $identity['factor_branch_id'] : '';
        $decision = (new CustomerSupportEntryContextResolver())->resolve(
            $factorUserId,
            $email,
            $requestedBrandCode,
            $requestedBranch
        );
        if (empty($decision['allowed']) || empty($decision['workspace']) || !is_array($decision['workspace'])) {
            $this->clearSessionWorkspaceId();
            throw new \RuntimeException(
                isset($decision['message']) && trim((string) $decision['message']) !== ''
                    ? (string) $decision['message']
                    : 'Customer Support entry was not authorized for the selected brand and branch.'
            );
        }

        $workspace = $decision['workspace'];
        $workspace['entry'] = isset($decision['entry']) && is_array($decision['entry'])
            ? $decision['entry']
            : array();
        $this->persistSessionWorkspaceId(isset($workspace['id']) ? (int) $workspace['id'] : 0);

        return $workspace;
    }

    /**
     * @param int|string $factorUserId
     * @param array $identity
     * @return array list of workspaces with allowed entry decisions
     */
    public function listAuthorizedCanonicalWorkspaces($factorUserId, array $identity = array())
    {
        $out = array();
        foreach ($this->workspaceModel->listActiveWorkspaces() as $row) {
            $mode = isset($row['organization_mode']) ? (string) $row['organization_mode'] : '';
            if ($mode !== 'canonical') {
                continue;
            }
            $brand = isset($row['brand_id']) ? OrganizationId::normalizeBrand($row['brand_id']) : '';
            if ($brand === '') {
                continue;
            }
            try {
                $workspace = $this->workspaces->requireCanonicalWorkspaceByFactorBrand($brand);
                $result = $this->decide($workspace, $factorUserId, $identity);
                if (!empty($result['entry']['allowed'])) {
                    $out[] = $result;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $out;
    }

    /**
     * @param array $workspace
     * @param mixed $factorUserId
     * @param array $identity
     * @return array
     */
    protected function decide(array $workspace, $factorUserId, array $identity)
    {
        $entry = (new ApplicationEntryService())->decideForWorkspace($workspace, $factorUserId, $identity);
        $workspace['entry'] = $entry;
        if (!empty($entry['allowed'])) {
            $this->persistSessionWorkspaceId(isset($workspace['id']) ? (int) $workspace['id'] : 0);
        }

        return $workspace;
    }

    /**
     * @return int
     */
    protected function sessionWorkspaceId()
    {
        try {
            if (function_exists('session')) {
                return (int) session()->get('cs_workspace_id');
            }
        } catch (\Throwable $e) {
        }

        return 0;
    }

    /**
     * @param int $workspaceId
     * @return void
     */
    protected function persistSessionWorkspaceId($workspaceId)
    {
        $workspaceId = (int) $workspaceId;
        if ($workspaceId <= 0) {
            return;
        }
        try {
            if (function_exists('session')) {
                session()->set('cs_workspace_id', $workspaceId);
                // Retire legacy numeric brand session key.
                session()->remove('cs_brand_id');
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * @return void
     */
    protected function clearSessionWorkspaceId()
    {
        try {
            if (function_exists('session')) {
                session()->remove('cs_workspace_id');
                session()->remove('cs_brand_id');
            }
        } catch (\Throwable $e) {
        }
    }
}

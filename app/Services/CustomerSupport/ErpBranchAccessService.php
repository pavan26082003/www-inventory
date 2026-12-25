<?php

namespace App\Services\CustomerSupport;

use Config\ERP_Database;
use mysqli;

/**
 * ERP branch authorization for Customer Support.
 *
 * factor_db2.branches  = which branches exist (READ ONLY from CS)
 * erp_db               = which ERP/factor user may access which factor branch
 * customer_support     = workflow data scoped by validated branch_id
 *
 * IMPORTANT:
 * Existing erp_user_brand_access.branch_id references erp_branches under
 * ERP-local brand IDs (1/2/3), NOT factor_db2.branches under factor brand
 * IDs (27/79). Those ID spaces are incompatible.
 *
 * This service therefore uses the ERP-owned table:
 *
 *     erp_user_branch_access
 *
 * keyed by factor brand_id + factor branch_id.
 *
 * PHP 7.4.33 compatible.
 */
class ErpBranchAccessService
{
    const TABLE = 'erp_user_branch_access';

    /** @var mysqli|null */
    protected $db;

    /** @var bool|null */
    protected $tableReady;

    /**
     * @return mysqli
     */
    protected function connection()
    {
        if ($this->db instanceof mysqli && @$this->db->ping()) {
            return $this->db;
        }

        $this->db = ERP_Database::connect();

        return $this->db;
    }

    /**
     * @return bool
     */
    public function isReady()
    {
        if ($this->tableReady !== null) {
            return $this->tableReady;
        }

        try {
            $db = $this->connection();
            $result = $db->query(
                "SHOW TABLES LIKE '" . self::TABLE . "'"
            );
            $this->tableReady = ($result && $result->num_rows > 0);
            if ($result) {
                $result->free();
            }
        } catch (\Throwable $e) {
            $this->tableReady = false;
            log_message(
                'error',
                'Customer Support ERP branch access table check failed: '
                . $e->getMessage()
            );
        }

        return $this->tableReady;
    }

    /**
     * Validate Factor branch master (BH…) under Factor brand (BR…).
     * ERP numeric branch tables are incompatible with Factor BH PKs — Factor
     * membership/module grant at workspace entry is the authorization source.
     *
     * @param string|int|null $factorUserId
     * @param mixed $brandId Factor BR… code (preferred) or legacy numeric
     * @param mixed $branchId Factor BH… code
     * @return array{ok:bool,message:string,branch_id:?string}
     */
    public function authorizeBranchForUser($factorUserId, $brandId, $branchId)
    {
        $brandCode = OrganizationId::normalizeBrand($brandId);
        $branchCode = OrganizationId::normalizeBranch($branchId);
        if ($branchCode === 'all') {
            $branchCode = '';
        }

        if ($brandCode === '') {
            return array(
                'ok' => false,
                'message' => 'No verified Factor brand (BR…) is active for branch scope.',
                'branch_id' => null
            );
        }

        if ($branchCode === '') {
            return array(
                'ok' => true,
                'message' => 'Brand-wide / unspecified branch scope.',
                'branch_id' => null
            );
        }

        $resolver = new BranchResolver();
        if (!$resolver->belongsToBrand($branchCode, $brandCode)) {
            return array(
                'ok' => false,
                'message' =>
                    'The selected branch does not belong to the current Customer Support brand.',
                'branch_id' => null
            );
        }

        if (!$resolver->isActive($branchCode)) {
            return array(
                'ok' => false,
                'message' => 'The selected branch is not active.',
                'branch_id' => null
            );
        }

        $userId = (int) $factorUserId;
        if ($userId <= 0) {
            return array(
                'ok' => false,
                'message' => 'An authenticated Factor user is required for branch access.',
                'branch_id' => null
            );
        }

        // Factor BH… keys are not stored in erp_user_branch_access. Workspace
        // entry already required Factor module grant; brand ownership of BH is enough here.
        return array(
            'ok' => true,
            'message' => 'Branch authorized against Factor brand catalog.',
            'branch_id' => $branchCode
        );
    }

    /**
     * @param int $userId factor / ERP user id
     * @param int $brandId factor brand id
     * @param int $branchId factor branch id
     * @return bool
     */
    public function userHasBranchAccess($userId, $brandId, $branchId)
    {
        $userId = (int) $userId;
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;

        if ($userId <= 0 || $brandId <= 0 || $branchId <= 0) {
            return false;
        }

        if (!$this->isReady()) {
            return false;
        }

        $db = $this->connection();
        $sql = '
            SELECT id
            FROM `' . self::TABLE . '`
            WHERE user_id = ?
              AND brand_id = ?
              AND access_status = \'active\'
              AND (branch_id = ? OR branch_id IS NULL)
            LIMIT 1
        ';

        $statement = $db->prepare($sql);
        if (!$statement) {
            log_message(
                'error',
                'Unable to prepare ERP branch access query: ' . $db->error
            );
            return false;
        }

        $statement->bind_param('iii', $userId, $brandId, $branchId);
        if (!$statement->execute()) {
            $statement->close();
            return false;
        }

        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        if ($result) {
            $result->free();
        }
        $statement->close();

        return !empty($row);
    }

    /**
     * Authorized factor branch IDs for a user inside a brand.
     *
     * Empty array means no specific grants (brand-wide ticket work only).
     * When a NULL branch_id grant exists, returns all active brand branches.
     *
     * @param int $userId
     * @param int $brandId
     * @return array
     */
    public function listAuthorizedBranchIds($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = (int) $brandId;
        if ($userId <= 0 || $brandId <= 0 || !$this->isReady()) {
            return array();
        }

        $db = $this->connection();
        $sql = '
            SELECT branch_id
            FROM `' . self::TABLE . '`
            WHERE user_id = ?
              AND brand_id = ?
              AND access_status = \'active\'
        ';

        $statement = $db->prepare($sql);
        if (!$statement) {
            return array();
        }

        $statement->bind_param('ii', $userId, $brandId);
        if (!$statement->execute()) {
            $statement->close();
            return array();
        }

        $result = $statement->get_result();
        $specific = array();
        $hasAll = false;

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                if ($row['branch_id'] === null || $row['branch_id'] === '') {
                    $hasAll = true;
                    break;
                }
                $specific[(int) $row['branch_id']] = true;
            }
            $result->free();
        }
        $statement->close();

        $resolver = new BranchResolver();
        $brandBranches = $resolver->findByBrandId($brandId, true);

        if ($hasAll) {
            $ids = array();
            foreach ($brandBranches as $branch) {
                $bh = OrganizationId::normalizeBranch(isset($branch['id']) ? $branch['id'] : '');
                if ($bh !== '' && $bh !== 'all') {
                    $ids[] = $bh;
                }
            }
            return $ids;
        }

        $allowed = array();
        foreach ($brandBranches as $branch) {
            $bh = OrganizationId::normalizeBranch(isset($branch['id']) ? $branch['id'] : '');
            if ($bh !== '' && $bh !== 'all' && (isset($specific[$bh]) || isset($specific[(int) $branch['id']]))) {
                $allowed[] = $bh;
            }
        }

        return $allowed;
    }
}

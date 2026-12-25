<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\WorkforceAuthorityModel;

/**
 * Brand-scoped workforce authority activation / rollback.
 * Never derives authority from browser-only state.
 * Does not auto-activate production brands.
 * PHP 7.4 compatible.
 */
class WorkforceAuthorityService
{
    /** @var WorkforceAuthorityModel */
    protected $authority;

    /** @var WorkforceReconciliationService */
    protected $reconciliation;

    /** @var OrganizationModel */
    protected $organization;

    public function __construct(
        ?WorkforceAuthorityModel $authority = null,
        ?WorkforceReconciliationService $reconciliation = null,
        ?OrganizationModel $organization = null
    ) {
        $this->authority = $authority !== null ? $authority : new WorkforceAuthorityModel();
        $this->reconciliation = $reconciliation !== null ? $reconciliation : new WorkforceReconciliationService();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
    }

    /**
     * @return array
     */
    public function getStatus($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $row = $this->authority->getForBrand($brandId);
        $source = $this->authority->getSource($brandId);
        $readiness = $this->reconciliation->assessReadiness($brandId);
        $banner = $source === WorkforceAuthorityModel::SOURCE_POSITIONS
            ? 'Positions & Seats are authoritative.'
            : 'Position workforce is in reconciliation mode.';

        return array(
            'brand_id' => $brandId,
            'authority_source' => $source,
            'authority_label' => $source === WorkforceAuthorityModel::SOURCE_POSITIONS
                ? 'Positions & Seats'
                : 'Legacy Headcount',
            'banner' => $banner,
            'row' => $row,
            'readiness' => $readiness,
            'can_activate' => ($readiness['status'] ?? '') === 'READY' && $source !== WorkforceAuthorityModel::SOURCE_POSITIONS,
            'can_rollback' => $source === WorkforceAuthorityModel::SOURCE_POSITIONS,
            'recruitment_note' => 'Recruitment Workforce continues using hrms_headcount_plans until a future cutover.',
        );
    }

    /**
     * Activate positions authority when READY. Mandatory reason + confirmation flag.
     *
     * @return array
     */
    public function activatePositions($brandId, int $actorEmployeeId, string $reason, bool $confirmed): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $reason = trim($reason);
        if (!$confirmed) {
            return array('success' => false, 'message' => 'Confirmation required to activate Position Workforce Authority.');
        }
        if ($reason === '') {
            return array('success' => false, 'message' => 'Mandatory reason required.');
        }
        if (!$this->authority->tableReady()) {
            return array('success' => false, 'message' => 'Workforce authority table not installed.');
        }

        $before = $this->authority->getForBrand($brandId);
        if ($this->authority->getSource($brandId) === WorkforceAuthorityModel::SOURCE_POSITIONS) {
            return array('success' => true, 'already_active' => true, 'message' => 'Positions authority already active.', 'status' => $this->getStatus($brandId));
        }

        $readiness = $this->reconciliation->assessReadiness($brandId);
        if (($readiness['status'] ?? '') !== 'READY') {
            return array(
                'success' => false,
                'message' => 'Cannot activate while readiness is NOT_READY.',
                'readiness' => $readiness,
                'code' => 'NOT_READY',
            );
        }

        $now = date('Y-m-d H:i:s');
        $this->authority->upsert($brandId, array(
            'authority_source' => WorkforceAuthorityModel::SOURCE_POSITIONS,
            'activated_at' => $now,
            'activated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'activation_reason' => $reason,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'rolled_back_at' => null,
            'rolled_back_by_user_id' => null,
            'rollback_reason' => null,
        ));

        $after = $this->authority->getForBrand($brandId);
        $this->audit($brandId, $actorEmployeeId, 'workforce.authority.activated', $brandId, $before, $after, $reason);

        return array(
            'success' => true,
            'message' => 'Position Workforce Authority activated for this brand.',
            'status' => $this->getStatus($brandId),
        );
    }

    /**
     * Controlled rollback to legacy_headcount while Recruitment not permanently migrated.
     *
     * @return array
     */
    public function rollbackToLegacy($brandId, int $actorEmployeeId, string $reason, bool $confirmed): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $reason = trim($reason);
        if (!$confirmed) {
            return array('success' => false, 'message' => 'Confirmation required to rollback authority.');
        }
        if ($reason === '') {
            return array('success' => false, 'message' => 'Mandatory reason required.');
        }
        if (!$this->authority->tableReady()) {
            return array('success' => false, 'message' => 'Workforce authority table not installed.');
        }

        $before = $this->authority->getForBrand($brandId);
        if ($this->authority->getSource($brandId) === WorkforceAuthorityModel::SOURCE_LEGACY) {
            return array('success' => true, 'already_legacy' => true, 'message' => 'Already on legacy_headcount.', 'status' => $this->getStatus($brandId));
        }

        $now = date('Y-m-d H:i:s');
        $this->authority->upsert($brandId, array(
            'authority_source' => WorkforceAuthorityModel::SOURCE_LEGACY,
            'rolled_back_at' => $now,
            'rolled_back_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'rollback_reason' => $reason,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
        ));

        $after = $this->authority->getForBrand($brandId);
        $this->audit($brandId, $actorEmployeeId, 'workforce.authority.rolled_back', $brandId, $before, $after, $reason);

        return array(
            'success' => true,
            'message' => 'Rolled back to legacy_headcount authority.',
            'status' => $this->getStatus($brandId),
        );
    }

    /**
     * @param mixed $old
     * @param mixed $new
     */
    protected function audit($brandId, int $actorEmployeeId, string $actionKey, int $recordId, $old, $new, string $reason): void
    {
        try {
            $newData = is_array($new) ? $new : array('value' => $new);
            if ($reason !== '') {
                $newData['_reason'] = $reason;
            }
            $this->organization->addAuditLogPublic(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees.workforce',
                'record_table' => WorkforceAuthorityModel::TABLE,
                'record_id' => $recordId,
                'old_data' => $old,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // ignore
        }
    }
}

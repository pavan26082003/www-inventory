<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\WorkforceAuthorityModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Canonical Workforce Demand contract.
 * Consumers must use this service (not invent local formulas).
 *
 * Intended future consumers (NOT cut over in V1):
 * - Employee Positions & Workforce page (partial now)
 * - Recruitment Dashboard
 * - Hiring Request service
 * - Recruitment Workforce page
 *
 * For positions authority: unallocated_need = CURRENT VACANT CAPACITY ONLY
 * (Recruiting/Joining seat allocations not integrated yet).
 *
 * PHP 7.4 compatible.
 */
class WorkforceDemandService
{
    /** @var WorkforceAuthorityModel */
    protected $authority;

    /** @var WorkforcePlanningService */
    protected $legacyPlanning;

    /** @var PositionService */
    protected $positions;

    /** @var OrganizationModel */
    protected $organization;

    /** @var HRMSEmployeeModel */
    protected $employees;

    public function __construct(
        ?WorkforceAuthorityModel $authority = null,
        ?WorkforcePlanningService $legacyPlanning = null,
        ?PositionService $positions = null,
        ?OrganizationModel $organization = null,
        ?HRMSEmployeeModel $employees = null
    ) {
        $this->authority = $authority !== null ? $authority : new WorkforceAuthorityModel();
        $this->legacyPlanning = $legacyPlanning !== null ? $legacyPlanning : new WorkforcePlanningService();
        $this->positions = $positions !== null ? $positions : new PositionService();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
        $this->employees = $employees !== null ? $employees : new HRMSEmployeeModel();
    }

    /**
     * Resolve authority source for brand (server-side only).
     */
    public function resolveSource($brandId, ?string $forceSource = null): string
    {
        if ($forceSource === WorkforceAuthorityModel::SOURCE_LEGACY || $forceSource === WorkforceAuthorityModel::SOURCE_POSITIONS) {
            return $forceSource;
        }
        return $this->authority->getSource($brandId);
    }

    /**
     * Normalized demand payload independent of source.
     *
     * @return array
     */
    public function getDemand($brandId, ?string $forceSource = null): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $source = $this->resolveSource($brandId, $forceSource);
        if ($source === WorkforceAuthorityModel::SOURCE_POSITIONS) {
            return $this->demandFromPositions($brandId);
        }
        return $this->demandFromLegacy($brandId);
    }

    /**
     * @return array
     */
    public function demandFromLegacy($brandId): array
    {
        $coverage = $this->legacyPlanning->getWorkforceCoverage($brandId);
        $rows = isset($coverage['rows']) && is_array($coverage['rows']) ? $coverage['rows'] : array();
        $normalized = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $approved = (int) ($row['planned_headcount'] ?? ($row['approved_plan'] ?? 0));
            $filled = (int) ($row['active_employees'] ?? 0);
            $vacant = max(0, $approved - $filled);
            $normalized[] = array(
                'brand_id' => $brandId,
                'org_unit_id' => null,
                'org_unit_name' => null,
                'department_id' => (int) ($row['department_id'] ?? 0),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_id' => (int) ($row['designation_id'] ?? 0),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'position_id' => null,
                'position_code' => null,
                'position_name' => (string) ($row['designation_name'] ?? 'Role'),
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
                'employment_type' => (string) ($row['employment_type'] ?? ''),
                'approved_capacity' => $approved,
                'minimum_capacity' => isset($row['minimum_headcount']) ? (int) $row['minimum_headcount'] : null,
                'filled' => $filled,
                'vacant' => $vacant,
                'recruiting' => (int) ($row['remaining_recruiting'] ?? 0),
                'joining' => (int) ($row['joining_soon'] ?? 0),
                'unallocated_need' => (int) ($row['unallocated_hiring_need'] ?? 0),
                'unallocated_need_meaning' => 'legacy_pipeline_gap',
                'source' => WorkforceAuthorityModel::SOURCE_LEGACY,
            );
        }

        $summary = isset($coverage['summary']) && is_array($coverage['summary']) ? $coverage['summary'] : array();
        return array(
            'brand_id' => $brandId,
            'authority_source' => WorkforceAuthorityModel::SOURCE_LEGACY,
            'rows' => $normalized,
            'summary' => array(
                'approved_capacity' => (int) ($summary['planned_headcount'] ?? ($summary['approved_headcount'] ?? 0)),
                'filled' => (int) ($summary['active_employees'] ?? 0),
                'vacant' => max(0, (int) ($summary['planned_headcount'] ?? 0) - (int) ($summary['active_employees'] ?? 0)),
                'recruiting' => (int) ($summary['remaining_recruiting'] ?? 0),
                'joining' => (int) ($summary['joining_soon'] ?? 0),
                'unallocated_need' => (int) ($summary['unallocated_hiring_need'] ?? 0),
                'unallocated_need_meaning' => 'legacy_pipeline_gap',
            ),
            'notes' => array(
                'Recruitment consumers still call WorkforcePlanningService directly in this phase.',
                'legacy unallocated_need includes recruiting/joining/pending pipeline math.',
            ),
            'legacy_coverage' => $coverage,
        );
    }

    /**
     * @return array
     */
    public function demandFromPositions($brandId): array
    {
        $list = $this->positions->listPositions($brandId, array('status' => 'active'));
        $positions = isset($list['positions']) && is_array($list['positions']) ? $list['positions'] : array();
        $normalized = array();
        $sumApproved = 0;
        $sumFilled = 0;
        $sumVacant = 0;
        foreach ($positions as $p) {
            if (!is_array($p)) {
                continue;
            }
            $approved = (int) ($p['approved_headcount'] ?? 0);
            $filled = (int) ($p['filled_count'] ?? 0);
            $vacant = (int) ($p['vacant_count'] ?? max(0, (int) ($p['seat_count'] ?? 0) - $filled));
            $sumApproved += $approved;
            $sumFilled += $filled;
            $sumVacant += $vacant;
            $normalized[] = array(
                'brand_id' => $brandId,
                'org_unit_id' => (int) ($p['org_unit_id'] ?? 0),
                'org_unit_name' => (string) ($p['org_unit_name'] ?? ''),
                'department_id' => null,
                'department_name' => null,
                'designation_id' => (int) ($p['designation_id'] ?? 0),
                'designation_name' => (string) ($p['designation_name'] ?? ''),
                'position_id' => (int) ($p['id'] ?? 0),
                'position_code' => (string) ($p['position_code'] ?? ''),
                'position_name' => (string) ($p['position_name'] ?? ''),
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($p['branch_id'] ?? ''),
                'employment_type' => (string) ($p['employment_type'] ?? ''),
                'approved_capacity' => $approved,
                'minimum_capacity' => isset($p['minimum_headcount']) ? (int) $p['minimum_headcount'] : null,
                'filled' => $filled,
                'vacant' => $vacant,
                'recruiting' => null,
                'joining' => null,
                'unallocated_need' => $vacant,
                'unallocated_need_meaning' => 'current_vacant_capacity_only',
                'source' => WorkforceAuthorityModel::SOURCE_POSITIONS,
            );
        }

        return array(
            'brand_id' => $brandId,
            'authority_source' => WorkforceAuthorityModel::SOURCE_POSITIONS,
            'rows' => $normalized,
            'summary' => array(
                'approved_capacity' => $sumApproved,
                'filled' => $sumFilled,
                'vacant' => $sumVacant,
                'recruiting' => null,
                'joining' => null,
                'unallocated_need' => $sumVacant,
                'unallocated_need_meaning' => 'current_vacant_capacity_only',
            ),
            'notes' => array(
                'Recruiting/Joining seat allocations are NOT integrated yet.',
                'positions-source unallocated_need is CURRENT VACANT CAPACITY ONLY.',
                'Do not treat vacant seats as a full hiring pipeline gap.',
            ),
        );
    }
}

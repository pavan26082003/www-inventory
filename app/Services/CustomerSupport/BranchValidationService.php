<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\PeopleBranchAccessModel;

/**
 * Shared branch-write validation. A numeric brand argument is a LOCAL CS
 * workspace ID; authoritative Factor organization keys are BR/BH strings.
 * PHP 7.4.33 compatible. Never reads Factor or ERP databases directly.
 */
class BranchValidationService
{
    /**
     * @param int $brandId Local CS workspace id
     * @param mixed $branchId Factor BH, null/empty for company-wide
     * @param mixed $factorUserId Trusted authenticated Factor user
     * @return array
     */
    public function validateWritableBranch($brandId, $branchId, $factorUserId)
    {
        $workspaceId = OrganizationId::workspaceId($brandId);
        if ($workspaceId <= 0 || $workspaceId !== (int) BrandContext::current()->getWorkspaceId()) {
            return array('ok' => false, 'message' => 'Ticket workspace is not the active Customer Support workspace.', 'branch_id' => null);
        }
        if ($branchId === null || trim((string) $branchId) === '' || trim((string) $branchId) === '0' || strtolower(trim((string) $branchId)) === 'all') {
            // Company-wide operations remain subject to the caller's local permissions.
            return array('ok' => true, 'message' => 'Company-wide branch scope.', 'branch_id' => null);
        }
        $bh = OrganizationId::normalizeBranch($branchId);
        $br = BrandContext::current()->getFactorBrandCode();
        $user = (int) $factorUserId;
        if ($bh === '' || $bh === 'all' || $br === '' || $user <= 0) {
            return array('ok' => false, 'message' => 'Valid BH branch, BR company and authenticated Factor user are required.', 'branch_id' => null);
        }
        $client = new FactorModuleAuthHttpClient();
        $grant = $client->checkModuleAccess($user, $br, $bh, 'customer_support');
        if (empty($grant['ok']) || empty($grant['allowed'])) {
            return array('ok' => false, 'message' => 'Factor Customer Support grant does not authorize this branch.', 'branch_id' => null);
        }
        $branch = (new BranchResolver())->findById($bh);
        if (!is_array($branch) || OrganizationId::normalizeBrand(isset($branch['brand_id']) ? $branch['brand_id'] : '') !== $br) {
            return array('ok' => false, 'message' => 'Factor could not verify BH under this BR company.', 'branch_id' => null);
        }
        return array('ok' => true, 'message' => 'Factor-approved branch.', 'branch_id' => $bh);
    }

    /**
     * @param int $personId Local person id
     * @param int $brandId Local workspace id
     * @param mixed $ticketBranchId Factor BH or empty
     * @return array
     */
    public function validatePersonBranchEligibility($personId, $brandId, $ticketBranchId)
    {
        if ($ticketBranchId === null || trim((string) $ticketBranchId) === '' || trim((string) $ticketBranchId) === '0') {
            return array('eligible' => true, 'message' => 'No branch restriction on this ticket.');
        }
        $bh = OrganizationId::normalizeBranch($ticketBranchId);
        $workspaceId = OrganizationId::workspaceId($brandId);
        $br = BrandContext::current()->getFactorBrandCode();
        if ($bh === '' || $bh === 'all' || (int) $personId <= 0 || $workspaceId <= 0
            || $workspaceId !== (int) BrandContext::current()->getWorkspaceId() || $br === '') {
            return array('eligible' => false, 'message' => 'Invalid agent, workspace or BH branch.');
        }
        if (!(new BranchResolver())->isValidForBrand($bh, $br)) {
            return array('eligible' => false, 'message' => 'Factor has not verified the ticket branch for this company.');
        }
        $model = new PeopleBranchAccessModel();
        if (!$model->isReady() || !$model->personHasBranchAccess((int) $personId, $workspaceId, $bh)) {
            return array('eligible' => false, 'message' => 'The agent has no active local assignment for this branch.');
        }
        return array('eligible' => true, 'message' => 'Agent has verified branch eligibility.');
    }

    /**
     * @param mixed $teamBranchId BH or empty for company-wide team
     * @param mixed $ticketBranchId BH or empty for company-wide ticket
     * @return array
     */
    public function validateTeamBranchMatch($teamBranchId, $ticketBranchId)
    {
        $teamRaw = trim((string) $teamBranchId);
        $ticketRaw = trim((string) $ticketBranchId);
        if ($teamRaw === '0') { $teamRaw = ''; }
        if ($ticketRaw === '0') { $ticketRaw = ''; }
        $team = OrganizationId::normalizeBranch($teamRaw);
        $ticket = OrganizationId::normalizeBranch($ticketRaw);
        if (($teamRaw !== '' && $team !== $teamRaw && $team !== strtoupper($teamRaw))
            || ($ticketRaw !== '' && $ticket !== $ticketRaw && $ticket !== strtoupper($ticketRaw))) {
            return array('ok' => false, 'message' => 'Invalid branch ID: expected BH code.');
        }
        if ($team === 'all') { $team = ''; }
        if ($ticket === 'all') { $ticket = ''; }
        if ($team === '') {
            return array('ok' => true, 'message' => 'Company-wide team.');
        }
        if ($ticket === '') {
            return array('ok' => true, 'message' => 'Company-wide ticket may use branch team.');
        }
        return $team === $ticket
            ? array('ok' => true, 'message' => 'Team branch matches ticket branch.')
            : array('ok' => false, 'message' => 'Team and ticket belong to different BH branches.');
    }
}

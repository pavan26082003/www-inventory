<?php

namespace App\Services\HRMS;

use App\Libraries\ERPTracking\TrackingAuthorization;
use App\Models\HRMS\HRMSFieldOperationsModel;
use App\Models\HRMS\HRMSWorkPresenceModel;
use RuntimeException;

/**
 * HRMS decides who may track, then issues a Tracking grant.
 * Tracking does not read HRMS tables for this decision.
 * PHP 7.4 compatible.
 */
class HrmsTrackingGrantService
{
    /** @var array<string,mixed> Secret-free facts about the last decision, for diagnostics. */
    private $decision = array();

    /**
     * Facts about the last issue() call: ids, org/branch codes, a reason code.
     * Never contains a token.
     *
     * @return array<string,mixed>
     */
    public function decision(): array
    {
        return $this->decision;
    }

    /** @param mixed $value */
    private function note(string $key, $value): void
    {
        $this->decision[$key] = $value;
    }

    private function refuse(string $reason, string $message): RuntimeException
    {
        $this->note('reason', $reason);
        return new RuntimeException($message);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function issue(array $context, array $payload): array
    {
        $this->decision = array('reason' => 'unknown');
        $brandId = $context['brand_id'] ?? '';
        $hrmsUserId = (int) ($context['hrms_user_id'] ?? 0);
        $factorUserId = (int) ($context['factor_user_id'] ?? 0);
        $this->note('brand_id', FactorOrganizationKey::id($brandId));
        $this->note('hrms_user_id', $hrmsUserId);
        $this->note('factor_user_id', $factorUserId);
        $this->note('context_branch_id', trim((string) ($context['branch_id'] ?? '')));
        $this->note('operation', strtolower(trim((string) ($payload['operation'] ?? 'start'))));
        $this->note('reference', strtolower(trim((string) ($payload['reference_type'] ?? ''))) . ':' . trim((string) ($payload['reference_id'] ?? '')));
        if (FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0 || $factorUserId <= 0) {
            throw $this->refuse(
                $factorUserId <= 0 ? 'factor_identity_unlinked' : 'identity_incomplete',
                'HRMS identity is required before tracking can be authorized.'
            );
        }

        $operation = strtolower(trim((string) ($payload['operation'] ?? 'start')));
        if ($operation === 'read') {
            $operation = 'live';
        }
        $referenceType = strtolower(trim((string) ($payload['reference_type'] ?? '')));
        $referenceId = trim((string) ($payload['reference_id'] ?? ''));
        $purpose = trim((string) ($payload['purpose'] ?? ''));

        $grant = null;
        if ($operation === 'start' && $referenceType === 'hrms_work_presence') {
            $this->note('reason', 'presence_ineligible');
            $grant = $this->authorizePresence($context, $purpose);
        } elseif ($operation === 'start' && $referenceType === 'hrms_field_assignment') {
            $this->note('reason', 'assignment_refused');
            $grant = $this->authorizeAssignmentStart($context, (int) $referenceId);
        } elseif ($operation === 'live') {
            $this->note('reason', 'live_refused');
            $grant = $this->authorizeLive($context, $referenceType, $referenceId);
        } else {
            throw $this->refuse('operation_unsupported', 'This HRMS tracking operation is not authorized.');
        }
        $this->note('reason', 'ok');
        return $grant;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    private function authorizePresence(array $context, string $purpose): array
    {
        $brandId = $context['brand_id'];
        $hrmsUserId = (int) $context['hrms_user_id'];
        $policy = (new HRMSWorkPresenceModel())->resolvePolicy($brandId, $hrmsUserId, $context);
        if (empty($policy['eligible'])) {
            throw new RuntimeException((string) ($policy['message'] ?? 'Work Presence is not enabled.'));
        }
        $expected = (string) ($policy['purpose'] ?? '');
        if ($purpose !== '' && $purpose !== $expected) {
            throw new RuntimeException('Work Presence purpose does not match this employee.');
        }
        if (!in_array($expected, array('field_presence', 'remote_presence'), true)) {
            throw new RuntimeException('Invalid Work Presence purpose.');
        }

        return (new TrackingAuthorization())->issue(array(
            'source_module' => 'hrms',
            'purpose' => $expected,
            'reference_type' => 'hrms_work_presence',
            'reference_id' => (string) $hrmsUserId,
            'holder_factor_user_id' => (int) ($context['factor_user_id'] ?? 0),
            'holder_hrms_user_id' => $hrmsUserId,
            'grid_id' => (string) ($context['grid_id'] ?? ($context['hrms_user']['grid_id'] ?? '')),
            'brand_id' => (string) $brandId,
            'branch_id' => (string) ($context['branch_id'] ?? ''),
            'operations' => 'start',
            'scope' => 'owner',
            'subject_ids' => array(
                'factor' => $this->positiveIds(array($context['factor_user_id'] ?? 0)),
                'hrms' => array($hrmsUserId),
            ),
            'ttl_seconds' => 120,
        ));
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    private function authorizeAssignmentStart(array $context, int $assignmentId): array
    {
        if ($assignmentId <= 0) {
            throw new RuntimeException('Field assignment is required.');
        }
        $brandId = $context['brand_id'];
        $hrmsUserId = (int) $context['hrms_user_id'];
        $assignment = (new HRMSFieldOperationsModel())->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            throw $this->refuse('assignment_not_found', 'Field assignment was not found.');
        }
        if ((int) ($assignment['employee_user_id'] ?? 0) !== $hrmsUserId) {
            throw $this->refuse('not_assigned_employee', 'Only the assigned employee can start this tracking session.');
        }
        $grantBranch = $this->resolveAssignmentBranch($context, $assignment);
        $this->note('grant_branch_id', $grantBranch);
        $status = strtolower((string) ($assignment['status'] ?? ''));
        $this->note('assignment_status', $status);
        if (in_array($status, array('cancelled', 'rejected', 'completed'), true)) {
            throw $this->refuse('assignment_status_blocked', 'This field assignment cannot start tracking.');
        }

        $grant = (new TrackingAuthorization())->issue(array(
            'source_module' => 'hrms',
            'purpose' => 'field_work',
            'reference_type' => 'hrms_field_assignment',
            'reference_id' => (string) $assignmentId,
            'holder_factor_user_id' => (int) ($context['factor_user_id'] ?? 0),
            'holder_hrms_user_id' => $hrmsUserId,
            'grid_id' => (string) ($context['grid_id'] ?? ($context['hrms_user']['grid_id'] ?? '')),
            'brand_id' => (string) $brandId,
            'branch_id' => $grantBranch,
            'operations' => 'start',
            'scope' => 'owner',
            'subject_ids' => array(
                'factor' => $this->positiveIds(array($context['factor_user_id'] ?? 0)),
                'hrms' => array($hrmsUserId),
            ),
            'ttl_seconds' => 120,
        ));
        $this->note('reason', 'ok');
        return $grant;
    }

    /**
     * The branch a start grant is issued for, taken from the assignment itself.
     *
     * - A concrete assignment branch must be one of the branches Factor has
     *   authorized this employee for HRMS in this company. The current branch
     *   selection (or "All Branches" display) does not widen or narrow that;
     *   an unlisted branch stays refused.
     * - A legacy assignment without a branch uses the employee's Factor-authorized
     *   operative branch for this request.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $assignment
     */
    private function resolveAssignmentBranch(array $context, array $assignment): string
    {
        $rawAssignment = trim((string) ($assignment['branch_id'] ?? ''));
        $assignmentBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($rawAssignment);
        $currentBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '');
        $this->note('assignment_branch_id', $rawAssignment);

        if ($rawAssignment !== '' && $assignmentBranch === '') {
            throw $this->refuse('assignment_branch_invalid', 'This assignment has an invalid branch. Ask a manager to correct it.');
        }
        if ($assignmentBranch === '') {
            if ($currentBranch === '') {
                throw $this->refuse('branch_unresolved', 'A Factor-authorized branch is required before starting tracking.');
            }
            $this->note('branch_resolution', 'assignment_has_no_branch_used_authorized_context');
            return $currentBranch;
        }
        if (strcasecmp($assignmentBranch, $currentBranch) === 0) {
            $this->note('branch_resolution', 'matches_context');
            return $assignmentBranch;
        }

        $brand = FactorOrganizationKey::id($context['brand_id'] ?? '');
        $rows = is_array($context['accessible_brands'] ?? null) ? $context['accessible_brands'] : array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrand = FactorOrganizationKey::id($row['brand_id'] ?? ($row['canonical_brand_id'] ?? ''));
            $rowBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            if ($rowBrand === $brand && $rowBranch !== '' && strcasecmp($rowBranch, $assignmentBranch) === 0) {
                $this->note('branch_resolution', 'factor_authorized_other_branch');
                return $rowBranch;
            }
        }
        $this->note('authorized_branch_count', count($rows));
        throw $this->refuse('branch_not_authorized', 'Select the authorized assignment branch before starting tracking.');
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    private function authorizeLive(array $context, string $referenceType, string $referenceId): array
    {
        $brandId = $context['brand_id'];
        $hrmsUserId = (int) $context['hrms_user_id'];
        $model = new HRMSFieldOperationsModel();
        $access = $model->getAccessSummary(
            $brandId,
            $hrmsUserId,
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );
        $team = array();
        if (!empty($access['can_manage']) || !empty($access['has_managed_work'])) {
            $team = $model->getFieldTeam($brandId, $hrmsUserId, !empty($access['can_manage']));
        }

        $factor = (int) ($context['factor_user_id'] ?? 0);
        $factorIds = $this->positiveIds(array($factor));
        $hrmsIds = array($hrmsUserId);
        foreach ($team as $employee) {
            $id = (int) ($employee['id'] ?? 0);
            $employeeFactor = (int) ($employee['factor_user_id'] ?? 0);
            if ($id > 0) {
                $hrmsIds[] = $id;
            }
            if ($employeeFactor > 0) {
                $factorIds[] = $employeeFactor;
            }
        }

        if ($referenceType === '') {
            $referenceType = 'hrms_field_assignment';
        }
        if (!in_array($referenceType, array('hrms_field_assignment', 'hrms_work_presence'), true)) {
            throw new RuntimeException('Unsupported HRMS tracking reference.');
        }
        if ($referenceType === 'hrms_work_presence' && $referenceId !== '' && $referenceId !== (string) $hrmsUserId) {
            throw new RuntimeException('Work Presence location is limited to the authenticated employee.');
        }

        return (new TrackingAuthorization())->issue(array(
            'source_module' => 'hrms',
            'purpose' => 'field_work',
            'reference_type' => $referenceType,
            'reference_id' => $referenceType === 'hrms_work_presence' ? (string) $hrmsUserId : $referenceId,
            'holder_factor_user_id' => $factor,
            'holder_hrms_user_id' => $hrmsUserId,
            'grid_id' => (string) ($context['grid_id'] ?? ($context['hrms_user']['grid_id'] ?? '')),
            'brand_id' => (string) $brandId,
            'branch_id' => (string) ($context['branch_id'] ?? ''),
            'operations' => 'live,read',
            'scope' => 'subjects',
            'subject_ids' => array(
                'factor' => $this->positiveIds($factorIds),
                'hrms' => $this->positiveIds($hrmsIds),
            ),
            'ttl_seconds' => 900,
        ));
    }

    /**
     * @param array<int,mixed> $ids
     * @return array<int,int>
     */
    private function positiveIds(array $ids): array
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        return array_values($clean);
    }
}

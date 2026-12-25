<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Authorization\CanonicalBrandId;
use App\Services\HRMS\Authorization\ErpFactorIdentityVerifier;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\Authorization\FactorSchema;

/**
 * Explains why Add Employee has no branch options for the signed-in user.
 * Printed in the browser console from the employee directory page.
 * Does not change authorization and does not write Factor data.
 * PHP 7.4 compatible.
 */
class EmployeeBranchConsoleDebug extends HRMSBaseModel
{
    /**
     * @param mixed $brandId
     * @param mixed $sessionBranchId
     * @param array<int,mixed> $accessibleBrands
     * @return array<string,mixed>
     */
    public function explain($brandId, int $actorHrmsUserId, $sessionBranchId = '', array $accessibleBrands = array())
    {
        $problems = array();
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $sessionBranch = FactorBranchId::normalize($sessionBranchId);
        $report = array(
            'factor_database' => '',
            'hrms_database' => '',
            'default_database' => '',
            'branches_table' => '',
            'hrms_user_id' => $actorHrmsUserId,
            'factor_user_id' => 0,
            'hrms_user_branch_id' => '',
            'hrms_user_type' => '',
            'brand_id' => $brandKey,
            'session_branch_id' => $sessionBranch,
            'identity_verified' => false,
            'identity_reason' => '',
            'is_brand_owner' => false,
            'is_local_hrms_admin' => false,
            'branch_list_ok' => false,
            'branch_list_reason' => '',
            'listed_branches' => array(),
            'branch_decisions' => array(),
            'authorized_branch_ids' => array(),
            'branches_table_rows' => array(),
            'assignment_ok' => false,
            'assignment_message' => '',
            'can_select_branch' => false,
            'accessible_brand_branches' => array(),
            'problems' => array(),
        );

        try {
            $report['factor_database'] = FactorSchema::name();
        } catch (\Throwable $e) {
            $problems[] = 'Factor database name could not be read: ' . $e->getMessage();
        }
        try {
            $current = $this->fetchOne('SELECT DATABASE() AS db_name');
            $report['hrms_database'] = (string) ($current['db_name'] ?? '');
        } catch (\Throwable $e) {
            $problems[] = 'HRMS database name could not be read: ' . $e->getMessage();
        }
        try {
            $database = function_exists('config') ? config('Database') : new \Config\Database();
            $report['default_database'] = trim((string) ($database->default['database'] ?? ''));
        } catch (\Throwable $e) {
            $problems[] = 'Default database name could not be read: ' . $e->getMessage();
        }
        try {
            $report['branches_table'] = $this->tableName('branches');
        } catch (\Throwable $e) {
            $problems[] = 'Branches table name could not be read: ' . $e->getMessage();
        }

        if ($report['factor_database'] !== '' && $report['default_database'] !== ''
            && $report['factor_database'] !== $report['default_database']) {
            $problems[] = 'Factor schema ' . $report['factor_database']
                . ' does not match the default database ' . $report['default_database'] . '.';
        }
        if ($brandKey === '') {
            $problems[] = 'The open HRMS company id is empty, so no branches can be loaded.';
        }
        if ($actorHrmsUserId <= 0) {
            $problems[] = 'The open session has no HRMS user id.';
        }

        $actor = array();
        if ($brandKey !== '' && $actorHrmsUserId > 0) {
            try {
                $actor = $this->fetchOne(
                    "SELECT id, factor_user_id, user_type, branch_id, status
                     FROM hrms_users
                     WHERE id=? AND brand_id=? AND status='active' LIMIT 1",
                    array($actorHrmsUserId, $brandKey)
                );
            } catch (\Throwable $e) {
                $problems[] = 'The HRMS user lookup failed: ' . $e->getMessage();
            }
        }
        $factorUserId = (int) ($actor['factor_user_id'] ?? 0);
        $actorBranch = FactorBranchId::normalize($actor['branch_id'] ?? '');
        $report['factor_user_id'] = $factorUserId;
        $report['hrms_user_branch_id'] = (string) ($actor['branch_id'] ?? '');
        $report['hrms_user_type'] = (string) ($actor['user_type'] ?? '');
        if ($brandKey !== '' && $actorHrmsUserId > 0 && !$actor) {
            $problems[] = 'No active hrms_users row for HRMS user ' . $actorHrmsUserId
                . ' on brand ' . $brandKey . '.';
        } elseif ($actor && $factorUserId <= 0) {
            $problems[] = 'hrms_users.factor_user_id is empty, so Factor cannot authorize branches.';
        }
        if ($actor && trim((string) ($actor['branch_id'] ?? '')) !== '' && $actorBranch === '') {
            $problems[] = 'hrms_users.branch_id "' . trim((string) $actor['branch_id'])
                . '" is not a concrete branch id. "All branches" and numeric ids are rejected.';
        }

        if ($factorUserId > 0) {
            try {
                $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
                $report['identity_verified'] = !empty($proof['verified']);
                $report['identity_reason'] = (string) ($proof['reason_code'] ?? '');
                if (empty($proof['verified'])) {
                    $problems[] = 'Factor identity failed for user ' . $factorUserId . ': '
                        . (string) ($proof['message'] ?? $report['identity_reason']);
                }
            } catch (\Throwable $e) {
                $problems[] = 'Factor identity check failed: ' . $e->getMessage();
            }
        }

        if ($factorUserId > 0 && $brandKey !== '') {
            try {
                $report['is_brand_owner'] = (new FactorApiV1Client())->isBrandOwner($factorUserId, $brandKey);
            } catch (\Throwable $e) {
                $problems[] = 'Brand owner check failed: ' . $e->getMessage();
            }
        }
        try {
            $report['is_local_hrms_admin'] = (new EmployeeBranchAuthorizationService())
                ->isLocalHrmsAdministrator($actorHrmsUserId, $brandKey, $actor ?: array());
        } catch (\Throwable $e) {
            $problems[] = 'Local HRMS administrator check failed: ' . $e->getMessage();
        }
        if ($actor && empty($report['is_brand_owner']) && empty($report['is_local_hrms_admin'])) {
            $problems[] = 'This user is not the brand owner and is not a local HRMS administrator.';
        }

        $api = new FactorApiV1Client();
        $listedIds = array();
        if ($factorUserId > 0 && $brandKey !== '') {
            try {
                $listed = $api->branches($factorUserId, $brandKey);
                $report['branch_list_ok'] = !empty($listed['ok']);
                $report['branch_list_reason'] = (string) ($listed['reason_code'] ?? '');
                if (empty($listed['ok'])) {
                    $problems[] = 'Factor branch list was denied: '
                        . ($report['branch_list_reason'] !== '' ? $report['branch_list_reason'] : 'no reason')
                        . '. ' . (string) ($listed['message'] ?? '');
                }
                foreach ((array) ($listed['branches'] ?? array()) as $row) {
                    $id = FactorBranchId::normalize($row['id'] ?? '');
                    $name = trim((string) ($row['branch_name'] ?? ''));
                    $report['listed_branches'][] = array(
                        'id' => $id !== '' ? $id : (string) ($row['id'] ?? ''),
                        'name' => $name,
                        'accepted' => $id !== '',
                    );
                    if ($id === '') {
                        $problems[] = 'Listed branch id "' . trim((string) ($row['id'] ?? '')) . '" was rejected.';
                        continue;
                    }
                    $listedIds[$id] = $name !== '' ? $name : $id;
                }
                if (!empty($listed['ok']) && !$listedIds) {
                    $problems[] = 'Factor returned no usable offices for this brand.';
                }
            } catch (\Throwable $e) {
                $problems[] = 'Factor branch list failed: ' . $e->getMessage();
            }
        }

        foreach ($listedIds as $branchId => $branchName) {
            $decision = array('allowed' => false, 'reason_code' => '', 'message' => '');
            try {
                $decision = $api->authorize($factorUserId, $brandKey, $branchId, 'hrms');
            } catch (\Throwable $e) {
                $decision['message'] = $e->getMessage();
                $decision['reason_code'] = 'FACTOR_UNAVAILABLE';
            }
            $allowed = !empty($decision['allowed']);
            $report['branch_decisions'][] = array(
                'branch_id' => $branchId,
                'branch_name' => $branchName,
                'allowed' => $allowed,
                'reason_code' => (string) ($decision['reason_code'] ?? ''),
                'message' => (string) ($decision['message'] ?? ''),
                'subscription_status' => (string) ($decision['subscription_status'] ?? ''),
            );
            if ($allowed) {
                $report['authorized_branch_ids'][] = $branchId;
            } elseif (!empty($report['is_brand_owner']) || $branchId === $actorBranch) {
                $problems[] = $branchName . ' (' . $branchId . ') was refused: '
                    . (string) ($decision['reason_code'] ?? 'ACCESS_DENIED')
                    . '. ' . (string) ($decision['message'] ?? '');
            }
        }

        if (!empty($report['is_brand_owner']) && $listedIds && !$report['authorized_branch_ids']) {
            $problems[] = 'The owner can see the offices, but authorize(hrms) refused every one.';
        }
        if (empty($report['is_brand_owner']) && $actor && $actorBranch !== '' && !isset($listedIds[$actorBranch])) {
            $problems[] = 'The HRMS-assigned branch ' . $actorBranch . ' is not in the Factor office list.';
        }

        try {
            $rows = (new HRMSEmployeeModel())->getBranchesRaw($brandKey);
            foreach ($rows as $row) {
                $rawId = trim((string) ($row['id'] ?? ''));
                $normalized = FactorBranchId::normalize($rawId);
                $report['branches_table_rows'][] = array(
                    'id' => $rawId,
                    'name' => trim((string) ($row['branch_name'] ?? '')),
                    'accepted' => $normalized !== '',
                );
                if ($normalized === '') {
                    $problems[] = 'Office row "' . $rawId . '" from ' . $report['branches_table']
                        . ' is not a concrete branch id.';
                }
            }
            if (!$report['branches_table_rows']) {
                $problems[] = 'No active rows in ' . $report['branches_table'] . ' for brand ' . $brandKey . '.';
            }
        } catch (\Throwable $e) {
            $problems[] = 'Reading the branches table failed: ' . $e->getMessage();
        }

        foreach ((array) $accessibleBrands as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '') !== $brandKey) {
                continue;
            }
            $raw = trim((string) ($row['branch_id'] ?? ''));
            $normalized = FactorBranchId::normalize($raw);
            $report['accessible_brand_branches'][] = array(
                'branch_id' => $raw,
                'accepted' => $normalized !== '',
            );
        }

        try {
            $assignment = (new EmployeeAssignmentScopeService())
                ->resolve($brandKey, $actorHrmsUserId, $sessionBranch);
            $report['assignment_ok'] = !empty($assignment['ok']);
            $report['assignment_message'] = (string) ($assignment['message'] ?? '');
            $report['can_select_branch'] = !empty($assignment['can_select_branch']);
            $report['authorized_branch_ids'] = array_values((array) ($assignment['authorized_branch_ids'] ?? array()));
            if (empty($assignment['ok'])) {
                $problems[] = 'Assignment scope denied: ' . $report['assignment_message'];
            } elseif (!$report['authorized_branch_ids']) {
                $problems[] = 'Assignment scope returned no branch ids.';
            }
            if (!empty($assignment['ok']) && empty($assignment['can_select_branch'])) {
                $problems[] = 'Primary Branch stays hidden because this user cannot choose an office. The locked branch is '
                    . (string) ($assignment['locked_branch_id'] ?? $assignment['default_branch_id'] ?? '') . '.';
            }
        } catch (\Throwable $e) {
            $problems[] = 'Assignment scope failed: ' . $e->getMessage();
        }

        $report['problems'] = $problems;
        return $report;
    }
}

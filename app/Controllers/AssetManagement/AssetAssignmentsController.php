<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetManagementUserModel;
use App\Models\AssetManagement\AssetRegistryModel;
use App\Models\AssetManagement\AssetRequestModel;
use App\Models\AssetManagement\AssetTrackingService;

class AssetAssignmentsController extends AssetManagementBaseController
{
    public function context()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $requestId = (int) $this->request->getGet('request_id');
            $nature = trim((string) ($this->request->getGet('nature') ?? ''));

            $requests = (new AssetRequestModel())->listAssignableRequests($this->moduleUser, array(
                'limit' => 100,
                'asset_type' => $nature,
            ));

            $assetFilters = array('availability' => 'available', 'limit' => 200);
            if ($nature === 'physical' || $nature === 'digital') {
                $assetFilters['nature'] = $nature;
            }

            $selectedRequest = null;
            if ($requestId > 0) {
                foreach ($requests['rows'] as $candidate) {
                    if ((int) $candidate['id'] === $requestId) {
                        $selectedRequest = $candidate;
                        break;
                    }
                }
                // Still open assignment when deep-linked to a specific approved request
                // that is briefly outside the default assignable window.
                if (!$selectedRequest) {
                    $detail = (new AssetRequestModel())->findForAdmin($requestId, $this->moduleUser);
                    if ($detail
                        && !empty($detail['can_open_assignment'])
                        && (int) ($detail['brand_id'] ?? 0) === (int) ($this->moduleUser['brand_id'] ?? 0)
                    ) {
                        $selectedRequest = array(
                            'id' => (int) $detail['id'],
                            'request_no' => (string) ($detail['request_no'] ?? ''),
                            'asset_type' => (string) ($detail['asset_type'] ?? 'physical'),
                            'asset_name' => (string) ($detail['asset_name'] ?? ''),
                            'asset_category' => (string) ($detail['asset_category'] ?? ''),
                            'quantity' => (int) ($detail['quantity'] ?? 1),
                            'fulfillment_status' => (string) ($detail['fulfillment_status'] ?? ''),
                            'fulfillment_display_status' => (string) ($detail['fulfillment_display_status'] ?? $detail['fulfillment_status'] ?? ''),
                            'requester_name' => (string) ($detail['requester_name'] ?? ''),
                            'requester_email' => (string) ($detail['requester_email'] ?? ''),
                            'request_for' => (string) ($detail['request_for'] ?? 'myself'),
                            'intended_assignee' => $detail['intended_assignee'] ?? null,
                            'assignment_placement' => $detail['assignment_placement'] ?? array(),
                            'registered_asset_id' => (string) ($detail['registered_asset_id'] ?? ''),
                            'can_assign' => !empty($detail['can_assign_asset']),
                            'branch_name' => (string) ($detail['branch_name'] ?? ''),
                            'department_name' => (string) ($detail['department_name'] ?? ''),
                            'usage_location' => (string) ($detail['usage_location'] ?? ''),
                        );
                        array_unshift($requests['rows'], $selectedRequest);
                    }
                }
                if ($selectedRequest && !empty($selectedRequest['asset_type'])) {
                    $assetFilters['nature'] = (string) $selectedRequest['asset_type'];
                }
            }

            $assetList = (new AssetTrackingService())->listAssets((int) $this->moduleUser['brand_id'], $assetFilters);
            $assetRows = array();
            $assetSummary = array();
            if (isset($assetList['rows']) && is_array($assetList['rows'])) {
                $assetRows = $assetList['rows'];
                $assetSummary = is_array($assetList['summary'] ?? null) ? $assetList['summary'] : array();
            } elseif (is_array($assetList)) {
                $assetRows = $assetList;
            }

            $requestRows = array();
            $requestSummary = array();
            if (isset($requests['rows']) && is_array($requests['rows'])) {
                $requestRows = $requests['rows'];
                $requestSummary = is_array($requests['summary'] ?? null) ? $requests['summary'] : array();
            } elseif (is_array($requests)) {
                $requestRows = $requests;
            }

            $assignableCount = 0;
            foreach ($assetRows as $assetRow) {
                if (!empty($assetRow['can_assign'])) {
                    $assignableCount++;
                }
            }

            return $this->ok(array(
                'employees' => (new AssetManagementUserModel())->employees((int) $this->moduleUser['brand_id']),
                'departments' => (new AssetManagementUserModel())->departments((int) $this->moduleUser['brand_id']),
                // Flat arrays for UI consumers (BC: also keep nested meta).
                'assignable_requests' => $requestRows,
                'assignable_requests_meta' => array(
                    'summary' => $requestSummary,
                    'total' => count($requestRows),
                ),
                'available_assets' => $assetRows,
                'available_assets_meta' => array(
                    'summary' => $assetSummary,
                    'total' => count($assetRows),
                    'assignable' => $assignableCount,
                    'hint' => $assignableCount === 0
                        ? 'No assignable registered assets match this filter. Assets that are assigned, damaged, or not marked can_assign are excluded.'
                        : ($assignableCount . ' assignable asset(s) available for this filter.'),
                ),
                'request' => $selectedRequest,
                'assignment_scopes' => array('employee', 'department', 'location'),
            ));
        });
    }

    public function create()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $payload = $this->payload();
            $requestId = (int) ($payload['request_id'] ?? 0);
            $assetId = trim((string) ($payload['asset_id'] ?? ''));
            $scope = strtolower(trim((string) ($payload['assignment_scope'] ?? 'employee')));
            if (!in_array($scope, array('employee', 'department', 'location'), true)) {
                $scope = 'employee';
            }

            $users = new AssetManagementUserModel();
            $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
            $departmentId = (int) ($payload['department_id'] ?? 0);
            $departmentName = trim((string) ($payload['department_name'] ?? $payload['department'] ?? ''));
            if ($departmentId > 0) {
                foreach ($users->departments($brandId) as $dept) {
                    if ((int) ($dept['id'] ?? 0) === $departmentId) {
                        $departmentName = (string) ($dept['name'] ?? $departmentName);
                        break;
                    }
                }
            }

            $headUserId = (int) ($payload['responsible_head_user_id'] ?? $payload['accountability_user_id'] ?? 0);
            $headName = trim((string) ($payload['responsible_head_name'] ?? ''));
            if (in_array($scope, array('department', 'location'), true)) {
                if ($departmentId <= 0 && $departmentName === '') {
                    throw new \InvalidArgumentException('Select the department for this assignment.');
                }
                if ($headUserId <= 0) {
                    throw new \InvalidArgumentException('Select the accountability person (department head / lead) for this assignment.');
                }
                $head = null;
                foreach ($users->employees($brandId, '', $departmentId > 0 ? $departmentId : 0) as $candidate) {
                    if ((int) ($candidate['id'] ?? 0) === $headUserId) {
                        $head = $candidate;
                        break;
                    }
                }
                // Fallback: allow lookup without dept filter if department_id was resolved by name only.
                if (!$head) {
                    foreach ($users->employees($brandId) as $candidate) {
                        if ((int) ($candidate['id'] ?? 0) === $headUserId) {
                            $head = $candidate;
                            break;
                        }
                    }
                }
                if (!$head) {
                    throw new \InvalidArgumentException('Accountability person must be an active user in this brand.');
                }
                if ($departmentId > 0 && (int) ($head['department_id'] ?? 0) > 0 && (int) $head['department_id'] !== $departmentId) {
                    throw new \InvalidArgumentException('Accountability person must belong to the selected department.');
                }
                $headName = (string) ($head['name'] ?? $headName);
                if ($departmentId <= 0 && (int) ($head['department_id'] ?? 0) > 0) {
                    $departmentId = (int) $head['department_id'];
                    if ($departmentName === '') {
                        $departmentName = (string) ($head['department_name'] ?? '');
                    }
                }
            }

            if ($requestId > 0) {
                $placement = array(
                    'assignment_scope' => $scope,
                    'department_id' => $departmentId,
                    'department_name' => $departmentName,
                    'branch' => trim((string) ($payload['branch'] ?? '')),
                    'location_name' => trim((string) ($payload['location_name'] ?? $payload['location'] ?? '')),
                    'building' => trim((string) ($payload['building'] ?? '')),
                    'floor' => trim((string) ($payload['floor'] ?? '')),
                    'room' => trim((string) ($payload['room'] ?? '')),
                    'full_address' => trim((string) ($payload['full_address'] ?? '')),
                    'responsible_head_name' => $headName,
                    'responsible_head_user_id' => $headUserId,
                );
                $row = (new AssetRequestModel())->assignAssetToRequest($requestId, $this->moduleUser, $assetId, $placement);
                return $this->ok($row, 'Asset assigned against request.', 201);
            }

            $details = array(
                'assignment_scope' => $scope,
                'department_id' => $departmentId,
                'department_name' => $departmentName,
                'branch' => trim((string) ($payload['branch'] ?? '')),
                'location_name' => trim((string) ($payload['location_name'] ?? $payload['location'] ?? '')),
                'building' => trim((string) ($payload['building'] ?? '')),
                'floor' => trim((string) ($payload['floor'] ?? '')),
                'room' => trim((string) ($payload['room'] ?? '')),
                'full_address' => trim((string) ($payload['full_address'] ?? '')),
                'responsible_head_name' => $headName,
                'responsible_head_user_id' => $headUserId,
                'assignment_type' => trim((string) ($payload['assignment_type'] ?? '')),
                'notes' => trim((string) ($payload['notes'] ?? '')),
                'erp_request_id' => $requestId > 0 ? $requestId : 0,
            );

            $assignee = array(
                'user_id' => 0,
                'name' => '',
                'email' => '',
                'grid_id' => '',
                'department' => $details['department_name'],
            );

            if ($scope === 'employee') {
                $employeeId = (int) ($payload['employee_user_id'] ?? 0);
                $employees = $users->employees($brandId);
                $employee = null;
                foreach ($employees as $candidate) {
                    if ((int) $candidate['id'] === $employeeId) {
                        $employee = $candidate;
                        break;
                    }
                }
                if (!$employee) {
                    throw new \InvalidArgumentException('Select an active employee from this brand.');
                }
                $assignee = array(
                    'user_id' => (int) $employee['id'],
                    'name' => (string) $employee['name'],
                    'email' => (string) ($employee['email'] ?? ''),
                    'grid_id' => (string) ($employee['tag_uid'] ?? $employee['external_user_id'] ?? ''),
                    'department' => $details['department_name'] !== '' ? $details['department_name'] : (string) ($employee['department_name'] ?? ''),
                );
                $details['responsible_head_user_id'] = (int) $employee['id'];
                $details['responsible_head_name'] = (string) $employee['name'];
                if (empty($details['custodian_name'])) {
                    $details['custodian_name'] = (string) $employee['name'];
                }
                if ($departmentId <= 0 && (int) ($employee['department_id'] ?? 0) > 0) {
                    $details['department_id'] = (int) $employee['department_id'];
                }
                if ($details['department_name'] === '' && !empty($employee['department_name'])) {
                    $details['department_name'] = (string) $employee['department_name'];
                    $assignee['department'] = $details['department_name'];
                }
            }

            $asset = (new AssetRegistryModel())->createAssignment($this->moduleUser, $assetId, $assignee, $details);
            return $this->ok($asset, 'Asset assigned (' . $scope . ').', 201);
        });
    }
}

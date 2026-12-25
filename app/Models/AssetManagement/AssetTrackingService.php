<?php

namespace App\Models\AssetManagement;

/**
 * Asset Tracking facade — ONLY AMS-registered assets.
 * Source master data for physical units still comes from AssetsTag API.
 * Employee assignment status comes ONLY from AMS assignment records.
 */
class AssetTrackingService
{
    public function listAssets($brandId, array $filters = array())
    {
        return (new AssetRegistryModel())->listRegistered((int) $brandId, $filters);
    }

    public function getAsset($brandId, $identity)
    {
        return (new AssetRegistryModel())->getDetail((int) $brandId, $identity);
    }

    public function checkAvailability(array $criteria)
    {
        $assetType = strtolower(trim((string) ($criteria['asset_type'] ?? 'physical')));
        $category = trim((string) ($criteria['asset_category'] ?? ''));
        $assetName = trim((string) ($criteria['asset_name'] ?? ''));
        $quantity = max(1, (int) ($criteria['quantity'] ?? 1));
        $brandId = (int) ($criteria['brand_id'] ?? 0);
        $branchName = trim((string) ($criteria['branch_name'] ?? ''));

        // Digital seats live on partially-assigned licenses; do not require employee_assignment_status=unassigned.
        $listFilters = array(
            'nature' => $assetType,
            'search' => $assetName !== '' ? $assetName : $category,
            'limit' => 500,
        );
        if ($assetType !== 'digital') {
            $listFilters['availability'] = 'available';
        }

        $list = $this->listAssets($brandId, $listFilters);

        $matches = array();
        $transferableMatches = array();
        foreach ($list['rows'] as $normalized) {
            if ($normalized['nature'] !== $assetType) {
                continue;
            }
            if (!$this->matchesCriteria($normalized, $category, $assetName, $branchName)) {
                continue;
            }

            if ($assetType === 'digital') {
                $availableSeats = (int) ($normalized['available_seats'] ?? 0);
                $assignedSeats = (int) ($normalized['assigned_seats'] ?? 0);
                if ($availableSeats >= 1) {
                    $row = $normalized;
                    $row['match_kind'] = 'available';
                    $matches[] = $row;
                } elseif ($assignedSeats >= 1) {
                    $row = $normalized;
                    $row['match_kind'] = 'transferable';
                    $row['can_transfer'] = true;
                    $row['active_assignments'] = (new AssetRegistryModel())->listActiveAssignments($brandId, (string) ($normalized['asset_id'] ?? ''));
                    $transferableMatches[] = $row;
                }
                continue;
            }

            $row = $normalized;
            $row['match_kind'] = 'available';
            $matches[] = $row;
        }

        if ($assetType === 'digital') {
            $availableQty = 0;
            foreach ($matches as $match) {
                $availableQty += (int) ($match['available_seats'] ?? 0);
            }
            $hasAvailability = $availableQty >= $quantity;
            $hasTransferable = !$hasAvailability && count($transferableMatches) > 0;
            if ($hasAvailability) {
                $message = $availableQty . ' unassigned seat(s) available among AMS-registered digital assets.';
            } elseif ($hasTransferable) {
                $message = count($transferableMatches) . ' matching digital asset(s) have assigned seats that may be transferable. Reassign a seat, or prepare a purchase plan.';
            } else {
                $message = 'No unassigned or transferable digital seats among AMS-registered assets. Prepare a purchase plan for Finance.';
            }
        } else {
            $availableQty = count($matches);
            $hasAvailability = $availableQty >= $quantity;
            $hasTransferable = false;
            $message = $hasAvailability
                ? $availableQty . ' matching registered physical asset(s) available.'
                : 'No matching available registered physical asset found.';
        }

        return array(
            'asset_type' => $assetType,
            'requested_quantity' => $quantity,
            'available_quantity' => $availableQty,
            'has_availability' => $hasAvailability,
            'has_transferable' => !empty($hasTransferable),
            'matches' => $matches,
            'transferable_matches' => $transferableMatches,
            'message' => $message,
            'checked_at' => date('c'),
            'source' => 'ams_registry',
        );
    }

    protected function matchesCriteria(array $normalized, $category, $assetName, $branchName)
    {
        if ($category !== '' && stripos((string) $normalized['category'], $category) === false
            && stripos($category, (string) $normalized['category']) === false
            && ($assetName === '' || stripos(strtolower($normalized['asset_name']), strtolower($category)) === false)
        ) {
            return false;
        }
        if ($assetName !== '' && stripos(strtolower($normalized['asset_name'] . ' ' . $normalized['category']), strtolower($assetName)) === false) {
            return false;
        }
        if ($branchName !== '' && $normalized['branch'] !== '' && stripos($normalized['branch'], $branchName) === false) {
            return false;
        }
        return true;
    }

    public function assignAsset(array $user, $assetIdentity, array $assignee, $requestId = 0)
    {
        $details = array();
        if ($requestId > 0) {
            $details['erp_request_id'] = (int) $requestId;
        }
        return (new AssetRegistryModel())->createAssignment($user, $assetIdentity, $assignee, $details);
    }

    /**
     * @deprecated Registration must go through AssetRegistryModel explicitly.
     * Kept for compatibility; creates a digital AMS registration from request context.
     */
    public function registerFromRequest(array $user, array $requestRow, array $overrides = array())
    {
        $assetType = (string) ($requestRow['asset_type'] ?? 'physical');
        if ($assetType === 'physical') {
            throw new \RuntimeException('Physical assets must be registered via Asset Registration using QR / Asset ID.');
        }

        return (new AssetRegistryModel())->registerDigital($user, array(
            'asset_name' => trim((string) ($overrides['asset_name'] ?? $requestRow['asset_name'] ?? 'Digital Asset')),
            'category' => trim((string) ($overrides['asset_category'] ?? $requestRow['asset_category'] ?? 'Software License')),
            'provider_vendor' => trim((string) ($overrides['brand_name'] ?? '')),
            'license_reference' => trim((string) ($overrides['serial_no'] ?? '')),
            'number_of_seats' => max(1, (int) ($overrides['total_seats'] ?? $requestRow['quantity'] ?? 1)),
            'source' => trim((string) ($overrides['source_module'] ?? 'request')),
            'erp_request_id' => (int) ($requestRow['id'] ?? 0),
            'erp_request_no' => (string) ($requestRow['request_no'] ?? ''),
            'branch' => trim((string) ($overrides['branch_name'] ?? $requestRow['branch_name'] ?? '')),
        ));
    }
}

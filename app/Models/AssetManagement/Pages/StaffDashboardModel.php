<?php

namespace App\Models\AssetManagement\Pages;

use App\Models\AssetManagement\OpsTicketModel;

/**
 * staff-dashboardModel
 * Data provider for the Staff Dashboard page.
 * Delegates to the shared OpsTicketModel so operational logic stays in one place.
 */
class StaffDashboardModel
{
    /** Staff self-service dashboard stats. */
    public function stats($brandId, array $user)
    {
        $stats = (new OpsTicketModel())->dashboardStats((int) $brandId, $user);

        return array(
            'my_open'       => (int) ($stats['my_open'] ?? $stats['open_tickets'] ?? 0),
            'open_tickets'  => (int) ($stats['open_tickets'] ?? 0),
            'high_priority' => (int) ($stats['high_priority'] ?? 0),
            'by_type'       => is_array($stats['by_type'] ?? null) ? $stats['by_type'] : array(),
        );
    }
}

<?php

namespace App\Models\AssetManagement\Pages;

use App\Models\AssetManagement\OpsTicketModel;

/**
 * admin-dashboardModel
 * Data provider for the Admin Dashboard page.
 * Delegates to the shared OpsTicketModel so operational logic stays in one place.
 */
class AdminDashboardModel
{
    /** Admin operations overview stats. */
    public function stats($brandId, array $user)
    {
        $stats = (new OpsTicketModel())->dashboardStats((int) $brandId, $user);

        return array(
            'open_tickets'  => (int) ($stats['open_tickets'] ?? 0),
            'submitted'     => (int) ($stats['submitted'] ?? 0),
            'in_progress'   => (int) ($stats['in_progress'] ?? 0),
            'completed'     => (int) ($stats['completed'] ?? 0),
            'high_priority' => (int) ($stats['high_priority'] ?? 0),
            'by_type'       => is_array($stats['by_type'] ?? null) ? $stats['by_type'] : array(),
        );
    }
}

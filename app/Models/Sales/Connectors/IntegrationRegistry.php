<?php

namespace App\Models\Sales\Connectors;

/**
 * Optional module connectors. Never report Connected without a real flag/health check.
 * Unavailable modules must not block Sales.
 */
class IntegrationRegistry
{
    public static function status(array $context = array()): array
    {
        $flags = isset($context['integrations']) && is_array($context['integrations'])
            ? $context['integrations']
            : array();
        $modules = isset($context['modules']) && is_array($context['modules'])
            ? $context['modules']
            : array();

        $defs = array(
            'crm' => array(
                'label' => 'CRM',
                'available' => !empty($modules['crm']) || self::tableExists('crm_opportunities') || self::tableExists('crm_sales_handoffs'),
            ),
            'hrms' => array(
                'label' => 'HRMS',
                'available' => class_exists('\\App\\Services\\Hrms\\HrmsEmployeeService') || class_exists('\\App\\Services\\Sales\\HrmsEmployeeService'),
            ),
            'inventory' => array(
                'label' => 'Inventory',
                'available' => class_exists('\\App\\Models\\Inventory\\InventoryRequestsModel') || self::tableExists('inv_requests') || self::tableExists('inventory_requests'),
            ),
            'manufacturing' => array(
                'label' => 'Manufacturing',
                'available' => !empty($modules['manufacturing']) || !empty($flags['manufacturing']) || self::tableExists('mfg_orders'),
            ),
            'finance' => array(
                'label' => 'Finance',
                'available' => class_exists('\\App\\Controllers\\finance\\FinanceController') || !empty($modules['finance']) || self::tableExists('finance_vouchers'),
            ),
            'procurement' => array(
                'label' => 'Procurement',
                'available' => !empty($modules['procurement']) || !empty($flags['procurement']),
            ),
            'dms' => array(
                'label' => 'DMS',
                'available' => !empty($modules['dms']) || !empty($flags['dms']) || self::tableExists('dms_documents'),
            ),
        );

        $items = array();
        foreach ($defs as $key => $meta) {
            $connected = !empty($flags[$key]) && !empty($flags[$key]['connected']);
            if (isset($flags[$key]) && is_bool($flags[$key])) {
                $connected = $flags[$key];
            }
            // CRM is "connected" when module enabled — built-in handoff path
            if ($key === 'crm' && !empty($meta['available']) && !empty($modules['crm'])) {
                $connected = true;
            }
            $available = !empty($meta['available']);
            $status = 'unavailable';
            if ($connected) {
                $status = 'connected';
            } elseif ($available) {
                $status = 'available';
            }
            $items[] = array(
                'key' => $key,
                'label' => $meta['label'],
                'status' => $status,
                'connected' => $connected,
                'available' => $available,
                'last_sync' => is_array($flags[$key] ?? null) ? ($flags[$key]['last_sync'] ?? null) : null,
                'last_error' => $connected
                    ? null
                    : ($available
                        ? 'Not connected — Sales continues without this module.'
                        : 'Not installed / not detected'),
                'verify' => $available,
            );
        }
        return $items;
    }

    protected static function tableExists(string $table): bool
    {
        try {
            $db = \Config\Sales_Database::ci();
            return $db && $db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

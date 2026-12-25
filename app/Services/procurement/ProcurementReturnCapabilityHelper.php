<?php

namespace App\Services\procurement;

use App\Models\Procurement\ProcurementDashboardModel;

/**
 * Capability resolver for Purchase Return / Replacement.
 * Wraps existing moduleCaps — does not replace IntegrationModel.
 * PHP 7.4 compatible.
 */
class ProcurementReturnCapabilityHelper
{
    /**
     * @param array|null $user
     * @return array
     */
    public static function resolve($user = null)
    {
        $caps = array('has_inventory' => false, 'has_finance' => false);
        try {
            $caps = (new ProcurementDashboardModel())->moduleCaps(is_array($user) ? $user : array());
        } catch (\Throwable $e) {
        }

        $hasInv = !empty($caps['has_inventory']);
        $hasFin = !empty($caps['has_finance']);

        return array(
            'has_inventory_module' => $hasInv,
            'has_finance_module' => $hasFin,
            'has_inventory' => $hasInv,
            'has_finance' => $hasFin,
            'can_send_to_inventory' => $hasInv,
            'can_send_to_finance' => $hasFin,
            'can_create_inventory_dispatch' => $hasInv,
            'can_create_replacement_grn' => $hasInv,
            'can_record_financial_adjustment' => $hasFin,
            'dispatch_label' => $hasInv ? 'Send to Inventory' : 'Record Dispatch',
            'finance_label' => $hasFin ? 'Send to Finance' : 'Record External Financial Completion',
            'replacement_receipt_label' => $hasInv ? 'Replacement GRN' : 'Replacement Receipt Record',
            'inventory_handling_mode' => $hasInv ? 'inventory_module' : 'procurement_internal',
            'finance_handling_mode' => $hasFin ? 'finance_module' : 'external_manual',
            'dispatch_handling_mode' => $hasInv ? 'inventory_module' : 'procurement_internal',
            'replacement_receipt_mode' => $hasInv ? 'inventory_module' : 'procurement_internal',
        );
    }
}

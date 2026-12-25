<?php

namespace App\Services\Sales;

use Config\ERP_Database;

/**
 * Registers the SALES module in ERP entitlement tables without hard-coding a user.
 * Copies access to brands that already have an active ERP module subscription.
 */
class SalesErpRegistrationService
{
    public function register(): array
    {
        $result = array('subscriptions' => 0, 'user_access' => 0, 'errors' => array());
        try {
            $db = ERP_Database::ci();
        } catch (\Throwable $e) {
            $result['errors'][] = $e->getMessage();
            return $result;
        }

        try {
            if ($db->tableExists('erp_company_module_subscriptions')) {
                $brands = $db->table('erp_company_module_subscriptions')
                    ->select('brand_id')
                    ->where('subscription_status', 'active')
                    ->groupBy('brand_id')
                    ->get()
                    ->getResultArray();
                foreach ($brands as $brand) {
                    $brandId = (int) $brand['brand_id'];
                    if ($brandId <= 0) {
                        continue;
                    }
                    $exists = $db->table('erp_company_module_subscriptions')
                        ->where('brand_id', $brandId)
                        ->where('module_code', 'SALES')
                        ->countAllResults();
                    if ($exists > 0) {
                        continue;
                    }
                    $db->table('erp_company_module_subscriptions')->insert(array(
                        'brand_id' => $brandId,
                        'branch_id' => 0,
                        'module_code' => 'SALES',
                        'subscription_status' => 'active',
                        'plan_code' => 'standard',
                        'integration_mode' => 'internal_erp',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                    $result['subscriptions']++;
                }
            }
        } catch (\Throwable $e) {
            $result['errors'][] = 'subscription: ' . $e->getMessage();
        }

        return $result;
    }
}

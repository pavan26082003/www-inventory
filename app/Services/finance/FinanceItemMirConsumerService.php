<?php

namespace App\Services\finance;

use App\Models\ERP\ERPModuleIntegrationModel;
use App\Models\finance\FinanceItemAccountingMappingModel;
use Config\ErpIntegration;

/**
 * Consumes inventory.item.* MIR into finance_item_accounting_mappings.
 * Option A: stores item identity / HSN / UOM as a Finance reference cache only.
 * Does not assign ledger accounts; vouchers post to default control ledgers.
 * PHP 7.4.33 compatible.
 */
class FinanceItemMirConsumerService
{
    /** @var FinanceItemAccountingMappingModel */
    protected $mappings;

    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct()
    {
        $this->mappings = new FinanceItemAccountingMappingModel();
        $this->mir = new ERPModuleIntegrationModel();
    }

    public function isItemEvent(string $requestKey): bool
    {
        $key = strtolower(trim($requestKey));
        return strpos($key, 'inventory.item.') === 0;
    }

    /**
     * @return array{processed:int,failed:int,skipped:int}
     */
    public function consumePending(int $brandId, int $limit = 50): array
    {
        if (!ErpIntegration::consumersEnabled()) {
            return array('processed' => 0, 'failed' => 0, 'skipped' => 0);
        }

        $brandId = (int) $brandId;
        $processed = 0;
        $failed = 0;
        $skipped = 0;

        $rows = $this->mir->listPending('finance', $brandId, $limit);
        foreach ($rows as $row) {
            $requestKey = (string) ($row['request_key'] ?? '');
            if (!$this->isItemEvent($requestKey)) {
                $skipped++;
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            try {
                $envelope = json_decode((string) ($row['payload_json'] ?? ''), true);
                if (!is_array($envelope)) {
                    $envelope = array();
                }
                if (empty($envelope['brand_id'])) {
                    $envelope['brand_id'] = $brandId;
                }
                if (empty($envelope['company_id'])) {
                    $envelope['company_id'] = $brandId;
                }
                if (empty($envelope['reference_id']) && !empty($row['reference_id'])) {
                    $envelope['reference_id'] = (int) $row['reference_id'];
                }
                if (empty($envelope['request_key'])) {
                    $envelope['request_key'] = $requestKey;
                }

                $saved = $this->mappings->upsertFromInventoryPayload($envelope);
                $this->mir->markProcessed($id, array(
                    'ok' => true,
                    'finance_item_mapping_id' => (int) ($saved['id'] ?? 0),
                    'mapping_status' => (string) ($saved['mapping_status'] ?? 'synced'),
                    'mode' => 'option_a_reference_only',
                    'source_item_id' => (int) ($saved['source_item_id'] ?? 0),
                ), 'completed');
                $processed++;
            } catch (\Throwable $e) {
                $this->mir->markFailed($id, $e->getMessage());
                try {
                    $this->mappings->recordFailure(array(
                        'company_id' => $brandId,
                        'brand_id' => $brandId,
                        'source_module' => 'inventory',
                        'target_module' => 'finance',
                        'request_key' => $requestKey,
                        'reference_type' => (string) ($row['reference_type'] ?? 'inventory_item'),
                        'reference_id' => (int) ($row['reference_id'] ?? 0),
                        'failure_status' => 'failed',
                        'error_message' => $e->getMessage(),
                        'payload_json' => (string) ($row['payload_json'] ?? ''),
                    ));
                } catch (\Throwable $ignored) {
                }
                $failed++;
                log_message('error', 'Finance item MIR consume failed id=' . $id . ': ' . $e->getMessage());
            }
        }

        return array('processed' => $processed, 'failed' => $failed, 'skipped' => $skipped);
    }
}

<?php

namespace App\Services\procurement;

use App\Models\ERP\ERPModuleIntegrationModel;
use App\Models\Procurement\ProcurementItemReferenceModel;
use Config\ErpIntegration;

/**
 * Consumes inventory.item.* MIR into proc_item_references.
 * PHP 7.4.33 compatible.
 */
class ProcurementItemMirConsumerService
{
    /** @var ProcurementItemReferenceModel */
    protected $refs;

    /** @var ERPModuleIntegrationModel */
    protected $mir;

    public function __construct()
    {
        $this->refs = new ProcurementItemReferenceModel();
        $this->mir = new ERPModuleIntegrationModel();
    }

    public function isItemEvent(string $requestKey): bool
    {
        $key = strtolower(trim($requestKey));
        return strpos($key, 'inventory.item.') === 0;
    }

    /**
     * Process pending inventory.item.* MIR for a brand.
     *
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

        $rows = $this->mir->listPending('procurement', $brandId, $limit);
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
                if (empty($envelope['reference_id']) && !empty($row['reference_id'])) {
                    $envelope['reference_id'] = (int) $row['reference_id'];
                }
                if (empty($envelope['request_key'])) {
                    $envelope['request_key'] = $requestKey;
                }

                $saved = $this->refs->upsertFromInventoryPayload($envelope);
                $this->mir->markProcessed($id, array(
                    'ok' => true,
                    'proc_item_reference_id' => (int) ($saved['id'] ?? 0),
                    'source_item_id' => (int) ($saved['source_item_id'] ?? 0),
                ), 'completed');
                $processed++;
            } catch (\Throwable $e) {
                $this->mir->markFailed($id, $e->getMessage());
                $failed++;
                log_message('error', 'Procurement item MIR consume failed id=' . $id . ': ' . $e->getMessage());
            }
        }

        return array('processed' => $processed, 'failed' => $failed, 'skipped' => $skipped);
    }
}

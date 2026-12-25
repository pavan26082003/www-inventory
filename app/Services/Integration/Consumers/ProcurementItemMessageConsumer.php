<?php

namespace App\Services\Integration\Consumers;

use App\Models\Procurement\ProcurementItemReferenceModel;
use App\Services\Integration\IntegrationMessageConsumerInterface;
use App\Services\Integration\IntegrationPermanentException;

class ProcurementItemMessageConsumer implements IntegrationMessageConsumerInterface
{
    /** @var ProcurementItemReferenceModel */
    private $model;

    public function __construct()
    {
        $this->model = new ProcurementItemReferenceModel();
    }

    public function inspect(array $message): array
    {
        $key = strtolower(trim((string) ($message['request_key'] ?? '')));
        if (strpos($key, 'inventory.item.') !== 0) {
            throw new IntegrationPermanentException('Unsupported Inventory item event.');
        }
        $envelope = json_decode((string) ($message['payload_json'] ?? ''), true);
        if (!is_array($envelope)) {
            throw new IntegrationPermanentException('Inventory item payload_json is not valid JSON.');
        }
        $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : $envelope;
        $brandId = (int) ($message['brand_id'] ?? $envelope['brand_id'] ?? $payload['brand_id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? $payload['source_item_id'] ?? $message['reference_id'] ?? 0);
        if ($brandId <= 0 || $itemId <= 0) {
            throw new IntegrationPermanentException('Inventory item event requires brand_id and item_id.');
        }
        $envelope['brand_id'] = $brandId;
        $envelope['reference_id'] = $itemId;
        $envelope['request_key'] = $key;
        return array(
            'envelope' => $envelope,
            'target_reference_type' => 'proc_item_reference',
            'target_reference_id' => $itemId,
        );
    }

    public function consume(array $message): array
    {
        $inspection = $this->inspect($message);
        $saved = $this->model->upsertFromInventoryPayload($inspection['envelope']);
        return array(
            'success' => true,
            'target_reference_type' => 'proc_item_reference',
            'target_reference_id' => (int) ($saved['id'] ?? 0),
            'target_reference_no' => (string) ($saved['source_item_code'] ?? ''),
        );
    }
}

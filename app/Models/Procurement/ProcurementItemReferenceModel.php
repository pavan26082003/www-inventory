<?php

namespace App\Models\Procurement;

use RuntimeException;

/** Procurement-owned reference copy of Inventory item identity data. */
class ProcurementItemReferenceModel extends ProcurementBaseModel
{
    protected $table = 'proc_item_references';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function upsertFromInventoryPayload(array $envelope): array
    {
        if (!$this->db->tableExists($this->table)) {
            throw new RuntimeException('proc_item_references is not installed. Apply the integration runtime schema patch.');
        }

        $payload = isset($envelope['payload']) && is_array($envelope['payload']) ? $envelope['payload'] : $envelope;
        $brandId = (int) ($envelope['brand_id'] ?? $payload['brand_id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? $payload['source_item_id'] ?? $envelope['reference_id'] ?? 0);
        if ($brandId <= 0 || $itemId <= 0) {
            throw new RuntimeException('Inventory item reference requires brand_id and item_id.');
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'brand_id' => $brandId,
            'source_module' => 'inventory',
            'source_item_id' => $itemId,
            'source_item_code' => (string) ($payload['item_code'] ?? $payload['sku'] ?? ''),
            'item_name' => (string) ($payload['item_name'] ?? $payload['name'] ?? ''),
            'hsn_code' => (string) ($payload['hsn_code'] ?? ''),
            'uom' => (string) ($payload['uom'] ?? $payload['unit'] ?? ''),
            'item_type' => (string) ($payload['item_type'] ?? ''),
            'payload_hash' => hash('sha256', json_encode($payload)),
            'source_updated_at' => !empty($payload['updated_at']) ? (string) $payload['updated_at'] : null,
            'last_event_key' => (string) ($envelope['request_key'] ?? ''),
            'updated_at' => $now,
        );

        $existing = $this->db->table($this->table)
            ->where('brand_id', $brandId)
            ->where('source_module', 'inventory')
            ->where('source_item_id', $itemId)
            ->get(1)->getRowArray();

        if (!empty($existing['id'])) {
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
            return $row;
        }

        $row['created_at'] = $now;
        $this->db->table($this->table)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        return $row;
    }
}

<?php

namespace App\Models\Crm;

class CrmTimelineModel extends CrmBaseModel
{
    protected $table = 'crm_timeline_events';

    public function add(array $context, string $entityType, int $entityId, string $eventType, string $description, array $meta = array()): int
    {
        if (!$this->tableExists($this->table) || $entityId <= 0) {
            return 0;
        }
        return $this->insertRow($context, array(
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'event_type' => $eventType,
            'actor_user_id' => $this->userId($context),
            'actor_name' => (string) ($context['display_name'] ?? 'User'),
            'description' => $description,
            'related_type' => $meta['related_type'] ?? null,
            'related_id' => isset($meta['related_id']) ? (int) $meta['related_id'] : null,
            'meta_json' => !empty($meta) ? json_encode($meta) : null,
        ));
    }

    public function forEntity(array $context, string $entityType, int $entityId, int $limit = 100): array
    {
        if (!$this->tableExists($this->table) || $entityId <= 0) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('entity_type', $entityType)->where('entity_id', $entityId)
            ->orderBy('id', 'DESC')->limit($limit);
        return $builder->get()->getResultArray();
    }
}

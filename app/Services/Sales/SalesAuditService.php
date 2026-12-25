<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Writes Sales audit rows. Never blocks the primary transaction on log failure.
 */
class SalesAuditService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct(?SalesBaseModel $model = null)
    {
        $this->model = $model ?: new SalesBaseModel();
    }

    public function log(array $context, string $entity, $entityId, string $action, $oldValue = null, $newValue = null): void
    {
        try {
            if (!$this->model->tableExists('sales_audit_logs')) {
                return;
            }
            $this->model->db()->table('sales_audit_logs')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'entity_type' => substr($entity, 0, 40),
                'entity_id' => (int) $entityId,
                'action' => substr($action, 0, 40),
                'old_value' => $oldValue === null ? null : json_encode($oldValue),
                'new_value' => $newValue === null ? null : json_encode($newValue),
                'user_id' => $this->model->userId($context),
                'user_name' => substr((string) ($context['display_name'] ?? ''), 0, 120),
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null,
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Sales audit log failed: ' . $e->getMessage());
        }
    }

    public function list(array $context, array $filters = array()): array
    {
        if (!$this->model->tableExists('sales_audit_logs')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_audit_logs');
        $this->model->applyTenant($builder, $context);
        if (!empty($filters['entity'])) {
            $builder->where('entity_type', $filters['entity']);
        }
        if (!empty($filters['entity_id'])) {
            $builder->where('entity_id', (int) $filters['entity_id']);
        }
        $builder->orderBy('id', 'DESC');
        return $this->model->paginateQuery(
            $builder,
            (int) ($filters['page'] ?? 1),
            (int) ($filters['per_page'] ?? 50)
        );
    }
}

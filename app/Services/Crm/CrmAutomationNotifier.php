<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Persist in-app notifications into sales_notifications when available.
 */
class CrmAutomationNotifier
{
    public function notify(array $context, int $userId, array $payload): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $model = new SalesBaseModel();
        if (!$model->tableExists('sales_notifications')) {
            return false;
        }
        try {
            $model->db()->table('sales_notifications')->insert(array(
                'company_id' => max(1, (int) ($context['company_id'] ?? 1)),
                'brand_id' => max(1, (int) ($context['brand_id'] ?? 1)),
                'user_id' => $userId,
                'type' => (string) ($payload['type'] ?? 'automation'),
                'title' => mb_substr((string) ($payload['title'] ?? 'CRM'), 0, 200),
                'message' => (string) ($payload['message'] ?? ''),
                'entity_type' => (string) ($payload['entity_type'] ?? ''),
                'entity_id' => (int) ($payload['entity_id'] ?? 0) ?: null,
                'action_url' => (string) ($payload['action_url'] ?? ''),
                'channel' => 'in_app',
                'priority' => (string) ($payload['priority'] ?? 'Medium'),
                'is_read' => 0,
                'created_by' => (int) ($context['user_id'] ?? 0) ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

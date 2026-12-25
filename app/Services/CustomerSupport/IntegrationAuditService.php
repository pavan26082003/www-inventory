<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationRequestModel;

/**
 * Sanitized API audit. Never stores tokens, secrets, or request bodies.
 * PHP 7.4.33 compatible.
 */
class IntegrationAuditService
{
    /** @var IntegrationRequestModel */
    protected $model;

    public function __construct()
    {
        $this->model = new IntegrationRequestModel();
    }

    public function record(array $auth, $action, $endpoint, $method, $httpStatus, $started, array $ticket = array())
    {
        try {
            $duration = (int) round((microtime(true) - (float) $started) * 1000);
            $clientId = !empty($auth['client_id']) ? (int) $auth['client_id'] : 0;
            $this->model->insertRequest(array(
                'request_id' => bin2hex(random_bytes(16)),
                'client_id' => $clientId > 0 ? $clientId : null,
                'module_code' => isset($auth['module_code']) && $auth['module_code'] !== ''
                    ? (string) $auth['module_code']
                    : null,
                'method' => strtoupper(substr((string) $method, 0, 12)),
                'action' => substr((string) $action, 0, 60),
                'endpoint' => substr((string) $endpoint, 0, 190),
                'actor_type' => isset($auth['actor_type']) ? (string) $auth['actor_type'] : 'MODULE',
                'actor_factor_user_id' => isset($auth['factor_user_id']) && $auth['factor_user_id'] !== ''
                    ? (string) $auth['factor_user_id']
                    : null,
                'ticket_id' => !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : (!empty($ticket['ticket_id']) ? (int) $ticket['ticket_id'] : null),
                'ticket_number' => isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : null,
                'status' => $httpStatus >= 200 && $httpStatus < 400 ? 'accepted' : 'failed',
                'http_status' => (int) $httpStatus,
                'duration_ms' => $duration,
                'created_at' => date('Y-m-d H:i:s')
            ));

            if ($clientId > 0) {
                (new \App\Models\CustomerSupport\IntegrationClientModel())
                    ->recordRequestOutcome($clientId, (int) $httpStatus);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support integration audit failed: ' . $e->getMessage());
        }
    }

    public function listRecent($limit = 50, $moduleCode = '')
    {
        return $this->model->listRecent($limit, $moduleCode);
    }
}

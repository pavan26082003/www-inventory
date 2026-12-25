<?php

namespace App\Services\HRMS;

/**
 * Processes appraisal action requests via the ERP Requests HTTP API.
 * Source of truth remains hrms_appraisal_action_requests.
 * ERP acceptance = in_progress (not completed).
 * PHP 7.4 compatible.
 */
class AppraisalActionRequestProcessor
{
    /**
     * @param object $model HRMSAppraisalsModel
     * @param array $row Action request row
     * @return array{ok:bool,status:string,external_request_id?:string,erp_request_no?:string,message?:string,correlation_id?:string,idempotency_key?:string,business_completed?:bool}
     */
    public function processOne($model, array $row, int $actorUserId = 0): array
    {
        $actionType = strtolower(trim((string) ($row['action_type'] ?? '')));
        $id = (int) ($row['id'] ?? 0);
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $correlationId = trim((string) ($row['correlation_id'] ?? ''));
        if ($correlationId === '') {
            $correlationId = 'APPR-ACT-' . $brandId . '-' . $id . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 8));
        }
        $idempotencyKey = trim((string) ($row['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = 'appr-action-' . $brandId . '-' . $id . '-' . $actionType;
        }

        $payload = array();
        if (!empty($row['request_payload']) && is_array($row['request_payload'])) {
            $payload = $row['request_payload'];
        } elseif (method_exists($model, 'decodeJsonArrayPublic')) {
            $payload = $model->decodeJsonArrayPublic($row['request_payload_json'] ?? null);
        } elseif (!empty($row['request_payload_json'])) {
            $decoded = json_decode((string) $row['request_payload_json'], true);
            $payload = is_array($decoded) ? $decoded : array();
        }

        try {
            $client = new ErpRequestsHttpClient();
            $targetModule = $this->targetModuleForAction($actionType);
            $response = $client->create(array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? ($payload['branch_id'] ?? '')),
                'department_id' => (int) ($row['department_id'] ?? ($payload['department_id'] ?? 0)),
                'request_type' => 'hrms_appraisal_action',
                'request_category' => 'hrms_appraisal',
                'request_title' => $this->titleForAction($actionType, $row),
                'source_module' => 'hrms_appraisals',
                'source_reference_type' => 'hrms_appraisal_action_request',
                'source_reference_id' => $id,
                'source_reference_no' => (string) ($row['action_title'] ?? ('action-' . $id)),
                'target_module' => $targetModule,
                'target_reference_type' => $actionType,
                'actor_user_id' => $actorUserId,
                'requested_by_user_id' => $actorUserId,
                'priority' => 'normal',
                'payload' => array(
                    'action_type' => $actionType,
                    'appraisal_action_request_id' => $id,
                    'final_result_id' => (int) ($row['final_result_id'] ?? 0),
                    'assignment_id' => (int) ($row['assignment_id'] ?? 0),
                    'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
                    'request_payload' => $payload,
                ),
            ), $idempotencyKey, $correlationId);

            if (empty($response['success'])) {
                $msg = (string) ($response['message'] ?? 'ERP Requests API rejected the action.');
                if ($msg === '' && !empty($response['http_status'])) {
                    $msg = 'ERP Requests API HTTP ' . (int) $response['http_status'];
                }
                return array(
                    'ok' => false,
                    'status' => 'failed',
                    'message' => $msg !== '' ? $msg : 'ERP Requests API call failed.',
                    'correlation_id' => $correlationId,
                    'idempotency_key' => $idempotencyKey,
                    'business_completed' => false,
                );
            }

            $data = is_array($response['data'] ?? null) ? $response['data'] : array();
            $externalId = (string) ($data['id'] ?? '');
            $requestNo = (string) ($data['request_no'] ?? '');

            // Optionally reconcile immediately — still not completed unless target confirms apply.
            $businessCompleted = false;
            if ($externalId !== '' || $requestNo !== '') {
                try {
                    $statusResp = $client->status(array(
                        'id' => (int) $externalId,
                        'request_no' => $requestNo,
                        'idempotency_key' => $idempotencyKey,
                        'correlation_id' => $correlationId,
                    ));
                    if (!empty($statusResp['success']) && !empty($statusResp['data']['completed'])) {
                        $businessCompleted = true;
                    }
                    if (!empty($statusResp['success']) && !empty($statusResp['data']['failed'])) {
                        return array(
                            'ok' => false,
                            'status' => 'failed',
                            'external_request_id' => $externalId,
                            'erp_request_no' => $requestNo,
                            'message' => 'ERP target reported failure for this request.',
                            'correlation_id' => $correlationId,
                            'idempotency_key' => $idempotencyKey,
                            'business_completed' => false,
                        );
                    }
                } catch (\Throwable $e) {
                    // Status probe is best-effort; acceptance alone keeps in_progress.
                }
            }

            return array(
                'ok' => true,
                // ERP accepted/queued the request — local status stays in_progress until business completion.
                'status' => $businessCompleted ? 'completed' : 'in_progress',
                'external_request_id' => $externalId,
                'erp_request_no' => $requestNo,
                'message' => $businessCompleted
                    ? 'ERP target confirmed completion.'
                    : 'ERP request accepted; awaiting target-module completion.',
                'correlation_id' => $correlationId,
                'idempotency_key' => $idempotencyKey,
                'business_completed' => $businessCompleted,
            );
        } catch (\Throwable $e) {
            return array(
                'ok' => false,
                'status' => 'failed',
                'message' => $e->getMessage(),
                'correlation_id' => $correlationId,
                'idempotency_key' => $idempotencyKey,
                'business_completed' => false,
            );
        }
    }

    /**
     * Reconcile an in-progress action against ERP status API.
     *
     * @return array{ok:bool,status:string,message?:string,business_completed?:bool}
     */
    public function reconcileOne($model, array $row): array
    {
        $externalId = trim((string) ($row['external_request_id'] ?? ''));
        $requestNo = trim((string) ($row['erp_request_no'] ?? ''));
        $idempotencyKey = trim((string) ($row['idempotency_key'] ?? ''));
        $correlationId = trim((string) ($row['correlation_id'] ?? ''));
        if ($externalId === '' && $requestNo === '' && $idempotencyKey === '' && $correlationId === '') {
            return array('ok' => false, 'status' => 'in_progress', 'message' => 'No ERP reference available to reconcile.', 'business_completed' => false);
        }

        try {
            $client = new ErpRequestsHttpClient();
            $statusResp = $client->status(array(
                'id' => (int) $externalId,
                'request_no' => $requestNo,
                'idempotency_key' => $idempotencyKey,
                'correlation_id' => $correlationId,
            ));
            if (empty($statusResp['success']) || empty($statusResp['data']['found'])) {
                return array('ok' => true, 'status' => 'in_progress', 'message' => 'ERP status not found yet.', 'business_completed' => false);
            }
            $data = $statusResp['data'];
            if (!empty($data['failed'])) {
                return array('ok' => false, 'status' => 'failed', 'message' => 'ERP target failed.', 'business_completed' => false);
            }
            if (!empty($data['completed'])) {
                return array('ok' => true, 'status' => 'completed', 'message' => 'ERP target completed.', 'business_completed' => true);
            }
            return array('ok' => true, 'status' => 'in_progress', 'message' => 'ERP request still in progress.', 'business_completed' => false);
        } catch (\Throwable $e) {
            return array('ok' => false, 'status' => 'in_progress', 'message' => $e->getMessage(), 'business_completed' => false);
        }
    }

    private function targetModuleForAction(string $actionType): string
    {
        switch ($actionType) {
            case 'increment':
            case 'salary_revision':
            case 'payroll_increment':
                return 'payroll';
            case 'promotion':
            case 'employee_promotion':
            case 'confirmation':
            case 'employee_confirmation':
            case 'transfer':
            case 'employee_transfer':
                return 'employee_master';
            case 'training':
            case 'training_request':
                return 'training';
            case 'pip':
            case 'pip_tracking':
                return 'hrms';
            default:
                return 'erp';
        }
    }

    private function titleForAction(string $actionType, array $row): string
    {
        $title = trim((string) ($row['action_title'] ?? ''));
        if ($title !== '') {
            return $title;
        }
        $label = $actionType !== '' ? str_replace('_', ' ', $actionType) : 'action';
        return 'Appraisal ' . ucwords($label) . ' request #' . (int) ($row['id'] ?? 0);
    }
}

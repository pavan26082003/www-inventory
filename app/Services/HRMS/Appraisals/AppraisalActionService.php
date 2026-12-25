<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;

/** Downstream appraisal action-request orchestration service. PHP 7.4 compatible. */
class AppraisalActionService extends AppraisalResultModel
{
public function generateFinalResultActionRequests($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->generateFinalResultActionRequests($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;

        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to create appraisal action requests.');
        }
        if (!$this->hasTable($this->tables['action_requests'])) {
            throw new \RuntimeException('Appraisal action request table is not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.');
        }

        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        if ($resultId <= 0) {
            throw new \RuntimeException('Select a final result first.');
        }

        $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        if (empty($detail)) {
            throw new \RuntimeException('Final result was not found.');
        }

        $blockReason = $this->finalResultActionRequestBlockReason($detail, $viewerContext);
        if ($blockReason !== '') {
            throw new \RuntimeException($blockReason);
        }

        $created = array();
        $existing = array();
        $recommendations = $this->actionableFinalResultRecommendations($detail);
        foreach ($recommendations as $recommendation) {
            $actionType = $this->actionRequestTypeForRecommendation((string) ($recommendation['recommendation_type'] ?? ''));
            if ($actionType === '') {
                continue;
            }
            $row = $this->upsertFinalResultActionRequest($brandId, $viewerUserId, $detail, $recommendation, $actionType);
            if (!empty($row['_already_existing'])) {
                $existing[] = $row;
            } else {
                $created[] = $row;
            }
        }

        $saved = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_action_requests.generated', array(), array(
            'result_id' => $resultId,
            'created_count' => count($created),
            'existing_count' => count($existing),
        ), $meta);
        $this->notifyFinalResultEvent($brandId, $viewerUserId, $saved ?: $detail, 'action_requests_created', 'Appraisal action requests created', 'Queued follow-up action requests were created for Payroll / Employee Master processing. No payroll or employee master data has been updated yet.', null);

        return array(
            'created' => $created,
            'existing' => $existing,
            'selected_result' => $saved ?: array(),
        );
    }

public function processFinalResultActionRequests($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        // Claim rows in a short transaction, call ERP HTTP outside any HRMS transaction,
        // then persist outcomes in another short transaction.
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to process appraisal action requests.');
        }
        if (!$this->hasTable($this->tables['action_requests'])) {
            throw new \RuntimeException('Appraisal action request table is not installed yet.');
        }

        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        $actionId = (int) ($payload['action_request_id'] ?? ($payload['action_id'] ?? 0));
        $retryFailed = !empty($payload['retry']);
        $reconcileOnly = !empty($payload['reconcile']);
        $table = $this->tables['action_requests'];

        if ($reconcileOnly) {
            return $this->reconcileFinalResultActionRequests($brandId, $viewerUserId, $payload, $viewerContext, $meta);
        }

        $claimed = $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $table, $actionId, $resultId, $retryFailed) {
            $sql = "SELECT * FROM {$table} WHERE brand_id = ? AND status <> 'cancelled'";
            $params = array($brandId);
            if ($actionId > 0) {
                $sql .= ' AND id = ?';
                $params[] = $actionId;
            } elseif ($resultId > 0) {
                $sql .= ' AND final_result_id = ?';
                $params[] = $resultId;
            } else {
                throw new \RuntimeException('Select a final result or action request to process.');
            }
            if ($retryFailed) {
                $sql .= " AND action_status IN ('failed','pending','queued')";
            } else {
                $sql .= " AND action_status IN ('pending','queued')";
            }
            $sql .= ' ORDER BY id ASC LIMIT 50';
            $rows = $this->fetchAll($sql, $params);
            if (empty($rows)) {
                throw new \RuntimeException('No pending (or failed) action requests found to process.');
            }

            $claimedRows = array();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                $fromStatus = strtolower(trim((string) ($row['action_status'] ?? 'pending')));
                if ($fromStatus === 'queued' || $fromStatus === '') {
                    $fromStatus = 'pending';
                }
                if ($fromStatus === 'processing') {
                    $fromStatus = 'in_progress';
                }
                $this->assertAppraisalStatusTransition('action_request', $fromStatus, 'in_progress');
                $now = date('Y-m-d H:i:s');
                $attempts = (int) ($row['attempt_count'] ?? 0) + 1;
                $update = array('action_status' => 'in_progress', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($table, 'attempt_count')) {
                    $update['attempt_count'] = $attempts;
                }
                if ($this->hasAppraisalColumn($table, 'claimed_at')) {
                    $update['claimed_at'] = $now;
                }
                if ($this->hasAppraisalColumn($table, 'claimed_by_user_id')) {
                    $update['claimed_by_user_id'] = $viewerUserId > 0 ? $viewerUserId : null;
                }
                if ($this->hasAppraisalColumn($table, 'correlation_id') && empty($row['correlation_id'])) {
                    $update['correlation_id'] = 'APPR-ACT-' . $brandId . '-' . $id . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 8));
                    $row['correlation_id'] = $update['correlation_id'];
                }
                if ($this->hasAppraisalColumn($table, 'idempotency_key') && empty($row['idempotency_key'])) {
                    $actionType = strtolower(trim((string) ($row['action_type'] ?? 'action')));
                    $update['idempotency_key'] = 'appr-action-' . $brandId . '-' . $id . '-' . $actionType;
                    $row['idempotency_key'] = $update['idempotency_key'];
                }
                $this->dbUpdateRow($table, $update, array('brand_id' => $brandId, 'id' => $id));
                $row['action_status'] = 'in_progress';
                $row['attempt_count'] = $attempts;
                $claimedRows[] = $this->formatFinalResultActionRequestRow($row);
            }
            return $claimedRows;
        });

        $processor = new \App\Services\HRMS\AppraisalActionRequestProcessor();
        $outcomes = array();
        foreach ($claimed as $formatted) {
            $outcomes[] = array(
                'row' => $formatted,
                'result' => $processor->processOne($this, $formatted, $viewerUserId),
            );
        }

        return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $table, $outcomes, $resultId, $claimed, $viewerContext, $meta) {
            $processed = array();
            $failed = array();
            $inProgress = array();
            foreach ($outcomes as $item) {
                $row = $item['row'];
                $result = $item['result'];
                $id = (int) ($row['id'] ?? 0);
                $ok = !empty($result['ok']);
                $finalStatus = $ok
                    ? ((!empty($result['business_completed']) || (($result['status'] ?? '') === 'completed')) ? 'completed' : 'in_progress')
                    : 'failed';
                $this->assertAppraisalStatusTransition('action_request', 'in_progress', $finalStatus);

                $done = array(
                    'action_status' => $finalStatus,
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                if ($this->hasAppraisalColumn($table, 'correlation_id') && !empty($result['correlation_id'])) {
                    $done['correlation_id'] = (string) $result['correlation_id'];
                }
                if ($this->hasAppraisalColumn($table, 'idempotency_key') && !empty($result['idempotency_key'])) {
                    $done['idempotency_key'] = (string) $result['idempotency_key'];
                }
                if ($this->hasAppraisalColumn($table, 'external_request_id') && !empty($result['external_request_id'])) {
                    $done['external_request_id'] = (string) $result['external_request_id'];
                }
                if ($this->hasAppraisalColumn($table, 'erp_request_no') && !empty($result['erp_request_no'])) {
                    $done['erp_request_no'] = (string) $result['erp_request_no'];
                }
                if ($this->hasAppraisalColumn($table, 'last_error')) {
                    $done['last_error'] = $ok ? null : substr((string) ($result['message'] ?? 'Processing failed'), 0, 500);
                }
                if ($this->hasAppraisalColumn($table, 'processed_at') && $ok) {
                    $done['processed_at'] = date('Y-m-d H:i:s');
                }
                if ($this->hasAppraisalColumn($table, 'completed_at') && $finalStatus === 'completed') {
                    $done['completed_at'] = date('Y-m-d H:i:s');
                }
                if ($this->hasAppraisalColumn($table, 'target_status')) {
                    $done['target_status'] = $finalStatus === 'completed' ? 'completed' : ($ok ? 'accepted' : 'failed');
                }
                $this->dbUpdateRow($table, $done, array('brand_id' => $brandId, 'id' => $id));
                $savedRow = $this->fetchFinalResultActionRequestById($brandId, $id);
                if ($finalStatus === 'completed') {
                    $processed[] = $savedRow;
                } elseif ($finalStatus === 'in_progress') {
                    $inProgress[] = $savedRow;
                } else {
                    $failed[] = $savedRow;
                }
            }

            $detailResultId = $resultId > 0 ? $resultId : (int) ($claimed[0]['final_result_id'] ?? 0);
            $saved = $detailResultId > 0
                ? $this->getFinalResultDetail($brandId, $viewerUserId, $detailResultId, array_merge($viewerContext, array('_force_all_results' => true)))
                : array();
            $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_action_requests.processed', array(), array(
                'completed' => count($processed),
                'in_progress' => count($inProgress),
                'failed' => count($failed),
                'result_id' => $detailResultId,
            ), $meta);

            return array(
                'processed' => $processed,
                'in_progress' => $inProgress,
                'failed' => $failed,
                'selected_result' => $saved ?: array(),
            );
        });
    }

public function reconcileFinalResultActionRequests($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to reconcile appraisal action requests.');
        }
        $table = $this->tables['action_requests'];
        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        $actionId = (int) ($payload['action_request_id'] ?? ($payload['action_id'] ?? 0));

        $sql = "SELECT * FROM {$table} WHERE brand_id = ? AND action_status = 'in_progress' AND status <> 'cancelled'";
        $params = array($brandId);
        if ($actionId > 0) {
            $sql .= ' AND id = ?';
            $params[] = $actionId;
        } elseif ($resultId > 0) {
            $sql .= ' AND final_result_id = ?';
            $params[] = $resultId;
        }
        $sql .= ' ORDER BY id ASC LIMIT 50';
        $rows = $this->fetchAll($sql, $params);
        if (empty($rows)) {
            return array('processed' => array(), 'in_progress' => array(), 'failed' => array(), 'selected_result' => array());
        }

        $processor = new \App\Services\HRMS\AppraisalActionRequestProcessor();
        $outcomes = array();
        foreach ($rows as $row) {
            $formatted = $this->formatFinalResultActionRequestRow($row);
            $outcomes[] = array('row' => $formatted, 'result' => $processor->reconcileOne($this, $formatted));
        }

        return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $table, $outcomes, $resultId, $viewerContext, $meta) {
            $processed = array();
            $failed = array();
            $inProgress = array();
            foreach ($outcomes as $item) {
                $id = (int) ($item['row']['id'] ?? 0);
                $result = $item['result'];
                $status = (string) ($result['status'] ?? 'in_progress');
                if (!in_array($status, array('completed', 'failed', 'in_progress'), true)) {
                    $status = 'in_progress';
                }
                if ($status !== 'in_progress') {
                    $this->assertAppraisalStatusTransition('action_request', 'in_progress', $status);
                }
                $done = array('action_status' => $status, 'updated_at' => date('Y-m-d H:i:s'));
                if ($this->hasAppraisalColumn($table, 'last_reconciled_at')) {
                    $done['last_reconciled_at'] = date('Y-m-d H:i:s');
                }
                if ($this->hasAppraisalColumn($table, 'completed_at') && $status === 'completed') {
                    $done['completed_at'] = date('Y-m-d H:i:s');
                }
                if ($this->hasAppraisalColumn($table, 'last_error')) {
                    $done['last_error'] = $status === 'failed' ? substr((string) ($result['message'] ?? 'Failed'), 0, 500) : null;
                }
                if ($this->hasAppraisalColumn($table, 'target_status')) {
                    $done['target_status'] = $status;
                }
                $this->dbUpdateRow($table, $done, array('brand_id' => $brandId, 'id' => $id));
                $savedRow = $this->fetchFinalResultActionRequestById($brandId, $id);
                if ($status === 'completed') {
                    $processed[] = $savedRow;
                } elseif ($status === 'failed') {
                    $failed[] = $savedRow;
                } else {
                    $inProgress[] = $savedRow;
                }
            }
            $detailResultId = $resultId > 0 ? $resultId : (int) ($outcomes[0]['row']['final_result_id'] ?? 0);
            $saved = $detailResultId > 0
                ? $this->getFinalResultDetail($brandId, $viewerUserId, $detailResultId, array_merge($viewerContext, array('_force_all_results' => true)))
                : array();
            $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_action_requests.reconciled', array(), array(
                'completed' => count($processed),
                'in_progress' => count($inProgress),
                'failed' => count($failed),
            ), $meta);
            return array(
                'processed' => $processed,
                'in_progress' => $inProgress,
                'failed' => $failed,
                'selected_result' => $saved ?: array(),
            );
        });
    }

protected function upsertFinalResultActionRequest($brandId, int $viewerUserId, array $detail, array $recommendation, string $actionType): array
    {
        $table = $this->tables['action_requests'];
        $resultId = (int) ($detail['id'] ?? 0);
        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        $cycleId = (int) ($detail['cycle_id'] ?? 0);
        $employeeUserId = (int) ($detail['employee_user_id'] ?? 0);
        $recommendationId = (int) ($recommendation['id'] ?? 0);
        $now = date('Y-m-d H:i:s');

        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND action_type = ? AND status <> 'cancelled' ORDER BY id DESC LIMIT 1",
            array($brandId, $resultId, $actionType)
        );

        if (!empty($existing['id'])) {
            $row = $this->fetchFinalResultActionRequestById($brandId, (int) $existing['id']);
            $row['_already_existing'] = true;
            return $row;
        }

        $payload = is_array($recommendation['recommendation_payload_array'] ?? null)
            ? $recommendation['recommendation_payload_array']
            : $this->decodeJsonArray($recommendation['recommendation_payload'] ?? null);

        $effectiveDate = trim((string) ($recommendation['effective_date'] ?? ($payload['effective_date'] ?? '')));
        if ($effectiveDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            $effectiveDate = '';
        }

        $requestPayload = array(
            'final_result_id' => $resultId,
            'assignment_id' => $assignmentId,
            'cycle_id' => $cycleId,
            'cycle_name' => (string) ($detail['cycle_name'] ?? ''),
            'employee_user_id' => $employeeUserId,
            'employee_external_user_id' => (int) ($detail['employee_external_user_id'] ?? 0),
            'employee_factor_user_id' => (int) ($detail['employee_factor_user_id'] ?? 0),
            'employee_code' => (string) ($detail['employee_code'] ?? ''),
            'employee_name' => (string) ($detail['employee_name'] ?? ''),
            'department_name' => (string) ($detail['department_name'] ?? ''),
            'designation_name' => (string) ($detail['designation_name'] ?? ''),
            'final_score' => (float) ($detail['final_score'] ?? 0),
            'final_rating' => (float) ($detail['final_rating'] ?? 0),
            'final_grade' => (string) ($detail['final_grade'] ?? ''),
            'recommendation_type' => (string) ($recommendation['recommendation_type'] ?? ''),
            'recommendation_status' => (string) ($recommendation['recommendation_status'] ?? ''),
            'recommendation_payload' => $payload,
        );

        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => $cycleId,
            'assignment_id' => $assignmentId,
            'final_result_id' => $resultId,
            'employee_user_id' => $employeeUserId,
            'recommendation_id' => $recommendationId > 0 ? $recommendationId : null,
            'action_type' => $actionType,
            'target_module' => $this->actionRequestTargetModule($actionType),
            'action_title' => $this->actionRequestTitle($actionType),
            'action_status' => 'pending',
            'effective_date' => $effectiveDate !== '' ? $effectiveDate : null,
            'source_payload_json' => $this->encodeJson($payload),
            'request_payload_json' => $this->encodeJson($requestPayload),
            'status' => 'active',
            'created_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        if ($this->hasAppraisalColumn($table, 'correlation_id')) {
            $row['correlation_id'] = 'APPR-ACT-' . $brandId . '-' . $resultId . '-' . strtoupper(substr(md5($actionType . microtime(true)), 0, 8));
            $row['idempotency_key'] = 'appr-action-' . $brandId . '-' . $resultId . '-' . $actionType;
            $row['attempt_count'] = 0;
        }

        $id = $this->dbInsertRow($table, $row);
        return $this->fetchFinalResultActionRequestById($brandId, (int) $id);
    }

protected function actionRequestTypeForRecommendation(string $recommendationType): string
    {
        $map = array(
            'salary_increment' => 'payroll_increment',
            'promotion' => 'employee_promotion',
            'confirmation' => 'employee_confirmation',
            'transfer' => 'employee_transfer',
            'pip' => 'pip_tracking',
            'training' => 'training_request',
        );
        return isset($map[$recommendationType]) ? $map[$recommendationType] : '';
    }

protected function actionRequestTargetModule(string $actionType): string
    {
        if ($actionType === 'payroll_increment') { return 'payroll'; }
        if ($actionType === 'training_request') { return 'training'; }
        if ($actionType === 'pip_tracking') { return 'hrms'; }
        return 'employee_master';
    }

protected function actionRequestTitle(string $actionType): string
    {
        $map = array(
            'payroll_increment' => 'Queue payroll increment request',
            'employee_promotion' => 'Queue Employee Master promotion update',
            'employee_confirmation' => 'Queue Employee Master confirmation update',
            'employee_transfer' => 'Queue Employee Master transfer update',
            'pip_tracking' => 'Queue PIP tracking request',
            'training_request' => 'Queue training and development request',
        );
        return isset($map[$actionType]) ? $map[$actionType] : ('Queue ' . $this->labelText($actionType) . ' request');
    }
}

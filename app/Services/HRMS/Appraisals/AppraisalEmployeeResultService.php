<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalEmployeeResultModel;

/**
 * Employee final-result write service.
 * Owns acknowledgement; publish/lock/letter administration remains Review & Finalize.
 * PHP 7.4 compatible.
 */
class AppraisalEmployeeResultService extends AppraisalEmployeeResultModel
{
    public function acknowledgeFinalResult($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->acknowledgeFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if ($viewerUserId <= 0) {
            throw new \RuntimeException('No HRMS employee context is available for acknowledgement.');
        }
        if (!$this->hasTable($this->tables['acknowledgements'])) {
            throw new \RuntimeException('Appraisal acknowledgement table is not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.');
        }

        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        if ($resultId <= 0) {
            throw new \RuntimeException('Select a published final result first.');
        }

        $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $viewerContext);
        if (empty($detail)) {
            throw new \RuntimeException('Final result was not found or is not visible to you.');
        }

        $status = (string) ($detail['status'] ?? '');
        if (!in_array($status, array('published', 'locked'), true)) {
            throw new \RuntimeException('Only published or locked results can be acknowledged.');
        }
        if ((int) ($detail['employee_user_id'] ?? 0) !== $viewerUserId) {
            throw new \RuntimeException('Only the assigned employee can acknowledge this appraisal result.');
        }

        $note = $this->cleanString((string) ($payload['acknowledgement_note'] ?? ($payload['note'] ?? '')), 1000);
        $now = date('Y-m-d H:i:s');
        $table = $this->tables['acknowledgements'];
        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND employee_user_id = ? LIMIT 1",
            array($brandId, $resultId, $viewerUserId)
        );

        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => (int) ($detail['assignment_id'] ?? 0),
            'final_result_id' => $resultId,
            'employee_user_id' => $viewerUserId,
            'acknowledgement_status' => 'acknowledged',
            'acknowledgement_note' => $note,
            'acknowledged_by_user_id' => $viewerUserId,
            'acknowledged_at' => $now,
            'ip_address' => (string) ($meta['ip_address'] ?? ''),
            'user_agent' => $this->cleanString((string) ($meta['user_agent'] ?? ''), 500),
            'updated_at' => $now,
        );

        if (!empty($existing['id'])) {
            $this->dbUpdateRow($table, $row, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $row['created_at'] = $now;
            $this->dbInsertRow($table, $row);
        }

        if ($this->hasTable($this->tables['letters'])) {
            $this->dbUpdateRow($this->tables['letters'], array(
                'acknowledged_at' => $now,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'final_result_id' => $resultId, 'employee_user_id' => $viewerUserId));
        }

        $saved = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $viewerContext);
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_result.acknowledged', $detail, $saved ?: array(), $meta);
        $this->notifyFinalResultEvent($brandId, $viewerUserId, $saved ?: $detail, 'result_acknowledged', 'Employee acknowledged appraisal', (string) (($saved['employee_name'] ?? $detail['employee_name'] ?? 'Employee') . ' acknowledged the final appraisal result.'), null);
        return $saved ?: array();
    }

}

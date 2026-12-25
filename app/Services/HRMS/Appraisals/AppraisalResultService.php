<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;

/** Final-result publication/locking service. PHP 7.4 compatible. */
class AppraisalResultService extends AppraisalResultModel
{
public function publishFinalResult($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->publishFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canPublishResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to publish appraisal results.');
        }
        if (empty($this->finalResultsSchemaStatus()['schema_ready'])) {
            throw new \RuntimeException('Final result tables are not installed yet.');
        }
        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        if ($resultId <= 0) {
            throw new \RuntimeException('Select a final result first.');
        }

        $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        if (empty($detail)) {
            throw new \RuntimeException('Final result was not found.');
        }

        $currentStatus = (string) ($detail['status'] ?? '');
        if ($currentStatus === 'locked') {
            throw new \RuntimeException('This final result is already locked and cannot be republished.');
        }
        if ($currentStatus === 'published') {
            return $detail;
        }
        if ($currentStatus !== 'finalized') {
            throw new \RuntimeException('Only finalized results can be published.');
        }
        $this->assertApprovalStepsTableReady('publishing final results');
        if ($this->managementApprovalBlocksPublish($brandId, (int) ($detail['assignment_id'] ?? 0))) {
            throw new \RuntimeException('Management final approval is pending before this appraisal result can be published.');
        }

        $now = date('Y-m-d H:i:s');
        $this->dbUpdateRow($this->tables['final_results'], array(
            'status' => 'published',
            'published_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'published_at' => !empty($detail['published_at']) ? $detail['published_at'] : $now,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $resultId));

        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $this->dbUpdateRow($this->tables['assignments'], array(
                'status' => 'published',
                'published_at' => !empty($detail['published_at']) ? $detail['published_at'] : $now,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $assignmentId));
        }

        $this->refreshCycleResultPublishStatus($brandId, (int) ($detail['cycle_id'] ?? 0));
        $saved = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_result.published', $detail, $saved ?: array(), $meta);
        $this->notifyFinalResultEvent($brandId, $viewerUserId, $saved ?: $detail, 'result_published', 'Appraisal result published', 'Your appraisal result is now available for review and acknowledgement.');
        return $saved ?: array();
    }

public function lockFinalResult($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->lockFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to lock appraisal results.');
        }
        if (empty($this->finalResultsSchemaStatus()['schema_ready'])) {
            throw new \RuntimeException('Final result tables are not installed yet.');
        }

        $resultId = (int) ($payload['result_id'] ?? ($payload['id'] ?? 0));
        if ($resultId <= 0) {
            throw new \RuntimeException('Select a final result first.');
        }

        $detail = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        if (empty($detail)) {
            throw new \RuntimeException('Final result was not found.');
        }

        $currentStatus = (string) ($detail['status'] ?? '');
        if ($currentStatus === 'locked') {
            return $detail;
        }
        if ($currentStatus !== 'published') {
            throw new \RuntimeException('Publish the final result before locking it.');
        }

        $now = date('Y-m-d H:i:s');
        $this->dbUpdateRow($this->tables['final_results'], array(
            'status' => 'locked',
            'locked_at' => $now,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $resultId));

        $assignmentId = (int) ($detail['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $this->dbUpdateRow($this->tables['assignments'], array(
                'status' => 'published',
                'published_at' => !empty($detail['published_at']) ? $detail['published_at'] : $now,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $assignmentId));
        }

        $this->refreshCycleResultPublishStatus($brandId, (int) ($detail['cycle_id'] ?? 0));
        $saved = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, array_merge($viewerContext, array('_force_all_results' => true)));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_result.locked', $detail, $saved ?: array(), $meta);
        $this->notifyFinalResultEvent($brandId, $viewerUserId, $saved ?: $detail, 'result_locked', 'Appraisal result locked', 'Your final appraisal result has been locked and archived for this cycle.');
        return $saved ?: array();
    }

protected function refreshCycleResultPublishStatus($brandId, int $cycleId): void
    {
        if ($cycleId <= 0 || !$this->hasTable($this->tables['final_results']) || !$this->hasTable($this->tables['cycles'])) { return; }
        $cycle = $this->fetchOne("SELECT id, status FROM {$this->tables['cycles']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $cycleId));
        if (empty($cycle)) { return; }
        $from = strtolower(trim((string) ($cycle['status'] ?? 'draft')));
        // Do not reopen terminal lifecycle states from result publication.
        if (in_array($from, array('closed', 'cancelled', 'archived', 'results_published'), true)) { return; }
        $row = $this->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status IN ('published','locked') THEN 1 ELSE 0 END) AS published_total FROM {$this->tables['final_results']} WHERE brand_id = ? AND cycle_id = ? AND status IN ('finalized','published','locked')", array($brandId, $cycleId));
        $total = (int) ($row['total'] ?? 0);
        $published = (int) ($row['published_total'] ?? 0);
        if ($total > 0 && $total === $published) {
            $this->assertAppraisalStatusTransition('cycle', $from, 'results_published');
            $this->dbUpdateRow($this->tables['cycles'], array('status' => 'results_published', 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => $cycleId));
        }
    }

/**
 * Publish multiple finalized results independently so one blocked record does not roll back successful records.
 */
public function publishFinalResultsBulk($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    $ids = $this->normalizeBulkResultIds($payload['result_ids'] ?? ($payload['ids'] ?? array()));
    if (empty($ids)) {
        throw new \RuntimeException('Select at least one finalized result to publish.');
    }
    if (count($ids) > 200) {
        throw new \RuntimeException('Bulk publish is limited to 200 results per request.');
    }
    $published = array();
    $failed = array();
    foreach ($ids as $resultId) {
        try {
            $published[] = $this->publishFinalResult($brandId, $viewerUserId, array('result_id' => $resultId), $viewerContext, $meta);
        } catch (\Throwable $e) {
            $failed[] = array('result_id' => $resultId, 'message' => $e->getMessage());
        }
    }
    return array(
        'requested_count' => count($ids),
        'published_count' => count($published),
        'failed_count' => count($failed),
        'published' => $published,
        'failed' => $failed,
        'partial_success' => !empty($published) && !empty($failed),
    );
}

protected function normalizeBulkResultIds($value): array
{
    if (is_string($value)) {
        $value = preg_split('/[\s,;]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
    }
    if (!is_array($value)) { $value = array($value); }
    $ids = array();
    foreach ($value as $id) {
        $id = (int) $id;
        if ($id > 0) { $ids[$id] = $id; }
    }
    return array_values($ids);
}
}

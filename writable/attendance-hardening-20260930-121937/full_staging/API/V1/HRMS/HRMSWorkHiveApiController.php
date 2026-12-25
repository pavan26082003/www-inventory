<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSWorkHiveModel;
use Throwable;

/**
 * Work Hive HRMS bridge controller.
 * PHP 7.4 compatible.
 */
class HRMSWorkHiveApiController extends HRMSBaseController
{
    protected HRMSWorkHiveModel $workHiveModel;

    public function __construct()
    {
        parent::__construct();
        $this->workHiveModel = new HRMSWorkHiveModel();
    }

    public function work_hive()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireWorkHiveAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->workHiveModel->getQueuePageData($brandId, $this->queueFilters());
            $data['endpoints'] = $this->workHiveEndpoints();

            return $this->renderHrmsPartial('work-hive', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Work Hive page.', $e, 500);
        }
    }

    public function queue_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireWorkHiveAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $this->workHiveModel->getQueuePageData($this->getHrmsBrandId(), $this->queueFilters());
            return $this->hrmsJsonSuccess($data, 'Work Hive queue loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function queue_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireWorkHiveAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $queueId = $this->positiveInt($this->request->getGetPost('queue_id'));
            if ($queueId <= 0) {
                throw new \RuntimeException('Queue ID is required.');
            }

            $data = $this->workHiveModel->getQueueItemDetail($this->getHrmsBrandId(), $queueId);
            return $this->hrmsJsonSuccess($data, 'Queue detail loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function sync()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireWorkHiveSync();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $period = trim((string) ($this->request->getGetPost('period') ?? date('Y-m')));
            $result = $this->workHiveModel->syncBrandProgress(
                $this->getHrmsBrandId(),
                $period,
                $this->currentHrmsUserId()
            );

            return $this->hrmsJsonSuccess($result, 'Work Hive data synced and transition queue updated.');
        } catch (Throwable $e) {
            log_message('error', 'Work Hive sync failed: ' . $e->getMessage());
            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production' ? $e->getMessage() : 'Work Hive sync failed.',
                500
            );
        }
    }

    public function create_manual()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireWorkHiveApprove();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $this->workHiveModel->createManualTransition(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );

            return $this->hrmsJsonSuccess($data, 'Manual transition request created. Review and apply it from the queue.');
        } catch (Throwable $e) {
            log_message('error', 'Manual Work Hive transition failed: ' . $e->getMessage());
            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production' ? $e->getMessage() : 'Unable to create manual transition request.',
                500
            );
        }
    }

    public function approve($id = null)
    {
        return $this->handleQueueAction(function () use ($id) {
            $queueId = $this->positiveInt($id ?: $this->request->getGetPost('queue_id'));
            if ($queueId <= 0) {
                throw new \RuntimeException('Queue ID is required.');
            }

            $payload = $this->requestPayload();
            return $this->workHiveModel->applyTransition(
                $this->getHrmsBrandId(),
                $queueId,
                $this->currentHrmsUserId(),
                $payload
            );
        }, 'Transition applied successfully.', true);
    }

    public function reject($id = null)
    {
        return $this->handleQueueAction(function () use ($id) {
            $queueId = $this->positiveInt($id ?: $this->request->getGetPost('queue_id'));
            if ($queueId <= 0) {
                throw new \RuntimeException('Queue ID is required.');
            }

            $notes = trim((string) ($this->request->getGetPost('review_notes') ?? ''));
            $this->workHiveModel->rejectTransition(
                $this->getHrmsBrandId(),
                $queueId,
                $this->currentHrmsUserId(),
                $notes
            );

            return ['queue_id' => $queueId, 'status' => 'rejected'];
        }, 'Transition rejected.', true);
    }

    protected function handleQueueAction(callable $callback, string $successMessage, bool $requireApprove = false)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $requireApprove ? $this->requireWorkHiveApprove() : $this->requireWorkHiveAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $callback();
            return $this->hrmsJsonSuccess($data, $successMessage);
        } catch (Throwable $e) {
            log_message('error', 'Work Hive action failed: ' . $e->getMessage());
            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production' ? $e->getMessage() : 'Unable to process Work Hive action.',
                500
            );
        }
    }

    protected function workHiveEndpoints(): array
    {
        return [
            'queue_data' => site_url('hrms/admin/work-hive/queue-data'),
            'queue_detail' => site_url('hrms/admin/work-hive/queue-detail'),
            'sync' => site_url('hrms/admin/work-hive/sync'),
            'manual_create' => site_url('hrms/admin/work-hive/manual-transition'),
            'approve' => site_url('hrms/admin/work-hive/approve'),
            'reject' => site_url('hrms/admin/work-hive/reject'),
        ];
    }

    protected function queueFilters(): array
    {
        $status = trim((string) ($this->request->getGetPost('status') ?? 'pending'));
        $transitionType = trim((string) ($this->request->getGetPost('transition_type') ?? ''));
        $sourceType = trim((string) ($this->request->getGetPost('source_type') ?? ''));
        $excludeSnapshots = $this->request->getGetPost('exclude_snapshots');

        if ($excludeSnapshots === null || $excludeSnapshots === '') {
            $excludeSnapshots = ($status === 'pending' && $transitionType === '') ? 1 : 0;
        }

        return [
            'period' => trim((string) ($this->request->getGetPost('period') ?? date('Y-m'))),
            'status' => $status,
            'transition_type' => $transitionType,
            'source_type' => $sourceType,
            'exclude_snapshots' => !empty($excludeSnapshots) && (string) $excludeSnapshots !== '0',
        ];
    }

    protected function requestPayload(): array
    {
        $payload = [];
        $raw = $this->request->getBody();
        $contentType = (string) $this->request->getHeaderLine('Content-Type');

        if (stripos($contentType, 'application/json') !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        if (empty($payload)) {
            $payload = $this->request->getPost();
            if (!is_array($payload)) {
                $payload = [];
            }
        }

        return $payload;
    }

    protected function requireWorkHiveAccess()
    {
        return $this->requireAnyHrmsPermission(
            ['work_hive.view', 'work_hive.sync', 'work_hive.approve'],
            'Forbidden: your HRMS role does not have permission to view Work Hive.'
        );
    }

    protected function requireWorkHiveSync()
    {
        return $this->requireAnyHrmsPermission(
            ['work_hive.sync', 'work_hive.approve', 'recruitment.manage'],
            'Forbidden: your HRMS role does not have permission to sync Work Hive.'
        );
    }

    protected function requireWorkHiveApprove()
    {
        return $this->requireAnyHrmsPermission(
            ['work_hive.approve', 'recruitment.manage'],
            'Forbidden: your HRMS role does not have permission to approve transitions.'
        );
    }

    protected function currentHrmsUserId(): int
    {
        $context = $this->getHrmsContext();
        return $this->positiveInt($context['hrms_user_id'] ?? 0);
    }

    protected function positiveInt($value): int
    {
        $value = (int) $value;
        return $value > 0 ? $value : 0;
    }
}

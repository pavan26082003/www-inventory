<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\WorkerRunModel;

/**
 * Shared worker heartbeat. Does not execute worker business logic.
 * PHP 7.4.33 compatible.
 */
class WorkerHealthService
{
    /** @var WorkerRunModel */
    protected $model;

    /** @var SettingsService */
    protected $settings;

    public function __construct()
    {
        $this->model = new WorkerRunModel();
        $this->settings = new SettingsService();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function catalog()
    {
        return array(
            'sla' => array(
                'name' => 'SLA Worker',
                'command' => 'php spark customer-support:sla-worker',
                'interval_key' => 'sla_interval_minutes',
                'manual' => true
            ),
            'automation' => array(
                'name' => 'Automation Worker',
                'command' => 'php spark customer-support:automation-worker',
                'interval_key' => 'automation_interval_minutes',
                'manual' => true
            ),
            'csat' => array(
                'name' => 'CSAT Worker',
                'command' => 'php spark customer-support:csat-worker',
                'interval_key' => 'csat_interval_minutes',
                'manual' => true
            ),
            'email' => array(
                'name' => 'Email Worker',
                'command' => 'php spark customer-support:email-worker',
                'interval_key' => 'email_interval_minutes',
                'manual' => true
            ),
            'maintenance' => array(
                'name' => 'Retention / Maintenance',
                'command' => 'php spark customer-support:maintenance',
                'interval_key' => '',
                'manual' => true
            )
        );
    }

    public function start($workerKey)
    {
        if (!$this->isReady()) {
            return 0;
        }

        try {
            return $this->model->insertRun(array(
                'worker_key' => (string) $workerKey,
                'support_brand_id' => BrandContext::current()->getBrandId(),
                'started_at' => date('Y-m-d H:i:s'),
                'status' => 'RUNNING',
                'created_at' => date('Y-m-d H:i:s')
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support worker heartbeat start failed: ' . $e->getMessage());
            return 0;
        }
    }

    public function finish($runId, $status, array $counts = array(), $error = '')
    {
        if ((int) $runId <= 0 || !$this->isReady()) {
            return;
        }

        $error = trim((string) $error);
        if (function_exists('mb_substr')) {
            $error = mb_substr($error, 0, 255);
        } else {
            $error = substr($error, 0, 255);
        }

        try {
            $this->model->updateRun($runId, array(
                'finished_at' => date('Y-m-d H:i:s'),
                'status' => $status,
                'processed_count' => isset($counts['processed']) ? (int) $counts['processed'] : 0,
                'success_count' => isset($counts['success']) ? (int) $counts['success'] : 0,
                'failure_count' => isset($counts['failed']) ? (int) $counts['failed'] : 0,
                'error_summary' => $error !== '' ? $error : null
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support worker heartbeat finish failed: ' . $e->getMessage());
        }
    }

    public function statuses()
    {
        $out = array();
        foreach ($this->catalog() as $key => $meta) {
            $out[$key] = $this->status($key);
        }

        return $out;
    }

    public function status($workerKey)
    {
        $catalog = $this->catalog();
        $meta = isset($catalog[$workerKey]) ? $catalog[$workerKey] : array('name' => $workerKey, 'command' => '', 'interval_key' => '');
        $latest = $this->model->latest($workerKey);
        $success = $this->model->latestSuccess($workerKey);
        $interval = $meta['interval_key'] !== '' ? (int) $this->settings->get('workers', $meta['interval_key'], 0) : 0;

        $state = 'Never Run';
        if ($latest) {
            if ((string) $latest['status'] === 'RUNNING') {
                $state = 'Warning';
            } elseif ((string) $latest['status'] === 'FAILED') {
                $state = 'Failed';
            } elseif ((string) $latest['status'] === 'WARNING') {
                $state = 'Warning';
            } else {
                $state = 'Healthy';
            }
        }

        if ($interval > 0 && $success && !empty($success['finished_at'])) {
            $age = time() - strtotime($success['finished_at']);
            if ($age > ($interval * 60 * 3)) {
                $state = 'Stale';
            }
        } elseif ($interval <= 0 && $latest && $state === 'Healthy') {
            $state = 'Healthy';
        }

        return array(
            'key' => $workerKey,
            'name' => $meta['name'],
            'command' => $meta['command'],
            'status' => $state,
            'interval_minutes' => $interval > 0 ? $interval : null,
            'schedule' => $interval > 0 ? 'Every ' . $interval . ' minutes (configured)' : 'Schedule not configured',
            'last_start' => $latest && !empty($latest['started_at']) ? $latest['started_at'] : '',
            'last_success' => $success && !empty($success['finished_at']) ? $success['finished_at'] : '',
            'last_failure' => $latest && (string) $latest['status'] === 'FAILED' && !empty($latest['finished_at']) ? $latest['finished_at'] : '',
            'duration' => $this->duration($latest),
            'processed' => $latest ? (int) $latest['processed_count'] : 0,
            'error_summary' => $latest && !empty($latest['error_summary']) ? $latest['error_summary'] : '',
            'manual' => !empty($meta['manual'])
        );
    }

    public function history($workerKey = '', $limit = 25)
    {
        return $this->model->listRecent($workerKey, $limit);
    }

    protected function duration($row)
    {
        if (!$row || empty($row['started_at']) || empty($row['finished_at'])) {
            return '';
        }

        $seconds = strtotime($row['finished_at']) - strtotime($row['started_at']);
        if ($seconds < 0) {
            return '';
        }

        return $seconds . 's';
    }
}

<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CsatSurveyModel;

/**
 * Build 15 shared CSAT worker.
 *
 * ONE implementation used by both entry points:
 *   - php spark customer-support:csat-worker
 *   - Customer Happiness -> Run Worker
 *
 * Responsibilities:
 *   - deliver due SCHEDULED surveys (portal mark SENT; email isolated)
 *   - expire unanswered surveys
 *   - never create duplicate surveys
 *   - never expire submitted surveys
 *   - never re-emit automation events
 *
 * PHP 7.4.33 compatible.
 */
class CsatWorkerService
{
    const DEFAULT_LIMIT = 100;
    const MAX_LIMIT = 500;
    const MAX_BATCHES = 50;

    /** @var SupportWorkspaceService */
    protected $workspaceService;

    public function __construct()
    {
        $this->workspaceService = new SupportWorkspaceService();
    }

    public function run(array $options = array())
    {
        $limit = $this->clampInt(
            isset($options['limit']) ? $options['limit'] : null,
            1,
            self::MAX_LIMIT,
            self::DEFAULT_LIMIT
        );

        $health = new WorkerHealthService();
        $locked = false;
        $runId = 0;

        $result = array(
            'support_brand_id' => 0,
            'delivered' => 0,
            'delivery_failed' => 0,
            'expired' => 0,
            'skipped' => 0,
            'error_count' => 0,
            'errors' => array(),
            'overlap_skipped' => false,
            'limits' => array('limit' => $limit)
        );

        try {
            $locked = $this->tryAcquireRunLock();
            if (!$locked) {
                $result['overlap_skipped'] = true;
                $runId = $health->start('csat');
                $health->finish(
                    $runId,
                    'SUCCESS',
                    array('processed' => 0, 'success' => 0, 'failed' => 0),
                    'Skipped: another CSAT worker is already running.'
                );

                return $result;
            }

            $runId = $health->start('csat');
            $workspaces = $this->workspaceService->listEligibleWorkerWorkspaces();
            $result['workspace_id'] = isset($workspaces[0]['id']) ? (int) $workspaces[0]['id'] : 0;
            $result['support_brand_id'] = isset($workspaces[0]['support_brand_id']) ? (int) $workspaces[0]['support_brand_id'] : 0;
            $result['workspaces'] = count($workspaces);

            $service = new CsatService();
            if (!$service->isReady()) {
                $health->finish($runId, 'FAILED', array(), 'CSAT tables are not installed.');
                throw new \RuntimeException('CSAT tables are not installed.');
            }

            if (!FeatureFlagService::enabled('csat')) {
                $health->finish($runId, 'SUCCESS', array(), 'CSAT feature disabled.');
                return $result;
            }

            $surveyModel = new CsatSurveyModel();
            foreach ($workspaces as $workspace) {
                BrandContext::current()->activate($workspace);
                $settings = $service->getSettings();
                if (empty($settings['enabled'])) {
                    continue;
                }
                $this->deliverAndExpire($surveyModel, $service, $settings, $limit, $result);
            }

            $health->finish(
                $runId,
                ((int) $result['error_count'] > 0) ? 'WARNING' : 'SUCCESS',
                array(
                    'processed' => (int) $result['delivered'] + (int) $result['expired'],
                    'success' => (int) $result['delivered'] + (int) $result['expired'],
                    'failed' => (int) $result['delivery_failed'] + (int) $result['error_count']
                )
            );

            return $result;
        } catch (\Throwable $e) {
            if ($runId > 0) {
                $health->finish($runId, 'FAILED', array(), $e->getMessage());
            }
            throw $e;
        } finally {
            if ($locked) {
                $this->releaseRunLock();
            }
        }
    }

    /**
     * @param CsatSurveyModel $surveyModel
     * @param CsatService $service
     * @param array $settings
     * @param int $limit
     * @param array $result
     * @return void
     */
    protected function deliverAndExpire($surveyModel, $service, array $settings, $limit, array &$result)
    {
        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            $due = $surveyModel->listDueForDelivery($limit);
            if (empty($due)) {
                break;
            }

            foreach ($due as $survey) {
                try {
                    $ok = $service->deliverSurvey($survey, $settings, null);
                    if ($ok) {
                        $result['delivered']++;
                    } else {
                        $result['delivery_failed']++;
                    }
                } catch (\Throwable $e) {
                    $result['error_count']++;
                    $this->pushError($result, $e->getMessage());
                    log_message('error', 'Customer Support CSAT delivery error: ' . $e->getMessage());
                }
            }

            if (count($due) < $limit) {
                break;
            }
        }

        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            $due = $surveyModel->listDueForExpiry($limit);
            if (empty($due)) {
                break;
            }

            foreach ($due as $survey) {
                try {
                    if ($service->expireSurvey($survey)) {
                        $result['expired']++;
                    } else {
                        $result['skipped']++;
                    }
                } catch (\Throwable $e) {
                    $result['error_count']++;
                    $this->pushError($result, $e->getMessage());
                    log_message('error', 'Customer Support CSAT expiry error: ' . $e->getMessage());
                }
            }

            if (count($due) < $limit) {
                break;
            }
        }
    }

    /**
     * One CSAT worker at a time. The lock is released when the Customer
     * Support database connection closes, including a PHP crash.
     *
     * @return bool
     */
    protected function tryAcquireRunLock()
    {
        $db = \Config\CustomerSupport_Database::ci();
        $row = $db->query("SELECT GET_LOCK('cs_csat_worker', 0) AS locked")->getRowArray();

        if (!$row || !array_key_exists('locked', $row) || $row['locked'] === null) {
            throw new \RuntimeException('CSAT worker could not acquire its run lock.');
        }

        return (int) $row['locked'] === 1;
    }

    protected function releaseRunLock()
    {
        $db = \Config\CustomerSupport_Database::ci();
        $db->query("SELECT RELEASE_LOCK('cs_csat_worker') AS released");
    }

    public function resolveWorkspace()
    {
        $workspace = $this->workspaceService->requireDefaultWorkspace();

        $brandId = isset($workspace['id']) ? (int) $workspace['id'] : 0;

        if ($brandId <= 0) {
            throw new \RuntimeException(
                'The default Customer Support workspace is incomplete.'
            );
        }

        BrandContext::current()->activate($workspace);

        return array(
            'workspace_id' => $brandId,
            'support_brand_id' => $brandId
        );
    }

    protected function clampInt($value, $min, $max, $default)
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $value = (int) $value;
        if ($value < $min) {
            return $min;
        }
        if ($value > $max) {
            return $max;
        }

        return $value;
    }

    protected function pushError(array &$result, $message)
    {
        if (count($result['errors']) >= 25) {
            return;
        }

        $result['errors'][] = (string) $message;
    }
}

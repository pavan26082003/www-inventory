<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaMetricsModel;
use App\Models\CustomerSupport\SlaModel;
use App\Models\CustomerSupport\TicketModel;

/**
 * Build 13 shared SLA worker.
 *
 * ONE implementation used by both entry points:
 *   - php spark customer-support:sla-worker  (App\Commands\CustomerSupportSlaWorker)
 *   - SLA Management -> Run Worker           (SlaManagementController::runWorker)
 *
 * This service is orchestration only. It never calculates deadlines, working
 * time, pause windows, At Risk thresholds or breaches, and it never emits
 * automation events itself. All of that stays inside the existing Build 13
 * services:
 *
 *   TicketSlaAdvancedService  metric state machine + transition publishing
 *   SlaPolicyService          policy matching
 *   BusinessTimeService       calendars, working hours, holidays, closures
 *   SlaEscalationService      escalation actions
 *   AutomationService         Build 12 events (dispatched by the SLA service)
 *
 * Work is done in keyset batches so the ticket table is never fully loaded:
 *   - adoption paginates on cs_tickets.id
 *   - evaluation paginates on cs_ticket_sla_metrics.id
 *
 * Repeated runs are idempotent because every At Risk / Breach moment is stored
 * on the metrics row by TicketSlaAdvancedService, which only publishes a
 * transition the first time it happens.
 *
 * PHP 7.4.33 compatible.
 */
class SlaWorkerService
{
    /* Evaluation defaults (CLI profile). */
    const DEFAULT_MAX_EVALUATIONS = 5000;
    const DEFAULT_BATCH_SIZE = 100;
    const DEFAULT_MAX_ADOPTIONS = 200;

    /* Hard ceilings so a bad argument can never run unbounded. */
    const MAX_EVALUATIONS_CEILING = 100000;
    const MAX_BATCH_SIZE = 500;
    const MAX_ADOPTIONS_CEILING = 5000;

    /* Loop guard: batches per phase. */
    const MAX_BATCHES = 1000;

    /* Errors kept in the result. Everything is always written to the log. */
    const MAX_REPORTED_ERRORS = 25;

    /** @var SupportWorkspaceService */
    protected $workspaceService;

    public function __construct()
    {
        $this->workspaceService = new SupportWorkspaceService();
    }

    /**
     * Run one worker pass.
     *
     * Accepted options:
     *   max_evaluations  int  SLA metric rows examined this run
     *   batch_size       int  rows fetched per query
     *   max_adoptions    int  untracked tickets examined for adoption, 0 = skip
     *
     * @param array $options
     * @return array structured worker result
     */
    public function run(array $options = array())
    {
        $maxEvaluations = $this->clampInt(
            isset($options['max_evaluations']) ? $options['max_evaluations'] : null,
            1,
            self::MAX_EVALUATIONS_CEILING,
            self::DEFAULT_MAX_EVALUATIONS
        );

        $batchSize = $this->clampInt(
            isset($options['batch_size']) ? $options['batch_size'] : null,
            1,
            self::MAX_BATCH_SIZE,
            self::DEFAULT_BATCH_SIZE
        );

        $maxAdoptions = $this->clampInt(
            isset($options['max_adoptions']) ? $options['max_adoptions'] : null,
            0,
            self::MAX_ADOPTIONS_CEILING,
            self::DEFAULT_MAX_ADOPTIONS
        );

        $health = new WorkerHealthService();
        $locked = false;

        $result = array(
            'support_brand_id' => 0,
            'adoption_candidates' => 0,
            'adopted' => 0,
            'skipped' => 0,
            'evaluated' => 0,
            'transitions' => 0,
            'at_risk' => 0,
            'breached' => 0,
            'error_count' => 0,
            'errors' => array(),
            'overlap_skipped' => false,
            'limits' => array(
                'max_evaluations' => $maxEvaluations,
                'batch_size' => $batchSize,
                'max_adoptions' => $maxAdoptions
            )
        );

        /*
         * Each eligible workspace is activated before its own SLA rows are read.
         * The historical default desk remains eligible. An unverified company map does not.
         */
        $workspaces = $this->workspaceService->listEligibleWorkerWorkspaces();
        $result['workspace_id'] = isset($workspaces[0]['id']) ? (int) $workspaces[0]['id'] : 0;
        $result['support_brand_id'] = isset($workspaces[0]['support_brand_id']) ? (int) $workspaces[0]['support_brand_id'] : 0;
        $result['workspaces'] = count($workspaces);

        try {
            $locked = $this->tryAcquireRunLock();
            if (!$locked) {
                $result['overlap_skipped'] = true;
                $runId = $health->start('sla');
                $health->finish(
                    $runId,
                    'SUCCESS',
                    array(
                        'processed' => 0,
                        'success' => 0,
                        'failed' => 0
                    ),
                    'Skipped: another SLA worker is already running.'
                );

                return $result;
            }

            $runId = $health->start('sla');
            $advanced = new TicketSlaAdvancedService();

            if (!$advanced->isReady()) {
                $health->finish($runId, 'FAILED', array(), 'Build 13 SLA tables are missing.');
                throw new \RuntimeException(
                    'Build 13 SLA tables are missing. Run build_13_advanced_sla.sql first.'
                );
            }

            $metricsModel = new SlaMetricsModel();
            $ticketModel = new TicketModel();
            $slaModel = new SlaModel();

            foreach ($workspaces as $workspace) {
                BrandContext::current()->activate($workspace);
                $this->adoptUntrackedTickets(
                    $metricsModel,
                    $ticketModel,
                    $slaModel,
                    $advanced,
                    $maxAdoptions,
                    $batchSize,
                    $result
                );

                $this->evaluateActiveMetrics(
                    $metricsModel,
                    $ticketModel,
                    $advanced,
                    $maxEvaluations,
                    $batchSize,
                    $result
                );
            }

            $health->finish(
                $runId,
                ((int) $result['error_count'] > 0) ? 'WARNING' : 'SUCCESS',
                array(
                    'processed' => (int) $result['evaluated'],
                    'success' => (int) $result['transitions'],
                    'failed' => (int) $result['error_count']
                ),
                ((int) $result['error_count'] > 0) ? 'SLA worker completed with errors.' : ''
            );
        } finally {
            if ($locked) {
                $this->releaseRunLock();
            }
        }

        return $result;
    }

    /**
     * One SLA worker at a time. The lock is held on the Customer Support
     * database connection and is released when that connection closes,
     * including a PHP crash.
     *
     * @return bool
     */
    protected function tryAcquireRunLock()
    {
        $db = \Config\CustomerSupport_Database::ci();
        $row = $db->query("SELECT GET_LOCK('cs_sla_worker', 0) AS locked")->getRowArray();

        if (!$row || !array_key_exists('locked', $row) || $row['locked'] === null) {
            throw new \RuntimeException('SLA worker could not acquire its run lock.');
        }

        return (int) $row['locked'] === 1;
    }

    protected function releaseRunLock()
    {
        $db = \Config\CustomerSupport_Database::ci();
        $db->query("SELECT RELEASE_LOCK('cs_sla_worker') AS released");
    }

    /**
     * Resolve the central support workspace and bind BrandContext to it.
     *
     * Works the same from CLI and from a web request: support_brand_id is
     * authoritative, so the worker can never inherit a customer brand.
     *
     * @return array brand_id
     */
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

    /* ------------------------------------------------------------------
     | Phase 1: adoption
     |------------------------------------------------------------------ */

    /**
     * Give open tickets that predate Build 13 an advanced SLA metrics row.
     *
     * Keyset pagination on cs_tickets.id: the cursor advances for every
     * candidate, including skipped and failing ones, so a ticket without a
     * matching SLA policy can never block the tickets behind it.
     *
     * Adoption hands the existing cs_ticket_sla row to the SLA service, which
     * preserves the live deadlines instead of rebasing them.
     */
    protected function adoptUntrackedTickets(
        SlaMetricsModel $metricsModel,
        TicketModel $ticketModel,
        SlaModel $slaModel,
        TicketSlaAdvancedService $advanced,
        $maxAdoptions,
        $batchSize,
        array &$result
    ) {
        if ($maxAdoptions <= 0) {
            return;
        }

        $afterTicketId = 0;
        $examined = 0;

        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            $limit = min($batchSize, $maxAdoptions - $examined);

            if ($limit <= 0) {
                break;
            }

            $candidates = $metricsModel->listUntrackedTickets($limit, $afterTicketId);

            if (empty($candidates)) {
                break;
            }

            foreach ($candidates as $candidate) {
                $ticketId = isset($candidate['ticket_id'])
                    ? (int) $candidate['ticket_id']
                    : 0;

                /* Advance the cursor first: this is what unblocks the queue. */
                if ($ticketId > $afterTicketId) {
                    $afterTicketId = $ticketId;
                }

                $examined++;
                $result['adoption_candidates']++;

                $ticketNumber = isset($candidate['ticket_number'])
                    ? trim((string) $candidate['ticket_number'])
                    : '';

                if ($ticketNumber === '') {
                    $result['skipped']++;

                    continue;
                }

                try {
                    $ticket = $ticketModel->getTenantTicketByNumber($ticketNumber);

                    if (!$ticket) {
                        $result['skipped']++;

                        continue;
                    }

                    $legacy = $slaModel->getTicketSlaByTicketId(
                        isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0
                    );

                    /*
                     * Returns null when SlaPolicyService matched no policy.
                     * That is a normal skip, not an error.
                     */
                    if ($advanced->ensureMetrics($ticket, $legacy)) {
                        $result['adopted']++;
                    } else {
                        $result['skipped']++;
                    }
                } catch (\Throwable $e) {
                    $result['skipped']++;
                    $this->recordError($result, 'adoption', $ticketNumber, $e);
                }
            }

            if (count($candidates) < $limit) {
                break;
            }
        }
    }

    /* ------------------------------------------------------------------
     | Phase 2: evaluation
     |------------------------------------------------------------------ */

    /**
     * Evaluate running SLA timers.
     *
     * The metrics query already excludes paused rows and concluded metrics, so
     * only live timers are loaded. Each row is handed to
     * TicketSlaAdvancedService::evaluate(), which owns At Risk / Breach
     * detection, state persistence, SLA history, escalation and the Build 12
     * automation events.
     */
    protected function evaluateActiveMetrics(
        SlaMetricsModel $metricsModel,
        TicketModel $ticketModel,
        TicketSlaAdvancedService $advanced,
        $maxEvaluations,
        $batchSize,
        array &$result
    ) {
        $lastMetricsId = 0;
        $examined = 0;

        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            $limit = min($batchSize, $maxEvaluations - $examined);

            if ($limit <= 0) {
                break;
            }

            $rows = $metricsModel->listEvaluationBatch($limit, $lastMetricsId);

            if (empty($rows)) {
                break;
            }

            foreach ($rows as $row) {
                $metricsId = isset($row['id']) ? (int) $row['id'] : 0;

                if ($metricsId > $lastMetricsId) {
                    $lastMetricsId = $metricsId;
                }

                $examined++;

                $ticketNumber = isset($row['ticket_number'])
                    ? trim((string) $row['ticket_number'])
                    : '';

                if ($ticketNumber === '') {
                    $result['skipped']++;

                    continue;
                }

                try {
                    $ticket = $ticketModel->getTenantTicketByNumber($ticketNumber);

                    if (!$ticket) {
                        $result['skipped']++;

                        continue;
                    }

                    $outcome = $advanced->evaluate($ticket, $this->metricsRow($row));

                    if (empty($outcome['evaluated'])) {
                        $result['skipped']++;

                        continue;
                    }

                    $result['evaluated']++;

                    if (empty($outcome['transitions'])) {
                        continue;
                    }

                    foreach ($outcome['transitions'] as $transition) {
                        $result['transitions']++;

                        $state = isset($transition['state'])
                            ? (string) $transition['state']
                            : '';

                        if ($state === SlaMetricsModel::STATE_BREACHED) {
                            $result['breached']++;
                            NotificationService::emit(
                                'sla.breached',
                                $ticketNumber,
                                array(
                                    'transition_key' => $state . ':' . (isset($transition['metric']) ? $transition['metric'] : ''),
                                    'message' => 'SLA breached on ' . $ticketNumber . '.'
                                )
                            );
                        } elseif ($state === SlaMetricsModel::STATE_AT_RISK) {
                            $result['at_risk']++;
                            NotificationService::emit(
                                'sla.at_risk',
                                $ticketNumber,
                                array(
                                    'transition_key' => $state . ':' . (isset($transition['metric']) ? $transition['metric'] : ''),
                                    'message' => 'SLA is at risk on ' . $ticketNumber . '.'
                                )
                            );
                        }
                    }
                } catch (\Throwable $e) {
                    $result['skipped']++;
                    $this->recordError($result, 'evaluation', $ticketNumber, $e);
                }
            }

            if (count($rows) < $limit) {
                break;
            }
        }
    }

    /* ------------------------------------------------------------------
     | Helpers
     |------------------------------------------------------------------ */

    /**
     * Drop the joined ticket columns so only real metrics fields are passed
     * back into the SLA service.
     */
    protected function metricsRow(array $row)
    {
        $joined = array(
            'ticket_number',
            'ticket_status',
            'ticket_priority',
            'team_id',
            'product_id'
        );

        foreach ($joined as $column) {
            unset($row[$column]);
        }

        return $row;
    }

    /**
     * Record a per-ticket failure without aborting the run.
     *
     * The full message goes to the application log; the worker result only
     * carries a short sanitized summary that is safe to show in the UI or CLI.
     */
    protected function recordError(array &$result, $phase, $ticketNumber, \Throwable $e)
    {
        $result['error_count']++;

        log_message(
            'error',
            'Customer Support SLA worker ' . $phase . ' error ['
            . ($ticketNumber !== '' ? $ticketNumber : '?') . ']: '
            . $e->getMessage()
        );

        if (count($result['errors']) >= self::MAX_REPORTED_ERRORS) {
            return;
        }

        $result['errors'][] = array(
            'phase' => $phase,
            'ticket_number' => $ticketNumber,
            'message' => $this->sanitizeMessage($e->getMessage())
        );
    }

    /**
     * Strip file paths, SQL and multi-line detail out of an exception message.
     *
     * Public so the SLA Management UI can display a worker failure with the
     * same sanitisation the CLI output uses.
     */
    public function sanitizeMessage($message)
    {
        $message = preg_replace('/\s+/', ' ', (string) $message);
        $message = (string) $message;

        /* Windows and Unix style paths. */
        $message = preg_replace('/[A-Za-z]:\\\\[^\s]+/', '[path]', $message);
        $message = preg_replace('#(?:/[\w.\-]+){2,}#', '[path]', $message);

        /* Never surface raw SQL or driver detail. */
        if (
            preg_match(
                '/\b(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|WHERE|JOIN)\b/i',
                (string) $message
            )
        ) {
            $message = 'A database error occurred. See the application log.';
        }

        $message = trim((string) $message);

        if ($message === '') {
            $message = 'Unknown error.';
        }

        if (strlen($message) > 160) {
            $message = substr($message, 0, 157) . '...';
        }

        return $message;
    }

    /**
     * Normalise an option into a bounded integer.
     */
    protected function clampInt($value, $min, $max, $default)
    {
        if ($value === null || $value === '' || $value === true) {
            return (int) $default;
        }

        if (!is_numeric($value)) {
            return (int) $default;
        }

        $value = (int) $value;

        if ($value < $min) {
            return (int) $min;
        }

        if ($value > $max) {
            return (int) $max;
        }

        return $value;
    }
}

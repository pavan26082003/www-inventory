<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\SlaWorkerService;

/**
 * Build 13 Advanced SLA worker (scheduled entry point).
 *
 * php spark customer-support:sla-worker
 * php spark customer-support:sla-worker 5000 100
 *
 * Positional arguments:
 *   1  maximum SLA metric rows to evaluate this run
 *   2  batch size used for every keyset query
 *
 * Options (optional, kept for existing scheduled jobs):
 *   --max 5000    same as the first argument
 *   --batch 100   same as the second argument
 *   --adopt 200   untracked open tickets to examine for SLA adoption
 *
 * All processing lives in SlaWorkerService, which is the same service the SLA
 * Management "Run Worker" button uses. This command adds no SLA logic of its
 * own: policy matching, business hours, holidays, pause/resume, At Risk,
 * breach detection, escalation and Build 12 automation events all stay inside
 * the existing Build 13 services.
 *
 * Example cron / Task Scheduler entry (every 5 minutes):
 *   php /path/to/project/spark customer-support:sla-worker
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportSlaWorker extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:sla-worker';
    protected $description = 'Evaluate advanced Customer Support SLA timers, escalations and breaches.';
    protected $usage = 'customer-support:sla-worker [max_rows] [batch_size] [--adopt 200]';
    protected $arguments = array(
        'max_rows' => 'Maximum SLA rows evaluated this run. Default 5000.',
        'batch_size' => 'Rows fetched per batch. Default 100, maximum 500.'
    );
    protected $options = array(
        '--max' => 'Same as the max_rows argument.',
        '--batch' => 'Same as the batch_size argument.',
        '--adopt' => 'Open tickets examined for SLA adoption. Default 200, 0 disables adoption.'
    );

    public function run(array $params)
    {
        $options = array(
            'max_evaluations' => $this->numeric(
                isset($params[0]) ? $params[0] : CLI::getOption('max')
            ),
            'batch_size' => $this->numeric(
                isset($params[1]) ? $params[1] : CLI::getOption('batch')
            ),
            'max_adoptions' => $this->numeric(CLI::getOption('adopt'))
        );

        try {
            $result = (new SlaWorkerService())->run($options);
        } catch (\Throwable $e) {
            /* Configuration / installation problems only: never a stack trace. */
            log_message('error', 'Customer Support SLA worker failed: ' . $e->getMessage());
            CLI::error('SLA worker failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $this->report($result);

        return EXIT_SUCCESS;
    }

    /**
     * Human readable summary. Sanitized errors only.
     */
    protected function report(array $result)
    {
        if (!empty($result['overlap_skipped'])) {
            CLI::write('SLA worker skipped: another SLA worker is already running.', 'yellow');

            return;
        }

        CLI::newLine();
        CLI::write('Customer Support SLA worker completed.', 'green');
        CLI::newLine();

        CLI::write('Brand: ' . (int) $result['support_brand_id']);
        CLI::newLine();

        CLI::write('Adoption candidates: ' . (int) $result['adoption_candidates']);
        CLI::write('Adopted: ' . (int) $result['adopted']);
        CLI::write('Skipped: ' . (int) $result['skipped']);
        CLI::newLine();

        CLI::write('Evaluated: ' . (int) $result['evaluated']);
        CLI::write('Transitions: ' . (int) $result['transitions']);
        CLI::write('  At Risk: ' . (int) $result['at_risk']);
        CLI::write('  Breached: ' . (int) $result['breached']);
        CLI::write('Errors: ' . (int) $result['error_count']);

        if (empty($result['errors'])) {
            CLI::newLine();

            return;
        }

        CLI::newLine();
        CLI::write('Error summary:', 'yellow');

        foreach ($result['errors'] as $error) {
            CLI::write(
                '  [' . (string) $error['phase'] . '] '
                . ((string) $error['ticket_number'] !== ''
                    ? (string) $error['ticket_number']
                    : 'unknown ticket')
                . ': ' . (string) $error['message'],
                'yellow'
            );
        }

        if ((int) $result['error_count'] > count($result['errors'])) {
            CLI::write(
                '  ... '
                . ((int) $result['error_count'] - count($result['errors']))
                . ' more error(s) written to the application log.',
                'yellow'
            );
        }

        CLI::newLine();
    }

    /**
     * CLI values arrive as strings, true (flag without value) or null.
     * Anything that is not numeric falls back to the service default.
     */
    protected function numeric($value)
    {
        if ($value === null || $value === true) {
            return null;
        }

        $value = trim((string) $value);

        return is_numeric($value) ? (int) $value : null;
    }
}

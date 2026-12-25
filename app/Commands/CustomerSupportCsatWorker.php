<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\CsatWorkerService;

/**
 * Build 15 CSAT worker.
 *
 * php spark customer-support:csat-worker
 * php spark customer-support:csat-worker 100
 *
 * All processing lives in CsatWorkerService, which is the same service the
 * Customer Happiness "Run Worker" button uses.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportCsatWorker extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:csat-worker';
    protected $description = 'Deliver scheduled CSAT surveys and expire unanswered ones.';
    protected $usage = 'customer-support:csat-worker [limit]';
    protected $arguments = array(
        'limit' => 'Maximum surveys processed per phase. Default 100.'
    );
    protected $options = array(
        '--limit' => 'Same as the limit argument.'
    );

    public function run(array $params)
    {
        $options = array(
            'limit' => $this->numeric(
                isset($params[0]) ? $params[0] : CLI::getOption('limit')
            )
        );

        try {
            $result = (new CsatWorkerService())->run($options);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT worker failed: ' . $e->getMessage());
            CLI::error('CSAT worker failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        if (!empty($result['overlap_skipped'])) {
            CLI::write('CSAT worker skipped: another CSAT worker is already running.', 'yellow');

            return EXIT_SUCCESS;
        }

        CLI::write(
            'CSAT worker brand=' . (int) $result['support_brand_id']
            . ' delivered=' . (int) $result['delivered']
            . ' delivery_failed=' . (int) $result['delivery_failed']
            . ' expired=' . (int) $result['expired']
            . ' skipped=' . (int) $result['skipped']
            . ' errors=' . (int) $result['error_count']
        );

        return EXIT_SUCCESS;
    }

    protected function numeric($value)
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        return (int) $value;
    }
}

<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\CustomerSupport\EmailWorkerService;

/**
 * Build 11 background email worker.
 *
 * Modes:
 *   php spark customer-support:email-worker
 *   php spark customer-support:email-worker --inbound-only
 *   php spark customer-support:email-worker --outbound-only
 *   php spark customer-support:email-worker --inbound-only --dry-run
 *
 * Default (no mode flag) runs BOTH inbound polling and outbound queue processing.
 * --inbound-only does not process the historical outbound queue.
 * Ticket acknowledgements created during inbound processing still follow existing
 * business behavior for that inbound message.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportEmailWorker extends BaseCommand
{
    protected $group = 'Customer Support';
    protected $name = 'customer-support:email-worker';
    protected $description = 'Fetch inbound Customer Support mail and/or process queued outbound mail.';
    protected $usage = 'customer-support:email-worker [--inbound-only|--outbound-only] [--dry-run]';
    protected $arguments = array();
    protected $options = array(
        '--inbound-only' => 'Poll eligible inbound mailboxes only. Does NOT process the outbound queue.',
        '--outbound-only' => 'Process the outbound queue only. Does NOT poll IMAP / advance last_uid.',
        '--dry-run' => 'Report what would run without fetching inbound mail or sending outbound messages.'
    );

    /** @var array */
    protected $supportedOptionNames = array(
        'inbound-only',
        'outbound-only',
        'dry-run'
    );

    public function run(array $params)
    {
        try {
            if ($this->wantsHelp($params)) {
                $this->showHelp();
                return EXIT_SUCCESS;
            }

            $this->assertKnownOptions($params);
            $mode = $this->resolveMode($params);
            $dryRun = $this->hasFlag($params, 'dry-run');

            $result = (new EmailWorkerService())->run(array(
                'mode' => $mode,
                'dry_run' => $dryRun,
                'outbound_limit' => 100
            ));
        } catch (\InvalidArgumentException $e) {
            CLI::error($e->getMessage());
            return EXIT_ERROR;
        } catch (\Throwable $e) {
            CLI::error('Customer Support Email Worker failed: ' . $e->getMessage());
            log_message('error', 'Customer Support Email Worker Fatal: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        if (!empty($result['overlap_skipped'])) {
            CLI::write('Customer Support Email Worker', 'yellow');
            CLI::write('Mode: ' . (isset($result['mode']) ? $result['mode'] : 'unknown'), 'yellow');
            CLI::write('Worker lock unavailable — another email worker is already running.', 'yellow');
            CLI::write('Inbound polling: SKIPPED');
            CLI::write('Outbound queue: SKIPPED');
            return EXIT_SUCCESS;
        }

        $this->writeResult($result);

        return EXIT_SUCCESS;
    }

    /**
     * @param array $result
     * @return void
     */
    protected function writeResult(array $result)
    {
        $mode = isset($result['mode']) ? (string) $result['mode'] : EmailWorkerService::MODE_FULL;
        $dry = !empty($result['dry_run']);

        CLI::write('Customer Support Email Worker', 'green');
        CLI::write('Mode: ' . $mode . ($dry ? ' (dry-run)' : ''), 'green');

        if (!empty($result['inbound_skipped'])) {
            CLI::write('Inbound polling: SKIPPED');
        } elseif ($dry) {
            CLI::write(
                'Inbound: DRY-RUN — would poll '
                . (int) $result['eligible_mailboxes']
                . ' eligible mailbox(es); 0 processed / 0 failed'
            );
            $this->writeMailboxReports($result, true);
        } else {
            CLI::write(
                'Inbound: '
                . (int) $result['inbound_processed']
                . ' processed / '
                . (int) $result['inbound_failed']
                . ' failed'
            );
            $this->writeMailboxReports($result, false);
        }

        if (!empty($result['outbound_skipped'])) {
            CLI::write('Outbound queue: SKIPPED');
        } elseif ($dry) {
            CLI::write(
                'Outbound: DRY-RUN — '
                . (int) $result['queued_outbound']
                . ' queued message(s) eligible; 0 sent / 0 failed'
            );
        } else {
            CLI::write(
                'Outbound: '
                . (int) $result['outbound_sent']
                . ' sent / '
                . (int) $result['outbound_failed']
                . ' failed'
            );
        }
    }

    /**
     * @param array $result
     * @param bool $dry
     * @return void
     */
    protected function writeMailboxReports(array $result, $dry)
    {
        if (empty($result['mailbox_reports']) || !is_array($result['mailbox_reports'])) {
            return;
        }

        foreach ($result['mailbox_reports'] as $report) {
            $id = isset($report['mailbox_id']) ? (int) $report['mailbox_id'] : 0;
            $email = isset($report['email']) ? (string) $report['email'] : '';
            $label = 'Mailbox ' . $id . ($email !== '' ? (': ' . $email) : '');

            if (!empty($report['error'])) {
                CLI::write($label);
                CLI::error('ERROR: ' . (string) $report['error']);
                continue;
            }

            if ($dry) {
                CLI::write($label . ' — eligible for inbound poll');
                continue;
            }

            CLI::write($label);
            CLI::write(
                'Pending: ' . (int) (isset($report['pending']) ? $report['pending'] : 0)
                . ' | Processed: ' . (int) (isset($report['processed']) ? $report['processed'] : 0)
                . ' | Duplicates: ' . (int) (isset($report['duplicates']) ? $report['duplicates'] : 0)
                . ' | Failed: ' . (int) (isset($report['failed']) ? $report['failed'] : 0)
            );
        }
    }

    /**
     * @param array $params
     * @return string
     */
    protected function resolveMode(array $params)
    {
        $inboundOnly = $this->hasFlag($params, 'inbound-only');
        $outboundOnly = $this->hasFlag($params, 'outbound-only');

        if ($inboundOnly && $outboundOnly) {
            throw new \InvalidArgumentException(
                'Choose either --inbound-only or --outbound-only, not both.'
            );
        }

        if ($inboundOnly) {
            return EmailWorkerService::MODE_INBOUND_ONLY;
        }
        if ($outboundOnly) {
            return EmailWorkerService::MODE_OUTBOUND_ONLY;
        }

        return EmailWorkerService::MODE_FULL;
    }

    /**
     * @param array $params
     * @param string $name
     * @return bool
     */
    protected function hasFlag(array $params, $name)
    {
        if (CLI::getOption($name) !== null) {
            return true;
        }

        $flag = '--' . $name;
        if (in_array($flag, $params, true) || array_key_exists($name, $params)) {
            return true;
        }

        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : array();
        foreach ($argv as $arg) {
            if ($arg === $flag) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array $params
     * @return bool
     */
    protected function wantsHelp(array $params)
    {
        if (CLI::getOption('help') !== null) {
            return true;
        }

        $helpFlags = array('--help', '-h', 'help');
        foreach ($params as $value) {
            if (is_string($value) && in_array($value, $helpFlags, true)) {
                return true;
            }
        }

        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : array();
        $afterCommand = false;
        foreach ($argv as $arg) {
            if (!$afterCommand) {
                if ($arg === $this->name || substr((string) $arg, -strlen($this->name)) === $this->name) {
                    $afterCommand = true;
                }
                continue;
            }
            if (in_array($arg, $helpFlags, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reject unsupported worker-mode flags instead of silently ignoring them.
     *
     * @param array $params
     * @return void
     */
    protected function assertKnownOptions(array $params)
    {
        $tokens = array();

        foreach ($params as $key => $value) {
            if (is_string($key) && strpos($key, '-') === 0) {
                $tokens[] = $key;
            }
            if (is_string($value) && strpos($value, '-') === 0) {
                $tokens[] = $value;
            }
        }

        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : array();
        $afterCommand = false;
        foreach ($argv as $arg) {
            if (!$afterCommand) {
                if ($arg === $this->name || substr((string) $arg, -strlen($this->name)) === $this->name) {
                    $afterCommand = true;
                }
                continue;
            }
            if (is_string($arg) && strpos($arg, '-') === 0) {
                $tokens[] = $arg;
            }
        }

        $tokens = array_values(array_unique($tokens));
        foreach ($tokens as $token) {
            if ($token === '--help' || $token === '-h') {
                continue;
            }

            if (strpos($token, '--') === 0) {
                $name = substr($token, 2);
                if (($eq = strpos($name, '=')) !== false) {
                    $name = substr($name, 0, $eq);
                }
                if ($name === '' || $name === 'help') {
                    continue;
                }
                if (!in_array($name, $this->supportedOptionNames, true)) {
                    throw new \InvalidArgumentException(
                        'Unsupported option: --' . $name
                        . '. Supported options: --inbound-only, --outbound-only, --dry-run.'
                    );
                }
                continue;
            }

            /* Reject short flags other than -h so they cannot be silently ignored. */
            throw new \InvalidArgumentException(
                'Unsupported option: ' . $token
                . '. Supported options: --inbound-only, --outbound-only, --dry-run.'
            );
        }
    }
}

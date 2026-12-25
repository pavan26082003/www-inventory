<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\ProjectManagementMessagingModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Dispatch due PMS scheduled messages and personal message reminders.
 *
 * Production recommendation:
 *   php spark pms:messages-dispatch-due --limit=100
 * from cron/task scheduler every minute.
 *
 * PHP 7.4 compatible.
 */
class DispatchMessagingDue extends BaseCommand
{
    protected $group = 'Project Management';
    protected $name = 'pms:messages-dispatch-due';
    protected $description = 'Send due PMS scheduled messages and fire due message follow-up reminders.';
    protected $usage = 'pms:messages-dispatch-due [--limit=100]';
    protected $options = array(
        '--limit' => 'Maximum scheduled messages and reminders processed in this run (1-500).',
    );

    public function run(array $params)
    {
        $limit = (int) (CLI::getOption('limit') ?: 100);
        $limit = max(1, min(500, $limit));

        $this->ensureUsableBaseUrl();

        try {
            $result = (new ProjectManagementMessagingModel())->dispatchDueMessaging($limit);
            $scheduled = is_array($result['scheduled_messages'] ?? null) ? $result['scheduled_messages'] : array();
            $reminders = is_array($result['reminders'] ?? null) ? $result['reminders'] : array();

            $scheduledFailed = (int) ($scheduled['failed'] ?? 0);
            $reminderFailed = (int) ($reminders['failed'] ?? 0);

            $this->report(
                'Scheduled messages: due=' . (int) ($scheduled['due'] ?? 0) .
                ', sent=' . (int) ($scheduled['sent'] ?? 0) .
                ', failed=' . $scheduledFailed .
                ', skipped=' . (int) ($scheduled['skipped'] ?? 0),
                $scheduledFailed > 0
            );
            $this->report(
                'Message reminders: due=' . (int) ($reminders['due'] ?? 0) .
                ', triggered=' . (int) ($reminders['triggered'] ?? 0) .
                ', failed=' . $reminderFailed .
                ', skipped=' . (int) ($reminders['skipped'] ?? 0),
                $reminderFailed > 0
            );

            // Cron/task-scheduler monitoring relies on the exit code, so any
            // per-item failure must leave the run non-successful.
            if ($scheduledFailed > 0 || $reminderFailed > 0) {
                log_message('error', 'PMS messaging dispatch completed with failures: scheduled=' . $scheduledFailed . ', reminders=' . $reminderFailed);
                return $this->failRun();
            }

            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            CLI::error('PMS messaging dispatch failed: ' . $e->getMessage());
            log_message('error', 'PMS messaging dispatch command failed: ' . $e->getMessage());
            return $this->failRun();
        }
    }

    /**
     * Delivering a message builds notification links, which needs a parsable
     * base URL. The shared App config derives one from HTTP_HOST . SCRIPT_NAME;
     * under CLI there is no HTTP_HOST and SCRIPT_NAME is the filesystem path to
     * spark, so it produces something like
     * "http://localhostc:\program files\ampps\www\spark". parse_url() rejects
     * that, CodeIgniter raises HTTPException::forInvalidPort() and the failure
     * recurses until the process runs out of memory.
     *
     * A run with nothing due never builds a link and exits 0, so the crash only
     * appears once there is real work — the cron job looks healthy until it
     * matters. Substitute a usable base URL before dispatching.
     *
     * Set PROJECT_MANAGEMENT_BASE_URL to the site's public URL so links in
     * worker-generated notifications point at the real host.
     *
     * @return void
     */
    private function ensureUsableBaseUrl()
    {
        $config = config('App');
        if (!is_object($config)) {
            return;
        }

        $configured = trim((string) getenv('PROJECT_MANAGEMENT_BASE_URL'));
        if ($configured !== '' && $this->isUsableBaseUrl($configured)) {
            $config->baseURL = rtrim($configured, '/') . '/';
            return;
        }

        if ($this->isUsableBaseUrl((string) $config->baseURL)) {
            return;
        }

        $config->baseURL = 'http://localhost/';
        CLI::write(
            'PROJECT_MANAGEMENT_BASE_URL is not set and the derived base URL was unusable; '
            . 'falling back to http://localhost/ for notification links.',
            'yellow'
        );
    }

    /**
     * @param string $url
     *
     * @return bool
     */
    private function isUsableBaseUrl($url)
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }

        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        if (!in_array(strtolower($parts['scheme']), array('http', 'https'), true)) {
            return false;
        }

        // A CLI-derived host carries the spark path, e.g. "localhostc:\program files\...".
        return strpbrk($parts['host'], '\\/ :') === false;
    }

    /**
     * This CodeIgniter build does not propagate a command's return value to the
     * process exit code, so terminate explicitly. The return keeps the method
     * idiomatic for builds that do propagate it.
     *
     * @return int
     */
    private function failRun()
    {
        if (PHP_SAPI === 'cli') {
            exit(EXIT_ERROR);
        }

        return EXIT_ERROR;
    }

    private function report(string $line, bool $hasFailures): void
    {
        if ($hasFailures) {
            CLI::error($line);
            return;
        }

        CLI::write($line, 'green');
    }
}

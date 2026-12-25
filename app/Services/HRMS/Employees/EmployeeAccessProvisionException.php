<?php

namespace App\Services\HRMS\Employees;

/** A safe, stable checkpoint identifier for a failed employee access transaction. */
class EmployeeAccessProvisionException extends \RuntimeException
{
    private $failedStage;
    private $reference = '';

    public function __construct(string $stage, string $message, \Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->failedStage = preg_replace('/[^a-z0-9_]/', '', strtolower($stage)) ?: 'unknown';
    }

    public function failedStage(): string
    {
        return $this->failedStage;
    }

    public function reference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): void
    {
        $this->reference = $reference;
    }

    /**
     * CI Logger threshold 0 discards log_message(). Keep one private line anyway.
     */
    public static function writeLog(int $employeeId, string $stage, \Throwable $error): string
    {
        $reference = 'HRMS-ACCESS-' . strtoupper(bin2hex(random_bytes(4)));
        $safeStage = preg_replace('/[^a-z0-9_]/', '', strtolower($stage)) ?: 'unknown';
        $entry = '[' . date('Y-m-d H:i:s') . '] ' . $reference
            . ' employee=' . $employeeId . ' stage=' . $safeStage;
        $current = $error;
        for ($depth = 0; $current && $depth < 6; ++$depth) {
            $message = str_replace(array("\r", "\n"), ' ', $current->getMessage());
            $entry .= ' | cause' . $depth . '=' . get_class($current)
                . ' ' . substr($message, 0, 1600)
                . ' at ' . $current->getFile() . ':' . $current->getLine();
            $current = $current->getPrevious();
        }
        $entry .= "\n";
        $saved = false;
        if (defined('WRITEPATH')) {
            $directory = WRITEPATH . 'logs';
            if (!is_dir($directory)) {
                @mkdir($directory, 0700, true);
            }
            $path = $directory . '/hrms_employee_access_' . date('Ymd') . '.log';
            $saved = @file_put_contents($path, $entry, FILE_APPEND | LOCK_EX) !== false;
            if ($saved) {
                @chmod($path, 0600);
            }
        }
        if (!$saved) {
            error_log($entry);
        }

        return $reference;
    }
}

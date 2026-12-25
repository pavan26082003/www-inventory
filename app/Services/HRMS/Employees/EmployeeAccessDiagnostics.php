<?php

namespace App\Services\HRMS\Employees;

/**
 * Internal access-stage observer. Browser diagnostics are disabled for release.
 * The stage/transaction data remains available to server-side recovery logic;
 * no PHP exception, SQL statement, identity data or credential is serialized.
 */
final class EmployeeAccessDiagnostics
{
    private $enabled;
    private $stage = 'request_received';
    private $operation = 'validation';
    private $completed = array();
    private $failure = null;
    private $transactions = array('erp' => 'not_started', 'hrms' => 'not_started');
    private $rollbacks = array('erp' => 'not_needed', 'hrms' => 'not_needed');

    public function __construct(bool $enabled = false) { $this->enabled = $enabled; }

    /** Browser diagnostics are not available in release builds. */
    public static function allowed(array $context, int $sessionFactorId, int $employeeId, string $method, string $level): bool
    {
        return false;
    }

    public function begin(string $stage): void { $this->stage = $stage; $this->operation = 'validation'; }

    public function stage(): string { return (string) $this->stage; }
    public function complete(): void
    {
        if ($this->failure === null && !in_array($this->stage, $this->completed, true)) { $this->completed[] = $this->stage; }
    }

    /** Observe the exact driver operation; preserve both return value and throwable. */
    public function observe(string $operation, $source, callable $call)
    {
        $this->operation = $operation;
        try {
            $result = $call();
            if ($result === false) { $this->capture(null, $source); }
            return $result;
        } catch (\Throwable $error) {
            $this->capture($error, $source);
            throw $error;
        }
    }

    public function capture(\Throwable $error = null, $source = null): void
    {
        if ($this->failure !== null) { return; }
        $errno = null; $sqlstate = null; $database = false;
        // Read driver state before statements are closed or rollback clears it.
        try {
            if ($source instanceof \mysqli || $source instanceof \mysqli_stmt) {
                $errno = (int) $source->errno ?: null;
                $state = (string) $source->sqlstate;
                $sqlstate = $state !== '00000' && preg_match('/^[A-Z0-9]{5}$/', $state) ? $state : null;
                $database = $errno !== null || $sqlstate !== null;
            }
        } catch (\Throwable $ignored) {}
        for ($cause = $error; $cause; $cause = $cause->getPrevious()) {
            if ($cause instanceof \mysqli_sql_exception) {
                $database = true; $errno = (int) $cause->getCode() ?: $errno;
                if (method_exists($cause, 'getSqlState')) {
                    $state = $cause->getSqlState();
                    if ($state !== '00000' && preg_match('/^[A-Z0-9]{5}$/', $state)) { $sqlstate = $state; }
                }
                break;
            }
        }
        $categories = array(1044=>'database_access_denied',1045=>'database_authentication_failed',
            1054=>'unknown_column',1062=>'duplicate_key',1064=>'sql_syntax',1142=>'statement_permission_denied',
            1146=>'missing_table',1205=>'lock_timeout',1213=>'deadlock',1265=>'data_truncated',
            1364=>'missing_required_value',1366=>'invalid_value',1406=>'value_too_long',
            1451=>'foreign_key_constraint',1452=>'foreign_key_constraint',2006=>'connection_lost',2013=>'connection_lost');
        $subtype = null;
        for ($cause = $error; $cause; $cause = $cause->getPrevious()) {
            if ($cause instanceof \ParseError) { $subtype = 'parse_error'; break; }
            if ($cause instanceof \ArgumentCountError) { $subtype = 'argument_count_error'; break; }
            if ($cause instanceof \TypeError) { $subtype = 'type_error'; break; }
            if ($cause instanceof \Error) {
                // Match only fixed error classes; never serialize the message.
                $message = $cause->getMessage();
                if (stripos($message, 'undefined method') !== false) { $subtype = 'undefined_method'; }
                elseif (stripos($message, 'class') !== false && stripos($message, 'not found') !== false) { $subtype = 'class_not_found'; }
                else { $subtype = 'php_error'; }
                break;
            }
        }
        $this->failure = array('failed_stage' => $this->stage, 'operation' => $this->operation,
            'error_category' => $database ? 'database' : 'application',
            'database_error_category' => $database ? ($categories[$errno] ?? 'other_database_error') : null,
            'exception_category' => $database ? 'mysqli' : ($subtype ?: 'runtime'),
            'mysql_errno' => $errno, 'sqlstate' => $sqlstate);
    }

    public function transaction(string $database, string $state): void { $this->transactions[$database] = $state; }
    public function rollback(string $database, $connection): void
    {
        try { $this->rollbacks[$database] = $connection->rollback() ? 'confirmed' : 'failed'; }
        catch (\Throwable $ignored) { $this->rollbacks[$database] = 'failed'; }
    }

    /**
     * Safe fields for the browser console. No exception text, SQL, or paths.
     * Server logs still keep the full cause.
     */
    public function consoleReport(): array
    {
        $failure = is_array($this->failure) ? $this->failure : array();
        $stages = array();
        foreach ($this->completed as $stage) {
            $safe = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $stage));
            if ($safe !== '') {
                $stages[] = $safe;
            }
        }

        return array(
            'failed_stage' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($failure['failed_stage'] ?? $this->stage))) ?: 'unknown',
            'operation' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($failure['operation'] ?? $this->operation))) ?: 'unknown',
            'error_category' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($failure['error_category'] ?? ''))),
            'database_error_category' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($failure['database_error_category'] ?? ''))),
            'exception_category' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($failure['exception_category'] ?? ''))),
            'mysql_errno' => isset($failure['mysql_errno']) ? (int) $failure['mysql_errno'] : null,
            'sqlstate' => isset($failure['sqlstate']) && preg_match('/^[A-Z0-9]{5}$/', (string) $failure['sqlstate']) ? (string) $failure['sqlstate'] : '',
            'completed_stages' => $stages,
            'transactions' => array(
                'erp' => (string) ($this->transactions['erp'] ?? ''),
                'hrms' => (string) ($this->transactions['hrms'] ?? ''),
            ),
            'rollbacks' => array(
                'erp' => (string) ($this->rollbacks['erp'] ?? ''),
                'hrms' => (string) ($this->rollbacks['hrms'] ?? ''),
            ),
        );
    }

    public function payload(): array
    {
        if (!$this->enabled) { return array(); }
        $attempts = array_filter($this->rollbacks, function ($state) { return $state !== 'not_needed'; });
        $rollback = !$attempts ? 'not_needed' : (in_array('failed', $attempts, true) ? 'failed' : 'confirmed');
        return array_merge($this->failure ?? array('failed_stage' => null), array(
            'diagnostic_mode' => true, 'completed_stages' => $this->completed,
            'transactions' => $this->transactions, 'rollbacks' => $this->rollbacks,
            'rollback_status' => $rollback,
            // Successful rollback alone does not prove all tables are transactional.
            'retry_safe' => false, 'retry_safety' => 'not_established_check_access_first',
        ));
    }
}

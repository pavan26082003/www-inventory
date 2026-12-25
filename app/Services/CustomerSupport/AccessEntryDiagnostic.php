<?php

namespace App\Services\CustomerSupport;

/**
 * Structured Customer Support entry/access diagnostics for development logs.
 * Never records credentials, tokens, or secrets.
 * PHP 7.4.33 compatible.
 */
class AccessEntryDiagnostic
{
    /**
     * @return string
     */
    public static function newReferenceId()
    {
        try {
            return strtoupper(bin2hex(random_bytes(4)));
        } catch (\Throwable $e) {
            return strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 8));
        }
    }

    /**
     * @param array $context
     * @return void
     */
    public static function record(array $context)
    {
        $safe = array(
            'ref' => isset($context['ref']) ? (string) $context['ref'] : self::newReferenceId(),
            'stage' => isset($context['stage']) ? (string) $context['stage'] : '',
            'allowed' => !empty($context['allowed']) ? 1 : 0,
            'code' => isset($context['code']) ? (string) $context['code'] : '',
            'factor_user_id' => isset($context['factor_user_id']) ? (string) $context['factor_user_id'] : '',
            'requested_brand_id' => isset($context['requested_brand_id']) ? (string) $context['requested_brand_id'] : '',
            'requested_branch_id' => isset($context['requested_branch_id']) ? (string) $context['requested_branch_id'] : '',
            'erp_grant' => isset($context['erp_grant']) ? (string) $context['erp_grant'] : '',
            'workspace_id' => isset($context['workspace_id']) ? (int) $context['workspace_id'] : 0,
            'support_brand_id' => isset($context['support_brand_id']) ? (int) $context['support_brand_id'] : 0,
            'ownership_status' => isset($context['ownership_status']) ? (string) $context['ownership_status'] : '',
            'path' => isset($context['path']) ? (string) $context['path'] : '',
            'message' => isset($context['message'])
                ? substr(preg_replace('/\\s+/', ' ', (string) $context['message']), 0, 240)
                : '',
        );

        $line = 'CS_ENTRY_DIAG ' . json_encode($safe);
        log_message(!empty($context['allowed']) ? 'info' : 'warning', $line);
        error_log($line);

        $path = dirname(ROOTPATH) . DIRECTORY_SEPARATOR . 'tmp' . DIRECTORY_SEPARATOR . 'cs-request.log';
        $directory = dirname($path);
        if (is_dir($directory) && is_writable($directory)) {
            @file_put_contents($path, '[' . date('c') . '] ' . $line . PHP_EOL, FILE_APPEND);
        }
    }
}

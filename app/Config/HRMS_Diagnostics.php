<?php

namespace Config;

/**
 * TEMPORARY browser-facing diagnostics for the live HRMS debugging pass.
 *
 * When enabled, failed or inconsistent HRMS responses carry a small sanitized
 * `diagnostic` block:
 *
 *   stage     a fixed-vocabulary checkpoint name (e.g. payload:getEmployeeListPageData)
 *   error_id  an opaque reference that also appears in writable/logs
 *
 * Full exception detail (class, message, file, line, trail) is written to the
 * server log only and never reaches the browser. No SQL, SQLSTATE, credentials,
 * absolute paths, stack traces, session identifiers or CSRF tokens are exposed.
 *
 * TO SWITCH OFF:
 *   keep environment HRMS_DIAGNOSTICS=0 (the source default is disabled)
 *
 * TO REMOVE ENTIRELY:
 *   delete this file, the hrmsDiag* block in app/Controllers/HRMS/HRMSBaseController.php,
 *   the hrmsDiag* calls in the three controllers, and the HRMSDiag block in
 *   HRMS_Assets/js/hrms.js. All call sites are null-guarded.
 *
 * PHP 7.4 compatible.
 */
class HRMS_Diagnostics
{
    /** Master switch for the browser-facing diagnostic block. */
    public const ENABLED = false;

    /** Environment override so production can disable without a code edit. */
    public const ENV_KEY = 'HRMS_DIAGNOSTICS';

    /** Explicit, temporary switch for the HRMS-entry authorization console matrix. */
    public const AUTHORIZATION_ENV_KEY = 'HRMS_AUTHORIZATION_DIAGNOSTICS';

    /** Comma-separated authenticated Factor user ids allowed to see that matrix. */
    public const AUTHORIZATION_ADMIN_IDS_ENV_KEY = 'HRMS_AUTHORIZATION_DIAGNOSTIC_ADMINS';

    /** Stage names allowed to reach the browser. Anything else is reported as 'unknown'. */
    public const ALLOWED_STAGES = array(
        // shared
        'start',
        'auth',
        'brand',
        'commit',
        // employee directory
        'payload:start',
        'payload:getEmployeeListPageData',
        'payload:done',
        'render:start',
        'render:done',
        // daily attendance
        'daily-data',
        'daily-data:query',
        'daily-data:done',
        // self check-in
        'attendance-profile',
        'evidence:validate',
        'storage',
        'event-write',
        'punch-write',
        'daily-write',
    );

    public static function enabled(): bool
    {
        $env = getenv(self::ENV_KEY);
        if ($env !== false && $env !== '') {
            $normalized = strtolower(trim((string) $env));
            return !in_array($normalized, array('0', 'false', 'off', 'no'), true);
        }

        return self::ENABLED;
    }

    /**
     * Authorization console diagnostics require both a strict server flag and
     * an explicit authenticated Factor-user allowlist. Query parameters are
     * deliberately not considered.
     */
    public static function authorizationConsoleAllowed(int $authenticatedFactorUserId): bool
    {
        if ($authenticatedFactorUserId <= 0 || !self::strictEnvironmentFlag(self::AUTHORIZATION_ENV_KEY)) {
            return false;
        }

        $configured = getenv(self::AUTHORIZATION_ADMIN_IDS_ENV_KEY);
        if ($configured === false || trim((string) $configured) === '') {
            return false;
        }

        foreach (preg_split('/\s*,\s*/', trim((string) $configured)) as $candidate) {
            if (preg_match('/^[1-9][0-9]{0,17}$/D', (string) $candidate)
                && (int) $candidate === $authenticatedFactorUserId) {
                return true;
            }
        }

        return false;
    }

    private static function strictEnvironmentFlag(string $key): bool
    {
        $value = getenv($key);
        if ($value === false) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), array('1', 'true', 'on', 'yes'), true);
    }

    /**
     * Only fixed, non-sensitive vocabulary reaches the browser, so a stage
     * value can never carry interpolated data.
     */
    public static function safeStage(string $stage): string
    {
        $stage = trim($stage);
        return in_array($stage, self::ALLOWED_STAGES, true) ? $stage : 'unknown';
    }
}

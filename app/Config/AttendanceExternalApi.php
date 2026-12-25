<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Static Bearer credentials for the external Face Attendance application.
 *
 * Only SHA-256 hashes are stored here. The original token is written once to
 * writable/attendance-external-api/tokens.local.txt and is not part of this file.
 * Replace a hash manually to rotate a token. There is no expiry and no token API.
 *
 * Additional independently scoped tokens can be added to $tokens later.
 * Restricted tokens must list permitted brands and branches in company_grants.
 * Only trusted backend tokens may explicitly use all_hrms_companies.
 * Keep this configuration private and do not commit production credentials.
 * PHP 7.4 compatible.
 */
class AttendanceExternalApi extends BaseConfig
{
    /** Master switch. When false every external Attendance route is rejected. */
    public $enabled = true;

    /** Production hosts must use HTTPS. Localhost is exempt. */
    public $requireHttps = true;

    /**
     * Offline bulk sync limits. Bulk access requires attendance.punch.bulk
     * and offline_signing_key_id, resolved from offlineSigningKeys below
     * or from the legacy private signing-key file.
     *
     * timestamp_tolerance_ms covers the device JSONL difference between
     * recognition_time and recognition_time_ms. Observed samples differ by
     * 9–14 milliseconds. One second is the acceptance window; it does not
     * treat a different minute as the same timestamp.
     *
     * @var array<string,int>
     */
    public $offlineBulk = array(
        'max_records' => 100,
        'max_body_bytes' => 1048576,
        'rate_limit_per_minute' => 10,
        'max_age_days' => 14,
        'future_skew_seconds' => 120,
        'timestamp_tolerance_ms' => 1000,
        'max_shift_hours' => 16,
    );

    /**
     * Private offline HMAC signing keys, indexed by offline_signing_key_id.
     * Paste a locally generated 64-character hex key for device-bulk-1.
     * A configured blank/invalid value fails closed. If the entry is omitted,
     * the existing private signing-key file remains the fallback.
     * Never use a Bearer token or its hash as an HMAC signing key.
     */
    public $offlineSigningKeys = array(
        'device-bulk-1' => 'adf579f2161af3a935b5555794665bcc9433b7f11b650daf705ae7e5c484dbef', // Set the private signing key on this server.
    );

    /**
     * @var array<int,array<string,mixed>>
     */
    public $tokens = array(
        array(
            'id' => 'face-app-primary',
            'enabled' => true,
            'token_sha256' => 'a85c0ca445654fa41a3360f2e6682b4d4597cb78280ffe7525bb449dd53c53d0',
            'permissions' => array(
                'scopes.read',
                'employees.read',
                'employees.register',
                'employees.photo.read',
                'face.read',
                'face.enroll',
                'face.images.read',
                'face.revoke',
                'face.verify',
                'attendance.punch',
                'attendance.punch.bulk',
                'attendance.read',
                'attendance.punches.read',
            ),
            'rate_limit_per_minute' => 60,
            'biometric_rate_limit_per_minute' => 20,
            'punch_device_uid' => 'hrms-face-attendance',
            'company_access_mode' => 'all_hrms_companies',
            'offline_signing_key_id' => 'device-bulk-1',
            'offline_rate_limit_per_minute' => 10,
        ),
        array(
            'id' => 'face-app-read-only',
            'enabled' => true,
            'token_sha256' => 'eba1143cc974a6f97a308e5d11019a4ed114e9c8db34d8b9c713e6303eb7f923',
            'permissions' => array(
                'scopes.read',
                'employees.read',
                'attendance.read',
            ),
            'rate_limit_per_minute' => 60,
            'biometric_rate_limit_per_minute' => 20,
            'punch_device_uid' => 'hrms-face-attendance',
            'company_grants' => array(
                'BR26W3Z5V8AD' => array(
                    'BH268666XV85',
                    'BH2694RPE5FP',
                    'BH26DLHS95Z5',
                    'BH26E6Y2K6KY',
                    'BH26NDX76FG5',
                ),
            ),
        ),
    );
}

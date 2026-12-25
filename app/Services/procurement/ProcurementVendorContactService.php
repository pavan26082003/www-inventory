<?php

namespace App\Services\procurement;

/**
 * Shared vendor contact resolution and PRN test-email routing.
 * When PROCUREMENT_PRN_TEST_EMAIL or test_email option is set, mail goes TO the test inbox
 * and CCs the real vendor email so both receive the PRN accept/reject links.
 */
class ProcurementVendorContactService
{
    public static function resolveEmail(array $row)
    {
        $candidates = array(
            (string) ($row['email'] ?? ''),
            (string) ($row['primary_contact_email'] ?? ''),
            (string) ($row['vendor_email'] ?? ''),
            (string) ($row['vendor_email_lookup'] ?? ''),
        );
        foreach ($candidates as $email) {
            $email = trim($email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }
        return '';
    }

    public static function applyResolvedEmail(array $row)
    {
        $row['email'] = self::resolveEmail($row);
        return $row;
    }

    public static function getTestEmailOverride()
    {
        $env = getenv('PROCUREMENT_PRN_TEST_EMAIL');
        if (is_string($env) && trim($env) !== '' && filter_var(trim($env), FILTER_VALIDATE_EMAIL)) {
            return trim($env);
        }

        $configFile = ROOTPATH . 'writable/config/procurement_test_email.php';
        if (is_file($configFile)) {
            $cfg = include $configFile;
            if (is_array($cfg) && !empty($cfg['prn_test_email']) && filter_var($cfg['prn_test_email'], FILTER_VALIDATE_EMAIL)) {
                return trim((string) $cfg['prn_test_email']);
            }
        }

        return '';
    }

    /**
     * @return array{to:string,cc:array,vendor_email_original:string,routed_via_test:bool}
     */
    public static function resolveOutboundRecipients($vendorEmail, array $options = array())
    {
        $vendorEmail = trim((string) $vendorEmail);
        $testEmail = trim((string) ($options['test_email'] ?? self::getTestEmailOverride()));

        if ($testEmail !== '' && filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            $cc = array();
            if ($vendorEmail !== '' && filter_var($vendorEmail, FILTER_VALIDATE_EMAIL) && strcasecmp($vendorEmail, $testEmail) !== 0) {
                $cc[] = $vendorEmail;
            }

            return array(
                'to' => $testEmail,
                'cc' => $cc,
                'vendor_email_original' => $vendorEmail,
                'routed_via_test' => true,
            );
        }

        return array(
            'to' => $vendorEmail,
            'cc' => array(),
            'vendor_email_original' => $vendorEmail,
            'routed_via_test' => false,
        );
    }

    public static function syncEmptyVendorEmails()
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $proc->query("UPDATE proc_vendors SET email = primary_contact_email, updated_at = NOW()
                WHERE (email IS NULL OR email = '')
                  AND primary_contact_email IS NOT NULL
                  AND TRIM(primary_contact_email) != ''");
        } catch (\Throwable $e) {
        }
    }

    /** Instance wrapper used by ProcurementReturnModel. */
    public function syncEmptyVendorEmailsInstance($brandId = 0, $vendorId = 0)
    {
        self::syncEmptyVendorEmails();
    }

    /** Instance wrapper: resolve vendor email from master + fallback. */
    public function resolveVendorEmailContact($brandId, $vendorId, $fallback = '')
    {
        $brandId = (int) $brandId;
        $vendorId = (int) $vendorId;
        $fallback = trim((string) $fallback);
        $email = $fallback;

        if ($vendorId > 0) {
            try {
                $proc = \Config\Procurement_Native_Database::connect();
                $res = $proc->query('SELECT id, vendor_name, email, primary_contact_email FROM proc_vendors WHERE id = ' . $vendorId . ' LIMIT 1');
                if ($res && ($row = $res->fetch_assoc())) {
                    $resolved = self::resolveEmail($row);
                    if ($resolved !== '') {
                        $email = $resolved;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return array('email' => $email);
    }

    public static function repairStaleRfqVendorMailStatus()
    {
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $proc->query("UPDATE proc_pm_rfq_vendors rv
                INNER JOIN (
                    SELECT rfq_id, vendor_id, error_message
                    FROM proc_pm_email_logs
                    WHERE email_status = 'failed'
                      AND error_message IS NOT NULL
                      AND TRIM(error_message) != ''
                    ORDER BY id DESC
                ) el ON el.rfq_id = rv.rfq_id AND el.vendor_id = rv.vendor_id
                SET rv.mail_status = 'failed',
                    rv.mail_error = el.error_message,
                    rv.updated_at = NOW()
                WHERE rv.mail_status = 'pending'");
        } catch (\Throwable $e) {
        }
    }
}

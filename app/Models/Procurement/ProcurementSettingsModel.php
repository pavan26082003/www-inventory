<?php

namespace App\Models\Procurement;

class ProcurementSettingsModel extends ProcurementBaseModel
{
    private $columnsCache = array();

    private function now()
    {
        return date('Y-m-d H:i:s');
    }

    private function cfgValue($key, $default = '')
    {
        if (function_exists('config')) {
            $cfg = config('ProcurementEmail');
            if (is_object($cfg) && isset($cfg->{$key}) && trim((string) $cfg->{$key}) !== '') {
                return trim((string) $cfg->{$key});
            }
        }

        return $default;
    }

    private function ensureColumn($table, $column, $definition)
    {
        try {
            $columns = $this->db->getFieldNames($table);
            if (!in_array($column, $columns, true)) {
                $this->db->query('ALTER TABLE `' . $table . '` ADD `' . $column . '` ' . $definition);
            }
        } catch (\Throwable $e) {
        }
    }

    private function tableColumns($table)
    {
        if (isset($this->columnsCache[$table])) {
            return $this->columnsCache[$table];
        }

        try {
            $this->ensureSettingsTable();
            $this->columnsCache[$table] = $this->db->getFieldNames($table);
        } catch (\Throwable $e) {
            $this->columnsCache[$table] = array();
        }

        return $this->columnsCache[$table];
    }

    private function onlyColumns($table, $data)
    {
        $columns = $this->tableColumns($table);
        $clean = array();

        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    public function ensureSettingsTable()
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `proc_company_settings` (
                `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                `brand_id` bigint UNSIGNED NOT NULL,
                `company_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Procurement',
                `legal_name` varchar(220) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `company_email` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `procurement_email_from` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `procurement_email_from_name` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `public_base_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `default_currency_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
                `quotation_deadline_days` int UNSIGNED NOT NULL DEFAULT 15,
                `finance_target_module` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'finance',
                `finance_approval_category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'purchase_approval',
                `rfq_terms_default` text COLLATE utf8mb4_unicode_ci,
                `email_footer_note` text COLLATE utf8mb4_unicode_ci,
                `no_attachment_policy` text COLLATE utf8mb4_unicode_ci,
                `notification_app_enabled` tinyint(1) NOT NULL DEFAULT 1,
                `notification_email_enabled` tinyint(1) NOT NULL DEFAULT 1,
                `notification_sound_enabled` tinyint(1) NOT NULL DEFAULT 0,
                `notify_rfq_sent` tinyint(1) NOT NULL DEFAULT 1,
                `notify_quotation_received` tinyint(1) NOT NULL DEFAULT 1,
                `notify_finance_handoff` tinyint(1) NOT NULL DEFAULT 1,
                `notify_purchase_order_created` tinyint(1) NOT NULL DEFAULT 1,
                `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
                `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
                `updated_by_user_id` bigint UNSIGNED DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_proc_company_settings_brand` (`brand_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->ensureColumn('proc_company_settings', 'notification_app_enabled', "tinyint(1) NOT NULL DEFAULT 1 AFTER `no_attachment_policy`");
            $this->ensureColumn('proc_company_settings', 'notification_email_enabled', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notification_app_enabled`");
            $this->ensureColumn('proc_company_settings', 'notification_sound_enabled', "tinyint(1) NOT NULL DEFAULT 0 AFTER `notification_email_enabled`");
            $this->ensureColumn('proc_company_settings', 'notify_rfq_sent', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notification_sound_enabled`");
            $this->ensureColumn('proc_company_settings', 'notify_quotation_received', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_rfq_sent`");
            $this->ensureColumn('proc_company_settings', 'notify_finance_handoff', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_quotation_received`");
            $this->ensureColumn('proc_company_settings', 'notify_purchase_order_created', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_finance_handoff`");
            $this->ensureColumn('proc_company_settings', 'notify_inventory_incoming', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_purchase_order_created`");
            $this->ensureColumn('proc_company_settings', 'notify_vendor_response', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_inventory_incoming`");
            $this->ensureColumn('proc_company_settings', 'notify_finance_approval', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_vendor_response`");
            $this->ensureColumn('proc_company_settings', 'notify_prn_received', "tinyint(1) NOT NULL DEFAULT 1 AFTER `notify_finance_approval`");
            $this->ensureColumn('proc_company_settings', 'smtp_host', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `procurement_email_from_name`");
            $this->ensureColumn('proc_company_settings', 'smtp_port', "int UNSIGNED DEFAULT NULL AFTER `smtp_host`");
            $this->ensureColumn('proc_company_settings', 'smtp_crypto', "varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `smtp_port`");
            $this->ensureColumn('proc_company_settings', 'smtp_user', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `smtp_crypto`");
            $this->ensureColumn('proc_company_settings', 'smtp_pass', "varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `smtp_user`");
            $this->ensureColumn('proc_company_settings', 'wf_delayed_delivery_enabled', "tinyint(1) NOT NULL DEFAULT 0");
            $this->ensureColumn('proc_company_settings', 'wf_prn_dispute_enabled', "tinyint(1) NOT NULL DEFAULT 0");
            $this->ensureColumn('proc_company_settings', 'wf_advance_payment_enabled', "tinyint(1) NOT NULL DEFAULT 0");
            $this->ensureColumn('proc_company_settings', 'wf_rfq_address_enabled', "tinyint(1) NOT NULL DEFAULT 0");
            $this->ensureColumn('proc_company_settings', 'wf_new_file_storage_enabled', "tinyint(1) NOT NULL DEFAULT 0");
            // Columns may have been added — drop field-name cache for this table.
            unset($this->columnsCache['proc_company_settings']);
        } catch (\Throwable $e) {
        }
    }

    public function brandId($user = null)
    {
        $brandId = parent::brandId($user);
        return $brandId > 0 ? $brandId : 0;
    }

    public function userId($user)
    {
        if (is_array($user)) {
            foreach (array('user_id', 'main_user_id', 'id') as $key) {
                if (isset($user[$key]) && (int)$user[$key] > 0) {
                    return (int)$user[$key];
                }
            }
        }

        return null;
    }

    public function buyerName($user)
    {
        if (is_array($user)) {
            foreach (array('full_name', 'name', 'email') as $key) {
                if (!empty($user[$key])) {
                    return trim((string)$user[$key]);
                }
            }
        }

        return 'Procurement';
    }

    private function normalizePublicBaseUrl($base)
    {
        $base = rtrim(trim((string)$base), '/');

        if ($base === '') {
            if (function_exists('site_url')) {
                return rtrim(site_url(), '/');
            }
            if (function_exists('base_url')) {
                return rtrim(base_url('index.php'), '/');
            }
            return 'http://localhost/index.php';
        }

        $parts = @parse_url($base);
        $path = isset($parts['path']) ? trim((string)$parts['path'], '/') : '';

        if ($path === '') {
            try {
                $app = config('App');
                $indexPage = isset($app->indexPage) ? trim((string)$app->indexPage, '/') : '';
                if ($indexPage !== '') {
                    $base .= '/' . $indexPage;
                }
            } catch (\Throwable $e) {
            }
        }

        return rtrim($base, '/');
    }

    private function brandDisplayName($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            return '';
        }

        static $cache = array();
        if (array_key_exists($brandId, $cache)) {
            return $cache[$brandId];
        }

        $name = '';
        try {
            $cfg = new \Config\Procurement_Database();
            $erp = \Config\Database::connect($cfg->erp_core, false);
            $row = $erp->table('erp_brands')
                ->select('brand_name, legal_name, brand_code')
                ->where('id', $brandId)
                ->get(1)
                ->getRowArray();
            if (!empty($row)) {
                $name = trim((string) ($row['brand_name'] ?? ''));
                if ($name === '') {
                    $name = trim((string) ($row['legal_name'] ?? ''));
                }
                if ($name === '') {
                    $name = trim((string) ($row['brand_code'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
            $name = '';
        }

        $cache[$brandId] = $name;
        return $name;
    }

    private function defaults($brandId)
    {
        $brandId = (int) $brandId;
        $brandName = $this->brandDisplayName($brandId);
        // Never inherit global email fromName for brand profiles — that surfaces Brand 1 as "efactor.tech".
        $companyName = $brandName !== '' ? $brandName : ('Brand ' . ($brandId > 0 ? $brandId : '') . ' Procurement');
        $companyName = trim($companyName);
        if ($companyName === '' || $companyName === 'Brand  Procurement') {
            $companyName = 'Procurement';
        }

        $fromEmail = $this->cfgValue('fromEmail', '');
        $publicBaseUrl = $this->normalizePublicBaseUrl($this->cfgValue('publicBaseUrl', ''));

        return array(
            'id' => 0,
            'brand_id' => $brandId,
            'company_name' => $companyName,
            'legal_name' => $brandName !== '' ? $brandName : '',
            'company_email' => $fromEmail,
            'procurement_email_from' => $fromEmail,
            'procurement_email_from_name' => $companyName,
            'smtp_host' => $this->cfgValue('SMTPHost', ''),
            'smtp_port' => (int)$this->cfgValue('SMTPPort', '587'),
            'smtp_crypto' => $this->cfgValue('SMTPCrypto', 'tls'),
            'smtp_user' => $this->cfgValue('SMTPUser', ''),
            'smtp_pass' => $this->cfgValue('SMTPPass', ''),
            'public_base_url' => $publicBaseUrl,
            'default_currency_code' => 'INR',
            'quotation_deadline_days' => 15,
            'finance_target_module' => 'finance',
            'finance_approval_category' => 'purchase_approval',
            'rfq_terms_default' => '',
            'email_footer_note' => '',
            'no_attachment_policy' => '',
            'notification_app_enabled' => 1,
            'notification_email_enabled' => 1,
            'notification_sound_enabled' => 0,
            'notify_rfq_sent' => 1,
            'notify_quotation_received' => 1,
            'notify_finance_handoff' => 1,
            'notify_purchase_order_created' => 1,
            'notify_inventory_incoming' => 1,
            'notify_vendor_response' => 1,
            'notify_finance_approval' => 1,
            'notify_prn_received' => 1,
            'wf_delayed_delivery_enabled' => 0,
            'wf_prn_dispute_enabled' => 0,
            'wf_advance_payment_enabled' => 0,
            'wf_rfq_address_enabled' => 1,
            'wf_new_file_storage_enabled' => 0,
            'status' => 'active'
        );
    }

    public function settings($brandId)
    {
        $brandId = (int)$brandId;
        if ($brandId <= 0) {
            return $this->defaults(0);
        }

        $defaults = $this->defaults($brandId);

        try {
            $this->ensureSettingsTable();
            $row = $this->db->table('proc_company_settings')
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();

            if (!empty($row)) {
                // Null / blank DB values must not wipe Config/default SMTP identity in the UI.
                $cleanRow = array();
                foreach ($row as $key => $value) {
                    if ($value === null) {
                        continue;
                    }
                    if (is_string($value) && trim($value) === '' && in_array($key, array(
                        'procurement_email_from',
                        'procurement_email_from_name',
                        'company_email',
                        'smtp_host',
                        'smtp_user',
                        'smtp_pass',
                        'smtp_crypto',
                        'public_base_url',
                    ), true)) {
                        continue;
                    }
                    $cleanRow[$key] = $value;
                }
                $merged = array_merge($defaults, $cleanRow);
                if (empty($merged['smtp_port']) || (int)$merged['smtp_port'] <= 0) {
                    $merged['smtp_port'] = (int)$defaults['smtp_port'];
                }
                $merged['public_base_url'] = $this->normalizePublicBaseUrl(isset($merged['public_base_url']) ? $merged['public_base_url'] : '');
                $merged['smtp_pass'] = '';
                return $merged;
            }
        } catch (\Throwable $e) {
        }

        return $defaults;
    }

    private function text($input, $key, $default = '')
    {
        return trim((string)(isset($input[$key]) ? $input[$key] : $default));
    }

    private function flag($input, $key, $default = 0)
    {
        if (!isset($input[$key])) {
            return (int)$default;
        }

        $value = strtolower(trim((string)$input[$key]));
        return in_array($value, array('1', 'true', 'yes', 'on'), true) ? 1 : 0;
    }

    public function saveSettings($user, $input)
    {
        $input = is_array($input) ? $input : array();

        // Workflow toggles must come from the live POST body. A stale controller that
        // omits wf_* from $input used to force them to 0 on every save.
        try {
            $req = \Config\Services::request();
            foreach (array(
                'wf_delayed_delivery_enabled',
                'wf_prn_dispute_enabled',
                'wf_advance_payment_enabled',
                'wf_rfq_address_enabled',
                'wf_new_file_storage_enabled',
            ) as $wfKey) {
                $posted = $req->getPost($wfKey);
                if ($posted !== null && $posted !== '') {
                    $input[$wfKey] = $posted;
                } elseif (!array_key_exists($wfKey, $input) || $input[$wfKey] === null || $input[$wfKey] === '') {
                    // Unchecked checkbox is absent from FormData → persist off.
                    $input[$wfKey] = '0';
                }
            }
        } catch (\Throwable $e) {
        }

        $brandId = $this->brandId($user);
        $userId = $this->userId($user);
        $now = $this->now();

        $companyName = $this->text($input, 'company_name');
        if ($companyName === '') {
            return array('success' => false, 'message' => 'Company name is required.');
        }

        $fromEmail = $this->text($input, 'procurement_email_from');
        if ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Procurement sender email is not valid.');
        }

        $companyEmail = $this->text($input, 'company_email');
        if ($companyEmail !== '' && !filter_var($companyEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Company email is not valid.');
        }

        $deadlineDays = (int)$this->text($input, 'quotation_deadline_days', '15');
        if ($deadlineDays <= 0) {
            $deadlineDays = 15;
        }

        $smtpPort = (int)$this->text($input, 'smtp_port', '0');
        if ($smtpPort <= 0) {
            $smtpPort = 587;
        }

        $smtpPassInput = $this->text($input, 'smtp_pass');
        $existingRow = array();

        try {
            $this->ensureSettingsTable();
            $existingRow = $this->db->table('proc_company_settings')
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
        }

        $smtpPass = $smtpPassInput;
        if ($smtpPass === '' || $smtpPass === '********') {
            $smtpPass = trim((string)($existingRow['smtp_pass'] ?? ''));
            if ($smtpPass === '') {
                $smtpPass = $this->cfgValue('SMTPPass', '');
            }
        }
        $smtpPass = preg_replace('/\s+/', '', trim((string)$smtpPass));

        $smtpUser = $this->text($input, 'smtp_user');
        $fromEmail = $this->text($input, 'procurement_email_from');

        // Keep sender and SMTP username aligned (Gmail / most SMTP providers require this).
        if ($fromEmail === '' && $smtpUser !== '') {
            $fromEmail = $smtpUser;
        }
        if ($smtpUser === '' && $fromEmail !== '') {
            $smtpUser = $fromEmail;
        }
        if ($smtpUser !== '' && $fromEmail !== '' && strcasecmp($smtpUser, $fromEmail) !== 0) {
            $smtpUser = $fromEmail;
        }

        if ($smtpUser !== '' && !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'SMTP username must be a valid email address.');
        }

        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context is missing. Open Settings with a valid brand_id and try again.');
        }

        $data = $this->onlyColumns('proc_company_settings', array(
            'brand_id' => $brandId,
            'company_name' => $companyName,
            'legal_name' => $this->text($input, 'legal_name'),
            'company_email' => $companyEmail,
            'procurement_email_from' => $fromEmail,
            'procurement_email_from_name' => $this->text($input, 'procurement_email_from_name', $companyName),
            'smtp_host' => $this->text($input, 'smtp_host'),
            'smtp_port' => $smtpPort,
            'smtp_crypto' => strtolower($this->text($input, 'smtp_crypto', 'tls')),
            'smtp_user' => $smtpUser,
            'smtp_pass' => $smtpPass,
            'public_base_url' => $this->normalizePublicBaseUrl($this->text($input, 'public_base_url')),
            'default_currency_code' => strtoupper($this->text($input, 'default_currency_code', 'INR')),
            'quotation_deadline_days' => $deadlineDays,
            'finance_target_module' => $this->text($input, 'finance_target_module', 'finance'),
            'finance_approval_category' => $this->text($input, 'finance_approval_category', 'purchase_approval'),
            'rfq_terms_default' => $this->text($input, 'rfq_terms_default'),
            'email_footer_note' => $this->text($input, 'email_footer_note'),
            'no_attachment_policy' => $this->text($input, 'no_attachment_policy'),
            'notification_app_enabled' => $this->flag($input, 'notification_app_enabled', 0),
            'notification_email_enabled' => $this->flag($input, 'notification_email_enabled', 0),
            'notification_sound_enabled' => $this->flag($input, 'notification_sound_enabled', 0),
            'notify_rfq_sent' => $this->flag($input, 'notify_rfq_sent', 0),
            'notify_quotation_received' => $this->flag($input, 'notify_quotation_received', 0),
            'notify_finance_handoff' => $this->flag($input, 'notify_finance_handoff', 0),
            'notify_purchase_order_created' => $this->flag($input, 'notify_purchase_order_created', 0),
            'notify_inventory_incoming' => $this->flag($input, 'notify_inventory_incoming', 0),
            'notify_vendor_response' => $this->flag($input, 'notify_vendor_response', 0),
            'notify_finance_approval' => $this->flag($input, 'notify_finance_approval', 0),
            'notify_prn_received' => $this->flag($input, 'notify_prn_received', 0),
            'wf_delayed_delivery_enabled' => $this->flag($input, 'wf_delayed_delivery_enabled', 0),
            'wf_prn_dispute_enabled' => $this->flag($input, 'wf_prn_dispute_enabled', 0),
            'wf_advance_payment_enabled' => $this->flag($input, 'wf_advance_payment_enabled', 0),
            'wf_rfq_address_enabled' => $this->flag($input, 'wf_rfq_address_enabled', 0),
            'wf_new_file_storage_enabled' => $this->flag($input, 'wf_new_file_storage_enabled', 0),
            'status' => 'active',
            'updated_by_user_id' => $userId,
            'updated_at' => $now
        ));

        if (empty($data)) {
            return array('success' => false, 'message' => 'Settings table is not available.');
        }

        try {
            $existing = $existingRow;
            if (empty($existing)) {
                $existing = $this->db->table('proc_company_settings')
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
            }

            if (!empty($existing)) {
                $this->db->table('proc_company_settings')
                    ->where('brand_id', $brandId)
                    ->update($data);
            } else {
                $data['created_by_user_id'] = $userId;
                $data['created_at'] = $now;
                $this->db->table('proc_company_settings')->insert($this->onlyColumns('proc_company_settings', $data));
            }

            try {
                (new \App\Services\procurement\ProcurementBrandCapabilityResolver())->clearCache();
            } catch (\Throwable $e) {
            }

            $saved = $this->settings($brandId);
            $wantedAdvance = (int) $this->flag($input, 'wf_advance_payment_enabled', 0);
            $wantedDispute = (int) $this->flag($input, 'wf_prn_dispute_enabled', 0);
            if ((int) ($saved['wf_advance_payment_enabled'] ?? 0) !== $wantedAdvance
                || (int) ($saved['wf_prn_dispute_enabled'] ?? 0) !== $wantedDispute) {
                return array(
                    'success' => false,
                    'message' => 'Could not persist workflow toggles. Ensure proc_company_settings has wf_advance_payment_enabled and wf_prn_dispute_enabled columns, then save again.',
                    'data' => $saved,
                );
            }

            return array(
                'success' => true,
                'message' => 'Settings saved.',
                'data' => $saved
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to save settings: ' . $e->getMessage());
        }
    }

    public function publicBaseUrl($brandId)
    {
        $settings = $this->settings($brandId);
        return $this->normalizePublicBaseUrl(isset($settings['public_base_url']) ? $settings['public_base_url'] : '');
    }

    public function publicQuotationUrl($brandId, $token)
    {
        $token = trim((string)$token);
        return $this->publicBaseUrl($brandId) . '/procurement/quotation/public/' . rawurlencode($token);
    }

    public function emailIdentity($brandId)
    {
        $settings = $this->settings($brandId);
        $fromEmail = trim((string)(isset($settings['procurement_email_from']) ? $settings['procurement_email_from'] : ''));
        $fromName = trim((string)(isset($settings['procurement_email_from_name']) ? $settings['procurement_email_from_name'] : ''));

        if ($fromEmail === '') {
            $fromEmail = $this->cfgValue('fromEmail', '');
        }
        if ($fromName === '') {
            $fromName = trim((string)(isset($settings['company_name']) ? $settings['company_name'] : ''));
        }
        if ($fromName === '') {
            $fromName = $this->cfgValue('fromName', 'Procurement');
        }

        return array(
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'company_name' => isset($settings['company_name']) ? $settings['company_name'] : $fromName,
            'brand_id' => (int)$brandId
        );
    }

    private function smtpPick($settings, $key, $default)
    {
        $value = trim((string)(isset($settings[$key]) ? $settings[$key] : ''));
        return $value !== '' ? $value : trim((string)$default);
    }

    public function smtpCredentials($brandId)
    {
        $settings = $this->settings($brandId);

        try {
            $row = $this->db->table('proc_company_settings')
                ->where('brand_id', (int)$brandId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            $row = array();
        }

        if (empty($row)) {
            $row = array();
        }

        // If this brand never saved SMTP, reuse a sibling brand that has credentials
        // (common for Pro+Fin / Pro-only brands still using the same Gmail account).
        $needsFallback = trim((string)($row['smtp_host'] ?? '')) === ''
            || trim((string)($row['smtp_user'] ?? '')) === ''
            || trim((string)($row['smtp_pass'] ?? '')) === '';

        if ($needsFallback) {
            try {
                $donor = $this->db->query(
                    'SELECT * FROM proc_company_settings
                     WHERE brand_id <> ?
                       AND COALESCE(smtp_host, \'\') <> \'\'
                       AND COALESCE(smtp_user, \'\') <> \'\'
                       AND COALESCE(smtp_pass, \'\') <> \'\'
                     ORDER BY brand_id ASC
                     LIMIT 1',
                    array((int) $brandId)
                )->getRowArray();
                if (!empty($donor)) {
                    foreach (array('smtp_host', 'smtp_port', 'smtp_crypto', 'smtp_user', 'smtp_pass', 'procurement_email_from', 'procurement_email_from_name') as $field) {
                        if (trim((string)($row[$field] ?? '')) === '' && trim((string)($donor[$field] ?? '')) !== '') {
                            $row[$field] = $donor[$field];
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $defaults = $this->smtpConfigDefaults();
        $pass = preg_replace('/\s+/', '', trim((string)($row['smtp_pass'] ?? '')));
        if ($pass === '') {
            $pass = preg_replace('/\s+/', '', trim((string)$defaults['SMTPPass']));
        }

        $host = $this->smtpPick($row, 'smtp_host', $defaults['SMTPHost']);
        $user = $this->smtpPick($row, 'smtp_user', $defaults['SMTPUser']);

        // Gmail App Passwords are exactly 16 chars. Wrong length → copy a full sibling SMTP set
        // (host + user + pass together) so Brand 3 never mixes Brand-1 password with a local user.
        if ($this->looksLikeGmailHost($host) && strlen($pass) !== 16) {
            try {
                $donor = $this->db->query(
                    'SELECT smtp_host, smtp_user, smtp_pass, smtp_port, smtp_crypto, procurement_email_from
                     FROM proc_company_settings
                     WHERE brand_id <> ?
                       AND COALESCE(smtp_host, \'\') <> \'\'
                       AND COALESCE(smtp_user, \'\') <> \'\'
                       AND COALESCE(smtp_pass, \'\') <> \'\'
                     ORDER BY brand_id ASC
                     LIMIT 1',
                    array((int) $brandId)
                )->getRowArray();
                $candidate = preg_replace('/\s+/', '', trim((string)($donor['smtp_pass'] ?? '')));
                if (strlen($candidate) === 16) {
                    $pass = $candidate;
                    if (!empty($donor['smtp_host'])) {
                        $host = trim((string) $donor['smtp_host']);
                    }
                    if (!empty($donor['smtp_user'])) {
                        $user = trim((string) $donor['smtp_user']);
                    }
                    if (!empty($donor['smtp_port'])) {
                        $row['smtp_port'] = $donor['smtp_port'];
                    }
                    if (!empty($donor['smtp_crypto'])) {
                        $row['smtp_crypto'] = $donor['smtp_crypto'];
                    }
                    if (empty($row['procurement_email_from']) && !empty($donor['procurement_email_from'])) {
                        $row['procurement_email_from'] = $donor['procurement_email_from'];
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return array(
            'protocol' => strtolower(trim((string)($defaults['protocol']))),
            'SMTPHost' => $host,
            'SMTPUser' => $user,
            'SMTPPass' => $pass,
            'SMTPPort' => (int)$this->smtpPick($row, 'smtp_port', (string)$defaults['SMTPPort']) ?: (int)$defaults['SMTPPort'],
            'SMTPTimeout' => (int)($defaults['SMTPTimeout'] ?? 20),
            'SMTPKeepAlive' => (bool)($defaults['SMTPKeepAlive'] ?? false),
            'SMTPCrypto' => $this->smtpPick($row, 'smtp_crypto', $defaults['SMTPCrypto']),
            'mailType' => $defaults['mailType'] ?? 'html',
            'charset' => $defaults['charset'] ?? 'UTF-8',
            'wordWrap' => $defaults['wordWrap'] ?? true,
            'wrapChars' => $defaults['wrapChars'] ?? 76,
            'validate' => $defaults['validate'] ?? false,
            'priority' => $defaults['priority'] ?? 3,
            'CRLF' => $defaults['CRLF'] ?? "\r\n",
            'newline' => $defaults['newline'] ?? "\r\n",
            'BCCBatchMode' => $defaults['BCCBatchMode'] ?? false,
            'BCCBatchSize' => $defaults['BCCBatchSize'] ?? 200,
            'SMTPOptions' => $defaults['SMTPOptions'] ?? array()
        );
    }

    private function looksLikeGmailHost($host)
    {
        $host = strtolower(trim((string) $host));
        return $host === 'smtp.gmail.com' || substr($host, -10) === '.gmail.com';
    }

    private function healGmailAppPasswordIfNeeded($brandId, array $smtp)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0 || !$this->looksLikeGmailHost($smtp['SMTPHost'] ?? '')) {
            return;
        }

        $resolvedPass = preg_replace('/\s+/', '', trim((string)($smtp['SMTPPass'] ?? '')));
        if (strlen($resolvedPass) !== 16) {
            return;
        }

        try {
            $row = $this->db->table('proc_company_settings')
                ->select('smtp_host, smtp_user, smtp_pass')
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
            $storedPass = preg_replace('/\s+/', '', trim((string)($row['smtp_pass'] ?? '')));
            $storedUser = trim((string)($row['smtp_user'] ?? ''));
            $storedHost = trim((string)($row['smtp_host'] ?? ''));
            $resolvedUser = trim((string)($smtp['SMTPUser'] ?? ''));
            $resolvedHost = trim((string)($smtp['SMTPHost'] ?? ''));

            $update = array();
            if ($storedPass !== $resolvedPass) {
                $update['smtp_pass'] = $resolvedPass;
            }
            if ($resolvedUser !== '' && $storedUser !== $resolvedUser) {
                $update['smtp_user'] = $resolvedUser;
            }
            if ($resolvedHost !== '' && $storedHost !== $resolvedHost) {
                $update['smtp_host'] = $resolvedHost;
            }
            if (empty($update)) {
                return;
            }
            $update['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('proc_company_settings')
                ->where('brand_id', $brandId)
                ->update($update);
        } catch (\Throwable $e) {
        }
    }

    private function smtpConfigDefaults()
    {
        if (function_exists('config')) {
            $cfg = config('ProcurementEmail');
            if (is_object($cfg)) {
                return array(
                    'protocol' => $cfg->protocol ?? 'smtp',
                    'SMTPHost' => $cfg->SMTPHost ?? 'smtp.gmail.com',
                    'SMTPUser' => $cfg->SMTPUser ?? '',
                    'SMTPPass' => $cfg->SMTPPass ?? '',
                    'SMTPPort' => (int)($cfg->SMTPPort ?? 587),
                    'SMTPTimeout' => (int)($cfg->SMTPTimeout ?? 20),
                    'SMTPKeepAlive' => (bool)($cfg->SMTPKeepAlive ?? false),
                    'SMTPCrypto' => $cfg->SMTPCrypto ?? 'tls',
                    'mailType' => $cfg->mailType ?? 'html',
                    'charset' => $cfg->charset ?? 'UTF-8',
                    'wordWrap' => $cfg->wordWrap ?? true,
                    'wrapChars' => $cfg->wrapChars ?? 76,
                    'validate' => $cfg->validate ?? false,
                    'priority' => $cfg->priority ?? 3,
                    'CRLF' => $cfg->CRLF ?? "\r\n",
                    'newline' => $cfg->newline ?? "\r\n",
                    'BCCBatchMode' => $cfg->BCCBatchMode ?? false,
                    'BCCBatchSize' => $cfg->BCCBatchSize ?? 200,
                    'SMTPOptions' => isset($cfg->SMTPOptions) && is_array($cfg->SMTPOptions) ? $cfg->SMTPOptions : array(
                        'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true),
                    ),
                );
            }
        }

        return array(
            'protocol' => 'smtp',
            'SMTPHost' => 'smtp.gmail.com',
            'SMTPUser' => '',
            'SMTPPass' => '',
            'SMTPPort' => 587,
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => 'tls',
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'wrapChars' => 76,
            'validate' => false,
            'priority' => 3,
            'CRLF' => "\r\n",
            'newline' => "\r\n",
            'BCCBatchMode' => false,
            'BCCBatchSize' => 200,
            'SMTPOptions' => array(
                'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true),
            ),
        );
    }

    public function mailTransportConfig($brandId)
    {
        return $this->mailTransportConfigFromSmtp($this->smtpCredentials($brandId));
    }

    private function mailTransportConfigFromSmtp(array $smtp)
    {
        $config = array(
            'protocol' => $smtp['protocol'],
            'SMTPHost' => $smtp['SMTPHost'],
            'SMTPUser' => $smtp['SMTPUser'],
            'SMTPPass' => $smtp['SMTPPass'],
            'SMTPPort' => $smtp['SMTPPort'],
            'SMTPTimeout' => $smtp['SMTPTimeout'],
            'SMTPKeepAlive' => $smtp['SMTPKeepAlive'],
            'SMTPCrypto' => $smtp['SMTPCrypto'],
            'mailType' => $smtp['mailType'],
            'charset' => $smtp['charset'],
            'wordWrap' => $smtp['wordWrap'],
            'wrapChars' => $smtp['wrapChars'],
            'validate' => $smtp['validate'],
            'priority' => $smtp['priority'],
            'CRLF' => $smtp['CRLF'],
            'newline' => $smtp['newline']
        );

        if (isset($smtp['BCCBatchMode'])) {
            $config['BCCBatchMode'] = $smtp['BCCBatchMode'];
        }

        if (isset($smtp['BCCBatchSize'])) {
            $config['BCCBatchSize'] = $smtp['BCCBatchSize'];
        }

        if (!empty($smtp['SMTPOptions']) && is_array($smtp['SMTPOptions'])) {
            $config['SMTPOptions'] = $smtp['SMTPOptions'];
        }

        return $config;
    }

    public function resolvedMailIdentity($brandId, array $overrides = array())
    {
        $identity = $this->emailIdentity($brandId);
        $smtp = $this->smtpCredentials($brandId);

        if (!empty($overrides['procurement_email_from'])) {
            $identity['from_email'] = trim((string) $overrides['procurement_email_from']);
        }
        if (!empty($overrides['procurement_email_from_name'])) {
            $identity['from_name'] = trim((string) $overrides['procurement_email_from_name']);
        }
        if (!empty($overrides['smtp_user'])) {
            $smtp['SMTPUser'] = trim((string) $overrides['smtp_user']);
        }

        $smtpUser = strtolower(trim((string)$smtp['SMTPUser']));
        $desiredFrom = strtolower(trim((string)$identity['from_email']));
        $fromEmail = trim((string)$identity['from_email']);
        $replyTo = $fromEmail;
        $warning = '';

        if ($smtpUser !== '') {
            if ($fromEmail === '') {
                $fromEmail = trim((string)$smtp['SMTPUser']);
                $replyTo = $fromEmail;
            } elseif ($desiredFrom !== $smtpUser) {
                $fromEmail = trim((string)$smtp['SMTPUser']);
                $replyTo = trim((string)$identity['from_email']);
                $warning = 'Sender email does not match SMTP username. Mail is sent from ' . $fromEmail . '.';
            }
        }

        if ($fromEmail === '') {
            $fromEmail = $this->cfgValue('fromEmail', '');
            $replyTo = $fromEmail;
        }

        return array(
            'from_email' => $fromEmail,
            'from_name' => trim((string)$identity['from_name']),
            'reply_to_email' => $replyTo !== '' ? $replyTo : $fromEmail,
            'reply_to_name' => trim((string)$identity['from_name']),
            'identity_warning' => $warning
        );
    }

    public function mailPreflight($brandId)
    {
        $smtp = $this->smtpCredentials($brandId);
        $identity = $this->resolvedMailIdentity($brandId);
        $fromEmail = trim((string)$identity['from_email']);

        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Procurement sender email is not configured.');
        }

        if (strtolower((string)$smtp['protocol']) !== 'smtp') {
            return array('success' => true);
        }

        if (trim((string)$smtp['SMTPHost']) === '') {
            return array('success' => false, 'message' => 'SMTP host is missing. Configure it in Procurement settings or app/Config/ProcurementEmail.php.');
        }

        if ((int)$smtp['SMTPPort'] <= 0) {
            return array('success' => false, 'message' => 'SMTP port is missing.');
        }

        if (trim((string)$smtp['SMTPUser']) === '' || trim((string)$smtp['SMTPPass']) === '') {
            return array('success' => false, 'message' => 'SMTP username and password are required.');
        }

        return array('success' => true);
    }

    private function mailPreflightFromSmtp(array $smtp, array $identity)
    {
        $fromEmail = trim((string) ($identity['from_email'] ?? ''));

        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Procurement sender email is not configured.');
        }

        if (strtolower((string) ($smtp['protocol'] ?? 'smtp')) !== 'smtp') {
            return array('success' => true);
        }

        if (trim((string) ($smtp['SMTPHost'] ?? '')) === '') {
            return array('success' => false, 'message' => 'SMTP host is missing. Configure it in Procurement settings or app/Config/ProcurementEmail.php.');
        }

        if ((int) ($smtp['SMTPPort'] ?? 0) <= 0) {
            return array('success' => false, 'message' => 'SMTP port is missing.');
        }

        if (trim((string) ($smtp['SMTPUser'] ?? '')) === '' || trim((string) ($smtp['SMTPPass'] ?? '')) === '') {
            return array('success' => false, 'message' => 'SMTP username and password are required.');
        }

        return array('success' => true);
    }

    public function friendlySmtpError($debug)
    {
        $text = strtolower(trim(strip_tags((string) $debug)));
        $text = trim(preg_replace('/\s+/', ' ', $text));

        if ($text === '') {
            return 'Email could not be sent. Check SMTP host, port, username, and password in Procurement Settings.';
        }

        if (strpos($text, 'authenticate') !== false || strpos($text, 'authentication') !== false || strpos($text, 'password') !== false) {
            return 'SMTP authentication failed. For Gmail, use an App Password (not your normal Gmail password), enable 2-Step Verification, and make sure Sender Email matches SMTP Username.';
        }

        if (strpos($text, 'connection') !== false || strpos($text, 'connect()') !== false) {
            return 'Could not connect to the SMTP server. Check SMTP host, port, and encryption (tls/ssl).';
        }

        if (strlen($text) > 240) {
            return substr($text, 0, 240) . '...';
        }

        return $text;
    }

    public function sendTestEmail($brandId, $toEmail, array $overrides = array())
    {
        $brandId = (int) $brandId;
        $toEmail = trim((string) $toEmail);

        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context is missing.');
        }

        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a valid test recipient email address.');
        }

        if (!empty($overrides)) {
            $smtp = $this->smtpCredentials($brandId);
            $map = array(
                'smtp_host' => 'SMTPHost',
                'smtp_user' => 'SMTPUser',
                'smtp_pass' => 'SMTPPass',
                'smtp_port' => 'SMTPPort',
                'smtp_crypto' => 'SMTPCrypto',
            );

            foreach ($map as $inputKey => $smtpKey) {
                if (!array_key_exists($inputKey, $overrides)) {
                    continue;
                }

                $value = trim((string) $overrides[$inputKey]);
                if ($value === '') {
                    continue;
                }

                if ($smtpKey === 'SMTPPort') {
                    $smtp[$smtpKey] = (int) $value;
                } else {
                    $smtp[$smtpKey] = $value;
                }
            }

            $preflight = $this->mailPreflightFromSmtp($smtp, $this->resolvedMailIdentity($brandId, $overrides));
        } else {
            $preflight = $this->mailPreflight($brandId);
            $smtp = $this->smtpCredentials($brandId);
        }

        if (empty($preflight['success'])) {
            return array(
                'success' => false,
                'message' => isset($preflight['message']) ? $preflight['message'] : 'Email configuration is incomplete.'
            );
        }

        try {
            $identity = $this->resolvedMailIdentity($brandId, $overrides);
            $sent = $this->dispatchMail($brandId, $toEmail, 'Procurement SMTP test', 
                '<p>This is a test email from the Procurement module.</p>' .
                '<p>If you received this message, SMTP settings are working.</p>',
                'This is a test email from the Procurement module.',
                $smtp,
                $identity
            );

            if (empty($sent['success'])) {
                return $sent;
            }

            $saved = $this->persistSmtpOverridesAfterTest($brandId, $overrides);

            return array(
                'success' => true,
                'message' => $saved
                    ? 'Test email sent and SMTP credentials saved for RFQ/PO emails.'
                    : 'Test email sent to ' . $toEmail . '. Save settings so RFQ emails use the same SMTP password.',
                'smtp_saved' => $saved
            );
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $this->friendlySmtpError($e->getMessage())
            );
        }
    }

    public function dispatchMail($brandId, $toEmail, $subject, $html, $altText = '', array $smtp = null, array $identity = null, array $ccEmails = array(), array $attachments = array())
    {
        $brandId = (int) $brandId;
        $toEmail = trim((string) $toEmail);

        if ($smtp === null) {
            $smtp = $this->smtpCredentials($brandId);
            $this->healGmailAppPasswordIfNeeded($brandId, $smtp);
        }

        if ($identity === null) {
            $identity = $this->resolvedMailIdentity($brandId);
        }

        $preflight = $this->mailPreflightFromSmtp($smtp, $identity);
        if (empty($preflight['success'])) {
            return array(
                'success' => false,
                'message' => isset($preflight['message']) ? $preflight['message'] : 'Email configuration is incomplete.'
            );
        }

        $email = \Config\Services::email(null, false);
        $email->initialize($this->mailTransportConfigFromSmtp($smtp));
        $email->clear(true);
        $email->setFrom($identity['from_email'], $identity['from_name']);
        $email->setReplyTo($identity['reply_to_email'], $identity['reply_to_name']);
        $email->setTo($toEmail);

        $ccClean = array();
        foreach ($ccEmails as $cc) {
            $cc = strtolower(trim((string) $cc));
            if ($cc === '' || !filter_var($cc, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (strcasecmp($cc, $toEmail) === 0) {
                continue;
            }
            $ccClean[$cc] = $cc;
        }
        if (!empty($ccClean) && method_exists($email, 'setCC')) {
            $email->setCC(array_values($ccClean));
        }

        $email->setSubject((string) $subject);
        $email->setMailType('html');
        $email->setMessage((string) $html);

        if ($altText !== '' && method_exists($email, 'setAltMessage')) {
            $email->setAltMessage((string) $altText);
        }

        $attached = 0;
        foreach ($attachments as $path) {
            $path = (string) $path;
            if ($path === '' || !is_file($path) || !method_exists($email, 'attach')) {
                continue;
            }
            // Prefer short basename so AMPPS paths with spaces still attach cleanly.
            $email->attach($path, 'attachment', basename($path));
            $attached++;
        }

        if (!$email->send(false)) {
            $debug = (string) $email->printDebugger(array('headers', 'subject'));
            // Attachment paths under "Program Files" can break SMTP; retry HTML-only once.
            if ($attached > 0) {
                $email->clear(true);
                $email->setFrom($identity['from_email'], $identity['from_name']);
                $email->setReplyTo($identity['reply_to_email'], $identity['reply_to_name']);
                $email->setTo($toEmail);
                if (!empty($ccClean) && method_exists($email, 'setCC')) {
                    $email->setCC(array_values($ccClean));
                }
                $email->setSubject((string) $subject);
                $email->setMailType('html');
                $email->setMessage((string) $html);
                if ($altText !== '' && method_exists($email, 'setAltMessage')) {
                    $email->setAltMessage((string) $altText);
                }
                if ($email->send(false)) {
                    $email->clear(true);
                    $message = 'Email sent (without attachment).';
                    if (!empty($identity['identity_warning'])) {
                        $message .= ' ' . $identity['identity_warning'];
                    }
                    return array(
                        'success' => true,
                        'message' => $message,
                        'data' => array(
                            'recipient' => $toEmail,
                            'cc' => array_values($ccClean),
                            'from_email' => (string) ($identity['from_email'] ?? ''),
                            'from_name' => (string) ($identity['from_name'] ?? ''),
                            'attachment_skipped' => true,
                        ),
                    );
                }
            }
            return array(
                'success' => false,
                'message' => $this->friendlySmtpError($debug)
            );
        }

        $email->clear(true);

        $message = 'Email sent.';
        if (!empty($identity['identity_warning'])) {
            $message .= ' ' . $identity['identity_warning'];
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'recipient' => $toEmail,
                'cc' => array_values($ccClean),
                'from_email' => (string) ($identity['from_email'] ?? ''),
                'from_name' => (string) ($identity['from_name'] ?? ''),
            ),
        );
    }

    private function persistSmtpOverridesAfterTest($brandId, array $overrides)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0 || empty($overrides)) {
            return false;
        }

        $map = array(
            'procurement_email_from',
            'procurement_email_from_name',
            'smtp_host',
            'smtp_port',
            'smtp_crypto',
            'smtp_user',
            'smtp_pass',
        );

        $update = array();
        foreach ($map as $field) {
            if (!array_key_exists($field, $overrides)) {
                continue;
            }

            $value = trim((string) $overrides[$field]);
            if ($value === '') {
                continue;
            }

            if ($field === 'smtp_port') {
                $update[$field] = (int) $value;
            } elseif ($field === 'smtp_pass') {
                $update[$field] = preg_replace('/\s+/', '', $value);
            } else {
                $update[$field] = $value;
            }
        }

        if (empty($update)) {
            return false;
        }

        try {
            $this->ensureSettingsTable();
            $update['updated_at'] = date('Y-m-d H:i:s');
            $exists = $this->db->table('proc_company_settings')
                ->where('brand_id', $brandId)
                ->countAllResults();

            if ($exists > 0) {
                $this->db->table('proc_company_settings')
                    ->where('brand_id', $brandId)
                    ->update($update);
            } else {
                $update['brand_id'] = $brandId;
                $update['created_at'] = $update['updated_at'];
                $this->db->table('proc_company_settings')->insert($update);
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function financeConfig($brandId)
    {
        $settings = $this->settings($brandId);

        return array(
            'company_name' => isset($settings['company_name']) ? $settings['company_name'] : 'Procurement',
            'brand_id' => (int)$brandId,
            'currency_code' => isset($settings['default_currency_code']) ? $settings['default_currency_code'] : 'INR',
            'target_module' => isset($settings['finance_target_module']) ? $settings['finance_target_module'] : 'finance',
            'approval_category' => isset($settings['finance_approval_category']) ? $settings['finance_approval_category'] : 'purchase_approval',
            'submission_policy' => isset($settings['no_attachment_policy']) ? $settings['no_attachment_policy'] : ''
        );
    }

    public function notificationEnabled($brandId, $eventKey)
    {
        $settings = $this->settings((int)$brandId);
        $eventKey = trim((string)$eventKey);

        if ((int)($settings['notification_app_enabled'] ?? 1) !== 1) {
            return false;
        }

        $map = array(
            'inventory_incoming' => 'notify_inventory_incoming',
            'quotation_received' => 'notify_quotation_received',
            'vendor_response' => 'notify_vendor_response',
            'finance_approval' => 'notify_finance_approval',
            'finance_handoff' => 'notify_finance_handoff',
            'prn_received' => 'notify_prn_received',
            'prn_dispatched' => 'notify_prn_received',
            'prn_vendor_received' => 'notify_prn_received',
            'prn_credit_note_uploaded' => 'notify_prn_received',
            'prn_credit_note_verified' => 'notify_prn_received',
            'prn_replacement_ack' => 'notify_prn_received',
            'prn_replacement_dispatch' => 'notify_prn_received',
            'prn_replacement_received' => 'notify_prn_received',
            'prn_sent_back' => 'notify_prn_received',
            'rfq_sent' => 'notify_rfq_sent',
            'purchase_order_created' => 'notify_purchase_order_created'
        );

        if (!isset($map[$eventKey])) {
            return true;
        }

        return (int)($settings[$map[$eventKey]] ?? 1) === 1;
    }

    public function notify($brandId, $eventKey, $title, $message, array $options = array())
    {
        if (!$this->notificationEnabled((int)$brandId, (string)$eventKey)) {
            return 0;
        }

        try {
            $model = new ProcurementNotificationModel();
            return $model->record((int)$brandId, (string)$eventKey, (string)$title, (string)$message, $options);
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

<?php

namespace App\Models\finance;

/**
 * FinanceSettingsModel
 * Dynamic DB model for Finance Settings / Preferences.
 * PHP 7.4.33 compatible.
 */
class FinanceSettingsModel extends FinanceBaseModel
{
    private function defaultSettings()
    {
        return array(
            'appearance' => 'light',
            'accent_color' => 'slate',
            'ui_density' => 'comfortable',
            'ui_radius' => 'soft',
            'ui_motion' => 'full',
            'ui_header' => 'solid',
            'ui_contrast' => 'standard',
            'language' => 'English (India)',
            'timezone' => 'Asia/Kolkata',
            'date_format' => '25 May 2026',
            'currency' => 'INR - Indian Rupee',
            'currency_label' => 'INR - Indian Rupee',
            'base_currency' => 'INR',
            'financial_year_start' => 'April',
            'posting_mode' => 'Approval first',
            'all_notifications' => 1,
            'email_notifications' => 1,
            'system_notifications' => 1,
            'weekly_reports' => 1,
            'voucher_approval_alerts' => 1,
            'trial_balance_mismatch_alert' => 1,
            'tax_due_reminders' => 1,
            'payroll_payment_pending_alert' => 1,
            'business' => $this->defaultBusiness(),
        );
    }

    public function defaultBusiness()
    {
        return array(
            'transaction' => array(
                'invoice_no' => 1,
                'add_time' => 0,
                'cash_sale_default' => 0,
                'billing_name' => 0,
                'customer_po' => 0,
                'inclusive_tax' => 1,
                'display_purchase_price' => 1,
                'last_5_sale_price' => 0,
                'last_5_purchase_price' => 0,
                'free_item_qty' => 0,
                'count_column' => 0,
                'txn_wise_tax' => 0,
                'txn_wise_discount' => 0,
                'round_off' => 1,
                'round_nearest' => '1',
                'round_to' => '1',
                'eway_bill' => 0,
                'quick_entry' => 0,
                'hide_invoice_preview' => 0,
                'repeat_invoices' => 0,
                'barcode_edit' => 0,
                'discount_during_payments' => 0,
                'link_payments' => 0,
                'due_dates' => 0,
                'billing_type' => 'full',
                'firm' => '',
                'prefix_sale' => 'None',
                'prefix_sale_order' => 'None',
                'prefix_estimate' => 'None',
                'prefix_delivery' => 'None',
                'prefix_credit_note' => 'None',
                'prefix_purchase_order' => 'None',
                'prefix_proforma' => 'None',
                'prefix_payment_in' => 'None',
            ),
            'message' => array(
                'channel' => 'app',
                'send_to_party' => 1,
                'send_update' => 0,
                'copy_to_self' => 0,
                'auto_share_network' => 0,
                'include_balance' => 0,
                'web_invoice_link' => 1,
                'payment_link' => 0,
                'auto_sales' => 1,
                'auto_purchase' => 1,
                'auto_sales_return' => 1,
                'auto_purchase_return' => 1,
                'auto_payment_in' => 1,
                'auto_payment_out' => 1,
                'auto_sale_order' => 1,
                'auto_purchase_order' => 0,
                'auto_estimate' => 0,
                'auto_proforma' => 0,
                'auto_delivery' => 0,
                'auto_cancelled' => 1,
                'txn_type' => 'sales',
                'body' => "Thanks for your purchase with us!!\nPurchase Details:\n\nInvoice Amount: {amount}\nReceived: {received}\nBalance: {balance}\nTotal Balance: {total_balance}",
                'footer' => '',
            ),
            'party' => array(
                'grouping' => 0,
                'shipping_address' => 0,
                'manage_status' => 0,
                'payment_reminder' => 1,
                'reminder_days' => 1,
                'extra1' => 0,
                'extra1_label' => 'Additional Field 1',
                'extra1_print' => 0,
                'extra2' => 0,
                'extra2_label' => 'Additional Field 2',
                'extra2_print' => 0,
                'extra3' => 0,
                'extra3_label' => 'Additional Field 3',
                'extra3_print' => 0,
                'extra4' => 0,
                'extra4_label' => 'Additional Field 4',
                'extra4_print' => 0,
                'loyalty' => 0,
            ),
            'item' => array(
                'enable_item' => 1,
                'sell_type' => 'product_service',
                'barcode' => 0,
                'stock' => 1,
                'manufacturing' => 0,
                'low_stock_dialog' => 1,
                'items_unit' => 1,
                'default_unit' => 0,
                'category' => 1,
                'party_wise_rate' => 0,
                'description' => 0,
                'item_wise_tax' => 1,
                'item_wise_discount' => 1,
                'update_sale_price' => 0,
                'mrp' => 0,
                'mrp_label' => 'MRP',
                'tax_on_mrp' => 0,
                'serial' => 0,
                'serial_label' => 'Serial No.',
                'batch' => 0,
                'batch_label' => 'Batch No.',
                'exp_date' => 0,
                'mfg_date' => 0,
                'model_no' => 0,
                'size' => 0,
            ),
        );
    }

    public function normalizeBusiness($input)
    {
        $defaults = $this->defaultBusiness();
        $input = is_array($input) ? $input : array();
        foreach ($defaults as $group => $fields) {
            $incoming = isset($input[$group]) && is_array($input[$group]) ? $input[$group] : array();
            foreach ($fields as $key => $default) {
                if (!array_key_exists($key, $incoming)) {
                    continue;
                }
                $value = $incoming[$key];
                if (is_int($default) && ($default === 0 || $default === 1)) {
                    $defaults[$group][$key] = $this->toFlag($value);
                } else {
                    $defaults[$group][$key] = is_scalar($value) ? trim((string) $value) : $default;
                }
            }
        }
        if (!in_array((string) $defaults['transaction']['billing_type'], array('lite', 'full'), true)) {
            $defaults['transaction']['billing_type'] = 'full';
        }
        if (!in_array((string) $defaults['message']['channel'], array('app', 'whatsapp'), true)) {
            $defaults['message']['channel'] = 'app';
        }
        if (!in_array((string) $defaults['item']['sell_type'], array('product', 'service', 'product_service'), true)) {
            $defaults['item']['sell_type'] = 'product_service';
        }
        $days = (int) $defaults['party']['reminder_days'];
        $defaults['party']['reminder_days'] = $days > 0 ? $days : 1;
        return $defaults;
    }

    private function toFlag($value)
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        $value = strtolower(trim((string) $value));
        if ($value === '' || $value === '0' || $value === 'false' || $value === 'off' || $value === 'no') {
            return 0;
        }
        return 1;
    }

    private function options()
    {
        return array(
            'language' => array('English (India)', 'English (US)', 'Hindi', 'Telugu', 'Tamil'),
            'timezone' => array('Asia/Kolkata', 'Asia/Dubai', 'Europe/London', 'America/New_York', 'UTC'),
            'date_format' => array('25 May 2026', 'May 25, 2026', '25/05/2026', '2026-05-25'),
            'currency' => array('INR - Indian Rupee', 'USD - US Dollar', 'AED - UAE Dirham', 'GBP - British Pound'),
            'financial_year_start' => array('April', 'January', 'July', 'October'),
            'posting_mode' => array('Approval first', 'Direct posting', 'Draft then approve'),
        );
    }

    private function notificationDefinitions()
    {
        return array(
            array('key' => 'all_notifications', 'aliases' => array('allNotifications'), 'title' => 'All Notifications', 'description' => 'Master switch for all finance notifications and alert reminders.', 'icon' => 'bell-ring', 'type' => 'notification', 'sort_order' => 1),
            array('key' => 'email_notifications', 'aliases' => array('emailNotifications'), 'title' => 'Email Notifications', 'description' => 'Approval summaries, voucher alerts and finance reports by email.', 'icon' => 'mail', 'type' => 'notification', 'sort_order' => 2),
            array('key' => 'system_notifications', 'aliases' => array('systemNotifications'), 'title' => 'System Notifications', 'description' => 'In-app alerts and topbar bell updates.', 'icon' => 'monitor-dot', 'type' => 'notification', 'sort_order' => 3),
            array('key' => 'weekly_reports', 'aliases' => array('weeklyReports'), 'title' => 'Weekly Reports', 'description' => 'Automated weekly finance digest.', 'icon' => 'calendar-days', 'type' => 'notification', 'sort_order' => 4),
            array('key' => 'voucher_approval_alerts', 'aliases' => array('voucherApprovalAlerts'), 'title' => 'Voucher Approval Alerts', 'description' => 'Notify finance users when vouchers need approval or posting attention.', 'icon' => 'clipboard-check', 'type' => 'alert', 'rule_type' => 'approval', 'priority' => 'medium', 'sort_order' => 5),
            array('key' => 'trial_balance_mismatch_alert', 'aliases' => array('trialBalanceMismatchAlert'), 'title' => 'Trial Balance Mismatch', 'description' => 'Notify when debit and credit totals do not match.', 'icon' => 'scale', 'type' => 'alert', 'rule_type' => 'posting', 'priority' => 'high', 'sort_order' => 6),
            array('key' => 'tax_due_reminders', 'aliases' => array('taxDueReminders'), 'title' => 'Tax Due Reminders', 'description' => 'Remind finance before GST, TDS/TCS and tax payment due dates.', 'icon' => 'receipt-text', 'type' => 'alert', 'rule_type' => 'tax', 'priority' => 'medium', 'sort_order' => 7),
            array('key' => 'payroll_payment_pending_alert', 'aliases' => array('payrollPaymentPendingAlert'), 'title' => 'Payroll Payment Pending', 'description' => 'Notify when salary disbursement or payroll journal posting is pending.', 'icon' => 'wallet-cards', 'type' => 'alert', 'rule_type' => 'payroll', 'priority' => 'high', 'sort_order' => 8),
        );
    }

    public function getPageData($companyId, $userId, array $filters)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $filters = $this->normaliseFilters($filters);
        $this->ensureSettingsInfrastructure($companyId, $userId);

        return array(
            'company_id' => $companyId,
            'companies' => $this->getCompanies(),
            'settings' => $this->getSettings($companyId),
            'options' => $this->options(),
            'notification_cards' => $this->getNotificationCards($companyId),
            'alert_rules' => $this->getAlertRules($companyId),
            'kpis' => $this->getKpis($companyId),
            'detail' => $this->getDetail($companyId, (string) $filters['detail_key'], $filters),
            'charts' => $this->getCharts($companyId, $filters),
            'period' => $filters,
            'last_saved_by' => $this->getLastSavedBy($companyId),
        );
    }

    public function saveSettings($companyId, $userId, array $payload)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $db = $this->financeDb();
        $this->ensureSettingsInfrastructure($companyId, $userId);

        $defaults = $this->defaultSettings();
        $currentSettings = $this->getSettings($companyId);
        $currency = $this->pickText($payload, 'currency', $defaults['currency']);
        $baseCurrency = $this->currencyCode($currency);

        $data = array(
            'company_id' => $companyId,
            'user_id' => 0,
            'appearance' => $this->normaliseAppearance($this->pickText($payload, 'appearance', $defaults['appearance'])),
            'accent_color' => $this->normaliseChoice($this->pickText($payload, 'accent_color', $defaults['accent_color']), array('slate','teal','cyan','blue','indigo','purple','green','lime','orange','brown','gray','yellow','red','black'), 'slate'),
            'ui_density' => $this->normaliseChoice($this->pickText($payload, 'ui_density', $defaults['ui_density']), array('compact','comfortable','spacious'), 'comfortable'),
            'ui_radius' => $this->normaliseChoice($this->pickText($payload, 'ui_radius', $defaults['ui_radius']), array('sharp','soft','round'), 'soft'),
            'ui_motion' => $this->normaliseChoice($this->pickText($payload, 'ui_motion', $defaults['ui_motion']), array('full','reduced'), 'full'),
            'ui_header' => $this->normaliseChoice($this->pickText($payload, 'ui_header', $defaults['ui_header']), array('solid','glass'), 'solid'),
            'ui_contrast' => $this->normaliseChoice($this->pickText($payload, 'ui_contrast', $defaults['ui_contrast']), array('standard','high'), 'standard'),
            'language' => $this->pickText($payload, 'language', $defaults['language']),
            'timezone' => $this->pickText($payload, 'timezone', $defaults['timezone']),
            'date_format' => $this->pickText($payload, 'date_format', $defaults['date_format']),
            'currency' => $currency,
            'currency_label' => $currency,
            'base_currency' => $baseCurrency,
            'financial_year_start' => $this->pickText($payload, 'financial_year_start', $defaults['financial_year_start']),
            'posting_mode' => $this->pickText($payload, 'posting_mode', $defaults['posting_mode']),
            'all_notifications' => $this->boolVal($payload, 'all_notifications', $defaults['all_notifications']),
            'email_notifications' => $this->boolVal($payload, 'email_notifications', $defaults['email_notifications']),
            'system_notifications' => $this->boolVal($payload, 'system_notifications', $defaults['system_notifications']),
            'weekly_reports' => $this->boolVal($payload, 'weekly_reports', $defaults['weekly_reports']),
            'voucher_approval_alerts' => $this->boolVal($payload, 'voucher_approval_alerts', $defaults['voucher_approval_alerts']),
            'trial_balance_mismatch_alert' => $this->boolVal($payload, 'trial_balance_mismatch_alert', $defaults['trial_balance_mismatch_alert']),
            'tax_due_reminders' => $this->boolVal($payload, 'tax_due_reminders', $defaults['tax_due_reminders']),
            'payroll_payment_pending_alert' => $this->boolVal($payload, 'payroll_payment_pending_alert', $defaults['payroll_payment_pending_alert']),
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
            'deleted_at' => null,
            'business_json' => json_encode($this->normalizeBusiness(
                isset($payload['business']) && is_array($payload['business'])
                    ? $payload['business']
                    : (isset($currentSettings['business']) && is_array($currentSettings['business']) ? $currentSettings['business'] : array())
            )),
        );

        if ((int) $data['all_notifications'] === 0) {
            foreach ($this->notificationDefinitions() as $definition) {
                if ((string) $definition['key'] !== 'all_notifications') {
                    $data[$definition['key']] = 0;
                }
            }
        } else {
            $allChildrenOn = true;
            foreach ($this->notificationDefinitions() as $definition) {
                if ((string) $definition['key'] !== 'all_notifications' && empty($data[$definition['key']])) {
                    $allChildrenOn = false;
                    break;
                }
            }
            $data['all_notifications'] = $allChildrenOn ? 1 : 0;
        }

        $saveData = $this->filterExistingFields($db, 'finance_settings_preferences', $data);

        $existing = $db->table('finance_settings_preferences')
            ->where('company_id', $companyId)
            ->where('user_id', 0)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (is_array($existing)) {
            $db->table('finance_settings_preferences')->where('id', (int) $existing['id'])->update($saveData);
            $recordId = (int) $existing['id'];
        } else {
            $insertData = $saveData;
            if ($db->fieldExists('created_by', 'finance_settings_preferences')) {
                $insertData['created_by'] = $userId > 0 ? $userId : null;
            }
            if ($db->fieldExists('created_at', 'finance_settings_preferences')) {
                $insertData['created_at'] = date('Y-m-d H:i:s');
            }
            $db->table('finance_settings_preferences')->insert($insertData);
            $recordId = (int) $db->insertID();
        }

        $this->saveNotificationRows($companyId, $userId, $data);
        $this->saveAlertRules($companyId, $userId, $data);
        $this->syncCompanyPreferences($companyId, $data);
        $this->writeChangeLog($companyId, $userId, 'save', $recordId, 'Settings saved from Preferences page.');

        return array('success' => true, 'id' => $recordId, 'message' => 'Settings saved.');
    }

    public function resetSettings($companyId, $userId)
    {
        $defaults = $this->defaultSettings();
        $result = $this->saveSettings($companyId, $userId, $defaults);
        $this->writeChangeLog((int) $companyId, (int) $userId, 'reset', (int) ($result['id'] ?? 0), 'Settings reset to default values.');
        return $result;
    }

    public function getShellSettings($companyId)
    {
        $companyId = (int) $companyId;
        $this->ensureSettingsInfrastructure($companyId, 0);
        return $this->getSettings($companyId);
    }

    private function getSettings($companyId)
    {
        $db = $this->financeDb();
        $settings = $this->defaultSettings();

        if (!$db->tableExists('finance_settings_preferences')) {
            return $settings;
        }

        $row = $db->table('finance_settings_preferences')
            ->where('company_id', (int) $companyId)
            ->where('user_id', 0)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (is_array($row)) {
            foreach ($settings as $key => $value) {
                if (array_key_exists($key, $row)) {
                    $settings[$key] = $row[$key];
                }
            }
            if (!array_key_exists('currency', $row) && array_key_exists('currency_label', $row)) {
                $settings['currency'] = (string) $row['currency_label'];
            }
            if (array_key_exists('base_currency', $row)) {
                $settings['base_currency'] = (string) $row['base_currency'];
            } else {
                $settings['base_currency'] = $this->currencyCode((string) $settings['currency']);
            }
            $settings['id'] = (int) ($row['id'] ?? 0);
            $settings['updated_at'] = (string) ($row['updated_at'] ?? '');
            $decodedBusiness = array();
            if (!empty($row['business_json'])) {
                $parsed = json_decode((string) $row['business_json'], true);
                $decodedBusiness = is_array($parsed) ? $parsed : array();
            }
            $settings['business'] = $this->normalizeBusiness($decodedBusiness);
        } else {
            $settings['business'] = $this->defaultBusiness();
        }

        $notificationValues = $this->readNotificationValues((int) $companyId);
        foreach ($notificationValues as $key => $value) {
            $settings[$key] = (int) $value;
        }

        return $settings;
    }

    private function getCompanies()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return array();
        }
        return $db->table('finance_companies')
            ->select('id, company_name, company_code, base_currency, financial_year_start, status')
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function getNotificationCards($companyId)
    {
        $settings = $this->getSettings((int) $companyId);
        $cards = array();
        foreach ($this->notificationDefinitions() as $definition) {
            $key = (string) $definition['key'];
            $cards[] = array(
                'key' => $key,
                'title' => (string) $definition['title'],
                'description' => (string) $definition['description'],
                'icon' => (string) $definition['icon'],
                'type' => (string) $definition['type'],
                'enabled' => !empty($settings[$key]) ? 1 : 0,
                'sort_order' => (int) $definition['sort_order'],
            );
        }
        return $cards;
    }

    private function getAlertRules($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_alert_rules')) {
            return array();
        }
        $rows = $db->table('finance_settings_alert_rules')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $normalised = array();
        foreach ($rows as $row) {
            $normalised[] = $this->normaliseAlertRow($row);
        }
        return $normalised;
    }

    private function getKpis($companyId)
    {
        $db = $this->financeDb();
        $settings = $this->getSettings((int) $companyId);
        $alerts = $this->getAlertRules((int) $companyId);
        $enabledNotifications = 0;
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['key'] !== 'all_notifications' && !empty($settings[$definition['key']])) {
                $enabledNotifications++;
            }
        }
        $enabledAlerts = 0;
        foreach ($alerts as $alert) {
            if (!empty($alert['is_enabled'])) {
                $enabledAlerts++;
            }
        }
        $companyCount = 0;
        if ($db->tableExists('finance_companies')) {
            $companyCount = (int) $db->table('finance_companies')->where('status', 'active')->countAllResults();
        }
        $logCount = 0;
        if ($db->tableExists('finance_settings_change_logs')) {
            $logCount = (int) $db->table('finance_settings_change_logs')->where('company_id', (int) $companyId)->countAllResults();
        }

        return array(
            array('key' => 'companies', 'label' => 'Companies', 'value' => $companyCount, 'type' => 'number', 'icon' => 'building-2', 'color' => 'blue', 'note' => 'Active companies'),
            array('key' => 'preferences', 'label' => 'Settings Saved', 'value' => !empty($settings['id']) ? 1 : 0, 'type' => 'number', 'icon' => 'sliders-horizontal', 'color' => 'green', 'note' => 'Company preference row'),
            array('key' => 'notifications', 'label' => 'Notifications On', 'value' => $enabledNotifications, 'type' => 'number', 'icon' => 'bell', 'color' => $enabledNotifications ? 'green' : 'orange', 'note' => 'Active toggles'),
            array('key' => 'alert_rules', 'label' => 'Alert Rules', 'value' => count($alerts), 'type' => 'number', 'icon' => 'shield-alert', 'color' => 'purple', 'note' => 'Configured rules'),
            array('key' => 'enabled_alerts', 'label' => 'Enabled Alerts', 'value' => $enabledAlerts, 'type' => 'number', 'icon' => 'check-circle-2', 'color' => $enabledAlerts ? 'green' : 'orange', 'note' => 'Currently active'),
            array('key' => 'activity', 'label' => 'Change Logs', 'value' => $logCount, 'type' => 'number', 'icon' => 'history', 'color' => 'blue', 'note' => 'Saved/reset actions'),
        );
    }

    private function getCharts($companyId, array $filters)
    {
        $settings = $this->getSettings((int) $companyId);
        $alerts = $this->getAlertRules((int) $companyId);
        $notificationOn = 0;
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['key'] !== 'all_notifications' && (string) $definition['type'] === 'notification' && !empty($settings[$definition['key']])) {
                $notificationOn++;
            }
        }
        $notificationOff = 3 - $notificationOn;

        $severity = array('low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0);
        foreach ($alerts as $alert) {
            $key = strtolower((string) ($alert['severity'] ?? 'medium'));
            if (!isset($severity[$key])) {
                $severity[$key] = 0;
            }
            $severity[$key]++;
        }

        return array(
            'notification_mix' => array(
                array('label' => 'On', 'value' => $notificationOn),
                array('label' => 'Off', 'value' => max(0, $notificationOff)),
            ),
            'alert_health' => array(
                array('label' => 'Low', 'value' => $severity['low']),
                array('label' => 'Medium', 'value' => $severity['medium']),
                array('label' => 'High', 'value' => $severity['high']),
                array('label' => 'Critical', 'value' => $severity['critical']),
            ),
            'activity_summary' => $this->getActivitySummary((int) $companyId, $filters),
        );
    }

    private function getActivitySummary($companyId, array $filters)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_change_logs')) {
            return array();
        }
        $builder = $db->table('finance_settings_change_logs')
            ->select('action_key AS label, COUNT(*) AS value')
            ->where('company_id', (int) $companyId)
            ->groupBy('action_key');
        $this->applyDateFilter($builder, 'created_at', $filters);
        return $builder->get()->getResultArray();
    }

    private function getDetail($companyId, $detailKey, array $filters)
    {
        $detailKey = trim((string) $detailKey);
        if ($detailKey === '') {
            return array('visible' => false, 'title' => '', 'columns' => array(), 'rows' => array());
        }

        $db = $this->financeDb();
        if ($detailKey === 'companies' && $db->tableExists('finance_companies')) {
            return array('visible' => true, 'title' => 'Companies behind KPI', 'columns' => array('id'=>'ID','company_name'=>'Company','company_code'=>'Code','base_currency'=>'Currency','financial_year_start'=>'FY Start','status'=>'Status'), 'rows' => $this->getCompanies());
        }
        if ($detailKey === 'preferences') {
            return array('visible' => true, 'title' => 'Saved Preferences', 'columns' => array('appearance'=>'Theme','language'=>'Language','timezone'=>'Timezone','currency'=>'Currency','financial_year_start'=>'FY Start','posting_mode'=>'Posting Mode','updated_at'=>'Updated At'), 'rows' => array($this->getSettings((int) $companyId)));
        }
        if ($detailKey === 'notifications') {
            $cards = $this->getNotificationCards((int) $companyId);
            $rows = array();
            foreach ($cards as $card) {
                $rows[] = array('name' => $card['title'], 'type' => $card['type'], 'status' => !empty($card['enabled']) ? 'On' : 'Off');
            }
            return array('visible' => true, 'title' => 'Notification Settings', 'columns' => array('name'=>'Notification','type'=>'Type','status'=>'Status'), 'rows' => $rows);
        }
        if ($detailKey === 'alert_rules' || $detailKey === 'enabled_alerts') {
            $rows = $this->getAlertRules((int) $companyId);
            if ($detailKey === 'enabled_alerts') {
                $rows = array_values(array_filter($rows, function ($row) {
                    return !empty($row['is_enabled']);
                }));
            }
            return array('visible' => true, 'title' => $detailKey === 'enabled_alerts' ? 'Enabled Alert Rules' : 'Alert Rules', 'columns' => array('rule_key'=>'Rule Key','rule_title'=>'Rule','severity'=>'Severity','status'=>'Status','updated_at'=>'Updated'), 'rows' => $rows);
        }
        if ($detailKey === 'activity' && $db->tableExists('finance_settings_change_logs')) {
            $builder = $db->table('finance_settings_change_logs')
                ->select('action_key, message, created_at')
                ->where('company_id', (int) $companyId)
                ->orderBy('id', 'DESC')
                ->limit(30);
            $this->applyDateFilter($builder, 'created_at', $filters);
            return array('visible' => true, 'title' => 'Settings Change Logs', 'columns' => array('action_key'=>'Action','message'=>'Message','created_at'=>'Created At'), 'rows' => $builder->get()->getResultArray());
        }

        return array('visible' => false, 'title' => '', 'columns' => array(), 'rows' => array());
    }

    private function getLastSavedBy($companyId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_change_logs')) {
            return array();
        }
        $row = $db->table('finance_settings_change_logs')
            ->where('company_id', (int) $companyId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    private function ensureSettingsInfrastructure($companyId, $userId)
    {
        $db = $this->financeDb();
        $this->ensurePreferencesTable($db);
        $this->ensureNotificationsTable($db);
        $this->ensureAlertRulesTable($db);
        $this->ensureChangeLogsTable($db);
        $this->seedNotifications((int) $companyId, (int) $userId);
        $this->seedAlertRules((int) $companyId, (int) $userId);
    }

    private function ensurePreferencesTable($db)
    {
        if (!$db->tableExists('finance_settings_preferences')) {
            $db->query("CREATE TABLE finance_settings_preferences (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                appearance VARCHAR(20) NOT NULL DEFAULT 'light',
                accent_color VARCHAR(30) NOT NULL DEFAULT 'slate',
                ui_density VARCHAR(30) NOT NULL DEFAULT 'comfortable',
                ui_radius VARCHAR(20) NOT NULL DEFAULT 'soft',
                ui_motion VARCHAR(20) NOT NULL DEFAULT 'full',
                ui_header VARCHAR(20) NOT NULL DEFAULT 'solid',
                ui_contrast VARCHAR(20) NOT NULL DEFAULT 'standard',
                language VARCHAR(80) NOT NULL DEFAULT 'English (India)',
                timezone VARCHAR(80) NOT NULL DEFAULT 'Asia/Kolkata',
                date_format VARCHAR(80) NOT NULL DEFAULT '25 May 2026',
                currency VARCHAR(80) NOT NULL DEFAULT 'INR - Indian Rupee',
                currency_label VARCHAR(80) NOT NULL DEFAULT 'INR - Indian Rupee',
                base_currency VARCHAR(10) NOT NULL DEFAULT 'INR',
                financial_year_start VARCHAR(30) NOT NULL DEFAULT 'April',
                posting_mode VARCHAR(80) NOT NULL DEFAULT 'Approval first',
                all_notifications TINYINT(1) NOT NULL DEFAULT 1,
                email_notifications TINYINT(1) NOT NULL DEFAULT 1,
                system_notifications TINYINT(1) NOT NULL DEFAULT 1,
                weekly_reports TINYINT(1) NOT NULL DEFAULT 1,
                voucher_approval_alerts TINYINT(1) NOT NULL DEFAULT 1,
                trial_balance_mismatch_alert TINYINT(1) NOT NULL DEFAULT 1,
                tax_due_reminders TINYINT(1) NOT NULL DEFAULT 1,
                payroll_payment_pending_alert TINYINT(1) NOT NULL DEFAULT 1,
                business_json LONGTEXT NULL,
                created_by INT UNSIGNED DEFAULT NULL,
                updated_by INT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_finance_settings_pref_company (company_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            return;
        }

        $columns = array(
            'user_id' => 'INT NOT NULL DEFAULT 0 AFTER company_id',
            'accent_color' => "VARCHAR(30) NOT NULL DEFAULT 'slate' AFTER appearance",
            'ui_density' => "VARCHAR(30) NOT NULL DEFAULT 'comfortable' AFTER accent_color",
            'ui_radius' => "VARCHAR(20) NOT NULL DEFAULT 'soft' AFTER ui_density",
            'ui_motion' => "VARCHAR(20) NOT NULL DEFAULT 'full' AFTER ui_radius",
            'ui_header' => "VARCHAR(20) NOT NULL DEFAULT 'solid' AFTER ui_motion",
            'ui_contrast' => "VARCHAR(20) NOT NULL DEFAULT 'standard' AFTER ui_header",
            'currency' => "VARCHAR(80) NOT NULL DEFAULT 'INR - Indian Rupee' AFTER date_format",
            'currency_label' => "VARCHAR(80) NOT NULL DEFAULT 'INR - Indian Rupee' AFTER currency",
            'base_currency' => "VARCHAR(10) NOT NULL DEFAULT 'INR' AFTER currency_label",
            'posting_mode' => "VARCHAR(80) NOT NULL DEFAULT 'Approval first' AFTER financial_year_start",
            'all_notifications' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER posting_mode',
            'email_notifications' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER all_notifications',
            'system_notifications' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER email_notifications',
            'weekly_reports' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER system_notifications',
            'voucher_approval_alerts' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER weekly_reports',
            'trial_balance_mismatch_alert' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER voucher_approval_alerts',
            'tax_due_reminders' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER trial_balance_mismatch_alert',
            'payroll_payment_pending_alert' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER tax_due_reminders',
            'business_json' => 'LONGTEXT NULL AFTER payroll_payment_pending_alert',
            'created_by' => 'INT UNSIGNED DEFAULT NULL AFTER business_json',
            'updated_by' => 'INT UNSIGNED DEFAULT NULL AFTER created_by',
            'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER updated_by',
            'updated_at' => 'DATETIME DEFAULT NULL AFTER created_at',
            'deleted_at' => 'DATETIME DEFAULT NULL AFTER updated_at',
        );
        $this->ensureColumns($db, 'finance_settings_preferences', $columns);
    }

    private function ensureNotificationsTable($db)
    {
        if (!$db->tableExists('finance_settings_notifications')) {
            $db->query("CREATE TABLE finance_settings_notifications (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL,
                user_id INT NOT NULL DEFAULT 0,
                notification_key VARCHAR(80) NOT NULL,
                title VARCHAR(140) NOT NULL,
                description VARCHAR(255) DEFAULT NULL,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT UNSIGNED NOT NULL DEFAULT 0,
                created_by INT UNSIGNED DEFAULT NULL,
                updated_by INT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_finance_settings_notify_company (company_id, user_id, notification_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            return;
        }
        $columns = array(
            'user_id' => 'INT NOT NULL DEFAULT 0 AFTER company_id',
            'notification_key' => 'VARCHAR(80) NOT NULL AFTER user_id',
            'title' => 'VARCHAR(140) NOT NULL AFTER notification_key',
            'description' => 'VARCHAR(255) DEFAULT NULL AFTER title',
            'is_enabled' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER description',
            'sort_order' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_enabled',
            'created_by' => 'INT UNSIGNED DEFAULT NULL AFTER sort_order',
            'updated_by' => 'INT UNSIGNED DEFAULT NULL AFTER created_by',
            'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER updated_by',
            'updated_at' => 'DATETIME DEFAULT NULL AFTER created_at',
            'deleted_at' => 'DATETIME DEFAULT NULL AFTER updated_at',
        );
        $this->ensureColumns($db, 'finance_settings_notifications', $columns);
    }

    private function ensureAlertRulesTable($db)
    {
        if (!$db->tableExists('finance_settings_alert_rules')) {
            $db->query("CREATE TABLE finance_settings_alert_rules (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL,
                rule_name VARCHAR(160) NOT NULL,
                rule_type VARCHAR(80) NOT NULL DEFAULT 'general',
                rule_status VARCHAR(80) NOT NULL DEFAULT 'Active',
                priority VARCHAR(40) NOT NULL DEFAULT 'medium',
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT UNSIGNED NOT NULL DEFAULT 0,
                created_by INT UNSIGNED DEFAULT NULL,
                updated_by INT UNSIGNED DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_finance_settings_alert_company (company_id, rule_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            return;
        }
        $columns = array(
            'rule_name' => 'VARCHAR(160) NOT NULL AFTER company_id',
            'rule_type' => "VARCHAR(80) NOT NULL DEFAULT 'general' AFTER rule_name",
            'rule_status' => "VARCHAR(80) NOT NULL DEFAULT 'Active' AFTER rule_type",
            'priority' => "VARCHAR(40) NOT NULL DEFAULT 'medium' AFTER rule_status",
            'is_enabled' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER priority',
            'sort_order' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_enabled',
            'created_by' => 'INT UNSIGNED DEFAULT NULL AFTER sort_order',
            'updated_by' => 'INT UNSIGNED DEFAULT NULL AFTER created_by',
            'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER updated_by',
            'updated_at' => 'DATETIME DEFAULT NULL AFTER created_at',
            'deleted_at' => 'DATETIME DEFAULT NULL AFTER updated_at',
        );
        $this->ensureColumns($db, 'finance_settings_alert_rules', $columns);
    }

    private function ensureChangeLogsTable($db)
    {
        if (!$db->tableExists('finance_settings_change_logs')) {
            $db->query("CREATE TABLE finance_settings_change_logs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED DEFAULT NULL,
                action_key VARCHAR(60) NOT NULL,
                reference_id INT UNSIGNED DEFAULT NULL,
                message VARCHAR(255) DEFAULT NULL,
                created_at DATETIME DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_finance_settings_logs_company (company_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private function ensureColumns($db, $table, array $columns)
    {
        foreach ($columns as $name => $definition) {
            try {
                if (!$db->fieldExists($name, $table)) {
                    $db->query('ALTER TABLE ' . $table . ' ADD COLUMN ' . $name . ' ' . $definition);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Finance settings column ensure failed for ' . $table . '.' . $name . ': ' . $e->getMessage());
            }
        }
    }

    private function seedNotifications($companyId, $userId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_notifications')) {
            return;
        }
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['type'] !== 'notification') {
                continue;
            }
            $row = $this->findNotificationRow($db, (int) $companyId, (string) $definition['key'], (array) ($definition['aliases'] ?? array()));
            if (is_array($row)) {
                continue;
            }
            $db->table('finance_settings_notifications')->insert(array(
                'company_id' => (int) $companyId,
                'user_id' => 0,
                'notification_key' => (string) $definition['key'],
                'title' => (string) $definition['title'],
                'description' => (string) $definition['description'],
                'is_enabled' => 1,
                'sort_order' => (int) $definition['sort_order'],
                'created_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
            ));
        }
    }

    private function seedAlertRules($companyId, $userId)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_alert_rules')) {
            return;
        }
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['type'] !== 'alert') {
                continue;
            }
            $row = $this->findAlertRow($db, (int) $companyId, (string) $definition['rule_type'], (string) $definition['title']);
            if (is_array($row)) {
                continue;
            }
            $db->table('finance_settings_alert_rules')->insert(array(
                'company_id' => (int) $companyId,
                'rule_name' => (string) $definition['title'],
                'rule_type' => (string) $definition['rule_type'],
                'rule_status' => 'Active',
                'priority' => (string) $definition['priority'],
                'is_enabled' => 1,
                'sort_order' => (int) $definition['sort_order'],
                'created_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
            ));
        }
    }

    private function readNotificationValues($companyId)
    {
        $values = array();
        foreach ($this->defaultSettings() as $key => $value) {
            if ($this->isNotificationKey($key)) {
                $values[$key] = (int) $value;
            }
        }

        $db = $this->financeDb();
        if ($db->tableExists('finance_settings_notifications')) {
            foreach ($this->notificationDefinitions() as $definition) {
                if ((string) $definition['type'] !== 'notification') {
                    continue;
                }
                $row = $this->findNotificationRow($db, (int) $companyId, (string) $definition['key'], (array) ($definition['aliases'] ?? array()));
                if (is_array($row) && array_key_exists('is_enabled', $row)) {
                    $values[$definition['key']] = (int) $row['is_enabled'];
                }
            }
        }
        if ($db->tableExists('finance_settings_alert_rules')) {
            foreach ($this->notificationDefinitions() as $definition) {
                if ((string) $definition['type'] !== 'alert') {
                    continue;
                }
                $row = $this->findAlertRow($db, (int) $companyId, (string) $definition['rule_type'], (string) $definition['title']);
                if (is_array($row)) {
                    $values[$definition['key']] = !empty($row['is_enabled']) ? 1 : 0;
                }
            }
        }

        return $values;
    }

    private function saveNotificationRows($companyId, $userId, array $settings)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_notifications')) {
            return;
        }
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['type'] !== 'notification') {
                continue;
            }
            $key = (string) $definition['key'];
            $enabled = !empty($settings[$key]) ? 1 : 0;
            $row = $this->findNotificationRow($db, (int) $companyId, $key, (array) ($definition['aliases'] ?? array()));
            $data = array(
                'company_id' => (int) $companyId,
                'user_id' => 0,
                'notification_key' => $key,
                'title' => (string) $definition['title'],
                'description' => (string) $definition['description'],
                'is_enabled' => $enabled,
                'sort_order' => (int) $definition['sort_order'],
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
            );
            if (is_array($row)) {
                $db->table('finance_settings_notifications')->where('id', (int) $row['id'])->update($this->filterExistingFields($db, 'finance_settings_notifications', $data));
            } else {
                $data['created_by'] = $userId > 0 ? $userId : null;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('finance_settings_notifications')->insert($this->filterExistingFields($db, 'finance_settings_notifications', $data));
            }
        }
    }

    private function saveAlertRules($companyId, $userId, array $settings)
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_settings_alert_rules')) {
            return;
        }
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['type'] !== 'alert') {
                continue;
            }
            $key = (string) $definition['key'];
            $enabled = !empty($settings[$key]) ? 1 : 0;
            $row = $this->findAlertRow($db, (int) $companyId, (string) $definition['rule_type'], (string) $definition['title']);
            $data = array(
                'company_id' => (int) $companyId,
                'rule_name' => (string) $definition['title'],
                'rule_type' => (string) $definition['rule_type'],
                'rule_status' => $enabled ? 'Active' : 'Disabled',
                'priority' => (string) $definition['priority'],
                'is_enabled' => $enabled,
                'sort_order' => (int) $definition['sort_order'],
                'updated_by' => $userId > 0 ? $userId : null,
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null,
            );
            if (is_array($row)) {
                $db->table('finance_settings_alert_rules')->where('id', (int) $row['id'])->update($this->filterExistingFields($db, 'finance_settings_alert_rules', $data));
            } else {
                $data['created_by'] = $userId > 0 ? $userId : null;
                $data['created_at'] = date('Y-m-d H:i:s');
                $db->table('finance_settings_alert_rules')->insert($this->filterExistingFields($db, 'finance_settings_alert_rules', $data));
            }
        }
    }

    private function findNotificationRow($db, $companyId, $key, array $aliases)
    {
        if (!$db->tableExists('finance_settings_notifications')) {
            return null;
        }
        $keys = array_merge(array($key), $aliases);
        $builder = $db->table('finance_settings_notifications')
            ->where('company_id', (int) $companyId)
            ->where('user_id', 0)
            ->where('deleted_at', null);
        if (method_exists($builder, 'whereIn')) {
            $builder->whereIn('notification_key', $keys);
        } else {
            $builder->where('notification_key', $key);
        }
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return is_array($row) ? $row : null;
    }

    private function findAlertRow($db, $companyId, $ruleType, $title)
    {
        if (!$db->tableExists('finance_settings_alert_rules')) {
            return null;
        }
        $row = $db->table('finance_settings_alert_rules')
            ->where('company_id', (int) $companyId)
            ->where('rule_type', (string) $ruleType)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        if (is_array($row)) {
            return $row;
        }
        $row = $db->table('finance_settings_alert_rules')
            ->where('company_id', (int) $companyId)
            ->where('rule_name', (string) $title)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        return is_array($row) ? $row : null;
    }

    private function normaliseAlertRow(array $row)
    {
        $ruleTitle = (string) ($row['rule_title'] ?? ($row['rule_name'] ?? 'Alert rule'));
        $ruleType = (string) ($row['rule_type'] ?? 'general');
        $priority = strtolower((string) ($row['severity'] ?? ($row['priority'] ?? 'medium')));
        $enabled = array_key_exists('is_enabled', $row) ? (int) $row['is_enabled'] : 0;
        $status = $enabled ? 'Active' : 'Disabled';
        if (array_key_exists('status', $row)) {
            $status = (string) $row['status'];
        } elseif (array_key_exists('rule_status', $row)) {
            $status = (string) $row['rule_status'];
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'rule_key' => $ruleType,
            'rule_title' => $ruleTitle,
            'severity' => $priority,
            'status' => $status,
            'is_enabled' => $enabled,
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    private function writeChangeLog($companyId, $userId, $actionKey, $referenceId, $message)
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_settings_change_logs')) {
                return;
            }
            $db->table('finance_settings_change_logs')->insert(array(
                'company_id' => (int) $companyId,
                'user_id' => (int) $userId > 0 ? (int) $userId : null,
                'action_key' => (string) $actionKey,
                'reference_id' => (int) $referenceId > 0 ? (int) $referenceId : null,
                'message' => (string) $message,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Finance settings change log failed: ' . $e->getMessage());
        }
    }

    private function normaliseFilters(array $filters)
    {
        $period = strtolower(trim((string) ($filters['period'] ?? 'all')));
        if ($period === '') {
            $period = 'all';
        }
        return array(
            'period' => $period,
            'from_date' => trim((string) ($filters['from_date'] ?? '')),
            'to_date' => trim((string) ($filters['to_date'] ?? '')),
            'detail_key' => trim((string) ($filters['detail_key'] ?? '')),
        );
    }

    private function applyDateFilter($builder, $column, array $filters)
    {
        $period = (string) ($filters['period'] ?? 'all');
        $today = date('Y-m-d');
        if ($period === 'today') {
            $builder->where('DATE(' . $column . ')', $today);
        } elseif ($period === 'week') {
            $builder->where($column . ' >=', date('Y-m-d 00:00:00', strtotime('-7 days')));
        } elseif ($period === 'month') {
            $builder->where($column . ' >=', date('Y-m-01 00:00:00'));
        } elseif ($period === 'year') {
            $builder->where($column . ' >=', date('Y-01-01 00:00:00'));
        } elseif ($period === 'custom') {
            if ((string) ($filters['from_date'] ?? '') !== '') {
                $builder->where($column . ' >=', $filters['from_date'] . ' 00:00:00');
            }
            if ((string) ($filters['to_date'] ?? '') !== '') {
                $builder->where($column . ' <=', $filters['to_date'] . ' 23:59:59');
            }
        }
    }

    private function syncCompanyPreferences($companyId, array $settings)
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return;
        }

        $db = $this->financeDb();
        if (!$db->tableExists('finance_companies')) {
            return;
        }

        $update = array(
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($db->fieldExists('base_currency', 'finance_companies') && !empty($settings['base_currency'])) {
            $update['base_currency'] = (string) $settings['base_currency'];
        }

        if ($db->fieldExists('financial_year_start', 'finance_companies') && !empty($settings['financial_year_start'])) {
            $update['financial_year_start'] = (string) $settings['financial_year_start'];
        }

        if (count($update) <= 1) {
            return;
        }

        $db->table('finance_companies')->where('id', $companyId)->update($update);
    }

    private function filterExistingFields($db, $table, array $data)
    {
        $filtered = array();
        foreach ($data as $key => $value) {
            if ($db->fieldExists($key, $table)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    private function pickText(array $payload, $key, $default)
    {
        $value = trim((string) ($payload[$key] ?? $default));
        return $value !== '' ? $value : (string) $default;
    }

    private function boolVal(array $payload, $key, $default)
    {
        if (!array_key_exists($key, $payload)) {
            foreach ($this->notificationDefinitions() as $definition) {
                if ((string) $definition['key'] === (string) $key) {
                    foreach ((array) ($definition['aliases'] ?? array()) as $alias) {
                        if (array_key_exists($alias, $payload)) {
                            return $this->boolVal($payload, $alias, $default);
                        }
                    }
                }
            }
            return (int) $default;
        }
        $value = $payload[$key];
        if ($value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on') {
            return 1;
        }
        return 0;
    }

    private function currencyCode($currency)
    {
        $currency = strtoupper(trim((string) $currency));
        if (preg_match('/^[A-Z]{3}/', $currency, $m)) {
            return $m[0];
        }
        if (strpos($currency, 'US') !== false || strpos($currency, 'DOLLAR') !== false) {
            return 'USD';
        }
        if (strpos($currency, 'DIRHAM') !== false || strpos($currency, 'AED') !== false) {
            return 'AED';
        }
        if (strpos($currency, 'POUND') !== false || strpos($currency, 'GBP') !== false) {
            return 'GBP';
        }
        return 'INR';
    }

    private function normaliseAppearance($value)
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'dark' || $value === 'system') {
            return $value;
        }
        return 'light';
    }

    private function normaliseChoice($value, array $allowed, $fallback)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function isNotificationKey($key)
    {
        foreach ($this->notificationDefinitions() as $definition) {
            if ((string) $definition['key'] === (string) $key) {
                return true;
            }
        }
        return false;
    }
}

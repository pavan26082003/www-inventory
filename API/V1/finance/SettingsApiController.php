<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\FinanceException;

class SettingsApiController extends FinanceBaseController
{
    public function show()
    {
        try {
            $context = $this->financeContext();
            $scope = (string) ($this->request->getGet('scope') ?? 'common');
            $key = (string) ($this->request->getGet('key') ?? '');
            $this->assertScope($context, $scope);
            $row = (new FinanceStore())->one(
                'SELECT setting_json FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
                'iss',
                array((int) $context['company_id'], $scope, $key)
            );
            $data = $row ? json_decode((string) $row['setting_json'], true) : array();
            return $this->ok(is_array($data) ? $data : array());
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function save()
    {
        try {
            $context = $this->financeContext();
            $input = $this->input();
            $scope = (string) ($input['scope'] ?? '');
            $key = (string) ($input['key'] ?? '');
            $this->assertScope($context, $scope);
            (new AccessService())->requireAbility($context, 'settings.manage');
            if ($scope === 'common' && !in_array($key, array('appearance', 'language', 'notifications'), true)) {
                throw new FinanceException('That setting is not a common setting.');
            }
            $store = new FinanceStore();
            $json = json_encode(isset($input['value']) ? $input['value'] : array());
            $now = $store->now();
            $existing = $store->one(
                'SELECT id FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
                'iss',
                array((int) $context['company_id'], $scope, $key)
            );
            if ($existing) {
                $store->exec('UPDATE fin_settings SET setting_json = ?, updated_by = ?, updated_at = ? WHERE id = ?', 'sisi', array($json, (int) $context['user_id'], $now, (int) $existing['id']));
            } else {
                $store->exec(
                    'INSERT INTO fin_settings (company_id, scope, setting_key, setting_json, updated_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                    'isssis',
                    array((int) $context['company_id'], $scope, $key, $json, (int) $context['user_id'], $now)
                );
            }
            if ($scope === 'accounting' && $key === 'company') {
                $value = isset($input['value']) && is_array($input['value']) ? $input['value'] : array();
                (new CompanyModel())->updateProfile((int) $context['company_id'], array(
                    'legal_name' => (string) ($value['legal_name'] ?? ''),
                    'display_name' => (string) ($value['display_name'] ?? ''),
                    'gstin' => (string) ($value['gstin'] ?? ''),
                    'pan' => (string) ($value['pan'] ?? ''),
                    'state_code' => (string) ($value['state_code'] ?? ''),
                    'email' => (string) ($value['email'] ?? ''),
                    'phone' => (string) ($value['phone'] ?? ''),
                    'address' => (string) ($value['address'] ?? ''),
                    'currency_code' => (string) ($value['currency_code'] ?? 'INR'),
                    'inventory_source' => (string) ($value['inventory_source'] ?? 'standalone') === 'erp' ? 'erp' : 'standalone',
                ));
            }
            return $this->ok(array(), 'Setting saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function data()
    {
        try {
            $context = $this->financeContext();
            return $this->ok($this->pagePayload($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function savePayload()
    {
        try {
            $context = $this->financeContext();
            $input = $this->input();
            unset($input['company_id']);
            $personal = $this->pick($input, $this->personalKeys());
            $accounting = $this->pick($input, array('currency', 'financial_year_start', 'posting_mode'));
            $finance = $input;
            foreach (array_merge($this->personalKeys(), array('currency', 'financial_year_start', 'posting_mode', 'business')) as $key) {
                unset($finance[$key]);
            }
            if (isset($input['business'])) {
                $finance['business'] = $input['business'];
            }
            $this->writeSetting($context, 'common', 'user-' . (int) $context['user_id'], $personal, false);
            $storedAccounting = $this->readSetting($context, 'accounting', 'controls');
            $accountingChanged = false;
            foreach ($accounting as $key => $value) {
                if ((string) ($storedAccounting[$key] ?? '') !== (string) $value) {
                    $accountingChanged = true;
                }
            }
            if ($accountingChanged) {
                if (empty($context['modules']['accounting']) || empty($context['abilities']['settings.manage'])) {
                    throw new FinanceException('Accounting settings need Accounting permission.', 403);
                }
                $this->writeSetting($context, 'accounting', 'controls', $accounting, true);
            }
            if (!empty($context['abilities']['settings.manage']) && !empty($context['modules']['finance']) && $finance) {
                $this->writeSetting($context, 'finance', 'organization', $finance, true);
            }
            return $this->ok($this->pagePayload($context), 'Settings saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function reset()
    {
        try {
            $context = $this->financeContext();
            $this->writeSetting($context, 'common', 'user-' . (int) $context['user_id'], $this->defaults(), false);
            return $this->ok($this->pagePayload($context), 'Appearance reset.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function pagePayload(array $context)
    {
        $settings = $this->mergedSettings($context);
        return array(
            'company_id' => (int) $context['company_id'],
            'settings' => $settings,
            'notification_cards' => $this->notificationCards($settings),
        );
    }

    protected function notificationCards(array $settings)
    {
        $definitions = array(
            array('key' => 'all_notifications', 'title' => 'All Notifications', 'description' => 'Master switch for all finance notifications and alert reminders.', 'icon' => 'bell-ring', 'type' => 'notification'),
            array('key' => 'email_notifications', 'title' => 'Email Notifications', 'description' => 'Approval summaries, voucher alerts and finance reports by email.', 'icon' => 'mail', 'type' => 'notification'),
            array('key' => 'system_notifications', 'title' => 'System Notifications', 'description' => 'In-app alerts and topbar bell updates.', 'icon' => 'monitor-dot', 'type' => 'notification'),
            array('key' => 'weekly_reports', 'title' => 'Weekly Reports', 'description' => 'Automated weekly finance digest.', 'icon' => 'calendar-days', 'type' => 'notification'),
            array('key' => 'voucher_approval_alerts', 'title' => 'Voucher Approval Alerts', 'description' => 'Notify finance users when vouchers need approval or posting attention.', 'icon' => 'clipboard-check', 'type' => 'alert'),
            array('key' => 'trial_balance_mismatch_alert', 'title' => 'Trial Balance Mismatch', 'description' => 'Notify when debit and credit totals do not match.', 'icon' => 'scale', 'type' => 'alert'),
            array('key' => 'tax_due_reminders', 'title' => 'Tax Due Reminders', 'description' => 'Remind finance before GST, TDS/TCS and tax payment due dates.', 'icon' => 'receipt-text', 'type' => 'alert'),
            array('key' => 'payroll_payment_pending_alert', 'title' => 'Payroll Payment Pending', 'description' => 'Notify when salary disbursement or payroll journal posting is pending.', 'icon' => 'wallet-cards', 'type' => 'alert'),
        );
        $cards = array();
        foreach ($definitions as $definition) {
            $key = $definition['key'];
            $definition['enabled'] = !empty($settings[$key]) ? 1 : 0;
            $cards[] = $definition;
        }
        return $cards;
    }

    protected function mergedSettings(array $context)
    {
        $settings = $this->defaults();
        $personal = $this->readSetting($context, 'common', 'user-' . (int) $context['user_id']);
        $finance = $this->readSetting($context, 'finance', 'organization');
        $accounting = $this->readSetting($context, 'accounting', 'controls');
        return array_merge($settings, $finance, $accounting, $personal);
    }

    protected function defaults()
    {
        return array(
            'appearance' => 'light',
            'accent_color' => 'midnight-blue',
            'ui_density' => 'comfortable',
            'ui_radius' => 'soft',
            'ui_motion' => 'full',
            'ui_header' => 'solid',
            'ui_contrast' => 'standard',
            'language' => 'English (India)',
            'timezone' => 'Asia/Kolkata',
            'date_format' => '25/05/2026',
            'currency' => 'INR - Indian Rupee',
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
        );
    }

    protected function personalKeys()
    {
        return array(
            'appearance', 'accent_color', 'theme_colors', 'saved_themes', 'active_theme_id', 'theme_link_bars', 'recent_colors',
            'ui_density', 'ui_radius', 'ui_motion', 'ui_header', 'ui_contrast',
            'language', 'timezone', 'date_format', 'all_notifications', 'email_notifications',
            'system_notifications', 'weekly_reports', 'voucher_approval_alerts', 'trial_balance_mismatch_alert',
            'tax_due_reminders', 'payroll_payment_pending_alert',
        );
    }

    protected function pick(array $input, array $keys)
    {
        $out = array();
        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = $input[$key];
            }
        }
        return $out;
    }

    protected function hasKeys(array $input, array $keys)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                return true;
            }
        }
        return false;
    }

    protected function readSetting(array $context, $scope, $key)
    {
        $row = (new FinanceStore())->one(
            'SELECT setting_json FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
            'iss',
            array((int) $context['company_id'], $scope, $key)
        );
        $data = $row ? json_decode((string) $row['setting_json'], true) : array();
        return is_array($data) ? $data : array();
    }

    protected function writeSetting(array $context, $scope, $key, array $value, $merge)
    {
        if (!$value) {
            return;
        }
        $store = new FinanceStore();
        $existing = $this->readSetting($context, $scope, $key);
        $json = json_encode($merge ? array_merge($existing, $value) : array_merge($existing, $value));
        $now = $store->now();
        $row = $store->one(
            'SELECT id FROM fin_settings WHERE company_id = ? AND scope = ? AND setting_key = ? LIMIT 1',
            'iss',
            array((int) $context['company_id'], $scope, $key)
        );
        if ($row) {
            $store->exec('UPDATE fin_settings SET setting_json = ?, updated_by = ?, updated_at = ? WHERE id = ?', 'sisi', array($json, (int) $context['user_id'], $now, (int) $row['id']));
            return;
        }
        $store->exec(
            'INSERT INTO fin_settings (company_id, scope, setting_key, setting_json, updated_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            'isssis',
            array((int) $context['company_id'], $scope, $key, $json, (int) $context['user_id'], $now)
        );
    }

    protected function assertScope(array $context, $scope)
    {
        if ($scope === 'finance' && empty($context['modules']['finance'])) {
            throw new FinanceException('Finance settings are not available.', 403);
        }
        if ($scope === 'accounting' && empty($context['modules']['accounting'])) {
            throw new FinanceException('Accounting settings are not available.', 403);
        }
        if (!in_array($scope, array('common', 'finance', 'accounting'), true)) {
            throw new FinanceException('Unknown settings scope.');
        }
    }
}

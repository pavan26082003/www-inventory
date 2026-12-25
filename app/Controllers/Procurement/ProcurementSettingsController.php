<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementSettingsModel;

class ProcurementSettingsController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementSettingsModel();
    }

    public function save()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $input = array(
            'company_name' => $this->request->getPost('company_name'),
            'legal_name' => $this->request->getPost('legal_name'),
            'company_email' => $this->request->getPost('company_email'),
            'procurement_email_from' => $this->request->getPost('procurement_email_from'),
            'procurement_email_from_name' => $this->request->getPost('procurement_email_from_name'),
            'smtp_host' => $this->request->getPost('smtp_host'),
            'smtp_port' => $this->request->getPost('smtp_port'),
            'smtp_crypto' => $this->request->getPost('smtp_crypto'),
            'smtp_user' => $this->request->getPost('smtp_user'),
            'smtp_pass' => $this->request->getPost('smtp_pass'),
            'public_base_url' => $this->request->getPost('public_base_url'),
            'default_currency_code' => $this->request->getPost('default_currency_code'),
            'quotation_deadline_days' => $this->request->getPost('quotation_deadline_days'),
            'finance_target_module' => $this->request->getPost('finance_target_module'),
            'finance_approval_category' => $this->request->getPost('finance_approval_category'),
            'rfq_terms_default' => $this->request->getPost('rfq_terms_default'),
            'email_footer_note' => $this->request->getPost('email_footer_note'),
            'no_attachment_policy' => $this->request->getPost('no_attachment_policy'),
            'notification_app_enabled' => $this->request->getPost('notification_app_enabled'),
            'notification_email_enabled' => $this->request->getPost('notification_email_enabled'),
            'notification_sound_enabled' => $this->request->getPost('notification_sound_enabled'),
            'notify_rfq_sent' => $this->request->getPost('notify_rfq_sent'),
            'notify_quotation_received' => $this->request->getPost('notify_quotation_received'),
            'notify_finance_handoff' => $this->request->getPost('notify_finance_handoff'),
            'notify_purchase_order_created' => $this->request->getPost('notify_purchase_order_created'),
            'notify_inventory_incoming' => $this->request->getPost('notify_inventory_incoming'),
            'notify_vendor_response' => $this->request->getPost('notify_vendor_response'),
            'notify_finance_approval' => $this->request->getPost('notify_finance_approval'),
            'notify_prn_received' => $this->request->getPost('notify_prn_received'),
            'wf_delayed_delivery_enabled' => $this->request->getPost('wf_delayed_delivery_enabled'),
            'wf_prn_dispute_enabled' => $this->request->getPost('wf_prn_dispute_enabled'),
            'wf_advance_payment_enabled' => $this->request->getPost('wf_advance_payment_enabled'),
            'wf_rfq_address_enabled' => $this->request->getPost('wf_rfq_address_enabled'),
            'wf_new_file_storage_enabled' => $this->request->getPost('wf_new_file_storage_enabled'),
        );

        return $this->jsonResult($this->model()->saveSettings($this->procurementUser, $input));
    }

    public function testEmail()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $model = $this->model();
        $brandId = (int) $model->brandId($this->procurementUser);
        if ($brandId <= 0) {
            $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        }

        $toEmail = trim((string) $this->request->getPost('test_email_to'));
        if ($toEmail === '') {
            $toEmail = trim((string) $this->request->getPost('company_email'));
        }

        $overrides = array(
            'procurement_email_from' => $this->request->getPost('procurement_email_from'),
            'procurement_email_from_name' => $this->request->getPost('procurement_email_from_name'),
            'smtp_host' => $this->request->getPost('smtp_host'),
            'smtp_port' => $this->request->getPost('smtp_port'),
            'smtp_crypto' => $this->request->getPost('smtp_crypto'),
            'smtp_user' => $this->request->getPost('smtp_user'),
            'smtp_pass' => $this->request->getPost('smtp_pass'),
        );

        // Align sender ↔ SMTP username before preflight / send.
        $from = trim((string) ($overrides['procurement_email_from'] ?? ''));
        $smtpUser = trim((string) ($overrides['smtp_user'] ?? ''));
        if ($from === '' && $smtpUser !== '') {
            $overrides['procurement_email_from'] = $smtpUser;
        }
        if ($smtpUser === '' && $from !== '') {
            $overrides['smtp_user'] = $from;
        }
        if ($from !== '' && $smtpUser !== '' && strcasecmp($from, $smtpUser) !== 0) {
            $overrides['smtp_user'] = $from;
        }

        return $this->jsonResult($model->sendTestEmail($brandId, $toEmail, $overrides));
    }
}

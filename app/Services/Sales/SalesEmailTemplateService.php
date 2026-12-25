<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Company-scoped sales email templates. PHP 7.4 compatible.
 */
class SalesEmailTemplateService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureEmailTemplatesSchema();
        } catch (\Throwable $e) {
        }
    }

    public function events(): array
    {
        return array(
            'quote_send' => 'Quotation send',
            'quote_followup' => 'Quotation follow-up',
            'quote_revised' => 'Revised quotation',
            'quote_expiry' => 'Quotation expiry reminder',
            'quote_accept' => 'Quotation acceptance request',
            'quote_negotiation' => 'Quotation negotiation follow-up',
            'quote_thankyou' => 'Quotation thank you / accepted',
            'inquiry_ack' => 'Inquiry acknowledgement',
            'inquiry_followup' => 'Inquiry follow-up',
            'inquiry_clarify' => 'Requirement clarification',
            'inquiry_info' => 'Request for additional information',
            'inquiry_greeting' => 'Initial greeting',
            'inquiry_availability' => 'Free time',
            'lead_intro' => 'Sales introduction',
            'lead_followup' => 'Sales follow-up',
            'lead_meeting' => 'Meeting follow-up',
            'lead_product' => 'Product discussion',
            'lead_negotiation' => 'Negotiation follow-up',
            'lead_awaiting' => 'Awaiting customer response',
            'lead_reengage' => 'Re-engagement',
            'general_followup' => 'General follow-up',
            'general_thankyou' => 'General thank you',
            'cust_meeting' => 'Meeting request',
            'cust_meeting_followup' => 'Meeting follow-up',
            'cust_checkin' => 'Customer check-in',
            'cust_requirement' => 'New requirement follow-up',
            'cust_document' => 'Document request',
            'order_confirm' => 'Order confirmation',
            'order_status' => 'Order status update',
            'order_modify' => 'Order modification',
            'order_delivery' => 'Delivery coordination',
            'order_cancel' => 'Order cancellation',
            'pi_send' => 'Send PI',
            'pi_revised' => 'Revised PI',
            'pi_followup' => 'PI follow-up',
            'pi_confirm' => 'PI confirmation request',
            'pi_advance' => 'Advance payment request against PI',
            'pi_payment_reminder' => 'PI payment reminder',
            'pi_thankyou' => 'PI accepted / thank you',
            'pay_advance' => 'Advance payment request',
            'pay_advance_followup' => 'Advance payment follow-up',
            'pay_pending' => 'Pending payment reminder',
            'pay_due' => 'Payment due reminder',
            'pay_overdue' => 'Overdue payment follow-up',
            'pay_outstanding' => 'Outstanding balance reminder',
            'pay_partial' => 'Partial payment follow-up',
            'pay_commitment' => 'Payment commitment follow-up',
            'pay_thanks' => 'Thank you for payment',
            'invoice_send' => 'Invoice send',
            'invoice_reminder' => 'Invoice reminder',
            'pod_request' => 'POD request',
            'pod_followup' => 'POD follow-up',
            'pod_second' => 'Second POD reminder',
            'pod_received' => 'POD received acknowledgement',
            'inquiry_status' => 'Inquiry status follow-up',
            'inquiry_close' => 'Inquiry closure',
            'lead_close' => 'Deal closure',
            'crm_lead_ack' => 'Lead acknowledgement',
            'crm_lead_intro' => 'Lead introduction',
            'crm_lead_followup' => 'Lead initial follow-up',
            'crm_lead_interest' => 'Product interest',
            'crm_lead_noresponse' => 'No-response follow-up',
            'crm_opp_followup' => 'Opportunity follow-up',
            'crm_opp_meeting' => 'Opportunity meeting follow-up',
            'crm_opp_demo' => 'Product demonstration follow-up',
            'crm_opp_proposal' => 'Proposal discussion',
            'crm_opp_negotiation' => 'Opportunity negotiation',
            'crm_opp_reengage' => 'Opportunity re-engagement',
            'cust_product' => 'Product information',
            'cust_relationship' => 'Relationship follow-up',
            'cust_custom' => 'Custom email',
            'pi_pending' => 'PI pending confirmation follow-up',
            'order_ack' => 'Order acknowledgement',
            'order_delivered' => 'Delivery confirmation',
            'po_ack' => 'PO received acknowledgement',
            'po_clarify' => 'PO clarification',
            'po_missing' => 'Missing PO information',
            'po_amend' => 'PO amendment request',
            'po_accept' => 'PO acceptance',
            'contract_send' => 'Send contract',
            'contract_sign' => 'Contract signature request',
            'contract_followup' => 'Contract follow-up',
            'contract_amend' => 'Contract amendment',
            'contract_renew' => 'Contract renewal reminder',
            'contract_expiry' => 'Contract expiry reminder',
            'invoice_document' => 'Send invoice',
            'invoice_corrected' => 'Corrected invoice',
            'invoice_followup' => 'Invoice follow-up',
            'invoice_clarify' => 'Invoice clarification',
            'invoice_due' => 'Upcoming due reminder',
            'pay_request' => 'Payment request',
            'pay_due_today' => 'Payment due today',
            'pay_overdue_second' => 'Second overdue reminder',
            'pay_status' => 'Payment status request',
            'pay_escalate' => 'Collection escalation',
            'pay_partial_ack' => 'Partial payment acknowledgement',
            'pay_balance' => 'Remaining balance reminder',
            'pay_discrepancy' => 'Payment discrepancy',
            'pay_received' => 'Payment received acknowledgement',
            'pay_receipt' => 'Receipt sharing',
            'ship_dispatch' => 'Dispatch notification',
            'ship_status' => 'Shipment status update',
            'ship_delay' => 'Delivery delay',
            'ret_ack' => 'Return acknowledgement',
            'ret_instructions' => 'Return instructions',
            'ret_approve' => 'Return approval',
            'ret_reject' => 'Return rejection',
            'ret_pickup' => 'Pickup coordination',
            'ret_status' => 'Return status update',
            'ret_refund' => 'Refund status update',
            'support_thanks' => 'Thank you for purchase',
            'support_checkin' => 'After-sales check-in',
            'support_ack' => 'Service request acknowledgement',
            'support_status' => 'Service status update',
            'support_resolve' => 'Resolution follow-up',
            'support_feedback' => 'Customer feedback request',
            'camp_festival' => 'Festival greeting',
            'camp_announce' => 'Product announcement',
            'camp_promo' => 'Promotional campaign',
            'camp_newsletter' => 'Newsletter',
            'camp_launch' => 'Product launch',
        );
    }

    public function list(array $context, $event = ''): array
    {
        $this->assertView($context);
        $this->seed($context);
        $this->ensureMissingEvents($context);
        $this->ensureNamedTemplates($context);
        if (!$this->model->tableExists('sales_email_templates')) {
            return array('events' => $this->events(), 'items' => array());
        }
        $b = $this->model->db()->table('sales_email_templates');
        $this->model->applyTenant($b, $context);
        if ($event !== '') {
            $b->where('event_key', $event);
        }
        $b->orderBy('event_key', 'ASC')->orderBy('is_default', 'DESC')->orderBy('id', 'ASC');
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = $this->dto($row);
        }
        return array('events' => $this->events(), 'items' => $items);
    }

    public function save(array $context, array $payload): array
    {
        $this->assertManage($context);
        if (!$this->model->tableExists('sales_email_templates')) {
            throw new \RuntimeException('Email template table is not installed.');
        }
        $event = $this->eventKey((string) ($payload['event_key'] ?? ($payload['event'] ?? '')));
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Template name is required.');
        }
        $id = (int) ($payload['id'] ?? 0);
        $row = array(
            'event_key' => $event,
            'name' => $name,
            'subject' => $this->clip((string) ($payload['subject'] ?? ''), 255),
            'body_html' => $this->sanitize((string) ($payload['body_html'] ?? ($payload['body'] ?? ''))),
            'sales_type' => $this->clip((string) ($payload['sales_type'] ?? ''), 80) ?: null,
            'attach_document' => empty($payload['attach_document']) ? 0 : 1,
            'include_link' => !array_key_exists('include_link', $payload) || !empty($payload['include_link']) ? 1 : 0,
            'is_active' => !array_key_exists('is_active', $payload) || !empty($payload['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('layout_json', 'sales_email_templates')) {
            $layoutValue = array_key_exists('layout_json', $payload) ? $payload['layout_json'] : ($payload['layout'] ?? null);
            if ($layoutValue !== null) {
                $encoded = $this->encodeLayout($layoutValue);
                if ($encoded !== '') {
                    $row['layout_json'] = $encoded;
                }
            }
        }
        if (!empty($payload['is_default'])) {
            $this->clearDefault($context, $event);
            $row['is_default'] = 1;
        }
        if ($id > 0) {
            $b = $this->model->db()->table('sales_email_templates');
            $this->model->applyTenant($b, $context);
            $b->where('id', $id)->update($row);
        } else {
            $row['company_id'] = $this->model->companyId($context);
            $row['brand_id'] = $this->model->brandId($context);
            $row['is_default'] = !empty($payload['is_default']) ? 1 : 0;
            $row['created_by'] = $this->model->userId($context);
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_email_templates')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->model->db()->table('sales_email_templates')->where('id', $id)->get()->getRowArray();
        return $this->dto($saved ?: $row);
    }

    public function findForEvent(array $context, $event, $salesType = ''): ?array
    {
        if (!$this->model->tableExists('sales_email_templates')) {
            return null;
        }
        $event = $this->eventKey((string) $event);
        $b = $this->model->db()->table('sales_email_templates');
        $this->model->applyTenant($b, $context);
        $rows = $b->where('event_key', $event)->where('is_active', 1)->orderBy('is_default', 'DESC')->get()->getResultArray();
        $picked = null;
        foreach ($rows as $row) {
            $type = (string) ($row['sales_type'] ?? '');
            if ($salesType !== '' && $type === $salesType) {
                return $this->dto($row);
            }
            if ($type === '' && !$picked) {
                $picked = $row;
            }
        }
        return $picked ? $this->dto($picked) : null;
    }

    public function preview(array $context, array $payload = array()): array
    {
        $this->assertView($context);
        $id = (int) ($payload['id'] ?? 0);
        $row = null;
        if ($id > 0) {
            $b = $this->model->db()->table('sales_email_templates');
            $this->model->applyTenant($b, $context);
            $row = $b->where('id', $id)->get()->getRowArray();
        }
        if (!$row) {
            $found = $this->findForEvent($context, (string) ($payload['event_key'] ?? 'quote_send'));
            $row = $found;
        } else {
            $row = $this->dto($row);
        }
        if (!$row) {
            throw new \InvalidArgumentException('Email template not found.');
        }
        $vars = $this->sampleVars();
        $subject = $this->merge((string) ($payload['subject'] ?? $row['subject']), $vars);
        $body = $this->merge((string) ($payload['body_html'] ?? $row['body_html']), $vars);
        $layout = is_array($payload['layout'] ?? null) ? $payload['layout'] : ($row['layout'] ?? array());
        $body .= $this->galleryHtml($layout);
        $files = $this->filesFor($context, (int) ($row['id'] ?? 0));
        if ($files) {
            $chips = '<p style="margin-top:16px;font-size:12px;color:#64748b">Attachments: ';
            foreach ($files as $file) {
                $chips .= htmlspecialchars((string) ($file['file_name'] ?? 'file'), ENT_QUOTES, 'UTF-8') . ' ';
            }
            $chips .= '</p>';
            $body .= $chips;
        }
        return array(
            'to' => 'Rahul Sharma <rahul@example.com>',
            'subject' => $subject,
            'html' => $body,
            'attachments' => $files,
            'attach_document' => !empty($row['attach_document']),
            'include_link' => !empty($row['include_link']),
            'template' => $row,
        );
    }

    public function merge($text, array $vars): string
    {
        $out = (string) $text;
        foreach ($vars as $key => $value) {
            $out = str_replace('{{' . $key . '}}', (string) $value, $out);
        }
        return $out;
    }

    public function sampleVars(): array
    {
        return array(
            'customer_name' => 'Rahul Sharma',
            'company_name' => 'ABC Jewellery Pvt Ltd',
            'quotation_number' => 'QT-2026-0012',
            'quotation_amount' => 'INR 125,000.00',
            'quotation_link' => '#',
            'proforma_number' => 'PI-2026-0004',
            'proforma_amount' => 'INR 125,000.00',
            'invoice_number' => 'INV-2026-0008',
            'invoice_amount' => 'INR 125,000.00',
            'salesperson_name' => 'Praful Shah',
            'salesperson_email' => 'sales@example.com',
        );
    }

    public function varsFromQuote(array $quote, array $context = array(), $link = ''): array
    {
        return array(
            'customer_name' => (string) ($quote['title'] ?? ($quote['customer'] ?? 'Customer')),
            'contact_name' => (string) ($quote['contact_name'] ?? ($quote['title'] ?? ($quote['customer'] ?? 'Customer'))),
            'company_name' => (string) ($quote['company_name'] ?? ($quote['title'] ?? ($quote['customer'] ?? 'Customer'))),
            'recipient_name' => (string) ($quote['recipient_name'] ?? ($quote['title'] ?? ($quote['customer'] ?? 'Customer'))),
            'inquiry_number' => (string) ($quote['inquiry_number'] ?? ''),
            'po_number' => (string) ($quote['po_number'] ?? ''),
            'contract_number' => (string) ($quote['contract_number'] ?? ''),
            'payment_due_date' => (string) ($quote['payment_due_date'] ?? ''),
            'shipment_reference' => (string) ($quote['shipment_reference'] ?? ($quote['delivery_reference'] ?? '')),
            'delivery_date' => (string) ($quote['delivery_date'] ?? ''),
            'quotation_number' => (string) ($quote['quote_no'] ?? ($quote['id'] ?? '')),
            'quotation_amount' => 'INR ' . number_format((float) ($quote['total_amount'] ?? ($quote['total'] ?? 0)), 2),
            'quotation_link' => (string) $link,
            'proforma_number' => (string) ($quote['proforma_no'] ?? ''),
            'pi_number' => (string) ($quote['proforma_no'] ?? ($quote['pi_number'] ?? '')),
            'proforma_amount' => 'INR ' . number_format((float) ($quote['proforma_amount'] ?? ($quote['total_amount'] ?? 0)), 2),
            'sales_order_number' => (string) ($quote['sales_order_number'] ?? ($quote['order_no'] ?? '')),
            'delivery_reference' => (string) ($quote['delivery_reference'] ?? ''),
            'outstanding_amount' => (string) ($quote['outstanding_amount'] ?? ''),
            'paid_amount' => (string) ($quote['paid_amount'] ?? ''),
            'invoice_number' => (string) ($quote['invoice_no'] ?? ''),
            'invoice_amount' => 'INR ' . number_format((float) ($quote['total_amount'] ?? 0), 2),
            'salesperson_name' => (string) ($context['display_name'] ?? 'Sales'),
            'salesperson_email' => (string) ($context['email'] ?? ''),
        );
    }

    public function filesFor(array $context, int $templateId): array
    {
        if ($templateId <= 0 || !$this->model->tableExists('sales_attachments')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_attachments')
            ->where('entity_type', 'email_template')
            ->where('entity_id', $templateId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'file_name' => (string) $row['file_name'],
                'file_path' => (string) $row['file_path'],
                'url' => $this->publicUrl((string) $row['file_path']),
            );
        }
        return $out;
    }

    public function removeFile(array $context, int $templateId, int $fileId): array
    {
        $this->assertManage($context);
        if ($templateId <= 0 || $fileId <= 0 || !$this->model->tableExists('sales_attachments')) {
            throw new \InvalidArgumentException('Attachment not found.');
        }
        $row = $this->model->db()->table('sales_attachments')
            ->where('id', $fileId)
            ->where('entity_type', 'email_template')
            ->where('entity_id', $templateId)
            ->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Attachment not found.');
        }
        $this->model->db()->table('sales_attachments')->where('id', $fileId)->delete();
        $disk = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim((string) ($row['file_path'] ?? ''), '/'));
        if (is_file($disk)) {
            @unlink($disk);
        }
        return $this->filesFor($context, $templateId);
    }

    public function attachUpload(array $context, int $templateId, $file): array
    {
        $this->assertManage($context);
        if ($templateId <= 0) {
            throw new \InvalidArgumentException('Save the email template before attaching files.');
        }
        if (!$file || !$file->isValid()) {
            throw new \InvalidArgumentException('Choose an image (JPG, PNG, WEBP) or a PDF.');
        }
        if ((int) $file->getSize() > 8 * 1024 * 1024) {
            throw new \InvalidArgumentException('File is larger than 8 MB.');
        }
        $ext = strtolower((string) $file->getClientExtension());
        if ($ext === '') {
            $ext = strtolower((string) pathinfo((string) $file->getClientName(), PATHINFO_EXTENSION));
        }
        $mime = strtolower((string) $file->getClientMimeType());
        if ($ext === '' && strpos($mime, 'jpeg') !== false) {
            $ext = 'jpg';
        } elseif ($ext === '' && strpos($mime, 'png') !== false) {
            $ext = 'png';
        } elseif ($ext === '' && strpos($mime, 'webp') !== false) {
            $ext = 'webp';
        } elseif ($ext === '' && strpos($mime, 'pdf') !== false) {
            $ext = 'pdf';
        }
        $allowed = array('jpg', 'jpeg', 'png', 'webp', 'pdf');
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Attach JPG, PNG, WEBP, or PDF only.');
        }
        $size = (int) $file->getSize();
        $orig = (string) $file->getClientName();
        $mime = $mime !== '' ? $mime : (string) $file->getClientMimeType();
        $brandId = max(1, $this->model->brandId($context));
        $relativeDir = 'uploads/sales/email/' . $brandId;
        $directory = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create upload folder.');
        }
        $newName = 'email_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($directory, $newName, true);
        $path = $relativeDir . '/' . $newName;
        return $this->attachFile($context, $templateId, $path, $orig !== '' ? $orig : $newName, $mime, $size);
    }

    public function attachFile(array $context, int $templateId, $path, $name, $mime = '', $size = 0): array
    {
        $this->assertManage($context);
        if ($templateId <= 0 || !$this->model->tableExists('sales_attachments')) {
            throw new \RuntimeException('Unable to store the attachment.');
        }
        $this->model->db()->table('sales_attachments')->insert(array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'entity_type' => 'email_template',
            'entity_id' => $templateId,
            'file_name' => $this->clip((string) $name, 255),
            'file_path' => $this->clip((string) $path, 500),
            'mime_type' => $this->clip((string) $mime, 120),
            'file_size' => (int) $size,
            'uploaded_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return $this->filesFor($context, $templateId);
    }

    protected function ensureMissingEvents(array $context): void
    {
        if (!$this->model->tableExists('sales_email_templates')) {
            return;
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        $rows = $this->model->db()->table('sales_email_templates')
            ->select('event_key')
            ->where('company_id', $company)
            ->where('brand_id', $brand)
            ->groupBy('event_key')
            ->get()->getResultArray();
        $have = array();
        foreach ($rows as $row) {
            $have[(string) ($row['event_key'] ?? '')] = true;
        }
        $grouped = array();
        foreach ($this->seedRows() as $row) {
            $grouped[$row['event_key']][] = $row;
        }
        foreach ($grouped as $event => $items) {
            if (!empty($have[$event])) {
                continue;
            }
            foreach ($items as $row) {
                $row['company_id'] = $company;
                $row['brand_id'] = $brand;
                $row['created_at'] = date('Y-m-d H:i:s');
                $this->model->db()->table('sales_email_templates')->insert($row);
            }
        }
    }

    protected function ensureNamedTemplates(array $context): void
    {
        if (!$this->model->tableExists('sales_email_templates')) {
            return;
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        $wanted = array(
            array('pi_send', 'Send PI', 'Proforma Invoice {{pi_number}} – {{company_name}}', '<p>Dear {{customer_name}},</p><p>Please find attached Proforma Invoice {{pi_number}} against Sales Order {{sales_order_number}} for your reference.</p><p>Kindly review the details and arrange the applicable advance payment as agreed.</p><p>Please contact us if any clarification is required.</p><p>Regards,<br>{{salesperson_name}}</p>'),
            array('pi_followup', 'Follow-up on Proforma Invoice', 'Follow-up on Proforma Invoice {{pi_number}}', '<p>Dear {{customer_name}},</p><p>We are following up regarding Proforma Invoice {{pi_number}} shared earlier.</p><p>Kindly confirm whether you have reviewed the PI and advise us regarding the payment status or any required clarification.</p><p>Regards,<br>{{salesperson_name}}</p>'),
        );
        foreach ($wanted as $item) {
            $exists = $this->model->db()->table('sales_email_templates')
                ->where('company_id', $company)
                ->where('brand_id', $brand)
                ->where('event_key', $item[0])
                ->where('name', $item[1])
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $this->model->db()->table('sales_email_templates')->insert(array(
                'company_id' => $company,
                'brand_id' => $brand,
                'event_key' => $item[0],
                'name' => $item[1],
                'subject' => $item[2],
                'body_html' => $item[3],
                'is_default' => 0,
                'is_active' => 1,
                'attach_document' => 1,
                'include_link' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function seed(array $context): void
    {
        if (!$this->model->tableExists('sales_email_templates')) {
            return;
        }
        $company = max(1, $this->model->companyId($context));
        $brand = max(1, $this->model->brandId($context));
        $count = $this->model->db()->table('sales_email_templates')->where('company_id', $company)->where('brand_id', $brand)->countAllResults();
        if ($count > 0) {
            return;
        }
        foreach ($this->seedRows() as $row) {
            $row['company_id'] = $company;
            $row['brand_id'] = $brand;
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_email_templates')->insert($row);
        }
    }

    protected function seedRows(): array
    {
        $rows = array();
        $catalog = array(
            array('quote_send', 'Professional', 'Quotation {{quotation_number}} — please review', '<p>Dear {{customer_name}},</p><p>Please find quotation <strong>{{quotation_number}}</strong> for {{quotation_amount}}.</p><p>Review it here: {{quotation_link}}</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 1),
            array('quote_send', 'Friendly', 'Your quotation {{quotation_number}} is ready', '<p>Hi {{customer_name}},</p><p>Your quotation {{quotation_number}} is ready. Amount {{quotation_amount}}.</p><p>{{quotation_link}}</p><p>Thanks,<br>{{salesperson_name}}</p>', 0, 1),
            array('quote_send', 'Short & Direct', 'Quotation {{quotation_number}}', '<p>Dear {{customer_name}},</p><p>Quotation {{quotation_number}} — {{quotation_amount}}.</p><p>{{quotation_link}}</p>', 0, 1),
            array('quote_followup', 'Gentle Reminder', 'Follow-up: Quotation {{quotation_number}}', '<p>Dear {{customer_name}},</p><p>Just checking in on quotation {{quotation_number}} ({{quotation_amount}}).</p><p>{{quotation_link}}</p><p>{{salesperson_name}}</p>', 1, 1),
            array('quote_followup', 'Professional Follow-Up', 'Following up on {{quotation_number}}', '<p>Dear {{customer_name}},</p><p>We are following up on quotation {{quotation_number}}.</p><p>{{quotation_link}}</p>', 0, 1),
            array('quote_followup', 'Urgent Expiry Reminder', 'Quotation {{quotation_number}} is awaiting your decision', '<p>Dear {{customer_name}},</p><p>Quotation {{quotation_number}} is still open. Amount {{quotation_amount}}.</p><p>{{quotation_link}}</p>', 0, 1),
            array('quote_thankyou', 'Simple Thank You', 'Thank you — quotation {{quotation_number}} accepted', '<p>Dear {{customer_name}},</p><p>Thank you for accepting {{quotation_number}}. We will proceed with the next step.</p><p>{{salesperson_name}}</p>', 1, 0),
            array('quote_thankyou', 'Premium Customer Thank You', 'Thank you for your business', '<p>Dear {{customer_name}},</p><p>We appreciate your confirmation of {{quotation_number}} for {{quotation_amount}}.</p>', 0, 0),
            array('pi_send', 'Standard Proforma', 'Proforma {{proforma_number}}', '<p>Dear {{customer_name}},</p><p>Proforma invoice {{proforma_number}} for {{proforma_amount}} is attached for your records.</p>', 1, 1),
            array('pi_followup', 'PI follow-up', 'Follow-up: Proforma {{proforma_number}}', '<p>Dear {{customer_name}},</p><p>Following up on proforma {{proforma_number}}.</p>', 1, 1),
            array('pi_thankyou', 'PI thank you', 'Thank you — proforma {{proforma_number}}', '<p>Dear {{customer_name}},</p><p>Thank you. Proforma {{proforma_number}} is confirmed.</p>', 1, 0),
            array('invoice_send', 'Standard Invoice', 'Invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Invoice {{invoice_number}} for {{invoice_amount}} is ready.</p>', 1, 1),
            array('invoice_reminder', 'Payment reminder', 'Reminder: Invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>This is a reminder for invoice {{invoice_number}} ({{invoice_amount}}).</p>', 1, 1),
            array('general_followup', 'General follow-up', 'Following up', '<p>Dear {{customer_name}},</p><p>Just following up. Please let me know if you need anything.</p><p>{{salesperson_name}}</p>', 1, 0),
            array('general_thankyou', 'General thank you', 'Thank you', '<p>Dear {{customer_name}},</p><p>Thank you. We look forward to working with you.</p>', 1, 0),
            array('inquiry_greeting', 'Greeting', 'Welcome, {{customer_name}}', '<p>Dear {{customer_name}},</p><p>Welcome, and thank you for getting in touch. We are glad to hear from you.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_availability', 'Free time', 'When are you free to talk?', '<p>Dear {{customer_name}},</p><p>I am following up on your inquiry. When are you free for a short call? Reply with a day and time that suits you.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_ack', 'Inquiry acknowledgement', 'We received your inquiry', '<p>Dear {{customer_name}},</p><p>Thank you for your inquiry. We have it, and we will come back with the next step.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_followup', 'Inquiry follow-up', 'Following up on your inquiry', '<p>Dear {{customer_name}},</p><p>I am following up on your inquiry. Please tell me if you need anything else from us.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_clarify', 'Requirement clarification', 'A few details on your requirement', '<p>Dear {{customer_name}},</p><p>Could you clarify the requirement so we can respond accurately?</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_info', 'Request for additional information', 'Information we still need', '<p>Dear {{customer_name}},</p><p>Please share the additional information we need to take this inquiry forward.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_intro', 'Sales introduction', 'Introduction from {{salesperson_name}}', '<p>Dear {{customer_name}},</p><p>I am writing to introduce our team and understand what you are looking for.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_followup', 'Sales follow-up', 'Following up', '<p>Dear {{customer_name}},</p><p>Just following up on our last conversation. Happy to continue whenever you are free.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_meeting', 'Meeting follow-up', 'After our meeting', '<p>Dear {{customer_name}},</p><p>Thank you for the meeting. I have noted the points we discussed and will follow them up.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_product', 'Product discussion', 'Regarding the product discussion', '<p>Dear {{customer_name}},</p><p>Sharing a short note on the product discussion. Tell me which option you want to take further.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_negotiation', 'Negotiation follow-up', 'Following up on our discussion', '<p>Dear {{customer_name}},</p><p>I am following up on the points still open in our discussion.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_awaiting', 'Awaiting customer response', 'Waiting to hear from you', '<p>Dear {{customer_name}},</p><p>We are waiting for your response so we can take the next step.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_reengage', 'Re-engagement', 'Shall we pick this up again?', '<p>Dear {{customer_name}},</p><p>It has been a while. Let me know if you would like to pick this up again.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_meeting', 'Meeting request', 'Can we schedule a meeting?', '<p>Dear {{customer_name}},</p><p>Could we schedule a short meeting? Please share a time that suits you.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_meeting_followup', 'Meeting follow-up', 'Following up after our meeting', '<p>Dear {{customer_name}},</p><p>Thank you for your time. This note records what we agreed to do next.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_checkin', 'Customer check-in', 'Checking in', '<p>Dear {{customer_name}},</p><p>Checking in to see how things are going and whether you need anything from us.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_requirement', 'New requirement follow-up', 'Following up on the new requirement', '<p>Dear {{customer_name}},</p><p>Following up on the new requirement you mentioned. Share any details we should include.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_document', 'Document request', 'Document request', '<p>Dear {{customer_name}},</p><p>Please share the document we discussed so we can continue.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_confirm', 'Order confirmation', 'Sales order {{sales_order_number}} confirmed', '<p>Dear {{customer_name}},</p><p>Sales order {{sales_order_number}} is confirmed. We will keep you informed of the next step.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_status', 'Order status update', 'Update on order {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Here is the current status of sales order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_modify', 'Order modification', 'Change on order {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>We have recorded a change on sales order {{sales_order_number}}. Please confirm that this matches what you expect.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_delivery', 'Delivery coordination', 'Delivery for order {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>We are coordinating delivery for sales order {{sales_order_number}}. Please share any site or timing constraints.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_cancel', 'Order cancellation', 'Order {{sales_order_number}} cancelled', '<p>Dear {{customer_name}},</p><p>Sales order {{sales_order_number}} has been cancelled. Contact us if this should be reopened.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pi_revised', 'Revised PI', 'Revised proforma invoice {{pi_number}}', '<p>Dear {{customer_name}},</p><p>Please review the revised proforma invoice {{pi_number}} for sales order {{sales_order_number}}. This is not a tax invoice.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pi_confirm', 'PI confirmation request', 'Please confirm proforma invoice {{pi_number}}', '<p>Dear {{customer_name}},</p><p>Please confirm proforma invoice {{pi_number}} for sales order {{sales_order_number}}, or tell us what should change.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pi_advance', 'Advance against PI', 'Advance against proforma invoice {{pi_number}}', '<p>Dear {{customer_name}},</p><p>Please arrange the agreed advance against proforma invoice {{pi_number}} for sales order {{sales_order_number}}. Amount on the PI: {{proforma_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pi_payment_reminder', 'PI payment reminder', 'Reminder: proforma invoice {{pi_number}}', '<p>Dear {{customer_name}},</p><p>This is a reminder for the payment agreed against proforma invoice {{pi_number}}. Outstanding recorded on the order: {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_advance', 'Advance payment request', 'Advance for order {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Please arrange the advance for sales order {{sales_order_number}}. Order value {{quotation_amount}}. Amount received so far {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_advance_followup', 'Advance payment follow-up', 'Follow-up on the advance for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Following up on the advance for sales order {{sales_order_number}}. Received so far {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_pending', 'Pending payment reminder', 'Pending payment for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>A balance of {{outstanding_amount}} is still open on sales order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_due', 'Payment due reminder', 'Payment due for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Payment of {{outstanding_amount}} is due for sales order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_overdue', 'Overdue payment follow-up', 'Overdue balance for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>The outstanding balance of {{outstanding_amount}} on sales order {{sales_order_number}} is overdue. Please advise the payment status.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_outstanding', 'Outstanding balance reminder', 'Outstanding balance {{outstanding_amount}}', '<p>Dear {{customer_name}},</p><p>The outstanding balance on sales order {{sales_order_number}} is {{outstanding_amount}}. Amount received: {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_partial', 'Partial payment follow-up', 'Partial payment received for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>We have recorded {{paid_amount}} against sales order {{sales_order_number}}. The remaining balance is {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_commitment', 'Payment commitment follow-up', 'Following up on the payment commitment', '<p>Dear {{customer_name}},</p><p>Following up on the payment commitment for sales order {{sales_order_number}}. The open balance is {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_thanks', 'Thank you for payment', 'Thank you for the payment', '<p>Dear {{customer_name}},</p><p>Thank you. We have recorded a payment of {{paid_amount}} on sales order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pod_request', 'POD request', 'Request for Proof of Delivery – Order {{sales_order_number}}', '<p>Dear {{recipient_name}},</p><p>As the delivery against Sales Order {{sales_order_number}} has been completed, we request you to share the signed Proof of Delivery (POD) for our records.</p><p>Delivery Reference: {{delivery_reference}}</p><p>Kindly provide the POD at your earliest convenience.</p><p>Thank you for your cooperation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pod_followup', 'POD follow-up', 'Follow-up – Pending POD for Order {{sales_order_number}}', '<p>Dear {{recipient_name}},</p><p>This is a follow-up regarding the pending Proof of Delivery for Sales Order {{sales_order_number}}.</p><p>Kindly share the signed delivery acknowledgement so we can complete our delivery documentation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pod_received', 'POD received', 'POD Received – Order {{sales_order_number}}', '<p>Dear {{recipient_name}},</p><p>Thank you for sharing the Proof of Delivery for Sales Order {{sales_order_number}}.</p><p>We acknowledge receipt of the document.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pod_second', 'Second POD reminder', 'Second reminder – POD for order {{sales_order_number}}', '<p>Dear {{recipient_name}},</p><p>The proof of delivery for shipment {{shipment_reference}} on order {{sales_order_number}} is still pending. Please share the signed copy.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_status', 'Inquiry status follow-up', 'Status of inquiry {{inquiry_number}}', '<p>Dear {{customer_name}},</p><p>This is a status update on inquiry {{inquiry_number}}. Tell us if anything has changed.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('inquiry_close', 'Inquiry closure', 'Closing inquiry {{inquiry_number}}', '<p>Dear {{customer_name}},</p><p>We are closing inquiry {{inquiry_number}}. Write back if you want it reopened.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('lead_close', 'Deal closure', 'Closing our discussion', '<p>Dear {{customer_name}},</p><p>We are closing this discussion for now. We can reopen it whenever you are ready.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_lead_ack', 'Lead acknowledgement', 'We received your enquiry', '<p>Dear {{contact_name}},</p><p>Thank you for getting in touch. We have noted your enquiry and will respond shortly.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_lead_intro', 'Lead introduction', 'Introduction from {{salesperson_name}}', '<p>Dear {{contact_name}},</p><p>I am {{salesperson_name}}. I wanted to introduce our team and understand what you need.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_lead_followup', 'Lead initial follow-up', 'Following up on your enquiry', '<p>Dear {{contact_name}},</p><p>Following up on your enquiry. Happy to continue when you have a moment.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_lead_interest', 'Product interest', 'Regarding your product interest', '<p>Dear {{contact_name}},</p><p>Thank you for the interest you showed. Tell me which product you want to discuss.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_lead_noresponse', 'No-response follow-up', 'Did you still want to continue?', '<p>Dear {{contact_name}},</p><p>I have not heard back. Let me know if you would like to continue or if I should close this.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_followup', 'Opportunity follow-up', 'Following up on {{company_name}}', '<p>Dear {{contact_name}},</p><p>Following up on the opportunity we have open with you.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_meeting', 'Opportunity meeting follow-up', 'After our meeting', '<p>Dear {{contact_name}},</p><p>Thank you for the meeting. I have noted the next step.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_demo', 'Demonstration follow-up', 'After the demonstration', '<p>Dear {{contact_name}},</p><p>Thank you for attending the demonstration. Tell me what you want to see next.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_proposal', 'Proposal discussion', 'Regarding the proposal', '<p>Dear {{contact_name}},</p><p>I am following up on the proposal discussion. Share any point you want changed.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_negotiation', 'Opportunity negotiation', 'Following up on the negotiation', '<p>Dear {{contact_name}},</p><p>Following up on the points still open in the negotiation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('crm_opp_reengage', 'Opportunity re-engagement', 'Shall we reopen this?', '<p>Dear {{contact_name}},</p><p>It has been a while. Let me know if you want to reopen this opportunity.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_product', 'Product information', 'Product information', '<p>Dear {{customer_name}},</p><p>Here is the product information we discussed. This note does not create a quotation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_relationship', 'Relationship follow-up', 'Checking in with {{company_name}}', '<p>Dear {{customer_name}},</p><p>Checking in to keep our relationship current. Tell me if a new requirement has come up.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('cust_custom', 'Custom email', 'Note from {{salesperson_name}}', '<p>Dear {{customer_name}},</p><p>Write your message below. This does not create an inquiry or a quotation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pi_pending', 'PI pending confirmation', 'Still waiting on proforma {{pi_number}}', '<p>Dear {{customer_name}},</p><p>We are still waiting for confirmation of proforma invoice {{pi_number}}. This is not a tax invoice.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_ack', 'Order acknowledgement', 'We have your order {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>We acknowledge sales order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('order_delivered', 'Delivery confirmation', 'Delivery confirmed for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Delivery of sales order {{sales_order_number}} is confirmed. Shipment {{shipment_reference}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('po_ack', 'PO received acknowledgement', 'Purchase order {{po_number}} received', '<p>Dear {{customer_name}},</p><p>We have received purchase order {{po_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('po_clarify', 'PO clarification', 'Clarification on purchase order {{po_number}}', '<p>Dear {{customer_name}},</p><p>Please clarify a point on purchase order {{po_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('po_missing', 'Missing PO information', 'Missing details on purchase order {{po_number}}', '<p>Dear {{customer_name}},</p><p>Purchase order {{po_number}} is missing a detail we need before we can proceed.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('po_amend', 'PO amendment request', 'Amendment to purchase order {{po_number}}', '<p>Dear {{customer_name}},</p><p>Please confirm the amendment to purchase order {{po_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('po_accept', 'PO acceptance', 'Purchase order {{po_number}} accepted', '<p>Dear {{customer_name}},</p><p>Purchase order {{po_number}} is accepted.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_send', 'Send contract', 'Contract {{contract_number}}', '<p>Dear {{customer_name}},</p><p>Please review contract {{contract_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_sign', 'Contract signature request', 'Signature needed on {{contract_number}}', '<p>Dear {{customer_name}},</p><p>Please sign contract {{contract_number}} and return it.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_followup', 'Contract follow-up', 'Follow-up on contract {{contract_number}}', '<p>Dear {{customer_name}},</p><p>Following up on contract {{contract_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_amend', 'Contract amendment', 'Amendment to contract {{contract_number}}', '<p>Dear {{customer_name}},</p><p>Please review the amendment to contract {{contract_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_renew', 'Contract renewal reminder', 'Renewal of contract {{contract_number}}', '<p>Dear {{customer_name}},</p><p>Contract {{contract_number}} is due for renewal. Tell us if you want to continue.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('contract_expiry', 'Contract expiry reminder', 'Contract {{contract_number}} is nearing expiry', '<p>Dear {{customer_name}},</p><p>Contract {{contract_number}} is nearing its end date.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('invoice_document', 'Send invoice', 'Invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Please find invoice {{invoice_number}} for {{invoice_amount}}. This is the tax invoice, not a proforma.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 1),
            array('invoice_corrected', 'Corrected invoice', 'Corrected invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Please use the corrected invoice {{invoice_number}} in place of the earlier copy.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 1),
            array('invoice_followup', 'Invoice follow-up', 'Follow-up on invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Following up on invoice {{invoice_number}}. The open balance is {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('invoice_clarify', 'Invoice clarification', 'Clarification on invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Please tell us which point on invoice {{invoice_number}} needs clarification.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('invoice_due', 'Upcoming due reminder', 'Invoice {{invoice_number}} is due {{payment_due_date}}', '<p>Dear {{customer_name}},</p><p>Invoice {{invoice_number}} for {{outstanding_amount}} is due on {{payment_due_date}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_request', 'Payment request', 'Payment request for invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Please arrange {{outstanding_amount}} against invoice {{invoice_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_due_today', 'Payment due today', 'Invoice {{invoice_number}} is due today', '<p>Dear {{customer_name}},</p><p>Invoice {{invoice_number}} for {{outstanding_amount}} is due today.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_overdue_second', 'Second overdue reminder', 'Second reminder: invoice {{invoice_number}} is overdue', '<p>Dear {{customer_name}},</p><p>This is a second reminder. Invoice {{invoice_number}} still has {{outstanding_amount}} overdue.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_status', 'Payment status request', 'Payment status for invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Please tell us the payment status of invoice {{invoice_number}}. The open balance on record is {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_escalate', 'Collection escalation', 'Escalation: invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>Invoice {{invoice_number}} remains unpaid. The outstanding amount is {{outstanding_amount}}. Please advise how this will be settled.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_partial_ack', 'Partial payment acknowledgement', 'Partial payment recorded for {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>We have recorded {{paid_amount}} against invoice {{invoice_number}}. The remaining balance is {{outstanding_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_balance', 'Remaining balance reminder', 'Remaining balance on {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>A balance of {{outstanding_amount}} remains on invoice {{invoice_number}} after the partial payment of {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_discrepancy', 'Payment discrepancy', 'Payment difference on {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>The amount we recorded does not match the payment you described for invoice {{invoice_number}}. Received {{paid_amount}}. Open balance {{outstanding_amount}}. Please clarify.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_received', 'Payment received acknowledgement', 'Payment received for {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>We acknowledge the payment recorded against invoice {{invoice_number}}. Amount received: {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('pay_receipt', 'Receipt sharing', 'Receipt for invoice {{invoice_number}}', '<p>Dear {{customer_name}},</p><p>A receipt is on file for invoice {{invoice_number}}. Amount received: {{paid_amount}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ship_dispatch', 'Dispatch notification', 'Shipment dispatched for {{sales_order_number}}', '<p>Dear {{customer_name}},</p><p>Shipment {{shipment_reference}} for order {{sales_order_number}} has been dispatched. This is not a delivery confirmation.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ship_status', 'Shipment status update', 'Status of shipment {{shipment_reference}}', '<p>Dear {{customer_name}},</p><p>Here is the current status of shipment {{shipment_reference}} for order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ship_delay', 'Delivery delay', 'Delay on shipment {{shipment_reference}}', '<p>Dear {{customer_name}},</p><p>Shipment {{shipment_reference}} for order {{sales_order_number}} is delayed. We will confirm once it is delivered.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_ack', 'Return acknowledgement', 'Return request received', '<p>Dear {{customer_name}},</p><p>We have received the return request for order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_instructions', 'Return instructions', 'How to send the return', '<p>Dear {{customer_name}},</p><p>Please follow the agreed return instructions for order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_approve', 'Return approval', 'Return approved', '<p>Dear {{customer_name}},</p><p>The return for order {{sales_order_number}} is approved.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_reject', 'Return rejection', 'Return not approved', '<p>Dear {{customer_name}},</p><p>The return for order {{sales_order_number}} was not approved. Contact us if you want this reviewed.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_pickup', 'Pickup coordination', 'Pickup for the return', '<p>Dear {{customer_name}},</p><p>We are arranging pickup for the return on order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_status', 'Return status update', 'Status of your return', '<p>Dear {{customer_name}},</p><p>Here is the current status of the return for order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('ret_refund', 'Refund status update', 'Refund status', '<p>Dear {{customer_name}},</p><p>This note is about the refund status recorded for order {{sales_order_number}}. It does not create a finance entry.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_thanks', 'Thank you for purchase', 'Thank you for your purchase', '<p>Dear {{customer_name}},</p><p>Thank you for the purchase on order {{sales_order_number}}.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_checkin', 'After-sales check-in', 'How is everything after delivery?', '<p>Dear {{customer_name}},</p><p>Checking in after the purchase. Tell us if you need any service.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_ack', 'Service request acknowledgement', 'We have your service request', '<p>Dear {{customer_name}},</p><p>We have noted the service request and will update you on this case.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_status', 'Service status update', 'Update on your service request', '<p>Dear {{customer_name}},</p><p>Here is the current status of your service request.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_resolve', 'Resolution follow-up', 'Following up after the resolution', '<p>Dear {{customer_name}},</p><p>Following up after the service update. Tell us if anything is still open.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('support_feedback', 'Customer feedback request', 'How did we do?', '<p>Dear {{customer_name}},</p><p>Please tell us how the service went. A short reply is enough.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('camp_festival', 'Festival greeting', 'Greetings from our team', '<p>Dear {{customer_name}},</p><p>Season’s greetings from our team. This is a promotional note. Reply if you would like these messages to stop.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('camp_announce', 'Product announcement', 'A product update', '<p>Dear {{customer_name}},</p><p>We have a product update to share. This is a promotional note. Reply if you would like these messages to stop.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('camp_promo', 'Promotional campaign', 'An offer from our team', '<p>Dear {{customer_name}},</p><p>Here is a promotional note. It is not a quotation or an invoice. Reply if you would like these messages to stop.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('camp_newsletter', 'Newsletter', 'News from our team', '<p>Dear {{customer_name}},</p><p>Here is our newsletter. Reply if you would like these messages to stop.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
            array('camp_launch', 'Product launch', 'A new product', '<p>Dear {{customer_name}},</p><p>We are introducing a new product. This is not a quotation. Reply if you would like these messages to stop.</p><p>Regards,<br>{{salesperson_name}}</p>', 1, 0),
        );
        foreach ($catalog as $i => $item) {
            $rows[] = array(
                'event_key' => $item[0],
                'name' => $item[1],
                'subject' => $item[2],
                'body_html' => $item[3],
                'is_default' => $item[4],
                'is_active' => 1,
                'attach_document' => $item[5],
                'include_link' => 1,
            );
        }
        return $rows;
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'event_key' => (string) ($row['event_key'] ?? ''),
            'event_label' => (string) ($this->events()[$row['event_key'] ?? ''] ?? ($row['event_key'] ?? '')),
            'name' => (string) ($row['name'] ?? ''),
            'subject' => (string) ($row['subject'] ?? ''),
            'body_html' => (string) ($row['body_html'] ?? ''),
            'is_default' => !empty($row['is_default']),
            'is_active' => !empty($row['is_active']),
            'sales_type' => (string) ($row['sales_type'] ?? ''),
            'attach_document' => !empty($row['attach_document']),
            'include_link' => array_key_exists('include_link', $row) ? !empty($row['include_link']) : true,
            'layout' => $this->decodeLayout($row['layout_json'] ?? ''),
            'files' => $this->filesFor(array('company_id' => $row['company_id'] ?? 0, 'brand_id' => $row['brand_id'] ?? 0), (int) ($row['id'] ?? 0)),
        );
    }

    public function galleryHtml($layout): string
    {
        $layout = is_array($layout) ? $layout : $this->decodeLayout($layout);
        $html = '';
        $images = isset($layout['images']) && is_array($layout['images']) ? $layout['images'] : array();
        $docs = isset($layout['docs']) && is_array($layout['docs']) ? $layout['docs'] : array();
        $shown = array();
        foreach ($images as $img) {
            $url = trim((string) ($img['url'] ?? ''));
            if ($url === '' || strpos($url, 'blob:') === 0 || strpos($url, 'data:') === 0) {
                $url = trim((string) ($img['path'] ?? ''));
            }
            $url = $this->publicUrl($url);
            if ($url === '') {
                continue;
            }
            $size = (string) ($img['size'] ?? 'md');
            $fit = (string) ($img['fit'] ?? 'cover');
            $zoom = (int) ($img['zoom'] ?? 100);
            if ($zoom < 70) {
                $zoom = 70;
            }
            if ($zoom > 220) {
                $zoom = 220;
            }
            $width = $size === 'sm' ? '160px' : ($size === 'lg' ? '100%' : '280px');
            $height = $size === 'sm' ? '120px' : ($size === 'lg' ? '360px' : '200px');
            $objectFit = $fit === 'contain' ? 'contain' : 'cover';
            $shown[] = '<td style="padding:6px;vertical-align:top;width:33%"><div style="overflow:hidden;border-radius:10px;max-width:' . $width . '"><img src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="" style="width:100%;height:' . $height . ';object-fit:' . $objectFit . ';object-position:center;transform:scale(' . ($zoom / 100) . ');display:block" /></div></td>';
        }
        if ($shown) {
            $rows = array_chunk($shown, 3);
            $html .= '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-top:16px;border-collapse:collapse">';
            foreach ($rows as $rowCells) {
                $html .= '<tr>' . implode('', $rowCells) . '</tr>';
            }
            $html .= '</table>';
        }
        foreach ($docs as $doc) {
            $url = trim((string) ($doc['url'] ?? ''));
            if ($url === '' || strpos($url, 'blob:') === 0 || strpos($url, 'data:') === 0) {
                $url = trim((string) ($doc['path'] ?? ''));
            }
            $url = $this->publicUrl($url);
            $name = trim((string) ($doc['name'] ?? 'Document'));
            if ($url === '') {
                continue;
            }
            $html .= '<p style="margin:10px 0 0;font-size:13px">Document: <a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</a></p>';
        }
        return $html;
    }

    protected function decodeLayout($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        $raw = trim((string) $raw);
        if ($raw === '') {
            return array('image_slots' => 3, 'doc_slots' => 1, 'images' => array(), 'docs' => array());
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : array('image_slots' => 3, 'doc_slots' => 1, 'images' => array(), 'docs' => array());
    }

    protected function encodeLayout($value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : array();
        }
        if (!is_array($value)) {
            $value = array();
        }
        $images = array();
        foreach ((isset($value['images']) && is_array($value['images'])) ? $value['images'] : array() as $img) {
            if (!is_array($img)) {
                continue;
            }
            $url = (string) ($img['url'] ?? '');
            if (strpos($url, 'blob:') === 0 || strpos($url, 'data:') === 0) {
                $url = (string) ($img['path'] ?? '');
            }
            $images[] = array(
                'url' => $this->clip($url, 500),
                'path' => $this->clip((string) ($img['path'] ?? ''), 500),
                'orig_url' => $this->clip((strpos((string) ($img['orig_url'] ?? ''), 'blob:') === 0 || strpos((string) ($img['orig_url'] ?? ''), 'data:') === 0) ? '' : (string) ($img['orig_url'] ?? ''), 500),
                'orig_path' => $this->clip((string) ($img['orig_path'] ?? ''), 500),
                'name' => $this->clip((string) ($img['name'] ?? ''), 255),
                'file_id' => (int) ($img['file_id'] ?? 0),
                'size' => in_array(($img['size'] ?? ''), array('sm', 'md', 'lg'), true) ? $img['size'] : 'md',
                'fit' => (($img['fit'] ?? '') === 'contain') ? 'contain' : 'cover',
                'zoom' => max(70, min(220, (int) ($img['zoom'] ?? 100))),
            );
        }
        $docs = array();
        foreach ((isset($value['docs']) && is_array($value['docs'])) ? $value['docs'] : array() as $doc) {
            if (!is_array($doc)) {
                continue;
            }
            $docUrl = (string) ($doc['url'] ?? '');
            if (strpos($docUrl, 'blob:') === 0 || strpos($docUrl, 'data:') === 0) {
                $docUrl = (string) ($doc['path'] ?? '');
            }
            $docs[] = array(
                'url' => $this->clip($docUrl, 500),
                'path' => $this->clip((string) ($doc['path'] ?? ''), 500),
                'name' => $this->clip((string) ($doc['name'] ?? ''), 255),
                'file_id' => (int) ($doc['file_id'] ?? 0),
            );
        }
        $encoded = json_encode(array(
            'image_slots' => max(0, min(8, (int) ($value['image_slots'] ?? count($images)))),
            'doc_slots' => max(0, min(5, (int) ($value['doc_slots'] ?? count($docs)))),
            'images' => $images,
            'docs' => $docs,
        ));
        return is_string($encoded) ? $encoded : '';
    }

    public function get(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_email_templates')) {
            return null;
        }
        $b = $this->model->db()->table('sales_email_templates');
        $this->model->applyTenant($b, $context);
        $row = $b->where('id', $id)->get()->getRowArray();
        return $row ? $this->dto($row) : null;
    }

    public function importBulk(array $context, array $payload): array
    {
        $items = array();
        if (isset($payload['items']) && is_array($payload['items'])) {
            $items = $payload['items'];
        } elseif (isset($payload[0]) && is_array($payload[0])) {
            $items = $payload;
        }
        $saved = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            unset($item['id']);
            if (empty($item['name'])) {
                continue;
            }
            if (!isset($item['layout_json']) && isset($item['layout'])) {
                $item['layout_json'] = $item['layout'];
            }
            $saved[] = $this->save($context, $item);
        }
        if (!$saved) {
            throw new \InvalidArgumentException('No valid templates in this file.');
        }
        return array('count' => count($saved), 'items' => $saved);
    }

    public function applyDefault(array $context, int $id): array
    {
        $found = $this->get($context, $id);
        if (!$found) {
            throw new \InvalidArgumentException('Email template not found.');
        }
        return $this->save($context, array(
            'id' => $id,
            'event_key' => $found['event_key'],
            'name' => $found['name'],
            'subject' => $found['subject'],
            'body_html' => $found['body_html'],
            'layout_json' => $found['layout'],
            'is_default' => 1,
            'attach_document' => !empty($found['attach_document']),
            'include_link' => !empty($found['include_link']),
        ));
    }

    protected function eventKey($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'follow_up' || $value === 'follow-up') {
            $value = 'quote_followup';
        }
        if ($value === 'quotation' || $value === 'quote') {
            $value = 'quote_send';
        }
        if (!isset($this->events()[$value])) {
            return 'quote_send';
        }
        return $value;
    }

    protected function sanitize($html): string
    {
        $html = (string) $html;
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><h1><h2><h3><img><span><div><table><tr><td><th><blockquote>';
        $html = strip_tags($html, $allowed);
        if (trim($html) !== '' && strpos($html, '<') === false) {
            $parts = preg_split("/\r\n|\n|\r/", $html);
            $wrapped = array();
            foreach ($parts as $part) {
                $wrapped[] = '<p>' . htmlspecialchars($part, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            $html = implode('', $wrapped);
        }
        return $html;
    }

    protected function clip($value, $max): string
    {
        $value = trim((string) $value);
        if (strlen($value) > $max) {
            return substr($value, 0, $max);
        }
        return $value;
    }

    protected function publicUrl($path): string
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '') {
            return '';
        }
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            return $path;
        }
        $base = '';
        try {
            $app = config('App');
            $base = rtrim((string) ($app->baseURL ?? ''), '/');
        } catch (\Throwable $e) {
            $base = '';
        }
        $base = preg_replace('#/index\.php$#i', '', $base);
        if ($base === '') {
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
            $base = ($https ? 'https://' : 'http://') . $host;
        }
        return $base . '/' . $path;
    }

    protected function clearDefault(array $context, $event): void
    {
        $b = $this->model->db()->table('sales_email_templates');
        $this->model->applyTenant($b, $context);
        $b->where('event_key', $event)->update(array('is_default' => 0));
    }

    protected function assertView(array $context): void
    {
        if ($this->access->can($context, 'quotations.view') || $this->access->can($context, 'settings.manage') || $this->access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'settings.manage');
    }

    protected function assertManage(array $context): void
    {
        if ($this->access->can($context, 'settings.manage') || $this->access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'settings.manage');
    }
}

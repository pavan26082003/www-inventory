<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * System quotation / follow-up emails with Accept and Reject links.
 * PHP 7.4 compatible.
 */
class SalesEmailService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    protected function assertEmailRead(array $context, $kind)
    {
        if ($this->isInquiryNote($kind) || $this->isContextEvent($kind)) {
            if ($this->access->can($context, 'leads.view') || $this->access->can($context, 'quotations.view') || $this->access->can($context, 'sales.*')) {
                return;
            }
            $this->access->assertCan($context, 'leads.view');
            return;
        }
        $this->access->assertCan($context, 'quotations.view');
    }

    protected function assertEmailSend(array $context, $kind)
    {
        if ($this->isInquiryNote($kind) || $this->isContextEvent($kind)) {
            if ($this->access->can($context, 'leads.edit') || $this->access->can($context, 'quotations.edit') || $this->access->can($context, 'sales.*')) {
                return;
            }
            $this->access->assertCan($context, 'leads.edit');
            return;
        }
        $this->access->assertCan($context, 'quotations.edit');
    }

    public function compose(array $context, array $payload = array()): array
    {
        $kind = $this->normalizeKind($payload['kind'] ?? '');
        $this->assertEmailRead($context, $kind);
        if ($this->isInquiryNote($kind)) {
            $routed = $this->routeSharedNote($payload, $kind);
            if ($routed !== null) {
                return $this->composeContextNote($context, $payload, $routed);
            }
            return $this->composeInquiryNote($context, $payload, $kind);
        }
        if ($this->isContextEvent($kind)) {
            return $this->composeContextNote($context, $payload, $kind);
        }
        if ($kind === 'proforma' || (strpos($kind, 'pi_') === 0 && trim((string) ($payload['proforma'] ?? ($payload['proforma_id'] ?? ''))) !== '')) {
            $piRef = trim((string) ($payload['proforma'] ?? ($payload['proforma_id'] ?? '')));
            if ($piRef === '') {
                throw new \InvalidArgumentException('No proforma invoice is available for this record. Create the PI before sending it.');
            }
            return $this->composeProforma($context, $payload);
        }
        $resolved = $this->resolve($context, $payload);
        $note = trim((string) ($payload['note'] ?? ''));
        $to = $this->resolveTo($resolved, $payload);
        $quotes = new SalesQuotationService();
        $accepted = $this->acceptedQuote($resolved);
        if ($accepted) {
            if ($kind !== 'invoice' && $kind !== 'follow_up') {
                $kind = 'invoice';
            }
            $built = $this->acceptedLeadMessage($accepted, $kind, $note);
            $over = $this->overlayTemplate($context, $kind, $this->templateRowForQuote($accepted), $built['subject'], $built['html'], $payload);
            return array(
                'to' => $to,
                'subject' => $over['subject'],
                'kind' => $kind,
                'note' => $note,
                'html' => $over['html'],
                'quote' => $quotes->toDto($accepted),
                'related' => $resolved['related'],
                'will_create_quote' => false,
                'quotation_locked' => true,
                'template_id' => (int) ($payload['template_id'] ?? 0),
                'email_templates' => $this->templatesForKind($context, $kind),
            );
        }
        $note = $this->defaultNote($kind, $note);

        if ($resolved['quote']) {
            $row = $resolved['quote'];
            $subject = $this->subjectFor($kind, (string) $row['quote_no']);
            $html = $quotes->previewHtml($row, $note, $kind);
            $over = $this->overlayTemplate($context, $kind, $row, $subject, $html, $payload);
            $subject = $over['subject'];
            $html = $over['html'];
            return array(
                'to' => $to,
                'subject' => $subject,
                'kind' => $kind,
                'note' => $note,
                'html' => $html,
                'quote' => $quotes->toDto($row),
                'related' => $resolved['related'],
                'will_create_quote' => false,
                'template_id' => (int) ($payload['template_id'] ?? 0),
                'email_templates' => $this->templatesForKind($context, $kind),
            );
        }

        $synthetic = $this->syntheticQuoteRow($resolved, $payload, $to);
        $subject = $this->subjectFor($kind, (string) $synthetic['quote_no']);
        $html = $quotes->previewHtml($synthetic, $note, $kind);
        return array(
            'to' => $to,
            'subject' => $subject,
            'kind' => $kind,
            'note' => $note,
            'html' => $html,
            'quote' => null,
            'related' => $resolved['related'],
            'will_create_quote' => true,
            'preview_customer' => (string) $synthetic['title'],
            'preview_total' => (float) $synthetic['total_amount'],
            'template_id' => (int) ($payload['template_id'] ?? 0),
            'email_templates' => $this->templatesForKind($context, $kind),
        );
    }

    public function send(array $context, array $payload = array()): array
    {
        $kind = $this->normalizeKind($payload['kind'] ?? '');
        $this->assertEmailSend($context, $kind);
        if ($this->isContextEvent($kind)) {
            return $this->sendContextNote($context, $payload, $kind);
        }
        $proformaRef = trim((string) ($payload['proforma'] ?? ($payload['proforma_id'] ?? '')));
        if ($kind === 'proforma' || (strpos($kind, 'pi_') === 0 && $proformaRef !== '')) {
            return (new SalesProformaService())->send($context, $proformaRef, $payload);
        }
        if (strpos($kind, 'pi_') === 0) {
            throw new \InvalidArgumentException('No proforma invoice is available for this record. Create the PI before sending it.');
        }
        if ($this->isInquiryNote($kind)) {
            $routed = $this->routeSharedNote($payload, $kind);
            if ($routed !== null) {
                return $this->sendContextNote($context, $payload, $routed);
            }
            return $this->sendInquiryNote($context, $payload, $kind);
        }
        $resolved = $this->resolve($context, $payload);
        $note = trim((string) ($payload['note'] ?? ''));
        $to = $this->resolveTo($resolved, $payload);
        if ($to === '') {
            throw new \InvalidArgumentException('Customer email is required.');
        }

        $quotes = new SalesQuotationService();
        $accepted = $this->acceptedQuote($resolved);
        if ($accepted) {
            if ($kind !== 'invoice' && $kind !== 'follow_up') {
                throw new \InvalidArgumentException('This quotation is already accepted. Send an invoice or a follow-up to this lead. Another quotation is not sent.');
            }
            return $this->sendAcceptedLeadEmail($context, $accepted, $kind, $to, $note, $payload);
        }
        $note = $this->defaultNote($kind, $note);
        $quoteId = 0;
        if ($resolved['quote']) {
            $quoteId = (int) $resolved['quote']['id'];
        } else {
            $created = $this->createQuote($context, $resolved, $payload, $to);
            $quoteId = (int) ($created['numeric_id'] ?? 0);
        }
        if ($quoteId <= 0) {
            throw new \RuntimeException('Unable to prepare the quotation email.');
        }

        $sendPayload = $payload;
        $sendPayload['to'] = $to;
        $sendPayload['note'] = $note;
        $sendPayload['kind'] = $kind;
        return $quotes->send($context, $quoteId, $sendPayload);
    }

    protected function resolve(array $context, array $payload): array
    {
        $quotes = new SalesQuotationService();
        $opps = new SalesOpportunityService();
        $quote = null;
        $deal = null;
        $lead = null;

        $quoteRef = trim((string) ($payload['quote'] ?? ($payload['quote_id'] ?? '')));
        if ($quoteRef !== '') {
            $quote = $quotes->findByRef($context, $quoteRef);
        }

        $oppRef = trim((string) ($payload['opp'] ?? ($payload['opportunity'] ?? ($payload['related'] ?? ''))));
        $inqRef = trim((string) ($payload['inquiry'] ?? ($payload['lead'] ?? '')));
        if ($oppRef !== '' && strpos($oppRef, 'INQ') === 0) {
            $inqRef = $oppRef;
            $oppRef = '';
        }

        if ($oppRef !== '') {
            $deal = $opps->findByRef($context, $oppRef);
            if (!$quote && $deal) {
                $quote = $quotes->findLatestForDeal($context, (int) $deal['id']);
            }
        }

        if ($inqRef !== '' && $this->model->tableExists('sales_leads')) {
            $builder = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($builder, $context);
            if (is_numeric($inqRef) && strpos($inqRef, '-') === false) {
                $builder->where('id', (int) $inqRef);
            } else {
                $builder->groupStart()->where('lead_no', $inqRef)->orWhere('id', (int) $inqRef)->groupEnd();
            }
            $lead = $builder->get()->getRowArray() ?: null;
            if (!$quote && $lead) {
                $quote = $quotes->findLatestForLead($context, (int) $lead['id']);
            }
            if (!$deal && $lead && !empty($lead['converted_deal_id']) && method_exists($opps, 'find')) {
                $deal = $opps->find($context, (int) $lead['converted_deal_id']);
            }
        }

        $related = array(
            'opp' => $deal ? (string) $deal['deal_no'] : $oppRef,
            'inquiry' => $lead ? (string) ($lead['lead_no'] ?? $inqRef) : $inqRef,
            'quote' => $quote ? (string) $quote['quote_no'] : $quoteRef,
        );

        return array(
            'quote' => $quote,
            'deal' => $deal,
            'lead' => $lead,
            'related' => $related,
        );
    }

    protected function createQuote(array $context, array $resolved, array $payload, $to): array
    {
        $quotes = new SalesQuotationService();
        $deal = $resolved['deal'];
        $lead = $resolved['lead'];
        $title = trim((string) ($payload['customer'] ?? ($payload['title'] ?? '')));
        if ($title === '' && $deal) {
            $title = (string) ($deal['name'] ?? 'Quotation');
        }
        if ($title === '' && $lead) {
            $title = (string) ($lead['company_name'] ?? ($lead['name'] ?? 'Quotation'));
        }
        if ($title === '') {
            $title = 'Quotation';
        }
        $amount = $payload['amount'] ?? ($payload['total'] ?? null);
        if ($amount === null && $deal) {
            $amount = $deal['won_amount'] ?? ($deal['amount'] ?? 0);
        }
        if ($amount === null && $lead) {
            $amount = $lead['budget'] ?? ($lead['estimated_value'] ?? 0);
        }

        return $quotes->create($context, array(
            'title' => $title,
            'customer' => $title,
            'deal_id' => $deal ? (int) $deal['id'] : 0,
            'account_id' => $deal ? (int) ($deal['account_id'] ?? 0) : 0,
            'lead_id' => $lead ? (int) $lead['id'] : ($deal ? (int) ($deal['lead_id'] ?? 0) : 0),
            'amount' => $amount ?: 0,
            'email' => $to,
            'to' => $to,
            'status' => 'Draft',
        ));
    }

    protected function resolveTo(array $resolved, array $payload): string
    {
        $candidates = array(
            $payload['to'] ?? '',
            $payload['email'] ?? '',
        );
        if ($resolved['quote']) {
            $candidates[] = $resolved['quote']['customer_email'] ?? '';
        }
        foreach ($candidates as $value) {
            $email = $this->normalizeEmail($value);
            if ($email !== '') {
                return $email;
            }
        }
        if ($resolved['quote']) {
            return (new SalesQuotationService())->resolveCustomerEmail($resolved['quote'], $payload);
        }
        if ($resolved['deal']) {
            $email = $this->emailFromDeal($resolved['deal']);
            if ($email !== '') {
                return $email;
            }
        }
        if ($resolved['lead']) {
            $email = $this->normalizeEmail($resolved['lead']['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }
        $name = trim((string) ($payload['customer'] ?? ''));
        if ($name !== '' && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')
                ->groupStart()
                    ->where('name', $name)
                    ->orWhere('account_no', $name)
                ->groupEnd()
                ->get()->getRowArray();
            $email = $this->normalizeEmail($acc['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }
        return '';
    }

    protected function emailFromDeal(array $deal): string
    {
        $accountId = (int) ($deal['account_id'] ?? 0);
        if ($accountId > 0 && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
            $email = $this->normalizeEmail($acc['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }
        $leadId = (int) ($deal['lead_id'] ?? 0);
        if ($leadId > 0 && $this->model->tableExists('sales_leads')) {
            $lead = $this->model->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
            $email = $this->normalizeEmail($lead['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }
        return '';
    }

    protected function syntheticQuoteRow(array $resolved, array $payload, $to): array
    {
        $deal = $resolved['deal'];
        $lead = $resolved['lead'];
        $title = trim((string) ($payload['customer'] ?? ''));
        if ($title === '' && $deal) {
            $title = (string) ($deal['name'] ?? 'Customer');
        }
        if ($title === '' && $lead) {
            $title = (string) ($lead['company_name'] ?? ($lead['name'] ?? 'Customer'));
        }
        $amount = (float) ($payload['amount'] ?? ($payload['total'] ?? 0));
        if ($amount <= 0 && $deal) {
            $amount = (float) ($deal['won_amount'] ?? ($deal['amount'] ?? 0));
        }
        if ($amount <= 0 && $lead) {
            $amount = (float) ($lead['budget'] ?? 0);
        }
        $quoteNo = trim((string) ($resolved['related']['quote'] ?? ''));
        if ($quoteNo === '') {
            $quoteNo = 'QT-NEW';
        }
        return array(
            'id' => 0,
            'quote_no' => $quoteNo,
            'title' => $title !== '' ? $title : 'Customer',
            'total_amount' => $amount,
            'valid_until' => '',
            'payment_terms' => '',
            'brand_id' => $deal ? (int) ($deal['brand_id'] ?? 0) : 0,
            'public_token' => 'preview',
            'customer_email' => $to,
        );
    }

    protected function isAcceptedQuote(?array $quote): bool
    {
        if (!$quote) {
            return false;
        }
        $status = (string) ($quote['status'] ?? '');
        if (in_array($status, array('Accepted', 'Converted to Order'), true)) {
            return true;
        }
        return strcasecmp((string) ($quote['customer_response'] ?? ''), 'Lead accepted') === 0;
    }

    protected function acceptedQuote(array $resolved): ?array
    {
        if ($this->isAcceptedQuote($resolved['quote'])) {
            return $resolved['quote'];
        }
        $dealId = $resolved['deal'] ? (int) ($resolved['deal']['id'] ?? 0) : 0;
        $leadId = $resolved['lead'] ? (int) ($resolved['lead']['id'] ?? 0) : 0;
        if ($dealId <= 0 && $resolved['quote']) {
            $dealId = (int) ($resolved['quote']['deal_id'] ?? 0);
        }
        if ($leadId <= 0 && $resolved['quote']) {
            $leadId = (int) ($resolved['quote']['lead_id'] ?? 0);
        }
        if ($dealId <= 0 && $leadId <= 0) {
            return null;
        }
        if (!$this->model->tableExists('sales_quotes')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes');
        if ($dealId > 0) {
            $builder->where('deal_id', $dealId);
        } else {
            $builder->where('lead_id', $leadId);
        }
        $rows = $builder->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($rows as $row) {
            if ($this->isAcceptedQuote($row)) {
                return $row;
            }
        }
        return null;
    }

    protected function sendAcceptedLeadEmail(array $context, array $quote, $kind, $to, $note, array $payload = array()): array
    {
        $built = $this->acceptedLeadMessage($quote, $kind, $note);
        $over = $this->overlayTemplate($context, $kind, $this->templateRowForQuote($quote), $built['subject'], $built['html'], $payload);
        $customSubject = trim((string) ($payload['subject'] ?? ''));
        $built['subject'] = $customSubject !== '' ? $customSubject : $over['subject'];
        $built['html'] = $over['html'];
        $mail = new SalesMailService();
        $brandId = (int) ($quote['brand_id'] ?? 0);
        if ($brandId <= 0) {
            $brandId = (int) ($context['brand_id'] ?? 0);
        }
        $salesperson = (string) ($context['display_name'] ?? 'Sales');
        $sent = $mail->sendHtml($brandId, $to, $built['subject'], $built['html'], $built['alt'], $built['files'], array('from_name' => $salesperson));
        $now = date('Y-m-d H:i:s');
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => $kind === 'invoice' ? 'invoice' : 'quotation',
            'entity_id' => (int) ($built['entity_id'] ?? $quote['id']),
            'entity_ref' => (string) ($built['entity_ref'] ?? $quote['quote_no']),
            'kind' => $kind,
            'to_email' => $to,
            'subject' => $built['subject'],
            'body_html' => $built['html'],
            'body_text' => $built['alt'],
            'pdf_path' => (string) ($built['files'][0] ?? ''),
            'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
            'provider_message' => (string) ($sent['message'] ?? ''),
            'salesperson_name' => $salesperson,
            'from_email' => (string) ($sent['data']['from_email'] ?? ''),
            'from_name' => $salesperson,
            'sent_at' => $now,
        ));
        if (empty($sent['success'])) {
            throw new \RuntimeException((string) ($sent['message'] ?? 'Unable to send the email.'));
        }
        $dto = (new SalesQuotationService())->get($context, (int) $quote['id']);
        $dto['sent_to'] = $to;
        $dto['email_kind'] = $kind;
        return $dto;
    }

    /**
     * @return array{subject:string,html:string,alt:string,files:array,entity_id:int,entity_ref:string}
     */
    protected function acceptedLeadMessage(array $quote, $kind, $note): array
    {
        $quoteNo = (string) ($quote['quote_no'] ?? '');
        $buyer = (string) ($quote['title'] ?? 'Customer');
        $commercial = $this->commercialForAcceptedQuote($quote);
        $note = trim((string) $note);
        $noteHtml = $note !== ''
            ? '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>'
            : '';
        $buyerHtml = htmlspecialchars($buyer, ENT_QUOTES, 'UTF-8');
        $quoteHtml = htmlspecialchars($quoteNo, ENT_QUOTES, 'UTF-8');
        if ($kind === 'invoice') {
            $inv = $commercial['invoice'];
            $invNo = $inv ? (string) ($inv['invoice_no'] ?? '') : '';
            $amount = $inv ? (float) ($inv['total_amount'] ?? 0) : (float) $commercial['amount'];
            $due = $inv ? (string) ($inv['due_date'] ?? '') : '';
            $balance = $inv ? (float) ($inv['balance_amount'] ?? $inv['outstanding_amount'] ?? $amount) : $amount;
            $orderNo = $commercial['order'] ? (string) ($commercial['order']['order_no'] ?? '') : '';
            $subject = $invNo !== '' ? ('Invoice ' . $invNo) : ('Invoice for quotation ' . $quoteNo);
            $body = '<p style="margin:0 0 12px;font-size:14px;">Dear <strong>' . $buyerHtml . '</strong>,</p>'
                . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">This email is the invoice for the quotation you accepted. It is not a new quotation.</p>'
                . $noteHtml
                . '<p style="margin:0;font-size:14px;line-height:1.7;">'
                . '<strong>Quotation:</strong> ' . $quoteHtml . '<br>'
                . ($orderNo !== '' ? '<strong>Sales order:</strong> ' . htmlspecialchars($orderNo, ENT_QUOTES, 'UTF-8') . '<br>' : '')
                . ($invNo !== '' ? '<strong>Invoice:</strong> ' . htmlspecialchars($invNo, ENT_QUOTES, 'UTF-8') . '<br>' : '<strong>Invoice:</strong> For the accepted quotation<br>')
                . '<strong>Amount:</strong> ₹' . number_format($amount, 2) . '<br>'
                . '<strong>Balance:</strong> ₹' . number_format($balance, 2)
                . ($due !== '' ? '<br><strong>Due:</strong> ' . htmlspecialchars($due, ENT_QUOTES, 'UTF-8') : '')
                . '</p>';
            $alt = $subject . "\nQuotation " . $quoteNo . "\nAmount " . number_format($amount, 2) . "\n";
            $files = array();
            if ($inv && !empty($inv['pdf_path']) && is_file((string) $inv['pdf_path'])) {
                $files[] = (string) $inv['pdf_path'];
            }
            return array(
                'subject' => $subject,
                'html' => $this->wrapLeadEmail('Invoice', $invNo !== '' ? $invNo : $quoteNo, $body),
                'alt' => $alt,
                'files' => $files,
                'entity_id' => $inv ? (int) ($inv['id'] ?? 0) : (int) ($quote['id'] ?? 0),
                'entity_ref' => $invNo !== '' ? $invNo : $quoteNo,
            );
        }
        $subject = 'Follow-up: ' . $quoteNo;
        $body = '<p style="margin:0 0 12px;font-size:14px;">Dear <strong>' . $buyerHtml . '</strong>,</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">This is a follow-up on quotation <strong>' . $quoteHtml . '</strong>, which is already accepted. No new quotation is attached.</p>'
            . $noteHtml
            . '<p style="margin:0;font-size:14px;">Reply to your salesperson if you need anything further on this order.</p>';
        return array(
            'subject' => $subject,
            'html' => $this->wrapLeadEmail('Follow-up', $quoteNo, $body),
            'alt' => "Follow-up on accepted quotation " . $quoteNo . "\n",
            'files' => array(),
            'entity_id' => (int) ($quote['id'] ?? 0),
            'entity_ref' => $quoteNo,
        );
    }

    protected function wrapLeadEmail($label, $heading, $body): string
    {
        return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#f4f7fb;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f7fb;"><tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;background:#ffffff;border:1px solid #e5e7eb;">'
            . '<tr><td bgcolor="#1f2a44" style="background:#1f2a44;color:#ffffff;padding:20px 24px;font-family:Arial,Helvetica,sans-serif;">'
            . '<div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;font-weight:700;">' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div style="font-size:22px;font-weight:800;margin-top:6px;">' . htmlspecialchars((string) $heading, ENT_QUOTES, 'UTF-8') . '</div>'
            . '</td></tr><tr><td style="padding:24px;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . $body
            . '</td></tr></table></td></tr></table></body></html>';
    }

    /**
     * @return array{order:?array,invoice:?array,amount:float}
     */
    protected function commercialForAcceptedQuote(array $quote): array
    {
        $out = array('order' => null, 'invoice' => null, 'amount' => (float) ($quote['total_amount'] ?? 0));
        $quoteId = (int) ($quote['id'] ?? 0);
        if ($quoteId <= 0 || !$this->model->tableExists('sales_orders')) {
            return $out;
        }
        $order = $this->model->db()->table('sales_orders')->where('quote_id', $quoteId)->orderBy('id', 'DESC')->get()->getRowArray();
        if (!$order) {
            return $out;
        }
        $out['order'] = $order;
        $out['amount'] = (float) ($order['total_amount'] ?? $out['amount']);
        if ($this->model->tableExists('sales_invoices')) {
            $invoice = $this->model->db()->table('sales_invoices')->where('order_id', (int) $order['id'])->orderBy('id', 'DESC')->get()->getRowArray();
            if ($invoice) {
                $out['invoice'] = $invoice;
                $out['amount'] = (float) ($invoice['total_amount'] ?? $out['amount']);
            }
        }
        return $out;
    }

    protected function isContextEvent($kind): bool
    {
        $kind = strtolower(trim((string) $kind));
        $exact = array(
            'inquiry_ack', 'inquiry_followup', 'inquiry_clarify', 'inquiry_info', 'inquiry_status', 'inquiry_close',
            'quote_revised', 'quote_expiry', 'quote_accept', 'quote_negotiation',
            'pi_pending',
            'invoice_document', 'invoice_corrected', 'invoice_followup', 'invoice_clarify', 'invoice_due',
        );
        if (in_array($kind, $exact, true)) {
            return true;
        }
        foreach (array('lead_', 'cust_', 'order_', 'pay_', 'pod_', 'crm_', 'po_', 'contract_', 'ship_', 'ret_', 'support_', 'camp_') as $prefix) {
            if (strpos($kind, $prefix) === 0) {
                return true;
            }
        }
        return false;
    }

    protected function composeContextNote(array $context, array $payload, $kind): array
    {
        $built = $this->contextLetter($context, $payload, $kind, false);
        return array(
            'to' => $built['to'],
            'subject' => $built['subject'],
            'kind' => $kind,
            'note' => trim((string) ($payload['note'] ?? '')),
            'html' => $built['html'],
            'quote' => null,
            'related' => $built['related'],
            'will_create_quote' => false,
            'quotation_locked' => false,
            'template_id' => (int) $built['template_id'],
            'attachment_note' => (string) $built['attachment_note'],
        );
    }

    protected function sendContextNote(array $context, array $payload, $kind): array
    {
        $built = $this->contextLetter($context, $payload, $kind, true);
        $to = $this->normalizeEmail($built['to']);
        if ($to === '') {
            throw new \InvalidArgumentException('Customer email is required.');
        }
        $mail = new SalesMailService();
        $salesperson = (string) ($context['display_name'] ?? 'Sales');
        $sent = $mail->sendHtml((int) ($built['brand_id'] ?? 0), $to, $built['subject'], $built['html'], $built['alt'], $built['files'], array('from_name' => $salesperson));
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => (string) $built['entity_type'],
            'entity_id' => (int) $built['entity_id'],
            'entity_ref' => (string) $built['entity_ref'],
            'kind' => $kind,
            'to_email' => $to,
            'subject' => $built['subject'],
            'body_html' => $built['html'],
            'body_text' => $built['alt'],
            'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
            'provider_message' => (string) ($sent['message'] ?? ''),
            'salesperson_name' => $salesperson,
            'from_name' => $salesperson,
            'sent_at' => date('Y-m-d H:i:s'),
        ));
        if (empty($sent['success'])) {
            throw new \RuntimeException((string) ($sent['message'] ?? 'Unable to send the email.'));
        }
        if ($built['entity_ref'] !== '') {
            try {
                (new SalesActivityService())->create($context, array(
                    'type' => 'email',
                    'subject' => $built['subject'],
                    'notes' => $built['alt'],
                    'status' => 'Completed',
                    'related_entity_type' => (string) $built['activity_type'],
                    'related_entity_id' => (string) $built['entity_ref'],
                ));
            } catch (\Throwable $e) {
            }
        }
        return array(
            'sent_to' => $to,
            'email_kind' => $kind,
            'order' => (string) ($built['related']['order'] ?? ''),
            'inquiry' => (string) ($built['related']['inquiry'] ?? ''),
            'customer' => (string) ($built['related']['customer'] ?? ''),
        );
    }

    /**
     * @return array{to:string,subject:string,html:string,alt:string,files:array,template_id:int,attachment_note:string,brand_id:int,entity_type:string,entity_id:int,entity_ref:string,activity_type:string,related:array}
     */
    protected function scopedRow(array $context, $table, $column, $value): ?array
    {
        if ($value === '' || $value === 0 || !$this->model->tableExists($table)) {
            return null;
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $builder->where($column, $value);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function contextLetter(array $context, array $payload, $kind, $sending): array
    {
        $orders = new SalesOrderService();
        $order = null;
        $orderRef = trim((string) ($payload['order'] ?? ($payload['order_id'] ?? '')));
        if ($orderRef !== '') {
            $order = $orders->findByRef($context, $orderRef);
            if (!$order) {
                throw new \InvalidArgumentException('Sales order not found.');
            }
        }
        $customer = null;
        $customerRef = trim((string) ($payload['customer'] ?? ($payload['customer_id'] ?? '')));
        if ($customerRef !== '') {
            $customer = (new SalesCustomerService())->findByRef($context, $customerRef);
        }
        $name = 'there';
        $email = trim((string) ($payload['to'] ?? ''));
        $leadRef = trim((string) ($payload['lead'] ?? ($payload['inquiry'] ?? '')));
        $leadRow = null;
        if ($leadRef !== '') {
            $leadResolved = $this->resolveInquiryOnly($context, array('lead' => $leadRef, 'inquiry' => $leadRef));
            $leadRow = $leadResolved['lead'] ?? null;
            if (is_array($leadRow)) {
                if ($name === 'there') {
                    $name = trim((string) ($leadRow['name'] ?? ($leadRow['company_name'] ?? $name)));
                    if ($name === '') {
                        $name = 'there';
                    }
                }
                if ($email === '') {
                    $email = trim((string) ($leadRow['email'] ?? ''));
                }
            }
        }
        if ($sending && $leadRef !== '' && $email === '') {
            throw new \InvalidArgumentException('This lead has no email address.');
        }
        if ($customer) {
            $name = trim((string) ($customer['name'] ?? $name));
            if ($email === '') {
                $email = trim((string) ($customer['email'] ?? ''));
            }
        }
        if ($order) {
            if (!empty($order['account_id']) && $this->model->tableExists('sales_accounts')) {
                $acc = $this->model->db()->table('sales_accounts')->where('id', (int) $order['account_id'])->get()->getRowArray();
                if ($acc) {
                    if ($name === 'there') {
                        $name = trim((string) ($acc['name'] ?? $name));
                    }
                    if ($email === '') {
                        $email = trim((string) ($acc['email'] ?? ''));
                    }
                }
            }
        }
        $paid = $order ? (float) ($order['paid_amount'] ?? 0) : 0.0;
        $outstanding = $order ? (float) ($order['balance_amount'] ?? 0) : 0.0;
        $delivered = $order && in_array((string) ($order['status'] ?? ''), array('Delivered'), true);
        $podOnFile = false;
        $deliveryNo = '';
        $deliveredAt = '';
        $shipmentStatus = $order ? (string) ($order['status'] ?? '') : '';
        if ($order && $this->model->tableExists('sales_deliveries')) {
            $deliveryQuery = $this->model->db()->table('sales_deliveries')->where('order_id', (int) $order['id']);
            $wanted = trim((string) ($payload['delivery'] ?? ''));
            if ($wanted !== '') {
                $deliveryQuery->where('delivery_no', $wanted);
            }
            $delivery = $deliveryQuery->orderBy('id', 'DESC')->get()->getRowArray();
            if ($delivery) {
                $deliveryNo = (string) ($delivery['delivery_no'] ?? '');
                $shipmentStatus = (string) ($delivery['status'] ?? $shipmentStatus);
                $deliveredAt = (string) ($delivery['delivered_at'] ?? '');
                $pod = (string) ($delivery['pod_ref'] ?? '');
                $podOnFile = strpos(str_replace('\\', '/', $pod), 'uploads/sales/pod/') === 0;
                if ((string) ($delivery['status'] ?? '') === 'Delivered') {
                    $delivered = true;
                }
            }
        }
        $invoice = null;
        $invoiceRef = trim((string) ($payload['invoice'] ?? ($payload['invoice_id'] ?? '')));
        if ($invoiceRef !== '') {
            $invoice = $this->scopedRow($context, 'sales_invoices', 'invoice_no', $invoiceRef);
            if (!$invoice && ctype_digit($invoiceRef)) {
                $invoice = $this->scopedRow($context, 'sales_invoices', 'id', (int) $invoiceRef);
            }
            if (!$invoice) {
                throw new \InvalidArgumentException('This invoice is not available, so the email was not sent.');
            }
            $paid = (float) ($invoice['paid_amount'] ?? 0);
            $outstanding = (float) ($invoice['balance_amount'] ?? ($invoice['outstanding_amount'] ?? 0));
        }
        $poNo = '';
        $poRef = trim((string) ($payload['po'] ?? ''));
        if ($poRef !== '') {
            $po = $this->scopedRow($context, 'sales_customer_pos', 'po_number', $poRef);
            if (!$po && ctype_digit($poRef)) {
                $po = $this->scopedRow($context, 'sales_customer_pos', 'id', (int) $poRef);
            }
            if (!$po) {
                throw new \InvalidArgumentException('This purchase order is not available, so the email was not sent.');
            }
            $poNo = (string) ($po['po_number'] ?? $poRef);
        }
        $contractNo = '';
        $contractRef = trim((string) ($payload['contract'] ?? ''));
        if ($contractRef !== '') {
            $contract = $this->scopedRow($context, 'sales_contracts', 'contract_no', $contractRef);
            if (!$contract && ctype_digit($contractRef)) {
                $contract = $this->scopedRow($context, 'sales_contracts', 'id', (int) $contractRef);
            }
            if (!$contract) {
                throw new \InvalidArgumentException('This contract is not available, so the email was not sent.');
            }
            $contractNo = (string) ($contract['contract_no'] ?? $contractRef);
        }
        $returnRef = trim((string) ($payload['return'] ?? ''));
        if ($returnRef !== '') {
            $returnRow = $this->scopedRow($context, 'sales_returns', 'return_no', $returnRef);
            if (!$returnRow && ctype_digit($returnRef)) {
                $returnRow = $this->scopedRow($context, 'sales_returns', 'id', (int) $returnRef);
            }
            if (!$returnRow) {
                throw new \InvalidArgumentException('This return is not available, so the email was not sent.');
            }
        }
        $receiptNo = '';
        if ($invoice && $this->model->tableExists('sales_payments')) {
            $pay = $this->model->db()->table('sales_payments')->where('invoice_id', (int) $invoice['id'])->orderBy('id', 'DESC')->get()->getRowArray();
            if ($pay) {
                $receiptNo = trim((string) ($pay['payment_no'] ?? ($pay['reference_no'] ?? ($pay['txn_ref'] ?? ''))));
            }
        }
        $dueDate = $invoice ? (string) ($invoice['due_date'] ?? '') : '';
        $overdue = $outstanding > 0 && $dueDate !== '' && strtotime($dueDate) && strtotime($dueDate) < strtotime(date('Y-m-d'));
        if ($sending) {
            if (strpos($kind, 'camp_') === 0 && (string) ($payload['consent'] ?? '') !== '1') {
                throw new \InvalidArgumentException('A promotional email needs confirmation that this recipient agreed to receive it.');
            }
            $openBalance = array('pay_pending', 'pay_due', 'pay_due_today', 'pay_outstanding', 'pay_commitment', 'pay_request', 'pay_status', 'invoice_due', 'invoice_followup');
            if (in_array($kind, $openBalance, true) && $outstanding <= 0) {
                throw new \InvalidArgumentException('This record has no outstanding balance, so this reminder is not sent.');
            }
            $overdueKinds = array('pay_overdue', 'pay_overdue_second', 'pay_escalate');
            if (in_array($kind, $overdueKinds, true) && (!$overdue || $outstanding <= 0)) {
                throw new \InvalidArgumentException('This invoice is not overdue, so this reminder is not sent.');
            }
            $partialKinds = array('pay_partial', 'pay_partial_ack', 'pay_balance', 'pay_discrepancy');
            if (in_array($kind, $partialKinds, true) && ($paid <= 0 || $outstanding <= 0)) {
                throw new \InvalidArgumentException('A partial-payment letter needs both a recorded payment and a remaining balance.');
            }
            $paidKinds = array('pay_thanks', 'pay_received', 'pay_receipt');
            if (in_array($kind, $paidKinds, true) && $paid <= 0) {
                throw new \InvalidArgumentException('No payment is recorded, so this acknowledgement is not sent.');
            }
            if ($kind === 'pay_receipt' && $receiptNo === '') {
                throw new \InvalidArgumentException('No receipt is on file for this invoice.');
            }
            if (in_array($kind, array('ship_dispatch', 'ship_status', 'ship_delay'), true) && !$order) {
                throw new \InvalidArgumentException('A shipment email needs the linked sales order.');
            }
            if (in_array($kind, array('ship_dispatch', 'ship_delay'), true) && !in_array($shipmentStatus, array('Dispatched', 'In Transit', 'Delivered'), true)) {
                throw new \InvalidArgumentException('This shipment has not been dispatched.');
            }
            if (in_array($kind, array('pod_request', 'pod_followup', 'pod_second'), true)) {
                if (!$delivered) {
                    throw new \InvalidArgumentException('A POD request is available only after delivery is confirmed.');
                }
                if ($podOnFile) {
                    throw new \InvalidArgumentException('A proof of delivery is already on file. Send the acknowledgement instead.');
                }
            }
            if ($kind === 'order_delivered' && !$delivered) {
                throw new \InvalidArgumentException('Delivery confirmation is available only after delivery is confirmed.');
            }
            if ($kind === 'pod_received' && !$podOnFile) {
                throw new \InvalidArgumentException('No proof of delivery is on file yet.');
            }
        }
        $piNo = '';
        $proformaRef = trim((string) ($payload['proforma'] ?? ''));
        if ($proformaRef !== '') {
            $pi = $this->scopedRow($context, 'sales_proformas', 'proforma_no', $proformaRef);
            if ($pi) {
                $piNo = (string) ($pi['proforma_no'] ?? '');
            }
        }
        $money = function ($amount) {
            return 'INR ' . number_format((float) $amount, 2);
        };
        $vars = array(
            'customer_name' => $name,
            'company_name' => $name,
            'recipient_name' => $name,
            'salesperson_name' => (string) ($payload['salesperson'] ?? ($context['display_name'] ?? 'Sales')),
            'salesperson_email' => (string) ($context['email'] ?? ''),
            'sales_order_number' => $order ? (string) ($order['order_no'] ?? '') : '',
            'quotation_number' => $order ? (string) ($payload['quote'] ?? '') : (string) ($payload['quote'] ?? ''),
            'quotation_amount' => $order ? $money($order['total_amount'] ?? 0) : '',
            'pi_number' => $piNo,
            'proforma_number' => $piNo,
            'proforma_amount' => '',
            'delivery_reference' => $deliveryNo !== '' ? $deliveryNo : ($order ? (string) ($order['order_no'] ?? '') : ''),
            'outstanding_amount' => $order ? $money($outstanding) : '',
            'paid_amount' => $order ? $money($paid) : '',
            'invoice_number' => $invoice ? (string) ($invoice['invoice_no'] ?? '') : '',
            'invoice_amount' => $invoice ? $money($invoice['total_amount'] ?? 0) : '',
            'payment_due_date' => $dueDate,
            'inquiry_number' => trim((string) ($payload['inquiry'] ?? '')),
            'po_number' => $poNo,
            'contract_number' => $contractNo,
            'contact_name' => $name,
            'shipment_reference' => $deliveryNo,
            'delivery_date' => $deliveredAt,
            'quotation_link' => '',
        );
        $files = array();
        $attachmentNote = '';
        $bodyPrefix = '';
        if ($invoice && in_array($kind, array('invoice_document', 'invoice_corrected'), true)) {
            $pdf = (string) ($invoice['pdf_path'] ?? '');
            if ($pdf !== '' && is_file($pdf)) {
                $files[] = $pdf;
            } else {
                $attachmentNote = 'The invoice is on file, but its PDF is not available to attach.';
                $bodyPrefix = '<p>' . htmlspecialchars($attachmentNote, ENT_QUOTES, 'UTF-8') . '</p>';
            }
        }
        $tpls = new SalesEmailTemplateService();
        $tpl = null;
        $tplId = (int) ($payload['template_id'] ?? 0);
        if ($tplId > 0) {
            $tpl = $tpls->get($context, $tplId);
        }
        if (!$tpl || (string) ($tpl['event_key'] ?? '') !== $kind) {
            $tpl = $tpls->findForEvent($context, $kind);
        }
        $subject = 'Message from our team';
        $body = '<p>Dear ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>';
        $templateId = 0;
        if ($tpl && (string) ($tpl['event_key'] ?? '') === $kind) {
            $subject = $tpls->merge((string) $tpl['subject'], $vars);
            $body = $tpls->merge((string) $tpl['body_html'], $vars);
            $templateId = (int) $tpl['id'];
        }
        $customSubject = trim((string) ($payload['subject'] ?? ''));
        if ($sending && $customSubject !== '') {
            $subject = $customSubject;
        }
        $note = trim((string) ($payload['note'] ?? ''));
        if ($note !== '') {
            $body .= '<p>' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
        if (!empty($bodyPrefix)) {
            $body = $bodyPrefix . $body;
        }
        $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a">' . $body . '</div>';
        $entityType = $invoice ? 'invoice' : ($order ? 'order' : ($customer ? 'customer' : 'inquiry'));
        $entityId = $invoice ? (int) $invoice['id'] : ($order ? (int) $order['id'] : ($customer ? (int) ($customer['id'] ?? 0) : 0));
        $entityRef = $invoice ? (string) ($invoice['invoice_no'] ?? '') : ($order ? (string) ($order['order_no'] ?? '') : ($customer ? (string) ($customer['account_no'] ?? ($customer['id'] ?? $customerRef)) : ''));
        $activity = $order ? 'order' : 'account';
        return array(
            'to' => $email,
            'subject' => $subject,
            'html' => $html,
            'alt' => trim(html_entity_decode(strip_tags(str_replace(array('<br>', '</p>'), "\n", $body)))),
            'files' => $files,
            'template_id' => $templateId,
            'attachment_note' => $attachmentNote,
            'brand_id' => (int) ($order['brand_id'] ?? ($context['brand_id'] ?? 0)),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_ref' => $entityRef,
            'activity_type' => $activity,
            'related' => array(
                'order' => $order ? (string) ($order['order_no'] ?? '') : '',
                'customer' => $customerRef,
            ),
        );
    }

    protected function routeSharedNote(array $payload, $kind): ?string
    {
        $inquiry = trim((string) ($payload['inquiry'] ?? ($payload['inquiry_id'] ?? '')));
        $other = trim((string) ($payload['order'] ?? ($payload['order_id'] ?? '')));
        if ($other === '') {
            $other = trim((string) ($payload['customer'] ?? ($payload['customer_id'] ?? '')));
        }
        if ($other === '') {
            $other = trim((string) ($payload['opp'] ?? ($payload['opportunity'] ?? '')));
        }
        if ($inquiry !== '' || $other === '') {
            return null;
        }
        if ($kind === 'thankyou') {
            return 'general_thankyou';
        }
        if ($kind === 'greeting') {
            return 'inquiry_greeting';
        }
        if ($kind === 'availability') {
            return 'inquiry_availability';
        }
        return 'general_followup';
    }

    protected function isInquiryNote($kind): bool
    {
        return in_array($kind, array('general', 'greeting', 'availability', 'thankyou'), true);
    }

    protected function composeInquiryNote(array $context, array $payload, $kind): array
    {
        $resolved = $this->resolveInquiryOnly($context, $payload);
        $this->templatesForEvents($context, array('general_followup', 'general_thankyou', 'inquiry_greeting', 'inquiry_availability'));
        $payload['salesperson'] = (string) ($context['display_name'] ?? 'Sales');
        $letter = $this->inquiryLetter($context, $resolved['lead'], $kind, $payload);
        $to = trim((string) ($payload['to'] ?? ''));
        if ($to === '' && $resolved['lead']) {
            $to = trim((string) ($resolved['lead']['email'] ?? ''));
        }
        return array(
            'to' => $to,
            'subject' => $letter['subject'],
            'kind' => $kind,
            'note' => trim((string) ($payload['note'] ?? '')),
            'html' => $letter['html'],
            'quote' => null,
            'related' => array('inquiry' => $resolved['inquiry']),
            'will_create_quote' => false,
            'quotation_locked' => false,
            'template_id' => (int) $letter['template_id'],
            'email_templates' => $this->templatesForEvents($context, array('general_followup', 'general_thankyou', 'inquiry_greeting', 'inquiry_availability')),
        );
    }

    protected function sendInquiryNote(array $context, array $payload, $kind): array
    {
        $resolved = $this->resolveInquiryOnly($context, $payload);
        $to = trim((string) ($payload['to'] ?? ''));
        if ($to === '' && $resolved['lead']) {
            $to = trim((string) ($resolved['lead']['email'] ?? ''));
        }
        $to = $this->normalizeEmail($to);
        if ($to === '') {
            throw new \InvalidArgumentException('Customer email is required.');
        }
        $payload['salesperson'] = (string) ($context['display_name'] ?? 'Sales');
        $built = $this->inquiryLetter($context, $resolved['lead'], $kind, $payload);
        $mail = new SalesMailService();
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($brandId <= 0 && $resolved['lead']) {
            $brandId = (int) ($resolved['lead']['brand_id'] ?? 0);
        }
        $salesperson = (string) ($context['display_name'] ?? 'Sales');
        $sent = $mail->sendHtml($brandId, $to, $built['subject'], $built['html'], $built['alt'], array(), array('from_name' => $salesperson));
        $now = date('Y-m-d H:i:s');
        $leadId = $resolved['lead'] ? (int) $resolved['lead']['id'] : 0;
        $leadNo = (string) $resolved['inquiry'];
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => 'inquiry',
            'entity_id' => $leadId,
            'entity_ref' => $leadNo,
            'kind' => $kind,
            'to_email' => $to,
            'subject' => $built['subject'],
            'body_html' => $built['html'],
            'body_text' => $built['alt'],
            'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
            'provider_message' => (string) ($sent['message'] ?? ''),
            'salesperson_name' => $salesperson,
            'from_email' => (string) ($sent['data']['from_email'] ?? ''),
            'from_name' => $salesperson,
            'sent_at' => $now,
        ));
        if (empty($sent['success'])) {
            throw new \RuntimeException((string) ($sent['message'] ?? 'Unable to send the email.'));
        }
        if ($leadId > 0) {
            try {
                (new SalesActivityService())->create($context, array(
                    'type' => 'email',
                    'subject' => $built['subject'],
                    'notes' => $built['alt'],
                    'status' => 'Completed',
                    'related_entity_type' => 'lead',
                    'related_entity_id' => $leadNo !== '' ? $leadNo : $leadId,
                ));
            } catch (\Throwable $e) {
            }
        }
        return array(
            'sent_to' => $to,
            'inquiry' => $leadNo,
            'email_kind' => $kind,
        );
    }

    /**
     * @return array{lead:?array,inquiry:string}
     */
    protected function resolveInquiryOnly(array $context, array $payload): array
    {
        $inqRef = trim((string) ($payload['inquiry'] ?? ($payload['lead'] ?? '')));
        $lead = null;
        if ($inqRef !== '' && $this->model->tableExists('sales_leads')) {
            $builder = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($builder, $context);
            if (is_numeric($inqRef) && strpos($inqRef, '-') === false) {
                $builder->where('id', (int) $inqRef);
            } else {
                $builder->groupStart()->where('lead_no', $inqRef)->orWhere('id', (int) $inqRef)->groupEnd();
            }
            $lead = $builder->get()->getRowArray() ?: null;
        }
        return array(
            'lead' => $lead,
            'inquiry' => $lead ? (string) ($lead['lead_no'] ?? $inqRef) : $inqRef,
        );
    }

    /**
     * @return array{subject:string,html:string,alt:string}
     */
    protected function inquiryNoteMessage($lead, $kind, array $payload): array
    {
        $name = 'there';
        if (is_array($lead)) {
            $name = trim((string) ($lead['company_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($lead['name'] ?? 'there'));
            }
        }
        $customSubject = trim((string) ($payload['subject'] ?? ''));
        $note = trim((string) ($payload['note'] ?? ''));
        if ($kind === 'greeting') {
            $label = 'Greeting';
            $subject = $customSubject !== '' ? $customSubject : ('Welcome, ' . $name);
            $paragraph = 'Welcome, and thank you for getting in touch. We are glad to hear from you and will be happy to help with your requirement.';
        } elseif ($kind === 'availability') {
            $label = 'Free time';
            $subject = $customSubject !== '' ? $customSubject : 'When are you free to talk?';
            $paragraph = 'I am following up on your inquiry. When are you free for a short call? Reply with a day and time that suits you.';
        } else {
            $label = 'General';
            $subject = $customSubject !== '' ? $customSubject : ('Hello from our team — ' . $name);
            $paragraph = 'This is a general note about your inquiry. Reply to this email if you would like to continue the conversation.';
        }
        $nameHtml = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $noteHtml = $note !== ''
            ? '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>'
            : '';
        $body = '<p style="margin:0 0 12px;font-size:14px;">Dear <strong>' . $nameHtml . '</strong>,</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">' . htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') . '</p>'
            . $noteHtml
            . '<p style="margin:0;font-size:14px;">Regards,<br>' . htmlspecialchars((string) ($payload['salesperson'] ?? 'Sales'), ENT_QUOTES, 'UTF-8') . '</p>';
        $alt = $subject . "\nDear " . $name . "\n" . $paragraph . ($note !== '' ? "\n" . $note : '') . "\n";
        return array(
            'subject' => $subject,
            'html' => $this->wrapLeadEmail($label, $name, $body),
            'alt' => $alt,
        );
    }

    protected function normalizeKind($kind): string
    {
        $kind = strtolower(trim((string) $kind));
        if ($kind === 'follow-up' || $kind === 'followup' || $kind === 'follow_up') {
            return 'follow_up';
        }
        if ($kind === 'general' || $kind === 'greeting') {
            return $kind;
        }
        if ($kind === 'thankyou' || $kind === 'thank_you' || $kind === 'thank-you' || $kind === 'general_thankyou') {
            return 'thankyou';
        }
        if ($kind === 'free_time' || $kind === 'free-time' || $kind === 'availability' || $kind === 'freetime') {
            return 'availability';
        }
        if ($this->isContextEvent($kind)) {
            return $kind;
        }
        if ($kind === 'invoice' || $kind === 'invoices') {
            return 'invoice';
        }
        if ($kind === 'proforma' || $kind === 'proforma_invoice' || $kind === 'pi') {
            return 'proforma';
        }
        return 'quotation';
    }

    protected function composeProforma(array $context, array $payload): array
    {
        $pis = new SalesProformaService();
        $ref = trim((string) ($payload['proforma'] ?? ($payload['proforma_id'] ?? '')));
        $dto = $pis->get($context, $ref);
        $to = trim((string) ($payload['to'] ?? ($dto['email'] ?? '')));
        $note = trim((string) ($payload['note'] ?? ''));
        $subject = 'Proforma invoice ' . (string) ($dto['id'] ?? '');
        $html = (string) ($dto['preview_html'] ?? '');
        if ($html === '') {
            $html = '<p>Proforma ' . htmlspecialchars((string) ($dto['id'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>';
        }
        $row = array(
            'title' => (string) ($dto['customer'] ?? ($dto['title'] ?? 'Customer')),
            'quote_no' => (string) ($dto['quote'] ?? ''),
            'proforma_no' => (string) ($dto['id'] ?? ''),
            'total_amount' => (float) ($dto['total'] ?? 0),
        );
        $over = $this->overlayTemplate($context, 'proforma', $row, $subject, $html, $payload);
        return array(
            'to' => $to,
            'subject' => $over['subject'],
            'kind' => 'proforma',
            'note' => $note,
            'html' => $over['html'],
            'proforma' => $dto,
            'quote' => null,
            'template_id' => (int) ($payload['template_id'] ?? 0),
            'email_templates' => $this->templatesForEvents($context, array('pi_send', 'pi_followup', 'pi_thankyou')),
            'related' => array('type' => 'proforma', 'id' => $dto['id'] ?? $ref),
            'will_create_quote' => false,
            'quotation_locked' => false,
        );
    }

    protected function eventForKind($kind): string
    {
        if ($kind === 'greeting') {
            return 'inquiry_greeting';
        }
        if ($kind === 'availability') {
            return 'inquiry_availability';
        }
        if ($kind === 'thankyou') {
            return 'general_thankyou';
        }
        if ($kind === 'general') {
            return 'general_followup';
        }
        if ($kind === 'follow_up') {
            return 'quote_followup';
        }
        if ($kind === 'invoice') {
            return 'invoice_send';
        }
        if ($kind === 'proforma') {
            return 'pi_send';
        }
        return 'quote_send';
    }

    protected function templateRowForQuote(array $quote): array
    {
        $row = $quote;
        $commercial = $this->commercialForAcceptedQuote($quote);
        if (!empty($commercial['invoice']) && is_array($commercial['invoice'])) {
            $invoice = $commercial['invoice'];
            if (!empty($invoice['invoice_no'])) {
                $row['invoice_no'] = (string) $invoice['invoice_no'];
            }
            if (isset($invoice['total_amount'])) {
                $row['total_amount'] = $invoice['total_amount'];
            }
        }
        return $row;
    }

    /**
     * @return array{subject:string,html:string,alt:string,template_id:int}
     */
    protected function inquiryLetter(array $context, $lead, $kind, array $payload): array
    {
        $fallback = $this->inquiryNoteMessage($lead, $kind, $payload);
        $name = 'there';
        if (is_array($lead)) {
            $name = trim((string) ($lead['company_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($lead['name'] ?? 'there'));
            }
        }
        $tplId = (int) ($payload['template_id'] ?? 0);
        try {
            $tpls = new SalesEmailTemplateService();
            if ($tplId <= 0) {
                $found = $tpls->findForEvent($context, $this->eventForKind($kind));
                if ($found) {
                    $tplId = (int) ($found['id'] ?? 0);
                }
            }
            $tpl = $tplId > 0 ? $tpls->get($context, $tplId) : null;
            $allowed = array('general_followup', 'general_thankyou', 'inquiry_greeting', 'inquiry_availability');
            if (!$tpl || !in_array((string) ($tpl['event_key'] ?? ''), $allowed, true)) {
                return array(
                    'subject' => $fallback['subject'],
                    'html' => $fallback['html'],
                    'alt' => $fallback['alt'],
                    'template_id' => 0,
                );
            }
            $vars = array(
                'customer_name' => $name,
                'company_name' => $name,
                'quotation_number' => '',
                'quotation_amount' => '',
                'quotation_link' => '',
                'proforma_number' => '',
                'proforma_amount' => '',
                'invoice_number' => '',
                'invoice_amount' => '',
                'salesperson_name' => (string) ($payload['salesperson'] ?? ($context['display_name'] ?? 'Sales')),
                'salesperson_email' => (string) ($context['email'] ?? ''),
            );
            $subject = $tpls->merge((string) $tpl['subject'], $vars);
            $customSubject = trim((string) ($payload['subject'] ?? ''));
            if ($customSubject !== '') {
                $subject = $customSubject;
            }
            $body = $tpls->merge((string) $tpl['body_html'], $vars) . $tpls->galleryHtml($tpl['layout'] ?? array());
            $note = trim((string) ($payload['note'] ?? ''));
            if ($note !== '') {
                $body .= '<p style="margin:16px 0 0;font-size:14px;line-height:1.6;color:#334155;">' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>';
            }
            $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a">' . $body . '</div>';
            return array(
                'subject' => $subject,
                'html' => $html,
                'alt' => trim(html_entity_decode(strip_tags(str_replace(array('<br>', '<br/>', '</p>'), "\n", $body)))),
                'template_id' => (int) $tpl['id'],
            );
        } catch (\Throwable $e) {
            return array(
                'subject' => $fallback['subject'],
                'html' => $fallback['html'],
                'alt' => $fallback['alt'],
                'template_id' => 0,
            );
        }
    }

    protected function templatesForEvents(array $context, array $events): array
    {
        try {
            $pack = (new SalesEmailTemplateService())->list($context, '');
            $items = isset($pack['items']) && is_array($pack['items']) ? $pack['items'] : array();
            $out = array();
            foreach ($items as $item) {
                if (!empty($item['is_active']) && in_array((string) ($item['event_key'] ?? ''), $events, true)) {
                    $out[] = $item;
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function templatesForKind(array $context, $kind): array
    {
        $event = $this->eventForKind($kind);
        if ($kind === 'invoice') {
            return $this->templatesForEvents($context, array('invoice_send', 'invoice_reminder', 'quote_followup'));
        }
        if ($kind === 'proforma') {
            return $this->templatesForEvents($context, array('pi_send', 'pi_followup', 'pi_thankyou'));
        }
        if ($this->isInquiryNote($kind)) {
            return $this->templatesForEvents($context, array('general_followup', 'general_thankyou', 'inquiry_greeting', 'inquiry_availability'));
        }
        if ($kind === 'follow_up' || $kind === 'quotation') {
            return $this->templatesForEvents($context, array('quote_send', 'quote_followup', 'quote_thankyou'));
        }
        try {
            $pack = (new SalesEmailTemplateService())->list($context, $event);
            return isset($pack['items']) && is_array($pack['items']) ? $pack['items'] : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function overlayTemplate(array $context, $kind, array $row, $subject, $html, array $payload = array()): array
    {
        try {
            $tpls = new SalesEmailTemplateService();
            $event = $this->eventForKind($kind);
            $tplId = (int) ($payload['template_id'] ?? 0);
            $tpl = $tplId > 0 ? $tpls->get($context, $tplId) : $tpls->findForEvent($context, $event);
            if (!$tpl) {
                return array('subject' => $subject, 'html' => $html);
            }
            $vars = $tpls->varsFromQuote($row, $context, '');
            $subject = $tpls->merge((string) $tpl['subject'], $vars);
            $custom = $tpls->merge((string) $tpl['body_html'], $vars);
            if (trim($custom) !== '') {
                $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a">' . $custom . $tpls->galleryHtml($tpl['layout'] ?? array()) . '</div>' . $html;
            }
        } catch (\Throwable $e) {
        }
        return array('subject' => $subject, 'html' => $html);
    }

    protected function defaultNote($kind, $note): string
    {
        if ($note !== '') {
            return $note;
        }
        if ($kind === 'follow_up') {
            return 'This is a follow-up on the quotation below. Use Accept, or Reject and tell us why. Your reply is saved on this lead.';
        }
        return 'Use Accept, or Reject and tell us why. Your reply is saved on this lead.';
    }

    protected function subjectFor($kind, $quoteNo): string
    {
        if ($kind === 'follow_up') {
            return 'Follow-up: Quotation ' . $quoteNo . ' — please accept or reject';
        }
        return 'Quotation ' . $quoteNo . ' — please review and accept';
    }

    protected function normalizeEmail($value): string
    {
        return SalesEmailNormalizer::normalize($value);
    }
}

<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Proforma invoice from an accepted quotation version snapshot.
 * Does not create a sales order and does not replace the tax invoice.
 * PHP 7.4 compatible.
 */
class SalesProformaService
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
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureDocumentDocumentsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'quotations.view');
        if (!$this->model->tableExists('sales_proformas')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_proformas');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if ($this->model->db()->fieldExists('deleted_at', 'sales_proformas')) {
            $builder->where('deleted_at', null);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, $id): array
    {
        $this->access->assertCan($context, 'quotations.view');
        $row = $this->findByRef($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Proforma invoice not found.');
        }
        return $this->hydrate($context, $row);
    }

    public function createFromQuote(array $context, $quoteRef): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        if (!$this->model->tableExists('sales_proformas')) {
            throw new \RuntimeException('Proforma tables are not installed.');
        }
        $quotes = new SalesQuotationService();
        $quote = $quotes->findByRef($context, $quoteRef);
        if (!$quote) {
            throw new \InvalidArgumentException('Quotation not found.');
        }
        $status = (string) ($quote['status'] ?? '');
        if (!in_array($status, array('Accepted', 'Converted to Order'), true)) {
            throw new \InvalidArgumentException('A proforma is created from an accepted quotation.');
        }
        $version = $quotes->ensureAcceptedSnapshot($context, $quote);
        $snap = array();
        if (!empty($version['snapshot_json'])) {
            $decoded = json_decode((string) $version['snapshot_json'], true);
            if (is_array($decoded)) {
                $snap = $decoded;
            }
        }
        $existing = $this->model->db()->table('sales_proformas')->where('quote_id', (int) $quote['id'])->where('quote_version_id', (int) ($version['id'] ?? 0))->get()->getRowArray();
        if ($existing && (string) ($existing['status'] ?? '') !== 'Cancelled') {
            return $this->get($context, (int) $existing['id']);
        }
        $no = $this->model->nextNumber($context, 'PI', 'PI-');
        $now = date('Y-m-d H:i:s');
        $row = array(
            'proforma_no' => $no,
            'company_id' => (int) ($quote['company_id'] ?? 1),
            'brand_id' => (int) ($quote['brand_id'] ?? 1),
            'quote_id' => (int) $quote['id'],
            'quote_version_id' => (int) ($version['id'] ?? 0) ?: null,
            'account_id' => (int) ($quote['account_id'] ?? 0) ?: null,
            'lead_id' => (int) ($quote['lead_id'] ?? 0) ?: null,
            'deal_id' => (int) ($quote['deal_id'] ?? 0) ?: null,
            'title' => (string) ($snap['title'] ?? ($quote['title'] ?? 'Customer')),
            'customer_email' => (string) ($quote['customer_email'] ?? ''),
            'currency' => (string) ($snap['currency'] ?? ($quote['currency'] ?? 'INR')),
            'subtotal' => $this->money($snap['subtotal'] ?? ($quote['subtotal'] ?? 0)),
            'discount_amount' => $this->money($snap['discount_amount'] ?? ($quote['discount_amount'] ?? 0)),
            'tax_amount' => $this->money($snap['tax_amount'] ?? ($quote['tax_amount'] ?? 0)),
            'shipping_amount' => $this->money($snap['shipping_amount'] ?? ($quote['shipping_amount'] ?? 0)),
            'total_amount' => $this->money($snap['total_amount'] ?? ($quote['total_amount'] ?? 0)),
            'valid_until' => $snap['valid_until'] ?? ($quote['valid_until'] ?? null),
            'payment_terms' => (string) ($snap['payment_terms'] ?? ($quote['payment_terms'] ?? '')),
            'delivery_terms' => (string) ($snap['delivery_terms'] ?? ($quote['delivery_terms'] ?? '')),
            'terms_conditions' => (string) ($snap['terms_conditions'] ?? ($quote['terms_conditions'] ?? '')),
            'notes' => (string) ($snap['notes'] ?? ''),
            'snapshot_json' => !empty($version['snapshot_json']) ? $version['snapshot_json'] : json_encode($snap),
            'status' => 'Draft',
            'public_token' => bin2hex(random_bytes(24)),
            'owner_user_id' => $this->model->userId($context),
            'created_by' => $this->model->userId($context),
            'created_at' => $now,
        );
        if ($this->model->db()->fieldExists('factor_brand_id', 'sales_proformas')
            || $this->model->db()->fieldExists('factor_branch_id', 'sales_proformas')) {
            $row = $this->model->stampFactorScope($row, $context, 'sales_proformas', array('parent' => $quote));
        }
        $this->model->db()->table('sales_proformas')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->copyItems($row, $id, $snap['items'] ?? array());
        $this->copyFields($context, $snap['custom_fields'] ?? array(), $id);
        $fresh = $this->model->db()->table('sales_proformas')->where('id', $id)->get()->getRowArray();
        $pdf = (new SalesDocumentService())->proformaPdf($fresh ?: $row, $this->items($id), (new SalesDocumentFieldService())->pdfLines($context, 'proforma', $id));
        if (!empty($pdf['pdf_path'])) {
            $this->model->db()->table('sales_proformas')->where('id', $id)->update(array('pdf_path' => $pdf['pdf_path']));
        }
        return $this->get($context, $id);
    }

    public function send(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->findByRef($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Proforma invoice not found.');
        }
        $to = trim((string) ($payload['to'] ?? ($row['customer_email'] ?? '')));
        if ($to === '') {
            throw new \InvalidArgumentException('Customer email is required. Open the proforma, enter the email, then send.');
        }
        $token = trim((string) ($row['public_token'] ?? ''));
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
        }
        $mail = new SalesMailService();
        $brandId = (int) ($row['brand_id'] ?? 1);
        $publicUrl = $mail->publicProformaUrl($token, $brandId);
        $items = $this->items((int) $row['id']);
        $fields = (new SalesDocumentFieldService())->pdfLines($context, 'proforma', (int) $row['id']);
        $docs = new SalesDocumentService();
        $pdf = $docs->proformaPdf($row, $items, $fields);
        $preview = $docs->previewHtml('proforma', 'Proforma Invoice', (string) $row['proforma_no'], $row, $items, $fields);
        $orderNo = '';
        $paidLabel = '';
        $dueLabel = '';
        $ord = null;
        if (!empty($row['quote_id']) && $this->model->tableExists('sales_orders')) {
            $orderQuery = $this->model->db()->table('sales_orders')->where('quote_id', (int) $row['quote_id']);
            if (!empty($row['company_id'])) {
                $orderQuery->where('company_id', (int) $row['company_id']);
            }
            $ord = $orderQuery->orderBy('id', 'DESC')->get()->getRowArray();
            if ($ord) {
                $orderNo = (string) ($ord['order_no'] ?? '');
                $paidLabel = 'INR ' . number_format((float) ($ord['paid_amount'] ?? 0), 2);
                $dueLabel = 'INR ' . number_format((float) ($ord['balance_amount'] ?? 0), 2);
            }
        }
        $html = $this->emailHtml($row, $publicUrl, trim((string) ($payload['note'] ?? '')), $preview);
        $tpl = null;
        try {
            $tpls = new SalesEmailTemplateService();
            $tplId = (int) ($payload['template_id'] ?? 0);
            $tpl = $tplId > 0 ? $tpls->get($context, $tplId) : $tpls->findForEvent($context, 'pi_send');
            if ($tpl && (string) ($tpl['event_key'] ?? '') === 'pi_payment_reminder' && (!$ord || (float) ($ord['balance_amount'] ?? 0) <= 0)) {
                throw new \InvalidArgumentException('This order has no outstanding balance, so this reminder is not sent.');
            }
            if ($tpl && strpos((string) ($tpl['event_key'] ?? ''), 'pi_') === 0) {
                $vars = $tpls->varsFromQuote(array(
                    'title' => (string) ($row['customer_name'] ?? ($row['title'] ?? 'Customer')),
                    'company_name' => (string) ($row['customer_name'] ?? ($row['title'] ?? 'Customer')),
                    'proforma_no' => (string) ($row['proforma_no'] ?? ''),
                    'total_amount' => (float) ($row['total_amount'] ?? 0),
                    'sales_order_number' => $orderNo,
                    'order_no' => $orderNo,
                    'paid_amount' => $paidLabel,
                    'outstanding_amount' => $dueLabel,
                ), $context, $publicUrl);
                $custom = $tpls->merge((string) $tpl['body_html'], $vars);
                if (trim($custom) !== '') {
                    $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0 0 16px">'
                        . $custom
                        . $tpls->galleryHtml($tpl['layout'] ?? array())
                        . '</div>'
                        . $html;
                }
            }
        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
        }
        $attach = array();
        $wantFile = !$tpl || !empty($tpl['attach_document']);
        if ($wantFile && !empty($pdf['pdf_path']) && is_file((string) $pdf['pdf_path'])) {
            $attach[] = (string) $pdf['pdf_path'];
        } elseif ($wantFile) {
            $html = '<p>The proforma ' . htmlspecialchars((string) ($row['proforma_no'] ?? ''), ENT_QUOTES, 'UTF-8') . ' is on file, but the PDF could not be attached. Download it from the proforma screen. This is not a tax invoice.</p>' . $html;
        }
        $subject = trim((string) ($payload['subject'] ?? ('Proforma invoice ' . $row['proforma_no'])));
        $sent = $mail->sendHtml($brandId, $to, $subject, $html, 'Proforma ' . $row['proforma_no'] . "\n" . $publicUrl, $attach, array());
        if (empty($sent['success'])) {
            throw new \RuntimeException((string) ($sent['message'] ?? 'Unable to send the proforma email.'));
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update(array(
            'status' => 'Sent',
            'sent_at' => $now,
            'public_token' => $token,
            'customer_email' => $to,
            'pdf_path' => $pdf['pdf_path'] ?? ($row['pdf_path'] ?? null),
            'updated_by' => $this->model->userId($context),
        ));
        try {
            (new SalesEmailLogService())->log($context, array(
                'entity_type' => $ord ? 'order' : 'proforma',
                'entity_id' => $ord ? (int) ($ord['id'] ?? 0) : (int) $row['id'],
                'entity_ref' => $ord ? $orderNo : (string) ($row['proforma_no'] ?? ''),
                'kind' => $tpl ? (string) ($tpl['event_key'] ?? 'proforma') : 'proforma',
                'to_email' => $to,
                'subject' => $subject,
                'body_html' => $html,
                'delivery_status' => 'Sent',
                'pdf_path' => (string) ($attach[0] ?? ''),
                'sent_at' => $now,
            ));
        } catch (\Throwable $e) {
        }
        return $this->get($context, (int) $row['id']);
    }

    public function saveFields(array $context, $id, array $payload): array
    {
        return $this->save($context, $id, $payload);
    }

    public function save(array $context, $id, array $payload): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->findByRef($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Proforma invoice not found.');
        }
        $status = (string) ($row['status'] ?? 'Draft');
        if (in_array($status, array('Accepted', 'Rejected', 'Cancelled'), true)) {
            throw new \InvalidArgumentException('This proforma is closed. Create a new proforma from the quotation to change it.');
        }
        $update = array(
            'updated_by' => $this->model->userId($context),
        );
        if (array_key_exists('customer_email', $payload) || array_key_exists('email', $payload)) {
            $update['customer_email'] = trim((string) ($payload['customer_email'] ?? ($payload['email'] ?? '')));
        }
        if (array_key_exists('valid', $payload) || array_key_exists('valid_until', $payload)) {
            $valid = trim((string) ($payload['valid_until'] ?? ($payload['valid'] ?? '')));
            $update['valid_until'] = $valid !== '' ? $valid : null;
        }
        if (array_key_exists('payment', $payload) || array_key_exists('payment_terms', $payload)) {
            $update['payment_terms'] = trim((string) ($payload['payment_terms'] ?? ($payload['payment'] ?? '')));
        }
        if (array_key_exists('delivery', $payload) || array_key_exists('delivery_terms', $payload)) {
            $update['delivery_terms'] = trim((string) ($payload['delivery_terms'] ?? ($payload['delivery'] ?? '')));
        }
        if (array_key_exists('notes', $payload)) {
            $update['notes'] = (string) $payload['notes'];
        }
        if (array_key_exists('title', $payload) && trim((string) $payload['title']) !== '') {
            $update['title'] = trim((string) $payload['title']);
        }
        if ($this->model->db()->fieldExists('template_id', 'sales_proformas') && (array_key_exists('template_id', $payload) || array_key_exists('template', $payload))) {
            $update['template_id'] = (int) ($payload['template_id'] ?? ($payload['template'] ?? 0)) ?: null;
        }
        if ($this->model->db()->fieldExists('theme_id', 'sales_proformas') && (array_key_exists('theme_id', $payload) || array_key_exists('theme', $payload))) {
            $update['theme_id'] = (int) ($payload['theme_id'] ?? ($payload['theme'] ?? 0)) ?: null;
        }
        if (count($update) > 1) {
            $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update($update);
        }
        if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            (new SalesDocumentFieldService())->saveValues($context, 'proforma', (int) $row['id'], $payload['custom_fields']);
        }
        $fresh = $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->get()->getRowArray();
        try {
            $pdf = (new SalesDocumentService())->proformaPdf($fresh ?: $row, $this->items((int) $row['id']), (new SalesDocumentFieldService())->pdfLines($context, 'proforma', (int) $row['id']));
            if (!empty($pdf['pdf_path'])) {
                $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update(array('pdf_path' => $pdf['pdf_path']));
            }
        } catch (\Throwable $e) {
        }
        return $this->get($context, (int) $row['id']);
    }

    public function publicView(string $token): array
    {
        $row = $this->requirePublic($token);
        if (in_array((string) ($row['status'] ?? ''), array('Sent', 'Draft'), true) && empty($row['viewed_at'])) {
            $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update(array(
                'status' => 'Viewed',
                'viewed_at' => date('Y-m-d H:i:s'),
            ));
            $row['status'] = 'Viewed';
        }
        return $this->publicDto($row);
    }

    public function publicAccept(string $token): array
    {
        $row = $this->requirePublic($token);
        if (in_array((string) ($row['status'] ?? ''), array('Accepted'), true)) {
            $dto = $this->publicDto($row);
            $dto['already'] = true;
            return $dto;
        }
        if (in_array((string) ($row['status'] ?? ''), array('Rejected', 'Cancelled'), true)) {
            throw new \InvalidArgumentException('This proforma can no longer be accepted.');
        }
        $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update(array(
            'status' => 'Accepted',
            'accepted_at' => date('Y-m-d H:i:s'),
        ));
        $fresh = $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->get()->getRowArray();
        $dto = $this->publicDto($fresh ?: $row);
        $dto['already'] = false;
        return $dto;
    }

    public function publicReject(string $token, $reason = ''): array
    {
        $row = $this->requirePublic($token);
        if ((string) ($row['status'] ?? '') === 'Rejected') {
            $dto = $this->publicDto($row);
            $dto['already'] = true;
            return $dto;
        }
        if ((string) ($row['status'] ?? '') === 'Accepted') {
            throw new \InvalidArgumentException('This proforma is already accepted.');
        }
        $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->update(array(
            'status' => 'Rejected',
            'rejected_at' => date('Y-m-d H:i:s'),
            'rejection_reason' => trim((string) $reason),
        ));
        $fresh = $this->model->db()->table('sales_proformas')->where('id', (int) $row['id'])->get()->getRowArray();
        return $this->publicDto($fresh ?: $row);
    }

    public function findByRef(array $context, $ref): ?array
    {
        if (!$this->model->tableExists('sales_proformas')) {
            return null;
        }
        $ref = trim((string) $ref);
        $builder = $this->model->db()->table('sales_proformas');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($ref) && strpos($ref, '-') === false) {
            $builder->where('id', (int) $ref);
        } else {
            $builder->groupStart()->where('proforma_no', $ref)->orWhere('id', (int) $ref)->groupEnd();
        }
        return $builder->get()->getRowArray() ?: null;
    }

    public function toDto(array $row): array
    {
        $quoteNo = '';
        if (!empty($row['quote_no'])) {
            $quoteNo = (string) $row['quote_no'];
        } elseif (!empty($row['quote_id']) && $this->model->tableExists('sales_quotes')) {
            $q = $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $row['quote_id'])->get()->getRowArray();
            $quoteNo = $q ? (string) $q['quote_no'] : '';
        }
        $buyer = trim((string) ($row['account_name'] ?? ''));
        if ($buyer === '' && !empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $row['account_id'])->get()->getRowArray();
            $buyer = $acc ? trim((string) ($acc['name'] ?? '')) : '';
        }
        $title = trim((string) ($row['title'] ?? ''));
        if ($buyer === '') {
            $buyer = $title;
        }
        $version = '';
        if (!empty($row['version_no'])) {
            $version = 'V' . (int) $row['version_no'];
        } elseif (!empty($row['quote_version_id']) && $this->model->tableExists('sales_quote_versions')) {
            $ver = $this->model->db()->table('sales_quote_versions')->select('version_no')->where('id', (int) $row['quote_version_id'])->get()->getRowArray();
            if ($ver) {
                $version = 'V' . (int) ($ver['version_no'] ?? 1);
            }
        }
        $created = (string) ($row['created_at'] ?? '');
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['proforma_no'],
            'customer' => $buyer !== '' ? $buyer : $title,
            'title' => $title,
            'quote' => $quoteNo,
            'quote_id' => $quoteNo,
            'version' => $version,
            'version_id' => (int) ($row['quote_version_id'] ?? 0),
            'date' => $created !== '' ? substr($created, 0, 10) : '',
            'created_at' => $created,
            'valid' => (string) ($row['valid_until'] ?? ''),
            'amount' => (float) ($row['subtotal'] ?? 0),
            'discount' => (float) ($row['discount_amount'] ?? 0),
            'tax' => (float) ($row['tax_amount'] ?? 0),
            'total' => (float) ($row['total_amount'] ?? 0),
            'status' => (string) ($row['status'] ?? 'Draft'),
            'email' => (string) ($row['customer_email'] ?? ''),
            'payment' => (string) ($row['payment_terms'] ?? ''),
            'delivery' => (string) ($row['delivery_terms'] ?? ''),
            'pdf_path' => (string) ($row['pdf_path'] ?? ''),
            'public_token' => (string) ($row['public_token'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'template_id' => (int) ($row['template_id'] ?? 0),
            'theme_id' => (int) ($row['theme_id'] ?? 0),
            'loaded' => false,
        );
    }

    protected function hydrate(array $context, array $row): array
    {
        $dto = $this->toDto($row);
        $items = $this->items((int) $row['id']);
        $fields = (new SalesDocumentFieldService())->valuesFor($context, 'proforma', (int) $row['id'], 'staff');
        $pdfLines = (new SalesDocumentFieldService())->pdfLines($context, 'proforma', (int) $row['id']);
        $preview = '';
        try {
            $preview = (new SalesDocumentService())->previewHtml('proforma', 'Proforma Invoice', (string) $row['proforma_no'], $row, $items, $pdfLines);
        } catch (\Throwable $e) {
        }
        $templates = array();
        $themes = array();
        try {
            $layout = new SalesDocumentLayoutService();
            $templates = $layout->listTemplates($context, 'proforma')['items'] ?? array();
            $themes = $layout->listThemes($context)['items'] ?? array();
        } catch (\Throwable $e) {
        }
        $dto['items'] = $items;
        $dto['custom_fields'] = $fields;
        $dto['preview_html'] = $preview;
        $dto['templates'] = $templates;
        $dto['themes'] = $themes;
        $dto['loaded'] = true;
        return $dto;
    }

    protected function publicDto(array $row): array
    {
        $dto = $this->toDto($row);
        $dto['items'] = $this->items((int) $row['id']);
        $dto['buyer'] = (string) ($row['title'] ?? 'Customer');
        $ctx = array('company_id' => (int) ($row['company_id'] ?? 1), 'brand_id' => (int) ($row['brand_id'] ?? 1), 'is_admin' => true, 'permissions' => array('sales.*'));
        $dto['custom_fields'] = (new SalesDocumentFieldService())->valuesFor($ctx, 'proforma', (int) $row['id'], 'customer');
        $preview = '';
        try {
            $pdfLines = (new SalesDocumentFieldService())->pdfLines($ctx, 'proforma', (int) $row['id']);
            $preview = (new SalesDocumentService())->previewHtml('proforma', 'Proforma Invoice', (string) $row['proforma_no'], $row, $dto['items'], $pdfLines);
        } catch (\Throwable $e) {
        }
        $dto['preview_html'] = $preview;
        return $dto;
    }

    protected function items(int $id): array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_proforma_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_proforma_items')->where('proforma_id', $id)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $item) {
            $out[] = array(
                'name' => (string) ($item['product_name'] ?? 'Item'),
                'product' => (string) ($item['product_name'] ?? 'Item'),
                'qty' => (float) ($item['quantity'] ?? 1),
                'quantity' => (float) ($item['quantity'] ?? 1),
                'uom' => (string) ($item['uom'] ?? 'Nos'),
                'rate' => (float) ($item['unit_price'] ?? 0),
                'discount' => (float) ($item['discount_amount'] ?? 0),
                'tax' => (float) ($item['tax_amount'] ?? 0),
                'amount' => (float) ($item['line_total'] ?? 0),
                'line_total' => (float) ($item['line_total'] ?? 0),
                'total' => (float) ($item['line_total'] ?? 0),
                'delivery_days' => (int) ($item['delivery_days'] ?? 0),
            );
        }
        return $out;
    }

    protected function copyItems(array $header, int $proformaId, array $items): void
    {
        if (!$this->model->tableExists('sales_proforma_items')) {
            return;
        }
        $sort = 0;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $this->model->db()->table('sales_proforma_items')->insert(array(
                'company_id' => $header['company_id'],
                'brand_id' => $header['brand_id'],
                'proforma_id' => $proformaId,
                'product_id' => (int) ($item['product_id'] ?? 0) ?: null,
                'product_name' => (string) ($item['product'] ?? ($item['name'] ?? ($item['product_name'] ?? 'Item'))),
                'sku' => (string) ($item['sku'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'quantity' => (float) ($item['qty'] ?? ($item['quantity'] ?? 1)),
                'uom' => (string) ($item['uom'] ?? 'Nos'),
                'unit_price' => (float) ($item['rate'] ?? ($item['unit_price'] ?? 0)),
                'discount_pct' => (float) ($item['discount_pct'] ?? 0),
                'discount_amount' => (float) ($item['discount'] ?? ($item['discount_amount'] ?? 0)),
                'tax_rate' => (float) ($item['tax_rate'] ?? 0),
                'tax_amount' => (float) ($item['tax'] ?? ($item['tax_amount'] ?? 0)),
                'line_total' => (float) ($item['amount'] ?? ($item['line_total'] ?? ($item['total'] ?? 0))),
                'delivery_days' => (int) ($item['delivery_days'] ?? 0) ?: null,
                'sort_order' => $sort++,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function copyFields(array $context, array $fields, int $proformaId): void
    {
        if (!$fields) {
            return;
        }
        $input = array();
        foreach ($fields as $field) {
            if (!is_array($field) || empty($field['field_key'])) {
                continue;
            }
            $input[(string) $field['field_key']] = $field['value'] ?? '';
        }
        if (!$input) {
            return;
        }
        try {
            (new SalesDocumentFieldService())->saveValues($context, 'proforma', $proformaId, $input);
        } catch (\Throwable $e) {
        }
    }

    protected function emailHtml(array $row, $publicUrl, $note, $previewHtml = ''): string
    {
        $no = htmlspecialchars((string) $row['proforma_no'], ENT_QUOTES, 'UTF-8');
        $buyer = htmlspecialchars((string) ($row['title'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
        $total = htmlspecialchars('₹' . number_format((float) ($row['total_amount'] ?? 0), 2), ENT_QUOTES, 'UTF-8');
        $url = htmlspecialchars((string) $publicUrl, ENT_QUOTES, 'UTF-8');
        $noteHtml = $note !== '' ? '<p>' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>' : '';
        $doc = $previewHtml !== '' ? $previewHtml : '';
        return '<!DOCTYPE html><html><body style="margin:0;padding:24px;font-family:Arial,Helvetica,sans-serif;background:#f4f7fb">'
            . '<div style="max-width:720px;margin:0 auto">'
            . '<div style="background:#fff;border:1px solid #e5e7eb;margin-bottom:16px">'
            . '<div style="background:#1f2a44;color:#fff;padding:20px 24px"><div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase">Proforma invoice</div>'
            . '<div style="font-size:22px;font-weight:800;margin-top:6px">' . $no . '</div></div>'
            . '<div style="padding:24px"><p>Dear <strong>' . $buyer . '</strong>,</p>'
            . '<p>Please review this proforma invoice. Accept it, or reject it and tell us why. This is not the final tax invoice.</p>'
            . $noteHtml
            . '<p><strong>Final amount:</strong> ' . $total . '</p>'
            . '<p><a href="' . $url . '/accept" style="background:#16a34a;color:#fff;padding:12px 18px;text-decoration:none;font-weight:800;border-radius:8px">Accept</a> '
            . '<a href="' . $url . '/reject" style="background:#dc2626;color:#fff;padding:12px 18px;text-decoration:none;font-weight:800;border-radius:8px;margin-left:8px">Reject</a></p>'
            . '<p style="font-size:12px;color:#64748b">Full proforma: <a href="' . $url . '">' . $url . '</a></p></div></div>'
            . $doc
            . '</div></body></html>';
    }

    protected function requirePublic(string $token): array
    {
        $token = trim($token);
        if ($token === '' || !$this->model->tableExists('sales_proformas')) {
            throw new \InvalidArgumentException('Proforma invoice not found.');
        }
        $row = $this->model->db()->table('sales_proformas')->where('public_token', $token)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Proforma invoice not found.');
        }
        return $row;
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}

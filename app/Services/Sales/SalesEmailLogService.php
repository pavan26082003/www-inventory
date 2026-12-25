<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Persists outbound Sales emails (quotation, dispatch, invoice, reminders).
 * PHP 7.4 compatible.
 */
class SalesEmailLogService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function log(array $context, array $data): array
    {
        if (!$this->model->tableExists('sales_email_logs')) {
            return array('id' => 0, 'skipped' => true);
        }
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'entity_type' => (string) ($data['entity_type'] ?? 'quotation'),
            'entity_id' => (int) ($data['entity_id'] ?? 0),
            'entity_ref' => (string) ($data['entity_ref'] ?? ''),
            'kind' => (string) ($data['kind'] ?? 'quotation'),
            'direction' => (string) ($data['direction'] ?? 'outbound'),
            'from_email' => (string) ($data['from_email'] ?? ''),
            'from_name' => (string) ($data['from_name'] ?? ''),
            'salesperson_user_id' => (int) ($data['salesperson_user_id'] ?? ($context['user_id'] ?? 0)) ?: null,
            'salesperson_name' => (string) ($data['salesperson_name'] ?? ($context['display_name'] ?? '')),
            'to_email' => (string) ($data['to_email'] ?? ''),
            'cc_emails' => (string) ($data['cc_emails'] ?? ''),
            'subject' => (string) ($data['subject'] ?? ''),
            'body_html' => (string) ($data['body_html'] ?? ''),
            'body_text' => (string) ($data['body_text'] ?? ''),
            'pdf_path' => (string) ($data['pdf_path'] ?? ''),
            'attachment_paths' => (string) ($data['attachment_paths'] ?? ''),
            'delivery_status' => (string) ($data['delivery_status'] ?? 'Sent'),
            'provider_message' => (string) ($data['provider_message'] ?? ''),
            'sent_at' => (string) ($data['sent_at'] ?? date('Y-m-d H:i:s')),
            'created_by' => $this->model->userId($context) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->model->db()->table('sales_email_logs')->insert($row);
        $row['id'] = (int) $this->model->db()->insertID();
        return $row;
    }

    public function stats7d(array $context): array
    {
        $empty = array(
            'mailboxes' => 0,
            'inbound_7d' => 0,
            'outbound_7d' => 0,
            'outbound_sent_7d' => 0,
            'outbound_failed_7d' => 0,
            'outbound_pending_7d' => 0,
            'delivery_success' => null,
        );
        if (!$this->model->tableExists('sales_email_logs')) {
            return $empty;
        }
        $since = date('Y-m-d H:i:s', strtotime('-7 days'));
        $b = $this->model->db()->table('sales_email_logs');
        $this->model->applyTenant($b, $context);
        $rows = $b->where('created_at >=', $since)->get()->getResultArray();
        $out = 0;
        $in = 0;
        $sent = 0;
        $failed = 0;
        $pending = 0;
        foreach ($rows as $row) {
            $dir = strtolower((string) ($row['direction'] ?? 'outbound'));
            $st = strtolower((string) ($row['delivery_status'] ?? ''));
            if ($dir === 'inbound' || $dir === 'incoming') {
                $in++;
                continue;
            }
            $out++;
            if ($st === 'sent' || $st === 'processed') {
                $sent++;
            } elseif ($st === 'failed') {
                $failed++;
            } else {
                $pending++;
            }
        }
        $den = $sent + $failed;
        $mb = 0;
        if ($this->model->tableExists('sales_email_mailboxes')) {
            $mbq = $this->model->db()->table('sales_email_mailboxes');
            $this->model->applyTenant($mbq, $context);
            $mb = (int) $mbq->where('status', 'Active')->countAllResults();
        }
        $empty['mailboxes'] = $mb;
        $empty['inbound_7d'] = $in;
        $empty['outbound_7d'] = $out;
        $empty['outbound_sent_7d'] = $sent;
        $empty['outbound_failed_7d'] = $failed;
        $empty['outbound_pending_7d'] = $pending;
        $empty['delivery_success'] = $den > 0 ? (int) round(100 * $sent / $den) : null;
        return $empty;
    }

    public function listRecent(array $context, array $filters = array()): array
    {
        if (!$this->model->tableExists('sales_email_logs')) {
            return array('items' => array(), 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => 25, 'filters' => $filters);
        }
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = (int) ($filters['per_page'] ?? 25);
        if (!in_array($per, array(10, 25, 50, 100), true)) {
            $per = 25;
        }
        $b = $this->model->db()->table('sales_email_logs');
        $this->model->applyTenant($b, $context);
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $b->groupStart()->like('subject', $q)->orLike('to_email', $q)->orLike('from_email', $q)->orLike('entity_ref', $q)->groupEnd();
        }
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $b->where('delivery_status', $status);
        }
        $dir = strtolower(trim((string) ($filters['direction'] ?? '')));
        if ($dir === 'inbound' || $dir === 'incoming') {
            $b->groupStart()->where('direction', 'inbound')->orWhere('direction', 'Incoming')->groupEnd();
        } elseif ($dir === 'outbound' || $dir === 'outgoing') {
            $b->groupStart()->where('direction', 'outbound')->orWhere('direction', 'Outgoing')->orWhere('direction', '')->groupEnd();
        }
        if (!empty($filters['from'])) {
            $b->where('created_at >=', $filters['from'] . ' 00:00:00');
        }
        if (!empty($filters['to'])) {
            $b->where('created_at <=', $filters['to'] . ' 23:59:59');
        }
        $total = (int) $b->countAllResults(false);
        $b->orderBy('id', 'DESC')->limit($per, ($page - 1) * $per);
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = array(
                'id' => (int) $row['id'],
                'direction' => (strtolower((string) ($row['direction'] ?? 'outbound')) === 'inbound') ? 'Inbound' : 'Outbound',
                'ticket' => (string) ($row['entity_ref'] ?? ''),
                'from_email' => (string) ($row['from_email'] ?? ''),
                'to_email' => (string) ($row['to_email'] ?? ''),
                'subject' => (string) ($row['subject'] ?? ''),
                'status' => (string) ($row['delivery_status'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ($row['sent_at'] ?? '')),
            );
        }
        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $per)),
            'per_page' => $per,
            'filters' => $filters,
        );
    }

    public function listForEntity(array $context, $entityType, $entityId): array
    {
        if (!$this->model->tableExists('sales_email_logs')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_email_logs')
            ->where('entity_type', (string) $entityType)
            ->where('entity_id', (int) $entityId)
            ->orderBy('id', 'DESC');
        $this->model->applyTenant($builder, $context);
        return $builder->get()->getResultArray();
    }
}

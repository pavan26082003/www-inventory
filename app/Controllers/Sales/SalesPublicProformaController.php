<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Services\Sales\SalesProformaService;

class SalesPublicProformaController extends Controller
{
    public function show($token = '')
    {
        try {
            $doc = (new SalesProformaService())->publicView((string) $token);
            return $this->page($doc, (string) $token);
        } catch (\Throwable $e) {
            return $this->result(false, $e->getMessage(), array());
        }
    }

    public function accept($token = '')
    {
        try {
            $doc = (new SalesProformaService())->publicAccept((string) $token);
            $message = !empty($doc['already'])
                ? 'This proforma was already accepted.'
                : 'Thank you. This proforma invoice is accepted. This is not the final tax invoice.';
            return $this->result(true, $message, $doc);
        } catch (\Throwable $e) {
            return $this->result(false, $e->getMessage(), array());
        }
    }

    public function reject($token = '')
    {
        $method = strtolower((string) $this->request->getMethod());
        if ($method !== 'post') {
            try {
                $doc = (new SalesProformaService())->publicView((string) $token);
                return $this->rejectForm($doc, (string) $token, '');
            } catch (\Throwable $e) {
                return $this->result(false, $e->getMessage(), array());
            }
        }
        $reason = trim((string) ($this->request->getPost('reason') ?? ''));
        if ($reason === '') {
            try {
                $doc = (new SalesProformaService())->publicView((string) $token);
            } catch (\Throwable $e) {
                return $this->result(false, $e->getMessage(), array());
            }
            return $this->rejectForm($doc, (string) $token, 'Tell us why you are rejecting this proforma.');
        }
        try {
            $doc = (new SalesProformaService())->publicReject((string) $token, $reason);
            return $this->result(true, 'The proforma has been rejected.', $doc);
        } catch (\Throwable $e) {
            return $this->result(false, $e->getMessage(), array());
        }
    }

    protected function page(array $doc, $token)
    {
        $no = $this->h($doc['id'] ?? '');
        $buyer = $this->h($doc['customer'] ?? $doc['buyer'] ?? 'Customer');
        $total = $this->h('₹' . number_format((float) ($doc['total'] ?? 0), 2));
        $status = (string) ($doc['status'] ?? '');
        $base = site_url('sales/proforma/public/' . rawurlencode((string) $token));
        if ($status === 'Accepted') {
            $actions = '<p class="meta"><strong>You have accepted this proforma.</strong> This is not the final tax invoice.</p>';
        } elseif ($status === 'Rejected') {
            $actions = '<p class="meta"><strong>You have rejected this proforma.</strong></p>';
        } else {
            $actions = '<p><a class="btn ok" href="' . $this->h($base . '/accept') . '">Accept</a>'
                . '<a class="btn danger" href="' . $this->h($base . '/reject') . '">Reject</a></p>';
        }
        $document = (string) ($doc['preview_html'] ?? '');
        if ($document === '') {
            $rows = '';
            foreach (($doc['items'] ?? array()) as $item) {
                $rows .= '<tr><td>' . $this->h($item['name'] ?? '') . '</td><td>' . $this->h($item['qty'] ?? '') . '</td><td>'
                    . $this->h('₹' . number_format((float) ($item['total'] ?? 0), 2)) . '</td></tr>';
            }
            $document = '<h1 style="margin:0 0 8px;font-size:22px">Proforma invoice ' . $no . '</h1>'
                . '<p class="meta">' . $buyer . '<br>Grand total: <strong>' . $total . '</strong></p>'
                . ($rows !== '' ? '<table style="width:100%;border-collapse:collapse"><tr><th>Item</th><th>Qty</th><th>Amount</th></tr>' . $rows . '</table>' : '');
        }
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Proforma ' . $no . '</title>'
            . '<style>body{font-family:Arial,sans-serif;background:#f8fafc;margin:0;padding:24px}.wrap{max-width:760px;margin:24px auto}'
            . '.actions{margin-top:16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px}'
            . '.btn{display:inline-block;padding:12px 16px;border-radius:10px;color:#fff;text-decoration:none;font-weight:800;margin-right:8px}.ok{background:#16a34a}.danger{background:#dc2626}.meta{color:#64748b;margin:0}</style></head><body><div class="wrap">'
            . $document
            . '<div class="actions">' . $actions . '</div></div></body></html>';
    }

    protected function rejectForm(array $doc, $token, $error)
    {
        $no = $this->h($doc['id'] ?? '');
        $action = $this->h(site_url('sales/proforma/public/' . rawurlencode((string) $token) . '/reject'));
        $err = $error !== '' ? '<p style="color:#dc2626">' . $this->h($error) . '</p>' : '';
        return '<!doctype html><html><head><meta charset="utf-8"><title>Reject proforma</title></head><body style="font-family:Arial,sans-serif;padding:24px">'
            . '<form method="post" action="' . $action . '" style="max-width:560px;margin:40px auto;background:#fff;padding:28px;border:1px solid #e2e8f0;border-radius:14px">'
            . '<h1>Reject proforma ' . $no . '</h1>' . $err
            . '<label>Why are you rejecting this proforma?</label><textarea name="reason" required style="width:100%;min-height:120px"></textarea>'
            . '<p><button type="submit" style="background:#dc2626;color:#fff;border:0;padding:12px 16px;font-weight:800;border-radius:10px">Submit rejection</button></p></form></body></html>';
    }

    protected function result($ok, $message, array $doc)
    {
        $no = $this->h($doc['id'] ?? '');
        return '<!doctype html><html><head><meta charset="utf-8"><title>Proforma</title></head><body style="font-family:Arial,sans-serif;padding:24px">'
            . '<div style="max-width:560px;margin:40px auto;background:#fff;padding:28px;border:1px solid #e2e8f0;border-radius:14px">'
            . '<h1>' . ($ok ? 'Proforma' : 'Proforma link') . '</h1><p>' . $this->h($message) . ($no !== '' ? '<br><strong>' . $no . '</strong>' : '') . '</p></div></body></html>';
    }

    protected function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Services\Sales\SalesQuotationService;

/**
 * Public customer quotation page. No eFactor login.
 * Mirrors Procurement vendor Accept / Reject token links.
 */
class SalesPublicQuotationController extends Controller
{
    public function show($token = '')
    {
        try {
            $quote = (new SalesQuotationService())->publicView((string) $token);
            return $this->page($quote, (string) $token, 'review');
        } catch (\Throwable $e) {
            return $this->resultPage(false, $e->getMessage(), array(), 'error');
        }
    }

    public function accept($token = '')
    {
        try {
            $version = (int) ($this->request->getGet('v') ?? 0);
            $quote = (new SalesQuotationService())->publicAccept((string) $token, $version);
            $already = !empty($quote['already']);
            $orderNo = '';
            if (!empty($quote['order']) && is_array($quote['order'])) {
                $orderNo = (string) ($quote['order']['id'] ?? '');
            }
            $message = $already
                ? 'This quotation was already accepted.'
                : 'Thank you. This quotation is accepted, and your salesperson can see that the lead accepted it.';
            if ($orderNo !== '') {
                $message .= ' Sales order ' . $orderNo . ' has been created.';
            }
            return $this->resultPage(true, $message, $quote, 'accepted');
        } catch (\Throwable $e) {
            return $this->resultPage(false, $e->getMessage(), array(), 'error');
        }
    }

    public function reject($token = '')
    {
        $method = strtolower((string) $this->request->getMethod());
        if ($method !== 'post') {
            try {
                $quote = (new SalesQuotationService())->publicView((string) $token);
                return $this->rejectForm($quote, (string) $token, '');
            } catch (\Throwable $e) {
                return $this->resultPage(false, $e->getMessage(), array(), 'error');
            }
        }
        $reason = trim((string) ($this->request->getPost('reason') ?? ($this->request->getPost('rejection_reason') ?? '')));
        if ($reason === '') {
            try {
                $quote = (new SalesQuotationService())->publicView((string) $token);
            } catch (\Throwable $e) {
                return $this->resultPage(false, $e->getMessage(), array(), 'error');
            }
            return $this->rejectForm($quote, (string) $token, 'Tell us why you are rejecting this quotation.');
        }

        try {
            $version = (int) ($this->request->getGet('v') ?? 0);
            $quote = (new SalesQuotationService())->publicReject((string) $token, $reason, $version);
            $already = !empty($quote['already']);
            $message = $already
                ? 'This quotation was already rejected.'
                : 'The quotation has been rejected. Your salesperson can see the reason on this lead.';
            return $this->resultPage(true, $message, $quote, 'rejected');
        } catch (\Throwable $e) {
            return $this->resultPage(false, $e->getMessage(), array(), 'error');
        }
    }

    protected function page(array $quote, $token, $mode)
    {
        $quoteNo = $this->h($quote['id'] ?? '');
        $buyer = $this->h($quote['customer'] ?? $quote['buyer'] ?? 'Customer');
        $total = $this->h('₹' . number_format((float) ($quote['total'] ?? 0), 2));
        $valid = $this->h($quote['valid'] ?? '—');
        $status = (string) ($quote['status'] ?? '');
        $statusHtml = $this->h($status);
        $response = (string) ($quote['customer_response'] ?? '');
        $reason = $this->h($quote['rejection_reason'] ?? '');
        $base = site_url('sales/quotation/public/' . rawurlencode((string) $token));
        $versionNo = max(1, (int) ($quote['version_no'] ?? 1));
        $baseAccept = $base . '/accept?v=' . $versionNo;
        $baseReject = $base . '/reject?v=' . $versionNo;
        if ($response === 'Lead accepted' || in_array($status, array('Accepted', 'Converted to Order'), true)) {
            $actions = '<p class="meta"><strong>You have accepted this quotation.</strong> Your salesperson can see that on this lead.</p>';
        } elseif ($response === 'Lead rejected' || $status === 'Rejected') {
            $actions = '<p class="meta"><strong>You have rejected this quotation.</strong>'
                . ($reason !== '' ? '<br>Reason: ' . $reason : '') . '</p>';
        } else {
            $actions = '<p class="meta">Accept this quotation, or reject it and tell us why.</p>'
                . '<p><a class="btn ok" href="' . $this->h($baseAccept) . '">Accept</a>'
                . '<a class="btn danger" href="' . $this->h($baseReject) . '">Reject</a></p>';
        }
        $status = $statusHtml;

        $itemRows = '';
        foreach (($quote['items'] ?? array()) as $item) {
            $days = (int) ($item['delivery_days'] ?? 0);
            $itemRows .= '<tr><td>' . $this->h($item['name'] ?? '') . '</td><td style="text-align:right">'
                . $this->h($item['qty'] ?? '') . ' ' . $this->h($item['uom'] ?? '') . '</td><td style="text-align:right">'
                . $this->h('₹' . number_format((float) ($item['total'] ?? 0), 2)) . '</td><td>'
                . ($days > 0 ? ('Delivery will be done in ' . $days . ' days') : '—') . '</td></tr>';
        }
        $document = (string) ($quote['document_html'] ?? '');
        if ($document === '') {
            $document = ($itemRows !== ''
                ? '<table><thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Amount</th><th>Delivery</th></tr></thead><tbody>'
                . $itemRows . '</tbody></table>'
                : '');
        }
        $items = '';
        $extra = '';

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Quotation ' . $quoteNo . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:640px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 6px;font-size:22px}
.meta{color:#64748b;font-size:14px;margin:0 0 18px;line-height:1.5}
table{width:100%;border-collapse:collapse;margin:12px 0 18px;font-size:14px}
th,td{padding:8px 6px;border-bottom:1px solid #e2e8f0;text-align:left}
.btn{display:inline-block;text-decoration:none;border-radius:10px;padding:12px 16px;font-weight:800;font-size:14px;margin-right:8px}
.ok{background:#16a34a;color:#fff}
.danger{background:#dc2626;color:#fff}
</style>
</head>
<body>
<div class="card">
<h1>Quotation ' . $quoteNo . '</h1>
<p class="meta">' . $buyer . '<br>Status: ' . $status . '</p>
' . $document . $actions . '
</div>
</body>
</html>';
    }

    protected function rejectForm(array $quote, $token, $error)
    {
        $quoteNo = $this->h($quote['id'] ?? '');
        $buyer = $this->h($quote['customer'] ?? $quote['buyer'] ?? 'Customer');
        $versionNo = max(1, (int) ($quote['version_no'] ?? 1));
        $action = $this->h(site_url('sales/quotation/public/' . rawurlencode((string) $token) . '/reject?v=' . $versionNo));
        $errorHtml = $error !== '' ? '<p class="meta" style="color:#dc2626">' . $this->h($error) . '</p>' : '';
        $status = (string) ($quote['status'] ?? '');
        $response = (string) ($quote['customer_response'] ?? '');
        if ($response === 'Lead rejected' || $status === 'Rejected') {
            return $this->resultPage(true, 'This quotation was already rejected.', $quote, 'rejected');
        }
        if ($response === 'Lead accepted' || in_array($status, array('Accepted', 'Converted to Order'), true)) {
            return $this->resultPage(false, 'This quotation is already accepted.', $quote, 'error');
        }

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reject quotation ' . $quoteNo . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:560px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 6px;font-size:22px}
.meta{color:#64748b;font-size:14px;margin:0 0 14px;line-height:1.5}
label{display:block;font-size:13px;font-weight:700;margin-bottom:6px}
textarea{width:100%;min-height:120px;border:1px solid #cbd5e1;border-radius:10px;padding:10px;font:inherit;box-sizing:border-box}
button{margin-top:12px;background:#dc2626;color:#fff;border:0;border-radius:10px;padding:12px 16px;font-weight:800;font-size:14px;cursor:pointer}
</style>
</head>
<body>
<div class="card">
<h1>Reject quotation ' . $quoteNo . '</h1>
<p class="meta">' . $buyer . '<br>Tell your salesperson why you are rejecting this quotation. This reason is saved on the lead.</p>
' . $errorHtml . '
<form method="post" action="' . $action . '">
<label for="reason">Why are you rejecting this quotation?</label>
<textarea id="reason" name="reason" required placeholder="For example: price is high, or we chose another supplier"></textarea>
<button type="submit">Submit rejection</button>
</form>
</div>
</body>
</html>';
    }

    protected function resultPage($ok, $message, array $quote, $kind)
    {
        $quoteNo = $this->h($quote['id'] ?? '');
        $title = $ok
            ? ($kind === 'rejected' ? 'Quotation rejected' : 'Quotation accepted')
            : 'Quotation link';
        $color = !$ok ? '#334155' : ($kind === 'rejected' ? '#dc2626' : '#16a34a');
        $safe = $this->h($message);

        return '<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>' . $this->h($title) . '</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:24px}
.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;max-width:560px;margin:40px auto;box-shadow:0 10px 30px rgba(15,23,42,.08)}
h1{margin:0 0 10px;font-size:22px;color:' . $color . '}
p{color:#475569;line-height:1.6}
</style>
</head>
<body>
<div class="card">
<h1>' . $this->h($title) . '</h1>
<p>' . $safe . ($quoteNo !== '' ? '<br><strong>' . $quoteNo . '</strong>' : '') . '</p>
</div>
</body>
</html>';
    }

    protected function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

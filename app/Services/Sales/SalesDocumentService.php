<?php

namespace App\Services\Sales;

/**
 * Quotation / proforma / invoice printable documents (HTML + simple PDF).
 * Uses the selected template (structure) and theme (appearance).
 * PHP 7.4 compatible. No external PDF library required.
 */
class SalesDocumentService
{
    public function quotationPdf(array $quote, array $items = array(), array $fieldLines = array()): array
    {
        return $this->write('quotes', 'Quotation', (string) ($quote['quote_no'] ?? 'QT'), $quote, $items, $fieldLines, 'quote');
    }

    public function invoicePdf(array $invoice, array $order = array(), array $lines = array(), array $fieldLines = array()): array
    {
        $doc = $invoice;
        $doc['title'] = (string) ($order['customer_name'] ?? ($invoice['title'] ?? 'Customer'));
        $doc['quote_no'] = (string) ($invoice['invoice_no'] ?? 'INV');
        $doc['valid_until'] = (string) ($invoice['due_date'] ?? '');
        $doc['payment_terms'] = (string) ($order['payment_terms'] ?? ($invoice['payment_terms'] ?? ''));
        return $this->write('invoices', 'Tax Invoice', (string) ($invoice['invoice_no'] ?? 'INV'), $doc, $lines, $fieldLines, 'invoice');
    }

    public function proformaPdf(array $proforma, array $items = array(), array $fieldLines = array()): array
    {
        $doc = $proforma;
        $doc['quote_no'] = (string) ($proforma['proforma_no'] ?? 'PI');
        return $this->write('proformas', 'Proforma Invoice', (string) ($proforma['proforma_no'] ?? 'PI'), $doc, $items, $fieldLines, 'proforma');
    }

    public function previewHtml($entity, $kind, $number, array $doc, array $items = array(), array $fieldLines = array()): string
    {
        $built = $this->build($entity, $kind, $number, $doc, $items, $fieldLines);
        return $built['embed'];
    }

    protected function write($subdir, $kind, $number, array $doc, array $items, array $fieldLines, $entity): array
    {
        $built = $this->build($entity, $kind, $number, $doc, $items, $fieldLines);
        $dir = $this->ensureDir($subdir);
        $base = preg_replace('/[^A-Za-z0-9\-]/', '_', $number) . '_' . date('YmdHis');
        $htmlPath = $dir . DIRECTORY_SEPARATOR . $base . '.html';
        $pdfPath = $dir . DIRECTORY_SEPARATOR . $base . '.pdf';
        file_put_contents($htmlPath, $built['html']);
        file_put_contents($pdfPath, $this->simplePdf(implode("\n", $built['text']), $kind . ' ' . $number));
        return array(
            'pdf_path' => $pdfPath,
            'html_path' => $htmlPath,
            'public_name' => $base . '.pdf',
            'html' => $built['html'],
        );
    }

    protected function build($entity, $kind, $number, array $doc, array $items, array $fieldLines): array
    {
        $layout = array();
        try {
            $layout = (new SalesDocumentLayoutService())->bundleForRow($entity, $doc);
        } catch (\Throwable $e) {
            $layout = array();
        }
        $theme = !empty($doc['_theme']) && is_array($doc['_theme']) ? $doc['_theme'] : ($layout['theme'] ?? array());
        $template = !empty($doc['_template']) && is_array($doc['_template']) ? $doc['_template'] : ($layout['template'] ?? array());
        $ctx = array(
            'kind' => $kind,
            'number' => $number,
            'banner' => (string) ($theme['banner_color'] ?? '#1f2a44'),
            'accent' => (string) ($theme['accent_color'] ?? '#1d4ed8'),
            'primary' => (string) ($theme['primary_color'] ?? '#1f2a44'),
            'text' => (string) ($theme['text_color'] ?? '#0f172a'),
            'bg' => (string) ($theme['background_color'] ?? '#ffffff'),
            'font' => (string) ($theme['font_family'] ?? 'Arial, Helvetica, sans-serif'),
            'buyer' => (string) ($doc['title'] ?? ($doc['customer'] ?? 'Customer')),
            'total' => number_format((float) ($doc['total_amount'] ?? ($doc['total'] ?? 0)), 2, '.', ''),
            'subtotal' => number_format((float) ($doc['subtotal'] ?? 0), 2, '.', ''),
            'discount' => number_format((float) ($doc['discount_amount'] ?? ($doc['discount'] ?? 0)), 2, '.', ''),
            'tax' => number_format((float) ($doc['tax_amount'] ?? ($doc['tax'] ?? 0)), 2, '.', ''),
            'valid' => (string) ($doc['valid_until'] ?? ($doc['valid'] ?? '—')),
            'payment' => (string) ($doc['payment_terms'] ?? ($doc['payment'] ?? '')),
            'delivery' => (string) ($doc['delivery_terms'] ?? ($doc['delivery'] ?? '')),
            'footer' => (string) ($template['footer_text'] ?? 'Thank you for your business.'),
            'logo' => (string) ($template['logo_url'] ?? ($template['logo_path'] ?? '')),
            'pdf' => (string) ($template['pdf_url'] ?? ($template['pdf_path'] ?? '')),
            'show_banner' => !array_key_exists('show_banner', $template) || !empty($template['show_banner']),
            'show_buyer' => !array_key_exists('show_buyer', $template) || !empty($template['show_buyer']),
            'show_items' => !array_key_exists('show_items', $template) || !empty($template['show_items']),
            'show_totals' => !array_key_exists('show_totals', $template) || !empty($template['show_totals']),
            'show_terms' => !array_key_exists('show_terms', $template) || !empty($template['show_terms']),
            'show_fields' => !array_key_exists('show_custom_fields', $template) || !empty($template['show_custom_fields']),
            'show_footer' => !array_key_exists('show_footer', $template) || !empty($template['show_footer']),
            'items' => $items,
            'field_lines' => $fieldLines,
            'field_blocks' => is_array($doc['_field_blocks'] ?? null) ? $doc['_field_blocks'] : array(),
            'description' => (string) ($doc['document_description'] ?? ($doc['description'] ?? '')),
            'description_title' => (string) (($template['config']['description_title'] ?? '') ?: 'Description'),
            'config' => is_array($template['config'] ?? null) ? $template['config'] : array(),
        );
        $style = strtolower((string) ($template['layout_key'] ?? 'classic'));
        if (!in_array($style, array('classic', 'modern', 'minimal', 'compact', 'premium', 'branded'), true)) {
            $style = 'classic';
        }
        $builtInner = $this->layoutHtml($style, $ctx);
        $textLines = $builtInner['text'];
        $inner = $builtInner['html'];
        $pad = $style === 'compact' ? '12px' : '24px';
        $embed = '<div class="doc-preview" data-layout="' . htmlspecialchars($style) . '" style="font-family:' . htmlspecialchars($ctx['font']) . ';color:' . htmlspecialchars($ctx['text']) . ';background:' . htmlspecialchars($ctx['bg']) . ';padding:' . $pad . ';border:1px solid #e5e7eb;border-radius:12px;overflow:hidden">' . $inner . '</div>';
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($number) . '</title></head><body style="margin:0;font-family:' . htmlspecialchars($ctx['font']) . ';color:' . htmlspecialchars($ctx['text']) . ';background:' . htmlspecialchars($ctx['bg']) . '">' . $embed . '</body></html>';
        return array('html' => $html, 'embed' => $embed, 'text' => $textLines);
    }

    protected function layoutHtml($style, array $ctx): array
    {
        $textLines = array($ctx['kind'] . ' ' . $ctx['number']);
        if (!empty($ctx['show_buyer'])) {
            $textLines[] = 'Buyer: ' . $ctx['buyer'];
        }
        $html = '';
        $logo = $this->logoImg($ctx, $style === 'compact' ? 32 : 42);
        if ($style === 'modern') {
            $html .= '<div style="display:flex;gap:16px"><div style="width:8px;background:' . htmlspecialchars($ctx['accent']) . ';border-radius:8px"></div><div style="flex:1">';
            $html .= '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px">' . $logo;
            $html .= '<div style="text-align:right"><div style="font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:' . htmlspecialchars($ctx['accent']) . '">' . htmlspecialchars($ctx['kind']) . '</div>';
            $html .= '<h1 style="margin:4px 0 0;font-size:26px;font-weight:700">' . htmlspecialchars($ctx['number']) . '</h1></div></div>';
        } elseif ($style === 'minimal') {
            $html .= '<div style="border-bottom:1px solid #e5e7eb;padding-bottom:10px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px">';
            $html .= $logo . '<div style="text-align:right"><div style="font-size:12px;color:#64748b">' . htmlspecialchars($ctx['kind']) . '</div>';
            $html .= '<h1 style="margin:2px 0 0;font-size:22px;font-weight:500">' . htmlspecialchars($ctx['number']) . '</h1></div></div>';
        } elseif ($style === 'compact') {
            $html .= '<table style="width:100%;margin-bottom:8px"><tr><td style="vertical-align:middle">' . ($logo !== '' ? $logo : '<span style="font-size:12px;font-weight:700">' . htmlspecialchars($ctx['kind']) . '</span>') . '</td><td style="text-align:right;font-size:12px;vertical-align:middle"><div>' . htmlspecialchars($ctx['kind']) . '</div>' . htmlspecialchars($ctx['number']) . '</td></tr></table>';
        } elseif ($style === 'premium') {
            $html .= '<div style="border:1px solid ' . htmlspecialchars($ctx['primary']) . ';padding:18px 20px;margin:0 0 18px">';
            $html .= '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px">' . $logo;
            $html .= '<div style="text-align:right;letter-spacing:.18em;text-transform:uppercase;font-size:11px">' . htmlspecialchars($ctx['kind']) . '<div style="letter-spacing:0;font-size:22px;margin-top:6px;font-family:Georgia,serif">' . htmlspecialchars($ctx['number']) . '</div></div></div></div>';
        } elseif ($style === 'branded') {
            $html .= '<div style="background:' . htmlspecialchars($ctx['banner']) . ';color:#fff;padding:20px;margin:-24px -24px 18px;display:flex;align-items:center;gap:14px">';
            $html .= $logo;
            $html .= '<div><div style="font-size:11px;letter-spacing:.14em;text-transform:uppercase;opacity:.85">' . htmlspecialchars($ctx['kind']) . '</div>';
            $html .= '<h1 style="color:#fff;margin:4px 0 0;font-size:22px">' . htmlspecialchars($ctx['number']) . '</h1></div></div>';
        } else {
            $html .= '<div style="background:' . htmlspecialchars($ctx['banner']) . ';color:#fff;padding:16px 20px;margin:0 0 20px;display:flex;align-items:center;gap:12px">';
            $html .= $logo;
            $html .= '<div><div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase">' . htmlspecialchars($ctx['kind']) . '</div>';
            $html .= '<h1 style="color:#fff;margin:6px 0 0;font-size:20px">' . htmlspecialchars($ctx['number']) . '</h1></div></div>';
        }
        if (!empty($ctx['show_buyer'])) {
            $html .= '<p style="margin:0 0 8px;font-size:' . ($style === 'compact' ? '12px' : '13px') . '">Buyer: <strong>' . htmlspecialchars($ctx['buyer']) . '</strong></p>';
        }
        if (!empty($ctx['show_terms'])) {
            $html .= '<p style="margin:0 0 12px;color:#555;font-size:12px">Valid until: ' . htmlspecialchars($ctx['valid'])
                . ' · Payment: ' . htmlspecialchars($ctx['payment']) . ' · Delivery: ' . htmlspecialchars($ctx['delivery']) . '</p>';
            $textLines[] = 'Valid: ' . $ctx['valid'];
            $textLines[] = 'Payment: ' . $ctx['payment'];
            $textLines[] = 'Delivery: ' . $ctx['delivery'];
        }
        $descOn = $this->sectionOn($ctx, 'description', true);
        if ($descOn && trim((string) $ctx['description']) !== '') {
            $html .= '<div style="margin:12px 0 14px"><div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#64748b">' . htmlspecialchars($ctx['description_title']) . '</div>';
            $html .= '<p style="margin:6px 0 0;font-size:13px;line-height:1.55">' . nl2br(htmlspecialchars($ctx['description'])) . '</p></div>';
            $textLines[] = $ctx['description_title'] . ': ' . $ctx['description'];
        }
        if (!empty($ctx['show_items']) && $this->sectionOn($ctx, 'items', true)) {
            $th = $style === 'modern'
                ? 'background:' . htmlspecialchars($ctx['primary']) . ';color:#fff;padding:8px;text-align:left'
                : ($style === 'minimal' ? 'border-bottom:1px solid #ccc;padding:6px 0;text-align:left;font-weight:500' : 'border:1px solid #ccc;padding:8px;text-align:left');
            $td = $style === 'minimal' ? 'border-bottom:1px solid #eee;padding:6px 0' : 'border:1px solid #ccc;padding:8px';
            $html .= '<table style="width:100%;border-collapse:collapse;margin-top:8px;font-size:' . ($style === 'compact' ? '12px' : '13px') . '"><tr><th style="' . $th . '">Item</th><th style="' . $th . '">Qty</th><th style="' . $th . '">Amount</th></tr>';
            $used = $ctx['items'] ?: array(array('product_name' => $ctx['kind'] . ' total', 'quantity' => '1', 'line_total' => $ctx['total']));
            foreach ($used as $item) {
                $name = (string) ($item['product_name'] ?? ($item['name'] ?? ($item['product'] ?? 'Item')));
                $qty = (string) ($item['quantity'] ?? ($item['qty'] ?? '1'));
                $amt = number_format((float) ($item['line_total'] ?? ($item['amount'] ?? ($item['total'] ?? $ctx['total']))), 2, '.', '');
                $html .= '<tr><td style="' . $td . '">' . htmlspecialchars($name) . '</td><td style="' . $td . '">' . htmlspecialchars($qty) . '</td><td style="' . $td . '">' . htmlspecialchars($amt) . '</td></tr>';
                $textLines[] = $name . '  Qty ' . $qty . '  ' . $amt;
            }
            $html .= '</table>';
        }
        if (!empty($ctx['show_fields']) && $this->sectionOn($ctx, 'custom_fields', true)) {
            $html .= $this->fieldsHtml($ctx, $textLines);
        }
        if (!empty($ctx['show_totals'])) {
            $align = $style === 'modern' || $style === 'branded' ? 'text-align:right' : '';
            $html .= '<p style="margin:14px 0 0;' . $align . '">Subtotal: INR ' . htmlspecialchars($ctx['subtotal'])
                . '<br>Discount: INR ' . htmlspecialchars($ctx['discount'])
                . '<br>GST / Tax: INR ' . htmlspecialchars($ctx['tax'])
                . '<br><strong style="font-size:16px;color:' . htmlspecialchars($ctx['primary']) . '">Grand total: INR ' . htmlspecialchars($ctx['total']) . '</strong></p>';
            $textLines[] = 'Grand total: INR ' . $ctx['total'];
        }
        if ($ctx['pdf'] !== '') {
            $html .= '<p style="margin:10px 0 0;font-size:12px"><a href="' . htmlspecialchars($ctx['pdf']) . '">Attached brochure (PDF)</a></p>';
        }
        if (!empty($ctx['show_footer']) && $ctx['footer'] !== '') {
            if ($style === 'branded') {
                $html .= '<div style="margin:18px -24px -24px;padding:12px 24px;background:' . htmlspecialchars($ctx['banner']) . ';color:#fff;font-size:12px">' . htmlspecialchars($ctx['footer']) . '</div>';
            } else {
                $html .= '<p style="margin:14px 0 0;color:#555;font-size:12px">' . htmlspecialchars($ctx['footer']) . '</p>';
            }
            $textLines[] = $ctx['footer'];
        }
        if ($style === 'modern') {
            $html .= '</div></div>';
        }
        return array('html' => $html, 'text' => $textLines);
    }

    protected function sectionOn(array $ctx, $key, $default = true): bool
    {
        $sections = $ctx['config']['sections'] ?? array();
        if (!is_array($sections) || !$sections) {
            return $default;
        }
        foreach ($sections as $section) {
            if (($section['key'] ?? '') === $key) {
                return !empty($section['on']);
            }
        }
        return $default;
    }

    protected function logoImg(array $ctx, $height = 40): string
    {
        $src = trim((string) ($ctx['logo'] ?? ''));
        if ($src === '') {
            return '';
        }
        return '<img src="' . htmlspecialchars($src) . '" alt="Logo" style="height:' . (int) $height . 'px;max-width:140px;object-fit:contain;background:#fff;padding:4px;border-radius:6px">';
    }

    protected function fieldsHtml(array $ctx, array &$textLines): string
    {
        $blocks = $ctx['field_blocks'];
        if (!$blocks && !empty($ctx['field_lines'])) {
            $html = '<div style="margin-top:12px;font-size:13px">';
            foreach ($ctx['field_lines'] as $line) {
                $html .= htmlspecialchars((string) $line) . '<br>';
                $textLines[] = (string) $line;
            }
            return $html . '</div>';
        }
        if (!$blocks) {
            return '';
        }
        $html = '<div style="margin-top:12px">';
        foreach ($blocks as $block) {
            $label = (string) ($block['label'] ?? '');
            $value = (string) ($block['value'] ?? '');
            $type = (string) ($block['type'] ?? 'text');
            $textLines[] = $label . ': ' . $value;
            if (($type === 'photo' || $type === 'image') && $value !== '' && preg_match('/\.(png|jpe?g|webp|gif)(\?|$)/i', $value)) {
                $html .= '<div style="margin:8px 0"><div style="font-size:11px;color:#64748b">' . htmlspecialchars($label) . '</div><img src="' . htmlspecialchars($value) . '" alt="" style="max-width:180px;max-height:120px;object-fit:contain;border:1px solid #e5e7eb;border-radius:8px"></div>';
            } elseif ($type === 'pdf' && $value !== '') {
                $html .= '<p style="margin:6px 0;font-size:13px">' . htmlspecialchars($label) . ': <a href="' . htmlspecialchars($value) . '">Open PDF</a></p>';
            } else {
                $html .= '<p style="margin:4px 0;font-size:13px">' . htmlspecialchars($label) . ': ' . htmlspecialchars($value !== '' ? $value : '—') . '</p>';
            }
        }
        return $html . '</div>';
    }

    protected function ensureDir($subdir): string
    {
        $root = WRITEPATH . 'sales' . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($root)) {
            @mkdir($root, 0775, true);
        }
        return $root;
    }

    protected function simplePdf($text, $title = 'Document'): string
    {
        $text = str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), (string) $text);
        $lines = preg_split("/\r\n|\n|\r/", $text);
        $content = "BT /F1 11 Tf 50 780 Td\n";
        $first = true;
        foreach ($lines as $line) {
            if (!$first) {
                $content .= "0 -16 Td\n";
            }
            $first = false;
            $content .= '(' . $line . ") Tj\n";
        }
        $content .= "ET";
        $len = strlen($content);
        $objects = array();
        $objects[] = "1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n";
        $objects[] = "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n";
        $objects[] = "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources<< /Font<< /F1 5 0 R >> >> >>endobj\n";
        $objects[] = "4 0 obj<< /Length " . $len . " >>stream\n" . $content . "\nendstream endobj\n";
        $objects[] = "5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = array(0);
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($offsets)) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < count($offsets); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer<< /Size " . count($offsets) . " /Root 1 0 R /Info<< /Title (" . str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $title) . ") >> >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}

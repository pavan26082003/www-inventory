<?php

namespace App\Services\procurement;

/**
 * Shared printable / email document chrome matching Purchase Order theme.
 * Dark header, party cards, fact grid, line table, totals, commercial terms.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementPoThemeDocumentHtml
{
    public static function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }

    public static function display($value, $fallback = '—')
    {
        $v = trim((string) $value);
        return $v !== '' ? $v : $fallback;
    }

    public static function printableCss()
    {
        return '
:root{--po-card:#fff;--po-text:#0f172a;--po-muted:#64748b;--po-line:#e2e8f0;--po-soft:#f8fafc;--po-doc-top-bg:#111827;--po-doc-top-text:#f8fafc;--po-doc-top-muted:rgba(248,250,252,.72)}
*{box-sizing:border-box}
body{margin:0;font-family:"Segoe UI",Arial,sans-serif;background:#eef2f7;color:var(--po-text)}
.po-toolbar{position:sticky;top:0;z-index:5;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;background:#fff;border-bottom:1px solid var(--po-line)}
.po-toolbar strong{font-size:14px}
.po-toolbar .po-actions{display:flex;gap:8px}
.po-btn{border:1px solid var(--po-line);background:#fff;color:var(--po-text);min-height:34px;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:650;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.po-btn.primary{background:#25346f;border-color:#25346f;color:#fff}
.po-wrap{padding:16px;max-width:980px;margin:0 auto}
.po-document{border:1px solid var(--po-line);border-radius:8px;overflow:hidden;background:var(--po-card)}
.po-doc-top{display:flex;justify-content:space-between;gap:14px;padding:18px 20px;background:var(--po-doc-top-bg);color:var(--po-doc-top-text)}
.po-doc-top span{display:block;color:var(--po-doc-top-muted);font-size:10px;letter-spacing:.1em;text-transform:uppercase;font-weight:700}
.po-doc-top strong{display:block;margin-top:5px;font-size:22px;font-weight:650;line-height:1.15}
.po-doc-subtitle{margin-top:6px;font-size:13px;color:var(--po-doc-top-muted)}
.po-doc-grand{text-align:right}
.po-doc-section{padding:16px}
.po-doc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
.po-doc-party{padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft)}
.po-doc-party label{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted);font-weight:700;margin-bottom:6px}
.po-doc-party strong{display:block;font-size:14px;line-height:1.3}
.po-doc-party p{margin:6px 0 0;font-size:12px;color:var(--po-muted);line-height:1.45}
.po-doc-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}
.po-doc-fact{padding:10px;border:1px solid var(--po-line);border-radius:6px;background:var(--po-soft)}
.po-doc-fact span{display:block;font-size:9px;color:var(--po-muted);text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.po-doc-fact strong{display:block;margin-top:5px;font-size:12px;line-height:1.3}
.po-table{width:100%;border-collapse:separate;border-spacing:0;table-layout:fixed}
.po-table th{padding:10px 11px;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--po-muted);border-bottom:1px solid var(--po-line);background:var(--po-soft);font-weight:700}
.po-table td{padding:11px;border-bottom:1px solid #eef2f7;vertical-align:middle;font-size:12px;line-height:1.35}
.po-num{text-align:right}
.po-doc-totals{display:flex;justify-content:flex-end;margin-top:16px}
.po-doc-totals-table{width:320px;max-width:100%;border-collapse:collapse;border:1px solid var(--po-line)}
.po-doc-totals-table td{padding:12px 14px}
.po-doc-totals-table .muted{color:var(--po-muted)}
.po-doc-totals-table .total-row td{border-top:1px solid var(--po-line);font-weight:800;background:var(--po-soft)}
.po-doc-terms{margin-top:12px;padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft)}
.po-doc-terms h4{margin:0 0 9px;font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-terms dl{display:grid;grid-template-columns:150px 1fr;gap:8px 12px;margin:0}
.po-doc-terms dt{font-size:12px;color:var(--po-muted);font-weight:600}
.po-doc-terms dd{margin:0;font-size:12px;font-weight:620}
.po-doc-notes{margin-top:10px;padding:12px;border:1px dashed var(--po-line);border-radius:8px}
.po-doc-notes-label{display:block;margin-bottom:6px;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-notes-text{font-size:13px;line-height:1.6}
@media(max-width:760px){.po-doc-grid,.po-doc-facts{grid-template-columns:1fr 1fr}.po-doc-top{flex-direction:column}.po-doc-grand{text-align:left}}
@media(max-width:560px){.po-doc-grid,.po-doc-facts{grid-template-columns:1fr}.po-doc-terms dl{grid-template-columns:1fr}}
@media print{body{background:#fff}.po-toolbar{display:none!important}.po-wrap{padding:0;max-width:none}.po-document{border:0;border-radius:0}}
';
    }

    /**
     * @param array $spec keys: toolbar_title, doc_kind, doc_no, subtitle, grand_label, grand_amount,
     *   party_left_label, party_left_name, party_left_lines (array), party_right_*, facts (label=>value),
     *   table_headers, table_rows (array of cell arrays), totals (label=>value, last is grand),
     *   terms (label=>value), notes_label, notes_html, page_title
     */
    public static function printablePage(array $spec)
    {
        $toolbar = self::esc(self::display($spec['toolbar_title'] ?? 'Document', 'Document'));
        $docKind = self::esc(self::display($spec['doc_kind'] ?? 'Document', 'Document'));
        $docNo = self::esc(self::display($spec['doc_no'] ?? '', '—'));
        $subtitle = self::esc(self::display($spec['subtitle'] ?? '', ''));
        $grandLabel = self::esc(self::display($spec['grand_label'] ?? 'Total', 'Total'));
        $grandAmount = self::esc(isset($spec['grand_amount_html']) ? $spec['grand_amount_html'] : self::money($spec['grand_amount'] ?? 0));
        $pageTitle = self::esc(self::display($spec['page_title'] ?? ($spec['doc_kind'] . ' ' . $spec['doc_no']), 'Document'));

        $leftLines = '';
        foreach ((array) ($spec['party_left_lines'] ?? array()) as $line) {
            $leftLines .= ($leftLines === '' ? '' : '<br>') . self::esc($line);
        }
        $rightLines = '';
        foreach ((array) ($spec['party_right_lines'] ?? array()) as $line) {
            $rightLines .= ($rightLines === '' ? '' : '<br>') . self::esc($line);
        }

        $factsHtml = '';
        foreach ((array) ($spec['facts'] ?? array()) as $label => $value) {
            $factsHtml .= '<div class="po-doc-fact"><span>' . self::esc($label) . '</span><strong>'
                . self::esc(self::display($value, '—')) . '</strong></div>';
        }

        $headers = (array) ($spec['table_headers'] ?? array('#', 'Description', 'Amount'));
        $th = '';
        foreach ($headers as $h) {
            $isNum = is_array($h) ? !empty($h['num']) : false;
            $label = is_array($h) ? (string) ($h['label'] ?? '') : (string) $h;
            $th .= '<th' . ($isNum ? ' class="po-num"' : '') . '>' . self::esc($label) . '</th>';
        }
        $rowsHtml = '';
        foreach ((array) ($spec['table_rows'] ?? array()) as $row) {
            $rowsHtml .= '<tr>';
            foreach ($row as $cell) {
                if (is_array($cell)) {
                    $rowsHtml .= '<td' . (!empty($cell['num']) ? ' class="po-num"' : '') . '>'
                        . (!empty($cell['html']) ? $cell['html'] : self::esc((string) ($cell['text'] ?? '')))
                        . '</td>';
                } else {
                    $rowsHtml .= '<td>' . self::esc((string) $cell) . '</td>';
                }
            }
            $rowsHtml .= '</tr>';
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="' . max(1, count($headers)) . '">No line items</td></tr>';
        }

        $totalsHtml = '';
        $totals = (array) ($spec['totals'] ?? array());
        $keys = array_keys($totals);
        $last = count($keys) - 1;
        foreach ($keys as $i => $label) {
            $cls = $i === $last ? ' class="total-row"' : '';
            $labelCls = $i === $last ? '' : ' class="muted"';
            $totalsHtml .= '<tr' . $cls . '><td' . $labelCls . '>' . self::esc($label) . '</td>'
                . '<td class="po-num">' . self::esc(is_numeric($totals[$label]) ? self::money($totals[$label]) : (string) $totals[$label]) . '</td></tr>';
        }

        $termsHtml = '';
        $terms = (array) ($spec['terms'] ?? array());
        if (!empty($terms)) {
            $termsHtml = '<div class="po-doc-terms"><h4>Commercial Terms</h4><dl>';
            foreach ($terms as $dt => $dd) {
                $termsHtml .= '<dt>' . self::esc($dt) . '</dt><dd>' . self::esc(self::display($dd, '—')) . '</dd>';
            }
            $termsHtml .= '</dl></div>';
        }

        $notesHtml = '';
        $notes = trim((string) ($spec['notes'] ?? ''));
        if ($notes !== '') {
            $notesHtml = '<div class="po-doc-notes"><span class="po-doc-notes-label">'
                . self::esc(self::display($spec['notes_label'] ?? 'Notes', 'Notes')) . '</span>'
                . '<div class="po-doc-notes-text">' . nl2br(self::esc($notes)) . '</div></div>';
        }

        $subtitleHtml = $subtitle !== '' && $subtitle !== '—'
            ? '<div class="po-doc-subtitle">' . $subtitle . '</div>'
            : '';

        $body = '<div class="po-document">'
            . '<div class="po-doc-top">'
            . '<div><span>' . $docKind . '</span><strong>' . $docNo . '</strong>' . $subtitleHtml . '</div>'
            . '<div class="po-doc-grand"><span>' . $grandLabel . '</span><strong>' . $grandAmount . '</strong></div>'
            . '</div>'
            . '<div class="po-doc-section">'
            . '<div class="po-doc-grid">'
            . '<div class="po-doc-party"><label>' . self::esc(self::display($spec['party_left_label'] ?? 'Vendor', 'Vendor')) . '</label>'
            . '<strong>' . self::esc(self::display($spec['party_left_name'] ?? '—', '—')) . '</strong>'
            . ($leftLines !== '' ? '<p>' . $leftLines . '</p>' : '') . '</div>'
            . '<div class="po-doc-party"><label>' . self::esc(self::display($spec['party_right_label'] ?? 'Ship To', 'Ship To')) . '</label>'
            . '<strong>' . self::esc(self::display($spec['party_right_name'] ?? '—', '—')) . '</strong>'
            . ($rightLines !== '' ? '<p>' . $rightLines . '</p>' : '') . '</div>'
            . '</div>'
            . ($factsHtml !== '' ? '<div class="po-doc-facts">' . $factsHtml . '</div>' : '')
            . '<div class="po-doc-table-wrap"><table class="po-table"><thead><tr>' . $th . '</tr></thead><tbody>' . $rowsHtml . '</tbody></table></div>'
            . ($totalsHtml !== '' ? '<div class="po-doc-totals"><table class="po-doc-totals-table">' . $totalsHtml . '</table></div>' : '')
            . $termsHtml
            . $notesHtml
            . '</div></div>';

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $pageTitle . '</title><style>' . self::printableCss() . '</style></head><body>'
            . '<div class="po-toolbar"><strong>' . $toolbar . '</strong>'
            . '<div class="po-actions"><button type="button" class="po-btn primary" onclick="window.print()">Print / Save PDF</button></div></div>'
            . '<div class="po-wrap">' . $body . '</div>'
            . '</body></html>';
    }

    /**
     * Email HTML with same dark hero / card language as PO emails.
     * @param array $spec company, title, subtitle, amount_label, amount, intro_html, meta (label=>value),
     *   party_left_*, party_right_*, cta_url, cta_label, cta_hint, footer, banner_html
     */
    public static function emailPage(array $spec)
    {
        $company = self::esc(self::display($spec['company'] ?? 'Procurement', 'Procurement'));
        $title = self::esc(self::display($spec['title'] ?? 'Document', 'Document'));
        $subtitle = self::esc(self::display($spec['subtitle'] ?? '', ''));
        $amountLabel = self::esc(self::display($spec['amount_label'] ?? 'Total Amount', 'Total Amount'));
        $amount = self::esc(isset($spec['amount_html']) ? $spec['amount_html'] : self::money($spec['amount'] ?? 0));
        $intro = (string) ($spec['intro_html'] ?? '');
        $footer = self::esc(self::display($spec['footer'] ?? ($company . ' · Procurement'), $company . ' · Procurement'));
        $banner = (string) ($spec['banner_html'] ?? '');

        $metaHtml = '';
        $meta = (array) ($spec['meta'] ?? array());
        if (!empty($meta)) {
            $metaHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 16px;"><tr>';
            $i = 0;
            $count = count($meta);
            foreach ($meta as $label => $value) {
                $pad = ($i === $count - 1) ? '0 0 8px 0' : '0 8px 8px 0';
                $metaHtml .= '<td valign="top" style="width:25%;padding:' . $pad . ';">'
                    . '<div style="border:1px solid #e5e7eb;border-radius:10px;padding:12px;background:#f8fafc;">'
                    . '<div style="font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#6b7280;font-weight:700;">' . self::esc($label) . '</div>'
                    . '<div style="margin-top:6px;font-size:13px;font-weight:700;color:#111827;">' . self::esc(self::display($value, '—')) . '</div>'
                    . '</div></td>';
                $i++;
            }
            $metaHtml .= '</tr></table>';
        }

        $partyHtml = '';
        if (!empty($spec['party_left_name']) || !empty($spec['party_right_name'])) {
            $partyHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px;"><tr>'
                . '<td valign="top" style="width:50%;padding:0 12px 12px 0;">'
                . '<div style="border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#f9fafb;height:100%;">'
                . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:8px;">'
                . self::esc(self::display($spec['party_left_label'] ?? 'Vendor', 'Vendor')) . '</div>'
                . '<div style="font-size:14px;font-weight:700;color:#111827;">' . self::esc(self::display($spec['party_left_name'] ?? '—', '—')) . '</div>'
                . (!empty($spec['party_left_sub']) ? '<div style="margin-top:6px;font-size:13px;color:#475569;">' . self::esc($spec['party_left_sub']) . '</div>' : '')
                . '</div></td>'
                . '<td valign="top" style="width:50%;padding:0 0 12px 0;">'
                . '<div style="border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#f9fafb;height:100%;">'
                . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:8px;">'
                . self::esc(self::display($spec['party_right_label'] ?? 'Purchase Order', 'Purchase Order')) . '</div>'
                . '<div style="font-size:14px;font-weight:700;color:#111827;">' . self::esc(self::display($spec['party_right_name'] ?? '—', '—')) . '</div>'
                . (!empty($spec['party_right_sub']) ? '<div style="margin-top:6px;font-size:13px;color:#475569;">' . self::esc($spec['party_right_sub']) . '</div>' : '')
                . '</div></td></tr></table>';
        }

        $ctaHtml = '';
        $ctaUrl = trim((string) ($spec['cta_url'] ?? ''));
        if ($ctaUrl !== '') {
            $ctaBg = trim((string) ($spec['cta_bg'] ?? '#25346f'));
            if ($ctaBg === '') {
                $ctaBg = '#25346f';
            }
            $ctaHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">'
                . '<tr><td style="padding:16px 18px;">'
                . '<div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#64748b;font-weight:700;margin-bottom:10px;">'
                . self::esc(self::display($spec['cta_heading'] ?? 'Document', 'Document')) . '</div>'
                . '<a href="' . self::esc($ctaUrl) . '" style="display:inline-block;background:' . self::esc($ctaBg) . ';color:#ffffff;text-decoration:none;padding:14px 24px;border-radius:10px;font-weight:700;font-size:14px;">'
                . self::esc(self::display($spec['cta_label'] ?? 'Open document', 'Open document')) . '</a>'
                . (!empty($spec['cta_hint_html'])
                    ? '<div style="margin-top:10px;color:#64748b;font-size:12px;line-height:1.6;">' . $spec['cta_hint_html'] . '</div>'
                    : (!empty($spec['cta_hint']) ? '<div style="margin-top:10px;color:#64748b;font-size:12px;line-height:1.6;">' . self::esc($spec['cta_hint']) . '</div>' : ''))
                . '</td></tr></table>';
        }

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="margin:0;background:#eef2f7;font-family:Arial,Helvetica,sans-serif;color:#111827;">'
            . '<div style="max-width:820px;margin:0 auto;padding:18px;">'
            . '<div style="background:#ffffff;border:1px solid #dbe3ee;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,.06);">'
            . '<div style="padding:24px 26px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#ffffff;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td valign="top">'
            . '<div style="font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#94a3b8;">' . $company . '</div>'
            . '<h1 style="margin:8px 0 0;font-size:28px;line-height:1.2;">' . $title . '</h1>'
            . ($subtitle !== '' ? '<div style="margin-top:6px;font-size:14px;color:#cbd5e1;">' . $subtitle . '</div>' : '')
            . '</td>'
            . '<td valign="top" align="right">'
            . '<div style="display:inline-block;text-align:right;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:12px 14px;min-width:150px;">'
            . '<div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;">' . $amountLabel . '</div>'
            . '<div style="margin-top:4px;font-size:24px;font-weight:700;">' . $amount . '</div>'
            . '</div></td></tr></table></div>'
            . '<div style="padding:24px 26px;">'
            . $banner
            . $intro
            . $ctaHtml
            . $partyHtml
            . $metaHtml
            . (!empty($spec['footer_note_html']) ? '<div style="margin:0 0 8px;font-size:12px;color:#64748b;line-height:1.55;">' . $spec['footer_note_html'] . '</div>' : '')
            . '</div>'
            . '<div style="padding:14px 26px 20px;border-top:1px solid #e5e7eb;background:#f8fafc;font-size:12px;color:#64748b;">' . $footer . '</div>'
            . '</div></div></body></html>';
    }
}

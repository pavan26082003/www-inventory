<?php

namespace App\Services\finance;

/**
 * Extracts voucher fields from imported files (Excel/CSV/PDF/Word/images).
 * Tabular formats stay row-based; unstructured formats become one synthetic row.
 */
class FinanceVoucherImportExtractor
{
    /**
     * @return array<int,array<string,string>>
     */
    public function extractRows(string $filePath, string $extension): array
    {
        $extension = strtolower(trim($extension));
        if (!is_file($filePath)) {
            return array();
        }

        if (in_array($extension, array('csv', 'txt'), true)) {
            return array(); // Controller keeps existing delimited reader.
        }
        if (in_array($extension, array('xlsx', 'xls'), true)) {
            return array(); // Controller keeps existing spreadsheet reader.
        }

        $textResult = $this->extractText($filePath, $extension);
        $text = trim((string) ($textResult['text'] ?? ''));
        if ($text === '') {
            return array();
        }

        $row = $this->parseFieldsFromText($text, $extension, (string) ($textResult['source'] ?? 'text'));
        return array($row);
    }

    /**
     * @return array{text:string,source:string,warning:string}
     */
    public function extractText(string $filePath, string $extension): array
    {
        $extension = strtolower(trim($extension));
        $out = array('text' => '', 'source' => '', 'warning' => '');

        if (in_array($extension, array('pdf'), true)) {
            $pdf = $this->extractPdfText($filePath);
            $out['text'] = $pdf['text'];
            $out['source'] = $pdf['source'];
            if (!$this->isMeaningfulExtractedText($out['text'])) {
                $ocrPdf = $this->extractPdfViaOcr($filePath);
                if ($this->isMeaningfulExtractedText((string) ($ocrPdf['text'] ?? ''))) {
                    $out['text'] = $ocrPdf['text'];
                    $out['source'] = $ocrPdf['source'];
                    $out['warning'] = 'PDF text layer was unreadable; first page was OCR-scanned for extraction.';
                    return $out;
                }
                $out['text'] = '';
                $out['warning'] = 'PDF had no readable text layer. Upload a clearer scan/photo or install pdftotext/pdftoppm OCR tooling.';
            }
            return $out;
        }

        if (in_array($extension, array('docx', 'odt'), true)) {
            $out['text'] = $extension === 'odt'
                ? $this->extractOdtText($filePath)
                : $this->extractDocxText($filePath);
            $out['source'] = $extension === 'odt' ? 'odt_xml' : 'docx_xml';
            if ($out['text'] === '') {
                $out['warning'] = 'Could not read text from the uploaded document.';
            }
            return $out;
        }

        if (in_array($extension, array('doc'), true)) {
            $out['text'] = $this->extractDocBinaryText($filePath);
            $out['source'] = 'doc_strings';
            if ($out['text'] === '') {
                $out['warning'] = 'Could not read text from the legacy DOC file. Prefer DOCX or PDF.';
            }
            return $out;
        }

        if ($extension === 'rtf') {
            $out['text'] = $this->extractRtfText($filePath);
            $out['source'] = 'rtf_text';
            if ($out['text'] === '') {
                $out['warning'] = 'Could not read text from the RTF file.';
            }
            return $out;
        }

        if (in_array($extension, array('jpg', 'jpeg', 'png', 'webp', 'bmp', 'tif', 'tiff', 'gif', 'heic', 'heif'), true)) {
            $ocr = $this->extractImageText($filePath);
            $out['text'] = $ocr['text'];
            $out['source'] = $ocr['source'];
            $out['warning'] = $ocr['warning'];
            return $out;
        }

        $out['warning'] = 'Automatic extraction is not available for this file type yet.';
        return $out;
    }

    /**
     * @return array<string,string>
     */
    public function parseFieldsFromText(string $text, string $extension = '', string $source = 'text'): array
    {
        $normalized = $this->normalizeText($text);
        $lines = $this->rebuildLines($normalized);
        $layout = $this->detectDocumentLayout($normalized, $lines);

        $amount = $this->matchLabeledAmount($normalized, $lines);
        if ($amount === '') {
            $amount = $this->guessLargestAmount($normalized);
        }

        $date = $this->matchDate($normalized, $lines);
        $reference = $this->matchReference($normalized, $lines);
        $party = $this->matchParty($lines, $normalized, $layout);
        $mode = $this->matchPaymentMode($normalized);
        $voucherType = $this->detectVoucherType($normalized, $extension, $layout);
        $narration = $this->buildNarrationSnippet($lines, $layout);
        $gstin = $this->matchGstin($normalized);

        $row = array(
            'voucher type' => $voucherType,
            'voucher date' => $date,
            'reference no' => $reference,
            'party name' => $party,
            'payment mode' => $mode,
            'amount' => $amount,
            'bill amount' => $amount,
            'voucher amount' => $amount,
            'narration' => $narration,
            'description' => $narration,
            'extraction source' => $source,
            'document layout' => $layout,
            'raw text' => mb_substr($normalized, 0, 4000),
        );

        if ($gstin !== '') {
            $row['narration'] = trim($row['narration'] . ($row['narration'] !== '' ? ' | ' : '') . 'GSTIN: ' . $gstin);
        }

        if ($amount !== '' && $voucherType === 'payment') {
            $row['debit account'] = $party !== '' ? $party : 'Expense';
            $row['credit account'] = $mode !== '' && stripos($mode, 'cash') !== false ? 'Cash' : 'Bank';
        } elseif ($amount !== '' && $voucherType === 'receipt') {
            $row['debit account'] = $mode !== '' && stripos($mode, 'cash') !== false ? 'Cash' : 'Bank';
            $row['credit account'] = $party !== '' ? $party : 'Income';
        } elseif ($amount !== '' && in_array($voucherType, array('purchase', 'sales'), true)) {
            $row['debit account'] = $voucherType === 'purchase' ? ($party !== '' ? $party . ' Expense' : 'Purchase Expense') : 'Accounts Receivable';
            $row['credit account'] = $voucherType === 'purchase' ? 'Accounts Payable' : ($party !== '' ? $party . ' Income' : 'Sales Income');
        }

        return $row;
    }

    /**
     * Split OCR blobs into pseudo-lines using common invoice/receipt labels.
     *
     * @return array<int,string>
     */
    protected function rebuildLines(string $text): array
    {
        $text = preg_replace('/\s+(?=(?:Tax\s*Invoice|Invoice\s*No|Invoice\s*Number|Invoice\s*Date|Bill\s*No|Bill\s*Date|Bill\s*To|Ship\s*To|Buyer|Seller|Supplier|Vendor|Customer|Paid\s*To|Received\s*From|Receipt\s*No|Payment\s*Mode|Mode\s*of\s*Payment|Grand\s*Total|Total\s*Amount|Net\s*Amount|Amount\s*Paid|Amount\s*Payable|Total\s*Invoice\s*Value|GST\s*Amount|Amount|PO\s*No|PO\s*Number|Due\s*Date|GSTIN|PAN|UTR|Ref\.?\s*No|Reference\s*No|Date|Dated|IRN|E-Way|Eway)\b)/i', "\n", $text);
        $lines = preg_split('/\R+/', (string) $text) ?: array();
        $lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
        return $lines;
    }

    protected function detectDocumentLayout(string $text, array $lines): string
    {
        if (preg_match('/\b(tax\s*invoice|gst\s*invoice|bill\s*of\s*supply)\b/i', $text)) {
            return 'tax_invoice';
        }
        if (preg_match('/\b(payment\s*receipt|amount\s*paid|paid\s*to|received\s*from|collection\s*receipt)\b/i', $text)) {
            return 'payment_receipt';
        }
        if (preg_match('/\b(bank\s*statement|account\s*statement|utr|neft|rtgs|imps)\b/i', $text)) {
            return 'bank_slip';
        }
        if (preg_match('/\b(purchase\s*order|po\s*no)\b/i', $text)) {
            return 'purchase_order';
        }
        if (preg_match('/\b(debit\s*note|credit\s*note)\b/i', $text)) {
            return 'adjustment_note';
        }
        return 'general_voucher';
    }

    /**
     * @return array{text:string,source:string}
     */
    protected function extractPdfText(string $filePath): array
    {
        $binary = $this->findBinary(array(
            getenv('DMS_PDFTOTEXT_BINARY') ?: '',
            getenv('PDFTOTEXT_BINARY') ?: '',
            'C:\\Program Files\\Git\\mingw64\\bin\\pdftotext.exe',
            'C:\\Program Files\\poppler\\Library\\bin\\pdftotext.exe',
            'pdftotext',
        ));
        if ($binary !== '') {
            // Stage to temp path — pdftotext can fail on "Program Files" spaced paths.
            $pdfPath = $this->stageFileForExternalTool($filePath, 'pdf');
            $cleanup = ($pdfPath !== $filePath);
            try {
                $cmd = $this->buildCommand($binary, array('-layout', '-enc', 'UTF-8', $pdfPath, '-'));
                $stdout = $this->runCommand($cmd, 60);
                if ($this->isMeaningfulExtractedText($stdout)) {
                    return array('text' => $stdout, 'source' => 'pdftotext');
                }
            } finally {
                if ($cleanup && is_file($pdfPath)) {
                    @unlink($pdfPath);
                }
            }
        }

        $decoded = $this->extractPdfDecodedText($filePath);
        if ($this->isMeaningfulExtractedText($decoded)) {
            return array('text' => $decoded, 'source' => 'pdf_stream_decode');
        }

        $probe = $this->probePdfText($filePath);
        if ($this->isMeaningfulExtractedText($probe)) {
            return array('text' => $probe, 'source' => 'pdf_probe');
        }

        return array('text' => '', 'source' => 'pdf_empty');
    }

    /**
     * Decode FlateDecode / ASCII85 content streams and pull Tj/TJ text.
     */
    protected function extractPdfDecodedText(string $filePath): string
    {
        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $parts = array();
        $offset = 0;
        $rawLen = strlen($raw);
        while ($offset < $rawLen && preg_match('/<<([\s\S]*?)>>\s*stream\r?\n/', $raw, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $dict = $m[1][0];
            $streamStart = $m[0][1] + strlen($m[0][0]);
            $length = 0;
            if (preg_match('/\/Length\s+(\d+)/', $dict, $lm)) {
                $length = (int) $lm[1];
            }
            if ($length <= 0) {
                $end = strpos($raw, 'endstream', $streamStart);
                if ($end === false) {
                    break;
                }
                $stream = substr($raw, $streamStart, $end - $streamStart);
                $stream = rtrim($stream, "\r\n");
            } else {
                $stream = substr($raw, $streamStart, $length);
            }

            $filters = array();
            if (preg_match('/\/Filter\s*\[\s*([^\]]+)\]/', $dict, $fm)) {
                if (preg_match_all('/\/([A-Za-z0-9]+)/', $fm[1], $names)) {
                    $filters = $names[1];
                }
            } elseif (preg_match('/\/Filter\s*\/([A-Za-z0-9]+)/', $dict, $fm)) {
                $filters = array($fm[1]);
            }

            $decoded = $stream;
            foreach ($filters as $filter) {
                if ($filter === 'ASCII85Decode' || $filter === 'A85') {
                    $decoded = $this->decodeAscii85($decoded);
                    if ($decoded === false) {
                        $decoded = '';
                        break;
                    }
                } elseif ($filter === 'FlateDecode' || $filter === 'Fl') {
                    $inflated = @gzuncompress($decoded);
                    if ($inflated === false) {
                        $inflated = @gzinflate($decoded);
                    }
                    if ($inflated === false && strlen($decoded) > 2) {
                        $inflated = @gzinflate(substr($decoded, 2));
                    }
                    if ($inflated === false) {
                        $decoded = '';
                        break;
                    }
                    $decoded = $inflated;
                } else {
                    // Unsupported filter for this stream.
                    $decoded = '';
                    break;
                }
            }

            if ($decoded !== '') {
                $parts[] = $this->extractPdfOperatorsText($decoded);
            }

            $offset = $streamStart + max(1, $length);
            if ($offset <= $streamStart) {
                $offset = $streamStart + 1;
            }
        }

        return $this->normalizeText(implode("\n", array_filter($parts)));
    }

    /**
     * @return string|false
     */
    protected function decodeAscii85(string $data)
    {
        $data = preg_replace('/\s+/', '', $data);
        if (!is_string($data) || $data === '') {
            return false;
        }
        if (substr($data, -2) === '~>') {
            $data = substr($data, 0, -2);
        }
        $data = str_replace('z', '!!!!!', $data);
        $out = '';
        $len = strlen($data);
        $i = 0;
        while ($i < $len) {
            $take = min(5, $len - $i);
            if ($take <= 0) {
                break;
            }
            $chunk = substr($data, $i, $take);
            $pad = 5 - strlen($chunk);
            if ($pad > 0) {
                $chunk .= str_repeat('u', $pad);
            }
            $value = 0;
            for ($j = 0; $j < 5; $j++) {
                $c = ord($chunk[$j]) - 33;
                if ($c < 0 || $c > 84) {
                    return false;
                }
                $value = ($value * 85) + $c;
            }
            // Keep unsigned 32-bit.
            $bytes = pack('N', $value & 0xFFFFFFFF);
            if ($pad > 0) {
                $bytes = substr($bytes, 0, 4 - $pad);
            }
            $out .= $bytes;
            $i += $take;
        }

        return $out;
    }

    protected function extractPdfOperatorsText(string $content): string
    {
        $chunks = array();

        // TJ arrays: [(Hel) -10 (lo)] TJ
        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $content, $tjMatches)) {
            foreach ($tjMatches[1] as $arr) {
                $line = '';
                if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)/', $arr, $parts)) {
                    foreach ($parts[0] as $part) {
                        $line .= $this->unescapePdfString($part);
                    }
                }
                if (trim($line) !== '') {
                    $chunks[] = $line;
                }
            }
        }

        // Simple Tj / ' / " string draws
        if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)\s*(?:Tj|\'|\")/', $content, $tjSimple)) {
            foreach ($tjSimple[0] as $token) {
                if (!preg_match('/^(\((?:\\\\.|[^\\\\)])*\))/', $token, $sm)) {
                    continue;
                }
                $piece = $this->unescapePdfString($sm[1]);
                if (trim($piece) !== '') {
                    $chunks[] = $piece;
                }
            }
        }

        return implode("\n", $chunks);
    }

    protected function unescapePdfString(string $literal): string
    {
        if ($literal !== '' && $literal[0] === '(' && substr($literal, -1) === ')') {
            $literal = substr($literal, 1, -1);
        }
        $literal = str_replace(
            array('\\n', '\\r', '\\t', '\\b', '\\f', '\\(', '\\)', '\\\\'),
            array("\n", "\r", "\t", "\x08", "\x0c", '(', ')', '\\'),
            $literal
        );
        // Octal escapes \ddd
        $literal = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
            return chr(octdec($m[1]));
        }, $literal);

        return is_string($literal) ? $literal : '';
    }

    protected function isMeaningfulExtractedText(string $text): bool
    {
        $text = trim($text);
        if ($text === '') {
            return false;
        }
        $letters = preg_match_all('/[A-Za-z]/', $text);
        $digits = preg_match_all('/[0-9]/', $text);
        if ($letters < 12 && $digits < 3) {
            return false;
        }
        // Reject mostly binary / metadata garbage.
        if (preg_match('/ReportLab PDF Library|\/Type\s*\/Page|endstream|FlateDecode/i', $text)
            && !preg_match('/\b(amount|invoice|total|vendor|bill|receipt|payment|gst|date)\b/i', $text)) {
            return false;
        }
        $printable = preg_match_all('/[\x20-\x7E\r\n\t]/', $text);
        $ratio = $printable / max(1, strlen($text));
        return $ratio >= 0.85;
    }

    protected function stageFileForExternalTool(string $filePath, string $extension): string
    {
        if (!$this->pathNeedsOcrStaging($filePath)) {
            return $filePath;
        }
        $temp = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'finance_pdf_' . uniqid('', true) . '.' . $extension;
        return @copy($filePath, $temp) ? $temp : $filePath;
    }

    /**
     * OCR first page of scanned PDFs when no text layer exists.
     *
     * @return array{text:string,source:string}
     */
    protected function extractPdfViaOcr(string $filePath): array
    {
        $pdftoppm = $this->findBinary(array(
            getenv('PDFTOPPM_BINARY') ?: '',
            'C:\\Program Files\\poppler\\Library\\bin\\pdftoppm.exe',
            'C:\\Program Files\\Git\\mingw64\\bin\\pdftoppm.exe',
            'pdftoppm',
        ));
        if ($pdftoppm === '') {
            return array('text' => '', 'source' => 'pdf_ocr');
        }

        $tempBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'finance_pdf_ocr_' . uniqid('', true);
        $cmd = $this->buildCommand($pdftoppm, array('-png', '-f', '1', '-l', '1', '-singlefile', $filePath, $tempBase));
        $this->runCommand($cmd, 90);
        $pngPath = $tempBase . '.png';
        if (!is_file($pngPath)) {
            return array('text' => '', 'source' => 'pdf_ocr');
        }

        try {
            $ocr = $this->extractImageText($pngPath);
            return array(
                'text' => (string) ($ocr['text'] ?? ''),
                'source' => 'pdf_ocr',
            );
        } finally {
            @unlink($pngPath);
        }
    }

    protected function extractOdtText(string $filePath): string
    {
        $xml = $this->zipEntryContents($filePath, 'content.xml');
        if ($xml === false || $xml === '') {
            return '';
        }
        $xml = preg_replace('/<text:line-break\b[^>]*\/>/i', "\n", (string) $xml);
        $xml = preg_replace('/<\/text:p>/i', "\n", (string) $xml);
        $text = html_entity_decode(strip_tags((string) $xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        return $this->normalizeText($text);
    }

    protected function extractRtfText(string $filePath): string
    {
        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || $raw === '') {
            return '';
        }
        $text = preg_replace('/\{\\\\\*[^}]+\}/', '', $raw);
        $text = preg_replace('/\{[^}]*\}/', ' ', (string) $text);
        $text = preg_replace('/\\\\([a-zA-Z]+|-?[0-9]+)/', ' ', (string) $text);
        $text = str_replace(array('\\{', '\\}', '\\~', '\\-', '\\\\'), array('', '', ' ', '-', ''), (string) $text);
        return $this->normalizeText($text);
    }

    protected function extractDocxText(string $filePath): string
    {
        $xml = $this->zipEntryContents($filePath, 'word/document.xml');
        if ($xml === false || $xml === '') {
            return '';
        }

        $xml = preg_replace('/<\/w:p>/i', "\n", $xml);
        $xml = preg_replace('/<w:tab\b[^>]*\/>/i', "\t", (string) $xml);
        $text = html_entity_decode(strip_tags((string) $xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        return $this->normalizeText($text);
    }

    protected function extractDocBinaryText(string $filePath): string
    {
        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || $raw === '') {
            return '';
        }

        $chunks = array();
        if (preg_match_all('/[\x20-\x7E]{5,}/', $raw, $m)) {
            foreach ($m[0] as $piece) {
                if (preg_match('/[A-Za-z]{3,}/', $piece)) {
                    $chunks[] = $piece;
                }
            }
        }

        return $this->normalizeText(implode("\n", array_slice($chunks, 0, 400)));
    }

    /**
     * @return array{text:string,source:string,warning:string}
     */
    protected function extractImageText(string $filePath): array
    {
        $ocrSource = $this->prepareImageForOcr($filePath);
        $ocrPath = (string) ($ocrSource['path'] ?? $filePath);
        $cleanup = !empty($ocrSource['temporary']);

        try {
            $tesseract = $this->findBinary(array(
                getenv('DMS_TESSERACT_BINARY') ?: '',
                getenv('TESSERACT_BINARY') ?: '',
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
                'tesseract',
            ));

            if ($tesseract !== '') {
                $tmpBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'finance_ocr_' . uniqid('', true);
                $cmd = $this->buildCommand($tesseract, array($ocrPath, $tmpBase, '-l', 'eng', '--psm', '6'));
                $this->runCommand($cmd, 90);
                $txtFile = $tmpBase . '.txt';
                $text = is_file($txtFile) ? (string) @file_get_contents($txtFile) : '';
                @unlink($txtFile);
                if (trim($text) !== '') {
                    return array('text' => $text, 'source' => 'tesseract', 'warning' => '');
                }
            }

            $win = $this->runWindowsOcr($ocrPath);
            if (trim($win) !== '') {
                return array('text' => $win, 'source' => 'windows_ocr', 'warning' => '');
            }

            $warning = 'Could not read text from the image.';
            if (!empty($ocrSource['converted'])) {
                $warning .= ' The image was normalized for OCR, but no readable text was found.';
            } else {
                $warning .= ' Windows OCR returned empty text.';
            }
            $warning .= ' Try a clearer photo or upload Excel/CSV/PDF with a text layer.';

            return array(
                'text' => '',
                'source' => 'image_ocr',
                'warning' => $warning,
            );
        } finally {
            if ($cleanup && is_file($ocrPath)) {
                @unlink($ocrPath);
            }
        }
    }

    /**
     * Windows OCR breaks on paths with spaces (e.g. Program Files). Copy/convert to a safe temp file.
     *
     * @return array{path:string,temporary:bool,converted:bool}
     */
    protected function prepareImageForOcr(string $filePath): array
    {
        if (!is_file($filePath)) {
            return array('path' => $filePath, 'temporary' => false, 'converted' => false);
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $needsSafePath = $this->pathNeedsOcrStaging($filePath);
        $needsConvert = in_array($extension, array('webp', 'bmp', 'tif', 'tiff', 'gif', 'heic', 'heif'), true);

        if (!$needsSafePath && !$needsConvert) {
            return array('path' => $filePath, 'temporary' => false, 'converted' => false);
        }

        $tempBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'finance_ocr_src_' . uniqid('', true);
        $targetPath = $tempBase . '.png';
        $converted = false;

        if ($needsConvert && extension_loaded('gd')) {
            $image = $this->loadImageWithGd($filePath, $extension);
            if ($image !== null) {
                imagepng($image, $targetPath);
                imagedestroy($image);
                $converted = is_file($targetPath);
            }
        }

        if (!$converted) {
            $sourceExt = $extension !== '' ? $extension : 'png';
            $targetPath = $tempBase . '.' . preg_replace('/[^a-z0-9]+/', '', $sourceExt);
            if (!@copy($filePath, $targetPath)) {
                return array('path' => $filePath, 'temporary' => false, 'converted' => false);
            }
        }

        return array(
            'path' => $targetPath,
            'temporary' => true,
            'converted' => $converted,
        );
    }

    protected function pathNeedsOcrStaging(string $filePath): bool
    {
        if (strpos($filePath, ' ') !== false || strpos($filePath, '(') !== false || strpos($filePath, ')') !== false) {
            return true;
        }

        // WinRT OCR is more reliable with native Windows path separators.
        return DIRECTORY_SEPARATOR === '\\' && strpos($filePath, '/') !== false;
    }

    /**
     * @return resource|null
     */
    protected function loadImageWithGd(string $filePath, string $extension)
    {
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return @imagecreatefromjpeg($filePath) ?: null;
            case 'png':
                return @imagecreatefrompng($filePath) ?: null;
            case 'webp':
                return function_exists('imagecreatefromwebp') ? (@imagecreatefromwebp($filePath) ?: null) : null;
            case 'gif':
                return @imagecreatefromgif($filePath) ?: null;
            case 'bmp':
                return function_exists('imagecreatefrombmp') ? (@imagecreatefrombmp($filePath) ?: null) : null;
            default:
                return null;
        }
    }

    protected function runWindowsOcr(string $filePath): string
    {
        $script = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'windows_ocr.ps1';
        if (!is_file($script)) {
            return '';
        }

        $powershell = $this->findBinary(array(
            'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe',
            'powershell',
        ));
        if ($powershell === '') {
            return '';
        }

        // Always pass a short temp path to WinRT OCR (paths with spaces fail).
        $ocrPath = $filePath;
        $cleanup = false;
        if ($this->pathNeedsOcrStaging($filePath)) {
            $tempBase = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'finance_ocr_win_' . uniqid('', true);
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $ext = preg_replace('/[^a-z0-9]+/', '', $ext);
            if ($ext === '') {
                $ext = 'png';
            }
            $ocrPath = $tempBase . '.' . $ext;
            if (@copy($filePath, $ocrPath)) {
                $cleanup = true;
            } else {
                $ocrPath = $filePath;
            }
        }

        $cmd = $this->buildCommand($powershell, array(
            '-NoProfile',
            '-ExecutionPolicy', 'Bypass',
            '-File', $script,
            '-ImagePath', $ocrPath,
        ));

        try {
            return $this->runCommand($cmd, 90);
        } finally {
            if ($cleanup && is_file($ocrPath)) {
                @unlink($ocrPath);
            }
        }
    }

    protected function probePdfText(string $filePath): string
    {
        $size = filesize($filePath);
        $raw = @file_get_contents($filePath, false, null, 0, min(5000000, $size ?: 0));
        $raw = is_string($raw) ? $raw : '';
        $text = '';

        if (preg_match_all('/\\((\\\\.|[^\\\\)]){2,}\\)/s', $raw, $m)) {
            foreach ($m[0] as $chunk) {
                $piece = trim($chunk, '()');
                $piece = str_replace(array('\\n', '\\r', '\\t'), array("\n", "\r", "\t"), $piece);
                $piece = preg_replace('/\\\\(.)/', '$1', $piece);
                if (preg_match('/[A-Za-z0-9]{2,}/', (string) $piece)) {
                    $text .= $piece . "\n";
                }
                if (strlen($text) > 200000) {
                    break;
                }
            }
        }

        // TJ operator arrays: [(Hello) -10 (World)] TJ
        if (preg_match_all('/\\[((?:\\([^)]*\\)|\\s|-?\\d+\\.?\\d*)+)\\]\\s*TJ/s', $raw, $tjMatches)) {
            foreach ($tjMatches[1] as $arr) {
                if (preg_match_all('/\\((\\\\.|[^\\\\)])*\\)/', $arr, $parts)) {
                    foreach ($parts[0] as $part) {
                        $piece = trim($part, '()');
                        $piece = preg_replace('/\\\\(.)/', '$1', $piece);
                        if (preg_match('/[A-Za-z0-9]/', (string) $piece)) {
                            $text .= $piece;
                        }
                    }
                    $text .= "\n";
                }
            }
        }

        return $this->normalizeText($text);
    }

    protected function matchLabeledAmount(string $text, array $lines = array()): string
    {
        // Prefer totals over tax components.
        $amountToken = '([0-9]{1,3}(?:,[0-9]{2,3})+(?:\.[0-9]{1,2})?|[0-9]+\.[0-9]{1,2}|[0-9]{2,12})';
        $preferredLabels = array(
            'grand\s*total',
            'invoice\s*total',
            'total\s*invoice\s*value',
            'invoice\s*value',
            'net\s*payable',
            'amount\s*payable',
            'total\s*amount\s*payable',
            'balance\s*payable',
            'amount\s*due',
            'total\s*due',
            'total\s*amount',
            'net\s*amount',
            'amount\s*paid',
            'paid\s*amount',
            'invoice\s*amount',
            'bill\s*amount',
            'final\s*amount',
            'total',
            'amount',
            'amt',
        );
        $skipNear = '/\b(cgst|sgst|igst|gst\s*amount|tax\s*amount|taxable|tds|discount|qty|quantity|rate|hsn|page)\b/i';

        foreach ($preferredLabels as $label) {
            $pattern = '/(?:^|[^A-Za-z])(?:' . $label . ')\s*[:\-#]?\s*(?:INR|Rs\.?|₹|USD|\$)?\s*' . $amountToken . '/im';
            if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $m) {
                $full = $m[0];
                if (preg_match($skipNear, $full) && !preg_match('/\b(grand\s*total|invoice\s*total|total\s*invoice|net\s*payable|amount\s*payable)\b/i', $full)) {
                    continue;
                }
                // Ignore "GST Amount 8100" when looking for bare amount/total.
                if (preg_match('/\bgst\s*amount\b/i', $full) && preg_match('/^(?:amount|total|amt)$/i', str_replace(' ', '', $label))) {
                    continue;
                }
                $amount = $this->cleanAmount($m[1]);
                if ($amount !== '') {
                    return $amount;
                }
            }
        }

        // Currency-prefixed amounts.
        if (preg_match_all('/(?:INR|Rs\.?|₹|USD|\$)\s*' . $amountToken . '/i', $text, $m)) {
            $best = '';
            $bestN = 0.0;
            foreach ($m[1] as $candidate) {
                $amount = $this->cleanAmount($candidate);
                $n = (float) $amount;
                if ($amount !== '' && $n > $bestN) {
                    $best = $amount;
                    $bestN = $n;
                }
            }
            if ($best !== '') {
                return $best;
            }
        }

        // Line-oriented: label on one line, value on same/next line (common in PDF Tj output).
        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            if (preg_match('/\b(gst\s*amount|cgst|sgst|igst|taxable|tds)\b/i', $line)) {
                continue;
            }
            if (!preg_match('/\b(grand\s*total|invoice\s*total|total\s*amount|net\s*amount|amount\s*paid|invoice\s*amount|bill\s*amount|amount|total|amt)\b/i', $line)) {
                continue;
            }
            if (preg_match('/' . $amountToken . '/', $line, $m)) {
                $amount = $this->cleanAmount($m[1]);
                if ($amount !== '') {
                    return $amount;
                }
            }
            if (isset($lines[$i + 1]) && preg_match('/^\s*(?:INR|Rs\.?|₹|USD|\$)?\s*' . $amountToken . '\s*$/i', $lines[$i + 1], $m)) {
                $amount = $this->cleanAmount($m[1]);
                if ($amount !== '') {
                    return $amount;
                }
            }
        }

        return '';
    }

    protected function guessLargestAmount(string $text): string
    {
        if (!preg_match_all('/\b([0-9]{1,3}(?:,[0-9]{2,3})+(?:\.[0-9]{1,2})?|[0-9]+\.[0-9]{2}|[0-9]{4,12})\b/', $text, $m)) {
            return '';
        }

        $best = 0.0;
        foreach ($m[1] as $candidate) {
            $n = (float) str_replace(',', '', $candidate);
            if ($n < 1 || ($n >= 1900 && $n <= 2100 && strpos($candidate, '.') === false)) {
                continue;
            }
            // Skip likely GST percentages and small tax component lines when larger totals exist.
            if ($n <= 28 && strpos($candidate, '.') === false) {
                continue;
            }
            if ($n > $best) {
                $best = $n;
            }
        }

        return $best > 0 ? number_format($best, 2, '.', '') : '';
    }

    protected function matchDate(string $text, array $lines = array()): string
    {
        $patterns = array(
            '/(?:invoice\s*date|bill\s*date|voucher\s*date|transaction\s*date|payment\s*date|receipt\s*date|dated)\s*[:\-]?\s*([0-3]?\d[\/\-.][01]?\d[\/\-.](?:\d{4}|\d{2}))/i',
            '/\bdate\s*[:\-]?\s*([0-3]?\d[\/\-.][01]?\d[\/\-.](?:\d{4}|\d{2}))/i',
            '/\b([0-3]?\d[\/\-.][01]?\d[\/\-.](?:\d{4}|\d{2}))\b/',
            '/\b((?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+[0-3]?\d,?\s+\d{4})\b/i',
            '/\b([0-3]?\d\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{4})\b/i',
        );

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $parsed = $this->parseFlexibleDate($m[1]);
                if ($parsed !== '') {
                    return $parsed;
                }
            }
        }

        foreach ($lines as $line) {
            if (preg_match('/\bdate\b/i', $line) && preg_match('/([0-3]?\d[\/\-.][01]?\d[\/\-.](?:\d{4}|\d{2}))/', $line, $m)) {
                $parsed = $this->parseFlexibleDate($m[1]);
                if ($parsed !== '') {
                    return $parsed;
                }
            }
        }

        return '';
    }

    protected function parseFlexibleDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $formats = array('d/m/Y', 'd-m-Y', 'd.m.Y', 'j/n/Y', 'j-n-Y', 'Y-m-d', 'm/d/Y', 'd M Y', 'd M, Y', 'M d Y', 'M d, Y', 'd/m/y', 'd-m-y');
        foreach ($formats as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $value);
            if (!($dt instanceof \DateTime)) {
                continue;
            }
            $errors = \DateTime::getLastErrors();
            if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
                continue;
            }
            // Reject absurd years from 2-digit misreads.
            $year = (int) $dt->format('Y');
            if ($year < 1990 || $year > 2100) {
                continue;
            }
            return $dt->format('Y-m-d');
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return '';
        }

        return date('Y-m-d', $timestamp);
    }

    protected function matchReference(string $text, array $lines = array()): string
    {
        $patterns = array(
            '/(?:invoice\s*(?:no|number|#)|inv\.?\s*no|bill\s*(?:no|number|#)|voucher\s*(?:no|number|#)|reference\s*(?:no|number|#)?|ref\.?\s*(?:no|#)?|receipt\s*(?:no|number|#)|challan\s*(?:no|number|#)|txn\s*(?:id|no)|transaction\s*(?:id|no)|utr(?:\s*no)?|irn)\s*[:\-#]?\s*([A-Za-z0-9][A-Za-z0-9\-\/]{2,})/i',
            '/(?:po\s*(?:no|number|#)|purchase\s*order\s*(?:no|number|#))\s*[:\-#]?\s*([A-Za-z0-9][A-Za-z0-9\-\/]{2,})/i',
        );

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return trim($m[1], " \t:-#");
            }
        }

        foreach ($lines as $line) {
            if (preg_match('/(?:invoice|bill|receipt|ref|utr|po)\b/i', $line) && preg_match('/([A-Z0-9]{2,}[A-Z0-9\-\/]{1,})/i', $line, $m)) {
                return trim($m[1], " \t:-#");
            }
        }

        return '';
    }

    protected function matchGstin(string $text): string
    {
        if (preg_match('/\bGSTIN\s*[:\-]?\s*([0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1})\b/i', $text, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/\b([0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1})\b/', $text, $m)) {
            return strtoupper($m[1]);
        }
        return '';
    }

    /**
     * @param array<int,string> $lines
     */
    protected function matchParty(array $lines, string $text, string $layout = 'general_voucher'): string
    {
        $labelPatterns = array();
        if ($layout === 'tax_invoice' || preg_match('/\b(vendor\s*invoice|tax\s*invoice|invoice)\b/i', $text)) {
            $labelPatterns = array(
                '/(?:^|\n)\s*vendor(?:\s*name)?\s*[:\-]?\s*\n?\s*(.+)$/im',
                '/(?:supplier(?:\s*name)?|seller(?:\s*name)?|from)\s*[:\-]?\s*\n?\s*(.+)$/im',
                '/(?:bill\s*to|buyer(?:\s*name)?|customer(?:\s*name)?|consignee)\s*[:\-]?\s*\n?\s*(.+)$/im',
                '/\bm\/s\.?\s*(.+)$/im',
            );
        } elseif ($layout === 'payment_receipt') {
            $labelPatterns = array(
                '/(?:paid\s*to|pay\s*to|beneficiary(?:\s*name)?|received\s*from|from)\s*[:\-]?\s*\n?\s*(.+)$/im',
            );
        } else {
            $labelPatterns = array(
                '/(?:paid\s*to|received\s*from|bill\s*to|ship\s*to|sold\s*to|buyer|seller|vendor|supplier|customer|party|merchant|biller|from|to)\s*[:\-]?\s*\n?\s*(.+)$/im',
                '/\bm\/s\.?\s*(.+)$/im',
            );
        }

        foreach ($labelPatterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $value = $this->cleanParty($m[1]);
                if ($this->isLikelyPartyName($value)) {
                    return $value;
                }
            }
        }

        $count = count($lines);
        for ($i = 0; $i < $count; $i++) {
            $line = trim($lines[$i]);
            if (!preg_match('/^(?:vendor|supplier|seller|buyer|customer|paid\s*to|bill\s*to|party)\s*[:\-]?$/i', $line)) {
                continue;
            }
            $next = isset($lines[$i + 1]) ? trim($lines[$i + 1]) : '';
            $value = $this->cleanParty($next);
            if ($this->isLikelyPartyName($value)) {
                return $value;
            }
        }

        foreach (array_slice($lines, 0, 20) as $line) {
            $lower = strtolower($line);
            if (preg_match('/\b(invoice|tax|gst|total|amount|date|bill|receipt|voucher|payment|bank|upi|cash|page|original|duplicate|copy|sample|document|testing|extractable|field|value|record|department|confidential|scope)\b/', $lower)) {
                continue;
            }
            if (preg_match('/\b(pvt|private|limited|ltd|llp|enterprises|traders|supplies|suppliers|corp|corporation|company)\b/i', $line)) {
                $value = $this->cleanParty($line);
                if ($this->isLikelyPartyName($value)) {
                    return $value;
                }
            }
        }

        return '';
    }

    protected function isLikelyPartyName(string $value): bool
    {
        $value = trim($value);
        if ($value === '' || strlen($value) < 3 || strlen($value) > 100) {
            return false;
        }
        if (!preg_match('/[A-Za-z]{3,}/', $value)) {
            return false;
        }
        if (preg_match('/\b(invoice|amount|total|date|gst|sample|testing|document|field|value|finance|department|confidential|record)\b/i', $value)) {
            return false;
        }
        if (preg_match('/^\d+$/', $value)) {
            return false;
        }
        return true;
    }

    protected function matchPaymentMode(string $text): string
    {
        if (preg_match('/\bUPI\b/i', $text)) {
            return 'UPI';
        }
        if (preg_match('/\bNEFT|RTGS|IMPS\b/i', $text)) {
            return 'Bank Transfer';
        }
        if (preg_match('/\bcard|visa|mastercard\b/i', $text)) {
            return 'Card';
        }
        if (preg_match('/\bcash\b/i', $text)) {
            return 'Cash';
        }
        if (preg_match('/\bcheque|check\b/i', $text)) {
            return 'Cheque';
        }

        return '';
    }

    protected function detectVoucherType(string $text, string $extension, string $layout = 'general_voucher'): string
    {
        if ($layout === 'payment_receipt' || preg_match('/\b(payment\s*receipt|amount\s*paid|paid\s*to)\b/i', $text)) {
            return 'receipt';
        }
        if ($layout === 'tax_invoice' || preg_match('/\b(tax\s*invoice|gst\s*invoice|bill\s*of\s*supply)\b/i', $text)) {
            return 'purchase';
        }
        if (preg_match('/\b(debit\s*note)\b/i', $text)) {
            return 'debit_note';
        }
        if (preg_match('/\b(credit\s*note)\b/i', $text)) {
            return 'credit_note';
        }
        if (preg_match('/\breceipt|received|collection\b/i', $text)) {
            return 'receipt';
        }
        if (preg_match('/\binvoice|purchase|vendor\s*bill\b/i', $text)) {
            return 'purchase';
        }
        if (preg_match('/\bsales|customer\s*invoice\b/i', $text)) {
            return 'sales';
        }
        if (preg_match('/\bjournal\b/i', $text)) {
            return 'journal';
        }
        if (preg_match('/\bcontra\b/i', $text)) {
            return 'contra';
        }
        if (preg_match('/\bpayment|paid|expense\b/i', $text)) {
            return 'payment';
        }

        return 'payment';
    }

    /**
     * @param array<int,string> $lines
     */
    protected function buildNarrationSnippet(array $lines, string $layout = 'general_voucher'): string
    {
        $prefix = $layout !== 'general_voucher' ? ucwords(str_replace('_', ' ', $layout)) . ' import' : 'Imported voucher';
        $snippet = implode(' | ', array_slice($lines, 0, 8));
        $snippet = preg_replace('/\s+/', ' ', $snippet);
        $snippet = trim(mb_substr((string) $snippet, 0, 450));
        return trim($prefix . ': ' . $snippet);
    }

    protected function cleanAmount(string $value): string
    {
        $value = str_replace(array(',', ' '), '', trim($value));
        if ($value === '' || !is_numeric($value)) {
            return '';
        }
        return number_format((float) $value, 2, '.', '');
    }

    protected function cleanParty(string $value): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));
        $value = preg_replace('/\b(GSTIN|GST|PAN|Phone|Mobile|Email|Invoice\s*No|Receipt\s*No|Bill\s*No|Date|Amount|Payment\s*Mode|Mode|Total|Grand\s*Total)\b.*$/i', '', $value);
        return trim((string) $value, " \t:-|,.");
    }

    protected function normalizeText(string $text): string
    {
        $text = str_replace("\0", '', $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace("/\r\n?/", "\n", (string) $text);
        return trim((string) $text);
    }

    /**
     * @param array<int,string> $candidates
     */
    protected function findBinary(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }
            if (is_file($candidate)) {
                return $candidate;
            }
            // Allow bare command names on PATH.
            if (strpos($candidate, '\\') === false && strpos($candidate, '/') === false) {
                $where = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where' : 'command -v';
                $out = $this->runCommand($where . ' ' . escapeshellarg($candidate), 10);
                $line = trim(strtok($out, "\r\n") ?: '');
                if ($line !== '' && is_file($line)) {
                    return $line;
                }
            }
        }

        return '';
    }

    /**
     * @param array<int,string> $args
     */
    protected function buildCommand(string $binary, array $args): string
    {
        $parts = array(escapeshellarg($binary));
        foreach ($args as $arg) {
            $parts[] = escapeshellarg((string) $arg);
        }
        return implode(' ', $parts);
    }

    protected function runCommand(string $command, int $timeoutSeconds = 60): string
    {
        $descriptors = array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w'),
        );

        $process = @proc_open($command, $descriptors, $pipes, null, null, array('bypass_shell' => false));
        if (!is_resource($process)) {
            return '';
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $start = time();
        while (true) {
            $stdout .= stream_get_contents($pipes[1]);
            $stderr .= stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (empty($status['running'])) {
                break;
            }
            if ((time() - $start) >= $timeoutSeconds) {
                proc_terminate($process);
                break;
            }
            usleep(100000);
        }

        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return trim($stdout);
    }

    /**
     * @return string|false
     */
    protected function zipEntryContents(string $filePath, string $entryName)
    {
        if (class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $contents = $zip->getFromName($entryName);
                $zip->close();
                if ($contents !== false) {
                    return $contents;
                }
            }
        }

        return $this->zipEntryContentsPurePhp($filePath, $entryName);
    }

    /**
     * @return string|false
     */
    protected function zipEntryContentsPurePhp(string $filePath, string $entryName)
    {
        $data = @file_get_contents($filePath);
        if ($data === false || $data === '') {
            return false;
        }

        $eocd = strrpos($data, "PK\x05\x06");
        if ($eocd === false) {
            return false;
        }

        $eocdData = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLength', substr($data, $eocd + 4, 18));
        if (!$eocdData || !isset($eocdData['cdOffset']) || !isset($eocdData['totalEntries'])) {
            return false;
        }

        $offset = (int) $eocdData['cdOffset'];
        $totalEntries = (int) $eocdData['totalEntries'];

        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                return false;
            }

            $header = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset', substr($data, $offset, 46));
            if (!$header) {
                return false;
            }

            $nameLen = (int) $header['nameLen'];
            $extraLen = (int) $header['extraLen'];
            $commentLen = (int) $header['commentLen'];
            $name = substr($data, $offset + 46, $nameLen);

            if ($name === $entryName) {
                $localOffset = (int) $header['localOffset'];
                if (substr($data, $localOffset, 4) !== "PK\x03\x04") {
                    return false;
                }

                $local = unpack('Vsig/vver/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($data, $localOffset, 30));
                if (!$local) {
                    return false;
                }

                $dataOffset = $localOffset + 30 + (int) $local['nameLen'] + (int) $local['extraLen'];
                $compressed = substr($data, $dataOffset, (int) $header['compSize']);
                $method = (int) $header['method'];

                if ($method === 0) {
                    return $compressed;
                }
                if ($method === 8) {
                    $inflated = @gzinflate($compressed);
                    return $inflated !== false ? $inflated : false;
                }

                return false;
            }

            $offset += 46 + $nameLen + $extraLen + $commentLen;
        }

        return false;
    }
}

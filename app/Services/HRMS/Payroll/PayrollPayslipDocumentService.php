<?php

namespace App\Services\HRMS\Payroll;

use App\Services\HRMS\HRMSStorageService;

/**
 * Secure immutable payroll payslip PDF storage.
 *
 * PHP 7.4 compatible. Uses the application's existing App\Libraries\Pdf
 * wrapper, which is already used by Recruitment/Appraisals.
 */
class PayrollPayslipDocumentService
{
    /** @var HRMSStorageService */
    protected $storage;

    public function __construct(?HRMSStorageService $storage = null)
    {
        $this->storage = $storage ?: new HRMSStorageService();
    }

    public function generate(
        $brandId,
        int $hrmsUserId,
        int $factorUserId,
        string $payslipNumber,
        string $payslipMonth,
        string $htmlSnapshot
    ): array {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0 || trim($htmlSnapshot) === '') {
            throw new \InvalidArgumentException('Payslip document input is incomplete.');
        }
        if (!class_exists('\\App\\Libraries\\Pdf')) {
            throw new \RuntimeException('PDF library is not available.');
        }

        $monthKey = preg_replace('/[^0-9\-]+/', '', substr($payslipMonth, 0, 10));
        $monthKey = $monthKey !== '' ? substr($monthKey, 0, 7) : date('Y-m');
        $safeNo = trim((string) preg_replace('/[^A-Za-z0-9._\-]+/', '-', $payslipNumber), '-.');
        if ($safeNo === '') {
            $safeNo = 'payslip-' . $hrmsUserId . '-' . str_replace('-', '', $monthKey);
        }

        if ($factorUserId > 0) {
            $dirKey = $this->storage->employeeKey(
                $factorUserId,
                HRMSStorageService::CAT_OTHER,
                'payroll/payslips/' . $monthKey
            );
        } else {
            // Rare fallback for an HRMS employee record that is not linked to a
            // factor user yet. Keep the file private and brand-scoped.
            $dirKey = $this->storage->brandKey(
                $brandId,
                HRMSStorageService::CAT_OTHER,
                'payroll/payslips/users/' . $hrmsUserId . '/' . $monthKey
            );
        }

        $absoluteDir = $this->storage->ensureDirectory($dirKey);
        // Generated copies are immutable. Demo reset revokes the DB reference
        // but retains prior private PDFs for the audit trail; never overwrite.
        $fileName = $safeNo . '-' . bin2hex(random_bytes(8)) . '.pdf';
        $storageKey = $dirKey . '/' . $fileName;
        $absolutePath = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . $fileName;

        $pdf = new \App\Libraries\Pdf();
        $pdf->SetCreator('HRMS Payroll');
        $pdf->SetAuthor('HRMS');
        $pdf->SetTitle('Payslip ' . $payslipNumber);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 14);
        if (method_exists($pdf, 'setPrintHeader')) {
            $pdf->setPrintHeader(false);
        }
        if (method_exists($pdf, 'setPrintFooter')) {
            $pdf->setPrintFooter(false);
        }
        $pdf->AddPage();
        if (method_exists($pdf, 'SetFont')) {
            $pdf->SetFont('dejavusans', '', 10);
        }

        $clean = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $htmlSnapshot);
        $logoFile = '';
        if (preg_match('/<!--payslip-logo-file:([A-Za-z0-9+\/=]+)-->/', (string) $clean, $logoMatch)) {
            $decoded = base64_decode($logoMatch[1], true);
            if (is_string($decoded) && $decoded !== '' && is_file($decoded)) {
                $logoFile = $decoded;
            }
        }
        $clean = preg_replace('/<!--payslip-logo-file:[A-Za-z0-9+\/=]+-->/', '', (string) $clean);
        $logoForPdf = $this->pdfImage($logoFile);
        if ($logoForPdf === '' && $logoFile !== '') {
            $quoted = preg_quote(str_replace('\\', '/', $logoFile), '#');
            $clean = preg_replace('#<img\b[^>]*src=["\']' . $quoted . '["\'][^>]*>#i', '', (string) $clean);
        } elseif ($logoForPdf !== '' && $logoForPdf !== str_replace('\\', '/', $logoFile)) {
            $clean = str_replace(str_replace('\\', '/', $logoFile), $logoForPdf, (string) $clean);
        }
        if ($logoForPdf !== '' && method_exists($pdf, 'SetAlpha') && method_exists($pdf, 'Image')) {
            $pdf->SetAlpha(0.08);
            $pdf->Image($logoForPdf, 70, 95, 70, 70);
            $pdf->SetAlpha(1);
        }
        $clean = preg_replace('#</?(?:html|body|main)[^>]*>#i', '', (string) $clean);
        $pdf->writeHTML((string) $clean, true, false, true, false, '');
        $pdf->Output($absolutePath, 'F');

        if (!is_file($absolutePath) || (int) @filesize($absolutePath) <= 0) {
            throw new \RuntimeException('Payslip PDF output file was not written.');
        }

        return array(
            'storage_key' => $storageKey,
            'absolute_path' => $absolutePath,
            'download_name' => $fileName,
            'mime' => 'application/pdf',
            'size_bytes' => (int) filesize($absolutePath),
        );
    }

    public function resolve(string $storageKey): string
    {
        return $this->storage->resolveExistingFile($storageKey);
    }

    /**
     * TCPDF stops the request when a PNG has transparency and GD/Imagick is missing.
     * Keep the file when one of those extensions can read it. Otherwise omit it.
     */
    private function pdfImage(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if ($path === '' || !is_file($path)) {
            return '';
        }
        if (!$this->pngHasAlpha($path)) {
            return $path;
        }
        if (extension_loaded('gd') || extension_loaded('imagick')) {
            return $path;
        }
        return '';
    }

    private function pngHasAlpha(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return false;
        }
        $header = fread($handle, 26);
        fclose($handle);
        if (!is_string($header) || strlen($header) < 26 || substr($header, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }
        $colorType = ord($header[25]);
        return $colorType === 4 || $colorType === 6;
    }
}

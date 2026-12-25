<?php

namespace App\Services\HRMS\Recruitment;

use App\Libraries\Pdf;
use App\Services\HRMS\HRMSStorageService;

/** Secured immutable offer PDF generation. PHP 7.4 compatible. */
class OfferDocumentService
{
    /** @var HRMSStorageService */
    protected $storage;

    public function __construct(?HRMSStorageService $storage = null)
    {
        $this->storage = $storage ?: new HRMSStorageService();
    }

    public function generate(array $offer, string $html, string $snapshotHash, int $version): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? '');
        $offerId = (int) ($offer['id'] ?? 0);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $offerId <= 0 || trim($html) === '' || !preg_match('/^[a-f0-9]{64}$/', $snapshotHash)) {
            throw new \InvalidArgumentException('Offer document input is incomplete.');
        }
        $version = max(1, $version);

        // Candidates do not have a factor user yet — store under candidates/{brand}/hrms/recruitment/...
        $storageKeyDir = $this->storage->candidateKey($brandId, 'offer-letters/' . $offerId);
        try {
            $absoluteDir = $this->storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Unable to create secure offer document storage: ' . $e->getMessage());
        }

        $fileName = 'offer-v' . $version . '-' . substr($snapshotHash, 0, 16) . '.pdf';
        $absolutePath = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($absolutePath)) {
            $pdf = new Pdf();
            $pdf->SetCreator('HRMS Recruitment');
            $pdf->SetAuthor((string) ($offer['brand_name'] ?? 'HRMS'));
            $pdf->SetTitle('Offer Letter - ' . (string) ($offer['candidate_name'] ?? 'Candidate'));
            $pdf->SetMargins(18, 18, 18);
            $pdf->SetAutoPageBreak(true, 18);
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->AddPage();
            $pdf->SetFont('dejavusans', '', 10.5);
            $pdf->writeHTML($html, true, false, true, false, '');
            $pdf->Output($absolutePath, 'F');
        }
        if (!is_file($absolutePath) || filesize($absolutePath) <= 0) {
            throw new \RuntimeException('Offer PDF generation failed.');
        }
        return array(
            'relative_path' => $storageKeyDir . '/' . $fileName,
            'absolute_path' => $absolutePath,
            'file_name' => $fileName,
            'mime' => 'application/pdf',
            'size_bytes' => (int) filesize($absolutePath),
        );
    }

    /** @param object $uploadedFile CodeIgniter UploadedFile */
    public function storeUploaded($uploadedFile, array $offer, int $version): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            throw new \InvalidArgumentException('Select a valid final Offer Letter PDF.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            throw new \InvalidArgumentException('The uploaded Offer Letter was already processed.');
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? '');
        $offerId = (int) ($offer['id'] ?? 0);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $offerId <= 0) {
            throw new \InvalidArgumentException('Offer document target is invalid.');
        }
        $name = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'Offer-Letter.pdf';
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new \InvalidArgumentException('Final Offer Letter must be uploaded as a PDF file.');
        }
        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 15 * 1024 * 1024) {
            throw new \InvalidArgumentException('Offer Letter PDF must be between 1 byte and 15 MB.');
        }
        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        if ($mime === '' && method_exists($uploadedFile, 'getClientMimeType')) {
            $mime = strtolower((string) $uploadedFile->getClientMimeType());
        }
        if (!in_array($mime, array('application/pdf','application/octet-stream'), true)) {
            throw new \InvalidArgumentException('The selected Offer Letter is not a valid PDF upload.');
        }
        $version = max(1, $version);
        $storageKeyDir = $this->storage->candidateKey($brandId, 'offer-letters/' . $offerId);
        try {
            $absoluteDir = $this->storage->ensureDirectory($storageKeyDir);
            $storedName = $this->storage->makeStoredFileName($name, 'offer-v' . $version, 'pdf');
            $uploadedFile->move($absoluteDir, $storedName, false);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Unable to store the Offer Letter securely: ' . $e->getMessage());
        }
        $relativePath = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->storage->resolveExistingFile($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath) || filesize($absolutePath) <= 0) {
            throw new \RuntimeException('Unable to verify the stored Offer Letter.');
        }
        $fh = @fopen($absolutePath, 'rb');
        $signature = $fh ? (string) fread($fh, 5) : '';
        if ($fh) { fclose($fh); }
        if ($signature !== '%PDF-') {
            @unlink($absolutePath);
            throw new \InvalidArgumentException('The uploaded file does not contain a valid PDF signature.');
        }
        $hash = (string) hash_file('sha256', $absolutePath);
        return array(
            'relative_path' => $relativePath,
            'absolute_path' => $absolutePath,
            'file_name' => basename(str_replace('\\', '/', $name)),
            'mime' => 'application/pdf',
            'size_bytes' => (int) filesize($absolutePath),
            'sha256' => $hash,
        );
    }

    public function resolve(string $relativePath): array
    {
        $relativePath = str_replace('\\', '/', trim($relativePath));
        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            throw new \InvalidArgumentException('Offer document reference is invalid.');
        }

        $allowed = (
            strpos($relativePath, 'candidates/') === 0
            || strpos($relativePath, 'hrms/recruitment/offers/') === 0
            || strpos($relativePath, 'private/hrms/recruitment/offers/') === 0
        );
        if (!$allowed) {
            throw new \InvalidArgumentException('Offer document reference is invalid.');
        }

        $absolute = $this->storage->resolveExistingFile($relativePath);
        if ($absolute === '' || !is_file($absolute)) {
            throw new \InvalidArgumentException('Offer document was not found.');
        }
        return array('absolute_path' => $absolute, 'mime' => 'application/pdf');
    }
}

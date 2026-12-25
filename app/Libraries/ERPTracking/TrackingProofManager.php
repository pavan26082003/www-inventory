<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use App\Models\Tracking\TrackingProofModel;
use Config\Tracking;

class TrackingProofManager
{
    protected Tracking $config;
    protected TrackingProofModel $proofModel;
    protected TrackingAuditLogger $audit;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
        $this->proofModel = new TrackingProofModel();
        $this->audit = new TrackingAuditLogger();
    }

    public function upload(array $actor, array $payload, $file): array
    {
        $sessionId = (int) ($payload['session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array('success' => false, 'message' => 'Missing session_id.');
        }

        if (!$file || !$file->isValid()) {
            return array('success' => false, 'message' => 'Valid proof file is required.');
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (!in_array($extension, $this->config->allowedProofExtensions, true)) {
            return array('success' => false, 'message' => 'Unsupported proof file type.');
        }

        $maxBytes = $this->config->maxProofFileSizeMb * 1024 * 1024;
        if ((int) $file->getSize() > $maxBytes) {
            return array('success' => false, 'message' => 'Proof file is too large.');
        }

        $brandId = (int) ($payload['brand_id'] ?? $actor['brand_id'] ?? 0);
        $targetRelativeDir = trim($this->config->proofUploadDir, '/') . '/brand_' . $brandId . '/session_' . $sessionId;
        $targetDir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRelativeDir);

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $storedName = 'proof_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $file->move($targetDir, $storedName);

        $relativePath = $targetRelativeDir . '/' . $storedName;
        $absolutePath = $targetDir . DIRECTORY_SEPARATOR . $storedName;
        $hash = is_file($absolutePath) ? hash_file('sha256', $absolutePath) : null;

        $now = date('Y-m-d H:i:s');
        $data = array(
            'session_id' => $sessionId,
            'brand_id' => $brandId,
            'branch_id' => (int) ($payload['branch_id'] ?? $actor['branch_id'] ?? 0),
            'source_module' => trim((string) ($payload['source_module'] ?? '')),
            'reference_type' => trim((string) ($payload['reference_type'] ?? '')),
            'reference_id' => trim((string) ($payload['reference_id'] ?? '')),
            'factor_user_id' => (int) ($payload['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
            'proof_type' => trim((string) ($payload['proof_type'] ?? 'site_photo')),
            'file_original_name' => (string) $file->getClientName(),
            'file_stored_name' => $storedName,
            'file_path' => $relativePath,
            'file_mime' => (string) $file->getClientMimeType(),
            'file_size' => (int) $file->getSize(),
            'hash_value' => $hash,
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'accuracy_meters' => $payload['accuracy_meters'] ?? null,
            'captured_at_device' => $payload['captured_at_device'] ?? null,
            'uploaded_at_server' => $now,
            'verification_status' => 'pending',
            'remarks' => trim((string) ($payload['remarks'] ?? '')),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
        );

        $proofId = $this->proofModel->insertProof($data);
        if ($proofId <= 0) {
            return array('success' => false, 'message' => 'Unable to save proof record.');
        }

        $this->audit->event($sessionId, 'proof_uploaded', 'Proof uploaded', '', array(
            'proof_id' => $proofId,
            'proof_type' => $data['proof_type'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'accuracy_meters' => $data['accuracy_meters'],
        ));

        return array('success' => true, 'message' => 'Proof uploaded.', 'proof_id' => $proofId, 'file_path' => $relativePath);
    }
}

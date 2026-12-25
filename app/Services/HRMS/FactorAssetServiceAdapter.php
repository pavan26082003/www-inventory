<?php

namespace App\Services\HRMS;

use App\Services\Factor\FactorBankService;
use App\Services\Factor\FactorDocumentService;
use App\Services\Factor\FactorStatutoryIdentityService;

/**
 * Same-request bridge from HRMS Employee Setup to the Factor services
 * that already back the external Factor API. PHP 7.4.33.
 */
class FactorAssetServiceAdapter
{
    public function dispatch($path, array $body)
    {
        $path = trim((string) $path, '/');
        try {
            $called = $this->call($path, $body);
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'Factor asset service failed: ' . get_class($e));
            }
            return array(
                'success' => false,
                'message' => 'Factor service failed.',
                'outcome' => 'error',
                'http_status' => 500,
                'source' => 'factor_service',
            );
        }
        if (empty($called['routed'])) {
            return array(
                'success' => false,
                'message' => 'Factor route is not available.',
                'outcome' => 'error',
                'http_status' => 404,
                'source' => 'factor_service',
            );
        }
        return $this->envelope($called['result'], $called['message']);
    }

    private function call($path, array $body)
    {
        $userId = (int) ($body['user_id'] ?? $body['factor_user_id'] ?? 0);
        $actorId = (int) ($body['actor_user_id'] ?? 0);
        $brandId = (string) ($body['brand_id'] ?? $body['brand_code'] ?? '');
        $bank = new FactorBankService();
        $documents = new FactorDocumentService();
        $statutory = new FactorStatutoryIdentityService();

        if ($path === 'bank') {
            return $this->routed($bank->listForUser($userId, $actorId, $brandId), 'Bank accounts loaded (masked).');
        }
        if ($path === 'bank/get') {
            return $this->routed($bank->getAccount($userId, (int) ($body['bank_account_id'] ?? $body['id'] ?? 0), $actorId, $brandId), 'Bank account loaded.');
        }
        if ($path === 'bank/save') {
            return $this->routed($bank->saveAccount($userId, $actorId, $brandId, $body), 'Bank account saved.');
        }
        if ($path === 'bank/archive') {
            return $this->routed($bank->archiveAccount($userId, (int) ($body['bank_account_id'] ?? 0), $actorId, $brandId), 'Bank account archived.');
        }
        if ($path === 'bank/verify') {
            return $this->routed($bank->setVerification(
                $userId,
                (int) ($body['bank_account_id'] ?? 0),
                $actorId,
                $brandId,
                (string) ($body['verification_status'] ?? ''),
                (string) ($body['rejection_reason'] ?? '')
            ), 'Bank verification updated.');
        }
        if ($path === 'bank/destination') {
            return $this->routed($bank->selectDestination(
                $userId,
                $actorId,
                $brandId,
                (int) ($body['bank_account_id'] ?? 0),
                (string) ($body['effective_from'] ?? '')
            ), 'Payroll destination saved.');
        }
        if ($path === 'bank/destination/current') {
            return $this->routed($bank->currentDestination($userId, $actorId, $brandId, (string) ($body['on_date'] ?? '')), 'Payroll destination loaded.');
        }
        if ($path === 'documents') {
            return $this->routed($documents->listForUser($userId, $actorId, $brandId, (string) ($body['category'] ?? '')), 'Documents loaded.');
        }
        if ($path === 'documents/types') {
            return $this->routed($documents->types($actorId, $brandId), 'Document types loaded.');
        }
        if ($path === 'documents/save') {
            return $this->routed($documents->saveMetadata($userId, $actorId, $brandId, $body), 'Document saved.');
        }
        if ($path === 'documents/upload') {
            $bytes = base64_decode((string) ($body['content_base64'] ?? ''), true);
            return $this->routed($documents->storeFile(
                $userId,
                $actorId,
                $brandId,
                (int) ($body['document_id'] ?? 0),
                array(
                    'bytes' => $bytes === false ? '' : $bytes,
                    'extension' => (string) ($body['extension'] ?? ''),
                    'original_name' => (string) ($body['original_name'] ?? ''),
                    'label' => (string) ($body['file_label'] ?? 'file'),
                )
            ), 'Document file stored.');
        }
        if ($path === 'documents/file') {
            return $this->routed($documents->readFile(
                $userId,
                $actorId,
                $brandId,
                (int) ($body['document_id'] ?? 0),
                (int) ($body['file_id'] ?? 0)
            ), 'Document file loaded.');
        }
        if ($path === 'documents/verify') {
            return $this->routed($documents->setVerification(
                $userId,
                $actorId,
                $brandId,
                (int) ($body['document_id'] ?? 0),
                (string) ($body['verification_status'] ?? ''),
                (string) ($body['rejection_reason'] ?? '')
            ), 'Document verification updated.');
        }
        if ($path === 'documents/archive') {
            return $this->routed($documents->archive($userId, $actorId, $brandId, (int) ($body['document_id'] ?? 0)), 'Document archived.');
        }
        if ($path === 'documents/discard') {
            return $this->routed($documents->discardIncomplete($userId, $actorId, $brandId, (int) ($body['document_id'] ?? 0)), 'Incomplete document removed.');
        }
        if ($path === 'statutory/get' || $path === 'statutory') {
            $reveal = !empty($body['reveal']) || !empty($body['unmask']);
            return $this->routed($statutory->getForUser($userId, $actorId, $brandId, $reveal), 'Statutory identifiers loaded.');
        }
        if ($path === 'statutory/save') {
            return $this->routed($statutory->saveForUser($userId, $actorId, $brandId, $body), 'Statutory identifiers saved.');
        }
        return array('routed' => false);
    }

    private function routed($result, $message)
    {
        return array('routed' => true, 'result' => is_array($result) ? $result : array(), 'message' => $message);
    }

    private function envelope(array $result, $okMessage)
    {
        if (!empty($result['ok'])) {
            return array(
                'success' => true,
                'message' => $okMessage,
                'outcome' => 'ok',
                'data' => $result,
                'http_status' => 200,
                'source' => 'factor_service',
                'timestamp' => date('c'),
            );
        }
        $reason = (string) ($result['denial_reason'] ?? '');
        $message = (string) ($result['message'] ?? 'Factor request was not completed.');
        $outcome = 'error';
        $status = 500;
        if (strpos($reason, 'access_denied') === 0) {
            $outcome = 'denied';
            $status = 403;
        } elseif ($reason === 'validation_failed') {
            $outcome = 'validation';
            $status = 422;
        } elseif ($reason === 'storage_failed' || $reason === 'storage_missing') {
            $outcome = 'storage';
            $status = 503;
        } elseif ($reason === 'not_found' || stripos($message, 'not found') !== false) {
            $outcome = 'missing';
            $status = 404;
        }
        return array(
            'success' => false,
            'message' => $message,
            'outcome' => $outcome,
            'data' => $result,
            'http_status' => $status,
            'source' => 'factor_service',
        );
    }
}

<?php

namespace App\Services\HRMS;

/** Server-side Factor bank, document, and statutory client. Calls the Factor HTTP API. PHP 7.4.33. No browser secrets. */
class FactorAssetHttpClient
{
    public function bankList($userId, $actorUserId, $brandId)
    {
        return $this->post('bank', $this->identity($userId, $actorUserId, $brandId));
    }

    /**
     * Payroll register lookup. Same bank read as bankList, run together.
     * A denied or failed user keeps success=false and outcome.
     *
     * @param array<int,int> $userIds
     * @return array<int,array<string,mixed>>
     */
    public function bankListMany(array $userIds, $actorUserId, $brandId)
    {
        $queries = array();
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId > 0 && !isset($queries[$userId])) {
                $query = $this->identity($userId, $actorUserId, $brandId);
                $query['delegation_operation'] = $this->operationFor('bank');
                $queries[$userId] = $query;
            }
        }
        if (!$queries) {
            return array();
        }
        $responses = (new \App\Services\Factor\FactorUniversalApiClient())->getMany('bank', $queries, array(), 8);
        $results = array();
        foreach ($queries as $userId => $query) {
            $results[$userId] = $this->present(isset($responses[$userId]) && is_array($responses[$userId]) ? $responses[$userId] : array());
        }
        return $results;
    }

    public function bankSave($userId, $actorUserId, $brandId, array $data)
    {
        return $this->post('bank/save', array_merge($this->identity($userId, $actorUserId, $brandId), $data));
    }

    public function bankArchive($userId, $actorUserId, $brandId, $accountId)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['bank_account_id'] = (int) $accountId;
        return $this->post('bank/archive', $body);
    }

    public function bankVerify($userId, $actorUserId, $brandId, $accountId, $status, $reason = '')
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['bank_account_id'] = (int) $accountId;
        $body['verification_status'] = (string) $status;
        $body['rejection_reason'] = (string) $reason;
        return $this->post('bank/verify', $body);
    }

    public function bankDestination($userId, $actorUserId, $brandId)
    {
        return $this->post('bank/destination/current', $this->identity($userId, $actorUserId, $brandId));
    }

    public function bankDestinationSet($userId, $actorUserId, $brandId, $accountId, $effectiveFrom = '')
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['bank_account_id'] = (int) $accountId;
        $body['effective_from'] = (string) $effectiveFrom;
        return $this->post('bank/destination', $body);
    }

    public function statutoryGet($userId, $actorUserId, $brandId, $reveal = false)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        if ($reveal) {
            $body['reveal'] = 1;
        }
        return $this->post('statutory/get', $body);
    }

    public function statutorySave($userId, $actorUserId, $brandId, array $data)
    {
        return $this->post('statutory/save', array_merge($this->identity($userId, $actorUserId, $brandId), $data));
    }

    public function documentTypes($actorUserId, $brandId)
    {
        return $this->post('documents/types', array(
            'actor_user_id' => (int) $actorUserId,
            'user_id' => (int) $actorUserId,
            'brand_id' => (string) $brandId,
        ));
    }

    public function documentList($userId, $actorUserId, $brandId)
    {
        return $this->post('documents', $this->identity($userId, $actorUserId, $brandId));
    }

    public function documentSave($userId, $actorUserId, $brandId, array $data)
    {
        return $this->post('documents/save', array_merge($this->identity($userId, $actorUserId, $brandId), $data));
    }

    public function documentUpload($userId, $actorUserId, $brandId, $documentId, $binary, $extension, $originalName, $label)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['document_id'] = (int) $documentId;
        $body['content_base64'] = base64_encode((string) $binary);
        $body['extension'] = (string) $extension;
        $body['original_name'] = (string) $originalName;
        $body['file_label'] = (string) $label;
        return $this->post('documents/upload', $body);
    }

    public function documentFile($userId, $actorUserId, $brandId, $documentId, $fileId)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['document_id'] = (int) $documentId;
        $body['file_id'] = (int) $fileId;
        return $this->post('documents/file', $body);
    }

    public function documentVerify($userId, $actorUserId, $brandId, $documentId, $status, $reason = '')
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['document_id'] = (int) $documentId;
        $body['verification_status'] = (string) $status;
        $body['rejection_reason'] = (string) $reason;
        return $this->post('documents/verify', $body);
    }

    public function documentArchive($userId, $actorUserId, $brandId, $documentId)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['document_id'] = (int) $documentId;
        return $this->post('documents/archive', $body);
    }

    public function documentDiscard($userId, $actorUserId, $brandId, $documentId)
    {
        $body = $this->identity($userId, $actorUserId, $brandId);
        $body['document_id'] = (int) $documentId;
        return $this->post('documents/discard', $body);
    }

    private function identity($userId, $actorUserId, $brandId)
    {
        $brandId = (string) $brandId;
        $userId = (int) $userId;
        return array(
            'user_id' => $userId,
            'factor_user_id' => $userId,
            'actor_user_id' => (int) $actorUserId,
            'brand_id' => $brandId,
            'branch_id' => FactorAssetContext::employeeBranch($brandId, $userId),
        );
    }

    private function post($path, array $body)
    {
        $reads = array(
            'bank', 'bank/get', 'bank/destination/current',
            'documents', 'documents/types',
            'statutory', 'statutory/get',
        );
        $method = in_array($path, $reads, true) ? 'GET' : 'POST';
        $timeout = $path === 'documents/upload' ? 25 : 8;
        return $this->call($method, $path, $body, $timeout);
    }

    /**
     * @param string $method
     * @param string $path
     * @param array<string,mixed> $body
     * @param int $timeout
     * @return array<string,mixed>
     */
    private function call($method, $path, array $body, $timeout)
    {
        if (trim((string) ($body['branch_id'] ?? '')) === '') {
            $body['branch_id'] = FactorAssetContext::employeeBranch(
                (string) ($body['brand_id'] ?? ''),
                (int) ($body['user_id'] ?? 0)
            );
        }
        $body['delegation_operation'] = $this->operationFor($path);
        $headers = array();
        $actor = (int) ($body['actor_user_id'] ?? 0);
        if ($actor > 0) {
            try {
                $proof = \App\Services\Factor\FactorActorProof::issue($actor);
            } catch (\Throwable $e) {
                $proof = '';
            }
            if ($proof !== '') {
                $headers[] = 'X-Factor-Actor-Proof: ' . $proof;
            }
        }
        $http = new \App\Services\Factor\FactorUniversalApiClient();
        $response = $method === 'GET'
            ? $http->get($path, $body, $headers, $timeout)
            : $http->post($path, $body, $headers, $timeout);
        return $this->present(is_array($response) ? $response : array());
    }

    /**
     * @param array<string,mixed> $response
     * @return array<string,mixed>
     */
    private function present(array $response)
    {
        $data = (isset($response['data']) && is_array($response['data'])) ? $response['data'] : array();
        $ok = !empty($response['ok']) || !empty($data['ok']);
        $reason = (string) ($data['denial_reason'] ?? '');
        $message = (string) ($response['message'] ?? ($data['message'] ?? ''));
        $outcome = 'ok';
        if (!$ok) {
            if (strpos($reason, 'access_denied') === 0) {
                $outcome = 'denied';
            } elseif ($reason === 'not_found' || stripos($message, 'not found') !== false) {
                $outcome = 'missing';
            } else {
                $outcome = 'error';
            }
        }
        return array(
            'success' => $ok,
            'message' => $message,
            'outcome' => $outcome,
            'data' => $data,
            'http_status' => (int) ($response['http_status'] ?? 0),
            'source' => 'factor_api',
        );
    }

    /**
     * @param string $path
     * @return string
     */
    private function operationFor($path)
    {
        $map = array(
            'bank' => 'bank.read',
            'bank/get' => 'bank.read',
            'bank/destination/current' => 'bank.read',
            'bank/save' => 'bank.manage',
            'bank/archive' => 'bank.manage',
            'bank/verify' => 'bank.manage',
            'bank/destination' => 'bank.manage',
            'documents' => 'documents.read',
            'documents/types' => 'documents.read',
            'documents/file' => 'documents.read',
            'documents/save' => 'documents.upload',
            'documents/upload' => 'documents.upload',
            'documents/discard' => 'documents.upload',
            'documents/verify' => 'documents.verify',
            'documents/archive' => 'documents.verify',
            'statutory' => 'statutory.read',
            'statutory/get' => 'statutory.read',
            'statutory/save' => 'statutory.manage',
        );
        return isset($map[$path]) ? $map[$path] : '';
    }
}

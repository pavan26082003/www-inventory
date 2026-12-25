<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorDocumentService;
use CodeIgniter\Controller;

/** PHP 7.4.33 compatible. */
class FactorDocumentsApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Documents API is reachable.',
            'data' => array('api' => 'factor_documents', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function listDocuments()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $bound = $this->bindGridFirstServiceCall($payload, (string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if (empty($bound['ok'])) {
            return $this->identityFailure($bound);
        }
        $this->openSensitiveFrame($payload, $bound);
        $service = new FactorDocumentService();
        try {
        $result = $service->listForUser(
            (int) ($bound['user_id'] ?? 0),
            (int) ($bound['actor_user_id'] ?? 0),
            (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
            (string) ($payload['category'] ?? '')
        );
        } finally {
            $this->closeSensitiveFrame();
        }
        if (is_array($result)) {
            $result['grid_id'] = $bound['grid_id'];
            $result['actor_grid_id'] = $bound['actor_grid_id'];
        }
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unauthorized document read.'),
                'data' => $result,
                'source' => 'factor_api',
            ));
        }
        return $this->finish($result, 'Documents loaded.');
    }

    public function types()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->types((int) ($payload['actor_user_id'] ?? 0), (string) ($payload['brand_id'] ?? ''));
        }, 'Document types loaded.');
    }

    public function saveDocument()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->saveMetadata(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                $payload
            );
        }, 'Document saved.');
    }

    public function uploadDocument()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            $bytes = base64_decode((string) ($payload['content_base64'] ?? ''), true);
            return $service->storeFile(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['document_id'] ?? 0),
                array(
                    'bytes' => $bytes === false ? '' : $bytes,
                    'extension' => (string) ($payload['extension'] ?? ''),
                    'original_name' => (string) ($payload['original_name'] ?? ''),
                    'label' => (string) ($payload['file_label'] ?? 'file'),
                )
            );
        }, 'Document file stored.');
    }

    public function readDocumentFile()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->readFile(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['document_id'] ?? 0),
                (int) ($payload['file_id'] ?? 0)
            );
        }, 'Document file loaded.');
    }

    public function verifyDocument()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->setVerification(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['document_id'] ?? 0),
                (string) ($payload['verification_status'] ?? ''),
                (string) ($payload['rejection_reason'] ?? '')
            );
        }, 'Document verification updated.');
    }

    public function archiveDocument()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->archive(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['document_id'] ?? 0)
            );
        }, 'Document archived.');
    }

    public function discardDocument()
    {
        return $this->guarded(function (array $payload, FactorDocumentService $service) {
            return $service->discardIncomplete(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['document_id'] ?? 0)
            );
        }, 'Incomplete document removed.');
    }

    private function guarded(callable $callback, $okMessage)
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $bound = $this->bindGridFirstServiceCall($payload, (string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if (empty($bound['ok'])) {
            return $this->identityFailure($bound);
        }
        if ((int) ($bound['user_id'] ?? 0) > 0) {
            $payload['user_id'] = (int) $bound['user_id'];
            $payload['factor_user_id'] = (int) $bound['user_id'];
            $payload['grid_id'] = $bound['grid_id'];
        }
        if ((int) ($bound['actor_user_id'] ?? 0) > 0) {
            $payload['actor_user_id'] = (int) $bound['actor_user_id'];
            $payload['actor_grid_id'] = $bound['actor_grid_id'];
        }
        $this->openSensitiveFrame($payload, $bound);
        try {
            $result = $callback($payload, new FactorDocumentService());
        } finally {
            $this->closeSensitiveFrame();
        }
        if (is_array($result)) {
            $result['grid_id'] = $bound['grid_id'];
            $result['actor_grid_id'] = $bound['actor_grid_id'];
        }
        return $this->finish($result, $okMessage);
    }

    private function finish(array $result, $okMessage)
    {
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unauthorized document request.'),
                'data' => $result,
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $okMessage,
            'data' => $result,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}

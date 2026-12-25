<?php

namespace Api\V1\ERP;

use App\Services\ERP\ErpUniversalRequestService;
use CodeIgniter\Controller;

/**
 * Authenticated ERP Requests API for module → ERP handoff.
 * HRMS Appraisals must call this HTTP API; it must not write erp_db directly.
 * PHP 7.4 compatible.
 */
class ErpRequestsApiController extends Controller
{
    public function create()
    {
        $auth = $this->requireApiToken();
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }

        $idempotencyKey = $this->idempotencyKeyFromRequest($body);
        if ($idempotencyKey !== '') {
            $body['idempotency_key'] = $idempotencyKey;
        }
        $correlationId = trim((string) ($this->request->getHeaderLine('X-Correlation-Id') ?: ($body['correlation_id'] ?? '')));
        if ($correlationId !== '') {
            $body['correlation_id'] = $correlationId;
        }

        $actorUserId = (int) ($body['actor_user_id'] ?? ($body['requested_by_user_id'] ?? 0));

        try {
            $service = new ErpUniversalRequestService();
            $data = $service->createRequest($body, $actorUserId);
            $message = !empty($data['duplicate'])
                ? 'ERP request already exists for this idempotency key.'
                : 'ERP request accepted and queued. Business action is not yet completed.';
            return $this->jsonSuccess($data, $message);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function status()
    {
        $auth = $this->requireApiToken();
        if ($auth !== null) {
            return $auth;
        }

        $query = array(
            'id' => (int) ($this->request->getGet('id') ?: $this->request->getGet('request_id')),
            'request_no' => (string) $this->request->getGet('request_no'),
            'idempotency_key' => (string) $this->request->getGet('idempotency_key'),
            'correlation_id' => (string) $this->request->getGet('correlation_id'),
        );

        // Also accept JSON body for POST status probes.
        if ($this->request->getMethod(true) === 'POST') {
            $body = $this->readJsonBody();
            foreach (array('id', 'request_id', 'request_no', 'idempotency_key', 'correlation_id') as $k) {
                if (isset($body[$k]) && (string) $body[$k] !== '') {
                    $query[$k === 'request_id' ? 'id' : $k] = $body[$k];
                }
            }
        }

        try {
            $service = new ErpUniversalRequestService();
            $data = $service->getRequestStatus($query);
            if (empty($data['found'])) {
                return $this->jsonSuccess($data, 'No ERP request found for the given reference.');
            }
            return $this->jsonSuccess($data, 'ERP request status loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    protected function requireApiToken()
    {
        $configured = trim((string) (getenv('ERP_REQUESTS_API_TOKEN') ?: (defined('ERP_REQUESTS_API_TOKEN') ? ERP_REQUESTS_API_TOKEN : '')));
        // When no token is configured (local/dev), allow same-origin module calls.
        if ($configured === '') {
            return null;
        }

        $provided = trim((string) $this->request->getHeaderLine('X-ERP-Api-Key'));
        if ($provided === '') {
            $auth = trim((string) $this->request->getHeaderLine('Authorization'));
            if (stripos($auth, 'Bearer ') === 0) {
                $provided = trim(substr($auth, 7));
            }
        }
        if ($provided === '' || !hash_equals($configured, $provided)) {
            return $this->jsonError('Unauthorized.', 401);
        }
        return null;
    }

    protected function idempotencyKeyFromRequest(array $body): string
    {
        $key = trim((string) ($body['idempotency_key'] ?? ''));
        if ($key !== '') {
            return substr($key, 0, 180);
        }
        $header = trim((string) $this->request->getHeaderLine('Idempotency-Key'));
        if ($header === '') {
            $header = trim((string) $this->request->getHeaderLine('X-Idempotency-Key'));
        }
        return substr($header, 0, 180);
    }

    protected function readJsonBody(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function jsonSuccess(array $data, $message = 'Success.')
    {
        return $this->response->setStatusCode(200)->setJSON(array(
            'success' => true,
            'message' => (string) $message,
            'data' => $data,
        ));
    }

    protected function jsonError($message, $statusCode = 400, array $data = array())
    {
        return $this->response->setStatusCode((int) $statusCode)->setJSON(array(
            'success' => false,
            'message' => (string) $message,
            'data' => $data,
        ));
    }
}

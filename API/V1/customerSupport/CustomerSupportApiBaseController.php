<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\CustomerSupportApiService;
use App\Services\CustomerSupport\IntegrationAuditService;
use App\Services\CustomerSupport\IntegrationAuthService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Canonical Customer Support V1 API entry base.
 *
 * Lives under API/V1/customerSupport. Calls existing Customer Support
 * services. Does not contain ticket/SLA/automation business logic.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportApiBaseController extends Controller
{
    /** @var IntegrationAuthService */
    protected $authService;

    /** @var CustomerSupportApiService */
    protected $apiService;

    /** @var IntegrationAuditService */
    protected $auditService;

    /** @var float */
    protected $startedAt = 0;

    /** @var array */
    protected $auth = array();

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->authService = new IntegrationAuthService();
        $this->apiService = new CustomerSupportApiService();
        $this->auditService = new IntegrationAuditService();
        $this->startedAt = microtime(true);
    }

    /**
     * @param string $scope
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireAuth($scope)
    {
        try {
            $this->auth = $this->authService->authenticate($this->request);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API authentication failed.');
            return $this->apiError('INTERNAL_ERROR', 'Unable to complete the request.', 500);
        }

        if (empty($this->auth['ok'])) {
            return $this->apiError(
                isset($this->auth['error_code']) ? $this->auth['error_code'] : 'UNAUTHORIZED',
                isset($this->auth['message']) ? $this->auth['message'] : 'Authentication is required.',
                isset($this->auth['http']) ? (int) $this->auth['http'] : 401
            );
        }

        if (!\App\Services\CustomerSupport\FeatureFlagService::enabled('api')) {
            return $this->apiError('API_DISABLED', 'Customer Support API is disabled.', 403);
        }

        $csrfDenied = $this->enforceSessionCsrf();
        if ($csrfDenied) {
            return $csrfDenied;
        }

        return $this->requireScope($scope);
    }

    /**
     * @param string $scope
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireScope($scope)
    {
        if ($scope !== '' && !$this->authService->hasScope($this->auth, $scope)) {
            return $this->finish(
                $scope,
                array(
                    'success' => false,
                    'http' => 403,
                    'error' => array(
                        'code' => 'FORBIDDEN',
                        'message' => 'This credential does not include the required scope.'
                    )
                )
            );
        }

        return null;
    }

    /**
     * Bearer/service credentials skip CSRF. Session users on mutating
     * methods must present the current E-Factor CSRF token.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function enforceSessionCsrf()
    {
        if (!isset($this->auth['actor_type']) || $this->auth['actor_type'] !== 'USER') {
            return null;
        }

        $method = strtoupper((string) $this->request->getMethod());
        if (!in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            return null;
        }

        $tokenName = function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token';
        $expected = function_exists('csrf_hash') ? (string) csrf_hash() : '';
        $provided = trim((string) $this->request->getHeaderLine('X-CSRF-TOKEN'));
        if ($provided === '') {
            $provided = trim((string) $this->request->getHeaderLine('X-XSRF-TOKEN'));
        }
        if ($provided === '') {
            $provided = trim((string) $this->request->getPost($tokenName));
        }
        if ($provided === '' && method_exists($this->request, 'getVar')) {
            $provided = trim((string) $this->request->getVar($tokenName));
        }

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return $this->apiError('CSRF_INVALID', 'A valid CSRF token is required.', 403);
        }

        return null;
    }

    protected function jsonBody()
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $raw = (string) $this->request->getBody();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function finish($action, array $result, array $ticket = array())
    {
        $http = isset($result['http']) ? (int) $result['http'] : 200;
        $this->auditService->record(
            $this->auth,
            $action,
            (string) $this->request->getUri()->getPath(),
            (string) $this->request->getMethod(),
            $http,
            $this->startedAt,
            $ticket
        );

        $payload = array(
            'success' => !empty($result['success'])
        );

        if (!empty($result['success'])) {
            $payload['data'] = isset($result['data']) ? $result['data'] : new \stdClass();
            if (isset($result['meta'])) {
                $payload['meta'] = $result['meta'];
            }
            if (!empty($result['replayed'])) {
                $payload['meta']['replayed'] = true;
            }
        } else {
            $payload['error'] = isset($result['error']) ? $result['error'] : array(
                'code' => 'ERROR',
                'message' => 'The request could not be processed.'
            );
        }

        return $this->response
            ->setStatusCode($http > 0 ? $http : 200)
            ->setJSON($payload);
    }

    protected function apiError($code, $message, $http)
    {
        $this->auditService->record(
            $this->auth,
            'auth',
            (string) $this->request->getUri()->getPath(),
            (string) $this->request->getMethod(),
            $http,
            $this->startedAt,
            array()
        );

        return $this->response->setStatusCode($http)->setJSON(array(
            'success' => false,
            'error' => array(
                'code' => $code,
                'message' => $message
            )
        ));
    }

    protected function uploadedFiles()
    {
        $files = $this->request->getFiles();
        if (isset($files['attachments']) && is_array($files['attachments'])) {
            return $files['attachments'];
        }
        if (isset($files['files']) && is_array($files['files'])) {
            return $files['files'];
        }
        if (isset($files['file'])) {
            return array($files['file']);
        }

        return array();
    }

    protected function hasRealUploads(array $files)
    {
        foreach ($files as $file) {
            if (is_object($file) && method_exists($file, 'isValid') && $file->isValid() && !$file->hasMoved()) {
                return true;
            }
        }
        return false;
    }

    protected function idempotencyKey()
    {
        $candidates = array(
            $this->request->getHeaderLine('Idempotency-Key'),
            $this->request->getHeaderLine('X-Idempotency-Key'),
            $this->request->getHeaderLine('X-CS-Idempotency-Key')
        );

        if (function_exists('apache_request_headers')) {
            $incoming = apache_request_headers();
            if (is_array($incoming)) {
                foreach ($incoming as $name => $value) {
                    $normalized = strtolower(str_replace('_', '-', (string) $name));
                    if (
                        $normalized === 'idempotency-key'
                        || $normalized === 'x-idempotency-key'
                        || $normalized === 'x-cs-idempotency-key'
                    ) {
                        $candidates[] = $value;
                    }
                }
            }
        }

        $serverKeys = array(
            'HTTP_IDEMPOTENCY_KEY',
            'REDIRECT_HTTP_IDEMPOTENCY_KEY',
            'HTTP_X_IDEMPOTENCY_KEY',
            'HTTP_X_CS_IDEMPOTENCY_KEY'
        );
        foreach ($serverKeys as $serverKey) {
            if (!empty($_SERVER[$serverKey])) {
                $candidates[] = $_SERVER[$serverKey];
            }
        }

        foreach ($candidates as $candidate) {
            $key = trim((string) $candidate);
            if ($key !== '') {
                return $key;
            }
        }

        return '';
    }
}

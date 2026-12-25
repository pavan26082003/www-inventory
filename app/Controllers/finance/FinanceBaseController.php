<?php

namespace App\Controllers\Finance;

use App\Controllers\Security_Controller;
use App\Services\Finance\FinanceContextService;
use App\Services\Finance\FinanceException;

/**
 * Shared Finance auth and JSON responses. Page controllers stay thin.
 * PHP 7.4 compatible.
 */
class FinanceBaseController extends Security_Controller
{
    /** @var array|null */
    protected $financeContext = null;

    public function __construct()
    {
        parent::__construct(true);
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        try {
            $context = $this->financeContext();
        } catch (\Throwable $e) {
            $this->deny($e->getMessage(), 503);
            return;
        }
        if (!empty($context['can_access']) && (string) ($context['status'] ?? '') === 'active') {
            return;
        }
        $this->deny((string) ($context['deny_reason'] ?? 'You do not have access to Finance.'), empty($this->login_user->id) ? 401 : 403);
    }

    protected function financeContext()
    {
        if (is_array($this->financeContext)) {
            return $this->financeContext;
        }
        $this->financeContext = (new FinanceContextService())->build($this->login_user, $this->request, session());
        return $this->financeContext;
    }

    protected function requireModule($module)
    {
        $context = $this->financeContext();
        if ($module === 'home' && !empty($context['modules']['home'])) {
            return $context;
        }
        if ($module !== 'home' && !empty($context['modules'][$module])) {
            return $context;
        }
        $this->deny(ucfirst($module) . ' is not enabled for this employee.', 403);
        return $context;
    }

    protected function input()
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function ok($data = array(), $message = 'Success', $status = 200)
    {
        return $this->response->setStatusCode($status)->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function fail(\Throwable $e)
    {
        if ($e instanceof FinanceException) {
            return $this->response->setStatusCode($e->status())->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
                'data' => array(),
            ));
        }
        log_message('error', 'Finance: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        return $this->response->setStatusCode(500)->setJSON(array(
            'success' => false,
            'message' => 'Finance could not complete that action.',
            'data' => array(),
        ));
    }

    protected function deny($message, $status)
    {
        $isApi = strpos(strtolower((string) uri_string()), 'api/') !== false;
        if ($isApi || $status === 401) {
            $this->response->setStatusCode($status)->setJSON(array(
                'success' => false,
                'message' => $status === 401 ? 'Please sign in again to continue.' : $message,
                'data' => array(),
            ))->send();
            exit;
        }
        echo view('Finance/denied', array('message' => $message));
        exit;
    }
}

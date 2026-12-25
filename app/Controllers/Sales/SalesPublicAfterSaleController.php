<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Services\Sales\SalesPostSaleService;

/**
 * Customer page opened from the post-sale thank-you email. No staff login.
 */
class SalesPublicAfterSaleController extends Controller
{
    public function show($token = '')
    {
        $view = (string) $this->request->getGet('view');
        try {
            $page = (new SalesPostSaleService())->publicPayload((string) $token);
            return $this->response->setBody($this->renderPortal($page, $view, '', false));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(404)->setBody($this->renderPortal(array(), '', $e->getMessage(), true));
        }
    }

    public function question($token = '')
    {
        return $this->submit($token, 'question');
    }

    public function complaint($token = '')
    {
        return $this->submit($token, 'complaint');
    }

    public function feedback($token = '')
    {
        return $this->submit($token, 'feedback');
    }

    public function ticket($token = '')
    {
        $svc = new SalesPostSaleService();
        try {
            $post = $this->request->getPost() ?: array();
            $post['files'] = $this->uploadedFiles();
            $created = $svc->createPortalTicket((string) $token, $post);
            $note = !empty($created['replayed'])
                ? 'This request was already received.'
                : '';
            $page = $svc->publicPayload((string) $token);
            $page['created_ref'] = (string) ($created['ref'] ?? '');
            $page['replayed'] = !empty($created['replayed']);
            return $this->response->setBody($this->renderPortal($page, 'created', $note, false));
        } catch (\Throwable $e) {
            try {
                $page = $svc->publicPayload((string) $token);
            } catch (\Throwable $e2) {
                $page = array();
            }
            return $this->response->setStatusCode(400)->setBody($this->renderPortal($page, 'ticket', $e->getMessage(), true));
        }
    }

    public function reply($token = '')
    {
        $svc = new SalesPostSaleService();
        $ref = (string) $this->request->getPost('ref');
        try {
            $svc->replyOnTicket((string) $token, $ref, (string) $this->request->getPost('body'), $this->uploadedFiles());
            $page = $svc->publicPayload((string) $token);
            return $this->response->setBody($this->renderPortal($page, 'thread', 'Your reply was added to ' . $ref . '.', false));
        } catch (\Throwable $e) {
            try {
                $page = $svc->publicPayload((string) $token);
            } catch (\Throwable $e2) {
                $page = array();
            }
            return $this->response->setStatusCode(400)->setBody($this->renderPortal($page, 'thread', $e->getMessage(), true));
        }
    }

    public function attachment($token = '', $id = 0)
    {
        $ref = (string) $this->request->getGet('ref');
        try {
            $file = (new SalesPostSaleService())->customerAttachment((string) $token, $ref, (int) $id);
            return $this->response->download($file['path'], null)->setFileName($file['name']);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(404)->setBody('File not available.');
        }
    }

    protected function uploadedFiles(): array
    {
        $files = $this->request->getFileMultiple('attachments');
        if (is_array($files) && $files) {
            return $files;
        }
        $one = $this->request->getFile('attachments');
        return $one ? array($one) : array();
    }

    protected function submit(string $token, string $kind)
    {
        $svc = new SalesPostSaleService();
        try {
            $input = $this->request->getPost() ?: array();
            if ($kind === 'question') {
                $svc->askQuestion($token, $input);
                $note = 'Your question was sent to your salesperson.';
            } elseif ($kind === 'complaint') {
                $result = $svc->raiseComplaint($token, $input);
                $note = 'A Customer Support ticket was created' . (!empty($result['ticket']) ? ' (' . $result['ticket'] . ').' : '.');
            } else {
                $input['kind'] = $input['kind'] ?? $this->request->getGet('kind');
                $svc->saveFeedback($token, $input);
                $note = 'Thank you. Your feedback was recorded.';
            }
            $page = $svc->publicPayload($token);
            return $this->response->setBody($this->renderPortal($page, 'done', $note, false));
        } catch (\Throwable $e) {
            try {
                $page = $svc->publicPayload($token);
            } catch (\Throwable $e2) {
                $page = array();
            }
            return $this->response->setStatusCode(400)->setBody($this->renderPortal($page, $kind, $e->getMessage(), true));
        }
    }

    protected function renderPortal(array $page, string $view, string $note, bool $isError): string
    {
        $tickets = array();
        $products = array();
        $thread = null;
        $threadError = '';
        if ($page) {
            $svc = new SalesPostSaleService();
            $token = (string) $page['token'];
            try {
                $products = $svc->productsForToken($token);
            } catch (\Throwable $e) {
                $products = array();
            }
            try {
                $tickets = $svc->ticketsForToken($token);
            } catch (\Throwable $e) {
                $tickets = array();
            }
            $ref = (string) ($page['created_ref'] ?? $this->request->getGet('ref') ?: $this->request->getPost('ref'));
            if (($view === 'thread' || $view === 'created') && $ref !== '') {
                try {
                    $thread = $svc->ticketThread($token, $ref);
                } catch (\Throwable $e) {
                    $threadError = $e->getMessage();
                }
            }
        }
        return view('Sales/customer_portal', array(
            'page' => $page,
            'view' => $view,
            'note' => $note,
            'isError' => $isError,
            'tickets' => $tickets,
            'products' => $products,
            'thread' => $thread,
            'threadError' => $threadError,
            'query' => array(
                'q' => (string) $this->request->getGet('q'),
                'status' => (string) $this->request->getGet('status'),
                'product' => (string) $this->request->getGet('product'),
                'page' => (int) $this->request->getGet('page'),
                'ref' => (string) ($this->request->getGet('ref') ?: $this->request->getPost('ref')),
                'kind' => (string) $this->request->getGet('kind'),
                'ticket' => (string) $this->request->getGet('ticket'),
            ),
        ));
    }
}

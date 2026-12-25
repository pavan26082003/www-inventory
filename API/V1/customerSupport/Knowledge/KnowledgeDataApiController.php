<?php

namespace Api\V1\customerSupport\Knowledge;

/**
 * Knowledge Base data. PHP 7.4.33 compatible.
 */
class KnowledgeDataApiController extends \Api\V1\customerSupport\KnowledgeBaseController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canViewKnowledge()) {
            return $this->fail('You do not have permission to view the Knowledge Base.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support knowledge data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load the Knowledge Base.', 500);
        }
    }

    /**
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function editor($id = 0)
    {
        $id = (int) $id;
        if ($id > 0) {
            if (!$this->canCustomerSupport('kb.edit')
                && !$this->canCustomerSupport('kb.create')
                && !$this->canCustomerSupport('kb.view')
            ) {
                return $this->fail('You do not have permission to open this article.', 403);
            }
        } elseif (!$this->canCustomerSupport('kb.create')) {
            return $this->fail('You do not have permission to create articles.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $studio = $this->editorPayload($id);
            if ($studio === null) {
                return $this->fail('Knowledge Base article was not found.', 404);
            }

            return $this->ok($studio);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support knowledge editor API failed: ' . $e->getMessage());

            return $this->fail('Unable to load the article editor.', 500);
        }
    }

    /**
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function preview($id)
    {
        if (!$this->canViewKnowledge()) {
            return $this->fail('You do not have permission to preview articles.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $studio = $this->previewPayload((int) $id);
            if ($studio === null) {
                return $this->fail('Knowledge Base article was not found.', 404);
            }

            return $this->ok($studio);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support knowledge preview API failed: ' . $e->getMessage());

            return $this->fail('Unable to load the article preview.', 500);
        }
    }

    /**
     * @param array $data
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function ok(array $data)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'data' => $data
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function fail($message, $status)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message
        ));
    }
}

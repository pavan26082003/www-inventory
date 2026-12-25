<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Posting\PostingRequestService;

class PostingRequestsApiController extends FinanceBaseController
{
    public function index()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new PostingRequestService())->listRequests($context, (string) ($this->request->getGet('status') ?? '')));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function accept()
    {
        try {
            $context = $this->financeContext();
            if (empty($context['modules']['accounting']) && empty($context['modules']['finance'])) {
                return $this->fail(new \App\Services\Finance\FinanceException('Finance posting is not enabled.', 403));
            }
            return $this->ok((new PostingRequestService())->accept($context, $this->input()), 'Posting request stored.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function post($id = 0)
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.post');
            return $this->ok((new PostingRequestService())->post($context, (int) $id), 'Posting request posted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

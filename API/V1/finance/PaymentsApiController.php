<?php

namespace Api\V1\Finance;

class PaymentsApiController extends SalesApiController
{
    public function index()
    {
        return $this->docs('payment', (string) ($this->request->getGet('type') ?? ''));
    }

    public function save()
    {
        try {
            $context = $this->requireModule('finance');
            (new \App\Services\Finance\Access\AccessService())->requireAbility($context, 'finance.write');
            $input = $this->input();
            $input['domain'] = 'payment';
            return $this->ok((new \App\Services\Finance\Operations\DocumentService())->save($context, $input, (int) ($input['id'] ?? 0)), 'Payment saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

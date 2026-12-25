<?php

namespace Api\V1\Finance;

class ExpensesApiController extends SalesApiController
{
    public function index()
    {
        return $this->docs('expense', (string) ($this->request->getGet('type') ?? 'expense'));
    }

    public function save()
    {
        try {
            $context = $this->requireModule('finance');
            (new \App\Services\Finance\Access\AccessService())->requireAbility($context, 'finance.write');
            $input = $this->input();
            $input['domain'] = 'expense';
            if (empty($input['doc_type'])) {
                $input['doc_type'] = 'expense';
            }
            return $this->ok((new \App\Services\Finance\Operations\DocumentService())->save($context, $input, (int) ($input['id'] ?? 0)), 'Expense saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

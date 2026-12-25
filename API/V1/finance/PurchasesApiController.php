<?php

namespace Api\V1\Finance;

class PurchasesApiController extends SalesApiController
{
    public function index()
    {
        return $this->docs('purchase', (string) ($this->request->getGet('type') ?? 'bill'));
    }

    public function save()
    {
        try {
            $context = $this->requireModule('finance');
            (new \App\Services\Finance\Access\AccessService())->requireAbility($context, 'finance.write');
            $input = $this->input();
            $input['domain'] = 'purchase';
            $docType = (string) ($input['doc_type'] ?? 'bill');
            $modules = array('bill' => 'bills', 'purchase_order' => 'purchase-orders', 'payment' => 'payments-made', 'vendor_credit' => 'vendor-credits');
            (new \App\Services\Finance\Setup\FinanceSetupService())->assertModule($context, isset($modules[$docType]) ? $modules[$docType] : $docType, $input);
            return $this->ok((new \App\Services\Finance\Operations\DocumentService())->save($context, $input, (int) ($input['id'] ?? 0)), 'Purchase document saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

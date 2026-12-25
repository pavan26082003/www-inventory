<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Operations\DocumentService;

class SalesApiController extends FinanceBaseController
{
    public function index()
    {
        return $this->docs('sales', (string) ($this->request->getGet('type') ?? 'invoice'));
    }

    public function save()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.write');
            $input = $this->input();
            $input['domain'] = 'sales';
            $docType = (string) ($input['doc_type'] ?? 'invoice');
            $modules = array('invoice' => 'invoices', 'quote' => 'quotes', 'sales_order' => 'sales-orders', 'credit_note' => 'credit-notes', 'receipt' => 'payments-received');
            (new \App\Services\Finance\Setup\FinanceSetupService())->assertModule($context, isset($modules[$docType]) ? $modules[$docType] : $docType, $input);
            return $this->ok((new DocumentService())->save($context, $input, (int) ($input['id'] ?? 0)), 'Sales document saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function post($id = 0)
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.post');
            return $this->ok((new DocumentService())->postDocument($context, (int) $id), 'Sales document posted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function docs($domain, $type)
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new DocumentService())->listDocuments($context, $domain, $type));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

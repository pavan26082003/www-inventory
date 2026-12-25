<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Tax\TaxService;

class TaxApiController extends FinanceBaseController
{
    public function rates()
    {
        try {
            $context = $this->financeContext();
            $on = (string) ($this->request->getGet('date') ?? date('Y-m-d'));
            return $this->ok((new TaxService())->rates((int) $context['company_id'], $on));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveRate()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            $id = (new TaxService())->saveRate($context, $this->input(), (int) ($this->input()['id'] ?? 0));
            return $this->ok(array('id' => $id), 'Tax rate saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function register()
    {
        try {
            $context = $this->requireModule('accounting');
            $rows = (new FinanceStore())->all(
                'SELECT tax_head, supply_type, SUM(taxable_amount) AS taxable_amount, SUM(tax_amount) AS tax_amount
                 FROM fin_tax_entries WHERE company_id = ? GROUP BY tax_head, supply_type ORDER BY tax_head ASC',
                'i',
                array((int) $context['company_id'])
            );
            return $this->ok(array(
                'rows' => $rows,
                'json_export' => false,
                'note' => 'GST JSON filing export stays unavailable until the official return schema is validated. CSV is available from reports.',
            ));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

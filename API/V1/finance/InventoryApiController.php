<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Inventory\InventoryMasterService;
use App\Services\Finance\Reports\ReportService;

class InventoryApiController extends FinanceBaseController
{
    public function items()
    {
        try {
            $context = $this->financeContext();
            if (empty($context['modules']['finance']) && empty($context['modules']['accounting'])) {
                return $this->fail(new FinanceException('Inventory is not enabled.', 403));
            }
            return $this->ok((new ReportService())->stockSummary($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveItem()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            $input = $this->input();
            $name = trim((string) ($input['name'] ?? ''));
            if ($name === '') {
                throw new FinanceException('Stock item name is required.');
            }
            $store = new FinanceStore();
            $now = $store->now();
            $result = $store->exec(
                'INSERT INTO fin_stock_items (company_id, name, sku, hsn, purchase_rate, sales_rate, inventory_tracked, item_role, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isssssissss',
                array(
                    (int) $context['company_id'],
                    $name,
                    trim((string) ($input['sku'] ?? '')),
                    trim((string) ($input['hsn'] ?? '')),
                    (string) ($input['purchase_rate'] ?? '0'),
                    (string) ($input['sales_rate'] ?? '0'),
                    isset($input['inventory_tracked']) && empty($input['inventory_tracked']) ? 0 : 1,
                    (string) ($input['item_role'] ?? 'finished'),
                    'active',
                    $now,
                    $now,
                )
            );
            return $this->ok(array('id' => (int) $result['id']), 'Stock item saved. Valuation uses weighted average.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function summary()
    {
        return $this->items();
    }

    public function masters()
    {
        try {
            $context = $this->financeContext();
            if (empty($context['modules']['finance']) && empty($context['modules']['accounting'])) {
                return $this->fail(new FinanceException('Inventory is not enabled.', 403));
            }
            return $this->ok((new InventoryMasterService())->catalog($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveGroup()
    {
        return $this->saveMaster('saveGroup', 'Stock group saved.');
    }

    public function saveCategory()
    {
        return $this->saveMaster('saveCategory', 'Stock category saved.');
    }

    public function saveUnit()
    {
        return $this->saveMaster('saveUnit', 'Unit saved.');
    }

    public function saveGodown()
    {
        return $this->saveMaster('saveGodown', 'Godown saved.');
    }

    protected function saveMaster($method, $message)
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            return $this->ok((new InventoryMasterService())->$method($context, $this->input()), $message);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}

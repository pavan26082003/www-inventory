<?php

namespace App\Services\Finance\Inventory;

use App\Models\Finance\Inventory\InventoryMasterModel;
use App\Services\Finance\FinanceException;

/**
 * Inventory classifications only. Does not post stock, change valuation, or touch the ledger.
 */
class InventoryMasterService
{
    /** @var InventoryMasterModel */
    protected $masters;

    public function __construct(InventoryMasterModel $masters = null)
    {
        $this->masters = $masters ?: new InventoryMasterModel();
    }

    public function catalog(array $context)
    {
        $companyId = (int) $context['company_id'];
        return array(
            'groups' => $this->masters->groups($companyId),
            'categories' => $this->masters->categories($companyId),
            'units' => $this->masters->units($companyId),
            'godowns' => $this->masters->godowns($companyId),
            'valuation_method' => 'weighted_average',
        );
    }

    public function saveGroup(array $context, array $input)
    {
        $companyId = (int) $context['company_id'];
        $name = $this->name($input, 'Stock group name is required.', 160);
        $status = $this->status($input);
        $parentId = (int) ($input['parent_id'] ?? 0);
        $id = (int) ($input['id'] ?? 0);
        if ($parentId > 0 && !$this->masters->findGroup($companyId, $parentId)) {
            throw new FinanceException('Parent stock group was not found.');
        }
        if ($id > 0) {
            if (!$this->masters->findGroup($companyId, $id)) {
                throw new FinanceException('Stock group was not found.', 404);
            }
            $this->assertNoCycle($companyId, $id, $parentId);
            if (!$this->masters->updateGroup($companyId, $id, $name, $parentId, $status, date('Y-m-d H:i:s'))) {
                throw new FinanceException('A stock group with this name already exists.');
            }
            return array('id' => $id);
        }
        $created = $this->masters->insertGroup($companyId, $name, $parentId, $status, date('Y-m-d H:i:s'));
        if ($created < 1) {
            throw new FinanceException('A stock group with this name already exists.');
        }
        return array('id' => $created);
    }

    public function saveCategory(array $context, array $input)
    {
        return $this->saveSimple($context, $input, 'category');
    }

    public function saveUnit(array $context, array $input)
    {
        $companyId = (int) $context['company_id'];
        $name = $this->name($input, 'Unit name is required.', 80);
        $symbol = trim((string) ($input['symbol'] ?? ''));
        if ($symbol === '') {
            $symbol = function_exists('mb_substr') ? mb_substr($name, 0, 16) : substr($name, 0, 16);
        }
        if (strlen($symbol) > 16) {
            throw new FinanceException('Unit symbol must be 16 characters or fewer.');
        }
        $decimals = (int) ($input['decimal_places'] ?? 2);
        if ($decimals < 0 || $decimals > 4) {
            throw new FinanceException('Unit decimals must be from 0 to 4.');
        }
        $status = $this->status($input);
        $id = (int) ($input['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            if (!$this->masters->findUnit($companyId, $id)) {
                throw new FinanceException('Unit was not found.', 404);
            }
            if (!$this->masters->updateUnit($companyId, $id, $name, $symbol, $decimals, $status, $now)) {
                throw new FinanceException('A unit with this name already exists.');
            }
            return array('id' => $id);
        }
        $created = $this->masters->insertUnit($companyId, $name, $symbol, $decimals, $status, $now);
        if ($created < 1) {
            throw new FinanceException('A unit with this name already exists.');
        }
        return array('id' => $created);
    }

    public function saveGodown(array $context, array $input)
    {
        $companyId = (int) $context['company_id'];
        $name = $this->name($input, 'Godown name is required.', 160);
        $status = $this->status($input);
        $id = (int) ($input['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            if (!$this->masters->findGodown($companyId, $id)) {
                throw new FinanceException('Godown was not found.', 404);
            }
            if (!$this->masters->updateGodown($companyId, $id, $name, $status, $now)) {
                throw new FinanceException('A godown with this name already exists.');
            }
            return array('id' => $id);
        }
        $branch = isset($context['branch_id']) ? trim((string) $context['branch_id']) : '';
        if ($branch === 'all') {
            $branch = '';
        }
        $created = $this->masters->insertGodown($companyId, $branch, $name, $status, $now);
        if ($created < 1) {
            throw new FinanceException('A godown with this name already exists.');
        }
        return array('id' => $created);
    }

    protected function saveSimple(array $context, array $input, $kind)
    {
        $companyId = (int) $context['company_id'];
        $label = $kind === 'category' ? 'Category' : 'Record';
        $name = $this->name($input, $label . ' name is required.', 160);
        $status = $this->status($input);
        $id = (int) ($input['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            if (!$this->masters->findCategory($companyId, $id)) {
                throw new FinanceException($label . ' was not found.', 404);
            }
            if (!$this->masters->updateCategory($companyId, $id, $name, $status, $now)) {
                throw new FinanceException('A category with this name already exists.');
            }
            return array('id' => $id);
        }
        $created = $this->masters->insertCategory($companyId, $name, $status, $now);
        if ($created < 1) {
            throw new FinanceException('A category with this name already exists.');
        }
        return array('id' => $created);
    }

    protected function assertNoCycle($companyId, $id, $parentId)
    {
        $cursor = (int) $parentId;
        $guard = 0;
        while ($cursor > 0 && $guard < 40) {
            if ($cursor === (int) $id) {
                throw new FinanceException('A stock group cannot sit under itself.');
            }
            $row = $this->masters->findGroup($companyId, $cursor);
            if (!$row) {
                throw new FinanceException('Parent stock group was not found.');
            }
            $cursor = (int) ($row['parent_id'] ?? 0);
            $guard++;
        }
    }

    protected function name(array $input, $message, $max)
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || strlen($name) > $max) {
            throw new FinanceException($message);
        }
        return $name;
    }

    protected function status(array $input)
    {
        return (string) ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    }
}

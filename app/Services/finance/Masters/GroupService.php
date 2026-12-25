<?php

namespace App\Services\Finance\Masters;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Models\Finance\Masters\GroupModel;
use App\Services\Finance\FinanceException;

class GroupService
{
    /** @var GroupModel */
    protected $groups;
    /** @var CompanyModel */
    protected $companies;

    public function __construct(FinanceStore $store = null)
    {
        $store = $store ?: new FinanceStore();
        $this->groups = new GroupModel($store);
        $this->companies = new CompanyModel($store);
    }

    public function listAll(array $context)
    {
        return $this->decorate($this->groups->listAll((int) $context['company_id']));
    }

    public function save(array $context, array $input, $id = 0)
    {
        $companyId = (int) $context['company_id'];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new FinanceException('Group name is required.');
        }
        $parentId = (int) ($input['parent_id'] ?? 0);
        $parent = null;
        if ($parentId > 0) {
            $parent = $this->groups->find($companyId, $parentId);
            if (!$parent || (string) $parent['status'] !== 'active') {
                throw new FinanceException('Parent group was not found.');
            }
        }
        $nature = (string) ($input['nature'] ?? ($parent['nature'] ?? ''));
        $statement = (string) ($input['statement'] ?? ($parent['statement'] ?? ''));
        if (!in_array($nature, array('debit', 'credit'), true) || !in_array($statement, array('balance_sheet', 'profit_loss'), true)) {
            throw new FinanceException('Group classification and account nature are required.');
        }
        if ($parent && (string) $parent['statement'] !== $statement) {
            throw new FinanceException('A group must use the same financial statement as its parent.');
        }
        $id = (int) $id;
        if ($id > 0) {
            $current = $this->groups->find($companyId, $id);
            if (!$current) {
                throw new FinanceException('Group was not found.', 404);
            }
            if ((int) $current['is_system'] === 1) {
                throw new FinanceException('Predefined groups are protected.');
            }
            $this->assertNoCycle($companyId, $id, $parentId);
            $this->groups->updateCustom($companyId, $id, array(
                'name' => $name,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'nature' => $nature,
                'statement' => $statement,
                'affects_gross' => !empty($input['affects_gross']) ? 1 : 0,
                'description' => trim((string) ($input['description'] ?? '')),
                'status' => (string) ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
            ));
        } else {
            $id = $this->groups->insert(array(
                'company_id' => $companyId,
                'system_code' => null,
                'name' => $name,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'nature' => $nature,
                'statement' => $statement,
                'affects_gross' => !empty($input['affects_gross']) ? 1 : 0,
                'is_system' => 0,
                'is_primary' => 0,
                'sort_order' => 500,
                'description' => trim((string) ($input['description'] ?? '')),
                'status' => 'active',
            ));
        }
        $this->companies->audit($companyId, (string) ($context['active_branch_id'] ?? ''), (int) ($context['user_id'] ?? 0), 'group_save', 'group', $id, $name);
        return $this->groups->find($companyId, $id);
    }

    protected function assertNoCycle($companyId, $id, $parentId)
    {
        $cursor = (int) $parentId;
        $guard = 0;
        while ($cursor > 0 && $guard < 30) {
            if ($cursor === (int) $id) {
                throw new FinanceException('That parent would create a circular group hierarchy.');
            }
            $row = $this->groups->find($companyId, $cursor);
            if (!$row) {
                break;
            }
            $cursor = (int) ($row['parent_id'] ?? 0);
            $guard++;
        }
    }

    protected function decorate(array $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $row['id'] = (int) $row['id'];
            $row['parent_id'] = $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
            $row['is_system'] = (int) $row['is_system'];
            $row['is_primary'] = (int) $row['is_primary'];
            $out[] = $row;
        }
        return $out;
    }
}

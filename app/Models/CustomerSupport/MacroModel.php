<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 12 Macro persistence.
 * PHP 7.4.33 compatible.
 */
class MacroModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_macros';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_macros')
            && $this->db->tableExists('cs_macro_actions');
    }

    public function listMacros($activeOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_macros')
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false);

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        return $builder
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getMacro($macroId)
    {
        $macroId = (int) $macroId;
        if ($macroId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_macros')
            ->where('id', $macroId)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getActions($macroId)
    {
        return $this->db->table('cs_macro_actions')
            ->where('macro_id', (int) $macroId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveMacro(array $macro, array $actions, $actorId = null)
    {
        $now = date('Y-m-d H:i:s');
        $macroId = !empty($macro['id']) ? (int) $macro['id'] : 0;

        $payload = array(
            'support_brand_id' => $this->brandId(),
            'name' => trim((string) (isset($macro['name']) ? $macro['name'] : '')),
            'description' => isset($macro['description']) ? (string) $macro['description'] : null,
            'status' => isset($macro['status']) && $macro['status'] === 'Inactive' ? 'Inactive' : 'Active',
            'visibility' => isset($macro['visibility']) ? strtoupper(trim((string) $macro['visibility'])) : 'SHARED',
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if (!in_array($payload['visibility'], array('PRIVATE', 'TEAM', 'SHARED'), true)) {
            $payload['visibility'] = 'SHARED';
        }

        if ($payload['name'] === '') {
            throw new \InvalidArgumentException('Macro name is required.');
        }

        if ($macroId > 0) {
            if (!$this->getMacro($macroId)) {
                throw new \RuntimeException('Macro was not found.');
            }
            $this->db->table('cs_macros')
                ->where('id', $macroId)
                ->where('workspace_id', $this->brandId())
                ->update($payload);
        } else {
            $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
            $payload['created_at'] = $now;
            $this->db->table('cs_macros')->insert($payload);
            $macroId = (int) $this->db->insertID();
        }

        $this->db->table('cs_macro_actions')->where('macro_id', $macroId)->delete();

        $sort = 0;
        foreach ($actions as $action) {
            $type = isset($action['action_type']) ? trim((string) $action['action_type']) : '';
            if ($type === '') {
                continue;
            }
            $this->db->table('cs_macro_actions')->insert(array(
                'macro_id' => $macroId,
                'action_type' => $type,
                'action_value' => isset($action['action_value']) ? (string) $action['action_value'] : null,
                'sort_order' => isset($action['sort_order']) ? (int) $action['sort_order'] : $sort,
                'created_at' => $now
            ));
            $sort++;
        }

        return $macroId;
    }

    public function softDeleteMacro($macroId, $actorId = null)
    {
        if (!$this->getMacro($macroId)) {
            throw new \RuntimeException('Macro was not found.');
        }

        $this->db->table('cs_macros')
            ->where('id', (int) $macroId)
            ->where('workspace_id', $this->brandId())
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'status' => 'Inactive',
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        return true;
    }
}

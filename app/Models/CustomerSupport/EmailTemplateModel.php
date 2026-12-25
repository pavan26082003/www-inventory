<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Brand-scoped email template storage. PHP 7.4 compatible.
 */
class EmailTemplateModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_email_templates';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function ready()
    {
        return $this->db->tableExists('cs_email_templates')
            && $this->db->tableExists('cs_email_template_assets');
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function listTemplates(array $filters)
    {
        if (!$this->ready()) {
            return array();
        }

        $builder = $this->db->table($this->table)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false);

        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $builder->where('category', (string) $filters['category']);
        }
        if (!empty($filters['event_key'])) {
            $builder->where('event_key', (string) $filters['event_key']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], array('draft', 'published'), true)) {
            $builder->where('status', (string) $filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = (string) $filters['q'];
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('subject', $q)
                ->groupEnd();
        }

        return $builder
            ->orderBy('updated_at', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();
    }

    public function findForBrand($id)
    {
        if (!$this->ready() || (int) $id <= 0) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function publishedDefault($eventKey)
    {
        if (!$this->ready()) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('workspace_id', $this->brandId())
            ->where('event_key', (string) $eventKey)
            ->where('status', 'published')
            ->where('is_default', 1)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function insertTemplate(array $data)
    {
        $data['workspace_id'] = $this->requireWorkspaceId();
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = $data['created_at'];
        $this->db->table($this->table)->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateTemplate($id, array $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->update($data);
    }

    public function setDefault($id, $eventKey)
    {
        $this->db->transStart();
        $this->db->table($this->table)
            ->where('workspace_id', $this->brandId())
            ->where('event_key', (string) $eventKey)
            ->where('is_default', 1)
            ->update(array('is_default' => null, 'updated_at' => date('Y-m-d H:i:s')));
        $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'is_default' => 1,
                'status' => 'published',
                'updated_at' => date('Y-m-d H:i:s')
            ));
        $this->db->transComplete();
        return $this->db->transStatus();
    }

    public function clearDefault($id)
    {
        return $this->updateTemplate((int) $id, array('is_default' => null));
    }

    public function softDelete($id)
    {
        return $this->updateTemplate((int) $id, array(
            'deleted_at' => date('Y-m-d H:i:s'),
            'is_default' => null,
            'status' => 'draft'
        ));
    }

    public function insertAsset(array $data)
    {
        $data['workspace_id'] = $this->requireWorkspaceId();
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('cs_email_template_assets')->insert($data);
        return (int) $this->db->insertID();
    }

    public function findAsset($id)
    {
        if (!$this->ready() || (int) $id <= 0) {
            return null;
        }
        $row = $this->db->table('cs_email_template_assets')
            ->where('id', (int) $id)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
        return $row ?: null;
    }

    public function assetsForTemplate($templateId)
    {
        if (!$this->ready()) {
            return array();
        }
        return $this->db->table('cs_email_template_assets')
            ->where('workspace_id', $this->brandId())
            ->where('template_id', (int) $templateId)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function softDeleteAsset($id)
    {
        return $this->db->table('cs_email_template_assets')
            ->where('id', (int) $id)
            ->where('workspace_id', $this->brandId())
            ->update(array('deleted_at' => date('Y-m-d H:i:s')));
    }

    public function hasColumn($table, $column)
    {
        return $this->db->fieldExists($column, $table);
    }

    public function claimAssets($templateId, array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        if (empty($clean) || !$this->ready()) {
            return;
        }
        $this->db->table('cs_email_template_assets')
            ->where('workspace_id', $this->brandId())
            ->whereIn('id', array_values($clean))
            ->groupStart()
                ->where('template_id', null)
                ->orWhere('template_id', (int) $templateId)
            ->groupEnd()
            ->where('deleted_at IS NULL', null, false)
            ->update(array('template_id' => (int) $templateId));
    }

    public function setPdfInclusion($templateId, array $includedIds)
    {
        if (!$this->hasColumn('cs_email_template_assets', 'include_in_email')) {
            return;
        }
        $rows = $this->assetsForTemplate($templateId);
        foreach ($rows as $row) {
            if ($row['kind'] !== 'pdf') {
                continue;
            }
            $include = in_array((int) $row['id'], $includedIds, true) ? 1 : 0;
            $this->db->table('cs_email_template_assets')
                ->where('id', (int) $row['id'])
                ->where('workspace_id', $this->brandId())
                ->update(array('include_in_email' => $include));
        }
    }

    public function imageAssetsForBrand()
    {
        if (!$this->ready()) {
            return array();
        }
        return $this->db->table('cs_email_template_assets')
            ->where('workspace_id', $this->brandId())
            ->where('kind !=', 'pdf')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function templateImageSources()
    {
        if (!$this->ready()) {
            return array();
        }
        $select = 'id, name, body_html, layout_json';
        if ($this->hasColumn('cs_email_templates', 'logo_asset_id')) {
            $select .= ', logo_asset_id';
        }
        return $this->db->table($this->table)
            ->select($select)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();
    }

    public function messageReferencesAsset($assetId)
    {
        $assetId = (int) $assetId;
        if ($assetId < 1 || !$this->db->tableExists('cs_email_messages') || !$this->db->fieldExists('body_html', 'cs_email_messages')) {
            return false;
        }
        $builder = $this->db->table('cs_email_messages')
            ->like('body_html', 'templates/assets/' . $assetId, 'both');
        if ($this->db->fieldExists('cs_email_messages')) {
            $builder->where('workspace_id', $this->brandId());
        }
        return (int) $builder->countAllResults() > 0;
    }

    public function listDraftAssets($actorId)
    {
        if (!$this->ready()) {
            return array();
        }
        $builder = $this->db->table('cs_email_template_assets')
            ->where('workspace_id', $this->brandId())
            ->where('template_id', null)
            ->where('deleted_at IS NULL', null, false)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 86400));
        if ($actorId) {
            $builder->where('created_by_id', (int) $actorId);
        }
        return $builder->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
    }

    public function assetsByIds(array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        if (empty($clean) || !$this->ready()) {
            return array();
        }
        return $this->db->table('cs_email_template_assets')
            ->where('workspace_id', $this->brandId())
            ->whereIn('id', array_values($clean))
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();
    }
}

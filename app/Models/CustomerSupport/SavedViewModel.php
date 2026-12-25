<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 12 Saved Views persistence (existing cs_saved_views table).
 * PHP 7.4.33 compatible.
 */
class SavedViewModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_saved_views';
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
        return $this->db->tableExists('cs_saved_views');
    }

    public function listViews($pageKey = 'tickets', $personId = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_saved_views')
            ->where('workspace_id', $this->brandId())
            ->where('page_key', (string) $pageKey);

        /*
         * layout_key stores visibility:
         * PRIVATE | TEAM | SHARED
         * Private views are limited to owning person_id.
         */
        if ($personId !== null && (string) $personId !== '') {
            $builder->groupStart()
                ->where('layout_key', 'SHARED')
                ->orWhere('layout_key', 'TEAM')
                ->orWhere('layout_key IS NULL', null, false)
                ->orGroupStart()
                    ->where('layout_key', 'PRIVATE')
                    ->where('person_id', (int) $personId)
                ->groupEnd()
            ->groupEnd();
        }

        return $builder
            ->orderBy('is_default', 'DESC')
            ->orderBy('view_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getView($viewId)
    {
        $viewId = (int) $viewId;
        if ($viewId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_saved_views')
            ->where('id', $viewId)
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function saveView(array $data, $actorPersonId = null)
    {
        $now = date('Y-m-d H:i:s');
        $viewId = !empty($data['id']) ? (int) $data['id'] : 0;

        $visibility = isset($data['visibility'])
            ? strtoupper(trim((string) $data['visibility']))
            : 'PRIVATE';
        if (!in_array($visibility, array('PRIVATE', 'TEAM', 'SHARED'), true)) {
            $visibility = 'PRIVATE';
        }

        $payload = array(
            'support_brand_id' => $this->brandId(),
            'person_id' => $actorPersonId !== null ? (int) $actorPersonId : null,
            'page_key' => isset($data['page_key']) ? (string) $data['page_key'] : 'tickets',
            'view_name' => trim((string) (isset($data['view_name']) ? $data['view_name'] : '')),
            'filters_json' => isset($data['filters_json'])
                ? (is_string($data['filters_json']) ? $data['filters_json'] : json_encode($data['filters_json']))
                : '{}',
            'sort_json' => isset($data['sort_json'])
                ? (is_string($data['sort_json']) ? $data['sort_json'] : json_encode($data['sort_json']))
                : null,
            'layout_key' => $visibility,
            'is_default' => !empty($data['is_default']) ? 1 : 0,
            'updated_at' => $now
        );

        if ($payload['view_name'] === '') {
            throw new \InvalidArgumentException('View name is required.');
        }

        if (!empty($payload['is_default'])) {
            $this->db->table('cs_saved_views')
                ->where('workspace_id', $this->brandId())
                ->where('page_key', $payload['page_key'])
                ->where('person_id', $payload['person_id'])
                ->set(array('is_default' => 0, 'updated_at' => $now))
                ->update();
        }

        if ($viewId > 0) {
            $existing = $this->getView($viewId);
            if (!$existing) {
                throw new \RuntimeException('Saved view was not found.');
            }
            $this->db->table('cs_saved_views')
                ->where('id', $viewId)
                ->where('workspace_id', $this->brandId())
                ->update($payload);
            return $viewId;
        }

        $payload['created_at'] = $now;
        $this->db->table('cs_saved_views')->insert($payload);
        return (int) $this->db->insertID();
    }

    public function deleteView($viewId)
    {
        $view = $this->getView($viewId);
        if (!$view) {
            throw new \RuntimeException('Saved view was not found.');
        }

        $this->db->table('cs_saved_views')
            ->where('id', (int) $viewId)
            ->where('workspace_id', $this->brandId())
            ->delete();

        return true;
    }
}

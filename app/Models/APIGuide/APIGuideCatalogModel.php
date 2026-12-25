<?php

namespace App\Models\APIGuide;

class APIGuideCatalogModel extends APIGuideBaseModel
{
    public function getActiveModules()
    {
        return $this->db->table('ag_modules')
            ->where('status', 'active')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Active ERP software only.
     *
     * Test APIs live on ag_modules.slug = users with is_platform = 1.
     * Dashboard statistics must not include that catalogue.
     *
     * @return array
     */
    public function getActiveErpModules()
    {
        return $this->db->table('ag_modules')
            ->where('status', 'active')
            ->where('is_platform', 0)
            ->where('slug !=', 'users')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getModuleBySlug($slug)
    {
        $row = $this->db->table('ag_modules')
            ->where('slug', (string) $slug)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Software row by id (any status except missing). Used for authorization.
     *
     * @param int $id
     * @return array
     */
    public function getModuleById($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array();
        }

        $row = $this->db->table('ag_modules')
            ->where('id', $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Normal (non-platform) software for Developer assignment UI.
     *
     * @return array
     */
    public function getAssignableSoftwareModules()
    {
        return $this->db->table('ag_modules')
            ->where('is_platform', 0)
            ->where('slug !=', 'users')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getEndpointBySlugs($moduleSlug, $endpointSlug)
    {
        $row = $this->db->table('ag_endpoints e')
            ->select(
                'e.*, ' .
                'm.name AS module_name, m.slug AS module_slug, ' .
                'm.access_module_key, m.is_platform, ' .
                'g.name AS group_name, g.slug AS group_slug'
            )
            ->join('ag_modules m', 'm.id = e.module_id', 'inner')
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->where('m.slug', (string) $moduleSlug)
            ->where('e.slug', (string) $endpointSlug)
            ->where('m.status', 'active')
            ->where('e.status !=', 'archived')
            ->groupStart()
                ->where('g.status !=', 'archived')
                ->orWhere('g.id', null)
            ->groupEnd()
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getEndpointById($endpointId)
    {
        $row = $this->db->table('ag_endpoints e')
            ->select(
                'e.*, ' .
                'm.name AS module_name, m.slug AS module_slug, ' .
                'm.access_module_key, m.is_platform, ' .
                'g.name AS group_name, g.slug AS group_slug'
            )
            ->join('ag_modules m', 'm.id = e.module_id', 'inner')
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->where('e.id', (int) $endpointId)
            ->where('m.status', 'active')
            ->where('e.status !=', 'archived')
            ->groupStart()
                ->where('g.status !=', 'archived')
                ->orWhere('g.id', null)
            ->groupEnd()
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getEndpointsForModule($moduleId)
    {
        return $this->db->table('ag_endpoints e')
            ->select(
                'e.*, ' .
                'g.name AS group_name, g.slug AS group_slug, ' .
                'm.name AS module_name, m.slug AS module_slug, ' .
                'm.access_module_key, m.is_platform'
            )
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->join('ag_modules m', 'm.id = e.module_id', 'inner')
            ->where('e.module_id', (int) $moduleId)
            ->where('e.status !=', 'archived')
            ->groupStart()
                ->where('g.status !=', 'archived')
                ->orWhere('g.id', null)
            ->groupEnd()
            ->orderBy('g.sort_order', 'ASC')
            ->orderBy('e.sort_order', 'ASC')
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * API Guide-local projection of customer software -> child module access.
     *
     * ERP/business databases remain read-only and unchanged. This table lives
     * only in api_guide_db and controls documentation visibility, not execution
     * permission for the underlying business APIs.
     */
    public function getCustomerModuleAccessRows($brandId, $branchId)
    {
        // Factor organization IDs are strings (BR… / BH…). Never cast to int.
        // This local table is not Control Center subscription authority; API Guide
        // documentation visibility uses the Control Center HTTP entitlement API.
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);

        if ($brandId === '') {
            return array();
        }

        if (
            method_exists($this->db, 'tableExists')
            && !$this->db->tableExists('ag_customer_module_access')
        ) {
            return array();
        }

        try {
            $builder = $this->db->table('ag_customer_module_access')
                ->where('brand_id', $brandId);

            if ($branchId !== '') {
                $builder->groupStart()
                    ->where('branch_id', $branchId)
                    ->orWhere('branch_id', '')
                    ->orWhere('branch_id', '0')
                    ->orWhere('branch_id', null)
                ->groupEnd();
            }

            return $builder
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide customer module access read failed: ' . $e->getMessage()
            );
            return array();
        }
    }

    public function getEndpointParameters($endpointId)
    {
        return $this->db->table('ag_parameters')
            ->where('endpoint_id', (int) $endpointId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getEndpointResponses($endpointId)
    {
        return $this->db->table('ag_responses')
            ->where('endpoint_id', (int) $endpointId)
            ->orderBy('status_code', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getEndpointCodeExamples($endpointId)
    {
        return $this->db->table('ag_code_examples')
            ->where('endpoint_id', (int) $endpointId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function countEndpointsByModuleIds(array $moduleIds)
    {
        if (empty($moduleIds)) {
            return array();
        }

        $rows = $this->db->table('ag_endpoints e')
            ->select('e.module_id, COUNT(*) AS endpoint_count')
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->whereIn('e.module_id', array_map('intval', $moduleIds))
            ->where('e.status !=', 'archived')
            ->groupStart()
                ->where('g.status !=', 'archived')
                ->orWhere('g.id', null)
            ->groupEnd()
            ->groupBy('e.module_id')
            ->get()
            ->getResultArray();

        $out = array();

        foreach ($rows as $row) {
            $out[(int) $row['module_id']] = (int) $row['endpoint_count'];
        }

        return $out;
    }
}

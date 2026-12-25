<?php

namespace App\Models\APIGuide;

/**
 * DB-backed API Guide catalogue editor.
 *
 * All callers MUST already be authorized with api_guide.manage.
 * The model itself contains no UI authorization assumptions.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminModel extends APIGuideBaseModel
{
    public function getAllModules()
    {
        return $this->db->table('ag_modules')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getModuleById($id)
    {
        $row = $this->db->table('ag_modules')
            ->where('id', (int) $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getModuleByName($name)
    {
        $name = strtolower(trim((string) $name));
        if ($name === '') {
            return array();
        }

        $row = $this->db->query(
            'SELECT * FROM ag_modules WHERE LOWER(name) = ? LIMIT 1',
            array($name)
        )->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getModuleByAccessKey($key)
    {
        $key = strtolower(trim((string) $key));
        if ($key === '') {
            return array();
        }

        $row = $this->db->query(
            'SELECT * FROM ag_modules WHERE LOWER(access_module_key) = ? LIMIT 1',
            array($key)
        )->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getModuleBySlug($slug)
    {
        $row = $this->db->table('ag_modules')
            ->where('slug', (string) $slug)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function insertModule(array $row)
    {
        $this->db->table('ag_modules')->insert($row);
        return (int) $this->db->insertID();
    }

    public function updateModule($id, array $row)
    {
        return (bool) $this->db->table('ag_modules')
            ->where('id', (int) $id)
            ->update($row);
    }

    public function countEndpointsForModule($moduleId)
    {
        return (int) $this->db->table('ag_endpoints')
            ->where('module_id', (int) $moduleId)
            ->countAllResults();
    }

    public function getEndpointByModuleMethodPath($moduleId, $method, $path)
    {
        $row = $this->db->table('ag_endpoints')
            ->where('module_id', (int) $moduleId)
            ->where('http_method', strtoupper(trim((string) $method)))
            ->where('path', trim((string) $path))
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Find another endpoint with the same method + path (optional module scope).
     *
     * @param string $method
     * @param string $path
     * @param int    $excludeId
     * @param int    $moduleId 0 = any module
     * @return array
     */
    public function findDuplicateEndpoint($method, $path, $excludeId = 0, $moduleId = 0)
    {
        $builder = $this->db->table('ag_endpoints')
            ->where('http_method', strtoupper(trim((string) $method)))
            ->where('path', trim((string) $path));

        $excludeId = (int) $excludeId;
        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }

        $moduleId = (int) $moduleId;
        if ($moduleId > 0) {
            $builder->where('module_id', $moduleId);
        }

        $row = $builder->get(1)->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getEndpointByModuleAndSlug($moduleId, $slug)
    {
        $row = $this->db->table('ag_endpoints')
            ->where('module_id', (int) $moduleId)
            ->where('slug', (string) $slug)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Catalogue dependency counts for one Software (ag_modules.id).
     *
     * @param int $moduleId
     * @return array{module_count:int,endpoint_count:int,parameter_count:int,response_count:int,code_example_count:int}
     */
    public function softwareCatalogueCounts($moduleId)
    {
        $moduleId = (int) $moduleId;
        $endpointCount = $this->countEndpointsForModule($moduleId);
        $moduleCount = (int) $this->db->table('ag_groups')
            ->where('module_id', $moduleId)
            ->countAllResults();

        $parameterCount = 0;
        $responseCount = 0;
        $codeExampleCount = 0;
        if ($endpointCount > 0) {
            $parameterCount = (int) $this->db->table('ag_parameters p')
                ->join('ag_endpoints e', 'e.id = p.endpoint_id', 'inner')
                ->where('e.module_id', $moduleId)
                ->countAllResults();
            $responseCount = (int) $this->db->table('ag_responses r')
                ->join('ag_endpoints e', 'e.id = r.endpoint_id', 'inner')
                ->where('e.module_id', $moduleId)
                ->countAllResults();
            if ($this->db->tableExists('ag_code_examples')) {
                $codeExampleCount = (int) $this->db->table('ag_code_examples c')
                    ->join('ag_endpoints e', 'e.id = c.endpoint_id', 'inner')
                    ->where('e.module_id', $moduleId)
                    ->countAllResults();
            }
        }

        return array(
            'module_count' => $moduleCount,
            'endpoint_count' => $endpointCount,
            'parameter_count' => $parameterCount,
            'response_count' => $responseCount,
            'code_example_count' => $codeExampleCount,
        );
    }

    /**
     * Permanently delete one Software and its API Guide catalogue dependents
     * inside a transaction. Does not touch other software rows.
     *
     * @param int $moduleId
     * @return array|false
     */
    public function deleteSoftwareCascade($moduleId)
    {
        $moduleId = (int) $moduleId;
        $before = $this->getModuleById($moduleId);
        if (empty($before)) {
            return false;
        }

        $counts = $this->softwareCatalogueCounts($moduleId);
        $endpointIds = array();
        $rows = $this->db->table('ag_endpoints')
            ->select('id')
            ->where('module_id', $moduleId)
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $endpointIds[$id] = $id;
            }
        }
        $endpointIds = array_values($endpointIds);

        $this->db->transBegin();

        try {
            if (!empty($endpointIds)) {
                $this->deleteEndpointDocumentation($endpointIds);
                $this->db->table('ag_endpoints')
                    ->where('module_id', $moduleId)
                    ->whereIn('id', $endpointIds)
                    ->delete();
            }

            if ($this->countEndpointsForModule($moduleId) > 0) {
                $this->db->transRollback();
                return false;
            }

            $this->db->table('ag_groups')
                ->where('module_id', $moduleId)
                ->delete();

            if ($this->db->tableExists('ag_developer_module_access')) {
                $this->db->table('ag_developer_module_access')
                    ->where('module_id', $moduleId)
                    ->delete();
            }

            if ($this->db->tableExists('ag_customer_team_software')) {
                $this->db->table('ag_customer_team_software')
                    ->where('module_id', $moduleId)
                    ->delete();
            }

            $this->db->table('ag_modules')
                ->where('id', $moduleId)
                ->delete();

            if (!empty($this->getModuleById($moduleId))) {
                $this->db->transRollback();
                return false;
            }

            if (!$this->db->transStatus()) {
                $this->db->transRollback();
                return false;
            }

            $this->db->transCommit();

            return array(
                'before' => $before,
                'counts' => $counts,
                'endpoint_ids' => $endpointIds,
            );
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * @deprecated Prefer deleteSoftwareCascade for permanent software removal.
     * Kept for empty-software cleanup during failed ZIP imports.
     */
    public function deleteEmptyModule($moduleId)
    {
        $moduleId = (int) $moduleId;
        if ($this->countEndpointsForModule($moduleId) > 0) {
            return false;
        }

        $result = $this->deleteSoftwareCascade($moduleId);

        return $result !== false;
    }

    public function getEndpointById($id)
    {
        $row = $this->db->table('ag_endpoints e')
            ->select(
                'e.*, ' .
                'm.name AS module_name, m.slug AS module_slug, ' .
                'g.name AS group_name, g.slug AS group_slug'
            )
            ->join('ag_modules m', 'm.id = e.module_id', 'inner')
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->where('e.id', (int) $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getEndpointsForModuleAdmin($moduleId)
    {
        return $this->db->table('ag_endpoints e')
            ->select('e.*, g.name AS group_name, g.slug AS group_slug')
            ->join('ag_groups g', 'g.id = e.group_id', 'left')
            ->where('e.module_id', (int) $moduleId)
            ->orderBy('g.sort_order', 'ASC')
            ->orderBy('e.sort_order', 'ASC')
            ->orderBy('e.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getGroupByModuleAndSlug($moduleId, $slug)
    {
        $row = $this->db->table('ag_groups')
            ->where('module_id', (int) $moduleId)
            ->where('slug', (string) $slug)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getGroupById($id)
    {
        $row = $this->db->table('ag_groups')
            ->where('id', (int) $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function getGroupsForModuleAdmin($moduleId)
    {
        return $this->db->table('ag_groups')
            ->where('module_id', (int) $moduleId)
            ->where('status !=', 'archived')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Catalogue display includes archived modules so Archive/Restore stays on
     * the module row and does not hide its endpoints.
     *
     * @param int $moduleId
     * @return array
     */
    public function getGroupsForModuleCatalogue($moduleId)
    {
        return $this->db->table('ag_groups')
            ->where('module_id', (int) $moduleId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function countEndpointsForGroup($groupId)
    {
        return (int) $this->db->table('ag_endpoints')
            ->where('group_id', (int) $groupId)
            ->countAllResults();
    }

    public function updateGroupStatus($id, $status)
    {
        return (bool) $this->db->table('ag_groups')
            ->where('id', (int) $id)
            ->update(array(
                'status' => (string) $status,
            ));
    }

    public function deleteGroupById($id)
    {
        return (bool) $this->db->table('ag_groups')
            ->where('id', (int) $id)
            ->delete();
    }

    /**
     * Endpoint ids that belong to one module (ag_groups.id).
     *
     * @param int $groupId
     * @return array<int, int>
     */
    public function endpointIdsForGroup($groupId)
    {
        $rows = $this->db->table('ag_endpoints')
            ->select('id')
            ->where('group_id', (int) $groupId)
            ->get()
            ->getResultArray();
        $ids = array();

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Delete API Guide documentation for one module and the module row.
     * Does not touch endpoints that belong to another module.
     *
     * @param int $groupId
     * @return array|false
     */
    public function deleteGroupAndEndpoints($groupId)
    {
        $groupId = (int) $groupId;
        $this->db->transStart();
        $group = $this->getGroupById($groupId);

        if (empty($group)) {
            $this->db->transRollback();

            return false;
        }

        $endpointIds = $this->endpointIdsForGroup($groupId);
        $this->deleteEndpointDocumentation($endpointIds);

        if (!empty($endpointIds)) {
            $this->db->table('ag_endpoints')
                ->where('group_id', $groupId)
                ->whereIn('id', $endpointIds)
                ->delete();
        }

        if ($this->countEndpointsForGroup($groupId) > 0) {
            $this->db->transRollback();

            return false;
        }

        if (!$this->deleteGroupById($groupId) || !empty($this->getGroupById($groupId))) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return false;
        }

        return array(
            'before' => $group,
            'endpoint_count' => count($endpointIds),
            'endpoint_ids' => $endpointIds,
        );
    }

    /**
     * Delete one API Guide endpoint and its documentation rows.
     *
     * @param int $endpointId
     * @return bool
     */
    public function deleteEndpointRecord($endpointId)
    {
        $endpointId = (int) $endpointId;
        $this->db->transStart();
        $endpoint = $this->getEndpointById($endpointId);

        if (empty($endpoint)) {
            $this->db->transRollback();

            return false;
        }

        $this->deleteEndpointDocumentation(array($endpointId));
        $this->db->table('ag_endpoints')
            ->where('id', $endpointId)
            ->delete();

        if (!empty($this->getEndpointById($endpointId))) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transComplete();

        return $this->db->transStatus() !== false;
    }

    /**
     * @param array<int, int> $endpointIds
     */
    protected function deleteEndpointDocumentation(array $endpointIds)
    {
        $ids = array();

        foreach ($endpointIds as $id) {
            $id = (int) $id;

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if (empty($ids)) {
            return;
        }

        $ids = array_values($ids);

        foreach (array('ag_parameters', 'ag_responses', 'ag_code_examples') as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }

            $this->db->table($table)
                ->whereIn('endpoint_id', $ids)
                ->delete();
        }
    }

    public function insertGroup(array $row)
    {
        $this->db->table('ag_groups')->insert($row);
        return (int) $this->db->insertID();
    }

    public function insertEndpoint(array $row)
    {
        $this->db->table('ag_endpoints')->insert($row);
        return (int) $this->db->insertID();
    }

    public function updateEndpoint($id, array $row)
    {
        return (bool) $this->db->table('ag_endpoints')
            ->where('id', (int) $id)
            ->update($row);
    }

    public function getParameterRows($endpointId)
    {
        return $this->db->table('ag_parameters')
            ->where('endpoint_id', (int) $endpointId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function replaceParameters($endpointId, array $rows)
    {
        $endpointId = (int) $endpointId;

        $this->db->table('ag_parameters')
            ->where('endpoint_id', $endpointId)
            ->delete();

        foreach ($rows as $row) {
            $row['endpoint_id'] = $endpointId;
            $this->db->table('ag_parameters')->insert($row);
        }
    }

    public function getResponseRows($endpointId)
    {
        return $this->db->table('ag_responses')
            ->where('endpoint_id', (int) $endpointId)
            ->orderBy('status_code', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function replaceResponses($endpointId, array $rows)
    {
        $endpointId = (int) $endpointId;

        $this->db->table('ag_responses')
            ->where('endpoint_id', $endpointId)
            ->delete();

        foreach ($rows as $row) {
            $row['endpoint_id'] = $endpointId;
            $this->db->table('ag_responses')->insert($row);
        }
    }

    /**
     * Fill empty response examples from literal source evidence.
     * A stored example is never replaced. A different extracted example for
     * that status is reported as a conflict. Status labels such as beta are
     * not used as the protection rule.
     *
     * @param array<int, array<string, mixed>> $examples
     * @return array{changed: bool, protected: bool, updated: array, inserted: array, previous: array}
     */
    public function fillMissingResponseDocumentation($endpointId, $endpointStatus, array $examples)
    {
        $endpointId = (int) $endpointId;
        $result = array(
            'changed' => false,
            'protected' => true,
            'updated' => array(),
            'inserted' => array(),
            'previous' => array(),
            'conflicts' => array(),
        );
        unset($endpointStatus);
        if ($endpointId <= 0) {
            return $result;
        }
        $result['protected'] = false;
        $plans = array();
        $existing = $this->getResponseRows($endpointId);
        $byCode = array();
        foreach ($existing as $row) {
            $code = (int) ($row['status_code'] ?? 0);
            if ($code > 0 && !isset($byCode[$code])) {
                $byCode[$code] = $row;
            }
        }
        foreach ($examples as $example) {
            if (!is_array($example)) {
                continue;
            }
            $code = (int) ($example['status_code'] ?? 0);
            $json = trim((string) ($example['example_json'] ?? ''));
            if ($code < 100 || $code > 599 || $json === '') {
                continue;
            }
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                continue;
            }
            $stored = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($stored === false || $stored === '') {
                continue;
            }
            if (!isset($byCode[$code])) {
                $plans[] = array(
                    'action' => 'insert',
                    'status_code' => $code,
                    'example_json' => $stored,
                    'description' => trim((string) ($example['description'] ?? '')),
                );
                $byCode[$code] = array('example_json' => $stored);
                continue;
            }
            if (trim((string) ($byCode[$code]['example_json'] ?? '')) !== '') {
                $storedNow = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $existingJson = json_decode((string) $byCode[$code]['example_json'], true);
                $existingStored = is_array($existingJson)
                    ? json_encode($existingJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                    : trim((string) $byCode[$code]['example_json']);
                if ($existingStored !== $storedNow) {
                    $result['conflicts'][] = $code;
                }
                continue;
            }
            $id = (int) ($byCode[$code]['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $plans[] = array(
                'action' => 'update',
                'id' => $id,
                'status_code' => $code,
                'example_json' => $stored,
                'previous' => array(
                    'id' => $id,
                    'endpoint_id' => $endpointId,
                    'status_code' => $code,
                    'title' => $byCode[$code]['title'] ?? null,
                    'description' => $byCode[$code]['description'] ?? null,
                    'content_type' => $byCode[$code]['content_type'] ?? null,
                    'example_json' => $byCode[$code]['example_json'] ?? null,
                ),
            );
        }
        if (!$plans) {
            return $result;
        }
        $this->transactionBegin();
        foreach ($plans as $plan) {
            if ($plan['action'] === 'insert') {
                $description = trim((string) ($plan['description'] ?? ''));
                if ($description === '') {
                    $description = 'Source-inferred response; runtime contract not verified.';
                }
                $this->db->table('ag_responses')->insert(array(
                    'endpoint_id' => $endpointId,
                    'status_code' => $plan['status_code'],
                    'title' => null,
                    'description' => $description,
                    'content_type' => 'application/json',
                    'example_json' => $plan['example_json'],
                ));
                $result['inserted'][] = $plan['status_code'];
                continue;
            }
            $this->db->table('ag_responses')
                ->where('id', (int) $plan['id'])
                ->where('endpoint_id', $endpointId)
                ->groupStart()
                    ->where('example_json', null)
                    ->orWhere('example_json', '')
                ->groupEnd()
                ->update(array('example_json' => $plan['example_json']));
            if ($this->db->affectedRows() > 0) {
                $result['updated'][] = $plan['status_code'];
                $result['previous'][] = $plan['previous'];
            }
        }
        if ($this->transactionStatus() === false) {
            $this->transactionRollback();
            return array(
                'changed' => false,
                'protected' => false,
                'updated' => array(),
                'inserted' => array(),
                'previous' => array(),
            );
        }
        $this->transactionCommit();
        $result['changed'] = $result['updated'] !== array() || $result['inserted'] !== array();
        return $result;
    }

    public function transactionBegin()
    {
        $this->db->transBegin();
    }

    public function transactionCommit()
    {
        $this->db->transCommit();
    }

    public function transactionRollback()
    {
        $this->db->transRollback();
    }

    public function transactionStatus()
    {
        return $this->db->transStatus();
    }
}

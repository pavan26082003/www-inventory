<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideAdminModel;
use InvalidArgumentException;
use RuntimeException;

/**
 * API Guide admin/developer catalogue editor.
 *
 * Authorization is enforced by APIGuideAdminController before this service
 * is called. This service validates and persists catalogue data.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminService
{
    protected $admin;

    public function __construct()
    {
        $this->admin = new APIGuideAdminModel();
    }

    public function allModulesWithEndpoints()
    {
        $modules = $this->admin->getAllModules();

        foreach ($modules as $i => $module) {
            $moduleId = (int) ($module['id'] ?? 0);
            // Keep stored verification / source-inferred notes for Admin review.
            $modules[$i]['endpoints'] =
                $this->admin->getEndpointsForModuleAdmin($moduleId);
            $modules[$i]['groups'] =
                $this->admin->getGroupsForModuleCatalogue($moduleId);
            $modules[$i]['catalogue_counts'] =
                $this->admin->softwareCatalogueCounts($moduleId);
        }

        return $modules;
    }

    public function moduleById($id)
    {
        return $this->admin->getModuleById((int) $id);
    }

    public function groupsForModule($id)
    {
        return $this->admin->getGroupsForModuleAdmin((int) $id);
    }

    /**
     * Archive or restore one Module (ag_groups). Does not change the Software.
     *
     * @param int    $softwareId
     * @param int    $groupId
     * @param string $status
     * @return array
     */
    public function setGroupStatus($softwareId, $groupId, $status)
    {
        $softwareId = (int) $softwareId;
        $groupId = (int) $groupId;
        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('active', 'archived'), true)) {
            throw new InvalidArgumentException('Invalid module status.');
        }

        $group = $this->admin->getGroupById($groupId);
        if (empty($group) || (int) ($group['module_id'] ?? 0) !== $softwareId) {
            throw new InvalidArgumentException('Module was not found in this software.');
        }

        $before = $group;
        if (!$this->admin->updateGroupStatus($groupId, $status)) {
            throw new RuntimeException('Module status could not be updated.');
        }

        $after = $this->admin->getGroupById($groupId);

        return array(
            'id' => $groupId,
            'before' => $before,
            'after' => is_array($after) ? $after : array(),
        );
    }

    /**
     * Archive one endpoint. The parent module is not changed.
     *
     * @param int $id
     * @param int $actorUserId
     * @return array
     */
    public function archiveEndpointRecord($id, $actorUserId)
    {
        return $this->changeEndpointStatus($id, 'archived', (int) $actorUserId);
    }

    /**
     * Restore one endpoint to the status it had before archive.
     *
     * @param int $id
     * @param int $actorUserId
     * @return array
     */
    public function restoreEndpointRecord($id, $actorUserId)
    {
        $id = (int) $id;
        $before = $this->endpointById($id);
        if (empty($before)) {
            throw new InvalidArgumentException('API endpoint not found.');
        }
        if (strtolower(trim((string) ($before['status'] ?? ''))) !== 'archived') {
            throw new InvalidArgumentException('This API is not archived.');
        }

        return $this->changeEndpointStatus(
            $id,
            $this->previousEndpointStatus($id),
            (int) $actorUserId
        );
    }

    /**
     * @param int    $id
     * @param string $status
     * @param int    $actorUserId
     * @return array
     */
    protected function changeEndpointStatus($id, $status, $actorUserId)
    {
        $id = (int) $id;
        $status = strtolower(trim((string) $status));
        $allowed = array('active', 'beta', 'deprecated', 'inactive', 'archived');
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid API status.');
        }

        $before = $this->endpointById($id);
        if (empty($before)) {
            throw new InvalidArgumentException('API endpoint not found.');
        }

        $this->assertEndpointMutable($before);
        $current = strtolower(trim((string) ($before['status'] ?? 'active')));
        if ($status === 'archived' && $current === 'archived') {
            throw new InvalidArgumentException('This API is already archived.');
        }
        if ($status !== 'archived' && $current !== 'archived') {
            throw new InvalidArgumentException('This API is not archived.');
        }

        $this->admin->updateEndpoint(
            $id,
            array(
                'status' => $status,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )
        );

        return array(
            'id' => $id,
            'before' => $before,
            'after' => $this->endpointById($id),
        );
    }

    /**
     * Last non-archived lifecycle stored when the endpoint was archived.
     *
     * @param int $id
     * @return string
     */
    protected function previousEndpointStatus($id)
    {
        $allowed = array('active', 'beta', 'deprecated', 'inactive');
        $row = (new \App\Models\APIGuide\APIGuideAuditModel())
            ->latestForResource('endpoint', (int) $id, 'endpoint.archive');
        $before = array();
        if (!empty($row['before_json'])) {
            $decoded = json_decode((string) $row['before_json'], true);
            $before = is_array($decoded) ? $decoded : array();
        }
        $status = strtolower(trim((string) ($before['status'] ?? '')));
        if (in_array($status, $allowed, true)) {
            return $status;
        }

        return 'active';
    }

    /**
     * Permanently delete one Module and its API Guide endpoints.
     * Real ERP routes and databases are not touched.
     *
     * @param int $softwareId
     * @param int $groupId
     * @return array
     */
    public function deleteGroupCatalogue($softwareId, $groupId)
    {
        $softwareId = (int) $softwareId;
        $groupId = (int) $groupId;
        $group = $this->admin->getGroupById($groupId);

        if (empty($group) || (int) ($group['module_id'] ?? 0) !== $softwareId) {
            throw new RuntimeException('Module could not be deleted.');
        }

        $result = $this->admin->deleteGroupAndEndpoints($groupId);

        if ($result === false) {
            throw new RuntimeException('Module could not be deleted.');
        }

        return array(
            'id' => $groupId,
            'before' => isset($result['before']) ? $result['before'] : $group,
            'endpoint_count' => (int) ($result['endpoint_count'] ?? 0),
        );
    }

    /**
     * Permanently delete one API Guide endpoint and its documentation.
     *
     * @param int $endpointId
     * @return array
     */
    public function deleteEndpointCatalogue($endpointId)
    {
        $endpointId = (int) $endpointId;
        $endpoint = $this->admin->getEndpointById($endpointId);

        if (empty($endpoint)) {
            throw new RuntimeException('API could not be deleted.');
        }

        if (!$this->admin->deleteEndpointRecord($endpointId)) {
            throw new RuntimeException('API could not be deleted.');
        }

        return array(
            'id' => $endpointId,
            'before' => $endpoint,
        );
    }

    public function endpointById($id)
    {
        $endpoint = $this->admin->getEndpointById((int) $id);

        if (empty($endpoint)) {
            return array();
        }

        $endpoint['parameters'] =
            $this->admin->getParameterRows((int) $id);
        $endpoint['responses'] =
            $this->admin->getResponseRows((int) $id);

        // Admin / Developer catalogue review keeps verification metadata
        // (source-inferred notes, controller mapping, contract tags) as stored.
        return $endpoint;
    }

    public function saveModule($id, array $input, $actorUserId)
    {
        $id = (int) $id;
        $actorUserId = (int) $actorUserId;

        $name = trim((string) ($input['name'] ?? ''));
        $description = trim(strip_tags((string) ($input['description'] ?? '')));
        $accessModuleKey = trim(
            (string) ($input['access_module_key'] ?? '')
        );
        $icon = trim((string) ($input['icon'] ?? ''));
        $isPlatform = !empty($input['is_platform']) ? 1 : 0;
        $status = strtolower(trim((string) ($input['status'] ?? 'active')));
        $sortOrder = (int) ($input['sort_order'] ?? 100);
        $slug = $this->slug(
            trim((string) ($input['slug'] ?? $name))
        );

        if ($name === '') {
            throw new InvalidArgumentException('Software name is required.');
        }

        if (strlen($name) > 160) {
            throw new InvalidArgumentException('Software name is too long.');
        }

        if ($id <= 0) {
            $slug = $this->slug($name);
            $status = 'active';
            $sortOrder = 100;
            $isPlatform = 0;
            $icon = '';
            $this->assertCreateSoftware($name, $slug, $accessModuleKey);
        }

        if ($slug === '') {
            throw new InvalidArgumentException('Module slug is required.');
        }

        if (
            !in_array(
                $status,
                array('active', 'inactive', 'coming_soon', 'archived'),
                true
            )
        ) {
            throw new InvalidArgumentException('Invalid module status.');
        }

        /*
         * New software requires an ERP Access Module Key.
         * Editing an existing software record may keep a null key when it is
         * not an ERP subscription module. Existing keys are not rewritten
         * unless the editor posts a different value.
         */

        $existingBySlug = $this->admin->getModuleBySlug($slug);

        if (
            !empty($existingBySlug)
            && (int) ($existingBySlug['id'] ?? 0) !== $id
        ) {
            throw new InvalidArgumentException(
                'A software record with this name already exists.'
            );
        }

        if ($id <= 0 && $accessModuleKey !== '') {
            $existingByKey = $this->admin->getModuleByAccessKey($accessModuleKey);
            if (!empty($existingByKey)) {
                throw new InvalidArgumentException(
                    'A software record already uses this ERP Access Module Key.'
                );
            }
        }

        $row = array(
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'access_module_key' =>
                $isPlatform || $accessModuleKey === ''
                    ? null
                    : $accessModuleKey,
            'icon' => $icon !== '' ? $icon : null,
            'is_platform' => $isPlatform,
            'status' => $status,
            'sort_order' => $sortOrder,
            'updated_by_user_id' =>
                $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($id > 0) {
            $before = $this->admin->getModuleById($id);

            if (empty($before)) {
                throw new InvalidArgumentException('Module not found.');
            }

            $this->assertModuleMutable($before);

            $this->admin->updateModule($id, $row);

            return array(
                'id' => $id,
                'before' => $before,
                'after' => $this->admin->getModuleById($id),
                'created' => false,
            );
        }

        $row['base_path'] = null;
        if (array_key_exists('base_path', $input)) {
            $basePath = trim((string) $input['base_path']);
            if ($basePath !== '' && preg_match('#^/[A-Za-z0-9_./{}-]{1,180}$#', $basePath) === 1) {
                $row['base_path'] = $basePath;
            }
        }
        $row['created_by_user_id'] =
            $actorUserId > 0 ? $actorUserId : null;
        $row['created_at'] = date('Y-m-d H:i:s');

        $newId = $this->admin->insertModule($row);

        return array(
            'id' => $newId,
            'before' => null,
            'after' => $this->admin->getModuleById($newId),
            'created' => true,
        );
    }

    public function setModuleStatus($id, $status, $actorUserId)
    {
        $id = (int) $id;
        $status = strtolower(trim((string) $status));

        if (
            !in_array(
                $status,
                array('active', 'inactive', 'coming_soon', 'archived'),
                true
            )
        ) {
            throw new InvalidArgumentException('Invalid module status.');
        }

        $before = $this->admin->getModuleById($id);

        if (empty($before)) {
            throw new InvalidArgumentException('Module not found.');
        }

        $this->assertModuleMutable($before);

        $this->admin->updateModule(
            $id,
            array(
                'status' => $status,
                'updated_by_user_id' =>
                    (int) $actorUserId > 0
                        ? (int) $actorUserId
                        : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )
        );

        return array(
            'id' => $id,
            'before' => $before,
            'after' => $this->admin->getModuleById($id),
        );
    }

    /**
     * Permanently delete one Software and its API Guide catalogue dependents.
     * Requires the typed confirmation name to match the software name exactly.
     * Never touches business databases or other software rows.
     *
     * @param int    $id
     * @param string $confirmName
     * @param int    $actorUserId
     * @return array
     */
    public function deleteModule($id, $actorUserId, $confirmName = '')
    {
        $id = (int) $id;
        $actorUserId = (int) $actorUserId;
        $confirmName = trim((string) $confirmName);

        $before = $this->admin->getModuleById($id);

        if (empty($before)) {
            throw new InvalidArgumentException('Software was not found.');
        }

        $slug = strtolower(trim((string) ($before['slug'] ?? '')));
        if ($slug === 'users' || !empty($before['is_platform'])) {
            throw new InvalidArgumentException(
                'The Users platform module cannot be deleted.'
            );
        }

        $softwareName = trim((string) ($before['name'] ?? ''));
        if ($softwareName === '' || $confirmName !== $softwareName) {
            throw new InvalidArgumentException(
                'Type the exact software name to confirm permanent deletion.'
            );
        }

        $counts = $this->admin->softwareCatalogueCounts($id);
        $result = $this->admin->deleteSoftwareCascade($id);

        if ($result === false) {
            throw new RuntimeException(
                'Software could not be deleted. No catalogue changes were saved.'
            );
        }

        return array(
            'id' => $id,
            'before' => isset($result['before']) ? $result['before'] : $before,
            'counts' => isset($result['counts']) ? $result['counts'] : $counts,
            'endpoint_count' => (int) ($counts['endpoint_count'] ?? 0),
            'module_count' => (int) ($counts['module_count'] ?? 0),
            'parameter_count' => (int) ($counts['parameter_count'] ?? 0),
            'response_count' => (int) ($counts['response_count'] ?? 0),
            'deleted_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
        );
    }

    /**
     * Catalogue dependency counts for Manage Catalogue delete dialogs.
     *
     * @param int $moduleId
     * @return array
     */
    public function softwareCatalogueCounts($moduleId)
    {
        return $this->admin->softwareCatalogueCounts((int) $moduleId);
    }

    public function previewCsvImport($moduleId, $filePath)
    {
        $moduleId = (int) $moduleId;
        $filePath = (string) $filePath;

        $module = $this->admin->getModuleById($moduleId);

        if (empty($module)) {
            throw new InvalidArgumentException('Selected module not found.');
        }

        $this->assertModuleMutable($module);

        if (
            strtolower((string) ($module['status'] ?? 'active')) === 'archived'
        ) {
            throw new InvalidArgumentException(
                'Restore this module before importing APIs.'
            );
        }

        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException('CSV file could not be read.');
        }

        $handle = fopen($filePath, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException('CSV file could not be opened.');
        }

        try {
            $header = fgetcsv($handle);

            if (!is_array($header) || empty($header)) {
                throw new InvalidArgumentException('CSV header row is missing.');
            }

            $headerMap = array();

            foreach ($header as $index => $column) {
                $key = $this->normaliseCsvHeader($column);

                if ($key !== '') {
                    $headerMap[$index] = $key;
                }
            }

            foreach (array('name', 'http_method', 'path') as $required) {
                if (!in_array($required, $headerMap, true)) {
                    throw new InvalidArgumentException(
                        'CSV column "' . $required . '" is required.'
                    );
                }
            }

            $previewRows = array();
            $validRows = array();
            $seenKeys = array();
            $seenSlugs = array();
            $rowNumber = 1;
            $total = 0;
            $valid = 0;
            $duplicates = 0;
            $invalid = 0;

            while (($csvRow = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if ($rowNumber > 1001) {
                    throw new InvalidArgumentException(
                        'CSV import is limited to 1000 API rows at a time.'
                    );
                }

                $allBlank = true;

                foreach ($csvRow as $cell) {
                    if (trim((string) $cell) !== '') {
                        $allBlank = false;
                        break;
                    }
                }

                if ($allBlank) {
                    continue;
                }

                $total++;
                $record = array();

                foreach ($headerMap as $index => $key) {
                    $record[$key] = isset($csvRow[$index])
                        ? trim((string) $csvRow[$index])
                        : '';
                }

                try {
                    $normalised = $this->normaliseImportRow(
                        $moduleId,
                        $record,
                        $rowNumber
                    );

                    $duplicateKey = strtoupper($normalised['http_method'])
                        . '|' . $normalised['path'];
                    $slugKey = strtolower($normalised['slug']);

                    if (isset($seenKeys[$duplicateKey])) {
                        $duplicates++;
                        $previewRows[] = $this->importPreviewRow(
                            $rowNumber,
                            'duplicate',
                            'Duplicate of CSV row ' . $seenKeys[$duplicateKey] . '.',
                            $normalised
                        );
                        continue;
                    }

                    $existing = $this->admin->getEndpointByModuleMethodPath(
                        $moduleId,
                        $normalised['http_method'],
                        $normalised['path']
                    );

                    if (!empty($existing)) {
                        $duplicates++;
                        $previewRows[] = $this->importPreviewRow(
                            $rowNumber,
                            'duplicate',
                            'This method + path already exists in the module and will be skipped.',
                            $normalised
                        );
                        continue;
                    }

                    $existingSlug = $this->admin->getEndpointByModuleAndSlug(
                        $moduleId,
                        $normalised['slug']
                    );

                    if (!empty($existingSlug)) {
                        $invalid++;
                        $previewRows[] = $this->importPreviewRow(
                            $rowNumber,
                            'invalid',
                            'API slug already exists in this module. Supply a unique slug.',
                            $normalised
                        );
                        continue;
                    }

                    if (isset($seenSlugs[$slugKey])) {
                        $invalid++;
                        $previewRows[] = $this->importPreviewRow(
                            $rowNumber,
                            'invalid',
                            'API slug conflicts with CSV row ' . $seenSlugs[$slugKey] . '.',
                            $normalised
                        );
                        continue;
                    }

                    $seenKeys[$duplicateKey] = $rowNumber;
                    $seenSlugs[$slugKey] = $rowNumber;
                    $valid++;
                    $validRows[] = $normalised;
                    $previewRows[] = $this->importPreviewRow(
                        $rowNumber,
                        'valid',
                        'Ready to import.',
                        $normalised
                    );
                } catch (\Throwable $e) {
                    $invalid++;
                    $previewRows[] = array(
                        'row_number' => $rowNumber,
                        'result' => 'invalid',
                        'message' => $e->getMessage(),
                        'http_method' => strtoupper((string) ($record['http_method'] ?? '')),
                        'name' => (string) ($record['name'] ?? ''),
                        'path' => (string) ($record['path'] ?? ''),
                        'group_name' => (string) ($record['group_name'] ?? ''),
                    );
                }
            }

            return array(
                'module' => $module,
                'preview_rows' => $previewRows,
                'valid_rows' => $validRows,
                'summary' => array(
                    'total' => $total,
                    'valid' => $valid,
                    'duplicates' => $duplicates,
                    'invalid' => $invalid,
                ),
            );
        } finally {
            fclose($handle);
        }
    }

    public function commitCsvImport($moduleId, array $rows, $actorUserId)
    {
        $moduleId = (int) $moduleId;
        $actorUserId = (int) $actorUserId;

        $module = $this->admin->getModuleById($moduleId);

        if (empty($module)) {
            throw new InvalidArgumentException('Selected module not found.');
        }

        $this->assertModuleMutable($module);

        if (
            strtolower((string) ($module['status'] ?? 'active')) === 'archived'
        ) {
            throw new InvalidArgumentException(
                'Restore this module before importing APIs.'
            );
        }

        if (count($rows) > 1000) {
            throw new InvalidArgumentException(
                'Bulk import is limited to 1000 APIs at a time.'
            );
        }

        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $endpointIds = array();
        $failures = array();

        foreach ($rows as $index => $input) {
            if (!is_array($input)) {
                $failed++;
                continue;
            }

            $input['module_id'] = $moduleId;
            $input['status'] = 'active';

            $method = strtoupper(trim((string) ($input['http_method'] ?? '')));
            $path = trim((string) ($input['path'] ?? ''));
            $slug = $this->slug((string) ($input['slug'] ?? ''));

            if (
                $method === '' ||
                $path === '' ||
                $slug === ''
            ) {
                $failed++;
                $failures[] = array(
                    'row' => $index + 1,
                    'message' => 'Stored import row is invalid.',
                );
                continue;
            }

            if (
                !empty(
                    $this->admin->getEndpointByModuleMethodPath(
                        $moduleId,
                        $method,
                        $path
                    )
                )
            ) {
                $skipped++;
                continue;
            }

            if (
                !empty(
                    $this->admin->getEndpointByModuleAndSlug(
                        $moduleId,
                        $slug
                    )
                )
            ) {
                $skipped++;
                continue;
            }

            try {
                $result = $this->saveEndpoint(
                    0,
                    $input,
                    $actorUserId
                );

                $imported++;
                $endpointIds[] = (int) ($result['id'] ?? 0);
            } catch (\Throwable $e) {
                $failed++;
                $failures[] = array(
                    'row' => $index + 1,
                    'name' => (string) ($input['name'] ?? ''),
                    'message' => $e->getMessage(),
                );
            }
        }

        return array(
            'module' => $module,
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
            'endpoint_ids' => $endpointIds,
            'failures' => $failures,
        );
    }

    public function saveEndpoint($id, array $input, $actorUserId)
    {
        $id = (int) $id;
        $actorUserId = (int) $actorUserId;

        $before = $id > 0
            ? $this->endpointById($id)
            : array();

        if ($id > 0 && empty($before)) {
            throw new InvalidArgumentException('API endpoint not found.');
        }

        if ($id > 0) {
            $this->assertEndpointMutable($before);
        }

        // Edit keeps owning module/group unless explicitly posted (Phase 1: read-only UI).
        $moduleId = (int) ($input['module_id'] ?? 0);
        if ($id > 0 && $moduleId <= 0) {
            $moduleId = (int) ($before['module_id'] ?? 0);
        }

        $name = trim((string) ($input['name'] ?? ''));
        $slugInput = trim((string) ($input['slug'] ?? ''));
        if ($slugInput === '' && $id > 0) {
            $slugInput = trim((string) ($before['slug'] ?? ''));
        }
        if ($slugInput === '') {
            $slugInput = $name;
        }
        $slug = $this->slug($slugInput);

        $method = strtoupper(
            trim((string) ($input['http_method'] ?? ($before['http_method'] ?? 'GET')))
        );
        $path = $this->normalizeEndpointPath(
            (string) ($input['path'] ?? ($before['path'] ?? ''))
        );
        $description = trim((string) ($input['description'] ?? ''));
        $permissionKey = trim(
            (string) ($input['permission_key'] ?? ($before['permission_key'] ?? ''))
        );
        $version = trim(
            (string) ($input['version'] ?? ($before['version'] ?? 'v1'))
        );
        $sortOrder = isset($input['sort_order'])
            ? (int) $input['sort_order']
            : (int) ($before['sort_order'] ?? 100);
        $authRequired = array_key_exists('auth_required', $input)
            ? (!empty($input['auth_required']) ? 1 : 0)
            : (int) (!empty($before['auth_required']) ? 1 : 0);

        $groupName = trim(
            (string) ($input['group_name'] ?? ($before['group_name'] ?? 'General'))
        );
        if ($groupName === '') {
            $groupName = 'General';
        }
        $groupSlug = $this->slug(
            trim(
                (string) ($input['group_slug'] ?? ($before['group_slug'] ?? $groupName))
            )
        );

        if ($moduleId <= 0) {
            throw new InvalidArgumentException('Module is required.');
        }

        if ($name === '') {
            throw new InvalidArgumentException('API name is required.');
        }

        if ($slug === '') {
            throw new InvalidArgumentException('API slug is required.');
        }

        if (
            !in_array(
                $method,
                array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'),
                true
            )
        ) {
            throw new InvalidArgumentException('Invalid HTTP method.');
        }

        if ($path === '' || substr($path, 0, 1) !== '/') {
            throw new InvalidArgumentException(
                'Endpoint path is required and must start with /.'
            );
        }

        $module = $this->admin->getModuleById($moduleId);

        if (empty($module)) {
            throw new InvalidArgumentException('Selected module not found.');
        }

        $this->assertModuleMutable($module);

        $slugConflict = $this->admin->getEndpointByModuleAndSlug(
            $moduleId,
            $slug
        );
        if (
            !empty($slugConflict)
            && (int) ($slugConflict['id'] ?? 0) !== $id
        ) {
            throw new InvalidArgumentException(
                'Another API in this module already uses this slug.'
            );
        }

        $duplicate = $this->admin->findDuplicateEndpoint(
            $method,
            $path,
            $id,
            $moduleId
        );
        if (!empty($duplicate)) {
            throw new InvalidArgumentException(
                'An API with this method and path already exists in this module.'
            );
        }

        if (isset($input['parameters']) && is_array($input['parameters'])) {
            $parameters = $this->normaliseParameterRows($input['parameters']);
        } else {
            $parameters = $this->parseParameters(
                (string) ($input['parameters_text'] ?? '')
            );
        }

        if (isset($input['responses']) && is_array($input['responses'])) {
            $responses = $this->normaliseResponseRows($input['responses']);
        } else {
            $responses = $this->parseResponses(
                (string) ($input['responses_text'] ?? '')
            );
        }

        $this->assertValidResponseJson($responses);

        /*
         * Manual catalogue rows stay active. A ZIP import may ask for beta
         * when the contract was inferred from source and is not verified.
         * Edits keep the status already stored.
         */
        $status = 'active';
        if ($id > 0) {
            $status = strtolower(trim((string) ($before['status'] ?? 'active')));
        } elseif (isset($input['initial_status'])) {
            $requested = strtolower(trim((string) $input['initial_status']));
            if (in_array($requested, array('active', 'beta', 'deprecated', 'inactive'), true)) {
                $status = $requested;
            }
        }
        if ($status === '') {
            $status = 'active';
        }

        $this->admin->transactionBegin();

        try {
            $groupId = $this->ensureGroup(
                $moduleId,
                $groupName,
                $groupSlug
            );

            $row = array(
                'module_id' => $moduleId,
                'group_id' => $groupId,
                'name' => $name,
                'slug' => $slug,
                'http_method' => $method,
                'path' => $path,
                'description' =>
                    $description !== '' ? $description : null,
                'auth_required' => $authRequired,
                'permission_key' =>
                    $permissionKey !== '' ? $permissionKey : null,
                'version' => $version !== '' ? $version : 'v1',
                'status' => $status,
                'sort_order' => $sortOrder,
                'updated_by_user_id' =>
                    $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            );

            if ($id > 0) {
                $this->admin->updateEndpoint($id, $row);
                $endpointId = $id;
            } else {
                $row['created_by_user_id'] =
                    $actorUserId > 0 ? $actorUserId : null;
                $row['created_at'] = date('Y-m-d H:i:s');

                $endpointId = $this->admin->insertEndpoint($row);
            }

            $this->admin->replaceParameters(
                $endpointId,
                $parameters
            );
            $this->admin->replaceResponses(
                $endpointId,
                $responses
            );

            if (!$this->admin->transactionStatus()) {
                throw new RuntimeException(
                    'Database transaction failed.'
                );
            }

            $this->admin->transactionCommit();

            return array(
                'id' => $endpointId,
                'before' => !empty($before) ? $before : null,
                'after' => $this->endpointById($endpointId),
                'created' => $id <= 0,
                'module' => $module,
            );
        } catch (\Throwable $e) {
            $this->admin->transactionRollback();
            throw $e;
        }
    }

    /**
     * Normalize endpoint path for storage and duplicate checks.
     *
     * @param string $path
     * @return string
     */
    public function normalizeEndpointPath($path)
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '';
        }

        if (substr($path, 0, 1) !== '/') {
            $path = '/' . $path;
        }

        $path = preg_replace('#/+#', '/', $path);

        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }

        return (string) $path;
    }

    /**
     * Build Request Preview JSON from parameter example/default values.
     * Shared with the normal endpoint Request JSON via APIGuideRequestBodyBuilder.
     *
     * @param array $parameters
     * @return string
     */
    public function buildRequestPreview(array $parameters)
    {
        return (new APIGuideRequestBodyBuilder())->toPreviewJson($parameters);
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function normaliseParameterRows(array $rows)
    {
        $out = array();
        $sort = 10;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $location = strtolower(trim((string) ($row['location'] ?? 'query')));
            if (!in_array($location, array('path', 'query', 'header', 'body'), true)) {
                $location = 'query';
            }

            $type = trim((string) ($row['data_type'] ?? 'string'));
            $required = !empty($row['is_required'])
                || !empty($row['required'])
                || in_array(
                    strtolower(trim((string) ($row['required_flag'] ?? ''))),
                    array('1', 'yes', 'true', 'required'),
                    true
                );

            $description = trim((string) ($row['description'] ?? ''));
            $example = trim((string) ($row['example_value'] ?? ''));
            $default = trim((string) ($row['default_value'] ?? ''));

            $out[] = array(
                'name' => $name,
                'location' => $location,
                'data_type' => $type !== '' ? $type : 'string',
                'is_required' => $required ? 1 : 0,
                'description' => $description !== '' ? $description : null,
                'example_value' => $example !== '' ? $example : null,
                'default_value' => $default !== '' ? $default : null,
                'sort_order' => isset($row['sort_order'])
                    ? (int) $row['sort_order']
                    : $sort,
            );

            $sort += 10;
        }

        return $out;
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function normaliseResponseRows(array $rows)
    {
        $out = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $statusCode = (int) ($row['status_code'] ?? 0);
            if ($statusCode <= 0) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            $exampleJson = trim((string) ($row['example_json'] ?? ''));
            $contentType = trim((string) ($row['content_type'] ?? 'application/json'));

            $out[] = array(
                'status_code' => $statusCode,
                'title' => $title !== '' ? $title : null,
                'description' => $description !== '' ? $description : null,
                'content_type' => $contentType !== '' ? $contentType : 'application/json',
                'example_json' => $exampleJson !== '' ? $exampleJson : null,
            );
        }

        return $out;
    }

    /**
     * @param array $responses
     * @return void
     */
    protected function assertValidResponseJson(array $responses)
    {
        foreach ($responses as $index => $response) {
            if (!is_array($response)) {
                continue;
            }

            $example = trim((string) ($response['example_json'] ?? ''));
            if ($example === '') {
                continue;
            }

            $first = isset($example[0]) ? $example[0] : '';
            if ($first !== '{' && $first !== '[') {
                continue;
            }

            json_decode($example, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $label = trim((string) ($response['status_code'] ?? ($index + 1)));
                throw new InvalidArgumentException(
                    'Response JSON for status ' . $label . ' is invalid: '
                    . json_last_error_msg()
                );
            }
        }
    }

    public function setEndpointStatus($id, $status, $actorUserId)
    {
        $id = (int) $id;
        $status = strtolower(trim((string) $status));

        $before = $this->endpointById($id);

        if (empty($before)) {
            throw new InvalidArgumentException('API endpoint not found.');
        }

        $this->assertEndpointMutable($before);

        $this->admin->updateEndpoint(
            $id,
            array(
                'status' => $status,
                'updated_by_user_id' =>
                    (int) $actorUserId > 0
                        ? (int) $actorUserId
                        : null,
                'updated_at' => date('Y-m-d H:i:s'),
            )
        );

        return array(
            'id' => $id,
            'before' => $before,
            'after' => $this->endpointById($id),
        );
    }

    protected function assertModuleMutable(array $module)
    {
        $slug = strtolower(trim((string) ($module['slug'] ?? '')));

        if ($slug === 'users') {
            throw new InvalidArgumentException(
                'The Users API module is read-only and cannot be modified.'
            );
        }
    }

    protected function assertEndpointMutable(array $endpoint)
    {
        $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));

        if ($moduleSlug === 'users') {
            throw new InvalidArgumentException(
                'Users API documentation is read-only and cannot be modified.'
            );
        }
    }

    protected function normaliseCsvHeader($value)
    {
        $value = trim((string) $value);
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim((string) $value, '_');

        $aliases = array(
            'method' => 'http_method',
            'httpmethod' => 'http_method',
            'group' => 'group_name',
            'auth' => 'auth_required',
            'permission' => 'permission_key',
            'parameters' => 'parameters_text',
            'responses' => 'responses_text',
        );

        return isset($aliases[$value]) ? $aliases[$value] : $value;
    }

    protected function normaliseImportRow($moduleId, array $record, $rowNumber)
    {
        $name = trim((string) ($record['name'] ?? ''));
        $method = strtoupper(trim((string) ($record['http_method'] ?? '')));
        $path = trim((string) ($record['path'] ?? ''));
        $groupName = trim((string) ($record['group_name'] ?? 'General'));
        $slugInput = trim((string) ($record['slug'] ?? ''));
        $slug = $this->slug($slugInput !== '' ? $slugInput : $name);

        if ($name === '') {
            throw new InvalidArgumentException(
                'Row ' . (int) $rowNumber . ': API name is required.'
            );
        }

        if (
            !in_array(
                $method,
                array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'),
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Row ' . (int) $rowNumber . ': HTTP method is invalid.'
            );
        }

        if ($path === '' || substr($path, 0, 1) !== '/') {
            throw new InvalidArgumentException(
                'Row ' . (int) $rowNumber . ': path must start with /.'
            );
        }

        if ($slug === '') {
            throw new InvalidArgumentException(
                'Row ' . (int) $rowNumber . ': API slug could not be generated.'
            );
        }

        if ($groupName === '') {
            $groupName = 'General';
        }

        $authRequired = $this->normaliseImportBool(
            $record['auth_required'] ?? '1'
        );

        $version = trim((string) ($record['version'] ?? 'v1'));
        $sortOrderRaw = trim((string) ($record['sort_order'] ?? ''));
        $sortOrder = $sortOrderRaw !== '' ? (int) $sortOrderRaw : 100;

        return array(
            'module_id' => (int) $moduleId,
            'group_name' => $groupName,
            'group_slug' => $this->slug($groupName),
            'name' => $name,
            'slug' => $slug,
            'http_method' => $method,
            'path' => $path,
            'description' => trim((string) ($record['description'] ?? '')),
            'auth_required' => $authRequired,
            'permission_key' => trim((string) ($record['permission_key'] ?? '')),
            'version' => $version !== '' ? $version : 'v1',
            'status' => 'active',
            'sort_order' => $sortOrder,
            'parameters_text' => (string) ($record['parameters_text'] ?? ''),
            'responses_text' => (string) ($record['responses_text'] ?? ''),
        );
    }

    protected function normaliseImportBool($value)
    {
        $value = strtolower(trim((string) $value));

        if ($value === '') {
            return 1;
        }

        return in_array(
            $value,
            array('1', 'true', 'yes', 'y', 'required'),
            true
        ) ? 1 : 0;
    }

    protected function importPreviewRow($rowNumber, $result, $message, array $row)
    {
        return array(
            'row_number' => (int) $rowNumber,
            'result' => (string) $result,
            'message' => (string) $message,
            'http_method' => (string) ($row['http_method'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'path' => (string) ($row['path'] ?? ''),
            'group_name' => (string) ($row['group_name'] ?? ''),
        );
    }

    /**
     * Create a catalogue Module (ag_groups) under validated Software (ag_modules).
     *
     * @param int   $moduleId Software id (ag_modules.id)
     * @param array $input
     * @return array
     */
    public function createGroupUnderModule($moduleId, array $input)
    {
        $moduleId = (int) $moduleId;
        $module = $this->admin->getModuleById($moduleId);

        if (empty($module)) {
            throw new InvalidArgumentException('Selected software was not found.');
        }

        $this->assertModuleMutable($module);

        $name = trim((string) ($input['name'] ?? ''));
        $slugInput = trim((string) ($input['slug'] ?? $name));
        $slug = $this->slug($slugInput);
        $description = trim((string) ($input['description'] ?? ''));
        $sortOrder = isset($input['sort_order'])
            ? (int) $input['sort_order']
            : 100;

        if ($name === '') {
            throw new InvalidArgumentException('Module name is required.');
        }

        if ($slug === '') {
            throw new InvalidArgumentException('Module slug is required.');
        }

        $existing = $this->admin->getGroupByModuleAndSlug($moduleId, $slug);
        if (!empty($existing)) {
            throw new InvalidArgumentException(
                'A module with this slug already exists under the selected software.'
            );
        }

        $groupId = $this->admin->insertGroup(
            array(
                'module_id' => $moduleId,
                'name' => $name,
                'slug' => $slug,
                'description' => $description !== '' ? $description : null,
                'sort_order' => $sortOrder,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
            )
        );

        return array(
            'id' => $groupId,
            'module' => $module,
            'after' => $this->admin->getGroupById($groupId),
        );
    }

    protected function ensureGroup($moduleId, $name, $slug)
    {
        $name = trim((string) $name);
        $slug = $this->slug((string) $slug);

        if ($name === '') {
            $name = 'General';
        }

        if ($slug === '') {
            $slug = 'general';
        }

        $existing = $this->admin->getGroupByModuleAndSlug(
            (int) $moduleId,
            $slug
        );

        if (!empty($existing)) {
            return (int) ($existing['id'] ?? 0);
        }

        return $this->admin->insertGroup(
            array(
                'module_id' => (int) $moduleId,
                'name' => $name,
                'slug' => $slug,
                'sort_order' => 100,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
            )
        );
    }

    /**
     * Line format:
     * name|location|type|required|description|example|default
     *
     * Example:
     * page|query|integer|0|Page number|1|1
     */
    protected function parseParameters($text)
    {
        $rows = array();
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $text));

        if (!is_array($lines)) {
            return $rows;
        }

        $sort = 10;

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            $name = isset($parts[0]) ? $parts[0] : '';
            $location = isset($parts[1]) ? strtolower($parts[1]) : 'query';
            $type = isset($parts[2]) ? $parts[2] : 'string';
            $required = isset($parts[3])
                ? in_array(strtolower($parts[3]), array('1', 'yes', 'true', 'required'), true)
                : false;

            if ($name === '') {
                continue;
            }

            if (
                !in_array(
                    $location,
                    array('path', 'query', 'header', 'body'),
                    true
                )
            ) {
                $location = 'query';
            }

            $rows[] = array(
                'name' => $name,
                'location' => $location,
                'data_type' => $type !== '' ? $type : 'string',
                'is_required' => $required ? 1 : 0,
                'description' =>
                    isset($parts[4]) && $parts[4] !== ''
                        ? $parts[4]
                        : null,
                'example_value' =>
                    isset($parts[5]) && $parts[5] !== ''
                        ? $parts[5]
                        : null,
                'default_value' =>
                    isset($parts[6]) && $parts[6] !== ''
                        ? $parts[6]
                        : null,
                'sort_order' => $sort,
            );

            $sort += 10;
        }

        return $rows;
    }

    /**
     * One response per line:
     * status|title|description|json
     *
     * Example:
     * 200|OK|Successful response|{"success":true}
     */
    protected function parseResponses($text)
    {
        $rows = array();
        $lines = preg_split('/\r\n|\r|\n/', trim((string) $text));

        if (!is_array($lines)) {
            return $rows;
        }

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '') {
                continue;
            }

            $parts = explode('|', $line, 4);
            $statusCode = isset($parts[0])
                ? (int) trim($parts[0])
                : 0;

            if ($statusCode <= 0) {
                continue;
            }

            $rows[] = array(
                'status_code' => $statusCode,
                'title' =>
                    isset($parts[1]) && trim($parts[1]) !== ''
                        ? trim($parts[1])
                        : null,
                'description' =>
                    isset($parts[2]) && trim($parts[2]) !== ''
                        ? trim($parts[2])
                        : null,
                'content_type' => 'application/json',
                'example_json' =>
                    isset($parts[3]) && trim($parts[3]) !== ''
                        ? trim($parts[3])
                        : null,
            );
        }

        return $rows;
    }

    public function parametersToText(array $rows)
    {
        $lines = array();

        foreach ($rows as $row) {
            $lines[] = implode(
                '|',
                array(
                    (string) ($row['name'] ?? ''),
                    (string) ($row['location'] ?? 'query'),
                    (string) ($row['data_type'] ?? 'string'),
                    !empty($row['is_required']) ? '1' : '0',
                    str_replace('|', '/', (string) ($row['description'] ?? '')),
                    str_replace('|', '/', (string) ($row['example_value'] ?? '')),
                    str_replace('|', '/', (string) ($row['default_value'] ?? '')),
                )
            );
        }

        return implode("\n", $lines);
    }

    public function responsesToText(array $rows)
    {
        $lines = array();

        foreach ($rows as $row) {
            $lines[] = implode(
                '|',
                array(
                    (string) ($row['status_code'] ?? ''),
                    str_replace('|', '/', (string) ($row['title'] ?? '')),
                    str_replace('|', '/', (string) ($row['description'] ?? '')),
                    str_replace(array("\r", "\n", '|'), array('', '', '/'), (string) ($row['example_json'] ?? '')),
                )
            );
        }

        return implode("\n", $lines);
    }

    /**
     * Create-only checks. Slug, status, sort order, and platform are not posted.
     *
     * @param string $name
     * @param string $slug
     * @param string $accessModuleKey
     * @return void
     */
    protected function assertCreateSoftware($name, $slug, $accessModuleKey)
    {
        if ($slug === '' || $slug === 'users') {
            throw new InvalidArgumentException(
                'This software name cannot be used.'
            );
        }

        if (strlen($slug) > 100) {
            throw new InvalidArgumentException('Software name is too long.');
        }

        $existingByName = $this->admin->getModuleByName($name);
        if (!empty($existingByName)) {
            throw new InvalidArgumentException(
                'A software record with this name already exists.'
            );
        }

        if ($accessModuleKey === '') {
            throw new InvalidArgumentException('ERP Access Module Key is required.');
        }

        if (!preg_match('/^[a-z][a-z0-9_]{0,79}$/', $accessModuleKey)) {
            throw new InvalidArgumentException(
                'ERP Access Module Key must use lowercase letters, numbers, and underscores, with no spaces.'
            );
        }
        if ($accessModuleKey === 'users') {
            throw new InvalidArgumentException(
                'The Users platform module already exists and cannot be created again.'
            );
        }
    }

    protected function slug($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value);
        $value = trim((string) $value, '-');

        return $value;
    }
}

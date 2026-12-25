<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSEmployeeDirectoryModel;

/** Core Employee Master CSV/XLSX transfer; never provisions identity or login. */
class EmployeeBulkTransferService extends HRMSBaseModel
{
    /** @var array<int, array<string, mixed>> */
    private $unmappedFactorBranches = array();

    private const HEADERS = array(
        'employee_code', 'first_name', 'last_name', 'work_email', 'mobile',
        'joining_date', 'employment_type', 'branch', 'department', 'designation', 'status'
    );

    public function headers(): array
    {
        return self::HEADERS;
    }

    public function preview(string $path, string $filename, $brandId): array
    {
        $rows = $this->readRows($path, $filename);
        $org = $this->organization($brandId);
        $existing = $this->fetchAll(
            "SELECT employee_code FROM hrms_users WHERE brand_id=? AND employee_code IS NOT NULL",
            array($brandId)
        );
        $codes = array();
        foreach ($existing as $row) { $codes[strtolower((string) $row['employee_code'])] = true; }
        $seen = array();
        $results = array();
        $ready = 0;
        $warnings = 0;
        $errors = 0;
        foreach ($rows as $index => $row) {
            $item = $this->validateRow($row, $index + 2, $org, $codes, $seen);
            $results[] = $item;
            if ($item['errors']) { $errors++; }
            else { $ready++; if ($item['warnings']) { $warnings++; } }
        }
        return array(
            'source_sha256' => hash_file('sha256', $path),
            'total_rows' => count($results),
            'ready_rows' => $ready,
            'warning_rows' => $warnings,
            'error_rows' => $errors,
            'rows' => $results,
        );
    }

    public function commit(string $path, string $filename, $brandId, int $actorId, string $expectedHash): array
    {
        if (!hash_equals($expectedHash, hash_file('sha256', $path))) {
            throw new \InvalidArgumentException('The import file changed after preview. Preview it again.');
        }
        $exists = $this->fetchOne("SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_employee_import_batches'");
        if (empty($exists['total'])) {
            throw new \RuntimeException('Employee import history storage is not installed.');
        }
        $preview = $this->preview($path, $filename, $brandId);
        $batchId = $this->insertRow('hrms_employee_import_batches', array(
            'brand_id' => $brandId, 'actor_user_id' => $actorId,
            'original_filename' => basename($filename), 'source_sha256' => $expectedHash,
            'total_rows' => $preview['total_rows'], 'ready_rows' => $preview['ready_rows'],
            'warning_rows' => $preview['warning_rows'], 'error_rows' => $preview['error_rows'],
            'status' => 'previewed', 'created_at' => $this->now(),
        ));
        if ($batchId <= 0) { throw new \RuntimeException('Unable to start employee import batch.'); }
        $profile = new EmployeeProfileService();
        $created = 0;
        $failed = 0;
        foreach ($preview['rows'] as &$row) {
            if ($row['errors']) { $row['result'] = 'skipped'; continue; }
            $result = $profile->createEmployee($brandId, $row['data'], $actorId,
                array('require_verified_identity' => false, 'workflow' => 'bulk_import'));
            if (!empty($result['success']) && !empty($result['created'])) {
                $row['result'] = 'created';
                $row['employee_id'] = (int) $result['employee_id'];
                $created++;
            } else {
                $row['result'] = 'failed';
                $row['errors'][] = (string) ($result['message'] ?? 'Unable to create employee.');
                $failed++;
            }
        }
        unset($row);
        $preview['batch_id'] = $batchId;
        $preview['created_rows'] = $created;
        $preview['failed_rows'] = $failed;
        $preview['status'] = $created > 0 && ($failed > 0 || $preview['error_rows'] > 0)
            ? 'partial' : (($failed > 0 || $preview['error_rows'] > 0) ? 'failed' : 'completed');
        $ok = $this->updateRows('hrms_employee_import_batches', array(
            'created_rows' => $created, 'failed_rows' => $failed,
            'status' => $preview['status'],
            'result_json' => json_encode($preview['rows']),
            'completed_at' => $this->now(),
        ), array('id' => $batchId, 'brand_id' => $brandId));
        if (!$ok) { throw new \RuntimeException('Import completed but its history could not be saved. Contact an administrator with batch #' . $batchId . '.'); }
        return $preview;
    }

    public function history($brandId): array
    {
        $exists = $this->fetchOne("SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_employee_import_batches'");
        if (empty($exists['total'])) { return array(); }
        return $this->fetchAll('SELECT id,original_filename,total_rows,ready_rows,warning_rows,error_rows,
            created_rows,failed_rows,status,created_at,completed_at FROM hrms_employee_import_batches
            WHERE brand_id=? ORDER BY id DESC LIMIT 20', array($brandId));
    }

    public function batch($brandId, int $batchId): array
    {
        $row = $this->fetchOne('SELECT * FROM hrms_employee_import_batches WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $batchId));
        if ($row) { $row['rows'] = json_decode((string) ($row['result_json'] ?? '[]'), true) ?: array(); unset($row['result_json']); }
        return $row;
    }

    public function exportRows($brandId, array $filters, int $departmentScopeId = 0): array
    {
        $authorized = array();
        foreach ((array) ($filters['authorized_branch_ids'] ?? array()) as $id) {
            $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
            if ($normalized !== '') {
                $authorized[] = $normalized;
            }
        }
        $all = (new HRMSEmployeeDirectoryModel())->getDirectoryPageData($brandId, array(
            'authorized_branch_ids' => $authorized,
        ));
        $rows = array();
        $selected = array();
        foreach ((array) ($filters['selected'] ?? array()) as $id) {
            if ((int) $id > 0) { $selected[(int) $id] = true; }
        }
        foreach ($all['employees'] as $employee) {
            if ($departmentScopeId > 0 && (int) $employee['department_id'] !== $departmentScopeId) { continue; }
            if ($selected && !isset($selected[(int) $employee['employee_id']])) { continue; }
            if (!empty($filters['active_only']) && (string) $employee['status'] !== 'active') { continue; }
            $branchFilter = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id'] ?? '');
            if ($branchFilter !== '') {
                $assigned = isset($employee['assigned_branch_ids']) && is_array($employee['assigned_branch_ids'])
                    ? $employee['assigned_branch_ids']
                    : array(\App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? ''));
                $matched = false;
                foreach ($assigned as $assignedBranch) {
                    if (\App\Services\HRMS\Authorization\FactorBranchId::normalize($assignedBranch) === $branchFilter) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    continue;
                }
            }
            foreach (array('department_id','designation_id','employment_type','status') as $key) {
                if (isset($filters[$key]) && (string) $filters[$key] !== ''
                    && (string) ($employee[$key] ?? '') !== (string) $filters[$key]) { continue 2; }
            }
            $search = strtolower(trim((string) ($filters['search'] ?? '')));
            if ($search !== '' && strpos(strtolower(implode(' ', array(
                $employee['display_name'], $employee['employee_code'], $employee['department_name'],
                $employee['designation_name'], $employee['work_email']
            ))), $search) === false) { continue; }
            $rows[] = $employee;
        }
        return $this->appendFactorOrganizationColumns($brandId, $rows);
    }

    /**
     * Directory export table. Brand ID and Branch ID are the final columns.
     *
     * @return array{headers:array<int,string>,rows:array<int,array<int,string>>,unmapped:array<int,array<string,mixed>>}
     */
    public function exportFile($brandId, array $filters, int $departmentScopeId = 0, bool $includeContact = false): array
    {
        $employees = $this->exportRows($brandId, $filters, $departmentScopeId);
        $headers = array('employee_code','name','employment_status','employment_type','branch',
            'department','designation','joining_date','identity_status','hrms_access');
        if ($includeContact) {
            $headers[] = 'work_email';
            $headers[] = 'mobile';
        }
        $headers[] = 'Brand ID';
        $headers[] = 'Branch ID';
        $rows = array();
        foreach ($employees as $employee) {
            $row = array(
                (string) ($employee['employee_code'] ?? ''),
                (string) ($employee['display_name'] ?? ''),
                (string) ($employee['status'] ?? ''),
                (string) ($employee['employment_type'] ?? ''),
                (string) ($employee['branch_name'] ?? ''),
                (string) ($employee['department_name'] ?? ''),
                (string) ($employee['designation_name'] ?? ''),
                (string) ($employee['joining_date'] ?? ''),
                (string) ($employee['identity_status'] ?? ''),
                (string) ($employee['hrms_access_status'] ?? ''),
            );
            if ($includeContact) {
                $row[] = (string) ($employee['work_email'] ?? '');
                $row[] = (string) ($employee['mobile'] ?? '');
            }
            $row[] = (string) ($employee['factor_company_id'] ?? '');
            $row[] = (string) ($employee['factor_branch_id'] ?? '');
            $rows[] = $row;
        }
        return array(
            'headers' => $headers,
            'rows' => $rows,
            'unmapped' => $this->unmappedFactorBranches(),
        );
    }

    /**
     * Employees whose work location has no valid Factor branch.
     *
     * @return array<int, array<string, mixed>>
     */
    public function unmappedFactorBranches(): array
    {
        return $this->unmappedFactorBranches;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function appendFactorOrganizationColumns($brandId, array $rows): array
    {
        $this->unmappedFactorBranches = array();
        $canonicalBrandId = \App\Services\HRMS\Authorization\CanonicalBrandId::code($brandId);
        foreach ($rows as $index => $employee) {
            $factorBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '');
            $rows[$index]['factor_company_id'] = $canonicalBrandId;
            $rows[$index]['factor_branch_id'] = $factorBranchId;
            if ($factorBranchId === '') {
                $this->unmappedFactorBranches[] = array(
                    'employee_id' => (int) ($employee['employee_id'] ?? 0),
                    'employee_code' => (string) ($employee['employee_code'] ?? ''),
                    'location_id' => 0,
                );
            }
        }
        return $rows;
    }

    /**
     * Application Brand ID from Factor. The numeric brands.id key is not returned.
     */
    private function canonicalFactorBrandCode($brandId): string
    {
        return \App\Services\HRMS\Authorization\CanonicalBrandId::code($brandId);
    }

    /**
     * @return array<int, string>
     */
    private function factorBranchesByLocation($brandId): array
    {
        $column = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches' AND COLUMN_NAME = 'factor_branch_id'"
        );
        if (empty($column['total'])) {
            return array();
        }
        $locations = $this->fetchAll(
            'SELECT id, id AS factor_branch_id FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches WHERE brand_id = ?',
            array($brandId)
        );
        $map = array();
        foreach ($locations as $location) {
            $locationId = (int) ($location['id'] ?? 0);
            if ($locationId <= 0) {
                continue;
            }
            $map[$locationId] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($location['factor_branch_id'] ?? '');
        }
        return $map;
    }

    private function readRows(string $path, string $filename): array
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, array('csv', 'xlsx'), true)) {
            throw new \InvalidArgumentException('Upload a .csv or .xlsx employee import file.');
        }
        if (!is_file($path) || !is_readable($path) || filesize($path) > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Import file is missing or exceeds 5 MB.');
        }
        if ($ext === 'xlsx' && !class_exists('ZipArchive') && !class_exists('PharData')) {
            throw new \RuntimeException('XLSX ZIP support is unavailable on this server.');
        }
        if ($ext === 'csv') {
            $reader = array();
            $stream = fopen($path, 'r');
            if (!$stream) { throw new \InvalidArgumentException('Unable to read CSV file.'); }
            while (($cells = fgetcsv($stream)) !== false) {
                $reader[] = $cells;
                if (count($reader) > 5001) { fclose($stream); throw new \InvalidArgumentException('Import limit is 5,000 employees per file.'); }
            }
            fclose($stream);
        } elseif (class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) { throw new \InvalidArgumentException('Invalid XLSX file.'); }
            $uncompressed = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $uncompressed += (int) ($stat['size'] ?? 0);
                if ($uncompressed > 25 * 1024 * 1024) { $zip->close(); throw new \InvalidArgumentException('XLSX contents exceed the 25 MB safety limit.'); }
            }
            $zip->close();
            require_once APPPATH . 'ThirdParty/php-excel-reader/SpreadsheetReader_XLSX.php';
            $reader = new \SpreadsheetReader_XLSX($path);
        } else {
            $reader = $this->readXlsxWithPhar($path);
        }
        $header = null;
        $rows = array();
        foreach ($reader as $cells) {
            if ($header === null) {
                $header = array_map(function ($cell) {
                    $cell = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell);
                    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $cell), '_'));
                }, (array) $cells);
                if (count($header) !== count(array_unique($header))) {
                    throw new \InvalidArgumentException('Import headers must be unique.');
                }
                foreach ($header as $key) {
                    if ($key !== '' && !in_array($key, self::HEADERS, true)) {
                        throw new \InvalidArgumentException('Unsupported import column: ' . $key);
                    }
                }
                foreach (array('employee_code','first_name','joining_date','branch','department','designation') as $key) {
                    if (!in_array($key, $header, true)) { throw new \InvalidArgumentException('Missing import column: ' . $key); }
                }
                continue;
            }
            if (count($rows) >= 5000) { throw new \InvalidArgumentException('Import limit is 5,000 employees per file.'); }
            $values = array();
            foreach ($header as $index => $key) { if ($key !== '') { $values[$key] = trim((string) ($cells[$index] ?? '')); } }
            if (implode('', $values) !== '') { $rows[] = $values; }
        }
        if (!$rows) { throw new \InvalidArgumentException('The import file contains no employee rows.'); }
        return $rows;
    }

    /** ZIP extension fallback for hosts that expose Phar ZIP but not ZipArchive. */
    private function readXlsxWithPhar(string $path): array
    {
        try { $archive = new \PharData($path, 0, null, \Phar::ZIP); }
        catch (\Throwable $e) { throw new \InvalidArgumentException('Invalid XLSX file.'); }
        $workbook = $this->pharXml($archive, 'xl/workbook.xml');
        $book = simplexml_load_string($workbook, 'SimpleXMLElement', LIBXML_NONET);
        if (!$book || !isset($book->sheets->sheet[0])) { throw new \InvalidArgumentException('XLSX workbook has no sheet.'); }
        $sheet = $book->sheets->sheet[0];
        $relationAttributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $relationId = (string) ($relationAttributes['id'] ?? '');
        $sheetPath = 'xl/worksheets/sheet1.xml';
        if (isset($archive['xl/_rels/workbook.xml.rels'])) {
            $rels = simplexml_load_string($this->pharXml($archive, 'xl/_rels/workbook.xml.rels'),
                'SimpleXMLElement', LIBXML_NONET);
            if ($rels) {
                foreach ($rels->Relationship as $relation) {
                    if ((string) $relation['Id'] === $relationId) {
                        $target = ltrim((string) $relation['Target'], '/');
                        $sheetPath = strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
                        break;
                    }
                }
            }
        }
        if (!preg_match('~^xl/worksheets/[A-Za-z0-9_-]+\.xml$~', $sheetPath)) {
            throw new \InvalidArgumentException('Unsupported XLSX sheet path.');
        }
        $shared = array();
        if (isset($archive['xl/sharedStrings.xml'])) {
            $strings = simplexml_load_string($this->pharXml($archive, 'xl/sharedStrings.xml'),
                'SimpleXMLElement', LIBXML_NONET);
            if ($strings) {
                foreach ($strings->si as $item) {
                    $value = (string) ($item->t ?? '');
                    foreach ($item->r as $part) { $value .= (string) ($part->t ?? ''); }
                    $shared[] = $value;
                }
            }
        }
        $worksheet = simplexml_load_string($this->pharXml($archive, $sheetPath),
            'SimpleXMLElement', LIBXML_NONET);
        if (!$worksheet || !isset($worksheet->sheetData)) { throw new \InvalidArgumentException('XLSX worksheet is invalid.'); }
        $rows = array();
        foreach ($worksheet->sheetData->row as $row) {
            if (count($rows) > 5000) { throw new \InvalidArgumentException('Import limit is 5,000 employees per file.'); }
            $values = array();
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                if (!preg_match('/^([A-Z]{1,3})[0-9]+$/i', $ref, $match)) { continue; }
                $column = 0;
                foreach (str_split(strtoupper($match[1])) as $letter) { $column = $column * 26 + ord($letter) - 64; }
                $column--;
                if ($column < 0 || $column > 100) { continue; }
                $type = (string) $cell['t'];
                $value = $type === 'inlineStr' ? (string) ($cell->is->t ?? '') : (string) ($cell->v ?? '');
                if ($type === 's') { $value = (string) ($shared[(int) $value] ?? ''); }
                $values[$column] = $value;
            }
            if ($values) {
                ksort($values);
                $max = max(array_keys($values));
                $rows[] = array_replace(array_fill(0, $max + 1, ''), $values);
            }
        }
        return $rows;
    }

    private function pharXml(\PharData $archive, string $name): string
    {
        if (!isset($archive[$name])) { throw new \InvalidArgumentException('XLSX is missing ' . $name . '.'); }
        $entry = $archive[$name];
        if ($entry->getSize() > 12 * 1024 * 1024) { throw new \InvalidArgumentException('XLSX XML exceeds the safety limit.'); }
        $content = $entry->getContent();
        if ($content === false) { throw new \InvalidArgumentException('Unable to read XLSX content.'); }
        return $content;
    }

    private function organization($brandId): array
    {
        return array(
            'branch' => $this->fetchAll("SELECT id,branch_code code,branch_name name FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND status='active'", array($brandId)),
            'department' => $this->fetchAll("SELECT id,branch_id,department_code code,department_name name FROM hrms_departments WHERE brand_id=? AND status='active'", array($brandId)),
            'designation' => $this->fetchAll("SELECT id,department_id,designation_code code,designation_name name FROM hrms_designations WHERE brand_id=? AND status='active'", array($brandId)),
        );
    }

    private function resolve(string $value, array $rows, string $parentKey = '', int $parentId = 0): int
    {
        $value = strtolower(trim($value));
        $match = 0;
        foreach ($rows as $row) {
            if ($parentKey !== '' && (int) ($row[$parentKey] ?? 0) > 0
                && (int) $row[$parentKey] !== $parentId) { continue; }
            if ($value !== '' && ($value === strtolower(trim((string) ($row['code'] ?? '')))
                || $value === strtolower(trim((string) ($row['name'] ?? ''))))) {
                if ($match > 0) { return 0; }
                $match = (int) $row['id'];
            }
        }
        return $match;
    }

    private function validateRow(array $row, int $number, array $org, array $codes, array &$seen): array
    {
        $issues = array();
        $warnings = array();
        $code = trim((string) ($row['employee_code'] ?? ''));
        $codeKey = strtolower($code);
        if ($code === '') { $issues[] = 'Employee code is required.'; }
        elseif (strlen($code) > 50) { $issues[] = 'Employee code exceeds 50 characters.'; }
        elseif (isset($codes[$codeKey]) || isset($seen[$codeKey])) { $issues[] = 'Duplicate employee code.'; }
        $seen[$codeKey] = true;
        if (trim((string) ($row['first_name'] ?? '')) === '') { $issues[] = 'First name is required.'; }
        if (strlen((string) ($row['first_name'] ?? '')) > 100 || strlen((string) ($row['last_name'] ?? '')) > 100) {
            $issues[] = 'Employee name is too long.';
        }
        $date = (string) ($row['joining_date'] ?? '');
        if (ctype_digit($date) && (int) $date >= 20000 && (int) $date <= 90000) {
            $date = gmdate('Y-m-d', ((int) $date - 25569) * 86400);
        }
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) { $issues[] = 'Joining date must be YYYY-MM-DD.'; }
        $type = strtolower((string) ($row['employment_type'] ?? 'full_time')) ?: 'full_time';
        if (!in_array($type, array('full_time','part_time','contract','intern','consultant'), true)) { $issues[] = 'Invalid employment type.'; }
        $status = strtolower((string) ($row['status'] ?? 'active')) ?: 'active';
        if (!in_array($status, array('active','inactive'), true)) { $issues[] = 'Status must be active or inactive.'; }
        $branch = $this->resolve((string) ($row['branch'] ?? ''), $org['branch']);
        if (!$branch) { $issues[] = 'Unknown or ambiguous branch.'; }
        $department = $this->resolve((string) ($row['department'] ?? ''), $org['department'], 'branch_id', $branch);
        if (!$department) { $issues[] = 'Unknown or ambiguous department for branch.'; }
        $designation = $this->resolve((string) ($row['designation'] ?? ''), $org['designation'], 'department_id', $department);
        if (!$designation) { $issues[] = 'Unknown or ambiguous designation for department.'; }
        $email = trim((string) ($row['work_email'] ?? ''));
        if ($email === '') { $warnings[] = 'No work email (offline employee is valid).'; }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $issues[] = 'Invalid work email.'; }
        elseif (strlen($email) > 150) { $issues[] = 'Work email exceeds 150 characters.'; }
        if (trim((string) ($row['mobile'] ?? '')) === '') { $warnings[] = 'No mobile (offline employee is valid).'; }
        elseif (strlen((string) $row['mobile']) > 30) { $issues[] = 'Mobile exceeds 30 characters.'; }
        $data = array(
            'employee_code' => $code, 'first_name' => trim((string) ($row['first_name'] ?? '')),
            'last_name' => trim((string) ($row['last_name'] ?? '')),
            'work_email' => $email, 'mobile' => trim((string) ($row['mobile'] ?? '')),
            'joining_date' => $date, 'employment_type' => $type, 'status' => $status,
            'branch_id' => $branch, 'department_id' => $department, 'designation_id' => $designation,
            'can_login' => 0, 'verify_factor_identity' => 0,
        );
        return array('row' => $number, 'employee_code' => $code,
            'errors' => $issues, 'warnings' => $warnings, 'data' => $data);
    }
}

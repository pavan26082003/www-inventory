<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/import_employee_mapping.php';
require_once __DIR__ . '/import_columns.php';

header('Content-Type: application/json; charset=utf-8');
requireOwner();

const EMPLOYEE_IMPORT_MODE = 'employee_code_upsert_flat_brand_branch_v5';
const EMPLOYEE_IMPORT_MAX_FILE_BYTES = 10485760; // 10 MB
const EMPLOYEE_IMPORT_MAX_ROWS = 10000;

function importResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normalizeHeader(string $value): string
{
    $value = preg_replace('/^\\xEF\\xBB\\xBF/', '', $value);
    $value = trim(strtolower($value));
    $value = preg_replace('/[^a-z0-9]+/', '_', $value);
    return trim($value, '_');
}

function mbSafePreview(string $value): string
{
    return strlen($value) > 180 ? substr($value, 0, 180) . '…' : $value;
}

function normalizeValue($value): string
{
    if ($value === null) {
        return '';
    }
    if (is_array($value)) {
        return '';
    }
    return trim((string)$value);
}

function parseCsvFile(string $path): array
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException('Unable to open the uploaded CSV file.');
    }

    $headers = fgetcsv($handle, EMPLOYEE_IMPORT_MAX_FILE_BYTES + 1, ',', '"', '');
    if ($headers === false) {
        fclose($handle);
        throw new InvalidArgumentException('The CSV file is empty.');
    }

    $rows = [];
    $line = 1;
    while (($values = fgetcsv($handle, EMPLOYEE_IMPORT_MAX_FILE_BYTES + 1, ',', '"', '')) !== false) {
        $line++;
        if (count($values) === 1 && trim((string)$values[0]) === '') {
            continue;
        }
        $row = [];
        foreach ($headers as $index => $header) {
            $key = normalizeHeader((string)$header);
            if ($key !== '') {
                $row[$key] = normalizeValue($values[$index] ?? '');
            }
        }
        $row['_source_row'] = $line;
        $rows[] = $row;
        if (count($rows) > EMPLOYEE_IMPORT_MAX_ROWS) {
            fclose($handle);
            throw new InvalidArgumentException('The uploaded file exceeds the maximum of ' . EMPLOYEE_IMPORT_MAX_ROWS . ' data rows.');
        }
    }
    fclose($handle);

    return $rows;
}

class SimpleXlsxZipReader
{
    private $bytes;
    private $entries = [];

    public function __construct(string $path)
    {
        $this->bytes = file_get_contents($path);
        if ($this->bytes === false) {
            throw new RuntimeException('Unable to read the Excel file.');
        }
        $this->index();
    }

    private function index(): void
    {
        $pos = strrpos($this->bytes, "PK\x05\x06");
        if ($pos === false) {
            throw new InvalidArgumentException('The uploaded file is not a valid .xlsx workbook.');
        }
        $eocd = substr($this->bytes, $pos + 4, 18);
        if (strlen($eocd) < 18) {
            throw new InvalidArgumentException('The Excel workbook is incomplete.');
        }
        $info = unpack('vdisk/vcd_disk/ventries_disk/ventries/Vcd_size/Vcd_offset/vcomment_len', $eocd);
        $offset = (int)$info['cd_offset'];
        $count = (int)$info['entries'];
        for ($i = 0; $i < $count; $i++) {
            if (substr($this->bytes, $offset, 4) !== "PK\x01\x02") {
                throw new InvalidArgumentException('The Excel workbook has an invalid central directory.');
            }
            $entry = unpack(
                'vver_made/vver_needed/vflags/vmethod/vtime/vdate/Vcrc/Vcomp/Vuncomp/vname_len/vextra_len/vcomment_len/vdisk_start/vinternal/Vexternal/Vlocal_offset',
                substr($this->bytes, $offset + 4, 42)
            );
            $name = substr($this->bytes, $offset + 46, (int)$entry['name_len']);
            $this->entries[$name] = [
                'method' => (int)$entry['method'],
                'compressed' => (int)$entry['comp'],
                'uncompressed' => (int)$entry['uncomp'],
                'local_offset' => (int)$entry['local_offset'],
            ];
            $offset += 46 + (int)$entry['name_len'] + (int)$entry['extra_len'] + (int)$entry['comment_len'];
        }
    }

    public function has(string $name): bool
    {
        return isset($this->entries[$name]);
    }

    public function get(string $name): string
    {
        if (!isset($this->entries[$name])) {
            throw new RuntimeException('Missing Excel workbook entry: ' . $name);
        }
        $entry = $this->entries[$name];
        $localOffset = $entry['local_offset'];
        if (substr($this->bytes, $localOffset, 4) !== "PK\x03\x04") {
            throw new InvalidArgumentException('Invalid local ZIP header for: ' . $name);
        }
        $local = unpack('vver/vflags/vmethod/vtime/vdate/Vcrc/Vcomp/Vuncomp/vname_len/vextra_len', substr($this->bytes, $localOffset + 4, 26));
        $dataOffset = $localOffset + 30 + (int)$local['name_len'] + (int)$local['extra_len'];
        $compressed = substr($this->bytes, $dataOffset, $entry['compressed']);
        if ($entry['method'] === 0) {
            $data = $compressed;
        } elseif ($entry['method'] === 8) {
            $data = gzinflate($compressed);
            if ($data === false) {
                throw new RuntimeException('Unable to decompress Excel workbook entry: ' . $name);
            }
        } else {
            throw new RuntimeException('Unsupported Excel compression method for: ' . $name);
        }
        return $data;
    }
}

function decodeXmlText(string $text): string
{
    return html_entity_decode($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsxSharedStrings(SimpleXlsxZipReader $zip): array
{
    if (!$zip->has('xl/sharedStrings.xml')) {
        return [];
    }
    $xml = $zip->get('xl/sharedStrings.xml');
    $strings = [];
    if (!preg_match_all('/<si\b[^>]*>(.*?)<\/si>/is', $xml, $matches)) {
        return $strings;
    }
    foreach ($matches[1] as $itemXml) {
        $value = '';
        if (preg_match_all('/<t\b[^>]*>(.*?)<\/t>/is', $itemXml, $texts)) {
            foreach ($texts[1] as $text) {
                $value .= decodeXmlText($text);
            }
        }
        $strings[] = $value;
    }
    return $strings;
}

function xlsxCellValueFromXml(string $cellXml, string $type, array $sharedStrings): string
{
    $raw = '';
    if (preg_match('/<v\b[^>]*>(.*?)<\/v>/is', $cellXml, $m)) {
        $raw = trim(decodeXmlText($m[1]));
    } elseif (preg_match('/<t\b[^>]*>(.*?)<\/t>/is', $cellXml, $m)) {
        $raw = trim(decodeXmlText($m[1]));
    }

    if ($type === 's') {
        $index = (int)$raw;
        return isset($sharedStrings[$index]) ? $sharedStrings[$index] : '';
    }
    if ($type === 'b') {
        return $raw === '1' ? '1' : '0';
    }
    return $raw;
}

function parseXlsxFile(string $path): array
{
    $zip = new SimpleXlsxZipReader($path);
    $sharedStrings = xlsxSharedStrings($zip);
    $sheetPath = 'xl/worksheets/sheet1.xml';

    if ($zip->has('xl/workbook.xml') && $zip->has('xl/_rels/workbook.xml.rels')) {
        $workbook = $zip->get('xl/workbook.xml');
        $rels = $zip->get('xl/_rels/workbook.xml.rels');
        $rid = '';
        if (preg_match('/<sheet\b[^>]*\br:id=["\']([^"\']+)["\']/i', $workbook, $m)) {
            $rid = $m[1];
        }
        if ($rid !== '' && preg_match('/<Relationship\b[^>]*\bId=["\']' . preg_quote($rid, '/') . '["\'][^>]*\bTarget=["\']([^"\']+)["\']/i', $rels, $m)) {
            $target = str_replace('\\', '/', $m[1]);
            if (strpos($target, 'xl/') === 0) {
                $sheetPath = $target;
            } else {
                $sheetPath = 'xl/' . ltrim($target, '/');
            }
        }
    }

    if (!$zip->has($sheetPath)) {
        throw new InvalidArgumentException('The Excel workbook does not contain a readable worksheet.');
    }
    $xml = $zip->get($sheetPath);
    $rawRows = [];
    if (preg_match_all('/<row\b[^>]*>(.*?)<\/row>/is', $xml, $rowMatches)) {
        foreach ($rowMatches[1] as $rowXml) {
            $cells = [];
            if (preg_match_all('/<c\b([^>]*)>(.*?)<\/c>/is', $rowXml, $cellMatches, PREG_SET_ORDER)) {
                foreach ($cellMatches as $cellMatch) {
                    $attrs = $cellMatch[1];
                    $cellBody = $cellMatch[2];
                    $ref = '';
                    $type = '';
                    if (preg_match('/\br=["\']([^"\']+)["\']/i', $attrs, $m)) {
                        $ref = $m[1];
                    }
                    if (preg_match('/\bt=["\']([^"\']+)["\']/i', $attrs, $m)) {
                        $type = $m[1];
                    }
                    $column = '';
                    if ($ref !== '' && preg_match('/^([A-Z]+)/i', $ref, $m)) {
                        $column = strtoupper($m[1]);
                    }
                    if ($column === '') {
                        $column = chr(ord('A') + count($cells));
                    }
                    $cells[$column] = xlsxCellValueFromXml($cellBody, $type, $sharedStrings);
                }
            }
            $rawRows[] = $cells;
            if (count($rawRows) > EMPLOYEE_IMPORT_MAX_ROWS + 1) {
                throw new InvalidArgumentException('The uploaded file exceeds the maximum of ' . EMPLOYEE_IMPORT_MAX_ROWS . ' data rows.');
            }
        }
    }

    if (!$rawRows) {
        throw new InvalidArgumentException('The Excel file is empty.');
    }
    $headerRow = array_shift($rawRows);
    $headerMap = [];
    foreach ($headerRow as $col => $header) {
        $headerMap[$col] = normalizeHeader($header);
    }

    $rows = [];
    $sourceLine = 1;
    foreach ($rawRows as $rawRow) {
        $sourceLine++;
        $row = [];
        foreach ($headerMap as $col => $header) {
            if ($header === '') continue;
            $row[$header] = normalizeValue(isset($rawRow[$col]) ? $rawRow[$col] : '');
        }
        if (count(array_filter($row, function ($v) { return $v !== ''; })) === 0) continue;
        $row['_source_row'] = $sourceLine;
        $rows[] = $row;
    }
    return $rows;
}

function firstValue(array $row, array $keys, $default = '')
{
    foreach ($keys as $key) {
        $normalized = normalizeHeader($key);
        if (array_key_exists($normalized, $row) && trim((string)$row[$normalized]) !== '') {
            return $row[$normalized];
        }
    }
    return $default;
}

function normalizeDateValue(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    $formats = ['Y-m-d', 'd-m-Y', 'd/m/Y', 'm/d/Y', 'Y/m/d'];
    foreach ($formats as $format) {
        $date = DateTime::createFromFormat('!' . $format, $value);
        if ($date !== false && $date->format($format) === $value) {
            return $date->format('Y-m-d');
        }
    }

    throw new InvalidArgumentException('joined_at must use YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY, or MM/DD/YYYY.');
}

/**
 * employee_code is the sole update key for bulk import. First use the indexed
 * lookup, then handle legacy records with extra whitespace or mixed case.
 * Never merge by email or eFactor ID, which might belong to another person.
 */
function existingByEmployeeCode(mysqli $conn, string $employeeCode): ?array
{
    $columns = 'id, employee_code, identity_source, external_user_id, name, email, phone, brand, branch, brand_id, branch_id, user_type, status';
    $stmt = $conn->prepare("SELECT $columns FROM users WHERE employee_code=? LIMIT 1 FOR UPDATE");
    $stmt->bind_param('s', $employeeCode);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    if ($row !== null) {
        return $row;
    }

    // Fallback is needed only for old employee codes saved with surrounding
    // whitespace / different casing on a case-sensitive database collation.
    $stmt = $conn->prepare("SELECT $columns FROM users WHERE UPPER(TRIM(employee_code))=? ORDER BY id LIMIT 2 FOR UPDATE");
    $stmt->bind_param('s', $employeeCode);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (count($matches) > 1) {
        throw new InvalidArgumentException('More than one existing user has this employee code after normalization. Resolve duplicate codes before importing.');
    }
    return $matches[0] ?? null;
}

function existingByEfactor(mysqli $conn, string $efactorId): ?array
{
    if ($efactorId === '') {
        return null;
    }
    $stmt = $conn->prepare(
        "SELECT id, employee_code, identity_source, external_user_id, name, email, phone, brand, branch, brand_id, branch_id, user_type, status
         FROM users WHERE identity_source='attendance_system' AND external_user_id=? LIMIT 1 FOR UPDATE"
    );
    $stmt->bind_param('s', $efactorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

/** Brand and branch values are no longer foreign keys. IDs may be text or numbers. */
function normalizeBrandValue(string $value, string $label): string
{
    $value = trim($value);
    if ($value === '' || strlen($value) > 180 || preg_match('/[\x00-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException($label . ' must be present and at most 180 bytes with no control characters.');
    }
    return $value;
}

/** Reuse existing text IDs from users without any brands/branches master. */
function findExistingBrandId(mysqli $conn, string $name): ?string
{
    $stmt = $conn->prepare("SELECT DISTINCT brand_id FROM users WHERE brand=? AND brand_id IS NOT NULL AND brand_id<>'' LIMIT 2");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (count($rows) > 1) {
        throw new InvalidArgumentException('This brand has conflicting IDs among existing employees. Map its Brand ID explicitly.');
    }
    return $rows ? (string)$rows[0]['brand_id'] : null;
}

function findExistingBranchId(mysqli $conn, string $brandId, string $branch): ?string
{
    $stmt = $conn->prepare("SELECT DISTINCT branch_id FROM users WHERE brand_id=? AND branch=? AND branch_id IS NOT NULL AND branch_id<>'' LIMIT 2");
    $stmt->bind_param('ss', $brandId, $branch);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (count($rows) > 1) {
        throw new InvalidArgumentException('This branch has conflicting IDs within the selected brand. Map its Branch ID explicitly.');
    }
    return $rows ? (string)$rows[0]['branch_id'] : null;
}

function importEmployeeRows(array $rows): array
{
    $conn = getDBConnection();
    $fallbackBrand = trim((string)($_POST['import_brand'] ?? ''));
    $fallbackBranch = trim((string)($_POST['import_branch'] ?? ''));
    if ($fallbackBrand !== '') normalizeMasterName($fallbackBrand, 'Import brand');
    if ($fallbackBranch !== '') normalizeMasterName($fallbackBranch, 'Import branch');
    $column = $conn->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch_assoc();
    if (!$column) throw new RuntimeException('Database users.email column was not found.');
    $emailAllowsNull = strtoupper((string)$column['Null']) === 'YES';
    // MySQL must allow duplicate emails too. Prior versions of database.sql
    // defined uq_users_email as UNIQUE, which would still block INSERT/UPDATE.
    // SHOW INDEX reads the current table metadata without information_schema.
    $emailIndexes = $conn->query("SHOW INDEX FROM users WHERE Column_name = 'email'");
    while ($index = $emailIndexes->fetch_assoc()) {
        if ((int)$index['Non_unique'] === 0) {
            $keyName = (string)$index['Key_name'];
            throw new RuntimeException('Email has a UNIQUE database index (' . $keyName . '). Run the bundled 20261021_users_email_duplicates_allowed.sql migration before importing employees with existing emails.');
        }
    }
    $emailIndexes->free();
    // The schema migration must be applied before importing employment types.
    $employmentColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'employement_type'")->fetch_assoc();
    if (!$employmentColumn) {
        throw new RuntimeException('Missing users.employement_type column. Apply the bundled 20261021_employee_employement_type.sql migration before importing.');
    }
    // Existing employees can be updated without clearing a previously stored
    // email, even on older installations where users.email is still NOT NULL.
    // Only new employees with a blank email need the email-nullable migration.

    $imported = [];
    $updated = [];
    $skipped = [];
    $invalid = [];
    // Process each employee code only once per uploaded file. Database matches
    // are updated; duplicate codes *within the file* are reported separately.
    $processedCodes = [];
    $createdBranches = [];
    $createdBrands = [];
    $missingEmailCount = 0;
    $phoneReviewCount = 0;

    foreach ($rows as $row) {
        $sourceRow = (int)($row['_source_row'] ?? 0);
        $employeeCode = strtoupper(trim((string)firstValue($row, ['employee_code', 'employee code', 'code'])));
        $name = trim((string) firstValue($row, ['name', 'full_name', 'full name']));
        $email = trim((string) firstValue($row, ['email', 'work_email', 'work email', 'email_address', 'email address']));
        $emailMissing = $email === '';
        $emailValue = $emailMissing ? null : $email;
        $efactorId = trim((string) firstValue($row, ['efactor_id', 'efactor id', 'external_user_id', 'external user id']));
        $phone = trim((string) firstValue($row, ['phone', 'mobile', 'mobile_number', 'mobile number']));
        $phoneDigits = preg_replace('/[\s()+.\-]/', '', $phone);
        $phoneNeedsReview = $phone !== '' && !ctype_digit($phoneDigits);
        $externalEmail = trim((string) firstValue($row, ['external_email', 'external email']));
        $department = trim((string) firstValue($row, ['department']));
        $designation = trim((string) firstValue($row, ['designation']));
        // The mapped Full Name is the source of truth for both names.
        // Never preserve an outdated display_name or import a different one.
        $displayName = $name;
        $firstName = trim((string) firstValue($row, ['first_name', 'first name']));
        $lastName = trim((string) firstValue($row, ['last_name', 'last name']));
        // This API exclusively imports employee identities, never login accounts.
        // users.user_type is deliberately omitted from INSERT to use its DB default.
        $userType = 'employee';
        $employementType = trim((string) firstValue($row, ['employement_type']));
        $statusRaw = trim((string) firstValue($row, ['status']));
        $status = importEmploymentStatus($statusRaw);
        $statusForUpdate = $statusRaw !== '' ? $status : '';
        $password = (string) firstValue($row, ['password', 'user_password', 'user password']);
        $brandIdValue = trim((string) firstValue($row, ['brand_id', 'brand id']));
        $brandName = trim((string) firstValue($row, ['brand', 'brand_name', 'brand name', 'company_brand']));
        if ($brandName === '' && $brandIdValue === '') { $brandName = $fallbackBrand; }

        $branchIdValue = trim((string) firstValue($row, ['branch_id', 'branch id']));

        $branchName = trim((string) firstValue($row, ['branch', 'branch_name', 'branch name']));
        if ($branchName === '' && $branchIdValue === '') { $branchName = $fallbackBranch; }
        $profilePhotoPath = trim((string) firstValue($row, ['profile_photo_path', 'profile photo path']));
        $notes = importHrmsNotes($row, trim((string) firstValue($row, ['notes'])), $emailMissing);
        $joinedAtRaw = trim((string) firstValue($row, ['joined_at', 'joined at', 'join_date', 'join date', 'joining_date', 'joining date']));

        $detail = [
            'row_number' => $sourceRow,
            'employee_code' => $employeeCode,
            'name' => $name,
            'email' => $email,
            'email_missing' => $emailMissing,
            'source_brand' => $brandName !== '' ? $brandName : null,
            'source_branch' => $branchName !== '' ? $branchName : null,
            'efactor_id' => $efactorId !== '' ? $efactorId : null,
            'phone' => $phone !== '' ? $phone : null,
            'external_email' => $externalEmail !== '' ? $externalEmail : null,
            'department' => $department !== '' ? $department : null,
            'designation' => $designation !== '' ? $designation : null,
        ];

        if ($employeeCode === '' || $name === '') {
            $detail['reason'] = 'Employee Code and Name are required.';
            $invalid[] = $detail;
            continue;
        }
        if (strlen($employeeCode) > 80 || strlen($name) > 180 || strlen($email) > 180) {
            $detail['reason'] = 'Employee code, name or email exceeds the database field length.';
            $invalid[] = $detail;
            continue;
        }
        if (!$emailMissing && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $detail['reason'] = 'Invalid email address.';
            $invalid[] = $detail;
            continue;
        }
        if (($brandName === '' && $brandIdValue === '') || ($branchName === '' && $branchIdValue === '')) {
            $detail['reason'] = 'Brand and Branch are mandatory. Provide brand/branch names or IDs in the file or use the explicit import fallback fields for missing values.';
            $invalid[] = $detail;
            continue;
        }
        // IDs are free-form strings such as "BR-7", "00012", or "1".
        try {
            $brandName = normalizeBrandValue($brandName !== '' ? $brandName : $brandIdValue, 'Brand');
            $branchName = normalizeBrandValue($branchName !== '' ? $branchName : $branchIdValue, 'Branch');
            $brandId = normalizeBrandValue($brandIdValue !== '' ? $brandIdValue : $brandName, 'Brand ID');
            $branchId = normalizeBrandValue($branchIdValue !== '' ? $branchIdValue : $branchName, 'Branch ID');
        } catch (InvalidArgumentException $e) {
            $detail['reason'] = $e->getMessage(); $invalid[] = $detail; continue;
        }
        if ($efactorId !== '' && (!ctype_digit($efactorId) || strlen($efactorId) > 20 || preg_match('/^0+$/', $efactorId))) {
            $detail['reason'] = 'eFactor ID must be a positive numeric value up to 20 digits.';
            $invalid[] = $detail;
            continue;
        }
        if (strlen($employementType) > 80) {
            $detail['reason'] = 'Employment Type must be 80 characters or fewer.';
            $invalid[] = $detail;
            continue;
        }
        $allowedStatus = ['active','inactive','suspended','archived'];
        if (!in_array($status, $allowedStatus, true)) {
            $detail['reason'] = 'Invalid user status.';
            $invalid[] = $detail;
            continue;
        }
        // Employee imports have no login credentials, even if the CSV contains
        // a 'role', 'user_type', or password column.
        $password = null;

        try {
            $joinedAt = normalizeDateValue($joinedAtRaw);
        } catch (Throwable $e) {
            $detail['reason'] = $e->getMessage();
            $invalid[] = $detail;
            continue;
        }

        $codeKey = strtolower($employeeCode);
        // Duplicate rows inside the same upload have ambiguous precedence.
        // Never apply two updates for the same employee in one file.
        if (isset($processedCodes[$codeKey])) {
            $detail['reason'] = 'Employee code occurs more than once in this file. The first successfully processed row was used.';
            $skipped[] = $detail;
            continue;
        }

        try {
            $conn->begin_transaction();
            // Lock the target employee while reading it to avoid stale updates.
            // Only employee_code selects UPDATE vs INSERT. eFactor ID must still
            // respect its separate database identity constraint.
            $existingEmployee = existingByEmployeeCode($conn, $employeeCode);
            if ($existingEmployee && $existingEmployee['user_type'] !== 'employee') {
                throw new InvalidArgumentException('Employee Code is still assigned to a non-employee account. Apply the privileged employee-code migration before importing; login accounts must keep employee_code=NULL. No account was modified.');
            }
            // If the CSV supplies a name but no code, keep a matching employee's
            // existing identifier rather than silently replacing it with the label.
            // A changed brand/branch receives its mapped ID or the new label.
            if ($existingEmployee) {
                $sameBrand = strcasecmp($brandName, (string)($existingEmployee['brand'] ?? '')) === 0;
                $sameBranch = strcasecmp($branchName, (string)($existingEmployee['branch'] ?? '')) === 0;
                if ($brandIdValue === '' && $sameBrand && trim((string)($existingEmployee['brand_id'] ?? '')) !== '') {
                    $brandId = (string)$existingEmployee['brand_id'];
                }
                if ($branchIdValue === '' && $sameBrand && $sameBranch && trim((string)($existingEmployee['branch_id'] ?? '')) !== '') {
                    $branchId = (string)$existingEmployee['branch_id'];
                }
            }
            // Reuse stable IDs already recorded on users, including legacy numeric
            // values copied during migration. If ambiguous, require CSV IDs.
            if ($brandIdValue === '' && (!$existingEmployee || !$sameBrand)) {
                $brandId = findExistingBrandId($conn, $brandName) ?? $brandName;
            }
            if ($branchIdValue === '' && (!$existingEmployee || !$sameBrand || !$sameBranch)) {
                $branchId = findExistingBranchId($conn, $brandId, $branchName) ?? $branchName;
            }
            if ($existingEmployee && $efactorId !== '' && ($existingEmployee['identity_source'] ?? '') !== 'attendance_system') {
                throw new InvalidArgumentException('Cannot change eFactor ID on an employee managed by another identity source.');
            }
            // Email is optional and intentionally non-unique. Do not look up or
            // match employees by email; only employee_code selects UPDATE vs INSERT.
            $existingEfactor = $efactorId === '' ? null : existingByEfactor($conn, $efactorId);
            if ($existingEfactor && (!$existingEmployee || (int)$existingEfactor['id'] !== (int)$existingEmployee['id'])) {
                throw new InvalidArgumentException('eFactor ID is already assigned to a different user (' . $existingEfactor['employee_code'] . ').');
            }
            // No brands or branches tables: all identifiers and labels are stored directly.
            if ($existingEmployee) {
                // Do not change id, user_type, password, face template, created_at,
                // identity_source, or attendance history. Blank optional CSV
                // values preserve previous values rather than erasing them.
                $updateNotes = $notes;
                $existingId = (int)$existingEmployee['id'];
                $stmt = $conn->prepare(
                    "UPDATE users SET
                       name=?, display_name=?,
                       first_name=COALESCE(NULLIF(?, ''), first_name),
                       last_name=COALESCE(NULLIF(?, ''), last_name),
                       external_user_id=COALESCE(NULLIF(?, ''), external_user_id),
                       external_email=COALESCE(NULLIF(?, ''), external_email),
                       email=COALESCE(NULLIF(?, ''), email),
                       phone=COALESCE(NULLIF(?, ''), phone),
                       department=COALESCE(NULLIF(?, ''), department),
                       designation=COALESCE(NULLIF(?, ''), designation),
                       employement_type=COALESCE(NULLIF(?, ''), employement_type),
                       brand=?, branch=?, brand_id=?, branch_id=?,
                       status=COALESCE(NULLIF(?, ''), status),
                       profile_photo_path=COALESCE(NULLIF(?, ''), profile_photo_path),
                       joined_at=COALESCE(?, joined_at),
                       notes=CASE
                           WHEN ? = '' THEN notes
                           WHEN notes IS NULL OR notes = '' THEN ?
                           WHEN INSTR(notes, ?) > 0 THEN notes
                           ELSE CONCAT(notes, CHAR(10), ?)
                       END
                     WHERE id=? AND user_type='employee'"
                );
                $stmt->bind_param(
                    'sssssssssssssss' . 'sssssssi',
                    $name, $displayName, $firstName, $lastName,
                    $efactorId, $externalEmail, $email, $phone, $department,
                    $designation, $employementType, $brandName, $branchName, $brandId, $branchId,
                    $statusForUpdate, $profilePhotoPath, $joinedAt,
                    $updateNotes, $updateNotes, $updateNotes, $updateNotes, $existingId
                );
                $stmt->execute();
                $stmt->close();
                $resultId = $existingId;
                $action = 'updated';
            } else {
                if (!$emailAllowsNull && $emailMissing) {
                    throw new InvalidArgumentException('New employees without an email require users.email to allow NULL. Apply the email-optional SQL migration.');
                }
                $stmt = $conn->prepare(
                    "INSERT INTO users
                     (employee_code, external_user_id, external_email, name, display_name, first_name, last_name, email, phone,
                      department, designation, employement_type, brand, branch, brand_id, branch_id, status, password, profile_photo_path, joined_at, notes)
                     VALUES (?, NULLIF(?, ''), NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    'sssssssssssssssssssss',
                    $employeeCode,
                    $efactorId,
                    $externalEmail,
                    $name,
                    $displayName,
                    $firstName,
                    $lastName,
                    $emailValue,
                    $phone,
                    $department,
                    $designation,
                    $employementType,
                    $brandName,
                    $branchName,
                    $brandId,
                    $branchId,
                    $status,
                    $password,
                    $profilePhotoPath,
                    $joinedAt,
                    $notes
                );
                $stmt->execute();
                $newId = (int)$conn->insert_id;
                $stmt->close();
                $resultId = $newId;
                $action = 'created';
            }
            $conn->commit();

            $result = [
                'id' => $resultId,
                'row_number' => $sourceRow,
                'employee_code' => $employeeCode,
                'name' => $name,
                'email' => $emailMissing ? ($existingEmployee['email'] ?? null) : $email,
                'email_missing' => $emailMissing,
                'efactor_id' => $efactorId !== '' ? $efactorId : ($existingEmployee['external_user_id'] ?? null),
                'phone' => $phone !== '' ? $phone : ($existingEmployee['phone'] ?? null),
                'phone_needs_review' => $phoneNeedsReview,
                'brand' => $brandName,
                'branch' => $branchName,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_type' => 'employee',
                'employement_type' => $employementType !== '' ? $employementType : null,
                'status' => $statusForUpdate !== '' ? $statusForUpdate : ($existingEmployee['status'] ?? 'active'),
            ];
            if ($action === 'updated') {
                $updated[] = $result;
            } else {
                $imported[] = $result;
                if ($emailMissing) $missingEmailCount++;
            }
            if ($phoneNeedsReview) $phoneReviewCount++;
            $processedCodes[$codeKey] = true;
        } catch (InvalidArgumentException $e) {
            $conn->rollback();
            $detail['reason'] = $e->getMessage();
            $invalid[] = $detail;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log('Attendance employee import DB error: ' . $e->getMessage());
            $detail['reason'] = 'Database rejected the row. Check field lengths, unique values and schema constraints.';
            $invalid[] = $detail;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Attendance employee import error: ' . $e->getMessage());
            $detail['reason'] = 'Unable to import this row. Check the server error log.';
            $invalid[] = $detail;
        }
    }

    $conn->close();

    $warning = count($skipped) > 0 || count($invalid) > 0 || $phoneReviewCount > 0;
    $messageParts = [count($imported) . ' employee(s) created.', count($updated) . ' existing employee(s) updated.'];
    if (count($skipped) > 0) {
        $messageParts[] = count($skipped) . ' repeated CSV row(s) skipped.';
    }
    if (count($invalid) > 0) {
        $messageParts[] = count($invalid) . ' row(s) could not be imported.';
    }
    if ($missingEmailCount > 0) {
        $messageParts[] = $missingEmailCount . ' new employee(s) saved without email.';
    }

    if ($phoneReviewCount > 0) {
        $messageParts[] = $phoneReviewCount . ' phone value(s) contain letters or other non-phone characters; source values were preserved for review.';
    }

    return [
        'success' => true,
        'warning' => $warning,
        'message' => implode(' ', $messageParts),
        'data' => [
            'import_mode' => EMPLOYEE_IMPORT_MODE,
            'total_rows' => count($rows),
            'missing_email_count' => $missingEmailCount,
            'created_brands' => array_values($createdBrands),
            'phone_review_count' => $phoneReviewCount,
            'created_branches' => array_values($createdBranches),
            'imported_count' => count($imported),
            'updated_count' => count($updated),
            'skipped_count' => count($skipped),
            'invalid_count' => count($invalid),
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'invalid' => $invalid,
        ],
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    importResponse(['success' => false, 'message' => 'Method not allowed. Use POST with multipart/form-data.'], 405);
}

if (!isset($_FILES['employee_file'])) {
    importResponse(['success' => false, 'message' => 'Please select an Excel (.xlsx) or CSV file.'], 400);
}

$file = $_FILES['employee_file'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the form upload limit.',
        UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload directory is missing.',
        UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded file.',
        UPLOAD_ERR_EXTENSION => 'A server extension stopped the file upload.',
    ];
    importResponse(['success' => false, 'message' => $messages[$file['error']] ?? 'File upload failed.'], 400);
}

if (!is_uploaded_file($file['tmp_name'])) {
    importResponse(['success' => false, 'message' => 'Invalid uploaded file.'], 400);
}

if ((int)$file['size'] <= 0) {
    importResponse(['success' => false, 'message' => 'The uploaded file is empty.'], 400);
}
if ((int)$file['size'] > EMPLOYEE_IMPORT_MAX_FILE_BYTES) {
    importResponse(['success' => false, 'message' => 'The uploaded file must be 10 MB or smaller.'], 400);
}

$originalName = (string)($file['name'] ?? '');
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!in_array($extension, ['csv', 'xlsx'], true)) {
    importResponse(['success' => false, 'message' => 'Only CSV and Excel .xlsx files are supported.'], 400);
}

try {
    $rows = $extension === 'csv' ? parseCsvFile($file['tmp_name']) : parseXlsxFile($file['tmp_name']);
    if (count($rows) === 0) {
        throw new InvalidArgumentException('The uploaded file contains no employee rows.');
    }

    $firstRow = $rows[0];
    $keys = array_values(array_filter(array_keys($firstRow), function ($key) { return $key !== '_source_row' && $key !== ''; }));
    $displayColumns = [];
    $rawLabels = [];
    if ($extension === 'csv') {
        $handle = fopen($file['tmp_name'], 'rb');
        if ($handle !== false) {
            $rawHeaders = fgetcsv($handle, EMPLOYEE_IMPORT_MAX_FILE_BYTES + 1, ',', '"', '');
            fclose($handle);
            if (is_array($rawHeaders)) {
                foreach ($rawHeaders as $label) {
                    $key = normalizeHeader((string)$label);
                    if ($key === '') continue;
                    if (isset($rawLabels[$key])) {
                        throw new InvalidArgumentException('Duplicate/ambiguous CSV header: ' . $label . '. Rename duplicate columns.');
                    }
                    $rawLabels[$key] = trim((string)$label);
                }
            }
        }
    }
    foreach ($keys as $key) {
        $displayColumns[] = ['key' => $key, 'label' => $rawLabels[$key] ?? $key];
    }

    $action = trim((string)($_POST['action'] ?? 'import'));
    if ($action === 'preview') {
        $samples = [];
        foreach (array_slice($rows, 0, 5) as $row) {
            $values = [];
            foreach ($keys as $key) $values[$key] = mbSafePreview((string)($row[$key] ?? ''));
            $samples[] = ['row_number' => (int)$row['_source_row'], 'values' => $values];
        }
        importResponse(['success' => true, 'message' => 'Columns ready to map.', 'data' => [
            'import_mode' => EMPLOYEE_IMPORT_MODE,
            'columns' => $displayColumns,
            'fields' => employeeImportFields(),
            'suggestions' => employeeImportSuggestColumns($keys),
            'total_rows' => count($rows),
            'sample_rows' => $samples,
        ]]);
    }
    if ($action !== 'import') {
        throw new InvalidArgumentException('Unknown import action.');
    }
    $jsonMapping = (string)($_POST['column_mapping'] ?? '');
    if ($jsonMapping === '') {
        // Compatibility for existing callers using the original API without a map.
        $selectedMapping = employeeImportSuggestColumns($keys);
    } else {
        $selectedMapping = json_decode($jsonMapping, true);
        if (!is_array($selectedMapping) || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('Invalid column mapping payload.');
        }
    }
    $fallbackBrand = trim((string)($_POST['import_brand'] ?? ''));
    $fallbackBranch = trim((string)($_POST['import_branch'] ?? ''));
    $validatedMapping = employeeImportValidateMapping($selectedMapping, $keys, $fallbackBrand, $fallbackBranch);
    importResponse(importEmployeeRows(employeeImportMapRows($rows, $validatedMapping)));

} catch (Throwable $e) {
    importResponse(['success' => false, 'message' => $e->getMessage()], 400);
}

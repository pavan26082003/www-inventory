<?php
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');
requireOwner();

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

    $headers = fgetcsv($handle);
    if ($headers === false) {
        fclose($handle);
        throw new InvalidArgumentException('The CSV file is empty.');
    }

    $rows = [];
    $line = 1;
    while (($values = fgetcsv($handle)) !== false) {
        $line++;
        if (count($values) === 1 && trim((string)$values[0]) === '') {
            continue;
        }
        $row = [];
        foreach ($headers as $index => $header) {
            $row[normalizeHeader((string)$header)] = normalizeValue($values[$index] ?? '');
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
        if (array_key_exists($normalized, $row)) {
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

function existingByEmployeeCode(mysqli $conn, string $employeeCode): ?array
{
    $stmt = $conn->prepare(
        "SELECT id, employee_code, external_user_id, name, email, phone, brand_id, branch_id, user_type, status
         FROM users WHERE employee_code=? LIMIT 1"
    );
    $stmt->bind_param('s', $employeeCode);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

function existingByEmail(mysqli $conn, string $email): ?array
{
    $stmt = $conn->prepare(
        "SELECT id, employee_code, external_user_id, name, email, phone, brand_id, branch_id, user_type, status
         FROM users WHERE email=? LIMIT 1"
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

function existingByEfactor(mysqli $conn, string $efactorId): ?array
{
    if ($efactorId === '') {
        return null;
    }
    $stmt = $conn->prepare(
        "SELECT id, employee_code, external_user_id, name, email, phone, brand_id, branch_id, user_type, status
         FROM users WHERE identity_source='attendance_system' AND external_user_id=? LIMIT 1"
    );
    $stmt->bind_param('s', $efactorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

function validateMasterIds(mysqli $conn, int $brandId, int $branchId): ?string
{
    $stmt = $conn->prepare("SELECT id FROM brands WHERE id=? AND status='active' LIMIT 1");
    $stmt->bind_param('i', $brandId);
    $stmt->execute();
    $brandExists = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$brandExists) {
        return 'Selected brand does not exist or is inactive.';
    }

    $stmt = $conn->prepare("SELECT id FROM branches WHERE id=? AND brand_id=? AND status='active' LIMIT 1");
    $stmt->bind_param('ii', $branchId, $brandId);
    $stmt->execute();
    $branchExists = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$branchExists) {
        return 'Selected branch does not exist, is inactive, or does not belong to the selected brand.';
    }

    return null;
}

function importEmployeeRows(array $rows): array
{
    $conn = getDBConnection();
    $appConfig = require dirname(__DIR__) . '/config/app.php';
    $defaultBrandId = (int)($appConfig['brand_id'] ?? 1);
    $defaultBranchId = (int)($appConfig['branch_id'] ?? 1);

    $imported = [];
    $skipped = [];
    $invalid = [];
    $seenCodes = [];
    $seenEmails = [];
    $seenEfactorIds = [];

    foreach ($rows as $row) {
        $sourceRow = (int)($row['_source_row'] ?? 0);
        $employeeCode = strtoupper(trim((string)firstValue($row, ['employee_code', 'employee code', 'code'])));
        $name = trim((string) firstValue($row, ['name', 'full_name', 'full name']));
        $email = trim((string) firstValue($row, ['email', 'email_address', 'email address']));
        $efactorId = trim((string) firstValue($row, ['efactor_id', 'efactor id', 'external_user_id', 'external user id']));
        $phone = trim((string) firstValue($row, ['phone', 'mobile', 'mobile_number', 'mobile number']));
        $externalEmail = trim((string) firstValue($row, ['external_email', 'external email']));
        $department = trim((string) firstValue($row, ['department']));
        $designation = trim((string) firstValue($row, ['designation']));
        $displayName = trim((string)firstValue($row, ['display_name', 'display name'], $name));
        $firstName = trim((string) firstValue($row, ['first_name', 'first name']));
        $lastName = trim((string) firstValue($row, ['last_name', 'last name']));
        $userType = trim((string) firstValue($row, ['user_type', 'user type', 'role'], 'employee'));
        $status = trim((string) firstValue($row, ['status'], 'active'));
        $password = (string) firstValue($row, ['password', 'user_password', 'user password']);
        $brandId = (int) firstValue($row, ['brand_id', 'brand id'], $defaultBrandId);
        $branchId = (int) firstValue($row, ['branch_id', 'branch id'], $defaultBranchId);
        $profilePhotoPath = trim((string) firstValue($row, ['profile_photo_path', 'profile photo path']));
        $notes = trim((string) firstValue($row, ['notes']));
        $joinedAtRaw = trim((string) firstValue($row, ['joined_at', 'joined at', 'join_date', 'join date']));

        $detail = [
            'row_number' => $sourceRow,
            'employee_code' => $employeeCode,
            'name' => $name,
            'email' => $email,
            'efactor_id' => $efactorId !== '' ? $efactorId : null,
            'phone' => $phone !== '' ? $phone : null,
            'external_email' => $externalEmail !== '' ? $externalEmail : null,
            'department' => $department !== '' ? $department : null,
            'designation' => $designation !== '' ? $designation : null,
        ];

        if ($employeeCode === '' || $name === '' || $email === '') {
            $detail['reason'] = 'Employee Code, Name and Email are required.';
            $invalid[] = $detail;
            continue;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $detail['reason'] = 'Invalid email address.';
            $invalid[] = $detail;
            continue;
        }
        if ($brandId <= 0 || $branchId <= 0) {
            $detail['reason'] = 'Brand ID and Branch ID must be positive integers.';
            $invalid[] = $detail;
            continue;
        }
        if ($efactorId !== '' && (!ctype_digit($efactorId) || strlen($efactorId) > 20 || preg_match('/^0+$/', $efactorId))) {
            $detail['reason'] = 'eFactor ID must be a positive numeric value up to 20 digits.';
            $invalid[] = $detail;
            continue;
        }
        $allowedTypes = ['owner','admin','employee','vendor','customer','external','system'];
        if (!in_array($userType, $allowedTypes, true)) {
            $detail['reason'] = 'Invalid user type.';
            $invalid[] = $detail;
            continue;
        }
        $allowedStatus = ['active','inactive','suspended','archived'];
        if (!in_array($status, $allowedStatus, true)) {
            $detail['reason'] = 'Invalid user status.';
            $invalid[] = $detail;
            continue;
        }
        if (in_array($userType, ['owner','admin'], true) && $password === '') {
            $detail['reason'] = 'Password is required for owner/admin rows.';
            $invalid[] = $detail;
            continue;
        }
        if (!in_array($userType, ['owner','admin'], true)) {
            $password = null;
        }

        try {
            $joinedAt = normalizeDateValue($joinedAtRaw);
        } catch (Throwable $e) {
            $detail['reason'] = $e->getMessage();
            $invalid[] = $detail;
            continue;
        }

        $duplicateFields = [];
        $existingEmployee = null;
        $codeKey = strtolower($employeeCode);
        $emailKey = strtolower($email);

        if (isset($seenCodes[$codeKey])) {
            $duplicateFields[] = 'employee_code';
            $existingEmployee = $seenCodes[$codeKey];
        } else {
            $existingEmployee = existingByEmployeeCode($conn, $employeeCode);
            if ($existingEmployee) {
                $duplicateFields[] = 'employee_code';
            }
        }

        $existingEmail = null;
        if (isset($seenEmails[$emailKey])) {
            $duplicateFields[] = 'email';
            $existingEmail = $seenEmails[$emailKey];
        } else {
            $existingEmail = existingByEmail($conn, $email);
            if ($existingEmail) {
                $duplicateFields[] = 'email';
            }
        }

        $existingEfactor = null;
        if ($efactorId !== '') {
            $efactorKey = $efactorId;
            if (isset($seenEfactorIds[$efactorKey])) {
                $duplicateFields[] = 'efactor_id';
                $existingEfactor = $seenEfactorIds[$efactorKey];
            } else {
                $existingEfactor = existingByEfactor($conn, $efactorId);
                if ($existingEfactor) {
                    $duplicateFields[] = 'efactor_id';
                }
            }
        }

        if ($duplicateFields) {
            $existing = $existingEmployee ?: ($existingEmail ?: $existingEfactor);
            $detail['reason'] = 'User already exists with the same ' . implode(' and ', array_unique($duplicateFields)) . '.';
            $detail['duplicate_fields'] = array_values(array_unique($duplicateFields));
            $toExistingDetails = function ($user) {
                if (!$user || !isset($user['id'])) return null;
                return [
                    'id' => (int)$user['id'],
                    'employee_code' => $user['employee_code'],
                    'efactor_id' => isset($user['external_user_id']) && $user['external_user_id'] !== null ? (string)$user['external_user_id'] : null,
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'brand_id' => (int)$user['brand_id'],
                    'branch_id' => (int)$user['branch_id'],
                    'user_type' => $user['user_type'],
                    'status' => $user['status'],
                ];
            };
            $detail['existing_matches'] = [
                'employee_code' => $toExistingDetails($existingEmployee),
                'email' => $toExistingDetails($existingEmail),
                'efactor_id' => $toExistingDetails($existingEfactor),
            ];
            $detail['existing_employee'] = $toExistingDetails($existing ?: ($existingEmail ?: $existingEfactor));
            $skipped[] = $detail;
            continue;
        }

        $masterError = validateMasterIds($conn, $brandId, $branchId);
        if ($masterError !== null) {
            $detail['reason'] = $masterError;
            $invalid[] = $detail;
            continue;
        }

        try {
            $stmt = $conn->prepare(
                "INSERT INTO users
                 (employee_code, external_user_id, external_email, name, display_name, first_name, last_name, email, phone,
                  department, designation, brand_id, branch_id, user_type, status, password, profile_photo_path, joined_at, notes)
                 VALUES (?, NULLIF(?, ''), NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                'sssssssssssiissssss',
                $employeeCode,
                $efactorId,
                $externalEmail,
                $name,
                $displayName,
                $firstName,
                $lastName,
                $email,
                $phone,
                $department,
                $designation,
                $brandId,
                $branchId,
                $userType,
                $status,
                $password,
                $profilePhotoPath,
                $joinedAt,
                $notes
            );
            $stmt->execute();
            $newId = (int)$conn->insert_id;
            $stmt->close();

            $created = [
                'id' => $newId,
                'employee_code' => $employeeCode,
                'external_user_id' => $efactorId !== '' ? $efactorId : null,
                'external_email' => $externalEmail !== '' ? $externalEmail : null,
                'efactor_id' => $efactorId !== '' ? $efactorId : null,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_type' => $userType,
                'status' => $status,
            ];
            $imported[] = $created;
            $seenCodes[$codeKey] = $created;
            $seenEmails[$emailKey] = $created;
            if ($efactorId !== '') {
                $seenEfactorIds[$efactorId] = $created;
            }
        } catch (mysqli_sql_exception $e) {
            $detail['reason'] = 'Database rejected this row: ' . $e->getMessage();
            $invalid[] = $detail;
        } catch (Throwable $e) {
            $detail['reason'] = 'Unable to import this row: ' . $e->getMessage();
            $invalid[] = $detail;
        }
    }

    $conn->close();

    $warning = count($skipped) > 0 || count($invalid) > 0;
    $messageParts = [count($imported) . ' employee(s) imported successfully.'];
    if (count($skipped) > 0) {
        $messageParts[] = count($skipped) . ' existing employee(s) skipped.';
    }
    if (count($invalid) > 0) {
        $messageParts[] = count($invalid) . ' row(s) could not be imported.';
    }

    return [
        'success' => true,
        'warning' => $warning,
        'message' => implode(' ', $messageParts),
        'data' => [
            'total_rows' => count($rows),
            'imported_count' => count($imported),
            'skipped_count' => count($skipped),
            'invalid_count' => count($invalid),
            'imported' => $imported,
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

    $requiredHeaders = ['employee_code', 'name', 'email'];
    $firstRow = $rows[0];
    foreach ($requiredHeaders as $header) {
        if (!array_key_exists($header, $firstRow)) {
            throw new InvalidArgumentException('Missing required column: ' . $header . '. Required columns are Employee Code, Name and Email.');
        }
    }

    importResponse(importEmployeeRows($rows));
} catch (Throwable $e) {
    importResponse(['success' => false, 'message' => $e->getMessage()], 400);
}

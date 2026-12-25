<?php
/** Pure functions for mapping arbitrary CSV / XLSX column names to employee fields. */
function employeeImportFields(): array
{
    return [
        'employee_code' => ['label'=>'Employee Code', 'required'=>true,  'aliases'=>['employee_code','employee_id','emp_id','emp_code','staff_code','code']],
        'name'          => ['label'=>'Full Name',     'required'=>true,  'aliases'=>['name','employee_name','full_name','staff_name','person_name']],
        'email'         => ['label'=>'Email',         'required'=>false, 'aliases'=>['email','work_email','employee_email','email_address','official_email']],
        'phone'         => ['label'=>'Phone',         'required'=>false, 'aliases'=>['phone','mobile','mobile_number','phone_number','contact_number']],
        'brand'         => ['label'=>'Brand (name)',  'required'=>false, 'aliases'=>['brand','brand_name','company_brand','company']],
        'branch'        => ['label'=>'Branch (name)', 'required'=>false, 'aliases'=>['branch','branch_name','office_branch','location_branch']],
        'brand_id'      => ['label'=>'Brand ID',      'required'=>false, 'aliases'=>['brand_id']],
        'branch_id'     => ['label'=>'Branch ID',     'required'=>false, 'aliases'=>['branch_id']],
        'efactor_id'    => ['label'=>'eFactor ID',    'required'=>false, 'aliases'=>['efactor_id','external_user_id']],
        'department'    => ['label'=>'Department',    'required'=>false, 'aliases'=>['department','department_name','dept']],
        'designation'   => ['label'=>'Designation',   'required'=>false, 'aliases'=>['designation','job_title','position','title']],
        'employement_type' => ['label'=>'Employment Type', 'required'=>false, 'aliases'=>['employment_type','employement_type','employment_category','work_type']],
        'status'        => ['label'=>'Status',        'required'=>false, 'aliases'=>['status','employment_status','employee_status']],
        'joined_at'     => ['label'=>'Joining Date',  'required'=>false, 'aliases'=>['joined_at','joining_date','join_date','date_of_joining']],
        'display_name'  => ['label'=>'Display Name',  'required'=>false, 'aliases'=>['display_name']],
        'first_name'    => ['label'=>'First Name',    'required'=>false, 'aliases'=>['first_name']],
        'last_name'     => ['label'=>'Last Name',     'required'=>false, 'aliases'=>['last_name']],
        'external_email'=>['label'=>'External Email','required'=>false, 'aliases'=>['external_email','personal_email']],
        'notes'         => ['label'=>'Notes',         'required'=>false, 'aliases'=>['notes','remarks']],
        'profile_photo_path'=>['label'=>'Photo Path','required'=>false, 'aliases'=>['profile_photo_path']],
    ];
}

function employeeImportSuggestColumns(array $keys): array
{
    $available = array_fill_keys($keys, true);
    $used = [];
    $result = [];
    foreach (employeeImportFields() as $field => $info) {
        $result[$field] = '';
        foreach ($info['aliases'] as $alias) {
            $key = normalizeHeader($alias);
            if (isset($available[$key]) && !isset($used[$key])) {
                $result[$field] = $key;
                $used[$key] = true;
                break;
            }
        }
    }
    return $result;
}

function employeeImportValidateMapping(array $mapping, array $availableKeys, string $fallbackBrand, string $fallbackBranch): array
{
    $allowed = employeeImportFields();
    $available = array_fill_keys($availableKeys, true);
    $selected = [];
    $clean = [];
    foreach ($mapping as $field => $key) {
        if (!isset($allowed[$field]) || !is_string($key)) {
            throw new InvalidArgumentException('Invalid mapping target or column value.');
        }
    }
    foreach ($allowed as $field => $info) {
        $source = $mapping[$field] ?? '';
        if ($source === '') { continue; }
        // Source keys are server-generated normalized headers, never SQL names.
        if (!isset($available[$source])) {
            throw new InvalidArgumentException('Selected CSV column for ' . $info['label'] . ' does not exist in this upload.');
        }
        if (isset($selected[$source])) {
            throw new InvalidArgumentException('Column "' . $source . '" cannot be mapped to both ' . $selected[$source] . ' and ' . $info['label'] . '.');
        }
        $selected[$source] = $info['label'];
        $clean[$field] = $source;
    }
    foreach (['employee_code','name'] as $required) {
        if (empty($clean[$required])) {
            throw new InvalidArgumentException($allowed[$required]['label'] . ' mapping is required.');
        }
    }
    if (empty($clean['brand']) && empty($clean['brand_id']) && trim($fallbackBrand) === '') {
        throw new InvalidArgumentException('Map a Brand / Brand ID column or enter Brand for this import.');
    }
    if (empty($clean['branch']) && empty($clean['branch_id']) && trim($fallbackBranch) === '') {
        throw new InvalidArgumentException('Map a Branch / Branch ID column or enter Branch fallback.');
    }
    return $clean;
}

function employeeImportMapRows(array $rows, array $mapping): array
{
    $mapped = [];
    foreach ($rows as $row) {
        $employee = ['_source_row' => (int)($row['_source_row'] ?? 0)];
        // Preserve optional HRMS audit data without allowing it to overwrite mapped fields.
        foreach (['employment_status','employment_type','identity_status','hrms_access'] as $meta) {
            if (isset($row[$meta])) $employee[$meta] = $row[$meta];
        }
        foreach ($mapping as $field => $source) {
            $employee[$field] = $row[$source] ?? '';
        }
        $mapped[] = $employee;
    }
    return $mapped;
}

<?php
/**
 * Pure normalization rules for HRMS employee exports, also reusable in CLI
 * regression tests. This file never connects to the database.
 */
function importEmploymentStatus(string $raw): string
{
    $status = strtolower(trim($raw));
    // The attendance schema has no "resigned" enum value; archived users
    // retain their employee data without being treated as active workers.
    if ($status === 'resigned') {
        return 'archived';
    }
    return $status === '' ? 'active' : $status;
}

function importHrmsNotes(array $row, string $existingNotes, bool $emailMissing): string
{
    $meta = [];
    foreach (['employment_status', 'employment_type', 'identity_status', 'hrms_access'] as $key) {
        $value = trim((string)($row[$key] ?? ''));
        if ($value !== '') {
            $meta[] = $key . ': ' . $value;
        }
    }
    if ($emailMissing) {
        $meta[] = 'Source HRMS email: not provided';
    }
    if (!$meta) {
        return $existingNotes;
    }
    $hrmsNotes = 'HRMS CSV | ' . implode(' | ', $meta);
    return $existingNotes === '' ? $hrmsNotes : $existingNotes . "\n" . $hrmsNotes;
}

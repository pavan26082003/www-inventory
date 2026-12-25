<?php

namespace App\Services\HRMS;

use Config\HRMS_Database;

/**
 * Employment/payroll statutory configuration in HRMS.
 * Person-level PAN / UAN / ESIC identifiers are owned by Factor when a
 * verified Factor identity is linked. HRMS columns remain for compatibility
 * and historical payroll snapshots; they are not an independent editable
 * authority after Factor save succeeds.
 * PHP 7.4.33.
 */
class HRMSStatutoryProfileService
{
    public function get($brandId, $userId)
    {
        $brandId = FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;
        if ($brandId === '' || $userId <= 0) {
            return array();
        }
        $row = HRMS_Database::ci()->query(
            'SELECT * FROM hrms_employee_statutory_profiles WHERE brand_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1',
            array($brandId, $userId)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }

    /**
     * Merge Factor person-level identifiers into the HRMS employment profile view.
     *
     * @return array{profile:array,factor_identity_linked:bool,factor_identifiers_available:bool,factor_identifiers_message:string}
     */
    public function getMerged($brandId, $hrmsUserId, $factorUserId, $reveal = false)
    {
        $profile = $this->get($brandId, $hrmsUserId);
        $out = array(
            'profile' => $profile,
            'factor_identity_linked' => ((int) $factorUserId) > 0,
            'factor_identifiers_available' => false,
            'factor_identifiers_message' => '',
        );
        if ((int) $factorUserId <= 0) {
            $out['factor_identifiers_message'] = 'Identity linking required for Factor statutory identifiers.';
            return $out;
        }
        try {
            $assetModel = new \App\Models\HRMS\HRMSEmployeeModel();
            $factor = $assetModel->getFactorStatutoryIdentifiers((int) $factorUserId, (bool) $reveal);
        } catch (\Throwable $e) {
            log_message('error', 'Factor statutory identifier read failed: ' . $e->getMessage());
            $out['factor_identifiers_message'] = 'Factor statutory API unavailable.';
            return $out;
        }
        if (empty($factor['success']) || empty($factor['available'])) {
            $out['factor_identifiers_message'] = (string) ($factor['message'] ?? 'Factor statutory API unavailable.');
            return $out;
        }
        $out['factor_identifiers_available'] = true;
        $ids = is_array($factor['identifiers'] ?? null) ? $factor['identifiers'] : array();
        if (!$profile) {
            $profile = array('status' => 'not_configured', 'user_id' => (int) $hrmsUserId, 'brand_id' => FactorOrganizationKey::id($brandId));
        }
        if (!empty($ids['pan_present']) || !empty($ids['pan']) || !empty($ids['pan_masked'])) {
            if (!empty($ids['pan'])) {
                $profile['pan'] = (string) $ids['pan'];
            } elseif (!empty($ids['pan_masked'])) {
                $profile['pan'] = (string) $ids['pan_masked'];
                $profile['pan_masked'] = 1;
            }
            $profile['pan_source'] = 'factor';
        }
        if (!empty($ids['uan_present']) || !empty($ids['uan']) || !empty($ids['uan_masked'])) {
            if (!empty($ids['uan'])) {
                $profile['uan'] = (string) $ids['uan'];
            } elseif (!empty($ids['uan_masked'])) {
                $profile['uan'] = (string) $ids['uan_masked'];
                $profile['uan_masked'] = 1;
            }
            $profile['uan_source'] = 'factor';
        }
        $esiPlain = (string) ($ids['esi_number'] ?? ($ids['esi'] ?? ''));
        if (!empty($ids['esi_present']) || $esiPlain !== '' || !empty($ids['esi_masked'])) {
            if ($esiPlain !== '') {
                $profile['esi_number'] = $esiPlain;
            } elseif (!empty($ids['esi_masked'])) {
                $profile['esi_number'] = (string) $ids['esi_masked'];
                $profile['esi_number_masked'] = 1;
            }
            $profile['esi_source'] = 'factor';
        }
        $profile['factor_identifiers_configured'] = !empty($factor['configured']) ? 1 : 0;
        $out['profile'] = $profile;
        return $out;
    }

    public function save($brandId, $userId, array $data, $actorUserId, $mayEditRules, $factorUserId = 0)
    {
        $brandId = FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;
        $actorUserId = (int) $actorUserId;
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $userId <= 0) {
            return array('success' => false, 'message' => 'Employee context is missing.');
        }
        if (!$mayEditRules) {
            return array('success' => false, 'message' => 'You cannot change statutory applicability.');
        }

        $identifierPayload = array();
        if (array_key_exists('pan', $data)) {
            $identifierPayload['pan'] = strtoupper(trim((string) $data['pan']));
        }
        if (array_key_exists('uan', $data)) {
            $identifierPayload['uan'] = trim((string) $data['uan']);
        }
        if (array_key_exists('esi_number', $data)) {
            $identifierPayload['esi_number'] = trim((string) $data['esi_number']);
        }

        $factorMessage = '';
        if ($factorUserId > 0 && $identifierPayload) {
            try {
                $assetModel = new \App\Models\HRMS\HRMSEmployeeModel();
                $savedIds = $assetModel->saveFactorStatutoryIdentifiers($factorUserId, array_merge($identifierPayload, array('brand_id' => $brandId)));
                if (empty($savedIds['success'])) {
                    return array('success' => false, 'message' => (string) ($savedIds['message'] ?? 'Unable to save Factor statutory identifiers.'));
                }
            } catch (\Throwable $e) {
                log_message('error', 'Factor statutory identifier save failed: ' . $e->getMessage());
                return array('success' => false, 'message' => 'Factor statutory API unavailable. Identifiers were not saved.');
            }
        } elseif ($factorUserId <= 0 && $identifierPayload) {
            $hasValue = false;
            foreach ($identifierPayload as $v) {
                if (trim((string) $v) !== '') {
                    $hasValue = true;
                    break;
                }
            }
            if ($hasValue) {
                $factorMessage = 'Identity linking required before Factor can store PAN/UAN/ESIC.';
            }
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'draft')));
        $allowed = array('draft', 'pending_information', 'ready', 'needs_review');
        if (!in_array($status, $allowed, true)) {
            $status = 'draft';
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'status' => $status,
            'effective_from' => $this->dateOrNull($data['effective_from'] ?? ''),
            'effective_to' => $this->dateOrNull($data['effective_to'] ?? ''),
            'pf_applicable' => $this->nullableFlag($data, 'pf_applicable'),
            'pf_member_id' => $this->shortText($data['pf_member_id'] ?? '', 40),
            'pf_enrollment_date' => $this->dateOrNull($data['pf_enrollment_date'] ?? ''),
            'eps_eligible' => $this->nullableFlag($data, 'eps_eligible'),
            'pf_verification_status' => $this->verification($data['pf_verification_status'] ?? 'pending'),
            'esi_applicable' => $this->nullableFlag($data, 'esi_applicable'),
            'esi_enrollment_date' => $this->dateOrNull($data['esi_enrollment_date'] ?? ''),
            'esi_coverage_status' => $this->shortText($data['esi_coverage_status'] ?? '', 40),
            'esi_verification_status' => $this->verification($data['esi_verification_status'] ?? 'pending'),
            'work_state' => $this->shortText($data['work_state'] ?? '', 80),
            'pt_applicable' => $this->nullableFlag($data, 'pt_applicable'),
            'lwf_applicable' => $this->nullableFlag($data, 'lwf_applicable'),
            'pt_exemption_note' => $this->shortText($data['pt_exemption_note'] ?? '', 255),
            'tax_regime' => $this->shortText($data['tax_regime'] ?? '', 20),
            'tax_declaration_submitted' => !empty($data['tax_declaration_submitted']) ? 1 : 0,
            'tax_financial_year' => $this->shortText($data['tax_financial_year'] ?? '', 9),
            'vpf_applicable' => $this->nullableFlag($data, 'vpf_applicable'),
            'gratuity_applicable' => $this->nullableFlag($data, 'gratuity_applicable'),
            'statutory_bonus_applicable' => $this->nullableFlag($data, 'statutory_bonus_applicable'),
            'notes' => $this->shortText($data['notes'] ?? '', 500),
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );

        // Compatibility mirror for payroll readers until they call Factor reveal.
        // Factor remains authoritative when identity is linked and Factor save succeeded.
        if ($factorUserId > 0 && $identifierPayload) {
            if (array_key_exists('pan', $identifierPayload)) {
                $row['pan'] = strtoupper($this->shortText($identifierPayload['pan'], 12));
            }
            if (array_key_exists('uan', $identifierPayload)) {
                $row['uan'] = $this->shortText($identifierPayload['uan'], 20);
            }
            if (array_key_exists('esi_number', $identifierPayload)) {
                $row['esi_number'] = $this->shortText($identifierPayload['esi_number'], 30);
            }
        } elseif ($factorUserId <= 0) {
            // Unlinked employees: keep local compatibility values only; report linking requirement.
            if (array_key_exists('pan', $data)) {
                $row['pan'] = strtoupper($this->shortText($data['pan'], 12));
            }
            if (array_key_exists('uan', $data)) {
                $row['uan'] = $this->shortText($data['uan'], 20);
            }
            if (array_key_exists('esi_number', $data)) {
                $row['esi_number'] = $this->shortText($data['esi_number'], 30);
            }
        }

        if (!empty($row['pan']) && strpos($row['pan'], 'X') === false && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $row['pan'])) {
            return array('success' => false, 'message' => 'PAN format is invalid.');
        }
        if (!empty($row['uan']) && strpos($row['uan'], 'X') === false && !preg_match('/^[0-9]{12}$/', $row['uan'])) {
            return array('success' => false, 'message' => 'UAN must be 12 digits.');
        }

        $db = HRMS_Database::ci();
        $existing = $this->get($brandId, $userId);
        if (!empty($existing['id'])) {
            $db->table('hrms_employee_statutory_profiles')->where('id', (int) $existing['id'])->where('brand_id', $brandId)->update($row);
            $profileId = (int) $existing['id'];
            $action = 'updated';
        } else {
            $row['brand_id'] = $brandId;
            $row['user_id'] = $userId;
            $row['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $row['created_at'] = $now;
            if (!isset($row['pan'])) {
                $row['pan'] = '';
            }
            if (!isset($row['uan'])) {
                $row['uan'] = '';
            }
            if (!isset($row['esi_number'])) {
                $row['esi_number'] = '';
            }
            $db->table('hrms_employee_statutory_profiles')->insert($row);
            $profileId = (int) $db->insertID();
            $action = 'created';
        }
        $audit = $row;
        unset($audit['uan'], $audit['pan'], $audit['esi_number'], $audit['pf_member_id']);
        $db->table('hrms_employee_statutory_audit')->insert(array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'profile_id' => $profileId,
            'action' => $action,
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'snapshot_json' => json_encode($audit),
            'created_at' => $now,
        ));

        $merged = $this->getMerged($brandId, $userId, $factorUserId, false);
        $response = array(
            'success' => true,
            'profile' => $this->present($merged['profile'], false),
            'factor_identity_linked' => !empty($merged['factor_identity_linked']),
            'factor_identifiers_available' => !empty($merged['factor_identifiers_available']),
        );
        if ($factorMessage !== '') {
            $response['warning'] = $factorMessage;
        }
        return $response;
    }

    public function present(array $row, $mask)
    {
        if (!$row) {
            return array('status' => 'not_configured');
        }
        if ($mask) {
            $row['uan'] = $this->mask($row['uan'] ?? '');
            $row['pan'] = $this->mask($row['pan'] ?? '');
            $row['esi_number'] = $this->mask($row['esi_number'] ?? '');
            $row['pf_member_id'] = $this->mask($row['pf_member_id'] ?? '');
        }
        return $row;
    }

    private function mask($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strpos($value, 'X') !== false) {
            return $value;
        }
        $last = substr($value, -4);
        return str_repeat('X', max(0, strlen($value) - 4)) . $last;
    }

    private function shortText($value, $limit)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        return substr($value, 0, (int) $limit);
    }

    private function dateOrNull($value)
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    private function nullableFlag(array $data, $key)
    {
        if (!array_key_exists($key, $data) || $data[$key] === '' || $data[$key] === null) {
            return null;
        }
        return !empty($data[$key]) ? 1 : 0;
    }

    private function verification($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('pending', 'verified', 'rejected'), true) ? $value : 'pending';
    }
}

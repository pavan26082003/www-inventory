<?php

namespace App\Models\HRMS;

use Throwable;

/**
 * Field Operations Travel / Fuel Budget MVP.
 *
 * Distance source: Field Assignment route summary only
 * (road-matched preferred, else filtered GPS). Work Presence excluded.
 * PHP 7.4 compatible.
 */
class HRMSFieldTravelBudgetModel extends HRMSFieldOperationsModel
{
    /** @var bool */
    protected $schemaReady = false;

    public function ensureSchema(): bool
    {
        if ($this->schemaReady) {
            return true;
        }
        try {
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_travel_policies` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `policy_name` VARCHAR(180) NOT NULL,
                  `calculation_method` ENUM('per_km','fuel_formula','manual') NOT NULL DEFAULT 'per_km',
                  `fuel_energy_type` VARCHAR(40) NOT NULL DEFAULT 'petrol',
                  `vehicle_type` VARCHAR(80) NULL,
                  `rate_per_km` DECIMAL(12,4) NULL,
                  `mileage_km_per_liter` DECIMAL(12,4) NULL,
                  `fuel_price_per_liter` DECIMAL(12,4) NULL,
                  `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
                  `effective_from` DATE NULL,
                  `notes` TEXT NULL,
                  `created_by_user_id` BIGINT UNSIGNED NULL,
                  `updated_by_user_id` BIGINT UNSIGNED NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_travel_policies_brand` (`brand_id`, `status`, `is_default`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_requests` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `assignment_id` BIGINT UNSIGNED NOT NULL,
                  `employee_user_id` BIGINT UNSIGNED NOT NULL,
                  `manager_user_id` BIGINT UNSIGNED NULL,
                  `request_type` VARCHAR(40) NOT NULL DEFAULT 'assignment_travel_budget',
                  `status` ENUM('submitted','approved','rejected','allocated','cancelled') NOT NULL DEFAULT 'submitted',
                  `travel_policy_id` BIGINT UNSIGNED NULL,
                  `snapshot_calculation_method` VARCHAR(40) NULL,
                  `snapshot_fuel_energy_type` VARCHAR(40) NULL,
                  `snapshot_vehicle_type` VARCHAR(80) NULL,
                  `snapshot_rate_per_km` DECIMAL(12,4) NULL,
                  `snapshot_mileage_km_per_liter` DECIMAL(12,4) NULL,
                  `snapshot_fuel_price_per_liter` DECIMAL(12,4) NULL,
                  `snapshot_currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                  `planned_distance_meters` DECIMAL(12,2) NULL,
                  `actual_distance_meters` DECIMAL(12,2) NULL,
                  `approved_distance_meters` DECIMAL(12,2) NULL,
                  `distance_quality` VARCHAR(20) NOT NULL DEFAULT 'estimated',
                  `estimated_amount` DECIMAL(12,2) NULL,
                  `requested_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `approved_amount` DECIMAL(12,2) NULL,
                  `allocated_amount` DECIMAL(12,2) NULL,
                  `reason` TEXT NULL,
                  `manager_note` TEXT NULL,
                  `allocation_reference` VARCHAR(120) NULL,
                  `allocation_note` TEXT NULL,
                  `allocated_at` DATETIME NULL,
                  `allocated_by_user_id` BIGINT UNSIGNED NULL,
                  `reviewed_at` DATETIME NULL,
                  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
                  `created_by_user_id` BIGINT UNSIGNED NULL,
                  `updated_by_user_id` BIGINT UNSIGNED NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_travel_req_brand_status` (`brand_id`, `status`, `created_at`),
                  KEY `idx_fo_travel_req_employee` (`brand_id`, `employee_user_id`, `status`),
                  KEY `idx_fo_travel_req_assignment` (`brand_id`, `assignment_id`, `status`),
                  KEY `idx_fo_travel_req_manager` (`brand_id`, `manager_user_id`, `status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_events` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `request_id` BIGINT UNSIGNED NOT NULL,
                  `event_key` VARCHAR(80) NOT NULL,
                  `event_message` VARCHAR(255) NOT NULL,
                  `actor_user_id` BIGINT UNSIGNED NULL,
                  `metadata_json` LONGTEXT NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_travel_events_request` (`brand_id`, `request_id`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            // These two additive tables keep pre-travel estimates and documents out of
            // the post-travel claim/proof workflow.  A budget request remains the
            // approval/advance authority; claim evidence is never reused here.
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_request_items` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `request_id` BIGINT UNSIGNED NOT NULL,
                  `category` VARCHAR(80) NOT NULL,
                  `description` TEXT NULL,
                  `estimated_amount` DECIMAL(12,2) NOT NULL,
                  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
                  `created_by_user_id` BIGINT UNSIGNED NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_travel_budget_items_request` (`brand_id`, `request_id`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_travel_budget_request_documents` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `assignment_id` BIGINT UNSIGNED NOT NULL,
                  `request_id` BIGINT UNSIGNED NULL,
                  `employee_user_id` BIGINT UNSIGNED NOT NULL,
                  `linked_category` VARCHAR(80) NULL,
                  `file_original_name` VARCHAR(255) NOT NULL,
                  `file_stored_name` VARCHAR(160) NOT NULL,
                  `file_mime` VARCHAR(100) NOT NULL,
                  `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                  `file_path` VARCHAR(500) NOT NULL,
                  `file_hash` VARCHAR(128) NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_travel_budget_docs_owner` (`brand_id`, `employee_user_id`, `assignment_id`, `request_id`),
                  KEY `idx_fo_travel_budget_docs_request` (`brand_id`, `request_id`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            /*
             * Monthly claims deliberately live beside the legacy assignment-level
             * budget/advance requests.  A claim line is an immutable snapshot of
             * the field-day evidence used at submission time; raw tracking values
             * are never replaced by manager-approved values.
             */
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_monthly_travel_claims` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `employee_user_id` BIGINT UNSIGNED NOT NULL,
                  `manager_user_id` BIGINT UNSIGNED NULL,
                  `claim_month` DATE NOT NULL,
                  `status` VARCHAR(32) NOT NULL DEFAULT 'submitted',
                  `travel_policy_id` BIGINT UNSIGNED NULL,
                  `snapshot_calculation_method` VARCHAR(40) NULL,
                  `snapshot_currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                  `snapshot_rate_per_km` DECIMAL(12,4) NULL,
                  `total_trips` INT UNSIGNED NOT NULL DEFAULT 0,
                  `tracked_distance_meters` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                  `eligible_distance_meters` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                  `approved_distance_meters` DECIMAL(14,2) NULL,
                  `mileage_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `other_expense_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `approved_other_expense_amount` DECIMAL(12,2) NULL,
                  `claim_total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                  `approved_total_amount` DECIMAL(12,2) NULL,
                  `employee_note` TEXT NULL,
                  `manager_note` TEXT NULL,
                  `submitted_at` DATETIME NULL,
                  `reviewed_at` DATETIME NULL,
                  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
                  `finance_handoff_at` DATETIME NULL,
                  `finance_reference` VARCHAR(120) NULL,
                  `created_by_user_id` BIGINT UNSIGNED NULL,
                  `updated_by_user_id` BIGINT UNSIGNED NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_fo_monthly_claim_employee_month` (`brand_id`, `employee_user_id`, `claim_month`),
                  KEY `idx_fo_monthly_claim_review` (`brand_id`, `manager_user_id`, `status`, `claim_month`),
                  KEY `idx_fo_monthly_claim_employee` (`brand_id`, `employee_user_id`, `claim_month`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_monthly_travel_claim_lines` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_id` BIGINT UNSIGNED NOT NULL,
                  `assignment_id` BIGINT UNSIGNED NOT NULL,
                  `assignment_day_id` BIGINT UNSIGNED NULL,
                  `tracking_session_id` BIGINT UNSIGNED NULL,
                  `trip_date` DATE NOT NULL,
                  `assignment_no_snapshot` VARCHAR(80) NULL,
                  `assignment_title_snapshot` VARCHAR(255) NULL,
                  `site_snapshot` VARCHAR(255) NULL,
                  `planned_distance_meters` DECIMAL(14,2) NULL,
                  `gps_distance_meters` DECIMAL(14,2) NULL,
                  `odometer_start` DECIMAL(14,2) NULL,
                  `odometer_end` DECIMAL(14,2) NULL,
                  `odometer_distance_meters` DECIMAL(14,2) NULL,
                  `odometer_start_proof_id` BIGINT UNSIGNED NULL,
                  `odometer_end_proof_id` BIGINT UNSIGNED NULL,
                  `employee_claimed_distance_meters` DECIMAL(14,2) NULL,
                  `manager_approved_distance_meters` DECIMAL(14,2) NULL,
                  `distance_status` VARCHAR(32) NOT NULL DEFAULT 'no_evidence',
                  `evidence_snapshot_json` LONGTEXT NULL,
                  `adjustment_reason` TEXT NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_fo_monthly_claim_day` (`claim_id`, `assignment_day_id`),
                  KEY `idx_fo_monthly_line_claim` (`brand_id`, `claim_id`),
                  KEY `idx_fo_monthly_line_assignment` (`brand_id`, `assignment_id`, `trip_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_monthly_travel_claim_expenses` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_id` BIGINT UNSIGNED NOT NULL,
                  `claim_line_id` BIGINT UNSIGNED NULL,
                  `expense_date` DATE NOT NULL,
                  `category` VARCHAR(80) NOT NULL,
                  `amount` DECIMAL(12,2) NOT NULL,
                  `approved_amount` DECIMAL(12,2) NULL,
                  `currency` VARCHAR(8) NOT NULL DEFAULT 'INR',
                  `note` TEXT NULL,
                  `source_proof_id` BIGINT UNSIGNED NULL,
                  `status` VARCHAR(32) NOT NULL DEFAULT 'submitted',
                  `review_note` TEXT NULL,
                  `created_by_user_id` BIGINT UNSIGNED NULL,
                  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
                  `reviewed_at` DATETIME NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_monthly_expense_claim` (`brand_id`, `claim_id`, `status`),
                  KEY `idx_fo_monthly_expense_line` (`brand_id`, `claim_line_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `hrms_field_monthly_travel_claim_events` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_id` BIGINT UNSIGNED NOT NULL,
                  `event_key` VARCHAR(80) NOT NULL,
                  `event_message` VARCHAR(255) NOT NULL,
                  `actor_user_id` BIGINT UNSIGNED NULL,
                  `metadata_json` LONGTEXT NULL,
                  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_fo_monthly_claim_events` (`brand_id`, `claim_id`, `id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
            );
            if (!$this->safeColumnExists('hrms_field_travel_budget_requests', 'travel_mode')) {
                $this->executeStatement(
                    "ALTER TABLE `hrms_field_travel_budget_requests`
                     ADD COLUMN `travel_mode` VARCHAR(40) NULL AFTER `reason`"
                );
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claims', 'advance_received_amount')) {
                $this->executeStatement(
                    "ALTER TABLE `hrms_field_monthly_travel_claims`
                     ADD COLUMN `advance_received_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `other_expense_amount`"
                );
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claims', 'net_settlement_amount')) {
                $this->executeStatement(
                    "ALTER TABLE `hrms_field_monthly_travel_claims`
                     ADD COLUMN `net_settlement_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `claim_total_amount`"
                );
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claim_expenses', 'vendor_name')) {
                $this->executeStatement(
                    "ALTER TABLE `hrms_field_monthly_travel_claim_expenses`
                     ADD COLUMN `vendor_name` VARCHAR(160) NULL AFTER `note`"
                );
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claim_expenses', 'invoice_number')) {
                $this->executeStatement(
                    "ALTER TABLE `hrms_field_monthly_travel_claim_expenses`
                     ADD COLUMN `invoice_number` VARCHAR(80) NULL AFTER `vendor_name`"
                );
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claim_lines', 'odometer_start_proof_id')) {
                $this->executeStatement('ALTER TABLE `hrms_field_monthly_travel_claim_lines` ADD COLUMN `odometer_start_proof_id` BIGINT UNSIGNED NULL AFTER `odometer_distance_meters`');
            }
            if (!$this->safeColumnExists('hrms_field_monthly_travel_claim_lines', 'odometer_end_proof_id')) {
                $this->executeStatement('ALTER TABLE `hrms_field_monthly_travel_claim_lines` ADD COLUMN `odometer_end_proof_id` BIGINT UNSIGNED NULL AFTER `odometer_start_proof_id`');
            }
            $profiles = $this->fieldTable('profiles');
            if ($this->safeTableExists($profiles) && !$this->safeColumnExists($profiles, 'travel_policy_id')) {
                $this->executeStatement(
                    "ALTER TABLE `{$profiles}` ADD COLUMN `travel_policy_id` BIGINT UNSIGNED NULL AFTER `default_radius_meters`"
                );
            }
            $this->schemaReady = true;
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function listPolicies(int $brandId): array
    {
        $this->ensureSchema();
        return $this->fetchAll(
            "SELECT * FROM hrms_field_travel_policies
             WHERE brand_id = ?
             ORDER BY is_default DESC, status = 'active' DESC, policy_name ASC",
            array($brandId)
        );
    }

    public function getPolicyById(int $brandId, int $policyId): array
    {
        $this->ensureSchema();
        if ($policyId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            'SELECT * FROM hrms_field_travel_policies WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $policyId)
        );
        return is_array($row) ? $row : array();
    }

    public function getDefaultPolicy(int $brandId): array
    {
        $this->ensureSchema();
        $row = $this->fetchOne(
            "SELECT * FROM hrms_field_travel_policies
             WHERE brand_id = ? AND status = 'active' AND is_default = 1
             ORDER BY id ASC LIMIT 1",
            array($brandId)
        );
        if (!empty($row)) {
            return $row;
        }
        return $this->fetchOne(
            "SELECT * FROM hrms_field_travel_policies
             WHERE brand_id = ? AND status = 'active'
             ORDER BY id ASC LIMIT 1",
            array($brandId)
        );
    }

    public function resolveEmployeePolicy(int $brandId, int $employeeUserId): array
    {
        $this->ensureSchema();
        $profiles = $this->fieldTable('profiles');
        if ($this->safeTableExists($profiles) && $this->safeColumnExists($profiles, 'travel_policy_id')) {
            $profile = $this->fetchOne(
                "SELECT travel_policy_id FROM {$profiles}
                 WHERE brand_id = ? AND user_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $employeeUserId)
            );
            $policyId = (int) ($profile['travel_policy_id'] ?? 0);
            if ($policyId > 0) {
                $policy = $this->getPolicyById($brandId, $policyId);
                if (!empty($policy) && (string) ($policy['status'] ?? '') === 'active') {
                    return $policy;
                }
            }
        }
        return $this->getDefaultPolicy($brandId);
    }

    public function savePolicy(int $brandId, array $data, int $actorUserId): array
    {
        $this->ensureSchema();
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['policy_name'] ?? ''));
        if ($name === '') {
            return array('success' => false, 'message' => 'Policy name is required.');
        }

        $method = $this->cleanValue(
            $data['calculation_method'] ?? 'per_km',
            array('per_km', 'fuel_formula', 'manual'),
            'per_km'
        );
        $fuelType = $this->normalizeFuelEnergyType($data['fuel_energy_type'] ?? 'petrol');
        $isDefault = !empty($data['is_default']) ? 1 : 0;
        $status = $this->cleanValue($data['status'] ?? 'active', array('active', 'inactive'), 'active');

        $payload = array(
            'policy_name' => $name,
            'calculation_method' => $method,
            'fuel_energy_type' => $fuelType,
            'vehicle_type' => $this->nullIfEmpty($data['vehicle_type'] ?? null),
            'rate_per_km' => $this->moneyOrNull($data['rate_per_km'] ?? null),
            'mileage_km_per_liter' => $this->moneyOrNull($data['mileage_km_per_liter'] ?? null),
            'fuel_price_per_liter' => $this->moneyOrNull($data['fuel_price_per_liter'] ?? null),
            'currency' => strtoupper(substr(trim((string) ($data['currency'] ?? 'INR')), 0, 8)) ?: 'INR',
            'is_default' => $isDefault,
            'status' => $status,
            'effective_from' => $this->nullIfEmpty($data['effective_from'] ?? null),
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        );

        if ($method === 'per_km' && ($payload['rate_per_km'] === null || $payload['rate_per_km'] < 0)) {
            return array('success' => false, 'message' => 'Rate per km is required for per-km policies.');
        }
        if ($method === 'fuel_formula') {
            if ($payload['mileage_km_per_liter'] === null || $payload['mileage_km_per_liter'] <= 0) {
                return array('success' => false, 'message' => 'Mileage (km/L) is required for fuel formula policies.');
            }
            if ($payload['fuel_price_per_liter'] === null || $payload['fuel_price_per_liter'] < 0) {
                return array('success' => false, 'message' => 'Fuel price per liter is required for fuel formula policies.');
            }
        }

        if ($isDefault) {
            $this->executeStatement(
                'UPDATE hrms_field_travel_policies SET is_default = 0, updated_at = ? WHERE brand_id = ? AND is_default = 1',
                array($this->now(), $brandId)
            );
        }

        if ($id > 0) {
            $existing = $this->getPolicyById($brandId, $id);
            if (empty($existing)) {
                return array('success' => false, 'message' => 'Travel policy not found.');
            }
            $ok = $this->updateRows('hrms_field_travel_policies', $payload, array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                return array('success' => false, 'message' => 'Unable to update travel policy.');
            }
            $this->addBudgetEvent($brandId, 0, 'travel.policy.updated', 'Travel policy updated', $actorUserId, array(
                'policy_id' => $id,
                'before' => $existing,
                'after' => $payload,
            ));
            return array('success' => true, 'id' => $id, 'policy' => $this->getPolicyById($brandId, $id));
        }

        $payload['brand_id'] = $brandId;
        $payload['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow('hrms_field_travel_policies', $payload);
        if ($newId <= 0) {
            return array('success' => false, 'message' => 'Unable to create travel policy.');
        }
        $this->addBudgetEvent($brandId, 0, 'travel.policy.created', 'Travel policy created', $actorUserId, array(
            'policy_id' => $newId,
            'policy' => $payload,
        ));
        return array('success' => true, 'id' => $newId, 'policy' => $this->getPolicyById($brandId, $newId));
    }

    public function assignPolicyToEmployee(int $brandId, int $employeeUserId, $policyId, int $actorUserId): array
    {
        $this->ensureSchema();
        $profiles = $this->fieldTable('profiles');
        if (!$this->safeTableExists($profiles) || !$this->safeColumnExists($profiles, 'travel_policy_id')) {
            return array('success' => false, 'message' => 'Field Agent profiles do not support travel policy yet.');
        }
        if ($employeeUserId <= 0 || !$this->employeeBelongsToBrand($brandId, $employeeUserId)) {
            return array('success' => false, 'message' => 'Employee not found.');
        }
        $policyId = $policyId === null || $policyId === '' ? 0 : (int) $policyId;
        if ($policyId > 0) {
            $policy = $this->getPolicyById($brandId, $policyId);
            if (empty($policy) || (string) ($policy['status'] ?? '') !== 'active') {
                return array('success' => false, 'message' => 'Active travel policy is required.');
            }
        }
        $existing = $this->fetchOne(
            "SELECT id, travel_policy_id FROM {$profiles} WHERE brand_id = ? AND user_id = ? LIMIT 1",
            array($brandId, $employeeUserId)
        );
        if (empty($existing['id'])) {
            return array('success' => false, 'message' => 'Field Agent profile not found.');
        }
        $before = (int) ($existing['travel_policy_id'] ?? 0);
        $ok = $this->updateRows(
            $profiles,
            array(
                'travel_policy_id' => $policyId > 0 ? $policyId : null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $this->now(),
            ),
            array('id' => (int) $existing['id'], 'brand_id' => $brandId)
        );
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to assign travel policy.');
        }
        $this->addBudgetEvent($brandId, 0, 'travel.policy.employee_assigned', 'Employee travel policy changed', $actorUserId, array(
            'employee_user_id' => $employeeUserId,
            'before_policy_id' => $before,
            'after_policy_id' => $policyId,
        ));
        return array('success' => true, 'employee_user_id' => $employeeUserId, 'travel_policy_id' => $policyId > 0 ? $policyId : null);
    }

    /**
     * Preferred Actual Eligible Distance:
     * 1) road-matched actual meters when available
     * 2) filtered GPS actual meters
     * Planned is never treated as actual.
     */
    public function resolveAssignmentDistance(int $brandId, int $assignmentId): array
    {
        $summary = $this->getRouteSummaryForAssignment($brandId, $assignmentId);
        $top = is_array($summary['summary'] ?? null) ? $summary['summary'] : array();
        $planned = $this->moneyOrNull($top['planned_route_distance_meters'] ?? null);
        $matched = $this->moneyOrNull($top['actual_route_matched_distance_meters'] ?? null);
        $raw = $this->moneyOrNull($top['distance_meters'] ?? null);
        $isMatched = !empty($top['actual_route_is_road_matched']);

        $actual = null;
        $quality = 'estimated';
        if ($isMatched && $matched !== null && $matched > 0) {
            $actual = $matched;
            $quality = 'verified';
        } elseif ($raw !== null && $raw > 0) {
            $actual = $raw;
            $quality = 'verified';
        }

        $diagnostics = is_array($summary['diagnostics'] ?? null) ? $summary['diagnostics'] : array();
        foreach ($diagnostics as $item) {
            $code = (string) ($item['code'] ?? '');
            if (in_array($code, array('large_gps_gap', 'sparse_route', 'impossible_jump', 'insufficient_locations'), true)) {
                $quality = 'needs_review';
                break;
            }
        }
        if ($actual === null && $planned !== null && $planned > 0) {
            $quality = 'estimated';
        }

        return array(
            'assignment_id' => $assignmentId,
            'planned_distance_meters' => $planned,
            'actual_distance_meters' => $actual,
            'raw_gps_distance_meters' => $raw,
            'road_matched_distance_meters' => $matched,
            'actual_route_is_road_matched' => $isMatched ? 1 : 0,
            'distance_quality' => $quality,
            'eligible_distance_meters' => $actual !== null ? $actual : $planned,
            'eligible_is_estimated' => $actual === null ? 1 : 0,
            'summary' => $top,
            'destination' => $summary['destination'] ?? array(),
            'work_presence_excluded' => 1,
        );
    }

    public function calculateAmount(array $policy, $distanceMeters): array
    {
        $distanceMeters = $this->moneyOrNull($distanceMeters);
        if ($distanceMeters === null || $distanceMeters < 0) {
            return array(
                'success' => false,
                'message' => 'Travel policy not configured or distance unavailable.',
                'estimated_amount' => null,
                'distance_km' => null,
            );
        }
        if (empty($policy)) {
            return array(
                'success' => false,
                'message' => 'Travel policy not configured',
                'estimated_amount' => null,
                'distance_km' => round($distanceMeters / 1000, 3),
            );
        }

        $distanceKm = round($distanceMeters / 1000, 3);
        $method = (string) ($policy['calculation_method'] ?? 'per_km');
        $currency = (string) ($policy['currency'] ?? 'INR');
        $amount = null;
        $detail = array();

        if ($method === 'fuel_formula') {
            $mileage = $this->moneyOrNull($policy['mileage_km_per_liter'] ?? null);
            $price = $this->moneyOrNull($policy['fuel_price_per_liter'] ?? null);
            if ($mileage === null || $mileage <= 0 || $price === null) {
                return array('success' => false, 'message' => 'Travel policy not configured', 'estimated_amount' => null, 'distance_km' => $distanceKm);
            }
            $liters = round($distanceKm / $mileage, 4);
            $amount = $this->roundMoney($liters * $price);
            $detail = array(
                'mileage_km_per_liter' => $mileage,
                'fuel_price_per_liter' => $price,
                'fuel_liters' => $liters,
                'formula' => '(distance_km / mileage) * fuel_price',
            );
        } else {
            // per_km / manual / electric-other default to per-km rate
            $rate = $this->moneyOrNull($policy['rate_per_km'] ?? null);
            if ($rate === null) {
                return array('success' => false, 'message' => 'Travel policy not configured', 'estimated_amount' => null, 'distance_km' => $distanceKm);
            }
            $amount = $this->roundMoney($distanceKm * $rate);
            $detail = array('rate_per_km' => $rate, 'formula' => 'distance_km * rate_per_km');
            $method = 'per_km';
        }

        if ($amount === null) {
            return array('success' => false, 'message' => 'Travel policy not configured', 'estimated_amount' => null, 'distance_km' => $distanceKm);
        }

        return array(
            'success' => true,
            'estimated_amount' => $amount,
            'distance_km' => $distanceKm,
            'distance_meters' => $distanceMeters,
            'currency' => $currency,
            'calculation_method' => $method,
            'detail' => $detail,
            'policy_id' => (int) ($policy['id'] ?? 0),
            'policy_name' => (string) ($policy['policy_name'] ?? ''),
        );
    }

    public function buildAssignmentBudgetPreview(int $brandId, int $assignmentId, int $actorUserId): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Assignment not found.');
        }
        $employeeId = (int) ($assignment['employee_user_id'] ?? 0);
        if ($actorUserId > 0 && $employeeId !== $actorUserId) {
            // Managers/admins may preview; ownership checked by API guards.
        }
        $policy = $this->resolveEmployeePolicy($brandId, $employeeId);
        $distance = $this->resolveAssignmentDistance($brandId, $assignmentId);
        $requestBasis = $this->resolveRequestDistanceBasis($assignment, $distance);
        $calc = $this->calculateAmount($policy, $requestBasis['distance_meters']);
        $open = $this->findOpenRequestForAssignment($brandId, $assignmentId, $employeeId);
        if (!empty($open['id'])) {
            $open = $this->getRequestById($brandId, (int) $open['id']);
        }
        $latest = $this->getLatestRequestForAssignment($brandId, $assignmentId, $employeeId);
        if (!empty($latest['id'])) {
            $latest = $this->getRequestById($brandId, (int) $latest['id']);
        }

        return array(
            'success' => true,
            'assignment' => array(
                'id' => (int) ($assignment['id'] ?? 0),
                'assignment_no' => (string) ($assignment['assignment_no'] ?? ''),
                'title' => (string) ($assignment['title'] ?? ''),
                'site_name' => (string) ($assignment['site_name'] ?? ''),
                'destination_address' => (string) ($assignment['destination_address'] ?? ''),
                'assignment_date' => (string) ($assignment['assignment_date'] ?? ''),
                'employee_user_id' => $employeeId,
                'status' => (string) ($assignment['status'] ?? ''),
            ),
            'policy' => !empty($policy) ? $this->publicPolicy($policy) : null,
            'distance' => $distance,
            'request_basis' => $requestBasis,
            'calculation' => $calc,
            // Encode missing request rows as null, not an empty array. JavaScript
            // treats [] as truthy, which can otherwise create a false duplicate warning.
            'open_request' => !empty($open['id']) ? $open : null,
            'latest_request' => !empty($latest['id']) ? $latest : null,
            'policy_label' => $this->policyLabel($policy),
        );
    }

    /**
     * Budget requests raised before/during work are advances, so they use the
     * planned route distance. Actual/eligible tracked distance is used only
     * after the work session has been ended/submitted.
     */
    protected function resolveRequestDistanceBasis(array $assignment, array $distance): array
    {
        $status = strtolower(trim((string) ($assignment['status'] ?? '')));
        $planned = $this->moneyOrNull($distance['planned_distance_meters'] ?? null);
        $actual = $this->moneyOrNull($distance['actual_distance_meters'] ?? null);
        $eligible = $this->moneyOrNull($distance['eligible_distance_meters'] ?? null);

        $afterWorkStatuses = array('work_completed', 'submitted', 'manager_review', 'approved', 'rejected', 'completed');
        $afterWork = in_array($status, $afterWorkStatuses, true);

        if (!$afterWork && $planned !== null && $planned > 0) {
            return array(
                'type' => 'planned',
                'label' => 'Planned Distance',
                'distance_meters' => $planned,
                'is_estimated' => 1,
                'assignment_status' => $status,
            );
        }

        if ($afterWork && $actual !== null && $actual > 0) {
            return array(
                'type' => 'actual_eligible',
                'label' => 'Actual Tracked / Eligible Distance',
                'distance_meters' => $eligible !== null && $eligible > 0 ? $eligible : $actual,
                'is_estimated' => 0,
                'assignment_status' => $status,
            );
        }

        if ($planned !== null && $planned > 0) {
            return array(
                'type' => 'planned',
                'label' => 'Planned Distance',
                'distance_meters' => $planned,
                'is_estimated' => 1,
                'assignment_status' => $status,
            );
        }

        if ($actual !== null && $actual > 0) {
            return array(
                'type' => $afterWork ? 'actual_eligible' : 'actual_to_date',
                'label' => $afterWork ? 'Actual Tracked / Eligible Distance' : 'Tracked Distance So Far',
                'distance_meters' => $eligible !== null && $eligible > 0 ? $eligible : $actual,
                'is_estimated' => $afterWork ? 0 : 1,
                'assignment_status' => $status,
            );
        }

        return array(
            'type' => 'unavailable',
            'label' => 'Distance unavailable',
            'distance_meters' => null,
            'is_estimated' => 1,
            'assignment_status' => $status,
        );
    }

    public function submitRequest(int $brandId, array $data, int $actorUserId): array
    {
        $this->ensureSchema();
        $assignmentId = (int) ($data['assignment_id'] ?? 0);
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Assignment not found.');
        }
        $employeeId = (int) ($assignment['employee_user_id'] ?? 0);
        if ($employeeId !== $actorUserId) {
            return array('success' => false, 'message' => 'You can only request travel budget for your own assignments.');
        }

        $open = $this->findOpenRequestForAssignment($brandId, $assignmentId, $employeeId);
        if (!empty($open)) {
            return array('success' => false, 'message' => 'An open travel budget request already exists for this assignment.', 'request' => $open);
        }

        $itemsProvided = array_key_exists('budget_items', $data);
        $items = $itemsProvided ? $this->normaliseBudgetItems($data['budget_items']) : array();
        if ($itemsProvided && empty($items['success'])) {
            return array('success' => false, 'message' => (string) ($items['message'] ?? 'Budget items are invalid.'));
        }
        $requested = $itemsProvided ? $items['total'] : $this->moneyOrNull($data['requested_amount'] ?? null);
        if ($requested === null || $requested < 0 || ($itemsProvided && empty($items['items']))) {
            return array('success' => false, 'message' => $itemsProvided ? 'Add at least one valid estimated item.' : 'Requested amount must be zero or greater.');
        }
        $documentIds = $this->normaliseDocumentIds($data['document_ids'] ?? array());
        if ($documentIds === null) {
            return array('success' => false, 'message' => 'Supporting documents are invalid.');
        }

        $policy = $this->resolveEmployeePolicy($brandId, $employeeId);
        $distance = $this->resolveAssignmentDistance($brandId, $assignmentId);
        $requestBasis = $this->resolveRequestDistanceBasis($assignment, $distance);
        $calc = $this->calculateAmount($policy, $requestBasis['distance_meters']);
        $estimated = isset($calc['estimated_amount']) ? $this->moneyOrNull($calc['estimated_amount']) : null;

        $payload = array(
            'brand_id' => $brandId,
            'assignment_id' => $assignmentId,
            'employee_user_id' => $employeeId,
            'manager_user_id' => $this->positiveInt($assignment['manager_user_id'] ?? null) ?: null,
            'request_type' => 'assignment_travel_budget',
            'status' => 'submitted',
            'travel_policy_id' => !empty($policy['id']) ? (int) $policy['id'] : null,
            'snapshot_calculation_method' => (string) ($policy['calculation_method'] ?? ''),
            'snapshot_fuel_energy_type' => (string) ($policy['fuel_energy_type'] ?? ''),
            'snapshot_vehicle_type' => $this->nullIfEmpty($policy['vehicle_type'] ?? null),
            'snapshot_rate_per_km' => $this->moneyOrNull($policy['rate_per_km'] ?? null),
            'snapshot_mileage_km_per_liter' => $this->moneyOrNull($policy['mileage_km_per_liter'] ?? null),
            'snapshot_fuel_price_per_liter' => $this->moneyOrNull($policy['fuel_price_per_liter'] ?? null),
            'snapshot_currency' => (string) ($policy['currency'] ?? 'INR'),
            'planned_distance_meters' => $distance['planned_distance_meters'],
            'actual_distance_meters' => $distance['actual_distance_meters'],
            // Snapshot the distance basis used when the employee requested the advance.
            // This intentionally stays stable even if the assignment later travels farther/shorter.
            'approved_distance_meters' => $this->moneyOrNull($requestBasis['distance_meters'] ?? null),
            'distance_quality' => !empty($requestBasis['is_estimated'])
                ? 'estimated'
                : (string) ($distance['distance_quality'] ?? 'estimated'),
            'estimated_amount' => $estimated,
            'requested_amount' => $this->roundMoney($requested),
            'reason' => $this->nullIfEmpty($data['reason'] ?? ($data['purpose'] ?? null)),
            'created_by_user_id' => $actorUserId,
            'updated_by_user_id' => $actorUserId,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        if ($this->safeColumnExists('hrms_field_travel_budget_requests', 'travel_mode')) {
            $payload['travel_mode'] = $this->normaliseTravelMode($data['travel_mode'] ?? null);
        }

        $this->db->begin_transaction();
        try {
            $id = $this->insertRow('hrms_field_travel_budget_requests', $payload);
            if ($id <= 0) {
                throw new \RuntimeException('Request insert failed.');
            }
            if ($itemsProvided) {
                foreach ($items['items'] as $i => $item) {
                    if ($this->insertRow('hrms_field_travel_budget_request_items', array(
                        'brand_id' => $brandId, 'request_id' => $id, 'category' => $item['category'],
                        'description' => $this->nullIfEmpty($item['description']), 'estimated_amount' => $item['estimated_amount'],
                        'sort_order' => $i, 'created_by_user_id' => $actorUserId, 'created_at' => $this->now(),
                    )) <= 0) { throw new \RuntimeException('Item insert failed.'); }
                }
            }
            if (!$this->attachDraftDocuments($brandId, $id, $assignmentId, $employeeId, $documentIds)) {
                throw new \RuntimeException('Document ownership check failed.');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            log_message('error', 'HRMS travel budget submission failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to submit travel budget request.');
        }
        $this->addBudgetEvent($brandId, $id, 'travel.budget.submitted', 'Travel budget request submitted', $actorUserId, array(
            'requested_amount' => $payload['requested_amount'],
            'estimated_amount' => $estimated,
            'assignment_id' => $assignmentId,
            'distance_basis' => (string) ($requestBasis['type'] ?? ''),
            'basis_distance_meters' => $this->moneyOrNull($requestBasis['distance_meters'] ?? null),
            'item_count' => $itemsProvided ? count($items['items']) : 0,
            'document_count' => count($documentIds),
        ));
        return array('success' => true, 'id' => $id, 'request' => $this->getRequestById($brandId, $id));
    }

    public function reviewRequest(int $brandId, int $requestId, array $data, int $actorUserId, bool $isAdmin): array
    {
        $this->ensureSchema();
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request)) {
            return array('success' => false, 'message' => 'Request not found.');
        }
        if (!$this->canManageEmployeeBudget($brandId, $actorUserId, (int) $request['employee_user_id'], $isAdmin)) {
            return array('success' => false, 'message' => 'You are not authorized to review this request.');
        }
        if ((string) ($request['status'] ?? '') !== 'submitted') {
            return array('success' => false, 'message' => 'Only submitted requests can be approved or rejected.');
        }

        $decision = $this->cleanValue($data['decision'] ?? '', array('approved', 'rejected'), '');
        if ($decision === '') {
            return array('success' => false, 'message' => 'Decision must be approved or rejected.');
        }

        $note = trim((string) ($data['manager_note'] ?? ($data['note'] ?? '')));
        $approvedAmount = $this->moneyOrNull($data['approved_amount'] ?? ($request['requested_amount'] ?? null));
        if ($decision === 'approved') {
            if ($approvedAmount === null || $approvedAmount < 0) {
                return array('success' => false, 'message' => 'Approved amount must be zero or greater.');
            }
            $requested = $this->moneyOrNull($request['requested_amount'] ?? null);
            if ($requested !== null && abs($approvedAmount - $requested) > 0.009 && $note === '') {
                return array('success' => false, 'message' => 'Manager note is required when changing the approved amount.');
            }
        }

        $payload = array(
            'status' => $decision,
            'manager_note' => $this->nullIfEmpty($note),
            'reviewed_at' => $this->now(),
            'reviewed_by_user_id' => $actorUserId,
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        );
        if ($decision === 'approved') {
            $payload['approved_amount'] = $this->roundMoney($approvedAmount);
            if ($this->moneyOrNull($request['approved_distance_meters'] ?? null) === null) {
                $payload['approved_distance_meters'] = $this->moneyOrNull($request['actual_distance_meters'] ?? ($request['planned_distance_meters'] ?? null));
            }
        }

        $ok = $this->updateRows('hrms_field_travel_budget_requests', $payload, array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to update request.');
        }
        $eventKey = $decision === 'approved' ? 'travel.budget.approved' : 'travel.budget.rejected';
        $this->addBudgetEvent($brandId, $requestId, $eventKey, 'Travel budget request ' . $decision, $actorUserId, array(
            'previous_status' => 'submitted',
            'new_status' => $decision,
            'approved_amount' => $payload['approved_amount'] ?? null,
            'manager_note' => $note,
        ));
        return array('success' => true, 'request' => $this->getRequestById($brandId, $requestId));
    }

    public function markAllocated(int $brandId, int $requestId, array $data, int $actorUserId, bool $isAdmin): array
    {
        $this->ensureSchema();
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request)) {
            return array('success' => false, 'message' => 'Request not found.');
        }
        if (!$this->canManageEmployeeBudget($brandId, $actorUserId, (int) $request['employee_user_id'], $isAdmin)) {
            return array('success' => false, 'message' => 'You are not authorized to allocate this request.');
        }
        if ((string) ($request['status'] ?? '') !== 'approved') {
            return array('success' => false, 'message' => 'Only approved requests can be marked as Budget Allocated.');
        }

        $allocated = $this->moneyOrNull($data['allocated_amount'] ?? ($request['approved_amount'] ?? null));
        if ($allocated === null || $allocated < 0) {
            return array('success' => false, 'message' => 'Allocated amount must be zero or greater.');
        }

        $payload = array(
            'status' => 'allocated',
            'allocated_amount' => $this->roundMoney($allocated),
            'allocated_at' => $this->nullableDateTime($data['allocated_at'] ?? null) ?: $this->now(),
            'allocated_by_user_id' => $actorUserId,
            'allocation_reference' => $this->nullIfEmpty($data['allocation_reference'] ?? ($data['reference'] ?? null)),
            'allocation_note' => $this->nullIfEmpty($data['allocation_note'] ?? ($data['note'] ?? null)),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        );
        $ok = $this->updateRows('hrms_field_travel_budget_requests', $payload, array('id' => $requestId, 'brand_id' => $brandId));
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to mark budget allocated.');
        }
        $this->addBudgetEvent($brandId, $requestId, 'travel.budget.allocated', 'Travel budget marked allocated', $actorUserId, array(
            'previous_status' => 'approved',
            'new_status' => 'allocated',
            'allocated_amount' => $payload['allocated_amount'],
            'allocation_reference' => $payload['allocation_reference'],
        ));
        return array('success' => true, 'request' => $this->getRequestById($brandId, $requestId));
    }

    public function getRequestById(int $brandId, int $requestId): array
    {
        $this->ensureSchema();
        if ($requestId <= 0) {
            return array();
        }
        $users = $this->tableName('users');
        $assignments = $this->fieldTable('assignments');
        $request = $this->fetchOne(
            "SELECT r.*,
                    u.display_name AS employee_name,
                    u.employee_code,
                    a.assignment_no,
                    a.title AS assignment_title,
                    a.site_name,
                    a.destination_address,
                    a.assignment_date
             FROM hrms_field_travel_budget_requests r
             LEFT JOIN {$users} u ON u.id = r.employee_user_id AND u.brand_id = r.brand_id
             LEFT JOIN {$assignments} a ON a.id = r.assignment_id AND a.brand_id = r.brand_id
             WHERE r.brand_id = ? AND r.id = ?
             LIMIT 1",
            array($brandId, $requestId)
        );
        if (empty($request)) {
            return array();
        }
        $request['budget_items'] = $this->getBudgetItems($brandId, $requestId);
        $request['supporting_documents'] = $this->getBudgetDocuments($brandId, $requestId);
        return $request;
    }

    /**
     * Scoped request detail for employee owner or authorized manager.
     */
    public function getScopedRequestDetail(int $brandId, int $requestId, int $actorUserId, bool $isAdmin, bool $canManageTeam): array
    {
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request)) {
            return array('success' => false, 'message' => 'Travel budget request not found.');
        }
        $employeeId = (int) ($request['employee_user_id'] ?? 0);
        $isOwner = $employeeId === $actorUserId;
        $canManage = $canManageTeam && $this->canManageEmployeeBudget($brandId, $actorUserId, $employeeId, $isAdmin);
        if (!$isOwner && !$canManage && !$isAdmin) {
            return array('success' => false, 'message' => 'Travel budget request not found.');
        }
        $request['events'] = $this->fetchAll(
            "SELECT id, event_key, event_message, actor_user_id, metadata_json, created_at
             FROM hrms_field_travel_budget_events
             WHERE brand_id = ? AND request_id = ?
             ORDER BY id ASC",
            array($brandId, $requestId)
        );
        return array('success' => true, 'request' => $request);
    }

    /**
     * Authenticated document row for stream/download (owner or managing manager).
     */
    public function getBudgetDocumentForAccess(int $brandId, int $documentId, int $actorUserId, bool $isAdmin, bool $canManageTeam): array
    {
        $this->ensureSchema();
        $doc = $this->fetchOne(
            'SELECT * FROM hrms_field_travel_budget_request_documents WHERE id = ? AND brand_id = ? LIMIT 1',
            array($documentId, $brandId)
        );
        if (empty($doc)) {
            return array();
        }
        $employeeId = (int) ($doc['employee_user_id'] ?? 0);
        if ($employeeId === $actorUserId) {
            return $doc;
        }
        if (($isAdmin || $canManageTeam) && $this->canManageEmployeeBudget($brandId, $actorUserId, $employeeId, $isAdmin)) {
            return $doc;
        }
        return array();
    }

    public function createDraftDocument(int $brandId, int $assignmentId, int $employeeUserId, array $file): array
    {
        $this->ensureSchema();
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment) || (int) ($assignment['employee_user_id'] ?? 0) !== $employeeUserId) {
            return array('success' => false, 'message' => 'Field Work is not available for this document.');
        }
        $id = $this->insertRow('hrms_field_travel_budget_request_documents', array(
            'brand_id' => $brandId, 'assignment_id' => $assignmentId, 'employee_user_id' => $employeeUserId,
            'linked_category' => $this->nullIfEmpty($file['linked_category'] ?? null),
            'file_original_name' => (string) $file['file_original_name'], 'file_stored_name' => (string) $file['file_stored_name'],
            'file_mime' => (string) $file['file_mime'], 'file_size' => (int) $file['file_size'],
            'file_path' => (string) $file['file_path'], 'file_hash' => $this->nullIfEmpty($file['file_hash'] ?? null), 'created_at' => $this->now(),
        ));
        if ($id <= 0) return array('success' => false, 'message' => 'Unable to save supporting document.');
        return array('success' => true, 'document' => $this->publicBudgetDocument($this->fetchOne('SELECT * FROM hrms_field_travel_budget_request_documents WHERE id = ? AND brand_id = ?', array($id, $brandId))));
    }

    public function removeDraftDocument(int $brandId, int $documentId, int $employeeUserId): array
    {
        $this->ensureSchema();
        $doc = $this->fetchOne('SELECT * FROM hrms_field_travel_budget_request_documents WHERE id = ? AND brand_id = ? AND employee_user_id = ? AND request_id IS NULL LIMIT 1', array($documentId, $brandId, $employeeUserId));
        if (empty($doc)) return array('success' => false, 'message' => 'Supporting document not found.');
        if (!$this->executeStatement('DELETE FROM hrms_field_travel_budget_request_documents WHERE id = ? AND brand_id = ? AND employee_user_id = ? AND request_id IS NULL', array($documentId, $brandId, $employeeUserId))) return array('success' => false, 'message' => 'Unable to remove supporting document.');
        return array('success' => true, 'document' => $doc);
    }

    public function getBudgetDocumentForEmployee(int $brandId, int $documentId, int $employeeUserId): array
    {
        $this->ensureSchema();
        return $this->fetchOne('SELECT * FROM hrms_field_travel_budget_request_documents WHERE id = ? AND brand_id = ? AND employee_user_id = ? LIMIT 1', array($documentId, $brandId, $employeeUserId));
    }

    protected function getBudgetItems(int $brandId, int $requestId): array { return $this->fetchAll('SELECT id, category, description, estimated_amount, sort_order FROM hrms_field_travel_budget_request_items WHERE brand_id = ? AND request_id = ? ORDER BY sort_order, id', array($brandId, $requestId)); }
    protected function getBudgetDocuments(int $brandId, int $requestId): array { $rows=$this->fetchAll('SELECT * FROM hrms_field_travel_budget_request_documents WHERE brand_id = ? AND request_id = ? ORDER BY id', array($brandId, $requestId)); foreach($rows as $i=>$row)$rows[$i]=$this->publicBudgetDocument($row); return $rows; }
    protected function publicBudgetDocument(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'file_original_name' => (string) ($row['file_original_name'] ?? ''),
            'file_mime' => (string) ($row['file_mime'] ?? ''),
            'file_size' => (int) ($row['file_size'] ?? 0),
            'linked_category' => (string) ($row['linked_category'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'download_available' => true,
        );
    }
    protected function attachDraftDocuments(int $brandId, int $requestId, int $assignmentId, int $employeeId, array $ids): bool { if(empty($ids))return true; $marks=implode(',',array_fill(0,count($ids),'?')); $rows=$this->fetchAll("SELECT id FROM hrms_field_travel_budget_request_documents WHERE brand_id = ? AND assignment_id = ? AND employee_user_id = ? AND request_id IS NULL AND id IN ({$marks})",array_merge(array($brandId,$assignmentId,$employeeId),$ids)); if(count($rows)!==count($ids))return false; return $this->executeStatement("UPDATE hrms_field_travel_budget_request_documents SET request_id = ? WHERE brand_id = ? AND assignment_id = ? AND employee_user_id = ? AND request_id IS NULL AND id IN ({$marks})",array_merge(array($requestId,$brandId,$assignmentId,$employeeId),$ids)); }
    protected function normaliseDocumentIds($raw): ?array { if(is_string($raw)){ $raw=json_decode($raw,true); } if($raw===null||$raw==='')return array(); if(!is_array($raw)||count($raw)>10)return null; $out=array(); foreach($raw as $id){$id=(int)$id;if($id<=0)return null;$out[$id]=$id;}return array_values($out); }
    protected function normaliseBudgetItems($raw): array { if(is_string($raw))$raw=json_decode($raw,true); if(!is_array($raw)||empty($raw)||count($raw)>30)return array('success'=>false,'message'=>'Add between one and 30 estimated items.'); $out=array();$total=0.0;foreach($raw as $item){if(!is_array($item))return array('success'=>false,'message'=>'Budget item is invalid.');$category=trim((string)($item['category']??''));$amount=$this->moneyOrNull($item['estimated_amount']??($item['amount']??null));$description=trim((string)($item['description']??''));if($category===''||strlen($category)>80||$amount===null||$amount<=0||strlen($description)>2000)return array('success'=>false,'message'=>'Each estimated item needs a category and positive amount.');$out[]=array('category'=>$category,'description'=>$description,'estimated_amount'=>$this->roundMoney($amount));$total+=$amount;}return array('success'=>true,'items'=>$out,'total'=>$this->roundMoney($total)); }

    /**
     * Allowed travel modes for budget requests (labels are UI concern).
     * @return array<int,string>
     */
    public function travelModeOptions(): array
    {
        return array(
            'own_vehicle',
            'company_vehicle',
            'taxi',
            'auto',
            'bus',
            'train',
            'metro',
            'flight',
            'other',
        );
    }

    protected function normaliseTravelMode($value): ?string
    {
        $mode = strtolower(trim((string) $value));
        $mode = str_replace(array('-', ' '), '_', $mode);
        if ($mode === 'cab' || $mode === 'taxi_cab') {
            $mode = 'taxi';
        }
        if ($mode === 'rickshaw' || $mode === 'auto_rickshaw') {
            $mode = 'auto';
        }
        if ($mode === 'public_transport') {
            $mode = 'bus';
        }
        if ($mode === '' || !in_array($mode, $this->travelModeOptions(), true)) {
            return null;
        }
        return $mode;
    }

    /**
     * Advance already allocated to the employee for assignments in the claim month.
     * Uses allocated budget requests only — never estimated/requested amounts.
     */
    public function resolveAdvanceReceivedForMonth(int $brandId, int $employeeUserId, string $claimMonthStart, array $assignmentIds = array()): float
    {
        $this->ensureSchema();
        $monthStart = $this->normalDate($claimMonthStart, date('Y-m-01'));
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $params = array($brandId, $employeeUserId, $monthStart, $monthEnd, $monthStart, $monthEnd);
        $assignmentSql = '';
        if (!empty($assignmentIds)) {
            $ids = array();
            foreach ($assignmentIds as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
            if (!empty($ids)) {
                $assignmentSql = ' OR assignment_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, array_values($ids));
            }
        }
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(allocated_amount), 0) AS total
             FROM hrms_field_travel_budget_requests
             WHERE brand_id = ?
               AND employee_user_id = ?
               AND status = 'allocated'
               AND allocated_amount IS NOT NULL
               AND (
                    (allocated_at IS NOT NULL AND DATE(allocated_at) BETWEEN ? AND ?)
                    OR (allocated_at IS NULL AND DATE(COALESCE(reviewed_at, created_at)) BETWEEN ? AND ?)
                    {$assignmentSql}
               )",
            $params
        );
        return $this->roundMoney($row['total'] ?? 0);
    }

    /**
     * Settlement basis only: mileage + eligible expenses - advance.
     * Does not create Finance payments or recoveries.
     *
     * @return array{eligible_total:float,advance_received:float,net_settlement:float}
     */
    public function computeMonthlySettlement(float $mileageAmount, float $expenseAmount, float $advanceReceived): array
    {
        $eligible = $this->roundMoney($mileageAmount + $expenseAmount);
        $advance = $this->roundMoney(max(0, $advanceReceived));
        return array(
            'eligible_total' => $eligible,
            'advance_received' => $advance,
            'net_settlement' => $this->roundMoney($eligible - $advance),
        );
    }

    public function listRequestsForEmployee(int $brandId, int $employeeUserId, int $assignmentId = 0): array
    {
        $this->ensureSchema();
        $sql = "SELECT *
                FROM hrms_field_travel_budget_requests
                WHERE brand_id = ?
                  AND employee_user_id = ?";
        $params = array($brandId, $employeeUserId);
        if ($assignmentId > 0) {
            $sql .= ' AND assignment_id = ?';
            $params[] = $assignmentId;
        }
        $sql .= ' ORDER BY id DESC LIMIT 50';
        $rows = $this->fetchAll($sql, $params);
        return $this->hydrateTravelRequestRows($brandId, $rows, false);
    }

    public function getEmployeeRequestDetail(int $brandId, int $requestId, int $employeeUserId): array
    {
        $this->ensureSchema();
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request) || (int) ($request['employee_user_id'] ?? 0) !== $employeeUserId) {
            return array('success' => false, 'message' => 'Travel budget request not found.');
        }
        $request['events'] = $this->fetchAll(
            "SELECT id, event_key, event_message, actor_user_id, metadata_json, created_at
             FROM hrms_field_travel_budget_events
             WHERE brand_id = ? AND request_id = ?
             ORDER BY id ASC",
            array($brandId, $requestId)
        );
        return array('success' => true, 'request' => $request);
    }

    public function updateEmployeeSubmittedRequest(int $brandId, int $requestId, array $data, int $employeeUserId): array
    {
        $this->ensureSchema();
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request) || (int) ($request['employee_user_id'] ?? 0) !== $employeeUserId) {
            return array('success' => false, 'message' => 'Travel budget request not found.');
        }
        if ((string) ($request['status'] ?? '') !== 'submitted') {
            return array('success' => false, 'message' => 'Only submitted requests can be edited before manager review.');
        }
        $requested = $this->moneyOrNull($data['requested_amount'] ?? null);
        if ($requested === null || $requested < 0) {
            return array('success' => false, 'message' => 'Requested amount must be zero or greater.');
        }
        $payload = array(
            'requested_amount' => $this->roundMoney($requested),
            'reason' => $this->nullIfEmpty($data['reason'] ?? null),
            'updated_by_user_id' => $employeeUserId,
            'updated_at' => $this->now(),
        );
        if (!$this->updateRow('hrms_field_travel_budget_requests', $payload, array('brand_id' => $brandId, 'id' => $requestId))) {
            return array('success' => false, 'message' => 'Unable to update travel budget request.');
        }
        $this->addBudgetEvent($brandId, $requestId, 'travel.budget.employee_updated', 'Employee updated submitted travel budget request', $employeeUserId, array(
            'previous_requested_amount' => $request['requested_amount'] ?? null,
            'requested_amount' => $payload['requested_amount'],
        ));
        return array('success' => true, 'request' => $this->getRequestById($brandId, $requestId));
    }

    public function cancelEmployeeSubmittedRequest(int $brandId, int $requestId, int $employeeUserId): array
    {
        $this->ensureSchema();
        $request = $this->getRequestById($brandId, $requestId);
        if (empty($request) || (int) ($request['employee_user_id'] ?? 0) !== $employeeUserId) {
            return array('success' => false, 'message' => 'Travel budget request not found.');
        }
        if ((string) ($request['status'] ?? '') !== 'submitted') {
            return array('success' => false, 'message' => 'Only submitted requests can be cancelled before manager review.');
        }
        $payload = array(
            'status' => 'cancelled',
            'updated_by_user_id' => $employeeUserId,
            'updated_at' => $this->now(),
        );
        if (!$this->updateRow('hrms_field_travel_budget_requests', $payload, array('brand_id' => $brandId, 'id' => $requestId))) {
            return array('success' => false, 'message' => 'Unable to cancel travel budget request.');
        }
        $this->addBudgetEvent($brandId, $requestId, 'travel.budget.employee_cancelled', 'Employee cancelled submitted travel budget request', $employeeUserId);
        return array('success' => true, 'request' => $this->getRequestById($brandId, $requestId));
    }

    protected function hydrateTravelRequestRows(int $brandId, array $rows, bool $includeEmployee): array
    {
        if (empty($rows)) {
            return array();
        }
        $assignments = $this->fieldTable('assignments');
        $users = $this->tableName('users');
        foreach ($rows as $index => $row) {
            $assignmentId = (int) ($row['assignment_id'] ?? 0);
            if ($assignmentId > 0) {
                $assignment = $this->fetchOne(
                    "SELECT assignment_no, title, site_name, destination_address, assignment_date
                     FROM {$assignments}
                     WHERE brand_id = ? AND id = ? LIMIT 1",
                    array($brandId, $assignmentId)
                );
                if (!empty($assignment)) {
                    $rows[$index]['assignment_no'] = (string) ($assignment['assignment_no'] ?? '');
                    $rows[$index]['assignment_title'] = (string) ($assignment['title'] ?? '');
                    $rows[$index]['site_name'] = (string) ($assignment['site_name'] ?? '');
                    $rows[$index]['destination_address'] = (string) ($assignment['destination_address'] ?? '');
                    $rows[$index]['assignment_date'] = (string) ($assignment['assignment_date'] ?? '');
                }
            }
            if ($includeEmployee) {
                $employeeId = (int) ($row['employee_user_id'] ?? 0);
                if ($employeeId > 0) {
                    $employee = $this->fetchOne(
                        "SELECT display_name, employee_code FROM {$users} WHERE brand_id = ? AND id = ? LIMIT 1",
                        array($brandId, $employeeId)
                    );
                    if (!empty($employee)) {
                        $rows[$index]['employee_name'] = (string) ($employee['display_name'] ?? '');
                        $rows[$index]['employee_code'] = (string) ($employee['employee_code'] ?? '');
                    }
                }
            }
        }
        return $rows;
    }

    public function getManagerBudgetDashboard(int $brandId, int $actorUserId, bool $isAdmin, array $filters): array
    {
        $this->ensureSchema();
        $range = $this->resolvePeriodRange($filters);
        $employeeFilter = (int) ($filters['employee_user_id'] ?? 0);
        $statusFilter = trim((string) ($filters['request_status'] ?? ''));

        $scopedEmployeeIds = $this->scopedFieldEmployeeIds($brandId, $actorUserId, $isAdmin);
        if ($employeeFilter > 0) {
            if (!in_array($employeeFilter, $scopedEmployeeIds, true)) {
                return array(
                    'success' => false,
                    'message' => 'Employee is outside your Field Agent scope.',
                    'kpis' => $this->emptyBudgetKpis(),
                    'employees' => array(),
                    'requests' => array(),
                    'period' => $range,
                );
            }
            $scopedEmployeeIds = array($employeeFilter);
        }
        if (empty($scopedEmployeeIds)) {
            return array(
                'success' => true,
                'kpis' => $this->emptyBudgetKpis(),
                'employees' => array(),
                'requests' => array(),
                'period' => $range,
                'policies' => $this->listPolicies($brandId),
            );
        }

        $distanceByEmployee = $this->aggregateEligibleDistanceByEmployee($brandId, $scopedEmployeeIds, $range['start'], $range['end']);
        $requestRows = $this->aggregateRequestsByEmployee($brandId, $scopedEmployeeIds, $range['start'], $range['end'], $statusFilter);
        $users = $this->tableName('users');
        $placeholders = implode(',', array_fill(0, count($scopedEmployeeIds), '?'));
        $employees = $this->fetchAll(
            "SELECT id, display_name, employee_code FROM {$users}
             WHERE brand_id = ? AND id IN ({$placeholders})
             ORDER BY display_name ASC",
            array_merge(array($brandId), $scopedEmployeeIds)
        );

        $table = array();
        $kpiDistance = 0.0;
        $kpiEst = 0.0;
        $kpiRequested = 0.0;
        $kpiApproved = 0.0;
        $kpiAllocated = 0.0;
        $kpiPending = 0;

        foreach ($employees as $emp) {
            $uid = (int) ($emp['id'] ?? 0);
            $distMeters = (float) ($distanceByEmployee[$uid]['distance_meters'] ?? 0);
            $policy = $this->resolveEmployeePolicy($brandId, $uid);
            $calc = $this->calculateAmount($policy, $distMeters);
            $est = (float) ($calc['estimated_amount'] ?? 0);
            $req = $requestRows[$uid] ?? array(
                'requested' => 0,
                'approved' => 0,
                'allocated' => 0,
                'pending' => 0,
            );
            $kpiDistance += $distMeters;
            $kpiEst += $est;
            $kpiRequested += (float) $req['requested'];
            $kpiApproved += (float) $req['approved'];
            $kpiAllocated += (float) $req['allocated'];
            $kpiPending += (int) $req['pending'];
            $table[] = array(
                'employee_user_id' => $uid,
                'employee_name' => (string) ($emp['display_name'] ?? '-'),
                'employee_code' => (string) ($emp['employee_code'] ?? ''),
                'distance_meters' => round($distMeters, 2),
                'distance_km' => round($distMeters / 1000, 3),
                'estimated_cost' => $this->roundMoney($est),
                'requested_amount' => $this->roundMoney($req['requested']),
                'approved_amount' => $this->roundMoney($req['approved']),
                'allocated_amount' => $this->roundMoney($req['allocated']),
                'pending_count' => (int) $req['pending'],
                'policy_label' => $this->policyLabel($policy),
                'currency' => (string) ($policy['currency'] ?? 'INR'),
            );
        }

        $requests = $this->listManagerRequests($brandId, $scopedEmployeeIds, $range['start'], $range['end'], $statusFilter);

        return array(
            'success' => true,
            'period' => $range,
            'kpis' => array(
                'eligible_distance_meters' => round($kpiDistance, 2),
                'eligible_distance_km' => round($kpiDistance / 1000, 3),
                'estimated_travel_cost' => $this->roundMoney($kpiEst),
                'requested_amount' => $this->roundMoney($kpiRequested),
                'approved_amount' => $this->roundMoney($kpiApproved),
                'allocated_amount' => $this->roundMoney($kpiAllocated),
                'pending_requests' => $kpiPending,
            ),
            'employees' => $table,
            'requests' => $requests,
            'policies' => $this->listPolicies($brandId),
            'week_convention' => 'Monday–Sunday (Asia/Kolkata)',
            'distance_source' => 'assignment_route_summary_preferred_road_matched_else_filtered_gps',
            'work_presence_excluded' => true,
        );
    }

    protected function scopedFieldEmployeeIds(int $brandId, int $actorUserId, bool $isAdmin): array
    {
        $team = $this->getFieldTeam($brandId, $actorUserId, $isAdmin);
        $ids = array();
        foreach ($team as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    public function canManageEmployeeBudget(int $brandId, int $actorUserId, int $employeeUserId, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return $this->employeeBelongsToBrand($brandId, $employeeUserId);
        }
        $ids = $this->scopedFieldEmployeeIds($brandId, $actorUserId, false);
        return in_array($employeeUserId, $ids, true);
    }

    /**
     * Aggregate eligible FO assignment-day distances in period.
     * Uses assignment_days.tracking_summary_json.distance_meters (assignment tracking only).
     * Multi-day: each day counted once within the selected range.
     */
    protected function aggregateEligibleDistanceByEmployee(int $brandId, array $employeeIds, string $start, string $end): array
    {
        $out = array();
        foreach ($employeeIds as $id) {
            $out[(int) $id] = array('distance_meters' => 0.0);
        }
        $daysTable = $this->fieldTable('assignment_days');
        if (!$this->safeTableExists($daysTable) || empty($employeeIds)) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        $rows = $this->fetchAll(
            "SELECT employee_user_id, tracking_summary_json, assignment_date
             FROM {$daysTable}
             WHERE brand_id = ?
               AND employee_user_id IN ({$placeholders})
               AND assignment_date >= ?
               AND assignment_date <= ?",
            array_merge(array($brandId), $employeeIds, array($start, $end))
        );
        foreach ($rows as $row) {
            $uid = (int) ($row['employee_user_id'] ?? 0);
            $summary = array();
            if (is_string($row['tracking_summary_json'] ?? null) && trim((string) $row['tracking_summary_json']) !== '') {
                $decoded = json_decode((string) $row['tracking_summary_json'], true);
                if (is_array($decoded)) {
                    $summary = $decoded;
                }
            }
            // Prefer road-matched when already stored; else raw GPS distance_meters.
            $meters = $this->moneyOrNull($summary['actual_route_matched_distance_meters'] ?? null);
            if ($meters === null || $meters <= 0) {
                $meters = $this->moneyOrNull($summary['distance_meters'] ?? null);
            }
            if ($meters === null || $meters <= 0) {
                continue;
            }
            if (!isset($out[$uid])) {
                $out[$uid] = array('distance_meters' => 0.0);
            }
            $out[$uid]['distance_meters'] += (float) $meters;
        }
        return $out;
    }

    protected function aggregateRequestsByEmployee(int $brandId, array $employeeIds, string $start, string $end, string $statusFilter): array
    {
        $out = array();
        foreach ($employeeIds as $id) {
            $out[(int) $id] = array('requested' => 0.0, 'approved' => 0.0, 'allocated' => 0.0, 'pending' => 0);
        }
        if (empty($employeeIds)) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        $sql = "SELECT employee_user_id, status, requested_amount, approved_amount, allocated_amount
                FROM hrms_field_travel_budget_requests
                WHERE brand_id = ?
                  AND employee_user_id IN ({$placeholders})
                  AND DATE(created_at) >= ?
                  AND DATE(created_at) <= ?";
        $params = array_merge(array($brandId), $employeeIds, array($start, $end));
        if ($statusFilter !== '' && in_array($statusFilter, array('submitted', 'approved', 'rejected', 'allocated', 'cancelled'), true)) {
            $sql .= ' AND status = ?';
            $params[] = $statusFilter;
        }
        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as $row) {
            $uid = (int) ($row['employee_user_id'] ?? 0);
            if (!isset($out[$uid])) {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            $out[$uid]['requested'] += (float) ($row['requested_amount'] ?? 0);
            if (in_array($status, array('approved', 'allocated'), true)) {
                $out[$uid]['approved'] += (float) ($row['approved_amount'] ?? 0);
            }
            if ($status === 'allocated') {
                $out[$uid]['allocated'] += (float) ($row['allocated_amount'] ?? 0);
            }
            if ($status === 'submitted') {
                $out[$uid]['pending'] += 1;
            }
        }
        return $out;
    }

    protected function listManagerRequests(int $brandId, array $employeeIds, string $start, string $end, string $statusFilter): array
    {
        if (empty($employeeIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        $sql = "SELECT *
                FROM hrms_field_travel_budget_requests
                WHERE brand_id = ?
                  AND employee_user_id IN ({$placeholders})
                  AND DATE(created_at) >= ?
                  AND DATE(created_at) <= ?";
        $params = array_merge(array($brandId), $employeeIds, array($start, $end));
        if ($statusFilter !== '' && in_array($statusFilter, array('submitted', 'approved', 'rejected', 'allocated', 'cancelled'), true)) {
            $sql .= ' AND status = ?';
            $params[] = $statusFilter;
        }
        $sql .= " ORDER BY FIELD(status, 'submitted', 'approved', 'allocated', 'rejected', 'cancelled'), id DESC LIMIT 200";
        $rows = $this->fetchAll($sql, $params);
        return $this->hydrateTravelRequestRows($brandId, $rows, true);
    }

    public function resolvePeriodRange(array $filters): array
    {
        $tz = new \DateTimeZone('Asia/Kolkata');
        $now = new \DateTime('now', $tz);
        $period = strtolower(trim((string) ($filters['period'] ?? 'month')));
        $start = trim((string) ($filters['start_date'] ?? ''));
        $end = trim((string) ($filters['end_date'] ?? ''));

        if ($period === 'today') {
            $d = $now->format('Y-m-d');
            return array('period' => 'today', 'start' => $d, 'end' => $d, 'timezone' => 'Asia/Kolkata');
        }
        if ($period === 'week') {
            $monday = clone $now;
            $dow = (int) $monday->format('N'); // 1=Mon
            if ($dow > 1) {
                $monday->modify('-' . ($dow - 1) . ' days');
            }
            $sunday = clone $monday;
            $sunday->modify('+6 days');
            return array(
                'period' => 'week',
                'start' => $monday->format('Y-m-d'),
                'end' => $sunday->format('Y-m-d'),
                'timezone' => 'Asia/Kolkata',
                'week_convention' => 'Monday–Sunday',
            );
        }
        if ($period === 'custom' && $start !== '' && $end !== '') {
            if ($end < $start) {
                $tmp = $start;
                $start = $end;
                $end = $tmp;
            }
            return array('period' => 'custom', 'start' => $start, 'end' => $end, 'timezone' => 'Asia/Kolkata');
        }
        // default month
        $startMonth = $now->format('Y-m-01');
        $endMonth = $now->format('Y-m-t');
        return array('period' => 'month', 'start' => $startMonth, 'end' => $endMonth, 'timezone' => 'Asia/Kolkata');
    }

    protected function findOpenRequestForAssignment(int $brandId, int $assignmentId, int $employeeUserId): array
    {
        return $this->fetchOne(
            "SELECT * FROM hrms_field_travel_budget_requests
             WHERE brand_id = ? AND assignment_id = ? AND employee_user_id = ?
               AND status IN ('submitted', 'approved')
             ORDER BY id DESC LIMIT 1",
            array($brandId, $assignmentId, $employeeUserId)
        );
    }

    protected function getLatestRequestForAssignment(int $brandId, int $assignmentId, int $employeeUserId): array
    {
        return $this->fetchOne(
            "SELECT * FROM hrms_field_travel_budget_requests
             WHERE brand_id = ? AND assignment_id = ? AND employee_user_id = ?
             ORDER BY id DESC LIMIT 1",
            array($brandId, $assignmentId, $employeeUserId)
        );
    }

    protected function addBudgetEvent(int $brandId, int $requestId, string $key, string $message, int $actorUserId, array $meta = array()): void
    {
        try {
            $this->ensureSchema();
            $this->insertRow('hrms_field_travel_budget_events', array(
                'brand_id' => $brandId,
                'request_id' => $requestId,
                'event_key' => $key,
                'event_message' => $message,
                'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'metadata_json' => $this->jsonValue($meta),
                'created_at' => $this->now(),
            ));
        } catch (Throwable $e) {
            // non-fatal
        }
    }

    public function publicPolicy(array $policy): array
    {
        return array(
            'id' => (int) ($policy['id'] ?? 0),
            'policy_name' => (string) ($policy['policy_name'] ?? ''),
            'calculation_method' => (string) ($policy['calculation_method'] ?? ''),
            'fuel_energy_type' => (string) ($policy['fuel_energy_type'] ?? ''),
            'vehicle_type' => (string) ($policy['vehicle_type'] ?? ''),
            'rate_per_km' => $this->moneyOrNull($policy['rate_per_km'] ?? null),
            'mileage_km_per_liter' => $this->moneyOrNull($policy['mileage_km_per_liter'] ?? null),
            'fuel_price_per_liter' => $this->moneyOrNull($policy['fuel_price_per_liter'] ?? null),
            'currency' => (string) ($policy['currency'] ?? 'INR'),
            'is_default' => !empty($policy['is_default']) ? 1 : 0,
            'status' => (string) ($policy['status'] ?? ''),
            'label' => $this->policyLabel($policy),
        );
    }

    public function policyLabel(array $policy): string
    {
        if (empty($policy)) {
            return 'Travel policy not configured';
        }
        $vehicle = trim((string) ($policy['vehicle_type'] ?? ''));
        $fuel = ucfirst((string) ($policy['fuel_energy_type'] ?? ''));
        $method = (string) ($policy['calculation_method'] ?? 'per_km');
        $currency = (string) ($policy['currency'] ?? 'INR');
        $parts = array();
        if ($vehicle !== '') {
            $parts[] = $vehicle;
        }
        if ($fuel !== '') {
            $parts[] = $fuel;
        }
        $symbol = strtoupper($currency) === 'INR' ? '₹' : strtoupper($currency) . ' ';
        if ($method === 'fuel_formula') {
            $mileage = $this->moneyOrNull($policy['mileage_km_per_liter'] ?? null);
            $fuelPrice = $this->moneyOrNull($policy['fuel_price_per_liter'] ?? null);
            $parts[] = trim(
                ($mileage !== null ? number_format($mileage, 2, '.', '') : '—') .
                ' km/L · ' . $symbol .
                ($fuelPrice !== null ? number_format($fuelPrice, 2, '.', '') : '—') . '/L'
            );
        } else {
            $rate = $this->moneyOrNull($policy['rate_per_km'] ?? null);
            $parts[] = $symbol . ($rate !== null ? number_format($rate, 2, '.', '') : '0.00') . '/km';
        }
        return implode(' — ', array_filter($parts));
    }

    protected function normalizeFuelEnergyType($value): string
    {
        $value = strtolower(trim((string) $value));
        $allowed = array('petrol', 'diesel', 'cng', 'electric', 'hybrid', 'other');
        return in_array($value, $allowed, true) ? $value : 'other';
    }

    protected function moneyOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        return (float) $value;
    }

    protected function roundMoney($value): float
    {
        return round((float) $value, 2);
    }

    protected function emptyBudgetKpis(): array
    {
        return array(
            'eligible_distance_meters' => 0,
            'eligible_distance_km' => 0,
            'estimated_travel_cost' => 0,
            'requested_amount' => 0,
            'approved_amount' => 0,
            'allocated_amount' => 0,
            'pending_requests' => 0,
        );
    }

    /**
     * Employee drill-down for Travel Budget manager drawer.
     * Period-scoped assignment day distances + related requests.
     */
    public function getEmployeeBudgetDetail(int $brandId, int $actorUserId, bool $isAdmin, int $employeeUserId, array $filters): array
    {
        $this->ensureSchema();
        if ($employeeUserId <= 0) {
            return array('success' => false, 'message' => 'Employee is required.');
        }
        if (!$this->canManageEmployeeBudget($brandId, $actorUserId, $employeeUserId, $isAdmin)) {
            return array('success' => false, 'message' => 'Employee is outside your Field Agent scope.');
        }

        $filters['employee_user_id'] = $employeeUserId;
        $dash = $this->getManagerBudgetDashboard($brandId, $actorUserId, $isAdmin, $filters);
        if (empty($dash['success'])) {
            return $dash;
        }

        $range = is_array($dash['period'] ?? null) ? $dash['period'] : $this->resolvePeriodRange($filters);
        $summary = null;
        foreach ((array) ($dash['employees'] ?? array()) as $row) {
            if ((int) ($row['employee_user_id'] ?? 0) === $employeeUserId) {
                $summary = $row;
                break;
            }
        }
        if ($summary === null) {
            $users = $this->tableName('users');
            $emp = $this->fetchOne(
                "SELECT id, display_name, employee_code FROM {$users} WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $employeeUserId)
            );
            $summary = array(
                'employee_user_id' => $employeeUserId,
                'employee_name' => (string) ($emp['display_name'] ?? '-'),
                'employee_code' => (string) ($emp['employee_code'] ?? ''),
                'distance_meters' => 0,
                'estimated_cost' => 0,
                'requested_amount' => 0,
                'approved_amount' => 0,
                'allocated_amount' => 0,
                'pending_count' => 0,
                'currency' => 'INR',
            );
        }

        $assignments = $this->listEmployeeAssignmentTravelInPeriod(
            $brandId,
            $employeeUserId,
            (string) ($range['start'] ?? ''),
            (string) ($range['end'] ?? '')
        );

        return array(
            'success' => true,
            'period' => $range,
            'employee' => $summary,
            'assignments' => $assignments,
            'requests' => (array) ($dash['requests'] ?? array()),
            'kpis' => $dash['kpis'] ?? $this->emptyBudgetKpis(),
            'work_presence_excluded' => true,
        );
    }

    /**
     * Assignments contributing eligible distance in the selected period (day-scoped).
     */
    protected function listEmployeeAssignmentTravelInPeriod(int $brandId, int $employeeUserId, string $start, string $end): array
    {
        $daysTable = $this->fieldTable('assignment_days');
        $assignmentsTable = $this->fieldTable('assignments');
        if (!$this->safeTableExists($daysTable) || $start === '' || $end === '') {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT d.assignment_id, d.assignment_date, d.tracking_summary_json,
                    a.title AS assignment_title, a.assignment_no, a.site_name, a.destination_address
             FROM {$daysTable} d
             LEFT JOIN {$assignmentsTable} a ON a.id = d.assignment_id AND a.brand_id = d.brand_id
             WHERE d.brand_id = ?
               AND d.employee_user_id = ?
               AND d.assignment_date >= ?
               AND d.assignment_date <= ?
             ORDER BY d.assignment_date ASC, d.assignment_id ASC",
            array($brandId, $employeeUserId, $start, $end)
        );

        $byAssignment = array();
        foreach ($rows as $row) {
            $aid = (int) ($row['assignment_id'] ?? 0);
            if ($aid <= 0) {
                continue;
            }
            if (!isset($byAssignment[$aid])) {
                $byAssignment[$aid] = array(
                    'assignment_id' => $aid,
                    'assignment_title' => (string) ($row['assignment_title'] ?? ''),
                    'assignment_no' => (string) ($row['assignment_no'] ?? ''),
                    'site_name' => (string) ($row['site_name'] ?? ''),
                    'destination_address' => (string) ($row['destination_address'] ?? ''),
                    'assignment_date' => (string) ($row['assignment_date'] ?? ''),
                    'dates' => array(),
                    'planned_distance_meters' => null,
                    'actual_distance_meters' => 0.0,
                    'eligible_distance_meters' => 0.0,
                    'distance_quality' => 'estimated',
                    'eligible_is_estimated' => 1,
                );
            }
            $date = (string) ($row['assignment_date'] ?? '');
            if ($date !== '' && !in_array($date, $byAssignment[$aid]['dates'], true)) {
                $byAssignment[$aid]['dates'][] = $date;
            }
            if ($date !== '' && ($byAssignment[$aid]['assignment_date'] === '' || $date < $byAssignment[$aid]['assignment_date'])) {
                $byAssignment[$aid]['assignment_date'] = $date;
            }

            $summary = array();
            if (is_string($row['tracking_summary_json'] ?? null) && trim((string) $row['tracking_summary_json']) !== '') {
                $decoded = json_decode((string) $row['tracking_summary_json'], true);
                if (is_array($decoded)) {
                    $summary = $decoded;
                }
            }
            $planned = $this->moneyOrNull($summary['planned_route_distance_meters'] ?? null);
            if ($planned !== null && $planned > 0) {
                $prev = $byAssignment[$aid]['planned_distance_meters'];
                $byAssignment[$aid]['planned_distance_meters'] = $prev === null ? $planned : max((float) $prev, $planned);
            }
            $matched = $this->moneyOrNull($summary['actual_route_matched_distance_meters'] ?? null);
            $raw = $this->moneyOrNull($summary['distance_meters'] ?? null);
            $dayActual = null;
            $dayQuality = 'estimated';
            if ($matched !== null && $matched > 0 && !empty($summary['actual_route_is_road_matched'])) {
                $dayActual = $matched;
                $dayQuality = 'verified';
            } elseif ($raw !== null && $raw > 0) {
                $dayActual = $raw;
                $dayQuality = 'verified';
            }
            if ($dayActual !== null && $dayActual > 0) {
                $byAssignment[$aid]['actual_distance_meters'] += (float) $dayActual;
                $byAssignment[$aid]['eligible_distance_meters'] += (float) $dayActual;
                $byAssignment[$aid]['eligible_is_estimated'] = 0;
                if ($dayQuality === 'verified' && $byAssignment[$aid]['distance_quality'] !== 'needs_review') {
                    $byAssignment[$aid]['distance_quality'] = 'verified';
                }
            }
        }

        $policy = $this->resolveEmployeePolicy($brandId, $employeeUserId);
        $out = array();
        foreach ($byAssignment as $aid => $item) {
            if ((float) $item['eligible_distance_meters'] <= 0 && (float) ($item['planned_distance_meters'] ?? 0) <= 0) {
                // Still include if a budget request exists for the assignment in period.
            }
            if ((float) $item['eligible_distance_meters'] <= 0 && $item['planned_distance_meters'] !== null) {
                $item['eligible_distance_meters'] = (float) $item['planned_distance_meters'];
                $item['eligible_is_estimated'] = 1;
                $item['distance_quality'] = 'estimated';
            }
            $calc = $this->calculateAmount($policy, $item['eligible_distance_meters']);
            $latest = $this->getLatestRequestForAssignment($brandId, $aid, $employeeUserId);
            $item['estimated_cost'] = $this->roundMoney($calc['estimated_amount'] ?? 0);
            $item['currency'] = (string) ($policy['currency'] ?? 'INR');
            $item['request_status'] = (string) ($latest['status'] ?? '');
            $item['request'] = !empty($latest) ? $latest : null;
            $item['actual_distance_meters'] = round((float) $item['actual_distance_meters'], 2);
            $item['eligible_distance_meters'] = round((float) $item['eligible_distance_meters'], 2);
            if ($item['planned_distance_meters'] !== null) {
                $item['planned_distance_meters'] = round((float) $item['planned_distance_meters'], 2);
            }
            $out[] = $item;
        }

        usort($out, function ($a, $b) {
            return strcmp((string) ($a['assignment_date'] ?? ''), (string) ($b['assignment_date'] ?? ''));
        });
        return $out;
    }

    /**
     * Monthly claims use assignment-day snapshots, rather than the legacy
     * assignment advance request.  Planned distance is retained as context but
     * is never made payable in this workflow without real GPS/manual evidence.
     */
    public function listMonthlyClaimTrips(int $brandId, array $employeeIds, string $start, string $end, int $claimId = 0): array
    {
        $this->ensureSchema();
        if (empty($employeeIds) || $start === '' || $end === '') {
            return array();
        }
        $days = $this->fieldTable('assignment_days');
        $assignments = $this->fieldTable('assignments');
        $users = $this->tableName('users');
        if (!$this->safeTableExists($days)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($employeeIds), '?'));
        $rows = $this->fetchAll(
            "SELECT d.id AS assignment_day_id, d.assignment_id, d.employee_user_id, d.manager_user_id,
                    d.assignment_date, d.tracking_session_id, d.day_status, d.evidence_status,
                    d.tracking_summary_json, d.exception_summary_json,
                    a.assignment_no, a.title AS assignment_title, a.site_name, a.client_name,
                    a.destination_address, a.status AS assignment_status,
                    u.display_name AS employee_name, u.employee_code,
                    l.id AS claim_line_id, l.claim_id, l.planned_distance_meters AS line_planned_distance_meters,
                    l.gps_distance_meters AS line_gps_distance_meters, l.odometer_start, l.odometer_end,
                    l.odometer_distance_meters, l.employee_claimed_distance_meters,
                    l.manager_approved_distance_meters, l.distance_status, l.adjustment_reason
             FROM {$days} d
             INNER JOIN {$assignments} a ON a.id = d.assignment_id AND a.brand_id = d.brand_id
             LEFT JOIN {$users} u ON u.id = d.employee_user_id AND u.brand_id = d.brand_id
             LEFT JOIN hrms_field_monthly_travel_claim_lines l
                    ON l.brand_id = d.brand_id AND l.assignment_day_id = d.id" . ($claimId > 0 ? ' AND l.claim_id = ?' : '') . "
             WHERE d.brand_id = ?
               AND d.employee_user_id IN ({$placeholders})
               AND d.assignment_date >= ? AND d.assignment_date <= ?
             ORDER BY d.assignment_date DESC, d.id DESC",
            array_merge($claimId > 0 ? array($claimId) : array(), array($brandId), $employeeIds, array($start, $end))
        );

        foreach ($rows as $index => $row) {
            $summary = array();
            if (trim((string) ($row['tracking_summary_json'] ?? '')) !== '') {
                $decoded = json_decode((string) $row['tracking_summary_json'], true);
                $summary = is_array($decoded) ? $decoded : array();
            }
            $planned = $this->moneyOrNull($row['line_planned_distance_meters'] ?? ($summary['planned_route_distance_meters'] ?? null));
            $matched = $this->moneyOrNull($summary['actual_route_matched_distance_meters'] ?? null);
            $rawGps = $this->moneyOrNull($summary['distance_meters'] ?? null);
            $gps = !empty($summary['actual_route_is_road_matched']) && $matched !== null && $matched > 0 ? $matched : $rawGps;
            $status = 'no_evidence';
            if ($gps !== null && $gps > 0) {
                $status = 'verified';
                $issues = json_decode((string) ($row['exception_summary_json'] ?? '[]'), true);
                if (is_array($issues) && !empty($issues)) {
                    $status = 'needs_review';
                }
            } elseif ($planned !== null && $planned > 0) {
                $status = 'no_evidence';
            }
            if (!empty($row['distance_status'])) {
                $status = (string) $row['distance_status'];
            }
            $odometer = $this->moneyOrNull($row['odometer_distance_meters'] ?? null);
            $claimed = $this->moneyOrNull($row['employee_claimed_distance_meters'] ?? null);
            $approved = $this->moneyOrNull($row['manager_approved_distance_meters'] ?? null);
            $rows[$index]['planned_distance_meters'] = $planned;
            $rows[$index]['gps_distance_meters'] = $this->moneyOrNull($row['line_gps_distance_meters'] ?? $gps);
            $rows[$index]['odometer_distance_meters'] = $odometer;
            $rows[$index]['employee_claimed_distance_meters'] = $claimed;
            $rows[$index]['manager_approved_distance_meters'] = $approved;
            $rows[$index]['distance_status'] = $status;
            $rows[$index]['eligible_distance_meters'] = $claimed !== null && $claimed > 0 ? $claimed : ($gps !== null && $gps > 0 ? $gps : 0);
            $rows[$index]['claim_inclusion_state'] = !empty($row['claim_line_id']) ? 'included' : 'not_included';
            unset($rows[$index]['tracking_summary_json'], $rows[$index]['exception_summary_json']);
        }
        return $rows;
    }

    public function monthlyClaimWorkspace(int $brandId, int $actorUserId, bool $isAdmin, bool $canManageTeam, array $filters): array
    {
        $this->ensureSchema();
        $month = $this->monthlyClaimMonth($filters['claim_month'] ?? '');
        $range = array('start' => $month . '-01', 'end' => date('Y-m-t', strtotime($month . '-01')), 'month' => $month);
        $requestedEmployeeId = (int) ($filters['employee_user_id'] ?? 0);
        $employeeIds = $isAdmin || $canManageTeam
            ? $this->scopedFieldEmployeeIds($brandId, $actorUserId, $isAdmin)
            : array($actorUserId);
        if ($requestedEmployeeId > 0) {
            if (!in_array($requestedEmployeeId, $employeeIds, true)) {
                return array('success' => false, 'message' => 'Employee is outside your Field Operations scope.');
            }
            $employeeIds = array($requestedEmployeeId);
        }
        if (empty($employeeIds)) {
            return array('success' => true, 'range' => $range, 'trips' => array(), 'claims' => array(), 'summary' => $this->emptyMonthlyClaimSummary());
        }
        $claimStatus = trim((string) ($filters['claim_status'] ?? ''));
        $users = $this->tableName('users');
        $ph = implode(',', array_fill(0, count($employeeIds), '?'));
        $claimSql = "SELECT c.*, u.display_name AS employee_name, u.employee_code
                     FROM hrms_field_monthly_travel_claims c
                     LEFT JOIN {$users} u ON u.id = c.employee_user_id AND u.brand_id = c.brand_id
                     WHERE c.brand_id = ? AND c.employee_user_id IN ({$ph}) AND c.claim_month = ?";
        $params = array_merge(array($brandId), $employeeIds, array($range['start']));
        if ($claimStatus !== '') { $claimSql .= ' AND c.status = ?'; $params[] = $claimStatus; }
        $claimSql .= ' ORDER BY c.updated_at DESC, c.id DESC';
        $claims = $this->fetchAll($claimSql, $params);
        foreach ($claims as $i => $claim) {
            $claims[$i]['line_count'] = (int) (($this->fetchOne('SELECT COUNT(*) AS total FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ?', array($brandId, (int) $claim['id'])))['total'] ?? 0);
        }
        $trips = $this->listMonthlyClaimTrips($brandId, $employeeIds, $range['start'], $range['end']);
        $summary = $this->summarizeMonthlyTrips($trips, $claims);
        return array('success' => true, 'range' => $range, 'trips' => $trips, 'claims' => $claims, 'summary' => $summary, 'can_submit' => !$canManageTeam || $isAdmin, 'can_review' => $isAdmin || $canManageTeam);
    }

    public function getMonthlyClaimDetail(int $brandId, int $claimId, int $actorUserId, bool $isAdmin, bool $canManageTeam): array
    {
        $this->ensureSchema();
        $claim = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claims WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $claimId));
        if (empty($claim)) { return array('success' => false, 'message' => 'Monthly claim not found.'); }
        $employeeId = (int) ($claim['employee_user_id'] ?? 0);
        if ($employeeId !== $actorUserId && (!$canManageTeam || !$this->canManageEmployeeBudget($brandId, $actorUserId, $employeeId, $isAdmin))) {
            return array('success' => false, 'message' => 'Monthly claim not found.');
        }
        $users = $this->tableName('users');
        $claim['employee'] = $this->fetchOne("SELECT id, display_name, employee_code FROM {$users} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $employeeId));
        $claim['lines'] = $this->listMonthlyClaimTrips($brandId, array($employeeId), (string) $claim['claim_month'], date('Y-m-t', strtotime((string) $claim['claim_month'])), $claimId);
        $claim['expenses'] = $this->fetchAll('SELECT * FROM hrms_field_monthly_travel_claim_expenses WHERE brand_id = ? AND claim_id = ? ORDER BY expense_date ASC, id ASC', array($brandId, $claimId));
        $claim['events'] = $this->fetchAll('SELECT * FROM hrms_field_monthly_travel_claim_events WHERE brand_id = ? AND claim_id = ? ORDER BY id ASC', array($brandId, $claimId));
        $assignmentIds = array();
        foreach ($claim['lines'] as $line) {
            $assignmentIds[] = (int) ($line['assignment_id'] ?? 0);
        }
        $advance = $this->moneyOrNull($claim['advance_received_amount'] ?? null);
        if ($advance === null) {
            $advance = $this->resolveAdvanceReceivedForMonth($brandId, $employeeId, (string) $claim['claim_month'], $assignmentIds);
        }
        $mileage = (float) ($claim['mileage_amount'] ?? 0);
        $expenses = (float) ($claim['other_expense_amount'] ?? 0);
        $settlement = $this->computeMonthlySettlement($mileage, $expenses, (float) $advance);
        $claim['advance_received_amount'] = $settlement['advance_received'];
        $claim['eligible_total_amount'] = $settlement['eligible_total'];
        $claim['net_settlement_amount'] = $settlement['net_settlement'];
        $claim['settlement'] = $settlement;
        return array('success' => true, 'claim' => $claim);
    }

    public function submitMonthlyClaim(int $brandId, int $employeeUserId, string $claimMonth, string $note = ''): array
    {
        $this->ensureSchema();
        $month = $this->monthlyClaimMonth($claimMonth);
        $existing = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claims WHERE brand_id = ? AND employee_user_id = ? AND claim_month = ? LIMIT 1', array($brandId, $employeeUserId, $month . '-01'));
        if (!empty($existing)) { return array('success' => false, 'code' => 'duplicate_claim', 'message' => 'A monthly claim already exists for this employee and month.', 'claim' => $existing); }
        $trips = $this->listMonthlyClaimTrips($brandId, array($employeeUserId), $month . '-01', date('Y-m-t', strtotime($month . '-01')));
        $eligibleTrips = array_values(array_filter($trips, function ($trip) { return (float) ($trip['eligible_distance_meters'] ?? 0) > 0; }));
        if (empty($eligibleTrips)) { return array('success' => false, 'message' => 'No GPS-backed eligible field trips exist for this month.'); }
        $policy = $this->resolveEmployeePolicy($brandId, $employeeUserId);
        if (empty($policy)) { return array('success' => false, 'message' => 'No active travel policy is assigned to this employee.'); }
        $distance = 0.0;
        $assignmentIds = array();
        foreach ($eligibleTrips as $trip) {
            $distance += (float) ($trip['eligible_distance_meters'] ?? 0);
            $assignmentIds[] = (int) ($trip['assignment_id'] ?? 0);
        }
        $calc = $this->calculateAmount($policy, $distance);
        if (empty($calc['success'])) { return array('success' => false, 'message' => (string) ($calc['message'] ?? 'Travel policy cannot calculate this claim.')); }
        $mileage = $this->roundMoney($calc['estimated_amount'] ?? 0);
        $advance = $this->resolveAdvanceReceivedForMonth($brandId, $employeeUserId, $month . '-01', $assignmentIds);
        $settlement = $this->computeMonthlySettlement($mileage, 0.0, $advance);
        $managerId = (int) ($eligibleTrips[0]['manager_user_id'] ?? 0);
        $now = $this->now();
        $this->db->begin_transaction();
        try {
            $claimPayload = array(
                'brand_id' => $brandId, 'employee_user_id' => $employeeUserId, 'manager_user_id' => $managerId ?: null,
                'claim_month' => $month . '-01', 'status' => 'submitted', 'travel_policy_id' => (int) ($policy['id'] ?? 0) ?: null,
                'snapshot_calculation_method' => (string) ($policy['calculation_method'] ?? ''), 'snapshot_currency' => (string) ($policy['currency'] ?? 'INR'),
                'snapshot_rate_per_km' => $this->moneyOrNull($policy['rate_per_km'] ?? null), 'total_trips' => count($eligibleTrips),
                'tracked_distance_meters' => round($distance, 2), 'eligible_distance_meters' => round($distance, 2),
                'mileage_amount' => $mileage,
                'other_expense_amount' => 0,
                'claim_total_amount' => $settlement['eligible_total'],
                'employee_note' => $this->nullIfEmpty($note), 'submitted_at' => $now, 'created_by_user_id' => $employeeUserId, 'updated_by_user_id' => $employeeUserId,
                'created_at' => $now, 'updated_at' => $now,
            );
            if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'advance_received_amount')) {
                $claimPayload['advance_received_amount'] = $settlement['advance_received'];
            }
            if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'net_settlement_amount')) {
                $claimPayload['net_settlement_amount'] = $settlement['net_settlement'];
            }
            $claimId = $this->insertRow('hrms_field_monthly_travel_claims', $claimPayload);
            if ($claimId <= 0) { throw new \RuntimeException('Unable to create monthly claim.'); }
            foreach ($eligibleTrips as $trip) {
                $gps = $this->moneyOrNull($trip['gps_distance_meters'] ?? null);
                $this->insertRow('hrms_field_monthly_travel_claim_lines', array(
                    'brand_id' => $brandId, 'claim_id' => $claimId, 'assignment_id' => (int) $trip['assignment_id'],
                    'assignment_day_id' => (int) ($trip['assignment_day_id'] ?? 0) ?: null, 'tracking_session_id' => (int) ($trip['tracking_session_id'] ?? 0) ?: null,
                    'trip_date' => (string) $trip['assignment_date'], 'assignment_no_snapshot' => $this->nullIfEmpty($trip['assignment_no'] ?? null),
                    'assignment_title_snapshot' => $this->nullIfEmpty($trip['assignment_title'] ?? null), 'site_snapshot' => $this->nullIfEmpty(($trip['site_name'] ?? '') ?: ($trip['destination_address'] ?? null)),
                    'planned_distance_meters' => $this->moneyOrNull($trip['planned_distance_meters'] ?? null), 'gps_distance_meters' => $gps,
                    'employee_claimed_distance_meters' => $this->moneyOrNull($trip['eligible_distance_meters'] ?? null), 'distance_status' => (string) ($trip['distance_status'] ?? 'needs_review'),
                    'evidence_snapshot_json' => $this->jsonValue(array('tracking_session_id' => (int) ($trip['tracking_session_id'] ?? 0), 'gps_distance_meters' => $gps, 'captured_at' => $now)),
                    'created_at' => $now, 'updated_at' => $now,
                ));
            }
            $this->addMonthlyClaimEvent($brandId, $claimId, 'travel.claim.submitted', 'Monthly travel claim submitted', $employeeUserId, array(
                'trip_count' => count($eligibleTrips),
                'raw_gps_distance_meters' => $distance,
                'advance_received_amount' => $settlement['advance_received'],
                'net_settlement_amount' => $settlement['net_settlement'],
            ));
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            return array('success' => false, 'message' => 'Unable to submit monthly claim.');
        }
        return $this->getMonthlyClaimDetail($brandId, $claimId, $employeeUserId, true, true);
    }

    public function reviewMonthlyClaim(int $brandId, int $claimId, array $data, int $actorUserId, bool $isAdmin): array
    {
        $claim = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claims WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $claimId));
        if (empty($claim) || !$this->canManageEmployeeBudget($brandId, $actorUserId, (int) $claim['employee_user_id'], $isAdmin)) { return array('success' => false, 'message' => 'Monthly claim not found.'); }
        if (!in_array((string) $claim['status'], array('submitted', 'manager_review', 'needs_clarification'), true)) { return array('success' => false, 'message' => 'This monthly claim cannot be reviewed in its current state.'); }
        $decision = $this->cleanValue($data['decision'] ?? '', array('manager_review', 'needs_clarification', 'approved', 'rejected', 'sent_to_finance'), '');
        if ($decision === '') { return array('success' => false, 'message' => 'A valid claim decision is required.'); }
        $note = trim((string) ($data['manager_note'] ?? ''));
        $adjustments = $data['line_adjustments'] ?? array();
        if (is_string($adjustments)) { $decoded = json_decode($adjustments, true); $adjustments = is_array($decoded) ? $decoded : array(); }
        $expenseAdjustments = $data['expense_adjustments'] ?? array();
        if (is_string($expenseAdjustments)) { $decoded = json_decode($expenseAdjustments, true); $expenseAdjustments = is_array($decoded) ? $decoded : array(); }
        $lines = $this->fetchAll('SELECT * FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
        $lineMap = array(); foreach ($lines as $line) { $lineMap[(int) $line['id']] = $line; }
        $this->db->begin_transaction();
        try {
            foreach ($adjustments as $lineId => $change) {
                $lineId = (int) $lineId; if (!isset($lineMap[$lineId]) || !is_array($change)) { throw new \RuntimeException('Invalid claim line.'); }
                $approved = $this->moneyOrNull($change['approved_distance_meters'] ?? null);
                $claimed = $this->moneyOrNull($lineMap[$lineId]['employee_claimed_distance_meters'] ?? null);
                $reason = trim((string) ($change['reason'] ?? ''));
                if ($approved === null || $approved < 0 || ($claimed !== null && abs($approved - $claimed) > 0.01 && $reason === '')) { throw new \RuntimeException('A reason is required for a changed approved distance.'); }
                $this->updateRows('hrms_field_monthly_travel_claim_lines', array('manager_approved_distance_meters' => $approved, 'adjustment_reason' => $this->nullIfEmpty($reason), 'updated_at' => $this->now()), array('id' => $lineId, 'brand_id' => $brandId, 'claim_id' => $claimId));
            }
            $expenses = $this->fetchAll('SELECT * FROM hrms_field_monthly_travel_claim_expenses WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
            $expenseMap = array(); foreach ($expenses as $expense) { $expenseMap[(int) $expense['id']] = $expense; }
            foreach ($expenseAdjustments as $expenseId => $change) {
                $expenseId = (int) $expenseId; if (!isset($expenseMap[$expenseId]) || !is_array($change)) { throw new \RuntimeException('Invalid claim expense.'); }
                $approved = $this->moneyOrNull($change['approved_amount'] ?? null); $submitted = $this->moneyOrNull($expenseMap[$expenseId]['amount'] ?? null); $reason = trim((string) ($change['reason'] ?? ''));
                if ($approved === null || $approved < 0 || ($submitted !== null && abs($approved - $submitted) > 0.009 && $reason === '')) { throw new \RuntimeException('A reason is required for a changed approved expense.'); }
                $this->updateRows('hrms_field_monthly_travel_claim_expenses', array('approved_amount' => $this->roundMoney($approved), 'status' => 'approved', 'review_note' => $this->nullIfEmpty($reason), 'reviewed_by_user_id' => $actorUserId, 'reviewed_at' => $this->now(), 'updated_at' => $this->now()), array('id' => $expenseId, 'brand_id' => $brandId, 'claim_id' => $claimId));
            }
            if ($decision === 'approved') {
                foreach ($lineMap as $lineId => $line) {
                    if (!array_key_exists($lineId, $adjustments) && $this->moneyOrNull($line['manager_approved_distance_meters'] ?? null) === null) {
                        $this->updateRows('hrms_field_monthly_travel_claim_lines', array('manager_approved_distance_meters' => $this->moneyOrNull($line['employee_claimed_distance_meters'] ?? null), 'updated_at' => $this->now()), array('id' => $lineId, 'brand_id' => $brandId, 'claim_id' => $claimId));
                    }
                }
                $this->executeStatement("UPDATE hrms_field_monthly_travel_claim_expenses SET approved_amount = amount, status = 'approved', reviewed_by_user_id = ?, reviewed_at = ? WHERE brand_id = ? AND claim_id = ? AND status = 'submitted'", array($actorUserId, $this->now(), $brandId, $claimId));
            }
            $lines = $this->fetchAll('SELECT * FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
            $approvedDistance = 0.0; foreach ($lines as $line) { $approvedDistance += (float) ($line['manager_approved_distance_meters'] ?? $line['employee_claimed_distance_meters'] ?? 0); }
            $policy = $this->getPolicyById($brandId, (int) ($claim['travel_policy_id'] ?? 0));
            $calc = $this->calculateAmount($policy, $approvedDistance);
            $approvedExpenses = $this->fetchOne("SELECT COALESCE(SUM(CASE WHEN status = 'approved' THEN COALESCE(approved_amount, amount) ELSE 0 END), 0) AS total FROM hrms_field_monthly_travel_claim_expenses WHERE brand_id = ? AND claim_id = ?", array($brandId, $claimId));
            $mileage = $this->roundMoney($calc['estimated_amount'] ?? 0); $expenseAmount = $this->roundMoney($approvedExpenses['total'] ?? 0);
            $assignmentIds = array();
            foreach ($lines as $line) { $assignmentIds[] = (int) ($line['assignment_id'] ?? 0); }
            $advance = $this->resolveAdvanceReceivedForMonth($brandId, (int) ($claim['employee_user_id'] ?? 0), (string) $claim['claim_month'], $assignmentIds);
            $settlement = $this->computeMonthlySettlement($mileage, $expenseAmount, $advance);
            $payload = array(
                'status' => $decision,
                'manager_note' => $this->nullIfEmpty($note),
                'approved_distance_meters' => round($approvedDistance, 2),
                'approved_other_expense_amount' => $expenseAmount,
                'approved_total_amount' => $settlement['net_settlement'],
                'claim_total_amount' => $settlement['eligible_total'],
                'reviewed_at' => $this->now(),
                'reviewed_by_user_id' => $actorUserId,
                'updated_by_user_id' => $actorUserId,
                'updated_at' => $this->now(),
            );
            if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'advance_received_amount')) {
                $payload['advance_received_amount'] = $settlement['advance_received'];
            }
            if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'net_settlement_amount')) {
                $payload['net_settlement_amount'] = $settlement['net_settlement'];
            }
            if ($decision === 'sent_to_finance') { $payload['finance_handoff_at'] = $this->now(); }
            if (!$this->updateRows('hrms_field_monthly_travel_claims', $payload, array('id' => $claimId, 'brand_id' => $brandId))) { throw new \RuntimeException('Claim save failed.'); }
            $this->addMonthlyClaimEvent($brandId, $claimId, 'travel.claim.' . $decision, 'Monthly travel claim ' . str_replace('_', ' ', $decision), $actorUserId, array(
                'approved_distance_meters' => $approvedDistance,
                'manager_note' => $note,
                'advance_received_amount' => $settlement['advance_received'],
                'net_settlement_amount' => $settlement['net_settlement'],
            ));
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollback(); return array('success' => false, 'message' => 'Unable to review monthly claim.'); }
        return $this->getMonthlyClaimDetail($brandId, $claimId, $actorUserId, true, true);
    }

    /** Adds an employee expense against an already submitted monthly claim. */
    public function addMonthlyClaimExpense(int $brandId, int $claimId, array $data, int $actorUserId): array
    {
        $claim = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claims WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $claimId));
        if (empty($claim) || (int) ($claim['employee_user_id'] ?? 0) !== $actorUserId) { return array('success' => false, 'message' => 'Monthly claim not found.'); }
        if (!in_array((string) ($claim['status'] ?? ''), array('submitted', 'needs_clarification'), true)) { return array('success' => false, 'message' => 'Expenses can only be added while the claim is awaiting review.'); }
        $amount = $this->moneyOrNull($data['amount'] ?? null);
        $category = trim((string) ($data['category'] ?? ''));
        $date = $this->normalDate($data['expense_date'] ?? null, '');
        $lineId = (int) ($data['claim_line_id'] ?? 0);
        if ($amount === null || $amount <= 0 || $category === '' || strlen($category) > 80 || $date === '') { return array('success' => false, 'message' => 'Expense date, category, and a positive amount are required.'); }
        $line = $lineId > 0 ? $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ? AND id = ? LIMIT 1', array($brandId, $claimId, $lineId)) : array();
        if ($lineId > 0 && empty($line)) { return array('success' => false, 'message' => 'Selected trip does not belong to this claim.'); }
        $proofId = (int) ($data['source_proof_id'] ?? 0);
        if ($proofId > 0) {
            $sessionId = (int) ($line['tracking_session_id'] ?? 0);
            $proof = $sessionId > 0 ? $this->trackingFetchOne('SELECT id FROM tracking_proofs WHERE id = ? AND session_id = ? LIMIT 1', array($proofId, $sessionId)) : array();
            if (empty($proof)) { return array('success' => false, 'message' => 'Receipt proof is not available for the selected field trip.'); }
        }
        $expensePayload = array(
            'brand_id' => $brandId, 'claim_id' => $claimId, 'claim_line_id' => $lineId ?: null, 'expense_date' => $date,
            'category' => $category, 'amount' => $this->roundMoney($amount), 'currency' => (string) ($claim['snapshot_currency'] ?? 'INR'),
            'note' => $this->nullIfEmpty($data['note'] ?? null),
            'source_proof_id' => $proofId ?: null, 'status' => 'submitted',
            'created_by_user_id' => $actorUserId, 'created_at' => $this->now(), 'updated_at' => $this->now(),
        );
        if ($this->safeColumnExists('hrms_field_monthly_travel_claim_expenses', 'vendor_name')) {
            $expensePayload['vendor_name'] = $this->nullIfEmpty(substr(trim((string) ($data['vendor_name'] ?? '')), 0, 160));
        }
        if ($this->safeColumnExists('hrms_field_monthly_travel_claim_expenses', 'invoice_number')) {
            $expensePayload['invoice_number'] = $this->nullIfEmpty(substr(trim((string) ($data['invoice_number'] ?? '')), 0, 80));
        }
        $id = $this->insertRow('hrms_field_monthly_travel_claim_expenses', $expensePayload);
        if ($id <= 0) { return array('success' => false, 'message' => 'Unable to add expense.'); }
        $total = $this->fetchOne('SELECT COALESCE(SUM(amount), 0) AS total FROM hrms_field_monthly_travel_claim_expenses WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
        $expenseTotal = $this->roundMoney($total['total'] ?? 0);
        $mileage = $this->roundMoney($claim['mileage_amount'] ?? 0);
        $assignmentIds = array();
        $lines = $this->fetchAll('SELECT assignment_id FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
        foreach ($lines as $line) { $assignmentIds[] = (int) ($line['assignment_id'] ?? 0); }
        $advance = $this->resolveAdvanceReceivedForMonth($brandId, $actorUserId, (string) $claim['claim_month'], $assignmentIds);
        $settlement = $this->computeMonthlySettlement($mileage, $expenseTotal, $advance);
        $update = array(
            'other_expense_amount' => $expenseTotal,
            'claim_total_amount' => $settlement['eligible_total'],
            'updated_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        );
        if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'advance_received_amount')) {
            $update['advance_received_amount'] = $settlement['advance_received'];
        }
        if ($this->safeColumnExists('hrms_field_monthly_travel_claims', 'net_settlement_amount')) {
            $update['net_settlement_amount'] = $settlement['net_settlement'];
        }
        $this->updateRows('hrms_field_monthly_travel_claims', $update, array('id' => $claimId, 'brand_id' => $brandId));
        $this->addMonthlyClaimEvent($brandId, $claimId, 'travel.claim.expense_added', 'Monthly claim expense added', $actorUserId, array('expense_id' => $id, 'claim_line_id' => $lineId ?: null));
        return array('success' => true, 'id' => $id);
    }

    /** Records odometer readings as separate, reviewable claim evidence. */
    public function saveMonthlyClaimOdometer(int $brandId, int $claimId, int $lineId, array $data, int $actorUserId): array
    {
        $claim = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claims WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $claimId));
        if (empty($claim) || (int) ($claim['employee_user_id'] ?? 0) !== $actorUserId) { return array('success' => false, 'message' => 'Monthly claim not found.'); }
        if (!in_array((string) ($claim['status'] ?? ''), array('submitted', 'needs_clarification'), true)) { return array('success' => false, 'message' => 'Odometer evidence can only be recorded while the claim is awaiting review.'); }
        $line = $this->fetchOne('SELECT * FROM hrms_field_monthly_travel_claim_lines WHERE brand_id = ? AND claim_id = ? AND id = ? LIMIT 1', array($brandId, $claimId, $lineId));
        if (empty($line)) { return array('success' => false, 'message' => 'Selected trip does not belong to this claim.'); }
        $start = $this->moneyOrNull($data['odometer_start'] ?? null); $end = $this->moneyOrNull($data['odometer_end'] ?? null);
        if ($start === null || $end === null || $start < 0 || $end < $start) { return array('success' => false, 'message' => 'Valid start and end odometer readings are required.'); }
        $startProof = (int) ($data['odometer_start_proof_id'] ?? 0); $endProof = (int) ($data['odometer_end_proof_id'] ?? 0); $sessionId = (int) ($line['tracking_session_id'] ?? 0);
        foreach (array($startProof, $endProof) as $proofId) {
            if ($proofId > 0 && (empty($sessionId) || empty($this->trackingFetchOne('SELECT id FROM tracking_proofs WHERE id = ? AND session_id = ? LIMIT 1', array($proofId, $sessionId))))) { return array('success' => false, 'message' => 'Odometer proof is not available for the selected field trip.'); }
        }
        $distance = round(($end - $start) * 1000, 2);
        $this->updateRows('hrms_field_monthly_travel_claim_lines', array('odometer_start' => $start, 'odometer_end' => $end, 'odometer_distance_meters' => $distance, 'odometer_start_proof_id' => $startProof ?: null, 'odometer_end_proof_id' => $endProof ?: null, 'distance_status' => $startProof > 0 && $endProof > 0 ? 'manual_evidence' : 'needs_review', 'updated_at' => $this->now()), array('id' => $lineId, 'brand_id' => $brandId, 'claim_id' => $claimId));
        $this->addMonthlyClaimEvent($brandId, $claimId, 'travel.claim.odometer_recorded', 'Monthly claim odometer evidence recorded', $actorUserId, array('claim_line_id' => $lineId, 'odometer_distance_meters' => $distance, 'photo_verified' => $startProof > 0 && $endProof > 0));
        return array('success' => true, 'odometer_distance_meters' => $distance);
    }

    protected function monthlyClaimMonth($value): string
    {
        $value = trim((string) $value);
        return preg_match('/^\\d{4}-\\d{2}$/', $value) ? $value : date('Y-m');
    }

    protected function summarizeMonthlyTrips(array $trips, array $claims): array
    {
        $summary = $this->emptyMonthlyClaimSummary();
        foreach ($trips as $trip) {
            $summary['total_trips']++;
            $gps = (float) ($trip['gps_distance_meters'] ?? 0); $eligible = (float) ($trip['eligible_distance_meters'] ?? 0);
            $summary['tracked_distance_meters'] += $gps;
            if ($eligible > 0) { $summary['eligible_distance_meters'] += $eligible; } elseif ($gps > 0) { $summary['pending_review_distance_meters'] += $gps; }
        }
        foreach ($claims as $claim) { $summary['claim_total_amount'] += (float) ($claim['claim_total_amount'] ?? 0); }
        foreach (array('tracked_distance_meters', 'eligible_distance_meters', 'pending_review_distance_meters', 'claim_total_amount') as $key) { $summary[$key] = round($summary[$key], 2); }
        return $summary;
    }

    protected function emptyMonthlyClaimSummary(): array
    {
        return array('total_trips' => 0, 'tracked_distance_meters' => 0.0, 'eligible_distance_meters' => 0.0, 'pending_review_distance_meters' => 0.0, 'claim_total_amount' => 0.0);
    }

    protected function addMonthlyClaimEvent(int $brandId, int $claimId, string $key, string $message, int $actorUserId, array $meta = array()): void
    {
        $this->insertRow('hrms_field_monthly_travel_claim_events', array('brand_id' => $brandId, 'claim_id' => $claimId, 'event_key' => $key, 'event_message' => $message, 'actor_user_id' => $actorUserId ?: null, 'metadata_json' => empty($meta) ? null : $this->jsonValue($meta), 'created_at' => $this->now()));
    }

    /**
     * Synthetic cleanup helper — deletes only prefixed synthetic rows.
     * Default prefix: FIELD_BUDGET_TEST_
     */
    public function cleanupSyntheticTestData(int $brandId, string $namePrefix = 'FIELD_BUDGET_TEST_'): array
    {
        $this->ensureSchema();
        $prefix = rtrim($namePrefix, '%') . '%';
        $policies = $this->fetchAll(
            'SELECT id FROM hrms_field_travel_policies WHERE brand_id = ? AND policy_name LIKE ?',
            array($brandId, $prefix)
        );
        $policyIds = array();
        foreach ($policies as $p) {
            $policyIds[] = (int) $p['id'];
        }
        $deletedRequests = 0;
        $deletedEvents = 0;
        $deletedPolicies = 0;
        if (!empty($policyIds)) {
            $ph = implode(',', array_fill(0, count($policyIds), '?'));
            $reqs = $this->fetchAll(
                "SELECT id FROM hrms_field_travel_budget_requests WHERE brand_id = ? AND (travel_policy_id IN ({$ph}) OR reason LIKE ?)",
                array_merge(array($brandId), $policyIds, array($prefix))
            );
        } else {
            $reqs = $this->fetchAll(
                'SELECT id FROM hrms_field_travel_budget_requests WHERE brand_id = ? AND reason LIKE ?',
                array($brandId, $prefix)
            );
        }
        foreach ($reqs as $r) {
            $rid = (int) $r['id'];
            $this->executeStatement('DELETE FROM hrms_field_travel_budget_events WHERE brand_id = ? AND request_id = ?', array($brandId, $rid));
            $this->executeStatement('DELETE FROM hrms_field_travel_budget_requests WHERE brand_id = ? AND id = ?', array($brandId, $rid));
            $deletedRequests++;
        }
        foreach ($policyIds as $pid) {
            if ($this->safeTableExists($this->fieldTable('profiles'))) {
                $this->executeStatement(
                    'UPDATE ' . $this->fieldTable('profiles') . ' SET travel_policy_id = NULL WHERE brand_id = ? AND travel_policy_id = ?',
                    array($brandId, $pid)
                );
            }
            $this->executeStatement('DELETE FROM hrms_field_travel_policies WHERE brand_id = ? AND id = ?', array($brandId, $pid));
            $deletedPolicies++;
        }
        $residual = $this->fetchOne(
            "SELECT
                (SELECT COUNT(*) FROM hrms_field_travel_policies WHERE brand_id = ? AND policy_name LIKE ?) AS policies,
                (SELECT COUNT(*) FROM hrms_field_travel_budget_requests WHERE brand_id = ? AND reason LIKE ?) AS requests",
            array($brandId, $prefix, $brandId, $prefix)
        );
        return array(
            'deleted_policies' => $deletedPolicies,
            'deleted_requests' => $deletedRequests,
            'deleted_events' => $deletedEvents,
            'residual' => $residual,
        );
    }
}

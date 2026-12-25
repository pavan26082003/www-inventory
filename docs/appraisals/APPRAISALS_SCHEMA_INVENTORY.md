# APPRAISALS_SCHEMA_INVENTORY

**Date:** 2026-07-21
**Live DB:** `hrms_db`
**Code map:** `AppraisalBaseModel::$tables`

## Verdict

All 27 model-required appraisal tables are **PRESENT**. **No new base schema file was created.**
Obsolete filename `hrms_appraisals_workflow_schema.sql` remains absent by design; UX messaging was corrected.

## Apply order (additive / idempotent)

1. `database/hrms_appraisal_integrity_phase1.sql`
2. `database/hrms_appraisal_backend_hardening.sql`
3. `database/hrms_appraisal_enterprise_workflow_schema.sql`
4. `database/hrms_appraisal_letters_native.sql`
5. Optional: `database/hrms_appraisal_letters_optional_dms_cleanup.sql` (after backup)

**Do not use:** `hrms_appraisals_workflow_schema.sql`, `hrms_appraisals_setup_backend_upgrade.sql`

## Classification

| Requirement | Status |
|---|---|
| Core cycle/assignment/template/review/calibration/result | PRESENT |
| Approval/letters/ack/actions/notifications | PRESENT |
| Rating scales / weight profiles | PRESENT |
| Fake base schema UX filename | FIXED messaging |
| Final-result archived filter | LEGACY removed (0 live rows) |
| Destructive recreate | UNUSED |

## Tables

### `hrms_appraisal_acknowledgements`

- **Owner:** AppraisalEmployeeResultService
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `final_result_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `acknowledgement_status` | varchar(30) | NO |  | acknowledged |
| `acknowledgement_note` | text | YES |  | NULL |
| `acknowledged_by_user_id` | bigint unsigned | YES |  | NULL |
| `acknowledged_at` | datetime | YES |  | NULL |
| `ip_address` | varchar(80) | YES |  | NULL |
| `user_agent` | varchar(500) | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `acknowledgement_status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_ack_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appraisal_ack_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appraisal_ack_employee` (`brand_id,employee_user_id,acknowledgement_status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uniq_hrms_appraisal_ack_result_employee` (`brand_id,final_result_id,employee_user_id`)

### `hrms_appraisal_action_requests`

- **Owner:** AppraisalActionService
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `final_result_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `recommendation_id` | bigint unsigned | YES |  | NULL |
| `action_type` | varchar(60) | NO |  | NULL |
| `target_module` | varchar(60) | NO |  | hrms |
| `action_title` | varchar(180) | NO |  | NULL |
| `action_status` | enum('pending','in_progress','completed','cancelled','failed') | NO |  | pending |
| `effective_date` | date | YES |  | NULL |
| `source_payload_json` | text | YES |  | NULL |
| `request_payload_json` | text | YES |  | NULL |
| `status` | enum('active','archived','cancelled') | NO |  | active |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `completed_by_user_id` | bigint unsigned | YES |  | NULL |
| `completed_at` | datetime | YES |  | NULL |
| `completion_note` | text | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |
| `erp_request_no` | varchar(80) | YES |  | NULL |
| `claimed_at` | datetime | YES |  | NULL |
| `claimed_by_user_id` | int unsigned | YES |  | NULL |
| `target_status` | varchar(40) | YES |  | NULL |
| `last_reconciled_at` | datetime | YES |  | NULL |
| `correlation_id` | varchar(120) | YES |  | NULL |
| `idempotency_key` | varchar(160) | YES |  | NULL |
| `external_request_id` | varchar(120) | YES |  | NULL |
| `attempt_count` | int unsigned | NO |  | 0 |
| `last_error` | varchar(500) | YES |  | NULL |
| `processed_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `action_status`, `status`, `target_status`
- **JSON fields:** `source_payload_json`, `request_payload_json`
- **Indexes:**
  - UNIQUE `idx_appr_action_idempotency` (`brand_id,idempotency_key`)
  - INDEX `idx_appr_action_status` (`brand_id,action_status`)
  - INDEX `idx_hrms_appraisal_action_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appraisal_action_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appraisal_action_employee` (`brand_id,employee_user_id,action_status`)
  - INDEX `idx_hrms_appraisal_action_recommendation` (`brand_id,recommendation_id`)
  - INDEX `idx_hrms_appraisal_action_target` (`brand_id,target_module,action_status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uniq_hrms_appraisal_action_type` (`brand_id,final_result_id,action_type`)

### `hrms_appraisal_approval_steps`

- **Owner:** AppraisalWorkflowModel / Service
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `approval_level` | int unsigned | NO |  | 1 |
| `step_key` | varchar(60) | NO |  | NULL |
| `step_label` | varchar(160) | NO |  | NULL |
| `approver_user_id` | bigint unsigned | YES |  | NULL |
| `approver_role` | varchar(80) | YES |  | NULL |
| `status` | enum('pending','approved','rejected','sent_back','skipped','cancelled') | NO |  | pending |
| `remarks` | text | YES |  | NULL |
| `send_back_to` | enum('employee','manager') | YES |  | NULL |
| `acted_by_user_id` | bigint unsigned | YES |  | NULL |
| `acted_at` | datetime | YES |  | NULL |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_app_approval_send_back` (`brand_id,send_back_to`)
  - INDEX `idx_hrms_appr_steps_brand_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appr_steps_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appr_steps_status` (`brand_id,status`)
  - INDEX `idx_hrms_appr_steps_step` (`brand_id,step_key,status`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_assignments`

- **Owner:** AppraisalCycleModel / review services
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `branch_id` | bigint unsigned | YES |  | NULL |
| `department_id` | bigint unsigned | YES |  | NULL |
| `designation_id` | bigint unsigned | YES |  | NULL |
| `cycle_id` | bigint unsigned | NO | MUL | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `reviewer_user_id` | bigint unsigned | YES |  | NULL |
| `hr_owner_user_id` | bigint unsigned | YES |  | NULL |
| `status` | enum('not_started','self_draft','self_submitted','manager_draft','sent_back_to_employee','manager_submitted','hr_calibration','finalized','published','archived','cancelled') | NO |  | not_started |
| `self_submitted_at` | datetime | YES |  | NULL |
| `manager_submitted_at` | datetime | YES |  | NULL |
| `finalized_at` | datetime | YES |  | NULL |
| `published_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |
| `reopen_reason` | varchar(1500) | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_assignments_cycle_status` (`cycle_id,status`)
  - INDEX `idx_hrms_appraisal_assignments_employee` (`brand_id,employee_user_id,status`)
  - INDEX `idx_hrms_appraisal_assignments_reviewer` (`brand_id,reviewer_user_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_assignment_employee` (`brand_id,cycle_id,employee_user_id`)

### `hrms_appraisal_audit_logs`

- **Owner:** AppraisalBaseModel::writeAppraisalAudit
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | YES | MUL | NULL |
| `assignment_id` | bigint unsigned | YES | MUL | NULL |
| `actor_user_id` | bigint unsigned | YES |  | NULL |
| `action_key` | varchar(120) | NO |  | NULL |
| `old_value` | json | YES |  | NULL |
| `new_value` | json | YES |  | NULL |
| `ip_address` | varchar(80) | YES |  | NULL |
| `user_agent` | varchar(255) | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** none
- **JSON fields:** `old_value`, `new_value`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_audit_assignment` (`assignment_id`)
  - INDEX `idx_hrms_appraisal_audit_brand_created` (`brand_id,created_at`)
  - INDEX `idx_hrms_appraisal_audit_cycle` (`cycle_id`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_calibration_adjustments`

- **Owner:** AppraisalCalibrationModel / Service
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `calibration_id` | bigint unsigned | NO |  | NULL |
| `weighted_score` | decimal(7,2) | NO |  | 0.00 |
| `proposed_score` | decimal(7,2) | NO |  | 0.00 |
| `difference_pct` | decimal(7,2) | NO |  | 0.00 |
| `reason` | varchar(1500) | NO |  | NULL |
| `status` | enum('proposed','applied','superseded','cancelled') | NO |  | proposed |
| `proposed_by_user_id` | bigint unsigned | YES |  | NULL |
| `proposed_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `applied_by_user_id` | bigint unsigned | YES |  | NULL |
| `applied_at` | datetime | YES |  | NULL |
| `superseded_by_adjustment_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_app_cal_adj_assignment` (`brand_id,assignment_id,status`)
  - INDEX `idx_app_cal_adj_calibration` (`brand_id,calibration_id,status`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_calibrations`

- **Owner:** AppraisalCalibrationModel / Service
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO |  | NULL |
| `cycle_id` | bigint unsigned | NO | MUL | NULL |
| `assignment_id` | bigint unsigned | NO | UNI | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `manager_rating` | decimal(7,2) | YES |  | NULL |
| `hr_final_rating` | decimal(7,2) | YES |  | NULL |
| `final_grade` | varchar(40) | YES |  | NULL |
| `calibration_note` | text | YES |  | NULL |
| `promotion_recommendation` | enum('none','recommended','defer') | NO |  | none |
| `pip_recommendation` | enum('none','recommended') | NO |  | none |
| `calibrated_by_user_id` | bigint unsigned | YES |  | NULL |
| `calibrated_at` | datetime | YES |  | NULL |
| `status` | enum('pending','calibrated','finalized') | NO |  | pending |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_calibrations_cycle_status` (`cycle_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_calibration_assignment` (`assignment_id`)

### `hrms_appraisal_cycles`

- **Owner:** AppraisalCycleModel / AppraisalCycleService
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `branch_id` | bigint unsigned | YES |  | NULL |
| `cycle_code` | varchar(80) | NO |  | NULL |
| `cycle_name` | varchar(180) | NO |  | NULL |
| `cycle_type` | enum('monthly','quarterly','half_yearly','yearly','custom') | NO |  | yearly |
| `review_period_start` | date | NO |  | NULL |
| `review_period_end` | date | NO |  | NULL |
| `self_review_start` | date | YES |  | NULL |
| `self_review_due` | date | YES |  | NULL |
| `manager_review_start` | date | YES |  | NULL |
| `manager_review_due` | date | YES |  | NULL |
| `calibration_due` | date | YES |  | NULL |
| `result_publish_date` | date | YES |  | NULL |
| `template_id` | bigint unsigned | YES | MUL | NULL |
| `rating_scale_id` | bigint unsigned | YES |  | NULL |
| `weight_profile_id` | bigint unsigned | YES |  | NULL |
| `attendance_weight_pct` | decimal(7,2) | NO |  | 10.00 |
| `reviewer_mode` | enum('manual','legacy_auto') | NO |  | manual |
| `assignment_scope_json` | json | YES |  | NULL |
| `config_snapshot_json` | json | YES |  | NULL |
| `status` | varchar(40) | NO |  | draft |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `published_by_user_id` | bigint unsigned | YES |  | NULL |
| `published_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `assignment_scope_json`, `config_snapshot_json`
- **Indexes:**
  - INDEX `idx_app_cycle_rating_scale` (`brand_id,rating_scale_id`)
  - INDEX `idx_app_cycle_reviewer_mode` (`brand_id,reviewer_mode,status`)
  - INDEX `idx_app_cycle_weight_profile` (`brand_id,weight_profile_id`)
  - INDEX `idx_hrms_appraisal_cycles_brand_status` (`brand_id,status`)
  - INDEX `idx_hrms_appraisal_cycles_template` (`template_id`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_cycles_code` (`brand_id,cycle_code`)

### `hrms_appraisal_evidence_files`

- **Owner:** AppraisalEvidenceModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `review_id` | bigint unsigned | YES |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `factor_user_id` | bigint unsigned | NO |  | NULL |
| `question_id` | bigint unsigned | NO |  | NULL |
| `file_uuid` | char(36) | NO | UNI | NULL |
| `original_name` | varchar(255) | NO |  | NULL |
| `stored_name` | varchar(255) | NO |  | NULL |
| `file_path` | varchar(500) | NO |  | NULL |
| `file_url` | varchar(500) | NO |  | NULL |
| `mime_type` | varchar(120) | YES |  | NULL |
| `extension` | varchar(20) | YES |  | NULL |
| `size_bytes` | bigint unsigned | YES |  | NULL |
| `file_hash` | varchar(128) | YES |  | NULL |
| `storage_driver` | varchar(40) | NO |  | local |
| `uploaded_by_user_id` | bigint unsigned | YES |  | NULL |
| `uploaded_at` | datetime | NO |  | NULL |
| `status` | enum('active','archived','deleted') | NO |  | active |
| `deleted` | tinyint(1) | NO |  | 0 |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_evidence_assignment` (`brand_id,assignment_id,question_id,status,deleted`)
  - INDEX `idx_hrms_appraisal_evidence_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appraisal_evidence_review` (`brand_id,review_id`)
  - INDEX `idx_hrms_appraisal_evidence_user` (`brand_id,employee_user_id,factor_user_id`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_evidence_uuid` (`file_uuid`)

### `hrms_appraisal_final_results`

- **Owner:** AppraisalResultModel / Service
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO | MUL | NULL |
| `assignment_id` | bigint unsigned | NO | UNI | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `reviewer_user_id` | bigint unsigned | YES |  | NULL |
| `final_rating` | decimal(7,2) | YES |  | NULL |
| `final_score` | decimal(7,2) | YES |  | NULL |
| `final_grade` | varchar(40) | YES |  | NULL |
| `result_summary` | text | YES |  | NULL |
| `manager_comments` | text | YES |  | NULL |
| `hr_comments` | text | YES |  | NULL |
| `result_json` | json | YES |  | NULL |
| `status` | enum('draft','finalized','published','locked','archived') | NO |  | draft |
| `published_by_user_id` | bigint unsigned | YES |  | NULL |
| `published_at` | datetime | YES |  | NULL |
| `locked_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `result_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_results_cycle_status` (`cycle_id,status`)
  - INDEX `idx_hrms_appraisal_results_employee` (`brand_id,employee_user_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_result_assignment` (`assignment_id`)

### `hrms_appraisal_kra_library`

- **Owner:** AppraisalTemplateModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `kra_key` | varchar(100) | NO |  | NULL |
| `kra_name` | varchar(220) | NO |  | NULL |
| `section_type` | varchar(80) | NO |  | kra_goals |
| `target_label` | varchar(180) | YES |  | NULL |
| `measurement_unit` | varchar(80) | YES |  | NULL |
| `default_target_value` | varchar(120) | YES |  | NULL |
| `default_weight_pct` | decimal(7,2) | NO |  | 0.00 |
| `audience` | enum('employee','manager','hr','all') | NO |  | employee |
| `department_ids_json` | json | YES |  | NULL |
| `designation_ids_json` | json | YES |  | NULL |
| `employee_types_json` | json | YES |  | NULL |
| `evidence_required` | tinyint(1) | NO |  | 1 |
| `sort_order` | int unsigned | NO |  | 0 |
| `status` | enum('active','inactive','archived') | NO |  | active |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `updated_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `department_ids_json`, `designation_ids_json`, `employee_types_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_kra_library_filter` (`brand_id,status,section_type,audience`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_kra_library_key` (`brand_id,kra_key`)

### `hrms_appraisal_leaderboard_settings`

- **Owner:** AppraisalDashboardModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | UNI | NULL |
| `snapshot_day` | enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') | NO |  | monday |
| `snapshot_time` | time | NO |  | 06:00:00 |
| `default_period_type` | enum('weekly','monthly','quarterly','half_yearly','yearly','custom') | NO |  | weekly |
| `score_weights_json` | json | YES |  | NULL |
| `badge_rules_json` | json | YES |  | NULL |
| `status` | enum('active','inactive') | NO |  | active |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** see columns
- **Status fields:** `status`
- **JSON fields:** `score_weights_json`, `badge_rules_json`
- **Indexes:**
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_settings_brand` (`brand_id`)

### `hrms_appraisal_leaderboard_snapshots`

- **Owner:** AppraisalDashboardModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `branch_id` | bigint unsigned | YES |  | NULL |
| `department_id` | bigint unsigned | YES | MUL | NULL |
| `designation_id` | bigint unsigned | YES |  | NULL |
| `user_id` | bigint unsigned | NO |  | NULL |
| `period_type` | enum('weekly','monthly','quarterly','half_yearly','yearly','custom') | NO |  | weekly |
| `period_start` | date | NO |  | NULL |
| `period_end` | date | NO |  | NULL |
| `generated_on` | date | YES |  | NULL |
| `rank_no` | int unsigned | NO |  | 0 |
| `performance_score` | decimal(7,2) | NO |  | 0.00 |
| `attendance_score` | decimal(7,2) | NO |  | 0.00 |
| `punctuality_score` | decimal(7,2) | NO |  | 0.00 |
| `absence_score` | decimal(7,2) | NO |  | 0.00 |
| `leave_score` | decimal(7,2) | NO |  | 0.00 |
| `overtime_score` | decimal(7,2) | NO |  | 0.00 |
| `weekly_off_score` | decimal(7,2) | NO |  | 0.00 |
| `punch_accuracy_score` | decimal(7,2) | NO |  | 0.00 |
| `correction_score` | decimal(7,2) | NO |  | 0.00 |
| `badge_key` | varchar(80) | YES |  | NULL |
| `badge_label` | varchar(120) | YES |  | NULL |
| `working_days` | decimal(7,2) | NO |  | 0.00 |
| `present_days` | decimal(7,2) | NO |  | 0.00 |
| `late_days` | decimal(7,2) | NO |  | 0.00 |
| `absent_days` | decimal(7,2) | NO |  | 0.00 |
| `leave_days` | decimal(7,2) | NO |  | 0.00 |
| `cl_used_days` | decimal(7,2) | NO |  | 0.00 |
| `week_off_work_days` | decimal(7,2) | NO |  | 0.00 |
| `holiday_work_days` | decimal(7,2) | NO |  | 0.00 |
| `missed_punch_days` | decimal(7,2) | NO |  | 0.00 |
| `manual_entry_days` | decimal(7,2) | NO |  | 0.00 |
| `correction_count` | int unsigned | NO |  | 0 |
| `total_work_minutes` | int unsigned | NO |  | 0 |
| `total_overtime_minutes` | int unsigned | NO |  | 0 |
| `score_breakdown_json` | json | YES |  | NULL |
| `status` | enum('draft','published','archived') | NO |  | published |
| `is_current` | tinyint(1) | NO |  | 1 |
| `generated_by_user_id` | bigint unsigned | YES |  | NULL |
| `generated_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `score_breakdown_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_snapshot_brand_period` (`brand_id,period_type,period_start,period_end`)
  - INDEX `idx_hrms_appraisal_snapshot_dept` (`department_id,period_type,period_start`)
  - INDEX `idx_hrms_appraisal_snapshot_rank` (`brand_id,period_type,period_start,rank_no`)
  - INDEX `idx_hrms_appraisal_snapshot_score` (`brand_id,period_type,period_start,performance_score`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_snapshot_user_period` (`brand_id,user_id,period_type,period_start,period_end`)

### `hrms_appraisal_letters`

- **Owner:** AppraisalLetterService
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `final_result_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `letter_type` | varchar(40) | NO |  | appraisal |
| `letter_title` | varchar(160) | NO |  | NULL |
| `letter_no` | varchar(80) | NO |  | NULL |
| `file_name` | varchar(180) | NO |  | NULL |
| `relative_path` | varchar(500) | NO |  | NULL |
| `storage_disk` | varchar(60) | NO |  | public_files_users |
| `status` | varchar(30) | NO |  | generated |
| `generated_by_user_id` | bigint unsigned | YES |  | NULL |
| `generated_at` | datetime | YES |  | NULL |
| `acknowledged_at` | datetime | YES |  | NULL |
| `metadata_json` | text | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `metadata_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_letters_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appraisal_letters_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appraisal_letters_employee` (`brand_id,employee_user_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uniq_hrms_appraisal_letter_type` (`brand_id,final_result_id,letter_type`)

### `hrms_appraisal_notifications`

- **Owner:** Result / Workflow notify helpers
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | YES |  | NULL |
| `assignment_id` | bigint unsigned | YES |  | NULL |
| `final_result_id` | bigint unsigned | YES |  | NULL |
| `recipient_user_id` | bigint unsigned | YES |  | NULL |
| `actor_user_id` | bigint unsigned | YES |  | NULL |
| `notification_type` | varchar(80) | NO |  | workflow |
| `title` | varchar(180) | NO |  | NULL |
| `message` | text | YES |  | NULL |
| `action_url` | varchar(500) | YES |  | NULL |
| `payload_json` | json | YES |  | NULL |
| `read_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** none
- **JSON fields:** `payload_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_notifications_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appraisal_notifications_brand_recipient` (`brand_id,recipient_user_id,read_at,created_at`)
  - INDEX `idx_hrms_appraisal_notifications_result` (`brand_id,final_result_id`)
  - INDEX `idx_hrms_appraisal_notifications_type` (`brand_id,notification_type,created_at`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_question_bank`

- **Owner:** AppraisalTemplateModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `bank_key` | varchar(100) | NO |  | NULL |
| `section_type` | varchar(80) | NO |  | general |
| `category` | varchar(120) | YES |  | NULL |
| `audience` | enum('employee','manager','hr','all') | NO |  | all |
| `question_text` | text | NO |  | NULL |
| `question_type` | varchar(40) | NO |  | text |
| `default_weight_pct` | decimal(7,2) | NO |  | 0.00 |
| `rating_anchor` | varchar(80) | YES |  | NULL |
| `evidence_required` | tinyint(1) | NO |  | 0 |
| `sort_order` | int unsigned | NO |  | 0 |
| `help_text` | text | YES |  | NULL |
| `options_json` | json | YES |  | NULL |
| `applicability_json` | json | YES |  | NULL |
| `status` | enum('active','inactive','archived') | NO |  | active |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `updated_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `options_json`, `applicability_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_question_bank_filter` (`brand_id,status,section_type,audience`)
  - INDEX `idx_hrms_appraisal_question_bank_type` (`brand_id,question_type`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_question_bank_key` (`brand_id,bank_key`)

### `hrms_appraisal_questions`

- **Owner:** AppraisalTemplateModel (legacy)
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `question_key` | varchar(100) | NO |  | NULL |
| `question_text` | text | NO |  | NULL |
| `question_type` | enum('rating_5','rating_10','text','yes_no','dropdown','kra','goal','competency','numeric','evidence','attendance','behavior','leadership','manager_only','hr_only') | NO |  | text |
| `options_json` | json | YES |  | NULL |
| `status` | enum('active','inactive','archived') | NO |  | active |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `options_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_questions_brand_status` (`brand_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_questions_key` (`brand_id,question_key`)

### `hrms_appraisal_rating_scales`

- **Owner:** AppraisalConfigurationModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `scale_code` | varchar(80) | NO |  | NULL |
| `scale_name` | varchar(160) | NO |  | NULL |
| `version_no` | int unsigned | NO |  | 1 |
| `cloned_from_scale_id` | bigint unsigned | YES |  | NULL |
| `configuration_json` | json | NO |  | NULL |
| `status` | enum('draft','active','inactive','archived') | NO |  | draft |
| `is_locked` | tinyint(1) | NO |  | 0 |
| `locked_at` | datetime | YES |  | NULL |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `configuration_json`
- **Indexes:**
  - INDEX `idx_app_rating_scale_clone` (`brand_id,cloned_from_scale_id`)
  - INDEX `idx_app_rating_scale_status` (`brand_id,status,is_locked`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_app_rating_scale_code` (`brand_id,scale_code`)

### `hrms_appraisal_recommendations`

- **Owner:** Workflow / Manager / Calibration
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `source_key` | enum('manager','hr','management','system') | NO |  | manager |
| `recommendation_type` | enum('salary_increment','promotion','confirmation','transfer','pip','training','no_change') | NO |  | no_change |
| `recommendation_status` | enum('recommended','approved','deferred','rejected','not_required') | NO |  | recommended |
| `recommendation_payload` | json | YES |  | NULL |
| `recommended_by_user_id` | bigint unsigned | YES |  | NULL |
| `approved_by_user_id` | bigint unsigned | YES |  | NULL |
| `effective_date` | date | YES |  | NULL |
| `status` | enum('active','archived','deleted') | NO |  | active |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `recommendation_status`, `status`
- **JSON fields:** `recommendation_payload`
- **Indexes:**
  - INDEX `idx_hrms_appr_reco_assignment` (`brand_id,assignment_id`)
  - INDEX `idx_hrms_appr_reco_cycle` (`brand_id,cycle_id`)
  - INDEX `idx_hrms_appr_reco_employee` (`brand_id,employee_user_id`)
  - INDEX `idx_hrms_appr_reco_source` (`brand_id,source_key,status`)
  - INDEX `idx_hrms_appr_reco_type` (`brand_id,recommendation_type,recommendation_status`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_review_answers`

- **Owner:** AppraisalReviewModel / Manager
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO |  | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `assignment_id` | bigint unsigned | NO | MUL | NULL |
| `review_id` | bigint unsigned | NO | MUL | NULL |
| `question_id` | bigint unsigned | NO | MUL | NULL |
| `rating_value` | decimal(7,2) | YES |  | NULL |
| `answer_text` | text | YES |  | NULL |
| `answer_json` | json | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** see columns
- **Status fields:** none
- **JSON fields:** `answer_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_answers_assignment` (`assignment_id`)
  - INDEX `idx_hrms_appraisal_answers_question` (`question_id`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_answer_question` (`review_id,question_id`)

### `hrms_appraisal_reviewer_overrides`

- **Owner:** AppraisalCycleModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO |  | NULL |
| `employee_user_id` | bigint unsigned | NO |  | NULL |
| `reviewer_user_id` | bigint unsigned | NO |  | NULL |
| `source_type` | enum('manual_override','department_manager','reporting_manager','project_lead','hr_owner') | NO |  | manual_override |
| `reason` | varchar(500) | YES |  | NULL |
| `is_active` | tinyint(1) | NO |  | 1 |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `updated_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** none
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_appraisal_reviewer_override_cycle` (`brand_id,cycle_id,is_active`)
  - INDEX `idx_appraisal_reviewer_override_reviewer` (`brand_id,reviewer_user_id`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_appraisal_reviewer_override` (`brand_id,cycle_id,employee_user_id`)

### `hrms_appraisal_reviews`

- **Owner:** AppraisalReviewModel / AppraisalManagerReviewModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `cycle_id` | bigint unsigned | NO | MUL | NULL |
| `assignment_id` | bigint unsigned | NO | MUL | NULL |
| `review_type` | enum('self','manager','hr') | NO |  | NULL |
| `reviewer_user_id` | bigint unsigned | YES |  | NULL |
| `overall_rating` | decimal(7,2) | YES |  | NULL |
| `overall_score` | decimal(7,2) | YES |  | NULL |
| `strengths` | text | YES |  | NULL |
| `improvement_areas` | text | YES |  | NULL |
| `comments` | text | YES |  | NULL |
| `recommendation_json` | json | YES |  | NULL |
| `status` | enum('draft','submitted','sent_back','finalized','cancelled') | NO |  | draft |
| `submitted_at` | datetime | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |
| `workflow_revision` | int unsigned | NO |  | 1 |
| `revision_no` | int unsigned | NO |  | 1 |
| `supersedes_id` | int unsigned | YES |  | NULL |
| `superseded_by_id` | int unsigned | YES |  | NULL |
| `superseded_at` | datetime | YES |  | NULL |
| `superseded_by_user_id` | int unsigned | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** yes | **assignment_id:** yes
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `recommendation_json`
- **Indexes:**
  - INDEX `idx_hrms_appraisal_reviews_cycle_type` (`cycle_id,review_type,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_appr_review_assign_type_rev` (`brand_id,assignment_id,review_type,revision_no`)
  - UNIQUE `uq_hrms_appraisal_reviews_type` (`assignment_id,review_type`)

### `hrms_appraisal_settings`

- **Owner:** AppraisalConfigurationModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | UNI | NULL |
| `rating_scale_json` | json | YES |  | NULL |
| `weightage_json` | json | YES |  | NULL |
| `grade_mapping_json` | json | YES |  | NULL |
| `visibility_rules_json` | json | YES |  | NULL |
| `reminder_rules_json` | json | YES |  | NULL |
| `status` | enum('active','inactive') | NO |  | active |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** see columns
- **Status fields:** `status`
- **JSON fields:** `rating_scale_json`, `weightage_json`, `grade_mapping_json`, `visibility_rules_json`, `reminder_rules_json`
- **Indexes:**
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_settings_brand` (`brand_id`)

### `hrms_appraisal_template_questions`

- **Owner:** AppraisalTemplateModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO |  | NULL |
| `template_id` | bigint unsigned | NO | MUL | NULL |
| `question_id` | bigint unsigned | NO | MUL | NULL |
| `section_name` | varchar(150) | NO |  | General |
| `audience` | enum('employee','manager','hr','all') | NO |  | all |
| `is_required` | tinyint(1) | NO |  | 1 |
| `weight_pct` | decimal(7,2) | NO |  | 0.00 |
| `sort_order` | int unsigned | NO |  | 0 |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** see columns
- **Status fields:** none
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_template_questions_question` (`question_id`)
  - INDEX `idx_hrms_appraisal_template_questions_template` (`template_id,sort_order`)
  - UNIQUE `PRIMARY` (`id`)

### `hrms_appraisal_template_sections`

- **Owner:** AppraisalTemplateModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `template_id` | bigint unsigned | NO |  | NULL |
| `section_key` | varchar(80) | NO |  | NULL |
| `section_name` | varchar(150) | NO |  | NULL |
| `section_type` | varchar(80) | NO |  | general |
| `audience` | enum('employee','manager','hr','all') | NO |  | all |
| `weight_pct` | decimal(7,2) | NO |  | 0.00 |
| `scoring_mode` | varchar(80) | NO |  | rating |
| `is_required` | tinyint(1) | NO |  | 1 |
| `sort_order` | int unsigned | NO |  | 0 |
| `description` | varchar(500) | YES |  | NULL |
| `status` | enum('active','inactive','archived') | NO |  | active |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** see columns
- **Status fields:** `status`
- **JSON fields:** none
- **Indexes:**
  - INDEX `idx_hrms_appraisal_template_sections_template` (`brand_id,template_id,status,sort_order`)
  - INDEX `idx_hrms_appraisal_template_sections_type` (`brand_id,section_type`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_template_section` (`brand_id,template_id,section_key`)

### `hrms_appraisal_templates`

- **Owner:** AppraisalTemplateModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `cloned_from_template_id` | bigint unsigned | YES |  | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `template_code` | varchar(80) | NO |  | NULL |
| `version_no` | int unsigned | NO |  | 1 |
| `template_name` | varchar(180) | NO |  | NULL |
| `description` | varchar(500) | YES |  | NULL |
| `applies_to_json` | json | YES |  | NULL |
| `rating_scale_json` | json | YES |  | NULL |
| `default_weight_json` | json | YES |  | NULL |
| `status` | enum('draft','active','inactive','archived') | NO |  | draft |
| `is_locked` | tinyint(1) | NO |  | 0 |
| `locked_by_cycle_id` | bigint unsigned | YES |  | NULL |
| `locked_at` | datetime | YES |  | NULL |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `applies_to_json`, `rating_scale_json`, `default_weight_json`
- **Indexes:**
  - INDEX `idx_app_tpl_clone` (`brand_id,cloned_from_template_id`)
  - INDEX `idx_app_tpl_locked` (`brand_id,is_locked`)
  - INDEX `idx_hrms_appraisal_templates_brand_status` (`brand_id,status`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_hrms_appraisal_templates_code` (`brand_id,template_code`)

### `hrms_appraisal_weight_profiles`

- **Owner:** AppraisalConfigurationModel
| Column | Type | Null | Key | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL |
| `brand_id` | bigint unsigned | NO | MUL | NULL |
| `profile_code` | varchar(80) | NO |  | NULL |
| `profile_name` | varchar(160) | NO |  | NULL |
| `version_no` | int unsigned | NO |  | 1 |
| `cloned_from_profile_id` | bigint unsigned | YES |  | NULL |
| `configuration_json` | json | NO |  | NULL |
| `status` | enum('draft','active','inactive','archived') | NO |  | draft |
| `is_locked` | tinyint(1) | NO |  | 0 |
| `locked_at` | datetime | YES |  | NULL |
| `created_by_user_id` | bigint unsigned | YES |  | NULL |
| `created_at` | datetime | NO |  | CURRENT_TIMESTAMP |
| `updated_at` | datetime | YES |  | NULL |

- **PK:** `id`
- **brand_id:** yes | **cycle_id:** no | **assignment_id:** no
- **user/employee/reviewer IDs:** yes
- **Status fields:** `status`
- **JSON fields:** `configuration_json`
- **Indexes:**
  - INDEX `idx_app_weight_profile_clone` (`brand_id,cloned_from_profile_id`)
  - INDEX `idx_app_weight_profile_status` (`brand_id,status,is_locked`)
  - UNIQUE `PRIMARY` (`id`)
  - UNIQUE `uq_app_weight_profile_code` (`brand_id,profile_code`)


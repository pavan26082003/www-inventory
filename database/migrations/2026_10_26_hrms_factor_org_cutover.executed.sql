UPDATE `factor_db2`.branches SET brand_id='BR26W3Z5V8AD' WHERE id='BH268666XV85' AND brand_id='Artic-Fox-Code';

UPDATE `factor_db2`.branches SET brand_id='BR26W3Z5V8AD' WHERE id='BH2694RPE5FP' AND brand_id='Artic-Fox-Code';

UPDATE `factor_db2`.branches SET brand_id='BR26W3Z5V8AD' WHERE id='BH26DLHS95Z5' AND brand_id='Artic-Fox-Code';

UPDATE `factor_db2`.branches SET brand_id='BR26W3Z5V8AD' WHERE id='BH26E6Y2K6KY' AND brand_id='Artic-Fox-Code';

UPDATE `factor_db2`.branches SET brand_id='BR26W3Z5V8AD' WHERE id='BH26NDX76FG5' AND brand_id='Artic-Fox-Code';

DROP VIEW `hrms_db`.`hrms_v_attendance_corrections`;

DROP VIEW `hrms_db`.`hrms_v_daily_attendance`;

DROP VIEW `hrms_db`.`hrms_v_manual_attendance_items`;

DROP VIEW `hrms_db`.`hrms_v_monthly_attendance_summaries`;

ALTER TABLE `hrms_db`.`hrms_attendance_correction_notes` DROP FOREIGN KEY `fk_hrms_attendance_correction_notes_brand`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP FOREIGN KEY `fk_hrms_attendance_corrections_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP FOREIGN KEY `fk_hrms_attendance_corrections_brand`;

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` DROP FOREIGN KEY `fk_hrms_attendance_daily_rollups_brand`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP FOREIGN KEY `fk_hrms_attendance_locations_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP FOREIGN KEY `fk_hrms_attendance_locations_brand`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP FOREIGN KEY `fk_hrms_attendance_punches_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP FOREIGN KEY `fk_hrms_attendance_punches_brand`;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` DROP FOREIGN KEY `fk_hrms_attendance_report_exports_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` DROP FOREIGN KEY `fk_hrms_attendance_report_exports_brand`;

ALTER TABLE `hrms_db`.`hrms_audit_logs` DROP FOREIGN KEY `fk_hrms_audit_branch`;

ALTER TABLE `hrms_db`.`hrms_audit_logs` DROP FOREIGN KEY `fk_hrms_audit_brand`;

ALTER TABLE `hrms_db`.`hrms_branches` DROP FOREIGN KEY `fk_hrms_branches_brand`;

ALTER TABLE `hrms_db`.`hrms_brand_settings` DROP FOREIGN KEY `fk_hrms_brand_settings_brand`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP FOREIGN KEY `fk_hrms_daily_attendance_branch`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP FOREIGN KEY `fk_hrms_daily_attendance_brand`;

ALTER TABLE `hrms_db`.`hrms_departments` DROP FOREIGN KEY `fk_hrms_departments_branch`;

ALTER TABLE `hrms_db`.`hrms_departments` DROP FOREIGN KEY `fk_hrms_departments_brand`;

ALTER TABLE `hrms_db`.`hrms_designations` DROP FOREIGN KEY `fk_hrms_designations_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` DROP FOREIGN KEY `fk_hrms_emp_att_profiles_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_position_assignments` DROP FOREIGN KEY `fk_hrms_epa_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_components` DROP FOREIGN KEY `fk_hrms_emp_salary_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` DROP FOREIGN KEY `fk_hrms_emp_salary_brand`;

ALTER TABLE `hrms_db`.`hrms_erp_brand_links` DROP FOREIGN KEY `fk_hrms_erp_brand_links_brand`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` DROP FOREIGN KEY `fk_hrms_ext_att_branch`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` DROP FOREIGN KEY `fk_hrms_ext_att_brand`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_sync_runs` DROP FOREIGN KEY `fk_hrms_ext_sync_brand`;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` DROP FOREIGN KEY `fk_hrms_ext_company_branch`;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` DROP FOREIGN KEY `fk_hrms_ext_company_brand`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP FOREIGN KEY `fk_hrms_ext_device_branch`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP FOREIGN KEY `fk_hrms_ext_device_brand`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP FOREIGN KEY `fk_hrms_manual_attendance_batches_branch`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP FOREIGN KEY `fk_hrms_manual_attendance_batches_brand`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` DROP FOREIGN KEY `fk_hrms_manual_attendance_items_branch`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` DROP FOREIGN KEY `fk_hrms_manual_attendance_items_brand`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP FOREIGN KEY `fk_hrms_monthly_attendance_branch`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP FOREIGN KEY `fk_hrms_monthly_attendance_brand`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP FOREIGN KEY `fk_hrms_calendar_events_branch`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP FOREIGN KEY `fk_hrms_calendar_events_brand`;

ALTER TABLE `hrms_db`.`hrms_org_rule_audit_logs` DROP FOREIGN KEY `fk_hrms_org_rule_audit_brand`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP FOREIGN KEY `fk_hrms_org_rule_sets_branch`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP FOREIGN KEY `fk_hrms_org_rule_sets_brand`;

ALTER TABLE `hrms_db`.`hrms_org_rules` DROP FOREIGN KEY `fk_hrms_org_rules_brand`;

ALTER TABLE `hrms_db`.`hrms_org_units` DROP FOREIGN KEY `fk_hrms_org_units_branch`;

ALTER TABLE `hrms_db`.`hrms_org_units` DROP FOREIGN KEY `fk_hrms_org_units_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_audit_logs` DROP FOREIGN KEY `fk_hrms_payroll_audit_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` DROP FOREIGN KEY `fk_hrms_payroll_component_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` DROP FOREIGN KEY `fk_hrms_erp_export_item_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` DROP FOREIGN KEY `fk_hrms_erp_export_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_item_components` DROP FOREIGN KEY `fk_hrms_payroll_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP FOREIGN KEY `fk_hrms_payroll_item_branch`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP FOREIGN KEY `fk_hrms_payroll_item_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP FOREIGN KEY `fk_hrms_payroll_runs_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` DROP FOREIGN KEY `fk_hrms_payroll_stat_brand`;

ALTER TABLE `hrms_db`.`hrms_payslips` DROP FOREIGN KEY `fk_hrms_payslip_brand`;

ALTER TABLE `hrms_db`.`hrms_position_seats` DROP FOREIGN KEY `fk_hrms_position_seats_brand`;

ALTER TABLE `hrms_db`.`hrms_positions` DROP FOREIGN KEY `fk_hrms_positions_branch`;

ALTER TABLE `hrms_db`.`hrms_positions` DROP FOREIGN KEY `fk_hrms_positions_brand`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_attempts` DROP FOREIGN KEY `fk_hrms_recruitment_attempt_brand`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` DROP FOREIGN KEY `fk_hrms_recruitment_outbox_brand`;

ALTER TABLE `hrms_db`.`hrms_salary_template_components` DROP FOREIGN KEY `fk_hrms_salary_tpl_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_salary_templates` DROP FOREIGN KEY `fk_hrms_salary_templates_brand`;

ALTER TABLE `hrms_db`.`hrms_shifts` DROP FOREIGN KEY `fk_hrms_shifts_branch`;

ALTER TABLE `hrms_db`.`hrms_shifts` DROP FOREIGN KEY `fk_hrms_shifts_brand`;

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP FOREIGN KEY `fk_hrms_user_roles_branch`;

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP FOREIGN KEY `fk_hrms_user_roles_brand`;

ALTER TABLE `hrms_db`.`hrms_user_settings` DROP FOREIGN KEY `fk_hrms_user_settings_brand`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP FOREIGN KEY `fk_hrms_user_shift_branch`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP FOREIGN KEY `fk_hrms_user_shift_brand`;

ALTER TABLE `hrms_db`.`hrms_users` DROP FOREIGN KEY `fk_hrms_users_branch`;

ALTER TABLE `hrms_db`.`hrms_users` DROP FOREIGN KEY `fk_hrms_users_brand`;

ALTER TABLE `hrms_db`.`hrms_workforce_authority` DROP FOREIGN KEY `fk_hrms_workforce_authority_brand`;

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` DROP FOREIGN KEY `fk_hrms_wf_exc_brand`;

UPDATE `hrms_db`.hrms_designations SET reports_to_designation_id=NULL WHERE brand_id=205;

UPDATE `hrms_db`.hrms_positions SET reports_to_position_id=NULL WHERE brand_id=205;

UPDATE `hrms_db`.hrms_org_units SET parent_id=NULL, head_employee_id=NULL WHERE brand_id=205;

UPDATE `hrms_db`.hrms_departments SET manager_user_id=NULL WHERE brand_id=205;

UPDATE `hrms_db`.hrms_users SET department_id=NULL, designation_id=NULL WHERE brand_id=205;

DELETE FROM `hrms_db`.`dms_document_types` WHERE brand_id=205;

DELETE FROM `hrms_db`.`dms_documents` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_announcement_reads` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_announcements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_acknowledgements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_action_requests` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_approval_steps` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_audit_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_calibration_adjustments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_calibrations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_cycles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_evidence_files` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_final_results` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_kra_library` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_leaderboard_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_leaderboard_snapshots` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_letters` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_notifications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_outcome_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_outcome_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_outcome_packages` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_question_bank` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_questions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_rating_scales` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_recommendations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_review_answers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_reviewer_overrides` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_template_questions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_template_sections` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_appraisal_weight_profiles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_correction_notes` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_daily_rollups` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_day_resolutions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_evidence_segments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_leave_policies` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_punches` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_report_exports` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_audit_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_branches` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_brand_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_candidate_form_template_fields` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_candidate_form_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_documents` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_employment_periods` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_import_batches` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_invitations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_job_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_position_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_salary_components` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_actions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_activity` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_cases` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_entries` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_people` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_er_v2_resolutions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_access_actions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_acknowledgements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_case_approvals` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_case_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_case_participants` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_case_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_checklist_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_checklist_requirements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_clearance_assets` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_clearance_confirmations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_documents` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_integration_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_interviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_knowledge_transfer_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_knowledge_transfer_plans` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_notice_details` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_notification_deliveries` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_records` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_replacement_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_settlement_lines` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_settlements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_task_dependencies` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_task_evidence` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_task_waivers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_tasks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_activity` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_approvals` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_cases` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_settlement_lines` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_settlements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_task_evidence` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_task_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_v2_tasks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_exit_workstreams` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_external_attendance_imports` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_external_attendance_sync_runs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_external_company_mappings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_external_device_mappings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_external_employee_mappings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_assignment_days` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_assignment_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_assignment_exceptions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_assignment_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_employee_profiles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_expense_claim_expenses` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_expense_claim_proofs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_expense_claims` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_policy_profiles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_field_work_types` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_headcount_plans` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hiring_requests` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_actions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_approvals` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_contact_attempts` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_decisions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_escalations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_evidence` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_findings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_notifications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_participants` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_sla_rules` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_statements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_case_types` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_hr_cases` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_leave_balances` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_leave_transactions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_location_attendance_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_main_user_sync_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_manual_attendance_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_message_attachments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_message_reactions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_message_thread_members` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_message_threads` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_messages` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_monthly_attendance_summaries` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_offer_letter_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_ack_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_acknowledgements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_asset_handovers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_document_checklist` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_document_requirements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_document_versions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_records` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_task_requirements` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_onboarding_tasks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_org_rule_audit_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_adjustments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_audit_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_component_definitions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_erp_export_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_finance_exports` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_run_item_components` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_statutory_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_answers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_component_scores` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_questions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_reviewer_answers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_reviewer_policies` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_source_scores` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_appraisal_verifications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_bands` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_checkins` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_component_reviewers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_development` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_framework_applicability` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_framework_components` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_frameworks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_kpi_evidence` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_kpi_updates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_kpi_verifications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_kpis` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_objective_updates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_objective_verifications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_objectives` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_outcome_rules` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_outcomes` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_periods` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_quarterly_component_snapshots` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_quarterly_ratings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_quarterly_reviewers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_quarterly_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_recommendations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_review_model_groups` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_review_models` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_review_objectives` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_review_types` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_rules` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_performance_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_permission_audit_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_position_bootstrap_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_public_form_email_invites` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_public_form_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_public_form_submissions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_activity_log` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_application_forms` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_application_reviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_application_stage_history` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_applications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_assessments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_candidates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_communication_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_communications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_decisions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_hiring_exceptions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_hiring_requests` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_interview_panel` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_interviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_job_stages` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_jobs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_offers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_onboarding_cases` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_onboarding_identity_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_onboarding_tasks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_referral_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_referral_rewards` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_referrals` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_rec_v2_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_applications` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_candidates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_communication_attempts` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_communication_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_handoffs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_interview_kits` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_interview_panelists` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_interview_scorecards` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_interviews` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_jobs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_offer_versions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_offers` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_onboarding_uploads` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_pre_offer_cases` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_pre_offer_documents` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_pre_offer_tokens` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_referral_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_referrals` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_selection_decisions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_sla_rules` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_sources` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_workflow_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_request_notes` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_requests` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_salary_template_components` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_talent_activity_timeline` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_talent_email_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_talent_job_source_clicks` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_talent_job_source_links` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_user_permission_overrides` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_user_roles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_user_settings` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_user_shift_assignments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_work_progress_snapshots` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_work_sync_logs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_work_transition_queue` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_workforce_authority` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_workforce_exceptions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_conversation_members` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_conversations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_directory_profiles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_message_attachments` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_message_reactions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`msg_messages` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_corrections` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_attendance_profiles` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_manual_attendance_batches` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_org_calendar_events` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_org_rules` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_erp_exports` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payslips` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_position_seats` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_recruitment_communication_outbox` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_daily_attendance` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_run_items` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_positions` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_attendance_locations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_employee_salary_structures` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_org_units` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_payroll_runs` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_shifts` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_org_rule_sets` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_salary_templates` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_designations` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_users` WHERE brand_id=205;

DELETE FROM `hrms_db`.`hrms_departments` WHERE brand_id=205;

ALTER TABLE `hrms_db`.`dms_documents` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`dms_documents` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`dms_documents` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`dms_documents` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_appraisal_assignments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_appraisal_cycles` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP INDEX `fk_hrms_attendance_corrections_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_corrections` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` ADD INDEX `fk_hrms_attendance_corrections_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `idx_hrms_attendance_day_resolution_branch_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_day_resolutions` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD INDEX `idx_hrms_attendance_day_resolution_branch_date` (`brand_id`, `branch_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_evidence_segments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP INDEX `idx_hrms_attendance_locations_branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_locations` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` ADD INDEX `idx_hrms_attendance_locations_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP INDEX `fk_hrms_attendance_punches_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_punches` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` ADD INDEX `fk_hrms_attendance_punches_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` DROP INDEX `fk_hrms_attendance_report_exports_branch`;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_attendance_report_exports` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` ADD INDEX `fk_hrms_attendance_report_exports_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_audit_logs` DROP INDEX `idx_hrms_audit_branch_id`;

ALTER TABLE `hrms_db`.`hrms_audit_logs` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_audit_logs` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_audit_logs` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_audit_logs` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_audit_logs` ADD INDEX `idx_hrms_audit_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_attendance_branch_date`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_daily_attendance` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_attendance_branch_date` (`branch_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_departments` DROP INDEX `idx_hrms_departments_branch_id`;

ALTER TABLE `hrms_db`.`hrms_departments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_departments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_departments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_departments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_departments` ADD INDEX `idx_hrms_departments_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_employee_job_assignments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` DROP INDEX `idx_hrms_exit_chk_req_scope`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_exit_checklist_requirements` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` ADD INDEX `idx_hrms_exit_chk_req_scope` (`brand_id`, `branch_id`, `department_id`);

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` DROP INDEX `fk_hrms_ext_att_branch`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_external_attendance_imports` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` ADD INDEX `fk_hrms_ext_att_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` DROP INDEX `idx_hrms_ext_company_branch`;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` ADD COLUMN `default_branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_external_company_mappings` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`default_branch_id`
         SET t.`default_branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` DROP COLUMN `default_branch_id`;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` CHANGE `default_branch_id__factor` `default_branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` ADD INDEX `idx_hrms_ext_company_branch` (`default_branch_id`);

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP INDEX `idx_hrms_ext_device_brand_branch`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP INDEX `fk_hrms_ext_device_branch`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_external_device_mappings` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` ADD INDEX `idx_hrms_ext_device_brand_branch` (`brand_id`, `branch_id`);

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` ADD INDEX `fk_hrms_ext_device_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_field_assignments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_field_assignments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_field_assignments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_field_assignments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP INDEX `idx_hcp_scope`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_headcount_plans` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD INDEX `idx_hcp_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`, `employment_type`);

ALTER TABLE `hrms_db`.`hrms_hiring_requests` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_hiring_requests` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_hiring_requests` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_hiring_requests` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_hr_cases` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_location_attendance_events` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP INDEX `idx_hrms_manual_attendance_batches_branch_id`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_manual_attendance_batches` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` ADD INDEX `idx_hrms_manual_attendance_batches_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` DROP INDEX `fk_hrms_manual_attendance_items_branch`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_manual_attendance_items` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` ADD INDEX `fk_hrms_manual_attendance_items_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP INDEX `idx_hrms_monthly_attendance_branch_month`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_monthly_attendance_summaries` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` ADD INDEX `idx_hrms_monthly_attendance_branch_month` (`branch_id`, `attendance_month`);

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_offer_letter_templates` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` DROP INDEX `idx_hrms_onb_doc_req_scope`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_onboarding_document_requirements` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` ADD INDEX `idx_hrms_onb_doc_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` DROP INDEX `idx_hrms_onb_task_req_scope`;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_onboarding_task_requirements` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` ADD INDEX `idx_hrms_onb_task_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP INDEX `idx_hrms_calendar_events_branch`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_org_calendar_events` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` ADD INDEX `idx_hrms_calendar_events_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP INDEX `idx_hrms_org_rule_sets_branch`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_org_rule_sets` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD INDEX `idx_hrms_org_rule_sets_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_org_units` DROP INDEX `idx_hrms_org_units_branch`;

ALTER TABLE `hrms_db`.`hrms_org_units` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_org_units` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_org_units` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_org_units` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_org_units` ADD INDEX `idx_hrms_org_units_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP INDEX `idx_hrms_payroll_adjustments_scope`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_payroll_adjustments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD INDEX `idx_hrms_payroll_adjustments_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP INDEX `fk_hrms_payroll_item_branch`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_payroll_run_items` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` ADD INDEX `fk_hrms_payroll_item_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_positions` DROP INDEX `idx_hrms_positions_branch`;

ALTER TABLE `hrms_db`.`hrms_positions` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_positions` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_positions` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_positions` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_positions` ADD INDEX `idx_hrms_positions_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_rec_v2_hiring_requests` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_rec_v2_jobs` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_recruitment_jobs` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_requests` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_requests` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_requests` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_requests` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_shifts` DROP INDEX `idx_hrms_shifts_branch_id`;

ALTER TABLE `hrms_db`.`hrms_shifts` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_shifts` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_shifts` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_shifts` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_shifts` ADD INDEX `idx_hrms_shifts_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP INDEX `uq_hrms_user_roles_scope`;

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP INDEX `idx_hrms_user_roles_branch_id`;

ALTER TABLE `hrms_db`.`hrms_user_roles` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_user_roles` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_user_roles` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_user_roles` ADD UNIQUE INDEX `uq_hrms_user_roles_scope` (`brand_id`, `branch_id`, `user_id`, `role_id`);

ALTER TABLE `hrms_db`.`hrms_user_roles` ADD INDEX `idx_hrms_user_roles_branch_id` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP INDEX `fk_hrms_user_shift_branch`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_user_shift_assignments` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` ADD INDEX `fk_hrms_user_shift_branch` (`branch_id`);

ALTER TABLE `hrms_db`.`hrms_users` DROP INDEX `idx_hrms_users_branch_id`;

ALTER TABLE `hrms_db`.`hrms_users` ADD COLUMN `branch_id__factor` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_users` t
         INNER JOIN `hrms_db`.hrms_branches b ON b.id = t.`branch_id`
         SET t.`branch_id__factor` = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> '';

ALTER TABLE `hrms_db`.`hrms_users` DROP COLUMN `branch_id`;

ALTER TABLE `hrms_db`.`hrms_users` CHANGE `branch_id__factor` `branch_id` VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

ALTER TABLE `hrms_db`.`hrms_users` ADD INDEX `idx_hrms_users_branch_id` (`branch_id`);

CREATE TABLE `hrms_db`.hrms_work_location_settings (
        factor_branch_id VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
        address TEXT NULL,
        city VARCHAR(100) NULL,
        state VARCHAR(100) NULL,
        country VARCHAR(100) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        PRIMARY KEY (factor_branch_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `hrms_db`.hrms_work_location_settings (factor_branch_id, address, city, state, country, created_at)
     SELECT factor_branch_id, address, city, state, country, created_at
     FROM `hrms_db`.hrms_branches
     WHERE brand_id=203 AND factor_branch_id IS NOT NULL AND factor_branch_id <> '';

ALTER TABLE `hrms_db`.hrms_work_location_settings
     ADD CONSTRAINT fk_hrms_work_location_settings_branch
     FOREIGN KEY (factor_branch_id) REFERENCES `factor_db2`.branches (id);

ALTER TABLE `hrms_db`.`dms_document_types` DROP INDEX `uq_dms_doc_type_brand_code`;

ALTER TABLE `hrms_db`.`dms_document_types` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`dms_document_types` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`dms_document_types` ADD UNIQUE INDEX `uq_dms_doc_type_brand_code` (`brand_id`, `document_code`);

ALTER TABLE `hrms_db`.`dms_documents` DROP INDEX `idx_dms_doc_brand`;

ALTER TABLE `hrms_db`.`dms_documents` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`dms_documents` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`dms_documents` ADD INDEX `idx_dms_doc_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_announcement_reads` DROP INDEX `unique_user_announcement`;

ALTER TABLE `hrms_db`.`hrms_announcement_reads` DROP INDEX `idx_ar_user_brand`;

ALTER TABLE `hrms_db`.`hrms_announcement_reads` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_announcement_reads` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_announcement_reads` ADD UNIQUE INDEX `unique_user_announcement` (`brand_id`, `announcement_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_announcement_reads` ADD INDEX `idx_ar_user_brand` (`brand_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_announcements` DROP INDEX `idx_ann_brand_status`;

ALTER TABLE `hrms_db`.`hrms_announcements` DROP INDEX `idx_ann_brand_created`;

ALTER TABLE `hrms_db`.`hrms_announcements` DROP INDEX `idx_ann_brand_pinned`;

ALTER TABLE `hrms_db`.`hrms_announcements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_announcements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_announcements` ADD INDEX `idx_ann_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_announcements` ADD INDEX `idx_ann_brand_created` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_announcements` ADD INDEX `idx_ann_brand_pinned` (`brand_id`, `is_pinned`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` DROP INDEX `uniq_hrms_appraisal_ack_result_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` DROP INDEX `idx_hrms_appraisal_ack_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` DROP INDEX `idx_hrms_appraisal_ack_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` DROP INDEX `idx_hrms_appraisal_ack_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_acknowledgements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` ADD UNIQUE INDEX `uniq_hrms_appraisal_ack_result_employee` (`brand_id`, `final_result_id`, `employee_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` ADD INDEX `idx_hrms_appraisal_ack_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` ADD INDEX `idx_hrms_appraisal_ack_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_acknowledgements` ADD INDEX `idx_hrms_appraisal_ack_employee` (`brand_id`, `employee_user_id`, `acknowledgement_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `uniq_hrms_appraisal_action_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_appr_action_idempotency`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_hrms_appraisal_action_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_hrms_appraisal_action_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_hrms_appraisal_action_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_hrms_appraisal_action_target`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_hrms_appraisal_action_recommendation`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` DROP INDEX `idx_appr_action_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_action_requests` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD UNIQUE INDEX `uniq_hrms_appraisal_action_type` (`brand_id`, `final_result_id`, `action_type`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD UNIQUE INDEX `idx_appr_action_idempotency` (`brand_id`, `idempotency_key`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_hrms_appraisal_action_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_hrms_appraisal_action_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_hrms_appraisal_action_employee` (`brand_id`, `employee_user_id`, `action_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_hrms_appraisal_action_target` (`brand_id`, `target_module`, `action_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_hrms_appraisal_action_recommendation` (`brand_id`, `recommendation_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_action_requests` ADD INDEX `idx_appr_action_status` (`brand_id`, `action_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` DROP INDEX `idx_hrms_appr_steps_brand_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` DROP INDEX `idx_hrms_appr_steps_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` DROP INDEX `idx_hrms_appr_steps_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` DROP INDEX `idx_hrms_appr_steps_step`;

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` DROP INDEX `idx_app_approval_send_back`;

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_approval_steps` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` ADD INDEX `idx_hrms_appr_steps_brand_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` ADD INDEX `idx_hrms_appr_steps_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` ADD INDEX `idx_hrms_appr_steps_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` ADD INDEX `idx_hrms_appr_steps_step` (`brand_id`, `step_key`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_approval_steps` ADD INDEX `idx_app_approval_send_back` (`brand_id`, `send_back_to`);

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` DROP INDEX `uq_hrms_appraisal_assignment_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` DROP INDEX `idx_hrms_appraisal_assignments_reviewer`;

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` DROP INDEX `idx_hrms_appraisal_assignments_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` ADD UNIQUE INDEX `uq_hrms_appraisal_assignment_employee` (`brand_id`, `cycle_id`, `employee_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` ADD INDEX `idx_hrms_appraisal_assignments_reviewer` (`brand_id`, `reviewer_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_assignments` ADD INDEX `idx_hrms_appraisal_assignments_employee` (`brand_id`, `employee_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_audit_logs` DROP INDEX `idx_hrms_appraisal_audit_brand_created`;

ALTER TABLE `hrms_db`.`hrms_appraisal_audit_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_audit_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_audit_logs` ADD INDEX `idx_hrms_appraisal_audit_brand_created` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_calibration_adjustments` DROP INDEX `idx_app_cal_adj_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_calibration_adjustments` DROP INDEX `idx_app_cal_adj_calibration`;

ALTER TABLE `hrms_db`.`hrms_appraisal_calibration_adjustments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_calibration_adjustments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_calibration_adjustments` ADD INDEX `idx_app_cal_adj_assignment` (`brand_id`, `assignment_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_calibration_adjustments` ADD INDEX `idx_app_cal_adj_calibration` (`brand_id`, `calibration_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_calibrations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_calibrations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP INDEX `uq_hrms_appraisal_cycles_code`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP INDEX `idx_hrms_appraisal_cycles_brand_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP INDEX `idx_app_cycle_rating_scale`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP INDEX `idx_app_cycle_weight_profile`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` DROP INDEX `idx_app_cycle_reviewer_mode`;

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_cycles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD UNIQUE INDEX `uq_hrms_appraisal_cycles_code` (`brand_id`, `cycle_code`);

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD INDEX `idx_hrms_appraisal_cycles_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD INDEX `idx_app_cycle_rating_scale` (`brand_id`, `rating_scale_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD INDEX `idx_app_cycle_weight_profile` (`brand_id`, `weight_profile_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_cycles` ADD INDEX `idx_app_cycle_reviewer_mode` (`brand_id`, `reviewer_mode`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` DROP INDEX `idx_hrms_appraisal_evidence_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` DROP INDEX `idx_hrms_appraisal_evidence_review`;

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` DROP INDEX `idx_hrms_appraisal_evidence_user`;

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` DROP INDEX `idx_hrms_appraisal_evidence_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_evidence_files` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` ADD INDEX `idx_hrms_appraisal_evidence_assignment` (`brand_id`, `assignment_id`, `question_id`, `status`, `deleted`);

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` ADD INDEX `idx_hrms_appraisal_evidence_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` ADD INDEX `idx_hrms_appraisal_evidence_user` (`brand_id`, `employee_user_id`, `factor_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_evidence_files` ADD INDEX `idx_hrms_appraisal_evidence_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_final_results` DROP INDEX `idx_hrms_appraisal_results_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_final_results` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_final_results` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_final_results` ADD INDEX `idx_hrms_appraisal_results_employee` (`brand_id`, `employee_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_kra_library` DROP INDEX `uq_hrms_appraisal_kra_library_key`;

ALTER TABLE `hrms_db`.`hrms_appraisal_kra_library` DROP INDEX `idx_hrms_appraisal_kra_library_filter`;

ALTER TABLE `hrms_db`.`hrms_appraisal_kra_library` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_kra_library` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_kra_library` ADD UNIQUE INDEX `uq_hrms_appraisal_kra_library_key` (`brand_id`, `kra_key`);

ALTER TABLE `hrms_db`.`hrms_appraisal_kra_library` ADD INDEX `idx_hrms_appraisal_kra_library_filter` (`brand_id`, `status`, `section_type`, `audience`);

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_settings` DROP INDEX `uq_hrms_appraisal_settings_brand`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_leaderboard_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_settings` ADD UNIQUE INDEX `uq_hrms_appraisal_settings_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` DROP INDEX `uq_hrms_appraisal_snapshot_user_period`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` DROP INDEX `idx_hrms_appraisal_snapshot_brand_period`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` DROP INDEX `idx_hrms_appraisal_snapshot_rank`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` DROP INDEX `idx_hrms_appraisal_snapshot_score`;

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` ADD UNIQUE INDEX `uq_hrms_appraisal_snapshot_user_period` (`brand_id`, `user_id`, `period_type`, `period_start`, `period_end`);

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` ADD INDEX `idx_hrms_appraisal_snapshot_brand_period` (`brand_id`, `period_type`, `period_start`, `period_end`);

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` ADD INDEX `idx_hrms_appraisal_snapshot_rank` (`brand_id`, `period_type`, `period_start`, `rank_no`);

ALTER TABLE `hrms_db`.`hrms_appraisal_leaderboard_snapshots` ADD INDEX `idx_hrms_appraisal_snapshot_score` (`brand_id`, `period_type`, `period_start`, `performance_score`);

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` DROP INDEX `uniq_hrms_appraisal_letter_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` DROP INDEX `idx_hrms_appraisal_letters_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` DROP INDEX `idx_hrms_appraisal_letters_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` DROP INDEX `idx_hrms_appraisal_letters_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_letters` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` ADD UNIQUE INDEX `uniq_hrms_appraisal_letter_type` (`brand_id`, `final_result_id`, `letter_type`);

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` ADD INDEX `idx_hrms_appraisal_letters_employee` (`brand_id`, `employee_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` ADD INDEX `idx_hrms_appraisal_letters_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_letters` ADD INDEX `idx_hrms_appraisal_letters_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` DROP INDEX `idx_hrms_appraisal_notifications_brand_recipient`;

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` DROP INDEX `idx_hrms_appraisal_notifications_result`;

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` DROP INDEX `idx_hrms_appraisal_notifications_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` DROP INDEX `idx_hrms_appraisal_notifications_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_notifications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` ADD INDEX `idx_hrms_appraisal_notifications_brand_recipient` (`brand_id`, `recipient_user_id`, `read_at`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` ADD INDEX `idx_hrms_appraisal_notifications_result` (`brand_id`, `final_result_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` ADD INDEX `idx_hrms_appraisal_notifications_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_notifications` ADD INDEX `idx_hrms_appraisal_notifications_type` (`brand_id`, `notification_type`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_events` DROP INDEX `idx_appraisal_outcome_event_package`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_events` DROP INDEX `idx_appraisal_outcome_event_item`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_outcome_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_events` ADD INDEX `idx_appraisal_outcome_event_package` (`brand_id`, `package_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_events` ADD INDEX `idx_appraisal_outcome_event_item` (`brand_id`, `item_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` DROP INDEX `uq_appraisal_outcome_item_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` DROP INDEX `idx_appraisal_outcome_item_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` DROP INDEX `idx_appraisal_outcome_item_recommendation`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` DROP INDEX `idx_appraisal_outcome_item_package`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_outcome_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` ADD UNIQUE INDEX `uq_appraisal_outcome_item_type` (`brand_id`, `package_id`, `action_type`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` ADD INDEX `idx_appraisal_outcome_item_status` (`brand_id`, `execution_status`, `effective_date`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` ADD INDEX `idx_appraisal_outcome_item_recommendation` (`brand_id`, `recommendation_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_items` ADD INDEX `idx_appraisal_outcome_item_package` (`brand_id`, `package_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` DROP INDEX `uq_appraisal_outcome_package_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` DROP INDEX `idx_appraisal_outcome_package_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` DROP INDEX `idx_appraisal_outcome_package_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` DROP INDEX `idx_appraisal_outcome_package_result`;

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_outcome_packages` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` ADD UNIQUE INDEX `uq_appraisal_outcome_package_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` ADD INDEX `idx_appraisal_outcome_package_cycle` (`brand_id`, `cycle_id`, `package_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` ADD INDEX `idx_appraisal_outcome_package_employee` (`brand_id`, `employee_user_id`, `package_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_outcome_packages` ADD INDEX `idx_appraisal_outcome_package_result` (`brand_id`, `final_result_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` DROP INDEX `uq_hrms_appraisal_question_bank_key`;

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` DROP INDEX `idx_hrms_appraisal_question_bank_filter`;

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` DROP INDEX `idx_hrms_appraisal_question_bank_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_question_bank` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` ADD UNIQUE INDEX `uq_hrms_appraisal_question_bank_key` (`brand_id`, `bank_key`);

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` ADD INDEX `idx_hrms_appraisal_question_bank_filter` (`brand_id`, `status`, `section_type`, `audience`);

ALTER TABLE `hrms_db`.`hrms_appraisal_question_bank` ADD INDEX `idx_hrms_appraisal_question_bank_type` (`brand_id`, `question_type`);

ALTER TABLE `hrms_db`.`hrms_appraisal_questions` DROP INDEX `uq_hrms_appraisal_questions_key`;

ALTER TABLE `hrms_db`.`hrms_appraisal_questions` DROP INDEX `idx_hrms_appraisal_questions_brand_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_questions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_questions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_questions` ADD UNIQUE INDEX `uq_hrms_appraisal_questions_key` (`brand_id`, `question_key`);

ALTER TABLE `hrms_db`.`hrms_appraisal_questions` ADD INDEX `idx_hrms_appraisal_questions_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` DROP INDEX `uq_app_rating_scale_code`;

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` DROP INDEX `idx_app_rating_scale_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` DROP INDEX `idx_app_rating_scale_clone`;

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_rating_scales` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` ADD UNIQUE INDEX `uq_app_rating_scale_code` (`brand_id`, `scale_code`);

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` ADD INDEX `idx_app_rating_scale_status` (`brand_id`, `status`, `is_locked`);

ALTER TABLE `hrms_db`.`hrms_appraisal_rating_scales` ADD INDEX `idx_app_rating_scale_clone` (`brand_id`, `cloned_from_scale_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` DROP INDEX `idx_hrms_appr_reco_assignment`;

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` DROP INDEX `idx_hrms_appr_reco_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` DROP INDEX `idx_hrms_appr_reco_employee`;

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` DROP INDEX `idx_hrms_appr_reco_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` DROP INDEX `idx_hrms_appr_reco_source`;

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_recommendations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` ADD INDEX `idx_hrms_appr_reco_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` ADD INDEX `idx_hrms_appr_reco_cycle` (`brand_id`, `cycle_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` ADD INDEX `idx_hrms_appr_reco_employee` (`brand_id`, `employee_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` ADD INDEX `idx_hrms_appr_reco_type` (`brand_id`, `recommendation_type`, `recommendation_status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_recommendations` ADD INDEX `idx_hrms_appr_reco_source` (`brand_id`, `source_key`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_review_answers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_review_answers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` DROP INDEX `uq_appraisal_reviewer_override`;

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` DROP INDEX `idx_appraisal_reviewer_override_cycle`;

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` DROP INDEX `idx_appraisal_reviewer_override_reviewer`;

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_reviewer_overrides` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` ADD UNIQUE INDEX `uq_appraisal_reviewer_override` (`brand_id`, `cycle_id`, `employee_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` ADD INDEX `idx_appraisal_reviewer_override_cycle` (`brand_id`, `cycle_id`, `is_active`);

ALTER TABLE `hrms_db`.`hrms_appraisal_reviewer_overrides` ADD INDEX `idx_appraisal_reviewer_override_reviewer` (`brand_id`, `reviewer_user_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_reviews` DROP INDEX `uq_appr_review_assign_type_rev`;

ALTER TABLE `hrms_db`.`hrms_appraisal_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_reviews` ADD UNIQUE INDEX `uq_appr_review_assign_type_rev` (`brand_id`, `assignment_id`, `review_type`, `revision_no`);

ALTER TABLE `hrms_db`.`hrms_appraisal_settings` DROP INDEX `uq_hrms_appraisal_settings_brand`;

ALTER TABLE `hrms_db`.`hrms_appraisal_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_settings` ADD UNIQUE INDEX `uq_hrms_appraisal_settings_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_template_questions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_template_questions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` DROP INDEX `uq_hrms_appraisal_template_section`;

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` DROP INDEX `idx_hrms_appraisal_template_sections_template`;

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` DROP INDEX `idx_hrms_appraisal_template_sections_type`;

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_template_sections` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` ADD UNIQUE INDEX `uq_hrms_appraisal_template_section` (`brand_id`, `template_id`, `section_key`);

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` ADD INDEX `idx_hrms_appraisal_template_sections_template` (`brand_id`, `template_id`, `status`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_appraisal_template_sections` ADD INDEX `idx_hrms_appraisal_template_sections_type` (`brand_id`, `section_type`);

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` DROP INDEX `uq_hrms_appraisal_templates_code`;

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` DROP INDEX `idx_hrms_appraisal_templates_brand_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` DROP INDEX `idx_app_tpl_clone`;

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` DROP INDEX `idx_app_tpl_locked`;

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` ADD UNIQUE INDEX `uq_hrms_appraisal_templates_code` (`brand_id`, `template_code`);

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` ADD INDEX `idx_hrms_appraisal_templates_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` ADD INDEX `idx_app_tpl_clone` (`brand_id`, `cloned_from_template_id`);

ALTER TABLE `hrms_db`.`hrms_appraisal_templates` ADD INDEX `idx_app_tpl_locked` (`brand_id`, `is_locked`);

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` DROP INDEX `uq_app_weight_profile_code`;

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` DROP INDEX `idx_app_weight_profile_status`;

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` DROP INDEX `idx_app_weight_profile_clone`;

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_appraisal_weight_profiles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` ADD UNIQUE INDEX `uq_app_weight_profile_code` (`brand_id`, `profile_code`);

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` ADD INDEX `idx_app_weight_profile_status` (`brand_id`, `status`, `is_locked`);

ALTER TABLE `hrms_db`.`hrms_appraisal_weight_profiles` ADD INDEX `idx_app_weight_profile_clone` (`brand_id`, `cloned_from_profile_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_correction_notes` DROP INDEX `idx_hrms_attendance_correction_notes_brand_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_correction_notes` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_correction_notes` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_correction_notes` ADD INDEX `idx_hrms_attendance_correction_notes_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP INDEX `uq_hrms_att_corr_source_request`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` DROP INDEX `idx_hrms_attendance_corrections_brand_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_corrections` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` ADD UNIQUE INDEX `uq_hrms_att_corr_source_request` (`brand_id`, `source_request_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_corrections` ADD INDEX `idx_hrms_attendance_corrections_brand_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` DROP INDEX `uq_hrms_attendance_daily_rollups_scope_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` DROP INDEX `idx_hrms_attendance_daily_rollups_brand_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_daily_rollups` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` ADD UNIQUE INDEX `uq_hrms_attendance_daily_rollups_scope_date` (`brand_id`, `scope_type`, `scope_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_daily_rollups` ADD INDEX `idx_hrms_attendance_daily_rollups_brand_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `uq_hrms_attendance_day_resolution_user_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `idx_hrms_attendance_day_resolution_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `idx_hrms_attendance_day_resolution_mode`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `idx_hrms_attendance_day_resolution_review`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` DROP INDEX `idx_hrms_attendance_day_resolution_branch_date`;

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_day_resolutions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD UNIQUE INDEX `uq_hrms_attendance_day_resolution_user_date` (`brand_id`, `user_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD INDEX `idx_hrms_attendance_day_resolution_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD INDEX `idx_hrms_attendance_day_resolution_mode` (`brand_id`, `resolved_mode`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD INDEX `idx_hrms_attendance_day_resolution_review` (`brand_id`, `manager_review_status`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_day_resolutions` ADD INDEX `idx_hrms_attendance_day_resolution_branch_date` (`brand_id`, `branch_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` DROP INDEX `uq_hrms_att_evidence_segment`;

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` DROP INDEX `idx_hrms_att_evidence_day`;

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` DROP INDEX `idx_hrms_att_evidence_review`;

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_evidence_segments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` ADD UNIQUE INDEX `uq_hrms_att_evidence_segment` (`brand_id`, `user_id`, `attendance_date`, `segment_key`);

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` ADD INDEX `idx_hrms_att_evidence_day` (`brand_id`, `attendance_date`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_evidence_segments` ADD INDEX `idx_hrms_att_evidence_review` (`brand_id`, `attendance_date`, `verification_status`);

ALTER TABLE `hrms_db`.`hrms_attendance_leave_policies` DROP INDEX `uq_awb_leave_policy`;

ALTER TABLE `hrms_db`.`hrms_attendance_leave_policies` DROP INDEX `idx_awb_leave_policy_status`;

ALTER TABLE `hrms_db`.`hrms_attendance_leave_policies` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_leave_policies` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_leave_policies` ADD UNIQUE INDEX `uq_awb_leave_policy` (`brand_id`, `leave_type`);

ALTER TABLE `hrms_db`.`hrms_attendance_leave_policies` ADD INDEX `idx_awb_leave_policy_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP INDEX `uq_hrms_attendance_locations_brand_code`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` DROP INDEX `idx_hrms_attendance_locations_brand_id`;

ALTER TABLE `hrms_db`.`hrms_attendance_locations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_locations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_locations` ADD UNIQUE INDEX `uq_hrms_attendance_locations_brand_code` (`brand_id`, `location_code`);

ALTER TABLE `hrms_db`.`hrms_attendance_locations` ADD INDEX `idx_hrms_attendance_locations_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP INDEX `uq_hrms_attendance_punch_external`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` DROP INDEX `idx_hrms_attendance_punches_brand_time`;

ALTER TABLE `hrms_db`.`hrms_attendance_punches` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_punches` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_punches` ADD UNIQUE INDEX `uq_hrms_attendance_punch_external` (`brand_id`, `external_punch_id`);

ALTER TABLE `hrms_db`.`hrms_attendance_punches` ADD INDEX `idx_hrms_attendance_punches_brand_time` (`brand_id`, `punch_time`);

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` DROP INDEX `idx_hrms_attendance_report_exports_brand_month`;

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_attendance_report_exports` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_attendance_report_exports` ADD INDEX `idx_hrms_attendance_report_exports_brand_month` (`brand_id`, `report_month`);

ALTER TABLE `hrms_db`.`hrms_audit_logs` DROP INDEX `idx_hrms_audit_brand_id`;

ALTER TABLE `hrms_db`.`hrms_audit_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_audit_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_audit_logs` ADD INDEX `idx_hrms_audit_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_brand_settings` DROP INDEX `uq_hrms_brand_settings_brand_id`;

ALTER TABLE `hrms_db`.`hrms_brand_settings` DROP INDEX `idx_hrms_brand_settings_brand_id`;

ALTER TABLE `hrms_db`.`hrms_brand_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_brand_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_brand_settings` ADD UNIQUE INDEX `uq_hrms_brand_settings_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_brand_settings` ADD INDEX `idx_hrms_brand_settings_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_candidate_form_template_fields` DROP INDEX `uq_hrms_candidate_form_field`;

ALTER TABLE `hrms_db`.`hrms_candidate_form_template_fields` DROP INDEX `idx_hrms_candidate_form_fields`;

ALTER TABLE `hrms_db`.`hrms_candidate_form_template_fields` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_candidate_form_template_fields` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_candidate_form_template_fields` ADD UNIQUE INDEX `uq_hrms_candidate_form_field` (`brand_id`, `template_id`, `field_key`);

ALTER TABLE `hrms_db`.`hrms_candidate_form_template_fields` ADD INDEX `idx_hrms_candidate_form_fields` (`brand_id`, `template_id`, `status`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_candidate_form_templates` DROP INDEX `idx_hrms_candidate_form_template`;

ALTER TABLE `hrms_db`.`hrms_candidate_form_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_candidate_form_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_candidate_form_templates` ADD INDEX `idx_hrms_candidate_form_template` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `uq_hrms_daily_attendance_user_date`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_attendance_brand_date`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_rule_set`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_profile`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_calendar_event`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_att_source_key`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_hrms_daily_att_evidence_status`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_awb_daily_leave_request`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` DROP INDEX `idx_awb_daily_ot_request`;

ALTER TABLE `hrms_db`.`hrms_daily_attendance` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_daily_attendance` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD UNIQUE INDEX `uq_hrms_daily_attendance_user_date` (`brand_id`, `user_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_attendance_brand_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_rule_set` (`brand_id`, `org_rule_set_id`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_profile` (`brand_id`, `attendance_profile_id`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_calendar_event` (`brand_id`, `calendar_event_id`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_att_source_key` (`brand_id`, `attendance_date`, `attendance_source_key`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_hrms_daily_att_evidence_status` (`brand_id`, `attendance_date`, `evidence_status`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_awb_daily_leave_request` (`brand_id`, `leave_request_id`);

ALTER TABLE `hrms_db`.`hrms_daily_attendance` ADD INDEX `idx_awb_daily_ot_request` (`brand_id`, `overtime_request_id`);

ALTER TABLE `hrms_db`.`hrms_departments` DROP INDEX `uq_hrms_departments_brand_code`;

ALTER TABLE `hrms_db`.`hrms_departments` DROP INDEX `idx_hrms_departments_brand_id`;

ALTER TABLE `hrms_db`.`hrms_departments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_departments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_departments` ADD UNIQUE INDEX `uq_hrms_departments_brand_code` (`brand_id`, `department_code`);

ALTER TABLE `hrms_db`.`hrms_departments` ADD INDEX `idx_hrms_departments_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_designations` DROP INDEX `uq_hrms_designations_brand_code`;

ALTER TABLE `hrms_db`.`hrms_designations` DROP INDEX `idx_hrms_designations_brand_id`;

ALTER TABLE `hrms_db`.`hrms_designations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_designations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_designations` ADD UNIQUE INDEX `uq_hrms_designations_brand_code` (`brand_id`, `designation_code`);

ALTER TABLE `hrms_db`.`hrms_designations` ADD INDEX `idx_hrms_designations_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_documents` DROP INDEX `idx_hrms_documents_brand_type`;

ALTER TABLE `hrms_db`.`hrms_documents` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_documents` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_documents` ADD INDEX `idx_hrms_documents_brand_type` (`brand_id`, `document_type`);

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` DROP INDEX `uq_hrms_emp_att_profiles_brand_user_code`;

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` DROP INDEX `idx_hrms_emp_att_profiles_brand_status`;

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` DROP INDEX `idx_hrms_emp_att_profiles_type`;

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_attendance_profiles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` ADD UNIQUE INDEX `uq_hrms_emp_att_profiles_brand_user_code` (`brand_id`, `user_id`, `profile_code`);

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` ADD INDEX `idx_hrms_emp_att_profiles_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_employee_attendance_profiles` ADD INDEX `idx_hrms_emp_att_profiles_type` (`brand_id`, `profile_type`, `calculation_mode`);

ALTER TABLE `hrms_db`.`hrms_employee_employment_periods` DROP INDEX `uq_hrms_employee_period`;

ALTER TABLE `hrms_db`.`hrms_employee_employment_periods` DROP INDEX `idx_hrms_employee_period_brand_status`;

ALTER TABLE `hrms_db`.`hrms_employee_employment_periods` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_employment_periods` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_employment_periods` ADD UNIQUE INDEX `uq_hrms_employee_period` (`brand_id`, `user_id`, `period_no`);

ALTER TABLE `hrms_db`.`hrms_employee_employment_periods` ADD INDEX `idx_hrms_employee_period_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_employee_import_batches` DROP INDEX `ix_hrms_employee_import_brand_time`;

ALTER TABLE `hrms_db`.`hrms_employee_import_batches` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_import_batches` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_import_batches` ADD INDEX `ix_hrms_employee_import_brand_time` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_employee_invitations` DROP INDEX `uq_hrms_employee_invitation`;

ALTER TABLE `hrms_db`.`hrms_employee_invitations` DROP INDEX `ix_hrms_employee_invitation_status`;

ALTER TABLE `hrms_db`.`hrms_employee_invitations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_invitations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_invitations` ADD UNIQUE INDEX `uq_hrms_employee_invitation` (`brand_id`, `employee_id`);

ALTER TABLE `hrms_db`.`hrms_employee_invitations` ADD INDEX `ix_hrms_employee_invitation_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` DROP INDEX `uq_hrms_job_assignment_effective`;

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` DROP INDEX `idx_hrms_job_assignment_current`;

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` DROP INDEX `idx_hrms_job_assignment_designation`;

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` DROP INDEX `idx_hrms_job_assignment_department`;

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_job_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` ADD UNIQUE INDEX `uq_hrms_job_assignment_effective` (`brand_id`, `user_id`, `effective_from`);

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` ADD INDEX `idx_hrms_job_assignment_current` (`brand_id`, `user_id`, `status`, `effective_to`);

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` ADD INDEX `idx_hrms_job_assignment_designation` (`brand_id`, `designation_id`, `effective_from`);

ALTER TABLE `hrms_db`.`hrms_employee_job_assignments` ADD INDEX `idx_hrms_job_assignment_department` (`brand_id`, `department_id`, `effective_from`);

ALTER TABLE `hrms_db`.`hrms_employee_position_assignments` DROP INDEX `idx_hrms_epa_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_position_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_position_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_position_assignments` ADD INDEX `idx_hrms_epa_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_employee_salary_components` DROP INDEX `idx_hrms_emp_salary_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_components` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_salary_components` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_salary_components` ADD INDEX `idx_hrms_emp_salary_comp_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` DROP INDEX `uq_hrms_emp_salary_user_effective`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` DROP INDEX `idx_hrms_emp_salary_brand_status`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` DROP INDEX `idx_hrms_emp_salary_effective`;

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_employee_salary_structures` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` ADD UNIQUE INDEX `uq_hrms_emp_salary_user_effective` (`brand_id`, `user_id`, `effective_from`);

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` ADD INDEX `idx_hrms_emp_salary_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_employee_salary_structures` ADD INDEX `idx_hrms_emp_salary_effective` (`brand_id`, `effective_from`, `effective_to`);

ALTER TABLE `hrms_db`.`hrms_er_v2_actions` DROP INDEX `idx_er_v2_actions_case`;

ALTER TABLE `hrms_db`.`hrms_er_v2_actions` DROP INDEX `idx_er_v2_actions_owner`;

ALTER TABLE `hrms_db`.`hrms_er_v2_actions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_actions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_actions` ADD INDEX `idx_er_v2_actions_case` (`brand_id`, `case_id`, `status`, `due_date`);

ALTER TABLE `hrms_db`.`hrms_er_v2_actions` ADD INDEX `idx_er_v2_actions_owner` (`brand_id`, `owner_user_id`, `status`, `due_date`);

ALTER TABLE `hrms_db`.`hrms_er_v2_activity` DROP INDEX `idx_er_v2_activity_case`;

ALTER TABLE `hrms_db`.`hrms_er_v2_activity` DROP INDEX `idx_er_v2_activity_event`;

ALTER TABLE `hrms_db`.`hrms_er_v2_activity` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_activity` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_activity` ADD INDEX `idx_er_v2_activity_case` (`brand_id`, `case_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_er_v2_activity` ADD INDEX `idx_er_v2_activity_event` (`brand_id`, `event_key`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` DROP INDEX `uq_er_v2_case_number`;

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` DROP INDEX `idx_er_v2_source_request`;

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` DROP INDEX `idx_er_v2_status_owner`;

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` DROP INDEX `idx_er_v2_subject`;

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` DROP INDEX `idx_er_v2_affected`;

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_cases` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` ADD UNIQUE INDEX `uq_er_v2_case_number` (`brand_id`, `case_number`);

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` ADD INDEX `idx_er_v2_source_request` (`brand_id`, `source_request_id`, `source_type`);

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` ADD INDEX `idx_er_v2_status_owner` (`brand_id`, `status`, `case_owner_user_id`);

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` ADD INDEX `idx_er_v2_subject` (`brand_id`, `subject_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_er_v2_cases` ADD INDEX `idx_er_v2_affected` (`brand_id`, `affected_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_er_v2_entries` DROP INDEX `idx_er_v2_entries_case`;

ALTER TABLE `hrms_db`.`hrms_er_v2_entries` DROP INDEX `idx_er_v2_entries_employee`;

ALTER TABLE `hrms_db`.`hrms_er_v2_entries` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_entries` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_entries` ADD INDEX `idx_er_v2_entries_case` (`brand_id`, `case_id`, `entry_type`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_er_v2_entries` ADD INDEX `idx_er_v2_entries_employee` (`brand_id`, `employee_id`, `case_id`);

ALTER TABLE `hrms_db`.`hrms_er_v2_people` DROP INDEX `idx_er_v2_people_case`;

ALTER TABLE `hrms_db`.`hrms_er_v2_people` DROP INDEX `idx_er_v2_people_employee`;

ALTER TABLE `hrms_db`.`hrms_er_v2_people` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_people` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_people` ADD INDEX `idx_er_v2_people_case` (`brand_id`, `case_id`, `relationship`);

ALTER TABLE `hrms_db`.`hrms_er_v2_people` ADD INDEX `idx_er_v2_people_employee` (`brand_id`, `employee_id`, `case_id`);

ALTER TABLE `hrms_db`.`hrms_er_v2_resolutions` DROP INDEX `uq_er_v2_resolution_case`;

ALTER TABLE `hrms_db`.`hrms_er_v2_resolutions` DROP INDEX `idx_er_v2_resolution_outcome`;

ALTER TABLE `hrms_db`.`hrms_er_v2_resolutions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_er_v2_resolutions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_er_v2_resolutions` ADD UNIQUE INDEX `uq_er_v2_resolution_case` (`brand_id`, `case_id`);

ALTER TABLE `hrms_db`.`hrms_er_v2_resolutions` ADD INDEX `idx_er_v2_resolution_outcome` (`brand_id`, `outcome_code`, `decided_at`);

ALTER TABLE `hrms_db`.`hrms_exit_access_actions` DROP INDEX `uq_exit_access_action`;

ALTER TABLE `hrms_db`.`hrms_exit_access_actions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_access_actions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_access_actions` ADD UNIQUE INDEX `uq_exit_access_action` (`brand_id`, `exit_record_id`, `action_key`);

ALTER TABLE `hrms_db`.`hrms_exit_acknowledgements` DROP INDEX `uq_exit_ack`;

ALTER TABLE `hrms_db`.`hrms_exit_acknowledgements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_acknowledgements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_acknowledgements` ADD UNIQUE INDEX `uq_exit_ack` (`brand_id`, `exit_record_id`, `acknowledgement_key`, `required_user_id`);

ALTER TABLE `hrms_db`.`hrms_exit_case_approvals` DROP INDEX `uq_exit_approval_step`;

ALTER TABLE `hrms_db`.`hrms_exit_case_approvals` DROP INDEX `idx_exit_approval_queue`;

ALTER TABLE `hrms_db`.`hrms_exit_case_approvals` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_case_approvals` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_case_approvals` ADD UNIQUE INDEX `uq_exit_approval_step` (`brand_id`, `exit_record_id`, `approval_step`, `sequence_no`);

ALTER TABLE `hrms_db`.`hrms_exit_case_approvals` ADD INDEX `idx_exit_approval_queue` (`brand_id`, `approver_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_case_events` DROP INDEX `idx_exit_events_case`;

ALTER TABLE `hrms_db`.`hrms_exit_case_events` DROP INDEX `idx_exit_events_actor`;

ALTER TABLE `hrms_db`.`hrms_exit_case_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_case_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_case_events` ADD INDEX `idx_exit_events_case` (`brand_id`, `exit_record_id`, `created_at`, `id`);

ALTER TABLE `hrms_db`.`hrms_exit_case_events` ADD INDEX `idx_exit_events_actor` (`brand_id`, `actor_user_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_case_participants` DROP INDEX `idx_exit_participant_case`;

ALTER TABLE `hrms_db`.`hrms_exit_case_participants` DROP INDEX `idx_exit_participant_user`;

ALTER TABLE `hrms_db`.`hrms_exit_case_participants` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_case_participants` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_case_participants` ADD INDEX `idx_exit_participant_case` (`brand_id`, `exit_record_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_case_participants` ADD INDEX `idx_exit_participant_user` (`brand_id`, `participant_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` DROP INDEX `uq_exit_review_version`;

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` DROP INDEX `idx_exit_reviews_case`;

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` DROP INDEX `idx_exit_reviews_reviewer`;

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_case_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` ADD UNIQUE INDEX `uq_exit_review_version` (`brand_id`, `exit_record_id`, `review_type`, `version_no`);

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` ADD INDEX `idx_exit_reviews_case` (`brand_id`, `exit_record_id`, `review_type`, `id`);

ALTER TABLE `hrms_db`.`hrms_exit_case_reviews` ADD INDEX `idx_exit_reviews_reviewer` (`brand_id`, `reviewer_user_id`, `submitted_at`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` DROP INDEX `idx_hrms_exit_checklist_brand_status`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` DROP INDEX `idx_hrms_exit_chk_item_key`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` DROP INDEX `idx_exit_checklist_department`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_checklist_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` ADD INDEX `idx_hrms_exit_checklist_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` ADD INDEX `idx_hrms_exit_chk_item_key` (`brand_id`, `exit_record_id`, `item_key`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_items` ADD INDEX `idx_exit_checklist_department` (`brand_id`, `assigned_department_id`, `status`, `due_date`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` DROP INDEX `idx_hrms_exit_chk_req_brand`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` DROP INDEX `idx_hrms_exit_chk_req_key`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` DROP INDEX `idx_hrms_exit_chk_req_scope`;

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_checklist_requirements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` ADD INDEX `idx_hrms_exit_chk_req_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` ADD INDEX `idx_hrms_exit_chk_req_key` (`brand_id`, `item_key`);

ALTER TABLE `hrms_db`.`hrms_exit_checklist_requirements` ADD INDEX `idx_hrms_exit_chk_req_scope` (`brand_id`, `branch_id`, `department_id`);

ALTER TABLE `hrms_db`.`hrms_exit_clearance_assets` DROP INDEX `idx_exit_clearance_assets_case`;

ALTER TABLE `hrms_db`.`hrms_exit_clearance_assets` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_clearance_assets` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_clearance_assets` ADD INDEX `idx_exit_clearance_assets_case` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_clearance_confirmations` DROP INDEX `uq_exit_clearance_domain`;

ALTER TABLE `hrms_db`.`hrms_exit_clearance_confirmations` DROP INDEX `idx_exit_clearance_status`;

ALTER TABLE `hrms_db`.`hrms_exit_clearance_confirmations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_clearance_confirmations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_clearance_confirmations` ADD UNIQUE INDEX `uq_exit_clearance_domain` (`brand_id`, `exit_record_id`, `domain`);

ALTER TABLE `hrms_db`.`hrms_exit_clearance_confirmations` ADD INDEX `idx_exit_clearance_status` (`brand_id`, `domain`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_documents` DROP INDEX `uq_exit_document_version`;

ALTER TABLE `hrms_db`.`hrms_exit_documents` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_documents` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_documents` ADD UNIQUE INDEX `uq_exit_document_version` (`brand_id`, `exit_record_id`, `document_type`, `version_no`);

ALTER TABLE `hrms_db`.`hrms_exit_integration_links` DROP INDEX `uq_exit_integration_purpose`;

ALTER TABLE `hrms_db`.`hrms_exit_integration_links` DROP INDEX `idx_exit_integration_status`;

ALTER TABLE `hrms_db`.`hrms_exit_integration_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_integration_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_integration_links` ADD UNIQUE INDEX `uq_exit_integration_purpose` (`brand_id`, `exit_record_id`, `integration_module`, `purpose_key`);

ALTER TABLE `hrms_db`.`hrms_exit_integration_links` ADD INDEX `idx_exit_integration_status` (`brand_id`, `integration_module`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_interviews` DROP INDEX `idx_exit_interview_case`;

ALTER TABLE `hrms_db`.`hrms_exit_interviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_interviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_interviews` ADD INDEX `idx_exit_interview_case` (`brand_id`, `exit_record_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_items` DROP INDEX `idx_exit_kt_item`;

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_knowledge_transfer_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_items` ADD INDEX `idx_exit_kt_item` (`brand_id`, `exit_record_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_plans` DROP INDEX `uq_exit_kt_plan`;

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_plans` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_knowledge_transfer_plans` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_knowledge_transfer_plans` ADD UNIQUE INDEX `uq_exit_kt_plan` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_notice_details` DROP INDEX `uq_exit_notice_case`;

ALTER TABLE `hrms_db`.`hrms_exit_notice_details` DROP INDEX `idx_exit_notice_lwd`;

ALTER TABLE `hrms_db`.`hrms_exit_notice_details` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_notice_details` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_notice_details` ADD UNIQUE INDEX `uq_exit_notice_case` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_notice_details` ADD INDEX `idx_exit_notice_lwd` (`brand_id`, `approved_last_working_date`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_notification_deliveries` DROP INDEX `idx_exit_notification_status`;

ALTER TABLE `hrms_db`.`hrms_exit_notification_deliveries` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_notification_deliveries` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_notification_deliveries` ADD INDEX `idx_exit_notification_status` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `uq_hrms_exit_case_number`;

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `idx_hrms_exit_brand_status`;

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `idx_hrms_exit_source_request`;

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `idx_hrms_exit_owner_stage`;

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `idx_hrms_exit_lwd`;

ALTER TABLE `hrms_db`.`hrms_exit_records` DROP INDEX `idx_hrms_exit_confidentiality`;

ALTER TABLE `hrms_db`.`hrms_exit_records` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_records` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD UNIQUE INDEX `uq_hrms_exit_case_number` (`brand_id`, `case_number`);

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD INDEX `idx_hrms_exit_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD INDEX `idx_hrms_exit_source_request` (`brand_id`, `source_request_id`);

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD INDEX `idx_hrms_exit_owner_stage` (`brand_id`, `case_owner_user_id`, `current_stage`);

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD INDEX `idx_hrms_exit_lwd` (`brand_id`, `approved_last_working_date`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_records` ADD INDEX `idx_hrms_exit_confidentiality` (`brand_id`, `confidentiality`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_replacement_links` DROP INDEX `uq_exit_replacement`;

ALTER TABLE `hrms_db`.`hrms_exit_replacement_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_replacement_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_replacement_links` ADD UNIQUE INDEX `uq_exit_replacement` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_settlement_lines` DROP INDEX `idx_exit_settlement_lines_case`;

ALTER TABLE `hrms_db`.`hrms_exit_settlement_lines` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_settlement_lines` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_settlement_lines` ADD INDEX `idx_exit_settlement_lines_case` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_settlements` DROP INDEX `uq_exit_settlement_case`;

ALTER TABLE `hrms_db`.`hrms_exit_settlements` DROP INDEX `idx_exit_settlement_status`;

ALTER TABLE `hrms_db`.`hrms_exit_settlements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_settlements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_settlements` ADD UNIQUE INDEX `uq_exit_settlement_case` (`brand_id`, `exit_record_id`);

ALTER TABLE `hrms_db`.`hrms_exit_settlements` ADD INDEX `idx_exit_settlement_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_task_dependencies` DROP INDEX `uq_exit_task_dependency`;

ALTER TABLE `hrms_db`.`hrms_exit_task_dependencies` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_task_dependencies` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_task_dependencies` ADD UNIQUE INDEX `uq_exit_task_dependency` (`brand_id`, `task_id`, `depends_on_task_id`);

ALTER TABLE `hrms_db`.`hrms_exit_task_evidence` DROP INDEX `idx_exit_evidence_task`;

ALTER TABLE `hrms_db`.`hrms_exit_task_evidence` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_task_evidence` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_task_evidence` ADD INDEX `idx_exit_evidence_task` (`brand_id`, `task_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_task_waivers` DROP INDEX `idx_exit_waiver_task`;

ALTER TABLE `hrms_db`.`hrms_exit_task_waivers` DROP INDEX `idx_exit_waiver_queue`;

ALTER TABLE `hrms_db`.`hrms_exit_task_waivers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_task_waivers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_task_waivers` ADD INDEX `idx_exit_waiver_task` (`brand_id`, `task_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_task_waivers` ADD INDEX `idx_exit_waiver_queue` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_tasks` DROP INDEX `idx_exit_task_case`;

ALTER TABLE `hrms_db`.`hrms_exit_tasks` DROP INDEX `idx_exit_task_owner`;

ALTER TABLE `hrms_db`.`hrms_exit_tasks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_tasks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_tasks` ADD INDEX `idx_exit_task_case` (`brand_id`, `exit_record_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_tasks` ADD INDEX `idx_exit_task_owner` (`brand_id`, `owner_department_id`, `owner_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_activity` DROP INDEX `idx_exit_v2_activity_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_activity` DROP INDEX `idx_exit_v2_activity_event`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_activity` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_activity` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_activity` ADD INDEX `idx_exit_v2_activity_case` (`brand_id`, `exit_case_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_activity` ADD INDEX `idx_exit_v2_activity_event` (`brand_id`, `event_key`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_approvals` DROP INDEX `idx_exit_v2_approval_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_approvals` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_approvals` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_approvals` ADD INDEX `idx_exit_v2_approval_case` (`brand_id`, `exit_case_id`, `decided_at`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` DROP INDEX `uq_exit_v2_case_number`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` DROP INDEX `idx_exit_v2_employee_active`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` DROP INDEX `idx_exit_v2_status_lwd`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` DROP INDEX `idx_exit_v2_hr_owner`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_cases` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` ADD UNIQUE INDEX `uq_exit_v2_case_number` (`brand_id`, `case_number`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` ADD INDEX `idx_exit_v2_employee_active` (`brand_id`, `employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` ADD INDEX `idx_exit_v2_status_lwd` (`brand_id`, `status`, `confirmed_last_working_date`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_cases` ADD INDEX `idx_exit_v2_hr_owner` (`brand_id`, `hr_owner_employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlement_lines` DROP INDEX `idx_exit_v2_settlement_lines_header`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlement_lines` DROP INDEX `idx_exit_v2_settlement_lines_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlement_lines` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_settlement_lines` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlement_lines` ADD INDEX `idx_exit_v2_settlement_lines_header` (`brand_id`, `settlement_id`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlement_lines` ADD INDEX `idx_exit_v2_settlement_lines_case` (`brand_id`, `exit_case_id`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` DROP INDEX `uq_exit_v2_settlement_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` DROP INDEX `idx_exit_v2_settlement_employee`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` DROP INDEX `idx_exit_v2_settlement_month`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_settlements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` ADD UNIQUE INDEX `uq_exit_v2_settlement_case` (`brand_id`, `exit_case_id`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` ADD INDEX `idx_exit_v2_settlement_employee` (`brand_id`, `employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_settlements` ADD INDEX `idx_exit_v2_settlement_month` (`brand_id`, `payroll_month`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_evidence` DROP INDEX `idx_exit_v2_evidence_task`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_evidence` DROP INDEX `idx_exit_v2_evidence_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_evidence` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_task_evidence` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_evidence` ADD INDEX `idx_exit_v2_evidence_task` (`brand_id`, `task_id`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_evidence` ADD INDEX `idx_exit_v2_evidence_case` (`brand_id`, `exit_case_id`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_templates` DROP INDEX `idx_exit_v2_template_lookup`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_exit_v2_task_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_task_templates` ADD INDEX `idx_exit_v2_template_lookup` (`brand_id`, `exit_type`, `is_active`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` DROP INDEX `idx_exit_v2_tasks_case`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` DROP INDEX `idx_exit_v2_tasks_owner`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` DROP INDEX `idx_exit_v2_tasks_workstream`;

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_v2_tasks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` ADD INDEX `idx_exit_v2_tasks_case` (`brand_id`, `exit_case_id`, `status`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` ADD INDEX `idx_exit_v2_tasks_owner` (`brand_id`, `owner_employee_id`, `status`, `due_date`);

ALTER TABLE `hrms_db`.`hrms_exit_v2_tasks` ADD INDEX `idx_exit_v2_tasks_workstream` (`brand_id`, `exit_case_id`, `workstream`, `status`);

ALTER TABLE `hrms_db`.`hrms_exit_workstreams` DROP INDEX `uq_exit_workstream`;

ALTER TABLE `hrms_db`.`hrms_exit_workstreams` DROP INDEX `idx_exit_workstream_owner`;

ALTER TABLE `hrms_db`.`hrms_exit_workstreams` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_exit_workstreams` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_exit_workstreams` ADD UNIQUE INDEX `uq_exit_workstream` (`brand_id`, `exit_record_id`, `workstream_key`);

ALTER TABLE `hrms_db`.`hrms_exit_workstreams` ADD INDEX `idx_exit_workstream_owner` (`brand_id`, `owner_department_id`, `owner_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` DROP INDEX `idx_hrms_ext_att_brand_date`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_external_attendance_imports` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_external_attendance_imports` ADD INDEX `idx_hrms_ext_att_brand_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_external_attendance_sync_runs` DROP INDEX `idx_hrms_ext_sync_brand_status`;

ALTER TABLE `hrms_db`.`hrms_external_attendance_sync_runs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_external_attendance_sync_runs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_external_attendance_sync_runs` ADD INDEX `idx_hrms_ext_sync_brand_status` (`brand_id`, `source_code`, `status`);

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` DROP INDEX `idx_hrms_ext_company_brand`;

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_external_company_mappings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_external_company_mappings` ADD INDEX `idx_hrms_ext_company_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` DROP INDEX `idx_hrms_ext_device_brand_branch`;

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_external_device_mappings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_external_device_mappings` ADD INDEX `idx_hrms_ext_device_brand_branch` (`brand_id`, `branch_id`);

ALTER TABLE `hrms_db`.`hrms_external_employee_mappings` DROP INDEX `uq_ext_emp_map`;

ALTER TABLE `hrms_db`.`hrms_external_employee_mappings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_external_employee_mappings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_external_employee_mappings` ADD UNIQUE INDEX `uq_ext_emp_map` (`brand_id`, `source_code`, `external_employee_id`);

ALTER TABLE `hrms_db`.`hrms_field_assignment_days` DROP INDEX `idx_hrms_field_days_brand_date`;

ALTER TABLE `hrms_db`.`hrms_field_assignment_days` DROP INDEX `idx_hrms_field_days_trip_lookup`;

ALTER TABLE `hrms_db`.`hrms_field_assignment_days` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_assignment_days` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_assignment_days` ADD INDEX `idx_hrms_field_days_brand_date` (`brand_id`, `assignment_date`);

ALTER TABLE `hrms_db`.`hrms_field_assignment_days` ADD INDEX `idx_hrms_field_days_trip_lookup` (`brand_id`, `assignment_id`, `assignment_date`, `day_status`);

ALTER TABLE `hrms_db`.`hrms_field_assignment_events` DROP INDEX `idx_hrms_field_events_brand`;

ALTER TABLE `hrms_db`.`hrms_field_assignment_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_assignment_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_assignment_events` ADD INDEX `idx_hrms_field_events_brand` (`brand_id`, `event_type`);

ALTER TABLE `hrms_db`.`hrms_field_assignment_exceptions` DROP INDEX `idx_hrms_field_ex_brand_status`;

ALTER TABLE `hrms_db`.`hrms_field_assignment_exceptions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_assignment_exceptions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_assignment_exceptions` ADD INDEX `idx_hrms_field_ex_brand_status` (`brand_id`, `status`, `severity`);

ALTER TABLE `hrms_db`.`hrms_field_assignment_reviews` DROP INDEX `idx_hrms_field_reviews_brand`;

ALTER TABLE `hrms_db`.`hrms_field_assignment_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_assignment_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_assignment_reviews` ADD INDEX `idx_hrms_field_reviews_brand` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_field_assignments` DROP INDEX `uniq_hrms_field_assignment_no`;

ALTER TABLE `hrms_db`.`hrms_field_assignments` DROP INDEX `idx_hrms_field_assignments_brand_date`;

ALTER TABLE `hrms_db`.`hrms_field_assignments` DROP INDEX `idx_hrms_field_assignments_status`;

ALTER TABLE `hrms_db`.`hrms_field_assignments` DROP INDEX `idx_hrms_field_assignments_archive_lookup`;

ALTER TABLE `hrms_db`.`hrms_field_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_assignments` ADD UNIQUE INDEX `uniq_hrms_field_assignment_no` (`brand_id`, `assignment_no`);

ALTER TABLE `hrms_db`.`hrms_field_assignments` ADD INDEX `idx_hrms_field_assignments_brand_date` (`brand_id`, `assignment_date`);

ALTER TABLE `hrms_db`.`hrms_field_assignments` ADD INDEX `idx_hrms_field_assignments_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_field_assignments` ADD INDEX `idx_hrms_field_assignments_archive_lookup` (`brand_id`, `archived_at`, `status`, `assignment_date`);

ALTER TABLE `hrms_db`.`hrms_field_employee_profiles` DROP INDEX `uq_hrms_field_employee_profile`;

ALTER TABLE `hrms_db`.`hrms_field_employee_profiles` DROP INDEX `idx_hrms_field_employee_profiles_status`;

ALTER TABLE `hrms_db`.`hrms_field_employee_profiles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_employee_profiles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_employee_profiles` ADD UNIQUE INDEX `uq_hrms_field_employee_profile` (`brand_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_field_employee_profiles` ADD INDEX `idx_hrms_field_employee_profiles_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` DROP INDEX `idx_hrms_field_expense_claim`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` DROP INDEX `idx_hrms_field_expense_assignment`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` DROP INDEX `idx_hrms_field_expense_date`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_expense_claim_expenses` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` ADD INDEX `idx_hrms_field_expense_claim` (`brand_id`, `claim_id`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` ADD INDEX `idx_hrms_field_expense_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_expenses` ADD INDEX `idx_hrms_field_expense_date` (`brand_id`, `expense_date`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_proofs` DROP INDEX `idx_hrms_field_expense_proof_claim`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_proofs` DROP INDEX `idx_hrms_field_expense_proof_expense`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_proofs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_expense_claim_proofs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_proofs` ADD INDEX `idx_hrms_field_expense_proof_claim` (`brand_id`, `claim_id`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claim_proofs` ADD INDEX `idx_hrms_field_expense_proof_expense` (`brand_id`, `expense_id`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` DROP INDEX `uq_hrms_field_expense_claim_no`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` DROP INDEX `idx_hrms_field_expense_employee_status`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` DROP INDEX `idx_hrms_field_expense_manager_status`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` DROP INDEX `idx_hrms_field_expense_updated`;

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_expense_claims` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` ADD UNIQUE INDEX `uq_hrms_field_expense_claim_no` (`brand_id`, `claim_no`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` ADD INDEX `idx_hrms_field_expense_employee_status` (`brand_id`, `employee_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` ADD INDEX `idx_hrms_field_expense_manager_status` (`brand_id`, `manager_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_field_expense_claims` ADD INDEX `idx_hrms_field_expense_updated` (`brand_id`, `updated_at`);

ALTER TABLE `hrms_db`.`hrms_field_policy_profiles` DROP INDEX `idx_hrms_field_policy_brand_status`;

ALTER TABLE `hrms_db`.`hrms_field_policy_profiles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_policy_profiles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_policy_profiles` ADD INDEX `idx_hrms_field_policy_brand_status` (`brand_id`, `status`, `is_default`);

ALTER TABLE `hrms_db`.`hrms_field_work_types` DROP INDEX `uniq_hrms_field_work_type_code`;

ALTER TABLE `hrms_db`.`hrms_field_work_types` DROP INDEX `idx_hrms_field_work_types_brand_status`;

ALTER TABLE `hrms_db`.`hrms_field_work_types` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_field_work_types` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_field_work_types` ADD UNIQUE INDEX `uniq_hrms_field_work_type_code` (`brand_id`, `type_code`);

ALTER TABLE `hrms_db`.`hrms_field_work_types` ADD INDEX `idx_hrms_field_work_types_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP INDEX `idx_hcp_brand_status`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP INDEX `idx_hcp_department`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP INDEX `idx_hcp_designation`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` DROP INDEX `idx_hcp_scope`;

ALTER TABLE `hrms_db`.`hrms_headcount_plans` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_headcount_plans` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD INDEX `idx_hcp_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD INDEX `idx_hcp_department` (`brand_id`, `department_id`);

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD INDEX `idx_hcp_designation` (`brand_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_headcount_plans` ADD INDEX `idx_hcp_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`, `employment_type`);

ALTER TABLE `hrms_db`.`hrms_hiring_requests` DROP INDEX `idx_hrms_hiring_request_brand_status`;

ALTER TABLE `hrms_db`.`hrms_hiring_requests` DROP INDEX `idx_hrms_hiring_source_request`;

ALTER TABLE `hrms_db`.`hrms_hiring_requests` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hiring_requests` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hiring_requests` ADD INDEX `idx_hrms_hiring_request_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hiring_requests` ADD INDEX `idx_hrms_hiring_source_request` (`brand_id`, `source_request_id`);

ALTER TABLE `hrms_db`.`hrms_hr_case_actions` DROP INDEX `idx_hr_actions_assignee`;

ALTER TABLE `hrms_db`.`hrms_hr_case_actions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_actions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_actions` ADD INDEX `idx_hr_actions_assignee` (`brand_id`, `assigned_to_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_case_approvals` DROP INDEX `idx_hr_approvals_user`;

ALTER TABLE `hrms_db`.`hrms_hr_case_approvals` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_approvals` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_approvals` ADD INDEX `idx_hr_approvals_user` (`brand_id`, `approver_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_case_contact_attempts` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_contact_attempts` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_decisions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_decisions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_escalations` DROP INDEX `idx_hr_esc_brand`;

ALTER TABLE `hrms_db`.`hrms_hr_case_escalations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_escalations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_escalations` ADD INDEX `idx_hr_esc_brand` (`brand_id`, `status`, `triggered_at`);

ALTER TABLE `hrms_db`.`hrms_hr_case_events` DROP INDEX `idx_hr_events_brand`;

ALTER TABLE `hrms_db`.`hrms_hr_case_events` DROP INDEX `idx_hr_events_key`;

ALTER TABLE `hrms_db`.`hrms_hr_case_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_events` ADD INDEX `idx_hr_events_brand` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_hr_case_events` ADD INDEX `idx_hr_events_key` (`brand_id`, `event_key`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_hr_case_evidence` DROP INDEX `idx_hr_evidence_brand`;

ALTER TABLE `hrms_db`.`hrms_hr_case_evidence` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_evidence` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_evidence` ADD INDEX `idx_hr_evidence_brand` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_hr_case_findings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_findings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_links` DROP INDEX `idx_hr_links_entity`;

ALTER TABLE `hrms_db`.`hrms_hr_case_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_links` ADD INDEX `idx_hr_links_entity` (`brand_id`, `linked_entity_type`, `linked_entity_id`);

ALTER TABLE `hrms_db`.`hrms_hr_case_notifications` DROP INDEX `idx_hr_notify_brand`;

ALTER TABLE `hrms_db`.`hrms_hr_case_notifications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_notifications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_notifications` ADD INDEX `idx_hr_notify_brand` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_hr_case_participants` DROP INDEX `idx_hr_part_user`;

ALTER TABLE `hrms_db`.`hrms_hr_case_participants` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_participants` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_participants` ADD INDEX `idx_hr_part_user` (`brand_id`, `user_id`, `participant_role`);

ALTER TABLE `hrms_db`.`hrms_hr_case_sla_rules` DROP INDEX `idx_hr_sla_lookup`;

ALTER TABLE `hrms_db`.`hrms_hr_case_sla_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_sla_rules` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_sla_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_hr_case_sla_rules` SET brand_id=NULL WHERE brand_id IN ('0', '');

ALTER TABLE `hrms_db`.`hrms_hr_case_sla_rules` ADD INDEX `idx_hr_sla_lookup` (`brand_id`, `case_type_key`, `severity`, `sla_key`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_case_statements` DROP INDEX `idx_hr_stmt_user`;

ALTER TABLE `hrms_db`.`hrms_hr_case_statements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_statements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_statements` ADD INDEX `idx_hr_stmt_user` (`brand_id`, `participant_user_id`);

ALTER TABLE `hrms_db`.`hrms_hr_case_types` DROP INDEX `uq_hr_case_type_brand_key`;

ALTER TABLE `hrms_db`.`hrms_hr_case_types` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_case_types` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_case_types` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_hr_case_types` SET brand_id=NULL WHERE brand_id IN ('0', '');

ALTER TABLE `hrms_db`.`hrms_hr_case_types` ADD UNIQUE INDEX `uq_hr_case_type_brand_key` (`brand_id`, `type_key`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `uq_hr_cases_brand_number`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_inbox`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_owner`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_investigator`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_subject`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_reporter`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_type`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_opened`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` DROP INDEX `idx_hr_cases_conf`;

ALTER TABLE `hrms_db`.`hrms_hr_cases` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_hr_cases` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD UNIQUE INDEX `uq_hr_cases_brand_number` (`brand_id`, `case_number`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_inbox` (`brand_id`, `status`, `severity`, `due_at`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_owner` (`brand_id`, `case_owner_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_investigator` (`brand_id`, `investigator_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_subject` (`brand_id`, `primary_subject_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_reporter` (`brand_id`, `reporter_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_type` (`brand_id`, `case_type_key`, `status`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_opened` (`brand_id`, `opened_at`);

ALTER TABLE `hrms_db`.`hrms_hr_cases` ADD INDEX `idx_hr_cases_conf` (`brand_id`, `confidentiality`, `status`);

ALTER TABLE `hrms_db`.`hrms_leave_balances` DROP INDEX `uq_hrms_leave_balance_user_year_type`;

ALTER TABLE `hrms_db`.`hrms_leave_balances` DROP INDEX `idx_hrms_leave_balances_brand_year`;

ALTER TABLE `hrms_db`.`hrms_leave_balances` DROP INDEX `idx_hrms_leave_balances_status`;

ALTER TABLE `hrms_db`.`hrms_leave_balances` DROP INDEX `idx_awb_leave_balance_user`;

ALTER TABLE `hrms_db`.`hrms_leave_balances` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_leave_balances` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_leave_balances` ADD UNIQUE INDEX `uq_hrms_leave_balance_user_year_type` (`brand_id`, `user_id`, `balance_year`, `leave_type`);

ALTER TABLE `hrms_db`.`hrms_leave_balances` ADD INDEX `idx_hrms_leave_balances_brand_year` (`brand_id`, `balance_year`);

ALTER TABLE `hrms_db`.`hrms_leave_balances` ADD INDEX `idx_hrms_leave_balances_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_leave_balances` ADD INDEX `idx_awb_leave_balance_user` (`brand_id`, `user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_leave_transactions` DROP INDEX `uq_awb_leave_tx_reference`;

ALTER TABLE `hrms_db`.`hrms_leave_transactions` DROP INDEX `idx_hrms_leave_transactions_user`;

ALTER TABLE `hrms_db`.`hrms_leave_transactions` DROP INDEX `idx_hrms_leave_transactions_type`;

ALTER TABLE `hrms_db`.`hrms_leave_transactions` DROP INDEX `idx_awb_leave_tx_user`;

ALTER TABLE `hrms_db`.`hrms_leave_transactions` DROP INDEX `idx_awb_leave_tx_ref`;

ALTER TABLE `hrms_db`.`hrms_leave_transactions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_leave_transactions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_leave_transactions` ADD UNIQUE INDEX `uq_awb_leave_tx_reference` (`brand_id`, `reference_type`, `reference_id`);

ALTER TABLE `hrms_db`.`hrms_leave_transactions` ADD INDEX `idx_hrms_leave_transactions_user` (`brand_id`, `user_id`, `transaction_date`);

ALTER TABLE `hrms_db`.`hrms_leave_transactions` ADD INDEX `idx_hrms_leave_transactions_type` (`brand_id`, `leave_type`, `transaction_type`);

ALTER TABLE `hrms_db`.`hrms_leave_transactions` ADD INDEX `idx_awb_leave_tx_user` (`brand_id`, `user_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_leave_transactions` ADD INDEX `idx_awb_leave_tx_ref` (`brand_id`, `reference_type`, `reference_id`);

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` DROP INDEX `uq_hrms_location_attendance_action`;

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` DROP INDEX `idx_hrms_location_attendance_review`;

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_location_attendance_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` ADD UNIQUE INDEX `uq_hrms_location_attendance_action` (`brand_id`, `user_id`, `attendance_date`, `action`);

ALTER TABLE `hrms_db`.`hrms_location_attendance_events` ADD INDEX `idx_hrms_location_attendance_review` (`brand_id`, `proof_status`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_main_user_sync_logs` DROP INDEX `idx_hrms_main_sync_brand_status`;

ALTER TABLE `hrms_db`.`hrms_main_user_sync_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_main_user_sync_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_main_user_sync_logs` ADD INDEX `idx_hrms_main_sync_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP INDEX `uq_hrms_manual_attendance_batch_code`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` DROP INDEX `idx_hrms_manual_attendance_batches_brand_id`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_manual_attendance_batches` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` ADD UNIQUE INDEX `uq_hrms_manual_attendance_batch_code` (`brand_id`, `batch_code`);

ALTER TABLE `hrms_db`.`hrms_manual_attendance_batches` ADD INDEX `idx_hrms_manual_attendance_batches_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` DROP INDEX `idx_hrms_manual_attendance_items_brand_date`;

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_manual_attendance_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_manual_attendance_items` ADD INDEX `idx_hrms_manual_attendance_items_brand_date` (`brand_id`, `attendance_date`);

ALTER TABLE `hrms_db`.`hrms_message_attachments` DROP INDEX `idx_hrms_msg_attach_brand`;

ALTER TABLE `hrms_db`.`hrms_message_attachments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_message_attachments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_message_attachments` ADD INDEX `idx_hrms_msg_attach_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_message_reactions` DROP INDEX `idx_hrms_msg_reaction_brand`;

ALTER TABLE `hrms_db`.`hrms_message_reactions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_message_reactions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_message_reactions` ADD INDEX `idx_hrms_msg_reaction_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_message_thread_members` DROP INDEX `idx_hrms_msg_member_brand`;

ALTER TABLE `hrms_db`.`hrms_message_thread_members` DROP INDEX `idx_hrms_msg_member_pinned`;

ALTER TABLE `hrms_db`.`hrms_message_thread_members` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_message_thread_members` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_message_thread_members` ADD INDEX `idx_hrms_msg_member_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_message_thread_members` ADD INDEX `idx_hrms_msg_member_pinned` (`brand_id`, `factor_user_id`, `is_pinned`);

ALTER TABLE `hrms_db`.`hrms_message_threads` DROP INDEX `uq_hrms_message_direct_key`;

ALTER TABLE `hrms_db`.`hrms_message_threads` DROP INDEX `idx_hrms_msg_threads_brand`;

ALTER TABLE `hrms_db`.`hrms_message_threads` DROP INDEX `idx_hrms_msg_threads_last`;

ALTER TABLE `hrms_db`.`hrms_message_threads` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_message_threads` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_message_threads` ADD UNIQUE INDEX `uq_hrms_message_direct_key` (`brand_id`, `direct_key`);

ALTER TABLE `hrms_db`.`hrms_message_threads` ADD INDEX `idx_hrms_msg_threads_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_message_threads` ADD INDEX `idx_hrms_msg_threads_last` (`brand_id`, `last_message_at`);

ALTER TABLE `hrms_db`.`hrms_messages` DROP INDEX `idx_hrms_messages_brand`;

ALTER TABLE `hrms_db`.`hrms_messages` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_messages` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_messages` ADD INDEX `idx_hrms_messages_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP INDEX `uq_hrms_monthly_attendance_user_month`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP INDEX `idx_hrms_monthly_attendance_brand_month`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` DROP INDEX `idx_hrms_monthly_rule_set`;

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_monthly_attendance_summaries` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` ADD UNIQUE INDEX `uq_hrms_monthly_attendance_user_month` (`brand_id`, `user_id`, `attendance_month`);

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` ADD INDEX `idx_hrms_monthly_attendance_brand_month` (`brand_id`, `attendance_month`);

ALTER TABLE `hrms_db`.`hrms_monthly_attendance_summaries` ADD INDEX `idx_hrms_monthly_rule_set` (`brand_id`, `org_rule_set_id`);

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` DROP INDEX `idx_hrms_offer_templates_brand_status`;

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_offer_letter_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_offer_letter_templates` ADD INDEX `idx_hrms_offer_templates_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` DROP INDEX `uq_hrms_onb_ack_tpl_brand_key`;

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` DROP INDEX `idx_hrms_onb_ack_tpl_status`;

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_ack_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_onboarding_ack_templates` SET brand_id=NULL WHERE brand_id IN ('0', '');

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` ADD UNIQUE INDEX `uq_hrms_onb_ack_tpl_brand_key` (`brand_id`, `template_key`);

ALTER TABLE `hrms_db`.`hrms_onboarding_ack_templates` ADD INDEX `idx_hrms_onb_ack_tpl_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_acknowledgements` DROP INDEX `idx_hrms_onb_ack_brand_onboarding`;

ALTER TABLE `hrms_db`.`hrms_onboarding_acknowledgements` DROP INDEX `idx_hrms_onb_ack_status`;

ALTER TABLE `hrms_db`.`hrms_onboarding_acknowledgements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_acknowledgements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_acknowledgements` ADD INDEX `idx_hrms_onb_ack_brand_onboarding` (`brand_id`, `onboarding_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_acknowledgements` ADD INDEX `idx_hrms_onb_ack_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_asset_handovers` DROP INDEX `idx_hrms_onb_asset_brand_onboarding`;

ALTER TABLE `hrms_db`.`hrms_onboarding_asset_handovers` DROP INDEX `idx_hrms_onb_asset_status`;

ALTER TABLE `hrms_db`.`hrms_onboarding_asset_handovers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_asset_handovers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_asset_handovers` ADD INDEX `idx_hrms_onb_asset_brand_onboarding` (`brand_id`, `onboarding_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_asset_handovers` ADD INDEX `idx_hrms_onb_asset_status` (`brand_id`, `issue_status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_document_checklist` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;

UPDATE `hrms_db`.`hrms_onboarding_document_checklist` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` DROP INDEX `idx_hrms_onb_doc_req_brand`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` DROP INDEX `idx_hrms_onb_doc_req_scope`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_document_requirements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` ADD INDEX `idx_hrms_onb_doc_req_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_document_requirements` ADD INDEX `idx_hrms_onb_doc_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_document_versions` DROP INDEX `uq_onboarding_document_version`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_versions` DROP INDEX `idx_onboarding_document_hash`;

ALTER TABLE `hrms_db`.`hrms_onboarding_document_versions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_document_versions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_document_versions` ADD UNIQUE INDEX `uq_onboarding_document_version` (`brand_id`, `onboarding_id`, `checklist_id`, `version_no`);

ALTER TABLE `hrms_db`.`hrms_onboarding_document_versions` ADD INDEX `idx_onboarding_document_hash` (`brand_id`, `sha256_hash`);

ALTER TABLE `hrms_db`.`hrms_onboarding_records` DROP INDEX `uq_onboarding_offer`;

ALTER TABLE `hrms_db`.`hrms_onboarding_records` DROP INDEX `uq_onboarding_handoff`;

ALTER TABLE `hrms_db`.`hrms_onboarding_records` DROP INDEX `idx_hrms_onboarding_brand_status`;

ALTER TABLE `hrms_db`.`hrms_onboarding_records` DROP INDEX `idx_onboarding_identity`;

ALTER TABLE `hrms_db`.`hrms_onboarding_records` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_records` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_records` ADD UNIQUE INDEX `uq_onboarding_offer` (`brand_id`, `offer_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_records` ADD UNIQUE INDEX `uq_onboarding_handoff` (`brand_id`, `handoff_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_records` ADD INDEX `idx_hrms_onboarding_brand_status` (`brand_id`, `onboarding_status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_records` ADD INDEX `idx_onboarding_identity` (`brand_id`, `main_user_id`, `erp_user_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` DROP INDEX `idx_hrms_onb_task_req_brand`;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` DROP INDEX `idx_hrms_onb_task_req_key`;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` DROP INDEX `idx_hrms_onb_task_req_scope`;

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_task_requirements` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` ADD INDEX `idx_hrms_onb_task_req_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` ADD INDEX `idx_hrms_onb_task_req_key` (`brand_id`, `task_key`);

ALTER TABLE `hrms_db`.`hrms_onboarding_task_requirements` ADD INDEX `idx_hrms_onb_task_req_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_onboarding_tasks` DROP INDEX `idx_hrms_onboarding_tasks_brand_status`;

ALTER TABLE `hrms_db`.`hrms_onboarding_tasks` DROP INDEX `idx_hrms_onb_task_key`;

ALTER TABLE `hrms_db`.`hrms_onboarding_tasks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_onboarding_tasks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_onboarding_tasks` ADD INDEX `idx_hrms_onboarding_tasks_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_onboarding_tasks` ADD INDEX `idx_hrms_onb_task_key` (`brand_id`, `onboarding_id`, `task_key`);

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP INDEX `uq_hrms_calendar_events_brand_code`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP INDEX `idx_hrms_calendar_events_brand_date`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` DROP INDEX `idx_hrms_calendar_events_type_status`;

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_org_calendar_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` ADD UNIQUE INDEX `uq_hrms_calendar_events_brand_code` (`brand_id`, `event_code`);

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` ADD INDEX `idx_hrms_calendar_events_brand_date` (`brand_id`, `event_date`);

ALTER TABLE `hrms_db`.`hrms_org_calendar_events` ADD INDEX `idx_hrms_calendar_events_type_status` (`brand_id`, `event_type`, `status`);

ALTER TABLE `hrms_db`.`hrms_org_rule_audit_logs` DROP INDEX `idx_hrms_org_rule_audit_brand_date`;

ALTER TABLE `hrms_db`.`hrms_org_rule_audit_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_org_rule_audit_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_org_rule_audit_logs` ADD INDEX `idx_hrms_org_rule_audit_brand_date` (`brand_id`, `changed_at`);

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP INDEX `uq_hrms_org_rule_sets_brand_code`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP INDEX `idx_hrms_org_rule_sets_brand_status`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP INDEX `idx_hrms_org_rule_sets_scope`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` DROP INDEX `idx_hrms_org_rule_sets_effective`;

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_org_rule_sets` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD UNIQUE INDEX `uq_hrms_org_rule_sets_brand_code` (`brand_id`, `rule_set_code`);

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD INDEX `idx_hrms_org_rule_sets_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD INDEX `idx_hrms_org_rule_sets_scope` (`brand_id`, `scope_type`, `status`);

ALTER TABLE `hrms_db`.`hrms_org_rule_sets` ADD INDEX `idx_hrms_org_rule_sets_effective` (`brand_id`, `effective_from`, `effective_to`);

ALTER TABLE `hrms_db`.`hrms_org_rules` DROP INDEX `uq_hrms_org_rules_brand_set_type_code`;

ALTER TABLE `hrms_db`.`hrms_org_rules` DROP INDEX `idx_hrms_org_rules_brand_type_status`;

ALTER TABLE `hrms_db`.`hrms_org_rules` DROP INDEX `idx_hrms_org_rules_payroll_lookup`;

ALTER TABLE `hrms_db`.`hrms_org_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_org_rules` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_org_rules` ADD UNIQUE INDEX `uq_hrms_org_rules_brand_set_type_code` (`brand_id`, `rule_set_id`, `rule_type`, `rule_code`);

ALTER TABLE `hrms_db`.`hrms_org_rules` ADD INDEX `idx_hrms_org_rules_brand_type_status` (`brand_id`, `rule_type`, `status`);

ALTER TABLE `hrms_db`.`hrms_org_rules` ADD INDEX `idx_hrms_org_rules_payroll_lookup` (`brand_id`, `rule_type`, `status`, `rule_set_id`);

ALTER TABLE `hrms_db`.`hrms_org_units` DROP INDEX `uq_hrms_org_units_brand_code`;

ALTER TABLE `hrms_db`.`hrms_org_units` DROP INDEX `uq_hrms_org_units_brand_legacy_dept`;

ALTER TABLE `hrms_db`.`hrms_org_units` DROP INDEX `idx_hrms_org_units_brand`;

ALTER TABLE `hrms_db`.`hrms_org_units` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_org_units` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_org_units` ADD UNIQUE INDEX `uq_hrms_org_units_brand_code` (`brand_id`, `code`);

ALTER TABLE `hrms_db`.`hrms_org_units` ADD UNIQUE INDEX `uq_hrms_org_units_brand_legacy_dept` (`brand_id`, `legacy_department_id`);

ALTER TABLE `hrms_db`.`hrms_org_units` ADD INDEX `idx_hrms_org_units_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP INDEX `idx_hrms_payroll_adjustments_month`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP INDEX `idx_hrms_payroll_adjustments_user`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP INDEX `idx_hrms_payroll_adjustments_status`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` DROP INDEX `idx_hrms_payroll_adjustments_scope`;

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_adjustments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD INDEX `idx_hrms_payroll_adjustments_month` (`brand_id`, `payroll_month`);

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD INDEX `idx_hrms_payroll_adjustments_user` (`brand_id`, `user_id`, `payroll_month`);

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD INDEX `idx_hrms_payroll_adjustments_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_adjustments` ADD INDEX `idx_hrms_payroll_adjustments_scope` (`brand_id`, `branch_id`, `department_id`, `designation_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_audit_logs` DROP INDEX `idx_hrms_payroll_audit_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_audit_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_audit_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_audit_logs` ADD INDEX `idx_hrms_payroll_audit_brand` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` DROP INDEX `uq_hrms_payroll_component_brand_key`;

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` DROP INDEX `idx_hrms_payroll_component_group`;

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` DROP INDEX `idx_hrms_payroll_component_source`;

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_component_definitions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` ADD UNIQUE INDEX `uq_hrms_payroll_component_brand_key` (`brand_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` ADD INDEX `idx_hrms_payroll_component_group` (`brand_id`, `component_group`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_component_definitions` ADD INDEX `idx_hrms_payroll_component_source` (`brand_id`, `source_module`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` DROP INDEX `idx_hrms_erp_export_item_status`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` DROP INDEX `idx_hrms_erp_export_item_paid_at`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_erp_export_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` ADD INDEX `idx_hrms_erp_export_item_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_erp_export_items` ADD INDEX `idx_hrms_erp_export_item_paid_at` (`brand_id`, `erp_paid_at`);

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` DROP INDEX `uq_hrms_erp_export_code`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` DROP INDEX `idx_hrms_erp_export_status`;

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_erp_exports` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` ADD UNIQUE INDEX `uq_hrms_erp_export_code` (`brand_id`, `export_code`);

ALTER TABLE `hrms_db`.`hrms_payroll_erp_exports` ADD INDEX `idx_hrms_erp_export_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_finance_exports` DROP INDEX `uq_hrms_fin_payroll_run`;

ALTER TABLE `hrms_db`.`hrms_payroll_finance_exports` DROP INDEX `uq_hrms_fin_request_no`;

ALTER TABLE `hrms_db`.`hrms_payroll_finance_exports` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_finance_exports` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_finance_exports` ADD UNIQUE INDEX `uq_hrms_fin_payroll_run` (`brand_id`, `payroll_run_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_finance_exports` ADD UNIQUE INDEX `uq_hrms_fin_request_no` (`brand_id`, `request_no`);

ALTER TABLE `hrms_db`.`hrms_payroll_run_item_components` DROP INDEX `fk_hrms_payroll_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_item_components` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_run_item_components` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_run_item_components` ADD INDEX `fk_hrms_payroll_comp_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP INDEX `idx_hrms_payroll_item_brand`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` DROP INDEX `idx_hrms_payroll_item_erp_paid_at`;

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_run_items` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` ADD INDEX `idx_hrms_payroll_item_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_payroll_run_items` ADD INDEX `idx_hrms_payroll_item_erp_paid_at` (`brand_id`, `erp_paid_at`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `uq_hrms_payroll_runs_brand_month`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `uq_hrms_payroll_runs_code`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `idx_hrms_payroll_runs_status`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `idx_hrms_payroll_runs_erp`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `idx_hrms_payroll_runs_dates`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` DROP INDEX `idx_hrms_payroll_runs_approval`;

ALTER TABLE `hrms_db`.`hrms_payroll_runs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_runs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD UNIQUE INDEX `uq_hrms_payroll_runs_brand_month` (`brand_id`, `payroll_month`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD UNIQUE INDEX `uq_hrms_payroll_runs_code` (`brand_id`, `payroll_code`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD INDEX `idx_hrms_payroll_runs_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD INDEX `idx_hrms_payroll_runs_erp` (`brand_id`, `erp_status`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD INDEX `idx_hrms_payroll_runs_dates` (`brand_id`, `processing_date`, `salary_date`);

ALTER TABLE `hrms_db`.`hrms_payroll_runs` ADD INDEX `idx_hrms_payroll_runs_approval` (`brand_id`, `approval_status`);

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` DROP INDEX `uq_hrms_payroll_stat_brand_name_effective`;

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` DROP INDEX `idx_hrms_payroll_stat_brand_status`;

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` DROP INDEX `idx_hrms_payroll_stat_effective`;

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payroll_statutory_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` ADD UNIQUE INDEX `uq_hrms_payroll_stat_brand_name_effective` (`brand_id`, `setting_name`, `effective_from`);

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` ADD INDEX `idx_hrms_payroll_stat_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_payroll_statutory_settings` ADD INDEX `idx_hrms_payroll_stat_effective` (`brand_id`, `effective_from`, `effective_to`);

ALTER TABLE `hrms_db`.`hrms_payslips` DROP INDEX `uq_hrms_payslip_number`;

ALTER TABLE `hrms_db`.`hrms_payslips` DROP INDEX `idx_hrms_payslip_status`;

ALTER TABLE `hrms_db`.`hrms_payslips` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_payslips` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_payslips` ADD UNIQUE INDEX `uq_hrms_payslip_number` (`brand_id`, `payslip_number`);

ALTER TABLE `hrms_db`.`hrms_payslips` ADD INDEX `idx_hrms_payslip_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` DROP INDEX `uq_perf_app_answer`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` DROP INDEX `idx_perf_app_answer_review`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` DROP INDEX `idx_perf_app_answer_question`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_answers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` ADD UNIQUE INDEX `uq_perf_app_answer` (`brand_id`, `review_id`, `question_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` ADD INDEX `idx_perf_app_answer_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_answers` ADD INDEX `idx_perf_app_answer_question` (`brand_id`, `question_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` DROP INDEX `uq_perf_appraisal_component`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` DROP INDEX `idx_perf_appraisal_review`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` DROP INDEX `idx_perf_appraisal_component`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_component_scores` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` ADD UNIQUE INDEX `uq_perf_appraisal_component` (`brand_id`, `review_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` ADD INDEX `idx_perf_appraisal_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_component_scores` ADD INDEX `idx_perf_appraisal_component` (`brand_id`, `framework_component_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_questions` DROP INDEX `idx_perf_appq_framework`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_questions` DROP INDEX `idx_perf_appq_component`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_questions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_questions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_questions` ADD INDEX `idx_perf_appq_framework` (`brand_id`, `framework_id`, `is_active`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_questions` ADD INDEX `idx_perf_appq_component` (`brand_id`, `framework_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` DROP INDEX `uq_para_answer_question`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` DROP INDEX `idx_para_answer_assignment`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` DROP INDEX `idx_para_answer_component`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` ADD UNIQUE INDEX `uq_para_answer_question` (`brand_id`, `assignment_id`, `question_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` ADD INDEX `idx_para_answer_assignment` (`brand_id`, `assignment_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_answers` ADD INDEX `idx_para_answer_component` (`brand_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` DROP INDEX `uq_para_active_reviewer`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` DROP INDEX `idx_para_reviewer_inbox`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` DROP INDEX `idx_para_review_type`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` DROP INDEX `idx_para_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` ADD UNIQUE INDEX `uq_para_active_reviewer` (`brand_id`, `review_id`, `reviewer_type`, `reviewer_employee_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` ADD INDEX `idx_para_reviewer_inbox` (`brand_id`, `reviewer_employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` ADD INDEX `idx_para_review_type` (`brand_id`, `review_id`, `reviewer_type`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_assignments` ADD INDEX `idx_para_employee` (`brand_id`, `employee_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_policies` DROP INDEX `uq_parp_brand_framework`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_policies` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_reviewer_policies` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_reviewer_policies` ADD UNIQUE INDEX `uq_parp_brand_framework` (`brand_id`, `framework_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_source_scores` DROP INDEX `uq_pass_review_component`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_source_scores` DROP INDEX `idx_pass_review`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_source_scores` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_source_scores` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_source_scores` ADD UNIQUE INDEX `uq_pass_review_component` (`brand_id`, `review_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_source_scores` ADD INDEX `idx_pass_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` DROP INDEX `uq_pav_brand_review`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` DROP INDEX `idx_pav_queue`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` DROP INDEX `idx_pav_verifier`;

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_appraisal_verifications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` ADD UNIQUE INDEX `uq_pav_brand_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` ADD INDEX `idx_pav_queue` (`brand_id`, `status`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_appraisal_verifications` ADD INDEX `idx_pav_verifier` (`brand_id`, `verifier_employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_bands` DROP INDEX `idx_perf_band_brand_active`;

ALTER TABLE `hrms_db`.`hrms_performance_bands` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_bands` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_bands` ADD INDEX `idx_perf_band_brand_active` (`brand_id`, `is_active`, `min_score`, `max_score`);

ALTER TABLE `hrms_db`.`hrms_performance_checkins` DROP INDEX `idx_perf_checkin_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_checkins` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_checkins` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_checkins` ADD INDEX `idx_perf_checkin_employee` (`brand_id`, `employee_id`, `checkin_date`);

ALTER TABLE `hrms_db`.`hrms_performance_component_reviewers` DROP INDEX `uq_perf_component_reviewer`;

ALTER TABLE `hrms_db`.`hrms_performance_component_reviewers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_component_reviewers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_component_reviewers` ADD UNIQUE INDEX `uq_perf_component_reviewer` (`brand_id`, `framework_component_id`, `reviewer_group`);

ALTER TABLE `hrms_db`.`hrms_performance_development` DROP INDEX `idx_perf_development_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_development` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_development` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_development` ADD INDEX `idx_perf_development_employee` (`brand_id`, `employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_framework_applicability` DROP INDEX `idx_pfa_brand_framework`;

ALTER TABLE `hrms_db`.`hrms_performance_framework_applicability` DROP INDEX `idx_pfa_brand_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_framework_applicability` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_framework_applicability` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_framework_applicability` ADD INDEX `idx_pfa_brand_framework` (`brand_id`, `framework_id`);

ALTER TABLE `hrms_db`.`hrms_performance_framework_applicability` ADD INDEX `idx_pfa_brand_employee` (`brand_id`, `employee_id`);

ALTER TABLE `hrms_db`.`hrms_performance_framework_components` DROP INDEX `uq_perf_framework_component`;

ALTER TABLE `hrms_db`.`hrms_performance_framework_components` DROP INDEX `idx_perf_framework_component`;

ALTER TABLE `hrms_db`.`hrms_performance_framework_components` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_framework_components` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_framework_components` ADD UNIQUE INDEX `uq_perf_framework_component` (`brand_id`, `framework_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_framework_components` ADD INDEX `idx_perf_framework_component` (`brand_id`, `framework_id`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_performance_frameworks` DROP INDEX `uq_perf_framework_name`;

ALTER TABLE `hrms_db`.`hrms_performance_frameworks` DROP INDEX `idx_perf_framework_default`;

ALTER TABLE `hrms_db`.`hrms_performance_frameworks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_frameworks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_frameworks` ADD UNIQUE INDEX `uq_perf_framework_name` (`brand_id`, `name`);

ALTER TABLE `hrms_db`.`hrms_performance_frameworks` ADD INDEX `idx_perf_framework_default` (`brand_id`, `is_default`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_kpi_evidence` DROP INDEX `idx_perf_kpi_evidence`;

ALTER TABLE `hrms_db`.`hrms_performance_kpi_evidence` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_kpi_evidence` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_kpi_evidence` ADD INDEX `idx_perf_kpi_evidence` (`brand_id`, `kpi_id`, `id`);

ALTER TABLE `hrms_db`.`hrms_performance_kpi_updates` DROP INDEX `idx_perf_kpi_update`;

ALTER TABLE `hrms_db`.`hrms_performance_kpi_updates` DROP INDEX `idx_perf_kpi_update_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_kpi_updates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_kpi_updates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_kpi_updates` ADD INDEX `idx_perf_kpi_update` (`brand_id`, `kpi_id`, `id`);

ALTER TABLE `hrms_db`.`hrms_performance_kpi_updates` ADD INDEX `idx_perf_kpi_update_employee` (`brand_id`, `employee_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_performance_kpi_verifications` DROP INDEX `idx_perf_kpi_verification`;

ALTER TABLE `hrms_db`.`hrms_performance_kpi_verifications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_kpi_verifications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_kpi_verifications` ADD INDEX `idx_perf_kpi_verification` (`brand_id`, `kpi_id`, `id`);

ALTER TABLE `hrms_db`.`hrms_performance_kpis` DROP INDEX `idx_perf_kpi_kra`;

ALTER TABLE `hrms_db`.`hrms_performance_kpis` DROP INDEX `idx_perf_kpi_due`;

ALTER TABLE `hrms_db`.`hrms_performance_kpis` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_kpis` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_kpis` ADD INDEX `idx_perf_kpi_kra` (`brand_id`, `kra_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_kpis` ADD INDEX `idx_perf_kpi_due` (`brand_id`, `due_date`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_objective_updates` DROP INDEX `idx_perf_obj_update`;

ALTER TABLE `hrms_db`.`hrms_performance_objective_updates` DROP INDEX `idx_perf_obj_update_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_objective_updates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_objective_updates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_objective_updates` ADD INDEX `idx_perf_obj_update` (`brand_id`, `objective_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_performance_objective_updates` ADD INDEX `idx_perf_obj_update_employee` (`brand_id`, `employee_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_performance_objective_verifications` DROP INDEX `idx_perf_obj_verify`;

ALTER TABLE `hrms_db`.`hrms_performance_objective_verifications` DROP INDEX `idx_perf_obj_verify_manager`;

ALTER TABLE `hrms_db`.`hrms_performance_objective_verifications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_objective_verifications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_objective_verifications` ADD INDEX `idx_perf_obj_verify` (`brand_id`, `objective_id`, `reviewed_at`);

ALTER TABLE `hrms_db`.`hrms_performance_objective_verifications` ADD INDEX `idx_perf_obj_verify_manager` (`brand_id`, `manager_id`, `reviewed_at`);

ALTER TABLE `hrms_db`.`hrms_performance_objectives` DROP INDEX `idx_perf_obj_employee_period`;

ALTER TABLE `hrms_db`.`hrms_performance_objectives` DROP INDEX `idx_perf_obj_manager`;

ALTER TABLE `hrms_db`.`hrms_performance_objectives` DROP INDEX `idx_perf_obj_due`;

ALTER TABLE `hrms_db`.`hrms_performance_objectives` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_objectives` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_objectives` ADD INDEX `idx_perf_obj_employee_period` (`brand_id`, `employee_id`, `performance_period_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_objectives` ADD INDEX `idx_perf_obj_manager` (`brand_id`, `manager_id`, `manager_verification_status`);

ALTER TABLE `hrms_db`.`hrms_performance_objectives` ADD INDEX `idx_perf_obj_due` (`brand_id`, `due_date`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_outcome_rules` DROP INDEX `idx_perf_outcome_rule`;

ALTER TABLE `hrms_db`.`hrms_performance_outcome_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_outcome_rules` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_outcome_rules` ADD INDEX `idx_perf_outcome_rule` (`brand_id`, `framework_id`, `rule_type`, `is_active`, `min_score`, `max_score`);

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` DROP INDEX `idx_perf_outcome_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` DROP INDEX `idx_perf_outcome_review`;

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` DROP INDEX `idx_perf_outcome_recommendation`;

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_outcomes` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` ADD INDEX `idx_perf_outcome_employee` (`brand_id`, `employee_id`, `decision`, `execution_status`);

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` ADD INDEX `idx_perf_outcome_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_outcomes` ADD INDEX `idx_perf_outcome_recommendation` (`brand_id`, `recommendation_id`, `decision`, `execution_status`);

ALTER TABLE `hrms_db`.`hrms_performance_periods` DROP INDEX `idx_perf_period_brand_status`;

ALTER TABLE `hrms_db`.`hrms_performance_periods` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_periods` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_periods` ADD INDEX `idx_perf_period_brand_status` (`brand_id`, `status`, `start_date`, `end_date`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_component_snapshots` DROP INDEX `uq_perf_quarter_component_snapshot`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_component_snapshots` DROP INDEX `idx_perf_quarter_component_review`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_component_snapshots` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_quarterly_component_snapshots` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_component_snapshots` ADD UNIQUE INDEX `uq_perf_quarter_component_snapshot` (`brand_id`, `quarterly_review_id`, `component_key`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_component_snapshots` ADD INDEX `idx_perf_quarter_component_review` (`brand_id`, `quarterly_review_id`, `sort_order`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_ratings` DROP INDEX `uq_perf_quarterly_rating`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_ratings` DROP INDEX `idx_perf_quarterly_rating_component`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_ratings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_quarterly_ratings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_ratings` ADD UNIQUE INDEX `uq_perf_quarterly_rating` (`brand_id`, `quarterly_review_id`, `framework_component_id`, `reviewer_group`, `reviewer_user_id`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_ratings` ADD INDEX `idx_perf_quarterly_rating_component` (`brand_id`, `quarterly_review_id`, `framework_component_id`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviewers` DROP INDEX `uq_perf_quarterly_reviewer`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviewers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_quarterly_reviewers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviewers` ADD UNIQUE INDEX `uq_perf_quarterly_reviewer` (`brand_id`, `quarterly_review_id`, `reviewer_group`, `reviewer_user_id`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviews` DROP INDEX `uq_perf_quarterly_review`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviews` DROP INDEX `idx_perf_quarterly_status`;

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_quarterly_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviews` ADD UNIQUE INDEX `uq_perf_quarterly_review` (`brand_id`, `employee_id`, `performance_period_id`, `quarter_no`);

ALTER TABLE `hrms_db`.`hrms_performance_quarterly_reviews` ADD INDEX `idx_perf_quarterly_status` (`brand_id`, `status`, `quarter_no`);

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` DROP INDEX `uq_perf_recommendation_type`;

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` DROP INDEX `idx_perf_recommendation_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` DROP INDEX `idx_perf_recommendation_source`;

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_recommendations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` ADD UNIQUE INDEX `uq_perf_recommendation_type` (`brand_id`, `review_id`, `recommendation_type`);

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` ADD INDEX `idx_perf_recommendation_employee` (`brand_id`, `employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_recommendations` ADD INDEX `idx_perf_recommendation_source` (`brand_id`, `source_type`, `employee_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_review_model_groups` DROP INDEX `uq_perf_review_model_group`;

ALTER TABLE `hrms_db`.`hrms_performance_review_model_groups` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_review_model_groups` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_review_model_groups` ADD UNIQUE INDEX `uq_perf_review_model_group` (`brand_id`, `review_model_id`, `reviewer_group`);

ALTER TABLE `hrms_db`.`hrms_performance_review_models` DROP INDEX `uq_perf_review_model`;

ALTER TABLE `hrms_db`.`hrms_performance_review_models` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_review_models` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_review_models` ADD UNIQUE INDEX `uq_perf_review_model` (`brand_id`, `name`);

ALTER TABLE `hrms_db`.`hrms_performance_review_objectives` DROP INDEX `uq_perf_review_objective`;

ALTER TABLE `hrms_db`.`hrms_performance_review_objectives` DROP INDEX `idx_perf_review_obj_review`;

ALTER TABLE `hrms_db`.`hrms_performance_review_objectives` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_review_objectives` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_review_objectives` ADD UNIQUE INDEX `uq_perf_review_objective` (`brand_id`, `review_id`, `objective_id`);

ALTER TABLE `hrms_db`.`hrms_performance_review_objectives` ADD INDEX `idx_perf_review_obj_review` (`brand_id`, `review_id`);

ALTER TABLE `hrms_db`.`hrms_performance_review_types` DROP INDEX `uq_perf_review_type`;

ALTER TABLE `hrms_db`.`hrms_performance_review_types` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_review_types` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_review_types` ADD UNIQUE INDEX `uq_perf_review_type` (`brand_id`, `review_type`);

ALTER TABLE `hrms_db`.`hrms_performance_reviews` DROP INDEX `idx_perf_review_employee`;

ALTER TABLE `hrms_db`.`hrms_performance_reviews` DROP INDEX `idx_perf_review_manager`;

ALTER TABLE `hrms_db`.`hrms_performance_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_reviews` ADD INDEX `idx_perf_review_employee` (`brand_id`, `employee_id`, `status`, `performance_period_id`);

ALTER TABLE `hrms_db`.`hrms_performance_reviews` ADD INDEX `idx_perf_review_manager` (`brand_id`, `manager_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_performance_rules` DROP INDEX `uq_performance_rules_brand`;

ALTER TABLE `hrms_db`.`hrms_performance_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_rules` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_rules` ADD UNIQUE INDEX `uq_performance_rules_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_performance_settings` DROP INDEX `uq_perf_setting`;

ALTER TABLE `hrms_db`.`hrms_performance_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_performance_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_performance_settings` ADD UNIQUE INDEX `uq_perf_setting` (`brand_id`, `setting_key`);

ALTER TABLE `hrms_db`.`hrms_permission_audit_logs` DROP INDEX `idx_hrms_perm_audit_brand_time`;

ALTER TABLE `hrms_db`.`hrms_permission_audit_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_permission_audit_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_permission_audit_logs` ADD INDEX `idx_hrms_perm_audit_brand_time` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_position_bootstrap_reviews` DROP INDEX `idx_hrms_pbr_brand`;

ALTER TABLE `hrms_db`.`hrms_position_bootstrap_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_position_bootstrap_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_position_bootstrap_reviews` ADD INDEX `idx_hrms_pbr_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_position_seats` DROP INDEX `uq_hrms_position_seats_brand_code`;

ALTER TABLE `hrms_db`.`hrms_position_seats` DROP INDEX `idx_hrms_position_seats_brand`;

ALTER TABLE `hrms_db`.`hrms_position_seats` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_position_seats` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_position_seats` ADD UNIQUE INDEX `uq_hrms_position_seats_brand_code` (`brand_id`, `seat_code`);

ALTER TABLE `hrms_db`.`hrms_position_seats` ADD INDEX `idx_hrms_position_seats_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_positions` DROP INDEX `uq_hrms_positions_brand_code`;

ALTER TABLE `hrms_db`.`hrms_positions` DROP INDEX `idx_hrms_positions_brand`;

ALTER TABLE `hrms_db`.`hrms_positions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_positions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_positions` ADD UNIQUE INDEX `uq_hrms_positions_brand_code` (`brand_id`, `position_code`);

ALTER TABLE `hrms_db`.`hrms_positions` ADD INDEX `idx_hrms_positions_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_public_form_email_invites` DROP INDEX `idx_hrms_pf_invites_brand_status`;

ALTER TABLE `hrms_db`.`hrms_public_form_email_invites` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_public_form_email_invites` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_public_form_email_invites` ADD INDEX `idx_hrms_pf_invites_brand_status` (`brand_id`, `mail_status`);

ALTER TABLE `hrms_db`.`hrms_public_form_links` DROP INDEX `idx_hrms_public_form_brand_type`;

ALTER TABLE `hrms_db`.`hrms_public_form_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_public_form_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_public_form_links` ADD INDEX `idx_hrms_public_form_brand_type` (`brand_id`, `form_type`);

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` DROP INDEX `idx_hrms_public_submission_brand_status`;

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` DROP INDEX `idx_hrms_pfs_conversion`;

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` DROP INDEX `idx_hrms_pfs_factor_user`;

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_public_form_submissions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` ADD INDEX `idx_hrms_public_submission_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` ADD INDEX `idx_hrms_pfs_conversion` (`brand_id`, `form_type`, `conversion_status`);

ALTER TABLE `hrms_db`.`hrms_public_form_submissions` ADD INDEX `idx_hrms_pfs_factor_user` (`brand_id`, `factor_user_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_activity_log` DROP INDEX `idx_rec_v2_activity_entity`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_activity_log` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_activity_log` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_activity_log` ADD INDEX `idx_rec_v2_activity_entity` (`brand_id`, `entity_type`, `entity_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_forms` DROP INDEX `idx_rec_v2_forms_brand`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_forms` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_application_forms` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_forms` ADD INDEX `idx_rec_v2_forms_brand` (`brand_id`, `is_active`, `is_default`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_reviews` DROP INDEX `uq_rec_v2_review_owner`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_reviews` DROP INDEX `idx_rec_v2_review_app`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_reviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_application_reviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_reviews` ADD UNIQUE INDEX `uq_rec_v2_review_owner` (`brand_id`, `application_id`, `review_type`, `reviewer_user_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_reviews` ADD INDEX `idx_rec_v2_review_app` (`brand_id`, `application_id`, `submitted_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_stage_history` DROP INDEX `idx_rec_v2_stage_history`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_stage_history` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_application_stage_history` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_application_stage_history` ADD INDEX `idx_rec_v2_stage_history` (`brand_id`, `application_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` DROP INDEX `uq_rec_v2_application_no`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` DROP INDEX `uq_rec_v2_candidate_job`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` DROP INDEX `idx_rec_v2_app_job_stage`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` DROP INDEX `idx_rec_v2_app_candidate`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_applications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` ADD UNIQUE INDEX `uq_rec_v2_application_no` (`brand_id`, `application_no`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` ADD UNIQUE INDEX `uq_rec_v2_candidate_job` (`brand_id`, `candidate_id`, `job_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` ADD INDEX `idx_rec_v2_app_job_stage` (`brand_id`, `job_id`, `stage_key`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_applications` ADD INDEX `idx_rec_v2_app_candidate` (`brand_id`, `candidate_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_assessments` DROP INDEX `idx_rec_v2_assessments_job`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_assessments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_assessments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_assessments` ADD INDEX `idx_rec_v2_assessments_job` (`brand_id`, `job_id`, `is_active`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` DROP INDEX `uq_rec_v2_candidate_no`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` DROP INDEX `idx_rec_v2_candidate_email`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` DROP INDEX `idx_rec_v2_candidate_mobile`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` DROP INDEX `idx_rec_v2_candidate_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_candidates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` ADD UNIQUE INDEX `uq_rec_v2_candidate_no` (`brand_id`, `candidate_no`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` ADD INDEX `idx_rec_v2_candidate_email` (`brand_id`, `email`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` ADD INDEX `idx_rec_v2_candidate_mobile` (`brand_id`, `mobile`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_candidates` ADD INDEX `idx_rec_v2_candidate_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_communication_events` DROP INDEX `idx_rec_v2_comm_app`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_communication_events` DROP INDEX `idx_rec_v2_comm_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_communication_events` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_communication_events` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_communication_events` ADD INDEX `idx_rec_v2_comm_app` (`brand_id`, `application_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_communication_events` ADD INDEX `idx_rec_v2_comm_status` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_communications` DROP INDEX `ix_rec_v2_comms_application`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_communications` DROP INDEX `ix_rec_v2_comms_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_communications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_communications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_communications` ADD INDEX `ix_rec_v2_comms_application` (`brand_id`, `application_id`, `event_key`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_communications` ADD INDEX `ix_rec_v2_comms_status` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_decisions` DROP INDEX `uq_rec_v2_decision_app`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_decisions` DROP INDEX `idx_rec_v2_decision_type`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_decisions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_decisions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_decisions` ADD UNIQUE INDEX `uq_rec_v2_decision_app` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_decisions` ADD INDEX `idx_rec_v2_decision_type` (`brand_id`, `decision`, `decided_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_exceptions` DROP INDEX `uq_rec_v2_hiring_exception_request`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_exceptions` DROP INDEX `idx_rec_v2_hiring_exception_type`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_exceptions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_hiring_exceptions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_exceptions` ADD UNIQUE INDEX `uq_rec_v2_hiring_exception_request` (`brand_id`, `hiring_request_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_exceptions` ADD INDEX `idx_rec_v2_hiring_exception_type` (`brand_id`, `exception_type`, `approved_at`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` DROP INDEX `uq_rec_v2_hiring_request_no`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` DROP INDEX `idx_rec_v2_hiring_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` DROP INDEX `idx_rec_v2_hiring_required`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` DROP INDEX `idx_rec_v2_request_position`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_hiring_requests` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` ADD UNIQUE INDEX `uq_rec_v2_hiring_request_no` (`brand_id`, `request_no`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` ADD INDEX `idx_rec_v2_hiring_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` ADD INDEX `idx_rec_v2_hiring_required` (`brand_id`, `required_by`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_hiring_requests` ADD INDEX `idx_rec_v2_request_position` (`brand_id`, `position_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_interview_panel` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_interview_panel` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_interviews` DROP INDEX `idx_rec_v2_interviews_app`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_interviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_interviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_interviews` ADD INDEX `idx_rec_v2_interviews_app` (`brand_id`, `application_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_job_stages` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_job_stages` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` DROP INDEX `uq_rec_v2_job_no`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` DROP INDEX `idx_rec_v2_jobs_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` DROP INDEX `idx_rec_v2_jobs_request`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_jobs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` ADD UNIQUE INDEX `uq_rec_v2_job_no` (`brand_id`, `job_no`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` ADD INDEX `idx_rec_v2_jobs_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_jobs` ADD INDEX `idx_rec_v2_jobs_request` (`brand_id`, `hiring_request_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_offers` DROP INDEX `uq_rec_v2_offer_no`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_offers` DROP INDEX `idx_rec_v2_offer_app`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_offers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_offers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_offers` ADD UNIQUE INDEX `uq_rec_v2_offer_no` (`brand_id`, `offer_no`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_offers` ADD INDEX `idx_rec_v2_offer_app` (`brand_id`, `application_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_cases` DROP INDEX `uq_rec_v2_onboarding_application`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_cases` DROP INDEX `idx_rec_v2_onboarding_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_cases` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_onboarding_cases` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_cases` ADD UNIQUE INDEX `uq_rec_v2_onboarding_application` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_cases` ADD INDEX `idx_rec_v2_onboarding_status` (`brand_id`, `status`, `joining_date`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` DROP INDEX `uq_rec_v2_onboarding_identity_case`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` DROP INDEX `idx_rec_v2_onboarding_identity_factor`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` ADD UNIQUE INDEX `uq_rec_v2_onboarding_identity_case` (`brand_id`, `onboarding_case_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_identity_links` ADD INDEX `idx_rec_v2_onboarding_identity_factor` (`brand_id`, `factor_user_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_tasks` DROP INDEX `idx_rec_v2_onboarding_tasks_case`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_tasks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_onboarding_tasks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_onboarding_tasks` ADD INDEX `idx_rec_v2_onboarding_tasks_case` (`brand_id`, `onboarding_case_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_links` DROP INDEX `idx_rec_v2_referral_link_owner`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_referral_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_links` ADD INDEX `idx_rec_v2_referral_link_owner` (`brand_id`, `referrer_user_id`, `is_active`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_rewards` DROP INDEX `uq_rec_v2_referral_reward`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_rewards` DROP INDEX `idx_rec_v2_referral_reward_status`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_rewards` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_referral_rewards` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_rewards` ADD UNIQUE INDEX `uq_rec_v2_referral_reward` (`brand_id`, `referral_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_referral_rewards` ADD INDEX `idx_rec_v2_referral_reward_status` (`brand_id`, `status`, `eligible_on`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_referrals` DROP INDEX `uq_rec_v2_referral_application`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_referrals` DROP INDEX `idx_rec_v2_referrals_owner`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_referrals` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_referrals` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_referrals` ADD UNIQUE INDEX `uq_rec_v2_referral_application` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_referrals` ADD INDEX `idx_rec_v2_referrals_owner` (`brand_id`, `referrer_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_rec_v2_settings` DROP INDEX `uq_rec_v2_settings_brand`;

ALTER TABLE `hrms_db`.`hrms_rec_v2_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_rec_v2_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_rec_v2_settings` ADD UNIQUE INDEX `uq_rec_v2_settings_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` DROP INDEX `uq_hrms_candidate_job`;

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` DROP INDEX `idx_hrms_application_brand_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` DROP INDEX `idx_hrms_application_inbox`;

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` DROP INDEX `idx_hrms_application_stage_changed`;

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_applications` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` ADD UNIQUE INDEX `uq_hrms_candidate_job` (`brand_id`, `job_id`, `candidate_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` ADD INDEX `idx_hrms_application_brand_status` (`brand_id`, `application_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` ADD INDEX `idx_hrms_application_inbox` (`brand_id`, `inbox_status`, `applied_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_applications` ADD INDEX `idx_hrms_application_stage_changed` (`brand_id`, `application_status`, `stage_changed_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` DROP INDEX `idx_hrms_candidates_brand_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` DROP INDEX `idx_hrms_candidates_talent_priority`;

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` DROP INDEX `idx_hrms_candidates_lifecycle`;

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` DROP INDEX `idx_hrms_candidates_duplicate_of`;

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_candidates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` ADD INDEX `idx_hrms_candidates_brand_status` (`brand_id`, `candidate_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` ADD INDEX `idx_hrms_candidates_talent_priority` (`brand_id`, `talent_priority`);

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` ADD INDEX `idx_hrms_candidates_lifecycle` (`brand_id`, `candidate_lifecycle_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_candidates` ADD INDEX `idx_hrms_candidates_duplicate_of` (`brand_id`, `duplicate_of_candidate_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_attempts` DROP INDEX `idx_hrms_recruitment_attempt_brand`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_attempts` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_communication_attempts` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_attempts` ADD INDEX `idx_hrms_recruitment_attempt_brand` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` DROP INDEX `uq_hrms_recruitment_outbox_idempotency`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` DROP INDEX `idx_hrms_recruitment_outbox_entity`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` DROP INDEX `idx_hrms_recruitment_outbox_application`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` DROP INDEX `idx_hrms_recruitment_outbox_resend`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_communication_outbox` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` ADD UNIQUE INDEX `uq_hrms_recruitment_outbox_idempotency` (`brand_id`, `idempotency_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` ADD INDEX `idx_hrms_recruitment_outbox_entity` (`brand_id`, `entity_type`, `entity_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` ADD INDEX `idx_hrms_recruitment_outbox_application` (`brand_id`, `application_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_outbox` ADD INDEX `idx_hrms_recruitment_outbox_resend` (`brand_id`, `resend_of_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_templates` DROP INDEX `idx_hrms_recruitment_comm`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_templates` DROP INDEX `idx_hrms_recruitment_comm_dispatch`;

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_communication_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_templates` ADD INDEX `idx_hrms_recruitment_comm` (`brand_id`, `event_key`, `status`, `is_default`);

ALTER TABLE `hrms_db`.`hrms_recruitment_communication_templates` ADD INDEX `idx_hrms_recruitment_comm_dispatch` (`brand_id`, `event_key`, `status`, `is_default`, `version_no`);

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` DROP INDEX `uq_hrms_recruitment_handoff_offer`;

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` DROP INDEX `uq_recruitment_handoff_offer`;

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` DROP INDEX `uq_recruitment_handoff_idempotency`;

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` DROP INDEX `idx_hrms_recruitment_handoff_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` DROP INDEX `idx_recruitment_handoff_onboarding`;

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_handoffs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` ADD UNIQUE INDEX `uq_hrms_recruitment_handoff_offer` (`brand_id`, `offer_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` ADD UNIQUE INDEX `uq_recruitment_handoff_offer` (`brand_id`, `offer_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` ADD UNIQUE INDEX `uq_recruitment_handoff_idempotency` (`brand_id`, `idempotency_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` ADD INDEX `idx_hrms_recruitment_handoff_status` (`brand_id`, `status`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_handoffs` ADD INDEX `idx_recruitment_handoff_onboarding` (`brand_id`, `onboarding_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_kits` DROP INDEX `idx_hrms_recruitment_interview_kit`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_kits` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_interview_kits` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_kits` ADD INDEX `idx_hrms_recruitment_interview_kit` (`brand_id`, `status`, `is_default`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_panelists` DROP INDEX `uq_hrms_interview_panelist`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_panelists` DROP INDEX `idx_hrms_interview_panelist_user`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_panelists` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_interview_panelists` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_panelists` ADD UNIQUE INDEX `uq_hrms_interview_panelist` (`brand_id`, `interview_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_panelists` ADD INDEX `idx_hrms_interview_panelist_user` (`brand_id`, `user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_scorecards` DROP INDEX `uq_hrms_interview_scorecard_panelist`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_scorecards` DROP INDEX `idx_hrms_interview_scorecard_interview`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_scorecards` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_interview_scorecards` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_scorecards` ADD UNIQUE INDEX `uq_hrms_interview_scorecard_panelist` (`brand_id`, `interview_id`, `panelist_user_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interview_scorecards` ADD INDEX `idx_hrms_interview_scorecard_interview` (`brand_id`, `interview_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_interviews` DROP INDEX `idx_hrms_interviews_brand_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_interviews` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_interviews` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_interviews` ADD INDEX `idx_hrms_interviews_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` DROP INDEX `uq_hrms_recruitment_job_request`;

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` DROP INDEX `idx_hrms_recruitment_jobs_brand_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_jobs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` ADD UNIQUE INDEX `uq_hrms_recruitment_job_request` (`brand_id`, `hiring_request_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_jobs` ADD INDEX `idx_hrms_recruitment_jobs_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_offer_versions` DROP INDEX `uq_recruitment_offer_version`;

ALTER TABLE `hrms_db`.`hrms_recruitment_offer_versions` DROP INDEX `idx_recruitment_offer_version_hash`;

ALTER TABLE `hrms_db`.`hrms_recruitment_offer_versions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_offer_versions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_offer_versions` ADD UNIQUE INDEX `uq_recruitment_offer_version` (`brand_id`, `offer_id`, `version_no`);

ALTER TABLE `hrms_db`.`hrms_recruitment_offer_versions` ADD INDEX `idx_recruitment_offer_version_hash` (`brand_id`, `final_snapshot_hash`);

ALTER TABLE `hrms_db`.`hrms_recruitment_offers` DROP INDEX `idx_hrms_offers_brand_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_offers` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_offers` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_offers` ADD INDEX `idx_hrms_offers_brand_status` (`brand_id`, `offer_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_onboarding_uploads` DROP INDEX `idx_recruit_onboarding_upload_case`;

ALTER TABLE `hrms_db`.`hrms_recruitment_onboarding_uploads` DROP INDEX `idx_recruit_onboarding_upload_actor`;

ALTER TABLE `hrms_db`.`hrms_recruitment_onboarding_uploads` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_onboarding_uploads` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_onboarding_uploads` ADD INDEX `idx_recruit_onboarding_upload_case` (`brand_id`, `onboarding_id`, `category`);

ALTER TABLE `hrms_db`.`hrms_recruitment_onboarding_uploads` ADD INDEX `idx_recruit_onboarding_upload_actor` (`brand_id`, `uploaded_by_user_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` DROP INDEX `uq_recruit_pre_offer_application`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` DROP INDEX `idx_recruit_pre_offer_candidate`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` DROP INDEX `idx_recruit_pre_offer_job`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` DROP INDEX `idx_recruit_pre_offer_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_pre_offer_cases` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` ADD UNIQUE INDEX `uq_recruit_pre_offer_application` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` ADD INDEX `idx_recruit_pre_offer_candidate` (`brand_id`, `candidate_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` ADD INDEX `idx_recruit_pre_offer_job` (`brand_id`, `job_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_cases` ADD INDEX `idx_recruit_pre_offer_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_documents` DROP INDEX `uq_recruit_pre_offer_doc`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_documents` DROP INDEX `idx_recruit_pre_offer_doc_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_documents` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_pre_offer_documents` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_documents` ADD UNIQUE INDEX `uq_recruit_pre_offer_doc` (`brand_id`, `pre_offer_case_id`, `document_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_documents` ADD INDEX `idx_recruit_pre_offer_doc_status` (`brand_id`, `pre_offer_case_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_tokens` DROP INDEX `idx_recruit_pre_offer_token_case`;

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_tokens` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_pre_offer_tokens` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_pre_offer_tokens` ADD INDEX `idx_recruit_pre_offer_token_case` (`brand_id`, `pre_offer_case_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` DROP INDEX `uq_rec_referral_link_token`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` DROP INDEX `uq_rec_referral_link_owner_key`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` DROP INDEX `idx_rec_referral_link_referrer`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` DROP INDEX `idx_rec_referral_link_job`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_referral_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` ADD UNIQUE INDEX `uq_rec_referral_link_token` (`brand_id`, `token`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` ADD UNIQUE INDEX `uq_rec_referral_link_owner_key` (`brand_id`, `referrer_user_id`, `link_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` ADD INDEX `idx_rec_referral_link_referrer` (`brand_id`, `referrer_user_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referral_links` ADD INDEX `idx_rec_referral_link_job` (`brand_id`, `job_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `uq_rec_referral_submission`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `uq_rec_referral_application`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `idx_rec_referral_referrer`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `idx_rec_referral_candidate`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `idx_rec_referral_job`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` DROP INDEX `idx_rec_referral_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_referrals` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD UNIQUE INDEX `uq_rec_referral_submission` (`brand_id`, `public_submission_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD UNIQUE INDEX `uq_rec_referral_application` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD INDEX `idx_rec_referral_referrer` (`brand_id`, `referrer_user_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD INDEX `idx_rec_referral_candidate` (`brand_id`, `candidate_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD INDEX `idx_rec_referral_job` (`brand_id`, `job_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_referrals` ADD INDEX `idx_rec_referral_status` (`brand_id`, `referral_status`, `eligibility_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_selection_decisions` DROP INDEX `uq_hrms_selection_decision_application`;

ALTER TABLE `hrms_db`.`hrms_recruitment_selection_decisions` DROP INDEX `idx_hrms_selection_decision_job`;

ALTER TABLE `hrms_db`.`hrms_recruitment_selection_decisions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_selection_decisions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_selection_decisions` ADD UNIQUE INDEX `uq_hrms_selection_decision_application` (`brand_id`, `application_id`);

ALTER TABLE `hrms_db`.`hrms_recruitment_selection_decisions` ADD INDEX `idx_hrms_selection_decision_job` (`brand_id`, `job_id`, `decision_status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_settings` DROP INDEX `uq_hrms_recruitment_setting`;

ALTER TABLE `hrms_db`.`hrms_recruitment_settings` DROP INDEX `idx_hrms_recruitment_setting_group`;

ALTER TABLE `hrms_db`.`hrms_recruitment_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_settings` ADD UNIQUE INDEX `uq_hrms_recruitment_setting` (`brand_id`, `setting_group`, `setting_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_settings` ADD INDEX `idx_hrms_recruitment_setting_group` (`brand_id`, `setting_group`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_sla_rules` DROP INDEX `uq_hrms_recruitment_sla`;

ALTER TABLE `hrms_db`.`hrms_recruitment_sla_rules` DROP INDEX `idx_hrms_recruitment_sla_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_sla_rules` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_sla_rules` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_sla_rules` ADD UNIQUE INDEX `uq_hrms_recruitment_sla` (`brand_id`, `stage_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_sla_rules` ADD INDEX `idx_hrms_recruitment_sla_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_sources` DROP INDEX `uq_hrms_recruitment_source`;

ALTER TABLE `hrms_db`.`hrms_recruitment_sources` DROP INDEX `idx_hrms_recruitment_source_status`;

ALTER TABLE `hrms_db`.`hrms_recruitment_sources` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_sources` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_sources` ADD UNIQUE INDEX `uq_hrms_recruitment_source` (`brand_id`, `source_key`);

ALTER TABLE `hrms_db`.`hrms_recruitment_sources` ADD INDEX `idx_hrms_recruitment_source_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_recruitment_workflow_templates` DROP INDEX `idx_hrms_recruitment_workflow`;

ALTER TABLE `hrms_db`.`hrms_recruitment_workflow_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_recruitment_workflow_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_recruitment_workflow_templates` ADD INDEX `idx_hrms_recruitment_workflow` (`brand_id`, `status`, `is_default`);

ALTER TABLE `hrms_db`.`hrms_request_notes` DROP INDEX `idx_hrms_request_notes_brand`;

ALTER TABLE `hrms_db`.`hrms_request_notes` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_request_notes` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_request_notes` ADD INDEX `idx_hrms_request_notes_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_requests` DROP INDEX `idx_hrms_requests_brand_status`;

ALTER TABLE `hrms_db`.`hrms_requests` DROP INDEX `idx_hrms_requests_linked`;

ALTER TABLE `hrms_db`.`hrms_requests` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_requests` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_requests` ADD INDEX `idx_hrms_requests_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_requests` ADD INDEX `idx_hrms_requests_linked` (`brand_id`, `linked_module`, `linked_record_id`);

ALTER TABLE `hrms_db`.`hrms_salary_template_components` DROP INDEX `idx_hrms_salary_tpl_comp_brand`;

ALTER TABLE `hrms_db`.`hrms_salary_template_components` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_salary_template_components` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_salary_template_components` ADD INDEX `idx_hrms_salary_tpl_comp_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_salary_templates` DROP INDEX `uq_hrms_salary_templates_brand_code`;

ALTER TABLE `hrms_db`.`hrms_salary_templates` DROP INDEX `idx_hrms_salary_templates_brand_status`;

ALTER TABLE `hrms_db`.`hrms_salary_templates` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_salary_templates` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_salary_templates` ADD UNIQUE INDEX `uq_hrms_salary_templates_brand_code` (`brand_id`, `template_code`);

ALTER TABLE `hrms_db`.`hrms_salary_templates` ADD INDEX `idx_hrms_salary_templates_brand_status` (`brand_id`, `status`);

ALTER TABLE `hrms_db`.`hrms_shifts` DROP INDEX `uq_hrms_shifts_brand_code`;

ALTER TABLE `hrms_db`.`hrms_shifts` DROP INDEX `idx_hrms_shifts_brand_id`;

ALTER TABLE `hrms_db`.`hrms_shifts` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_shifts` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_shifts` ADD UNIQUE INDEX `uq_hrms_shifts_brand_code` (`brand_id`, `shift_code`);

ALTER TABLE `hrms_db`.`hrms_shifts` ADD INDEX `idx_hrms_shifts_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_talent_activity_timeline` DROP INDEX `idx_hrms_talent_timeline_brand_created`;

ALTER TABLE `hrms_db`.`hrms_talent_activity_timeline` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_talent_activity_timeline` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_talent_activity_timeline` ADD INDEX `idx_hrms_talent_timeline_brand_created` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_talent_email_logs` DROP INDEX `idx_brand_created`;

ALTER TABLE `hrms_db`.`hrms_talent_email_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_talent_email_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_talent_email_logs` ADD INDEX `idx_brand_created` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_talent_job_source_clicks` DROP INDEX `idx_hrms_talent_source_click_link`;

ALTER TABLE `hrms_db`.`hrms_talent_job_source_clicks` DROP INDEX `idx_hrms_talent_source_click_job`;

ALTER TABLE `hrms_db`.`hrms_talent_job_source_clicks` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_talent_job_source_clicks` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_talent_job_source_clicks` ADD INDEX `idx_hrms_talent_source_click_link` (`brand_id`, `source_link_id`);

ALTER TABLE `hrms_db`.`hrms_talent_job_source_clicks` ADD INDEX `idx_hrms_talent_source_click_job` (`brand_id`, `job_id`);

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` DROP INDEX `uq_hrms_talent_job_channel`;

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` DROP INDEX `idx_hrms_talent_job_source_job`;

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` DROP INDEX `idx_hrms_talent_job_source_form`;

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_talent_job_source_links` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` ADD UNIQUE INDEX `uq_hrms_talent_job_channel` (`brand_id`, `job_id`, `source_channel`);

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` ADD INDEX `idx_hrms_talent_job_source_job` (`brand_id`, `job_id`);

ALTER TABLE `hrms_db`.`hrms_talent_job_source_links` ADD INDEX `idx_hrms_talent_job_source_form` (`brand_id`, `form_link_id`);

ALTER TABLE `hrms_db`.`hrms_user_permission_overrides` DROP INDEX `uq_hrms_user_permission_override_branch`;

ALTER TABLE `hrms_db`.`hrms_user_permission_overrides` DROP INDEX `idx_hrms_user_permission_brand_user`;

ALTER TABLE `hrms_db`.`hrms_user_permission_overrides` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_user_permission_overrides` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_user_permission_overrides` ADD UNIQUE INDEX `uq_hrms_user_permission_override_branch` (`brand_id`, `user_id`, `permission_id`, `factor_branch_id`);

ALTER TABLE `hrms_db`.`hrms_user_permission_overrides` ADD INDEX `idx_hrms_user_permission_brand_user` (`brand_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP INDEX `uq_hrms_user_roles_scope`;

ALTER TABLE `hrms_db`.`hrms_user_roles` DROP INDEX `idx_hrms_user_roles_brand_id`;

ALTER TABLE `hrms_db`.`hrms_user_roles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_user_roles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_user_roles` ADD UNIQUE INDEX `uq_hrms_user_roles_scope` (`brand_id`, `branch_id`, `user_id`, `role_id`);

ALTER TABLE `hrms_db`.`hrms_user_roles` ADD INDEX `idx_hrms_user_roles_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_user_settings` DROP INDEX `idx_hrms_user_settings_brand_id`;

ALTER TABLE `hrms_db`.`hrms_user_settings` DROP INDEX `idx_hrms_user_settings_brand_user`;

ALTER TABLE `hrms_db`.`hrms_user_settings` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_user_settings` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_user_settings` ADD INDEX `idx_hrms_user_settings_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_user_settings` ADD INDEX `idx_hrms_user_settings_brand_user` (`brand_id`, `user_id`);

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP INDEX `uq_hrms_user_shift_current`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` DROP INDEX `idx_hrms_user_shift_brand_id`;

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_user_shift_assignments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` ADD UNIQUE INDEX `uq_hrms_user_shift_current` (`brand_id`, `user_id`, `is_current`);

ALTER TABLE `hrms_db`.`hrms_user_shift_assignments` ADD INDEX `idx_hrms_user_shift_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_users` DROP INDEX `uq_hrms_users_brand_employee_code`;

ALTER TABLE `hrms_db`.`hrms_users` DROP INDEX `uq_hrms_users_brand_biometric_code`;

ALTER TABLE `hrms_db`.`hrms_users` DROP INDEX `idx_hrms_users_brand_id`;

ALTER TABLE `hrms_db`.`hrms_users` DROP INDEX `idx_hrms_users_factor_user`;

ALTER TABLE `hrms_db`.`hrms_users` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_users` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_users` ADD UNIQUE INDEX `uq_hrms_users_brand_employee_code` (`brand_id`, `employee_code`);

ALTER TABLE `hrms_db`.`hrms_users` ADD UNIQUE INDEX `uq_hrms_users_brand_biometric_code` (`brand_id`, `biometric_code`);

ALTER TABLE `hrms_db`.`hrms_users` ADD INDEX `idx_hrms_users_brand_id` (`brand_id`);

ALTER TABLE `hrms_db`.`hrms_users` ADD INDEX `idx_hrms_users_factor_user` (`brand_id`, `factor_user_id`);

ALTER TABLE `hrms_db`.`hrms_work_progress_snapshots` DROP INDEX `uq_wh_progress_brand_user_period`;

ALTER TABLE `hrms_db`.`hrms_work_progress_snapshots` DROP INDEX `idx_wh_progress_brand_period`;

ALTER TABLE `hrms_db`.`hrms_work_progress_snapshots` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_work_progress_snapshots` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_work_progress_snapshots` ADD UNIQUE INDEX `uq_wh_progress_brand_user_period` (`brand_id`, `user_id`, `period_key`);

ALTER TABLE `hrms_db`.`hrms_work_progress_snapshots` ADD INDEX `idx_wh_progress_brand_period` (`brand_id`, `period_key`);

ALTER TABLE `hrms_db`.`hrms_work_sync_logs` DROP INDEX `idx_wh_sync_brand_date`;

ALTER TABLE `hrms_db`.`hrms_work_sync_logs` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_work_sync_logs` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_work_sync_logs` ADD INDEX `idx_wh_sync_brand_date` (`brand_id`, `created_at`);

ALTER TABLE `hrms_db`.`hrms_work_transition_queue` DROP INDEX `idx_wh_queue_brand_status`;

ALTER TABLE `hrms_db`.`hrms_work_transition_queue` DROP INDEX `idx_wh_queue_due`;

ALTER TABLE `hrms_db`.`hrms_work_transition_queue` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_work_transition_queue` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_work_transition_queue` ADD INDEX `idx_wh_queue_brand_status` (`brand_id`, `status`, `transition_type`);

ALTER TABLE `hrms_db`.`hrms_work_transition_queue` ADD INDEX `idx_wh_queue_due` (`brand_id`, `due_date`, `status`);

ALTER TABLE `hrms_db`.`hrms_workforce_authority` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_workforce_authority` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` DROP INDEX `uq_hrms_wf_exc_brand_emp_type`;

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` DROP INDEX `idx_hrms_wf_exc_brand`;

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`hrms_workforce_exceptions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` ADD UNIQUE INDEX `uq_hrms_wf_exc_brand_emp_type` (`brand_id`, `employee_id`, `exception_type`);

ALTER TABLE `hrms_db`.`hrms_workforce_exceptions` ADD INDEX `idx_hrms_wf_exc_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`msg_conversation_members` DROP INDEX `idx_msg_member_brand`;

ALTER TABLE `hrms_db`.`msg_conversation_members` DROP INDEX `idx_msg_member_pinned`;

ALTER TABLE `hrms_db`.`msg_conversation_members` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_conversation_members` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_conversation_members` ADD INDEX `idx_msg_member_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`msg_conversation_members` ADD INDEX `idx_msg_member_pinned` (`brand_id`, `factor_user_id`, `is_pinned`);

ALTER TABLE `hrms_db`.`msg_conversations` DROP INDEX `uq_msg_direct_key`;

ALTER TABLE `hrms_db`.`msg_conversations` DROP INDEX `idx_msg_conversations_brand`;

ALTER TABLE `hrms_db`.`msg_conversations` DROP INDEX `idx_msg_conversations_last`;

ALTER TABLE `hrms_db`.`msg_conversations` DROP INDEX `idx_msg_conversations_context`;

ALTER TABLE `hrms_db`.`msg_conversations` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_conversations` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_conversations` ADD UNIQUE INDEX `uq_msg_direct_key` (`brand_id`, `direct_key`);

ALTER TABLE `hrms_db`.`msg_conversations` ADD INDEX `idx_msg_conversations_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`msg_conversations` ADD INDEX `idx_msg_conversations_last` (`brand_id`, `last_message_at`);

ALTER TABLE `hrms_db`.`msg_conversations` ADD INDEX `idx_msg_conversations_context` (`brand_id`, `source_module`, `context_type`, `context_id`);

ALTER TABLE `hrms_db`.`msg_directory_profiles` DROP INDEX `uq_msg_directory_brand_factor`;

ALTER TABLE `hrms_db`.`msg_directory_profiles` DROP INDEX `idx_msg_directory_brand_status`;

ALTER TABLE `hrms_db`.`msg_directory_profiles` DROP INDEX `idx_msg_directory_name`;

ALTER TABLE `hrms_db`.`msg_directory_profiles` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_directory_profiles` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_directory_profiles` ADD UNIQUE INDEX `uq_msg_directory_brand_factor` (`brand_id`, `factor_user_id`);

ALTER TABLE `hrms_db`.`msg_directory_profiles` ADD INDEX `idx_msg_directory_brand_status` (`brand_id`, `status`, `can_message`);

ALTER TABLE `hrms_db`.`msg_directory_profiles` ADD INDEX `idx_msg_directory_name` (`brand_id`, `display_name`);

ALTER TABLE `hrms_db`.`msg_message_attachments` DROP INDEX `idx_msg_attach_brand`;

ALTER TABLE `hrms_db`.`msg_message_attachments` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_message_attachments` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_message_attachments` ADD INDEX `idx_msg_attach_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`msg_message_reactions` DROP INDEX `idx_msg_reaction_brand`;

ALTER TABLE `hrms_db`.`msg_message_reactions` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_message_reactions` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_message_reactions` ADD INDEX `idx_msg_reaction_brand` (`brand_id`);

ALTER TABLE `hrms_db`.`msg_messages` DROP INDEX `idx_msg_messages_brand`;

ALTER TABLE `hrms_db`.`msg_messages` MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

UPDATE `hrms_db`.`msg_messages` SET brand_id='BR26W3Z5V8AD' WHERE brand_id='203';

ALTER TABLE `hrms_db`.`msg_messages` ADD INDEX `idx_msg_messages_brand` (`brand_id`);

DROP TABLE `hrms_db`.hrms_branches;

DROP TABLE `hrms_db`.hrms_erp_brand_links;

DROP TABLE `hrms_db`.hrms_brands;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `hrms_db`.`hrms_v_attendance_corrections` AS select `ac`.`id` AS `id`,`ac`.`brand_id` AS `brand_id`,`ac`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`ac`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`u`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`u`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`ac`.`daily_attendance_id` AS `daily_attendance_id`,`ac`.`attendance_date` AS `attendance_date`,`ac`.`correction_type` AS `correction_type`,`ac`.`before_check_in_at` AS `before_check_in_at`,`ac`.`before_check_out_at` AS `before_check_out_at`,`ac`.`before_status` AS `before_status`,`ac`.`before_shift_id` AS `before_shift_id`,`bs`.`shift_name` AS `before_shift_name`,`ac`.`after_check_in_at` AS `after_check_in_at`,`ac`.`after_check_out_at` AS `after_check_out_at`,`ac`.`after_status` AS `after_status`,`ac`.`after_shift_id` AS `after_shift_id`,`afs`.`shift_name` AS `after_shift_name`,`ac`.`reason` AS `reason`,`ac`.`employee_note` AS `employee_note`,`ac`.`admin_note` AS `admin_note`,`ac`.`status` AS `status`,`ac`.`requested_by_user_id` AS `requested_by_user_id`,`req`.`display_name` AS `requested_by_name`,`ac`.`reviewed_by_user_id` AS `reviewed_by_user_id`,`rev`.`display_name` AS `reviewed_by_name`,`ac`.`reviewed_at` AS `reviewed_at`,`ac`.`created_at` AS `created_at`,`ac`.`updated_at` AS `updated_at` from ((((((((`hrms_db`.`hrms_attendance_corrections` `ac` join `hrms_db`.`hrms_users` `u` on((`u`.`id` = `ac`.`user_id`))) left join `factor_db2`.`branches` `b` on((`b`.`id` = `ac`.`branch_id`))) left join `hrms_db`.`hrms_departments` `d` on((`d`.`id` = `u`.`department_id`))) left join `hrms_db`.`hrms_designations` `des` on((`des`.`id` = `u`.`designation_id`))) left join `hrms_db`.`hrms_shifts` `bs` on((`bs`.`id` = `ac`.`before_shift_id`))) left join `hrms_db`.`hrms_shifts` `afs` on((`afs`.`id` = `ac`.`after_shift_id`))) left join `hrms_db`.`hrms_users` `req` on((`req`.`id` = `ac`.`requested_by_user_id`))) left join `hrms_db`.`hrms_users` `rev` on((`rev`.`id` = `ac`.`reviewed_by_user_id`)));

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `hrms_db`.`hrms_v_daily_attendance` AS select `da`.`id` AS `id`,`da`.`brand_id` AS `brand_id`,`da`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`da`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`biometric_code` AS `biometric_code`,`u`.`display_name` AS `display_name`,`u`.`work_email` AS `work_email`,`u`.`mobile` AS `mobile`,`da`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`da`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`da`.`shift_id` AS `shift_id`,`s`.`shift_name` AS `shift_name`,`s`.`shift_code` AS `shift_code`,`da`.`attendance_location_id` AS `attendance_location_id`,`al`.`location_name` AS `location_name`,`da`.`attendance_date` AS `attendance_date`,`da`.`scheduled_start_time` AS `scheduled_start_time`,`da`.`scheduled_end_time` AS `scheduled_end_time`,`da`.`check_in_at` AS `check_in_at`,`da`.`check_out_at` AS `check_out_at`,(cast(time_format(`da`.`check_in_at`,'%h:%i %p') as char charset utf8mb4) collate utf8mb4_unicode_ci) AS `check_in_display`,(cast(time_format(`da`.`check_out_at`,'%h:%i %p') as char charset utf8mb4) collate utf8mb4_unicode_ci) AS `check_out_display`,`da`.`work_minutes` AS `work_minutes`,`da`.`late_minutes` AS `late_minutes`,`da`.`early_leave_minutes` AS `early_leave_minutes`,`da`.`overtime_minutes` AS `overtime_minutes`,`da`.`status` AS `status`,`da`.`approval_status` AS `approval_status`,`da`.`source` AS `source`,`da`.`is_manual` AS `is_manual`,`da`.`is_correction_applied` AS `is_correction_applied`,`da`.`manual_reason` AS `manual_reason`,`da`.`notes` AS `notes`,`da`.`created_at` AS `created_at`,`da`.`updated_at` AS `updated_at` from ((((((`hrms_db`.`hrms_daily_attendance` `da` join `hrms_db`.`hrms_users` `u` on((`u`.`id` = `da`.`user_id`))) left join `factor_db2`.`branches` `b` on((`b`.`id` = `da`.`branch_id`))) left join `hrms_db`.`hrms_departments` `d` on((`d`.`id` = `da`.`department_id`))) left join `hrms_db`.`hrms_designations` `des` on((`des`.`id` = `da`.`designation_id`))) left join `hrms_db`.`hrms_shifts` `s` on((`s`.`id` = `da`.`shift_id`))) left join `hrms_db`.`hrms_attendance_locations` `al` on((`al`.`id` = `da`.`attendance_location_id`)));

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `hrms_db`.`hrms_v_manual_attendance_items` AS select `mai`.`id` AS `id`,`mai`.`batch_id` AS `batch_id`,`mab`.`batch_code` AS `batch_code`,`mab`.`entry_mode` AS `entry_mode`,`mab`.`status` AS `batch_status`,`mai`.`brand_id` AS `brand_id`,`mai`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`mai`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`u`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`u`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`mai`.`attendance_date` AS `attendance_date`,`mai`.`shift_id` AS `shift_id`,`s`.`shift_name` AS `shift_name`,`mai`.`attendance_status` AS `attendance_status`,`mai`.`check_in_at` AS `check_in_at`,`mai`.`check_out_at` AS `check_out_at`,`mai`.`reason` AS `reason`,`mai`.`import_row_number` AS `import_row_number`,`mai`.`validation_status` AS `validation_status`,`mai`.`validation_message` AS `validation_message`,`mai`.`daily_attendance_id` AS `daily_attendance_id`,`mai`.`created_by_user_id` AS `created_by_user_id`,`cb`.`display_name` AS `created_by_name`,`mai`.`applied_at` AS `applied_at`,`mai`.`created_at` AS `created_at` from (((((((`hrms_db`.`hrms_manual_attendance_items` `mai` join `hrms_db`.`hrms_manual_attendance_batches` `mab` on((`mab`.`id` = `mai`.`batch_id`))) left join `hrms_db`.`hrms_users` `u` on((`u`.`id` = `mai`.`user_id`))) left join `factor_db2`.`branches` `b` on((`b`.`id` = `mai`.`branch_id`))) left join `hrms_db`.`hrms_departments` `d` on((`d`.`id` = `u`.`department_id`))) left join `hrms_db`.`hrms_designations` `des` on((`des`.`id` = `u`.`designation_id`))) left join `hrms_db`.`hrms_shifts` `s` on((`s`.`id` = `mai`.`shift_id`))) left join `hrms_db`.`hrms_users` `cb` on((`cb`.`id` = `mai`.`created_by_user_id`)));

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `hrms_db`.`hrms_v_monthly_attendance_summaries` AS select `mas`.`id` AS `id`,`mas`.`brand_id` AS `brand_id`,`mas`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`mas`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`mas`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`mas`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`mas`.`attendance_month` AS `attendance_month`,`mas`.`calendar_days` AS `calendar_days`,`mas`.`working_days` AS `working_days`,`mas`.`present_days` AS `present_days`,`mas`.`late_days` AS `late_days`,`mas`.`absent_days` AS `absent_days`,`mas`.`leave_days` AS `leave_days`,`mas`.`week_off_days` AS `week_off_days`,`mas`.`holiday_days` AS `holiday_days`,`mas`.`half_days` AS `half_days`,`mas`.`payable_days` AS `payable_days`,`mas`.`total_work_minutes` AS `total_work_minutes`,`mas`.`total_late_minutes` AS `total_late_minutes`,`mas`.`total_overtime_minutes` AS `total_overtime_minutes`,`mas`.`attendance_percentage` AS `attendance_percentage`,`mas`.`status` AS `status`,`mas`.`calculated_by_user_id` AS `calculated_by_user_id`,`calc`.`display_name` AS `calculated_by_name`,`mas`.`calculated_at` AS `calculated_at`,`mas`.`locked_by_user_id` AS `locked_by_user_id`,`locku`.`display_name` AS `locked_by_name`,`mas`.`locked_at` AS `locked_at`,`mas`.`created_at` AS `created_at`,`mas`.`updated_at` AS `updated_at` from ((((((`hrms_db`.`hrms_monthly_attendance_summaries` `mas` join `hrms_db`.`hrms_users` `u` on((`u`.`id` = `mas`.`user_id`))) left join `factor_db2`.`branches` `b` on((`b`.`id` = `mas`.`branch_id`))) left join `hrms_db`.`hrms_departments` `d` on((`d`.`id` = `mas`.`department_id`))) left join `hrms_db`.`hrms_designations` `des` on((`des`.`id` = `mas`.`designation_id`))) left join `hrms_db`.`hrms_users` `calc` on((`calc`.`id` = `mas`.`calculated_by_user_id`))) left join `hrms_db`.`hrms_users` `locku` on((`locku`.`id` = `mas`.`locked_by_user_id`)));

DELETE FROM `erp_db`.`erp_audit_logs` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_brand_members` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_brand_ownership_history` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_document_links` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_documents` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_financial_periods` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_fiscal_years` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_module_document_refs` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_module_events` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_module_integration_requests` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_module_tenant_links` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_notifications` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_numbering_sequences` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_payroll_payment_batches` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_payroll_payment_line_events` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_payroll_payment_lines` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_approvals` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_attachments` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_comments` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_documents` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_events` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_items` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_request_module_links` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_requests` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_roles` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_settings` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_user_settings` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_workflow_definitions` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`erp_workflow_instances` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`hrms_onboarding_document_requirements` WHERE brand_id IN (204,205);

DELETE FROM `erp_db`.`hrms_payroll_finance_exports` WHERE brand_id IN (204,205);

DELETE FROM `factor_db2`.branches WHERE id='BH26HCTTGVD9';

DELETE FROM `factor_db2`.branches WHERE id='BH26P69MFU8F';

DELETE FROM `factor_db2`.branches WHERE id='BH26T7XE7Z2F';

DELETE FROM `factor_db2`.branches WHERE id='BH26S39BAKRY';

DELETE FROM `factor_db2`.branches WHERE id='BH268L9CARPF';

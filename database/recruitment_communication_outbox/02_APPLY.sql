-- Additive Recruitment-only migration. Run 01_PRECHECK.sql first.
USE hrms_db;

ALTER TABLE hrms_recruitment_communication_templates
  ADD COLUMN version_no INT UNSIGNED NOT NULL DEFAULT 1 AFTER is_default,
  ADD COLUMN candidate_email_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER version_no,
  ADD COLUMN panel_email_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER candidate_email_enabled,
  ADD COLUMN recruiter_email_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER panel_email_enabled,
  ADD COLUMN send_immediately TINYINT(1) NOT NULL DEFAULT 1 AFTER recruiter_email_enabled,
  ADD COLUMN delay_minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER send_immediately,
  ADD COLUMN stage_filter_json TEXT NULL AFTER delay_minutes,
  ADD COLUMN job_filter_json TEXT NULL AFTER stage_filter_json,
  ADD COLUMN branch_filter_json TEXT NULL AFTER job_filter_json,
  ADD COLUMN employment_type_filter_json TEXT NULL AFTER branch_filter_json,
  ADD COLUMN cc_rules_json TEXT NULL AFTER employment_type_filter_json,
  ADD COLUMN bcc_rules_json TEXT NULL AFTER cc_rules_json,
  ADD COLUMN max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER bcc_rules_json,
  ADD COLUMN retry_delay_minutes INT UNSIGNED NOT NULL DEFAULT 15 AFTER max_attempts,
  ADD COLUMN internal_only TINYINT(1) NOT NULL DEFAULT 0 AFTER retry_delay_minutes,
  ADD COLUMN candidate_visible TINYINT(1) NOT NULL DEFAULT 1 AFTER internal_only,
  ADD KEY idx_hrms_recruitment_comm_dispatch (brand_id, event_key, status, is_default, version_no);

CREATE TABLE hrms_recruitment_communication_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  event_type VARCHAR(100) NOT NULL,
  entity_type VARCHAR(40) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  application_id BIGINT UNSIGNED NULL,
  candidate_id BIGINT UNSIGNED NULL,
  event_version VARCHAR(190) NOT NULL,
  recipient_type ENUM('candidate','panelist','recruiter','custom','system') NOT NULL DEFAULT 'candidate',
  recipient_email VARCHAR(180) NULL,
  cc_json TEXT NULL,
  bcc_json TEXT NULL,
  template_id BIGINT UNSIGNED NULL,
  template_version INT UNSIGNED NOT NULL DEFAULT 1,
  template_name_snapshot VARCHAR(180) NULL,
  subject_snapshot VARCHAR(240) NULL,
  body_html_snapshot MEDIUMTEXT NULL,
  event_payload_json MEDIUMTEXT NULL,
  idempotency_key CHAR(64) NOT NULL,
  status ENUM('pending','sending','sent','failed','retrying','skipped','suppressed','disabled','cancelled') NOT NULL DEFAULT 'pending',
  scheduled_at DATETIME NOT NULL,
  attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  retry_delay_minutes INT UNSIGNED NOT NULL DEFAULT 15,
  next_attempt_at DATETIME NULL,
  last_attempt_at DATETIME NULL,
  sent_at DATETIME NULL,
  failure_reason VARCHAR(600) NULL,
  provider_response MEDIUMTEXT NULL,
  resend_of_id BIGINT UNSIGNED NULL,
  is_manual TINYINT(1) NOT NULL DEFAULT 0,
  created_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_recruitment_outbox_idempotency (brand_id, idempotency_key),
  KEY idx_hrms_recruitment_outbox_worker (status, scheduled_at, next_attempt_at),
  KEY idx_hrms_recruitment_outbox_entity (brand_id, entity_type, entity_id, created_at),
  KEY idx_hrms_recruitment_outbox_application (brand_id, application_id, created_at),
  KEY idx_hrms_recruitment_outbox_resend (brand_id, resend_of_id),
  CONSTRAINT fk_hrms_recruitment_outbox_brand FOREIGN KEY (brand_id) REFERENCES hrms_brands(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE hrms_recruitment_communication_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  brand_id BIGINT UNSIGNED NOT NULL,
  outbox_id BIGINT UNSIGNED NOT NULL,
  attempt_no TINYINT UNSIGNED NOT NULL,
  status ENUM('sending','sent','failed') NOT NULL,
  provider_response MEDIUMTEXT NULL,
  failure_reason VARCHAR(600) NULL,
  started_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hrms_recruitment_attempt (outbox_id, attempt_no),
  KEY idx_hrms_recruitment_attempt_brand (brand_id, created_at),
  CONSTRAINT fk_hrms_recruitment_attempt_outbox FOREIGN KEY (outbox_id) REFERENCES hrms_recruitment_communication_outbox(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_hrms_recruitment_attempt_brand FOREIGN KEY (brand_id) REFERENCES hrms_brands(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed one brand-scoped Setup authority row per supported event. Existing rows win.
INSERT INTO hrms_recruitment_communication_templates
  (brand_id,template_name,event_key,subject,body_html,status,is_default,version_no,
   candidate_email_enabled,panel_email_enabled,recruiter_email_enabled,send_immediately,delay_minutes,
   max_attempts,retry_delay_minutes,internal_only,candidate_visible,created_at,updated_at)
SELECT b.id, e.template_name, e.event_key, e.subject, e.body_html, e.status, 1, 1,
       e.candidate_enabled,e.panel_enabled,e.recruiter_enabled,e.send_immediately,e.delay_minutes,
       e.max_attempts,e.retry_delay_minutes,e.internal_only,e.candidate_visible,NOW(),NOW()
FROM hrms_brands b
CROSS JOIN (
  SELECT 'Application received' template_name,'application_received' event_key,'Application received - {{job_title}}' subject,'<p>Dear {{candidate_name}},</p><p>We received your application for <strong>{{job_title}}</strong>.</p><p>Regards,<br>{{company_name}}</p>' body_html,'active' status,1 candidate_enabled,0 panel_enabled,0 recruiter_enabled,1 send_immediately,0 delay_minutes,3 max_attempts,15 retry_delay_minutes,0 internal_only,1 candidate_visible
  UNION ALL SELECT 'Application stage changed','application_stage_changed','Application workflow update - {{job_title}}','<p>{{candidate_name}} moved from {{previous_stage}} to {{application_stage}} for {{job_title}}.</p>','active',0,0,1,1,0,3,15,1,0
  UNION ALL SELECT 'Shortlisted','shortlisted','You have been shortlisted - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Your application for <strong>{{job_title}}</strong> has been shortlisted.</p>','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Screening requested','screening_requested','Next screening step - {{job_title}}','<p>Dear {{candidate_name}},</p><p>We would like to continue with a screening step for {{job_title}}.</p>','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Interview scheduled','interview_scheduled','Interview scheduled - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Your {{round_name}} is scheduled for {{interview_date}} at {{interview_time}} ({{interview_timezone}}).</p><p>Mode: {{interview_mode}}<br>Location/link: {{interview_location}}</p>','active',1,1,0,1,0,3,15,0,1
  UNION ALL SELECT 'Interview rescheduled','interview_rescheduled','Interview rescheduled - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Your {{round_name}} has changed from {{previous_interview_schedule}} to {{interview_date}} at {{interview_time}} ({{interview_timezone}}).</p><p>{{interview_location}}</p>','active',1,1,0,1,0,3,15,0,1
  UNION ALL SELECT 'Interview cancelled','interview_cancelled','Interview cancelled - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Your {{round_name}} has been cancelled.</p><p>{{cancel_reason}}</p>','active',1,1,0,1,0,3,15,0,1
  UNION ALL SELECT 'Interview reminder','interview_reminder','Interview reminder - {{job_title}}','<p>Dear {{candidate_name}},</p><p>This is a reminder for your {{round_name}} on {{interview_date}} at {{interview_time}} ({{interview_timezone}}).</p><p>{{interview_location}}</p>','active',1,1,0,0,0,3,15,0,1
  UNION ALL SELECT 'Selected','selected','Selection update - {{job_title}}','<p>Dear {{candidate_name}},</p><p>We are pleased to confirm your selection for {{job_title}}. Formal offer details will follow through the governed offer workflow.</p>','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Rejected','rejected','Application update - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Thank you for your interest in {{job_title}}. We will not be progressing this application further.</p>','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Offer approved','offer_approved','Offer approved - {{candidate_name}}','<p>The governed offer for {{candidate_name}} / {{job_title}} has been approved.</p>','active',0,0,1,1,0,3,15,1,0
  UNION ALL SELECT 'Offer sent','offer_sent','Your offer - {{job_title}}','{{offer_letter}}<p><a href="{{offer_link}}">Review and respond to your offer</a></p>','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Offer expiring','offer_expiring','Offer expiry reminder - {{job_title}}','<p>Dear {{candidate_name}},</p><p>Your offer for {{job_title}} expires soon. <a href="{{offer_link}}">Review the offer</a>.</p>','inactive',1,0,0,0,0,3,30,0,1
  UNION ALL SELECT 'Offer accepted','offer_accepted','Offer accepted - {{candidate_name}}','<p>{{candidate_name}} accepted the offer for {{job_title}}.</p>','active',0,0,1,1,0,3,15,1,0
  UNION ALL SELECT 'Offer declined','offer_declined','Offer declined - {{candidate_name}}','<p>{{candidate_name}} declined the offer for {{job_title}}.</p>','active',0,0,1,1,0,3,15,1,0
  UNION ALL SELECT 'Onboarding started','onboarding_started','Welcome to onboarding - {{company_name}}','<p>Dear {{candidate_name}},</p><p>Your onboarding for {{job_title}} has started. Joining date: {{joining_date}}.</p>{{onboarding_link}}','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Document request','document_request','Onboarding documents requested','<p>Dear {{candidate_name}},</p><p>Please provide the requested onboarding documents.</p>{{onboarding_link}}','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Acknowledgement request','acknowledgement_request','Acknowledgement required - {{acknowledgement_name}}','<p>Dear {{candidate_name}},</p><p>Please review and acknowledge {{acknowledgement_name}}.</p>{{acknowledgement_link}}','active',1,0,0,1,0,3,15,0,1
  UNION ALL SELECT 'Joining reminder','joining_reminder','Joining reminder - {{joining_date}}','<p>Dear {{candidate_name}},</p><p>This is a reminder for your joining date: {{joining_date}}.</p>','inactive',1,0,0,0,0,3,30,0,1
  UNION ALL SELECT 'Employee created','employee_created','Recruitment handoff complete - {{candidate_name}}','<p>{{candidate_name}} has been created as employee {{employee_code}} from the governed Recruitment handoff.</p>','active',0,0,1,1,0,3,15,1,0
) e
WHERE b.status = 'active'
  AND NOT EXISTS (
    SELECT 1 FROM hrms_recruitment_communication_templates x
    WHERE x.brand_id = b.id AND x.event_key = e.event_key AND x.status <> 'archived'
  );

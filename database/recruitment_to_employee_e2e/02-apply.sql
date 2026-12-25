USE `hrms_db`;
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;

DELIMITER $$
DROP PROCEDURE IF EXISTS `recruit_e2e_add_column`$$
CREATE PROCEDURE `recruit_e2e_add_column`(
  IN p_table VARCHAR(128), IN p_column VARCHAR(128), IN p_definition TEXT
)
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_table AND COLUMN_NAME = p_column
  ) THEN
    SET @recruit_e2e_ddl = CONCAT('ALTER TABLE `', REPLACE(p_table,'`','``'), '` ADD COLUMN `', REPLACE(p_column,'`','``'), '` ', p_definition);
    PREPARE recruit_e2e_stmt FROM @recruit_e2e_ddl;
    EXECUTE recruit_e2e_stmt;
    DEALLOCATE PREPARE recruit_e2e_stmt;
  END IF;
END$$
DELIMITER ;

CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','description','varchar(600) NULL AFTER `template_type`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','is_default','tinyint(1) NOT NULL DEFAULT 0 AFTER `status`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','is_required','tinyint(1) NOT NULL DEFAULT 0 AFTER `is_default`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','blocks_conversion','tinyint(1) NOT NULL DEFAULT 0 AFTER `is_required`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','signature_mode','varchar(40) NOT NULL DEFAULT ''witnessed_acceptance'' AFTER `blocks_conversion`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','applicable_employment_types_json','text NULL AFTER `signature_mode`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','applicable_branch_ids_json','text NULL AFTER `applicable_employment_types_json`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','version_no','int unsigned NOT NULL DEFAULT 1 AFTER `applicable_branch_ids_json`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','effective_from','date NULL AFTER `version_no`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','created_by_user_id','bigint unsigned NULL AFTER `sort_order`');
CALL `recruit_e2e_add_column`('hrms_onboarding_ack_templates','updated_by_user_id','bigint unsigned NULL AFTER `created_by_user_id`');

CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','template_version_no','int unsigned NOT NULL DEFAULT 1 AFTER `template_id`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','merge_values_json','mediumtext NULL AFTER `body_html`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','snapshot_schema_version','tinyint unsigned NOT NULL DEFAULT 1 AFTER `snapshot_hash`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signature_mode','varchar(40) NOT NULL DEFAULT ''witnessed_acceptance'' AFTER `blocks_conversion`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signature_method','varchar(40) NULL AFTER `signature_mode`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','evidence_hash','char(64) NULL AFTER `signature_method`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','accepted_recorded_by_user_id','bigint unsigned NULL AFTER `accepted_ip`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','accepted_user_agent','varchar(500) NULL AFTER `accepted_recorded_by_user_id`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_file_original_name','varchar(255) NULL AFTER `signed_file_path`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_file_mime_type','varchar(120) NULL AFTER `signed_file_original_name`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_file_size_bytes','bigint unsigned NULL AFTER `signed_file_mime_type`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_file_sha256','char(64) NULL AFTER `signed_file_size_bytes`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_uploaded_by_user_id','bigint unsigned NULL AFTER `signed_file_sha256`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','signed_uploaded_at','datetime NULL AFTER `signed_uploaded_by_user_id`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','candidate_token_hash','char(64) NULL AFTER `evidence_hash`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','candidate_token_expires_at','datetime NULL AFTER `candidate_token_hash`');
CALL `recruit_e2e_add_column`('hrms_onboarding_acknowledgements','candidate_token_used_at','datetime NULL AFTER `candidate_token_expires_at`');

DROP PROCEDURE IF EXISTS `recruit_e2e_add_column`;

UPDATE `hrms_onboarding_ack_templates`
SET signature_mode = CASE
  WHEN signature_mode = 'electronic_acceptance' THEN 'witnessed_acceptance'
  WHEN signature_mode = 'electronic_or_upload' THEN 'witnessed_or_upload'
  ELSE signature_mode
END
WHERE signature_mode IN ('electronic_acceptance','electronic_or_upload');

INSERT INTO `hrms_onboarding_ack_templates`
(`brand_id`,`template_key`,`template_name`,`template_type`,`description`,`subject`,`body_html`,`status`,`is_default`,`is_required`,`blocks_conversion`,`signature_mode`,`applicable_employment_types_json`,`applicable_branch_ids_json`,`version_no`,`effective_from`,`sort_order`,`created_at`,`updated_at`)
VALUES
(0,'starter_code_of_conduct','Employee Handbook and Code of Conduct Acknowledgement','code_of_conduct','Customizable HR starter template. Confirms receipt and agreement to follow company policies and conduct standards; subject to company and legal review.','Employee Handbook and Code of Conduct Acknowledgement','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Employee Handbook and Code of Conduct Acknowledgement</h2><p>I, {{candidate_name}}, confirm that I have received or been given access to the employee handbook, code of conduct, workplace standards and related policies of {{company_name}} for my role as {{job_title}} in {{department_name}}.</p><p>I understand that I am responsible for reviewing and complying with the current approved policies and for asking Human Resources about anything I do not understand.</p><p>Joining date: {{joining_date}}<br>Recorded: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),10,NOW(),NOW()),
(0,'starter_confidentiality_nda','Confidentiality and Non-Disclosure Acknowledgement','confidentiality','Customizable HR starter template covering confidential company, customer, employee, vendor, technical and commercial information; subject to company and legal review.','Confidentiality and Non-Disclosure Acknowledgement','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Confidentiality and Non-Disclosure Acknowledgement</h2><p>I, {{candidate_name}}, acknowledge my responsibility to protect confidential information belonging to {{company_name}}, its customers, employees, vendors and business partners. I will use such information only for authorized work, apply approved safeguards and report suspected loss or disclosure promptly.</p><p>Role: {{job_title}}<br>Department: {{department_name}}<br>Date: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),20,NOW(),NOW()),
(0,'starter_information_security','Information Security and Acceptable Use Acknowledgement','it_access','Customizable HR starter template for systems, credentials, devices, email, internet use, data handling and security incidents; subject to company and legal review.','Information Security and Acceptable Use Acknowledgement','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Information Security and Acceptable Use</h2><p>I will use {{company_name}} systems, accounts, email, internet access, devices and data only for authorized purposes. I will protect passwords and multi-factor credentials, will not share access, and will promptly report security incidents or suspected unauthorized access.</p><p>Employee/candidate: {{candidate_name}}<br>Role: {{job_title}}<br>Date: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),30,NOW(),NOW()),
(0,'starter_data_privacy','Data Privacy and Personal-Data Consent','data_privacy','Customizable HR starter template acknowledging approved employment-data processing; subject to company and legal review.','Data Privacy and Personal-Data Consent','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Data Privacy and Personal-Data Consent</h2><p>I acknowledge that {{company_name}} may process employment-related personal data for recruitment, employment administration, payroll, attendance, benefits, compliance, safety, security and other legitimate company operations, in accordance with approved policies and applicable law.</p><p>Name: {{candidate_name}}<br>Date: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),40,NOW(),NOW()),
(0,'starter_background_verification','Background Verification Consent','background_verification','Customizable HR starter template authorizing approved identity, address, education and employment checks; subject to company and legal review.','Background Verification Consent','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Background Verification Consent</h2><p>I, {{candidate_name}}, authorize {{company_name}} and its approved service providers to verify the identity, address, education, employment and other information that I submitted, subject to approved company policy and applicable law.</p><p>Role: {{job_title}}<br>Date: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),50,NOW(),NOW()),
(0,'starter_intellectual_property','Intellectual Property and Work-Product Acknowledgement','intellectual_property','Conditional customizable HR starter template for work product and intellectual property; subject to company and legal review.','Intellectual Property and Work-Product Acknowledgement','<p><em>Conditional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Intellectual Property and Work Product</h2><p>I acknowledge that approved employment terms and applicable law govern work product, inventions, source code, designs, documents and other intellectual property created in connection with my duties for {{company_name}}.</p><p>Name: {{candidate_name}}<br>Role: {{job_title}}<br>Date: {{today}}</p>','active',0,0,0,'witnessed_acceptance','["full_time","part_time","contract","intern","consultant"]',NULL,1,CURDATE(),60,NOW(),NOW()),
(0,'starter_asset_responsibility','Asset and Equipment Responsibility Acknowledgement','asset_handover','Conditional customizable HR starter template for assigned assets and equipment; subject to company and legal review.','Asset and Equipment Responsibility Acknowledgement','<p><em>Conditional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Asset and Equipment Responsibility</h2><p>I accept responsibility for safeguarding, properly using and returning the company assets and access items assigned to me.</p>{{asset_list}}<p>Handover date: {{asset_acknowledgement_date}}<br>Name: {{candidate_name}}</p>','active',0,0,0,'signed_upload',NULL,NULL,1,CURDATE(),70,NOW(),NOW()),
(0,'starter_it_access','IT Access and Account Responsibility Acknowledgement','it_access','Conditional customizable HR starter template for accounts, MFA, permissions and revocation; subject to company and legal review.','IT Access and Account Responsibility Acknowledgement','<p><em>Conditional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>IT Access and Account Responsibility</h2><p>I will use only access granted to me, protect credentials and MFA factors, never share accounts, report suspected unauthorized access, and cooperate with access return or revocation requirements.</p><p>Name: {{candidate_name}}<br>Role: {{job_title}}<br>Date: {{today}}</p>','active',0,0,0,'portal_or_upload',NULL,NULL,1,CURDATE(),80,NOW(),NOW()),
(0,'starter_remote_work','Remote Work and Company Equipment Acknowledgement','remote_work','Conditional customizable HR starter template for approved remote-work arrangements; subject to company and legal review.','Remote Work and Company Equipment Acknowledgement','<p><em>Conditional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Remote Work and Company Equipment</h2><p>I will follow approved remote-work, information-security, health-and-safety and equipment-handling requirements for {{company_name}}. I will maintain a suitable work environment and protect company information and equipment outside company premises.</p><p>Name: {{candidate_name}}<br>Date: {{today}}</p>','active',0,0,0,'portal_or_upload',NULL,NULL,1,CURDATE(),90,NOW(),NOW()),
(0,'starter_joining_declaration','Joining Information Declaration','document_declaration','Customizable HR starter template confirming submitted identity, education, employment, banking, tax, address and emergency information; subject to company and legal review.','Joining Information Declaration','<p><em>Customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Joining Information Declaration</h2><p>I, {{candidate_name}}, confirm that the identity, education, employment, banking, tax, address, contact and emergency information submitted during recruitment and onboarding is complete and accurate to the best of my knowledge.</p><p>Joining date: {{joining_date}}<br>Date confirmed: {{today}}</p>','active',0,1,1,'witnessed_acceptance',NULL,NULL,1,CURDATE(),100,NOW(),NOW()),
(0,'starter_policy_statutory','Policy and Statutory Declaration','policy','Optional customizable HR starter template for company-specific and statutory declarations; subject to company and legal review.','Policy and Statutory Declaration','<p><em>Optional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Policy and Statutory Declaration</h2><p>I acknowledge the approved employment conditions and policies made available by {{company_name}} that apply to my role, location and employment type. Company-specific statutory wording should be reviewed before this template is activated as a requirement.</p><p>Name: {{candidate_name}}<br>Date: {{today}}</p>','active',0,0,0,'candidate_portal',NULL,NULL,1,CURDATE(),110,NOW(),NOW()),
(0,'starter_emergency_contact','Emergency Contact and Personal Details Confirmation','joining_confirmation','Optional customizable HR starter template confirming review of personal and emergency-contact details; subject to company and legal review.','Emergency Contact and Personal Details Confirmation','<p><em>Optional customizable HR starter template — subject to company and legal review; not legal advice.</em></p><h2>Emergency Contact and Personal Details Confirmation</h2><p>I confirm that I reviewed the personal and emergency-contact details captured for my onboarding and will notify Human Resources when those details change.</p><p>Name: {{candidate_name}}<br>Email: {{candidate_email}}<br>Mobile: {{candidate_mobile}}<br>Date: {{today}}</p>','active',0,0,0,'none',NULL,NULL,1,CURDATE(),120,NOW(),NOW())
ON DUPLICATE KEY UPDATE template_key = template_key;

-- Repair only the encoding damage produced when a Windows client decoded the
-- starter-template em dash as three question marks. HTML entities keep the
-- reviewed wording portable across command-line client encodings.
UPDATE `hrms_onboarding_ack_templates`
SET body_html = REPLACE(body_html, CONVERT(0x3F3F3F USING utf8mb4), '&mdash;'),
    updated_at = NOW()
WHERE brand_id = 0
  AND template_key LIKE 'starter\_%'
  AND body_html LIKE '%starter template ??? subject%';

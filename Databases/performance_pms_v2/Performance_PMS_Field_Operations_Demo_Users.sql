-- Prepare four existing Factor identities as a controlled Field Operations PMS demo group.
-- Audited against local factor_db2 / erp_db / hrms_db on 2026-09-29.
--
-- SAFETY: inert by default. This file never creates Factor users and never creates
-- KRA, KPI, evidence, review, reviewer score, outcome, recommendation or payroll data.
SET @PMS_FIELD_DEMO_ENABLE := 0;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- READ-ONLY PRECHECKS (always run)
-- ---------------------------------------------------------------------------
SELECT id,email,first_name,last_name,phone,status,deleted,disable_login,user_type,user_type_1
FROM factor_db2.users
WHERE LOWER(email) IN (
    'kittu777.radha@gmail.com',
    'mohitkumargupta81@gmail.com',
    'yalavarthisahithi25@gmail.com',
    'yramrao.elite@gmail.com'
)
ORDER BY id;

SELECT id,external_user_id,identity_source,email,display_name,user_type,status
FROM erp_db.erp_users
WHERE LOWER(email) IN (
    'kittu777.radha@gmail.com',
    'mohitkumargupta81@gmail.com',
    'yalavarthisahithi25@gmail.com',
    'yramrao.elite@gmail.com'
)
   OR external_user_id IN (240,303,304,305)
ORDER BY id;

SELECT id,brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,
       employee_code,display_name,work_email,user_type,can_login,status
FROM hrms_db.hrms_users
WHERE LOWER(work_email) IN (
    'kittu777.radha@gmail.com',
    'mohitkumargupta81@gmail.com',
    'yalavarthisahithi25@gmail.com',
    'yramrao.elite@gmail.com'
)
   OR factor_user_id IN (240,303,304,305)
ORDER BY id;

SELECT f.id AS framework_id,f.name,f.status,f.is_default,
       p.peer_strategy,p.peer_target,p.peer_minimum,p.exclude_manager,p.exclude_hod,
       p.hr_verification_required
FROM hrms_db.hrms_performance_frameworks f
LEFT JOIN hrms_db.hrms_performance_appraisal_reviewer_policies p
  ON p.brand_id=f.brand_id AND p.framework_id=f.id
WHERE f.brand_id=1 AND f.purpose='appraisal' AND f.status='active'
ORDER BY f.is_default DESC,f.id;

DROP PROCEDURE IF EXISTS hrms_db.pms_field_operations_demo_users;
DELIMITER $$
CREATE PROCEDURE hrms_db.pms_field_operations_demo_users()
main: BEGIN
    DECLARE v_brand_id BIGINT UNSIGNED DEFAULT 1;
    DECLARE v_branch_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_department_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_field_designation_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_hod_designation_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_admin_employee_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_admin_erp_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_hod_employee_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_employee_role_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_erp_employee_role_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_framework_id BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_count INT DEFAULT 0;

    IF COALESCE(@PMS_FIELD_DEMO_ENABLE,0) <> 1 THEN
        SELECT 'NOT EXECUTED' AS status,
               'Set @PMS_FIELD_DEMO_ENABLE := 1 only for the reviewed local demo execution.' AS message;
        LEAVE main;
    END IF;

    DROP TEMPORARY TABLE IF EXISTS tmp_pms_field_demo_identity;
    CREATE TEMPORARY TABLE tmp_pms_field_demo_identity (
        factor_user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        email VARCHAR(180) NOT NULL UNIQUE,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        display_name VARCHAR(180) NOT NULL,
        employee_code VARCHAR(50) NULL,
        is_hod TINYINT(1) NOT NULL DEFAULT 0
    ) ENGINE=MEMORY;

    INSERT INTO tmp_pms_field_demo_identity
        (factor_user_id,email,first_name,last_name,display_name,employee_code,is_hod)
    VALUES
        (240,'kittu777.radha@gmail.com','Levi','Ackerman','Levi Ackerman',NULL,1),
        (303,'yramrao.elite@gmail.com','Y Ram','Rao','Y Ram Rao','PMS-FO-0303',0),
        (304,'yalavarthisahithi25@gmail.com','Sahithi','Yalavarthi','Sahithi Yalavarthi','PMS-FO-0304',0),
        (305,'mohitkumargupta81@gmail.com','Mohit','Kumar Gupta','Mohit Kumar Gupta','PMS-FO-0305',0);

    SELECT COUNT(*) INTO v_count
    FROM factor_db2.users f
    INNER JOIN tmp_pms_field_demo_identity t
      ON t.factor_user_id=f.id AND t.email=LOWER(f.email)
    WHERE f.status='active' AND f.deleted=0 AND f.disable_login=0;
    IF v_count <> 4 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT='Stopped: all four exact Factor identities must exist and be login-active.';
    END IF;

    SELECT id INTO v_branch_id
    FROM hrms_db.hrms_branches
    WHERE brand_id=v_brand_id AND branch_code='MAIN' AND status='active'
    LIMIT 1;
    IF v_branch_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: active MAIN HRMS branch was not found.';
    END IF;

    SELECT id INTO v_department_id
    FROM hrms_db.hrms_departments
    WHERE brand_id=v_brand_id AND department_code='AF-CSOL-FO'
      AND department_name='Field Operations' AND status='active'
    LIMIT 1;
    IF v_department_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: canonical Field Operations department was not found.';
    END IF;

    SELECT u.id,u.external_user_id INTO v_admin_employee_id,v_admin_erp_id
    FROM hrms_db.hrms_users u
    INNER JOIN hrms_db.hrms_user_roles ur
      ON ur.brand_id=u.brand_id AND ur.user_id=u.id AND ur.status='active'
    INNER JOIN hrms_db.hrms_roles r ON r.id=ur.role_id AND r.role_key='admin'
    WHERE u.brand_id=v_brand_id AND u.factor_user_id=177
      AND LOWER(u.work_email)='prafulsshah@yahoo.com'
      AND u.status='active' AND u.can_login=1
    ORDER BY u.id
    LIMIT 1;
    IF v_admin_employee_id=0 OR v_admin_erp_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: authorized Admin HRMS employee could not be resolved.';
    END IF;

    SELECT id INTO v_field_designation_id
    FROM hrms_db.hrms_designations
    WHERE brand_id=v_brand_id AND department_id=v_department_id
      AND designation_code='AF-CSOL-FO-ASC' AND status='active'
    LIMIT 1;
    IF v_field_designation_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: existing Field Associate designation was not found.';
    END IF;

    SELECT id INTO v_employee_role_id
    FROM hrms_db.hrms_roles
    WHERE role_key='employee' AND status='active'
    ORDER BY id LIMIT 1;
    IF v_employee_role_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: HRMS employee role was not found.';
    END IF;

    SELECT id INTO v_erp_employee_role_id
    FROM erp_db.erp_roles
    WHERE module_key='hrms' AND role_key IN ('hrms_employee','employee') AND status='active'
      AND (brand_id=v_brand_id OR brand_id IS NULL)
    ORDER BY CASE WHEN brand_id=v_brand_id THEN 0 ELSE 1 END,id DESC
    LIMIT 1;
    IF v_erp_employee_role_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: ERP HRMS employee role was not found.';
    END IF;

    SELECT id INTO v_framework_id
    FROM hrms_db.hrms_performance_frameworks
    WHERE brand_id=v_brand_id AND purpose='appraisal' AND status='active'
    ORDER BY is_default DESC,id
    LIMIT 1;
    IF v_framework_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: active Appraisal framework was not found.';
    END IF;

    -- Fail closed on any pre-existing cross-identity collision.
    SELECT COUNT(*) INTO v_count
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t
      ON LOWER(u.work_email)=t.email OR u.factor_user_id=t.factor_user_id OR u.external_user_id=t.factor_user_id
    WHERE u.brand_id=v_brand_id
      AND NOT (u.factor_user_id=t.factor_user_id AND LOWER(u.work_email)=t.email);
    IF v_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stopped: conflicting HRMS email/Factor/ERP mapping exists.';
    END IF;

    START TRANSACTION;

    -- One HOD designation was absent in the audited department. Create only the
    -- exact missing natural key; Field Associate is reused for the employees.
    INSERT INTO hrms_db.hrms_designations
        (brand_id,department_id,designation_name,designation_code,level_name,
         description,status,created_at,updated_at)
    SELECT v_brand_id,v_department_id,'Field Operations Head','AF-CSOL-FO-HOD','Head',
           'Department Head for the controlled Field Operations PMS demo.',
           'active',NOW(),NOW()
    FROM DUAL
    WHERE NOT EXISTS (
        SELECT 1 FROM hrms_db.hrms_designations
        WHERE brand_id=v_brand_id AND designation_code='AF-CSOL-FO-HOD'
    );

    SELECT id INTO v_hod_designation_id
    FROM hrms_db.hrms_designations
    WHERE brand_id=v_brand_id AND department_id=v_department_id
      AND designation_code='AF-CSOL-FO-HOD' AND status='active'
    LIMIT 1;
    IF v_hod_designation_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Unable to resolve Field Operations Head designation.';
    END IF;

    -- Factor identity is never copied or recreated. ERP identity is the canonical
    -- aligned mirror used by the existing Employee Master sync architecture.
    INSERT INTO erp_db.erp_users
        (id,external_user_id,identity_source,external_email,display_name,first_name,last_name,
         email,phone,user_type,status,last_synced_at,created_at,updated_at)
    SELECT t.factor_user_id,t.factor_user_id,'efactor',f.email,t.display_name,t.first_name,t.last_name,
           f.email,f.phone,'employee','active',NOW(),NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    INNER JOIN factor_db2.users f ON f.id=t.factor_user_id AND LOWER(f.email)=t.email
    ON DUPLICATE KEY UPDATE
        external_user_id=VALUES(external_user_id),identity_source='efactor',
        external_email=VALUES(external_email),display_name=VALUES(display_name),
        first_name=VALUES(first_name),last_name=VALUES(last_name),email=VALUES(email),
        phone=VALUES(phone),user_type='employee',status='active',
        last_synced_at=NOW(),updated_at=NOW();

    INSERT INTO erp_db.erp_brand_members
        (brand_id,user_id,member_type,member_status,joined_at,created_by_user_id,
         updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,t.factor_user_id,'staff','active',NOW(),v_admin_erp_id,v_admin_erp_id,NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    ON DUPLICATE KEY UPDATE member_type='staff',member_status='active',left_at=NULL,
        updated_by_user_id=VALUES(updated_by_user_id),updated_at=NOW();

    UPDATE erp_db.erp_user_brand_access a
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=a.user_id
    SET a.is_default=0,a.updated_by_user_id=v_admin_erp_id,a.updated_at=NOW()
    WHERE a.brand_id=v_brand_id AND COALESCE(a.branch_id,0)<>v_branch_id;

    INSERT INTO erp_db.erp_user_brand_access
        (user_id,brand_id,branch_id,department_id,designation_id,access_status,is_default,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT t.factor_user_id,v_brand_id,v_branch_id,NULL,NULL,'active',1,
           v_admin_erp_id,v_admin_erp_id,NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    ON DUPLICATE KEY UPDATE access_status='active',is_default=1,
        updated_by_user_id=VALUES(updated_by_user_id),updated_at=NOW();

    UPDATE erp_db.erp_user_module_access a
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=a.user_id
    SET a.branch_id=v_branch_id,a.access_status='active',a.access_level='viewer',
        a.updated_by_user_id=v_admin_erp_id,a.updated_at=NOW()
    WHERE a.brand_id=v_brand_id AND a.module_key='hrms';

    INSERT INTO erp_db.erp_user_module_access
        (user_id,brand_id,branch_id,module_key,access_status,access_level,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT t.factor_user_id,v_brand_id,v_branch_id,'hrms','active','viewer',
           v_admin_erp_id,v_admin_erp_id,NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    WHERE NOT EXISTS (
        SELECT 1 FROM erp_db.erp_user_module_access a
        WHERE a.user_id=t.factor_user_id AND a.brand_id=v_brand_id AND a.module_key='hrms'
    );

    UPDATE erp_db.erp_user_roles ur
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=ur.user_id
    SET ur.branch_id=v_branch_id,ur.is_primary=1,ur.status='active',
        ur.assigned_by_user_id=v_admin_erp_id,ur.assigned_at=NOW(),ur.updated_at=NOW()
    WHERE ur.brand_id=v_brand_id AND ur.module_key='hrms'
      AND ur.role_id=v_erp_employee_role_id;

    INSERT INTO erp_db.erp_user_roles
        (user_id,brand_id,branch_id,module_key,role_id,is_primary,status,
         assigned_by_user_id,assigned_at,created_at,updated_at)
    SELECT t.factor_user_id,v_brand_id,v_branch_id,'hrms',v_erp_employee_role_id,1,'active',
           v_admin_erp_id,NOW(),NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    WHERE NOT EXISTS (
        SELECT 1 FROM erp_db.erp_user_roles ur
        WHERE ur.user_id=t.factor_user_id AND ur.brand_id=v_brand_id
          AND ur.module_key='hrms' AND ur.role_id=v_erp_employee_role_id
    );

    -- Levi already exists in Employee Master; update only the target organization
    -- fields and verified identity/access fields.
    UPDATE hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id AND t.is_hod=1
    SET u.branch_id=v_branch_id,u.department_id=v_department_id,u.designation_id=v_hod_designation_id,
        u.external_user_id=t.factor_user_id,u.external_email=t.email,
        u.first_name=t.first_name,u.last_name=t.last_name,u.display_name=t.display_name,
        u.work_email=t.email,u.personal_email=COALESCE(u.personal_email,t.email),
        u.user_type='employee',u.can_login=1,u.factor_verified_at=COALESCE(u.factor_verified_at,NOW()),
        u.main_user_sync_status='synced',u.main_user_sync_error=NULL,u.main_user_synced_at=NOW(),
        u.status='active',u.updated_at=NOW()
    WHERE u.brand_id=v_brand_id;

    INSERT INTO hrms_db.hrms_users
        (brand_id,branch_id,department_id,designation_id,external_user_id,factor_user_id,
         external_email,employee_code,first_name,last_name,display_name,work_email,personal_email,
         mobile,user_type,can_login,joining_date,employment_type,employment_stage,
         main_user_sync_status,main_user_sync_error,main_user_synced_at,factor_verified_at,
         status,created_at,updated_at)
    SELECT v_brand_id,v_branch_id,v_department_id,v_field_designation_id,t.factor_user_id,t.factor_user_id,
           t.email,t.employee_code,t.first_name,t.last_name,t.display_name,t.email,t.email,
           f.phone,'employee',1,'2026-01-01','full_time','confirmed',
           'synced',NULL,NOW(),NOW(),'active',NOW(),NOW()
    FROM tmp_pms_field_demo_identity t
    INNER JOIN factor_db2.users f ON f.id=t.factor_user_id AND LOWER(f.email)=t.email
    WHERE t.is_hod=0
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_users u
          WHERE u.brand_id=v_brand_id AND u.factor_user_id=t.factor_user_id
      );

    UPDATE hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id AND t.is_hod=0
    INNER JOIN factor_db2.users f ON f.id=t.factor_user_id AND LOWER(f.email)=t.email
    SET u.branch_id=v_branch_id,u.department_id=v_department_id,u.designation_id=v_field_designation_id,
        u.external_user_id=t.factor_user_id,u.external_email=t.email,
        u.employee_code=COALESCE(u.employee_code,t.employee_code),
        u.first_name=t.first_name,u.last_name=t.last_name,u.display_name=t.display_name,
        u.work_email=t.email,u.personal_email=COALESCE(u.personal_email,t.email),u.mobile=COALESCE(u.mobile,f.phone),
        u.user_type='employee',u.can_login=1,u.employment_type='full_time',
        u.employment_stage=CASE WHEN u.employment_stage IN ('notice_period','exited') THEN 'confirmed' ELSE COALESCE(u.employment_stage,'confirmed') END,
        u.main_user_sync_status='synced',u.main_user_sync_error=NULL,u.main_user_synced_at=NOW(),
        u.factor_verified_at=COALESCE(u.factor_verified_at,NOW()),u.status='active',u.updated_at=NOW()
    WHERE u.brand_id=v_brand_id;

    SELECT id INTO v_hod_employee_id
    FROM hrms_db.hrms_users
    WHERE brand_id=v_brand_id AND factor_user_id=240 AND LOWER(work_email)='kittu777.radha@gmail.com'
    LIMIT 1;
    IF v_hod_employee_id=0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Unable to resolve Levi HRMS employee after identity update.';
    END IF;

    UPDATE hrms_db.hrms_departments
    SET branch_id=v_branch_id,manager_user_id=v_hod_employee_id,status='active',updated_at=NOW()
    WHERE id=v_department_id AND brand_id=v_brand_id;

    INSERT INTO hrms_db.hrms_user_roles
        (brand_id,branch_id,user_id,role_id,is_primary,status,created_at,updated_at)
    SELECT v_brand_id,v_branch_id,u.id,v_employee_role_id,1,'active',NOW(),NOW()
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    WHERE u.brand_id=v_brand_id
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_user_roles ur
          WHERE ur.brand_id=v_brand_id AND ur.user_id=u.id AND ur.role_id=v_employee_role_id
      );

    UPDATE hrms_db.hrms_user_roles ur
    INNER JOIN hrms_db.hrms_users u ON u.id=ur.user_id AND u.brand_id=ur.brand_id
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    SET ur.branch_id=v_branch_id,ur.is_primary=1,ur.status='active',ur.updated_at=NOW()
    WHERE ur.brand_id=v_brand_id AND ur.role_id=v_employee_role_id;

    INSERT INTO hrms_db.hrms_employee_employment_periods
        (brand_id,user_id,period_no,employee_code,joining_date,employment_type,employment_stage,
         source_type,status,created_at,updated_at)
    SELECT v_brand_id,u.id,1,u.employee_code,COALESCE(u.joining_date,'2026-01-01'),
           u.employment_type,u.employment_stage,'direct_add','active',NOW(),NOW()
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    WHERE u.brand_id=v_brand_id
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_employee_employment_periods ep
          WHERE ep.brand_id=v_brand_id AND ep.user_id=u.id AND ep.status='active'
      );

    UPDATE hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    SET u.current_employment_period_id=(
        SELECT ep.id FROM hrms_db.hrms_employee_employment_periods ep
        WHERE ep.brand_id=u.brand_id AND ep.user_id=u.id AND ep.status='active'
        ORDER BY ep.period_no DESC,ep.id DESC LIMIT 1
    ),u.updated_at=NOW()
    WHERE u.brand_id=v_brand_id;

    -- Effective-dated Employee Master reporting relationship. Existing history is
    -- retained; only conflicting active rows for these four identities are closed.
    UPDATE hrms_db.hrms_employee_job_assignments ja
    INNER JOIN hrms_db.hrms_users u ON u.id=ja.user_id AND u.brand_id=ja.brand_id
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    SET ja.status='inactive',ja.effective_to=CURDATE(),ja.updated_by_user_id=v_admin_employee_id,
        ja.updated_at=NOW()
    WHERE ja.brand_id=v_brand_id AND ja.status='active'
      AND (
          COALESCE(ja.branch_id,0)<>v_branch_id
          OR COALESCE(ja.department_id,0)<>v_department_id
          OR COALESCE(ja.designation_id,0)<>COALESCE(u.designation_id,0)
          OR COALESCE(ja.reports_to_user_id,0)<>v_admin_employee_id
      );

    INSERT INTO hrms_db.hrms_employee_job_assignments
        (brand_id,user_id,branch_id,department_id,designation_id,reports_to_user_id,
         effective_from,change_type,source_module,source_reference_id,change_note,status,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,u.id,v_branch_id,v_department_id,u.designation_id,v_admin_employee_id,
           CURDATE(),'correction','performance',NULL,
           'Controlled Field Operations PMS demo reporting relationship.',
           'active',v_admin_employee_id,v_admin_employee_id,NOW(),NOW()
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    WHERE u.brand_id=v_brand_id AND u.id<>v_admin_employee_id
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_employee_job_assignments ja
          WHERE ja.brand_id=v_brand_id AND ja.user_id=u.id AND ja.status='active'
            AND ja.branch_id=v_branch_id AND ja.department_id=v_department_id
            AND ja.designation_id=u.designation_id AND ja.reports_to_user_id=v_admin_employee_id
      );

    INSERT INTO hrms_db.hrms_field_employee_profiles
        (brand_id,user_id,profile_name,tracking_required,proof_required,geofence_required,
         manager_review_required,default_radius_meters,status,notes,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
    SELECT v_brand_id,u.id,'Field Operations',1,1,1,1,100.00,'active',
           'Field access for controlled real-user PMS demo.',
           v_admin_employee_id,v_admin_employee_id,NOW(),NOW()
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id
    WHERE u.brand_id=v_brand_id AND t.is_hod=0
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_field_employee_profiles fp
          WHERE fp.brand_id=v_brand_id AND fp.user_id=u.id AND fp.status='active'
      );

    -- Keep the configured selected-employee scope and add only the three requested
    -- subjects. No peer policy or scoring rule is changed.
    INSERT INTO hrms_db.hrms_performance_framework_applicability
        (brand_id,framework_id,scope_type,employee_id,created_by_user_id,created_at)
    SELECT v_brand_id,v_framework_id,'selected_employee',u.id,v_admin_employee_id,NOW()
    FROM hrms_db.hrms_users u
    INNER JOIN tmp_pms_field_demo_identity t ON t.factor_user_id=u.factor_user_id AND t.is_hod=0
    WHERE u.brand_id=v_brand_id
      AND EXISTS (
          SELECT 1 FROM hrms_db.hrms_performance_framework_applicability a
          WHERE a.brand_id=v_brand_id AND a.framework_id=v_framework_id
            AND a.scope_type='selected_employee'
      )
      AND NOT EXISTS (
          SELECT 1 FROM hrms_db.hrms_performance_framework_applicability a
          WHERE a.brand_id=v_brand_id AND a.framework_id=v_framework_id
            AND a.scope_type='selected_employee' AND a.employee_id=u.id
      );

    COMMIT;

    SELECT 'EXECUTED' AS status,
           'Four real identities linked; no PMS result records were created.' AS message;
END$$
DELIMITER ;

CALL hrms_db.pms_field_operations_demo_users();
DROP PROCEDURE IF EXISTS hrms_db.pms_field_operations_demo_users;

-- ---------------------------------------------------------------------------
-- READ-ONLY POSTCHECKS
-- ---------------------------------------------------------------------------
SELECT u.id AS hrms_user_id,u.factor_user_id,u.external_user_id,u.employee_code,
       u.display_name,u.work_email,b.branch_name,d.department_name,des.designation_name,
       manager.id AS reporting_manager_id,manager.display_name AS reporting_manager,
       hod.id AS hod_id,hod.display_name AS hod,u.can_login,u.status
FROM hrms_db.hrms_users u
LEFT JOIN hrms_db.hrms_branches b ON b.id=u.branch_id AND b.brand_id=u.brand_id
LEFT JOIN hrms_db.hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
LEFT JOIN hrms_db.hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
LEFT JOIN hrms_db.hrms_employee_job_assignments ja
  ON ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.status='active'
LEFT JOIN hrms_db.hrms_users manager ON manager.id=ja.reports_to_user_id AND manager.brand_id=ja.brand_id
LEFT JOIN hrms_db.hrms_users hod ON hod.id=d.manager_user_id AND hod.brand_id=d.brand_id
WHERE u.brand_id=1 AND u.factor_user_id IN (240,303,304,305)
ORDER BY u.factor_user_id;

SELECT subject.id AS subject_id,subject.display_name,
       COUNT(peer.id) AS eligible_peer_count,
       GROUP_CONCAT(CONCAT(peer.display_name,' (#',peer.id,')') ORDER BY peer.id SEPARATOR ', ') AS eligible_peers
FROM hrms_db.hrms_users subject
INNER JOIN hrms_db.hrms_departments d
  ON d.id=subject.department_id AND d.brand_id=subject.brand_id
LEFT JOIN hrms_db.hrms_employee_job_assignments ja
  ON ja.brand_id=subject.brand_id AND ja.user_id=subject.id AND ja.status='active'
LEFT JOIN hrms_db.hrms_users peer
  ON peer.brand_id=subject.brand_id AND peer.department_id=subject.department_id
 AND peer.status='active' AND peer.user_type IN ('employee','contractor')
 AND peer.id<>subject.id
 AND peer.id<>COALESCE(ja.reports_to_user_id,0)
 AND peer.id<>COALESCE(d.manager_user_id,0)
WHERE subject.brand_id=1 AND subject.factor_user_id IN (303,304,305)
GROUP BY subject.id,subject.display_name
ORDER BY subject.factor_user_id;

SELECT f.id AS framework_id,f.name,p.peer_strategy,p.peer_target,p.peer_minimum,
       p.exclude_manager,p.exclude_hod,p.hr_verification_required,
       GROUP_CONCAT(DISTINCT a.employee_id ORDER BY a.employee_id SEPARATOR ',') AS applicable_employee_ids
FROM hrms_db.hrms_performance_frameworks f
LEFT JOIN hrms_db.hrms_performance_appraisal_reviewer_policies p
  ON p.brand_id=f.brand_id AND p.framework_id=f.id
LEFT JOIN hrms_db.hrms_performance_framework_applicability a
  ON a.brand_id=f.brand_id AND a.framework_id=f.id
WHERE f.brand_id=1 AND f.purpose='appraisal' AND f.status='active'
GROUP BY f.id,f.name,p.peer_strategy,p.peer_target,p.peer_minimum,
         p.exclude_manager,p.exclude_hod,p.hr_verification_required
ORDER BY f.is_default DESC,f.id;
